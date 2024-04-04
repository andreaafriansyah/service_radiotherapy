<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class jkp_rawat_inap extends dash_
{
	var $tpl      = "";
	var $modname  = "jkp_rawat_inap";
	var $namabulan = array(
	'01' => 'Jan',
	'02' => 'Feb',
	'03' => 'Mar',
	'04' => 'Apr',
	'05' => 'Mei',
	'06' => 'Jun',
	'07' => 'Jul',
	'08' => 'Ags',
	'09' => 'Sep',
	'10' => 'Okt',
	'11' => 'Nov',
	'12' => 'Des',
	);
	  //berapa lama sql query di cache dlm detik
  var $second_cached = 86400;
  var $myvalue = array();
  
	function jkp_rawat_inap(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("jkp_rawat_inap Obat: base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("jkp_rawat_inap Obat: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
    /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{ 
            $func = "sub_$submenu";
      		$this->$func($base);
    	}
        else return $this->sub_jkp_rawat_inap($base);
    }/*}}}*/

	function sub_jkp_rawat_inap($base)/*{{{*/
    {
    $maintpl = $base->_get_tpl('dash_widget.html');
		$tpl = $base->_get_tpl('dash_jkp_ranap.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$hcid = $this->get_var('hcid',5); //def kelas 1
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		//$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$sql_cb = "select hc.class_name, hc.hcid
				   from hotel_class hc 
				   where hc.is_delete is not true
				   order by hc.class_name";
		$rs_cb = $base->dbquery($sql_cb);
		$kelas = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'class="textbox" id="hcid"');
		
		$tpl->assign(array(
		'title'		 => 'Jumlah Kunjungan Pasien - Rawat Inap',
		'vbulan1'	 => $bulan1,
		'vtahun'	 => $tahun,
		'vkelas'	 => $kelas,
		'm1'		 => $m1,
		'y'			 => $y,
		'hcid'		 => $hcid,
		));
		$this->tpl = $tpl;

    $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;
	}/*}}}*/
	
	function sub_cariborlostoi($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date("m"));
		$m2 = $this->get_var('m2',date("m"));
		$y  = $this->get_var('y',date("Y"));
		$hcid = $this->get_var('hcid',5);
		
		$dt = new dateparse;
    	$ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    	$tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
   
	 	$start = $y.'-'.$m1.'-01';
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}
	 	$end = $y.'-'.($m2+1).'-01';
	 			
		$sql = "SELECT x.hcid,x.class_name,max(xx.kapasitas),sum(coalesce(xx.sebelum,0)) as sebelum,
								sum(coalesce(xx.masuk,0)) as masuk, sum(coalesce(xx.keluar,0)) as keluar, 
								sum(coalesce(xx.meninggal_48,0)) as meninggal_48, sum(coalesce(xx.meninggal,0)) as meninggal
				FROM (SELECT hcid,class_name FROM hotel_class WHERE hcid = $hcid) x
				LEFT JOIN (SELECT c.hcid,c.class_name, (select count(hbid) from vhotel_allbed where hcid = c.hcid) as kapasitas,
								  count(case when a.start_date < '$start' and a.exit_date > '$start' then 1 else null end) as sebelum,
								  count(case when a.start_date >= '$start' and a.start_date < '$end' then 1 else null end) as masuk,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' then 1 else null end) as keluar,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' 
								  		and date_part('day',age(DATE(a.exit_date),DATE(a.start_date))) >= 2 then 1 else null end) as meninggal_48,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' then 1 else null end) as meninggal
						   FROM vhotel_allbed c 
						   LEFT JOIN patient_bed_usage a ON a.hbid = c.hbid 
						   LEFT JOIN regpatient b ON a.regpid = b.regpid 
						   WHERE c.hcid = $hcid
						   GROUP BY c.class_name,c.hcid
						   UNION ALL
						   SELECT c.hcid,c.class_name, 0 as kapasitas,
								  count(case when b.is_discharged is not true and b.reg_date < '$start' then 1 else null end) as sebelum,
								  count(case when b.reg_date >= '$start' and b.reg_date < '$end' then 1 else null end) as masuk,
								  0 as keluar, 0 as meninggal_48, 0 as meninggal
						   FROM regpatient b, vhotel_allbed c
						   WHERE b.current_bed_nr = c.hbid and b.is_discharged is false and b.is_inpatient is true AND c.hcid = $hcid 
						   GROUP BY c.class_name,c.hcid) xx 
						   ON x.hcid = xx.hcid
				GROUP BY x.hcid,x.class_name
				ORDER BY x.hcid";
		//$rs = $base->dbquery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		$jml_hari = $base->dbGetOne("select date('".$end."') - date('".$start."')");
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		$totndr = $totgdr = $hariRawat = $totBor = $vthr = 0;
		if($rs->EOF){
			$dtJSON[] = array('status'=>'1');
		}else{
			while(!$rs->EOF)
			{
				$lm_rawat = $base->dbGetOne("SELECT SUM(CASE WHEN (DATE(a.exit_date) - DATE(a.start_date)) = 0 
														THEN 1 ELSE (DATE(a.exit_date) - DATE(a.start_date)) END)
											  FROM patient_bed_usage a, regpatient b, hotel_bed c, hotel_room d, hotel_nurse_station e
											  WHERE date(a.exit_date) >= '$start' AND date(a.exit_date) < '$end' 
												AND b.regpid=a.regpid $sql_add
												AND a.hbid=c.hbid AND c.hrid=d.hrid 
												AND e.hnsid=d.hnsid and d.hcid=".$rs->fields['hcid']);
				if($lm_rawat=='') $lm_rawat =0;
				$bed_tot = $base->dbGetOne("SELECT count(a.hbid) FROM hotel_room d,hotel_bed a 
											WHERE d.hrid=a.hrid $sql_add AND d.hcid='".$rs->fields['hcid']."'");
				$pasien_old = $rs->fields['sebelum'];
				$pasien_in  = $rs->fields['masuk'];
				$end_of_the_day = mktime(0, 0, 0, $m2+1, 0, $y);
				$intervalDay    = $next_of_the_day = $jmlPasien = $jmlPasienKeluar = $jmlPasienKeluarHidup = $jmlPasienMatiKurang48 = $jmlPasienMatiLebih48 = 0;
				while($next_of_the_day < $end_of_the_day)
				{
					$next_of_the_day = mktime(0, 0, 0, $m1, 1+$intervalDay, $y);
					$theDay	= date('Y-m-d', $next_of_the_day);
					$sql_pasien_lama = "SELECT SUM(x.jml) FROM (
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) < '".$theDay."' AND DATE(a.discharge_date) > '".$theDay."' AND
											  c.hcid=".$rs->fields['hcid']."
										UNION ALL
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) < '".$theDay."' AND a.discharge_date IS NULL AND
											  c.hcid=".$rs->fields['hcid'].") x";
					$jmlPasienLamaPerDay = $base->dbGetOne($sql_pasien_lama);
					$sql_pasien_masuk = "SELECT SUM(x.jml) FROM (
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) >= '".$theDay."' AND DATE(a.discharge_date) < '".$theDay."' AND
											  c.hcid=".$rs->fields['hcid']."
										UNION ALL
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) >= '".$theDay."' AND a.discharge_date IS NULL AND
											  c.hcid=".$rs->fields['hcid'].") x";
					$jmlPasienMasukPerDay = $base->dbGetOne($sql_pasien_masuk);
					
					# JUMLAH PASIEN
					$jmlPasien+=(intval($jmlPasienLamaPerDay)+intval($jmlPasienMasukPerDay));
					
					# PASIEN KELUAR HIDUP-HIDUP
					$sql_pasien_keluar_hidup = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND (a.reg_status<>'dead' OR a.reg_status IS NULL) AND
									  a.is_inpatient=true AND a.is_discharged=true";				
					$vkh = $base->dbGetOne($sql_pasien_keluar_hidup);
					$jmlPasienKeluarHidup+=$vkh;
							
					# PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM
					$sql_pasien_mati_kurang_samadengan_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
									  a.is_inpatient=true AND a.is_discharged=true AND
									  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) <= 48";
					$vmk48 = $base->dbGetOne($sql_pasien_mati_kurang_samadengan_48);
					$jmlPasienMatiKurang48+=$vmk48;
					
					# PASIEN KELUAR MATI LEBIH DARI 48 JAM
					$sql_pasien_mati_lebih_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
									  a.is_inpatient=true AND a.is_discharged=true AND
									  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) > 48";
					$vml48 = $base->dbGetOne($sql_pasien_mati_lebih_48);			
					$jmlPasienMatiLebih48+=$vml48;
					$intervalDay++;
				}
				# JUMLAH PASIEN KELUAR = JUMLAH PASIEN KELUAR HIDUP + JUMLAH PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM + JUMLAH PASIEN KELUAR MATI LEBIH DARI 48 JAM;
				$jmlPasienKeluar+=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
				
				# HARI RAWAT 
				$hariRawat = $jmlPasien - $jmlPasienKeluar;
				
				# BOR 
				$borNewFormat = ($bed_tot==0) ? 0 : round((($hariRawat/($bed_tot * $jml_hari)) * 100),2);
				$totBor+=$borNewFormat;
				#$pasien_out=$rs->fields['keluar'];
				$pasien_out=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
				//$bed_tot=$rs->fields['bed_tot'];
				$pasien_tot=$pasien_old+$pasien_in;
				$pasien_tot_sisa=$pasien_tot-$pasien_out;
						
				if($bed_tot!=0) $bor=round(((($lm_rawat/$jml_hari)/$bed_tot)*100),2); else $bor=0;
				if($pasien_out!=0) $tol=round(((($bed_tot * $jml_hari)*(1-($bor/100)))/($pasien_out*1)),2); else $tol=0;
				if($pasien_out!=0) $los=round(($lm_rawat/($pasien_out*1)),2); else $los=0;
				if($bed_tot==0) $bto =0; else $bto=round($pasien_out/$bed_tot,2);
				if($rs->fields['keluar']==0) $ndr = 0; else	$ndr = round(($rs->fields['meninggal_48']/$rs->fields['keluar']) * 1000,2);
				if($rs->fields['keluar']==0) $gdr = 0; else	$gdr = round(($rs->fields['meninggal']/$rs->fields['keluar']) * 1000,2);
				
				$vtkh+=$jmlPasienKeluarHidup;
				$vtmk48+=$jmlPasienMatiKurang48;
				$vtml48+=$jmlPasienMatiLebih48;
				$vthr+=$hariRawat;
				$totmeninggal_48 += $rs->fields['meninggal_48'];
				$totmeninggal += $rs->fields['meninggal'];			
				$totndr = $totndr + $ndr;
				$totgdr = $totgdr + $gdr;
				$rs->MoveNext();
				$no++;
			} 
			$xml_bor = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="60" code="FF654F"/>
							<color minValue="60" maxValue="85" code="F6BD0F"/>
							<color minValue="85" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$borNewFormat.'"/>
						  </dials>
						</chart>';
			$xml_avlos = '<chart lowerLimit="0" upperLimit="10" lowerLimitDisplay="0" upperLimitDisplay="10" numberSuffix="Hari" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="6" code="FF654F"/>
							<color minValue="6" maxValue="9" code="F6BD0F"/>
							<color minValue="9" maxValue="10" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$los.'"/>
						  </dials>
						</chart>';
			$xml_toi = '<chart lowerLimit="0" upperLimit="10" lowerLimitDisplay="0" upperLimitDisplay="10" numberSuffix="Hari" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="1" code="FF654F"/>
							<color minValue="1" maxValue="3" code="F6BD0F"/>
							<color minValue="3" maxValue="10" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$tol.'"/>
						  </dials>
						</chart>';
			$xml_bto = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="Kali" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="40" code="FF654F"/>
							<color minValue="40" maxValue="50" code="F6BD0F"/>
							<color minValue="50" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$bto.'"/>
						  </dials>
						</chart>';
			$xml_ndr = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="25" code="F6BD0F"/>
							<color minValue="25" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$ndr.'"/>
						  </dials>
						</chart>';
			$xml_gdr = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="45" code="F6BD0F"/>
							<color minValue="45" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$gdr.'"/>
						  </dials>
						</chart>';
			$dtJSON[] = array('status'=>'1');
			$dtJSON[] = array(
			'bor'   => $xml_bor,
			'avlos' => $xml_avlos,
			'toi'   => $xml_toi,
			'bto'   => $xml_bto,
			'ndr'   => $xml_ndr,
			'gdr'   => $xml_gdr,
			);
		}
        die(json_encode($dtJSON));
	}/*}}}*/
	
}
?>
