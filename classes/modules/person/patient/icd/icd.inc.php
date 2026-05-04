<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * TODO:
 * - add,search ICD
*/

class icd extends patient
{
	var $tpl = "";
	var $modname = "Patient";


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

	function sub_patient_icd_soap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('icd_soap.html');
		$tpl->defineDynamicBlock('row');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$c_vr=$this->get_var('c_vr');
		
		
		$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE a.icdid=b.icddid AND a.regpid='$regpid'";
			$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
				$tpl->assign(array(
						'row'	=>	'',
						'KET_5'	=>	$base->getLang('Data Masih Kosong'),
						'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
						));
			}
			else
				$tpl->assign('KET_5','');

		
			while (!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
					'VNO_DTD'	=>	$rs->fields['no_dtd'],
					'VNO_RINCI'	=> $rs->fields['no_terperinci'],
					'VDIAGNOSA'	=>	$rs->fields['diagnosa_name'],
						));
						
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		
		$tpl->assign(array(
			'No DTD'=>$base->getlang('No DTD'),
			'No_Dftr_Terperinci'=>$base->getlang('No Daftar Terperinci'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			));
	
		$this->tpl=$tpl;
		
	}/*}}}*/
	
	function sub_patient_icd($base)/*{{{*/
	{
		
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug=1;
		$tpl = $base->_get_tpl('icd_new.html');
		$from = $this->get_var('from');
		$darimana = $this->get_var('darimana');
		$otdkid = $this->get_var('otdkid');
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');	
		$tpl->defineDynamicBlock('row1e');
		$tpl->defineDynamicBlock('row2e');	
		$tpl->defineDynamicBlock('row4');	
		$tpl->defineDynamicBlock('row6');		
		$tpl->defineDynamicBlock('row7');
		
		// buat halaman hasil mcu di kesimpulan dan saran
		$mcunone = $this->get_var('page')=='mcu' || $this->get_var('page')=='mcuprint' ?'none':'';
		$mcuprintnone = $this->get_var('page')=='mcuprint' ?'none':'';
		$tpl->assign(array(
			'mcunone' => $mcunone,
			'mcuprintnone' => $mcuprintnone,
		));
		
		$mod_from = $this->get_var('mod');
		$mod_from = ($mod_from=='act_patient_icopim_soap') ? 'patient_icd_soap_outpatient': (($mod_from=='act_patient_icopim') ? 'patient_icd' : $mod_from );
		
		if($mod_from=='patient_icd_soap_outpatient')  {
			$act_icopim = 'act_patient_icopim_soap';
			$tpl->assign(array(
				'vact_mod' => 'act_patient_icd_soap',
				'none_icd_reg' => 'none',
			));
		} else {
			$act_icopim = 'act_patient_icopim';
			$tpl->assign(array(
				'vact_mod' => 'act_patient_icd',
				'none_icd_reg' => '',
			));
		}
		
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
		$temp_now2=$this->get_var('temp_now2',3);
		// === BEGIN TAMBAHAN ICD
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$temp='3';
		$did = $this->get_var('did');
        
		$deftab = $this->get_var('deftab','tab-1');
        $loctab1 = "?mod=$mod_from&pid=$pid&regpid=$regpid&did=$did&deftab=tab-1&".MYSID;
        $loctab2 = "?mod=$mod_from&pid=$pid&regpid=$regpid&did=$did&deftab=tab-2&".MYSID;
		$tpl->assign(array(
				'darimana' => $darimana,
				'otdkid' => $otdkid,
				'DISPOK' => ($darimana == 'ok') ? "none" : '',
				'DISPOK2' => ($darimana == 'ok') ? "" : 'none',
        'deftab' => $deftab,
        'loctab1' => $loctab1,
        'loctab2' => $loctab2,
        
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'regpid'=>$regpid,
		'pid'=>$pid,
		'c_vr'=>$c_vr,
		'weight'=>$weight,
		'height_2'=>$height_2,
        'SID' => MYSID, 
        'VNONE_BPJS'=> ($from=='bpjs') ? 'none' : '',
		));
			
		if($c_vr==0)
			$tpl->assign('VAR_E2',"window.close();");
		else
		{
			$tpl->assign('VAR_E2',"window.opener['frm_icd'].location.replace('?mod=patient_icd_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
		
		}
		
		$tpl->assign('DISABLE','');

		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,a.ifirm_id,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		//B : pembeda peng-coding ICD antara medrec biasa dg medrec BPJS
		// kalo beda, cuma user medrec bpjs aja yg bisa coding ICD pasien BPJS
		$arr_grp_medrec = $_SESSION['userdata']->group;
		$is_medrec_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_medrec_bpjs' ");
		$wgid_medrec_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='wgid_medrec_bpjs' ");
		$wgid_medrec_biasa = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='wgid_medrec_biasa' ");
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
		$wgid_medrec_bpjs = explode(",",$wgid_medrec_bpjs);
		$wgid_medrec_biasa = explode(",",$wgid_medrec_biasa);
		
		if ($is_medrec_bpjs == 't' && ($_SESSION['userdata']->is_admin) != 't') { 
			$medrec_bpjs = false;
			foreach ($arr_grp_medrec as $k => $v) {
				foreach ($wgid_medrec_bpjs as $kk => $vv) {
					if ($v == $vv) {
						$medrec_bpjs = true;
						break;
					}
				}
				foreach ($wgid_medrec_biasa as $kk => $vv) {
					if ($v == $vv) {
						$medrec_biasa = true;
						break;
					}
				}
			}
			
			if ($medrec_bpjs && $medrec_biasa ) { // kalo bisa dua duanya
				$disp_icd_in = '';
			} else if ($medrec_bpjs && $ifirm_bpjs==$rs->fields['ifirm_id']) { // kalo bisa bpjs aja
				$disp_icd_in = '';
			// } else if ($medrec_biasa && !($ifirm_bpjs==$rs->fields['ifirm_id'])) { // kalo bisa non bpjs aja
			} else if (!$medrec_bpjs && !($ifirm_bpjs==$rs->fields['ifirm_id'])) { // kalo bisa non bpjs aja
				$disp_icd_in = '';
			} else {
				$disp_icd_in = 'display:none;';
			}
		} else {
			$disp_icd_in = '';
		}
		
		//E : pembeda peng-coding ICD antara medrec biasa dg medrec BPJS
		
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISD'		=>	$base->getLang('Meninggal'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'Kembali'	=>	$base->getLang('Kembali'),
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid'],
					//'VDID'	=>	$did,
					'TITLE_ICOPIM'	=>	'ICOPIM',
					'SINGKATAN' => $base->getLang('Singkatan'),
					'DISP_ICD_IN'	=> $disp_icd_in,
		));
		//sql utk. assign row 1 dan 2
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		//last edit icep
		$sql = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, a.is_dead, b.singkatan,a.kasus
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid ORDER BY lower(b.kode), lower(b.nama)
				";
		// $this->myprint_r($sql);
		$rs = $base->dbquery($sql);


		$sql2 = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, b.singkatan, a.is_dead
				FROM patient_icd_eklaim a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
					 left join regpatient d on a.regpid = d.regpid
				WHERE a.regpid=$regpid ORDER BY lower(b.kode), lower(b.nama)
				";
		$rs2 = $base->dbquery($sql2);

		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'row2'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}

		if ($rs2->EOF)
		{
			$tpl->assign(array(
						'row1e'	=>	'',
						'row2e'	=>	'',
						'KET2'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET2','');
		}

		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
        
        $fnew = '';
        $mod = $this->get_var('mod');
        if($mod == 'patient_icd_soap_outpatient'){
            $fnew = 't';
        }else if($mod == 'soap_bar_outpatient'){
            $fnew = 's';
        }
        $tpl->assign('fnew',$fnew);
        
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&fnew='.$fnew.'&from='.$this->get_var('mod').'&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&key='.$this->get_var('key').'&from_eklaim='.$this->get_var('from_eklaim').'&'.MYSID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';
			
			if($rs->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu++;
				$tpl->assignDynamic('row1',array(
							'KDIAG'	=>	$rs->fields['no_dtd'],
							'DIAG'	=>	$rs->fields['diagnosa_name'],
							'KICD'		=>	$rs->fields['kode'],
							'ICD'		=>	$rs->fields['nama'],
							'IS_D'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs->fields['no_terperinci'],
							'VSTATUS'	=>	$rs->fields['status'],
							'VKASUS'	=>	($rs->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGAN'	=>	$rs->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi,
							'VSINGKATAN'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row1');
			}
			else														//----------------ini icd tambahan
			{
				$it++;
				$tpl->assignDynamic('row2',array(
							'KDIAGT'	=>	$rs->fields['no_dtd'],
							'DIAGT'	=>	$rs->fields['diagnosa_name'],
							'KICDT'		=>	$rs->fields['kode'],
							'ICDT'		=>	$rs->fields['nama'],
							'IS_DT'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_BT'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs->fields['no_terperinci'],
							'VSTATUST'	=>	$rs->fields['status'],
							'VKASUS'	=>	($rs->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGANT'	=>	$rs->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi,
							'VSINGKATANT'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row2');
			}
			
			$rs->moveNext();
		}

		//DIAGNOSA E-KLAIM
		while (!$rs2->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&temp_now='.$temp_now.'&c_vr='.$c_vr.'&from=eklaim&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs2->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&'.SID.'&from=eklaim&from_eklaim='.$this->get_var('from_eklaim','f').'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';
			
			if($rs2->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu2++;
				$tpl->assignDynamic('row1e',array(
							'KDIAG'	=>	$rs2->fields['no_dtd'],
							'DIAG'	=>	$rs2->fields['diagnosa_name'],
							'KICD'		=>	$rs2->fields['kode'],
							'IS_D'		=>	($rs2->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'ICD'		=>	$rs2->fields['nama'],
							'IS_B'		=>	($rs2->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs2->fields['no_terperinci'],
							'VSTATUS'	=>	$rs2->fields['status'],
							'VKASUS'	=>	($rs2->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGAN'	=>	$rs2->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi,
							'VSINGKATAN' => $rs2->fields['singkatan'],//icep
							));
				$tpl->parseConcatDynamic('row1e');
			}
			else														//----------------ini icd tambahan
			{
				$it2++;
				$tpl->assignDynamic('row2e',array(
							'KDIAGT'	=>	$rs2->fields['no_dtd'],
							'DIAGT'	=>	$rs2->fields['diagnosa_name'],
							'KICDT'		=>	$rs2->fields['kode'],
							'ICDT'		=>	$rs2->fields['nama'],
							'IS_DT'		=>	($rs2->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_BT'		=>	($rs2->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs2->fields['no_terperinci'],
							'VSTATUST'	=>	$rs2->fields['status'],
							'VKASUS'	=>	($rs2->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGANT'	=>	$rs2->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi,
							'VSINGKATANT' => $rs2->fields['singkatan'],//icep
							));
				$tpl->parseConcatDynamic('row2e');
			}
			
			$rs2->moveNext();
		}
		if($iu < 1)
		{
			$tpl->assign(array(
						'row1'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		if($it < 1)
		{
			$tpl->assign(array(
						'row2'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}

		if($iu2 < 1)
		{
			$tpl->assign(array(
						'row1e'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		if($it2 < 1)
		{
			$tpl->assign(array(
						'row2e'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		
		//sql utk. assign row 3 dan 4  ICOPIM table patient tindakan

		$tpl->assign(array(
        'TITLE_ICOPIM'	=>	'ICOPIM',
        ));		

		$sql1 = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
		$rs1 = $base->dbquery($sql1);
		if ($rs1->EOF)
		{
			$sq2 = "SELECT regpid FROM or_order WHERE regpid='$regpid'";
			$r2 = $base->dbquery($sq2);
			if ($r2->EOF)
			{
			$sql2 ="
				SELECT oo.oboid, oo.regpid , pt.pttid, v.room_prefix, v.class_name, 
					d.name_short AS RUANGAN, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
					 t.ortype_name, ot.tdkname
				FROM ob_order  oo
				LEFT JOIN regpatient a ON (oo.regpid=a.regpid)
				LEFT JOIN department d ON (a.current_dept_nr=d.did) 
				LEFT JOIN poly_tdk_tarif pt ON (pt.pttid=oo.prstid)
				LEFT JOIN poly_tdk_list ptl ON (ptl.ptiid=pt.pttid)
				LEFT JOIN poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.pttid)
				LEFT JOIN vhotel_bed v ON (a.current_bed_nr=v.hbid) 
				LEFT JOIN icopim_patient ip ON (a.regpid=ip.regpid) 
				LEFT JOIN icopim ic ON (ic.icoid=ip.icoid) 
				left join or_order o ON (o.regpid=oo.regpid)
				left join or_tindakan ot ON (o.otdkid=ot.otdkid)
				left join or_type t ON (o.or_type=t.otid)
				where oo.regpid='$regpid' AND ptls.ptsid <> 309";
				
				//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
				
				
			}
			else
			{
		
		
			$sql2 ="select t.ortype_name , v.room_prefix, v.class_name, d.name_short AS RUANGAN,
						ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name, ot.tdkname,
						o.regpid, a.pid, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name
					from or_order o
						left join or_order_tdk tz on (o.ooid=tz.ooid)
						left join regpatient a ON (o.regpid=a.regpid)
						left join department d ON (a.current_dept_nr=d.did) 
						left join or_tindakan ot ON (tz.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid)
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=ot.otdkid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
					where o.regpid='$regpid'";
					
					//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
			}
		}
		else
		{
			$sql2 = "select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						t.ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid) 
						left join poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.ptiid)
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.regpid='$regpid' AND ptls.ptsid <> 309
					";
					
					//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
		}
		//$sql = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
		//$sql2.= " ";
		
		//yahya

		$sql2 = "
		(select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						NULL as ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid)
						left join poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.ptiid)  
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.regpid=$regpid AND ptls.ptsid <> 309)
		UNION ALL

		(select o.regpid,a.pid,d.name_short AS RUANGAN, tz.ootid as ptid -- o.ooid as ptid
		,ot.tdkname,
		v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
		t.ortype_name 
							from or_order o
								left join or_order_tdk tz on (o.ooid=tz.ooid)
								left join regpatient a ON (o.regpid=a.regpid)
								left join department d ON (a.current_dept_nr=d.did) 
								left join or_tindakan ot ON (tz.otdkid=ot.otdkid)
								left join or_type t ON (o.or_type=t.otid)
								left join vhotel_bed v ON (a.current_bed_nr=v.hbid)
								left join icopim_patient ip ON (a.regpid=ip.regpid 
		--AND ip.ptid = o.ooid
		AND ip.ptid = tz.ootid --icep
		) 
								left join icopim ic ON (ic.icoid=ip.icoid) 
							where o.regpid=$regpid     )

		UNION ALL 

		(SELECT oo.regpid, a.pid, d.name_short AS RUANGAN, pt.pttid, ptl.tdkname,
		 v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
		NULL as ortype_name
						FROM ob_order  oo 
						LEFT JOIN regpatient a ON (oo.regpid=a.regpid)
						LEFT JOIN department d ON (a.current_dept_nr=d.did) 
						LEFT JOIN poly_tdk_tarif pt ON (pt.pttid=oo.prstid)
						LEFT JOIN poly_tdk_list ptl ON (ptl.ptiid=pt.ptiid)
						LEFT JOIN vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						LEFT JOIN icopim_patient ip ON (a.regpid=ip.regpid) 
						LEFT JOIN icopim ic ON (ic.icoid=ip.icoid) 
						where oo.regpid=$regpid)    
		UNION ALL 
		(select a.regpid, a.pid, d.name_short AS RUANGAN , htl.ptid,ptl.tdkname, 
		    v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
		    NULL as ortype_name
		from hemodialisa_tindakan_list htl
		    left join regpatient a ON (htl.regpid=a.regpid) 
		    left join department d ON (a.current_dept_nr=d.did) 
		    left join poly_tdk_list ptl ON (htl.ptiid=ptl.ptiid) 
		    left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
		    left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=htl.ptid) 
		    left join icopim ic ON (ic.icoid=ip.icoid) 
		    left join or_order o ON (o.regpid=htl.regpid)
		    left join or_tindakan ot ON (o.otdkid=ot.otdkid)
		    left join or_type t ON (o.or_type=t.otid)
		where htl.regpid=$regpid)  
		";
		//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';			
		$rs2 = $base->dbquery($sql2);
		$no=1;
		if ($rs2->EOF)
		{
			$tpl->assign(array(
						'row4'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		
		$ic = 1;
		while (!$rs2->EOF)
		{		
		
			$ipid= $rs2->fields['ipid'];
			$kode_icopim= $rs2->fields['icopim_code'];
			$nama_icopim= $rs2->fields['icopim_name'];
			$id_tindakan= $rs2->fields ['ptid'];								
		
			if ($kode_icopim=="")
			{
				// $link2 = '<a href="?mod='.$act_icopim.'&fnew='.$fnew.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&tdkname='.$rs2->fields['tdkname'].'&ipid='.$ipid.'&temp_now2='.$temp.'&deftab=tab-2&'.MYSID.'" > Tambah Icopim</a>';
			}
			else 
			{
				$link2= '<a href="?mod=del_icopim&mod_from='.$mod_from.'&fnew='.$fnew.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&ipid='.$ipid.'&temp_now2='.$temp_now2.'&deftab=tab-2&'.MYSID.'" title"'.hapus.' onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\'); "> <img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';
			}
			
			$url_icopim = '"?mod=cari_icopim&mod_from='.$mod_from.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&tdkname='.$rs2->fields['tdkname'].'&ipid='.$ipid.'&temp_now2='.$temp.'&deftab=tab-2&'.MYSID.'"';
			$link1 = "<img src='images/icon/data_medis.gif' title='Tambah ICOPIM' onClick='popup_add_icopimg($url_icopim);' style='cursor:pointer;' >";

			if ($ptid != $rs2->fields ['ptid']) {
				$no = $ic++;
				$tdkname = $rs2->fields['tdkname'];
				$ruangan = $rs2->fields['ruangan'];
				$room_nr = $rs2->fields['room_prefix'];
				$class_name = $rs2->fields['class_name'];
				$jenis = ($rs2->fields['ortype_name']=="")?'-':$rs2->fields['ortype_name'];
			} else {
				$no = '';
				$tdkname = '';
				$ruangan = '';
				$room_nr = '';
				$class_name = '';
				$jenis = '';
				$link1 = "";
			}
			
			$ptid = $rs2->fields ['ptid'];
			
						
			$tpl->assignDynamic('row4',array(
						'NO'	=>	$no,
						'ID_TINDAKAN' => $id_tindakan,
						'TINDAKAN'	=>	$tdkname,
						'RUANGAN'	=>  $ruangan,
						'NORUANGAN'	=>  $room_nr,
						'KELAS'	=>  $class_name,
						'ICOID'	=>  $kode_icopim,
						'ICONAME'	=>  $nama_icopim,
						'LINK'	=> $link1.' '.$link2,
						'JENIS'	=> $jenis,
						'temp_now2'=> '3',
						'ipid'	=> $ipid,
						
						));
			$tpl->parseConcatDynamic('row4');
		
			
			$rs2->moveNext();
		}
	
		/// begin for icd - 9

		
		$rs_procedure = $base->dbQuery("SELECT prosedur as val,code FROM mst_tdk_medis");
      	$cbprocedure =  $rs_procedure->getMenu2('procedure','',true,false,0, 'id="procedure" class="textbox procedure" onchange="setProcedure(this)"');
		$tpl->assign(array(
		'row6'=>'',
		'row7' => '',
		'VFROM_KLAIM' => $this->get_var('from_eklaim','f'),
		'BROWSE' => $base->getLang('Browse'),
		'cbprocedure' => $cbprocedure
		));
		
		
		
		///end for icd - 9
		if($ic < 1)
		{
			$tpl->assign(array(
						'row4'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		$this->tpl = $tpl;
		
		
	}/*}}}*/

	function sub_patient_icd_12052018($base)/*{{{*/
	{
		
		//$base->db->debug=1;
		$tpl = $base->_get_tpl('icd.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');		
		$tpl->defineDynamicBlock('row4');	
		$tpl->defineDynamicBlock('row6');		
		$tpl->defineDynamicBlock('row7');
		
		// buat halaman hasil mcu di kesimpulan dan saran
		$mcunone = $this->get_var('page')=='mcu' || $this->get_var('page')=='mcuprint' ?'none':'';
		$mcuprintnone = $this->get_var('page')=='mcuprint' ?'none':'';
		$tpl->assign(array(
			'mcunone' => $mcunone,
			'mcuprintnone' => $mcuprintnone,
		));
		
		$mod_from = $this->get_var('mod');
		$mod_from = ($mod_from=='act_patient_icopim_soap') ? 'patient_icd_soap_outpatient': (($mod_from=='act_patient_icopim') ? 'patient_icd' : $mod_from );
		
		if($mod_from=='patient_icd_soap_outpatient')  {
			$act_icopim = 'act_patient_icopim_soap';
			$tpl->assign(array(
				'vact_mod' => 'act_patient_icd_soap',
				'none_icd_reg' => 'none',
			));
		} else {
			$act_icopim = 'act_patient_icopim';
			$tpl->assign(array(
				'vact_mod' => 'act_patient_icd',
				'none_icd_reg' => '',
			));
		}
		
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
		$temp_now2=$this->get_var('temp_now2',3);
		// === BEGIN TAMBAHAN ICD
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$temp='3';
		$did = $this->get_var('did');
        
		$deftab = $this->get_var('deftab','tab-1');
        $loctab1 = "?mod=$mod_from&pid=$pid&regpid=$regpid&did=$did&deftab=tab-1&".MYSID;
        $loctab2 = "?mod=$mod_from&pid=$pid&regpid=$regpid&did=$did&deftab=tab-2&".MYSID;
        		
		$tpl->assign(array(
        'deftab' => $deftab,
        'loctab1' => $loctab1,
        'loctab2' => $loctab2,
        
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'regpid'=>$regpid,
		'pid'=>$pid,
		'c_vr'=>$c_vr,
		'weight'=>$weight,
		'height_2'=>$height_2,
        'SID' => MYSID, 
		));
			
		if($c_vr==0)
			$tpl->assign('VAR_E2',"window.close();");
		else
		{
			$tpl->assign('VAR_E2',"window.opener['frm_icd'].location.replace('?mod=patient_icd_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
		
		}
		
		$tpl->assign('DISABLE','');

		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,a.ifirm_id,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		//B : pembeda peng-coding ICD antara medrec biasa dg medrec BPJS
		// kalo beda, cuma user medrec bpjs aja yg bisa coding ICD pasien BPJS
		$arr_grp_medrec = $_SESSION['userdata']->group;
		$is_medrec_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_medrec_bpjs' ");
		$wgid_medrec_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='wgid_medrec_bpjs' ");
		$wgid_medrec_biasa = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='wgid_medrec_biasa' ");
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs' ");
		$wgid_medrec_bpjs = explode(",",$wgid_medrec_bpjs);
		$wgid_medrec_biasa = explode(",",$wgid_medrec_biasa);
		
		if ($is_medrec_bpjs == 't' && ($_SESSION['userdata']->is_admin) != 't') { 
			$medrec_bpjs = false;
			foreach ($arr_grp_medrec as $k => $v) {
				foreach ($wgid_medrec_bpjs as $kk => $vv) {
					if ($v == $vv) {
						$medrec_bpjs = true;
						break;
					}
				}
				foreach ($wgid_medrec_biasa as $kk => $vv) {
					if ($v == $vv) {
						$medrec_biasa = true;
						break;
					}
				}
			}
			
			if ($medrec_bpjs && $medrec_biasa ) { // kalo bisa dua duanya
				$disp_icd_in = '';
			} else if ($medrec_bpjs && $ifirm_bpjs==$rs->fields['ifirm_id']) { // kalo bisa bpjs aja
				$disp_icd_in = '';
			// } else if ($medrec_biasa && !($ifirm_bpjs==$rs->fields['ifirm_id'])) { // kalo bisa non bpjs aja
			} else if (!$medrec_bpjs && !($ifirm_bpjs==$rs->fields['ifirm_id'])) { // kalo bisa non bpjs aja
				$disp_icd_in = '';
			} else {
				$disp_icd_in = 'display:none;';
			}
		} else {
			$disp_icd_in = '';
		}
		
		//E : pembeda peng-coding ICD antara medrec biasa dg medrec BPJS
		
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISD'		=>	$base->getLang('Meninggal'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'Kembali'	=>	$base->getLang('Kembali'),
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid'],
					//'VDID'	=>	$did,
					'TITLE_ICOPIM'	=>	'ICOPIM',
					'SINGKATAN' => $base->getLang('Singkatan'),
					'DISP_ICD_IN'	=> $disp_icd_in,
		));
		//sql utk. assign row 1 dan 2
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		//last edit icep
		$sql = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, a.is_dead, b.singkatan,a.kasus
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid ORDER BY lower(b.kode), lower(b.nama)
				";
		// $this->myprint_r($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'row2'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
        
        $fnew = '';
        $mod = $this->get_var('mod');
        if($mod == 'patient_icd_soap_outpatient'){
            $fnew = 't';
        }else if($mod == 'soap_bar_outpatient'){
            $fnew = 's';
        }
        $tpl->assign('fnew',$fnew);
        
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&fnew='.$fnew.'&from='.$this->get_var('mod').'&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&key='.$this->get_var('key').'&'.MYSID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
			
			if($rs->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu++;
				$tpl->assignDynamic('row1',array(
							'KDIAG'	=>	$rs->fields['no_dtd'],
							'DIAG'	=>	$rs->fields['diagnosa_name'],
							'KICD'		=>	$rs->fields['kode'],
							'ICD'		=>	$rs->fields['nama'],
							'IS_D'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs->fields['no_terperinci'],
							'VSTATUS'	=>	$rs->fields['status'],
							'VKASUS'	=>	($rs->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGAN'	=>	$rs->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi,
							'VSINGKATAN'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row1');
			}
			else														//----------------ini icd tambahan
			{
				$it++;
				$tpl->assignDynamic('row2',array(
							'KDIAGT'	=>	$rs->fields['no_dtd'],
							'DIAGT'	=>	$rs->fields['diagnosa_name'],
							'KICDT'		=>	$rs->fields['kode'],
							'ICDT'		=>	$rs->fields['nama'],
							'IS_DT'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_BT'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs->fields['no_terperinci'],
							'VSTATUST'	=>	$rs->fields['status'],
							'VKASUS'	=>	($rs->fields['kasus']=='1') ? 'Baru' : 'Lama',
							'VKETERANGANT'	=>	$rs->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi,
							'VSINGKATANT'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row2');
			}
			
			$rs->moveNext();
		}
		if($iu < 1)
		{
			$tpl->assign(array(
						'row1'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		if($it < 1)
		{
			$tpl->assign(array(
						'row2'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		//sql utk. assign row 3 dan 4  ICOPIM table patient tindakan

		$tpl->assign(array(
        'TITLE_ICOPIM'	=>	'ICOPIM',
        ));		

		$sql1 = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
		$rs1 = $base->dbquery($sql1);
		if ($rs1->EOF)
		{
			$sq2 = "SELECT regpid FROM or_order WHERE regpid='$regpid'";
			$r2 = $base->dbquery($sq2);
			if ($r2->EOF)
			{
			$sql2 ="
				SELECT oo.oboid, oo.regpid , pt.pttid, v.room_prefix, v.class_name, 
					d.name_short AS RUANGAN, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
					 t.ortype_name, ot.tdkname
				FROM ob_order  oo
				LEFT JOIN regpatient a ON (oo.regpid=a.regpid)
				LEFT JOIN department d ON (a.current_dept_nr=d.did) 
				LEFT JOIN poly_tdk_tarif pt ON (pt.pttid=oo.prstid)
				LEFT JOIN poly_tdk_list ptl ON (ptl.ptiid=pt.pttid)
				LEFT JOIN poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.pttid)
				LEFT JOIN vhotel_bed v ON (a.current_bed_nr=v.hbid) 
				LEFT JOIN icopim_patient ip ON (a.regpid=ip.regpid) 
				LEFT JOIN icopim ic ON (ic.icoid=ip.icoid) 
				left join or_order o ON (o.regpid=oo.regpid)
				left join or_tindakan ot ON (o.otdkid=ot.otdkid)
				left join or_type t ON (o.or_type=t.otid)
				where oo.regpid='$regpid' AND ptls.ptsid <> 309";
				
				//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
				
				
			}
			else
			{
		
		
			$sql2 ="select t.ortype_name , v.room_prefix, v.class_name, d.name_short AS RUANGAN,
						ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name, ot.tdkname,
						o.regpid, a.pid, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name
					from or_order o
						left join or_order_tdk tz on (o.ooid=tz.ooid)
						left join regpatient a ON (o.regpid=a.regpid)
						left join department d ON (a.current_dept_nr=d.did) 
						left join or_tindakan ot ON (tz.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid)
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=ot.otdkid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
					where o.regpid='$regpid'";
					
					//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
			}
		}
		else
		{
			$sql2 = "select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						t.ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid) 
						left join poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.ptiid)
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.regpid='$regpid' AND ptls.ptsid <> 309
					";
					
					//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
		}
		//$sql = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
		//$sql2.= " ";
		
		//yahya

		$sql2 = "
		(select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						NULL as ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid)
						left join poly_tdk_list_sub ptls ON (ptl.ptiid=ptls.ptiid)  
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.regpid=$regpid AND ptls.ptsid <> 309)
UNION ALL

(select o.regpid,a.pid,d.name_short AS RUANGAN, tz.ootid as ptid -- o.ooid as ptid
,ot.tdkname,
v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
t.ortype_name 
					from or_order o
						left join or_order_tdk tz on (o.ooid=tz.ooid)
						left join regpatient a ON (o.regpid=a.regpid)
						left join department d ON (a.current_dept_nr=d.did) 
						left join or_tindakan ot ON (tz.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid)
						left join icopim_patient ip ON (a.regpid=ip.regpid 
--AND ip.ptid = o.ooid
AND ip.ptid = tz.ootid --icep
) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
					where o.regpid=$regpid     )

UNION ALL 

(SELECT oo.regpid, a.pid, d.name_short AS RUANGAN, pt.pttid, ptl.tdkname,
 v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
NULL as ortype_name
				FROM ob_order  oo 
				LEFT JOIN regpatient a ON (oo.regpid=a.regpid)
				LEFT JOIN department d ON (a.current_dept_nr=d.did) 
				LEFT JOIN poly_tdk_tarif pt ON (pt.pttid=oo.prstid)
				LEFT JOIN poly_tdk_list ptl ON (ptl.ptiid=pt.ptiid)
				LEFT JOIN vhotel_bed v ON (a.current_bed_nr=v.hbid) 
				LEFT JOIN icopim_patient ip ON (a.regpid=ip.regpid) 
				LEFT JOIN icopim ic ON (ic.icoid=ip.icoid) 
				where oo.regpid=$regpid)    
UNION ALL 
(select a.regpid, a.pid, d.name_short AS RUANGAN , htl.ptid,ptl.tdkname, 
    v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
    NULL as ortype_name
from hemodialisa_tindakan_list htl
    left join regpatient a ON (htl.regpid=a.regpid) 
    left join department d ON (a.current_dept_nr=d.did) 
    left join poly_tdk_list ptl ON (htl.ptiid=ptl.ptiid) 
    left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
    left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=htl.ptid) 
    left join icopim ic ON (ic.icoid=ip.icoid) 
    left join or_order o ON (o.regpid=htl.regpid)
    left join or_tindakan ot ON (o.otdkid=ot.otdkid)
    left join or_type t ON (o.or_type=t.otid)
where htl.regpid=$regpid)  
		";
		//if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';			
		$rs2 = $base->dbquery($sql2);
		$no=1;
		if ($rs2->EOF)
		{
			$tpl->assign(array(
						'row4'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		
		$ic = 1;
		while (!$rs2->EOF)
		{		
		
			$ipid= $rs2->fields['ipid'];
			$kode_icopim= $rs2->fields['icopim_code'];
			$nama_icopim= $rs2->fields['icopim_name'];
			$id_tindakan= $rs2->fields ['ptid'];								
		
			if ($kode_icopim=="")
			{
				// $link2 = '<a href="?mod='.$act_icopim.'&fnew='.$fnew.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&tdkname='.$rs2->fields['tdkname'].'&ipid='.$ipid.'&temp_now2='.$temp.'&deftab=tab-2&'.MYSID.'" > Tambah Icopim</a>';
			}
			else 
			{
				$link2= '<a href="?mod=del_icopim&mod_from='.$mod_from.'&fnew='.$fnew.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&ipid='.$ipid.'&temp_now2='.$temp_now2.'&deftab=tab-2&'.MYSID.'" title"'.hapus.' onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\'); "> <img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';
			}
			
			$url_icopim = '"?mod=cari_icopim&mod_from='.$mod_from.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&tdkname='.$rs2->fields['tdkname'].'&ipid='.$ipid.'&temp_now2='.$temp.'&deftab=tab-2&'.MYSID.'"';
			$link1 = "<img src='images/icon/data_medis.gif' title='Tambah ICOPIM' onClick='popup_add_icopimg($url_icopim);' style='cursor:pointer;' >";

			if ($ptid != $rs2->fields ['ptid']) {
				$no = $ic++;
				$tdkname = $rs2->fields['tdkname'];
				$ruangan = $rs2->fields['ruangan'];
				$room_nr = $rs2->fields['room_prefix'];
				$class_name = $rs2->fields['class_name'];
				$jenis = ($rs2->fields['ortype_name']=="")?'-':$rs2->fields['ortype_name'];
			} else {
				$no = '';
				$tdkname = '';
				$ruangan = '';
				$room_nr = '';
				$class_name = '';
				$jenis = '';
				$link1 = "";
			}
			
			$ptid = $rs2->fields ['ptid'];
			
						
			$tpl->assignDynamic('row4',array(
						'NO'	=>	$no,
						'ID_TINDAKAN' => $id_tindakan,
						'TINDAKAN'	=>	$tdkname,
						'RUANGAN'	=>  $ruangan,
						'NORUANGAN'	=>  $room_nr,
						'KELAS'	=>  $class_name,
						'ICOID'	=>  $kode_icopim,
						'ICONAME'	=>  $nama_icopim,
						'LINK'	=> $link1.' '.$link2,
						'JENIS'	=> $jenis,
						'temp_now2'=> '3',
						'ipid'	=> $ipid,
						
						));
			$tpl->parseConcatDynamic('row4');
		
			
			$rs2->moveNext();
		}
	
		/// begin for icd - 9
		$tpl->assign(array(
		'row6'=>'',
		'row7' => '',
		'BROWSE' => $base->getLang('Browse')
		));
		
		
		
		///end for icd - 9
		if($ic < 1)
		{
			$tpl->assign(array(
						'row4'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		$this->tpl = $tpl;
		
		
	}/*}}}*/
	
	function sub_serach_icd9($base){

		$key = $this->get_var('q');
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug=true;

		$sql="SELECT a.aui, COALESCE(a.code, '') || ' - ' || COALESCE(a.str, '') as str 
				FROM icd9_rel a 
					LEFT JOIN icd9 b ON (a.aui = b.paui)
				WHERE substr(a.code,1,1) IN ('0','1','2','3','4','5','6','7','8','9')
				AND (lower(a.str) LIKE lower('%".$key."%') OR lower(a.code) LIKE lower('%".$key."%')) AND a.is_aktif = 't' AND a.icd9_2010 = 't'";
		
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
			echo ($rs->fields['str'].'|'.$rs->fields['aui']."\n");
			$rs->moveNext();
		}
		
		die();
	}
	
	function sub_get_icd9($base){
		$aui = $this->get_var('aui');
		
		$sql ="SELECT a.aui,a.cui,a.code,a.str,
				(SELECT nextval('patient_icd9_picd9_seq'::regclass)) as id, snomedct_procedure_code
				FROM icd9_rel a LEFT JOIN icd9 b ON (a.aui = b.paui)
                WHERE b.paui IS NULL AND a.aui='{$aui}'";
		$rs  = $base->dbQuery($sql);
		
		$dtJSON = array();
		if($rs->EOF)
		{
			$dtJSON[] = array('status'=>'0');
		}
		else
		{   
			$dtJSON[] = array('status'=>'1');
			while(!$rs->EOF)
			{
				$dtJSON[] = $rs->fields;
				$rs->moveNext();
			}
		}
			
		die(json_encode($dtJSON));
	}
  	
	function sub_get_list_icd9($base){
		$id = $this->get_var('id');
		
		if($id == '0'){
			$paui = 'A0359065';
		}
		else{
			$paui = $id;
		}
		
		$sql = "SELECT a.aui,a.cui,a.code,a.str,(select Count(aui) FROM icd9 WHERE paui=a.aui) as nextaui
				FROM icd9_rel a JOIN icd9 b ON (a.aui = b.aui) 
				WHERE b.paui='{$paui}' order by a.code";
		$rs = $base->dbQuery($sql);
		
		$dtJSON = array();
		if($rs->EOF)
		{
			$dtJSON[] = array('status'=>'0');
		}
		else
		{   
			$dtJSON[] = array('status'=>'1');
			while(!$rs->EOF)
			{
				$dtJSON[] = $rs->fields;
				$rs->moveNext();
			}
		}
			
		die(json_encode($dtJSON));
	}
	
	function sub_getListDataIcd9ByPatient($base){
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$otdkid = $this->get_var('otdkid');		

		if($otdkid) {
			$add = " AND a.otdkid = $otdkid";
		}

		$sql = "SELECT a.*,b.str FROM patient_icd9 a JOIN icd9_rel b ON (a.aui=b.aui) 
				WHERE a.pid={$pid} and a.regpid={$regpid} {$add} order by no_urut";
		$rs = $base->dbQuery($sql);
		
		$dtJSON = array();
		if($rs->EOF)
		{
			$dtJSON[] = array('status'=>'0');
		}
		else
		{   
			$dtJSON[] = array('status'=>'1');
			while(!$rs->EOF)
			{
				$dtJSON[] = $rs->fields;
				$rs->moveNext();
			}
		}
			
		die(json_encode($dtJSON));
	}

	function sub_insert_dataIcd9($base){
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$did = $this->get_var('did');
		$cui = $this->get_var('cui');
		$code = $this->get_var('code');
		$picd9= $this->get_var('picd9');
		$no_urut = $this->get_var('no_urut');
		$aui = $this->get_var('aui');
		$kode_procedure = $this->get_var('kode_procedure', '0', 'txt');

		$otdkid = $this->get_var('otdkid');	
		if($otdkid){
			$adds = ",otdkid";
			$adds_val = ",{$otdkid}";
		}
		if ($did == '')  {
			$did = $base->dbGetOne("select current_dept_nr from regpatient where regpid=$regpid");
		}
		
		$sql="INSERT INTO patient_icd9 (picd9,pid,regpid,did,aui,cui,code,no_urut,kode_procedure {$adds}) VALUES ({$picd9},{$pid},{$regpid},{$did},'{$aui}','{$cui}','{$code}',{$no_urut}, '{$kode_procedure}' {$adds_val} )";	
		$rs=$base->dbQuery($sql);
		
		die('OK');
	}

	function sub_update_nomorUrutIcd9($base){
		$picd9 = $this->get_var('picd9');
		$no_urut = $this->get_var('no_urut');
		
		$sql = "UPDATE patient_icd9 SET no_urut={$no_urut} WHERE picd9={$picd9}";
		$rs=$base->dbQuery($sql);

		die('OK');
	}
	
	function sub_delete_dataIcd9($base){
		$picd9 = $this->get_var('picd9');
		$from = $this->get_var('from');
		$regpid = $this->get_var('regpid');
		
		$sql="DELETE FROM patient_icd9 WHERE picd9={$picd9}";
		$rs=$base->dbQuery($sql);
		
		if($from == 'eklaim') {	
			$sql_diag9           = "SELECT b.code , b.str,a.picd9
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
			$icd9send     = '';
      while (!$rsx9->EOF)
      {
        $icd9send  .= $rsx9->fields['code']."-";
				
        $rsx9->moveNext();
      }

      $icd9send      .= '-';
      $icd9send      = str_replace('--','',$icd9send);
			
			die($icd9send);
		}
		
		die('OK');
	}
	
	function sub_patient_icd_old($base)/*{{{*/
	{
//		$base->db->debug=1;
		$tpl = $base->_get_tpl('icd.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		
		$tpl->defineDynamicBlock('row4');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
		$temp_now2=$this->get_var('temp_now2',3);
		// === BEGIN TAMBAHAN ICD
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$temp='3';
		$did = $this->get_var('did');
        
		$deftab = $this->get_var('deftab','tab-1');
        $loctab1 = "?mod=patient_icd&pid=$pid&regpid=$regpid&did=$did&deftab=tab-1&".MYSID;
        $loctab2 = "?mod=patient_icd&pid=$pid&regpid=$regpid&did=$did&deftab=tab-2&".MYSID;
        		
		$tpl->assign(array(
        'deftab' => $deftab,
        'loctab1' => $loctab1,
        'loctab2' => $loctab2,
        
		'diagnosa_s'=>$diagnosa_s,
		'diagnosa_o'=>$diagnosa_o,
		'diagnosa_a'=>$diagnosa_a,
		'diagnosa_p'=>$diagnosa_p,
		'textarea_2'=>$textarea_2,
		'bmi'=>$bmi,
		'bp'=>$bp,
		'pr'=>$pr,
		'regpid'=>$regpid,
		'pid'=>$pid,
		'c_vr'=>$c_vr,
		'weight'=>$weight,
		'height_2'=>$height_2,
        'SID' => MYSID, 
		));
			
		if($c_vr==0)
			$tpl->assign('VAR_E2',"window.close();");
		else
		{
			$tpl->assign('VAR_E2',"window.opener['frm_icd'].location.replace('?mod=patient_icd_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
		
		}
		
		$tpl->assign('DISABLE','');

		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'Kembali'	=>	$base->getLang('Kembali'),
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid'],
					'VDID'	=>	$did,
					'TITLE_ICOPIM'	=>	'ICOPIM',
					
					
					));
		//sql utk. assign row 1 dan 2
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		 $sql = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid ORDER BY lower(b.kode), lower(b.nama)
				";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'row2'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&key='.$this->get_var('key').'&'.MYSID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
			
			if($rs->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu++;
				$tpl->assignDynamic('row1',array(
							'KDIAG'	=>	$rs->fields['no_dtd'],
							'DIAG'	=>	$rs->fields['diagnosa_name'],
							'KICD'		=>	$rs->fields['kode'],
							'ICD'		=>	$rs->fields['nama'],
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs->fields['no_terperinci'],
							'VSTATUS'	=>	$rs->fields['status'],
							'VKETERANGAN'	=>	$rs->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi
							));
				$tpl->parseConcatDynamic('row1');
			}
			else														//----------------ini icd tambahan
			{
				$it++;
				$tpl->assignDynamic('row2',array(
							'KDIAGT'	=>	$rs->fields['no_dtd'],
							'DIAGT'	=>	$rs->fields['diagnosa_name'],
							'KICDT'		=>	$rs->fields['kode'],
							'ICDT'		=>	$rs->fields['nama'],
							'IS_BT'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs->fields['no_terperinci'],
							'VSTATUST'	=>	$rs->fields['status'],
							'VKETERANGANT'	=>	$rs->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi
							));
				$tpl->parseConcatDynamic('row2');
			}
			
			$rs->moveNext();
		}
		if($iu < 1)
		{
			$tpl->assign(array(
						'row1'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		if($it < 1)
		{
			$tpl->assign(array(
						'row2'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		
		
		
		
		
		
		
		
		
		//sql utk. assign row 3 dan 4  ICOPIM table patient tindakan

		$tpl->assign(array(
        'TITLE_ICOPIM'	=>	'ICOPIM',
        ));		

		$sql1 = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
		$rs1 = $base->dbquery($sql1);
		if ($rs1->EOF)
		{		
			$sqx = "SELECT bprid FROM bill_patient_row WHERE bphid = 3 AND regpid = $regpid";
			$rx = $base->dbquery($sqx);
			if(!$rx->EOF) {
					$sql2 = "select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						t.ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid) 
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.ptid IN (SELECT x.bill_id FROM bill_patient_row x WHERE x.bphid = 3 AND x.regpid = $regpid)";
			} else {			
					$sq2 = "SELECT regpid FROM or_order WHERE regpid='$regpid'";
					$r2 = $base->dbquery($sq2);
					if ($rs1->EOF)
					{
					$sql2 ="
						SELECT o.ooid as ptid, oo.oboid, oo.regpid , pt.pttid, v.room_prefix, v.class_name, 
							d.name_short AS RUANGAN, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
							 t.ortype_name, ot.tdkname
						FROM ob_order  oo
						LEFT JOIN regpatient a ON (oo.regpid=a.regpid)
						LEFT JOIN department d ON (a.current_dept_nr=d.did) 
						LEFT JOIN poly_tdk_tarif pt ON (pt.pttid=oo.prstid)
						LEFT JOIN poly_tdk_list ptl ON (ptl.ptiid=pt.pttid)
						LEFT JOIN vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						LEFT JOIN icopim_patient ip ON (a.regpid=ip.regpid) 
						LEFT JOIN icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=oo.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
						where oo.regpid='$regpid'";
						if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql2.'</pre>';
					}
					else
					{
				
				
					$sql2 ="select o.ooid as ptid, t.ortype_name , v.room_prefix, v.class_name, d.name_short AS RUANGAN,
								ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name, ot.tdkname,
								o.regpid, a.pid, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name
							from or_order o
								left join regpatient a ON (o.regpid=a.regpid)
								left join department d ON (a.current_dept_nr=d.did) 
								left join or_tindakan ot ON (o.otdkid=ot.otdkid)
								left join or_type t ON (o.or_type=t.otid)
								left join vhotel_bed v ON (a.current_bed_nr=v.hbid)
								left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=ot.otdkid) 
								left join icopim ic ON (ic.icoid=ip.icoid) 
							where o.regpid='$regpid'";				
					}
			}
		}
		else
		{
					
		
			$sql2 = "select a.regpid, a.pid, d.name_short AS RUANGAN , pt.ptid,ptl.tdkname, 
						v.room_prefix, v.class_name, ip.ipid, ip.icoid, ic.icopim_code, ic.icopim_name,
						t.ortype_name
					from patient_tindakan pt 
						left join regpatient a ON (pt.regpid=a.regpid) 
						left join department d ON (a.current_dept_nr=d.did) 
						left join poly_tdk_list ptl ON (pt.ptiid=ptl.ptiid) 
						left join vhotel_bed v ON (a.current_bed_nr=v.hbid) 
						left join icopim_patient ip ON (a.regpid=ip.regpid AND ip.ptid=pt.ptid) 
						left join icopim ic ON (ic.icoid=ip.icoid) 
						left join or_order o ON (o.regpid=pt.regpid)
						left join or_tindakan ot ON (o.otdkid=ot.otdkid)
						left join or_type t ON (o.or_type=t.otid)
					where pt.regpid='$regpid'";
		}
		//$sql = "SELECT regpid FROM patient_tindakan WHERE regpid='$regpid'";
	
	
	
		
		//$sql2.= " ";
					#echo '<pre>'.$sql2.'</pre>';
		$rs2 = $base->dbquery($sql2);
		$no=1;
		if ($rs2->EOF)
		{
			$tpl->assign(array(
						'row4'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}

		while (!$rs2->EOF)
		{
			$ipid= $rs2->fields['ipid'];
			$kode_icopim= $rs2->fields['icopim_code'];
			$nama_icopim= $rs2->fields['icopim_name'];
			$id_tindakan= $rs2->fields ['ptid'];
			
		
			if ($kode_icopim=="")
			{
				$link2 = '<a href="?mod=act_patient_icopim&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&ipid='.$ipid.'&temp_now2='.$temp.'&deftab=tab-2&'.MYSID.'" > Tambah Icopim</a>';
			}
			else 
			{
				$link2= '<a href="?mod=del_icopim&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&did='.$this->get_var('did').'&id_tindakan='.$id_tindakan.'&ipid='.$ipid.'&temp_now2='.$temp_now2.'&deftab=tab-2&'.MYSID.'" title"'.hapus.' onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\'); "> <img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';
			}
													
			{
				$ic++;

								
		
				
				$tpl->assignDynamic('row4',array(
							'NO'	=>	$no,
							'ID_TINDAKAN' => $id_tindakan,
							'TINDAKAN'	=>	$rs2->fields['tdkname'],
							'RUANGAN'	=>  $rs2->fields['ruangan'],
							'NORUANGAN'	=>  $rs2->fields['room_prefix'],
							'KELAS'	=>  $rs2->fields['class_name'],
							'ICOID'	=>  $kode_icopim,
							'ICONAME'	=>  $nama_icopim,
							'LINK'	=> $link2,
							'JENIS'	=> ($rs2->fields['ortype_name']=="")?'-':$rs2->fields['ortype_name'],
							'temp_now2'=> '3',
							'ipid'	=> $ipid,
							
							));
				$tpl->parseConcatDynamic('row4');
				$no++;
			}
			
			$rs2->moveNext();
		}
	
		
		if($ic < 1)
		{
			$tpl->assign(array(
						'row4'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		$this->tpl = $tpl;
		
		
	}/*}}}*/


	function sub_patient_icd_soap_outpatient($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('icd_soap_outpatient.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		$all = $this->get_var('all');
		//$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$temp_now=$this->get_var('temp_now',0);
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || $regpid=='')
                {
                        die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
                }

		// === BEGIN TAMBAHAN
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		
				
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'c_vr'=>$c_vr,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'temp_now'=>$temp_now,
			));
			
		if($c_vr==0)
			$tpl->assign('VAR_E2',"window.close();");
		else
		{
			$tpl->assign('VAR_E2',"window.opener['frm_icd'].location.replace('?mod=patient_icd_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);	
		
		
		}
			/*
			$tpl->assign('VAR_E2',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/
		
		$tpl->assign('DISABLE','');

		//sql info	
		$sql = "SELECT a.regpid,a.current_dept_nr,a.pid,b.sex,AGE(cast(cast(b.date_birth as text) as timestamp)) as umurp
						,b.name_real,b.name_marga, c.name_formal
						,(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter
						,(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar
						,(SELECT f.ir_code FROM emp f WHERE f.pid=a.doctor_id) AS ir_code 
				FROM regpatient a 
					LEFT JOIN department c ON a.current_dept_nr=c.did
					,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));		
		//assign info
		
		$vdid = $rs->fields['current_dept_nr'];
		
		if($all=='')
		{
			$href = '?mod=patient_icd_soap_outpatient&temp_now=1&page=icd&pid='.$pid.'&regpid='.$regpid.'&all=1&'.MYSID;
		}
		else
		{
			$href = '?mod=patient_icd_soap_outpatient&temp_now=1&page=icd&pid='.$pid.'&regpid='.$regpid.'&'.MYSID;
		}
				
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('DRG ICD-10'),
					'NO_REG'	=>	$base->getLang('No REGistrasi'),
					'pada'		=>$base->getLang('pada'),
					'Diagnosa'	=>$base->getLang('diagnosa'),
					'NO_RM'	=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'	=>	$base->getLang('Dokter'),
					'JNS_KEL'	=>	$base->getLang('Jenis Kelamin'),
					'UMUR'	=>	$base->getLang('Umur'),
					'VJNS_KEL'	=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'	=>	$umur,
					'KDIAG'	=>	$base->getLang('No. DTD'),
					'DIAG'	=>	$base->getLang('Nama Diagnosa'),
					'KICD'		=>	$base->getLang('Kode ICD'),
					'ICD'		=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'Kembali'	=>	$base->getLang('Kembali'),
					'FIND'	=>	$base->getLang('Cari'),
					'VKEY'	=>	$this->get_var('key'),
					'VNO_RM'	=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'	=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'	=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'	=>	$rs->fields['regpid'],
					'Kembali'	=>	$base->getLang('Kembali'),
					'TUTUP'	=>	$base->getLang('Tutup'),
					'POLI'	=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'		=>	$rs->fields['name_formal'],
					'VDID'	=>	$vdid,
					'VPID'	=>	$rs->fields['pid'],
					'Tampil ALL ICD' => ($all=='') ? $base->getLang('Lihat Semua Arsip Hasil') : $base->getLang('Lihat hanya registrasi terakhir'),
					'HREF'	=> $href,
					'SINGKATAN' => $base->getLang('Singkatan'),//icep
					));
		//sql utk. assign row
		//$sql = "SELECT a.*,b.* FROM patient_icd a,icd_diagnosa b WHERE (a.regpid=$regpid AND a.icdid=b.icddid)";
		
		if($all=='')
		{
			$sql_cari = " a.regpid=$regpid ";
		}
		else
		{
			$sql_cari = " d.pid=$pid ";
		}
		
		$sql = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, b.singkatan
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
					 left join regpatient d on a.regpid = d.regpid
				WHERE ".$sql_cari." ORDER BY lower(b.kode), lower(b.nama)
				";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'row2'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=2;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&'.SID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';				
			
			if($rs->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu++;
				$tpl->assignDynamic('row1',array(
							'KDIAG'	=>	$rs->fields['no_dtd'],
							'DIAG'	=>	$rs->fields['diagnosa_name'],
							'KICD'		=>	$rs->fields['kode'],
							'ICD'		=>	$rs->fields['nama'],
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs->fields['no_terperinci'],
							'VSTATUS'	=>	$rs->fields['status'],
							'VKETERANGAN'	=>	$rs->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi,
							'VSINGKATAN' => $rs->fields['singkatan'],//icep
							));
				$tpl->parseConcatDynamic('row1');
			}
			else														//----------------ini icd tambahan
			{
				$it++;
				$tpl->assignDynamic('row2',array(
							'KDIAGT'	=>	$rs->fields['no_dtd'],
							'DIAGT'	=>	$rs->fields['diagnosa_name'],
							'KICDT'		=>	$rs->fields['kode'],
							'ICDT'		=>	$rs->fields['nama'],
							'IS_BT'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs->fields['no_terperinci'],
							'VSTATUST'	=>	$rs->fields['status'],
							'VKETERANGANT'	=>	$rs->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi,
							'VSINGKATANT' => $rs->fields['singkatan'],//icep
							));
				$tpl->parseConcatDynamic('row2');
			}
			
			$rs->moveNext();
		}

		if($iu < 1)
		{
			$tpl->assign(array(
						'row1'	=>	'<tr><td align="center" colspan="9">------</td></tr>',
						));
		}
		
		if($it < 1)
		{
			$tpl->assign(array(
						'row2'	=>	'<tr><td align="center" colspan="9">------</td></tr>',
						));
		}
		
		$this->tpl = $tpl;
	}/*}}}*/


	function sub_act_patient_icopim($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('act_patient_icopim.html');
		$tpl->defineDynamicBlock('row1');
		$did = $this->get_var('did');
		$temp_now2=$this->get_var('temp_now2');
		$icoid =$this->get_var('icoid');
		$id_tindakan = $this->get_var('id_tindakan');
		// ==== BEGIN TAMBAHAN
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$key2 = $this->get_var('key2');
		$tdkname= $this->get_var('tdkname');
        
        $deftab = $this->get_var('deftab','tab-2');
        $ipid   = $this->get_var('ipid');
		$mod_from = $this->get_var('mod');
		
		$tpl->assign(array(
		'regpid'=>$regpid,
		'pid'=>$pid,
		'icoid'=>$icoid,
		));
		
		$key2 = strtolower($this->get_var('key2'));
		// === END TAMBAHAN
				
		$tpl->assign(array(
    	'TITLE'	=>	$base->getLang('TAMBAH DATA ICOPIM')." $tdkname",
    	'KODE ICOPIM'	=>	$base->getLang('Kode Icopim'),
    	'NAMA ICOPIM'	=>	$base->getLang('Nama Icopim'),
    	'VREGPID'	=>	$this->get_var('regpid'),
    	'VPID'	=>	$this->get_var('pid'),
    	'ICOID'	=>	$this->get_var('icoid'),
    	'TEMP'	=>	$temp_now2,
    	'REGPID'	=>	$regpid,
    	'PID'	=>	$pid,
    	'VDID'	=>	$did,
    	'ID_TINDAKAN' => $id_tindakan,
    	'TDKNAME' => $tdkname,
    	'temp_now2' =>$temp_now2,
    	'VKEY2' => $key2,
    	'FIND'	=>	$base->getLang('Cari'),
    	'IPID'   =>$ipid,
    	'DEFTAB' => $deftab,
    	));
		
		if ($temp_now2=='2')
		{
			$sql = "select icoid,icopim_code,icopim_name from icopim";
		}

		if ($temp_now2=='3')
		{
            $sql = "select icoid,icopim_code,icopim_name from icopim";
		}
		
		if($key2 !='') {        		
				$sql .=" WHERE (LOWER(icopim_code) LIKE '%%{$key2}%%') 
							OR (LOWER(icopim_name) LIKE '%%{$key2}%%')";
    	}
		$sql .= " ORDER BY icoid, lower(icopim_code), lower(icopim_name)";		
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		
		if ($rs->EOF):
			if($did!='') $ket = ''.$base->getLang('Tidak Ada Data yang cocok dengan Departemen').' '.$base->dbGetOne('select name_formal from department where did='.$did);
			else $ket	=	''.$base->getLang('Tidak Ada Data yang cocok dengan Key yang anda masukkan').'.';		
			$tpl->assign(array(
			'row1'	=>	'',
			'KET'	=>	$ket
			));
		else:
			//$tpl->assign('KET','<br><input type="submit" name="submit" class="buttons" value="'.$base->getLang(' Add ').'">');
			$min=$rs->fields['icoid'];
			$max=$min;
		endif;
		while (!$rs->EOF):
		/*
			if (strlen($rs->fields['kode'])==3): //parent
				$rs->fields['kode'] = "<strong>".$rs->fields['kode']."</strong>";
				$rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
				$bgcolor="#DEE0E0";
				$img = '';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
			else: //child
				$bgcolor="#F3F3F8";
				$img = '<img src="images/icon/child1.gif" align="absmiddle" border=0 alt="Child">';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	''));
			endif;  
			*/
			$icopim_id = $rs->fields['icoid'];
			
		    $tambah2 = '<a href="?mod=add_patient_icopim&mod_from='.$mod_from.'&temp_now2='.$temp_now2.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&icoid='.$icopim_id.'&id_tindakan='.$id_tindakan.'&deftab='.$deftab.'&'.MYSID.'"><img src="images/icon/ceklist.gif" width="16" height="16" align="absmiddle" border=0 alt="Tambah!"></a>		';				
			
			$max=$rs->fields['icoid'];
			$tpl->assignDynamic('row1',array(
			'BGCOLOR'	=>	$bgcolor,
			'ICOPIM_ID'	=>	$icopim_id,
			'VKODE_ICOPIM'	=>	$rs->fields['icopim_code'],//$rs->fields['no_dtd'],
			'VNAMA_ICOPIM'	=>	$rs->fields['icopim_name'],//$img." ".$rs->fields['diagnosa_name'],
			'VTAMBAH'	=>	$tambah2,
			));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		endwhile;
		$tpl->assign(array('VMIN'	=>	$min,'VMAX'	=>	$max));
		$this->tpl = $tpl;	

	}/*}}}*/

	function sub_cari_icd10($base) /*{{{*/
    {
		//$base->db->debug = true;
		$q   = $this->get_var('q');

		$sql = "select a.kode||' - '||a.nama as strnama, 
					   a.icdid,a.nama,b.no_dtd,a.kode,b.diagnosa_name,a.singkatan
				from icd10 a
					 left join icd_diagnosa b on (b.icddid=a.icddid)
					 left join icd10_dept c on (c.icddid=b.icddid)
				where LOWER(a.nama||a.kode) LIKE LOWER('%$q%') AND a.is_aktif = 't' AND a.icd2010 = 't'
				 ORDER BY lower(a.kode), lower(a.nama)";

    	$rs  = $base->dbQuery($sql);

		while(!$rs->EOF)
		{    
			echo $rs->fields['strnama'].'|'.$rs->fields['icdid'].'|'.$rs->fields['kode'].'|'.$rs->fields['nama'].'|'.$rs->fields['no_dtd'].'|'.$rs->fields['diagnosa_name'].'|'.$rs->fields['singkatan']."\n"; // ini harus kutip 2 kalau kutip 1 error
			$rs->moveNext();
		}
        
        die();
		
    }/*}}}*/

	function sub_act_patient_icd($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('act_patient_icd.html');
		
		$did = $this->get_var('did');

		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$from = $this->get_var('from');
			
		$tpl->assign(array(
			'VREGPID'		=>$regpid,
			'VPID'			=>$pid,
			'from'			=>$from,

			'KODE_ICD'		=>	$base->getLang('No. DTD'),
			'NM_ICD'		=>	$base->getLang('Nama Diagnosa'),
			'icd_name'		=>	$base->getLang('Nama ICD'),
			'STATUS'		=>	$base->getLang('Status'),
			'ISDEAD' 		=> $base->getLang('Meninggal'),
			'ISUTAMA'		=>	$base->getLang('Utama'),
			'ISB'			=>	$base->getLang('Bedah'),
			'FUNGSI'		=>	$base->getLang('Fungsi'),
			'No. Daftar Terperinci'=>$base->getlang('Kode ICD'),
			'KD'			=>	$base->getLang('Kode Diagnosa'),
			'ND'			=>	$base->getLang('Nama Diagnosa'),
			'KASUS'			=>	$base->getLang('Kasus'),
			'icd_singkatan' => $base->getLang('Singkatan ICD'),//icep
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_patient_icd_old($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('act_patient_icd.old.html');
		$tpl->defineDynamicBlock('row1');
		$did = $this->get_var('did');
		$temp_now=$this->get_var('temp_now',0);
		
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$by = $this->get_var('by');
		$kode = trim($this->get_var('kode'));
		$from = $this->get_var('from');
		
		$tpl->assign(array(
			'fnew'  => $this->get_var('fnew'),
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'c_vr'=>$c_vr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'temp_now'=>$temp_now,
			'from'=>$from,
			));
			
		
		
		// === END TAMBAHAN
				
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Hasil Pencarian DRG ICD-10'),
					'KODE_ICD'	=>	$base->getLang('No. DTD'),
					'NM_ICD'	=>	$base->getLang('Nama Diagnosa'),
					'icd_name'	=>	$base->getLang('Nama ICD'),
					'STATUS'	=>	$base->getLang('Status'),
					'ISDEAD' => $base->getLang('Meninggal'),
					'ISUTAMA'		=>	$base->getLang('Utama'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'VREGPID'	=>	$this->get_var('regpid'),
					'VPID'	=>	$this->get_var('pid'),
					'No. Daftar Terperinci'=>$base->getlang('Kode ICD'),
					'VDID'	=>	$did,
					'KD'	=>	$base->getLang('Kode Diagnosa'),
					'ND'	=>	$base->getLang('Nama Diagnosa'),
					'VKEY'	=>	$this->get_var('key'),
					'VKODE'	=>	$kode,
					'VBY'	=>	$this->get_var('by'),
					'KASUS'	=>	$base->getLang('Kasus'),
					'icd_singkatan' => $base->getLang('Singkatan ICD'),//icep
					));
		//$key = strtolower($this->get_var('key'));
		$key = strtolower(trim($this->get_var('key'))); 
		
		$sql = "
				select a.icdid,a.nama,b.no_dtd,a.kode,b.diagnosa_name,a.singkatan
				from icd10 a
					 left join icd_diagnosa b on (b.icddid=a.icddid)
					 left join icd10_dept c on (c.icddid=b.icddid)
					 --left join department d on (d.did=c.did)
				where 1=1 
				";
				
		if($by==0) $sql .= ""; // all
		elseif($by==1) $sql .= " AND a.icddid is NULL "; // icd
		else $sql .= " AND a.icddid is NOT NULL "; // diagnosa		
		if($key !='') {        		
				//$sql .=" AND ((LOWER(b.no_dtd) LIKE '%%{$key}%') OR (LOWER(b.no_terperinci) LIKE '%%{$key}%%') OR (LOWER(b.diagnosa_name) LIKE '%%{$key}%%') OR (LOWER(a.nama) LIKE '%%{$key}%%') OR (LOWER(a.kode) LIKE '%%{$key}%%'))";
				//icep
				$sql .= " AND ((LOWER(b.no_dtd) LIKE '%%{$key}%') OR (LOWER(b.no_terperinci) LIKE '%%{$key}%%') OR (LOWER(b.diagnosa_name) LIKE '%%{$key}%%') OR (LOWER(a.nama) LIKE '%%{$key}%%') OR (LOWER(a.kode) LIKE '%%{$key}%%') OR (lower(a.singkatan) LIKE '%%{$key}%%')) ";
    	}
		
		if($kode!='') {
			$sql .= " AND a.kode ILIKE '%%{$kode}%%' ";
		}
		$sql .= " ORDER BY lower(a.kode), lower(a.nama)";		
		
		// echo "<pre>".$sql."</pre>";
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		
		if ($rs->EOF):
			if($did!='') $ket = ''.$base->getLang('Tidak Ada Data yang cocok dengan Departemen').' '.$base->dbGetOne('select name_formal from department where did='.$did);
			else $ket	=	''.$base->getLang('Tidak Ada Data yang cocok dengan Key yang anda masukkan').'.';		
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	$ket
						));
		else:
			$tpl->assign('KET','<input type="submit" name="submit" class="buttons" value="'.$base->getLang(' Add ').'">');
			$min=$rs->fields['icdid'];
			$max=$min;
		endif;
		while (!$rs->EOF):
		/*
			if (strlen($rs->fields['kode'])==3): //parent
				$rs->fields['kode'] = "<strong>".$rs->fields['kode']."</strong>";
				$rs->fields['nama'] = "<strong>".$rs->fields['nama']."</strong>";
				$bgcolor="#DEE0E0";
				$img = '';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	'<tr height="1" bgcolor="#000000"><td colspan="4"><img src="images/icon/none.gif" width="1" height="1" border=0></td></tr>'));
			else: //child
				$bgcolor="#F3F3F8";
				$img = '<img src="images/icon/child1.gif" align="absmiddle" border=0 alt="Child">';
				$tpl->assignDynamic('row1',
						array('PARENT'	=>	''));
			endif;
			*/
			$max=$rs->fields['icdid'];
            //  
            if($rs->fields['header']=='t'){
                $dis        = "disabled=disabled";
            }else{
                $dis        = '';
            }
			$tpl->assignDynamic('row1',array(
                        'VDISSS'    => $dis,
						'BGCOLOR'	=>	$bgcolor,
						'VKODE_ICD'	=>	$rs->fields['kode'],//$rs->fields['no_dtd'],
						'VNAMA_ICD'	=>	$rs->fields['nama'],//$img." ".$rs->fields['diagnosa_name'],
						'rinci'		=>  $rs->fields['no_dtd'],//$rs->fields['kode'],
						'icd_name'	=>  $img." ".$rs->fields['diagnosa_name'],//$rs->fields['nama'],
						'ICDID'		=>	$rs->fields['icdid'],
						
						'Baru'		=>	$base->getLang('Baru'),
						'Lama'		=>	$base->getLang('Lama'),
						'VICD_SINGKATAN' => $rs->fields['singkatan'],//add icep
						));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		endwhile;
		$tpl->assign(array('VMIN'	=>	$min,'VMAX'	=>	$max));
			
		$this->tpl = $tpl;
	}/*}}}*/


	

	function sub_act_patient_icd_soap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('act_patient_icd_soap.html');
		$tpl->defineDynamicBlock('row1');
		$did = $this->get_var('did');
		$temp_now=$this->get_var('temp_now',0);
		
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$by = $this->get_var('by');
		
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'c_vr'=>$c_vr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			'temp_now'=>$temp_now,
			));
			
		
		
		// === END TAMBAHAN
				
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Hasil Pencarian DRG ICD-10'),
					'KODE_ICD'	=>	$base->getLang('Kode ICD'),
					'NM_ICD'	=>	$base->getLang('Nama ICD'),
					'icd_name'	=>	$base->getLang('Nama Diagnosa'),
					'STATUS'	=>	$base->getLang('Status'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'ISUTAMA'		=>	$base->getLang('Utama'),
					'ISB'		=>	$base->getLang('Bedah'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'VREGPID'	=>	$this->get_var('regpid'),
					'VPID'	=>	$this->get_var('pid'),
					'No. Daftar Terperinci'=>$base->getlang('No. DTD'),
					'VDID'	=>	$did,
					'KD'	=>	$base->getLang('Kode Diagnosa'),
					'ND'	=>	$base->getLang('Nama Diagnosa'),
					'VKEY'	=>	$this->get_var('key'),
					'VBY'	=>	$this->get_var('by'),
					'KASUS'	=>	$base->getLang('Kasus'),
					'icd_singkatan' =>	$base->getLang('Singkatan ICD'),
					));
		$key = strtolower(trim($this->get_var('key')));
		//echo "key".$key;
		// BEGIN
		$sql = "
				select a.icdid,a.nama,b.no_dtd,a.kode,b.diagnosa_name,a.singkatan
				from icd10 a
					 left join icd_diagnosa b on (b.icddid=a.icddid)
					 left join icd10_dept c on (c.icddid=b.icddid)
					 --left join department d on (d.did=c.did)
				where 1=1 
				";
				
		if($by==0) $sql .= ""; // all
		elseif($by==1) $sql .= " AND a.icddid is NULL "; // icd
		else $sql .= " AND a.icddid is NOT NULL "; // diagnosa		
		if($key !='') {        		
				$sql .=" AND ((LOWER(b.no_dtd) LIKE '%%{$key}%') OR (LOWER(b.no_terperinci) LIKE '%%{$key}%%') OR (LOWER(b.diagnosa_name) LIKE '%%{$key}%%') OR (LOWER(a.nama) LIKE '%%{$key}%%') OR (LOWER(a.kode) LIKE '%%{$key}%%')  OR (lower(a.singkatan) LIKE '%%{$key}%%'))"; //edit icep
    	}
		$sql .= " ORDER BY lower(a.kode), lower(a.nama)";
		// END	
						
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
		$rs = $p->Execute($sql,'25','25');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			 $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
			
		if ($rs->EOF):
			if($did!='') $ket = ''.$base->getLang('Tidak Ada Data yang cocok dengan Departemen').' '.$base->dbGetOne('select name_formal from department where did='.$did);
			else $ket	=	''.$base->getLang('Tidak Ada Data yang cocok dengan Key yang anda masukkan').'.';		
			$tpl->assign(array(
						'row1'	=>	'',
						'KET'	=>	$ket
						));
		else:
			$tpl->assign('KET','<br><input type="submit" name="submit" class="buttons" value="'.$base->getLang(' Add ').'">');
			$min=$rs->fields['icdid'];
			$max=$min;
		endif;
		while (!$rs->EOF):
				
			$max=$rs->fields['icdid'];
			$tpl->assignDynamic('row1',array(
						'BGCOLOR'	=>	$bgcolor,
						'VKODE_ICD'	=>	$rs->fields['no_dtd'],
						'VNAMA_ICD'	=>	$img." ".$rs->fields['diagnosa_name'],
						'rinci'		=>  $rs->fields['kode'],
						'icd_name'	=>  $rs->fields['nama'],
						'ICDID'	=>	$rs->fields['icdid'],
						'VICD_SINGKATAN' =>	$rs->fields['singkatan'],//icep
						'Baru'		=>	$base->getLang('baru'),
						'Lama'		=>	$base->getLang('Lama'),
						));
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		endwhile;
		$tpl->assign(array('VMIN'	=>	$min,'VMAX'	=>	$max));
			
		$this->tpl = $tpl;
	}/*}}}*/

	
	
	function sub_add_patient_icopim($base)/*{{{*/
	{	//echo print_r($_SESSION);
		if($_SESSION['userdata']->pid == 2) $base->db->debug = false;
		$min=$this->get_var('min');
		$max=$this->get_var('max');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$did = $this->get_var('did');
		$temp_now2=$this->get_var('temp_now2',0);
		$icopimid= $this->get_var('icoid');
		$user = $_SESSION['userdata']->pid;
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		$id_tindakan = $this->get_var('id_tindakan');
		$tdkname = $this->get_var('tdkname');
		$temp='3';
		$deftab = $this->get_var('deftab','tab-2');
        $mod_from = $this->get_var('mod_from');			
		
		if ($id_tindakan=="")
		{
		      die("<script language='javascript'>alert('Data Icopim Belum Ditambahkan!');window.location.replace('?mod=$mod_from&regpid=".$regpid."&pid=".$pid."&did=".$did."&temp_now2=".$temp."&deftab=".$deftab."&".MYSID."');</script>");
		}
		
		$sqp = "SELECT * FROM icopim_patient WHERE regpid='$regpid' and ptid='$id_tindakan' and icoid='$icopimid' ";
						
		$rp = $base->dbQuery($sqp);				
						
		if ($rp->EOF)
		{			
			$mod = ($mod_from=='act_patient_icopim_soap') ? 'patient_icd_soap_outpatient' : 'patient_icd';
			
			$sqi ="INSERT INTO icopim_patient (icoid, regpid, create_date, create_id,ptid)
					VALUES ('$icopimid','$regpid',now(),'$user','$id_tindakan')";
			$ri = $base->dbQuery($sqi); 
			/*die("<script language='javascript'>
					alert('Data Icopim Sudah Masuk!');
					window.location.replace('?mod=$mod&regpid=".$regpid."&pid=".$pid."&did=".$did."&temp_now2=".$temp."&deftab=".$deftab."&".MYSID."');
					</script>");*/
			die("<script language='javascript'>
					window.opener.location.reload();
					alert('Data Icopim Sudah Masuk!');
					window.location.replace('?mod=cari_icopim&mod_from=patient_icd_soap_outpatient&regpid=$regpid&pid=$pid&did=$did&id_tindakan=$id_tindakan&tdkname=$tdkname&temp_now2=3&".MYSID."');
					</script>");
			
		}
		else
		{	
			die("<script language='javascript'>alert('Sudah ada Data!');window.location.replace('?mod=$mod_from&regpid=".$regpid."&pid=".$pid."&did=".$did."&temp_now2=".$temp."&deftab=".$deftab."&".MYSID."');</script>");
		}
		//$rp = $base->dbQuery($sqp);
		//$umur = $rp->fields['umur'];
		//$umur_bln = $rp->fields['umur_bln'];
		//$umur_hari = $rp->fields['umur_hari'];
		//$tpl->assign('temp_now',$temp_now);
		/*
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			));
			
	
		foreach($this->Q['icdid'] as $k => $v)
		{			
			if ($this->get_var('icdid'.$i)):
				$icdid = $this->get_var('icdid'.$i);
				$status = $this->get_var('status'.$v);
				$is_utama = $this->get_var('is_utama'.$v, 'f');
				$is_b = $this->get_var('is_bedah'.$v, 'f');
				$kasus_baru = $this->get_var('kasus'.$v, 1);
				//check data yg ada
				$sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND icdid=".$v;
				$rs = $base->dbquery($sql);
				if (!$rs->EOF): //data sudah ada
					die("<script language='javascript'>alert('Sudah ada Data yang sama!');window.location.replace('?mod=act_patient_icd&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmid=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&key=".$key."&by=".$by."&cari=".$cari."&did=".$did."&".SID."');</script>");
				else:
					if ($status=="Most responsible"):	//check status IF 'Most responsible'
						$sql = "SELECT * FROM patient_icd WHERE (regpid=$regpid AND status='Most responsible')";
						$rs = $base->dbquery($sql);
						if (!$rs->EOF): //sudah ada data dgn status Most responsible
							die("<script language='javascript'>alert('Sudah ada Data dgn status Most responsible!');window.location.replace('?mod=act_patient_icd&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmid=".$bmi."&weight=".$weight."&height_2=".$height_2."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&did=".$did."&key=".$key."&by=".$by."&cari=".$cari."&".SID."');</script>");
						endif;
					endif;
					$create_id=$_SESSION['userdata']->pid;
					
					$sql = "INSERT INTO patient_icd(regpid,icdid,status,is_utama,is_bedah,modify_id,create_id, kasus, umur, umur_bln, umur_hari) VALUES($regpid,$v,'$status','$is_utama','$is_b',$create_id,$create_id, $kasus_baru, $umur, $umur_bln, $umur_hari)"; 					
					$rs = $base->dbquery($sql);					
				endif;				
			endif;
		}
		
		if($temp_now==0)
		{		
			die('<script language="javascript">
				window.location.replace(\'?mod=act_patient_icd&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'\');
			</script>');
		}
		else
		{
			die('<script language="javascript">
				window.location.replace(\'?mod=act_patient_icd_soap&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'\');
			</script>');
		
		}
*/	
	}/*}}}*/

	function sub_add_patient_icd($base)/*{{{*/
	{	
       // if($this->S['userdata']->pid==1) $base->db->debug = true;

		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');

		$from = $this->get_var('from');
        $icdid = $this->get_var('icdid');
		// kel : cari tanggal lahir pasien
		$sqp = "SELECT DATE_PART('year', AGE(date_birth)) as umur
               			, DATE_PART('month', AGE(date_birth)) as umur_bln
               			, DATE_PART('day', AGE(date_birth)) as umur_hari 
				FROM person WHERE pid=$pid";
		$rp = $base->dbQuery($sqp);
		$umur = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
		$umur_bln = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
		$umur_hari = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');
	
		if(empty($icdid) && !is_array($icdid))
		{
		        die('<script language="javascript">
    					alert(\'Pilih dulu icd nya!\');
    					window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
                    </script>');
		}

		foreach($icdid as $k => $v)
		{			
			$status = $this->get_var('status'.$v);
			$is_dead = $this->get_var('is_dead'.$v, 'f');
			$is_utama = $this->get_var('is_utama'.$v, 'f');

            if($is_utama=='t'){
                $d=1;
            }else{
                $d = $base->dbGetOne("SELECT MAX(urut) FROM patient_icd where regpid=$regpid")+1;
                
                if($d==1){
                    $d=2;
                }
            }
                
			$is_b = $this->get_var('is_bedah'.$v, 'f');
			$kasus_baru = $this->get_var('kasus'.$v, 1);

			//check data yg ada
			// $sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND is_utama='{$is_utama}' AND icdid=".$v;
			$sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND icdid=".$v;
			$rs = $base->dbquery($sql);
			if (!$rs->EOF) //data sudah ada
			{
			   if($from == 'histori'){
				die('<script language="javascript">
                                                alert(\'Sudah ada Data yang sama!\');
                                                window.location.replace(\'?mod=patient_icd_noheader&cmd=icd_histori&pid='.$pid.'&regpidd='.$regpid.'&'.MYSID.'\');
                                        </script>');
			   }else{
				   die('<script language="javascript">
						alert(\'Sudah ada Data yang sama!\');
						window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
					</script>');
			   }
			}
			else
			{
				if ($status=="Most responsible")	//check status IF 'Most responsible'
				{
					$sql = "SELECT * FROM patient_icd WHERE (regpid=$regpid AND status='Most responsible')";
					$rs = $base->dbquery($sql);
					if (!$rs->EOF) //sudah ada data dgn status Most responsible
                    {
			    			if($from == 'histori'){
			                                die('<script language="javascript">
                        		                        alert(\'Sudah ada Data dgn status Most responsible!\');
                                        		        window.location.replace(\'?mod=patient_icd_noheader&cmd=icd_histori&pid='.$pid.'&regpidd='.$regpid.'&'.MYSID.'\');
		                                        </script>');
                		           	}else{
		                    die('<script language="javascript">
								alert(\'Sudah ada Data dgn status Most responsible!\');
								window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
							</script>');
					}
		     }
				}

				$create_id=$_SESSION['userdata']->pid;
				$from = $this->get_var('from');

				if ($from == 'eklaim') {
					$tbl = "patient_icd_eklaim";
				}else{
					$tbl = "patient_icd";
				}

				$current_pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = $regpid");

				$sudah_pernah = $base->dbGetOne("SELECT pi.icdid
								FROM $tbl pi
								JOIN regpatient rp ON pi.regpid = rp.regpid
								WHERE rp.pid = '$current_pid'
								AND pi.icdid = '$v'
								LIMIT 1");
				if ($sudah_pernah) {
					$kasus_final = 2; // Kasus Lama
				} else {
					$kasus_final = 1; // Kasus Baru
				}

			  if($is_utama == 't'){
					$cek_utama = $base->dbGetOne("SELECT icdid FROM patient_icd WHERE regpid = $regpid AND is_utama IS TRUE");
				  if($cek_utama){
							die('<script language="javascript">
                                                    alert(\'Sudah ada Data ICD Utama!\');
                                                    window.location.replace(\'?mod=cari_icd10&pid='.$pid.'&regpidd='.$regpid.'&'.MYSID.'\');
                                            </script>');
					}
			  }

				$sql = "INSERT INTO ".$tbl." (regpid,icdid,status,is_utama,is_bedah,modify_id,create_id, kasus, umur, umur_bln, umur_hari,is_dead,urut) VALUES($regpid,$v,'$status','$is_utama','$is_b',$create_id,$create_id, $kasus_baru, $umur, $umur_bln, $umur_hari,'$is_dead','$d')"; 					
				$rs = $base->dbquery($sql);					
			}

            $d++;
		}

		if($from == 'eklaim') {
			echo '<script language="javascript">window.opener.reloadKlaim();</script>';
		}

		die('<script language="javascript">
				window.opener.location.reload();window.close();
				</script>');

        
	}/*}}}*/
	
	function sub_add_patient_icd_old2($base)/*{{{*/
	{	
        //$base->db->debug = true;
		$min=$this->get_var('min');
		$max=$this->get_var('max');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$by = $this->get_var('by');
		$key = $this->get_var('key');
		$cari = $this->get_var('cari');
		$did = $this->get_var('did');
		$temp_now=$this->get_var('temp_now',0);
		
        $fnew = $this->get_var('fnew');
				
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		
		// kel : cari tanggal lahir pasien
		$sqp = "SELECT DATE_PART('year', AGE(date_birth)) as umur
               			, DATE_PART('month', AGE(date_birth)) as umur_bln
               			, DATE_PART('day', AGE(date_birth)) as umur_hari 
				FROM person WHERE pid=$pid";
		$rp = $base->dbQuery($sqp);
		$umur = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
		$umur_bln = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
		$umur_hari = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');
		//$tpl->assign('temp_now',$temp_now);
		/*
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			));
			
		*/
	
		if(empty($this->Q['icdid']) && !is_array($this->Q['icdid'])){
		    //if($fnew!=''){
		        die('<script language="javascript">
    					alert(\'Pilih dulu icd nya!\');
    					window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
                    </script>');
		    /*}else{
            
    			if($temp_now==0)
    			{		
    				die('<script language="javascript">
    					alert(\'Pilih dulu icd nya!\');
    					window.location.replace(\'?mod=act_patient_icd&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    				</script>');
    			}
    			else
    			{
    				die('<script language="javascript">
    					alert(\'Pilih dulu icd nya!\');
    					window.location.replace(\'?mod=act_patient_icd_soap&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    				</script>');
    			
    			}
            }*/
		}

		foreach($this->Q['icdid'] as $k => $v)
		{			
			if ($this->get_var('icdid'.$i)):
				$icdid = $this->get_var('icdid'.$i);
				$status = $this->get_var('status'.$v);
				$is_dead = $this->get_var('is_dead'.$v, 'f');
				$is_utama = $this->get_var('is_utama'.$v, 'f');

                if($is_utama=='t'){
                    $d=1;
                }else{
                    $d = $base->dbGetOne("SELECT MAX(urut) FROM patient_icd where regpid=$regpid")+1;
                    
                    if($d==1){
                        $d=2;
                    }
                }
                
				$is_b = $this->get_var('is_bedah'.$v, 'f');
				$kasus_baru = $this->get_var('kasus'.$v, 1);
				//check data yg ada
				// $sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND is_utama='{$is_utama}' AND icdid=".$v;
				$sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND icdid=".$v;
				$rs = $base->dbquery($sql);
				if (!$rs->EOF): //data sudah ada
                   
		            //if($fnew!=''){
                        die('<script language="javascript">
    							alert(\'Sudah ada Data yang sama!\');
    							window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
    						</script>');
                    /*}else{
    					if($temp_now==0)
    					{		
    						die('<script language="javascript">
    							alert(\'Sudah ada Data yang sama!\');
    							window.location.replace(\'?mod=act_patient_icd&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    						</script>');
    					}
    					else
    					{
    						die('<script language="javascript">
    							alert(\'Sudah ada Data yang sama!\');
    							window.location.replace(\'?mod=act_patient_icd_soap&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    						</script>');
    					
    					}
                    }*/
				else:
					if ($status=="Most responsible"):	//check status IF 'Most responsible'
						$sql = "SELECT * FROM patient_icd WHERE (regpid=$regpid AND status='Most responsible')";
						$rs = $base->dbquery($sql);
						if (!$rs->EOF): //sudah ada data dgn status Most responsible
                             //if($fnew!=''){
                                die('<script language="javascript">
            							alert(\'Sudah ada Data dgn status Most responsible!\');
            							window.location.replace(\'?mod=cari_icd10&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key='.$key.'&fnew='.$fnew.'&'.MYSID.'\');
            						</script>');
                            /*}else{
                            
    							if($temp_now==0)
    							{		
    								die('<script language="javascript">
    									alert(\'Sudah ada Data dgn status Most responsible!\');
    									window.location.replace(\'?mod=act_patient_icd&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    								</script>');
    							}
    							else
    							{
    								die('<script language="javascript">
    									alert(\'Sudah ada Data dgn status Most responsible!\');
    									window.location.replace(\'?mod=act_patient_icd_soap&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
    								</script>');
    							
    							}
                            }*/
						endif;
					endif;
					$create_id=$_SESSION['userdata']->pid;
					$from = $this->get_var('from');
					if ($from == 'eklaim') {
						$tbl = "patient_icd_eklaim";
					}else{
						$tbl = "patient_icd";
					}
					$sql = "INSERT INTO ".$tbl." (regpid,icdid,status,is_utama,is_bedah,modify_id,create_id, kasus, umur, umur_bln, umur_hari,is_dead,urut) VALUES($regpid,$v,'$status','$is_utama','$is_b',$create_id,$create_id, $kasus_baru, $umur, $umur_bln, $umur_hari,'$is_dead','$d')"; 					
					$rs = $base->dbquery($sql);					
				endif;				
			endif;
            $d++;
		}
             die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');

        
	}/*}}}*/
	
    
    	function sub_add_patient_icd__($base)/*{{{*/
	{	
		$min=$this->get_var('min');
		$max=$this->get_var('max');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$by = $this->get_var('by');
		$key = $this->get_var('key');
		$cari = $this->get_var('cari');
		$did = $this->get_var('did');
		$temp_now=$this->get_var('temp_now',0);
		
        $fnew = $this->get_var('fnew');		
				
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
		$regpid = (int) $this->get_var('regpid');
        $pid = (int) $this->get_var('pid');
		
		// kel : cari tanggal lahir pasien
		$sqp = "SELECT DATE_PART('year', AGE(date_birth)) as umur
               			, DATE_PART('month', AGE(date_birth)) as umur_bln
               			, DATE_PART('day', AGE(date_birth)) as umur_hari 
				FROM person WHERE pid=$pid";
		$rp = $base->dbQuery($sqp);
		$umur = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
		$umur_bln = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
		$umur_hari = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');
		//$tpl->assign('temp_now',$temp_now);
		/*
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'weight'=>$weight,
			'height_2'=>$height_2,
			));
			
		*/
	
		if(empty($this->Q['icdid']) && !is_array($this->Q['icdid'])){
			if($temp_now==0)
			{		
				die('<script language="javascript">
					alert(\'Pilih dulu icd nya!\');
					window.location.replace(\'?mod=cari_icd10&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
				</script>');
			}
			else
			{
				die('<script language="javascript">
					alert(\'Pilih dulu icd nya !\');
					window.location.replace(\'?mod=act_patient_icd_soap&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
				</script>');
			
			}
		}

		foreach($this->Q['icdid'] as $k => $v)
		{			
			if ($this->get_var('icdid'.$i)):
				$icdid = $this->get_var('icdid'.$i);
				$status = $this->get_var('status'.$v);
				$is_dead = $this->get_var('is_dead'.$v, 'f');
				$is_utama = $this->get_var('is_utama'.$v, 'f');
				$is_b = $this->get_var('is_bedah'.$v, 'f');
				$kasus_baru = $this->get_var('kasus'.$v, 1);
				//check data yg ada
				$sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND is_utama='{$is_utama}' AND icdid=".$v;
				$rs = $base->dbquery($sql);
				if (!$rs->EOF): //data sudah ada
					if($temp_now==0)
					{		
						die('<script language="javascript">
							alert(\'Sudah ada Data yang sama!\');
							window.location.replace(\'?mod=cari_icd10&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
						</script>');
					}
					else
					{
						die('<script language="javascript">
							alert(\'Sudah ada Data yang sama!\');
							window.location.replace(\'?mod=cari_icd10&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
						</script>');
					
					}
				else:
					if ($status=="Most responsible"):	//check status IF 'Most responsible'
						$sql = "SELECT * FROM patient_icd WHERE (regpid=$regpid AND status='Most responsible')";
						$rs = $base->dbquery($sql);
						if (!$rs->EOF): //sudah ada data dgn status Most responsible
							if($temp_now==0)
							{		
								die('<script language="javascript">
									alert(\'Sudah ada Data dgn status Most responsible!\');
									window.location.replace(\'?mod=cari_icd10&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
								</script>');
							}
							else
							{
								die('<script language="javascript">
									alert(\'Sudah ada Data dgn status Most responsible!\');
									window.location.replace(\'?mod=cari_icd10&temp_now='.$temp_now.'&c_vr='.$c_vr.'&textarea_2='.$textarea_2.'&pr='.$pr.'&bp='.$bp.'&bmid='.$bmi.'&weight='.$weight.'&height_2='.$height_2.'&diagnosa_p='.$diagnosa_p.'&diagnosa_a='.$diagnosa_a.'&diagnosa_o='.$diagnosa_o.'&diagnosa_s='.$diagnosa_s.'&regpid='.$regpid.'&pid='.$pid.'&did='.$did.'&key=$key&by=$by&cari=$cari&'.MYSID.'&key='.$key.'\');
								</script>');
							
							}
						endif;
					endif;
					$create_id=$_SESSION['userdata']->pid;
					
					$sql = "INSERT INTO patient_icd(regpid,icdid,status,is_utama,is_bedah,modify_id,create_id, kasus, umur, umur_bln, umur_hari,is_dead) VALUES($regpid,$v,'$status','$is_utama','$is_b',$create_id,$create_id, $kasus_baru, $umur, $umur_bln, $umur_hari,'$is_dead')"; 					
					$rs = $base->dbquery($sql);					
				endif;				
			endif;
		}
		
	/*	die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');*/
            die('<script language="javascript">
				window.opener.location.reload();
                window.location.replace("?mod=cari_icd10&pid='.$pid.'&regpid='.$regpid.'&did='.$did.'")
			</script>');
	
	}/*}}}*/
	
	function sub_add_patient_icd_old($base)/*{{{*/
	{	
		#$base->db->debug = true;
		$min=$this->get_var('min');
		$max=$this->get_var('max');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$by = $this->get_var('by');
		$key = $this->get_var('key');
		$cari = $this->get_var('cari');
		for ($i=$min;$i<=$max;$i++)
		{			
			if ($this->get_var('icdid'.$i)):
				$icdid = $this->get_var('icdid'.$i);
				$status = $this->get_var('status'.$i);
				//check data yg ada
				$sql = "SELECT * FROM patient_icd WHERE regpid=$regpid AND icdid=$icdid";
				$rs = $base->dbquery($sql);
				if (!$rs->EOF): //data sudah ada
					die("<script language='javascript'>alert('".$base->getLang('Sudah ada Data yang sama')."!');window.location.replace('?mod=act_patient_icd&regpid=$regpid&pid=$pid&key=$key&by=$by&cari=$cari&".SID."');</script>");
				else:
					if ($status=="Most responsible"):	//check status IF 'Most responsible'
						$sql = "SELECT * FROM patient_icd WHERE (regpid=$regpid AND status='Most responsible')";
						$rs = $base->dbquery($sql);
						if (!$rs->EOF): //sudah ada data dgn status Most responsible
							die("<script language='javascript'>alert('Sudah ada Data dgn status Most responsible!');window.location.replace('?mod=act_patient_icd&regpid=$regpid&pid=$pid&key=$key&by=$by&cari=$cari&".SID."');</script>");
						endif;
					endif;
					$create_id=$_SESSION['userdata']->pid;
					//sql insert
					$sql = "INSERT INTO patient_icd(regpid,icdid,status,modify_id,create_id) VALUES($regpid,$icdid,'$status',$create_id,$create_id)";
					die($sql);
					$rs = $base->dbquery($sql);					
				endif;				
			endif;
		}
	}/*}}}*/

	function sub_del_patient_icd($base)/*{{{*/
	{
		// if($this->S['userdata']->pid==1)$base->db->debug=true;
		$paid=$this->get_var('paid');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$by = $this->get_var('by');
		$key = $this->get_var('key');
		$cari = $this->get_var('cari');
		$did = $this->get_var('did');
		$did = $this->get_var('did');
		$temp_now=$this->get_var('temp_now',0);
		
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
        $fnew = $this->get_var('fnew');
		$from = $this->get_var('from');
		//sql
		//sql
		if($from=='eklaim'){
						$sql = "DELETE FROM patient_icd_eklaim WHERE paid=$paid";
//			$sql = "DELETE FROM patient_icd WHERE paid=$paid";
		}else{
			$sql = "DELETE FROM patient_icd WHERE paid=$paid";
		}
		$rs = $base->dbquery($sql);
        // $sqq    = "SELECT * FROM patient_icd WHERE regpid=$regpid and urut <> 1 order by urut asc";
		// $rs = $base->dbquery($sqq);
		// //update urutan
		// $i=2;		
		// while (!$rs->EOF)
		// {

			// $base->dbGetOne("UPDATE patient_icd SET urut='".$i."' WHERE  regpid='".$regpid."' and paid='".$rs->fields['paid']."' and urut <> 1");
			
			// $i++;
			// $rs->movenext();
			
		// }                
        
        if($this->get_var('from')=='patient_icd_soap_outpatient_directantrian'){
            die("<script language='javascript'>window.location.replace('?mod=".$this->get_var('from')."&temp_now=1&page=icd&pid=".$pid."&regpid=".$regpid."&did=".$did."&".MYSID."');</script>");
        }

	    	if($this->get_var('from_eklaim','f') == 't'){
      			echo "<script language='javascript'>window.opener.location.reload();</script>";
    		}
        
		if($fnew=='t'){
		   die("<script language='javascript'>window.location.replace('?mod=patient_icd_soap_outpatient&temp_now=1&page=icd&pid=".$pid."&regpid=".$regpid."&did=".$did."&".MYSID."');</script>");
		}else if($fnew=='s'){
		   die("<script language='javascript'>window.location.replace('?mod=soap_bar_outpatient&page=soap&pid=".$pid."&regpid=".$regpid."&did=".$did."&".MYSID."');</script>");
		}else{
    		die("<script language='javascript'>window.location.replace('?mod=patient_icd&pid=".$pid."&regpid=".$regpid."&did=".$did."&from_eklaim=".$this->get_var('from_eklaim','f')."&".MYSID."');</script>");
		}
		
		
		/* if($temp_now==0)
		{
			die("<script language='javascript'>window.location.replace('?mod=patient_icd&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&did=".$did."&key=".$key.'&'.MYSID."');</script>");
		
		}
		else
		{
			die("<script language='javascript'>window.location.replace('?mod=patient_icd&temp_now=".$temp_now."&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&key=".$key."&by=".$by."&cari=".$cari."&did=".$did."&key=".$key.'&'.MYSID."');</script>");
		
		} */
		
		/*
		
		
		if ($this->get_var('cari'))
		{
			die("<script language='javascript'>window.location.replace('?mod=act_patient_icd_soap&temp_now=".$temp_now."&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&key=".$key."&by=".$by."&cari=".$cari."&did=".$did."&".SID."');</script>");
		}
		else
		{
			die("<script language='javascript'>window.location.replace('?mod=act_patient_icd&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&did=".$did."&".SID."');</script>");
		}		
		
		
		*/
		
			
	}/*}}}*/

	function sub_del_icopim($base)/*{{{*/
	{
		$paid=$this->get_var('paid');
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		$ipid = $this->get_var('ipid');
		$did = $this->get_var('did');
		$mod_from = $this->get_var('mod_from');
		$temp_now2=$this->get_var('temp_now2',0);
        $deftab = $this->get_var('deftab','tab-2');
		$temp='3';
		
		//sql
		$sql = "DELETE FROM icopim_patient WHERE ipid=$ipid";
		$rs = $base->dbquery($sql);
		
        die("<script language='javascript'>window.location.replace('?mod=$mod_from&regpid=".$regpid."&pid=".$pid."&did=".$did."&temp_now2=".$temp."&deftab=".$deftab."&".MYSID."');</script>");
		
		
		
		/*
		
		
		if ($this->get_var('cari'))
		{
			die("<script language='javascript'>window.location.replace('?mod=act_patient_icd_soap&temp_now=".$temp_now."&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&key=".$key."&by=".$by."&cari=".$cari."&did=".$did."&".SID."');</script>");
		}
		else
		{
			die("<script language='javascript'>window.location.replace('?mod=act_patient_icd&weight=".$weight."&height_2=".$height_2."&c_vr=".$c_vr."&textarea_2=".$textarea_2."&pr=".$pr."&bp=".$bp."&bmi=".$bmi."&diagnosa_p=".$diagnosa_p."&diagnosa_a=".$diagnosa_a."&diagnosa_o=".$diagnosa_o."&diagnosa_s=".$diagnosa_s."&regpid=".$regpid."&pid=".$pid."&did=".$did."&".SID."');</script>");
		}		
		
		
		*/
		
			
	}/*}}}*/
	
	function sub_patient_icd_discharge($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('patient_discharge_icd.html');
    $tpl->defineDynamicBlock('dead_time');
  
    $d = new DateParse();
		$reason = $base->dbQuery("SELECT reg_status, to_char(dead_time, 'dd-mm-yyyy') as dead_time
                              , to_char(dead_time, 'HH24') as dead_time_hour
                              , to_char(dead_time, 'MI') as dead_time_minute, discharge_notes
                              FROM regpatient WHERE regpid=".$this->get_var('regpid'));
    
    $reg_status = $this->get_var('reg_status', $reason->fields['reg_status']);
		
    if($reason->fields['dead_time_hour'] == '') $reason->fields['dead_time_hour'] = date('G');
    if($reason->fields['dead_time_minute'] == '') $reason->fields['dead_time_minute'] = date('i');
    $hours = $d->get_combo_option_hour($reason->fields['dead_time_hour']);
    $minute = $d->get_combo_option_minute($reason->fields['dead_time_minute']);
		switch($reg_status)
		{
			case 'refusal':
				$sel_refusal = 'selected';
				break;
			case 'rujuk':
				$sel_rujuk = 'selected';
				break;
			case 'dead':
				$sel_dead = 'selected';
				break;
			default:
				$sel_normal = 'selected';
				break;
		}
    
    if($reg_status != 'dead')
      $tpl->assign('dead_time' ,'');
		
		$tpl->assign(array(
			'ALERTMSG'	=>	$base->getLang('Pasien Akan Dikeluarkan Dari Rumah Sakit'),
			'DISCHARGE PATIENT'	=>	$base->getLang('Pasien Keluar'),
			'REASON'		=>	$base->getLang('Alasan Keluar'),
			'PULANG'		=>	$base->getLang('anjuran dokter (blh pulang)'),
			'TOLAK_RAWAT'		=>	$base->getLang('Tolak Rawat'),
			'DIRUJUK'		=>	$base->getLang('Dirujuk'),
			'MENINGGAL'		=>	$base->getLang('Meninggal'),
			'SENDIRI'		=>	$base->getlang('Kehendak Pasien (plg paksa)'),
			'sel_normal'	=>	$sel_normal,
			'sel_refusal'	=>	$sel_refusal,
			'sel_rujuk'	=>	$sel_rujuk,
			'sel_dead'	=>	$sel_dead,
			'REGPID'		=>	$this->get_var('regpid'),
      'KETERANGAN'  => ($reg_status == 'dead') ? $base->getLang('Keterangan Meninggal') : $base->getLang('Keterangan Keluar'),
      'TGL_KELUAR'  => $base->getLang('Tanggal / Jam Meninggal'),
      'VDISCHARGE_DATE' => ($reason->fields['dead_time'] != '') ? $reason->fields['dead_time'] : date('d-m-Y'),
      'HOURS'     => $hours,
      'MINUTE'    => $minute,
      'VKETERANGAN' =>$reason->fields['discharge_notes'],
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_patient_icd_discharge_act($base)/*{{{*/
	{
		$rec = $this->P;
	    	$date_time = $this->get_var('date_time').' '.$this->get_var('hour').':'.$this->get_var('minute');
			$pid = $_SESSION['userdata']->pid;
			$date = date('d-m-Y H:M:S');
			
    	if($this->get_var('reg_status') == 'dead') {
      		$rec['dead_time'] = $date_time;
			$rec['is_discharged'] = "t";
			$rec['discharge_date'] ="now()";
			$rec['discharge_by'] = $pid;
			$rec['file_masuk'] = "t";
			$rec['file_masuk_date'] = "now()";
			
		}else{
		  	$rec['dead_time'] = "";
			$rec['is_discharged'] = "t";
			$rec['discharge_date'] = "now()";
			$rec['discharge_by'] = $pid;
			$rec['file_masuk'] = "t";
			$rec['file_masuk_date'] = "now()";
		}
		$sql = "SELECT reg_status, discharge_notes, dead_time,is_discharged,discharge_date,discharge_by,file_masuk,file_masuk_date  FROM regpatient WHERE regpid=".$this->get_var('regpid');
		$rs = $base->dbQuery($sql);
		
		$sqli = $base->db->getUpdateSql($rs,$rec);
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		
		if(!$ok)
		{
			$base->db->rollBackTrans();
			echo '<script language=javascript>alert(\'gagal\')</script>';
			die('<script language=javascript>window.close();</script>');
			break;
		}
		else
			$base->db->commitTrans();
		
		die('<script language=javascript>window.opener.hal(); window.close();</script>');
		
	}/*}}}*/

  function sub_serach_icd10($base){
    $key = $this->get_var('q');
    /*
    $sql_old="SELECT a.aui, COALESCE(a.code, '') || ' - ' || COALESCE(a.str, '') as str 
        FROM icd9_rel a 
          LEFT JOIN icd9 b ON (a.aui = b.paui)
        WHERE b.paui IS NULL and substr(a.code,1,1) IN ('0','1','2','3','4','5','6','7','8','9')
        AND (lower(a.str) LIKE lower('".$key."%') OR lower(a.code) LIKE lower('".$key."%'))";*/

    $sql ="SELECT a.kode,COALESCE(a.kode, '') || ' - ' || COALESCE(a.nama, '') as str 
        from icd10 a
             left join icd_diagnosa b on (b.icddid=a.icddid)
             left join icd10_dept c on (c.icddid=b.icddid)
        where 1=1 
        AND (lower(a.nama) LIKE lower('%".$key."%') OR lower(a.kode) LIKE lower('%".$key."%'))";
    
    $rs  = $base->dbQuery($sql);
    while(!$rs->EOF)
    {    
      echo ($rs->fields['str'].'|'.$rs->fields['kode']."\n");
      $rs->moveNext();
    }
    
    die();
  }

  function sub_get_icd10($base){
    $kode = $this->get_var('kode');
    /*
    $sql_old ="SELECT a.aui,a.cui,a.code,a.str,(SELECT nextval('patient_icd9_picd9_seq'::regclass)) as id 
        FROM icd9_rel a LEFT JOIN icd9 b ON (a.aui = b.paui)
                WHERE b.paui IS NULL AND a.aui='{$aui}'";*/
        $sql ="SELECT a.icdid,a.nama,b.no_dtd,a.kode,b.diagnosa_name,a.singkatan,a.header
        from icd10 a
           left join icd_diagnosa b on (b.icddid=a.icddid)
           left join icd10_dept c on (c.icddid=b.icddid)
        where a.kode='{$kode}' ";
    $rs  = $base->dbQuery($sql);
    
    $dtJSON = array();
    if($rs->EOF)
    {
      $dtJSON[] = array('status'=>'0');
    }
    else
    {   
      $dtJSON[] = array('status'=>'1');
      while(!$rs->EOF)
      {
        $dtJSON[] = $rs->fields;
        $rs->moveNext();
      }
    }
      
    die(json_encode($dtJSON));
  }

	//B: FT-191314-
  	function sub_proses_updateIcd10($base){
	        //if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        	$regpid = $this->get_var('regpid','','int');
	        $code = $this->get_var('code','','txt');

        	$icdid = $this->get_var('icdid','','int');
	        if($icdid == '' && $code != '')  {
        	        $icdid = $base->dbGetOne("SELECT b.icdid from patient_icd_eklaim a, icd10 b where a.icdid = b.icdid AND a.regpid = ".$regpid." AND b.kode='{$code}' limit 1");
	        }
        	if($icdid != '')  {
                        $sql_reset = "UPDATE patient_icd_eklaim set is_utama = FALSE WHERE regpid=".$regpid;
                        $rs_reset=$base->dbQuery($sql_reset);
                        $sql = "UPDATE patient_icd_eklaim set is_utama = TRUE WHERE regpid=".$regpid." AND icdid = ".$icdid;
                        $rs=$base->dbQuery($sql);
                        die('OK');
                }
        }
  	//E: FT-191314-

	function sub_proses_dataIcd10($base){
		$pid = $this->get_var('pid','','int');
		$regpid = $this->get_var('regpid','','int');
                $code = $this->get_var('code','','txt'); // FT-191314-
                $is_del = $this->get_var('is_del','f','txt'); // FT-191314-
		
		//proses delete
		$paid=$this->get_var('paid','','int');
		if($paid != '' || $is_del == 't') { // FT-191314-
			//B: FT-191314-
			//$sql = "DELETE FROM patient_icd_eklaim WHERE paid=$paid";
			//$rs=$base->dbQuery($sql);
			if($paid != ''){
                                $sql = "DELETE FROM patient_icd_eklaim WHERE paid=$paid";
                                $rs=$base->dbQuery($sql);
                        }elseif($code != '' && $regpid != ''){
				$icdid = $base->dbGetOne("SELECT b.icdid from patient_icd_eklaim a, icd10 b where a.icdid = b.icdid AND a.regpid = ".$regpid." AND b.kode='{$code}' limit 1");
                                $sql = "DELETE FROM patient_icd_eklaim WHERE regpid=".$regpid." AND icdid = ".$icdid;
                                $rs=$base->dbQuery($sql);
                        }
			//E: FT-191314-
		
			$rs_icd10     = $base->dbQuery("SELECT a.paid,b.icdid,b.kode,b.nama,a.is_utama from patient_icd_eklaim a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
			
			$icdsend      = '';
			
			while (!$rs_icd10->EOF)
			{  
				$icdsend  .= $rs_icd10->fields['kode']."-";
				$rs_icd10->moveNext();
			}
			$icdsend      .= '-';
      		$icdsend      = str_replace('--','',$icdsend);
			
			die($icdsend);
		}
		
		//proses insert
		$icdid = $this->get_var('icdid');
		if($icdid == '' && $code != '')  {
			$icdid = $base->dbGetOne("SELECT icdid from icd10 where kode='{$code}' limit 1");
		}
		if($icdid != '')  {
			$cek = $base->dbGetOne("SELECT count(*) FROM patient_icd_eklaim WHERE regpid=".$regpid." AND icdid = ".$icdid);
			if($cek < 1) {
				$status = $this->get_var('status');
				$is_utama = ($this->get_var('is_utama') == 'true') ? 'f' : 't';
				$is_bedah = $this->get_var('is_bedah','f');
				$kasus_baru = ($this->get_var('kasus') == 't') ? 1 : 2;
				$create_id = $this->S['userdata']->pid;
				
				$sqp = "SELECT DATE_PART('year', AGE(date_birth)) as umur
										, DATE_PART('month', AGE(date_birth)) as umur_bln
										, DATE_PART('day', AGE(date_birth)) as umur_hari 
								FROM person WHERE pid=$pid";
				$rp = $base->dbQuery($sqp);
				$umur = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
				$umur_bln = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
				$umur_hari = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');
				$is_dead = $this->get_var('is_dead','f');
				
				if($is_utama=='t'){
					$d=1;
				}else{
					$d = $base->dbGetOne("SELECT MAX(urut) FROM patient_icd_eklaim where regpid=$regpid")+1;
					
					if($d==1){
						$d=2;
					}
				}
				
				$sql = "INSERT INTO patient_icd_eklaim (regpid,icdid,status,is_utama,is_bedah,modify_id,create_id, kasus, umur, umur_bln, umur_hari,is_dead,urut) VALUES($regpid,$icdid,'$status','$is_utama','$is_bedah',$create_id,$create_id, $kasus_baru, $umur, $umur_bln, $umur_hari,'$is_dead','$d')";
				
				$this->myprint_r($sql);
				$rs=$base->dbQuery($sql);
				
				die('OK');
			}
		}
	}

	function sub_patient_icd_copy_to_casemix ($base) /*{{{*/
    {
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		// $base->kcfg['soft_error'] = true;

		$base->db->BeginTrans();

		$sqli = array();
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$did = $this->get_var('did');
		$userid = $_SESSION['userdata']->pid;

		$sql = "SELECT * FROM patient_icd WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			$base->db->rollBackTrans();
			$errmsg = 'Copy Gagal. ICD 10 Pasien Masih Kosong';
		}
		else
		{
			while (!$rs->EOF)
			{
				$double_icd = $base->dbGetOne("SELECT paid FROM patient_icd_eklaim WHERE regpid = $regpid AND icdid = ".$rs->fields['icdid']);

				if ($double_icd != '')
				{
					$icd = $base->dbGetOne("SELECT kode || ' - ' || nama FROM icd10 WHERE icdid = ".$rs->fields['icdid']);

					$base->db->rollBackTrans();
					die('<script language="javascript">
							alert(\'ICD '.$icd.' Sudah Ada, Silahkan Hapus Dahulu ICD Casemix Nya !\');
							window.location.replace(\'?mod=patient_icd&pid='.$pid.'&regpid='.$regpid.'&did='.$did.'&from_eklaim='.$this->get_var('from_eklaim','f').'&'.MYSID.'\');
						</script>');
				}

				$record = array();
				$record = $rs->fields;

				$record['paid']					= $base->dbGetOne("SELECT NEXTVAL('patient_icd_eklaim_paid_seq')");
				$record['is_create_id'] 		= $userid;
				$record['is_create_time'] 		= 'NOW()';
				$record['patient_icd_pasien']	= $rs->fields['paid'];

				$sql2 = "SELECT * FROM patient_icd_eklaim WHERE regpid = ".$regpid;
				$rs2 = $base->dbQuery($sql2);
				$sqli[] = $base->db->GetInsertSQL($rs2, $record);

				$rs->MoveNext();
			}

			if (is_array($sqli)) foreach ($sqli as $k => $v)
		    {
		    	$ok = $base->dbQuery($v);

		      	if (!$ok) $errmsg = $base->db->errormsg();
		    }

			if ($base->db->debug)
			{
				$base->db->rollBackTrans();
				die('DEBUG PROSES');
			}

			/* ----------------------- DEBUG ----------------------- */
			if (!$ok)
			{
				// simpen dulu error messages
				$errmsg = $base->db->errormsg();
				$base->db->rollBackTrans();
			}
			else
			{
				$errmsg = 'Copy ICD 10 Pasien Ke ICD 10 Casemix Berhasil';
				$base->db->CommitTrans();
			}
		}
		
		// $base->kcfg['soft_error'] = false;

		if($this->get_var('from_eklaim','f') == 't' && ($ok)){
			echo '<script type="text/javascript">window.opener.location.reload();</script>';
		}

		die('<script type="text/javascript">
				alert(\''.$errmsg.'\');
				window.location.replace(\'?mod=patient_icd&pid='.$pid.'&regpid='.$regpid.'&did='.$did.'&from_eklaim='.$this->get_var('from_eklaim','f').'&'.MYSID.'\');
			</script>');
    } /*}}}*/

    function sub_icd_histori($base) /*{{{*/
    {
	$tpl = $base->_get_tpl('icd_histori.html');
	$tpl->defineDynamicBlock('row');
	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpidd');

	$rs_histori = $base->dbQuery("SELECT a.regpid, d.name_formal, a.no_reg, c.kode, c.nama, b.is_utama, c.icdid, b.create_time
					FROM regpatient a
					JOIN patient_icd b ON (a.regpid = b.regpid)
					JOIN icd10 c ON (b.icdid = c.icdid)
					JOIN department d ON (a.current_dept_nr = d.did)
				      WHERE a.pid = ".$pid." AND a.regpid <> ".$regpid." 
				      ORDER BY a.regpid DESC, COALESCE(b.is_utama,'f') DESC");
	if($rs_histori->EOF){
		$tpl->assign('row','<tr><td colspan="10" align="center"> Belum Ada Diagnosa Pada Histori Kunjungan </td></tr>');
	}else{
		while(!$rs_histori->EOF){
			if($rs_histori->fields['is_utama'] == 't'){
				$is_utama = '[Utama]';
			}else{
				$is_utama = '';
			}

			if($rs_histori->fields['regpid'] != $p_regpid){
				$tpl->assignDynamic('row',array(
					'VNOREG'	=> $rs_histori->fields['no_reg'],
					'VPOLI'		=> $rs_histori->fields['name_formal'],
					'VDIAG'		=> $rs_histori->fields['kode']." - ".$rs_histori->fields['nama']." ".$is_utama,
					'VICDID'	=> $rs_histori->fields['icdid'],
					'VTGL_INPUT'	=> date('d F Y H:i:s', strtotime($rs_histori->fields['create_time'])),
				));
			}else{
				$tpl->assignDynamic('row',array(
                                        'VNOREG'        => '',
                                        'VPOLI'         => '',
					'VDIAG'         => $rs_histori->fields['kode']." - ".$rs_histori->fields['nama']." ".$is_utama,
					'VICDID'        => $rs_histori->fields['icdid'],
                                        'VTGL_INPUT'    => date('d F Y H:i:s', strtotime($rs_histori->fields['create_time'])),
                                ));
			}

			$p_regpid = $rs_histori->fields['regpid'];

			$tpl->parseConcatDynamic('row');
			$rs_histori->moveNext();
		}
	}

	$tpl->assign(array(
		'VREGPID'	=> $regpid,
		'VPID'		=> $pid,
	));

	$this->tpl = $tpl;
    } /*}}}*/

	function sub_updateProcedureIcd9($base)
	{
		$picd9 = $this->get_var('picd9','0','txt');
		$procedure = $this->get_var('procedure','0','txt');

		$update = $base->dbQuery("UPDATE patient_icd9 SET kode_procedure = '{$procedure}' WHERE picd9 = ".$picd9);

		die('OK');
	}
}
