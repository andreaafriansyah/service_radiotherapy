<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
*/
loadClass('dateparse');
class report extends modules
{
	var $tpl = "";
	var $modname = "Report";
	var $errormsg="";
  var $icd_db_attributes = array(
      0 =>'0',
      1 =>'1',
      2 =>'1_4',
      3 =>'5_9',
      4 =>'10_14',
      5 =>'15_19',
      6 =>'20_24',
      7 =>'25_29',
      8 =>'30_34',
      9 =>'35_39',
      10 =>'40_44',
      11 =>'45_49',
      12 =>'50_54',
      13 =>'55_59',
      14 =>'60_65',
      15 =>'65'
      ); //luki
  var $icd_view_cols = array(
      array(0,0,'0'), //0<28 hr
      array(1,1,'1'), //28hr<X<1thn
      array(2,2,'1_4'), //1-4 thn
      array(3,4,'5_14'), //5-14
      array(5,6,'15_24'),   //15-24
      array(7,10,'25_44'),  //25-44
      array(11,14,'45_65'), //45-65
      array(15,15,'65') //65< ..
      );
	//parameter 'base' is a caller class that extends base class
	function report(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("report_list.html");
    
    $this->info_rs($base, $tpl);
    $tpl->assign(array(
          'IMG'=>'images/hotel_flow.png',
          'SID' => MYSID,
		  
		  'Laporan_Dalam_Bentuk_Angka'							=>	$base->getLang('Laporan Dalam Bentuk Angka'),
		  'Laporan_Rawat_Jalan'									=>	$base->getLang('Laporan Rawat Jalan'),
		  'Sensus_Harian_Pasien_Rawat_Jalan'					=>	$base->getLang('Sensus Harian Pasien Rawat Jalan'),
		  'Rekapitulasi_Data_Kunjungan_Pasien_per_Poliklinik'	=>	$base->getLang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
		  'Rekapitulasi_Jumlah_Kunjungan_Poliklinik_Per_Wilayah'=>  $base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
		  'Rekapitulasi_Data_Kunjungan_Pasien_per_Dokter'		=>	$base->getLang('Rekapitulasi Data Kunjungan Pasien per Dokter'),
		  'Rekapitulasi_Data_Kunjungan_IGD_per_Dokter'			=>	$base->getLang('Rekapitulasi Data Kunjungan IGD per Dokter'),
		  'Rekapitulasi_Pasien_Rawat_Jalan'						=>	$base->getLang('Rekapitulasi Pasien Rawat Jalan'),
		  'Rekapitulasi_Pasien_Rujukan_Rawat_Jalan'				=>	$base->getLang('Rekapitulasi Pasien Rujukan Rawat Jalan'),
		  'Tingkat_Morbiditas_Pasien_(RL2b)'					=>	$base->getLang('Tingkat Morbiditas Pasien (RL2b)'),
		  'Tingkat_Survey_Lan_(RL2b1)'							=>	$base->getLang('Tingkat Surveylan (RL2b1)'),
		  'Laporan Penyakit Terbesar'							=>  $base->getLang('Laporan Penyakit Terbesar'),
		  'Laporan_Rawat_Inap'									=>	$base->getLang('Laporan Rawat Inap'),
		  'Sensus_Harian_Pasien_Rawat_Inap'						=>	$base->getLang('Sensus Harian Pasien Rawat Inap'),
		  'Sensus_Harian_Pasien_Rawat_Inap_per_Bulan'			=>	$base->getLang('Sensus Harian Pasien Rawat Inap per Bulan'),
		  'Rekapitulasi_Pasien_Rujukan_Rawat_Inap'				=>	$base->getLang('Rekapitulasi Pasien Rujukan Rawat Inap'),	  		  'Rekapitulasi_Kunjungan_Imunisasi'					=>  $base->getLang('Rekapitulasi Kunjungan Imunisasi'),
		  'Data_Pasien_Rawat_Inap'								=>	$base->getLang('Data Pasien Rawat Inap'),
		  'Laporan_Pasien_Yang_Sudah_Pulang'					=>	$base->getLang('Laporan Pasien Yang Sudah Pulang'),
		  'Tingkat_Morbiditas_Pasien_(RL2a)'					=>	$base->getLang('Tingkat Morbiditas Pasien (RL2a)'),
		  'Tingkat_Survey_Lan(RL2a1)'							=>	$base->getLang('Tingkat Surveylan (RL2a1)'),
		  'Tingkat_Penyakit_Tertinggi'							=>	$base->getLang('Tingkat Penyakit Tertinggi'),
		  'Sensus_Harian_Kegiatan_IGD'							=>	$base->getLang('Sensus Harian Kegiatan IGD'),
		  'Report RL1'											=>  $base->getlang('Report RL1'),
		  
		  'Laporan_Lainnya'														=>	$base->getLang('Laporan Lainnya'),
		  'Laporan Harian Kunjungan Pasien'														=>	$base->getLang('Laporan Harian Kunjungan Pasien'),		  
		  'Laporan_Rekapitulasi_Harian_Perbandingan_Data_Kinerja_Profesional'	=>	$base->getLang('Laporan Rekapitulasi Harian Perbandingan Data Kinerja Profesional'),
		  'Laporan_Tagihan_Pasien_Medical_Check_Up(MCU)Perusahaan'				=>	$base->getLang('Laporan Tagihan Pasien Medical Check Up(MCU)Perusahaan'),
		  'Laporan Tipe Kunjungan'=>$base->getLang('Laporan Tipe Kunjungan'),
		  //'Rekapan_Kunjungan_Perusahaan_Rekanan_Rumah_Sakit_Ibu_dan_Anak_Brawijaya'	=>	$base->getLang('Rekapan Kunjungan Perusahaan Rekanan Rumah Sakit Ibu dan Anak Brawijaya'),
		  'Laporan_Medical_Check_Up_Per_Dokter'									=>	$base->getLang('Laporan Medical Check Up Per Dokter'),
		  'Rekapitulasi_Pasien_Perusahaan'										=>	$base->getLang('Rekapitulasi Pasien Perusahaan'),
		  
		  'Laporan_Dalam_Bentuk_Grafik'											=>	$base->getLang('Laporan Dalam Bentuk Grafik'),
		  'Grafik_Trend_Kunjungan_Poliklinik'									=>	$base->getLang('Grafik Trend Kunjungan Poliklinik'),
		  'Grafik_Perbandingan_Kunjungan_Poliklinik'							=>	$base->getLang('Grafik Perbandingan Kunjungan Poliklinik'),
		  'Grafik_Trend_Statistik_Rawat_Inap'									=>	$base->getLang('Grafik Trend Statistik Rawat Inap'),
		  'Grafik_Perbandingan_Kunjungan_Pasien_Perusahaan'						=>	$base->getLang('Grafik Perbandingan Kunjungan Pasien Perusahaan'),
		  
        ));
    $this->tpl =& $tpl;
  }/*}}}*/



  function sub_report_imunisasi($base)/*{{{*/
  {
  	$tpl=$base->_get_tpl('report_kunjungan_imunisasi.html');
  	$tpl->defineDynamicBlock('row');
	
	//$base->db->debug=true;
  	// ----------- BEGIN DATE ------------- //
				
		$thn = $this->get_var('y1',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$dp = new dateparse;
		
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
			
		$sql="SELECT C.icdid,A.icddid,A.diagnosa_name FROM icd_diagnosa A
       		  INNER JOIN icd10 B ON A.icddid=B.icddid
       		  INNER JOIN patient_icd C ON B.icdid=C.icdid
             		WHERE A.is_imunisasi='t' AND TO_CHAR(C.create_time,'YYYY') ='$thn' 
						GROUP BY A.icddid,A.diagnosa_name,C.icdid";
		$rs=$base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','Data Tidak Ditemukan');
		
		
		$no=1;
		while(!$rs->EOF)
		{
			$icdid=$rs->fields['icdid'];
			
			$sq="SELECT TO_CHAR(A.create_time,'mm') AS bulan FROM patient_icd A WHERE A.icdid='$icdid'";
			$rq=$base->dbquery($sq);
			
			
			
			$jum_jan=0;
			$jum_feb=0;
			$jum_mar=0;
			$jum_apr=0;
			$jum_mei=0;
			$jum_jun=0;
			$jum_jul=0;
			$jum_aug=0;
			$jum_sep=0;
			$jum_okt=0;
			$jum_nov=0;
			$jum_des=0;
			$jum_total=0;
			
			while(!$rq->EOF)
			{
				$bulan=$rq->fields['bulan'];
							
				
				switch($bulan)
				{
					case '01': $jum_jan+=1;
							   $all_jun+=$jum_jan;
							   break;
					case '02': $jum_feb+=1;
							   $all_feb+=1;
							   break;
					case '03': $jum_mar+=1;
							   $all_mar+=1;
							   break;
					case '04': $jum_apr+=1;
							   $all_apr+=1;
							   break;
					case '05': $jum_mei+=1;
							   $all_mei+=1;
							   break;
					case '06': $jum_jun+=1;
							   $all_jun+=1;
							   break;
					case '07': $jum_jul+=1;
							   $all_jul+=1;
							   break;
					case '08': $jum_aug+=1;
							   $all_aug+=1;
							   break;
					case '09': $jum_sep+=1;
							   $all_sep+=1;
							   break;
					case '10': $jum_okt+=1;
							   $all_okt+=1;
							   break;
					case '11': $jum_nov+=1;
							   $all_nov+=1;
							   break;
					case '12': $jum_des+=1;
							   $all_des+=1;
							   break;
				}
				
				$jum_total=$jum_jan+$jum_feb+$jum_mar+$jum_apr+$jum_mei+$jum_jun+$jum_jul+$jum_aug+$jum_sep+$jum_okt+$jum_nov+$jum_des;
				
				$rq->MoveNext();
			}
			
			
				
				$tpl->assignDynamic('row',array(
            			'vn'=>$no,
						'vimunisasi'=>$rs->fields['diagnosa_name'],
						'v1'=>($jum_jan>0?$jum_jan:''),
						'v2'=>($jum_feb>0?$jum_feb:''),
						'v3'=>($jum_mar>0?$jum_mar:''),
						'v4'=>($jum_apr>0?$jum_apr:''),
						'v5'=>($jum_mei>0?$jum_mei:''),
						'v6'=>($jum_jun>0?$jum_jun:''),
						'v7'=>($jum_jul>0?$jum_jul:''),
						'v8'=>($jum_aug>0?$jum_aug:''),
						'v9'=>($jum_sep>0?$jum_sep:''),
						'v10'=>($jum_okt>0?$jum_okt:''),
						'v11'=>($jum_nov>0?$jum_nov:''),
						'v12'=>($jum_des>0?$jum_des:''),
						'vtot'=>($jum_total>0?$jum_total:''),
						
						));
      				
					
					$tpl->parseConcatDynamic('row');	
			
			$jum_all_total+=$jum_total;	
			$no+=1;
			$rs->MoveNext();
		}
		
		
		// ---------- END DATE -------------- //
  
        $this->info_rs($base, $tpl);
  		$tpl->assign(array(
			'jan'=>$base->getLang('Jan'),
			'feb'=>$base->getLang('feb'),
			'mar'=>$base->getLang('mar'),
			'apr'=>$base->getLang('apr'),
			'mei'=>$base->getLang('mei'),
			'jun'=>$base->getLang('jun'),
			'jul'=>$base->getLang('Jul'),
			'agust'=>$base->getLang('agust'),
			'sept'=>$base->getLang('sept'),
			'okt'=>$base->getLang('okt'),
			'nov'=>$base->getLang('Nov'),
			'des'=>$base->getLang('Des'),
			'area'=>$base->getLang('area'),
			'no.'=>$base->getLang('no.'),
			'REKAPITULASI_JUMLAH_KUNJUNGAN_POLIKLINIK_PER_WILAYAH'=>$base->getLang('REKAPITULASI JUMLAH KUNJUNGAN POLIKLINIK PER WILAYAH'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getLang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Periode'=>$base->getLang('Periode'),
			'Tampil'=>$base->getLang('Tampil'),
			'Tutup'=>$base->getLang('Tutup'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'IMUNISASI'=>$base->getLang('Imunisasi'),
			'REKAPITULASI_KUNJUNGAN_IMUNISASI'=>$base->getLang('Rekapitulasi Kunjungan Imunisasi'),
			'Total'=>$base->getLang('Total'),
			'al1'=>($all_jan>0?$all_jan:''),
			'al2'=>($all_feb>0?$all_feb:''),
			'al3'=>($all_mar>0?$all_mar:''),
			'al4'=>($all_apr>0?$all_apr:''),
			'al5'=>($all_mei>0?$all_mei:''),
			'al6'=>($all_jun>0?$all_jun:''),
			'al7'=>($all_jul>0?$all_jul:''),
			'al8'=>($all_aug>0?$all_aug:''),
			'al9'=>($all_sep>0?$all_sep:''),
			'al10'=>($all_okt>0?$all_okt:''),
			'al11'=>($all_nov>0?$all_nov:''),
			'al12'=>($all_des>0?$all_des:''),
			'vltot'=>($jum_all_total>0?$jum_all_total:''),
			
			));
		
  
  
  
  	$this->tpl=$tpl;
  
  }/*}}}*/

  function sub_laporan_penyakit_terbesar($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_penyakit_terbesar.html');	
  	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	//$base->db->debug=true;
	$dept=$this->get_var('dept',-1);
	
	//print 'Dept : ' . $dept . '<br>';
	
	$d	= $this->get_var('d',1);				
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
	$end = $yy."-".$mm."-".$dd;
  	
	$sql="SELECT name_short,did FROM department ORDER BY name_short";
	$rs=$base->dbquery($sql);
	$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
	
	$tpl->assign(array(
		'D'			=> $dp->get_combo_option_date($date1[0]),
		'M'			=> $dp->get_combo_option_month_long($m),
		'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DD'		=> $dp->get_combo_option_date($dd),
		'MM'		=> $dp->get_combo_option_month_long($mm),
		'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		'VJML'		=> $this->format_money($base,$total_all),
		'VDEPT'		=> $dept2,
		));
	
	$sq="SELECT C.icdid,A.icddid,B.diagnosa_name FROM icd10_dept A INNER JOIN icd_diagnosa B ON A.icddid=B.icddid
         INNER JOIN icd10 C ON B.icddid=C.icddid INNER JOIN patient_icd D ON D.icdid=C.icdid WHERE date(D.create_time) 
		 BETWEEN '".$start."' AND '".$end."' AND A.did='$dept' GROUP BY C.icdid,A.icddid,B.diagnosa_name";
	$rq=$base->dbquery($sq);
	
	if($rq->EOF)
		$tpl->assign('row','Data Tidak Ditemukan');
	
	$no=1;
	$all_jum=0;
	
	while(!$rq->EOF)
	{
		$icdid=$rq->fields['icdid'];
		$sb="SELECT count(A.paid) FROM patient_icd A WHERE A.icdid='$icdid'";
		$jml=$base->dbGetOne($sb);
		
		$all_jum+=$jml;
		
		$tpl->assignDynamic('row',array(
			'VNO'  		=>$no,
			'VDIAGNOSA' =>$rq->fields['diagnosa_name'],
			'VJUMLAH'  	=>$jml,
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

  function sub_lap_tipe_kunjungan($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_tipe_kunjungan.html');	
  	$tpl->defineDynamicBlock('row');
  
  	$vtipe=$this->get_var('trtype',0);
	$visit_tipe=$this->get_var('VISIT',0);
  	$dp = new dateparse;
		
	
	$d	= $this->get_var('d',1);				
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
	$end = $yy."-".$mm."-".$dd;
  	
	
	
		$sel="";
		if($vtipe!=0)
		{
			if($vtipe==1)
				$sel.=" AND A.is_inpatient='t'";
			else
				$sel.=" AND A.is_inpatient='f'";	
		}
		
		if($vtipe!=0)
		{
			if($vtipe==1)
				$sel2.=" AND B.is_inpatient='t'";
			else
				$sel2.=" AND B.is_inpatient='f'";	
		}
  				
				
		$sqh="SELECT A.pid FROM regpatient A WHERE true $sel GROUP BY A.pid";
		$rh=$base->dbquery($sqh);
		
		$MAX=0;
		while(!$rh->EOF)
		{
			$pid_2=$rh->fields['pid'];
			
			$count_sql="SELECT count(A.regpid) FROM regpatient A WHERE A.pid='$pid_2' $sel";
			$jum_count=$base->dbGetOne($count_sql);
					
			if($MAX<=$jum_count)
				$MAX=$jum_count;
			
			
			$rh->MoveNext();		
		}
		
		$jml=$MAX;
		
		if($vtipe==0)
		{
			$option.="<option value=0 ></option>";		
		}	
				
		if($jml!=0)
		{
			$a=1;
			while($a<=$jml)
			{
				if($this->get_var('VISIT')==$a)
					$select="SELECTED";
				else
					$select="";
				
				
				if($vtipe==1)	
					$option.="<option value=$a $select>A $a</option>";			
				else
					$option.="<option value=$a $select>V $a</option>";
					
				$a+=1;
			}
		
			$tpl->assign('VISIT',$option);
		}
			
		
	$sql="SELECT '".$base->getLang('Rawat Inap')."' AS VT ,1 AS trtype UNION
		  SELECT '".$base->getLang('Rawat Jalan')."' AS VT,2 AS trtype ORDER BY trtype";
		  
  	$rst = $base->dbquery($sql);
    $vtipe2 = $rst->getMenu2('trtype',$vtipe,true,0,true,'class="textbox" onChange="window.location.replace(\'?mod=lap_tipe_kunjungan&trtype=\'+this.value+\'\');"');
  
  	  
  	$tpl->assign(array(
		'D'			=> $dp->get_combo_option_date($date1[0]),
		'M'			=> $dp->get_combo_option_month_long($m),
		'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DD'		=> $dp->get_combo_option_date($dd),
		'MM'		=> $dp->get_combo_option_month_long($mm),
		'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		'VJML'		=> $this->format_money($base,$total_all),
		'VTIPE'		=> $vtipe2,
		));
  
  	 	
		$sn="SELECT B.pid,B.is_inpatient,A.regpid,A.doctor_id,A.current_dept_nr
       		 FROM view_count_patient B INNER JOIN regpatient A ON A.pid=B.pid 
			 WHERE count='$visit_tipe'  $sel2 AND date(A.reg_date) BETWEEN '".$start."' AND '".$end."' $sel ORDER BY B.pid";
	
		$rn=$base->dbquery($sn);
		
		//echo $sn;
		if($rn->EOF)
			$tpl->assign('row','Data Tidak Ditemukan');
		
		$no=1;
		
		$pid_satu="";		
		$temp_no=0;
		while(!$rn->EOF)
		{
			$pid_cek2=$rn->fields['pid'];
				
			// ======================== BEGIN CEK PASIEN DI LUAR TANGGAL BATASAN ======================= //
				
				$sq_c="SELECT A.regpid FROM regpatient A WHERE A.pid='$pid_cek2' AND (A.reg_date<'".$start."'
       or A.reg_date>'".$end."')";
				$hasil_pid=$base->dbGetOne($sq_c);
				
				if($hasil_pid!='')
				{
					if($pid_satu!=$pid_cek2)
					{
						if($no==1)
							$tpl->assign('row','Data Tidak Ditemukan');
													
						$pid_satu==$pid_cek2;
						$rn->MoveNext();
						continue;
					}
					else
					{
						if($rn->Movelast())
							$tpl->assign('row','Data Tidak Ditemukan');
							
						$rn->MoveNext();
						continue;
					}		
				}
								
				// ======================== END CEK PASIEN DI LUAR TANGGAL BATASAN ======================== //	
				
						
				// ---------------- BEGIN CEK NAMA DOKTER ------------- //
		
					$doc_id=$rn->fields['doctor_id'];
				
					if($doc_id!='')
					{
						$sql2="SELECT A.nama FROM list_dokter A WHERE A.pid='$doc_id'";
						$nama=$base->dbGetOne($sql2);
					}
					else
						$nama='-';
			
				// ---------------- END CEK NAMA DOKTER ------------- //	
			
			
			
			
				// ---------------- BEGIN CEK DEPARTMENT ------------- //
			
					$dept=$rn->fields['current_dept_nr'];
				
					if(dept!='')
					{
						$sq_2="SELECT A.name_formal FROM department A WHERE A.did='$dept'";
						$nama_dept=$base->dbGetOne($sq_2);
					}
					else
						$nama_dept='';
		
				// ---------------- END CEK DEPARTEMENT -------------- //	
			
			
			
			
			
				// ---------------- BEGIN NAMA --------------- //
				
					$pid_=$rn->fields['pid'];
					$sq_nama="SELECT A.name_real FROM person A WHERE A.pid='$pid_'";
					$nama_pasien=$base->dbGetOne($sq_nama);
				
				
				// ---------------- END NAMA ---------------- //				
				
				
				$tpl->assignDynamic('row',array(
						 'VNO'  		=>$no,
						 'Vnoreg'   	=>$this->get_admit_key($rn->fields['regpid']),
						 'Vnorm'  		=>$this->get_admit_key($rn->fields['pid']),
						 'Vnama'  		=>$nama_pasien,
						 'Vnama_dok'    =>$nama,
						 'Vunit_pel' 	=>$nama_dept,
                           	));
						  
      				$tpl->parseConcatDynamic('row');
			
			
			$no+=1;
			$rn->MoveNext();
		}
	
  
  	$tpl->assign(array(
		'Laporan Tipe Kunjungan'=>$base->getLang('Laporan Tipe Kunjungan'),
		'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
		'Tipe_Kunjungan'=>$base->getLang('Tipe Kunjungan'),
		'Tampil'=>$base->getLang('Tampil'),
		'Tutup'=>$base->getLang('Tutup'),
		'No Reg'=>$base->getlang('no registrasi'),
		'No.Rekam'=>$base->getLang('No.Rekam Medis'),
		'Nama_Pasien'=>$base->getLang('nama pasien'),
		'Nama_Dokter'=>$base->getLang('nama dokter'),
		'Unit_Pelayanan'=>$base->getLang('Unit_Pelayanan'),
		));
  
  	$this->tpl = $tpl;
	
  }/*}}}*/

  function sub_menu_report($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Report List')   => '?mod=report&' .SID,
			$base->getLang('Report Keuangan')   => '?mod=report_keuangan&' .SID
				     );

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
          'AHREF' => $v,
          'TITLE' => $k));
			$tpl->parseConcatDynamic('lst');
		}
          
    $this->tpl =& $tpl;
  }/*}}}*/

	//=====Sensus Harian Pasien Rawat Inap Antara per-Hari Jam 00:00 s/d 24:00===
  function sub_sensus_rawatinap($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap.html');
    $tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5'));
		$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $hcid=$this->get_var('hcid');
    if (!$hcid) $hcid=1;
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);
    //untk tgl search
    $tgls = "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('TGL',$tgls);
    //utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
    			'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class=textbox"')
          ));
    //utk row1
    $sql = "SELECT a.pid,e.is_discharged,e.regpid,a.name_real,a.name_marga,e.current_bed_nr,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis FROM person a,regpatient e WHERE (
         a.pid=e.pid AND
         e.reg_date LIKE '$tgl_key%' AND
         e.is_inpatient='t'
         )";
    $rs = $base->dbquery($sql);
    $diisi=FALSE;
    if ($rs->EOF)
    {
      $diisi=TRUE;
      $tpl->assignDynamic('row1',array(
                          'VNO1'  =>      '1',
                          'VNMPASIEN1'    =>      '&nbsp;',
                          'VRM1'  =>      '&nbsp;',
                          'VRC1'  =>      '&nbsp;',
                          'VJAMINAN1'     =>      '&nbsp;',
                          'VDOK1' =>      '&nbsp;',
                          'VDIAG1'        =>      '&nbsp;'
                          ));
      $tpl->parseConcatDynamic('row1');
    }
    $no1=0;
    while (!$rs->EOF)
    {
      $regpid=$rs->fields['regpid'];
      $discharged=$rs->fields['is_discharged'];
      $curr=$rs->fields['current_bed_nr'];
      switch ($rs->fields['financial_class_nr'])
      {
      	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
        case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
        case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
      }
      //ambil ruangan pertama yg dimasukin
      $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND z.hbid=a.hbid AND a.hrid=b.hrid AND b.hcid=c.hcid) ORDER BY z.pbuid";
      $rs_cek = $base->dbquery($sql);
      if (!$rs_cek->EOF) // >=1
      {
        if ($rs_cek->fields['hcid']==$hcid)
        {
          $diisi=TRUE;
          $no1++;
          $tpl->assignDynamic('row1',array(
                'VNO1'  => $no1,
                'VNMPASIEN1'    =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                'VRM1'  => $this->get_medical_record_id($rs->fields['pid']),
                'VRC1'  => $rs_cek->fields['rc'],
                'VJAMINAN1'   =>  $base->getLang($jaminan),
                'VDOK1' =>  $rs->fields['doctor'],
                'VDIAG1'  => $rs->fields['referrer_diagnosis']
                ));
           $tpl->parseConcatDynamic('row1');
         }
       }
       else
       {
         $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM regpatient z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND a.hbid=$curr AND a.hrid=b.hrid AND b.hcid=c.hcid)";
         $rs_cek = $base->dbquery($sql);
         if ($rs_cek->fields['hcid']==$hcid)
         {
           $diisi=TRUE;
           $no1++;
           $tpl->assignDynamic('row1',array(
                   'VNO1'  =>   $no1,
                   'VNMPASIEN1'  => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                   'VRM1'  =>  $this->get_medical_record_id($rs->fields['pid']),
                   'VRC1'  =>  $rs_cek->fields['rc'],
                   'VJAMINAN1'  => $base->getLang($jaminan),
                   'VDOK1' => $rs->fields['doctor'],
                   'VDIAG1'  =>  $rs->fields['referrer_diagnosis']
                   ));
            $tpl->parseConcatDynamic('row1');
          }
        }
        $rs->MoveNext();
		}
    if (!$diisi)
    {
      $tpl->assignDynamic('row1',array(
            'VNO1'  =>      '1',
            'VNMPASIEN1'    =>      '&nbsp;',
            'VRM1'  =>      '&nbsp;',
            'VRC1'  =>      '&nbsp;',
            'VJAMINAN1'     =>      '&nbsp;',
            'VDOK1' =>      '&nbsp;',
            'VDIAG1'        =>      '&nbsp;'
            ));
       $tpl->parseConcatDynamic('row1');
     }
     //utk row2
     $sql = "SELECT a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
            a.pid=e.pid AND
            e.current_bed_nr=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            d.hcid=$hcid AND
            e.is_discharged='t' AND
            e.discharge_date LIKE '$tgl_key%' AND
            e.reg_status<>'dead' AND
            e.is_inpatient='t' AND
            f.hbid=e.current_bed_nr AND e.regpid=f.regpid
            )";
     $rs = $base->dbquery($sql);
     if ($rs->EOF)
     {
       $tpl->assignDynamic('row2',array(
             'VNMPASIEN2'    =>      '&nbsp;',
             'VRM2'  =>   '&nbsp;',
             'VRC2'  =>    '&nbsp;',
             'VJAMINAN2' =>  '&nbsp;',
             'VDOK2' =>  '&nbsp;',
             'VDIAG2'  => '&nbsp;',
             'VTGL_MSK2' => '&nbsp;',
             'VLM_RAWAT2' => '&nbsp;'
             ));
        $tpl->parseConcatDynamic('row2');
      }
      $no2=0;
      while (!$rs->EOF)
      {
         $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
         switch ($rs->fields['financial_class_nr'])
         {
           case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
           case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
           case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
         }
         $no2++;
         $tpl->assignDynamic('row2',array(
                'VNMPASIEN2'  => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                'VRM2'  => $this->get_medical_record_id($rs->fields['pid']),
                'VRC2'  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
                'VJAMINAN2'  =>  $base->getLang($jaminan),
                'VDOK2' => $rs->fields['doctor'],
                'VDIAG2' => $rs->fields['referrer_diagnosis'],
                'VTGL_MSK2' => $dt->dbtstamp2string($rs->fields['start_date']),
                'VLM_RAWAT2' => $lm_rawat.' Jam'
          ));
          $tpl->parseConcatDynamic('row2');
          $rs->MoveNext();
      }
      //utk row3
      $sql = "SELECT a.pid,e.reg_status,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,(SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=f.hbid) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
            a.pid=e.pid AND
            f.hbid=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            e.regpid=f.regpid AND
            e.is_inpatient='t'
           ) ORDER BY f.pbuid";
      $rs = $base->dbquery($sql);
      $diisi=FALSE;
      if ($rs->EOF)
      {
        if ($rs->EOF)
        {
          $diisi=TRUE;
          $tpl->assignDynamic('row3',array(
                'VNO3'  =>      '1',
                'VNMPASIEN3'    =>      '&nbsp;',
                'VRM3'  =>      '&nbsp;',
                'VRC3'  =>      '&nbsp;',
                'VJAMINAN3'     =>      '&nbsp;',
                'VDOK3' =>      '&nbsp;',
                'VDIAG3'        =>      '&nbsp;',
                'VDARI3'        =>      '&nbsp;'
           ));
           $tpl->parseConcatDynamic('row3');
         }
       }
			$no3=0;
      $first=TRUE;$done=TRUE;			
      $regpid=0;
      $hrid=0;
      while (!$rs->EOF)
      {
      	switch ($rs->fields['financial_class_nr'])
        {
        	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
          case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
          case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
        }
        if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&(substr($rs->fields['start_date'],0,10)==$tgl_key))
        {
        	$diisi=TRUE;
          $no3++;
          $tpl->assignDynamic('row3',array(
                   'VNO3'  =>      $no3,
                   'VNMPASIEN3' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                   'VRM3' => $this->get_medical_record_id($rs->fields['pid']),
                   'VRC3'  =>  $rs->fields['rc'],
                   'VJAMINAN3'   =>  $base->getLang($jaminan),
                   'VDOK3' => $rs->fields['doctor'],
                   'VDIAG3'  =>  $rs->fields['referrer_diagnosis'],
                   'VDARI3'  =>  $dari_rc
                  ));
          $tpl->parseConcatDynamic('row3');
					$done=TRUE;
        }
        $dari_rc = $rs->fields['rc'];
        $regpid = $rs->fields['regpid'];
        $hrid = $rs->fields['hrid'];
				if ((substr($rs->fields['exit_date'],0,10)==$tgl_key)&&(!$done))
        {
        	//cek curr
          $sql = "SELECT a.pid,e.current_bed_nr,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,(SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                a.pid=e.pid AND
                e.regpid=$regpid AND
                e.current_bed_nr=b.hbid AND
                b.hrid=c.hrid AND
                c.hcid=d.hcid AND
                d.hcid=$hcid AND
                e.is_inpatient='t' AND
                b.start_booked LIKE '$tgl_key%'
            		)";
          $rs_cek = $base->dbquery($sql);
          if ((!$rs_cek->EOF)&&($rs_cek->fields['hrid']!=$hrid))
          {
          	switch ($rs_cek->fields['financial_class_nr'])
            {
            	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
              case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
              case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
            }
            $diisi=TRUE;
            $no3++;
            $tpl->assignDynamic('row3',array(
                   'VNO3'  =>      $no3,
                   'VNMPASIEN3' => ucwords($rs_cek->fields['name_real'].' '.$rs_cek->fields['name_marga']),
                   'VRM3' => $this->get_medical_record_id($rs_cek->fields['pid']),
                   'VRC3'  =>  $rs_cek->fields['rc'],
                   'VJAMINAN3'   =>  $base->getLang($jaminan),
                   'VDOK3' => $rs_cek->fields['doctor'],
                   'VDIAG3'  =>  $rs_cek->fields['referrer_diagnosis'],
                   'VDARI3'  =>  $dari_rc
                  ));
	          $tpl->parseConcatDynamic('row3');
          }
        }
        $first = FALSE;
				$done=FALSE;
        $rs->MoveNext();
      }      
      if (!$diisi)
      {
      	$tpl->assignDynamic('row3',array(
                 'VNO3'  => '1',
                 'VNMPASIEN3' =>'&nbsp;',
                 'VRM3'  => '&nbsp;',
                 'VRC3'  =>  '&nbsp;',
                 'VJAMINAN3'  => '&nbsp;',
                 'VDOK3' => '&nbsp;',
                 'VDIAG3'  => '&nbsp;',
                 'VDARI3'  => '&nbsp;'
                 ));
        $tpl->parseConcatDynamic('row3');
      }
      //utk row4
      $sql = "SELECT a.pid,e.current_bed_nr,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,(SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=f.hbid) AS rc,(f.exit_date-f.start_date) AS lama_rawat FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
                        a.pid=e.pid AND
                        f.hbid=b.hbid AND
                        b.hrid=c.hrid AND
                        c.hcid=d.hcid AND
                        e.regpid=f.regpid AND
                        e.is_inpatient='t'
                        ) ORDER BY f.pbuid DESC";
         $rs = $base->dbquery($sql);
         $diisi=FALSE;
         if ($rs->EOF)
         {
           if ($rs->EOF)
           {
             $diisi=TRUE;
             $tpl->assignDynamic('row4',array(
                   'VNMPASIEN4' => '&nbsp;',
                   'VRM4'  =>  '&nbsp;',
                   'VRC4'  => '&nbsp;',
                   'VJAMINAN4' => '&nbsp;',
                   'VDOK4' => '&nbsp;',
                   'VDIAG4' => '&nbsp;',
                   'VKE4'  => '&nbsp;',
                   'VTGL_MSK4' => '&nbsp;',
                   'VLM_RAWAT4' => '&nbsp;'
                   ));
             $tpl->parseConcatDynamic('row3');
           }
         }
        $first=TRUE;
        $regpid=0;
        $hrid=0;
        $no4=0;
        while (!$rs->EOF)
        {
        	$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
          switch ($rs->fields['financial_class_nr'])
          {
          	case '1' : $jaminan='Asuransi'; break;
            case '2' : $jaminan='Perusahaan'; break;
            case '3' : $jaminan='Bayar Cash'; break;
          }
          if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&(substr($rs->fields['exit_date'],0,10)==$tgl_key))
          {
          	$diisi=TRUE;
            $no4++;
            $tpl->assignDynamic('row4',array(
               				'VNMPASIEN4' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                      'VRM4' => $this->get_medical_record_id($rs->fields['pid']),
                      'VRC4' => $rs->fields['rc'],
                      'VJAMINAN4' => $base->getLang($jaminan),
                      'VDOK4' => $rs->fields['doctor'],
                      'VDIAG4' => $rs->fields['referrer_diagnosis'],
                      'VKE4' => $ke_rc,
                      'VTGL_MSK4' => $rs->fields['start_date'],
                      'VLM_RAWAT4' => $lm_rawat.' Jam'
                      ));
          	$tpl->parseConcatDynamic('row4');
            $no++;
          }
          $ke_rc = $rs->fields['rc'];
          $regpid = $rs->fields['regpid'];
          $hrid = $rs->fields['hrid'];
          if ((substr($rs->fields['exit_date'],0,10)==$tgl_key)&&($rs->fields['hcid']==$hcid))
          {
          	//cek curr
            $sql = "SELECT (SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                    a.pid=e.pid AND
                    e.regpid=$regpid AND
                    e.current_bed_nr=b.hbid AND
                    b.hrid=c.hrid AND
                    c.hcid=d.hcid AND
                    e.is_inpatient='t' AND
                    e.is_discharged='f'
                    )";
            $rs_cek = $base->dbquery($sql);
            if (!$rs_cek->EOF)
            {
            	switch ($rs->fields['financial_class_nr'])
              {
              	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
                case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
                case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
              }
              $diisi=TRUE;
              $no4++;
              $tpl->assignDynamic('row4',array(
                       'VNMPASIEN4' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                       'VRM4'  => $this->get_medical_record_id($rs->fields['pid']),
                       'VRC4'  => $rs->fields['rc'],
                       'VJAMINAN4' =>  $base->getLang($jaminan),
                       'VDOK4' =>  $rs->fields['doctor'],
                       'VDIAG4'  => $rs->fields['referrer_diagnosis'],
                       'VKE4'  => $rs_cek->fields['rc'],
                       'VTGL_MSK4' =>  $rs->fields['start_date'],
                       'VLM_RAWAT4'  =>  $lm_rawat.' Jam'
                       ));
              $tpl->parseConcatDynamic('row4');
            }
          }
          $first = FALSE;
          $rs->MoveNext();
        }
        if (!$diisi)
        {
           $tpl->assignDynamic('row4',array(
                 'VNMPASIEN4' => '&nbsp;',
                 'VRM4'  => '&nbsp;',
                 'VRC4'  => '&nbsp;',
                 'VJAMINAN4'=> '&nbsp;',
                 'VDOK4' => '&nbsp;',
                 'VDIAG4'  => '&nbsp;',
                 'VKE4'  => '&nbsp;',
                 'VTGL_MSK4' => '&nbsp;',
                 'VLM_RAWAT4' => '&nbsp;'
                 ));
           $tpl->parseConcatDynamic('row4');
         }
         //utk TEMPAT TIDUR
         //---kapasitas
         $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE c.hrid=d.hrid AND d.hcid=a.hcid AND (c.create_time<'$tgl_key' OR c.create_time~~'$tgl_key%')) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
         $rs = $base->dbquery($sql);
         $tpl->assign('VKAPASITAS',intval($rs->fields['jml_bed']));
         //---tersedia
         $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND (c.create_time<'$tgl_key' OR c.create_time~~'$tgl_key%')) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
         $rs = $base->dbquery($sql);
         $tpl->assign('VTERSEDIA',intval($rs->fields['jml_bed']));
         //utk TGL
         $tpl->assign(array(
                 'VTGL'  =>  $d,
                 'VBLN'  =>  $m,
                 'VTAHUN'  =>  $y
                 ));
        //utk row5
        $sql = "SELECT a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
                        a.pid=e.pid AND
                        e.current_bed_nr=b.hbid AND
                        b.hrid=c.hrid AND
                        c.hcid=d.hcid AND
                        d.hcid=$hcid AND
                        e.is_discharged='t' AND
                        e.discharge_date LIKE '$tgl_key%' AND
                        e.reg_status LIKE 'dead' AND
                        e.is_inpatient='t' AND
                        f.hbid=e.current_bed_nr AND e.regpid=f.regpid
                        )";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $tpl->assignDynamic('row5',array(
          			'VNMPASIEN5'    =>      '&nbsp;',
                'VRM5'  =>      '&nbsp;',
                'VJAMINAN5'     =>      '&nbsp;',
                'VDOK5' =>      '&nbsp;',
                'VDIAG5'        =>      '&nbsp;',
                'VTGL_MSK5'     =>      '&nbsp;',
                'VLM_RAWAT_A5'  =>      '&nbsp;',
                'VLM_RAWAT_B5'  =>      '&nbsp;'
                ));
          $tpl->parseConcatDynamic('row5');
        }
        $no5=0;
        while (!$rs->EOF)
        {
          $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
          ($lm_rawat>=48)?($lm_rawat2=$lm_rawat.' Jam'):($lm_rawat1=$lm_rawat.' Jam');
          switch ($rs->fields['financial_class_nr'])
          {
            case '1' : $jaminan='Asuransi'; break;
            case '2' : $jaminan='Perusahaan'; break;
            case '3' : $jaminan='Bayar Cash'; break;
          }
          $no5++;
          $tpl->assignDynamic('row5',array(
          		'VNMPASIEN5'  =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
              'VRM5'  => $this->get_medical_record_id($rs->fields['pid']),      
              'VJAMINAN5' =>  $base->getLang($jaminan),
              'VDOK5' => $rs->fields['doctor'],
              'VDIAG5'    => $rs->fields['referrer_diagnosis'],
              'VTGL_MSK5'  =>  $dt->dbtstamp2string($rs->fields['start_date']),
              'VLM_RAWAT_A5'  =>  $lm_rawat1,
              'VLM_RAWAT_B5'  =>  $lm_rawat2
              ));
          $tpl->parseConcatDynamic('row5');
          $rs->MoveNext();
     }
     //utk REKAPITULASI
		 $d1=$d-1;$d2=$d+1;		 
		 $tstamp = mktime(date('G'),0,0,$m,$d1,$y);
     $tgl_key1 = date('Y-m-d',$tstamp);
		 $tstamp = mktime(date('G'),0,0,$m,$d2,$y);
     $tgl_key2 = date('Y-m-d',$tstamp);
     
		 $sql = "SELECT a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e WHERE a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid AND a.reg_date<'{$tgl_key}' AND (a.discharge_date>'{$tgl_key}' OR a.discharge_date~~'{$tgl_key}%' OR a.discharge_date IS NULL)
