<?php
/**
 * File Name : /classes/modules/person/patient/perkembangan/perkembangan.inc.php
 * @author M. Shandy
 * Last Edited by Jaya <jaya_studiocs@yahoo.com>
 * Tue Jan 20 13:50:40 WIB 2004 
 * TODO:
 * - 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class perkembangan extends patient
{
	var $tpl = "";
	var $modname = "Patient";

	function sub_cat_perkembangan($base)/*{{{*/
	{
		$d= new dateparse;
		$tpl=$base->_get_tpl('perkembangan.html');
		$tpl->defineDynamicBlock('row');
		$pid=$this->get_var('pid');

		$tpl->assign(array (
							'TITLE_CAT' => $base->getLang('CATATAN PERKEMBANGAN'),
							'TITLE'=> $base->getLang('CATATAN PERKEMBANGAN'),
							'NRM'=> $base->getLang('No. Rekam Medis'),
							'NPASIEN'=> $base->getLang('Nama Pasien'),
							'SEX'=> $base->getLang('Jenis Kelamin'),
							'UMUR'=>$base->getLang('Umur'),
							'NO'=>$base->getLang('No'),
							'DATA'=>$base->getLang('Nama Poliklinik, Nama Dokter, Tgl dan Jam'),
							'DIAGNOSA'=>$base->getLang('Diagnosa')
							));
		
		$sql= "SELECT *,AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
		$rs=$base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));
		$tpl->assign(array(
							'VNORM' => $this->get_medical_record_id($this->get_var('pid')),
							'VNPASIEN' => $rs->fields('name_real'),
							'VNAMA_MARGA'=> $rs->fields('name_marga'),
							'VSEX'    => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
							'GAMBAR'    => $this->get_sex_image($rs->fields['sex']),
							'VUMUR' => $umur
						  ));
		$sql = "SELECT a.regpid,a.pid,a.reg_date,a.referrer_diagnosis,(SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor FROM regpatient a,department m WHERE a.pid='{$pid}' AND a.parent_regpid IS NULL AND m.is_sub_dept='t' AND a.current_dept_nr=m.did";
		$rs=$base->dbquery($sql);
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");

	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();
	if($count_row > 1)
	{
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	}else
	{
		$tpl->assign('PREVNEXT','');
	}
	
	if ($rs->EOF)
	{
		$tpl->assign('row','');
		$tpl->assign('PRINT','');
	}
	else
	{
		$tpl->assign('PRINT','<a href="?mod=print_perkembangan&pid='.$pid.'&'.SID.'" onclick="NewWindow(this.href,\'CatPerkembangan\',\'760\',\'680\',\'yes\');return false;"><input type="button" name="print" value="Print" class="buttons"></a>');
	}
	$NO=1;
	while (!$rs->EOF)
	{
		$tpl->assignDynamic('row',array(
										'VNO' => $NO,
										'VNM_POLIKLINIK' =>$rs->fields['dept'],
										'VNM_DOKTER' =>$rs->fields['doctor'],
										'VTGL' =>$rs->fields['reg_date'],
										'VDIAGNOSA' =>$rs->fields['referrer_diagnosis']
										));
		$NO=$NO+1;
		$tpl->parseConcatDynamic('row');
		$rs->MoveNext();
	}	

	$this->tpl =& $tpl ;
	}/*}}}*/


