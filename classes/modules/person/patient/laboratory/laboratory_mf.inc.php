<?php
/**
  * @author Jaya <jaya_wm@jtk.polban.ac.id>
  * Edited By : Rio R <rio@terakorp.com>
  * last: Thu Jan 15 19:08:42 WIT 2004 
  * Edited By Shandy Rizal 
  * Last Edited : 29 Januari 2004
*/
loadClass('dateparse');
class Laboratory extends Patient
{
  var $modname = 'Laboratorium';
	
	/*--------------Laboratorium detail Inap------*/
	
	function sub_lab_detail_inap_soap_oupatient($base)/*{{{*/
	{
	
		//$base->db->debug = true;
	
		$tpl=$base->_get_tpl('laboratory_inap_soap_rajal.html');
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$c_vr=$this->get_var('c_vr');
		$all=$this->get_var('all');
		$vpilihan=$this->get_var('vpilih');
		
		$vlocid = $this->get_var('vlocid');
		
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid) 
		if($regpid==0 || $regpid=='')
		{
			die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
		}
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Laboratorium'),
					'Pilih'		=>	$base->getLang('Pilih'),
					'NO_REG'		=>	$base->getLang('No Registrasi'),
					'DR_PERUJUK'		=>	$base->getLang('Perujuk'),
					'ORDER_DATE'	=>	$base->getLang('Tgl Order'),
					'HASIL'			=>	$base->getLang('Hasil Lab'),
					'PARAM'			=> $base->getLang('Parameter'),
					'NOORDER'		=> $base->getLang('No Order'),
					'REGPID'			=>	$regpid,
					'PID'			=> $pid,
					'VALL'		=> $all,
					'SUBMIT'		=> $base->getLang('Bandingkan Hasil'),
					'SID'                   => MYSID,
					));
			$d = new DateParse;
			
		if($vlocid!='')
		{	
			$sql_ckecked = ",(CASE WHEN a.locid IN (".$vlocid.") THEN
														TRUE
											 ELSE
														FALSE
											 END) as is_checked ";	
		}
			
		$sql_less = "SELECT a.*,b.name_real".$sql_ckecked." FROM laboratory_order_chem a LEFT JOIN person b ON a.doctor_id=b.pid WHERE 1=1 
								AND (regpid='$regpid') 
								ORDER BY order_date";
		$sql_all = "SELECT a.*,b.name_real".$sql_ckecked." FROM laboratory_order_chem a LEFT JOIN person b ON a.doctor_id=b.pid WHERE 1=1
                        AND regpid IN (SELECT regpid FROM regpatient WHERE pid=$pid)
                        ORDER BY order_date";
		//kondisi untuk menu list hasil lab
		
		//kalo perbandingan hasil link nya di ganti
		if($this->get_var('result')=='yes')		
		{
			$vlink_mod = "laboratory_compare_result&result=yes&vlocid=0";
		}
		else
		{
			$vlink_mod = "laboratory_detail_inap_soap";
		}
		
		if($all) 
		{
			$sql = $sql_all;
			$link = $base->getLang('Lihat hanya registrasi ini');
			$vlink = "?mod=".$vlink_mod."&pid={$pid}&regpid={$regpid}&".MYSID;
		}
		else 
		{
			$sql = $sql_less;
			$link = $base->getLang('Lihat semua arsip hasil');
			$vlink = "?mod=".$vlink_mod."&pid={$pid}&regpid={$regpid}&all=1&".MYSID;
		}
		
		$tpl->assign(array(
			'LINK'	=>	$link,
			'VLINK'	=>	$vlink,
		));
		
		$rs1 = $base->dbquery($sql);
				
		if ($rs1->EOF && $has_row == false)
		{
			$tpl->assign(array(
				'row1'	=>	'',
				'KET'	=>	$base->getLang('Data Masih Kosong'),
					));
		}
		else
		{
			$tpl->assign('KET','');
		}
		while (!$rs1->EOF)
		{
		
			if($rs1->fields['is_valid']=='f')
			{
				$fungsi = '&nbsp;&nbsp;<a title="'.$base->getLang('Hapus lab order').'" href="?mod=laboratory_list_order_delete&temp_soap_out=1&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onclick="return window.confirm(\''.$base->getLang('Hapus order ini').' ?\')"><img src="images/cancel_admission.gif" border="0"></a>';
				$note=$base->getLang('Belum dikonfirmasi');		
			}
			else
			{
				if ($rs1->fields['finish_date'])
				{
					$fungsi='';
					$note = "<input type=\"button\" class=\"buttons\" value=\"View Result\" onClick=\"NewWindow('print.php?mod=laboratory_list_order_search_detail&vo=1&locid={$rs1->fields['locid']}&pid={$pid}&regpid={$regpid}&".MYSID."','print',850,650,'yes')\">";
						'</a>';
		 		}
				else
				{
					$note='';
					// Edited Version (by Rio)
					$fungsi=$base->getLang('Belum ada hasil laboratorium');				
				}
			}		
			
				//sql list test
			$sql = "SELECT b.lpname FROM laboratory_order_chem_detail a,laboratory_param b
							WHERE (a.lpid=b.lpid AND a.locid={$rs1->fields['locid']} AND a.lpid_parent IS NULL)
							ORDER BY a.lpid";
			$rs2 = $base->dbquery($sql);
			$group_id = $rs2->fields['lpgid'];
			$list_test = '';
			while (!$rs2->EOF)
			{
				//RIOOOO
				$list_test .= '&nbsp; - '.$rs2->fields['lpname'].'<br>';
				$rs2->moveNext();
			}
		
			if($vpilihan[$rs1->fields['locid']]=='true' || $rs1->fields['is_checked']=='t')
				$check = " checked ";
			else
				$check = "";
		
			$vpilih ='<input type="checkbox" name="vpilih['.$rs1->fields['locid'].']" id="vpilih['.$rs1->fields['locid'].']" value="'.$rs1->fields['locid'].'" '.$check.'/>';		
			
			$pilihan .= "&vpilih[".$rs1->fields['locid']."]='+document.getElementById('vpilih[".$rs1->fields['locid']."]').checked+'";
				
			$tpl->assignDynamic('row1',array(
											'VPILIH'	=>	$vpilih,
											'VLAB_ID'	=>	$rs1->fields['locid'],
											'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs1->fields['order_date']),
											'VNOTE'	=>	$note,
											'VNO_REG'	=>	$this->get_admit_id($rs1->fields['regpid']),
											'VFUNGSI'	=>	$fungsi,
											'VDR_PERUJUK' => $rs1->fields['name_real'],
											'VPARAM' => $list_test
											));
											
			$tpl->parseConcatDynamic('row1');
			$rs1->moveNext();
		}
		
		if($this->get_var('result') == 'yes')
			$dispnone = 'none';
		else
			$dispnone = '';
		
		$tpl->assign(array(
				'DISPNONE'	=>	$dispnone,
				'PILIHAN'	=>	$pilihan,
		));
		
		$this->tpl = $tpl;
	
	}/*}}}*/
	
	function sub_lab_detail_inap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lab_inap.html');
		
