<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class dash_morbiditas extends dash_
{
	var $tpl      = "";
	var $modname  = "Data Morbiditas";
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
	
	function dash_morbiditas(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("dash_.dash_morbiditas : base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("dash_.dash_morbiditas : no submenu '$submenu' function");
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
        else return $this->sub_morbiditas_pasien($base);
    }/*}}}*/

	function sub_morbiditas_pasien($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_morbiditas_pasien.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$kyw  = $this->get_var('kyw');
		$cb  = $this->get_var('cb', 'ICD 10');
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$sqlcb = "select 'ICD 10', 'ICD 10' UNION ALL SELECT 'DTD', 'DTD'";
		$rscb = $base->dbQuery($sqlcb);
		$cbPil = $rscb->getMenu2('cb', $cb, false, false, 0, 'id="cb"');
		
		$tpl->assign(array(
		'title'		 => $base->getLang('Data Morbiditas Pasien'),
		'Rawat Jalan' => $base->getLang('Rawat Jalan'),
		'Rawat Inap' => $base->getLang('Rawat Inap'),
		'No'		 => $base->getLang('No'),
		'Diagnosa'	 => $base->getLang('Diagnosa'),
		'Jumlah'	 => $base->getLang('Jumlah'),
		'Trend Jumlah Kasus' => $base->getLang('Trend Jumlah Kasus'),
		'Jumlah Pasien Menurut Jenis Kelamin' => $base->getLang('Jumlah Pasien Menurut Jenis Kelamin'),
		'Jumlah Pasien Menurut Alasan Keluar'	 => $base->getLang('Jumlah Pasien Menurut Alasan Keluar'),
		'Jumlah Pasien Berdasarkan Kelompok Umur'	 => $base->getLang('Jumlah Pasien Berdasarkan Kelompok Umur'),
		'Kelompok Umur' => $base->getLang('Kelompok Umur'),
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'vkyw'		 => $kyw,
		'cbPil'		 => $cbPil,
		'vcb'		 => $cb,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_searchLim($base)/*{{{*/
	{		
		$kyw = $this->get_var('q');
		$cb = $this->get_var('cb');
		
		if($cb == 'ICD 10')
			$sql = "select icdid as id, kode, nama, 'ICD 10' AS pil from icd10 where lower(kode) like '%{$kyw}%' or lower(nama) like '%{$kyw}%' order by lower(kode)";
		else
			$sql = "select icddid as id, no_dtd as kode, diagnosa_name as nama, 'DTD' as pil from icd_diagnosa where lower(kode) like '%{$no_dtd}%' or lower(diagnosa_name) like '%{$kyw}%' order by lower(icd_diagnosa)";
			
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			echo $rs->fields['pil'].' - ('.$rs->fields['kode'].') '.$rs->fields['nama'].'|'.$rs->fields['id'].'|'.$rs->fields['kode']."\n";	
			$rs->moveNext();   
		}
		
		die();
	}/*}}}*/
	
	function sub_generate_rawat($base)/*{{{*/
	{
		$inp = $this->get_var('inp');
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		
		if($cb=='ICD 10') {
			if($kyw) $addsql = " AND c.kode='{$kyw}'";
			$sql = "select c.kode, c.nama, count(a.icdid) as jml
					from patient_icd a, regpatient b, icd10 c
					where a.regpid=b.regpid and a.icdid=c.icdid and b.is_inpatient='{$inp}'
							and date_part('MONTH', a.create_time) >= '{$m1}'
							  AND date_part('MONTH', a.create_time) <= '{$m2}'
							  AND date_part('YEAR', a.create_time) = '{$y}'
							  {$addsql}
					group by c.kode, c.nama 
					order by count(a.icdid) desc LIMIT 10";
		} else {
			if($kyw) $addsql = " AND d.no_dtd='{$kyw}'";
			$sql = "select d.no_dtd as kode, d.diagnosa_name as nama, count(a.icdid) as jml
					from patient_icd a, regpatient b, icd10 c, icd_diagnosa d
					where a.regpid=b.regpid and a.icdid=c.icdid and b.is_inpatient='{$inp}' and c.icddid= d.icddid
							and date_part('MONTH', a.create_time) >= '{$m1}'
							  AND date_part('MONTH', a.create_time) <= '{$m2}'
							  AND date_part('YEAR', a.create_time) = '{$y}'
							  {$addsql}
					group by d.no_dtd, d.diagnosa_name 
					order by count(a.icdid) desc LIMIT 10";
		}
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="3">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$kode = "";
			while(!$rs->EOF) {
				$data .= '
					<tr onclick="click_tampil(\''.$rs->fields['kode'].'\', \''.$rs->fields['nama'].'\', \''.$inp.'\');">
						<td>'.($no++).'</td>
						<td>'.$rs->fields['nama'].'</td>
						<td align="right">'.$this->format_money($base,$rs->fields['jml']).'</td>
					</tr>';
				$kode .= "'".$rs->fields['kode']."',";
				
				$rs->moveNext();
			}
			/*
			$kode = trim($kode,',');	
			if($cb=='ICD 10')		
				$sql = "select 'Other' as nama, count(a.icdid) as jml
					from patient_icd a, regpatient b, icd10 c
					where a.regpid=b.regpid and a.icdid=c.icdid and b.is_inpatient='{$inp}'
						  and date_part('MONTH', a.create_time) >= '{$m1}'
						  AND date_part('MONTH', a.create_time) <= '{$m2}'
						  AND date_part('YEAR', a.create_time) = '{$y}'
						  and c.kode not in ({$kode})";
			else
				$sql = "select 'Other' as nama, count(c.icddid) as jml
					from patient_icd a, regpatient b, icd10 c, icd_diagnosa d
					where a.regpid=b.regpid and a.icdid=c.icdid and b.is_inpatient='{$inp}' and c.icddid= d.icddid
						  and date_part('MONTH', a.create_time) >= '{$m1}'
						  AND date_part('MONTH', a.create_time) <= '{$m2}'
						  AND date_part('YEAR', a.create_time) = '{$y}'
						  and d.no_dtd not in ({$kode})";
			//echo '<pre>'.$sql.'</pre>';
			$rs = $base->dbQuery($sql);
			
			$data .= '
					<tr>
						<td>'.($no++).'</td>
						<td>'.$rs->fields['nama'].'</td>
						<td align="right">'.$this->format_money($base,$rs->fields['jml']).'</td>
					</tr>';
			
			*/
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_umur($base)/*{{{*/
	{
		$inp = $this->get_var('inp');
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$is_inp = $this->get_var('is_inp');
		
		if($cb=='ICD 10')
			$sql = "select 
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1 and 
										DATE_PART('month', age(b.discharge_date, c.date_birth)) < 1 and
										DATE_PART('days', age(b.discharge_date, c.date_birth)) < 29
								then 1 else 0 end) as umur_28,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1 and
										DATE_PART('days', age(b.discharge_date, c.date_birth)) > 28
								then 1 else 0 end) as umur_29_1,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 1 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 4
								then 1 else 0 end) as umur_1_4,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 5 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 14
								then 1 else 0 end) as umur_5_14,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 15 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 24
								then 1 else 0 end) as umur_15_24,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 25 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 44
								then 1 else 0 end) as umur_25_44,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 45 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 65
								then 1 else 0 end) as umur_45_65,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) > 65
								then 1 else 0 end) as umur_65
				from patient_icd a, regpatient b, person c, icd10 d
				where a.regpid=b.regpid and b.pid=c.pid and a.icdid=d.icdid
					AND date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND d.kode='{$kyw}'";
		else
			$sql = "select 
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1 and 
										DATE_PART('month', age(b.discharge_date, c.date_birth)) < 1 and
										DATE_PART('days', age(b.discharge_date, c.date_birth)) < 29
								then 1 else 0 end) as umur_28,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1 and
										DATE_PART('days', age(b.discharge_date, c.date_birth)) > 28
								then 1 else 0 end) as umur_29_1,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 1 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 4
								then 1 else 0 end) as umur_1_4,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 5 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 14
								then 1 else 0 end) as umur_5_14,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 15 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 24
								then 1 else 0 end) as umur_15_24,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 25 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 44
								then 1 else 0 end) as umur_25_44,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 45 and
										DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 65
								then 1 else 0 end) as umur_45_65,
						sum(case when DATE_PART('year', age(b.discharge_date, c.date_birth)) > 65
								then 1 else 0 end) as umur_65
				from patient_icd a, regpatient b, person c, icd10 d, icd_diagnosa e
				where a.regpid=b.regpid and b.pid=c.pid and a.icdid=d.icdid and d.icddid= e.icddid
					AND date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND e.no_dtd='{$kyw}'";
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="4">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$kode = "";
			while(!$rs->EOF) {				
				// 0 - 28 hari
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_0_28">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_28'].',\''.$kyw.'\',\'0_28\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">0 - 28</td>
						<td align="right">'.$this->format_money($base, $rs->fields['umur_28']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_0_28">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_28'].',\''.$kyw.'\',\'0_28\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
				
				// 29 hari - 1 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_29_1">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_29_1'].',\''.$kyw.'\',\'29_1\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">29 - 1</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_29_1']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_29_1">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_29_1'].',\''.$kyw.'\',\'29_1\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
				
				// 1 - 4 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_1_4">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_1_4'].',\''.$kyw.'\',\'1_4\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">1 - 4</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_1_4']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_1_4">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_1_4'].',\''.$kyw.'\',\'1_4\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
					
				// 5 - 14 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_5_14">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_5_14'].',\''.$kyw.'\',\'5_14\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">5 - 14</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_5_14']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_5_14">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_5_14'].',\''.$kyw.'\',\'5_14\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
					
				// 15 - 24 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_15_24">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_15_24'].',\''.$kyw.'\',\'15_24\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">15 - 24</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_15_24']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_15_24">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_15_24'].',\''.$kyw.'\',\'15_24\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
				
				// 25 - 44 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_25_44">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_25_44'].',\''.$kyw.'\',\'25_44\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">25 - 44</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_25_44']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_25_44">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_25_44'].',\''.$kyw.'\',\'25_44\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
					
				// 45 - 65 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_45_65">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_45_65'].',\''.$kyw.'\',\'45_65\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center">45 - 65</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_45_65']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_45_65">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_45_65'].',\''.$kyw.'\',\'45_65\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
				
				// > 65 tahun
				$add_data = '';
				#if($is_inp=='t') $add_data = '<td align="right"><span class="cls_los_65">&nbsp;</span><span class="clsimg" onclick="los('.$rs->fields['umur_65'].',\''.$kyw.'\',\'65\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td>';
				
				$data .= '
					<tr class="npoint">
						<td align="center"> > 65</td>
						<td align="right">'.$this->format_money($base,$rs->fields['umur_65']).'</td>
						'.$add_data.'
						<!--td align="right"><span class="cls_cost_65">&nbsp;</span><span class="clsimg" onclick="cost('.$rs->fields['umur_65'].',\''.$kyw.'\',\'65\',\''.$is_inp.'\');"><img src="images/search-small.png"></span></td-->
					</tr>';
				
				$rs->moveNext();
			}
			
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_total($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$is_inp = $this->get_var('is_inp');
		
		$sql = "select count(a.icdid) as jml
				from patient_icd a, regpatient b, person c, icd10 d
				where a.regpid=b.regpid and b.pid=c.pid and a.icdid=d.icdid
					AND date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND d.kode='{$kyw}'";
		$rs = $base->dbQuery($sql);		
		$jml = $rs->fields['jml'];
		
		$sql = "select sum(case when e.bphid=7 then 1 else 0 end) as los, sum(e.amount+e.potongan) as cost
				from patient_icd a
					join regpatient b on a.regpid=b.regpid
					join person c on b.pid=c.pid
					join icd10 d on a.icdid=d.icdid
					left join bill_patient_row e on e.regpid=b.regpid
				where date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND d.kode='{$kyw}'";
		$rs = $base->dbQuery($sql);		
		$los = $rs->fields['los'];
		$tot_los = round($los/$jml,2);
		$cost = $rs->fields['cost'];
		$tot_cost = $this->format_money($base, $cost/$jml);
		
		/*$data = "";
		if($is_inp=='t') 
			$data = '<div class="span">Total AVG Lama Rawat : <span>'.$tot_los.'</span></div>';
		$data .= '<div class="span">Total AVG Biaya : <span>'.$tot_cost.'</span></div>';*/
		
		$dtJSON['row'] = $data;
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_los($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$jml_discharge = $this->get_var('jml_dis');
		$umur = $this->get_var('um');
		$is_inp = $this->get_var('is_inp');
		
		switch($umur) {
			case '0_28' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('month', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('days', age(b.discharge_date, c.date_birth)) < 29"; 
				break;
			case '29_1' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('days', age(b.discharge_date, c.date_birth)) > 28"; 
				break;
			case '1_4' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 1
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 4"; 
				break;
			case '5_14' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 5
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 14"; 
				break;
			case '15_24' :
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 15
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 24"; 
				break;
			case '25_44' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 25
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 44"; 
				break;
			case '45_65' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 45
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 65"; 
				break;
			case '65' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) > 65"; 
				break;
		}
		
		$sql = "select count(e.numcount) as jml_lama_rawat
				from patient_icd a
					join regpatient b on a.regpid=b.regpid
					join person c on b.pid=c.pid
					join icd10 d on a.icdid=d.icdid
					left join bill_patient_row e on e.regpid=b.regpid and e.bphid=7
				where
					date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND d.kode='{$kyw}'
					{$addsql}";
		$rs = $base->dbQuery($sql);
		
		$data = ($jml_discharge) ? ($rs->fields['jml_lama_rawat'] / $jml_discharge) : 0;
		
		$dtJSON['row'] = round($data,2) . ' hari';
        die(json_encode($dtJSON));
	}
	
	function sub_generate_cost($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$jml_discharge = $this->get_var('jml_dis');
		$umur = $this->get_var('um');		
		$is_inp = $this->get_var('is_inp');
		
		switch($umur) {
			case '0_28' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('month', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('days', age(b.discharge_date, c.date_birth)) < 29"; 
				break;
			case '29_1' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) < 1
						  AND DATE_PART('days', age(b.discharge_date, c.date_birth)) > 28"; 
				break;
			case '1_4' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 1
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 4"; 
				break;
			case '5_14' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 5
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 14"; 
				break;
			case '15_24' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 15
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 24"; 
				break;
			case '25_44' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 25
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 44"; 
				break;
			case '45_65' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) >= 45
						  AND DATE_PART('year', age(b.discharge_date, c.date_birth)) <= 65"; 
				break;
			case '65' : 
				$addsql = " AND DATE_PART('year', age(b.discharge_date, c.date_birth)) > 65"; 
				break;
		}
		
		$sql = "select sum(e.amount+e.potongan) as jml_cost
				from patient_icd a
					join regpatient b on a.regpid=b.regpid
					join person c on b.pid=c.pid
					join icd10 d on a.icdid=d.icdid
					left join bill_patient_row e on e.regpid=b.regpid 
				where
					date_part('MONTH', a.create_time) >= '{$m1}'
					AND date_part('MONTH', a.create_time) <= '{$m2}'
					AND date_part('YEAR', a.create_time) = '{$y}'
					AND b.is_discharged='t' AND b.is_inpatient='{$is_inp}'
					AND d.kode='{$kyw}'
					{$addsql}";
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbQuery($sql);
		
		$data = ($jml_discharge) ? ($rs->fields['jml_cost'] / $jml_discharge) : 0;
		
		$dtJSON['row'] = 'Rp. '.$this->format_money($base, $data);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_trend($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$is_inp = $this->get_var('is_inp');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_trend($base,$kyw,$cb,$m1,$m2,$y,$is_inp));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}
	
	function _get_data_trend($base,$kyw,$cb,$m1,$m2,$y,$is_inp)/*{{{*/
	{
		if($cb=='ICD 10')
			$strSQL = "select count(b.pid) as jml, to_char(a.create_time,'mm yyyy') as bln
						from patient_icd a, regpatient b, icd10 c
						where a.regpid=b.regpid AND a.icdid=c.icdid
								AND date_part('MONTH', a.create_time) >= '{$m1}'
								AND date_part('MONTH', a.create_time) <= '{$m2}'
								AND date_part('YEAR', a.create_time) = '{$y}'
								AND c.kode='{$kyw}' AND b.is_inpatient='{$is_inp}'
						group by to_char(a.create_time,'mm yyyy')";
		else
			$strSQL = "select count(b.pid) as jml, to_char(a.create_time,'mm yyyy') as bln
						from patient_icd a, regpatient b, icd10 c, icd_diagnosa d
						where a.regpid=b.regpid AND a.icdid=c.icdid and c.icddid= d.icddid
								AND date_part('MONTH', a.create_time) >= '{$m1}'
								AND date_part('MONTH', a.create_time) <= '{$m2}'
								AND date_part('YEAR', a.create_time) = '{$y}'
								AND d.no_dtd='{$kyw}' AND b.is_inpatient='{$is_inp}'
						group by to_char(a.create_time,'mm yyyy')";
		//echo '<pre>'.$strSQL.'</pre>';
        $rs = $base->dbquery($strSQL);
		if ($rs) {
			while (!$rs->EOF) {
				//$data[$rs->fields['bln']] = array($rs->fields['jml_umum'], $rs->fields['jml_jamin']);
				$data[$rs->fields['bln']] = $rs->fields['jml'];
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$strXML = "<chart caption='Trend Jumlah Kasus' xAxisName='Bulan (".$y.")' yAxisName='Jml Pasien' formatNumberScale='0' showBorder='1'>";
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}
	
	function sub_generate_gender($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$is_inp = $this->get_var('is_inp');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_gender($base,$kyw,$cb,$m1,$m2,$y,$is_inp));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}
	
	function _get_data_gender($base,$kyw,$cb,$m1,$m2,$y,$is_inp)/*{{{*/
	{
		if($cb=='ICD 10')
			$strSQL = "select count(b.pid) as jml, (case when d.sex = 'm' then 'Laki-laki' else 'Wanita' end) as gender
						from patient_icd a, regpatient b, icd10 c, person d
						where a.regpid=b.regpid AND a.icdid=c.icdid AND b.pid=d.pid
								AND date_part('MONTH', a.create_time) >= '{$m1}'
								AND date_part('MONTH', a.create_time) <= '{$m2}'
								AND date_part('YEAR', a.create_time) = '{$y}'
								AND c.kode='{$kyw}' AND b.is_inpatient='{$is_inp}'
						group by d.sex, (case when d.sex = 'm' then 'Laki-laki' else '' end)";
		else
			$strSQL = "select count(b.pid) as jml, (case when d.sex = 'm' then 'Laki-laki' else 'Wanita' end) as gender
						from patient_icd a, regpatient b, icd10 c, person d, icd_diagnosa e
						where a.regpid=b.regpid AND a.icdid=c.icdid AND b.pid=d.pid and c.icddid= d.icddid
								AND date_part('MONTH', a.create_time) >= '{$m1}'
								AND date_part('MONTH', a.create_time) <= '{$m2}'
								AND date_part('YEAR', a.create_time) = '{$y}'
								AND c.kode='{$kyw}' AND b.is_inpatient='{$is_inp}'
						group by d.sex, (case when d.sex = 'm' then 'Laki-laki' else '' end)";
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Perbandingan Berdasarkan Jenis Kelamin' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
				$strXML .= "<set label='".$rs->fields['gender']."' value='".$rs->fields['jml']."' />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
		return $strXML;
	}
	
	function sub_generate_discharge($base)/*{{{*/
	{
		$kyw = $this->get_var('kyw');
		$cb = $this->get_var('cb');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$is_inp = $this->get_var('is_inp');
		
		$xml_chart1 = str_replace("\\", "", $this->_get_data_discharge($base,$kyw,$cb,$m1,$m2,$y,$is_inp));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}
	
	function _get_data_discharge($base,$kyw,$cb,$m1,$m2,$y,$is_inp)/*{{{*/
	{
		$strSQL = "select sum(x.jml) as jml, x.discharge
					from (
					select count(b.regpid) as jml, 
						(case when b.reg_status is null or b.reg_status = '' then 'normal' 
						 else b.reg_status end) as discharge
					from patient_icd a, regpatient b, icd10 c
					where a.regpid=b.regpid AND a.icdid=c.icdid
						AND date_part('MONTH', a.create_time) >= '{$m1}'
						AND date_part('MONTH', a.create_time) <= '{$m2}'
						AND date_part('YEAR', a.create_time) = '{$y}'
						AND c.kode='{$kyw}' AND b.is_inpatient='{$is_inp}'
					group by b.reg_status) x
					group by x.discharge";
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Status Pasien Pulang' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1'  showBorder='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
				if ($rs->fields['discharge']=='pulang_paksa') $alasan="Pulang paksa";
				elseif ($rs->fields['discharge']=='sembuh') $alasan="Sembuh";
				elseif ($rs->fields['discharge']=='belum_sembuh') $alasan="Belum Sembuh";
				elseif ($rs->fields['discharge']=='rujuk') $alasan="Dirujuk";
				elseif ($rs->fields['discharge']=='dead') $alasan="Meninggal";
				elseif ($rs->fields['discharge']=='permintaan_sendiri') $alasan="Atas Permintaan Sendiri";
				elseif ($rs->fields['discharge']=='tidak_tahu') $alasan="Tidak Tahu";
				else  $alasan="Boleh pulang";
				
				$strXML .= "<set label='".$alasan."' value='".$rs->fields['jml']."' />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
		return $strXML;
	}
	
}
?>
