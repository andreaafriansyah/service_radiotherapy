<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
  * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class report_usg extends report
{
	var $tpl = "";
	var $modname = "Report usg";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function report_usg(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_usg: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_usg: no submenu '$submenu' function");
    return $this;
	}/*}}}*/


 	function sub_controller($base)/*{{{*/
	{
			$submenu = $this->get_var('cmd');
			if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
			{
					$func = "sub_$submenu";
					$this->$func($base);
			}
			else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_report_usg_list($base)
	{
		$is_inp = $this->get_var('is_inp');
		$treat = $this->get_var('treat');
		
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_usg.'.xls);
			$tpl=$base->_get_tpl('report_usg_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_usg.html');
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
        
		switch($is_inp)
		{
			case 't' :
						$select_t = 'selected';
						break;
			case 'f' :
						$select_f = 'selected';
						break;
			default :
						$select1_all = 'selected';
		}
		
		switch($treat)
		{
			case 'USG 2D' :
						$select_2D = 'selected';
						break;
			case 'USG 4D' :
						$select_4D = 'selected';
						break;
			case 'USG TRANSVAGINAL' :
						$select_TD = 'selected';
						break;
			default :
						$select2_all = 'selected';
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_usg&cmd=report_usg_list&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&treat='.$treat.'&baris='.$this->get_var('baris').'&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Laporan USG'),
			'ALL1'						=> $select1_all,
			'OUT'							=> $select_f,
			'IN'							=> $select_t,
			'ALL2'						=> $select2_all,
			'U2D'							=> $select_2D,
			'U4D'							=> $select_4D,
			'UTRANSVAGINAL'					=> $select_TD,
			'UNBILL REPORT'		=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'					=>	$base->getLang('Perioda'),
			'OUTPATIENT'			=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'				=>	$base->getLang('Rawat Inap'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'MRN'							=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'TREATMENT' 			=> 	$base->getLang('TINDAKAN'),
			'TREATMENT DATE' 	=> 	$base->getLang('Tanggal Tindakan'),
			'REGISTRATION NO.'=> 	$base->getLang('no.registrasi'),
			'UNIT / DEPARTMENT' => $base->getLang('Unit / Departemen'),
			'TIME'						=>	$base->getLang('Jam Masuk'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'TIPE'						=>	$tipe,
			'ALL'							=>	$base->getLang('semua'),
			'SID'							=>	MYSID,
		));
		
		$sql = "SELECT DATE(a.tgl_tindakan),format_rm(c.pid) AS mrn, d.name_real, c.no_reg, e.name_short
									 ,get_doctor_name(c.doctor_id) AS doctor_name, b.tdkname
									 ,(SELECT x.class_name||' '||x.room_prefix FROM vhotel_bed x WHERE x.hbid=c.current_bed_nr) AS ruangan
						FROM   patient_tindakan a, poly_tdk_list b, regpatient c, person d, department e
						WHERE  a.ptiid=b.ptiid AND a.regpid=c.regpid AND c.pid=d.pid AND e.did=c.current_dept_nr
									 AND DATE(a.tgl_tindakan) BETWEEN date('$start') and date('$end')";
	
		// perubahan agar semua yang namanya USG ditampilkan (tidak hanya USG 2D dan 4D) -> antio
		//$sql .= ($treat!='')?"AND UPPER(b.tdkname) LIKE '%$treat%'":"AND (UPPER(b.tdkname) LIKE '%USG 2D%' OR UPPER(b.tdkname) LIKE '%USG 4D%')";
		$sql .= ($treat!='')?"AND UPPER(b.tdkname) LIKE '%$treat%'":"AND (UPPER(b.tdkname) LIKE '%USG%' OR UPPER(b.tdkname) LIKE '%USG 4D%')";
		//-----------------------------------------
		
		$sql .= ($is_inp!='')?"AND c.is_inpatient='$is_inp'":"";
		$sql .= "ORDER BY a.tgl_tindakan";
		//$rs = $base->dbQuery($sql);

		/*if(!empty($this->P))
		{
			$arr = $this->P;
			$link = "mod=report_usg&cmd=report_usg_list";
			$link_excel = "print2.php?mod=report_usg&cmd=act";
		}
		else
		{
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		}*/
		
		/*foreach($arr as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}*/
		
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=report_usg&cmd=report_usg_list".$add_link;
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
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */
		
		while(!$rs->EOF) 
		{			
			$tpl->assignDynamic('row', array(
				'NO'							=>	++$i,
				'TREATMENT DATE' 	=> 	$dp->dbtstamp2string($rs->fields['date']),
				'MRN'							=>	$rs->fields['mrn'],
				'NAME'						=>	$rs->fields['name_real'],
				'REGISTRATION NO.'  =>	$rs->fields['no_reg'],
				'UNIT / DEPARTMENT' =>	$rs->fields['name_short'],
				'DOCTOR'					=>  $rs->fields['doctor_name'],
				'TREATMENT' 			=> 	$rs->fields['tdkname'],	
				'RUANGAN'					=>	$rs->fields['ruangan'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl=$tpl;
	}/*}}}*/
	
}
?>