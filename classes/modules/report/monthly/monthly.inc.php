<?php
/****************************************************
  @author  Yuniar Kurniawan  <yuniar@terakorp.com>
  Hari/Tanggal : Senin 10 Sep 2007
****************************************************/

loadClass('dateparse');
class monthly extends report
{
	var $tpl = "";
	var $modname = "monthly";
	var $errormsg="";
	
	function monthly(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("monthly: base class not loaded");

    
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("montly: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	
	function sub_report_rujukan_rawat_inap($base)/*{{{*/
	{
		
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_dokter_rujukan_rawat_inap_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_dokter_rujuk_rawat_inap_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('lap_dokter_rujuk_rawat_inap.html');
	
				
		$tpl->defineDynamicBlock('row');
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=report_rujukan_rawat_inap";
			$link_excel = "print2.php?mod=report_rujukan_rawat_inap";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));
		
		
		$sql="SELECT A.empid,A.nama,A.pid,B.sex FROM list_dokter A INNER JOIN person B ON a.pid=B.pid ORDER BY A.nama";
		$rs=$base->dbquery($sql);
		
		
		$rss= $base->db->Execute($sql);
    	$count_row= $rss->RecordCount();

    	$p = new TeraNavbar($base);
    	$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    	$l= "";
    	$links = $p->getlinks("all","on");

    	if($count_row > $base->kcfg['maxnum'])
    	{
      		for ($y = 0; $y < count($links); $y++)
        	{
          		$l .= $links[$y] ."&nbsp;&nbsp;";
        	}
        	$tpl->assign('PREVNEXT',$l);
    	}
		else
			$tpl->assign('PREVNEXT','');
		
		
		if($rs->EOF)
			$tpl->assign('row','Data Tidak Ditemukan');
				
		$no=1;	
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'  		   =>$no,
				'VDoc_Id'      =>$rs->fields['empid'],
				'VNama_Dokter' =>$rs->fields['nama'],
				'VIMG'         => $this->get_sex_image($rs->fields['sex']),
				'VALT'         => $this->get_sex($rs->fields['sex']),
					));
							  
			$tpl->parseConcatDynamic('row');
			
			$rs->MoveNext();
			$no+=1;
		}
		
		
		
		$tpl->assign(array(
			'Dokter_ID'=>$base->getLang('Dokter ID'),
			'Nama_Dokter'=>$base->getLang('Nama Dokter'),
			'Laporan_Dokter_Perujuk_Rawat_Inap'=>$base->getLang('Laporan Dokter Perujuk Rawat Inap'),
			'Tutup'=>$base->getLang('Tutup'),
				));
			
			
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	function sub_laporan_penyakit_terbesar_old($base)/*{{{*/
  	{
		
      #$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_penyakit_terbesar_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_penyakit_terbesar_excel.html');


			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('lap_penyakit_terbesar.html');	
		
				
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
	
		$dept=$this->get_var('dept',-1);
			
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
			
			
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		}
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;*/
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
        
		$sql="SELECT name_short,did FROM department ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			'VJML'		=> $this->format_money($base,$total_all),
			'VDEPT'		=> $dept2,
			));
		
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=laporan_penyakit_terbesar";
			$link_excel = "print_no_style.php?mod=laporan_penyakit_terbesar";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print_no_style.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));
		
		
		
		$sq ="SELECT C.icdid,B.icddid,C.kode, C.nama,B.diagnosa_name 
					,(SELECT count(A.paid) FROM patient_icd A WHERE A.icdid=C.icdid) AS jml
			  FROM icd_diagnosa B
				JOIN icd10 C ON B.icddid=C.icddid 
			  JOIN patient_icd D ON D.icdid=C.icdid 
			  JOIN regpatient A ON A.regpid=D.regpid
			  WHERE date(D.create_time) 
			 		BETWEEN '".$start."' AND '".$end."' AND A.current_dept_nr='$dept' 
				GROUP BY C.icdid,B.icddid,C.kode, C.nama,B.diagnosa_name
				ORDER BY B.diagnosa_name";
		$rq=$base->dbquery($sq);
		
		if($rq->EOF)
			$tpl->assign('row','Data Tidak Ditemukan');
		
		$no=1;
		$all_jum=0;
		
		
		
		$curr_diag = '';
		while(!$rq->EOF)
		{
			$icdid=$rq->fields['icdid'];
			#$sb="SELECT count(A.paid) FROM patient_icd A WHERE A.icdid='$icdid'";
			#$jml=$base->dbGetOne($sb);
			$jml = $rq->fields['jml'];
			
			$all_jum+=$jml;
			
			if($curr_diag != $rq->fields['diagnosa_name'])
			{
				$curr_diag = $rq->fields['diagnosa_name'];
				$diagnosa = $rq->fields['diagnosa_name'];
			}
			else
				$diagnosa = '';
			
			$tpl->assignDynamic('row',array(
				'VNO'  		=> $no,
				'VICD'		=> $rq->fields['kode'],
				'VICDNAME'	=> $rq->fields['nama'],
				'VDIAGNOSA' => $diagnosa,
				'VJUMLAH'  	=> $jml,
					));
							  
			$tpl->parseConcatDynamic('row');
			
			$no+=1;
			$rq->MoveNext();
		}
		
		
			$tpl->assign(array(
				'Laporan Penyakit Terbesar'=>$base->getLang('Laporan Penyakit Terbesar'),
				'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
				'Diagnosa'=>$base->getLang('Diagnosa'),
				'Tipe_Kunjungan'=>$base->getLang('Tipe Kunjungan'),
				'Tampil'=>$base->getLang('Tampil'),
				'Tutup'=>$base->getLang('Tutup'),
				'Departement'=>$base->getlang('departement'),
				'Jumlah'=>$base->getLang('jumlah'),
				'Total'=>$base->getLang('Total'),
				'Vtotal'=>$all_jum,
					));
	  
		$this->tpl=$tpl;
  
    }/*}}}*/

	function sub_laporan_penyakit_terbesar($base)/*{{{*/
  	{
		
        $base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_penyakit_terbesar_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_penyakit_terbesar_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('lap_penyakit_terbesar.html');	
		
				
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
	
		$dept=$this->get_var('dept',-1);
		$sort=$this->get_var('sort',"jml");
			
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
			
			
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		}
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;*/
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
		
		//$sql="SELECT name_short,did FROM department ORDER BY name_short";
        /*
        $sql = "SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
        */
        //new by icep 250412
        $sql = "SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
        --dept_type = '0' AND
        is_del = FALSE AND is_inactive = FALSE ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			'VJML'		=> $this->format_money($base,$total_all),
			'VDEPT'		=> $dept2,
			));
		
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=laporan_penyakit_terbesar";
			$link_excel = "print_no_style.php?mod=laporan_penyakit_terbesar";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print_no_style.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  			));
		
		if($dept == '-1' )
		{
			$depta = '';
		}
		else
		{
			$depta = "AND a.current_dept_nr = $dept";
		}
		$sort = ($sort=='jml')? $sort.' DESC' : $sort;
		$sq ="SELECT c.icdid,c.icddid,c.kode, c.nama,d.diagnosa_name,COUNT(b.paid) AS jml
			  from regpatient a 
              join patient_icd b on b.regpid = a.regpid 
              left join icd10 c on c.icdid = b.icdid 
              left join icd_diagnosa d on d.icddid = c.icddid 
              left join department e on a.current_dept_nr = e.did
			  WHERE date(b.create_time) 
			 		BETWEEN '".$start."' AND '".$end."' 
                    and e.dept_type = '0'
                    and e.is_del = FALSE
                    and e.is_sub_dept = true
                      $depta 
				GROUP BY c.icdid,d.icddid,c.kode, c.nama,d.diagnosa_name
				ORDER BY $sort";
		//echo $sq;
		//$base -> db -> debug = true;
		$rq=$base->dbquery($sq);
		//$base -> db -> debug = false;
		
		if($rq->EOF)
			$tpl->assign('row','<tr><td colspan="9">Data Tidak Ditemukan</td></tr>');
		
		$no=1;
		$all_jum=0;
		
		
		
		$curr_diag = '';
		while(!$rq->EOF)
		{
			$icdid=$rq->fields['icdid'];
			#$sb="SELECT count(A.paid) FROM patient_icd A WHERE A.icdid='$icdid'";
			#$jml=$base->dbGetOne($sb);
			$jml = $rq->fields['jml'];
			
			$all_jum+=$jml;
			
			if($curr_diag != $rq->fields['diagnosa_name'])
			{
				$curr_diag = $rq->fields['diagnosa_name'];
				$diagnosa = $rq->fields['diagnosa_name'];
			}
			else
				$diagnosa = '';
			
			$tpl->assignDynamic('row',array(
				'VNO'  		=> $no,
				'VICD'		=> $rq->fields['kode'],
				'VICDNAME'	=> $rq->fields['nama'],
				'VDIAGNOSA' => $diagnosa,
				'VJUMLAH'  	=> $jml,
					));
							  
			$tpl->parseConcatDynamic('row');
			
			$no+=1;
			$rq->MoveNext();
		}
		
		
			$tpl->assign(array(
				'Laporan Penyakit Terbesar'=>$base->getLang('Laporan Penyakit Terbesar Rawat Jalan'),
				'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
				'Diagnosa'=>$base->getLang('Diagnosa'),
				'Tipe_Kunjungan'=>$base->getLang('Tipe Kunjungan'),
				'Tampil'=>$base->getLang('Tampil'),
				'Tutup'=>$base->getLang('Tutup'),
				'Departement'=>$base->getlang('departement'),
				'Jumlah'=>$base->getLang('jumlah'),
				'Total'=>$base->getLang('Total'),
				'Vtotal'=>$all_jum,
					));
	  
		$this->tpl=$tpl;
  
    }/*}}}*/

 	function sub_sensus_bulanan_rawatjalan($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_bulanan_rawatjalan_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_bulanan_rawatjalan_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl=$base->_get_tpl('lap_bulanan_rawatjalan.html');
			
			
			
		$tpl->defineDynamicBlock('row');
		/*$dp = new dateparse;
	
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));*/
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
        
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=sensus_bulanan_rawatjalan";
			$link_excel = "index.php?mod=sensus_bulanan_rawatjalan";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "index.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Ekspor Ke Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
		
		$sql="SELECT date(A.reg_date) as tgl FROM regpatient A WHERE A.is_inpatient='f' AND date(A.reg_date) 
			  BETWEEN '".$start."' AND '".$end."' 
			  GROUP BY date(A.reg_date) 
			  ORDER BY date(A.reg_date)";
		$rs=$base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
		
		$no=1;
		$all_jml=0;
		while(!$rs->EOF)
		{
			$tgl=$rs->fields['tgl'];
			//tambahan elfan
			$tgl_indo=date("d-m-Y",strtotime($tgl));
			//end tambahan
			$temp_date=date("Y-m-D",strtotime($tgl));
			
			
			// =================== Begin merubah nama hari	======================= //
					
			$hari_english=substr($temp_date,8);
			switch($hari_english)
			{
				case 'Mon': $hari_ind=$base->getlang('Senin');
						    break;
				case 'Tue': $hari_ind=$base->getlang('Selasa');
							break;
				case 'Wed':	$hari_ind=$base->getlang('Rabu');
							break;
				case 'Thu':	$hari_ind=$base->getlang('Kamis');
							break;
				case 'Fri':	$hari_ind=$base->getlang('Jum\'at');
							break;
				case 'Sat': $hari_ind=$base->getlang('Sabtu');
							break;
				case 'Sun':	$hari_ind=$base->getlang('Minggu');
							break;			
			
			}
			
			// ================== End merubah nama hari =========================== //
			
			
			
			
		
			
			// ============== Begin menghitung jml regpid Poli (-ugd)================ //
								
			$sqlpoli = "SELECT COUNT(A.regpid) AS jml
						FROM regpatient A
						WHERE DATE(A.reg_date) = '$tgl' AND A.is_inpatient = 'f' AND A.pid <> 0
							AND A.current_dept_nr IN (SELECT did FROM department WHERE is_del <> 't' AND did NOT IN (81, 57, 15, 16, 17, 18, 67, 5) AND dept_type = '0' AND admit_outpatient = 't')";
			$jmlpoli=$base->dbGetOne($sqlpoli);
			
			// ============== End menghitung jml regpid Poli (-ugd) ================ //
					
			
			// ============== Begin menghitung jml regpid  ugd ================ //
								
			$sqlugd="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.reg_date)='$tgl' AND A.is_inpatient='f' and  A.current_dept_nr  = '18'";
			$jmlugd=$base->dbGetOne($sqlugd);
			
			// ============== End menghitung jml regpid ugd ================ //
				
				
			// ============== Begin menghitung jml regpid OTC================ //
								
			$sqlotc="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.reg_date)='$tgl' AND A.is_inpatient='f' and  A.current_dept_nr in ('15','16','27','57','67')";
			$jmlotc=$base->dbGetOne($sqlotc);
			
			// ============== End menghitung jml regpid OTC ================ //
								
									
			$tpl->assignDynamic('row',array(
				'VNO'  		=>$no,
				'Vtanggal'  =>$tgl_indo,
				'Vhari'  	=>$hari_ind,
				'Vjumlahpoli'  	=>$jmlpoli,
				'Vjumlahugd'  	=>$jmlugd,
				'Vjumlahotc'  	=>$jmlotc,
				  	));
			
			$tpl->parseConcatDynamic('row');
			
			$all_jmlpoli+=$jmlpoli;	
			$all_jmlugd+=$jmlugd;	
			$all_jmlotc+=$jmlotc;	
	
			$no+=1;
			$rs->Movenext();
		}	
		
		$tpl->assign(array(
			'Hari'		=>$base->getlang('Hari'),
			'Tanggal'	=>$base->getLang('Tanggal'),
			'Sensus Bulanan Rawat Jalan'=>$base->getlang('Sensus Bulanan Rawat Jalan'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Jumlah_Poli'	=>$base->getLang('Jumlah Klinik'),
			'Jumlah_ugd'	=>$base->getLang('Jumlah UGD'),
			'Jumlah_otc'	=>$base->getLang('Jumlah Pasien Bebas'),
			'Tampil'	=>$base->getLang('Tampil'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Total'		=>$base->getLang('Total'),
			'Vtotalpoli'    =>$all_jmlpoli,
			'Vtotalugd'    =>$all_jmlugd,
			'Vtotalotc'    =>$all_jmlotc,
			'VTOTKU'	 => $all_jmlpoli + $all_jmlugd,
			'VTOTALL'    => $all_jmlpoli + $all_jmlugd + $all_jmlotc,	
			));
		
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	
	function sub_sensus_bulanan_rawatinap($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_bulanan_rawatinap_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_bulanan_rawatinap_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl=$base->_get_tpl('lap_bulanan_rawatinap.html');
			
		
			
		$tpl->defineDynamicBlock('row');
		/*$dp = new dateparse;
	
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));
		*/
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=sensus_bulanan_inap";
			$link_excel = "index.php?mod=sensus_bulanan_inap";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "index.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Ekspor Ke Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
		
		
		$sql="SELECT date(A.reg_date) as tgl FROM regpatient A WHERE A.is_inpatient='t' AND date(A.reg_date) 
			  BETWEEN '".$start."' AND '".$end."' 
			  GROUP BY date(A.reg_date) 
			  ORDER BY date(A.reg_date)";
		$rs=$base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
		
		$no=1;
		$all_jml=0;
		$all_jmlkeluar=0;
		while(!$rs->EOF)
		{
			$tgl=$rs->fields['tgl'];
			$temp_date=date("Y-m-D",strtotime($tgl));
			
			// =================== Begin merubah nama hari	======================= //
						
			$hari_english=substr($temp_date,8);
			switch($hari_english)
			{
				case 'Mon': $hari_ind=$base->getlang('Senin');
						    break;
				case 'Tue': $hari_ind=$base->getlang('Selasa');
							break;
				case 'Wed':	$hari_ind=$base->getlang('Rabu');
							break;
				case 'Thu':	$hari_ind=$base->getlang('Kamis');
							break;
				case 'Fri':	$hari_ind=$base->getlang('Jum\'at');
							break;
				case 'Sat': $hari_ind=$base->getlang('Sabtu');
							break;
				case 'Sun':	$hari_ind=$base->getlang('Minggu');
							break;			
			
			}
			
			// =================== End merubah nama hari	======================= //		
			
			
			
			// ============== Begin menghitung jml regpid ================ //
						
			$sq="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.reg_date)='$tgl' AND A.is_inpatient='t'";
			$jml=$base->dbGetOne($sq);
			
			$sqkel="SELECT count(A.regpid) AS jml FROM regpatient A WHERE date(A.discharge_date)='$tgl' AND A.is_inpatient='t'";
			$jmlkeluar=$base->dbGetOne($sqkel);
			
			// ============== End menghitung jml regpid ================ //						
			
			
			$tpl->assignDynamic('row',array(
				'VNO'  		=>$no,
				'Vtanggal'  =>$tgl,
				'Vhari'  	=>$hari_ind,
				'Vjumlah'  	=>$jml,
				'vjumlahKeluar' =>$jmlkeluar,
				  	));
			
			$tpl->parseConcatDynamic('row');
			
			$all_jml+=$jml;	
			$all_jmlkeluar	+= $jmlkeluar;
			$no+=1;
			$rs->Movenext();
		}	
		
		$tpl->assign(array(
			'Hari'		=>$base->getlang('Hari'),
			'Tanggal'	=>$base->getLang('Tanggal'),
			'Sensus Bulanan Rawat Inap'=>$base->getlang('Sensus Bulanan Rawat Inap'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Jumlah'	=>$base->getLang('Jumlah'),
			'Jumlah Keluar'	=>$base->getLang('Jumlah Keluar'),
			'Tampil'	=>$base->getLang('Tampil'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Total'		=>$base->getLang('Total'),
			'Vtotal'    =>$all_jml,
			'VtotalK'    =>$all_jmlkeluar,
				
			));
		
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	
	function sub_lap_pasien_aktif_rawat_inap($base)/*{{{*/
	{
		//$base->db->debug=true;
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		
 		if ($is_excel == 1) 
		{
			// header('content-type: application/vnd.ms-excel');
			// header('Content-Disposition: attachment; filename=lap_jml_pasien_lama_baru_row'.$row.'.xls');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_pasien_aktif_rawat_inap_.xls');

//			die($this->get_var('mod'));
			if($this->get_var('mod')=='lap_pasien_aktif_inap_fo_excel')
			{
				$tpl = $base->_get_tpl('lap_pasien_aktif_rawat_inap_fo_excel.html');
			}
      elseif ($this->get_var('mod') == 'lap_pasien_aktif_rawat_inap_gizi_nh')
      {
        $tpl = $base->_get_tpl('lap_pasien_aktif_rawat_inap_gizi_excel.html');
      }
			else
			{
				$tpl = $base->_get_tpl('lap_pasien_aktif_rawat_inap_excel.html');
			}
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$penjamin = $this->get_var('penjamin');
			$sql="select class_name from hotel_class where hcid=".$this->get_var('hcid');
			
			if ($this->get_var('hcid')!='') 
			{$klshotel = $base->dbgetone($sql);}
			else
			{$klshotel="-";}
			
			if ($this->get_var('penjamin') != '' ) {
				$namapenjamin = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id={$this->get_var('penjamin')}");
			}
			
			$tpl->assign(array(
				'date'                      => 'Tanggal : '.$this->get_var('tgl1',date('d-m-Y')),
				'Laporan_aktif_pasien_rawat'=>'Laporan Pasien Aktif Rawat Inap',
				'penjaminnya'               =>'Perusahaan : '.$namapenjamin,
				'Kelasnya'                  =>'Kelas : '.$klshotel,
			));			
		}
		else{
			if($this->get_var('mod')=='lap_pasien_aktif_inap_fo')
			{
				$tpl=$base->_get_tpl('lap_pasien_aktif_rawat_inap_fo.html');
			}
			else
			{
				$tpl=$base->_get_tpl('lap_pasien_aktif_rawat_inap.html');
			}
		}
			
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
		$start	     = $this->get_var('tgl1',date('d-m-Y'));		
		$end         = $this->get_var('tgl2',date('d-m-Y'));
		$start1			 = date('Y-m-d',strtotime($start . ' +1 day'));
		$mod         = $this->get_var('mod');
		$nama_pasien = $this->get_var('nama_pasien');
		$addr        = $this->get_var('addr');
		$keluarga    = $this->get_var('keluarga');
		$penjamin    = $this->get_var('penjamin');
		$is_non_jkn  = $this->get_var('is_non_jkn');
		$hcid        = $this->get_var('hcid');
		$room_prefix = $this->get_var('room_prefix');
		
		$tpl->assign(array(
			'tgl1' 			  => $start,
			'tgl2' 			  => $end,
			'VDISP_CRM'		=> ($mod == 'crm_pasien_aktif_rawat_inap' || $mod == 'crm_pasien_aktif_rawat_inap_excel') ? 'style="display:none;"' : '',
			'VMOD'			  => $mod,
		));
    
		if(!empty($this->P))
		{
			$arr = $this->P;
			#$link = "&mod=lap_pasien_aktif_rawat_inap";
			$link = "&mod=".$mod;
			//$link_excel = "index.php?mod=lap_pasien_aktif_rawat_inap";		
		}
		else
		{
			$arr = $this->Q;	
			$link_excel = "index.php?1=1";
		}
		
		foreach($arr as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}

		if ($mod == 'crm_pasien_aktif_rawat_inap')
		{
			$mod_excel = 'crm_pasien_aktif_rawat_inap_excel';
		}
		elseif($mod=='lap_pasien_aktif_inap_fo')
		{
			$mod_excel = 'lap_pasien_aktif_inap_fo_excel';
		}
		else
		{
			$mod_excel = 'lap_pasien_aktif_rawat_inap';
		}

	  $link_excel = "index.php?mod=$mod_excel&tgl1=$start&hcid=$hcid&room_prefix=$room_prefix&penjamin=$penjamin&".MYSID;
		$link .= $add_link;
		//$link_excel .= $add_link;
	
		global $QUERY_STRING;
		$QUERY_STRING = $link; 
		// echo $link_excel;
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="btn btn-default" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
	
		$tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
				
		/*//Coding back to normal (antio)
		$sql="SELECT A.regpid,A.pid,B.name_real,A.doctor_id,date(A.reg_date) AS tgl,A.discharge_date,
       		  TO_CHAR(A.reg_date,'HH:mm:ss') AS jam 
			  	FROM regpatient A
       				INNER JOIN person B ON A.pid=B.pid
       			WHERE A.is_discharged='f' AND A.is_inpatient='t'  
				--AND date(A.reg_date) BETWEEN '".$start."' AND '".$end."'
				ORDER BY A.pid";
		*/
		// new SQL by dadan
		/*$sql = "SELECT a.regpid,a.reg_date,a.discharge_date,a.current_bed_nr,format_rm(a.pid) AS mrn,a.no_reg
									 ,(CASE WHEN a.pid=0 THEN a.nama_bebas ELSE c.name_real END) AS nama_pasien									 
									 ,b.class_name||' '||b.room_prefix AS room
									 ,d.nama AS nama_dokter
									 ,c.sex,AGE(c.date_birth) AS umur
									 ,a.referrer_notes as diagnosa
						FROM   regpatient a,vhotel_allbed b,person c,list_dokter d
						WHERE  a.current_bed_nr=b.hbid AND a.pid=c.pid AND d.pid=a.doctor_id
									 AND (DATE(a.discharge_date)>'".$dt['start']."' OR a.is_discharged='f')
									 AND DATE(a.reg_date)<='".$dt['start']."'
									 AND a.is_inpatient='t'
						ORDER BY a.regpid";*/
		
		$addsql = $addsql1 = $addsql2 = $addsql3 = '';
		
		if($penjamin!='')
		{
			// $addsql = " AND f.ifirm_id=$penjamin";
			$addsql .= " AND ee.ifirm_id=$penjamin";
		}

		if($is_non_jkn == 't')
		{
			// $addsql .= " AND (lower(f.ifirm_name) NOT LIKE lower('%BPJS%') or a.ifirm_id is null)";
			$addsql .= " AND (lower(ee.ifirm_name) NOT LIKE lower('%BPJS%') or bb.ifirm_id is null)";
		}
    
		if ($hcid != '') {
			$addsql1 .= " AND b.hcid=$hcid";
			$addsql2 .= " AND a.hcid=$hcid";
			$addsql3 .= " AND b.hcid=$hcid";
		}
    
		if ($room_prefix != '') {
			$addsql1 .= " AND b.room_prefix='$room_prefix'";
			$addsql2 .= " AND a.room_prefix='$room_prefix'";
			$addsql3 .= " AND b.room_prefix='$room_prefix'";
		}

		if ($nama_pasien) {
			// $addsql = " AND LOWER(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE c.name_real END) LIKE LOWER ('%$nama_pasien%')";
			$addsql = " AND LOWER(CASE WHEN bb.pid = 0 THEN bb.nama_bebas ELSE dd.name_real END) LIKE LOWER ('%$nama_pasien%')";
		}

		if ($addr) {
			// $addsql = " AND LOWER(CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE c.addr_str1 END) LIKE LOWER ('%$addr%')";
			$addsql = " AND LOWER(CASE WHEN bb.pid = 0 THEN bb.alamat_bebas ELSE dd.addr_str1 END) LIKE LOWER ('%$addr%')";
		}

		if($keluarga)
		{
			// $addsql = "AND LOWER(c.contact_person) LIKE LOWER ('%$keluarga%')";
			$addsql = "AND LOWER(dd.contact_person) LIKE LOWER ('%$keluarga%')";
		}		
		
		/*
		$sql = "SELECT b.class_name,a.regpid,a.reg_date,a.discharge_date,a.current_bed_nr,
							format_rm(a.pid) AS mrn,a.no_reg ,(CASE WHEN a.pid=0 THEN a.nama_bebas ELSE c.name_real END) AS nama_pasien , 
							b.room_prefix AS room,h.room_nr, b.bed_nr ,d.nama AS nama_dokter ,c.sex,AGE(c.date_birth) AS umur ,
							a.referrer_notes as diagnosa,f.ifirm_name ,c.contact_person,
							(SELECT x.nurse_station_name 
							FROM hotel_nurse_station x 
							WHERE x.hnsid=h.hnsid) AS paviliun, c.addr_str1, a.pid, c.contact_person AS family_name
							,ph_code, ph_nr, mobile_nr, mobile_nr1
						FROM regpatient a
							JOIN vhotel_allbed b ON (a.current_bed_nr=b.hbid)
							JOIN person c ON (a.pid=c.pid)
							JOIN list_dokter d ON (a.doctor_id=d.pid)
							LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id AND f.ftid=1)						
							LEFT JOIN hotel_room h ON (b.hrid=h.hrid)				
						WHERE 
							(DATE(a.discharge_date) >= date('".$start."') OR a.is_discharged='f') 
							AND DATE(a.reg_date)<= date('".$start."')
							/*(DATE(a.discharge_date) BETWEEN DATE('$start') AND DATE('$end') OR a.is_discharged IS FALSE)
							AND DATE(a.reg_date) BETWEEN DATE('$start') AND DATE('$end')*//*
							AND a.is_inpatient='t' $addsql 
						ORDER BY a.regpid";
		*/
		
		$sql = "select bb.referrer_notes as diag_akhir, cc.class_name,aa.regpid,bb.reg_date,bb.discharge_date,aa.hbid as current_bed_nr,
								format_rm(bb.pid) as mrn,bb.no_reg ,(CASE WHEN bb.pid=0 THEN bb.nama_bebas ELSE get_name(bb.pid) END) AS nama_pasien , 
								cc.room_prefix AS room,cc.room_nr, cc.bed_nr ,get_name(bb.doctor_id) AS nama_dokter ,dd.sex,AGE(dd.date_birth) AS umur ,
								bb.referrer_notes as diagnosa,ee.ifirm_name ,dd.contact_person,
								(SELECT x.nurse_station_name FROM hotel_nurse_station x WHERE x.hnsid=ff.hnsid) AS paviliun, 
								dd.addr_str1, bb.pid, dd.contact_person AS family_name
								,dd.ph_code, dd.ph_nr, dd.mobile_nr, dd.mobile_nr1, bb.referrer_dr,
								(CASE WHEN bb.referrer_dr = 'Dalam R.S.' THEN
									get_doctor_name(bb.referrer_internal_dr)
								WHEN bb.referrer_dr = 'Dari Luar' THEN
									bb.referrer_name
								WHEN bb.referrer_dr = 'Dari Luar' THEN
									NULL
								WHEN bb.referrer_dr = 'Faskes BPJS' THEN
									bb.nama_provider
								END) AS ket_rujuk, bb.req_hcid
						from (
								SELECT b.hbid,b.regpid
								FROM v_pbu_class_hrid b
								WHERE DATE(b.start_date) < DATE('$start1') AND DATE(b.exit_date) >= DATE('$start1') 
										$addsql1
								UNION ALL
								SELECT a.hbid,a.regpid
								FROM v_reg_bed_class_hrid a
								JOIN regpatient b ON a.regpid = b.regpid AND b.is_in_dept = 't'
								WHERE DATE(a.reg_date) < DATE('$start1') AND a.is_discharged = 'f' 
										$addsql2 
										AND a.regpid NOT IN (SELECT b.regpid FROM v_pbu_class_hrid b 
																				 WHERE DATE(b.start_date) < DATE('$start1') AND DATE(b.exit_date) >= DATE('$start1')
																						$addsql3)
						)aa
								left join regpatient bb on (aa.regpid = bb.regpid)
								left join vhotel_allbed cc on (aa.hbid=cc.hbid)
								inner join person dd on (bb.pid=dd.pid)
								left join insurance_firm ee on (bb.ifirm_id=ee.ifirm_id)
								inner join hotel_room ff on (cc.hrid=ff.hrid)
						where 1=1 
								$addsql
						order by aa.regpid";
		//echo $sql;
		// $this->myprint_r($sql);
	  $rs = $base->dbQuery($sql);	
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
		//die($sql);	
		while(!$rs->EOF)
		{ 
			#$room_no= "{$rs->fields['paviliun']} / {$rs->fields['room']} {$rs->fields['room_nr']} / {$rs->fields['bed_nr']} <br>";
			//$room_no= "{$rs->fields['room_nr']} {$rs->fields['room']} ";
			$room_no= "{$rs->fields['room']} ";
			#/ {$rs->fields['bed_nr']} / {$rs->fields['paviliun']} <br>";
			
			/*			
			$pid=$rs->fields['pid'];
			$nama_pasien=$rs->fields['name_real'];
			$tgl=$rs->fields['tgl'] . ' / ' . $rs->fields['jam'];
			$regpid=$rs->fields['regpid'];
			
			// ================== BEGIN COUNT VIEW PATIENT =============== //
				$sq_cek="SELECT A.count FROM view_count_patient A WHERE A.pid='$pid'";
				$count=$base->dbGetOne($sq_cek);
				
				$mrn_visit=$this->get_admit_key($rs->fields('pid'));
				$mrn_visit.=' - A' . $count;
			
			// ================= END COUNT VIEW PATIENT ================= //
			
			// =================== BEGIN NAMA DOKTER ================= //
				
				$dokter_id=$rs->fields['doctor_id'];
				
				if($dokter_id!='')
				{
					$sq="SELECT A.name_real FROM person A WHERE A.pid='$dokter_id'";
					$nama_dokter=$base->dbGetOne($sq);
				}
				else
					$nama_dokter='';
				
			// =================== END NAMA DOKTER =================== //
			
			// =================== BEGIN RUANGAN =================== //
				
					$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
					$rj=$base->dbquery($sj);
					
					
					$kelas=$rj->fields['roomprefix'];
					$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
					
					$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
								
			
			// ================== END RUANGAN ====================== //
			*/

			$var = $this->_hitung_tothrg_dp($base,$rs->fields['regpid'],$rs->fields['pid']);
			$tothrg = $var['tothrg'];

			/*if($rs->fields['pid']==89717 && $_SESSION['userdata']->pid==1) {
				echo "<pre>";
				print_r($var);
				echo "</pre>";
			}*/
	
			$no++;
			$sex = $rs->fields['sex'];
			//$umur = str_replace(array('years','year','mons','mon','days','day'),array('thn','thn','bln','bln','hr','hr'),$rs->fields['umur']);
			$umur = $rs->fields['umur'];
			$tpl->assignDynamic('row',array(
				'VNO'			        => $no,
				'Vmrn'  		      => $rs->fields['mrn'],
				'Vnoreg'  		    => $rs->fields['no_reg'],
				'Vnama_pasien'    => $rs->fields['nama_pasien'],
				'Valamat'         => $rs->fields['addr_str1'],
				'VNOTELP'	        => $rs->fields['ph_code'] != "" && $rs->fields['ph_code'] != "-"  ?  $rs->fields['ph_code']." - " .$rs->fields['ph_nr']." / ".$rs->fields['mobile_nr']." - ".$rs->fields['mobile_nr1'] : $rs->fields['mobile_nr']." - ".$rs->fields['mobile_nr1'],
				'VSEX'			      => $sex,
				'VUMUR'			      => $umur,
				'VDIAGNOSA'		    => $rs->fields['diagnosa'],
				'Vtgl'  		      => $dp->dbtstamp2string($rs->fields['reg_date']),
				//'VHREF'     		=> $vhref,
				'Vnama_dokter'    => $rs->fields['nama_dokter'],
				'VPenjamin'       => $rs->fields['ifirm_name'],
				'Vkelas'          => $rs->fields['class_name'],
				'Vroom'			      => $room_no,
				'Vroom_nr'			  => $rs->fields['room_nr'],
				'VBED'			      => $rs->fields['bed_nr'],
				'VWARD'			      => $rs->fields['paviliun'],
				'VPENANGGUNG'     => $rs->fields['contact_person'],
				'VBILL'			      => $is_excel == 1 ? $tothrg : $this->format_money($base, $tothrg),
				'VNAME_FAM'		    => $rs->fields['family_name'],
				'VRUJUK'		    => $rs->fields['referrer_dr'].' ('.$rs->fields['ket_rujuk'].')',
				'VBENTUK_MAKANAN'	=> strtoupper($base->dbGetOne("SELECT bentuk_makanan FROM makanan WHERE regpid = {$rs->fields['regpid']} ORDER BY idmak DESC LIMIT 1")),
				'VDIET'		    	=> strtoupper($base->dbGetOne("SELECT diet FROM makanan WHERE regpid = {$rs->fields['regpid']} ORDER BY idmak DESC LIMIT 1")),
				'VKET'				=> htmlentities($base->dbGetOne("SELECT keterangan FROM makanan WHERE regpid = {$rs->fields['regpid']} ORDER BY idmak DESC LIMIT 1")),
				'VCHARGETYPE'   => $rs->fields['req_hcid'] ? $base->dbGetone("SELECT class_name FROM hotel_class WHERE hcid = ".$rs->fields['req_hcid']) : '',
				'VDIAGNOSA_AKHIR' => $rs->fields['diag_akhir']
	  	));
			
			$tpl->parseConcatDynamic('row');
			
			$rs->MoveNext();
		}
	
		$sql = "SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE ftid=1 ORDER BY ifirm_name";
		$penjamin = $base->dbquery($sql);
    
    $sql = "SELECT class_name, hcid FROM hotel_class WHERE is_temp_closed='f'";
    $class = $base->dbQuery($sql);
    
		$sql = "SELECT DISTINCT UPPER(room_prefix),UPPER(room_prefix) 
						FROM hotel_room 
						WHERE is_del='f' AND LOWER(room_location)<>'rwi campuran'
						ORDER BY UPPER(room_prefix) ";
    $room = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'Tanggal'		                     =>$base->getlang('Tanggal'),
			'PENJAMIN'                       => $base->getlang('Perusahaan'),
			'CPENJAMIN'                      => $penjamin->getMenu2('penjamin',$this->get_var('penjamin'),true,0,true,'class="textbox" onclick="cek_all()" id="cek_jamin"'),
      'CKELAS'                         => $class->getMenu2('hcid', $this->get_var('hcid'), true, 0, true, 'class="textbox"'),
      'CROOM'                          => $room->getMenu2('room_prefix', $this->get_var('room_prefix'), true, 0, true, 'class="textbox" id="room_prefix"'),
      'Kelas'                          => $base->getLang('Kelas Yang Ditempati'),
			'No.Rm'			                     =>$base->getlang('No.Rm'),
			'Nama_Pasien'                    =>$base->getlang('nama pasien'),
			'Sex'				                     =>$base->getlang('Jenis Kelamin'),
			'penanggung'				             =>$base->getlang('Penanggung'),
			'Umur'			                     =>$base->getlang('Umur'),
			'Diagnosa'	                     =>$base->getlang('Diagnosa'),
			'Tgl'				                     =>$base->getlang('tgl'),
			'Jam'				                     =>$base->getlang('Jam'),
			'Dokter'		                     =>$base->getlang('Dokter'),
			'Ward'			                     =>$base->getlang('Paviliun'),
			//'Kelas'			                     =>$base->getlang('Kelas'),
			'Room'			                     =>$base->getlang('Ruang'),
			'Bed'				                     =>$base->getlang('TEMPAT TIDUR'),
			'Periode_Tanggal'                =>$base->getlang('Periode Tanggal'),
			'Laporan Pasien Aktif Rawat Inap'=>$base->getlang('Laporan Pasien Aktif Rawat Inap'),
			'Tampil'		                     =>$base->getLang('Tampil'),
			'Tutup'			                     =>$base->getLang('Tutup'),
			'Tipe Visit'                     =>$base->getLang('no registrasi'),
			'NAME_FAM'		                   => $base->getLang('Nama Keluarga'),
			'VNAMA'			                     => $nama_pasien,
			'VADDR'			                     => $addr,
			'VKELUARGA'		                   => $keluarga,
			'VCHECKNONJKN'                   => ($this->get_var('is_non_jkn') == 't') ? 'checked' : '',
		));
		$this->tpl=$tpl;
		
	}/*}}}*/

	
	function sub_lap_jml_pasien_lama_baru($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_jml_pasien_lama_baru_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_jml_pasien_lama_baru_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl=$base->_get_tpl('lap_jml_pasien_lama_baru.html');
		
		$btnSubmit	= $this->get_var('tampil_button','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
	
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));*/
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
             'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
        ));
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=lap_jml_pasien_lama_baru";
			$link_excel = "print_no_style.php?mod=lap_jml_pasien_lama_baru";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print_no_style.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
		
		//$sql="SELECT A.did,A.name_short FROM department A WHERE A.dept_type='0' and  did not in ('18','22') ORDER BY A.name_formal";
        $sql=
        "SELECT A.did,A.name_short FROM department A WHERE A.dept_type='0' or did in ('5') 
        ORDER BY A.name_formal";		
        $rs=$base->dbquery($sql);
		
		$sub_bp=0;
		$sub_lp=0;
		$sub_jmp=0;
		$sub_bs=0;
		$sub_ls=0;
		$sub_jmp=0;
		$tb=0;
		$tl=0;	
		$all_total=0;	
		
		$no=1;
		while(!$rs->EOF)
		{
			$did=$rs->fields['did'];
			
			$sq="SELECT A.pid,A.is_malam,A.v_counter FROM regpatient A 
            WHERE A.current_dept_nr='$did' 
            --AND A.is_discharged='f' 
            AND date(A.reg_date) BETWEEN '".$start."' AND '".$end."'";
      #echo $sq;
			$rq=$base->dbquery($sq);
			
			$vbaru_p=0;
			$vlama_p=0;
			$vjml_p=0;
			$vbaru_s=0;
			$vlama_s=0;
			$vjml_s=0;
			$jml_b=0;
			$jml_l=0;
			$vtotal_pasien=0;
			
			
			// ================= BEGIN PERHITUNGAN ===================== //
			
			while(!$rq->EOF)
			{
				$pid=$rq->fields['pid'];
				$is_malam=$rq->fields['is_malam'];
								
/*				$sq_cek="SELECT A.count FROM view_count_patient A WHERE A.pid='$pid'";
				$hasil=$base->dbGetOne($sq_cek);
				if($is_malam=='t')
				{									
					if($hasil==1)
					{
						$vbaru_s+=1;
						$sub_bs+=1;
					}
					else
					{
						$vlama_s+=1;
						$sub_ls+=1;
					}
					$vjml_s=$vbaru_s+$vlama_s;
					$sub_jms=$sub_bs+$sub_ls;
				}
				else
				{									
					if($hasil==1)
					{
						$vbaru_p+=1;
						$sub_bp+=1;
					}
					else
					{
						$vlama_p+=1;
						$sub_lp+=1;
					}
					$vjml_p=$vbaru_p+$vlama_p;
					$sub_jmp=$sub_bp+$sub_lp;
				}
					$jml_b=$vbaru_p+$vbaru_s;
					$jml_l=$vlama_p+$vlama_s;
					$vtotal_pasien=$jml_b+$jml_l;*/
					
				$hasil = $rq->fields['v_counter'];
				if($is_malam=='t')
				{									
					if($hasil==1)
					{
						$vbaru_s+=1;
						$sub_bs+=1;
					}
					else
					{
						$vlama_s+=1;
						$sub_ls+=1;
					}
					
					$vjml_s=$vbaru_s+$vlama_s;
					$sub_jms=$sub_bs+$sub_ls;
				}
				else
				{									
					if($hasil==1)
					{
						$vbaru_p+=1;
						$sub_bp+=1;
					}
					else
					{
						$vlama_p+=1;
						$sub_lp+=1;
					}
					
					$vjml_p=$vbaru_p+$vlama_p;
					$sub_jmp=$sub_bp+$sub_lp;
				}
					
				$jml_b=$vbaru_p+$vbaru_s;
				$jml_l=$vlama_p+$vlama_s;
				
				$vtotal_pasien=$jml_b+$jml_l;
				
				$rq->MoveNext();
			}
			// ================= END PERHITUNGAN ===================== //
			
			$tpl->assignDynamic('row',array(
				'vno'	  		=>$no,
				'vbaru_p' 		=>$vbaru_p>0?$vbaru_p:'',
				'vlama_p' 		=>$vlama_p>0?$vlama_p:'',
				'vjml_p' 		=>$vjml_p>0?$vjml_p:'',
				'vbaru_s' 		=>$vbaru_s>0?$vbaru_s:'',
				'vlama_s' 		=>$vlama_s>0?$vlama_s:'',
				'vjml_s' 		=>$vjml_s>0?$vjml_s:'',
				'jml_b' 		=>$jml_b>0?$jml_b:'',
				'jml_l' 		=>$jml_l>0?$jml_l:'',
				'vtotal_pasien' =>$vtotal_pasien>0?$vtotal_pasien:'',
				'vbag'  		=>$rs->fields['name_short']
				  	));
			
			$tpl->parseConcatDynamic('row');
			
			$all_total+=$vtotal_pasien;
			$tb+=$jml_b;
			$tl+=$jml_l;
			
			$no+=1;	
			$rs->MoveNext();
		}	
		
		
		$tpl->assign(array(
			'Laporan Jumlah Pasien Lama Baru'=>$base->getLang('Laporan Jumlah Pasien Lama Baru'),
			'Pagi'=>$base->getLang('Pagi'),
			'Sore'=>$base->getLang('Sore'),
			'Jml_Pasien'=>$base->getLang('Jml Pasien'),
			'Total_Pasien'=>$base->getLang('Total Pasien'),
			'Bagian'=>$base->getLang('Bagian'),
			'Baru'=>$base->getLang('Baru'),
			'Lama'=>$base->getLang('Lama'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Tampil'	=>$base->getLang('Tampil'),

			'Tutup'		=>$base->getLang('Tutup'),
			'Total'		=>$base->getLang('Total'),
			'sub_bp'	=>$sub_bp>0?$sub_bp:'',
			'sub_lp'	=>$sub_lp>0?$sub_lp:'',
			'sub_bs'	=>$sub_bs>0?$sub_bs:'',
			'sub_ls'	=>$sub_bs>0?$sub_ls:'',
			'sub_jmp'	=>$sub_jmp>0?$sub_jmp:'',
			'sub_jms'	=>$sub_jms>0?$sub_jms:'',
			'tb'		=>$tb>0?$tb:'',
			'tl'		=>$tl>0?$tl:'',
			'vall_total'=>$all_total>0?$all_total:'',
				));
				
				
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	
	function sub_lap_pemeriksaan_diagnostik($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('lap_pemeriksaan_diagnostik.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
	
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));
		
		$tpl->assign(array(
			'Laporan Pemeriksaan Diagnostik'=>$base->getLang('Laporan Pemeriksaan Diagnostik'),
			'Tampil'	=>$base->getLang('Tampil'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Jumlah_Pasien'=>$base->getLang('Jumlah Pasien'),
			'Rawat_Jalan'=>$base->getLang('Rawat Jalan'),
			'Rawat_Inap'=>$base->getLang('Rawat Inap'),
			'Rawat_Jalan_Karyawan'=>$base->getLang('Rawat Jalan Karyawan'),
			'MCU'=>$base->getLang('Mcu'),
			'IGD'=>$base->getLang('IGD'),
			'VIP'=>$base->getLang('VIP'),
			'Kelas'=>$base->getLang('Kelas'),
			'Total'=>$base->getLang('Total'),
			'Pasien'=>$base->getLang('Pasien'),
			'Kode'=>$base->getLang('Kode'),
			'Nama_Pemeriksaan'=>$base->getLang('Nama Pemeriksaan'),
			
			));
		
		$this->tpl=$tpl;
	
	}/*}}}*/	
		
		
	function sub_lap_ruangan_transfer($base)/*{{{*/
	{
		//$base->db->debug=true;
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_ruangan_transfer_row'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_ruangan_transfer_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
	    	$tpl = $base->_get_tpl('lap_ruangan_transfer.html');
	
	
		$tpl->defineDynamicBlock('row');
		/*$dp = new dateparse;
		
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));
		*/
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
             'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
        ));
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=lap_ruangan_transfer";
			$link_excel = "index.php?mod=lap_ruangan_transfer";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "index.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Ekspor Ke Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
		
		$sql="SELECT date(A.create_time) AS tgl,TO_CHAR(A.create_time,'HH:mm:ss AM') AS jam,B.pid,B.regpid,C.name_real,
			  A.hbid_to,A.hbid,(SELECT name_real FROM person WHERE pid = A.create_id) as nama_user
				, B.no_sep
				FROM patient_bed_usage A
       				INNER JOIN regpatient B ON A.regpid=B.regpid
       				INNER JOIN person C ON B.pid=C.pid
						WHERE date(A.create_time) BETWEEN '".$start."' AND '".$end."' AND A.hbid_to!=''
					ORDER BY A.pbuid";
		
		
		// 19 September
		$rs = $base->dbQuery($sql);	
		$rss= $base->db->Execute($sql);
    	$count_row= $rss->RecordCount();

    	/*$p = new TeraNavbar($base);
    	$rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    	$l= "";
    	$links = $p->getlinks("all","on");

    	if($count_row > $base->kcfg['maxnum'])
    	{
      		for ($y = 0; $y < count($links); $y++)
        	{
          		$l .= $links[$y] ."&nbsp;&nbsp;";
        	}
        	$tpl->assign('PREVNEXT',$l);
    	}
		else*/
			$tpl->assign('PREVNEXT','');
    	
		
				
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
			
		
		while(!$rs->EOF)
		{
			
			$regpid=$rs->fields['regpid'];
			$hbid=$rs->fields['hbid'];
			$hbid_to=$rs->fields['hbid_to'];
			
			// =================== BEGIN RUANGAN SEKARANG =================== //
				
					$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid_to'";
				
					$rg=$base->dbquery($sg);
					//tambahan elfan kedoya
					//$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
					$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'];
					$vroom_now_no_bed=$rg->fields['bed_nr'];
					//end tambahan
			// ================== END RUANGAN SEKARANG ====================== //
			
			
			
			
			
			// ================== BEGIN RUANGAN OLD =================== //
			
				$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid'";
				
				$rg=$base->dbquery($sg);
				//tambaan elfan kedoya
				//$vroom_before=$rg->fields['class_name']   . ' / ' . $rg->fields['room_prefix'] . '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
				$vroom_before=$rg->fields['class_name']   . ' / ' . $rg->fields['room_prefix'] . '  ' . $rg->fields['room_nr'] ;
				$vroom_before_no_bed =$rg->fields['bed_nr'];			
				//end tambahan
			// ================== END RUANGAN OLD ====================== //
			
			
				$tpl->assignDynamic('row',array(
					'vtgl' 		     =>$rs->fields['tgl'] . '  -  ' . $rs->fields['jam'],
					'Vmrn' 		     =>$this->get_medical_record_id($rs->fields['pid']),
					'Vnama_pasien'   =>$rs->fields['name_real'],
					//tambahan elfan kedoya 3
					'Vtransfer_dari_kelas' =>$vroom_before,
					'Vtransfer_dari_no_bed'=>$vroom_before_no_bed,
					'Vtransfer_ke_kelas' 	 =>$vroom_now,
					'Vtransfer_ke_no_bed' 	 =>$vroom_now_no_bed,
					'VUSER_TRANSFER'		=> $rs->fields['nama_user'],
					'VSEP' => $rs->fields['no_sep'],
					//end tambahan 3
				  	));

			
			$tpl->parseConcatDynamic('row');
				
		
			$rs->MoveNext();
		}
		
		$tpl->assign(array(
			'Laporan Transfer Ruangan'=>$base->getLang('Laporan Transfer Ruangan'),
			'Tampil'	=>$base->getLang('Tampil'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Nama_Pasien'=>$base->getlang('nama pasien'),
			'No. Mrn'=>$base->getlang('No. Mrn'),
			'Tanggal_Transfer'=>$base->getlang('Tanggal Transfer'),
			'Transfer_Dari'=>$base->getLang('Transfer Dari'),
			'Transfer_Ke'=>$base->getLang('Transfer Ke'),
			'Kelas'=>$base->getLang('Kelas'),
			'Total'=>$base->getLang('Total'),
			'Pasien'=>$base->getLang('Pasien'),
			'Kode'=>$base->getLang('Kode'),
			'Nama_Pemeriksaan'=>$base->getLang('Nama Pemeriksaan'),
			'USER_TRANSFER'	=> $base->getLang('User Transfer'),
			
			));
		
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	//erik 18jan 2011
	function sub_top_up_deposit($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=top_up_deposit_row'.$row.'.xls');
				$tpl = $base->_get_tpl('top_up_deposit_excel.html');
				$filename 	= $base->kcfg['basedir']."/images/style.css";
				$fd 		= fopen ($filename, "r");
				$css 		= fread ($fd, filesize ($filename));
				fclose ($fd);
				$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl=$base->_get_tpl('top_up_deposit.html');
		$tpl->defineDynamicBlock('row');
		
	    $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
        ));
                
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=top_up_deposit";
			$link_excel = "index.php?mod=top_up_deposit";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "index.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" 
							onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	
		$addsql="";
		$addsql.= $this->get_var('ruang') ? " AND C.room_prefix='{$this->get_var('ruang')}'" : "";
		if($this->get_var('is_penjamin', 'all')=='t') $addsql.=" and A.ifirm_id>0";
		elseif($this->get_var('is_penjamin', 'all')=='f') $addsql.=" and A.ifirm_id is null";
		else $addsql.="";
		$sql="SELECT A.regpid,date(A.reg_date) AS tgl,TO_CHAR(A.reg_date,'HH:mm:ss AM') AS jam,
					  A.current_bed_nr,A.pid,B.name_real,A.doctor_id,A.ifirm_id,
					  C.room_prefix, C.room_location as room_nr, C.bed_nr, 
					  DATE_PART('year', AGE(A.reg_date)) as thn,
					  DATE_PART('month', AGE(A.reg_date)) as bln,
                      DATE_PART('days', AGE(A.reg_date)) as hari,
					  menghitung_hari(A.reg_date, date(now())) as lama
				FROM regpatient A
       				INNER JOIN person B ON A.pid=B.pid
					JOIN vhotel_allbed C ON C.hbid=A.current_bed_nr
				WHERE 
					--date(A.reg_date) BETWEEN '".$start."' AND '".$end."' 
					date(A.reg_date) <= '".$end."' 
					{$addsql} 
					AND A.is_inpatient='t' AND A.is_discharged is not TRUE 
				ORDER BY C.room_prefix, B.name_real";
		//echo "<pre>$sql</pre>";
		$rs=$base->dbquery($sql);
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
		$i = 1;
		while(!$rs->EOF)
		{
			$regpid=$rs->fields['regpid'];
			$pid=$rs->fields['pid'];
			$current_bed_nr=$rs->fields['current_bed_nr'];
			$ifirm_id=$rs->fields['ifirm_id'];
			$doctor_id=$rs->fields['doctor_id'];
			
			$mrn_visit = $this->get_medical_record_id($rs->fields['pid']);
			//$mrn_visit=$this->get_admit_key($rs->fields('pid'));
			//$mrn_visit.=' - A' . $count;
			
			/*$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$current_bed_nr'";
			$rg=$base->dbquery($sg);*/
			//$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			$vroom_now=$rs->fields['room_prefix'] .  '  ' . $rs->fields['room_nr'] . ' / ' . $rs->fields['bed_nr'];
			
			if($ifirm_id!=''){
				$sq_cek="SELECT A.ifirm_name FROM insurance_firm A WHERE A.ifirm_id='$ifirm_id'";
				$nama_insurance=$base->dbGetOne($sq_cek);
			}else $nama_insurance='';
		
			if($doctor_id!=''){
				$sb="SELECT A.name_real FROM person A WHERE A.pid='$doctor_id'";
				$nama_dokter=$base->dbGetOne($sb);
			}else $nama_dokter='';	
			
			$var = $this->_hitung_tothrg_dp($base,$regpid,$pid);
			$total_dp = $var['total_dp'];
			$tothrg = $var['tothrg'];
			$selisih = $tothrg - $total_dp;
			
			$lama = "";
			if($rs->fields['thn']) $lama .= $rs->fields['thn']." thn";
			if($rs->fields['bln']) $lama .= $rs->fields['bln']." bln";
			if($rs->fields['hari']) $lama .= $rs->fields['hari']." hari";
			
			if($rs->fields['room_prefix']<>$temp_room_now)
			{
				$header='<tr><td colspan="11"><b>'.$vroom_now.'</b></td></tr>';
				$temp_room_now=$rs->fields['room_prefix'];
			}
			else
				$header='';
				
			$tpl->assignDynamic('row',array(
			//'Vtgl_jam'	     =>$rs->fields['tgl'] . '  -  ' . $rs->fields['jam'],
			'Vtgl_jam'	     =>$rs->fields['tgl'],
			'vmrn' 		     =>$mrn_visit,
			'Vnama_pasien'   =>$rs->fields['name_real'],
			'Vtransfer_dari' =>$vroom_before,
			'vkorp'			 =>$nama_insurance,
			'Vnama' 	 	 =>$rs->fields['name_real'],
			'vruang'		 =>$vroom_now,
			'vid_doc'		 =>$nama_dokter,
			'vno'		 	 =>$i,
			/*'vtotal_char'	 =>($is_excel == 1) ? $tothrg : $this->format_money($base,$tothrg),
			'vdeposit'		 =>($is_excel == 1) ? $deposit : $this->format_money($base,$deposit),
			'vselisih'		 =>($is_excel == 1) ? ($tothrg-$deposit) : $this->format_money($base,$tothrg-$deposit),*/
			##yahya (diminta Ibu Titik)
			'vtotal_char'	 =>($is_excel == 1) ? number_format($tothrg,0,',',',') : $this->format_money($base,$tothrg),
			'vdeposit'		 =>($is_excel == 1) ? number_format($total_dp,0,',',',') : $this->format_money($base,$total_dp),
			'vselisih'		 =>($is_excel == 1) ? number_format($selisih,0,',',',') : $this->format_money($base,$selisih),
			/*'vtotal_char'	 =>$this->format_money($base,$tothrg),
			'vdeposit'		 =>$this->format_money($base,$total_dp),
			'vselisih'		 =>$this->format_money($base,$selisih),*/
			'vlama'=>$rs->fields['lama'],
			'header'=>$header,
			));
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->MoveNext();
		}
		
		//$rsR = $base->dbQuery("select coalesce(a.room_nr,'') || ' - ' || coalesce(b.class_name,''), a.hrid from hotel_room a, hotel_class b where a.hcid=b.hcid order by lower(a.room_nr),lower(b.class_name)");
		$rsR = $base->dbQuery("
					select a.room_prefix, a.room_prefix 
					from hotel_room a  
					group by a.room_prefix
					order by lower(a.room_prefix)");
		$cbruang = $tpl->assign('cbruang', $rsR->getMenu2('ruang', $this->get_var('ruang'), true, false, 0, 'id="ruang"'));
		
		switch($this->get_var('is_penjamin', 'all'))
		{
			case 'all' :
				$c_all='checked';$c_f='';$c_t='';
				break;
			case 't' :
				$c_all='';$c_f='';$c_t='checked';
				break;
			case 'f' :
				$c_all='';$c_f='checked';$c_t='';
				break;
		}
		
		$tpl->assign(array(
			'c_all'=>$c_all,
			'c_f'=>$c_f,
			'c_t'=>$c_t,
		));
		
		$tpl->assign(array(
		'Top Up Deposit Status Report'=>$base->getLang('Top Up Deposit Status Report'),
		'Tampil'	=>$base->getLang('Tampil'),
		'Tutup'		=>$base->getLang('Tutup'),
		'Periode_Tanggal'=>$base->getlang('S/D Tanggal'),
		'Nama_Pasien'=>$base->getlang('nama pasien'),
		'No. Mrn'=>$base->getlang('No. Mrn'),
		'Kode_Dokter'=>$base->getlang('Dokter'),
		'Ruangan'=>$base->getLang('Ruangan'),
		'Korp'=>$base->getLang('Kode Perusahaan'),
		'Total_Charges'=>$base->getLang('Total Charges'),
		'Deposit'=>$base->getLang('Deposit'),
		'Selisih'=>$base->getLang('Selisih'),
		'Adm_Time'=>$base->getLang('Tgl Registrasi'),
		'Jam'=>$base->getLang('Jam'),
		'Kelas'=>$base->getLang('Kelas'),
		'Total'=>$base->getLang('Total'),
		'Pasien'=>$base->getLang('Pasien'),
		'Kode'=>$base->getLang('Kode'),
		'Nama_Pemeriksaan'=>$base->getLang('Nama Pemeriksaan'),
		'Tipe Pasien'=>$base->getLang('Tipe Pasien'),
		'Umum'=>$base->getLang('Umum'),
		'Asuransi'=>$base->getLang('Asuransi'),
		'Lama Rawat'=>$base->getLang('Lama Rawat'),
		'Semua'=>$base->getLang('Semua'),
		));
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_top_up_deposit_old18jan2011($base)/*{{{*/
	{
	
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
		  	header('Content-Disposition: attachment; filename=top_up_deposit_row'.$row.'.xls');
			$tpl = $base->_get_tpl('top_up_deposit_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl=$base->_get_tpl('top_up_deposit.html');
		$tpl->defineDynamicBlock('row');
		/*$dp = new dateparse;
		
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			));
	    */
	    $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));
                
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=top_up_deposit";
			$link_excel = "index.php?mod=top_up_deposit";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "index.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" 
							onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
	  
	  	$tpl->assign(array(
	  		'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	
		$sql="SELECT A.regpid,date(A.reg_date) AS tgl,TO_CHAR(A.reg_date,'HH:mm:ss AM') AS jam,
			  A.current_bed_nr,A.pid,B.name_real,A.doctor_id,A.ifirm_id 
				FROM regpatient A
       				INNER JOIN person B ON A.pid=B.pid
       					WHERE date(A.reg_date) BETWEEN '".$start."' AND '".$end."' 
						AND A.is_inpatient='t' AND A.is_discharged is not TRUE ORDER BY B.name_real";
	
		$rs=$base->dbquery($sql);
		
		
		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
			
		
		while(!$rs->EOF)
		{
			$regpid=$rs->fields['regpid'];
			$pid=$rs->fields['pid'];
			$current_bed_nr=$rs->fields['current_bed_nr'];
			$ifirm_id=$rs->fields['ifirm_id'];
			$doctor_id=$rs->fields['doctor_id'];
			
			
			
			
			// ================ BEGIN CEK HARGA DEPOSIT DAN CHARGE ================= //
				
				$tothrg=0;
				$sq_account="SELECT sum(A.amount) FROM bill_patient_row A WHERE A.regpid='$regpid'";
				$tothrg=$base->dbGetOne($sq_account);
				
						
				$sqlz = "SELECT menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
						  	* FROM vhotel_bed
								WHERE hbid=(SELECT b.current_bed_nr 
								 FROM regpatient b WHERE b.regpid='$regpid')";
				$rsz = $base->dbquery($sqlz);
				
				$hari = @floatval($rsz->fields['hari']);
				if ($hari < 1) $hari = 1;
				if (!$rsz->EOF)
				{
				  if ($is_perusahaan)
				  {
					$harga_kamar = $rsz->fields['stdprice_p'];
					$harga_drjaga = $rsz->fields['drjaga_price_p'];
					$harga_paramedik = $rsz->fields['service_price_p'];
				  }
				  else
				  {
					$harga_kamar = $rsz->fields['stdprice'];
					$harga_drjaga = $rsz->fields['drjaga_price'];
					$harga_paramedik = $rsz->fields['service_price'];
				  }
				  
				  $harga = @floatval($harga_kamar) * $hari;
				  $tot_drjaga = @floatval($harga_drjaga) * $hari;
				  $tot_paramedik = @floatval($harga_paramedik) * $hari;
			
				  // ----- Begin Harga Kamar -------- //
				  	$tothrg += $harga;
				  // ----- End Harga Kamar -------- //
				  
				  
				  // ------ Begin Dr. jaga -------- //
				  	$tothrg += $tot_drjaga;
				  // ------ End Dr. Jaga --------- //
				  
				  // ----- Begin Paramedik ------ //
				  	$tothrg += $tot_paramedik;
				  // ----- End Paramedik -------- //
				  
				}
			
				
				// ------------ Begin Biaya administrasi untuk pasien rawat inap -------- //
				
					$admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
					$b_administrasi = $tothrg * $admin_rawin_percent;
					$tothrg += $b_administrasi;
				
				// ------------ End	Biaya administrasi untuk pasien rawat inap ------------ //
				
				
				// ------------ Begin Uang Muka ---------------- //
				
					$um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
					$selisih = $tothrg - $um;
					
				// ------------ End Uang Muka ------------------ //
					
					
			// ================ END CEK HARGA DEPOSIT DAN CHARGE ================= //
			
			
			
			
			// =============== CEK VISIT KUNJUNGAN ================= //
			
				$sq_cek="SELECT A.count FROM view_count_patient A WHERE A.pid='$pid'";
				$count=$base->dbGetOne($sq_cek);
				
				$mrn_visit=$this->get_admit_key($rs->fields('pid'));
				$mrn_visit.=' - A' . $count;
				
			// ============== END VISIT KUNJUNGAN ================= //
			
			
			
			
			
			// =================== BEGIN RUANGAN SEKARANG =================== //
				
					$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$current_bed_nr'";
				
					$rg=$base->dbquery($sg);
				
					$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			
			// ================== END RUANGAN SEKARANG ====================== //
			
			
			
			
			// ================== BEGIN INSURANCE FIRM =================== //
			
				if($ifirm_id!='')
				{
					$sq_cek="SELECT A.ifirm_name FROM insurance_firm A WHERE A.ifirm_id='$ifirm_id'";
					$nama_insurance=$base->dbGetOne($sq_cek);
				}
				else
					$nama_insurance='';
			
			
			// ================== END INSURANCE FIRM =================== //
			
			
			
			
			// ================= BEGIN CEK NOMOR DOKTER ================ //
			
				if($doctor_id!='')
				{
					$sb="SELECT A.nomor_dokter FROM emp A WHERE A.pid='$doctor_id'";
					$nama_dokter=$base->dbGetOne($sb);
				}
				else
					$nama_dokter='';			
			
			// ================= END CEK NOMOR DOKTER ================== //
			
			
			
			
			
			// *************** BEGIN DISCHARGE ***************** //
			
				$sq_amount="SELECT sum(A.total_amount) FROM bill_patient A WHERE A.regpid='$regpid'";
				$amount=$base->dbGetOne($sq_amount);
							
			// ****************** END DISCHARGE *************** //
			
			
			
			
			// ################ BEGIN DEPOSIT ############### //
			
				$sq_deposit="SELECT A.deposit FROM person A WHERE A.pid='$pid'";	
				$deposit=$base->dbGetOne($sq_deposit);
				
				
			
			// ############## END DEPOSIT ################## //
			
			
			$tpl->assignDynamic('row',array(
					'Vtgl_jam'	     =>$rs->fields['tgl'] . '  -  ' . $rs->fields['jam'],
					'vmrn' 		     =>$mrn_visit,
					'Vnama_pasien'   =>$rs->fields['name_real'],
					'Vtransfer_dari' =>$vroom_before,
					'vkorp'			 =>$nama_insurance,
					'Vnama' 	 	 =>$rs->fields['name_real'],
					'vruang'		 =>$vroom_now,
					'vid_doc'		 =>$nama_dokter,
					'vtotal_char'	 =>($is_excel == 1) ? $tothrg : $this->format_money($base,$tothrg),
					'vdeposit'		 =>($is_excel == 1) ? $deposit : $this->format_money($base,$deposit),
					'vselisih'		 =>($is_excel == 1) ? ($tothrg-$deposit) : $this->format_money($base,$tothrg-$deposit),
				  	));
			
			$tpl->parseConcatDynamic('row');
						
			$rs->MoveNext();
		}
		
		$tpl->assign(array(
			'Top Up Deposit Status Report'=>$base->getLang('Top Up Deposit Status Report'),
			'Tampil'	=>$base->getLang('Tampil'),
			'Tutup'		=>$base->getLang('Tutup'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Nama_Pasien'=>$base->getlang('nama pasien'),
			'No. Mrn'=>$base->getlang('No. Mrn'),
			'Kode_Dokter'=>$base->getlang('Kode Dokter'),
			'Ruangan'=>$base->getLang('Ruangan'),
			'Korp'=>$base->getLang('Kode Perusahaan'),
			'Total_Charges'=>$base->getLang('Total Charges'),
			'Deposit'=>$base->getLang('Deposit'),
			'Selisih'=>$base->getLang('Selisih'),
			'Adm_Time'=>$base->getLang('Tgl Registrasi'),
			'Jam'=>$base->getLang('Jam'),
			'Kelas'=>$base->getLang('Kelas'),
			'Total'=>$base->getLang('Total'),
			'Pasien'=>$base->getLang('Pasien'),
			'Kode'=>$base->getLang('Kode'),
			'Nama_Pemeriksaan'=>$base->getLang('Nama Pemeriksaan'),
			
			));
	
		$this->tpl=$tpl;
	
	}/*}}}*/
	
    function sub_sensus_rawatjln_new23($base)/*{{{*/
	{
	    $url   = '?mod=sensus_harian_rawat_jalan_tablist';
        $judul = 'Sensus Harian Pasien Rawat Jalan';
		$this->_report_header($base,$type=2,$url,$judul);
	}/*}}}*/
    
    function sub_sensus_rawatjln_tab_list($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl('lap_rawat_jln_new2.html');
    	$tpl->defineDynamicBlock('row');
							
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));		
		$is_malam = $this->get_var('is_malam','f');
        	
		$tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
        'DISXLS' => $disxls,
        'is_malam' => $is_malam,
        ));
	   
 
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
		//	$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
		//	$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
   
	$sql="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama 
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			LEFT JOIN patient_icd C ON B.regpid=C.regpid
       			LEFT JOIN icd10 D ON C.icdid=D.icdid
	   				WHERE date(B.reg_date) BETWEEN '".$start."' AND '".$end."'	and B.is_malam='$is_malam'";
	
	//echo $sql;
	$rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');
    

    if($rs->EOF){ 
      $tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
      $tpl->assign('DJML','none');
    }
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
      
      while(!$rs->EOF)
      {

        $sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        $bl = $base->dbGetOne($sqb);

        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
        }

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
          $vup += 1;
        }

        $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);

        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } 
		else 
		{
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
		}
		else
			$rs_name='-';
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		
        $tpl->assignDynamic('row',array(
              'no'        => $no++,
              'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'baru'      => $baru,
              'lama'      => $lama,
              'pasien'    => $rs->fields['name_real'],
			  'valm'	  => $rs->fields['addr_str1'],
			  'vwil'	  => $rs->fields['addr_city'],
              'up'        => $up,
              'lp'        => $lp,
              'kb'        => $kb,
              'kl'        => $kl,
              'diagnosa'  => $rs_name2,
              'icdx'      => $rs_name,
              'dts'       => $dts,
              'telp'      => '', // ?
              'prj'       => $prj,
              'cod'       => '', // ?
              'rpol'      => $rpol,
              'rll'       => $rll,
              'ket'       => $ket,
              'dkpol'     => '', // ?
              'dkrw'      => '', // ?
              'dkll'      => '', // ?
              'dkket'     => '', // ?
              ));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'	=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' =>$base->getlang('Tampil'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
				
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/
    
   	function sub_sensus_rawatjln_kso($base)/*{{{*/
  	{
    	$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        
        $disxls ="";
  		if ($is_excel == 1) 
		{
            $disxls ="none";
            $tpl = $base->_get_tpl('lap_rawat_jln_kso_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');

		}
		else
	    	$tpl = $base->_get_tpl('lap_rawat_jln_kso.html');
  
		$is_malam = $this->get_var('is_malam','');
		$dept=$this->get_var('dept',-1);
		$type=$this->get_var('type',-1);
		$doc_id = $this->get_var('doc_id');
		
		$tpl->defineDynamicBlock('row');
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));*/
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));		
		
		$sql="SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
				$sql="SELECT 'OP', '1'
							UNION ALL
							SELECT 'OTC','0'";
		$rs=$base->dbquery($sql);
		$type2=$rs->getMenu2('type',$type,true,0,true,'class="textbox"');

		
		
		
		$sqlDok = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		
        //tpl list legend
        $tpl->assign(array(
        'Keterangan' => $base->getlang('Keterangan'),
        'tgl2' => $end,
        'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
        'DISXLS' => $disxls,
        'is_malam' => $is_malam,
				'VDEPT' => $dept2,
				'VTYPE' => $type2,
				'cbDok'		=> $cbDok,
        'DJML'      => '',
		));
        
        
		$tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
            'DISXLS' => $disxls,
            'is_malam' => $is_malam,
            'DJML'      => '',
			/*'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),*/
				));
	   
        $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		if($is_malam == 'f') 
		{
		  $tpl->assign('p', 'SELECTED');
		  $wkt = 'PAGI';
		} 
		else if($is_malam == 't') 
		{
		  $tpl->assign('s', 'SELECTED');
		  $wkt = 'SORE';
		}
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
		//	$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
		//	$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	
    if($is_malam == ''){ $addsql = ""; }else{ $addsql = "and B.is_malam='$is_malam'"; }
		if($dept == -1){ $addsql .= ""; }else{ $addsql .= "and B.current_dept_nr=$dept"; }
		if($doc_id == ''){ $addsql .= ""; }else{ $addsql .= "and B.doctor_id=$doc_id"; }
		if($type == -1){ $addsql .= ""; }elseif($type == '0'){ $addsql .= "and A.pid=0"; }else{ $addsql .= "and A.pid<>0"; }
   
	$sql="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid,
                  (select count(regpid) from regpatient where pid=B.pid) as bl,
				  B.ifirm_id, B.current_dept_nr,
									B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr 
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			
	   		WHERE B.is_inpatient = 'f' AND date(B.reg_date) BETWEEN '".$start."' AND '".$end."'
            ORDER BY B.regpid";
	
	echo "<pre>".$sql."</pre>";
	$rs= $base->db->Execute($sql);
    /*$count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');*/
    

    if($rs->EOF){ 
      $tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
      $tpl->assign('DJML','none');
    }
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
			$vjumpp = 0; $vjumpl = 0;
	  	// pasien baru atau lama
	  $jpb = 0; $jpl = 0;
      
      while(!$rs->EOF)
      {

        //$sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        //$bl = $base->dbGetOne($sqb);
        //echo $bl."<br>"; 
        $bl    = $rs->fields['bl'];
        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
		  //tambhana elfan 1
		  $vlama = 'V';
		  		$vbaru = '';
	  			$jpl += 1;
		// end tambahan elfan1
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
		   //tambhana elfan 2
		   $vbaru = 'V';
		  		$vlama = '';
	  			$jpb += 1;
			// end tambahan elfan 2
        }

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
					
					$vpp = '';
					$vpl = 'V';
					$vjumpl += 1;		
					
					
					
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
		 
		 			$vpp = 'V';
		 			$vpl = '';
					$vjumpp += 1;		
					
          $vup += 1;
        }

 /*       $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);
*/
	 $sqb ="select count(c.icdid) from patient_icd c
								 LEFT JOIN icd10 d ON c.icdid=d.icdid
								 where c.regpid in (select a.regpid from regpatient a
			left join person b on (b.pid=a.pid)
			where a.pid=".$rs->fields['pid']." and a.regpid<=".$rs->fields['regpid'].")
			and d.icddid=d.icddid
			group by c.icdid";
