<?php
/**
 * Adityo K<a_d_i_t@yahoo.com>
 * Last edited on 2004-02-27 
*/

class Report_Keuangan extends Report
{
  var $tpl = "";
	var $modname = "Report Keuangan";

 function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/report_keu_flow.png');
    $this->tpl = $tpl;
	}/*}}}*/

  function sub_report_keuangan_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu_report_keuangan.html");
    $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang($this->modname));
    $menus = array(
        //$base->getLang('Summary Pembayaran')=> '?mod=report_keuangan&cmd=summary&' . MYSID,
//        $base->getLang('Hutang Pasien')=> '?mod=report_keuangan&cmd=hutang_list&' . MYSID,
        //$base->getLang('Tuslah Farmasi')=> '?mod=report_keuangan&cmd=tuslah_list&' . MYSID,
        //$base->getLang('Hutang Perusahaan') => '?mod=report_company_bill&' . MYSID,
        //$base->getLang('Summary Potongan') => '?mod=report_keuangan&cmd=potongan&' . MYSID,
        $base->getLang('Laboratorium')=> '?mod=keuangan_pendapatan&cmd=pendapatan_lab&' . MYSID,
        //$base->getLang('Radiologi')=> '?mod=keuangan_pendapatan&cmd=pendapatan_rad&' . MYSID,
        
        );
     
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/
		
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
		else return $this->sub_summary($base);
	}/*}}}*/

	function sub_summary($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('summary_keu_pemb_form.html');
		
    //$dp= new dateparse;
    /*$d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
*/
        $date1	= $this->get_var('tgl1',date('d-m-Y'));		
		$date2	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $date1,
            'tgl2' => $date2,
        ));
     $tpl->Assign(array(
    //  'DAYS'   => $dp->get_combo_option_date($d),
     // 'MONTHS' => $dp->get_combo_option_month_long($m),
     // 'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
     // 'DAYS2'  => $dp->get_combo_option_date($d2),
     // 'MONTHS2'=> $dp->get_combo_option_month_long($m2),
     // 'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	  'ERRORMSG'=>$this->errormsg,
	  'SUMMARY_PEMBAYARAN_PASIEN'=>$base->getlang('Summary Pembayaran Pasien'),	
	  'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),	
	  'Sampai'=>$base->getlang('Sampai'),
	  'Pembayaran'=>$base->getlang('Pembayaran'),
	  'Semua'=>$base->getlang('Semua'),
	  'Kasir_utama'=>$base->getlang('Kasir Utama'),
	  'Kasir_apotik'=>$base->getlang('Kasir Apotik'),
	  'Lihat'=>$base->getlang('Lihat'),
	  'SID'=>MYSID
    ));

		$this->tpl = $tpl;
}/*}}}*/

