<?php
loadClass('dateparse');
class inpatient_reconciliation extends report
{
	var $tpl = "";
	var $modname = "Report usg";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function inpatient_reconciliation(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("inpatient_reconciliation: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("inpatient_reconciliation: no submenu '$submenu' function");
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
	
	function sub_inpatient_reconciliation_list($base)
	{
		$is_excel = $this->get_var('is_excel');
		//$base->db->debug = true;
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=inpatient_reconciliation.xls');
			$tpl=$base->_get_tpl('inpatient_reconciliation_excel.html');
		}
		else
		{
			$tpl = $base->_get_tpl('inpatient_reconciliation.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');

		$dp = new dateparse;
	//	$dt = $this->fill_date_options($base,$tpl);	
	     $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
        
		$save_to_excel = '
        <input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=inpatient_reconciliation&cmd=inpatient_reconciliation_list&tgl1='.$start.'&tgl2='.$end.'&is_excel=1\');"  class="buttons">';
		
		$tpl->assign(array(
            'JUDUL_REPORT' =>	$base->getLang('Rujukan Pasien Rawat Inap'),
			'PERIODA'					=>	$base->getLang('Perioda'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'MRN'							=>	$base->getLang('No.RM'),
			'NAMA'						=>	$base->getLang('Nama'),
			'JENIS_TINDAKAN' 	=> 	$base->getLang('TINDAKAN'),
			'TGL_MASUK'				=>	$base->getLang('Tanggal Masuk'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'SEX'							=> $base->getLang('Jenis Kelamin'),
			'UMUR'						=> $base->getLang('Umur'),
			'ASAL_RUJUKAN'		=> $base->getLang('Asal Rujukan'),
			'DOKTER_PENGIRIM'	=> $base->getLang('Dokter Pengirim'),
			'DOKTER_PEMERIKSA'=> $base->getLang('Dokter'),
			'KETERANGAN'			=> $base->getLang('Keterangan'),
			'DIAGNOSA_MASUK'	=> $base->getLang('Diagnosa Awal'),
			'SOAP'	=> $base->getLang('SOAP'),
		));
		
		$sql = "SELECT a.regpid,format_rm(a.pid) AS mrn,b.name_real,DATE(a.reg_date) as reg_date,b.sex
									 ,AGE(b.date_birth) AS umur,a.referrer_dr,a.referrer_internal_dr,c.nama AS dokter_perujuk
									 ,a.rdid,e.deptname,a.doctor_id,d.nama AS doctor_name,a.reg_procedure,referrer_notes AS diagnosa
									 ,(SELECT text_sum(x.diagnosa) FROM kunjungan_dokter x WHERE  x.regpid=a.regpid) AS soap
									 ,(SELECT text_sum(DISTINCT(y.tdkname))
													FROM   or_order z,or_order_tdk x, or_tindakan y
													WHERE  z.ooid=x.ooid AND x.otdkid=y.otdkid
																 AND z.regpid=a.regpid) AS tdk_ok
									 ,(SELECT text_sum(DISTINCT(z.tdkname))
													FROM   ob_order x, poly_tdk_tarif y, poly_tdk_list z
													WHERE  x.prstid=y.pttid AND y.ptiid=z.ptiid
																 AND x.regpid=a.regpid) AS tdk_vk
						FROM   regpatient a
									 LEFT JOIN list_dokter c ON c.pid=a.referrer_internal_dr
									 LEFT JOIN referrer_dept e ON e.rdid=a.rdid
									 ,person b, list_dokter d
						WHERE  a.pid=b.pid AND d.pid=a.doctor_id
									 AND a.is_inpatient='t'
									 AND LOWER(a.referrer_dr)<>'keinginan sendiri'
									 AND DATE(a.reg_date) BETWEEN '".$start."' AND '".$end."'
						ORDER BY a.reg_date";
						
		if ($is_excel == 1) 
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{	
			
			/* TERA NAVBAR */
			foreach($this->P as $k => $v){
					$add_link .= "&".$k."=".$v;
			}		
			$link .= "mod=inpatient_reconciliation&cmd=inpatient_reconciliation_list".$add_link;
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
			
			
		
	 	 }  
   
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan="13">Data Tidak Ada</td></tr>');
		}
		while(!$rs->EOF) 
		{			
			if(strtolower($rs->fields['referrer_dr'])=='dari luar')
				$asal_rujukan = $rs->fields['deptname'];
			else
				$asal_rujukan = $rs->fields['referrer_dr'];
				
			$tdk_ok = $tdk_vk = '';
			if($rs->fields['tdk_ok']!='')
				$tdk_ok = "OK:".$rs->fields['tdk_ok']."<br>";
			if($rs->fields['tdk_vk']!='')
				$tdk_vk = "VK:".$rs->fields['tdk_vk'];

			$tpl->assignDynamic('row', array(
				'NO'							=> ++$i,
				'MRN'							=> $rs->fields['mrn'],
				'TGL_MASUK'				=> $dp->dbtstamp2string($rs->fields['reg_date']),
				'NAMA'						=> $rs->fields['name_real'],
				'SEX'							=> ($rs->fields['sex']=='f')?'P':'L',
				'UMUR'						=> str_replace(array('years','year','mons','mon','days','day'),array('thn','thn','bln','bln','hr','hr'),$rs->fields['umur']),
				'ASAL_RUJUKAN'		=> $asal_rujukan,
				'DOKTER_PENGIRIM'	=> $rs->fields['dokter_perujuk'],
				'DOKTER_PEMERIKSA'=> $rs->fields['doctor_name'],
				'JENIS_TINDAKAN'	=> $tdk_ok.$tdk_vk,
				'KETERANGAN'			=> '',
				'DIAGNOSA_MASUK'	=> $rs->fields['diagnosa'],
				'SOAP'						=> $rs->fields['soap'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
				
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_tindakan_terbanyak_ranap($base) /*{{{*/
	{
		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if($is_print=='t') {
			$tpl = $base->_get_tpl("tindakan_terbanyak_ranap_prn.html");
			if($is_excel=='t') {
				$tpl->defineDynamicBlock('print');
				$tpl->assign('print','');
				
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=10_Tindakan_Terbanyak.xls');
			}
		} else {		
			$tpl = $base->_get_tpl("tindakan_terbanyak_ranap.html");
		}
		$tpl->defineDynamicBlock('row');
		
		$room_id = $this->get_var('room_id','RANAP 1');
		$ifirm_id = $this->get_var('ifirm_id');
		$tdkname = $this->get_var('tdkname');
		$m = @intval($this->get_var('m', date('m')));
		$m2 = str_pad($this->get_var('m', date('m')),2,'0',STR_PAD_LEFT);
	    	$y = $this->get_var('y', date('Y'));
		$periode = $m2.'-'.$y;
		
		$sqlf ="SELECT 'UMUM' AS ifirm_name, 0 AS ifirm_id , 1 as urutan UNION
			SELECT ifirm_name, ifirm_id , 2 as urutan FROM insurance_firm
			ORDER BY urutan,ifirm_name";
		$rsf = $base->dbQuery($sqlf);
		$cb_penjamin = $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'id="ifirm_id"');
		
		// $sql_dokter = "SELECT a.nama,a.pid FROM list_dokter a WHERE ORDER BY a.nama";
		$sql_dokter = "SELECT a.nama,a.pid FROM list_dokter a WHERE a.is_dead='f' AND a.is_discharged='f' ORDER BY a.nama";
		$rs_dokter = $base->dbQuery($sql_dokter);
		$cb_dokter = $rs_dokter->getMenu2("doc_id",$doc_id,true,false,0,"id='doc_id'");
		
		$addSql = "";
		$addSql .= ($ifirm_id != '' ) ? " AND aa.ifirm_id=$ifirm_id" : "";
		$addSql .= ($doc_id != '' ) ? " AND aa.doctor_id=$doc_id" : "";
		$addSql .= ($tdkname != '' ) ? " AND bb.tdkname ILIKE '%$tdkname%' " : "";
		
		$sql = "SELECT bb.tdkname, aa.jml_tdk, get_name(aa.doctor_id) dokter_tdk,
							(CASE WHEN aa.ifirm_id=0 THEN 'Umum' ELSE cc.ifirm_name END) penjamin
						FROM (
									select count(b.ptiid) jml_tdk, get_room_tdk(b.regpid,b.tgl_tindakan) room_tdk,
											b.ptiid, b.doctor_id, COALESCE(a.ifirm_id,0) ifirm_id
									from regpatient a
											left join patient_tindakan b on (b.regpid=a.regpid)
									where a.is_inpatient='t' and to_char(b.tgl_tindakan,'MM-YYYY')='$periode'
									group by b.ptiid, b.doctor_id, a.ifirm_id, room_tdk
								) aa
									INNER JOIN poly_tdk_list bb ON (aa.ptiid=bb.ptiid)
								LEFT JOIN insurance_firm cc ON (aa.ifirm_id=cc.ifirm_id)
						WHERE 1=1 AND aa.room_tdk='$room_id' 
								$addSql
						ORDER BY aa.jml_tdk DESC, tdkname,dokter_tdk,penjamin
						LIMIT 10";
						
		$rs = $base->dbQuery($sql);
		
		if ($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='4'>data tidak ada.</td></tr>");
		} else {
			$no=1;
			while(!$rs->EOF) {
				
				$tpl->assignDynamic('row', array(
					'VNO'					=> $no++,
					'VTDK_NAME'		=> $rs->fields['tdkname'],
					'VJML_TDK'		=> $rs->fields['jml_tdk'],
					'VDOC_NAME'		=> $rs->fields['dokter_tdk'],
					'VIFIRM_NAME'	=> $rs->fields['penjamin'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang("10 Tindakan Terbanyak O - Z"),
			'BLN'		=> '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
			'THN'		=> '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
			'VBLN'		=> $dp->monthnamelong[$m],
			'VTHN'		=> $y,
			'ROOM_ID'		=> $room_id,
			'TDKNAME'		=> $tdkname,
			'CB_PENJAMIN'		=> $cb_penjamin,
			'CB_DOKTER'		=> $cb_dokter,
			'URL_XLS'	=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
		));
		$this->tpl=$tpl;
	}/*}}}*/
}
?>