ORDER BY e.name_real";
     $rs = $base->dbquery($sql);
		 $jmlpas=0;
		 while (!$rs->EOF)
		 {
			 $regpid = $rs->fields['regpid'];
			 //cek histori sipasien
			 $sql = "SELECT a.* FROM patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d WHERE a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=$hcid AND (a.exit_date>'{$tgl_key2}'	OR a.exit_date~~'{$tgl_key}%')";
			 $rs_cek = $base->dbquery($sql);
			 if (!$rs_cek->EOF)
			 {
				 $jmlpas++;
			 }
			 else
			 {
				 if (($rs->fields['hcid']==$hcid)&&($rs->fields['start_booked']<$tgl_key))
				 {
					 $jmlpas++;
				 }
			 }			 
			 $rs->MoveNext();
		 }
		 $p_awal	=$this->_patient_sebelum($base,$hcid,$tgl_key);
		 $p_msk	=$this->_patient_masuk($base,$hcid,$tgl_key,$tgl_key);
		 $p_krl	=$this->_patient_keluar($base,$hcid,$tgl_key,$tgl_key);
         $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
     $tpl->assign(array(
              'COMPANY'       => strtoupper($company),
              'VJMLP_SBLM'    => $p_awal,
              'VJMLP_MSK'     => $p_msk['msk'],
              'VJMLP_MSKPDH'  => $p_msk['pin'],
              'VJMLP123'      => $p_msk['pin']+$p_msk['msk']+$p_awal,
              'VJMLP_KLHDP'   => $p_krl['hdp'],
              'VJMLP_KLPDH'   => $p_krl['dpin'],
              'VJMLP_MATI'    => $p_krl['mtk2']+$p_krl['mtl2'],
              'VJMLP567'      => $p_krl['hdp']+$p_krl['dpin']+$p_krl['mtk2']+$p_krl['mtl2'],
              'VJMLP'					=> (($p_msk['pin']+$p_msk['msk']+$p_awal)-($p_krl['hdp']+$p_krl['dpin']+$p_krl['mtk2']+$p_krl['mtl2']))
              ));
     //utk JML.NURSE&JML.DOKTER
		 $tpl->assign(array(
					 'VNPAGI'	=>	'&nbsp;',
					 'VNSORE'	=>	'&nbsp;',
					 'VNMLM'	=>	'&nbsp;',
					 'VDPAGI'	=>	'&nbsp;',
					 'VDSORE'	=>	'&nbsp;',
					 'VDMLM'	=>	'&nbsp;'
					 ));	
		 
		 
		 
		 
		 
		 
		 
		 
	$tpl->assign(array(
		'Tanggal'			=>$base->getlang('Tanggal'),
		'Instalasi/Ruangan'	=>$base->getlang('Instalasi/Ruangan'),
		'SENSUS_HARIAN_PASIEN'=>$base->getlang('SENSUS HARIAN PASIEN')." of ",
		'RAWAT_INAP'		=>$base->getlang('RAWAT INAP'),
		'JUMLAH'			=>$base->getlang('JUMLAH'),
		'PAGI'				=>$base->getlang('PAGI'),
		'SORE'				=>$base->getlang('SORE'),
		'MALAM'				=>$base->getlang('MALAM'),
		'Pasien_Masuk_rawat_Dari_TPP_Rawat_INAP'=>$base->getlang('Pasien Masuk Rawat Dari TPP Rawat NAP'),
		'Pasien_Keluar_Rawat'=>$base->getlang('Pasien Keluar Rawat'),
		'Pasien_Pindahan_Dari_Instansi/Ruangan_Lain'=>$base->getlang('Pasien Pindahan Dari Instansi/Ruangan Lain'),
		'Pasien_Pindahkan_ke_instalasi/ruangan_lain'=>$base->getlang('Pasien Pindahkan Ke Instalasi/ruangan lain'),
		'Rekapitulasi'		=>$base->getlang('Rekapitulasi'),
		'Pasien_Meninggal'	=>$base->getlang('Pasien Meninggal'),
		'DARI'	=> $base->getLang('DARI'),
		'No_Urut'			=>$base->getlang('No Urut'),
		'NAMA_PASIEN'		=>$base->getlang('NAMA PASIEN'),
		'NOMOR'				=>$base->getlang('NOMOR'),
		'JAMINAN'			=>$base->getlang('JAMINAN'),
		'DOKTER'			=>$base->getlang('DOKTER'),
		'DIAGNOSIS'			=>$base->getlang('DIAGNOSIS'),
		'Nama_Pasien'		=>$base->getlang('Nama Pasien'),
		'Nomor'				=>$base->getlang('Nomor'),
		'TGL_MSK_RUANGAN'	=>$base->getlang('Tanggal MASUK'),
		'LAMA_RWT'			=>$base->getlang('LAMA RAWAT'),
		'Ke'				=>$base->getlang('Ke'),
		'TGL_MSK_RUANG'		=>$base->getlang('Tanggal MASUK'),
		'Jaminan'			=>$base->getlang('Jaminan'),
		'LAMA_RAWAT'		=>$base->getlang('LAMA RAWAT'),
		'Jam'				=>$base->getlang('Jam '),
		'JUMLAH_Pasien_Hari_Sebelumnya'=>$base->getlang('JUMLAH Pasien Hari Sebelumnya'),
		'JUMLAH_Pasien_Masuk_Perawatan'=>$base->getlang('JUMLAH Pasien Masuk Perawatan'),
		'JUMLAH_Pasien_Pindahan_Dari_UPF_Lain(Ruangan Lain)'=>$base->getlang('JUMLAH Pasien Pindahan Dari UPF Lain(Ruangan Lain)'),	
		'JUMLAH_Pasien'		=>$base->getlang('JUMLAH Pasien'),
		'JUMLAH_Pasien_Keluar_Hidup'=>$base->getlang('JUMLAH Pasien Keluar Hidup'),	
		'JUMLAH_Pasien_Dipindahkan_Ke_UPF_Lain(Ruangan)'=>$base->getlang('JUMLAH Pasien Dipindahkan Ke UPF Lain(Ruangan)'),
		'JUMLAH_Pasien_Meninggal'=>$base->getlang('JUMLAH Pasien Meninggal'),
		'JUMLAH_SISA_PASIEN_JAM'=>$base->getlang('JUMLAH SISA PASIEN JAM'),
		'TEMPAT_TIDUR'		=>$base->getlang('TEMPAT TIDUR'),
		'Kapasitas'			=>$base->getlang('Kapasitas'),
		'Tersedia'			=>$base->getlang('Tersedia'),
		'MENGETAHUI'		=>$base->getlang('MENGETAHUI'),
		'Ka.Ruangan/Instalasi'=>$base->getlang('Ka.Ruangan/Instalasi'),
		'PARAF&amp;NAMA'	=>$base->getlang('PARAF & NAMA'),
		'Yang_Membuat'		=>$base->getlang('Yang Membuat'),
		'KMR/KLS'			=> $base->getlang('KMR/KLS'),
		
		));	 
	
     $this->tpl = $tpl;
   }/*}}}*/
	
   function sub_sensus_rawatjln($base)/*{{{*/
	 {
    $awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln.html');
		$tpl->defineDynamicBlock('poli');
		$dt = $this->fill_date_options($base,$tpl);

		$tot_br=$tot_lm=0;
		
		$tpl->assign(array(
          'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
          ));
    
    $hp1=$dt['wkt']-$dt['week'];
    $hp2=$dt['wkt'];

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $jml_poli=split('[,]',str_replace('{','',
            $base->dbGetOne($sq="SELECT patient_poli_detail('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
	  $jml_poli_firm=split('[,]',str_replace('{','',
            $base->dbGetOne($sq="SELECT patient_poli_detail_firm('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
			
      $jml_baru=intval($jml_poli[0]);
      $jml_lama=intval($jml_poli[1]);
      $jml_rawat=intval($jml_poli[2]);

      /*
      echo 'did : '.$rs->fields['did'].'<br>';
      echo 'baru : '.($jml_baru - intval($jml_poli_firm[0])).'<br>';
      echo 'lama : '.($jml_lama - intval($jml_poli_firm[1])).'<br><br>';
      */
	  
      $jml_baru_p=intval($jml_poli_firm[0]);
      $jml_lama_p=intval($jml_poli_firm[1]);

     //die($jml_baru."HUHUY"); 
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
	  $tot1p+=$jml_baru_p;
      $tot2p+=$jml_lama_p;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=> $jml_baru - $jml_baru_p,
            'V2'		=> $jml_lama - $jml_lama_p,
			'VR'		=> $jml_rawat,
			
			'V1P'		=> $jml_baru_p,
            'V2P'		=> $jml_lama_p,
            
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  	=>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;
	$tot_brp += $tot1p;
    $tot_lmp += $tot2p;
    $tot_rw += $tot3;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1 - $tot1p,
          'VTP2'		=>$tot2 - $tot2p,
          'VTP21'		=>$tot3,
		  'VTP1P'		=>$tot1p,
          'VTP2P'		=>$tot2p,
		  
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $jml_mcu=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
	$jml_mcu_firm=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli_firm('{$mcu}','{$dt['start']}','{$dt['end']}')")));
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);
	$tot_brp += intval($jml_mcu_firm[0]);
    $tot_lmp += intval($jml_mcu_firm[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]) - intval($jml_mcu_firm[0]),
          'V2II'		=>intval($jml_mcu[1]) - intval($jml_mcu_firm[1]),
		  'V1IIP'		=>intval($jml_mcu_firm[0]),
          'V2IIP'		=>intval($jml_mcu_firm[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]) - intval($jml_mcu_firm[0]),
          'VMC2'		=>intval($jml_mcu[1]) - intval($jml_mcu_firm[1]),
		  'VMC1P'		=>intval($jml_mcu_firm[0]),
          'VMC2P'		=>intval($jml_mcu_firm[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
 /*   $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
*/
		//end igd/umum/*}}}*/

		//begin igd_detail/*{{{*/
    $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne($sq="SELECT patient_igd_detail('{$dt['start']}','{$dt['end']}')")));
	$jml_igd_firm=split('[,]',str_replace('{','',$base->dbGetOne($sq="SELECT patient_igd_detail_firm('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt_r=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_rwt_s=$this->_get_ado(intval($jml_igd[8]),intval($jml_igd[9]),$hp2);
    $ado_td1=$this->_get_ado(intval($jml_igd[3]),intval($jml_igd[6]),$hp2);	
    $ado_tm1=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[5]),$hp2);	
    $ado_tp1=$this->_get_ado(intval($jml_igd[4]),intval($jml_igd[7]),$hp2);	
    $ado_td2=$this->_get_ado(intval($jml_igd[11]),intval($jml_igd[14]),$hp2);	
    $ado_tm2=$this->_get_ado(intval($jml_igd[10]),intval($jml_igd[13]),$hp2);	
    $ado_tp2=$this->_get_ado(intval($jml_igd[12]),intval($jml_igd[15]),$hp2);			
		$jigd1 =intval($jml_igd[3])+intval($jml_igd[2])+intval($jml_igd[4])+intval($jml_igd[11])+intval($jml_igd[10])+intval($jml_igd[12])+intval($jml_igd[0])+intval($jml_igd[8]); 
		$jigd2 =intval($jml_igd[6])+intval($jml_igd[5])+intval($jml_igd[7])+intval($jml_igd[14])+intval($jml_igd[13])+intval($jml_igd[15])+intval($jml_igd[1])+intval($jml_igd[9]); 
		$jigd1p =intval($jml_igd_firm[3])+intval($jml_igd_firm[2])+intval($jml_igd_firm[4])+intval($jml_igd_firm[11])+intval($jml_igd_firm[10])+intval($jml_igd_firm[12])+intval($jml_igd_firm[0])+intval($jml_igd_firm[8]); 
		$jigd2p =intval($jml_igd_firm[6])+intval($jml_igd_firm[5])+intval($jml_igd_firm[7])+intval($jml_igd_firm[14])+intval($jml_igd_firm[13])+intval($jml_igd_firm[15])+intval($jml_igd_firm[1])+intval($jml_igd_firm[9]); 
		$jigd1_umum = $jigd1 - $jigd1p;
		$jigd2_umum = $jigd2 - $jigd2p;
    $ado_all2=$this->_get_ado(intval($jigd1),intval($jigd2),$hp2);
	
    $tot_br	+=intval($jigd1);
    $tot_lm	+=intval($jigd2);
	$tot_brp	+=intval($jigd1p);
    $tot_lmp	+=intval($jigd2p);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
			  'TD1A'		=> intval($jml_igd[3]) - intval($jml_igd_firm[3]),
			  'TD1B'		=> intval($jml_igd[6]) - intval($jml_igd_firm[6]),
			  'TD1AP'		=> intval($jml_igd_firm[3]),
			  'TD1BP'		=> intval($jml_igd_firm[6]),
          'TM1A'		=> intval($jml_igd[2]) - intval($jml_igd_firm[2]),
          'TM1B'		=> intval($jml_igd[5]) - intval($jml_igd_firm[5]),
		  'TM1AP'		=> intval($jml_igd_firm[2]),
          'TM1BP'		=> intval($jml_igd_firm[5]),
			  'TP1A'		=> intval($jml_igd[4]) - intval($jml_igd_firm[4]),
			  'TP1B'		=> intval($jml_igd[7]) - intval($jml_igd_firm[7]),
			  'TP1AP'		=> intval($jml_igd_firm[4]),
			  'TP1BP'		=> intval($jml_igd_firm[7]),
	  'TD2A'    => intval($jml_igd[11]) - intval($jml_igd_firm[11]),
	  'TD2B'    => intval($jml_igd[14]) - intval($jml_igd_firm[14]),
	  'TD2AP'    => intval($jml_igd_firm[11]),
	  'TD2BP'    => intval($jml_igd_firm[14]),
			  'TM2A'    => intval($jml_igd[10]) - intval($jml_igd_firm[10]),
			  'TM2B'    => intval($jml_igd[13]) - intval($jml_igd_firm[13]),
			  'TM2AP'    => intval($jml_igd_firm[10]),
          	  'TM2BP'    => intval($jml_igd_firm[13]),
          'TP2A'    => intval($jml_igd[12]) - intval($jml_igd_firm[12]),
          'TP2B'    => intval($jml_igd[15]) - intval($jml_igd_firm[15]),
		  'TP2AP'    => intval($jml_igd_firm[12]),
          'TP2BP'    => intval($jml_igd_firm[15]),
			'R1A'    => intval($jml_igd[0]) - intval($jml_igd_firm[0]),
			'R1B'    => intval($jml_igd[1]) - intval($jml_igd_firm[1]),
			'R1AP'   => intval($jml_igd_firm[0]),
			'R1BP'   => intval($jml_igd_firm[1]),
          'R2A'    => intval($jml_igd[8]) - intval($jml_igd_firm[8]),
          'R2B'    => intval($jml_igd[9]) - intval($jml_igd_firm[9]),
		  'R2AP'   => intval($jml_igd_firm[8]),
          'R2BP'   => intval($jml_igd_firm[9]),
          'HPIGD'		=> $hp2,
          'JR1'		=> $ado_rwt_r['all'],
          'JR2'		=> $ado_rwt_s['all'],
          'JTD1'		=> $ado_td1['all'],
          'JTM1'		=> $ado_tm1['all'],
          'JTP1'		=> $ado_tp1['all'],
          'JTD2'		=> $ado_td2['all'],
          'JTM2'		=> $ado_tm2['all'],
          'JTP2'		=> $ado_tp2['all'],
			  'JIGD1'		=> $jigd1_umum,
			  'JIGD2'		=> $jigd2_umum,
			  'JIGD1P'		=> $jigd1p,
			  'JIGD2P'		=> $jigd2p,
          'JIGD'			=> $jigd1+$jigd2,
          'ADOAI'			=> $ado_all2['adoa'],
          'ADOADI'			=> $ado_all2['adoad'],
          'ADPPI'			=> $ado_all2['adoapp'],
          ));
		//end igd_detail/*}}}*/
          
		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;

    $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));
    $jml_jang_firm=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med_firm('{$dt['start']}','{$dt['end']}')")));
    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]) - intval($jml_jang_firm[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]) - intval($jml_jang_firm[$i+1]),
			'V1IV'.$k.'P'    => intval($jml_jang_firm[$i]),
            'V2IV'.$k.'P'    => intval($jml_jang_firm[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
	  $jang_brp +=intval($jml_jang_firm[$i]);
      $jang_lmp +=intval($jml_jang_firm[$i+1]);
      
	  $jang_br_umum +=intval($jml_jang[$i]) - intval($jml_jang_firm[$i]);
      $jang_lm_umum +=intval($jml_jang[$i+1]) - intval($jml_jang_firm[$i+1]);
	  $jang_br_firm +=intval($jml_jang_firm[$i]);
      $jang_lm_firm +=intval($jml_jang_firm[$i+1]);
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
	$tot_brp += $jang_brp;
    $tot_lmp += $jang_lmp;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br_umum,
          'VPM2'		=>$jang_lm_umum,
		  'VPM1P'		=>$jang_br_firm,
          'VPM2P'		=>$jang_lm_firm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br - $tot_brp,
          'VTOT2'		=>$tot_lm - $tot_lmp,
		  'VTOT1P'		=>$tot_brp,
          'VTOT2P'		=>$tot_lmp,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $tpl->assign(array(
			 'SID'		=>MYSID,
			 ));	
    $akhir = $this->myutime();
    $beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
 //edit sensus_rawatjln
   function sub_sensus_rawatjln2($base)/*{{{*/
	 {
    $awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln2.html');
		$tpl->defineDynamicBlock('poli');
		$dt = $this->fill_date_options($base,$tpl);

		$tot_br=$tot_lm=0;
		
		$tpl->assign(array(
          'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
          ));
    
    $hp1=$dt['wkt']-$dt['week'];
    $hp2=$dt['wkt'];

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $jml_poli=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli_detail('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
      
      $jml_baru=intval($jml_poli[0]);
      $jml_lama=intval($jml_poli[1]);
      $jml_rawat=intval($jml_poli[2]);
     //die($jml_baru."HUHUY"); 
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      $tot3+=$jml_rawat;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'VR'		=>$jml_rawat,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;
    $tot_rw += $tot3;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP21'		=>$tot3,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $jml_mcu=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
 /*   $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
*/
		//end igd/umum/*}}}*/

		//begin igd_detail/*{{{*/
    $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd_detail('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt_r=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_rwt_s=$this->_get_ado(intval($jml_igd[8]),intval($jml_igd[9]),$hp2);
    $ado_td1=$this->_get_ado(intval($jml_igd[3]),intval($jml_igd[6]),$hp2);	
    $ado_tm1=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[5]),$hp2);	
    $ado_tp1=$this->_get_ado(intval($jml_igd[4]),intval($jml_igd[7]),$hp2);	
    $ado_td2=$this->_get_ado(intval($jml_igd[11]),intval($jml_igd[14]),$hp2);	
    $ado_tm2=$this->_get_ado(intval($jml_igd[10]),intval($jml_igd[13]),$hp2);	
    $ado_tp2=$this->_get_ado(intval($jml_igd[12]),intval($jml_igd[15]),$hp2);	
    $jigd1 =intval($jml_igd[3])+intval($jml_igd[2])+intval($jml_igd[4])+intval($jml_igd[11])+intval($jml_igd[10])+intval($jml_igd[12])+intval($jml_igd[0])+intval($jml_igd[8]); 
    $jigd2 =intval($jml_igd[6])+intval($jml_igd[5])+intval($jml_igd[7])+intval($jml_igd[14])+intval($jml_igd[13])+intval($jml_igd[15])+intval($jml_igd[1])+intval($jml_igd[9]); 
    $ado_all2=$this->_get_ado(intval($jigd1),intval($jigd2),$hp2);
	
    $tot_br	+=intval($jigd1);
    $tot_lm	+=intval($jigd2);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
		  'TD1A'		=> intval($jml_igd[3]),
		  'TD1B'		=> intval($jml_igd[6]),
          'TM1A'		=> intval($jml_igd[2]),
          'TM1B'		=> intval($jml_igd[5]),
          'TP1A'		=> intval($jml_igd[4]),
          'TP1B'		=> intval($jml_igd[7]),
          'TD2A'    => intval($jml_igd[11]),
          'TD2B'    => intval($jml_igd[14]),
          'TM2A'    => intval($jml_igd[10]),
          'TM2B'    => intval($jml_igd[13]),
          'TP2A'    => intval($jml_igd[12]),
          'TP2B'    => intval($jml_igd[15]),
          'R1A'    => intval($jml_igd[0]),
          'R1B'    => intval($jml_igd[1]),
          'R2A'    => intval($jml_igd[8]),
          'R2B'    => intval($jml_igd[9]),
          'HPIGD'		=> $hp2,
          'JR1'		=> $ado_rwt_r['all'],
          'JR2'		=> $ado_rwt_s['all'],
          'JTD1'		=> $ado_td1['all'],
          'JTM1'		=> $ado_tm1['all'],
          'JTP1'		=> $ado_tp1['all'],
          'JTD2'		=> $ado_td2['all'],
          'JTM2'		=> $ado_tm2['all'],
          'JTP2'		=> $ado_tp2['all'],
          'JIGD1'			=> $jigd1,
          'JIGD2'			=> $jigd2,
          'JIGD'			=> $jigd1+$jigd2,
          'ADOAI'			=> $ado_all2['adoa'],
          'ADOADI'			=> $ado_all2['adoad'],
          'ADPPI'			=> $ado_all2['adoapp'],
          ));
		//end igd_detail/*}}}*/
          
		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;

    $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));
    
    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $tpl->assign(array(
			 'SID'		=>MYSID,
			 ));	
    $akhir = $this->myutime();
    $beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
 
  // ** start by haekal ** //
  function sub_sensus_rawatjln_new($base)/*{{{*/
  {
  
  	//$base->db->debug=true;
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
    
	
	
	$tpl->defineDynamicBlock('row');
    
   	$d=$this->get_var('d');
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);
    $is_malam = $this->get_var('is_malam','f');
	 
    $tpl->assign(array(
          'D' =>  $dp->get_combo_option_date($d),
          'M' =>  $dp->get_combo_option_month_long($m),
          'Y' =>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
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
	  
    //print 'TANGGAL  : ' . $tgl_key . '<br>';
    // ========================= END CONVERT TO EXCEL ========================== //

	/*
    $sql_2 = "
            select a.pid, a.name_real, a.addr_str1,a.sex
                  , AGE(cast(cast(a.date_birth as text) as timestamp)) as umur
                  , b.regpid, b.reg_date, b.is_perjanjian, b.rdid, d.kode, d.nama
            from person a, regpatient b, patient_icd c, icd10 d
            where a.pid=b.pid and b.regpid=c.regpid and c.icdid=d.icdid
                  and b.reg_date LIKE '$tgl_key%' 
                  and b.is_malam='$is_malam'
            ";
    */
		
	$sql="SELECT A.pid, A.name_real,D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama FROM person A
       INNER JOIN regpatient B ON A.pid=B.pid
       LEFT JOIN patient_icd C ON B.regpid=C.regpid
       LEFT JOIN icd10 D ON C.icdid=D.icdid
WHERE B.reg_date LIKE '$tgl_key%' and B.is_malam='$is_malam'";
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
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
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

        if($bl > 1) {
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
        } else {
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
        }

        if($rs->fields['sex'] == 'm') {
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
		  $vlp += 1;
        } else {
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
          $vup += 1;
        }

        $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);

        if($pi > 1) {
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } else {
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') {
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        } else {
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) {
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } else {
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
 
  function sub_report_rl($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('report_rl.html');
	$tpl->defineDynamicBlock('row');
    
	//$id_tri=$this->get_var('did',0);

	//$year=date('m')+3;


	//print $year . '<br>';
	//print $id_tri . '<br>';
	
	
	/*	
	$stri="SELECT 'Triwulan 1' AS tri, 1 AS id UNION
		  SELECT 'Triwulan 2' AS tri, 2 AS id UNION
		  SELECT 'Triwulan 3' AS tri, 3 AS id UNION
		  SELECT 'Triwulan 4' AS tri, 4 AS id 
		  ";
	$tri=$base->dbquery($stri);
	
	$tpl->assign(array(
		'TRI2'=>$tri->getmenu2('did',$this->get_var('did'),false,false,0,'class="textbox"'),
		
		));
	
	*/
	
		
	$tes_1="SELECT Date(A.reg_date) AS d FROM regpatient A WHERE regpid='45'";
	$rtes=$base->dbquery($tes_1);
	
	//print $rtes->fields['d'] . '<br>';
	
	
	$dp = new dateparse;
    
    $d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
    /* ================ BEGIN PERHITUNGAN TRIWULAN ===================== //
    		
		switch($m)
		{
			case 1 : $mtri=10;
					 $ytri=$y-1;
					 break;
			case 2 : $mtri=10;
					 $ytri=$y-1;
					 break;
			case 3 : $mtri=12;
					 $ytri=$y-1;
					 break;
			case 4 :
			case 5 :
			case 6 :
			case 7 :
			case 8 :
			case 9 :
			case 10:
			case 11:
			case 12: $mtri=$m-3;
					 $ytri=$y;
					 break;
		}			
   
    // ================ END PERHITUNGAN TRIWULAN ======================= //
	
	*/
   	
  	
	
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);
	$tgl_key3=date('Y-m-d',$tstamp3);

	//print $tgl_key3 . '--' . $tgl_key;
   
    $tpl->assign(array(
		  'VMOD'	=> '?mod=report_rl',
          'D' 		=>  $dp->get_combo_option_date($d),
          'M' 		=>  $dp->get_combo_option_month_long($m),
          'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
		  'D2'		=>  $dp->get_combo_option_date($d2),
		  'M2'		=>  $dp->get_combo_option_month_long($m2),
		  'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
		  's/d'		=> $base->getLang('sampai'),
          ));
	
	
	
	$sql="SELECT did,name_formal FROM department ORDER BY did";
	$rs=$base->dbquery($sql);
	
	$no=1;
	while(!$rs->EOF)
	{
		$did=$rs->fields['did'];
		
		
		$sql2="SELECT A.regpid,A.reg_date,A.is_discharged,A.pid,A.discharge_date FROM regpatient A WHERE A.current_dept_nr='$did' AND date(A.reg_date)>= '$tgl_key%' AND A.reg_date<='$tgl_key2%'";

		$rs2=$base->dbquery($sql2);
		
		$pasien_awal_tri=0;
		$pasien_masuk=0;
		$pasien_keluar_hdp=0;
		$pasien_keluar_mati=0;
		$jam_kurang_48=0;
		$jam_lebih_48=0;
		$jml_lama_rwt=0;
		
		// variable kelas
		$jum_vip=0;
		$jum_kls_1=0;
		$jum_kls_2=0;
		$jum_kls_3=0;
						
		
		while(!$rs2->EOF)
		{
			$regpid=$rs2->fields['regpid'];
			$pid=$rs2->fields['pid'];
			
			
			//=========================== BEGIN PASIEN KELUAR ========================= //
			
			if($rs2->fields['is_discharged']=='t')
			{
								
				$sqw="SELECT A.is_dead FROM person A WHERE A.pid='$pid'";
				$rw=$base->dbquery($sqw);
				
				if($rw->fields['is_dead']=='f')
					$pasien_keluar_hdp+=1;
				else
				{	
					$sq="SELECT Date(A.reg_date) AS awal,Date(A.discharge_date) AS akhir FROM regpatient A 
					     WHERE A.regpid='$regpid'";
					$rq=$base->dbquery($sq);
				
					// ======================== BEGIN PERHITUNGAN KEMATIAN JAM
				
					$awal=explode('-',$rq->fields['awal']);
					$a2=0;
    				while(list($key2,$val2)=each($awal))
    				{
      					$start_rs[$a2]=$val2; 
						
						if(ereg('^0',$start_rs[$a2]))
							$start_rs[$a2]=substr($start_rs[$a2],1,1);
			
						$a2+=1; 
    				}
				
					$akhir=explode('-',$rq->fields['akhir']);
					$a=0;
    				while(list($key,$val)=each($akhir))
    				{
      					$exp_rs[$a]=$val; 
						
						if(ereg('^0',$exp_rs[$a]))
							$exp_rs[$a]=substr($exp_rs[$a],1,1);
			
						$a+=1; 
    				}
							
				
					$count_awal=$start_rs[2]+($start_rs[1]*30)+($start_rs[0]*365);
					$count_akhir=$exp_rs[2]+($exp_rs[1]*30)+($exp_rs[0]*365);
					
					$jam=$count_akhir-$count_awal;
					
					if($jam<2)
						$jam_kurang_48+=1;
					else
						$jam_lebih_48+=1;
				
					// ======================= END PERHITUNGAN KEMATIAN JAM
				
				}
				
					// ========================= BEIGN JUMLAH LAMA DIRAWAT =====================//
					
					$sqt="SELECT Date(A.reg_date) AS awal_2,Date(A.discharge_date) AS akhir_2 FROM regpatient A WHERE regpid='$regpid'";
					$rt=$base->dbquery($sqt);
					
					$awal=explode('-',$rt->fields['awal_2']);
					$a2=0;
					while(list($key2,$val2)=each($awal))
					{
						$start_rs[$a2]=$val2; 
							
						if(ereg('^0',$start_rs[$a2]))
							$start_rs[$a2]=substr($start_rs[$a2],1,1);
					
						$a2+=1; 
					}
						
					$akhir=explode('-',$rt->fields['akhir_2']);
					$a=0;
					while(list($key,$val)=each($akhir))
					{
						$exp_rs[$a]=$val; 
								
						if(ereg('^0',$exp_rs[$a]))
							$exp_rs[$a]=substr($exp_rs[$a],1,1);
					
						$a+=1; 
					}
									
						
					$count_awal_2=$start_rs[2]+($start_rs[1]*30)+($start_rs[0]*365);
					$count_akhir_2=$exp_rs[2]+($exp_rs[1]*30)+($exp_rs[0]*365);
						
					$counter=$count_akhir_2-$count_awal_2;			
										
					$jml_lama_rwt+=$counter;
					
					// ======================= END JUMLAH LAMA DIRAWAT ===================//
				
					
					
			  //*********************************************************************************************************//
			
					
					// ======================= BEGIN KELAS / RUANGAN =====================//
				
						$sj="SELECT A.req_hcid FROM regpatient A WHERE A.regpid='$regpid'";
						$rj=$base->dbquery($sj);
						$req_hcid=$rj->fields['req_hcid'];
						
							//print $regpid . '=><font color=red>' . $req_hcid . '</font>&nbsp;.......<br>';
						
						if($req_hcid==1 or $req_hcid==2)
							$jum_vip+=1;
						
						if($req_hcid==3)
							$jum_kls_1+=1;
						
						if($req_hcid==4)
							$jum_kls_2+=1;
						
						if($req_hcid==5)
							$jum_kls_3+=1;
						
					// ======================= END KELAS / RUANGAN =======================//
				
			
			}
			
			//=============================== END PASIEN KELUAR ========================//
			
			
			
			$pasien_masuk+=1;
			$rs2->MoveNext();
		
		}
		
		// ========================== BEGIN PERHITUNGAN PASIEN AWAL TRIWULAN =================== //
		
		$sp="SELECT count(A.regpid) AS jml FROM regpatient A WHERE A.current_dept_nr='$did' AND A.reg_date<='$tgl_key%'";
		$rp=$base->dbquery($sp);
		
		$jum_tri_before=$rp->fields['jml'];
		
		// ========================== END PERHITUNGAN PASIEN AWAL TRIWULAN ================= //
			
		
		$pasien_akhir_tri=($jum_tri_before+$pasien_masuk) - ($pasien_keluar_hdp+$pasien_keluar_mati);
		$jml_hari_perawatan=$jum_vip+$jum_kls_1+$jum_kls_2+$jum_kls_3;
		
			$tpl->assignDynamic('row',array(
				  'v1'	  =>$no,
				  'v2'	  =>$rs->fields['name_formal'],
				  'v3'	  =>($jum_tri_before>=1)?$jum_tri_before:'',
				  'v4'	  =>($pasien_masuk>=1)?$pasien_masuk:'',
				  'v5'	  =>($pasien_keluar_hdp>=1)?$pasien_keluar_hdp:'',
				  'v6'	  =>($jam_kurang_48>=1)?$jam_kurang_48:'',
				  'v7'	  =>($jam_lebih_48>=1)?$jam_lebih_48:'',
				  'v8'	  =>($pasien_keluar_mati>=1)?$pasien_keluar_mati:'',
				  'v9'	  =>($jml_lama_rwt>=1)?$jml_lama_rwt:'',
				  'v10'	  =>($pasien_akhir_tri>=1)?$pasien_akhir_tri:'',
				  'v11'	  =>($jml_hari_perawatan>=1)?$jml_hari_perawatan:'',
				  'v12'	  =>($jum_vip>=1)?$jum_vip:'',
				  'v13'	  =>($jum_kls_1>=1)?$jum_kls_1:'',
				  'v14'	  =>($jum_kls_2>=1)?$jum_kl_2:'',
				  'v15'	  =>($jum_kls_3>=1)?$jum_kls_3:'',
				  'v16'	  =>'',
				  'v17'	  =>$no,
				 ));
     
       		 $tpl->parseConcatDynamic('row');
		
		$no+=1;
		$rs->MoveNext();
		
	}
	$this->info_rs($base, $tpl);
	$tpl->assign(array(
		'Jenis_Pelayanan'=>$base->getlang('JENIS PELAYANAN'),
		'Pasien'=>$base->getlang('Pasien'),
		'Awal'=>$base->getlang('Awal'),
		'Triwulan'=>$base->getlang('Triwulan'),
		'Pasien_Masuk'=>$base->getlang('Pasien Masuk'),
		'Pasien_Keluar_Hidup'=>$base->getlang('Pasien Keluar Hidup'),
		'Pasien_Keluar_Mati'=>$base->getlang('Pasien Keluar Mati'),
		'Jumlah_Lama_Rawat'=>$base->getlang('Jumlah Lama Rawat'),
		'Jam'=>$base->getlang('Jam '),
		'Jumlah'=>$base->getlang('Jumlah'),
		'Pasien'=>$base->getlang('Pasien'),
		'Akhir'=>$base->getlang('Akhir'),
		'Triwulan'=> 'Triwulan',
		'Hari'=>$base->getlang('Hari'),
		'Perawatan'=>$base->getlang('Perawatan'),
		'Rincian_Hari_Perawatan_per_Kelas'=>$base->getlang('Rincian Hari Perawatan Per Kelas'),
		'Kelas_Utama'=>$base->getlang('Kelas Utama'),
		'Tanpa_Kelas'=>$base->getlang('Tanpa Kelas'),
		'Kelas_I'=>$base->getlang('Kelas')." I",
		'Kelas_II'=>$base->getlang('Kelas')." II",
		'Kelas_III'=>$base->getlang('Kelas')." III",
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'REPORT_RL'=>$base->getlang('Pelayanan Rawat Inap'),
		'Tampil'=>$base->getlang('Tampil'),
		'Pilih Triwulan'=>$base->getlang('Pilih Triwulan'),
		'Tutup'=>$base->getLang('Tutup'),
		
		));
  
  
  	$this->tpl=$tpl;
  }/*}}}*/
 

  function sub_sensus_harian_kegiatan_igd($base)/*{{{*/
  {
   	
	$is_excel=$this->get_var('is_excel');
	$dp = new dateparse;
	
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    
	
	$tpl->defineDynamicBlock('row');
    
    
	// =========================== BEGIN CONVERT TO EXCEL ======================= //
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_kegiatan_igd";
			$link_excel = "print2.php?mod=sensus_harian_kegiatan_igd";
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
	  
	
	
	
	
	// =========================== END CONVERT TO EXCEL ========================= //
	
    $d=$this->get_var('d');
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);

    $tpl->assign(array(
			'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
          'D' =>  $dp->get_combo_option_date($d),
          'M' =>  $dp->get_combo_option_month_long($m),
          'Y' =>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
          ));

    $sql = "
            select
                  a.pid,b.name_real,b.addr_city,b.addr_str1,b.sex,date(b.date_birth) as date_birth,
                  d.nama as namaICD10,d.kode,c.icdid,d.icddid,
                  (select count(pid) as jmlPid from regpatient z
                  where z.pid=a.pid ) as jmlpid,a.reg_reason,a.reg_status
                  ,a.ifirm_id,c.is_bedah
                  , AGE(cast(cast(b.date_birth as text) as timestamp)) as umur
            from regpatient a
                 INNER JOIN person b ON a.pid=b.pid
                 LEFT JOIN patient_icd c ON a.regpid=c.regpid
                 LEFT JOIN icd10 d ON c.icdid=d.icdid                       
            where                            
                 a.pid<>0 and a.current_dept_nr=18 and date(a.reg_date) = '$tgl_key'
            group by
                 a.pid,a.pid,b.name_real,b.addr_str1,c.icdid,b.addr_city,
                 b.sex,date(b.date_birth),d.nama,d.kode,d.icddid,
                 a.reg_reason,a.reg_status,a.ifirm_id,c.is_bedah
          ";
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
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
        $no = 1;
	// kelamin
	$jkl = 0; $jkp = 0;
	// pasien baru atau lama
	$jpb = 0; $jpl = 0;
	// tindakan bedah / non bedah
	$jtb = 0; $jtn = 0;
	// tindak lanjut
	$jtr = 0; $jtp = 0; $jtm = 0;
	// sebab kasus
	$jsa = 0; $jsb = 0; $jsc = 0; $jsd = 0;
	// status bayar 
	$s1 = 0; $s2 = 0; $s3 = 0; $s4 = 0;
		
      while(!$rs->EOF) {
	// kelamin
        if($rs->fields['sex'] == 'm') {
          $vl = 'V';
		  $vp = '';
	  $jkl += 1;
        } else {
          $vp = 'V';
		  $vl = '';
	  $jkp += 1;
        }
	// pasien baru atau lama
        if($rs->fields['jmlpid'] > 1) {
          $vlama = 'V';
		  $vbaru = '';
	  $jpl += 1;
        } else {
          $vbaru = 'V';
		  $vlama = '';
	  $jpb += 1;
        }
	// tindakan ( belum selesai )
	
	// tindak lanjut
		if($rs->fields['reg_status'] == 'inpatient') {
			$vtlr = 'V';
			$vtlm = '';
			$vtlp = '';
			$jtr += 1;
		} elseif($rs->fields['reg_status'] == 'normal') {
			$vtlp = 'V';
			$vtlr = '';
			$vtlm = '';
			$jtp += 1;
		} elseif($rs->fields['reg_status'] == 'dead') {
			$vtlm = 'V';
			$vtlp = '';
			$vtlr = '';
			$jtm += 1;
		}
	// sebab kasus
        if($rs->fields['reg_reason'] == 1) {
          	$a = 'V';
			$b = '';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsa += 1;
        } elseif($rs->fields['reg_reason'] == 2) {
          	$a = '';
			$b = 'V';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsb += 1;
        } elseif($rs->fields['reg_reason'] == 3) {
          	$a = '';
			$b = '';
			$c = 'V';
			$dd = '';
			$e = '';
	  		$jsc += 1;
        } elseif($rs->fields['reg_reason'] == 4) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = 'V';
			$e = '';
	  		$jsd += 1;
        } elseif($rs->fields['reg_reason'] == 5) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = '';
			$e = 'V';
	  		$jse += 1;
        }

		// status bayar ( belum selesai )
		if($rs->fields['ifirm_id'] == '') {
			$satu = 'V';
			$dua = '';
			$tiga = '';
			$empat = '';
			$s1 += 1;
		} else {
			$sqi = "select ifirm_id, is_penjamin, is_askes from insurance_firm where ifirm_id = ".$rs->fields['ifirm_id'];		      
			$ri = $base->dbQuery($sqi);
			if($ri->fields['is_askes'] == 't') {
				$satu = '';
				$dua = 'V';
				$tiga = '';
				$empat = '';
				$s2 += 1;
			}
			if($ri->fields['ifirm_id'] == 354) {
				$satu = '';
				$dua = '';
				$tiga = 'V';
				$empat = '';
				$s3 += 1;
			}
			if($ri->fields['ifirm_id'] == 1915) {
				$satu = '';
				$dua = '';
				$tiga = '';
				$empat = 'V';
				$s4 += 1;
			}
		}
		
		// bedah / non bedah
		if($rs->fields['is_bedah']!='f') {
			$vbdh = 'V';
			$vnbdh = '';
			$jtb += 1;
		} else {
			$vbdh = '';
			$vnbdh = 'V';
			$jtn += 1;
		}
        
		// TULIS DISINI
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
              'VNO'   => $no++,
	      'bgc'   => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'VPID'  => $this->get_medical_record_id($rs->fields['pid']),
              'VNAMA' => $rs->fields['name_real'],
              'VL'    => $vl,
              'VP'    => $vp,
              'VUMUR' => str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
              'VDIAGNOSA' => $rs_name,//$rs->fields['namaicd10'],
              'VICDX'     => $rs_name2,//$rs->fields['kode'],
              'VBARU'     => $vbaru,
              'VLAMA'     => $vlama,
              'VBDH'      => $vbdh,
              'VNBDH'     => $vnbdh,
              'VTLR'        => $vtlr,
              'VTLP'        => $vtlp,
              'VTLM'        => $vtlm,
			  'VALM'		=>$rs->fields['addr_str1'],
			  'Vwil'		=>$rs->fields['addr_city'],
              'A'         => $a,
              'B'         => $b,
              'C'         => $c,
              'D'         => $dd,
              'E'         => $e,
              '1'         => $satu,
              '2'         => $dua,
              '3'         => $tiga,
              '4'         => $empat,
              ));
      
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
    	'jkl'	=> $jkl,
		'jkp'	=> $jkp,
		'jpb'	=> $jpb,
		'jpl'	=> $jpl,
		'jtb'	=> $jtb,
		'jtn'	=> $jtn,
		'jtr'	=> $jtr,
		'jtp'	=> $jtp,
		'jtm'	=> $jtm,
		'jsa'	=> $jsa,
		'jsb'	=> $jsb,
		'jsc'	=> $jsc,
		'jsd'	=> $jsd,
		'jse'	=> $jse,
		's1'	=> $s1,
		's2'	=> $s2,
		's3'	=> $s3,
		's4'	=> $s4,
    		));


    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'SENSUS_HARIAN_KEGIATAN_IGD'=>$base->getlang('SENSUS HARIAN KEGIATAN IGD'),
		'TANGGAL'=>$base->getlang('TANGGAL'),
		'Tampil'=>$base->getlang('Tampil'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Kelamin'=>$base->getlang('jenis Kelamin'),
		'Umur'=>$base->getlang('Umur'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Pasien'=>$base->getlang('Pasien'),
		'Baru'=>$base->getlang('Baru'),
		'Lama'=>$base->getlang('Lama'),
		'Tindakan'=>$base->getlang('Tindakan'),
		'Tindak_Lanjut'=>$base->getlang('Tindak Lanjut'),
		'Sebab_Kasus'=>$base->getlang('Sebab Kasus'),
		'Status_Bayar'=>$base->getlang('Status Bayar'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'Kecelakan'=>$base->getlang('Kecelakaan'),
		'Kecelakaan_Kerja'=>$base->getlang('Kecelakaan Kerja'),
		'Perkelahian'=>$base->getlang('Perkelahian'),
		'Keracunan'=>$base->getlang('Keracunan'),
		'lain-lain'=>$base->getlang('lain-lain'),
		'Umum'=>$base->getlang('Umum'),
		'Jaminan'=>$base->getlang('Jaminan'),
		'Karyawan'=>$base->getlang('Karyawan'),
		'Ranap'=>$base->getlang('Ranap'),
		'Pulang'=>$base->getlang('Pulang'),
		'Mati'=>$base->getlang('Mati'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'Alamat'=>$base->getlang('Alamat'),
		'L'		=> 'M',
		'P'		=> 'F',
		'Tutup' =>$base->getLang('Tutup'),
		'JUMLAH'	=> $base->getLang('JUMLAH'),
		'WIL'=>$base->getLang('Wilayah'),
		
		));


    $this->tpl = $tpl;
  }/*}}}*/
  // ** end by haekal ** //
   
   function sub_sensus_rawatjln_bln($base)/*{{{*/
	 {
    //$awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln_bln.html');
		$tpl->defineDynamicBlock('poli');
    
    $m1=$this->get_var('m',date('m'));
    $m2=$this->get_var('m2',date('m'));
    $y=$this->get_var('y2',date('Y'));
    
    $m2=($m2<$m1)?$m1:$m2;
	  
    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));

    //simulate required data
    $this->Q['d'] = $this->P['d'] = 1;
    $this->Q['d2'] = $this->P['d2'] = $ed;
		$dt = $this->fill_date_options($base,$tpl);
    $real_hp1=$dt['wkt']-$dt['week'];
    
    $a=date ("z", mktime (0,0,0,$m1,1,$y));
		$b=date ("z", mktime (0,0,0,$m2,$ed,$y));
    
    $c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,1+$i,$y))==0)$j++;
    }
		
		$tpl->assign(array(
          'DATE' => date("F", mktime(0,0,0,$m1,1,$y)).' - '.date("F", mktime(0,0,0,$m2,1,$y)).' '.$y,
          ));
    
    //$hp1=$c-$j;
    $hp1 = $real_hp1;
    $hp2=$c;

    $tot_br=$tot_lm=0;

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t'";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$rs->fields['did']}' AND bagian='1' GROUP BY did";
      //print_r($sql);
      $jml=$base->dbquery($sql);
      
      $jml_baru=intval($jml->fields['baru']);
      $jml_lama=intval($jml->fields['lama']);
      
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$mcu}' AND bagian='2' GROUP BY did";
    $jml=$base->dbquery($sql);
    
    $jml_mcu[0]=$jml->fields['baru'];
    $jml_mcu[1]=$jml->fields['lama'];
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
    $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
    
    $sql1="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='t' AND bagian='3' GROUP BY did";
    
    $sql2="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='f' AND bagian='3' GROUP BY did";
    
    $jml1=$base->dbquery($sql1);
    $jml2=$base->dbquery($sql2);
    
    $jml_igd[0]=$jml1->fields['baru'];
    $jml_igd[1]=$jml1->fields['lama'];
    $jml_igd[2]=$jml2->fields['baru'];
    $jml_igd[3]=$jml2->fields['lama'];
    
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
		//end igd/umum/*}}}*/

		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;
    
    $rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
    $lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
    $gizi = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
    $rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
    
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama,did FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND bagian='4' GROUP BY did";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      switch($rs->fields['did'])
      {
        case $rad:
          $jml_jang[0]=$rs->fields['baru'];
          $jml_jang[1]=$rs->fields['lama'];
          break;
        case $lab:
          $jml_jang[2]=$rs->fields['baru'];
          $jml_jang[3]=$rs->fields['lama'];
          break;
        case $gizi:
          $jml_jang[4]=$rs->fields['baru'];
          $jml_jang[5]=$rs->fields['lama'];
          break;
        case $rehab:
          $jml_jang[6]=$rs->fields['baru'];
          $jml_jang[7]=$rs->fields['lama'];
          break;
      }
      $rs->MoveNext();
    }

    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $modify=$base->dbGetOne("SELECT MAX(modify_time) FROM report_static_rj");
    $tpl->assign(array(
			 'SID'		=>MYSID,
       'VUPDATE'   => $dp->dbtstamp2stringlong($modify),
			 ));	
    //$akhir = $this->myutime();
    //$beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
   
