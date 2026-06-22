<?php
/** @author: Luki R (luki@terakorp.com)
  */
loadclass('dateparse');

class doctor_payment extends Keuangan
{
  var $modname = 'Pembayaran Dokter';
var $errormsg = "";
  function doctor_payment($base,$submenu='')/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("doctor_payment: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("doctor_payment: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
	
  function sub_doctor_payment_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->defineDynamicBlock('lst');
	
	$tpl->assign('SUBMODULENAME' , 'Pembayaran Dokter');
	
    $menus = array(
        $base->getLang('Dr.Umum') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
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
  
  /** list hutang RS terhadap dokter */
  function sub_list_unbilled_keu($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('any_var.html');    
	// Nampilin Filter
    	$t   = $this->get_adv_list_form_keu($base);
    	$tpl_frm = $t['tpl'];
      $tpl_frm->assign('STYLE',"display:none");
    	$tgl1 = $t['start'];
    	$tgl2 = $t['end'];    	    
    	$st = $t['st'];        	
    	$tpl->assign('ANY',$tpl_frm,'template');
    	$tpl->parseConcat();
    	//
	
	// Unbilled List
	if ($this->get_var('dolist') != ''){
		$this->sub_list_detail_unbilled_keu($base);
      		$tpl_lst = $this->tpl;
      		$tpl->assign('ANY',$tpl_lst,'template');
      		$tpl->parseConcat();
    	}
    	$this->tpl = $tpl;
  }/*}}}*/

  function sub_list_unbilled($base)/*{{{*/
  {
    
	$tpl = $base->_get_tpl('any_var.html');    
	// Nampilin Filter
    	$t   = $this->get_adv_list_form($base);
    	$tpl_frm = $t['tpl'];
      $tpl_frm->assign('STYLE',"display:none");
    	$tgl1 = $t['start'];
    	$tgl2 = $t['end'];    	    
    	$st = $t['st'];        	
    	$tpl->assign('ANY',$tpl_frm,'template');
    	$tpl->parseConcat();
    	//
	#if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
	// Unbilled List
	    if ($this->get_var('dolist') != ''){
		      $this->sub_list_detail_unbilled($base);
      		$tpl_lst = $this->tpl;
      		$tpl->assign('ANY',$tpl_lst,'template');
      		$tpl->parseConcat();
    	}
    	$this->tpl = $tpl;
  }/*}}}*/

  function sub_list_detail_unbilled_keu($base)/*{{{*/
  {  	
    	$doctor_id = @intval($this->get_var('doctor_id'));    	
    	$st = @intval($this->get_var('st'));    	
		
		//---------- TEMPORARY hack by dadan(just remove) ---------------//
		return $this->sub_list_unbilled_one_keu($base);
		//---------- TEMPORARY hack by dadan(just remove) ---------------//
		
    	if (($doctor_id == -1) || ($doctor_id =='')){	
    		//echo "All";	
      		return $this->sub_list_detail_unbilled_all_keu($base);
    	}
    	else{		
    		//echo "One";	
      		return $this->sub_list_unbilled_one_keu($base);
    }
  }/*}}}*/
  
  function sub_list_detail_unbilled($base)/*{{{*/
  {  	
	//if($this->S['userdata']->pid == 1) $base->db->debug=true;
    	$doctor_id = @intval($this->get_var('doctor_id'));    	
    	$st = @intval($this->get_var('st'));    	
		
		//---------- TEMPORARY hack by dadan(just remove) ---------------//
		return $this->sub_list_unbilled_one($base);
		//---------- TEMPORARY hack by dadan(just remove) ---------------//
		
    	if (($doctor_id == -1) || ($doctor_id =='')){	
    		//echo "All";	
      		return $this->sub_list_detail_unbilled_all($base);
    	}
    	else{		
    		//echo "One";	
      		return $this->sub_list_unbilled_one($base);
    }
  }/*}}}*/
  
  //TODO: komponen pembayaran ke dokter lainnya
  /** list (summary) of unbilled doctor payment for all doctor */
  function sub_list_detail_unbilled_all($base)/*{{{*/
  {
    	// $base->db->debug = true;
    	$dp  = new dateparse;
	$nrs = $this->_get_nurse($base);		
    	if($nrs['nurse']=='no'){
		$tpl = $base->_get_tpl('doctor_payment_list_all.html');
	}else{
		$tpl = $base->_get_tpl('nurse_payment_list_all.html');
	}    
	$tpl->defineDynamicBlock(array('row'));

    	$tgls = $this->_get_date_param($base);
    	$tpl->assign(array(
      		'TGL1' => $dp->isodate2string($tgls['start']),
      		'TGL2' => $dp->isodate2string($tgls['end'])
    	));

    	//collect person count per doctor in selected time range
    	$sql = "SELECT COUNT(i.jml_doc) AS jml,i.real_doctor_id
            FROM
            (
             SELECT DISTINCT (h.pid||':'||e.real_doctor_id) AS jml_doc,e.real_doctor_id
             FROM v_doctor_unbilled e,regpatient h
             WHERE 
              e.regpid=h.regpid AND
              date(e.input_date) >= '{$tgls['start']}' AND
              date(e.input_date) <= '{$tgls['end']}'
            ) AS i
            GROUP BY i.real_doctor_id
	    UNION ALL
	    SELECT COUNT(a.doctor_id_k) as jml, a.doctor_id_k as real_doctor_id
	    FROM patient_tindakan a, bill_patient_row b, list_dokter c
	    where a.ptid=b.bill_id and a.doctor_id_k=c.pid
	          and date(b.input_date) >= '{$tgls['start']}'
		  AND date(b.input_date) <= '{$tgls['end']}'
	    GROUP BY a.doctor_id_k
	    ";
		
    $c = array();
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $c[$rs->fields['real_doctor_id']] = $rs->fields['jml'];
      $rs->moveNext();
    }
    
    /*
    $sql = "SELECT SUM(i.subtot) as subtot,i.id_dokter, i.nama, 0 as bill_id FROM
           (
    	    SELECT  
              SUM(f.amount) as subtot,
              f.real_doctor_id as id_dokter,
              b.nama, 0 as bill_id
            FROM v_doctor_unbilled f,{$nrs['sql']} b
            WHERE
              f.real_doctor_id=b.pid AND
              date(f.input_date) >= '{$tgls['start']}' AND
              date(f.input_date) <= '{$tgls['end']}'
            GROUP BY id_dokter,b.nama,f.bill_id
	    ) as i
	    GROUP BY i.id_dokter,i.nama,i.bill_id
	    UNION ALL
	    SELECT -1 as subtot, a.doctor_id_k as id_dokter, c.nama,b.bill_id
	    FROM patient_tindakan a, bill_patient_row b, list_dokter c
	    where a.ptid=b.bill_id and a.doctor_id_k=c.pid
	          and date(b.input_date) >= '{$tgls['start']}'
		  AND date(b.input_date) <= '{$tgls['end']}'
		";
	*/
	$sql = "
	    SELECT SUM(i.subtot) as subtot,i.id_dokter, i.nama FROM
       		(SELECT SUM(f.amount) as subtot, f.real_doctor_id as id_dokter, b.nama, 0 as bill_id
        	 FROM list_dokter b, v_doctor_unbilled f
        	 WHERE f.real_doctor_id=b.pid AND date(f.input_date) >= '{$tgls['start']}'
              	       AND date(f.input_date) <= '{$tgls['end']}'
        	 GROUP BY id_dokter,b.nama
            ) as i
	    GROUP BY i.id_dokter,i.nama
	    UNION ALL
	    SELECT SUM(j.subtot) as subtot, j.id_dokter, j.nama FROM
       	    	(SELECT CASE WHEN (e.is_malam = 't') THEN
            	 		(
           				round(((d.doctor_share_k_m/100)*((100 - d.hospital_share_m)/100)*tdkprice),-2)
         			)
         			ELSE
         			(
           				round(((d.doctor_share_k/100)*((100 - d.hospital_share)/100)*tdkprice),-2)
         			)
         	 END as subtot, a.doctor_id_k as id_dokter, c.nama
         	 FROM patient_tindakan a, bill_patient_row b, list_dokter c
              		, poly_tdk_list d, regpatient e
         	 where a.ptid=b.bill_id and a.doctor_id_k=c.pid
               		and a.ptiid=d.ptiid and a.regpid=e.regpid
              	 	and date(b.input_date) >= '{$tgls['start']}'
               		AND date(b.input_date) <= '{$tgls['end']}'
       		) as j
		GROUP BY j.id_dokter, j.nama
	    ";
    $rs = $base->dbquery($sql);
    
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $i = 0;
    $tot = 0;
    while (!$rs->EOF)
    {
      /*
      if($rs->fields['subtot'] == -1)
      {
      	$sqd = "select a.ptid,a.ptiid,a.doctor_id_k,b.ptsid,b.tdkname
	       ,b.tdkprice,b.doctor_share,b.hospital_share,b.doctor_share_m,b.hospital_share_m
	              ,b.doctor_share_k,b.doctor_share_k_m,c.is_malam
		      from patient_tindakan a, poly_tdk_list b, regpatient c
		      where a.ptiid=b.ptiid and a.regpid=c.regpid and ptid=".$rs->fields['bill_id'];
	$rd = $base->dbquery($sqd);
	if($rd->fields['is_malam']=='t')
	{
	  $share_dok = 100 - $rd->fields['hospital_share_m'];
	  $share_dok = ($share_dok/100) * $rd->fields['tdkprice'];
	  $rs->fields['subtot'] = round(($rd->fields['doctor_share_k_m']/100) * $share_dok); 
	}
	else
	{
	  $share_dok = 100 - $rd->fields['hospital_share'];
	  $share_dok = ($share_dok/100) * $rd->fields['tdkprice'];
	  $rs->fields['subtot'] = round(($rd->fields['doctor_share_k']/100) * $share_dok,-2);
	}
      }
      */      
      $numcnt = @intval($c[$rs->fields['id_dokter']]);
      $i++;
      $tot += round(@floatval($rs->fields['subtot']),2);
      $tpl->assignDynamic('row', array(
        'VNO'     => $i,
        'DOCTOR_ID' => $rs->fields['id_dokter'],
        'VDOKTER' => $rs->fields['nama'],
        'VSUBTOT' => $this->format_money($base,$rs->fields['subtot']),
        'VJML'    => $numcnt
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign('VTOTAL',$this->format_money($base,$tot));
    
	$tpl->assign(array(
		'Nama_Dokter'	=> $base->getLang('Nama Dokter'),
		'Jumlah_Pasien'	=> $base->getLang('Jumlah Pasien'),
		'Total_Biaya_Dokter'	=> $base->getLang('Total Biaya Dokter'),
		'DATA_BIAYA_PEMERIKSAAN_DOKTER' => $base->getLang('DATA BIAYA PEMERIKSAAN DOKTER'),
		));
	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_unbilled_one_keu($base)/*{{{*/
  {
    #$base->db->debug = true;
  		set_time_limit(0);
  	
  	    $is_excel = $this->get_var('is_excel');
        $paystat = $this->get_var('paystat');
  		#$base->db->debug = true;
    	$nrs = $this->_get_nurse($base);
    	if($nrs['nurse']=='no'){
  		#$tpl = $base->_get_tpl('doctor_payment_list_one.html');
      $tpl = $base->_get_tpl('doctor_payment_umum.html');
	  	// $tpl = $base->_get_tpl('doctor_payment_umum_aa.html');
    	}else{
		  $tpl = $base->_get_tpl('nurse_payment_list_one.html');
    	}
	
	//echo $nrs['nurse'];
	$doctor_id = @intval($this->get_var('doctor_id'));	
	$st = @intval($this->get_var('st'));	
	
	/************************PRINT TO EXCEL************************/
	if ($this->get_var('is_excel') == 1 && $base->db->debug==false) 
	{
		$filename = ($doctor_id!='')?str_replace(" ","_",trim($this->_get_doctor_name($base,$doctor_id))):'ALL_DOCTORS';
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename='.$filename.'.xls');
		//$tpl = $base->_get_tpl('doctor_payment_umum_xls.html');
    $tpl->defineDynamicBlock(array('xls'));
    $tpl->Assign('xls','');
  	}
	/************************PRINT TO EXCEL************************/
	
	$tpl->defineDynamicBlock('row');
	
// ----------- TEMPORARY BY pass by dadan -------------//
/*    	if ($doctor_id == 0){    		
      		$this->Q['doctor_id'] = '';
      		$this->P['doctor_id'] = '';
      		return sub_list_detail_unbilled_all($base);
    	}
    	
    	$sql = "SELECT nama FROM {$nrs['sql']} WHERE pid='$doctor_id'";
    	$rs = $base->dbquery($sql);
    	if ($rs->EOF){    		
      		$this->Q['doctor_id'] = '';
      		$this->P['doctor_id'] = '';
      		return sub_list_detail_unbilled_all($base);
    	}
*/
    	$tgls = $this->_get_date_param($base);
    	$dp = new dateparse;
		
		$print_xls = '<input type="button" value="Print to Excel" class="buttons" onClick="popFullScreen(\'print_no_style.php?mod=keuangan_dpay_popup&cmd=list_unbilled_one&dolist=yes&d='.$tgls['d'].'&m='.$tgls['m'].'&y='.$tgls['y'].'&d2='.$tgls['d2'].'&m2='.$tgls['m2'].'&y2='.$tgls['y2'].'&doctor_id='.$doctor_id.'&st='.$st.'&is_excel=2\');">';
    	$tpl->assign(array(
		'APDATE'	=>	$base->getLang('AP Date'),
		'DUEDATE'	=>	$base->getLang('Due Date'),
		'dnow1'		=>	date('d-m-Y'),
		'dnow2'		=>	date('d-m-Y'),
      		'TGL1' => $dp->isodate2string($tgls['start']),
      		'TGL2' => $dp->isodate2string($tgls['end']),
      		'VDOKTER' => $rs->fields['nama'],
		      'D'      => $tgls['d'],
      		'M'      => $tgls['m'],
      		'Y'      => $tgls['y'],
      		'D2'     => $tgls['d2'],
      		'M2'     => $tgls['m2'],
      		'Y2'     => $tgls['y2'],
      		'DOC_ID' => $doctor_id,
			'PRINT_XLS'	=> ($_SESSION['userdata']->is_admin=='t')?$print_xls:'',
      		'SID'    => MYSID,
	  	'DATA_BIAYA_PEMERIKSAAN_DOKTER'=>$base->getLang('DATA BIAYA PEMERIKSAAN DOKTER'),
	  	'Nama_Dokter'=>$base->getLang('nama dokter'),
	  	'No. RM'=>$base->getLang('No. RM'),
			'Penjamin'=>$base->getLang('Penjamin'),
	  	'Nama_Pasien'=>$base->getLang('Nama Pasien'),
	  	'No.REG'=>$base->getLang('No.REG'),
	  	'No.Bill'=>$base->getLang('No.Bill'),
		'Bill_Date'=>$base->getLang('Bill Date'),
	  	'Total_Biaya_Dokter'=>$base->getLang('Share Dokter'),
	  	'Biaya_Dokter_Dan_Rs'=>$base->getLang('GROSS'),
	  	'Status_Pembayaran'=>$base->getLang('Status Pembayaran Pasien'),
	  	'Bill_Total'=>$base->getLang('Total Tagihan'),
	  	'Total_Payment'=>$base->getLang('Total Pembayaran'),
	  	'Fungsi'=>$base->getLang('Fungsi'),
	  	'Tanggal_Masuk'=>$base->getLang('Tanggal Masuk'),
	  	'Tanggal_Keluar'=>$base->getLang('Tanggal Keluar'),
	  	'Cetak_Detail'=>$base->getLang('Cetak detail'),
      'CANCEL_AP' => $base->getlang('Batalkan Akun Pembayaran'),
	  //'Pilih_pasien_terlebih_dahulu' => $base->getlang('Pilih pasien terlebih dahulu'),
    	));

    /* LUKI 2010-07-21: ga kepake
    	//total    
    	$sql = "SELECT	SUM(a.amount) AS subtot
	    	FROM v_doctor_unbilled_braw_2 a,regpatient c,person d
            	WHERE a.regpid=c.regpid AND c.pid=d.pid 
            	--AND date(a.discharge_date) >= '{$tgls['start']}' 
            	AND date(a.discharge_date) <= '{$tgls['end']}' ";
	    $sql .= ($doctor_id!='')? "	AND a.real_doctor_id = '{$doctor_id}'":"";
    	$alltot = $base->dbGetOne($sql);
    	
    	if($alltot == ''){
	    	$sql = "SELECT SUM(subtot) as subtot FROM(
			SELECT CASE WHEN (c.is_malam = 't') THEN(
	           		round(((e.doctor_share_k_m/100)*((100 - e.hospital_share_m)/100)*e.tdkprice),-2)
	         	)
	         	ELSE(
	           		round(((e.doctor_share_k/100)*((100 - e.hospital_share)/100)*e.tdkprice),-2)
	         	)
	         	END as subtot
			FROM v_doctor_unbilled_braw_2 a, patient_tindakan b
	     		LEFT JOIN regpatient c ON (b.regpid=c.regpid)
	     		LEFT JOIN person d ON (c.pid=d.pid)
	     		LEFT JOIN poly_tdk_list e ON (b.ptiid=e.ptiid)
			WHERE a.bill_id=b.ptid
	      		--AND date(a.discharge_date) >= '{$tgls['start']}'
	      		AND date(a.discharge_date) <= '{$tgls['end']}'";
	      	$sql .= ($doctor_id!='')? "	AND b.doctor_id_k = '{$doctor_id}'" : "";
			$sql .="ORDER BY a.regpid
			) as y
		";	
		$alltot = $base->dbGetOne($sql);
	}
  */
    
	
	// New SQL iwenk	and was edited by rio@labs.karet.org [Thu Sep 27 19:39:18 WIT 2007] : untuk mempersingkat dan 
  	// penambahan kondisi (...AND bpid IN (SELECT bpid FROM v_doctor_unbilled_braw v WHERE v.real_doctor_id ='{$doctor_id}') 
  if($st==0){
    	$addsql="";
    	$table="";
  }
  elseif($st==1){
    	$addsql="AND a.bpid NOT IN (SELECT DISTINCT f.bpid FROM ap_medical_service f WHERE f.bpid IS NOT NULL AND f.pid = $doctor_id)";
    	$table="";
  }
  else{
    	#$addsql="AND a.bpid=f.bpid AND f.pid=$doctor_id";
		$addsql="AND (SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid='$doctor_id' LIMIT 1) IS NOT NULL";
    	#$table=",ap_medical_service f";
		$table="";
  }
	
	$tpl->assign('ST',$st);
	//SQL for braw, by dadan : 2008-01-08
  // Semua doctor's fee ditampilkan untuk pasien yg sudah discharged, kecuali untuk dept. REHAB MEDIK (curr_dept_nr=23)
		$sql = "SELECT
							a.ifirm_id,
              a.regpid,
              a.bpid, h.bill_no,
			  DATE(h.bill_date) as bill_date,
              --SUM(a.numcount) AS numcount,
              SUM(a.potongan) AS potongan,
              SUM(a.cost_dr) AS cost_dr,
              --SUM(a.amount) AS subtot,
              SUM(cost_dr+cost_jp+cost_other+sales_rs) AS subtot,
              myconcats(d.name_real,d.name_marga) as nama,
              d.pid,
              date(c.reg_date) as msk,
              date(c.discharge_date) as krl,
              COALESCE(a.doctor_id,c.doctor_id) AS doctor_id_bpr
			  --,a.doctor_id AS doctor_id_bpr
			  ,get_doctor_name(c.doctor_id) as doc_name
			  ,c.ifirm_id
			  ,c.is_inpatient, z.amount, z.amount_paid
            FROM bill_patient_row a
            LEFT JOIN ap_medical_service z ON (z.bpid=a.bpid AND z.pid={$doctor_id}),
            regpatient c,person d, bill_patient h ".$table."
/*            
            		,(SELECT DISTINCT v.bpid,v.real_doctor_id FROM v_doctor_unbilled_braw_2 v, bill_patient x
										WHERE 	x.bpid=v.bpid
											    AND date(x.bill_date) <= '".$tgls['end']."'
												AND date(x.bill_date) >= '".$tgls['start']."'
												--(CASE WHEN v.current_dept_nr<>23 THEN date(v.discharge_date) <= '".$tgls['end']."' ELSE 1=1 END)  
										";
				$sql .= ($doctor_id!='')? " AND v.real_doctor_id ='".$doctor_id."' ":"";
				$sql .= "					)v
*/        
					WHERE
					  a.bpid IS NOT NULL
					  AND a.cost_dr <> 0
					  AND a.regpid=c.regpid
					  AND c.pid=d.pid 
					  ".$addsql."
					  --AND a.bphid=g.bphid
					  --AND c.doctor_id=e.pid
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
                                       (
                                        SELECT dd.tester_id
                                        FROM radiologi_order cc, radiologi_order_mst dd
                                        WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                       )
                                  ELSE
                                      (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
                                               OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))
											   ";
				$sql .= "--AND (CASE WHEN c.current_dept_nr<>23 THEN date(c.discharge_date) <= '".$tgls['end']."' ELSE 1=1 END)
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  -- AND a.bpid=v.bpid
					  AND a.bpid=h.bpid AND COALESCE(a.doctor_id,c.doctor_id)='".$doctor_id."'
						";
      $sql .= ($paystat == 'paid') ? " AND z.amount_paid >= z.amount " : "";
	  $sql .= "	GROUP BY a.ifirm_id,a.bpid,h.bill_date,a.regpid,nama,d.pid,msk,krl,c.doctor_id,doctor_id_bpr,c.ifirm_id,c.is_inpatient, z.amount, z.amount_paid, h.bill_no
            	ORDER BY a.regpid
    			";
		
		$tot_count=$base->dbGetOne("SELECT COUNT(a.*) FROM ({$sql}) as a");
		if($tot_count%2==1)
			$tot_count = $tot_count + 1;
			
		$tot_count = $tot_count / 2;

	$sql .= " LIMIT $tot_count OFFSET 0";	
	
    if($is_excel!=1)
    {
        /*$p = new TeraNavbar($base);
        $base->kcfg['maxnum'] = $tot_count;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++){
            $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);*/
	$tpl->assign('PREVNEXT','');
	$rs = $base->dbquery($sql);
    }
    else
        $rs = $base->dbquery($sql);
    
      if ($rs->EOF)
      {
        $tpl->assign('row','');
      }
      $no = 1;
    	$tot = 0;  
      $print_osf = false;
      $totdocrs = 0;
      //Untuk nyari total tagihan pasien
    	while (!$rs->EOF)
      {    		
        	//$subtot=$base->dbGetOne("SELECT SUM(real_amount) FROM bill_patient_row WHERE bpid={$rs->fields['bpid']}");
        	$subtot=$base->dbGetOne("SELECT SUM(total_amount+total_discount) FROM bill_patient WHERE bpid={$rs->fields['bpid']}");
    		
			$udah_lunas = "";
    		if($rs->fields['bpid']!=""){
				//original
    			//$sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$rs->fields['bpid'];
				//$payment = $base->dbGetOne($sql);
    			
				//nirwan okt 08 ubah hanya pembayaran diluar asuransi = 3 dan perusahaan = 4
    			$sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$rs->fields['bpid'] . " and a.pay_type<>3";
				$payment = $base->dbGetOne($sql);
				
				//nirwan okt 2008 ditambah dengan pembayaran dari AR
				$sql = "SELECT dp_reversed FROM gl_ar_ap_jo WHERE bpid=".$rs->fields['bpid'];
				$payment = $payment + $base->dbGetOne($sql);
				
				$sql2 = "SELECT bpid,amount,amount_paid FROM ap_medical_service WHERE bpid=".$rs->fields['bpid']." AND pid=". intval($doctor_id);
				$rs_ap = $base->dbQuery($sql2);
    		$ap_created = $rs_ap->fields['bpid'];
    		}
    		else{
    			$payment = "0";
    			$ap_created = "";
    		}    			
			
      		if($rs->fields['pid']=='0'){
        		$nama=$this->_get_patient_bebas_name($base,$rs->fields['regpid']);
        	}
      		else{
        		$nama=$rs->fields['nama'];
        	}
      		
			/*-------CEK DOKTER-------*/
/*			$sqldoc = "SELECT b.nama FROM ap_medical_service a,list_dokter b WHERE a.pid=b.pid AND bpid=".$rs->fields['bpid'];
			$thedoc = $base->dbGetOne($sqldoc);
			$nama .= "<br>[".$thedoc."]";
*/			/*-------CEK DOKTER-------*/
			
			
      		//echo $ap_created;
	      	if($ap_created!=""){
	      		$img = "<img src='images/ceklist.gif' alt='".$base->getLang('Sudah dibuat AP')."' />";	      		
	      		$dsb = "disabled";
						$udah_lunas = ($rs_ap->fields['amount_paid']>=$rs_ap->fields['amount'])?'Paid':'Not Paid';
						$udah_lunas .= "<br>";
	      	}
	      	else{
	      		$img = "<img src='images/icon/warn.gif' alt='".$base->getLang('Belum dibuat AP')."' />";
	      		$dsb = "";
	      	}
      		$ap_created="";
      		
          if($payment)// Cek dulu didalam database, kalau sama sekali belum ada pembayaran, return nya NULL, harus di handle.
          {
      		  //if($payment!=0 && $rs->fields['subtot']!=0)
      			 // $percent2 = ($payment/$rs->fields['subtot']);
      		  if($payment!=0 && $subtot!=0)
      			  $percent2 = ($payment/$subtot);
          }
          else
          {
            $percent2=0;
          }
        //echo "<br>payment :".$payment."persen: ".$percent2;
      		$percent=round((100*$percent2),2);
      		//$tot += @floatval($rs->fields['subtot']);
      		$tot += @floatval($subtot);
      		$tot2 += @floatval($payment);
          $tot_doc +=@floatval($rs->fields['cost_dr']);
          $totdocrs +=@floatval($rs->fields['subtot']);
		  $osfee = '';
		  if($rs->fields['amsid']=='' && $print_osf==false)
		  {
		  	$osfee = '	<tr valign="top"><td colspan="19">&nbsp;</td></tr>
						<tr valign="top">
						  <td colspan="19">OUTSTANDING FEE</td>
						</tr>';
			$print_osf = true;
		  }
      		$tpl->assignDynamic('row', array(
				'OUTSTANDINGFEE'	=> $osfee,
				'VNO'	 => $no,
        		'D'      => $tgls['d'],
        		'M'      => $tgls['m'],
		        'Y'      => $tgls['y'],
		        'D2'     => $tgls['d2'],
		        'M2'     => $tgls['m2'],
		        'Y2'     => $tgls['y2'],
		        'DOC_ID' => $rs->fields['doctor_id_bpr'],
		        'VSUB_DOC2' => $rs->fields['cost_dr'],
		        'SID'    => MYSID,
		        'REGPID' => $rs->fields['regpid'],
		        'BPID'   => $rs->fields['bpid'],
		        'PID'    => $rs->fields['pid'],
		        'VRM'    => $this->get_medical_record_id($rs->fields['pid']),
		        'VREG'   => $this->get_admit_id($rs->fields['regpid']),
		        'VBILL'  => $rs->fields['bill_no'],
						'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
				'VDOC_NAME'	=> $rs->fields['doc_name'],
		        'VNAME'  => $nama,
		        //'VSUB' 	 => $this->format_money($base,$rs->fields['subtot']),
		        'VSUB' 	 => $this->format_money($base,$subtot),
		        'VSUB_DOC'   => $this->format_money($base,$rs->fields['cost_dr']),
		        'VDRRS'   => $this->format_money($base,$rs->fields['subtot']),
            'VDRRS2'   => $rs->fields['subtot'],
		        'VPAYMENT'   => $this->format_money($base,$payment),
		        'DISABLE'   => $dsb,
		        'VPERCENT'   => $percent." %",
			      'VTGLM'	 => $dp->isodate2string($rs->fields['msk']),
			      'VTGLK'	 => $dp->isodate2string($rs->fields['klr']),
			      'VBG'	 => ($rs->fields['krl']=='')?'#FFFFCC':'#F5F5F5',
			      'IMG'	 => $udah_lunas.$img,
				  
				  'VRT'			=> ($rs->fields['is_inpatient']=='t')?'IP':'OP',
				  'VPT'			=> ($rs->fields['ifirm_id']!='')?'C':'P',
				  
				  'VGUARANTOR'	=> $rs->fields['guarantor'],
				  'VQTY'		=> $rs->fields['numcount'],
				  'VREG_DATE'	=> $rs->fields['msk'],
				  'VDISCHARGED_DATE'	=> $rs->fields['krl'],
				  'VBILL_NO'	=> $rs->fields['bill_no'],
				  'VBILL_DATE'	=> $rs->fields['bill_date'],
				  'VITEM_DATE'	=> $rs->fields['input_date'],
				  'VITEM_CODE'	=> $rs->fields['description'],
				  'VNO_VISIT'	=> $rs->fields['no_visit'],
				  'VSELL_PRICE'	=> $rs->fields['selling_amount'],
				  'VCOST_DR_ORIG'		=> $rs->fields['cost_dr_orig'],
				  'VDISC'		=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				  'VCOST_DR'	=> $rs->fields['cost_dr'],
				  'VTAX'		=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				  'VCOST_DR2'	=> ($rs->fields['cost_dr'] - $tax_rp),
				  'VNOTE'		=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
          //'DISABLE_TRANS' => ($rs_ap->fields['amount_paid'] >= $rs_ap->fields['amount']) ? 'disabled' : '',
		      ));
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
		$no++;
    	}
//die("HUHUY".$st);
	$tpl->Assign(array(
		'JUM_BPID'	=> $no,
		'VSUBTOTAL' => $this->format_money($base,$tot),
		'VSUBPAYMENT' => $this->format_money($base,$tot2),
		'VDOC_TOTAL' => $this->format_money($base,$tot_doc),
		'VDOCRS_TOTAL' => $this->format_money($base,$totdocrs),
	      	//'VTOTAL'    => $this->format_money($base,$alltot),
	      	'DOC_ID' => $doctor_id,
	      	'ST' => $st,
	      	'SID' => MYSID,
	      	'BELUM_DIBUAT_AP'=>$base->getLang('Belum dibuat akun pembayaran'),
		'SUDAH_DIBUAT_AP'=>$base->getLang('Sudah dibuat akun pembayaran'),
		'CREATE_AP'=>$base->getLang('Buat Akun Pembayaran'),
		'VCOUNTDATA'		=>	$no,
    	));    
    	$this->tpl = $tpl;
  }/*}}}*/

  function sub_get_combo_potongan_jaspel ($base) /*{{{*/
  {
    $amsid = $this->get_var('amsid');
    $bjgid = $this->get_var('bjgid');
    $persen = $this->get_var('persen');
    $persen_visit = $this->get_var('persen_visit');
    $persen_normal = $this->get_var('persen_normal');
    $idx = $this->get_var('idx');
    $cost_dr = $this->get_var('cost_dr');
    $inacbg = $this->get_var('inacbg');
    $real_fee_dokter = $this->get_var('real_fee_dokter');
    $sisa_fee_dokter = $this->get_var('sisa_fee_dokter');
    $bpid = $this->get_var('bpid');
    $no = $this->get_var('no');
    $visit = $this->get_var('visit');
    $hari_rawat = $this->get_var('hari_rawat');

    $addSQL = "";
    if ($bjgid)
        $addSQL = "AND bjgid = ".$bjgid;

    $sql = "SELECT (persen * 100)::DOUBLE PRECISION AS vval, (persen * 100)::DOUBLE PRECISION AS vid
            FROM bpjs_jaspel_persen
            WHERE 1 = 1 $addSQL
            ORDER BY vval";
    $rs = $base->dbQuery($sql);

    $dtJSON = "";
    if (!$rs->EOF) {
      if ($bjgid == 3) {
        $cek_persen = $base->dbGetone("SELECT (persen * 100)::DOUBLE PRECISION FROM bpjs_jaspel_persen WHERE bjgid = 3");
        $persen2 = $persen_visit ? $persen_visit : $cek_persen;
        $combo = '</font><br />Jumlah Visit / Jumlah Hari Perawatan * Realisasi dari E-Klaim/Inacbgs * 10,23%';
      } elseif ($bjgid == 4) {
        $cek_persen = $base->dbGetone("SELECT (persen * 100)::DOUBLE PRECISION FROM bpjs_jaspel_persen WHERE bjgid = 4");
        $persen2 = $persen_normal ? $persen_normal : $cek_persen;
        $combo = $persen2.'</font><br />Dari Jasa Dokter';
      } else {
        $readjp = $amsid ? 'disabled' : '';

        $combo = $rs->getMenu2('tipe_diskon', $persen, true, false, 0, 'class="tipe_disc" id="tipe_diskon_'.$idx.'" data-cost_dr="'.floatval($cost_dr).'" data-inacbg="'.$inacbg.'" data-real-fee="'.$real_fee_dokter.'" data-sisa="'.$sisa_fee_dokter.'" data-bpid="'.$bpid.'" data-no="'.$no.'" onchange="hitung_jaspel('.$idx.', '.$bjgid.');" '.$readjp.'').'<br />Dari INACBG';
      }
    } else
      $combo = "";

    $dtJSON[] = array('combo' => $combo);

    die(json_encode($dtJSON));
  } /*}}}*/

    function sub_list_unbilled_one ($base) /*{{{*/
  {

    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $base->dbQuery("set statement_timeout=0"); // no timeout
    $base->dbQuery("set work_mem to '1GB'"); // set work memory


    $is_excel = $this->get_var('is_excel');
    $paystat = $this->get_var('paystat');
    $is_verif = $this->get_var('is_verif',0);
    $nrs = $this->_get_nurse($base);

    if ($nrs['nurse'] == 'no') {
      if ($is_excel == 1)
        $tpl = $base->_get_tpl('doctor_payment_new_xls.html');
      else
        $tpl = $base->_get_tpl('doctor_payment_new.html');
    } else{
      $tpl = $base->_get_tpl('nurse_payment_list_one.html');
    }

    $doctor_id = @intval($this->get_var('doctor_id'));
    $vnm_dr = $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$doctor_id);
    $tpl->Assign('vnm_dr',$vnm_dr);
    $st = @intval($this->get_var('st'));
    $id_penjamin = $this->get_var('id_penjamin');
    $paypas = $this->get_var('paypas');
    $is_inpatient = $this->get_var('is_inpatient');

    /************************PRINT TO EXCEL************************/
    if ($is_excel == 1)
    {
      $filename = ($doctor_id != '') ? str_replace(" ", "_", trim($this->_get_doctor_name($base, $doctor_id))) : 'ALL_DOCTORS';

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$filename.'.xls');

      $tpl->defineDynamicBlock(array('xls'));
      $tpl->Assign('xls','');

      $this->no_format_money = true;
    }
    /************************PRINT TO EXCEL************************/

    $tpl->defineDynamicBlock('row');

    $sqltd = "SELECT jaspel_group, bjgid FROM bpjs_jaspel_group ORDER BY jaspel_urutan";
    $rstd = $base->dbQuery($sqltd);

    $tgls = $this->_get_date_param($base);
    $dp = New DateParse;

    // New SQL iwenk and was edited by rio@labs.karet.org [Thu Sep 27 19:39:18 WIT 2007] : untuk mempersingkat dan
    // penambahan kondisi (...AND bpid IN (SELECT bpid FROM v_doctor_unbilled_braw v WHERE v.real_doctor_id ='{$doctor_id}')
    if ($st == 0)
      $addsql = "";
    elseif ($st == 1)
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
      $addsql = "AND z.amsid IS NULL"; // CQ-3: z sudah LEFT JOIN ap_medical_service z ON z.bpid=a.bpid AND z.pid=$doctor_id
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
    else
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
      $addsql = "AND z.amsid IS NOT NULL"; // CQ-1: z sudah LEFT JOIN ap_medical_service z ON z.bpid=a.bpid AND z.pid=$doctor_id
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END

    if ($is_inpatient == 'f')
      $addsql .= " AND c.is_inpatient = 'f'";
    elseif ($is_inpatient == 't')
      $addsql .= " AND c.is_inpatient = 't'";

    // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
    $rs_cfg = $base->dbQuery("SELECT confname, data FROM configs_rs WHERE confname IN (
        'ifirm_bpjs','ifirm_jaspel_bpjs',
        'bpjs_jaspel_OPD','bpjs_jaspel_IPD_kelas_1','bpjs_jaspel_IPD_kelas_2',
        'bpjs_jaspel_IPD_kelas_3','bpjs_jaspel_IPD_kelas_VIP','bpjs_jaspel_rad',
        'bpjs_jaspel_op_cardio','bpjs_jaspel_op_noncardio','bpjs_jaspel_anastesi',
        'bpjs_jaspel_anak','bpjs_jaspel_topup_op_cardio','bpjs_jaspel_topup_op_noncardio',
        'bpjs_jaspel_topup_anastesi','bpjs_jaspel_topup_anak'
    )");
    $cfg_map = array();
    while (!$rs_cfg->EOF) {
        $cfg_map[$rs_cfg->fields['confname']] = $rs_cfg->fields['data'];
        $rs_cfg->MoveNext();
    }
    $ifirm_bpjs              = isset($cfg_map['ifirm_bpjs'])                    ? $cfg_map['ifirm_bpjs']                    : '';
    $ifirm_jaspel_bpjs       = isset($cfg_map['ifirm_jaspel_bpjs'])             ? $cfg_map['ifirm_jaspel_bpjs']             : '';
    $arr_ifirm_jaspel_bpjs   = explode(',', $ifirm_jaspel_bpjs);
    $bpjs_jaspel             = array();
    $bpjs_jaspel[0]          = isset($cfg_map['bpjs_jaspel_OPD'])               ? $cfg_map['bpjs_jaspel_OPD']               : 0;
    $bpjs_jaspel[1]          = isset($cfg_map['bpjs_jaspel_IPD_kelas_1'])       ? $cfg_map['bpjs_jaspel_IPD_kelas_1']       : 0;
    $bpjs_jaspel[2]          = isset($cfg_map['bpjs_jaspel_IPD_kelas_2'])       ? $cfg_map['bpjs_jaspel_IPD_kelas_2']       : 0;
    $bpjs_jaspel[3]          = isset($cfg_map['bpjs_jaspel_IPD_kelas_3'])       ? $cfg_map['bpjs_jaspel_IPD_kelas_3']       : 0;
    $bpjs_jaspel['vip']      = isset($cfg_map['bpjs_jaspel_IPD_kelas_VIP'])     ? $cfg_map['bpjs_jaspel_IPD_kelas_VIP']     : 0;
    $bpjs_jaspel['rad']      = isset($cfg_map['bpjs_jaspel_rad'])               ? $cfg_map['bpjs_jaspel_rad']               : 0;
    $bpjs_jaspel['op_cardio']          = isset($cfg_map['bpjs_jaspel_op_cardio'])          ? $cfg_map['bpjs_jaspel_op_cardio']          : 0;
    $bpjs_jaspel['op_noncardio']       = isset($cfg_map['bpjs_jaspel_op_noncardio'])       ? $cfg_map['bpjs_jaspel_op_noncardio']       : 0;
    $bpjs_jaspel['anastesi']           = isset($cfg_map['bpjs_jaspel_anastesi'])           ? $cfg_map['bpjs_jaspel_anastesi']           : 0;
    $bpjs_jaspel['anak']               = isset($cfg_map['bpjs_jaspel_anak'])               ? $cfg_map['bpjs_jaspel_anak']               : 0;
    $bpjs_jaspel['topup_op_cardio']    = isset($cfg_map['bpjs_jaspel_topup_op_cardio'])    ? $cfg_map['bpjs_jaspel_topup_op_cardio']    : 0;
    $bpjs_jaspel['topup_op_noncardio'] = isset($cfg_map['bpjs_jaspel_topup_op_noncardio']) ? $cfg_map['bpjs_jaspel_topup_op_noncardio'] : 0;
    $bpjs_jaspel['topup_anastesi']     = isset($cfg_map['bpjs_jaspel_topup_anastesi'])     ? $cfg_map['bpjs_jaspel_topup_anastesi']     : 0;
    $bpjs_jaspel['topup_anak']         = isset($cfg_map['bpjs_jaspel_topup_anak'])         ? $cfg_map['bpjs_jaspel_topup_anak']         : 0;
    // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END

    if ($id_penjamin == 1)
      $addsql .= " AND COALESCE(c.ifirm_id, 0) = 0";
    elseif ($id_penjamin == 2)
      $addsql .= " AND c.ifirm_id  IN ($ifirm_bpjs)";
    elseif ($id_penjamin == 3)
      $addsql .= " AND COALESCE(c.ifirm_id, 0) <> 0 AND c.ifirm_id NOT IN ($ifirm_bpjs)";

    if($is_verif==1){
    	$addsql .= " AND h.is_verif is not true";
    }elseif($is_verif==2){
    	$addsql .= " AND h.is_verif is true";
    }else{
    	$addsql .= "";
    }

  if ($paystat == 'paid')
    $addsql .= " AND ROUND(z.amount_paid) != 0 AND ROUND(z.amount_paid) >= ROUND(z.amount)";
elseif ($paystat == 'not_paid')
    $addsql .= " AND (ROUND(z.amount_paid) = 0 OR ROUND(z.amount_paid) < ROUND(z.amount))";

$noreg = trim($this->get_var('noreg'));
if (!empty($noreg)) {
    $addsql .= " AND c.no_reg = '$noreg'";
}

$start = $tgls['start'];
$end = $tgls['end'];

# start Pembatasan filter Periode maksimal 6 bulan (perhitungan 1 bulan disama ratakan 31 hari) - isal (29 juli 2020)
$dateDiff = strtotime($start) - strtotime($end);
$tot_hari = floor($dateDiff / (60 * 60 * 24));
$tot_hari = str_replace('-', '', $tot_hari);
if ($tot_hari > 186) {
    // die("<script language='javascript'>alert('Filter Periode Maksimal 6 bulan !');history.back(-1)</script>");

}
# end Pembatasan filter Periode maksimal 6 bulan (perhitungan 1 bulan disama ratakan 31 hari) - isal (29 juli 2020)

$handling_date = $this->handling_date($start, $end);
if (!$handling_date) {
    die("<script language='javascript'>
            alert('Tanggal Tidak Sesuai');
            window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&" . MYSID . "');
          </script>");
}

// SQL for braw, by dadan : 2008-01-08
// Semua doctor's fee ditampilkan untuk pasien yg sudah discharged, kecuali untuk dept. REHAB MEDIK (curr_dept_nr=23)

// Ganti variabel $newselect → $cte_mybill
$cte_mybill  = '';
$newjoin     = '';
$newgroup_by = '';
$newhaving   = '';
$addnewwhere = '';

if ($paypas == 'lunas') {
    $newgroup_by = 'mybill.bill, mybill.is_final, mybill.is_closed,';

    $cte_mybill = "cte_mybill AS (
        SELECT x.bpid,
               x.is_final,
               x.is_closed,
               COALESCE(xa.total_amount + xa.total_discount, 0) AS tot_bill,
               SUM(x.bill)              AS bill,
               SUM(x.ar)               AS ar,
               SUM(x.total_ar - x.ar)  AS sisa_ar
        FROM (
            -- Pembayaran non-asuransi & non-paket
            SELECT a.bpid,
                   a.is_final,
                   a.is_closed,
                   COALESCE(bp.bill, 0)  AS bill,
                   COALESCE(ap.ar, 0)   AS ar,
                   COALESCE(ap.total_ar, 0) AS total_ar
            FROM bill_patient a
            LEFT JOIN (
                SELECT bpid,
                       SUM(
                           CASE
                               WHEN COALESCE(pembulatan_akhir,0) > 0
                                   THEN amount - COALESCE(pembulatan_akhir,0)
                               WHEN COALESCE(pembulatan_akhir,0) < 0
                                   THEN amount + (COALESCE(pembulatan_akhir,0) * -1)
                               ELSE amount
                           END
                       ) AS bill
                FROM bill_patient_payment
                WHERE pay_type NOT IN (3, 10) and DATE(pay_date) >= date('".$start."') /*Optimalisasi 23052026*/
                GROUP BY bpid
            ) bp ON a.bpid = bp.bpid
            LEFT JOIN (
                SELECT t.bpid,
                       SUM(invoiced_value)          AS total_ar,
                       SUM(t.max_dp + t.max_diskon) AS ar
                FROM (
                    -- BG-224410-TC91735-filter_lunas_pada_hutang_dokter[AI] START
                    SELECT xa.gajid,
                           xa.bpid,
                           xb.coid,
                           MAX(xa.dp_reversed)    AS max_dp,
                           MAX(xa.invoice_value)  AS invoiced_value,
                           MAX(xa.diskon_amount)  AS max_diskon
                    FROM gl_ar_ap_jo xa
		    JOIN gl_ap_ar xb ON xa.gaaid = xb.gaaid
		    LEFT JOIN gl_transdetail xc ON xa.gajid = xc.reff_id
		    LEFT JOIN gl_trans xd
		        ON xd.gltid = xc.gltid
		       AND xd.is_posted IS TRUE
		       AND xd.gttid = 21
		    where DATE(xa.create_time) >= date('".$start."') /*Optimalisasi 23052026*/
                    GROUP BY xa.gajid, xa.bpid, xb.coid
                    -- BG-224410-TC91735-filter_lunas_pada_hutang_dokter[AI] END
                ) t
                GROUP BY t.bpid
            ) ap ON a.bpid = ap.bpid

            UNION ALL

            -- Pembayaran paket (pay_type = 10)
            SELECT a.bpid,
                   a.is_final,
                   a.is_closed,
                   0                          AS bill,
                   SUM(b.settled_amount)      AS ar,
                   MAX(total_amount)          AS total_ar
            FROM bill_patient a
            JOIN bill_patient_payment b
	      ON a.bpid = b.bpid AND b.pay_type = 10
	    where DATE(a.bill_date) >= date('".$start."') /*Optimalisasi 23052026*/
            GROUP BY a.bpid, a.is_final, a.is_closed
        ) x
	JOIN bill_patient xa ON x.bpid = xa.bpid
	where DATE(xa.bill_date) >= date('".$start."') /*Optimalisasi 23052026*/
        GROUP BY x.bpid, xa.total_amount, xa.total_discount, x.is_final, x.is_closed
    ),";

    $newjoin    = "JOIN cte_mybill mybill ON a.bpid = mybill.bpid";
    $newhaving  = "HAVING (CASE
                       WHEN MAX(pq.paket_count) > 1 AND mybill.bill = 0                                                       THEN 100
                       WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NULL
                            AND MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0                                               THEN 100
                       WHEN MAX(mybill.bill + mybill.ar) != 0 AND MAX(mybill.tot_bill) != 0
                           THEN 100 * (MAX(mybill.bill + mybill.ar) / MAX(mybill.tot_bill))
                       ELSE 0
                   END) >= 100";

} elseif ($paypas == 'belum_lunas') {
    $newgroup_by = 'mybill.bill, mybill.is_final, mybill.is_closed,';

    $cte_mybill = "cte_mybill AS (
        SELECT x.bpid,
               x.is_final,
               x.is_closed,
               COALESCE(xa.total_amount + xa.total_discount, 0) AS tot_bill,
               SUM(x.bill)              AS bill,
               SUM(x.ar)               AS ar,
               SUM(x.total_ar - x.ar)  AS sisa_ar
        FROM (
            SELECT a.bpid,
                   a.is_final,
                   a.is_closed,
                   COALESCE(bp.bill, 0)      AS bill,
                   COALESCE(ap.ar, 0)        AS ar,
                   COALESCE(ap.total_ar, 0)  AS total_ar
            FROM bill_patient a
            LEFT JOIN (
                SELECT bpid,
                       SUM(
                           CASE
                               WHEN COALESCE(pembulatan_akhir,0) > 0
                                   THEN amount - COALESCE(pembulatan_akhir,0)
                               WHEN COALESCE(pembulatan_akhir,0) < 0
                                   THEN amount + (COALESCE(pembulatan_akhir,0) * -1)
                               ELSE amount
                           END
                       ) AS bill
                FROM bill_patient_payment
                WHERE pay_type NOT IN (3, 10)
		and DATE(pay_date) >= date('".$start."') /*Optimalisasi 23052026*/
		GROUP BY bpid
            ) bp ON a.bpid = bp.bpid
            LEFT JOIN (
                SELECT t.bpid,
                       SUM(t.max_dp + t.max_diskon) AS ar,
                       SUM(invoiced_value)           AS total_ar
                FROM (
                    SELECT xa.gajid,
                           xa.bpid,
                           xb.coid,
                           MAX(xa.dp_reversed)    AS max_dp,
                           MAX(xa.invoice_value)  AS invoiced_value,
                           MAX(xa.diskon_amount)  AS max_diskon
                    FROM gl_ar_ap_jo xa
                    JOIN gl_ap_ar xb ON xa.gaaid = xb.gaaid
                    LEFT JOIN gl_transdetail xc ON xa.gajid = xc.reff_id
                    LEFT JOIN gl_trans xd
                        ON xd.gltid = xc.gltid
                       AND xd.is_posted IS TRUE
		       AND xd.gttid = 21
		    where DATE(xa.create_time) >= date('".$start."') /*Optimalisasi 23052026*/
                    GROUP BY xa.gajid, xa.bpid, xb.coid
                ) t
                GROUP BY t.bpid
            ) ap ON a.bpid = ap.bpid

            UNION ALL

            SELECT a.bpid,
                   a.is_final,
                   a.is_closed,
                   0                      AS bill,
                   SUM(b.settled_amount)  AS ar,
                   MAX(total_amount)      AS total_ar
            FROM bill_patient a
            JOIN bill_patient_payment b
	      ON a.bpid = b.bpid AND b.pay_type = 10
	    where DATE(a.bill_date) >= date('".$start."') /*Optimalisasi 23052026*/
            GROUP BY a.bpid, a.is_final, a.is_closed
        ) x
	JOIN bill_patient xa ON x.bpid = xa.bpid
	where DATE(xa.bill_date) >= date('".$start."') /*Optimalisasi 23052026*/
        GROUP BY x.bpid, xa.total_amount, xa.total_discount, x.is_final, x.is_closed
    ),";

    $newjoin    = "JOIN cte_mybill mybill ON a.bpid = mybill.bpid";
    $newhaving  = "HAVING (CASE
                       WHEN MAX(pq.paket_count) > 1 AND mybill.bill = 0                                                       THEN 100
                       WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NULL
                            AND MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0                                               THEN 100
                       WHEN MIN(mybill.bill + mybill.ar) != 0 AND MIN(mybill.tot_bill) != 0
                           THEN 100 * (MIN(mybill.bill + mybill.ar) / MIN(mybill.tot_bill))
                       ELSE 0
                   END) < 100";
}

// ─── Bangun SQL utama dengan CTE ───────────────────────────────────────────
$sql = "
WITH
{$cte_mybill}                           -- ← kosong jika bukan lunas/belum_lunas
cte_apr AS (
    SELECT a.bpid,
           SUM(b.credit - b.debet)  AS paid,
           MAX(c.trans_date::date)  AS trans_date,
           BOOL_OR(c.is_posted)     AS is_posted,
           MAX(al.alstatus)         AS alstatus
    FROM gl_ar_ap_jo a
    JOIN gl_transdetail b ON a.gajid = b.reff_id
    JOIN gl_trans c ON b.gltid = c.gltid
    LEFT JOIN (
        SELECT ref_id,
               MAX(create_time) AS last_time
        FROM approval_log where DATE(create_time) >= date('".$start."') /*Optimalisasi 23052026*/
        GROUP BY ref_id
    ) almax ON almax.ref_id = c.gltid
    LEFT JOIN approval_log al
        ON al.ref_id    = almax.ref_id
       AND al.create_time = almax.last_time
    WHERE c.gttid = 21 and DATE(a.create_time) >= date('".$start."') /*Optimalisasi 23052026*/
    GROUP BY a.bpid
),
cte_paket AS (
    SELECT xx.regpid,
           COUNT(q.regpid) AS paket_count
    FROM paket_pasien qa
    JOIN regpatient xx ON xx.regpid = qa.regpid
    LEFT JOIN paket_pasien q ON q.ppkid = qa.ppkid
    WHERE DATE(qa.create_time) >= date('".$start."') /*Optimalisasi 23052026*/	
    GROUP BY xx.regpid
)

-- ─── Query utama (tidak berubah, hanya referensi temp_ → cte_) ───────────
SELECT a.*,
    (CASE WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs)
          THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0)
          ELSE 0
     END) AS inacbg,
    string_agg(DISTINCT o.ifirm_name, '<br>') AS penjamin_tambahan
FROM (
    SELECT c.current_dept_nr, a.regpid, a.bpid, h.bill_no,
           DATE(h.bill_date) AS bill_date,
           SUM(a.potongan)   AS potongan,
           SUM(a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) AS cost_dr,
           SUM(CASE WHEN a.is_gross_net = 't' OR a.bphid IN (5) THEN
                        (COALESCE(cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN
                        (COALESCE(cost_dr,0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    ELSE
                        (CASE WHEN a.is_paket IS TRUE AND a.coaid_paket_sales IS NOT NULL THEN
                             COALESCE(cost_dr,0) + COALESCE(cost_jp,0) + COALESCE(cost_other,0)
                             + COALESCE(sales_paket,0) - COALESCE(sales_bahp,0)
                             - COALESCE(cost_jp,0)    - COALESCE(cost_other,0)
                         ELSE
                             COALESCE(cost_dr,0) + COALESCE(cost_jp,0) + COALESCE(cost_other,0)
                             + COALESCE(sales_rs,0)   - COALESCE(sales_bahp,0)
                             - COALESCE(cost_jp,0)    - COALESCE(cost_other,0)
                         END)
               END) AS subtot,
           myconcats(d.name_real, d.name_marga) AS nama,
           d.pid,
           DATE(c.reg_date)       AS msk,
           DATE(c.discharge_date) AS krl,
           COALESCE(a.doctor_id, c.doctor_id) AS doctor_id_bpr,
           get_doctor_name(c.doctor_id)        AS doc_name,
           c.ifirm_id,
           m.ifirm_name,
           c.is_inpatient,
           z.amount,
           z.amount_paid,
           (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE FALSE END) AS is_bpjs,
           z.amsid,
           (CASE WHEN c.is_inpatient = 't'
                 THEN DATE_PART('DAY', DATE(c.discharge_date)::TIMESTAMP
                                     - DATE(c.reg_date)::TIMESTAMP)::INTEGER
                 ELSE 0
            END) AS hari_rawat,
           (CASE WHEN c.is_inpatient = 't' THEN l.class_name ELSE '-'    END) AS nama_kelas_perawatan,
           (CASE WHEN c.is_inpatient = 't' AND l.urutan < 6 THEN TRUE ELSE FALSE END) AS top_up,
           get_class_tanggungan(a.regpid) AS nama_kelas_tanggungan,
           MAX(CASE WHEN a.bphid = 10 AND COALESCE(k.cardiologist,FALSE) = TRUE THEN 1 ELSE 0 END) AS cardiologist,
           MAX(CASE WHEN ((a.doctor_id = {$doctor_id} AND a.bphid IN (3,6,8))
                          OR COALESCE(c.doctor_id,0) = {$doctor_id}) THEN 1 ELSE 0 END)            AS visite,
           MAX(CASE WHEN a.doctor_id = {$doctor_id}
                     AND ((a.bphid = 10 AND a.title = 'kepala')
                          OR (a.bphid = 14 AND i.ob_detail_type = 2)) THEN 1 ELSE 0 END)           AS operator,
           MAX(CASE WHEN a.doctor_id = {$doctor_id}
                     AND ((a.bphid = 11 AND a.title = 'anasthesy')
                          OR (a.bphid = 14 AND i.ob_detail_type = 4)) THEN 1 ELSE 0 END)           AS anastesi,
           MAX(CASE WHEN a.doctor_id = {$doctor_id}
                     AND ((a.bphid = 10 AND a.title = 'resusitator')
                          OR (a.bphid = 14 AND i.ob_detail_type = 3)) THEN 1 ELSE 0 END)           AS anak,
           SUM(CASE WHEN a.bphid = 5 THEN a.cost_dr ELSE 0 END)          AS cost_dr_rad,
           -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
           (CASE WHEN z.amsid IS NOT NULL THEN 'yes' ELSE 'no' END)       AS is_diakui, -- CQ-2: z sudah LEFT JOIN
           -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
           z.apdate,
           z.apdate_due,
           h.is_verif,
           SUM(CASE WHEN a.catatan_ar IS NOT NULL AND a.catatan_ar <> '' THEN 1 ELSE 0 END) AS ada_catatan,
           h.is_final,
           h.is_closed,
           MAX(apr.is_posted::int) AS is_posted,
           MAX(apr.alstatus)       AS alstatus,
           -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
           (h.total_amount + COALESCE(h.total_discount, 0)) AS subtot_bill, -- LQ-1: ganti query loop
           c.no_reg                                                           -- VREG: ganti get_admit_id()
           -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END

    FROM bill_patient_row a
         {$newjoin}                                        -- JOIN cte_mybill (jika lunas/belum_lunas)
         LEFT JOIN ap_medical_service z ON z.bpid = a.bpid AND z.pid = $doctor_id
         LEFT JOIN ob_order_detail i    ON a.bphid = 14 AND a.bill_id = i.obodid
         LEFT JOIN or_tindakan j        ON a.bphid = 10 AND a.base_id = j.otdkid
         LEFT JOIN or_jenis k           ON j.orjid  = k.orjid
         JOIN  regpatient c             ON a.regpid = c.regpid
         JOIN  person d                 ON c.pid    = d.pid
         JOIN  bill_patient h           ON a.bpid   = h.bpid
         LEFT JOIN vhotel_allbed l      ON c.current_bed_nr = l.hbid
         LEFT JOIN insurance_firm m     ON c.ifirm_id = m.ifirm_id
         LEFT JOIN (
             SELECT ri.regpid, MIN(ri.ifirm_id) AS ifirm_id
             FROM regpatient_insurance ri join bill_patient bp on (ri.regpid = bp.regpid)
             where DATE(bp.bill_date) BETWEEN '$start' AND '$end'
             GROUP BY ri.regpid
         ) ri ON ri.regpid = c.regpid AND ri.ifirm_id <> c.ifirm_id
         LEFT JOIN cte_apr   apr ON a.bpid   = apr.bpid      -- ← ganti temp_apr
         LEFT JOIN cte_paket pq  ON a.regpid = pq.regpid     -- ← ganti temp_paket

    WHERE a.bpid IS NOT NULL
      AND a.doctor_id IS NOT NULL
      AND (a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
      AND DATE(h.bill_date) BETWEEN '$start' AND '$end'
      AND COALESCE(a.doctor_id, c.doctor_id) = $doctor_id
      {$addsql}

    GROUP BY
        a.regpid, h.is_final, h.is_closed, a.bpid, h.bill_no, h.bill_date,
        myconcats(d.name_real, d.name_marga), d.pid, msk, krl,
        doctor_id_bpr, doc_name, c.ifirm_id, m.ifirm_name, c.is_inpatient,
        z.amount, z.amount_paid,
        (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE FALSE END),
        z.amsid, c.current_dept_nr,
        {$newgroup_by}
        hari_rawat,
        (CASE WHEN c.is_inpatient = 't' THEN l.class_name ELSE '-' END),
        (CASE WHEN c.is_inpatient = 't' AND l.urutan < 6 THEN TRUE ELSE FALSE END),
        h.is_verif,
        -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
        h.total_amount, h.total_discount, c.no_reg -- LQ-1 + VREG
        -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
    {$newhaving}
    ORDER BY h.bill_date
) AS a
LEFT JOIN regpatient_insurance n ON a.regpid = n.regpid AND a.ifirm_id <> n.ifirm_id
LEFT JOIN insurance_firm o       ON n.ifirm_id = o.ifirm_id
GROUP BY
    a.current_dept_nr, a.regpid, a.bpid, a.bill_no, a.bill_date,
    a.potongan, a.cost_dr, a.subtot, a.nama, a.pid,
    a.msk, a.is_final, a.is_closed, a.krl, a.doctor_id_bpr, a.doc_name,
    a.ifirm_id, a.ifirm_name, a.is_inpatient, a.amount, a.amount_paid,
    a.is_bpjs, a.amsid, a.hari_rawat, a.nama_kelas_perawatan, a.top_up,
    a.nama_kelas_tanggungan, a.cardiologist, a.visite, a.operator,
    a.anastesi, a.anak, a.cost_dr_rad, a.is_diakui, a.apdate, a.apdate_due,
    a.is_verif, a.ada_catatan, a.is_posted, a.alstatus,
    -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
    a.subtot_bill, a.no_reg -- LQ-1 + VREG
    -- LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
";

    /********************************************************************************************/

            //echo "\n<pre>\n$sql\n</pre>\n";

    if ($is_excel != 1)
    {
      $p = new TeraNavbar($base);
      $base->kcfg['maxnum'] = 1000;
      $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");

      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";

      $tpl->assign('PREVNEXT', $l);
    } else
    {
      $rs = $base->dbQuery($sql);
      $tpl->assign('PREVNEXT','');
    }

    if ($rs->EOF)
      $tpl->assign('row', '');

    $no = 1;
    $tot = 0;
    $print_osf = false;
    $totdocrs = 0;
    $idx = 0;

    // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
    // Pre-fetch: kumpulkan semua bpid dan regpid dari hasil query
    $all_bpids   = array();
    $all_regpids = array();
    while (!$rs->EOF) {
        if ($rs->fields['bpid'] != '')
            $all_bpids[] = intval($rs->fields['bpid']);
        if ($rs->fields['regpid'] != '')
            $all_regpids[] = intval($rs->fields['regpid']);
        $rs->MoveNext();
    }
    $all_bpids   = array_unique($all_bpids);
    $all_regpids = array_unique($all_regpids);

    $payment_bpp_map  = array();
    $payment_ar_map   = array();
    $payment_date_map = array();
    $ifirm_cob_set    = array();

    if (!empty($all_bpids)) {
        $bpid_in = implode(',', $all_bpids);

        // LQ-2: payment dari bill_patient_payment (bulk)
        $rs_pbpp = $base->dbQuery(
            "SELECT a.bpid," .
            " SUM(CASE WHEN COALESCE(a.pembulatan_akhir,0) > 0" .
            " THEN a.amount - COALESCE(a.pembulatan_akhir,0)" .
            " WHEN COALESCE(a.pembulatan_akhir,0) < 0" .
            " THEN a.amount + (COALESCE(a.pembulatan_akhir,0) * -1)" .
            " ELSE a.amount END) AS payment" .
            " FROM bill_patient_payment a" .
            " WHERE a.pay_type NOT IN(3, 10)" .
            " AND a.bpid IN ($bpid_in)" .
            " GROUP BY a.bpid"
        );
        while (!$rs_pbpp->EOF) {
            $payment_bpp_map[intval($rs_pbpp->fields['bpid'])] = $rs_pbpp->fields['payment'];
            $rs_pbpp->MoveNext();
        }

        // LQ-3: payment dari AR GL + piutang dokter (bulk)
        $rs_par = $base->dbQuery(
            "SELECT bpid, SUM(COALESCE(paid,0)) AS paid, MAX(trans_date) AS trans_date FROM (" .
            " SELECT a.bpid, SUM(b.credit - b.debet) AS paid, MAX(c.trans_date::date) AS trans_date" .
            " FROM gl_ar_ap_jo a" .
            " JOIN gl_transdetail b ON a.gajid = b.reff_id AND b.gttid_sub_type IS NULL" .
            " JOIN gl_trans c ON b.gltid = c.gltid AND c.gttid = 21" .
            " WHERE a.bpid IN ($bpid_in) GROUP BY a.bpid" .
            " UNION ALL" .
            " SELECT c.bpid, SUM(a.credit - a.debet) AS paid, MAX(b.trans_date::date) AS trans_date" .
            " FROM gl_transdetail a" .
            " JOIN gl_trans b ON a.gltid = b.gltid AND b.gttid = 61" .
            " JOIN bill_patient_payment c ON a.reff_id = c.bpayid" .
            " WHERE b.gttid = 61 AND a.reff_id IS NOT NULL AND c.pay_type = 10" .
            " AND c.bpid IN ($bpid_in) GROUP BY c.bpid" .
            " UNION ALL" .
            " SELECT c.bpid, a.settled_amount AS paid, DATE(a.date_settled) AS trans_date" .
            " FROM laporan_piutang_dokter a" .
            " JOIN bill_patient_payment b ON a.bpayid = b.bpayid" .
            " JOIN bill_patient c ON b.bpid = c.bpid" .
            " WHERE c.bpid IN ($bpid_in) AND a.is_cancel IS NOT TRUE" .
            ") x GROUP BY bpid"
        );
        while (!$rs_par->EOF) {
            $payment_ar_map[intval($rs_par->fields['bpid'])]   = $rs_par->fields['paid'];
            $payment_date_map[intval($rs_par->fields['bpid'])] = $rs_par->fields['trans_date'];
            $rs_par->MoveNext();
        }
    }

    if (!empty($all_regpids)) {
        $regpid_in = implode(',', $all_regpids);
        // LQ-5: regpatient_insurance COB (bulk)
        $rs_cob = $base->dbQuery("SELECT DISTINCT regpid FROM regpatient_insurance WHERE regpid IN ($regpid_in)");
        while (!$rs_cob->EOF) {
            $ifirm_cob_set[intval($rs_cob->fields['regpid'])] = true;
            $rs_cob->MoveNext();
        }
    }

    $rs->MoveFirst(); // reset cursor ke baris pertama
    // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END

    while (!$rs->EOF)
    {
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
      $bpid   = intval($rs->fields['bpid']);
      $regpid = intval($rs->fields['regpid']);

      // LQ-1: subtot dari main query (h.total_amount + h.total_discount)
      $subtot     = $rs->fields['subtot_bill'];
      $udah_lunas = "";

      if ($rs->fields['bpid'] != "") {
        // LQ-2: payment dari bill_patient_payment (pre-fetched)
        $payment_bpp = isset($payment_bpp_map[$bpid]) ? $payment_bpp_map[$bpid] : 0;
        // LQ-3: payment dari AR GL + piutang dokter (pre-fetched)
        $payment_ar  = isset($payment_ar_map[$bpid])  ? $payment_ar_map[$bpid]  : 0;
        $payment_date = (isset($payment_date_map[$bpid]) && $payment_date_map[$bpid] != '')
                        ? $dp->iddate2isodate($payment_date_map[$bpid]) : '';
        $payment = $payment_bpp + $payment_ar;

        // LQ-4: ap_medical_service sudah di-JOIN di query utama (z alias)
        $ap_created = $rs->fields['amsid'];
      } else {
        $payment      = "0";
        $payment_date = "";
        $ap_created   = "";
      }
      // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END

      if ($rs->fields['pid'] == '0')
        $nama = $this->_get_patient_bebas_name($base, $rs->fields['regpid']);
      else
        $nama = $rs->fields['nama'];

      if ($ap_created != "") {
        $img = "<img src='images/ceklist.gif' alt='".$base->getLang('Sudah dibuat AP')."' />";
        $dsb = "disabled";
        // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
        $udah_lunas = (round($rs->fields['amount_paid']) != 0 && round($rs->fields['amount_paid']) >= round($rs->fields['amount'])) ? 'Paid' : 'Not Paid';
        // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
        $edit_doctor = "";
      } else {
        $img = "<img src='images/icon/warn.gif' alt='".$base->getLang('Belum dibuat AP')."' />";
        $dsb = "";
        $edit_doctor = "<img src='images/patient_report.gif' style='cursor: pointer;' onclick='NewWindow(\"?mod=keuangan_dpay_popup&cmd=popup_edit_doctor&bpid=".$rs->fields['bpid']."&regpid=".$rs->fields['regpid']."&doctor_id=".$rs->fields['doctor_id_bpr']."&pid=".$rs->fields['pid']."\",\"Edit Doctor\",1200,500,\"yes\");' title='Edit Dokter' />";
      }

      if ($rs->fields['amsid'] == '' && $print_osf == false)
      {
        $osfee = '<tr valign="top">
                    <td colspan="19">&nbsp;</td>
                  </tr>
                  <tr valign="top">
                    <td colspan="19">OUTSTANDING FEE</td>
                  </tr>';

         $print_osf = true;
      }

      if ($rs->fields['ifirm_id'] == '')
        $link_detail = 'cetak.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&all=t&printable=notyet&tipe=a&dijamin=false&'.MYSID;
      else
        $link_detail = 'cetak.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&all=t&printable=yes&detail=yes&tipe=c&dijamin=true&'.MYSID;

      $real_amount = $rs->fields['cost_dr'];
      $real_amount_gross = $rs->fields['subtot'];

      $jasa_dr_bpjs = 0;
      $tarif_operator = 0;

      //KOMEN REY KARENA BLM BRIDGING
/*      if ($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs)) {

          // konsul dan visite
          if($rs->fields['visite']==1)
          {
            if($rs->fields['is_inpatient']=='f')
            {
              $jasa_dr_bpjs += $bpjs_jaspel[0];
            }
            else
            {
              if($rs->fields['nama_kelas_tanggungan']=='kelas 1')
                $jasa_dr_bpjs += $bpjs_jaspel[1];
              elseif($rs->fields['nama_kelas_tanggungan']=='kelas 2')
                $jasa_dr_bpjs += $bpjs_jaspel[2];
              elseif($rs->fields['nama_kelas_tanggungan']=='kelas 3')
                $jasa_dr_bpjs += $bpjs_jaspel[3];
              elseif($rs->fields['top_up'] == 't')
                $jasa_dr_bpjs += $bpjs_jaspel['vip'];
            }
          }

          // OT dan VK
          if($rs->fields['top_up'] =='f') // reguler
          {
            if($rs->fields['cardiologist']==1)
              $persen_op = $bpjs_jaspel['op_cardio'];
            else
              $persen_op = $bpjs_jaspel['op_noncardio'];

            $tarif_operator += $rs->fields['inacbg'] * ($persen_op / 100);

            if($rs->fields['operator']==1)
              $jasa_dr_bpjs += $tarif_operator;
            if($rs->fields['anastesi']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['anastesi'] / 100;
            if($rs->fields['anak']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['anak'] / 100;
          }
          else // topup
          {
            if($rs->fields['cardiologist']==1)
              $persen_op = $bpjs_jaspel['topup_op_cardio'];
            else
              $persen_op = $bpjs_jaspel['topup_op_noncardio'];

            $tarif_operator += $rs->fields['inacbg'] * ($persen_op / 100);

            if($rs->fields['operator']==1)
              $jasa_dr_bpjs += $tarif_operator;
            if($rs->fields['anastesi']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['topup_anastesi'] / 100;
            if($rs->fields['anak']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['topup_anak'] / 100;
          }

          // radiologi
          $jasa_dr_bpjs += $rs->fields['cost_dr_rad'] * $bpjs_jaspel['rad'] / 100;

          // untuk bpjs, groos selalu sama dengan cost_dr
          $rs->fields['cost_dr']  = $jasa_dr_bpjs;
          $rs->fields['subtot']   = $jasa_dr_bpjs;
      }*/

      //echo  $rs->fields['cost_dr'].'::'.$rs->fields['subtot'].'<br>';

			if ($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs)) {
			// LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
			$ifirm_cob = isset($ifirm_cob_set[$regpid]) ? true : false; // LQ-5: pre-fetched
			// LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
				if($ifirm_cob){
					$percent = round((100 * ($payment/$subtot)), 2);
					// $penjamin_tambahan = "<br>Tambahan : ".$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = $ifirm_cob");
				}else{
					$percent = round((100 * ($payment/($rs->fields['inacbg'] > 0 ? $rs->fields['inacbg'] : $subtot))), 2);
					// $penjamin_tambahan ="";
				}
			}else{
      				$percent = round((100 * ($payment/($rs->fields['inacbg'] > 0 ? $rs->fields['inacbg'] : $subtot))), 2);
				// $penjamin_tambahan = "";
			}

      	if($rs->fields['current_dept_nr'] != 27 && $paypas == 'lunas' && $percent == 0 && $payment == 0 && $rs->fields['is_final'] == 't' && $rs->fields['is_closed'] == 't'){
		$percent = 100;
	}
//			$percent = round((100 * ($payment/$subtot)), 2);
      $tot += @floatval($subtot);
      $tot2 += @floatval($payment);
      $tot3 += @floatval($rs->fields['inacbg']);
      $tot_doc +=@floatval($rs->fields['cost_dr']);
      $totdocrs +=@floatval($rs->fields['subtot']);

      //KOMEN REY TASK : Tombol Detail Tindakan Pada Pengakuan AP Doctor
      // $cmd_detail = 'list_payment_detail_bpjs';
      if($rs->fields['is_bpjs']=='t')
        $cmd_detail = 'list_payment_detail';
      else
        $cmd_detail = 'list_payment_detail';


      $img_verif = "";
      if($rs->fields['is_verif']=='t'){
      	$img_verif = "<img src='images/verif.png' alt='".$base->getLang('Sudah Diverifikasi')."' title='".$base->getLang('Sudah Diverifikasi')."'/>";
      }

      $status_approve_text = '';

      if($rs->fields['is_posted'] == '1' && $rs->fields['alstatus'] == '1'){
	      $status_approve_text = 'Approve';
      }else if($rs->fields['is_posted'] == '1' && $rs->fields['alstatus'] == '0'){
	      $status_approve_text = 'Belum Approve';
      }

      $tpl->assignDynamic('row', array(
	      'VSTATUS_APPROVE_TEXT' => $status_approve_text,
        'OUTSTANDINGFEE'  => $osfee,
        'VNO'             => $no,
        'D'               => $tgls['d'],
        'M'               => $tgls['m'],
        'Y'               => $tgls['y'],
        'D2'              => $tgls['d2'],
        'M2'              => $tgls['m2'],
        'Y2'              => $tgls['y2'],
	      'VKELAS_TANGGUNGAN'=> ($rs->fields['nama_kelas_tanggungan']=='') ? '-' : 'Kelas '.(str_replace(array('Kelas','kelas'),'',$rs->fields['nama_kelas_tanggungan'])),
        'DOC_ID'          => $rs->fields['doctor_id_bpr'],
        'VSUB_DOC2'       => $rs->fields['cost_dr'],
        'REGPID'          => $rs->fields['regpid'],
        'BPID'            => $rs->fields['bpid'],
        'PID'             => $rs->fields['pid'],
        'VRM'             => $this->get_medical_record_id($rs->fields['pid']),
        // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] START
        'VREG'            => $rs->fields['no_reg'], // VREG: ganti get_admit_id() - no_reg dari main query
        // LL-221114-perbaikan_query_pembayaran_AP_dokter[AI] END
        'VBILL'           => $rs->fields['nama_kelas_perawatan'],//$rs->fields['bill_no'],
        // 'VPENJAMIN'       => ($rs->fields['ifirm_id'] == '') ? 'Pasien Pribadi' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']).$penjamin_tambahan,
        'VPENJAMIN'       => ($rs->fields['ifirm_name'] ?: 'Pasien Pribadi') .'<br>'. $rs->fields['penjamin_tambahan'],
        'VDOC_NAME'       => $rs->fields['doc_name'],
        'VNAME'           => $nama,
        'VSUB'            => $this->format_money($base, $subtot),
        'VSUB_DOC'        => $this->format_money($base, $rs->fields['cost_dr']),
        'VDRRS'           => $this->format_money($base, $rs->fields['subtot']),
        'VDRRS2'          => $rs->fields['subtot'],

        'VSUB_DOC2_REAL'  => $real_amount,
        'VDRRS2_REAL'     => $real_amount_gross,

        'VPAYMENT'        => $this->format_money($base, $payment),
      	'VTGLPAYAR'			  => $payment_date,
        'DISABLE'         => $dsb,
        'VPERCENT'        => $percent." %",
        'VTGLM'           => $dp->isodate2string($rs->fields['msk']),
        'VTGLK'           => $dp->isodate2string($rs->fields['klr']),
        'VBG'             => ($rs->fields['krl'] == '') ? '#FFFFCC' : '#F5F5F5',
        'IMG'             => $udah_lunas.$img,
        'VEDIT_DOKTER'    => $edit_doctor,
        'VRT'             => ($rs->fields['is_inpatient'] == 't') ? 'IP' : 'OP',
        'VPT'             => ($rs->fields['ifirm_id'] != '') ? 'C' : 'P',
        'VDPJP'           => $rs->fields['doc_name'],
        'VGUARANTOR'      => $rs->fields['guarantor'],
        'VQTY'            => $rs->fields['numcount'],
        'VREG_DATE'       => $rs->fields['msk'],
        'VDISCHARGED_DATE'=> $rs->fields['krl'],
        'VBILL_NO'        => $rs->fields['bill_no'],
        'VBILL_DATE'      => $rs->fields['bill_date'],
        'VITEM_DATE'      => $rs->fields['input_date'],
        'VITEM_CODE'      => $rs->fields['description'],
        'VNO_VISIT'       => $rs->fields['no_visit'],
        'VSELL_PRICE'     => $rs->fields['selling_amount'],
        'VCOST_DR_ORIG'   => $rs->fields['cost_dr_orig'],
        'VDISC'           => $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
        'VCOST_DR'        => $rs->fields['cost_dr'],
        'VTAX'            => $tax_rp = ($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
        'VCOST_DR2'       => ($rs->fields['cost_dr'] - $tax_rp),
        'VNOTE'           => str_replace("-.-", "", $rs->fields['note']).$rs->fields['note_kelas'],
        'VINACBG'         => floatval($rs->fields['inacbg']),
        /*'VJenisDiskon'    => $jenis_diskon,
        'VRealFeeDoctor'  => $vreal_fee_dokter,
        'VRealFeeDoctor2' => $this->format_money($base, $vreal_fee_dokter),*/
        'v_diskon'        => $fee_diskon,
        'VSisaFee'        => $vsisa,
        'VTOT_INACBG'     => $this->format_money($base, $rs->fields['inacbg']),
        'IDX'             => ($next_number == true) ? $idx : '',
        'VLINK'           => $link_detail,
        'CMD_DETAIL'      => $cmd_detail,
        'STYLE_DIAKUI'  => ($rs->fields['is_diakui'] == "yes") ? 'style="background: #c6ebc9;"' : '', //01/09/2020
				// jangan di disable, karena nanti tidak bisa di cancel
        //'DISABLE_TRANS'  => ($rs->fields['is_diakui'] == "yes") ? ($st == 2 ? '' : 'disabled') : '',
        'VAPDATE'       => $rs->fields['apdate'],
        'VAPDUEDATE'       => $rs->fields['apdate_due'],
				'VNOTIF_CAT'			=> ($rs->fields['ada_catatan'] > 0) ? '<span class="blink"></span>' : '',

        'IMG_VERIF'	  => $img_verif,
      ));

      $no++;
      $rstd->MoveFirst();

      if ($next_number == true)
        $idx++;

      $tpl->parseConcatDynamic('row');
	    $total_fee_dokter += $vreal_fee_dokter;
      $rs->MoveNext();
    }

    $tpl->Assign(array(
      'APDATE'                        => $base->getLang('AP Date'),
      'DUEDATE'                       => $base->getLang('Due Date'),
      'dnow1'                         => date('d-m-Y'),
      'dnow2'                         => date('d-m-Y'),
      'TGL1'                          => $dp->isodate2string($tgls['start']),
      'TGL2'                          => $dp->isodate2string($tgls['end']),
      'VDOKTER'                       => $rs->fields['nama'],
      'VTOTAL_FEE_DOKTER'             => $this->format_money($base,$total_fee_dokter),
      'D'                             => $tgls['d'],
      'M'                             => $tgls['m'],
      'Y'                             => $tgls['y'],
      'D2'                            => $tgls['d2'],
      'M2'                            => $tgls['m2'],
      'Y2'                            => $tgls['y2'],
      'DOC_ID'                        => $doctor_id,
      'DATA_BIAYA_PEMERIKSAAN_DOKTER' => $base->getLang('DATA BIAYA PEMERIKSAAN DOKTER'),
      'Nama_Dokter'                   => $base->getLang('nama dokter'),
      'No. RM'                        => $base->getLang('No. RM'),
      'Penjamin'                      => $base->getLang('Penjamin'),
      'Nama_Pasien'                   => $base->getLang('Nama Pasien'),
      'No.REG'                        => $base->getLang('No.REG'),
      'No.Bill'                       => $base->getLang('Kelas Perawatan'),
      'Bill_Date'                     => $base->getLang('Bill Date'),
      'Total_Biaya_Dokter'            => $base->getLang('Share Dokter'),
      'Biaya_Dokter_Dan_Rs'           => $base->getLang('GROSS'),
      'Status_Pembayaran'             => $base->getLang('Status Pembayaran Pasien'),
      'Bill_Total'                    => $base->getLang('Total Tagihan'),
      'Total_Payment'                 => $base->getLang('Total Pembayaran'),
      'Fungsi'                        => $base->getLang('Fungsi'),
      'Tanggal_Masuk'                 => $base->getLang('Tanggal Masuk'),
      'Tanggal_Keluar'                => $base->getLang('Tanggal Keluar'),
      'Cetak_Detail'                  => $base->getLang('Cetak detail'),
      'CANCEL_AP'                     => $base->getlang('Batalkan Akun Pembayaran'),
      'TipeDiskon'                    => $base->getlang('Tipe Potongan'),
      'JenisDiskon'                   => $base->getlang('Potongan (%)'),
      'RealFeeDoctor'                 => $base->getlang('Real Fee Doctor'),
      'Total_INACBG'                  => $base->getlang('Total Inacbg'),
      'ST'                            => $st,
      'JUM_BPID'                      => $no,
      'VSUBTOTAL'                     => $this->format_money($base, $tot),
      'VSUBTOTAL_INACBG'              => $this->format_money($base, $tot3),
      'VSUBPAYMENT'                   => $this->format_money($base, $tot2),
      'VDOC_TOTAL'                    => $this->format_money($base, $tot_doc),
      'VDOCRS_TOTAL'                  => $this->format_money($base, $totdocrs),
      'DOC_ID'                        => $doctor_id,
      'ST'                            => $st,
      'BELUM_DIBUAT_AP'               => $base->getLang('Belum dibuat akun pembayaran'),
      'SUDAH_DIBUAT_AP'               => $base->getLang('Sudah dibuat akun pembayaran'),
      'CREATE_AP'                     => $base->getLang('Buat Akun Pembayaran'),
      'VCOUNTDATA'                    => $no,
      'SID'                           => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/


  function sub_list_unbilled_one_hide ($base) /*{{{*/
  {	  
     
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $base->dbQuery("set statement_timeout=0"); // no timeout
    $base->dbQuery("set work_mem to '1GB'"); // set work memory


    $is_excel = $this->get_var('is_excel');
    $paystat = $this->get_var('paystat');
    $is_verif = $this->get_var('is_verif',0);
    $nrs = $this->_get_nurse($base);

    if ($nrs['nurse'] == 'no') {
      if ($is_excel == 1)
        $tpl = $base->_get_tpl('doctor_payment_new_xls.html');
      else
        $tpl = $base->_get_tpl('doctor_payment_new.html');
    } else{
      $tpl = $base->_get_tpl('nurse_payment_list_one.html');
    }

    $doctor_id = @intval($this->get_var('doctor_id'));
    $vnm_dr = $base->dbGetone("SELECT name_real FROM person WHERE pid = ".$doctor_id);
    $tpl->Assign('vnm_dr',$vnm_dr);
    $st = @intval($this->get_var('st'));
    $id_penjamin = $this->get_var('id_penjamin');
    $paypas = $this->get_var('paypas');
    $is_inpatient = $this->get_var('is_inpatient');

    /************************PRINT TO EXCEL************************/
    if ($is_excel == 1)
    {
      $filename = ($doctor_id != '') ? str_replace(" ", "_", trim($this->_get_doctor_name($base, $doctor_id))) : 'ALL_DOCTORS';

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$filename.'.xls');

      $tpl->defineDynamicBlock(array('xls'));
      $tpl->Assign('xls','');

      $this->no_format_money = true;
    }
    /************************PRINT TO EXCEL************************/

    $tpl->defineDynamicBlock('row');

    $sqltd = "SELECT jaspel_group, bjgid FROM bpjs_jaspel_group ORDER BY jaspel_urutan";
    $rstd = $base->dbQuery($sqltd);

    $tgls = $this->_get_date_param($base);
    $dp = New DateParse;

    // New SQL iwenk and was edited by rio@labs.karet.org [Thu Sep 27 19:39:18 WIT 2007] : untuk mempersingkat dan
    // penambahan kondisi (...AND bpid IN (SELECT bpid FROM v_doctor_unbilled_braw v WHERE v.real_doctor_id ='{$doctor_id}')
    if ($st == 0)
      $addsql = "";
    elseif ($st == 1)
      $addsql = "AND a.bpid NOT IN (SELECT DISTINCT f.bpid FROM ap_medical_service f WHERE f.bpid IS NOT NULL AND f.pid = $doctor_id)";
    else
      $addsql = "AND (SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid='$doctor_id' LIMIT 1) IS NOT NULL";

    if ($is_inpatient == 'f')
      $addsql .= " AND c.is_inpatient = 'f'";
    elseif ($is_inpatient == 't')
      $addsql .= " AND c.is_inpatient = 't'";

    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
    $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);

    // jaspel BPJS
    $bpjs_jaspel = array();
    $bpjs_jaspel[0]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_OPD'");
    $bpjs_jaspel[1]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_1'");
    $bpjs_jaspel[2]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_2'");
    $bpjs_jaspel[3]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_3'");
    $bpjs_jaspel['vip'] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_VIP'");
    $bpjs_jaspel['rad'] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_rad'");

    $bpjs_jaspel['op_cardio']     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_op_cardio'");
    $bpjs_jaspel['op_noncardio']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_op_noncardio'");
    $bpjs_jaspel['anastesi']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_anastesi'");
    $bpjs_jaspel['anak']          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_anak'");

    $bpjs_jaspel['topup_op_cardio']     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_op_cardio'");
    $bpjs_jaspel['topup_op_noncardio']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_op_noncardio'");
    $bpjs_jaspel['topup_anastesi']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_anastesi'");
    $bpjs_jaspel['topup_anak']          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_anak'");

    if ($id_penjamin == 1)
      $addsql .= " AND COALESCE(c.ifirm_id, 0) = 0";
    elseif ($id_penjamin == 2)
      $addsql .= " AND c.ifirm_id  IN ($ifirm_bpjs)";
    elseif ($id_penjamin == 3)
      $addsql .= " AND COALESCE(c.ifirm_id, 0) <> 0 AND c.ifirm_id NOT IN ($ifirm_bpjs)";

    if($is_verif==1){
    	$addsql .= " AND h.is_verif is not true";
    }elseif($is_verif==2){
    	$addsql .= " AND h.is_verif is true";
    }else{
    	$addsql .= "";
    }

  if ($paystat == 'paid')
    $addsql .= " AND ROUND(z.amount_paid) != 0 AND ROUND(z.amount_paid) >= ROUND(z.amount)";
elseif ($paystat == 'not_paid')
    $addsql .= " AND (ROUND(z.amount_paid) = 0 OR ROUND(z.amount_paid) < ROUND(z.amount))";

$noreg = trim($this->get_var('noreg'));
if (!empty($noreg)) {
    $addsql .= " AND c.no_reg = '$noreg'";
}

$start = $tgls['start'];
$end = $tgls['end'];

# start Pembatasan filter Periode maksimal 6 bulan (perhitungan 1 bulan disama ratakan 31 hari) - isal (29 juli 2020)
$dateDiff = strtotime($start) - strtotime($end);
$tot_hari = floor($dateDiff / (60 * 60 * 24));
$tot_hari = str_replace('-', '', $tot_hari);
if ($tot_hari > 186) {
    // die("<script language='javascript'>alert('Filter Periode Maksimal 6 bulan !');history.back(-1)</script>");

}
# end Pembatasan filter Periode maksimal 6 bulan (perhitungan 1 bulan disama ratakan 31 hari) - isal (29 juli 2020)

$handling_date = $this->handling_date($start, $end);
if (!$handling_date) {
    die("<script language='javascript'>
            alert('Tanggal Tidak Sesuai');
            window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&" . MYSID . "');
          </script>");
}

// SQL for braw, by dadan : 2008-01-08
// Semua doctor's fee ditampilkan untuk pasien yg sudah discharged, kecuali untuk dept. REHAB MEDIK (curr_dept_nr=23)

$newjoin = '';
$newgroup_by = '';
$newhaving = '';
$newselect = '';
$addnewwhere = '';
if ($paypas == 'lunas') {
    $newgroup_by = 'mybill.bill, mybill.is_final, mybill.is_closed,';
    
    $newselect = 'DROP TABLE IF EXISTS temp_mybill;
        CREATE TEMP TABLE temp_mybill AS
        SELECT x.bpid,
            x.is_final,
            x.is_closed,
            COALESCE(xa.total_amount + xa.total_discount,0) AS tot_bill,
            SUM(x.bill) AS bill,
            SUM(x.ar) AS ar,
            SUM(x.total_ar - x.ar) AS sisa_ar
        FROM (
            SELECT a.bpid,
                a.is_final,
                a.is_closed,
                COALESCE(bp.bill,0) AS bill,
                COALESCE(ap.ar,0) AS ar,
                COALESCE(total_ar,0) AS total_ar
            FROM bill_patient a

            LEFT JOIN (
                SELECT bpid,
                    SUM(
                        CASE
                            WHEN COALESCE(pembulatan_akhir,0) > 0
                                THEN amount - COALESCE(pembulatan_akhir,0)
                            WHEN COALESCE(pembulatan_akhir,0) < 0
                                THEN amount + (COALESCE(pembulatan_akhir,0) * -1)
                            ELSE amount
                        END
                    ) AS bill
                FROM bill_patient_payment
                WHERE pay_type NOT IN (3,10)
                GROUP BY bpid
            ) bp ON a.bpid = bp.bpid

            LEFT JOIN (
                SELECT t.bpid,
                    SUM(invoiced_value) AS total_ar,
                    SUM(t.max_dp + t.max_diskon) AS ar
                FROM (
                    SELECT xa.gajid,
                        xa.bpid,
                        MAX(xa.dp_reversed) AS max_dp,
                        MAX(xa.invoice_value) AS invoiced_value,
                        MAX(xa.diskon_amount) AS max_diskon
                    FROM gl_ar_ap_jo xa
                    JOIN gl_ap_ar xb ON xa.gaaid = xb.gaaid
                    GROUP BY xa.gajid, xa.bpid
                ) t
                GROUP BY t.bpid
            ) ap ON a.bpid = ap.bpid

            UNION ALL

            SELECT a.bpid,
                a.is_final,
                a.is_closed,
                0,
                SUM(b.settled_amount),
                MAX(total_amount)
            FROM bill_patient a
            JOIN bill_patient_payment b
            ON a.bpid = b.bpid
            AND b.pay_type = 10
            GROUP BY a.bpid, a.is_final, a.is_closed

        ) x
        JOIN bill_patient xa ON x.bpid = xa.bpid
        GROUP BY x.bpid, xa.total_amount, xa.total_discount, x.is_final, x.is_closed;';

    $newjoin = "JOIN temp_mybill mybill ON a.bpid = mybill.bpid";

    $newhaving = "HAVING (CASE
                      WHEN MAX(pq.paket_count) > 1 AND mybill.bill = 0 THEN 100 
		      WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NULL AND MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0 THEN 100
                      --WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NOT NULL AND (MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0) THEN 100 
		      WHEN MAX(mybill.bill + mybill.ar) != 0 AND MAX(mybill.tot_bill) != 0 THEN 
                           100 * (MAX(mybill.bill + mybill.ar) / MAX(mybill.tot_bill))
                      ELSE 0
		  END) >= 100";

} elseif ($paypas == 'belum_lunas') {
    $newgroup_by = 'mybill.bill, mybill.is_final, mybill.is_closed,';

    $newselect = 'SELECT x.bpid, x.is_final, x.is_closed, COALESCE(xa.total_amount + xa.total_discount,0) AS tot_bill, SUM(x.bill) AS bill, 
						SUM(x.ar) AS ar, SUM(x.total_ar - x.ar) as sisa_ar
					FROM (
						SELECT a.bpid, a.is_final, a.is_closed, COALESCE(bp.bill,0) AS bill, COALESCE(ap.ar,0) AS ar, COALESCE(ap.total_ar,0) AS total_ar
						FROM bill_patient a
						LEFT JOIN (
							SELECT SUM(CASE
								WHEN COALESCE(pembulatan_akhir,0) > 0 THEN amount - COALESCE(pembulatan_akhir,0)
								WHEN COALESCE(pembulatan_akhir,0) < 0 THEN amount + (COALESCE(pembulatan_akhir,0) * -1)
								ELSE amount END) as bill, bpid
							FROM bill_patient_payment
							WHERE pay_type NOT IN (3,10)
							GROUP BY bpid
						 ) bp on (a.bpid=bp.bpid)
						LEFT JOIN (
							SELECT 
							        t.bpid, 
								SUM(t.max_dp + t.max_diskon) AS ar,
								SUM(invoiced_value) as total_ar
							FROM (
        							SELECT
							            xa.gajid,
							            xa.bpid,
							            xb.coid,
								    MAX(xa.dp_reversed)     AS max_dp,
								    MAX(xa.invoice_value) AS invoiced_value,
							            MAX(xa.diskon_amount)  AS max_diskon
							        FROM gl_ar_ap_jo xa
							        JOIN gl_ap_ar xb ON xa.gaaid = xb.gaaid
							        LEFT JOIN gl_transdetail xc ON xa.gajid = xc.reff_id
							        LEFT JOIN gl_trans xd 
							            ON xd.gltid = xc.gltid
							           AND xd.is_posted IS TRUE
							           AND xd.gttid = 21
							        GROUP BY xa.gajid, xa.bpid, xb.coid
							) t
						    GROUP BY t.bpid		
						) ap on (a.bpid=ap.bpid)
						UNION ALL
						SELECT a.bpid, a.is_final, a.is_closed, 0 AS bill, sum(b.settled_amount) AS ar, MAX(total_amount) as total_ar
						FROM bill_patient a
						INNER JOIN bill_patient_payment b ON a.bpid = b.bpid AND b.pay_type = 10
						GROUP BY a.bpid, a.is_final, a.is_closed
					) x
					INNER JOIN bill_patient xa ON x.bpid = xa.bpid
					GROUP BY x.bpid, xa.bpid, x.is_final, x.is_closed';

    $newjoin = "JOIN temp_mybill mybill ON a.bpid = mybill.bpid";
    $newhaving = "HAVING (CASE 
		      WHEN MAX(pq.paket_count) > 1 AND mybill.bill = 0 THEN 100
		      WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NULL AND MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0 THEN 100
		      --WHEN c.ifirm_id IN ($ifirm_bpjs) AND MAX(ri.regpid) IS NOT NULL AND (MIN(mybill.sisa_ar) < 100 AND MIN(mybill.ar) > 0) THEN 100  
                      WHEN MIN(mybill.bill + mybill.ar) != 0 AND MIN(mybill.tot_bill) != 0 THEN
                           100 * (MIN(mybill.bill + mybill.ar) / MIN(mybill.tot_bill)) 
                      ELSE 0 
		  END) < 100";
}

$sql = "$newselect
DROP TABLE IF EXISTS temp_apr;

CREATE TEMP TABLE temp_apr AS
SELECT a.bpid,
       SUM(b.credit - b.debet) AS paid,
       MAX(c.trans_date::date) AS trans_date,
       BOOL_OR(c.is_posted) AS is_posted,
       MAX(al.alstatus) AS alstatus
FROM gl_ar_ap_jo a
JOIN gl_transdetail b ON a.gajid = b.reff_id
JOIN gl_trans c ON b.gltid = c.gltid
LEFT JOIN (
    SELECT ref_id,
           MAX(create_time) AS last_time
    FROM approval_log
    GROUP BY ref_id
) almax ON almax.ref_id = c.gltid
LEFT JOIN approval_log al
  ON al.ref_id = almax.ref_id
 AND al.create_time = almax.last_time
WHERE c.gttid = 21
GROUP BY a.bpid;

DROP TABLE IF EXISTS temp_paket;

CREATE TEMP TABLE temp_paket AS
SELECT xx.regpid,
       COUNT(q.regpid) AS paket_count
FROM paket_pasien qa
JOIN regpatient xx ON xx.regpid = qa.regpid
LEFT JOIN paket_pasien q ON q.ppkid = qa.ppkid
GROUP BY xx.regpid;

SELECT a.*,
(CASE WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0) ELSE 0 END) AS inacbg
, string_agg(DISTINCT o.ifirm_name, '<br>') AS penjamin_tambahan
FROM (SELECT c.current_dept_nr, a.regpid, a.bpid, h.bill_no, DATE(h.bill_date) AS bill_date, SUM(a.potongan) AS potongan, SUM(a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) AS cost_dr,
              SUM(CASE WHEN a.is_gross_net = 't' OR a.bphid IN (5) THEN
									(COALESCE(cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN	
                  (COALESCE(cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
							  ELSE
									-- COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_rs, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
								  (CASE WHEN a.is_paket IS TRUE AND a.coaid_paket_sales IS NOT NULL THEN
									  COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_paket, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
									ELSE
	                  COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_rs, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
									END)
                END) AS subtot,
              myconcats(d.name_real, d.name_marga) AS nama,
              d.pid,
              DATE(c.reg_date) AS msk,
              DATE(c.discharge_date) AS krl,
              COALESCE(a.doctor_id, c.doctor_id) AS doctor_id_bpr,
              get_doctor_name(c.doctor_id) AS doc_name,
              c.ifirm_id,
              m.ifirm_name,
              c.is_inpatient,
              z.amount,
              z.amount_paid,
              (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE FALSE END) AS is_bpjs,
              --(CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0) ELSE 0 END) AS inacbg,
              z.amsid,
              (CASE WHEN c.is_inpatient = 't' THEN DATE_PART('DAY', DATE(c.discharge_date)::TIMESTAMP - DATE(c.reg_date)::TIMESTAMP)::INTEGER ELSE 0 END) AS hari_rawat
              ,(CASE WHEN c.is_inpatient = 't' THEN l.class_name ELSE '-' END) as nama_kelas_perawatan, 
              (CASE WHEN c.is_inpatient = 't' AND l.urutan < 6 THEN TRUE ELSE FALSE END) as top_up,
              get_class_tanggungan(a.regpid) as nama_kelas_tanggungan,

              MAX(CASE WHEN a.bphid = 10 AND COALESCE(k.cardiologist,FALSE) = TRUE THEN 1 ELSE 0 END) as cardiologist,

              MAX(CASE WHEN ((a.doctor_id = {$doctor_id} AND a.bphid IN (3,6,8)) OR COALESCE(c.doctor_id,0) = {$doctor_id}) THEN 1 ELSE 0 END) as visite,
              MAX(CASE WHEN a.doctor_id = {$doctor_id} AND ((a.bphid = 10 AND a.title = 'kepala') OR (a.bphid = 14 AND i.ob_detail_type = 2)) THEN 1 ELSE 0 END) as operator,
              MAX(CASE WHEN a.doctor_id = {$doctor_id} AND ((a.bphid = 11 AND a.title = 'anasthesy') OR (a.bphid = 14 AND i.ob_detail_type = 4)) THEN 1 ELSE 0 END) as anastesi,
              MAX(CASE WHEN a.doctor_id = {$doctor_id} AND ((a.bphid = 10 AND a.title = 'resusitator') OR (a.bphid = 14 AND i.ob_detail_type = 3)) THEN 1 ELSE 0 END) as anak,
              SUM(CASE WHEN a.bphid = 5 THEN a.cost_dr ELSE 0 END) AS cost_dr_rad,
              (CASE WHEN (SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid='$doctor_id' LIMIT 1) IS NOT NULL THEN 'yes' ELSE 'no' END) as is_diakui, z.apdate, z.apdate_due
	      ,h.is_verif,SUM(CASE WHEN a.catatan_ar IS NOT NULL AND a.catatan_ar <> '' THEN 1 ELSE 0 END) as ada_catatan
	      ,h.is_final, h.is_closed,
		MAX(apr.is_posted::int) AS is_posted,
      		MAX(apr.alstatus) AS alstatus
            FROM bill_patient_row a
              $newjoin
              LEFT JOIN ap_medical_service z ON z.bpid = a.bpid AND z.pid = $doctor_id
              LEFT JOIN ob_order_detail i ON a.bphid = 14 AND a.bill_id = i.obodid 
              LEFT JOIN or_tindakan j ON a.bphid = 10 AND a.base_id = j.otdkid
              LEFT JOIN or_jenis k ON j.orjid = k.orjid
              JOIN regpatient c ON a.regpid = c.regpid
              JOIN person d ON c.pid = d.pid
              JOIN bill_patient h ON a.bpid = h.bpid
              LEFT JOIN vhotel_allbed l ON c.current_bed_nr = l.hbid
	      LEFT JOIN insurance_firm m ON c.ifirm_id = m.ifirm_id
	      LEFT JOIN (
		    SELECT regpid, MIN(ifirm_id) ifirm_id
		    FROM regpatient_insurance
		    GROUP BY regpid
	      ) ri ON ri.regpid = c.regpid
   		AND ri.ifirm_id <> c.ifirm_id 
      	 LEFT JOIN temp_apr apr ON a.bpid = apr.bpid
	    LEFT JOIN temp_paket pq ON a.regpid = pq.regpid
	   WHERE a.bpid IS NOT NULL AND a.doctor_id IS NOT NULL
              --AND (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr <> 0 END)
							AND (a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
              AND DATE(h.bill_date) BETWEEN '$start' AND '$end'
              AND COALESCE(a.doctor_id, c.doctor_id) = $doctor_id
	      $addsql
	      
            GROUP BY 
	      a.regpid,
	      h.is_final,
	      h.is_closed,
              a.bpid,
              h.bill_no,
              h.bill_date,
              myconcats(d.name_real, d.name_marga),
              d.pid,
              msk,
              krl,
              doctor_id_bpr,
              doc_name,
              c.ifirm_id,
              m.ifirm_name,
              c.is_inpatient,
              z.amount,
              z.amount_paid,
              (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE FALSE END),
              --inacbg,
	      z.amsid,
	      c.current_dept_nr, 
	      $newgroup_by 
              hari_rawat,
              (CASE WHEN c.is_inpatient = 't' THEN l.class_name ELSE '-' END),
              (CASE WHEN c.is_inpatient = 't' AND l.urutan < 6 THEN TRUE ELSE FALSE END)
              ,h.is_verif
              $newhaving
            ORDER BY h.bill_date) as a
						LEFT JOIN regpatient_insurance n ON a.regpid = n.regpid AND a.ifirm_id <> n.ifirm_id
						LEFT JOIN insurance_firm o ON n.ifirm_id = o.ifirm_id
						GROUP BY a.current_dept_nr, a.regpid, a.bpid, a.bill_no, a.bill_date, a.potongan, a.cost_dr, a.subtot, a.nama, a.pid,
							a.msk, a.is_final, a.is_closed, a.krl, a.doctor_id_bpr, a.doc_name, a.ifirm_id, a.ifirm_name, a.is_inpatient,
							a.amount, a.amount_paid, a.is_bpjs, a.amsid, a.hari_rawat, a.nama_kelas_perawatan, a.top_up,
							a.nama_kelas_tanggungan, a.cardiologist, a.visite, a.operator, a.anastesi, a.anak, a.cost_dr_rad,
							a.is_diakui, a.apdate, a.apdate_due, a.is_verif,a.ada_catatan,  a.is_posted,
  a.alstatus
						"; 

    /********************************************************************************************/

            //echo "\n<pre>\n$sql\n</pre>\n";

    if ($is_excel != 1)
    {
      $p = new TeraNavbar($base);
      $base->kcfg['maxnum'] = 1000;
      $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
      $l = "";
      $links = $p->getlinks("all", "on");

      for ($y = 0; $y < count($links); $y++)
        $l .= $links[$y] . "&nbsp;&nbsp;";

      $tpl->assign('PREVNEXT', $l);
    } else
    {
      $rs = $base->dbQuery($sql);
      $tpl->assign('PREVNEXT','');
    }

    if ($rs->EOF)
      $tpl->assign('row', '');

    $no = 1;
    $tot = 0;
    $print_osf = false;
    $totdocrs = 0;
    $idx = 0;

    while (!$rs->EOF)
    {
      // Untuk nyari total tagihan pasien
      $subtot = $base->dbGetOne("SELECT SUM(total_amount + total_discount) FROM bill_patient WHERE bpid = ".$rs->fields['bpid']);
      $udah_lunas = "";

      if ($rs->fields['bpid'] != "") {
        // nirwan okt 08 ubah hanya pembayaran diluar asuransi = 3 dan perusahaan = 4
        $sql = "SELECT SUM(CASE WHEN COALESCE(a.pembulatan_akhir,0) > 0 THEN a.amount - COALESCE(a.pembulatan_akhir,0) WHEN COALESCE(a.pembulatan_akhir,0) < 0 THEN a.amount + (COALESCE(a.pembulatan_akhir,0) * -1) ELSE a.amount END) FROM bill_patient_payment a WHERE a.pay_type NOT IN(3,10) AND a.bpid = ".$rs->fields['bpid'];
        $payment = $base->dbGetOne($sql);

        // nirwan okt 2008 ditambah dengan pembayaran dari AR
        //$sql = "SELECT SUM(dp_reversed) FROM gl_ar_ap_jo WHERE bpid = ".$rs->fields['bpid'];
        //$payment = $payment + $base->dbGetOne($sql);

        $sql = "
					SELECT SUM(COALESCE(x.paid,0)) as paid, MAX(x.trans_date) as trans_date FROM(
					SELECT SUM(b.credit-b.debet) as paid, MAX(c.trans_date::date) as trans_date
				FROM gl_ar_ap_jo a
					JOIN gl_transdetail b ON a.gajid = b.reff_id AND b.gttid_sub_type IS NULL --AND a.gaaid = b.subid
					JOIN gl_trans c ON b.gltid = c.gltid AND c.gttid = 21
				WHERE a.bpid = ".$rs->fields['bpid']."
					
					UNION ALL

				SELECT SUM(a.credit-a.debet )as paid , MAX(b.trans_date::date) as trans_date
				FROM gl_transdetail a
				JOIN gl_trans b ON (a.gltid = b.gltid AND b.gttid = 61)
				JOIN bill_patient_payment c ON (a.reff_id = c.bpayid)
				WHERE b.gttid = 61 AND a.reff_id IS NOT NULL AND c.pay_type = 10
				AND c.bpid = ".$rs->fields['bpid']."
	
					UNION ALL

				SELECT a.settled_amount,DATE(a.date_settled) as tran_date
				FROM laporan_piutang_dokter a 
				JOIN bill_patient_payment b ON (a.bpayid = b.bpayid)
				JOIN bill_patient c ON (b.bpid = c.bpid)
				WHERE c.bpid = ".$rs->fields['bpid']." AND a.is_cancel IS NOT TRUE

				)x
				";
    		$rs_ar = $base->dbquery($sql);
    		$payment_ar = $rs_ar->fields['paid'];
    		$payment_date = $rs_ar->fields['trans_date'] == '' ? '' : $dp->iddate2isodate($rs_ar->fields['trans_date']);

        $payment = $payment + $payment_ar;
				//	$payment = $payment_ar;

        $sql2 = "SELECT bpid, ROUND(amount) AS amount, ROUND(amount_paid) AS amount_paid FROM ap_medical_service WHERE bpid = ".$rs->fields['bpid']." AND pid = ".intval($doctor_id);
        $rs_ap = $base->dbQuery($sql2);

        $ap_created = $rs_ap->fields['bpid'];
      } else {
        $payment = "0";
	      $payment_date = "";
        $ap_created = "";
      }

      if ($rs->fields['pid'] == '0')
        $nama = $this->_get_patient_bebas_name($base, $rs->fields['regpid']);
      else
        $nama = $rs->fields['nama'];

      if ($ap_created != "") {
        $img = "<img src='images/ceklist.gif' alt='".$base->getLang('Sudah dibuat AP')."' />";
        $dsb = "disabled";
        $udah_lunas = ($rs_ap->fields['amount_paid'] != 0 && $rs_ap->fields['amount_paid'] >= $rs_ap->fields['amount']) ? 'Paid' : 'Not Paid';
        $edit_doctor = "";
      } else {
        $img = "<img src='images/icon/warn.gif' alt='".$base->getLang('Belum dibuat AP')."' />";
        $dsb = "";
        $edit_doctor = "<img src='images/patient_report.gif' style='cursor: pointer;' onclick='NewWindow(\"?mod=keuangan_dpay_popup&cmd=popup_edit_doctor&bpid=".$rs->fields['bpid']."&regpid=".$rs->fields['regpid']."&doctor_id=".$rs->fields['doctor_id_bpr']."&pid=".$rs->fields['pid']."\",\"Edit Doctor\",1200,500,\"yes\");' title='Edit Dokter' />";
      }

      if ($rs->fields['amsid'] == '' && $print_osf == false)
      {
        $osfee = '<tr valign="top">
                    <td colspan="19">&nbsp;</td>
                  </tr>
                  <tr valign="top">
                    <td colspan="19">OUTSTANDING FEE</td>
                  </tr>';

         $print_osf = true;
      }

      if ($rs->fields['ifirm_id'] == '')
        $link_detail = 'cetak.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&all=t&printable=notyet&tipe=a&dijamin=false&'.MYSID;
      else
        $link_detail = 'cetak.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&all=t&printable=yes&detail=yes&tipe=c&dijamin=true&'.MYSID;

      $real_amount = $rs->fields['cost_dr'];
      $real_amount_gross = $rs->fields['subtot'];

      $jasa_dr_bpjs = 0;
      $tarif_operator = 0;

      //KOMEN REY KARENA BLM BRIDGING
/*      if ($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs)) {

          // konsul dan visite
          if($rs->fields['visite']==1)
          {
            if($rs->fields['is_inpatient']=='f')
            {
              $jasa_dr_bpjs += $bpjs_jaspel[0];
            }
            else
            {
              if($rs->fields['nama_kelas_tanggungan']=='kelas 1')
                $jasa_dr_bpjs += $bpjs_jaspel[1];
              elseif($rs->fields['nama_kelas_tanggungan']=='kelas 2')
                $jasa_dr_bpjs += $bpjs_jaspel[2];
              elseif($rs->fields['nama_kelas_tanggungan']=='kelas 3')
                $jasa_dr_bpjs += $bpjs_jaspel[3];
              elseif($rs->fields['top_up'] == 't')
                $jasa_dr_bpjs += $bpjs_jaspel['vip'];
            }
          }

          // OT dan VK
          if($rs->fields['top_up'] =='f') // reguler
          {
            if($rs->fields['cardiologist']==1)
              $persen_op = $bpjs_jaspel['op_cardio'];
            else
              $persen_op = $bpjs_jaspel['op_noncardio'];

            $tarif_operator += $rs->fields['inacbg'] * ($persen_op / 100);

            if($rs->fields['operator']==1)
              $jasa_dr_bpjs += $tarif_operator;
            if($rs->fields['anastesi']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['anastesi'] / 100;
            if($rs->fields['anak']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['anak'] / 100;
          }
          else // topup
          {
            if($rs->fields['cardiologist']==1)
              $persen_op = $bpjs_jaspel['topup_op_cardio'];
            else
              $persen_op = $bpjs_jaspel['topup_op_noncardio'];

            $tarif_operator += $rs->fields['inacbg'] * ($persen_op / 100);

            if($rs->fields['operator']==1)
              $jasa_dr_bpjs += $tarif_operator;
            if($rs->fields['anastesi']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['topup_anastesi'] / 100;
            if($rs->fields['anak']==1)
              $jasa_dr_bpjs += $tarif_operator * $bpjs_jaspel['topup_anak'] / 100;            
          }

          // radiologi
          $jasa_dr_bpjs += $rs->fields['cost_dr_rad'] * $bpjs_jaspel['rad'] / 100;

          // untuk bpjs, groos selalu sama dengan cost_dr
          $rs->fields['cost_dr']  = $jasa_dr_bpjs;
          $rs->fields['subtot']   = $jasa_dr_bpjs;
      }*/

      //echo  $rs->fields['cost_dr'].'::'.$rs->fields['subtot'].'<br>';

			if ($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs)) {
				$ifirm_cob = $base->dbGetOne("SELECT ifirm_id FROM regpatient_insurance WHERE regpid = ".$rs->fields['regpid']);
				if($ifirm_cob){
					$percent = round((100 * ($payment/$subtot)), 2);
					// $penjamin_tambahan = "<br>Tambahan : ".$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = $ifirm_cob");
				}else{
					$percent = round((100 * ($payment/($rs->fields['inacbg'] > 0 ? $rs->fields['inacbg'] : $subtot))), 2);
					// $penjamin_tambahan ="";	
				}
			}else{
      				$percent = round((100 * ($payment/($rs->fields['inacbg'] > 0 ? $rs->fields['inacbg'] : $subtot))), 2);
				// $penjamin_tambahan = "";
			}

      	if($rs->fields['current_dept_nr'] != 27 && $paypas == 'lunas' && $percent == 0 && $payment == 0 && $rs->fields['is_final'] == 't' && $rs->fields['is_closed'] == 't'){
		$percent = 100;
	}
//			$percent = round((100 * ($payment/$subtot)), 2);
      $tot += @floatval($subtot);
      $tot2 += @floatval($payment);
      $tot3 += @floatval($rs->fields['inacbg']);
      $tot_doc +=@floatval($rs->fields['cost_dr']);
      $totdocrs +=@floatval($rs->fields['subtot']);

      //KOMEN REY TASK : Tombol Detail Tindakan Pada Pengakuan AP Doctor
      // $cmd_detail = 'list_payment_detail_bpjs';
      if($rs->fields['is_bpjs']=='t')
        $cmd_detail = 'list_payment_detail';
      else
        $cmd_detail = 'list_payment_detail';


      $img_verif = "";
      if($rs->fields['is_verif']=='t'){
      	$img_verif = "<img src='images/verif.png' alt='".$base->getLang('Sudah Diverifikasi')."' title='".$base->getLang('Sudah Diverifikasi')."'/>";
      }

      $status_approve_text = '';

      if($rs->fields['is_posted'] == '1' && $rs->fields['alstatus'] == '1'){
	      $status_approve_text = 'Approve';
      }else if($rs->fields['is_posted'] == '1' && $rs->fields['alstatus'] == '0'){
	      $status_approve_text = 'Belum Approve';
      }

      $tpl->assignDynamic('row', array(
	      'VSTATUS_APPROVE_TEXT' => $status_approve_text,
        'OUTSTANDINGFEE'  => $osfee,
        'VNO'             => $no,
        'D'               => $tgls['d'],
        'M'               => $tgls['m'],
        'Y'               => $tgls['y'],
        'D2'              => $tgls['d2'],
        'M2'              => $tgls['m2'],
        'Y2'              => $tgls['y2'],
	      'VKELAS_TANGGUNGAN'=> ($rs->fields['nama_kelas_tanggungan']=='') ? '-' : 'Kelas '.(str_replace(array('Kelas','kelas'),'',$rs->fields['nama_kelas_tanggungan'])),
        'DOC_ID'          => $rs->fields['doctor_id_bpr'],
        'VSUB_DOC2'       => $rs->fields['cost_dr'],
        'REGPID'          => $rs->fields['regpid'],
        'BPID'            => $rs->fields['bpid'],
        'PID'             => $rs->fields['pid'],
        'VRM'             => $this->get_medical_record_id($rs->fields['pid']),
        'VREG'            => $this->get_admit_id($rs->fields['regpid']),
        'VBILL'           => $rs->fields['nama_kelas_perawatan'],//$rs->fields['bill_no'],
        // 'VPENJAMIN'       => ($rs->fields['ifirm_id'] == '') ? 'Pasien Pribadi' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']).$penjamin_tambahan,
        'VPENJAMIN'       => ($rs->fields['ifirm_name'] ?: 'Pasien Pribadi') .'<br>'. $rs->fields['penjamin_tambahan'],
        'VDOC_NAME'       => $rs->fields['doc_name'],
        'VNAME'           => $nama,
        'VSUB'            => $this->format_money($base, $subtot),
        'VSUB_DOC'        => $this->format_money($base, $rs->fields['cost_dr']),
        'VDRRS'           => $this->format_money($base, $rs->fields['subtot']),
        'VDRRS2'          => $rs->fields['subtot'],

        'VSUB_DOC2_REAL'  => $real_amount,
        'VDRRS2_REAL'     => $real_amount_gross,

        'VPAYMENT'        => $this->format_money($base, $payment),
      	'VTGLPAYAR'			  => $payment_date,
        'DISABLE'         => $dsb,
        'VPERCENT'        => $percent." %",
        'VTGLM'           => $dp->isodate2string($rs->fields['msk']),
        'VTGLK'           => $dp->isodate2string($rs->fields['klr']),
        'VBG'             => ($rs->fields['krl'] == '') ? '#FFFFCC' : '#F5F5F5',
        'IMG'             => $udah_lunas.$img,
        'VEDIT_DOKTER'    => $edit_doctor,
        'VRT'             => ($rs->fields['is_inpatient'] == 't') ? 'IP' : 'OP',
        'VPT'             => ($rs->fields['ifirm_id'] != '') ? 'C' : 'P',
        'VDPJP'           => $rs->fields['doc_name'],
        'VGUARANTOR'      => $rs->fields['guarantor'],
        'VQTY'            => $rs->fields['numcount'],
        'VREG_DATE'       => $rs->fields['msk'],
        'VDISCHARGED_DATE'=> $rs->fields['krl'],
        'VBILL_NO'        => $rs->fields['bill_no'],
        'VBILL_DATE'      => $rs->fields['bill_date'],
        'VITEM_DATE'      => $rs->fields['input_date'],
        'VITEM_CODE'      => $rs->fields['description'],
        'VNO_VISIT'       => $rs->fields['no_visit'],
        'VSELL_PRICE'     => $rs->fields['selling_amount'],
        'VCOST_DR_ORIG'   => $rs->fields['cost_dr_orig'],
        'VDISC'           => $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
        'VCOST_DR'        => $rs->fields['cost_dr'],
        'VTAX'            => $tax_rp = ($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
        'VCOST_DR2'       => ($rs->fields['cost_dr'] - $tax_rp),
        'VNOTE'           => str_replace("-.-", "", $rs->fields['note']).$rs->fields['note_kelas'],
        'VINACBG'         => floatval($rs->fields['inacbg']),
        /*'VJenisDiskon'    => $jenis_diskon,
        'VRealFeeDoctor'  => $vreal_fee_dokter,
        'VRealFeeDoctor2' => $this->format_money($base, $vreal_fee_dokter),*/
        'v_diskon'        => $fee_diskon,
        'VSisaFee'        => $vsisa,
        'VTOT_INACBG'     => $this->format_money($base, $rs->fields['inacbg']),
        'IDX'             => ($next_number == true) ? $idx : '',
        'VLINK'           => $link_detail,
        'CMD_DETAIL'      => $cmd_detail,
        'STYLE_DIAKUI'  => ($rs->fields['is_diakui'] == "yes") ? 'style="background: #c6ebc9;"' : '', //01/09/2020
				// jangan di disable, karena nanti tidak bisa di cancel
        //'DISABLE_TRANS'  => ($rs->fields['is_diakui'] == "yes") ? ($st == 2 ? '' : 'disabled') : '',
        'VAPDATE'       => $rs->fields['apdate'],
        'VAPDUEDATE'       => $rs->fields['apdate_due'],
				'VNOTIF_CAT'			=> ($rs->fields['ada_catatan'] > 0) ? '<span class="blink"></span>' : '',

        'IMG_VERIF'	  => $img_verif,
      ));

      $no++;
      $rstd->MoveFirst();

      if ($next_number == true)
        $idx++;

      $tpl->parseConcatDynamic('row');
	    $total_fee_dokter += $vreal_fee_dokter;
      $rs->MoveNext();
    }

    $tpl->Assign(array(
      'APDATE'                        => $base->getLang('AP Date'),
      'DUEDATE'                       => $base->getLang('Due Date'),
      'dnow1'                         => date('d-m-Y'),
      'dnow2'                         => date('d-m-Y'),
      'TGL1'                          => $dp->isodate2string($tgls['start']),
      'TGL2'                          => $dp->isodate2string($tgls['end']),
      'VDOKTER'                       => $rs->fields['nama'],
      'VTOTAL_FEE_DOKTER'             => $this->format_money($base,$total_fee_dokter),
      'D'                             => $tgls['d'],
      'M'                             => $tgls['m'],
      'Y'                             => $tgls['y'],
      'D2'                            => $tgls['d2'],
      'M2'                            => $tgls['m2'],
      'Y2'                            => $tgls['y2'],
      'DOC_ID'                        => $doctor_id,
      'DATA_BIAYA_PEMERIKSAAN_DOKTER' => $base->getLang('DATA BIAYA PEMERIKSAAN DOKTER'),
      'Nama_Dokter'                   => $base->getLang('nama dokter'),
      'No. RM'                        => $base->getLang('No. RM'),
      'Penjamin'                      => $base->getLang('Penjamin'),
      'Nama_Pasien'                   => $base->getLang('Nama Pasien'),
      'No.REG'                        => $base->getLang('No.REG'),
      'No.Bill'                       => $base->getLang('Kelas Perawatan'),
      'Bill_Date'                     => $base->getLang('Bill Date'),
      'Total_Biaya_Dokter'            => $base->getLang('Share Dokter'),
      'Biaya_Dokter_Dan_Rs'           => $base->getLang('GROSS'),
      'Status_Pembayaran'             => $base->getLang('Status Pembayaran Pasien'),
      'Bill_Total'                    => $base->getLang('Total Tagihan'),
      'Total_Payment'                 => $base->getLang('Total Pembayaran'),
      'Fungsi'                        => $base->getLang('Fungsi'),
      'Tanggal_Masuk'                 => $base->getLang('Tanggal Masuk'),
      'Tanggal_Keluar'                => $base->getLang('Tanggal Keluar'),
      'Cetak_Detail'                  => $base->getLang('Cetak detail'),
      'CANCEL_AP'                     => $base->getlang('Batalkan Akun Pembayaran'),
      'TipeDiskon'                    => $base->getlang('Tipe Potongan'),
      'JenisDiskon'                   => $base->getlang('Potongan (%)'),
      'RealFeeDoctor'                 => $base->getlang('Real Fee Doctor'),
      'Total_INACBG'                  => $base->getlang('Total Inacbg'),
      'ST'                            => $st,
      'JUM_BPID'                      => $no,
      'VSUBTOTAL'                     => $this->format_money($base, $tot),
      'VSUBTOTAL_INACBG'              => $this->format_money($base, $tot3),
      'VSUBPAYMENT'                   => $this->format_money($base, $tot2),
      'VDOC_TOTAL'                    => $this->format_money($base, $tot_doc),
      'VDOCRS_TOTAL'                  => $this->format_money($base, $totdocrs),
      'DOC_ID'                        => $doctor_id,
      'ST'                            => $st,
      'BELUM_DIBUAT_AP'               => $base->getLang('Belum dibuat akun pembayaran'),
      'SUDAH_DIBUAT_AP'               => $base->getLang('Sudah dibuat akun pembayaran'),
      'CREATE_AP'                     => $base->getLang('Buat Akun Pembayaran'),
      'VCOUNTDATA'                    => $no,
      'SID'                           => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  // Iwenk 25-09-2007
  function sub_create_ap_doctor_fee ($base) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $ok = true;

    $doctor_id = $this->get_var('doctor_id', -909090);
    $apdate = $this->get_var('apdate', date('d-m-Y'));
    $apdate_due = $this->get_var('apdate_due', date('d-m-Y'));

    if ($this->P['bpid'] != "") {
      foreach ($this->P['bpid'] as $data => $row) {
        $this->P['pid'][$data] = $doctor_id;

        //cek dulu bill id utk dokter itu dah ada belum
        $sql = "SELECT bpid FROM ap_medical_service WHERE bpid = $data AND pid = ".intval($doctor_id);
        $rs_ap = $base->dbQuery($sql);

        $ap_created = $rs_ap->fields['bpid'];

        if ($ap_created == '')
        {
			    $base->db->beginTrans();
			
          $sql = "UPDATE bill_patient_payment SET is_payble = 't' WHERE bpid = ".$data;
          if ($ok) $ok = $base->dbQuery($sql);

          $amount = $this->P['amount'][$data];
         
          // pau: cari tax rate
          $tax_rate = $base->dbGetOne("SELECT tax_rate FROM emp a, person b WHERE a.pid = b.pid AND b.is_doctor = 't' AND a.pid = ".$this->P['pid'][$data]);
          if ($tax_rate == '') $tax_rate = 0;

          $pph = $amount * $tax_rate;
          $paid = $amount - $pph;

          $record['bpid']                 = $data;
          $record['pph_doc']              = $pph;
          $record['pid']                  = $this->P['pid'][$data];
          $record['amount']               = $amount;
          $record['amount_gross']         = $this->P['amount_gross'][$data];
          $record['create_id']            = $_SESSION['userdata']->pid;
          $record['apdate']               = $apdate;
          $record['apdate_due']           = $apdate_due;
          $record['noreg']                = $this->P['noreg'][$data];
          $record['bpjs_inacbg']          = $this->P['inacbg'][$data];
          $record['amount_real']          = $this->P['amount_real'][$data];
          $record['amount_gross_real']    = $this->P['amount_gross_real'][$data];

          #$this->myprint_r($record);

          $sql = "SELECT * FROM ap_medical_service WHERE 1 = 2";
          $rs = $base->dbQuery($sql);
          $sql = $base->db->getInsertSQL($rs, $record);
          $base->dbQuery($sql);
		  
          if ($base->db->debug)
            $base->db->rollbackTrans();
          else
            $base->db->commitTrans();
        }
      }

      if ($base->db->debug) die('DEBUG');

      die("<script language='javascript'>alert('Data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
    } else
      die("<script language='javascript'>alert('No data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
  } /*}}}*/

  function sub_list_unbilled_one_new($base)/*{{{*/
  {
   	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
  		set_time_limit(0);
  	
  	  $is_excel = $this->get_var('is_excel');
      $paystat = $this->get_var('paystat');
  		#$base->db->debug = true;
    	$nrs = $this->_get_nurse($base);
    	if($nrs['nurse']=='no'){
    	   #$tpl = $base->_get_tpl('doctor_payment_list_one.html');
		     if ($this->get_var('is_excel') == 1 && $base->db->debug==false) 
			       $tpl = $base->_get_tpl('doctor_payment_umum_excel.html');
		     else
            $tpl = $base->_get_tpl('doctor_payment_umum.html');
			     // $tpl = $base->_get_tpl('doctor_payment_umum_aa.html');
	    }else{
		      $tpl = $base->_get_tpl('nurse_payment_list_one.html');
      }
	
	//echo $nrs['nurse'];
	$doctor_id = @intval($this->get_var('doctor_id'));	
	$st = @intval($this->get_var('st'));	
	$id_penjamin = $this->get_var('id_penjamin');
  $paypas = $this->get_var('paypas');
	
	/************************PRINT TO EXCEL************************/
	if ($this->get_var('is_excel') == 1 && $base->db->debug==false) 
	{
		$filename = ($doctor_id!='')?str_replace(" ","_",trim($this->_get_doctor_name($base,$doctor_id))):'ALL_DOCTORS';
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename='.$filename.'.xls');
		//$tpl = $base->_get_tpl('doctor_payment_umum_xls.html');
    $tpl->defineDynamicBlock(array('xls'));
    $tpl->Assign('xls','');
  	}
	/************************PRINT TO EXCEL************************/
	
	$tpl->defineDynamicBlock('row');
	
// ----------- TEMPORARY BY pass by dadan -------------//
/*    	if ($doctor_id == 0){    		
      		$this->Q['doctor_id'] = '';
      		$this->P['doctor_id'] = '';
      		return sub_list_detail_unbilled_all($base);
    	}
    	
    	$sql = "SELECT nama FROM {$nrs['sql']} WHERE pid='$doctor_id'";
    	$rs = $base->dbquery($sql);
    	if ($rs->EOF){    		
      		$this->Q['doctor_id'] = '';
      		$this->P['doctor_id'] = '';
      		return sub_list_detail_unbilled_all($base);
    	}
*/
       $sql_tipe_diskon = " SELECT (value::numeric*100)::integer,(value::numeric*100)::integer as vid FROM bpjs_percen_fee_doctor order by id";
       $rs_tipe_diskon  =& $base->dbQuery($sql_tipe_diskon); 

    	$tgls = $this->_get_date_param($base);
    	$dp = new dateparse;
		
		$print_xls = '<input type="button" value="Print to Excel" class="buttons" onClick="popFullScreen(\'print_no_style.php?mod=keuangan_dpay_popup&cmd=list_unbilled_one&dolist=yes&d='.$tgls['d'].'&m='.$tgls['m'].'&y='.$tgls['y'].'&d2='.$tgls['d2'].'&m2='.$tgls['m2'].'&y2='.$tgls['y2'].'&doctor_id='.$doctor_id.'&st='.$st.'&is_excel=2\');">';
    	$tpl->assign(array(
		      'APDATE'	=>	$base->getLang('AP Date'),
		      'DUEDATE'	=>	$base->getLang('Due Date'),
		      'dnow1'		=>	date('d-m-Y'),
		      'dnow2'		=>	date('d-m-Y'),
      		'TGL1' => $dp->isodate2string($tgls['start']),
      		'TGL2' => $dp->isodate2string($tgls['end']),
      		'VDOKTER' => $rs->fields['nama'],
		      'D'      => $tgls['d'],
      		'M'      => $tgls['m'],
      		'Y'      => $tgls['y'],
      		'D2'     => $tgls['d2'],
      		'M2'     => $tgls['m2'],
      		'Y2'     => $tgls['y2'],
      		'DOC_ID' => $doctor_id,
			'PRINT_XLS'	=> ($_SESSION['userdata']->is_admin=='t')?$print_xls:'',
      		'SID'    => MYSID,
	  	'DATA_BIAYA_PEMERIKSAAN_DOKTER'=>$base->getLang('DATA BIAYA PEMERIKSAAN DOKTER'),
	  	'Nama_Dokter'=>$base->getLang('nama dokter'),
	  	'No. RM'=>$base->getLang('No. RM'),
			'Penjamin'=>$base->getLang('Penjamin'),
	  	'Nama_Pasien'=>$base->getLang('Nama Pasien'),
	  	'No.REG'=>$base->getLang('No.REG'),
	  	'No.Bill'=>$base->getLang('No.Bill'),
		'Bill_Date'=>$base->getLang('Bill Date'),
	  	'Total_Biaya_Dokter'=>$base->getLang('Share Dokter'),
	  	'Biaya_Dokter_Dan_Rs'=>$base->getLang('GROSS'),
	  	'Status_Pembayaran'=>$base->getLang('Status Pembayaran Pasien'),
	  	'Bill_Total'=>$base->getLang('Total Tagihan'),
	  	'Total_Payment'=>$base->getLang('Total Pembayaran'),
	  	'Fungsi'=>$base->getLang('Fungsi'),
	  	'Tanggal_Masuk'=>$base->getLang('Tanggal Masuk'),
	  	'Tanggal_Keluar'=>$base->getLang('Tanggal Keluar'),
	  	'Cetak_Detail'=>$base->getLang('Cetak detail'),
      'CANCEL_AP' => $base->getlang('Batalkan Akun Pembayaran'),
      'TipeDiskon' => $base->getlang('Tipe Diskon ( % )'),
      'RealFeeDoctor' => $base->getlang('Real Fee Doctor'),
      'Total_INACBG' => $base->getlang('Total Inacbg'),
    	));

    /* LUKI 2010-07-21: ga kepake
    	//total    
    	$sql = "SELECT	SUM(a.amount) AS subtot
	    	FROM v_doctor_unbilled_braw_2 a,regpatient c,person d
            	WHERE a.regpid=c.regpid AND c.pid=d.pid 
            	--AND date(a.discharge_date) >= '{$tgls['start']}' 
            	AND date(a.discharge_date) <= '{$tgls['end']}' ";
	    $sql .= ($doctor_id!='')? "	AND a.real_doctor_id = '{$doctor_id}'":"";
    	$alltot = $base->dbGetOne($sql);
    	
    	if($alltot == ''){
	    	$sql = "SELECT SUM(subtot) as subtot FROM(
			SELECT CASE WHEN (c.is_malam = 't') THEN(
	           		round(((e.doctor_share_k_m/100)*((100 - e.hospital_share_m)/100)*e.tdkprice),-2)
	         	)
	         	ELSE(
	           		round(((e.doctor_share_k/100)*((100 - e.hospital_share)/100)*e.tdkprice),-2)
	         	)
	         	END as subtot
			FROM v_doctor_unbilled_braw_2 a, patient_tindakan b
	     		LEFT JOIN regpatient c ON (b.regpid=c.regpid)
	     		LEFT JOIN person d ON (c.pid=d.pid)
	     		LEFT JOIN poly_tdk_list e ON (b.ptiid=e.ptiid)
			WHERE a.bill_id=b.ptid
	      		--AND date(a.discharge_date) >= '{$tgls['start']}'
	      		AND date(a.discharge_date) <= '{$tgls['end']}'";
	      	$sql .= ($doctor_id!='')? "	AND b.doctor_id_k = '{$doctor_id}'" : "";
			$sql .="ORDER BY a.regpid
			) as y
		";	
		$alltot = $base->dbGetOne($sql);
	}
  */
    
	
	// New SQL iwenk	and was edited by rio@labs.karet.org [Thu Sep 27 19:39:18 WIT 2007] : untuk mempersingkat dan 
  	// penambahan kondisi (...AND bpid IN (SELECT bpid FROM v_doctor_unbilled_braw v WHERE v.real_doctor_id ='{$doctor_id}') 
  if($st==0){
    	$addsql="";
    	$table="";
  }
  elseif($st==1){
    	$addsql="AND a.bpid NOT IN (SELECT DISTINCT f.bpid FROM ap_medical_service f WHERE f.bpid IS NOT NULL AND f.pid = $doctor_id)";
    	$table="";
  }
  else{
    	#$addsql="AND a.bpid=f.bpid AND f.pid=$doctor_id";
		$addsql="AND (SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid='$doctor_id' LIMIT 1) IS NOT NULL";
    	#$table=",ap_medical_service f";
		$table="";
  }
  
  if($this->get_var('is_inpatient')=='f')
  	$addsql .= " and c.is_inpatient='f'";
  elseif($this->get_var('is_inpatient')=='t')
  	$addsql .= " and c.is_inpatient='t'";

  /*if($id_penjamin!=''){
    if($id_penjamin == 1){
      $addsql .= " AND c.ifirm_id IS NULL ";
    }else if($id_penjamin==2){
      $addsql .= " AND c.ifirm_id = 6728 ";
    }else if ($id_penjamin==3) {
      $addsql .= " AND c.ifirm_id <> 6728 AND c.ifirm_id NOTNULL";
    }
  }*/

  $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
  if ($id_penjamin == 1)
    $addsql .= " AND COALESCE(c.ifirm_id, 0) = 0";
  elseif ($id_penjamin == 2)
    $addsql .= " AND c.ifirm_id = $ifirm_bpjs";
  elseif ($id_penjamin == 3)
    $addsql .= " AND COALESCE(c.ifirm_id, 0) <> 0 AND c.ifirm_id <> $ifirm_bpjs";

  if ($paypas == 'lunas')
    $addsql .= " AND (SELECT (CASE WHEN (a.bill + a.ar) != 0 AND a.tot_bill != 0 THEN
                      100 * ((a.bill + a.ar) / a.tot_bill)
                    ELSE
                      0
                    END) AS percent
                  FROM (SELECT COALESCE((SELECT SUM(amount) FROM bill_patient_payment WHERE bpid = a.bpid AND pay_type <> 3), 0) AS bill, 
                    COALESCE((SELECT dp_reversed FROM gl_ar_ap_jo WHERE bpid = a.bpid), 0) AS ar,
                    COALESCE((SELECT SUM(total_amount + total_discount) FROM bill_patient WHERE bpid = a.bpid), 0) AS tot_bill) a) = 100";
  elseif ($paypas == 'belum_lunas')
    $addsql .= " AND (SELECT (CASE WHEN (a.bill + a.ar) != 0 AND a.tot_bill != 0 THEN
                      100 * ((a.bill + a.ar) / a.tot_bill)
                    ELSE
                      0
                    END) AS percent
                  FROM (SELECT COALESCE((SELECT SUM(amount) FROM bill_patient_payment WHERE bpid = a.bpid AND pay_type <> 3), 0) AS bill, 
                    COALESCE((SELECT dp_reversed FROM gl_ar_ap_jo WHERE bpid = a.bpid), 0) AS ar,
                    COALESCE((SELECT SUM(total_amount + total_discount) FROM bill_patient WHERE bpid = a.bpid), 0) AS tot_bill) a) != 100";

  if ($paystat == 'paid')
    $addsql .= " AND z.amount_paid != 0 AND z.amount_paid >= z.amount";
  elseif ($paystat == 'not_paid')
    $addsql .= " AND (z.amount_paid = 0 OR z.amount_paid < z.amount)";

  $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
	
	$tpl->assign('ST',$st);
	//SQL for braw, by dadan : 2008-01-08
  // Semua doctor's fee ditampilkan untuk pasien yg sudah discharged, kecuali untuk dept. REHAB MEDIK (curr_dept_nr=23)
  	$sql = "SELECT a.ifirm_id,
                   a.regpid,
                   a.bpid, h.bill_no,
			             DATE(h.bill_date) as bill_date,
                   --SUM(a.numcount) AS numcount,
                   SUM(a.potongan) AS potongan,
                   SUM(a.cost_dr) AS cost_dr,
                   --SUM(a.amount) AS subtot,
                   SUM(CASE WHEN a.is_gross_net = 't' THEN
			  		                   coalesce(cost_dr,0)
				                    ELSE
			  		                   coalesce(cost_dr,0)+coalesce(cost_jp,0)+coalesce(cost_other,0)+coalesce(sales_rs,0) - coalesce(sales_bahp,0) - coalesce(cost_jp,0) - coalesce(cost_other,0) 
				                END) AS subtot,
                   myconcats(d.name_real,d.name_marga) as nama,
                   d.pid,
                   date(c.reg_date) as msk,
                   date(c.discharge_date) as krl,
                   COALESCE(a.doctor_id,c.doctor_id) AS doctor_id_bpr
			             --,a.doctor_id AS doctor_id_bpr
			             ,get_doctor_name(c.doctor_id) as doc_name
			             ,c.ifirm_id
			             ,c.is_inpatient, z.amount, z.amount_paid
                   ---,COALESCE((select round(tarif_cbg) from history_cbg where regpid=a.regpid),0) as inacbg 
                   --, COALESCE(fn_bpjs_total_inacbg(a.regpid,a.bpid),0) as inacbg
                   , (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0) ELSE 0 END) AS inacbg
                   ---,((CASE WHEN c.ifirm_id= 6911 THEN h.total_discount ELSE 0 END)+COALESCE((SELECT SUM(aa.amount) FROM bill_patient_payment aa WHERE aa.bpid=a.bpid AND aa.pay_type=3 AND COALESCE(aa.ifirm_id,c.ifirm_id)= 6911),0)-COALESCE((SELECT SUM(aaa.debet) FROM cashbank_inoutdetail aaa,cashbank_inout bbb WHERE aaa.cbiid=bbb.cbiid AND bbb.cbitype=5 AND bbb.ref_id=a.bpid),0)) AS total_bill
                   , fn_bpjs_firm_total_bill(c.ifirm_id,h.total_discount,a.bpid) as total_bill
                   , (( case when (a.ifirm_id IN (select unnest(string_to_array(data,',')::integer[]) from configs_rs where confname='ifirm_jaspel_bpjs') AND c.is_inpatient is TRUE AND fn_bpjs_total_inacbg(a.regpid,a.bpid)=0 ) THEN NULL
                          --when (a.ifirm_id IN (select unnest(string_to_array(data,',')::integer[]) from configs_rs where confname='ifirm_jaspel_bpjs') AND c.is_inpatient is TRUE AND fn_bpjs_total_inacbg(a.regpid,a.bpid)>0 AND fn_bpjs_total_inacbg(a.regpid,a.bpid)> fn_bpjs_firm_total_bill(c.ifirm_id,h.total_discount,a.bpid)) THEN 1::varchar 
                          when (a.ifirm_id IN (select unnest(string_to_array(data,',')::integer[]) from configs_rs where confname='ifirm_jaspel_bpjs') AND c.is_inpatient is TRUE AND (fn_bpjs_total_inacbg(a.regpid,a.bpid)>0 AND fn_bpjs_total_inacbg(a.regpid,a.bpid)> fn_bpjs_firm_total_bill(c.ifirm_id,h.total_discount,a.bpid) OR fn_bpjs_class_jaminan(a.regpid) = 't')) THEN 1::varchar 
                          when (a.ifirm_id IN (select unnest(string_to_array(data,',')::integer[]) from configs_rs where confname='ifirm_jaspel_bpjs') AND c.is_inpatient is TRUE AND fn_bpjs_total_inacbg(a.regpid,a.bpid)>0 AND fn_bpjs_total_inacbg(a.regpid,a.bpid)< fn_bpjs_firm_total_bill(c.ifirm_id,h.total_discount,a.bpid)) THEN fn_bpjs_percen_fee(a.bpid,a.regpid,a.ifirm_id,c.is_inpatient::VARCHAR)::varchar 
                          END)::numeric*100)::integer as tipe_diskon
                    , Z.bpjs_percent_amount
            FROM bill_patient_row a
            LEFT JOIN ap_medical_service z ON (z.bpid=a.bpid AND z.pid={$doctor_id}),
            regpatient c,person d, bill_patient h ".$table."
/*            
            		,(SELECT DISTINCT v.bpid,v.real_doctor_id FROM v_doctor_unbilled_braw_2 v, bill_patient x
										WHERE 	x.bpid=v.bpid
											    AND date(x.bill_date) <= '".$tgls['end']."'
												AND date(x.bill_date) >= '".$tgls['start']."'
												--(CASE WHEN v.current_dept_nr<>23 THEN date(v.discharge_date) <= '".$tgls['end']."' ELSE 1=1 END)  
										";
				$sql .= ($doctor_id!='')? " AND v.real_doctor_id ='".$doctor_id."' ":"";
				$sql .= "					)v
*/        
					WHERE a.bpid IS NOT NULL
					  AND a.cost_dr <> 0
					  AND a.regpid=c.regpid
					  AND c.pid=d.pid 
					  ".$addsql."
					  --AND a.bphid=g.bphid
					  --AND c.doctor_id=e.pid
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
                                       (
                                        --SELECT dd.tester_id
					SELECT (CASE WHEN a.title='operator' THEN cc.doc_op ELSE dd.tester_id END) AS tester_id
                                        FROM radiologi_order cc, radiologi_order_mst dd
                                        WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                       )
                                  ELSE
                                      (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
                                               OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))
											   ";
			$sql .= "--AND (CASE WHEN c.current_dept_nr<>23 THEN date(c.discharge_date) <= '".$tgls['end']."' ELSE 1=1 END)
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  -- AND a.bpid=v.bpid
					  AND a.bpid=h.bpid AND COALESCE(a.doctor_id,c.doctor_id)='".$doctor_id."'
						";
      #$sql .= ($paystat == 'paid') ? " AND z.amount_paid >= z.amount " : (($paystat == 'not_paid') ? " AND z.amount_paid < z.amount ": "");
	    $sql .= "	GROUP BY a.ifirm_id,a.bpid,h.bill_date,a.regpid,nama,d.pid,msk,krl,c.doctor_id,doctor_id_bpr,c.ifirm_id,c.is_inpatient, z.amount, z.amount_paid, h.bill_no,h.total_discount  , Z.bpjs_percent_amount ---,a.bphid
            	ORDER BY h.bill_date
    			";
	/********************************************************************************************/

	//echo '<pre>'.$sql.'</pre>';//RIO
  /*
	if($is_excel==1)
	{
		//SQL for braw, by dadan : 2008-01-08
		$sql = "SELECT
					  a.regpid,
					  a.bpid,
					  a.bphid,
					  a.potongan::INTEGER,
					  a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
					       ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER
					  ,(CASE WHEN a.bill_type='d' THEN ROUND(((a.cost_dr/a.amount) * a.real_amount)-a.cost_dr)
                             WHEN a.bill_type='f' THEN a.discount
                             ELSE 0 END)::INTEGER AS discount
					  ,(a.amount + a.potongan)::INTEGER AS selling_amount
					  ,a.numcount::INTEGER,
					  myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,
					  date(c.reg_date) as msk,
					  date(c.discharge_date) as krl,
					  c.doctor_id,
					  a.doctor_id AS doctor_id_bpr,
					  get_doctor_name(CASE WHEN (a.bphid = 5) THEN
                                       (
                                        SELECT dd.tester_id
                                        FROM radiologi_order cc, radiologi_order_mst dd
                                        WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                       )
                                  ELSE
                                      (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  END) as doc_name,
					  g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time
					  --,(SELECT x.bill_no FROM bill_patient x WHERE x.bpid=a.bpid) AS bill_no
					  ,h.bill_no
					  ,(SELECT DATE(x.bill_date) FROM bill_patient x WHERE x.bpid=a.bpid) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
					        WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
                            ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
                             ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
                             END ) AS doc_tax_rate
					  ,(SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid=$doctor_id LIMIT 1) AS amsid
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
					        ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h ".$table."
					WHERE
					  a.bpid IS NOT NULL
					  AND a.cost_dr > 0
					  AND a.regpid=c.regpid
					  AND c.pid=d.pid 
					  ".$addsql."
					  AND a.bphid=g.bphid
					  --AND v.real_doctor_id=e.pid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
                                       (
                                        SELECT dd.tester_id
                                        FROM radiologi_order cc, radiologi_order_mst dd
                                        WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                       )
                                  ELSE
                                      (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
                                               OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
									
				$sql .= "--AND (CASE WHEN c.current_dept_nr<>23 THEN date(c.discharge_date) <= '".$tgls['end']."' ELSE 1=1 END) 
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  -- AND a.bpid=v.bpid
					  AND a.bpid=h.bpid
							ORDER BY amsid,bill_date,a.regpid
						";
	}
  */

/*	echo '<pre>';
	echo $sql;
	echo '</pre>';*/

    $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);

	#die();
    if($is_excel!=1)
    {
        $p = new TeraNavbar($base);
        $base->kcfg['maxnum'] = 1000;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++){
            $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }
    else
        $rs = $base->dbquery($sql);
    
      if ($rs->EOF)
      {
        $tpl->assign('row','');
      }
      $no = 1;
    	$tot = 0;  
      $print_osf = false;
      $totdocrs = 0;
      #$idx = -1;
      $idx = 0;
      //Untuk nyari total tagihan pasien
    	while (!$rs->EOF)
      {    		
        //$subtot=$base->dbGetOne("SELECT SUM(real_amount) FROM bill_patient_row WHERE bpid={$rs->fields['bpid']}");
        $subtot=$base->dbGetOne("SELECT SUM(total_amount+total_discount) FROM bill_patient WHERE bpid={$rs->fields['bpid']}");
    		
			  $udah_lunas = "";
    		if($rs->fields['bpid']!=""){
  				//original
      		//$sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$rs->fields['bpid'];
  				//$payment = $base->dbGetOne($sql);
      			
  				//nirwan okt 08 ubah hanya pembayaran diluar asuransi = 3 dan perusahaan = 4
      		$sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$rs->fields['bpid'] . " and a.pay_type<>3";
  				$payment = $base->dbGetOne($sql);
  				
  				//nirwan okt 2008 ditambah dengan pembayaran dari AR
  				$sql = "SELECT dp_reversed FROM gl_ar_ap_jo WHERE bpid=".$rs->fields['bpid'];
  				$payment = $payment + $base->dbGetOne($sql);
  				
  				$sql2 = "SELECT bpid,amount,amount_paid FROM ap_medical_service WHERE bpid=".$rs->fields['bpid']." AND pid=". intval($doctor_id);
  				$rs_ap = $base->dbQuery($sql2);
      		$ap_created = $rs_ap->fields['bpid'];
    		}
    		else{
    			$payment = "0";
    			$ap_created = "";
    		}    			
			
    		if($rs->fields['pid']=='0'){
      		$nama=$this->_get_patient_bebas_name($base,$rs->fields['regpid']);
      	}
    		else{
      		$nama=$rs->fields['nama'];
      	}  
      		
			/*-------CEK DOKTER-------*/
/*			$sqldoc = "SELECT b.nama FROM ap_medical_service a,list_dokter b WHERE a.pid=b.pid AND bpid=".$rs->fields['bpid'];
			$thedoc = $base->dbGetOne($sqldoc);
			$nama .= "<br>[".$thedoc."]";
*/			/*-------CEK DOKTER-------*/
			
			
      		//echo $ap_created;
	      	if($ap_created!=""){
	      		$img = "<img src='images/ceklist.gif' alt='".$base->getLang('Sudah dibuat AP')."' />";	      		
	      		$dsb = "disabled";
						$udah_lunas = ($rs_ap->fields['amount_paid'] != 0 && $rs_ap->fields['amount_paid'] >= $rs_ap->fields['amount']) ? 'Paid' : 'Not Paid';
			       $edit_doctor = "";
	      	}
	      	else{
	      		$img = "<img src='images/icon/warn.gif' alt='".$base->getLang('Belum dibuat AP')."' />";
	      		$dsb = "";
			      $edit_doctor = "<img src='images/patient_report.gif' style='cursor: pointer;' onclick='NewWindow(\"?mod=keuangan_dpay_popup&cmd=popup_edit_doctor&bpid=".$rs->fields['bpid']."&regpid=".$rs->fields['regpid']."&doctor_id=".$rs->fields['doctor_id_bpr']."&pid=".$rs->fields['pid']."\",\"Edit Doctor\",1020,500,\"yes\");' title='Edit Dokter' />";
	      	}
      		  $ap_created="";
      		
          if($payment)// Cek dulu didalam database, kalau sama sekali belum ada pembayaran, return nya NULL, harus di handle.
          {
      		  //if($payment!=0 && $rs->fields['subtot']!=0)
      			 // $percent2 = ($payment/$rs->fields['subtot']);
      		  if($payment!=0 && $subtot!=0)
      			  $percent2 = ($payment/$subtot);
          }
          else
          {
            $percent2=0;
          }
        //echo "<br>payment :".$payment."persen: ".$percent2;
      		$percent=round((100*$percent2),2);
      		//$tot += @floatval($rs->fields['subtot']);
      		$tot += @floatval($subtot);
          $tot2 += @floatval($payment);
      		$tot3 += @floatval($rs->fields['inacbg']);
          $tot_doc +=@floatval($rs->fields['cost_dr']);
          $totdocrs +=@floatval($rs->fields['subtot']);
    		  $osfee = '';
    		  if($rs->fields['amsid']=='' && $print_osf==false)
    		  {
    		  	$osfee = '	<tr valign="top"><td colspan="19">&nbsp;</td></tr>
    						<tr valign="top">
    						  <td colspan="19">OUTSTANDING FEE</td>
    						</tr>';
    			   $print_osf = true;
    		  }
          $v_tipe_diskon = ($rs->fields['bpjs_percent_amount']=='')?$rs->fields['tipe_diskon']:$rs->fields['bpjs_percent_amount'] ;
          $vreal_fee_dokter = (($rs->fields['cost_dr']*$v_tipe_diskon)/100);
          $vsisa  =  $rs->fields['cost_dr'] - (($rs->fields['cost_dr']*$v_tipe_diskon)/100) ;

	  if ($rs->fields['ifirm_id'] == '')
            $link_detail = 'print.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&printable=notyet&tipe=a&dijamin=false&'.MYSID;
          else {
            $ins_pay_type = $base->dbGetone("SELECT ins_pay_type FROM regpatient WHERE regpid = ".$rs->fields['regpid']);
            $tipe = $ins_pay_type == 1 ? 'a&ins_pay_type=1' : 'b';

            $link_detail = 'print.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&printable=yes&detail=yes&tipe='.$tipe.'&dijamin=true&'.MYSID;
          }

      		$tpl->assignDynamic('row', array(
				    'OUTSTANDINGFEE'	=> $osfee,
				    'VNO'	            => $no,
        		'D'               => $tgls['d'],
        		'M'               => $tgls['m'],
		        'Y'               => $tgls['y'],
		        'D2'              => $tgls['d2'],
		        'M2'              => $tgls['m2'],
		        'Y2'              => $tgls['y2'],
		        'DOC_ID'          => $rs->fields['doctor_id_bpr'],
		        'VSUB_DOC2'       => $rs->fields['cost_dr'],
		        'SID'             => MYSID,
		        'REGPID'          => $rs->fields['regpid'],
		        'BPID'            => $rs->fields['bpid'],
		        'PID'             => $rs->fields['pid'],
		        'VRM'             => $this->get_medical_record_id($rs->fields['pid']),
		        'VREG'            => $this->get_admit_id($rs->fields['regpid']),
		        'VBILL'           => $rs->fields['bill_no'],
						'VPENJAMIN'       => ($rs->fields['ifirm_id']=='')? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
				    'VDOC_NAME'	      => $rs->fields['doc_name'],
		        'VNAME'           => $nama,
		        //'VSUB' 	 => $this->format_money($base,$rs->fields['subtot']),
			      'VSUB' 	          => ($this->get_var('is_excel') == 1) ? $subtot : $this->format_money($base,$subtot),
		        'VSUB_DOC'        => ($this->get_var('is_excel') == 1) ? $rs->fields['cost_dr'] : $this->format_money($base,$rs->fields['cost_dr']),
		        'VDRRS'           => ($this->get_var('is_excel') == 1) ? $rs->fields['subtot'] : $this->format_money($base,$rs->fields['subtot']),
            'VDRRS2'          => $rs->fields['subtot'],
		        'VPAYMENT'        => ($this->get_var('is_excel') == 1) ? $payment : $this->format_money($base,$payment), 
		        'DISABLE'         => $dsb,
		        'VPERCENT'        => $percent." %",
			      'VTGLM'	          => $dp->isodate2string($rs->fields['msk']),
			      'VTGLK'	          => $dp->isodate2string($rs->fields['klr']),
			      'VBG'	            => ($rs->fields['krl']=='')?'#FFFFCC':'#F5F5F5',
			      'IMG'	            => $udah_lunas.$img,
			      'VEDIT_DOKTER'    => $edit_doctor,
				    'VRT'			        => ($rs->fields['is_inpatient']=='t')?'IP':'OP',
				    #'VPT'			        => ($rs->fields['ifirm_id']!='')?'C':'P',
				    'VDPJP'           => $rs->fields['doc_name'],
				    'VGUARANTOR'	    => $rs->fields['guarantor'],
				    'VQTY'		        => $rs->fields['numcount'],
				    'VREG_DATE'	      => $rs->fields['msk'],
				    'VDISCHARGED_DATE'=> $rs->fields['krl'],
				    'VBILL_NO'	      => $rs->fields['bill_no'],
				    'VBILL_DATE'	    => $rs->fields['bill_date'],
				    'VITEM_DATE'	    => $rs->fields['input_date'],
				    'VITEM_CODE'	    => $rs->fields['description'],
				    'VNO_VISIT'	      => $rs->fields['no_visit'],
				    'VSELL_PRICE'	    => $rs->fields['selling_amount'],
				    'VCOST_DR_ORIG'		=> $rs->fields['cost_dr_orig'],
				    'VDISC'		        => $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				    'VCOST_DR'	      => $rs->fields['cost_dr'],
				    'VTAX'		        => $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				    'VCOST_DR2'	      => ($rs->fields['cost_dr'] - $tax_rp),
				    'VNOTE'		        => str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
            // 'VTipeDiskon'  => ($rs->fields['ifirm_id']=='' && $rs->fields['ifirm_id']!=6911)? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
            'VTipeDiskon'     => ($rs->fields['ifirm_id']!='' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs) && $rs->fields['is_inpatient']=='t')? $rs_tipe_diskon->getMenu2('tipe_diskon', ($rs->fields['bpjs_percent_amount']=='')?$rs->fields['tipe_diskon']:$rs->fields['bpjs_percent_amount'], true,false, 0, 'class="tipe_disc" id="tipe_diskon_'.$idx.'" data-gross="'.$rs->fields['cost_dr'].'" data-real-fee="'.$vreal_fee_dokter.'" data-sisa="'.$vsisa.'" data-bpid="'.$rs->fields['bpid'].'" data-no="'.$no.'" '):'',
            #'DISABLE_TRANS'   => ( $rs->fields['bpjs_percent_amount']!='' && $rs_ap->fields['amount_paid'] >= $rs_ap->fields['amount']) ? 'disabled' : '',
            'VRealFeeDoctor'  => ($rs->fields['ifirm_id']!='' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs) && $rs->fields['is_inpatient']=='t')? $vreal_fee_dokter:'',
            'v_diskon'        => ($rs->fields['ifirm_id']!='' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs) && $rs->fields['is_inpatient']=='t')? $rs->fields['tipe_diskon']:0,
            'VSisaFee'        => ($rs->fields['ifirm_id']!='' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs) && $rs->fields['is_inpatient']=='t' && $rs->fields['tipe_diskon']!='')?$vsisa:0,
            'VTOT_INACBG'     => ($this->get_var('is_excel') == 1) ?$rs->fields['inacbg']: $this->format_money($base,$rs->fields['inacbg']),
		        'IDX'             => $idx,
			'VLINK'           => $link_detail,
          ));
		      $tpl->parseConcatDynamic('row');
          $rs_tipe_diskon->moveFirst();
		      $rs->moveNext();
          $no++;
          if($rs->fields['ifirm_id']!='' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs) && $rs->fields['is_inpatient']=='t')
            $idx++;
		      
    	}
//die("HUHUY".$st);
	$tpl->Assign(array(
          'JUM_BPID'	    => $no,
          'VSUBTOTAL'     => ($this->get_var('is_excel') == 1) ? $tot : $this->format_money($base,$tot), 
          'VSUBTOTAL_INACBG'   => ($this->get_var('is_excel') == 1) ? $tot : $this->format_money($base,$tot3),
          'VSUBPAYMENT'   => ($this->get_var('is_excel') == 1) ? $tot : $this->format_money($base,$tot2),
          'VDOC_TOTAL'    => ($this->get_var('is_excel') == 1) ? $tot_doc : $this->format_money($base,$tot_doc),
          'VDOCRS_TOTAL'  => ($this->get_var('is_excel') == 1) ? $totdocrs : $this->format_money($base,$totdocrs),
          //'VTOTAL'    => $this->format_money($base,$alltot),
          'DOC_ID'        => $doctor_id,
          'ST'            => $st,
          'SID'           => MYSID,
          'BELUM_DIBUAT_AP'=>$base->getLang('Belum dibuat akun pembayaran'),
          'SUDAH_DIBUAT_AP'=>$base->getLang('Sudah dibuat akun pembayaran'),
          'CREATE_AP'=>$base->getLang('Buat Akun Pembayaran'),
          'VCOUNTDATA'		=>	$no,
    	));    
    	$this->tpl = $tpl;
  }/*}}}*/

  function sub_list_payment_detail($base)/*{{{*/
  {
    	//$base->db->debug = true;
      $nrs = $this->_get_nurse($base);	
    	if($nrs['nurse']=='no')
      {
          $tpl = $base->_get_tpl('doctor_payment_list_detail.html');
      }
      else
      {
          $tpl = $base->_get_tpl('nurse_payment_list_detail.html');
      }
    	
      $tpl->defineDynamicBlock('row');

    	$tgls       = $this->_get_date_param($base);
      $billid     = $this->get_var('billid');
    	$doctor_id  = @intval($this->get_var('doctor_id'));
      $regpid     = $this->get_var('regpid');
      $pid       = @intval($this->get_var('pid'));

      if(($regpid=='' || $pid_new =='') && $billid > 0) 
      {
        $sql_reg = "SELECT b.regpid, b.pid FROM bill_patient a, regpatient b WHERE a.regpid = b.regpid AND a.bpid = ".$billid;
        $rs_reg = $base->dbquery($sql_reg);
        $regpid = $rs_reg->fields['regpid'];
        $pid = $rs_reg->fields['pid'];
      }

      // cek pasien BPJS atau bukan, kalau BPJS alihkan ke detail bpjs      
      $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
      $is_bpjs = $base->dbgetone("SELECT (CASE WHEN ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE FALSE END) AS is_bpjs FROM regpatient WHERE regpid = ".$regpid);
      //KOMEN REY TASK : Tombol Detail Tindakan Pada Pengakuan AP Doctor
/*      if($is_bpjs=='t')
	die("<script>window.location.replace('?mod=keuangan_dpay_popup&cmd=list_payment_detail_bpjs&doctor_id=".$doctor_id."&pid=".$pid."&billid=".$billid."&regpid=".$regpid."');</script>");*/
    
    	$nama=($pid==0)?$this->_get_patient_bebas_name($base,$regpid):$this->_get_patient_name($base,$pid);

    	/*$sql = "SELECT myconcats(a.name_real,a.name_marga) FROM person a,regpatient b WHERE a.pid=b.pid AND a.pid='$pid' AND b.regpid='$regpid'";
    	$nama = $base->dbGetOne($sql);
    	if ($nama == ''){
      		$this->tpl = $base->getMessagePage('No data');
      	return;
    	}*/

    	$sql = "SELECT DISTINCT ON (a.bprid) a.*, b.hdrname, DATE(a.create_time) AS create_time2,c.catatan_ar
              FROM v_doctor_unbilled_braw_2 a, bill_patient_header b,bill_patient_row c 
              WHERE b.bphid = a.bphid AND a.bpid = $billid
                AND DATE(a.input_date) <= '{$tgls['end']}'
                AND a.doctor_id = $doctor_id
                AND a.regpid = $regpid AND a.amount <> 0
								AND a.bprid = c.bprid
              ORDER BY a.bprid, a.bpid, DATE(a.input_date)";
			//echo '<pre>'.$sql.'</pre>';
    	$rs = $base->dbquery($sql);
	
    	if ($rs->EOF){
      		$tpl->assign('row','');
    	}
    	$i   = 0;
    	$tot = 0;
    	while (!$rs->EOF)
        {		
      		if (@floatval($rs->fields['numcount']) == 0)
          	{
                $rs->moveNext();continue;
          	}
      	
            $i++;
          	$tot += $rs->fields['amount'] - $rs->fields['selisih_dr'] + $rs->fields['selisih_dr_plus'];
//						echo $rs->fields['amount'].' - '.$rs->fields['selisih_dr'].' + '.$rs->fields['selisih_dr_plus'];
          	$tpl->assignDynamic('row', array(
    	        'VNUM'    => $i,
    	        'VDESC'   => $rs->fields['hdrname'].': '.$rs->fields['description'],
    	        'VHRG'=> $this->format_money($base,round(($rs->fields['amount']-$rs->fields['selisih_dr']+$rs->fields['selisih_dr_plus']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
    	        'VUNIT'   => $rs->fields['numcount'],
    	        //'VPOT'    => ($rs->fields['ifirm_id']=='')?$rs->fields['discount']:'0.00',
    	        'VPOT'    => $this->format_money($base,$rs->fields['discount']),
				      'VCREATE' => $rs->fields['create_time2'],
    	        'VSUBTOT' => $this->format_money($base,($rs->fields['amount']-$rs->fields['selisih_dr']+$rs->fields['selisih_dr_plus'])),
    	        'VKET'    => strtoupper($rs->fields['bill_type']),
							'VCATATAN_AR' => $rs->fields['catatan_ar'],
          	));
          	$tpl->parseConcatDynamic('row');
          	$rs->moveNext();
    }

    $tpl->Assign(array(
    	'Nama_Pasien' => $base->getLang('Nama Pasien'),
    	'No.RM' => $base->getLang('No.Rm'),
    	'No.REG' => $base->getLang('No.Reg'),
    	'Komponen_Biaya' => $base->getLang('Biaya Komponen'),
    	'create' => $base->getLang('Tanggal Di Buat'),
    	'Harga' => $base->getLang('Harga'),
    	'Diskon' => $base->getLang('Diskon'),
    	'Ket' => $base->getLang('Keterangan'),
    	'Keterangan' => $base->getLang('Keterangan'),
    	'Tutup' => $base->getLang('Tutup'),
    	'Jumlah' => $base->getLang('Jumlah'),
      'VNAMA' => $nama,
      'VRM'   => $this->get_medical_record_id($pid),
      'VREG'  => $this->get_admit_id($regpid),
      'VTOTAL'=> $this->format_money($base,$tot)
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_payment_detail_bpjs($base)/*{{{*/
  {
      //$base->db->debug = true;
      $nrs = $this->_get_nurse($base);  

      $tpl = $base->_get_tpl('doctor_payment_list_detail_bpjs.html');
      $tpl->defineDynamicBlock('row');

      $doctor_id = @intval($this->get_var('doctor_id'));
      $regpid    = @intval($this->get_var('regpid'));
      $pid       = @intval($this->get_var('pid'));
      $billid    = $this->get_var('billid');

      // jaspel BPJS
      $bpjs_jaspel = array();
      $bpjs_jaspel[0]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_OPD'");
      $bpjs_jaspel[1]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_1'");
      $bpjs_jaspel[2]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_2'");
      $bpjs_jaspel[3]     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_3'");
      $bpjs_jaspel['vip'] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_IPD_kelas_VIP'");
      $bpjs_jaspel['rad'] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_rad'");

      $bpjs_jaspel['op_cardio']     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_op_cardio'");
      $bpjs_jaspel['op_noncardio']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_op_noncardio'");
      $bpjs_jaspel['anastesi']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_anastesi'");
      $bpjs_jaspel['anak']          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_anak'");

      $bpjs_jaspel['topup_op_cardio']     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_op_cardio'");
      $bpjs_jaspel['topup_op_noncardio']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_op_noncardio'");
      $bpjs_jaspel['topup_anastesi']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_anastesi'");
      $bpjs_jaspel['topup_anak']          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'bpjs_jaspel_topup_anak'");
    
      $sql = "SELECT (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) as nama_pasien, b.no_reg,
                      get_class_tanggungan(b.regpid) as nama_kelas_tanggungan,
                      fn_bpjs_total_inacbg(a.regpid, ".$billid.") AS inacbg,                   
                      (CASE WHEN ((a.doctor_id = {$doctor_id} AND a.bphid IN (3,6,8)) OR COALESCE(b.doctor_id,0) = ".$doctor_id.") THEN 1 ELSE 0 END) as visite,
                      MAX(CASE WHEN ((a.bphid = 10 AND a.title = 'kepala') OR (a.bphid = 14 AND i.ob_detail_type = 2)) THEN 1 ELSE 0 END) as operator,
                      MAX(CASE WHEN ((a.bphid = 11 AND a.title = 'anasthesy') OR (a.bphid = 14 AND i.ob_detail_type = 4)) THEN 1 ELSE 0 END) as anastesi,
                      MAX(CASE WHEN ((a.bphid = 10 AND a.title = 'resusitator') OR (a.bphid = 14 AND i.ob_detail_type = 3)) THEN 1 ELSE 0 END) as anak,
                      SUM(CASE WHEN a.bphid = 5 THEN a.cost_dr ELSE 0 END) AS cost_dr_rad,
                      (CASE WHEN b.is_inpatient = 't' AND l.urutan < 6 THEN TRUE ELSE FALSE END) as top_up,
                      b.is_inpatient,
                      MAX(CASE WHEN a.bphid = 10 AND COALESCE(k.cardiologist,FALSE) = TRUE THEN 1 ELSE 0 END) as cardiologist
              FROM regpatient b
                    JOIN person c ON b.pid = c.pid
                    LEFT JOIN bill_patient_row a ON a.regpid = b.regpid AND a.bpid = ".$billid." AND a.doctor_id = ".$doctor_id."
                    LEFT JOIN ob_order_detail i ON a.bphid = 14 AND a.bill_id = i.obodid 
                    LEFT JOIN or_tindakan j ON a.bphid = 10 AND a.base_id = j.otdkid
                    LEFT JOIN or_jenis k ON j.orjid = k.orjid
                    LEFT JOIN vhotel_allbed l ON b.current_bed_nr = l.hbid
              WHERE a.regpid = ".$regpid."
              GROUP BY nama_pasien, b.no_reg, nama_kelas_tanggungan, inacbg, visite, top_up, is_inpatient";
      $rs = $base->dbquery($sql);

      $data_detail = array();

      // konsul dan visite

      if($rs->fields['visite']==1)
      {
        if($rs->fields['is_inpatient']=='f')
        {
          $data_detail['ODP'] = $bpjs_jaspel[0];
        }
        else
        {
          if($rs->fields['nama_kelas_tanggungan']=='kelas 1')
            $data_detail['IDP - Kelas 1'] = $bpjs_jaspel[1];
          elseif($rs->fields['nama_kelas_tanggungan']=='kelas 2')
            $data_detail['IDP - Kelas 2'] = $bpjs_jaspel[2];
          elseif($rs->fields['nama_kelas_tanggungan']=='kelas 3')
            $data_detail['IDP - Kelas 3'] = $bpjs_jaspel[3];
          elseif($rs->fields['top_up'] == 't')
            $data_detail['IDP - VIP'] = $bpjs_jaspel['vip'];
        }
      }

      // OT dan VK

      if($rs->fields['top_up'] =='f') // reguler
      {
        if($rs->fields['cardiologist']==1)
        {
          $persen_op = $bpjs_jaspel['op_cardio'];
          $ket = ' (Cardiologist)';
        }
        else
        {
          $persen_op = $bpjs_jaspel['op_noncardio'];
          $ket = ' (Non - Cardiologist)';
        }

        $tarif_operator = $rs->fields['inacbg'] * ($persen_op / 100);

        if($rs->fields['operator']==1)
          $data_detail['Operator'.$ket] = $tarif_operator;
        if($rs->fields['anastesi']==1)
          $data_detail['Anastesi'.$ket] = $tarif_operator * $bpjs_jaspel['anastesi'] / 100;
        if($rs->fields['anak']==1)
          $data_detail['Pediatrik'.$ket] = $tarif_operator * $bpjs_jaspel['anak'] / 100;
      }
      else // topup
      {
        $ket = ' - Top Up';

        if($rs->fields['cardiologist']==1)
        {
          $persen_op = $bpjs_jaspel['topup_op_cardio'];
          $ket .= ' (Cardiologist)';
        }
        else
        {
          $persen_op = $bpjs_jaspel['topup_op_noncardio'];
          $ket .= ' (Non - Cardiologist)';
        }

        $tarif_operator = $rs->fields['inacbg'] * ($persen_op / 100);

        if($rs->fields['operator']==1)
          $data_detail['Operator'.$ket] = $tarif_operator;
        if($rs->fields['anastesi']==1)
          $data_detail['Anastesi'.$ket] = $tarif_operator * $bpjs_jaspel['topup_anastesi'] / 100;
        if($rs->fields['anak']==1)
          $data_detail['Pediatrik'.$ket] = $tarif_operator * $bpjs_jaspel['topup_anak'] / 100;            
      }

      // radiologi
      $tarif_rad = 0;
      $tarif_rad = $rs->fields['cost_dr_rad'] * $bpjs_jaspel['rad'] / 100;
      if($tarif_rad > 0)
        $data_detail['Radiologi'] = $tarif_rad;

      //$this->myprint_r($bpjs_jaspel);
      //$this->myprint_r($data_detail);

      $total_jasa = 0;
      $i = 1;

      if(!empty($data_detail))
      {
        foreach ($data_detail as $desc => $jumlah) {
          
          $tpl->assignDynamic('row', array(
            'VNO'     => $i++,
            'VDESC'   => $desc,
            'VSUBTOT' => $this->format_money($base,$jumlah),
          ));
          
          $tpl->parseConcatDynamic('row');

          $total_jasa += $jumlah;
        }
      }
      else
      {
        $tpl->assign('row','');
      }

      $tpl->Assign(array(
        'VNAMA'       => $rs->fields['nama_pasien'],
        'VRM'         => $this->get_medical_record_id($pid),
        'VREG'        => $rs->fields['no_reg'],
        'VKELASBPJS'  => ($rs->fields['nama_kelas_tanggungan']=='') ? '-' : $rs->fields['nama_kelas_tanggungan'],
        'VINACBG'     => $this->format_money($base,$rs->fields['inacbg']),
        'VTOTAL'      => $this->format_money($base,$total_jasa)
      ));
      
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_payment_detail2($base)/*{{{*/
  {
    	#$base->db->debug = true;
        $tpl = $base->_get_tpl('doctor_payment_list_detail2.html');
        
        $tpl->defineDynamicBlock('row');

    	$tgls      = $this->_get_date_param($base);
    	$doctor_id = @intval($this->get_var('doctor_id'));
    	$regpid    = @intval($this->get_var('regpid'));
    	$pid       = @intval($this->get_var('pid'));
    
    	$nama=($pid==0)?$this->_get_patient_bebas_name($base,$regpid):$this->_get_patient_name($base,$pid);

      $billid=$this->get_var('billid');
    	$sql = "SELECT DISTINCT ON (a.bprid) a.*,b.hdrname, date(a.create_time) as create_time2
            	FROM v_doctor_unbilled_braw_2 a,bill_patient_header b 
            	WHERE a.bphid=b.bphid AND bpid={$billid} AND
              		a.real_doctor_id = '{$doctor_id}' AND a.amount <> 0
                ORDER BY a.bprid,a.bpid, date(a.input_date)";
			//echo '<pre>'.$sql.'</pre>';
    	$rs = $base->dbquery($sql);
	
    	if ($rs->EOF){
      		$tpl->assign('row','');
    	}
    	$i   = 0;
    	$tot = 0;
    	while (!$rs->EOF)
        {		
      		if (@floatval($rs->fields['numcount']) == 0)
          	{
                $rs->moveNext();continue;
          	}
      	
            $i++;
          	$tot += $rs->fields['amount'];
          	$tpl->assignDynamic('row', array(
    	        'VNUM'    => $i,
    	        'VDESC'   => $rs->fields['hdrname'].': '.$rs->fields['description'],
    	        'VHRG'=> $this->format_money($base,round(($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
    	        'VUNIT'   => $rs->fields['numcount'],
    	        //'VPOT'    => ($rs->fields['ifirm_id']=='')?$rs->fields['discount']:'0.00',
    	        'VPOT'    => $this->format_money($base,$rs->fields['discount']),
				  'VCREATE' => $rs->fields['create_time2'],
    	        'VSUBTOT' => $this->format_money($base,$rs->fields['amount']),
    	        'VKET'    => strtoupper($rs->fields['bill_type']),
          	));
          	$tpl->parseConcatDynamic('row');
          	$rs->moveNext();
    }

    $tpl->Assign(array(
    	'Nama_Pasien' => $base->getLang('Nama Pasien'),
    	'No.RM' => $base->getLang('No.Rm'),
    	'No.REG' => $base->getLang('No.Reg'),
    	'Komponen_Biaya' => $base->getLang('Biaya Komponen'),
    	'create' => $base->getLang('Tanggal Di Buat'),
    	'Harga' => $base->getLang('Harga'),
    	'Diskon' => $base->getLang('Diskon'),
    	'Ket' => $base->getLang('Keterangan'),
    	'Keterangan' => $base->getLang('Keterangan'),
    	'Tutup' => $base->getLang('Tutup'),
    	'Jumlah' => $base->getLang('Jumlah'),
      'VNAMA' => $nama,
      'VRM'   => $this->get_medical_record_id($pid),
      'VREG'  => $this->get_admit_id($regpid),
      'VTOTAL'=> $this->format_money($base,$tot)
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  //================[PRIVATE]===============

  function get_adv_list_form_keu($base)/*{{{*/
  {
  	#$base->db->debug = true;
  	$tpl = $base->_get_tpl('doctor_payment_adv_form_doc_keu.html');
     	$nrs = $this->_get_nurse($base);
	$did = $this->get_var('did');
	$st = $this->get_var('st');	
  $paystat = $this->get_var('paystat');
	if($st==0)
		$tpl->assign('SELECT0',selected);
	elseif($st==1)
		$tpl->assign('SELECT1',selected);
	else
		$tpl->assign('SELECT2',selected);
	
	#$nurse=$this->get_var('nurse');
	 
	 /*
    if($nrs['nurse']=='no')
		{
			$tpl = $base->_get_tpl('doctor_payment_adv_form.html');
			// sementawis ---------------------------------------
			if($this->get_var('mod')=='keuangan_doctor_payment')
			{
				$tpl = $base->_get_tpl('doctor_payment_adv_form_doc.html');
			}
			// --------------------------------------------------
		}else{
			$tpl = $base->_get_tpl('nurse_payment_adv_form.html');
		}
	*/
    
    	$dp= new dateparse;
    	$d = $this->get_var('d',1);
    	$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
    	$d2= $this->get_var('d2',date("t",mktime(0,0,0,date('m'),date('d'),date('Y'))));
    	$m2= $this->get_var('m2',date('m'));
    	$y2= $this->get_var('y2',date('Y'));
				
	// DEPARTMENT
	// dede edit
	/*$sql_d = "SELECT a.name_formal,a.did FROM department a
			 WHERE  LOWER(a.dept_code) NOT IN ('ambulance','pemulasaran','darah','ri','ambulance','adm','tarif tindakan kamar bayi','tperawatan') 
				  -- OR LOWER(a.dept_code)<>'darah'
				  -- OR LOWER(a.dept_code)<>'RI'
				  -- OR LOWER(a.dept_code)<>'ambulance'
				  -- OR LOWER(a.dept_code)<>'ADM'
				  -- OR LOWER(a.dept_code)<>'Tarif Tindakan Kamar Bayi'
				  -- OR LOWER(a.dept_code)<>'Tperawatan'
			 ORDER BY a.name_formal";
	
	$sql = "(SELECT '--".$base->getLang('Lain-lain')."--' AS name_formal,-1 AS did)
			UNION ALL
			(".$sql_d.")";
			
	$rs  = $base->dbQuery($sql);
	$cb_dept = $rs->getMenu2('did',$did,false,false,0,'class="textbox" onChange="frm.submit();"');*/
	
	
	// DOCTOR
	/*if(!empty($did))
	{
		if($did=='-1')
			$addwhere = " AND b.did NOT IN (SELECT did FROM(".$sql_d.")x)";
		else
			$addwhere = " AND b.did=".$did;
	}*/
	/*
		$sql = "(SELECT '[all]' AS nama,-1 AS pid,'' AS dummy)
					UNION ALL
				(SELECT a.nama,a.pid,lower(a.nama) 
				FROM 	list_dokter a, doctor_dept b
				WHERE	a.empid=b.empid
				".$addwhere.")
				ORDER BY dummy";
	*/
	/*$sql = "SELECT 	a.nama,a.pid,lower(a.nama) 
				FROM 	list_dokter a, doctor_dept b
				WHERE	a.empid=b.empid
			order by a.nama";*/
  $sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
	
    	$rs = $base->dbquery($sql);
	$cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"');

    	$tpl->Assign(array(    		
      		'VMOD'   => $this->get_var('mod'),
	      	'DAYS'   => $dp->get_combo_option_date($d),
	      	'MONTHS' => $dp->get_combo_option_month_long($m),
	      	'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      	'DAYS2'  => $dp->get_combo_option_date($d2),
	      	'MONTHS2'=> $dp->get_combo_option_month_long($m2),
	      	'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	  	'DEPT'	=> $cb_dept,
      		'LSTDOKTER' => $cb_doc,
    	));
  
  $rs_paystat = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'Paid', 'paid' UNION SELECT 'Not Paid', 'not_paid'");

	$tpl->assign(array(
		'LIHAT_TRANSAKSI_DOKTER'=>$base->getLang('LIHAT TRANSAKSI DOKTER'),
		'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
		'Sampai'=>$base->getLang('Sampai'),
		'Departemen'=>$base->getLang('Departemen'),
		'Nama_Dokter'=>$base->getLang('Nama Dokter'),
		'Lihat'=>$base->getLang('Lihat'),
		'AP_Status'=>$base->getLang('Status Akun Pembayaran'),
		'ALL'=>$base->getLang('Semua'),
		'BELUM_DIBUAT_AP'=>$base->getLang('Belum dibuat akun pembayaran'),
		'SUDAH_DIBUAT_AP'=>$base->getLang('Sudah dibuat akun pembayaran'),
    'PAYMENT_STATUS' => $base->getLang('Status Pembayaran'),
    'VPAYMENT_STATUS' => $rs_paystat->getMenu2('paystat', $paystat, false, false),
	));
    return array('tpl'=>$tpl,'start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'st'=>"$st");
  }/*}}}*/  

  /** form untuk parameter listing pembayaran doter */
  function get_adv_list_form($base)/*{{{*/
  {
  	#$base->db->debug = true;
  	$tpl = $base->_get_tpl('doctor_payment_adv_form_doc.html');
     	$nrs = $this->_get_nurse($base);
	$did = $this->get_var('did');
	$st = $this->get_var('st');	
  $paystat = $this->get_var('paystat');

  $is_verif = $this->get_var('is_verif','0');

	if($st==0)
		$tpl->assign('SELECT0',selected);
	elseif($st==1)
		$tpl->assign('SELECT1',selected);
	else
		$tpl->assign('SELECT2',selected);
	
	#$nurse=$this->get_var('nurse');
	 
	 /*
    if($nrs['nurse']=='no')
		{
			$tpl = $base->_get_tpl('doctor_payment_adv_form.html');
			// sementawis ---------------------------------------
			if($this->get_var('mod')=='keuangan_doctor_payment')
			{
				$tpl = $base->_get_tpl('doctor_payment_adv_form_doc.html');
			}
			// --------------------------------------------------
		}else{
			$tpl = $base->_get_tpl('nurse_payment_adv_form.html');
		}
	*/
    
    	$dp= new dateparse;
    	$d = $this->get_var('d',1);
    	$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
    	$d2= $this->get_var('d2',date("t",mktime(0,0,0,date('m'),date('d'),date('Y'))));
    	$m2= $this->get_var('m2',date('m'));
      $y2= $this->get_var('y2',date('Y'));

	// DEPARTMENT
	// dede edit
	/*$sql_d = "SELECT a.name_formal,a.did FROM department a
			 WHERE  LOWER(a.dept_code) NOT IN ('ambulance','pemulasaran','darah','ri','ambulance','adm','tarif tindakan kamar bayi','tperawatan') 
				  -- OR LOWER(a.dept_code)<>'darah'
				  -- OR LOWER(a.dept_code)<>'RI'
				  -- OR LOWER(a.dept_code)<>'ambulance'
				  -- OR LOWER(a.dept_code)<>'ADM'
				  -- OR LOWER(a.dept_code)<>'Tarif Tindakan Kamar Bayi'
				  -- OR LOWER(a.dept_code)<>'Tperawatan'
			 ORDER BY a.name_formal";
	
	$sql = "(SELECT '--".$base->getLang('Lain-lain')."--' AS name_formal,-1 AS did)
			UNION ALL
			(".$sql_d.")";
			
	$rs  = $base->dbQuery($sql);
	$cb_dept = $rs->getMenu2('did',$did,false,false,0,'class="textbox" onChange="frm.submit();"');*/
	
	
	// DOCTOR
	/*if(!empty($did))
	{
		if($did=='-1')
			$addwhere = " AND b.did NOT IN (SELECT did FROM(".$sql_d.")x)";
		else
			$addwhere = " AND b.did=".$did;
	}*/
	/*
		$sql = "(SELECT '[all]' AS nama,-1 AS pid,'' AS dummy)
					UNION ALL
				(SELECT a.nama,a.pid,lower(a.nama) 
				FROM 	list_dokter a, doctor_dept b
				WHERE	a.empid=b.empid
				".$addwhere.")
				ORDER BY dummy";
	*/
	/*$sql = "SELECT 	a.nama,a.pid,lower(a.nama) 
				FROM 	list_dokter a, doctor_dept b
				WHERE	a.empid=b.empid
			order by a.nama";*/
  $sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
	
    	$rs = $base->dbquery($sql);
	$cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox" id="doctor_id"');

    	$tpl->Assign(array(    		
      		'VMOD'   => $this->get_var('mod'),
	      	'DAYS'   => $dp->get_combo_option_date($d),
	      	'MONTHS' => $dp->get_combo_option_month_long($m),
	      	'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      	'DAYS2'  => $dp->get_combo_option_date($d2),
	      	'MONTHS2'=> $dp->get_combo_option_month_long($m2),
	      	'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	  	'DEPT'	=> $cb_dept,
      		'LSTDOKTER' => $cb_doc,
          'NOREG' => trim($this->get_var('noreg')),
    	));
  
  $rs_paystat = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'Paid', 'paid' UNION SELECT 'Not Paid', 'not_paid'");
  
  $rsRegType = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'Rawat Jalan', 'f' UNION SELECT 'Rawat Inap', 't'");
  $cbRegType = $rsRegType->getMenu2('is_inpatient', $this->get_var('is_inpatient'), false, false, 0, 'id="is_inpatient"');

  $sql_penjamin = "  SELECT 'Umum' as nama,1 as kode
                UNION ALL
                  SELECT 'JKN / BPJS' as nama, 2 as kode
                UNION ALL 
                  SELECT 'Penjamin Dan Perusahaan' as nama, 3 as kode";

	$id_penjamin = $this->get_var('id_penjamin');
  $rs_penjamin = $base->dbquery($sql_penjamin);
  $cpenjamin = $rs_penjamin->getMenu2('id_penjamin', $id_penjamin, true, false, 0, 'id="id_penjamin" class="textbox"');

  $paypas = $this->get_var('paypas','lunas');
  $sqlspp = "SELECT 'Semua', 'all' UNION SELECT 'Lunas', 'lunas' UNION SELECT 'Belum Lunas', 'belum_lunas'";
  $rsspp = $base->dbQuery($sqlspp);


  $rs_verif = $base->dbQuery("SELECT 'Semua' as nama, '0' as id UNION SELECT 'Belum Diverifikasi' as nama, '1' as id UNION SELECT 'Sudah Diverifikasi' as nama, '2' as id ORDER BY id ASC");

	$tpl->assign(array(
		'LIHAT_TRANSAKSI_DOKTER'=>$base->getLang('LIHAT TRANSAKSI DOKTER'),
		'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
		'Sampai'=>$base->getLang('s/d'),
		'Departemen'=>$base->getLang('Departemen'),
		'Nama_Dokter'=>$base->getLang('Nama Dokter'),
		'Lihat'=>$base->getLang('Lihat'),
		'AP_Status'=>$base->getLang('Status Akun Pembayaran'),
		'ALL'=>$base->getLang('Semua'),
		'BELUM_DIBUAT_AP'=>$base->getLang('Belum dibuat akun pembayaran'),
		'SUDAH_DIBUAT_AP'=>$base->getLang('Sudah dibuat akun pembayaran'),
    'PAYMENT_STATUS' => $base->getLang('Status Pembayaran'),
    'VPAYMENT_STATUS' => $rs_paystat->getMenu2('paystat', $paystat, false, false ,0, 'id="paystat" class="textbox"'),
  'REG TYPE' => $base->getLang('Tipe Registrasi'),
  'CBREGTYPE' => $cbRegType,
  'CPENJAMIN' => $cpenjamin,
    'PAY_STAT' => $base->getLang('Status Pembayaran Pasien'),
    'VPAY_STAT' => $rsspp->getMenu2('paypas', $paypas, false, false ,0, 'id="paystat" class="textbox"'),
    'DISP_BPJS_ONLY'	=> ($id_penjamin=='2') ? "" : "display:none;",

    'CB_VERIF' => $rs_verif->getMenu2('is_verif', $is_verif, false, false ,0, 'id="is_verif" class="textbox"'),
	));
    return array('tpl'=>$tpl,'start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'st'=>"$st");
  }/*}}}*/

  //======================private======================

  function _get_date_param($base)/*{{{*/
  {
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",
        'd'=>$d,'m'=>$m,'y'=>$y,'d2'=>$d2,'m2'=>$m2,'y2'=>$y2);
  }/*}}}*/
  
  function _get_date_param_2($base)/*{{{*/
  {
    $d = 1;
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= date("t",mktime(0,0,0,$m,1,$y));
    $m2= $m;
    $y2= $y;
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",
        'd'=>$d,'m'=>$m,'y'=>$y,'d2'=>$d2,'m2'=>$m2,'y2'=>$y2);
  }/*}}}*/
  
//ary bo!!!!!!
	function _get_nurse($base)/*{{{*/
	{
		$nurse=$this->get_var('nurse');
		
		if($nurse=='yes')
		{
			$sql_list="list_perawat";
			$perawat="yes";
		}else{
			$sql_list="list_dokter";
			$perawat="no";
		}
		
		//group
		$group=FALSE;
    foreach($_SESSION['userdata']->group as $k=>$v)
		{
			if($v=='51'||$v=='55')
			{
				$group=TRUE;
				break;
			}else{
				$group=FALSE;
			}	 
		}
		if($_SESSION['userdata']->is_admin=='t')$group=TRUE;
		
		//only nurse or doctor
		if(!$group)
		{
			$cek_perawat=$base->dbGetOne("SELECT is_nurse FROM person WHERE pid={$_SESSION['userdata']->pid}");
			$cek_doktor=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid={$_SESSION['userdata']->pid}");
			
			if(($cek_perawat=='f') && ($perawat=='yes'))
				die("please wait ...<script language='javascript'>window.location.replace('?mod=noperm&".MYSID."');</script>");

			if(($cek_perawat=='t') && ($perawat=='no'))
				die("please wait ...<script language='javascript'>window.location.replace('?mod=noperm&".MYSID."');</script>");
		
		}
		return array ('sql'=>$sql_list,'nurse'=>$perawat,'group'=>$group);
	}/*}}}*/
	
	function sub_doctor_payment_print($base)/*{{{*/
	{		
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		//print_r($this->Q);
		//print_r($this->P);
		$tpl = $base->_get_tpl('doctor_payment_list_print.html');
		$checkBpid = $this->get_var('checkBpid');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) {
      $this->no_format_money = true;
	            	header('content-type: application/vnd.ms-excel');
	            	header('Content-Disposition: attachment; filename=rekap_pembayaran_dokter.xls');
			//$tpl = $base->_get_tpl('doctor_payment_list_print_excel.html');
        	}
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('riw');
		$dp = new dateparse;
		
		$i = 0;
		$link = "print.php";
		foreach($this->Q as $k => $v){
			if($k == "TMV2") continue;
			$tanda = ($i<=0) ? "?" : "&";
			$link .= $tanda.$k."=".$v;
			$i++;
		}
		$tpl->assign('LINK' , $link);
		
		$addSqlRegpid = "";
		if($checkBpid) $addSqlRegpid = " AND a.bpid IN ($checkBpid)";
		
		//$nrs = $this->_get_nurse($base);
		$nrs = array('sql'=>'list_dokter','nurse'=>'no','group'=>$group);
		$tgls      = $this->_get_date_param($base);
		if($this->get_var('is_lab')=="yes"){
			/*		
			$sql="SELECT
              			a.regpid,
              			myconcats(d.name_real,d.name_marga) as nama,d.pid,date(a.reg_date) as msk,date(a.discharge_date) as krl,
				e.hdrname,a.description,a.numcount,a.discount,a.amount,a.*
            			FROM
              			v_lab_unbilled a,regpatient c,person d,bill_patient_header e 
            			WHERE
              			a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=e.bphid AND
              			date(a.input_date) >= '{$tgls['start']}' AND
              			date(a.input_date) <= '{$tgls['end']}'
            			ORDER BY a.regpid
            		";
			*/			
              	
	              	$sql="SELECT
		              	a.regpid,myconcats(d.name_real,d.name_marga) as nama,
		              	d.pid,
		              	date(a.reg_date) as msk,
		              	date(a.discharge_date) as krl,
				e.hdrname,
		              	trim(a.description) as description,
		              	sum(a.numcount) as numcount,
		              	sum(a.discount) as discount,
		              	sum(a.amount) as amount,
		              	((a.amount+a.potongan)/a.numcount) as amountperunit,
		              	sum(a.potongan)as potongan,
		              	a.bill_type,
		              	a.bphid,
		              	c.ifirm_id,
		              	c.is_inpatient
		            	FROM
		              	v_lab_unbilled a,regpatient c,person d,bill_patient_header e 
		            	WHERE
		              	a.regpid=c.regpid 
		              	AND c.pid=d.pid 
		              	AND a.bphid=e.bphid 
		              	AND date(a.input_date) >= '{$tgls['start']}' 
		              	AND date(a.input_date) <= '{$tgls['end']}' 
										$addSqlRegpid 
				GROUP BY a.regpid,d.name_real,d.name_marga,d.pid,date(a.reg_date),date(a.discharge_date),e.hdrname,trim(a.description),a.numcount,a.discount,a.amount,a.potongan,a.bill_type,c.ifirm_id,c.is_inpatient,a.bphid					  			  
		            	ORDER BY a.regpid
			";
		}
		else{
			$doctor_id = @intval($this->get_var('doctor_id'));
			/*		
			$sql="SELECT
              			a.regpid,
              			myconcats(d.name_real,d.name_marga) as nama,d.pid,date(a.reg_date) as msk,date(a.discharge_date) as krl,
				e.hdrname,a.description,a.numcount,a.discount,a.amount,a.ifirm_id,a.*
				,c.is_inpatient
            			FROM
              			v_doctor_unbilled a,regpatient c,person d,bill_patient_header e 
            			WHERE
              			a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=e.bphid AND
              			date(a.input_date) >= '{$tgls['start']}' AND
              			date(a.input_date) <= '{$tgls['end']}' AND
              			a.real_doctor_id = '{$doctor_id}'
            			ORDER BY a.regpid
            		";			
			*/
#$base->db->debug = true;
			$st=$this->get_var('st');
			if($st==0){
    				$addsql="";    				
    				$table="";
    				$tpl->assign(array(
					'DISPLAY1' => "",
					'DISPLAY2' => "",
				));
  			}
  			elseif($st==1){
    				$addsql="AND a.bpid NOT IN (SELECT f.bpid FROM ap_medical_service f)";
    				$table=",ap_medical_service f";
    				$tpl->assign(array(
					'DISPLAY1' => "none",
					'DISPLAY2' => "",
				));
  			}
  			else{	
  				$addsql="AND a.bpid=f.bpid";				
    				$table=",ap_medical_service f";
    				$tpl->assign(array(
					'DISPLAY1' => "",
					'DISPLAY2' => "none",
				));			
  			}

      /*
			$sql_old = "SELECT  a.regpid,								
					myconcats(d.name_real,d.name_marga) as nama,
	        			d.pid,
	        			date(a.reg_date) as msk,
	        			date(a.discharge_date) as krl,
					e.hdrname,
	        			trim(a.description) as description,
	        			sum(a.numcount) as numcount,
	        			sum(a.discount) as discount,
	        			sum(a.amount) as amount,
	        			((a.amount+a.potongan)/a.numcount) as amountperunit,
	        			sum(a.potongan)as potongan,
	        			a.bill_type,
	        			a.bphid,
	        			a.ifirm_id,
	        			c.is_inpatient
								,
	        			g.bpayid,
	        			g.is_payble,
	        			date(g.pay_date) AS bill_date 
								, a.bprid
				FROM v_doctor_unbilled_braw a,regpatient c,person d,bill_patient_header e ".$table.",bill_patient_payment g
				WHERE				
				a.regpid=c.regpid 
				".$addsql." 
				$addSqlRegpid 
				AND g.bpid=a.bpid 
	        		AND c.pid=d.pid 
	        		AND a.bphid=e.bphid 
	        		AND date(a.input_date) >= '{$tgls['start']}' 
	        		AND date(a.input_date) <= '{$tgls['end']}' 
	        		AND a.real_doctor_id = '{$doctor_id}'
				AND e.bphid<>29 AND a.bpid IS NOT NULL
				GROUP BY a.regpid,d.name_real,d.name_marga,d.pid,date(a.reg_date),date(a.discharge_date),e.hdrname,trim(a.description),a.numcount,a.discount,a.amount,a.potongan,a.bill_type,a.ifirm_id,c.is_inpatient,a.bphid,g.bpayid,g.pay_date,g.is_payble, a.bprid
				ORDER BY a.regpid
			";
      */

      $add_sqltgl = "$addSqlRegpid AND DATE(h.bill_date) <= '{$tgls['end']}' AND date(h.bill_date) >= '{$tgls['start']}'";
            
      $sql = "
        SELECT
              a.regpid, a.bpid, a.bill_type, a.bphid, a.ifirm_id, a.bprid, h.bill_no,
	        			g.bpayid, g.is_payble,--g.cc_status,	        			              
			        DATE(h.bill_date) as bill_date,
              DATE(a.input_date) as input_date,
              (a.numcount) AS numcount,
              (a.potongan) AS potongan,
              (a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) AS cost_dr,
              --(a.amount) AS subtot,
			  (CASE WHEN a.is_gross_net = 't' THEN
				  cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)
			  ELSE 
				  --(cost_dr+cost_jp+cost_other+sales_rs)
				  COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_rs, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
			  END) AS subtot,
              a.discount,
              a.bill_type,
              myconcats(d.name_real,d.name_marga) as nama,
              d.pid,
              date(c.reg_date) as msk,
              date(c.discharge_date) as krl,
              e.hdrname,trim(a.description) as description,
              COALESCE(a.doctor_id,c.doctor_id) AS doctor_id_bpr
			  ,get_doctor_name(c.doctor_id) as doc_name
			  ,c.ifirm_id
			  ,c.is_inpatient,h.is_closed, c.no_reg, ams.amsid
            FROM bill_patient_row a,regpatient c,person d
            , bill_patient h LEFT JOIN (SELECT DISTINCT MAX(bpayid) as bpayid, bpid, is_payble FROM bill_patient_payment GROUP BY is_payble, bpid) g ON (h.bpid=g.bpid)
            LEFT JOIN ap_medical_service ams ON h.bpid = ams.bpid
            ,bill_patient_header e
					WHERE a.bpid IS NOT NULL
					  AND (COALESCE(cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
					  AND a.regpid=c.regpid
					  AND c.pid=d.pid 
					  AND a.bphid=e.bphid
					  AND COALESCE(a.doctor_id, c.doctor_id) = $doctor_id
					  --AND ((CASE WHEN (a.bphid = 5) THEN
                                       --(
                                       --SELECT dd.tester_id
                                        --FROM radiologi_order cc, radiologi_order_mst dd
                                        --WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                      -- )
                                  --ELSE
                                    --  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  --END ='{$doctor_id}' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='{$doctor_id}')
                                    --           OR (a.bphid=14 AND a.doctor_id='{$doctor_id}'))
											
            {SQL_TGL}

					  -- AND a.bpid=v.bpid
					  AND a.bpid=h.bpid
            	ORDER BY a.regpid     
      
      ";
			#echo '<pre>'.$sql.'</pre>';	
		}		


    //untuk hitung total dari jan-date1
    //luki: ga perlu, bikin berat ...
    $tmpp = explode('-',$tgls['start']);
    $sqlt = str_replace("{SQL_TGL}"," AND DATE(h.bill_date) < '{$tgls['start']}' ",$sql);
    $sqlt = "SELECT 
      SUM(CASE WHEN COALESCE(aa.is_payble,'f')='t' THEN aa.subtot ELSE 0 END) AS amount_pay, 
      SUM(CASE WHEN COALESCE(aa.is_payble,'f')='t' THEN 0 ELSE aa.subtot END) AS amount_notpay
      FROM ($sqlt) aa";
    /*
    $rs = $base->dbquery($sqlt);
    $tot_pay_before = $rs->fields['amount_pay'];
    $tot_notpay_before = $rs->fields['amount_notpay'];
    */

    //real sql
    $sql = str_replace('{SQL_TGL}',$add_sqltgl,$sql);

	//echo '<pre>'.$sql.'</pre>';
	//die();

		$rs = $base->dbquery($sql);    		   
		$no_j=1;
		$no_i=0;
		$tot=0;
		$vregpid='';
		$sql_p = "SELECT setup_value FROM global_setup WHERE setup_group ='accounting' AND setup_name = 'pph_doc'";		
		$pph = $base->dbGetone($sql_p);
		$show = true;
		while (!$rs->EOF){	
			$ctk=false;			
			//$wht = $rs->fields['amount']*$pph;		
			//$tot = $rs->fields['amount']-$wht;
			
			if($rs->fields['regpid']!=$vregpid){
				$ctk=true;
				$show = true;
				$no_i++;			
				if($rs->fields['is_inpatient'] == 't') {
          #$bg_i=($no_i%2!='0')?'#F0F0F0':'FFFFFF';
					$bg_i='FFFFFF';
					$a = "Inpatient";
				}
				else{
          #$bg_j=($no_j%2!='0')?'#F0F0F0':'FFFFFF';      
					$bg_j='FFFFFF';
					$a = "Outpatient";
				}
			}
			//$nama=($rs->fields['pid']=='0')?$this->_get_patient_bebas_name($base,$rs->fields['regpid']):
			//$this->_get_patient_name($base,$rs->fields['pid']);			
			$nama=($rs->fields['pid']=='0')?$this->_get_patient_bebas_name($base,$rs->fields['regpid']): $rs->fields['nama'];
			$vregpid=$rs->fields['regpid'];

			  if ($rs->fields['discount'] != 0) $disctype = ' ['.strtoupper($rs->fields['bill_type']).']';
			  else $disctype = '';
			 
			 //cek CC
			 if($vbill_no != $rs->fields['bill_no'])
			 {
				 $is_cc = $base->dbgetone("SELECT bpayid FROM bill_patient_payment 
											WHERE pay_type = 2 AND cc_status_done = '1' AND bpid = ".$rs->fields['bpid']."
											LIMIT 1");
			 } 
			 
			 $vbill_no = $rs->fields['bill_no'];
 
			  $tot_pot_cc += ($is_cc > 0) ? ($rs->fields['cost_dr'] * 0.02) : 0;
			  

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
        $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);


      #if(($rs->fields['is_payble'] == 't') || ($rs->fields['is_closed']=='t')){ // payble        
			if ($rs->fields['amsid'] != '') { // payble
				
				$pybl="1";

				if($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs))
        			{
       				  	if($show == false)
					{
					$vreal_fee_dokter = 0;
					}
					else
					{
					 $vreal_fee_dokter = $base->dbGetone("SELECT amount FROM ap_medical_service where bpid = '".$rs->fields['bpid']."' and pid = '".$doctor_id."'");
      					}
					$get_jml_cost = $base->dbgetone("SELECT count(*) from 
					bill_patient_row where cost_dr <> 0 
					and bpid = '".$rs->fields['bpid']."' 
					and doctor_id ='".$doctor_id."'");
			        }
       				 else
        			{
        			  $vreal_fee_dokter = '';
						$get_jml_cost = 0;
       				 }
				
	//			echo $get_jml_cost;			
	
				$tot_payble += $rs->fields['cost_dr'];		
				$atot_payble += $rs->fields['subtot'];		
				$tot_discount +=$rs->fields['discount'];		
				$tpl->assignDynamic('row', array(
					'VNO'		=> ($ctk)?$no_i:'',
					'vrows'		=> $get_jml_cost,
					'vertical'	=> ($get_jml_cost <= 1) ? "" : 'vertical-align:middle',
					   'VINAS'=> ($show == false) ? 'none' : '',
					'VBG'		=> ($rs->fields['krl']!='')?$bg_i:'#FFFFCC',
					'VREG_TYPE'	=> $a,
					'VREAL_FEE_DOKTER'=> $vreal_fee_dokter,
          'VREAL_FEE_DOKTER2'=> $this->format_money($base,$vreal_fee_dokter),
					'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),  
					'VREG'		=> $rs->fields['no_reg'],//($ctk)? /*$this->get_admit_id($rs->fields['regpid'])*/ $rs->fields['no_reg'] :'',  
					'VNM'		=> $nama,  
					'VMSK'		=> ($ctk)?$dp->isodate2string($rs->fields['msk']):'',  
					'VKRL'		=> ($ctk)?$dp->isodate2string($rs->fields['krl']):'',  
					'VKOM'		=> $rs->fields['hdrname'].': '.$rs->fields['description'] . $disctype,  
					'VBILL_NO'	=> $rs->fields['bill_no'],  
					'VBILL_DATE'	=> $rs->fields['bill_date'],  
	        		'VHAR'		=> $this->format_money($base,round(($rs->fields['amount']+$rs->fields['potongan'])/$rs->fields['numcount'],2)),
					'VUNI'		=> round($rs->fields['numcount'],0),  
					'VPOT'    	=> $this->format_money($base,$rs->fields['discount']),
					'VAMOUNT'	=> $this->format_money($base,$rs->fields['cost_dr']),
					'VWHT'		=> $this->format_money($base,$rs->fields['subtot']),
					'VTOT'    	=> '',//$this->format_money($base,$tot),				
          			'VTR_DATE' => $rs->fields['input_date'],
					'VPOTCC'	=> ($is_cc > 0) ? $this->format_money($base,$rs->fields['cost_dr'] * 0.02) : 0,
					'VFIRM'       => ($rs->fields['ifirm_id'] == '') ? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
				));		
				$tpl->parseConcatDynamic('row');
				$show = false;
				$total_fee_dokter += $vreal_fee_dokter;
				$inap = true;
	   		}
			else // not payble
			{
				$npybl="1";
				if($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs))
        			{
       				   $vreal_fee_dokter3 = 0;
        			}
      				  else
    				{
          			   $vreal_fee_dokter3 = 0;
      				 }
				$tot_not_payble+=$rs->fields['cost_dr'];				
				$atot_not_payble+= $rs->fields['subtot'];	
				$tot_discount +=$rs->fields['discount'];		
				$tpl->assignDynamic('riw', array(
					'VNO'		=> ($ctk)?$no_i:'',  
					'VREAL_FEE_DOKTER'=> $vreal_fee_dokter3,
          'VREAL_FEE_DOKTER3'=> $this->format_money($base,$vreal_fee_dokter3),
					'VBG'		=> ($rs->fields['krl']!='')?$bg_i:'#FFFFCC',
					'VREG_TYPE'	=> $a,
					'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),  
					'VREG'		=> $rs->fields['no_reg'],//($ctk)? /*$this->get_admit_id($rs->fields['regpid'])*/ $rs->fields['no_reg'] : '',  
					'VNM'		=> $nama,  
					'VMSK'		=> ($ctk)?$dp->isodate2string($rs->fields['msk']):'',  
					'VKRL'		=> ($ctk)?$dp->isodate2string($rs->fields['krl']):'',  
					'VKOM'		=> $rs->fields['hdrname'].': '.$rs->fields['description'] . $disctype,  
					'VBILL_NO'	=> $rs->fields['bill_no'],  
					'VBILL_DATE'	=> $rs->fields['bill_date'],  
					//'VHAR'	=> $this->format_money($base,round($rs->fields['amount']/$rs->fields['numcount'],2)),  		
	        			'VHAR'		=> $this->format_money($base,round(($rs->fields['amount']+$rs->fields['potongan'])/$rs->fields['numcount'],2)),
					'VUNI'		=> round($rs->fields['numcount'],0),  
					'VPOT'    	=> $this->format_money($base,$rs->fields['discount']),
					//'VPOT'    => ($rs->fields['ifirm_id']=='')?$rs->fields['potongan']:'0.00',
					'VAMOUNT'	=> $this->format_money($base,$rs->fields['cost_dr']),
					'VWHT'		=> $this->format_money($base,$rs->fields['subtot']),
					'VTOT'    	=> '', //$this->format_money($base,$tot),				
          			'VTR_DATE' => $rs->fields['input_date'],
					'VPOTCC'	=> ($is_cc > 0) ? $this->format_money($base,$rs->fields['cost_dr'] * 0.02) : 0,
					'VFIRM'       => ($rs->fields['ifirm_id'] == '') ? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
				));		
				$tpl->parseConcatDynamic('riw');
				
				$total_fee_dokter3 += $vreal_fee_dokter3;
				$show = false;
				$jalan = true;
			}
			
	   		$rs->moveNext();
	   		
			$no_j++;
		}
		if($pybl=="")
			$tpl->assign('row','');
		if($npybl=="")
			$tpl->assign('riw','');
      		//$tpl->assign('row','<tr><td align="center" colspan="12" class="bgborder">'.$base->getLang('Data Tidak ditemukan').' !!!</td></tr>');	    			
         
        $this->info_rs($base, $tpl);
        $tpl->assign(array(
			'Payble' 	=> $base->getLang('Payable'),
			'Not Payble' 	=> $base->getLang('Not Payable'),
			'Reg_Type'	=> $base->getLang('Tipe Reg'),
	      		'TGL1'		=> $dp->isodate2string($tgls['start']),
	      		'TGL2'		=> $dp->isodate2string($tgls['end']),
	      		'VDOKTER' 	=> $this->_get_doctor_name($base,$doctor_id),
			'VTOT_PAYBLE'	=>$this->format_money($base,$tot_payble),
			'VTOTAL_FEE_DOKTER'=> $this->format_money($base,$total_fee_dokter),
      'VTOTAL_FEE_DOKTER3'=> $this->format_money($base,$total_fee_dokter3),
			'VTOT_NOT_PAYBLE'	=>$this->format_money($base,$tot_not_payble),
			'VATOT_PAYBLE'	=>$this->format_money($base,$atot_payble),
			'VATOT_NOT_PAYBLE'	=>$this->format_money($base,$atot_not_payble),
			'VEMP'		=>($nrs['nurse']!='yes')?"".$base->getLang('DOKTER')."":"P".$base->getLang('PERAWAT')."",
			'VEMP1'		=>($nrs['nurse']!='yes')?"".$base->getLang('Dokter')."":"".$base->getLang('Perawat')."",
			'NOW'			=>$dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
			'VPRINT'	=>$_SESSION['userdata']->real_name,
			'Nama'=>$base->getLang('Nama')." of ",
			'Rawat_Inap'=>$base->getLang('rawat inap'),
			'No.RM'=>$base->getLang('no.rm'),
			'No.Reg'=>$base->getLang('no.reg'),
			'Nama_Pasien'=>$base->getLang('nama pasien'),
			'Tgl_Masuk'=>$base->getLang('tanggal masuk'),
			'Tgl_Keluar'=>$base->getLang('tanggal keluar'),
			'Komponen'=>$base->getLang('komponen'),
			'Harga'=>$base->getLang('harga'),
			'Tutup'=>$base->getLang('tutup'),
			'Pasien_belum_keluar'=>$base->getLang('pasien belum keluar'),
			'Rawat_Jalan'=>$base->getLang('rawat jalan'),
			'Diskon'=>$base->getLang('diskon'),
			'Ket'=>$base->getLang('keterangan'),
			'Jumlah'=>$base->getLang('jumlah'),
			//'RS_Ibu_dan_Anak_Brawijaya_Jakarta'	=>$base->getLang('RS Ibu dan Anak Brawijaya Jakarta'),
			//'DATA_BIAYA_DOKTER'					=>$base->getLang('data biaya dokter'),
			'DATA_BIAYA'=>$base->getLang('data biaya')." of ",
			'VTOTDISKON' => $this->format_money($base,$tot_discount),
      'TOT_DRRS' => $this->format_money($base,$tot_pay_before),
      'TOT_NODRRS' => $this->format_money($base,$tot_notpay_before),
	  'VTOTPOTCC' => $this->format_money($base,$tot_pot_cc),
      'VNONE'     => ($is_excel==1)?'':'none;'
		));
        
		$this->tpl = $tpl;
	}/*}}}*/

	      function sub_doctor_payment_print_new($base)/*{{{*/
  {
//    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    //print_r($this->Q);
    //print_r($this->P);
    $tpl = $base->_get_tpl('doctor_payment_list_print_new.html');
    $checkBpid = $this->get_var('checkBpid');
    $is_excel = $this->get_var('is_excel');
    if ($is_excel == 1) {
      $this->no_format_money = true;
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=rekap_pembayaran_dokter_new.xls');
      //$tpl = $base->_get_tpl('doctor_payment_list_print_excel.html');
          }
    $tpl->defineDynamicBlock('row');
    $tpl->defineDynamicBlock('riw');
    $dp = new dateparse;

    $i = 0;
    $link = "print.php";
    foreach($this->Q as $k => $v){
      if($k == "TMV2") continue;
      $tanda = ($i<=0) ? "?" : "&";
      $link .= $tanda.$k."=".$v;
      $i++;
    }
    $tpl->assign('LINK' , $link);

    $addSqlRegpid = "";
    if($checkBpid) $addSqlRegpid = " AND a.bpid IN ($checkBpid)";

    //$nrs = $this->_get_nurse($base);
    $nrs = array('sql'=>'list_dokter','nurse'=>'no','group'=>$group);
    $tgls      = $this->_get_date_param($base);
    if($this->get_var('is_lab')=="yes"){
                  $sql="SELECT
                    a.regpid,myconcats(d.name_real,d.name_marga) as nama,
                    d.pid,
                    date(a.reg_date) as msk,
                    date(a.discharge_date) as krl,
        e.hdrname,
                    trim(a.description) as description,
                    sum(a.numcount) as numcount,
                    sum(a.discount) as discount,
                    sum(a.amount) as amount,
                    ((a.amount+a.potongan)/a.numcount) as amountperunit,
                    sum(a.potongan)as potongan,
                    a.bill_type,
                    a.bphid,
                    c.ifirm_id,
                    c.is_inpatient
                  FROM
                    v_lab_unbilled a,regpatient c,person d,bill_patient_header e
                  WHERE
                    a.regpid=c.regpid
                    AND c.pid=d.pid
                    AND a.bphid=e.bphid
                    AND date(a.input_date) >= '{$tgls['start']}'
                    AND date(a.input_date) <= '{$tgls['end']}'
                    $addSqlRegpid
        GROUP BY a.regpid,d.name_real,d.name_marga,d.pid,date(a.reg_date),date(a.discharge_date),e.hdrname,trim(a.description),a.numcount,a.discount,a.amount,a.potongan,a.bill_type,c.ifirm_id,c.is_inpatient,a.bphid
                  ORDER BY a.regpid
      ";
    }
    else{
      $doctor_id = @intval($this->get_var('doctor_id'));
      $st=$this->get_var('st');
      if($st==0){
            $addsql="";
            $table="";
            $tpl->assign(array(
          'DISPLAY1' => "",
          'DISPLAY2' => "",
        ));
        }
        elseif($st==1){
            $addsql="AND a.bpid NOT IN (SELECT f.bpid FROM ap_medical_service f)";
            $table=",ap_medical_service f";
            $tpl->assign(array(
          'DISPLAY1' => "none",
          'DISPLAY2' => "",
        ));
        }
        else{
          $addsql="AND a.bpid=f.bpid";
            $table=",ap_medical_service f";
            $tpl->assign(array(
          'DISPLAY1' => "",
          'DISPLAY2' => "none",
        ));
        }

      $add_sqltgl = "$addSqlRegpid AND DATE(h.bill_date) <= '{$tgls['end']}' AND date(h.bill_date) >= '{$tgls['start']}'";
      $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
      $sql = "
        SELECT COALESCE(k.fgname,'UMUM') as fgname,
              a.regpid, a.bpid, a.bill_type, a.bphid, a.ifirm_id, a.bprid, h.bill_no,
                g.bpayid, (CASE WHEN g.is_payble IS TRUE AND ams.amsid IS NOT NULL THEN TRUE ELSE FALSE END) as is_payble,--g.is_payble,--g.cc_status,
              DATE(h.bill_date) as bill_date,
              DATE(a.input_date) as input_date,
              (a.numcount) AS numcount,
              (a.potongan) AS potongan,
              (a.cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) AS cost_dr,
              --(a.amount) AS subtot,

        (CASE WHEN a.is_gross_net = 't' OR a.bphid IN (5) THEN
          cost_dr - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)
            WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN
              (COALESCE(cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
		        ELSE
          --(cost_dr+cost_jp+cost_other+sales_rs)
          --COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_rs, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
					(CASE WHEN a.is_paket IS TRUE AND a.coaid_paket_sales IS NOT NULL THEN
                    COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_paket, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
                  ELSE
                    COALESCE(cost_dr, 0) + COALESCE(cost_jp, 0) + COALESCE(cost_other, 0) + COALESCE(sales_rs, 0) - COALESCE(sales_bahp, 0) - COALESCE(cost_jp, 0) - COALESCE(cost_other, 0)
                  END)
        END) AS subtot,
              a.discount,
              a.bill_type,
              myconcats(d.name_real,d.name_marga) as nama,
              d.pid,
              date(c.reg_date) as msk,
              date(c.discharge_date) as krl,
              e.hdrname,trim(a.description) as description,
              COALESCE(a.doctor_id,c.doctor_id) AS doctor_id_bpr
        ,get_doctor_name(c.doctor_id) as doc_name
        ,c.ifirm_id
        ,c.is_inpatient,h.is_closed, c.no_reg, ams.amsid,
        (CASE WHEN c.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi
            FROM bill_patient_row a
            JOIN regpatient c ON a.regpid=c.regpid
            JOIN person d ON c.pid=d.pid
            LEFT JOIN poly_tdk_list m ON (a.base_id = m.ptiid AND a.bphid = 3)
              LEFT JOIN person n ON (a.doctor_id = n.pid)
              LEFT JOIN emp o ON (n.pid = o.pid)
              LEFT JOIN doctor_dept p ON (o.empid = p.empid AND p.did = 20)
              LEFT JOIN insurance_firm j ON (c.ifirm_id = j.ifirm_id)
              LEFT JOIN firm_group k ON (j.fgid = k.fgid)
            , bill_patient h LEFT JOIN (SELECT DISTINCT MAX(bpayid) as bpayid, bpid, is_payble FROM bill_patient_payment GROUP BY is_payble, bpid) g ON (h.bpid=g.bpid)
						            LEFT JOIN ap_medical_service ams ON h.bpid = ams.bpid AND ams.pid = '{$doctor_id}'
            ,bill_patient_header e
          WHERE a.bpid IS NOT NULL
            AND (COALESCE(cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
            AND a.bphid=e.bphid
            AND COALESCE(a.doctor_id, c.doctor_id) = $doctor_id
            --AND ((CASE WHEN (a.bphid = 5) THEN
                                       --(
                                       --SELECT dd.tester_id
                                        --FROM radiologi_order cc, radiologi_order_mst dd
                                        --WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
                                      -- )
                                  --ELSE
                                    --  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
                                  --END ='{$doctor_id}' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='{$doctor_id}')
                                    --           OR (a.bphid=14 AND a.doctor_id='{$doctor_id}'))

            {SQL_TGL}

            -- AND a.bpid=v.bpid
            AND a.bpid=h.bpid
              ORDER BY COALESCE(k.fgid,1),c.is_inpatient,a.regpid

      ";
    }

    $tmpp = explode('-',$tgls['start']);
    $sqlt = str_replace("{SQL_TGL}"," AND DATE(h.bill_date) < '{$tgls['start']}' ",$sql);
    $sqlt = "SELECT
      SUM(CASE WHEN COALESCE(aa.is_payble,'f')='t' THEN aa.subtot ELSE 0 END) AS amount_pay,
      SUM(CASE WHEN COALESCE(aa.is_payble,'f')='t' THEN 0 ELSE aa.subtot END) AS amount_notpay
      FROM ($sqlt) aa";
    $sql = str_replace('{SQL_TGL}',$add_sqltgl,$sql);

    $rs = $base->dbquery($sql);
    $no_j=1;
    $no_i=0;
    $tot=0;
    $vregpid='';
    $sql_p = "SELECT setup_value FROM global_setup WHERE setup_group ='accounting' AND setup_name = 'pph_doc'";
    $pph = $base->dbGetone($sql_p);
    $show = true;
    $nx = 1;
    $npyb = 1;
    $npybx = 1;
    $total_gross = $total_gross2 = 0;
    $is_asuransi = $subtot_pyb = $subtot_pybx = $is_rawat = $is_verif = $title_kunjungan= $title_kunjungan_lama = "";
    while (!$rs->EOF){
      $ctk=false;
      //$wht = $rs->fields['amount']*$pph;
      //$tot = $rs->fields['amount']-$wht;

      if($rs->fields['regpid']!=$vregpid){
        $ctk=true;
        $show = true;
        $no_i++;
        if($rs->fields['is_inpatient'] == 't') {
          #$bg_i=($no_i%2!='0')?'#F0F0F0':'FFFFFF';
          $bg_i='FFFFFF';
          $a = "Inpatient";
        }
        else{
          #$bg_j=($no_j%2!='0')?'#F0F0F0':'FFFFFF';
          $bg_j='FFFFFF';
          $a = "Outpatient";
        }
      }
      //$nama=($rs->fields['pid']=='0')?$this->_get_patient_bebas_name($base,$rs->fields['regpid']):
      //$this->_get_patient_name($base,$rs->fields['pid']);
      $nama=($rs->fields['pid']=='0')?$this->_get_patient_bebas_name($base,$rs->fields['regpid']): $rs->fields['nama'];
      $vregpid=$rs->fields['regpid'];

        if ($rs->fields['discount'] != 0) $disctype = ' ['.strtoupper($rs->fields['bill_type']).']';
        else $disctype = '';

       //cek CC
       if($vbill_no != $rs->fields['bill_no'])
       {
         $is_cc = $base->dbgetone("SELECT bpayid FROM bill_patient_payment
                      WHERE pay_type = 2 AND cc_status_done = '1' AND bpid = ".$rs->fields['bpid']."
                      LIMIT 1");
       }

       $vbill_no = $rs->fields['bill_no'];

        $tot_pot_cc += ($is_cc > 0) ? ($rs->fields['cost_dr'] * 0.02) : 0;


      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
        $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);
      #if(($rs->fields['is_payble'] == 't') || ($rs->fields['is_closed']=='t')){ // payble
      if($is_rawat != $rs->fields['is_inpatient'] || $fgid != $rs->fields['fgname']){
        $typerawat = '<tr><td colspan="9" class="label td_border">'.($rs->fields['is_inpatient'] == 't' ? $base->getLang('RAWAT INAP') : $base->getLang('RAWAT JALAN')).'</td></tr>';
      }else{
        $typerawat = '';
      }
      if($is_asuransitipe != $rs->fields['is_inpatient'].$rs->fields['fgname']){
      $no_i = 1;
      $is_asuransitipe = $rs->fields['is_inpatient'].$rs->fields['fgname'];
      $title_kunjungan_lama = $title_kunjungan;
      switch($rs->fields['is_inpatient'])
          {
            case 't': $title_kunjungan = $base->getLang('Total Pasien') .' '. $rs->fields['fgname'] .' '. $base->getLang('Rawat Inap');break;
            case 'f': $title_kunjungan = $base->getLang('Total Pasien') .' '. $rs->fields['fgname'] .' '. $base->getLang('Rawat Jalan');break;
            default: $title_kunjungan = '';break;
          }
        $ada_row = 'f';
        if($nx!=1)
          {
            $ada_row = 't';
	    if($npyb > 1){
		$subtot_pyb = '<tr style="font-weight:bold"><td colspan="7" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td></tr><tr><td colspan="9">&nbsp;</td></tr>';
	    }

	    if($npybx > 1){	     
		   $subtot_pybx ='<tr style="font-weight:bold"><td colspan="7" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.$this->format_money($base, $total_gross2).'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td></tr><tr><td colspan="9">&nbsp;</td></tr>';
	    }

	    if($title_kunjungan_lama == 'Total Pasien UMUM Rawat Jalan'){
              $nett_umum_rajal = $total2;
              $gross_umum_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien UMUM Rawat Inap'){
              $nett_umum_ranap = $total2;
              $gross_umum_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Jalan'){
              $nett_bpjs_rajal = $total2;
              $gross_bpjs_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Inap'){
              $nett_bpjs_ranap = $total2;
              $gross_bpjs_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Jalan'){
              $nett_jaminan_rajal = $total2;
              $gross_jaminan_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Inap'){
              $nett_jaminan_ranap = $total2;
              $gross_jaminan_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien INHEALTH Rawat Jalan'){
              $nett_inhealth_rajal = $total2;
              $gross_inhealth_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien INHEALTH Rawat Inap'){
              $nett_inhealth_ranap = $total2;
              $gross_inhealth_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Jalan'){
              $nett_bpjstk_rajal = $total2;
              $gross_bpjstk_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Inap'){
              $nett_bpjstk_ranap = $total2;
              $gross_bpjstk_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN 2024 Rawat Jalan'){
              $nett_jaminan2024_rajal = $total2;
              $gross_jaminan2024_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN 2024 Rawat Inap'){
              $nett_jaminan2024_ranap = $total2;
              $gross_jaminan2024_ranap = $total_gross2;
            }else if($title_kunjungan == 'Total Pasien JAMINAN 2025 Rawat Inap'){
              $nett_jaminan25_ranap = $total2;
              $gross_jaminan25_ranap = $total_gross2;
            }else if($title_kunjungan == 'Total Pasien JAMINAN 2025 Rawat Jalan'){
              $nett_jaminan25_rajal = $total2;
              $gross_jaminan25_rajal = $total_gross2;
            }
          }
          $nx++;
          $total2=$total_gross2=0;
          $vno = 1;
      }else{
       $subtot_pyb = $subtot_pybx ='';
      }
      if($fgid != $rs->fields['fgname']){
        $fgname = '<tr><td colspan="9" class="label td_border">'.$rs->fields['fgname'].'</td></tr>';
      }else
        $fgname = '';

      if ($rs->fields['amsid'] != '') { // payble

        $pybl="1";

	if($npyb == 1)
		$subtot_pyb ='';

        if($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs))
              {
                  if($show == false)
          {
          $vreal_fee_dokter = 0;
          }
          else
          {
           $vreal_fee_dokter = $base->dbGetone("SELECT amount FROM ap_medical_service where bpid = '".$rs->fields['bpid']."' and pid = '".$doctor_id."'");
                }
          $get_jml_cost = $base->dbgetone("SELECT count(*) from
          bill_patient_row where cost_dr <> 0
          and bpid = '".$rs->fields['bpid']."'
          and doctor_id ='".$doctor_id."'");
              }
               else
              {
                $vreal_fee_dokter = '';
            $get_jml_cost = 0;
               }

        $tot_payble += $rs->fields['cost_dr'];
        $atot_payble += $rs->fields['subtot'];
        $tot_discount +=$rs->fields['discount'];
        $tpl->assignDynamic('row', array(
          'VNO'   => ($ctk)?$no_i:'',
          'vrows'   => $get_jml_cost,
          'vertical'  => ($get_jml_cost <= 1) ? "" : 'vertical-align:middle',
             'VINAS'=> ($show == false) ? 'none' : '',
          'VBG'   => ($rs->fields['krl']!='')?$bg_i:'#FFFFCC',
          'VREG_TYPE' => $a,
          'VREAL_FEE_DOKTER'=> $vreal_fee_dokter,
          'VREAL_FEE_DOKTER2'=> $this->format_money($base,$vreal_fee_dokter),
          'VRM'   => $this->get_medical_record_id($rs->fields['pid']),
          'VREG'    => $rs->fields['no_reg'],//($ctk)? /*$this->get_admit_id($rs->fields['regpid'])*/ $rs->fields['no_reg'] :'',
          'VNM'   => $nama,
          'VMSK'    => ($ctk)?$dp->isodate2string($rs->fields['msk']):'',
          'VKRL'    => ($ctk)?$dp->isodate2string($rs->fields['krl']):'',
          'VKOM'    => $rs->fields['hdrname'].': '.$rs->fields['description'] . $disctype,
          'VBILL_NO'  => $rs->fields['bill_no'],
          'VBILL_DATE'  => $rs->fields['bill_date'],
              'VHAR'    => $this->format_money($base,round(($rs->fields['amount']+$rs->fields['potongan'])/$rs->fields['numcount'],2)),
          'VUNI'    => round($rs->fields['numcount'],0),
          'VPOT'      => $this->format_money($base,$rs->fields['discount']),
          'VAMOUNT' => $this->format_money($base,$rs->fields['cost_dr']),
          'VWHT'    => $this->format_money($base,$rs->fields['subtot']),
          'VTOT'      => '',//$this->format_money($base,$tot),
                'VTR_DATE' => $rs->fields['input_date'],
          'VPOTCC'  => ($is_cc > 0) ? $this->format_money($base,$rs->fields['cost_dr'] * 0.02) : 0,
          'VFIRM'       => ($rs->fields['ifirm_id'] == '') ? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
          'SUBTOT'          => $subtot_pyb,
          'TYPERAWAT'       => $typerawat,
          'FGNAME'          => $fgname,
	));
	$npyb++;
        $tpl->parseConcatDynamic('row');
        $show = false;
        $total_fee_dokter += $vreal_fee_dokter;
        $inap = true;
        $is_asuransi = $rs->fields['is_asuransi'];
        //$is_rawat = $rs->fields['is_asuransi'].$rs->fields['is_inpatient'];
        $is_rawat = $rs->fields['is_inpatient'];
        $fgid = $rs->fields['fgname'];
        $total2 += $rs->fields['cost_dr'];

	$tpl->assign(array(
        'SUBTOT_LAST_PYB' => '<tr style="font-weight:bold"><td colspan="7" class="sum td_border" align="right" >'.$title_kunjungan.'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td></tr>',
	    ));

      }
      else // not payble
      {	
	 if($npybx == 1){
		 $subtot_pybx = '';
	}
        $npybl="1";
        if($rs->fields['ifirm_id'] != '' && in_array($rs->fields['ifirm_id'], $arr_ifirm_jaspel_bpjs))
              {
                 $vreal_fee_dokter3 = 0;
              }
                else
            {
                   $vreal_fee_dokter3 = 0;
               }
        $tot_not_payble+=$rs->fields['cost_dr'];
        $atot_not_payble+= $rs->fields['subtot'];
        $tot_discount +=$rs->fields['discount'];
        $tpl->assignDynamic('riw', array(
          'VNO'   => ($ctk)?$no_i:'',
          'VREAL_FEE_DOKTER'=> $vreal_fee_dokter3,
          'VREAL_FEE_DOKTER3'=> $this->format_money($base,$vreal_fee_dokter3),
          'VBG'   => ($rs->fields['krl']!='')?$bg_i:'#FFFFCC',
          'VREG_TYPE' => $a,
          'VRM'   => $this->get_medical_record_id($rs->fields['pid']),
          'VREG'    => $rs->fields['no_reg'],//($ctk)? /*$this->get_admit_id($rs->fields['regpid'])*/ $rs->fields['no_reg'] : '',
          'VNM'   => $nama,
          'VMSK'    => ($ctk)?$dp->isodate2string($rs->fields['msk']):'',
          'VKRL'    => ($ctk)?$dp->isodate2string($rs->fields['krl']):'',
          'VKOM'    => $rs->fields['hdrname'].': '.$rs->fields['description'] . $disctype,
          'VBILL_NO'  => $rs->fields['bill_no'],
          'VBILL_DATE'  => $rs->fields['bill_date'],
          //'VHAR'  => $this->format_money($base,round($rs->fields['amount']/$rs->fields['numcount'],2)),
                'VHAR'    => $this->format_money($base,round(($rs->fields['amount']+$rs->fields['potongan'])/$rs->fields['numcount'],2)),
          'VUNI'    => round($rs->fields['numcount'],0),
          'VPOT'      => $this->format_money($base,$rs->fields['discount']),
          //'VPOT'    => ($rs->fields['ifirm_id']=='')?$rs->fields['potongan']:'0.00',
          'VAMOUNT' => $this->format_money($base,$rs->fields['cost_dr']),
          'VWHT'    => $this->format_money($base,$rs->fields['subtot']),
          'VTOT'      => '', //$this->format_money($base,$tot),
                'VTR_DATE' => $rs->fields['input_date'],
          'VPOTCC'  => ($is_cc > 0) ? $this->format_money($base,$rs->fields['cost_dr'] * 0.02) : 0,
          'VFIRM'       => ($rs->fields['ifirm_id'] == '') ? '' : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
          'SUBTOT'          => $subtot_pybx,
          'TYPERAWAT'       => $typerawat,
          'FGNAME'          => $fgname,
        ));
        $tpl->parseConcatDynamic('riw');
        $is_asuransi = $rs->fields['is_asuransi'];
      //$is_rawat = $rs->fields['is_asuransi'].$rs->fields['is_inpatient'];
      $is_rawat = $rs->fields['is_inpatient'];
      $fgid = $rs->fields['fgname'];
      $total_gross2 += $rs->fields['subtot'];
      $total2 += $rs->fields['cost_dr'];
	$npybx++;
        $total_fee_dokter3 += $vreal_fee_dokter3;
        $show = false;
        $jalan = true;
      }

      	$tpl->assign(array(
        	'SUBTOT_LAST' => '<tr style="font-weight:bold"><td colspan="7" class="sum td_border" align="right" >'.$title_kunjungan.'</td><td class="sum" align="right">'. $this->format_money($base, $total_gross2).'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td></tr>',
	));

        $rs->moveNext();

      $no_j++;
    }
    if($pybl=="")
      $tpl->assign('row','');
    if($npybl=="")
      $tpl->assign('riw','');
          //$tpl->assign('row','<tr><td align="center" colspan="12" class="bgborder">'.$base->getLang('Data Tidak ditemukan').' !!!</td></tr>');    

	 if($title_kunjungan == 'Total Pasien UMUM Rawat Jalan'){
              $nett_umum_rajal = $total2;
              $gross_umum_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien UMUM Rawat Inap'){
              $nett_umum_ranap = $total2;
              $gross_umum_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien BPJS Rawat Jalan'){
              $nett_bpjs_rajal = $total2;
              $gross_bpjs_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien BPJS Rawat Inap'){
              $nett_bpjs_ranap = $total2;
              $gross_bpjs_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien JAMINAN Rawat Jalan'){
              $nett_jaminan_rajal = $total2;
             $gross_jaminan_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien JAMINAN Rawat Inap'){
              $nett_jaminan_ranap = $total2;
              $gross_jaminan_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien INHEALTH Rawat Jalan'){
              $nett_inhealth_rajal = $total2;
              $gross_inhealth_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien INHEALTH Rawat Inap'){
              $nett_inhealth_ranap = $total2;
             $gross_inhealth_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien BPJSTK Rawat Jalan'){
              $nett_bpjstk_rajal = $total2;
              $gross_bpjstk_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien BPJSTK Rawat Inap'){
             $nett_bpjstk_ranap = $total2;
              $gross_bpjstk_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien JAMINAN 2024 Rawat Jalan'){
              $nett_jaminan2024_rajal = $total2;
              $gross_jaminan2024_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien JAMINAN 2024 Rawat Inap'){
              $nett_jaminan2024_ranap = $total2;
              $gross_jaminan2024_ranap = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien KARYAWAN SMHG Rawat Jalan'){
              $nett_karyawan_rajal = $total2;
              $gross_karyawan_rajal = $total_gross2;
            }else if ($title_kunjungan == 'Total Pasien KARYAWAN SMHG Rawat Inap'){
              $nett_karyawan_ranap = $total2;
              $gross_karyawan_ranap = $total_gross2;
            }else if($title_kunjungan == 'Total Pasien JAMINAN 2025 Rawat Inap'){
              $nett_jaminan25_ranap = $total2;
              $gross_jaminan25_ranap = $total_gross2;
            }else if($title_kunjungan == 'Total Pasien JAMINAN 2025 Rawat Jalan'){
              $nett_jaminan25_rajal = $total2;
              $gross_jaminan25_rajal = $total_gross2;
            }


            $total2 = 0;
            $total_gross2 = 0;

//   echo $gross_inhealth_rajal;die();
     $tpl->assign(array(
        'gross_jaminan_rajal'=> $this->format_money($base, $gross_jaminan_rajal + $gross_inhealth_rajal + $gross_bpjstk_rajal + $gross_jaminan25_rajal),
        'nett_jaminan_rajal'=> $this->format_money($base, $nett_jaminan_rajal + $nett_inhealth_rajal + $nett_bpjstk_rajal + $nett_jaminan25_rajal),
        'gross_jaminan_ranap'=> $this->format_money($base, $gross_jaminan_ranap + $gross_inhealth_ranap + $gross_bpjstk_ranap + $gross_jaminan25_ranap),
        'nett_jaminan_ranap'=> $this->format_money($base, $nett_jaminan_ranap + $nett_inhealth_ranap + $nett_bpjstk_ranap),
        'gross_umum_rajal'=> $this->format_money($base, $gross_umum_rajal + $nett_jaminan25_ranap),
        'nett_umum_rajal'=> $this->format_money($base, $nett_umum_rajal),
        'gross_umum_ranap'=> $this->format_money($base, $gross_umum_ranap),
        'nett_umum_ranap'=> $this->format_money($base, $nett_umum_ranap),
        'gross_bpjs_rajal'=> $this->format_money($base, $gross_bpjs_rajal),
        'nett_bpjs_rajal'=> $this->format_money($base, $nett_bpjs_rajal),
        'gross_bpjs_ranap'=> $this->format_money($base, $gross_bpjs_ranap),
        'nett_bpjs_ranap'=> $this->format_money($base, $nett_bpjs_ranap),
        'tot_gross'=> $this->format_money($base, $gross_bpjs_ranap + $gross_bpjs_rajal + $gross_bpjstk_rajal + $gross_bpjstk_ranap + $gross_umum_ranap + $gross_umum_rajal + $gross_jaminan_rajal  + $gross_jaminan_ranap + $gross_inhealth_rajal + $gross_inhealth_ranap + $gross_karyawan_rajal + $gross_karyawan_ranap + $gross_jaminan25_ranap + $gross_jaminan25_rajal),
        'tot_nett'=>$this->format_money($base, $nett_bpjs_ranap + $nett_bpjs_rajal + $nett_bpjstk_rajal + $nett_bpjstk_ranap + $nett_umum_ranap + $nett_umum_rajal + $nett_jaminan_rajal + $nett_jaminan_ranap + $nett_inhealth_rajal + $nett_inhealth_ranap + $nett_karyawan_ranap + $nett_karyawan_rajal + $nett_jaminan25_ranap + $nett_jaminan25_rajal),
      ));


        $this->info_rs($base, $tpl);
        $tpl->assign(array(
      'Payble'  => $base->getLang('Payable'),
      'Not Payble'  => $base->getLang('Not Payable'),
      'Reg_Type'  => $base->getLang('Tipe Reg'),
            'TGL1'    => $dp->isodate2string($tgls['start']),
            'TGL2'    => $dp->isodate2string($tgls['end']),
            'VDOKTER'   => $this->_get_doctor_name($base,$doctor_id),
      'VTOT_PAYBLE' =>$this->format_money($base,$tot_payble),
      'VTOTAL_FEE_DOKTER'=> $this->format_money($base,$total_fee_dokter),
      'VTOTAL_FEE_DOKTER3'=> $this->format_money($base,$total_fee_dokter3),
      'VTOT_NOT_PAYBLE' =>$this->format_money($base,$tot_not_payble),
      'VATOT_PAYBLE'  =>$this->format_money($base,$atot_payble),
      'VATOT_NOT_PAYBLE'  =>$this->format_money($base,$atot_not_payble),
      'VEMP'    =>($nrs['nurse']!='yes')?"".$base->getLang('DOKTER')."":"P".$base->getLang('PERAWAT')."",
      'VEMP1'   =>($nrs['nurse']!='yes')?"".$base->getLang('Dokter')."":"".$base->getLang('Perawat')."",
      'NOW'     =>$dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
      'VPRINT'  =>$_SESSION['userdata']->real_name,
      'Nama'=>$base->getLang('Nama')." of ",
      'Rawat_Inap'=>$base->getLang('rawat inap'),
      'No.RM'=>$base->getLang('no.rm'),
      'No.Reg'=>$base->getLang('No. Reg'),
      'Nama_Pasien'=>$base->getLang('Nama Pasien'),
      'Tgl_Masuk'=>$base->getLang('tanggal masuk'),
      'Tgl_Keluar'=>$base->getLang('tanggal keluar'),
      'Komponen'=>$base->getLang('Komponen'),
      'Harga'=>$base->getLang('harga'),
      'Tutup'=>$base->getLang('tutup'),
      'Pasien_belum_keluar'=>$base->getLang('pasien belum keluar'),
      'Rawat_Jalan'=>$base->getLang('rawat jalan'),
      'Diskon'=>$base->getLang('diskon'),
      'Ket'=>$base->getLang('keterangan'),
      'Jumlah'=>$base->getLang('jumlah'),
      //'RS_Ibu_dan_Anak_Brawijaya_Jakarta' =>$base->getLang('RS Ibu dan Anak Brawijaya Jakarta'),
      //'DATA_BIAYA_DOKTER'         =>$base->getLang('data biaya dokter'),
      'DATA_BIAYA'=>$base->getLang('data biaya')." of ",
      'VTOTDISKON' => $this->format_money($base,$tot_discount),
      'TOT_DRRS' => $this->format_money($base,$tot_pay_before),
      'TOT_NODRRS' => $this->format_money($base,$tot_notpay_before),
    'VTOTPOTCC' => $this->format_money($base,$tot_pot_cc),
      'VNONE'     => ($is_excel==1)?'':'none;'
    ));

    $this->tpl = $tpl;
  }/*}}}*/

####### SUB MENU PENDAPATAN ###############
  function sub_menu_pendapatan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu_report_keuangan.html");
    $tpl->defineDynamicBlock('lst');
    $tpl->Assign('SUBMODULENAME',$base->getLang('Pendapatan Unit Penunjang'));
    $menus = array(
        $base->getLang('Laboratorium')=> '?mod=keuangan_pendapatan&cmd=pendapatan_lab&' . MYSID,
        $base->getLang('Radiologi')=> '?mod=keuangan_pendapatan&cmd=pendapatan_rad&' . MYSID,
        );
    
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
            'AHREF' => $v,
            'TITLE' => $k
            ));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

########## PENDAPATAN LABORATORIUM #######################

	function sub_pendapatan_lab($base)/*{{{*/
  {
  
  	 //$base->db->debug = true;
  
		$tpl = $base->_get_tpl('any_var.html');
    
    $t   = $this->sub_pendapatan_lab_form($base);
    $tpl_frm = $t['tpl'];
    $tgl1 = $t['start'];
    $tgl2 = $t['end'];
    
    $tpl->assign('ANY',$tpl_frm,'template');
    $tpl->parseConcat();
    if (($this->get_var('dolist') != '')&&($this->errormsg == ''))
    {
      $this->sub_lab_unbilled($base);
      $tpl_lst = $this->tpl;
      $tpl->assign('ANY',$tpl_lst,'template');
      $tpl->parseConcat();
    }


	
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_lab_unbilled($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('lab_payment_list_one.html');
    $tpl->defineDynamicBlock('row');
		$pid = str_replace("-","",$this->get_var('pid'));		
		$regpid = preg_replace("/\D/","",$this->get_var('regpid'));   
		$regpid = $this->get_reg_id($base,$regpid);
		$nama = strtolower($this->get_var('nama'));
		
    $tgls = $this->_get_date_param($base);
    
    $dp = new dateparse;
    
        $date1	= $this->get_var('tgl1',date('d-m-Y'));		
		$date2	= $this->get_var('tgl2',date('d-m-Y'));	
        
		$tgl_start = explode("-",$date1);
		$tgl_end = explode("-",$date2);
				
        $tpl->assign(array(
            'D' => $tgl_start[0],
            'M' => $tgl_start[1],
            'Y' => $tgl_start[2],
            'D2' => $tgl_end[0],
            'M2' => $tgl_end[1],
            'Y2' => $tgl_end[2],
        ));
		
    $tpl->assign(array(
      'TGL1' => $date1,
      'TGL2' => $date2,
      'VDOKTER' => $rs->fields['nama'],
      'DOC_ID' => $doctor_id,
      'SID'    => MYSID,
	  
	  'No. RM'	=> $base->getLang('No. RM'),
	  'Nama Pasien'	=> $base->getLang('Nama Pasien'),
	  'No. REG'	=> $base->getLang('No REGistrasi'),
	  'Total Biaya'	=> $base->getLang('Jumlah Total'),
	  'DATA PENDAPATAN DARI TRANSAKSI LABORATORIUM'	=> $base->getLang('Data Pendapatan Dari Transaksi Laboratorium'),
	  'Fungsi'	=> $base->getLang('Fungsi'),
	  'Tanggal Masuk'	=> $base->getLang('Tanggal Masuk'),
	  'Tanggal Keluar'	=> $base->getLang('Tanggal Keluar'),
	  'Lihat Detail Komponen Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),

    ));

	$addwhere = ($pid!='') ? ' AND d.pid='.$pid : '';
	$addwhere .= ($regpid!='') ? ' AND c.regpid='.$regpid : '';
	$addwhere .= ($nama!='') ? " AND LOWER(d.name_real) LIKE '%%".$nama."%%'" : '';
    //total
    $sql = "SELECT
              SUM(a.total_amount) AS subtot
            FROM
              v_lab_unbilled a,regpatient c,person d
            WHERE
              a.regpid=c.regpid AND c.pid=d.pid AND
              date(a.input_date) >= '$date1' AND
              date(a.input_date) <= '$date2'
             ";
	$sql .= $addwhere;
	#echo $sql;
    $alltot = $base->dbGetOne($sql);

    //list detail
    $sql = "SELECT
              a.regpid,
              SUM(a.total_amount) AS subtot,
              myconcats(d.name_real,d.name_marga) as nama,d.pid,date(a.reg_date) as msk,date(a.discharge_date) as krl
            FROM
              v_lab_unbilled a,regpatient c,person d
            WHERE
              a.regpid=c.regpid AND c.pid=d.pid AND
              date(a.input_date) >= '$date1' AND
              date(a.input_date) <= '$date2'
			  ";
	$sql .= $addwhere;
	$sql .= "
            GROUP BY a.regpid,nama,d.pid,msk,krl
            ORDER BY a.regpid";
	//echo $sql;
	
	
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

	//echo $sql;
   //$rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $tot = 0;
    while (!$rs->EOF)
    {
	
      $nama=($rs->fields['pid']=='0')?$this->_get_patient_bebas_name($base,$rs->fields['regpid']):
        $this->_get_patient_name($base,$rs->fields['pid']);

      $tot += @floatval($rs->fields['subtot']);
      $tpl->assignDynamic('row', array(
        'DOC_ID' => $doctor_id,
        'SID'    => MYSID,
        'REGPID' => $rs->fields['regpid'],
        'PID'    => $rs->fields['pid'],
        'VRM'    => $this->get_medical_record_id($rs->fields['pid']),
        'VREG'   => $this->get_admit_id($rs->fields['regpid']),
        'VNAME'  => $nama,
        'VSUB'   => $this->format_money($base,$rs->fields['subtot']),
		'VTGLM'	 => $dp->isodate2string($rs->fields['msk']),
		'VTGLK'	 =>	$dp->isodate2string($rs->fields['krl']),
		'VBG'	 => ($rs->fields['krl']=='')?'#FFFFCC':'#F5F5F5',
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign(array(
      'VSUBTOTAL' => $this->format_money($base,$tot),
      'VTOTAL'    => $this->format_money($base,$alltot)
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_pendapatan_lab_form($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pendapatan_lab_form.html');
	
		$dp= new dateparse;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$nama = $this->get_var('nama');
        
        $date1	= $this->get_var('tgl1',date('d-m-Y'));		
		$date2	= $this->get_var('tgl2',date('d-m-Y'));	
				
        $tpl->assign(array(
            'tgl1' => $date1,
            'tgl2' => $date2,
        ));
		
    	$errordis = "none";
		
        if($date2 < $date1)
        {
        	$this->errormsg = $base->getLang('Tanggal pertama Tidak boleh lebih besar dari tanggal kedua');
            $errordis = "";
        }
        $tpl->Assign(array(
        'ERRORMSG' => $this->errormsg,
        'ERRORDIS' => $errordis,
	  'PID'		=> $this->get_var('pid'),
	  'LIHAT_PENDAPATAN_DARI_TRANSAKSI_LABORATORIUM'=>$base->getlang('Lihat Pendapatan Dari Transaksi Laboratorium'),
	  'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
	  'No.Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
	  'No.Registrasi'=>$base->getlang('No.Registrasi'),
	  'Nama_Pasien'=>$base->getlang('Nama Pasien'),
	  'Sampai'=>$base->getlang('Sampai'),
	  'Lihat'=>$base->getlang('Lihat'),
	  'REGPID'	=> $regpid,
	  'NAMA'	=> $nama,
	        //'LSTDOKTER' => $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"')
    ));
		return array('tpl'=>$tpl,'start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
	}/*}}}*/

	function sub_lab_list_payment_detail($base)/*{{{*/
  {
    //$nrs = $this->_get_nurse($base);
	$is_printable = $this->get_var('is_printable');
	if($is_printable=='')
	{
		$tpl = $base->_get_tpl('doctor_payment_list_detail.html');
	}
	else
	{
		$tpl = $base->_get_tpl('detail_lab_list_bill_print.html');
	}
	
    $tpl->defineDynamicBlock('row');

    $tgls      = $this->_get_date_param($base);
    //$doctor_id = @intval($this->get_var('doctor_id'));
    $regpid    = @intval($this->get_var('regpid'));
    $pid       = @intval($this->get_var('pid'));
    
    $nama=($pid=='0')?$this->_get_patient_bebas_name($base,$regpid):
        $this->_get_patient_name($base,$pid);


    $sql = "SELECT a.*,b.hdrname
            FROM v_lab_unbilled a,bill_patient_header b 
            WHERE 
              a.bphid=b.bphid AND
              date(a.input_date) >= '{$tgls['start']}' AND
              date(a.input_date) <= '{$tgls['end']}' AND
              a.regpid='$regpid'
            ";
	#echo $sql;
    $rs = $rs2 = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $i   = 0;
    $tot = 0;
    while (!$rs->EOF)
    {
      if (@floatval($rs->fields['numcount']) <= 0)
      {
        $rs->moveNext();continue;
      }
      $i++;
      $tot += $rs->fields['total_amount'];
      $tpl->assignDynamic('row', array(
        'VNUM'    => $i,
        //'VDESC'   => $rs->fields['hdrname'].': '.$rs->fields['description'],
		'VDESC'   => $rs->fields['description'],
        'VHRG'    => $this->format_money($base,round(($rs->fields['total_amount']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
        'VUNIT'   => round($rs->fields['numcount'],0),
        'VPOT'    => $rs->fields['discount'],
        'VSUBTOT' => $this->format_money($base,$rs->fields['total_amount'])
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign(array(
      'VNAMA' => $nama,
      'VRM'   => $this->get_medical_record_id($pid),
      'VREG'  => $this->get_admit_id($regpid),
      'VTOTAL'=> $this->format_money($base,$tot),
      'VKET'  => ''
    ));
	
	// ADDITIONAL buat printout;
	$i = 0;
	foreach($this->Q as $k => $v)
	{
		if($k==$base->kcfg['sess_name']) continue;
		$tanda = ($i<=0) ? '?' : '&';
		$location .= $tanda.$k."=".$v;
		$i++;
	}
	$location .= "&is_printable=yes";
	$tpl->assign(array(
		'FRAME_LOC'	=> $location,
	));
	
	/* -------------------------- */
	/* -------------------------- */
	
	$sql = "SELECT 	a.*, b.name_real, b.addr_str, b.contact_person
					,age(b.date_birth) as age
			FROM 	regpatient a, person b
			WHERE 	a.pid=b.pid
					
					AND regpid=".$regpid;
	$rs  = $base->dbQuery($sql);
	$umur= str_replace("years",'THN',str_replace("mons",'BLN',str_replace("days",'HR',$rs->fields['age'])));
	
	$dp = new dateparse;
    // FOR printout header
	$reg_date = explode(" ",$rs->fields['reg_date']);
	$discharge_date = explode(" ",$rs->fields['discharge_date']);
	
	$now = "Tangerang, ".$dp->isodate2string(date("Y-m-d"))."<br>";
	$petugas = $_SESSION['userdata']->real_name;
	
	$tpl->assign(array(
		'NOREG'		=> $this->add_zero($regpid, 6),
		'NKW'		=> '-',
		'NOPID'		=> $this->get_medical_record_id($pid),
		'REGDATE'	=> $dp->isodate2string($reg_date[0]),
		'DISCDATE'	=> $dp->isodate2string($discharge_date[0]),
		'NAMA'		=> $this->_get_patient_name($base,$pid),
		'VUMUR'		=> $umur,
		'ADDR'		=> $rs->fields['addr_str'],
		'PAID_BY'	=> $rs->fields['contact_person'],
		'P_FIRMNAME'	=> $this->get_firm_name($base, $rs->fields['ifirm_id']),
		'P_ASSURANCEID'	=> $rs->fields['nopeg'],
		'TANGGAL'	=> $dp->isodate2string(date("Y-m-d")),
		'JAM'		=> date("H").":".date("i"),
		'VNOW'		=> $now,
		'ROW_PETUGAS'	=> $petugas,
	));
	
    $this->tpl = $tpl;
  }/*}}}*/

########## PENDAPATAN RADIOLOGI #######################
	function sub_pendapatan_rad($base)/*{{{*/
  {

//    $base->db->debug =true;    
  
		$tpl = $base->_get_tpl('any_var.html');
    
    $t   = $this->sub_pendapatan_rad_form($base);
    $tpl_frm = $t['tpl'];
    //$tgl1 = $t['start'];
   // $tgl2 = $t['end'];
    $tgl1	= $this->get_var('tgl1',date('d-m-Y'));		
	$tgl2	= $this->get_var('tgl2',date('d-m-Y'));	
        		
                
    $tpl->assign('ANY',$tpl_frm,'template');
    $tpl->parseConcat();

    if (($this->get_var('dolist') != '')&&($this->errormsg == ''))
    {
          $this->sub_rad_unbilled($base);
          $tpl_lst = $this->tpl;
          $tpl->assign('ANY',$tpl_lst,'template');
          $tpl->parseConcat();
    }

    $this->tpl = $tpl;
  }/*}}}*/
	
  function sub_rad_unbilled($base)/*{{{*/
  {
    if($this->get_var('is_xls')==1){
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pendapatan_transaksi_radiologi.xls');
	$tpl = $base->_get_tpl('rad_payment_list_one_xls.html');
    }else{
	$tpl = $base->_get_tpl('rad_payment_list_one.html');        
    }
	
	#if($_SESSION['userdata']->pid=='1') $base->db->debug =true;

    $tpl->defineDynamicBlock('row');

    $tgls = $this->_get_date_param($base);     
    $dp = new dateparse;    
    
    $date1	= $this->get_var('tgl1',date('d-m-Y'));		
	$date2	= $this->get_var('tgl2',date('d-m-Y'));	
    
	$tgl_start = explode("-",$date1);
	$tgl_end = explode("-",$date2);
			
	$tpl->assign(array(
		'D' => $tgl_start[0],
		'M' => $tgl_start[1],
		'Y' => $tgl_start[2],
		'D2' => $tgl_end[0],
		'M2' => $tgl_end[1],
		'Y2' => $tgl_end[2],
	));
		
    $tpl->assign(array(
      'TGL1' => $date1,
      'TGL2' => $date2,
      'VDOKTER' => $rs->fields['nama'],
      'DOC_ID' => $doctor_id,
      'SID'    => MYSID,
	  
	  'No. RM'	=> $base->getLang('No. RM'),
	  'Nama Pasien'	=> $base->getLang('Nama Pasien'),
	  'No. REG'	=> $base->getLang('No REGistrasi'),
	  'Total Biaya'	=> $base->getLang('Jumlah Total'),
	  'DATA PENDAPATAN DARI TRANSAKSI RADIOLOGI'	=> $base->getLang('Data Pendapatan Dari Transaksi Radiologi'),
	  'Fungsi'	=> $base->getLang('Fungsi'),
	  'Tanggal Masuk'	=> $base->getLang('Tanggal Masuk'),
	  'Tanggal Keluar'	=> $base->getLang('Tanggal Keluar'),
	  'Lihat Detail Komponen Biaya'=> $base->getLang('Lihat Detail Komponen Biaya'),

    ));
    /*
    //total
    $sql = "SELECT
              SUM(a.total_amount) AS subtot
            FROM
              v_rad_unbilled a,regpatient c,person d
            WHERE
              a.regpid=c.regpid AND c.pid=d.pid AND
              date(a.input_date) >= '$date1' AND
              date(a.input_date) <= '$date2'
             ";
    //$alltot = $base->dbGetOne($sql);

    //list detail
    $sql = "SELECT a.regpid,
              SUM(a.total_amount) AS subtot,
              myconcats(d.name_real,d.name_marga) as nama,d.pid,date(a.reg_date) as msk,date(a.discharge_date) as krl,c.nama_bebas
            FROM
              v_rad_unbilled a,regpatient c,person d
            WHERE
              a.regpid=c.regpid AND c.pid=d.pid AND
              date(a.input_date) >= '$date1' AND
              date(a.input_date) <= '$date2'
            GROUP BY a.regpid,nama,d.pid,msk,krl,c.nama_bebas
            ORDER BY a.regpid";
    */
    
    if($this->get_var('ct')=='yes')$add_ct_scan = " AND ro.rsid BETWEEN 987 AND 1010";
     
    $sql = "SELECT (a.amount+a.potongan) AS subtot, (a.amount+a.potongan)/a.numcount AS harga, a.description, a.numcount, b.no_reg, b.pid, b.regpid,
					CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END AS nama_pasien, dok.name_real AS nama_dok,
					CASE WHEN b.is_inpatient='t' THEN 'RAWAT INAP' 
						 WHEN b.is_inpatient='f' THEN 'RAWAT JALAN'
						 WHEN b.pid=0 THEN 'PASIEN LUAR' END AS tipe_pasien,
					CASE WHEN py.pay_type=1 THEN 'Cash' 
						 WHEN py.pay_type=2 THEN 'Credit Card' 
						 WHEN py.pay_type=3 THEN 'Asuransi' 
						 WHEN py.pay_type=4 THEN 'Perusahaan'
						 WHEN py.pay_type=5 THEN 'Uang Muka'
						 WHEN py.pay_type=6 THEN 'All Diskon'
                         WHEN py.pay_type ISNULL AND b.ifirm_id>0 THEN 'Asuransi'
                         WHEN a.bpid ISNULL THEN 'Belum Bayar'
						 ELSE '-' END AS cara_bayar,
						 b.reg_date AS tgl_msk, b.discharge_date AS tgl_keluar, b.pid
			FROM bill_patient_row a 
			INNER JOIN regpatient b ON(a.regpid=b.regpid)
            INNER JOIN radiologi_order ro ON(ro.roid=a.bill_id $add_ct_scan)
			LEFT JOIN person c ON(b.pid=c.pid)
			LEFT JOIN person dok ON(dok.pid=ro.tester_id)
			LEFT JOIN (SELECT bpid, MIN(pay_type) AS pay_type 
                       FROM bill_patient_payment
                       GROUP BY bpid) py ON(py.bpid=a.bpid)
			WHERE bphid=5 AND date(a.input_date) >= '$date1' AND date(a.input_date) <= '$date2'
			ORDER BY a.regpid, a.bprid";
    
    
    if($this->get_var('is_xls')==1){
        
        $rs = $base->dbQuery($sql);
        $this->no_format_money = true;
    }else{

            $p = new TeraNavbar($base);
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
              $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        
    }

//    $rs = $base->dbquery($sql);


    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $tot = 0;
	
    while (!$rs->EOF)
    {
	  $vno_rm = ($rs->fields['pid'] != 0)?$this->get_medical_record_id($rs->fields['pid']):"<em>Px Bebas</em>";
	 
      $tot += @floatval($rs->fields['subtot']);
      
      $tpl->assignDynamic('row', array(
            'DOC_ID' => $rs->fields['nama_dok'],
            'SID'    => MYSID,
            'VTIND'  => $rs->fields['description'],
            'VJUM'   => $rs->fields['numcount']*1,
            'VTHRG'  => ($this->get_var('is_xls')==1)?$rs->fields['harga']*1:$this->format_money($base,$rs->fields['harga']),
            'REGPID' => $rs->fields['regpid'],
            'PID'    => $rs->fields['pid'],
            'VRM'    => $vno_rm,
            'VREG'   => $rs->fields['no_reg'],
            'VNAME'  => $rs->fields['nama_pasien'],
            'VTIPE'  => $rs->fields['tipe_pasien'],
            'CABAY'  => $rs->fields['cara_bayar'],
            'VSUB'   => ($this->get_var('is_xls')==1)?$rs->fields['subtot']*1:$this->format_money($base,$rs->fields['subtot']),
    		'VTGLM'	 => date('d-M-Y',strtotime($rs->fields['tgl_msk'])),
    		'VTGLK'	 =>	($rs->fields['tgl_keluar']=='')?'Belum Keluar':date('d-M-Y',strtotime($rs->fields['tgl_keluar'])),
            'VDOK'   => $rs->fields['nama_dok'],
    		'VBG'	 => ($rs->fields['tgl_keluar']=='')?'#FFFFCC':'#F5F5F5',
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $sqlc = "SELECT SUM(x.subtot) as total
					 FROM (".$sql.") x ";
	$alltot = $base->dbGetOne($sqlc);
    $tpl->Assign(array(
      'VSUBTOTAL' => $this->format_money($base,$tot),
      'VTOTAL'    => $this->format_money($base,$alltot)
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_pendapatan_diagnostik($base)/*{{{*/
  {
    if($this->get_var('is_xls')==1){
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pendapatan_diagnostik.xls');
    } 
	$tpl = $base->_get_tpl('laporan_pendapatan_diagnostik.html');
    
	
	#if($_SESSION['userdata']->pid=='1') $base->db->debug =true;

    $tpl->defineDynamicBlock(array('row','search'));

    $tgls = $this->_get_date_param($base);     
    $dp = new dateparse;    
    
    $date1	= $this->get_var('tgl1',date('d-m-Y'));	
	$date2	= $this->get_var('tgl2',date('d-m-Y'));	
    
	$tgl_start = explode("-",$date1);
	$tgl_end = explode("-",$date2);
	
    if($this->get_var('is_xls')==1)$tpl->assign('search','');
    
	$tpl->assign(array(
		'D' => $tgl_start[0],
		'M' => $tgl_start[1],
		'Y' => $tgl_start[2],
		'D2' => $tgl_end[0],
		'M2' => $tgl_end[1],
		'Y2' => $tgl_end[2],
	));
		
    $tpl->assign(array(
          'TGL1'                        => $date1,
          'TGL2'                        => $date2,
          'VDOKTER'                     => $rs->fields['nama'],
          'DOC_ID'                      => $doctor_id,
          'SID'                         => MYSID,
    	  'No. RM'	                    => $base->getLang('No. RM'),
    	  'Nama Pasien'	                => $base->getLang('Nama Pasien'),
    	  'No. REG'	                    => $base->getLang('No REGistrasi'),
    	  'Total Biaya'	                => $base->getLang('Jumlah Total'),
    	  'Fungsi'	                    => $base->getLang('Fungsi'),
    	  'Tanggal Masuk'	            => $base->getLang('Tanggal Masuk'),
    	  'Tanggal Keluar'	            => $base->getLang('Tanggal Keluar'),
    	  'Lihat Detail Komponen Biaya' => $base->getLang('Lihat Detail Komponen Biaya'),
          'VTGL1'                       => $date1,
          'VTGL2'                       => $date2
    ));

    //total
    $sql = "SELECT
              SUM(a.amount+a.potongan) AS subtot
            FROM bill_patient_row a
            INNER JOIN patient_tindakan b ON(a.bill_id=b.ptid)
            INNER JOIN (SELECT a.ptiid 
            			FROM poly_tdk_list a,poly_tdk_sub b 
                        WHERE a.ptsid=b.ptsid AND b.did=252) tdk ON(tdk.ptiid=b.ptiid)
            WHERE
              date(a.input_date) >= '$date1' AND
              date(a.input_date) <= '$date2'
             ";
    $alltot = $base->dbGetOne($sql);

    $sql = "SELECT (a.amount+a.potongan) AS subtot, c.no_reg, c.pid, a.description, a.numcount, (a.amount+a.potongan) /a.numcount AS harga,
            		CASE WHEN c.pid=0 THEN c.nama_bebas ELSE e.name_real END AS nama_pasien, 
                    CASE WHEN a.doctor_id=0 THEN 'Tidak Ada Dokter' ELSE dok.name_real END AS nama_dokter,
                    CASE WHEN c.is_inpatient='t' THEN 'RAWAT JALAN'
                         WHEN c.is_inpatient='f' THEN 'RAWAT INAP'
                         WHEN c.pid=0 THEN 'PASIEN LUAR' END AS tipe_pasien,
                    CASE WHEN py.pay_type=1 THEN 'Cash' 
                         WHEN py.pay_type=2 THEN 'Credit Card' 
                         WHEN py.pay_type=3 THEN 'Asuransi' 
                         WHEN py.pay_type=4 THEN 'Perusahaan'
                         WHEN py.pay_type=5 THEN 'Uang Muka'
                         WHEN py.pay_type=6 THEN 'All Diskon'
                         WHEN py.pay_type ISNULL AND a.ifirm_id>0 THEN 'Asuransi'
                         WHEN a.bpid ISNULL THEN 'Belum Bayar'
                         ELSE '-' END AS cara_bayar, c.reg_date AS tgl_masuk, c.discharge_date AS tgl_keluar
            FROM bill_patient_row a
            INNER JOIN patient_tindakan b ON(a.bill_id=b.ptid)
            INNER JOIN ( SELECT a.ptiid 
            			FROM poly_tdk_list a,poly_tdk_sub b 
                        WHERE a.ptsid=b.ptsid AND b.did=252) tdk ON(tdk.ptiid=b.ptiid)
            INNER JOIN regpatient c ON(a.regpid=c.regpid)
            INNER JOIN person e ON(c.pid=e.pid)
            INNER JOIN person dok ON(a.doctor_id=dok.pid)
            LEFT JOIN (SELECT bpid, MIN(pay_type) AS pay_type 
                       FROM bill_patient_payment
                       GROUP BY bpid) py ON(py.bpid=a.bpid)
			WHERE date(a.input_date) >= '$date1' AND date(a.input_date) <= '$date2'
			ORDER BY a.regpid, a.bprid";
  
    if($this->get_var('is_xls')==1){
        
        $rs = $base->dbQuery($sql);
        $this->no_format_money = true;
        
    }else{

            $p = new TeraNavbar($base);
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
              $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        
    }

//    $rs = $base->dbquery($sql);


    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $tot = 0;
	
    while (!$rs->EOF)
    {
	  $vno_rm = ($rs->fields['pid'] != 0)?$this->get_medical_record_id($rs->fields['pid']):"<em>Px Bebas</em>";
	 
      $tot += @floatval($rs->fields['subtot']);
      
      $tpl->assignDynamic('row', array(
            'DOC_ID' => $rs->fields['nama_dok'],
            'SID'    => MYSID,
            'VTIND'  => $rs->fields['description'],
            'VJUM'   => $rs->fields['numcount']*1,
            'VTHRG'  => ($this->get_var('is_xls')==1)?$rs->fields['harga']*1:$this->format_money($base,$rs->fields['harga']),
            'REGPID' => $rs->fields['regpid'],
            'PID'    => $rs->fields['pid'],
            'VRM'    => $vno_rm,
            'VREG'   => $rs->fields['no_reg'],
            'VNAME'  => $rs->fields['nama_pasien'],
            'CABAY'  => $rs->fields['cara_bayar'],
            'VSUB'   => ($this->get_var('is_xls')==1)?$rs->fields['subtot']*1:$this->format_money($base,$rs->fields['subtot']),
    		'VTGLM'	 => date('d-M-Y',strtotime($rs->fields['tgl_masuk'])),
    		'VTGLK'	 =>	($rs->fields['tgl_keluar']=='')?'Belum Keluar':date('d-M-Y',strtotime($rs->fields['tgl_keluar'])),
            'VDOK'   => $rs->fields['nama_dokter'],
    		'VBG'	 => ($rs->fields['tgl_keluar']=='')?'#FFFFCC':'#F5F5F5',
            
      ));
      
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign(array(
      'VSUBTOTAL' => $this->format_money($base,$tot),
      'VTOTAL'    => $this->format_money($base,$alltot)
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  //last modified by cv 10-04-15, pake did, supaya bisa dipake buat poli obgyn dan poli anak 
  function sub_pendapatan_gigi($base)/*{{{*/
  {
        $did = $this->get_var('did',4);
        if($this->get_var('is_xls')==1){
    			header('content-type: application/vnd.ms-excel');
    			header('Content-Disposition: attachment; filename=laporan_pendapatan_gigi.xls');
        } 
    	$tpl = $base->_get_tpl('laporan_pendapatan_gigi.html');
        
    	//if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
    
        $tpl->defineDynamicBlock(array('row','search'));
    
        $tgls = $this->_get_date_param($base);     
        $dp = new dateparse;    
        
        $date1	= $this->get_var('tgl1',date('d-m-Y'));	
    	$date2	= $this->get_var('tgl2',date('d-m-Y'));	
        
    	$tgl_start = explode("-",$date1);
    	$tgl_end = explode("-",$date2);
    	
        if($this->get_var('is_xls')==1)$tpl->assign('search','');
        
    	$tpl->assign(array(
    		'D' => $tgl_start[0],
    		'M' => $tgl_start[1],
    		'Y' => $tgl_start[2],
    		'D2' => $tgl_end[0],
    		'M2' => $tgl_end[1],
    		'Y2' => $tgl_end[2],
    	));
		
        $tpl->assign(array(
              'TGL1'                        => $date1,
              'TGL2'                        => $date2,
              'VDOKTER'                     => $rs->fields['nama'],
              'DOC_ID'                      => $doctor_id,
              'SID'                         => MYSID,
        	  'No. RM'	                    => $base->getLang('No. RM'),
        	  'Nama Pasien'	                => $base->getLang('Nama Pasien'),
        	  'No. REG'	                    => $base->getLang('No REGistrasi'),
        	  'Total Biaya'	                => $base->getLang('Jumlah Total'),
        	  'Fungsi'	                    => $base->getLang('Fungsi'),
        	  'Tanggal Masuk'	            => $base->getLang('Tanggal Masuk'),
        	  'Tanggal Keluar'	            => $base->getLang('Tanggal Keluar'),
        	  'Lihat Detail Komponen Biaya' => $base->getLang('Lihat Detail Komponen Biaya'),
              'VTGL1'                       => $date1,
              'VTGL2'                       => $date2,
              'VDID'                        => $did,
              'TITLE'                       => $base->getLang('Laporan Pendapatan ').ucwords(strtolower($base->dbGetOne("SELECT name_formal FROM department WHERE did =".$did))),
        ));

        //total
        $sql = "SELECT
              SUM(a.amount+a.potongan) AS subtot
            FROM bill_patient_row a
            INNER JOIN patient_tindakan b ON(a.bill_id=b.ptid)
            INNER JOIN (SELECT a.ptiid 
            			FROM poly_tdk_list a,poly_tdk_sub b 
                        WHERE a.ptsid=b.ptsid AND b.did=".$did.") tdk ON(tdk.ptiid=b.ptiid)
            WHERE
              date(a.input_date) BETWEEN '".$date1."' AND '".$date2."'
             ";
        $alltot = $base->dbGetOne($sql);

        $sql = "SELECT (a.amount+a.potongan) AS subtot, c.no_reg, c.pid, a.description, a.numcount, (a.amount+a.potongan+a.discount) AS tagihan, a.discount,
            		CASE WHEN c.pid=0 THEN c.nama_bebas ELSE e.name_real END AS nama_pasien, 
                    CASE WHEN a.doctor_id=0 THEN 'Tidak Ada Dokter' ELSE dok.name_real END AS nama_dokter,
                    CASE WHEN c.is_inpatient='t' THEN 'RAWAT JALAN'
                         WHEN c.is_inpatient='f' THEN 'RAWAT INAP'
                         WHEN c.pid=0 THEN 'PASIEN LUAR' END AS tipe_pasien,
                    CASE WHEN py.pay_type=1 THEN 'Cash' 
                         WHEN py.pay_type=2 THEN 'Credit Card' 
                         WHEN py.pay_type=3 THEN 'Asuransi' 
                         WHEN py.pay_type=4 THEN 'Perusahaan'
                         WHEN py.pay_type=5 THEN 'Uang Muka'
                         WHEN py.pay_type=6 THEN 'All Diskon'
                         WHEN py.pay_type ISNULL AND a.ifirm_id>0 THEN 'Asuransi'
                         WHEN a.bpid ISNULL THEN 'Belum Bayar'
                         ELSE '-' END AS cara_bayar, c.reg_date AS tgl_masuk, c.discharge_date AS tgl_keluar
            FROM bill_patient_row a
            INNER JOIN patient_tindakan b ON(a.bill_id=b.ptid)
            INNER JOIN ( SELECT a.ptiid 
            			FROM poly_tdk_list a,poly_tdk_sub b 
                        WHERE a.ptsid=b.ptsid AND b.did=".$did.") tdk ON(tdk.ptiid=b.ptiid)
            INNER JOIN regpatient c ON(a.regpid=c.regpid)
            INNER JOIN person e ON(c.pid=e.pid)
            INNER JOIN person dok ON(a.doctor_id=dok.pid)
            LEFT JOIN (SELECT bpid, MIN(pay_type) AS pay_type 
                       FROM bill_patient_payment
                       GROUP BY bpid) py ON(py.bpid=a.bpid)
			WHERE date(a.input_date) BETWEEN  '".$date1."' AND '".$date2."'
			ORDER BY a.regpid, a.bprid";

        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=pendapatan_gigi&did=".$did." ";
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        if ($this->get_var('is_xls')==1)
        {
          $rs = $base->dbquery($sql); //ngga ada paging
          $this->no_format_money = true;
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
        
        if ($this->get_var('is_xls')==1)
            $tpl->assign('PREVNEXT','');
        
        if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];

        if ($rs->EOF)
        {
          $tpl->assign('row','');
        }
        $tot = 0;
	
        while (!$rs->EOF)
        {
            $vno_rm = ($rs->fields['pid'] != 0)?$this->get_medical_record_id($rs->fields['pid']):"<em>Px Bebas</em>";
            
            $tot += @floatval($rs->fields['subtot']);
      
            $tpl->assignDynamic('row', array(
                'DOC_ID' => $rs->fields['nama_dok'],
                'SID'    => MYSID,
                'VTIND'  => $rs->fields['description'],
                'VJUM'   => $rs->fields['numcount']*1,
                'VTHRG'  => ($this->get_var('is_xls')==1)?$rs->fields['tagihan']*1:$this->format_money($base,$rs->fields['tagihan']),
                'VDISC'  => ($this->get_var('is_xls')==1)?$rs->fields['discount']*1:$this->format_money($base,$rs->fields['discount']),
                'REGPID' => $rs->fields['regpid'],
                'PID'    => $rs->fields['pid'],
                'VRM'    => $vno_rm,
                'VREG'   => $rs->fields['no_reg'],
                'VNAME'  => $rs->fields['nama_pasien'],
                'CABAY'  => $rs->fields['cara_bayar'],
                'VSUB'   => ($this->get_var('is_xls')==1)?$rs->fields['subtot']*1:$this->format_money($base,$rs->fields['subtot']),
        		'VTGLM'	 => date('d-M-Y',strtotime($rs->fields['tgl_masuk'])),
        		'VTGLK'	 =>	($rs->fields['tgl_keluar']=='')?'Belum Keluar':date('d-M-Y',strtotime($rs->fields['tgl_keluar'])),
                'VDOK'   => $rs->fields['nama_dokter'],
        		'VBG'	 => ($rs->fields['tgl_keluar']=='')?'#FFFFCC':'#F5F5F5',
            
            ));
          
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->Assign(array(
          'VSUBTOTAL' => $this->format_money($base,$tot),
          'VTOTAL'    => $this->format_money($base,$alltot)
        ));

        $this->tpl = $tpl;
  }/*}}}*/
  	
  function sub_pendapatan_rad_form($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pendapatan_rad_form.html');

		$dp= new dateparse;
        /*$d = $this->get_var('d',date('d'));
        $m = $this->get_var('m',date('m'));
        $y = $this->get_var('y',date('Y'));
        $d2= $this->get_var('d2',date('d'));
        $m2= $this->get_var('m2',date('m'));
        $y2= $this->get_var('y2',date('Y'));*/
        $date1	= $this->get_var('tgl1',date('d-m-Y'));		
		$date2	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $date1,
            'tgl2' => $date2,
        ));
        $errordis = "none";
        
        $tpl->Assign(array(
        'ERRORMSG' => $this->errormsg,
        'ERRORDIS' => $errordis,
        //'DAYS'   => $dp->get_combo_option_date($d),
        //'MONTHS' => $dp->get_combo_option_month_long($m),
        //'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
        //'DAYS2'  => $dp->get_combo_option_date($d2),
        //'MONTHS2'=> $dp->get_combo_option_month_long($m2),
        //'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	    'LIHAT_PENDAPATAN_DARI_TRANSAKSI_RADIOLOGI'=>$base->getlang('Lihat Pendapatan Dari Transaksi Radiologi'),
	    'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
	    'Lihat'=>$base->getlang('Lihat'),
	    'Sampai'=>$base->getlang('Sampai'),
        //'LSTDOKTER' => $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"')
    ));
		return array('tpl'=>$tpl,'start'=>"$date1",'end'=>"$date2");
	}/*}}}*/
	
  function sub_rad_list_payment_detail($base)/*{{{*/
  {
    //$nrs = $this->_get_nurse($base);
		$tpl = $base->_get_tpl('doctor_payment_list_detail.html');
		
    $tpl->defineDynamicBlock('row');

    $tgls      = $this->_get_date_param($base);
		
    //$doctor_id = @intval($this->get_var('doctor_id'));
    $regpid    = @intval($this->get_var('regpid'));
    $pid       = @intval($this->get_var('pid'));
    
    $sql = "SELECT myconcats(a.name_real,a.name_marga) FROM person a,regpatient b WHERE a.pid=b.pid AND a.pid='$pid' AND b.regpid='$regpid'";
    $nama = $base->dbGetOne($sql);
    if ($nama == '')
    {
      $this->tpl = $base->getMessagePage('No data');
      return;
    }

		$sql = "SELECT a.*,b.hdrname
				FROM v_rad_unbilled a,bill_patient_header b 
				WHERE 
				  a.bphid=b.bphid AND
				  date(a.input_date) >= '{$tgls['start']}' AND
				  date(a.input_date) <= '{$tgls['end']}' AND
				  a.regpid='$regpid'
				";
			
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    $i   = 0;
    $tot = 0;
    while (!$rs->EOF)
    {
      if (@floatval($rs->fields['numcount']) <= 0)
      {
        $rs->moveNext();continue;
      }
      $i++;
      $tot += $rs->fields['total_amount'];
      $tpl->assignDynamic('row', array(
        'VNUM'    => $i,
        'VDESC'   => $rs->fields['hdrname'].': '.$rs->fields['description'],
        'VHRG'    => $this->format_money($base,round(($rs->fields['total_amount'] + $rs->fields['discount'])/$rs->fields['numcount'],2)),
        'VUNIT'   => $rs->fields['numcount'],
        'VPOT'    => $rs->fields['discount'],
        'VSUBTOT' => $this->format_money($base,$rs->fields['total_amount'])
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->Assign(array(
      'VNAMA' => $nama,
      'VRM'   => $this->get_medical_record_id($pid),
      'VREG'  => $this->get_admit_id($regpid),
      'VTOTAL'=> $this->format_money($base,$tot),
      'VKET'  => '',
	  
	  'Nama_Pasien'	=> $base->getLang('Nama Pasien'),
	  'No.RM'		=> $base->getLang('No.RM'),
	  'No.REG'		=> $base->getLang('No.REG'),
	  'Komponen_Biaya'	=> $base->getLang('Komponen Biaya'),
	  'Harga'		=> $base->getLang('Harga'),
	  'Diskon'		=> $base->getLang('Diskon'),
	  'Ket'			=> $base->getLang('Ket'),
	  'Jumlah'		=> $base->getLang('Jumlah'),
	  'Keterangan'	=> $base->getLang('Keterangan'),
	  'Tutup'		=> $base->getLang('tutup'),
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_lab_list_payment_print($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('detail_lab_list_bill_print.html');
		
		$tpl->defineDynamicBlock('row');
	
		$tgls      = $this->_get_date_param($base);
			
		//$doctor_id = @intval($this->get_var('doctor_id'));
		$regpid    = @intval($this->get_var('regpid'));
		$pid       = @intval($this->get_var('pid'));
		
		$sql = "SELECT myconcats(a.name_real,a.name_marga) FROM person a,regpatient b WHERE a.pid=b.pid AND a.pid='$pid' AND b.regpid='$regpid'";
		$nama = $base->dbGetOne($sql);
		if ($nama == '')
		{
		  $this->tpl = $base->getMessagePage('No data');
		  return;
		}
	
			$sql = "SELECT a.*,b.hdrname
					FROM v_lab_unbilled a,bill_patient_header b 
					WHERE 
					  a.bphid=b.bphid AND
					  date(a.input_date) >= '{$tgls['start']}' AND
					  date(a.input_date) <= '{$tgls['end']}' AND
					  a.regpid='$regpid'
					";
				
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
		  $tpl->assign('row','');
		}
		$i   = 0;
		$tot = 0;
		while (!$rs->EOF)
		{
		  if (@floatval($rs->fields['numcount']) <= 0)
		  {
			$rs->moveNext();continue;
		  }
		  $i++;
		  $tot += $rs->fields['amount'];
		  $tpl->assignDynamic('row', array(
			'VNUM'    => $i,
			'VDESC'   => $rs->fields['hdrname'].': '.$rs->fields['description'],
			'VHRG'    => $this->format_money($base,round(($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
			'VUNIT'   => $rs->fields['numcount'],
			'VPOT'    => $rs->fields['discount'],
			'VSUBTOT' => $this->format_money($base,$rs->fields['amount'])
		  ));
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
		}
	
		$tpl->Assign(array(
		  'VNAMA' => $nama,
		  'VRM'   => $this->get_medical_record_id($pid),
		  'VREG'  => $this->get_admit_id($regpid),
		  'VTOTAL'=> $this->format_money($base,$tot),
		  'VKET'  => '',
		  
		  'Nama_Pasien'	=> $base->getLang('Nama Pasien'),
		  'No.RM'		=> $base->getLang('No.RM'),
		  'No.REG'		=> $base->getLang('No.REG'),
		  'Komponen_Biaya'	=> $base->getLang('Komponen Biaya'),
		  'Harga'		=> $base->getLang('Harga'),
		  'Diskon'		=> $base->getLang('Diskon'),
		  'Ket'			=> $base->getLang('Ket'),
		  'Jumlah'		=> $base->getLang('Jumlah'),
		  'Keterangan'	=> $base->getLang('Keterangan'),
		  'Tutup'		=> $base->getLang('tutup'),
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	// Iwenk 25-09-2007
	function sub_create_ap_doctor_fee_new($base)	
	{
      #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

      $base->db->beginTrans();
      $ok = true;

      $doctor_id = $this->get_var('doctor_id',-909090);
  		if($this->P['bpid']!=""){	
  			foreach($this->P['bpid'] as $data => $row){
  			
          /*if($base->db->debug){
            echo "<h1>DEBUG :: </h1>";
            echo "<pre>";
            print_r($this->P);
            echo "tipe_diskon : ".$this->P['diskon'][$data]."<br/>";
            echo "real_fee    : ".$this->P['real_fee'][$data]."<br/>";
            echo "sisa        : ".$this->P['sisa'][$data]."<br/>";
            echo "</pre>";

          }*/
          $this->P['pid'][$data] = $doctor_id;
  				
  				//cek dulu bill id utk dokter itu dah ada belum
  				$sql = "SELECT bpid FROM ap_medical_service WHERE bpid=".$data." AND pid=". intval($doctor_id);
  				$rs_ap = $base->dbQuery($sql);
      		
      		$ap_created = $rs_ap->fields['bpid'];
  				//nirwan jan 09
  				//jika tidak ketemu alias belon di create ap_medical_service .. ya create lah
          if($this->P['diskon'][$data]>0)
          {
              $bpjs_amount      = $this->P['real_fee'][$data];
              $sisa_amount = $this->P['sisa'][$data];
          } 

  				

  				if ($ap_created == '')
  				{
  					$sql = "UPDATE bill_patient_payment SET is_payble='t' WHERE bpid=".$data;
  					if ($ok) $ok = $base->dbQuery($sql);
  				
  					$amount = $this->P['amount'][$data];				
  	
  					//pau: cari tax rate
  					$tax_rate = $base->dbGetOne("SELECT tax_rate FROM emp a, person b WHERE a.pid=b.pid AND b.is_doctor='t' AND a.pid={$this->P['pid'][$data]}");
  					//$tax_rate = $base->dbGetOne("SELECT tax_rate FROM emp a, person b WHERE a.pid=b.pid AND b.is_doctor='t' AND a.pid={$this->P['pid'][$data]}");
  					if ($tax_rate=='') $tax_rate = 0;
  	        
  					$pph = $amount*$tax_rate;				
  					$paid = $amount-$pph;
  					$record['bpid']          = $data;
  					$record['pph_doc']       = $pph;
  					//$record['amount_paid']=$paid;
  					$record['pid']           = $this->P['pid'][$data];
  					$record['amount']        = ($this->P['diskon'][$data]>0)?$bpjs_amount:$amount;
            $record['amount_gross']  = $this->P['amount_gross'][$data];
  					$record['create_id']     = $_SESSION['userdata']->pid;
  					$apdate = $this->get_var('apdate', date('d-m-Y'));
  					$record['apdate']        = $apdate;
  					$apdate_due = $this->get_var('apdate_due', date('d-m-Y'));
            $record['apdate_due']           = $apdate_due;
            $record['noreg']                = $this->P['noreg'][$data];
            $record['bpjs_inpatient']       = ($this->P['diskon'][$data]>0)?'t':'f';
            $record['bpjs_sisa_amount']     = ($this->P['diskon'][$data]>0)?$sisa_amount:0;
  					$record['bpjs_percent_amount']  = ($this->P['diskon'][$data]>0)?$this->P['diskon'][$data]:0;
  					
  					$sql = "SELECT * FROM ap_medical_service WHERE 1=2";
  					$rs = $base->dbQuery($sql);
  					$sql = $base->db->getInsertSQL($rs,$record);
  					#if ($ok) $ok =  
  					$base->dbQuery($sql);
  			  }
  			}					

        if ($base->db->debug == true)
        {
          $base->db->rollbackTrans();
  		    die('DEBUG');
          exit;
        }
        else
        {
          $base->db->commitTrans();
        }
  			die("<script language='javascript'>alert('Data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
  		}
		//window.opener.location.reload();
		else{
			die("<script language='javascript'>alert('No data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
		}
		
	} /*}}}*/
  
  function sub_cancel_ap_doctor_fee($base)/*{{{*/
  {	  
	  //$base->db->debug = false;
    $doctor_id = $this->get_var('doctor_id',-909090);
		if($this->P['bpid']!=""){			
			$sqlu = array();
      foreach($this->P['bpid'] as $data => $row){
				
				//cek jika sudah di payment
        $amount_paid = $base->dbGetOne("SELECT amount_paid FROM ap_medical_service WHERE bpid=".$data." AND pid=".intval($doctor_id));
        if(floatval($amount_paid) == 0)
        {
          $sqlu[] = "UPDATE bill_patient_payment SET is_payble=FALSE WHERE bpid=".$data;
          $sqlu[] = "DELETE FROM ap_medical_service WHERE bpid=".$data." AND pid=".intval($doctor_id); 
        }
			}      

      $ret = $base->array_trans_execute($sqlu);
			
			die("<script language='javascript'>alert('Data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
		}
		//window.opener.location.reload();
		else{
			die("<script language='javascript'>alert('No data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
		}
  }/*}}}*/
	
	function sub_create_ap_doctor_fee_OLD($base)	
	{
    $doctor_id = $this->get_var('doctor_id',-909090);
		if($this->P['bpid']!=""){			
			foreach($this->P['bpid'] as $data => $row){
        
        $this->P['pid'][$data] = $doctor_id;
								
				$sql = "UPDATE bill_patient_payment SET is_payble=TRUE WHERE bpid=".$data;
				$base->dbQuery($sql);
				$amount = $this->P['amount'][$data];				

        //pau: cari tax rate
        $tax_rate = $base->dbGetOne("SELECT tax_rate FROM emp a, person b WHERE a.pid=b.pid AND b.is_doctor='t' AND a.pid={$this->P['pid'][$data]}");
        //$tax_rate = $base->dbGetOne("SELECT tax_rate FROM emp a, person b WHERE a.pid=b.pid AND b.is_doctor='t' AND a.pid={$this->P['pid'][$data]}");
        if ($tax_rate=='') $tax_rate = 0;
        
				$pph = $amount*$tax_rate;				
				$paid = $amount-$pph;
				$record['bpid']=$data;
				$record['pph_doc']=$pph;
				//$record['amount_paid']=$paid;
				$record['pid']=$this->P['pid'][$data];
				$record['amount']=$this->P['amount'][$data];
				$record['create_id']=$_SESSION['userdata']->pid;
				
				$sql = "SELECT * FROM ap_medical_service WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sql = $base->db->getInsertSQL($rs,$record);
				$ex  = $base->dbQuery($sql);
			}					
			die("<script language='javascript'>alert('Data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
		}
		//window.opener.location.reload();
		else{
			die("<script language='javascript'>alert('No data saved'); window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&doctor_id=".$this->Q['doctor_id']."&pid=".$this->Q['pid']."&regpid=".$this->Q['regpid']."&d=".$this->Q['d']."&m=".$this->Q['m']."&y=".$this->Q['y']."&d2=".$this->Q['d2']."&m2=".$this->Q['m2']."&y2=".$this->Q['y2']."&".MYSID."');document.frm.submit();</script>");
		}
		
	} /*}}}*/
	
	function sub_report_doctor_fee_old($base) /*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('doctor_payment_adv_form_doc_report.html');

		$dp= new dateparse;
		$d = $this->get_var('d',1);
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		$d2= $this->get_var('d2',date("t",mktime(0,0,0,date('m'),date('d'),date('Y'))));
		$m2= $this->get_var('m2',date('m'));
		$y2= $this->get_var('y2',date('Y'));
				
		$sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rs = $base->dbquery($sql);
		$cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"');

		$tpl->Assign(array(    		
			'VMOD'   => $this->get_var('mod'),
			'DAYS'   => $dp->get_combo_option_date($d),
			'MONTHS' => $dp->get_combo_option_month_long($m),
			'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'DAYS2'  => $dp->get_combo_option_date($d2),
			'MONTHS2'=> $dp->get_combo_option_month_long($m2),
			'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'LSTDOKTER' => $cb_doc,
		));
	
		$tpl->assign(array(
			'LIHAT_TRANSAKSI_DOKTER'=> $base->getLang('LIHAT TRANSAKSI DOKTER'),
			'Perioda_Tanggal'		=> $base->getLang('Perioda Tanggal'),
			'Sampai'				=> $base->getLang('Sampai'),
			'Nama_Dokter'			=> $base->getLang('Nama Dokter'),
			'Lihat'					=> $base->getLang('Lihat'),
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_report_doctor_fee($base) /*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('doctor_payment_adv_form_doc_report.html');

		$dp= new dateparse;
		$d = $this->get_var('d',1);
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		$d2= $this->get_var('d2',date("t",mktime(0,0,0,date('m'),date('d'),date('Y'))));
		$m2= $this->get_var('m2',date('m'));
		$y2= $this->get_var('y2',date('Y'));
				
		$sql = "(SELECT 'ALL',NULL,NULL) UNION ALL (SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama)";	
		$rs = $base->dbquery($sql);
		$cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),false,false,0,'class="textbox"');

		$tpl->Assign(array(    		
			'VMOD'   => $this->get_var('mod'),
			'DAYS'   => $dp->get_combo_option_date($d),
			'MONTHS' => $dp->get_combo_option_month_long($m),
			'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'DAYS2'  => $dp->get_combo_option_date($d2),
			'MONTHS2'=> $dp->get_combo_option_month_long($m2),
			'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'LSTDOKTER' => $cb_doc,
		));
	
		$tpl->assign(array(
			'LIHAT_TRANSAKSI_DOKTER'=> $base->getLang('LIHAT TRANSAKSI DOKTER'),
			'Perioda_Tanggal'		=> $base->getLang('Perioda Tanggal'),
			'Sampai'				=> $base->getLang('Sampai'),
			'Nama_Dokter'			=> $base->getLang('Nama Dokter'),
			'Lihat'					=> $base->getLang('Lihat'),
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_doctor_fee2excel_complete_old($base) /*{{{*/
	{
		$doctor_id = $this->get_var('doctor_id');
		/************************PRINT TO EXCEL************************/
		if ($this->get_var('is_excel') == 1) 
		{
			$filename = ($doctor_id!='')?str_replace(" ","_",trim($this->_get_doctor_name($base,$doctor_id))):'DOCTOR_REPORT';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename='.$filename.'.xls');
		}
		/************************PRINT TO EXCEL************************/
		$tpl = $base->_get_tpl('one_var.html');
		
		$tpl_a = $this->_doctor_fee_a($base);		$a = $tpl_a->parsedPage();// yg ap created, & bill_date bulan sebelumnya
		#$base->db->debug = true;
		$tpl_b = $this->_doctor_fee_b($base);		$b = $tpl_b->parsedPage();// yg ap created, & bill_date bulan current
		#$base->db->debug = false;
		$tpl_c = $this->_doctor_fee_c($base);		$c = $tpl_c->parsedPage();// belum di create ap sama sekali(all month)
		$tpl_d = $this->_doctor_fee_d($base);		$d = $tpl_d->parsedPage();
		
		loadClass('modules.doctor_point');
		$docpo = new doctor_point($base,'_dummy');
		$tpl_e = $docpo->sub_view_doctor_point($base,true);
		$e = $tpl_e->parsedPage();
		#$tpl_f = $this->_doctor_fee_f($base);		$f = $tpl_f->parsedPage();
		
		$tpl->assign('ONE' , $a.$b.$c.$d.$e);
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_doctor_fee2excel_complete($base) /*{{{*/
	{
		set_time_limit(0);
		
		$doctor_id = $this->get_var('doctor_id');
		
		if ($doctor_id==null) $all=1;
		else $all=0;
		
		if ($all==1) $sql = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";
		else $sql = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a where a.pid =".$doctor_id;
		
	    $rs =  $base->dbquery($sql);
				
		/************************PRINT TO EXCEL************************/
		if ($this->get_var('is_excel') == 1) 
		{
			if ($all==0) $filename = ($doctor_id!=null)?str_replace(" ","_",trim($this->_get_doctor_name($base,$doctor_id))):'DOCTOR_REPORT';
			else $filename ='ALL_DOCTOR_FEE_REPORT';
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename='.$filename.'.xls');
		}
		/************************PRINT TO EXCEL************************/
		$tpl = $base->_get_tpl('one_var.html');

    $tpl->assign('ONE','
        	<style type="text/css">
      @import url("assets/styles/reset.css");
      @import url("assets/styles/frame.css");
    </style>
	<style type="text/css" media="print">
      @import url("assets/styles/print.css");
    </style>

        <div class=\'listing\'>');
    $tpl->parseConcat();
		
		while (!$rs->EOF)
		{
			$doc_id = $rs->fields['pid'];
								
			$tpl_a = $this->_doctor_fee_a($base,$doc_id);		$a = $tpl_a->parsedPage();// yg ap created, & bill_date bulan sebelumnya
			$tpl_b = $this->_doctor_fee_b($base,$doc_id);		$b = $tpl_b->parsedPage();// yg ap created, & bill_date bulan current
			$tpl_c = $this->_doctor_fee_c($base,$doc_id);		$c = $tpl_c->parsedPage();// belum di create ap sama sekali(all month)
			
			if ($all==0) 
			{
				$tpl_d = $this->_doctor_fee_d($base,$doc_id);		$d = $tpl_d->parsedPage();
				
				loadClass('modules.doctor_point');
				$docpo = new doctor_point($base,'_dummy');
				$tpl_e = $docpo->sub_view_doctor_point($base,true);
				$e = $tpl_e->parsedPage();
				
				$page = $a.$b.$c.$d.$e;
			}
			else $page = $a.$b.$c;
			
			$tpl->assign('ONE' ,$page );
			$tpl->parseConcat();
			
			$rs->moveNext();
		}	
    $tpl->assign('ONE',"</div>");
    $tpl->parseConcat();

		//$tpl->assign('ONE' ,$page );
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	function _doctor_fee_a_old($base) /*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('doctor_fee_a_xls.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$doctor_id = $this->get_var('doctor_id');
		$tgls 	= $this->_get_date_param_2($base);
		
		
		$tpl->assign(array(
			'DOC_NAME'	=> $this->_get_doctor_name($base,$doctor_id),
			'PERIOD'	=> $dp->isodate2string($tgls['start']).' to '.$dp->isodate2string($tgls['end']),
		));
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "
					  AND date(h.bill_date) < '".$tgls['start']."'
					  --AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND h.bpid=i.bpid AND i.pid='".$doctor_id."' 
					  AND i.amount_paid < i.amount
						AND i.status=0
					  --AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
							ORDER BY amsid,bill_date,a.regpid
						";
    $sql = "SELECT DISTINCT * FROM (".$sql.") ax";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');

		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		return $tpl;
	} /*}}}*/
	function _doctor_fee_a($base,$doc_id) /*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('doctor_fee_a_xls.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		//$doctor_id = $this->get_var('doctor_id');
		$doctor_id = $doc_id;
		$tgls 	= $this->_get_date_param_2($base);
		
		
		$tpl->assign(array(
			'DOC_NAME'	=> $this->_get_doctor_name($base,$doctor_id),
			'PERIOD'	=> $dp->isodate2string($tgls['start']).' to '.$dp->isodate2string($tgls['end']),
		));
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "
					  AND date(h.bill_date) < '".$tgls['start']."'
					  --AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND h.bpid=i.bpid AND i.pid='".$doctor_id."' 
					  AND i.amount_paid < i.amount
						AND i.status=0
					  --AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
							ORDER BY amsid,bill_date,a.regpid
						";
    $sql = "SELECT DISTINCT * FROM (".$sql.") ax";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');

		$no = 1;
		
		$T_QTY=0;
		$T_COST_DR_ORIG=0;
		$T_DISC=0;
		$T_COST_DR=0;
		$T_TAX=0;
		$T_COST_DR2=0;
		
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
			));
			$tpl->parseConcatDynamic('row');
			
			$T_QTY+=$rs->fields['numcount'];
			$T_COST_DR_ORIG+=$rs->fields['cost_dr_orig'];
			$T_DISC+=($rs->fields['cost_dr_orig'] - $rs->fields['cost_dr']);
			$T_COST_DR+=$rs->fields['cost_dr'];
			$T_TAX+=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']);
			$T_COST_DR2+=($rs->fields['cost_dr'] - $tax_rp);
			
			$rs->moveNext();
			$no++;
		}
		
		$tpl->assign(array(
				'VT_QTY'			=> $T_QTY,
				'VT_COST_DR_ORIG'	=> $T_COST_DR_ORIG,
				'VT_DISC'			=> $T_DISC,
				'VT_COST_DR'		=> $T_COST_DR,
				'VT_TAX'			=> $T_TAX,
				'VT_COST_DR2'		=> $T_COST_DR2,
			));
						
		return $tpl;
	} /*}}}*/
	
	function _doctor_fee_b_old($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_fee_b_xls.html');
		$tpl->defineDynamicBlock('row');
		
		$doctor_id = $this->get_var('doctor_id');
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND i.amount_paid < i.amount
						AND i.status=0
					  AND h.bpid=i.bpid AND i.pid='".$doctor_id."' 
					  --AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
							ORDER BY amsid,bill_date,a.regpid
						";
    $sql = "SELECT DISTINCT * FROM (".$sql.") ax";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		return $tpl;
	} /*}}}*/
	function _doctor_fee_b($base,$doc_id) /*{{{*/
	{
    //$base->db->debug = true;
		$tpl = $base->_get_tpl('doctor_fee_b_xls.html');
		$tpl->defineDynamicBlock('row');
		
		//$doctor_id = $this->get_var('doctor_id');
		$doctor_id = $doc_id;
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND i.amount_paid <= i.amount
						AND i.status<>0
					  AND h.bpid=i.bpid AND i.pid='".$doctor_id."' 
					  --AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
							ORDER BY amsid,bill_date,a.regpid
						";
    $sql = "SELECT DISTINCT * FROM (".$sql.") ax";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		
		$T_QTY=0;
		$T_COST_DR_ORIG=0;
		$T_DISC=0;
		$T_COST_DR=0;
		$T_TAX=0;
		$T_COST_DR2=0;
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
			));
			$tpl->parseConcatDynamic('row');
						
			$T_QTY+=$rs->fields['numcount'];
			$T_COST_DR_ORIG+=$rs->fields['cost_dr_orig'];
			$T_DISC+=($rs->fields['cost_dr_orig'] - $rs->fields['cost_dr']);
			$T_COST_DR+=$rs->fields['cost_dr'];
			$T_TAX+=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']);
			$T_COST_DR2+=($rs->fields['cost_dr'] - $tax_rp);
			
			$rs->moveNext();
			$no++;
		}
		
		$tpl->assign(array(
				'VT_QTY'			=> $T_QTY,
				'VT_COST_DR_ORIG'	=> $T_COST_DR_ORIG,
				'VT_DISC'			=> $T_DISC,
				'VT_COST_DR'		=> $T_COST_DR,
				'VT_TAX'			=> $T_TAX,
				'VT_COST_DR2'		=> $T_COST_DR2,
			));
		
    //$base->db->debug = false;
		return $tpl;
	} /*}}}*/
	
	function _doctor_fee_c_old($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_fee_c_xls.html');
		$tpl->defineDynamicBlock('row');
		
		$doctor_id = $this->get_var('doctor_id');
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							--, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  --AND date(h.bill_date) >= '".$tgls['start']."' 
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND a.bpid NOT IN (SELECT DISTINCT x.bpid FROM ap_medical_service x WHERE x.bpid IS NOT NULL AND x.pid='".$doctor_id."' 
					  --AND DATE(x.create_time)='".$tgls['end']."' 
					  )
							ORDER BY bill_date,a.regpid
						";#echo $sql;
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		return $tpl;
	} /*}}}*/

function _doctor_fee_c($base,$doc_id) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_fee_c_xls.html');
		$tpl->defineDynamicBlock('row');
		
		//$doctor_id = $this->get_var('doctor_id');
		$doctor_id = $doc_id;
		
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							--, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  --AND date(h.bill_date) >= '".$tgls['start']."' 
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND a.bpid NOT IN (SELECT DISTINCT x.bpid FROM ap_medical_service x WHERE x.bpid IS NOT NULL AND x.pid='".$doctor_id."' 
					  --AND DATE(x.create_time)='".$tgls['end']."' 
					  )
							ORDER BY bill_date,a.regpid
						";#echo $sql;
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		
		$T_QTY=0;
		$T_COST_DR_ORIG=0;
		$T_DISC=0;
		$T_COST_DR=0;
		$T_TAX=0;
		$T_COST_DR2=0;
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
			));
			$tpl->parseConcatDynamic('row');
			
			$T_QTY+=$rs->fields['numcount'];
			$T_COST_DR_ORIG+=$rs->fields['cost_dr_orig'];
			$T_DISC+=($rs->fields['cost_dr_orig'] - $rs->fields['cost_dr']);
			$T_COST_DR+=$rs->fields['cost_dr'];
			$T_TAX+=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']);
			$T_COST_DR2+=($rs->fields['cost_dr'] - $tax_rp);
			
			$rs->moveNext();
			$no++;
		}
		
		$tpl->assign(array(
				'VT_QTY'			=> $T_QTY,
				'VT_COST_DR_ORIG'	=> $T_COST_DR_ORIG,
				'VT_DISC'			=> $T_DISC,
				'VT_COST_DR'		=> $T_COST_DR,
				'VT_TAX'			=> $T_TAX,
				'VT_COST_DR2'		=> $T_COST_DR2,
			));
		
		return $tpl;
	} /*}}}*/
	
	function _doctor_fee_d_old($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_fee_d_xls.html');
		$tpl->defineDynamicBlock('row');
		
		$doctor_id = $this->get_var('doctor_id');
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							--, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND a.bpid NOT IN (SELECT DISTINCT x.bpid FROM ap_medical_service x WHERE x.pid='".$doctor_id."')
					  --AND h.bpid=i.bpid AND i.pid='".$doctor_id."' AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
								AND (
										   (a.bphid=10 AND a.doctor_id='".$doctor_id."' AND (a.title='referer doctor' OR LOWER(a.title) LIKE '%kepala 50 persen%'))
										   OR
										   (a.bphid=6 AND a.bill_id='".$doctor_id."' AND a.title IS NOT NULL)
										   OR
										   (a.bphid=14 AND a.doctor_id='".$doctor_id."' AND LOWER(note) LIKE '%dokter pengganti%')
								   )
						ORDER BY bill_date,a.regpid
						";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
				'VDOC_SHARED'	=> $rs->fields['cost_dr'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		return $tpl;
	} /*}}}*/

function _doctor_fee_d($base,$doc_id) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_fee_d_xls.html');
		$tpl->defineDynamicBlock('row');
		
		//$doctor_id = $this->get_var('doctor_id');
		$doctor_id = $doc_id;
		
		$tgls 	= $this->_get_date_param_2($base);
		
		$sql = "SELECT
					  a.regpid,a.bpid,a.bphid,a.potongan::INTEGER,a.cost_dr::INTEGER,
					  (CASE WHEN a.cost_dr_orig=0 THEN a.cost_dr
						   ELSE a.cost_dr_orig END)::INTEGER AS cost_dr_orig,
					  a.amount::INTEGER,a.numcount::INTEGER,myconcats(d.name_real,d.name_marga) as nama,
					  d.pid,c.doctor_id,a.doctor_id AS doctor_id_bpr,g.hdrname
					  ,replace(a.description,'['||get_doctor_name(a.doctor_id)||']','') AS description
					  ,(COALESCE(a.title,'-')||'.'||COALESCE(a.note,'-')) AS note
					  ,(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=c.ifirm_id) AS guarantor
					  ,to_char(a.input_date,'YYYY-MM-DD HH24:MI') AS input_date
					  ,a.create_time,h.bill_no, DATE(h.bill_date) AS bill_date
					  ,(CASE WHEN c.is_inpatient='t' THEN (c.reg_type||c.a_counter)
							WHEN c.is_inpatient='f' THEN (c.reg_type||c.v_counter)
							ELSE '-' END) AS no_visit
					  ,(CASE WHEN e.tax_rate IS NOT NULL AND e.tax_rate>0 THEN e.tax_rate
							 ELSE (SELECT x.data::NUMERIC FROM configs_rs x WHERE x.confname='doc_tax_rate')
							 END ) AS doc_tax_rate
					  ,(CASE WHEN COALESCE((SELECT x.hcid FROM hotel_class x,hotel_room y,hotel_bed z WHERE x.hcid=y.hcid AND y.hrid=z.hrid AND z.hbid=c.current_bed_nr),-1)=45 THEN '(Kelas III)'
							ELSE '' END) AS note_kelas
					FROM bill_patient_row a,regpatient c,person d, emp e, bill_patient_header g, bill_patient h 
							--, ap_medical_service i
					WHERE
					  a.bpid IS NOT NULL AND a.cost_dr > 0 AND a.regpid=c.regpid AND c.pid=d.pid AND a.bphid=g.bphid
					  AND e.pid='".$doctor_id."'
					  ";
				if($doctor_id!='')
				$sql .= "AND ((CASE WHEN (a.bphid = 5) THEN
									   (
										SELECT dd.tester_id
										FROM radiologi_order cc, radiologi_order_mst dd
										WHERE (cc.romid = dd.romid) AND (cc.roid = a.bill_id)
									   )
								  ELSE
									  (CASE WHEN (a.doctor_id IS NULL) THEN a.bill_id ELSE a.doctor_id END)
								  END ='".$doctor_id."' AND a.bphid<>6 AND a.bphid<>14) OR (a.bphid=6 AND bill_id='".$doctor_id."')
											   OR (a.bphid=14 AND a.doctor_id='".$doctor_id."'))";
				$sql .= "					  
					  AND date(h.bill_date) >= '".$tgls['start']."'
					  AND DATE(h.bill_date) <= '".$tgls['end']."'
					  AND a.bpid=h.bpid
					  AND a.bpid NOT IN (SELECT DISTINCT x.bpid FROM ap_medical_service x WHERE x.pid='".$doctor_id."')
					  --AND h.bpid=i.bpid AND i.pid='".$doctor_id."' AND DATE(i.create_time)>='".$tgls['start']."' AND DATE(i.create_time)<='".$tgls['end']."'
								AND (
										   (a.bphid=10 AND a.doctor_id='".$doctor_id."' AND (a.title='referer doctor' OR LOWER(a.title) LIKE '%kepala 50 persen%'))
										   OR
										   (a.bphid=6 AND a.bill_id='".$doctor_id."' AND a.title IS NOT NULL)
										   OR
										   (a.bphid=14 AND a.doctor_id='".$doctor_id."' AND LOWER(note) LIKE '%dokter pengganti%')
								   )
						ORDER BY bill_date,a.regpid
						";
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row' , '<tr align="center"><td colspan="10">No Data Found</td></tr>');
			
		$no = 1;
		
		$T_QTY=0;
		$T_COST_DR_ORIG=0;
		$T_DISC=0;
		$T_COST_DR=0;
		$T_TAX=0;
		$T_COST_DR2=0;
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
		        'VRM'    		=> $this->get_medical_record_id($rs->fields['pid']),
		        'VBILL'  		=> $rs->fields['bpid'],
		        'VNAME'  		=> $rs->fields['nama'],
				'VQTY'			=> $rs->fields['numcount'],
				'VBILL_NO'		=> $rs->fields['bill_no'],
				'VBILL_DATE'	=> $rs->fields['bill_date'],
				'VITEM_DATE'	=> $rs->fields['input_date'],
				'VITEM_CODE'	=> $rs->fields['description'],
				'VGUARANTOR'	=> $rs->fields['guarantor'],
				'VNO_VISIT'		=> $rs->fields['no_visit'],
				'VCOST_DR_ORIG'	=> $rs->fields['cost_dr_orig'],
				'VDISC'			=> $rs->fields['cost_dr_orig'] - $rs->fields['cost_dr'],
				'VCOST_DR'		=> $rs->fields['cost_dr'],
				'VTAX'			=> $tax_rp=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']),
				'VCOST_DR2'		=> ($rs->fields['cost_dr'] - $tax_rp),
				'VNOTE'			=> str_replace("-.-","",$rs->fields['note']).$rs->fields['note_kelas'],
				'VDOC_SHARED'	=> $rs->fields['cost_dr'],
			));
			$tpl->parseConcatDynamic('row');
			
			$T_QTY+=$rs->fields['numcount'];
			$T_COST_DR_ORIG+=$rs->fields['cost_dr_orig'];
			$T_DISC+=($rs->fields['cost_dr_orig'] - $rs->fields['cost_dr']);
			$T_COST_DR+=$rs->fields['cost_dr'];
			$T_TAX+=($rs->fields['cost_dr'] * $rs->fields['doc_tax_rate']);
			$T_COST_DR2+=($rs->fields['cost_dr'] - $tax_rp);
			
			$rs->moveNext();
			$no++;
		}
		
		$tpl->assign(array(
				'VT_QTY'			=> $T_QTY,
				'VT_COST_DR_ORIG'	=> $T_COST_DR_ORIG,
				'VT_DISC'			=> $T_DISC,
				'VT_COST_DR'		=> $T_COST_DR,
				'VT_TAX'			=> $T_TAX,
				'VT_COST_DR2'		=> $T_COST_DR2,
			));
					
		return $tpl;
} /*}}}*/

	function sub_popup_edit_doctor($base)/*{{{*/
    {

	//if($this->S['userdata']->pid==1)$base->db->debug=true;
				$from = $this->get_var('from');
				if($from == 'verif'){
        	$tpl = $base->_get_tpl('popup_edit_doctor_verif.html');
				}else{
					$tpl = $base->_get_tpl('popup_edit_doctor.html');
				}
        
        $tpl->defineDynamicBlock('row');
        
        $bpid = $this->get_var('bpid');
        
        $regpid = $this->get_var('regpid');
        
        $doctor_id = $this->get_var('doctor_id');
        
        $pid = $this->get_var('pid');

        $bprid = $this->get_var('bprid');
        
        $nama=($pid=='0')?$this->_get_patient_bebas_name($base,$regpid):$this->_get_patient_name($base,$pid);
        
        $norm = $this->get_medical_record_id($pid);
        
        $noreg = $this->get_admit_id($regpid);
       
				$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
				$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"); 
        $tpl->assign(array(
              'VDOC_ID' => $doctor_id,
              'VBPID'   => $bpid,
              'VPID'    => $pid,
              'VREGPID' => $regpid
        ));
        
        #$base->db->debug =true;
        
        $billid=$this->get_var('billid');

				if  (!empty($bprid)) $addSQL = " AND a.bprid = {$bprid}";
    	
        $sql = "SELECT DISTINCT ON (a.bprid) a.*, b.hdrname,b.bphid, DATE(a.create_time) AS create_time2, (a.amount_bill + a.potongan) AS myamount,COALESCE(fn_bpjs_total_inacbg(a.regpid,a.bpid),COALESCE(c.inacbg,0)) as inacbg,d.base_id,e.status_dokter,d.catatan_ar
                FROM v_doctor_unbilled_braw_2 a
								JOIN bill_patient_header b ON (b.bphid = a.bphid)
								LEFT JOIN monitoring_biaya c ON (a.regpid = c.regpid)
								JOIN bill_patient_row d ON (a.bprid = d.bprid)
								LEFT JOIN or_order_dokter e ON (d.bill_id = e.oodid AND d.bphid = 10)
                WHERE 1=1 AND a.amount <> 0 AND a.bpid = $bpid
                  AND a.doctor_id = $doctor_id AND a.regpid = $regpid
									{$addSQL}
                ORDER BY a.bprid, a.bpid, DATE(a.input_date)";
			//echo '<pre>'.$sql.'</pre>';
    	$rs = $base->dbquery($sql);
	
    	if ($rs->EOF){
      		$tpl->assign('row','');
    	}
    	$i   = 0;
    	$tot = 0;
        
        $rs_doc = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid<0 AND is_doctor='t' ORDER BY name_real");
        
				$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
		    $arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);
			
			$persen_ok_operator = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persen_ok_operator'");
			$persen_ok_anas = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persen_ok_anas'");
			$persen_sc_operator = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persen_sc_operator'");
			$persen_sc_resus = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persen_sc_resus'");
			$persen_sc_anas = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persen_sc_anas'");
			$base_id_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'base_id_sc'");
    	while (!$rs->EOF)
        {		
      		if (@floatval($rs->fields['numcount']) == 0)
          	{
                $rs->moveNext();continue;
          	}
      	
            $rs_doc->moveFirst();
            $i++;
          	$tot += $rs->fields['amount'];

						$hitung_persen = false;
					  if(in_array($ifirm_id,$arr_ifirm_bpjs)){
							if($rs->fields['base_id'] == $base_id_sc){
								if($rs->fields['bphid'] == 10){
									if($rs->fields['status_dokter'] == 1){
										$persen = $persen_sc_operator;
									}else if($rs->fields['status_dokter'] == 5){
										$persen = $persen_sc_resus;
									}else{
										$persen = 100;
									}
								}else if($rs->fields['bphid'] == 11){
									$persen = $persen_sc_anas;
								}else{
									$persen = 100;
								}
							}else{
								if($rs->fields['bphid'] == 10){
                  $persen = $persen_ok_operator;
                }else if($rs->fields['bphid'] == 11){
                  $persen = $persen_ok_anas;
                }else{
                  $persen = 100;
                }
							}
							$hitung_persen = empty($rs->fields['selisih_dr']) && empty($rs->fields['selisih_dr_plus']) && $persen != 100;
						}else{
							$persen = 100;
						}
		
						$cek_paket = $base->dbGetOne("SELECT is_paket FROM bill_patient_row WHERE bprid =".$rs->fields['bprid']);


						//if (!empty($rs->fields['selisih_dr'])) $persen = number_format(($rs->fields['amount'] - $rs->fields['selisih_dr']) / $rs->fields['amount'] * 100, 2);
						if($rs->fields['inacbg'] != '' && $rs->fields['inacbg'] > 0){
              if (!empty($rs->fields['selisih_dr']) || !empty($rs->fields['selisih_dr_plus'])) $persen = number_format(($rs->fields['amount'] - $rs->fields['selisih_dr'] + $rs->fields['selisih_dr_plus']) / $rs->fields['inacbg'] * 100, 2);
            }else{
              if (!empty($rs->fields['selisih_dr']) || !empty($rs->fields['selisih_dr_plus'])) $persen = number_format(($rs->fields['amount'] - $rs->fields['selisih_dr'] + $rs->fields['selisih_dr_plus']) / $rs->fields['amount'] * 100, 2);
							//echo $rs->fields['amount']." - ".$rs->fields['selisih_dr']." + ".$rs->fields['selisih_dr_plus'];
            }

          	$tpl->assignDynamic('row', array(
    	        'VNUM'          => $i,
                'VNAMA_PASIEN'  => $nama,
                'VNO_REG'       => $noreg,
                'VNO_RM'        => $norm,
    	        'VKOMPONEN'     => $rs->fields['hdrname'].': '.$rs->fields['description'],
    	        'VHARGA'        => $this->format_money($base,round(($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
              'VHARGA2'        => round(($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'],2),
    	        'VUNIT'         => $rs->fields['numcount']*1,
    	        'VDISKON'       => $this->format_money($base,$rs->fields['discount']),
				'VCREATE'       => date('d-m-Y',strtotime($rs->fields['create_time2'].' 00:00:00')),
    	        // 'VJUMLAH'       => $this->format_money($base,$rs->fields['amount']),,
                'VJUMLAH'       => round($rs->fields['amount'],2),
								'VINACBG'				=> $this->format_money($base,round($rs->fields['inacbg'],2)),
								'VINACBG2'       => round($rs->fields['inacbg'],2),
								'VBPHID'			=> $rs->fields['bphid'],
								'VJUMLAH_FIX'       => round($rs->fields['amount'],2) - round($rs->fields['selisih_dr'],2) + round($rs->fields['selisih_dr_plus'],2),
                'VBPRID'                => $rs->fields['bprid'],
                'VDOC'          => $rs_doc->getMenu2('doc_id'.$rs->fields['bprid'], $doctor_id,true,false,1,'id="doctor_id'.$rs->fields['bprid'].'" class="sel"'),
								'VDOC_VAL'		=> $doctor_id,
    	        'VKET'          => strtoupper($rs->fields['bill_type']),
							'VPERSEN' 	=> $persen,
							'VPAKET'	=> $cek_paket,
							'VIFIRM_ID' => $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$rs->fields['regpid']),
                'VPROSES'       => '<input type="button" class="btn btn-primary" id="btn_'.$rs->fields['bprid'].'" value="Save" onclick="update_doctor(\'doctor_id'.$rs->fields['bprid'].'\','.$rs->fields['bprid'].');">',
								'VCATATAN_AR' => $rs->fields['catatan_ar'],
                'VAMOUNT' => $rs->fields['myamount']*1,
								'VIS_HITUNG_PERSEN' => $hitung_persen ? 't' : 'f',
          	));
          	$tpl->parseConcatDynamic('row');
          	$rs->moveNext();
        }
        
        
        $this->tpl = $tpl;
    }/*}}}*/

	function sub_popup_edit_doctor_19juni2020($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('popup_edit_doctor.html');
        
        $tpl->defineDynamicBlock('row');
        
        $bpid = $this->get_var('bpid');
        
        $regpid = $this->get_var('regpid');
        
        $doctor_id = $this->get_var('doctor_id');
        
        $pid = $this->get_var('pid');
        
        $nama=($pid=='0')?$this->_get_patient_bebas_name($base,$regpid):$this->_get_patient_name($base,$pid);
        
        $norm = $this->get_medical_record_id($pid);
        
        $noreg = $this->get_admit_id($regpid);
        
        $tpl->assign(array(
              'VDOC_ID' => $doctor_id,
              'VBPID'   => $bpid,
              'VPID'    => $pid,
              'VREGPID' => $regpid
        ));
        
        #$base->db->debug =true;
        
        $billid=$this->get_var('billid');
    	
        $sql = "SELECT DISTINCT ON (a.bprid) a.*, b.hdrname, DATE(a.create_time) AS create_time2
                FROM v_doctor_unbilled_braw_2 a, bill_patient_header b
                WHERE b.bphid = a.bphid AND a.amount <> 0 AND bpid = $bpid
                  AND a.doctor_id = $doctor_id AND a.regpid = $regpid
                ORDER BY a.bprid, a.bpid, DATE(a.input_date)";
			//echo '<pre>'.$sql.'</pre>';
    	$rs = $base->dbquery($sql);
	
    	if ($rs->EOF){
      		$tpl->assign('row','');
    	}
    	$i   = 0;
    	$tot = 0;
        
        $rs_doc = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid<0 AND is_doctor='t' ORDER BY name_real");
        
    	while (!$rs->EOF)
        {		
      		if (@floatval($rs->fields['numcount']) == 0)
          	{
                $rs->moveNext();continue;
          	}
      	
            $rs_doc->moveFirst();
            $i++;
          	$tot += $rs->fields['amount'];
          	$tpl->assignDynamic('row', array(
    	        'VNUM'          => $i,
                'VNAMA_PASIEN'  => $nama,
                'VNO_REG'       => $noreg,
                'VNO_RM'        => $norm,
    	        'VKOMPONEN'     => $rs->fields['hdrname'].': '.$rs->fields['description'],
    	        'VHARGA'        => $this->format_money($base,round(($rs->fields['amount']+$rs->fields['discount'])/$rs->fields['numcount'],2)),
    	        'VUNIT'         => $rs->fields['numcount']*1,
    	        'VDISKON'       => $this->format_money($base,$rs->fields['discount']),
				'VCREATE'       => date('d-m-Y',strtotime($rs->fields['create_time2'].' 00:00:00')),
    	        // 'VJUMLAH'       => $this->format_money($base,$rs->fields['amount']),,
                'VJUMLAH'       => $rs->fields['amount'],
                'VBPRID'                => $rs->fields['bprid'],
                'VDOC'          => $rs_doc->getMenu2('doc_id'.$rs->fields['bprid'], $doctor_id,true,false,1,'id="doctor_id'.$rs->fields['bprid'].'"'),
    	        'VKET'          => strtoupper($rs->fields['bill_type']),
                'VPROSES'       => '<input type="button" id="btn_'.$rs->fields['bprid'].'" value="Save" onclick="update_doctor(\'doctor_id'.$rs->fields['bprid'].'\','.$rs->fields['bprid'].');">'
          	));
          	$tpl->parseConcatDynamic('row');
          	$rs->moveNext();
        }
        
        
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_act_update_doctor ($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $base->db->BeginTrans();
		 
			$from = $this->get_var('from');
      $bprid = $this->get_var('bprid', -1);
      $bpid = $this->get_var('bpid', -1);
      $cost_dr = $this->get_var('cost_dr', 0);
		  $cost_dr_new = $this->get_var('cost_dr_new',0);
      $doctor_id = $this->get_var('doctor_id', -1);
			$doctor_id_val = $this->get_var('doctor_id_val', -1);
      $userid = $_SESSION['userdata']->pid;
			$regpid = $base->dbGetOne("SELECT regpid FROM bill_patient_row WHERE bprid = $bprid");
			$mydccid = $base->dbGetOne("SELECT dccid  FROM bill_patient_row WHERE bprid = $bprid");
			$mypplid = $base->dbGetOne("SELECT pplid  FROM bill_patient_row WHERE bprid = $bprid");
			if(!$mypplid) $mypplid = null;
			$mycoaid_charges = $base->dbGetOne("SELECT coaid_cost FROM bill_patient_row WHERE bprid = $bprid");
			$did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");
			$nama_pasien = $base->dbGetOne("SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) FROM regpatient a JOIN person b ON (a.pid = b.pid) WHERE a.regpid = $regpid ");
			$nama_pasien = str_replace("'","`",$nama_pasien);
    	$cek_ap = $base->dbGetOne("SELECT bpid, amount, amount_paid FROM ap_medical_service WHERE bpid = $bpid AND pid = ".$doctor_id_val);
			$paket = $this->get_var('paket');
			$catatan_ar = $this->get_var('catatan_ar');
      if ($cek_ap != '')
      {
        $base->db->RollbackTrans();
        die("3");
      }
      else
      {
        // ganti nama dokter nya di description
        $sql = "SELECT a.description, a.doctor_id , b.name_real,a.sales_rs,a.cost_dr,a.selisih_dr,a.selisih_dr_plus
                FROM bill_patient_row a, person b
                WHERE a.doctor_id = b.pid AND a.bprid = ".$bprid;
        $data_lama = $base->dbQuery($sql);

		    $description_lama = $data_lama->fields['description'];
        $nama_lama = $data_lama->fields['name_real'];
        $nama_baru = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_id);
		    $description_baru = str_replace($nama_lama, $nama_baru, $description_lama);
	// end - ganti namanya di description
	$sales_rs = $base->dbGetone("SELECT (CASE WHEN is_paket = 't' AND COALESCE(ppid,0) > 0 THEN (cost_dr + sales_rs) - $cost_dr ELSE (amount + potongan) - $cost_dr END) as sales_rs from bill_patient_row where bprid=".$bprid);

//				echo $cost_dr_new.' || '.$cost_dr .' - '.$data_lama->fields['selisih_dr'].' + '.$data_lama->fields['selisih_dr_plus']."<br>";
				$hitung = $cost_dr-$data_lama->fields['selisih_dr']+$data_lama->fields['selisih_dr_plus'];
//				echo "<br><br>".$hitung;
				if($from == 'verif'){
					if($cost_dr_new <= ($cost_dr - $data_lama->fields['selisih_dr'] + $data_lama->fields['selisih_dr_plus'])){
            $selisih_dr = ($cost_dr - $data_lama->fields['selisih_dr'] + $data_lama->fields['selisih_dr_plus']) - $cost_dr_new;
						$selisih_dr2 = $selisih_dr + $data_lama->fields['selisih_dr'];
            $add = "selisih_dr = ".$selisih_dr2.",";
            $add .= "selisih_dr_plus = ".intval($data_lama->fields['selisih_dr_plus']).",";
            $tipe = "min";
          }else{
            $selisih_dr_plus = $cost_dr_new - ($cost_dr - $data_lama->fields['selisih_dr'] + $data_lama->fields['selisih_dr_plus']);
						$selisih_dr_plus2 = $selisih_dr_plus + $data_lama->fields['selisih_dr_plus'];
            $add = "selisih_dr = ".intval($data_lama->fields['selisih_dr']).",";
            $add .= "selisih_dr_plus = ".$selisih_dr_plus2.",";
            $tipe = "plus";
          }
					$add .= "catatan_ar = '".$catatan_ar."',";
				}

				$description_baru = str_replace("'","''",$description_baru);
        $sql = "UPDATE bill_patient_row
                SET description = '$description_baru',
                  doctor_id = $doctor_id,
                  sales_rs = (CASE WHEN is_paket = 't' AND COALESCE(ppid,0) > 0 THEN (cost_dr + sales_rs) - $cost_dr ELSE (amount + potongan) - $cost_dr END),
                  cost_dr = $cost_dr,
                  modify_time = NOW(),
									$add
                  modify_id = $userid
                WHERE bprid = ".$bprid;

        $ok = $base->dbQuery($sql);


	if($from == 'verif'){

	//	$cek_data = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE reff_id = $bprid AND gttid = 89");
	//	if($cek_data){
	//		$del_data = $base->dbGetOne("SELECT reverse_journal_by_gltid($cek_data)");
	//}

 		$mygltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
		$mycoaid_cost = $base->dbGetOne("SELECT coaid_provision FROM department_coa WHERE did = $did LIMIT 1");
		$nama_pasien = pg_escape_string($nama_pasien);
		
		if($tipe == 'min' && $selisih_dr <> 0){
			$sql = "INSERT INTO gl_trans (gltid, gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
      VALUES ($mygltid, 89, $bprid , NOW(),'Koreksi Hutang Dokter ".$description_baru."  PS: ".$nama_pasien."', $regpid,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")";
    $ok = $base->dbQuery($sql);

      $sql1 = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid,gttid)
           VALUES (".$mygltid.",".$mycoaid_cost.",".$selisih_dr.",0,'".$description_baru." PS: ".$nama_pasien."', $regpid, $bprid , NOW() ,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",$mydccid,89)";
       $ok1 = $base->dbQuery($sql1);

       $sql2 = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid,gttid)
           VALUES (".$mygltid.",".$mycoaid_charges.",0,".$selisih_dr.",'".$description_baru." PS: ".$nama_pasien."', $regpid, $bprid , NOW() ,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",$mydccid,89)";
       $ok2 = $base->dbQuery($sql2);
    }else if ($selisih_dr_plus <> 0){
				$sql = "INSERT INTO gl_trans (gltid, gttid,reff_id,trans_date,description,regpid,create_id,modify_id)
      VALUES ($mygltid, 89, $bprid , NOW(),'Koreksi Hutang Dokter ".$description_baru."  PS: ".$nama_pasien."', $regpid,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")";
		    $ok = $base->dbQuery($sql);
			
        $sql1 = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid,gttid)
           VALUES (".$mygltid.",".$mycoaid_cost.",0,".$selisih_dr_plus.",'".$description_baru." PS: ".$nama_pasien."', $regpid, $bprid , NOW() ,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",$mydccid,89)";
       $ok1 = $base->dbQuery($sql1);

       $sql2 = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,regpid,bprid,trans_date,create_id,modify_id, dccid,gttid)
           VALUES (".$mygltid.",".$mycoaid_charges.",".$selisih_dr_plus.",0,'".$description_baru." PS: ".$nama_pasien."', $regpid, $bprid , NOW() ,".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",$mydccid,89)";
        $ok2 = $base->dbQuery($sql2);
    }
	
	}

	$sql_history = "INSERT INTO history_edit_dokter(bprid,create_id,create_time,doctor_id,doctor_id_old,sales_rs,sales_rs_old,cost_dr,cost_dr_old,description)
                        VALUES (".$bprid.",".$userid.",'NOW()','".$doctor_id."','".$data_lama->fields['doctor_id']."',".$sales_rs.",".$data_lama->fields['sales_rs'].",".$cost_dr.",".$data_lama->fields['cost_dr'].",'".$description_baru."')";

        $ok = $base->dbQuery($sql_history);
        // $ok = $base->dbQuery("UPDATE bill_patient_row SET doctor_id = $doctor_id WHERE bprid = ".$bprid);

        if ($base->db->debug == true)
        {
          $base->db->RollbackTrans();
          die("4");
        }

        if ($ok)
        {
          $base->db->CommitTrans();
          die("1");
        }
        else
        {
          $base->db->RollbackTrans();
          die("2");
        }
      }
    } /*}}}*/

    function sub_detail_tindakan_dokter($base)/*{{{*/
    {
        set_time_limit(0);
      	//$base->db->debug = true;
        $dp  = new dateparse;
	    require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
	    $objReader = PHPExcel_IOFactory::createReader('Excel5');
	    $objPHPExcel = $objReader->load(dirname(__FILE__)."/detail_tindakan.xls");
	    
		$doctor_id = $this->get_var('doctor_id');
		$is_inp = $this->get_var('is_inp');
		$hari1 = $this->get_var('d');
		$id_penjamin = $this->get_var('id_penjamin');
        $hari2 = $this->get_var('d2');
        $bulan1 = $this->get_var('m');
        $bulan2 = $this->get_var('m2');
        $tahun1 = $this->get_var('y');
        $tahun2 = $this->get_var('y2');
        $is_verif = $this->get_var('is_verif',0);
        
        $tanggal1 = $tahun1.'-'.str_pad($bulan1,2,'0',STR_PAD_LEFT).'-'.str_pad($hari1,2,'0',STR_PAD_LEFT);
        $tanggal2 = $tahun2.'-'.str_pad($bulan2,2,'0',STR_PAD_LEFT).'-'.str_pad($hari2,2,'0',STR_PAD_LEFT);
        
        $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$doctor_id);
	
	$ifirm_id_bpjs = $base->dbgetone("SELECT data FROM configs_rs where confname='ifirm_jaspel_bpjs'");
	
	$addsql = "";
        if($id_penjamin!=''){
          if($id_penjamin == 1){
            $addsql .= " AND r.ifirm_id IS NULL ";
          }else if($id_penjamin==2){
            $addsql .= " AND r.ifirm_id in(".$ifirm_id_bpjs.") ";
          }else if ($id_penjamin==3) {
            $addsql .= " AND r.ifirm_id not in (".$ifirm_id_bpjs.") AND c.ifirm_id NOTNULL";
          }
        }

        if($is_verif==1){
			  	$addsql .= " AND bp.is_verif is not true";
			  }elseif($is_verif==2){
			  	$addsql .= " AND bp.is_verif is true";
			  }else{
			  	$addsql .= "";
			  }



        $noreg = trim($this->get_var('noreg'));
        if (!empty($noreg)) {
          $addsql .= " AND r.no_reg = '$noreg'";
        }
        
        $dp  = new dateparse;
        
		$sql = "SELECT a.input_date, a.description, CASE WHEN r.pid=0 THEN nama_bebas ELSE pp.name_real END AS nama_pasien, a.numcount, (a.amount + a.potongan + a.discount) AS nominal,
                	   a.cost_dr, a.sales_rs, a.discount, a.doctor_id, 
                       a.bprid, r.pid, a.regpid, r.is_inpatient, a.bpid, r.no_reg,COALESCE(if.ifirm_name,'PRIBADI') as penjamin
                FROM bill_patient_row a
                INNER JOIN regpatient r ON(r.regpid=a.regpid)
                INNER JOIN person pp ON(pp.pid=r.pid)
                INNER JOIN bill_patient bp ON(bp.bpid=a.bpid)
								LEFT JOIN insurance_firm if ON (r.ifirm_id = if.ifirm_id)
                WHERE a.cost_dr<>0 AND date(DATE(bp.bill_date)) BETWEEN '$tanggal1' AND '$tanggal2'
                    AND CASE WHEN a.bphid = 5 THEN
                                     (
                                      SELECT dd.tester_id
                                      FROM radiologi_order cc, radiologi_order_mst dd
                                      WHERE cc.romid = dd.romid AND cc.roid = a.bill_id
                                     )
                    	  ELSE COALESCE(a.doctor_id,0)
                          END =$doctor_id
		    $addsql
                ORDER BY a.regpid, a.input_date, a.bphid, a.description";
			$rs = $base->dbquery($sql);
			$col = 3;
            $no=1;
            
            $regpid = '';
            $status_bayar = 'BELUM';
			while (!$rs->EOF)
			{
			     /*
                if($regpid!=$rs->fields['regpid'])
                {
                    $sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$rs->fields['bpid'] . " and a.pay_type<>3";
    				$payment = $base->dbGetOne($sql);
    				
    				$sql = "SELECT dp_reversed FROM gl_ar_ap_jo WHERE bpid=".$rs->fields['bpid'];
    				$payment = $payment + $base->dbGetOne($sql);    
                }
                */
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValue("A{$col}", $no++.' ')
				->setCellValue("B{$col}", date('Y-m-d',strtotime($rs->fields['input_date'])))
				->setCellValue("C{$col}", $rs->fields['description'])
				->setCellValue("D{$col}", $rs->fields['nama_pasien'])
				->setCellValue("E{$col}", $this->get_medical_record_id($rs->fields['pid']).' / '.$rs->fields['no_reg'])
				->setCellValue("F{$col}", $rs->fields['penjamin'])
				->setCellValue("G{$col}", ($rs->fields['is_inpatient']=='t')?'INAP':'JALAN')
				->setCellValue("H{$col}", $rs->fields['numcount'])
				->setCellValue("I{$col}", $rs->fields['nominal'])
				->setCellValue("J{$col}", $rs->fields['cost_dr'])
				->setCellValue("K{$col}", $rs->fields['sales_rs'])
				->setCellValue("L{$col}", $rs->fields['discount'])
				->setCellValue("M{$col}", (($rs->fields['cost_dr'] == 0 || $rs->fields['nominal'] == 0) ? 0 : round($rs->fields['cost_dr']/$rs->fields['nominal']*100,2)))
				->setCellValue("N{$col}", $rs->fields['bprid'].' ');

				
                $regpid = $rs->fields['regpid'];
   	            $rs->moveNext();
				$col++;
			}
			$objPHPExcel->setActiveSheetIndex(0);
			
			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="Detail Tindakan Dokter.xls"');
			header('Cache-Control: max-age=0');
			$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
			$objWriter->save('php://output');
			exit;
    }/*}}}*/

	function sub_list_pasien_kso($base)/*{{{*/
    {
      //if ($_SESSION['userdata']->pid==1) $base->db->debug=true;

      $tgl1 = $this->get_var('mydate',date('d-m-Y'));
      $tgl2 = $this->get_var('mydate2',date('d-m-Y'));
      $status = $this->get_var('status','f');
      $is_excel = $this->get_var('is_excel');

      if($status=='f'){
        if($is_excel!='t'){
          $tpl = $base->_get_tpl('list_pasien_kso.html');
        }else{
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=rekap_pembayaran_dokter.xls');
          $tpl = $base->_get_tpl('list_pasien_kso.html');

          $tpl->defineDynamicBlock('XLSHIDE');
          $tpl->assign('XLSHIDE', '');
        }
      }else{
        if($is_excel!='t'){
          $tpl = $base->_get_tpl('list_pasien_kso_ranap.html');
        }else{
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=rekap_pembayaran_dokter.xls');
          $tpl = $base->_get_tpl('list_pasien_kso_ranap.html');

          $tpl->defineDynamicBlock('XLSHIDE');
          $tpl->assign('XLSHIDE', '');
        }
      }

      $tpl->defineDynamicBlock('row');

      $d = new dateparse;

      if($status=='f'){
        $sql = "SELECT DISTINCT ON (a.pid, DATE(b.reg_date)) a.pid, (CASE WHEN a.pid=0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien , DATE(b.reg_date) AS tgl_regis, c.name_formal, 
                  CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'Pasien Umum' ELSE d.ifirm_name END AS penjamin, b.no_reg, DATE(b.discharge_date) AS discharge_date
                 --count(a.pid) as jumlah,
                FROM person a
                LEFT JOIN regpatient b ON a.pid = b.pid
                LEFT JOIN department c ON c.did = b.current_dept_nr
                LEFT JOIN insurance_firm d ON d.ifirm_id = b.ifirm_id
                WHERE (DATE(b.reg_date) BETWEEN date('$tgl1') AND date('$tgl2'))  AND b.is_inpatient = 'f' AND b.current_dept_nr NOT IN (57, 67,29,66,61)
					AND b.regpid NOT IN (SELECT a.regpid FROM radiologi_order a, radiologi_setup b, regpatient c WHERE b.rsid=a.rsid AND c.regpid=a.regpid AND c.pid=0) 
                GROUP BY a.pid, (CASE WHEN a.pid=0 THEN b.nama_bebas ELSE a.name_real END), DATE(b.reg_date), c.name_formal, CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'Pasien Umum' ELSE d.ifirm_name END, b.no_reg, DATE(b.discharge_date)";
      }else{
        $sql = "SELECT a.pid, a.name_real AS nama_pasien, b.reg_date AS tgl_regis, c.bed_prefix, d.class_name, e.room_location,
                  CASE WHEN COALESCE(b.ifirm_id, 0) = 0 THEN 'Pasien Umum' ELSE f.ifirm_name END AS penjamin
                FROM person a
                LEFT JOIN regpatient b ON a.pid = b.pid
                LEFT JOIN hotel_bed c ON c.hbid = b.current_bed_nr
                LEFT JOIN hotel_room e ON e.hrid = c.hrid
                LEFT JOIN hotel_class d ON d.hcid = e.hcid
                LEFT JOIN insurance_firm f ON f.ifirm_id = b.ifirm_id
                WHERE (DATE (b.reg_date) BETWEEN '$tgl1' AND '$tgl2') AND b.is_inpatient = 't' AND b.current_dept_nr NOT IN (57, 67) AND b.discharge_date IS NOT NULL";
      }
      
      $rs = $base->dbquery($sql);
      
      $no = 1;
      if($rs->EOF){
        $tpl->assign('row','Data Tidak Diketemukan');
      }
      
      $pid_new = "";
      $tgl_new = "";
      while (!$rs->EOF) {
        /*if (($pid_new==$rs->fields['pid']) && ($tgl_new==$rs->fields['tgl_regis'])) {
          $no_new = "";
          $rm_new = "";
          $nm_new = "";
          $regis_new = "";
        }else{
          $no_new = $no++;
          $rm_new = $this->get_medical_record_id($rs->fields['pid']);
          $nm_new = $rs->fields['nama_pasien'];
          $regis_new = $d->isodate2date($rs->fields['tgl_regis']);
        }*/

	$no_new = $no++;
        // $rm_new = $this->get_medical_record_id($rs->fields['pid']);
        $rm_new = $this->get_medical_record_id($rs->fields['pid']);
	if ($is_excel=='t') $rm_new = "<span style=\"color:#fff;\">'</span>".$this->get_medical_record_id($rs->fields['pid']);
        $nm_new = $rs->fields['nama_pasien'];
        $regis_new = $d->isodate2date($rs->fields['tgl_regis']);

        $tpl->assignDynamic('row', array(
          'VNO'         => $no_new,
          'REKAMEDIS'   => $rm_new,
          'VNAMAPASIEN' => $nm_new,
          'VTANGGAL'    => $regis_new,
          'VDEPARTMENT' => $rs->fields['name_formal'],
          'VPENJAMIN'   => $rs->fields['penjamin'],
          'VBED'        => $rs->fields['bed_prefix'],
          'VKELAS'      => $rs->fields['class_name'],
          'VRUANGAN'    => $rs->fields['room_location'],
        ));

        $pid_new=$rs->fields['pid'];
        $tgl_new=$rs->fields['tgl_regis'];

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $status_pas ="SELECT 'Rawat Jalan' AS nama, 'f' AS id UNION
                    SELECT 'Rawat Inap' AS nama, 't' AS id";
      $rs_status = $base->dbquery($status_pas);

      $tpl->assign(array(
        'TGL1'    => $tgl1,
        'TGL2'    => $tgl2,
        'VDOC_ID' => $doctor_id,
        'VBPID'   => $bpid,
        'VPID'    => $pid,
        'VREGPID' => $regpid,
        'VSTATUS' => $rs_status->getMenu2('status', $status, false, false, 1, 'id="status"'),
        'SID'     => MYSID,
      ));
      
      $this->tpl = $tpl;
    }/*{{{*/

  function sub_report_bill_patient ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = new dateparse;
    $tpl = $base->_get_tpl('report_bill_patient.html');
    $tpl->defineDynamicBlock(array('search', 'print', 'row'));

    $tgl1      = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2      = $this->get_var('tgl2', date('d-m-Y'));
    $key_norm  = $this->get_var('key_norm');
    $key_noreg = $this->get_var('key_noreg');
    $key_nama  = $this->get_var('key_nama');
    $key_poli  = $this->get_var('did');
    $key_tipe  = $this->get_var('tipe_reg');
    $id_penjamin = $this->get_var('id_penjamin');
    $doctor_id = $this->get_var('doctor_id');
    $key_lunas = $this->get_var('lunas');
    $excel     = $this->get_var('xls');
    $prn       = $this->get_var('prn');

    //XLS ATAU HTML ?
    if ($excel == 't') {
      $tpl->Assign('search','');
      $tpl->Assign('print','');

      $tableTitle = 'tableTitle';
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_bill_patient_'.$tgl1.'_'.$tgl2.'.xls');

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
    } else if ($prn == 't') {
      $tpl->Assign('search', '');
      $tableTitle = 'print';
    } else {
      $tpl->Assign('print', '');
      $tableTitle = 'tableTitle';
    }

    $sqd = "SELECT name_formal, did FROM department WHERE did NOT IN (17, 5, 15) AND dept_type = '0' ORDER BY name_formal DESC"; //kecuali adm(17),rawat inap(5),lab(15)
    $rd = $base->dbquery($sqd);
    $cb_poli = $rd->getMenu2('did', $key_poli, true, false, 0, 'class="textbox" id="did"');

    $tipe_reg = $base->dbQuery("SELECT 'Rawat Inap' AS nama, '0' AS id UNION ALL SELECT 'Rawat Jalan' AS nama, '1' AS id");
    $cb_tipereg = $tipe_reg->getMenu2('tipe_reg', $key_tipe, true, false, 0, 'class="textbox" id="tipe_reg"');

    $rs_lunas = $base->dbQuery("SELECT 'Lunas' AS nama,'0' AS id UNION ALL SELECT 'Belum Lunas' AS nama, '1' AS id");
    $cb_lunas = $rs_lunas->getMenu2('lunas', $key_lunas, true, false, 0, 'class="textbox" id="lunas"');

    $sqd = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY nama";
    $rsd = $base->dbquery($sqd);
    $cbdoctor = $rsd->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox" id="doctor_id"');

    $sqlf = "SELECT 'Umum' AS nama, 1 AS kode UNION ALL
            SELECT 'JKN / BPJS' AS nama, 2 AS kode UNION ALL 
            SELECT 'Penjamin Dan Perusahaan' AS nama, 3 AS kode";
    $rsf = $base->dbQuery($sqlf);
    $cbfirm = $rsf->getMenu2('id_penjamin', $id_penjamin, true, false, 0, 'id="id_penjamin" class="textbox"');

    $tpl->assign(array(
      'Periode Awal'  => $base->getLang('Periode Awal'),
      'Periode Akhir' => $base->getLang('Periode Akhir'),
      'No RM'         => $base->getLang('No. RM'),
      'No Reg'        => $base->getLang('No. Reg'),
      'Nama'          => $base->getLang('Nama Pasien'),
      'Lunas'         => $base->getLang('Status Billing'),
      'Poli'          => $base->getLang('Poli'),
      'Tipe Reg'      => $base->getLang('Tipe Registrasi'),
      'NO'            => $base->getlang('No'),
      'RM'            => $base->getlang('RM'),
      'NAMA'          => $base->getlang('Nama'),
      'FIRM'          => $base->getlang('Penjamin'),
      'REGDATE'       => $base->getlang('Tgl. Reg'),
      'REG'           => $base->getlang('Reg'),
      'USERREG'       => $base->getlang('User Reg'),
      'DEPT'          => $base->getlang('Dept'),
      'DOKTER'        => $base->getlang('Dokter'),
      'TREATMENT'     => $base->getlang('Treatment'),
      'RESEP'         => $base->getlang('Resep'),
      'TIMEBILL'      => $base->getlang('Waktu Bill'),
      'USERBILL'      => $base->getlang('User Bill'),
      'TIMEPAY'       => $base->getlang('Waktu Bayar'),
      'USERPAY'       => $base->getlang('User Bayar'),
      'LUNAS'         => $base->getlang('Lunas / Belum lunas'),
      'TIPE_REG'      => $base->getlang('Tipe Registrasi'),
      'TOTBILL'       => $base->getlang('Total Bill'),
      'DETAIL'        => $base->getlang('Detail'),
      'vtgl1'         => $tgl1,
      'vtgl2'         => $tgl2,
      'VCB_POLI'      => $cb_poli,
      'VCB_TIPEREG'   => $cb_tipereg,
      'VCB_LUNAS'     => $cb_lunas,
      'KEY_NORM'      => $key_norm,
      'KEY_NOREG'     => $key_noreg,
      'KEY_NAMA'      => $key_nama,
      'CBDOC'         => $cbdoctor,
      'CBFIRM'        => $cbfirm,
      'listing'       => ($prn == 't')? 'print' : 'listing',
      'VKETPERIODE'   => ($prn == 't' || $excel == 't') ? $base->getLang('Periode : ').$tgl1.' s/d '.$tgl2 : '',
      'ACTION'        => '?mod=keuangan_pendapatan2&cmd=report_bill_patient&'.MYSID,
      'mod_excel'     => '?mod=keuangan_pendapatan2_noheader&cmd=report_bill_patient&'.MYSID,
      'sid'           => MYSID,
    ));

    if ($this->get_var('is_show') == 't') {
      $tpl->assign('SHWGRID', '');

      $sqlfilter = "";
      if ($key_norm != "") {
        $key_norm = preg_replace("/\D/", "", $key_norm);
        $sqlfilter .= " AND a.pid = ".$key_norm;
      }

      if ($key_noreg != "")
          $sqlfilter .= " AND a.no_reg LIKE '%".trim($key_noreg)."%'";

      if ($key_nama != "")
          $sqlfilter .= " AND (LOWER(c.name_real) LIKE LOWER('%".trim($key_nama)."%') OR LOWER(a.nama_bebas) LIKE LOWER('%".trim($key_nama)."%'))";

      if ($key_poli != "")
          $sqlfilter .= " AND f.did = ".$key_poli;

      if ($key_tipe != "") {
        if ($key_tipe == 1)
          $sqlfilter .= " AND a.is_inpatient IS NOT TRUE";

        if ($key_tipe == 0)
          $sqlfilter .= " AND a.is_inpatient IS TRUE";
      }

      if ($key_lunas != "") {
        if ($key_lunas == 1)
          $sqlfilter .= " AND b.is_closed IS NULL";

        if ($key_lunas == 0)
          $sqlfilter .= " AND b.is_closed = 't'";
      }

      if ($doctor_id)
        $sqlfilter .= " AND a.doctor_id = ".$doctor_id;

      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
      if ($id_penjamin == 1)
        $sqlfilter .= " AND COALESCE(a.ifirm_id, 0) = 0";
      elseif ($id_penjamin == 2)
        $sqlfilter .= " AND a.ifirm_id = $ifirm_bpjs";
      elseif ($id_penjamin == 3)
        $sqlfilter .= " AND COALESCE(a.ifirm_id, 0) <> 0 AND a.ifirm_id <> $ifirm_bpjs";

      //query utama
      $sql = "SELECT (CASE WHEN a.ifirm_id IS NOT NULL OR a.ifirm_id = 0 THEN
                  (SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = a.ifirm_id)
                ELSE
                  '-'
                END) AS ifirm, a.ifirm_id, a.regpid AS regpidpat, a.*, b.*, c.*, d.name_real AS userreg, e.name_real AS namadokter, f.name_formal AS namadept,
                (SELECT COUNT(g.bprid) FROM bill_patient_row g WHERE a.regpid = g.regpid AND g.bphid IN (3, 42)) AS ada_tdk,
                (SELECT COUNT(h.bprid) FROM bill_patient_row h WHERE a.regpid = h.regpid AND h.bphid = 16) AS ada_obat, b.bill_date,
                (CASE WHEN b.bpid IS NULL THEN
                  ''
                ELSE
                  (SELECT j.name_real FROM person j WHERE j.pid = b.create_id)
                END) AS user_bill,
                (CASE WHEN b.bpid IS NULL THEN
                  NULL
                ELSE
                  (SELECT k.pay_date FROM bill_patient_payment k, person l WHERE k.create_id = l.pid AND k.bpid = b.bpid LIMIT 1)
                END) AS time_pay,
                (CASE WHEN b.bpid IS NULL THEN
                  NULL
                ELSE
                  (SELECT n.name_real FROM bill_patient_payment m, person n WHERE m.create_id = n.pid AND m.bpid = b.bpid LIMIT 1)
                END) AS user_pay,
                (CASE WHEN b.is_closed AND b.total_amount = 0 AND b.total_discount > 0 THEN
                  TRUE
                ELSE
                  FALSE
                END) AS paybycomp,
                COALESCE((b.total_amount + b.total_discount), 0) AS total_bill
              FROM regpatient a
              LEFT JOIN bill_patient b ON a.regpid = b.regpid
              LEFT JOIN person d ON a.create_id = d.pid
              LEFT JOIN person e ON a.doctor_id = e.pid
              LEFT JOIN department f ON a.current_dept_nr = f.did, person c
              WHERE a.pid = c.pid AND DATE(a.reg_date) BETWEEN '$tgl1' AND '$tgl2' $sqlfilter
              ORDER BY a.reg_date DESC";

      if (!empty($this->P))
        $arr = $this->P;
      else if (!empty($this->Q))
        $arr = $this->Q;

      foreach ($arr as $k => $v)
        if ($k != 'row' && $k != 'mod')
          $add_link .= "&cmd=rep_manual_jurnal_ar&".$k."=".$v."";

      $link .= $add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link;

      $p = new TeraNavbar($base, 'row');
      $p->show_page_num = false;
      if ($excel == 't' || $prn == 't')
        $rs = $base->dbQuery($sql); //ngga ada paging
      else
        $rs = $p->Execute($sql, ($base->kcfg['maxnum']), ($base->kcfg['maxnum']));

      $l = "";
      $links = $p->getlinks("all", "on");
      if (count($links) > 0) {
        for ($y = 0; $y < count($links); $y++)
          $l .= $links[$y] ."&nbsp;&nbsp;";

        $tpl->assign('PREVNEXT', $l);
      } else
        $tpl->assign('PREVNEXT', '');

      if ($excel == 't' || $prn == 't')
          $tpl->assign('PREVNEXT', '');

      if ($rs->recordCount() < 1)
        $tpl->assign('row', '<tr><td colspan="16" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

      $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
      $no = 1;

      if($rs->EOF) {
        $tpl->assign('row', '<tr><td colspan=16>Data Tidak Ditemukan</td></tr>');
        $tpl->assign('VSBTOTAL_L', '');
      } else {
        $vjml_sub = 0;
        $nx = $ny = 1;
        while (!$rs->EOF) {
          if ($rs->fields['ifirm_id'] == '' || $rs->fields['ifirm_id'] == 0)
            $dijamin = 'false';
          else
            $dijamin = 'true';

          if ($rs->fields['bpid'])
            $detailbill = '<input onClick="popFullScreen(\'print.php?mod=kasir_preview_bill_printable_new&regpid='.$rs->fields['regpidpat'].'&pid='.$rs->fields['pid'].'&bpid='.$rs->fields['bpid'].'&printable=yes&detail=yes&tipe=c&dijamin='.$dijamin.'&' . MYSID .'\');return false;" name="button" type="button" value="View Bill" />';
          else
            $detailbill = '<input onClick="popFullScreen(\'print.php?mod=kasir_lihat_tagihan&regpid='.$rs->fields['regpidpat'].'&pid='.$rs->fields['pid'].'&' . MYSID .'\');return false;" name="button" type="button" value="View Bill" />';

          $tpl->assignDynamic('row', array(
            'VNO'         => $no + $num,
            'VREGDATE'    => $dp->dbtstamp2europedate($rs->fields['reg_date']).' '.$dp->dbtstamp2stringtime($rs->fields['reg_date']),
            'VREG'        => $rs->fields['no_reg'],
            'VRM'         => $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'       => ($rs->fields['pid'] == 0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'],
            'VUSERREG'    => $rs->fields['userreg'],
            'VDEPT'       => $rs->fields['namadept'],
            'VDOKTER'     => $rs->fields['namadokter'],
            'VTREATMENT'  => ($rs->fields['ada_tdk'] > 0) ? $rs->fields['ada_tdk'] : '',
            'VRESEP'      => ($rs->fields['ada_obat'] > 0) ?  $rs->fields['ada_obat'] : '',
            'VTIMEBILL'   => $dp->dbtstamp2europedate($rs->fields['bill_date']).' '.$dp->dbtstamp2stringtime($rs->fields['bill_date']),
            'VUSERBILL'   => $rs->fields['user_bill'],
            'VTIMEPAY'    =>($rs->fields['paybycomp'] == 't') ? $base->getlang('Dijamin') :  $dp->dbtstamp2europedate($rs->fields['time_pay']).' '.$dp->dbtstamp2stringtime($rs->fields['time_pay']),
            'VUSERPAY'    => ($rs->fields['paybycomp'] == 't') ? $base->getlang('Dijamin') : $rs->fields['user_pay'],
            'VPENJAMIN'   => $rs->fields['ifirm'],
            'VTOTBILL'    => $this->format_money($base, $rs->fields['total_bill']),
            'VDETAIL'     => $detailbill,
          ));

          $no++;
          $tpl->parseConcatDynamic('row');
          $rs->MoveNext();
        }
      }
    } else
      $tpl->assign('SHWGRID', 'none');

      $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_xls_share($base)/*{{{*/
	{
		#if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		#$this->myprint_r($this->P);
		$mode = $this->get_var('mode');

		if($mode=='clear'){
			$tpl = $base->_get_tpl('upload_download_share.html');
			
			$tpl->assign(array(
				'APDATE'	=>	$base->getLang('AP Date'),
				'DUEDATE'	=>	$base->getLang('Due Date'),
				'dnow1'		=>	date('d-m-Y'),
				'dnow2'		=>	date('d-m-Y'),
			));

			$this->tpl = $tpl;
		} elseif($mode=='download') {
			// $this->sub_list_unbilled_one($base);
      $this->_download_detail_unbill_dokter($base);
		} elseif($mode=='upload') {
      $is_debug = false;
      $base->db->beginTrans();
      /*if($this->S['userdata']->pid == 1) {
        $base->db->debug = true;
        $is_debug = true;
      }*/
			
			$this->P['apdate'] = $this->get_var('apdate', date('d-m-Y'));
			$this->P['apdate_due'] = $this->get_var('apdate_due', date('d-m-Y'));
			$this->P['from_upload'] = 't';
			
			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$filename = '_'.$ifirm_id.'_'.$_SESSION['userdata']->pid.'_'.date('YmdHis').'.xls';
			
			// $this->myprint_r($data);
      $this->P['doctor_id'] = trim(str_replace(": ","",$data[5][3]));
      // var_dump($this->P['doctor_id']);
      
      // $data_ap = array();
      foreach ($data as $myno => $myrow) 
      {
        if ($myno < 9) continue; //skip untuk judul & header
        
        $bpid         = $myrow[2];
        $bprid        = $myrow[3];
        $noreg        = substr($myrow[7],4);
        $sep          = $myrow[13];
        $inacbg       = $myrow[15];
        $gross_dr     = $myrow[17];
        $cost_dr      = $myrow[18];
        $cost_dr_bpjs = $myrow[19];
        
        //cek kolom Share Dokter (By Rumah Sakit) >> $myrow[19], 
        //klo ga kosong, update field cost_dr_bpjs di bill_patient_row
        if($cost_dr_bpjs != '') {
          $sqlu[] = "UPDATE bill_patient_row SET cost_dr_bpjs=$cost_dr_bpjs WHERE bprid=$bprid";
          $cost_dr_diakui = $cost_dr_bpjs;
        } else {
          $cost_dr_diakui = $cost_dr;
        }
        
        $this->P['bpid'][$bpid]               = $bpid;
        $this->P['amount'][$bpid]             += $cost_dr_diakui;
        $this->P['amount_gross'][$bpid]       += $gross_dr;
        $this->P['noreg'][$bpid]              = $noreg;
        $this->P['inacbg'][$bpid]             = $inacbg;
        $this->P['amount_real'][$bpid]        += $cost_dr ;
        $this->P['amount_gross_real'][$bpid]  += $gross_dr;
        $this->P['sep'][$bpid]                = $sep;
      }
      
      if(is_array($sqlu) && !empty($sqlu)) {
        $ret = $base->array_trans_execute($sqlu,$is_debug);
      }
      
      if($is_debug) {
        die("DEBUG!!!");
      }
      
      if($ret == '') {
        $ok = $this->sub_create_ap_doctor_fee($base);
      } else {
        $ok = false;
      }
      
      if($ok) {
        die("<script language='javascript'>alert('Data saved');window.close();</script>");
      } else {
        die("<script language='javascript'>alert('No data saved'); window.close();</script>");
      }

		}

  }/*}}}*/

  function _download_detail_unbill_dokter($base) /*{{{*/
  {
    $dp = New DateParse;
    $st = @intval($this->get_var('st'));
    $is_inpatient = $this->get_var('is_inpatient');
    $id_penjamin = $this->get_var('id_penjamin');
    $paypas = $this->get_var('paypas');
    $paystat = $this->get_var('paystat');
    $doctor_id = @intval($this->get_var('doctor_id'));
    $tgls = $this->_get_date_param($base);
    $start = $tgls['start'];
    $end = $tgls['end'];

    $handling_date = $this->handling_date($start, $end);
    if (!$handling_date)
    {
      die("<script language='javascript'>
            alert('Tanggal Tidak Sesuai');
            window.location.replace('?mod=keuangan_doctor_payment&cmd=list_unbilled&".MYSID."');
          </script>");
    }
    require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
    $objReader = PHPExcel_IOFactory::createReader('Excel5');
    $objPHPExcel = $objReader->load(dirname(__FILE__)."/detail_tindakan2.xls");
    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
    $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);
    
    if ($st == 0)
      $addsql = "";
    elseif ($st == 1)
      $addsql = "AND a.bpid NOT IN (SELECT DISTINCT f.bpid FROM ap_medical_service f WHERE f.bpid IS NOT NULL AND f.pid = $doctor_id)";
    else
      $addsql = "AND (SELECT x.amsid FROM ap_medical_service x WHERE x.bpid=a.bpid AND x.pid='$doctor_id' LIMIT 1) IS NOT NULL";

    if ($is_inpatient == 'f')
      $addsql .= " AND c.is_inpatient = 'f'";
    elseif ($is_inpatient == 't')
      $addsql .= " AND c.is_inpatient = 't'";
      
    $ifirm_lkm = "7995";
    $ifirm_kemenkes = "7996,7997";
    if ($id_penjamin == 1) {
      $addsql .= " AND COALESCE(c.ifirm_id, 0) = 0";
      $penjaminnya = "UMUM";
    } elseif ($id_penjamin == 2) {
      $addsql .= " AND c.ifirm_id  IN ($ifirm_bpjs)";
      $penjaminnya = "JKN/BPJS";
    } elseif ($id_penjamin == 4) {
      $addsql .= " AND c.ifirm_id  IN ($ifirm_lkm)";
      $penjaminnya = "LKM";
    } elseif ($id_penjamin == 5) {
      $addsql .= " AND c.ifirm_id  IN ($ifirm_kemenkes)";
      $penjaminnya = "Kemenkes";
    } elseif ($id_penjamin == 3) {
      $addsql .= " AND COALESCE(c.ifirm_id, 0) <> 0 AND c.ifirm_id NOT IN ($ifirm_bpjs , $ifirm_lkm , $ifirm_kemenkes)";
      $penjaminnya = "Penjamin dan Perusahaan";
    } else {
      $penjaminnya = "Semua";
    }

    if ($paypas == 'lunas')
      $addsql .= " AND h.is_closed = 't'";
    elseif ($paypas == 'belum_lunas')
      $addsql .= " AND h.is_closed = 'f'";

    if ($paystat == 'paid')
      $addsql .= " AND ROUND(z.amount_paid) != 0 AND ROUND(z.amount_paid) >= ROUND(z.amount)";
    elseif ($paystat == 'not_paid')
      $addsql .= " AND (ROUND(z.amount_paid) = 0 OR ROUND(z.amount_paid) < ROUND(z.amount))";
    
    // SQL for braw, by dadan : 2008-01-08
    // Semua doctor's fee ditampilkan untuk pasien yg sudah discharged, kecuali untuk dept. REHAB MEDIK (curr_dept_nr=23)
    $sql = "SELECT a.regpid, a.bpid, a.bprid, a.input_date, c.pid, c.is_inpatient,
              (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END) AS nama, 
              get_doctor_name(c.doctor_id) AS doc_name, c.no_reg, c.no_sep,
              (CASE WHEN c.is_inpatient = 't' THEN l.class_name ELSE '-' END) as kelas_perawatan, 
              get_class_tanggungan(a.regpid) as kelas_tanggungan, DATE(h.bill_date) AS bill_date,
              (CASE WHEN c.ifirm_id = NULL THEN 'Pribadi' ELSE b.ifirm_name END) AS penjamin, 
              (h.total_amount + h.total_discount) AS tot_tagihan,
              (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0) ELSE 0 END) AS inacbg,
              (CASE WHEN a.is_gross_net = 't' THEN
                  COALESCE(cost_dr, 0)
                WHEN (a.bphid = 10 OR (a.bphid = 14 AND i.ob_detail_type = 2)) THEN
                  COALESCE(cost_dr, 0) + COALESCE(sales_rs, 0) - COALESCE(cost_jp, 0)
                ELSE
                  COALESCE(cost_dr, 0) + COALESCE(sales_rs, 0)
              END) AS gross, a.cost_dr,a.description
            FROM bill_patient_row a
              LEFT JOIN ap_medical_service z ON z.bpid = a.bpid AND z.pid = $doctor_id
              LEFT JOIN ob_order_detail i ON a.bphid = 14 AND a.bill_id = i.obodid 
              LEFT JOIN or_tindakan j ON a.bphid = 10 AND a.base_id = j.otdkid
              LEFT JOIN or_jenis k ON j.orjid = k.orjid
              JOIN regpatient c ON a.regpid = c.regpid
              JOIN person d ON c.pid = d.pid
              JOIN bill_patient h ON a.bpid = h.bpid
              LEFT JOIN vhotel_allbed l ON c.current_bed_nr = l.hbid
              LEFT JOIN insurance_firm b ON (b.ifirm_id = c.ifirm_id)
            WHERE a.bpid IS NOT NULL
              --AND (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr <> 0 END)
              AND a.cost_dr > 0
              AND DATE(h.bill_date) BETWEEN '$start' AND '$end' AND a.doctor_id IS NOT NULL
              AND COALESCE(a.doctor_id, c.doctor_id) = $doctor_id
              $addsql
            ORDER BY a.bpid ASC, h.bill_date ASC";
    /********************************************************************************************/
    /*$this->myprint_r($sql);
    die('debug');*/
    $rs = $base->dbquery($sql);
    $col = 9;
    $no=1;
    
    $periode_tgl = $dp->dbtstamp2string($start) ." s.d. ". $dp->dbtstamp2string($end);
    $dokter_ap = $base->dbGetOne("SELECT get_name($doctor_id)");
    
    $objPHPExcel->setActiveSheetIndex(0)
      ->setCellValue("C2", ": ".$periode_tgl) //periode tgl dipilih
      ->setCellValue("C3", ": ".$dokter_ap) //Nama Dokter AP
      ->setCellValue("C4", ": ".$penjaminnya) //Nama Penjamin Filtered
      ->setCellValue("C5", $doctor_id); //Id Dokter AP
    
    while (!$rs->EOF)
    {
      $bpid = $rs->fields['bpid'];
      $bprid = $rs->fields['bprid'];
      $tgl_input = date('Y-m-d H:i',strtotime($rs->fields['input_date']));
      $rm_pasien = $this->get_medical_record_id($rs->fields['pid']);
      $nama_pasien = $rs->fields['nama'];
      $reg_type = ($rs->fields['is_inpatient'] == 't') ? 'IP' : 'OP';
      $no_reg = $rs->fields['no_reg'];
      $dpjp = $rs->fields['doc_name'];
      $nama_kelas_perawatan = $rs->fields['kelas_perawatan'];
      $kelas_tanggungan = ($rs->fields['kelas_tanggungan']=='') ? '-' : 'Kelas '.(str_replace(array('Kelas','kelas','KELAS'),'',$rs->fields['kelas_tanggungan']));
      $bill_date = $rs->fields['bill_date'];
      $penjamin = $rs->fields['penjamin'];
      $no_sep = $rs->fields['no_sep'];
      $subtot = $rs->fields['tot_tagihan'];
      $tot_inacbg = floatval($rs->fields['inacbg']);
      $komponen = $rs->fields['description'];
      $gross = $rs->fields['gross'];
      $cost_dr = $rs->fields['cost_dr'];
      
      $objPHPExcel->setActiveSheetIndex(0)
      ->setCellValue("A{$col}", $no++) // No.
      ->setCellValue("B{$col}", $bpid) // bpid
      ->setCellValue("C{$col}", $bprid) // bprid
      ->setCellValue("D{$col}", $tgl_input) // tgl. tindakan / input date
      ->setCellValue("E{$col}", $rm_pasien) // No. RM
      ->setCellValue("F{$col}", $nama_pasien) // Nama Pasien
      ->setCellValue("G{$col}", $reg_type.' - '.$no_reg) // No.REG
      ->setCellValue("H{$col}", $dpjp) // No.REG
      ->setCellValue("I{$col}", $nama_kelas_perawatan) // Kelas Perawatan
      ->setCellValue("J{$col}", $kelas_tanggungan) // Kelas BPJS
      ->setCellValue("K{$col}", $bill_date) // Bill Date
      ->setCellValue("L{$col}", $penjamin) // Penjamin
      ->setCellValue("M{$col}", $no_sep) // No. SEP
      ->setCellValue("N{$col}", $subtot) // Status Pembayaran Pasien - Total Tagihan
      ->setCellValue("O{$col}", $tot_inacbg) // Status Pembayaran Pasien - Total Inacbg
      ->setCellValue("P{$col}", $komponen) // Nama Komponen / Tindakan
      ->setCellValue("Q{$col}", $gross) // Gross
      ->setCellValue("R{$col}", $cost_dr) // Share Dokter (By Aplikasi)
      ->setCellValue("S{$col}", ''); // Share Dokter (By Rumah Sakit)
      /**/
      $rs->moveNext();
      $col++;
    }
    $objPHPExcel->setActiveSheetIndex(0);
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="List Share Dokter.xls"');
    header('Cache-Control: max-age=0');
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
    $objWriter->save('php://output');
    exit;
  }/*}}}*/
}
?>
