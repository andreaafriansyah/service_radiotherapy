<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class dash_perusahaan extends dash_
{
	var $tpl      = "";
	var $modname  = "Data Perusahaan";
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

	
	function grafik_pendapatan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("grafik_pendapatan : base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("grafik_pendapatan : no submenu '$submenu' function");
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
        else return $this->sub_dash_perusahaan($base);
    }/*}}}*/

	function sub_dash_perusahaan($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_perusahaan.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => $base->getLang('Laporan Kunjungan dan Transaksi Pasien Perusahaan'),
		'Jumlah Kunjungan' => $base->getLang('10 Terbesar Berdasarkan Jumlah Kunjungan'),
		'Jumlah Transaksi' => $base->getLang('10 Terbesar Berdasarkan Nilai Transaksi'),
		'No'			=> $base->getLang('No'),
		'Perusahaan'	=> $base->getLang('Perusahaan'),
		'Jumlah'		=> $base->getLang('Jumlah'),
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'YEAR'			 => date('Y'),
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_generate_chart1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$xml_chart1 = str_replace("\\", "", $this->_get_data($base,$m1,$m2,$y));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_total_transaksi($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$sql="SELECT  
					SUM(CASE WHEN a.gttid = 4 THEN b.debet - b.credit ELSE 0 END) as tot_tagihan,
					SUM(CASE WHEN a.gttid = 15 THEN b.credit - b.debet ELSE 0 END) as byr_pasien,
					SUM(CASE WHEN a.gttid = 21 THEN b.credit - b.debet ELSE 0 END) as byr_penjamin
              FROM gl_trans a
              JOIN gl_transdetail b ON a.gltid = b.gltid
              WHERE 1=1 AND b.coaid = 4313 AND a.is_posted='t'
					AND date_part('MONTH', a.trans_date) >= '{$m1}'
					AND date_part('MONTH', a.trans_date) <= '{$m2}'
					AND date_part('YEAR', a.trans_date) = '{$y}'";
					//echo $sql;
		//$rs = $base->dbQuery($sql);
		$rs = $base->db->CacheExecute($this->second_cached, $sql);
		
		if($rs->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $data = "";
		  $no = 1;
		  while(!$rs->EOF) {
		  	$total_trans = $rs->fields['tot_tagihan']-$rs->fields['byr_pasien'];
			$data[] = $this->format_money($base,($total_trans/1000000)).' juta';
			//$data[] = $this->format_money($base,($rs->fields['byr_penjamin']/1000000)).' juta';
			//$data[] = $this->format_money($base,(($total_trans-$rs->fields['byr_penjamin'])/1000000)).' juta';
			$rs->moveNext();
		  }
		}

	$sql_piutang ="SELECT  
					SUM(CASE WHEN a.gttid = 4 THEN b.debet - b.credit ELSE 0 END) as tot_tagihan,
					SUM(CASE WHEN a.gttid = 15 THEN b.credit - b.debet ELSE 0 END) as byr_pasien,
					SUM(CASE WHEN a.gttid = 21 THEN b.credit - b.debet ELSE 0 END) as byr_penjamin
		              FROM gl_trans a
              JOIN gl_transdetail b ON a.gltid = b.gltid
              JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY' LIMIT 1) c ON b.coaid=c.coaid
              WHERE 1=1 AND DATE(a.trans_date) <= NOW() AND a.is_posted='t'";
	//$rs_piutang = $base->dbQuery($sql_piutang);
	$rs_piutang = $base->db->CacheExecute($this->second_cached,$sql_piutang);
		
		if($rs_piutang->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $no = 1;
		  while(!$rs_piutang->EOF) {
		  	$saldo_piutang = $rs_piutang->fields['tot_tagihan']-$rs_piutang->fields['byr_pasien']-$rs_piutang->fields['byr_penjamin'];
      //$data[] = $this->format_money($base,$rs_piutang->fields['']
      if ($saldo_piutang <> 0) $saldo_piutang = $saldo_piutang/1000000;

			$data[3] = $this->format_money($base,$saldo_piutang).' juta';
			$rs_piutang->moveNext();
		  }
		}
      $sql = "SELECT SUM(b.debet-b.credit) AS belum_ditagih
        FROM gl_trans a LEFT JOIN (SELECT DISTINCT bpid FROM gl_ar_ap_jo) d ON (d.bpid=a.reff_id), gl_transdetail b
        JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY' LIMIT 1) c ON b.coaid=c.coaid
        WHERE a.gltid=b.gltid AND a.is_posted='t' AND a.gttid=4 AND d.bpid IS NULL
        AND DATE(a.trans_date) <= DATE(NOW())";
      $data[1] = $base->dbGetOne($sql);
      if ($data[1] <> 0) $data[1] = round($data[1]/1000000);
      $data[2] = $this->format_money($base,round($saldo_piutang - $data[1])) . ' juta';
      //formatting
      $data[1] = $this->format_money($base,$data[1]). ' juta';
	
		$dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
	
	function sub_total_transaksi_perusahaan($base)/*{{{*/
	{
    	$kyw = $this->get_var('kyw',0);
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
    $ifirm_id = $this->get_var('ifirm_id');
		$sql="
		SELECT 
							(SUM(CASE WHEN aa.gttid = 4 THEN aa.debet - aa.credit ELSE 0 END)- SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END)) as total_transaksi,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE 1=1
                    AND date_part('MONTH', aa.trans_date) >= '{$m1}'
					AND date_part('MONTH', aa.trans_date) <= '{$m2}'
					AND date_part('YEAR', aa.trans_date) = '{$y}'
                    AND b.ifirm_id = {$kyw}
		";
					//echo $sql;
		//$rs = $base->dbQuery($sql);
		$rs = $base->db->CacheExecute($this->second_cached,$sql);
		
		if($rs->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $data = "";
		  $no = 1;
		  while(!$rs->EOF) {
			$data[] = '
			 <h1>Periode Bulan : '.$m1.' s/d '.$m2.' '.$y.'</h1>
            	<div id="div_total">
                <div class="span" >Jumlah Transaksi  : <span>'.$this->format_money($base,($rs->fields['total_transaksi'])/1000000).' juta</span></div>
                </div>
			';
			$rs->moveNext();
		  }
		}

	$sql_piutang ="SELECT 
							SUM(CASE WHEN aa.gttid = 4 THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE 1=1
                    AND b.ifirm_id = {$kyw} AND DATE(aa.trans_date) <= NOW()";
	//$rs_piutang = $base->dbQuery($sql_piutang);
	$rs_piutang = $base->db->CacheExecute($this->second_cached,$sql_piutang);

      $sql = "SELECT SUM(b.debet-b.credit) AS belum_ditagih
        FROM gl_trans a LEFT JOIN (SELECT DISTINCT bpid FROM gl_ar_ap_jo) d ON (d.bpid=a.reff_id)
        JOIN regpatient e ON (e.regpid=a.regpid), gl_transdetail b
        JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY' LIMIT 1) c ON b.coaid=c.coaid
        WHERE a.gltid=b.gltid AND a.is_posted='t' AND a.gttid=4 AND d.bpid IS NULL
        AND DATE(a.trans_date) <= DATE(NOW()) AND e.ifirm_id=".intval($kyw);
      $belum_ditagih = $base->dbGetOne($sql);
      if ($belum_ditagih <> 0) $belum_ditagih = $belum_ditagih/1000000;
		  $saldo = ($rs_piutang->fields['tot_tagihan']-$rs_piutang->fields['byr_pasien']-$rs_piutang->fields['byr_penjamin'])/1000000;
      $belum_lunas =  ($saldo - $belum_ditagih);

		
		if($rs_piutang->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $no = 1;
		  while(!$rs_piutang->EOF) {
		  $saldo_piutang = $rs_piutang->fields['tot_tagihan']-$rs_piutang->fields['byr_pasien']-$rs_piutang->fields['byr_penjamin'];
			$data[] = 
			'<h1>Total Outstanding A/R '.date('Y').'</h1>
    			<div id="div_total2">
            	<div class="span">Jumlah Belum Dibuat Tagihan  : <span>'.$this->format_money($base,round($belum_ditagih)).' juta</span></div>
            	<div class="span">Jumlah Tagihan Belum Lunas  : <span>'.$this->format_money($base,round($belum_lunas)).' juta</span></div>

            	<div class="span">Total Sisa Piutang  : <span>'.$this->format_money($base,($saldo_piutang/1000000)).' juta</span></div>
     		    </div>';
			//$this->format_money($base,($rs_piutang->fields['saldo']/1000000)).' juta';
			$rs_piutang->moveNext();
		  }
		}
	
		$dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
	
	function sub_generate_data1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		
		$sql = "select count(a.regpid) as jml, a.ifirm_id, b.ifirm_name
				from regpatient a
					join insurance_firm b on b.ifirm_id=a.ifirm_id
				where date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}'
					  AND a.ifirm_id IS NOT NULL
					  AND a.pid > 0
				GROUP BY a.ifirm_id, b.ifirm_name
				ORDER BY count(a.regpid) desc LIMIT 10";
		//echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="3">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$ifirmid = "";
			while(!$rs->EOF) {
				$data .= '
					<tr onclick="click_tampil(\''.$rs->fields['ifirm_id'].'\', \''.$rs->fields['ifirm_name'].'\');">
						<td>'.($no++).'</td>
						<td>'.$rs->fields['ifirm_name'].'</td>
						<td align="right">'.$rs->fields['jml'].'</td>
					</tr>';
				$ifirmid .= $rs->fields['ifirm_id'].",";
				
				$rs->moveNext();
			}
			/*
			$ifirmid = trim($ifirmid,',');			
			$sql = "select count(a.regpid) as jml, 'Other' as ifirm_name
				from regpatient a
					join insurance_firm b on b.ifirm_id=a.ifirm_id
				where date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}'
					  AND a.ifirm_id IS NOT NULL
					  AND a.pid > 0
					  AND a.ifirm_id  NOT IN ($ifirmid)";
			$rs = $base->dbQuery($sql);
			
			$data .= '
					<tr>
						<td>'.($no++).'</td>
						<td>'.$rs->fields['ifirm_name'].'</td>
						<td align="right">'.$rs->fields['jml'].'</td>
					</tr>';
			
			*/
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_data2($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		/*
		$sql = "select 
					sum(c.potongan) as jml, 
					a.ifirm_id, b.ifirm_name
				from regpatient a
					join insurance_firm b on b.ifirm_id=a.ifirm_id
					join bill_patient_row c on c.regpid=a.regpid 
				where date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}'
					  AND a.ifirm_id IS NOT NULL
					  AND a.pid > 0
				GROUP BY a.ifirm_id, b.ifirm_name
				ORDER BY sum(c.potongan) desc LIMIT 10";
				*/
		$sql = "SELECT * FROM 
(
SELECT c.ifirm_id,c.ifirm_name,
							(SUM(CASE WHEN aa.gttid = 4 THEN aa.debet - aa.credit ELSE 0 END)- SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END)) as tot_tagihan
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE 1=1 AND b.coaid = 4313) aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
                           join insurance_firm c on b.ifirm_id=c.ifirm_id
					WHERE 1=1
                    AND date_part('MONTH', aa.trans_date) >= '{$m1}'
					AND date_part('MONTH', aa.trans_date) <= '{$m2}'
					AND date_part('YEAR', aa.trans_date) = '{$y}'
                    GROUP BY c.ifirm_id, c.ifirm_name
)xy
ORDER BY xy.tot_tagihan desc LIMIT 10";

		//$rs = $base->dbQuery($sql);
    $rs = $base->db->CacheExecute($this->second_cached, $sql);

		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="3">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$ifirmid = "";
			while(!$rs->EOF) {
				$data .= '
					 <tr onclick="click_tampil(\''.$rs->fields['ifirm_id'].'\', \''.$rs->fields['ifirm_name'].'\');">
						<td>'.($no++).'</td>
						<td>'.$rs->fields['ifirm_name'].'</td>
						<td align="right">'.$this->format_money($base, $rs->fields['tot_tagihan']).'</td>
					</tr>';
				$ifirmid .= $rs->fields['ifirm_id'].",";
				
				$rs->moveNext();
			}
			/*
			$ifirmid = trim($ifirmid,',');			
			$sql = "select sum(case when c.is_fix IS NOT NULL then c.potongan else c.amount end) as jml, 'Other' as ifirm_name
				from regpatient a
					join insurance_firm b on b.ifirm_id=a.ifirm_id
					join bill_patient_row c on c.regpid=a.regpid 
				where date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}'
					  AND a.ifirm_id IS NOT NULL
					  AND a.pid > 0
					  AND a.ifirm_id  NOT IN ($ifirmid)";
			$rs = $base->dbQuery($sql);
			
			$data .= '
					<tr>
						<td>'.($no++).'</td>
						<td>'.$rs->fields['ifirm_name'].'</td>
						<td align="right">'.$this->format_money($base, $rs->fields['jml']).'</td>
					</tr>';			
			*/
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/

	function sub_generate_trend($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
    $kyw = $this->get_var('kyw');
    $ifirm_id = $this->get_var('ifirm_id');
    //die($ifirm_id);
		$xml_chart1 = str_replace("\\", "", $this->_get_data_trend($base,$kyw,$m1,$m2,$y));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/ 

	function _get_data($base,$m1,$m2,$y)/*{{{*/
	{
		$strSQL = "select sum(case when a.ifirm_id IS NOT NULL then 1 else 0 end) as jml, 
							to_char(a.reg_date,'mm yyyy') as bln
					from regpatient a
						left join insurance_firm b on b.ifirm_id=a.ifirm_id    
					where date_part('MONTH', a.reg_date) >= '{$m1}'
						  AND date_part('MONTH', a.reg_date) <= '{$m2}'
						  AND date_part('YEAR', a.reg_date) = '{$y}'
						  AND a.pid > 0
					group by to_char(a.reg_date,'mm yyyy')";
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
		$strXML = "<chart caption='Jumlah kunjungan pasien' xAxisName='".$y."' yAxisName='Jml Kunjungan' formatNumberScale='0' >";
		
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	function _get_data_trend($base,$kyw,$m1,$m2,$y)/*{{{*/
	{
		$strSQL = "select sum(case when a.ifirm_id IS NOT NULL then 1 else 0 end) as jml, 
							to_char(a.reg_date,'mm yyyy') as bln
					from regpatient a
						left join insurance_firm b on b.ifirm_id=a.ifirm_id    
					where
              b.ifirm_id={$kyw} AND 
              date_part('MONTH', a.reg_date) >= '{$m1}'
						  AND date_part('MONTH', a.reg_date) <= '{$m2}'
						  AND date_part('YEAR', a.reg_date) = '{$y}'
						  AND a.pid > 0
					group by to_char(a.reg_date,'mm yyyy')";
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
    $nama_penjamin = $ifirm_id;
		$strXML = "<chart caption='Trend kunjungan pasien' subcaption='".$nama_penjamin."' xAxisName='Bulan' yAxisName='Jml Kunjungan' formatNumberScale='0' >";
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

}
?>