#$base->db->debug=true;  // SENIN 20 AGUSTUS
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$c_vr=$this->get_var('c_vr');
		
		$ref_array = explode("/",$HTTP_REFERER);
		
		
		$site = $ref_array[2]; 
		
		//header ("Location: http://".$site."/");

	//sql info	
		$sql = "SELECT a.regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,b.photo,
		(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
		(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
		(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
		,a.is_inpatient,a.paket_id
		FROM regpatient a,person b 
		WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		
		//definisi paket
		$paket_id = $rs->fields['paket_id'];
		
		$paket_name='NO Package';
		if ($paket_id > 0 )
		{
			$sql="select paket_name from paket_list where paket_id = $paket_id";
			$paket_name = $base->dbGetOne($sql);
		}		
		
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Laboratorium'),
					'NO_REG'		=>	$base->getLang('No Registrasi'),
					'NO_RM'			=>	$base->getLang('No. Rekam Medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'		=>	$base->getLang('Dokter Pemeriksa'),
					'KODE_LAB'		=>	$base->getLang('No Order'),
					'ORDER_DATE'	=>	$base->getLang('Tgl Order'),
					'PHOTO'			=>	$this->show_person_photo($pid,$rs->fields['photo'],"100","120"),
					'HASIL'			=>	$base->getLang('Hasil Lab'),
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$rs->fields['gelar'].".".$rs->fields['nama_dokter'].".".$rs->fields['gelar2'],
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? ''.$base->getLang('Rawat Jalan').'':''.$base->getLang('Rawat Inap').'',
					'TIPE_PAKET'			=>	$paket_name,
					'PARAM'			=> $base->getLang('Parameter'),
					));
		
		//sql utk. assign row
		$sql = "SELECT did FROM department WHERE dept_code='lab'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		//$sql = "SELECT * FROM lab_order_chem WHERE (regpid='$regpid') and is_valid='t' ORDER BY locid";
		$sql = "SELECT * FROM lab_order_chem WHERE (regpid='$regpid')   ORDER BY locid";
		$rs1 = $base->dbquery($sql);
		if ($rs1->EOF)
		{
			$tpl->assign(array(
								'row1'	=>	'',
								'KET'	=>	$base->getLang('Data Masih Kosong'),
								
								));
		}
		else
		{
			$tpl->assign('KET','');
			$d = new DateParse;
			
		}
		
		while (!$rs1->EOF)
		{
	
			if($rs1->fields['is_valid']=='f')
			{
				$fungsi .= '&nbsp;&nbsp;<a title="'.$base->getLang('Hapus lab order').'" href="?mod=laboratorium_list_order_delete&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onclick="return window.confirm(\''.$base->getLang('Hapus order ini').' ?\')"><img src="images/cancel_admission.gif" border="0"></a>';
				$note=$base->getLang('Belum dikonfirmasi');		
			}
			else
			{
				if ($rs1->fields['finish_date'])
				{
					$fungsi='';
					$note  ='<a href="?mod=list_lab_detailinap&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.
							'</a>';
					/*
					$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=radiologi_cancel&c_vr=1&romid='.$romid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'600\',\'400\',\'yes\');">';
						*/
				}
				else
				{
					$note='';
					// Original Soundtrek version
					// OYEEEEEEEEEEEEEEEEEEEEEEE...............!
					//$fungsi='<a href="?mod=lab_inap_edit&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.SID.'"><img src="images/icon/waiting.gif" width="16" height="16" align="absmiddle" border=0 alt="Assign Tes Laboratorium!"></a>';
					// Edited Version (by Rio)
					$fungsi=$base->getLang('Belum ada hasil laboratorium');				
				}
			}		
			
		//sql list test
		//$base->db->debug=true;
		$sql = "SELECT  c.lpname FROM lab_order_chem_detail a,lab_test_param b,lab_param c,lab_paramgroup d WHERE (a.ltpid=b.ltpid AND b.lpid=c.lpid AND a.locid=".$rs1->fields['locid']." AND b.lpgid=d.lpgid) ORDER BY d.lpgid";
		$rs2 = $base->dbquery($sql);
		$group_id = $rs2->fields['lpgid'];
		$list_test  = '';
		while (!$rs2->EOF)
		{
			$list_test .= '&nbsp;&nbsp;&nbsp; - '.$rs2->fields['lpname'].'<br>';
 			$rs2->moveNext();
		}
			
			if($rs1->fields['status']=='on') $cito = '<font color="red"><b>[ CITO ]</b></font>';
			else $cito = '';
			
			$tpl->assignDynamic('row1',array(
											'VLAB_ID'	=>	$this->get_admit_id($rs1->fields['locid']),
											'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs1->fields['order_date']).' '.$cito,
											'VNOTE'	=>	$note ,
											'VFUNGSI'	=>	$fungsi,
											'VPARAM' => $list_test
											));
			$tpl->parseConcatDynamic('row1');
			$rs1->moveNext();
			
		}//$base->db->debug=false;
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_lab_detail_inap_new($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lab_inap_soap_new.html');
		
		//$base->db->debug=true;  // SENIN 20 AGUSTUS
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$c_vr=$this->get_var('c_vr');
		
		$ref_array = explode("/",$HTTP_REFERER); 
		$site = $ref_array[2]; 
		//header ("Location: http://".$site."/");

	//sql info	
		$sql = "SELECT a.regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
		(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
		(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
		(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
		,a.is_inpatient
		FROM regpatient a,person b 
		WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Laboratorium'),
					'NO_REG'		=>	$base->getLang('No Registrasi'),
					'NO_RM'			=>	$base->getLang('No. Rekam Medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'		=>	$base->getLang('Dokter Pemeriksa'),
					'KODE_LAB'		=>	$base->getLang('No Order'),
					'ORDER_DATE'	=>	$base->getLang('Tgl Order'),
					'HASIL'			=>	$base->getLang('Hasil Lab'),
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$rs->fields['gelar'].".".$rs->fields['nama_dokter'].".".$rs->fields['gelar2'],
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? ''.$base->getLang('Rawat Jalan').'':''.$base->getLang('Rawat Inap').'',
					));
		
		//sql utk. assign row
		$sql = "SELECT did FROM department WHERE dept_code='lab'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		$sql = "SELECT * FROM lab_order_chem WHERE (regpid='$regpid') ORDER BY locid";
		$rs1 = $base->dbquery($sql);
		if ($rs1->EOF)
		{
			$tpl->assign(array(
								'row1'	=>	'',
								'KET'	=>	$base->getLang('Data Masih Kosong'),
								
								));
		}
		else
		{
			$tpl->assign('KET','');
			$d = new DateParse;
		}
		while (!$rs1->EOF)
		{
			if ($rs1->fields['finish_date'])
			{
				$fungsi='';
				$note  ='<a href="?mod=list_lab_detailinap&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.
						'</a>';
				
			}
			else
			{
				$note='';
				
				// Edited Version (by Rio)
				$fungsi=$base->getLang('Belum ada hasil laboratorium');				
			}
			if($rs1->fields['is_valid']=='f')
			{
				$fungsi .= '&nbsp;&nbsp;<a title="'.$base->getLang('Hapus lab order').'" href="?mod=laboratorium_list_order_delete&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'" onclick="return window.confirm(\''.$base->getLang('Hapus order ini').' ?\')"><img src="images/cancel_admission.gif" border="0"></a>';
			}			
		
		
			$tpl->assignDynamic('row1',array(
											'VLAB_ID'	=>	$this->get_admit_id($rs1->fields['locid']),
											'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs1->fields['order_date']),
											'VNOTE'	=>	$note,
											'VFUNGSI'	=>	$fungsi
											));
			$tpl->parseConcatDynamic('row1');
			$rs1->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	// =========================  SHORTCUT SOAP ============================== //
	function sub_lab_detail_inap_soap($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('lab_inap_soap.html');
	
		$tpl->defineDynamicBlock('rowshot');
		//$base->db->debug=true;
		$c_vr=1;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		//print $regpid . ' -- ' . $pid . '<br>';
		
		$sy = "SELECT * FROM lab_order_chem WHERE regpid=$regpid ORDER BY locid";
		$rs1 = $base->dbquery($sy);
		if ($rs1->EOF)
		{
			$tpl->assign(array(
				'rowshot'	=>	'',
				'KET_2'	=>	$base->getLang('Data Masih Kosong'),
					));
		}
		else
		{
			$tpl->assign('KET_2','');
			$d = new DateParse;
		}
		while (!$rs1->EOF)
		{
			$locid=$rs1->fields['locid'];
			
			if($rs1->fields['is_valid'] =='f')
			{
				$note=$base->getLang('Belum dikonfirmasi');		
				$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=laboratorium_list_order_delete&c_vr=1&locid='.$locid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'600\',\'400\',\'yes\');">';
				
			}	
			else
			{ 
				if ($rs1->fields['finish_date'])
				{
					$fungsi='';
					$note_2  ='<a href="?mod=list_lab_detailinap&c_vr='.$c_vr.'&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.
							'</a>';
 					// 16 SORE
					
					$note  ='<img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'" onclick="NewWindow(\'?mod=list_lab_detailinap_soap&locid='.$rs1->fields['locid'].'&pid='.$pid.'&regpid='.$regpid.'\',\'popup_soap\',900,600,\'yes\');">';
					
				}
				else
				{
					$note='';
					$fungsi=$base->getLang('Belum ada hasil laboratorium');				
				}
			}	
			
			$sql = "SELECT  c.lpname FROM lab_order_chem_detail a,lab_test_param b,lab_param c,lab_paramgroup d WHERE (a.ltpid=b.ltpid AND b.lpid=c.lpid AND a.locid=".$rs1->fields['locid']." AND b.lpgid=d.lpgid) ORDER BY d.lpgid";
			$rs2 = $base->dbquery($sql);
			$group_id = $rs2->fields['lpgid'];
			while (!$rs2->EOF)
			{
				$list_test .= '&nbsp;&nbsp;&nbsp; - '.$rs2->fields['lpname'].'<br>';
				$rs2->moveNext();
			}	
		
			$tpl->assignDynamic('rowshot',array(
					'VLAB_ID'	=>	$this->get_admit_id($rs1->fields['locid']),
					'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs1->fields['order_date']),
					'VNOTE'	=>	$note,
					'VFUNGSI'	=>	$fungsi,
					'VPARAM' => $list_test
					));
			$tpl->parseConcatDynamic('rowshot');
			$rs1->moveNext();
		}
		
		$tpl->assign(array(
			'KODE_LAB'=>$base->getlang('No Order'),
			'ORDER_DATE'=>$base->getlang('Tgl Order'),
			'HASIL'=>$base->getlang('Hasil Lab'),
			'Laboratorium Order'=>$base->getlang('Laboratorium Order'),
			'regp_id'=>$regpid,
			'p_id'=>$pid,
			));
	
		$this->tpl=$tpl;
	}/*}}}*/

	function sub_list_lab_detailinap($base)/*{{{*/
        {
             $tpl = $base->_get_tpl('laboratorium_list_order_detail_inap.html');
             //$tpl = $base->_get_tpl('laboratorium_list_order_detail_simple.html');
             $d = new DateParse;
             $locid = @intval($this->Q['locid']);
             $tpl->defineDynamicBlock('row');
             $sql = "SELECT * from lab_order_chem_detail WHERE locid='".$this->get_var('locid')."' order by lodid ";

             $tpl->assign(array(
                                'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Laporan Detail Laboratorium'),
                                'NO_PID'                        =>$base->getLang('No.RM'),
                                'NO_REGPID'             =>$base->getLang('No.Registrasi'),
                                'NO_LOCID'              =>$base->getLang('No.Order'),
                                'FINISH_NOTE' =>$base->getLang('Catatan'),
                                'TGL_REGISTRASI' =>$base->getLang('Tgl.Order Lab.'),
                                'NAMA'                                  =>$base->getLang('Nama Pasien'),
                                'NO_PARAM'                      =>$base->getLang('No Parameter'),
                                'NAMA_KAT'              =>$base->getLang('Jenis Test'),
                                'NAMA_PARAM'    =>$base->getLang('Parameter'),
                                'RESULT'                        =>$base->getLang('Hasil Tes'),
                                'NORMAL'                        =>$base->getLang('Nilai Refferensi'),
                                'CAT_RESULT'            =>$base->getLang('Catatan'),
                                'SUMMARY'    =>$base->getLang('Kesimpulan'),
                                'CLOSE' =>$base->getLang('Kembali'),
                                'FINISH'=>$base->getLang('Selesai'),
                                'NO'=>$base->getLang('No.'),
                                'PRINT' =>$base->getLang('Print')
                                ));
            $sql_header = "SELECT d.pid,b.regpid,a.locid,d.name_real,d.name_family,d.name_marga,b.order_date,b.finish_note FROM lab_order_chem_detail a,lab_order_chem b,regpatient c,person d
                                        WHERE a.locid=b.locid AND b.regpid=c.regpid AND c.pid=d.pid
                                        AND a.locid='$locid' ";
            $rs = $base->dbquery($sql_header);

            $tpl->assign(array(
                                'VNO_PID'                       =>$this->get_medical_record_id($rs->fields['pid']),
                                'VNO_REGPID'    =>$this->get_admit_id($rs->fields['regpid']),
                                'VNO_LOCID'             =>$this->get_admit_id($locid),
                                'VNAMA'                         =>$rs->fields['name_real']." ".$rs->fields['name_marga'],
                                'VFINISH_NOTE'=>$rs->fields['finish_note'],
                                'VTGL_REGISTRASI'=>$d->dbtstamp2string($rs->fields['order_date'])
                                ));

            $sql_param = "SELECT a.lodid,a.locid,b.finish_date,c.median,c.lo_critical,c.hi_critical,c.ltpid,e.lpgrname,d.lpname,a.result,a.result_note
                                FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e
                                WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' ";
            $rs = $base->dbquery($sql_param);
            if($rs->EOF)
            {
	             $tpl->assign('row','');
            }
            $no_res = '1';
            while(!$rs->EOF)
            {
	    
	           ($rs->fields['finish_date'] != '')? $finish = $d->dbtstamp2string($rs->fields['finish_date']): $finish ="Belum selesai";
               $tpl->assignDynamic('row',array(
                                        'VRESULT'       =>$rs->fields['result'],
                                        'VCAT_RESULT'   =>$rs->fields['result_note'],
                                        'VNO_PARAM'     =>$rs->fields['ltpid'],
                                        'VFINISH'       =>$finish,
                                        //'VNORMAL'       =>$rs->fields['lo_critical']." - ".$rs->fields['hi_critical'],
                                        'VNORMAL'       =>$rs->fields['median'],
                                        'VNAMA_PARAM'           =>$rs->fields['lpname'],
                                        //'VSUMMARY'    => $summary,
                                        'VNAMA_KAT'=>$rs->fields['lpgrname'],
                                        'VLODID'                =>$rs->fields['lodid'],
                                        'VNO'                           =>$no_res
                                                                                                                ));
               $tpl->parseConcatDynamic('row');
               $no_res++;
               $rs->moveNext();
           }
           $this->tpl = $tpl;
     }/*}}}*/

	function sub_list_lab_detailinap2($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laboratorium_listinap.html');
		$d = new DateParse;
		$locid = @intval($this->Q['locid']);
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
						'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Test Laboratorium Detail'),
						'NO_LOCID'		=>$base->getLang('No.Order'),						
						'NO_PARAM'			=>$base->getLang('No Parameter'),
						'NAMA_KAT'		=>$base->getLang('Katagori'),
						'NAMA_PARAM'	=>$base->getLang('Parameter'),
						'RESULT'				=>$base->getLang('Result'),
						'CAT_RESULT'		=>$base->getLang('Catatan'),
						'CANCEL'			=>$base->getLang('Kembali'),						
						'TGL_ORDER'	=>	$base->getLang('Tanggal Order'),
						'TGL_FINISH'	=>	$base->getLang('Tanggal Selesai'),
						'NO_LAB'	=>	$base->getLang('No. Laboratorium'),
						'FINISH_NOTE'	=>	$base->getLang('Catatan/Hasil Lab'),
						'VNO_LOCID'	=>	$locid,
						'PID'	=>	$this->get_var('pid'),
						'REGPID'	=>	$this->get_var('regpid')
					));		
		$sql = "SELECT * FROM lab_order_chem WHERE locid='{$locid}'";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl->assign(array(
						'VTGL_ORDER'	=>		$d->dbtstamp2string($rs->fields['order_date']),
						'VTGL_FINISH'	=>		$d->dbtstamp2string($rs->fields['finish_date']),
						'VFINISH_NOTE'	=>	$rs->fields['finish_note'],
 						'VNO_LAB'	=>		$rs->fields['locid']
						));
		}
		
		$sql_param = "SELECT a.lodid,a.locid,c.ltpid,e.lpgrname,d.lpname,a.result,a.result_note 
										FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' ORDER BY e.lpgid";

		$rs = $base->dbquery($sql_param);
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$no_res = '0';
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
							'VRESULT'				=>	$rs->fields['result'],
							'VCAT_RESULT'		=>	$rs->fields['result_note'],
							'VNO_PARAM'			=>	$rs->fields['ltpid'],
							'VNAMA_PARAM'		=>	$rs->fields['lpname'],
							'VNAMA_KAT'	=>	$rs->fields['lpgrname'],
							'VLODID'		=>	$rs->fields['lodid']
						));
			$tpl->parseConcatDynamic('row');
			$no_res++;
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_lab_order_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laboratorium_inap_edit.html');
		$d = new DateParse;
		$locid = @intval($this->Q['locid']);
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
						'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Test Laboratorium Detail'),
						'NO_LOCID'		=>$base->getLang('No.Order'),						
						'NO_PARAM'			=>$base->getLang('No Parameter'),
						'NAMA_KAT'		=>$base->getLang('Katagori'),
						'NAMA_PARAM'	=>$base->getLang('Parameter'),
						'RESULT'				=>$base->getLang('Result'),
						'CAT_RESULT'		=>$base->getLang('Catatan'),
						'CANCEL'			=>$base->getLang('Batal'),
						'SUBMIT'			=>$base->getLang('Submit'),
						'TGL_ORDER'	=>	$base->getLang('Tanggal Order'),
						'NO_LAB'	=>	$base->getLang('No. Laboratorium'),
						'FINISH_NOTE'	=>	$base->getLang('Catatan/Hasil Lab'),
						'VNO_LOCID'	=>	$locid,
						'PID'	=>	$this->get_var('pid'),
						'REGPID'	=>	$this->get_var('regpid'),
						'SID'	=>	SID
					));		
		$sql = "SELECT * FROM lab_order_chem WHERE locid='{$locid}'";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl->assign(array(
						'VTGL_ORDER'	=>		$d->dbtstamp2string($rs->fields['order_date']),	
 						'VNO_LAB'	=>		$rs->fields['locid']
						));
		}
		
		$sql_param = "SELECT a.lodid,a.locid,c.ltpid,e.lpgrname,d.lpname,a.result,a.result_note 
										FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
										WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' ORDER BY e.lpgid";

		$rs = $base->dbquery($sql_param);
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$no_res = '0';
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
							'VRESULT'				=>$rs->fields['result'],
							'VCAT_RESULT'		=>$rs->fields['result_note'],
							'VNO_PARAM'			=>$rs->fields['ltpid'],
							'VNAMA_PARAM'		=>$rs->fields['lpname'],
							'VNAMA_KAT'=>$rs->fields['lpgrname'],
							'VLODID'		=>$rs->fields['lodid']
						));
			$tpl->parseConcatDynamic('row');
			$no_res++;
			$rs->moveNext();
		}
		$tpl->assign(array(
						'MAX_ROW'=>($no_res*2)+10,
						'NM_ROW'=>$no_res
					));
			
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_lab_order_inap_act($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$modify_id = $_SESSION['userdata']->pid;
		$tester_id = $_SESSION['userdata']->pid;
		$locid = $this->get_var('locid');
		$finish = $this->get_var('finish_note');
		$lodid_arr = $this->get_var('lodid');
		$tgl_selesai = date("Y-m-d H:i:s");
		$i=0;		
		foreach ($lodid_arr As $lodid)
		{
			$result = $this->P['result'][$i];
			$result_note = $this->P['result_note'][$i];
			$sql = "UPDATE lab_order_chem_detail SET result='{$result}',result_note='{$result_note}',modify_id=$modify_id WHERE lodid=$lodid";
			$rs = $base->dbquery($sql);
			$i++;
		}		
		$sql = "UPDATE lab_order_chem SET finish_note='{$finish}',modify_id=$modify_id,tester_id=$tester_id,finish_date='{$tgl_selesai}' WHERE locid=$locid";
		$rs = $base->dbquery($sql);
		
		die("<script language='javascript'>window.location.replace('?mod=lab_detail_inap&regpid=$regpid&pid=$pid&".SID."');</script>");
	}/*}}}*/
	
	function sub_lab_detail_finish($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_lab_msg_finish.html');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		// == BEGIN TAMBAHAN 
		 
		   	$diagnosa_s=$this->get_var('diagnosa_s');
			$diagnosa_o=$this->get_var('diagnosa_o');
			$diagnosa_a=$this->get_var('diagnosa_a');
			$diagnosa_p=$this->get_var('diagnosa_p');
			$weight=$this->get_var('weight');
			$height_2=$this->get_var('height_2');
			$bmi=$this->get_var('bmi');
			$bp=$this->get_var('bp');
			$pr=$this->get_var('pr');
			$c_vr=$this->get_var('c_vr',0);
			$textarea_2=$this->get_var('textarea_2');
		   
		// == END TAMBAHAN
		
		
		
		$tpl->assign(array(
			'Pemesanan_Anda_Sudah_Berhasil_Diproses'=>$base->getLang('Pemesanan Anda sudah berhasil diproses'),
			'Anda_bisa_menghubungi_bagian_Laboratorium_untuk_konfirmasi_pemesanan_Anda'=>$base->getLang('Anda bisa menghubungi bagian lab untuk konfirmasi pemesanan Anda'),
			'Klik_tombol_TUTUP_dibawah_untuk_menutup_window_ini'=>$base->getLang('Klik tombol tutup di bawah ini untuk menutup window ini'),
			'TUTUP'=>$base->getLang('tutup'),
			));
			
			
		if($c_vr==0)
			$tpl->assign('VAR_O2',"window.close();");
		else
		{
			$tpl->assign('VAR_O2',"window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);							
		}	
			// 77777
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_lab_detail_finish_soap_new($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_lab_msg_finish_soap_new.html');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		// == BEGIN TAMBAHAN 
		 
		   	$diagnosa_s=$this->get_var('diagnosa_s');
			$diagnosa_o=$this->get_var('diagnosa_o');
			$diagnosa_a=$this->get_var('diagnosa_a');
			$diagnosa_p=$this->get_var('diagnosa_p');
			$weight=$this->get_var('weight');
			$height_2=$this->get_var('height_2');
			$bmi=$this->get_var('bmi');
			$bp=$this->get_var('bp');
			$pr=$this->get_var('pr');
			$c_vr=$this->get_var('c_vr',0);
			$textarea_2=$this->get_var('textarea_2');
		   
		// == END TAMBAHAN
		
		
		
		$tpl->assign(array(
			'Pemesanan_Anda_Sudah_Berhasil_Diproses'=>$base->getLang('Pemesanan Anda sudah berhasil diproses'),
			'Anda_bisa_menghubungi_bagian_Laboratorium_untuk_konfirmasi_pemesanan_Anda'=>$base->getLang('Anda bisa menghubungi bagian lab untuk konfirmasi pemesanan Anda'),
			'Klik_tombol_TUTUP_dibawah_untuk_menutup_window_ini'=>$base->getLang('Klik tombol tutup di bawah ini untuk menutup window ini'),
			'TUTUP'=>$base->getLang('tutup'),
			));
			
			
		if($c_vr==0)
			$tpl->assign('VAR_O2',"window.close();");
		else
		{
			$tpl->assign('VAR_O2',"window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);							
		}	
			// 77777
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pengalihan_variabel($base)/*{{{*/
	{
	
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		
		die('<script language="javascript">
					window.location.refresh(\'?mod=lab_detail_inap_finish_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
					window.close();
				</script>');
		
		die('<script language="javascript">
					location.replace("?mod=lab_detail_inap_finish_soap&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'");
					window.close();
				</script>');
				
		
	}/*}}}*/

	function sub_list_lab($base)/*{{{*/
	{			
		$tpl2 = $base->_get_tpl('patient_laboratory_inap.html');
    	$tpl2->defineDynamicBlock('row');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$temp_now=$this->get_var('temp_now',0);
		$tpl2->assign('temp_now',$temp_now);
		$dp = new dateparse;
		#$base->db->debug=true;
		// == BEGIN TAMBAHAN 
		 
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		   	
		if($regpid){
			//nyari def hcid
			//nyari hcidnya berdasarkan rawat inap atau kaga atau request titipan tea
			$is_rawin = $base->dbGetone("select a.is_inpatient from regpatient a where a.regpid = $regpid");
			$req_hcid = $base->dbGetone("select a.req_hcid from regpatient a where a.regpid = $regpid");
			if ($is_rawin == "t"){
				if(($req_hcid==null)||($req_hcid=="")){
					$hcid = $base->dbGetone("
					SELECT D.hcid
					FROM regpatient A LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id, 
						 hotel_bed B, hotel_room C, hotel_class D
					WHERE A.regpid='$regpid' AND
							A.current_bed_nr = B.hbid AND
							B.hrid = C.hrid AND
							C.hcid = D.hcid");
				}else{
					//cek urutan req_hcid dgn hcidnya, req_hcid harus lebih besar dari hcidnya
					$ur_hcid = $base->dbGetOne("SELECT D.urutan FROM regpatient A LEFT JOIN insurance_firm F ON A.ifirm_id = F.ifirm_id, 
						 hotel_bed B, hotel_room C, hotel_class D
					WHERE A.regpid='$regpid' AND
							A.current_bed_nr = B.hbid AND
							B.hrid = C.hrid AND
							C.hcid = D.hcid");
					$ur_req_hcid = $base->dbGetOne("SELECT a.urutan FROM hotel_class a WHERE a.hcid = $req_hcid");
					if($ur_req_hcid >= $ur_hcid){
						$hcid = $base->dbGetone("SELECT a.hcid FROM hotel_class a WHERE a.hcid = $req_hcid");
					}else{
						//die("Ini adalah pasien titipan. Ruangan pasien titipan tidak boleh lebih rendah kelasnya daripada ruangan yang diminta");
					}
					$hcid = $base->dbGetone("SELECT a.hcid FROM hotel_class a WHERE a.hcid = $req_hcid");
				}
			}else{
				$hcid = "0";
			}
			$sqlclass = "select b.class_name,b.hcid	
						FROM hotel_class b	
						WHERE b.is_delete is not true
						ORDER BY b.class_name";
		}else{
			$hcid = "0";
			$sqlclass = "select b.class_name,b.hcid	
					FROM hotel_class b	
					WHERE b.is_delete is not true
					AND hcid = 0
					ORDER BY b.class_name";		
		}
		$rsclass = $base->dbQuery($sqlclass);
		$vclass  = $rsclass->getMenu2('hcid',$hcid,false,false,$size=0, ' id="hcid" class="textbox" ');
		
		$tanggal = date('d-m-Y');
		$hh = date('H');
		$ii = date('i');
		   
		  // print 'C_VR : ' . $c_vr . '<br>';
		 
		 //combo dockter tester : erik terkait auto confirm lab pas order 
		 $sql = "select b.nama,b.pid	
					FROM doctor_dept a,list_dokter b	
					WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
					ORDER BY nama";
		$rscombo = $base->dbQuery($sql);
		$tester_doc = $rscombo->getMenu2('tester_id','',false,false,$size=0, ' id="tester_id" class="textbox"');
		 
		 $tpl2->assign(array(
			'DOK_TESTER'	=> $base->GetLang('Dokter Pemeriksa'),
			'VDOK_TESTER'	=> $tester_doc,
			'class'		 	=> $base->getLang('Kelas'),
			'tanggal'	 	=> $base->getLang('Tanggal'),
			'jam'	 	 	=> $base->getLang('Jam'),
			'diagnosa_s'	=>$diagnosa_s,
			'diagnosa_o'	=>$diagnosa_o,
			'diagnosa_a'	=>$diagnosa_a,
			'diagnosa_p'	=>$diagnosa_p,
			'bmi'			=>$bmi,  
			'bp'			=>$bp,  
			'height_2'		=>$height_2,  
			'weight'		=>$weight,  
			'pr'			=>$pr,  
			'c_vr'			=>$c_vr,
			'textarea_2'	=>$textarea_2,  
			'vclass' 	 	=> $vclass,				
			'VTANGGAL'	 	=> $tanggal,	
			'VHH' 		 	=>  '<select name="hh" class="textbox">'.$dp->get_combo_option_hour($hh).'</select>',
			'VII' 		 	=>  '<select name="ii" class="textbox">'.$dp->get_combo_option_minute($ii).'</select>',
		 ));
		
		// == END TAMBAHAN
		
		$from = $this->get_var('from');
/*		
		if($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid=$regpid") == 't')
		{
			if(($regpid<$base->dbGetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!='0'))	
			//	if(($regpid<$base->dbGetOne("select 't' from regpatient where pid='$pid' and is_perjanjian ='f' AND is_discharged='f'"))&&($pid!='0'))
			{
				$tpl2->assign('DISABLE','onload="return disable_form(document.lab);"');	
			}
			else
			{
				$tpl2->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
			}
		}
		else
		{
				$tpl2->assign('DISABLE','');
		}
*/	
		if ($this->get_var('from') == 'bayi')
		{
			$close = "window.history.go(-1);";
			$tutup = $base->getLang(' Kembali ');
		}else{
		
			if($c_vr==0)
			{
				//$close = "window.opener.location.reload();window.close();";
				$close = "window.close();";
			}
			else
			{
				
				$close="window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();";
				
			}
			$tutup = $base->getLang(' Tutup ');
		}
		//tah didieu jigana mah
		$href = ($this->get_var('act') == 'jalan')? 'act_setlaboratory_jalan' : 'act_setlaboratory_inap';
		$href .= "&from=".$from;

		$tpl2->Assign(array(
					'PID'			=>	$pid,
					'CLOSE'			=> $close,
					'REGPID'		=> $regpid,
					'TIPE'			=> $this->get_var('tipe'),
					'TUTUP'			=> $tutup,
					'SID'			=> MYSID,
					'LIST_TEST_LAB'	=> $base->getLang('List Test Laboratorium'),
					'HREF'			=> $href,
					'LABORATORIUM'	=>$base->getLang('laboratorium'),
					'Tipe_Permintaan_Test_Laboratorium'=>$base->getLang('Tipe Permintaan Tes Laboratorium'),
					'Diagnosis_Klinik'=>$base->getLang('Diagnosis Klinik'),
					'TUTUP'			=>$base->getLang('tutup'),
					'PESAN'			=>$base->getLang('Pesan'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					));
		
    //lab test group
	if($this->is_orderable($base,$regpid)==false && $from<>'kasir')
  	{
		$tpl2->assign('LIST_PARAM',"<h1><center><br><br><font color=red>".$this->error_message($base,1)."</font><br><br></center></h1>");
		$tpl2->assign('LIST_PARAM2','');
		$tpl2->assign('VDISPLAY','none');
  	}
  	else
  	{
		//$tpl2->assign('LIST_PARAM',$this->generate_list_lab_old($base,$ifirm_id));
		$tpl2->assign('LIST_PARAM',$this->generate_list_lab($base,$ifirm_id));
		$tpl2->assign('LIST_PARAM2',''); 
  	}

    $this->tpl = $tpl2;
	} /*}}}*/
	
	function sub_list_lab_old2722011($base)/*{{{*/
	{			
		$tpl2 = $base->_get_tpl('patient_laboratory_inap.html');
    $tpl2->defineDynamicBlock('row');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$temp_now=$this->get_var('temp_now',0);
		$tpl2->assign('temp_now',$temp_now);
#$base->db->debug=true;
		// == BEGIN TAMBAHAN 
		 
		   	$diagnosa_s=$this->get_var('diagnosa_s');
			$diagnosa_o=$this->get_var('diagnosa_o');
			$diagnosa_a=$this->get_var('diagnosa_a');
			$diagnosa_p=$this->get_var('diagnosa_p');
			$weight=$this->get_var('weight');
			$height_2=$this->get_var('height_2');
			$bmi=$this->get_var('bmi');
			$bp=$this->get_var('bp');
			$pr=$this->get_var('pr');
			$c_vr=$this->get_var('c_vr',0);
			$textarea_2=$this->get_var('textarea_2');
		   
		   
		  // print 'C_VR : ' . $c_vr . '<br>';
		   
		 $tpl2->assign(array(
		 	'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'bmi'=>$bmi,  
		    'bp'=>$bp,  
		    'height_2'=>$height_2,  
		    'weight'=>$weight,  
		    'pr'=>$pr,  
			'c_vr'=>$c_vr,
		    'textarea_2'=>$textarea_2,  
		   ));
		
		// == END TAMBAHAN
		
		$from = $this->get_var('from');
/*		
		if($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid=$regpid") == 't')
		{
			if(($regpid<$base->dbGetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!='0'))	
			//	if(($regpid<$base->dbGetOne("select 't' from regpatient where pid='$pid' and is_perjanjian ='f' AND is_discharged='f'"))&&($pid!='0'))
			{
				$tpl2->assign('DISABLE','onload="return disable_form(document.lab);"');	
			}
			else
			{
				$tpl2->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
			}
		}
		else
		{
				$tpl2->assign('DISABLE','');
		}
*/	
		if ($this->get_var('from') == 'bayi')
		{
			$close = "window.history.go(-1);";
			$tutup = $base->getLang(' Kembali ');
		}else{
		
			if($c_vr==0)
			{
				//$close = "window.opener.location.reload();window.close();";
				$close = "window.close();";
			}
			else
			{
				
				$close="window.opener['frm_lab'].location.replace('?mod=lab_detail_inap_finish_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();";
				
			}
			$tutup = $base->getLang(' Tutup ');
		}
		//tah didieu jigana mah
		$href = ($this->get_var('act') == 'jalan')? 'act_setlaboratory_jalan' : 'act_setlaboratory_inap';
		$href .= "&from=".$from;

		$tpl2->Assign(array(
					'PID'			=>	$pid,
					'CLOSE'			=> $close,
					'REGPID'		=> $regpid,
					'TIPE'			=> $this->get_var('tipe'),
					'TUTUP'			=> $tutup,
					'SID'			=> MYSID,
					'LIST_TEST_LAB'	=> $base->getLang('List Test Laboratorium'),
					'HREF'			=> $href,
					'LABORATORIUM'	=>$base->getLang('laboratorium'),
					'Tipe_Permintaan_Test_Laboratorium'=>$base->getLang('Tipe Permintaan Tes Laboratorium'),
					'Diagnosis_Klinik'=>$base->getLang('Diagnosis Klinik'),
					'TUTUP'			=>$base->getLang('tutup'),
					'PESAN'			=>$base->getLang('Pesan'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					));
		
    //lab test group
	if($this->is_orderable($base,$regpid)==false)
  	{
		$tpl2->assign('LIST_PARAM',"<h1><center><br><br><font color=red>".$this->error_message($base,1)."</font><br><br></center></h1>");
		$tpl2->assign('LIST_PARAM2','');
		$tpl2->assign('VDISPLAY','none');
  	}
  	else
  	{
		//$tpl2->assign('LIST_PARAM',$this->generate_list_lab_old($base,$ifirm_id));
		$tpl2->assign('LIST_PARAM',$this->generate_list_lab($base,$ifirm_id));
		$tpl2->assign('LIST_PARAM2',''); 
  	}

    $this->tpl = $tpl2;
	} /*}}}*/
	
	function generate_list_lab2($base,$ifirm_id)/*{{{*/
	{
		$tpl2 = $base->_get_tpl('patient_lab_group2.html');		
		$tpl2->assign(array(
				'LIST_PARAM1'	=>	$this->generate_list_lab3($base,$ifirm_id,'1,2'),
				'LIST_PARAM2'	=>	$this->generate_list_lab3($base,$ifirm_id,'3'),
				'LIST_PARAM3'	=>	$this->generate_list_lab3($base,$ifirm_id,'4,5'),
			));
		return $tpl2->parsedPage();
	}/*}}}*/
	
	function generate_list_lab3($base,$ifirm_id,$lgid) /*{{{*/
	{	
		$sql = "SELECT COUNT(a.ltpid) 
				FROM lab_test_param a 
				where lpgid in (select lpgid from lab_paramgroup where lgid in(".$lgid."))";
		$maxtest = $base->dbGetOne($sql);
		$maxrow = intval(($maxtest+$maxgroup)/4) + 2;
		
		$tpl2 = $base->_get_tpl('patient_lab_group.html');
	
		$tplx =& $tpl2->defineDynamicBlock('row');
		$tply =& $tplx->defineDynamicBlock('rew');
		$tplz =& $tply->defineDynamicBlock('riw');
	
		//============================================================
	
		$sql = "SELECT lpgid,lpgrname FROM lab_paramgroup where lgid in (".$lgid.") order by lgid,no_urut";
		#echo $sql.'<br>';
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl2->Assign('row','');
			$this->tpl = $tpl2;
			return;
		}
	
		$i = 1;$curline=0;
		$maxelement = 0;
		while (!$rs->EOF) // loop for group
		{
			$tplz->emptyParsedPage();
			
			$tply->assign('GROUP',$rs->fields['lpgrname']);
			if($ifirm_id!="")
			{
				$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
			}
			$sql = "	SELECT $sql_except
							a.*,b.lpname 
					FROM lab_test_param a,lab_param b 
					WHERE a.lpgid='{$rs->fields['lpgid']}' AND a.lpid=b.lpid 
					ORDER BY lower(a.urutan)";
			#echo $sql."<br>";
			$rs2 = $base->dbquery($sql);
			if ($rs2->EOF)
			{
			
			}
			else
			{
				while (!$rs2->EOF) // loop for detail
				{
					if($curline > $maxrow)
					{
						$curline = 1;
						$tplx->parseConcatDynamic('rew');
						$tpl2->parseConcatDynamic('row');
						$tplz->emptyParsedPage();
						$tply->emptyParsedPage();
						
						//---resetting ...
						$tply->assign('GROUP',$rs->fields['lpgrname']);
						$i++;
					}
	
					$tply->assignDynamic('riw',array(
						'EXCEPT'	=> $rs2->fields['except']!=""?$rs2->fields['lpname']:"",
						'PARAM'=>	$rs2->fields['lpname'],
						'LTPID' => $rs2->fields['ltpid'],
						'VHRG'	=> $rs2->fields['test_price']
						));
					$tply->parseConcatDynamic('riw');
	
					$rs2->moveNext();
					$maxelement++;
					$curline++;
				}
				
				$curline++;
				$tplx->parseConcatDynamic('rew');
			}
			$rs->moveNext();
		}
		
		$tpl2->Assign('NUMTD',$i);
		$tpl2->assign('MAXELEMENT',$maxelement);
	
		return $tpl2->parsedPage();	
	} /*}}}*/
	
	function generate_list_lab($base,$ifirm_id) /*{{{*/
  {
	$tpl = $base->_get_tpl('patient_laboratory_group_v3.html');
	$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
	$tpl->defineDynamicBlock(array('row_1','row_2','row_3','row_4','row_5'));
	
	$regpid   = $this->get_var('regpid');
    $ifirm_id = $base->dbGetone("select a.ifirm_id from regpatient a where a.regpid = $regpid");
    if($ifirm_id > 0) 
		$fgid = $base->dbGetone("select a.fgid from insurance_firm a where a.ifirm_id = $ifirm_id");
	
    $tpl->assign(array(
		'REGPID' 	=> $regpid,
		'IFIRM'  	=> $ifirm_id,
		'FGID'		=> $fgid,
    ));

	$vno = 1;
	$vrow_no = 0;
	$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
	
	$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
			from lab_group_deases a, department b  
			where a.did is  not null and a.is_delete = 'f' and a.did = b.did order by a.did";
	$rs  = $base->db->Execute($sql);
	
	//echo "$sql";
	$count_data = $rs->RecordCount();
	$max_row    = round((@intval($count_data)) / 5 );
		
	if($rs->EOF)
    {
        $tpl->assign(array(
        'row_1g' => '',
        'row_2g' => '',
        'row_3g' => '',
        'row_4g' => '',
        'row_5g' => ''
        ));
    }
	else
	{
    	while(!$rs->EOF)
    	{     
            /*if($max_row < $vno)
            {
			    $vno = 1;
                $vrow_no++;
            }*/
            if($deptid != $rs->fields['did'] )
            {
                $deptid = $rs->fields['did'];
                $dept   = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'
                </strong></td></tr>';
            }
            else
            {
                if( $vno == 1    && $vrow_no > -1 )
                {
                    $dept = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'
                    </strong></td></tr>';
                }
                else
                {
                    $dept = '';
                }
            }
			$val_vrow[$vrow_no] = 1;
			$tpl->assignDynamic($vrow[$vrow_no], array(
			'DEPT'			=> $dept,
			'EXCEPT'  		=> "",
			'PARAM'   		=> $rs->fields['name'],
			'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
			'text'			=> $rs->fields['description'],
			'valuegroup'   	=> $rs->fields['ltpid'],
			'lgdid'			=> $rs->fields['lgdid'],
			));
			$tpl->parseConcatDynamic($vrow[$vrow_no]);
			$vno++;
			$rs->moveNext();
		}
		//yg rownya ga ada kosongkan aja
		for($i=0;$i<5;$i++){
			if(empty($val_vrow[$i])){
				//print_r($val_vrow[$i]."<br>".$i);
				$rownya = $i+1;
				$tpl->assign(array(
				"row_".$rownya."g" => '',
				));
			}
		}
	}
	 
	$regpid = $this->get_var('regpid');
    $sql = "SELECT a.lpgid,a.lpgrname, c.lpname, c.lpid FROM lab_paramgroup a
            JOIN laboratory_param c ON c.lpgid=a.lpgid AND c.is_test = true 
            ORDER BY a.lpgid,a.no_urut, c.urutan";
	$rs = $base->db->Execute($sql);
	$count_data = $rs->RecordCount();
    $max_row = round(@intval($count_data+5) / 5);
    if($rs->EOF) 
    {
        $tpl->assign(array(
        'row_1' =>  '',
        'row_2' =>  '',
        'row_3' =>  '',
        'row_4' =>  '',
        'row_5' =>  ''
        ));
    }
    else
    {
        $vno = 1;
        $vrow_no = 0;
        $vrow = array('row_1','row_2','row_3','row_4','row_5');
        //------------- START cek dobel / check double -----------
        $sql = 
        "SELECT a.lpid FROM laboratory_order_chem_detail a, lab_order_chem b
        WHERE a.locid=b.locid 
          AND is_bill = true
          AND b.regpid='".$regpid."'
          AND b.order_date BETWEEN (NOW()::TIMESTAMP - interval '2 hours')::TIMESTAMP AND NOW()::TIMESTAMP";
        $arr_ordered = $base->db->getCol($sql);
        $arr_ordered = @array_unique($arr_ordered);
        //--------------------------------------------------------
        while(!$rs->EOF)
        {       
            if($max_row < $vno) 
            {
                $vno = 1;
                $vrow_no++;
            } 
            if($lpgid!=$rs->fields['lpgid']) 
            {
                $lpgid = $rs->fields['lpgid'];
                $group = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'
                </strong></td></tr>';         
            } 
            else 
            {         
                if($vno == 1 && $vrow_no > 0) 
                {
                    $group = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'
                    </strong></td></tr>';
                }       
                else
                {
                    $group = '';    
                }          
            }
			if(@in_array($rs->fields['lpid'],$arr_ordered))
			{
				$alert_double = "if(!window.confirm('Test: ".$rs->fields['lpname']." ".
                $base->getLang('sudah dipesan kurang dari 2 jam.')."\\n".
                $base->getLang('Pilih saja?')."')) return false;";
				$ordered = '<font style="color:#FF0000;font-weight:bold;">[Ordered]</font>';
			}
			else
			{
				$alert_double = "";
				$ordered = '';
			}
			$tpl->assignDynamic($vrow[$vrow_no], array(
            'GROUP'   => $group,
            'EXCEPT'  => "",
            'PARAM'   => $rs->fields['lpname'],
            'PARAM_TEXT'   => $rs->fields['lpname'].$ordered,
            'LPID'   => $rs->fields['lpid'],
            'LTPID'   => $rs->fields['ltpid'],
            'VHRG'    => 0,
            'ALERT_DOUBLE'	=> $alert_double,
            ));  
            $vno++; 
            $tpl->parseConcatDynamic($vrow[$vrow_no]);
            $rs->moveNext();
        }
    }
	$tpl->Assign(array(
	'LIST_TEST_LAB'	=> $base->getLang('List Test Laboratorium'),
    'NOCHECK'       => $base->getLang('Tindakan radiologi belum dipilih'),
	'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
	'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
	'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
	'SUBTOTAL'   	=> $base->getLang('SUBTOTAL'),
	));
    return $tpl->parsedPage();
  }/*}}}*/
  
  
	function generate_list_lab_old($base,$ifirm_id) /*{{{*/
  	{
		$tpl = $base->_get_tpl('patient_laboratory_group_v3.html');
		
		//$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
		$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
		$tpl->defineDynamicBlock(array('row_1','row_2','row_3','row_4','row_5'));
		
		$regpid = $this->get_var('regpid');
			 
		$vno = 1;
		$vrow_no = 0;
		$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
		
		$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
						from lab_group_deases a, department b  
						where a.did is  not null and a.is_delete = 'f' and a.did = b.did 
			ORDER BY a.lgdid";
		$rs = $base->db->Execute($sql);
		
		$count_data = $rs->RecordCount();
		$max_row  = round((@intval($count_data)) / 5 );
		
		if($rs->EOF) 
		$tpl->assign(array(
		  'row_1g' =>  '',
		  'row_2g' =>  '',
		  'row_3g' =>  '',
		  'row_4g' =>  '',
		  'row_5g' =>  ''
		));
		else 
		{
			while(!$rs->EOF)
			{       
				if($max_row < $vno) 
				{
				  $vno = 1;
				  $vrow_no++;  
				}
				if($deptid != $rs->fields['did'] ) 
				{	
						$deptid = $rs->fields['did'];
						
						$dept = '<tr>
									<td class="subhead">
									  <strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'</strong>
									</td>
								  </tr>'; 
				} 
				else 
				{          
					  if( $vno == 1    && $vrow_no > -1 ) 
					  {
							$dept = '<tr>
									<td class="subhead">
									  <strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'</strong>
									</td>
								  </tr>';
					  }       
					  else 
					  {
						 $dept = '';
					  }        
				}
				$tpl->assignDynamic($vrow[$vrow_no], array(
					'DEPT'			=> $dept,
					'EXCEPT'  		=> "",
					'PARAM'   		=> $rs->fields['name'],
					'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
					'text'			=> $rs->fields['description'],
					'valuegroup'   	=> $rs->fields['ltpid'],
					'lgdid'			=> $rs->fields['lgdid'],
				));   
				$tpl->parseConcatDynamic($vrow[$vrow_no]);
				$vno++; 
				$rs->moveNext();
			}
		}
	 
	
	/*	$blank = $vno-2;
		for ($blank;$blank<5;$blank++)
		{
				$tpl->assign(array($vrow[$blank] => ''));
			 
		}  */
	
 
 	
	$regpid = $this->get_var('regpid');
    $sql = "SELECT a.lpgid,a.lpgrname, c.lpname, c.lpid
        		FROM lab_paramgroup a
			JOIN laboratory_param c ON c.lpgid=a.lpgid AND c.is_test = true 
        		ORDER BY a.no_urut,a.lpgrname, c.urutan
        ";
	//echo $sql;
	$rs = $base->db->Execute($sql);
	$count_data = $rs->RecordCount();
    $max_row = round(@intval($count_data+5) / 5);   
	  if($rs->EOF) 
      $tpl->assign(array(
          'row_1' =>  '',
          'row_2' =>  '',
          'row_3' =>  '',
          'row_4' =>  '',
          'row_5' =>  ''
        ));
    else {
      $vno = 1;
      $vrow_no = 0;
      $vrow = array('row_1','row_2','row_3','row_4','row_5');
			//------------- START cek dobel / check double -----------
			$sql = "SELECT 	a.lpid
							FROM 		laboratory_order_chem_detail a, lab_order_chem b
							WHERE 	a.locid=b.locid 
											AND is_bill = true
											AND b.regpid='".$regpid."'
											AND b.order_date BETWEEN (NOW()::TIMESTAMP - interval '2 hours')::TIMESTAMP AND NOW()::TIMESTAMP
							";
			//echo $sql;
			$arr_ordered = $base->db->getCol($sql);
			$arr_ordered = @array_unique($arr_ordered);
			//--------------------------------------------------------
      while(!$rs->EOF)
      {       
        if($max_row < $vno) 
        {
          $vno = 1;
          $vrow_no++;
        } 
        
        if($lpgid!=$rs->fields['lpgid']) 
        {
          $lpgid = $rs->fields['lpgid'];
          $group = '<tr>
                        <td class="subhead">
                          <strong>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'</strong>
                        </td>
                      </tr>';         
        } 
        else 
        {         
          if($vno == 1 && $vrow_no > 0) 
          {
            $group = '<tr>
                        <td class="subhead">
                          <strong>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'</strong>
                        </td>
                      </tr>';
          }       
          else 
            $group = '';          
        }				
				
				if(@in_array($rs->fields['lpid'],$arr_ordered))
				{
					$alert_double = "if(!window.confirm('Test: ".$rs->fields['lpname']." ".$base->getLang('sudah dipesan kurang dari 2 jam.')."\\n".$base->getLang('Pilih saja?')."')) return false;";
					$ordered = '<font style="color:#FF0000;font-weight:bold;">[Ordered]</font>';
				}
				else
				{
					$alert_double = "";
					$ordered = '';
				}
				
        $tpl->assignDynamic($vrow[$vrow_no], array(
          'GROUP'   => $group,
          'EXCEPT'  => "",
          'PARAM'   => $rs->fields['lpname'],
					'PARAM_TEXT'   => $rs->fields['lpname'].$ordered,
          'LPID'   => $rs->fields['lpid'],
          'LTPID'   => $rs->fields['ltpid'],
          'VHRG'    => 0,
					'ALERT_DOUBLE'	=> $alert_double,
        ));   
            
        $vno++; 
        $tpl->parseConcatDynamic($vrow[$vrow_no]);
        $rs->moveNext();
      }
    }
	
	$tpl->Assign(array(
			'LIST_TEST_LAB'	=> $base->getLang('List Test Laboratorium'),
	));
					
    return $tpl->parsedPage();
  } /*}}}*/
	
	function sub_act_lab_detail_inap($base)/*{{{*/
	{		
		//$base->db->debug = true;
		//$base->kcfg['debug_level'] = 2;    	
		$mod = $this->get_var('mod');
		$regpid = @intval($this->get_var('regpid'));
		$jml = @intval($this->Get_Jumlah_Antri_Lab($base));
		$num = $jml+1;
		$no_urut = $num;
		$pid = @intval($this->get_var('pid'));
		$create_id = $_SESSION['userdata']->pid;
		
		$hcid = $this->get_var('hcid');
		
		$tanggal       	= $this->get_var('mydate');
		$tanggal 		= explode("-",$tanggal);
		$hh				= $this->get_var('hh');
		$ii				= $this->get_var('ii');
		$tgl_order		= $tanggal[2]."-".$tanggal[1]."-".$tanggal[0]." ".$hh.":".$ii.":00";
		//die($tgl_order);
		
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr');
		$temp_soap_inap=$this->get_var('temp_soap_inap',0);
		$textarea_2=$this->get_var('textarea_2');
				
		//RIORIORIORIO
		if($this->get_var('p')=="")
		{
			echo"
				<script language=javascript>
				alert(\"".$base->getLang('PERHATIAN')." ! \\n \\n ".$base->getLang('ANDA BELUM MEMILIH JENIS TEST LAB UNTUK PEMESANAN')." \\n \\n ".$base->getLang('Pilih terlebih dahulu jenis test lab yang akan dipesan, kemudian tekan tombol PESAN')." \");
				window.location.replace('?mod=laboratory_detail_inap_soap&c_vr=$c_vr&pid=$pid&regpid=$regpid&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');
				</script>
				";
		}
		else
		{
			//define('ADODB_FORCE_NULLS',1);
			//ambil locid yg akan diinput
			$sql = "select nextval('laboratory_order_chem_locid_seq') AS maks";
			
					
			$rs = $base->dbquery($sql);
			$locid = $rs->fields['maks'];

			$sql = "select * from laboratory_order_chem where 1=2";
			$rs = $base->dbquery($sql);

			if($mod == "act_setlaboratory_inap")
			{
				
			
				// ==================== BEGIN CEK TARIF ========================== //
				$sql_cek="SELECT A.fgid, D.hcid
							FROM regpatient A, hotel_bed B, hotel_room C, hotel_class D
							WHERE A.regpid='$regpid' AND A.pid='$pid'AND
								  A.current_bed_nr = B.hbid AND
								  B.hrid = C.hrid AND
								  C.hcid = D.hcid";
				$fgid=$base->dbquery($sql_cek);
		
				$rs_fgid=$fgid->fields['fgid'];
				if($rs_fgid=='')$rs_fgid=1;
				$rs_hcid=$fgid->fields['hcid'];
		
				if($rs_hcid==NULL)
					$rs_hcid2=0;
				else
					$rs_hcid2=$rs_hcid;
						
				if($hcid != '')  // cek dulu yang dipage order nya, kalo ada ambil kelas yang di page aja
				{
					$rs_hcid2=$hcid;
				}
															
				$string_a='lab';
				$lpid_arr = $this->get_var('p');
				foreach($lpid_arr as $lpid)
				{
				
					$sq_cek3="SELECT (CASE WHEN B.tarif IS NULL OR B.tarif = 0 THEN
											coalesce(B.cost_dr,0) + coalesce(B.cost_other,0) + coalesce(B.cost_jp,0) + coalesce(B.sales_rs,0)
									  ELSE
									  		B.tarif
									  END) as tarif
							  FROM laboratory_tarif B 
							  WHERE B.lpid=$lpid AND B.hcid=$rs_hcid2 AND B.fgid=$rs_fgid";					
					$tarif=$base->dbGetOne($sq_cek3);	
					//echo $tarif.'<br>';		
					//if($fgid_cek<>$rs_fgid)
                    if($tarif<1 || $tarif =='')
					{
						/*
						$perusahaan = $base->dbgetone('SELECT fgname FROM firm_group WHERE fgid = '.$rs_fgid);
						$kelas = $base->dbgetone('SELECT class_name FROM hotel_class WHERE hcid = '.$rs_hcid2);*/
						
						if($fgid=="1"){
							die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
							window.location.replace(\'?mod=laboratory_detail_inap_soap&c_vr='.$c_vr.'&pid='.$pid.'&regpid='.$regpid.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$height_2.'&weight='.$weight.'&bmi='.$bmi.'&bp='.$bp.'&pr='.$pr.'&textarea_2='.$textarea_2.'&'.MYSID.'\');
							</script>');
						}else{
							$check_tarif = "select d.tarif from laboratory_tarif d 
							where d.hcid = $rs_hcid2 and d.lpid = $lpid and d.fgid = 1";
							$harga = $base->dbGetone($check_tarif);
							if(($harga==null)||($harga<1)){
								die('<script language="javascript">	alert(\'BELUM ADA TARIF untuk tindakan : '.$tdkname.'\');	
								window.location.replace(\'?mod=laboratory_detail_inap_soap&c_vr='.$c_vr.'&pid='.$pid.'&regpid='.$regpid.'&diagnosa_s='.$diagnosa_s.'&diagnosa_o='.$diagnosa_o.'&diagnosa_a='.$diagnosa_a.'&diagnosa_p='.$diagnosa_p.'&height_2='.$height_2.'&weight='.$weight.'&bmi='.$bmi.'&bp='.$bp.'&pr='.$pr.'&textarea_2='.$textarea_2.'&'.MYSID.'\');
								</script>');
							}
						}
					}
				} 
			
				// ==================== END CEK TARIF ========================= //
				
				
				
				//ambil class pasien inap // ------ module pasien inap -----------
				
				$cito = $this->get_var('cito');
				$sql = "SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid=$regpid";
								
				$rs_regp = $base->dbquery($sql);
				$doc_id = $rs_regp->fields['doctor_id'];
				if ($doc_id == '') $doc_id = NULL;
										
				//insert into lab_order_chem
				$data['locid'] = $locid;
				$data['regpid'] = $regpid;
				$data['doctor_id'] = $doc_id;
				$data['tester_id'] = $_SESSION['userdata']->pid;
				$data['modify_id'] = $create_id;
				$data['create_id'] = $create_id;
				$data['hcid'] = $rs_hcid2;
				$data['status'] = $cito;
				$data['order_date']	= $tgl_order;
				$data['diag_klinik'] = $this->get_var('diag_klinik');
                
				$sqli[] = $base->db->getInsertSql($rs,$data);
			}
			elseif($mod == "act_setlab_jalan")
			{ 
			
				
				// ==================== BEGIN CEK TARIF ========================== //
						
				$sql_cek="SELECT A.fgid,A.req_hcid FROM regpatient A WHERE A.regpid='$regpid' AND A.pid='$pid'";				
				$fgid=$base->dbquery($sql_cek);
		
				$rs_fgid=$fgid->fields['fgid'];
				if($rs_fgid=='')$rs_fgid=1;
				$rs_hcid=$fgid->fields['req_hcid'];
		
				if($rs_hcid==NULL)
					$rs_hcid2=0;
				else
					$rs_hcid2=$rs_hcid;
				
							
				$string_a='lab';
				$lpid_arr = $this->get_var('p');
				foreach($lpid_arr as $lpid)
				{				
					$sq_cek3="SELECT B.fgid FROM laboratory_tarif B WHERE B.lpid=$lpid AND B.hcid=$rs_hcid2 AND B.fgid=$rs_fgid";
					$fgid_cek=$base->dbGetOne($sq_cek3);					
					if($fgid_cek<>$rs_fgid)
					{
						die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif').'\');window.location.replace(\'?mod=laboratory_detail_inap_soap&from='.$string_a.'&regpid='.$regpid.'&pid='.$pid.'\');</script>');		
					}
				} 
				
			
				// ==================== END CEK TARIF ========================= //
				
				
				// ---------- module pasien jalan -----------
				$data['locid'] = $locid;
				$data['regpid'] = $regpid;
				$data['doctor_id'] = $_SESSION['userdata']->pid;
				$data['modify_id'] = $create_id;
				$data['create_id'] = $create_id;
				$data['diag_klinik'] = $this->get_var('diag_klinik');
				$sqli[] = $base->db->getInsertSql($rs,$data);				
			}
			            
			//insert into note_patient
            $note['locid'] = $locid;
            $note['regpid'] = $regpid;
			$note['pid'] = $pid;
			$note['src'] = 'laboratorium';
			$note['description'] = 'Order Laboratorium';
            $note['create_id'] = $note['modify_id'] = $create_id;
						
			//insert into lab_order_chem_detail
			$lpid_arr = $this->get_var('p');
			
			//echo '<pre>';
			//print_r($lpid_arr);
			//echo '<pre>';
			
			$harga_arr = $this->get_var('harga_arr');
			foreach($lpid_arr as $lpid)
			{
			
				$harga = round($harga_arr[$lpid],0);
				$data['locid'] = $locid;
				$data['lpid'] = $lpid;
				$data['modify_id'] = $create_id;
				$data['create_id'] = $create_id;
				$data['harga_rujukan'] = $harga;
				$data['group_deases'] = $this->get_var('gr'.$lpid.'');
				$data['is_cito'] = ($cito)?'t':'f';
				$data['is_bill'] = true;
				$sql = "select * from laboratory_order_chem_detail where 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSql($rs,$data);      
								
				$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = $lpid";
				$rs_child = $base->dbquery($sql_child);
				while(!$rs_child->EOF)
				{
					$sqli[] = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill) 
															VALUES($locid,$lpid,".$rs_child->fields['lpid'].",$create_id,$create_id,0,false,false)";	
					$rs_child->moveNext();
				}
			} 
			
			$sql = "select * from note_patient where 1=2";
			$rs  = $base->dbQuery($sql);
			$sqli[] = $base->db->getInsertSql($rs,$note);
			
			//echo '<pre>';
			//print_r($sqli);
			//echo '<pre>';
			
            //$base->db->debug = false; # DEBUG			
			//$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			//$ins_gagal = 0;
			
			foreach($sqli as $k => $v)
			{
				//echo 'joko'.$v;
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					break;
				}
			}
			
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('D.E.B.U.G.');
			}
			
			if(!$ok)
			{
				$base->db->rollBackTrans();
				die("error : ".$v);
			}
			else
			{
				$base->db->commitTrans();
			}
						
			$base->kcfg['soft_error'] = false;
					
			if($this->get_var('from')=='lab')
			{
				die("<script language='javascript'>window.location.replace('?mod=laboratory_list_order&locid=".$locid."&action=edit&".MYSID."');window.close();</script>");
			}
			else
			{ // 77 
				if($temp_soap_inap!=0)
				{
					//die('test');
					die("<script language='javascript'>alert('Pemesanan Anda sudah berhasil diproses. Anda bisa menghubungi bagian lab untuk konfirmasi pemesanan Anda.');window.location.replace('?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&regpid=$regpid&pid=$pid&".MYSID."');</script>");				
				}
				else
				{
					die("<script language='javascript'>alert('Pemesanan Anda sudah berhasil diproses. Anda bisa menghubungi bagian lab untuk konfirmasi pemesanan Anda.');window.location.replace('?mod=laboratory_detail_inap_soap&temp_now=1&page=lab&regpid=$regpid&pid=$pid&".MYSID."');</script>");
				}
				
			}	
			
		}
	}/*}}}*/

	function sub_lab_laporan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lab_laporan_list.html');
		$pid = $this->get_var('pid');
		$d = new DateParse;
		$tpl->defineDynamicBlock('row');
		//static
		$rs_name = $base->dbquery("SELECT name_real,name_marga from person where pid='$pid'");
		$tpl->assign(array(
									'VNO_RM' =>$this->get_medical_record_id($pid),
									'VNAME_PATIENT' =>$rs_name->fields['name_real']." ".$rs_name->fields['name_marga'],
									'TITLE' =>$base->getLang('Laporan Data Laboratorium'),
									'NO_REG'			=>$base->getLang('No Registrasi'),
									'NO_RM'		=>$base->getLang('No. rekam medis'),
									'KODE_LAB' =>$base->getLang('No Order'),
									'NAME_PATIENT'   =>$base->getLang('Nama Pasien'),
									'ORDER_DATE'=>$base->getLang('Tanggal Order'),
									'DR_PERUJUK'=>$base->getLang('Perujuk'),
									'HASIL'=>$base->getLang('Hasil'),
									'TUTUP'=>$base->getLang('Tutup')
									));

		$sql	= "SELECT a.regpid,a.locid,a.order_date,a.doctor_id,b.referrer_name,b.referrer_dr,b.rdid,b.current_dept_nr,
							b.referrer_internal_dr,a.finish_date,b.is_inpatient,b.current_dept_nr,b.doctor_id AS doctor_rain
						 FROM lab_order_chem a,regpatient b,person c
						 WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.pid='$pid' 
						 ORDER BY a.locid DESC ";
//die($sql);
		$rs = $base->DbQuery($sql);
			
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
		}

		$ket = "Belum ada data... ";
			if($rs->EOF)
			{
				$tpl->assign(array(
									'row' => '',
									'KET' =>$ket
									));	
			}
			
			while(!$rs->EOF)
			{
				//pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "lab")||($rs_d->fields['dept_code'] == "odc"))
				{
					if($rs->fields['referrer_dr']=='Dokter BMC')
					{
						$dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
					}
					elseif($rs->fields['referrer_dr']=='Dari Luar')
					{
         		$dr_peminta = $rs->fields['referrer_name']; 
					}
					else
					{
         		$dr_peminta = $rs->fields['referrer_dr']; 
					}
				}
				else
				{
					$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
				}
				
      }
			
			//Kondisi untuk tombol fungsi
				if ($rs->fields['finish_date'])
					{
						$fungsi='';
					//	$note='<a href="?mod=lab_laporan_detail&locid='.$rs->fields['locid'].'&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&'.SID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'"> '.'</a>';
						$regpid=$rs->fields['regpid'];
						$locid=$rs->fields["locid"];
						$sid=MYSID;
						$note="<input type=\"button\" class=\"buttons\" value=\"Lihat Hasil\" onClick=\"window.location.replace('?mod=lab_laporan_detail&locid=$locid&pid=$pid&regpid=$regpid&$sid')\">";
					}	else {
						$note='';
						$fungsi=$base->getLang('Belum ada hasil laboratorium');
					}
				
				$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
				$tpl->assign('KET','');
				$tpl->assignDynamic('row',array(

													'VNO_REG'		=>$this->get_admit_id($rs->fields['regpid']),
													'VREGPID' =>$rs->fields['regpid'],
													//'VDR_PERUJUK' =>$this->_get_referrer_dr($base,$rs->fields['referrer_dr'],$rs->fields['regpid']),
													'VDR_PERUJUK' =>$dr_peminta,
													'VLAB_ID'		=>$this->get_admit_id($rs->fields['locid']),
													'VORDER_DATE'		=>$d->dbtstamp2stringlong($rs->fields['order_date']),
													'VNOTE'			=> $note,
													'VFUNGSI'		=> $fungsi
													));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}


		$this->tpl = $tpl;
	}/*}}}*/

	function sub_lab_laporan_detail($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('lab_laporan_detail.html');
		$d = new DateParse ;
		$tpl->defineDynamicBlock('row');
		$pid		= $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$locid  = $this->get_var('locid');
		if($locid == '')
		{
			die("".$base->getLang('Data Order Laboratorium tidak ditemukan/Hasil pemeriksaan belum ada')."");
		}
		// cek isi lap lab
		$rs_cek = $base->dbquery("select finish_date from lab_order_chem where locid='$locid'");
		$cek_finish = $rs_cek->fields['finish_date'];
	
		$sql	= "SELECT a.regpid,a.locid,a.doctor_id,b.referrer_dr,b.referrer_name,a.order_date,a.doctor_id,
						 a.finish_date,a.finish_note,b.current_dept_nr,b.referrer_internal_dr,b.is_inpatient,
						 b.current_dept_nr,b.doctor_id AS doctor_rain 
						 FROM lab_order_chem a,regpatient b,person c
						 WHERE a.regpid=b.regpid AND b.pid=c.pid AND b.pid='$pid' and locid='$locid'";
		$rs = $base->dbquery($sql);//echo $sql;
		
	//pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
      }
      else
      {
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "lab")||($rs_d->fields['dept_code'] == "odc"))
				{
					if($rs->fields['referrer_dr']=='Dokter BMC')
					{
						$dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
					}
					elseif($rs->fields['referrer_dr']=='Dari Luar')
					{
         		$dr_peminta = $rs->fields['referrer_name']; 
					}
					else
					{
         		$dr_peminta = $rs->fields['referrer_dr']; 
					}
				}
				else
				{
					$dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_id']);
				}
				
      }

		$tpl->assign(array(
			'VNO_REG'			=>$this->get_admit_id($rs->fields['regpid']),
			'VREGPID'			=>$rs->fields['regpid'],
			//'VDR_PERUJUK' =>$this->_get_referrer_dr($base,$rs->fields['referrer_dr'],$rs->fields['regpid']),
      'VDR_PERUJUK' =>$dr_peminta,
			'VLAB_ID'			=>$this->get_admit_id($rs->fields['locid']),
			'VORDER_DATE'	=>$d->dbtstamp2string($rs->fields['order_date']),
			'VNO_RM'			=>$this->get_medical_record_id($pid),
			'VFINISH_NOTE'=>$rs->fields['finish_note'],
			'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Detail Laporan Laboratorium'),
			'NO_REG'			=>$base->getLang('No Registrasi'),
			'KODE_LAB'		=>$base->getLang('No.Order'),
			'ORDER_DATE'	=>$base->getLang('Tgl Order'),
			'DR_PERUJUK'	=>$base->getLang('Perujuk'),
			'HASIL'				=>$base->getLang('Hasil'),
			'TUTUP'				=>$base->getLang('Tutup'),
			'Tutup'				=>$base->getLang('Tutup'),
			'SUMMARY'			=>$base->getLang('Kesimpulan'),
			'NAMA_PARAM'	=>$base->getLang('Parameter'),
			'NAMA_KAT'		=>$base->getLang('Jenis Tes'),
			'RESULT'			=>$base->getLang('Hasil Tes'),
			'NORMAL'			=>$base->getLang('Nilai Referensi'),
			'FINISH_NOTE' =>'&nbsp;'.$base->getLang('Catatan')."&nbsp;".":",
						
			));

		  $sql_param = "SELECT a.lodid,a.locid,b.finish_date,c.median,c.lo_critical,c.hi_critical,c.ltpid,e.lpgrname,d.lpname,a.result,a.result_note 
				FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e 
				WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' ";
			$rs = $base->dbquery($sql_param);

			$kosong = "<tr bgcolor=\"#EEEEEE\" valign=\"top\" align=\"center\" height=\"20\"><td colspan=\"5\" align=\"center\"><em>".$base->getLang('Belum ada hasil laboratorium')." !</td></tr>";
			$close= "window.location='?mod=lab_laporan&pid=".$pid."&".SID."'";
			
			($this->get_var('act')== 'jalan')? $tpl->assign('CLOSE_BUTTON',"window.close();" ):$tpl->assign('CLOSE_BUTTON',$close ) ;
			
			if($cek_finish == '')
			{
				$tpl->assign('row','');
				$tpl->assign('KOSONG',$kosong );
			}elseif($rs->EOF)
			{
				$tpl->assign('row','');
				$tpl->assign('KOSONG',$kosong );
			}
			elseif(!$rs->EOF)
			{	
				//die('stop');
				$tpl->assign('KOSONG','' );
				$no_res = '1';
				while(!$rs->EOF)
				{	
					/*
					if($rs->fields['result'] < $rs->fields['lo_critical']){
						$summary = "<font color=\"blue\">Rendah</font>";
					}elseif($rs->fields['result'] > $rs->fields['hi_critical']){
						$summary = "<font color=\"red\">Tinggi</font>";
					}else{
						$summary = "<font color=\"green\">Normal</font>";
					}
					*/
					($rs->fields['finish_date'] != '')? $finish = $d->dbtstamp2string($rs->fields['finish_date']): $finish ="Belum selesai";
					$tpl->assignDynamic('row',array(
						'VRESULT'	=>$rs->fields['result'],
						'VCAT_RESULT'	=>$rs->fields['result_note'],
						'VNO_PARAM'	=>$rs->fields['ltpid'],
						'VFINISH'	=>$finish,
						//'VNORMAL'	=>$rs->fields['lo_critical']." - ".$rs->fields['hi_critical'],
						'VNORMAL'	=>$rs->fields['median'],
						'VNAMA_PARAM'		=>$rs->fields['lpname'],
						//'VSUMMARY'    => $summary,
						'VNAMA_KAT'=>$rs->fields['lpgrname'],
						'VLODID'		=>$rs->fields['lodid'],
						'VNO'				=>$no_res
															));
					$tpl->parseConcatDynamic('row');
					$no_res++;
					$rs->moveNext();
				}	
			}
	
	$this ->tpl = $tpl;
	}/*}}}*/
	//----------private---------------
	function Get_Jumlah_Antri_Lab($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.locid) 
           FROM laboratory_order_chem a,regpatient b
           WHERE 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.order_date > (date (NOW())-interval '1 days') AND
            a.order_date < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/

	function _get_class($bed_nr,$base,$pid="",$regpid="")/*{{{*/
	{
		if ($bed_nr == '')
		{
			$arr_c[]='NULL';
			$arr_c[]='';
		}
		else
		{
      $sql = "SELECT a.hcid,a.class_name FROM hotel_class a,hotel_room b,hotel_bed c WHERE 
						(c.hbid=$bed_nr AND c.hrid=b.hrid AND b.hcid=a.hcid)";
      $rs = $base->dbquery($sql);
      $arr_c[]=$rs->fields['hcid'];
      $arr_c[]=$rs->fields['class_name'];
    }		
    return $arr_c;
		}/*}}}*/
		
		//tambahan untuk confirm oleh kasir (antio)
	function sub_lab_confirm_kasir($base)/*{{{*/
	{
	 	$tpl = $base->_get_tpl('laboratory_confirm_other.html');
		$tpl->defineDynamicBlock('row');
		$locid 	= $this->get_var('locid');
	    
		//$base->db->debug = true;		
	 	$is_valid =	$base->dbGetOne("SELECT is_valid FROM laboratory_order_chem WHERE locid='$locid'");
		$finish = $base->dbGetOne("SELECT finish_date FROM laboratory_order_chem WHERE locid='$locid'");
		
	 	$sqh = "SELECT 	c.regpid,b.locid,d.pid,c.nama_bebas,d.name_real
						, (select e.name_short from department e
						   where c.current_dept_nr=e.did) as asal_pasien
						, (select f.name_real from person f
						   where b.doctor_id=f.pid) as dokter
						, b.order_date, b.finish_date, c.ifirm_id,c.is_inpatient
						,c.current_bed_nr, b.status,(select name_real from person where pid = b.valid_by) as valid_name,
						b.valid_date,b.is_valid
						,(CASE WHEN c.fgid IS NULL THEN 1 ELSE c.fgid END) as fgid
				FROM    laboratory_order_chem b,regpatient c,person d
				WHERE   b.regpid=c.regpid AND c.pid=d.pid AND b.locid=".$locid;
		$rh = $base->dbQuery($sqh);
		
		if ($rh->fields['status'] == 'on')
		{
			$is_cito = true;			
			$x_cito = 1+(25/100);
		}
		else
		{
			$is_cito = false;			
			$x_cito = 1;
		}
		
		$sql_jamin = ($rh->fields['ifirm_id']!="")?",(SELECT 't' FROM insurance_exception f WHERE f.ifirm_id=".@intval($rs->fields['ifirm_id'])." AND f.bphid=4 AND f.service_id=a.ltpid) as tak_dijamin ":"";
		
		if($rh->fields['is_inpatient']=='t')
		{
			$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rh->fields['current_bed_nr']);
	 	}
		
		if($hcid=='') {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif where hcid=0 and lpid=d.lpid and fgid='.$rh->fields['fgid'].') as test_price, ';
			} else {
				$sql_tarif_baru = ' (select tarif from laboratory_tarif where hcid='.$hcid.' and lpid=d.lpid and fgid='.$rh->fields['fgid'].') as test_price, ';
			}
			
		$sql = "SELECT	a.lodid,a.locid,a.harga_rujukan,d.lpid, d.nreff, 
								d.is_rujukan,".$sql_tarif_baru."e.lpgrname,
								d.lpname,a.lab_prov,a.result,a.result_note,
								d.data,a.subdata,a.is_printable,d.lpsatuan,
								d.group_kode_brg, 
								d.lpid	".$sql_jamin."		
								,a.nnormal,a.nnormal_sub
								,a.is_cito
							FROM laboratory_order_chem_detail a,laboratory_order_chem b,laboratory_param d,lab_paramgroup e 
							WHERE a.locid=b.locid AND a.lpid=d.lpid AND d.lpgid=e.lpgid AND a.locid='$locid' 
							ORDER BY lodid";
					
		$rs = $base->dbQuery($sql);
	 	if(!$rs->EOF)
		{	
			 	$tpl->assign('KOSONG','' );
		 		while(!$rs->EOF)
				{	
					if(($is_valid=='f' || $is_valid==''))// kondisi belum confirm
					{
						
						if($is_inpatient=='t') 
						{
				 			$test_price =  $rs->fields['test_price'];
						} 
						else 
						{
				 			$test_price = $rs->fields['test_price'];
						}
						
						$vhrg_ruj =  round($test_price*$x_cito,0) ;
					 	$enable = '';
					}
					else // condisi udah confirm
					{	
						$test_price = ($rs->fields['harga_rujukan'] == '0')?  $rs->fields['test_price']:$rs->fields['harga_rujukan'];
						$vhrg_ruj = $this->format_money($base,$test_price*$x_cito);
						$enable = 'disabled';
					}
					
					//echo $x_cito.'/'.$vhrg_ruj;
				 	$tpl->assignDynamic('row',array(
						'VITEM'		=> $rs->fields['lpname'],
						'VPRICE'	=>  $vhrg_ruj,
						'VOPT'		=> "<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['lodid']."\"  onclick=\"checkAllFields(2);\" checked ".$enable."/>",
					));
					$tpl->parseConcatDynamic('row');
	 				$rs->moveNext();
				}	
		}
		//$base->db->debug=false;
		//echo $test_price.'/'.$is_valid;
		$tpl->assign(array(
				'locid'  => $locid,
				'vdisable'	=> $enable,
				'VCSTAT'	=> ($rh->fields['is_valid'] == 't')? 'Confirmed':'Not confirm',
				'VCBY'		=> ($rh->fields['is_valid'] == 't')?  $rh->fields['valid_name']: '-',
				'VCDATE'	=> ($rh->fields['is_valid'] =='t')?  date($rh->fields['valid_date']): '-',
				'TITLE_DETAIL'	=> $base->getLang('Detail Order'),
				'CONFIRM_STATUS'=> $base->getLang('Status Confirm'),
				'CONFIRM_BY'	=> $base->getLang('User confirm'),
				'CONFIRM_DATE'	=> $base->getLang('Tanggal Confirm'),
				'ITEM'			=> $base->getLang('Item'),
				'PRICE'			=> $base->getLang('Harga'),
		));
		$this ->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_lab_confirm_kasir($base) /*{{{*/
	{
			$row = $this->get_var('row');
			$locid = $this->get_var('locid');
			$pilih = $this->get_var('pilih');
		 	
			$sqlu = array();
			$query ='';
			foreach($pilih as $k => $v)
			{
				$query .= "'".$v."',";
			}	
			$query = substr($query, 0, strlen($query)-1);
			if($query != '')
			{
				$sqlu[] = "delete from lab_order_chem_detail where lodid not in (".$query.") and locid = ".$locid ;
			}
		 		
			// UPDATE lab_order_chem
			$data['doctor_id'] 	= $this->get_var('doctor_id');
			$data['tester_id'] 	= $this->get_var('tester_id');
			$data['is_valid'] 	= 't';
			$data['valid_by']	=  $_SESSION['userdata']->pid;
			$data['valid_date']	= date('Y-m-d H:i:s',time());
				
        	$sql = "SELECT is_valid,doctor_id,tester_id,status,valid_by,valid_date FROM lab_order_chem WHERE locid='$locid'";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getUpdateSql($rs,$data);
			
			$sql = 'SELECT regpid FROM lab_order_chem WHERE locid = ' . $locid;
			$regpid = $base->dbGetOne($sql);
			if ($regpid) 
			{
				 $sqlu[] = 'UPDATE note_patient ' .
					   'SET is_closed = \'t\' ' .
					   'WHERE  regpid = ' . $regpid . ' AND ' .
							  'locid = ' . $locid;
			}
						
			$base->kfgc['soft_error'] = true;
			$base->db->beginTrans();
			
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)break;
			}

			if(!$ok)
			{
				$base->db->rollBackTrans();
			}
			else
			{
				$base->db->CommitTrans();
			}
			$base->kfgc['soft_error'] = false;
			
			 $sqlpid = 'SELECT pid FROM regpatient WHERE regpid = ' . $regpid;
			 $pid 	= $base->dbGetOne($sqlpid);
			
			
			die("<script language='javascript'>window.close();window.opener.location.replace('?mod=patient_list_notes&regpid=$regpid&pid=$pid".MYSID."');</script>");
 
		} /*}}}*/
		
		
	//compare_result
	function sub_compare_result($base)/*{{{*/
	{
    $dt = new dateparse;
		$tpl = $base->_get_tpl("compare_result.html");
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('tanggal');
		
		$vpilih = $this->get_var('vpilih');
		$vlocid = $this->get_var('vlocid');
		$all = $this->get_var('all');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		if($vlocid=='') //ini dari pasien
		{
			$locid= '0';
			
			foreach($vpilih as $v => $k)
			{			
				if($k=='true')
					$locid.= ','.$v;
			}	
		}
		else   					//ini dari find resultd
		{
			$locid= $vlocid;
		}
				
		$tpl->assign(array(
			'PERBANDINGAN HASIL LAB' => $base->getlang('PERBANDINGAN HASIL LABORATORIUM'),
			'PILIH' => $base->getlang('PILIH'),
			'PARAMETER' => $base->getlang('PARAMETER'),
			'SATUAN' => $base->getlang('SATUAN'),
			'SID'			=> MYSID,
			'VALL' => $all,
			'REGPID' => $regpid,
			'PID'			=> $pid,
			'SUBMIT'								 => $base->getlang('Bandingkan Hasil dalam Grafik'),
			'VLOCID'		=> $locid,
		));
		
		//buat kolom tanggal ke samping
		$sql_result = "SELECT b.lpid,b.result, a.finish_date
									 FROM laboratory_order_chem a, laboratory_order_chem_detail b
									 WHERE a.locid = b.locid AND a.locid IN (".$locid.")
									 ORDER BY a.finish_date";
		$rs_result = $base->dbquery($sql_result);
		
		$result_arr =  array();
		
		if($rs_result->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VPILIH'			=> '',
				'VPARAMETER'	=> '',
				'VSATUAN'			=> '',
				'VRESULT'			=> '',
			));
		}
			
		while(!$rs_result->EOF)
		{
		
			if($result_arr[$rs_result->fields['finish_date']][$rs_result->fields['lpid']] != '')		
				$result_arr[$rs_result->fields['finish_date']][$rs_result->fields['lpid']] .= '<br/>'.$rs_result->fields['result'];			
			else
				$result_arr[$rs_result->fields['finish_date']][$rs_result->fields['lpid']] = $rs_result->fields['result'];
			
			if($last_tanggal != $rs_result->fields['finish_date'])
			{
				$tpl->assignDynamic('tanggal',array(
					'TANGGAL'			=> $dt->dbtstamp2string($rs_result->fields['finish_date']),
				));
				$tpl->parseConcatDynamic('tanggal');
			}			
			$last_tanggal = $rs_result->fields['finish_date'];
					
			$rs_result->moveNext();
		}		
				
		$sql = "SELECT * 
						FROM
							(SELECT DISTINCT c.lpid, c.lpname, c.lpsatuan,
										 (CASE WHEN c.is_header IS TRUE THEN 
													c.lpid
											ELSE
													d.lpid_parent
											END) as lpid_header, c.is_header, c.tipe_hasil
							FROM laboratory_order_chem a, laboratory_order_chem_detail b, laboratory_param c 
										LEFT JOIN laboratory_param_detail d ON c.lpid = d.lpid
							WHERE a.locid = b.locid AND b.lpid = c.lpid AND a.locid IN (".$locid.")) aa
						ORDER BY aa.lpid_header, aa.is_header DESC";		
		
		$rs = $base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$child = '';
		
			if($rs->fields['is_header']=='f' && $rs->fields['lpid_header'] != '' && $last_header == $rs->fields['lpid_header'])
				$lpname = '&nbsp;&nbsp; - '.$rs->fields['lpname'];
			else
				$lpname = '<strong>'.$rs->fields['lpname'].'</strong>';
			
			$vresult = '';
			
			foreach($result_arr as $k => $v)
			{
				$vresult .=  '<td align="center">'.$v[$rs->fields['lpid']].'</td>';
			}
			
			if($rs->fields['is_header']=='f' && $rs->fields['tipe_hasil']==1)
				$pilih = '<input name="lpid" id="lpid" type="radio" value="'.$rs->fields['lpid'].'" onClick="Update('.$rs->fields['lpid'].')" />';
			else
				$pilih = '';
				
			$tpl->assignDynamic('row',array(
				'VPILIH'			=>$pilih,
				'VPARAMETER'	=>$lpname,
				'VSATUAN'			=>$rs->fields['lpsatuan'],
				'VRESULT'			=>$vresult,
			));
			$tpl->parseConcatDynamic('row');
			
			$last_header = $rs->fields['lpid_header'];
			
			$rs->moveNext();
		}		
				
		$this->tpl = $tpl ;
	}/*}}}*/
	
	//compare_result
	function sub_compare_result_graphic($base)/*{{{*/
	{
    $dt = new dateparse;
		$tpl = $base->_get_tpl("compare_result_graphic.html");
		$lpid = $this->get_var('lpid');
		
		if($lpid == '')
		{
			die('<h1 align="center" color="#ff0000">Anda belum memilih test laboratorium</h1>');
		}
		
		$locid = $this->get_var('locid');
		$tpl->defineDynamicBlock('data');
		$tpl->defineDynamicBlock('data2');
		
		$tpl->assign(array(
			'PERBANDINGAN HASIL LAB' => $base->getlang('PERBANDINGAN HASIL LABORATORIUM DALAM GRAFIK'),
			'VSNAME'									=> $base->dbgetone('SELECT lpname FROM laboratory_param WHERE lpid = '.$lpid),
			'Date'									=> $base->getlang('Tanggal'),
			'QTY'									=> $base->getlang('Hasil'),
		));
		
		$sql = "SELECT a.result, b.finish_date, b.locid, a.lpid
						FROM laboratory_order_chem_detail a,laboratory_order_chem b 
						WHERE a.locid = b.locid AND a.lpid = ".$lpid." AND a.locid IN (".$locid.")
						ORDER BY b.finish_date,a.lodid ";
		$rs = $base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('data',array(
				'name1'			=> $dt->dbtstamp2string($rs->fields['finish_date']),
			));
			$tpl->parseConcatDynamic('data');
			
			$tpl->assignDynamic('data2',array(
				'VVALUE'			=>$rs->fields['result'],
			));
			$tpl->parseConcatDynamic('data2');
			
			$nilai_normal = explode('::',$this->_get_nilai_normal($base,$rs->fields['locid'],$rs->fields['lpid'],1,$rs->fields['result']));
			
			$nmin = $nilai_normal[0];
			$nmax = $nilai_normal[1];
			
			$rs->moveNext();
			
		}
		
		if($nmin=='' || $nmax == '')
			$linenilainormal = "<line Value='".$nmin.$nmax."' color='00FF00' alpha='30' displayValue='Nilai (".$nmin.$nmax.") 'rotateValues='1' />";		
		else
			$linenilainormal = "<line startValue='".$nmin."' endValue='".$nmax."'  isTrendZone='1' color='00FF00' alpha='30' displayValue='Normal (".$nmin.'-'.$nmax.")' rotateValues='1' />";
		
		$tpl->assign(array(
			'LINENILAINORMAL' => $linenilainormal,
			));
			
		$this->tpl = $tpl ;
	}/*}}}*/
}
?>