//editan dari sensus_rawatjln_blm
   
function sub_sensus_rawatjln_bln2($base)/*{{{*/
	 {
    //$awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln_bln2.html');
		$tpl->defineDynamicBlock('poli');
    
    $m1=$this->get_var('m',date('m'));
    $m2=$this->get_var('m2',date('m'));
    $y=$this->get_var('y2',date('Y'));
    
    $m2=($m2<$m1)?$m1:$m2;
	  
    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));

    //simulate required data
    $this->Q['d'] = $this->P['d'] = 1;
    $this->Q['d2'] = $this->P['d2'] = $ed;
		$dt = $this->fill_date_options($base,$tpl);
    $real_hp1=$dt['wkt']-$dt['week'];
    
    $a=date ("z", mktime (0,0,0,$m1,1,$y));
		$b=date ("z", mktime (0,0,0,$m2,$ed,$y));
    
    $c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,1+$i,$y))==0)$j++;
    }
		
		$tpl->assign(array(
          'DATE' => date("F", mktime(0,0,0,$m1,1,$y)).' - '.date("F", mktime(0,0,0,$m2,1,$y)).' '.$y,
          ));
    
    //$hp1=$c-$j;
    $hp1 = $real_hp1;
    $hp2=$c;

    $tot_br=$tot_lm=0;

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t'";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$rs->fields['did']}' AND bagian='1' GROUP BY did";
		if($no=='1') echo $sql;
      //print_r($sql);
      $jml=$base->dbquery($sql);
      
      $jml_baru=intval($jml->fields['baru']);
      $jml_lama=intval($jml->fields['lama']);
      
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$mcu}' AND bagian='2' GROUP BY did";
    $jml=$base->dbquery($sql);
    
    $jml_mcu[0]=$jml->fields['baru'];
    $jml_mcu[1]=$jml->fields['lama'];
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
    $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
    
    $sql1="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='t' AND bagian='3' GROUP BY did";
    
    $sql2="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='f' AND bagian='3' GROUP BY did";
    
    $jml1=$base->dbquery($sql1);
    $jml2=$base->dbquery($sql2);
    
    $jml_igd[0]=$jml1->fields['baru'];
    $jml_igd[1]=$jml1->fields['lama'];
    $jml_igd[2]=$jml2->fields['baru'];
    $jml_igd[3]=$jml2->fields['lama'];
    
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
		//end igd/umum/*}}}*/

		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;
    
    $rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
    $lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
    $gizi = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
    $rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
    
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama,did FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND bagian='4' GROUP BY did";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      switch($rs->fields['did'])
      {
        case $rad:
          $jml_jang[0]=$rs->fields['baru'];
          $jml_jang[1]=$rs->fields['lama'];
          break;
        case $lab:
          $jml_jang[2]=$rs->fields['baru'];
          $jml_jang[3]=$rs->fields['lama'];
          break;
        case $gizi:
          $jml_jang[4]=$rs->fields['baru'];
          $jml_jang[5]=$rs->fields['lama'];
          break;
        case $rehab:
          $jml_jang[6]=$rs->fields['baru'];
          $jml_jang[7]=$rs->fields['lama'];
          break;
      }
      $rs->MoveNext();
    }

    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $modify=$base->dbGetOne("SELECT MAX(modify_time) FROM report_static_rj");
    $tpl->assign(array(
			 'SID'		=>MYSID,
       'VUPDATE'   => $dp->dbtstamp2stringlong($modify),
			 ));	
    //$akhir = $this->myutime();
    //$beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/

   function sub_act_lap_rekap_sts_rj($base)/*{{{*/
   {
     $d=1;
     $d2=date("d");	
    // $m1 = "01";	
     $m=date("m");
     $y=date("Y");
     
     if(($this->get_var('m')!='')&&($this->get_var('y')!=''))//setup
     {
       $m=$this->get_var('m');
       $y=$this->get_var('y');
       $d2=date('t',mktime(0,0,0,$m,1,$y));
     }
       
     $dt= array('start'=>"$y-$m-$d",'end'=>"$y-$m-$d2");
     $tgl_key2 = date('Y-m-d H:i:s');

     
     $sqla=array();
     $i=0;

     //poli/*{{{*/
     $sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
     $rs = $base->dbquery($sql_poli);
     
     while (!$rs->EOF)
     {
      //$huy="SELECT patient_poli('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')";
      //die($huy);
       $poli=split('[,]',str_replace('{','',
                        $base->dbGetOne("SELECT patient_poli('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
       $rec=array();
       $rec=array(
           'did'=>$rs->fields['did'],
           'baru'=>intval($poli[0]),
           'lama'=>intval($poli[1]),
           'bagian'=>1,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );
        
       $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$rs->fields['did']}' AND bulan='{$m}' 
                                AND tahun='{$y}'");
       $sql1="SELECT * FROM report_static_rj WHERE did='{$rs->fields['did']}' AND bulan='{$m}' AND tahun='{$y}'";
       $rs1=$base->dbquery($sql1);
       if(empty($restrid))
         $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
       else
         $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
       
       $i++;
       $rs->MoveNext();             
     }
    /*}}}*/

     //MCU/*{{{*/
     $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
     $jml_mcu=split('[,]',str_replace('{','',
           $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
     
     $rec=array();
     $rec=array(
           'did'=>$mcu,
           'baru'=>intval($jml_mcu[0]),
           'lama'=>intval($jml_mcu[1]),
           'bagian'=>2,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$mcu}' AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$mcu}' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     /*}}}*/

     //IGD/*{{{*/
     $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
     $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
     
     $rec=array();
     $rec=array(
           'did'=>$igd,
           'baru'=>intval($jml_igd[0]),
           'lama'=>intval($jml_igd[1]),
           'bagian'=>3,
           'is_rawat'=>'t',
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$igd}' AND is_rawat='t' 
                              AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$igd}' AND is_rawat='t' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     
     $rec=array();
     $rec=array(
           'did'=>$igd,
           'baru'=>intval($jml_igd[2]),
           'lama'=>intval($jml_igd[3]),
           'bagian'=>3,
           'is_rawat'=>'f',
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$igd}' AND is_rawat='f' 
                              AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$igd}' AND is_rawat='f' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     /*}}}*/

     //Jang/*{{{*/
     $jang[0] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
     $jang[1] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
     $jang[2] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
     $jang[3] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
     $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));

     $j=0;
     foreach($jang as $k=>$v)
     {
       $rec=array();
       $rec=array(
           'did'=>$v,
           'baru'=>intval($jml_jang[$j]),
           'lama'=>intval($jml_jang[$j+1]),
           'bagian'=>4,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

       $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$v}' AND bulan='{$m}' AND tahun='{$y}'");
       
       $sql1="SELECT * FROM report_static_rj WHERE did='{$v}' AND bulan='{$m}' AND tahun='{$y}'";
       $rs1=$base->dbquery($sql1);
       
       if(empty($restrid))
         $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
       else
         $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
       $i++;
       
       $j=$j+2;
     }
      /*}}}*/

     $ok=true;
     foreach($sqla as $k=>$v)
     {
       if(!$ok)break;
       if($v!='')$ok=$base->dbquery($v);
     }

     if(!$ok)echo '(act_lap_rekap_sts_rj: ERROR BO!!!)';
     else echo '(act_lap_rekap_sts_rj: OK BO !!!)';

   }/*}}}*/

