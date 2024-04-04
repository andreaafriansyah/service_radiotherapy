<?php
/** 
  * @author Antio <antio_7@yahoo.com>
  * January 2008
*/
loadClass('dateparse');
class report_pregnan extends report
{
	var $tpl = "";
	var $modname = "Report Pregnacy Patient";
	var $errormsg="";
	
	function report_pregnan(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report_pregnan: base class not loaded");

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
    		else return $this->sub_report_pregnan($base);
	}/*}}}*/
	
function sub_report_pregnan($base)/*{{{*/
  	{
  	    // $base->db->debug=true;
        $is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
    	$kode_icd = $this->get_var('kode_icd');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnan_patient.xls');
			$tpl=$base->_get_tpl('report_pregnan_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_pregnan.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    	$status	= $this->get_var('status');

    	$status1         = "SELECT 'LAMA' as keterangan, 'LAMA' as id UNION ALL SELECT 'BARU' as keterangan, 'BARU' as id";
	    $rsstatus       = $base->dbQuery($status1);
	    $vstatus        = $rsstatus->getMenu2('status', $status, true,false,0, 'class="box" id="status"');

        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'cek'  => $vstatus,
			
        ));	

       	$cek_lamaba = "";
        if ($status == "LAMA") {
        	$cek_lamaba = "WHERE lamaba = 'LAMA'";
        }else if($status == "BARU") {
        	$cek_lamaba = "WHERE lamaba = 'BARU'";
        }else{
        	$cek_lamaba = "";
        };
        
        if ($kode_icd!='') {
        	$addsql .=" WHERE lower(a.no_terperinci) like lower('".$kode_icd."%') ";
        	$tpl->assign('');
        }

