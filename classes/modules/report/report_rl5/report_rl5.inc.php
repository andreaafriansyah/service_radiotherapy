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
		if($this->get_var('is_excel')) 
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

		$save_to_excel = '<input type="submit" value = "Ekspor Ke Excel" name="is_excel"  class="buttons">';

		$city = $base->dbgetone("SELECT data from configs WHERE confname = 'city'");
        $kode_prov = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_prov'");
        $kode_rs = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_rs'");
        $company_name = $base->dbgetone("SELECT data from configs WHERE confname = 'company_name'");
															  
													
		$tpl->assign(array(
			'TITLE' => '5.1',
			'JUDUL' => $base->getLang('PENGUNJUNG RUMAH SAKIT'),			
			'VBULAN'=> ($this->get_var('is_excel')=='t')?$bulan[$this->get_var('bulan')]:$bln,
			'VTAHUN'=> ($this->get_var('is_excel')=='t')?$this->get_var('tahun'):$tahun,
			'VKBLN'=> $bulan[ltrim($blnx,'0')],			
			'VKTHN'=> $thnx,
			'VJMBR' => $pbaru,
			'VJMLM' => $plama,			
			'VTIPE' => $this->get_var('tipe'),
			'VRS'   => $base->dbGetOne("select data from configs where confname='company_name'"),
			'EXCEL'	=> $save_to_excel,
			'VKODE_RS'					=> $kode_rs,
			'VNAMA_RS' 					=> $company_name,
			'VCITY'						=> $city,
			'VKODE_PROV'				=> $kode_prov,
			'SID'	=> MYSID
		));
		
		$this->info_rs($base, $tpl);
		
		$this->tpl = $tpl;
	}
	
	function sub_rl52_kunjunganrajal($base)
	{
		$bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");
		$nowbln      = date("m");
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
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
		$is_excel_new = $this->get_var('is_excel_new');
		if ($is_excel == "Excel") 
		{
			$this->no_format_money = true;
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
		elseif ($is_excel_new) 
		{
			$this->no_format_money = true;
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl52_kunjungan_rajal.xls');
			$tpl = $base->_get_tpl('rl52kunjunganrajal_xls_new.html');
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
		$tpl->defineDynamicBlock(array('row'));
		$save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="btn btn-default">';
		$save_to_excell = '<input type="submit" value = "Excel New Format" name="is_excel_new"  class="btn btn-default">';

		$city = $base->dbgetone("SELECT data from configs WHERE confname = 'city'");
        	$kode_prov = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_prov'");
	        $kode_rs = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_rs'");
		
		//MAIN SQL
		if($blnx < 10){
		  $blnx = '0'.$blnx;
		}else{
		  $blnx = $blnx;
		}
/*
		$sql   ="SELECT *, 
                (CASE WHEN list_rl_5_2.lrl_id = '-999' THEN (((SELECT COUNT(regpid) FROM (SELECT x.regpid
                	  		 FROM patient_tindakan x 
                			 LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                			 JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('109','112') AND xxx.is_inpatient = 'f' AND xxx.is_discharged = 't' AND TO_CHAR(xxx.reg_date,'YYYY-MM') = '".$thnx."-".$blnx."') AS pasien_tindakan))) 
                	  WHEN list_rl_5_2.lrl_id = '-998' THEN (((SELECT COUNT(regpid) FROM (SELECT x.regpid
                	  		 FROM patient_tindakan x 
                			 LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                			 JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl IN ('3','4') AND xxx.is_inpatient = 'f' AND xxx.is_discharged = 't' AND TO_CHAR(xxx.reg_date,'YYYY-MM') = '".$thnx."-".$blnx."') AS pasien_tindakan))) 
                	  ELSE ((SELECT COUNT(regpid) FROM (SELECT x.regpid
                	  		 FROM patient_tindakan x 
                			 LEFT JOIN poly_tdk_list xx ON (x.ptiid = xx.ptiid)
                			 JOIN regpatient xxx ON (x.regpid = xxx.regpid) WHERE xx.jenis_layanan_rl = list_rl_5_2.lrl_id AND xxx.is_inpatient = 'f' AND xxx.is_discharged = 't' AND TO_CHAR(xxx.reg_date,'YYYY-MM') = '".$thnx."-".$blnx."') AS pasien_tindakan))
                      END) AS jumlah_tindakan
                
                FROM (SELECT a.lrl_id, a.nama_layanan, a.rl_id
                FROM master_layanan_rl a WHERE a.rl_id = '3' AND a.lrl_id IN ('1','5','110','2')
                UNION ALL
                SELECT '-999' AS lrl_id, 'Obstetri & Ginekologi (Ibu Hamil)' AS nama_layanan, '3' AS rl_id
                UNION ALL
                SELECT '-998' AS lrl_id, 'Obstetri & Ginekologi Lainnya' AS nama_layanan, '3' AS rl_id
                UNION ALL
                SELECT a.lrl_id, 
                (CASE WHEN a.nama_layanan = 'Radioterapi' THEN 'Radiologi' 
                	  WHEN a.nama_layanan = 'Pelayanan Rawat Darurat' THEN 'Rawat Darurat'
                      WHEN a.nama_layanan = 'Penatalaksana Pnyguna. NAPZA' THEN 'Napza'
                	  ELSE a.nama_layanan END) AS nama_layanan, a.rl_id
                FROM master_layanan_rl a WHERE a.rl_id = '3' AND a.lrl_id NOT IN ('1','5','110','2',
                '112','4','3','109','23','24','25','26','20','8')) AS list_rl_5_2";
*/
		$sql   ="SELECT *, 
                (SELECT COUNT(regpid) FROM (SELECT xxx.regpid
                            FROM regpatient xxx JOIN department b ON (xxx.current_dept_nr = b.did) WHERE b.spesialist_id = list_rl_5_2.lrl_id AND xxx.is_discharged = 't' AND TO_CHAR(xxx.reg_date,'YYYY-MM') = '".$thnx."-".$blnx."') AS pasien_tindakan) AS jumlah_tindakan
                
                FROM (SELECT a.lrl_id, a.nama_layanan, a.rl_id
                FROM master_layanan_rl a WHERE a.rl_id = '18') AS list_rl_5_2";

		$sql = "SELECT a.lrl_id, a.rl_id, a.nama_layanan,
				COUNT(c.regpid) AS jumlah,
				COUNT(c.regpid) FILTER (WHERE COALESCE(d.sex, c.sex_bebas) = 'm') AS jumlah_l,
				COUNT(c.regpid) FILTER (WHERE COALESCE(d.sex, c.sex_bebas) = 'f') AS jumlah_p
			FROM master_layanan_rl a
			LEFT JOIN department b ON b.spesialist_id = a.lrl_id
			LEFT JOIN regpatient c ON b.did = c.current_dept_nr
				AND EXTRACT(MONTH FROM c.reg_date) = $blnx
				AND EXTRACT(YEAR FROM c.reg_date) = $thnx
			LEFT JOIN person d ON c.pid = d.pid AND c.pid <> 0
			WHERE a.rl_id = '18'
			GROUP BY a.lrl_id";
		$rs  = $base->dbquery($sql);
		$no = 1;
		$tot = 0;
		while(!$rs->EOF)
		{
		  $tpl->assignDynamic('row',array(
				'VNO'	 	            => $no++,
				'VJENISKEGIATAN'	 	=> $rs->fields['nama_layanan'],
				'VJUMLAH'	 	        => $this->format_money($base, $rs->fields['jumlah']),
				'VJUMLAH_L'	 	      => $this->format_money($base, $rs->fields['jumlah_l']),
				'VJUMLAH_P'	 	      => $this->format_money($base, $rs->fields['jumlah_p']),
			));
			$tot += $rs->fields['jumlah'];
			$tot_l += $rs->fields['jumlah_l'];
			$tot_p += $rs->fields['jumlah_p'];
			$tpl->parseConcatDynamic('row');
		  $rs->MoveNext();
		}
		$tpl->assign(array(
			'TITLE'                      => '5.2',
			'EXCEL'	                     => $save_to_excel,
			'JUDUL'                      => 'KUNJUNGAN RAWAT JALAN',
			'VTAHUN'                     => $tahun,
			'VTAHUN2'                    => $thnx,
			'VBULAN2'                    => $blnx,
			'VJMBR'                      => $pbaru,
			'VJMLM'                      => $plama,
			'VBULAN'                     => $bln,
			'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
			'TMLTOT'                     => $this->format_money($base, $tot),
			'TMLTOT_L'                   => $this->format_money($base, $tot_l),
			'TMLTOT_P'                   => $this->format_money($base, $tot_p),
			'EXCELL'					=> $save_to_excell,
			'VKODE_RS'					=> $kode_rs,
			'VCITY'						=> $city,
			'VKODE_PROV'				=> $kode_prov,
		));
		
		
		$this->tpl = $tpl;	   
	}

    function sub_rl52_kunjunganrajal_27Feb2015($base)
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
     
 function sub_rl53_pennyakitranaprajal_04082016($base){

	$is_excel = $this->get_var('is_excel');
	$is_excel_new = $this->get_var('is_excel_new');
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
	}else if($is_excel_new !='' && $tipe == 'inap'){
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=RL_5.3_10_BESAR_Penyakit_Rawat_Inap.xls');
		$tpl = $base->_get_tpl('rl53penyakitranap_xls_new.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
		
	}else if($is_excel_new !='' && $tipe == 'jalan'){
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=RL_5.3_10_BESAR_Penyakit_Rawat_jalan.xls');
		$tpl = $base->_get_tpl('rl53penyakitranap_xls_new_jalan.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
		
	}else
	{
    $tpl = $base->_get_tpl('rl53penyakitranap.html'); 
	}
    
    //add icep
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
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $tahun    .= "<option value=$thn $pilih>$thn</option>";}
    $tahun    .= "</select>";

    $blnx      = ($this->get_var('bulan')=='') ? $nowbln : $this->get_var('bulan');//add icep
    $thnx      = ($this->get_var('tahun')=='') ? $now : $this->get_var('tahun');
    $save_to_excel = '<input type="submit" value = "Excel" name="is_excel"  class="buttons">';
    $save_to_excell = '<input type="submit" value = "Excel New Format" name="is_excel_new"  class="buttons">';



    $tpl->assign(array(
      'EXCEL'	                   => $save_to_excel,
      'VTAHUN'                     => $tahun,
      'VTAHUN2'                     => $thnx,//add icep
      'BLN1'                     => $bln,//add icep
      'VBULAN2'                     => $blnx,//add icep
      'VRS'                        => $base->dbGetOne("select data from configs where confname='company_name'"),
	'EXCELL'						=> $save_to_excell,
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
                                           , sum(case when a.sex='f' then 1 else 0 end) as female
					   , SUM(case when a.is_dead = 't' Then 1 else 0 end) as mati
					   , SUM(case when a.is_dead = 't' Then 0 else 1 end) as hidup
					   , SUM(case when a.is_dead = 't' AND a.sex = 'm' Then 0 else 1 end) as mati_LK
										   , SUM(case when a.is_dead = 't' AND a.sex = 'f' Then 0 else 1 end) as mati_PR
					   , (SELECT count(bb.regpid) FROM patient_icd bb,icd10 cc WHERE bb.icdid=cc.icdid AND  cc.kode = a.kode 
											AND date_part('year', bb.create_time) = ".$thnx." AND date_part('month', bb.create_time) = '".$blnx."') as total_kunjungan
                    			--	(case when a.is_dead = 't' Then count(a.is_dead) ELSE 0 END) as mati,
                    			--	(case when a.is_dead = 'f' Then count(a.is_dead) ELSE 0 END) as hidup
                              from (select d.kode, d.nama, 
                                           (case when b.pid=0 then b.lahir_bebas else c.date_birth end)::timestamp as date_birth, 
                                           (case when b.discharge_date is null then now() 
                                              else b.discharge_date end)::timestamp as discharge_date,
                                           (case when b.pid=0 then b.sex_bebas else c.sex end) as sex,a.is_dead,
                                           c.pid as pid
                    
                              from patient_icd a, regpatient b, person c, icd10 d
                    
                          where a.is_utama=true and a.regpid=b.regpid and 
				---d.penyakit IS TRUE AND
  				b.is_discharged IS TRUE AND
                                      b.pid=c.pid and a.icdid=d.icdid and a.kasus=1 
                                      ".$addSql." and date_part('year', a.create_time) = ".$thnx." AND date_part('month', a.create_time) = '".$blnx."') a
                          group by a.kode, a.nama, a.is_dead) x
                          order by (x.male+x.female) desc limit 10 ";
        // echo "<pre>".$sql."</pre>";
		$rs = $base->dbQuery($sql);
		
        $no =1;
		$city = $base->dbgetone("SELECT data from configs WHERE confname = 'city'");
        $kode_prov = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_prov'");
        $kode_rs = $base->dbgetone("SELECT data from configs WHERE confname = 'kode_rs'");
        $company_name = $base->dbgetone("SELECT data from configs WHERE confname = 'company_name'");

		if($rs->EOF)
        		$tpl->assign('row','');		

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
				'VKODE_PROV' => $kode_prov,
				'VKODE_RS' => $kode_rs,
				'VNAMA_RS' => $company_name,
				'vtotal_all'	=> $rs->fields['male'] + $rs->fields['female'] + $rs->fields['mati_LK'] + $rs->fields['mati_PR'],
				'mati_LK'	=> $rs->fields['mati_LK'],
				'mati_PR'	=> $rs->fields['mati_PR'],
				'VBULAN'	=> $bulan[$blnx],
				'VTAHUN'	=> $thnx,
				'vtotal_kasus'	=> $rs->fields['male'] + $rs->fields['female'],
				'vjum_kun'	=> $rs->fields['total_kunjungan'],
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

                'VNO'   => '',
				'kode' => '',
				'nama' =>'',
				'male' => '',
				'female' => '',
				'hidup' =>'',
				'mati' => '',
				'13' => '',
				'14' => '',
                'PERIODA' => 	$base->getlang('PERIODA'),				
		));
		
		$this->tpl = $tpl;
	    
     }

    function sub_rl53_pennyakitranaprajal ($base) /*{{{*/
    {
     	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
     	$from = $this->get_var('from');

     	if($from=='sub_report') {
	   		//dari Menu : Report >> Laporan Rawat Inap >> Ranap1/Ranap2.... dll >> 10 Penyakit Terbanyak O-Z
	   		if($this->get_var('is_print')=='t') {
				$tpl = $base->_get_tpl('rl534_penyakitipop_new_prn.html');
	   		} else {
				$tpl = $base->_get_tpl('rl534_penyakitipop_new.html');
	   		}
		} else {
	   		//dari Menu : Report >> Laporan RL >> RL 5.3 10 Besar Penyakit Rawat Inap
	   		$tpl = $base->_get_tpl('rl534_penyakitipop.html');
		}

     	$is_excel = $this->get_var('is_excel');
     	if ($is_excel == 'yes') {
        	header('content-type: application/vnd.ms-excel');
					if($this->get_var('tipe') == 'jalan'){
						header('Content-Disposition: attachment; filename=rl54penyakitrajal_xls.xls');
        		$tpl = $base->_get_tpl('rl534_penyakitipop_xls.html');
					}else{
						header('Content-Disposition: attachment; filename=rl53penyakitranap_xls.xls');
						$tpl = $base->_get_tpl('rl534_penyakitipop_inap_xls.html');
					}

        	// CSS. dadan 2006-08-31
        	$filename   = $base->kcfg['basedir']."/images/style.css";
        	$fd         = fopen ($filename, "r");
        	$css        = fread ($fd, filesize ($filename));

        	fclose ($fd);
        	$tpl->assign('STYLE.CSS' , $css);

        	$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
    	}

    	$dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $tipe = $this->get_var('tipe', 'inap');
        $is_inp = ($tipe == 'inap') ? 't' : 'f';
        $m = @intval($this->get_var('m', date('m')));
        $y = $this->get_var('y', date('Y'));
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
	$room_id = $this->get_var('room_id');
        $ifirm_id = $this->get_var('ifirm_id');
        $doc_id = $this->get_var('doc_id');
        $icd_name = $this->get_var('icd_name');

		#$tgl_baru1 = ($this->get_var('tgl1') ? $this->get_var('tgl1') : date('d-m-Y'));
        #$tgl_baru2 = ($this->get_var('tgl2') ? $this->get_var('tgl2') : date('d-m-Y'));
        $tgl_baru1 = $this->get_var('mydate', date('d-m-Y'));
        $tgl_baru2 = $this->get_var('mydate2', date('d-m-Y'));

	$addSQL = "";
	//	if ($from == 'sub_report')
	//        $addSQL .= " AND DATE(a.create_time) BETWEEN '$tgl1' AND '$tgl2'";
	//	else
	//		$addSQL .= " AND DATE_PART('MONTH', a.create_time) = $m AND DATE_PART('YEAR', a.create_time) = $y";

        if ($room_id)
        	$addSQL .= " AND (CASE WHEN b.is_inpatient = 't' THEN
        						(SELECT room_prefix FROM vhotel_allbed WHERE hbid = b.current_bed_nr)
        					ELSE
        						'RAWAT JALAN'
        					END) = '$room_id'";

        if ($ifirm_id != '') {
        	if ($ifirm_id == -1)
	        	$addSQL .= " AND COALESCE(b.ifirm_id, 0) = 0";
	        else
	        	$addSQL .= " AND COALESCE(b.ifirm_id, 0) = ".$ifirm_id;
        }

	$addSQL .=  ($doc_id!='') ? " AND b.doctor_id=$doc_id ": "" ;
	$addSQL2 .=  ($icd_name!='') ? " AND (a.kode ILIKE '%$icd_name%' OR a.nama ILIKE '%$icd_name%' )": "" ;

        $sql = "SELECT xx.kode, xx.nama, xx.klm, xx.klf, xx.kl, xx.kdm, xx.kdf, xx.kd,xx.kasus_l,xx.kasus_p
		FROM (SELECT a.kode, a.nama, SUM(b.klm) AS klm, SUM(b.klf) AS klf, SUM(b.kl) AS kl, SUM(b.kdm) AS kdm,
			 SUM(b.kdf) AS kdf, SUM(b.kd) AS kd,SUM(b.kasus_l) as kasus_l,SUM(b.kasus_p) as kasus_p
		      FROM icd10 a
			 INNER JOIN (SELECT a.icdid,
					COUNT(CASE WHEN b.reg_status <> 'dead' AND 
					   (CASE WHEN b.pid = 0 THEN b.sex_bebas ELSE c.sex END) = 'm' THEN a.icdid END) AS klm,
					COUNT(CASE WHEN b.reg_status <> 'dead' AND 
					   (CASE WHEN b.pid = 0 THEN b.sex_bebas ELSE c.sex END) = 'f' THEN a.icdid END) AS klf,
					COUNT(CASE WHEN b.reg_status <> 'dead' THEN a.icdid END) AS kl,
					COUNT(CASE WHEN b.reg_status = 'dead' AND
					   (CASE WHEN b.pid = 0 THEN b.sex_bebas ELSE c.sex END) = 'm' THEN a.icdid END) AS kdm,
					COUNT(CASE WHEN b.reg_status = 'dead' AND
					   (CASE WHEN b.pid = 0 THEN b.sex_bebas ELSE c.sex END) = 'f' THEN a.icdid END) AS kdf,
					COUNT(CASE WHEN b.reg_status = 'dead' THEN a.icdid END) AS kd,
					COUNT(CASE WHEN a.kasus = 1 AND c.sex = 'm' THEN a.icdid END) as kasus_l,
					COUNT(CASE WHEN a.kasus = 1 AND c.sex = 'f' THEN a.icdid END) as kasus_p
				     FROM patient_icd a, regpatient b, person c
				     WHERE b.regpid = a.regpid AND c.pid = b.pid AND a.is_utama IS TRUE AND b.is_inpatient = '$is_inp'
					AND DATE(a.create_time) BETWEEN '$tgl_baru1' AND '$tgl_baru2'
					$addSQL
				     GROUP BY a.icdid) b ON (b.icdid = a.icdid)
		      WHERE 1=1 AND NOT kode ~* '^Z|^R|^O8[02]' $addSQL2
		      GROUP BY a.kode, a.nama) xx
		ORDER BY (xx.klm + xx.klf + xx.kl + xx.kdm + xx.kdf + xx.kd) DESC, xx.kode LIMIT 10";
		// $this->myprint_r($sql);
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNU'		=> $no++,
				'VNDP'		=> $rs->fields['kode'],
				'VGPP'		=> $rs->fields['nama'],
				'VPKHMJKM'	=> $rs->fields['klm'],
				'VPKHMJKF'	=> $rs->fields['klf'],
				'VPKMMJKM'	=> $rs->fields['kdm'],
				'VPKMMJKF'	=> $rs->fields['kdf'],
				'JPKHL'		=> $rs->fields['kl'],
				'JPKHD'		=> $rs->fields['kd'],
				'VJML_L'	=> $rs->fields['kasus_l'],
				'VJML_P'  => $rs->fields['kasus_p'],
				'VJML_LP'  =>  $rs->fields['kasus_l']+$rs->fields['kasus_p'],
				'VJML_ALL'  => $rs->fields['klm'] + $rs->fields['klf'] + $rs->fields['kdm'] + $rs->fields['kdf'],
				'DISP_RANAP' => ($tipe == 'inap') ? '' : 'none',
        'DISP_RAJAL' => ($tipe == 'jalan') ? '' : 'none',
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

        $monthnamelong = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus",  "September", "Oktober", "November", "Desember");
    	$this->_infors($base, $tpl);

    	if ($is_inp == 't')
    		$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY room_id ORDER BY room_id";
    	else
    		$sqlr = "SELECT 'RAWAT JALAN' AS ruang, 'RAWAT JALAN' AS room_id";

    	$rsr = $base->dbQuery($sqlr);

    	$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION
    			SELECT ifirm_name, ifirm_id FROM insurance_firm
    			ORDER BY ifirm_name";
    	$rsf = $base->dbQuery($sqlf);

	$sql_dokter = "SELECT a.nama,a.pid FROM list_dokter a WHERE a.is_dead='f' AND a.is_discharged='f' ORDER BY a.nama";
	$rs_dokter = $base->dbQuery($sql_dokter);
	$cb_dokter = $rs_dokter->getMenu2("doc_id",$doc_id,true,false,0,"id='doc_id'");

    	$tpl->assign(array(
            'VTIPE'		=> $tipe,
            'TITLE'		=> ($tipe == 'inap') ? $base->getLang('Formulir RL 5.3') : $base->getLang('Formulir RL 5.4'),
            'SUBTITLE'	=> ($tipe == 'inap') ? $base->getLang('Daftar 10 Besar Penyakit Rawat Inap') : $base->getLang('Daftar 10 Besar Penyakit Rawat Jalan'),
            'KODE_RS'	=> $base->getLang('Kode RS'),
            'NAMA_RS'	=> $base->getLang('Nama RS'),
            'PERIODE'	=> $base->getLang('Periode'),
            'BLN'		=> '<select name="m" id="m">'.$dp->get_combo_option_month_long($m)."</select>",
            'VBLN'		=> $monthnamelong[$m],
            'THN'		=> '<select name="y" id="y">'.$dp->get_combo_option_year($y, 2016, date('Y')).'</select>',
            'VTHN'		=> $y,
	    'TGL'    	=> $tgl_baru1,
            'TGL2'    	=> $tgl_baru2,
            'VTGL1'		=> $tgl1,
            'VTG1'		=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))),
            'VTGL2'		=> $tgl2,
            'VTG2'		=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))),
	    'ROOM'		=> $base->getLang('Ruangan'),
            'CBROOM'	=> $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"'),
	    'VROOM'	=> $room_id,
            'FIRM'		=> $base->getLang('Penjamin'),
            'CBFIRM'	=> $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
            'VIEW'		=> $base->getLang('View'),
            'NU'		=> $base->getLang('No. Urut'),
            'NDP'		=> $base->getLang('No. Daftar Terperinci'),
            'GPP'		=> $base->getLang('Golongan Penyebab Penyakit'),
            'PKHMJK'	=> $base->getLang('Pasien Keluar Hidup Menurut Jenis Kelamin'),
            'PKMMJK'	=> $base->getLang('Pasien Keluar Mati Menurut Jenis Kelamin'),
            'JPKH'		=> $base->getLang('Jumlah Pasien Keluar Hidup'),
            'JPKM'		=> $base->getLang('Jumlah Pasien Keluar Mati'),

	    'CB_DOKTER'	=> $cb_dokter,
	    'VICD_NAME'	=> $icd_name,
	    'URL_PRINT'	=> str_replace("&is_print=t", "", $_SERVER["QUERY_STRING"])."&is_print=t",
            'SID'		=> MYSID,
						'DISP_RANAP' => ($tipe == 'inap') ? '' : 'none',
						'DISP_RAJAL' => ($tipe == 'jalan') ? '' : 'none',	
        ));

    	$this->tpl = $tpl;
    } /*}}}*/
}
?>