$pi = $base->dbGetOne($sqb);


        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } 
		else 
		{
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT A.nama AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
			
			$sqkode2="SELECT A.kode AS kode FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_kode=$base->dbGetOne($sqkode2);
		}
		else
		{
			$rs_kode='';
			$rs_name='';
		}
		
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
				switch($rs->fields['referrer_dr']) {
					case 'Keinginan Sendiri'	:
							$ket = $rs->fields['referrer_dr'];
							break;
					case 'Dalam R.S.'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . (($rs->fields['referrer_internal_dr']) ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : "-");
							break;
					case 'Dari Luar'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . $rs->fields['referrer_name'] . '<br>' . $rs->fields['referrer_address'];
							break;
				}
		
        $tpl->assignDynamic('row',array(
								'no'        => $no++,
								'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
								'baru'      => $baru,
								'lama'      => $lama,
								'pasien'    => $rs->fields['name_real'],
								'dokter'    => $rs->fields['nama_dokter'],
								'valm'	  => $rs->fields['addr_str1'],
								'vwil'	  => $rs->fields['addr_city'],
								'up'        => $up,
								'lp'        => $lp,
								'kb'        => $kb,
								'kl'        => $kl,
								'diagnosa'  => $rs_name,
								'icdx'      => $rs_kode,
								'dts'       => $dts,
								'prj'       => $prj,
								'rpol'      => $rpol,
								'rll'       => $rll,
								//koreksi yahya
								'vpp'     => $vpp,
								'vpl'     => $vpl,
								//end
								//tembahna elfan 3
								/*'VBARU'     => $vbaru,
								'VLAMA'     => $vlama,*/
								// end tambahan elfan3
								
								'VDEPT'     => ($rs->fields['current_dept_nr']=='')? '':$base->dbgetone("SELECT name_short FROM department WHERE did = ".$rs->fields['current_dept_nr']),
								'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? $rs->fields['name_real'] : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
								'ket'       => $ket,
				));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
				//koreksi yahya
				'jumpp'	=> $vjumpp,
			  'jumpl'	=> $vjumpl,
			  //tambahan elfan baru
			  /*'jpb'	=> $jpb,
			  'jpl'	=> $jpl,*/
			  //end tambahan elfan baru
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' =>$base->getlang('Tampil'),
			'Departement' =>$base->getlang('Poli'),
			'TypePasien' =>$base->getlang('Type Pasien'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'DEPT'=>$base->getlang('Departemen'),
			'Dokter'=>$base->getlang('Dokter'),
			'PENJAMIN'=>$base->getlang('Penjamin'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
			//tambahan elfan lagi
			'Pasien' =>$base->getLang('Pasien'),
			//end tambahan elfan lagi	
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/  

	function sub_sensus_rawatjln_new($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$is_excel = $this->get_var('is_excel', 0, 'int') == '1';

		if ($is_excel) {
      header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln.xls');
			$this->no_format_money = true;
			$tpl = $base->_get_tpl('lap_rawat_jln_new_xls.html');
		} else {
			$tpl = $base->_get_tpl('lap_rawat_jln_new.html');
		}

		$typepas = $this->get_var('typepas', -1, 'int');
		$typepoli = $this->get_var('typepoli', -1, 'int');
		$dept = $this->get_var('dept', -1, 'int');
		$pmed = $this->get_var('pmed', -1, 'int');
		$penunjang_otc = $this->get_var('penunjang_otc', 'f', 'txt') == 't';
		$religion = $this->get_var('religion', '', 'txt');	
		$doc_id = $this->get_var('doc_id', 0, 'int');
		$start = $this->get_var('tgl1', date('d-m-Y'), 'txt');	
		$end = $this->get_var('tgl2', date('d-m-Y'), 'txt');	
		$pid_user = $this->get_var('pid_user', 0, 'int');

		$tpl->defineDynamicBlock(array('row'));

		//tipe pasien OTC,OP
		$sql = "SELECT 'OP', '1' UNION ALL SELECT 'OTC','0'";
		$rs = $base->dbquery($sql);
		$cbtypepas = $rs->getMenu2('typepas', $typepas, true, 0, true, 'id="typepas" class="textbox"');

		//pilihan tipe poli ketika typepas = OP
		$sql = "SELECT 'ALL', '-1' UNION ALL
		SELECT 'UGD','4' UNION ALL
		SELECT 'POLIKLINIK','2' UNION ALL
		SELECT 'PENUNJANG MEDIS','3'";
		$rs = $base->dbquery($sql);
		$cbtypepoli = $rs->getMenu2('typepoli', $typepoli, false, false, true, 'class="textbox" id="typepoli" onchange="ch_dep(this.value);" ');

		$style2 = $style3 = 'hidden';
		if($typepoli=='2'){ 
			$style2 = 'hidden';
		}else if($typepoli=='3'){
			$style3 = 'hidden';
		}

		//pilihan departement ketika typepoli = POLIKLINIK
		//igd gak masuk atas req bu desi
		$sql = "SELECT a.name_short, a.did FROM department a 
			where a.is_del = FALSE
			and a.is_dept_list = '2' and a.did NOT IN (18)-- $addDID)
			ORDER BY name_short";
		$rs = $base->dbquery($sql);
		$cbdept = $rs->getMenu2('dept', $dept, true, 0, true, 'class="textbox"  id="dept" '.$style2);

		//pilihan ketipa typepoli = PENUNJANG MEDIS
		$sql = "SELECT a.name_short, a.did FROM department a 
			where a.is_del = FALSE
			and a.is_dept_list = '3'  
			ORDER BY name_short";
		$rs = $base->dbquery($sql);
		$cbpmed = $rs->getMenu2('pmed', $pmed, true, 0, true, 'class="textbox" id="pmed" '.$style3);

		$sql = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rs = $base->dbQuery($sql);
		$cbDok = $rs->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');

		$sql = "SELECT DISTINCT a.name_real, a.pid FROM person a INNER JOIN regpatient b ON a.pid=b.create_id";
		$rs = $base->dbQuery($sql);
		$cbUser = $rs->getMenu2('pid_user', $pid_user, true, false, 0, ' class="textbox"');

		//add cv 280115
		$id_usia = $this->get_var('id_usia');
		$sql = "SELECT '0 s/d 5 Tahun','0' UNION ALL
			SELECT '6 s/d 10 Tahun','6' UNION ALL
			SELECT '11 s/d 15 Tahun','11' UNION ALL
			SELECT '16 s/d 20 Tahun','16' UNION ALL
			SELECT '21 s/d 25 Tahun','21' UNION ALL
			SELECT '26 s/d 30 Tahun','26' UNION ALL
			SELECT '31 s/d 35 Tahun','31' UNION ALL
			SELECT '36 s/d 40 Tahun','36' UNION ALL
			SELECT '41 s/d 45 Tahun','41' UNION ALL
			SELECT '46 s/d 50 Tahun','46' UNION ALL
			SELECT '51 s/d 55 Tahun','51' UNION ALL
			SELECT '56 s/d 60 Tahun','56' UNION ALL
			SELECT '60 Tahun Keatas','60'";
		$rs = $base->dbQuery($sql);
		$cbusia = $rs->getMenu2('id_usia', $id_usia, true, false, 0, ' class="textbox"');	

		$sql = "SELECT DISTINCT(upper(religion)) ,upper(religion) FROM person WHERE pid > 1 ORDER BY upper(religion)";
		$rs = $base->dbQuery($sql);
		$cbreligion = $rs->getMenu2('religion', $religion, true, false, 0, ' class="textbox"');

		//tpl list legend
		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
			'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
			'DISXLS' => $disxls,
			'is_malam' => $is_malam,
			'DJML' => '',
			'USER' => $base->getlang('Petugas'),
			'CBUSER' => $cbUser,

			'Keterangan' => $base->getlang('Keterangan'),
			'CBRELIGION' => $cbreligion,
			'VDEPT' => $cbdept,
			'VPMED' => $cbpmed,
			'VTYPE' => $cbtypepas,
			'PIL_DEPT' => $cbtypepoli,
			'TYPEPOLI' => $typepoli,
			'cbDok' => $cbDok,
			'CBUSIA' => $cbusia, //add cv

			'CHKPO1' => $penunjang_otc ? 'checked="checked"' : '',
			'CHKPO2' => !$penunjang_otc ? 'checked="checked"' : '',
		));

		$btnSubmit	= $this->get_var('Submit','');	
		if($btnSubmit == ''){
			$tpl->assign('DTABEL', 'none');
		}else{
			$tpl->assign('DTABEL', '');
		}

		if($dept != -1) $addsql .= " and B.current_dept_nr = $dept ";
		if($doc_id != 0) $addsql .= "and B.doctor_id = $doc_id ";
		if($typepas != -1){ 
			if($typepas == 0){ 
				$addsql .= " and B.pid = 0 "; 
			}else{ 
				$addsql .= "and B.pid <> 0"; 
			}
		}

		if($typepoli=='2'){
			if($dept == ''){ 
				$addsql .= " and B.current_dept_nr=$dept "; 
			}else{ 
				$addsql .= "and B.current_dept_nr IN (SELECT a.did FROM department a 
					where a.is_del = FALSE
						and a.is_dept_list = '2' and a.did <> 18 ) "; 
			}
		}else if($typepoli=='3'){
			if($pmed != '-1'){ 
				$addsql .= " and B.current_dept_nr=$pmed "; 
			}else{ 
				$addsql .= "and B.current_dept_nr IN (SELECT a.did FROM department a 
					where a.is_del = FALSE
						and a.is_dept_list = '3') "; 
			}
		}else if($typepoli=='4'){
			$addsql .= " and B.current_dept_nr=18 ";
		}

		// Begin cv, filter usia
		//$filterUsia = "";
		if($id_usia!=''){
			$mst_usia = array(
				0 => [0, 5],
				6 => [6, 10],
				11 => [11, 15],
				16 => [16, 20],
				21 => [21, 25],
				26 => [26, 30],
				31 => [31, 35],
				36 => [36, 40],
				41 => [41, 45],
				46 => [46, 50],
				51 => [51, 55],
				56 => [56, 60],
			);

			$id_usia_fil = $mst_usia[$id_usia];
			$addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '{$id_usia_fil[0]}' AND '{$id_usia_fil[1]}'
				ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '{$id_usia_fil[0]}' AND '{$id_usia_fil[1]}' END)";
		}
		// E cv

		if (!$penunjang_otc) {
			$addsql .= " AND B.current_dept_nr NOT IN (15,16,23,27,29,57,67,81,303) AND B.pid != 0";
		}

		if($religion != '') {
			$addsql .= " AND UPPER(A.religion) = '".$religion."'";
		}

		$sqlCON_female = "COALESCE(A.sex, B.sex_bebas) <> 'm'";
		$sqlCON_male = "COALESCE(A.sex, B.sex_bebas) = 'm'";
		$sqlSELECT = "A.pid, COALESCE(A.name_real, B.nama_bebas) AS name_real, A.addr_city, A.addr_str1, A.sex, B.regpid, B.reg_date, B.is_perjanjian, B.rdid,
				B.ifirm_id, B.current_dept_nr, AA.name_real AS nama_dokter, B.referrer_dr, B.referrer_name, B.referrer_address, AE.ifirm_name,
				B.referrer_internal_dr, AC.name_real AS referrer_internal_dr_name, format_rm(A.pid) AS norm, AD.name_formal,
				AB.name_real AS nama_user, STRING_AGG(DISTINCT ic.kode, ', ') AS kode, STRING_AGG(DISTINCT ic.nama, ', ') AS nama,
				STRING_AGG(DISTINCT id.diagnosa_name, ', ') AS diagnosa, A.mobile_nr1, A.religion";
		$sql = "SELECT %s
				, (CASE WHEN $sqlCON_female THEN get_age_tera(COALESCE(A.date_birth, B.lahir_bebas)) END) AS up
				, (CASE WHEN $sqlCON_male THEN get_age_tera(COALESCE(A.date_birth, B.lahir_bebas)) END) AS ul
				, (CASE WHEN $sqlCON_female THEN 'V' END) AS pp
				, (CASE WHEN $sqlCON_male THEN 'V' END) AS pl
				, (CASE WHEN XA.peid IS NULL THEN 'V' END) AS dts
				, (CASE WHEN XA.peid IS NOT NULL THEN 'V' END) AS prj
				, (CASE WHEN COALESCE(B.rdid, 0) = 6 THEN 'V' END) AS rpol
				, (CASE WHEN COALESCE(B.rdid, 0) <> 6 AND COALESCE(B.referrer_dr, '') = 'Dalam R.S.' THEN 'V' END) AS rdrs
				, (CASE WHEN COALESCE(B.rdid, 0) <> 6 AND COALESCE(B.referrer_dr, '') <> 'Dalam R.S.' THEN 'V' END) AS rll
				, (CASE WHEN COUNT(XX.regpid) < 1 AND COALESCE(A.old_rm, '') = '' THEN format_rm(A.pid) END) AS baru
				, (CASE WHEN COUNT(XX.regpid) >= 1 OR COALESCE(A.old_rm, '') <> '' THEN format_rm(A.pid) END) AS lama
				, (CASE WHEN COUNT(XZ.icdid) < 1 THEN 'V' END) AS kb
				, (CASE WHEN COUNT(XZ.icdid) >= 1 THEN 'V' END) AS kl
			FROM regpatient B
			LEFT JOIN person A ON A.pid = B.pid AND A.pid <> 0 -- DI LEFT JOIN BIAR GAMPANG KONDISI PASIEN BEBAS NYA
			LEFT JOIN person AA ON B.doctor_id = AA.pid
			LEFT JOIN person AB ON B.create_id = AB.pid
			LEFT JOIN person AC ON B.referrer_internal_dr = AC.pid
			LEFT JOIN department AD ON B.current_dept_nr = AD.did
			LEFT JOIN insurance_firm AE ON B.ifirm_id = AE.ifirm_id
			LEFT JOIN patient_icd pi ON B.regpid = pi.regpid
			LEFT JOIN icd10 ic ON pi.icdid = ic.icdid
			LEFT JOIN icd_diagnosa id ON ic.icddid = id.icddid
			LEFT JOIN regpatient XX ON B.pid = XX.pid AND XX.regpid < B.regpid
			LEFT JOIN patient_icd XY ON XX.regpid = XY.regpid AND XY.icdid NOT IN (pi.icdid)
			LEFT JOIN icd10 XZ ON XY.icdid = XZ.icdid
			LEFT JOIN perjanjian_for_backup XA ON B.regpid = XA.regpid
			WHERE B.is_inpatient = 'f' AND DATE(B.reg_date) BETWEEN '$start' AND '$end' $addsql
			GROUP BY A.pid, (CASE WHEN B.pid = 0 THEN B.nama_bebas ELSE A.name_real END), A.addr_city, A.addr_str1, A.sex, B.regpid,
				B.reg_date, B.is_perjanjian, B.rdid, B.ifirm_id, B.current_dept_nr, AA.pid, AB.pid, B.referrer_dr, B.referrer_name, B.referrer_address,
				B.referrer_internal_dr, A.mobile_nr1, A.religion, AC.pid, AD.did, AE.ifirm_id, XA.peid
			ORDER BY B.regpid";

		$sqlTOTAL = "SELECT
				COUNT(x.baru) AS t_baru, COUNT(x.lama) AS t_lama
				, COUNT(x.pp) AS t_pp, COUNT(x.pl) AS t_pl
				, COUNT(x.up) AS t_up, COUNT(x.ul) AS t_ul
				, COUNT(x.dts) AS t_dts, COUNT(x.prj) AS t_prj
				, COUNT(x.rpol) AS t_rpol, COUNT(x.rdrs) AS t_rdrs, COUNT(x.rll) AS t_rll
				, COUNT(x.kb) AS t_kb, COUNT(x.kl) AS t_kl
			FROM (".sprintf($sql, "''").") x";
		$rs_total = $base->dbQuery($sqlTOTAL);

		$sql = sprintf($sql, $sqlSELECT);

		$p = New TeraNavbar($base, 'row');
		$maxnum = $base->kcfg['maxnum'];
		$p->show_page_num = false; // ngga ada paging

		if ($is_excel) $rs = $base->dbQuery($sql);
		else $rs = $p->Execute($sql, $maxnum, $maxnum);

		$l = "";
		$links = $p->getlinks("all","on");
		for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT', $l);

		if($rs->EOF){ 
			$tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
			$tpl->assign('DJML','none');
		}

		$no = ($this->get_var('row', 0, 'int') * $maxnum) + 1;
		$vrm_lama = $vrm_baru = $vup = $vlp = $vkb = $vkl = $vdts = $vprj = $vrpol = $vrll = $vtelp = 0;
		$vcod = $vdkpol = $vdkrw = $vdkll = $vjumpp = $vjumpl = $jpb = $jpl = 0;

		while(!$rs->EOF) {
			$is_male = $rs->fields['sex'] == 'm';
			$bl = $rs->fields['bl'];

			if ($rs->fields['mrnew'] == 'Pasien Baru') $vrm_baru += 1;
			else $vrm_lama += 1;

			$vpp = $vpl = '';
			if($rs->fields['sex'] == 'm') {
				$vpl = 'V';
			} else {
				$vpp = 'V';
			}

			$dts = $prj = '';
			if ($rs->fields['is_perjanjian']=='f') {
				$dts = 'V';
				$ket = 'Datang Sendiri';
			} else {
				$prj = 'V';
				$ket = 'Perjanjian';
			}

			$rdrs = $rpol = $rll = '';
			if($rs->fields['rdid'] == 6) {
				$rpol = 'V';
			} else if ($rs->fields['referrer_dr'] == 'Dalam R.S.') {
				$rdrs = 'V';
			} else {
				$rll = 'V';
			}

			switch($rs->fields['referrer_dr']) {
				case 'Keinginan Sendiri'	:
					$ket = $rs->fields['referrer_dr'];
					break;
				case 'Dalam R.S.'	:
					$ket = $rs->fields['referrer_dr'] . ' : ' . (($rs->fields['referrer_internal_dr']) ? $rs->fields['referrer_internal_dr_name'] : "-");
					break;
				case 'Dari Luar'	:
					$ket = $rs->fields['referrer_dr'] . ' : ' . $rs->fields['referrer_name'] . ', ' . $rs->fields['referrer_address'];
					break;
			}

			$tpl->assignDynamic('row',array(
				'no' => $no++,
				'bgc' => ($no%2==1)?'#FFFFFF':'#F5F5F5',
				'baru' => $rs->fields['baru'],
				'lama' => $rs->fields['lama'],
				'pasien' => $rs->fields['name_real'],
				'dokter' => $rs->fields['nama_dokter'],
				'valm' => $rs->fields['addr_str1'],
				'vtelp' => $rs->fields['mobile_nr1'],
				'vreligion' => $rs->fields['religion'],
				'vwil' => $rs->fields['addr_city'],
				// umur pasien
				'up' => $rs->fields['up'],
				'ul' => $rs->fields['ul'],
				// umur pasien
				// kasus baru/lama
				'kb' => $kb,
				'kl' => $kl,
				// kasus baru/lama
				'diagnosa' => $rs->fields['diagnosa'],
				'icdx' => $rs->fields['kode'],
				//end edit
				'dts' => $dts, // Datang Sendiri
				'prj' => $prj, // Perjanjian
				'rdrs' => $rs->fields['rdrs'], // Rujukan Dalam RS
				'rpol' => $rs->fields['rpol'], // Rujukan Polisi
				'rll' => $rs->fields['rll'], // Rujukan Lain-lain
				'VUSER' => $rs->fields['nama_user'],
				//koreksi yahya
				'vpp' => $rs->fields['pp'],
				'vpl' => $rs->fields['pl'],
				//end

				'VDEPT' => $rs->fields['name_formal'],
				'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? 'Pribadi' : $rs->fields['ifirm_name'],
				'ket' => $ket,
			));
			
			$tpl->parseConcatDynamic('row');                
			$rs->moveNext();
		}

		$tpl->assign(array(
			'WKT'   => $wkt,
			'jbaru' => $rs_total->fields['t_baru'],
			'jlama' => $rs_total->fields['t_lama'],
			'jup'   => $rs_total->fields['t_up'],
			'jlp'   => $rs_total->fields['t_lp'],
			'jkb'   => $rs_total->fields['t_kb'],
			'jkl'   => $rs_total->fields['t_kl'],
			'jdts'  => $rs_total->fields['t_dts'],
			'jtelp' => '',
			'jprj'  => $rs_total->fields['t_prj'],
			'jcod'  => '',
			'jrdrs' => $rs_total->fields['t_rdrs'],
			'jrpol' => $rs_total->fields['t_rpol'],
			'jrll'  => $rs_total->fields['t_rll'],
			'jdkpol'=> '',
			'jdkrw' => '',
			'jdkll' => '',
			//koreksi yahya
			'jumpp'	=> $rs_total->fields['t_up'],
			'jumpl'	=> $rs_total->fields['t_up'],
		));

		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'Sensus_Harian_Rawat_Jalan'	=> $base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=> $base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' => $base->getlang('Tampil'),
			'Departement' => $base->getlang('Poliklinik'),
			'TypePasien' => $base->getlang('Tipe Pasien'),
			'TANGGAL'	=> $base->getlang('Tanggal'),
			'Penyakit_Dalam' => $base->getlang('Penyakit Dalam'),
			'WKT'	=> $base->getlang('WKT'),
			'Nomor_Rekam_Medis'=> $base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=> $base->getlang('Nama Pasien'),
			'Nama_Dokter'=> $base->getlang('Nama Dokter'),
			'Identitas_Pasien'=> $base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=> $base->getlang('Asal Pasien'),
			'Baru'=> $base->getlang('Baru'),
			'Lama'=> $base->getlang('Lama'),
			'Umur'=> $base->getlang('Umur'),
			'Kasus'=> $base->getlang('Kasus'),
			'Diagnosa'=> $base->getlang('Diagnosa'),
			'Rujukan'=> $base->getlang('Rujukan'),
			'DEPT'=> $base->getlang('Departemen'),
			'Dokter'=> $base->getlang('Dokter'),
			'PENJAMIN'=> $base->getlang('Penjamin'),
			'Keterangan'=> $base->getlang('Keterangan'),
			'Dirujuk_Ke'=> $base->getlang('Dirujuk Ke'),	
			'ALM'=> $base->getlang('Alamat'),
			'Tutup'=> $base->getLang('Tutup'),
			'JML'=> $base->getLang('Jml'),	
			'WIL'=> $base->getLang('Wilayah'),
			//tambahan elfan lagi
			'Pasien' => $base->getLang('Pasien'),
			//end tambahan elfan lagi	
		));

		$this->tpl = $tpl;
	}
	
	function sub_sensus_rawatjln_new_old20241105($base)/*{{{*/
  	{
  		if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    	$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        
        $disxls ="";
  		if ($is_excel == 1) 
		{
            $disxls ="none";
            $tpl = $base->_get_tpl('lap_rawat_jln_new_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');

		}
		else
	    	$tpl = $base->_get_tpl('lap_rawat_jln_new.html');
  
		$is_malam = $this->get_var('is_malam','');
        $typepas=$this->get_var('typepas',-1);
        $typepoli=$this->get_var('typepoli',-1);
		$dept=$this->get_var('dept',-1);
        $pmed=$this->get_var('pmed',-1);
	$penunjang_otc = $this->get_var('penunjang_otc', 'f');
        //echo "typepas=".$typepas." typepoli=".$typepoli." dept=".$dept." pmed=".$pmed."<br/>";
	
		$religion = $this->get_var('religion');	
		$doc_id = $this->get_var('doc_id');
		
		$tpl->defineDynamicBlock('row');
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));*/
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));		
		
        //tipe pasien OTC,OP
        $sql="SELECT 'OP', '1' UNION ALL SELECT 'OTC','0'";
		$rs=$base->dbquery($sql);
		$cbtypepas=$rs->getMenu2('typepas',$typepas,true,0,true,'class="textbox"');
        
        //pilihan tipe poli ketika typepas = OP
        $sql="SELECT 'ALL', '-1' 
              UNION ALL 
              SELECT 'UGD','4' 
              UNION ALL 
              SELECT 'POLIKLINIK','2' 
              UNION ALL 
              SELECT 'PENUNJANG MEDIS','3'";
		$rs=$base->dbquery($sql);
		$cbtypepoli=$rs->getMenu2('typepoli',$typepoli,false,false,true,'class="textbox" id="typepoli" onchange="ch_dep(this.value);" ');
        
        $style2 = 'style="display:none"';
        $style3 = 'style="display:none"'; 
        if($typepoli=='2'){ 
            $style2 = 'style="display:"'; 
        }else if($typepoli=='3'){
            $style3 = 'style="display:"'; 
        }  

        #$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
		#$did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
		#$arr_userid_vct = explode(',', $userid_vct);

		#$addDID = ', '.$did_vct;
		#$addDID2 = 'AND b.current_dept_nr <> '.$did_vct;
		#if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct)) 
		#	$addDID = $addDID2 = '';

        //pilihan departement ketika typepoli = POLIKLINIK
        //igd gak masuk atas req bu desi
		$sql="SELECT a.name_short,a.did FROM department a 
                where a.is_del = FALSE
                and a.is_dept_list = '2' and a.did NOT IN (18)-- $addDID)
                ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$cbdept=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"  id="dept" '.$style2);
		
        //pilihan ketipa typepoli = PENUNJANG MEDIS
        $sql="SELECT a.name_short,a.did FROM department a 
                where a.is_del = FALSE
                and a.is_dept_list = '3'  
                ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$cbpmed=$rs->getMenu2('pmed',$pmed,true,0,true,'class="textbox" id="pmed" '.$style3);
		
		$sqlDok = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		$pid_user = $this->get_var('pid_user');
		$sqluser = "SELECT DISTINCT a.name_real, a.pid 
					FROM person a INNER JOIN regpatient b ON a.pid=b.create_id";
		$rsuser = $base->dbQuery($sqluser);
		$cbUser = $rsuser->getMenu2('pid_user', $pid_user, true, false, 0, ' class="textbox"');
	
		//add cv 280115
        $id_usia = $this->get_var('id_usia');
        $sqlusia = "SELECT '0 s/d 5 Tahun','0' 
                      UNION ALL 
                      SELECT '6 s/d 10 Tahun','6' 
                      UNION ALL 
                      SELECT '11 s/d 15 Tahun','11'
                      UNION ALL 
                      SELECT '16 s/d 20 Tahun','16'
                      UNION ALL 
                      SELECT '21 s/d 25 Tahun','21'
                      UNION ALL 
                      SELECT '26 s/d 30 Tahun','26'
                      UNION ALL 
                      SELECT '31 s/d 35 Tahun','31'
                      UNION ALL 
                      SELECT '36 s/d 40 Tahun','36'
                      UNION ALL 
                      SELECT '41 s/d 45 Tahun','41'
                      UNION ALL 
                      SELECT '46 s/d 50 Tahun','46'
                      UNION ALL 
                      SELECT '51 s/d 55 Tahun','51'
                      UNION ALL 
                      SELECT '56 s/d 60 Tahun','56'
                      UNION ALL 
                      SELECT '60 Tahun Keatas','60'";
		$rsusia = $base->dbQuery($sqlusia);
		$cbusia = $rsusia->getMenu2('id_usia', $id_usia, true, false, 0, ' class="textbox"');	
		
		$sqlreligion = "SELECT DISTINCT(upper(religion)) ,upper(religion) FROM person WHERE pid > 1 ORDER BY upper(religion)";
    $rsreligion = $base->dbQuery($sqlreligion);
    $cbreligion = $rsreligion->getMenu2('religion', $religion, true, false, 0, ' class="textbox"');

		//tpl list legend
		$tpl->assign(array(
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'DATE' 		=> $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
		'DISXLS' 	=> $disxls,
		'is_malam' 	=> $is_malam,
		'DJML'      => '',
		'USER'		=> $base->getlang('Petugas'),
		'CBUSER'	=> $cbUser,
		
		'Keterangan'=> $base->getlang('Keterangan'),
		'CBRELIGION' => $cbreligion,
        'VDEPT' 	=> $cbdept,
        'VPMED'     => $cbpmed,
		'VTYPE' 	=> $cbtypepas,
        'PIL_DEPT' 	=> $cbtypepoli,
		'cbDok'		=> $cbDok,
		'CBUSIA'    => $cbusia, //add cv

		'CHKPO1'    => $penunjang_otc == 't' ? 'checked="checked"' : '',
		'CHKPO2'    => $penunjang_otc == 'f' ? 'checked="checked"' : '',
       
		/*'D'		=> $dp->get_combo_option_date($d),
		'M'			=> $dp->get_combo_option_month_long($m),
		'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DD'		=> $dp->get_combo_option_date($dd),
		'MM'		=> $dp->get_combo_option_month_long($mm),
		'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),*/
		));

        $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		if($is_malam == 'f') 
		{
		  $tpl->assign('p', 'SELECTED');
		  $wkt = 'PAGI';
		} 
		else if($is_malam == 't') 
		{
		  $tpl->assign('s', 'SELECTED');
		  $wkt = 'SORE';
		}
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
		//	$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
		//	$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	
        if($is_malam == ''){ $addsql = ""; }else{ $addsql = " and B.is_malam='$is_malam' "; }
		if($dept == -1){ $addsql .= ""; }else{ $addsql .= " and B.current_dept_nr=$dept "; }
		if($doc_id == ''){ $addsql .= ""; }else{ $addsql .= "and B.doctor_id=$doc_id "; }
		if($typepas == -1){ 
            $addsql .= ""; 
        }elseif($typepas == '0'){ 
            //echo "<br/>OTC";
            $addsql .= " and A.pid=0 "; 
        }else{ 
            //echo "<br/>OP";
            $addsql .= "and A.pid<>0"; 
        }
        
        if($typepoli=='2'){
            //echo "<br/>poliklinik";
            if($dept == ''){ 
                //echo "<br/>poliklinik-1";
                $addsql .= " and B.current_dept_nr=$dept "; 
            }else{ 
                //echo "<br/>poliklinik-2";
                $addsql .= "and B.current_dept_nr IN (SELECT a.did FROM department a 
                                                        where a.is_del = FALSE
                                                        and a.is_dept_list = '2' and a.did <> 18 ) "; 
            }
        }else if($typepoli=='3'){
            //echo "<br/>penunjangmedis";
            if($pmed != '-1'){ 
                //echo "<br/>penunjangmedis-1";
                $addsql .= " and B.current_dept_nr=$pmed "; 
            }else{ 
               // echo "<br/>penunjangmedis-2";
                $addsql .= "and B.current_dept_nr IN (SELECT a.did FROM department a 
                                                        where a.is_del = FALSE
                                                        and a.is_dept_list = '3') "; 
            }   
        }else if($typepoli=='4'){
            //echo "<br/>UGD";
            $addsql .= " and B.current_dept_nr=18 ";
        }
        
	// Begin cv, filter usia
        //$filterUsia = "";
        if($id_usia!=''){
            if($id_usia==0){
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '0' AND '5'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '0' AND '5' END)";
            }
            if($id_usia=='6')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '6' AND '10'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '6' AND '10' END)";
            
            if($id_usia=='11')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '11' AND '15'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '11' AND '15' END)";
            
            if($id_usia=='16')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '16' AND '20'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '16' AND '20' END)";
            
            if($id_usia=='21')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '21' AND '25'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '21' AND '25' END)";
            
            if($id_usia=='26')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '26' AND '30'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '26' AND '30' END)";
            
            if($id_usia=='31')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '31' AND '35'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '31' AND '35' END)";
            
            if($id_usia=='36')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '36' AND '40'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '36' AND '40' END)";
            
            if($id_usia=='41')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '41' AND '45'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '41' AND '45' END)";
            
            if($id_usia=='46')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '46' AND '50'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '46' AND '50' END)";
            
            if($id_usia=='51')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '51' AND '55'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '51' AND '55' END)";
            
            if($id_usia=='56')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) BETWEEN '56' AND '60'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) BETWEEN '56' AND '60' END)";
            
            if($id_usia=='60')
                $addsql .= " AND (CASE WHEN B.pid <> 0 THEN (DATE_PART('year',AGE(A.date_birth))) > '60'
                                    ELSE (DATE_PART('year',AGE(B.lahir_bebas))) > '60' END)";
        }
        // E cv

	$sqlx="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama,
                  (select count(regpid) from regpatient where pid=B.pid) as bl,
				  B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
									B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr 
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			LEFT JOIN patient_icd C ON B.regpid=C.regpid
       			LEFT JOIN icd10 D ON C.icdid=D.icdid
						LEFT JOIN person AA ON B.doctor_id=AA.pid
	   		WHERE B.is_inpatient = 'f' AND date(B.reg_date) BETWEEN '".$start."' AND '".$end."' $addsql
            ORDER BY B.regpid";

	if ($penunjang_otc == 'f')
    	$addsql .= " AND B.current_dept_nr NOT IN (15,16,23,27,29,57,67,81,303) AND B.pid != 0";

	if($religion != ''){
			$addsql .= " AND UPPER(A.religion) = '".$religion."'";
	}
	//new sql by icep 14-3-12
    $sql_old = "SELECT DISTINCT x.* ,
                	(SELECT ARRAY(SELECT diagnosa_name FROM patient_icd a, icd10 b,icd_diagnosa c WHERE a.regpid=x.regpid AND a.icdid=b.icdid AND c.icddid=b.icddid)) AS diagnosa,
                    (SELECT ARRAY(SELECT kode FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS kode,
                    (SELECT ARRAY(SELECT nama FROM patient_icd a, icd10 b WHERE a.regpid=x.regpid AND a.icdid=b.icdid)) AS nama
                FROM (
                	SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real 
                				  ,A.addr_city,A.addr_str1,A.sex
                                  --, AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
				,(CASE WHEN B.pid<>0 THEN AGE(cast(cast(A.date_birth as text) as timestamp))
                                  ELSE AGE(cast(cast(B.lahir_bebas as text) as timestamp)) END) as umur
                                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, --D.kode, D.nama,
                                  (select count(regpid) from regpatient where pid=B.pid) as bl,
                				  B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
                				  B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr,
								  (CASE WHEN AB.pid=0 THEN '-' ELSE AB.name_real END) as nama_user,
                          (CASE 
  WHEN (SELECT COUNT(x.regpid) FROM regpatient x WHERE x.pid = B.pid AND x.regpid <= B.regpid ) > 1 THEN
    'Pasien Lama'
  ELSE
    'Pasien Baru'
END) as mrnew 
                			FROM person A
                       			INNER JOIN regpatient B ON A.pid=B.pid
                       			LEFT JOIN person AA ON B.doctor_id=AA.pid
								LEFT JOIN person AB ON B.create_id=AB.pid
                	   		WHERE B.is_inpatient = 'f' AND date(B.reg_date) BETWEEN '".$start."' AND '".$end."' $addsql $addDID2
                            ORDER BY B.regpid
                ) AS x ORDER BY x.regpid";

  $sql = "SELECT A.pid, (CASE WHEN B.pid = 0 THEN B.nama_bebas ELSE A.name_real END) AS name_real, A.addr_city, A.addr_str1, A.sex,
                AGE(CASE WHEN B.pid = 0 THEN B.lahir_bebas ELSE A.date_birth END) AS umur, B.regpid, B.reg_date, B.is_perjanjian, B.rdid,
                B.ifirm_id, B.current_dept_nr, AA.name_real AS nama_dokter, B.referrer_dr, B.referrer_name, B.referrer_address,
                B.referrer_internal_dr, AB.name_real AS nama_user, STRING_AGG(ic.kode, '<br />') AS kode, STRING_AGG(ic.nama, '<br />') AS nama,
                STRING_AGG(id.diagnosa_name, '<br />') AS diagnosa,
                (CASE WHEN B.pid = 0 THEN 0 ELSE (SELECT regpid FROM regpatient WHERE pid = B.pid AND reg_date < B.reg_date LIMIT 1) END) AS bl
								,A.mobile_nr1, A.religion
            FROM regpatient B
            INNER JOIN person A ON A.pid = B.pid
            LEFT JOIN person AA ON B.doctor_id = AA.pid
            LEFT JOIN person AB ON B.create_id = AB.pid
            LEFT JOIN patient_icd pi ON B.regpid = pi.regpid
            LEFT JOIN icd10 ic ON pi.icdid = ic.icdid
            LEFT JOIN icd_diagnosa id ON ic.icddid = id.icddid
            WHERE B.is_inpatient = 'f' AND DATE(B.reg_date) BETWEEN '$start' AND '$end' $addsql --$addDID2
            GROUP BY A.pid, (CASE WHEN B.pid = 0 THEN B.nama_bebas ELSE A.name_real END), A.addr_city, A.addr_str1, A.sex, umur, B.regpid,
               B.reg_date, B.is_perjanjian, B.rdid, B.ifirm_id, B.current_dept_nr, nama_dokter, B.referrer_dr, B.referrer_name, B.referrer_address,
                B.referrer_internal_dr, nama_user, A.mobile_nr1, A.religion
            ORDER BY B.regpid";

	//echo "<pre>".$sql."</pre>";
	$rs= $base->db->Execute($sql);
    /*$count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');*/
    

    if($rs->EOF){ 
      $tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
      $tpl->assign('DJML','none');
    }
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
			$vjumpp = 0; $vjumpl = 0;
	  	// pasien baru atau lama
	  $jpb = 0; $jpl = 0;
      
      while(!$rs->EOF)
      {

        //$sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        //$bl = $base->dbGetOne($sqb);
        //echo $bl."<br>"; 
        $bl    = $rs->fields['bl'];
        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          // $vrm_lama += 1;
		  //tambhana elfan 1
		  $vlama = 'V';
		  		$vbaru = '';
	  			$jpl += 1;
		// end tambahan elfan1
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          // $vrm_baru += 1;
		   //tambhana elfan 2
		   $vbaru = 'V';
		  		$vlama = '';
	  			$jpb += 1;
			// end tambahan elfan 2
        }

        if ($rs->fields['mrnew'] == 'Pasien Baru') $vrm_baru += 1;
        else $vrm_lama += 1;

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
					
					$vpp = '';
					$vpl = 'V';
					$vjumpl += 1;		
					
					
					
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
		 
		 			$vpp = 'V';
		 			$vpl = '';
					$vjumpp += 1;		
					
          $vup += 1;
        }

 /*       $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);
*/
	 $sqb ="select count(c.icdid) from patient_icd c
								 LEFT JOIN icd10 d ON c.icdid=d.icdid
								 where c.regpid in (select a.regpid from regpatient a
			left join person b on (b.pid=a.pid)
			where a.pid=".$rs->fields['pid']." and a.regpid<=".$rs->fields['regpid'].")
			and d.icddid=d.icddid
			group by c.icdid";
$pi = $base->dbGetOne($sqb);


        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = $rdrs = '';
          $vrpol += 1;
        } 
		else 
		{
			if ($rs->fields['referrer_dr'] == 'Dalam R.S.') {
				$rdrs = 'V';
				$rll = $rpol = '';
				$vrdrs += 1;
			} else {
				$rpol = $rdrs = '';
		        $rll = 'V';
		        $vrll += 1;
			}
        }
        
		$icdid2=$rs->fields['icdid'];
        //echo "icdid:".$icdid2;
		if($icdid2!='')
		{
			$sqname2="SELECT A.nama AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
			
			$sqkode2="SELECT A.kode AS kode FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_kode=$base->dbGetOne($sqkode2);
		}
		else
		{
			$rs_kode='';
			$rs_name='';
		}	
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		switch($rs->fields['referrer_dr']) {
			case 'Keinginan Sendiri'	:
					$ket = $rs->fields['referrer_dr'];
					break;
			case 'Dalam R.S.'	:
					$ket = $rs->fields['referrer_dr'] . ' : ' . (($rs->fields['referrer_internal_dr']) ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : "-");
					break;
			case 'Dari Luar'	:
					$ket = $rs->fields['referrer_dr'] . ' : ' . $rs->fields['referrer_name'] . '<br>' . $rs->fields['referrer_address'];
					break;
		}
		$diagnosa  =  str_replace('"',"",str_replace("}","",str_replace("{","",str_replace(',',",<br/>",$rs->fields['diagnosa']))));
        $kode      =  str_replace('"',"",str_replace("}","",str_replace("{","",str_replace(',',",<br/>",$rs->fields['kode']))));
        $nama      =  str_replace('"',"",str_replace("}","",str_replace("{","",str_replace(',',",<br/>",$rs->fields['nama']))));
        $tpl->assignDynamic('row',array(
		'no'        => $no++,
		'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
    //'baru'      => $baru,
//'lama'      => $lama,
'baru'      => $rs->fields['mrnew']=='Pasien Baru' ? $this->get_medical_record_id($rs->fields['pid']) : '',
'lama'      => $rs->fields['mrnew']=='Pasien Lama' ? $this->get_medical_record_id($rs->fields['pid']) : '',                 
		'pasien'    => $rs->fields['name_real'],
		'dokter'    => $rs->fields['nama_dokter'],
		'valm'	  => $rs->fields['addr_str1'],
		'vtelp'  => $rs->fields['mobile_nr1'],
		'vreligion' => $rs->fields['religion'],
		'vwil'	  => $rs->fields['addr_city'],
		'up'        => $up,
		'lp'        => $lp,
		'kb'        => $kb,
		'kl'        => $kl,
		//edit by icep
		//'diagnosa'  => $rs_name,
		//'icdx'      => $rs_kode,
		'diagnosa'  => $nama,
		'icdx'      => $kode,
		//end edit
		'dts'       => $dts,
		'prj'       => $prj,
		'rdrs'      => $rdrs,
		'rpol'      => $rpol,
		'rll'       => $rll,
		'VUSER' => $rs->fields['nama_user'],
		//koreksi yahya
		'vpp'     => $vpp,
		'vpl'     => $vpl,
		//end
		//tembahna elfan 3
		/*'VBARU'     => $vbaru,
		'VLAMA'     => $vlama,*/
		// end tambahan elfan3
		
		'VDEPT'     => ($rs->fields['current_dept_nr']=='')? '':$base->dbgetone("SELECT name_short FROM department WHERE did = ".$rs->fields['current_dept_nr']),
		'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? $rs->fields['name_real'] : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
		'ket'       => $ket,
		));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrdrs' => $vrdrs,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
				//koreksi yahya
				'jumpp'	=> $vjumpp,
			  'jumpl'	=> $vjumpl,
			  //tambahan elfan baru
			  /*'jpb'	=> $jpb,
			  'jpl'	=> $jpl,*/
			  //end tambahan elfan baru
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' =>$base->getlang('Tampil'),
			'Departement' =>$base->getlang('Poliklinik'),
			'TypePasien' =>$base->getlang('Tipe Pasien'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'DEPT'=>$base->getlang('Departemen'),
			'Dokter'=>$base->getlang('Dokter'),
			'PENJAMIN'=>$base->getlang('Penjamin'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
			//tambahan elfan lagi
			'Pasien' =>$base->getLang('Pasien'),
			//end tambahan elfan lagi	
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/ 
	
   	function sub_sensus_rawatjln_new_old($base)/*{{{*/
  	{
    	$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        
        $disxls ="";
  		if ($is_excel == 1) 
		{
            $disxls ="none";
            $tpl = $base->_get_tpl('lap_rawat_jln_new_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');

		}
		else
	    	$tpl = $base->_get_tpl('lap_rawat_jln_new.html');
  
		$is_malam = $this->get_var('is_malam','');
		$dept=$this->get_var('dept',-1);
		$type=$this->get_var('type',-1);
		$doc_id = $this->get_var('doc_id');
		$user_id = $this->get_var('user_id');
		
		$tpl->defineDynamicBlock('row');
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));*/
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));		
		/*
		$sqlxxxxx="SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
        */
        //new by icep 250412
        $sql = "SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
        is_del = FALSE AND is_inactive = FALSE ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
				$sql="SELECT 'OP', '1'
							UNION ALL
							SELECT 'OTC','0'";
		$rs=$base->dbquery($sql);
		$type2=$rs->getMenu2('type',$type,true,0,true,'class="textbox"');

		
		
		
		$sqlDok = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		
		$sqluser = "SELECT name_real, pid FROM person WHERE is_nurse is false AND is_doctor is false AND is_emp is true AND is_doc_tamu is false ORDER BY UPPER(name_real)";
		$rsuser = $base->dbQuery($sqluser);
		$cbuser = $rsuser->getMenu2('user_id', $user_id, true, false, 0, ' class="textbox"');
		
        //tpl list legend
        $tpl->assign(array(
        'Keterangan' => $base->getlang('Keterangan'),
		'USER' => $base->getlang('User'),
        'tgl2' => $end,
        'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
        'DISXLS' => $disxls,
        'is_malam' => $is_malam,
				'VDEPT' => $dept2,
				'VTYPE' => $type2,
				'cbDok'		=> $cbDok,
				'CBUSER'		=> $cbuser,
        'DJML'      => '',
		));
        
        
		$tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
            'DISXLS' => $disxls,
            'is_malam' => $is_malam,
            'DJML'      => '',
			/*'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),*/
				));
	   
        $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		if($is_malam == 'f') 
		{
		  $tpl->assign('p', 'SELECTED');
		  $wkt = 'PAGI';
		} 
		else if($is_malam == 't') 
		{
		  $tpl->assign('s', 'SELECTED');
		  $wkt = 'SORE';
		}
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
		//	$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
		//	$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	
    if($is_malam == ''){ $addsql = ""; }else{ $addsql = "and B.is_malam='$is_malam'"; }
		if($dept == -1){ $addsql .= ""; }else{ $addsql .= "and B.current_dept_nr=$dept"; }
		if($doc_id == ''){ $addsql .= ""; }else{ $addsql .= "and B.doctor_id=$doc_id"; }
		if($user_id == ''){ $addsql .= ""; }else{ $addsql .= "and B.create_id=$user_id"; }
		if($type == -1){ $addsql .= ""; }elseif($type == '0'){ $addsql .= "and A.pid=0"; }else{ $addsql .= "and A.pid<>0"; }
   
	$sql="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, D.icddid,C.icdid,A.addr_city,
	(CASE WHEN A.pid=0 THEN B.alamat_bebas ELSE A.addr_str1 END)AS addr_str1,(case when A.pid=0 then B.sex_bebas else A.SEX END) as sex
                  , AGE(cast(cast((CASE WHEN A.pid=0 THEN B.lahir_bebas ELSE A.date_birth END) as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama,
                  (select count(regpid) from regpatient where pid=B.pid) as bl,
				  B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
									B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr ,
									(select a.name_real FROM person a WHERE a.pid=B.create_id ) AS name_user
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			LEFT JOIN patient_icd C ON B.regpid=C.regpid
       			LEFT JOIN icd10 D ON C.icdid=D.icdid
						LEFT JOIN person AA ON B.doctor_id=AA.pid
	   		WHERE B.is_inpatient = 'f' AND date(B.reg_date) BETWEEN '".$start."' AND '".$end."' $addsql
            ORDER BY B.regpid";
	
	//echo "<pre>".$sql."</pre>";
	$rs= $base->db->Execute($sql);
    /*$count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');*/
    

    if($rs->EOF){ 
      $tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
      $tpl->assign('DJML','none');
    }
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
			$vjumpp = 0; $vjumpl = 0;
	  	// pasien baru atau lama
	  $jpb = 0; $jpl = 0;
      
      while(!$rs->EOF)
      {

        //$sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        //$bl = $base->dbGetOne($sqb);
        //echo $bl."<br>"; 
        $bl    = $rs->fields['bl'];
        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
		  //tambhana elfan 1
		  $vlama = 'V';
		  		$vbaru = '';
	  			$jpl += 1;
		// end tambahan elfan1
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
		   //tambhana elfan 2
		   $vbaru = 'V';
		  		$vlama = '';
	  			$jpb += 1;
			// end tambahan elfan 2
        }

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
					
					$vpp = '';
					$vpl = 'V';
					$vjumpl += 1;		
					
					
					
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
		 
		 			$vpp = 'V';
		 			$vpl = '';
					$vjumpp += 1;		
					
          $vup += 1;
        }

 /*       $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);
*/
	 $sqb ="select count(c.icdid) from patient_icd c
								 LEFT JOIN icd10 d ON c.icdid=d.icdid
								 where c.regpid in (select a.regpid from regpatient a
			left join person b on (b.pid=a.pid)
			where a.pid=".$rs->fields['pid']." and a.regpid<=".$rs->fields['regpid'].")
			and d.icddid=d.icddid
			group by c.icdid";
$pi = $base->dbGetOne($sqb);
//echo "<pre>$sqb</pre>";


        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } 
		else 
		{
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT A.nama AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
			
			$sqkode2="SELECT A.kode AS kode FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_kode=$base->dbGetOne($sqkode2);
		}
		else
		{
			$rs_kode='';
			$rs_name='';
		}
		
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
				switch($rs->fields['referrer_dr']) {
					case 'Keinginan Sendiri'	:
							$ket = $rs->fields['referrer_dr'];
							break;
					case 'Dalam R.S.'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . (($rs->fields['referrer_internal_dr']) ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : "-");
							break;
					case 'Dari Luar'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . $rs->fields['referrer_name'] . '<br>' . $rs->fields['referrer_address'];
							break;
				}
		
        $tpl->assignDynamic('row',array(
								'no'        => $no++,
								'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
								'baru'      => $baru,
								'lama'      => $lama,
								'pasien'    => $rs->fields['name_real'],
								'dokter'    => $rs->fields['nama_dokter'],
								'valm'	  => $rs->fields['addr_str1'],
								'vwil'	  => $rs->fields['addr_city'],
								'VUSER'	  => $rs->fields['name_user'],
								'up'        => $up,
								'lp'        => $lp,
								'kb'        => $kb,
								'kl'        => $kl,
								'diagnosa'  => $rs_name,
								'icdx'      => $rs_kode,
								'dts'       => $dts,
								'prj'       => $prj,
								'rpol'      => $rpol,
								'rll'       => $rll,
								//koreksi yahya
								'vpp'     => $vpp,
								'vpl'     => $vpl,
								//end
								//tembahna elfan 3
								/*'VBARU'     => $vbaru,
								'VLAMA'     => $vlama,*/
								// end tambahan elfan3
								
								'VDEPT'     => ($rs->fields['current_dept_nr']=='')? '':$base->dbgetone("SELECT name_short FROM department WHERE did = ".$rs->fields['current_dept_nr']),
								'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? $rs->fields['name_real'] : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
								'ket'       => $ket,
				));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
				//koreksi yahya
				'jumpp'	=> $vjumpp,
			  'jumpl'	=> $vjumpl,
			  //tambahan elfan baru
			  /*'jpb'	=> $jpb,
			  'jpl'	=> $jpl,*/
			  //end tambahan elfan baru
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' =>$base->getlang('Tampil'),
			'Departement' =>$base->getlang('Poli'),
			'TypePasien' =>$base->getlang('Type Pasien'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'DEPT'=>$base->getlang('Departemen'),
			'Dokter'=>$base->getlang('Dokter'),
			'PENJAMIN'=>$base->getlang('Penjamin'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
			//tambahan elfan lagi
			'Pasien' =>$base->getLang('Pasien'),
			//end tambahan elfan lagi	
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/ 
   	function sub_sensus_rawatjln_new____OLD($base)/*{{{*/
  	{
    	$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        
        $disxls ="";
  		if ($is_excel == 1) 
		{
            $disxls ="none";
            $tpl = $base->_get_tpl('lap_rawat_jln_new_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');

		}
		else
	    	$tpl = $base->_get_tpl('lap_rawat_jln_new.html');
  
		$is_malam = $this->get_var('is_malam','');
		$dept=$this->get_var('dept',-1);
		$doc_id = $this->get_var('doc_id');
		$type=$this->get_var('type',-1);
		
		$tpl->defineDynamicBlock('row');
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));*/
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));		
		
		$sql="SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
		
		
		$sql="SELECT 'OP', '1'
							UNION ALL
							SELECT 'OTC','0'";
		$rs=$base->dbquery($sql);
		$type2=$rs->getMenu2('type',$type,true,0,true,'class="textbox"');			
	
		$sqlDok = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		
        //tpl list legend
        $tpl->assign(array(
        'Keterangan' => $base->getlang('Keterangan'),
        'tgl2' => $end,
        'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
        'DISXLS' => $disxls,
        'is_malam' => $is_malam,
				'VDEPT' => $dept2,
				'cbDok'		=> $cbDok,
        'DJML'      => '',
		));
        
        
		$tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
            'DISXLS' => $disxls,
            'is_malam' => $is_malam,
	    'VTYPE' => $type2,
            'DJML'      => '',
			/*'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),*/
				));
	   
        $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		if($is_malam == 'f') 
		{
		  $tpl->assign('p', 'SELECTED');
		  $wkt = 'PAGI';
		} 
		else if($is_malam == 't') 
		{
		  $tpl->assign('s', 'SELECTED');
		  $wkt = 'SORE';
		}
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
		//	$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
		//	$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	
    if($is_malam == ''){ $addsql = ""; }else{ $addsql = "and B.is_malam='$is_malam'"; }
		if($dept == -1){ $addsql .= ""; }else{ $addsql .= "and B.current_dept_nr=$dept"; }
		if($doc_id == ''){ $addsql .= ""; }else{ $addsql .= "and B.doctor_id=$doc_id"; }
    if($type == -1){ $addsql .= ""; }elseif($type == '0'){ $addsql .= "and A.pid=0"; }else{ $addsql .= "and A.pid<>0"; }
   
	$sql="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama,
                  (select count(regpid) from regpatient where pid=B.pid) as bl,
			B.ifirm_id, B.current_dept_nr, (CASE WHEN AA.pid=0 THEN '-' ELSE AA.name_real END) as nama_dokter,
			B.referrer_dr, B.referrer_name, B.referrer_address, B.referrer_internal_dr 
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			LEFT JOIN patient_icd C ON B.regpid=C.regpid
       			LEFT JOIN icd10 D ON C.icdid=D.icdid
						LEFT JOIN person AA ON B.doctor_id=AA.pid
	   		WHERE B.is_inpatient = 'f' AND date(B.reg_date) BETWEEN '".$start."' AND '".$end."' $addsql
            ORDER BY B.regpid";
	
	//echo "<pre>".$sql."</pre>";
	$rs= $base->db->Execute($sql);
    /*$count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');*/
    

    if($rs->EOF){ 
      $tpl->assign('row','<tr><td colspan=25>'.$base->getLang('Data Tidak Ada').'</td></tr>');
      $tpl->assign('DJML','none');
    }
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
	  	// pasien baru atau lama
	  $jpb = 0; $jpl = 0;
      
      while(!$rs->EOF)
      {

        //$sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        //$bl = $base->dbGetOne($sqb);
        //echo $bl."<br>"; 
        $bl    = $rs->fields['bl'];
        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
		  //tambhana elfan 1
		  $vlama = 'V';
		  		$vbaru = '';
	  			$jpl += 1;
		// end tambahan elfan1
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
		   //tambhana elfan 2
		   $vbaru = 'V';
		  		$vlama = '';
	  			$jpb += 1;
			// end tambahan elfan 2
        }

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
          $vup += 1;
        }

 /*       $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);
*/
	 $sqb ="select count(c.icdid) from patient_icd c
								 LEFT JOIN icd10 d ON c.icdid=d.icdid
								 where c.regpid in (select a.regpid from regpatient a
			left join person b on (b.pid=a.pid)
			where a.pid=".$rs->fields['pid']." and a.regpid<=".$rs->fields['regpid'].")
			and d.icddid=d.icddid
			group by c.icdid";
