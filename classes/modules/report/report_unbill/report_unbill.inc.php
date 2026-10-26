<?php
/****************************************************
	Hari/Tanggal : Senin 10 Sep 2007]
  @author  Yuniar Kurniawan  <yuniar@terakorp.com>
	@modified  Chairil Dahran  <chairil@terakorp.com> 2008-03-19
****************************************************/

loadClass('dateparse');
class report_unbill extends report
{
	var $tpl = "";
	var $modname = "Report Unbill";
	var $errormsg="";
	
	function report_unbill(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_unbill: base class not loaded");

    
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_unbill: no submenu '$submenu' function");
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
    else return $this->sub_report_unbill($base);
  }/*}}}*/


  function sub_report_unbill_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Setup'));
    $tpl->defineDynamicBlock('lst');

    $menus = array(
      $base->getLang('Unbill') => "?mod=report_unbill&".MYSID,
      $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,

      );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

 	function sub_report_unbill_OLD($base)/*{{{*/
	{
		$is_inp = $this->get_var('is_inp', 'f');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			if($is_inp=='f') $row = 'outpatient';
			else $row = 'inpatient';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill_'.$row.'.xls');
			if($is_inp=='f') {
				$tpl=$base->_get_tpl('report_unbill_out_exc.html');
				$addsql1 = " AND i.is_inpatient='f'";
				$addsql2 = " AND z.is_inpatient='f'";
			} else {
				$tpl=$base->_get_tpl('report_unbill_in_exc.html');
				$addsql1 = " AND i.is_inpatient='t'";
				$addsql2 = " AND z.is_inpatient='t'";
			}
			// CSS. haekal 2007-09-13
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			if($is_inp=='f') {
				$tpl=$base->_get_tpl('report_unbill_out.html');
				$addsql1 = " AND i.is_inpatient='f'";
				$addsql2 = " AND z.is_inpatient='f'";
			} else {
				$tpl=$base->_get_tpl('report_unbill_in.html');
				$addsql1 = " AND i.is_inpatient='t'";
				$addsql2 = " AND z.is_inpatient='t'";
			}
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);				
		$sql = "
				SELECT a.pid, myconcats(a.name_real, a.name_marga) AS nama
					   , b.reg_date, b.regpid,b.nama_bebas
					   , (SELECT c.ifirm_name FROM insurance_firm c
						  WHERE c.ifirm_id=b.ifirm_id) as firm_name
					   , (SELECT myconcats(e.room_prefix, myconcats(room_location, e.room_nr))
						  FROM hotel_bed d, hotel_room e
						  WHERE e.hrid=d.hrid AND d.hbid=b.current_bed_nr) as bed
					   , b.current_bed_nr,b.is_inpatient, b.is_discharged
					   , (
						 (SELECT SUM(c.amount + c.discount) FROM bill_patient_row c
						  WHERE (c.bpid IS NULL OR c.is_billed='f')
								AND c.regpid=b.regpid
						  )
						  -
						  (
						   CASE WHEN
								(SELECT SUM(f.amount)
								 FROM bill_patient_payment f
									  JOIN bill_patient g ON (g.bpid=f.bpid AND g.regpid=b.regpid)
								 ) IS NULL THEN
								 0
						   ELSE
							   (SELECT SUM(f.amount)
								 FROM bill_patient_payment f
									  JOIN bill_patient g ON (g.bpid=f.bpid AND g.regpid=b.regpid)
								 )
						   END
						  )
						 ) as total_unpaid
				FROM person a
					 JOIN regpatient b ON
								(
								  a.pid=b.pid AND a.is_doctor='f' AND
								  a.is_nurse='f' AND (a.is_emp='f' OR a.is_emp='t') AND
								  b.parent_regpid IS NULL				
								)
				WHERE
					  (
						 (SELECT SUM(c.amount + c.discount) FROM bill_patient_row c
						  WHERE (c.bpid IS NULL OR c.is_billed='f')
								AND c.regpid=b.regpid
						  )
						  -
						  (
						   CASE WHEN
								(SELECT SUM(f.amount)
								 FROM bill_patient_payment f
									  JOIN bill_patient g ON (g.bpid=f.bpid AND g.regpid=b.regpid)
								 ) IS NULL THEN
								 0
						   ELSE
							   (SELECT SUM(f.amount)
								 FROM bill_patient_payment f
									  JOIN bill_patient g ON (g.bpid=f.bpid AND g.regpid=b.regpid)
								 )
						   END
						  )
						 ) > 0
						 AND b.is_inpatient='{$is_inp}'
						 AND date(b.reg_date) >= '{$dt['start']}'
						 AND date(b.reg_date) <= '{$dt['end']}'
				ORDER BY b.reg_date DESC,LOWER(a.name_real),b.regpid DESC
				";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$vno = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				if($pid==$rs->fields['pid']) {
					$mrn = '';
					$nama = '';
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['pid']);
					$nama = ($rs->fields['pid']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$vno,
					'MRN'			=>	$mrn,
					'NAME'			=>	$nama,
					'ADM DATE'		=>	$adm_date. ' ' . $time,					
					'CORP CODE'		=>	$rs->fields['firm_name'],
					'WARD'			=>	$rs->fields['bed'],
					'TOTAL'			=>	$this->format_money($base, $rs->fields['total_unpaid']),
				));
				
				$pid = $rs->fields['pid'];
				$vtotal += $rs->fields['total_unpaid'];
				$tpl->parseConcatDynamic('row');
				$vno++;
				$rs->moveNext();
			}
		}
		
		if($is_inp=='f') {
			$out = 'selected';
			$in = '';
			$tipe = 'OUTPATIENT';
		} else {
			$out = '';
			$in = 'selected';
			$tipe = 'INPATIENT';
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_unbill&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'NO'			=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	$base->getLang('Unbill Report'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
			'OUT'			=>	$out,
			'IN'			=>	$in,
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'TIME'			=>	$base->getLang('Jam Masuk'),
			'CORP CODE'		=>	$base->getLang('Kode Perusahaan'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'			=>	$base->getLang('Total'),
			'VTOTAL'		=>	$this->format_money($base, $vtotal),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
		));
		
		$this->tpl=$tpl;	
	}/*}}}*/	
	
	//sebelum UOB
	function sub_report_unbill_10092012($base)/*{{{*/
	{	
    //$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
	
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_unbill_new.html');
			
		$this->info_rs($base, $tpl);
		$startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);
			$tpl->defineDynamicBlock('row');
			$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);				
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
		
		$orderx		= $this->get_var('orderx');
	
		// update by dikdik	
		$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);		
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}

		$sql_old = "SELECT 
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) > 0 
				 order by date(b.reg_date) $orderx";	

    if ($is_inp!='') $addsql_inp = "AND b.is_inpatient='".$is_inp."'";

    $sql = "SELECT SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,COALESCE(e.regpid,0)) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , COALESCE(e.bpid,0)) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0
                  
      ) aaa
      LEFT JOIN regpatient b ON (aaa.regpid=b.regpid)
      LEFT JOIN person c ON (b.pid=c.pid)
      WHERE 1=1 $adrm $addsql_inp
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
      order by date(b.reg_date) $orderx";
    
		//echo "<pre>".$sql."</pre>";
		
		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				$rs = $base->dbQuery($sql);
			}
			else
			{
				foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}	
						
				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}	
						
				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}
		
		$tpl->assign('PREVNEXT',$l);
			
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> $vno,
				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
				'NAME'			=> $rs->fields['name_real'],
				'NOREG'			=> $rs->fields['no_reg'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($from=='ar')
		{
			$action = '?mod=report_unbill&from=ar&'.MYSID;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&from=report&'.MYSID;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
		}
		
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	$base->getLang('Laporan Unbill'),
			'PERIODA'				=>	$base->getLang('S/D Tanggal'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Subtotal This Page'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_report_unbil_old($base) /*{{{*/
	{	
    //$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_unbill_new.html');
			
	$this->info_rs($base, $tpl);
    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $tpl->Assign('TGL',$startdate);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);				
    $startdate_arr = explode('-',$startdate);
    $dt = array(
      'd2' => $startdate_arr[0],
      'm2'  => $startdate_arr[1],
      'y2' => $startdate_arr[2],
      'end' => $dp->iddate2isodate($startdate),
    );
	
	$orderx		= $this->get_var('orderx');
// update by dikdik	
	$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
	$carinama  = strtoupper($namerm);
	$key_parse	= substr($carinama,0,4);		
	if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid='$carinama'";
				}
			}
		}else {
		$adrm	= "";
		}