///===========date prinvate===============
   function _get_ado($baru,$lama,$hp)/*{{{*/
   {
     $all     = $baru+$lama;
     $adoa1		= $hp==0?0:(($all)/$hp);
     $adoad1  = $hp==0?0:($baru/$hp);
     $adoapp1	=	$baru==0?0:(($all)/$baru);
     $adoa    = number_format($adoa1, 2, '.', '');
     $adoad   = number_format($adoad1, 2, '.', '');
     $adoapp  = number_format($adoapp1, 2, '.', '');
     return array('all'=>$all, 'adoa'=>$adoa, 'adoad'=>$adoad, 'adoapp'=>$adoapp);
   }/*}}}*/
   
function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    
    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));

    $tpl->assign(array(
      'D'           => $optd,
      'M'           => $optm,
      'Y'           => $opty,
      'D2'          => $optd2,
      'M2'          => $optm2,
      'Y2'          => $opty2
    ));
		$a=date ("z", mktime (0,0,0,$m,$d,$y));
		$b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
		//$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
		//$week = intval(strftime("%U",$diff));
		
    if($y2!=$y)
			$c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
		else
			$c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j);
  }/*}}}*/

	 function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
///==========================
	//======Laporan Perbandingan Data Kinerja Profesional skip_dulu===
	function sub_perb_kinerja_prof($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('rekapitulasi_harian.html');
		$tpl->defineDynamicBlock('row');
        $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_short\'');
		$tpl->assign(array(
            'COMPANY' => $company,
            'TAMPIL'  => $base->getLang('Tampil')
        ));

		$dt = new dateparse;
		$d1=$this->get_var('d1');
		$d2=$this->get_var('d2');		
		$hcid=$this->get_var('hcid');
		$m1=$this->get_var('m1');
		$m2=$this->get_var('m2');
		$y=$this->get_var('y');
		
		if (!$d1) $d1=date("d");
		if (!$d2) $d2=date("d");				
		if (!$m1) $m1=$m2=date("m");
		if (!$y) $y=date("Y");
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d',$tstamp);
		$tstamp = mktime(date('G'),0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d',$tstamp);

		$range=$this->_lama_rawat($tgl_key1,$tgl_key2);
		if ($range<0)
		{
			die("<script language='javascript'>alert('".$base->getLang('Tanggal Ke-1 Lebih Besar dari pada tanggal Ke-2')." !!!');window.location.replace('?mod=perb_kinerja_prof&".MYSID."');</script>");
		}
		
    //untk tgl search
    $tgls = "<select name=\"d1\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d1)."</select>\r\n";
		$tpl->Assign('TGL1',$tgls);
	$tgls = "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";		
		$tpl->Assign('TGL2',$tgls);
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
	$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('TGL',$tgls);
		//utk kelas
    
	$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY roomprefix";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$no=1;
		while (!$rs->EOF)
		{
			$hcid = $rs->fields['hcid'];
			//utk TEMPAT TIDUR
      $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE d.is_del='f' AND c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
      $rs_tt = $base->dbquery($sql);
      $vtt=intval($rs_tt->fields['jml_bed']);
			//utk jmlpasien sebelumnya
			$dA=$d1-1;$dB=$d1+1;		 
		 	$tstamp = mktime(date('G'),0,0,$m1,$dA,$y);
	    $tgl_keyA = date('Y-m-d',$tstamp);
		 	$tstamp = mktime(date('G'),0,0,$m1,$dB,$y);
     	$tgl_keyB = date('Y-m-d',$tstamp);
     	$sql = "SELECT a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e WHERE a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid AND a.reg_date<'{$tgl_key1}' AND (a.discharge_date>'{$tgl_key1}' OR a.discharge_date~~'{$tgl_key1}%' OR a.discharge_date IS NULL)
		ORDER BY e.name_real";
     	$rs_p = $base->dbquery($sql);
		 	$jmlpas=0;
		 	while (!$rs_p->EOF)
		 	{
		 	 	$regpid = $rs_p->fields['regpid'];
			 	//cek histori sipasien
			 	$sql = "SELECT a.* FROM patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d WHERE a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=$hcid AND (a.exit_date>'{$tgl_keyB}'	OR a.exit_date~~'{$tgl_key1}%')";
			 	$rs_cek = $base->dbquery($sql);
			 	if (!$rs_cek->EOF)
			 	{
				 	$jmlpas++;
			 	}
			 	else
			 	{
					if (($rs_p->fields['hcid']==$hcid)&&($rs_p->fields['start_booked']<$tgl_key1))
				 	{
					 	$jmlpas++;
				 	}
			 	}			 
				$rs_p->MoveNext();
		 	}
     	$vjmlpsblm=intval($jmlpas);
			
			//pasien masuk rawat
			$vpmsk=$this->_jml_pasien_msk($tgl_key1,$tgl_key2,$hcid,$base);
			$vpnd=$this->_jml_pasien_maskpindahan($tgl_key1,$tgl_key2,$hcid,$base);
			$vjmlmsk=$vpmsk+$vpnd;
			
			//pasien keluar
			$vhdp=$this->_jml_pasien_keluarhidup($tgl_key1,$tgl_key2,$hcid,$base);
			$vdipnd=$this->_jml_pasien_keluardipindahkan($tgl_key1,$tgl_key2,$hcid,$base);
			$vmeninggal=$this->_jml_pasien_keluarmati($tgl_key1,$tgl_key2,$hcid,$base);
			$vjmlklr=$vhdp[0]+$vdipnd[0]+$vmeninggal[0]+$vmeninggal[1];
			
			//Lama Dirawat
			$vlmrwt=$vhdp[1]+$vdipnd[1]+$vmeninggal[2];
			if ($vjmlklr==0)
			{
				$vbor=0;
				$vbto=0;
				$vndr=0;
				$vgdr=0;
				$vtoi=0;
			}
			else
			{
				if ($vjmlklr!=0)
				{
					$vbor=round(($vlmrwt/$vjmlklr),2);
					$vbto=($vtt!=0)?round(($vjmlklr/$vtt),2):0;
					$vndr=round(($vmeninggal[0]/$vjmlklr),2);
					$vgdr=round((($vmeninggal[0]+$vmeninggal[1])/$vjmlklr),2);
					$vtoi= round(((365*$vtt) - intval($vjmlpsblm+$vjmlmsk-$vjmlklr))/$vjmlklr,2);
				}
			}
			$a=date ("z", mktime (0,0,0,$m1,$d1,$y));
			$b=date ("z", mktime (0,0,0,$m2,$d2,$y));
			$c=($b-$a);

			$pkrl_hm=$hp=$los=$inv_tt=0;	
			$pkrl_hm=$vjmlklr-$vdipnd[0];
			$hp=$vjmlmsk-$pkrl_hm;
			$los=($pkrl_hm!=0)?round(($hp/$pkrl_hm),2):0;
			$inv_tt=$c*$vtt;
			
			//Assign ROW
			$tpl->assignDynamic('row',array(
					'VNO'		=>  $no,
    				'VRUANG'	=>  $rs->fields['class_name'],
					'VJMLTT'	=>  $vtt,
					'VJMLPSBLM'	=>	$vjmlpsblm,
					'VPMSK'		=>	$vpmsk,
					'VPND'		=>	$vpnd,
					'VJMLMSK'	=>	$vjmlmsk,
					'VHDP'		=>	$vhdp[0],
					'VDIPND'	=>	$vdipnd[0],
					'VMENK48'	=>	$vmeninggal[0],
					'VMENL48'	=>	$vmeninggal[1],
					'VJMLKLR'	=>	$vjmlklr,
					'VLMRWT'	=>	$vlmrwt,
					'VHP'		=>  $hp,
					'VLOS'		=> $los,
					'VALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'VBOR'		=> ($inv_tt!=0)?round((($hp/$inv_tt)*100),2):'0',
					'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$hp)/$pkrl_hm),2):'0',
					'VBTO'		=> ($vtt!=0)?round(($pkrl_hm/$vtt),2):'0',
					'VNDR'		=> ($pkrl_hm!=0)?round((($vmeninggal[1]/$pkrl_hm)*100),2):'0',
					'VGDR'		=> ($pkrl_hm!=0)?round(((($vmeninggal[1]+$vmeninggal[0])/$pkrl_hm)*100),2):'0',
					));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	//======Sensus Harian Pasien Rawat Inap per-Bulan===
	function sub_sensus_harian_perbulan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('sensus_harian_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
		$dt = new dateparse;		
    		$hcid=$this->get_var('hcid');
		if (!$hcid)	$hcid=1;
    		$m=$this->get_var('m');
		$y=$this->get_var('y');
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) //tahun kabisat
		{			
			if (intval($m)%2==0)
			{
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else
			{
				$d2=31;
			}				
		}
		else
		{			
			if (intval($m)%2==0)
			{
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else
			{
				$d2=31;
			}
		}
    //aldo
    $hariini = date("Y-m-d H:i:s");		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('BLN',$tgls);
		//utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
    			'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class="textbox"')
          ));
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
   	$tgl_key1 = date('Y-m-d',$tstamp);
		//utk TEMPAT TIDUR
    $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
    $rs_tt = $base->dbquery($sql);
    $jmltt=intval($rs_tt->fields['jml_bed']);
		$tpl->assign('JMLTT',$jmltt);
		$vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;
		for ($i=$d1;$i<=$d2;$i++)
		{
			$tstamp = mktime(date('G'),0,0,$m,$i,$y);
    	$tgl_key1 = date('Y-m-d',$tstamp);
  	  $tstamp = mktime(date('G'),0,0,$m,$i,$y);
	    $tgl_key2 = date('Y-m-d',$tstamp);			
			//utk jmlpasien sebelumnya
			$dA=$i-1;$dB=$i+1;		 
		 	$tstamp = mktime(date('G'),0,0,$m,$dA,$y);
	    $tgl_keyA = date('Y-m-d',$tstamp);
		 	$tstamp = mktime(date('G'),0,0,$m,$dB,$y);
     	$tgl_keyB = date('Y-m-d',$tstamp);
     	$sql = "SELECT a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e WHERE a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid AND a.reg_date<'{$tgl_key1}' AND (a.discharge_date>'{$tgl_key1}' OR a.discharge_date~~'{$tgl_key1}%' OR a.discharge_date IS NULL)
ORDER BY e.name_real";
     	$rs_p = $base->dbquery($sql);
		 	$jmlpas=0;
		 	while (!$rs_p->EOF)
		 	{
		 	 	$regpid = $rs_p->fields['regpid'];
			 	//cek histori sipasien
			 	$sql = "SELECT a.* FROM patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d WHERE a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=$hcid AND (a.exit_date>'{$tgl_keyB}'	OR a.exit_date~~'{$tgl_key1}%')";
			 	$rs_cek = $base->dbquery($sql);
			 	if (!$rs_cek->EOF)
			 	{
				 	$jmlpas++;
			 	}
			 	else
			 	{
					if (($rs_p->fields['hcid']==$hcid)&&($rs_p->fields['start_booked']<$tgl_key1))
				 	{
					 	$jmlpas++;
				 	}
			 	}			 
				$rs_p->MoveNext();
		 	}
     	$vpawal=intval($jmlpas);
			//pasien masuk rawat
			$vpmsk=$this->_jml_pasien_msk($tgl_key1,$tgl_key2,$hcid,$base);
			$vppnd=$this->_jml_pasien_maskpindahan($tgl_key1,$tgl_key2,$hcid,$base);
			$vpjml=$vpawal+$vpmsk+$vppnd;
			//pasien keluar
			$vkhdp=$this->_jml_pasien_keluarhidup($tgl_key1,$tgl_key2,$hcid,$base);
			$vkpnd=$this->_jml_pasien_keluardipindahkan($tgl_key1,$tgl_key2,$hcid,$base);
			$vmeninggal=$this->_jml_pasien_keluarmati($tgl_key1,$tgl_key2,$hcid,$base);
			$vkmati1=$vmeninggal[0]+$vmeninggal[1];
			$vkjml=$vkhdp[0]+$vkpnd[0]+$vkmati1;
			//Lama Dirawat
			$vlmrwt=$vkhdp[1]+$vkpnd[1]+$vmeninggal[2];
			$vakhir=$vpjml-$vkjml;
			//Assign ROW
			$tpl->assignDynamic('row',array(
					'VNO'	=>	$i,					
    			'VPAWAL'  => $vpawal,
					'VPMSK'  => $vpmsk,
					'VPPND'	=>	$vppnd,
					'VPJML'	=>	$vpjml,
					'VKHDP'	=>	$vkhdp[0],
					'VKPND'	=>	$vkpnd[0],
					'VKMATI1'	=>	$vkmati1,
					'VKMATI2'	=>	$vmeninggal[0],
					'VKMATI3'	=>	$vmeninggal[1],
					'VKJML'	=>	$vkjml,
					'VLMRWT'	=>	$vlmrwt,
					'VAKHIR'	=>	$vakhir
					));
			$tpl->parseConcatDynamic('row');
			//utk jumlah keseluruhan
			$vjml2+=$vpawal;
			$vjml3+=$vpmsk;
			$vjml4+=$vppnd;
			$vjml5+=$vpjml;
			$vjml6+=$vkhdp[0];
			$vjml7+=$vkpnd[0];
			$vjml8+=$vkmati1;
			$vjml9+=$vmeninggal[0];
			$vjml10+=$vmeninggal[1];
			$vjml11+=$vkjml;
			$vjml12+=$vlmrwt;
			$vjml13+=$vakhir;
		}
		//--------assign jumlah keseluruhan---------
		$tpl->assign(array(
					'VJML2'	=>	$vjml2,
					'VJML3'	=>	$vjml3,
					'VJML4'	=>	$vjml4,
					'VJML5'	=>	$vjml5,
					'VJML6'	=>	$vjml6,
					'VJML7'	=>	$vjml7,
					'VJML8'	=>	$vjml8,
					'VJML9'	=>	$vjml9,
					'VJML10'	=>	$vjml10,
					'VJML11'	=>	$vjml11,
					'VJML12'	=>	$vjml12,
					'VJML13'	=>	$vjml13
					));
		
		$this->tpl = $tpl;
	}/*}}}*/

	//======Act_morbiditas====
	function sub_act_morbiditas($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('act_report_morbiditas.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->assign('BUTTON',$base->getLang('Lihat'));
		$tpl->assign('SAVE',$base->getLang('Save to Excell'));
		$tpl->assign('TITLE',$base->getLang('Data Morbiditas Pasien'));
		
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;		
		$tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tgls2 = "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$blns = "<select name=\"bln\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		$blns2 = "<select name=\"bln2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
    
    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
		  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
		  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
      $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
      ));
    }

    if($tipe == 1) {
      $type_text = ''.$base->getLang('Rawat Jalan').'';
    } else {
      $type_text = ''.$base->getLang('Rawat Inap').'';
    }
    
    $tpl->Assign(array(
      'THN' => $tgls,
      'BLN' => $blns,
      'THN2' => $tgls2,
      'BLN2' => $blns2,
      'TYPE_TEXT'  => $type_text,
      'TYPE'  => $tipe,
          ));
		$tpl->Assign('Y',$y);
		//sql
		$sql = "SELECT * FROM icd_igroup ORDER BY igid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row1',array(
							'IGID'	=>	$rs->fields['igid'],
							'IGNM'	=>	$rs->fields['igname']
						));
			$tpl->parseConcatDynamic('row1');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	//======Morbiditas Rawat Jalan===
	function sub_morbiditas($base)/*{{{*/
	{
    	//baru
    	if ($this->get_var('rep') == 'daily')  {
			return $this->sub_morbiditas_daily($base);
		}
    
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	{
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGANp'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }

    $bln = $this->get_var('bln',date('m'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid AND (".$sql_tmbh.") 
      ORDER BY a.igid";
//echo $sql_tmbh;
        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
		/*
		print('<pre>');
		print_r($this->icd_view_cols);
		print('<pre>');
		*/
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

            for ($j=$bln; $j<= $bln2; $j++)
            {
              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
              $sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
            }
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT icdsid,icdid,tipe,tahun,
            $sqlq
            FROM icd10_stat WHERE tipe=$tipe AND tahun=$y) f
          ON (e.icdid=f.icdid)
          ";
		  /*
		$sql = "
				select e.*,f.*
				from icd_diagnosa e LEFT JOIN
					 (SELECT icdsid,icdid,tipe,tahun,
							 $sqlq
					 FROM icd10_stat
					 WHERE tipe=1 AND tahun=$y) f ON (e.icddid=f.icdid)
				order by lower(e.diagnosa_name),e.no_dtd
				";
				*/
    //echo $sql;
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
					$lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=$type_p=0;
				}
				else
				{					
					$jumlah='
							<tr bgcolor="#FFFFFF">
								<td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$type_p.'</td>
							</tr>';
							
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
					$lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=$type_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
			  $child='<tr bgcolor="#FFFFFF">
					  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
					  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
			  $l = 0;
			  $p = 0;
			  $lp = 0;
			  $_lp = 0;
			  foreach ($this->icd_view_cols as $kk=>$vv)
			  {
				$l += $rs->fields['l_'.$vv[2]];
				$p += $rs->fields['p_'.$vv[2]];
				$lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
				$_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
				$val = 'lp_'.$vv[2];
				$$val += $_lp;
				$child .= '<td align="right" valign="top">'.$_lp.'</td>';	
			  }

			  if($tipe == 1) {
				$sqt = "
					   select count(b.reg_status)
					   from patient_icd a, regpatient b
					   where a.regpid=b.regpid and a.icdid={$rs->fields['icdid']}
                              ";
			  } elseif($tipe == 2) {
				$sqt = "
					  select count(b.reg_status)
					  from patient_icd a, regpatient b
					  where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icdid']}
					  ";
			  }
			  $type_p = $base->dbGetOne($sqt);
          
			  $child.='
					  <td align="right" valign="top">'.$l.'</td>
					  <td align="right" valign="top">'.$p.'</td>
					  <td align="right" valign="top">'.$lp.'</td>
					  <td align="right" valign="top">'.$type_p.'</td>
					  </tr>';
	
						$thn_l+=$l;
						$thn_p+=$p;
						$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		
		$jumlah='
				<tr bgcolor="#FFFFFF">
				  <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$type_p.'</td>
			  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

		$this->tpl = $tpl;
	}	/*}}}*/
	
	function sub_morbiditas_daily($base)
	{
				
		$is_excel=$this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_morbiditas_RL2B-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('rl2_detail_diagnosa.html');
		
		
		
		/*
		if($this->get_var('excell'))
		{
			$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
			
		}
		*/
		
		
		$tpl->defineDynamicBlock('row');
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;
		
		
		// SELASA 3 SEPTEMBER
		
		
		
		// ==================== BEGIN CONVERT TO EXCEL =================== //
		
			if(!empty($this->P))
	  		{
				$arr = $this->P;
				$link = "&mod=morbiditas&cmd=act";
				$link_excel = "print2.php?mod=rekap_perusahaan&cmd=act";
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
	  
		
		
		// =================== END CONVERT TO EXCEL ====================== //
		
		if ($tipe==1 || $tipe==3)	{
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
		} else { 
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
		}
		
		$day = $this->get_var('d1',date('d'));
		$day2 = $this->get_var('d2',date('d'));
		$bln = $this->get_var('m1',date('m'));
		$bln2 = $this->get_var('m2',date('m'));
		$thn = $this->get_var('y1',date('Y'));
		$thn2 = $this->get_var('y2',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
	
		$dp = new dateparse;
		$vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
		$vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
		$tpl->Assign('VPERIODE',$vperiode);
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				"D$z" => $tanggil[$z]['d'],
				"M$z" => $tanggil[$z]['m'],
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
		//====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
		
		if($tipe==2) $sqltipe = " where uncheck_rl2a <> 't'";
		elseif($tipe==1) $sqltipe = " where uncheck_rl2b <> 't'";
		elseif($tipe==3) $sqltipe = " where check_rl2b1 = 't'";
		else $sqltipe = " where check_rl2a1 = 't'";
		$sql = "
				select e.*,f.*
				from icd_diagnosa e LEFT JOIN
					 (
							SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
							$sqlq
							FROM icd10_stat_daily WHERE tipe=$tipe and
							tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
							GROUP BY icdid 
							) f
					 ON (e.icddid=f.icdid)
				$sqltipe
				order by lower(no_dtd), lower(diagnosa_name)
				";
		#echo $sql;
		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,'50','50');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
		$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		$i = 1;
		$hr0_28 = $hr_28_1 = $bln1_4 = $bln5_14 = $bln15_24 = $bln25_44 = $bln45_65 = $bln65 = $vkbl = $vkbp = $vjkb = $vtp = 0;
		while(!$rs->EOF)
		{
			$kbl = $kbp = $jkb = 0;
			foreach ($this->icd_view_cols as $kk=>$vv)
			{
				$kbl += @intval($rs->fields['l_'.$vv[2]]);
				$kbp += @intval($rs->fields['p_'.$vv[2]]);
				$jkb += @intval($rs->fields['l_'.$vv[2]])+@intval($rs->fields['p_'.$vv[2]]);
				$rs->fields['l_'.$vv[2]] = @intval($rs->fields['l_'.$vv[2]])+@intval($rs->fields['p_'.$vv[2]]);						
			}	
			
			if($tipe == 1 || $tipe == 3) {
				$sqt = "
					   select count(b.regpid)
					   from patient_icd a, regpatient b
					   where a.regpid=b.regpid and a.icdid={$rs->fields['icddid']}
							  ";
				//echo $rs->fields['l_15_24'].' => '.$sqt.'<br>';
			} elseif($tipe == 2 || $tipe == 4) {
				$sqt = "
					  select count(b.regpid)
					  from patient_icd a, regpatient b
					  where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}
					  ";
			}
			#echo $sqt.'<br>';
			$type_p = $base->dbGetOne($sqt);		
			
			$tpl->assignDynamic('row',array(
				'no'			=>	$i++.'.',
				'dtd'			=>	$rs->fields['no_dtd'],
				'ndt'			=>	$rs->fields['no_terperinci'],
				'diag'			=>	$rs->fields['diagnosa_name'],
				'hr0_28'		=>	($rs->fields['l_0']!='')?$rs->fields['l_0']:'',
				'hr_28_1'		=>	($rs->fields['l_1']!='')?$rs->fields['l_1']:'',
				'bln1_4'		=>	($rs->fields['l_1_4']!='')?$rs->fields['l_1_4']:'',
				'bln5_14'		=>	($rs->fields['l_5_14']!='')?$rs->fields['l_5_14']:'',
				'bln15_24'		=>	($rs->fields['l_15_24']!='')?$rs->fields['l_15_24']:'',
				'bln25_44'		=>	($rs->fields['l_25_44']!='')?$rs->fields['l_25_44']:'',
				'bln45_65'		=>	($rs->fields['l_45_65']!='')?$rs->fields['l_45_65']:'',
				'bln65'			=>	($rs->fields['l_65']!='')?$rs->fields['l_65']:'',
				'kbl'			=>	($kbl==0)?'':$kbl,
				'kbp'			=>	($kbp==0)?'':$kbp,
				'jkb'			=>	($jkb==0)?'':$jkb,
				'tp'			=>	($type_p==0)?'':$type_p
			));
			
			$hr0_28 += $rs->fields['l_0'];
			$hr_28_1 += $rs->fields['l_1'];
			$bln1_4 += $rs->fields['l_1_4'];
			$bln5_14 += $rs->fields['l_5_14'];
			$bln15_24 += $rs->fields['l_15_24'];
			$bln25_44 += $rs->fields['l_25_44'];
			$bln45_65 += $rs->fields['l_45_65'];
			$bln65 += $rs->fields['l_65'];			
			$vkbl += @intval($kbl);
			$vkbp += @intval($kbp);
			$vjkb += @intval($jkb);
			$vtp += @intval($type_p);
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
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
            'VPROV'     => $province,
			'TIPE'		=> $tipe,
			
			'hr0_28'		=>	($hr0_28==0)?'':$hr0_28,
			'hr_28_1'		=>	($hr_28_1==0)?'':$hr_28_1,
			'bln1_4'		=>	($bln1_4==0)?'':$bln1_4,
			'bln5_14'		=>	($bln5_14==0)?'':$bln5_14,
			'bln15_24'		=>	($bln15_24==0)?'':$bln15_24,
			'bln25_44'		=>	($bln25_44==0)?'':$bln25_44,
			'bln45_65'		=>	($bln45_65==0)?'':$bln45_65,
			'bln65'			=>	($bln65==0)?'':$bln65,
			'kbl'			=>	($vkbl==0)?'':$vkbl,
			'kbp'			=>	($vkbp==0)?'':$vkbp,
			'jkb'			=>	($vjkb==0)?'':$vjkb,
			'tp'			=>	($vtp==0)?'':$vtp
        ));
		
		$hy=$this->get_var('tipe');
		
		
		if($hy==3)
			$tex=''.$base->getLang('tingkat surveylan (RL2b1)').' ';
		elseif($hy==1)
			$tex=''.$base->getLang('Tingkat Morbiditas Pasien (RL2b)').'';
		elseif($hy==2)
			$tex=''.$base->getLang('Tingkat Morbiditas Pasien (RL2a)').'';
		elseif($hy==4)
			$tex=''.$base->getLang('Tingkat Surveylan (RL2a1)').'';
            
		$this->info_rs($base, $tpl);	
		$tpl->assign(array(
			'MORBIDITAS'=>$tex,
			'Periode'=>$base->getlang('Periode'),
			'Tampil'=>$base->getlang('Tampil'),
			'No. Urut'=>$base->getlang('No. Urut'),
			'No. DTD'=>$base->getlang('No. DTD'),
			'No. Daftar Terperinci'=>$base->getlang('No. Daftar Terperinci'),
			'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
			'JUMLAH'=>$base->getlang('JUMLAH'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'L'			=> 'M',
			'P'			=> 'F',
			'hr'		=> $base->getLang('hari'),
			'Tutup'		=> $base->getLang('Tutup'),
			
			));
		
		
		$this->tpl = $tpl;
	}
	
	function sub_morbiditas_daily_old($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
			$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
			//	$tpl = $base->_get_tpl('morbiditas.html');
			$tpl = $base->_get_tpl('rl2_detail_diagnosa.html');
		}
		
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		/*
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
		
    	//print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		*/
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
		  $tpl->Assign(array(
			"D$z" => $tanggil[$z]['d'],
			"M$z" => $tanggil[$z]['m'],
			"Y$z" => $tanggil[$z]['y'],
		  ));
		}

    
		$day = $this->get_var('d1',date('d'));
		$day2 = $this->get_var('d2',date('d'));
		$bln = $this->get_var('m1',date('m'));
		$bln2 = $this->get_var('m2',date('m'));
		$thn = $this->get_var('y1',date('Y'));
		$thn2 = $this->get_var('y2',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
	
		$dp = new dateparse;
		$vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
		$vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
		$tpl->Assign('VPERIODE',$vperiode);

			//sql#1  
			$sql0 = "SELECT b.*,c.* 
		  FROM icd_igroup b,icd_grdetail a,icd10 c 
		  WHERE a.igid=b.igid AND a.icdid=c.icdid -- AND (".$sql_tmbh.") 
		  ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
        
        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          ON (e.icdid=f.icdid)
          ";
		$sql = "
				select e.*,f.*
				from icd_diagnosa e LEFT JOIN
					 (
							SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
							$sqlq
							FROM icd10_stat_daily WHERE tipe=$tipe and
							tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
							GROUP BY icdid 
							) f
					 ON (e.icddid=f.icdid)
				";
echo $sql;

    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{			
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					

					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
				$child='<tr bgcolor="#FFFFFF">
					  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
					  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
				$l = 0;
				$p = 0;
				$lp = 0;
				$_lp = 0;
				
				foreach ($this->icd_view_cols as $kk=>$vv)
				{
					echo $vv[2].'<br>';
					$l += $rs->fields['l_'.$vv[2]];
					$p += $rs->fields['p_'.$vv[2]];
					$lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
					$_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
					$val = 'lp_'.$vv[2];
					$$val += $_lp;
					$child .= '<td align="right" valign="top">'.$_lp.'</td>';
				}
				
				$child.='
					  <td align="right" valign="top">'.$l.'</td>
					  <td align="right" valign="top">'.$p.'</td>
					  <td align="right" valign="top">'.$lp.'</td>
					  <td align="right" valign="top">-&nbsp;</td>
					  </tr>';
				
						$thn_l+=$l;
						$thn_p+=$p;
						$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['no_dtd'].'</td>
                      <td align="left" valign="top">'.$rs->fields['diagnosa_name'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
					  <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));		
										
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
					  <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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
            'VPROV'     => $province,
			'TIPE'		=> $tipe
        ));

		$this->tpl = $tpl;
	}	/*}}}*/

	function sub_morbiditas_daily_old2($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			/* die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>"); */
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    
    $day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));

    $dp = new dateparse;
    $vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
    $vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid -- AND (".$sql_tmbh.") 
      ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
        
        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          ON (e.icdid=f.icdid)
          ";