$pi = $base->dbGetOne($sqb);


        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } 
		else 
		{
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT A.nama AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
			
			$sqkode2="SELECT A.kode AS kode FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_kode=$base->dbGetOne($sqkode2);
		}
		else
		{
			$rs_kode='';
			$rs_name='';
		}
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	

		switch($rs->fields['referrer_dr']) {
					case 'Keinginan Sendiri'	:
							$ket = $rs->fields['referrer_dr'];
							break;
					case 'Dalam R.S.'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . (($rs->fields['referrer_internal_dr']) ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : "-");
							break;
					case 'Dari Luar'	:
							$ket = $rs->fields['referrer_dr'] . ' : ' . $rs->fields['referrer_name'] . '<br>' . $rs->fields['referrer_address'];
							break;
				}
		
		
        $tpl->assignDynamic('row',array(
		  'no'        => $no++,
		  'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
		  'baru'      => $baru,
		  'lama'      => $lama,
		  'pasien'    => $rs->fields['name_real'],
			'dokter'    => $rs->fields['nama_dokter'],
		  'valm'	  => $rs->fields['addr_str1'],
		  'vwil'	  => $rs->fields['addr_city'],
		  'up'        => $up,
		  'lp'        => $lp,
		  'kb'        => $kb,
		  'kl'        => $kl,
		  'diagnosa'  => $rs_name,
		  'icdx'      => $rs_kode,
		  'dts'       => $dts,
		  'prj'       => $prj,
		  'rpol'      => $rpol,
		  'rll'       => $rll,
		  //tembahna elfan 3
		  'VBARU'     => $vbaru,
          'VLAMA'     => $vlama,
		  // end tambahan elfan3
		  
		  'VDEPT'     => ($rs->fields['current_dept_nr']=='')? '':$base->dbgetone("SELECT name_short FROM department WHERE did = ".$rs->fields['current_dept_nr']),
		  'VPENJAMIN' => ($rs->fields['ifirm_id']=='')? $rs->fields['name_real'] : $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']),
		  'ket'       => $ket,
		));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
			  //tambahan elfan baru
			  'jpb'	=> $jpb,
			  'jpl'	=> $jpl,
			  //end tambahan elfan baru
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('Sensus Harian Pasien Rawat Jalan'),
			'Tampil' =>$base->getlang('Tampil'),
			'Departement' =>$base->getlang('Poli'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'TypePasien' =>$base->getlang('Type Pasien'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'DEPT'=>$base->getlang('Departemen'),
			'Dokter'=>$base->getlang('Dokter'),
			'PENJAMIN'=>$base->getlang('Penjamin'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
			//tambahan elfan lagi
			'Pasien' =>$base->getLang('Pasien'),
			//end tambahan elfan lagi	
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/
	
	//function sub_sensus_rawatjln_new($base)/*{{{*/
  	/*{
    	$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
  		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_rawat_jln_new_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
	    	$tpl = $base->_get_tpl('lap_rawat_jln_new.html');
    
	
		$is_malam = $this->get_var('is_malam','f');
		$tpl->defineDynamicBlock('row');
		
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
							
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
			
			
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
		
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($d),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
				));
	
	
		if($is_malam == 'f') 
		{
		  $tpl->assign('p', 'SELECTED');
		  $wkt = 'PAGI';
		} 
		else 
		{
		  $tpl->assign('s', 'SELECTED');
		  $wkt = 'SORE';
		}
	
	
		// ========================= BEGIN CONVERT TO EXCEL ========================== //
	
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_rawat_jalan_new";
			$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
		  }
		  else
		  {
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		  }
		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  $link_excel .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		   
		  $save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
							 ';
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
   
	$sql="SELECT A.pid, (CASE WHEN A.pid=0 THEN B.nama_bebas ELSE A.name_real END) as name_real, D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama 
			FROM person A
       			INNER JOIN regpatient B ON A.pid=B.pid
       			LEFT JOIN patient_icd C ON B.regpid=C.regpid
       			LEFT JOIN icd10 D ON C.icdid=D.icdid
	   				WHERE date(B.reg_date) BETWEEN '".$start."' AND '".$end."'	and B.is_malam='$is_malam'";
	
	//echo $sql;
	$rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else
      $tpl->assign('PREVNEXT','');
    

    if($rs->EOF) 
      $tpl->assign('row','');
    else 
	{
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
      
      while(!$rs->EOF)
      {

        $sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        $bl = $base->dbGetOne($sqb);

        if($bl > 1) 
		{
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
        } 
		else 
		{
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
        }

        if($rs->fields['sex'] == 'm') 
		{
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
		  $vlp += 1;
        } 
		else 
		{
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
          $vup += 1;
        }

        $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);

        if($pi > 1) 
		{
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } 
		else 
		{
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') 
		{
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        }
		else 
		{
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) 
		{
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } 
		else 
		{
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
		}
		else
			$rs_name='-';
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		
        $tpl->assignDynamic('row',array(
              'no'        => $no++,
              'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'baru'      => $baru,
              'lama'      => $lama,
              'pasien'    => $rs->fields['name_real'],
			  'valm'	  => $rs->fields['addr_str1'],
			  'vwil'	  => $rs->fields['addr_city'],
              'up'        => $up,
              'lp'        => $lp,
              'kb'        => $kb,
              'kl'        => $kl,
              'diagnosa'  => $rs_name2,
              'icdx'      => $rs_name,
              'dts'       => $dts,
              'telp'      => '', // ?
              'prj'       => $prj,
              'cod'       => '', // ?
              'rpol'      => $rpol,
              'rll'       => $rll,
              'ket'       => $ket,
              'dkpol'     => '', // ?
              'dkrw'      => '', // ?
              'dkll'      => '', // ?
              'dkket'     => '', // ?
              ));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
		$tpl->assign(array(
			  'WKT'   => $wkt,
			  'jbaru' => $vrm_baru,
			  'jlama' => $vrm_lama,
			  'jup'   => $vup,
			  'jlp'   => $vlp,
			  'jkb'   => $vkb,
			  'jkl'   => $vkl,
			  'jdts'  => $vdts,
			  'jtelp' => $vtelp,
			  'jprj'  => $vprj,
			  'jcod'  => $vcod,
			  'jrpol' => $vrpol,
			  'jrll'  => $vrll,
			  'jdkpol'=> $vdkpol,
			  'jdkrw' => $vdkrw,
			  'jdkll' => $vdkll,
			  ));


        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'	=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Rawat Jalan'),
			'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('SENSUS HARIAN RAWAT JALAN'),
			'Tampil' =>$base->getlang('Tampil'),
			'TANGGAL'	=>$base->getlang('Tanggal'),
			'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
			'WKT'	=>$base->getlang('WKT'),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
			'Asal_Pasien'=>$base->getlang('Asal Pasien'),
			'Baru'=>$base->getlang('Baru'),
			'Lama'=>$base->getlang('Lama'),
			'Umur'=>$base->getlang('Umur'),
			'Kasus'=>$base->getlang('Kasus'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
			'ALM'=>$base->getlang('Alamat'),
			'Tutup'=>$base->getLang('Tutup'),
			'JML'=>$base->getLang('Jml'),	
			'WIL'=>$base->getLang('Wilayah'),
				
				));
		
    	$this->tpl = $tpl;
  
  	}/*}}}*/

     function sub_laporan_poliklinik_new ($base) /*{{{*/
    {
       	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

       	$tpl = $base->_get_tpl('laporan_poliklinik_new.html');

       	$print = $this->get_var('print');
        $is_excel = $this->get_var('is_excel');

        if ($print == 1)
            $tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');
        else if($print == 2)
           	$tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');
        else if ($is_excel == 't')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_poliklinik_new.xls');
            $tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        }

        $dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$dept = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
        $tgl = ($this->get_var('mydate') ? $this->get_var('mydate') : date('d-m-Y'));
        $tgl2 = ($this->get_var('mydate2') ? $this->get_var('mydate2') : date('d-m-Y'));
		$jamin = $this->get_var('jamin');
		$status_pasien = $this->get_var('status_pasien');
    $jenis_pasien = $this->get_var('jenis_pasien');
		$status_keluar = $this->get_var('status_keluar');

		#$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
		#$did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
		#$arr_userid_vct = explode(',', $userid_vct);

		#$addDID = ', '.$did_vct;
		#if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct))
		#	$addDID = '';

		#$config_did = '326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 81, 57, 15, 16, 17, 67, 5 '.$addDID;
		$config_did = '326, 324, 303, 29,  325, 317, 322, 311, 54, 304, 18, 81, 57, 15, 16, 67, 5';

		$addSQL = "";
		if ($dept)
			$addSQL .= " AND a.current_dept_nr = ".$dept;

		if ($doc_id)
			$addSQL .= " AND a.doctor_id = ".$doc_id;

		if ($jamin != '') {
			if ($jamin == -1)
				$addSQL .= " AND COALESCE(a.ifirm_id, 0) = 0";
			else
				$addSQL .= " AND a.ifirm_id = ".$jamin;
		}


		if($status_keluar != ''){
			$addSQL .= " AND a.reg_status = '".$status_keluar."' ";
		}

/*
		if ($status_pasien == 1)
			$addSQL .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml <= 1)";
		elseif ($status_pasien == 2)
			$addSQL .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml > 1)";
*/
		/*
		$addSqlSubQuery = '';
		if ($status_pasien == 1)
			$addSqlSubQuery .= " AND x.status_pasien = 'Pasien Baru'";
		elseif ($status_pasien == 2)
			$addSqlSubQuery .=  " AND x.status_pasien = 'Pasien Lama'";
		*/
		$addHAVING = '';
		if ($status_pasien == 1)
			$addHAVING .= " AND COUNT(aa.regpid) < 1 AND COALESCE(b.old_rm, '') = ''";
		elseif ($status_pasien == 2)
			$addHAVING .=  " AND (count(aa.regpid) >= 1 OR COALESCE(b.old_rm, '') <> '')";

    if ($jenis_pasien == 1) $addSQL .= " AND a.pid = 0";
    elseif ($jenis_pasien == 2) $addSQL .= " AND a.pid <> 0";

		$sql = "SELECT AGE(b.date_birth) AS umur, a.no_reg,a.kode_reg, a.doctor_id, b.addr_str1, DATE(a.reg_date) AS reg_date,
				a.regpid, a.pid, (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END) AS alamat_pasien,
				a.current_dept_nr, a.ifirm_id, (CASE WHEN a.ifirm_id IS NOT NULL THEN d.ifirm_name ELSE 'UMUM' END) AS penjamin,
				(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
				(CASE WHEN b.sex = 'm' THEN 'L' ELSE 'P' END) AS jk, c.name_formal, c.did, a.referrer_dr,
				g.name_real AS petugas, h.name_real AS namadokter, b.email,
				COALESCE(b.ph_code, '') || '-' || COALESCE(b.ph_nr1, '') || ' / ' || COALESCE(b.mobile_nr1, '') AS phone_nr,
				(CASE
					WHEN COUNT(aa.regpid) < 1 AND COALESCE(b.old_rm, '') = '' THEN 'Pasien Baru'
					ELSE 'Pasien Lama'
				END) AS status_pasien,
				a.is_discharged,a.reg_status
				, b.religion
				, b.suku
				, f.pendidikan
				, e.type_name
			FROM regpatient a
			LEFT JOIN regpatient aa ON a.pid = aa.pid AND aa.reg_date < a.reg_date
			LEFT JOIN person b ON a.pid = b.pid
			LEFT JOIN department c ON a.current_dept_nr = c.did
			LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
			LEFT JOIN firm_type e ON d.ftid = e.ftid
			LEFT JOIN pendidikan f ON b.kd_last_education = f.id_pendidikan
			LEFT JOIN person g ON a.create_id = g.pid
			LEFT JOIN person h ON a.doctor_id = h.pid
			WHERE DATE(a.reg_date) BETWEEN '$tgl' AND '$tgl2' -- AND a.pid <> 0
				AND c.did NOT IN ($config_did) $addSQL
			GROUP BY a.regpid, b.pid, c.did, d.ifirm_id, e.ftid, f.id_pendidikan, g.pid, h.pid
			HAVING 1=1
				$addHAVING
			ORDER BY c.name_formal, namadokter, a.reg_date";
		// $sql = "SELECT x.* FROM ($sql) x WHERE 1=1 $addSqlSubQuery ORDER BY x.name_formal, x.namadokter, x.reg_date";
		// echo "<pre>$sql</pre>";
		$rs = $base->dbquery($sql);

        if ($rs->EOF)
        	$tpl->assign('row', '');
        else {
	        $poli = $tr_poli = $tr_sub_poli = $dokter = $tr_dokter = $tr_sub_dokter = "";
	        $noo = $noo2 = $jml_per_dokter = $total_inacbg = $total_acuan = $total_fee_dokter = 0;
	        while (!$rs->EOF)
	        {
	        	$umur = str_replace('mons', 'bln', str_replace('days', 'hr', str_replace('years', 'thn', str_replace('17:00', '', $rs->fields['umur']))));

	        	$colspan_new=5;

		            	if($this->get_var('bpjs')=='t')$colspan_new=8;


	        	if ($poli != $rs->fields['name_formal']) {
	        		if ($print == 2)
			            $tr_poli = "<tr><td colspan='".$colspan_new."' style='background-color:#B7B7B7' height='30px'><strong class='table-content'>".$rs->fields['name_formal']."</strong></td></tr>";
			        else
			            $tr_poli = "<tr><td colspan='20' style='background-color:#B7B7B7' height='30px'><strong class='table-content'>".$rs->fields['name_formal']."</strong></td></tr>";

			        if ($noo > 0) {
		            	if ($print == 2)
			                $tr_sub_poli = "<tr>
			            						<td colspan='".$colspan_new."' style='border-top:#000 solid 2px; padding-top=0' align='right'>
			            							<strong class='table-content'>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
			            						</td>
			            					</tr>";
			            else
			                $tr_sub_poli = "<tr>
										<td colspan='20' style='border-top:#000 solid 2px; padding-top=0' align='right'>
			            							<strong class='table-content'>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
			            						</td>
			            					</tr>";
		            } else {
		            	$tr_sub_poli = "";
		            }

		            $noo++;
		            $nama_poli = $rs->fields['name_formal'];
		            $jml_per_poli = 0;
	        	} else {
	        		$tr_poli = $tr_sub_poli = "";
	        	}

	        	if ($dokter != $rs->fields['name_formal'].$rs->fields['namadokter']) {
	        		if ($print == 2)
		                $tr_dokter = "<tr><td colspan='".$colspan_new."' class='label'><b class='table-content'>".$rs->fields['namadokter']."</b></td></tr>";
		            else
		                $tr_dokter = "<tr><td colspan='20' class='label'><b class='table-content'>".$rs->fields['namadokter']."</b></td></tr>";

		            if ($noo2 > 0) {
		            	
		            	$tr_sub_bpjs = '';
		            	if($this->get_var('bpjs')=='t')
		            	{
		            		$tr_sub_bpjs = "<tr>
		            						<td colspan='5' align=right><b class='table-content'>SUBTOTAL</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_inacbg)."</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_acuan)."</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_fee_dokter)."</b></td>
		            						</tr>";
		            	}


		            	if ($print == 2)
			                $tr_sub_dokter = $tr_sub_bpjs."<tr>
				            						<td colspan='".$colspan_new."' style='border-top:#000 solid 2px; padding-top=0' align='right'>
				            							<strong class='table-content'>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
				            						</td>
			            						</tr>";
			            else
			                $tr_sub_dokter = "<tr>
				            						<td colspan='20' style='border-top:#000 solid 2px; padding-top=0' align='right'>
				            							<strong class='table-content'>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
				            						</td>
			            						</tr>";
		            } else {
		            	$tr_sub_dokter = "";
		            }

		            $no = 1;
		            $noo2++;
		            $nama_dokter = strtoupper($rs->fields['namadokter']);
		            $jml_per_dokter = 0;
		            $total_inacbg = 0;
		            $total_fee_dokter = 0;
		            $total_acuan = 0;
	        	} else {
	        		$tr_dokter = $tr_sub_dokter = "";
	        		$no++;
	        	}


	        	# S : FILL DATA FOR JASMED BPJS 

	        	$isi_bpjs = '';

	        	if($this->get_var('bpjs') == 't')
	        	{	
	        		$ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
   					$arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);
   					//$this->myprint_r($arr_ifirm_jaspel_bpjs);
   					$cek_ini_ifirm_bpjs = $this->_is_array_list($arr_ifirm_jaspel_bpjs,$rs->fields['ifirm_id']);
   					if($cek_ini_ifirm_bpjs == 1)
   					{
   						$bpjs_value = $this->get_nilai_bpjs($base,$rs->fields['regpid']);
   					}
   					//echo $cek_ini_ifirm_bpjs;
	        		//if($rs->fields['ifirm_id']) IN ($ifirm_jaspel_bpjs) THEN COALESCE(fn_bpjs_total_inacbg(a.regpid, a.bpid), 0) ELSE 0 END)
   					//echo "<br><br><br><br><br><br><br><br><br>".$bpjs_value['inacbg'];
	        		$isi_bpjs = '<td align=right class="table-content">'.$this->format_money($base,$bpjs_value['inacbg']);
	        		$isi_bpjs .= '<td align=right class="table-content">'.$this->format_money($base,($bpjs_value['inacbg'] > 0 ? 201800 : 0));
	        		$isi_bpjs .= '<td align=right class="table-content">'.$this->format_money($base,$bpjs_value['real_fee_dokter']);

	        		$totbpjs += $bpjs_value['inacbg'];
	        		$totacuan+=($bpjs_value['inacbg'] > 0 ? 201800 : 0);
	        		$totfee  += $bpjs_value['real_fee_dokter'];


	        		$sub_bpjs = "<td align=right class='table-content'>".$this->format_money($base,$totbpjs)."</td>";
	        		$sub_bpjs .= "<td align=right class='table-content'>".$this->format_money($base,$totacuan)."</td>";
	        		$sub_bpjs .= "<td align=right class='table-content'>".$this->format_money($base,$totfee)."</td>";
	        		//echo "<br><br><br><br><br><br><br><br>".$totbpjs;
	        	}

			# E : FILL DATA FOR JASMED BPJS
			if($rs->fields['is_discharged'] != 't'){
				$pulang = '<a style="float: left;" href="" onclick="NewWindow(\'?mod=patient_discharge&act_ref=patient&dari_laporan=t&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'\', \'pulang\', \'500\', \'300\', \'yes\');return false;"><img src="images/icon/discharge.gif" alt="Pasien Keluar" title="Pasien Keluar" width="16" height="16" border="0" align="absmiddle"></a>';
				$cancel_regis = '<a style="float: left;margin-top: 6px;" href="" onclick="NewWindow(\'?mod=patient_cancel&cmd=cancel_registration&from=laporan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'\', \'pulang\', \'800\', \'500\', \'yes\');return false;"><img src="images/icon/cancel_registration.gif" alt="Pasien Batal Registrasi" title="Pasien Batal Registrasi" width="16" height="16" border="0" align="absmiddle"></a>';
			}else{
				$pulang = '';
				$cancel_regis = '';
			}

			if($rs->fields['reg_status'] == 'sembuh'){
	                	$reg_text = "Sembuh";
	                }else if($rs->fields['reg_status'] == 'belum_sembuh'){
	                	$reg_text = "Belum Sembuh";
	                }else if($rs->fields['reg_status'] == 'rujuk'){
	                	$reg_text = "Dirujuk";
	                }else if($rs->fields['reg_status'] == 'dead'){
	                	$reg_text = "Meninggal";
	                }else if($rs->fields['reg_status'] == 'pulang_paksa'){
	                	$reg_text = "Pulang Paksa";
	                }else if($rs->fields['reg_status'] == 'permintaan_sendiri'){
	                	$reg_text = "Atas Permintaan Sendiri";
	                }else if($rs->fields['reg_status'] == 'tidak_tahu'){
	                	$reg_text = "Tidak Tahu";
	                }else if($rs->fields['reg_status'] == 'inpatient'){
	                	$reg_text = "Rawat Inap";
	                }else if($rs->fields['reg_status'] == 'normal'){
	                	$reg_text = "Anjuran Dokter";
			}else if($rs->fields['reg_status'] == ''){
				$reg_text = "Belum Keluar";
			}else{
				$reg_text = "";
			}

	        	$tr_isi = '<tr>
					      		<td class="table-content" align="center">'.$no.'</td>
					      		<td class="table-content" align="center">'.$dp->dbtstamp2stringina($rs->fields['reg_date']).'</td>
							    <td class="table-content" align="center">'.$rs->fields['kode_reg'].'-'.$rs->fields['no_reg'].'</td>
							    <td class="table-content" align="center">'.$this->get_medical_record_id($rs->fields['pid']).'</td>
							    <td class="table-content">'.$rs->fields['nama_pasien'].'</td>'.$isi_bpjs;

	        	if ($print != 2)
	                $tr_isi .= '<td class="table-content" align="center">'.$rs->fields['jk'].'</td>
							    <td class="table-content" align="center">'.$umur.'</td>
							    <td class="table-content">'.$rs->fields['alamat_pasien'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['penjamin'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['type_name'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['referrer_dr'].'</td>
							    <td class="table-content">'.$rs->fields['petugas'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['email'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['phone_nr'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['religion'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['suku'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['pendidikan'].'</td>
							    <td class="table-content" align="center">'.$rs->fields['status_pasien'].'</td>
							    <td class="table-content" align="center">'.$reg_text.'</td>		
							    <td class="table-content" align="center">'.$pulang.' '.$cancel_regis.'</td>';

				$tr_isi .= '</tr>';

	        	$tpl->assignDynamic('row', array(
		            'TR_POLI'		=> $tr_poli,
		            'TR_DOKTER'		=> $tr_dokter,
		            'TR_SUB_DOKTER'	=> $tr_sub_dokter,
		            'TR_SUB_POLI'	=> $tr_sub_poli,
		            'TR_ISI'		=> $tr_isi,
		        ));

		        $poli = $rs->fields['name_formal'];
		        $dokter = $rs->fields['name_formal'].$rs->fields['namadokter'];
		        $jmlall += 1; // Total Semua pasien Poly
		        $jml_per_dokter += 1;
		        $jml_per_poli += 1;
		        $total_inacbg += $bpjs_value['inacbg'];
		        $total_fee_dokter += $bpjs_value['real_fee_dokter'];
		        $total_acuan += ($bpjs_value['inacbg'] > 0 ? 201800 : 0);
				$jmlball += ($rs->fields['status_pasien'] == 'Pasien Baru') ? 1 : 0; // Total Semua pasien Baru Poly
				$jmllall += ($rs->fields['status_pasien'] == 'Pasien Lama') ? 1 : 0; // Total Semua pasien Lama Poly

	        	$tpl->parseConcatDynamic('row');

	        	$rs->MoveNext();
		    }

		    if($this->get_var('bpjs')=='t')
		            	{
		            		$tr_sub_bpjs = "<tr>
		            						<td colspan='5' align=right><b class='table-content'>SUBTOTAL</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_inacbg)."</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_acuan)."</b></td>
		            						<td align=right><b class='table-content'>".$this->format_money($base,$total_fee_dokter)."</b></td>
		            						</tr>";
		            	}






		    if ($print == 2)
                $tr_sub_poli = "<tr>
            						<td colspan='".$colspan_new."' style='border-top:#000 solid 2px; padding-top=0' align='right'>
            							<strong class='table-content'>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
            						</td>
            					</tr>";
            else
                $tr_sub_poli = "<tr>
            						<td colspan='20' style='border-top:#000 solid 2px; padding-top=0' align='right'>
            							<strong class='table-content'>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
            						</td>
            					</tr>";

		    if ($print == 2)
                $tr_sub_dokter = $tr_sub_bpjs."<tr>
	            						<td colspan='".$colspan_new."' style='border-top:#000 solid 2px; padding-top=0' align='right'>
	            							<strong class='table-content'>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
	            						</td>
            						</tr>";
            else
                $tr_sub_dokter = "<tr>
	            						<td colspan='20' style='border-top:#000 solid 2px; padding-top=0' align='right'>
	            							<strong class='table-content'>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
	            						</td>
            						</tr>";

		    $tpl->assignDynamic('row', array(
	            'TR_SUB_DOKTER'	=> $tr_sub_dokter,
	            'TR_SUB_POLI'	=> $tr_sub_poli,
	            'TR_POLI'		=> '',
	            'TR_DOKTER'		=> '',
	            'TR_ISI'		=> '',
	        ));

        	$tpl->parseConcatDynamic('row');
		}

		$sqd = "SELECT name_formal, did
				FROM department
				WHERE is_del <> 't' AND dept_type = '0' AND admit_outpatient = 't' AND did NOT IN ($config_did)
				ORDER BY name_formal";
		$rd = $base->dbQuery($sqd);
		$vdept = $rd->getMenu2('did', $dept, true, false, 0, 'class="textbox" onchange="changeDokter();"');

		$addSQLDID = "";
		if ($dept)
			$addSQLDID = "WHERE pid IN (SELECT b.pid FROM doctor_dept a, emp b WHERE b.empid = a.empid AND a.did = $dept)";

		$sqlDok = "SELECT nama, pid FROM list_dokter $addSQLDID ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"');

		$sql_jamin = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
					SELECT ifirm_name, ifirm_id FROM insurance_firm
					ORDER BY ifirm_name";
		$rs_jamin = $base->dbquery($sql_jamin);
		$cbpenjamin = $rs_jamin->getMenu2('jamin', $jamin, true, false, 0, 'class="textbox" id="jamin"');

		$sqlsp = "SELECT 'Pasien Baru' AS name, 1 AS id UNION ALL
					SELECT 'Pasien Lama' AS name, 2 AS id
					ORDER BY name";
		$rssp = $base->dbQuery($sqlsp);
		$cbsp = $rssp->getMenu2('status_pasien', $status_pasien, true, false, 0, 'class="textbox" id="status_pasien"');

    $sqljp = "SELECT 'Pasien Bebas' AS name, 1 AS id UNION ALL
        SELECT 'Pasien Dengan RM' AS name, 2 AS id
        ORDER BY name";
    $rsjp = $base->dbQuery($sqljp);
    $cbjp = $rsjp->getMenu2('jenis_pasien', $jenis_pasien, true, false, 0, 'class="textbox" id="jenis_pasien"');

		$sql_status = "SELECT 'Sembuh' as nama , 'sembuh' as id UNION ALL
				SELECT 'Belum Sembuh' as nama , 'belum_sembuh' as id UNION ALL
				SELECT 'Anjuran Dokter (Boleh Pulang)' as nama , 'normal' as id UNION ALL
				SELECT 'Dirujuk' as nama , 'rujuk' as id UNION ALL
				SELECT 'Meninggal' as nama , 'dead' as id UNION ALL
				SELECT 'Pulang Paksa' as nama , 'pulang_paksa' as id UNION ALL
				SELECT 'Atas Permintaan Sendiri' as nama , 'permintaan_sendiri' as id UNION ALL
				SELECT 'Tidak Tahu' as nama , 'tidak_tahu' as id UNION ALL 
				SELECT 'Rawat Inap' as nama , 'inpatient' as id ORDER BY id ASC";
		$rs_status = $base->dbQuery($sql_status);
		$cb_status = $rs_status->getMenu2('status_keluar',$status_keluar,true,false,0, 'class="textbox" id="status_keluar"');

		# S : HEADER FOR JASMED BPJS ONLY

		$head_bpjs = "";

		if($this->get_var('bpjs') == 't')
		{
			$head_bpjs = "<th class='table-content' width='7%'>InaCBGs</th>
						  <th class='table-content' width='7%'>Acuan(201.800)</th>
						  <th class='table-content' width='7%'>Jasa Dokter BPJS (9%)</th>";
		}

		# E : HEADER FOR JASMED BPJS ONLY




		$tr_head = '<tr>
			      		<th class="table-content" width="5%">No</th>
			      		<th class="table-content" width="10%">Tanggal Daftar</th>
					    <th class="table-content" width="5%">No. Reg</th>
					    <th class="table-content" width="5%">No. RM</th>
					    <th class="table-content" width="10%">Nama Pasien</th>'.$head_bpjs;

		if ($print != 2)
			$tr_head .= '<th class="table-content" width="5%">JK</th>
					    <th class="table-content" width="5%">Umur / Tahun</th>
					    <th class="table-content" width="10%">Alamat</th>
					    <th class="table-content" width="10%">Penjamin</th>
					    <th class="table-content" width="5%">Cara Bayar</th>
					    <th class="table-content" width="10%">Pengirim</th>
					    <th class="table-content" width="10%">Petugas</th>
					    <th class="table-content" width="5%">Email</th>
					    <th class="table-content" width="5%">No. HP</th>
					    <th class="table-content" width="5%">Agama</th>
					    <th class="table-content" width="5%">Suku</th>
					    <th class="table-content" width="5%">Pendidikan</th>
					    <th class="table-content" width="5%">Status Pasien</th>
					    <th class="table-content" width="10%">Status Keluar</th>
					    <th class="table-content" width="5%">Fungsi</th>';

		$tr_head .= '</tr>';

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'Pasien' 		=> $base->getLang('Pasien'),
            'TGL'    		=> $tgl,
            'TGL2'    		=> $tgl2,
            'JMLSMUA'   	=> $jmlall, // total semua pasien poly
            'JMLBSMUA'   	=> $jmlball, // total semua pasien baru poly
            'JMLLSMUA'   	=> $jmllall, // total semua pasien lama poly
			'VDOK'  		=> $cbDok,
	    	'VDOKH'			=> $doc_id ? $this->_get_doctor_name($base, $doc_id) : "",
            'VDEPT'  		=> $vdept,
	    	'VDEPTH'		=> $dept ? $base->dbgetOne("SELECT name_formal FROM department WHERE did = ".$dept) : "",
			'CBPENJAMIN'	=> $cbpenjamin,
			'CBSP'			=> $cbsp,
			'CBJP'      => $cbjp,
			'CBSTATUS'	=> $cb_status,
			'TR_HEAD'		=> $tr_head,
            'SHOW' 			=> ($is_excel == 't') ? 'none' : '',
            'SHOW_BPJS'		=> ($this->get_var('mod')=='laporan_poliklinik_keuangan') ? '' : 'none',
            'VMOD'			=> $this->get_var('mod'),
            'MYSID'  		=> MYSID,
						'header_excel' => ($is_excel == 't') ? $this->temp_kop_excel($base) : '',
						'header_print' => ($print == 1 || $print == 2) ? $this->temp_kop_surat($base) : '',
		));

    	$this->tpl = $tpl;
    } /*}}}*/

    function sub_laporan_poliklinik_new_old27juli2017 ($base) /*{{{*/
    {
       	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

       	$tpl = $base->_get_tpl('laporan_poliklinik_new.html');

       	$print = $this->get_var('print');
        $is_excel = $this->get_var('is_excel');

        if ($print == 1)
            $tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');
        else if($print == 2)
           	$tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');
        else if ($is_excel == 't')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_poliklinik_new.xls');
            $tpl = $base->_get_tpl('laporan_poliklinik_new_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        }

        $dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$dept = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
        $tgl = ($this->get_var('mydate') ? $this->get_var('mydate') : date('d-m-Y'));
        $tgl2 = ($this->get_var('mydate2') ? $this->get_var('mydate2') : date('d-m-Y'));
		$jamin = $this->get_var('jamin');
		$status_pasien = $this->get_var('status_pasien');

		$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
		$did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
		$arr_userid_vct = explode(',', $userid_vct);

		$addDID = ', '.$did_vct;
		if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct))
			$addDID = '';

		$config_did = '326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5 '.$addDID;

		$addSQL = "";
		if ($dept)
			$addSQL .= " AND a.current_dept_nr = ".$dept;

		if ($doc_id)
			$addSQL .= " AND a.doctor_id = ".$doc_id;

		if ($jamin != '') {
			if ($jamin == -1)
				$addSQL .= " AND COALESCE(a.ifirm_id, 0) = 0";
			else
				$addSQL .= " AND a.ifirm_id = ".$jamin;
		}

		if ($status_pasien == 1)
			$addSQL .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml <= 1)";
		elseif ($status_pasien == 2)
			$addSQL .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml > 1)";

		$sql = "SELECT AGE(b.date_birth) AS umur, a.no_reg, a.doctor_id, b.addr_str1, DATE(a.reg_date) AS reg_date,
    				a.regpid, a.pid, (CASE WHEN a.pid = 0 THEN a.alamat_bebas ELSE b.addr_str1 END) AS alamat_pasien,
					a.current_dept_nr, a.ifirm_id, (CASE WHEN a.ifirm_id IS NOT NULL THEN d.ifirm_name ELSE 'UMUM' END) AS penjamin,
					(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien,
					(CASE WHEN b.sex = 'm' THEN 'L' ELSE 'P' END) AS jk, c.name_formal, c.did, a.referrer_dr,
					get_name(a.create_id) AS petugas, get_doctor_name(a.doctor_id) AS namadokter, b.email,
					COALESCE(b.ph_code, '') || '-' || COALESCE(b.ph_nr, '') || ' / ' || COALESCE(b.mobile_nr, '') AS phone_nr,
					(SELECT (CASE WHEN (SELECT COUNT(pid) FROM regpatient WHERE pid = a.pid AND is_inpatient != 't') > 1 THEN
                            'Pasien Lama'
                        ELSE
                            'Pasien Baru' END)
                    ) AS status_pasien
                FROM regpatient a
                LEFT JOIN person b ON a.pid = b.pid
                LEFT JOIN department c ON a.current_dept_nr = c.did
                LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				WHERE DATE(a.reg_date) BETWEEN '$tgl' AND '$tgl2' AND a.pid <> 0
					AND c.did NOT IN ($config_did) $addSQL
                ORDER BY c.name_formal, namadokter, a.reg_date";
        $rs = $base->dbquery($sql);

        if ($rs->EOF)
        	$tpl->assign('row', '');
        else {
	        $poli = $tr_poli = $tr_sub_poli = $dokter = $tr_dokter = $tr_sub_dokter = "";
	        $noo = $noo2 = $jml_per_dokter = 0;
	        while (!$rs->EOF)
	        {
	        	$umur = str_replace('mons', 'bln', str_replace('days', 'hr', str_replace('years', 'thn', str_replace('17:00', '', $rs->fields['umur']))));

	        	if ($poli != $rs->fields['name_formal']) {
	        		if ($print == 2)
			            $tr_poli = "<tr><td colspan='5' style='background-color:#B7B7B7' height='30px'><strong>".$rs->fields['name_formal']."</strong></td></tr>";
			        else
			            $tr_poli = "<tr><td colspan='14' style='background-color:#B7B7B7' height='30px'><strong>".$rs->fields['name_formal']."</strong></td></tr>";

			        if ($noo > 0) {
		            	if ($print == 2)
			                $tr_sub_poli = "<tr>
			            						<td colspan='5' style='border-top:#000 solid 2px; padding-top=0' align='right'>
			            							<strong>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
			            						</td>
			            					</tr>";
			            else
			                $tr_sub_poli = "<tr>
			            						<td colspan='14' style='border-top:#000 solid 2px; padding-top=0' align='right'>
			            							<strong>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
			            						</td>
			            					</tr>";
		            } else {
		            	$tr_sub_poli = "";
		            }

		            $noo++;
		            $nama_poli = $rs->fields['name_formal'];
		            $jml_per_poli = 0;
	        	} else {
	        		$tr_poli = $tr_sub_poli = "";
	        	}

	        	if ($dokter != $rs->fields['name_formal'].$rs->fields['namadokter']) {
	        		if ($print == 2)
		                $tr_dokter = "<tr><td colspan='5' class='label'><b>".$rs->fields['namadokter']."</b></td></tr>";
		            else
		                $tr_dokter = "<tr><td colspan='14' class='label'><b>".$rs->fields['namadokter']."</b></td></tr>";

		            if ($noo2 > 0) {
		            	if ($print == 2)
			                $tr_sub_dokter = "<tr>
				            						<td colspan='5' style='border-top:#000 solid 2px; padding-top=0' align='right'>
				            							<strong>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
				            						</td>
			            						</tr>";
			            else
			                $tr_sub_dokter = "<tr>
				            						<td colspan='14' style='border-top:#000 solid 2px; padding-top=0' align='right'>
				            							<strong>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
				            						</td>
			            						</tr>";
		            } else {
		            	$tr_sub_dokter = "";
		            }

		            $no = 1;
		            $noo2++;
		            $nama_dokter = strtoupper($rs->fields['namadokter']);
		            $jml_per_dokter = 0;
	        	} else {
	        		$tr_dokter = $tr_sub_dokter = "";
	        		$no++;
	        	}

	        	$tr_isi = '<tr>
					      		<td align="center">'.$no.'</td>
					      		<td align="center">'.$dp->dbtstamp2stringina($rs->fields['reg_date']).'</td>
							    <td align="center">'.$rs->fields['no_reg'].'</td>
							    <td align="center">'.$this->get_medical_record_id($rs->fields['pid']).'</td>
							    <td>'.$rs->fields['nama_pasien'].'</td>';

	        	if ($print != 2)
	                $tr_isi .= '<td align="center">'.$rs->fields['jk'].'</td>
							    <td align="center">'.$umur.'</td>
							    <td>'.$rs->fields['alamat_pasien'].'</td>
							    <td align="center">'.$rs->fields['penjamin'].'</td>
							    <td align="center">'.$rs->fields['referrer_dr'].'</td>
							    <td>'.$rs->fields['petugas'].'</td>
							    <td align="center">'.$rs->fields['email'].'</td>
							    <td align="center">'.$rs->fields['phone_nr'].'</td>
							    <td align="center">'.$rs->fields['status_pasien'].'</td>';

				$tr_isi .= '</tr>';

	        	$tpl->assignDynamic('row', array(
		            'TR_POLI'		=> $tr_poli,
		            'TR_DOKTER'		=> $tr_dokter,
		            'TR_SUB_DOKTER'	=> $tr_sub_dokter,
		            'TR_SUB_POLI'	=> $tr_sub_poli,
		            'TR_ISI'		=> $tr_isi,
		        ));

		        $poli = $rs->fields['name_formal'];
		        $dokter = $rs->fields['name_formal'].$rs->fields['namadokter'];
		        $jmlall += 1;
		        $jml_per_dokter += 1;
		        $jml_per_poli += 1;
				$jmlball += ($rs->fields['status_pasien'] == 'Pasien Baru') ? 1 : 0;
				$jmllall += ($rs->fields['status_pasien'] == 'Pasien Lama') ? 1 : 0;

	        	$tpl->parseConcatDynamic('row');
	        	$rs->MoveNext();
		    }

		    if ($print == 2)
                $tr_sub_poli = "<tr>
            						<td colspan='5' style='border-top:#000 solid 2px; padding-top=0' align='right'>
            							<strong>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
            						</td>
            					</tr>";
            else
                $tr_sub_poli = "<tr>
            						<td colspan='14' style='border-top:#000 solid 2px; padding-top=0' align='right'>
            							<strong>TOTAL ".$nama_poli." : ".$jml_per_poli." Pasien</strong>
            						</td>
            					</tr>";

		    if ($print == 2)
                $tr_sub_dokter = "<tr>
	            						<td colspan='5' style='border-top:#000 solid 2px; padding-top=0' align='right'>
	            							<strong>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
	            						</td>
            						</tr>";
            else
                $tr_sub_dokter = "<tr>
	            						<td colspan='14' style='border-top:#000 solid 2px; padding-top=0' align='right'>
	            							<strong>SUBTOTAL ".$nama_dokter." : ".$jml_per_dokter." Pasien</strong>
	            						</td>
            						</tr>";

		    $tpl->assignDynamic('row', array(
	            'TR_SUB_DOKTER'	=> $tr_sub_dokter,
	            'TR_SUB_POLI'	=> $tr_sub_poli,
	            'TR_POLI'		=> '',
	            'TR_DOKTER'		=> '',
	            'TR_ISI'		=> '',
	        ));

        	$tpl->parseConcatDynamic('row');
		}

		$sqd = "SELECT name_formal, did
				FROM department
				WHERE is_del <> 't' AND dept_type = '0' AND admit_outpatient = 't' AND did NOT IN ($config_did)
				ORDER BY name_formal";
		$rd = $base->dbQuery($sqd);
		$vdept = $rd->getMenu2('did', $dept, true, false, 0, 'class="textbox" onchange="changeDokter();"');

		$addSQLDID = "";
		if ($dept)
			$addSQLDID = "WHERE pid IN (SELECT b.pid FROM doctor_dept a, emp b WHERE b.empid = a.empid AND a.did = $dept)";

		$sqlDok = "SELECT nama, pid FROM list_dokter $addSQLDID ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"');

		$sql_jamin = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
					SELECT ifirm_name, ifirm_id FROM insurance_firm
					ORDER BY ifirm_name";
		$rs_jamin = $base->dbquery($sql_jamin);
		$cbpenjamin = $rs_jamin->getMenu2('jamin', $jamin, true, false, 0, 'class="textbox" id="jamin"');

		$sqlsp = "SELECT 'Pasien Baru' AS name, 1 AS id UNION ALL
					SELECT 'Pasien Lama' AS name, 2 AS id
					ORDER BY name";
		$rssp = $base->dbQuery($sqlsp);
		$cbsp = $rssp->getMenu2('status_pasien', $status_pasien, true, false, 0, 'class="textbox" id="status_pasien"');

		$tr_head = '<tr>
			      		<th width="5%">No</th>
			      		<th width="10%">Tanggal Daftar</th>
					    <th width="5%">No. Reg</th>
					    <th width="5%">No. RM</th>
					    <th width="10%">Nama Pasien</th>';

		if ($print != 2)
			$tr_head .= '<th width="5%">JK</th>
					    <th width="5%">Umur / Tahun</th>
					    <th width="10%">Alamat</th>
					    <th width="10%">Penjamin</th>
					    <th width="10%">Pengirim</th>
					    <th width="10%">Petugas</th>
					    <th width="5%">Email</th>
					    <th width="5%">No. HP</th>
					    <th width="5%">Status Pasien</th>';

		$tr_head .= '</tr>';

		$this->_infors($base, $tpl);
		$tpl->assign(array(
			'Pasien' 		=> $base->getLang('Pasien'),
            'TGL'    		=> $tgl,
            'TGL2'    		=> $tgl2,
            'JMLSMUA'   	=> $jmlall,
            'JMLBSMUA'   	=> $jmlball,
            'JMLLSMUA'   	=> $jmllall,
			'VDOK'  		=> $cbDok,
	    	'VDOKH'			=> $doc_id ? $this->_get_doctor_name($base, $doc_id) : "",
            'VDEPT'  		=> $vdept,
	    	'VDEPTH'		=> $dept ? $base->dbgetOne("SELECT name_formal FROM department WHERE did = ".$dept) : "",
			'CBPENJAMIN'	=> $cbpenjamin,
			'CBSP'			=> $cbsp,
			'TR_HEAD'		=> $tr_head,
            'SHOW' 			=> ($is_excel == 't') ? 'none' : '',
            'MYSID'  		=> MYSID,
		));

    	$this->tpl = $tpl;
    } /*}}}*/

    function sub_laporan_poliklinik ($base) /*{{{*/
    {
	return $this->sub_laporan_poliklinik_new($base);
       	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $dept = $this->get_var('did');
		$doc_id = $this->get_var('doc_id');
        $tgl = ($this->get_var('mydate') ? $this->get_var('mydate') : date('d-m-Y'));
        $tgl2 = ($this->get_var('mydate2') ? $this->get_var('mydate2') : date('d-m-Y'));
        $print = $this->get_var('print');
        $is_excel = $this->get_var('is_excel');
		$jamin = $this->get_var('jamin');
	$status_pasien = $this->get_var('status_pasien');

        if ($print == 1)
            $tpl = $base->_get_tpl('laporan_poliklinik_print.html');
        else if($print == 2)
           	$tpl = $base->_get_tpl('laporan_poliklinik_print_doc.html');
        else if ($is_excel == 't')
        {
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_poliklinik.'.xls);
            $tpl = $base->_get_tpl('laporan_poliklinik_print.html');
        } else
        	$tpl = $base->_get_tpl('laporan_poliklinik.html');

		$tpl->defineDynamicBlock('row');

        if ($dept)
            $addsql = " AND c.did = ".$dept;

		if ($doc_id)
            $addsql .= " AND a.doctor_id = ".$doc_id;

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$addsql2 = $addsql_jmlklinik = $addsql_depart = "";
        /*if ($jamin == '0') // UMUM
        {
			$addsql2 .= " AND COALESCE(a.ifirm_id, 0) = 0";
			$addsql_jmlklinik .= " AND COALESCE(a.ifirm_id, 0) = 0";
			$addsql_depart .= " AND COALESCE(a.ifirm_id, 0) = 0";
		}
		else if ($jamin == '1' AND $ifirm_bpjs != '') //JKN
		{
			$addsql2 .= " AND a.ifirm_id = ".$ifirm_bpjs;
			$addsql_jmlklinik .= " AND a.ifirm_id = ".$ifirm_bpjs;
			$addsql_depart .= " AND a.ifirm_id = ".$ifirm_bpjs;
		}
		else if($jamin == '2') //KONTRAKTOR
		{
			$addsql2 .= " AND (COALESCE(a.ifirm_id, 0) != 0 AND a.ifirm_id != $ifirm_bpjs)";
			$addsql_jmlklinik .= " AND (COALESCE(a.ifirm_id, 0) != 0 AND a.ifirm_id != $ifirm_bpjs)";
			$addsql_depart .= " AND (COALESCE(a.ifirm_id, 0) != 0 AND a.ifirm_id != $ifirm_bpjs)";
		}
		else
		{
			$addsql2 .= "";
			$addsql_jmlklinik .= "";
			$addsql_depart .= "";
		}*/

		if ($jamin != '') {
			if ($jamin == -1) {
				$addsql2 .= " AND COALESCE(a.ifirm_id, 0) = 0";
				$addsql_jmlklinik .= " AND COALESCE(a.ifirm_id, 0) = 0";
				$addsql_depart .= " AND COALESCE(a.ifirm_id, 0) = 0";
			} else {
				$addsql2 .= " AND a.ifirm_id = ".$jamin;
				$addsql_jmlklinik .= " AND a.ifirm_id = ".$jamin;
				$addsql_depart .= " AND a.ifirm_id = ".$jamin;
			}
		}

		/*
        $header         = "SELECT DISTINCT ((SELECT name_formal FROM department WHERE did= a.did)) as nama_tindakan,ptiid
                            FROM hemodialisa_tindakan_list a
                            WHERE TO_CHAR(a.tgl_tindakan,'dd-mm-YYYY') BETWEEN '".$tgl1."' AND '".$tgl2."'";
		*/

		if ($status_pasien == 1) {
			$addsql2 .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml <= 1)";
			$addsql_jmlklinik .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml <= 1)";
			$addsql_depart .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml <= 1)";
		} elseif ($status_pasien == 2) {
			$addsql2 .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml > 1)";
			$addsql_jmlklinik .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml > 1)";
			$addsql_depart .= " AND a.pid IN (SELECT aa.pid FROM (SELECT x.pid, COUNT(x.pid) AS jml FROM regpatient x WHERE x.is_inpatient != 't' GROUP BY x.pid) aa WHERE aa.jml > 1)";
		}

		$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
		$did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
		$arr_userid_vct = explode(',', $userid_vct);

		$addDID = ', '.$did_vct;
		if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct))
			$addDID = '';

		$semua = $base->dbGetOne("SELECT COUNT(a.regpid) AS jml
                        		FROM regpatient a
					LEFT JOIN department c ON a.current_dept_nr = c.did
					WHERE DATE(a.reg_date)  BETWEEN DATE('$tgl') AND DATE('$tgl2')
						AND c.is_del <> 't' AND c.did NOT IN (326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5 $addDID) AND c.dept_type = '0' AND c.admit_outpatient = 't'
									AND a.pid <> 0 $addsql").' Pasien ';

        $depart = "SELECT DISTINCT((SELECT name_formal FROM department WHERE did = c.did)) AS name_formal, c.did, a.doctor_id
                   	FROM regpatient a
                    LEFT JOIN department c ON a.current_dept_nr = c.did
		WHERE DATE(a.reg_date)  BETWEEN DATE('$tgl') AND DATE('$tgl2') AND a.pid <> 0
			AND c.is_del <> 't' AND c.did NOT IN (326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5 $addDID) AND c.dept_type = '0' AND c.admit_outpatient = 't'
                        $addsql
						$addsql_depart
                    ORDER BY c.did, a.doctor_id DESC";
        $rs = $base->dbQuery($depart);

        if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=13 align=center>Data Tidak Ditemukan</td></tr>');

        $no = 1;
        $jmlklinik = 0;
        while (!$rs->EOF)
        {
            $didsearch = $rs->fields['did'];
            $dok = @intval($rs->fields['doctor_id']);

        $isi         = "SELECT  AGE(b.date_birth) AS umur,
                               a.no_reg,a.doctor_id,b.addr_str1,DATE(a.reg_date) as reg_date, a.regpid,
                               a.pid,(CASE WHEN a.pid=0 THEN a.alamat_bebas ELSE b.addr_str1 END)as alamat_pasien,
                               a.current_dept_nr,
                               a.ifirm_id,
                               (CASE WHEN a.ifirm_id IS NOT NULL THEN d.ifirm_name ELSE 'UMUM' END) as penjamin,
                               (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) as nama_pasien,
                               (CASE WHEN b.sex = 'm' THEN 'L' ELSE  'P' END) as jk,
                               c.name_formal,c.did,
                               a.referrer_dr,
                               (SELECT name_real FROM person WHERE pid=a.create_id) as petugas,
                               (SELECT name_real FROM person WHERE pid=a.doctor_id) as namadokter
                               ,b.email,b.ph_code ||'-'||b.ph_nr ||' / '|| b.mobile_nr as phone_nr
                        FROM regpatient a
                        LEFT JOIN person b ON (a.pid=b.pid)
                        LEFT JOIN department c ON (a.current_dept_nr=c.did)
                        LEFT JOIN insurance_firm d ON (a.ifirm_id=d.ifirm_id)
                        -- WHERE TO_CHAR(a.reg_date,'DD-MM-YYYY')  BETWEEN '".$tgl."' AND '".$tgl2."' 
						WHERE date(a.reg_date)  BETWEEN date('".$tgl."') AND date('".$tgl2."') 
                           AND c.did = '".$didsearch."' AND a.doctor_id='".$dok."' AND a.pid <> 0
						   $addsql2
                        ORDER BY did DESC, a.doctor_id, a.reg_date";
		$jmlall += $base->dbGetOne("select count(*) from ($isi) as x");

		$jmlball += $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = aa.pid AND x.is_inpatient != 't') = 1 THEN
                                    		1
                                		ELSE 
                                    		0
                                		END) AS baru
									FROM ($isi) aa");

		$jmllall += $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = aa.pid AND x.is_inpatient != 't') > 1 THEN
		                                    1
		                                ELSE
		                                    0
		                                END) AS lama
									FROM ($isi) aa");

        $resisi            = $base->dbquery($isi);
        $jml         = $base->dbGetOne("SELECT  COUNT(a.no_reg) as jml
                        FROM regpatient a
                        LEFT JOIN person b ON (a.pid=b.pid)
                        LEFT JOIN department c ON (a.current_dept_nr=c.did)
                        LEFT JOIN insurance_firm d ON (a.ifirm_id=d.ifirm_id)
                        -- WHERE TO_CHAR(a.reg_date,'DD-MM-YYYY')  BETWEEN '".$tgl."' AND '".$tgl2."' AND a.pid <> 0 
						WHERE date(a.reg_date)  BETWEEN date('".$tgl."') AND date('".$tgl2."') 
                           AND c.did = '".$didsearch."' AND a.doctor_id='".$dok."'");
        
        $jmlklinik      = $base->dbGetOne("SELECT  COUNT(a.no_reg) as jml
															FROM regpatient a
															LEFT JOIN person b ON (a.pid=b.pid)
															LEFT JOIN department c ON (a.current_dept_nr=c.did)
															LEFT JOIN insurance_firm d ON (a.ifirm_id=d.ifirm_id)
															-- WHERE TO_CHAR(a.reg_date,'DD-MM-YYYY')  BETWEEN '".$tgl."' AND '".$tgl2."' 
															WHERE date(a.reg_date)  BETWEEN date('".$tgl."') AND date('".$tgl2."') 
															   AND c.did = '".$didsearch."' AND a.pid <> 0 
															   $addsql_jmlklinik");

		$jmlbklinik = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = a.pid AND x.is_inpatient != 't') = 1 THEN
                                    		1
                                		ELSE 
                                    		0
                                		END) AS baru
									FROM regpatient a
									LEFT JOIN person b ON a.pid = b.pid
									LEFT JOIN department c ON a.current_dept_nr = c.did
									LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
									WHERE DATE(a.reg_date)  BETWEEN '$tgl' AND '$tgl2'
									   AND c.did = $didsearch AND a.pid <> 0
									   $addsql_jmlklinik");

        $jmllklinik = $base->dbGetOne("SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = a.pid AND x.is_inpatient != 't') > 1 THEN
		                                    1
		                                ELSE
		                                    0
		                                END) AS lama
									FROM regpatient a
									LEFT JOIN person b ON a.pid = b.pid
									LEFT JOIN department c ON a.current_dept_nr = c.did
									LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
									WHERE DATE(a.reg_date)  BETWEEN '$tgl' AND '$tgl2'
									   AND c.did = $didsearch AND a.pid <> 0
									   $addsql_jmlklinik");

        $isi    = '';
