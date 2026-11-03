<?php
/**
  * @author Jaya <jaya_studiocs@yahoo.com>
  * Edited By Jaya
  * last: Wed Jan 21 11:01:44 WIB 2004
*/
loadClass('dateparse');
class Radiologi extends Patient
{
  var $modname = 'Radiologi';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	function sub_detail_radio_jalan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('radiologi_detail_jalan.html');
		$d = new DateParse;
		$regpid = @intval($this->get_var('regpid'));
		$tpl->defineDynamicBlock('row');

		$tpl->assign(array(
			'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Data Hasil Pemeriksaan Radiologi'),
			'NO_PID'	=>	$base->getLang('No Rekam Medis'),
			'NO_REGPID'	=>	$base->getLang('No Registrasi'),					
			'TGL_REGISTRASI' =>	$base->getLang('Tanggal Order'),
			'NAMA'	=>	$base->getLang('Nama Pasien'),
			'NO_RADIO'	=>	$base->getLang('No Order'),						
			'NAMA_RADIO'	=>	$base->getLang('Jenis Pemeriksaan'),
			'TGL_SELESAI'	=>	$base->getLang('Tanggal Selesai'),
			'CAT_RESULT'	=>	$base->getLang('Notes/inital Findings'),
			'TUTUP'	=>	$base->getLang('Tutup'),
			'VREGPID'	=>	$regpid
			));

		$sql_header = "SELECT d.pid,c.regpid,a.roid,d.name_real,d.name_marga,a.tgl_order,a.tgl_selesai,a.diagnosa
				FROM radiologi_order a,regpatient c,person d 
				WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.regpid=$regpid";
		$rs = $base->dbquery($sql_header);
			
		$tpl->assign(array(
			'VNO_PID'	=>$this->get_medical_record_id($rs->fields['pid']),
			'VNO_REGPID'	=>$this->get_admit_id($rs->fields['regpid']),
			'VNO_ROID'	=>$rs->fields['roid'],
			'VNAMA'		=>$rs->fields['name_real']." ".$rs->fields['name_marga'],
			'VFINISH_NOTE'=>$rs->fields['diagnosa'],
			'VTGL_REGISTRASI'=>$d->dbtstamp2string($rs->fields['tgl_order'])
			));    
		$sql_radio = "SELECT d.pid,b.regpid,a.roid,c.jenis_periksa,d.name_real,a.tgl_order,a.tgl_selesai,a.diagnosa	FROM radiologi_order a,regpatient b,person d,radiologi_setup c WHERE a.regpid=b.regpid AND b.pid=d.pid AND a.regpid=$regpid AND c.rsid=a.rsid ORDER BY a.roid";

		$rs = $base->dbquery($sql_radio);
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$no_res = 0;
		while(!$rs->EOF)
		{
			if (!$rs->fields['tgl_selesai'])
			{
				$tgl_sls='belum belesai'.$base->getLang('belum selesai');
				$diagnosa='-';
			}
			else
			{
				$tgl_sls=$d->dbtstamp2string($rs->fields['tgl_selesai']);
				$diagnosa=$rs->fields['diagnosa'];
			}
			$tpl->assignDynamic('row',array(									
									'VNO_RADIO'			=>	$rs->fields['roid'],
									'VNAMA_RADIO'		=>	$rs->fields['jenis_periksa'],
									'VRESULT'		=>	$diagnosa,
									'VROID'		=>	$rs->fields['roid'],
									'VTGLSLS'=>	$tgl_sls
							));
			$tpl->parseConcatDynamic('row');
			$no_res++;
			$rs->moveNext();
		}
					
		$this->tpl = $tpl;
	}/*}}}*/

	// ============================ BEGIN SHORT CUT RADIOLOGI SOAP ================================ //
	
	function sub_radiologi_detail_inap_soap($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('radiologi_inap_soap.html');
		$tpl->defineDynamicBlock('row');
		
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$d = new dateparse;
		
		
		$tpl->assign(array(
			'NM_RADIO'=>$base->getlang('Tanggal Order'),
			'DIAGNOSA'=>$base->getlang('Hasil Diagnosa'),
			));
			
		
		$se = "SELECT * FROM radiologi_order_mst WHERE regpid=$regpid";
			$rs1 = $base->dbquery($se);
        	if ($rs1->EOF)
        	{
          		$tpl->assign('row','');
			    $tpl->assign('KET',$base->getLang('Data Masih Kosong'));
        	}
        	else
        	    $tpl->assign('KET','');
        	
				while (!$rs1->EOF)
				{
					if ($rs1->fields['tgl_selesai'])
					{
						// HASIL GTU LOCH....!
						
						$fungsi  ='<img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Laboratorium!').'" onclick="NewWindow(\'?mod=rad_laporan_detail_soap&romid='.$rs1->fields['romid'].'&pid='.$pid.'&regpid='.$rs1->fields['regpid'].'&SID='.MYSID.'\',\'popup_soap\',900,600,\'yes\');">';
						
						/*
						$fungsi='<a href="?mod=rad_laporan_detail&romid='.$rs1->fields['romid'].'&pid='.$pid.'&regpid='.$rs1->fields['regpid'].'&SID='.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Radiologi!').'"> '.'</a>';
						*/
						//$fungsi="";
					}
					else
					{      
						$romid=$rs1->fields['romid'];
						//Original Version //CEK LAGI ATUH ...!
						$fungsi=$base->getLang('Belum ada hasil radiologi');
						/*						
						$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=radiologi_cancel&pr=\'+MWJ_findObj(\'pr\').value+\'&textarea_2=\'+MWJ_findObj(\'textarea_2\').value+\'&bp=\'+MWJ_findObj(\'bp\').value+\'&bmi=\'+MWJ_findObj(\'bmi\').value+\'&weight=\'+MWJ_findObj(\'weight\').value+\'&height_2=\'+MWJ_findObj(\'height_2\').value+\'&diagnosa_p=\'+MWJ_findObj(\'diagnosa_p\').value+\'&diagnosa_a=\'+MWJ_findObj(\'diagnosa_a\').value+\'&diagnosa_o=\'+MWJ_findObj(\'diagnosa_o\').value+\'&diagnosa_s=\'+MWJ_findObj(\'diagnosa_s\').value+\'&c_vr=1&romid='.$romid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'500\',\'400\',\'yes\');return false();">';
					*/
						$fungsi .= '&nbsp;&nbsp;<img src="images/cancel_admission.gif" border="0" onclick="NewWindow(\'?mod=radiologi_cancel&c_vr=1&romid='.$romid.'&regpid='.$regpid.'&pid='.$pid.'\',\'rad_list_order_detail\',\'600\',\'400\',\'yes\');">';
					
					}
					
					$tpl->assignDynamic('row',array(
						'or_nop'	=>	$this->get_admit_id($rs1->fields['romid']),
						'VNAMA_RADIO'	=>	$d->dbtstamp2string($rs1->fields['tgl_order']),
						'VFUNGSI'	=>	$fungsi
						));
					$tpl->parseConcatDynamic('row');
					$rs1->moveNext();
				}
		
		
		
			
		$this->tpl=$tpl;	
	
	}/*}}}*/
		
	// ============================ END SHORTCUT RADIOLOGI SOAP =============================== //
	
	function sub_radiologi_detail_inap_soap_outpatient($base)/*{{{*/
	{
	
    		$d = new dateparse();
		$tpl = $base->_get_tpl('radiologi_inap_soap_outpatient.html');
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		//$base->db->debug=true;
		// ===== BEGIN TAMBAHAN
		
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$textarea_2=$this->get_var('textarea_2');
		   
		 $tpl->assign(array(
		 	'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'bmi'=>$bmi,  
		    'bp'=>$bp,  
		    'height_2'=>$height_2,  
		    'weight'=>$weight,  
		    'pr'=>$pr,  
		    'textarea_2'=>$textarea_2, 
			'regpid'=>$regpid,
			'pid'=>$pid, 
		   ));
		
		
		
		// ==== END TAMBAHAN
		
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
		(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
		(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
		(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
		,a.is_inpatient
		,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
		FROM regpatient a,person b WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		if($rs->fields['referrer_dr']=='Dokter SARIASIH')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Radiologi'),
					'NO_REG'		=>	$base->getLang('No Registrasi'),
					'NO_RM'			=>	$base->getLang('No. Rekam Medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'		=>	$base->getLang('Dokter Perujuk'),
					'KODE_RADIO'	=>	$base->getLang('No Order'),
					'NM_RADIO'		=>	$base->getLang('Tgl Order'),
					'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$name_dokter,
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
					));
		//ambil did dari tabel departement
			$sql = "SELECT did FROM department WHERE dept_code='rad'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];


				$sql = "SELECT * FROM radiologi_order_mst WHERE regpid=$regpid";
				$rs1 = $base->dbquery($sql);
        if ($rs1->EOF)
        {
          $tpl->assign('row1','');
			    $tpl->assign('KET',$base->getLang('belum ada data'));
        }
        else
        {
			    $tpl->assign('KET','');
        }
				while (!$rs1->EOF)
				{
					if ($rs1->fields['tgl_selesai'])
					{
						$fungsi='<a href="?mod=rad_laporan_detail&romid='.$rs1->fields['romid'].'&pid='.$pid.'&regpid='.$rs1->fields['regpid'].'&SID='.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Radiologi!').'"> '.'</a>';
						//$fungsi="";
					}
					else
					{      
						//Original Version
						$fungsi=$base->getLang('Belum ada hasil radiologi');
						$fungsi .= '&nbsp;&nbsp;<a title="'.$base->getLang('Hapus order radiologi').'" href="?mod=radiologi_cancel&regpid='.$regpid.'&romid='.$rs1->fields['romid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'cancel_rad\',\'500\',\'400\',\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
					}
					$tpl->assignDynamic('row1',array(
						'VKODE_RADIO'	=>	$this->get_admit_id($rs1->fields['romid']),
						'VNAMA_RADIO'	=>	$d->dbtstamp2string($rs1->fields['tgl_order']),
						//'VDIAGNOSA'	=>	$rs1->fields['diag_klinik'],
						'VFUNGSI'	=>	$fungsi,
						));
					$tpl->parseConcatDynamic('row1');
					$rs1->moveNext();
				}
/*        
			}
		}		
*/
		$this->tpl = $tpl;
	}/*}}}*/
	
	/*--------------Radiologi detail Inap------*/
	function sub_radiologi_detail_inap($base)/*{{{*/
	{
    		$d = new dateparse();
		$tpl = $base->_get_tpl('radiologi_inap.html');
		$tpl->defineDynamicBlock('row1');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		//print 'PID : ' . $pid;
		
		//$base->db->debug=true;
		// ===== BEGIN TAMBAHAN
		
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$textarea_2=$this->get_var('textarea_2');
		   
		 $tpl->assign(array(
		 	'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'bmi'=>$bmi,  
		    'bp'=>$bp,  
		    'height_2'=>$height_2,  
		    'weight'=>$weight,  
		    'pr'=>$pr,  
		    'textarea_2'=>$textarea_2, 
			'regpid'=>$regpid,
			'pid'=>$pid, 
		   ));
		
		
		
		// ==== END TAMBAHAN
		
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,b.photo,
		(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
		(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
		(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
		,a.is_inpatient
		,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
		FROM regpatient a,person b WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		if($rs->fields['referrer_dr']=='Dokter SARIASIH')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Radiologi'),
					'NO_REG'		=>	$base->getLang('No Registrasi'),
					'NO_RM'			=>	$base->getLang('No. Rekam Medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'		=>	$base->getLang('Dokter Perujuk'),
					'KODE_RADIO'	=>	$base->getLang('No Order'),
					'NM_RADIO'		=>	$base->getLang('Tgl Order'),
					'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$name_dokter,
					'PHOTO'	    =>	$this->show_person_photo($pid,$rs->fields['photo'],$width="100",$height="120"),
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
					));
		//ambil did dari tabel departement
			$sql = "SELECT did FROM department WHERE dept_code='rad'";
			$rs = $base->dbquery($sql);
			$curr_dept = $rs->fields['did'];


				$sql = "SELECT * FROM radiologi_order_mst WHERE regpid=$regpid";
				$rs1 = $base->dbquery($sql);
        if ($rs1->EOF)
        {
          $tpl->assign('row1','');
			    $tpl->assign('KET',$base->getLang('belum ada data'));
        }
        else
        {
			    $tpl->assign('KET','');
        }
				while (!$rs1->EOF)
				{
					if ($rs1->fields['tgl_selesai'])
					{
						$fungsi='<a href="?mod=rad_laporan_detail&romid='.$rs1->fields['romid'].'&pid='.$pid.'&regpid='.$rs1->fields['regpid'].'&SID='.MYSID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Radiologi!').'"> '.'</a>';
						//$fungsi="";
					}
					else
					{      
						//Original Version
						$fungsi=$base->getLang('Belum ada hasil radiologi');
						$fungsi .= '&nbsp;&nbsp;<a title="'.$base->getLang('Hapus order radiologi').'" href="?mod=radiologi_cancel&regpid='.$regpid.'&romid='.$rs1->fields['romid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'cancel_rad\',\'500\',\'400\',\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
					}
					
					if($rs1->fields['is_cito']=='t') $cito = '<font color="red"><b>[ CITO ]</b></font>';
					else $cito = '';
					
					$tpl->assignDynamic('row1',array(
						'VKODE_RADIO'	=>	$this->get_admit_id($rs1->fields['romid']),
						'VNAMA_RADIO'	=>	$d->dbtstamp2string($rs1->fields['tgl_order']).' '.$cito,
						//'VDIAGNOSA'	=>	$rs1->fields['diag_klinik'],
						'VFUNGSI'	=>	$fungsi,
						));
					$tpl->parseConcatDynamic('row1');
					$rs1->moveNext();
				}
/*        
			}
		}		
*/
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_radiologi_order_edit($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('radiologi_order_inap_edit.html');
			$tpl->defineDynamicBlock('row');
			$d = new DateParse;

			$tpl->assign(array(
							'TITLE_LIST_ORDER_DETAIL' =>$base->getLang('Radiologi Test Detail'),
							'NO_PID'	=>	$base->getLang('No Rekam Medis'),
							'NO_REGPID'	=>	$base->getLang('No Registrasi'),						
							'TGL_REGISTRASI' =>	$base->getLang('Tanggal Order'),
							'NAMA'	=>	$base->getLang('Nama Pasien'),
							'NO_RADIO'	=>	$base->getLang('No Radiologi'),						
							'NAMA_RADIO'	=>	$base->getLang('Nama Radiologi'),
							'TGL_SELESAI'	=>	$base->getLang('Tanggal Selesai'),
							'CAT_RESULT'	=>	$base->getLang('Diagnosa'),
							'CANCEL'	=>	$base->getLang('Batal'),
							'SUBMIT'	=>	$base->getLang('Submit'),
							'VREGPID'	=>	$regpid
						));
			$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
			$roid=$this->get_var('roid');
    	$tpl->Assign('VTGLREG',$tgls);			
			$sql_radio = "SELECT a.roid,c.jenis_periksa,a.tgl_order,a.tgl_selesai,a.diagnosa	FROM radiologi_order a,radiologi_setup c WHERE a.roid=$roid AND c.rsid=a.rsid";

			$rs = $base->dbquery($sql_radio);
			if($rs->EOF)
			{
				$tpl->assign('row','');
			}
			if(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
											'VTGL_SELESAI'		=>$rs->fields['tgl_selesai'],
											'VNO_RADIO'			=>$rs->fields['roid'],
											'VNAMA_RADIO'		=>$rs->fields['jenis_periksa'],
											'VRESULT'		=>$rs->fields['diagnosa'],
											'VROID'		=>$rs->fields['roid']
														));
				$tpl->parseConcatDynamic('row');
				$no_res++;
			}
			$tpl->assign(array(
									'PID'	=>	$this->get_var('pid'),
									'REGPID'	=>	$this->get_var('regpid')
							));

			
			$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_radiologi_order_inap_act($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$record_det['modify_id'] = $_SESSION['userdata']->pid;		
		$roid = $this->P['roid'];
		$tgl_selesai = $this->P['y'].'-'.$this->P['m'].'-'.$this->P['d'].' '.date("H:i:s");
		$record_det['tgl_selesai'] = $tgl_selesai;
		$record_det['diagnosa'] = $this->P['result_note'];
		$sql = "SELECT * FROM radiologi_order WHERE roid=$roid";
		$rs_radiologi = $base->db->Execute($sql);
		$sql_edit = $base->db->GetUpdateSQL($rs_radiologi,$record_det);			
		$rs = $base->dbQuery($sql_edit);
		
		die("<script language='javascript'>window.location.replace('?mod=radiologi_detail_inap&regpid=$regpid&pid=$pid&".MYSID."');</script>");
	}/*}}}*/
	
	function sub_list_radiologi($base)/*{{{*/
	{
		//$base->db->debug=true;
		//die ();
		
		$from	    = $this->get_var('from');
		if($from != 'radbebas'){
			$tpl = $base->_get_tpl('patient_radiologi_inap.html');
		}else{
			$tpl = $base->_get_tpl('patient_radiologi_inap_radbebas.html');
		}
		$tpl->defineDynamicBlock('row');
		$pid      = $this->get_var('pid');
		$regpid   = $this->get_var('regpid');
		$romid    = $this->get_var('romid');
		$temp_now = $this->get_var('temp_now',0); 
		$fgid = $this->get_var('fgid',1);
			
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');
		$weight     = $this->get_var('weight');
		$height_2   = $this->get_var('height_2');
		$bmi        = $this->get_var('bmi');
		$bp         = $this->get_var('bp');
		$pr         = $this->get_var('pr');
		$c_vr       = $this->get_var('c_vr',0);
		$textarea_2 = $this->get_var('textarea_2');
		if($c_vr==0)
		{
			$tpl->assign('VAR_P3',"window.close();");
		}
		else
		{
			$tpl->assign('VAR_P3',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}
		
		if($from != 'radbebas'){
			$ifirm = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
		}
		
		if($from=='kasir'){
			$kasir_only = '';
		}else{
			$kasir_only = 'none';
		}
		$sqlcombo = "select b.nama,b.pid	
					FROM doctor_dept a,list_dokter b	
					WHERE a.did=16 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
					ORDER BY nama";
		$rscombo = $base->dbQuery($sqlcombo);
		$vdokter_pemeriksa = $rscombo->getMenu2('tester_id','',false,false,$size=0, ' id="tester_id" class="textbox"');
		
		if($regpid)
		{		
			$hcid = $this->get_patient_default_hcid($base,$regpid);			
			$sqlclass = "select b.class_name,b.hcid	
						FROM hotel_class b	
						WHERE b.is_delete is not true
						ORDER BY b.class_name";						
			$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
		}
		else
		{
			$hcid = "0";
			$sqlclass = "select b.class_name,b.hcid	
					FROM hotel_class b	
					WHERE b.is_delete is not true
					AND hcid = 0
					ORDER BY b.class_name";		
			$periode_date = 'now()';
		}
		
		$rsclass = $base->dbQuery($sqlclass);
		$url = "?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&page=rad&regpid=$regpid&pid=$pid&".MYSID;
		
		$vclass  = $rsclass->getMenu2('hcid',$hcid,false,false,$size=0, ' id="hcid" class="textbox" ');
		
		if(!$ifirm) $ifirm = ""; 
		$upid = 0;


		if ($this->get_var('mod')=='radiologi_detail_inap'){
			$dissx 	= "";
			$disss  = "";
		}else{
			$dissx 	= 'disabled="disabled"';
			$disss  = "none";
		}

		$tpl->assign(array(
			'MYDATE1'		=> '',
			'DISX'			=> $dissx,
			'DISS'			=> $disss,
			'kasir_only' => $kasir_only,
			'dokter_pemeriksa'  => $base->getLang('Dokter Pemeriksa'),
			'vdokter_pemeriksa' => $vdokter_pemeriksa,
			
			'class'		 => $base->getLang('Kelas'),
			'vclass' 	 => $vclass,
			
			'ifirm'      => $ifirm,
			'diagnosa_s' => $diagnosa_s,
			'diagnosa_o' => $diagnosa_o,
			'diagnosa_a' => $diagnosa_a,
			'diagnosa_p' => $diagnosa_p,
			'bmi'        => $bmi,  
			'bp'         => $bp,  
			'height_2'   => $height_2,  
			'weight'     => $weight,  
			'pr'         => $pr,  
			'textarea_2' => $textarea_2, 
			'regpid'     => $regpid,
			'pid'        => $pid,
			'c_vr'       => $c_vr, 
			'temp_now'   => $temp_now,
			'asalmod'    => $this->get_var('mod'),
			'SUBTOTAL'   => $base->getLang('SUBTOTAL'),
			'NAMA_PASIEN'	=> $base->getLang('Pasien'),
			'VNAMA_PASIEN'     => $this->get_medical_record_id(intval($upid)),
			'Tambah baru'=> $base->getLang('Simpan Radiologi Order'),
			'NOCHECK'    => $base->getLang('Tindakan radiologi belum dipilih'),
			'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
			'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		// ====== END TAMBAHAN
		
		if($from != 'radbebas')
		{
			// BILA romid ada, brarti edit
			/* INITIALING data from db -------------------------------- */
			$arr_rsid = array();
			if($romid!='')
			{
				$action = "?mod=radiologi_popup&cmd=act_edit_order&romid=".$romid."&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
				$sql = "SELECT * FROM radiologi_order WHERE romid=".$romid;
				$rsd = $base->dbQuery($sql);
				while(!$rsd->EOF)
				{
					$arr_rsid[] = $rsd->fields['rsid'];
					$rsd->movenext();
				}
			}
			else
			{
				$action = "?mod=act_radio_inap&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
			}
			/* --------------------------------------------------------- */
		}
        	
		//icep 02012014
        $tester_id = $this->get_var('doctor_id');
		$doc_op = $this->get_var('doc_op');
        $sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a 
						 INNER JOIN emp b ON a.pid=b.pid 
						 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
						   AND a.is_dead='f'
						   AND c.did IN (SELECT did FROM department WHERE LOWER(dept_code)='rad') 
					 ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$rs_op = $base->dbquery($sql_drad);
		$DOC_OP = $rs_op->getMenu2('doc_op',$doc_op,true,false,0,'class="textbox" id="doc_op" style="width:250px" ');
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');

		$tpl->Assign(array(
			'VACTION' => $action,
			'PID'	  => $this->get_var('pid'),
			'REGPID'  => $this->get_var('regpid'),
			'FROM'	  => $this->get_var('from'),			
			'VTOTAL'  => 0,
			
			'Diagnosis_Klinik'		=> $base->getLang('Diagnosis Klinik'),
			'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
			'RADIOLOGI'				=> $base->getLang('radiologi'),
			'Permintaan_Test_Cito'	=> $base->getLang('Tipe Permintaan Tes Radiologi'),
			'CITO'					=> $base->getLang('CITO'),
			'Test_radiologi'		=> $base->getLang('tes radiologi'),
			'tidak_dijamin_perusahaan/asuransi'=>$base->getLang('tidak dijamin perusahaan/asuransi'),
			'Ya'					=>	$base->getLang('Ya'),
			'Tidak'						=>	$base->getLang('Tidak'),
			'Tambah'					=>	$base->getLang('Order'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'Dokter Pemeriksa' =>	$base->getLang('Dokter Pemeriksa'),//icep
			'CBDOKTER'	=> $DOC_LIST,//icep
			'CBDOKTEROP'						=> $DOC_OP,
			'MYDATE1'					=> date('d-m-Y'),
			'vjs'						=> date('H:i:s'),
		));

		$sql = "SELECT b.rgrid, COALESCE(b.rad_group_name,'') as grp, a.rsid, COALESCE(a.jenis_periksa, '') as jenis_periksa, a.is_reserve,
						(SELECT s.tarif_khusus 
						 FROM radiologi_tarif s where s.rsid =  a.rsid and s.fgid={$fgid} and s.hcid=0 AND 
						 		periode_start <= '".$periode_date."' AND s.is_active = 't' AND s.tarif_khusus >0
						 ORDER BY periode_start DESC
						 LIMIT 1) as vharg 
				FROM radiologi_setup a, radiologi_group b
				WHERE a.rgrid = b.rgrid AND a.is_active = 't'
				ORDER BY b.no_urut, b.rad_group_name, a.jenis_periksa";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{	  	
			$tpl->Assign('row','');
			$this->tpl = $tpl;
			return;
		}	
		if($from != 'radbebas'){
		$tpl3 = $base->_get_tpl('patient_radiologi_group2.html');
		}else{
		$tpl3 = $base->_get_tpl('patient_radiologi_group.html');
		}
	    $tpl3->defineDynamicBlock(array('row_1','row_2'));
		
	    $ordered_rsid = $this->check_same_ordered_item($base, $regpid, $prev_time=2);
	  	$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));		
		
		$vno = 1;
		$vrow_no = 0;
		$vrow = array('row_1','row_2');
		
		$count_data = $rs->RecordCount();
		$max_row    = round((@intval($count_data)) / 2 );
		
		if($rs->EOF) 
		{
			$tpl->assign(array(
			'row_1' =>  '',
			'row_2' =>  '',
			'row_3' =>  '',
			));
		}
		else
		{

			while (!$rs->EOF)
			{
				if($max_row < $vno) 
				{
					$vno = 1;
					$vrow_no++;
				} 
				if($curr_grp != $rs->fields['grp']){
					$grp_hidden = '';
				}else{
					$grp_hidden = ' none ';
				}
				if($rs->fields['is_reserve']=="t") 
				{
				//Cek apakah dia group radiologi atau bukan	
					$disable="disabled";
					foreach($_SESSION['userdata']->group as $k=>$v)
					{
						if($v=='43')
						{
							$disable="";
							break;
						}
						else
						{
							$disable="disabled";
						}
					}
					$bgcolor="#FE9576";
				}
				else 
				{
					$disable="";
					$bgcolor="#F5F5F5";
				}
				$checked = "";
				if(!empty($arr_rsid))
				{
					if(in_array($rs->fields['rsid'],$arr_rsid))
					{
						$checked = "checked";
					}
				}
				
				// Alert for ordered item
				$note = '';
				$alert = false;
				if(!empty($ordered_rsid))
				{
					if(in_array($rs->fields['rsid'],$ordered_rsid))
					{
						$note = '<strong>[<font color="#FF0000">ORDERED</font>]</strong>';
						$alert = true;
					}
				}
				if($from != 'radbebas'){
					$vharga = 0;
				}else{
					$vharga = $rs->fields['vharg'];
				}
				$tpl3->assign('GROUPS',$base->getLang('Nama Pemeriksaan Radiologi'));
				$val_vrow[$vrow_no] = 1;
				$tpl3->assignDynamic($vrow[$vrow_no], array(
					'EXCEPT'	=> $rs->fields['except']!=""?$rs->fields['jenis_periksa']:"",
					'RADIO'		=> $rs->fields['jenis_periksa'],
					'grp'		=> $rs->fields['grp'],
					'grp_hide'	=> $grp_hidden,
					'NOTE'		=> $note,
					'DISABLE'	=> $disable,
					'BGCOLOR'	=> $bgcolor,
					'RSID' 		=> $rs->fields['rsid'],
					'VHRG' 		=> $vharga,
					'VCHECKED'	=> $checked,
					'ALERT'		=> ($alert) ? 'yes' : '',
				));
				$tpl3->parseConcatDynamic($vrow[$vrow_no]);
				$curr_grp = $rs->fields['grp'];
				$vno++;
				$rs->moveNext();
			}
		}
		
		$tpl->assign('MAXELEMENT',$count_data);
		if($this->is_orderable($base,$regpid)==false && $this->get_var('from')<>'kasir')
		{
			$tpl->assignDynamic('row','P',"<h1><center><br><br><font color=red>".$this->error_message($base,1)."</font><br><br></center></h1>");
			$tpl->assign('VDISPLAY','none');
		}
		else
		{
			$tpl->assignDynamic('row','P',$tpl3->parsedPage());
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_radiologi_backup14des2010($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_radiologi_inap.html');
		$tpl->defineDynamicBlock('row');
		$pid      = $this->get_var('pid');
		$regpid   = $this->get_var('regpid');
		$romid    = $this->get_var('romid');
		$temp_now = $this->get_var('temp_now',0); 
			
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');
		$weight     = $this->get_var('weight');
		$height_2   = $this->get_var('height_2');
		$bmi        = $this->get_var('bmi');
		$bp         = $this->get_var('bp');
		$pr         = $this->get_var('pr');
		$c_vr       = $this->get_var('c_vr',0);
		$textarea_2 = $this->get_var('textarea_2');
		
		if($c_vr==0)
		{
			$tpl->assign('VAR_P3',"window.close();");
		}
		else
		{
			$tpl->assign('VAR_P3',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}

		$ifirm = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
		if(!$ifirm) $ifirm = ""; 
		
		$tpl->assign(array(
		'ifirm'      => $ifirm,
		'diagnosa_s' => $diagnosa_s,
		'diagnosa_o' => $diagnosa_o,
		'diagnosa_a' => $diagnosa_a,
		'diagnosa_p' => $diagnosa_p,
		'bmi'        => $bmi,  
		'bp'         => $bp,  
		'height_2'   => $height_2,  
		'weight'     => $weight,  
		'pr'         => $pr,  
		'textarea_2' => $textarea_2, 
		'regpid'     => $regpid,
		'pid'        => $pid,
		'c_vr'       => $c_vr, 
		'temp_now'   => $temp_now,
		'asalmod'    => $this->get_var('mod'),
		'SUBTOTAL'   => $base->getLang('SUBTOTAL'),
		'Tambah baru'=> $base->getLang('Simpan Radiologi Order'),
		'NOCHECK'    => $base->getLang('Tindakan radiologi belum dipilih'),
		'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
		'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
		'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		// ====== END TAMBAHAN
		
		// BILA romid ada, brarti edit
		/* INITIALING data from db -------------------------------- */
		$arr_rsid = array();
		if($romid!='')
		{
			$action = "?mod=radiologi_popup&cmd=act_edit_order&romid=".$romid."&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
			$sql = "SELECT * FROM radiologi_order WHERE romid=".$romid;
			$rsd = $base->dbQuery($sql);
			while(!$rsd->EOF)
			{
				$arr_rsid[] = $rsd->fields['rsid'];
				$rsd->movenext();
			}
		}
		else
		{
			$action = "?mod=act_radio_inap&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
		}
		/* --------------------------------------------------------- */

        
		$tpl->Assign(array(
		'VACTION' => $action,
		'PID'	  => $this->get_var('pid'),
		'REGPID'  => $this->get_var('regpid'),
		'FROM'	  => $this->get_var('from'),			
		'VTOTAL'  => 0,
		
		'Diagnosis_Klinik'		=> $base->getLang('Diagnosis Klinik'),
		'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
		'RADIOLOGI'				=> $base->getLang('radiologi'),
		'Permintaan_Test_Cito'	=> $base->getLang('Tipe Permintaan Tes Radiologi'),
		'CITO'					=> $base->getLang('CITO'),
		'Test_radiologi'		=> $base->getLang('tes radiologi'),
		'tidak_dijamin_perusahaan/asuransi'=>$base->getLang('tidak dijamin perusahaan/asuransi'),
		'Ya'					=>	$base->getLang('Ya'),
		'Tidak'						=>	$base->getLang('Tidak'),
		'Tambah'					=>	$base->getLang('Simpan'),
		'Tutup'						=>	$base->getLang('Tutup'),
		
		));

		$sql = "SELECT b.rgrid, COALESCE(b.rad_group_name,'') as grp, a.rsid, COALESCE(a.jenis_periksa, '') as jenis_periksa, a.is_reserve 
				FROM radiologi_setup a, radiologi_group b
				WHERE a.rgrid = b.rgrid
				ORDER BY b.no_urut, a.urutan";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{	  	
			$tpl->Assign('row','');
			$this->tpl = $tpl;
			return;
		}	

		$tpl3 = $base->_get_tpl('patient_radiologi_group2.html');
	    $tpl3->defineDynamicBlock(array('row_1','row_2'));
		
	    $ordered_rsid = $this->check_same_ordered_item($base, $regpid, $prev_time=2);
	  	$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));		
		
		$vno = 1;
		$vrow_no = 0;
		$vrow = array('row_1','row_2');
		
		$count_data = $rs->RecordCount();
		$max_row    = round((@intval($count_data)) / 2 );
	
		if($rs->EOF) 
		{
			$tpl->assign(array(
			'row_1' =>  '',
			'row_2' =>  '',
			'row_3' =>  '',
			));
		}
		else
		{

			while (!$rs->EOF)
			{
				if($max_row < $vno) 
				{
					$vno = 1;
					$vrow_no++;
				} 
				if($curr_grp != $rs->fields['grp']){
					$grp_hidden = '';
				}else{
					$grp_hidden = ' none ';
				}
				if($rs->fields['is_reserve']=="t") 
				{
				//Cek apakah dia group radiologi atau bukan	
					$disable="disabled";
					foreach($_SESSION['userdata']->group as $k=>$v)
					{
						if($v=='43')
						{
							$disable="";
							break;
						}
						else
						{
							$disable="disabled";
						}
					}
					$bgcolor="#FE9576";
				}
				else 
				{
					$disable="";
					$bgcolor="#F5F5F5";
				}
				$checked = "";
				if(!empty($arr_rsid))
				{
					if(in_array($rs->fields['rsid'],$arr_rsid))
					{
						$checked = "checked";
					}
				}
				
				// Alert for ordered item
				$note = '';
				$alert = false;
				if(!empty($ordered_rsid))
				{
					if(in_array($rs->fields['rsid'],$ordered_rsid))
					{
						$note = '<strong>[<font color="#FF0000">ORDERED</font>]</strong>';
						$alert = true;
					}
				}
				$tpl3->assign('GROUPS',$base->getLang('Nama Pemeriksaan Radiologi'));
				$val_vrow[$vrow_no] = 1;
				$tpl3->assignDynamic($vrow[$vrow_no], array(
				'EXCEPT'	=> $rs->fields['except']!=""?$rs->fields['jenis_periksa']:"",
				'RADIO'		=> $rs->fields['jenis_periksa'],
				'grp'		=> $rs->fields['grp'],
				'grp_hide'	=> $grp_hidden,
				'NOTE'		=> $note,
				'DISABLE'	=> $disable,
				'BGCOLOR'	=> $bgcolor,
				'RSID' 		=> $rs->fields['rsid'],
				'VHRG' 		=> '0',
				'VCHECKED'	=> $checked,
				'ALERT'		=> ($alert) ? 'yes' : '',
				));
				$tpl3->parseConcatDynamic($vrow[$vrow_no]);
				$curr_grp = $rs->fields['grp'];
				$vno++;
				$rs->moveNext();
			}
		}
    if($this->is_orderable($base,$regpid)==false && $this->get_var('from')<>'kasir')
    {
		$tpl->assignDynamic('row','P',"<h1><center><br><br><font color=red>".$this->error_message($base,1)."</font><br><br></center></h1>");
		$tpl->assign('VDISPLAY','none');
    }
    else
    {
	$tpl->assignDynamic('row','P',$tpl3->parsedPage());
    }
	$this->tpl = $tpl;
}/*}}}*/

	function sub_list_radiologi_backup13des2010($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_radiologi_inap.html');
		$tpl->defineDynamicBlock('row');
		$pid      = $this->get_var('pid');
		$regpid   = $this->get_var('regpid');
		$romid    = $this->get_var('romid');
		$temp_now = $this->get_var('temp_now',0); 
		//$base->db->debug=true;
		// ====== BEGIN TAMBAHAN
			
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');
		$weight     = $this->get_var('weight');
		$height_2   = $this->get_var('height_2');
		$bmi        = $this->get_var('bmi');
		$bp         = $this->get_var('bp');
		$pr         = $this->get_var('pr');
		$c_vr       = $this->get_var('c_vr',0);
		$textarea_2 = $this->get_var('textarea_2');
		
		if($c_vr==0)
		{
			$tpl->assign('VAR_P3',"window.close();");
		}
		else
		{
			$tpl->assign('VAR_P3',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}

		$ifirm = $base->dbGetOne("SELECT b.ifirm_id FROM person a,regpatient b WHERE b.regpid=$regpid AND a.pid=b.pid");
		if(!$ifirm) $ifirm = ""; 
		
		$tpl->assign(array(
		'ifirm'      => $ifirm,
		'diagnosa_s' => $diagnosa_s,
		'diagnosa_o' => $diagnosa_o,
		'diagnosa_a' => $diagnosa_a,
		'diagnosa_p' => $diagnosa_p,
		'bmi'        => $bmi,  
		'bp'         => $bp,  
		'height_2'   => $height_2,  
		'weight'     => $weight,  
		'pr'         => $pr,  
		'textarea_2' => $textarea_2, 
		'regpid'     => $regpid,
		'pid'        => $pid,
		'c_vr'       => $c_vr, 
		'temp_now'   => $temp_now,
		'asalmod'    => $this->get_var('mod'),
		'SUBTOTAL'   => $base->getLang('SUBTOTAL'),
		'Tambah baru'=> $base->getLang('Simpan Radiologi Order'),
		'NOCHECK'    => $base->getLang('Tindakan radiologi belum dipilih'),
		'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
		'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
		'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		// ====== END TAMBAHAN
		
		// BILA romid ada, brarti edit
		/* INITIALING data from db -------------------------------- */
		$arr_rsid = array();
		if($romid!='')
		{
			$action = "?mod=radiologi_popup&cmd=act_edit_order&romid=".$romid."&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
			$sql = "SELECT * FROM radiologi_order WHERE romid=".$romid;
			$rsd = $base->dbQuery($sql);
			while(!$rsd->EOF)
			{
				$arr_rsid[] = $rsd->fields['rsid'];
				$rsd->movenext();
			}
		}
		else
		{
			$action = "?mod=act_radio_inap&from=".$this->get_var('from')."&pid=".$pid."&regpid=".$regpid."";
		}
		/* --------------------------------------------------------- */

        
		$tpl->Assign(array(
		'VACTION' => $action,
		'PID'	  => $this->get_var('pid'),
		'REGPID'  => $this->get_var('regpid'),
		'FROM'	  => $this->get_var('from'),			
		'VTOTAL'  => 0,
		
		'Diagnosis_Klinik'		=> $base->getLang('Diagnosis Klinik'),
		'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
		'RADIOLOGI'				=> $base->getLang('radiologi'),
		'Permintaan_Test_Cito'	=> $base->getLang('Tipe Permintaan Tes Radiologi'),
		'CITO'					=> $base->getLang('CITO'),
		'Test_radiologi'		=> $base->getLang('tes radiologi'),
		'tidak_dijamin_perusahaan/asuransi'=>$base->getLang('tidak dijamin perusahaan/asuransi'),
		'Ya'					=>	$base->getLang('Ya'),
		'Tidak'						=>	$base->getLang('Tidak'),
		'Tambah'					=>	$base->getLang('Simpan'),
		'Tutup'						=>	$base->getLang('Tutup'),
		
		));
    //lab test group
	$sql = "select ifirm_id from regpatient where regpid='$regpid'";
	$ifirm_id = $base->dbGetOne($sql);
	if($ifirm_id!="")
	{
		$sql_except = "(select b.service_id from insurance_exception b where b.bphid=5 and b.ifirm_id=$ifirm_id and b.service_id=a.rsid) as except,";
	}
    $sql = "SELECT $sql_except 
					a.rsid, (COALESCE(b.rad_group_name, '') || ' - ' || COALESCE(a.jenis_periksa, '')) as jenis_periksa,a.is_reserve 
			FROM radiologi_setup a, radiologi_group b
			WHERE a.rgrid = b.rgrid
			ORDER BY upper(trim(a.jenis_periksa))";
			//echo $sql;
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {	  	
      $tpl->Assign('row','');
      $this->tpl = $tpl;
      return;
    }	

		$tpl3 = $base->_get_tpl('patient_radiologi_group2.html');
	    $tpl3->defineDynamicBlock('row');
		
	    $ordered_rsid = $this->check_same_ordered_item($base, $regpid, $prev_time=2);
	  	/*$tpl->assign(array(
			'KETERANGAN'	=>	$base->getLang('Keterangan'),			'Untuk_Pemesanan_item_yang_berwarna_merah_memerlukan_perjanjian_terlebih_dahulu,_silahkan_hubungi_unit_radiologi_bersangkutan' => 	$base->getLang('Keterangan'),
			));*/

		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));		
/*		
		if($base->dbGetOne("SELECT is_discharged FROM regpatient WHERE regpid=$regpid") == 't')
		{
			if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'")&&($pid!='0'))
			 {
					$tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
			 }else{
					$tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
			 }
		}
		else
		{
				$tpl->assign('DISABLE','');
		}
*/

		while (!$rs->EOF)
		{
			if($rs->fields['is_reserve']=="t") 
			{
			//Cek apakah dia group radiologi atau bukan	
				$disable="disabled";
				foreach($_SESSION['userdata']->group as $k=>$v)
				{
					if($v=='43')
					{
						$disable="";
						break;
					}
					else
					{
						$disable="disabled";
					}
                }
				//$disable="disabled";
				//$disable="";
				$bgcolor="#FE9576";
			}
			else 
			{
				$disable="";
				$bgcolor="#F5F5F5";
			}
			// FOR edit only
			$checked = "";
			if(!empty($arr_rsid))
			{
				if(in_array($rs->fields['rsid'],$arr_rsid))
				{
					$checked = "checked";
				}
			}
			
			// Alert for ordered item
			$note = '';
			$alert = false;
			if(!empty($ordered_rsid))
			{
				if(in_array($rs->fields['rsid'],$ordered_rsid))
				{
					$note = '<strong>[<font color="#FF0000">ORDERED</font>]</strong>';
					$alert = true;
				}
			}
			$tpl3->assign('GROUPS',$base->getLang('Nama Pemeriksaan Radiologi'));
			$tpl3->assignDynamic('row',array(
			'EXCEPT'	=> $rs->fields['except']!=""?$rs->fields['jenis_periksa']:"",
			'RADIO'		=> $rs->fields['jenis_periksa'],
			'NOTE'		=> $note,
			'DISABLE'	=> $disable,
			'BGCOLOR'	=> $bgcolor,
			'RSID' 		=> $rs->fields['rsid'],
			'VHRG' 		=> '0',
			'VCHECKED'	=> $checked,
			'ALERT'		=> ($alert) ? 'yes' : '',
			));
			$tpl3->parseConcatDynamic('row');
			$rs->moveNext();
    	}
		if($this->is_orderable($base,$regpid)==false && $this->get_var('from')<>'kasir')
		{
			$tpl->assignDynamic('row','P',"<h1><center><br><br><font color=red>".$this->error_message($base,1)."</font><br><br></center></h1>");
			$tpl->assign('VDISPLAY','none');
		}
		else
		{
		$tpl->assignDynamic('row','P',$tpl3->parsedPage());
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_radiologi_detail_inap($base)/*{{{*/
	{
		// $base->db->debug = true; # DEBUG
		$pid           = $this->get_var('pid');
		$regpid_parent = $this->get_var('regpid');
		$ref_notes     = $this->get_var('ref_notes');
		$cito          = $this->get_var('cito');
		($cito=='on')? $cito = 't' : $cito = 'f';
		//die($cito);
		$jml           = $this->Get_Jumlah_Antri_Radiologi($base);
    	$num           = $jml+1;
		$no_urut       = $num;
		$create_id     = $_SESSION['userdata']->pid;
		
		// ==== BEGIN TAMBAHAN
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');
		$weight     = $this->get_var('weight');
		$height_2   = $this->get_var('height_2');
		$bmi        = $this->get_var('bmi');
		$bp         = $this->get_var('bp');
		$pr         = $this->get_var('pr');
		$c_vr       = $this->get_var('c_vr',0);
		$textarea_2 = $this->get_var('textarea_2');
		$temp_soap_outpatient = $this->get_var('temp_soap_outpatient',0);
		// === END TAMBAHAN
        $asalmod = $this->get_var('asalmod');
        	
		$doctor_id = $this->get_var('doctor_id');//icep
		$doc_op = $this->get_var('doc_op','NULL');


		$tgl_o = $this->get_var('tgl_o', date('d-m-Y')); 
		$js = $this->get_var('js', date('H:i:s'));
		
		$tgl_o = $tgl_o.' '.$js;		

		//ambil class pasien inap
		$sql = "SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid=$regpid_parent";
		$rs  = $base->dbquery($sql);
		
		//erik
		//$class_arr = $this->_get_class($rs->fields['current_bed_nr'],$base,$pid,$regpid_parent);
		$hcid = $this->get_var('hcid',0);
		$class_arr[0] = $hcid;
		$class_arr[1] = $base->dbGetOne("SELECT a.class_name FROM hotel_class a WHERE a.hcid = $hcid");
		//end erik
		
		$doc_id    = $rs->fields['doctor_id'];
		if($doc_id == '') $doc_id = 'NULL';
		
		//erik 7 jan 2011
		if($this->get_var('from')=='kasir'){
			$tester_id = $this->get_var('tester_id');
		}else{
			//$tester_id = '';
			$tester_id = $doctor_id; //edit icep 020114
		}
		
		if($this->get_var('p')=="")
		{
			echo"
			<script language=javascript>
			alert(\"".$base->getLang('PERHATIAN')." ! \\n \\n ".$base->getLang('ANDA BELUM MEMILIH JENIS PERMINTAAN RADIOLOGI UNTUK PEMESANAN')." \\n \\n ".$base->getLang('Pilih terlebih dahulu jenis permintaan radiologi yang akan dipesan, kemudian tekan tombol PESAN')." \");
			window.location.replace('?mod=$asalmod&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');</script>";
		}
		else
		{
		
			$romid    = $this->get_var('romid');
			$rsid_arr = $this->get_var('p');
			if(strtolower($asalmod)==strtolower("radiologi_list_order")){
				$url = "?mod=radiologi_list_order&romid=".$romid."&regpid=".$regpid_parent."&action=edit&".MYSID;        
			}else{
				$url = '?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid."&".MYSID;
			}	
			// ============================ BEGIN CEK TARIF =========================== //
			//foreach($rsid_arr as $rsid)
			//{
			//	$this->_cek_tarif_radiologi($base,$regpid_parent,$rsid,$url);
			//}
			// ============================ END CEK TARIF =========================== //
		
			$ok = true;
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ins_failed = 0;			
      		$vrom = $base->dbGetOne("select nextval('radiologi_order_mst_romid_seq')");
			//$sql_inst = "INSERT INTO radiologi_order_mst(romid,regpid,tester_id,diag_klinik,is_cito,perujuk_id,no_photo) VALUES ($vrom,$regpid_parent,".$doc_id.",'{$ref_notes}','{$cito}',".$doc_id.",$vrom)";
			//revisi by erik 7 jan 2011
/*
			if($tester_id=='')
				$sql_inst = "INSERT INTO radiologi_order_mst(romid,regpid,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,$regpid_parent,'{$ref_notes}',".$doc_id.",$vrom)";
			else
				$sql_inst = "INSERT INTO radiologi_order_mst(romid,regpid,tester_id,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,$regpid_parent,".$tester_id.",'{$ref_notes}',".$doc_id.",$vrom)";
			
*/
			if($tester_id=='')
				$sql_inst = "INSERT INTO radiologi_order_mst(romid,tgl_order,regpid,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,'{$tgl_o}',$regpid_parent,'{$ref_notes}',".$doc_id.",$vrom)";
			else
				$sql_inst = "INSERT INTO radiologi_order_mst(romid,tgl_order,regpid,tester_id,diag_klinik,perujuk_id,no_photo) VALUES ($vrom,'{$tgl_o}',$regpid_parent,".$tester_id.",'{$ref_notes}',".$doc_id.",$vrom)";

			if($ok) $ok = $base->dbquery($sql_inst);
			$ins_failed += (!$ok) ? 1 : 0;
	
			// Ambil romid yang baru di input
			$sql_romid="SELECT currval('radiologi_order_mst_romid_seq') as maks_romid";
			$rs_romid = $base->dbquery($sql_romid);
			$romid = $rs_romid->fields['maks_romid'];
			
	
			//insert into radiologi_order
			$rsid_arr = $this->get_var('p');
			$read = $this->get_var('read');//icep
			/*
			foreach($rsid_arr as $rsid)
			{			
				$class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];				
				//$sql = "INSERT INTO radiologi_order(regpid,tester_id,rsid,hcid,modify_id,create_id,romid) VALUES('$regpid_parent',$doc_id,'$rsid',".$class_arr[0].",$create_id,$create_id,$romid)";
				//rev by erik jg 7 jan 2011
				if($tester_id=='')
					$sql = "INSERT INTO radiologi_order(regpid,rsid,hcid,modify_id,create_id,romid,is_cito) VALUES('$regpid_parent','$rsid',".$class_arr[0].",$create_id,$create_id,$romid,'{$cito}')";
				else
					$sql = "INSERT INTO radiologi_order(regpid,tester_id,rsid,hcid,modify_id,create_id,romid,is_cito) VALUES('$regpid_parent',$tester_id,'$rsid',".$class_arr[0].",$create_id,$create_id,$romid,'{$cito}')";
				if($ok) $ok = $base->dbquery($sql);
				else break;
				$ins_failed += (!$rs) ? 1 : 0;
			}*/
			//update icep, 020114
            foreach($rsid_arr as $k=>$v)
			{			
				$class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];
                /*
      		    $jenis_periksa = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=".$v);
      		    echo " rsid=".$v." ".$jenis_periksa." read=".$read[$k];
                echo "<br/>";/*/
				
                //jika read=t maka is_notread = f, jika read = f maka is_notread = t, artinya cost_dr nya tidak di isi, saler_rs = amount + potongan
				// is read ada di menu edit result aja, dari depan mah ngga tau
                $is_notread = 'f';
					
				if($tester_id=='')
					$sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,hcid,modify_id,create_id,romid,is_cito,is_notread,doc_op) VALUES('$regpid_parent','{$tgl_o}','$v',".$class_arr[0].",$create_id,$create_id,$romid,'{$cito}','$is_notread', $doc_op)";
				else
					$sql = "INSERT INTO radiologi_order(regpid,tgl_order,tester_id,rsid,hcid,modify_id,create_id,romid,is_cito,is_notread, doc_op) VALUES('$regpid_parent','{$tgl_o}',$tester_id,'$v',".$class_arr[0].",$create_id,$create_id,$romid,'{$cito}','$is_notread', $doc_op)";

				if($ok) $ok = $base->dbquery($sql);
				else break;
                $ins_failed += (!$rs) ? 1 : 0;
			}
			
			# Di pakai jika tidak ada konfirmasi tindakan
			$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
			if($cek_ada_konfirmasi == 'f' || $this->get_var('from')=='kasir') {
				$recConfirm['is_valid'] = 't';
				$recConfirm['confirmation_time'] = 'NOW()';
				$sql = "select * from radiologi_order_mst where romid = $romid";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSql($rs,$recConfirm);
				if ($ok) $ok = $base->dbQuery($sqli);
				$data['is_closed'] = 't';
			}else{
				$recConfirm['is_valid'] = 'f';
				$data['is_closed'] = 'f';
			}
			
			//insert into note_patient
			$data['pid'] = $pid;
			$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
			$data['src'] = 'Radiologi';
			$data['description'] = 'Radiologi Test Order';
			$data['regpid'] = $regpid_parent;
			$data['romid'] = $romid;
			
			$sql = 'SELECT * FROM note_patient WHERE 1=2';
			$rs  = $base->dbQuery($sql);
			$sql = $base->db->getInsertSql($rs, $data);
			if($ok) $ok = $base->dbQuery($sql);

			// Send Satusehat radencounter after successful auto-confirmation
			if($ok && ($cek_ada_konfirmasi == 'f' || $this->get_var('from')=='kasir')) {
				try {
					require_once __DIR__ . '/../../../satusehat/satusehat.inc.php';
					loadclass('modules.pacs');
					$pacs = new pacs($base);
					$pacs->_send_satusehat_radencounter($base, $regpid_parent);
				} catch (\Throwable $th) {
					// Ignore Satusehat errors so order creation flow is not blocked
				}
			}
			
			if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();
				die('DEBUG ERROR');
			} 
			else
			{
				 $base->db->commitTrans();
			}
			$base->kcfg['soft_error'] = false;
			
			if($this->get_var('from')=='rad') 
			{
                if(strtolower($asalmod)==strtolower("radiologi_detail_inap_soap_outpatient")){
                    die('<script language="javascript">alert(\''.$base->getLang('Tambah berhasil').'\');window.location.replace(\'?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid.'\');</script>');
                }else{
                    die("<script language='javascript'>window.location.replace('?mod=radiologi_list_order&romid=".$romid."&regpid=".$regpid_parent."&action=edit&".MYSID."');window.close();</script>");        
                }
			}
			elseif($this->get_var('from')=='kasir')
			{
				die('<script language="javascript">
							alert(\'Pemesanan Anda sudah berhasil diproses. Anda bisa menghubungi bagian radiologi untuk konfirmasi pemesanan Anda.\');
							window.opener.opener.location.reload();
							window.opener.location.reload();
							window.close();
					 </script>');
			}
			else
			{				
					//if($temp_soap_outpatient!=0)
					//{
						die("<script language='javascript'>alert('Pemesanan Anda sudah berhasil diproses. Anda bisa menghubungi bagian Radiologi untuk konfirmasi pemesanan Anda.');window.location.replace('?mod=$asalmod&temp_now=1&page=rad&regpid=$regpid_parent&pid=$pid&".MYSID."');</script>");
					/*}
					else
					{
						 die("<script language='javascript'>window.location.replace('?mod=radiologi_detail_inap_finish&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');</script>");
					}*/		
			}
		}
	}/*}}}*/
    
    //function sub_act_radiologi_detail_inap_old($base)/*{{{*/
	/*{
		$base->db->debug = false; /// TESTING ATUH
		#die('test');
		$pid = $this->get_var('pid');
		$regpid_parent = $this->get_var('regpid');
		$ref_notes = $this->get_var('ref_notes');
		$cito = $this->get_var('cito');
		$jml = $this->Get_Jumlah_Antri_Radiologi($base);
    	$num = $jml+1;
		$no_urut = $num;
		$create_id = $_SESSION['userdata']->pid;
		
		// ==== BEGIN TAMBAHAN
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
		
		$temp_soap_outpatient=$this->get_var('temp_soap_outpatient',0);
		// === END TAMBAHAN
		
		//asalmodul
        $asalmod = $this->get_var('asalmod');
        
		//ambil class pasien inap
		$sql = "SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid=$regpid_parent";
		$rs = $base->dbquery($sql);
		$class_arr=$this->_get_class($rs->fields['current_bed_nr'],$base);
		$doc_id = $rs->fields['doctor_id'];
		if ($doc_id == '') $doc_id = 'NULL';
		//die("test : ".$doc_id);
		if($this->get_var('p')=="")
		{
			echo"
			<script language=javascript>
			alert(\"".$base->getLang('PERHATIAN')." ! \\n \\n ".$base->getLang('ANDA BELUM MEMILIH JENIS PERMINTAAN RADIOLOGI UNTUK PEMESANAN')." \\n \\n ".$base->getLang('Pilih terlebih dahulu jenis permintaan radiologi yang akan dipesan, kemudian tekan tombol PESAN')." \");
			window.location.replace('?mod=$asalmod&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');
			</script>
			";
		}
		else
		{
		
		
		// ============================ BEGIN CEK TARIF =========================== //			
			$romid=$this->get_var('romid');
    if ($this->get_admit_type($base,$regpid_parent) == 1)
      {
        $sql_cek = "SELECT a.fgid,0 AS hcid FROM regpatient a WHERE a.regpid=$regpid_parent
        AND a.pid=$pid";
      }
      else //rawin
      {
			$sql_cek=
            "SELECT A.fgid, D.hcid
            FROM regpatient A, hotel_bed B, hotel_room C, hotel_class D
            WHERE A.regpid='$regpid_parent' AND A.pid='$pid' AND
              A.current_bed_nr = B.hbid AND
              B.hrid = C.hrid AND
              C.hcid = D.hcid";
      }
			$fgid=$base->dbquery($sql_cek);
		
			$rs_fgid=$fgid->fields['fgid'];
			$rs_hcid=$fgid->fields['req_hcid'];
					
			if($rs_hcid==NULL)
				$rs_hcid2=0;
			else
				$rs_hcid2=$rs_hcid;
				
			if($rs_fgid=='') $rs_fgid = 1;
					
			$string_a='rad';
			$rsid_arr = $this->get_var('p');
            
			if($rs_hcid==NULL)
            	die('<script language="javascript">alert(\''.$base->getLang('Belum Ada Tarif untuk kelas ini').'\');window.location.replace(\'?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid.'\');</script>');
				//$rs_hcid2=0;
			else
				$rs_hcid2=$rs_hcid;
                
			foreach($rsid_arr as $rsid)
			{
 			
				$check_sql = "select d.tarif_khusus from radiologi_tarif d where d.hcid=$rs_hcid2 and d.rsid=$rsid and d.fgid=$rs_fgid";
				$cs = $base->dbGetone($check_sql);	
                if($cs<1) {
					die('<script language="javascript">alert(\''.$base->getLang('Tarif bernilai nol. Silahkan setting tarif dahulu').'\');window.location.replace(\'?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid.'\');</script>');
				} 
			}
                        
			
					
		// ============================ END CEK TARIF =========================== //
		
			$ok = true;
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ins_failed = 0;			
      		$vrom = $base->dbGetOne("select nextval('radiologi_order_mst_romid_seq')");
			$sql_inst="INSERT INTO radiologi_order_mst(romid,regpid,tester_id,diag_klinik,is_cito,perujuk_id,no_photo) VALUES ($vrom,$regpid_parent,".$doc_id.",'{$ref_notes}','{$cito}',".$doc_id.",$vrom)";			
			if($ok) $ok = $base->dbquery($sql_inst);
			$ins_failed += (!$ok) ? 1 : 0;
	
			// Ambil romid yang baru di input
			$sql_romid="SELECT currval('radiologi_order_mst_romid_seq') as maks_romid";
			$rs_romid = $base->dbquery($sql_romid);
			$romid = $rs_romid->fields['maks_romid'];
	
			//insert into note_patient
			$data['pid'] = $pid;
			$data['create_id'] = $data['modify_id'] = $_SESSION['userdata']->pid;
			$data['src'] = 'Radiologi';
			$data['description'] = 'Radiologi Test Order';
			$data['regpid'] = $regpid_parent;
			$data['romid'] = $romid;
			$sql = 'SELECT * FROM note_patient WHERE 1=2';
			$rs  = $base->dbQuery($sql);
			$sql = $base->db->getInsertSql($rs, $data);
			if($ok) $ok = $base->dbQuery($sql);
	
			//insert into radiologi_order
			$rsid_arr = $this->get_var('p');
			foreach($rsid_arr as $rsid)
			{			
				$class_arr[0] = ($class_arr[0]=='NULL') ? 0 : $class_arr[0];				
				$sql = "INSERT INTO radiologi_order(regpid,tester_id,rsid,hcid,modify_id,create_id,romid) VALUES('$regpid_parent',$doc_id,'$rsid',".$class_arr[0].",$create_id,$create_id,$romid)";
				if($ok) $ok = $base->dbquery($sql);
				else break;
				$ins_failed += (!$rs) ? 1 : 0;
			}
			
			if(!$ok || $base->db->debug) {
				$base->db->rollBackTrans();
				die('DEBUG ERROR');
			} else $base->db->commitTrans();
			$base->kcfg['soft_error'] = false;
			
			#die();
			if($this->get_var('from')=='rad') 
			{
                if(strtolower($asalmod)==strtolower("radiologi_detail_inap_soap_outpatient")){
                    die('<script language="javascript">alert(\''.$base->getLang('Tambah berhasil').'\');window.location.replace(\'?mod='.$asalmod.'&from='.$string_a.'&regpid='.$regpid_parent.'&pid='.$pid.'\');</script>');
                }else{
                    die("<script language='javascript'>window.location.replace('?mod=radiologi_list_order&romid=".$romid."&regpid=".$regpid_parent."&action=edit&".MYSID."');window.close();</script>");        
                }
			}
			else
			{
				
					if($temp_soap_outpatient!=0)
					{
						die("<script language='javascript'>alert('Pemesanan Anda sudah berhasil diproses. Anda bisa menghubungi bagian Radiologi untuk konfirmasi pemesanan Anda.');window.location.replace('?mod=$asalmod&temp_now=1&page=rad&regpid=$regpid_parent&pid=$pid&".MYSID."');</script>");
						 //die("<script language='javascript'>window.location.replace('?mod=radiologi_detail_inap_finish_soap&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');</script>");
				
					}
					else
					{
						 die("<script language='javascript'>window.location.replace('?mod=radiologi_detail_inap_finish&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');</script>");
					}		
			
				
			   //die("<script language='javascript'>window.location.replace('?mod=radiologi_detail_inap_finish&c_vr=$c_vr&pid=$pid&regpid=$regpid_parent&diagnosa_s=$diagnosa_s&diagnosa_o=$diagnosa_o&diagnosa_a=$diagnosa_a&diagnosa_p=$diagnosa_p&height_2=$height_2&weight=$weight&bmi=$bmi&bp=$bp&pr=$pr&textarea_2=$textarea_2&".MYSID."');</script>");
				
			}
		}
	}/*}}}*/
    
	function sub_act_edit_order($base)
	{
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$romid = $this->get_var('romid');
		$p = $this->get_var('p');
		
		if(empty($p))
		{
			die('Minimal 1 test harus dipesan');
		}
		
		// ------- PATIENT info --------
		$sql = "SELECT  a.current_bed_nr, b.tester_id
				FROM    regpatient a, radiologi_order_mst b
				WHERE   a.regpid=b.regpid
						AND b.romid=".$romid;
		$rs  = $base->dbQuery($sql);
		$class_arr = $this->_get_class($rs->fields['current_bed_nr'],$base);
		$doc_id = $rs->fields['tester_id'];
		
		$sqlu = array();		
		// DELETE all first
		$sqli[] = "DELETE FROM radiologi_order WHERE romid=".$romid;
		
		$record['romid'] 		= $romid;
		$record['regpid'] 		= $regpid;
		$record['tester_id']	= $doc_id;
		$record['hcid'] 		= $class_arr[0];
		$record['create_id'] 	= $_SESSION['userdata']->pid;
		$record['modify_id'] 	= $_SESSION['userdata']->pid;
		
		$sql = "SELECT * FROM radiologi_order WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		foreach($p as $k => $v)
		{
			$record['rsid'] = $v;
			$sqli[] = $base->db->getInsertSql($rs, $record);
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		#$base->db->debug = true;
		
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
			#$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		#die();
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	}
	
	
	function sub_msg_finish($base)
	{
		// TEST ...SENIN
		
		
		$tpl = $base->_get_tpl('patient_radiologi_msg_finish.html');
		
		// ==== BEGIN TAMBAHAN
		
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
		    $regpid=$this->get_var('regpid');
			$pid=$this->get_var('pid');
			
		// ==== END TAMBAHAN 
		
		$tpl->assign(array(
			'Pemesanan_Anda_Sudah_Berhasil_Diproses'	=>	$base->getLang('Pemesanan Anda Sudah Berhasil Di Proses'),
			'Anda_bisa_menghubungi_bagian_radiologi_untuk_konfirmasi_pemesanan_Anda'	=>	$base->getLang('Anda bisa menghubungi bagian radiologi untuk konfirmasi pemesanan Anda'),
			'Klik_tombol_TUTUP_dibawah_untuk_menutup_window_ini'	=>	$base->getLang('Klik tombol TUTUP dibawah untuk menutup window ini'),
			'TUTUP'		=>	$base->getLang('Tutup'),
		));
		
		
		if($c_vr==0)
			$tpl->assign('VAR_P4',"window.close();");
		else
		{
			$tpl->assign('VAR_P4',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		
			/*
			$tpl->assign('VAR_P4',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/
		}
		
		
		$this->tpl = $tpl;
	}
	
	
	function sub_msg_finish_soap($base)
	{
		// TEST ...SENIN
		
		
		$tpl = $base->_get_tpl('patient_radiologi_msg_finish_soap.html');
		
		// ==== BEGIN TAMBAHAN
		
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
		    $regpid=$this->get_var('regpid');
			$pid=$this->get_var('pid');
			
		// ==== END TAMBAHAN 
		
		$tpl->assign(array(
			'Pemesanan_Anda_Sudah_Berhasil_Diproses'	=>	$base->getLang('Pemesanan Anda Sudah Berhasil Di Proses'),
			'Anda_bisa_menghubungi_bagian_radiologi_untuk_konfirmasi_pemesanan_Anda'	=>	$base->getLang('Anda bisa menghubungi bagian radiologi untuk konfirmasi pemesanan Anda'),
			'Klik_tombol_TUTUP_dibawah_untuk_menutup_window_ini'	=>	$base->getLang('Klik tombol TUTUP dibawah untuk menutup window ini'),
			'TUTUP'		=>	$base->getLang('Tutup'),
		));
		
		
		if($c_vr==0)
			$tpl->assign('VAR_P4',"window.close();");
		else
		{
			$tpl->assign('VAR_P4',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		
			/*
			$tpl->assign('VAR_P4',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/
		}
		
		
		$this->tpl = $tpl;
	}
	
	/*--------------Laporan Radiologi-------------------*/
	function sub_rad_laporan($base)/*{{{*/
	{
		// NOTE: Don't remove this line! For debug purpose.
		#$base->kcfg['soft_error'] = true;
		//$base->db->debug = true;
		
    	$d = new dateparse();
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$all = $this->get_var('all');
		$romid = $this->get_var('romid');
		$is_print = $this->get_var('print');
		if($is_print == ''){
			$tpl = $base->_get_tpl('rad_laporan_list.html');
		}
		else{
			$tpl = $base->_get_tpl('rad_laporan_list_print.html');
		}
				
        $fgid = $base->dbGetone("select b.fgid from regpatient a, insurance_firm b where a.ifirm_id = b.ifirm_id AND  a.regpid = $regpid");
        if($fgid=='')
            $fgid = "1";
			
		//$tpl = $base->_get_tpl('rad_laporan_list.html');
		$tpl->defineDynamicBlock('row');
		$is_orderable = $this->is_orderable($base,$regpid);
		$tpl->assign(array(
		'REGPID'	=>	$regpid,
		'PID'		=>	$pid,
		'DISPACT' => ($is_orderable) ? '' : 'style="display:none"',
		
		));
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if(($regpid==0 || $regpid=='') && !$all)//ditambahin untuk mobile app
		{
			die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
		}
		$this->_fill_static_radlap($base,$tpl);
		//utk identitas pasien
/*
		$sql = "SELECT name_real,name_marga FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
					'VNO_RM'	=>	$this->get_medical_record_id($pid),
					'VNAME_PATIENT'	=>	$rs->fields['name_real'].' '.$rs->fields['name_marga']
					));
*/
    //data migration
	$sqldp = "select * from person where pid = (select pid from regpatient WHERE regpid=$regpid)";
	$rsdp = $base->dbquery($sqldp);
	$sqlumur ="SELECT AGE(date_birth) FROM person WHERE pid IN 
				(SELECT pid FROM regpatient WHERE regpid = $regpid)";
	$rsumur = $base->dbquery($sqlumur);
	$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rsumur->fields['age']))));
	$umur = str_replace('mon','bln.',$umur);
	$tpl->assign(array(
		'V_NAMA'	=>	$rsdp->fields['name_real'],
		'VALAMAT'	=>	$rsdp->fields['addr_str1'], 
		'VUSIA'		=>  $umur
		)
	);
	
    $sql = "SELECT a.*,c.regpid
      FROM raw_rad a, raw_regp b, regpatient c
      WHERE a.mrnno=b.mrno AND a.vytpe=b.p_register 
      AND a.vno=b.p_visitno
      AND b.regpid=c.regpid AND a.activestatus<>'N' AND c.pid=$pid";
    $rs = $base->dbquery($sql);
    $has_row = false;
    while (!$rs->EOF)
    {
      $has_row = true;

		$tpl->assignDynamic('row',array(
		'VNO_REG'	=>	$this->get_admit_id($rs->fields['regpid']),
		'VRAD_ID'	=>	$rs->fields['procedureno'].'<br>'.$rs->fields['proceduredesc'],
		'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs->fields['edate']),
		'VDR_PERUJUK'	=> $rs->fields['refdoctor'],
		'VDR_PEMERIKSA'	=> $rs->fields['predicted'],
		'VFUNGSI'	=>	'Report<br>'.$rs->fields['report'].'<br><br>Conclusion<br>'.nl2br($rs->fields['impconclusion']),
		'BGCOL'	=>	'#999999',
		'FCOL'	=>	'#000000',
		));
		$tpl->parseConcatDynamic('row');

      
      $rs->moveNext();
    }
	if($all)
	{
		//sql
		$sql = "SELECT a.regpid,a.referrer_dr,a.is_inpatient,a.doctor_id,b.romid,b.tgl_order,b.tgl_selesai,
						b.tester_id,a.doctor_id AS doctor_rain,a.current_bed_nr,a.referrer_dr,
						a.referrer_internal_dr,referrer_name,a.current_dept_nr,b.is_valid 
				FROM regpatient a,radiologi_order_mst b 
				WHERE a.pid=$pid AND a.regpid=b.regpid ORDER by a.regpid";
		$link = $base->getLang('Lihat hanya registrasi terakhir');
		$vlink = "print.php?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&regpid=$regpid&pid=$pid&".MYSID."";
	}
	else
	{
		$sql = "SELECT a.regpid,a.referrer_dr,a.is_inpatient,a.doctor_id,b.romid,b.tgl_order,b.tgl_selesai,
						b.tester_id,a.doctor_id AS doctor_rain,a.current_bed_nr,a.referrer_dr,
						a.referrer_internal_dr,referrer_name,a.current_dept_nr,b.is_valid
				FROM regpatient a,radiologi_order_mst b
				WHERE a.pid=$pid AND a.regpid=b.regpid AND b.regpid=$regpid 
				ORDER by a.regpid";
		$link = $base->getLang('Lihat semua arsip hasil');	
		$vlink = "print.php?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&regpid=$regpid&all=1&pid=$pid&".MYSID."";
	}
	//echo $sql;
	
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
		}
		else
		{
			$tpl->assign('PREVNEXT','');
		}
		if ($rs->EOF && $has_row==false)
		{
			$tpl->assign('row','');
			$tpl->assign('KET','<i>'.$base->getLang('Belum Ada Data').'!</i>');
		}
		else
		{
			$tpl->assign('KET','');
		}
		
		$sum = 0;		
		while (!$rs->EOF)
		{	
			//elfan
			
			$tes_id= $rs->fields['romid'];
			$sql_tes="select c.jenis_periksa, a.rsid, a.tgl_order, a.hcid, SUM(x.amount + x.potongan) as tarif
					FROM radiologi_order a
						LEFT JOIN bill_patient_row x ON a.roid = x.bill_id AND x.bphid = 5, 
						regpatient b,person d ,radiologi_setup c,radiologi_order_mst e
					WHERE 	a.regpid=b.regpid AND b.pid=d.pid AND a.romid=e.romid 
							and e.tester_id = a.tester_id
							AND a.romid='".$tes_id."' AND c.rsid=a.rsid 
					group by c.jenis_periksa, a.rsid, a.tgl_order, a.hcid ";
			$rs4 = $base->dbquery($sql_tes);
			$list_test = '';
			$list_harga = '';
			$a = 0;
			while (!$rs4->EOF)
			{
				// untuk yang sudah di konfirmasi
				if( $rs2->fields['tarif'] > 0)
					$tarif = $rs2->fields['tarif'];
				// untuk yang belum di konfirmasi
				else
				{
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid, $rs4->fields['tgl_order']);
					$tarif = $base->dbgetone("SELECT tarif_khusus 
												FROM radiologi_tarif 
												WHERE rsid = ".$rs4->fields['rsid']." AND 
														fgid = ".$fgid." AND 
														hcid = ".$rs4->fields['hcid']." AND 
														periode_start <= '".$periode_date."'  AND is_active ='t' AND tarif_khusus > 0 
												ORDER BY periode_start DESC
												LIMIT 1");
				}
				
				$sum += $tarif;
				
				$list_test .= '&nbsp; - '.$rs4->fields['jenis_periksa'].'<br>';
				$list_harga .= 'Rp. '.$this->format_money($base,$tarif).'<br>';
				$a++;
				$rs4->moveNext();
			}
			//end elfan			
			// Kondisi untuk dokter perujuk
			if($rs->fields['is_inpatient']=='t')
			{
         $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
			}
			else
			{
				$dept_nr = $rs->fields['current_dept_nr'];
				$sql_d = "SELECT dept_code FROM department WHERE did='$dept_nr'";
			  $rs_d = $base->dbquery($sql_d);
				
				if(($rs_d->fields['dept_code'] == "rad")||($rs_d->fields['dept_code'] == "odc"))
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
          // Edited by Firman Wandayandi <firman@php.net>, 2004/10/07 11:40:01 ,
          // Due SQL command failed, when null value given.
          if ($rs->fields['doctor_rain'] !== null && !empty($rs->fields['doctor_rain']))
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
          } else {
            $dr_peminta = '-';
          }
        }
			}
			// kondisi untuk tombol fungsi
			if ($rs->fields['tgl_selesai'])
			{
				//$fungsi='<a href="?mod=rad_laporan_detail&romid='.$rs->fields['romid'].'&pid='.$pid.'&regpid='.$rs->fields['regpid'].'&'.SID.'"> <img src="images/icon/note.gif" border=0 align="absmiddle" alt="'.$base->getLang('Detail List Radiologi!').'"> '.
				$fungsi="<input type=\"button\" class=\"buttons\" value=\"Lihat Hasil\" onClick=\"NewWindow('?mod=radiologi_result&romid={$rs->fields['romid']}&pid={$pid}&regpid={$rs->fields['regpid']}','print',850,650,'yes')\">";
			}	
			else 
			{
				$fungsi="<i>".$base->getLang('Belum ada hasil')."</i>";
			}	
			
			//Check, kalo udah di confirm,ga bisa di hapus
			if($rs->fields['is_valid']=='t')
			{
				$vdel = '';
                $vimage = '<input type="button" value="View Image" id="Image"  name="Image" onClick="NewWindow(\'?mod=radiologi_upload_img&roid=&edit=f&romid='.$rs->fields['romid'].'&regpid='.$regpid.'&{SID}\',\'upload_image_rad\',1000,600,\'yes\');">'; //add icep 190612
			}
			else
			{
				$vdel = '<input type="button" value="Hapus" id="Hapus"  name="Hapus" onClick="window.location.replace(\'?mod=radiologi_person&cmd=rad_laporan_delete&romid='.$rs->fields['romid'].'&regpid='.$regpid.'&pid='.$pid.'\');">';
                $vimage = ''; //add icep 190612
            }
			//check, kalo udah closed bill, ga bisa di hapus ...
			/*$sqlc = "SELECT count(a.bpid) FROM bill_patient_row a 
					WHERE a.bill_id IN (SELECT x.roid FROM radiologi_order x WHERE x.romid=".$rs->fields['romid']." ) 
					AND a.bphid=5 AND a.regpid=$regpid";
			$bpid = $base->dbGetOne($sqlc);
			//echo $bpid;
			$vdel = '';
			if ($bpid>0){
				$vdel = 'Sudah di bayar';
			}else{
				$vdel = '<input type="button" value="Hapus" id="Hapus"  name="Hapus" onClick="window.location.replace(\'?mod=radiologi_person&cmd=rad_laporan_delete&romid='.$rs->fields['romid'].'&regpid='.$regpid.'&pid='.$pid.'\');">';
			}*/
			$tpl->assign(array(
                        'LINK'  =>      $link,
                        'VLINK' =>      $vlink,
                        'BY'			=> $base->getLang('(').ucfirst($base->dbGetone("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid)).")",
                        'VORDER_DATE'	=>	$d->dbtstamp2stringlong($rs->fields['tgl_order']),
                        'VNO_REG'	=>	$this->get_admit_id($rs->fields['regpid']),
                        'VDR_PERUJUK'	=>$dr_peminta,
						'VDR_PEMERIKSA'	=>	($rs->fields['tester_id']!='')?$this->_get_doctor_name($base,@intval($rs->fields['tester_id'])):$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
						'VTGL_NOW'     => date('d M Y'), 
        	));
				
			$tpl->assignDynamic('row',array(
			'VNO'			=> $a,
			'vtotal' 		=> 'Rp. '.$this->format_money($base,$sum),
			'VRAD_ID'	=>	$this->get_admit_id($rs->fields['romid']),
			'VFUNGSI'	=>	$fungsi,// . 'test',
			'Vlist'	=> $list_test,
			'Vharga'	=> $list_harga,
			'BGCOL'	=>	($romid!=$rs->fields['romid'])?'#DEE0E0':'#999999',
			'FCOL'	=>	($romid==$rs->fields['romid'])?'#000000':'#000000',
			'VDEL'		=>	$vdel,
            'VIMAGE'    => $vimage,//add icep 190612
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_rad_laporan_delete($base)/*{{{*/
	{
		$pid 	= $this->get_var('pid'); 
		$regpid = $this->get_var('regpid'); 
		$romid 	= $this->get_var('romid');
		$from 	= $this->get_var('from');
		
		//check, kalo udah closed bill, ga bisa di hapus ...
		$sqlc = "SELECT count(a.bpid) FROM bill_patient_row a 
				WHERE a.bill_id IN (SELECT x.roid FROM radiologi_order x WHERE x.romid=".$romid." ) 
				AND a.bphid=5 AND a.regpid=$regpid";
		$bpid = $base->dbGetOne($sqlc);
		//echo $bpid;
		if ($bpid>0){
			$errmsg = "Data sudah di billed, tidak dapat dihapus";
			die("ERR: $errmsg");
		}

		$cek_konfirmasi = $base->dbGetone("SELECT is_valid from radiologi_order_mst where romid =".$romid);
		if ($cek_konfirmasi =='t'){
			$errmsg = "Data sudah di konfirmasi, tidak dapat dihapus";
			die("<script language=\"javascript\">alert(\"Data sudah di konfirmasi, tidak dapat dihapus\");window.close();window.opener.location.reload();</script>");
		}
				
		$sql_delete[]      = "DELETE FROM radiologi_order WHERE romid='$romid'";
		$sql_delete_mst[]  = "DELETE FROM radiologi_order_mst WHERE romid='$romid'";
		$sql_delete_note[] = "DELETE FROM note_patient WHERE romid='$romid'";
		
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		if(!empty($sql_delete))
		{
			foreach($sql_delete as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if ($ok){
					$ok = $base->dbQuery($sql_delete_mst[$k]);
					$ok = $base->dbQuery($sql_delete_note[$k]);
				}else{
					$error_msg = 'Maaf, terjadi kesalahan dalam proses penyimpanan, sql = '.$v;
					break;
				}
			}			
			
			if ($ok)
			{
				$base->db->CommitTrans();
			}
			else
			{
				$errmsg = addslashes($base->db->errormsg());
				$base->db->RollBackTrans();
				die("ERR: $errmsg");
			}
		}
		if($from=='pasien'){
			die("<script language=\"javascript\">alert(\"Data Berhasil dihapus\");window.close();window.opener.location.reload();</script>");
		}
		else{
			die("<script>window.location.replace('?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&page=rad&pid=$pid&regpid=$regpid&".MYSID."')</script>");
		}
		// die("<script>window.location.replace('?mod=radiologi_detail_inap_soap_outpatient&temp_now=1&page=rad&pid=$pid&regpid=$regpid&".MYSID."')</script>");
	}/*}}}*/
	
	function sub_rad_laporan_detail_soap($base)/*{{{*/
	{
    // NOTE: Don't remove this line! For debug purpose.
    #$base->kcfg['soft_error'] = true;
    //$base->db->debug = true;

		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$romid = $this->get_var('romid');
		$tpl = $base->_get_tpl('rad_laporan_detail_soap.html');
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_radlap_detail($base,$tpl);

		$sql = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,
										c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,
										c.referrer_internal_dr,referrer_name,c.current_dept_nr 
											FROM radiologi_order_mst a,regpatient c,person d 
											WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
      $rs = $base->dbquery($sql);
		/*
		$sql = "SELECT a.*,b.referrer_dr,c.rsid,c.jenis_periksa 
			FROM radiologi_order a,regpatient b,radiologi_setup c 
			WHERE a.roid=$roid AND a.regpid=b.regpid AND a.rsid=c.rsid";
    */	
		$rs = $base->dbquery($sql);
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
				
				if(($rs_d->fields['dept_code'] == "rad")||($rs_d->fields['dept_code'] == "odc"))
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
          // Edited by Firman Wandayandi <firman@php.net>, 2004/10/07 11:40:01 ,
          // Due SQL command failed, when null value given.
          if ($rs->fields['doctor_rain'] !== null &&
              !empty($rs->fields['doctor_rain']))
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
          } else {
            $dr_peminta = '-';
          }
				}
				
      }
			
		$tpl->assign(array(
			'VNO_REG'	=>	$this->get_admit_id($regpid),
			'VORDER_DATE'	=>	$d->dbtstamp2string($rs->fields['tgl_order']),
			'NO_ORDER'	=>	$this->get_admit_id($romid),
			'VDR_PERUJUK'	=>$dr_peminta,
			'TUTUP'	=>$base->getlang('Tutup'),
			));
		//Jenis Pemeriksaan radiologi
 		$sql_rad="select b.jenis_periksa,a.diagnosa FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
		$rs_rad=$base->dbquery($sql_rad);
			while (!$rs_rad->EOF)
      {
				$tpl->assignDynamic('row',array(
				'VRAD_ID'	=>	$rs_rad->fields['rsid'],
				'VNAMA_RAD'	=>	$rs_rad->fields['jenis_periksa'],
				'VTGL_SELESAI'	=>	$d->dbtstamp2string($rs->fields['tgl_selesai']).' '.substr($rs->fields['tgl_selesai'],11,5),
				'VSUMMARY'	=>	$rs_rad->fields['diagnosa']
				));
			$tpl->parseConcatDynamic('row');
			$rs_rad->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	
	
	
	
	
	

	function sub_rad_laporan_detail($base)/*{{{*/
	{
    // NOTE: Don't remove this line! For debug purpose.
    #$base->kcfg['soft_error'] = true;
   // $base->db->debug = true;

		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$romid = $this->get_var('romid');
		$tpl = $base->_get_tpl('rad_laporan_detail.html');
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_radlap_detail($base,$tpl);

		$sql = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.romid,
										d.name_real,d.name_marga,d.sex,a.tgl_order,c.doctor_id AS doctor_rain,a.tgl_selesai,a.diag_klinik,
										c.is_inpatient,c.current_bed_nr,a.tester_id,c.referrer_dr,
										c.referrer_internal_dr,referrer_name,c.current_dept_nr 
											FROM radiologi_order_mst a,regpatient c,person d 
											WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.romid='$romid'";
      $rs = $base->dbquery($sql);
		/*
		$sql = "SELECT a.*,b.referrer_dr,c.rsid,c.jenis_periksa 
			FROM radiologi_order a,regpatient b,radiologi_setup c 
			WHERE a.roid=$roid AND a.regpid=b.regpid AND a.rsid=c.rsid";
    */	
		$rs = $base->dbquery($sql);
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
				
				if(($rs_d->fields['dept_code'] == "rad")||($rs_d->fields['dept_code'] == "odc"))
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
          // Edited by Firman Wandayandi <firman@php.net>, 2004/10/07 11:40:01 ,
          // Due SQL command failed, when null value given.
          if ($rs->fields['doctor_rain'] !== null &&
              !empty($rs->fields['doctor_rain']))
          {
            $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
          } else {
            $dr_peminta = '-';
          }
				}
				
      }
			
		$tpl->assign(array(
			'VNO_REG'	=>	$this->get_admit_id($regpid),
			'VORDER_DATE'	=>	$d->dbtstamp2string($rs->fields['tgl_order']),
			'NO_ORDER'	=>	$this->get_admit_id($romid),
			'VDR_PERUJUK'	=>$dr_peminta,
			));
		//Jenis Pemeriksaan radiologi
 		$sql_rad="select b.jenis_periksa,a.diagnosa,a.tgl_selesai FROM radiologi_order a,radiologi_setup b,radiologi_order_mst c
                WHERE a.rsid=b.rsid AND a.romid=c.romid AND c.romid='$romid'";
		$rs_rad=$base->dbquery($sql_rad);
			while (!$rs_rad->EOF)
      {
				$tpl->assignDynamic('row',array(
				'VRAD_ID'	=>	$rs_rad->fields['rsid'],
				'VNAMA_RAD'	=>	$rs_rad->fields['jenis_periksa'],
				//'VTGL_SELESAI'	=>	$d->dbtstamp2string($rs->fields['tgl_selesai']).' '.substr($rs->fields['tgl_selesai'],11,5),
				'VTGL_SELESAI'	=>	$d->dbtstamp2string($rs_rad->fields['tgl_selesai']).' '.substr($rs_rad->fields['tgl_selesai'],11,5),
				'VSUMMARY'	=>	$rs_rad->fields['diagnosa']
				));
			$tpl->parseConcatDynamic('row');
			$rs_rad->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	//----------private---------------
	function Get_Jumlah_Antri_Radiologi($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.roid) 
           FROM radiologi_order a,regpatient b
           WHERE 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/
	
	function _get_class($bed_nr,$base,$pid="",$regpid="")/*{{{*/
	{
        if ($bed_nr == '')
        {
            /*			
            $sql = "SELECT a.hcid,a.class_name FROM hotel_class a WHERE a.hcid=
            (SELECT data FROM configs b WHERE b.confname='default_class')";
            */								
    		$arr_c[]='NULL';
    		$arr_c[]='';
        }
        else
        {
            //cek req hcid jika regpid tidak = ""
            $req_hcid = "";
            if($regpid!=""){
                $req_hcid = $base->dbGetOne("select req_hcid from regpatient where regpid = $regpid");
            }
            if(($req_hcid==null)||($req_hcid=="")){
                $sql = "SELECT a.hcid,a.class_name FROM hotel_class a,hotel_room b,hotel_bed c WHERE
                (c.hbid=$bed_nr AND c.hrid=b.hrid AND b.hcid=a.hcid)";
        		$rs = $base->dbquery($sql);
        		$arr_c[]=$rs->fields['hcid'];
        		$arr_c[]=$rs->fields['class_name'];
            }else{
                //cek urutan req_hcid dgn hcidnya, req_hcid harus lebih besar dari hcidnya
                $ur_hcid = $base->dbGetOne("SELECT a.urutan FROM hotel_class a,hotel_room b,hotel_bed c WHERE
                (c.hbid=$bed_nr AND c.hrid=b.hrid AND b.hcid=a.hcid)");
                $ur_req_hcid = $base->dbGetOne("SELECT a.urutan FROM hotel_class a WHERE a.hcid = $req_hcid");
                if($ur_req_hcid >= $ur_hcid){
                    $sql = "SELECT a.hcid,a.class_name FROM hotel_class a WHERE a.hcid = $req_hcid";
            		$rs = $base->dbquery($sql);
            		$arr_c[]=$rs->fields['hcid'];
            		$arr_c[]=$rs->fields['class_name'];
                }else{
                    //die("Patient Titipan -> req_hcid nya ga bisa lebih kecil dari hcid nya");
										$sql = "SELECT a.hcid,a.class_name FROM hotel_class a WHERE a.hcid = $req_hcid";
										$rs = $base->dbquery($sql);
										$arr_c[]=$rs->fields['hcid'];
										$arr_c[]=$rs->fields['class_name'];
                }
            }
        }
		return $arr_c;

	}/*}}}*/

	function _fill_static_radlap($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
				'NO_RM'	=>	$base->getLang('No. Rekam Medis'),
				'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
				'TITLE'	=>	$base->getLang('Laporan Radiologi'),
				'NO_REG'	=>	$base->getLang('No Registrasi'),
				'CETAK'	=>	$base->getLang('Cetak'),
				'KODE_RAD'	=>	$base->getLang('No.Order'),
				'ORDER_DATE'	=>	$base->getLang('Tgl Order'),
				'DR_PERUJUK'	=>	$base->getLang('Dokter Perujuk'),
				'HASIL'	=>	$base->getLang('Hasil Radiologi'),
				'DR_PEMERIKSA'	=>	$base->getLang('Dr. Radiolog'),
				'TUTUP'	=>	$base->getLang('Tutup'),
				'PARAMETER' => $base->getLang('PARAMETER'),
				));
	}/*}}}*/

	function _fill_static_radlap_detail($base,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
				'NO_REG'	=>	$base->getLang('No Registrasi'),
				'ORDER_DATE'	=>	$base->getLang('Tgl Order'),
				'DR_PERUJUK'	=>	$base->getLang('Perujuk'),
				'TITLE_LIST'	=>	$base->getLang('Notes / Initial Findings'),
				'KODE_RAD'	=>	$base->getLang('No. Order'),
				'NAMA_RAD'	=>	$base->getLang('Jenis Pemeriksaan'),
				'TGL_SELESAI'	=>	$base->getLang('Tanggal Selesai'),
				'SUMMARY'	=>	$base->getLang('Catatan Hasil Pemeriksaan')
				));
	}/*}}}*/
	
	/* 	Dadan.
	 *	ToDo : Check untuk order item yg sama dalam waktu berdekatan.
	 *  $prev_time dalam jam
	 */
	function check_same_ordered_item($base, $regpid, $prev_time=2 )/*{{{*/
	{
		#$base->db->debug = true;
		$sql = "SELECT 	a.rsid
				FROM 	radiologi_order a, radiologi_setup b
				WHERE 	a.regpid=".$regpid." 
						AND a.tgl_order <= now()
		        		AND a.tgl_order > (now() - INTERVAL '".$prev_time." hour')
						AND a.rsid=b.rsid
						";
		$arr_rsid = $base->db->getCol($sql);
		
		if(empty($arr_rsid)) return array();
		
		return $arr_rsid;
	}/*}}}*/
    
    /** pengecekan tarif radiologi */
    //function _cek_tarif_radiologi($base,$regpid,$rsid,$url)/*{{{*/
    /*{
        if($regpid=="") die("<script language='javascript'>alert('".$base->getLang('parameter regpid null')."');window.location.replace('$url');</script>");
        //cari fgid dan hcid
        if ($this->get_admit_type($base,$regpid) == 0)
        {
            //rawat inap
            $sql_cek=
            "SELECT A.fgid, D.hcid
            FROM regpatient A, hotel_bed B, hotel_room C, hotel_class D
            WHERE A.regpid='$regpid' AND
            A.current_bed_nr = B.hbid AND
            B.hrid = C.hrid AND
            C.hcid = D.hcid";
        }
        else 
        {
            //selain rawat inap
            $sql_cek = "SELECT a.fgid, 0 AS hcid FROM regpatient a WHERE a.regpid='$regpid'";
        }
        $rs_sql  = $base->dbquery($sql_cek);
    	$rs_fgid = $rs_sql->fields['fgid'];
    	$rs_hcid = $rs_sql->fields['hcid'];
    	if($rs_fgid=='') $rs_fgid = 1;
    	if($rs_hcid==NULL) die("<script language='javascript'>alert('".$base->getLang('Belum Ada Tarif untuk kelas ini')."');window.location.replace('$url');</script>");
        
        //cek nama tindakan
        $nama_tindakan = $base->dbGetone("SELECT jenis_periksa FROM radiologi_setup where rsid=$rsid");	
        //cek nama group
        $nama_group = $base->dbGetone("SELECT fgname FROM firm_group where fgid=$rs_fgid");	
        //cek nama kelas
        $nama_kelas = $base->dbGetone("SELECT class_name FROM hotel_class where hcid=$rs_hcid");	
        
        //cek tarif
        $check_sql = "select d.tarif_khusus from radiologi_tarif d where d.hcid=$rs_hcid and d.rsid=$rsid and d.fgid=$rs_fgid";
    	$cs = $base->dbGetone($check_sql);	
        if($cs<1) {
    		die("<script language='javascript'>alert('".
            $base->getLang('Tarif ').$nama_tindakan.'\n'.
            $base->getLang('Untuk group ').$nama_group.
            $base->getLang(' dan kelas ').$nama_kelas.
            $base->getLang(' bernilai Nol').'\n'.
            $base->getLang('Silahkan setting tarifnya terlebih dahulu')."');window.location.replace('$url');</script>");
    	}
    }/*}}}*/
	
}
?>
