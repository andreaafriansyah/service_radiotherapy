<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
class dash_obat extends dash_
{
	var $tpl      = "";
	var $modname  = "Data Obat/Alkes";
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
	
	var $color = array(
	'1' => 'd64e4e',
	'2' => '4a824a',
	'3' => 'a4dec1',
	'4' => '9b50cd',
	'5' => '87a487',	
	);
	
	//berapa lama sql query di cache dlm detik
  	var $second_cached = 86400;
	var $myvalue = array();
	
	function dash_obat(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("dash_.dash_obat : base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("dash_.dash_obat : no submenu '$submenu' function");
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
        else return $this->sub_penggunaan_obat($base);
    }/*}}}*/

	function sub_penggunaan_obat($base)/*{{{*/
    {
		$maintpl = $base->_get_tpl('dash_widget.html');		
		
		$tpl = $base->_get_tpl('dash_obat.html');		
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$kategori  = $this->get_var('kategori');
		
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		// kategori obat
		$data = $this->_get_config_coaid_kel_brg($base);		
		$cbKatObat = '<select name="kategori" id="kategori">';
		$cbKatObat .= '<option value=""> - All - </option>';

		if($data['coaid'] && is_array($data['coaid'])) foreach($data['coaid'] as $k => $kat) {
			#if($kat==4308) $desc_ket = 'OBAT';
			#else $desc_ket = 'ALAT KESEHATAN';
			$desc_ket = $kat;
			
			if($kategori==$kat) $cbKatObat .= '<option value="'.$kat.'" selected="selected">'.$desc_ket.'</option>';
			else $cbKatObat .= '<option value="'.$kat.'">'.$desc_ket.'</option>';
		}
		$cbKatObat .= '</select>';
						
		$tpl->assign(array(
		'title'		 => $base->getLang('Data Pemakaian Obat/Alkes'),
		'Jumlah Stok Penjualan Terbesar' => $base->getLang('Volume Inventory Terbesar'),
		'Jumlah Harga Penjualan Terbesar' => $base->getLang('Nilai Inventory Terbesar'),
		'Top 5 Selected Item' => $base->getLang('Total Stok 5 Selected Item'),
		'Jumlah Stok Per Gudang' => $base->getLang('Jumlah Stok Per Gudang'),
		'Inventory turnover' => $base->getLang('Inventory turnover'),
		'No'		 => $base->getLang('No'),
		'Item'	 => $base->getLang('Item'),
		'Gudang' => $base->getLang('Gudang'),
		'Jumlah'	 => $base->getLang('Jumlah'),		
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,		
		'cbKatObat'	 => $cbKatObat,
		));				
		
		//$this->tpl = $tpl;
		$maintpl->assign(array(
			'top' => '',
			'low'=>  '',
		));
		
		$maintpl->Assign('mid',$tpl,'template');
		$maintpl->echoParsedPage();exit;
		
	}/*}}}*/
	
	function sub_searchLim($base)/*{{{*/
	{		
		$kyw = $this->get_var('q');		
		$sql = "select kode_brg, nama_brg from mst_barang where lower(kode_brg) like '%{$kyw}%' or lower(nama_brg) like '%{$kyw}%' order by lower(kode_brg)";			
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			echo '('.$rs->fields['kode_brg'].') '.$rs->fields['nama_brg'].'|'.$rs->fields['kode_brg'].'|'.$rs->fields['nama_brg']."\n";	
			$rs->moveNext();   
		}
		
		die();
	}/*}}}*/
	