function sub_summary_list($base)/*{{{*/
	{
    //$base->db->debug = 2;
		$tpl = $base->_get_tpl('summary_keu_pemb_list.html');
		
    $dp= new dateparse;
    /*$d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    */
        $date1	= $this->get_var('tgl1',date('d-m-Y'));		
		$date2	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $date1,
            'tgl2' => $date2,
        ));
		if($date2 < $date1)
		{
			$this->errormsg = "".$base->getLang('Tanggal pertama Tidak boleh lebih besar dari tanggal kedua')."";
			return $this->sub_summary($base);
		}

    $tpl->Assign(array(
      //'DAYS'   => $dp->get_combo_option_date($d),
      //'MONTHS' => $dp->get_combo_option_month_long($m),
      //'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      //'DAYS2'  => $dp->get_combo_option_date($d2),
      //'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      //'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	  'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
	  'SUMMARY_PEMBAYARAN_PASIEN'=>$base->getlang('Summary Pembayaran Pasien'),
	  'Pembayaran'=>$base->getlang('Pembayaran'),
	  'Semua'=>$base->getlang('Semua'),
	  'Sampai'=>$base->getlang('Sampai'),
	  'Pembayaran_Oleh_Penjamin'=>$base->getlang('Pembayaran Oleh Penjamin'),
	  'Kasir_utama'=>$base->getlang('Kasir Utama'),
	  'Kasir_apotik'=>$base->getlang('Kasir Apotik'),
	  'Lihat'=>$base->getlang('Lihat'),
			'SID'=>MYSID
    ));

		//$date1 = $y.'-'.$m.'-'.$d;
		//$date2 = $y2.'-'.$m2.'-'.$d2;
		$is_apotik = $this->get_var('is_apotik');

        /* Old sql.
		$sql = "SELECT SUM(a.cash_amount) as cash,SUM(a.card_amount)as card,SUM(a.assurance_amount)as assurance,SUM(a.company_amount)as company 
								FROM vbill_patient_payment a, bill_patient b
								WHERE a.date_paid BETWEEN '$date1' and '$date2' AND b.bpid=a.bpid";
        */

        $sql = "SELECT SUM(cash_amount) AS cash,
                       SUM(card_amount) AS card,
                       SUM(assurance_amount) AS assurance,
                       SUM(company_amount) AS company
                FROM
                (
                  SELECT a.cash_amount, a.card_amount, a.assurance_amount,
                         a.company_amount, a.date_paid, b.is_apotik
                  FROM vbill_patient_payment a
                  LEFT JOIN bill_patient b ON b.bpid = a.bpid 
                  UNION ALL
                  SELECT 
                    (CASE WHEN c.pay_type = 1 THEN c.jumlah
                     ELSE (0 )::numeric 
                     END) AS cash_amount,
                    (CASE WHEN c.pay_type = 2 THEN c.jumlah
                     ELSE (0 )::numeric 
                     END) AS card_amount,
                    (CASE WHEN c.pay_type = 3 THEN c.jumlah
                     ELSE (0 )::numeric 
                     END) AS assurance_amount,
                    (CASE WHEN c.pay_type = 4 THEN c.jumlah
                     ELSE (0 )::numeric 
                     END) AS company_amount,
                     c.tanggal, 't' FROM pembayaran c
                ) as foo
                WHERE (date_paid BETWEEN '$date1' and '$date2')";

        
		if($is_apotik == 'f')
		{
			$sql .= " AND is_apotik ='f'";
		}
		elseif($is_apotik == 't')
		{
			$sql .= " AND is_apotik ='t'";
		}
//echo $sql;
		$rs = $base->dbquery($sql);
		$cash   = ($rs->fields['cash'] !='' && $rs->fields['cash'] !='0')?	$this->format_money($base,$rs->fields['cash']): '-';
		$card	 =	 ($rs->fields['card'] !='' && $rs->fields['card'] !='0')?	$this->format_money($base,$rs->fields['card']):'-';
		$assur	 =	 ($rs->fields['assurance'] !='' && $rs->fields['assurance'] !='0')?	$this->format_money($base,$rs->fields['assurance']):'-';
		$comp	 =	 ($rs->fields['company'] !='' && $rs->fields['company'] !='0')?		$this->format_money($base,$rs->fields['company']):'-';

		$total   =		$rs->fields['cash']+$rs->fields['card']+$rs->fields['assurance']+$rs->fields['company'];
		$hit_total = ($total !='0')? $this->format_money($base,$total): '-';

		$tpl->assign(array(
								'CHECKED_IA_ALL'=> ($is_apotik=='a')?'checked':'',
								'CHECKED_IA_F'	=> ($is_apotik=='f')?'checked':'',
								'CHECKED_IA_T'	=> ($is_apotik=='t')?'checked':'',
								'CASH'=>$base->getLang('Pembayaran Cash'),
								'CREDIT'=>$base->getLang('Pembayaran Credit Card'),
								'ASURANSI'=>$base->getLang('Pembayaran Asuransi'),
								'ETC'=>$base->getLang('Pembayaran Lain-lain'),
								'TOTAL'=>(Total."&nbsp;".''.$base->getLang('Pembayaran').''),
								'INFO'=>$base->getLang('List Pembayaran pasien')."&nbsp;".":".$dp->isodate2string($date1).$base->getLang(' -  ').$dp->isodate2string($date2),
								'DETAILCSH'=>"[Detail]",
								'DETAILCRD'=>"[Detail]",
								'DETAILAS'=>"[Detail]",
								'DETAILETC'=>"[Detail]",
								'VCASH'=>$cash,
								'VCREDIT'=>$card,
								'VASURANSI'=>$assur,
								'VETC'=>$comp,
								'VTOTAL'=>$hit_total
								));

		$this->tpl = $tpl;
}/*}}}*/

