<?php
/**
 * rekapitulasi modul labotorium
 * @author farid
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class report extends laboratory
{
	var $tpl = "";
	var $modname = "Laboratory Report";
	var $page_msg = "";
	var $ltpid = "";
	
	//parameter 'base' is a caller class that extends base class
	function report(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("report: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("report: no submenu '$submenu' function");
    return $this;
	}/*}}}*/	
	
		/** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu qty*/
  function sub_controller($base)/*{{{*/
  { 
  	$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{	$func = "sub_$submenu";
			$this->$func($base);
		}
		else $this->sub_transaksi_apotek($base);
  }/*}}}*/
  
  function sub_report_order_lab($base)/*{{{*/
  {
		$tpl=$base->_get_tpl('report_order_lab.html');
		$dp = new dateparse;
		$xls = $this->get_var('xls');
		$aksi = $this->get_var('aksi');
		$is_inpatient = $this->get_var('is_inpatient');
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));		
		
		if ($xls=='yes') 
		{
			$tpl->defineDynamicBlock(array('row','xlshide'));
			$tpl->Assign('xlshide','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_order_lab_excel.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$newtpl     = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
		}
		else
    {
      $tpl->defineDynamicBlock(array('row'));
    }
		
	
		if($aksi=='yes')
		{
			$total = 0;
			$lastday = $this->_lastday($m, $y);			
			for($i=1;$i<=$lastday;$i++)
			{
				$tanggal = $y."-".$m."-".$i;
				$sql = "SELECT b.is_inpatient,COALESCE(COUNT(a.locid),0) as jml
									FROM laboratory_order_chem a
									LEFT JOIN regpatient b ON (a.regpid=b.regpid)
									WHERE date(a.order_date)='$y-$m-$i' AND b.is_inpatient='$is_inpatient'
									GROUP BY b.is_inpatient";
				$rs = $base->dbQuery($sql);
				
				$jumlah = ($rs->numRows()==0)?0:$rs->fields['jml'];
				$tipe_pasien = ($is_inpatient=='t')?'Rawat Inap':'Rawat Jalan';
				$total = $total + $jumlah;
				$tpl->assignDynamic('row',array(
						'vtanggal'	=>	$dp->dbtstamp2string($tanggal),
						'vjml'			=>	$jumlah,
						'vtipe'	=>	$tipe_pasien,
					));
				
				$tpl->parseConcatDynamic('row');
			}
		}
		else
		{
			$tpl->Assign('row','');
		}
		
		$tpl->Assign(array(
			'PERIODE'	=> $base->getlang('Periode'),
			'VTITLE' => $base->getLang('Laporan Rekapitulasi order lab per type kunjungan RJ / RI'),
			'TIPE'	=> $base->getLang('Tipe Kunjungan'),
			'TANGGAL'	=> $base->getLang('Tanggal'),
			'JML'	=> $base->getLang('Jumlah'),
			'SID'	=> MYSID,
      'SELECT_PATIENT_T'  => $is_inpatient == 't' ? 'selected=""' : '',
      'SELECT_PATIENT_F'  => $is_inpatient == 'f' ? 'selected=""' : '',
			'MONTH' => dateparse::get_combo_option_month_long($m),			
			'YEAR' => dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'VTOTAL' => $total,			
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
	
	function sub_report_biaya_labOld($base)/*{{{*/
  {
		$base->db->debug=1;
		$tpl=$base->_get_tpl('report_biaya_lab.html');
		$dp = new dateparse;
				
		$aksi = $this->get_var('aksi');
		$is_inpatient = $this->get_var('is_inpatient');
        //*closed by icep
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
        /*/
        $start	= $this->get_var('tgl1',date('01-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        list($s_d,$s_m,$s_y) = split("-",$start);
        list($e_d,$e_m,$e_y) = split("-",$end);
        echo "star:".$s_d."-".$s_m."-".$s_y."<br/>";
        echo "end:".$e_d."-".$e_m."-".$e_y."<br/>";
        $m= $s_m;
        $y= $e_y;
        //*/
		if ($this->get_var('xls')=='yes') 
		{
			$tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_biaya_lab_excel.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$newtpl     = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
		}
		else
    {
      $tpl->defineDynamicBlock(array('row'));
    }

		if($aksi=='yes')
		{
			/*$sql_coa = "SELECT DISTINCT ON (x.coaid, x.coaid_inpatient) x.coaid, x.coaid_inpatient
									FROM laboratory_param x, laboratory_order_chem_detail y 
									WHERE x.lpid=y.lpid";
			$rs_coa = $base->dbQuery($sql_coa);
			
			$coaRJ = $coaRI = "";
			if(!$rs_coa->EOF) while(!$rs_coa->EOF) {
					if($rs_coa->fields['coaid']) $coaRJ .= $rs_coa->fields['coaid'] . ',';
					if($rs_coa->fields['coaid_inpatient']) $coaRI .= $rs_coa->fields['coaid_inpatient'] . ',';
					$rs_coa->moveNext();
			}
			
			if(substr($coaRJ, strlen($coaRJ) - 1, 1) == ',') $coaRJ = substr($coaRJ, 0, strlen($coaRJ) - 1);
			if(substr($coaRI, strlen($coaRI) - 1, 1) == ',') $coaRI = substr($coaRI, 0, strlen($coaRI) - 1);*/
		
			$lastday = $this->_lastday($m, $y);			
			$total = 0;
			#if($coaRJ && $coaRI) 
                       
			for($i=1;$i<=$lastday;$i++)
			{
				$tanggal = $y."-".$m."-".$i;
                /*
				$sqlold = "
				SELECT SUM(y.rajal) as rajal, SUM(y.igd) as igd, SUM(y.ranap) as ranap
				FROM (
				--SELECT (CASE WHEN z.is_inpatient='f' THEN COALESCE(SUM(c.amount),0) ELSE 0 END) as rajal,
				--(CASE WHEN z.is_inpatient='t' THEN COALESCE(SUM(c.amount),0) ELSE 0 END) as ranap
				SELECT SUM(CASE WHEN z.is_inpatient='f' AND z.current_dept_nr<>18 THEN 
						(CASE WHEN COALESCE(c.ifirm_id,0) = 0 THEN 
							(CASE WHEN COALESCE(c.amount,0) = 0 AND COALESCE(c.real_amount,0) <> 0  THEN
								COALESCE(c.real_amount,0)
							ELSE
								COALESCE(c.amount,0) 
							END)
						ELSE 
							c.amount+c.potongan+c.discount 
						END) 
					    ELSE 
						0 
					    END) as rajal,
					SUM(CASE WHEN z.is_inpatient='f' AND z.current_dept_nr=18 THEN (CASE WHEN c.ifirm_id = 0 THEN COALESCE(c.amount,0) ELSE c.amount+c.potongan+c.discount END) ELSE 0 END) as igd,
											SUM(CASE WHEN z.is_inpatient='t' THEN (CASE WHEN c.ifirm_id = 0 THEN COALESCE(c.amount,0) ELSE c.amount+c.potongan+c.discount END) ELSE 0 END) as ranap
									FROM laboratory_order_chem_detail a
									LEFT JOIN laboratory_order_chem b ON (a.locid = b.locid)
									LEFT JOIN regpatient z ON (b.regpid=z.regpid)
									LEFT JOIN bill_patient_row c ON (c.bill_id = a.lodid AND c.bphid = 4)
									WHERE date(b.order_date)='$y-$m-$i'
                                    --WHERE date(b.order_date) BETWEEN '".$start."' AND '".$end."'
									
                                    --AND a.is_billed='t' 
									--AND a.lpid_parent IS NULL 
									--AND c.bphid = 4 
									GROUP BY z.is_inpatient, c.ifirm_id) y";
                */                    
				$sql = "select sum(aa.rajal) as rajal, 
                               sum(aa.igd) as igd, 
                               sum(aa.ranap) as ranap
                        from (select a.locid, a.pid, a.pasien, a.source,
                               b.amount, 
                               b.discount, 
                               (case when b.amount=0 then b.real_amount else 0 end) as real_amount, 
                               b.potongan,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr<>18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as rajal,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr=18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as igd,
                               (case when a.is_inpatient='t' then
                                     /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                           COALESCE(b.real_amount,0)
                                     ELSE
                                           COALESCE(b.amount,0)
                                     END)*/
                        	     COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                               else
                                     0
                               end) as ranap
                        from (select a.locid, '9000-' || b.pid as pid,
                               (case when c.pid=0 then b.nama_bebas else c.name_real end) as pasien,
                               (case when b.is_inpatient='f' then
                               d.name_short
                               else 
                               d.name_short || ' - ' ||
                               (select z.class_name
                               from hotel_bed x, hotel_room y, hotel_class z
                               where x.hbid=b.current_bed_nr and x.hrid=y.hrid and y.hcid=z.hcid)
                               end) as source, e.lodid, b.is_inpatient, b.current_dept_nr
                        from laboratory_order_chem a
                             join regpatient b on b.regpid=a.regpid
                             join person c on c.pid=b.pid
                             join department d on d.did=b.current_dept_nr
                             join laboratory_order_chem_detail e on e.locid=a.locid
                        where date(a.order_date) = '$y-$m-$i'
                        --WHERE date(a.order_date) BETWEEN '".$start."' AND '".$end."'
                        order by a.locid) a
                        left join bill_patient_row b on a.lodid=b.bill_id and b.bphid=4
                        ) aa";
				/*$sql = "SELECT * FROM
								(SELECT (SUM(credit) - SUM(debet)) as rajal
								FROM gl_trans a, gl_transdetail b
								WHERE a.gltid = b.gltid AND date(a.trans_date) = '$y-$m-$i' 
											AND coaid IN ($coaRJ) AND a.is_posted = true) as rajal
								,
								(SELECT (SUM(credit) - SUM(debet)) as ranap
								FROM gl_trans a, gl_transdetail b
								WHERE a.gltid = b.gltid AND date(a.trans_date) = '$y-$m-$i' 
											AND coaid IN ($coaRI) AND a.is_posted = true) as ranap";*/
									
				//echo "<pre>$sql</pre>";
				$rs = $base->dbQuery($sql);
				$igd = ($this->get_var('xls')=='yes')?$rs->fields['igd']:$this->format_money($base,$rs->fields['igd']);
				$rajal = ($this->get_var('xls')=='yes')?$rs->fields['rajal']:$this->format_money($base,$rs->fields['rajal']);
				$ranap = ($this->get_var('xls')=='yes')?$rs->fields['ranap']:$this->format_money($base,$rs->fields['ranap']);				
				$ranaprajal = ($this->get_var('xls')=='yes')?$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']:$this->format_money($base,$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']);
				$totigd = $totigd + $rs->fields['igd'];
				$totrajal = $totrajal + $rs->fields['rajal'];
				$totranap = $totranap + $rs->fields['ranap'];
				$tpl->assignDynamic('row',array(
						'vtanggal'	=>	$dp->dbtstamp2string($tanggal),
						'vranap'			=>	$ranap,
						'vrajal'			=>	$rajal,
						'vigd'			=>	$igd,
						'vranaprajal'			=>	$ranaprajal,
					));
				
				$tpl->parseConcatDynamic('row');
			}
		}
		else
		{
			$tpl->Assign('row','');
		}
		$tipe_pasien = ($is_inpatient=='t')?'Rawat Inap':'Rawat Jalan';
		$tpl->Assign(array(
			'PERIODE'	=> $base->getlang('Periode'),
			'TIPE'	=> $base->getLang('Tipe Kunjungan'),
			'VTITLE' => $base->getLang('Laporan Rekapitulasi Biaya Laboratorium Pasien '.$tipe_pasien.' per tanggal'),
			'TANGGAL'	=> $base->getLang('Tanggal'),
			'RAJAL'	=> $base->getLang('Rawat Jalan'),
			'RANAP'	=> $base->getLang('Rawat Inap'),
			'SUBTOTAL'	=> $base->getLang('Sub Total'),
			'SID'	=> MYSID,
			'MONTH' => dateparse::get_combo_option_month_long($m),			
			'YEAR' => dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'VTOTIGD' => $this->get_var('xls')=='yes' ? $totigd : $this->format_money($base,$totigd),
			'VTOTRAJAL' => $this->get_var('xls')=='yes' ? $totrajal : $this->format_money($base,$totrajal),
			'VTOTRANAP' => $this->get_var('xls')=='yes' ? $totranap : $this->format_money($base,$totranap),
			'VTOTAL' => $this->get_var('xls')=='yes' ? $totranap+$totrajal+$totigd : $this->format_money($base,$totranap+$totrajal+$totigd),
            //add icep
            'tgl1' => $start,
            'tgl2' => $end,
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
    
    // modif by icep 4-9-12
    function sub_report_biaya_lab($base)/*{{{*/
    {
		//$base->db->debug=1;
		$tpl=$base->_get_tpl('report_biaya_lab.html');
		$dp = new dateparse;
				
		$aksi = $this->get_var('aksi');
		$is_inpatient = $this->get_var('is_inpatient');
       
        $start	= $this->get_var('tgl1',date('01-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        list($s_d,$s_m,$s_y) = split("-",$start);
        list($e_d,$e_m,$e_y) = split("-",$end);

		if ($this->get_var('xls')=='yes') 
		{
			$tpl->defineDynamicBlock(array('row','xlshide'));
            $tpl->Assign('xlshide','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_biaya_lab_excel.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
		}
		else
        {
          $tpl->defineDynamicBlock(array('row'));
        }

		if($aksi=='yes')
		{         
            //ngecek tampil tanggal
            $total = 0;
            for ($date = mktime(0, 0, 0, $s_m, $s_d, $s_y); $date <= mktime(0, 0, 0, $e_m, $e_d, $e_y); $date += 24*60*60) {
                $tanggal = date('Y-m-d', $date);
                $sql2 = "select aa.tgl,sum(aa.rajal) as rajal, 
                               sum(aa.igd) as igd, 
                               sum(aa.ranap) as ranap
                        from (select a.tgl,a.locid, a.pid, a.pasien, a.source,
                               b.amount, 
                               b.discount, 
                               (case when b.amount=0 then b.real_amount else 0 end) as real_amount, 
                               b.potongan,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr<>18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as rajal,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr=18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as igd,
                               (case when a.is_inpatient='t' then
                                     /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                           COALESCE(b.real_amount,0)
                                     ELSE
                                           COALESCE(b.amount,0)
                                     END)*/
                        	     COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                               else
                                     0
                               end) as ranap
                        from (select date(a.order_date) as tgl,a.locid, '9000-' || b.pid as pid,
                               (case when c.pid=0 then b.nama_bebas else c.name_real end) as pasien,
                               (case when b.is_inpatient='f' then
                               d.name_short
                               else 
                               d.name_short || ' - ' ||
                               (select z.class_name
                               from hotel_bed x, hotel_room y, hotel_class z
                               where x.hbid=b.current_bed_nr and x.hrid=y.hrid and y.hcid=z.hcid)
                               end) as source, e.lodid, b.is_inpatient, b.current_dept_nr
                        from laboratory_order_chem a
                             join regpatient b on b.regpid=a.regpid
                             join person c on c.pid=b.pid
                             join department d on d.did=b.current_dept_nr
                             join laboratory_order_chem_detail e on e.locid=a.locid
                        WHERE date(a.order_date) BETWEEN '".$start."' AND '".$end."'
                        order by a.locid) a
                        left join bill_patient_row b on a.lodid=b.bill_id and b.bphid=4
                        ) aa GROUP BY aa.tgl ORDER BY aa.tgl";
                $sql = "select sum(aa.rajal) as rajal, 
                               sum(aa.igd) as igd, 
                               sum(aa.ranap) as ranap
                        from (select a.locid, a.pid, a.pasien, a.source,
                               b.amount, 
                               b.discount, 
                               (case when b.amount=0 then b.real_amount else 0 end) as real_amount, 
                               b.potongan,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr<>18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as rajal,
                               (case when a.is_inpatient='f' then 
                                     (case when a.current_dept_nr=18 then
                                           /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                                 COALESCE(b.real_amount,0)
                                           ELSE
                                                 COALESCE(b.amount,0)
                                           END)*/
                        		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                     else
                                           0
                                     end)
                               else 
                                     0
                               end) as igd,
                               (case when a.is_inpatient='t' then
                                     /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                           COALESCE(b.real_amount,0)
                                     ELSE
                                           COALESCE(b.amount,0)
                                     END)*/
                        	     COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                               else
                                     0
                               end) as ranap
                        from (select a.locid, '9000-' || b.pid as pid,
                               (case when c.pid=0 then b.nama_bebas else c.name_real end) as pasien,
                               (case when b.is_inpatient='f' then
                               d.name_short
                               else 
                               d.name_short || ' - ' ||
                               (select z.class_name
                               from hotel_bed x, hotel_room y, hotel_class z
                               where x.hbid=b.current_bed_nr and x.hrid=y.hrid and y.hcid=z.hcid)
                               end) as source, e.lodid, b.is_inpatient, b.current_dept_nr
                        from laboratory_order_chem a
                             join regpatient b on b.regpid=a.regpid
                             join person c on c.pid=b.pid
                             join department d on d.did=b.current_dept_nr
                             join laboratory_order_chem_detail e on e.locid=a.locid
                        where date(a.order_date) = '".$tanggal."'
                        order by a.locid) a
                        left join bill_patient_row b on a.lodid=b.bill_id and b.bphid=4
                        ) aa";
                $rs		= $base->db->Execute($sql);  
                //echo "<pre>".$sql."</pre>";
           
				$igd = ($this->get_var('xls')=='yes')?$rs->fields['igd']:$this->format_money($base,$rs->fields['igd']);
				$rajal = ($this->get_var('xls')=='yes')?$rs->fields['rajal']:$this->format_money($base,$rs->fields['rajal']);
				$ranap = ($this->get_var('xls')=='yes')?$rs->fields['ranap']:$this->format_money($base,$rs->fields['ranap']);				
				$ranaprajal = ($this->get_var('xls')=='yes')?$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']:$this->format_money($base,$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']);
				$totigd = $totigd + $rs->fields['igd'];
				$totrajal = $totrajal + $rs->fields['rajal'];
				$totranap = $totranap + $rs->fields['ranap'];
				$tpl->assignDynamic('row',array(
						'vtanggal'	  =>	$dp->dbtstamp2string($tanggal),
                        //'vtanggal'	  =>	$tanggal,//$rs->fields['tgl'],
						'vranap'	  =>	$ranap,
						'vrajal'	  =>	$rajal,
						'vigd'		  =>	$igd,
						'vranaprajal' =>	$ranaprajal,
					));
				
				$tpl->parseConcatDynamic('row');
                
            } //end for
		}
		else
		{
			$tpl->Assign('row','');
		}
		$tipe_pasien = ($is_inpatient=='t')?'Rawat Inap':'Rawat Jalan';
		$tpl->Assign(array(
			'PERIODE'	   => $base->getlang('Periode'),
			'TIPE'	       => $base->getLang('Tipe Kunjungan'),
			'VTITLE'       => $base->getLang('Laporan Rekapitulasi Biaya Laboratorium Pasien '.$tipe_pasien.' per tanggal'),
			'TANGGAL'	   => $base->getLang('Tanggal'),
			'RAJAL'	       => $base->getLang('Rawat Jalan'),
			'RANAP'	       => $base->getLang('Rawat Inap'),
			'SUBTOTAL'	   => $base->getLang('Sub Total'),
			'SID'	       => MYSID,
			//'MONTH'        => dateparse::get_combo_option_month_long($m),			
			//'YEAR'         => dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'VTOTIGD'      => $this->get_var('xls')=='yes' ? $totigd : $this->format_money($base,$totigd),
			'VTOTRAJAL'    => $this->get_var('xls')=='yes' ? $totrajal : $this->format_money($base,$totrajal),
			'VTOTRANAP'    => $this->get_var('xls')=='yes' ? $totranap : $this->format_money($base,$totranap),
			'VTOTAL'       => $this->get_var('xls')=='yes' ? $totranap+$totrajal+$totigd : $this->format_money($base,$totranap+$totrajal+$totigd),
            //add icep
            'tgl1'         => $start,
            'tgl2'         => $end,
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
    
    
    // modif by icep 4-4-12
    function sub_report_biaya_lab2($base)/*{{{*/
    {
		//$base->db->debug=1;
		$tpl=$base->_get_tpl('report_biaya_lab.html');
		$dp = new dateparse;
				
		$aksi = $this->get_var('aksi');
		$is_inpatient = $this->get_var('is_inpatient');
       
        $start	= $this->get_var('tgl1',date('01-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        list($s_d,$s_m,$s_y) = split("-",$start);
        list($e_d,$e_m,$e_y) = split("-",$end);

		if ($this->get_var('xls')=='yes') 
		{
			$tpl->defineDynamicBlock(array('row','xlshide'));
            $tpl->Assign('xlshide','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_biaya_lab_excel.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
		}
		else
        {
          $tpl->defineDynamicBlock(array('row'));
        }

		if($aksi=='yes')
		{
            $sql = "select aa.tgl,sum(aa.rajal) as rajal, 
                           sum(aa.igd) as igd, 
                           sum(aa.ranap) as ranap
                    from (select a.tgl,a.locid, a.pid, a.pasien, a.source,
                           b.amount, 
                           b.discount, 
                           (case when b.amount=0 then b.real_amount else 0 end) as real_amount, 
                           b.potongan,
                           (case when a.is_inpatient='f' then 
                                 (case when a.current_dept_nr<>18 then
                                       /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                             COALESCE(b.real_amount,0)
                                       ELSE
                                             COALESCE(b.amount,0)
                                       END)*/
                    		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                 else
                                       0
                                 end)
                           else 
                                 0
                           end) as rajal,
                           (case when a.is_inpatient='f' then 
                                 (case when a.current_dept_nr=18 then
                                       /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                             COALESCE(b.real_amount,0)
                                       ELSE
                                             COALESCE(b.amount,0)
                                       END)*/
                    		   COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                                 else
                                       0
                                 end)
                           else 
                                 0
                           end) as igd,
                           (case when a.is_inpatient='t' then
                                 /*(CASE WHEN COALESCE(b.amount,0) = 0 AND COALESCE(b.real_amount,0) <> 0  THEN
                                       COALESCE(b.real_amount,0)
                                 ELSE
                                       COALESCE(b.amount,0)
                                 END)*/
                    	     COALESCE(b.amount,0)+COALESCE(b.potongan,0)
                           else
                                 0
                           end) as ranap
                    from (select date(a.order_date) as tgl,a.locid, '9000-' || b.pid as pid,
                           (case when c.pid=0 then b.nama_bebas else c.name_real end) as pasien,
                           (case when b.is_inpatient='f' then
                           d.name_short
                           else 
                           d.name_short || ' - ' ||
                           (select z.class_name
                           from hotel_bed x, hotel_room y, hotel_class z
                           where x.hbid=b.current_bed_nr and x.hrid=y.hrid and y.hcid=z.hcid)
                           end) as source, e.lodid, b.is_inpatient, b.current_dept_nr
                    from laboratory_order_chem a
                         join regpatient b on b.regpid=a.regpid
                         join person c on c.pid=b.pid
                         join department d on d.did=b.current_dept_nr
                         join laboratory_order_chem_detail e on e.locid=a.locid
                    --where date(a.order_date) = '$y-$m-$i'
                    WHERE date(a.order_date) BETWEEN '".$start."' AND '".$end."'
                    order by a.locid) a
                    left join bill_patient_row b on a.lodid=b.bill_id and b.bphid=4
                    ) aa GROUP BY aa.tgl ORDER BY aa.tgl";
            $rs		= $base->db->Execute($sql);  
            //echo "<pre>".$sql."</pre>";
            
            if($rs->EOF)
			{
				$tpl->assign('row' , '<tr align="center"><td colspan="5">tidak ada data</td></tr>');
			}
            //ngecek tampil tanggal
            for ($date = mktime(0, 0, 0, $s_m, $s_d, $s_y); $date <= mktime(0, 0, 0, $e_m, $e_d, $e_y); $date += 24*60*60) {
            
                $tanggal = date('Y-m-d', $date);
            //}
            if ($tanggal!=$rs->fields['tgl']){
                $tpl->assignDynamic('row',array(
						'vtanggal'	  =>	$dp->dbtstamp2string($tanggal),
						'vranap'	  =>	'0',
						'vrajal'	  =>	'0',
						'vigd'		  =>	'0',
						'vranaprajal' =>	'0',
					));
            }else{
            while(!$rs->EOF)
			{		
	            
                
                $total = 0;
				$igd = ($this->get_var('xls')=='yes')?$rs->fields['igd']:$this->format_money($base,$rs->fields['igd']);
				$rajal = ($this->get_var('xls')=='yes')?$rs->fields['rajal']:$this->format_money($base,$rs->fields['rajal']);
				$ranap = ($this->get_var('xls')=='yes')?$rs->fields['ranap']:$this->format_money($base,$rs->fields['ranap']);				
				$ranaprajal = ($this->get_var('xls')=='yes')?$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']:$this->format_money($base,$rs->fields['ranap']+$rs->fields['rajal']+$rs->fields['igd']);
				$totigd = $totigd + $rs->fields['igd'];
				$totrajal = $totrajal + $rs->fields['rajal'];
				$totranap = $totranap + $rs->fields['ranap'];
				$tpl->assignDynamic('row',array(
						'vtanggal'	  =>	$dp->dbtstamp2string($rs->fields['tgl']),
                        //'vtanggal'	  =>	$tanggal,//$rs->fields['tgl'],
						'vranap'	  =>	$ranap,
						'vrajal'	  =>	$rajal,
						'vigd'		  =>	$igd,
						'vranaprajal' =>	$ranaprajal,
					));
				
				$tpl->parseConcatDynamic('row');
                $rs->moveNext();
                }
            }//end while
            } //end for
		}
		else
		{
			$tpl->Assign('row','');
		}
		$tipe_pasien = ($is_inpatient=='t')?'Rawat Inap':'Rawat Jalan';
		$tpl->Assign(array(
			'PERIODE'	   => $base->getlang('Periode'),
			'TIPE'	       => $base->getLang('Tipe Kunjungan'),
			'VTITLE'       => $base->getLang('Laporan Rekapitulasi Biaya Laboratorium Pasien '.$tipe_pasien.' per tanggal'),
			'TANGGAL'	   => $base->getLang('Tanggal'),
			'RAJAL'	       => $base->getLang('Rawat Jalan'),
			'RANAP'	       => $base->getLang('Rawat Inap'),
			'SUBTOTAL'	   => $base->getLang('Sub Total'),
			'SID'	       => MYSID,
			//'MONTH'        => dateparse::get_combo_option_month_long($m),			
			//'YEAR'         => dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'VTOTIGD'      => $this->get_var('xls')=='yes' ? $totigd : $this->format_money($base,$totigd),
			'VTOTRAJAL'    => $this->get_var('xls')=='yes' ? $totrajal : $this->format_money($base,$totrajal),
			'VTOTRANAP'    => $this->get_var('xls')=='yes' ? $totranap : $this->format_money($base,$totranap),
			'VTOTAL'       => $this->get_var('xls')=='yes' ? $totranap+$totrajal+$totigd : $this->format_money($base,$totranap+$totrajal+$totigd),
            //add icep
            'tgl1'         => $start,
            'tgl2'         => $end,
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
     function sub_act_simpan_no_rujukan($base)/*{{{*/
     {
        
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $no_acuan = $this->get_var('no_acuan');
        $desc = $this->get_var('desc');
        $is_rad = $this->get_var('is_rad');
        $is_tdk = $this->get_var('is_tdk');
        $tahun = date('Y');
        $no_rujukan = $this->get_var('no_rujukan');
        
        $sql_insert_no_rujukan = "INSERT INTO no_rujukan (no_rujukan, no_order, regpid, create_id, modify_id, kategori, tahun)VALUES('".$no_rujukan."','".$no_acuan."','".$regpid."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."','".$desc."','".$tahun."')";
        $rs =$base->dbquery($sql_insert_no_rujukan);
        
        if($rs){
            die("<script language='javascript'>
                window.location.replace('?mod=print_pemeriksaan_rujukan&action=print&pid=".$pid."&regpid=".$regpid."&no_acuan=".$no_acuan."&desc=".$desc."&is_print=t&is_rad=".$is_rad."&is_tdk=".$is_tdk."&".MYSID."');
                </script>");
        }else{
            die("Kesalahan Insert");
        }
     }/*}}}*/  
	 function sub_print_rujukan($base)/*{{{*/
     {
        //$base->db->debug=true;
        #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        $is_print = $this->get_var('is_print');
        $desc = $this->get_var('desc');
        $regpid = $this->get_var('regpid');
        $pid = $this->get_var('pid');
        $is_rad = $this->get_var('is_rad');
        $is_tdk = $this->get_var('is_tdk');
        $tpl=$base->_get_tpl('print_pemeriksaan_rujukan.html'); 
        
        $dp = new DateParse;
        $nama_fap_manager = $base->dbGetOne("Select data from configs where confname='fap_manager' ");
        $nama_direktur_pusat= $base->dbGetOne("Select data from configs where confname='nama_direktur' ");
        $nama_rs = $base->dbGetOne("Select data from configs where confname='company_name' ");
        $kota = ucwords(strtolower($base->dbGetOne("Select data from configs where confname='city' ")));
        $waktu =date("N, j - n - Y");
                                                        
        $array_hari = array(1=>'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu');
        $hari = $array_hari[date('N')];
                                                                        
        $array_bulan = array(1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','Novemer','Desember');
        $bulan = $array_bulan[date('n')];
                                                                                        
        $tgl = date('j');
        $thn = date('Y'); 
                                                                                                        
        $VTGL =$kota.", ".$hari." ".$tgl." ".$bulan." ".$thn ;
                                                                                                                
        if ($is_rad=='t') {
		$up_to = "Up, Bagian Radiologi";
		$sql = "SELECT a.roid as lodid, b.romid as locid, TO_CHAR(b.tgl_order,'DD-MM-YYYY') as order_date,
				UPPER((CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END)) AS name_real,
				(CASE WHEN c.pid=0 THEN age(c.lahir_bebas) ELSE age(d.date_birth) END) AS umur ,
				(CASE WHEN c.pid=0 THEN DATE(c.lahir_bebas) ELSE date(d.date_birth) END) as tgl_lhr,
				b.regpid, c.pid, d.sex, f.jenis_periksa as lpname, e.nama_supp, e.kota_supp   
			FROM radiologi_order a
				LEFT JOIN radiologi_order_mst b ON (a.romid=b.romid)
				LEFT JOIN radiologi_setup f ON (a.rsid=f.rsid)
				LEFT JOIN regpatient c ON (a.regpid=c.regpid)
				LEFT JOIN person d ON (c.pid=d.pid)
				LEFT JOIN mst_supplier e ON (a.kode_supp=e.kode_supp)
			WHERE a.kode_supp NOTNULL
				AND c.pid = {$pid} AND c.regpid = {$regpid}
			ORDER BY order_date DESC";
	} else if ($is_tdk=='t') {
			$up_to = "Up, Pemeriksaan Tindakan";
			$sql = "SELECT UPPER((CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END)) as name_real,
						(CASE WHEN c.pid=0 THEN age(c.lahir_bebas) ELSE age(d.date_birth) END) AS umur ,
						(CASE WHEN c.pid=0 THEN DATE(c.lahir_bebas) ELSE date(d.date_birth) END) as tgl_lhr,
						d.sex, b.tdkname as lpname, e.nama_supp, e.kota_supp   
					FROM patient_tindakan a
						LEFT JOIN poly_tdk_list b ON (b.ptiid=a.ptiid)
						LEFT JOIN poly_tdk_sub f ON (b.ptsid=f.ptsid)
						LEFT JOIN regpatient c ON (a.regpid=c.regpid)
						LEFT JOIN person d ON (c.pid=d.pid)
						LEFT JOIN mst_supplier e ON (a.kode_supp=e.kode_supp)
					WHERE a.kode_supp NOTNULL
						AND c.pid = {$pid} AND c.regpid = {$regpid}";
	}  else {
		$up_to = "Up, Bagian Laboratorium";                                                                                                                     
		$sql = "SELECT b.lodid,c.locid,TO_CHAR(c.order_date,'DD-MM-YYYY') as order_date,
				TO_CHAR(c.sampling_date,'DD-MM-YYYY') as sampling_date,d.regpid,d.pid,
                       		d.modify_id,CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS name_real, 
				CASE WHEN d.pid=0 THEN age(d.lahir_bebas) ELSE age(e.date_birth) END AS umur ,
				CASE WHEN d.pid=0 THEN DATE(d.lahir_bebas) ELSE date(e.date_birth) END as tgl_lhr,e.sex, f.lpname, g.nama_supp,g.kota_supp
                       	FROM laboratory_order_chem_detail b,laboratory_order_chem c,regpatient d,person e, laboratory_param f, mst_supplier g
                       	WHERE b.locid=c.locid AND c.regpid=d.regpid AND d.pid=e.pid AND b.kode_supp NOTNULL AND f.lpid=b.lpid 
				AND g.kode_supp=b.kode_supp AND d.pid = {$pid} AND d.regpid = {$regpid}  
		       	ORDER BY c.order_date desc";
	}
                                                                                                                        
        $rs = $base->db->Execute($sql);
                                                                                                                                
        $sex = $rs->fields['sex'];
                                                                                                                                        
        if($sex == 'm'){
        $sex = 'L';
        }else{
        $sex = 'P';
        }
        $umur = str_replace(array('years','year','mons','mon','days','day'),array('Tahun','Tahun','Bulan','Bulan','Hari','Hari'),$rs->fields['umur']);
        
        $no_rujukan = $base->dbGetOne("SELECT max(a.no_rujukan) FROM no_rujukan a WHERE a.kategori = '".$desc."' AND a.tahun = '".DATE('Y')."'");
        //echo "SELECT max(a.no_rujukan) FROM no_rujukan a WHERE a.tahun = '".DATE('Y')."'";
        //                                                                                                                                                
        //$bln_lahir = $base->dbGetOne("SELECT EXTRACT(month FROM date_birth) FROM person WHERE pid='".$pid."'");
        $bln_lahir = date("m");
        
        switch ($bln_lahir) {
        case 1: $bln_lahir = I; break;
        case 2: $bln_lahir = II; break;
        case 3: $bln_lahir = III; break;
        case 4: $bln_lahir = IV; break;
        case 5: $bln_lahir = V; break;
        case 6: $bln_lahir = VI; break;
        case 7: $bln_lahir = VII; break;
        case 8: $bln_lahir = VIII; break;
        case 9: $bln_lahir = IX; break;
        case 10: $bln_lahir = X; break;
        case 11: $bln_lahir = XI; break;
        case 12: $bln_lahir = XII; break;
        }                                                                                                                                                                         
        //informasi rs
        while(!$rs->EOF)
        {
            $param .= $rs->fields['lpname'].', ';
            $rs->movenext();
        }
        
        $rs->movefirst();
        $param = trim($param,', ');
        if($is_print == 'f'){
            $no_rujukan2 = intval($no_rujukan) + 1;
        }else{
            $no_rujukan2 = intval($no_rujukan);
        }
        
        $style1 = "";
        $style2 = "";
        if($is_print=='f'){
                $style1 = "style=display:none";
                $style2 = "";  
        }else{
                $style2 = "style=display:none";
                $style1 = "";  
        }
        $alamat = substr($base->dbGetOne("Select data from configs where confname='company_address'"),0,37);
        $kode_pos = $kota." ".$base->dbGetOne("Select data from configs where confname='kode_pos'")." ".ucwords(strtolower($base->dbGetOne("Select data from configs where confname='provinsi'")))." - INDONESIA";
        $telepon = $base->dbGetOne("Select data from configs where confname='company_phone'");
        $fax = $base->dbGetOne("Select data from configs where confname='company_fax'");
        $tpl->assign(array(
    
        'VLOGO'     => $base->dbGetOne("Select data from configs where confname='logo_print' "),
        'BAGIAN LABORATORIUM' => $up_to,
        'PERIHAL' => $base->getlang('GUARANTEE LETTER'),
        'LAMP' => $base->getlang('2 (Dua) Halaman'),
        'VTGL' => $VTGL,
        'NAMARUMAHSAKIT' => ucwords(strtolower($nama_rs)).".",
        'VRUMAHSAKIT' =>  ucwords(strtolower($rs->fields['nama_supp'])),
        'VALAMATRUMAHSAKIT' =>  ucwords(strtolower($rs->fields['kota_supp'])),
        'VNAMA' =>  ucwords(strtolower($rs->fields['name_real']))." (".$sex.")",
        'VTGLLAHIR' => $dp->isodate2stringina($rs->fields['tgl_lhr']). " (".$umur.")",
        'VFAP' => $nama_fap_manager,
        'NO_SURAT'        => $no_rujukan2 .'/REF/CH/'.$bln_lahir.'/'.DATE('Y'),
        'VPEMERIKSAAN' => $rs->fields['lpname'],
        'VDIREKTUR' => $nama_direktur_pusat,
        'ALAMAT'=> $alamat,
        'KODEPOS'=> $kode_pos,
        'TELEPON'=> $telepon,
        'FAX'=> $fax,
        'REGPID'=> $regpid,
        'PID'=> $pid,
        'NO_ACUAN'=> $this->get_var('no_acuan'),
        'DESC'=> $this->get_var('desc'),
        'IS_PRINT'=> $this->get_var('is_print'),
        'NO_RUJUKAN'=> intval($no_rujukan) + 1,
        'STYLE1'=> $style1,
        'STYLE2'=> $style2,
        //'NO_RUJUKAN2'=> intval($no_rujukan) - 1,
        'VPARAM'    => ucwords(strtolower($param)),
        'IS_RAD'    => $is_rad,
        'IS_TDK'    => $is_tdk,
        'VKET_TAHU' => $base->getLang('Manager Unit/Kepala Unit'),
        ));
          
    $this->tpl = $tpl;
    
    }/*}}}*/
    

function sub_report_lab_rujukan($base)
	{
		if($this->get_var('is_excel') == 't')
		{
			$tpl = $base->_get_tpl('report_lab_rujukan_excel.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_lab_rujukan.xls');
		}
		else
		{
			$tpl=$base->_get_tpl('report_lab_rujukan.html');
		}
		#$base->db->debug =true;
		$pid = preg_replace("/\D/","",$this->get_var('nm_rm'));			
		$locid =@intval($this->get_var('locid'));
		$name_real =strtolower($this->get_var('name_real'));
		$vcb_supp = $this->get_var('kode_supp');
		$tpl ->defineDynamicBlock('row');
		
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        
        
		$sql = "SELECT b.lodid,c.locid,TO_CHAR(c.order_date,'DD-MM-YYYY') as order_date,TO_CHAR(c.sampling_date,'DD-MM-YYYY') as sampling_date,d.regpid,d.pid,
				d.modify_id,e.name_real , f.lpname, g.nama_supp, h.ifirm_name
                FROM laboratory_order_chem_detail b
                INNER JOIN laboratory_order_chem c ON b.locid=c.locid
                INNER JOIN regpatient d ON c.regpid=d.regpid
                INNER JOIN person e ON d.pid=e.pid
                INNER JOIN laboratory_param f ON f.lpid=b.lpid
                INNER JOIN mst_supplier g ON g.kode_supp=b.kode_supp
                LEFT JOIN insurance_firm h ON (h.ifirm_id=d.ifirm_id)
				WHERE b.kode_supp NOTNULL   
         and date(c.order_date) between '{$tgl1}' and '$tgl2'";
		
		if ($pid != '')$sql .= " AND d.pid = '{$pid}'";
		if ($locid != '')$sql .= " AND c.locid = '{$locid}'";
		if ($name_real != '')$sql .= " AND ((LOWER(e.name_real) LIKE '%%{$name_real}%%') OR (LOWER(d.nama_bebas) LIKE '%%{$name_real}%%'))";
		if ($vcb_supp != '') $sql.=" AND b.kode_supp='{$vcb_supp}' ";
		$sql .= " ORDER BY c.order_date desc";
		$image_print = "<img src ='images/print16x16_green.png' alt='Print Data' />";		
		
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('is_excel') == 't')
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
			
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
					'VNO'			=> "",
					'VTGL_ORDER'	=> "",
					'VTGL_SAMPLING'	=> "",
					'VNO_RM'		=> "",
					'VNAMA'			=> "",
					'VNO_REGISTRASI'=> "",
					'VNO_ORDER'		=> "",
					'VPEMERIKSAAN'	=> "",
					'VORDER'		=> "",
					'VRUJUKAN'		=> "",
					'VFUNGSI'		=>"",
			
			));
		}
		$i=1;
		
		while(!$rs->EOF)
		{
		    
            $data_bill = $base->dbQuery("SELECT a.bpid, (b.total_amount + b.total_discount) AS total_tagihan FROM bill_patient_row a, bill_patient b WHERE a.bpid=b.bpid AND a.bphid=4 AND a.bill_id=".$rs->fields['lodid']);
            
            $bpid = ($data_bill->fields['bpid']=='')?-1:$data_bill->fields['bpid'];
            
            //pembayaran selain penjamin asuransi & piutang karyawan
    		$sql = "SELECT SUM(a.amount) FROM bill_patient_payment a WHERE a.bpid=".$bpid . " and a.pay_type NOT IN(3,10)";
    		$payment = $base->dbGetOne($sql);
    		
    		//Pembayaran dari AR setelah dikurangi diskon/credit note AR
    		$sql = "SELECT dp_reversed, diskon_amount FROM gl_ar_ap_jo WHERE bpid=".$bpid;
            $status_piutang = $base->dbQuery($sql);
            $payment = $payment + $status_piutang->fields['dp_reversed'];
            
            //Cek settle piutang karyawan
            $pembayaran_piutang_karyawan = $base->dbgetOne("SELECT SUM(settled_amount) FROM bill_patient_payment WHERE pay_type=10 AND bpid=".$bpid);
            
            $payment = $payment + $pembayaran_piutang_karyawan;
            
    		$total_tagihan = $data_bill->fields['total_tagihan'] -  $status_piutang->fields['diskon_amount'];
            
    		if($payment)
    		{
    		  if($payment!=0 && $total_tagihan!=0)
    			  $percent = ($payment/$total_tagihan);
    		}
    		else
    		{
    			$percent=0;
    		}
    	  	
    		$percent=round((100*$percent),2);
        
            if($percent<100) $warna='style="background:#FBE8FC; color: red;"';
            else
            $warna='';
               
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
			$vpid = $rs->fields['pid'];
			$tpl->assignDynamic('row',array(
					'VNO'			=> $i,
					'VTGL_ORDER'	=> $rs->fields['order_date'],
					'VTGL_SAMPLING'	=> $rs->fields['sampling_date'],
					'VNO_RM'		=> $vno_pid,
					'VNAMA'			=> $vnama,
					'VNO_REGISTRASI'=> $this->get_admit_id($rs->fields['regpid']),
					'VNO_ORDER'		=> $rs->fields['locid'],
                    'VSTATUS_BAYAR' => $status_bayar,
					'VPEMERIKSAAN'	=> $rs->fields['lpname'],
					'VORDER'		=> $base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['modify_id']}"),
					'PID'           => $vpid,
                    'REGPID'        => $rs->fields['regpid'],         
                    'VRUJUKAN'		=> $rs->fields['nama_supp'],
					'VFUNGSI'		=> $image_print,
                    'vlegend'       => $warna,
                    'VPERSEN'       => $this->format_money($base,$percent),
                    'VTAGIHAN'      => $this->format_money($base,$total_tagihan),
                    'VBAYAR'        => $this->format_money($base,$payment),
                    'VPENJAMIN'     => $rs->fields['ifirm_name']
			));
		
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->moveNext();
		}
		
		$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t'");      
		$cb_supp = $rs_supp->getMenu2('kode_supp'.$rschild->fields['lodid'],$vcb_supp,true,false,0,'class="textbox" id="kode_supp'.$rschild->fields['lodid'].'" onchange="getKodeBrg(\''.$rschild->fields['lpid'].'\',this,\''.$rschild->fields['lodid'].'\')"');
		
    
		$tpl->assign(array(
      'VTGL1'   => $tgl1,
      'VTGL2'   => $tgl2,
			'TITLE_LIST_ORDER_RUJUKAN'	=>$base->getLang('List Order Rujukan'),
			'NO'						=>$base->getLang('No'),
			'NO_RM'						=>$base->getLang('No.RM'),
            'STATUS_BAYAR'						=>$base->getLang('Status Bayar'),
			'TGL_ORDER'					=>$base->getLang('Tanggal Order'),
			'TGL_SAMPLING'				=> $base->getLang('Sampling'),
			'NAMA'						=>$base->getLang('Nama'),
			'NO_REGISTRASI'				=>$base->getLang('No.Registrasi'),
			'NO_ORDER'					=>$base->getLang('No.Order'),
			'TYPE_KUN'					=>$base->getLang('Tipe Kunjungan'),
			'CARI_RM'					=>$base->getLang('No.Rekam Medis'),
			'CARI_LOCID'				=>$base->getLang('No.Order'),
			'CARI_NAMA'					=>$base->getLang('Nama Pasien'),
			'CARI_SUPP'					=>$base->getLang('Lab Rujukan'),
			'FIND'						=>$base->getLang('Cari'),
			'JENIS_PASIEN'				=>$base->getLang('Jenis Pasien'),
			'PEMERIKSAAN'				=>$base->getlang('Pemeriksaan'),
			'ORDER'						=>$base->getLang('Order By'),
			'Detail'					=>$base->getLang('Detail'),
			'Permintaan_Cito'			=>$base->getLang('Permintaan_Cito'),
			'RUJUKAN'					=>$base->getLang('Lab Rujukan'),
			'VCARI_RM'					=>$pid,
			'VCARI_LOCID'				=>$this->get_var('locid'),
			'VCARI_NAMA'				=>$name_real,
			'VCAR_SUPP'					=>$cb_supp,
		        'FUNGSI'            =>$base->getLang('FUNGSI'),
			
		        'SID'						=> MYSID
		));
		
		$this->tpl = $tpl;
	}

	function sub_report_lab_rujukan_10April2014($base)
	{
		if($this->get_var('is_excel') == 't')
		{
			$tpl = $base->_get_tpl('report_lab_rujukan_excel.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_lab_rujukan.xls');
		}
		else
		{
			$tpl=$base->_get_tpl('report_lab_rujukan.html');
		}
		
		$pid = preg_replace("/\D/","",$this->get_var('nm_rm'));			
		$locid =@intval($this->get_var('locid'));
		$name_real =strtolower($this->get_var('name_real'));
		$vcb_supp = $this->get_var('kode_supp');
		$tpl ->defineDynamicBlock('row');
		
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        
        
		$sql = "SELECT b.lodid,c.locid,TO_CHAR(c.order_date,'DD-MM-YYYY') as order_date,TO_CHAR(c.sampling_date,'DD-MM-YYYY') as sampling_date,d.regpid,d.pid,
				d.modify_id,e.name_real , f.lpname, g.nama_supp
                FROM laboratory_order_chem_detail b,laboratory_order_chem c,regpatient d,person e, laboratory_param f, mst_supplier g
				 WHERE b.locid=c.locid AND c.regpid=d.regpid AND d.pid=e.pid AND b.kode_supp NOTNULL AND f.lpid=b.lpid AND g.kode_supp=b.kode_supp 
         and date(c.order_date) between '{$tgl1}' and '$tgl2'";
		
		if ($pid != '')$sql .= " AND d.pid = '{$pid}'";
		if ($locid != '')$sql .= " AND c.locid = '{$locid}'";
		if ($name_real != '')$sql .= " AND ((LOWER(e.name_real) LIKE '%%{$name_real}%%') OR (LOWER(d.nama_bebas) LIKE '%%{$name_real}%%'))";
		if ($vcb_supp != '') $sql.=" AND b.kode_supp='{$vcb_supp}' ";
		$sql .= " ORDER BY c.order_date desc";
		$image_print = "<img src ='images/print16x16_green.png' alt='Print Data' />";		
		
        if($this->get_var('is_excel') == 't')
		{
			$rs  = $base->dbquery($sql);
		}
		else
		{
		 // echo $sql;
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$rs_count=$base->dbquery($sql);
		if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
		else $tpl->assign('PREVNEXT','');
		}
			
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
					'VNO'			=> "",
					'VTGL_ORDER'	=> "",
					'VTGL_SAMPLING'	=> "",
					'VNO_RM'		=> "",
					'VNAMA'			=> "",
					'VNO_REGISTRASI'=> "",
					'VNO_ORDER'		=> "",
					'VPEMERIKSAAN'	=> "",
					'VORDER'		=> "",
					'VRUJUKAN'		=> "",
					'VFUNGSI'		=>"",
			
			));
		}
		$i=1;
		
		while(!$rs->EOF)

		{
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
			$vpid = $rs->fields['pid'];
			$tpl->assignDynamic('row',array(
					'VNO'			=> $i,
					'VTGL_ORDER'	=> $rs->fields['order_date'],
					'VTGL_SAMPLING'	=> $rs->fields['sampling_date'],
					'VNO_RM'		=> $vno_pid,
					'VNAMA'			=> $vnama,
					'VNO_REGISTRASI'=> $this->get_admit_id($rs->fields['regpid']),
					'VNO_ORDER'		=> $rs->fields['locid'],
					'VPEMERIKSAAN'	=> $rs->fields['lpname'],
					'VORDER'		=> $base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['modify_id']}"),
					'PID'   => $vpid,
          'REGPID'    => $rs->fields['regpid'],         
          'VRUJUKAN'		=> $rs->fields['nama_supp'],
					'VFUNGSI'		=>$image_print,
			));
		
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->moveNext();
		}
		
		$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t'");      
		$cb_supp = $rs_supp->getMenu2('kode_supp'.$rschild->fields['lodid'],$vcb_supp,true,false,0,'class="textbox" id="kode_supp'.$rschild->fields['lodid'].'" onchange="getKodeBrg(\''.$rschild->fields['lpid'].'\',this,\''.$rschild->fields['lodid'].'\')"');
		
    
		$tpl->assign(array(
      'VTGL1'   => $tgl1,
      'VTGL2'   => $tgl2,
			'TITLE_LIST_ORDER_RUJUKAN'	=>$base->getLang('List Order Rujukan'),
			'NO'						=>$base->getLang('No'),
			'NO_RM'						=>$base->getLang('No.RM'),
			'TGL_ORDER'					=>$base->getLang('Tanggal Order'),
			'TGL_SAMPLING'				=> $base->getLang('Sampling'),
			'NAMA'						=>$base->getLang('Nama'),
			'NO_REGISTRASI'				=>$base->getLang('No.Registrasi'),
			'NO_ORDER'					=>$base->getLang('No.Order'),
			'TYPE_KUN'					=>$base->getLang('Tipe Kunjungan'),
			'CARI_RM'					=>$base->getLang('No.Rekam Medis'),
			'CARI_LOCID'				=>$base->getLang('No.Order'),
			'CARI_NAMA'					=>$base->getLang('Nama Pasien'),
			'CARI_SUPP'					=>$base->getLang('Lab Rujukan'),
			'FIND'						=>$base->getLang('Cari'),
			'JENIS_PASIEN'				=>$base->getLang('Jenis Pasien'),
			'PEMERIKSAAN'				=>$base->getlang('Pemeriksaan'),
			'ORDER'						=>$base->getLang('Order By'),
			'Detail'					=>$base->getLang('Detail'),
			'Permintaan_Cito'			=>$base->getLang('Permintaan_Cito'),
			'RUJUKAN'					=>$base->getLang('Lab Rujukan'),
			'VCARI_RM'					=>$pid,
			'VCARI_LOCID'				=>$this->get_var('locid'),
			'VCARI_NAMA'				=>$name_real,
			'VCAR_SUPP'					=>$cb_supp,
		        'FUNGSI'            =>$base->getLang('FUNGSI'),
			
		        'SID'						=> MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function _lastday($month = '', $year = '') 
	{
		if (empty($month)) {
			$month = date('m');
		}
		if (empty($year)) {
			$year = date('Y');
		}
		$result = strtotime("{$year}-{$month}-01");
		$result = strtotime('-1 second', strtotime('+1 month', $result));
		return date('d', $result);
	}
	
	function sub_report_lab_rekonsiliasi($base) /*{{{*/
    {
		//$base->db->debug=true;
        $tpl = $base->_get_tpl('lap_konsiliasi_lab.html');
	
    	//if($_SESSION['userdata']->pid=='2') $base->db->debug = true;
    	if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','search'));
          $tpl->Assign('search','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=lap_rekonsiliasi_lab.xls');
    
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
        
        $tgl1         = $this->get_var('tgl1',date('d-m-Y',strtotime('now')));
        $tgl2         = $this->get_var('tgl2',date('d-m-Y',strtotime('now')));
        $tipe         = $this->get_var('tipe','all');
        $kode_rujukan = $this->get_var('kode_rujukan');
        $doctor_id    = $this->get_var('doctor_id');
	$nonext	      = $this->get_var('nonext',0);
	$lpid = $this->get_var('lpid');
		$sqlp = "SELECT a.lpname, a.lpid, b.lpgrname
				FROM laboratory_param a,lab_paramgroup b
				WHERE a.lpgid = b.lpgid AND a.is_active = 't' AND a.is_test = 't'
				ORDER BY b.lpgrname, a.lpname";
		$rsp = $base->dbQuery($sqlp);
        
        #$rs_rujukan   = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t'");
	$rs_dokter    = $base->dbQuery("SELECT name_real,pid FROM person WHERE is_doctor='t' order by name_real");

	$sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
        $tpl->assign(array(
              'Laporan Rekonsiliasi Laboratorium' => $base->getLang('Laporan rekonsiliasi Laboratorium'),
              'Periode'     => $base->getLang('Periode'),
              #'Rujukan'     => $base->getLang('Rujukan'),
              'Tipe Pasien' => $base->getLang('Tipe Pasien'),
              'Dokter'      => $base->getLang('Dokter'),
              'Tampil'      => $base->getLang('Tampil'),
              'Nama Pasien' => $base->getLang('Nama Pasien'),
              'Pemeriksaan' => $base->getLang('Pemeriksaan'),
              'Penjamin'    => $base->getLang('Penjamin'),
              'tgl1'        => $tgl1,
              'tgl2'        => $tgl2,
              #'VCB_RUJUKAN' => $rs_rujukan->getMenu2('kode_rujukan',$kode_rujukan,true,false,"id='kode_rujukan'"),
              'VCB_DOK'     => $rs_dokter->getMenu2('doctor_id',$doctor_id,true,false,"id='doctor_id'"),
              'all'         => ($tipe=='all')?'selected="selected"':"",
              'otc'         => ($tipe=='otc')?'selected="selected"':"",
	      'out'         => ($tipe=='out')?'selected="selected"':"",
	      'CBPARAM'	=> $rsp->getMenu3('lpid', $lpid, true, false, 0, 'class="textbox" id="lpid"'),
	      'VKELAS'		=> $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
        ));
        
	 if($doctor_id!='')
        //$sqladd .=" AND a.doctor_id=$doctor_id"; //dr perujuk
        $sqladd .=" AND a.tester_id=$doctor_id"; //dr penanggung jawab
 
     /*if($kode_rujukan!='')
        $sqladd .= " AND b.kode_supp='$kode_rujukan'";*/
 
     if($tipe=='out')
        $sqladd .=" AND d.pid<>0";
     elseif($tipe=='otc')
	     $sqladd .=" AND d.pid=0";

    if ($lpid)
	     $sqladd .= " AND c.lpid = ".$lpid;

    if ($this->get_var('kelas'))
             $sqladd .= " AND vb.hbid = ".$this->get_var('kelas');

    $sql ="SELECT a.order_date, (CASE WHEN (d.pid = 0) THEN d.nama_bebas ELSE e.name_real END)AS nama_pasien, c.lpname, d.pid, a.tester_id AS dokter,(CASE WHEN bpr.ifirm_id is not null THEN bpr.real_amount ELSE bpr.amount END) AS amount, a.is_finished, a.locid
           FROM laboratory_order_chem a
           INNER JOIN laboratory_order_chem_detail b ON (a.locid=b.locid)
           INNER JOIN laboratory_param c ON(c.lpid=b.lpid AND b.lpid_parent IS NULL)
           INNER JOIN regpatient d ON(a.regpid=d.regpid)
           INNER JOIN person e ON(d.pid=e.pid)
	   INNER JOIN bill_patient_row bpr ON(bpr.bill_id=b.lodid AND (bpr.regpid=a.regpid  OR bpr.from_regpid=a.regpid) )
	   LEFT JOIN vhotel_bed vb ON (d.current_bed_nr=vb.hbid)
           WHERE date(a.order_date) BETWEEN date('$tgl1') AND date('$tgl2') {$sqladd}
    	   ORDER BY a.locid";
    $rs = $base->dbQuery($sql);
	
	if ($this->get_var('xls') != 'yes')
    {
		if(!empty($this->P))  
				$arr=$this->P;
			else if(!empty($this->Q)) 
				$arr=$this->Q;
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
}
    if($this->get_var('xls')=='yes')
        $this->no_format_money = true;
        
    if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
    
    $locid ='';
	$row_n=$this->get_var('row');
	if($row_n!='')
	{
		$no=(1*$row_n)+$row_n;
	}
	else
	{
		$no=1;
	}
    #$no=(1*$arr['row']*$base->kcfg['maxnum']);
    $total = 0;
	$totno = '';
    while(!$rs->EOF)
    {
        
    if($locid==$rs->fields['locid'])
    {
        $tpl->assignDynamic('row',array(
    	      'no'          => '',
        	  'tgl'	        => '',
    	      'nama'        => '',
        	  'mrn'         => '',
    	      'nama_dokter' => '',
    	      'status'      => '',
        ));
    }
    else
    {
        $tpl->assignDynamic('row',array(
              'no'          => $no,
              'tgl'         => date('d M Y',strtotime($rs->fields['order_date'])),
              'nama'        => $rs->fields['nama_pasien'],
              'mrn'         => '['.$this->get_medical_record_id($rs->fields['pid']).'] '. $this->get_admit_key($rs->fields['locid']),
              'nama_dokter' => (($rs->fields['dokter'] == '') or ($rs->fields['dokter'] == 0))?$base->getLang('Dokter Belum dipilih'):$base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['dokter']}"),
              'status'      => ($rs->fields['is_finished']=='t')?'Selesai':"Belum Selesai"
        ));
		$no++;
    }
	
	$tpl->assign('no_vn',$no);
        $tpl->assignDynamic('row',array(
              'periksa'     => $rs->fields['lpname'],
              'harga'       => $this->format_money($base,$rs->fields['amount'],false,0),
        ));
        
        $total = $total + $rs->fields['amount'];
        $locid = $rs->fields['locid'];
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $tpl->assign('VTOTAL',$this->format_money($base,$total,false,0));
 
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
    }    
    /*}}}*/
	
	function sub_report_lab_per_groupdeses($base)
	{
		//$base->db->debug=true;
		$excel = $this->get_var('is_excel');
		if($excel == 1)
		{
			$tpl = $base->_get_tpl('report_laboratory_per_group_excel.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_laboratory_per_group.xls');
		}
		else
		{
			$tpl = $base->_get_tpl('report_laboratory_per_group.html');
		}
		$tpl->defineDynamicBlock(array('row'));
		$sdate = $this->get_var('sdate',date('d-m-Y'));
		$edate = $this->get_var('edate',date('d-m-Y'));
		
		$sql = "SELECT b.pid,a.doctor_id,a.regpid,a.locid,a.modify_id 
				FROM laboratory_order_chem a, regpatient b,laboratory_order_chem_detail c 
				WHERE a.locid = c.locid AND a.regpid=b.regpid AND c.lgdid is not null  AND c.lpid_parent is null AND a.is_valid='t'
				";
		
		if (($sdate != '') and ($edate != '')) $sql.= " AND DATE(a.order_date) BETWEEN DATE('".$sdate."') AND DATE('".$edate."')  ";
		
		$sql.= " GROUP BY b.pid,a.doctor_id,a.regpid,a.locid,a.modify_id";
		$rs = $base->dbQuery($sql);
		
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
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
		
		
		$i=1;
		if($rs -> EOF)
		{
			$tpl->assignDynamic('row',array(
						'VNO' 	=> "",
						'VMRN'	=> "",
						'VNAMA'	=> "",
						'VDOKTER' => "",
						'VREG'	=> "",
						'VORDER'=> "",
						'VGROUP_D'	=> "",
						'VORDER_USER' => "",
				));
			$tpl->parseConcatDynamic('row');
		}
		
		while (!$rs -> EOF)
		{
			$sql_q = "SELECT (a.name ||' - <b><font color=\"red\">('|| c.lpname||')</font></b>') as name FROM lab_group_deases a,laboratory_order_chem_detail b,laboratory_param c WHERE a.lgdid=b.lgdid and b.lpid=c.lpid and b.locid={$rs->fields['locid']} AND b.lpid_parent is null";
			$rs_q =  $base->dbQuery($sql_q);
			$nama = "";
			while(!$rs_q->EOF)
			{
				$nama .= $rs_q->fields["name"]."<br>";
				$rs_q->moveNext();
			}
			
				$tpl->assignDynamic('row',array(
						'VNO' 	=> $i,
						'VMRN'	=> ($rs->fields["pid"] == 0)?"OTC" : $this->get_medical_record_id($rs->fields["pid"]),
						'VNAMA'	=> ($rs->fields["pid"] == 0)?$base->dbGetOne("SELECT nama_bebas FROM regpatient WHERE regpid = {$rs->fields["regpid"]}") : $base->dbGetOne("SELECT name_real FROM person WHERE pid = {$rs->fields["pid"]}"),
						'VDOKTER' => ($rs->fields["doctor_id"] != '')?$base->dbGetOne("SELECT name_real FROM person WHERE pid = {$rs->fields["doctor_id"]}"):"",
						'VREG'	=> $this->get_admit_id($rs->fields["regpid"]),
						'VORDER'=> $this->get_admit_key($rs->fields['locid']),
						'VGROUP_D'	=>$nama,
						'VORDER_USER' => $base->dbGetOne("SELECT name_real FROM person WHERE pid = {$rs->fields["modify_id"]}"),
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$i++;
		}
		
		$tpl->assign(array(
			'PERIODE'	=> $base->getLang('PERIODE'),
			'Tampil'	=> $base->getLang('CARI'),
			's/d'	=> $base->getLang('s/d'),
			'NO'	=> $base->getLang('NO'),
			'MRN'	=> $base->getLang('NO. RM'),
			'NAMA'	=> $base->getLang('NAMA'),
			'DOKTER'	=> $base->getLang('DOKTER'),
			'NOREG'	=> $base->getLang('NO REGISTRASI'),
			'NOORDER'	=> $base->getLang('NO ORDER'),
			'PAKET'	=> $base->getLang('PEMERIKSAAN'),
			'ORDER_USER'	=> $base->getLang('ORDER OLEH'),
			'Tutup'	=> $base->getLang('CLOSE'),
			'SAVE_TO_EXCEL'	=> $base->getLang('SAVE KE EXCEL'),
			'sdate'	=> $sdate,
			'edate'	=> $edate,
			'SID'	=> MYSID,
			
		));
		$this->tpl=$tpl;
	}

	function sub_report_del_order($base,$locid="")/*{{{*/
	{			
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;			
			$tpl = $base->_get_tpl('report_del_order.html');
			$exc = $this->get_var('exc');
			if($exc=='t')
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=report_laboratory_list_del_order_excel.xls');
				$tpl = $base->_get_tpl('report_del_order_excel.html');
				
				$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
				$fd 		= fopen ($filename, "r");
				$css 		= fread ($fd, filesize ($filename));
				fclose ($fd);			
				
				$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
				$fd 		= fopen ($filename, "r");
				$css 		.= fread ($fd, filesize ($filename));
				fclose ($fd);
				
				$newtpl     = $base->_get_tpl('one_var.html');
				$newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
				$newtpl->parseConcat();
			}
			
			$no_reg = $this->get_var('no_reg');
			if($this->get_var('nm_rm') != '')
			{
				$no_id = substr($this->get_var('nm_rm'),0,-9);
				if($no_id == '9000')
				{
					$rm_pas = substr($this->get_var('nm_rm'),-9);
				}
				else
				{
					$rm_pas = $this->get_var('nm_rm');
				}
			}
			
			$pid = preg_replace("/\D/","",$rm_pas);			
			$locid =@intval($this->get_var('locid'));
			$name_real =strtolower(trim($this->get_var('name_real')));
			$var_temp=$this->get_var('var_temp');
			$stgl_order = $this->get_var('stanggal_order',date('d-m-Y'));
			$etgl_order = $this->get_var('etanggal_order',date('d-m-Y'));
			$tes = $this->get_var('list_psn','Semua');
			$list_pasien[0]="Semua";
			$list_pasien[1]="Pasien Bebas";
			$list_pasien[2]="Pasien Dengan RM";
			
			$jenis_psn= "<select name='list_psn' id='list_psn' >";
			$i=0;
			foreach($list_pasien as $row) {	
				if($row=="$tes") $selected = 'selected';
					else $selected = '';	
				$jenis_psn .= "<option value='$row' $selected>$row</option>";	
				$i++;
				}	
			$jenis_psn .= "</select>";
			
			$tpl->assign('VLISTPASIEN', $jenis_psn);
			$tpl->assign('VALLISTPASIEN', $tes);
		
			
			if($var_temp!=0)
			{
				$locid2='';		
				$name_real2='';
				$pid2='';
				$jenis_psn='';
			}
			else
			{
				$locid2=$this->get_var('locid');
				$name_real2=$this->get_var('name_real');
				$pid2=$pid;
			}
		
		
			
			$d = new DateParse;
			
			$cbstatus = $this->get_var("cbstatus");  
			$rs_status = $base->dbQuery("SELECT * from((select '' as nama, 0 as kode) union all
										(select 'Delete Order' as nama, 1 as kode) union all
										(select 'Delete Parameter' as nama, 2 as kode)) as TBL ");   

			$cb_status = $rs_status->getMenu2('cbstatus',$cbstatus,false,false,0,'class="textbox" id="cbstatus"');
            if($cbstatus == 0){$tpl->assign('TITLE_EXC','List Delete Order & Param Laboratorium');}
            elseif($cbstatus == 1){$tpl->assign('TITLE_EXC','List Delete Order Laboratorium');}
            elseif($cbstatus == 2){$tpl->assign('TITLE_EXC','List Delete Parameter Laboratorium');}

			$ftid = @intval($this->get_var('ftid'));
			$rs_ft = $base->dbquery("SELECT 'Pribadi', -1 UNION ALL
				SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
			$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');
			
			$tpl ->defineDynamicBlock('row');
			$tpl->assign(array(
				//'ONLOAD'			=> ($locid!="")?"if(window.confirm('Print hasil test laboratorium ?')){test(".$locid.");}":"",
				'TITLE_DEL_ORDER' =>$base->getLang('List Delete Order & Param Laboratorium'),
				'VCBSTATUS'		=> $cb_status,
				'NO'				=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.RM'),
				'NAMA'			=>$base->getLang('Nama'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NO_ORDER'	=>$base->getLang('No.Order'),
				'DISCHARGED'=>$base->getLang('Discharged'),
				'TGL_ORDER' =>$base->getLang('Tgl.Order'),
				'TGL_SAMPLING' =>$base->getLang('Tgl. Sampling'),
				'RUJUKAN' =>$base->getLang('Rujukan'),
				'EDIT'			=>$base->getLang('Result'),
				'TYPE_KUN' =>$base->getLang('Tipe Kunjungan'),
				'Tambah/Lihat_Hasil_Lab'=>$base->getLang('Tambah\lihat Hasil Lab'),
				
				'IMG1'	=> "<img src=\"images/icon/note.gif\" alt=\"".$base->getLang('Tambah\lihat Hasil Lab')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG2'	=> "<img src=\"images/icon/not_confirmed.gif\" alt=\"Not Confirm\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG3'	=> "<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG4'	=> "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Laporan Laboratorium')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG5'	=> "<img src=\"images/icon/discharge.gif\" alt=\"".$base->getLang('Pasien Keluar')."\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG6'	=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"".$base->getLang('Hapus')." lab order\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">",
				'IMG7'	=> '<img align="absmiddle" alt="MCU" src="images/icons/modules/mcu.png">',
				'ALT1'	=>$base->getLang('Tambah\lihat Hasil Lab'),
				'ALT2'	=>"Not Confirm",
				'ALT3'	=>"Confirmed",
				'ALT4'	=>$base->getLang('Laporan Laboratorium'),
				'ALT5'	=>$base->getLang('Pasien Keluar'),
				'ALT6'	=>$base->getLang('Hapus lab order'),
				'ALT7'	=> $base->getLang('Order dari MCU'),
				'CARI_RM'		=>$base->getLang('No.Rekam Medis'),
				'CARI_LOCID'	=>$base->getLang('No.Order'),
				'CARI_NAMA'		=>$base->getLang('Nama Pasien'),
				'FIND'			=>$base->getLang('Cari'),
				'VCARI_RM'		=> $this->get_var('nm_rm'),
				'VCARI_LOCID'	=>$locid2,//this->get_var('locid'),
				'VCARI_NAMA'	=>$name_real2,//this->get_var('name_real'),
				'JENIS_PASIEN'		=>$base->getLang('Jenis Pasien'),
				'SCARI_TANGGAL'		=> $base->getLang('Perioda Tgl Order'),
				'ECARI_TANGGAL'		=> $base->getLang('s/d'),
				'VSCARI_TANGGAL'		=> $stgl_order,
				'VECARI_TANGGAL'		=> $etgl_order,

				'CB_FT' => $cb_ft,

				'SID'				=> MYSID,
				));
		$addwhere = "";
		$addwhere2 = "";
		
			if ($ftid) {
				if ($ftid == -1) {
					$addwhere .=" AND c.ifirm_id IS NULL ";
					$addwhere2 .=" AND TBL.ifirm_id IS NULL ";
				} else {
					$addwhere .=" AND cb.ftid = {$ftid} ";
					$addwhere2 .=" AND TBL.ftid = {$ftid} ";
				}
			}

			if($cbstatus == 0){

				if ($tes == 'Semua') 
				{
					$addwhere .= " AND b.pid=c.pid ";
					if ($pid != '')$addwhere .= " AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND ((LOWER(b.name_real) LIKE '%%{$name_real}%%') OR (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%')) ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Dengan RM')  
				{
					$addwhere .= " AND b.pid=c.pid AND b.pid !=0 ";
					if ($pid != '')$addwhere .= " AND b.pid=c.pid AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}'";
					if ($name_real != '')$addwhere .= " AND (LOWER(b.name_real) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Bebas')  
				{
					$addwhere .= " AND b.pid =0 AND c.pid=0 ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}

			$sql = "SELECT * from ((SELECT 	a.locid,a.doctor_id,a.regpid,a.order_date,b.pid,c.referrer_dr,a.finish_date,
				        date_part('hour',a.order_date)||':'||date_part('minute',a.order_date) as waktu,
				        a.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
				      , c.ifirm_id,
				       (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
				        from hotel_bed aa, hotel_room bb
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				       ) as nama_ruangan,
				       (select cc.class_name
				        from hotel_bed aa, hotel_room bb, hotel_class cc
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				        and bb.hcid = cc.hcid
				       ) as nama_kelas,
				       a.create_id as user_order, a.sampling_date , b.title,a.delete_desc,
				        d.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = a.locid order by xx.delete_time asc limit 1) as delete_time, 'semua' as status_del
								, COALESCE(cb.type_name, 'Pribadi') AS cara_bayar
								, ca.ftid
				FROM 	laboratory_order_chem_for_backup a,
					person b,
					regpatient c
					lEFT JOIN insurance_firm ca ON c.ifirm_id = ca.ifirm_id
					LEFT JOIN firm_type cb ON ca.ftid = cb.ftid,
					laboratory_order_chem_detail_for_backup d
				WHERE 	a.regpid=c.regpid and d.locid = a.locid
				 $addwhere )
				 UNION ALL (SELECT 	a.locid,d.doctor_id,d.regpid,d.order_date,b.pid,c.referrer_dr,d.finish_date,
				        date_part('hour',d.order_date)||':'||date_part('minute',d.order_date) as waktu,
				        d.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
				      , c.ifirm_id,
				       (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
				        from hotel_bed aa, hotel_room bb
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				       ) as nama_ruangan,
				       (select cc.class_name
				        from hotel_bed aa, hotel_room bb, hotel_class cc
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				        and bb.hcid = cc.hcid
				       ) as nama_kelas,
				       a.create_id as user_order, d.sampling_date , b.title,a.delete_desc,
				        a.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = d.locid order by xx.delete_time asc limit 1) as delete_time, 'sebagian' as status_del
								, COALESCE(cb.type_name, 'Pribadi') AS cara_bayar
								, ca.ftid
				FROM 	laboratory_order_chem_detail_for_backup a,
					person b,
					regpatient c
					lEFT JOIN insurance_firm ca ON c.ifirm_id = ca.ifirm_id
					LEFT JOIN firm_type cb ON ca.ftid = cb.ftid,
					laboratory_order_chem d
				WHERE 	d.regpid=c.regpid and a.locid = d.locid
         AND a.locid NOT IN (SELECT DISTINCT locid FROM laboratory_order_chem_for_backup WHERE DATE(order_date) BETWEEN '$stgl_order' AND '$etgl_order')
				 $addwhere )
				 ) as TBL where 1=1 $addwhere2 GROUP BY locid,doctor_id,regpid,order_date,pid,referrer_dr,finish_date,
				        date_part('hour',order_date)||':'||date_part('minute',order_date),
				        is_valid,nama_bebas,is_inpatient,referrer_internal_dr,referrer_name,current_dept_nr
				      , ifirm_id,
				        nama_ruangan,
				        nama_kelas,
				       user_order,waktu, status_del, sampling_date , title,delete_desc,
				       delete_id, delete_time, cara_bayar, ftid
					--AND a.finish_date is null
					";

					$sortby = $this->get_var('sortby');
					$sql .= ($sortby=='date' || $sortby=='')?" ORDER BY delete_time desc":'';
					$sql .= ($sortby=='nama')?" ORDER BY name_real":'';
					$sql .= ($sortby=='norm')?" ORDER BY pid":'';
					
					//$sql .= " ";
					//echo $sql;
					$link = "?mod=".$this->get_var('mod')."&sortby=";
					
					$tpl->assign(array(
						'ACT_BYNAMA'	=> $link."nama&".MYSID,
						'ACT_BYTGL'		=> $link."date&".MYSID,
						'ACT_BYNORM'	=> $link."norm&".MYSID,
					));
				
			}
			elseif($cbstatus == 1){

				if ($tes == 'Semua') 
				{
					$addwhere .= " AND b.pid=c.pid ";
					if ($pid != '')$addwhere .= " AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND ((LOWER(b.name_real) LIKE '%%{$name_real}%%') OR (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%')) ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Dengan RM')  
				{
					$addwhere .= " AND b.pid=c.pid AND b.pid !=0 ";
					if ($pid != '')$addwhere .= " AND b.pid=c.pid AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}'";
					if ($name_real != '')$addwhere .= " AND (LOWER(b.name_real) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Bebas')  
				{
					$addwhere .= " AND b.pid =0 AND c.pid=0 ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(a.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}

				$sql = "SELECT 	a.locid,a.doctor_id,a.regpid,a.order_date,b.pid,c.referrer_dr,a.finish_date,
				        date_part('hour',a.order_date)||':'||date_part('minute',a.order_date) as waktu,
				        a.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
				      , c.ifirm_id,
				       (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
				        from hotel_bed aa, hotel_room bb
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				       ) as nama_ruangan,
				       (select cc.class_name
				        from hotel_bed aa, hotel_room bb, hotel_class cc
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				        and bb.hcid = cc.hcid
				       ) as nama_kelas,
				       a.create_id as user_order, a.sampling_date , b.title,a.delete_desc,
				        d.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = a.locid order by xx.delete_time asc limit 1) as delete_time, 'semua' as status_del
								, COALESCE(cb.type_name, 'Pribadi') AS cara_bayar
								, ca.ftid
				FROM 	laboratory_order_chem_for_backup a,
					person b,
					regpatient c
					lEFT JOIN insurance_firm ca ON c.ifirm_id = ca.ifirm_id
					LEFT JOIN firm_type cb ON ca.ftid = cb.ftid,
					laboratory_order_chem_detail_for_backup d
				WHERE 	a.regpid=c.regpid and d.locid = a.locid
				 $addwhere $addwhere2 GROUP BY a.locid,a.doctor_id,a.regpid,a.order_date,b.pid,c.referrer_dr,a.finish_date,
          date_part('hour',a.order_date)||':'||date_part('minute',a.order_date),
          a.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
        , c.ifirm_id,
         (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
          from hotel_bed aa, hotel_room bb
          where aa.hbid = c.current_bed_nr
          and aa.hrid = bb.hrid
         ),
         (select cc.class_name
          from hotel_bed aa, hotel_room bb, hotel_class cc
          where aa.hbid = c.current_bed_nr
          and aa.hrid = bb.hrid
          and bb.hcid = cc.hcid
         ),
         a.create_id, a.sampling_date , b.title,a.delete_desc,
          d.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = a.locid order by xx.delete_time asc limit 1), status_del
					, cb.type_name
					, ca.ftid
					--AND a.finish_date is null
					";

					$sortby = $this->get_var('sortby');
					$sql .= ($sortby=='date' || $sortby=='')?" ORDER BY delete_time desc":'';
					$sql .= ($sortby=='nama')?" ORDER BY b.name_real":'';
					$sql .= ($sortby=='norm')?" ORDER BY c.pid":'';
					
					//$sql .= " ";
					//echo $sql;
					$link = "?mod=".$this->get_var('mod')."&sortby=";
					
					$tpl->assign(array(
						'ACT_BYNAMA'	=> $link."nama&".MYSID,
						'ACT_BYTGL'		=> $link."date&".MYSID,
						'ACT_BYNORM'	=> $link."norm&".MYSID,
					));
			}
				
			elseif ($cbstatus == 2) {
				if ($tes == 'Semua') 
				{
					$addwhere .= " AND b.pid=c.pid ";
					if ($pid != '')$addwhere .= " AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND ((LOWER(b.name_real) LIKE '%%{$name_real}%%') OR (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%')) ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(d.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Dengan RM')  
				{
					$addwhere .= " AND b.pid=c.pid AND b.pid !=0 ";
					if ($pid != '')$addwhere .= " AND b.pid=c.pid AND c.pid = '{$pid}' ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}'";
					if ($name_real != '')$addwhere .= " AND (LOWER(b.name_real) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(d.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}
				if ($tes == 'Pasien Bebas')  
				{
					$addwhere .= " AND b.pid =0 AND c.pid=0 ";
					if ($locid2 != '')$addwhere .= " AND a.locid = '{$locid}' ";
					if ($name_real != '')$addwhere .= " AND (LOWER(c.nama_bebas) LIKE '%%{$name_real}%%') ";
					if (($stgl_order != '') and ($etgl_order != '')) $addwhere2 .= " AND DATE(d.order_date) BETWEEN DATE('".$stgl_order."') AND DATE('".$etgl_order."')  ";
				}

				$sql = "SELECT 	d.locid,d.doctor_id,d.regpid,d.order_date,b.pid,c.referrer_dr,d.finish_date,
				        date_part('hour',d.order_date)||':'||date_part('minute',d.order_date) as waktu,
				        d.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
				      , c.ifirm_id,
				       (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
				        from hotel_bed aa, hotel_room bb
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				       ) as nama_ruangan,
				       (select cc.class_name
				        from hotel_bed aa, hotel_room bb, hotel_class cc
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				        and bb.hcid = cc.hcid
				       ) as nama_kelas,
				       a.create_id as user_order, d.sampling_date , b.title,a.delete_desc,
				        a.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = d.locid order by xx.delete_time asc limit 1) as delete_time, 'sebagian' as status_del
								, COALESCE(cb.type_name, 'Pribadi') AS cara_bayar
								, ca.ftid
				FROM 	laboratory_order_chem_detail_for_backup a,
					person b,
					regpatient c
					lEFT JOIN insurance_firm ca ON c.ifirm_id = ca.ifirm_id
					LEFT JOIN firm_type cb ON ca.ftid = cb.ftid,
					laboratory_order_chem d
				WHERE 	d.regpid=c.regpid and a.locid = d.locid
				 $addwhere $addwhere2 GROUP BY d.locid,d.doctor_id,d.regpid,d.order_date,b.pid,c.referrer_dr,d.finish_date,
				        date_part('hour',d.order_date)||':'||date_part('minute',d.order_date),
				        d.is_valid,c.nama_bebas,c.is_inpatient,c.referrer_internal_dr,c.referrer_name,c.current_dept_nr
				      , c.ifirm_id,
				       (select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
				        from hotel_bed aa, hotel_room bb
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				       ),
				       (select cc.class_name
				        from hotel_bed aa, hotel_room bb, hotel_class cc
				        where aa.hbid = c.current_bed_nr
				        and aa.hrid = bb.hrid
				        and bb.hcid = cc.hcid
				       ),
				       a.create_id, d.sampling_date , b.title,a.delete_desc,
				        a.delete_id, (SELECT xx.delete_time from laboratory_order_chem_detail_for_backup xx where xx.locid = d.locid order by xx.delete_time asc limit 1), status_del
								, cb.type_name
								, ca.ftid
					--AND a.finish_date is null
					";

					$sortby = $this->get_var('sortby');
					$sql .= ($sortby=='date' || $sortby=='')?" ORDER BY delete_time desc":'';
					$sql .= ($sortby=='nama')?" ORDER BY b.name_real":'';
					$sql .= ($sortby=='norm')?" ORDER BY c.pid":'';
					
					//$sql .= " ";
					//echo $sql;
					$link = "?mod=".$this->get_var('mod')."&sortby=";
					
					$tpl->assign(array(
						'ACT_BYNAMA'	=> $link."nama&".MYSID,
						'ACT_BYTGL'		=> $link."date&".MYSID,
						'ACT_BYNORM'	=> $link."norm&".MYSID,
					));
			}
			
			//if($_SESSION['userdata']->pid==2) echo '<pre>'.$sql.'</pre>';
			#$base->db->debug=true;
			#echo"<pre>$sql</pre>";
     if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    
    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('exc') == 't')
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
    


			$kosong = "<tr><td bgcolor=\"#F5F5F5\"align=\"center\" colspan=\"15\"><font color=\"red\">".$base->getLang('Tidak ada data')." !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			
			$row = $this->get_var('row');
			if($row != '')
			{
				$no = ($row * ($base->kcfg['maxnum'])) + 1;
			}
			else
			{
				$no= 1;
			}
			// start dynamic 'row'
            
			while(!$rs->EOF)
			{	
				
			     $vkelas = $rs->fields['nama_kelas'];
                 $vruang = $rs->fields['nama_ruangan'];
			 
             
				$ref_dr = $rs->fields['referrer_dr'];
				if($ref_dr=='Dokter BMC'){

					$pid=@intval($rs->fields['referrer_internal_dr']);
					
					$sql_dr = "SELECT b.name_real,b.name_marga,
								(SELECT e.short_id FROM emp e WHERE e.pid=$pid) AS gelar,
								(SELECT e.ir_code FROM emp e WHERE e.pid=$pid) AS gelar2
								FROM person b WHERE b.pid=$pid";
					$rs_dr = $base->dbquery($sql_dr);
					$rujukan=$rs_dr->fields['gelar']." ".$rs_dr->fields['name_real']." ".$rs_dr->fields['name_marga']." ".$rs_dr->fields['gelar2'];
				
				}
				elseif($ref_dr=='Dari Luar')
				{
					$rujukan=$rs->fields['referrer_name'];
				}
				else
				{
					$rujukan='Keinginan Sendiri';
				}
				//$rujukan = ($rs->fields['doctor_id'] != '')?  $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])) : $ref_dr ;
				$img = ($rs->fields['finish_date'] != '')? "<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">" : "";

				if($rs->fields['is_inpatient'] == 't')
        		{
					$warna_inap = "#EFEEFD" ;
					$type_kun="Rawat Inap";
					if ($rs->fields['is_finished'] == 't')
					{
						$img = "";
					}
					else
					{
						$img = "<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">";
					}
				}
				else
				{
					//untuk melihat tipe kunjungan pasien
					$dept_nr=$rs->fields['current_dept_nr'];
					$tipe=$base->dbgetOne("SELECT dept_code FROM department WHERE did='$dept_nr'");
					
					if($tipe=="ugd")
					{
						$warna_inap="#F6F6F6";
						$type_kun="I.G.D";
					}
					elseif($tipe=="lab")
					{
						$warna_inap="#F7F7F7";
						$type_kun="Rawat Jalan Lab";
					}
					elseif($tipe=="mcu")
					{
						$warna_inap="#F9F9F9";
						$type_kun="Medical Check Up";
					}
					else
					{
						$warna_inap ="#F5F5F5";
						$type_kun="Poliklinik";
					}
					// ---------------------					
					$img = ($rs->fields['is_finished'] != 't')? $linkimg."<img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\"></a>" : "";
				}

				$detail_icon = ($rs->fields['is_finished'] != 't')? "<img src=\"images/icon/data_medis.gif\" alt=\"Laporan Laboratorium\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\">" : "&nbsp;";
				
        $cito = '';
        if ($rs->fields['status']!='' && $rs->fields['status']!='NULL')
        {
          $cito = "&nbsp;<font color=\"red\"><strong>[CITO]</strong></font>";
          $warna_inap ="cito";
        }
		  
		  $linkimg = "<a href=\"?mod=patient_discharge&act_ref=lab&regpid={VREGPID}&special_id={VLOCID}&{SID}\" onClick=\"NewWindow(this.href,'kamar','500','200','yes');return false;\">";
		  $linkdetail_icon = "<a href=\"\" onClick=\"popFullScreen(this.href='?mod=laboratorium_list_order_search_detail&locid={VLOCID}&{SID}','lab_list_order_detail');return false;\">";
		 
		$is_mcu = $base->dbGetOne("SELECT is_mcu FROM laboratory_order_chem_detail WHERE locid = {$rs->fields['locid']}");
		if($is_mcu == 't')
		{
			$btn_hapus = '<img align="absmiddle" alt="MCU" src="images/icons/modules/mcu.png">';
			$btn_hapus .= '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
		}
		else
		{
			$btn_hapus = '<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
		}
		
      if(($rs->fields['is_valid']=='f' || $rs->fields['is_valid']=='') && $rs->fields['finish_date']=='')
			{
				$confirm= "&nbsp;&nbsp;&nbsp;<img src=\"images/icon/not_confirmed.gif\" alt=\"not Confirm\" border=\"0\" align=\"absmiddle\">&nbsp;&nbsp;&nbsp;";
				$confirm .= $btn_hapus;//'<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
			}
			else
			{
				if($rs->fields['finish_date']=='' || 1==1) // biar kesini semua
				{
					//not confirm
					$confirm =  "&nbsp;&nbsp;&nbsp;<img src=\"images/icon/confirmed.gif\" alt=\"Confirmed\" border=\"0\" align=\"absmiddle\">&nbsp;&nbsp;&nbsp;";
					$confirm .= $btn_hapus;//'<a title="'.$base->getLang('Hapus').' lab order" href="?mod=laboratory_list_order_delete&c_vr=1&locid='.$rs->fields['locid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'delete_lab_order\',600,400,\'yes\');return false;"><img src="images/cancel_admission.gif" border="0"></a>';
					
				}
				else
				{
					// confirmed
					$confirm = "&nbsp;&nbsp;&nbsp;".$linkdetail_icon.$detail_icon."</a>&nbsp;&nbsp;&nbsp;".$linkimg.$img."</a>";
				}
			}
				if($rs->fields['status_del'] == 'semua'){$vsparam = 0;}
				else{$vsparam = 1;}
		  		$tpl->assign('KOSONG','');
				$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $this->_get_patient_name($base,@intval($rs->fields['pid']));
				$vno_rm = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>'.$base->getLang('Px Bebas').'</em>';
				$tpl->assignDynamic('row',array(
                'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
				'VNO' => $no,
				//'IMG'=>$img,
                'TAMPILANSYSMEX' => ($rs->fields['is_valid']=='t')?'' : 'display:none',
				'CONF'	     => $confirm,
				'BARIS'	     => $this->get_var('row'),
				'VPID'       => $rs->fields['pid'],
				'VREGPID'    => $rs->fields['regpid'],
				'VNO_RM'     => $this->get_medical_record_id($rs->fields['pid']),
				'VNO_REGISTRASI' =>$this->get_admit_id($rs->fields['regpid']),
				'VNAMA'      => (@intval($rs->fields['pid'])==0)? $vnama : $vnama ." , ".$rs->fields['title'],
				'VTGL_ORDER' => $d->dbtstamp2string($rs->fields['order_date'])." ".$rs->fields['waktu'],
				'VNO_ORDER'  => $this->get_admit_key($rs->fields['locid']) . $cito,
				'VLOCID'     => $rs->fields['locid'],
				'VDESCDEL'	 => $rs->fields['delete_desc'],
				'VRUJUKAN'   => $rujukan,
				//'VDETAIL'    =>$detail_icon,
				'VTYPE_KUN'  => $type_kun,
                'VKELAS'     => $vkelas,
                'VRUANG'     => $vruang,
				'WARNA_INAP' => $warna_inap,
				'VORDER' 	 => $base->dbGetOne("SELECT name_real FROM person WHERE pid = {$rs->fields['user_order']}"),
				'VTGL_SAMPLING'		=> ($rs->fields['sampling_date']) ? $d->dbtstamp2stringlong($rs->fields['sampling_date']) : '-',
				'cito'		 =>	$warna_inap,
				'VTGLDEL'	 => $d->dbtstamp2stringlong($rs->fields['delete_time']),
				'VNAMADEL'	 => $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['delete_id']." "),
				'VSTATUSDEL' => strtoupper("Detail"),
				'vsparam'	 => $vsparam,
				'VCARA_BAYAR'	 => $rs->fields['cara_bayar'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}

			$tpl->assign(array(
				'Permintaan_Cito'=>$base->getlang('Permintaan Cito'),
				'Penjamin'=>$base->getlang('Penjamin'),
				'Fungsi'=>$base->getlang('Fungsi'),
				
				));
				
			if ($this->get_var('exc') == 'yes')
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

	function sub_report_order_detail ($base) /*{{{*/
	{
	//	 if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_order_detail.html');

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_order_detail.xls');
            $tpl = $base->_get_tpl('report_order_detail_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('report_order_detail_prn.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
        $h = $this->get_var('h', date('H'));
        $i = $this->get_var('i', date('i'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $h2 = $this->get_var('h2', date('H'));
        $i2 = $this->get_var('i2', date('i'));
        $no_order = $this->get_var('no_order');
        $no_rm = $this->get_var('no_rm');
        $pid = @intval(str_replace('-', '', $no_rm));
        $nama_pasien = $this->get_var('nama_pasien');
        $no_reg = $this->get_var('no_reg');
        $jenis_pasien = $this->get_var('jenis_pasien');
        $room_id = $this->get_var('room_id');
        $ftid = $this->get_var('ftid');
				$period = $this->get_var('period');

        $addSQL = '';
        if ($no_order)
        	$addSQL .= " AND a.locid = ".$no_order;

        if ($pid)
        	$addSQL .= " AND b.pid = ".$pid;

        if ($nama_pasien)
        	$addSQL .= " AND LOWER(CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) LIKE LOWER('%$nama_pasien%')";

        if ($no_reg)
        	$addSQL .= " AND b.no_reg = '$no_reg'";

		/*if ($jenis_pasien == 'Pasien Bebas')
        	$addSQL .= " AND b.pid = 0";
        elseif ($jenis_pasien == 'Pasien Dengan RM')
        	$addSQL .= " AND b.pid > 0";*/

        if ($jenis_pasien == 't')
        	$addSQL .= " AND b.is_inpatient = '$jenis_pasien'";
        elseif ($jenis_pasien == 'f')
        	$addSQL .= " AND b.is_inpatient = '$jenis_pasien' AND b.pid <> 0";
       	elseif ($jenis_pasien == '0')
        	$addSQL .= " AND b.is_inpatient = '$jenis_pasien' AND b.pid = 0";


        if ($room_id)
        	$addSQL .= " AND d.room_prefix = '$room_id'";

				if ($ftid) {
					if ($ftid == -1) {
						$addSQL .=" AND e.ifirm_id IS NULL ";
					} else {
						$addSQL .=" AND f.ftid = {$ftid} ";
					}
				}

        //$time1 = $tgl1.' '.$h.':'.$i;
        //$time2 = $tgl2.' '.$h2.':'.$i2;
        $time1 = $tgl1;
        $time2 = $tgl2;

//				echo $period;die();
				if($period == 1){
					$per = "a.tgl_konfirm";
				}else{
					$per = "a.order_date";
				}

        $sql = "SELECT a.locid, a.order_date, a.sampling_date, b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien, b.no_reg,
        			a.status, (CASE WHEN b.current_dept_nr = 15 THEN
        				'Rawat Jalan Lab'
        			WHEN b.current_dept_nr = 5 THEN
        				get_department_name(b.current_dept_nr) || ' - ' || d.class_name || ' - ' || d.room_prefix
        			ELSE
        				get_department_name(b.current_dept_nr)
        			END) AS type_kunjugan, (CASE WHEN b.ifirm_id IS NOT NULL THEN e.ifirm_name ELSE 'Umum' END) AS penjamin, get_name(a.create_id) AS user_order,
        			(CASE WHEN COALESCE(a.doctor_id, 0) = 0 THEN
        				(CASE WHEN (b.referrer_name != NULL OR b.referrer_name != '') THEN
							b.referrer_name
						ELSE
							'Tanpa Dokter Pengirim'
						END)
					ELSE
						get_doctor_name(a.doctor_id)
					END) AS dokter_pengirim, a.order_note AS catatan
					, COALESCE(f.type_name, 'Pribadi') AS firm_type,a.tgl_konfirm
        		FROM laboratory_order_chem a
        		INNER JOIN regpatient b ON b.regpid = a.regpid
        		LEFT JOIN person c ON b.pid = c.pid
        		LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
        		LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
        		LEFT JOIN firm_type f ON e.ftid = f.ftid
        		WHERE a.is_valid IS TRUE AND DATE($per) BETWEEN '$tgl1' AND '$tgl2' $addSQL
        		ORDER BY a.locid DESC";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
        	$tpl->assign('row', '<tr><td colspan="12" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
        	$cito = ($rs->fields['status']== 't') ? "&nbsp;<font color=\"red\"><strong>[CITO]</strong></font>" : '';

        	$sqlp = "SELECT a.lodid, b.lpname FROM laboratory_order_chem_detail a, laboratory_param b WHERE b.lpid = a.lpid AND a.locid = ".$rs->fields['locid']." ORDER BY lpname";
        	$rsp = $base->dbQuery($sqlp);

        	$param = $br = $mulai = '';
			while (!$rsp->EOF) {
				if ($mulai) $br = '<br>';

				$param .= $br.'- '.$rsp->fields['lpname'];
				$mulai = true;

				$rsp->MoveNext();
			}

        	$tpl->assignDynamic('row', array(
        		'VNO'			=> $no++,
        		'VTGL_ORDER'	=> $dp->dbtstamp2stringina($rs->fields['order_date']).' '.date('H:i', strtotime($rs->fields['order_date'])),
						'VTGL_KONFIRMASI_DATANG'  => ($rs->fields['tgl_konfirm']) ? $dp->dbtstamp2stringina($rs->fields['tgl_konfirm']).' '.date('H:i', strtotime($rs->fields['tgl_konfirm'])) : '',
        		'VTGL_SAM'		=> ($rs->fields['sampling_date']) ? $dp->dbtstamp2stringina($rs->fields['sampling_date']).' '.date('H:i', strtotime($rs->fields['sampling_date'])) : '-',
        		'VNO_RMD'     	=> $this->get_medical_record_id($rs->fields['pid']),
        		'VNAMA_PASIEND'	=> $rs->fields['nama_pasien'],
        		'VNO_REGD'     	=> $rs->fields['no_reg'],
        		'VNO_ORDERD'	=> $this->get_admit_key($rs->fields['locid']).$cito,
        		'VTYPE_REG'     => $rs->fields['type_kunjugan'],
        		'VFIRM'     	=> $rs->fields['penjamin'],
        		'VUSER_ORDER'	=> $rs->fields['user_order'],
        		'VDOK_SEND'     => $rs->fields['dokter_pengirim'],
        		'VPARAM'     	=> $param,
        		'VCAT'     		=> $rs->fields['catatan'],
        		'VFIRM_TYPE' 	=> $rs->fields['firm_type'],
        	));

        	$tpl->parseConcatDynamic('row');
        	$rs->MoveNext();
        }

        /*$sqljp = "SELECT 'SEMUA' AS name, '' AS id UNION
        		  SELECT 'Pasien Bebas' AS name, 'Pasien Bebas' AS id UNION
        		  SELECT 'Pasien Dengan RM' AS name, 'Pasien Dengan RM' AS id
        		  ORDER BY id";*/
        $sqljp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
        		  SELECT 'Rawat Jalan' AS name, 'f' AS id UNION
        		  SELECT 'OTC' AS name, '0' AS id
        		  ORDER BY name";
        $rsjp = $base->dbQuery($sqljp);

        $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
        $rsr = $base->dbQuery($sqlr);

        $jam1 = '<select name="h" id="h">'.$dp->get_combo_option_hour($h).'</select>&nbsp;:&nbsp;<select name="i" id="i">'.$dp->get_combo_option_minute($i).'</select>';
        $jam2 = '<select name="h2" id="h2">'.$dp->get_combo_option_hour($h2).'</select>&nbsp;:&nbsp;<select name="i2" id="i2">'.$dp->get_combo_option_minute($i2).'</select>';

		$rs_ft = $base->dbquery("SELECT 'Pribadi', -1 UNION ALL
			SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
		$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

		$rs_period = $base->dbQuery("SELECT 'Tgl Konfirmasi' as name, 1 as id UNION ALL SELECT 'Tgl Order' as name, 2 as id ORDER BY id");
		$cb_period = $rs_period->getMenu2('period', $period, false, false, 0, 'id="period" class="textbox"');

        $this->_infors($base, $tpl);
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Laporan Order Laboratorium Detail'),
			'PERIODE'		=> $base->getLang('Periode'),
			'VTGL1'			=> $tgl1,
			'VJAM1'			=> $jam1,
			'VTG1'			=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl1))).' '.$h.':'.$i,
			'VTGL2'			=> $tgl2,
			'VJAM2'			=> $jam2,
			'VTG2'			=> $dp->dbtstamp2stringina(date('Y-m-d', strtotime($tgl2))).' '.$h2.':'.$i2,
			'NO_ORDER'		=> $base->getLang('No. Order'),
			'VNO_ORDER'		=> $no_order,
			'NO_RM'			=> $base->getLang('No. RM'),
			'VNO_RM'		=> $no_rm,
			'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
			'VNAMA_PASIEN'	=> $nama_pasien,
			'NO_REG'		=> $base->getLang('No. Reg'),
			'VNO_REG'		=> $no_reg,
			'JENIS_PASIEN'	=> $base->getLang('Jenis Pasien'),
			'CBJP'			=> $rsjp->getMenu2('jenis_pasien', $jenis_pasien, true, false, 0, 'class="textbox" id="jenis_pasien"'),
			'ROOM'			=> $base->getLang('Ruangan'),
			'CBROOM'		=> $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"'),
			'VIEW'			=> $base->getLang('Tampil'),
			'TGL_ORDER'		=> $base->getLang('Tgl. Order'),
			'TGL_SAM'		=> $base->getLang('Tgl. Sampling'),
			'TYPE_REG'		=> $base->getLang('Type Reg'),
			'FIRM'			=> $base->getLang('Penjamin'),
			'USER_ORDER'	=> $base->getLang('User Order'),
			'DOK_SEND'		=> $base->getLang('Dokter Pengirim'),
			'PARAM'			=> $base->getLang('Pemeriksaan'),
			'CAT'			=> $base->getLang('Catatan'),
			'SID'			=> MYSID,

			'CB_FT' => $cb_ft,
			'CB_PERIOD' => $cb_period,
			'FIRM_TYPE' => $base->getLang('Cara Bayar'),
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_respon_lab_report($base)
	{
		
		if ($this->get_var('excel')=='t') 
		{
			$tpl = $base->_get_tpl("respon_lab_report_excel.html");
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=respon_lab_report.xls');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);			
			
			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			
		}else $tpl = $base->_get_tpl("respon_lab_report.html");

		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$tpl->assign(array(
			'MOD'		=> $this->get_var('mod'),
			'CMD'		=> $this->get_var('cmd'),
			'tgl1'		=> $tgl1,
			'tgl2'		=> $tgl2,
			'No'		=> $base->getLang('No'),
			'No. RM'		=> $base->getLang('No. RM'),
			'Nama Pasien'		=> $base->getLang('Nama Pasien'),
			'No. Registrasi'		=> $base->getLang('No. Registrasi'),
			'Departemen'		=> $base->getLang('Departemen'),
			'Pemeriksaan'		=> $base->getLang('Pemeriksaan'),
			'Waktu Konfirmasi'		=> $base->getLang('Konfirmasi Billing'), # myTask : response time
			'Waktu Kedatangan'		=> $base->getLang('Waktu Kedatangan'), # myTask : response time
			'Waktu Selesai'		=> $base->getLang('Waktu Selesai'),
			'Selisih Waktu'		=> $base->getLang('Selisih Waktu'),
			'(Selesai-Konfirmasi)'		=> $base->getLang('(Selesai-Konfirmasi)'),
			'(Selesai-Kedatangan)'		=> $base->getLang('(Selesai-Kedatangan)'), # myTask : response time
		));

		$sql = "SELECT b.reg_date,a.regpid,a.locid,(CASE WHEN a.is_valid = 't' THEN a.confirmation_time ELSE NULL END) as confirmation_time,a.finish_date , a.order_date as create_time
						, a.tgl_konfirm -- myTask : response time
		FROM laboratory_order_chem a
		LEFT JOIN regpatient b ON (a.regpid = b.regpid)
		WHERE 1=1 AND DATE(b.reg_date) BETWEEN date('".$tgl1."') AND date('".$tgl2."')
		GROUP BY b.reg_date,a.regpid,a.locid,a.confirmation_time,a.finish_date, a.tgl_konfirm -- myTask : response time
		ORDER BY locid DESC
		";
		//echo "<pre>$sql</pre>";
		$p = new TeraNavbar($base,'row');
        $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('excel')=='t')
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

        if ($rs->EOF) {
        	$tpl->assign('row','');
        }
		
		$no = 1 + ($base->kcfg['maxnum']*$this->get_var('row',0));

		$sql_p = "SELECT a.*, b.lpname FROM laboratory_order_chem_detail a
					LEFT JOIN laboratory_param b ON (b.lpid = a.lpid)";
		$rs_p = $base->dbQuery($sql_p);
		while (!$rs_p->EOF) {
			$pemeriksaan[$rs_p->fields['locid']] .= " - ".$rs_p->fields['lpname']."<br>";
			$rs_p->movenext();
		}

		while (!$rs->EOF) {
			if($rs->fields['confirmation_time'] != '' && $rs->fields['finish_date'] != ''){
				if($rs->fields['finish_date'] > $rs->fields['confirmation_time'])
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['finish_date']))-date('H',strtotime($rs->fields['confirmation_time']))), (date('i',strtotime($rs->fields['finish_date']))-date('i',strtotime($rs->fields['confirmation_time']))), (date('s',strtotime($rs->fields['finish_date']))-date('s',strtotime($rs->fields['confirmation_time']))), (date('m',strtotime($rs->fields['finish_date']))-date('m',strtotime($rs->fields['confirmation_time']))), (date('d',strtotime($rs->fields['finish_date']))-date('d',strtotime($rs->fields['confirmation_time']))), (date('Y',strtotime($rs->fields['finish_date']))-date('Y',strtotime($rs->fields['confirmation_time']))) );
				else
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['confirmation_time']))-date('H',strtotime($rs->fields['finish_date']))), (date('i',strtotime($rs->fields['confirmation_time']))-date('i',strtotime($rs->fields['finish_date']))), (date('s',strtotime($rs->fields['confirmation_time']))-date('s',strtotime($rs->fields['finish_date']))), (date('m',strtotime($rs->fields['confirmation_time']))-date('m',strtotime($rs->fields['finish_date']))), (date('d',strtotime($rs->fields['confirmation_time']))-date('d',strtotime($rs->fields['finish_date']))), (date('Y',strtotime($rs->fields['confirmation_time']))-date('Y',strtotime($rs->fields['finish_date']))) );
				//echo $mk_selisih." - ".mktime(1,0,0,0,0,0)."<br>";
				$selisih = date('H:i:s', $mk_selisih);
			}else $selisih = " - ";

			# myTask : response time
			if($rs->fields['tgl_konfirm'] != '' && $rs->fields['finish_date'] != ''){
				if($rs->fields['finish_date'] > $rs->fields['tgl_konfirm'])
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['finish_date']))-date('H',strtotime($rs->fields['tgl_konfirm']))), (date('i',strtotime($rs->fields['finish_date']))-date('i',strtotime($rs->fields['tgl_konfirm']))), (date('s',strtotime($rs->fields['finish_date']))-date('s',strtotime($rs->fields['tgl_konfirm']))), (date('m',strtotime($rs->fields['finish_date']))-date('m',strtotime($rs->fields['tgl_konfirm']))), (date('d',strtotime($rs->fields['finish_date']))-date('d',strtotime($rs->fields['tgl_konfirm']))), (date('Y',strtotime($rs->fields['finish_date']))-date('Y',strtotime($rs->fields['tgl_konfirm']))) );
				else
				$mk_selisih = mktime( (date('H',strtotime($rs->fields['tgl_konfirm']))-date('H',strtotime($rs->fields['finish_date']))), (date('i',strtotime($rs->fields['tgl_konfirm']))-date('i',strtotime($rs->fields['finish_date']))), (date('s',strtotime($rs->fields['tgl_konfirm']))-date('s',strtotime($rs->fields['finish_date']))), (date('m',strtotime($rs->fields['tgl_konfirm']))-date('m',strtotime($rs->fields['finish_date']))), (date('d',strtotime($rs->fields['tgl_konfirm']))-date('d',strtotime($rs->fields['finish_date']))), (date('Y',strtotime($rs->fields['tgl_konfirm']))-date('Y',strtotime($rs->fields['finish_date']))) );
				$selisih_kedatangan = date('H:i:s', $mk_selisih);
			}else $selisih_kedatangan = " - ";

			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VNORM'		=> $this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ")),
				'VNAMAPASIEN'		=> $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')) == 0 ? $base->dbGetOne("SELECT nama_bebas FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ") : $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$rs->fields('regpid')." ")." "),
				'VNOREG'		=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$rs->fields['regpid']." "),
				'VDEPT'		=> $base->dbGetOne("SELECT name_formal FROM department WHERE did = (SELECT current_dept_nr FROM regpatient WHERE regpid = ".$rs->fields['regpid'].") "),
				'VPEMERIKSAAN'		=> $pemeriksaan[$rs->fields['locid']],
				'VWAKTUKONF'		=> $rs->fields['confirmation_time'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['confirmation_time'])),
				'VWAKTUEND'		=> $rs->fields['finish_date'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['finish_date'])),
				'VWAKTU_PESAN'		=> $rs->fields['create_time'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['create_time'])),
				'VREGDATE'		=> $rs->fields['reg_date'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['reg_date'])),
				'VSELWAKTU'		=> $selisih,
				'VWAKTUKONF_KEDATANGAN'		=> $rs->fields['tgl_konfirm'] == '' ? ' - ' : date('d-m-Y H:i:s', strtotime($rs->fields['tgl_konfirm'])), # myTask : response time
				'VSELWAKTU_KEDATANGAN'		=> $selisih_kedatangan, # myTask : response time
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rs->movenext();
		}

		$this->tpl = $tpl;
	}
}
?>
