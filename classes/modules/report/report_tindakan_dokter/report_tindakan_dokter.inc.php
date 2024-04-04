<?php
/**
 * @author  Sarkodan  <developer@gmail.com>
*/
loadClass('dateparse');
class report_tindakan_dokter extends report
{
	var $tpl = "";
	var $modname = "Report Tindakan Dokter";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function report_tindakan_dokter(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("report_tindakan_dokter: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_tindakan_dokter: no submenu '$submenu' function");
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
	
	function sub_report_tindakan_dokter_list_old($base)
	{
		if($this->get_var('is_excel')==1)
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter_excel.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}
		else
			$tpl = $base->_get_tpl('report_tindakan_dokter.html');
			
		
		$tpl->defineDynamicBlock('row');
		$doc_id = $this->get_var('doc_id','0');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
		$sql = "SELECT a.nama,a.pid FROM   list_dokter a";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
		$tpl->assign(array(
			'DOC'			=> $base->getLang('Nama Dokter'),
			'VDOC'		=> $cb_doc,
			'PERIODA'					=>	$base->getLang('Perioda'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'MRN'							=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'TREATMENT' 			=> 	$base->getLang('TINDAKAN'),
			'KODETREATMENT' 			=> 	$base->getLang('KODE'),
			'DATE' 	=> 	$base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'=> 	$base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => $base->getLang('Unit / Departemen'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
			'DOC_ID'			=>	$doc_id,
			
		));
	 $sql = "SELECT DISTINCT * FROM (SELECT
												c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, a.potongan::INTEGER, a.cost_dr::INTEGER,
												(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
													 ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
												(a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
												d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname
												, replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description
												,(CASE WHEN a.bphid=3 THEN x.tdkcode ELSE '-' END) as kodetreatment
												, (COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note
												, (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
												, to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date
												, a.create_time
												--, h.bill_no,  DATE(h.bill_date) AS bill_date
												, (CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
													WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
													ELSE '-' END) AS no_visit
												, (CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
													 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
													 END ) AS doc_tax_rate
												, (CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
															WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)'
													ELSE '' END) AS note_kelas
																	,'lunas bulan ini'::TEXT as catatan
												, (CASE WHEN c.is_inpatient='t' THEN
													(SELECT x.class_name||' '||x.room_prefix
													FROM vhotel_allbed x
													WHERE x.hbid=c.current_bed_nr)
													ELSE j.name_short END) AS dept_name
											FROM bill_patient_row a, regpatient c, person d,  emp e,  bill_patient_header g, poly_tdk_list x, radiologi_setup y, laboratory_param z
											--,  bill_patient h
													--,  ap_medical_service i
													, department j
											WHERE
												--a.bpid IS NOT NULL AND 
												a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid AND j.did=c.current_dept_nr AND a.base_id=x.ptiid AND a.base_id=y.rsid AND a.base_id=z.lpid
												AND e.pid='".$doc_id."'
												AND ((CASE WHEN (a.bphid = 5) THEN
																 (
																SELECT dd.tester_id
																FROM radiologi_order cc,  radiologi_order_mst dd
																WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
																 )
															ELSE
																(CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
															END ='".$doc_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doc_id."')
																		 OR (a.bphid=14 AND a.doctor_id='".$doc_id."'))";		
							$sql .= "	AND DATE(a.input_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'";
												#AND date(h.bill_date) >= '2008-1-1'
												#AND DATE(h.bill_date) <= '2008-5-31'
							$sql .= "	--AND a.bpid=h.bpid
												--AND i.amount_paid < i.amount
												--AND i.status=0
												--AND h.bpid=i.bpid AND i.pid='".$doc_id."'
												--AND DATE(i.create_time)>='2008-5-1' AND DATE(i.create_time)<='2008-5-31'
													--ORDER BY amsid, bill_date, a.regpid
												) ax ORDER BY ax.no_reg, ax.input_date, ax.description ";
	 
	 #echo $sql;
	  // --- Handle buat halaman 2 yg tidak tampil ----------
    if(!empty($this->P))
    {
      foreach($this->P as $k => $v){
              $add_link .= "&".$k."=".$v;
      }  
      $link .= "mod=report_tindakan_dokter&cmd=report_tindakan_dokter_list".$add_link;
      //$link_excel .= $add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 
    }
    // -----------------------------------------------------

		if($this->get_var('is_excel')==1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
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
					#$tpl->assign('row',$base->getLang('Data Tidak Ada'));
				}
		}
		
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10"></td></tr>');
		}
		
		while(!$rs->EOF)
		{
			if($rs->fields['no_reg']==$no_reg_tmp)
			{
				#$tgl_tindakan = '';
				$doctor_name = '';
				$mrn = '';
				$nama = '';
				$no_reg = '';
			}
			else
			{
				#++$no;
				$doctor_name = $this->_get_doctor_name($base,$doc_id);
				$mrn = $rs->fields['mrn'];
				$nama = $rs->fields['nama'];
				$no_reg = $rs->fields['no_reg'];
				
			}
			
			$tpl->assignDynamic('row',array(
				'NO'					=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
				'DATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
				'DOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
				'MRN'					=> $mrn, #$rs->fields['mrn'],
				'NAME'				=> $nama, #$rs->fields['nama'],
				'REGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
				'DEPARTMENT'		=> $rs->fields['dept_name'],
				'TREATMENT'			=> $rs->fields['description'],
				'VKODETREATMENT'			=> $rs->fields['kodetreatment'],
				'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
			));
			$no_reg_tmp = $rs->fields['no_reg'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_report_tindakan_dokter_list_old2($base)
	{
		set_time_limit(0);
		
		if($this->get_var('is_excel')==1)
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter_excel.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}
		else
			$tpl = $base->_get_tpl('report_tindakan_dokter.html');
			
		
		$tpl->defineDynamicBlock('row');
		$doc_id = $this->get_var('doc_id','0');
		
		//untuk menghindari
		if ($doc_id==0) 
		{ 
			if($this->get_var('is_excel')!=1) $doc_id=1;
			echo"<script language='javascript'>alert('Pilihan All Doctor Hanya Untuk Save Ke EXCEL');</script>";
		}
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
		$sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
		
		$tpl->assign(array(
			'DOC'				=> 	$base->getLang('Nama Dokter'),
			'VDOC'				=> 	$cb_doc,
			'PERIODA'			=>	$base->getLang('Perioda'),
			'Tampil'			=>	$base->getLang('Tampil'),
			'MRN'				=>	$base->getLang('No.RM'),
			'NAME'				=>	$base->getLang('Nama '),
			'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
			'DATE' 				=> 	$base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => 	$base->getLang('Unit / Departemen'),
			'Tutup'				=>	$base->getLang('Tutup'),
			'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
			'DOC_ID'			=>	$doc_id,
			
		));
		
		#$base->db->debug = true;
		
		
		if ($doc_id == 0) $sql = "SELECT a.nama,a.pid FROM list_dokter a";
		else $sql = "SELECT a.nama,a.pid FROM list_dokter a where a.pid = $doc_id";
				
		$rs_doc  = $base->dbQuery($sql);
		
		while (!$rs_doc->EOF)
		{
        
		$doc_id=$rs_doc->fields['pid'];
			  
		$sql = "SELECT DISTINCT * FROM 
  		        (SELECT
					c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, a.potongan::INTEGER, a.cost_dr::INTEGER,
					(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					(a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
					d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname
					, replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description
					, (COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note
					, (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					, to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date
					, a.create_time
					, (CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					, (CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							END ) AS doc_tax_rate
					, (CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
											WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					,'lunas bulan ini'::TEXT as catatan
					, (CASE WHEN c.is_inpatient='t' THEN
								(SELECT x.class_name||' '||x.room_prefix
										FROM vhotel_allbed x
							        	WHERE x.hbid=c.current_bed_nr)
							ELSE j.name_short END) AS dept_name
				FROM 
		            bill_patient_row a, regpatient c, person d,  emp e,  bill_patient_header g, department j
				WHERE
					DATE(a.input_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
					AND (a.cost_dr > 0 OR (a.cost_dr <=0 and a.bill_type = 'f'))
					AND e.pid=".$doc_id."
					AND ((CASE WHEN (a.bphid = 5) THEN
									(
									  SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									 )
								ELSE
									(CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								END =".$doc_id." AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id=".$doc_id.")
											 OR (a.bphid=14 AND a.doctor_id=".$doc_id."))
					AND a.regpid=c.regpid 
					AND c.pid=d.pid 
					AND a.bphid=g.bphid 
					AND j.did=c.current_dept_nr";		
			
			$sql .= "	) ax ORDER BY ax.no_reg, ax.input_date, ax.description ";
	        
			//echo $sql;
	
	 // --- Handle buat halaman 2 yg tidak tampil ----------
    if(!empty($this->P))
    {
      foreach($this->P as $k => $v){
              $add_link .= "&".$k."=".$v;
      }  
      $link .= "mod=report_tindakan_dokter&cmd=report_tindakan_dokter_list".$add_link;
      //$link_excel .= $add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 
    }
    // -----------------------------------------------------

		if($this->get_var('is_excel')==1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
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
					#$tpl->assign('row',$base->getLang('Data Tidak Ada'));
				}
		}
		
		
		if($rs->EOF)
		{
//			$tpl->assign('row' , '<tr align="center"><td colspan="10"></td></tr>');
		}
		
		while(!$rs->EOF)
		{
			if($rs->fields['no_reg']==$no_reg_tmp)
			{
				#$tgl_tindakan = '';
				$doctor_name = '';
				$mrn = '';
				$nama = '';
				$no_reg = '';
			}
			else
			{
				#++$no;
				$doctor_name = $this->_get_doctor_name($base,$doc_id);
				$mrn = $rs->fields['mrn'];
				$nama = $rs->fields['nama'];
				$no_reg = $rs->fields['no_reg'];
		  
			}
			
   $tpl->assignDynamic('row',array(
				'NO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
				'DATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
				'DOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
				'MRN'				=> $mrn, #$rs->fields['mrn'],
				'NAME'				=> $nama, #$rs->fields['nama'],
				'REGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
				'DEPARTMENT'		=> $rs->fields['dept_name'],
				'TREATMENT'			=> $rs->fields['description'],
				'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
			));
			
			$no_reg_tmp = $rs->fields['no_reg'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
  }
    $rs_doc->moveNext();
  }
		$this->tpl = $tpl;
	}/*}}}*/
	
	//------------------------------------------
	
	function sub_report_tindakan_dokter_list_estetika($base)
	{
		set_time_limit(0);
		
		if($this->get_var('is_excel')==1)
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter_estetika_excel.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}
		else
			$tpl = $base->_get_tpl('report_tindakan_dokter_estetika.html');
			
		
		$tpl->defineDynamicBlock('row');
		$doc_id = $this->get_var('doc_id','0');
		
		//untuk menghindari
		// kita tutup dulu nirwan feb 2009
		
		/*
		if ($doc_id==0) 
		{ 
			if($this->get_var('is_excel')!=1) $doc_id=1;
			echo"<script language='javascript'>alert('Pilihan All Doctor Hanya Untuk Save Ke EXCEL');</script>";
		}
		*/
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
				
		$tpl->assign(array(
			'DOC'				=> 	$base->getLang('Nama Dokter'),
			'VDOC'				=> 	$cb_doc,
			'PERIODA'			=>	$base->getLang('Perioda'),
			'Tampil'			=>	$base->getLang('Tampil'),
			'MRN'				=>	$base->getLang('No.RM'),
			'NAME'				=>	$base->getLang('Nama'),
			'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
			'DATE' 				=> 	$base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => 	$base->getLang('Unit / Departemen'),
			'Tutup'				=>	$base->getLang('Tutup'),
			'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
			'DOC_ID'			=>	$doc_id,
			
		));
		
		#$base->db->debug = true;
		
		//nirwan feb 2009 tutup kita kurungin aja untuk dokter dengan department plastic surgery dan dermatology 
		/*
		if ($doc_id == 0) $sql = "SELECT a.nama,a.pid FROM list_dokter a";
		else $sql = "SELECT a.nama,a.pid FROM list_dokter a where a.pid = $doc_id";
		*/
		
		$sql = "SELECT c.name_real,c.pid FROM doctor_dept a ,emp b, person c
		         where a.empid=b.empid and b.pid=c.pid and a.did in (14,65)
		         group by c.name_real,c.pid";
				
		$rs_doc  = $base->dbQuery($sql);
		
		
		$filter_doc='';
		
		while (!$rs_doc->EOF)
		{
			$filter_doc.=$rs_doc->fields['pid'] .',';	
			$rs_doc->moveNext();
		}				
		
		$filter_doc= substr($filter_doc, 0, strlen($filter_doc)-1);  
		$filter_doc='('.$filter_doc.')';
					  
		$sql = "SELECT DISTINCT * FROM 
		          (SELECT
								c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, a.potongan::INTEGER, 
								a.cost_dr::INTEGER,
								(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
								(a.amount+a.potongan)::INTEGER as amount, a.real_amount,
								a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
								d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname
					, replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description
					, (COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note
					, (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					, to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date
					, a.create_time
					, (CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					, (CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							END ) AS doc_tax_rate
					, (CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
											WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					,'lunas bulan ini'::TEXT as catatan
					, (CASE WHEN c.is_inpatient='t' THEN
								(SELECT x.class_name||' '||x.room_prefix
										FROM vhotel_allbed x
							        	WHERE x.hbid=c.current_bed_nr)
							ELSE j.name_short END) AS dept_name
				FROM 
		            bill_patient_row a, regpatient c, person d,  emp e,  bill_patient_header g, department j
				WHERE
					DATE(a.input_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
					AND (a.cost_dr > 0 OR (a.cost_dr <=0 and a.bill_type = 'f'))
					AND e.pid in ".$filter_doc."
					AND ((CASE WHEN (a.bphid = 5) 
					      THEN
									(
									  SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									 )
								ELSE
									(CASE WHEN (a.doctor_id IS NULL) 
									      THEN a.bill_id 
									 ELSE a.doctor_id 
									 END)
								END in ".$filter_doc." AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id in ".$filter_doc.")
											 OR (a.bphid=14 AND a.doctor_id in ".$filter_doc."))
					AND a.regpid=c.regpid 
					AND c.pid=d.pid 
					AND a.bphid=g.bphid 
					AND j.did=c.current_dept_nr";		
			
			$sql .= "	) ax ORDER BY ax.no_reg, ax.input_date, ax.description ";
	        
			//echo $sql;
	
	 // --- Handle buat halaman 2 yg tidak tampil ----------
    if(!empty($this->P))
    {
      foreach($this->P as $k => $v){
              $add_link .= "&".$k."=".$v;
      }  
      $link .= "mod=report_tindakan_dokter&cmd=report_tindakan_dokter_list".$add_link;
      //$link_excel .= $add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 
    }
    // -----------------------------------------------------


//tutup dulu gak usah pake prev next
/*
		if($this->get_var('is_excel')==1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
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
					#$tpl->assign('row',$base->getLang('Data Tidak Ada'));
				}
				
				
				
		}
	*/	
		$rs = $base->dbQuery($sql);
		
		
		if($rs->EOF)
		{
//			$tpl->assign('row' , '<tr align="center"><td colspan="10"></td></tr>');
		}
		
		while(!$rs->EOF)
		{
			if($rs->fields['no_reg']==$no_reg_tmp)
			{
				#$tgl_tindakan = '';
				$doctor_name = '';
				$mrn = '';
				$nama = '';
				$no_reg = '';
			}
			else
			{
				#++$no;
				$doctor_name = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
				$mrn = $rs->fields['mrn'];
				$nama = $rs->fields['nama'];
				$no_reg = $rs->fields['no_reg'];
				
			}
			
			$tpl->assignDynamic('row',array(
				'NO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
				'DATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
				'DOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
				'MRN'				=> $mrn, #$rs->fields['mrn'],
				'NAME'				=> $nama, #$rs->fields['nama'],
				'REGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
				'DEPARTMENT'		=> $rs->fields['dept_name'],
				'TREATMENT'			=> $rs->fields['description'],
				'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['real_amount']),
			));
			
			$no_reg_tmp = $rs->fields['no_reg'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	

	function sub_report_tindakan_dokter_list_lama($base)
	{
        set_time_limit(0);
		#$base->db->debug = true;
		if($this->get_var('is_excel')==1)
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter_excel.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}elseif ($this->get_var('print')=='yes') {
			$tpl = $base->_get_tpl('report_tindakan_dokter_prn.html');
		}
		else
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter.html');
		}	
		
		$tpl->defineDynamicBlock('row');
		$doc_id  = $this->get_var('doc_id','0');
		$did     = $this->get_var('did');
		$srcnama = $this->get_var('srcnama');
        $paspul  = $this->get_var('paspul');
        $is_inp  = $this->get_var('is_inp');

		//add cv
		$h1 = $this->get_var('h1',date('H'));
        	$m1 = $this->get_var('m1',date('m'));
        	$h2 = $this->get_var('h2',date('H'));
        	$m2 = $this->get_var('m2',date('m'));
			
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
		));	
		
		$sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
		
		//$sql = "(SELECT 'ALL',0) UNION ALL (SELECT name_formal, did FROM department WHERE dept_type = '0' ORDER BY name_formal)";
		//$sql = "(SELECT 'ALL',0) UNION ALL (SELECT name_formal,did FROM poly_list WHERE did IN (select did from poly_tdk_sub) ORDER BY name_formal)";
        //icep 25-04-12
        $sql = "(SELECT 'ALL' AS name_formal,0 AS did ORDER BY name_formal)
			UNION
			(SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
            --dept_type = '0' AND
            is_del = FALSE AND is_inactive = FALSE ORDER BY name_short) order by name_formal,did";
        $rs  = $base->dbQuery($sql);
		$cb_dept = $rs->GetMenu2('did',$did,false,false,0, '');
        
        $sql = "(SELECT 'ALL',0) UNION ALL (SELECT 'Ya',1) UNION ALL (SELECT 'Tidak',2)";
		$rs  = $base->dbQuery($sql);
		$cb_paspul = $rs->GetMenu2('paspul',$paspul,false,false,0, '');
        
        $res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
        FROM insurance_firm a,firm_type b 
        WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
        AND a.end_date >= now()  AND a.is_del is not TRUE
		ORDER BY LOWER(a.ifirm_name)");
        $cb_penjamin = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),true, false, 0, 'class="textbox"');

        $sql = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
				SELECT 'Rawat Jalan' AS name, 'f' AS id";
		$rs  = $base->dbQuery($sql);
		$cbinp = $rs->GetMenu2('is_inp',$is_inp,true,false,0, '');

		if ($is_inp=='t') {
			$addtitle = 'Rawat Inap';
		}elseif ($is_inp=='f') {
			$addtitle = 'Rawat Jalan';
		}else{
			$addtitle = '';
		}
		
		$tpl->assign(array(
		'JUDUL'		        =>	$base->getLang('Laporan Tindakan Dokter'),
		'NO'				=> 	$base->getLang('No'),
		'DOCTOR'			=> 	$base->getLang('Nama Dokter'),
		'DOC'				=> 	$base->getLang('Nama Dokter'),
		'VDOC'				=> 	$cb_doc,
		'PERIODA'			=>	$base->getLang('Perioda'),
		'Tampil'			=>	$base->getLang('Tampil'),
		'MRN'				=>	$base->getLang('No.RM'),
		'NAME'				=>	$base->getLang('Nama Pasien / No.RM'),
		'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
		'KODETREATMENT' 		=> 	$base->getLang('KODE'),
		'DATE' 				=> 	$base->getLang('Tanggal Tindakan'),
		'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
		'UNIT / DEPARTMENT' => 	$base->getLang('Unit / Departemen'),
		'DEPT' 				=> 	$base->getLang('Departemen'),
		'VDEPT'				=> 	$cb_dept,
		'Tutup'				=>	$base->getLang('Tutup'),
		'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
		'JASA SARANA'		=>	$base->getLang('Jasa Sarana'),
		'DOC_ID'			=>	$doc_id,
		'VSRCNAMA'			=>  $srcnama,
        
        'PASPUL'            => 	$base->getLang('Pasien Pulang'),
        'PENJAMIN'          => 	$base->getLang('Penjamin'),
        'VPASPUL'           =>  $cb_paspul,
        'VPENJAMIN'         =>  $cb_penjamin,
        'TYPE'            	=> 	$base->getLang('Type Registrasi'),
        'VTYPE' 			=>  $cbinp,
        'TYPE2' 			=>  $addtitle ,
		'USER'            	=> 	$base->getLang('Petugas'),
        'VUSER' 			=>  ucfirst($base->dbGetone("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid)),
        'DOKTER' 			=>  $base->getLang('Dokter'),
		//add cv
        'HOURS1'   	=> $dp->get_combo_option_hour($h1),
        'MINUTES1' 	=> $dp->get_combo_option_minute($i1),
        'HOURS2'   	=> $dp->get_combo_option_hour($h2),
        'MINUTES2' 	=> $dp->get_combo_option_minute($i2),
		));
		
		#$base->db->debug = true;
		
		if($did!='0')
		{
			$sql_filter = " AND c.current_dept_nr = ".$did;
		}
		
		if($srcnama!='')
		{
			$sqlsrcnama = " WHERE lower(nama) LIKE '%".$srcnama."%' ";
		}

		if($is_inp!='')
			$sqltype = " AND c.is_inpatient='$is_inp'";
		
		$search	= $this->get_var('search');		
		if($search=='1')
		{					
			
			if ($doc_id == 0) $sql = "SELECT a.nama,a.pid FROM list_dokter a";
			else $sql = "SELECT a.nama,a.pid FROM list_dokter a where a.pid = $doc_id";
					
			$rs_doc  = $base->dbQuery($sql);
			
			while (!$rs_doc->EOF)
			{
			
			$doc_id=$rs_doc->fields['pid'];
				  
			$sql = "SELECT DISTINCT * FROM 
					  (SELECT
						c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, a.potongan::INTEGER, a.cost_dr::INTEGER, a.sales_rs::INTEGER,
						(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
						(a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
						d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname
						, replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description
						,(CASE WHEN a.bphid=3 THEN (SELECT x.tdkcode::TEXT FROM poly_tdk_list x WHERE x.ptiid=a.base_id )
						WHEN a.bphid=4 THEN (SELECT z.lpid::TEXT FROM laboratory_param z WHERE z.lpid=a.base_id )
						WHEN a.bphid=5 THEN (SELECT y.rsid::TEXT FROM radiologi_setup y WHERE y.rsid=a.base_id )
						WHEN a.bphid=27 THEN (SELECT aa.mmid::TEXT FROM mcu_module aa WHERE aa.mmid=a.base_id )
						ELSE '-' END) as kodetreatment
						, (COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note
						, (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
						, to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date
						,a.input_date as input_datex
						, a.create_time
						, (CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
								WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
								ELSE '-' END) AS no_visit
						, (CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
								ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
								END ) AS doc_tax_rate
						, (CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
												WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)'
								ELSE '' END) AS note_kelas
						,'lunas bulan ini'::TEXT as catatan
						, (CASE WHEN c.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix
											FROM vhotel_allbed x
											WHERE x.hbid=c.current_bed_nr)
								ELSE j.name_short END) AS dept_name
						, h.name_real as treat_doctor
					FROM 
						bill_patient_row a LEFT JOIN person h ON a.doctor_id = h.pid
						, regpatient c LEFT JOIN doctor_schedule cc ON cc.dsid = c.dsid
						, person d,  emp e,  bill_patient_header g, department j
					WHERE
						--DATE(a.input_date) BETWEEN date('$start') AND date('$end')
						DATE(a.input_date) BETWEEN '$start' AND '$end'
						AND (CASE WHEN cc.start_hour = 0 THEN '00' ELSE cc.start_hour::varchar END) >= '".$h1."' 
                        AND (CASE WHEN cc.start_minute = 0 THEN '00' ELSE cc.start_minute::varchar END) >= '".$m1."'
                        AND (CASE WHEN cc.end_hour = 0 THEN '00' ELSE cc.end_hour::varchar END) <= '".$h2."'
                        AND (CASE WHEN cc.end_minute = 0 THEN '00' ELSE cc.end_minute::varchar END) <= '".$m2."'
						AND (COALESCE(a.cost_dr,0) > 0 OR (COALESCE(a.cost_dr,0) <=0 and a.bill_type = 'f'))
						AND e.pid=".$doc_id."
						AND ((CASE WHEN (a.bphid = 5) THEN
										(
										  SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd
											WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
										 )
									ELSE
										(CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
									END =".$doc_id." AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND a.doctor_id=".$doc_id.")
												 OR (a.bphid=14 AND a.doctor_id=".$doc_id."))
						AND a.regpid=c.regpid 
						AND c.pid=d.pid 
						AND a.bphid=g.bphid 
						AND j.did=c.current_dept_nr
						
						".$sqltype;
				
				$sql .= "	) ax ".$sqlsrcnama." ORDER BY ax.no_reg, ax.input_date, ax.description ";
				#$sql .= "	) ax ".$sqlsrcnama." ORDER BY ax.input_datex ";
				
			#	echo '<pre>'.$sql.'</pre>';
		
			
		if(!empty($this->P))  
			$arr=$this->P;
		else if(!empty($this->Q)) 
			$arr=$this->Q;
    
    // add---------------
			$p = new TeraNavbar($base,'row');
			#$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('is_excel')==1)
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  /*//$rs = $base->dbquery($sql);
			 // $rs = $p->Execute($sql,20,20);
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
					#$tpl->assign('row',$base->getLang('Data Tidak Ada'));
				}*/

				$p = new TeraNavbar($base);
				$maxnum = 400000;
				$rs = $p->Execute($sql,$maxnum,$maxnum);
				
				foreach($this->P as $k => $v)
				{
					if($k!='row') $add_link .= "&".$k."=".$v;
				}
				$link = "&cmd=report_tindakan_dokter_list&search=1".$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link;
				$l= "";
				$links = $p->getlinks("all","on");
	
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
			}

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
			
			if($rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'VNO'				=> "",
					'VDATE'				=> "",
					'VDOCTOR'			=> "",
					'VMRN'				=> "",
					'VNAME'				=> "",
					'VREGISTRATION_NO'	=> "",
					'VDEPARTMENT'		=> "",
					'VTREATMENT'		=> "",
					'VKODETREATMENT'	=> "",
					'VTREATDR'			=> "",
					'VJASA_DOKTER'		=> "",
					'VSALES_RS'			=> ""
					));
			}
			
			while(!$rs->EOF)
			{
				if($rs->fields['no_reg']==$no_reg_tmp)
				{
					$doctor_name = '';
					$mrn = '';
					$nama = '';
					$no_reg = '';
				}
				else
				{
					$doctor_name = $this->_get_doctor_name($base,$doc_id);
					$mrn = $rs->fields['mrn'];
					$nama = $rs->fields['nama'];
					$no_reg = $rs->fields['no_reg'];				
				}
				
				$tpl->assignDynamic('row',array(
					'VNO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
					'VDATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VDOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
					'VMRN'				=> $mrn, #$rs->fields['mrn'],
					'VNAME'				=> $nama, #$rs->fields['nama'],
					'VREGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
					'VDEPARTMENT'		=> $rs->fields['dept_name'],
					'VTREATMENT'		=> $rs->fields['description'],
					'VKODETREATMENT'		=> $rs->fields['kodetreatment'],
					'VTREATDR'			=> $rs->fields['treat_doctor'],
					'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
					'VSALES_RS'		=> ($this->get_var('is_excel')=='1')?$rs->fields['sales_rs']:$this->format_money($base, $rs->fields['sales_rs']),
				));
				$total_doktor += $rs->fields['cost_dr'];
				$total_rs += $rs->fields['sales_rs'];
				$no_reg_tmp = $rs->fields['no_reg'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			  $rs_doc->moveNext();
			  
			  $tpl->assign(array(
			  		'VTOTAL_DOKTER'	=> ($this->get_var('is_excel')=='1')? $total_doktor : str_replace('Rp. ','',$this->format_money($base,$total_doktor)),
					'VTOTAL_RS'		=> ($this->get_var('is_excel')=='1')? $total_rs : str_replace('Rp. ','',$this->format_money($base,$total_rs)),
					'TOTAL'			=>$base->getlang('Total'),
			  ));
			  
			}
		}
		else
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="8">tidak ada data</td></tr>');
			$tpl->assign('PREVNEXT','');
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
    function sub_report_tindakan_dokter_list_lama_bingit($base)
	{
        set_time_limit(0);
		//$base->db->debug = true;
		if($this->get_var('is_excel')==1)
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter_excel.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}
		else
		{
			$tpl = $base->_get_tpl('report_tindakan_dokter.html');
		}	
		
		$tpl->defineDynamicBlock('row');
		$doc_id  = $this->get_var('doc_id','0');
		$did     = $this->get_var('did');
		$srcnama = $this->get_var('srcnama');
        $paspul  = $this->get_var('paspul');
			
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);	
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
		));	
		
		$sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
		
		//$sql = "(SELECT 'ALL',0) UNION ALL (SELECT name_formal, did FROM department WHERE dept_type = '0' ORDER BY name_formal)";
		//$sql = "(SELECT 'ALL',0) UNION ALL (SELECT name_formal,did FROM poly_list WHERE did IN (select did from poly_tdk_sub) ORDER BY name_formal)";
        //icep 25-04-12
        $sql = "(SELECT 'ALL' AS name_formal,0 AS did ORDER BY name_formal)
			UNION
			(SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
            --dept_type = '0' AND
            is_del = FALSE AND is_inactive = FALSE ORDER BY name_short) order by name_formal,did";
        $rs  = $base->dbQuery($sql);
		$cb_dept = $rs->GetMenu2('did',$did,false,false,0, '');
        
        $sql = "(SELECT 'ALL',0) UNION ALL (SELECT 'Ya',1) UNION ALL (SELECT 'Tidak',2)";
		$rs  = $base->dbQuery($sql);
		$cb_paspul = $rs->GetMenu2('paspul',$paspul,false,false,0, '');
        
        $res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
        FROM insurance_firm a,firm_type b 
        WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
        AND a.end_date >= now()  AND a.is_del is not TRUE
		ORDER BY LOWER(a.ifirm_name)");
        $cb_penjamin = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),true, false, 0, 'class="textbox"');
		
		$tpl->assign(array(
		'JUDUL'		        =>	$base->getLang('Laporan Tindakan Dokter'),
		'NO'				=> 	$base->getLang('No'),
		'DOCTOR'			=> 	$base->getLang('Nama Dokter'),
		'DOC'				=> 	$base->getLang('Nama Dokter'),
		'VDOC'				=> 	$cb_doc,
		'PERIODA'			=>	$base->getLang('Perioda'),
		'Tampil'			=>	$base->getLang('Tampil'),
		'MRN'				=>	$base->getLang('No.RM'),
		'NAME'				=>	$base->getLang('Nama Pasien / No.RM'),
		'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
		'KODETREATMENT' 		=> 	$base->getLang('KODE'),
		'DATE' 				=> 	$base->getLang('Tanggal Tindakan'),
		'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
		'UNIT / DEPARTMENT' => 	$base->getLang('Unit / Departemen'),
		'DEPT' 				=> 	$base->getLang('Departemen'),
		'VDEPT'				=> 	$cb_dept,
		'Tutup'				=>	$base->getLang('Tutup'),
		'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
		'JASA SARANA'		=>	$base->getLang('Jasa Sarana'),
		'DOC_ID'			=>	$doc_id,
		'VSRCNAMA'			=>  $srcnama,
        
        'PASPUL'            => 	$base->getLang('Pasien Pulang'),
        'PENJAMIN'          => 	$base->getLang('Penjamin'),
        'VPASPUL'           =>  $cb_paspul,
        'VPENJAMIN'         =>  $cb_penjamin,
		));
		
		#$base->db->debug = true;
		
		if($did!='0')
		{
			$sql_filter = " AND c.current_dept_nr = ".$did;
		}
		
		if($srcnama!='')
		{
			$sqlsrcnama = " WHERE lower(nama) LIKE '%".$srcnama."%' ";
		}
		
		$search	= $this->get_var('search');		
		if($search=='1')
		{					
			
			if ($doc_id == 0) $sql = "SELECT a.nama,a.pid FROM list_dokter a";
			else $sql = "SELECT a.nama,a.pid FROM list_dokter a where a.pid = $doc_id";
					
			$rs_doc  = $base->dbQuery($sql);
			
			while (!$rs_doc->EOF)
			{
			
			$doc_id=$rs_doc->fields['pid'];
				  
			$sql = "SELECT DISTINCT * FROM 
					  (SELECT
						c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, a.potongan::INTEGER, a.cost_dr::INTEGER, a.sales_rs::INTEGER,
						(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
						(a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
						d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname
						, replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description
						,(CASE WHEN a.bphid=3 THEN (SELECT x.tdkcode::TEXT FROM poly_tdk_list x WHERE x.ptiid=a.base_id )
						WHEN a.bphid=4 THEN (SELECT z.lpid::TEXT FROM laboratory_param z WHERE z.lpid=a.base_id )
						WHEN a.bphid=5 THEN (SELECT y.rsid::TEXT FROM radiologi_setup y WHERE y.rsid=a.base_id )
						WHEN a.bphid=27 THEN (SELECT aa.mmid::TEXT FROM mcu_module aa WHERE aa.mmid=a.base_id )
						ELSE '-' END) as kodetreatment
						, (COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note
						, (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
						, to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date
						,a.input_date as input_datex
						, a.create_time
						, (CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
								WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
								ELSE '-' END) AS no_visit
						, (CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
								ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
								END ) AS doc_tax_rate
						, (CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
												WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)'
								ELSE '' END) AS note_kelas
						,'lunas bulan ini'::TEXT as catatan
						, (CASE WHEN c.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix
											FROM vhotel_allbed x
											WHERE x.hbid=c.current_bed_nr)
								ELSE j.name_short END) AS dept_name
						, h.name_real as treat_doctor
					FROM 
						bill_patient_row a LEFT JOIN person h ON a.doctor_id = h.pid, regpatient c, person d,  emp e,  bill_patient_header g, department j
					WHERE
						--DATE(a.input_date) BETWEEN date('$start') AND date('$end')
						DATE(a.input_date) BETWEEN '$start' AND '$end'
						AND (COALESCE(a.cost_dr,0) > 0 OR (COALESCE(a.cost_dr,0) <=0 and a.bill_type = 'f'))
						AND e.pid=".$doc_id."
						AND ((CASE WHEN (a.bphid = 5) THEN
										(
										  SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd
											WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
										 )
									ELSE
										(CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
									END =".$doc_id." AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND a.doctor_id=".$doc_id.")
												 OR (a.bphid=14 AND a.doctor_id=".$doc_id."))
						AND a.regpid=c.regpid 
						AND c.pid=d.pid 
						AND a.bphid=g.bphid 
						AND j.did=c.current_dept_nr
						
						".$sql_filter;		
				
				$sql .= "	) ax ".$sqlsrcnama." ORDER BY ax.no_reg, ax.input_date, ax.description ";
				#$sql .= "	) ax ".$sqlsrcnama." ORDER BY ax.input_datex ";
				
			#	echo '<pre>'.$sql.'</pre>';
		
			
		if(!empty($this->P))  
			$arr=$this->P;
		else if(!empty($this->Q)) 
			$arr=$this->Q;
    
    // add---------------
			$p = new TeraNavbar($base,'row');
			#$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('is_excel')==1)
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  /*//$rs = $base->dbquery($sql);
			 // $rs = $p->Execute($sql,20,20);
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
					#$tpl->assign('row',$base->getLang('Data Tidak Ada'));
				}*/

				$p = new TeraNavbar($base);
				$maxnum = 400000;
				$rs = $p->Execute($sql,$maxnum,$maxnum);
				
				foreach($this->P as $k => $v)
				{
					if($k!='row') $add_link .= "&".$k."=".$v;
				}
				$link = "&cmd=report_tindakan_dokter_list&search=1".$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link;
				$l= "";
				$links = $p->getlinks("all","on");
	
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
			}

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
			
			if($rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'VNO'				=> "",
					'VDATE'				=> "",
					'VDOCTOR'			=> "",
					'VMRN'				=> "",
					'VNAME'				=> "",
					'VREGISTRATION_NO'	=> "",
					'VDEPARTMENT'		=> "",
					'VTREATMENT'		=> "",
					'VKODETREATMENT'	=> "",
					'VTREATDR'			=> "",
					'VJASA_DOKTER'		=> "",
					'VSALES_RS'			=> ""
					));
			}
			
			while(!$rs->EOF)
			{
				if($rs->fields['no_reg']==$no_reg_tmp)
				{
					$doctor_name = '';
					$mrn = '';
					$nama = '';
					$no_reg = '';
				}
				else
				{
					$doctor_name = $this->_get_doctor_name($base,$doc_id);
					$mrn = $rs->fields['mrn'];
					$nama = $rs->fields['nama'];
					$no_reg = $rs->fields['no_reg'];				
				}
				
				$tpl->assignDynamic('row',array(
					'VNO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
					'VDATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VDOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
					'VMRN'				=> $mrn, #$rs->fields['mrn'],
					'VNAME'				=> $nama, #$rs->fields['nama'],
					'VREGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
					'VDEPARTMENT'		=> $rs->fields['dept_name'],
					'VTREATMENT'		=> $rs->fields['description'],
					'VKODETREATMENT'		=> $rs->fields['kodetreatment'],
					'VTREATDR'			=> $rs->fields['treat_doctor'],
					'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
					'VSALES_RS'		=> ($this->get_var('is_excel')=='1')?$rs->fields['sales_rs']:$this->format_money($base, $rs->fields['sales_rs']),
				));
				$total_doktor += $rs->fields['cost_dr'];
				$total_rs += $rs->fields['sales_rs'];
				$no_reg_tmp = $rs->fields['no_reg'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			  $rs_doc->moveNext();
			  
			  $tpl->assign(array(
			  		'VTOTAL_DOKTER'	=> ($this->get_var('is_excel')=='1')? $total_doktor : str_replace('Rp. ','',$this->format_money($base,$total_doktor)),
					'VTOTAL_RS'		=> ($this->get_var('is_excel')=='1')? $total_rs : str_replace('Rp. ','',$this->format_money($base,$total_rs)),
					'TOTAL'			=>$base->getlang('Total'),
			  ));
			  
			}
		}
		else
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="12">tidak ada data</td></tr>');
			$tpl->assign('PREVNEXT','');
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_report_vaksin($base)
	{
        //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
		set_time_limit(0);
		$is_excel = $this->get_var('is_excel');
		$is_rekap = $this->get_var('is_rekap'); 
		
		if($is_excel==1)
		{
			if($is_rekap!=''){
				$tpl = $base->_get_tpl('report_vaksin_rekap_excel.html');
			}else{
				$tpl = $base->_get_tpl('report_vaksin_excel.html');	
			}
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
			$tpl->assign('PRINT','');
		}
		else if($is_excel==2)
		{
			if($is_rekap!=''){
				$tpl = $base->_get_tpl('report_vaksin_rekap_excel.html');
			}else{
				$tpl = $base->_get_tpl('report_vaksin_excel.html');	
			}
			$tpl->assign('PRINT','window.print();');
		}
		else
		{
			if($is_rekap!=''){
				$tpl = $base->_get_tpl('report_vaksin_rekap.html');
			}else{
				$tpl = $base->_get_tpl('report_vaksin.html');
			}
		}
		$tpl->defineDynamicBlock('row');
		$doc_id  = $this->get_var('doc_id','0');
		$did     = $this->get_var('did');
		$srcnama = $this->get_var('srcnama');
        $paspul  = $this->get_var('paspul');
		$dp = new dateparse;
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
		$sql = "(SELECT '','') UNION ALL (SELECT 'Rekap Tindakan','1') UNION ALL (SELECT 'Rekap Dokter','2')";
		$rs  = $base->dbQuery($sql);
		$cbrekap = $rs->GetMenu2('is_rekap',$is_rekap,false,false,0, '');
		
		$tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
		'CBREKAP' => $cbrekap,
		));	
		
		$sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, '');
		
        //icep 25-04-12
        $sql = "(SELECT 'ALL' AS name_formal,0 AS did ORDER BY name_formal) UNION 
				(SELECT name_short,did FROM department 
				 WHERE is_dept_list IN ('2','3') 
				   AND is_del = FALSE AND is_inactive = FALSE ORDER BY name_short) 
				 ORDER BY name_formal,did";
        $rs  = $base->dbQuery($sql);
		$cb_dept = $rs->GetMenu2('did',$did,false,false,0, '');
        
        $sql = "(SELECT 'ALL',0) UNION ALL (SELECT 'Ya',1) UNION ALL (SELECT 'Tidak',2)";
		$rs  = $base->dbQuery($sql);
		$cb_paspul = $rs->GetMenu2('paspul',$paspul,false,false,0, '');
        
		$ifirm_id = $this->get_var('ifirm_id');
        $res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
				FROM insurance_firm a,firm_type b 
				WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
				AND a.end_date >= now()  AND a.is_del is not TRUE
				ORDER BY LOWER(a.ifirm_name)");
        $cb_penjamin = $res_firm->getMenu2('ifirm_id', $ifirm_id,true, false, 0, 'class="textbox"');
		
		$tpl->assign(array(
		'JUDUL'		        =>	$base->getLang('Laporan Vaksin'),
		'NO'				=> 	$base->getLang('No'),
		'DOCTOR'			=> 	$base->getLang('Nama Dokter'),
		'DOC'				=> 	$base->getLang('Nama Dokter'),
		'VDOC'				=> 	$cb_doc,
		'PERIODA'			=>	$base->getLang('Perioda'),
		'Tampil'			=>	$base->getLang('Tampil'),
		'MRN'				=>	$base->getLang('No.RM'),
		'NAME'				=>	$base->getLang('Nama Pasien / No.RM'),
		'TREATMENT' 		=> 	$base->getLang('TINDAKAN'),
		'KODETREATMENT' 	=> 	$base->getLang('KODE'),
		'DATE' 				=> 	$base->getLang('Tanggal Tindakan'),
		'REGISTRATION NO.'	=> 	$base->getLang('no.registrasi'),
		'UNIT / DEPARTMENT' => 	$base->getLang('Unit / Departemen'),
		'DEPT' 				=> 	$base->getLang('Departemen'),
		'VDEPT'				=> 	$cb_dept,
		'Tutup'				=>	$base->getLang('Tutup'),
		'JASA DOKTER'		=>	$base->getLang('Jasa Dokter'),
		'JASA SARANA'		=>	$base->getLang('Jasa Sarana'),
		'DOC_ID'			=>	$doc_id,
		'VSRCNAMA'			=>  $srcnama,
        'PASPUL'            => 	$base->getLang('Pasien Pulang'),
        'PENJAMIN'          => 	$base->getLang('Penjamin'),
        'VPASPUL'           =>  $cb_paspul,
        'VPENJAMIN'         =>  $cb_penjamin,
		));
		
		
		if($is_rekap!='')
		{
			$addsql = "";
			if($is_rekap=='1'){ 
				$select = " pt.tdkname, "; 
				$group  = " pt.tdkname"; 
			}elseif($is_rekap=='2'){
				$select = " pt.tdkname, q.name_real as namadok, "; 
				$group  = " pt.tdkname, q.name_real "; 
			}
			
			if($paspul=='1') $addsql .= " AND c.is_discharged = 't' "; 
			elseif($paspul=='2') $addsql .= " AND c.is_discharged = 'f' "; 
			if($doc_id!='0') $addsql .= " AND a.doctor_id = ".$doc_id; 
			if($ifirm_id!='') $addsql .= " AND c.ifirm_id = ".$ifirm_id; 
			if($did!='0') $addsql .= " AND c.current_dept_nr = ".$did;
			if($srcnama!='') $addsql .= " AND lower(p.pid::TEXT ||p.name_real|| COALESCE(c.name_bebas,'')) LIKE '%".$srcnama."%' ";
			
			$sql = "SELECT $select count(a.bprid) as banyak,
						   SUM(a.cost_dr) as jasadr, SUM(a.sales_rs) as jasars 
					FROM bill_patient_row a 
					INNER JOIN poly_tdk_list pt ON (pt.ptiid=a.base_id  AND a.bphid = 3 AND pt.is_vaksin IS TRUE) 
					INNER JOIN regpatient c ON a.regpid = c.regpid 
					INNER JOIN person q ON a.doctor_id = q.pid 
					LEFT JOIN person p ON c.pid = p.pid 
					WHERE 1=1  AND DATE(a.input_date) BETWEEN date('$start') AND date('$end') 
					$addsql 
					GROUP BY $group "; 
			//echo '<pre>'.$sql.'</pre>'; 
			$rs = $base->dbquery($sql);
			if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="12">tidak ada data</td></tr>');
				$tpl->assign(array(
				'PREVNEXT' 		=> '',
				'TOTAL' 		=> '',
				'VTOTAL_DOKTER' => '',
				'VTOTAL_RS' 	=> '',
				));
			}
			else
			{
				$no = 1;
				while (!$rs->EOF)
				{
					$tpl->assignDynamic('row',array(
					'VNO'				=> $no,
					'VDATE'				=> '',
					'VDOCTOR'			=> '',
					'VMRN'				=> '',
					'VNAME'				=> '',
					'VREGISTRATION_NO'	=> '',
					'VDEPARTMENT'		=> '',
					'VTREATMENT'		=> $rs->fields['tdkname'],
					'VKODETREATMENT'	=> '',
					'VTREATDR'			=> $rs->fields['namadok'],
					'VJML'				=> $rs->fields['banyak'],
					'VJASA_DOKTER'		=> ($is_excel=='1')?$rs->fields['jasadr']:$this->format_money($base, $rs->fields['jasadr']),
					'VSALES_RS'		=> ($is_excel=='1')?$rs->fields['jasars']:$this->format_money($base, $rs->fields['jasars']),
					));
					$total_doktor += $rs->fields['jasadr'];
					$total_rs += $rs->fields['jasars']; 
					$no++;
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
				$tpl->assign(array(
				'VTOTAL_DOKTER' => ($is_excel=='1')?$total_doktor:$this->format_money($base, $total_doktor),
				'VTOTAL_RS' 	=> ($is_excel=='1')?$total_rs:$this->format_money($base, $total_rs),
				));
			}
		}
		else
		{
			//yg ini coding nurutan tindakan dokter copas beud 
			//ane nambah is vaksin doang, algona pake loop on loop dan itu kurang bagus :)) harus dibenerin konsep querynya biar enak di customize dan cepet... mangga bilih bade ngebenerin 
			if($did!='0') $sql_filter = " AND c.current_dept_nr = ".$did;
			if($srcnama!='') $sqlsrcnama = " WHERE lower(nama) LIKE '%".$srcnama."%' ";
			$search	= $this->get_var('search');		
			if($search=='1')
			{	
				/*
				if($doc_id == 0)
				{
					$sql = "SELECT a.nama,a.pid FROM list_dokter a";
				}
				else
				{
					$sql = "SELECT a.nama,a.pid FROM list_dokter a where a.pid = $doc_id";
				}
				$rs_doc  = $base->dbQuery($sql);
				while (!$rs_doc->EOF)
				{
					$doc_id=$rs_doc->fields['pid'];
					$sql = "
					SELECT DISTINCT * 
					FROM (SELECT c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, 
								a.potongan::INTEGER, a.cost_dr::INTEGER, a.sales_rs::INTEGER,
								(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig, (a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
								d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname, 
								replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description,
								(CASE WHEN a.bphid=3 THEN 
									(SELECT x.tdkcode::TEXT FROM poly_tdk_list x WHERE x.ptiid=a.base_id )
								WHEN a.bphid=4 THEN (SELECT z.lpid::TEXT FROM laboratory_param z WHERE z.lpid=a.base_id )
								WHEN a.bphid=5 THEN (SELECT y.rsid::TEXT FROM radiologi_setup y WHERE y.rsid=a.base_id )
								WHEN a.bphid=27 THEN (SELECT aa.mmid::TEXT FROM mcu_module aa WHERE aa.mmid=a.base_id )
								ELSE '-' END) as kodetreatment, 
								(COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note, 
								(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor,
								to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date, a.create_time, 
								(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
								WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter) ELSE '-' END) AS no_visit, 
								(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
								ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate') END ) AS doc_tax_rate, 
								(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
								WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)' ELSE '' END) AS note_kelas,'lunas bulan ini'::TEXT as catatan, 
								(CASE WHEN c.is_inpatient='t' THEN (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=c.current_bed_nr) ELSE j.name_short END) AS dept_name, h.name_real as treat_doctor
						  FROM bill_patient_row a 
						  -- UNTUK VAKSIN
						  INNER JOIN poly_tdk_list pt ON pt.ptiid=a.base_id 
						  LEFT JOIN person h ON a.doctor_id = h.pid, 
						  regpatient c, person d,  emp e,  bill_patient_header g, department j
						  WHERE DATE(a.input_date) BETWEEN date('$start') AND date('$end')
							AND (a.cost_dr > 0 OR (a.cost_dr <=0 and a.bill_type = 'f'))
							AND e.pid=".$doc_id."
							AND ((CASE WHEN (a.bphid = 5) THEN
								 (SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id))
								ELSE (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END) END = ".$doc_id." AND a.bphid<>6 AND a.bphid<>14) OR 
								(a.bphid=6 AND bill_id=".$doc_id.") OR (a.bphid=14 AND a.doctor_id=".$doc_id."))
							AND a.regpid=c.regpid 
							AND c.pid=d.pid 
							AND a.bphid=g.bphid 
							AND j.did=c.current_dept_nr 
							
							-- untuk vaksin karena di treatment jd bphid 3 ama is vaksin true
							AND a.bphid = 3 
							AND pt.is_vaksin IS TRUE 
							 
							".$sql_filter;
					$sql .= " ) ax ".$sqlsrcnama." ORDER BY ax.no_reg, ax.input_date, ax.description ";
					//echo '<pre>'.$sql.'</pre>'; 
					if(!empty($this->P))  
						$arr=$this->P;
					else if(!empty($this->Q)) 
						$arr=$this->Q;
		
					// add---------------
					$p = new TeraNavbar($base,'row'); 
					if ($this->get_var('is_excel')==1)
					{
						$rs = $base->dbquery($sql); //ngga ada paging
					}
					else
					{
						$p = new TeraNavbar($base);
						$maxnum = 400000;
						$rs = $p->Execute($sql,$maxnum,$maxnum);
						foreach($this->P as $k => $v)
						{
							if($k!='row') $add_link .= "&".$k."=".$v;
						}
						$link = "&cmd=report_tindakan_dokter_list&search=1".$add_link;
						global $QUERY_STRING;
						$QUERY_STRING = $link;
						$l= "";
						$links = $p->getlinks("all","on");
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
					}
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

					if($rs->EOF)
					{
						$tpl->assignDynamic('row',array(
						'VNO'				=> "",
						'VDATE'				=> "",
						'VDOCTOR'			=> "",
						'VMRN'				=> "",
						'VNAME'				=> "",
						'VREGISTRATION_NO'	=> "",
						'VDEPARTMENT'		=> "",
						'VTREATMENT'		=> "",
						'VKODETREATMENT'	=> "",
						'VTREATDR'			=> "",
						'VJASA_DOKTER'		=> "",
						'VSALES_RS'			=> ""
						));
					}
				
					while(!$rs->EOF)
					{
						if($rs->fields['no_reg']==$no_reg_tmp)
						{
							$doctor_name = '';
							$mrn = '';
							$nama = '';
							$no_reg = '';
						}
						else
						{
							$doctor_name = $this->_get_doctor_name($base,$doc_id);
							$mrn = $rs->fields['mrn'];
							$nama = $rs->fields['nama'];
							$no_reg = $rs->fields['no_reg'];				
						}
					
						$tpl->assignDynamic('row',array(
						'VNO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
						'VDATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
						'VDOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
						'VMRN'				=> $mrn, #$rs->fields['mrn'],
						'VNAME'				=> $nama, #$rs->fields['nama'],
						'VREGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
						'VDEPARTMENT'		=> $rs->fields['dept_name'],
						'VTREATMENT'		=> $rs->fields['description'],
						'VKODETREATMENT'		=> $rs->fields['kodetreatment'],
						'VTREATDR'			=> $rs->fields['treat_doctor'],
						'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
						'VSALES_RS'		=> ($this->get_var('is_excel')=='1')?$rs->fields['sales_rs']:$this->format_money($base, $rs->fields['sales_rs']),
						));
						$total_doktor += $rs->fields['cost_dr'];
						$total_rs += $rs->fields['sales_rs'];
						$no_reg_tmp = $rs->fields['no_reg'];
						$tpl->parseConcatDynamic('row');
						$rs->moveNext();
					}
					$rs_doc->moveNext();
					$tpl->assign(array(
					'VTOTAL_DOKTER'	=> ($this->get_var('is_excel')=='1')? $total_doktor : str_replace('Rp. ','',$this->format_money($base,$total_doktor)),
					'VTOTAL_RS'		=> ($this->get_var('is_excel')=='1')? $total_rs : str_replace('Rp. ','',$this->format_money($base,$total_rs)),
					'TOTAL'			=>$base->getlang('Total'),
					));
				  
				}
				*/

				//icep, new update qry tanpa di looping by dokter, 01-09-2014
                //masih qry yang sama cuman edit dikit, tambahin tabel list_dokter
                if($doc_id != 0){
                    $addSQL_doc = " AND ld.pid='".$doc_id."'";
                }
                $sql = "
					SELECT DISTINCT * 
					FROM (SELECT c.no_reg,format_rm(c.pid)as mrn, a.regpid, a.bpid, a.bphid, 
								a.potongan::INTEGER, a.cost_dr::INTEGER, a.sales_rs::INTEGER,
								(CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig, (a.amount+a.potongan)::INTEGER as amount, a.numcount::INTEGER, myconcats(d.name_real, d.name_marga) as nama,
								d.pid, c.doctor_id, a.doctor_id AS doctor_id_bpr, g.hdrname, 
								replace(a.description, '['||get_doctor_name(a.doctor_id)||']', '') AS description,
								(CASE WHEN a.bphid=3 THEN 
									(SELECT x.tdkcode::TEXT FROM poly_tdk_list x WHERE x.ptiid=a.base_id )
								WHEN a.bphid=4 THEN (SELECT z.lpid::TEXT FROM laboratory_param z WHERE z.lpid=a.base_id )
								WHEN a.bphid=5 THEN (SELECT y.rsid::TEXT FROM radiologi_setup y WHERE y.rsid=a.base_id )
								WHEN a.bphid=27 THEN (SELECT aa.mmid::TEXT FROM mcu_module aa WHERE aa.mmid=a.base_id )
								ELSE '-' END) as kodetreatment, 
								(COALESCE(a.title, '-')||'.'||COALESCE(a.note, '-')) AS note, 
								(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor,
								to_char(a.input_date, 'YYYY-MM-DD HH24:MI') AS input_date, a.create_time, 
								(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
								WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter) ELSE '-' END) AS no_visit, 
								(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
								ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate') END ) AS doc_tax_rate, 
								(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x, hotel_room y, hotel_bed z 
								WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr), -1)=45 THEN '(Kelas III)' ELSE '' END) AS note_kelas,'lunas bulan ini'::TEXT as catatan, 
								(CASE WHEN c.is_inpatient='t' THEN (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=c.current_bed_nr) ELSE j.name_short END) AS dept_name, h.name_real as treat_doctor
						        ,get_name(ld.pid) as namadokter
                          FROM bill_patient_row a 
						  -- UNTUK VAKSIN
						  INNER JOIN poly_tdk_list pt ON pt.ptiid=a.base_id 
						  LEFT JOIN person h ON a.doctor_id = h.pid, 
						  regpatient c, person d,  emp e,  bill_patient_header g, department j
                           ,list_dokter ld
						  WHERE DATE(a.input_date) BETWEEN date('$start') AND date('$end')
							AND (a.cost_dr > 0 OR (a.cost_dr <=0 and a.bill_type = 'f'))
							AND e.pid=ld.pid
							AND ((CASE WHEN (a.bphid = 5) THEN
								 (SELECT dd.tester_id FROM radiologi_order cc,  radiologi_order_mst dd WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id))
								ELSE (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END) END = ld.pid AND a.bphid<>6 AND a.bphid<>14) OR 
								(a.bphid=6 AND bill_id=ld.pid) OR (a.bphid=14 AND a.doctor_id=ld.pid))
							AND a.regpid=c.regpid 
							AND c.pid=d.pid 
							AND a.bphid=g.bphid 
							AND j.did=c.current_dept_nr 
							
							-- untuk vaksin karena di treatment jd bphid 3 ama is vaksin true
							AND a.bphid = 3 
							AND pt.is_vaksin IS TRUE 
							".$addSQL_doc." 
							".$sql_filter;
					$sql .= " ) ax ".$sqlsrcnama." ORDER BY ax.no_reg, ax.input_date, ax.description ";
					//echo '<pre>'.$sql.'</pre>'; 
                    if(!empty($this->P))  $arr=$this->P;
                        else if(!empty($this->Q)) $arr=$this->Q;
                    foreach($arr as $k => $v)
                    {
                      if($k!='row' && $k!='mod')$add_link .= "&cmd=report_vaksin&search=1&".$k."=".$v;
                    }
                    $link .= $add_link;
                    //echo $link;
                    global $QUERY_STRING;
                    $QUERY_STRING = $link;
                    
                    $p = new TeraNavbar($base,'row');
                    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
                    if($is_excel==1)
                    {
                      $rs = $base->dbquery($sql); //ngga ada paging
                    }
                    else
                    {
                      //$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
                      $rs = $p->Execute($sql,400000,400000);
                    }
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
            
                    if ($rs->EOF) 
                        $tpl->assign('row',"<tr><td colspan='12'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
                    
                    while(!$rs->EOF)
					{
						if($rs->fields['no_reg']==$no_reg_tmp)
						{
							$doctor_name = '';
							$mrn = '';
							$nama = '';
							$no_reg = '';
						}
						else
						{
							$doctor_name = $rs->fields['namadokter'];
							$mrn = $rs->fields['mrn'];
							$nama = $rs->fields['nama'];
							$no_reg = $rs->fields['no_reg'];				
						}
					
						$tpl->assignDynamic('row',array(
						'VNO'				=> ($rs->fields['no_reg']==$no_reg_tmp)?'':++$no,
						'VDATE'				=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
						'VDOCTOR'			=> $doctor_name, #$this->_get_doctor_name($base,$doc_id),
						'VMRN'				=> $mrn, #$rs->fields['mrn'],
						'VNAME'				=> $nama, #$rs->fields['nama'],
						'VREGISTRATION_NO'	=> $no_reg, #$rs->fields['no_reg'],
						'VDEPARTMENT'		=> $rs->fields['dept_name'],
						'VTREATMENT'		=> $rs->fields['description'],
						'VKODETREATMENT'		=> $rs->fields['kodetreatment'],
						'VTREATDR'			=> $rs->fields['treat_doctor'],
						'VJASA_DOKTER'		=> ($this->get_var('is_excel')=='1')?$rs->fields['cost_dr']:$this->format_money($base, $rs->fields['cost_dr']),
						'VSALES_RS'		=> ($this->get_var('is_excel')=='1')?$rs->fields['sales_rs']:$this->format_money($base, $rs->fields['sales_rs']),
						));
						$total_doktor += $rs->fields['cost_dr'];
						$total_rs += $rs->fields['sales_rs'];
						$no_reg_tmp = $rs->fields['no_reg'];
						$tpl->parseConcatDynamic('row');
						$rs->moveNext();
					}
                    
                    $tpl->assign(array(
					'VTOTAL_DOKTER'	=> ($this->get_var('is_excel')=='1')? $total_doktor : str_replace('Rp. ','',$this->format_money($base,$total_doktor)),
					'VTOTAL_RS'		=> ($this->get_var('is_excel')=='1')? $total_rs : str_replace('Rp. ','',$this->format_money($base,$total_rs)),
					'TOTAL'			=>$base->getlang('Total'),
					));
			}
			else
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="12">tidak ada data</td></tr>');
				$tpl->assign(array(
				'PREVNEXT' 		=> '',
				'TOTAL' 		=> '',
				'VTOTAL_DOKTER' => '',
				'VTOTAL_RS' 	=> '',
				));
			}
		}
		$this->tpl = $tpl;
	}/*}}}*/

	//S: Rahmat 16 September 2015, New Report Treatment Doctor
	function sub_report_tindakan_dokter_list($base)
	{
		#if($_SESSION['userdata']->pid==1) $base->db->debug = true;

		if($this->get_var('is_excel')==1){
			$tpl = $base->_get_tpl('report_tindakan_dokter_prn_new.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');
		}elseif ($this->get_var('print')=='yes')
			$tpl = $base->_get_tpl('report_tindakan_dokter_prn_new.html');
		else
			$tpl = $base->_get_tpl('report_tindakan_dokter_new.html');

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$is_inp = $this->get_var('is_inp');
		$doc_id = $this->get_var('doc_id');
		$norm = $this->get_var('norm');
		$dsid = $this->get_var('dsid');

		$sql_type = "SELECT 'Rawat Inap' AS name, 't' AS id UNION SELECT 'Rawat Jalan' AS name, 'f' AS id";
		$rs_type = $base->dbQuery($sql_type);
		$cbtype = $rs_type->getMenu2('is_inp', $is_inp, true, false, 0, 'class=textbox id="is_inp" onchange="get_jadwal_dokter();"');

		$sql_doc = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rs_doc = $base->dbQuery($sql_doc);
		$cbdoc = $rs_doc->getMenu2('doc_id', $doc_id, true, false, 0, 'class=textbox id="doc_id" onchange="get_jadwal_dokter();"');

		$addSQL = "";
		if ($is_inp)
			$addSQL .= " AND c.is_inpatient='$is_inp'";

		if ($doc_id)
			$addSQL .= " AND (CASE WHEN a.bphid=5 THEN 
				    		(SELECT (CASE WHEN bb.rgrid=91 THEN aa.doc_op ELSE aa.tester_id END) AS doctor_id
				        	FROM radiologi_order aa, radiologi_setup bb 
				        	WHERE bb.rsid=aa.rsid AND aa.roid = a.bill_id)
						ELSE a.doctor_id END)=".$doc_id;

		if ($norm)
			$addSQL .= " AND c.pid=".$norm;

		if ($dsid)
			$addSQL .= " AND c.dsid=".$dsid;

		//query utama
		$sql = "SELECT c.pid, (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real || ' ' || d.title END) AS nama_pasien, c.no_reg, a.input_date, a.description, a.doctor_id, a.cost_dr,
					c.regpid
				FROM bill_patient_row a, person b, regpatient c
				LEFT JOIN person d ON (c.pid=d.pid)
				LEFT JOIN doctor_schedule e ON (c.dsid=e.dsid)
				WHERE b.pid=a.doctor_id AND c.regpid=a.regpid AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.cost_dr<>0 $addSQL
				ORDER BY c.regpid DESC, DATE(a.input_date) DESC, a.description, c.pid";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');
		else{
			$regpid = "";
			while (!$rs->EOF) {
				if ($regpid!=$rs->fields['regpid']) {
					$no = ++$i;
					$pid = $this->get_medical_record_id($rs->fields['pid']);
					$nama_pasien = $rs->fields['nama_pasien'];
					$no_reg = $rs->fields['no_reg'];
				}else{
					$no = "";
					$pid = "";
					$nama_pasien = "";
					$no_reg = "";
				}

				$tpl->assignDynamic('row', array(
					'VNO'			=> $no,
					'VMRN'			=> $pid,
					'VNAME'			=> $nama_pasien,
					'VNOREG'		=> $no_reg,
					'VDATE'			=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
					'VTREATMENT'	=> $rs->fields['description'],
					'VDOC2'			=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
					'VCOST_DR'		=> $this->format_money($base, $rs->fields['cost_dr']),
					'VREGPID'		=> $rs->fields['regpid'],
					'VDOC_ID'		=> $rs->fields['doctor_id'],
				));

				$regpid = $rs->fields['regpid'];
				$tot_cost_dr += $rs->fields['cost_dr'];

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$tpl->assign(array(
			'JUDUL'			=> $base->getLang('Laporan Tindakan Dokter'),
			'PERIODA'		=> $base->getLang('Periode'),
			'VTGL1'			=> $tgl1,
			'SAMPAI'		=> $base->getLang('Sampai'),
			'VTGL2'			=> $tgl2,
			'TYPE'			=> $base->getLang('Type Registrasi'),
			'CBTYPE'		=> $cbtype,
			'DOC'			=> $base->getLang('Nama Dokter'),
			'CBDOC'			=> $cbdoc,
			'MRN'			=> $base->getLang('No. RM'),
			'VRM'			=> $norm,
			'JAMPRAK'		=> $base->getLang('Jam Praktek'),
			'VDSID'			=> $dsid,
			'CARI'			=> $base->getLang('Cari'),
			'PRINT'			=> $base->getLang('Print'),
			'NO'			=> $base->getLang('No'),
			'NAME'			=> $base->getLang('Nama Pasien'),
			'NOREG'			=> $base->getLang('No. Registrasi'),
			'DATE'			=> $base->getLang('Tanggal Tindakan'),
			'TREATMENT'		=> $base->getLang('Nama Tindakan'),
			'COST_DR'		=> $base->getLang('Jasa Dokter'),
			'TOTAL'			=> $base->getLang('TOTAL'),
			'VTOTAL_DOKTER'	=> $this->format_money($base, $tot_cost_dr),
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	}/*}}}*/
	//E: Rahmat 16 September 2015, New Report Treatment Doctor

	//S: Rahmat 16 September 2015, Get Jadwal DOkter
	function sub_jadwal_dokter($base)
	{
		#$base->db->debug = true;

		$doctor_id = $this->get_var('doc_id');
		$tgl1 = $this->get_var('tgl1');
		$tgl2 = $this->get_var('tgl2');
		$dsid = $this->get_var('dsid');

		while (strtotime($tgl1) <= strtotime($tgl2)) {
			$tgl1 = date("d-m-Y", strtotime($tgl1));

			if ($stat) $koma = ',';
			$day .= $koma.$base->dbGetOne("SELECT EXTRACT(DOW FROM TIMESTAMP '$tgl1')");
			$stat = true;

	        $tgl1 = date("d-m-Y", strtotime("+1 day", strtotime($tgl1)));
		}

		$sql = "SELECT ((CASE WHEN a.weekday = 0 THEN 'Minggu' 
						WHEN a.weekday = 1 THEN 'Senin'
						WHEN a.weekday = 2 THEN 'Selasa'
						WHEN a.weekday = 3 THEN 'Rabu'
						WHEN a.weekday = 4 THEN 'Kamis'
						WHEN a.weekday = 5 THEN 'Jumat'
					ELSE 'Sabtu' END) || ', ' ||b.name_formal || ', ' || (a.start_hour || ':' || a.start_minute) || ' - ' || (a.end_hour || ':' || a.end_minute)) AS jadwal, a.dsid
				FROM doctor_schedule a, department b
				WHERE a.did = b.did AND pid=$doctor_id AND weekday IN ($day)
				ORDER BY a.weekday";
		$rs = $base->dbQuery($sql);
		
		$dtJSON = "";
		if(!$rs->EOF) {
			$combo = $rs->getMenu2('dsid', $dsid, true, false,0, 'class="textbox" id="dsid"');
		} else
			$combo = "Tidak Ada Jadwal";
		
		$dtJSON[] = array('combo' => $combo);

		die(json_encode($dtJSON));
	}
	//E: Rahmat 16 September 2015, Get Jadwal DOkter

	function sub_detail_tindakan_doker($base)/*{{{*/
	{	
        $regpid = $this->get_var('regpid');
        $doc_id = $this->get_var('doc_id');

        $cek_type = $base->dbGetone("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);

		switch ($cek_type){
	      	case 'f':
	        	$this->sub_detail_tindakan_doker_jalan($base);
	        	break;
	      	case 't':
	        	$this->sub_detail_tindakan_doker_inap($base);
	        	break;
	      	default:
	        	$this->sub_detail_tindakan_doker_jalan($base);
	        	break;
		}
	}/*{{{*/

	function sub_detail_tindakan_doker_inap($base) /*{{{*/
	{
        #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('detail_tindakan_doker_inap.html');

        if ($this->get_var('xls')=='t') {
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
        }

        $tpl->defineDynamicBlock('row');
        $dp = new dateparse;
        $doc_id = $this->get_var('doc_id');
        $regpid = $this->get_var('regpid');

        $this->_fill_static_patient_admit($base,$tpl);

        $sql = "SELECT aa.name_real, aa.reg_date, aa.discharge_date, aa.pid, aa.ruang_Kelas AS kelas, aa.bphid, aa.hdrname, aa.description, aa.qty, aa.amount
				FROM (SELECT a.regpid, a.doctor_id, '' AS name_real, d.reg_date, (CASE WHEN d.discharge_date ISNULL THEN 'now()' ELSE d.discharge_date END) AS discharge_date, d.pid, 
						(g.class_name || '/' || (CASE WHEN d.current_dept_nr = 26 THEN 'ODC' ELSE f.room_prefix END) || ' ' || f.room_nr) AS ruang_Kelas, a.bphid, b.hdrname, 
						c.class_name AS description, SUM(a.numcount) AS qty, SUM(a.amount) AS amount, b.no_urut, a.hcid
					FROM bill_patient_row a, bill_patient_header b, hotel_class c, regpatient d, hotel_bed e, hotel_room f, hotel_class g
					WHERE b.bphid=a.bphid AND c.hcid=a.hcid AND d.regpid=a.regpid AND e.hbid=d.current_bed_nr AND f.hrid=e.hrid AND g.hcid=f.hcid AND a.bphid=8 AND a.cost_dr<>0 
					GROUP BY a.regpid, a.doctor_id, d.reg_date, d.discharge_date, d.pid, a.bphid, b.hdrname, a.hcid, c.class_name, d.current_dept_nr, f.room_prefix, f.room_nr, g.class_name,
						b.no_urut
					UNION
					SELECT a.regpid, a.doctor_id, c.name_real, b.reg_date, (CASE WHEN b.discharge_date ISNULL THEN 'now()' ELSE b.discharge_date END) AS discharge_date, b.pid, 
						(g.class_name || '/' || (CASE WHEN b.current_dept_nr = 26 THEN 'ODC' ELSE f.room_prefix END) || ' ' || f.room_nr) AS ruang_Kelas, a.bphid, d.hdrname, a.description, 
						(a.numcount)::INTEGER AS qty, a.amount, d.no_urut, a.hcid
					FROM bill_patient_row a, regpatient b
					LEFT JOIN person c ON (b.pid=c.pid), bill_patient_header d, hotel_bed e, hotel_room f, hotel_class g
					WHERE b.regpid=a.regpid AND d.bphid=a.bphid AND e.hbid=b.current_bed_nr AND f.hrid=e.hrid AND g.hcid=f.hcid AND a.bphid<>8 AND a.cost_dr<>0) aa
				WHERE aa.regpid=$regpid AND aa.doctor_id=$doc_id
				ORDER BY aa.no_urut, aa.bphid, aa.hcid, aa.description";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');
        else{
			$hdr = '';
        	while (!$rs->EOF) {
        		if ($hdr!=$rs->fields['bphid'])
        			$tr_hdr = '<tr><td colspan="4"><strong>'.strtoupper($rs->fields['hdrname']).'</strong></td></tr>';
        		else
        			$tr_hdr = "";

        		$harga_sat = ($rs->fields['amount']/$rs->fields['qty']);

        		$tpl->assignDynamic('row', array(
        			'TR_HDR'	=> $tr_hdr,
        			'VKET'		=> "&nbsp;- ".ucfirst($rs->fields['description']),
        			'VQTY'		=> $rs->fields['qty'],
        			'VNILAI'	=> $this->format_money($base, $harga_sat),
        			'VTOTAL'	=> $this->format_money($base, $rs->fields['amount']),
        		));

        		$hdr = $rs->fields['bphid'];
        		$total += $rs->fields['amount'];
        		$nama_pasien = ucfirst($rs->fields['name_real']);
	        	$date = $rs->fields['reg_date'];
	        	$date_exit =  $rs->fields['discharge_date'];
	        	$norm = $this->get_medical_record_id($rs->fields['pid']);
	        	$lamarawat = $base->dbGetone("SELECT EXTRACT (DAY FROM '$date_exit' - CAST('$date' AS timestamp))")." Hari";
	        	$ruang_Kelas = $rs->fields['kelas'];

        		$tpl->parseConcatDynamic('row');
        		$rs->moveNext();
        	}
        }

        $tpl->assign(array(
        	'TITLE'			=> $base->getLang('Rekap Dokter Rawat Inap'),
			'VNAMA_PASIEN'	=> $nama_pasien,
			'VTANGGAL'		=> $dp->dbtstamp2stringina($date),
			'VRM'			=> $norm,
			'VLAMARAWAT'	=> $lamarawat,
			'VRUANG_KELAS'	=> $ruang_Kelas,
			'VTOTALL'		=> $this->format_money($base, $total),
        ));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_tindakan_doker_jalan($base) /*{{{*/
	{
        #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('detail_tindakan_doker_jalan.html');

        if ($this->get_var('xls')=='t') {
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
        }

        $dp = new dateparse;
        $tpl->defineDynamicBlock(array('row1', 'row2'));
        $doc_id = $this->get_var('doc_id');
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        $dsid = $this->get_var('dsid');
        $tgl = date('Y-m-d');

        $this->_fill_static_patient_admit($base,$tpl);

        if ($dsid!='') {
        	$addWHERE = " AND b.dsid=".$dsid;
        	$addGROUP = ", b.dsid";
        }

        $sql = "SELECT a.regpid, SUM(a.numcount) AS jml_tdk, (CASE WHEN c.is_vaksin IS TRUE THEN COUNT(a.bprid) ELSE 0 END) AS tdk_vaksin, SUM(a.cost_dr) AS pay, 
        			SUM(a.cost_dr_orig-a.cost_dr) AS free, (CASE WHEN c.is_vaksin IS TRUE THEN SUM(a.cost_dr) ELSE 0 END) AS tot_vaksin, d.start_hour, d.start_minute, d.end_hour, 
        			d.end_minute
				FROM bill_patient_row a, regpatient b, poly_tdk_list c, doctor_schedule d
				WHERE b.regpid=a.regpid AND c.ptiid=a.base_id AND d.dsid=b.dsid AND a.bphid=3 AND a.doctor_id=$doc_id AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') 
					AND COALESCE(a.cost_dr,0) <> 0 $addWHERE
				GROUP BY a.regpid, c.is_vaksin, d.start_hour, d.start_minute, d.end_hour, d.end_minute $addGROUP
				ORDER BY a.regpid";
        $rs = $base->dbQuery($sql);

        $totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        if ($rs->EOF)
        	$totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        else{
        	$noreg = "";
        	while (!$rs->EOF) {
        		$start_hour = ($rs->fields['start_hour']<10) ? '0'.$rs->fields['start_hour'] : $rs->fields['start_hour'];
        		$start_minute = ($rs->fields['start_minute']<10) ? '0'.$rs->fields['start_minute'] : $rs->fields['start_minute'];
        		$end_hour = ($rs->fields['end_hour']<10) ? '0'.$rs->fields['end_hour'] : $rs->fields['end_hour'];
        		$end_minute = ($rs->fields['end_minute']<10) ? '0'.$rs->fields['end_minute'] : $rs->fields['end_minute'];

        		$jamprak = $start_hour.":".$start_minute." - ".$end_hour.":".$end_minute;

        		if ($noreg!=$rs->fields['regpid'])
        			$totpas += 1;
        		else
        			$totpas += 0;

        		$totfree += $rs->fields['free'];
        		$totpay += $rs->fields['pay'];
        		$totvak += $rs->fields['tdk_vaksin'];
        		$totalvak += $rs->fields['tot_vaksin'];
        		$tottdk += $rs->fields['jml_tdk'];
        		$noreg = $rs->fields['regpid'];

	        	$rs->moveNext();
	        }

	        $totall = $totpay;
        }

        if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

        $sql = "SELECT COALESCE(c.is_vaksin,'f') AS is_vaksin, c.tdkname, SUM(a.numcount)::INTEGER AS qty, SUM(a.cost_dr) AS cost_dr
				FROM bill_patient_row a, regpatient b, poly_tdk_list c, doctor_schedule d
				WHERE b.regpid=a.regpid AND c.ptiid=a.base_id AND d.dsid=b.dsid AND a.bphid=3 AND a.doctor_id=$doc_id AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') 
					AND COALESCE(a.cost_dr,0) <> 0 $addWHERE
				GROUP BY COALESCE(c.is_vaksin,'f'), c.tdkname $addGROUP
				ORDER BY c.tdkname";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

        while (!$rs->EOF) {
        	if ($rs->fields['is_vaksin']=='t') {
        		$tpl->assignDynamic('row1', array(
        			'TVDKNAME'	=> "&nbsp;- ".ucfirst($rs->fields['tdkname']),
        			'VQTY'		=> $rs->fields['qty'],
        			'VJD'		=> $this->format_money($base, $rs->fields['cost_dr']),
        		));

        		$totqty += $rs->fields['qty'];
        		$totjd += $rs->fields['cost_dr'];
        		$tpl->parseConcatDynamic('row1');
        	}else{
        		$tpl->assignDynamic('row2', array(
        			'TVDKNAME2'	=> "&nbsp;- ".ucfirst($rs->fields['tdkname']),
        			'VQTY2'		=> $rs->fields['qty'],
        			'VJD2'		=> $this->format_money($base, $rs->fields['cost_dr']),
        		));

        		$totqty2 += $rs->fields['qty'];
        		$totjd2 += $rs->fields['cost_dr'];
        		$tpl->parseConcatDynamic('row2');
        	}

        	$rs->moveNext();
        }

        $tpl->assign(array(
        	'TITLE'		=> $base->getLang('Rekap Dokter Rawat Jalan'),
			'VTANGGAL'	=> $dp->dbtstamp2stringina($tgl),
			'VJAMPRAK'	=> $jamprak,
			'VTOTPAS'	=> $totpas,
			'VFREE'		=> $this->format_money($base, $totfree),
			'VPAYMENT'	=> $this->format_money($base, $totpay),
			'VVAKSIN'	=> $totvak,
			'VTOTVAK'	=> $this->format_money($base, $totalvak),
			'VJML'		=> $tottdk,
			'VTOTQTY'	=> $totqty,
			'VTOTJD'	=> $this->format_money($base, $totjd),
			'VTOTQTY2'	=> $totqty2,
			'VTOTJD2'	=> $this->format_money($base, $totjd2),
			'VTOTALL'	=> $this->format_money($base, $totall),
        ));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_tindakan_doker_jalan_lama($base) /*{{{*/
	{
        #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('detail_tindakan_doker_jalan.html');

        if ($this->get_var('xls')=='t') {
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
        }

        $dp = new dateparse;
        $tpl->defineDynamicBlock(array('row1', 'row2'));
        $doc_id = $this->get_var('doc_id');
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        $dsid = $this->get_var('dsid');
        $tgl = date('Y-m-d');

        $this->_fill_static_patient_admit($base,$tpl);

        if ($dsid!='') {
        	$addWHERE = " AND b.dsid=".$dsid;
        	$addGROUP = ", b.dsid";
        }

        $sql = "SELECT a.regpid, SUM(a.numcount) AS jml_tdk, (CASE WHEN c.is_vaksin IS TRUE THEN COUNT(a.bprid) ELSE 0 END) AS tdk_vaksin, SUM(a.cost_dr) AS pay, 
        			SUM(a.cost_dr_orig-a.cost_dr) AS free, (CASE WHEN c.is_vaksin IS TRUE THEN SUM(a.cost_dr) ELSE 0 END) AS tot_vaksin, d.start_hour, d.start_minute, d.end_hour, 
        			d.end_minute
				FROM bill_patient_row a, regpatient b, poly_tdk_list c, doctor_schedule d
				WHERE b.regpid=a.regpid AND c.ptiid=a.base_id AND d.dsid=b.dsid AND a.doctor_id=$doc_id AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addWHERE
				GROUP BY a.regpid, c.is_vaksin, d.start_hour, d.start_minute, d.end_hour, d.end_minute $addGROUP
				ORDER BY a.regpid";
        $rs = $base->dbQuery($sql);

        $totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        if ($rs->EOF)
        	$totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        else{
        	$noreg = "";
        	while (!$rs->EOF) {
        		$start_hour = ($rs->fields['start_hour']<10) ? '0'.$rs->fields['start_hour'] : $rs->fields['start_hour'];
        		$start_minute = ($rs->fields['start_minute']<10) ? '0'.$rs->fields['start_minute'] : $rs->fields['start_minute'];
        		$end_hour = ($rs->fields['end_hour']<10) ? '0'.$rs->fields['end_hour'] : $rs->fields['end_hour'];
        		$end_minute = ($rs->fields['end_minute']<10) ? '0'.$rs->fields['end_minute'] : $rs->fields['end_minute'];

        		$jamprak = $start_hour.":".$start_minute." - ".$end_hour.":".$end_minute;

        		if ($noreg!=$rs->fields['regpid'])
        			$totpas += 1;
        		else
        			$totpas += 0;

        		$totfree += $rs->fields['free'];
        		$totpay += $rs->fields['pay'];
        		$totvak += $rs->fields['tdk_vaksin'];
        		$totalvak += $rs->fields['tot_vaksin'];
        		$tottdk += $rs->fields['jml_tdk'];
        		$noreg = $rs->fields['regpid'];

	        	$rs->moveNext();
	        }

	        $totall = $totpay;
        }

        if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

        $sql = "SELECT c.is_vaksin, c.tdkname, SUM(a.numcount)::INTEGER AS qty
				FROM bill_patient_row a, regpatient b, poly_tdk_list c, doctor_schedule d
				WHERE b.regpid=a.regpid AND c.ptiid=a.base_id AND d.dsid=b.dsid AND a.doctor_id=$doc_id AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addWHERE
				GROUP BY c.is_vaksin, c.tdkname $addGROUP
				ORDER BY c.tdkname";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

        while (!$rs->EOF) {
        	if ($rs->fields['is_vaksin']=='t') {
        		$tpl->assignDynamic('row1', array(
        			'TVDKNAME'	=> "&nbsp;- ".ucfirst($rs->fields['tdkname']),
        			'VQTY'		=> ucfirst($rs->fields['qty']),
        		));

        		$tpl->parseConcatDynamic('row1');
        	}else{
        		$tpl->assignDynamic('row2', array(
        			'TVDKNAME2'	=> "&nbsp;- ".ucfirst($rs->fields['tdkname']),
        			'VQTY2'		=> ucfirst($rs->fields['qty']),
        		));

        		$tpl->parseConcatDynamic('row2');
        	}

        	$rs->moveNext();
        }

        $tpl->assign(array(
        	'TITLE'		=> $base->getLang('Rekap Dokter Rawat Jalan'),
			'VTANGGAL'	=> $dp->dbtstamp2stringina($tgl),
			'VJAMPRAK'	=> $jamprak,
			'VTOTPAS'	=> $totpas,
			'VFREE'		=> $this->format_money($base, $totfree),
			'VPAYMENT'	=> $this->format_money($base, $totpay),
			'VVAKSIN'	=> $totvak,
			'VTOTVAK'	=> $this->format_money($base, $totalvak),
			'VJML'		=> $tottdk,
			'VTOTALL'	=> $this->format_money($base, $totall),
        ));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_detail_tindakan_doker_jalan_old($base) /*{{{*/
	{
        #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('detail_tindakan_doker_jalan.html');

        if ($this->get_var('xls')=='t') {
        	header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Doctor_Treatment.xls');

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
        }

        $dp = new dateparse;
        $doc_id = $this->get_var('doc_id');
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        $dsid = $this->get_var('dsid');
        $tgl = date('Y-m-d');

        $this->_fill_static_patient_admit($base,$tpl);

        if ($dsid!='') {
        	$addWHERE = " AND b.dsid=".$dsid;
        	$addGROUP = ", b.dsid";
        }

        $sql = "SELECT a.regpid, SUM(a.numcount) AS jml_tdk, (CASE WHEN c.is_vaksin IS TRUE THEN COUNT(a.bprid) ELSE 0 END) AS tdk_vaksin, SUM(a.cost_dr) AS pay, 
        			SUM(a.cost_dr_orig-a.cost_dr) AS free, d.start_hour, d.start_minute, d.end_hour, d.end_minute
				FROM bill_patient_row a, regpatient b, poly_tdk_list c, doctor_schedule d
				WHERE b.regpid=a.regpid AND c.ptiid=a.base_id AND d.dsid=b.dsid AND a.doctor_id=$doc_id AND DATE(a.input_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addWHERE
				GROUP BY a.regpid, c.is_vaksin, d.start_hour, d.start_minute, d.end_hour, d.end_minute $addGROUP
				ORDER BY a.regpid";
        $rs = $base->dbQuery($sql);

        $totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        if ($rs->EOF)
        	$totpas = $totfree = $totpay = $totvak = $tottdk = $totall = 0;
        else{
        	$noreg = "";
        	while (!$rs->EOF) {
        		$start_hour = ($rs->fields['start_hour']<10) ? '0'.$rs->fields['start_hour'] : $rs->fields['start_hour'];
        		$start_minute = ($rs->fields['start_minute']<10) ? '0'.$rs->fields['start_minute'] : $rs->fields['start_minute'];
        		$end_hour = ($rs->fields['end_hour']<10) ? '0'.$rs->fields['end_hour'] : $rs->fields['end_hour'];
        		$end_minute = ($rs->fields['end_minute']<10) ? '0'.$rs->fields['end_minute'] : $rs->fields['end_minute'];

        		$jamprak = $start_hour.":".$start_minute." - ".$end_hour.":".$end_minute;

        		if ($noreg!=$rs->fields['regpid'])
        			$totpas += 1;
        		else
        			$totpas += 0;

        		$totfree += $rs->fields['free'];
        		$totpay += $rs->fields['pay'];
        		$totvak += $rs->fields['tdk_vaksin'];
        		$tottdk += $rs->fields['jml_tdk'];
        		$noreg = $rs->fields['regpid'];

	        	$rs->moveNext();
	        }

	        $totall = $totpay;
        }

        if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="4" align="center">Data Tidak Ditemukan</td></tr>');

        $tpl->assign(array(
        	'TITLE'		=> $base->getLang('Rekap Dokter Rawat Jalan'),
			'VTANGGAL'	=> $dp->dbtstamp2stringina($tgl),
			'VJAMPRAK'	=> $jamprak,
			'VTOTPAS'	=> $totpas,
			'VFREE'		=> $this->format_money($base, $totfree),
			'VPAYMENT'	=> $this->format_money($base, $totpay),
			'VVAKSIN'	=> $totvak,
			'VJML'		=> $tottdk,
			'VTOTALL'	=> $this->format_money($base, $totall),
        ));

		$this->tpl = $tpl;
	}/*}}}*/

	function _fill_static_patient_admit($base,&$tpl)/*{{{*/
    {
    	$doc_id = $this->get_var('doc_id');
    	$nama_doc = $this->_get_doctor_name($base, $doc_id);

    	$tpl->assign(array(
		'NAMERS'		=> $base->dbGetone("SELECT data FROM configs WHERE confname='company_name'"),
    		'RSADD'			=> $base->dbGetone("SELECT data FROM configs WHERE confname='company_address'"),
    		'PRINT'			=> $base->getLang('Print'),
        	'CLOSE'			=> $base->getLang('Close'),
        	'XLS'			=> $base->getLang('XLS'),
        	'NAMA_DOKTER'	=> $base->getLang('Nama Dokter'),
        	'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
        	'TANGGAL'		=> $base->getLang('Tanggal'),
        	'RM'			=> $base->getLang('No. RM'),
        	'LAMARAWAT'		=> $base->getLang('Lama Rawat'),
        	'RUANG_KELAS'	=> $base->getLang('Ruang / Kelas'),
        	'KET'			=> $base->getLang('Keterangan'),
        	'QTY'			=> $base->getLang('Jumlah'),
        	'NILAI'			=> $base->getLang('Nilai'),
        	'TOTAL'			=> $base->getLang('Total'),
		'TOTAL2'		=> $base->getLang('TOTAL PENDAPATAN'),
        	'VONLOAD'		=> 'window.print();',
        	'JAMPRAK'		=> $base->getLang('Jam Praktek'),
        	'TOTPAS'		=> $base->getLang('Total Pasien'),
        	'FREE'			=> $base->getLang('Pasien Free'),
        	'PAYMENT'		=> $base->getLang('Pasien Bayar'),
        	'VAKSIN'		=> $base->getLang('Tindakan Vaksin'),
        	'JML'			=> $base->getLang('Tindakan'),
		'SUBTOTAL'		=> $base->getLang('Subtotal'),
        	'VNAMA_DOKTER'	=> $nama_doc,
        	'BY'			=> $base->getLang('Dicetak Oleh : (').ucfirst($base->dbGetone("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid)).")",
        	'VDOC'			=> "(".$nama_doc.")",
        	'URLXLS'		=> $_SERVER['REQUEST_URI'].'&xls=t',
		));
    }/*}}}*/
}
?>
