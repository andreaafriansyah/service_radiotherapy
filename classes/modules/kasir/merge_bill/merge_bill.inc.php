<?php
/**
 * File containing extension kasir related to down payment
 * File yang berisi kelas module untuk menangani kasir.
 *
 * PHP versions 4 and 5
 *
 * Copyright (c) 2007 PT. Terakorp Indonesia.
 * All rights reserved.
 *
 * Author: dadan <developer7@gmail.com>, 2007/11/16
 *
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class merge_bill extends kasir
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Merge Bill';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    // }}}
    // {{{ Constructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function merge_bill(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.merge_bill: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.merge_bill: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_flow($base);
        }
    }
    // }}}
	
  function sub_mergeDepartmentBillConfirm($base)
  {
  	$tpl = $base->_get_tpl('kasir_mergeBillConfirmTarif.html');
	$tpl->defineDynamicBlock('row');
	$idMerge = $this->get_var('idMerge');
	$vidMerge = trim($idMerge, ',');
	$vidMerge = explode(',', $vidMerge);
	$vidMerge = "'".implode("','", $vidMerge)."'";


	// cek apakah sudah ada bill yang di merge sebelumnya, kalo udah ada tidak boleh melakukan merge bill, karena tidak akan bisa di balikkan ke semula
	$cek_merge = $base->dbquery("SELECT e.name_short||' ke '||d.name_short as oldmerge
								 FROM bill_patient_row a, regpatient b, regpatient c, department d, department e
								 WHERE a.merge_from IS NOT NULL 
								 		AND a.regpid = b.regpid
										AND a.merge_from = c.regpid
										AND b.current_dept_nr = d.did
										AND c.current_dept_nr = e.did
								 		AND a.regpid IN ( SELECT z.regpid
													    FROM regpatient z
													    WHERE z.no_reg IN ($vidMerge) )
								 LIMIT 1");
	if($cek_merge->fields['oldmerge']!='')
	{
		die("<script> alert('Tidak dapat melakukan Merge Bill karena sudah pernah dilakukan dari ".$cek_merge->fields['oldmerge'].". \\nUntuk melakukan merge bill, cancel dulu merge bill sebelumnya.');window.close(); </script>");
	}
	
	$sqC = "SELECT a.regpid
				   , (CASE WHEN a.is_inpatient=false THEN
						   b.name_short
					 ELSE
						 c.class_name
					 END) as dept
					, a.is_inpatient
			FROM regpatient a
				 LEFT JOIN department b ON b.did=a.current_dept_nr
				 LEFT JOIN (SELECT w.hbid, y.class_name
						   FROM hotel_bed w, hotel_room x, hotel_class y
						   WHERE w.hrid=x.hrid AND x.hcid=y.hcid) c
						   ON c.hbid=a.current_bed_nr
			WHERE a.regpid IN (
				  SELECT z.regpid
				  FROM regpatient z
				  WHERE z.no_reg IN ($vidMerge)
				  )";
	#if($_SESSION['userdata']->pid==2) echo '<pre>'.$sqC.'</pre>';
	$rC = $base->dbQuery($sqC);
	
	$cek_inap = $base->dbgetone("SELECT count(regpid) FROM regpatient z WHERE no_reg IN ($vidMerge) AND is_inpatient = 't' ");
	
	if(!$rC->EOF) while(!$rC->EOF) {
		$tpl->assignDynamic('row', array(
			'cek'		=>	'cekDept',
			'cekID'		=>	$rC->fields['regpid'],
			'cekName'	=>	$rC->fields['dept'],
			'CHKDIS'	=>  ($cek_inap > 0) ? (($rC->fields['is_inpatient'] == 'f') ? 'disabled="disabled"' : 'checked="checked"') : '',
		));
		
		$tpl->parseConcatDynamic('row');
		$rC->moveNext();
	}
	
	$confirm = $base->getLang('Pilih department sebagai registrasi yang akan dipakai.');
	
	$tpl->assign(array(
		'idMerge'		=>	$idMerge,
		'idDept'		=>	'',
		'mergeBillConfirmAct'	=>	'mergeBillConfirm',
		'Confirm'		=>	$confirm,
		'Perusahaan'	=>	$base->getLang('Departemen'),
		'SUBMIT'		=>	$base->getLang('Simpan'),
		'Tutup'			=>	$base->getLang('Tutup'),
		'TUTUPKUNJUNGANLAIN'	=> $base->getLang('Tutup kunjungan yang bukan tujuan merge (Hanya untuk Rawat Jalan).'),
		'from' => $this->get_var('from', '', 'txt'),
		'sid'			=>	MYSID
	));
	
	$this->tpl = $tpl;
  }
		  
  function sub_mergeBillConfirm($base)/*{{{*/
  {  	  		
  	//$base->db->debug = true;
  
  $idMerge = $this->get_var('idMerge');
	$vidMerge = trim($idMerge, ',');
	$vidMerge = explode(',', $vidMerge);
	$vidMerge = "'".implode("','", $vidMerge)."'";
	$cekDept = $this->get_var('cekDept');
	
	$close_other = $this->get_var('close_other');
	
	if(empty($cekDept)) {
		die('<script language="javascript">
				alert(\''.$base->getLang('Harap pilih departemen yang mau dipakai untuk gabungan registrasinya.').'\');
				window.location.replace(\'?mod=merge_bill&cmd=mergeDepartmentBillConfirm&idMerge='.$idMerge.'&'.MYSID.'\');
			</script>');
	}

	// START : Pengecekan notes patient
        // cek apakah ada catatan penting (note_patient) yang masih aktif pada registrasi yang mau di-merge
        $cek_notes = $base->dbquery("SELECT b.no_reg, a.description
                                                                 FROM note_patient a, regpatient b
                                                                 WHERE a.regpid = b.regpid
                                                                           AND a.is_closed IS NOT TRUE
                                                                           AND b.no_reg IN ($vidMerge) AND b.regpid NOT IN ($cekDept)
                                                                 ORDER BY a.note_date DESC");
        if ($cek_notes->RecordCount() > 0)
        {
                $alert_message = "Tidak dapat melakukan Merge Bill karena ditemukan catatan penting yang belum diselesaikan:\\n\\n";

                while (!$cek_notes->EOF) {
                        $no_reg = $cek_notes->fields['no_reg'];
                        // Bersihkan teks description dari karakter yang merusak JavaScript
                        $notes_desc = str_replace(array("\r","\n","'"), array(' ',' ',"\\'"), $cek_notes->fields['description']);

                        // Format per baris: [No. Reg] - Isi Catatan
                        $alert_message .= "- [No. Reg ".$no_reg."]: ".$notes_desc."\\n";

                        $cek_notes->MoveNext();
                }

                $alert_message .= "\\nSelesaikan atau tutup catatan tersebut terlebih dahulu sebelum melakukan merge bill.";

                die("<script> alert('".$alert_message."'); window.close(); </script>");
        }

        // END : Pengecekan notes patient
	
	# Cek apakah ada bill yang sudah dibuat	
	$this->_cekMerge($base, $vidMerge, $cekDept, $idMerge);
	
	$tpl = $base->_get_tpl('kasir_mergeBillConfirmTarif.html');	
	$tpl->defineDynamicBlock('row');
	
	$sqC = "SELECT a.fgid, coalesce(a.ifirm_id,0) as ifirm_id, b.ifirm_name, a.regpid, a.no_reg
			FROM regpatient a
				 LEFT JOIN insurance_firm b ON b.ifirm_id=a.ifirm_id
			WHERE a.regpid IN (
				  SELECT z.regpid
				  FROM regpatient z
				  WHERE z.no_reg IN ($vidMerge))";				  
	$rC = $base->dbQuery($sqC);
	if(!$rC->EOF) while(!$rC->EOF) {
		$tpl->assignDynamic('row', array(
			'cek'		=>	'cekTipe',
			'cekID'		=>	$rC->fields['ifirm_id'],
			'cekName'	=>	($rC->fields['ifirm_id']) ? $rC->fields['ifirm_name'] : $base->getLang('Standar'),
		));
		
		$tpl->parseConcatDynamic('row');
		$rC->moveNext();
	}
	
	$confirm = $base->getLang('Pilih tipe tarif yang akan digunakan sebagai tagihan ke pasien.');
	$tpl->assign(array(
		'idMerge'				=>	$idMerge,
		'idDept'		=>	$cekDept,
		'mergeBillConfirmAct'	=>	'mergeBillConfirmAct',
		'Confirm'		=>	$confirm,
		'Perusahaan'	=>	$base->getLang('Departemen'),
		'SUBMIT'		=>	$base->getLang('Simpan'),
		'Tutup'			=>	$base->getLang('Tutup'),
		'VIEWCLOSEREG'	=> 'none',
		'from' => $this->get_var('from', '', 'txt'),
		'sid'			=>	MYSID
	));	
	
	$this->tpl = $tpl;    
  }/*}}}*/
  
  # Cek apakah ada bill yang sudah dibuat dan
  # Cek apakah group tarif yang berbeda 
  // sekarang sudah bisa merge bill walaupun sudah di buat bill
  function _cekMerge($base, $idMerge, $cek, $idMerge_orig) {  	
  
	$close_other = $this->get_var('close_other');
	
	$sqC = "SELECT --COUNT(a.bpid) as countBPID, 
					a.regpid 
			FROM bill_patient_row a 
			WHERE a.regpid IN (SELECT a.regpid FROM regpatient a WHERE a.no_reg IN ($idMerge)) 
			GROUP BY a.regpid";
	$rC = $base->dbQuery($sqC);
	$bpidRegpid = $vfgid = '';
	$countBedaFGID = 0;
	if(!$rC->EOF) while(!$rC->EOF) {
		
		// sekarang sudah bisa merge bill walaupun sudah di buat bill
		//if($rC->fields['countbpid'] > 0) {
		//	$bpidNoReg = $this->get_admit_id($rC->fields['regpid']);			
		//	break;
		//}
		
		$sqdC = "SELECT a.fgid FROM regpatient a WHERE a.regpid=".$rC->fields['regpid'];
		$fgid = $base->dbGetOne($sqdC);		
		
		$sqdC = "SELECT a.ifirm_id FROM regpatient a WHERE a.regpid=".$rC->fields['regpid'];
		$ifirm_id = $base->dbGetOne($sqdC);		
		
		//echo 'test'.$fgid;		
		
		if($fgid<>$vfgid) {
			$countBedaFGID++;
		}
		
		$vfgid = $fgid;				
		#echo $vfgid . ' :: ' . $fgid.':: '. $sqdC .'<br>';
		$rC->moveNext();
	}

	//die('test'.$countBedaFGID);

	// udah ngga dipake.... walaupun sudah ada bill, merge aja sisanya yang belum di simpan bill
	/*if($bpidNoReg) {
		die('<script language="javascript">
				alert(\''.$base->getLang('Bill ada yang sudah dibuat yaitu No. Reg: ' . $bpidNoReg).', apabila ingin digabungkan terlebih dahulu lakukan pembatalan bill.\');
				window.opener.location.reload();
				window.close();
			</script>');
	}*/
	
	if($countBedaFGID < 2) {
		die('<script language="javascript">
				window.location.replace(\'?mod=merge_bill&cmd=mergeBillConfirmAct&close_other='.$close_other.'&idMerge='.$idMerge_orig.'&idDept='.$cek.'&cekTipe='.$ifirm_id.'&from='.$this->get_var('from', '', 'txt').'&'.MYSID.'\');
			</script>');
	}
	
  }
  
  function sub_mergeBillConfirmAct($base)
  {
 	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	#myprint_r($_POST);

  $idMerge = $this->get_var('idMerge');
	$vidMerge = trim($idMerge, ',');
	$vidMerge = explode(',', $vidMerge);
	$vidMerge = "'".implode("','", $vidMerge)."'";
	$idDept = $this->get_var('idDept');
	$cekTipe = $this->get_var('cekTipe',0); # asalny fgid diganti jadi ifirm_id
	
	$cekFGID = $base->dbGetOne("select fgid from insurance_firm where ifirm_id=$cekTipe");
	if(empty($cekFGID)) 
	{
		$cekFGID = $cekTipe==0 ? 1 : $cekFGID;
	}	
	
	$close_other = $this->get_var('close_other'); 
		
	if(empty($cekFGID)) {
		die('<script language="javascript">
				alert(\''.$base->getLang('Harap pilih tipe tarif perusahaan yang mau dipakai untuk gabungan registrasinya.').'\');
				window.location.replace(\'?mod=merge_bill&cmd=mergeBillConfirm&cekDept='.$idDept.'&idMerge='.$idMerge.'&from'.$this->get_var('from', '', 'txt').'&'.MYSID.'\');
			</script>');
	}
		
	//$base->db->debug = true; # DEBUG
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();	
	$ok = true;
	
	// CEK INS_PAY_TYPE nya tujuan, yang di rubah harus juga sama	
	if($cekTipe > 0)
		$cektipeins = $base->dbgetone("SELECT MAX(a.ins_pay_type) FROM regpatient a WHERE a.no_reg IN ($vidMerge) AND a.ifirm_id = ".$cekTipe);	
	else
		$cektipeins = 0;
		
	//die($cektipeins);
	
	# PENYELARASAN TARIF 
	$sql = "SELECT a.fgid, a.ifirm_id, a.regpid, a.no_reg, a.is_inpatient, a.current_dept_nr
			FROM regpatient a
			WHERE a.regpid IN (
				  SELECT z.regpid
				  FROM regpatient z
				  WHERE z.no_reg IN ($vidMerge))";
	$rs = $base->dbQuery($sql);

	$allRajal = false;
	$jumRajal = 0;
	while(!$rs->EOF){
		if($rs->fields['is_inpatient'] != 't' && $rs->fields['current_dept_nr'] != 18) $jumRajal++;
		$rs->moveNext();
	}
	if($jumRajal == $rs->recordCount()) $allRajal = true;
	$rs->moveFirst();

	if(!$rs->EOF) while(!$rs->EOF) {
		# TARIF dirubah sesuai dengan tarif tipe yang dipilih
		if($rs->fields['fgid']<>$cekFGID) 
		{
			if(empty($cekTipe) || $cekTipe=='' || $cekTipe==0) $ifirm_id = 'null';			
			else $ifirm_id = $cekTipe;
			$fgid = $cekFGID;
						
			# update tarif tagihan
			loadClass('modules.person.patient');
			$x = new patient($base);			
						 
			$sqd_info = "SELECT a.pid, a.is_inpatient,a.ifirm_id,a.ins_pay_type, a.req_hcid, a.current_bed_nr, 
								(SELECT b.fgid FROM insurance_firm b WHERE b.ifirm_id = a.ifirm_id) as fgid
						 FROM regpatient  a
						 WHERE a.regpid=".$rs->fields['regpid'];
			$rd_info = $base->dbQuery($sqd_info);
					
			//echo 'test joko 1 : '.$rd_info->fields['ifirm_id'];

			$add_adm_rajal = "";
			if($allRajal == true){
				# tid: 212051: selain IGD dan Ranap, adm gak perlu di merge
				$add_adm_rajal = " AND bphid NOT IN (1)";
			}

			$sqd = "SELECT bprid, bphid, bill_id, numcount, regpid, doctor_id, input_date, periode_id
					FROM bill_patient_row 
					WHERE bpid IS NULL AND bphid NOT IN (16,40) AND regpid=".$rs->fields['regpid']."$add_adm_rajal ORDER BY bphid";
			$rd = $base->dbQuery($sqd);
			$i = 0;			
			if(!$rd->EOF) while(!$rd->EOF) {				
				$this->P['ifirm_id'] = $ifirm_id;			
		
				$sqlu = $x->_updatePerubahanTarif($base, $rd, $rd_info, $ifirm_id);
				if($sqlu) {
					if($ok) $ok = $base->dbQuery($sqlu);
					else break;
				}
				
				$rd->moveNext();
			}			
			
			//echo 'test joko : '.$rd_info->fields['ifirm_id'];
			
			# UNTUK APOTEK
			$x->_updatePerubahanTarifApotek($base, $rd_info, $rs->fields['regpid'], $ok, $ifirm_id);
	
			# UNTUK RETUR----------------------------------------------------------
			$rs_retur = $base->dbquery("SELECT a.bprid,
											   a.numcount as numcount_retur,
											   a.amount as amount_retur,
											   b.numcount,
											   b.is_dijamin,
											   coalesce(b.amount,0) as amount,
											   coalesce(b.discount,0) as discount,
											   coalesce(b.potongan,0) as potongan
										FROM bill_patient_row a,
											 bill_patient_row b
										WHERE a.regpid = ".$rs->fields['regpid']." AND
											  a.retur_bprid = b.bprid AND
											  a.retur_bprid IS NOT NULL AND
											  a.bpid IS NULL");
											  
			while(!$rs_retur->EOF)
			{
				$rs_retur->fields['numcount'] = ($rs_retur->fields['numcount']==0) ? 1: $rs_retur->fields['numcount'];
			
				$harga_satuan = ($rs_retur->fields['amount'] + $rs_retur->fields['potongan'] + $rs_retur->fields['discount']) / $rs_retur->fields['numcount'];	
				
				$retur = $harga_satuan * $rs_retur->fields['numcount_retur'];
								
				$sqlu = "UPDATE bill_patient_row 
						 SET amount = ".$retur.",real_amount = ".$retur.",
							 sales_rs = ".$retur.",sales_rs_orig = ".$retur.", 
							 potongan = 0, discount = 0, bill_type = 'n',
							 is_dijamin = '".$rs_retur->fields['is_dijamin']."' 
							 , is_fix = NULL
						 WHERE bprid = ".$rs_retur->fields['bprid'];
				if($ok) $ok = $base->dbQuery($sqlu);
				else break;
				
				$rs_retur->moveNext();
			}
			# UNTUK RETUR----------------------------------------------------------------
			
			
			$sqlu = "UPDATE regpatient SET ifirm_id=$ifirm_id, fgid=$fgid, ins_pay_type = $cektipeins WHERE regpid=".$rs->fields['regpid'];
			if($ok) $ok = $base->dbQuery($sqlu);
			
		} # end: TARIF dirubah sesuai dengan tarif tipe yang dipilih
		
		// kalau dari umum ke penjamin atau dari penjamin ke umum dan penjamin group tarifnya standard yang di update cuma is_fix nya
		if($rs->fields['fgid']<>$cekFGID && (($cekTipe>0 && $rs->fields['ifirm_id']<1) || ($cekTipe<1 && $rs->fields['ifirm_id']>0)))
		{
			$sqlu = "UPDATE bill_patient_row 
					 SET is_fix = NULL
					 WHERE bpid IS NULL AND regpid = ".$rs->fields['regpid']."$add_adm_rajal";
			if($ok) $ok = $base->dbQuery($sqlu);
			else break;			
		}
							
		$rs->moveNext();
	}

	// FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] START
	// Pastikan coorperate_id (TPA) dari registrasi sumber (Rajal/Penunjang Medis) tidak hilang
	// setelah di-merge ke registrasi target (Ranap), jika target belum punya coorperate_id sendiri
	$cek_coorperate_target = $base->dbGetOne("SELECT coorperate_id FROM regpatient WHERE regpid=".$idDept);
	if (empty($cek_coorperate_target))
	{
		$coorperate_sumber = $base->dbGetOne("SELECT coorperate_id
				FROM regpatient
				WHERE regpid IN (SELECT z.regpid FROM regpatient z WHERE z.no_reg IN ($vidMerge))
					AND regpid NOT IN ($idDept)
					AND coorperate_id IS NOT NULL
				LIMIT 1");
		if (!empty($coorperate_sumber))
		{
			$sqlu = "UPDATE regpatient SET coorperate_id=".$coorperate_sumber." WHERE regpid=".$idDept;
			if($ok) $ok = $base->dbQuery($sqlu);
		}
	}
	// FT-226854-Melakukan_penyesuaian_terhadap_TPA_atas_beberapa_kondisi[AI] END

	# update merge tagihan
	$sql = "SELECT a.regpid
			FROM regpatient a
				 LEFT JOIN insurance_firm b ON b.ifirm_id=a.ifirm_id
			WHERE a.regpid IN (
				  SELECT z.regpid
				  FROM regpatient z
				  WHERE z.no_reg IN ($vidMerge)) AND a.regpid NOT IN ($idDept)";
	$rs = $base->dbQuery($sql);
	if(!$rs->EOF) while(!$rs->EOF) {

		if($rs->fields['regpid']){
		$cek_ifirm = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$rs->fields['regpid']);
		if($cek_ifirm){
			$cek_upj = $base->dbGetOne("SELECT x.confirm_pid FROM (SELECT bb.regpid, bb.pid, bb.no_reg, bb.reg_date, cc.name_real, dd.ifirm_name,
bb.is_inpatient, ee.class_name, ff.name_short AS dept_name,
--MAX(COALESCE(gg.confirm_pid, 0)) AS confirm_pid,
MAX(COALESCE((CASE WHEN aa.did = 46 THEN aa.bill_id  WHEN aa.did = 81 AND aa.bill_id = -1 THEN aa.bill_id ELSE gg.confirm_pid END), 0)) as confirm_pid,
bb.no_sep
FROM (
SELECT a.regpid, 15 AS did, a.order_date AS tgl_tindakan, b.lodid AS bill_id
FROM laboratory_order_chem a
LEFT JOIN laboratory_order_chem_detail b ON a.locid = b.locid
WHERE a.regpid = ".$rs->fields['regpid']."
AND b.is_bill IS TRUE


UNION ALL

SELECT a.regpid, 16 AS did, a.tgl_order AS tgl_tindakan, b.roid AS bill_id
FROM radiologi_order_mst a
LEFT JOIN radiologi_order b ON a.romid = b.romid
WHERE a.regpid = ".$rs->fields['regpid']."

UNION ALL

SELECT a.regpid, 23 AS did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
FROM rehab_medik_tindakan_list a
WHERE a.regpid = ".$rs->fields['regpid']."

UNION ALL

SELECT a.regpid, 81 AS did, a.tgl_tindakan AS tgl_tindakan, (CASE WHEN b.is_inpatient IS TRUE THEN (CASE WHEN a.is_verif_upj IS TRUE THEN -1 ELSE a.ptid END) ELSE -1 END) bill_id --a.ptid AS bill_id
FROM hemodialisa_tindakan_list a
JOIN regpatient b ON (a.regpid = b.regpid)
WHERE a.regpid = ".$rs->fields['regpid']."

UNION ALL

SELECT a.regpid, a.did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
FROM patient_tindakan a
WHERE a.regpid = ".$rs->fields['regpid']."
AND a.did IN (SELECT did FROM department WHERE dept_type = '1' AND is_dept_list = '3')

UNION ALL								

SELECT a.regpid , 46 as did , a.tgl_order as tgl_tindakan, (CASE WHEN a.is_verif IS TRUE THEN 1 ELSE 0 END) as bill_id
FROM bank_darah_order a
WHERE a.regpid = ".$rs->fields['regpid']."
	
) aa
LEFT JOIN bill_patient_row gg ON aa.bill_id = gg.bill_id AND gg.bphid = (CASE WHEN aa.did = 15 THEN 4
                                                WHEN aa.did = 16 THEN 5
                                                WHEN aa.did = 23 THEN 48
                                                WHEN aa.did = 81 THEN 42
                                                ELSE 3
                                            END)
JOIN regpatient bb ON bb.regpid = aa.regpid
LEFT JOIN vhotel_allbed ee ON bb.current_bed_nr = ee.hbid
JOIN department ff ON ff.did = bb.current_dept_nr
JOIN person cc ON cc.pid = bb.pid
JOIN insurance_firm dd ON dd.ifirm_id = bb.ifirm_id
WHERE gg.bpid IS NULL AND bb.ifirm_id IS NOT NULL AND bb.current_dept_nr NOT IN (27)
AND bb.is_discharged IS NOT TRUE AND COALESCE(bb.bill_status, 0) = 0
AND bb.ifirm_id IS NOT NULL
GROUP BY bb.regpid, bb.pid, bb.no_reg, bb.reg_date, cc.name_real, dd.ifirm_name,
bb.is_inpatient, ee.class_name, ff.name_short,bb.no_sep
ORDER BY bb.reg_date  ) x ORDER BY x.confirm_pid = 0 DESC");
		if($cek_upj){
		if($cek_upj!='' && $cek_upj == 0){	
			$base->db->RollbackTrans();
			die('gagal');
			die("<script>alert('Merge Gagal, Ada penunjang yang belum di appove oleh UPJ atau Bagian Kasir , Silahkan hubungi bagian terkait');window.close();</script>");
		}
		}
}
		}

		$add_adm_rajal = "";
               	if($allRajal == true){
			# tid: 212051: selain IGD dan Ranap, adm gak perlu di merge
                    	$add_adm_rajal = " AND bphid NOT IN (1)";
              	}
		// BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] START
		// catat riwayat merge per item sebelum regpid berubah, trigger fau_komponen_tarif membaca asal paling awal dari sini (PPN obat)
		$sqli = "INSERT INTO bill_patient_row_merge (bprid, regpid_asal, regpid_tujuan, create_id, create_time)
				SELECT bprid, regpid, $idDept, ".$_SESSION['userdata']->pid.", NOW()
				FROM bill_patient_row
				WHERE bpid IS NULL AND regpid=".$rs->fields['regpid']."$add_adm_rajal";
		if($ok) $ok = $base->dbQuery($sqli);
		// BG-245873-TC105635-merge_bill_jika_lebih_dari_2x[AI] END

		$sqlu = "UPDATE bill_patient_row
			SET regpid=$idDept, from_regpid=".$rs->fields['regpid']." 
				,user_merge=".$_SESSION['userdata']->pid." 
				,time_merge='NOW()' 
			WHERE bpid IS NULL AND regpid=".$rs->fields['regpid']."$add_adm_rajal";
		if($ok) $ok = $base->dbQuery($sqlu);

		$ifirm_bpjs_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_obat'");
                if($ifirm_bpjs_obat){
                        $sqlu = "UPDATE regpatient_insurance SET regpid = $idDept WHERE regpid=".$rs->fields['regpid']." AND ifirm_id = $ifirm_bpjs_obat";
                        if($ok) $ok = $base->dbQuery($sqlu);
                }

		# tid: 212051
		# hapus dan backup bill adm nya
		if($allRajal == true){
			$login_id = $_SESSION['userdata']->pid;
			$backup_id = $myid = rand(1000000,9999999); // nyapain dengan yang di classes/modules/kasir/view_bill/view_bill.inc.php hehe
			$backup_time = date('Y-m-d H:i:s');
			$sqli = "INSERT INTO bill_patient_row_backup2 SELECT $login_id,$backup_id,'$backup_time', * FROM bill_patient_row WHERE bphid = 1 AND regpid = ".$rs->fields['regpid'];
			if($ok) $ok = $base->dbQuery($sqli);

			$sqld = "DELETE FROM bill_patient_row WHERE bphid = 1 AND regpid = " . $rs->fields['regpid'];
			if($ok) $ok = $base->dbQuery($sqld);
		}
		
		/*$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_discharge_from_merge_bill' ");
		if($cek == 't')
		{	
			$sqlu = "UPDATE regpatient SET is_discharged='t', discharge_date=now() WHERE regpid=".$rs->fields['regpid'];
			if($ok) $ok = $base->dbQuery($sqlu);
		}*/
		
		$rs->moveNext();
	}

	// jika $close_other =='yes', keluarkan pasien
	if ($close_other == 'yes')
	{
		$sql1 = "UPDATE regpatient
				SET is_discharged = (CASE WHEN is_discharged = 'f' THEN 't' ELSE is_discharged END),
					discharge_date = (CASE WHEN discharge_date IS NULL THEN NOW() ELSE discharge_date END),
					modify_id = '{$_SESSION['userdata']->pid}',
					discharge_by = (CASE WHEN discharge_by IS NULL THEN '{$_SESSION['userdata']->pid}' ELSE discharge_by END),
					is_in_dept = 'f',
					reg_status = (CASE WHEN reg_status IS NULL THEN 'normal' ELSE reg_status END)
				WHERE no_reg IN ($vidMerge) AND regpid NOT IN ($idDept)
					AND is_inpatient = 'f'";
		$ok = $base->dbQuery($sql1);
	}

	if(!$ok || $base->db->debug) {
		$base->db->RollbackTrans();
		die('ERROR!!!');
		$error = 'ERROR!!!';
	} else {
		$base->db->CommitTrans();
		$error = $base->getLang('Merge Billing telah selesai di proses.');
	}
	$base->kcfg['soft_error'] = false;

	if ($this->get_var('from', '', 'txt') == 'view_bill') {
		$die_act = 'window.opener.window.opener.location.reload();window.opener.close();window.close();';
	} else {
		$die_act = 'window.opener.location.reload();window.close();';
	}
	
  	die('<script language="javascript">
			alert(\''.$error.'\');
			'.$die_act.'
		</script>');
  }
}
?>
