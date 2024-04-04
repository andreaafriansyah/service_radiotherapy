<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_soap_op extends report
{
	var $tpl = "";
	var $modname = "Report Patient OK";
	var $errormsg="";
	
	function report_soap_op(&$base,$submenu="")/*{{{*/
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
    		else return $this->sub_report_soap_op($base);
	}/*}}}*/
	
  	function sub_report_soap_op($base)/*{{{*/
  	{
		//$base->db->debug=true;
  		$is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			$tpl=$base->_get_tpl('report_soap_op_excel.html');
		}
		else
		{
			$tpl=$base->_get_tpl('report_soap_op.html');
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
			
		$sql = "SELECT f.odid,a.regpid,to_char(a.reg_date,'DD-Mon-YYYY HH24:MI:ss') as reg_date ,
       b.pid as mrn,
       b.name_real as nama,
       age(b.date_birth) as age,
       b.sex as sex,
       a.v_counter as visit,
       get_doctor_name(a.doctor_id) as doctor,
	   b.kabupaten as wilayah,
       replace(
       replace(
       replace(
       replace(
         f.diagnosa
         ,'<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>','')
         ,'</b></td><td>','')
         ,'</td></tr><tr><td valign=top width=25><b>','\n')
         ,'</td></tr></table>','\n') AS soap,
		to_char(a.discharge_date,'DD-Mon-YYYY HH24:MI:ss') as dischargedate
        FROM person b, ops_diagnosa f,
        	regpatient a 
        WHERE a.pid=b.pid
        AND DATE(a.reg_date)  between date('$start') and date('$end')
        AND a.regpid=f.regpid
        AND a.is_inpatient=false  $tambahan	 order by date(a.reg_date)";
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_soap_op.xls');
			//$tpl=$base->_get_tpl('report_soap_op_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$tpl->defineDynamicBlock('row');
			$rs = $base->dbQuery($sql);
		}
		else
		{
			#$rs = $base->dbQuery($sql);
			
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
		
			
			/* END TERA NAVBAR */
			/*$tpl->defineDynamicBlock('row');
			$tpl=$base->_get_tpl('report_soap_op.html');*/
		}
		$this->info_rs($base, $tpl);
		//$base->db->debug=false;
			if($rs->EOF) 
			{
				$tpl->assign('PREVNEXT',"");
				$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
			}
			$vtotal = 0;
			#$i = 1;
			while(!$rs->EOF) 
			{
					$sqldtd = "select no_dtd from icd_diagnosa a,icd10 b,patient_icd c where a.icddid=b.icddid and
											 c.icdid=b.icdid and c.regpid = ".$rs->fields['regpid'];
					$rsdtd= $base->db->Execute($sqldtd);
					$dtd = '';
					while (!$rsdtd->EOF)
					{
						$dtd .= $rsdtd->fields['no_dtd'] .", <br> ";
						$rsdtd -> moveNext();
					}
					
					$sqlicd= "select a.kode from icd10 a,patient_icd b where  b.icdid=a.icdid and  b.regpid = ".$rs->fields['regpid'];
					$rsicd= $base->db->Execute($sqlicd);
					$icd = '';
					while (!$rsicd->EOF)
					{
						$icd .= $rsicd->fields['kode'] .", <br> ";
						$rsicd -> moveNext();
					}
					
					$sqldiag = "select diagnosa_name from icd_diagnosa a,icd10 b,patient_icd c  where a.icddid=b.icddid and c.icdid=b.icdid and  c.regpid = ".$rs->fields['regpid'];
					$rsdiag= $base->db->Execute($sqldiag);
					$diagnosa = '';
					while (!$rsdiag->EOF)
					{
						$diagnosa .= $rsdiag->fields['diagnosa_name'] .", <br>";
						$rsdiag -> moveNext();
					}
					
					$reg_date = $rs->fields['reg_date'];
					$soap = $rs->fields['soap'];
					
					//echo $rs->fields['age'];
					if($rs->fields['sex'] == 'f')
						$gender = 'Female';
					else if ($rs->fields['sex'] == 'm')
					 	$gender = 'Male';
$soap_file = $base->dbGetOne("SELECT soap_file FROM ops_diagnosa_file WHERE odid=".$rs->fields['odid']);
						$tpl->assignDynamic('row', array(
							#'VNO'			=>	++$i,
							'VMRN'				=>	$rs->fields['mrn'],
							'VPATH'				=>	$kcfg['basedir'].'soap/',
							'VSOAP_FILE'		=>	$soap_file,
							'VNAMA'				=>	$rs->fields['nama'],
							'VDOCTOR'			=>	$rs->fields['doctor'],
							'VSOAP'				=>	$rs->fields['soap'],
							'VTANGGAL_DAFTAR'	=>	$rs->fields['reg_date'],
							'VTANGGALKELUAR'	=>  $rs->fields['dischargedate'],
							'VDIAGNOSA'			=>  $diagnosa ,
							'VDTD'				=>  $dtd ,
							'VDTDSUB'			=>  $dtdsub,
							'VSEX'				=>  $gender ,
							'VAGE'				=>  $rs->fields['age'],
							'VVISIT'			=>  $rs->fields['visit'],
							'VREGION'			=>  $rs->fields['wilayah'],
							'VICD'				=>  $icd
						));

					$rs->moveNext();
										
					if(($rs->fields['reg_date']==$reg_date && $rs->fields['soap']==$soap)==false)
					{
						$tpl->assignDynamic('row', array(
							'VNO'			=>	++$i,
						));
						$tpl->parseConcatDynamic('row');
					}
				#$rs->moveNext();
			}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_soap_op&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Soap OP'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'ADM DATE'      =>  $base->getLang('Addmit Date'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'VVARICD'	 => $this->get_var('varicd',''),
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
