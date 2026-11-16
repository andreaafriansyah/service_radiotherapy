<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class rekap_ap_dokter extends keuangan
{

  //parameter 'base' is a caller class that extends base class
  function rekap_ap_dokter(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->info_rs($base,$tpl);

    $this->tpl =& $tpl;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		//print('kontroller bapak : '.$_SERVER['REQUEST_URI'].'<br>');
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else
		{
		  if ($this->get_var('type') == 'accounting')
			return $this->sub_view_acc_flow($base);
		  else //default
			return $this->sub_view_flow($base);
		}
	}/*}}}*/
  
  function sub_rekap_share_dokter($base)/*{{{*/
  {
	$excel = $this->get_var('excel');	  
    $tpl = $base->_get_tpl("rekap_share_dokter.html");
	$dp = new dateparse;
	
	if($excel == 'yes')
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_share_doctor.'.xls);			
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);			
		$tpl->assign('STYLE.CSS'	, $css);
	}
	
	$tpl->defineDynamicBlock('form');
	$tpl->defineDynamicBlock('row');
	
	$mydate1 = $this->get_var('mydate1', '01-'.date('m-Y'));
	$mydate2 = $this->get_var('mydate2', date('d-m-Y'));
	$act = $this->get_var('act');
    
    //add iceo 11/09/13
    $is_inpatient = $this->get_var('is_inpatient');
    $rs_tipe_pasien = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'OP', 'f' UNION SELECT 'IP', 't'");
    $cb_tipe_pasien = $rs_tipe_pasien->getMenu2('is_inpatient', $this->get_var('is_inpatient'), false, false, 0, 'id="is_inpatient"');
		
	$tpl->assign(array(						
		'TITLE'			=> $base->getlang('Rekap AP Dokter'),
		'Periode' 		=> $base->getlang('Periode'),
		'MYDATE1' 		=> $mydate1,
		'MYDATE2' 		=> $mydate2,
		'Dokter' 		=> $base->getlang('Dokter'),
		'Total Jasa' 	=> $base->getlang('Total Jasa'),
		'dibuatakun'	=> $base->getlang('Dibuat Akun').'<br>'.$base->getlang('Pembayaran'),
		'dibayar' 		=> $base->getlang('Dibayar'),
		'AddlessAP' 	=> $base->getlang('Add/Less AP'),
		'Tax' 			=> $base->getlang('PPh 21'),
		'addless' 		=> $base->getlang('Add/Less'),
		'Potongan_cc' 	=> $base->getlang('Potongan CC'),
		'utang' 		=> $base->getlang('Bayar Utang'),
		'AP Not Paid'	=> $base->getlang('Belum').'<br>'.$base->getlang('Dibayar'),
		'SID'			=> MYSID,
        'tipe_pasien'   => $base->getlang('Reg. Type'),
        'cb_tipe_pasien'=> $cb_tipe_pasien,
	));
	
	$tot_bruto			= 0;
	$tot_total 			= 0;
	$tot_not_invoiced 	= 0;
	$tot_invoiced 		= 0;
	$tot_paid 			= 0;
	$tot_not_paid 		= 0;	
	
	if($act=='src')
	{
		
		if($excel == 'yes')
		{
			$tpl->assign('form','');
		}
		
		$tgl1 = explode('-',$mydate1);
		$tgl2 = explode('-',$mydate2);
		
		$tgl1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$tgl2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
        
        //add icep 110913        
        $addSQL = "";
        if($is_inpatient=='t')
            $addSQL = " AND f.is_inpatient = 't'";
        if($is_inpatient=='f')
            $addSQL = " AND f.is_inpatient = 'f'";
		
		$sql = "SELECT  COALESCE(b.reff_id, c.doctor_id) as pid, e.name_real,
						SUM(CASE WHEN c.coaid_charges IS NOT NULL AND c.doctor_id IS NOT NULL AND b.reff_id IS NULL THEN 
							(b.credit - b.debet) 
						ELSE
							0
						END) as jasa, 
						SUM(CASE WHEN c.coaid_charges IS NOT NULL AND b.reff_id IS NOT NULL THEN 
							(b.debet - b.credit) 
						ELSE
							0
						END) as sudah_diakui, 
						SUM(CASE WHEN a.gttid = 19 AND b.regpid IS NOT NULL THEN 
							(b.debet - b.credit) 
						ELSE
							0
						END) as paid, 
						MAX(zz.pph_curr) as pajak,
						MAX(zz.amount_addlessapnonppn) as addless,
                                                MAX(zz.amount_addlessap) as addless_ap,
                                                MAX(zz.amount_potongan_cc) as potongan_cc,
                                                MAX(zz.amount_hutang) as bayar_hutang,
                                                MAX(zz.amount_keskar) as keskar,
						/*
						SUM(CASE WHEN d.cbid_type = 2 THEN 
							(b.debet - b.credit) 
						ELSE
							0
						END) as addless_ap,
						SUM(CASE WHEN b.coaid = 4401 THEN 
							(b.credit - b.debet) 
						ELSE
							0
						END) as pajak,
						SUM(CASE WHEN d.cbid_type = 3 THEN 
							(b.credit - b.debet) 
						ELSE
							0
						END) as potongan_cc,
						SUM(CASE WHEN d.cbid_type = 4 THEN 
							(b.credit - b.debet) 
						ELSE
							0
						END) as bayar_hutang,    
						SUM(CASE WHEN d.cbid_type = 1 THEN 
							(b.debet - b.credit) 
						ELSE
							0
						END) as addless,
						*/
						
						SUM(CASE WHEN c.coaid_charges IS NOT NULL AND c.doctor_id IS NOT NULL AND b.reff_id IS NULL and c.cost_dr <> 0 THEN 
							(CASE WHEN c.is_gross_net = 't' THEN 
								 (c.cost_dr)
							ELSE 
								 (c.amount + c.potongan) 
							END)
						ELSE
							0
						END) as bruto_tot,
						SUM(CASE WHEN c.coaid_charges IS NOT NULL AND b.reff_id IS NOT NULL and c.cost_dr <> 0 THEN  
							(CASE WHEN c.is_gross_net = 't' THEN 
								 (c.cost_dr)
							ELSE 
								 (c.amount + c.potongan) 
							END)
						ELSE
							0
						END) as bruto
				FROM gl_trans a
					 JOIN gl_transdetail b ON a.gltid = b.gltid
					 LEFT JOIN bill_patient_row c ON b.regpid = c.regpid AND b.bprid = c.bprid AND b.coaid = c.coaid_charges
					 LEFT JOIN bill_patient cc ON c.bpid = cc.bpid
					 LEFT JOIN cashbank_inoutdetail d ON b.other_id = d.cbidid AND a.reff_id = d.cbiid AND a.gttid = 19
					 LEFT JOIN (SELECT aa.cbiid, bb.pph_curr, 
		     					SUM(CASE WHEN aa.cbid_type = 1 THEN
                        					aa.debet - aa.credit
                				            ELSE 0 END) as amount_addlessapnonppn, 
		     					SUM(CASE WHEN aa.cbid_type = 2 THEN
								aa.debet - aa.credit
                				            ELSE 0 END) as amount_addlessap, 
		     					SUM(CASE WHEN aa.cbid_type = 3 THEN
                        					aa.credit - aa.debet
				                            ELSE 0 END) as amount_potongan_cc, 
     							SUM(CASE WHEN aa.cbid_type = 4 THEN
		                        			aa.credit - aa.debet
                				            ELSE 0 END) as amount_hutang, 
		     					SUM(CASE WHEN aa.cbid_type = 5 THEN
                        					aa.credit - aa.debet
				                            ELSE 0 END) as amount_keskar
				                FROM cashbank_inoutdetail aa,
				                	 cashbank_inout bb
				                WHERE aa.cbiid = bb.cbiid
				                group by aa.cbiid, bb.pph_curr) zz ON d.cbiid = zz.cbiid
					 LEFT JOIN ap_medical_service g ON d.ref_id = g.amsid
					 LEFT JOIN bill_patient h ON g.bpid = h.bpid
					 LEFT JOIN person e ON COALESCE(b.reff_id, c.doctor_id) = e.pid AND e.is_doctor = 't'
                     LEFT JOIN regpatient f ON f.regpid=c.regpid
				WHERE DATE(COALESCE(cc.bill_date,h.bill_date)) BETWEEN '".$tgl1."' AND '".$tgl2."' AND COALESCE(b.reff_id, c.doctor_id) < 0 ".$addSQL."
				GROUP BY COALESCE(b.reff_id, c.doctor_id), e.name_real
				ORDER BY e.name_real";		
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
		
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');
		
		while(!$rs->EOF)
		{
			$subtotal = $rs->fields['paid'] + $rs->fields['addless_ap'] - $rs->fields['pajak'] + $rs->fields['addless'] - $rs->fields['potongan_cc'] - $rs->fields['bayar_hutang'] + $rs->fields['addless'] - $rs->fields['keskar'];
			
			$belum_bayar = $rs->fields['sudah_diakui'] - $rs->fields['paid']; 
			
			$tpl->assignDynamic('row',array(
				'VNo' 				=> $no++,
				'VDokter' 			=> $rs->fields['name_real'],
				'VBRUTOALL'			=> ($excel == 'yes') ? $rs->fields['bruto_tot'] 	: $this->format_money($base,$rs->fields['bruto_tot']),
				'VTotal Jasa' 		=> ($excel == 'yes') ? $rs->fields['jasa'] 			: $this->format_money($base,$rs->fields['jasa']),
				'VBRUTO'			=> ($excel == 'yes') ? $rs->fields['bruto'] 		: $this->format_money($base,$rs->fields['bruto']),
				'Vdibuatakun' 		=> ($excel == 'yes') ? $rs->fields['sudah_diakui'] 	: $this->format_money($base,$rs->fields['sudah_diakui']),
				'Vdibayar' 			=> ($excel == 'yes') ? $rs->fields['paid'] 			: $this->format_money($base,$rs->fields['paid']),
				'VAddlessAP'		=> ($excel == 'yes') ? $rs->fields['addless_ap'] 	: $this->format_money($base,$rs->fields['addless_ap']),
				'VTax' 				=> ($excel == 'yes') ? $rs->fields['pajak'] 		: $this->format_money($base,$rs->fields['pajak']),
				'Vaddless'			=> ($excel == 'yes') ? $rs->fields['addless'] 		: $this->format_money($base,$rs->fields['addless']),
				'VPotongan_cc'		=> ($excel == 'yes') ? $rs->fields['potongan_cc'] 	: $this->format_money($base,$rs->fields['potongan_cc']),
				'Vutang'			=> ($excel == 'yes') ? $rs->fields['bayar_hutang'] 	: $this->format_money($base,$rs->fields['bayar_hutang']),
				'VKeskar'                     => ($excel == 'yes') ? $rs->fields['keskar']  : $this->format_money($base,$rs->fields['keskar']),
				'VSubtotal'			=> ($excel == 'yes') ? $subtotal 					: $this->format_money($base,$subtotal),
				'VAPNotPaid'		=> ($excel == 'yes') ? $belum_bayar 				: $this->format_money($base,$belum_bayar),
			));
			$tpl->parseConcatDynamic('row');
			
			$tot_jasa 			+= $rs->fields['jasa'];
			$tot_brutoall 		+= $rs->fields['bruto_tot'];
			$tot_bruto 			+= $rs->fields['bruto'];
			$tot_dibuatakun 	+= $rs->fields['sudah_diakui'];
			$tot_dibayar 		+= $rs->fields['paid'];
			$tot_addlessap 		+= $rs->fields['addless_ap'];
			$tot_tax 			+= $rs->fields['pajak'];	
			$tot_addless		+= $rs->fields['addless'];	
			$tot_potongancc		+= $rs->fields['potongan_cc'];	
			$tot_utang 			+= $rs->fields['bayar_hutang'];	
			$tot_keskar		+= $rs->fields['keskar'];
			$tot_subtot			+= $subtotal;	
			$tot_notpaid		+= $belum_bayar;	
						
			$rs->movenext();
		}
	}
	else
	{
		$tpl->assign('row','');
	}
	
	$tpl->assign(array(				
		'VMYDATE1' 		=> $dp->isodate2stringina($tgl1),
		'VMYDATE2' 		=> $dp->isodate2stringina($tgl2),
		'VTOT Total Jasa' 	=> ($excel == 'yes') ? $tot_jasa 					: $this->format_money($base,$tot_jasa),
		'TBRUTOALL'			=> ($excel == 'yes') ? $tot_brutoall 				: $this->format_money($base,$tot_brutoall),
		'TBRUTO'			=> ($excel == 'yes') ? $tot_bruto 					: $this->format_money($base,$tot_bruto),
		'VTOTdibuatakun' 	=> ($excel == 'yes') ? $tot_dibuatakun				: $this->format_money($base,$tot_dibuatakun),
		'VTOTdibayar' 		=> ($excel == 'yes') ? $tot_dibayar					: $this->format_money($base,$tot_dibayar),
		'VAddlessAP' 		=> ($excel == 'yes') ? $tot_addlessap 				: $this->format_money($base,$tot_addlessap),
		'VTOTTax' 			=> ($excel == 'yes') ? $tot_tax				 		: $this->format_money($base,$tot_tax),
		'VTOTaddless' 		=> ($excel == 'yes') ? $tot_addless			 		: $this->format_money($base,$tot_addless),
		'VTOTPotongan_cc' 	=> ($excel == 'yes') ? $tot_potongancc			 	: $this->format_money($base,$tot_potongancc),
		'VTOTutang' 		=> ($excel == 'yes') ? $tot_utang				 	: $this->format_money($base,$tot_utang),
                'VTOTkeskar'             => ($excel == 'yes') ? $tot_keskar                                       : $this->format_money($base,$tot_keskar),
		'VTOTSubtotal' 		=> ($excel == 'yes') ? $tot_subtot 					: $this->format_money($base,$tot_subtot),
		'VTOTAPNotPaid' 	=> ($excel == 'yes') ? $tot_notpaid 				: $this->format_money($base,$tot_notpaid),
	));
	
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_laporan_jasa_dokter($base)/*{{{*/
  {
  	//if($this->S['userdata']->pid == 1) $base->db->debug = true;		
	$dp = new dateparse;
	
	$act = $this->get_var('act');
	$doctor_id = $this->get_var('doctor_id');
	$xls =$this->get_var('xls');
	$is_rekap =$this->get_var('is_rekap','f');
	$status =$this->get_var('status');
	$ifirm_id =$this->get_var('ifirm_id');
	$status_verif = $this->get_var('status_verif', '', 'txt');
	$tipe_filter = $this->get_var('tipe_filter', 'x', 'txt');
	
	if ($xls == 'yes') 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laporan_jasa_dokter.'.xls);
		if($is_rekap=='t')
			$tpl = $base->_get_tpl("laporan_jasa_dokter_rekap_xls.html");
		else
    		$tpl = $base->_get_tpl("laporan_jasa_dokter_xls.html");
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		if($is_rekap=='t')
			$tpl = $base->_get_tpl("laporan_jasa_dokter_rekap.html");
		else
    		$tpl = $base->_get_tpl("laporan_jasa_dokter.html");
	}

        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
                'header_excel' => ($xls == 'yes') ? $header_excel : '',
        ));
	
	$tpl->defineDynamicBlock('row');
			
	$mydate1 =$this->get_var('mydate1','01-'.date('m-Y'));
	$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
	
	$mytgl1 = explode("-",$mydate1);
	$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
	
	$mytgl2 = explode("-",$mydate2);
	$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];

	$sql_cb = "SELECT nama,pid as doctor_id 
				FROM list_dokter
				ORDER BY nama";
	$rs_cb = $base->dbquery($sql_cb);			
	$cmbdokter = $rs_cb->getmenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
	
	$sql_cb = "SELECT 'ALL', '' as status
				UNION ALL
				SELECT 'Invoiced', 'I' as status
				UNION ALL
				SELECT 'Not Invoiced', 'NI' as status
				UNION ALL
				SELECT 'Paid', 'P' as status
				UNION ALL
				SELECT 'Not Paid', 'NP' as status";
	$rs_cb = $base->dbquery($sql_cb);		
	$cmbstatus = $rs_cb->getmenu2('status',$status,false,false,0,'id="status" class="textbox"');

	$sql_firm = "
		(SELECT 'Pasien Pribadi',0)
                        UNION ALL
                        (SELECT
                                   CASE WHEN a.parent_firm IS NOT NULL
                                   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
                                                ELSE a.ifirm_name
                                                END AS ifirm_name
                                                ,a.ifirm_id
                        FROM   insurance_firm a, firm_type b
                        WHERE  a.is_valid = 't'
                                   AND b.is_cc = 'f'
                                   AND a.ftid = b.ftid
                                   ORDER BY ifirm_name
                        )";
  	$rs_firm = $base->dbQuery($sql_firm);
  	$cbo_firm = $rs_firm->getMenu2('ifirm_id', $ifirm_id, true,false, 0, 'class=textbox id="ifirm_id"');
	
	$tpl->assign(array(
		'TITLE'			=> $base->getLang('LAPORAN JASA MEDIS DOKTER'),
		'sampai'		=> $base->getLang('<b>s/d</b>'), // add andri faj
		'periode'		=> $mydate1.' s/d '.$mydate2,
		'MYDATE1'		=> $mydate1,
		'MYDATE2'		=> $mydate2,
		'CMBDOKTER'		=> $cmbdokter,
		'CMBSTATUS'		=> $cmbstatus,
		'CHKREKAP1'		=> ($is_rekap=='t') ? 'checked' : '',
		'CHKREKAP2'		=> ($is_rekap=='t') ? '' : 'checked',
		'CMBPENJAMIN'		=> $cbo_firm,
		'SELVERIF1' 	=> ($status_verif == 1) ? 'selected' : '',
		'SELVERIF2' 	=> ($status_verif == 2) ? 'selected' : '',
		'SELBILL1' 	=> ($tipe_filter == 'x') ? 'selected' : '',
		'SELBILL2' 	=> ($tipe_filter == 'z') ? 'selected' : '',
		'DISP_VERIF'	=> ($status == 'NI') ? '' : 'none',
		'header_excel' => ($xls == 'yes') ? $this->temp_kop_excel($base) : ''
	));
	
	if($act!='cari') $sql_where = " AND 1=2 ";
	
	if($doctor_id != '') $sql_where .= " AND b.doctor_id = ".$doctor_id." ";
	if($ifirm_id == 0 && $ifirm_id != ''){
		$sql_where .= " AND d.ifirm_id is null";
	}else if ($ifirm_id != 0 && $ifirm_id != ''){
		$sql_where .= " AND d.ifirm_id = $ifirm_id";
	}

	if($status == 'NI' && $status_verif == 1){
		$sql_where .= " AND a.is_verif is not true";
	}else if($status == 'NI' && $status_verif == 2){
		$sql_where .= " AND a.is_verif is true";
	}

	if($tipe_filter == 'x'){
		$ptgl = 'b.input_date';	
	}else{
		$ptgl = 'a.bill_date';
	}
	
	$sql1 = "SELECT a.bpid,a.bill_date, 
					SUM(b.potongan+b.amount) as tagihan,
					SUM(COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0)) as cost_dr,
					-- SUM(CASE WHEN b.is_gross_net ='t' THEN b.cost_dr ELSE (b.potongan+b.amount) END) as gross,
          SUM(CASE WHEN b.is_gross_net = 't' THEN
                      COALESCE(b.cost_dr, 0) - COALESCE(b.selisih_dr, 0) + COALESCE(b.selisih_dr_plus, 0)
                  ELSE
                      (COALESCE(b.cost_dr, 0) - COALESCE(b.selisih_dr, 0) + COALESCE(b.selisih_dr_plus, 0)) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_rs, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)
                  END) AS gross,
					c.pid as doctor_id, c.name_real as dokter,
					d.pid, d.no_reg,
					e.name_real as pasien,d.ifirm_id, a.is_verif
			FROM bill_patient a,
				 bill_patient_row b,
				 person c,
				 regpatient d,
				 person e
			WHERE a.bpid = b.bpid AND
				  b.doctor_id = c.pid AND
				  b.regpid = d.regpid AND
				  d.pid = e.pid AND
				  (b.cost_dr) <> 0 AND
				  b.doctor_id < 0 AND
				  date(".$ptgl.") BETWEEN '".$mydate1."' AND '".$mydate2."' 
				  ".$sql_where."
			GROUP BY a.bpid,a.bill_date, 
					c.pid, c.name_real,
					d.pid, d.no_reg,
					e.name_real,d.ifirm_id, a.is_verif
			ORDER BY c.name_real, d.no_reg, a.bill_date, a.bpid";
	
	if($status=='I')
		$sql_where2 = " AND b.amount <> 0 ";
	if($status=='NI'){
		$sql_where2 = " AND b.amount IS NULL ";		
	}
	if($status=='P')
		$sql_where2 = " AND b.amount_paid = b.amount ";
	if($status=='NP')
		$sql_where2 = " AND (b.amount_paid IS NULL OR b.amount_paid <> b.amount)";
		
	$sql = "SELECT a.*, b.amount as invoice, b.amount_paid
			 FROM (".$sql1.") a
			 	 LEFT JOIN ap_medical_service b ON a.bpid = b.bpid AND a.doctor_id = b.pid
			 WHERE 1=1 
			 		".$sql_where2."
			 ORDER BY a.dokter, a.no_reg, a.bill_date, a.bpid";	
	
	if($is_rekap=='t')
		$sql = "SELECT aa.dokter, 
						SUM(aa.tagihan) as tagihan, 
						SUM(aa.cost_dr) as cost_dr, 
						SUM(aa.gross) as gross, 
						SUM(aa.invoice) as invoice, 
						SUM(aa.amount_paid) as amount_paid
				FROM (".$sql.") aa
				GROUP BY aa.dokter
				ORDER BY aa.dokter";
	
	$rs = $base->dbquery($sql);
	
	if($rs->EOF)
		$tpl->assign('row','');

	while(!$rs->EOF)
	{
		$retur = ($rs->fields['title']=='Retur' || $rs->fields['title']=='cn')? ' ['.strtoupper($rs->fields['title']).']' : '';
		
		$notpaid = $rs->fields['cost_dr'] - $rs->fields['amount_paid'];
		if($rs->fields['ifirm_id'] != ''){
                	$penjamin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']." ");
		}else{
			$penjamin = 'Pasien Pribadi';
		}	

		if($rs->fields['is_verif']=='t'){
			$img_verif = "<img src='images/verif.png' alt='".$base->getLang('Sudah Diverifikasi')."' title='".$base->getLang('Sudah Diverifikasi')."'/>";

		}
		
		$tpl->assignDynamic('row',array(
			'Dokter' 	=> $rs->fields['dokter'],
			'No Reg' 	=> $rs->fields['no_reg'],
			'No RM' 	=> $this->get_medical_record_id($rs->fields['pid']),
			'Pasien'	=> $rs->fields['pasien'],
			'Tgl Bill' 	=> $dp->dbtstamp2stringlong($rs->fields['bill_date']),
			'Dokter' 	=> $rs->fields['dokter'],
			'nobill' 	=> $this->get_bill_number($base,$rs->fields['bpid']),
			'Biaya' 	=> ($xls == 'yes') ? $rs->fields['tagihan'] : $this->format_money($base,$rs->fields['tagihan']),
			'gross'		=> ($xls == 'yes') ? $rs->fields['gross'] : $this->format_money($base,$rs->fields['gross']),
			'Jasa DR' 	=> ($xls == 'yes') ? $rs->fields['cost_dr'] : $this->format_money($base,$rs->fields['cost_dr']),
			'invoice'	=> ($xls == 'yes') ? $rs->fields['invoice'] : $this->format_money($base,$rs->fields['invoice']),
			'notinvoice'=> ($xls == 'yes') ? $rs->fields['cost_dr'] - $rs->fields['invoice'] : $this->format_money($base,$rs->fields['cost_dr'] - $rs->fields['invoice']),
			'paid'		=> ($xls == 'yes') ? $rs->fields['amount_paid'] : $this->format_money($base,$rs->fields['amount_paid']),
			'notpaid'	=> ($xls == 'yes') ? $notpaid : $this->format_money($base,$notpaid),
			'vpenjamin'	=> $penjamin,
			'IMG_VERIF'	  => $img_verif,
		));
		
		$TsubBiaya			+= $rs->fields['tagihan'];
		$Tsubgross			+= $rs->fields['gross'];
		$Tsubjasa			+= $rs->fields['cost_dr'];
		$Tsubinvoice		+= $rs->fields['invoice'];
		$Tsubnotinvoice		+= $rs->fields['cost_dr'] - $rs->fields['invoice'];		
		$Tsubpaid			+= $rs->fields['amount_paid'];
		$Tsubnotpaid		+= $notpaid;		
		
		$TBiaya			+= $rs->fields['tagihan'];
		$Tgross			+= $rs->fields['gross'];
		$Tjasa			+= $rs->fields['cost_dr'];
		$Tinvoice		+= $rs->fields['invoice'];
		$Tnotinvoice	+= $rs->fields['cost_dr'] - $rs->fields['invoice'];
		$Tpaid			+= $rs->fields['amount_paid'];
		$Tnotpaid		+= $notpaid;
			
		$lastdoctor = $rs->fields['dokter'];
		
		$rs->movenext();
		
		// total perdokter
		if($lastdoctor != $rs->fields['dokter'] && $is_rekap!='t')
		{
			$tpl->assignDynamic('row',array(
				'TOTPERDOKTER' 	=> '<tr class="yellow">
									  <td colspan="7" align="right"><strong><em>subtotal '.$lastdoctor.'</em></strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $TsubBiaya : $this->format_money($base,$TsubBiaya)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubgross : $this->format_money($base,$Tsubgross)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubjasa : $this->format_money($base,$Tsubjasa)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubinvoice : $this->format_money($base,$Tsubinvoice)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubnotinvoice : $this->format_money($base,$Tsubnotinvoice)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubpaid : $this->format_money($base,$Tsubpaid)).'</strong></td>
									  <td align="right"><strong>'.(($xls == 'yes') ? $Tsubnotpaid : $this->format_money($base,$Tsubnotpaid)).'</strong></td>
									</tr>',
			));
			
			$TsubBiaya			= 0;
			$Tsubgross			= 0;
			$Tsubjasa			= 0;
			$Tsubinvoice		= 0;
			$Tsubnotinvoice		= 0;
			$Tsubpaid			= 0;
			$Tsubnotpaid		= 0;
		}
		else
		{
			$tpl->assignDynamic('row',array(
				'TOTPERDOKTER' 	=> '',
			));
		}
		
		$tpl->parseConcatDynamic('row');
		
	}
	
	$tpl->assign(array(
		'TBiaya'		=> ($xls == 'yes') ? $TBiaya : $this->format_money($base,$TBiaya),
		'Tgross'		=> ($xls == 'yes') ? $Tgross : $this->format_money($base,$Tgross),
		'Tjasa'			=> ($xls == 'yes') ? $Tjasa : $this->format_money($base,$Tjasa),
		'Tinvoice'		=> ($xls == 'yes') ? $Tinvoice : $this->format_money($base,$Tinvoice),
		'Tnotinvoice'	=> ($xls == 'yes') ? $Tnotinvoice : $this->format_money($base,$Tnotinvoice),
		'Tpaid'			=> ($xls == 'yes') ? $Tpaid : $this->format_money($base,$Tpaid),
		'Tnotpaid'		=> ($xls == 'yes') ? $Tnotpaid : $this->format_money($base,$Tnotpaid),
	));
	
    $this->tpl =& $tpl;
  }/*}}}*/


  function sub_rinci($base)/*{{{*/
  	{
  		#if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

		$tpl = $base->_get_tpl("laporan_honor_dokter_rinci.html");
		$dp = new dateparse;
		$prn = $this->get_var('prn');
		$excel = $this->get_var('to_excel');
		if ($excel) {
			$tpl = $base->_get_tpl("laporan_honor_dokter_rinci_prn.html");
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_honor_dokter_rinci.'.xls);

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
		} elseif ($prn)
			$tpl = $base->_get_tpl("laporan_honor_dokter_rinci_prn.html");

		$tpl->defineDynamicBlock(array('row', 'row2'));
	    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
	    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
	    $doc_id = $this->get_var('doc_id');

	    $mytgl = explode('-',$tgl1);
	    $bulan = $mytgl[1];
	    $ynow  = $mytgl[2];

		$sql_doc = "SELECT nama, pid FROM list_dokter ORDER BY LOWER(nama)";
		$cb = $base->dbQuery($sql_doc);
		$cbDokter = $cb->getMenu2('doc_id', $doc_id, true, false, 0, 'id="doc_id"');

	    switch ($bulan) {
			case '01' : $vbln = $base->getLang('Januari'); break;
			case '02' : $vbln = $base->getLang('Februari') ;break;
			case '03' : $vbln = $base->getLang('Maret') ; break;
			case '04' : $vbln = $base->getLang('April') ; break;
			case '05' : $vbln = $base->getLang('Mei') ; break;
			case '06' : $vbln = $base->getLang('Juni') ; break;
			case '07' : $vbln = $base->getLang('Juli') ; break;
			case '08' : $vbln = $base->getLang('Agustus') ; break;
			case '09' : $vbln = $base->getLang('September') ; break;
			case '10' : $vbln = $base->getLang('Oktober') ; break;
			case '11' : $vbln = $base->getLang('November') ; break;
			case '12' : $vbln = $base->getLang('Desember') ; break;
			default: $vbln = 'Not Defined'; break;
		}

		$id_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");

		if ($this->get_var('Submit') || $prn || $excel) {
			// START: HONOR DOKTER - BELUM DIBAYAR, KHUSUS UMMI YG MUNCUL HANYA DATA PASIEN YG BELUM DI CREATE A/P NYA SAJA
			$sql = "SELECT h.bill_date AS tgl_bill, c.no_reg, d.name_real, a.description, a.cost_dr, (a.cost_dr+a.sales_rs-a.cost_other_orig-a.cost_jp_orig) AS jkp, '-' AS paycode,
						(CASE WHEN c.ifirm_id IS NULL THEN 1 ELSE (CASE WHEN c.ifirm_id=$id_bpjs THEN 2 ELSE 3 END) END) AS type_pen
					, y.is_inpatient
					FROM bill_patient_row a
					LEFT JOIN regpatient y ON a.regpid=y.regpid
					LEFT JOIN ap_medical_service z ON (z.bpid=a.bpid AND z.pid=$doc_id), regpatient c, person d, bill_patient h 
					WHERE a.bpid IS NOT NULL AND a.cost_dr <> 0 AND a.regpid=c.regpid AND c.pid=d.pid 
						AND a.bpid NOT IN (SELECT DISTINCT f.bpid FROM ap_medical_service f WHERE f.bpid IS NOT NULL AND f.pid=$doc_id)
						AND DATE(h.bill_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.bpid=h.bpid AND COALESCE(a.doctor_id,c.doctor_id)='$doc_id'
					ORDER BY (CASE WHEN c.ifirm_id IS NULL THEN 1 ELSE (CASE WHEN c.ifirm_id=$id_bpjs THEN 2 ELSE 3 END) END),y.is_inpatient, h.bill_date, d.name_real, a.description";
			$rs = $base->dbQuery($sql);

			if($rs->EOF)
				$tpl->assign('row', '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');

			$no = 1;
			$noo = 0;
			$type_pen = $instansi = $title = $totins = "";
			$text='t';
			while (!$rs->EOF) {
				if ($type_pen!=$rs->fields['type_pen']) {
					$type_pen = $rs->fields['type_pen'];

					if ($type_pen==3)
						$title = $base->getLang('ASURANSI');
					elseif ($type_pen==2)
						$title = $base->getLang('BPJS');
					else
						$title = $base->getLang('UMUM');

					$instansi = '<tr><td colspan="8" class="label td_border">Pasien '.$title.'</td></tr>';

					if ($noo>0){
						$tot_inst_dr = $excel ? $total_inst_dr : $this->format_money($base, $total_inst_dr, false, 2);
						$tor_inst_jpk = $excel ? $total_inst_jpk : $this->format_money($base, $total_inst_jpk, false, 2);

		              	$totins = ' <tr>
			                          	<td colspan="6" align="right" class="sum td_border">TOTAL PASIEN '.$titype.'</td>
			                          	<td align="right" class="sum td_border">'.$tot_inst_dr.'</td>
			                          	<td align="right" class="sum td_border">'.$tor_inst_jpk.'</td>
		                        	</tr>';
		            } else
		              {$totins = '';$text='';}

		            $noo++;
					$titype = $title;
					$total_inst_dr = 0;
					$total_inst_jpk = 0;
				} else {
					$instansi = '';
					$totins = '';
				}
				if($rs->fields['is_inpatient']=='t'){$rajal = '<tr><td colspan="8" class="label td_border"> &nbsp;&nbsp;&nbsp;Rawat Inap</td></tr>';}
				else {$rajal = '<tr><td colspan="8" class="label td_border">&nbsp;&nbsp;&nbsp;Rawat Jalan </td></tr>';}
					
				if ($text==$rs->fields['is_inpatient']){$rajal='';}
			
				$text=$rs->fields['is_inpatient'];
				$cost_dr = ($rs->fields['type_pen']==2) ? 0 : $rs->fields['cost_dr'];
				$jkp = ($rs->fields['type_pen']==2) ? 0 : $rs->fields['jkp'];
				$tpl->assignDynamic('row', array(
					'vno' 				=> $no++,
					'vtgl' 				=> $dp->dbtstamp2stringina($rs->fields['tgl_bill']),
					'vnoreg' 			=> $rs->fields['no_reg'],
					'vnama' 			=> $rs->fields['name_real'],
					'vtindakan' 		=> $rs->fields['description'],
					'vdr'				=> $excel ? $cost_dr : $this->format_money($base, $cost_dr, false, 2),
					'vjkp' 				=> $excel ? $jkp : $this->format_money($base, $jkp, false, 2),
					'vnobayar' 			=> $rs->fields['paycode'],
					'INSTANSI' 			=> $instansi,
					'TOTINS' 			=> $totins,
					'RAJAL'				=> $rajal,
				));

				$total_inst_dr += $cost_dr;
				$total_inst_jpk += $jkp;
				$total_inst_dr_ori += $cost_dr;
				$total_inst_jpk_ori += $jkp;

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			// END: HONOR DOKTER - BELUM DIBAYAR

			// START: HONOR DOKTER - PELUNASAN
			$sql = "SELECT g.bill_date AS tgl_bill, c.no_reg, d.name_real, b.description, b.cost_dr, (b.cost_dr+b.sales_rs-b.cost_other_orig-b.cost_jp_orig) AS jkp, f.paycode,
						(CASE WHEN c.ifirm_id IS NULL THEN 1 ELSE (CASE WHEN c.ifirm_id=$id_bpjs THEN 2 ELSE 3 END) END) AS type_pen
					,c.is_inpatient
					FROM ap_medical_service a
					INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid

					INNER JOIN bill_patient g ON g.bpid=b.bpid
					INNER JOIN regpatient c ON c.regpid=b.regpid
					INNER JOIN person d ON d.pid=c.pid
					INNER JOIN cashbank_inoutdetail e ON e.ref_id=a.amsid AND e.cbid_type IS NULL
					INNER JOIN cashbank_inout f ON f.cbiid=e.cbiid
					WHERE b.doctor_id={$doc_id} AND f.cbistatus=4 AND b.cost_dr<>0 AND DATE(g.bill_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
					ORDER BY (CASE WHEN c.ifirm_id IS NULL THEN 1 ELSE (CASE WHEN c.ifirm_id=$id_bpjs THEN 2 ELSE 3 END) END),c.is_inpatient, g.bill_date, d.name_real, b.description";
			$rs = $base->dbQuery($sql);

			if($rs->EOF)
				$tpl->assign('row2', '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');

			$no = 1;
			$noo = 0;
			$type_pen = $instansi = $title = $totins = "";
			$text='t';
			while (!$rs->EOF) {
				if ($type_pen!=$rs->fields['type_pen']) {
					$type_pen = $rs->fields['type_pen'];

					if ($type_pen==3)
						$title = $base->getLang('ASURANSI');
					elseif ($type_pen==2)
						$title = $base->getLang('BPJS');
					else
						$title = $base->getLang('UMUM');

					$instansi = '<tr><td colspan="8" class="label td_border">Pasien '.$title.'</td></tr>';

					if ($noo>0){
						$tot_inst_dr = $excel ? $total_inst_dr2 : $this->format_money($base, $total_inst_dr2, false, 2);
						$tor_inst_jpk = $excel ? $total_inst_jpk2 : $this->format_money($base, $total_inst_jpk2, false, 2);

		              	$totins = ' <tr>
			                          	<td colspan="6" align="right" class="sum td_border">TOTAL PASIEN '.$titype2.'</td>
			                          	<td align="right" class="sum td_border">'.$tot_inst_dr.'</td>
			                          	<td align="right" class="sum td_border">'.$tor_inst_jpk.'</td>
		                        	</tr>';
		            } else
		              {$totins = '';$text='';}

		            $noo++;
					$titype2 = $title;
					$total_inst_dr2 = 0;
					$total_inst_jpk2 = 0;
				} else {
					$instansi = '';
					$totins = '';
				}
				if($rs->fields['is_inpatient']=='t'){$rajal = '<tr><td colspan="8" class="label td_border"> &nbsp;&nbsp;&nbsp;Rawat Inap</td></tr>';}
				else {$rajal = '<tr><td colspan="8" class="label td_border">&nbsp;&nbsp;&nbsp;Rawat Jalan </td></tr>';}
					
				if ($text==$rs->fields['is_inpatient']){$rajal='';}
				$text=$rs->fields['is_inpatient'];

				$cost_dr2 = ($rs->fields['type_pen']==2) ? 0 : $rs->fields['cost_dr'];
				$jkp2 = ($rs->fields['type_pen']==2) ? 0 : $rs->fields['jkp'];
				$tpl->assignDynamic('row2', array(
					'vno2'			=> $no++,
					'vtgl2'			=> $dp->dbtstamp2stringina($rs->fields['tgl_bill']),
					'vnoreg2'		=> $rs->fields['no_reg'],
					'vnama2'		=> $rs->fields['name_real'],
					'vtindakan2'	=> $rs->fields['description'],
					'vdr2'			=> $excel ? $cost_dr2 : $this->format_money($base, $cost_dr2, false, 2),
					'vjkp2'			=> $excel ? $jkp2 : $this->format_money($base, $jkp2, false, 2),
					'vnobayar2'		=> $rs->fields['paycode'],
					'INSTANSI2'		=> $instansi,
					'TOTINS2'		=> $totins,
					'RAJAL2'		=> $rajal,
				));

				$total_inst_dr2 += $cost_dr2;
				$total_inst_jpk2 += $jkp2;
				$total_inst_dr_ori2 += $cost_dr2;
				$total_inst_jpk_ori2 += $jkp2;

				$tpl->parseConcatDynamic('row2');
				$rs->moveNext();
			}
			// END: HONOR DOKTER - PELUNASAN
		} else
			$tpl->assign(array(
				'row' 						=> '<tr><td colspan="8">&nbsp;</td></tr>',
				'row2' 						=> '<tr><td colspan="8">&nbsp;</td></tr>',
			));

		$tpl->assign(array(
			'CBDOKTER'						=> $cbDokter,
	        'VTGL1'     					=> $tgl1,
	        'VTGL2'     					=> $tgl2,
	        'VTGLNOW'     					=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1)))." s/d ".$dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
	        'VBLN'      					=> $vbln,
	        'VYEAR'     					=> $ynow,
			'JUDUL'							=> $base->getlang('LAPORAN HONOR DOKTER RINCI'),
			'BULAN'							=> $base->getLang('Bulan'),
			'TAHUN' 						=> $base->getLang('Tahun'),
			'DOKTER'						=> $base->getLang('Dokter'),		
			'Pilih dokter dulu'				=> $base->getLang('Pilih dokter dulu'),
			'VDOKTER' 						=> $this->_get_doctor_name($base,$doc_id),
			'CARI'							=> $base->getLang('Cari'),
			'HONOR DOKTER - BELUM DIBAYAR'	=> $base->getLang('HONOR DOKTER - BELUM DIBAYAR'),
			'HONOR DOKTER - PELUNASAN'		=> $base->getLang('HONOR DOKTER - PELUNASAN'),
			'Tgl' 							=> $base->getLang('Tanggal'),
			'No Registrasi'					=> $base->getLang('No Registrasi'),
			'Nama Pasien'					=> $base->getLang('Nama Pasien'),
			'Pelayanan/Tindakan'			=> $base->getLang('Pelayanan/Tindakan'),
			'Jasa Dokter'					=> $base->getLang('Tarif DR'),
			'Jasa Kena Pajak'				=> $base->getLang('Tarif DR + RS'),
			'No. Bayar' 					=> $base->getLang('No. Bayar'),
			'TITYPE'						=> $titype,
			'TOTINSTDR'						=> $excel ? $total_inst_dr : $this->format_money($base, $total_inst_dr, false, 2),
			'TOTINSTJKP'					=> $excel ? $total_inst_jpk : $this->format_money($base, $total_inst_jpk, false, 2),
			'TOTINSTDRNON'					=> $excel ? $total_inst_dr_ori : $this->format_money($base, $total_inst_dr_ori, false, 2),
			'TOTINSTJKPNON'					=> $excel ? $total_inst_jpk_ori : $this->format_money($base, $total_inst_jpk_ori, false, 2),
			'TITYPE2'						=> $titype2,
			'TOTINSTDR2'					=> $excel ? $total_inst_dr2 : $this->format_money($base, $total_inst_dr2, false, 2),
			'TOTINSTJKP2'					=> $excel ? $total_inst_jpk2 : $this->format_money($base, $total_inst_jpk2, false, 2),
			'TOTINSTDRNON2'					=> $excel ? $total_inst_dr_ori2 : $this->format_money($base, $total_inst_dr_ori2, false, 2),
			'TOTINSTJKPNON2'				=> $excel ? $total_inst_jpk_ori2 : $this->format_money($base, $total_inst_jpk_ori2, false, 2),
			'VBULAN'						=> $vbln.' '.$ynow,
			'SID'							=> MYSID,
		));
		
		$this->tpl = $tpl;
  	}/*}}}*/

  function sub_laporan_ap_dokter_new ($base) /*{{{*/
    {
    	
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $dp = New DateParse;
        $mydate1 = $this->get_var('mydate1', date('d-m-Y'));
        $mydate2 = $this->get_var('mydate2', date('d-m-Y'));
        $ryear = $this->get_var('ryear', date('Y'));
        $act = $this->get_var('act');
        $doctor_id = $this->get_var('doctor_id');
        $xls = $this->get_var('xls');
        $print = $this->get_var('print');
        $type_report = $this->get_var('type_report', 1);

        if ($xls == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_ap_dokter_new.'.xls);
        $tpl = $base->_get_tpl("laporan_ap_dokter_new_prn.html");

      $filename     = $base->kcfg['basedir']."/images/style.css";
      $fd       = fopen ($filename, "r");
      $css      = fread ($fd, filesize ($filename));
      fclose ($fd);

      $tpl->assign('STYLE.CSS', $css);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
        }
        elseif ($print == 'yes')
      $tpl = $base->_get_tpl('laporan_ap_dokter_new_prn.html');
        else
      $tpl = $base->_get_tpl('laporan_ap_dokter_new.html');

        $sql_cb = "SELECT nama, pid AS doctor_id FROM list_dokter ORDER BY UPPER(nama)";
    $rs_cb = $base->dbQuery($sql_cb);
    $cmbdokter = $rs_cb->getMenu2('doctor_id', $doctor_id, false, false, 0, 'class="textbox"');

    $sqljr = "SELECT 'Detail' AS name, 1 AS id UNION
        SELECT 'Rekap' AS name, 2 AS id
        ORDER BY id";
    $rsjr = $base->dbQuery($sqljr);
    $cmbjr = $rsjr->getMenu2('type_report', $type_report, false, false, 0, 'class="textbox" id="type_report"');

    $ynow = date('Y');
      $sql = "SELECT DISTINCT TO_CHAR(gpend, 'YYYY') AS thn FROM gl_period ORDER BY TO_CHAR(gpend, 'YYYY')";
      $rs = $base->dbQuery($sql);

      $cbyear = "<select name='ryear'>";
      while (!$rs->EOF)
      {
          $sel = '';
          $i = $rs->fields['thn'];

          if ($i == $ryear) $sel = 'selected';
          else $sel = '';

          $cbyear .= "<option value='$i' $sel>$i</option>";

          $rs->MoveNext();
      }

      $cbyear .= "</select>";

			if($doctor_id != '')
      {
	      $npwp = $base->dbGetOne("SELECT npwp FROM emp WHERE pid = ".$doctor_id);
	      $rs_dok_info = $base->dbQuery("SELECT name_real, addr_str FROM person WHERE pid = ".$doctor_id);
	      $nama_dok = $rs_dok_info->fields['name_real'];
	      $addr_dok = $rs_dok_info->fields['addr_str'];
	    }


        $tpl->assign(array(
          'MYDATE1'     => $mydate1,
          'MYDATE2'     => $mydate2,
          'CMBDOKTER'   => $cmbdokter,
          'CMBJR'     => $cmbjr,
          'VTAHUN'    => $cbyear,
          //'VNAMA_DOKTER'  => $doctor_id != '' ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_id) : '',
					'VNAMA_DOKTER'  => $nama_dok,
          'VTAHUNS'   => $ryear,
          'VNAME'     => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'nama_direktur'"),
          'TITLE'     => $type_report == 2 ? 'DEPARTEMEN KEUANGAN REPUBLIK INDONESIA<br />DIREKTORAT JENDRAL PAJAK<br />TAHUN '.$ryear : 'Laporan Pajak Penghasilan Dokter',
          //'VNPWP'     => $doctor_id == '' ? '' : $base->dbGetOne("SELECT npwp FROM emp WHERE pid = ".$doctor_id),
          //'VADDR'     => $doctor_id == '' ? '' : $base->dbGetOne("SELECT addr_str FROM person WHERE pid = ".$doctor_id),
					'VNPWP'     => $npwp,
          'VADDR'     => $addr_dok,
          'JENISLAP'    => $base->getLang('Jenis Laporan'),
					'KETPPH'		=> ($ryear < 2024) ? 'SETAHUN' : 'SEBULAN',
					'header_excel' => ($xls == 'yes') ? $this->temp_kop_excel($base) : '',
					'header_print' => ($print == 'yes') ? $this->temp_kop_surat($base) : '',
        ));

        $bulan = array('', 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGUS', 'SEP', 'OKT', 'NOV', 'DES');

        if ($doctor_id)
          $addsql = "AND x.ref_id = ".$doctor_id;

        if ($act != '')
        {
          for ($i = 0; $i <= 11; $i++)
          {
            $a = $i + 1;
            $bln_ap = $i + 1;

        $rl[$i + 1] = $base->dbQuery("SELECT aa.guarantee_income,aa.gross_addless, SUM(aa.jasa_dokter) AS jasa_dokter,
                        SUM(aa.jasa_dokter_kena_pajak) AS jasa_dokter_kena_pajak, aa.paydate,aa.cbidate,
                        SUM(aa.d_before) AS d_before, SUM(aa.c_before) AS c_before,
                        SUM(aa.total_jasa_dokter) AS total_jasa_dokter,
                        SUM(aa.total_jasa_dokter_setahun) AS total_jasa_dokter_setahun,
                        SUM(aa.dpp) AS dpp, aa.cbiid, aa.tahun_pajak, aa.ref_id, aa.pph
                      FROM (SELECT x.guarantee_income, x.paydate,x.gross_addless,x.cbidate,
                          SUM(CASE WHEN c.coaid IS NULL THEN c.debet - c.credit ELSE 0 END) AS jasa_dokter,
                          SUM(CASE WHEN c.coaid IS NULL THEN b.amount_gross ELSE 0 END) AS jasa_dokter_kena_pajak,
                          SUM(CASE WHEN c.coaid IS NULL THEN c.debet_curr ELSE 0 END) AS d_before,
                          SUM(CASE WHEN c.coaid IS NULL THEN c.credit_curr ELSE 0 END) AS c_before,
                          SUM(CASE WHEN c.coaid IS NULL THEN
                              (c.debet - c.credit) + (c.debet_curr) + (c.credit_curr)
                            ELSE
                              0
                            END) AS total_jasa_dokter,
                          (CASE WHEN c.coaid IS NULL THEN (x.pph + 5) ELSE 0 END) AS total_jasa_dokter_setahun,
                          (CASE WHEN c.coaid IS NULL THEN ((x.pph + 5) * 0.5) ELSE 0 END) AS dpp,
                            x.cbiid AS cbiid, x.tahun_pajak, x.ref_id, x.pph
                        FROM cashbank_inoutdetail c
                        LEFT JOIN ap_medical_service b ON c.ref_id = b.amsid
                        JOIN cashbank_inout x ON c.cbiid = x.cbiid
                        JOIN emp a ON a.pid = x.ref_id
                        WHERE (CASE WHEN x.tahun_pajak < 2024 THEN DATE_PART('MONTH', x.cbidate) ELSE COALESCE(x.bulan_pajak, 0) END) = $a AND  
                        			(CASE WHEN x.tahun_pajak < 2024 THEN DATE_PART('YEAR', x.cbidate) ELSE COALESCE(x.tahun_pajak, 0) END) = $ryear 
															$addsql
                        GROUP BY x.guarantee_income, x.paydate, x.cbidate,x.gross_addless, total_jasa_dokter_setahun, dpp, x.cbiid, x.tahun_pajak,
                          x.ref_id, x.pph) aa
                      GROUP BY aa.guarantee_income, aa.paydate,aa.gross_addless, aa.cbidate, aa.cbiid, aa.tahun_pajak, aa.ref_id, aa.pph
											ORDER BY aa.cbidate, aa.cbiid");

        if ($rl[$i + 1]->EOF) $isian .= '';

        while (!$rl[$i + 1]->EOF)
        {
          $before_tax_Debet = 0;
          $before_tax_Credit = 0;
          $after_tax_Debet = 0;
          $after_tax_Credit = 0;
          if ($rl[$i + 1]->fields['cbiid'] != '')
          {
            // ADD LESS BEFORE TAX
            $bataxa = "SELECT ref_id, debet, credit, cbdnote, coaid, cbid_type FROM cashbank_inoutdetail WHERE ref_id < 0 AND cbid_type = '2' AND cbiid = ".$rl[$i + 1]->fields['cbiid'];
            $rts = $base->dbQuery($bataxa);

            if ($rts->EOF)
            {
              $before_tax_Debet = 0;
              $before_tax_Credit = 0;
            }
            else
            {
              while (!$rts->EOF)
              {
                $before_tax_Debet += $rts->fields['debet'];
                $before_tax_Credit += $rts->fields['credit'];

                $rts->MoveNext();
              }
            }

            // ADD LESS AFTER TAX
            $batax = "SELECT ref_id, debet, credit, cbdnote, coaid, cbid_type FROM cashbank_inoutdetail WHERE ref_id < 0 AND cbid_type = '1' AND cbiid = ".$rl[$i + 1]->fields['cbiid'];
            $rt = $base->dbQuery($batax);

            if ($rt->EOF)
            {
              $after_tax_Debet = 0;
              $after_tax_Credit = 0;
            }
            else
            {
              while (!$rt->EOF)
              {
                $after_tax_Debet += $rt->fields['debet'];
                $after_tax_Credit += $rt->fields['credit'];

                $rt->MoveNext();
              }
            }
          }
          else
          {
            $after_tax_Debet = 0;
            $after_tax_Credit = 0;
          }

          //$tambahan[$i + 1] = $rl[$i + 1]->fields['jasa_dokter_kena_pajak'] + $before_tax_Debet + $before_tax_Credit;
					$curr_gross_income = $rl[$i + 1]->fields['guarantee_income'] + $rl[$i + 1]->fields['jasa_dokter_kena_pajak'] + $rl[$i + 1]->fields['gross_addless'] + $before_tax_Debet - $before_tax_Credit;
					if($ryear >= 2024)
		      $addsql_filter = " AND a.bulan_pajak = $bln_ap ";

          $sqlc = "SELECT  COALESCE(SUM(a.pph),0) AS pph,  COALESCE(SUM(b.cbid_amount),0) AS cbid_amount
                    FROM cashbank_inout a
                    JOIN (SELECT cbiid, CASE WHEN SUM(COALESCE(cbid_amount, 0)) > MAX(guarantee_fee) THEN SUM(COALESCE(cbid_amount, 0)) ELSE MAX(guarantee_fee) END AS cbid_amount
                        FROM (SELECT a.cbiid, c.amount_gross as cbid_amount, COALESCE(a.guarantee_income, 0) AS guarantee_fee
                            FROM cashbank_inout a
                            LEFT JOIN cashbank_inoutdetail b ON a.cbiid = b.cbiid AND b.cbid_type IS NULL
                            LEFT JOIN ap_medical_service c ON b.ref_id = c.amsid
                            WHERE a.ref_id = ".$rl[$i + 1]->fields['ref_id']."

                            UNION ALL

                            SELECT a.cbiid, (COALESCE(debet, 0) - COALESCE(credit, 0)) AS cbid_amount, 0 AS guarantee_fee
                            FROM cashbank_inoutdetail a, cashbank_inout b
                            WHERE a.ref_id IN (-1, -2, -3, -4, -5, -7) AND cbid_type IN (2, 7) AND a.cbiid = b.cbiid AND b.ref_id = ".$rl[$i + 1]->fields['ref_id']." AND b.cbitype = 4
                            ) ax GROUP BY cbiid
                      ) b ON a.cbiid = b.cbiid
                    WHERE a.cbitype = 4 AND a.ref_id = ".$rl[$i + 1]->fields['ref_id']." AND a.cbistatus = 4
												AND DATE(a.cbidate) <= '".$rl[$i + 1]->fields['cbidate']."'
              					".$addsql_filter."
                        AND tahun_pajak = ".$rl[$i + 1]->fields['tahun_pajak']."
												AND (CASE WHEN DATE(a.cbidate) = '".$rl[$i + 1]->fields['cbidate']."' THEN
                        		 		a.cbiid < ".$rl[$i + 1]->fields['cbiid']."
                        		 ELSE
                        		 		a.cbiid <> ".$rl[$i + 1]->fields['cbiid']."
                        		 END)";
                  $ra = $base->dbQuery($sqlc);
	
									$thn = $rl[$i + 1]->fields['tahun_pajak'];

		    	if($ryear < 2024)
		    	{
            $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid = ".$doctor_id));
            $opbal_gross = $opbal[$thn]['gross'];
         }
         
					$prev_tax = $ra->fields['pph'];

            $gross_addless_prev = $base->dbGetOne("SELECT COALESCE(SUM(gross_addless),0)
            																				FROM cashbank_inout a
            																				WHERE cbitype = 4 AND tahun_pajak = $thn AND ref_id = ".$rl[$i + 1]->fields['ref_id']." 
              																						AND DATE(cbidate) <= '".$rl[$i + 1]->fields['cbidate']."'
              																						".$addsql_filter."
																	                        AND (CASE WHEN DATE(a.cbidate) = '".$rl[$i + 1]->fields['cbidate']."' THEN
																	                        		 		a.cbiid < ".$rl[$i + 1]->fields['cbiid']."
																	                        		 ELSE
																	                        		 		a.cbiid <> ".$rl[$i + 1]->fields['cbiid']."
																	                        		 END)");

            $prev_gross = $ra->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev;
            $total_jasa_dokter_setahun = $curr_gross_income + $prev_gross;

	  $taxable_income = $taxable_income_text = $total_jasa_dokter_setahun * 0.5;	
	  //if($this->S['userdata']->pid == 1){
	  	$tax = 0;
                if((int)$thn >= 2022){
                        $tax_calc = array(
                                5000000000 => 0.35,
                                500000000  => 0.3,
                                250000000  => 0.25,
                                60000000   => 0.15,
                                0          => 0.05
                        );
                }
                else{
                        $tax_calc = array(
                                500000000 => 0.3,
                                250000000 => 0.25,
                                50000000  => 0.15,
                                0         => 0.05
                        );
                }
                do
                {
                        foreach($tax_calc as $k => $v)
                        {
                                //echo "$k:$v<br>\n";
                                if($taxable_income > $k)
                                {
                                        $amount = ($taxable_income - $k);
                                        $mytax = $v * $amount;
                                        $tax += $v * $amount;

                                        if($k == 5000000000 && (int)$thn >= 2022){$tarif_1 = $mytax;}
                                        else if($k == 500000000){$tarif_2 = $mytax;}
                                        else if($k == 250000000){$tarif_3 = $mytax;}
                                        else if($k == 60000000 || $k == 50000000){$tarif_4 = $mytax;}
                                        else {$tarif_5 = $mytax;}
																	
                                        //echo "mytax=$mytax = v=$v * amount tax=$tax amount=$amount taxable_income=$taxable_income k=$k break<br>\n";
                                        //$taxable_income -= $amount;
                                        break;
                                }
                        }

                //echo "taxaable income = $taxable_income - $amount\n<br>";
                $taxable_income -= $amount;

		}while($taxable_income > 0);
			if($npwp=='')
        $tax = $tax*1.2;			

		//$pajak_tanggung_rs = $tax * 0.2;
    $paid_tax = $tax - $prev_tax;
		$tot_ap_after_pajak = ($curr_gross_income - $paid_tax) + $pajak_tanggung_rs;
		$tot_ap_after_pajak = $curr_gross_income - $paid_tax;
		$tot_ap_after_pajak = round($rl[$i + 1]->fields['jasa_dokter']) + round($before_tax_Debet) - round($before_tax_Credit) + round($after_tax_Debet) - round($after_tax_Credit) - round($paid_tax);


                if((int)$thn >= 2022) {$tarif_1_d = '<td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tarif_1).'</td>';}
                else {$tarif_1_d = '';}
								$isian .= '<tr>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="center">'.$bulan[$bln_ap].'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $rl[$i + 1]->fields['guarantee_income']).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $rl[$i + 1]->fields['jasa_dokter']).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $rl[$i + 1]->fields['jasa_dokter_kena_pajak']).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $before_tax_Debet).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $before_tax_Credit).'</td>
											<td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $rl[$i + 1]->fields['gross_addless']).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base, $curr_gross_income).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base, $total_jasa_dokter_setahun).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base, $taxable_income_text).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tarif_5).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tarif_4).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tarif_3).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tarif_2).'</td>
                      '.$tarif_1_d.'
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$tax).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" align="right">'.$this->format_money($base,$paid_tax).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $after_tax_Debet).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $after_tax_Credit).'</td>
                      <td style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;" {VDISP} align="right">'.$this->format_money($base, $tot_ap_after_pajak).'</td>
                      </tr>';
          $rl[$i + 1]->MoveNext();
        }

            $tpl->assign('ISIAN', $isian);
          }
        }
        else
          $tpl->assign('ISIAN', '');

	$this->_infors($base, $tpl);

	if($npwp=='' && $doctor_id != '')
				$ket_kenaikan = "<tr>
				                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> Dokter : ".$nama_dok." tidak memiliki NPWP</td>
				                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;'  colspan='14'><font color='red'>Naik 20%</font></td>
				                </tr>";
	$ket_tarif = "<thead>
	                <tr>
	                        <Th style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='20' align='left'>KETENTUAN TARIF PASAL AYAT (1) HURUF A UU PPH</Th>
	                </tr>
                </thead>
                ".$ket_kenaikan."
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> DPP PPh 21 Kumulatif <= Rp. 60.000.000,-</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;'  colspan='15'> 5%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> DPP PPh 21 Kumulatif > Rp. 60.000.000,- <= Rp. 250.000.000,- </td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 15%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> DPP PPh 21 Kumulatif > Rp. 250.000.000,- <= Rp. 500.000.000</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 25%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> DPP PPh 21 Kumulatif > Rp. 500.000.000,- <= Rp. 5.000.000.000</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 30%</td>
                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='5' class='label'> DPP PPh 21 Kumulatif > Rp. 5.000.000.000,-</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 35%</td>
                </tr>
	";

	if((int)$ryear <= 2021){
                $ket_tarif = "
                <thead>
	                <tr>
	                        <Th style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='19' align='left'>KETENTUAN TARIF PASAL AYAT (1) HURUF A UU PPH</Th>
	                </tr>
                </thead>
                ".$ket_kenaikan."
								<tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='4' class='label'> DPP PPh 21 Kumulatif <= Rp. 50.000.000,-</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;'  colspan='15'> 5%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='4' class='label'> DPP PPh 21 Kumulatif > Rp. 50.000.000,- <= Rp. 250.000.000,- </td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 15%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='4' class='label'> DPP PPh 21 Kumulatif > Rp. 250.000.000,- <= Rp. 500.000.000</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 25%</td>

                </tr>
                <tr>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='4' class='label'> DPP PPh 21 Kumulatif > Rp. 500.000.000,-</td>
                        <td style='font-size: 8pt !important; font-family: \"Tw Cen MT\", sans-serif !important;' colspan='15'> 30%</td>
                </tr>
                ";
        }

        $tpl->assign(array(
          'VDISP' => $type_report == 2 ? 'style="display: none;"' : '',
	  'NOW' => $dp->dbtstamp2stringina(date('Y-m-d')),
	  'VKET_TARIF' => $ket_tarif,
          'VHTARIF35' => ((int)$ryear >= 2022 ) ? '<Th style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">35</Th>' : '',
          'VJUMTARIF' => ((int)$ryear >= 2022 ) ? 5 : 4,
        ));

        $this->tpl = $tpl;
    
    } /*}}}*/

  	function sub_laporan_ap_dokter_new_old($base)
  {
  		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  	  $mydate1 = $this->get_var('mydate1',date('d-m-Y'));
  	  $mydate2 = $this->get_var('mydate2',date('d-m-Y'));
  	  $act = $this->get_var('act');
  	  $doctor_id = $this->get_var('doctor_id');
  	  $xls = $this->get_var('xls');

  	  if($xls == 'yes')
  	  {
  	  	header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laporan_ap_dokter_new.'.xls);
		
    	$tpl = $base->_get_tpl("laporan_ap_dokter_new_excel.html");
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
  	  }
  	  else
  	  {	
		 $tpl = $base->_get_tpl('laporan_ap_dokter_new.html');
      }
   
      	$sql_cb = "SELECT nama,pid as doctor_id 
				FROM list_dokter
				ORDER BY nama";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbdokter = $rs_cb->getmenu2('doctor_id',$doctor_id,false,false,0,'class="textbox"');


		$ynow = date('Y');
    //$base->db->debug = 2;
	    $sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period  ORDER BY to_char(gpend,'YYYY')";

	    $rs = $base->dbQuery($sql);
	    $ryear = "<select name='ryear'>";
	    while (!$rs->EOF)
	    {
	      $sel = '';
	      $i = $rs->fields['thn'];
	      if($this->get_var('ryear',$ynow) != $ynow)
	      {
	      	  if($i == $this->get_var('ryear')) $sel = 'selected';
	      }
	      else
	      {
	      	if ($i == $ynow) $sel = 'selected';
	      }
	      $ryear .= "<option value='$i' $sel>$i</option>";
	      $rs->moveNext();
	    }
	    $ryear .="</select>";

      $tpl->assign(array(

      	 'MYDATE1' => $mydate1,
      	 'MYDATE2' => $mydate2,
      	 'CMBDOKTER'=> $cmbdokter,
      	 'VTAHUN' => $ryear,
      	 'VNAMA_DOKTER'=>($doctor_id != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$doctor_id."'") : '',
      	 'VTAHUNS'=> $this->get_var('ryear'),


      	));

      	$bulan = array('FEB','MAR','APR','MEI','JUN','JUL','AGUS','SEP','OKT','NOV','DES','JAN');


      	if($this->get_var('doctor_id') != '')
      	{
      		$addsql = "and a.pid = '".$this->get_var('doctor_id')."'";
      	}




      	if($act != '')
      	{

      		for($i=0;$i<=11;$i++)
      		{
 
      			$a = $i+2;


      			if($a<10)
      			{
      				$a = '0'.$a;
      			}
      			elseif($a==13)
      			{
      				$a = '0'.$a;
      			}
      			else
      			{
      				$a = $a;
      			}
      	/*		$sql = "select a.guarantee_fee as guaranti_income,sum(c.debet-c.credit) as jasa_dokter,b.amount_gross as jasa_dokter_kena_pajak,x.paydate
				,sum(c.debet_curr) as d_before,sum(c.credit_curr) as c_before
				,(sum(c.debet-c.credit)+sum(c.debet_curr)+sum(c.credit_curr)) as total_jasa_dokter
				,(x.pph +5) as total_jasa_dokter_setahun,((x.pph +5)*0.5) as dpp,x.cbiid as cbiid
				from cashbank_inoutdetail c
				join ap_medical_service b on b.amsid = c.ref_id
				join emp a on a.pid = b.pid
				join cashbank_inout x on c.cbiid = x.cbiid
				and TO_CHAR(x.paydate,'mm') = '".$a."' and TO_CHAR(x.paydate,'YYYY') = '".$this->get_var('ryear')."'
				{$addsql}

				group by a.guarantee_fee,b.amount_gross,x.paydate,x.pph,x.cbiid";

				$rs = $base->dbquery($sql);

				$c = $i+1;*/

				$rl[$i+1] = $base->dbQuery("select a.guarantee_fee as guaranti_income,sum(c.debet-c.credit) as jasa_dokter,sum(b.amount_gross) as jasa_dokter_kena_pajak,x.paydate
				,sum(c.debet_curr) as d_before,sum(c.credit_curr) as c_before
				,(sum(c.debet-c.credit)+sum(c.debet_curr)+sum(c.credit_curr)) as total_jasa_dokter
				,(x.pph +5) as total_jasa_dokter_setahun,((x.pph +5)*0.5) as dpp,x.cbiid as cbiid,x.tahun_pajak,x.ref_id,x.pph
				from cashbank_inoutdetail c
				join ap_medical_service b on b.amsid = c.ref_id
				join emp a on a.pid = b.pid
				join cashbank_inout x on c.cbiid = x.cbiid
				and TO_CHAR(x.paydate,'mm') = '".$a."' and TO_CHAR(x.paydate,'YYYY') = '".$this->get_var('ryear')."' and c.coaid is null
				{$addsql}

				group by a.guarantee_fee,x.paydate,x.pph,x.cbiid,x.tahun_pajak,x.ref_id");

		//		echo $rl[$i]->fields['jasa_dokter_kena_pajak'].'<br>';

				


				if($rl[$i+1]->EOF)
				{
					$isian .= '';

					$tpl->Assign('ISIAN','');
					
				}
				else
				{
				
			

					if($rl[$i+1]->fields['cbiid'] != '')
					{
						//ADD LESS BEFORE TAX
						$bataxa = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$rl[$i+1]->fields['cbiid']." AND ref_id<0 AND cbid_type = '2'";
						$rts = $base->dbQuery($bataxa);

						if($rts->EOF)
						{
								$before_tax_Debet = 0;
								$before_tax_Credit = 0;
						}
						else
						{
							while(!$rts->EOF)
							{
								
									$before_tax_Debet  = $rts->fields['debet'];
									$before_tax_Credit = $rts->fields['credit'];
								
							
								$rts->movenext();
							}
						}


						//ADD LESS AFTER TAX
						$batax = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$rl[$i+1]->fields['cbiid']." AND ref_id<0 AND cbid_type = '1'";
						$rt = $base->dbQuery($batax);

						if($rt->EOF)
						{
								$after_tax_Debet = 0;
								$after_tax_Credit = 0;
						}
						else
						{
							while(!$rt->EOF)
							{
								
									$after_tax_Debet  = $rt->fields['debet'];
									$after_tax_Credit = $rt->fields['credit'];
								
							
								$rt->movenext();
							}
						}

					}
					else
					{
								$after_tax_Debet = 0;
								$after_tax_Credit = 0;
							
					}

				$tambahan[$i+1] = $rl[$i+1]->fields['jasa_dokter_kena_pajak']+$before_tax_Debet+$before_tax_Credit;


				$sqlc = "SELECT SUM(a.pph) as pph, SUM(b.cbid_amount) as cbid_amount
	            FROM cashbank_inout a
	            JOIN (SELECT cbiid, 
	                    CASE WHEN SUM(COALESCE(cbid_amount,0)) > MAX(guarantee_fee) THEN SUM(COALESCE(cbid_amount,0)) ELSE MAX(guarantee_fee) END as cbid_amount 
	                    FROM (
	                      SELECT a.cbiid, c.amount_gross as cbid_amount, --COALESCE(a.dasar_gi,0) AS guarantee_fee
	                      	0 AS guarantee_fee -- Khusus CGC, jadi di RS Dian Harapan di 0 kan saja
	                      FROM cashbank_inout a
	                      LEFT JOIN cashbank_inoutdetail b ON a.cbiid=b.cbiid AND b.cbid_type IS NULL
	                      LEFT JOIN ap_medical_service c ON b.ref_id=c.amsid
	                      WHERE a.ref_id='".$rl[$i+1]->fields['ref_id']."'
	                      UNION ALL
	                      SELECT a.cbiid, (COALESCE(debet,0)-COALESCE(credit,0)) as cbid_amount, 0 AS guarantee_fee
	                      FROM cashbank_inoutdetail a, cashbank_inout b
	                      WHERE a.ref_id IN (-1,-2,-3,-4,-5,-7) AND cbid_type IN(2,7) AND a.cbiid=b.cbiid AND b.ref_id='".$rl[$i+1]->fields['ref_id']."' AND b.cbitype=4
	                  )ax GROUP BY cbiid
	              ) b ON (a.cbiid=b.cbiid)
	            WHERE  a.cbitype=4 AND a.ref_id='".$rl[$i+1]->fields['ref_id']."' AND a.cbistatus=4
	              ---AND date_part('year',paydate)=".date('Y')." 
	              AND tahun_pajak=".$rl[$i+1]->fields['tahun_pajak']." and a.cbiid <> '".$rl[$i+1]->fields['cbiid']."'";

	              $ra = $base->dbquery($sqlc);

	              $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid='".$this->get_var('doctor_id')."'"));
	              $thn = $rl[$i+1]->fields['tahun_pajak'];
 				  $opbal_gross = $opbal[$thn]['gross'];
 				  $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id='".$rl[$i+1]->fields['ref_id']."' AND cbiid<>".$rl[$i+1]->fields['cbiid']."  AND cbitype=4 AND tahun_pajak=".$thn);


	              $prev_gross = $ra->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev;
				  $total_jasa_dokter_setahun =  + $prev_gross;
				  $total_dpp[$i+1] = ($tambahan[$i+1])* (50/100);


				  $total_dpp_terakhir[$i] = $total_dpp[$i] + $total_dpp[$i+1] + $total_dpp[$i+2] + $total_dpp[$i+3] + $total_dpp[$i+4] + $total_dpp[$i+5] + $total_dpp[$i+6] + $total_dpp[$i+7] + $total_dpp[$i+8] + $total_dpp[$i+9] + $total_dpp[$i+10] + $total_dpp[$i-1] +$total_dpp[$i-2] +$total_dpp[$i-3] + $total_dpp[$i-4] +$total_dpp[$i-5] +$total_dpp[$i-6] +$total_dpp[$i-7] +$total_dpp[$i-8] + $total_dpp[$i-9] + $total_dpp[$i-10];


			
				//proses naik grade

				$naik = is_bool(false);

				//GRADE 1
				if($total_dpp_terakhir[$i] <= 50000000)
				{
					if($total_dpp_terakhir[$i] > $total_dpp_terakhir[$i-1])
					{
								//untuk_summary
								$tarif_pasal5 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (5/100);
								$tarif_pasal15 = 0;
								$tarif_pasal25 = 0;
								$tarif_pasal30 = 0;
								// end untuk_summary

								//untuk_tampilan
								$tarif_pasal5_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (5/100));
								$tarif_pasal15_d = 0;
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = 0;
								//end_untuk_tampilan
					}
				}
				//GRADE 2
				elseif($total_dpp_terakhir[$i] > 50000000 and $total_dpp_terakhir[$i] <= 250000000)
				{
					if(($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) <= 50000000)
					{
						$naik = true;
						$selisih = 50000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 50000000)
						{
							if($naik == true)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (15/100);
								$tarif_pasal25 = 0;
								$tarif_pasal30 = 0;
								//$naik = false;
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (15/100));
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = 0;
								//$naik = false;
								//end untuk tampilan
							}
						}
						else
						{
								//untuk summary
								$tarif_pasal5 = ($selisih) * (5/100);
								$tarif_pasal15 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (15/100);
								$tarif_pasal25 = 0;
								$tarif_pasal30 = 0;
								
								//untuk summary

								//untuk tampilan
								$tarif_pasal5_d = $this->format_money($base,($selisih) * (5/100));
								$tarif_pasal15_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (15/100));
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = 0;
								$naik = false;
								//end untuk tampilan
						}
						
					}
					else
					{
						
						$selisih = 50000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 50000000)
						{
							if($naik == 1)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (15/100);
								$tarif_pasal25 = 0;
								$tarif_pasal30 = 0;
								
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (15/100));
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = 0;
								
								//end untuk tampilan
							}
						}
						else
						{

								if($naik == 1)
								{



									if($total_dpp_terakhir[$i-1] == '') {$kurangin = $total_dpp_terakhir[$i-2];}
									if($total_dpp_terakhir[$i-2] == '') {$kurangin = $total_dpp_terakhir[$i-3];}
									if($total_dpp_terakhir[$i-3] == '') {$kurangin = $total_dpp_terakhir[$i-4];}
									if($total_dpp_terakhir[$i-4] == '') {$kurangin = $total_dpp_terakhir[$i-5];}
									if($total_dpp_terakhir[$i-5] == '') {$kurangin = $total_dpp_terakhir[$i-6];}
									if($total_dpp_terakhir[$i-6] == '') {$kurangin = $total_dpp_terakhir[$i-7];}
									if($total_dpp_terakhir[$i-7] == '') {$kurangin = $total_dpp_terakhir[$i-8];}
									if($total_dpp_terakhir[$i-1] != '') {$kurangin = $total_dpp_terakhir[$i-1];}


									//untuk summary
									$tarif_pasal5 = 0;
									$tarif_pasal15= ($total_dpp_terakhir[$i] - $kurangin) * (15/100);
									$tarif_pasal25 = 0;
									$tarif_pasal30 = 0;
									
									//end untuk summary

									//untuk tampilan
									$tarif_pasal5_d = 0;
									$tarif_pasal15_d= $this->format_money($base,($total_dpp_terakhir[$i] - $kurangin) * (15/100));
									$tarif_pasal25_d = 0;
									$tarif_pasal30_d = 0;
									
									//end untuk tampilan
								}
								else
								{
									//untuk summary
									$tarif_pasal5 = ($selisih) * (5/100);
									$tarif_pasal15 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (15/100);
									$tarif_pasal25 = 0;
									$tarif_pasal30 = 0;
									
									//untuk summary

									//untuk tampilan
									$tarif_pasal5_d = $this->format_money($base,($selisih) * (5/100));
									$tarif_pasal15_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (15/100));
									$tarif_pasal25_d = 0;
									$tarif_pasal30_d = 0;
									$naik = false;
									//end untuk tampilan
								}
						}
					}

				}
				//GRADE 3
				elseif($total_dpp_terakhir[$i] > 250000000 and $total_dpp_terakhir[$i] <= 500000000)
				{
					if(($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) <= 250000000)
					{
						$naik = true;
						$selisih = 250000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 250000000)
						{
							if($naik == true)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= 0;
								$tarif_pasal25 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100);
								$tarif_pasal30 = 0;
								$naik = false;
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= 0;
								$tarif_pasal25_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100));
								$tarif_pasal30_d = 0;
								$naik = false;
								//end untuk tampilan
							}
						}
						else
						{
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15 =($selisih) * (15/100) ;
								$tarif_pasal25 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (25/100);
								$tarif_pasal30 = 0;
								
								//untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d = $this->format_money($base,($selisih) * (15/100));
								$tarif_pasal25_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (25/100));
								$tarif_pasal30_d = 0;
								$naik = false;
								//end untuk tampilan
						}
					}
					else
					{
						$naik = true;
						$selisih = 250000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 250000000)
						{
							if($naik == 1)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= 0;
								$tarif_pasal25 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100);
								$tarif_pasal30 = 0;
								$naik = false;
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= 0;
								$tarif_pasal25_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100));
								$tarif_pasal30_d = 0;
								$naik = false;
								//end untuk tampilan
							}
						}
						else
						{	

								if($naik == 1)
								{

									if($total_dpp_terakhir[$i-1] == '') {$kurangin = $total_dpp_terakhir[$i-2];}
									if($total_dpp_terakhir[$i-2] == '') {$kurangin = $total_dpp_terakhir[$i-3];}
									if($total_dpp_terakhir[$i-3] == '') {$kurangin = $total_dpp_terakhir[$i-4];}
									if($total_dpp_terakhir[$i-4] == '') {$kurangin = $total_dpp_terakhir[$i-5];}
									if($total_dpp_terakhir[$i-5] == '') {$kurangin = $total_dpp_terakhir[$i-6];}
									if($total_dpp_terakhir[$i-6] == '') {$kurangin = $total_dpp_terakhir[$i-7];}
									if($total_dpp_terakhir[$i-7] == '') {$kurangin = $total_dpp_terakhir[$i-8];}
									if($total_dpp_terakhir[$i-1] != '') {$kurangin = $total_dpp_terakhir[$i-1];}


									//untuk summary
									$tarif_pasal5 = 0;
									$tarif_pasal15= 0;
									$tarif_pasal25 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100);
									$tarif_pasal30 = 0;
									$naik = false;
									//end untuk summary

									//untuk tampilan
									$tarif_pasal5_d = 0;
									$tarif_pasal15_d= 0;
									$tarif_pasal25_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (25/100));
									$tarif_pasal30_d = 0;
									$naik = false;
									//end untuk tampilan
								}
								else
								{
									$naik = true;
									//untuk summary
									$tarif_pasal5 = 0;
									$tarif_pasal15 =($selisih) * (15/100) ;
									$tarif_pasal25 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (25/100);
									$tarif_pasal30 = 0;
									
									//untuk summary

									//untuk tampilan
									$tarif_pasal5_d = 0;
									$tarif_pasal15_d = $this->format_money($base,($selisih) * (15/100));
									$tarif_pasal25_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (25/100));
									$tarif_pasal30_d = 0;
									$naik = false;
									//end untuk tampilan
							   }
						}
					}
				}
				//NAIK GRADE 4
				elseif($total_dpp_terakhir[$i] > 500000000)
				{
					if(($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) <= 500000000)
					{
						$naik = true;
						$selisih = 500000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 500000000)
						{
							if($naik == true)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= 0;
								$tarif_pasal25 = 0;
								$tarif_pasal30 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (30/100);
								$naik = false;
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= 0;
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (30/100));
								$naik = false;
								//end untuk tampilan
							}
						}
						else
						{
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15 =0;
								$tarif_pasal25 = ($selisih) * (25/100) ;
								$tarif_pasal30 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (30/100);
								
								//untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d = 0;
								$tarif_pasal25_d = $this->format_money($base,($selisih) * (25/100));
								$tarif_pasal30_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (30/100));
								$naik = false;
								//end untuk tampilan
						}
					}
					else
					{
						$naik = true;
						$selisih = 500000000 - $total_dpp_terakhir[$i-1];

						if($total_dpp_terakhir[$i-1] > 500000000)
						{
							if($naik == 1)
							{	
								//untuk summary
								$tarif_pasal5 = 0;
								$tarif_pasal15= 0;
								$tarif_pasal25 = 0;
								$tarif_pasal30 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (30/100);
								$naik = false;
								//end untuk summary

								//untuk tampilan
								$tarif_pasal5_d = 0;
								$tarif_pasal15_d= 0;
								$tarif_pasal25_d = 0;
								$tarif_pasal30_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1]) * (30/100));
								$naik = false;
								//end untuk tampilan
							}
						}
						else
						{

								if($naik == 1)
								{
									if($total_dpp_terakhir[$i-1] == '') {$kurangin = $total_dpp_terakhir[$i-2];}
									if($total_dpp_terakhir[$i-2] == '') {$kurangin = $total_dpp_terakhir[$i-3];}
									if($total_dpp_terakhir[$i-3] == '') {$kurangin = $total_dpp_terakhir[$i-4];}
									if($total_dpp_terakhir[$i-4] == '') {$kurangin = $total_dpp_terakhir[$i-5];}
									if($total_dpp_terakhir[$i-5] == '') {$kurangin = $total_dpp_terakhir[$i-6];}
									if($total_dpp_terakhir[$i-6] == '') {$kurangin = $total_dpp_terakhir[$i-7];}
									if($total_dpp_terakhir[$i-7] == '') {$kurangin = $total_dpp_terakhir[$i-8];}
									if($total_dpp_terakhir[$i-1] != '') {$kurangin = $total_dpp_terakhir[$i-1];}


									//untuk summary
									$tarif_pasal5 = 0;
									$tarif_pasal15= 0;
									$tarif_pasal25 = 0;
									$tarif_pasal30 = ($total_dpp_terakhir[$i] - $kurangin) * (30/100);
									$naik = false;
									//end untuk summary

									//untuk tampilan
									$tarif_pasal5_d = 0;
									$tarif_pasal15_d= 0;
									$tarif_pasal25_d = 0;
									$tarif_pasal30_d = $this->format_money($base,($total_dpp_terakhir[$i] - $kurangin) * (30/100));
									$naik = false;
									//end untuk tampilan
								}
								else
								{
									//untuk summary
									$tarif_pasal5 = 0;
									$tarif_pasal15 =0;
									$tarif_pasal25 = ($selisih) * (25/100) ;
									$tarif_pasal30 = ($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (30/100);
									
									//untuk summary

									//untuk tampilan
									$tarif_pasal5_d = 0;
									$tarif_pasal15_d = 0;
									$tarif_pasal25_d = $this->format_money($base,($selisih) * (25/100));
									$tarif_pasal30_d = $this->format_money($base,($total_dpp_terakhir[$i] - $total_dpp_terakhir[$i-1] - $selisih) * (30/100));
									$naik = false;
									//end untuk tampilan
								}
						}
					}
				}



				//end proses naik grade

				$total_pajak_dokter = $this->format_money($base,$tarif_pasal5 + $tarif_pasal15 + $tarif_pasal25 + $tarif_pasal30);
			
      			$isian .= '<tr >
      					   <Td align="center">'.$bulan[$i].'</td>
      					   <td align="right">'.$this->format_money($base,$rl[$i+1]->fields['guaranti_income']).'</td>
      					   <td align="right">'.$this->format_money($base,$rl[$i+1]->fields['jasa_dokter']).'</td>
      					   <td align="right">'.$this->format_money($base,$rl[$i+1]->fields['jasa_dokter_kena_pajak']).'</td>
      					   <td align="right">'.$this->format_money($base,$before_tax_Debet).'</td>
      					   <td align="right">'.$this->format_money($base,$before_tax_Credit).'</td>
      					   <td align="right">'.$this->format_money($base,$tambahan[$i+1]).'</td>
      					   <td align="right">'.$this->format_money($base,$tambahan[$i] + $tambahan[$i+1] + $tambahan[$i+2] + $tambahan[$i+3] + $tambahan[$i+4] + $tambahan[$i+5] + $tambahan[$i+6] + $tambahan[$i+7] + $tambahan[$i+8] + $tambahan[$i+9] + $tambahan[$i+10] + $tambahan[$i-1] + $tambahan[$i-2] + $tambahan[$i-3] + $tambahan[$i-4] + $tambahan[$i-5] + $tambahan[$i-6] + $tambahan[$i-7] + $tambahan[$i-8] + $tambahan[$i-9] + $tambahan[$i-10]).'</td>
      					   <td align="right">'.$this->format_money($base,$total_dpp[$i+1]).'</td>
      					   <td align="right">'.$this->format_money($base,$total_dpp[$i] + $total_dpp[$i+1] + $total_dpp[$i+2] + $total_dpp[$i+3] + $total_dpp[$i+4] + $total_dpp[$i+5] + $total_dpp[$i+6] + $total_dpp[$i+7] + $total_dpp[$i+8] + $total_dpp[$i+9] + $total_dpp[$i+10] + $total_dpp[$i-1] +$total_dpp[$i-2] +$total_dpp[$i-3] + $total_dpp[$i-4] +$total_dpp[$i-5] +$total_dpp[$i-6] +$total_dpp[$i-7] +$total_dpp[$i-8] + $total_dpp[$i-9] + $total_dpp[$i-10]).'</td>
      					   <td align="right">'.$tarif_pasal5_d.'</td>
      					   <td align="right">'.$tarif_pasal15_d.'</td>
      					   <td align="right">'.$tarif_pasal25_d.'</td>
      					   <td align="right">'.$tarif_pasal30_d.'</td>
      					   <td align="right">'.$total_pajak_dokter.'</td>
      					   <td align="right">'.$this->format_money($base,$after_tax_Debet).'</td>
      					   <td align="right">'.$this->format_money($base,$after_tax_Credit).'</td>
      					   <td align="right">'.$this->format_money($base,$tambahan[$i+1] + $after_tax_Debet - $after_tax_Credit - ($tarif_pasal5+$tarif_pasal15+$tarif_pasal25+$tarif_pasal30)).'</td>
      					  
      					   </tr>';

      			} 
      			
      			$tpl->assign('ISIAN',$isian);
      		}


      		/*	$sql= "select a.guarantee_fee as guaranti_income,sum(c.debet-c.credit) as jasa_dokter,b.amount_gross as jasa_dokter_kena_pajak,x.paydate
				,sum(c.debet_curr) as d_before,sum(c.credit_curr) as c_before
				,(sum(c.debet-c.credit)+sum(c.debet_curr)+sum(c.credit_curr)) as total_jasa_dokter
				,(x.pph +5) as total_jasa_dokter_setahun,((x.pph +5)*0.5) as dpp
				from cashbank_inoutdetail c
				join ap_medical_service b on b.amsid = c.ref_id
				join emp a on a.pid = b.pid
				join cashbank_inout x on c.cbiid = x.cbiid
				and date(x.paydate) = date('now()')

				group by a.guarantee_fee,b.amount_gross,x.paydate,x.pph";

				$rs = $base->dbquery($sql);

				//echo "<pre>".$sql."</pre>";


		

				if($rs->EOF)
				{

				}
				else
				{
					while(!$rs->EOF)
					{

						$tpl->assignDynamic('row1',array(
							'BULAN'=> date('M',strtotime($rs->fields['paydate'])),
							'VGUARANTEE' => $this->format_money($base,$rs->fields['guaranti_income']),
							'VJASADOC' => $this->format_money($base,$rs->fields['jasa_dokter']),
							'VJASADOCP' => $this->format_money($base,$rs->fields['jasa_dokter_kena_pajak']),
							'ADLD' => $this->format_money($base,$rs->fields['d_before'] ),
							'ADLC' => $this->format_money($base,$rs->fields['c_before'] ),
							'TOTJD'=> $this->format_money($base,$rs->fields['jasa_dokter_kena_pajak']+$rs->fields['d_before']+$rs->fields['c_before']),
							'TOTJDS'=> $rs->fields['total_jasa_dokter_setahun'],
							'DPP'=> $rs->fields['dpp'],
							));

						$tpl->parseConcatDynamic('row1');
						$rs->movenext();

					}
				}*/
      	}
      	else
      	{
      		$tpl->assign('ISIAN','');
      	}





      $this->tpl = $tpl;
  }

   function sub_visite_dokter($base)
     {//   $base->db->debug = true;
        if($this->get_var('is_excel') == 1){
            $tpl = $base->_get_tpl('laporan_visite_dokter_prn.html');
            header('content-type: application/vnd.ms-excel');
	    header('Content-Disposition: attachment; filename=laporan_visite_dokter.xls');

	    // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        }
        elseif($this->get_var('is_print') == 1)
            $tpl = $base->_get_tpl('laporan_visite_dokter_prn.html');
        else
            $tpl = $base->_get_tpl('laporan_visite_dokter.html');
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $doc_id = $this->get_var('doc_id','');
        $nama_pasien = $this->get_var('nama_pasien','');
        $no_rm = $this->get_var('no_rm','');
        $no_regis = $this->get_var('no_regis','');
        $ifirm_id = $this->get_var('ifirm_id','');
        $is_unuse_operasi = $this->get_var('is_unuse_operasi','');
        $is_doc_rep = $this->get_var('is_doc_rep','');

	$this->_infors($base, $tpl);

        $dp = new dateparse;
        $d = new dateparse;

        if($nama_pasien)
            $addsql .= " AND lower(d.name_real) LIKE lower('%".$nama_pasien."%')";
        if($no_rm)
            $addsql .= " AND c.pid = ".str_replace("-", "", str_replace(" ", "", $no_rm));
        if($no_regis)
            $addsql .= " AND c.no_reg = '".$no_regis."' ";
        if($doc_id)
            $addsql .= " AND a.pid = ".$doc_id;
        if($ifirm_id)
            $addsql .= " AND c.ifirm_id = ".$ifirm_id;
        if($is_unuse_operasi)
        	$addsql .= " AND c.regpid NOT IN (SELECT regpid FROM or_order WHERE ooid IN (SELECT ooid FROM or_order_tdk)) ";
       	if($is_doc_rep)
        	$addsql .= " AND a.kdid IN (SELECT kdid FROM kunjungan_dokter WHERE replacement_doc_id IS NULL)";

        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");

        $sql2 = "SELECT aa.* FROM (
                (SELECT a.kdid, DATE(a.tgl) as tgl, a.status, a.rowid,f.name_real as dokter_pemeriksa,
                      b.is_confirmed, NULL as create_id,a.input_by, a.pid, a.nama, a.hcid, a.is_cito, d.pid as no_rm, d.name_real as nama_pasien, c.no_reg as regis, 1 as aktifna
                      ,c.ifirm_id,
                      (CASE WHEN c.ifirm_id IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, e.bpid), 0) ELSE 0 END) AS inacbg,
                      (b.amount + b.potongan) as tarif_rs, c.reg_date AS tgl_msk, c.discharge_date AS tgl_klr,va.class_name||' - '||va.room_prefix||' '||va.room_nr as ruang
        FROM v_kunjungan_dokter a
        JOIN regpatient c ON (a.regpid = c.regpid)
        JOIN person d ON (c.pid = d.pid)
        JOIN person f ON (c.doctor_id = f.pid)
				LEFT JOIN vhotel_allbed va ON (c.current_bed_nr = va.hbid)
        LEFT JOIN bill_patient_row b
                      ON (a.rowid=b.bill_id
                      AND b.bphid=8)

          LEFT JOIN bill_patient e ON (b.bpid = e.bpid)
        WHERE DATE(e.bill_date) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') AND b.bpid IS NOT NULL
            {$addsql})

            ) aa
              ORDER BY aa.tgl DESC";
         // echo "<pre>$sql2</pre>";
        if ($this->get_var('is_excel')==1 || $this->get_var('is_print')==1 )
            {
              $rs2 = $base->dbquery($sql2); //ngga ada paging
              $tpl->assign('PREVNEXT','');
            }
            else
            {

                $p = new TeraNavbar($base);
                $maxnum = 20;
                $rs2 = $p->Execute($sql2,$maxnum,$maxnum);

                foreach($this->P as $k => $v)
                {
                    if($k!='row') $add_link .= "&".$k."=".$v;
                }
                $link = "&cmd=laporan_igd".$add_link;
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

        if ($rs2->EOF) {
            $tpl->assign('row', '');
        }
        while (!$rs2->EOF) {



            if ($rs2->fields['status'] == 1 ) //Jika hasil entry lewat penata rekening, ada tombol delete
            {
                $vfunc = " <i> Input Manual </i>";

            } else
            {
                $vfunc =  " <i>S O A P</i>";

            }
            if ($rs2->fields["aktifna"] == 0) $vfunc .= "<br><i style='color:red;'>[ Dihapus oleh ".$base->dbGetOne("SELECT name_real FROM person WHERE pid = (SELECT delete_id FROM kunjungan_dokter_backup WHERE kdid = ".$rs2->fields['rowid']." ) ")." ]</i>";
            if ($rs2->fields["is_confirmed"] == "t") {
                $is_confirm = "yes";
            } else {
                $is_confirm = "no";
            }
            if ($rs2->fields["aktifna"] == 0) $jam = $base->dbGetOne("SELECT tgl_kunjungan FROM kunjungan_dokter_backup WHERE kdid = ".$rs2->fields['rowid']." ");
            else $jam = $base->dbGetOne("SELECT tgl_kunjungan FROM kunjungan_dokter WHERE kdid = ".$rs2->fields['rowid']." ");
            $penjamin = " - ";
            if($rs2->fields['ifirm_id'])
                $penjamin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs2->fields['ifirm_id']." ");
            $tpl->assignDynamic('row', array(
                'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                'ROWID' => $rs2->fields['rowid'],
                'TIME' => substr($jam, 11, 5),
                'ISCONFM' => $is_confirm,
                'VINPUT' => $rs2->fields['input_by'],
                'LOCATION' => "?mod=pop_penata_rekening&cmd=delete_catper_kundok&page=pengkajian_dokter_visit&rowid=" . $rs2->fields['rowid'] . "&regpid=" . $regpid . "&pid=" . $pid,
                'LOCATION2' => "?mod=pop_penata_rekening&cmd=citouncito&kdid=" . $rs2->fields['kdid'] . "&regpid=" . $regpid . "&pid=" . $pid,
                'VDOKTER' => $rs2->fields['nama'],
                'VCLASS' => $rs2->fields['ruang'],//$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=" . $rs2->fields['hcid'] . ""),
                'VCITO' => ($rs2->fields['is_cito'] == 't') ? 'Ya' : '-',
                'VFUNC' => $vfunc,
                'VPAS'  => $rs2->fields['nama_pasien'],
                'VRM'   => $this->get_medical_record_id($rs2->fields['no_rm']),
                'VNOREG'    => $rs2->fields['regis'],
                'VPENJAMIN'     => $penjamin,
                'VDOKTER_PEMERIKSA'	=> $rs2->fields['dokter_pemeriksa'],
                'VTARIFRS'		=> ($this->get_var('is_excel') == 1) ? $rs2->fields['tarif_rs'] : $this->format_money($base,$rs2->fields['tarif_rs']),
                'VCLAIM'		=> ($this->get_var('is_excel') == 1) ? $rs2->fields['inacbg'] : $this->format_money($base,$rs2->fields['inacbg']),
                'VTGL_MSK' => $d->dbtstamp2string($rs2->fields['tgl_msk']).' '.date('H:i:s', strtotime($rs2->fields['tgl_msk'])),
                'VTGL_KLR' => $rs2->fields['tgl_klr'] == '' ? '' : $d->dbtstamp2string($rs2->fields['tgl_klr']).' '.date('H:i:s', strtotime($rs2->fields['tgl_klr'])),
            ));

            $tpl->parseConcatDynamic('row');
            $rs2->MoveNext();
        }
        //select dokter

        $sql = ("select nama,pid from list_dokter order by nama");
        $rs_dok = $base->dbquery($sql);
        $tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" id="doc_id"'));

        $sql = "(SELECT '[ALL]',NULL)
                        UNION ALL
                        (SELECT
                                   CASE WHEN a.parent_firm IS NOT NULL
                                   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
                                                ELSE a.ifirm_name
                                                END AS ifirm_name
                                                ,a.ifirm_id
                        FROM   insurance_firm a, firm_type b
                        WHERE  a.is_valid = 't'
                                   AND b.is_cc = 'f'
                                   AND a.ftid = b.ftid
                                   ORDER BY ifirm_name
                        )";
  $res = $base->dbQuery($sql);
  $cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox id="ifirm_id"');

        $tpl->assign(array(
                'CBPENJAMIN'    => $cbo_firm,
            'tgl1'  => $tgl1,
            'tgl2'  => $tgl2,
            'nama_pasien'   => $nama_pasien,
            'no_rm'         => $no_rm,
            'no_regis'      => $no_regis,
            'CHKUNUSE'		=> ($is_unuse_operasi) ? 'checked' : '',
	    'CHKDOKREP'		=> ($is_doc_rep) ? 'checked' : '',
	    'TG1' => $d->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
	    'TG2' => $d->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
	    'PERIODE' => $base->getLang('Periode'),
	    'TITLE' => $base->getLang('Laporan Visite Dokter'),
	    'header_excel' => ($this->get_var('is_excel') == 1) ? $this->temp_kop_excel($base) : '',
            'header_print' => ($this->get_var('is_print') == 1) ? $this->temp_kop_surat($base) : '',
 
        ));

        $this->tpl = $tpl;
     }

	function sub_visite_dokter_new($base)
     {
      	// if($this->S['userdata']->pid==1)$base->db->debug = true;
        if($this->get_var('is_excel') == 1){
            $tpl = $base->_get_tpl('laporan_visite_dokter_new_prn.html');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_visite_dokter_new.xls');
        }
        elseif($this->get_var('is_print') == 1)
            $tpl = $base->_get_tpl('laporan_visite_dokter_new_prn.html');
        else
            $tpl = $base->_get_tpl('laporan_visite_dokter_new.html');
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $doc_id = $this->get_var('doc_id','');
        $nama_pasien = $this->get_var('nama_pasien','');
        $no_rm = $this->get_var('no_rm','');
        $no_regis = $this->get_var('no_regis','');
        $ifirm_id = $this->get_var('ifirm_id','');
        $is_unuse_operasi = $this->get_var('is_unuse_operasi','');
        $is_doc_rep = $this->get_var('is_doc_rep','');
				$order_by = $this->get_var('order_by',1);

        $dp = new dateparse;
        $d = new dateparse;

				if($order_by == 1){
					$addsql = " AND DATE(c.reg_date) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') AND b.bpid IS NOT NULL";
				}else{
					$addsql = " AND DATE(c.discharge_date) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') AND b.bpid IS NOT NULL";
				}

        if($nama_pasien)
            $addsql .= " AND lower(d.name_real) LIKE lower('%".$nama_pasien."%')";
        if($no_rm)
            $addsql .= " AND c.pid = ".str_replace("-", "", str_replace(" ", "", $no_rm));
        if($no_regis)
            $addsql .= " AND c.no_reg = '".$no_regis."' ";
        if($doc_id)
            $addsql .= " AND a.pid = ".$doc_id;
        if($ifirm_id)
            $addsql .= " AND c.ifirm_id = ".$ifirm_id;
        if($is_unuse_operasi)
          $addsql .= " AND c.regpid NOT IN (SELECT regpid FROM or_order WHERE ooid IN (SELECT ooid FROM or_order_tdk)) ";
        if($is_doc_rep)
          $addsql .= " AND a.kdid IN (SELECT kdid FROM kunjungan_dokter WHERE replacement_doc_id IS NULL)";

        $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");

        $sql2 = "SELECT aa.* FROM (
                (SELECT f.name_real as dokter_pemeriksa,
                  b.is_confirmed, NULL as create_id, d.pid as no_rm, 
                  d.name_real as nama_pasien, c.no_reg as regis, 1 as aktifna
                  ,c.ifirm_id,
                  (CASE WHEN c.ifirm_id IN (1000) THEN COALESCE(fn_bpjs_total_inacbg(c.regpid, e.bpid), 0) ELSE 0 END) AS inacbg,
                  SUM(b.amount + b.potongan) as tarif_rs, c.reg_date AS tgl_msk, c.discharge_date AS tgl_klr,
                  DATE(c.reg_date) as tgl_masuk, DATE(c.discharge_date) as tgl_keluar,
                  va.class_name||' - '||va.room_prefix||' '||va.room_nr as ruang, COALESCE(g.ifirm_name,'UMUM') as penjamin
                FROM regpatient c
                JOIN person d ON (c.pid = d.pid)
                JOIN person f ON (c.doctor_id = f.pid)
                JOIN vhotel_allbed va ON (c.current_bed_nr = va.hbid)
                JOIN bill_patient_row b ON (c.regpid=b.regpid AND b.bphid=8)
                JOIN bill_patient e ON (b.bpid = e.bpid)
								LEFT JOIN insurance_firm g ON (c.ifirm_id = g.ifirm_id)
                WHERE 1=1 AND c.is_inpatient IS TRUE AND c.is_discharged IS TRUE $addsql
                GROUP BY f.name_real,b.is_confirmed,COALESCE(g.ifirm_name,'UMUM'), d.pid,d.name_real, c.no_reg,c.ifirm_id,(CASE WHEN c.ifirm_id IN (1000) THEN COALESCE(fn_bpjs_total_inacbg(c.regpid, e.bpid), 0) ELSE 0 END)
                , c.reg_date,c.discharge_date,va.class_name||' - '||va.room_prefix||' '||va.room_nr
                )

                ) aa
                ORDER BY aa.regis";
         // echo "<pre>$sql2</pre>";
        if ($this->get_var('is_excel')==1 || $this->get_var('is_print')==1 )
            {
              $rs2 = $base->dbquery($sql2); //ngga ada paging
              $tpl->assign('PREVNEXT','');
            }
            else
            {

                $p = new TeraNavbar($base);
                $maxnum = 20;
                $rs2 = $p->Execute($sql2,$maxnum,$maxnum);

                foreach($this->P as $k => $v)
                {
                    if($k!='row') $add_link .= "&".$k."=".$v;
                }
                $link = "&cmd=laporan_igd".$add_link;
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

        if ($rs2->EOF) {
            $tpl->assign('row', '');
        }
        while (!$rs2->EOF) {



            if ($rs2->fields['status'] == 1 ) //Jika hasil entry lewat penata rekening, ada tombol delete
            {
                $vfunc = " <i> Input Manual </i>";

            } else
            {
                $vfunc =  " <i>S O A P</i>";

            }
            if ($rs2->fields["aktifna"] == 0) $vfunc .= "<br><i style='color:red;'>[ Dihapus oleh ".$base->dbGetOne("SELECT name_real FROM person WHERE pid = (SELECT delete_id FROM kunjungan_dokter_backup WHERE kdid = ".$rs2->fields['rowid']." ) ")." ]</i>";
            if ($rs2->fields["is_confirmed"] == "t") {
                $is_confirm = "yes";
            } else {
                $is_confirm = "no";
            }

						$date1 = $rs2->fields['tgl_masuk'];
						$date2 = $rs2->fields['tgl_keluar'];
		
						$diff = abs(strtotime($date2) - strtotime($date1));

						$years = floor($diff / (365*60*60*24));
						$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
						$days = floor(($diff - $years * 365*60*60*24 - $months*30*60*60*24)/ (60*60*24));


            $tpl->assignDynamic('row', array(
                'VDOKTER' => $rs2->fields['nama'],
                'VCLASS' => $rs2->fields['ruang'],//$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=" . $rs2->fields['hcid'] . ""),
                'VCITO' => ($rs2->fields['is_cito'] == 't') ? 'Ya' : '-',
                'VFUNC' => $vfunc,
                'VPAS'  => $rs2->fields['nama_pasien'],
                'VRM'   => $this->get_medical_record_id($rs2->fields['no_rm']),
                'VNOREG'    => $rs2->fields['regis'],
                'VPENJAMIN'     => $rs2->fields['penjamin'],
                'VDOKTER_PEMERIKSA' => $rs2->fields['dokter_pemeriksa'],
                'VTARIFRS'    => ($this->get_var('is_excel') == 1) ? $rs2->fields['tarif_rs'] : $this->format_money($base,$rs2->fields['tarif_rs']),
                'VCLAIM'    => ($this->get_var('is_excel') == 1) ? $rs2->fields['inacbg'] : $this->format_money($base,$rs2->fields['inacbg']),
                'VTGL_MSK' => $d->dbtstamp2string($rs2->fields['tgl_masuk']),//$d->dbtstamp2string($rs2->fields['tgl_msk']).' '.date('H:i:s', strtotime($rs2->fields['tgl_msk'])),
                'VTGL_KLR' => $d->dbtstamp2string($rs2->fields['tgl_keluar']),//$rs2->fields['tgl_klr'] == '' ? '' : $d->dbtstamp2string($rs2->fields['tgl_klr']).' '.date('H:i:s', strtotime($rs2->fields['tgl_klr'])),
								'VLAMA_PERIKSA' => $days.' Hari',
            ));

            $tpl->parseConcatDynamic('row');
            $rs2->MoveNext();
        }
        //select dokter

        $sql = ("select nama,pid from list_dokter order by nama");
        $rs_dok = $base->dbquery($sql);
        $tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" id="doc_id"'));

				$sql = ("select 'Tgl Masuk' as name , 1 as id UNION ALL SELECT 'Tgl Keluar' as name, 2 as id ORDER BY id");
        $rs_order = $base->dbquery($sql);
        $tpl->assign('VORDER', $rs_order->getmenu2('order_by', $order_by, false, false, 0, 'class="textbox" id="order_by"'));

        $sql = "(SELECT '[ALL]',NULL)
                        UNION ALL
                        (SELECT
                                   CASE WHEN a.parent_firm IS NOT NULL
                                   THEN (SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.parent_firm)||' / '||a.ifirm_name
                                                ELSE a.ifirm_name
                                                END AS ifirm_name
                                                ,a.ifirm_id
                        FROM   insurance_firm a, firm_type b
                        WHERE  a.is_valid = 't'
                                   AND b.is_cc = 'f'
                                   AND a.ftid = b.ftid
                                   ORDER BY ifirm_name
                        )";
  $res = $base->dbQuery($sql);
  $cbo_firm = $res->getMenu2('ifirm_id', $ifirm_id, false,false, 0, 'class=textbox id="ifirm_id"');




        $tpl->assign(array(
                'CBPENJAMIN'    => $cbo_firm,
            'tgl1'  => $tgl1,
            'tgl2'  => $tgl2,
            'nama_pasien'   => $nama_pasien,
            'no_rm'         => $no_rm,
            'no_regis'      => $no_regis,
            'CHKUNUSE'    => ($is_unuse_operasi) ? 'checked' : '',
            'CHKDOKREP'   => ($is_doc_rep) ? 'checked' : '',
						'header_excel' => ($this->get_var('is_excel') == 1) ? $this->temp_kop_excel($base) : '',
						'header_print' => ($this->get_var('is_print') == 1) ? $this->temp_kop_surat($base) : '',
        ));

        $this->tpl = $tpl;
     }

     function sub_laporan_edit_dokter($base)/*{{{*/
  {	
	$dp = new dateparse;
	
	$act = $this->get_var('act');
	$doctor_id = $this->get_var('doctor_id');
	$xls =$this->get_var('xls');	
		
	if ($xls == 'yes') 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laporan_edit_dokter.'.xls);
    	
    	$tpl = $base->_get_tpl("laporan_edit_dokter_xls.html");
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		
    	$tpl = $base->_get_tpl("laporan_edit_dokter.html");
	}
	
	$tpl->defineDynamicBlock('row');
			
	$mydate1 =$this->get_var('mydate1','01-'.date('m-Y'));
	$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
	
	$mytgl1 = explode("-",$mydate1);
	$mytgl1 = $mytgl1[2].'-'.$mytgl1[1].'-'.$mytgl1[0];
	
	$mytgl2 = explode("-",$mydate2);
	$mytgl2 = $mytgl2[2].'-'.$mytgl2[1].'-'.$mytgl2[0];

	$sql_cb = "SELECT nama,pid as doctor_id 
				FROM list_dokter
				ORDER BY nama";
	$rs_cb = $base->dbquery($sql_cb);			
	$cmbdokter = $rs_cb->getmenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
	
	$tpl->assign(array(
		'TITLE'			=> $base->getLang('LAPORAN EDIT DOKTER DAN SHARE JASA MEDIS DOKTER'),
		'sampai'		=> $base->getLang('<b>s/d</b>'), // add andri faj
		'periode'		=> $mydate1.' s/d '.$mydate2,
		'MYDATE1'		=> $mydate1,
		'MYDATE2'		=> $mydate2,
		'CMBDOKTER'		=> $cmbdokter,
		'CMBSTATUS'		=> $cmbstatus,
		'CHKREKAP1'		=> ($is_rekap=='t') ? 'checked' : '',
		'CHKREKAP2'		=> ($is_rekap=='t') ? '' : 'checked',
	));
	
	if($act!='cari') $sql_where = " AND 1=2 ";
	
	if($doctor_id != '') $sql_where .= " AND (a.doctor_id = ".$doctor_id." OR a.doctor_id_old = ".$doctor_id.") ";
	
	$sql = "SELECT  a.create_id,MAX(a.create_time) as create_time,a.cost_dr,a.description,b.name_real as dokter,c.name_real as dokter_lama,d.input_date as tgl_tindakan,e.pid,e.no_reg,d.selisih_dr,d.selisih_dr_plus
			FROM history_edit_dokter a, person b,person c,bill_patient_row d,regpatient e
			WHERE a.doctor_id=b.pid AND a.doctor_id_old=c.pid AND a.bprid = d.bprid AND d.regpid = e.regpid $sql_where
			AND date(a.create_time) BETWEEN '".$mydate1."' AND '".$mydate2."'
			GROUP BY a.create_id,a.cost_dr,a.description,b.name_real,c.name_real,d.input_date,e.pid,e.no_reg,d.selisih_dr,d.selisih_dr_plus
			";