function sub_hutang_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('hutang_pasien_list.html');
		$tpl->defineDynamicBlock('row');

    $tip = $this->get_var('tipe',2);

    switch ($tip)
    {
      case '0':
        $tipe = '(Pasien Sudah Keluar)';
        $addsql = "  AND is_patient_admit(a.pid)='f' ";
        break;
      case '1':
        $tipe = '(Pasien Masih Dirawat)';
        $addsql = "  AND is_patient_admit(a.pid)='t' ";
        break;
      default :
        $tipe = '(Semua Pasien)';
        $addsql = '';
        break;
    }

    //$sql = "select * from c_vunpaid_patient a WHERE total_unpaid <> 0 $addsql order by total_unpaid";
		$sql = "select * from vunpaid_patient a WHERE total_unpaid <> 0 $addsql order by total_unpaid";
    //echo "TEST: _sql: $_sql<br>sql: $sql<br>";
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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

		if($rs->EOF)
		{
			$kosong = "<tr bgcolor=\"#677E88\"> <td colspan=\"3\"><font color=\"maroon\"><em>Tidak ada Hutang Pasien</em></font></td></tr>";
			$tpl->assign(array(
											'row'=>'',
											'KOSONG'=>$kosong
											));
		}else{
			$tpl->assign('KOSONG','');
		}
		
		$num=(@intval($this->Q['row']))*$base->kcfg['maxnum'];
		$no=1;
		$total_hal=0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'=>$no+$num,
				'VNORM'=>'&nbsp;&nbsp;'.$this->get_medical_record_id($rs->fields['pid']),
				'PID'=>$rs->fields['pid'],
				'VNAMA'=>'&nbsp;<a href="?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&'.MYSID.'" >'.$rs->fields['nama'].'</a>',
				'VTOTAL'=>$this->format_money($base,$rs->fields['total_unpaid']).'&nbsp;&nbsp;'
												));
			$tpl->parseConcatDynamic('row');
			$total_hal += $rs->fields['total_unpaid'];
			$rs->moveNext();
			$no++;
		}

		//$total = $base->dbgetone("select SUM(total_unpaid)as total from c_vunpaid_patient a WHERE 1=1 $addsql");
		$total = $base->dbgetone("select SUM(total_unpaid)as total from vunpaid_patient a WHERE 1=1 $addsql");

    $tpl->assign(array(
	'NO'=>'NO',
	'NORM'=>$base->getLang('NO. REKAM MEDIS'),
	'NAMA'=>$base->getLang('NAMA PASIEN'),
	'TOTAL'=>$base->getLang('TOTAL HUTANG'),
	'TOT'=>$base->getLang('Total Semua Hutang'),
	'TOT_HAL'=>$base->getLang('Total Hutang Halaman ini'),
	'VTOTAL_HAL'=>$this->format_money($base,$total_hal),
	'VTOTAL'=>$this->format_money($base,$total),
  'SID'   => MYSID,
  'TIPE'  => $tipe
	));

	$this->tpl = $tpl;
}/*}}}*/

	function sub_tuslah_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('tuslah_list.html');

    $dp= new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));

		$date1 = $y.'-'.$m.'-'.$d;
		$date2 = $y2.'-'.$m2.'-'.$d2;

		if(mktime(0,0,0,$m,$d,$y) > mktime(0,0,0,$m2,$d2,$y2))
		{
			$this->errormsg = "Tanggal pertama Tidak boleh lebih besar dari tanggal kedua";
			return $this->sub_summary($base);
		}

    $tpl->Assign(array(
      'DAYS'   => $dp->get_combo_option_date($d),
      'MONTHS' => $dp->get_combo_option_month_long($m),
      'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      'DAYS2'  => $dp->get_combo_option_date($d2),
      'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'SID'    => MYSID,
			'INFO'=>$base->getLang('Summary Tuslah Transaksi Farmasi:').$dp->isodate2string($date1).$base->getLang(' -  ').$dp->isodate2string($date2),
			'LUAR'   => $base->getLang('Pasien Luar'),
			'DALAM'  => $base->getLang('Pasien Dalam'),
			'TUSLAH_TRANSAKSI_FARMASI'=>$base->getlang('TUSLAH TRANSAKSI FARMASI'),
			'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
			'Sampai'=>$base->getlang('Sampai'),
			'Lihat'=>$base->getlang('Lihat'),
			'TOTAL'  => 'Total',
    ));

		$date1 = $y.'-'.$m.'-'.$d;
		$date2 = $y2.'-'.$m2.'-'.$d2;

		if ($this->get_var('d') == '')
		{
			$tpl->defineDynamicBlock(array('ext'));
			$tpl->Assign('ext','');

			$this->tpl = $tpl;
			return;
		}

		$sql = "SELECT SUM(b.tuslah) AS jumlah FROM transaksi a,transaksi_d b 
						WHERE a.kode_trans=b.kode_trans AND DATE(a.tanggal) >= '$date1' AND DATE(a.tanggal) <= '$date2'" ;
		//pasien Luar
		$sql1 = $sql . " AND a.noreg IS NULL";
		$jluar = $base->dbGetOne($sql1);
		//pasien dalam
		$sql1 = $sql . " AND a.noreg IS NOT NULL";
		$jdalam = $base->dbGetOne($sql1);

    $tpl->Assign(array(
      'JDALAM'   => $this->format_money($base,($jdalam)),
      'JLUAR'    => $this->format_money($base,($jluar)),
      'VTOTAL'   => $this->format_money($base,($jluar+$jdalam)),
	  
		));

		$this->tpl = $tpl;
	}/*}}}*/

  function sub_potongan($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('summary_potongan_form.html');
    
    $dp= new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));

     $tpl->Assign(array(
      'DAYS'   => $dp->get_combo_option_date($d),
      'MONTHS' => $dp->get_combo_option_month_long($m),
      'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      'DAYS2'  => $dp->get_combo_option_date($d2),
      'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'ERRORMSG'=>$this->errormsg,
			'SUMMARY_POTONGAN'=>$base->getlang('Summary Potongan'),
			'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
			'Sampai'=>$base->getlang('Sampai'),
			'Lihat'=>$base->getlang('Lihat'),
			'SID'=>MYSID
    ));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_potongan_list($base)
  {
    $tpl = $base->_get_tpl('summary_potongan.html');
	$bul = array("","Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agust","Sept","Okt","Nov","Des");
	$start = $this->P['y']."-".$this->P['m']."-".$this->P['d'];
	$end   = $this->P['y2']."-".$this->P['m2']."-".$this->P['d2'];
	$sql = "SELECT 	SUM(a.potongan) as disc,a.bill_type 
			FROM 	bill_patient_row a, bill_patient b 
			WHERE 	(a.bill_type='f' or a.bill_type='d')
					AND b.bpid=a.bpid
					AND date(b.bill_date) BETWEEN '{$start}' AND '{$end}'
			GROUP BY a.bill_type";
	$rs  = $base->dbQuery($sql);
	while(!$rs->EOF)
	{
		switch($rs->fields['bill_type'])
		{
			case 'f' : $vfoc = $rs->fields['disc']; break;
			case 'd' : $vdisc = $rs->fields['disc']; break;
		}
		$rs->movenext();
	}
	$tpl->assign(array(
		'INFO'		=> $base->getLang('SUMMARY POTONGAN').":".$this->P['d'].' '.$bul[$this->P['m']].' '.$this->P['y'].' - '.$this->P['d2'].' '.$bul[$this->P['m2']].' '.$this->P['y2'],
		'DISC'		=> 'DISCOUNT',
		'FOC'		=> 'FOC',
		'START'		=> $start,
		'END'		=> $end,
		'TOTAL'		=> $base->getLang('TOTAL'),
		'VDISC'		=> $this->format_money($base,$vdisc),
		'VFOC'		=> $this->format_money($base,$vfoc),
		'VTOTAL'	=> $this->format_money($base,$vdisc + $vfoc),
		'SID'		=> MYSID,
	));
	$this->tpl = $tpl;
  }
  
  function sub_laporan_penggunaan_vaksin($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('laporan_penggunaan_vaksin.html');
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      $this->no_format_money = true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_penggunaan_vaksin.xls');

      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
    }
    
    #$base->db->debug =true;
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $tipe_rawat = $this->get_var('tipe_rawat',1);
    $status_bill = $this->get_var('status_bill');
    $tpl->assign(array(
          'tgl1'    => $tgl1,
          'tgl2'    => $tgl2,
          'sel_tipe1' => ($tipe_rawat=='1')?'selected="selected"':'',
          'sel_tipe2' => ($tipe_rawat=='2')?'selected="selected"':'',
          'sel_tipe0' => ($tipe_rawat=='0')?'selected="selected"':'',
          'sel_status0' => ($status_bill=='0')?'selected="selected"':'',
          'sel_status1' => ($status_bill=='1')?'selected="selected"':'',
          'sel_status2' => ($status_bill=='2')?'selected="selected"':'',
    ));
    
    if($status_bill=='1') $filter .=" AND a.bpid NOTNULL"; 
    
    if($status_bill=='2') $filter .=" AND a.bpid ISNULL";
    
    if($tipe_rawat=='1') $filter .=" AND d.is_inpatient='f'";
    
    if($tipe_rawat=='2') $filter .=" AND d.is_inpatient='t'";
    
    $sql = "SELECT a.input_date, d.pid, d.no_reg, CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien,
            	   a.description, a.sales_rs, a.numcount, a.bpid
            FROM bill_patient_row a
            INNER JOIN patient_tindakan b ON b.ptid=a.bill_id AND a.bphid=3
            INNER JOIN poly_tdk_list c ON c.ptiid=b.ptiid AND COALESCE(c.is_vaksin,'f')='t'
            INNER JOIN regpatient d ON d.regpid=a.regpid
            INNER JOIN person e ON d.pid=e.pid
            WHERE date(a.input_date) BETWEEN '$tgl1' AND '$tgl2' $filter
            ORDER BY a.input_date";
    
    if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    $base->kcfg['maxnum'] = 100;
    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    $l= "";
    $links = $p->getlinks("all","on");
    if(count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] ."&nbsp;&nbsp;"; 
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
                          
    if($rs->EOF) $tpl->assign('row','<tr><td colspan="7">Data tidak ditemukan !</td></tr>');
    
    $total = 0;
    while(!$rs->EOF)
    {
        $tpl->assignDynamic('row',array(
              'vtgl_input'  => date('d F Y',strtotime($rs->fields['input_date'])),
              'vno_reg'     => $rs->fields['no_reg'],
              'vrm'         => $rs->fields['pid'],
              'vnama_pasien'=> $rs->fields['nama_pasien'],
              'vvaksin'     => $rs->fields['description'],
              'vqty'        => $rs->fields['numcount'],
              'vnominal'    => $this->format_money($base,$rs->fields['sales_rs']) 
        ));
        
        $tpl->parseConcatDynamic('row');
        
        $total += $rs->fields['sales_rs'];
        $rs->movenext();
    }
    
    $tpl->assign(array(
          'vtotal' => $this->format_money($base,$total)
    ));
    
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
}
?>