///==============
	function sub_print_perkembangan($base)/*{{{*/
	{
		$d= new dateparse;
		$tpl=$base->_get_tpl('perkembangan_print.html');
		$tpl->defineDynamicBlock('row');
		$pid=$this->get_var('pid');
		$popup = $this->get_var('popup');
		$did = @intval($this->get_var('did'));
		
		//print $did . '<br>';
		$pop = "";
		if($popup =='')
		{
			$pop = "ONLOAD=\"return load_popup();\"";
		}

		$tpl->assign(array (
		'POP'=>$pop,
		'TITLE_CAT' => $base->getLang('CATATAN PERKEMBANGAN'),
		'TITLE'=> $base->getLang('CATATAN PERKEMBANGAN'),
		'NRM'=> $base->getLang('No. Rekam Medis'),
		'NPASIEN'=> $base->getLang('Nama Pasien'),
		'SEX'=> $base->getLang('Jenis Kelamin'),
		'UMUR'=>$base->getLang('Umur'),
		'DEPT'=>$base->getLang('Departmen'),
		'NO'=>$base->getLang('No'),
		'DATA'=>$base->getLang('Nama Poliklinik, Nama Dokter, Tgl dan Jam'),
		'DIAGNOSA'=>$base->getLang('Diagnosa'),
		//'Isilah_dengan informasi yang cukup, singkat jelas dan akurat tentang identitas pasien, Diagnosis, perjalanan penyakit, proses pengobatan, tindakan medis, pemeriksaan penunjang'=>$base->getLang('Isilah dengan informasi yang cukup, singkat jelas dan akurat tentang identitas pasien, Diagnosis, perjalanan penyakit, proses pengobatan, tindakan medis, pemeriksaan penunjang'),
		//'serta dibubuhi paraf segera setelah memberikan pelayanan'=>$base->getLang('serta dibubuhi paraf segera setelah memberikan pelayanan'),
		//'dengan metoda'=>$base->getLang('dengan metoda'),
		'Isilah dengan informasi yang cukup, singkat jelas dan akurat tentang 
      identitas pasien, Diagnosis, perjalanan penyakit, proses pengobatan, tindakan 
      medis, pemeriksaan penunjang (S1 P1) serta dibubuhi paraf segera setelah 
      memberikan pelayanan (PerMenkes 749 a/1989 pasal 4) dengan metoda'=>$base->getLang('Isilah dengan informasi yang cukup, singkat jelas dan akurat tentang 
      identitas pasien, Diagnosis, perjalanan penyakit, proses pengobatan, tindakan 
      medis, pemeriksaan penunjang (S1 P1) serta dibubuhi paraf segera setelah 
      memberikan pelayanan (PerMenkes 749 a/1989 pasal 4) dengan metoda'),
		'CATATAN_PERKEMBANGAN'=>$base->getLang('CATATAN PERKEMBANGAN'),
		'Instalasi_Rawat_Jalan'=>$base->getLang('Instalasi Rawat Jalan'),
		'kembali'=>$base->getLang('kembali'),
		'SID'=>SID,
		'VPID'=>$pid
		));
		
		$sql= "SELECT *,AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
		$rs=$base->dbquery($sql);
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));

		$nama_dept = ($did =='-1')? "Semua Departemen": $base->dbgetone("select a.name_formal from department a where a.did='$did'");
		
		$tpl->assign(array(
		'VNORM' => $this->get_medical_record_id($this->get_var('pid')),
		'VNPASIEN'=> $rs->fields('name_real').' '.$rs->fields('name_marga'),
		'VSEX'    => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
		'VUMUR'=> $umur,
		'VDEPT'=>$nama_dept
		  ));
		
		

		$dept = "and m.did='{$did}'";

		if($did =='-1') $dept ="";

		// query lihat regpatient
		#$sql = "SELECT a.regpid,a.pid,s.diag_date,s.diagnosa,s.odid as odid,s.img as image,s.resep as resep,(SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr AND b.is_sub_dept='t') AS dept,s.doctor_id,s.create_id FROM department m,regpatient a LEFT JOIN ops_diagnosa s ON (s.regpid=a.regpid) WHERE (a.pid='{$pid}'  AND a.parent_regpid IS NULL AND m.is_sub_dept='t' AND m.did=a.current_dept_nr ".$dept." )ORDER BY a.regpid";	//echo $sql;
		$sql = "SELECT a.regpid,a.pid
									 ,(SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr AND b.is_sub_dept='t') AS dept
									 ,(CASE WHEN a.is_inpatient='t' THEN od.tgl_kunjungan ELSE s.diag_date END) as diag_date
									 ,(CASE WHEN a.is_inpatient='t' THEN od.diagnosa ELSE s.diagnosa END) as diagnosa
									 ,s.odid as odid
									 ,s.img as image
									 ,s.resep as resep
									 ,(CASE WHEN a.is_inpatient='t' THEN od.pid ELSE s.doctor_id END) as doctor_id
									 ,(CASE WHEN a.is_inpatient='t' THEN od.create_id ELSE s.create_id END) as create_id
						FROM   department m,regpatient a
									 LEFT JOIN ops_diagnosa s ON (s.regpid=a.regpid)
									 LEFT JOIN kunjungan_dokter od ON (od.regpid=a.regpid)
						WHERE  (a.pid='{$pid}'  AND a.parent_regpid IS NULL AND m.is_sub_dept='t' AND m.did=a.current_dept_nr ".$dept.")
						ORDER BY 	a.regpid";
		$rs=$base->dbquery($sql);#echo $sql;
		$count_row= $rs->RecordCount();
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
	
		$NO=1;$i=1;
		while (!$rs->EOF)
		{
		
		
			$regpid_3=$rs->fields['regpid'];
			//print $regpid_3 . '<br>';
			
			$sq_icd="SELECT B.kode,B.nama FROM patient_icd A INNER JOIN icd10 B ON A.icdid=B.icdid WHERE A.regpid='$regpid_3'";
			$rs_icd=$base->dbquery($sq_icd);
			
			$nama_icd='';
			$kode_icd='';
			while(!$rs_icd->EOF)
			{
				$nama_icd.=  $rs_icd->fields['kode'] . ' &nbsp;-&nbsp;' . $rs_icd->fields['nama'] .'<br>&nbsp;&nbsp;';
				//$kode_icd.= $rs_icd->fields['kode'] . '<br>&nbsp;&nbsp;';
				$rs_icd->MoveNext();
			}
			
			//print $nama_icd;
			
		if($rs->fields['image']!='')
		{
			$img="<img src='?mod=applet_image_show&cmd=show_ops_image&odid=".$rs->fields['odid']."&".MYSID."&png.png'>";
		
		}
		else
		{
			$img="";	
		}
		
			if ($rs->fields['diag_date'])
			{
				$tgl = $d->dbtstamp2string($rs->fields['diag_date']).' '.substr($rs->fields['diag_date'],11,8);
			}
			else
			{
				$tgl = "<i>".$base->getLang('Belum Ada Data Perkembangan Pasien!')."</i>";
			}
			//Tampilan Resep
			if($rs->fields['resep'] !='') $resep="<u><b>RESEP :</b></u><pre>".$rs->fields['resep']."</pre>";
			else $resep="";
			//doctor
			$entry='';
			if(($rs->fields['create_id']!='')&&($rs->fields['doctor_id']!=''))
			{
				if(($base->dbGetOne("SELECT is_doctor FROM person WHERE pid='{$rs->fields['create_id']}'"))=='t')
				{
						$nama_dok=$this->_get_doctor_name($base,$rs->fields['doctor_id']);
				}else{
						$nama_dok=$this->_get_doctor_name($base,$base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid='{$rs->fields['regpid']}'"));
				}
				$ventry=(!empty($rs->fields['create_id']))?$this->_get_doctor_name($base,$rs->fields['create_id']):$this->_get_doctor_name($base,$rs->fields['doctor_id']);
				$entry=$base->getLang('Entry To System by :');
			}
			
			if ($last_regpid==$rs->fields['regpid'])
			{
				$tpl->assignDynamic('row',array(
										'VNO' => '',
										'VNM_POLIKLINIK' => $rs->fields['dept'],
										'VNM_DOKTER' => $nama_dok,
										'VTGL' => $tgl,
										'RESEP' => $resep,
										'VDIAGNOSA' =>nl2br($rs->fields['diagnosa']),
										'VIMG' =>$img,
										'ENTRY'  =>$entry,
										'ICD_'	=>$nama_icd,
										//'KODE_ICD'=>$kode_icd,
										'VENTRY' =>$ventry, 
										));
			}				
			else
			{
				$tpl->assignDynamic('row',array(
										'VNO' => $NO,
										'VNM_POLIKLINIK' => '<strong>'.$rs->fields['dept'].'</strong>',
										'VNM_DOKTER' => $nama_dok,
										'VTGL' => $tgl,
										'RESEP' => $resep,
										'VDIAGNOSA' => nl2br($rs->fields['diagnosa']),
										'VIMG' =>$img,
										'ENTRY'  =>$entry,
										'ICD_'	=>$nama_icd,
										//'KODE_ICD'=>$kode_icd,
										'VENTRY' =>$ventry, 
										));
				$NO++;
			}				
			$last_regpid=$rs->fields['regpid'];
			if ($NO==2)
			{
				$tpl->assignDynamic('row','CSSTYPE','TDBorder');
			}
			elseif ($count_row==$i)
			{
				$tpl->assignDynamic('row','CSSTYPE','TDBorder');
			}
			else
			{
				$cur=$rs->CurrentRow();
				$cur++;
				$rs->Move($cur);
				if ($last_regpid==$rs->fields['regpid']) $tpl->assignDynamic('row','CSSTYPE','border_1');
				else $tpl->assignDynamic('row','CSSTYPE','TDBorder');
				$cur--;
				$rs->Move($cur);
			}
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->MoveNext();
		}
		$this->tpl =& $tpl ;
  }/*}}}*/

	function sub_pilih_dept($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pilih_dept_perkembangan.html');
		$did = @intval($this->get_var('did'));


		// SENIN 27 AGUSTUS
		//list dept
		//$sql = "(SELECT 'Semua Departemen' as name_formal,-1 as did) UNION SELECT name_formal,did FROM department where did NOT IN(17,5,15) ORDER BY name_formal DESC";
		$sql = "(SELECT '".$base->getLang('Semua Departemen')."' as name_formal,-1 as did) UNION SELECT name_formal,did FROM department where is_sub_dept='t' ORDER BY name_formal ASC";
		$rs1 = $base->dbquery($sql);
		$dept = $rs1->getMenu2('did',$did,false,false,0,"class=\"textbox\"");

		$tpl->assign(array(
							'TITLE'=>$base->getLang('Pilih Perkembangan Berdasarkan Departemen'),
							'VDEPT'=>$dept,
							'SID'=>SID,
							'VPID'=>$this->get_var('pid'),
							'Pilih'=>$base->getLang('pilih'),
							'Departemen'=>$base->getLang('departemen'),
							'Tutup'=>$base->getLang('tutup')
							));



		$this->tpl = $tpl;
	}/*}}}*/


}
?>