//myprint_r($sql);		
	$rs = $base->dbquery($sql);
	
	if($rs->EOF)
		$tpl->assign('row','');
	$no = 1;
	while(!$rs->EOF)
	{
		$retur = ($rs->fields['title']=='Retur' || $rs->fields['title']=='cn')? ' ['.strtoupper($rs->fields['title']).']' : '';
		
		$notpaid = $rs->fields['cost_dr'] - $rs->fields['amount_paid'];
		
		$tpl->assignDynamic('row',array(
			'no' 			=> $no++,
			'Dokter' 			=> $rs->fields['dokter'],
			'vdokter_lama' 		=> $rs->fields['dokter_lama'],
			'vtgl_edit' 		=> $dp->dbtstamp2stringlong($rs->fields['create_time']),
			'vjasa_dokter' 		=> ($xls == 'yes') ? $rs->fields['cost_dr'] : $this->format_money($base,$rs->fields['cost_dr']),
			'vjasa_dokter_lama' => ($xls == 'yes') ? $rs->fields['cost_dr']-$rs->fields['selisih_dr']+$rs->fields['selisih_dr_plus'] : $this->format_money($base,$rs->fields['cost_dr']-$rs->fields['selisih_dr']+$rs->fields['selisih_dr_plus']),
			'vtindakan' 		=> $rs->fields['description'],
			'vtgl_tindakan' 	=> $dp->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
			'vno_rm' 			=> $this->get_medical_record_id($rs->fields['pid']),
			'vno_reg' 			=> $rs->fields['no_reg'],
			'vuser_edit'		=> $this->_get_patient_name($base,$rs->fields['create_id']),
		));
		
		$rs->movenext();
		
		$tpl->parseConcatDynamic('row');
		
	}
	
    $this->tpl =& $tpl;
  }/*}}}*/
    
  //-----------------------------------------------------------
}

?>
