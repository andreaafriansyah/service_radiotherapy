<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('modules.report'); //add cv 280616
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
    	$s  = $this->get_var('s');
    	if($s=='v')
    		$tpl = $base->_get_tpl('dash_perusahaan_value.html');
    	else
			$tpl = $base->_get_tpl('dash_perusahaan_new.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
    	if($s=='v')
    		$bulan1 = "";
    	else
			$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
        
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
		'YEAR'			=> date('Y'),
        'dept'          => '',
        'vperiode_bln' => $rangewaktu,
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
	
    
    //new update cv 290616, disamakan dengan lap outstanding bill patient (company) --> accounting.inc.php --> sub_laporan_piutang_perusahaan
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
              WHERE 1=1 AND b.coaid = ((SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY')) AND a.is_posted='t'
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

                
        //BEGIN add cv 290616
        /***
         * new update cv 290616, Outstanding A/R Penjamin disamakan dengan lap outstanding bill patient (company) --> accounting.inc.php --> sub_laporan_piutang_perusahaan
         ****/
        
        $coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
        
        $addSql = ($ifirm_id !='' ) ? "AND b.ifirm_id = ".$ifirm_id : "";
        $addSql2 = ($ifirm_id !='' ) ? "AND g.ifirm_id = ".$ifirm_id : "";
        
        $month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('t-m-Y',mktime(0,0,0,$m2,1,$y));
        
        $addsubwhere1 = " AND (DATE(a.trans_date) <= DATE('".$month2."') ) ";

        $addwhere1 = " AND (DATE(aa.trans_date) <= DATE('".$month2."') ) ";
        //$addwhere1 = " AND (TO_CHAR(date(aa.trans_date), 'MM YYYY') <= TO_CHAR(date('".$month2."'), 'MM YYYY')) ";
        $addwhere2 = "";
        
        $sql = "SELECT b.ifirm_id,
						    z.regpid as myregpid,             
							z.bill_date  as mybill_date, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,  
                            max(z.bpid) as bpid --aini agingnya dari tgl invoice
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar."
						  		".$addsubwhere1.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE 1=1 ".$addwhere1."
                    GROUP BY myregpid, b.ifirm_id,mybill_date
					ORDER BY ifirm_id
                    ";
			
			//AR yang biasa
			$sql1 = "
                    -- AR yang biasa
                    --SELECT a.*, b.pid, c.name_real,e.nama_ar,e.tgl_ar::timestamp as tgl_ar,e.invoice_num, 
                    SELECT a.*, b.pid, c.name_real,e.invoice_num, 
							(CASE WHEN (e.invoice_num='') THEN '00:00:00' ELSE (now()-e.mydate) END) as up,
							e.create_time as tgl_invoice, date(e.mydate) as tgl_kirim, date(e.duedate) as tgl_tempo, e.gaaid
					FROM (".$sql.") a
						 LEFT JOIN regpatient b ON a.myregpid = b.regpid
						 LEFT JOIN person c ON b.pid = c.pid
						 LEFT JOIN gl_ar_ap_jo d ON (d.bpid=a.bpid)
						 LEFT JOIN gl_ap_ar e ON (d.gaaid=e.gaaid)
					WHERE 1=1 ".$addSql." AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
                    ORDER BY ifirm_id
                    ";
			
			//AR dari Manual AR
						
			$sql2 = "
                    -- AR dari manual AR
                    SELECT * FROM ( 
							SELECT g.coid as ifirm_id, 
								NULL::integer as myregpid, 
								NULL::timestamp as mybill_date,
								ROUND(SUM(f.myamount - (COALESCE(h.payment,0)))) As saldo,
								f.myamount as tot_tagihan, 0 as byr_pasien,
								(coalesce(h.payment,0)) as byr_penjamin,
								--NULL::integer as bpid, NULL::integer as pid, 'Migrasi Piutang Penjamin'::text as name_real,f.nama_ar,f.tgl_ar::timestamp as tgl_ar,
								NULL::integer as bpid, NULL::integer as pid, 'Migrasi Piutang Penjamin'::text as name_real,
								f.mynote as invoice_num, (now()-f.duedate) AS up, f.create_time as tgl_invoice, date(f.mydate) as tgl_kirim, date(f.duedate) as tgl_tempo, f.gaaid
							FROM 
								gl_ap_ar f 
								LEFT JOIN (
									select a.reff_id, sum(b.debet-b.credit) as payment, MAX(a.trans_date) as trans_date
									from gl_trans a
										left join cashbank_inoutdetail b on (a.cbiid=b.cbiid)
									where a.gttid=63
										".$addwhere2."
									group by a.reff_id
								) h ON (f.gaaid=h.reff_id)
								JOIN mst_costumer g ON (f.coid=g.coid)                       
							WHERE 1=1 /*f.create_id=1*/ AND coaid=5176 ".$addSql2." ".$addwhere3."
							GROUP BY g.coid,f.invoice_num,f.myamount,f.gaaid,f.coid, g.nama_costumer, f.mydate, 
								--f.create_time, f.duedate, f.tgl_ar, f.nama_ar,f.total_payment,f.mynote,h.payment, f.gaaid, f.mydate
								f.create_time, f.duedate, f.total_payment,f.mynote,h.payment, f.gaaid, f.mydate
						) a 
						WHERE a.saldo<>0";
						
			$sql = "SELECT aaa.*, bbb.ifirm_name --, (CASE WHEN aaa.byr_penjamin > 0 THEN aaa.tgl_bayar ELSE NULL END) as tgl_payment
						 FROM (
							select * from 
                            (
								".$sql1."
							) aa
							UNION ALL
							select * from 
                            (
								".$sql2."
							) bb
						) aaa
                        LEFT JOIN insurance_firm bbb ON (aaa.ifirm_id = bbb.ifirm_id)
						WHERE 1=1 
                        ORDER BY ifirm_id ASC
                        ";
            
        $sql_piutang = "
                        SELECT
                        	SUM(x.tot_tagihan-x.byr_pasien-x.byr_penjamin) AS total_piutang,
                            SUM(x.tot_tagihan_belum_invoice-x.byr_pasien_belum_invoice-x.byr_penjamin_belum_invoice) AS sisa_belum_invoice,
                            SUM(x.tot_tagihan_sudah_invoice-x.byr_pasien_sudah_invoice-x.byr_penjamin_sudah_invoice) AS sisa_sudah_invoice
                        FROM (
                                SELECT 
                                    cc.invoice_num, cc.ifirm_id, cc.ifirm_name,
                                    sum(cc.tot_tagihan) as tot_tagihan, sum(cc.byr_pasien) as byr_pasien, sum(cc.byr_penjamin) as byr_penjamin
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.tot_tagihan) ELSE 0 END) as tot_tagihan_belum_invoice
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.byr_pasien) ELSE 0 END) as byr_pasien_belum_invoice
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.byr_penjamin) ELSE 0 END) as byr_penjamin_belum_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.tot_tagihan) ELSE 0 END) as tot_tagihan_sudah_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.byr_pasien) ELSE 0 END) as byr_pasien_sudah_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.byr_penjamin) ELSE 0 END) as byr_penjamin_sudah_invoice
        						FROM (
        							".$sql."
        						) cc
        						GROUP BY cc.tgl_invoice, cc.invoice_num, cc.up, cc.tgl_tempo,cc.ifirm_id, cc.ifirm_name
        							--,cc.nama_ar,cc.tgl_ar, cc.gaaid, cc.tgl_kirim
        							, cc.gaaid, cc.tgl_kirim
        						ORDER BY cc.ifirm_name ASC, cc.tgl_invoice ASC
                        ) x";
         
        //END add cv 290616
        
        //$rs_piutang = $base->db->CacheExecute($this->second_cached,$sql_piutang);
        $rs_piutang = $base->dbQuery($sql_piutang);
		//echo "<pre>$sql_piutang</pre>";
		if($rs_piutang->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $no = 1;
		  while(!$rs_piutang->EOF) {
            
            $data[1] = $rs_piutang->fields['sisa_belum_invoice'];// belum di buat invoice
            if ($data[1] <> 0){
                if($data[1] > 1000000){
                    $data[1] = round($data[1]/1000000);
                    $data[1] = $this->format_money($base,$data[1]). ' juta'; 
                }else{
                    $data[1] = $this->format_money($base,$data[1]); 
                }
            }            
                        
            $data[2] = $rs_piutang->fields['sisa_sudah_invoice'];//sudah di buat invoice
            if ($data[2] <> 0){
                if($data[2] > 1000000){
                    $data[2] = round($data[2]/1000000);
                    $data[2] = $this->format_money($base,$data[2]). ' juta';
                }else{
                    $data[2] = $this->format_money($base,$data[2]);
                }
            }             
            
            $saldo_piutang = $rs_piutang->fields['total_piutang'];//total piutang
            //$saldo_piutang = $rs_piutang->fields['sisa_belum_invoice'] + $rs_piutang->fields['sisa_sudah_invoice'];//total piutang
            if ($saldo_piutang <> 0){
                if($saldo_piutang > 1000000){
                    $saldo_piutang = ceil($saldo_piutang/1000000);//pembulatan ke atas pake ceil
                    $data[3] = $this->format_money($base,$saldo_piutang).' juta'; 
                }else{
                    $data[3] = $this->format_money($base,$saldo_piutang); 
                }
            } 
            
                        
			$rs_piutang->moveNext();
		  }
		}
               
    
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
        
        $dtJSON['periode'] = $rangewaktu;
        
        $dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
    
    
	function sub_total_transaksi_oldcv_290616($base)/*{{{*/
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
              WHERE 1=1 AND b.coaid = ((SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY')) AND a.is_posted='t'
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
              JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY') c ON b.coaid=c.coaid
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
                JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY') c ON b.coaid=c.coaid
                WHERE a.gltid=b.gltid AND a.is_posted='t' AND a.gttid=4 AND d.bpid IS NULL
                AND DATE(a.trans_date) <= DATE(NOW())";
        $data[1] = $base->dbGetOne($sql);
        if ($data[1] <> 0) $data[1] = round($data[1]/1000000);
        $data[2] = $this->format_money($base,round($saldo_piutang - $data[1])) . ' juta';
        //formatting
        $data[1] = $this->format_money($base,$data[1]). ' juta';
	
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
        
        $dtJSON['periode'] = $rangewaktu;
        
        $dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
    
    //new update cv 290616, disamakan dengan lap outstanding bill patient (company) --> accounting.inc.php --> sub_laporan_piutang_perusahaan
    function sub_total_transaksi_perusahaan($base)/*{{{*/
	{
    	$kyw = $this->get_var('kyw',0);
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
        $ifirm_id = $this->get_var('kyw');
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
						  WHERE a.is_posted='t' AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY')) aa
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
          
          $rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
          
		  while(!$rs->EOF) {
			$data[] = '
			 <h1>Periode Bulan : '.$rangewaktu.'</h1>
            	<div id="div_total">
                <div class="span" >Jumlah Transaksi  : <span>'.$this->format_money($base,($rs->fields['total_transaksi'])/1000000).' juta</span></div>
                </div>
			';
			$rs->moveNext();
		  }
		}

      
        //BEGIN add cv 290616
        /***
         * new update cv 290616, Outstanding A/R Penjamin disamakan dengan lap outstanding bill patient (company) --> accounting.inc.php --> sub_laporan_piutang_perusahaan
         ****/
        
        $coa_ar = $base->dbgetone("SELECT coaid, coaname FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY'");
        
        $addSql = ($ifirm_id !='' ) ? "AND b.ifirm_id = ".$ifirm_id : "";
        $addSql2 = ($ifirm_id !='' ) ? "AND g.ifirm_id = ".$ifirm_id : "";
        //echo "ifirm_id=$ifirm_id :: $addSql";
        $month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('t-m-Y',mktime(0,0,0,$m2,1,$y));
        
        $addwhere1 = " AND (DATE(aa.trans_date) <= DATE('".$month2."') ) ";
        //$addwhere1 = " AND (TO_CHAR(date(aa.trans_date), 'MM YYYY') <= TO_CHAR(date('".$month2."'), 'MM YYYY')) ";
        $addwhere2 = "";
        
        $sql = "SELECT b.ifirm_id,
						    z.regpid as myregpid,             
							z.bill_date  as mybill_date, 
							sum(aa.debet - aa.credit) as saldo,
							SUM(CASE WHEN aa.gttid IN (4,22,23) THEN aa.debet - aa.credit ELSE 0 END) as tot_tagihan,
							SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END) as byr_pasien,
							SUM(CASE WHEN aa.gttid = 21 THEN aa.credit - aa.debet ELSE 0 END) as byr_penjamin,  
                            max(z.bpid) as bpid --aini agingnya dari tgl invoice
					FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE a.is_posted='t' AND b.coaid = ".$coa_ar.") aa
						  LEFT JOIN bill_patient_payment x ON x.bpayid = aa.myreff_id AND aa.gttid = 15
						  LEFT JOIN gl_ar_ap_jo y ON y.gajid = aa.myreff_id AND aa.gttid = 21
						  LEFT JOIN bill_patient z ON z.bpid = (CASE WHEN aa.gttid = 4 THEN aa.myreff_id
															   WHEN aa.gttid = 15 THEN x.bpid
															   WHEN aa.gttid = 21 THEN y.bpid
															   END)
						   LEFT JOIN regpatient b ON z.regpid = b.regpid
					WHERE 1=1 ".$addwhere1."
                    GROUP BY myregpid, b.ifirm_id,mybill_date
					ORDER BY ifirm_id
                    ";
			
			//AR yang biasa
			$sql1 = "
                    -- AR yang biasa
                    SELECT a.*, b.pid, c.name_real,e.nama_ar,e.tgl_ar::timestamp as tgl_ar,e.invoice_num, 
							(CASE WHEN (e.invoice_num='') THEN '00:00:00' ELSE (now()-e.mydate) END) as up,
							e.create_time as tgl_invoice, date(e.mydate) as tgl_kirim, date(e.duedate) as tgl_tempo, e.gaaid
					FROM (".$sql.") a
						 LEFT JOIN regpatient b ON a.myregpid = b.regpid
						 LEFT JOIN person c ON b.pid = c.pid
						 LEFT JOIN gl_ar_ap_jo d ON (d.bpid=a.bpid)
						 LEFT JOIN gl_ap_ar e ON (d.gaaid=e.gaaid)
					WHERE 1=1 ".$addSql." AND ((COALESCE(tot_tagihan,0) - COALESCE(byr_pasien,0) - COALESCE(byr_penjamin,0)) <> 0 OR saldo<>0)
                    ORDER BY ifirm_id
                    ";
			
			//AR dari Manual AR
						
			$sql2 = "
                    -- AR dari manual AR
                    SELECT * FROM ( 
							SELECT g.ifirm_id as ifirm_id, 
								NULL::integer as myregpid, 
								NULL::timestamp as mybill_date,
								ROUND(SUM(f.myamount - (COALESCE(h.payment,0)))) As saldo,
								f.myamount as tot_tagihan, 0 as byr_pasien,
								(coalesce(h.payment,0)) as byr_penjamin,
								NULL::integer as bpid, NULL::integer as pid, 'Migrasi Piutang Penjamin'::text as name_real,f.nama_ar,f.tgl_ar::timestamp as tgl_ar,
								f.mynote as invoice_num, (now()-f.duedate) AS up, f.create_time as tgl_invoice, date(f.mydate) as tgl_kirim, date(f.duedate) as tgl_tempo, f.gaaid
							FROM 
								gl_ap_ar f 
								LEFT JOIN (
									select a.reff_id, sum(b.debet-b.credit) as payment, MAX(a.trans_date) as trans_date
									from gl_trans a
										left join cashbank_inoutdetail b on (a.cbiid=b.cbiid)
									where a.gttid=63
										".$addwhere2."
									group by a.reff_id
								) h ON (f.gaaid=h.reff_id)
								JOIN mst_costumer g ON (f.coid=g.coid)                       
							WHERE 1=1 /*f.create_id=1*/ AND coaid=5176 ".$addSql2." ".$addwhere3."
							GROUP BY g.ifirm_id,f.invoice_num,f.myamount,f.gaaid,f.coid, g.nama_costumer, f.mydate, 
								f.create_time, f.duedate, f.tgl_ar, f.nama_ar,f.total_payment,f.mynote,h.payment, f.gaaid, f.mydate
						) a 
						WHERE a.saldo<>0";
						
			$sql = "SELECT aaa.*, bbb.ifirm_name --, (CASE WHEN aaa.byr_penjamin > 0 THEN aaa.tgl_bayar ELSE NULL END) as tgl_payment
						 FROM (
							select * from 
                            (
								".$sql1."
							) aa
							UNION ALL
							select * from 
                            (
								".$sql2."
							) bb
						) aaa
                        LEFT JOIN insurance_firm bbb ON (aaa.ifirm_id = bbb.ifirm_id)
						WHERE 1=1 
                        ORDER BY ifirm_id ASC
                        ";
            
        $sql_piutang = "
                        SELECT
                        	SUM(x.tot_tagihan-x.byr_pasien-x.byr_penjamin) AS total_piutang,
                            SUM(x.tot_tagihan_belum_invoice-x.byr_pasien_belum_invoice-x.byr_penjamin_belum_invoice) AS sisa_belum_invoice,
                            SUM(x.tot_tagihan_sudah_invoice-x.byr_pasien_sudah_invoice-x.byr_penjamin_sudah_invoice) AS sisa_sudah_invoice
                        FROM (
                                SELECT 
                                    cc.invoice_num, cc.ifirm_id, cc.ifirm_name,
                                    sum(cc.tot_tagihan) as tot_tagihan, sum(cc.byr_pasien) as byr_pasien, sum(cc.byr_penjamin) as byr_penjamin
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.tot_tagihan) ELSE 0 END) as tot_tagihan_belum_invoice
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.byr_pasien) ELSE 0 END) as byr_pasien_belum_invoice
                                    ,(CASE WHEN COALESCE(cc.invoice_num,'') = '' THEN sum(cc.byr_penjamin) ELSE 0 END) as byr_penjamin_belum_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.tot_tagihan) ELSE 0 END) as tot_tagihan_sudah_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.byr_pasien) ELSE 0 END) as byr_pasien_sudah_invoice
                                    ,(CASE WHEN (cc.invoice_num <> '' OR cc.invoice_num IS NOT NULL ) THEN sum(cc.byr_penjamin) ELSE 0 END) as byr_penjamin_sudah_invoice
        						FROM (
        							".$sql."
        						) cc
        						GROUP BY cc.tgl_invoice, cc.invoice_num, cc.up, cc.tgl_tempo,cc.ifirm_id, cc.ifirm_name
        							,cc.nama_ar,cc.tgl_ar, cc.gaaid, cc.tgl_kirim
        						ORDER BY cc.ifirm_name ASC, cc.tgl_invoice ASC
                        ) x";
         
        //$rs_piutang = $base->db->CacheExecute($this->second_cached,$sql_piutang);
        $rs_piutang = $base->dbQuery($sql_piutang);
		//echo "<pre> $sql_piutang </pre>";
		if($rs_piutang->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $no = 1;
		  while(!$rs_piutang->EOF) {
            
            
            $belum_ditagih = $rs_piutang->fields['sisa_belum_invoice']; // belum di buat invoice
            if ($belum_ditagih <> 0) {
                if($belum_ditagih > 1000000){
                    $belum_ditagih = round($belum_ditagih/1000000);
                    $belum_ditagih = $this->format_money($base,$belum_ditagih). ' juta';
                }else{
                    $belum_ditagih = $this->format_money($base,$belum_ditagih); 
                }
            }
            
            
            $belum_lunas = $rs_piutang->fields['sisa_sudah_invoice']; //sudah di buat invoice
            if ($belum_lunas <> 0){
                if($belum_lunas > 1000000){
                    $belum_lunas = ($belum_lunas/1000000);
                    $belum_lunas = $this->format_money($base,$belum_lunas). ' juta'; 
                }else{
                    $belum_lunas = $this->format_money($base,$belum_lunas);
                }
            } 
            
            
            $saldo_piutang = $rs_piutang->fields['total_piutang']; //total piutang
            if ($saldo_piutang <> 0){
                if($saldo_piutang > 1000000){
                    $saldo_piutang = ceil($saldo_piutang/1000000);//pembulatan ke atas pake ceil
                    $saldo_piutang = $this->format_money($base,$saldo_piutang).' juta'; 
                }else{
                    $saldo_piutang = $this->format_money($base,$saldo_piutang);
                }
            }
            
            
            
            $data[] = 
			'<h1>Total Outstanding A/R '.date('Y').'</h1>
    			<div id="div_total2">
            	<div class="span">Jumlah Belum Dibuat Tagihan  : <span>'.$belum_ditagih.' </span></div>
            	<div class="span">Jumlah Tagihan Belum Lunas  : <span>'.$belum_lunas.' </span></div>

            	<div class="span">Total Sisa Piutang  : <span>'.$saldo_piutang.' </span></div>
     		    </div>';
            
			$rs_piutang->moveNext();
		  }
		}
        //END add cv 290616
      
		$dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
	
	function sub_total_transaksi_perusahaan_oldcv290616($base)/*{{{*/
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
						  WHERE a.is_posted='t' AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY')) aa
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
          
          $rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
          
		  while(!$rs->EOF) {
			$data[] = '
			 <h1>Periode Bulan : '.$rangewaktu.'</h1>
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
						  WHERE a.is_posted='t' AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY')) aa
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
        JOIN (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY') c ON b.coaid=c.coaid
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
        
        $month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('d-m-Y',mktime(0,0,0,$m2,1,$y));
		
		$sql = "select count(a.regpid) as jml, a.ifirm_id, b.ifirm_name
				from regpatient a
					join insurance_firm b on b.ifirm_id=a.ifirm_id
				where date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}'
                      --( TO_CHAR(date(a.reg_date), 'MM YYYY') BETWEEN to_char(date('".$month1."'), 'MM YYYY') AND  to_char(date('".$month2."'), 'MM YYYY') )
					  AND a.ifirm_id IS NOT NULL
					  --AND a.pid > 0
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
			
			$dtJSON['row'] = $data;
		}
		
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_generate_data2($base)/*{{{*/
	{
		//$base->db->debug = 1;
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
                
        //$month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('d-m-Y',mktime(0,0,0,$m2,1,$y));

        $tgl = date('d-m-Y',mktime(0,0,0,$m2+1,0,$y));
        $sql = "SELECT x.ifirm_id, x.ifirm_name, SUM(x.saldo) as tot_tagihan
				FROM (
					SELECT b.regpid, sum(b.debet-b.credit) as saldo, 
							d.name_real, d.title, c.no_reg, 
					        c.pid, d.old_rm, c.reg_date, e.ifirm_id, e.ifirm_name
					FROM gl_transdetail b
						INNER JOIN gl_trans a ON (a.gltid=b.gltid)
					    INNER JOIN regpatient c ON (b.regpid = c.regpid)
					    LEFT JOIN insurance_firm e ON (c.ifirm_id=e.ifirm_id)
					    LEFT JOIN person d ON (c.pid=d.pid)
					WHERE a.is_posted='t' AND 
						DATE(a.trans_date) <= DATE('{$tgl}') AND 
					    b.coaid IN (4314,7690) --AND c.ifirm_id={$ifirm_id}
					GROUP BY b.regpid, d.name_real, d.title, 
							c.no_reg, c.pid, d.old_rm, 
					        reg_date, e.ifirm_id, e.ifirm_name
					HAVING SUM(b.debet-b.credit) <> 0
					) x
				GROUP BY x.ifirm_id, x.ifirm_name";

		$sql_old = "SELECT * FROM 
				(
					SELECT c.ifirm_id,c.ifirm_name,
							(SUM(CASE WHEN aa.gttid = 4 THEN aa.debet - aa.credit ELSE 0 END) - SUM(CASE WHEN aa.gttid = 15 THEN aa.credit - aa.debet ELSE 0 END)) as tot_tagihan
								FROM (SELECT b.regpid, 
								(CASE WHEN a.gttid = 21 THEN b.reff_id ELSE a.reff_id END) as myreff_id, 
								 a.gttid, b.debet, b.credit
								 ,a.trans_date
						  FROM gl_trans a
							   JOIN gl_transdetail b ON a.gltid = b.gltid
						  WHERE 1=1 AND b.coaid = (SELECT coaid FROM gl_coa WHERE default_account='C_RECEIVABLE_ACCT_COMPANY') 
								AND a.gttid IN (4,15)) aa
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
                        --AND ( TO_CHAR(date(aa.trans_date), 'MM YYYY') BETWEEN to_char(date('".$month1."'), 'MM YYYY') AND  to_char(date('".$month2."'), 'MM YYYY') )
                    GROUP BY c.ifirm_id, c.ifirm_name
				)xy
				ORDER BY xy.tot_tagihan desc LIMIT 10";

		// query ini lebih matching dengan menu CREATE AR PENJAMIN
		/*$sql = "SELECT bb.ifirm_id, bb.ifirm_name, SUM(aa.amount) as tot_tagihan
				FROM	-- jaminan biasa
					(select SUM(total_discount) as amount, b.ifirm_id
					from bill_patient a, regpatient b
					WHERE a.regpid = b.regpid  AND b.ins_pay_type <> 1
						AND date_part('MONTH', b.reg_date) >= '{$m1}'
						AND date_part('MONTH', b.reg_date) <= '{$m2}'
						AND date_part('YEAR', b.reg_date) = '{$y}'
					GROUP BY b.ifirm_id
					UNION ALL
						-- jaminan sejumlah uang
					select SUM(amount) as amount, b.ifirm_id
					from bill_patient_payment c, bill_patient a, regpatient b
					WHERE a.regpid = b.regpid AND c.bpid = a.bpid AND b.ins_pay_type = 1
						AND date_part('MONTH', b.reg_date) >= '{$m1}'
						AND date_part('MONTH', b.reg_date) <= '{$m2}'
						AND date_part('YEAR', b.reg_date) = '{$y}'
						AND c.pay_type IN (3,4)
					GROUP BY b.ifirm_id) aa					
					LEFT JOIN insurance_firm bb ON aa.ifirm_id = bb.ifirm_id
				GROUP BY bb.ifirm_id, bb.ifirm_name
				ORDER BY SUM(aa.amount) DESC
				LIMIT 10";		*/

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

	function sub_generate_data_detail($base)/*{{{*/
	{
		$ifirm_id = $this->get_var('ifirm_id');
		$coaid = $this->get_var('coaid');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');		
                
        $tgl = date('d-m-Y',mktime(0,0,0,$m2+1,0,$y));        

		$sql = "SELECT TO_CHAR(x.reg_date, 'MON YYYY') as periode, SUM(x.saldo) as saldo
				FROM (
					SELECT b.regpid, sum(b.debet-b.credit) as saldo, 
							d.name_real, d.title, c.no_reg, 
					        c.pid, d.old_rm, c.reg_date, e.ifirm_name
					FROM gl_transdetail b
						INNER JOIN gl_trans a ON (a.gltid=b.gltid)
					    INNER JOIN regpatient c ON (b.regpid = c.regpid)
					    LEFT JOIN insurance_firm e ON (c.ifirm_id=e.ifirm_id)
					    LEFT JOIN person d ON (c.pid=d.pid)
					WHERE a.is_posted='t' AND 
						DATE(a.trans_date) <= DATE('{$tgl}') AND 
					    b.coaid={$coaid} AND c.ifirm_id={$ifirm_id}
					GROUP BY b.regpid, d.name_real, d.title, 
							c.no_reg, c.pid, d.old_rm, 
					        reg_date, e.ifirm_name
					HAVING SUM(b.debet-b.credit) <> 0
					) x
				GROUP BY TO_CHAR(x.reg_date, 'MON YYYY'),TO_CHAR(x.reg_date, 'YYYYMM')
				ORDER BY TO_CHAR(x.reg_date, 'YYYYMM')";

    	$rs = $base->db->CacheExecute($this->second_cached, $sql);

		if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="2">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			$ifirmid = "";
			while(!$rs->EOF) {
				$data .= '
					 <tr>						
						<td>'.$rs->fields['periode'].'</td>
						<td align="right">'.$this->format_money($base, $rs->fields['saldo']).'</td>
					</tr>';
				$ifirmid .= $rs->fields['ifirm_id'].",";
				
				$rs->moveNext();
			}
			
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
						inner join insurance_firm b on b.ifirm_id=a.ifirm_id    
					where date_part('MONTH', a.reg_date) >= '{$m1}'
						  AND date_part('MONTH', a.reg_date) <= '{$m2}'
						  AND date_part('YEAR', a.reg_date) = '{$y}'
						  --AND a.pid > 0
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
		$strXML = "<chart caption='Jumlah Kunjungan Pasien' xAxisName='".$y."' yAxisName='Jml Kunjungan' formatNumberScale='0' exportEnabled='1' >";
		
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	function _get_data_trend_old($base,$kyw,$m1,$m2,$y)/*{{{*/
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
						  --AND a.pid > 0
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
		$strXML = "<chart caption='Trend kunjungan pasien' subcaption='".$nama_penjamin."' xAxisName='Bulan' yAxisName='Jml Kunjungan' formatNumberScale='0' exportEnabled='1' >";
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	/**
        * function _get_data_trend
        * by Rahmat 19042017
        * hitung jumlah kunjungan pasien perusahaan rajal ranap
    */
    function _get_data_trend ($base, $kyw, $m1, $m2, $y) /*{{{*/
    {
        $sql = "SELECT DATE_PART('MONTH', a.reg_date) AS bulan,
        			COUNT(CASE WHEN a.is_inpatient = 't' THEN 1 END) AS ranap,
        			COUNT(CASE WHEN a.is_inpatient <> 't' THEN 1 END) AS rajal
				FROM regpatient a
				JOIN insurance_firm b ON b.ifirm_id = a.ifirm_id
				WHERE DATE_PART('MONTH', a.reg_date) >= '$m1'
					AND DATE_PART('MONTH', a.reg_date) <= '$m2'
					AND DATE_PART('YEAR', a.reg_date) = '$y'
					AND a.ifirm_id IS NOT NULL
					AND a.ifirm_id = $kyw
				GROUP BY bulan
				ORDER BY bulan";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF) {
			$data[$rs->fields['bulan']]['ranap'] = $rs->fields['ranap'];
			$data[$rs->fields['bulan']]['rajal'] = $rs->fields['rajal'];

			$rs->MoveNext();
		}

		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $xmlHEAD = "<chart caption='Trend Kunjungan Pasien' subcaption='".$nama_penjamin."' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jenis Kunjungan' exportEnabled='1'>";
        $xmlCAT  = "<categories>";
        $xmlRI   = "<dataset seriesName='RAWAT INAP'>";
        $xmlRJ   = "<dataset seriesName='RAWAT JALAN'>";

        for ($i = $m1; $i <= $m2; $i++)
        {
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
            $xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
            $xmlRI  .= "<set value='".$data[$i]['ranap']."' />";
            $xmlRJ  .= "<set value='".$data[$i]['rajal']."' />";
        }

        $xmlCAT  .= "</categories>";
        $xmlRI  .= "</dataset>";
        $xmlRJ  .= "</dataset>";
        $xmlFOOT  = "</chart>";
        $strXML  = $xmlHEAD.$xmlCAT.$xmlRI.$xmlRJ.$xmlFOOT;

        return $strXML;
    } /*}}}*/
    
    
    /******* begin add cv 200516 *******/
    
    /**
     * function sub_generate_chart_dept
     * by cv 20052016
     * tampil jumlah pasien antar department  : poly , ranap , apotik , lab , ODC
    */
    function sub_generate_chart_dept($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$xml_chart_dept = str_replace("\\", "", $this->_getjkp_dept($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		  'chart_dept' => $xml_chart_dept,
          //'chart2'=> $xml_chart_dept,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    function _getjkp_dept($base,$m1,$m2,$y)/*{{{*/
	{
        $strSQL = "SELECT  
                    (
                    CASE WHEN r.is_inpatient IS TRUE AND d.did = '5' THEN 'ranap'
                    	 WHEN r.is_inpatient IS NOT TRUE AND d.did=15 THEN 'lab'
                         --WHEN r.is_inpatient IS NOT TRUE AND d.did=57 THEN 'apotik'
			 WHEN r.is_inpatient IS NOT TRUE AND d.did=16 THEN 'rad'
                         WHEN r.is_inpatient IS NOT TRUE AND d.did=26 THEN 'odc'
                         WHEN r.is_inpatient IS NOT TRUE AND d.did NOT IN (15,16,57,26) THEN 'poli'
                         ELSE 'other'
                    END) as dept,
                    COUNT(regpid) as jml 
                    FROM regpatient r 
                    INNER JOIN department d ON r.current_dept_nr = d.did
                    INNER JOIN insurance_firm b on b.ifirm_id=r.ifirm_id
                    WHERE 
                    date_part('MONTH', r.reg_date) >= '".$m1."'  
                    AND date_part('MONTH', r.reg_date) <= '".$m2."'  
                    AND date_part('YEAR', r.reg_date) = '".$y."'
                    AND r.ifirm_id IS NOT NULL
                    GROUP BY (
                    CASE WHEN r.is_inpatient IS TRUE AND d.did = '5' THEN 'ranap'
                    	 WHEN r.is_inpatient IS NOT TRUE AND d.did=15 THEN 'lab'
                         -- WHEN r.is_inpatient IS NOT TRUE AND d.did=57 THEN 'apotik'
			 WHEN r.is_inpatient IS NOT TRUE AND d.did=16 THEN 'rad'
                         WHEN r.is_inpatient IS NOT TRUE AND d.did=26 THEN 'odc'
                         WHEN r.is_inpatient IS NOT TRUE AND d.did NOT IN (15,16,57,26) THEN 'poli'
                         ELSE 'other'
                    END)
                    ORDER BY dept";
        $rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Jumlah Kunjungan Per Departemen' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
			    $dept_name = '';
                if($rs->fields['dept']=='ranap'){
                    $dept_name = 'RAWAT INAP';    
                } else if($rs->fields['dept']=='lab'){ 
                    $dept_name = 'LABORATORIUM';
		} else if($rs->fields['dept']=='rad'){
                    $dept_name = 'RADIOLOGI';
                #} else if($rs->fields['dept']=='apotik'){
                    #$dept_name = 'APOTIK';
                } else if($rs->fields['dept']=='odc'){
                    $dept_name = 'ODC';
                } else if($rs->fields['dept']=='poli'){
                    $dept_name = 'POLIKLINIK';
                } else {
                    $dept_name = 'OTHER';
                }
                
				$strXML .= "<set label='".$dept_name."' value='".$rs->fields['jml']."' link=\\\"JavaScript:view_barla(".$m1.",".$m2.",".$y.",'".$rs->fields['dept']."');\\\" />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
        
		return $strXML;
	}/*}}}*/
    
    /******* end add cv 200516 *******/
    
    /******* begin add cv 280616 *******/
    
    /**
     * function sub_generate_chart_barla
     * by cv 280616
     * generate chart_barla
    */
    function sub_generate_chart_barla($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$dept = $this->get_var('dept');
		$xml_chart_barla = str_replace("\\", "", $this->_getjkp_perusahaan_barulama($base,$m1,$m2,$y,$dept));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		  'chart_barla' => $xml_chart_barla,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /**
     * function _getjkp_perusahaan_barulama
     * by cv 280616
     * hitung jumlah kunjungan pasien perusahaan baru lama
    */
    function _getjkp_perusahaan_barulama($base,$m1,$m2,$y,$dept)/*{{{*/
	{        
        loadClass('modules.report');
        $bs      = new report($base);
        
        if($dept=='')$did = '-1';
        
        //$hcid = -1;
                        
        $dept_name = '';
        if($dept=='ranap'){
            $dept_name = 'RAWAT INAP';  
        } else if($dept=='lab'){ 
            $dept_name = 'LABORATORIUM';
        } else if($dept=='apotik'){
            $dept_name = 'APOTIK';
        } else if($dept=='odc'){
            $dept_name = 'ODC';
        } else if($dept=='poli'){
            $dept_name = 'POLIKLINIK';
        } else {
            $dept_name = 'OTHER';
        }
                
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$xmlHEAD = "<chart caption='Perbandingan Kunjungan Pasien Baru/Lama' subcaption='".$dept_name."    ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' exportEnabled='1' >";
		$xmlCAT  = "<categories>";
		$xmlJPB  = "<dataset seriesName='Pasien Baru'>";
		$xmlJPL  = "<dataset seriesName='Pasien Lama'>";
		for($i=$m1;$i<=$m2;$i++)
		{
			$start = date('Y-m-d',mktime (0,0,0,$i,1,$y));
            $tgl_akhir = date('t',mktime (0,0,0,$i,1,$y));
            $end = date('Y-m-d',mktime (0,0,0,$i,$tgl_akhir,$y));
            $p_masuk  = $bs->_patient_masuk($base,-1,$start,$end,'barulama_asuransi',$dept);//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
            
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
			$xmlJPB  .= "<set value='".$p_masuk['baru']."' />";
			$xmlJPL  .= "<set value='".$p_masuk['lama']."' />";
			
		}
		$xmlCAT  .= "</categories>";
		$xmlJPB  .= "</dataset>";
		$xmlJPL  .= "</dataset>";
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlCAT.$xmlJPB.$xmlJPL.$xmlFOOT;
		return $strXML;
	}/*}}}*/
    
    /**
     * function sub_generate_data_perkelas
     * by cv 28062016
     * tampil data jumlah pasien perkelas (khusus ranap)
    */
    function sub_generate_data_perkelas($base)/*{{{*/
	{
		//$base->db->debug = true;
        $d     = new dateparse;
        $m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
        //die("masuk sub_generate_data_perkelas");
        
        $month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('d-m-Y',mktime(0,0,0,$m2,1,$y));
        
        $sql = "
            SELECT a.hcid, a.class_name, SUM(a.jml_kunjung) as jml_kunjung
            FROM (        
             	SELECT
                	count(distinct(a.pid)) as jml_kunjung, e.hcid, e.class_name, date(a.reg_date)
                FROM regpatient a
                	INNER JOIN insurance_firm b on b.ifirm_id=a.ifirm_id
                    LEFT JOIN hotel_bed c ON (c.hbid = a.current_bed_nr)
                	LEFT JOIN hotel_room d ON (d.hrid = c.hrid)
                	LEFT JOIN hotel_class e ON (e.hcid = d.hcid)
                WHERE a.reg_date IS NOT NULL AND a.is_inpatient IS TRUE AND a.ifirm_id IS NOT NULL
                      AND date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}' 
                    
                GROUP BY a.pid, e.hcid, e.class_name, date(a.reg_date)
                ORDER BY DATE(a.reg_date),e.class_name
            ) a
            GROUP BY a.hcid, a.class_name
            ORDER BY a.class_name
        ";
        //die($sql);
        //$rs = $base->db->CacheExecute($this->second_cached, $sql);
        $rs = $base->dbquery($sql);
        
        if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="3">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			
			while(!$rs->EOF) {
				$data .= '
					 <tr onclick="update_detail_pasien('.$m1.','.$m2.','.$y.','.$rs->fields['hcid'].');">
						<td style="text-align: right;">'.($no++).'</td>
						<td style="text-align: left;">'.$rs->fields['class_name'].'</td>
						<td style="text-align: right;">'.$rs->fields['jml_kunjung'].'</td>
					</tr>';
				
				$rs->moveNext();
			}
            
            $dtJSON['row'] = $data;
		}
        
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /**
     * function sub_generate_data_detail_pasien
     * by cv 28062016
     * tampil data detail pasien perkelas (khusus ranap)
    */
    function sub_generate_data_detail_pasien($base)/*{{{*/
	{
		//$base->db->debug = true;
        $d     = new dateparse;
        $m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
        $hcid = $this->get_var('hcid');
        //die("masuk sub_generate_data_detail_pasien");
        
        $op_where = '';
        
        if($hcid!='')
            $op_where = "AND e.hcid=".$hcid;
        
        $month1 = date('d-m-Y',mktime(0,0,0,$m1,1,$y));
        $month2 = date('d-m-Y',mktime(0,0,0,$m2,1,$y));
        
        $sql = "
                SELECT
                	e.class_name, date(a.reg_date), a.pid, p.old_rm, p.name_real, p.title
                FROM regpatient a
                	INNER JOIN insurance_firm b on b.ifirm_id=a.ifirm_id
                    LEFT JOIN hotel_bed c ON (c.hbid = a.current_bed_nr)
                	LEFT JOIN hotel_room d ON (d.hrid = c.hrid)
                	LEFT JOIN hotel_class e ON (e.hcid = d.hcid)
                    INNER JOIN person p ON a.pid=p.pid
                WHERE a.reg_date IS NOT NULL AND a.is_inpatient IS TRUE AND a.ifirm_id IS NOT NULL
                      AND date_part('MONTH', a.reg_date) >= '{$m1}'
					  AND date_part('MONTH', a.reg_date) <= '{$m2}'
					  AND date_part('YEAR', a.reg_date) = '{$y}' 
                    
                    ".$op_where."
                ORDER BY e.class_name,p.name_real,DATE(a.reg_date)
        ";
        
        //$rs = $base->db->CacheExecute($this->second_cached, $sql);
        $rs = $base->dbquery($sql);
        
        if($rs->EOF) {
			$dtJSON['status'] = 0;			
			$dtJSON['row'] = '<tr><td colspan="3">'.$base->getLang('Tidak ada data untuk perioda ini.').'</td></tr>';
		} else {
			$dtJSON['status'] = 1;
			$data = "";
			$no = 1;
			
			while(!$rs->EOF) {
                $no_rm = ($rs->fields['old_rm']=='')? $this->get_medical_record_id($rs->fields['pid']) : $this->get_medical_record_old_rm($rs->fields['old_rm']);
                $nama  = ($rs->fields['title']=='')? $rs->fields['name_real'] : $rs->fields['name_real'].", ".$rs->fields['title'];
				$data .= '
					 <tr>
						<td style="text-align: right;">'.($no++).'</td>
                        <td style="text-align: center;">'.$no_rm.'</td>
						<td style="text-align: left;">'.$nama.'</td>
						<td style="text-align: center;">'.$rs->fields['class_name'].'</td>
					</tr>';
				
				$rs->moveNext();
			}
            
            $dtJSON['row'] = $data;
		}
        
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /******* end add cv 280616 *******/

function _get_data_ok($base,$m1,$m2,$y)/*{{{*/
	{
		// $base->db->debug=true;
		$strSQL = "select count(b.pid) as jml, 
					to_char(a.tgl_operasi,'mm yyyy') as bln
					FROM or_order a
					LEFT JOIN or_order_tdk c on a.ooid = c.ooid
					LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
					LEFT JOIN or_jenis e on e.orjid = d.orjid
					LEFT JOIN or_anastesi f ON (c.oaid=f.oaid)
					LEFT JOIN or_asa g ON (c.oasaid=g.oasaid)
					LEFT JOIN use_type j ON c.use_type = j.utid,
					regpatient b
					LEFT JOIN insurance_firm h ON (b.ifirm_id = h.ifirm_id)
					WHERE date_part('MONTH', a.tgl_operasi) >= '{$m1}'
						  AND date_part('MONTH', a.tgl_operasi) <= '{$m2}'
						  AND date_part('YEAR', a.tgl_operasi) = '{$y}'
						  AND a.regpid = b.regpid AND a.status_approve = 1
					group by to_char(a.tgl_operasi,'mm yyyy')";
		// echo '<pre>'.$strSQL.'</pre>';
        $rs = $base->dbquery($strSQL);
		if ($rs) {
			while (!$rs->EOF) {
				//$data[$rs->fields['bln']] = array($rs->fields['jml_umum'], $rs->fields['jml_jamin']);
				$data[$rs->fields['bln']] = $rs->fields['jml'];
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$strXML = "<chart caption='Jumlah Kunjungan Pasien' xAxisName='".$y."' yAxisName='Jml Kunjungan' formatNumberScale='0' exportEnabled='1' >";
		
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/

	function _get_data_vk($base,$m1,$m2,$y)/*{{{*/
	{
		// $base->db->debug=true;
		$strSQL = "SELECT count(b.regpid) as jml,
					to_char(b.tgl_bersalin,'mm yyyy') as bln
					FROM regpatient a
					INNER JOIN (
					select aa.regpid , aa.tgl_selesai,ab.tgl_bersalin
					from ob_order_vk aa, ob_order ab
					where aa.orvkid = ab.orvkid 
						AND date_part('MONTH', ab.tgl_bersalin) >= '{$m1}'
						AND date_part('MONTH', ab.tgl_bersalin) <= '{$m2}'
						AND date_part('YEAR', ab.tgl_bersalin) = '{$y}'
					group by aa.regpid, aa.tgl_selesai,ab.tgl_bersalin
					) b ON (a.regpid=b.regpid)							
					WHERE 1=1
					group by to_char(b.tgl_bersalin,'mm yyyy')";
		// echo '<pre>'.$strSQL.'</pre>';
        $rs = $base->dbquery($strSQL);
		if ($rs) {
			while (!$rs->EOF) {
				//$data[$rs->fields['bln']] = array($rs->fields['jml_umum'], $rs->fields['jml_jamin']);
				$data[$rs->fields['bln']] = $rs->fields['jml'];
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$strXML = "<chart caption='Jumlah Kunjungan Pasien' xAxisName='".$y."' yAxisName='Jml Kunjungan' formatNumberScale='0' exportEnabled='1' >";
		
	    for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".($data[$tgls]?$data[$tgls]:0)."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
		}
		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/


	function sub_generate_chart1_ok($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_ok($base,$m1,$m2,$y));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	function sub_generate_chart1_vk($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_vk($base,$m1,$m2,$y));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/

	 function sub_kunjungan_ok($base)/*{{{*/
    {
    	$s  = $this->get_var('s');
    	if($s=='v')
    		$tpl = $base->_get_tpl('dash_perusahaan_value_ok.html');
    	else
			$tpl = $base->_get_tpl('dash_perusahaan_new_ok.html');
		$dp = new DateParse();
        $m1 = $this->get_var('m1', date('m'));
        $m2 = $this->get_var('m2', date('m'));
        $y  = $this->get_var('y', date('Y'));
        $room_id = $this->get_var('room_id', 'ALL'); //def all

        $bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
        $bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
        $tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";

        $sql_cb = "SELECT '[ALL]', 'ALL' UNION ALL
                   (SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix))";
        $rs_cb = $base->dbQuery($sql_cb);
        $room = $rs_cb->getMenu2('room_id', $room_id, false, false, 0, 'class="textbox" id="room_id"');

        $tpl->assign(array(
            'title'     => 'Laporan Kunjungan OK',
            'vbulan1'   => $bulan1,
            'vbulan2'   => $bulan2,
            'vtahun'    => $tahun,
            'm1'        => $m1,
            'm2'        => $m2,
            'y'         => $y,
            'poli'      => '',
            'vroom'     => $room,
            'room_id'   => $room_id,
        ));

        $this->tpl = $tpl;
	}/*}}}*/

	function sub_kunjungan_vk($base)/*{{{*/
    {
    	$s  = $this->get_var('s');
    	if($s=='v')
    		$tpl = $base->_get_tpl('dash_perusahaan_value_vk.html');
    	else
			$tpl = $base->_get_tpl('dash_perusahaan_new_vk.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
    	if($s=='v')
    		$bulan1 = "";
    	else
			$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
        
		$tpl->assign(array(
		'title'		 => $base->getLang('Laporan Kunjungan VK'),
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
		'YEAR'			=> date('Y'),
        'dept'          => '',
        'vperiode_bln' => $rangewaktu,
		));
		$this->tpl = $tpl;
	}/*}}}*/


}
?>
