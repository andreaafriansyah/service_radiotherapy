<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class rekap_jasa_medis extends keuangan
{

  //parameter 'base' is a caller class that extends base class
  function rekap_jasa_medis(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan.rekap_jasa_medis: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan.rekap_jasa_medis: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->info_rs($base,$tpl);

    $this->tpl =& $tpl;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	*/
	function sub_controller($base)/*{{{*/
	{
		//print('kontroller bapak : '.$_SERVER['REQUEST_URI'].'<br>');
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else
		{
		  if ($this->get_var('type') == 'accounting')
			return $this->sub_view_acc_flow($base);
		  else //default
			return $this->sub_view_flow($base);
		}
	}/*}}}*/
  
  function sub_lap_rekap_jasa_medis($base)/*{{{*/
  {
	set_time_limit(0);
	
	$prn = $this->get_var('prn');
	$excel = $this->get_var('to_excel');
    $tpl = $base->_get_tpl("lap_rekap_jasa_medis.html");
	
	if($excel)
	{
		$tpl = $base->_get_tpl("lap_rekap_jasa_medis_xls.html");
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_jasa_medis.'.xls);					
	} 
	elseif($prn)
	{
		$tpl = $base->_get_tpl("lap_rekap_jasa_medis_prn.html");
	}
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	$m	= $this->get_var('m',date('m'));
	$ynow = $this->get_var('ryear',date('Y'));
	
	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
					FROM gl_period ORDER BY thn";
	$rs = $base->dbQuery($sql);
	$ryear = '<select name="ryear" id="ryear">';
	while (!$rs->EOF)
	{
	  $sel = '';
	  $i = $rs->fields['thn'];
	  if ($i == $ynow) $sel = 'selected';
	  $ryear .= "<option value='$i' $sel>$i</option>";
	  $rs->moveNext();
	}
	$ryear .= "</select>";
	switch($m)
	{
		case '01' : $vbln=$base->getLang('Januari');break;
		case '02' : $vbln=$base->getLang('Februari');break;
		case '03' : $vbln=$base->getLang('Maret');break;
		case '04' : $vbln=$base->getLang('April');break;
		case '05' : $vbln=$base->getLang('Mei');break;
		case '06' : $vbln=$base->getLang('Juni');break;
		case '07' : $vbln=$base->getLang('Juli');break;
		case '08' : $vbln=$base->getLang('Agustus');break;
		case '09' : $vbln=$base->getLang('September');break;
		case '10' : $vbln=$base->getLang('Oktober');break;
		case '11' : $vbln=$base->getLang('November');break;
		case '12' : $vbln=$base->getLang('Desember');break;
		default:$vbln='Not Defined';break;
	}	
	
	$tpl->assign(array(
		'VCB_MONTH'	=> $dp->get_combo_option_month_long2($m),
		'VCB_YEAR'	=> $ryear,
		'VBLN' => $vbln,
		'VM'	=> $m,
		'VYEAR' => $ynow
	));
	
	$bulan = ltrim($m,'0');
	/*
	$sql = "select b.name_real
			from ap_medical_service a
				inner join person b on b.pid=a.pid --and status=0
			where date_part('month', a.apdate) = '{$bulan}' and date_part('year', a.apdate) = '{$ynow}'
			group by b.name_real
			order by lower(b.name_real)";	
	*/
		
	// catatan : jangan ada perubahan id department
	// kalo ada perubahan ya rubah aja did yg di query nya
	$sql1 = "select x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, sum(x.tunai_rj) as tunai_rj, sum(x.tunai_ri) as tunai_ri,
					sum(x.tunai_rd) as tunai_rd, sum(x.tunai_md) as tunai_md, 
					sum(x.pelunasan_rj) as pelunasan_rj, sum(x.pelunasan_ri) as pelunasan_ri,
					sum(x.pelunasan_rd) as pelunasan_rd, sum(x.pelunasan_md) as pelunasan_md, 
					sum(x.jasa_kena_pajak) as jasa_kena_pajak,
					sum(x.penambahan) as penambahan, sum(x.pengurangan) as pengurangan,
					x.gross_addless 
			from (
			select a.cbiid, date_part('year',a.cbidate) as thn, (a.pay_amount-a.pph) as netto, a.pph, b.pid, b.name_real, 
					sum(case when f.ifirm_id is null and f.current_dept_nr<>15 and f.current_dept_nr<>16 
							and f.current_dept_nr<>23 and f.current_dept_nr<>27 
							and f.current_dept_nr<>81 and f.current_dept_nr<>18 
							and f.current_dept_nr<>5 then 
						d.amount else 0 end) as tunai_rj,
					sum(case when f.ifirm_id is null and f.current_dept_nr=5 then d.amount else 0 end) as tunai_ri,
					sum(case when f.ifirm_id is null and f.current_dept_nr=18 then d.amount else 0 end) as tunai_rd,
					sum(case when f.ifirm_id is null and (f.current_dept_nr=15 or f.current_dept_nr=16 
							or f.current_dept_nr=23 or f.current_dept_nr=27 
							or f.current_dept_nr=81) then 
						d.amount else 0 end) as tunai_md,
					sum(case when f.ifirm_id is not null and f.current_dept_nr<>15 and f.current_dept_nr<>16 
							and f.current_dept_nr<>23 and f.current_dept_nr<>27 
							and f.current_dept_nr<>81 and f.current_dept_nr<>18 
							and f.current_dept_nr<>5 then 
						d.amount else 0 end) as pelunasan_rj,
					sum(case when f.ifirm_id is not null and f.current_dept_nr=5 then d.amount else 0 end) as pelunasan_ri,
					sum(case when f.ifirm_id is not null and f.current_dept_nr=18 then d.amount else 0 end) as pelunasan_rd,
					sum(case when f.ifirm_id is not null and (f.current_dept_nr=15 or f.current_dept_nr=16 
							or f.current_dept_nr=23 or f.current_dept_nr=27 
							or f.current_dept_nr=81) then 
						d.amount else 0 end) as pelunasan_md,
					sum(d.amount_gross) as jasa_kena_pajak,
					sum(case when c.cbid_type=2 and c.debet>0 then c.debet else 0 end) as penambahan, 
					sum(case when c.cbid_type=2 and c.credit>0 then c.credit else 0 end) as pengurangan,
					a.gross_addless
			from cashbank_inout a
				inner join person b on a.ref_id=b.pid
				inner join cashbank_inoutdetail c on c.cbiid=a.cbiid
				left join ap_medical_service d on d.amsid=c.ref_id
				left join bill_patient e on e.bpid=d.bpid
				left join regpatient f on f.regpid=e.regpid 
			where a.cbitype=4 and date_part('month', date(a.cbidate))='{$bulan}' 
				and date_part('year', date(a.cbidate))='{$ynow}' 
			group by a.cbiid, date_part('year',a.cbidate), a.pay_amount, a.pph, b.pid, b.name_real, f.current_dept_nr, a.gross_addless
				) x 
			group by x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, x.gross_addless";
	$rs1 = $base->dbQuery($sql1);
	$i=0;
	if(!$rs1->EOF) while(!$rs1->EOF)
	{
		$arr[$rs1->fields['pid']]['pid'] = $rs1->fields['pid'];
		$arr[$rs1->fields['pid']]['name_real'] = $rs1->fields['name_real'];
		$arr[$rs1->fields['pid']]['tunai_rj'] = $rs1->fields['tunai_rj'];
		$arr[$rs1->fields['pid']]['tunai_ri'] = $rs1->fields['tunai_ri'];
		$arr[$rs1->fields['pid']]['tunai_rd'] = $rs1->fields['tunai_rd'];
		$arr[$rs1->fields['pid']]['tunai_md'] = $rs1->fields['tunai_md'];		
		$arr[$rs1->fields['pid']]['pelunasan_rj'] = $rs1->fields['pelunasan_rj'];
		$arr[$rs1->fields['pid']]['pelunasan_ri'] = $rs1->fields['pelunasan_ri'];
		$arr[$rs1->fields['pid']]['pelunasan_rd'] = $rs1->fields['pelunasan_rd'];
		$arr[$rs1->fields['pid']]['pelunasan_md'] = $rs1->fields['pelunasan_md'];
		$arr[$rs1->fields['pid']]['bruto'] = $rs1->fields['tunai_rj']+$rs1->fields['tunai_ri']+$rs1->fields['tunai_rd']+$rs1->fields['tunai_md']+$rs1->fields['pelunasan_rj']+$rs1->fields['pelunasan_ri']+$rs1->fields['pelunasan_rd']+$rs1->fields['pelunasan_md'];
		$arr[$rs1->fields['pid']]['jasa_kena_pajak'] = $rs1->fields['jasa_kena_pajak']+$rs1->fields['penambahan']+$rs1->fields['gross_addless']-$rs1->fields['pengurangan'];
		$arr[$rs1->fields['pid']]['penambahan'] = $rs1->fields['penambahan'];
		$arr[$rs1->fields['pid']]['pengurangan'] = $rs1->fields['pengurangan'];
		
		//PPh21
		/*$sqd = "SELECT SUM(a.pph) as pph, SUM(b.cbid_amount) as cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount,0)) as cbid_amount FROM (
            	  SELECT cbiid, c.amount_gross as cbid_amount 
                  FROM cashbank_inoutdetail b, ap_medical_service c
                  WHERE b.ref_id=c.amsid AND b.cbid_type IS NULL
            	    
                  UNION ALL
                  SELECT cbiid, (COALESCE(debet,0)-COALESCE(credit,0)) as cbid_amount
                  FROM cashbank_inoutdetail
                  WHERE ref_id IN (-1,-2,-3,-4,-5) AND cbid_type=2
                  )ax GROUP BY cbiid
              ) b ON (a.cbiid=b.cbiid)
            WHERE  a.cbitype=4 AND a.ref_id={$rs1->fields['pid']} AND a.cbistatus=4
              AND date_part('year',paydate)='{$ynow}' AND a.cbiid <> ".$rs1->fields['cbiid'];
		$rd = $base->dbQuery($sqd);*/
		
		//opening balance gross income dan pph21
    	$opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid={$rs1->fields['pid']}"));
	
		$opbal_gross = $opbal[$rs1->fields['thn']]['gross'];
	    $opbal_tax = $opbal[$rs1->fields['thn']]['tax'];
		
		$arr[$rs1->fields['pid']]['gross_ob'] = $opbal_gross;
		$arr[$rs1->fields['pid']]['tax_ob'] = $opbal_tax;
		$arr[$rs1->fields['pid']]['pajak'] = $rs1->fields['pph']; //+$rd->fields['pph'] + $opbal_tax;
		$arr[$rs1->fields['pid']]['netto'] = $rs1->fields['netto'];
		
		$i++;
		$rs1->moveNext();
	}
	
	$sql2 = "select e.pid, e.name_real,
				sum(case when d.current_dept_nr<>15 and d.current_dept_nr<>16 
							and d.current_dept_nr<>23 and d.current_dept_nr<>27 
							and d.current_dept_nr<>81 and d.current_dept_nr<>18 
							and d.current_dept_nr<>5 then 
									c.cost_dr else 0 end) as kredit_rj,
				sum(case when d.current_dept_nr=5 then c.cost_dr else 0 end) as kredit_ri,
				sum(case when d.current_dept_nr=18 then c.cost_dr else 0 end) as kredit_rd,
				sum(case when d.current_dept_nr=15 or d.current_dept_nr=16 
							or d.current_dept_nr=23 or d.current_dept_nr=27 
							or d.current_dept_nr=81 then 
									c.cost_dr else 0 end) as kredit_md
			from gl_ap_ar a
				join gl_ar_ap_jo b on b.gaaid=a.gaaid
				join bill_patient_row c on c.bpid=b.bpid
				join regpatient d on d.regpid=c.regpid and d.ifirm_id is not null
				join person e on e.pid=c.doctor_id
			where b.bpid not in (
							select x.bpid
							from ap_medical_service x
							where date_part('month', x.apdate) <= '{$bulan}' and date_part('year', x.apdate) = '{$ynow}')
			group by e.pid, e.name_real
			order by lower(e.name_real)";
	$rs2 = $base->dbQuery($sql2);
        $i=0;
        if(!$rs2->EOF) while(!$rs2->EOF)
        {
		$arr[$rs2->fields['pid']]['kredit_rj'] = $rs2->fields['kredit_rj'];
		$arr[$rs2->fields['pid']]['kredit_ri'] = $rs2->fields['kredit_ri'];
		$arr[$rs2->fields['pid']]['kredit_rd'] = $rs2->fields['kredit_rd'];
		$arr[$rs2->fields['pid']]['kredit_md'] = $rs2->fields['kredit_md'];
		$rs2->moveNext();
	}
	/*
	echo 'i: '.$i;
	echo '<pre>';
	print_r($arr);
	echo '</pre>';
	*/
	$id_dok = "";
	if($arr && !empty($arr) && count($arr) > 0 && is_array($arr)) foreach($arr as $k => $v)
	{
		$id_dok .= $k.",";
	}
	$id_dok = trim($id_dok,',');	
	
	$sql = "select a.pid, a.nama as name_real
			from list_dokter a
			where a.pid in ({$id_dok})
			order by lower(a.nama)";
	if($excel || $prn)
	{
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
	}
	else
	{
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
	}
	
	if($rs->EOF)
	{
		$tpl->assign(array('row'=>$base->getLang('Tidak ada data'), 'PREVNEXT'=>''));
	}
	else
	{
		$no = ($base->kcfg['maxnum'] * $this->get_var('row')) + 1;
		$arr_i = ($base->kcfg['maxnum'] * $this->get_var('row'));
		$old_header = "";
		while(!$rs->EOF)
		{			
			$tpl->assignDynamic('row', array(
				'vno' => $no++,
				'vdokter' => $rs->fields['name_real'],				
				'vtunai_ri' => $excel ? $arr[$rs->fields['pid']]['tunai_ri'] : $this->format_money($base, $arr[$rs->fields['pid']]['tunai_ri']),
				'vtunai_rj' => $excel ? $arr[$rs->fields['pid']]['tunai_rj'] : $this->format_money($base, $arr[$rs->fields['pid']]['tunai_rj']),
				'vtunai_rd' => $excel ? $arr[$rs->fields['pid']]['tunai_rd'] : $this->format_money($base, $arr[$rs->fields['pid']]['tunai_rd']),
				'vtunai_md' => $excel ? $arr[$rs->fields['pid']]['tunai_md'] : $this->format_money($base, $arr[$rs->fields['pid']]['tunai_md']),
				'vlunas_ri' => $excel ? $arr[$rs->fields['pid']]['pelunasan_ri'] : $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_ri']),
				'vlunas_rj' => $excel ? $arr[$rs->fields['pid']]['pelunasan_rj'] : $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_rj']),
				'vlunas_rd' => $excel ? $arr[$rs->fields['pid']]['pelunasan_rd'] : $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_rd']),
				'vlunas_md' => $excel ? $arr[$rs->fields['pid']]['pelunasan_md'] : $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_md']),
				'vgross' => $excel ? $arr[$rs->fields['pid']]['bruto'] : $this->format_money($base, $arr[$rs->fields['pid']]['bruto']),
				'vjasa_kena_pajak' => $excel ? $arr[$rs->fields['pid']]['jasa_kena_pajak'] : $this->format_money($base, $arr[$rs->fields['pid']]['jasa_kena_pajak']),
				'vpenambahan' => $excel ? $arr[$rs->fields['pid']]['penambahan'] : $this->format_money($base, $arr[$rs->fields['pid']]['penambahan']),
				'vpengurangan' => $excel ? $arr[$rs->fields['pid']]['pengurangan'] : $this->format_money($base, $arr[$rs->fields['pid']]['pengurangan']),
				'vgrossopenbalance' => $excel ? $arr[$rs->fields['pid']]['gross_ob'] : $this->format_money($base, $arr[$rs->fields['pid']]['gross_ob']),
				'vpphpenbalance' => $excel ? $arr[$rs->fields['pid']]['tax_ob'] : $this->format_money($base, $arr[$rs->fields['pid']]['tax_ob']),
				'vpajak' => $excel ? $arr[$rs->fields['pid']]['pajak'] : $this->format_money($base, $arr[$rs->fields['pid']]['pajak']),
				'vnetto' => $excel ? $arr[$rs->fields['pid']]['netto'] : $this->format_money($base, $arr[$rs->fields['pid']]['netto']),
				'vkredit_rj' => $excel ? $arr[$rs->fields['pid']]['kredit_rj'] : $this->format_money($base, $arr[$rs->fields['pid']]['kredit_rj']),
				'vkredit_ri' => $excel ? $arr[$rs->fields['pid']]['kredit_ri'] : $this->format_money($base, $arr[$rs->fields['pid']]['kredit_ri']),
				'vkredit_rd' => $excel ? $arr[$rs->fields['pid']]['kredit_rd'] : $this->format_money($base, $arr[$rs->fields['pid']]['kredit_rd']),
				'vkredit_md' => $excel ? $arr[$rs->fields['pid']]['kredit_md'] : $this->format_money($base, $arr[$rs->fields['pid']]['kredit_md']),
			));
			
			$tpl->parseConcatDynamic('row');			
			$rs->moveNext();
		}
	}
			
	$tpl->assign(array(					
		'JUDUL'	=> $base->getlang('LAPORAN REKAP JASA MEDIS'),
		'BULAN'	=> $base->getLang('Bulan'),
		'TAHUN' => $base->getLang('Tahun'),
		'CARI'	=> $base->getLang('Cari'),
		'Nama Dokter' => $base->getLang('Nama Dokter'),
		'Tunai'	=> $base->getLang('Tunai'),
		'Pelunasan'	=> $base->getLang('Pelunasan'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'Penambahan'	=> $base->getLang('Penambahan'),
		'Pengurangan'	=> $base->getLang('Pengurangan'),
		'Pajak'	=> $base->getLang('Pajak'),
		'Kredit'	=> $base->getLang('Kredit'),
		'SID'	=> MYSID,
	));
	
	
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_rinci($base)/*{{{*/
  {  
	$tpl = $base->_get_tpl("lap_honor_dokter_rinci.html");
	$dp = new dateparse;
	$prn = $this->get_var('prn');
	$excel = $this->get_var('to_excel');
	
	if($excel)
	{
		$tpl = $base->_get_tpl("lap_honor_dokter_rinci_xls.html");
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_honor_dokter_rinci.'.xls);					
	} 
	elseif($prn)
	{
		$tpl = $base->_get_tpl("lap_honor_dokter_rinci_prn.html");
	}
	$tpl->defineDynamicBlock(array('row','row2','row3','row4'));
	$dp = new dateparse;
	
	$m	= $this->get_var('m',date('m'));
	$ynow = $this->get_var('ryear',date('Y'));
	
	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
					FROM gl_period ORDER BY thn";
	$rs = $base->dbQuery($sql);
	$ryear = '<select name="ryear" id="ryear">';
	while (!$rs->EOF)
	{
	  $sel = '';
	  $i = $rs->fields['thn'];
	  if ($i == $ynow) $sel = 'selected';
	  $ryear .= "<option value='$i' $sel>$i</option>";
	  $rs->moveNext();
	}
	$ryear .= "</select>";
	switch($m)
	{
		case '01' : $vbln=$base->getLang('Januari');break;
		case '02' : $vbln=$base->getLang('Februari');break;
		case '03' : $vbln=$base->getLang('Maret');break;
		case '04' : $vbln=$base->getLang('April');break;
		case '05' : $vbln=$base->getLang('Mei');break;
		case '06' : $vbln=$base->getLang('Juni');break;
		case '07' : $vbln=$base->getLang('Juli');break;
		case '08' : $vbln=$base->getLang('Agustus');break;
		case '09' : $vbln=$base->getLang('September');break;
		case '10' : $vbln=$base->getLang('Oktober');break;
		case '11' : $vbln=$base->getLang('November');break;
		case '12' : $vbln=$base->getLang('Desember');break;
		default:$vbln='Not Defined';break;
	}	
	
	$sql_doc = "select nama,pid from list_dokter order by lower(nama)";
	$cb = $base->dbQuery($sql_doc);
	$cbDokter = $cb->getMenu2('doc_id', $this->get_var('doc_id'), true, false, 0, 'id="doc_id"');
	
	$tpl->assign(array(
		'VCB_MONTH'	=> $dp->get_combo_option_month_long2($m),
		'VCB_YEAR'	=> $ryear,
		'VBLN' => $vbln,
		'VM'	=> $m,
		'VYEAR' => $ynow,
		'CBDOKTER'=>$cbDokter,
	));
	
	$bulan = ltrim($m,'0');
	
	if($this->get_var('Submit') || $prn || $excel)
	{
		// START: HONOR DOKTER - BELUM DIBAYAR
		$sql = "SELECT a.status,
						(CASE WHEN c.ifirm_id IS NULL THEN 'f' ELSE 't' END) as is_asuransi,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'md'
						END) as tipe_kunjungan,
						b.input_date, c.no_reg, d.name_real, b.description, b.cost_dr, a.amount
				FROM ap_medical_service a
					INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid
					INNER JOIN regpatient c ON c.regpid=b.regpid
					INNER JOIN person d ON d.pid=c.pid
				WHERE a.pid={$this->get_var('doc_id')} AND a.status<>1 AND b.cost_dr>0 AND  
					DATE_PART('month', a.apdate)<='{$bulan}' AND DATE_PART('year', a.apdate)='{$ynow}'
				order by a.status, (CASE WHEN c.ifirm_id IS NULL THEN 'f' ELSE 't' END) desc,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'rd'
						END), b.input_date, c.no_reg";
		$rs = $base->dbQuery($sql);				
		
		$no = $nx = $ny = 1;
		$subjasadr=$subjkp=$subinsjasadr=$subinsjkp=0;			
		if($rs->EOF)
			$tpl->assign(array(
				'row' => '<tr><td colspan="7">'.$base->getLang('Tidak ada data.').'</td></tr>',
			));
		else
			while(!$rs->EOF)
			{
				if($is_asuransi != $rs->fields['is_asuransi'])
				{
					$is_asuransi = $rs->fields['is_asuransi'];
					$instansi = '<tr><td colspan="7" class="label">'.($is_asuransi=='t'?$base->getLang('PASIEN INSTANSI'):$base->getLang('PASIEN PRIBADI')).'</td></tr>';
					
					/*
					$title_total_instansi_lama = $title_total_instansi;
					if($is_asuransi=='t')
						$title_total_instansi = $base->getLang('TOTAL HONOR DOKTER - PELUNASAN BULAN LALU:');
					else
						$title_total_instansi = $base->getLang('TOTAL HONOR DOKTER - PRIBADI:');
					*/
					
					if($ny!=1)
					{
						$subtotal_instansi='<tr><td colspan="4" class="subtotal" align="right">'.$base->getLang('TOTAL HONOR DOKTER - BELUM DIBAYAR:').'</td><td class="subtotal" align="right">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td><td class="subtotal" align="right">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal">&nbsp;</td></tr>';
					}
					
					$ny++;
					$subinsjasadr=$subinsjkp=0;
				} 
				else
				{
					$instansi = $subtotal_instansi = '';
				}
				
				if($is_asuransitgl != $rs->fields['is_asuransi'].$dp->dbtstamp2stringina($rs->fields['input_date']))
				{
					$is_asuransitgl = $rs->fields['is_asuransi'].$dp->dbtstamp2stringina($rs->fields['input_date']);
					$tgl = '<tr><td colspan="7" class="label">Tanggal: '.$dp->dbtstamp2stringina($rs->fields['input_date']).'</td></tr>';
					$no=1;
				}
				else
				{
					$tgl = '';
				}
				
				if($is_asuransiunit != $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'])
				{
					$title_kunjungan_lama = $title_kunjungan;
					$is_asuransiunit = $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'];
					switch($rs->fields['tipe_kunjungan'])
					{
						case 'ri': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Inap');break;
						case 'rj': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Jalan');break;
						case 'rd': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Darurat');break;
						case 'md': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Penunjang');break;
						default: $title_kunjungan = '';break;
					}
					
					if($nx!=1)
					{
						$subtotal_unit='<tr><td colspan="4" class="sum" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td><td class="sum" align="right">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum">&nbsp;</td></tr>';
					}
					$nx++;
					$subjasadr=$subjkp=0;
				}
				else
				{
					$subtotal_unit = '';
				}
				
				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vnoreg' => $rs->fields['no_reg'],
					'vnama' => $rs->fields['name_real'],
					'vtindakan' => $rs->fields['description'],
					'vdr' => $excel ? $rs->fields['cost_dr'] : $this->format_money($base, $rs->fields['cost_dr']),
					'vjkp' => $excel ? $rs->fields['cost_dr'] : $this->format_money($base, $rs->fields['cost_dr']),
					'vnobayar' => $rs->fields['paycode'],
					'SUBTOTAL_UNIT' => $subtotal_unit,
					'SUBTOTAL_INSTANSI' => $subtotal_instansi,
					'INSTANSI' => $instansi,
					'TANGGAL' => $tgl,
				));
				
				$subjasadr+=$rs->fields['cost_dr'];
				$subjkp+=$rs->fields['cost_dr'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['cost_dr'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
			$tpl->assign(array(
				'SUBTOTAL_UNIT_LAST' => '<tr><td colspan="4" class="sum" align="right">'.$title_kunjungan.'</td><td class="sum" align="right">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td><td class="sum" align="right">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum">&nbsp;</td></tr>',
				'SUBTOTAL_INSTANSI_LAST' => '<tr><td colspan="4" class="subtotal" align="right">'.$base->getLang('TOTAL HONOR DOKTER - BELUM DIBAYAR:').'</td><td class="subtotal" align="right">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td><td class="subtotal" align="right">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal">&nbsp;</td></tr>' 
			));
		// END: HONOR DOKTER - BELUM DIBAYAR
		
		// START: HONOR DOKTER - PELUNASAN
		$sql = "SELECT a.status,
						(CASE WHEN c.ifirm_id IS NULL THEN 'f' ELSE 't' END) as is_asuransi,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'md'
						END) as tipe_kunjungan,
						b.input_date, c.no_reg, d.name_real, b.description, b.cost_dr, (b.cost_dr+b.sales_rs) as jkp, f.paycode 
				FROM ap_medical_service a
					INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid
					INNER JOIN regpatient c ON c.regpid=b.regpid
					INNER JOIN person d ON d.pid=c.pid
					JOIN cashbank_inoutdetail e ON e.ref_id=a.amsid
				    JOIN cashbank_inout f ON f.cbiid=e.cbiid 
				WHERE a.pid={$this->get_var('doc_id')} AND f.cbistatus=4 AND b.cost_dr>0 AND  
					DATE_PART('month', f.cbidate)<='{$bulan}' AND DATE_PART('year', f.cbidate)='{$ynow}'
				order by a.status, (CASE WHEN c.ifirm_id IS NULL THEN 'f' ELSE 't' END) desc,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'rd'
						END), b.input_date, c.no_reg";
		$rs = $base->dbQuery($sql);				
		
		$no = $nx = $ny = 1;
		$subjasadr=$subjkp=$subinsjasadr=$subinsjkp=0;			
		$is_asuransi = $is_asuransitgl = $is_asuransiunit = $title_kunjungan = $subtotal_unit = $subtotal_instansi = $instansi = $tgl = "";
		if($rs->EOF)
			$tpl->assign(array(
				'row2' => '<tr><td colspan="7">'.$base->getLang('Tidak ada data.').'</td></tr>',
			));
		else
			while(!$rs->EOF)
			{
				if($is_asuransi != $rs->fields['is_asuransi'])
				{
					$is_asuransi = $rs->fields['is_asuransi'];
					$instansi = '<tr><td colspan="7" class="label">'.($is_asuransi=='t'?$base->getLang('PASIEN INSTANSI'):$base->getLang('PASIEN PRIBADI')).'</td></tr>';
					
					
					$title_total_instansi_lama = $title_total_instansi;
					if($is_asuransi=='t')
						$title_total_instansi = $base->getLang('TOTAL HONOR DOKTER - PELUNASAN BULAN LALU:');
					else
						$title_total_instansi = $base->getLang('TOTAL HONOR DOKTER - PRIBADI:');
										
					if($ny!=1)
					{
						$subtotal_instansi='<tr><td colspan="4" class="subtotal" align="right">'.$title_total_instansi_lama.'</td><td class="subtotal" align="right">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td><td class="subtotal" align="right">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal">&nbsp;</td></tr>';
					}
					
					$ny++;
					$subinsjasadr=$subinsjkp=0;
				} 
				else
				{
					$instansi = $subtotal_instansi = '';
				}
				
				if($is_asuransitgl != $rs->fields['is_asuransi'].$dp->dbtstamp2stringina($rs->fields['input_date']))
				{
					$is_asuransitgl = $rs->fields['is_asuransi'].$dp->dbtstamp2stringina($rs->fields['input_date']);
					$tgl = '<tr><td colspan="7" class="label">Tanggal: '.$dp->dbtstamp2stringina($rs->fields['input_date']).'</td></tr>';
					$no=1;
				}
				else
				{
					$tgl = '';
				}
				
				if($is_asuransiunit != $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'])
				{
					$title_kunjungan_lama = $title_kunjungan;
					$is_asuransiunit = $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'];
					switch($rs->fields['tipe_kunjungan'])
					{
						case 'ri': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Inap');break;
						case 'rj': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Jalan');break;
						case 'rd': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Rawat Darurat');break;
						case 'md': $title_kunjungan = $base->getLang('Total Pasien') .' '. ($rs->fields['is_asuransi']=='t'?$base->getLang('Instansi'):$base->getLang('Pribadi')) .' '. $base->getLang('Penunjang');break;
						default: $title_kunjungan = '';break;
					}
					
					if($nx!=1)
					{
						$subtotal_unit='<tr><td colspan="4" class="sum" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td><td class="sum" align="right">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum">&nbsp;</td></tr>';
					}
					$nx++;
					$subjasadr=$subjkp=0;
				}
				else
				{
					$subtotal_unit = '';
				}
				
				$tpl->assignDynamic('row2', array(
					'vno2' => $no++,
					'vnoreg2' => $rs->fields['no_reg'],
					'vnama2' => $rs->fields['name_real'],
					'vtindakan2' => $rs->fields['description'],
					'vdr2' => $excel ? $rs->fields['cost_dr'] : $this->format_money($base, $rs->fields['cost_dr']),
					'vjkp2' => $excel ? $rs->fields['jkp'] : $this->format_money($base, $rs->fields['jkp']),
					'vnobayar2' => $rs->fields['paycode'],
					'SUBTOTAL_UNIT2' => $subtotal_unit,
					'SUBTOTAL_INSTANSI2' => $subtotal_instansi,
					'INSTANSI2' => $instansi,
					'TANGGAL2' => $tgl,
				));
				
				$subjasadr+=$rs->fields['cost_dr'];
				$subjkp+=$rs->fields['cost_dr'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['cost_dr'];
				
				$tpl->parseConcatDynamic('row2');
				$rs->moveNext();
			}
			
			$tpl->assign(array(
				'SUBTOTAL_UNIT_LAST2' => '<tr><td colspan="4" class="sum" align="right">'.$title_kunjungan.'</td><td class="sum" align="right">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td><td class="sum" align="right">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum">&nbsp;</td></tr>',
				'SUBTOTAL_INSTANSI_LAST2' => '<tr><td colspan="4" class="subtotal" align="right">'.$title_total_instansi.'</td><td class="subtotal" align="right">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td><td class="subtotal" align="right">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal">&nbsp;</td></tr>' 
			));
		// END: HONOR DOKTER - PELUNASAN			
	}
	else
	{
		$tpl->assign(array(
			'row' => '<tr><td colspan="7">&nbsp;</td></tr>',
			'row2' => '<tr><td colspan="7">&nbsp;</td></tr>',
			'SUBTOTAL_UNIT_LAST' => '',
			'SUBTOTAL_INSTANSI_LAST' => '',
			'SUBTOTAL_UNIT_LAST2' => '',
			'SUBTOTAL_INSTANSI_LAST2' => '' 
		));
	}
	
	$tpl->assign(array(					
		'JUDUL'	=> $base->getlang('LAPORAN HONOR DOKTER RINCI'),
		'BULAN'	=> $base->getLang('Bulan'),
		'TAHUN' => $base->getLang('Tahun'),
		'DOKTER'=> $base->getLang('Dokter'),		
		'Pilih dokter dulu'=> $base->getLang('Pilih dokter dulu'),
		'VDOKTER' => $this->_get_doctor_name($base,$this->get_var('doc_id')),
		'CARI'	=> $base->getLang('Cari'),
		'HONOR DOKTER - BELUM DIBAYAR' => $base->getLang('HONOR DOKTER - BELUM DIBAYAR'),
		'HONOR DOKTER - PELUNASAN'	=> $base->getLang('HONOR DOKTER - PELUNASAN'),
		'No Registrasi'	=> $base->getLang('No Registrasi'),
		'Nama Pasien'	=> $base->getLang('Nama Pasien'),
		'Pelayanan/Tindakan'	=> $base->getLang('Pelayanan/Tindakan'),
		'Jasa Dokter'	=> $base->getLang('Jasa Dokter'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'No. Bayar' => $base->getLang('No. Bayar'),
		'SID'	=> MYSID,
	));
	
	$this->tpl =& $tpl;
  }/*}}}*/
  
    
  //-----------------------------------------------------------
}

?>