//echo $sql;

    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

		$this->tpl = $tpl;
	}	/*}}}*/

	function _old_sub_morbiditas($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $bln = $this->get_var('bln',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' '.$y.' - '.$dp->monthname[$bln2].' '.$y2;
    $tpl->Assign('VPERIODE',$vperiode);
		//sql#1  
		$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $l_0=$p_0=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $l_0=$p_0=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					//$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');
			if ($rs->fields['icdid'])
			{
      

				//sql#2/*{{{*/
			$sql="SELECT icdsid,icdid,tipe,tahun,
            (bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
      (bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
      (bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,
      (bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
      (bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,
      (bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4)+
      (bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS lp_1_4,

      (bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) +
      (bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) +
      (bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) +
      (bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS lp_5_14,

      (bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) +
      (bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) +
      (bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) +
      (bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS lp_15_24,

      (bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) +
      (bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) +
    (bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) +
      (bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) +
      (bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) +
      (bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) +
      (bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) +
      (bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS lp_25_44,

      (bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) +
      (bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) +
      (bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) +
      (bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) +
      (bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) +
      (bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) +
      (bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) +
      (bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS lp_45_65,

      (bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) +
      (bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS lp_65,
      thn_l,thn_p,thn_l_p
								FROM icd10_stat WHERE icdid={$rs->fields['icdid']} AND tipe=$tipe AND tahun=$y";					/*}}}*/
				$rs_child = $base->dbquery($sql);
				if (!$rs_child->EOF)
				{					
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['l_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['p_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_1_4'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_5_14'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_15_24'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_25_44'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_45_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
					$l_0+=$rs_child->fields['l_0'];
					$p_0+=$rs_child->fields['p_0'];
					$lp_1_4+=$rs_child->fields['lp_1_4'];
					$lp_5_14+=$rs_child->fields['lp_5_14'];
					$lp_15_24+=$rs_child->fields['lp_15_24'];
					$lp_25_44+=$rs_child->fields['lp_25_44'];
					$lp_45_65+=$rs_child->fields['lp_45_65'];
					$lp_65+=$rs_child->fields['lp_65'];
					$thn_l+=$rs_child->fields['thn_l'];
					$thn_p+=$rs_child->fields['thn_p'];
					$thn_l_p+=$rs_child->fields['thn_l_p'];					
				}
				else
				{
					$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
				}
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

		$this->tpl = $tpl;
	}	/*}}}*/

	function sub_orig_morbiditas($base)/*{{{*/
	{
    //baru
    if ($this->get_var('rep') == 'daily') return $this->sub_morbiditas_daily($base);
    
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $bln = $this->get_var('bln',date('m'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid AND (".$sql_tmbh.") 
      ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

            for ($j=$bln; $j<= $bln2; $j++)
            {
              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
              $sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
            }
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT icdsid,icdid,tipe,tahun,
            $sqlq
            FROM icd10_stat WHERE tipe=$tipe AND tahun=$y) f
          ON (e.icdid=f.icdid)
          ";
    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

		$this->tpl = $tpl;
	}	/*}}}*/
  
	/*=================================PRIVATE==================================*/
	function _jml_pasien_msk($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.is_discharged,e.regpid,a.name_real,a.name_marga,e.current_bed_nr,e.financial_class_nr FROM person a,regpatient e WHERE (
         a.pid=e.pid AND
         (e.reg_date>'$tgl1' OR e.reg_date~~'$tgl1%') AND (e.reg_date<'$tgl2' OR e.reg_date~~'$tgl2%') AND
         e.is_inpatient='t'
         )";
    $rs = $base->dbquery($sql);
    $no=0;
    while (!$rs->EOF)
    {
      $regpid=$rs->fields['regpid'];
      $discharged=$rs->fields['is_discharged'];
      $curr=$rs->fields['current_bed_nr'];
      //ambil ruangan pertama yg dimasukin
      $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND z.hbid=a.hbid AND a.hrid=b.hrid AND b.hcid=c.hcid) ORDER BY z.pbuid";
      $rs_cek = $base->dbquery($sql);
      if (!$rs_cek->EOF) // >=1
      {
        if ($rs_cek->fields['hcid']==$hcid)
        {
          $no++;
  	    }
	    }
      else
      {
        $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM regpatient z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND a.hbid=$curr AND a.hrid=b.hrid AND b.hcid=c.hcid)";
        $rs_cek = $base->dbquery($sql);
        if ($rs_cek->fields['hcid']==$hcid)
        {
          $no++;
        }
      }
      $rs->MoveNext();
		}
		return $no;
	}/*}}}*/

	function _jml_pasien_maskpindahan($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.reg_status,f.start_date,f.exit_date,e.regpid,a.name_real,
		a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr 
		FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f 
		WHERE (
            a.pid=e.pid AND
            f.hbid=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            e.regpid=f.regpid AND
            e.is_inpatient='t'
           ) ORDER BY f.pbuid";
    $rs = $base->dbquery($sql);      
		$no=0;
    $first=TRUE;			
    $regpid=0;
    $hrid=0;
    while (!$rs->EOF)
    {      	
    	if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&((substr($rs->fields['start_date'],0,10)==$tgl1)||(substr($rs->fields['start_date'],0,10)>$tgl1))&&((substr($rs->fields['start_date'],0,10)==$tgl2)||(substr($rs->fields['start_date'],0,10)<$tgl2)))
      {        	
      	$no++;          
      }
      $dari_rc = $rs->fields['rc'];
      $regpid = $rs->fields['regpid'];
      $hrid = $rs->fields['hrid'];
			if (((substr($rs->fields['exit_date'],0,10)==$tgl1)||(substr($rs->fields['exit_date'],0,10)>$tgl1))&&((substr($rs->fields['exit_date'],0,10)==$tgl2)||(substr($rs->fields['exit_date'],0,10)<$tgl2)))
      {
      	//cek curr
        $sql = "SELECT a.pid,e.current_bed_nr,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                a.pid=e.pid AND
                e.regpid=$regpid AND
                e.current_bed_nr=b.hbid AND
                b.hrid=c.hrid AND
                c.hcid=d.hcid AND
                d.hcid=$hcid AND
                e.is_inpatient='t' AND
                (b.start_booked LIKE '$tgl1%' OR b.start_booked>'$tgl1') AND
								(b.start_booked LIKE '$tgl2%' OR b.start_booked<'$tgl2')
            		)";
        $rs_cek = $base->dbquery($sql);
        if ((!$rs_cek->EOF)&&($rs_cek->fields['hrid']!=$hrid))
        {          	
        	$no++;            
        }
      }
      $first = FALSE;
      $rs->MoveNext();
    }     
		return $no;
	}/*}}}*/

	function _jml_pasien_keluarhidup($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,f.start_date,f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
            a.pid=e.pid AND
            e.current_bed_nr=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            d.hcid=$hcid AND
            e.is_discharged='t' AND
            (e.discharge_date>'$tgl1' OR e.discharge_date~~'$tgl1%') AND (e.discharge_date<'$tgl2' OR e.discharge_date~~'$tgl2%') AND
            e.reg_status<>'dead' AND
            e.is_inpatient='t' AND
            f.hbid=e.current_bed_nr AND e.regpid=f.regpid
            )";
     $rs = $base->dbquery($sql);
     $n[0]=0;
		 $n[1]=0;
     while (!$rs->EOF)
     {
     		$n[0]++;
				$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
				$n[1]+=$lm_rawat;
        $rs->MoveNext();
		 }
		 return $n;
	}/*}}}*/

	function _jml_pasien_keluardipindahkan($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.current_bed_nr,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(f.exit_date-f.start_date) AS lama_rawat FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
                        a.pid=e.pid AND
                        f.hbid=b.hbid AND
                        b.hrid=c.hrid AND
                        c.hcid=d.hcid AND
                        e.regpid=f.regpid AND
                        e.is_inpatient='t'
                        ) ORDER BY f.pbuid DESC";
    $rs = $base->dbquery($sql);
    $first=TRUE;
    $regpid=0;
    $hrid=0;
    $n[0]=0;
		$n[1]=0;
    while (!$rs->EOF)
    { 	
			//utk lama rawat	
			$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
			if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&((substr($rs->fields['exit_date'],0,10)>$tgl1)||(substr($rs->fields['exit_date'],0,10)==$tgl1))&&((substr($rs->fields['exit_date'],0,10)<$tgl2)||(substr($rs->fields['exit_date'],0,10)==$tgl2)))
      {
      	$n[0]++;
				$n[1]+=$lm_rawat;
      }
      $ke_rc = $rs->fields['rc'];
      $regpid = $rs->fields['regpid'];
      $hrid = $rs->fields['hrid'];
      if (((substr($rs->fields['exit_date'],0,10)>$tgl1)||(substr($rs->fields['exit_date'],0,10)==$tgl1))&&((substr($rs->fields['exit_date'],0,10)<$tgl2)||(substr($rs->fields['exit_date'],0,10)==$tgl2))&&($rs->fields['hcid']==$hcid))
      {
      	//cek curr
        $sql = "SELECT (SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                    a.pid=e.pid AND
                    e.regpid=$regpid AND
                    e.current_bed_nr=b.hbid AND
                    b.hrid=c.hrid AND
                    c.hcid=d.hcid AND
                    e.is_inpatient='t' AND
                    e.is_discharged='f'
                    )";
        $rs_cek = $base->dbquery($sql);
        if (!$rs_cek->EOF)
        {
        	$n[0]++;
					$n[1]+=$lm_rawat;
        }
      }
      $first = FALSE;
      $rs->MoveNext();
    }		
		return $n;
	}/*}}}*/

	function _jml_pasien_keluarmati($tgl1,$tgl2,$hcid,$base)/*{{{*/		
	{
		$sql = "SELECT f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
        a.pid=e.pid AND
        e.current_bed_nr=b.hbid AND
        b.hrid=c.hrid AND
        c.hcid=d.hcid AND
        d.hcid=$hcid AND
        e.is_discharged='t' AND
        (e.discharge_date>'$tgl1' OR e.discharge_date~~'$tgl1%') AND (e.discharge_date<'$tgl2' OR e.discharge_date~~'$tgl2%') AND
        e.reg_status LIKE 'dead' AND
        e.is_inpatient='t' AND
        f.hbid=e.current_bed_nr AND e.regpid=f.regpid
        )";
    $rs = $base->dbquery($sql);
    $n[0]=0;
		$n[1]=0;
		$n[2]=0;
    while (!$rs->EOF)
    {
      $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
			($lm_rawat>=48)?($n[1]++):($n[0]++);			
			$n[2]+=$lm_rawat;
			$rs->MoveNext();
    }
		return $n;
	}/*}}}*/

	function _lama_rawat($tgl1,$tgl2)/*{{{*/
	{
			$date_arr1=split ('[: -]', $tgl1);
			$date_arr2=split ('[: -]', $tgl2);			
			if (intval($date_arr1[0])%4==0)
			{
				$thn1=intval($date_arr1[0])*366*24;
				if (intval($date_arr1[1])%2==0)
				{
					(intval($date_arr1[1])==2)?($bln1=intval($date_arr1[1])*29*24):($bln1=intval($date_arr1[1])*30*24);
				}
				else
				{
					$bln1=intval($date_arr1[1])*31*24;
				}
				
			}
			else
			{
				$thn1=intval($date_arr1[0])*365*24;
				if (intval($date_arr1[1])%2==0)
				{
					(intval($date_arr1[1])==2)?($bln1=intval($date_arr1[1])*28*24):($bln1=intval($date_arr1[1])*30*24);
				}
				else
				{
					$bln1=intval($date_arr1[1])*31*24;
				}
			}
			
			if (intval($date_arr2[0])%4==0)
			{
				$thn2=intval($date_arr2[0])*366*24;
				if (intval($date_arr2[1])%2==0)
				{
					(intval($date_arr2[1])==2)?($bln2=intval($date_arr2[1])*29*24):($bln2=intval($date_arr2[1])*30*24);
				}
				else
				{
					$bln2=intval($date_arr2[1])*31*24;
				}
			}
			else
			{
				$thn2=intval($date_arr2[0])*365*24;
				if (intval($date_arr2[1])%2==0)
				{
					(intval($date_arr2[1])==2)?($bln2=intval($date_arr2[1])*28*24):($bln2=intval($date_arr2[1])*30*24);
				}
				else
				{
					$bln2=intval($date_arr2[1])*31*24;
				}
			}
			
			$lm_rawat=($thn2+$bln2+(intval($date_arr2[2])*24)+intval($date_arr2[3]))-($thn1+$bln1+(intval($date_arr1[2])*24)+intval($date_arr1[3]));
			return $lm_rawat;
	}/*}}}*/
 
	///ary test 6/4/2004
	function sub_lap_rekap($base)/*{{{*/
	{
    //echo date("H:i:s",time())."<br>";
    //$awal = $this->myutime();
	  $tpl = $base->_get_tpl('rekapitulasi_harian.html');
		$tpl->defineDynamicBlock('row');
        $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_short\'');
		$tpl->assign(array(
            'COMPANY' => $company,
            'TAMPIL'  => $base->getLang('Tampil')
        ));

		$dt = new dateparse;
		$d1=$this->get_var('d1');
		$d2=$this->get_var('d2');		
		$hcid=$this->get_var('hcid');
		$m1=$this->get_var('m1');
		$m2=$this->get_var('m2');
		$y=$this->get_var('y');
    
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
	  //echo "<b>".$d2.date("t",mktime(0,0,0,$m2,1,$y))."</b>"; 
    
		if (!$d1) $d1=date("d");
		if (!$d2) $d2=date("d");				
		if (!$m1) $m1=$m2=date("m");
		if (!$y) $y=date("Y");
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(0,0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d H:i:s',$tstamp);
		$tstamp = mktime(0,0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d H:i:s',$tstamp);

		$tgla=date ("z", mktime (0,0,0,$m1,$d1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$d2,$y));
		$range=($tglb-$tgla);
		

		//$range=$this->_lama_rawat($tgl_key1,$tgl_key2);
		if ($range<0)
		{
			die("<script language='javascript'>alert('".$base->getLang('Tanggal Ke-1 Lebih Besar dari pada tanggal Ke-2')." !!!');window.location.replace('?mod=perb_kinerja_prof&".MYSID."');</script>");
		}
		
    //untk tgl search
    $tgls = "<select name=\"d1\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d1)."</select>\r\n";
		$tpl->Assign('TGL1',$tgls);
		$tgls = "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";		
		$tpl->Assign('TGL2',$tgls);
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('TGL',$tgls);
	
		$sql="SELECT class_name,hcid,kapasitas,(date('$tgl_key2')-date('$tgl_key1'))+1 as jangka FROM hotel_class 
						WHERE is_temp_closed='f' AND status <> 2 ORDER BY roomprefix";
		$rs = $base->dbquery($sql);
    
		if ($rs->EOF)$tpl->assign('row','');
		
		
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=0;
		while (!$rs->EOF)
		{
			$col4=$col5=$col6=$col8=$col9=$col10=$col11=0;

			//utk TEMPAT TIDUR   -----AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')
				$sql = "
				SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
								WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND c.is_del='f'
								) AS jml_bed 
				FROM hotel_class a WHERE a.hcid='{$rs->fields['hcid']}' AND a.is_temp_closed='f' 
				";
				$rs_tt = $base->dbquery($sql);
				$vtt=intval($rs_tt->fields['jml_bed']);
				
				$tot3+=$vtt;
			//end jml tt
			//kapasitas manual/*{{{*/
        /*
				switch($rs->fields['hcid'])
				{
					case 1:$kap=0;break;//vvip
					case 2:$kap=7;break;//vip
					case 3:$kap=2;break;//kls1
					case 4:$kap=8;break;//kls2
					case 5:$kap=6;break;//kls3
					case 6:$kap=4;break;//ICU
					case 7:$kap=8;break;//bayi sehat
					case 8:$kap=5;break;//bayi sakit
					case 9:$kap=1;break;//isolasi icu
					case 10:$kap=3;break;//odc
					case 13:$kap=8;break;//kls1+
					case 14:$kap=2;break;//vk
					default:$kap=0;
				}
				$totkap=51;*//*}}}*/
       
        $kap=$rs->fields['kapasitas'];
        $totkap+=$kap;
				//end kapasitas
			//pasien sebelumnya 
				$col4=$this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_key1);
				
				$tot4+=$col4;
        //end pasien sebelumnya
		  
        // utk patient masuk
        $masuk=$this->_patient_masuk($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);
        $col5=$masuk['msk'];
        $col6=$masuk['pin'];
			
        $tot5+=$col5;
        $tot6+=$col6;
        //end patient masuk
        
        //utk patient krl
        $krl=$this->_patient_keluar($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
        $col8 =$krl['hdp'];
        $col9 =$krl['dpin'];
        $col10=$krl['mtk2'];
        $col11=$krl['mtl2'];
        
        $tot8+=$col8;
        $tot9+=$col9;
        $tot10+=$col10;
        $tot11+=$col11;
        //end utk patient krl

        //utk lama rawat
        $sisa=$this->_patient_sisa($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
        
        //utk hp
        $hp=0;
			/*for($i=1;$i<=$rs->fields['jangka'];$i++)
			{
				$tgl_sisa=date ("Y-m-d", mktime (0,0,0,$m1,$d1+$i,$y));
				$hp += $this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_sisa);
			}*/
      //echo "SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')<br>";
      
        $hp=$base->dbGetOne($sq="SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')");
        $tothp+=$hp;
        //end hp
				
        $col7	= $col5+$col6;
        $col12	= $col8+$col9+$col10+$col11;
			
        $tot7+=$col7;
        $tot12+=$col12;
        
        $pkrl_hm=$los=$inv_tt=0;	
        $pkrl_hm=$col12;//-$col9;
        $inv_tt=$rs->fields['jangka']*$vtt;
        $los=$krl['rwthari']+$sisa['rwthari'];
        $totlos+=$los;
        
        //$los=($pkrl_hm!=0)?round(($hp/$pkrl_hm),2):0;
			
        
        $tpl->assignDynamic('row',array(
              'VNO'			=>  $no+1,
              'VRUANG'	=>  $rs->fields['class_name'],
              'VJMLTT'	=>  $vtt,
              'VKAP'		=>  $kap,
              'VJMLPSBLM'	=>	$col4,
              'VPMSK'		=>	$col5,
              'VPND'		=>	$col6,
              'VJMLMSK'	=>	$col7,
              'VHDP'		=>	$col8,
              'VDIPND'	=>	$col9,
              'VMENK48'	=>	$col10,
              'VMENL48'	=>	$col11,
              'VJMLKLR'	=>	$col12,
              //'VLMRWT'	=>	$vlmrwt,
              'VHP'			=>  $hp,
              'VLOS'		=>	$los,
              'VALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
              'VBOR'		=> ($inv_tt!=0)?round((($hp/$inv_tt)*100),2):'0',
              'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$hp)/$pkrl_hm),2):'0',
              'VBTO'		=> ($vtt!=0)?round(($pkrl_hm/$vtt),2):'0',
              'VNDR'		=> ($pkrl_hm!=0)?round((($col11/$pkrl_hm)*100),2):'0',
              'VGDR'		=> ($pkrl_hm!=0)?round(((($col11+$col10)/$pkrl_hm)*100),2):'0',
              ));
              

        $jangka=$rs->fields['jangka'];
        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
        $no++;	
    }
    
	//----------------jumlah
    $pkrl_hm=$los=$inv_tt=0;	
    $pkrl_hm=$tot12;
    $los=$totlos;
    //$los=($pkrl_hm!=0)?round(($tothp/$pkrl_hm),2):0;
    $inv_tt=$jangka*$tot3;
		
    
    $tpl->assign(array(
          'TVJMLTT'		=>  $tot3,
					'TVKAP'			=> $totkap,
					'TVJMLPSBLM'=>	$tot4,
					'TVPMSK'		=>	$tot5,
					'TVPND'			=>	$tot6,
					'TVJMLMSK'	=>	$tot7,
					'TVHDP'			=>	$tot8,
					'TVDIPND'		=>	$tot9,
					'TVMENK48'	=>	$tot10,
					'TVMENL48'	=>	$tot11,
					'TVJMLKLR'	=>	$tot12,
					//'TVLMRWT'	=>	$vlmrwt,
					'TVHP'			=>  $tothp,
					'TVLOS'			=>	$los,
					'TVALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'TVBOR'			=> ($inv_tt!=0)?round((($tothp/$inv_tt)*100),2):'0',
					'TVTOI'			=> ($pkrl_hm!=0)?round((($inv_tt-$tothp)/$pkrl_hm),2):'0',
					'TVBTO'			=> ($tot3!=0)?round(($pkrl_hm/$tot3),2):'0',
					'TVNDR'			=> ($pkrl_hm!=0)?round((($tot11/$pkrl_hm)*100),2):'0',
					'TVGDR'			=> ($pkrl_hm!=0)?round(((($tot11+$tot10)/$pkrl_hm)*100),2):'0',
          'SID'       => MYSID,
					));
  
    //echo date("H:i:s",time())."<br>";
    
    //$akhir = $this->myutime();
    //$beda = $akhir - $awal;
   // echo "<b>Time required: $beda</b><br>";
    $this->info_rs($base, $tpl);	
	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'Kapasitas'=>$base->getlang('Kapasitas'),
		'Tersedia'=>$base->getlang('Tersedia'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'PASIEN MASUK RAWAT'=>$base->getlang('PASIEN MASUK RAWAT'),
		'PASIEN KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'JML'=>$base->getlang('JML'),
		'MENINGGAL'=>$base->getlang('MENINGGAL'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JML'		=> $base->getlang('JML'),
		'HIDUP'		=> $base->getlang('HIDUP'),
		'DI PND'	=> $base->getlang('DI PND'),
		'JAM'		=> $base->getlang('JAM '),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		'Lama Rawat'=> $base->getlang('Lama Rawat'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
		//'RS IBU DAN ANAK BRAWIJAYA'	=> $base->getlang('Rumah Sakit IBU DAN ANAK BRAWIJAYA'),
		'Kembali'	=> $base->getlang('kembali'),
		'Tutup'		=> $base->getlang('tutup'),
		));





    $this->tpl = $tpl;
  }/*}}}*/

	function sub_lap_rekap_bulan($base)/*{{{*/
	{
    //echo date("H:i:s",time())."<br>";
    //$awal = $this->myutime();
	  
    $tpl = $base->_get_tpl('rekapitulasi_bulanan.html');
		$tpl->defineDynamicBlock('row');
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
		
    $m1=$this->get_var('m1',date("m"));
		$m2=$this->get_var('m2',date("m"));
		$y=$this->get_var('y',date("Y"));
   
    if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
    if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('THN',$tgls);
	
    /*
		$sql="SELECT SUM(msk) AS msk, SUM(msk_pin) AS msk_pin, SUM(krl_hdp) AS krl_hdp, SUM(krl_pin) AS krl_pin, 
      SUM(krlk2) AS krlk2, SUM(krll2) AS krll2, SUM(hp) AS hp, SUM(los) AS los, hcid, class
      FROM report_static WHERE bulan >='{$m1}' AND bulan <='{$m2}' AND tahun='{$y}' 
      GROUP BY hcid, class, roomprefix
      ORDER BY roomprefix";*/
    $sql="SELECT SUM(a.msk) AS msk, SUM(a.msk_pin) AS msk_pin, SUM(a.krl_hdp) AS krl_hdp, SUM(a.krl_pin) AS krl_pin, 
      SUM(a.krlk2) AS krlk2, SUM(a.krll2) AS krll2, SUM(a.hp) AS hp, SUM(a.los) AS los, a.hcid, a.class
      FROM report_static a, hotel_class b 
      WHERE a.hcid=b.hcid AND b.status <> '2' AND b.is_temp_closed='f' AND 
      a.bulan >='{$m1}' AND a.bulan <='{$m2}' AND a.tahun='{$y}' 
      GROUP BY a.hcid, a.class, a.roomprefix
      ORDER BY a.roomprefix";

		$rs = $base->dbquery($sql);
		//echo $sql;
    
		if ($rs->EOF)$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		
		
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		while (!$rs->EOF)
		{

      $sblm=$base->dbGetOne("SELECT sebelum FROM report_static WHERE hcid='{$rs->fields['hcid']}' 
                                AND bulan ='{$m1}' AND  tahun='{$y}'");
      
      $sql="SELECT kap,sedia,modify_time FROM report_static WHERE hcid='{$rs->fields['hcid']}' 
        AND bulan ='{$m2}' AND tahun='{$y}'";
      $rs1=$base->dbquery($sql);
      
      $pkrl_hm=$rs->fields['krl_hdp']+$rs->fields['krl_pin']+$rs->fields['krlk2']+$rs->fields['krll2'];
			$inv_tt=$jangka*$rs1->fields['sedia'];

		  $totkap+=$rs1->fields['kap'];
      $tot3+=$rs1->fields['sedia'];
      $tot4+=$sblm;
      $tot5+=$rs->fields['msk'];
      $tot6+=$rs->fields['msk_pin'];
      $tot7+=$rs->fields['msk']+$rs->fields['msk_pin'];
      $tot8+=$rs->fields['krl_hdp'];
      $tot9+=$rs->fields['krl_pin'];
      $tot10+=$rs->fields['krlk2'];
      $tot11+=$rs->fields['krll2'];
      $tot12+=$pkrl_hm;;
      $tothp+=$rs->fields['hp'];
      $totlos+=$rs->fields['los'];
			
			$tpl->assignDynamic('row',array(
            'VNO'			=>  $no+1,
            'VRUANG'	=>  $rs->fields['class'],
            'VJMLTT'	=>  $rs1->fields['sedia'],
            'VKAP'		=>  $rs1->fields['kap'],
            'VJMLPSBLM'	=>$sblm,
            'VPMSK'		=>	$rs->fields['msk'],
            'VPND'		=>	$rs->fields['msk_pin'],
            'VJMLMSK'	=>	$rs->fields['msk']+$rs->fields['msk_pin'],
            'VHDP'		=>	$rs->fields['krl_hdp'],
            'VDIPND'	=>	$rs->fields['krl_pin'],
            'VMENK48'	=>	$rs->fields['krlk2'],
            'VMENL48'	=>	$rs->fields['krll2'],
            'VJMLKLR'	=>	$pkrl_hm,
            'VHP'			=>  $rs->fields['hp'],
            'VLOS'		=>	$rs->fields['los'],
            'VALOS'		=> ($pkrl_hm!=0)?round(($rs->fields['los']/$pkrl_hm),2):'0',
            'VBOR'		=> ($inv_tt!=0)?round((($rs->fields['hp']/$inv_tt)*100),2):'0',
            'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$rs->fields['hp'])/$pkrl_hm),2):'0',
            'VBTO'		=> ($rs1->fields['sedia']!=0)?round(($pkrl_hm/$rs1->fields['sedia']),2):'0',
            'VNDR'		=> ($pkrl_hm!=0)?round((($rs->fields['krll2']/$pkrl_hm)*100),2):'0',
            'VGDR'		=> ($pkrl_hm!=0)?round(((($rs->fields['krll2']+$rs->fields['krlk2'])/$pkrl_hm)*100),2):'0',
            ));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
	
    //----------------jumlah
    $pkrl_hm=$los=$inv_tt=0;	
    $pkrl_hm=$tot12;
    $los=$totlos;
    $inv_tt=$jangka*$tot3;
		
    $tpl->assign(array(
					'TVJMLTT'		=>  $tot3,
					'TVKAP'			=>  $totkap,
					'TVJMLPSBLM'=>	$tot4,
					'TVPMSK'		=>	$tot5,
					'TVPND'			=>	$tot6,
					'TVJMLMSK'	=>	$tot7,
					'TVHDP'			=>	$tot8,
					'TVDIPND'		=>	$tot9,
					'TVMENK48'	=>	$tot10,
					'TVMENL48'	=>	$tot11,
					'TVJMLKLR'	=>	$tot12,
					'TVHP'			=>  $tothp,
					'TVLOS'			=>	$los,
					'TVALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'TVBOR'			=> ($inv_tt!=0)?round((($tothp/$inv_tt)*100),2):'0',
					'TVTOI'			=> ($pkrl_hm!=0)?round((($inv_tt-$tothp)/$pkrl_hm),2):'0',
					'TVBTO'			=> ($tot3!=0)?round(($pkrl_hm/$tot3),2):'0',
					'TVNDR'			=> ($pkrl_hm!=0)?round((($tot11/$pkrl_hm)*100),2):'0',
					'TVGDR'			=> ($pkrl_hm!=0)?round(((($tot11+$tot10)/$pkrl_hm)*100),2):'0',
          'VUPDATE'   => $dt->dbtstamp2stringlong($rs1->fields['modify_time']),
          'SID'       => MYSID
					));




	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'Kapasitas'=>$base->getlang('Kapasitas'),
		'Tersedia'=>$base->getlang('Kapasitas'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'PASIEN MASUK RAWAT'=>$base->getlang('PASIEN MASUK RAWAT'),
		'JML'=>$base->getlang('JML'),
		'HIDUP'=>$base->getlang('JML'),
		'PASIEN KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'MENINGGAL'=>$base->getlang('PASIEN KELUAR'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'Tutup'		=> $base->getlang('tutup'),
		'Keterangan'=> $base->getlang('Keterangan'),
		'Terakhir'	=> $base->getlang('Terakhir'),
		'JAM'		=> $base->getlang('JAM '),
		'DI PND'	=> $base->getlang('DI PND'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JUMLAH'	=> $base->getlang('JUMLAH'),
		'HARI'		=> $base->getlang('HARI'),
		'KALI'		=> $base->getlang('kali'),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		));
		
	$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_lap_rekap_sts($base)/*{{{*/
	{
    $dt = new dateparse;
		$d1=1;
		$d2=date("d");		
		$m1=date("m");
		$m2=date("m");
		$y=date("Y");
    
    if(($this->get_var('m')!='')&&($this->get_var('y')!=''))//setup
    {
      $m1=$m2=$this->get_var('m');
      $y=$this->get_var('y');
      $d2=date('t',mktime(0,0,0,$m2,1,$y));
    }
    
    $tstamp = mktime(0,0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d H:i:s',$tstamp);
		$tstamp = mktime(0,0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d H:i:s',$tstamp);
    $skr=date('Y-m-d H:i:s');
		
    $sql="SELECT class_name,hcid,kapasitas,roomprefix,(date('$tgl_key2')-date('$tgl_key1'))+1 as jangka FROM hotel_class 
						WHERE is_temp_closed='f' ORDER BY roomprefix";
		$rs = $base->dbquery($sql);
		
    while (!$rs->EOF)
		{

			//utk TEMPAT TIDUR   -----AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')
			$sql = "
				SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
								WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND c.is_del='f'
								) AS jml_bed 
				FROM hotel_class a WHERE a.hcid='{$rs->fields['hcid']}' AND a.is_temp_closed='f' 
				";
			$rs_tt = $base->dbquery($sql);
			$vtt=intval($rs_tt->fields['jml_bed']);
      $sblm=$this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_key1);
      $masuk=$this->_patient_masuk($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);
			$krl=$this->_patient_keluar($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
			$sisa=$this->_patient_sisa($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
      $hp=$base->dbGetOne("SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')");
	    
      $rec=array(
          'hcid'      =>$rs->fields['hcid'],
          'roomprefix'=>$rs->fields['roomprefix'],
          'class'     =>$rs->fields['class_name'],
          'kap'       =>$rs->fields['kapasitas'],
          'sedia'     =>$vtt,
          'sebelum'   =>$sblm,
          'msk'       =>$masuk['msk'],
          'msk_pin'   =>$masuk['pin'],
          'krl_hdp'   =>$krl['hdp'],
          'krl_pin'   =>$krl['dpin'],
          'krlk2'     =>$krl['mtk2'],
          'krll2'     =>$krl['mtl2'],
          'hp'        =>$hp,
          'los'       =>$krl['rwthari']+$sisa['rwthari'],
          'bulan'     =>$m1,
          'tahun'     =>$y,
          'modify_time'=>$skr,
          );	
      $restid=$base->dbGetOne("SELECT restid FROM report_static WHERE hcid='{$rs->fields['hcid']}' AND bulan='{$m1}' 
                                AND tahun='{$y}'");

      $sql1="SELECT * FROM report_static WHERE hcid='{$rs->fields['hcid']}' AND bulan='{$m1}' AND tahun='{$y}'";
      $rs1=$base->dbquery($sql1);
      
      if(empty($restid))
        $sql2=$base->db->getInsertSQL($rs1,$rec);
      else
        $sql2=$base->db->getUpdateSQL($rs1,$rec);

      $rs2=(!empty($sql2))?$base->dbquery($sql2):true;
      
      if($rs2)
        echo "ok";
      else 
        echo "error!!!";
			
      $rs->MoveNext();
		}
	}/*}}}*/
  
	function _patient_sebelum($base,$hcid,$tgl)/*{{{*/
	{
    return $base->dbGetOne("SELECT patient_sebelum('{$hcid}','{$tgl}')");
    
      //jml pasien sebelumnya yang udah keluar
			$sql_pa_se1 = "
					SELECT count(b.regpid) AS jml
          FROM v_pbu_class b 
          WHERE b.hcid='{$hcid}' 
						AND date(b.start_date) < '{$tgl}' AND date(b.exit_date) >='{$tgl}'
					";

			//jml pasien sebelumnya yang blm keluar
			$sql_pa_se2 = "
					SELECT count(a.regpid) AS jml FROM v_reg_bed_class a
					WHERE a.hcid='{$hcid}' AND date(a.reg_date) < '{$tgl}' AND 
            is_discharged='f' AND a.regpid NOT IN 
					  (SELECT b.regpid FROM v_pbu_class b 
             WHERE b.hcid <>'{$hcid}' AND date(b.start_date) < '{$tgl}' 
  					AND date(b.exit_date) >='{$tgl}')
					";

   
		$pa_se=0;
    //kalau tgl adalah hari ini atau yg akan datang, jgn make cache ...
    $tglt = $base->db->UnixTimeStamp($tgl);
    
    if ($tglt >= time())
    {
  		//jml pasien sebelumnya yang udah keluar
			$pa_se +=$base->dbGetOne($sql_pa_se1);
			//jml pasien sebelumnya yang blm keluar
			$pa_se +=$base->dbGetOne($sql_pa_se2);
    }
    else
    {
      /*
  		//jml pasien sebelumnya yang udah keluar
      $rs = $base->db->CacheExecute($sql_pa_se1);
			$pa_se += $rs->fields['jml'];
			//jml pasien sebelumnya yang blm keluar
      $rs = $base->db->CacheExecute($sql_pa_se2);
			$pa_se += $rs->fields['jml'];
      */
      
			$pa_se +=$base->dbGetOne($sql_pa_se1);
			$pa_se +=$base->dbGetOne($sql_pa_se2);
    }
			return $pa_se;
 	}/*}}}*/
 
	function _patient_sisa($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
		$pa_se=$rwtjam=$rwthari=0;
		$tgl_arr2=split ('[: -]', $tgl2);
		$tgl2a  = date('Y-m-d H:i:s',mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]));
		
		//jml pasien sebelumnya yang udah keluar

			$sql1="SELECT b.regpid,b.pbuid,b.start_date,b.exit_date
						FROM v_pbu_class b WHERE b.hcid='{$hcid}' AND date(b.start_date) < '{$tgl2a}' AND date(b.exit_date)>='{$tgl2a}'";
				//loop trus tanya
			$rs1 = $base->dbquery($sql1);
				while (!$rs1->EOF)
				{
					$tgla=($rs1->fields['start_date'] < $tgl1)?$tgl1:$rs1->fields['start_date'];
					$tglb=($rs1->fields['exit_date'] > $tgl2)?$tgl2:$rs1->fields['exit_date'];
					
					$lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
					$rwtjam +=$lama_rawat['jam'];
					$rwthari+=$lama_rawat['hari'];
					$rs1->MoveNext();
				}
			
			//jml pasien sebelumnya yang blm keluar
			$sql2="SELECT a.regpid,a.reg_date FROM v_reg_bed_class a
						WHERE a.hcid='{$hcid}' AND date(a.reg_date) < '{$tgl2a}' AND is_discharged='f' ";
			$rs2 = $base->dbquery($sql2);
				while (!$rs2->EOF)
				{
					$awal=$base->dbGetOne("SELECT a.exit_date FROM v_pbu_class a WHERE a.pbuid=(SELECT max(pbuid) 
															FROM v_pbu_class WHERE regpid='{$rs2->fields['regpid']}' 
															AND date(exit_date) > '{$tgl1}' AND date(exit_date) <= '{$tgl2}')
                              ");
					if(empty($awal))
					{
						$tglc=($rs2->fields['reg_date'] > $tgl1)?$rs2->fields['reg_date']:$tgl1;
					}
          else
          {
						$tglc=$awal;
					}
					$tgld=$tgl2;
					$lama_rawat1=$this->_hitung_waktu($base,$tglc,$tgld);
					$rwtjam +=$lama_rawdat1['jam'];
					$rwthari+=$lama_rawat1['hari'];
					//if($rs2->fields['regpid']=='8960')echo "<br><B><CENTER>".$lama_rawat1['hari']."</CENTER></B><br>";
					$rs2->MoveNext();
				}
			
			return array('rwtjam'=>$rwtjam,'rwthari'=>$rwthari);
	}/*}}}*/

	function _patient_masuk($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
    //echo "SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')";
    $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')")));
    return array('msk'=>intval($msk[0]),'pin'=>intval($msk[1]));
      
      $msk=$pin=0;
			$sql1="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
					FROM v_pbu_class a
					WHERE a.hcid='{$hcid}' AND date(a.start_date) >= '{$tgl1}' AND date(a.start_date) <= '{$tgl2}'
					";
			$rs1 = $base->dbquery($sql1);
				while (!$rs1->EOF)
				{
					//cek masuk rawat
					$cex_msk=$base->dbGetOne("
										SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
										WHERE b.regpid='{$rs1->fields['regpid']}' 
										AND b.exit_date <='{$rs1->fields['start_date']}' AND b.pbuid <'{$rs1->fields['pbuid']}')		
										");
					if(empty($cex_msk))
					{
						$msk++;//masuk pertama
					}
					elseif($cex_msk != $hcid)
					{
						$pin++;//masuk pindahan
					}
					$rs1->MoveNext();
				}
				
				
				//patient yg blm krl 
				$sql3="SELECT a.regpid,date(a.reg_date) as reg_date FROM v_reg_bed_class a 
                WHERE a.hcid='{$hcid}' AND a.is_discharged='f' AND date(a.reg_date) <= '{$tgl2}' ";
				$rs3 = $base->dbquery($sql3);

				while (!$rs3->EOF)
				{
					//cek masuk rawat
					$pernah=$base->dbGetOne("SELECT count(pbuid) FROM v_pbu_class WHERE regpid='{$rs3->fields['regpid']}'");
					$cex_msk1=$base->dbGetOne("
										SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
										WHERE b.regpid='{$rs3->fields['regpid']}' AND date(a.exit_date) >= '{$tgl1}' 
                    AND date(a.exit_date) <= '{$tgl2}') 	
										");
					$tgl_arr=split ('[: -]', $rs3->fields['reg_date']);
					$tglcek  = date('Y-m-d H:i:s',mktime (0,0,0,$tgl_arr[1]  ,$tgl_arr[2],$tgl_arr[0]));
					
					if((empty($cex_msk1))&&(($tglcek >= $tgl1)&&($tglcek <= $tgl2))&&($pernah==0))
					{
						$msk++;//masuk pertama
					}
					elseif(($cex_msk1 != $hcid)&&(!empty($cex_msk1)))
					{
						$pin++;//masuk pindahan
					}
					
					$rs3->MoveNext();
				}

				return array('msk'=>$msk,'pin'=>$pin);
			//end patient masuk
	}/*}}}*/

	function _patient_keluar($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
    /*echo "SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')";
  	$krl=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')")));
		return array(
        'hdp'=>intval($krl[0]),
        'dpin'=>intval($krl[1]),
        'mtk2'=>intval($krl[2]),
        'mtl2'=>intval($krl[3]),
        'rwtjam'=>0,
        'rwthari'=>0
        );
		*/
    $hdp=$dpin=$mtk2=$mtl2=$rwtjam=$rwthari=0;
		
		$sql2="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
					FROM v_pbu_class a
					WHERE a.hcid='{$hcid}' AND date(a.exit_date) >= '{$tgl1}' AND date(a.exit_date) <= '{$tgl2}'
					";
		$rs2 = $base->dbquery($sql2);
				
				while (!$rs2->EOF)
				{
					$tgl_arr2=split ('[: -]', $tgl2);
					$tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
					$tgla=($rs2->fields['start_date'] < $tgl1)?$tgl1:$rs2->fields['start_date'];
					$tglb=($rs2->fields['exit_date'] > $tgl2a)?$tgl2:$rs2->fields['exit_date'];
					
					$lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
					$rwtjam +=$lama_rawat['jam'];
					$rwthari+=$lama_rawat['hari'];
					
					//cek krl rawat
					$cex_krl=$base->dbGetOne("
										SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT min(b.pbuid) FROM v_pbu_class b 
										WHERE b.regpid='{$rs2->fields['regpid']}' 
										AND b.start_date >='{$rs2->fields['exit_date']}' AND b.pbuid >'{$rs2->fields['pbuid']}')		
										");
										
					if(empty($cex_krl))
					{
						$sql_mati="SELECT reg_status,is_discharged,(date(discharge_date)-date(reg_date)) as jml_hari,hcid 
											FROM v_reg_bed_class WHERE regpid='{$rs2->fields['regpid']}'";
						$rsm = $base->dbquery($sql_mati);
						
						if($rsm->fields['is_discharged']=='t')
						{
							if($rsm->fields['reg_status']=='dead')
							{
									if($rsm->fields['jml_hari']<=2)
									{
										$mtk2++;//mati < 48jam
									}
                  else
                  {
										$mtl2++;//mati > 48jam
									}
              }
              else
              {
									$hdp++;//krl hidup
              }
						}
            else
            {
								//$cex_dpin=$base->dbGetOne("SELECT a.hcid FROM v_reg_bed_class a WHERE a.regpid='{$rs2->fields['regpid']}'");
								if($rsm->fields['hcid'] != $hcid)$dpin++;
						}

					}
					elseif($cex_krl != $hcid)
					{
						$dpin++;//dipindahkan
					}
					
					$rs2->MoveNext();
				}
				return array('hdp'=>$hdp,'dpin'=>$dpin,'mtk2'=>$mtk2,'mtl2'=>$mtl2,'rwtjam'=>$rwtjam,'rwthari'=>$rwthari);
	}/*}}}*/

	function _hitung_waktu($base,$tgl1,$tgl2)/*{{{*/
	{
		//jam
		$tgl1=substr($tgl1,0,16);
		$tgl2=substr($tgl2,0,16);
		$jam =intval((strtotime($tgl2)-strtotime($tgl1))/3600);
		//hari
		$tgl_arr1=split ('[: -]', $tgl1);
		$tgl1a  =mktime (0,0,0,$tgl_arr1[1]  ,$tgl_arr1[2],$tgl_arr1[0]);
		$tgl_arr2=split ('[: -]', $tgl2);
		$tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
		 
		$hari=intval(($tgl2a-$tgl1a)/86400); 
		return array('jam'=>$jam,'hari'=>$hari);
	}/*}}}*/

	//======Sensus Harian Pasien Rawat Inap Bulan===
  function sub_sensus_harian_bulan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('sensus_harian_pasien.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $hcid=$this->get_var('hcid');
    if (!$hcid) $hcid=1;
	$d=$this->get_var('d',date('d'));
    $m=$this->get_var('m',date('m'));
    $y=$this->get_var('y',date('Y'));
	/*
	$dd=$this->get_var('dd',date('d'));
    $mm=$this->get_var('mm',date('m'));
    $yy=$this->get_var('yy',date('Y'));
	*/
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");

    $vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;

    $tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
	#$tgls .= "<select name=\"d\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";
	/*
	$tgls .= " S/D <select name=\"dd\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($dd)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"mm\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($mm)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"yy\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($yy,$yy-3,$yy)."</select>\r\n";
	*/
    $tpl->Assign('BLN',$tgls);

    //utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
          'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class="textbox"')
          ));
    $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%') AND c.is_del='f') AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
    $rs_tt = $base->dbquery($sql);
    $jmltt=intval($rs_tt->fields['jml_bed']);
    $tpl->assign('JMLTT',$jmltt);


    $lastday = date('t',mktime (0,0,0,$m,1,$y));
    for($i=1;$i<=$lastday;$i++)
    {
      $now=date('Y-m-d H:i:s');
      $day= date('Y-m-d H:i:s',mktime (0,0,0,$m,$i,$y));
      $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$i+1,$y));

      if($day > $now)
      {
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VPAWAL'  => '-',
            'VPMSK'   => '-',
            'VPPND'   =>  '-',
            'VPJML'   =>  '-',
            'VKHDP'   =>  '-',
            'VKPND'   =>  '-',
            'VKMATI1' =>  '-',
            'VKMATI2' =>  '-',
            'VKMATI3' =>  '-',
            'VKJML'   =>  '-',
            'VLMRWT'  =>  '-',
            'VAKHIR'  =>  '-'
            ));
      }else{
        $p_awal =$this->_patient_sebelum($base,$hcid,$day);
        $p_akhir=$this->_patient_sebelum($base,$hcid,$nextday);
        $p_msk  =$this->_patient_masuk($base,$hcid,$day,$day);
        $p_krl  =$this->_patient_keluar($base,$hcid,$day,$day);


        $tpl->assignDynamic('row',array(
            'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO' =>  $i,
            'VPAWAL'  => $p_awal,
            'VPMSK'   => $p_msk['msk'],
            'VPPND'   =>  $p_msk['pin'],
            'VPJML'   =>  $p_msk['pin']+$p_msk['msk']+$p_awal,
            'VKHDP'   =>  $p_krl['hdp'],
            'VKPND'   =>  $p_krl['dpin'],
            'VKMATI1' =>  $p_krl['mtk2']+$p_krl['mtl2'],
            'VKMATI2' =>  $p_krl['mtk2'],
            'VKMATI3' =>  $p_krl['mtl2'],
            'VKJML'   =>  $p_krl['dpin']+$p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'],
            'VLMRWT'  =>  $vlmrwt,
            'VAKHIR'  =>  $p_akhir
            ));
      }
      $tpl->parseConcatDynamic('row');
      //utk jumlah keseluruhan
        $vjml2+=$p_awal;
        $vjml3+=$p_msk['msk'];
        $vjml4+=$p_msk['pin'];
        $vjml5+=$p_msk['pin']+$p_msk['msk']+$p_awal;
        $vjml6+=$p_krl['hdp'];
        $vjml7+=$p_krl['dpin'];
        $vjml8+=$p_krl['mtk2']+$p_krl['mtl2'];
        $vjml9+=$p_krl['mtk2'];
        $vjml10+=$p_krl['mtl2'];
        $vjml11+=$p_krl['dpin']+$p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'];
        $vjml12+=$vlmrwt;
        $vjml13+=$p_akhir;
    }
    //--------assign jumlah keseluruhan---------
    $tpl->assign(array(
          'VJML2' =>  $vjml2,
          'VJML3' =>  $vjml3,
          'VJML4' =>  $vjml4,
          'VJML5' =>  $vjml5,
          'VJML6' =>  $vjml6,
          'VJML7' =>  $vjml7,
          'VJML8' =>  $vjml8,
          'VJML9' =>  $vjml9,
          'VJML10'  =>  $vjml10,
          'VJML11'  =>  $vjml11,
          'VJML12'  =>  $vjml12,
          'VJML13'  =>  $vjml13
          ));





	$tpl->assign(array(
		'SENSUS_HARIAN_PASIEN_RAWAT_INAP_PER_BULAN'=>$base->getlang('SENSUS HARIAN PASIEN RAWAT INAP PER BULAN'),
		'BULAN'=>$base->getlang('BULAN'),
		'INST'=>$base->getlang('INST'),
		'Tampil'=>$base->getlang('Tampil'),
		'JUMLAH_TEMPAT_TIDUR'=>$base->getlang('JUMLAH TEMPAT TIDUR'),
		'TGL'=>$base->getlang('TGL'),
		'PASIEN'=>$base->getlang('PASIEN'),
		'AWAL'=>$base->getlang('AWAL'),
		'MASUK'=>$base->getlang('MASUK'),
		'PINDAHAN'=>$base->getlang('PINDAHAN'),
		'JML'=>$base->getlang('JuMLah'),
		'PASIEN_KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'KLR_HIDUP'=>$base->getlang('Keluar HIDUP'),
		'DIPINDAHKAN'=>$base->getlang('DIPINDAHKAN'),
		'MENINGGAL'=>$base->getlang('MENINGGAL'),
		'AKHIR'=>$base->getlang('AKHIR'),
		'JAM'	=> $base->getLang('JAM '),
	
			));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_rekap_rain($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('rekap_rain.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
    if($this->get_var('cmd')=="act")
    {
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}' 
	  		ORDER BY reg_date";
      //die($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=rekap_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
          case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
          case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
          case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
          default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
          case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
          case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
          default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
      {
			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
			case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
			case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
      }
      //pencarian diagnosa pasien
      $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
      $rs_icd=$base->dbQuery($sql_icd);  
      $txticd = '';
      while (!$rs_icd->EOF)
      {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
      }
      //pencarian diagnosa_awal pasien ; da = diagnosa_awal
      $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
      $rs_da  = $base->dbQuery($sql_da);  
      $txtda = '';
      while (!$rs_da->EOF)
      {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
      }
	  
		//$base->db->debug = true;
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			//$trans .= "#".$rs_pbu->fields['hbid'];
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		$umur = "(".$umur[0].")";
		
		$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
			if($alamat == '') $alamat = '-';
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VALM'		=> $alamat,
			'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
			'VRK'	=> $trans,
            'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
			'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VALM'		=> '-',
			'VFIRM'		=> '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-'
            ));
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
    function sub_rekap_rain_rujuk($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('rekap_rain_rujuk.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
    if($this->get_var('cmd')=="act")
    {
	/*
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}' 
	  		ORDER BY reg_date";
	*/
		
		$sql = "SELECT 	a.*, b.name_real,b.name_marga
						,(CASE WHEN a.referrer_internal_dr<>0 AND a.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(a.referrer_internal_dr))
							 WHEN a.referrer_name IS NOT NULL THEN
								  a.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim 
						,(get_doctor_name(a.doctor_id)) AS nama_dokter
						,(SELECT '('||x.deptname||')' FROM referrer_dept x WHERE x.rdid=a.rdid) AS dept_perujuk
						,a.referrer_address
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
						AND a.is_inpatient='t'
				ORDER BY a.reg_date DESC";
      #print($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=rekap_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
	  if($rs->EOF)
	  {
		$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		 $tpl->assign('PREVNEXT',"");
	  }
      while(!$rs->EOF)
      {
        $i++;
/* PROSEDUR MASUK GAK USAH
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
          case 'Unit darurat' : $igd="V"; $poli="-"; $lsg="-"; break;
          case 'Langsung Rawat Inap' :$igd="-"; $poli="-"; $lsg="V"; break;
          case 'Unit Rawat Jalan' : $igd="-"; $poli="V"; $lsg="-"; break;
          default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
          case 'sendiri' : $sendiri="V"; $rujukan="-"; break;
          case 'rujukan' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
          default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
      {
			case 'normal' : $kepulangan='Boleh Pulang'; break;
			case 'self' : $kepulangan='Pulang Paksa'; break;
			case 'transfer' : $kepulangan='Dirujuk'; break;
			case 'dead' : $kepulangan='Meninggal'; break;
			case 'runaway' : $kepulangan='Tidak Jelas'; break;
			case 'inpatient' : $kepulangan='Tidak Jelas'; break;
			case '' : $kepulangan='Masih Dirawat'; break;
      }
*/

/* DIAGNOSA GAK USAH
      //pencarian diagnosa pasien
      $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
      $rs_icd=$base->dbQuery($sql_icd);  
      $txticd = '';
      while (!$rs_icd->EOF)
      {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
      }
      //pencarian diagnosa_awal pasien ; da = diagnosa_awal
      $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
      $rs_da  = $base->dbQuery($sql_da);  
      $txtda = '';
      while (!$rs_da->EOF)
      {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
      }
*/

		//$base->db->debug = true;
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			//$trans .= "#".$rs_pbu->fields['hbid'];
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}


		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		$umur = "(".$umur[0].")";
		
		$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
		if($alamat == '') $alamat = '-';
		
		// JUMLAH KWITANSI
		$sql = "SELECT (total_amount + total_discount) FROM bill_patient WHERE regpid=".$rs->fields['regpid'];
		$jumlah_kwitansi = $base->dbGetOne($sql);
		
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VALM'		=> $alamat,
			'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
			'VRK'	=> $trans,
            'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
			'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan,
			
			'VASAL_P' 	=> $rs->fields['referrer_dr'] . $rs->fields['dept_perujuk'],
			'VPERUJUK'	=> $rs->fields['dokter_pengirim'],
			'VA_PERUJUK'	=> $rs->fields['referrer_address'],
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> "Rp. ".$this->format_money2($base, $jumlah_kwitansi),
			
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
		$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		 $tpl->assign('PREVNEXT',"");
	/*
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VALM'		=> '-',
			'VFIRM'		=> '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-',
			'VASAL_P' 		=> '-',
			'VPERUJUK'		=> '-',
			'VA_PERUJUK'	=> '-',
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> '-',
            ));
		*/
    }
	
	
	
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Alamat'=>$base->getlang('Alamat'),
		'Penjamin'=>$base->getlang('Penjamin'),
		'Kelas-Ruang'=>$base->getlang('Kelas-Ruang'),
		'Tanggal_Masuk'=>$base->getlang('Tanggal Masuk'),
		'Tanggal_Keluar'=>$base->getlang('Tanggal Keluar'),
		'Dokter_Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
		'Asal_Rujukan'=>$base->getlang('Asal Rujukan'),
		'Dokter/Nama_Perujuk'=>$base->getlang('Dokter/Nama Perujuk'),
		'Alamat_Perujuk'=>$base->getlang('Alamat Perujuk'),
		'No_Telp'=>$base->getlang('No Telp'),
		'Jumlah_Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
		'REKAPITULASI_PASIEN_RUJUKAN_RAWAT_INAP'=>$base->getlang('REKAPITULASI PASIEN RUJUKAN RAWAT INAP'),
		'PERIODA'=>$base->getlang('PERIODE'),
		's/d'=>$base->getlang('sampai'),
		'Tampil'=>$base->getlang('Tampil'),
		
			));
	
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_rekap_rajal_rujuk($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('rekap_rajal_rujuk.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
    if($this->get_var('cmd')=="act")
    {
	/*
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}' 
	  		ORDER BY reg_date";
	*/
		
		$sql = "SELECT 	a.*, b.name_real,b.name_marga
						,(CASE WHEN a.referrer_internal_dr<>0 AND a.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(a.referrer_internal_dr))
							 WHEN a.referrer_name IS NOT NULL THEN
								  a.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim 
						,(get_doctor_name(a.doctor_id)) AS nama_dokter
						,(SELECT '('||x.deptname||')' FROM referrer_dept x WHERE x.rdid=a.rdid) AS dept_perujuk
						,a.referrer_address
						,(SELECT x.name_formal FROM department x WHERE x.did=a.current_dept_nr) AS unit
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
						AND a.is_inpatient='f'
						AND LOWER(a.referrer_dr) <> '".$base->getLang('inisiatif sendiri')."'
				ORDER BY a.reg_date DESC";
      #print($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=rekap_rajal&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
	  
	  if($rs->EOF)
	  {
		$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		 $tpl->assign('PREVNEXT',"");
	  }
      while(!$rs->EOF)
      {
        $i++;
		//$base->db->debug = true;

		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		$umur = "(".$umur[0].")";
		
		$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
		if($alamat == '') $alamat = '-';
		
		// JUMLAH KWITANSI
		$sql = "SELECT (total_amount + total_discount) FROM bill_patient WHERE regpid=".$rs->fields['regpid'];
		$jumlah_kwitansi = $base->dbGetOne($sql);
		
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VALM'		=> $alamat,
			'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
			'VUNIT'		=> (empty($rs->fields['unit']))?'test == ':$rs->fields['unit'],
            'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
			'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan,
			
			'VASAL_P' 	=> $rs->fields['referrer_dr'] . $rs->fields['dept_perujuk'],
			'VPERUJUK'	=> $rs->fields['dokter_pengirim'],
			'VA_PERUJUK'	=> $rs->fields['referrer_address'],
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> "Rp. ".$this->format_money2($base, $jumlah_kwitansi),
			
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
	
		//if($rs->EOF)
		//{
			$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
			 $tpl->assign('PREVNEXT',"");
		//}
	/*
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VALM'		=> '-',
			'VFIRM'		=> '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-',
			'VASAL_P' 		=> '-',
			'VPERUJUK'		=> '-',
			'VA_PERUJUK'	=> '-',
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> '-',
            ));
			
		*/
    }
	
	
	$tpl->assign(array(
			'REKAPITULASI PASIEN RUJUKAN RAWAT JALAN'=>$base->getlang('REKAPITULASI PASIEN RUJUKAN RAWAT JALAN'),
			'PERIODA'=>$base->getlang('PERIODE'),
			's/d'=>$base->getlang('sampai'),
			'Tampil'=>$base->getlang('Tampil'),
			'No'=>$base->getlang('No'),
			'No RM'=>$base->getlang('NO.RM'),
			'Nama Pasien'=>$base->getlang('nama pasien'),
			'Alamat'=>$base->getlang('Alamat'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Poli/Unit'=>$base->getlang('Poli/Unit'),
			'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
			'Dokter Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
			'Asal Rujukan'=>$base->getlang('Asal Rujukan'),
			'Dokter/Nama Perujuk'=>$base->getlang('Dokter/Nama Perujuk'),
			'Alamat Perujuk'=>$base->getlang('Alamat Perujuk'),
			'No_Telp.'=>$base->getlang('No_Telp.'),
			'Jumlah Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
			
		));
		
		
    $this->tpl = $tpl;
  }/*}}}*/

  function get_age_by_regpid($base, $regpid) /*{{{*/
  {
  	$sql = "SELECT 	age(a.date_birth) as umur
			FROM 	person a, regpatient b
			WHERE 	a.pid = b.pid
					AND b.regpid=".$regpid;
	$age = $base->dbGetOne($sql);
	$umur = explode(' ',$age);
	return $umur;
  } /*}}}*/
  function sub_latest_rain($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('latest_rain.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
	
	$tpl->assign(array(
		'VTODAY' => $dt->isodate2string(date('Y-m-d')),
	));
    if($this->get_var('cmd')=="act")
    {
      $sql="SELECT 	* FROM v_rekap_rain WHERE discharge_date IS NULL
	  		ORDER BY reg_date";
      //die($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=latest_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
          case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
          case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
          case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
          default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
          case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
          case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
          default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
      {
			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
			case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
			case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
      }
      //pencarian diagnosa pasien
      $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
      $rs_icd=$base->dbQuery($sql_icd);  
      $txticd = '';
      while (!$rs_icd->EOF)
      {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
      }
      //pencarian diagnosa_awal pasien ; da = diagnosa_awal
      $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
      $rs_da  = $base->dbQuery($sql_da);  
      $txtda = '';
      while (!$rs_da->EOF)
      {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
      }
		/*
	  	$sql = "SELECT 	c.class_name||' - '||b.room_nr as kelas_ruang,d.current_bed_nr
			FROM 	hotel_bed a,hotel_room b, hotel_class c, regpatient d
			WHERE 	is_inpatient ='t'
				AND a.hbid = d.current_bed_nr
				AND a.hrid = b.hrid
				AND b.hcid = c.hcid
				AND d.regpid=".$rs->fields['regpid']."
			ORDER BY d.regpid";
		*/
		$sql = "SELECT 	a.* 
				FROM 	vhotel_bed a, regpatient b
				WHERE 	a.hbid=b.current_bed_nr
						AND b.regpid=".$rs->fields['regpid'];
		/*
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		*/
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			//$trans .= "#".$rs_pbu->fields['hbid'];
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		$umur = "(".$umur[0].")";
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VRK'	=> $trans,
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']),
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-'
            ));
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_patient_get_home($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('patient_get_home.html');
	//$tpl = $base->_get_tpl('patient_get_home_.html');
	$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $tpl->assign(array(
			'VTGL_SKR' => $dt->isodate2string(date('Y-m-d')),			
		        ));

	$tpl->assign(array(
				'PRINT'		=>	'<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;&nbsp;<input name="tutup" 
								type="button" value="tutup" class="buttons" onclick="window.close();">',
								));
		/*
		if($print != '')
		{
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		}	
		*/	
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
   
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
  
    $end = $y."-".$m."-".$d;
	
	$tpl->assign('END', $end);
 
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls);
    $tpl->Assign('AKHIR2',$dt->dbtstamp2string($end));
    if($this->get_var('cmd')=="act")
    {
     $tpl->Assign('VTGL_KEL',$tgls);
	 $sql="SELECT * 
	  	   FROM   v_rekap_rain WHERE date(discharge_date) = '{$end}' 
           ORDER BY discharge_date";
	 $rs = $base->dbQuery($sql);
    /*-----------Kalau mau pakai PREVNEXT ------------*/
    /*  foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=patient_get_home&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
          $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);*/
 	/*--------------------------------------------*/
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
       $tpl->assign('VJML_P',$i);
	 
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		
		$sql2 = "SELECT 	a.ifirm_name 
				FROM		insurance_firm a, regpatient b, person c 
				WHERE		a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$rs->fields['pid'];
		$rs_2 = $base->dbQuery($sql2);

        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5', 
            'VNO'     =>  $i, 
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'], 
			'VRK'	=> $trans, 
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']), 
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']), 
            'VKET'   =>$rs_2->fields['ifirm_name']
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();

      } 
	  
	  if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="7">
                                        <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font></td></tr>');
	  
	  
    }
    else
    {
        $tpl->assign('PREVNEXT',"");
		$tpl->assign('VTGL_KEL',"");
		$tpl->assign('VJML_P',"-");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VKET'  =>  '-'
            ));
    }
	
    $this->tpl = $tpl;
  }/*}}}*/
  
 
  function sub_patient_get_home_print($base)/*{{{*/
  {
  	//die('test');
  	$tpl = $base->_get_tpl('print_patient_get_home.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
	$end = $this->get_var('end');
	$this->info_rs($base, $tpl);
    $tpl->assign(array(
			'VTGL_SKR' => $dt->isodate2string(date('Y-m-d')),
			'PRINT'		=> '<script language="javascript">window.print();</script>',
		        ));
	
    $tpl->Assign('AKHIR', $dt->dbtstamp2string($end));
    
    if($this->get_var('cmd')=="act")
    {
     $tpl->Assign('VTGL_KEL',$tgls);
     $tpl->assign(array(
			'VTGL_KEL' => $dt->dbtstamp2string($end),
		        ));
	  $sql="SELECT * 
	  		FROM   v_rekap_rain WHERE date(discharge_date) = '{$end}' 
            ORDER BY discharge_date";
	  

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=patient_get_home&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
       $tpl->assign('VJML_P',$i);
	  
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		
		$sql2 = "SELECT 	a.ifirm_name 
				FROM		insurance_firm a, regpatient b, person c 
				WHERE		a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$rs->fields['pid'];
		$rs_2 = $base->dbQuery($sql2);

        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5', //need
            'VNO'     =>  $i, //need
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']), //need
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'], //need
			'VRK'	=> $trans, //need
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']), //need
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']), //need
            'VKET'   =>$rs_2->fields['ifirm_name']
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();

      } 
    }
    else
    {
        $tpl->assign('PREVNEXT',"");
		$tpl->assign('VTGL_KEL',"");
		$tpl->assign('VJML_P',"-");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VKET'  =>  '-'
            ));
    }
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  
	function sub_latest_rain2($base)/*{{{*/
	{ 
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('latest_rain2.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TAMPIL',  $base->getLang('Tampil'));
		$dt = new dateparse;
		
		$d	= $this->get_var('d');
		$m	= $this->get_var('m');
		$y	= $this->get_var('y');
		$d2	= $this->get_var('d2');
		$m2	= $this->get_var('m2');
		$y2	= $this->get_var('y2');
		
		if (!$d) $d=date("d");
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		if (!$d2) $d2=date("d");
		if (!$m2) $m2=date("m");
		if (!$y2) $y2=date("Y");
		
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		$tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('AWAL',$tgls);
	
		$tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('AKHIR',$tgls2);
		
		$tpl->assign(array(
			'VTODAY' => $dt->isodate2string(date('Y-m-d')),
		));
		
		if($this->get_var('cmd')=="act")
		{
		  $sql="SELECT 	* 
		  		FROM 	v_rekap_rain 
          WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}'
		  		--WHERE 	discharge_date IS NULL
				ORDER BY reg_date";
		  #echo $sql;
		  foreach($this->P as $k => $v)
		  {
			  $add_link .= "&".$k."=".$v;
		  }
		  
		  $link = "&mod=latest_rain2&cmd=act".$add_link;
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
	
		  $p = new TeraNavbar($base);
		  //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		  $rs = $p->Execute($sql,'50','50');
		  $l = "";
		  $links = $p->getlinks("all", "on");
		  for ($y = 0; $y < count($links); $y++)
		  {
			$l .= $links[$y] . "&nbsp;&nbsp;";
		  }
		  $tpl->assign('PREVNEXT',$l);
		 
		  $i=0;
		  if($rs->EOF)
		  {
		  	$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
				));
		   //$tpl->assign('row','Tidak Ada Data'); // Yuniar
		  }
		  while(!$rs->EOF)
		  {
		  	$i++;
		   $regpid = $rs->fields['regpid'];
		   $pid = $rs->fields['pid'];
		  
			//Masuk Melalui
			switch($rs->fields['reg_procedure'])
			{
			  case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
			  case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
			  case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
			  default: $igd="-"; $poli="-"; $lsg="V";
			}
			//Kedatangan
			switch($rs->fields['kedatangan'])
			{
			  case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
			  case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
			  default: $sendiri="V"; $rujukan="-";
			}
			//Keterangan Pulang
			switch ($rs->fields['reg_status'])
			{
				case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
				case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
				case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
				case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
				case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
				case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
				case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
		  	}
		  //pencarian diagnosa pasien
		  $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid=".$regpid;
		  $rs_icd=$base->dbQuery($sql_icd);  
		  $txticd = '';
		  while (!$rs_icd->EOF)
		  {
			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
			$rs_icd->moveNext();
		  }
		  //pencarian diagnosa_awal pasien ; da = diagnosa_awal
		  $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid=".$regpid;
		  $rs_da  = $base->dbQuery($sql_da);  
		  $txtda = '';
		  while (!$rs_da->EOF)
		  {
			$txtda = $rs_da->fields['referrer_notes'];
			$rs_da->moveNext();
		  }

			$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$regpid;
			
			$rs_pbu = $base->dbQuery($sql);
			$trans = '';$tanda = '';
			while(!$rs_pbu->EOF)
			{
				//$trans .= "#".$rs_pbu->fields['hbid'];
				if($trans != '') $tanda = '<br>';
				$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
				$rs_pbu->movenext();
			}
			
			$umur = $this->get_age_by_regpid($base, $regpid);
			$umur = "(".$umur[0].")";
			
			
    $sqly = "SELECT * FROM (
            SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid,a.amount,a.numcount,a.discount,a.title
							,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
							,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type
							,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
            AND a.regpid='$regpid'
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";
	#$base->db->debug = true;
    $rsy = $base->dbquery($sqly);
	#$base->db->debug = false;
    $tothrg = 0;
    $osub = "";
    while (!$rsy->EOF)
    {      
		if($bill_status == 2)			
				$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }
    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              *
            FROM vhotel_bed
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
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

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;
    }

    // Biaya administrasi untuk pasien rawat inap.
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
		
    //uangmuka
    $um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
    $selisih = $tothrg - $um;
	
			if($selisih >= 2500000) $vselisih = '<a href="?mod=latest_rain2_print&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'"><span style="color:#FF0000;">'.$this->format_money($base,$selisih).'</span></a>';
			else $vselisih = $this->format_money($base,$selisih);			
			
			$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
			if($alamat == '') $alamat = '-';
			$tpl->assignDynamic('row',array(
				'VBG'     	=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     	=>  $i,
				'VNORM'  	=>  $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'   	=> $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
				'VALM'		=> $alamat,
				'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
				'VRK'		=> $trans,
				'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
				'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
				'VIGD'   	=>  $igd,
				'VPOLY'   	=>  $poli,
				'VLSG' 		=>  $lsg,
				'VSENDIRI' 	=> $sendiri,
				'VRUJUK' 	=>  $rujukan,
				'VDOKTER'   =>  $rs->fields['nama_dokter'],
				'VDIAG_A'  	=>  $txtda,
				'VDIAG'  	=>  $txticd,
				'VPLG'  	=>  $kepulangan,
				'U_MUKA'	=> 	$this->format_money($base,$um),
				'TOTAL'		=> 	$this->format_money($base,$tothrg),
				'SELISIH'	=> 	 $vselisih,
				));
		  $tpl->parseConcatDynamic('row');
		  $rs->MoveNext();
		  } 
		}
		else
		{
		  $tpl->assign('PREVNEXT',"");
			$tpl->assignDynamic('row',array(
				'VBG'     	=> (($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     	=>  $i,
				'VNORM'  	=> '-',
				'VNAMA'   	=> '-',
				'VRK'   	=> '-',
				'VTGL_M'   	=>  '-',
				'VTGL_K'   	=>  '-',
				'VIGD'   	=>  '-',
				'VPOLY'   	=>  '-',
				'VLSG' 		=>  '-',
				'VSENDIRI' 	=>  '-',
				'VRUJUK' 	=>  '-',
				'VDOKTER'   =>  '-',
				'VDIAG_A'  	=>  '-',
				'VDIAG'  	=>  '-',
				'U_MUKA'	=> 	'-',
				'TOTAL'		=> 	'-',
				'SELISIH'	=> 	'-',
				'VPLG'  	=>  '-'
				));
		}
		
		
		
		$tpl->assign(array(
			'DATA PASIEN RAWAT INAP'=>$base->getlang('DATA PASIEN RAWAT INAP'),
			's/d'=>$base->getlang('sampai'),
			'No'=>$base->getlang('No'),
			'No RM'=>$base->getlang('No.RM'),
			'Nama Pasien'=>$base->getlang('Nama Pasien'),
			'Alamat'=>$base->getlang('Alamat'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Kelas-Ruang'=>$base->getlang('Kelas-Ruang'),
			'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
			'Masuk Melalui'=>$base->getlang('Masuk Melalui'),
			'IGD'=>$base->getlang('IGD'),
			'Poli'=>$base->getlang('Poli'),
			'Kedatangan'=>$base->getlang('Kedatangan'),
			'Dtg'=>$base->getlang('Dtg'),
			'Sendiri'=>$base->getlang('Sendiri'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'Dokter Yg Merawat'=>$base->getlang('Dokter Yg Merawat'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Awal'=>$base->getlang('Awal'),
			'Akhir'=>$base->getlang('Akhir'),
			'Price'=>$base->getlang('Price'),
			'Total'=>$base->getlang('Total'),
			'Uang Muka'=>$base->getlang('Uang Muka'),
			'Selisih'=>$base->getlang('Selisih'),	
			'PERIODA'=>$base->getlang('PERIODE'),
			'Tampil'=>$base->getlang('Tampil'),	
			
			));
		$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_latest_rain2_print($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('print_latest_rain.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dt = new dateparse;
		$this->info_rs($base, $tpl);
			$tpl->assign(array(
				'PRINT'		=>	'<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;&nbsp;<input name="tutup" type="button" value="tutup" class="buttons" onclick="window.close();">',
			));
			
		if($print != '')
		{
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		}		
		
		$sql="SELECT 	* FROM v_rekap_rain WHERE pid=".$pid;
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT sex FROM person WHERE pid=".$pid;
		$rss = $base->dbQuery($sql);
		
		if($rss->fields['sex'] == 'm') $vgen = 'Tn';
		else $vgen = 'Ny';
		
		$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$rs->fields['regpid'];			
		$rs_pbu = $base->dbQuery($sql);
		
		$sql = "SELECT 	a.ifirm_name 
						FROM 		insurance_firm a, regpatient b, person c 
						WHERE 	a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$pid;
		$rsp = $base->dbQuery($sql);
	
	
		$sqly = "SELECT * FROM (
            SELECT a.*,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
            AND a.regpid='$regpid'
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";

    $rsy = $base->dbquery($sqly);

    $tothrg = 0;
    $osub = "";
    $i = 0;
    while (!$rsy->EOF)
    {      
		if($bill_status == 2)			
				$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }
    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              *
            FROM vhotel_bed
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
    $rsz = $base->dbquery($sqlz);
    $hari = @floatval($rsz->fields['hari']);
    if ($hari < 1) $hari = 1;
    if (!$rsz->EOF)
    {
      $i++;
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

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;

    }

    // Biaya administrasi untuk pasien rawat inap.
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
	
		
		$um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
		
		$tpl->assign(array(
					'VDATE'				=> date('j F Y'),
					'VNAME'				=> 	$rs->fields['name_real'],
					'VPENANGGUNG_J'		=> $rsp->fields['ifirm_name'],
					'VGEN'				=>	$vgen,
					'VCLASS'			=>	$rs_pbu->fields['class_name'],
					'VTGL_M'   			=>  $dt->dbtstamp2string($rs->fields['reg_date']),
					'VTGL_K'   			=>  $dt->dbtstamp2string($rs->fields['discharge_date']),
					'VTOTAL'			=> 	$this->format_money($base,$tothrg),
					'VMUKA'				=> 	$this->format_money($base,$um),
					'PID'				=>	$pid,
					'REGPID'			=> $regpid,
					'SID'				=> MYSID,
				));
		
		$this->tpl = $tpl;
  }/*}}}*/
  
	function sub_latest_rain2_printable($base)
  {
		$tpl = $base->_get_tpl('printable_latest_rain.html');
		$this->info_rs($base, $tpl);
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');		
		$dt = new dateparse;
		
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		
		$sql="SELECT 	* FROM v_rekap_rain WHERE pid=".$pid;
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT sex FROM person WHERE pid=".$pid;
		$rss = $base->dbQuery($sql);
		
		if($rss->fields['sex'] == 'm') $vgen = 'Tn';
		else $vgen = 'Ny';
		
		$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$rs->fields['regpid'];			
		$rs_pbu = $base->dbQuery($sql);
		
		$sql = "SELECT 	a.ifirm_name 
						FROM 		insurance_firm a, regpatient b, person c 
						WHERE 	a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$pid;
		$rsp = $base->dbQuery($sql);
	
	
		$sqly = "SELECT * FROM (
            SELECT a.*,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
            AND a.regpid='$regpid'
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";

    $rsy = $base->dbquery($sqly);

    $tothrg = 0;
    $osub = "";
    $i = 0;
    while (!$rsy->EOF)
    {      
		if($bill_status == 2)			
				$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }
    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              *
            FROM vhotel_bed
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
    $rsz = $base->dbquery($sqlz);
    $hari = @floatval($rsz->fields['hari']);
    if ($hari < 1) $hari = 1;
    if (!$rsz->EOF)
    {
      $i++;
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

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;

    }

    // Biaya administrasi untuk pasien rawat inap.
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
	
		
		$um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
		
		$tpl->assign(array(
					'VDATE'				=> date('j F Y'),
					'VNAME'				=> 	$rs->fields['name_real'],
					'VPENANGGUNG_J'		=> $rsp->fields['ifirm_name'],
					'VGEN'				=>	$vgen,
					'VCLASS'			=>	$rs_pbu->fields['class_name'],
					'VTGL_M'   			=>  $dt->dbtstamp2string($rs->fields['reg_date']),
					'VTGL_K'   			=>  $dt->dbtstamp2string($rs->fields['discharge_date']),
					'VTOTAL'			=> 	$this->format_money($base,$tothrg),
					'VMUKA'				=> 	$this->format_money($base,$um),
					'PID'				=>	$pid,
					'REGPID'			=> $regpid,
					'SID'				=> MYSID,
				));
		
		$this->tpl = $tpl;
  }
    
  function sub_rekap_rajal($base) /*{{{*/
  {
  	$tpl = $base->_get_tpl('rekap_rajal.html');
	$tpl->definedynamicBlock('row');
	$act = $this->get_var('cmd');
	$dp = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
	$start = $y."-".$m."-".$d;
	$end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
	
	
	$tpl->assign(array(
		'REKAPITULASI_PASIEN_RAWAT_JALAN'	=>$base->getlang('REKAPITULASI PASIEN RAWAT JALAN'),
		's/d'=>$base->getlang('sampai'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Nama_Pasien'=>$base->getlang('nama pasien'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Awal'=>$base->getLang('Awal'),
		'Akhir'=>$base->getLang('Akhir'),
		'PERIODA'=>$base->getLang('periode'),
		'No RM'=>$base->getLang('No.Rekam Medis'),
		'Nama Dokter Poliklinik'=>$base->getLang('Nama Dokter Poliklinik'),
		'Keterangan Pulang'=>$base->getLang('Keterangan Pulang'),
		'Poliklinik_yg_dituju'=>$base->getlang('Poliklinik yg dituju'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tutup'=>$base->getLang('Tutup'),
		
			));
		
		
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
	
    $tpl->Assign(array(
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
	));

	if($act == '')
	{
		$tpl->assign(array(
			'row' 		=> '<tr align="center" ><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
		));
		return $this->tpl = $tpl;
	}
	$sql = "SELECT 	a.* , b.name_formal
			FROM 	regpatient a, department b
			WHERE	a.current_dept_nr = b.did
					AND b.dept_type = 0
					AND a.is_inpatient = 'f'
	 				AND date(reg_date) BETWEEN '".$start."' AND '".$end."'";
	//echo $sql;
	//$rs  = $base->dbQuery($sql);
      foreach($this->P as $k => $v)
      {
      	$add_link .= "&".$k."=".$v;
      }
	  
      $link = "&mod=rekap_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
	
	if($rs->EOF)
	{
		$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
		));	
	}
	$no = 1;
	while(!$rs->EOF)
	{
		//pencarian diagnosa pasien
		$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
		$rs_icd=$base->dbQuery($sql_icd);  
		$txticd = '';
		while (!$rs_icd->EOF)
		{
			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
			$rs_icd->moveNext();
		}	
//Keterangan Pulang
		switch ($rs->fields['reg_status'])
		{
			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
			case 'self' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'transfer' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'inpatient' : $kepulangan=''.$base->getLang('Masuk Ra-nap').''; break;
			case 'consul' : $kepulangan=''.$base->getLang('Konsul Ke Dokter Lain').''; break;
			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;				
		}	
		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		$umur = "(".$umur[0].")";	
		$tpl->assignDynamic('row',array(
			'VBG'     	=>(($no%2)==0)?'#FFFFFF':'#F5F5F5',
			'VNO'		=> $no,
			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNAMA' 	=> $this->_get_patient_name($base,$rs->fields['pid']).$umur,
			'VTGL_M'   	=> $dp->dbtstamp2string($rs->fields['reg_date']),
            //'VTGL_K'   	=> $dp->dbtstamp2string($rs->fields['discharge_date']),
			'VPOLI'		=> $rs->fields['name_formal'],
			'VDOKTER'	=> ($rs->fields['doctor_id'] !='')?$this->_get_doctor_name($base,$rs->fields['doctor_id']):'-',
			'VDIAG_A'	=> $rs->fields['referrer_notes'],
			'VDIAG'		=> $txticd,
			'VPLG'		=> $kepulangan,
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
		$no++;
	}
	
	
	
	
	
	
	$this->tpl = $tpl;
  
  } /*}}}*/
  
  function sub_rekap_perusahaan($base)/*{{{*/
  { 
  
  	// SAVE TO EXCEL OK.....!
	$is_excel = $this->get_var('is_excel');
	$row = $this->get_var('row',1);
	$did = $this->get_var('did');
	
	$dp = new dateparse;
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_pasien_perusahaan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('rekap_perusahaan_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rekap_perusahaan.html');	
	}
	
	$tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
	
	$sql = "(SELECT '--".$base->getLang('Semua')."--' AS name_formal,0 AS did)
			UNION
			(SELECT name_formal,did FROM department ORDER BY name_formal)";
	$rs_d = $base->dbQuery($sql);
	$cb_d = $rs_d->getMenu2('did',$did,false,false,0,'class="textbox"');
	
	$urutid = $this->get_var('urutid','a.reg_date');
	$sql = "		SELECT '".$base->getLang('Tanggal Masuk')."', ' a.reg_date' AS urutid
			UNION 	SELECT '".$base->getLang('Penjamin')."', 'b.ifirm_name' AS urutid";
	$rs_urut  = $base->dbQuery($sql);
	$cb_urut = $rs_urut->getMenu2('urutid',$urutid,false,false,0,'class="textbox"');
	
    $tpl->Assign(array(
		'AKHIR'	=> $tgls2,
		'START'	=> $dp->isodate2string($start),
		'END'	=> $dp->isodate2string($end),
		'VDEPT'	=> $cb_d,
		'VURUT'	=> $cb_urut,
	));
	
    if($this->get_var('cmd')=="act")
    {
	  if(!empty($this->P))
	  {
	  	$arr = $this->P;
		$link = "&mod=rekap_perusahaan&cmd=act";
		$link_excel = "print2.php?mod=rekap_perusahaan&cmd=act";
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
	   
	  $save_to_excel = '  <div id="divbut">
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						  </div>';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
	  if($did > 0)
	  	$addwhere = " AND c.did=".$did;
	  
      $sql="SELECT * FROM regpatient a, insurance_firm b, department c
        WHERE a.ifirm_id=b.ifirm_id AND a.current_dept_nr=c.did AND  date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}' 
		".$addwhere."
		";
		if($urutid!='')
	  	$sql .= " ORDER BY ".$urutid;
		#echo $sql;
      $p = new TeraNavbar($base,'baris');
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	  $maxnum = 50;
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
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
            ));
      }
        while(!$rs->EOF)
        {
        $i++;
		//echo $i;
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $this->_get_patient_name($base,$rs->fields['pid']),
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']),
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']),
            'VUNIT'   => $rs->fields['name_formal'],
            'VJAMIN'   =>  $rs->fields['ifirm_name'],
            'VPOLIS'   => $rs->fields['nopeg'],
            'VPEG'    => $rs->fields['nama_pegawai'],
            'VBAG'  => $rs->fields['bagian'],
            'VHUB' => $rs->fields['hub_pegawai'],
            'VGRP'  => $rs->fields['subgroup'],
            'VUSAHA'=> ($rs->fields['firm_member']=='')?'':$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='".$rs->fields['firm_member']."'"),
            ));
      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
        } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
            ));
		$tpl->assign(array(
				'SAVE_TO_EXCEL'	=> $base->getlang('Save to Excel'),
		));
		
		
		
    }
	
	
		$tpl->assign(array(
			'No'=>$base->getlang('No'),
			'No.RM'=>$base->getlang('No.RM'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Tanggal_Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal_Keluar'=>$base->getlang('Tanggal Keluar'),
			'UNIT'=>$base->getlang('UNIT'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Perusahaan'=>$base->getlang('Perusahaan'),
			'No_Pegawai/No.Polis'=>$base->getlang('No Pegawai/No.Polis'),
			'Nama_Pegawai'=>$base->getlang('Nama Pegawai'),
			'Bagian'=>$base->getlang('Bagian'),
			'Group'=>$base->getlang('Group'),
			'Hubungan'=>$base->getlang('Hubungan'),
			'Periode'=>$base->getlang('Periode'),
			'Departemen'=>$base->getlang('Departemen'),
			'Urut_Berdasarkan'=>$base->getlang('Urut Berdasarkan'),
			'REKAPITULASI_PASIEN_PERUSAHAAN'=>$base->getlang('REKAPITULASI PASIEN PERUSAHAAN'),
			'Tampil'=>$base->getlang('Tampil'),
			's/d'	=> $base->getlang('s/d'),
			));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_poli_wilayah($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('report_poli_wilayah.html');
		$tpl->defineDynamicBlock('row');
		
		// ----------- BEGIN DATE JUMAT SORE------------- //
		
		
		$thn = $this->get_var('y1',date('Y'));
		
		//print $thn . '<bR>';
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		
		
		$dp = new dateparse;
		
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
		
		
		
		// ---------- END DATE -------------- //
		
		
		
		
		
		// --------- BEGIN QUERY ------------ //
		
			$no=0;
			$a=0;
			$all_jan=0;
			$all_feb=0;
			$all_mar=0;
			$all_apr=0;
			$all_mei=0;
			$all_jun=0;
			$all_jul=0;
			$all_aug=0;
			$all_sep=0;
			$all_okt=0;
			$all_nov=0;
			$all_des=0;
			
			while($a<7)
			{
				$no+=1;
			
				if($a==0);
					$ket='Jakarta Pusat';
				
				if($a==1)
					$ket='Jakarta Barat';
					
				if($a==2)
					$ket='Jakarta Selatan';
				
				if($a==3)
					$ket='Jakarta Utara';
					
				if($a==4)
					$ket='Jakarta Timur';
					
				if($a==5)
					$ket='Jabotabek';
					
				if($a==6)
					$ket='Luar Jabotabek';
				
				$sql="SELECT A.regpid,TO_CHAR(A.reg_date,'mm') AS bulan FROM regpatient A INNER JOIN department B ON A.current_dept_nr=B.did INNER JOIN person C ON  A.pid =C.pid WHERE B.dept_type='0' AND C.kabupaten='$ket' AND TO_CHAR(A.reg_date,'YYYY') ='$thn'";
				
				$jum_jan=0;
				$jum_feb=0;
				$jum_mar=0;
				$jum_apr=0;
				$jum_mei=0;
				$jum_jun=0;
				$jum_jul=0;
				$jum_aug=0;
				$jum_sep=0;
				$jum_okt=0;
				$jum_nov=0;
				$jum_des=0;
				$jum_total=0;
				
				$rs=$base->dbquery($sql);
				while(!$rs->EOF)
				{
					$bulan=$rs->fields['bulan'];
					
					switch($bulan)
					{
						case '01': $jum_jan+=1;
								   $all_jun+=$jum_jan;
								   break;
						case '02': $jum_feb+=1;
								   $all_feb+=1;
								   break;
						case '03': $jum_mar+=1;
								   $all_mar+=1;
								   break;
						case '04': $jum_apr+=1;
								   $all_apr+=1;
								   break;
						case '05': $jum_mei+=1;
								   $all_mei+=1;
								   break;
						case '06': $jum_jun+=1;
								   $all_jun+=1;
								   break;
						case '07': $jum_jul+=1;
								   $all_jul+=1;
								   break;
						case '08': $jum_aug+=1;
								   $all_aug+=1;
								   break;
						case '09': $jum_sep+=1;
								   $all_sep+=1;
								   break;
						case '10': $jum_okt+=1;
								   $all_okt+=1;
								   break;
						case '11': $jum_nov+=1;
								   $all_nov+=1;
								   break;
						case '12': $jum_des+=1;
								   $all_des+=1;
								   break;
											
					}
					
					$jum_total=$jum_jan+$jum_feb+$jum_mar+$jum_apr+$jum_mei+$jum_jun+$jum_jul+$jum_aug+$jum_sep+$jum_okt+$jum_nov+$jum_des;
					
					$rs->MoveNext();
					
				}
				
				$tpl->assignDynamic('row',array(
            			'vn'=>$no,
						'varea'=>$ket,
						'v1'=>($jum_jan>0?$jum_jan:''),
						'v2'=>($jum_feb>0?$jum_feb:''),
						'v3'=>($jum_mar>0?$jum_mar:''),
						'v4'=>($jum_apr>0?$jum_apr:''),
						'v5'=>($jum_mei>0?$jum_mei:''),
						'v6'=>($jum_jun>0?$jum_jun:''),
						'v7'=>($jum_jul>0?$jum_jul:''),
						'v8'=>($jum_aug>0?$jum_aug:''),
						'v9'=>($jum_sep>0?$jum_sep:''),
						'v10'=>($jum_okt>0?$jum_okt:''),
						'v11'=>($jum_nov>0?$jum_nov:''),
						'v12'=>($jum_des>0?$jum_des:''),
						'vtot'=>($jum_total>0?$jum_total:''),
						
						));
      				
					
					$tpl->parseConcatDynamic('row');
				$jum_all_total+=$jum_total;			
				$a+=1;
				
			}
		
		// --------- END QUERY ------------ //
		
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'jan'=>$base->getLang('Jan'),
			'feb'=>$base->getLang('feb'),
			'mar'=>$base->getLang('mar'),
			'apr'=>$base->getLang('apr'),
			'mei'=>$base->getLang('mei'),
			'jun'=>$base->getLang('jun'),
			'jul'=>$base->getLang('Jul'),
			'agust'=>$base->getLang('agust'),
			'sept'=>$base->getLang('sept'),
			'okt'=>$base->getLang('okt'),
			'nov'=>$base->getLang('Nov'),
			'des'=>$base->getLang('Des'),
			'area'=>$base->getLang('area'),
			'no.'=>$base->getLang('no.'),
			'REKAPITULASI_JUMLAH_KUNJUNGAN_POLIKLINIK_PER_WILAYAH'=>$base->getLang('REKAPITULASI JUMLAH KUNJUNGAN POLIKLINIK PER WILAYAH'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getLang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Periode'=>$base->getLang('Periode'),
			'Tampil'=>$base->getLang('Tampil'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'al1'=>($all_jan>0?$all_jan:''),
			'al2'=>($all_feb>0?$all_feb:''),
			'al3'=>($all_mar>0?$all_mar:''),
			'al4'=>($all_apr>0?$all_apr:''),
			'al5'=>($all_mei>0?$all_mei:''),
			'al6'=>($all_jun>0?$all_jun:''),
			'al7'=>($all_jul>0?$all_jul:''),
			'al8'=>($all_aug>0?$all_aug:''),
			'al9'=>($all_sep>0?$all_sep:''),
			'al10'=>($all_okt>0?$all_okt:''),
			'al11'=>($all_nov>0?$all_nov:''),
			'al12'=>($all_des>0?$all_des:''),
			'Tutup'=>$base->getLang('Tutup'),
			'Total'=>$base->getLang('Total'),
			'vltot'=>($jum_all_total>0?$jum_all_total:''),
			
			));
		
		
		$this->tpl=$tpl;
	
	}/*}}}*/  
  
  
  //====Lap poli dokter
	function sub_poli_dok($base)/*{{{*/
	{
		// Senin 3 September 2007
		
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
		$var_be=$this->get_var('var_be',0);
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_data_kunjungan_poliklinik_-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_poli_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('lap_poli.html');
		
			
		$tpl->defineDynamicBlock('row');
		$dt = $this->fill_date_options($base,$tpl);
		
		
		$tpl->assign(array(
			'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
			'SID'	 => MYSID,
		));

		
		// ===================== BEGIN CONVERT TO EXCEL ========================= //
		
			if(!empty($this->P))
	  		{
				$arr = $this->P;
				$link = "&mod=report_poli";
				$link_excel = "print2.php?mod=report_poli";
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
	  
		
		
		


		// ===================== END CONVEERT TO EXCEL ======================= //

		$sql = "SELECT a.name_formal,c.pid,a.did 
						, (select sum(e.amount + e.discount)
						  from regpatient d, bill_patient_row e
						  where a.did=d.current_dept_nr AND d.regpid=e.regpid
								AND date(d.reg_date) >= '".$dt['start']."'
								AND date(d.reg_date) <= '".$dt['end']."'
								AND d.doctor_id=c.pid
								AND e.description <> 'Registrasi') as amount
				FROM department a,doctor_dept b,emp c
				WHERE a.did=b.did and c.empid=b.empid AND a.is_sub_dept='t'   AND a.dept_type='0'  AND  c.is_discharged='f' ORDER BY a.did,c.pid";
		$rs = $base->dbquery($sql);
		
		$i=0;$poli='';$jco = '';$vjco = $vamount = 0;
		while (!$rs->EOF)
		{ 
			
			$sql1="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f' 
						AND current_dept_nr='{$rs->fields['did']}' AND doctor_id='{$rs->fields['pid']}'
						AND date(reg_date) >= '{$dt['start']}' AND date(reg_date) <= '{$dt['end']}'";
			$jum=$base->dbGetOne($sql1);
      		
			
			// ========== BEGIN CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			
				$sql_jml="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f'	
					  AND current_dept_nr='{$rs->fields['did']}' AND date(reg_date) >= '2007/01/01' 
					  AND date(reg_date) <= '2007/09/03'";
			
				$rc_jml=$base->dbGetOne($sql_jml);
			
			
			// ========== END CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			
							
			$sq3 = "SELECT COUNT(pid) 
							FROM	department a,doctor_dept b,emp c
							WHERE a.did=b.did and c.empid=b.empid AND a.is_sub_dept='t' 
										AND c.is_discharged='f' AND a.did=".$rs->fields['did'];
			$j3 = $base->dbGetOne($sq3);
			
			if($rc_jml!=0)
				$vp=round((($jum/$rc_jml) * 100),1);
			else
				$vp=0;
			
			
			//$vp = round((($jum/$j3) * 100),2);
			
			if($poli!=$rs->fields['name_formal'])
			{
				$nm_poli=$rs->fields['name_formal'];
				$i++;
			}else{
				$nm_poli='';	
			}
			//$nm_poli=($poli!=$rs->fields['name_formal'])?$rs->fields['name_formal']:'';
			//$i=($poli!=$rs->fields['name_formal'])?$i++:$i;
			$poli=$rs->fields['name_formal'];
			
			$href="<a href=\"?mod=report_poli_detail&start=".$dt['start']."&end=".$dt['end']."&dok=".$rs->fields['pid']."&poli=".$rs->fields['did']."&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'poli_detail','900','650','yes');return false;\">[ Detail ]</a>";

      //$a = (($jco==$rs->fields['name_formal'])||($jco == ''))?'none':''; 
      if(($jco==$rs->fields['name_formal'])||($jco == '')) {
        $a = 'none';
      } else {
        $a = '';
      }

      
			$tpl->assignDynamic('row',array(
          			'VDIS'    		=> $a,
					'VBG'			=> ($i%2==0)?"#FFFFFF":"#F5F5F5",
					'VPOLI'			=> $nm_poli,
					'VDOK'			=> $this->_get_doctor_name($base,$rs->fields['pid']),
					'VJML'			=> $jum,
					'VDE'			=> ($jum!=0)?$href:"<FONT COLOR='#CCCCCC'>[ Detail ]</FONT>",
					'VP'			=> $vp,
          			'VJ'      		=> $vjco,
		  			'VJP'			=> $this->format_money($base,$vamount),
			));
      
      if($jco<>$rs->fields['name_formal']) {
	  	$vjco = 0;      
		$vamount = 0;
	  } else {
      	$vjco += $jum;
		$vamount += $rs->fields['amount'];		
	  }
	  
      $jco = $rs->fields['name_formal'];    
      
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		
		 
		
		
		$tpl->assign(array(
			'REKAPITULASI_DATA_KUNJUNGAN_POLIKILNIK_PER_DOKTER'	=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
			'PERIODA'=>$base->getlang('PERIODE'),
			'Tampil'=>$base->getlang('Tampil'),
			'Tutup'=>$base->getlang('Tutup'),
			'Jumlah'=>$base->getlang('Jumlah'),
			'Jumlah Pendapatan'=>$base->getlang('Jumlah Pendapatan'),
		
				));
		
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_poli_dok_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lap_poli_detail.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$start=$this->get_var('start');
		$end	=$this->get_var('end');
		$dok	=$this->get_var('dok');
		$did	=$this->get_var('poli');

		$tpl->assign(array(
			'DATE' => $dp->isodate2string($start).' - '.$dp->isodate2string($end),
			'VDOK' => $this->_get_doctor_name($base,$dok),
			'VDEP' => $this->_get_dept_name($base,$did)
		));

		$sql="SELECT a.pid,a.regpid,a.reg_date,b.sex,b.name_real,b.name_marga,b.addr_str
					, (select sum(c.amount
					  + c.discount) from bill_patient_row c
					  where a.regpid=c.regpid AND c.description <> 'Registrasi') as amount 
					FROM regpatient a,person b 
					WHERE a.pid=b.pid AND a.is_inpatient='f' AND a.is_icu ='f' 
						AND a.current_dept_nr='{$did}' AND a.doctor_id='{$dok}'
						AND date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}'
					ORDER BY a.regpid	
					";
		//$rs = $base->dbquery($sql);

		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);


		$tot = 0; // YUNIAR
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="3" align="center"><em>Tidak ada data</em></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tot += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
					'PID'		=> $rs->fields['pid'],
					'VNORM'		 => $this->get_medical_record_id($rs->fields['pid']),
					'VNOREG'   => $this->get_admit_id($rs->fields['regpid']),
					'VTGLREG'  => $dp->dbtstamp2string($rs->fields['reg_date']),
					'VSEX'     => $this->get_sex_image($rs->fields['sex']),
					'NAMA'     => ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'ALAMAT'   => $rs->fields['addr_str'],
					'VHARGA'	=> $this->format_money($base,$rs->fields['amount']),
					));        
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign('VTOT', $this->format_money($base,$tot));



		$tpl->assign(array(
			'Daftar Pasien'=>$base->getlang('Daftar Pasien'),
			'Department'=>$base->getlang('Department'),
			'Dokter'=>$base->getlang('Dokter'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'No. RM'=>$base->getlang('No. RM'),
			'No. REG'=>$base->getlang('No. REG'),
			'Tgl.Kunjungan'=>$base->getlang('Tgl.Kunjungan'),
			'Nama'=>$base->getlang('Nama'),
			'Alamat'=>$base->getlang('Alamat'),
			'Pendapatan'=>$base->getlang('Pendapatan'),
			'Total'=>$base->getlang('Total'),
			));

		$this->tpl = $tpl;
	}/*}}}*/

  function sub_igd($base) /*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_igd.html');
	$tpl->defineDynamicBlock('row');
	if(empty($this->P))
	{
		$d = $d2 = date('d');	
		$m = $m2 = date('m');
		$y = $y2 = date('Y');
	}
	else
	{
		$d = $this->P['d'];		$d2 = $this->P['d2'];
		$m = $this->P['m'];		$m2 = $this->P['m2'];
		$y = $this->P['y'];		$y2 = $this->P['y2'];
	}
	$start = $y."-".$m."-".$d;
	$end = $y2."-".$m2."-".$d2;
	$sql = "SELECT a.name_formal,c.pid,a.did 
			FROM department a,doctor_dept b,emp c, person d
			WHERE a.did=b.did and c.empid=b.empid AND d.pid=c.pid AND d.is_doctor='t' AND c.is_discharged='f' AND b.did=18
			ORDER BY a.did,c.pid";//did=18 adalah igd
	$rs  = $base->dbQuery($sql);
	if($rs->EOF)
	{
		$tpl->assign('row' , '<tr><td colspan="3" align="center"><em>'.$base->getLang('Tidak ada data').'</em></td></tr>');
	}
	while(!$rs->EOF)
	{
		$sql1="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f' 
					AND current_dept_nr='{$rs->fields['did']}' AND doctor_id='{$rs->fields['pid']}'
					AND date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}'";
		$jum = @intval($base->dbGetOne($sql1));
		if($jum < 1)
		{
			$detail = "<font color='#CCCCCC'>[ Detail ]</font>";
		}
		else
		{
			$detail = '<a href="?mod=report_igd_detail&dok='.$rs->fields['pid'].'&start='.$start.'&end='.$end.'&'.MYSID.'" onclick="NewWindow(this.href,\'lap_igd_det\',800,600,\'yes\');return false;">[ Detail ]</a>';
		}
		$disabled = ($jum<1)?"disabled":"";
		$tpl->assignDynamic('row',array(
			'VDOK'	=> $this->_get_doctor_name($base,$rs->fields['pid']),
			'VJML'	=> $jum,
			'VDE'	=> $detail,
			'VBG'	=> '#FFFFFF',
			'MOD'	=> $this->get_var('mod'),
			'SID'	=> MYSID
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}	
	$dp = new dateparse;
	$tpl->assign(array(
		'D'		=> $dp->get_combo_option_date($d),
		'M'		=> $dp->get_combo_option_month_long($m),
		'Y'		=> $dp->get_combo_option_year($y,$y-2,$y+1),
		'D2'	=> $dp->get_combo_option_date($d2),
		'M2'	=> $dp->get_combo_option_month_long($m2),
		'Y2'	=> $dp->get_combo_option_year($y2,$y2-2,$y2+1),
		'DATE'	=> "Periode : ".$dp->isodate2string($y."-".$m."-".$d)." ".$base->getLang('sampai')." ".$dp->isodate2string($y2."-".$m2."-".$d2),
		'MOD'	=> $this->get_var('mod'),
		'SID'	=> MYSID
	));
	
	
	$tpl->assign(array(
		'Dokter'=>$base->getlang('Dokter'),
		'Jumlah Pasien'=>$base->getlang('Jumlah Pasien'),
		'REKAPITULASI DATA KUNJUNGAN IGD PER DOKTER'=>$base->getlang('REKAPITULASI DATA KUNJUNGAN IGD PER DOKTER'),
		'LIHAT'=>$base->getlang('Lihat'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tutup'=>$base->getlang('Tutup'),
		'PERIODA'=>$base->getLang('PERIODE'),
		));
	
	$this->tpl = $tpl;
  } /*}}}}*/
  
  function sub_igd_detail($base) /*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_igd_detail.html');
	$dp  = new dateparse;
	$tpl->defineDynamicBlock('row');
	$start = $this->get_var('start');
	$end   = $this->get_var('end');
	$dok   = $this->get_var('dok');
	$sql="SELECT a.pid,a.regpid,a.reg_date,b.sex,b.name_real,b.name_marga,b.addr_str 
				FROM regpatient a,person b 
				WHERE a.pid=b.pid AND a.is_inpatient='f' AND a.is_icu ='f' 
					AND a.current_dept_nr=18 AND a.doctor_id='{$dok}'
					AND date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}'
				ORDER BY a.regpid	
				";
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
			$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	
	while(!$rs->EOF)
	{
		$tpl->assignDynamic('row',array(
			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNOREG'   	=> $this->get_admit_id($rs->fields['regpid']),
			'VTGLREG'  	=> $dp->dbtstamp2string($rs->fields['reg_date']),
			'VSEX'     	=> $this->get_sex_image($rs->fields['sex']),
			'NAMA'     	=> ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
			'SEX'      	=> $base->getLang($this->get_sex($rs->fields['sex'])),
			'ALAMAT'   	=> $rs->fields['addr_str'],
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}
	$tpl->assign(array(
		'DATE' => $dp->isodate2string($start).' - '.$dp->isodate2string($end),
		'VDOK' => $this->_get_doctor_name($base,$dok),
		'VDEP' => $this->_get_dept_name($base,18)
	));
	
	
	$tpl->assign(array(
		'Department'=>$base->getlang('Departemen'),
		'Dokter'=>$base->getlang('Dokter'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'No. RM'=>$base->getlang('No. RM'),
		'No. REG'=>$base->getlang('No. REG'),
		'Tgl. Kunjungan'=>$base->getlang('Tgl. Kunjungan'),
		'Nama'=>$base->getlang('Nama'),
		'Alamat'=>$base->getlang('Alamat'),
		
		));
	
	$this->tpl = $tpl;
  } /*}}}*/

	function myutime()/*{{{*/
  {
    $time = explode( " ", microtime());
    $usec = (double)$time[0];
    $sec = (double)$time[1];
    return $sec + $usec;
  }/*}}}*/
  ///setup report
  function sub_setup_report($base)/*{{{*/
  {
    //setup bln jan tahun 2004
    $m=1;
    $m1=date("m");
    $y=date("Y");
    $y1=date("Y");
    
    $sql="SELECT * FROM report_static";
    $rs=$base->dbquery($sql);
		if($rs->EOF)
    {
      for($i=$y;$i<=$y1;$i++)
      {
        if($i<$y1)
        {
          for($j=1;$j<=12;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts($base);
          }
        }
        else
        {
          for($j=1;$j<=$m1;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts($base);
          }
        }
      }
    }
    
    $sql="SELECT * FROM report_static_rj";
    $rs=$base->dbquery($sql);
		if($rs->EOF)
    {
      for($i=$y;$i<=$y1;$i++)
      {
        if($i<$y1)
        {
          for($j=1;$j<=12;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts_rj($base);
          }
        }
        else
        {
          for($j=1;$j<=$m1;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts_rj($base);
          }
        }
      }
    }
    $this->P['m']='';
    $this->P['y']='';
  }/*}}}*/
  
  function sub_top_penyakit($base)/* {{{ */
  {
  	$tpl = $base->_get_tpl('top_penyakit_search.html');
	$dp = new dateparse;
	if(empty($this->P))
	{
		$date['dd2'] = $date['dd'] = date('d');
		$date['mm2'] = $date['mm'] = date('m');
		$date['yy2'] = $date['yy'] = date('Y');
	}
	else
	{
		$date == $this->P;
	}

    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
		  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
		  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
      $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
      ));
    }

  
	$tpl->assign(array(
		'DD'		=> $dp->get_combo_option_date($date['dd']),
		'MM'		=> $dp->get_combo_option_month_long($date['mm']),
		'YY'		=> $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
		'DD2'		=> $dp->get_combo_option_date($date['dd2']),
		'MM2'		=> $dp->get_combo_option_month_long($date['mm2']),
		'YY2'		=> $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),		
	));
	
	
	$tpl->assign(array(
		'Pasien'=>$base->getlang('Pasien'),
		'Tipe_Report'=>$base->getlang('Tipe Report'),
		'Perioda_Harian'=>$base->getlang('Perioda Harian'),
		'Tahun'=>$base->getlang('Tahun'),
		'Tahunan'=>$base->getlang('Tahunan'),
		'Harian'=>$base->getlang('Harian'),
		'Lihat'=>$base->getlang('Lihat'),
		'Title'=>$base->getlang('Tingkat Penyakit Tertinggi'),
		'Rawat Jalan'	=> $base->getlang('Rawat Jalan'),
		'Rawat Inap'	=> $base->getlang('Rawat Inap'),
		));
		
	$this->tpl = $tpl;
  } /* }}} */