	     $sql = "SELECT * FROM (SELECT a.* , replace( replace( replace( replace( 
			     	b.diagnosa ,'<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>','') ,
					'</b></td><td>','') ,'</td></tr><tr><td valign=top width=25><b>',' ') ,'</td></tr></table>',' ') 
					AS soap 
				FROM ( 
					SELECT a.regpid, DATE(a.reg_date) 
						AS tgl_kunjungan, format_rm(a.pid) as mrn, a.no_reg, c.name_real, c.addr_str , 
						get_doctor_name(a.doctor_id) as dokter_name, f.no_dtd, f.no_terperinci, c.ph_nr1, a.a_counter, 
							a.v_counter, a.reg_type, 
						(CASE WHEN a.v_counter > 1 THEN 'LAMA' ELSE 'BARU' END) as lamaba 
					FROM regpatient a, person c, patient_icd d, icd10 e, icd_diagnosa f 
					WHERE a.pid=c.pid AND a.is_inpatient='f' AND DATE(a.reg_date) between date('$start') 
						and date('$end') and a.regpid = d.regpid and d.icdid=e.icdid and f.icddid=e.icddid and f.no_dtd 
						in ('294.0','237.9','237.0','237.1','242.9','242.0','239.0','239.9','239.1','239.2','238.0','238.1',
							'238.9','239.3','244.0','294.1', '237.9','237.0','237.1','242.9','242.0','239.0','239.9','239.1','239.2',
							'238.0','238.1','238.9','239.3','244.0','294.1' ) 
					GROUP BY a.regpid,a.reg_date,a.pid,a.no_reg,c.name_real,c.addr_str,a.doctor_id,f.no_dtd,f.no_terperinci,c.ph_nr1, 
						a.a_counter, a.v_counter, a.reg_type ) a 
				LEFT JOIN ops_diagnosa b ON b.regpid=a.regpid 
				$addsql
				ORDER BY a.regpid ) AS laporan_hamil $cek_lamaba ORDER BY lamaba ASC
				"; 
                // echo "<pre>".$sql."</pre>";
		
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
		   $tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
                  
		}else{
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['tgl_kunjungan']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				$vnumber = ($rs->fields['reg_type'] == 'A')? $rs->fields['a_counter']:$rs->fields['v_counter'];
				
					$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'		=>	$rs->fields['mrn'],
					'NAME_REAL'		=>	$rs->fields['name_real'],
					'VADM DATE'		=>	$adm_date,	
					'SOAP'			=>	$rs->fields['soap'],
					'ADDRESS'		=>	$rs->fields['addr_str'],
					'DOCTOR'		=>  $rs->fields['dokter_name'],
					'NO REGISTRASI'	=>  $rs->fields['no_reg'],
					'ICD'			=>  $rs->fields['no_terperinci'],
					'DTD' 			=>  $rs->fields['no_dtd'],
					'VPHONE' 		=>  $rs->fields['ph_nr1'],
					'VVISIT' 		=>  $rs->fields['reg_type'].' '.$vnumber ,
                    'STATUS'        =>  $rs->fields['lamaba'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_pregnan&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&kode_icd='.$kode_icd.'&'.MYSID.'\');"  class="buttons">';

		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Ibu Hamil'),
			'PERIODA'		=>	$base->getLang('Periode'),
			'Lama/Baru'		=>	$base->getLang('Lama/Baru'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'VKODE_ICD'		=>  $kode_icd,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/


  	function sub_report_pregnan_4september2014($base)/*{{{*/
  	{
  	    $is_inp = $this->get_var('is_inp', 't');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnan_patient.xls');
			$tpl=$base->_get_tpl('report_pregnan_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_pregnan.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        			
	     $sql = "SELECT a.*
          , replace( replace(
         replace(
         replace(
         b.diagnosa
         ,'<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>','')
         ,'</b></td><td>','')
         ,'</td></tr><tr><td valign=top width=25><b>','\n')
         ,'</td></tr></table>','\n') AS soap
FROM
(
SELECT  a.regpid, DATE(a.reg_date) AS tgl_kunjungan, format_rm(a.pid) as mrn, a.no_reg, c.name_real, c.addr_str
		, get_doctor_name(a.doctor_id) as dokter_name,
		f.no_dtd,
		f.no_terperinci,
		c.ph_nr1,
		a.a_counter,
		a.v_counter,
		a.reg_type,
		(CASE WHEN a.v_counter > 1 THEN 'LAMA' ELSE 'BARU' END) as lamaba
FROM   regpatient a, person c,
	    patient_icd d,
		icd10 e,
		icd_diagnosa f
WHERE  a.pid=c.pid
       AND a.is_inpatient='f'
       AND DATE(a.reg_date) between date('$start') and date('$end')
       and a.regpid = d.regpid
	   and d.icdid=e.icdid 
	   and f.icddid=e.icddid
	  and f.no_dtd in ('294.0','237.9','237.0','237.1','242.9','242.0','239.0','239.9','239.1','239.2','238.0','238.1','238.9','239.3','244.0','294.1',
'237.9','237.0','237.1','242.9','242.0','239.0','239.9','239.1','239.2','238.0','238.1','238.9','239.3','244.0','294.1'
)GROUP BY a.regpid,a.reg_date,a.pid,a.no_reg,c.name_real,c.addr_str,a.doctor_id,f.no_dtd,f.no_terperinci,c.ph_nr1,
		a.a_counter,
		a.v_counter,
		a.reg_type
) a
LEFT JOIN ops_diagnosa b ON b.regpid=a.regpid
ORDER BY a.regpid
				"; 
                //print_r($sql);
		
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
		   $tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
                  
		}else{
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['tgl_kunjungan']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				$vnumber = ($rs->fields['reg_type'] == 'A')? $rs->fields['a_counter']:$rs->fields['v_counter'];
				
					$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRNUMBER'		=>	$rs->fields['mrn'],
					'NAME_REAL'		=>	$rs->fields['name_real'],
					'VADM DATE'		=>	$adm_date,	
					'SOAP'			=>	$rs->fields['soap'],
					'ADDRESS'		=>	$rs->fields['addr_str'],
					'DOCTOR'		=>  $rs->fields['dokter_name'],
					'NO REGISTRASI'	=>  $rs->fields['no_reg'],
					'ICD'			=>  $rs->fields['no_terperinci'],
					'DTD' 			=>  $rs->fields['no_dtd'],
					'VPHONE' 		=>  $rs->fields['ph_nr1'],
					'VVISIT' 		=>  $rs->fields['reg_type'].' '.$vnumber ,
					'STATUS'        	=>  $rs->fields['lamaba'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=report_pregnan&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan Ibu Hamil'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