//end update dikdik

		
/*		$sql = "SELECT SUM(a.amount) AS amount,a.regpid,b.pid,format_rm(b.pid)AS mrn,b.no_reg,c.name_real
										,b.reg_date
										,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
									 ,(CASE WHEN b.is_inpatient='t' THEN
													(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
										 ELSE
													(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
										 END) AS location
						FROM   bill_patient_row a, regpatient b, person c
						WHERE  b.regpid=a.regpid AND c.pid=b.pid
									 AND DATE(a.input_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									 AND a.is_paket='f'
									 AND (
											 a.bpid NOT IN(SELECT x.bpid FROM bill_patient x
																		 WHERE DATE(x.bill_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."')
											 OR
											 a.bpid IS NULL
											 )
											 ";
		$sql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
		$sql .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,ifirm_name,location
						 ORDER BY b.reg_date";
*/	
		$sql = "SELECT 
		-- SUM(CASE WHEN a.real_amount<>0 THEN a.real_amount-a.discount ELSE a.amount+a.potongan END) AS amount
		-- start dikdik
		SUM(CASE WHEN a.ifirm_id is null THEN a.amount-a.discount ELSE a.amount+a.potongan END) AS amount
		-- end dikdik
		,a.regpid,b.pid,format_rm(c.pid)AS mrn,b.no_reg
                  ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
									 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
									 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
									 ,(CASE WHEN b.is_inpatient='t' THEN
													(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
										 ELSE
													(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
										 END) AS location
						FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON bp.bpid=a.bpid,
									 regpatient b, person c
						WHERE  b.regpid=a.regpid AND c.pid=b.pid
									 --AND DATE(a.input_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									 AND DATE(a.input_date) <= '".$dt['end']."'
									 AND a.is_paket='f'
									 AND (
											 a.bpid IS NULL
											 OR
											(COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."')
											 )
                   AND a.bphid<>32
				   $adrm
				   											 ";
		$sql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    //special, tidak ada unbill dibawah bulan desember ...
    $sql .= " AND DATE(a.input_date)>DATE('2007-11-30')";
		$sql .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
      HAVING SUM(CASE WHEN a.real_amount<>0 THEN a.real_amount-a.discount ELSE a.amount+a.potongan END)>0 order by date(b.reg_date) $orderx";	
    
		//echo "<pre>".$sql."</pre>";

    if ($this->get_var('startdate')!='')
  		$rs = $base->dbQuery($sql);
    else
    {
      //die($startdate);
      //dummy
  		$rs = $base->dbQuery('select 1 where 1=2');
    }
		
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'				=> $vno,
				'MRN'				=> ($rs->fields['pid']==0)?'<b>[OTC]</b>&nbsp;':$rs->fields['mrn'].'&nbsp;',
				'NAME'			=> $rs->fields['name_real'],
				'NOREG'			=> $rs->fields['no_reg'],
				'ADM DATE'	=> $rs->fields['reg_date'],
				'CORP CODE'	=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	$base->getLang('Laporan Unbill'),
			'PERIODA'				=>	$base->getLang('S/D Tanggal'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Total'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'namehead'					=>	"NAMA / RM",
			'ACTION'			=> '?mod=report_unbill&'.MYSID,
			'SID'						=>	MYSID,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/

	function sub_report_unbill($base)/*{{{*/
	{
		// if($this->S['userdata']->pid=='1')$base->db->debug = true;

		/*
		set_time_limit(600);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror
		 */

		$dp = new dateparse;

		$is_inp 		= $this->get_var('is_inp');
		$is_excel 		= $this->get_var('is_excel');
		$from 			= $this->get_var('from');
		$is_discharged 	= $this->get_var('is_discharge');
		$no_reg = $this->get_var('no_reg');

		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');

		}
		else{
			$tpl=$base->_get_tpl('report_unbill_new.html');
		}

		//check dulu sudah available ngga table cache nya
		$use_cache = 'false';
		$addcachesql = "";
		$cache_ada = $base->dbGetOne("SELECT EXISTS (
		SELECT 1
		FROM information_schema.tables 
		WHERE table_schema = 'public'      
		AND table_name = 'custom_billing_summary' 
		)");
		if ($cache_ada == 't') 
		{
			$tglcache = $base->dbGetOne("SELECT MAX(refreshed_at) FROM custom_billing_summary");
			if ($tglcache != '')
			{
				$use_cache = $this->get_var('use_cache','true','txt');
				$addcachesql = "SELECT 'Cache ($tglcache)', 'true' UNION ALL ";
			}
		} 

		$rscache = $base->dbquery("$addcachesql SELECT 'Real Time', 'false' ");
		$select_cache = $rscache->getMenu2('use_cache', $use_cache, false, false, 0, 'class="textbox" id="use_cache"');
		$tpl->assign('SELECT_CACHE', $select_cache);

		$this->info_rs($base, $tpl);

		$tpl->defineDynamicBlock(array('row'));
        $startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);

		$orderx		= $this->get_var('orderx');

		// update by dikdik
		$namerm 	= str_replace('-','',trim($this->get_var('namerm')));

		if($namerm != '')
			$sql_filter		= " AND bb.pid::varchar||UPPER(cc.name_real)||UPPER(COALESCE(bb.nama_bebas,'')) like '%".strtoupper($namerm)."%'";

         //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

		$firm = $this->get_var('firm');
        $sqlf = "SELECT aa.* 
					FROM 
						(SELECT ' - Asuransi' AS ifirm_name, -1 AS ifirm_id UNION
						SELECT ' - JKN / BPJS' AS ifirm_name, -2 AS ifirm_id UNION
						SELECT ' - UMUM' AS ifirm_name, -3 AS ifirm_id UNION
						SELECT a.ifirm_name,a.ifirm_id FROM insurance_firm a WHERE a.ftid NOT IN (7,8)) aa
					ORDER BY (CASE WHEN aa.ifirm_id < 0 THEN aa.ifirm_id ELSE 1 END), aa.ifirm_name   ";
		$rsf = $base->dbQuery($sqlf);

		$poly     = $this->get_var('did','');
		$sqd = "SELECT name_formal,did FROM department where did IN(15,16,57) OR  dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
        $rd = $base->dbquery($sqd);
        $vdept = $rd->getMenu2('did', $poly, true, false, 0, 'class="textbox"');

		 $tpl->assign(array(
		 	'ASCCHK'		=> ($orderx=='ASC') ? 'selected' : '',
		 	'DESCCHK'		=> ($orderx=='DESC') ? 'selected' : '',
		 	'CARINAMA'		=> $this->get_var('namerm'),
			'VNO_REG'		=> $no_reg,
			'VKELAS'		=> $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
			'COMBORUANGAN'	=> $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
			'CMBFIRM'		=> $rsf->getMenu2('firm', $firm, true, false, 0, 'class="textbox" id="firm"'),
			'VDEPT'		=> $vdept,
			));


		if($is_discharged!='')
			$sql_filter .=   " AND bb.is_discharged='{$is_discharged}'";

		if($is_inp!='')
			$sql_filter .=  " AND bb.is_inpatient='".$is_inp."'";

		if($poly!='')
			$sql_filter .= " AND bb.current_dept_nr ='".$poly."' ";


		if($this->get_var('kelas') != '')
		{
			$sql_filter .= " AND COALESCE(xx.hcid,0) = ".$this->get_var('kelas')."";
		}

		if($this->get_var('ruangan') != '')
		{
			$sql_filter .= " AND lower(xx.room_prefix) like lower('%".$this->get_var('ruangan')."%')";
		}

		if ($firm == -1)
			$sql_filter .= " AND COALESCE(bb.ifirm_id, 0) != 0 AND bb.ifirm_id != ".$ifirm_bpjs;
		elseif ($firm ==-2)
			$sql_filter .= " AND bb.ifirm_id = ".$ifirm_bpjs;
		elseif ($firm == -3)
			$sql_filter .= " AND COALESCE(bb.ifirm_id, 0) = 0";
		elseif ($firm > 0)
			$sql_filter .= " AND bb.ifirm_id = ".$firm;

		if($startdate!='' && $use_cache != true) 
			$sql_filter = $sql_filter . " AND DATE(a.trans_date) <= '".$startdate."'";

		if($no_reg != '')
			$sql_filter .= " AND bb.no_reg = '$no_reg'";

		//if($this->S['userdata']->pid==1) {
                        $sql = "SELECT *
FROM (
    SELECT
        bb.regpid,
        bb.pid,
        cc.pid AS mrn,
        bb.no_reg,
        CASE 
            WHEN bb.pid = 0 THEN bb.nama_bebas 
            ELSE cc.name_real 
        END AS name_real,
        ccc.name_real AS user_input,
        TO_CHAR(bb.reg_date, 'yyyy-mm-dd HH24:MI:SS') AS reg_date,
        x.ifirm_name,
        CASE 
            WHEN bb.is_inpatient = 't' 
                THEN xx.class_name || ' ' || xx.room_prefix
            ELSE xxx.name_short
        END AS location,
        bb.create_id,
        CASE 
            WHEN bb.is_inpatient = 't' THEN 'Ranap' 
            ELSE 'Rajal' 
        END AS type_kun,
        SUM(b.debet - b.credit) AS amount
        --,SUM(SUM(b.debet - b.credit)) 
        --    OVER (PARTITION BY bb.pid) AS total_pasien
    FROM gl_trans a
    JOIN gl_transdetail b ON a.gltid = b.gltid
    JOIN gl_coa c ON b.coaid = c.coaid
    LEFT JOIN bill_patient_row d 
        ON a.reff_id = d.bprid AND a.gttid = 3
    LEFT JOIN bill_patient e 
        ON a.reff_id = e.bpid AND a.gttid = 4
    LEFT JOIN regpatient bb 
        ON bb.regpid = (
            CASE 
                WHEN a.gttid = 3 THEN d.regpid 
                WHEN a.gttid IN (76,77) THEN b.regpid 
                ELSE e.regpid 
            END
        )
    LEFT JOIN person cc ON bb.pid = cc.pid
    LEFT JOIN person ccc ON bb.create_id = ccc.pid
    LEFT JOIN insurance_firm x ON x.ifirm_id = bb.ifirm_id
    LEFT JOIN vhotel_allbed xx ON xx.hbid = bb.current_bed_nr
    LEFT JOIN department xxx ON xxx.did = bb.current_dept_nr
    WHERE a.is_posted = 't'
      AND c.default_account = 'MY_AR_UNBILL'
      {$sql_filter}
    GROUP BY
        bb.regpid,
        bb.pid,
        cc.pid,
        bb.no_reg,
        CASE WHEN bb.pid = 0 THEN bb.nama_bebas ELSE cc.name_real END,
        ccc.name_real,
        TO_CHAR(bb.reg_date, 'yyyy-mm-dd HH24:MI:SS'),
        x.ifirm_name,
        CASE 
            WHEN bb.is_inpatient = 't' 
                THEN xx.class_name || ' ' || xx.room_prefix
            ELSE xxx.name_short
        END,
        bb.create_id,
        CASE 
            WHEN bb.is_inpatient = 't' THEN 'Ranap' 
            ELSE 'Rajal' 
        END
    HAVING ABS(SUM(b.debet - b.credit)) > 1
) z
--WHERE ROUND(z.total_pasien) <> 0
  --AND ROUND(z.amount) > 1
ORDER BY DATE(z.reg_date) {$orderx};";
        
		if ($use_cache == 'true') {
		$jointype = ' LEFT ';
        	$sql = "SELECT
						bb.*,
						CASE
							WHEN bb.pid = 0
							THEN bb.nama_bebas
							ELSE cc.name_real
						END AS name_real,
						ccc.name_real AS user_input,

						TO_CHAR(
							bb.reg_date,
							'yyyy-mm-dd : HH24:MI:SS'
						) AS reg_date,
						CASE
							WHEN bb.is_inpatient
							THEN 'Ranap'
							ELSE 'Rajal'
						END AS type_kun,
						x.ifirm_name,
						CASE
							WHEN bb.is_inpatient
							THEN xx.class_name || ' ' || xx.room_prefix
							ELSE dept.name_short
						END AS location
					FROM
					(
						SELECT
							rp.regpid,
							rp.pid,
							rp.no_reg,
							rp.reg_notes,
							rp.create_id,
							rp.ifirm_id,
							rp.reg_date,
							rp.current_bed_nr,
							rp.current_dept_nr,
							rp.is_inpatient,
							rp.nama_bebas,
							rp.is_discharged,
							SUM(cbs.amount) AS amount
						FROM custom_billing_summary cbs
						$jointype JOIN regpatient rp
							ON rp.regpid=cbs.regpid
						WHERE cbs.trans_date <= '$startdate' -- AND cbs.regpid=-999999
						GROUP BY
							rp.regpid,
							rp.pid,
							rp.no_reg,
							rp.reg_notes,
							rp.create_id,
							rp.ifirm_id,
							rp.reg_date,
							rp.current_bed_nr,
							rp.current_dept_nr,
							rp.is_inpatient,
							rp.nama_bebas,
							rp.is_discharged
							/* [AI] START */
                                                        HAVING ABS(SUM(cbs.amount)) > 1
                                                        /* [AI] END */
					) bb
					LEFT JOIN person cc
						ON cc.pid=bb.pid
					LEFT JOIN person ccc
						ON ccc.pid=bb.create_id
					LEFT JOIN insurance_firm x
						ON x.ifirm_id=bb.ifirm_id
					LEFT JOIN vhotel_allbed xx
						ON xx.hbid=bb.current_bed_nr
					LEFT JOIN department dept
						ON dept.did=bb.current_dept_nr
					WHERE 1=1
					$sql_filter
					$jenis_where
					ORDER BY bb.no_reg";
      	}
		
			//if($this->S['userdata']->pid==1) echo "<pre>".$sql."</pre>"; die();

		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				//$rs = $base->dbQuery($sql_old);
				$rs = $base->dbQuery($sql);
			}
			else
			{
				$rs = $base->dbQuery($sql);
				//$rs = $base->dbQuery($sql_old);
				/*foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}

				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}

				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link;
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}*/
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}

		$tpl->assign('PREVNEXT',$l);

		if($rs->EOF)
			$tpl->assign('row',$base->getLang('<tr><td class="table-content" colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF)
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> ($rs->fields['regpid'])?$vno:'',
				'MRN'			=> ($rs->fields['regpid'])?($this->get_medical_record_id($rs->fields['mrn'])):'',
				'NAME'			=> $rs->fields['name_real'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')? round($rs->fields['amount']):$this->format_money($base, $rs->fields['amount']),
				'VUSER'			=> ($rs->fields['regpid']) ? $rs->fields['user_input'] : $rs->fields['trans_type'],

				'VPID'			=> ($rs->fields['regpid'])?($this->get_medical_record_id($rs->fields['pid'])):'',
				'PID'			=> $rs->fields['pid'],
				'VNOTES'		=> $rs->fields['reg_notes'],
				'VREGPID'   	=> $rs->fields['regpid'],
				'VNOREG'    	=> $rs->fields['no_reg'],
				'VPATIENT'  	=> $rs->fields['name_real'],
				'VCHECKOUT' 	=> $rs->fields['reg_date'],
				'VBILL'  		=> $rs->fields['amount'],
				'VBARIS'  		=> $vno,
				'VDISMANUAL'		=> ($rs->fields['regpid'])?'':'hidden',
				'SID'			=> MYSID
			));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}

		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";

		if($from=='ar')
		{
			$action = '?mod=report_unbill&from=ar&'.MYSID;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&from=report&'.MYSID;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
		}

		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	strtoupper($base->getLang('Laporan Belum Simpan Transaksi (Belum Simpan Bill)')),
			'PERIODA'				=>	$base->getLang('Periode'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Sub Total'),
			'User Input'			=>	$base->getLang('User Input'),
			'VTOTAL'				=> ($is_excel == 1) ? $vtotal : $this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
			'IS_INP'		=>$is_inp,
			'cdischargef'		=>$is_discharged=='f'?'selected':'',
			'cdischarget'		=>$is_discharged=='t'?'selected':'',
			'header_excel'	=> ($is_excel == 1) ? $this->temp_kop_excel($base) : '',
		));

		if($this->use_db_mirror == 't') {
                        $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
                        $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
                        $base->db = $db; // kembalikan variabel $base->db ke state awal
                }

		$this->tpl=$tpl;


	} /*}}}*/


	function sub_report_unbill_old_20210303($base)/*{{{*/
	{
		//if($this->S['userdata']->pid=='1')$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
		$is_discharged=$this->get_var('is_discharge');
		$nama_penjamin = $this->get_var('penjamin');

		if ($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');

		}
		else{
			$tpl=$base->_get_tpl('report_unbill_new.html');
            //$tpl->defineDynamicBlock(array('row','penjamin'));
		}
		$this->info_rs($base, $tpl);
		  $tpl->defineDynamicBlock(array('row'));
        $startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);

		$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);

		$orderx		= $this->get_var('orderx');

		// update by dikdik
		$namerm 	= str_replace('-','',trim($this->get_var('namerm')));
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {


				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}
        if ($nama_penjamin=="-2"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id ISNULL";
		}
        if ($nama_penjamin=="-3"){
				//select NAME REAL
				$id_penjamin		= "";
		}

        if ($nama_penjamin=="-1"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id IS NOT NULL";
		}

        if (($nama_penjamin!="-3")&&($nama_penjamin!="-2")&&($nama_penjamin!="-1")){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id = '".$nama_penjamin."'";
		}
       if ($nama_penjamin==""){
                 //select NAME REAL
                 $id_penjamin    = ""; //" AND b.ifirm_id IS NOT NULL";
                     }


        $sql_penjamin = "SELECT a.ifirm_name,a.ifirm_id FROM insurance_firm a WHERE a.ftid=1
                        UNION
                        SELECT 'SEMUA UMUM DAN PERUSAHAAN' AS ifirm_name, '-3' AS ifirm_id
                        UNION
                        SELECT 'SEMUA UMUM' AS ifirm_name, '-2' AS ifirm_id
                        UNION
                        SELECT 'SEMUA PERUSAHAAN' AS ifirm_name, '-1' AS ifirm_id
                        ORDER BY ifirm_id, ifirm_name";
		$penjamin = $base->dbquery($sql_penjamin);
        $cmb2 = $penjamin->getmenu2('penjamin',$nama_penjamin,true,false,0,'class="textbox" id="penjamin"');

         //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);

		//menampilkan ruangan by rino
		#$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);
  //          while(!$penjamin->EOF){

  //              $cmb = "<option value = '".$penjamin->fields['ifirm_id']."' >".$penjamin->fields['ifirm_name']."</option>";
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$firm = $this->get_var('firm');
        $sqlf = "SELECT 'Asuransi' AS ifirm_name, 1 AS ifirm_id UNION
				SELECT 'JKN / BPJS' AS ifirm_name, $ifirm_bpjs AS ifirm_id UNION
				SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id
                ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

		$poly     = $this->get_var('did','');
		$sqd = "SELECT name_formal,did FROM department where did IN(15,16,57) OR  dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
                $rd = $base->dbquery($sqd);
                $vdept = $rd->getMenu2('did', $poly, true, false, 0, 'class="textbox"');

        	 $tpl->assign('PENJAMIN'	, $cmb2);
        	 $tpl->assign(array(
        	 	'VKELAS'		=> $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
				'COMBORUANGAN'	=> $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
				'CMBFIRM'		=> $rsf->getMenu2('firm', $firm, true, false, 0, 'class="textbox" id="firm"'),
				'VDEPT'		=> $vdept,
				));
 //               $tpl->assignDynamic('penjamin', array(
 //               'PENJAMIN'			=> $cmb,
//				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
//				'NAME'			=> $rs->fields['name_real'],
//				'ADM DATE'		=> $rs->fields['reg_date'],
//				'CORP CODE'		=> $rs->fields['ifirm_name'],
//				'WARD'			=> $rs->fields['location'],
//				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
//				'VUSER'			=> $base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}"),
//
//				'VPID'			=> $this->get_medical_record_id($rs->fields['pid']),
//				'VNOTES'		=> $rs->fields['reg_notes'],
//				'VREGPID'   	=> $rs->fields['regpid'],
//				'VNOREG'    	=> $rs->fields['no_reg'],
//				'VPATIENT'  	=> $rs->fields['name_real'],
//				'VCHECKOUT' 	=> $rs->fields['reg_date'],
//				'VBILL'  		=> $rs->fields['amount'],
//				'VBARIS'  		=> $vno,
//				'SID'			=> MYSID
//            ));
//			//
           // $tpl->parseConcatDynamic('penjamin');
			//$penjamin->moveNext();

   //     }
		$sql_old = "SELECT max(b.reg_notes) as reg_notes,
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm $id_penjamin
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) <> 0
				 order by date(b.reg_date) $orderx";

	$addsql = $is_discharged ? " and b.is_discharged='{$is_discharged}'" : "";
	$addsql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";

	if($poly!='')
			$addsql .= " AND b.current_dept_nr ='".$poly."' ";


	if($this->get_var('kelas') != '')
	{
		$addsql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$this->get_var('kelas')."'";
	}

	if($this->get_var('ruangan') != '')
	{
		$addsql .= "AND lower((SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr))) like lower('%".$this->get_var('ruangan')."%')";
	}

	if ($firm == 1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) != 0 AND b.ifirm_id != ".$ifirm_bpjs;
	elseif ($firm == $ifirm_bpjs)
		$addsql .= " AND b.ifirm_id = ".$ifirm_bpjs;
	elseif ($firm == -1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) = 0";

    $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location, b.create_id
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , e.bpid) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0

      ) aaa
	LEFT JOIN regpatient b ON (aaa.regpid=b.regpid)
	LEFT JOIN person c ON (b.pid=c.pid)
      WHERE 1=1 $adrm {$addsql} {$id_penjamin}
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas, b.create_id
      order by date(b.reg_date) $orderx";

		//if($this->S['userdata']->pid==1) echo "<pre>".$sql."</pre>";

		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				//$rs = $base->dbQuery($sql_old);
				$rs = $base->dbQuery($sql);
			}
			else
			{
				$rs = $base->dbQuery($sql);
				//$rs = $base->dbQuery($sql_old);
				/*foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}

				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}

				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link;
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}*/
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}

		$tpl->assign('PREVNEXT',$l);

		if($rs->EOF)
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF)
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> ($rs->fields['regpid'])?$vno:'',
				'MRN'			=> ($rs->fields['regpid'])?($this->get_medical_record_id($rs->fields['mrn'])):'',
				'NAME'			=> $rs->fields['name_real'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
				'VUSER'			=> ($rs->fields['regpid'])?($base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}")):'Manual Jurnal',

				'VPID'			=> ($rs->fields['regpid'])?($this->get_medical_record_id($rs->fields['pid'])):'',
				'PID'			=> $rs->fields['pid'],
				'VNOTES'		=> $rs->fields['reg_notes'],
				'VREGPID'   	=> $rs->fields['regpid'],
				'VNOREG'    	=> $rs->fields['no_reg'],
				'VPATIENT'  	=> $rs->fields['name_real'],
				'VCHECKOUT' 	=> $rs->fields['reg_date'],
				'VBILL'  		=> $rs->fields['amount'],
				'VBARIS'  		=> $vno,
				'VDISMANUAL'		=> ($rs->fields['regpid'])?'':'none',
				'SID'			=> MYSID
			));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}

		$save_to_excel = '<input type="button" class="btn btn-primary" value = "SImpan Ke Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_inp='.$is_inp.'&is_excel=1&penjamin='.$nama_penjamin.'&'.MYSID.'\');"  class="buttons">';

		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($from=='ar')
		{
			$action = '?mod=report_unbill&from=ar&'.MYSID;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&from=report&'.MYSID;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
		}

		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	strtoupper($base->getLang('Laporan Belum Simpan Transaksi')),
			'PERIODA'				=>	$base->getLang('Periode'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Sub Total'),
			'User Input'			=>	$base->getLang('User Input'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
			'IS_INP'		=>$is_inp,
			'cdischargef'		=>$is_discharged=='f'?'selected':'',
			'cdischarget'		=>$is_discharged=='t'?'selected':'',
		));

		$this->tpl=$tpl;

	} /*}}}*/

	//adopsi from UOB
	function sub_report_unbill_21april2020($base)/*{{{*/
	{	
	//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
		$is_discharged=$this->get_var('is_discharge');
		$nama_penjamin = $this->get_var('penjamin');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');
          
		}
		else{
			$tpl=$base->_get_tpl('report_unbill_new.html');
            //$tpl->defineDynamicBlock(array('row','penjamin'));
		}	
		$this->info_rs($base, $tpl);
		  $tpl->defineDynamicBlock(array('row'));
        $startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);
		
		$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);				
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
		
		$orderx		= $this->get_var('orderx');
	
		// update by dikdik	
		$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);		
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}
        if ($nama_penjamin=="-2"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id ISNULL";		
		}
        if ($nama_penjamin=="-3"){
				//select NAME REAL
				$id_penjamin		= "";		
		}
        
        if ($nama_penjamin=="-1"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id IS NOT NULL";		
		}
        
        if (($nama_penjamin!="-3")&&($nama_penjamin!="-2")&&($nama_penjamin!="-1")){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id = '".$nama_penjamin."'";		
		}
       if ($nama_penjamin==""){
                 //select NAME REAL
                 $id_penjamin    = ""; //" AND b.ifirm_id IS NOT NULL";
                     }

    
        $sql_penjamin = "SELECT a.ifirm_name,a.ifirm_id FROM insurance_firm a WHERE a.ftid=1
                        UNION
                        SELECT 'SEMUA UMUM DAN PERUSAHAAN' AS ifirm_name, '-3' AS ifirm_id
                        UNION
                        SELECT 'SEMUA UMUM' AS ifirm_name, '-2' AS ifirm_id
                        UNION
                        SELECT 'SEMUA PERUSAHAAN' AS ifirm_name, '-1' AS ifirm_id
                        ORDER BY ifirm_id, ifirm_name";
		$penjamin = $base->dbquery($sql_penjamin);
        $cmb2 = $penjamin->getmenu2('penjamin',$nama_penjamin,true,false,0,'class="textbox" id="penjamin"');

         //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
		
		//menampilkan ruangan by rino 
		#$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);
  //          while(!$penjamin->EOF){
               
  //              $cmb = "<option value = '".$penjamin->fields['ifirm_id']."' >".$penjamin->fields['ifirm_name']."</option>";
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$firm = $this->get_var('firm');
        $sqlf = "SELECT 'Asuransi' AS ifirm_name, 1 AS ifirm_id UNION
				SELECT 'JKN / BPJS' AS ifirm_name, -2 AS ifirm_id UNION
				SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id
                ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

        	 $tpl->assign('PENJAMIN'	, $cmb2);
        	 $tpl->assign(array(
        	 	'VKELAS'		=> $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
				'COMBORUANGAN'	=> $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
				'CMBFIRM'		=> $rsf->getMenu2('firm', $firm, true, false, 0, 'class="textbox" id="firm"'),
				));
 //               $tpl->assignDynamic('penjamin', array(
 //               'PENJAMIN'			=> $cmb,