	function sub_generate_obat($base)/*{{{*/
	{
		$tipe = $this->get_var('tp');
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$kyw = $this->get_var('kyw');
    //$base->db->debug = true;
		
		$kategori = $this->get_var('kategori');
		$data = $this->_get_config_coaid_kel_brg($base);
		if($kategori) $addsql .= " and b.kel_brg = '{$kategori}'";
		else $addsql .= " and b.kel_brg in ({$data['string_coaid']})";
		
		if($kyw) $addsql .= " and b.kode_brg = '{$kyw}'";
		if($tipe=='qty') {
			if($kyw)
				$sql = "select b.kode_brg, b.nama_brg, a.jml
						from mst_barang b
							left join (
								select a.kode_brg, sum(a.banyak) as jml
								from transaksi c, transaksi_d a
								where c.kode_trans=a.kode_trans and a.kode_brg = '{$kyw}'
										and date_part('MONTH', c.tanggal) >= '{$m1}'
										and date_part('MONTH', c.tanggal) <= '{$m2}'
										and date_part('YEAR', c.tanggal) = '{$y}'
								group by a.kode_brg        
									) a on a.kode_brg=b.kode_brg
						where b.kode_brg='{$kyw}'";
			else
				$sql = "select b.kode_brg, b.nama_brg, sum(a.banyak) as jml
						from transaksi_d a, mst_barang b, transaksi c, mst_kel_brg e
						where c.kode_trans=a.kode_trans and a.kode_brg=b.kode_brg and a.kode_brg not in ('OBT00000')
							and date_part('MONTH', c.tanggal) >= '{$m1}'
							and date_part('MONTH', c.tanggal) <= '{$m2}'
							and date_part('YEAR', c.tanggal) = '{$y}'
              				and e.kel_brg=b.kel_brg
							{$addsql}
						group by b.kode_brg, b.nama_brg
						having sum(a.banyak) > 0
						order by sum(a.banyak) desc limit 10";
		} else {
			if($kyw)
				$sql = "select b.kode_brg, b.nama_brg, a.jml
						from mst_barang b
							left join (
								select a.kode_brg, sum(d.amount+d.potongan) as jml
								from transaksi c, transaksi_d a, bill_patient_row d
								where c.kode_trans=a.kode_trans and d.bill_id=a.kode_trans_d 
										and d.bphid in (16,40) and a.kode_brg = '{$kyw}'
										and date_part('MONTH', c.tanggal) >= '{$m1}'
										and date_part('MONTH', c.tanggal) <= '{$m2}'
										and date_part('YEAR', c.tanggal) = '{$y}'
								group by a.kode_brg        
									) a on a.kode_brg=b.kode_brg
						where b.kode_brg='{$kyw}'";
			else
				$sql = "select b.kode_brg, b.nama_brg, sum(d.amount+d.potongan) as jml
						from transaksi_d a, mst_barang b, transaksi c, bill_patient_row d, mst_kel_brg e
						where c.kode_trans=a.kode_trans and a.kode_brg=b.kode_brg and a.kode_brg not in ('OBT00000') and d.bill_id=a.kode_trans_d and d.bphid in (16,40)
							and date_part('MONTH', c.tanggal) >= '{$m1}'
							and date_part('MONTH', c.tanggal) <= '{$m2}'
							and date_part('YEAR', c.tanggal) = '{$y}'
              and e.kel_brg=b.kel_brg
							{$addsql}
						group by b.kode_brg, b.nama_brg
						having sum(d.amount+d.potongan) > 0
						order by sum(d.amount+d.potongan) desc limit 10";
		}
		//echo '<pre>'.$sql.'</pre>';
		//$rs = $base->dbQuery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		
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
					<tr onclick="iteminfo(\''.$rs->fields['kode_brg'].'\');">
						<td>'.($no++).'</td>
						<td>'.$rs->fields['nama_brg'].'</td>
						<td align="right">'.$this->format_money($base,$rs->fields['jml']).'</td>
					</tr>';
				
				$rs->moveNext();
			}			
			
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_total($base)/*{{{*/
	{
		$kategori = $this->get_var('kategori');
		$data = $this->_get_config_coaid_kel_brg($base);
		if($kategori) $addsql = " where b.kel_brg = '{$kategori}'";
		else $addsql = " where b.kel_brg in ({$data['string_coaid']})";
		
		$sql = "select sum(a.debet-a.credit) as jml
				from gl_transdetail a
					join 
                    	(select b.coa_inv
                         from mst_kel_brg b
                         {$addsql}
                         group by b.coa_inv) b on a.coaid=b.coa_inv
				where a.reff_date is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
                        and a.kode_brg is not null";
		//echo '<pre>'.$sql.'</pre>';
		//$rs = $base->dbQuery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '0';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$kode = "";
			while(!$rs->EOF) {
				$data = $this->format_money($base,$rs->fields['jml']/1000000)." Juta";
				
				$rs->moveNext();
			}			
			
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_ito($base)/*{{{*/
	{		
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$kd_brg = $this->get_var('kd_brg');

		$xml_chart1 = str_replace("\\", "", $this->_get_data_ito($base,$m1,$m2,$y,$kd_brg));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1[0],
		'avg_day_to_sell_inv_value' => $xml_chart1[1],
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_total_sold_quantity($base)/*{{{*/
	{		
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		
		$total_sold_quantity = $this->_get_data_total_sold_quantity($base,$m1,$m2,$y);
		
		$dtJSON = array(
			'tsq1' => $total_sold_quantity[1],
			'tsq2' => $total_sold_quantity[2],
			'tsq3' => $total_sold_quantity[3],
			'tsq4' => $total_sold_quantity[4],
			'tsq5' => $total_sold_quantity[5],
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_selected_item($base)/*{{{*/
	{		
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$kode_brg = $this->get_var('kode_brg');
		
		$xml_chart = str_replace("\\", "", $this->_get_data_selected_item($base,$m1,$m2,$y,$kode_brg));		
		$total_sold_quantity = $this->_get_data_total_sold_quantity_item($base,$m1,$m2,$y,$kode_brg);		
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
			'chart1' => $xml_chart[1]['xml'],
		);
		$dtJSON[] = array(
			'tsq1' => $total_sold_quantity[1],
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_top_five_selected_item_v2($base)/*{{{*/
	{		
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		
		$xml_chart = str_replace("\\", "", $this->_get_data_top_five_selected_item_v2($base,$m1,$m2,$y));
		$total_sold_quantity = $this->_get_data_total_sold_quantity($base,$m1,$m2,$y);		
    if ($xml_chart == '') $xml_chart = array();
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
			'chart1' => $xml_chart[1]['xml'],
			'chart2' => $xml_chart[2]['xml'],
			'chart3' => $xml_chart[3]['xml'],
			'chart4' => $xml_chart[4]['xml'],
			'chart5' => $xml_chart[5]['xml'],
		);
		$dtJSON[] = array(
			'tsq1' => $total_sold_quantity[1],
			'tsq2' => $total_sold_quantity[2],
			'tsq3' => $total_sold_quantity[3],
			'tsq4' => $total_sold_quantity[4],
			'tsq5' => $total_sold_quantity[5],
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_top_five_selected_item($base)/*{{{*/
	{		
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$no = $this->get_var('no');
		$kode_brg = $this->get_var('kode_brg');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_top_five_selected_item($base,$m1,$m2,$y,$no,$kode_brg));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}
	
	function sub_generate_gudang($base)/*{{{*/
	{
		$kode_brg = $this->get_var('kode_brg');		
		$sql_old = "select d.otoritas_d, SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) AS stok 
				from gl_transdetail a					
					JOIN mst_barang b ON b.kode_brg=a.kode_brg
					LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)					
					JOIN mst_otoritas_d d ON d.kode_otoritas_d=a.kode_gk
				where a.reff_date is not null and a.vol is not null and a.vol <> 0 
					and a.kode_gk is not null and a.kode_satuan is not null
					and a.kode_brg is not null and a.gttid IS NOT NULL
					and a.kode_brg='{$kode_brg}'
				group by d.otoritas_d
				having SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) > 0";

		$sql = "select d.otoritas_d, SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) AS stok 
				from inventory_daily a					
					JOIN mst_barang b ON b.kode_brg=a.kode_brg
					LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)					
					JOIN mst_otoritas_d d ON d.kode_otoritas_d=a.kode_gk
				where a.reff_date is not null and a.vol is not null and a.vol <> 0 
					and a.kode_gk is not null and a.kode_satuan is not null
					and a.kode_brg is not null and a.gttid IS NOT NULL
					and a.kode_brg='{$kode_brg}'
				group by d.otoritas_d
				having SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) > 0";

		//$this->myprint_r($sql);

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
					<tr>
						<td>'.$rs->fields['otoritas_d'].'</td>
						<td align="right">'.$this->format_money($base,$rs->fields['stok']).'</td>
					</tr>';
				
				$rs->moveNext();
			}			
			
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}
	
