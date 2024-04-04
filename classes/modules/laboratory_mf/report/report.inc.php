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
    
	
	function sub_report_lab_rujukan($base)
	{
		$tpl=$base->_get_tpl('report_lab_rujukan.html');
		$pid = preg_replace("/\D/","",$this->get_var('nm_rm'));			
		$locid =@intval($this->get_var('locid'));
		$name_real =strtolower($this->get_var('name_real'));
		$vcb_supp = $this->get_var('kode_supp');
		$tpl ->defineDynamicBlock('row');
		
		$sql = "SELECT a.lodid,c.locid,TO_CHAR(c.order_date,'DD-MM-YYYY') as order_date,TO_CHAR(c.sampling_date,'DD-MM-YYYY') as sampling_date,d.regpid,d.pid,
				d.modify_id,a.kode_supp,d.nama_bebas,a.kode_brg,e.name_real FROM
				 spb_gudang_kecil_d a, laboratory_order_chem_detail b,laboratory_order_chem c,regpatient d,person e
				 WHERE a.lodid = b.lodid AND b.locid=c.locid AND c.regpid=d.regpid AND d.pid=e.pid";
		
		if ($pid != '')$sql .= " AND d.pid = '{$pid}'";
		if ($locid != '')$sql .= " AND c.locid = '{$locid}'";
		if ($name_real != '')$sql .= " AND ((LOWER(e.name_real) LIKE '%%{$name_real}%%') OR (LOWER(d.nama_bebas) LIKE '%%{$name_real}%%'))";
		if ($vcb_supp != '') $sql.=" AND a.kode_supp='{$vcb_supp}' ";
		$sql .= " ORDER BY c.order_date desc";
		$rs  = $base->dbquery($sql);
		
		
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
			
			));
		}
		$i=1;
		
		while(!$rs->EOF)
		{
			$vno_pid = ($rs->fields['pid']!=0)?$this->get_medical_record_id($rs->fields['pid']):'<em>Px Bebas</em>';
			$vnama = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'];
			$nama_supp = ($rs->fields['kode_supp'] != '')?$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp ='{$rs->fields['kode_supp']}' AND is_lab='t'"):'';
			$tpl->assignDynamic('row',array(
					'VNO'			=> $i,
					'VTGL_ORDER'	=> $rs->fields['order_date'],
					'VTGL_SAMPLING'	=> $rs->fields['sampling_date'],
					'VNO_RM'		=> $vno_pid,
					'VNAMA'			=> $vnama,
					'VNO_REGISTRASI'=> $this->get_admit_id($rs->fields['regpid']),
					'VNO_ORDER'		=> $rs->fields['locid'],
					'VPEMERIKSAAN'	=> $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$rs->fields['kode_brg']}'"),
					'VORDER'		=> $base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['modify_id']}"),
					'VRUJUKAN'		=> $nama_supp,
			));
		
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->moveNext();
		}
		
		$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t'");      
		$cb_supp = $rs_supp->getMenu2('kode_supp'.$rschild->fields['lodid'],$vcb_supp,true,false,0,'class="textbox" id="kode_supp'.$rschild->fields['lodid'].'" onchange="getKodeBrg(\''.$rschild->fields['lpid'].'\',this,\''.$rschild->fields['lodid'].'\')"');
		
		$tpl->assign(array(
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
		#$base->db->debug=true;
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
        
        #$rs_rujukan   = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t'");
        $rs_dokter    = $base->dbQuery("SELECT name_real,pid FROM person WHERE is_doctor='t' order by name_real");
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
        ));
        
	 if($doctor_id!='')
        $sqladd .=" AND a.doctor_id=$doctor_id";
 
     /*if($kode_rujukan!='')
        $sqladd .= " AND b.kode_supp='$kode_rujukan'";*/
 
     if($tipe=='out')
        $sqladd .=" AND d.pid<>0";
     elseif($tipe=='otc')
        $sqladd .=" AND d.pid=0";

    $sql ="SELECT a.order_date, (CASE WHEN (d.pid = 0) THEN d.nama_bebas ELSE e.name_real END)AS nama_pasien, c.lpname, d.pid, a.tester_id AS dokter,(CASE WHEN bpr.ifirm_id is not null THEN bpr.real_amount ELSE bpr.amount END) AS amount, a.is_finished, a.locid
           FROM laboratory_order_chem a
           INNER JOIN laboratory_order_chem_detail b ON (a.locid=b.locid)
           INNER JOIN laboratory_param c ON(c.lpid=b.lpid AND b.lpid_parent IS NULL)
           INNER JOIN regpatient d ON(a.regpid=d.regpid)
           INNER JOIN person e ON(d.pid=e.pid)
           INNER JOIN bill_patient_row bpr ON(bpr.bill_id=b.lodid AND bpr.regpid=a.regpid)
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
		#$base->db->debug=true;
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
}
