<?php
/****************************************************
  @author  dedeCHOMENK  <dede@terakorp.com>
  Hari/Tanggal : Jumat 09 Nov 2007]
  
  @edit  Antio <antio_7@yahoo.com>
  Hari/Tanggal : Rabu 20 Feb 2008
****************************************************/

loadClass('dateparse');
class report_reg_cancel extends report
{
	var $tpl = "";
	var $modname = "Report Registration Cancel";
	var $errormsg="";
	
	function report_reg_cancel(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_reg_cancel: base class not loaded");
    $this->modules();
    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_reg_cancel: no submenu '$submenu' function");
    return $this;
	}

 	function sub_report_reg_cancel($base)
	{
		$is_inp = $this->get_var('is_inp','t');
		$is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			if($is_inp =='f') {
				$tpl=$base->_get_tpl('report_reg_cancel_out_exc.html');
				$row = 'outpatient';
				
			} else if($is_inp =='t'){
				$tpl=$base->_get_tpl('report_reg_cancel_in_exc.html');
				$row = 'inpatient';
			}
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_reg_cancel_'.$row.'.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			if($is_inp =='f') {
				$tpl=$base->_get_tpl('report_reg_cancel_out.html');
                $tpl->assign(array('TIPEC' => $base->getLang('- Rawat Jalan'),));
			} else {
				$tpl=$base->_get_tpl('report_reg_cancel_in.html');
                $tpl->assign(array('TIPEC' => $base->getLang('- Rawat Inap'),));
			}
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        
		//$dt = $this->fill_date_options($base,$tpl);			
				$sql = "
						SELECT b.pid,
							 a.no_reg,
						   b.name_real,
						   a.reg_date,
						   a.cancel_date,
						   a.cancel_reason,
						   a.did,
						   c.name_formal,
						   d.nama,
						   (SELECT name_real FROM person WHERE pid = a.create_id) AS user_name
					FROM regcancel a, person b, department c, list_dokter d
					WHERE a.pid = b.pid
					AND a.did = c.did
					AND a.doctor_id = d.pid
					AND date(a.reg_date) >= '$start'
					AND date(a.reg_date) <= '$end'
					";
					if($is_inp=='t'){$sql.= " AND a.did = '5'";}
					else {$sql.= " AND a.did <> '5'";}
				$sql .=	" ORDER BY a.reg_date";	
		$rs = $base->dbQuery($sql);
		
				
		if($rs->EOF) $tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time1 = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['cancel_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$cancel_date = $dp->dbtstamp2string($date[0]);
				
				if($pid==$rs->fields['pid']) {
					$mrn = '';
					$nama = '';
				} else {
					$mrn = $this->get_medical_record_id($rs->fields['pid']);
					$nama = ($rs->fields['pid']==0)?$rs->fields['nama_bebas']:$rs->fields['nama'];
				}
				
				$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'MRN'			=>	$mrn,
					'NO_REG'	=>  $rs->fields['no_reg'],
					'NAME'			=>	$rs->fields['name_real'],
					'ADM DATE'		=>	$adm_date.' - '.$time1,	
					'CANCEL DATE'	=>	$cancel_date.' - '.$time,
					'WARD'			=>	$rs->fields['name_formal'],
					'DOCTOR'			=>  $rs->fields['nama'],
					'DESC'			=>  $rs->fields['cancel_reason'],
					'USER'			=>	$rs->fields['user_name'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		if($is_inp=='f') {
			$out = 'selected';
			$in = '';
			$tipe = 'OUTPATIENT';
		} else {
			$out = '';
			$in = 'selected';
			$tipe = 'INPATIENT';
		}
		
		$save_to_excel = '<input type="button" value = "Save To Excel" onClick="window.location.replace(\'?mod=report_reg_cancel&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="btn btn-sm btn-default">';
				
		$tpl->assign(array(
			'CANCEL REGISTRATION'	=>	$base->getLang('Cancel Registrasi'),
            'CANCEL DATE'   =>  $base->getLang('Tanggal & jam Cancel'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
			'OUT'			=>	$out,
			'IN'			=>	$in,
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl & jam datang'),
			'TIME'			=>	$base->getLang(''),
			'CORP CODE'		=>	$base->getLang('Kode Perusahaan'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'TOTAL'			=>	$base->getLang('Total'),
			'VTOTAL'		=>	$this->format_money($base, $vtotal),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
			'SID'			=>	MYSID,
		));
		
		$this->tpl=$tpl;	
	}
}
?>