	function _get_data_total_sold_quantity($base,$m1,$m2,$y)/*{{{*/
	{
		$data = $this->_get_config_top_five_item_selected($base);		
		$sql = "select a.kode_brg, coalesce(b.jml,0) as jml
				from mst_barang a
					 left join (
							select y.kode_brg, sum(y.banyak) as jml
							from transaksi x, transaksi_d y
							where x.kode_trans=y.kode_trans 
								and y.kode_brg in ({$data['string_kode_brg']})
								and date_part('MONTH', x.tanggal) >= '{$m1}'
								and date_part('MONTH', x.tanggal) <= '{$m2}'
								and date_part('YEAR', x.tanggal) = '{$y}'
							group by y.kode_brg
								) b on a.kode_brg=b.kode_brg 
				where a.kode_brg in ({$data['string_kode_brg']})
				order by a.kode_brg
				  ";
		//echo '<pre>'.$sql.'</pre>';die();
		//$rs = $base->dbQuery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		$no_array = 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			$data_tsq[$no_array] = $this->format_money($base, $rs->fields['jml']);			
			$no_array++;
			$rs->moveNext();
		}
		
		return $data_tsq;
	}
	
	function _get_data_top_five_selected_item_v2($base,$m1,$m2,$y)/*{{{*/
	{
		$data = $this->_get_config_top_five_item_selected($base);
		/*
		$qtySQL = "select sum(a.banyak) as jml
					from transaksi_d a, mst_barang b, transaksi c
					where c.kode_trans=a.kode_trans and a.kode_brg=b.kode_brg and a.kode_brg in ({$data['string_kode_brg']})
						and date_part('MONTH', c.tanggal) >= '{$m1}'
						and date_part('MONTH', c.tanggal) <= '{$m2}'
						and date_part('YEAR', c.tanggal) = '{$y}'
				  ";
		$total_sold_quantity = $base->dbGetOne($qtySQL);
		$total_sold_quantity = $this->format_money($base, $total_sold_quantity);
		
		
		$strSQL = "select b.kode_brg, b.nama_brg, SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) AS stok 
				from gl_transdetail a					
					JOIN mst_barang b ON b.kode_brg=a.kode_brg
                	LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)					
				where a.reff_date is not null and a.vol is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
                        and a.kode_brg is not null and a.gttid IS NOT NULL
                        and a.kode_brg in ({$data['string_kode_brg']})
				group by b.kode_brg, b.nama_brg";
		*/
		$strSQL_old = "select  a.kode_brg, a.nama_brg, coalesce(b.stok,0) as stok
					from mst_barang a
						 left join (
								select x.kode_brg, SUM(CASE WHEN date(x.reff_date) <= date(now()) THEN 0 ELSE (x.vol*y.isikecil) END) AS stok
								from gl_transdetail x
									join barang_satuan y ON (x.kode_brg=y.kode_brg AND x.kode_satuan=y.kode_satuan)                
								where x.reff_date is not null and x.vol is not null and x.vol <> 0 
									and x.kode_gk is not null and x.kode_satuan is not null
									and x.kode_brg is not null and x.gttid IS NOT NULL
									and x.kode_brg in ({$data['string_kode_brg']})
								group by x.kode_brg
									) b on a.kode_brg=b.kode_brg 
					where a.kode_brg in ({$data['string_kode_brg']})
					order by a.kode_brg";

		$strSQL = "select  a.kode_brg, a.nama_brg, coalesce(b.stok,0) as stok
					from mst_barang a
						 left join (
								select x.kode_brg, SUM(CASE WHEN date(x.reff_date) <= date(now()) THEN 0 ELSE (x.vol*y.isikecil) END) AS stok
								from inventory_daily x
									join barang_satuan y ON (x.kode_brg=y.kode_brg AND x.kode_satuan=y.kode_satuan)                
								where x.reff_date is not null and x.vol is not null and x.vol <> 0 
									and x.kode_gk is not null and x.kode_satuan is not null
									and x.kode_brg is not null and x.gttid IS NOT NULL
									and x.kode_brg in ({$data['string_kode_brg']})
								group by x.kode_brg
									) b on a.kode_brg=b.kode_brg 
					where a.kode_brg in ({$data['string_kode_brg']})
					order by a.kode_brg";

		//echo '<pre>'.$strSQL.'</pre>';die();
        //$rs = $base->dbQuery($strSQL);
		$rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		$no_array = 1;
		if (!$rs->EOF) 
		{
			while(!$rs->EOF) 
			{
				$strXML[$no_array]['kode_brg'] = $rs->fields['kode_brg'];
				$strXML[$no_array]['xml'] = '<chart cylOriginX="10" cylOriginY="115" cylHeight="90" palette="1" lowerLimit="0" upperLimit="200" numberSuffix=" Unit(s)." bgColor="FFFFFF" cylFillColor="'.rand(0, 999999).'">
							<!--chart manageResize="1" bgColor="F1F1FD" lowerLimit="0" upperLimit="5000" showTickMarks="0" numberSuffix=" Ltrs" tickValueDistance="20" decmials="0" tickMarkDecmials="0" cylFillColor="996633" cylRadius="45" showValue="0"-->
							<value>'.$rs->fields['stok'].'</value>
							<annotations>
								<annotationGroup x="10" y="150" scaleText="10">
									<annotation type="text" label="'.$rs->fields['nama_brg'].'" font="Verdana" x="0" y="5" align="left" vAlign="bottom" fontcolor="333333" fontSize="10" isBold="1"/>
									<!--annotation type="text" label="Total Sold Quantity : '.$total_sold_quantity.'" font="Verdana" x="0" y="20" align="left" vAlign="bottom" fontcolor="333333" fontSize="10"/>
									<annotation type="text" label="3650" font="Verdana" x="0" y="35" align="left" vAlign="bottom" fontcolor="333333" fontSize="10" isbold="1"/-->
								</annotationGroup>
							</annotations>
							</chart>';
				
				$no_array++;			
				$rs->moveNext();
			}
		}
	    
		return $strXML;
	}
	
	function _get_data_total_sold_quantity_item($base,$m1,$m2,$y,$kode_brg)
	{
		$sql = "select a.kode_brg, coalesce(b.jml,0) as jml
				from mst_barang a
					 left join (
							select y.kode_brg, sum(y.banyak) as jml
							from transaksi x, transaksi_d y
							where x.kode_trans=y.kode_trans 
								and y.kode_brg = '{$kode_brg}'
								and date_part('MONTH', x.tanggal) >= '{$m1}'
								and date_part('MONTH', x.tanggal) <= '{$m2}'
								and date_part('YEAR', x.tanggal) = '{$y}'
							group by y.kode_brg
								) b on a.kode_brg=b.kode_brg 
				where a.kode_brg = '{$kode_brg}'
				order by a.kode_brg
				  ";
		//echo '<pre>'.$sql.'</pre>';die();
		//$rs = $base->dbQuery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		$no_array = 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			$data_tsq[$no_array] = $this->format_money($base, $rs->fields['jml']);			
			$no_array++;
			$rs->moveNext();
		}
		
		return $data_tsq;
	}
	
	function _get_data_selected_item($base,$m1,$m2,$y,$kode_brg)
	{		
		$strSQL = "select  a.kode_brg, a.nama_brg, coalesce(b.stok,0) as stok
					from mst_barang a
						 left join (
								select x.kode_brg, SUM(CASE WHEN date(x.reff_date) <= date(now()) THEN 0 ELSE (x.vol*y.isikecil) END) AS stok
								from gl_transdetail x
									join barang_satuan y ON (x.kode_brg=y.kode_brg AND x.kode_satuan=y.kode_satuan)                
								where x.reff_date is not null and x.vol is not null and x.vol <> 0 
									and x.kode_gk is not null and x.kode_satuan is not null
									and x.kode_brg is not null and x.gttid IS NOT NULL
									and x.kode_brg = '{$kode_brg}'
								group by x.kode_brg
									) b on a.kode_brg=b.kode_brg 
					where a.kode_brg = '{$kode_brg}'
					order by a.kode_brg";
		//echo '<pre>'.$strSQL.'</pre>';die();
        //$rs = $base->dbQuery($strSQL);
		$rs = @$base->db->CacheExecute($this->second_cached,$strSQL);
		$no_array = 1;
		if (!$rs->EOF) 
		{
			while(!$rs->EOF) 
			{
				$strXML[$no_array]['kode_brg'] = $rs->fields['kode_brg'];
				$strXML[$no_array]['xml'] = '<chart cylOriginX="10" cylOriginY="115" cylHeight="90" palette="1" lowerLimit="0" upperLimit="200" numberSuffix=" Unit(s)." bgColor="FFFFFF" cylFillColor="'.rand(0, 999999).'">
							<value>'.$rs->fields['stok'].'</value>
							<annotations>
								<annotationGroup x="10" y="150" scaleText="10">
									<annotation type="text" label="'.$rs->fields['nama_brg'].'" font="Verdana" x="0" y="5" align="left" vAlign="bottom" fontcolor="333333" fontSize="10" isBold="1"/>
								</annotationGroup>
							</annotations>
							</chart>';
				
				$no_array++;			
				$rs->moveNext();
			}
		}
	    
		return $strXML;
	}
	
	function _get_data_top_five_selected_item($base,$m1,$m2,$y,$no,$kode_brg)/*{{{*/
	{
		$qtySQL = "select sum(a.banyak) as jml
					from transaksi_d a, mst_barang b, transaksi c
					where c.kode_trans=a.kode_trans and a.kode_brg=b.kode_brg and a.kode_brg = '{$kode_brg}'
						and date_part('MONTH', c.tanggal) >= '{$m1}'
						and date_part('MONTH', c.tanggal) <= '{$m2}'
						and date_part('YEAR', c.tanggal) = '{$y}'";
		$total_sold_quantity = $base->dbGetOne($qtySQL);
		$total_sold_quantity = $this->format_money($base, $total_sold_quantity);
		
		$strSQL_old = "select b.nama_brg, SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) AS stok 
				from gl_transdetail a					
					JOIN mst_barang b ON b.kode_brg=a.kode_brg
                	LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)					
				where a.reff_date is not null and a.vol is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
                        and a.kode_brg is not null and a.gttid IS NOT NULL
                        and a.kode_brg='{$kode_brg}'
				group by b.nama_brg";

		$strSQL = "select b.nama_brg, SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE (a.vol*c.isikecil) END) AS stok 
				from inventory_daily a					
					JOIN mst_barang b ON b.kode_brg=a.kode_brg
                	LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)					
				where a.reff_date is not null and a.vol is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
                        and a.kode_brg is not null and a.gttid IS NOT NULL
                        and a.kode_brg='{$kode_brg}'
				group by b.nama_brg";

		//echo '<pre>'.$strSQL.'</pre>';
        $rs = $base->dbquery($strSQL);
		if ($rs) {
			$strXML = '<chart cylOriginX="10" cylOriginY="145" cylHeight="120" palette="1" lowerLimit="0" upperLimit="200" numberSuffix=" Unit(s)." bgColor="FFFFFF" cylFillColor="'.rand(0, 999999).'">
						<!--chart manageResize="1" bgColor="F1F1FD" lowerLimit="0" upperLimit="5000" showTickMarks="0" numberSuffix=" Ltrs" tickValueDistance="20" decmials="0" tickMarkDecmials="0" cylFillColor="996633" cylRadius="45" showValue="0"-->
						<value>'.$rs->fields['stok'].'</value>
						<annotations>
							<annotationGroup x="10" y="190" scaleText="10">
								<annotation type="text" label="'.$rs->fields['nama_brg'].'" font="Verdana" x="0" y="5" align="left" vAlign="bottom" fontcolor="333333" fontSize="10" isBold="1"/>
								<annotation type="text" label="Total Sold Quantity : '.$total_sold_quantity.'" font="Verdana" x="0" y="20" align="left" vAlign="bottom" fontcolor="333333" fontSize="10"/>
								<!--annotation type="text" label="3650" font="Verdana" x="0" y="35" align="left" vAlign="bottom" fontcolor="333333" fontSize="10" isbold="1"/-->
							</annotationGroup>
						</annotations>
						</chart>';
		}
	    
		return $strXML;
	}
	
	function _get_data_ito($base,$m1,$m2,$y,$kd_brg)/*{{{*/
	{
		$fndate = $y.'-'.$m1.'-01';
		$lndate = date('Y-m-d', mktime(0, 0, 0, ($m2+1), 1, $y));
		
		$jml_hari = floor((strtotime($lndate) - strtotime($fndate))/(60*60*24));
		
		$kategori = $this->get_var('kategori');
		$data = $this->_get_config_coaid_kel_brg($base);		
		if($kategori) {
			$addsql = " where x.kel_brg = '{$kategori}'";
			$addsql2 = " where b.kel_brg = '{$kategori}'";
		} else {
			$addsql = " where x.kel_brg in ({$data['string_coaid']})";
			$addsql2 = " where b.kel_brg in ({$data['string_coaid']})";
		}
		
		if($kd_brg) $addsql3 = " and a.kode_brg='{$kd_brg}'";
		
		// cost of goods sold
		$sql_cogs_old = "select sum(a.debet-a.credit) as jml_cogs
					from gl_transdetail a
						join 
							(select x.coa_cogs
							from mst_kel_brg x
							{$addsql}
							group by x.coa_cogs
							union all
							select x.coa_cogs_inpatient
							from mst_kel_brg x
							{$addsql}
							group by x.coa_cogs_inpatient) b on a.coaid=b.coa_cogs
						join gl_trans c on c.gltid=a.gltid
					where a.vol <> 0 and a.kode_brg is not null and c.is_posted='t'
						and date(a.trans_date) >= '{$fndate}' and date(a.trans_date) < '{$lndate}'
						{$addsql3}";

		$sql_cogs = "select sum(a.debet-a.credit) as jml_cogs
					from inventory_daily a
						join 
							(select x.coa_cogs
							from mst_kel_brg x
							{$addsql}
							group by x.coa_cogs
							union all
							select x.coa_cogs_inpatient
							from mst_kel_brg x
							{$addsql}
							group by x.coa_cogs_inpatient) b on a.coaid=b.coa_cogs
					where a.vol <> 0 and a.kode_brg is not null 
						and date(a.trans_date) >= '{$fndate}' and date(a.trans_date) < '{$lndate}'
						{$addsql3}";

		//echo '<pre>'.$sql_cogs.'</pre>';
		//$rs_cogs = $base->dbquery($sql_cogs);
		$rs_cogs = @$base->db->CacheExecute($this->second_cached,$sql_cogs);
				
		// average inventory
		$sql_avg_old = "select sum(case when date(a.trans_date) <= '{$fndate}' then a.debet-a.credit else 0 end) as jml_opening 
							,sum(case when date(a.trans_date) < '{$lndate}' then a.debet-a.credit else 0 end) as jml_closing
					from gl_transdetail a
						join 
							(select b.coa_inv
							from mst_kel_brg b
							{$addsql2}
							group by b.coa_inv) b on a.coaid=b.coa_inv
						join gl_trans c on c.gltid=a.gltid
					where a.reff_date is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
						and a.kode_brg is not null and c.is_posted='t'
						and date(a.trans_date) < '{$lndate}'
						{$addsql3}";

		$sql_avg = "select sum(case when date(a.trans_date) <= '{$fndate}' then a.debet-a.credit else 0 end) as jml_opening 
							,sum(case when date(a.trans_date) < '{$lndate}' then a.debet-a.credit else 0 end) as jml_closing
					from inventory_daily a
						join 
							(select b.coa_inv
							from mst_kel_brg b
							{$addsql2}
							group by b.coa_inv) b on a.coaid=b.coa_inv
					where a.reff_date is not null and a.vol <> 0 
						and a.kode_gk is not null and a.kode_satuan is not null
						and a.kode_brg is not null 
						and date(a.trans_date) < '{$lndate}'
						{$addsql3}";

		//echo '<pre>'.$sql_avg.'</pre>';
        //$rs_avg = $base->dbquery($sql_avg);
		$rs_avg = @$base->db->CacheExecute($this->second_cached,$sql_avg);
		
		if ($rs_cogs && $rs_avg) {
			$avginv = ($rs_avg->fields['jml_opening'] + $rs_avg->fields['jml_closing']) / 2;			
			$ito = ($avginv>0)?($rs_cogs->fields['jml_cogs']/$avginv):0;
			//echo $rs_cogs->fields['jml_cogs'] . ' / (('.$rs_avg->fields['jml_opening'] .'+'. $rs_avg->fields['jml_closing'].')/2)'; 
			
			$strXML[] = '<chart manageResize="1" origW="400" origH="250"  manageValueOverlapping="1" autoAlignTickValues="1"  bgColor="AEC0CA,FFFFFF" fillAngle="45" upperLimit="24" lowerLimit="0" majorTMNumber="10" majorTMHeight="8" showGaugeBorder="0" gaugeOuterRadius="140" gaugeOriginX="205" gaugeOriginY="206" gaugeInnerRadius="2" formatNumberScale="1" numberPrefix=""  decmials="2" tickMarkDecimals="1" pivotRadius="17" showPivotBorder="1" pivotBorderColor="000000" pivotBorderThickness="5" pivotFillMix="FFFFFF,000000" tickValueDistance="10" >
							<colorRange>
									<color minValue="0" maxValue="12" code="399E38"/>
									<color minValue="12" maxValue="24" code="E48739"/>
							</colorRange>
							<dials>
									<dial id="Dial1" value="'.$ito.'" borderAlpha="0" bgColor="000000" baseWidth="28" topWidth="1" radius="130" showValue="1" valueY="260" />
							</dials>
							<annotations>
									<!-- Draw the background arcs -->
									<annotationGroup x="205" y="207.5">
											<annotation type="circle" x="0" y="2.5" radius="150" startAngle="0" endAngle="180" fillPattern="linear" fillAsGradient="1" fillColor="dddddd,666666" fillAlpha="100,100"  fillRatio="50,50" fillAngle="0" showBorder="1" borderColor="444444" borderThickness="2"/>
											<annotation type="circle" x="0" y="0" radius="145" startAngle="0" endAngle="180" fillPattern="linear" fillAsGradient="1" fillColor="666666,ffffff" fillAlpha="100,100"  fillRatio="50,50" fillAngle="0" />
									</annotationGroup>
							</annotations>
					</chart>';
					
			$avg_day_to_sell_inv_value = ($ito>0)?($jml_hari / $ito):0;
			$strXML[] = round($avg_day_to_sell_inv_value) .' hari';
		}
	    
		return $strXML;
	}
	
	function sub_form_edit_five_selected_item($base)
	{
		$tpl = $base->_get_tpl('dash_form_edit_five_selected_item.html');
		$tpl->defineDynamicBlock('row');
		
		$sql = "select a.dcid, b.nama_brg as value from dash_configs a, mst_barang b where a.value=b.kode_brg and a.confname='top_five_item_selected'";
		$rs = $base->dbQuery($sql);
		
		$no = 0;
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="2">No Data Found</td></tr>');
		else while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'dcid' => $rs->fields['dcid'],
				'value' => $rs->fields['value'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	
	function sub_act_five_selected_item($base)
	{
		$dcid = $this->get_var('dcid');
		$val = $this->get_var('val');
		$ok = true;
		if($dcid && is_array($dcid)) foreach($dcid as $k => $vdcid) {
			$sqlu = "update dash_configs set value='{$val[$k]}' where dcid={$vdcid}";
			if($ok) $ok = $base->dbQuery($sqlu);
			else break;
		}

		if($ok) $dtJSON['status'] = 'ok';
		else $dtJSON['status'] = 'tidak ok';
		
		die(json_encode($dtJSON));
	}
	
	
}
?>
