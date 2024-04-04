<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_soap_ip extends report
{
	var $tpl = "";
	var $modname = "Report Patient OK";
	var $errormsg="";
	
	function report_soap_ip(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_ok: base class not loaded");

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
    		else return $this->sub_report_soap_ip($base);
	}/*}}}*/
	
  	function sub_report_soap_ip($base)/*{{{*/
  	{
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_soap_ip.xls');
			$tpl=$base->_get_tpl('report_soap_ip_excel.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_soap_ip.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        
		if($this->get_var('varicd') != '')
		{
			$tambahan = "and a.regpid in (select regpid from  icd10 b,patient_icd c where c.icdid=b.icdid  and b.kode like '%". $this->get_var('varicd')."%' )" ;
		}
		else
		{
			$tambahan ='';
			 
		}
			
		/*$sql = "SELECT c.paid, to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') as reg_date ,
							 b.pid as mrn,
							 b.name_real as nama,
							 age(b.date_birth) as age,
							 b.sex as sex,
							 a.a_counter as visit,
							 get_doctor_name(a.doctor_id) as doctor,
							 (select no_dtd from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as dtd,
							 (select no_terperinci from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as dtdsub,
							 (select diagnosa_name from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
											 c.icdid=icd10.icdid) as diagnosa,
								 f.diagnosa AS soap,
								to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') as dischargedate
						FROM person b,
							 kunjungan_dokter f,
							 regpatient a full outer join patient_icd c on (a.regpid = c.regpid)
						WHERE a.pid=b.pid
							AND DATE(a.reg_date)  between '{$dt['start']}' and '{$dt['end']}'
							AND a.regpid=f.regpid
							AND a.is_inpatient=true order by date(a.reg_date)
									";*/

		$sql = "SELECT a.regpid,  to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') as reg_date ,
							 b.pid as mrn,
							 b.name_real as nama,
							 age(b.date_birth) as age,
							 b.sex as sex,
							 a.a_counter as visit,
							 get_doctor_name(a.doctor_id) as doctor,
							 --(select diagnosa_name from icd_diagnosa,icd10 where icd_diagnosa.icddid=icd10.icddid and
								--			 c.icdid=icd10.icdid) as diagnosa,
								 f.diagnosa AS soap,
								 -- a.referrer_notes as diagnosa,
								to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') as dischargedate
						FROM person b,
							 kunjungan_dokter f,
							 regpatient a 
						WHERE a.pid=b.pid
							AND DATE(a.reg_date)  between date('$start') and date('$end')
							AND a.regpid=f.regpid
							AND a.is_inpatient=true $tambahan  order by date(a.reg_date)
									";

 		if ($is_excel != '1') 
		{
		/* TERA NAVBAR */
			foreach($this->P as $k => $v){
					$add_link .= "&".$k."=".$v;
		  	}  
			$link .= $add_link;
		  //$link_excel .= $add_link;
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
			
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
			braeak;
		}	
		else
		{
			$rs= $base->db->Execute($sql);
			//$rss = $p->Execute($sql);
		}
		
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */
		
			$vtotal = 0;
			#$i = 1;

			while(!$rs->EOF) 
			{						
					$reg_date = $rs->fields['reg_date'];
					$soap = $rs->fields['soap'];
					
					$sqldtd = "select no_dtd from icd_diagnosa a,icd10 b,patient_icd c where a.icddid=b.icddid and
											 c.icdid=b.icdid and c.regpid = ".$rs->fields['regpid'];
					$rsdtd= $base->db->Execute($sqldtd);
					$dtd = '';
					while (!$rsdtd->EOF)
					{
						$dtd .= $rsdtd->fields['no_dtd'] .", <br> ";
						$rsdtd -> moveNext();
					}
					
					$sqlicdrin = "select no_terperinci from icd_diagnosa a,icd10 b, patient_icd c where a.icddid=b.icddid and  c.icdid=b.icdid and  c.regpid = ".$rs->fields['regpid'];
					$rsicdrin= $base->db->Execute($sqlicdrin);
					$dtdsub = '';
					while (!$rsicdrin->EOF)
					{
						$dtdsub .= $rsicdrin->fields['no_terperinci'] .", <br> ";
						$rsicdrin -> moveNext();
					}
					
					$sqldiag = "select diagnosa_name from icd_diagnosa a,icd10 b,patient_icd c  where a.icddid=b.icddid and c.icdid=b.icdid and  c.regpid = ".$rs->fields['regpid'];
					$rsdiag= $base->db->Execute($sqldiag);
					$diagnosa = '';
					while (!$rsdiag->EOF)
					{
						$diagnosa .= $rsdiag->fields['diagnosa_name'] .", <br>";
						$rsdiag -> moveNext();
					}
					if($rs->fields['sex'] == 'f')
						$gender = 'Female';
					else if ($rs->fields['sex'] == 'm')
						$gender = 'Male';
					
					$tpl->assignDynamic('row', array(
						#'VNO'				=>	++$i,
						'VMRN'			=>	$rs->fields['mrn'],
						'VNAMA'			=>	$rs->fields['nama'],
						'VDOCTOR'		=>	$rs->fields['doctor'],
						'VSOAP'			=>	$soap,
						'VTANGGAL_DAFTAR'	=>	$reg_date,
						'VTANGGALKELUAR'	=>  $rs->fields['dischargedate'],
						'VDIAGNOSA'		=>  $diagnosa,
						'VDTD'			=>  $dtd,
						'VDTDSUB'		=>  $dtdsub,
						'VSEX'			=>  $gender,
						'VAGE'			=>  $rs->fields['age'],
						'VVISIT'		=>  $rs->fields['visit'],
					));

					$rs->moveNext();
					
					if(($rs->fields['reg_date']==$reg_date && $rs->fields['soap']==$soap)==false)
					{
						$tpl->assignDynamic('row', array(
							'VNO'				=>	++$i,
						));
						$tpl->parseConcatDynamic('row');
					}
			}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_soap_ip&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Soap IP'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'ADM DATE'      =>  $base->getLang('Addmit Date'),
			'VVARICD'		=> '',
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