//				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
//				'NAME'			=> $rs->fields['name_real'],
//				'ADM DATE'		=> $rs->fields['reg_date'],
//				'CORP CODE'		=> $rs->fields['ifirm_name'],
//				'WARD'			=> $rs->fields['location'],
//				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
//				'VUSER'			=> $base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}"),
//				
//				'VPID'			=> $this->get_medical_record_id($rs->fields['pid']),
//				'VNOTES'		=> $rs->fields['reg_notes'],
//				'VREGPID'   	=> $rs->fields['regpid'],
//				'VNOREG'    	=> $rs->fields['no_reg'],
//				'VPATIENT'  	=> $rs->fields['name_real'],
//				'VCHECKOUT' 	=> $rs->fields['reg_date'],
//				'VBILL'  		=> $rs->fields['amount'],
//				'VBARIS'  		=> $vno,
//				'SID'			=> MYSID
//            ));
//			//
           // $tpl->parseConcatDynamic('penjamin');
			//$penjamin->moveNext();

   //     }
		$sql_old = "SELECT max(b.reg_notes) as reg_notes,
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm $id_penjamin
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) <> 0 
				 order by date(b.reg_date) $orderx";	

	$addsql = $is_discharged ? " and b.is_discharged='{$is_discharged}'" : "";
	$addsql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";


	if($this->get_var('kelas') != '')
	{
		$addsql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$this->get_var('kelas')."'";
	}

	if($this->get_var('ruangan') != '')
	{
		$addsql .= "AND lower((SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr))) like lower('%".$this->get_var('ruangan')."%')";
	}

	if ($firm == 1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) != 0 AND b.ifirm_id != ".$ifirm_bpjs;
	elseif ($firm == -2)
		$addsql .= " AND b.ifirm_id IN (".$ifirm_bpjs.")";
	elseif ($firm == -1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) = 0";

    $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location, b.create_id
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , e.bpid) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0
                  
      ) aaa,regpatient b, person c
      WHERE aaa.regpid=b.regpid AND b.pid=c.pid $adrm {$addsql} {$id_penjamin}
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas, b.create_id
      order by date(b.reg_date) $orderx";
    
	//	if($_SESSION['userdata']->pid==1) echo "<pre>".$sql."</pre>";
		
		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				//$rs = $base->dbQuery($sql_old);
				$rs = $base->dbQuery($sql);
			}
			else
			{
				$rs = $base->dbQuery($sql);
				//$rs = $base->dbQuery($sql_old);
				/*foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}	
						
				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}	
						
				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}*/
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}
		
		$tpl->assign('PREVNEXT',$l);
			
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> $vno,
				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
				'NAME'			=> $rs->fields['name_real'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
				'VUSER'			=> $base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}"),
				
				'VPID'			=> $this->get_medical_record_id($rs->fields['pid']),
				'PID'			=> $rs->fields['pid'],
				'VNOTES'		=> $rs->fields['reg_notes'],
				'VREGPID'   	=> $rs->fields['regpid'],
				'VNOREG'    	=> $rs->fields['no_reg'],
				'VPATIENT'  	=> $rs->fields['name_real'],
				'VCHECKOUT' 	=> $rs->fields['reg_date'],
				'VBILL'  		=> $rs->fields['amount'],
				'VBARIS'  		=> $vno,
				'SID'			=> MYSID
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Ekspor Ke Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_inp='.$is_inp.'&is_excel=1&penjamin='.$nama_penjamin.'&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($from=='ar')
		{
			$action = '?mod=report_unbill&from=ar&'.MYSID;
			$autgid = 16;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&from=report&'.MYSID;
			$autgid = 16;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
			$autgid = 15;
		}
		
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	strtoupper($base->getLang('Laporan Belum Simpan Transaksi')),
			'PERIODA'				=>	$base->getLang('Periode'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Sub Total'),
			'User Input'			=>	$base->getLang('User Input'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
			'IS_INP'		=>$is_inp,
			'cdischargef'		=>$is_discharged=='f'?'selected':'',
			'cdischarget'		=>$is_discharged=='t'?'selected':'',
			'SDATE'		=>$startdate,
			'VFIRM'		=>$nama_penjamin,
			'VAUTGID'		=>$autgid,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
    //add cv 11-04-15, report unbill dan outstanding bill di simpan dalam satu halaman
    function sub_report_unbill_ori_roemani($base)/*{{{*/
	{
		//print_r($_POST);
       if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $dp = new dateparse;
        $report_type= $this->get_var('report_type','unbill');
        $startdate  = $this->get_var('startdate',date('d-m-Y'));
        $did        = $this->get_var('did');
        $orderx	    = $this->get_var('orderx','desc');
        $is_inp     = $this->get_var('is_inp','');
        $is_discharge= $this->get_var('is_discharge','');
        $namerm     = $this->get_var('namerm');
        $penjamin   = $this->get_var('penjamin','yes');
        $excel      = $this->get_var('is_excel');    
        $prn        = $this->get_var('prn');
		$from       = $this->get_var('from');
        $tampil     = $this->get_var('tampil',0);
        
        $tpl    = $base->_get_tpl('report_unbill_tablist.html');
        $tpl->defineDynamicBlock(array('rowunbill','rowouts','search','print','unbill','outstandingbill','showunbillhead','showunbillfoot','showrowoutshead','showrowoutsfoot'));
        
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_unbill_outstandingbill.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        else if($prn == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
        }else{
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
        }
        
        $startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
        
        if($tampil=='1'){
            $carinama  = strtoupper($namerm);
    		$key_parse	= substr($carinama,0,4);		
    		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}
    
    		$valid = array(
    			"$carinama",
    		);
            
            if($report_type=='unbill'){//jika laporan unbill
                $tpl->Assign('SHOWUNBILL','');
                $tpl->Assign('SHOWOUTBILL','none');
                $tpl->Assign('showrowoutshead','');
                $tpl->Assign('rowouts','');
                $tpl->Assign('showrowoutsfoot','');
                 
                $addsql = "";
                
                if ($carinama !=""){
        			foreach ($valid as $element) {
        				if (!is_numeric($element)) {
        				    //select NAME REAL
        				    $addsql .= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
        				}else{
        				    $addsql .= "AND b.pid=$carinama";
        				}
        			}
        		}
                
                if($did!='' && $is_inp!='t')
                    $addsql .= " AND b.current_dept_nr='".$did."'";
                    
                if($is_inp!='')
                    $addsql .= " AND b.is_inpatient='".$is_inp."'";
                    
                if($is_discharge!='')
                    $addsql .= " AND b.is_discharged='".$is_discharge."'";
                
                $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
                      b.regpid,b.pid,CASE WHEN b.pid=0 THEN 'OTC' ELSE format_rm(c.pid) END AS mrn,b.no_reg
                      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
                      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
                      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
                      ,(CASE WHEN b.is_inpatient='t' THEN
                      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
                      ELSE
                      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
                      END) AS location, b.create_id,get_name(b.create_id) as user
                      FROM
                      (
                      SELECT
                              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
                              FROM
                              (
                               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
                               --,(d.amount+d.potongan) AS amount_bpr,
                               ,COALESCE(d.bpid , e.bpid) AS bpid
                               --, (e.total_amount+e.total_discount) AS amount_bp
                               ,DATE(e.bill_date) AS bill_date
                               --FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
                               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}' ) a
                               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
                               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
                               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
                               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
                               --ORDER BY COALESCE(d.bpid , e.bpid)
                              ) aa
                              GROUP BY aa.regpid,aa.bpid
                              HAVING SUM(aa.amount_gl)<>0
                                  
                      ) aaa,regpatient b, person c
                      WHERE aaa.regpid=b.regpid AND b.pid=c.pid {$addsql}
                      GROUP BY
                      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas, b.create_id
                      order by date(b.reg_date) $orderx";
                
                if(!empty($this->P))  $arr=$this->P;
                else if(!empty($this->Q)) $arr=$this->Q;
                
                foreach($arr as $k => $v)
                {
                  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."";
                }
                $link .= $add_link;
            
                global $QUERY_STRING;
                $QUERY_STRING = $link;  
                  
                $p = new TeraNavbar($base,'row');
                $p->show_page_num = false;
                if ($excel == 't' || $prn == 't')
                {
                  $rs = $base->dbquery($sql); //ngga ada paging
                }
                else
                {
                  $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
                
                if ($excel == 't' || $prn == 't')
                    $tpl->assign('PREVNEXT','');
                
                if ($rs->recordCount()<1)
                {
                  $tpl->assign('rowunbill','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
                }
                
                
                $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
                
                while (!$rs->EOF)
                {
                    $vtotal += $rs->fields['amount'];
                    $editnotes = "<a href=\"#\" onclick=\"NewWindow('?mod=report_unbill_popup&cmd=change_bill_notes&regpid=".$rs->fields['regpid']."&patient=".$rs->fields['name_real']."&no_reg=".$rs->fields['no_reg']."&check_out=".$rs->fields['reg_date']."&bill_amount=".$rs->fields['amount']."&baris=".$num."','Changes Bill Notes',500,400,'yes');return false;\"> <img src=\"images/edit_modify.gif\" /> </a>";
                    $detiluserinput = "<a href=\"#\" onclick=\"NewWindow('?mod=report_unbill_noheader&cmd=detail_user_input&regpid=".$rs->fields['regpid']."&".MYSID."','pop_detail_user_input', 1024, 768, 'yes');return false;\"><img src=\"images/data_medis.gif\" /></a>";
                    ++$num;
                    $tpl->assignDynamic('rowunbill',array(
                        'VNO'         	=> $num,
                        'MRN'			=> $rs->fields['mrn'],//$this->get_medical_record_id($rs->fields['mrn']),
                        'NAME'			=> $rs->fields['name_real'],
                        'ADM DATE'		=> $rs->fields['reg_date'],
                        'CORP CODE'		=> $rs->fields['ifirm_name'],
                        'WARD'			=> $rs->fields['location'],
                        'TOTAL'			=> ($excel == 't')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
                        'VUSER'			=> $rs->fields['user'],//$base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}"),
                        
                        'VPID'			=> $rs->fields['mrn'],//$this->get_medical_record_id($rs->fields['pid']),
                        'EDITNOTES'     => ($excel == 't' || $prn == 't')? "" : $editnotes,
                        'DETILUSERINPUT'=> ($excel == 't' || $prn == 't')? "" : $detiluserinput,
                        'VNOTES'		=> $rs->fields['reg_notes'],
                        'VREGPID'   	=> $rs->fields['regpid'],
                        'VNOREG'    	=> $rs->fields['no_reg'],
                        'VPATIENT'  	=> $rs->fields['name_real'],
                        'VCHECKOUT' 	=> $rs->fields['reg_date'],
                        'VBILL'  		=> $rs->fields['amount'],
                        'VBARIS'  		=> $num,
                        'SID'			=> MYSID
                    ));
                    
                    $tpl->parseConcatDynamic('rowunbill');
                    $rs->movenext();
                    
                }
                
            }else{//jika laporan outstanding bill
                $tpl->Assign('SHOWUNBILL','none');
                $tpl->Assign('SHOWOUTBILL','');
                $tpl->Assign('showunbillhead','');
                $tpl->Assign('rowunbill','');
                $tpl->Assign('showunbillfoot','');
                
                if($namerm != '')
        		{
        			$no_id = substr($namerm,0,-9);
        			if($no_id == '9000')
        			{
        				$rm_pas = substr($namerm,-9);
        			}
        			else
        			{
        				$rm_pas = $namerm;
        			}
        		}
        		
        		$mrn = preg_replace("/\D/","",$rm_pas);	
            
        		$sql = "select a.bpid,min(c.pid)as pid,min(c.regpid)as regpid,min(a.bill_date) as bill_date,
        					a.total_amount,
        					sum(CASE WHEN Date(b.pay_date) > '{$dt['end']}' THEN
        							0
        						ELSE
        							coalesce(b.amount,0)
        						END) as total_payment,
        					(CASE WHEN min(c.pid)=0 THEN min(c.nama_bebas) ELSE min(d.name_real) END) AS name_real,
        					min(c.no_reg) as no_reg,to_char(min(c.reg_date),'dd-MON-yyyy') as reg_date,
        					(CASE WHEN c.is_inpatient='t' THEN
        						(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=min(c.current_bed_nr))
        						 ELSE
        						(SELECT x.name_short FROM department x WHERE x.did=min(c.current_dept_nr))
        					END) AS location,
        					0 as total_payment_assur, min(a.ots_notes) as ots_notes,
        					(now()-a.bill_date) as up,
                            c.ifirm_id
        				from bill_patient a
        					left join bill_patient_payment b on a.bpid=b.bpid
        					join regpatient c on a.regpid=c.regpid
        					join person d  on c.pid=d.pid
        				where 
        					DATE(a.bill_date) <= '{$dt['end']}' 
        					AND	a.total_amount <> 0						
        				";
        		$sql .= ($penjamin=='no')?"AND c.ifirm_id is null ":"";
        		$sql .= ($is_inp!='')?"AND c.is_inpatient='".$is_inp."'":"";
        		$sql .= ($mrn!='')?"AND c.pid='".$mrn."'":"";
                $sql .= ($did!='' && $is_inp!='t')? " AND c.current_dept_nr='".$did."'" : "";
        		$sql .= " group by a.bpid,c.is_inpatient,c.pid,a.bill_date,c.no_reg,
        					a.total_amount,a.total_discount,c.ifirm_id ";
        		$sql .= " HAVING (CASE WHEN a.total_amount < 0 THEN  -- returan
        								sum(CASE WHEN Date(b.pay_date) > '{$dt['end']}' THEN
        									0
        								 ELSE
        									coalesce(b.amount,0)
        								 END) > a.total_amount
        							ELSE
        								sum(CASE WHEN Date(b.pay_date) > '{$dt['end']}' THEN
        										0
        								 ELSE
        									coalesce(b.amount,0)
        								 END) < a.total_amount
        							END) ";
        		$sql .= " order by a.bill_date";
        		
  		        $rs = $base->dbQuery($sql);
        		        		
        		if($rs->EOF)
        		{
        			$tpl->assign('rowouts','<tr><td colspan="8">'.$base->getLang('Data Tidak Ada').'</td></tr>');
        		}			
        		
        		$vtotal = 0;
        		$vno = 1;
        		while(!$rs->EOF) 
        		{
        			$up0 = $up1 = $up2 = $up3 = $up4 = '';
        			$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
        			
        			if($up<=0)$up0 = $rs->fields['total_amount'];
        			elseif($up>0 && $up<16) $up1 = $rs->fields['total_amount'];
        			elseif($up>=16 && $up<31) $up2 = $rs->fields['total_amount'];
        			elseif($up>=31 && $up<61) $up3 = $rs->fields['total_amount'];
        			else $up4 = $rs->fields['total_amount'];
        
        			if($rs->fields['total_discount'] <=0 && ($rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
        			{
        				$os = $rs->fields['total_amount'] - ($rs->fields['total_payment']);
        			}
        			else
        				$os = $rs->fields['total_amount'] - $rs->fields['total_payment'];
        			/*if($os<=0)
        			{
        				$rs->moveNext();
        				continue;
        			}*/
        			
        			if($rs->fields['ifirm_id'] != NULL) {
        				$class_red = 'class="red"';
        				$style_red = 'style="background-color:#ff0000;"';
        			} else {
        				$class_red = '';
        				$style_red = '';
        			}
        			
        			$vtotal += $os;
                    
                    $editnotes = "<a href=\"#\" Onclick=\"NewWindow('?mod=report_unbill_popup&cmd=change_ots_notes&bpid=".$rs->fields['bpid']."&patient=".$rs->fields['name_real']."&no_reg=".$rs->fields['no_reg']."&check_out=".$rs->fields['reg_date']."&bill_amount=".$os."&baris=".$vno."','Changes Bill Notes',500,400,'yes');return false;\"><img src=\"images/edit_modify.gif\" /></a>";
                    
        			$tpl->assignDynamic('rowouts', array(
        				'VNO'			=> $vno,
        				'VMRN'			=> $rs->fields['mrn'],
        				'VNAME'			=> $rs->fields['name_real'],
        				'VAGE'			=> $up,
        				'VNOREG'		=> $rs->fields['no_reg'],
        				'VADM DATE'	    => $rs->fields['reg_date'],
        				'VTOTAL_AMOUNT'	=> ($excel == 't')?$rs->fields['total_amount']:$this->format_money($base,$rs->fields['total_amount']),
        				'VTOTAL_PAYMENT'=> ($excel == 't')?$rs->fields['total_payment']:$this->format_money($base,$rs->fields['total_payment']),
        				'VWARD'			=> $rs->fields['location'],
        				'VPID'		    => $this->get_medical_record_id($rs->fields['pid']),
        				'VREGPID'		=> $rs->fields['regpid'],
        				'VBPID'         => $rs->fields['bpid'],
        				'TOTAL'			=> ($excel == 't')?$os:$this->format_money($base, $os),
        				'VNOTES'        => $rs->fields['ots_notes'],
        				'up0'     	    => ($excel == 't')?$up0:$this->format_money($base,$up0),          
        				'up1'     	    => ($excel == 't')?$up1:$this->format_money($base,$up1),
        				'up2'     	    => ($excel == 't')?$up2:$this->format_money($base,$up2),
        				'up3'     	    => ($excel == 't')?$up3:$this->format_money($base,$up3),
        				'up4'     	    => ($excel == 't')?$up4:$this->format_money($base,$up4),
        					
        				'class_red'		=>$class_red,
        				'style_red'		=>$style_red,
                        
                        'EDITNOTES'     => ($excel == 't' || $prn == 't')? "" : $editnotes,
        
        			));
        			
        			$tpl->parseConcatDynamic('rowouts');
        			$rs->moveNext();
        			$vno++;
        		}
            }
        }else{
            $tpl->Assign('showunbillhead','');
            $tpl->Assign('rowunbill','');
            $tpl->Assign('showunbillfoot','');
            $tpl->Assign('showrowoutshead','');
            $tpl->Assign('rowouts','');
            $tpl->Assign('showrowoutsfoot','');
        }
        
        $disableddid = ($is_inp=='f')? '' : 'disabled=""';
        $sql = "SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
        --dept_type = '0' AND
        is_del = FALSE AND is_inactive = FALSE ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$cbdept=$rs->getMenu2('did',$did,true,0,true,'class="textbox" id="did" '.$disableddid.'');
        
        if($from=='ar')
        {
        	$url = '?mod=report_unbill&from=ar&'.MYSID;
        }
        else if ($from=='report')
        {
        	$url = '?mod=report_unbill_popup&from=report&'.MYSID;
        }
        else
        {
        	$url = '?mod=kasir_report_unbill&'.MYSID;
        }
        
        $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&cmd=report_unbill_tablist&startdate='.$startdate.'&report_type='.$report_type.'&did='.$did.'&orderx='.$orderx.'&is_inp='.$is_inp.'&is_discharge='.$is_discharge.'&namerm='.$namerm.'&penjamin='.$penjamin.'&from='.$from.'&tampil='.$tampil.'&is_excel=t&'.MYSID.'\');"  class="buttons">';
		
        $tpl->assign(array(
            'UNBILL REPORT'     =>  ($report_type=='unbill')? $base->getLang('UNBILL REPORT') : $base->getLang('OUTSTANDING BILL REPORT (PRIVATE)'),
            'Nama / MRM'        =>  ($report_type=='unbill')? $base->getLang('Nama / MRM') : $base->getLang('MRN'),
			'VTOTAL'			=>	$this->format_money($base, $vtotal),
            
            'TGL'               =>  $startdate,
			'SAVE_TO_EXCEL'	    =>	$save_to_excel,
            
            'SHOWRESULT'        =>  ($tampil=='1')? '':'none',
            'CBDEPT'            =>  $cbdept,
            'CHKUNBILL1'        =>  ($report_type=='unbill')? 'checked':'',
            'CHKUNBILL2'        =>  ($report_type=='outstandbill')? 'checked':'',
            'SELASC'            =>  ($orderx=='asc')? 'selected':'',
            'SELDESC'           =>  ($orderx=='desc')? 'selected':'',
            'SELINP'            =>  ($is_inp=='')? 'selected':'',
            'SELINPF'           =>  ($is_inp=='f')? 'selected':'',
            'SELINPT'           =>  ($is_inp=='t')? 'selected':'',
            'SELDISC'           =>  ($is_discharge=='')? 'selected':'',
            'SELDISCF'          =>  ($is_discharge=='f')? 'selected':'',
            'SELDISCT'          =>  ($is_discharge=='t')? 'selected':'',
            'CHKYES'            =>  ($penjamin=='yes')? 'checked':'',
            'CHKNO'             =>  ($penjamin=='no')? 'checked':'',
            'SHWCLOSE'          =>  ($from=='')? 'none' : '',
            'VNAMERM'           =>  $namerm,
            
            'DISPUNBIL'         =>  ($report_type=='unbill')? '':'none',
            'DISPENJ'           =>  ($report_type=='unbill')? 'none':'',
            
			'SAVE_TO_EXCEL'	    =>	$save_to_excel,
			'TIPE'				=>	$tipe,
            'listing'           =>  ($this->get_var('prn') == 't')? 'print' : 'listing',
        	'ACTION'	  	    =>  $url,
            'mod_excel'         =>  '?mod=report_unbill_popup&'.MYSID,
            'sid'               =>  MYSID,
       	));
		
        $this->tpl = $tpl;
    } /*}}}*/
    
		
	//adopsi from UOB
	function sub_report_unbill_oldcv($base)/*{{{*/
	{	
		//$base->db->debug = true;
		if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
		$is_discharged=$this->get_var('is_discharge');
	
		if ($is_excel == 1) 
		{
			//header('content-type: application/vnd.ms-excel');
			//header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_unbill_new.html');
			
		$this->info_rs($base, $tpl);
		$startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);
			$tpl->defineDynamicBlock('row');
			$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);				
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
		
		$orderx		= $this->get_var('orderx');
	
		// update by dikdik	
		$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);		
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}

		$sql_old = "SELECT max(b.reg_notes) as reg_notes,
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) <> 0 
				 order by date(b.reg_date) $orderx";	

	$addsql = $is_discharged ? " and b.is_discharged='{$is_discharged}'" : "";
	$addsql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location, b.create_id
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , e.bpid) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               --FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0
                  
      ) aaa,regpatient b, person c
      WHERE aaa.regpid=b.regpid AND b.pid=c.pid $adrm {$addsql}
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas, b.create_id
      order by date(b.reg_date) $orderx";
    
		//echo "<pre>".$sql."</pre>";
		
		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				//$rs = $base->dbQuery($sql_old);
				$rs = $base->dbQuery($sql);
			}
			else
			{
				$rs = $base->dbQuery($sql);
				//$rs = $base->dbQuery($sql_old);
				/*foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}	
						
				foreach($this->Q as $k => $v)
				{
					if($k!='row' && $k!='mod' && $k!='cmd')
					$add_link .= "&".$k."=".$v;
				}	
						
				$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
				$p = new TeraNavbar($base);
				$p->show_page_num=false;
				$rs = $p->Execute($sql,'25','25');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					 $l .= $links[$y] . "&nbsp;&nbsp;";
				}*/
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}
		
		$tpl->assign('PREVNEXT',$l);
			
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> $vno,
				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
				'NAME'			=> $rs->fields['name_real'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
				'VUSER'			=> $base->dbGetOne("select name_real from person where pid={$rs->fields['create_id']}"),
				
				'VPID'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNOTES'		=> $rs->fields['reg_notes'],
				'VREGPID'   	=> $rs->fields['regpid'],
				'VNOREG'    	=> $rs->fields['no_reg'],
				'VPATIENT'  	=> $rs->fields['name_real'],
				'VCHECKOUT' 	=> $rs->fields['reg_date'],
				'VBILL'  		=> $rs->fields['amount'],
				'VBARIS'  		=> $vno,
				'SID'			=> MYSID
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_unbill_popup&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_inp='.$is_inp.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($from=='ar')
		{
			$action = '?mod=report_unbill&from=ar&'.MYSID;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&from=report&'.MYSID;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
		}
		
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	$base->getLang('Laporan Unbill'),
			'PERIODA'				=>	$base->getLang('S/D Tanggal'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Subtotal This Page'),
			'User Input'			=>	$base->getLang('User Input'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
			'IS_INP'		=>$is_inp,
			'cdischargef'		=>$is_discharged=='f'?'selected':'',
			'cdischarget'		=>$is_discharged=='t'?'selected':'',
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_detail_user_input($base) /*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$act = $this->get_var('act');
		
		if($act)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill_user_input.xls');			
			$tpl = $base->_get_tpl('report_outstand_bill_user_input.html');
		}
		else
			$tpl = $base->_get_tpl('report_outstand_bill_user_input.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;		
		
		$sql = "select a.input_date, a.description, b.name_real
				from bill_patient_row a
					join person b on b.pid=a.create_id
				where a.regpid=$regpid
				order by a.input_date";
		
		if($act)
		{
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
			$tpl->assign('none','none');
			$tpl->assign('STYLE', '<style type="text/css">
table { border:1px solid #000; }
th { background-color:#99BBE8; }
td { border-right:1px solid #000; border-bottom:1px solid #000; }
td:last-child { border-right:0px; border-bottom:0px; }
</style>');
		}
		else
		{
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
		
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			
			$tpl->assign('none','');
			$tpl->assign('STYLE', '');
		}
		
		if($rs->EOF) {
		  $tpl->assign('row','');
		} else {
			$no=($base->kcfg['maxnum']*$this->get_var('row'))+1;
			while(!$rs->EOF) 
			{
				$tpl->assignDynamic('row', array(
					'vno'=>$no++,
					'vtgl'=>$dp->dbtstamp2stringlong($rs->fields['input_date']),
					'vdesc'=>$rs->fields['description'],
					'vuser'=>$rs->fields['name_real'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$sqlh = "select b.pid, b.name_real, a.no_reg,  
						(CASE WHEN a.is_inpatient='t' THEN
							(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=a.current_bed_nr)
						ELSE
							(SELECT x.name_short FROM department x WHERE x.did=a.current_dept_nr)
						END) AS location, a.reg_date, c.name_real as petugas
				from regpatient a, person b, person c 
				where a.pid=b.pid and a.create_id=c.pid and a.regpid={$regpid}";
		$rh = $base->dbQuery($sqlh);
		
		$tpl->assign(array(
			'norm'=>$this->get_medical_record_id($rh->fields['pid']),
			'nama'=>$rh->fields['name_real'],
			'No. Reg'=>$base->getLang('No. Reg'),
			'noreg'=>$rh->fields['no_reg'],
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'inforuang'=>$rh->fields['location'],
			'Tgl. Masuk / Jam Masuk'=>$base->getLang('Tgl. Masuk / Jam Masuk'),
			'tglreg'=>$dp->dbtstamp2string($rh->fields['reg_date']),
			'User Reg. Input'=>$base->getLang('User Reg. Input'),
			'vuserreg'=>$rh->fields['petugas'],
		
			'TITLE'=>$base->getLang('Informasi User Input'),			
			'NO'=>'No',
			'TGL'=>$base->getLang('Tgl. Input'),
			'DESC'=>$base->getLang('Keterangan'),
			'USER'=>$base->getLang('User Input'),
			'Tutup'=>$base->getLang('Tutup'),
			'vregpid'=>$regpid,
			'sid'=>MYSID
		));
		
		$this->tpl = $tpl;	
	} /*}}}*/
	
	//adopsi from uob by teguh
	function sub_report_outsanding_bill($base) /*{{{*/
        {
          //query diubah total biar gak ruwet ... cuman baru bisa private doang... nirwan okt 2008

          //if($this->S['userdata']->pid=='1')$base->db->debug = true;


		set_time_limit(0);
		$sql = "set statement_timeout=0";
		$base->dbquery($sql);

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {        $db = $base->db; // simpan state $base->db ke variabel sementara
		$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

		$base->dbQuery("set statement_timeout=0"); // no timeout
		$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

          $is_inp = $this->get_var('is_inp');
          $is_excel = $this->get_var('is_excel');
          $penjamin = $this->get_var('penjamin');

          if ($is_excel == 1)
          {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_osbill.xls');
            $tpl=$base->_get_tpl('report_outstand_bill_asih_excel.html');
          }
          else
            $tpl=$base->_get_tpl('report_outstand_bill_asih.html');

          $this->info_rs($base, $tpl);

          $tpl->defineDynamicBlock('row');
          $dp = new dateparse;
          $dt = $this->fill_date_options($base,$tpl);
          //$awal   = $this->get_var('yq')."-".$this->get_var('mq')."-".$this->get_var('dq');
          //$ahir   = $this->get_var('y2')."-".$this->get_var('m2')."-".$this->get_var('d2');
          $awal   = $this->get_var('stanggal_bill',date('d-m-Y'));
          $ahir   = $this->get_var('etanggal_bill',date('d-m-Y'));
            //$mrn = ereg_replace("^[0]?[0]?[0]?[0]?[0]",'',str_replace('-','',$this->get_var('mrn')));
              //modif by icep 4-9-2012
              if($this->get_var('mrn') != '')
          {
            $no_id = substr($this->get_var('mrn'),0,-9);
            if($no_id == '9000')
            {
              $rm_pas = substr($this->get_var('mrn'),-9);
            }
            else
            {
              $rm_pas = $this->get_var('mrn');
            }
          }

          $mrn = preg_replace("/\D/","",$rm_pas);

            $addsql = "";
           if($penjamin=='no'){
            $addsql .= " AND c.ifirm_id is null ";
           }

           $sql ="SELECT
                       a.*, c.no_reg,c.regpid, c.pid, CASE WHEN c.pid=0 THEN c.nama_bebas WHEN c.pid ISNULL THEN 'LAIN-LAIN (MANUAL JURNAL DLL)' ELSE d.name_real END AS nama_pasien,
                       CASE WHEN c.current_dept_nr=5 THEN f.class_name||' '||f.room_prefix ELSE e.name_formal END AS nama_kelas,
                       ('$ahir'-DATE(a.tgl_transaksi)) AS up, c.ifirm_id,
                       TO_CHAR(a.tgl_transaksi, 'HH24:MI') AS jam_trans
                  FROM (
                  SELECT MIN(a.trans_date) AS tgl_transaksi, SUM(CASE WHEN a.gttid=4 THEN (debet-credit) ELSE 0 END) AS nominal_bill,
                    SUM(CASE WHEN a.gttid=15 THEN (debet-credit) ELSE 0 END) AS nominal_settle,
                    SUM(debet-credit) AS nominal_sisa, a.regpid, MIN(DATE(a.trans_date)) AS tgl_trans
                  FROM gl_trans a
                  INNER JOIN gl_transdetail b ON a.gltid=b.gltid
                  WHERE a.gltid=b.gltid AND b.coaid=4314 AND a.is_posted='t' AND DATE(a.trans_date) <='$ahir'
                  GROUP BY a.regpid
                  HAVING SUM(debet-credit) <> 0
                  ) a
                  LEFT JOIN regpatient c ON a.regpid=c.regpid
                  LEFT JOIN person d ON c.pid=d.pid
                  LEFT JOIN department e ON c.current_dept_nr=e.did
                  LEFT JOIN vhotel_allbed f ON c.current_bed_nr=f.hbid
                  WHERE 1=1 $addsql
                  ORDER BY a.tgl_transaksi";

          if ($this->get_var('show_now') == 'yes')
          {
            $rs = $base->dbQuery($sql);#echo $sql;

            if($rs->EOF)
            {
              $tpl->assign('row','<tr><td class="table-content" colspan="8">'.$base->getLang('Data Tidak Ada').'</td></tr>');
            }

            $vtotal = 0;
            $vno = 1;
            while(!$rs->EOF)
            {
              $up0 = $up1 = $up2 = $up3 = $up4 = '';
              $up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days')+1;

              /*if($up<=0)$up0 = $rs->fields['nominal_sisa'];
              elseif($up>0 && $up<16) $up1 = $rs->fields['nominal_sisa'];
              elseif($up>=16 && $up<31) $up2 = $rs->fields['nominal_sisa'];
              elseif($up>=31 && $up<61) $up3 = $rs->fields['nominal_sisa'];
              else $up4 = $rs->fields['nominal_sisa'];*/

              if ($up <= 0)
                $up0 = $rs->fields['nominal_sisa'];
              elseif ($up >= 0 && $up <= 30)
                $up1 = $rs->fields['nominal_sisa'];
              elseif ($up >=30 && $up <= 60)
                $up2 = $rs->fields['nominal_sisa'];
              elseif ($up >= 60 && $up <= 90)
                $up3 = $rs->fields['nominal_sisa'];
              else
                $up4 = $rs->fields['nominal_sisa'];

              //if($this->S['userdata']->pid=='1') var_dump($up4 , $rs->fields['total_amount']);
              // if($rs->fields['total_discount'] <=0 && ($rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
              // {
                // $os = $rs->fields['total_amount'] - ($rs->fields['total_payment']);
              // }
              // else
                // $os = $rs->fields['total_amount'] - $rs->fields['total_payment'];
              /*if($os<=0)
              {
                $rs->moveNext();
                continue;
              }*/

              if($rs->fields['ifirm_id'] != NULL) {
                $class_red = 'class="red"';
		$style_red = 'style="background-color:#ff0000;"';		
              } else {
                $class_red = '';
                $style_red = '';
              }

              $os = $rs->fields['nominal_sisa'];
              $vtotal += $os;
              $tgl_trans = ($is_excel=='1') ? date('m-d-Y', strtotime($rs->fields['tgl_trans'])) : date('d-m-Y', strtotime($rs->fields['tgl_trans']));
              $tpl->assignDynamic('row', array(
                'VNO'       => $vno,
                'VMRN'        => $rs->fields['pid'],
                'VNAME'       => $rs->fields['nama_pasien'],
                'VAGE'        => $up,
                'VNOREG'      => $rs->fields['no_reg'],
                #'VADM DATE'     => $rs->fields['tgl_transaksi'],
                #'VADM DATE'     => DATE('d-m-Y', strtotime($rs->fields['tgl_transaksi'])),
                #'VADM HOUR'     => DATE('H:i', strtotime($rs->fields['tgl_transaksi'])),
                #'VADM DATE'     => $rs->fields['tgl_trans'],
                'VADM DATE'     => $tgl_trans,
                'VADM HOUR'     => $rs->fields['jam_trans'],
                'VTOTAL_AMOUNT'   => ($is_excel=='1')?$rs->fields['nominal_bill']:$this->format_money($base,$rs->fields['nominal_bill']),
                'VTOTAL_PAYMENT'  => ($is_excel=='1')?$rs->fields['nominal_settle']:$this->format_money($base,$rs->fields['nominal_settle']),
                'VWARD'       => $rs->fields['nama_kelas'],
                'VPID'        => ($rs->fields['pid'] == '' ) ? '':$this->get_medical_record_id($rs->fields['pid']),
                'VREGPID'     => $rs->fields['regpid'],
		'VDISPASNONE'	=> $rs->fields['regpid'] == '' ? 'none' : '',
                'VBPID'       => ($rs->fields['regpid']) ? $base->dbGetOne("SELECT bpid FROM bill_patient WHERE regpid = ".$rs->fields['regpid']) : '',
                'TOTAL'       => ($is_excel=='1')?$os:$this->format_money($base, $os),
                'VNOTES'        => $rs->fields['ots_notes'],
                'up0'           => ($is_excel)?$up0:$this->format_money($base,$up0),
                'up1'           => ($is_excel)?$up1:$this->format_money($base,$up1),
                'up2'           => ($is_excel)?$up2:$this->format_money($base,$up2),
                'up3'           => ($is_excel)?$up3:$this->format_money($base,$up3),
                'up4'           => ($is_excel)?$up4:$this->format_money($base,$up4),

                'class_red'     =>$class_red,
		'style_red'     =>$style_red,
		'dijamin'	=>$class_red !='' ? 'true' : 'false',

              ));

              $tot_up0 += $up0;
              $tot_up1 += $up1;
              $tot_up2 += $up2;
              $tot_up3 += $up3;
              $tot_up4 += $up4;

              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
              $vno++;
            }

            $save_to_excel = '<input type="button" class="btn btn-primary" value = "Simpan ke Excel"  onClick="window.location.replace(\'print.php?mod=report_unbill_noheader&cmd=report_outsanding_bill&stanggal_bill='.$awal.'&etanggal_bill='.$ahir.'&show_now=yes&is_excel=1&penjamin='.$penjamin.'&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';

            $select_f=($is_inp=='f')?"SELECTED":"";
            $select_t=($is_inp=='t')?"SELECTED":"";
            if($penjamin=='yes') {
              $check_yes = 'checked="checked"';
              $check_no = '';
            } else {
              $check_yes = '';
              $check_no = 'checked="checked"';
            }
          }
          else
          {
            //$rs = $base->dbQuery("SELECT 1 WHERE 1=2");
            //biar ga berat di awal buka
            $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data belum ditampilkan. Silakan klik tombol Tampil terlebih dahulu.').'</td></tr>');
          }

          $tpl->assign(array(
            'NO'            =>  $base->getLang('No.'),
            'OUTSTANDING BILL REPORT' =>  $base->getLang('OUTSTANDING BILL REPORT (PRIVATE)'),
            'PERIODA'         =>  $base->getLang('Sampai Tanggal Bill'),
            'OUTPATIENT'        =>  $base->getLang('Rawat Jalan'),
            'INPATIENT'         =>  $base->getLang('Rawat Inap'),
            'SELECT_F'          =>  $select_f,
            'SELECT_T'          =>  $select_t,
            'Tampil'          =>  $base->getLang('Tampil'),
            'MRN'           =>  $base->getLang('No.RM'),
            'NAME'            =>  $base->getLang('Nama'),
            'NOREG'           =>  $base->getLang('No. Registrasi'),
            'ADM DATE'          =>  $base->getLang('Tgl. Bill'),
            'ADM HOUR'          =>  $base->getLang('Jam Bill'),
            'CORP CODE'         =>  $base->getLang('Kode Perusahaan'),
            'WARD'            =>  $base->getLang('Info Ruang Inap'),
            'TOTAL'           =>  $base->getLang('Total'),
            'TOTAL_AMOUNT'        =>  $base->getLang('Total Bill'),
            'TOTAL_PAYMENT'       =>  $base->getLang('Total Payment'),
            'VTOTAL'          =>  $this->format_money($base, $vtotal),
            'Tutup'           =>  $base->getLang('Tutup'),
            'SAVE_TO_EXCEL'       =>  $save_to_excel,
            'TIPE'            =>  $tipe,
            'SID'           =>  MYSID,
            'MRN_SEARCH'              => $this->get_var('mrn'),
            'SHOW'                => $this->get_var('show_now'),
            'STGL'              => $awal,
            'ETGL'            => $ahir,

            'ya'            =>$base->getLang('Ya'),
            'tidak'           =>$base->getLang('Tidak'),
            'check_yes'         =>$check_yes,
            'check_no'          =>$check_no,
            'PENJAMIN'          =>$base->getLang('Termasuk pasien penjamin'),

            'VTOT_up0'          => ($is_excel) ? $tot_up0 : $this->format_money($base, $tot_up0),
            'VTOT_up1'          => ($is_excel) ? $tot_up1 : $this->format_money($base, $tot_up1),
            'VTOT_up2'          => ($is_excel) ? $tot_up2 : $this->format_money($base, $tot_up2),
            'VTOT_up3'          => ($is_excel) ? $tot_up3 : $this->format_money($base, $tot_up3),
            'VTOT_up4'          => ($is_excel) ? $tot_up4 : $this->format_money($base, $tot_up4),
						'header_excel'			=> ($is_excel == 1) ? $this->temp_kop_excel($base) : '',
          ));

	  if($this->use_db_mirror == 't') {
                  $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
                  $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
                  $base->db = $db; // kembalikan variabel $base->db ke state awal
          }

          $this->tpl=$tpl;


        } /*}}}*/

	function sub_report_outsanding_bill_21april2020($base) /*{{{*/
	{	
		//$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$penjamin = $this->get_var('penjamin','no');
		$mod = $this->get_var('mod');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_osbill.xls');
			$tpl=$base->_get_tpl('report_outstand_bill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_outstand_bill_new.html');
		
		$this->info_rs($base, $tpl);	

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);				
		//$awal		= $this->get_var('yq')."-".$this->get_var('mq')."-".$this->get_var('dq'); 
		//$ahir		= $this->get_var('y2')."-".$this->get_var('m2')."-".$this->get_var('d2'); 
		$awal		= $this->get_var('stanggal_bill',date('d-m-Y')); 
		$ahir		= $this->get_var('etanggal_bill',date('d-m-Y')); 
	    //$mrn = ereg_replace("^[0]?[0]?[0]?[0]?[0]",'',str_replace('-','',$this->get_var('mrn')));
        //modif by icep 4-9-2012
        if($this->get_var('mrn') != '')
		{
			$no_id = substr($this->get_var('mrn'),0,-9);
			if($no_id == '9000')
			{
				$rm_pas = substr($this->get_var('mrn'),-9);
			}
			else
			{
				$rm_pas = $this->get_var('mrn');
			}
		}
		
		$mrn = preg_replace("/\D/","",$rm_pas);	
    
		$sql = "select a.bpid,min(c.pid)as pid,min(c.regpid)as regpid,min(a.bill_date) as bill_date,
					a.total_amount,
					sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
							0
						ELSE
							coalesce(b.amount,0)
						END) as total_payment,
					(CASE WHEN min(c.pid)=0 THEN min(c.nama_bebas) ELSE min(d.name_real) END) AS name_real,
					min(c.no_reg) as no_reg,to_char(min(c.reg_date),'dd-MON-yyyy') as reg_date,
					(CASE WHEN c.is_inpatient='t' THEN
						(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=min(c.current_bed_nr))
						 ELSE
						(SELECT x.name_short FROM department x WHERE x.did=min(c.current_dept_nr))
					END) AS location,
					0 as total_payment_assur, min(a.ots_notes) as ots_notes,
					(now()-a.bill_date) as up,
                    c.ifirm_id
				from bill_patient a
					left join bill_patient_payment b on a.bpid=b.bpid
					join regpatient c on a.regpid=c.regpid
					join person d  on c.pid=d.pid
				where 
					DATE(a.bill_date) <= '".$ahir."' --between '".$awal."' AND '".$ahir."'
					AND	a.total_amount <> 0						
				";
		$sql .= ($penjamin=='no')?"AND c.ifirm_id is null ":"";
		$sql .= ($is_inp!='')?"AND c.is_inpatient='".$is_inp."'":"";
		$sql .= ($mrn!='')?"AND c.pid='".$mrn."'":"";
		$sql .= " group by a.bpid,c.is_inpatient,c.pid,a.bill_date,c.no_reg,
					a.total_amount,a.total_discount,c.ifirm_id ";
		$sql .= " HAVING (CASE WHEN a.total_amount < 0 THEN  -- returan
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
									0
								 ELSE
									coalesce(b.amount,0)
								 END) > a.total_amount
							ELSE
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
										0
								 ELSE
									coalesce(b.amount,0)
								 END) < a.total_amount
							END) ";
		$sql .= " order by a.bill_date";
		
		//echo("<pre>".$sql."</pre>");
		//$tpl->assign('SQL',$penjamin);
		if ($this->get_var('show_now') == 'yes')
		{
			$rs = $base->dbQuery($sql);#echo $sql;
		}
		else
		{
			$rs = $base->dbQuery($sql);//$base->dbQuery("SELECT 1 WHERE 1=2");
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}			
		
		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$up0 = $up1 = $up2 = $up3 = $up4 = '';
			$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
			

			if($rs->fields['total_discount'] <=0 && ($rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
			{
				$os = $rs->fields['total_amount'] - ($rs->fields['total_payment']);
			}
			else
				$os = $rs->fields['total_amount'] - $rs->fields['total_payment'];



			if($up<=0)$up0 = $os;/*$rs->fields['total_amount'];*/
			elseif($up>0 && $up<16) $up1 = $os;/*$rs->fields['total_amount'];*/
			elseif($up>=16 && $up<31) $up2 = $os;/*$rs->fields['total_amount'];*/
			elseif($up>=31 && $up<61) $up3 = $os;/*$rs->fields['total_amount'];*/
			else $up4 = $os;/*$rs->fields['total_amount'];*/

			
			/*if($os<=0)
			{
				$rs->moveNext();
				continue;
			}*/
			
			if($rs->fields['ifirm_id'] != NULL) {
				$class_red = 'class="red"';
				$style_red = 'style="background-color:#ff0000;"';
			} else {
				$class_red = '';
				$style_red = '';
			}
			
			$vtotal += $os;
			$tpl->assignDynamic('row', array(
				'VNO'				=> $vno,
				'VMRN'				=> $rs->fields['mrn'],
				'VNAME'			=> $rs->fields['name_real'],
				'VAGE'			=> $up,
				'VNOREG'			=> $rs->fields['no_reg'],
				'VADM DATE'	=> $rs->fields['reg_date'],
				'VTOTAL_AMOUNT'	=> ($is_excel=='1')?$rs->fields['total_amount']:$this->format_money($base,$rs->fields['total_amount']),
				'VTOTAL_PAYMENT'	=> ($is_excel=='1')?$rs->fields['total_payment']:$this->format_money($base,$rs->fields['total_payment']),
				'VWARD'			=> $rs->fields['location'],
				'VPID'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VREGPID'		=> $rs->fields['regpid'],
				'VBPID' => $rs->fields['bpid'],
				'TOTAL'			=> ($is_excel=='1')?$os:$this->format_money($base, $os),
				'VNOTES'  => $rs->fields['ots_notes'],
				'up0'     	=> ($is_excel)?$up0:$this->format_money($base,$up0),          
				'up1'     	=> ($is_excel)?$up1:$this->format_money($base,$up1),
				'up2'     	=> ($is_excel)?$up2:$this->format_money($base,$up2),
				'up3'     	=> ($is_excel)?$up3:$this->format_money($base,$up3),
				'up4'     	=> ($is_excel)?$up4:$this->format_money($base,$up4),
					
				'class_red'		=>$class_red,
				'style_red'		=>$style_red,

			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}

		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($penjamin=='yes') {
			$check_yes = 'checked="checked"';
			$check_no = '';
		} else {
			$check_yes = '';
			$check_no = 'checked="checked"';
		}

		if ($mod == 'report_osbill') $autgid = 16;
		else $autgid = 15;

		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'OUTSTANDING BILL REPORT'	=>	$base->getLang('OUTSTANDING BILL REPORT'),
			'PERIODA'					=>	$base->getLang('Periode'),
			'OUTPATIENT'				=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'					=>	$base->getLang('Rawat Inap'),
			'SELECT_F'					=>	$select_f,
			'SELECT_T'					=>	$select_t,
			'Tampil'					=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'NOREG'						=>	$base->getLang('No. Registrasi'),
			'ADM DATE'					=>	$base->getLang('Tgl. Masuk'),
			'CORP CODE'					=>	$base->getLang('Kode Perusahaan'),
			'WARD'						=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'						=>	$base->getLang('Sisa Tagihan'),
			'TOTAL_AMOUNT'				=>  $base->getLang('Total Tagihan'),
			'TOTAL_PAYMENT'				=>  $base->getLang('Pembayaran'),
			'VTOTAL'					=>	$this->format_money($base, $vtotal),
			'Tutup'						=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'				=>	$save_to_excel,
			'TIPE'						=>	$tipe,
			'SID'						=>	MYSID,
			'MRN_SEARCH'           		=> $this->get_var('mrn'),
			'SHOW'          			=> $this->get_var('show_now'),
			'STGL'		  				=> $awal,
			'ETGL'						=> $ahir,
			'VFIRM'						=> $penjamin,
			'VIS_INP'					=> $is_inp,
	  
			'ya'						=>$base->getLang('Ya'),
			'tidak'						=>$base->getLang('Tidak'),
			'check_yes' 				=>$check_yes,
			'check_no'  				=>$check_no,
			'PENJAMIN'  				=>$base->getLang('Termasuk pasien penjamin'),
			'VAUTGID'  				=>$autgid,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_report_outsanding_bill_old10sept2012($base) /*{{{*/
	{	
		//query diubah total biar gak ruwet ... cuman baru bisa private doang... nirwan okt 2008
		
		#$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_osbill.xls');
			$tpl=$base->_get_tpl('report_outstand_bill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_outstand_bill_new.html');
		
		$this->info_rs($base, $tpl);	

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);				
		//$awal		= $this->get_var('yq')."-".$this->get_var('mq')."-".$this->get_var('dq'); 
		//$ahir		= $this->get_var('y2')."-".$this->get_var('m2')."-".$this->get_var('d2'); 
		$awal		= $this->get_var('stanggal_bill',date('d-m-Y')); 
		$ahir		= $this->get_var('etanggal_bill',date('d-m-Y')); 
	    //$mrn = ereg_replace("^[0]?[0]?[0]?[0]?[0]",'',str_replace('-','',$this->get_var('mrn')));
        //modif by icep 4-9-2012
        if($this->get_var('mrn') != '')
		{
			$no_id = substr($this->get_var('mrn'),0,-9);
			if($no_id == '9000')
			{
				$rm_pas = substr($this->get_var('mrn'),-9);
			}
			else
			{
				$rm_pas = $this->get_var('mrn');
			}
		}
		
		$mrn = preg_replace("/\D/","",$rm_pas);	
    
		$sql = "select a.bpid,min(c.pid)as pid,min(c.regpid)as regpid,min(a.bill_date) as bill_date,
					a.total_amount,
					sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
							0
						ELSE
							coalesce(b.amount,0)
						END) as total_payment,
						(CASE WHEN min(c.pid)=0 THEN min(c.nama_bebas) ELSE min(d.name_real) END) AS name_real,
						min(c.no_reg) as no_reg,to_char(min(c.reg_date),'dd-MON-yyyy') as reg_date,
						(CASE WHEN c.is_inpatient='t' THEN
										(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=min(c.current_bed_nr))
										 ELSE
										(SELECT x.name_short FROM department x WHERE x.did=min(c.current_dept_nr))
											 END) AS location,
						0 as total_payment_assur
						from bill_patient a
						left join bill_patient_payment b on a.bpid=b.bpid
						join regpatient c on a.regpid=c.regpid
						join person d  on c.pid=d.pid
						where  c.ifirm_id is null and 
						DATE(a.bill_date) <= '".$ahir."' --between '".$awal."' AND '".$ahir."'
						AND	a.total_amount <> 0						
		";
		$sql .= ($is_inp!='')?"AND c.is_inpatient='".$is_inp."'":"";
		$sql .= ($mrn!='')?"AND c.pid='".$mrn."'":"";
		$sql .= " group by a.bpid,c.is_inpatient,c.pid,a.bill_date,c.no_reg,
					a.total_amount,a.total_discount ";
		$sql .= " HAVING (CASE WHEN a.total_amount < 0 THEN  -- returan
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
									0
								 ELSE
									coalesce(b.amount,0)
								 END) > a.total_amount
							ELSE
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
										0
								 ELSE
									coalesce(b.amount,0)
								 END) < a.total_amount
							END) ";
		$sql .= " order by a.bill_date";
      
    if ($this->get_var('show_now') == 'yes')
    {
  		$rs = $base->dbQuery($sql);#echo $sql;
    }
    else
    {
      $rs = $base->dbQuery($sql);//$base->dbQuery("SELECT 1 WHERE 1=2");
    }
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{

			if($rs->fields['total_discount'] <=0 && ($rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
			{
				$os = $rs->fields['total_amount'] - ($rs->fields['total_payment']);
			}
			else
				$os = $rs->fields['total_amount'] - $rs->fields['total_payment'];
			/*if($os<=0)
			{
				$rs->moveNext();
				continue;
			}*/
			
			$vtotal += $os;
			$tpl->assignDynamic('row', array(
				'VNO'				=> $vno,
				'VMRN'				=> $rs->fields['mrn'],
				'VNAME'			=> $rs->fields['name_real'],
				'VNOREG'			=> $rs->fields['no_reg'],
				'VADM DATE'	=> $rs->fields['reg_date'],
				'VTOTAL_AMOUNT'	=> ($is_excel=='1')?$rs->fields['total_amount']:$this->format_money($base,$rs->fields['total_amount']),
				'VTOTAL_PAYMENT'	=> ($is_excel=='1')?$rs->fields['total_payment']:$this->format_money($base,$rs->fields['total_payment']),
				'VWARD'			=> $rs->fields['location'],
				'VPID'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VREGPID'		=> $rs->fields['regpid'],
				'VBPID' => $rs->fields['bpid'],
				'TOTAL'			=> ($is_excel=='1')?$os:$this->format_money($base, $os),
				'VNOTES'  => $rs->fields['ots_notes'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Export To Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_osbill_popup&stanggal_bill='.$awal.'&etanggal_bill='.$ahir.'&show_now=yes&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'OUTSTANDING BILL REPORT'	=>	$base->getLang('OUTSTANDING BILL REPORT (PRIVATE)'),
			'PERIODA'				=>	$base->getLang('Sampai Tanggal Bill'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Total'),
			'TOTAL_AMOUNT'			=>  $base->getLang('Total Bill'),
			'TOTAL_PAYMENT'			=>  $base->getLang('Total Payment'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'SID'						=>	MYSID,
      'MRN_SEARCH'           => $this->get_var('mrn'),
      'SHOW'          => $this->get_var('show_now'),
	  'STGL'		  => $awal,
	  'ETGL'			=> $ahir,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/

//----------------------------------------------------------------------------------------------
	function sub_report_outsanding_bill_old($base) /*{{{*/
	{	
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_osbill.xls');
			$tpl=$base->_get_tpl('report_outstand_bill_new_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_outstand_bill_new.html');
			
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);				

    $mrn = ereg_replace("^[0]?[0]?[0]?[0]?[0]",'',str_replace('-','',$this->get_var('mrn')));
    //echo ("INI:".$mrn);
    //$base->db->debug = true;
		
		$sql = "
						SELECT SUM(COALESCE(p.amount,0)) AS total_payment
										,(SELECT COALESCE(SUM(x.amount),0) FROM bill_patient_payment x WHERE x.bpid=p.bpid AND x.pay_type='3' AND DATE(x.pay_date)<='".$dt['end']."') AS total_payment_assur
										,ax.*
						FROM (
								 SELECT  a.bpid,a.total_amount,a.total_discount
												 ,a.regpid,b.pid,format_rm(c.pid)AS mrn,b.no_reg
                         ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
                         ,b.reg_date
												 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
												 ,(CASE WHEN b.is_inpatient='t' THEN
																(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
													 ELSE
																(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
													 END) AS location
								 FROM    bill_patient a, regpatient b, person c
								 WHERE   b.regpid=a.regpid AND c.pid=b.pid
								 					";
		$sql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
		$sql .= ($mrn!='')?"AND c.pid='".$mrn."'":"";
		$sql .= "							 --AND DATE(a.bill_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
													AND DATE(a.bill_date) <= '".$dt['end']."'
								 GROUP BY a.bpid,a.total_amount,a.total_discount,a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date
								 					,ifirm_name
                          ,location
                          ,b.nama_bebas
								 )ax
						LEFT JOIN bill_patient_payment p ON p.bpid=ax.bpid
						WHERE DATE(p.pay_date)<='".$dt['end']."'
									AND p.pay_type<>3
											 ";
		$sql .= "GROUP BY ax.bpid,ax.total_amount,ax.total_discount,ax.regpid,ax.pid,ax.mrn,ax.no_reg,ax.name_real,ax.reg_date
											,ifirm_name
                      ,location
											,total_payment_assur
						          ,p.bpid
						HAVING COALESCE(SUM(p.amount),0)<>ax.total_amount
									 AND ax.total_discount<=0
                   AND (SELECT COALESCE(SUM(x.amount),0) FROM bill_patient_payment x WHERE x.bpid=p.bpid AND x.pay_type='3' AND DATE(x.pay_date)<'".$dt['end']."') + COALESCE(SUM(p.amount),0) + 
                   (SELECT SUM((CASE WHEN COALESCE(k.is_closed,'f')='f' THEN j.credit ELSE 0 END))
                    FROM  cashbank_inout k, cashbank_inoutdetail j
                    WHERE k.cbiid=j.cbiid AND k.cbitype=5 AND j.credit>0 AND k.ref_id=ax.bpid)
                       <
                       ax.total_amount";	
    if ($this->get_var('show_now') == 'yes')
    {
  		$rs = $base->dbQuery($sql);#echo $sql;
    }
    else
    {
      $rs = $base->dbQuery("SELECT 1 WHERE 1=2");
    }
		
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			#if($rs->fields['total_discount']<=0 && ($rs->fields['total_payment_assur']+$rs->fields['total_payment'])>=$rs->fields['total_amount'])// disinyalir data tidak valid tapi sudah lunas
			#{
			#	$rs->moveNext();
			#	continue;
			#}
			if($rs->fields['total_discount']<=0 && ($rs->fields['total_payment_assur']+$rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
			{
				$os = $rs->fields['total_amount'] - ($rs->fields['total_payment']+$rs->fields['total_payment_assur']);
			}
			else
				$os = $rs->fields['total_amount'] - $rs->fields['total_payment'];
			if($os<=0)
			{
				$rs->moveNext();
				continue;
			}
			$vtotal += $os;
			$tpl->assignDynamic('row', array(
				'NO'				=> $vno,
				'MRN'				=> $rs->fields['mrn'],
				'NAME'			=> $rs->fields['name_real'],
				'NOREG'			=> $rs->fields['no_reg'],
				'ADM DATE'	=> $dp->dbtstamp2stringlong($rs->fields['reg_date']),
				'CORP CODE'	=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$os:$this->format_money($base, $os),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_osbill_popup&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'OUTSTANDING BILL REPORT'	=>	$base->getLang('OUTSTANDING BILL REPORT'),
			'PERIODA'				=>	$base->getLang('Perioda'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'					=>	$base->getLang('Total'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'SID'						=>	MYSID,
      'MRN'           => $this->get_var('mrn'),
      'SHOW'          => $this->get_var('show_now'),
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_settlement_report ($base)/*{{{*/
	{
		//$base->db->debug = true;
		#$show_all = $this->get_var("show_all");
		$tpl = $base->_get_tpl('unbill_settlement_report.html');
		$inpatient = $this->get_var('inpatient');
		$sdate = $this->get_var('sdate',date('d-m-Y'));
		$edate = $this->get_var('edate',date('d-m-Y'));
		$tplr =&$tpl->defineDynamicBlock('row');
		$tpla =&$tplr->defineDynamicBlock('anak');
		
		$dp = new dateparse();
		
		if($inpatient == 'f')
		{
			$selop = 'selected';
			$addsql = " AND b.is_inpatient='f' ";
		}
		else if ($inpatient == 't')
		{
			$selip = 'selected';
			$addsql = " AND b.is_inpatient='t' ";
		}
		else
		{
			$selall = 'selected';
			$addsql = "";
		}	
		
		//isi parameter, kosong bila excell
		if ($this->get_var('xls') == '')
		{
			$tpl_param = $base->_get_tpl('unbill_settlement_rep_param.html');
			$tpl_param->assign(array(
				'MOD' => 'report_unbill',
				'SID' => MYSID,
				'sdate' => $sdate,
				'edate' => $edate,
				'CMD' => 'settlement_report',
				//'coaid_ap' => $rs->getMenu2('coaid_ap', $coaid_ap, true, false,0,'onChange="just_reload();"'),
				//'coid' => $rs2->getMenu2('coid', $coid, true, false),
				'SHOW_ALL'  => $show_all,
				'SELOP'		=>	$selop,
				'SELIP'		=>	$selip,
				'SELALL'	=>	$selall,
				'TITLE'		=>	'Unbill',
			));
		
		
			$tpl->assign('PARAM',$tpl_param,'template');
		}
		else //xls
		{
			$tpl->assign('PARAM','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; '.'filename=unbill_settlement_report.xls');
		}
		
		/* sql begin old */
		$sql_begin = "--// BEGINNING BALANCE //--
					SELECT b.no_reg, round(SUM(COALESCE(a.amount,0)+COALESCE(a.potongan,0)),0) as myamount
					FROM bill_patient_row a
							 LEFT JOIN bill_patient bp ON bp.bpid=a.bpid
							 , regpatient b
					WHERE a.regpid=b.regpid
								AND DATE(a.input_date) < '{$sdate}'
								AND DATE(a.input_date) > '2007-11-30'
								--AND a.bphid <> '32'
								AND a.is_paket = 'f'
								$addsql
								AND (
								a.bpid IS NULL
										OR
								COALESCE(DATE(bp.bill_date),DATE('{$sdate}')+1) >= '{$sdate}' )
					GROUP BY b.no_reg
					--HAVING SUM(a.amount+a.potongan) > 0
					 "; 
		
		#$rs_begin = $base->dbQuery($sql_begin);
		
		/*$arr_begin = array();
		$beginning_balance = 0;
		while (!$rs_begin->EOF)
		{
			
			$arr_begin[$rs_begin->fields['no_reg']] = $rs_begin->fields['myamount'];
			$beginning_balance += $rs_begin->fields['myamount'];
			$rs_begin->moveNext();
		}
		
		$tpl->assignDynamic('row', array(
					'total_coname'      => 'BEGINING BALANCE ALL ',
					'name'      => '',
					'no'				=>	'',
					'noreg'			=>	'',
					'ref_text'		=>	'',
					'mydate'			=>	'',
					'myamount'		=>	'',
					'saldo'				=>	'',
					'jml_myamount'=> '',
					'jml_up0'     => ($xls)?$saldo:$this->format_money($base,$beginning_balance),        
				));
		$tpl->assign('anak','');
		$tpl->parseConcatDynamic('row');
		$tpla->emptyParsedPage();*/
		
    //lola							/*{{{*/
		$sql = "SELECT aa.no_reg,aa.name_real,aa.date,aa.myamount,aa.ref_text
									 , CASE WHEN DATE(aa.date) BETWEEN '{$sdate}' AND '{$edate}' THEN 'movement' ELSE 'openning' END AS note
						FROM (
							SELECT  null as bpid,b.no_reg, (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
								,  DATE(a.input_date) as date
								,  round(SUM(a.amount+a.potongan),0) AS myamount
								,  NULL as ref_text
							FROM bill_patient_row a
								LEFT JOIN bill_patient bp ON bp.bpid=a.bpid
								,  regpatient b,  person c
							WHERE a.regpid=b.regpid AND b.pid=c.pid
										AND a.is_paket='f'									
										AND DATE(a.input_date) <= '{$edate}'	
											AND DATE(a.input_date) > '2007-11-30'	
                      $addsql
							GROUP BY b.no_reg, b.pid, b.nama_bebas, c.name_real, b.reg_date, DATE(a.input_date)
							HAVING SUM(a.amount+a.potongan) <> 0
													
							UNION ALL
													
							SELECT DISTINCT bp.bpid,b.no_reg, (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
										 ,  bp.bill_date as date
										 ,  -1*round((bp.total_amount+bp.total_discount),0) as myamount
										 ,  bp.bill_type||' '||bp.bill_no as ref_text
							FROM bill_patient_row a
										 ,  bill_patient bp
								 ,  regpatient b,  person c
							WHERE a.regpid=b.regpid AND b.pid=c.pid AND bp.bpid=a.bpid
								AND a.is_paket='f'
								AND (bp.total_amount+bp.total_discount) <> 0
								--AND (a.amount+a.potongan) <> 0
								AND DATE(bp.bill_date) <= '{$edate}'
                $addsql
						) aa
						ORDER BY aa.no_reg, aa.date";/*}}}*/


    $sql = "SELECT aa.regpid,aa.date,aa.myamount,aa.ref_text
      , CASE WHEN DATE(aa.date) BETWEEN '{$sdate}' AND '{$edate}' THEN 'movement' ELSE 'openning' END AS note
      ,b.no_reg, (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      FROM (
        SELECT  null as bpid,
        --(CASE WHEN DATE(a.input_date) BETWEEN '{$sdate}' AND '{$edate}' THEN a.regpid ELSE 0 END) AS regpid,
        a.regpid,
        (CASE WHEN DATE(a.input_date) BETWEEN '{$sdate}' AND '{$edate}' THEN b.pid ELSE 0 END) AS pid,
        (CASE WHEN DATE(a.input_date) BETWEEN '{$sdate}' AND '{$edate}' THEN DATE(a.input_date) ELSE '2000-01-01' END) as date,
        round(SUM(a.amount+a.potongan),0) AS myamount,
        NULL as ref_text
        FROM bill_patient_row a, regpatient b
        WHERE a.is_paket='f'                  
          AND DATE(a.input_date) <= '{$edate}' AND a.regpid=b.regpid $addsql
        GROUP BY 
        a.regpid,
        (CASE WHEN DATE(a.input_date) BETWEEN '{$sdate}' AND '{$edate}' THEN b.pid ELSE 0 END),
        (CASE WHEN DATE(a.input_date) BETWEEN '{$sdate}' AND '{$edate}' THEN DATE(a.input_date) ELSE '2000-01-01' END)
        HAVING SUM(a.amount+a.potongan) <> 0
                    
        UNION ALL
                    
        SELECT 
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bpid ELSE 0 END) AS bpid,
        --(CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.regpid ELSE 0 END) AS regpid, 
        bp.regpid, 
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN b.pid ELSE 0 END) AS pid, 
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bill_date ELSE '2000-01-01' END) as date,
        SUM(-1*round((bp.total_amount+bp.total_discount),0)) as myamount,
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bill_type||' '||bp.bill_no ELSE '' END) as ref_text
        FROM bill_patient bp, regpatient b
        WHERE (bp.total_amount+bp.total_discount) <> 0
          AND DATE(bp.bill_date) <= '{$edate}' AND bp.regpid=b.regpid $addsql
        GROUP BY
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bpid ELSE 0 END) ,
        bp.regpid , 
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN b.pid ELSE 0 END), 
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bill_date ELSE '2000-01-01' END) ,
        (CASE WHEN DATE(bp.bill_date) BETWEEN '{$sdate}' AND '{$edate}' THEN bp.bill_type||' '||bp.bill_no ELSE '' END) 
      ) aa 
      LEFT JOIN regpatient b ON (aa.regpid=b.regpid)
      LEFT JOIN person c ON (b.pid=c.pid)
      ORDER BY aa.regpid, aa.date";
		
		$rs = $base->dbQuery($sql);
		#echo $sql;
		$beginning_balance = 0;
		$arr_open = array();
		$arr_move = array();
		while (!$rs->EOF)
		{			
			if($rs->fields['note'] == 'openning')
			{
				$arr_open[$rs->fields['no_reg']] += $rs->fields['myamount'];
				$beginning_balance += $rs->fields['myamount'];
			}
			else
			{
				$arr_move[$rs->fields['no_reg']]['name_real'][] = $rs->fields['name_real'];
				$arr_move[$rs->fields['no_reg']]['date'][] = $rs->fields['date'];
				$arr_move[$rs->fields['no_reg']]['myamount'][] = $rs->fields['myamount'];
				$arr_move[$rs->fields['no_reg']]['ref_text'][] = $rs->fields['ref_text'];
			}
			$rs->moveNext();
		}
		
		$tpl->assignDynamic('row', array(
					'total_coname'      => 'BEGINING BALANCE ALL ',
					'name'      => '',
					'no'				=>	'',
					'noreg'			=>	'',
					'ref_text'		=>	'',
					'mydate'			=>	'',
					'myamount'		=>	'',
					'saldo'				=>	'',
					'jml_myamount'=> '',
					'jml_up0'     => ($xls)?$beginning_balance:$this->format_money($base,$beginning_balance),        
				));
		$tpl->assign('anak','');
		$tpl->parseConcatDynamic('row');
		$tpla->emptyParsedPage();
		
		$ada = false;
		$ttl_mysaldo = $beginning_balance;
		#echo $ttl_mysaldo;
		foreach($arr_move as $noreg => $val)
		{
			$anak_printed = false;
			
			$name = $arr_move[$noreg]['name_real'][0];
			$ttl_myamount = 0;
			$mysaldo = $arr_open[$noreg];
		
			//print SUB TOTAL
			$tplr->assignDynamic('anak', array(
				'no'      => '',
				'name'  => '',
				'noreg'	=>	'',
				'ref_text'=> '',
				'mydate'  => '',
				'duedate' => '',
				'myamount'=> '',
				'saldo'		=>	'',      
			));
			$tplr->parseConcatDynamic('anak');
			
			$tpl->assignDynamic('row', array(
					'total_coname'      => 'BEGINING BALANCE '.$name,
					'name'      => '',
					'no'				=>	'',
					'noreg'			=>	'',
					'ref_text'		=>	'',
					'mydate'			=>	'',
					'myamount'		=>	'',
					'saldo'				=>	'',
					'jml_myamount'=> '',
					'jml_up0'     => ($xls)?$mysaldo:$this->format_money($base,$mysaldo),        
				));
			$tpl->parseConcatDynamic('row');
			$tpla->emptyParsedPage();
		
				foreach($arr_move[$noreg]['myamount'] as $k => $myamount)
				{
					$ttl_myamount += $myamount;
					$mysaldo += $myamount;
					$ttl_mysaldo += $myamount;
					
					$tplr->assignDynamic('anak', array(
						'no'      => ++$i,
						'noreg'	=>	$noreg,
						'name'  => ($myamount<0)?'Bill '.$name:$name,
						'ref_text'=> $arr_move[$noreg]['ref_text'][$k],
						'mydate'  => $dp->dbtstamp2string($arr_move[$noreg]['date'][$k]),
						'myamount'=> ($xls)?$myamount:$this->format_money($base,$myamount),
						'saldo'		=>	($xls)?$mysaldo:$this->format_money($base,$mysaldo),      
					));
			
					$rs->moveNext();
					$tplr->parseConcatDynamic('anak');
					$anak_printed = true;
				}
			
				$tpl->assignDynamic('row', array(
					'total_coname'      => 'ENDING BALANCE '.$name,
					'jml_myamount'=> ($xls)?$ttl_myamount:$this->format_money($base,$ttl_myamount),
					'jml_up0'     => ($xls)?$mysaldo:$this->format_money($base,$mysaldo),        
				));
				$tpl->parseConcatDynamic('row');
				$tpla->emptyParsedPage();
		
			}
		
			//print ENDING TOTAL
			$tplr->assignDynamic('anak', array(
				'no'      => '',
				'name'  => '',
				'noreg'	=>	'',
				'ref_text'=> '',
				'mydate'  => '',
				'duedate' => '',
				'myamount'=> '',
				'saldo'		=>	'',      
			));
			$tplr->parseConcatDynamic('anak');
				
			$tpl->assignDynamic('row', array(
						'total_coname'      => 'TOTAL ENDING BALANCE ',
						'name'      => '',
						'no'				=>	'',
						'noreg'			=>	'',
						'ref_text'		=>	'',
						'mydate'			=>	'',
						'myamount'		=>	'',
						'saldo'				=>	'',
						'jml_myamount'=> '',
						'jml_up0'     => ($xls)?$ttl_mysaldo:$this->format_money($base,$ttl_mysaldo),        
					));
				$tpl->parseConcatDynamic('row');
				$tpla->emptyParsedPage();
				
			$this->tpl = $tpl;
	
	}/*}}}*/
	
	//BEGIN ADOPSI UOB
	function sub_report_unbill_uob($base)/*{{{*/
	{	
		//$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
	
		if ($is_excel == 1) 
		{//die("masuk");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_unbill.xls');
			$tpl=$base->_get_tpl('report_unbill_uob_excel.html');
		}else if ($is_excel == 2){
		    $tpl=$base->_get_tpl('report_unbill_uob_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_unbill_uob.html');
			
		$this->info_rs($base, $tpl);
		$startdate = $this->get_var('startdate',date('d-m-Y'));
		$tpl->Assign('TGL',$startdate);
			$tpl->defineDynamicBlock('row');
			$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);				
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
		
		$orderx		= $this->get_var('orderx');
	
		// update by dikdik	
		$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);		
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}

		$sql_old = "SELECT max(b.reg_notes) as reg_notes,
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) > 0 
				 order by date(b.reg_date) $orderx";	

    $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , e.bpid) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0
                  
      ) aaa,regpatient b, person c
      WHERE aaa.regpid=b.regpid AND b.pid=c.pid $adrm
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
      order by date(b.reg_date) $orderx";
    
		//echo "<pre>".$sql."</pre>";
		
		if ($this->get_var('startdate')!='')
		{
			if ($is_excel == 1)
			{
				$rs = $base->dbQuery($sql_old);
			}
			else
			{
				$rs = $base->dbQuery($sql_old);
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}
		
		$tpl->assign('PREVNEXT',$l);
			
		if($rs->EOF) 
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
				'NO'			=> $vno,
				'MRN'			=> $this->get_medical_record_id($rs->fields['mrn']),
				'NAME'			=> $rs->fields['name_real'],
				'ADM DATE'		=> $rs->fields['reg_date'],
				'CORP CODE'		=> $rs->fields['ifirm_name'],
				'WARD'			=> $rs->fields['location'],
				'TOTAL'			=> ($is_excel=='1')?$rs->fields['amount']:$this->format_money($base, $rs->fields['amount']),
				
				'VPID'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNOTES'		=> $rs->fields['reg_notes'],
				'VREGPID'   	=> $rs->fields['regpid'],
				'VNOREG'    	=> $rs->fields['no_reg'],
				'VPATIENT'  	=> $rs->fields['name_real'],
				'VCHECKOUT' 	=> $rs->fields['reg_date'],
				'VBILL'  		=> $rs->fields['amount'],
				'VBARIS'  		=> $vno,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="popFullScreen(\'print.php?mod=report_unbill_popup&cmd=report_unbill_uob&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
		$print = '<input type="button" value = "Print" onClick="popFullScreen(\'print.php?mod=report_unbill_popup&cmd=report_unbill_uob&startdate='.$startdate.'&d='.$dt['d'].'&m='.$dt['m'].'&y='.$dt['y'].'&d2='.$dt['d2'].'&m2='.$dt['m2'].'&y2='.$dt['y2'].'&is_excel=2&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($from=='ar')
		{
			$action = '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID;
		}
		else if ($from=='report')
		{
			$action = '?mod=report_unbill_popup&cmd=report_unbill_uob&from=report&'.MYSID;
		}
		else
		{
			$action = '?mod=kasir_report_unbill&'.MYSID;
		}
        
        if($is_inp=='t'){
            $ward = $base->getLang('Info Ruang Ipan');
        }else if($is_inp=='f'){
            $ward = $base->getLang('Info Ruang Jalan');
        }else{
            $ward = $base->getLang('Info Ruang Jalan/Inap');
        }
		
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'UNBILL REPORT'	=>	$base->getLang('Laporan Unbill'),
			'PERIODA'				=>	$base->getLang('S/D Tanggal'),
			'namehead'				=>	$base->getLang('Nama / RM'),
			'OUTPATIENT'		=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'			=>	$base->getLang('Rawat Inap'),
			'SELECT_F'			=>	$select_f,
			'SELECT_T'			=>	$select_t,
			'Tampil'				=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'					=>	$base->getLang('Nama'),
			'NOREG'					=>	$base->getLang('No. Registrasi'),
			'ADM DATE'			=>	$base->getLang('Tgl. Masuk'),
			'TIME'					=>	$base->getLang('Jam Masuk'),
			'CORP CODE'			=>	$base->getLang('Kode Perusahaan'),
			'WARD'					=>	$ward,
			'TOTAL'					=>	$base->getLang('Subtotal This Page'),
			'VTOTAL'				=>	$this->format_money($base, $vtotal),
			'Tutup'					=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'					=>	$tipe,
			'ACTION'			=> $action,
			'SID'						=>	MYSID,
            'PRINT' => $print,
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_report_outsanding_bill_uob($base) /*{{{*/
	{	
		//query diubah total biar gak ruwet ... cuman baru bisa private doang... nirwan okt 2008
		
		//$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$penjamin = $this->get_var('penjamin','no');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_osbill.xls');
			$tpl=$base->_get_tpl('report_outstand_bill_uob_excel.html');
		}
		else
			$tpl=$base->_get_tpl('report_outstand_bill_uob.html');
		
		$this->info_rs($base, $tpl);	

		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);				
		//$awal		= $this->get_var('yq')."-".$this->get_var('mq')."-".$this->get_var('dq'); 
		//$ahir		= $this->get_var('y2')."-".$this->get_var('m2')."-".$this->get_var('d2'); 
		$awal		= $this->get_var('stanggal_bill',date('d-m-Y')); 
		$ahir		= $this->get_var('etanggal_bill',date('d-m-Y')); 
	    //$mrn = ereg_replace("^[0]?[0]?[0]?[0]?[0]",'',str_replace('-','',$this->get_var('mrn')));
        //modif by icep 4-9-2012
        if($this->get_var('mrn') != '')
		{
			$no_id = substr($this->get_var('mrn'),0,-9);
			if($no_id == '9000')
			{
				$rm_pas = substr($this->get_var('mrn'),-9);
			}
			else
			{
				$rm_pas = $this->get_var('mrn');
			}
		}
		
		$mrn = preg_replace("/\D/","",$rm_pas);	
    
		$sql = "select a.bpid,min(c.pid)as pid,min(c.regpid)as regpid,min(a.bill_date) as bill_date,
					a.total_amount,
					sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
							0
						ELSE
							coalesce(b.amount,0)
						END) as total_payment,
					(CASE WHEN min(c.pid)=0 THEN min(c.nama_bebas) ELSE min(d.name_real) END) AS name_real,
					min(c.no_reg) as no_reg,to_char(min(c.reg_date),'dd-MON-yyyy') as reg_date,
					(CASE WHEN c.is_inpatient='t' THEN
						(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=min(c.current_bed_nr))
						 ELSE
						(SELECT x.name_short FROM department x WHERE x.did=min(c.current_dept_nr))
					END) AS location,
					0 as total_payment_assur, min(a.ots_notes) as ots_notes,
					(now()-a.bill_date) as up,
                    c.ifirm_id
				from bill_patient a
					left join bill_patient_payment b on a.bpid=b.bpid
					join regpatient c on a.regpid=c.regpid
					join person d  on c.pid=d.pid
				where 
					DATE(a.bill_date) <= '".$ahir."' --between '".$awal."' AND '".$ahir."'
					AND	a.total_amount <> 0						
		";
		$sql .= ($penjamin=='no')?"AND c.ifirm_id is null ":"";
		$sql .= ($is_inp!='')?"AND c.is_inpatient='".$is_inp."'":"";
		$sql .= ($mrn!='')?"AND c.pid='".$mrn."'":"";
		$sql .= " group by a.bpid,c.is_inpatient,c.pid,a.bill_date,c.no_reg,
					a.total_amount,a.total_discount,c.ifirm_id ";
		$sql .= " HAVING (CASE WHEN a.total_amount < 0 THEN  -- returan
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
									0
								 ELSE
									coalesce(b.amount,0)
								 END) > a.total_amount
							ELSE
								sum(CASE WHEN Date(b.pay_date) > '".$ahir."' THEN
										0
								 ELSE
									coalesce(b.amount,0)
								 END) < a.total_amount
							END) ";
		$sql .= " order by a.bill_date";
		
		//echo("<pre>".$sql."</pre>");
		//$tpl->assign('SQL',$penjamin);
		if ($this->get_var('show_now') == 'yes')
		{
			$rs = $base->dbQuery($sql);#echo $sql;
		}
		else
		{
			$rs = $base->dbQuery($sql);//$base->dbQuery("SELECT 1 WHERE 1=2");
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}			
		
		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$up0 = $up1 = $up2 = $up3 = $up4 = '';
			$up  = ($rs->fields['up']=='00:00:00' )? 0 : trim($rs->fields['up'], 'days');	
			
			if($up<=0)$up0 = $rs->fields['total_amount'];
			elseif($up>0 && $up<16) $up1 = $rs->fields['total_amount'];
			elseif($up>=16 && $up<31) $up2 = $rs->fields['total_amount'];
			elseif($up>=31 && $up<61) $up3 = $rs->fields['total_amount'];
			else $up4 = $rs->fields['total_amount'];

			if($rs->fields['total_discount'] <=0 && ($rs->fields['total_payment'])<$rs->fields['total_amount'])// disinyalir data tidak valid tapi belom lunas
			{
				$os = $rs->fields['total_amount'] - ($rs->fields['total_payment']);
			}
			else
				$os = $rs->fields['total_amount'] - $rs->fields['total_payment'];
			/*if($os<=0)
			{
				$rs->moveNext();
				continue;
			}*/
			
			if($rs->fields['ifirm_id'] != NULL) {
				$class_red = 'class="red"';
				$style_red = 'style="background-color:#ff0000;"';
			} else {
				$class_red = '';
				$style_red = '';
			}
			
			$vtotal += $os;
			$tpl->assignDynamic('row', array(
				'VNO'				=> $vno,
				'VMRN'				=> $rs->fields['mrn'],
				'VNAME'				=> $rs->fields['name_real'],
				'VAGE'				=> $up,
				'VNOREG'			=> $rs->fields['no_reg'],
				'VADM DATE'			=> $rs->fields['reg_date'],
				'VTOTAL_AMOUNT'		=> ($is_excel=='1')?$rs->fields['total_amount']:$this->format_money($base,$rs->fields['total_amount']),
				'VTOTAL_PAYMENT'	=> ($is_excel=='1')?$rs->fields['total_payment']:$this->format_money($base,$rs->fields['total_payment']),
				'VWARD'				=> $rs->fields['location'],
				'VPID'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VREGPID'			=> $rs->fields['regpid'],
				'VBPID' 			=> $rs->fields['bpid'],
				'TOTAL'				=> ($is_excel=='1')?$os:$this->format_money($base, $os),
				'VNOTES'  			=> $rs->fields['ots_notes'],
				'up0'     			=> ($is_excel)?$up0:$this->format_money($base,$up0),          
				'up1'     			=> ($is_excel)?$up1:$this->format_money($base,$up1),
				'up2'     			=> ($is_excel)?$up2:$this->format_money($base,$up2),
				'up3'     			=> ($is_excel)?$up3:$this->format_money($base,$up3),
				'up4'     			=> ($is_excel)?$up4:$this->format_money($base,$up4),
				
				'class_red'			=>$class_red,
				'style_red'			=>$style_red,

			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$vno++;
		}
				
		$save_to_excel = '<input type="button" value = "Export To Excel" 	onClick="window.location.replace(\'print.php?mod=report_osbill_popup&stanggal_bill='.$awal.'&etanggal_bill='.$ahir.'&show_now=yes&is_excel=1&penjamin='.$penjamin.'&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
		
		$select_f=($is_inp=='f')?"SELECTED":"";
		$select_t=($is_inp=='t')?"SELECTED":"";
		if($penjamin=='yes') {
			$check_yes = 'checked="checked"';
			$check_no = '';
		} else {
			$check_yes = '';
			$check_no = 'checked="checked"';
		}
		
		$tpl->assign(array(
			'NO'						=>	$base->getLang('No.'),
			'OUTSTANDING BILL REPORT'	=>	$base->getLang('OUTSTANDING BILL REPORT (PRIVATE)'),
			'PERIODA'					=>	$base->getLang('Sampai Tanggal Bill'),
			'OUTPATIENT'				=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'					=>	$base->getLang('Rawat Inap'),
			'SELECT_F'					=>	$select_f,
			'SELECT_T'					=>	$select_t,
			'Tampil'					=>	$base->getLang('Tampil'),
			'MRN'						=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'NOREG'						=>	$base->getLang('No. Registrasi'),
			'ADM DATE'					=>	$base->getLang('Tgl. Masuk'),
			'CORP CODE'					=>	$base->getLang('Kode Perusahaan'),
			'WARD'						=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'						=>	$base->getLang('Total'),
			'TOTAL_AMOUNT'				=>  $base->getLang('Total Bill'),
			'TOTAL_PAYMENT'				=>  $base->getLang('Total Payment'),
			'VTOTAL'					=>	$this->format_money($base, $vtotal),
			'Tutup'						=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'				=>	$save_to_excel,
			'TIPE'						=>	$tipe,
			'SID'						=>	MYSID,
			'MRN_SEARCH'           		=> $this->get_var('mrn'),
			'SHOW'          			=> $this->get_var('show_now'),
			'STGL'		  				=> $awal,
			'ETGL'						=> $ahir,
	  
			'ya'						=>$base->getLang('Ya'),
			'tidak'						=>$base->getLang('Tidak'),
			'check_yes'					=>$check_yes,
			'check_no'  				=>$check_no,
			'PENJAMIN'  				=>$base->getLang('Termasuk pasien penjamin'),
		));
		
		$this->tpl=$tpl;	

	} /*}}}*/
	
	function sub_change_bill_notes($base) /*{{{*/
	{
		
		//info dari yang passsing
		//<a href="#" Onclick="NewWindow('?mod=report_company_bill_popup&cmd=change_bill_notes&bpid={VBPID}&billno={VBILLNO}&patient={VPATIENT}&reg_no={VREGNO}&check_out={VCHECKOUT}&bill_amount={VBILL}&notes={TXT_NOTES}','Changes Bill Notes',600,800,'yes');return false;"><img src="images/icon/documents.gif" alt="{Print_Invoice}" width="16" border="0" align="absmiddle" /></a>
		
		$chg_regpid = $this->get_var('chg_regpid');
		$act_ganti= $this->get_var('act_ganti');
		$txt_notes = $this->get_var('txt_notes');
		$baris_ganti = $this->get_var('baris_ganti');
		
		$user_id 		= $_SESSION['userdata']->pid;
		
		$noted_by =  $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$user_id);
		$today = date('Y-M-d');

		$txt_notes .= ' (by : ' . $noted_by . ' '. $today .')';
					
		if ($act_ganti=='y') 
		{
		   $sql  = "update regpatient set reg_notes ='".$txt_notes ."' where regpid =". $chg_regpid;
		   $ok = $base->db->Execute($sql);
		   
		   //echo $sql;
		   
		   echo"<script language='javascript'>window.opener.location.reload(); window.close();</script>";
		}
		else 
		{
		
  		$tpl = $base->_get_tpl('bill_ganti_notes.html');
  						
  		$regpid = $this->get_var('regpid');
  		$patient = $this->get_var('patient');
  		$reg_no = $this->get_var('no_reg');
  		$check_out = $this->get_var('check_out');
  		$bill_amount = $this->get_var('bill_amount');
  		$baris = $this->get_var('baris');
  		$notes =  $base->dbGetOne("	SELECT reg_notes FROM regpatient WHERE regpid=".$regpid);
  				
  		// SHOW data bill notes
  		$tpl->assign(array(
  			'VREGPID'				=> $regpid,
  			'VBILLNO'				=> $billno,
  			'VPATIENT'			=> $patient,
  			'VREG_NO'				=> $reg_no,
  			'VCHECK_OUT'		=> $check_out,
  			'VBILL_AMOUNT'	=> $bill_amount,
  			'VNOTES'				=> $notes,
  			'VBARIS'				=> $baris,
  			
  		));
  		
  		$this->tpl = $tpl;
		}
    
	} /*}}}*/
	
	function sub_change_ots_notes($base) /*{{{*/
	{		
		$chg_bpid = $this->get_var('chg_bpid');
		$act_ganti= $this->get_var('act_ganti');
		$txt_notes = $this->get_var('txt_notes');
		$baris_ganti = $this->get_var('baris_ganti');
		
		$user_id 		= $_SESSION['userdata']->pid;
		
		$noted_by =  $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$user_id);
		$today = date('Y-M-d');

		$txt_notes .= ' (by : ' . $noted_by . ' '. $today .')';
					
		if ($act_ganti=='y') 
		{
		   $sql  = "update bill_patient set ots_notes ='".$txt_notes ."' where bpid =". $chg_bpid;
		   $ok = $base->db->Execute($sql);
		   
		   //echo $sql;
		   
		   echo"<script language='javascript'>window.opener.location.reload(); window.close();</script>";
		}
		else 
		{
		
  		$tpl = $base->_get_tpl('bill_ganti_ots_notes.html');
  						
  		$bpid = $this->get_var('bpid');
  		$patient = $this->get_var('patient');
  		$reg_no = $this->get_var('no_reg');
  		$check_out = $this->get_var('check_out');
  		$bill_amount = $this->get_var('bill_amount');
  		$baris = $this->get_var('baris');
  		$notes =  $base->dbGetOne("	SELECT ots_notes FROM bill_patient WHERE bpid=".$bpid);
  				
  		// SHOW data bill notes
  		$tpl->assign(array(
  			'VBPID'				  => $bpid,
  			'VBILLNO'				=> $billno,
  			'VPATIENT'			=> $patient,
  			'VREG_NO'				=> $reg_no,
  			'VCHECK_OUT'		=> $check_out,
  			'VBILL_AMOUNT'	=> $bill_amount,
  			'VNOTES'				=> $notes,
  			'VBARIS'				=> $baris,
  			
  		));
  		
  		$this->tpl = $tpl;
		}
    
	} /*}}}*/
	// END ADOPSI UOB




	/* BUAT AMBIL NILAI NYA AJA */

	function sub_report_unbill_value_only($base,$myifirm_id,$startdate = 'now()')/*{{{*/
	{	

	//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$is_inp = $this->get_var('is_inp');
		$is_excel = $this->get_var('is_excel');
		$from=$this->get_var('from');
		$is_discharged=$this->get_var('is_discharge');
		$nama_penjamin = $this->get_var('penjamin');
			
       // $startdate = $this->get_var('startdate',date('d-m-Y'));
			
		$startdate = date('d-m-Y',strtotime($startdate));
		
		$dp = new dateparse;
			//$dt = $this->fill_date_options($base,$tpl);				
		$startdate_arr = explode('-',$startdate);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $dp->iddate2isodate($startdate),
		);
		
		$orderx		= $this->get_var('orderx');
	
		// update by dikdik	
		$namerm 	= str_replace('-','',trim($this->get_var('namerm'))); 
		$carinama  = strtoupper($namerm);
		$key_parse	= substr($carinama,0,4);		
		if ($key_parse == "9000"){$carinama	= substr($carinama,4);}

		$valid = array(
			"$carinama",
		);

		if ($carinama !=""){
			foreach ($valid as $element) {
				if (!is_numeric($element)) {
				
				
				//select NAME REAL
				$adrm		= "AND ((UPPER(c.name_real) like '%$carinama%') OR (UPPER(b.nama_bebas) like '%$carinama%'))";		
				}else{
				$adrm		= "AND b.pid=$carinama";
				}
			}
		}else {
		$adrm	= "";
		}
        if ($nama_penjamin=="-2"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id ISNULL";		
		}
        if ($nama_penjamin=="-3"){
				//select NAME REAL
				$id_penjamin		= "";		
		}
        
        if ($nama_penjamin=="-1"){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id IS NOT NULL";		
		}
        
        if (($nama_penjamin!="-3")&&($nama_penjamin!="-2")&&($nama_penjamin!="-1")){
				//select NAME REAL
				$id_penjamin		= " AND b.ifirm_id = '".$nama_penjamin."'";		
		}
       if ($nama_penjamin==""){
                 //select NAME REAL
                 $id_penjamin    = ""; //" AND b.ifirm_id IS NOT NULL";
                     }

    
        $sql_penjamin = "SELECT a.ifirm_name,a.ifirm_id FROM insurance_firm a WHERE a.ftid=1
                        UNION
                        SELECT 'SEMUA UMUM DAN PERUSAHAAN' AS ifirm_name, '-3' AS ifirm_id
                        UNION
                        SELECT 'SEMUA UMUM' AS ifirm_name, '-2' AS ifirm_id
                        UNION
                        SELECT 'SEMUA PERUSAHAAN' AS ifirm_name, '-1' AS ifirm_id
                        ORDER BY ifirm_id, ifirm_name";
		$penjamin = $base->dbquery($sql_penjamin);
        $cmb2 = $penjamin->getmenu2('penjamin',$nama_penjamin,true,false,0,'class="textbox" id="penjamin"');

         //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
		
		//menampilkan ruangan by rino 
		#$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);
  //          while(!$penjamin->EOF){
               
  //              $cmb = "<option value = '".$penjamin->fields['ifirm_id']."' >".$penjamin->fields['ifirm_name']."</option>";
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$firm = $this->get_var('firm');
        $sqlf = "SELECT 'Asuransi' AS ifirm_name, 1 AS ifirm_id UNION
				--SELECT 'JKN / BPJS' AS ifirm_name, $ifirm_bpjs AS ifirm_id UNION
				SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id
                ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

        	
		$sql_old = "SELECT max(b.reg_notes) as reg_notes,
					(SUM(a.amount + a.potongan)) AS amount
					,a.regpid,b.pid,c.pid AS mrn,b.no_reg
					,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
					 ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
					 ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
					 ,(CASE WHEN b.is_inpatient='t' THEN
									(SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
						 ELSE
									(SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
						 END) AS location
				FROM   bill_patient_row a
						LEFT JOIN bill_patient bp ON (bp.bpid=a.bpid),
							 regpatient b, person c
				WHERE  b.regpid=a.regpid AND c.pid=b.pid
					 AND DATE(a.input_date) <= '".$dt['end']."'
           --sementara
					 --AND (DATE(a.input_date) >= '".$dt['end']."' OR DATE(bp.bill_date)='".$dt['end']."')
					 AND (a.bpid IS NULL
						  OR
						 (COALESCE(DATE(bp.bill_date),DATE('{$dt['end']}')+1)>'".$dt['end']."') )
				   $adrm $id_penjamin
											 ";
		$sql_old .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";
    	//special, tidak ada unbill dibawah bulan desember ...
		$sql_old .= "GROUP BY a.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas
                 HAVING (SUM(a.amount + a.potongan)) <> 0 
				 order by date(b.reg_date) $orderx";	

	$addsql = $is_discharged ? " and b.is_discharged='{$is_discharged}'" : "";
	$addsql .= ($is_inp!='')?"AND b.is_inpatient='".$is_inp."'":"";


	if($this->get_var('kelas') != '')
	{
		$addsql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr)) = '".$this->get_var('kelas')."'";
	}

	if($this->get_var('ruangan') != '')
	{
		$addsql .= "AND lower((SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = b.current_bed_nr))) like lower('%".$this->get_var('ruangan')."%')";
	}

	if ($firm == 1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) != 0 AND b.ifirm_id != ".$ifirm_bpjs;
	elseif ($firm == $ifirm_bpjs)
		$addsql .= " AND b.ifirm_id = ".$ifirm_bpjs;
	elseif ($firm == -1)
		$addsql .= " AND COALESCE(b.ifirm_id, 0) = 0";

    $sql = "SELECT MAX(reg_notes) as reg_notes,SUM(sisa) AS amount,
      b.regpid,b.pid,c.pid AS mrn,b.no_reg
      ,(CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END) AS name_real
      ,to_char(b.reg_date,'yyyy-mm-dd : HH24:MI:SS') as reg_date
      ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=b.ifirm_id) AS ifirm_name
      ,(CASE WHEN b.is_inpatient='t' THEN
      (SELECT x.class_name||' '||x.room_prefix FROM vhotel_allbed x WHERE x.hbid=b.current_bed_nr)
      ELSE
      (SELECT x.name_short FROM department x WHERE x.did=b.current_dept_nr)
      END) AS location, b.create_id
      FROM
      (
      SELECT
              aa.regpid,aa.bpid,SUM(aa.amount_gl) AS sisa
              FROM
              (
               SELECT COALESCE(d.regpid,e.regpid) AS regpid,(b.debet-b.credit) AS amount_gl,b.detailnote
               --,(d.amount+d.potongan) AS amount_bpr,
               ,COALESCE(d.bpid , e.bpid) AS bpid
               --, (e.total_amount+e.total_discount) AS amount_bp
               ,DATE(e.bill_date) AS bill_date
               FROM (SELECT gltid,gttid,a.regpid,a.reff_id FROM gl_trans a WHERE DATE(a.trans_date) <= '{$dt['end']}'  AND a.is_posted='t' ) a
               LEFT JOIN bill_patient_row d ON (a.reff_id=d.bprid AND a.gttid=3)
               LEFT JOIN bill_patient e ON (a.reff_id=e.bpid AND a.gttid=4),
               gl_transdetail b, (SELECT * FROM gl_coa c WHERE c.default_account='MY_AR_UNBILL') c
               WHERE a.gltid=b.gltid AND b.coaid=c.coaid
               --ORDER BY COALESCE(d.bpid , e.bpid)
              ) aa
              GROUP BY aa.regpid,aa.bpid
              HAVING SUM(aa.amount_gl)<>0
                  
      ) aaa,regpatient b, person c
      WHERE aaa.regpid=b.regpid AND b.pid=c.pid $adrm {$addsql} AND b.ifirm_id = '".$myifirm_id."'
      GROUP BY
      b.regpid,b.pid,mrn,b.no_reg,c.name_real,b.reg_date,b.no_reg,ifirm_name,location,b.nama_bebas, b.create_id
      order by date(b.reg_date) $orderx";
    
		//if($_SESSION['userdata']->pid==1) echo "<pre>".$sql."</pre>";
		
		if ($startdate!='')
		{
			if ($is_excel == 1)
			{
				//$rs = $base->dbQuery($sql_old);
				$rs = $base->dbQuery($sql);
			}
			else
			{
				$rs = $base->dbQuery($sql);
			}
		}
		else
		{
		  //die($startdate);
		  //dummy
			$rs = $base->dbQuery('select 1 where 1=2');
		}
		
		
			
		if($rs->EOF) 
			{

			}

		$vtotal = 0;
		$vno = 1;
		while(!$rs->EOF) 
		{
			$vtotal += $rs->fields['amount'];
		
			$rs->moveNext();
			$vno++;
		}
				
		return $vtotal;

	} /*}}}*/


	/* BUAT AMBIL NILAI NYA ALA*/
	
}
?>
