<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
  * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class report_rl5 extends report
{
	var $tpl = "";
	var $modname = "Report RL5";
	var $errormsg="";

	//parameter 'base' is a caller class that extends base class
	function report_rl5(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report_rl5: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report_rl: no submenu '$submenu' function");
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
	
	function sub_rl51_pengunjung_lama($base)
	{		
		if($this->get_var('exc')=='t') 
		{
			$tpl = $base->_get_tpl('rl51pengunjung_exc.html');			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl51.xls');
		} 
		else
			$tpl = $base->_get_tpl('rl51pengunjung.html');       
    
		$bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
		$nowbln      = date("m");
		
		$bln = "<select name='bulan' style=' font-size:11px'>";
		for($y=1;$y<=12;$y++)
		{    
			if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
			$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
		}
		$bln .= "</select>";

		$now      = date("Y");
		$tahun    =  "<select name=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++)
		{
			if($this->get_var('tahun') =='' && $thn == $now) 
			{
				$pilih="selected";
			} 
			elseif($thn==$this->get_var('tahun'))
			{ 
				$pilih="selected";
			}
			else
			{
				$pilih="";
			}
			
			$tahun    .= "<option value=$thn $pilih>$thn</option>";
		}
		$tahun    .= "</select>";
	
		$blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');
		$thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');

		$pbaru        = $base->dbGetOne("SELECT COUNT(x.pid) as jumlah
								FROM (
								SELECT a.pid, COUNT(b.regpid) as jml
								FROM person a
									LEFT JOIN regpatient b ON b.pid=a.pid AND b.pid > 0 
								WHERE DATE_PART('month', a.create_time) = '".$blnx."' AND DATE_PART('year', a.create_time) = '".$thnx."'
								GROUP BY a.pid
								HAVING COUNT(b.regpid) = 1
									) x ");
							  
		$plama        = $base->dbGetOne("SELECT COUNT(x.pid) as jumlah
								FROM (
								SELECT a.pid, COUNT(b.regpid) as jml
								FROM person a
									LEFT JOIN regpatient b ON b.pid=a.pid AND b.pid > 0 
								WHERE DATE_PART('month', a.create_time) = '".$blnx."' AND DATE_PART('year', a.create_time) = '".$thnx."'
								GROUP BY a.pid
								HAVING COUNT(b.regpid) > 1
									) x ");
															  
													
		$tpl->assign(array(
			'TITLE' => '5.1',
			'JUDUL' => $base->getLang('PENGUNJUNG RUMAH SAKIT'),			
			'VBULAN'=> $bln,			
			'VTAHUN'=> $tahun,
			'VKBLN'=> $bulan[ltrim($blnx,'0')],			
			'VKTHN'=> $thnx,
			'VJMBR' => $pbaru,
			'VJMLM' => $plama,			
			'VTIPE' => $this->get_var('tipe'),
			'SID'	=> MYSID
		));
		
		$this->info_rs($base, $tpl);
		
		$this->tpl = $tpl;
	}

	function sub_rl51_pengunjung($base)
	{		
		if($this->get_var('exc')=='t') 
		{
			$tpl = $base->_get_tpl('rl51pengunjung_xls.html');			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl51.xls');
		} 
		else
			$tpl = $base->_get_tpl('rl51pengunjung.html');       
    
		$bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
		$nowbln      = date("m");
		
		$bln = "<select name='bulan' id='bulan' style=' font-size:11px'>";
		for($y=1;$y<=12;$y++)
		{    
			if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
			$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
		}
		$bln .= "</select>";

		$now      = date("Y");
		$tahun    =  "<select name=tahun id=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++)
		{
			if($this->get_var('tahun') =='' && $thn == $now) 
			{
				$pilih="selected";
			} 
			elseif($thn==$this->get_var('tahun'))
			{ 
				$pilih="selected";
			}
			else
			{
				$pilih="";
			}
			
			$tahun    .= "<option value=$thn $pilih>$thn</option>";
		}
		$tahun    .= "</select>";
	
		$blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');
		$thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');

		$pbaru        = $base->dbGetOne("SELECT COUNT(x.pid) as jumlah
								FROM (
								SELECT a.pid, COUNT(b.regpid) as jml
								FROM person a
									LEFT JOIN regpatient b ON b.pid=a.pid AND b.pid > 0 
								WHERE DATE_PART('month', a.create_time) = '".$blnx."' AND DATE_PART('year', a.create_time) = '".$thnx."'
								GROUP BY a.pid
								HAVING COUNT(b.regpid) = 1
									) x ");
							  
		$plama        = $base->dbGetOne("SELECT COUNT(x.pid) as jumlah
								FROM (
								SELECT a.pid, COUNT(b.regpid) as jml
								FROM person a
									LEFT JOIN regpatient b ON b.pid=a.pid AND b.pid > 0 
								WHERE DATE_PART('month', a.create_time) = '".$blnx."' AND DATE_PART('year', a.create_time) = '".$thnx."'
								GROUP BY a.pid
								HAVING COUNT(b.regpid) > 1
									) x ");
															  
													
		$tpl->assign(array(
			'TITLE' => '5.1',
			'JUDUL' => $base->getLang('PENGUNJUNG RUMAH SAKIT'),			
			'VBULAN'=> ($this->get_var('exc')=='t')?$bulan[$this->get_var('bulan')]:$bln,
			'VTAHUN'=> ($this->get_var('exc')=='t')?$this->get_var('tahun'):$tahun,
			'VKBLN'=> $bulan[ltrim($blnx,'0')],			
			'VKTHN'=> $thnx,
			'VJMBR' => $pbaru,
			'VJMLM' => $plama,			
			'VTIPE' => $this->get_var('tipe'),
			'VRS'   => $base->dbGetOne("select data from configs where confname='company_name'"),
			'SID'	=> MYSID
		));
		
		$this->info_rs($base, $tpl);
		
		$this->tpl = $tpl;
	}
	
    function sub_rl52_kunjunganrajal($base)
	{		
		$bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
		$nowbln      = date("m");
		
		$bln = "<select name='bulan' style=' font-size:11px'>";
		for($y=1;$y<=12;$y++)
		{    
			if($this->get_var('bulan') =='' && $y == $nowbln)
			{
				$pilih="selected";
			} 
			elseif($y==$this->get_var('bulan'))
			{ 
				$pilih="selected";
			}
			else
			{
				$pilih="";
			}
			$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
		}
		$bln .= "</select>";
		
		$now      = date("Y");
		$tahun    =  "<select name=tahun style=' font-size:11px'>";
		for($thn=2009; $thn<=$now; $thn++)
		{
			if($this->get_var('tahun') =='' && $thn == $now)
			{
				$pilih="selected";
			}
			elseif($thn==$this->get_var('tahun'))
			{
				$pilih="selected";
			}
			else
			{
				$pilih="";
			}			
			$tahun    .= "<option value=$thn $pilih>$thn</option>";
		}
		$tahun    .= "</select>";
		
		$blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');
		$thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');
		
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == "Excel") 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl52_kunjungan_rajal.xls');
			$tpl = $base->_get_tpl('rl52kunjunganrajal_xls.html');       
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('rl52kunjunganrajal.html');       
		}
		
		$save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';
		
		
		//MAIN SQL
		
		$sql   ="SELECT count (a.pid)
		FROM 	regpatient a, department b
		WHERE	a.current_dept_nr = b.did
		--AND b.dept_type = '0'
		AND a.is_inpatient = 'f'
		AND date_part('year', a.reg_date) = '".$thnx."'
		AND date_part('month', a.reg_date) = '".$blnx."'
		AND a.current_dept_nr=";
		
		
		$tpl->assign(array(
				'TITLE'                      => '5.2',
				'EXCEL'	                   => $save_to_excel,
				'JUDUL'                      => 'KUNJUNGAN RAWAT JALAN',
				'VTAHUN'                     => $tahun,
				'VTAHUN2'                     => $thnx,
				'VBULAN2'                     => $blnx,
				'VJMBR'                      => $pbaru,
				'VJMLM'                      => $plama,
				'VBULAN'                     => $bln,
				'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
				//mulai
				'JMLOBGYN'                   => $base->dbGetOne("".$sql."8"),
				'JMLBEDAH'                   => $base->dbGetOne("".$sql."20"),
				'JMLUGD'                     => $base->dbGetOne("".$sql."18"),
				'JMLNEOTAL'                  => $base->dbGetOne("".$sql."10"),
				'JMLNEOTAL2'                 => '-',
				'JMLOBGYN2'                  => '-',
				'KB'                         => '',
				'BEDAHSARAF'                 => $base->dbGetOne("".$sql."91"),
				'SARAF'                      => '-',
				'JIWA'                       => '-',
				'NAPZA'                      => '-',
				'PSIKOLOGI'                  => '-',
				'JMLTHT'                     => $base->dbGetOne("".$sql."86"),
				'JMLMATA'                    => $base->dbGetOne("".$sql."9"),
				'JMLKULITKELAMIN'            => $base->dbGetOne("".$sql."14"),
				'JMLGIGIMULUT'               => $base->dbGetOne("".$sql."4"),
				'JMLGERIATRI'                => '-',
				'JMLKARDIOLOGI'              => '-',
				'JMLRADIOLOGI'               => $base->dbGetOne("".$sql."16"),
				'JMLORTHOPEDI'               => $base->dbGetOne("".$sql."68"),
				'JMLPARU'                    => $base->dbGetOne("".$sql."153"),
				'JMLKUSTA'                   => '-',
				'JMLUMUM'                    => $base->dbGetOne("".$sql."43"),
				'JMLREHABMEDIK'              => $base->dbGetOne("".$sql."23"),
				'JMLAKUPUNGTUR'              => $base->dbGetOne("".$sql."157"),
				'JMLKONSULGIZI'              => $base->dbGetOne("".$sql."61"),
				'JMLDAYCARE'                 => $base->dbGetOne("".$sql."26"),
				'JMLLAINLAIN'                => $base->dbGetOne("SELECT count (a.pid)
												FROM 	regpatient a, department b
												WHERE	a.current_dept_nr = b.did
												--AND b.dept_type = '0'
												AND a.is_inpatient = 'f'
												AND date_part('year', a.reg_date) = '".$thnx."'
												AND date_part('month', a.reg_date) = '".$blnx."'
												AND a.current_dept_nr NOT IN(8,20,18,10,91,86,9,14,4,16,68,153,43,23,157,61,26)"),
				'TMLTOT'                  => $base->dbGetOne("SELECT count (a.pid)
												FROM 	regpatient a, department b
												WHERE	a.current_dept_nr = b.did
												--AND b.dept_type = '0'
												AND a.is_inpatient = 'f'
												AND date_part('year', a.reg_date) = '".$thnx."'
												AND date_part('month', a.reg_date) = '".$blnx."'
											   "),
				'JMLDLM'                     => '',
		));
		
		
		$this->tpl = $tpl;
	}   
     
 function sub_rl53_pennyakitranaprajal($base){

	$is_excel = $this->get_var('is_excel');
	$tipe = $this->get_var('tipe'); # tipe rawat jalan / inap
	if ($is_excel == "Excel") 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rl53penyakitranap_xls.xls');
		$tpl = $base->_get_tpl('rl53penyakitranap_xls.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
    $tpl = $base->_get_tpl('rl53penyakitranap.html'); 
	}
   
	$bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
	$nowbln      = date("m");
	
	$bln = "<select name='bulan' id='bulan' style=' font-size:11px'>";
	for($y=1;$y<=12;$y++)
	{    
		if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
		$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
	}
	$bln .= "</select>"; 
    $now      = date("Y");
    $tahun    =  "<select name=tahun style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $tahun    .= "<option value=$thn $pilih>$thn</option>";}
    $tahun    .= "</select>";

    $thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');
    $save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';
    $data_bulan = $this->get_var('bulan',$nowbln);

    $tpl->assign(array(
      'EXCEL'	                   => $save_to_excel,
      'VTAHUN'                     => $tahun,
      'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
            ));

    
		$dp = new dateparse;

		$tpl->defineDynamicBlock('row');
		
		# get variable
        
		$rep = $this->get_var('rep'); # tipe laporan tahunan / harian
		$yy = $this->get_var('yy'); # laporan tahuan
		$tgl1 = $this->get_var('tgl1', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl1 = explode('-', $tgl1);
		$tgl1 = $arr_tgl1['2'].'-'.$arr_tgl1['1'].'-'.$arr_tgl1['0'];
		$tgl2 = $this->get_var('tgl2', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl2 = explode('-', $tgl2);
		$tgl2 = $arr_tgl2['2'].'-'.$arr_tgl2['1'].'-'.$arr_tgl2['0'];
		$tinggi = $this->get_var('tinggi');
		
		if($tipe=="jalan") {
			$addSql .= " and b.is_inpatient=false";
                $tpl->assign(array(
                      'tipe'                      => 'jalan',
                      'VTAHUNXLS'                  => $thnx,
                	  'TITLE'                      => '5.4',
                	  'JUDUL'                      => 'Daftar 10 Besar Penyakit Rawat Jalan',
                ));            
		}else {
			$addSql .= " and b.is_inpatient=true";
                $tpl->assign(array(
                      'tipe'                      => 'inap',
                	  'TITLE'                      => '5.3',
                      'VTAHUNXLS'                  => $thnx,
                	  'JUDUL'                      => 'Daftar 10 Besar Penyakit Rawat Inap',
                ));            
		}
		
		
		$sql = "        
                    select x.*
                          from (select a.kode, a.nama
                                           , sum(case when a.sex='m' then 1 else 0 end) as male
                                           , sum(case when a.sex='f' then 1 else 0 end) as female,
                    						(case when a.is_dead = 't' Then count(a.is_dead) ELSE 0 END) as mati,
                    						(case when a.is_dead = 'f' Then count(a.is_dead) ELSE 0 END) as hidup
                              from (select d.kode, d.nama, 
                                           (case when b.pid=0 then b.lahir_bebas else c.date_birth end)::timestamp as date_birth, 
                                           (case when b.discharge_date is null then now() 
                                              else b.discharge_date end)::timestamp as discharge_date,
                                           (case when b.pid=0 then b.sex_bebas else c.sex end) as sex,a.is_dead,
                                           c.pid as pid
                    
                              from patient_icd a, regpatient b, person c, icd10 d
                    
                          where a.is_utama=true and a.regpid=b.regpid and 
                                      b.pid=c.pid and a.icdid=d.icdid and a.kasus=1 
                                      ".$addSql." and date_part('year', a.create_time) = ".$thnx." AND date_part('month', a.create_time) = ".$data_bulan.") a
                          group by a.kode, a.nama, pid,a.is_dead) x
                          order by (x.male+x.female) desc limit 10 ";
	//	echo "<pre>$sql</pre>";
		$rs = $base->dbQuery($sql);
		
        $no =1;
		while (!$rs->EOF)
		{

			$tpl->assignDynamic('row', array(
                'VNO'   => $no++,
				'kode' => $rs->fields['kode'],
				'nama' => $rs->fields['nama'],
				'male' => $rs->fields['male'],
				'female' => $rs->fields['female'],
				'hidup' => $rs->fields['hidup'],
				'mati' => $rs->fields['mati'],
				'13' => $rs->fields['male'] + $rs->fields['female'],
				'14' => '-',				
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
		$company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
		$phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
		$province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

		$tpl->assign(array(
				'VCOMPANY'  => $company,
				'VADDRESS'  => $address,
				'PHONEFAX'  => 'Phone/Fax',
				'VPHONE'    => $phone,
				'VCITY'     => $city,
				'VPROV'     => $province
		));
		
		$tpl->assign(array(
			'KASUS BARU MENURUT SEX' => $base->getlang('KASUS BARU MENURUT SEX'),
			'GOLONGAN SEBAB-SEBAB SAKIT' => $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R' => $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU' => $base->getlang('KASUS BARU'),
			'MENURUT SEX' => $base->getlang('MENURUT SEX'),
			'JUMLAH' => $base->getlang('JUMLAH'),
			'TYPE_PASIEN' => $base->getlang('TIPE PASIEN'),			
			'MORBIDITAS' => $base->getLang('Morbiditas')." of ",
			'hr' => $base->getLang('hari'),
			'L' => $base->getLang('L'),
			'P' => $base->getLang('P'),
			'JNSPASIEN' => $tipe==1 ? $base->getLang('Rawat Jalan') : $base->getLang('Rawat Inap'),
			'VPERIODE' => $this->get_var('rep') == 'daily' ? $dp->dbtstamp2string($tgl1) .' - '. $dp->dbtstamp2string($tgl2) : $dp->monthname[1].' - '.$dp->monthname[12].' '.$yy,
			'BLN1'	=> ($this->get_var('exc')=='t')?$bulan[$data_bulan]:$bln,
                'VNO'   => '',
				'kode' => '',
				'nama' =>'',
				'male' => '',
				'female' => '',
				'hidup' =>'',
				'mati' => '',
				'13' => '',
				'14' => '',				
		));
		
		$this->tpl = $tpl;
	    
     }
             
}
?>