function sub_rl2($base)/* {{{ */
  {
    $tpl = $base->_get_tpl('rl2_search.html');
  $dp = new dateparse;
  if(empty($this->P))
  {
    $date['dd2'] = $date['dd'] = date('d');
    $date['mm2'] = $date['mm'] = date('m');
    $date['yy2'] = $date['yy'] = date('Y');
  }
  else
  {
    $date == $this->P;
  }
  $tpl->assign(array(
    'DD'    => $dp->get_combo_option_date($date['dd']),
    'MM'    => $dp->get_combo_option_month_long($date['mm']),
    'YY'    => $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
    'DD2'   => $dp->get_combo_option_date($date['dd2']),
    'MM2'   => $dp->get_combo_option_month_long($date['mm2']),
    'YY2'   => $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),
  ));
  $this->tpl = $tpl;
  } /* }}} */  

  function sub_top_penyakit_detail($base) /* {{{ */
	{
    //baru
    if ($this->get_var('rep') == 'daily') return $this->sub_top_penyakit_detail_daily($base);
    
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid',array());		
		$sql_tmbh = "";
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $bln = 1;
    $bln2 = 12;

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid
      ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

            for ($j=$bln; $j<= $bln2; $j++)
            {
              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
              $sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
            }
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
            SELECT b.*,a.icdsid,a.icdid,a.tipe,a.tahun,
            $sqlq
            FROM icd10_stat a,icd10 b 
            WHERE a.tipe=$tipe AND a.tahun=$y AND
            a.icdid=b.icdid
            ORDER BY a.thn_l_p DESC
            LIMIT 50
          ";
   

        
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row','PARENT','');
			$tpl->assignDynamic('row',$base->getLang('JUMLAH'),'');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td>
				  <td align="right" valign="top">-</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr >
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
					  
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr >
                      <td colspan="2" align="center" valign="top" ><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" >'.$lp_0.'</td>
                      <td align="right" valign="top" >'.$lp_1.'</td>
                      <td align="right" valign="top" >'.$lp_1_4.'</td>
                      <td align="right" valign="top" >'.$lp_5_14.'</td>
                      <td align="right" valign="top" >'.$lp_15_24.'</td>
                      <td align="right" valign="top" >'.$lp_25_44.'</td>
                      <td align="right" valign="top" >'.$lp_45_65.'</td>
                      <td align="right" valign="top" >'.$lp_65.'</td>
                      <td align="right" valign="top" >'.$thn_l.'</td>
                      <td align="right" valign="top" >'.$thn_p.'</td>
                      <td align="right" valign="top" >'.$thn_l_p.'</td>
					  <td align="right" valign="top" >-</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'KASUS BARU MENURUT SEX'=>$base->getlang('KASUS BARU MENURUT SEX'),
			'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
			'JUMLAH'=>$base->getlang('JUMLAH'),
			'TYPE_PASIEN'=>$base->getlang('TIPE PASIEN'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'MORBIDITAS' => $base->getLang('MORBIDITAS')." of ",
			'hr'		=> $base->getLang('hari'),
			'L'=>$base->getLang('L'),
			'P'=>$base->getLang('P'),
			));

		$this->tpl = $tpl;

  } /* }}} */

  function sub_top_penyakit_detail_daily($base) /* {{{ */
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid',array());		
		$sql_tmbh = "";
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
            SELECT b.*,a.icdsid,a.icdid,a.tipe,a.tahun,
            $sqlq
            FROM icd10_stat a,icd10 b 
            WHERE a.tipe=$tipe AND a.tahun=$y AND
            a.icdid=b.icdid
            ORDER BY a.thn_l_p DESC
            LIMIT 50
          ";
            
           $sql = "
          SELECT e.*,f.* FROM icd10 e,(
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,SUM(l_p) AS l_p,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          WHERE (e.icdid=f.icdid)
            ORDER BY f.l_p DESC
            LIMIT 50
          ";

        
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row','PARENT','');
			$tpl->assignDynamic('row','JUMLAH','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'KASUS BARU MENURUT SEX'=>$base->getlang('KASUS BARU MENURUT SEX'),
			'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
			'JUMLAH'=>$base->getlang('JUMLAH'),
			'TYPE_PASIEN'=>$base->getlang('TIPE PASIEN'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'MORBIDITAS' => $base->getLang('MORBIDITAS')." of ",
			'hr'		=> $base->getLang('hari'),
			'L'=>$base->getLang('L'),
			'P'=>$base->getLang('P'),
			));




		$this->tpl = $tpl;

  } /* }}} */
  
  function old_sub_top_penyakit_detail($base) /* {{{ */
  {
    $tpl = $base->_get_tpl('top_penyakit_detail.html');
    $tpl->defineDynamicBlock('row');
    $tipe = $this->get_var('tipe',1);
    $y = $this->get_var('yy',date('Y'));
		$igid_arr = array(2,3,4,5,6,7,10,11,12,13,14,17);		
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		//$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
			
      $sql = "SELECT icdsid,a.icdid,tipe,tahun,kode,nama,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4) AS l_1_4,
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS p_1_4,
			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) AS l_5_9,
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) AS p_5_9,
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) AS l_10_14,
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS p_10_14,
			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) AS l_15_19,
									(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) AS p_15_19,
									(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) AS l_20_24,
									(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS p_20_24,
									(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) AS l_25_29,
									(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) AS p_25_29,
									(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) AS l_30_34,
									(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) AS p_30_34,
									(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) AS l_35_39,
									(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) AS p_35_39,
									(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) AS l_40_44,
									(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS p_40_44,
									(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) AS l_45_49,
									(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) AS p_45_49,
									(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) AS l_50_54,
									(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) AS p_50_54,
									(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) AS l_55_59,
									(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) AS p_55_59,
									(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) AS l_60_65,
									(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS p_60_65,
									(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) AS l_65,
									(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS p_65,
									thn_l,thn_p,thn_l_p							
								FROM icd10_stat a,icd10 b WHERE a.icdid=b.icdid AND tipe=$tipe AND tahun=$y 
                ORDER BY thn_l_p desc limit 50";					//echo $sql2."<br><br><br><br><br><br><br><br><br>";
    
		$rs_child=$base->dbquery($sql);//echo $sql;
    if($rs_child->EOF)
    {
      $tpl->assign('row','<tr bgcolor="#FFFFFF" align="center"><td colspan="40">No data</td></tr>');
    }
	 
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs_child->EOF)
    {
      $child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs_child->fields['kode'].'</td><td align="left" valign="top">'.$rs_child->fields['nama'].'</td><td align="right" valign="top">'.$rs_child->fields['l_0'].'</td><td align="right" valign="top">'.$rs_child->fields['p_0'].'</td><td align="right" valign="top">'.$rs_child->fields['l_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['p_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['l_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['p_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['l_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['p_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['l_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['p_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['l_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['p_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['l_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['p_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['l_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['p_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['l_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['p_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['l_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['p_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['l_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['p_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['l_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['p_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['l_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['p_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['l_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['l_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_65'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
      $tpl->assignDynamic('row',array(
        'CHILD' => $child,
      ));
      $tpl->parseConcatDynamic('row');
      $rs_child->movenext();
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
    
    $this->tpl = $tpl;
  } /* }}} */
  
  function sub_rl2_detail($base) /* {{{ */
  {
    $tpl = $base->_get_tpl('rl2_detail.html');
    $tpl->defineDynamicBlock('row');
    $tipe = $this->get_var('tipe',1);
    $y = $this->get_var('yy',date('Y'));
		$igid_arr = array(2,3,4,5,6,7,10,11,12,13,14,17);		
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		//$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
			
      $sql = "SELECT icdsid,a.icdid,tipe,tahun,kode,nama,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4)+
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS lp_1_4,

			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) +
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) +
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) +
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS lp_5_14,

			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) +
			(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) +
			(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) +
			(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS lp_15_24,

			(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) +
			(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) +
		(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) +
			(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) +
			(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) +
			(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) +
			(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) +
			(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS lp_25_44,

			(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) +
			(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) +
			(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) +
			(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) +
			(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) +
			(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) +
			(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) +
			(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS lp_45_65,

			(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) +
			(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS lp_65,
			thn_l,thn_p,thn_l_p							
			FROM icd10_stat a,icd10 b WHERE a.icdid=b.icdid AND tipe=$tipe AND tahun=$y 
      ORDER BY thn_l_p desc";					//echo $sql2."<br><br><br><br><br><br><br><br><br>";
    
		$rs_child=$base->dbquery($sql);//echo $sql;
    if($rs_child->EOF)
    {
      $tpl->assign('row','<tr bgcolor="#FFFFFF" align="center"><td colspan="40">No data</td></tr>');
    }
	 
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs_child->EOF)
    {
      $child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs_child->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs_child->fields['nama'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['l_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['p_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_1_4'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_5_14'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_15_24'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_25_44'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_45_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
      $tpl->assignDynamic('row',array(
        'CHILD' => $child,
      ));
      $tpl->parseConcatDynamic('row');
      $rs_child->movenext();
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
    
    $this->tpl = $tpl;
  } /* }}} */

	function sub_morbiditas_backup($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
		$tpl = $base->_get_tpl('morbiditas.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
					$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td></tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
					$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');
			if ($rs->fields['icdid'])
			{
				//sql#2/*{{{*/
			$sql="SELECT icdsid,icdid,tipe,tahun,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4) AS l_1_4,
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS p_1_4,
			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) AS l_5_9,
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) AS p_5_9,
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) AS l_10_14,
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS p_10_14,
			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) AS l_15_19,
									(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) AS p_15_19,
									(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) AS l_20_24,
									(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS p_20_24,
									(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) AS l_25_29,
									(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) AS p_25_29,
									(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) AS l_30_34,
									(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) AS p_30_34,
									(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) AS l_35_39,
									(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) AS p_35_39,
									(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) AS l_40_44,
									(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS p_40_44,
									(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) AS l_45_49,
									(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) AS p_45_49,
									(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) AS l_50_54,
									(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) AS p_50_54,
									(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) AS l_55_59,
									(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) AS p_55_59,
									(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) AS l_60_65,
									(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS p_60_65,
									(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) AS l_65,
									(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS p_65,
									(bln1_l+bln2_l+bln3_l+bln4_l+bln5_l+bln6_l+bln7_l+bln8_l+bln9_l+bln10_l+bln11_l+bln12_l) AS l,
									(bln1_p+bln2_p+bln3_p+bln4_p+bln5_p+bln6_p+bln7_p+bln8_p+bln9_p+bln10_p+bln11_p+bln12_p) AS p,
									(bln1_l_p+bln2_l_p+bln3_l_p+bln4_l_p+bln5_l_p+bln6_l_p+bln7_l_p+bln8_l_p+bln9_l_p+bln10_l_p+bln11_l_p+bln12_l_p) AS lp,thn_l,thn_p,thn_l_p							
								FROM icd10_stat WHERE icdid={$rs->fields['icdid']} AND tipe=$tipe AND tahun=$y";					/*}}}*/
				$rs_child = $base->dbquery($sql);
				if (!$rs_child->EOF)
				{					
					$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td><td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">'.$rs_child->fields['l_0'].'</td><td align="right" valign="top">'.$rs_child->fields['p_0'].'</td><td align="right" valign="top">'.$rs_child->fields['l_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['p_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['l_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['p_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['l_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['p_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['l_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['p_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['l_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['p_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['l_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['p_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['l_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['p_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['l_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['p_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['l_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['p_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['l_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['p_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['l_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['p_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['l_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['p_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['l_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['l_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_65'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
					$l_0+=$rs_child->fields['l_0'];
					$p_0+=$rs_child->fields['p_0'];
					$l_1_4+=$rs_child->fields['l_1_4'];
					$p_1_4+=$rs_child->fields['p_1_4'];
					$l_5_9+=$rs_child->fields['l_5_9'];
					$p_5_9+=$rs_child->fields['p_5_9'];
					$l_10_14+=$rs_child->fields['l_10_14'];
					$p_10_14+=$rs_child->fields['p_10_14'];
					$l_15_19+=$rs_child->fields['l_15_19'];
					$p_15_19+=$rs_child->fields['p_15_19'];
					$l_20_24+=$rs_child->fields['l_20_24'];
					$p_20_24+=$rs_child->fields['p_20_24'];
					$l_25_29+=$rs_child->fields['l_25_29'];
					$p_25_29+=$rs_child->fields['p_25_29'];
					$l_30_34+=$rs_child->fields['l_30_34'];
					$p_30_34+=$rs_child->fields['p_30_34'];
					$l_35_39+=$rs_child->fields['l_35_39'];
					$p_35_39+=$rs_child->fields['p_35_39'];
					$l_40_44+=$rs_child->fields['l_40_44'];
					$p_40_44+=$rs_child->fields['p_40_44'];
					$l_45_49+=$rs_child->fields['l_45_49'];
					$p_45_49+=$rs_child->fields['p_45_49'];
					$l_50_54+=$rs_child->fields['l_50_54'];
					$p_50_54+=$rs_child->fields['p_50_54'];
					$l_55_59+=$rs_child->fields['l_55_59'];
					$p_55_59+=$rs_child->fields['p_55_59'];
					$l_60_65+=$rs_child->fields['l_60_65'];
					$p_60_65+=$rs_child->fields['p_60_65'];
					$l_65+=$rs_child->fields['l_65'];
					$p_65+=$rs_child->fields['p_65'];
					$thn_l+=$rs_child->fields['thn_l'];
					$thn_p+=$rs_child->fields['thn_p'];
					$thn_l_p+=$rs_child->fields['thn_l_p'];					
				}
				else
				{
					$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td>
<td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td></tr>';
				}
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td>
<td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td></tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		$jumlah='<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td></tr>';
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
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

		$this->tpl = $tpl;
	}	/*}}}*/
	

   function sub_rekap_tag_rajal($base)/*{{{*/
	 {
		  $tpl = $base->_get_tpl("rekap_tag_rajal.html");
		
		    $tpl->assign(array(
            'VTITLE'  => 'Undre constracte',
            'VNAME'  => 'by Luthfi',
       		 ));
		  $this->tpl =& $tpl;
	 }/*}}}*/
 function sub_rekap_tag_rain($base)/*{{{*/
	 {
		  $tpl = $base->_get_tpl("rekap_tag_rain.html");
		 $tpl->assign(array(
            'VTITLE'  => 'Undre constracte',
            'VNAME'  => 'by Luthfi',
       		 ));
		  $this->tpl =& $tpl;
	 }/*}}}*/
}
?>