//        $dokter = '';
        $no =1;
        while (!$resisi->EOF){
            
            if($print==2){
                $dokter = ($resisi->fields['namadokter'] !=$dokternya)?"<tr><td colspan=5 class=label><b>".$resisi->fields['namadokter']."</b></td></tr>":'';
            }else{
                $dokter = ($resisi->fields['namadokter'] !=$dokternya)?"<tr><td colspan=14 class=label><b>".$resisi->fields['namadokter']."</b></td></tr>":'';    
            }
             
            if($print==2){
                $jmlperdokter = ($jml==$jmldokter)?"<tr><td colspan=5 style='border-top:#000 solid 2px; padding-top=0' align=right><strong>TOTAL &nbsp;&nbsp;".$jml." Pasien</strong></td></tr>":'';
            }else{
                $jmlperdokter = ($jml==$jmldokter)?"<tr><td colspan=14 style='border-top:#000 solid 2px; padding-top=0' align=right><strong>TOTAL &nbsp;&nbsp;".$jml." Pasien</strong></td></tr>":'';
            }
            
            $umur  =  str_replace('mons','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$resisi->fields['umur']))));
		$stat_pas = $base->dbGetOne("SELECT (CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x WHERE x.pid = ".$resisi->fields['pid']." AND x.is_inpatient != 't') > 1 THEN 'Pasien Lama' ELSE 'Pasien Baru' END)");
            
            if($print==2){
                $isi    .= "<tr style='font-size:10px;'>
                            <td style='padding:0px' width=2 align=center>".$no++."</td>
                            <td align=center style='padding:0px'>".date('d M Y', strtotime(($resisi->fields['reg_date'])))."</td>
                            <td style='padding:2px' align=center>".$resisi->fields['no_reg']."</td>
                            <td style='padding:2px'  align=center>".$this->get_medical_record_id($resisi->fields['pid'])."</td>
                            <td style='padding:2px'>".$resisi->fields['nama_pasien']."</td>
                          </tr>";
            }else{
                $isi    .= "<tr style='font-size:10px;'>
                            <td style='padding:0px' width=2 align=center>".$no++."</td>
                            <td align=center style='padding:0px'>".date('d M Y', strtotime(($resisi->fields['reg_date'])))."</td>
                            <td style='padding:2px' align=center>".$resisi->fields['no_reg']."</td>
                            <td style='padding:2px'  align=center>".$this->get_medical_record_id($resisi->fields['pid'])."</td>
                            <td style='padding:2px'>".$resisi->fields['nama_pasien']."</td>
                            <td style='padding:2px'  align=center>".$resisi->fields['jk']."</td>
                            <td style='padding:2px' align=left>".$umur."</td>
                            <td style='padding:2px' align=left>".$resisi->fields['alamat_pasien']."</td>
                            <td  style='padding:2px' align=left>".$resisi->fields['penjamin']."</td>
                            <td  style='padding:2px' align=left>".$resisi->fields['referrer_dr']."</td>
                            <td  style='padding:2px' align=left>".$resisi->fields['petugas']."</td>
                            <td  style='padding:2px' align=left>".$resisi->fields['email']."</td>
                            <td  style='padding:2px' align=left>".$resisi->fields['phone_nr']."</td>
			    <td  style='padding:2px' align=center>".$stat_pas."</td>
                          </tr>";
            }
            

            $dokternya  = $rs->fields['namadokter'];
            $jmldokter      = $jml;
            $resisi->moveNext();                
        }

        if($print==2){
            $header = "<tr>
                        <td colspan=5 style=background-color:#B7B7B7 height=30px><strong>".$rs->fields['name_formal']."&nbsp;&nbsp;&nbsp;( ".$jmlklinik." Pasien )</strong></td>
                       </tr>";
        }else{
            $header = "<tr>
                        <td colspan=14 style=background-color:#B7B7B7 height=30px><strong>".$rs->fields['name_formal']."&nbsp;&nbsp;&nbsp;( ".$jmlklinik." Pasien )</strong></td>
                       </tr>
			<tr>
                        <td colspan=14 style=background-color:#B7B7B7 height=30px align='right'><strong>".$jmlbklinik." Pasien Baru</strong></td>
                       </tr>
                        <tr>
                        <td colspan=14 style=background-color:#B7B7B7 height=30px align='right'><strong>".$jmllklinik." Pasien Lama</strong></td>
                       </tr>";
        }
        

/*
$jmlperklinik = "<tr>
            <td colspan=11 style='border-top:#000 solid 2px; padding-top=0' align=right><strong>TOTAL ".$rs->fields['name_formal']."&nbsp;&nbsp;".$jmlklinik." Pasien</strong></td>
          </tr>";

*/
        $tpl->assignDynamic('row',array(
            'VNO'              => $no++,
            'DID'              => ($rs->fields['did'] != $did)?$header:'',
            'ISI'              => $dokter.$isi.$jmlperdokter,
          //  'JMLKLINIK'        => ($jmlklinik != $allklinik)?'':$jmlperklinik,
        ));
        $allklinik   = $jmlklinik;
        
        $did = $rs->fields['did']; 
        $tpl->parseConcatDynamic('row');                
        $rs->movenext();
        }


        
		$sqd = "SELECT name_formal, did FROM department WHERE is_del <> 't' AND did NOT IN (326, 324, 303, 29, 66, 325, 317, 322, 311, 54, 304, 18, 8, 10, 81, 57, 15, 16, 17, 67, 5 $addDID) AND dept_type = '0' AND admit_outpatient = 't' ORDER BY name_formal"; //kecuali adm(17),rawat inap(5),lab(15)
		$rd = $base->dbquery($sqd);
		$vdept = $rd->getMenu2('did', $dept, true, false, 0, 'class="textbox" onchange="changeDokter();"');

		$addSQLDID = "";
		if ($dept)
			$addSQLDID = "WHERE pid IN (SELECT b.pid FROM doctor_dept a, emp b WHERE b.empid = a.empid AND a.did = $dept)";
		
		$sqlDok = "SELECT nama, pid FROM list_dokter $addSQLDID ORDER BY UPPER(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('doc_id', $doc_id, true, false, 0, ' class="textbox"');
		
		/*$sql_jamin = "SELECT 'UMUM' as desc , 0 as id UNION ALL
							 SELECT 'JKN / BPJS' as desc , 1 as id UNION ALL
							 SELECT 'KONTRAKTOR' as desc , 2 as id ";*/
		$sql_jamin = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
					SELECT ifirm_name, ifirm_id FROM insurance_firm
					ORDER BY ifirm_name";
		$rs_jamin = $base->dbquery($sql_jamin);
		$cbpenjamin = $rs_jamin->getMenu2('jamin',$jamin,true,0,true,'class="textbox" id="jamin" ');

		$sqlsp = "SELECT 'Pasien Baru' AS name, 1 AS id UNION ALL
					SELECT 'Pasien Lama' AS name, 2 AS id
					ORDER BY name";
		$rssp = $base->dbQuery($sqlsp);
		$cbsp = $rssp->getMenu2('status_pasien', $status_pasien, true, false, 0, 'class="textbox" id="status_pasien"');
        
		$tpl->assign(array(
			'Pasien' =>$base->getLang('Pasien'),
            'TGL'    => ($this->get_var('mydate')?$this->get_var('mydate'):date('d-m-Y')),
            'TGL2'    => ($this->get_var('mydate2')?$this->get_var('mydate2'):date('d-m-Y')),
            'JMLSMUA'   => $jmlall,//$semua,
		'JMLBSMUA'   => $jmlball,
            'JMLLSMUA'   => $jmllall,
			'VDOK'  => $cbDok,
		'VDOKH'			=> $doc_id ? $this->_get_doctor_name($base, $doc_id) : "",
            'VDEPT'  => $vdept,
		'VDEPTH'		=> $dept ? $base->dbgetOne("SELECT name_formal FROM department WHERE did = ".$dept) : "",
			'CBPENJAMIN'	=>$cbpenjamin,
	   'CBSP'	=> $cbsp,
            'SHOW' => ($is_excel == 't')? 'none':'',
            'MYSID'  => MYSID
				));

    	$this->tpl = $tpl;
    } /*}}}*/
    
    function sub_laporan_poliklinik_olds($base){
//$base->db->debug =true;
        $dept       = $this->get_var('did');
        $tgl        = ($this->get_var('mydate')?$this->get_var('mydate'):date('d-m-Y'));
        $tgl2       = ($this->get_var('mydate2')?$this->get_var('mydate2'):date('d-m-Y'));
        $print      = $this->get_var('print');
            
            
            if($print==1){
                	$tpl = $base->_get_tpl('laporan_poliklinik_print.html');
            }else{
                	$tpl = $base->_get_tpl('laporan_poliklinik.html');
            }
		$tpl->defineDynamicBlock('row');
        
            if($dept !=''){
                $addsql   = " AND c.did = '".$dept."'";
            }
            
        $pasien     = "SELECT  AGE(b.date_birth) AS umur,
                               a.no_reg,a.doctor_id,b.addr_str1,TO_CHAR(a.reg_date,'DD / MM / YYYY hh:i:ss') as reg_date, a.regpid,
                               a.pid,
                               a.current_dept_nr,
                               a.ifirm_id,
                               (CASE WHEN a.ifirm_id IS NOT NULL THEN d.ifirm_name ELSE '-' END) as penjamin,
                               (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) as nama_pasien,
                               (CASE WHEN b.sex = 'm' THEN 'L' ELSE  'P' END) as jk,
                               c.name_formal,c.did,
                               a.referrer_dr,
                               (SELECT name_real FROM person WHERE pid=a.create_id) as petugas,
                               (SELECT name_real FROM person WHERE pid=a.doctor_id) as namadokter
                        FROM regpatient a
                        LEFT JOIN person b ON (a.pid=b.pid)
                        LEFT JOIN department c ON (a.current_dept_nr=c.did)
                        LEFT JOIN insurance_firm d ON (a.ifirm_id=d.ifirm_id)
                        -- WHERE TO_CHAR(a.reg_date,'DD-MM-YYYY')  BETWEEN '".$tgl."' AND '".$tgl2."' 
						WHERE date(a.reg_date)  BETWEEN date('".$tgl."') AND date('".$tgl2."') 
                        {$addsql}
                        ORDER BY did DESC, a.doctor_id";
        $rs         = $base->dbQuery($pasien);
        
		$sqd = "SELECT name_formal,did FROM department where did NOT IN(17,29,81,57,5,15,16) AND  dept_type='0' ORDER BY name_formal desc"; //kecuali adm(17),rawat inap(5),lab(15)
		$rd = $base->dbquery($sqd);
		$vdept = $rd->getMenu2('did', $dept, true, false, 0, 'class="textbox"');

        $did = '';
        $dokter = '';
        
        if($rs->EOF){
			$tpl->assign('row','<tr><td colspan=11 align=center>Data Tidak Ditemukan</td></tr>');
                }
        $no = 0;
        while(!$rs->EOF){
            $no++;
            $umur  =  str_replace('mons','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))));
        $politable      = '<tr style="background:#999999">
                                <td colspan="11"><b>Poliklinik / Penunjang : '.strtoupper($rs->fields['name_formal']).'</b></td>
                           </tr>';
        
        $view_dok      = '<tr style="background:#CCCCCC">
                                <td colspan="11"><b><i>'.$rs->fields['namadokter'].'</i></b></td>
                           </tr>';
        $tpl->assignDynamic('row',array(	
            'VNO'              => $no,		
			'POLY'	           => ($did !=$rs->fields['did'])?$politable:"",
            'DOKTER'           => ($dokter !=$rs->fields['doctor_id'])?$view_dok:"",
            'REGDATE'          => $rs->fields['reg_date'],
            'NOREG'            => $rs->fields['no_reg'],
            'RM'               => $this->get_medical_record_id($rs->fields['pid']),
            'NAMA'             => $rs->fields['nama_pasien'],
            'SEX'              => $rs->fields['jk'],
            'ALAMAT'           => $rs->fields['addr_str1'],
            'JAMIN'            => $rs->fields['penjamin'],
            'RUJUK'            => $rs->fields['referrer_dr'],
            'EMP'              => $rs->fields['petugas'],
            'UMUR'             => $umur,
        ));
        
         $did = $rs->fields['did']; 
         $dokter = $rs->fields['doctor_id'];    
        $tpl->parseConcatDynamic('row');                
        $rs->movenext();
        }
        
		$tpl->assign(array(
			'Pasien' =>$base->getLang('Pasien'),
            'TGL'    => ($this->get_var('mydate')?$this->get_var('mydate'):date('d-m-Y')),
            'TGL2'   => ($this->get_var('mydate2')?$this->get_var('mydate2'):date('d-m-Y')),
            'VDEPT'  => $vdept,
            'MYSID'  => MYSID
				));
    	$this->tpl = $tpl;        
    }
    
    function sub_laporan_poliklinik_bulanan($base){
        
       //$base->db->debug = true; 
    $print  = $this->get_var('print');            
        if($print==1){
            	$tpl = $base->_get_tpl('laporan_poliklinik_bulanan_print.html');
        }else{
            	$tpl = $base->_get_tpl('laporan_poliklinik_bulanan.html');
        }
	$tpl->defineDynamicBlock('row');
    $tgl1   = ($this->get_var('mydate')?$this->get_var('mydate'):date('d-m-Y'));
    $tgl2   = ($this->get_var('mydate2')?$this->get_var('mydate2'):date('d-m-Y'));   
    $jamin = $this->get_var('jamin'); 

    $depart     = "SELECT DISTINCT ((SELECT aa.name_formal FROM department aa WHERE aa.did = a.did)) as name_formal,a.did
                                    FROM department a
                                    WHERE did NOT IN (29, 66, 325, 317, 322, 311, 54, 304, 8, 10, 326, 324, 303, 81, 57, 18, 15, 16, 17, 67, 5) AND dept_type='0' AND admit_outpatient IS TRUE
                                    ORDER BY name_formal ASC";
                    
    $rs         = $base->dbQuery($depart);


    $no=1;
    
        $all_jmlbr  = 0;
        $all_jmllm  = 0;
        $all_jmllk  = 0;
        $all_jmlpr  = 0;
        $all_jmlpeg = 0;

        /*$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        if ($jamin == '0') // UMUM
			$sqlfilter .= " AND COALESCE(B.ifirm_id, 0) = 0";
		else if ($jamin == '1' AND $ifirm_bpjs != '') // JKN
			$sqlfilter .= " AND B.ifirm_id = $ifirm_bpjs";
		else if ($jamin == '2') // KONTRAKTOR
			$sqlfilter .= " AND (COALESCE(B.ifirm_id, 0) != 0 AND B.ifirm_id != $ifirm_bpjs)";
		else
			$sqlfilter .= "";*/

	if ($jamin != '') {
			if ($jamin == -1)
				$sqlfilter .= " AND COALESCE(B.ifirm_id, 0) = 0";
			else
				$sqlfilter .= " AND B.ifirm_id = ".$jamin;
		}

    while(!$rs->EOF){

        $sqldep = "SELECT   
                    (CASE WHEN x.ifirm_id=7311 or x.ifirm_id=7318 THEN 1 ELSE 0 END ) AS pegawai,
                    (CASE  WHEN x.bl > 1 THEN 1  ELSE 0 END ) as pasien_lama,
                    (CASE  WHEN x.bl = 1 THEN 1  ELSE 0 END ) as pasien_baru,
                    ( CASE  WHEN x.sex = 'f' THEN 1  ELSE 0 END ) as pr,
                    ( CASE  WHEN x.sex = 'm' THEN 1  ELSE 0 END ) as lk
                      FROM (
                          SELECT B.current_dept_nr,A.pid,A.sex,A.is_emp,B.ifirm_id,
                                        (select count(regpid) from regpatient where pid=B.pid) as bl
                                  FROM person A
                                      INNER JOIN regpatient B ON A.pid=B.pid
                                      LEFT JOIN person AA ON B.doctor_id=AA.pid
                                      LEFT JOIN person AB ON B.create_id=AB.pid
                                  WHERE B.is_inpatient = 'f'  AND B.current_dept_nr='".$rs->fields['did']."' $sqlfilter
				   AND date(B.reg_date) BETWEEN date('".$tgl1."') AND date('".$tgl2."') 
                                  ORDER BY B.regpid
                      ) AS x
                      ";
//                     echo '<pre>'.$sqldep.'</pre>'; 
        $rsde       = $base->dbQuery($sqldep);                      
//                      echo '<pre>'.$sqldep.'</pre><br>';
        $jmlbr  = 0;
        $jmllm  = 0;
        $jmllk  = 0;
        $jmlpr  = 0;
        $jmlpeg = 0;
        
            while(!$rsde->EOF){
                $lm = $rsde->fields['pasien_lama'];
                $br = $rsde->fields['pasien_baru'];

                $lk = $rsde->fields['lk'];
                $pr = $rsde->fields['pr'];
                $peg = $rsde->fields['pegawai'];
                
                $jmlbr  += $br;
                $jmllm  += $lm;
                $jmlpr  += $pr;
                $jmllk  += $lk;
                $jmlpeg += $peg;
                
                $rsde->movenext();
            }
//echo 'jml baru : '.$jmlbr.'<br>Jml Lama : '.$jmllm.'<hr>';
        $tpl->assignDynamic('row',array(	
            'VNO'              => $no++,		
			'POLY'	           => $rs->fields['name_formal'],
            'JMLLAMA'          => $jmllm,
            'JMLBARU'          => $jmlbr,
            'TOTALP'           => $jmlbr+$jmllm,
            'LK'               => $jmllk,
            'PR'               => $jmlpr,
            'PEG'              => $jmlpeg,
        ));


        $all_jmlbr  += $jmlbr;
        $all_jmllm  += $jmllm;
        $all_jmllk  += $jmllk;
        $all_jmlpr  += $jmlpr;
        $all_jmlpeg += $jmlpeg;

        
        $rs->movenext();
        $tpl->parseConcatDynamic('row');                
    }    

    	/*$sqlf = "SELECT 'UMUM' as desc , 0 as id UNION ALL
				SELECT 'JKN / BPJS' as desc , 1 as id UNION ALL
				SELECT 'KONTRAKTOR' as desc , 2 as id ";*/
		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
					SELECT ifirm_name, ifirm_id FROM insurance_firm
					ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);
		$cbfirm = $rsf->getMenu2('jamin', $jamin, true, 0, true, 'class="textbox" id="jamin"');

	/*$header_penjamin = array();
		$header_penjamin[''] = '';
		$header_penjamin['0'] = 'UMUM';
		$header_penjamin['1'] = 'BPJS';
		$header_penjamin['2'] = 'ASURANSI';*/

		if ($jamin != '') {
			if ($jamin == -1)
				$header_penjamin['-1'] = 'UMUM';
			else
				$header_penjamin[$jamin] = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$jamin);
		} else
			$header_penjamin[''] = 'SEMUA';

		$tpl->assign(array(
	    'VADDTIT'    => $header_penjamin[$jamin],
            'TGL'    => ($this->get_var('mydate')?$this->get_var('mydate'):date('d-m-Y')),
            'TGL2'   => ($this->get_var('mydate2')?$this->get_var('mydate2'):date('d-m-Y')),
            'VDEPT'  => $vdept,
            'CBFIRM'  => $cbfirm,
            'ALL_JMLBR' => $all_jmlbr,
            'ALL_JMLLM' => $all_jmllm,
            'ALL_JMLLK' => $all_jmllk,
            'ALL_JMLPR' => $all_jmlpr,
            'ALL_JMLPEG' => $all_jmlpeg,
            'ALL_JMLTT'  => $all_jmlbr+$all_jmllm,
            'MYSID'  => MYSID
				));

	$this->tpl = $tpl;        
    }

	function sub_pasien_baru_smf($base)
	{
		$tpl = $base->_get_tpl('pasien_baru_smf.html');
		
		$is_excel = $this->get_var('is_excel');
  		if ($is_excel == 1) 
		{
            $disxls ="none";
            $tpl = $base->_get_tpl('pasien_baru_smf_xls.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=pasien_baru_smf_xls-row_'.$row.'.xls');

		}
		$tpl->defineDynamicBlock('row');
		
		$dp  = new dateparse;
    	$yy  = $this->get_var('yy',date('Y'));
    	$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\" id=\"yy\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";
		
		$sql = "SELECT 'Anak' as desc,1 as title
				UNION ALL
				SELECT 'Kebidanan/Ibu' as desc ,2 as title
				UNION ALL
				SELECT 'Perinatalogi/Bayi' as desc,3 as title";
		$rs = $base->dbquery($sql);
		$no=1;
		$bulan=array("","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");//var_dump($bulan);
		$jml = count($bulan);
		$i = 1;
		$baru_jan = $baru_feb = $baru_mar = $baru_apr = $baru_mei = $baru_jun = $baru_jul = $baru_agu = $baru_sep = $baru_okt = $baru_nov = $baru_des = 0;
		$lama_jan = $lama_feb = $lama_mar = $lama_apr = $lama_mei = $lama_jun = $lama_jul = $lama_agu = $lama_sep = $lama_okt = $lama_nov = $lama_des = 0;
		while(!$rs->EOF){
				if($rs->fields['title']==1){
					$add = " AND b.title = 'An.'";
				}else if($rs->fields['title']==2){
					$add = " AND (b.title = 'Nn.' or b.title = 'Ny.')";
				}else{
					$add = " AND (b.title = 'By.' or name_real like('%By.%'))";
				}
				
				for($i=1;$i<$jml;$i++){
					$lastday = $jmlHari = date('t',mktime (0,0,0,$i,1,$yy));
					$start_date = date('Y-m-d',mktime (0,0,0,$i,1,$yy));
					$end_date = date('Y-m-d',mktime (0,0,0,$i,$lastday,$yy));
					
					$sql_hitung = "SELECT SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
										 WHERE x.pid = a.pid AND x.pid <>0) = 1 THEN
													 1
										 ELSE 
													 0
										 END) as baru,
										 SUM(CASE WHEN (SELECT COUNT(x.pid) FROM regpatient x 
										 WHERE x.pid = a.pid AND x.pid <> 0 ) > 1 THEN
													 1
										 ELSE 
													 0
										 END) as lama
									FROM regpatient a,person b 
									WHERE a.pid = b.pid AND a.pid <> 0 AND date(a.reg_date) BETWEEN '$start_date' AND '$end_date' $add";
					$rs_hitung = $base->dbquery($sql_hitung);
					//echo "<pre>$sql_hitung</pre>";
					switch($i)
					{
						case '1': 	$baru_jan=$rs_hitung->fields['baru'];
									$lama_jan=$rs_hitung->fields['lama'];
									//echo $baru_jan;
									break;
						case '2': 	$baru_feb=$rs_hitung->fields['baru'];
									$lama_feb=$rs_hitung->fields['lama'];
									break;
						case '3':	$baru_mar=$rs_hitung->fields['baru'];
									$lama_mar=$rs_hitung->fields['lama'];
									break;
						case '4':	$baru_apr=$rs_hitung->fields['baru'];
									$lama_apr=$rs_hitung->fields['lama'];
									break;
						case '5':	$baru_mei=$rs_hitung->fields['baru'];
									$lama_mei=$rs_hitung->fields['lama'];
									break;
						case '6': 	$baru_jun=$rs_hitung->fields['baru'];
									$lama_jun=$rs_hitung->fields['lama'];
									break;
						case '7':	$baru_jul=$rs_hitung->fields['baru'];
									$lama_jul=$rs_hitung->fields['lama'];
									break;
						case '8':	$baru_agu=$rs_hitung->fields['baru'];
									$lama_agu=$rs_hitung->fields['lama'];
									break;	
						case '9':	$baru_sep=$rs_hitung->fields['baru'];
									$lama_sep=$rs_hitung->fields['lama'];
									break;
						case '10':	$baru_okt=$rs_hitung->fields['baru'];
									$lama_okt=$rs_hitung->fields['lama'];
									break;
						case '11':	$baru_nov=$rs_hitung->fields['baru'];
									$lama_nov=$rs_hitung->fields['lama'];
									break;
						case '12':	$baru_des=$rs_hitung->fields['baru'];
									$lama_des=$rs_hitung->fields['lama'];
									break;
									
						echo $baru_jan;		
					
					}
					
				}
				
			$tot_jan_baru += $baru_jan;
			$tot_jan_lama += $lama_jan;
			$tot_feb_baru += $baru_feb;
			$tot_feb_lama += $lama_feb;
			$tot_mar_baru += $baru_mar;
			$tot_mar_lama += $lama_mar;
			$tot_apr_baru += $baru_apr;
			$tot_apr_lama += $lama_apr;
			$tot_mei_baru += $baru_mei;
			$tot_mei_lama += $lama_mei;
			$tot_jun_baru += $baru_jun;
			$tot_jun_lama += $lama_jun;
			$tot_jul_baru += $baru_jul;
			$tot_jul_lama += $lama_jul;
			$tot_agu_baru += $baru_agu;
			$tot_agu_lama += $lama_agu;
			$tot_sep_baru += $baru_sep;
			$tot_sep_lama += $lama_sep;
			$tot_okt_baru += $baru_okt;
			$tot_okt_lama += $lama_okt;
			$tot_nov_baru += $baru_nov;
			$tot_nov_lama += $lama_nov;
			$tot_des_baru += $baru_des;
			$tot_des_lama += $lama_des;
			
			
			
			$tpl->assignDynamic('row',array(	
				'no'			=> $no++,		
				'vdata'			=> $rs->fields['desc'],
				'vjan_baru'		=> $baru_jan,
				'vjan_lama'		=> $lama_jan,
				'vfeb_baru'		=> $baru_feb,
				'vfeb_lama'		=> $lama_feb,
				'vmar_baru'		=> $baru_mar,
				'vmar_lama'		=> $lama_mar,
				'vapr_baru'		=> $baru_apr,
				'vapr_lama'		=> $lama_apr,
				'vmei_baru'		=> $baru_mei,
				'vmei_lama'		=> $lama_mei,
				'vjun_baru'		=> $baru_jun,
				'vjun_lama'		=> $lama_jun,
				'vjul_baru'		=> $baru_jul,
				'vjul_lama'		=> $lama_jul,
				'vagu_baru'		=> $baru_agu,
				'vagu_lama'		=> $lama_agu,
				'vsep_baru'		=> $baru_sep,
				'vsep_lama'		=> $lama_sep,
				'vokt_baru'		=> $baru_okt,
				'vokt_lama'		=> $lama_okt,
				'vnov_baru'		=> $baru_nov,
				'vnov_lama'		=> $lama_nov,
				'vdes_baru'		=> $baru_des,
				'vdes_lama'		=> $lama_des,
				
        	));
			
			$rs->moveNext();
			$tpl->parseConcatDynamic('row');
		}
		
		$tpl->assign(array(
            'CTAHUN'	=> $tanggil,
            'VTAHUN'   	=> $yy,
            'TANGGAL'  	=> $base->getLang('Tahun'),	
            'vtot_jan_baru'	=> $tot_jan_baru,
			'vtot_jan_lama'	=> $tot_jan_lama,
			'vtot_feb_baru'	=> $tot_feb_baru,
			'vtot_feb_lama'	=> $tot_feb_lama,
			'vtot_mar_baru'	=> $tot_mar_baru,
			'vtot_mar_lama'	=> $tot_mar_lama,
			'vtot_apr_baru'	=> $tot_apr_baru,
			'vtot_apr_lama'	=> $tot_apr_lama,
			'vtot_mei_baru'	=> $tot_mei_baru,
			'vtot_mei_lama'	=> $tot_mei_lama,
			'vtot_jun_baru'	=> $tot_jun_baru,
			'vtot_jun_lama'	=> $tot_jun_lama,
			'vtot_jul_baru'	=> $tot_jul_baru,
			'vtot_jul_lama'	=> $tot_jul_lama,
			'vtot_agu_baru'	=> $tot_agu_baru,
			'vtot_agu_lama'	=> $tot_agu_lama,
			'vtot_sep_baru'	=> $tot_sep_baru,
			'vtot_sep_lama'	=> $tot_sep_lama,
			'vtot_okt_baru'	=> $tot_okt_baru,
			'vtot_okt_lama'	=> $tot_okt_lama,
			'vtot_nov_baru'	=> $tot_nov_baru,
			'vtot_nov_lama'	=> $tot_nov_lama,
			'vtot_des_baru'	=> $tot_des_baru,
			'vtot_des_lama'	=> $tot_des_lama,
			'pasien_baru_smf'	=> $base->getLang('Pasien baru/lama per/SMF'),
            'MYSID'  => MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	 function get_nilai_bpjs($base,$regpid)
	  {
	  	 # AMBIL BPID NYa
	  	  $sql = "SELECT bpid FROM bill_patient where regpid = '".$regpid."'";
	  	  $rs  = $base->dbQuery($sql);

	  	  $get_ina = 0;
	  	  while(!$rs->EOF)
	  	  {
	  	  	   $get_ina += $base->dbGetone("SELECT COALESCE(fn_bpjs_total_inacbg(".$regpid.", ".$rs->fields['bpid']."), 0)");
	  	  	   $rs->moveNext();
	  	  }

	  	  # CEK LEBIH DARI ACUAN ATAU TIDAK Rp 201.000
	  	  	# YA LEBIH 
	  	  		 # dikali 9 persen (%)
	  	    # TIDAK
	  	  		 # 0 
	  	  
	  	  $real_fee_dokter = 0;
	  	  if($get_ina > 201800)
	  	  {
	  	  	 $real_fee_dokter = $get_ina*(9/100);
	  	  }

	  	  return array('inacbg'=>$get_ina,'real_fee_dokter'=>$real_fee_dokter);

	  }

	  function _is_array_list($a,$b){

        for($i=0;$i<count($a);$i++)
        {
          if($a[$i] == $b) return 1;
        }

        return 0;
    }
}
?>
