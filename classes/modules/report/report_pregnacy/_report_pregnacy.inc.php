<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_pregnacy extends report
{
	var $tpl = "";
	var $modname = "Report Pregnacy Patient";
	var $errormsg="";
	
	function report_pregnacy(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_pregnacy: base class not loaded");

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
    		else return $this->sub_report_pregnacy($base);
	}/*}}}*/
	
  	function sub_report_pregnacy($base)/*{{{*/
  	{
		#$base->db->debug = true;
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnacy_patient.xls');
			$tpl=$base->_get_tpl('report_pregnacy_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_pregnacy.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);			
/*		$sql = "select format_rm(a.pid) as mrn,
					  a.name_real as name_real,
					  b.reg_date as reg_date,
					  c.tgl_operasi as operation_date,
					  b.discharge_date as discharge_date,
					  b.no_reg as no_reg,
					  get_doctor_name(c.doctor_id) as doctor,
					  b.a_counter,
					  b.regpid,
					  c.ooid
				from person  a,
					 regpatient b,
					 or_order c
				where a.pid = b.pid
					  and a.pid in (select mother_pid from person where person.is_born_here = true)
					  and b.reg_type ='A'
					  and b.regpid = c.regpid
					  and c.is_valid = true
					  and date(c.tgl_operasi) between '{$dt['start']}' and '{$dt['end']}'
						";
				$sql .= " ORDER BY DATE(c.tgl_operasi) DESC";#echo $sql;
*/		
		// NEW SQL by dadan
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
        
		$sql = "SELECT * FROM(
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,hc.class_name
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_operasi AS born_date
					   ,c.doctor_id
					   ,get_doctor_name(c.doctor_id) AS doctor
					   ,c.ooid AS okvkid
					   ,'ok' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom_no
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child_no
						 ,d.addr_str  as alamat
                        ,(select sum(bb.credit) from cashbank_inout aa,
                             cashbank_inoutdetail bb,
                             bill_patient cc,
                             regpatient dd
                        WHERE aa.cbiid = bb.cbiid AND
                              aa.cbitype = 5 AND
                              bb.credit > 0 AND
                              aa.ref_id = cc.bpid AND
                              cc.regpid = dd.regpid AND
                              dd.pid = b.childpid
                        GROUP BY dd.pid) as cn_child
                        ,(select sum(bb.credit) from cashbank_inout aa,
                             cashbank_inoutdetail bb,
                             bill_patient cc,
                             regpatient dd
                        WHERE aa.cbiid = bb.cbiid AND
                              aa.cbitype = 5 AND
                              bb.credit > 0 AND
                              aa.ref_id = cc.bpid AND
                              cc.regpid = dd.regpid AND
                              dd.pid = b.mompid
                        GROUP BY dd.pid) as cn_mom
				FROM   regpatient a, mom_child b, or_order c, person d, person e, hotel_room hr, hotel_class hc, hotel_bed hb
				WHERE  a.regpid=b.regpid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_operasi) BETWEEN date('".$start."') and  date('".$end."')
						 AND DATE(c.tgl_operasi)<=DATE(b.child_reg_date)
						 AND a.current_bed_nr = hb.hbid AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
				UNION ALL
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,hc.class_name
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_bersalin AS born_date
					   ,c.handle_by
					   ,get_doctor_name(c.handle_by) AS doctor
					   ,c.oboid AS okvkid
					   ,'vk' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom_no
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child_no
						 ,d.addr_str  as alamat
                         ,(select sum(bb.credit) from cashbank_inout aa,
                             cashbank_inoutdetail bb,
                             bill_patient cc,
                             regpatient dd
                        WHERE aa.cbiid = bb.cbiid AND
                              aa.cbitype = 5 AND
                              bb.credit > 0 AND
                              aa.ref_id = cc.bpid AND
                              cc.regpid = dd.regpid AND
                              dd.pid = b.childpid
                         GROUP BY dd.pid     
                              ) as cn_child
                         ,(select sum(bb.credit) from cashbank_inout aa,
                             cashbank_inoutdetail bb,
                             bill_patient cc,
                             regpatient dd
                        WHERE aa.cbiid = bb.cbiid AND
                              aa.cbitype = 5 AND
                              bb.credit > 0 AND
                              aa.ref_id = cc.bpid AND
                              cc.regpid = dd.regpid AND
                              dd.pid = b.mompid
                        GROUP BY dd.pid) as cn_mom
				FROM   regpatient a, mom_child b, ob_order c, person d, person e, hotel_room hr, hotel_class hc, hotel_bed hb
				WHERE  a.regpid=b.regpid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_bersalin) BETWEEN date('".$start."') and date('".$end."')
						 AND DATE(c.tgl_bersalin)<=DATE(b.child_reg_date)
						 AND a.current_bed_nr = hb.hbid AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
				)x ORDER BY x.born_date";
		$rs = $base->dbQuery($sql);
		#if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>';
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="13">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['discharge_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$discharge_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['born_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$born_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['flag']=='ok')
					$sql = "SELECT b.tdkname
							FROM   or_order_tdk a, or_tindakan b
							WHERE  a.otdkid=b.otdkid
								   AND a.ooid=".$rs->fields['okvkid']."
								   AND (UPPER(b.tdkname) LIKE '%NORMAL%'
									   OR
									   UPPER(b.tdkname) LIKE '%VAKUM%'
									   OR
									   UPPER(b.tdkname) LIKE '%SECTIO%')";
				elseif($rs->fields['flag']=='vk')
					$sql = "SELECT c.tdkname
							FROM   ob_order a, poly_tdk_tarif b, poly_tdk_list c
							WHERE  a.prstid=b.pttid AND b.ptiid=c.ptiid
								   AND a.oboid=".$rs->fields['okvkid']."
								   AND b.hcid=a.hcid
								   /*AND (UPPER(c.tdkname) LIKE '%NORMAL%'
								   OR
								   UPPER(c.tdkname) LIKE '%VAKUM%'
								   OR
								   UPPER(c.tdkname) LIKE '%SECTIO%')*/
									  ";
				$rt = $base->dbQuery($sql);
				
				$treatment = '';
				while(!$rt->EOF)
				{
					if($treatment=='') $tanda=''; else $tanda='<br>';
					$treatment .= $tanda."#".$rt->fields['tdkname'];
					$rt->moveNext();
				}
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'			=>	$rs->fields['mrn'],
					'NAME_REAL'			=>	$rs->fields['name_real'],
					'MRNUMBER1'			=>	$rs->fields['mrn_baby'],
					'NAME_REAL1'			=>	$rs->fields['name_real_baby'],
					'ADM DATE'		=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'BORN DATE'			=>	$born_date,
					'DOCTOR'			=>  $rs->fields['doctor'],
					'NO REGISTRASI'			=>  $rs->fields['no_reg'],
					'VTREATMENT'		=> $treatment,
					'BILL_MOM'		=> ($is_excel == 1) ? $rs->fields['bill_mom'] : $this->format_money($base,$rs->fields['bill_mom']),
					'BILL_CHILD'		=> ($is_excel == 1) ? $rs->fields['bill_child'] : $this->format_money($base,$rs->fields['bill_child']),
					'CLASS'		=> $rs->fields['class_name'],
					'VADDRESS'	=> $rs->fields['alamat'],
                    'CN_MOM'    => ($is_excel == 1) ? $rs->fields['cn_mom'] : $this->format_money($base,$rs->fields['cn_mom']),
                    'CN_CHILD'  => ($is_excel == 1) ? $rs->fields['cn_child'] : $this->format_money($base,$rs->fields['cn_child']),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pregnacy&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'JUDUL'     	=>	$base->getLang('Laporan Ibu Melahirkan'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
            'TIME'          =>  $base->GetLang('TIME'),
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	//-----------------------------------------------
	
	function sub_report_pregnacy_ORG($base)/*{{{*/
  	{
		#$base->db->debug = true;
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnacy_patient_'.xls);
			$tpl=$base->_get_tpl('report_pregnacy_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_pregnacy.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			
/*		$sql = "select format_rm(a.pid) as mrn,
					  a.name_real as name_real,
					  b.reg_date as reg_date,
					  c.tgl_operasi as operation_date,
					  b.discharge_date as discharge_date,
					  b.no_reg as no_reg,
					  get_doctor_name(c.doctor_id) as doctor,
					  b.a_counter,
					  b.regpid,
					  c.ooid
				from person  a,
					 regpatient b,
					 or_order c
				where a.pid = b.pid
					  and a.pid in (select mother_pid from person where person.is_born_here = true)
					  and b.reg_type ='A'
					  and b.regpid = c.regpid
					  and c.is_valid = true
					  and date(c.tgl_operasi) between '{$dt['start']}' and '{$dt['end']}'
						";
				$sql .= " ORDER BY DATE(c.tgl_operasi) DESC";#echo $sql;
*/		
		// NEW SQL by dadan
		$sql = "SELECT * FROM(
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_operasi AS born_date
					   ,c.doctor_id
					   ,get_doctor_name(c.doctor_id) AS doctor
					   ,c.ooid AS okvkid
					   ,'ok' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
				FROM   regpatient a, mom_child b, or_order c, person d, person e
				WHERE  a.pid=b.mompid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_operasi) BETWEEN '".$dt['start']."' and '".$dt['end']."'
						 AND DATE(c.tgl_operasi)<=DATE(b.child_reg_date)
				UNION ALL
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_bersalin AS born_date
					   ,c.handle_by
					   ,get_doctor_name(c.handle_by) AS doctor
					   ,c.oboid AS okvkid
					   ,'vk' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
				FROM   regpatient a, mom_child b, ob_order c, person d, person e
				WHERE  a.pid=b.mompid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_bersalin) BETWEEN '".$dt['start']."' and '".$dt['end']."'
						 AND DATE(c.tgl_bersalin)<=DATE(b.child_reg_date)
				)x ORDER BY x.born_date";
		$rs = $base->dbQuery($sql);
		#echo $sql;
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['discharge_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$discharge_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['born_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$born_date = $dp->dbtstamp2string($date[0]);
				
				if($rs->fields['flag']=='ok')
					$sql = "SELECT b.tdkname
							FROM   or_order_tdk a, or_tindakan b
							WHERE  a.otdkid=b.otdkid
								   AND a.ooid=".$rs->fields['okvkid']."
								   AND (UPPER(b.tdkname) LIKE '%NORMAL%'
									   OR
									   UPPER(b.tdkname) LIKE '%VAKUM%'
									   OR
									   UPPER(b.tdkname) LIKE '%SECTIO%')";
				elseif($rs->fields['flag']=='vk')
					$sql = "SELECT c.tdkname
							FROM   ob_order a, poly_tdk_tarif b, poly_tdk_list c
							WHERE  a.prstid=b.pttid AND b.ptiid=c.ptiid
								   AND a.oboid=".$rs->fields['okvkid']."
								   AND b.hcid=a.hcid
								   AND (UPPER(c.tdkname) LIKE '%NORMAL%'
								   OR
								   UPPER(c.tdkname) LIKE '%VAKUM%'
								   OR
								   UPPER(c.tdkname) LIKE '%SECTIO%')
									  ";
				$rt = $base->dbQuery($sql);
				
				$treatment = '';
				while(!$rt->EOF)
				{
					if($treatment=='') $tanda=''; else $tanda='<br>';
					$treatment .= $tanda."#".$rt->fields['tdkname'];
					$rt->moveNext();
				}
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'			=>	$rs->fields['mrn'],
					'NAME_REAL'			=>	$rs->fields['name_real'],
					'MRNUMBER1'			=>	$rs->fields['mrn_baby'],
					'NAME_REAL1'			=>	$rs->fields['name_real_baby'],
					'ADM DATE'		=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'BORN DATE'			=>	$born_date,
					'DOCTOR'			=>  $rs->fields['doctor'],
					'NO REGISTRASI'			=>  $rs->fields['no_reg'],
					'VTREATMENT'		=> $treatment,
					
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pregnacy&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	//----------------------------------
	
	function sub_report_pregnacy2($base)/*{{{*/
  	{
		#$base->db->debug = true;
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnacy_patient_'.xls);
			$tpl=$base->_get_tpl('report_pregnacy_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_pregnacy.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			

		// NEW SQL by dadan
		$sql = "SELECT * FROM(
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,hc.class_name
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_operasi AS born_date
					   ,c.doctor_id
					   ,get_doctor_name(c.doctor_id) AS doctor
					   ,c.ooid AS okvkid
					   ,'ok' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom_no
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child_no 
				FROM   regpatient a, mom_child b, or_order c, person d, person e, hotel_room hr, hotel_class hc, hotel_bed hb
				WHERE  a.regpid=b.regpid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_operasi) BETWEEN '".$dt['start']."' and '".$dt['end']."'
						 AND DATE(c.tgl_operasi)<=DATE(b.child_reg_date)
						 AND a.current_bed_nr = hb.hbid AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
				UNION ALL
				SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,hc.class_name
					   ,d.name_real
					   ,a.reg_date,a.discharge_date
					   ,c.tgl_bersalin AS born_date
					   ,c.handle_by
					   ,get_doctor_name(c.handle_by) AS doctor
					   ,c.oboid AS okvkid
					   ,'vk' AS flag
						 ,format_rm(b.childpid) AS mrn_baby
						 ,e.name_real as name_real_baby
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom
						 ,(select sum(x.total_discount+x.total_amount) from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom_no
						 ,(select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x where x.regpid = b.child_regpid group by x.regpid) as bill_child_no
				FROM   regpatient a, mom_child b, ob_order c, person d, person e, hotel_room hr, hotel_class hc, hotel_bed hb
				WHERE  a.regpid=b.regpid AND a.regpid=c.regpid AND d.pid=a.pid AND e.pid=b.childpid
					   AND DATE(c.tgl_bersalin) BETWEEN '".$dt['start']."' and '".$dt['end']."'
						 AND DATE(c.tgl_bersalin)<=DATE(b.child_reg_date)
						 AND a.current_bed_nr = hb.hbid AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
				)x ORDER BY x.born_date";
				
		 $sql = "SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,
              hc.class_name ,d.name_real ,a.reg_date,a.discharge_date ,
              c.create_time AS born_date ,c.doctor_id ,
              get_doctor_name(c.doctor_id) AS doctor ,
              format_rm(b.childpid) AS mrn_baby ,
              e.name_real as name_real_baby ,
              c.description,
              (select sum(x.total_discount+x.total_amount)
              from bill_patient x where x.regpid = a.regpid group by x.regpid) as bill_mom ,
              (select sum(x.total_discount+x.total_amount) from bill_patient x where
              x.regpid = b.child_regpid group by x.regpid) as bill_child ,
              (select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x
              where x.regpid = a.regpid group by x.regpid) as bill_mom_no ,
              (select max(x.bill_type || '-' || x.bill_no) as bill_no from bill_patient x
              where x.regpid = b.child_regpid group by x.regpid) as bill_child_no,
              (select sum(y.credit) as CN  from cashbank_inout x, cashbank_inoutdetail y
where x.cbiid = y.cbiid and x.cbitype = 5
AND x.ref_id in (select min(z.bpid) from bill_patient z where z.regpid = a.regpid group by z.regpid))
 as CNMOM,
							(select sum(y.credit) as CN  from cashbank_inout x, cashbank_inoutdetail y
where x.cbiid = y.cbiid and x.cbitype = 5
AND x.ref_id in (select min(z.bpid) from bill_patient z where z.regpid = b.child_regpid group by z.regpid))
 as CNCHILD
              FROM regpatient a, mom_child b, bill_patient_row c, person d, person e, hotel_room hr,
              hotel_class hc, hotel_bed hb WHERE a.regpid=b.regpid
              AND a.regpid=c.regpid
              AND upper(c.description) like '%PARTUS%'
              AND upper(c.description) NOT like '%,%'
              AND c.note is null
              AND d.pid=a.pid
              AND e.pid=b.childpid
              AND DATE(a.reg_date) BETWEEN '".$dt['start']."' and '".$dt['end']."'
              AND a.current_bed_nr = hb.hbid
              AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
              order by c.create_time";		
				
		$rs = $base->dbQuery($sql);
		//echo $sql;
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['discharge_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$discharge_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['born_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$born_date = $dp->dbtstamp2string($date[0]);
				
							
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'			=>	$rs->fields['mrn'],
					'NAME_REAL'			=>	'-' . $rs->fields['name_real'],
					'MRNUMBER1'			=>	$rs->fields['mrn_baby'],
					'NAME_REAL1'			=>	'-' . $rs->fields['name_real_baby'],
					'ADM DATE'		=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'BORN DATE'			=>	$born_date,
					'DOCTOR'			=>  $rs->fields['doctor'],
					'NO REGISTRASI'			=>  $rs->fields['no_reg'],
					'VTREATMENT'		=> $rs->fields['description'],
					'BILL_MOM'		=> ($is_excel == 1) ? $rs->fields['bill_mom'] : $this->format_money($base,$rs->fields['bill_mom']),
					'BILL_CHILD'		=> ($is_excel == 1) ? $rs->fields['bill_child'] : $this->format_money($base,$rs->fields['bill_child']),
					'CN_MOM'		=> ($is_excel == 1) ? $rs->fields['cnmom'] : $this->format_money($base,$rs->fields['cnmom']),
					'CN_CHILD'		=> ($is_excel == 1) ? $rs->fields['cnchild'] : $this->format_money($base,$rs->fields['cnchild']),
					'CLASS'		=> $rs->fields['class_name'],
					'VADDRESS'	=> '',
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pregnacy&cmd=report_pregnacy2&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	//-----------------------------------------------

}
?>
