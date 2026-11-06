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
  
  function sub_lap_rekap_jasa_medis_old($base)/*{{{*/
  {
	set_time_limit(0);
	
	$prn = $this->get_var('prn');
    $dp = new dateparse;
	$excel = $this->get_var('to_excel');
    $tpl = $base->_get_tpl("lap_rekap_jasa_medis.html");
	if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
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
	
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    $mytgl = explode('-',$tgl1);
    $bulan = $mytgl[1]; 
    $ynow  = $mytgl[2];
    
    switch($bulan)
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
		'VBLN'      => $vbln,
        'VYEAR'     => $ynow,
        'VTGL1'     => $tgl1,
        'VTGL2'     => $tgl2,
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
					sum(x.jasa_kena_pajak) as jasa_kena_pajak,
					sum(x.penambahan) as penambahan, sum(x.pengurangan) as pengurangan,
					x.gross_addless, x.no_rek
			from (
			select a.cbiid, date_part('year',a.cbidate) as thn, (a.pay_amount-a.pph) as netto, a.pph, b.pid, b.name_real, 
					sum(case when f.is_inpatient='f' then 
						d.amount else 0 end) as tunai_rj,
					sum(case when f.is_inpatient='t' then d.amount else 0 end) as tunai_ri,
					sum(d.amount_gross) as jasa_kena_pajak,
					sum(case when c.cbid_type=2 and c.debet>0 then c.debet else 0 end) as penambahan, 
					sum(case when c.cbid_type=2 and c.credit>0 then c.credit else 0 end) as pengurangan,
					a.gross_addless, a.no_rek
			from cashbank_inout a
				inner join person b on a.ref_id=b.pid
				inner join cashbank_inoutdetail c on c.cbiid=a.cbiid
				left join (SELECT a.bpid, a.amount, a.amsid, (a.amount_gross) AS amount_gross FROM ap_medical_service a
                            JOIN (
                                   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, doctor_id, bpid 
                                   FROM bill_patient_row a 
                                   WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                                   GROUP BY doctor_id, bpid
                                 ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)	
                			 ) d on d.amsid=c.ref_id
				left join bill_patient e on e.bpid=d.bpid
				left join regpatient f on f.regpid=e.regpid 
			where a.cbitype=4 and a.cbistatus<>1 
                AND DATE(a.cbidate) BETWEEN '{$tgl1}' AND '{$tgl2}'
                ---and date_part('month', date(a.cbidate))='{$bulan}' and date_part('year', date(a.cbidate))='{$ynow}'
                 
			group by a.cbiid, date_part('year',a.cbidate), a.pay_amount, a.pph, b.pid, b.name_real, f.current_dept_nr, a.gross_addless, a.no_rek
				) x 
			group by x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, x.gross_addless, x.no_rek";
	$rs1 = $base->dbQuery($sql1);
    
    $cbiid = $rs1->fields['cbiid'];
    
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
		$arr[$rs1->fields['pid']]['bruto'] = $rs1->fields['tunai_rj']+$rs1->fields['tunai_ri']+$rs1->fields['penambahan'];
		$arr[$rs1->fields['pid']]['jasa_kena_pajak'] = $rs1->fields['jasa_kena_pajak']+$rs1->fields['penambahan']+$rs1->fields['gross_addless']-$rs1->fields['pengurangan'];
		$arr[$rs1->fields['pid']]['penambahan'] = $rs1->fields['penambahan'];
		$arr[$rs1->fields['pid']]['pengurangan'] = $rs1->fields['pengurangan'];
        $arr[$rs1->fields['pid']]['cc_pot'] = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$rs1->fields['cbiid']." AND cbid_type=3");
        $arr[$rs1->fields['pid']]['keskar'] = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$rs1->fields['cbiid']." AND cbid_type=5");
		$arr[$rs1->fields['pid']]['no_rek'] = $rs1->fields['no_rek'];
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
		$arr[$rs1->fields['pid']]['pajak'] = $rs1->fields['pph'];//+$rd->fields['pph'] + $opbal_tax;
		$arr[$rs1->fields['pid']]['netto'] = $rs1->fields['netto'];
		
		$i++;
		$rs1->moveNext();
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
	
    if($id_dok!='')
	$sql = "select a.pid, a.nama as name_real
			from list_dokter a
			where a.pid in ({$id_dok})
			order by lower(a.nama)";
   else
   $sql="SELECT '' WHERE FALSE";
   
	if($excel || $prn)
	{
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
	}
	else
	{
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
	    
        $base->kcfg['maxnum'] = 80;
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
        $tot_ri = $tot_rj = $tot_penambahan = $tot_gross = $tot_dpp = $tot_pengurang = $tot_pajak = $tot_cc = $tot_keskar = $tot_netto =0 ;
		while(!$rs->EOF)
		{			
			$tpl->assignDynamic('row', array(
				'vno' => $no++,
				'vdokter' => $rs->fields['name_real'],				
                'vnorek' => $arr[$rs->fields['pid']]['no_rek'],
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
                'vcc' => $excel ? $arr[$rs->fields['pid']]['cc_pot'] : $this->format_money($base, $arr[$rs->fields['pid']]['cc_pot']),
                'vkeskar' => $excel ? $arr[$rs->fields['pid']]['keskar'] : $this->format_money($base, $arr[$rs->fields['pid']]['keskar']),
			));
			$tot_ri += $arr[$rs->fields['pid']]['tunai_ri'];
            $tot_rj += $arr[$rs->fields['pid']]['tunai_rj'];
            $tot_penambahan +=  $arr[$rs->fields['pid']]['penambahan'];
            $tot_gross += $arr[$rs->fields['pid']]['bruto'];
            $tot_dpp += $arr[$rs->fields['pid']]['jasa_kena_pajak'];
            $tot_pengurang += $arr[$rs->fields['pid']]['pengurangan'];
            $tot_pajak += $arr[$rs->fields['pid']]['pajak'];
            $tot_cc += $arr[$rs->fields['pid']]['cc_pot'];
            $tot_keskar += $arr[$rs->fields['pid']]['keskar'];
            $tot_netto += $arr[$rs->fields['pid']]['netto'];
            
			$tpl->parseConcatDynamic('row');			
			$rs->moveNext();
		}
	}

	$dirut_utama =  $base->dbGetOne("select data from configs_rs where confname='dirut_utama'");
	$dirut_op =  $base->dbGetOne("select data from configs_rs where confname='dirut_op'");
	$ar_jabatan_finance   =  $base->dbGetOne("select data from configs_rs where confname='ar_jabatan_finance'");
	$kepelayanan    =  $base->dbGetOne("select data from configs_rs where confname='kepelayanan'");
	$james=  $base->dbGetOne("select data from configs_rs where confname='james'");
	$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$wadirut_op=  $base->dbGetOne("select data from configs_rs where confname='wadirut_op'");
			
	$tpl->assign(array(	
		'VDATENOW' => $dp->dbtstamp2stringina(date('Y-m-d H:i:s')),			
		'VDIRUT_UTAMA'	 	=> $dirut_utama,
		'VDIRUTOP'		 	=> $dirut_op,
		'VKAKEU'	 		=> $ar_jabatan_finance,
		'VKEUA'		 		=> $kepelayanan,
		'VJAMES' 			=> $james,
		'VWAKIL_DIRUT' 		=> $wadirut_op,	
		'JUDUL'	=> $base->getlang('LAPORAN REKAP JASA MEDIS'),
		'BULAN'	=> $base->getLang('Bulan'),
		'TAHUN' => $base->getLang('Tahun'),
		'CARI'	=> $base->getLang('Cari'),
		'Nama Dokter' => $base->getLang('Nama Dokter'),
		'Tunai'	=> $base->getLang('Pembayaran'),
		'Pelunasan'	=> $base->getLang('Pelunasan'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'Penambahan'	=> $base->getLang('Penambahan'),
		'Pengurangan'	=> $base->getLang('Pengurangan'),
		'Pajak'	=> $base->getLang('Pajak'),
		'Kredit'	=> $base->getLang('Kredit'),
		'SID'	=> MYSID,
        'vtot_tunai_ri' => $this->format_money($base,$tot_ri),
        'vtot_tunai_rj' => $this->format_money($base,$tot_rj),
        'vtot_penambahan' => $this->format_money($base,$tot_penambahan),
        'vtot_gross'        => $this->format_money($base,$tot_gross),
        'vtot_jasa_kena_pajak' => $this->format_money($base,$tot_pajak),
        'vtot_pengurangan'  => $this->format_money($base,$tot_pengurang),
        'vtot_pajak'        => $this->format_money($base,$tot_pajak),
        'vtot_cc'           => $this->format_money($base,$tot_cc),
        'vtot_keskar'       => $this->format_money($base,$tot_keskar),
        'vtot_netto'        => $this->format_money($base,$tot_netto),
        'VCBIID'            => $cbiid
	));
	
	
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_rinci($base)/*{{{*/
  {  
	$tpl = $base->_get_tpl("lap_honor_dokter_rinci2.html");
	$dp = new dateparse;
	$prn = $this->get_var('prn');
	$excel = $this->get_var('to_excel');
	// if($_SESSION['userdata']->pid=='1') $base->db->debug =true;
	if($excel)
	{
		$tpl = $base->_get_tpl("lap_honor_dokter_rinci_xls2.html");
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_honor_dokter_rinci.'.xls);					
	} 
	elseif($prn)
	{
		$tpl = $base->_get_tpl("lap_honor_dokter_rinci_prn2.html");
	}
	$tpl->defineDynamicBlock(array('row','row2','row3','row4','row5'));
	
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    $mytgl = explode('-',$tgl1);
    $bulan = $mytgl[1]; 
    $ynow  = $mytgl[2];
    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
	$sql_doc = "select nama,pid from list_dokter order by lower(nama)";
	$cb = $base->dbQuery($sql_doc);
	$cbDokter = $cb->getMenu2('doc_id', $this->get_var('doc_id'), true, false, 0, 'id="doc_id"');
	
    switch($bulan)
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
		'CBDOKTER'=>$cbDokter,
        'VTGL1'     => $tgl1,
        'VTGL2'     => $tgl2,
        'VBLN'      => $vbln,
        'VBULAN'      => $vbln,
        'VYEAR'     => $ynow,
				'header_excel' => ($excel) ? $this->temp_kop_excel($base) : '',
				'header_print' => ($prn) ? $this->temp_kop_surat($base) : '',
	));
	
	
	if($this->get_var('Submit') || $prn || $excel)
	{
		// START: HONOR DOKTER - BELUM DIBAYAR
		// KESEPAKATAN DENGAN BU SURYATI
		// DATA MUNCUL PATOKAN PADA TANGGAL A/P
		// YANG MUNCUL BERARTI DATA PASIEN PERUSAHAAN YANG SUDAH DI AKUI AKUN PEMBAYARAN PADA BULAN INI
		// TAPI DILAKUKAN PEMBAYARAN PADA BULAN BERIKUTNYA DAN TIDAK ADA PASIEN PRIBADI
		// OTOMATIS DATA DIPAKSA HANYA MENGAMBIL DATA PERUSAHAAN SAJA KARENA KALAU TIDAK DIFILTER PERUSAHAAN
		// MASIH SUKA COMPLAIN		
		$sql = "SELECT DISTINCT x.* FROM (SELECT (CASE WHEN c.ifirm_id IN ($ifirm_bpjs) THEN 1 WHEN c.ifirm_id NOT IN ($ifirm_bpjs) THEN 2 ELSE 3 END) as is_asuransi,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'md'
						END) as tipe_kunjungan,b.bprid,
						b.input_date, bill.bill_date AS tgl_bill, c.no_reg, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as name_real, b.description, (COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0)) as cost_dr, 
                        --(b.cost_dr+b.sales_rs-b.cost_other_orig-b.cost_jp_orig) as jkp
                        (CASE WHEN b.is_gross_net = 't' OR b.bphid IN (5) THEN
		                  (COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0))
		                  WHEN b.ifirm_id IN ($ifirm_bpjs) THEN
		                  (COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0))
		                ELSE
											(CASE WHEN b.is_paket IS TRUE AND b.coaid_paket_sales IS NOT NULL THEN
	                   	 	COALESCE(b.cost_dr, 0) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_paket, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)                
												ELSE
		                  COALESCE(b.cost_dr, 0) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_rs, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)
											END)
		                END) AS jkp,COALESCE(e.ifirm_name,'UMUM') as penjamin, f.class_name
				FROM bill_patient_row b
					INNER JOIN regpatient c ON c.regpid=b.regpid
					INNER JOIN person d ON d.pid=c.pid
					INNER JOIN ap_medical_service a ON a.bpid=b.bpid AND b.doctor_id = a.pid
					INNER JOIN bill_patient bill ON(bill.bpid=a.bpid)
					LEFT JOIN insurance_firm e ON (c.ifirm_id = e.ifirm_id)
					LEFT JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
				WHERE b.doctor_id={$this->get_var('doc_id')} 
				AND (COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr, 0)+COALESCE(b.selisih_dr_plus,0)) <> 0 AND  					
					DATE_PART('month', a.apdate)='{$bulan}' AND DATE_PART('year', a.apdate)='{$ynow}'
					AND a.amsid NOT IN (SELECT e.ref_id FROM cashbank_inoutdetail e, cashbank_inout f 
										WHERE e.cbiid=f.cbiid AND f.cbitype=4 AND e.cbid_type IS NULL)
				----	AND c.ifirm_id > 0 
				ORDER BY (CASE WHEN c.ifirm_id IN ($ifirm_bpjs) THEN 1 WHEN c.ifirm_id NOT IN ($ifirm_bpjs) THEN 2 ELSE 3 END) desc,
						(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
							WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND 
								c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND 
								c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND 
								c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
							WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
						ELSE 'rd'
						END), bill.bill_date, c.no_reg ) x ORDER BY x.is_asuransi DESC,x.tipe_kunjungan,x.no_reg";
		$rs = $base->dbQuery($sql);				
		
		$no = $nx = $ny = 1;
		$subjasadr=$subjkp=$subinsjasadr=$subinsjkp=0;	
		$is_asuransi = $is_asuransitipe = $instansi = $subtotal_unit = $title_kunjungan_lama = $title_kunjungan = "";		
		if($rs->EOF)
			$tpl->assign(array(
				'row' => '<tr><td class="table-content" colspan="9">'.$base->getLang('Tidak ada data.').'</td></tr>',
			));
		else
			while(!$rs->EOF)
			{
				if($is_asuransi != $rs->fields['is_asuransi'])
				{
					$is_asuransi = $rs->fields['is_asuransi'];
//					$instansi = '<tr><td colspan="10" class="label td_border">'.($is_asuransi=='t'?$base->getLang('PASIEN INSTANSI'):$base->getLang('PASIEN PRIBADI')).'</td></tr>';
					if($is_asuransi == 1){
            $instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN BPJS').'</td></tr>';
          }else if($is_asuransi == 2){
            $instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN INSTANSI').'</td></tr>';
          }else{
            $instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN PRIBADI').'</td></tr>';
          }
				}
				else
				{
					$instansi = '';
				}
				
				if($is_asuransitipe != $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'])
				{
					$title_kunjungan_lama = $title_kunjungan;
					$is_asuransitipe = $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'];
					if($is_asuransi == 1){
            $txt = 'BPJS';
          }else if($is_asuransi == 2){
            $txt = 'Instansi';
          }else{
            $txt = 'Pribadi';
          }

					switch($rs->fields['tipe_kunjungan'])
					{
						case 'ri': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Inap');break;
            case 'rj': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Jalan');break;
            case 'rd': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Darurat');break;
            case 'md': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Penunjang');break;
						default: $title_kunjungan = '';break;
					}
					
					if($nx!=1)
					{
						$subtotal_unit='<tr><td colspan="7" class="sum td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$title_kunjungan_lama.'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td></tr>';
					}
					$nx++;
					$subjasadr=$subjkp=0;
					$no=1;
				}
				else
				{
					$subtotal_unit='';
				}
				
				$tpl->assignDynamic('row', array(
					'vno' => $no++,
					'vnoreg' => $rs->fields['no_reg'],
					'vnama' => $rs->fields['name_real'],
					'vtindakan' => $rs->fields['description'],
					'vdr' => $excel ? intval($rs->fields['cost_dr']) : $this->format_money($base, $rs->fields['cost_dr']),
					'vjkp' => $excel ? intval($rs->fields['jkp']) : $this->format_money($base, $rs->fields['jkp']),
					'vnobayar' => $rs->fields['paycode'],
					'SUBTOTAL_UNIT' => $subtotal_unit,
					'SUBTOTAL_INSTANSI' => $subtotal_instansi,
					'INSTANSI' => $instansi,
					'vtgl' => $dp->dbtstamp2stringina($rs->fields['tgl_bill']),
					'vpenjamin' => $rs->fields['penjamin'],
					'vkelas'	=> $rs->fields['class_name'],
				));
				
				$subjasadr+=$rs->fields['cost_dr'];
				$subjkp+=$rs->fields['jkp'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['jkp'];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
			$tpl->assign(array(
				'SUBTOTAL_UNIT_LAST' => '<tr><td colspan="7" class="sum td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$title_kunjungan.'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td></tr>',
				'SUBTOTAL_INSTANSI_LAST' => '<tr><td colspan="7" class="subtotal td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('TOTAL HONOR DOKTER - BELUM DIBAYAR:').'</td><td class="subtotal" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td></tr>' 
			));
		// END: HONOR DOKTER - BELUM DIBAYAR
		
		// START: HONOR DOKTER - PELUNASAN
		$sql = "SELECT (CASE WHEN c.ifirm_id IN ($ifirm_bpjs) THEN 1 WHEN c.ifirm_id NOT IN ($ifirm_bpjs) THEN 2 ELSE 3 END) as is_asuransi,
								(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
										WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND
												c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND
												c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND
												c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
										WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
								ELSE 'md'
								END) as tipe_kunjungan,b.bprid,
								g.bill_date as input_date, c.no_reg, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as name_real, b.description, b.cost_dr-COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0) as cost_dr,
								--(CASE WHEN b.is_gross_net='t' THEN b.cost_dr ELSE (b.cost_dr+b.sales_rs) END) as jkp
								(CASE WHEN b.is_gross_net = 't' THEN
				                  COALESCE(b.cost_dr, 0) -COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0)
				                  WHEN b.ifirm_id IN ($ifirm_bpjs) THEN
				                  COALESCE(b.cost_dr, 0) -COALESCE(b.selisih_dr,0)+COALESCE(b.selisih_dr_plus,0)
				                ELSE
				                  --COALESCE(b.cost_dr, 0) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_rs, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)
												(CASE WHEN b.is_paket IS TRUE AND b.coaid_paket_sales IS NOT NULL THEN
                        COALESCE(b.cost_dr, 0) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_paket, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)
                        ELSE
                      COALESCE(b.cost_dr, 0) + COALESCE(b.cost_jp, 0) + COALESCE(b.cost_other, 0) + COALESCE(b.sales_rs, 0) - COALESCE(b.sales_bahp, 0) - COALESCE(b.cost_jp, 0) - COALESCE(b.cost_other, 0)
                      END)
				                END) AS jkp
								, f.paycode,COALESCE(i.ifirm_name,'UMUM') as penjamin, h.class_name
				FROM ap_medical_service a
						INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid
						INNER JOIN bill_patient g ON g.bpid=b.bpid
						INNER JOIN regpatient c ON c.regpid=b.regpid
						INNER JOIN person d ON d.pid=c.pid
						INNER JOIN cashbank_inoutdetail e ON e.ref_id=a.amsid AND e.cbid_type IS NULL
						INNER JOIN cashbank_inout f ON f.cbiid=e.cbiid AND f.cbitype=4
						LEFT JOIN insurance_firm i ON (c.ifirm_id = i.ifirm_id)
          LEFT JOIN vhotel_allbed h ON (c.current_bed_nr = h.hbid)
				WHERE b.doctor_id={$this->get_var('doc_id')} AND f.cbistatus<>1 AND (COALESCE(b.cost_dr,0)-COALESCE(b.selisih_dr, 0)+COALESCE(b.selisih_dr_plus,0)) <> 0 AND
						DATE(f.cbidate) BETWEEN '{$tgl1}' AND '{$tgl2}'
                        ---DATE_PART('month', f.cbidate)='{$bulan}' AND DATE_PART('year', f.cbidate)='{$ynow}'
				ORDER BY (CASE WHEN c.ifirm_id IN ($ifirm_bpjs) THEN 1 WHEN c.ifirm_id NOT IN ($ifirm_bpjs) THEN 2 ELSE 3 END) desc,
								(CASE WHEN c.is_inpatient='t' AND c.current_dept_nr=5 THEN 'ri'
										WHEN c.is_inpatient='f' AND c.current_dept_nr<>15 AND
												c.current_dept_nr<>16 AND c.current_dept_nr<>23 AND
												c.current_dept_nr<>27 AND c.current_dept_nr<>81 AND
												c.current_dept_nr<>18 AND c.current_dept_nr<>5 THEN 'rj'
										WHEN c.is_inpatient='f' AND c.current_dept_nr=18 THEN 'rd'
								ELSE 'rd'
								END), g.bill_date, c.no_reg";
		$rs = $base->dbQuery($sql);				
		
		$no = $nx = $ny = 1;
		$subjasadr=$subjkp=$subinsjasadr=$subinsjkp=0;	
		$is_asuransi = $is_asuransitipe = $instansi = $subtotal_unit = $title_kunjungan_lama = $title_kunjungan = "";
		if($rs->EOF)
			$tpl->assign(array(
				'row2' => '<tr><td class="table-content" colspan="9">'.$base->getLang('Tidak ada data.').'</td></tr>',
			));
		else
			while(!$rs->EOF)
			{
				if($is_asuransi != $rs->fields['is_asuransi'])
				{
					$is_asuransi = $rs->fields['is_asuransi'];
					if($is_asuransi == 1){
						$instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN BPJS').'</td></tr>';
					}else if($is_asuransi == 2){
						$instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN INSTANSI').'</td></tr>';
					}else{
						$instansi = '<tr><td colspan="9" class="label td_border" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('PASIEN PRIBADI').'</td></tr>';
					}
					//$instansi = '<tr><td colspan="10" class="label td_border">'.($is_asuransi=='t'?$base->getLang('PASIEN INSTANSI'):$base->getLang('PASIEN PRIBADI')).'</td></tr>';					
				}
				else
				{
					$instansi = '';
				}
				
				if($is_asuransitipe != $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'])
				{
					$title_kunjungan_lama = $title_kunjungan;
					$is_asuransitipe = $rs->fields['is_asuransi'].$rs->fields['tipe_kunjungan'];
					if($is_asuransi == 1){
            $txt = 'BPJS';
          }else if($is_asuransi == 2){
            $txt = 'Instansi';
          }else{
            $txt = 'Pribadi';
          }

					switch($rs->fields['tipe_kunjungan'])
					{
						case 'ri': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Inap');break;
						case 'rj': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Jalan');break;
						case 'rd': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Rawat Darurat');break;
						case 'md': $title_kunjungan = $base->getLang('Total Pasien') .' '. $txt .' '. $base->getLang('Penunjang');break;
						default: $title_kunjungan = '';break;
					}
					
					if($nx!=1)
					{
							$subtotal_unit='<tr><td colspan="7" class="sum td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$title_kunjungan_lama.'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td></tr>';

					}
					$nx++;
					$subjasadr=$subjkp=0;
					$no=1;
				}
				else
				{
					$subtotal_unit='';
				}
				
				$tpl->assignDynamic('row2', array(
					'vno2' => $no++,
					'vnoreg2' => $rs->fields['no_reg'],
					'vnama2' => $rs->fields['name_real'],
					'vtindakan2' => $rs->fields['description'],
					'vdr2' => $excel ? intval($rs->fields['cost_dr']) : $this->format_money($base, $rs->fields['cost_dr']),
					'vjkp2' => $excel ? intval($rs->fields['jkp']) : $this->format_money($base, $rs->fields['jkp']),
					'vnobayar2' => $prn || $excel ? '' : $rs->fields['paycode'],
					'SUBTOTAL_UNIT2' => $subtotal_unit,
					'SUBTOTAL_INSTANSI2' => $subtotal_instansi,
					'INSTANSI2' => $instansi,
					'vtgl2' => $dp->dbtstamp2stringina($rs->fields['input_date']),
					'vpenjamin2' => $rs->fields['penjamin'],
          'vkelas2'  => $rs->fields['class_name'],

				));
				
				$subjasadr+=$rs->fields['cost_dr'];
				$subjkp+=$rs->fields['jkp'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['jkp'];
				
				$tpl->parseConcatDynamic('row2');
				$rs->moveNext();
			}
			
			$title_total_instansi = $base->getLang('TOTAL HONOR DOKTER - PELUNASAN:');
			$tpl->assign(array(
        'SUBTOTAL_UNIT_LAST2' => '<tr><td colspan="7" class="sum td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$title_kunjungan.'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjkp : $this->format_money($base, $subjkp)).'</td><td class="sum" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subjasadr : $this->format_money($base, $subjasadr)).'</td></tr>',
        'SUBTOTAL_INSTANSI_LAST2' => '<tr><td colspan="7" class="subtotal td_border" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.$base->getLang('TOTAL HONOR DOKTER - PELUNASAN:').'</td><td class="subtotal" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subinsjkp : $this->format_money($base, $subinsjkp)).'</td><td class="subtotal" align="right" style="font-size: 8pt !important; font-family: \'Tw Cen MT\', sans-serif !important;">'.($excel ? $subinsjasadr : $this->format_money($base, $subinsjasadr)).'</td></tr>'
      ));	
		// END: HONOR DOKTER - PELUNASAN	
		
		$sql = "SELECT f.cbidate as input_date, '' as no_reg, 
					(CASE WHEN e.cbid_type=2 THEN 
						CASE WHEN e.debet>0 THEN 'Penambahan' ELSE 'Pengurangan' END
					ELSE     	
						CASE WHEN e.debet>0 THEN 'Bukan Potongan' ELSE 'Potongan' END
					END) as name_real,
					COALESCE(b.coacode,' ') || ' ' || COALESCE(b.coaname,' ') || ' ' || COALESCE(e.cbdnote,' ') as description,
					(CASE WHEN e.cbid_type=2 THEN 
						CASE WHEN e.debet>0 THEN e.debet ELSE e.credit*-1 END
					ELSE     	
						CASE WHEN e.debet>0 THEN e.debet ELSE e.credit*-1 END
					END) as cost_dr, f.gross_addless
				FROM cashbank_inoutdetail e 
					INNER JOIN cashbank_inout f ON f.cbiid=e.cbiid AND f.cbitype=4
					INNER JOIN gl_coa b ON b.coaid=e.coaid
				WHERE f.ref_id={$this->get_var('doc_id')} AND f.cbistatus<>1 AND e.cbid_type IS NOT NULL
						AND f.cbitype=4 AND e.ref_id<0
						AND DATE(f.cbidate) BETWEEN '{$tgl1}' AND '{$tgl2}'
                        ---AND DATE_PART('month', f.cbidate)='{$bulan}' AND DATE_PART('year', f.cbidate)='{$ynow}'
				ORDER BY e.cbid_type DESC";
		$rs = $base->dbQuery($sql);
		
		$no = 1;
		if($rs->EOF)
			$tpl->assign(array(
				'none3' => 'none',
			));
		else 
		{
			if($rs->fields['gross_addless']>0)
			{
				$tpl->assignDynamic('row3', array(
					'vno3' => $no++,
					'vnoreg3' => $rs->fields['no_reg'],
					'vnama3' => '',
					'vtindakan3' => 'Gross Add/Less A/P',
					'vdr3' => $excel ? $rs->fields['gross_addless'] : $this->format_money($base, $rs->fields['gross_addless']),
					'vjkp3' => $excel ? $rs->fields['gross_addless'] : $this->format_money($base, $rs->fields['gross_addless']),
					'vnobayar3' => '',			
					'vtgl3' => $dp->dbtstamp2stringina($rs->fields['input_date']),
				));
			
				$tpl->parseConcatDynamic('row3');
			}

			while(!$rs->EOF)
			{
				$rs->fields['jkp'] = $rs->fields['cost_dr'];
				$tpl->assignDynamic('row3', array(
				'vno3' => $no++,
				'vnoreg3' => $rs->fields['no_reg'],
				'vnama3' => $rs->fields['name_real'],
				'vtindakan3' => $rs->fields['description'],
				'vdr3' => $excel ? $rs->fields['cost_dr'] : $this->format_money($base, $rs->fields['cost_dr']),
				'vjkp3' => $excel ? $rs->fields['jkp'] : $this->format_money($base, $rs->fields['jkp']),
				'vnobayar3' => '',			
				'vtgl3' => $dp->dbtstamp2stringina($rs->fields['input_date']),
				));
		
				$tpl->parseConcatDynamic('row3');
				$rs->moveNext();
			}
		}
        
        $rs_cc = $base->dbQuery("
                  SELECT g.name_real, g.pid, d.no_reg, b.cc_number, b.pay_date, a.amount_gross, a.amount, (a.amount*0.02) AS cc
                  FROM ap_medical_service a
                  INNER JOIN (SELECT bpid, MAX(cc_number) AS cc_number, pay_type, cc_status_done, MAX(pay_date) AS pay_date 
                              FROM bill_patient_payment
                              GROUP BY bpid, pay_type, cc_status_done) b ON(a.bpid=b.bpid)
                  INNER JOIN bill_patient c ON(a.bpid=c.bpid)
                  INNER JOIN regpatient d ON(d.regpid=c.regpid)
                  INNER JOIN cashbank_inoutdetail e ON e.ref_id=a.amsid AND e.cbid_type IS NULL
                  INNER JOIN cashbank_inout f ON f.cbiid=e.cbiid AND f.cbitype=4
                  INNER JOIN person g ON(g.pid=d.pid)
                  WHERE b.pay_type=2 AND b.cc_status_done='1' AND
                		a.pid=".$this->get_var('doc_id')." AND f.cbistatus<>1 AND 
                		---DATE_PART('month', f.cbidate)='{$bulan}' AND DATE_PART('year', f.cbidate)='{$ynow}'
                        DATE(f.cbidate) BETWEEN '{$tgl1}' AND '{$tgl2}'
                  ORDER BY b.pay_date");
       
       if($rs_cc->EOF)
       {
        $tpl->assign(array(
              'row5' => '<tr><td class="table-content" colspan="8">Tidak ada data</td></tr>',
              'VTOTAL_CC'   => '0'
        ));
        
       }	
       
       $tot_cc = 0;
       while(!$rs_cc->EOF)
       {
           $tpl->assignDynamic('row5',array(
                 'VRM'          => $this->get_medical_record_id($rs_cc->fields['pid']),
                 'VNAMA_PASIEN' => $rs_cc->fields['name_real'],
                 'VNOREG'       => $rs_cc->fields['no_reg'],
                 'VTGL_PAY'     => date('d-m-Y',strtotime($rs_cc->fields['pay_date'])),
                 'VCC_NUM'      => $rs_cc->fields['cc_number'].' ',
                 'VGROSS'       => number_format($rs_cc->fields['amount_gross']*1,2,',','.'),
                 'VJASA_DOK'    => number_format($rs_cc->fields['amount']*1,2,',','.'),
                 'VPOTONGAN'    => number_format($rs_cc->fields['cc']*1,2,',','.'),
           ));
           
           $tot_cc += $rs_cc->fields['cc'];
           $tpl->parseConcatDynamic('row5');
           $rs_cc->movenext();
       }	
       
       $tpl->assign('VTOTAL_CC',number_format($tot_cc,2,',','.'));
		
	}
	else
	{
		$tpl->assign(array(
			'row' => '<tr><td class="table-content" colspan="8">&nbsp;</td></tr>',
			'row2' => '<tr><td class="table-content" colspan="8">&nbsp;</td></tr>',
			'row3' => '<tr><td class="table-content" colspan="8">&nbsp;</td></tr>',
            'row5' => '<tr><td class="table-content" colspan="8">&nbsp;</td></tr>',
			'SUBTOTAL_UNIT_LAST' => '',
			'SUBTOTAL_INSTANSI_LAST' => '',
			'SUBTOTAL_UNIT_LAST2' => '',
			'SUBTOTAL_INSTANSI_LAST2' => '',
            'VTOTAL_CC' =>''
		));
	}
	
	$tpl->assign(array(					
		'JUDUL'	=> $base->getlang('LAPORAN JASA MEDIS DOKTER (DETAIL)'),
		'BULAN'	=> $base->getLang('Bulan'),
		'TAHUN' => $base->getLang('Tahun'),
		'DOKTER'=> $base->getLang('Dokter'),		
		'Pilih dokter dulu'=> $base->getLang('Pilih dokter dulu'),
		'VDOKTER' => $this->_get_doctor_name($base,$this->get_var('doc_id')),
		'CARI'	=> $base->getLang('Cari'),
		'HONOR DOKTER - BELUM DIBAYAR' => $base->getLang('HONOR DOKTER - BELUM DIBAYAR'),
		'HONOR DOKTER - PELUNASAN'	=> $base->getLang('HONOR DOKTER - PELUNASAN'),
		'Tgl' => $base->getLang('Tanggal Billing'),
		'No Registrasi'	=> $base->getLang('No Registrasi'),
		'Nama Pasien'	=> $base->getLang('Nama Pasien'),
		'Pelayanan/Tindakan'	=> $base->getLang('Pelayanan/Tindakan'),
		'Jasa Dokter'	=> $base->getLang('Jasa Dokter'),
		'Jasa Kena Pajak'	=> $base->getLang('Jasa Kena Pajak'),
		'No. Bayar' => $base->getLang('No. Bayar'),
		'SID'	=> MYSID,
		'PERIODE' => $base->getLang('Periode'),
		'SAMPAI'	=> $base->getLang('<b>s/d</b>'),
	));
	
	$this->tpl =& $tpl;
  }/*}}}*/

  function sub_rinci_old($base)/*{{{*/
  {  
	$tpl = $base->_get_tpl("lap_honor_dokter_rinci.html");
	$dp = new dateparse;
	$prn = $this->get_var('prn');
	$excel = $this->get_var('to_excel');
	//if($_SESSION['userdata']->pid=='1') $base->db->debug =true;	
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
		$tgl_awal = $ynow.'-'.$bulan.'-01';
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
						b.input_date, c.no_reg, d.name_real, b.description, b.cost_dr, a.amount, (b.cost_dr+b.sales_rs-b.cost_other_orig) as jkp
				FROM ap_medical_service a
					INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid
					INNER JOIN regpatient c ON c.regpid=b.regpid
					INNER JOIN person d ON d.pid=c.pid
				WHERE a.pid={$this->get_var('doc_id')} AND a.status=0 AND b.cost_dr<>0 AND  
					DATE_PART('month', a.apdate)='{$bulan}' AND DATE_PART('year', a.apdate)='{$ynow}'
					/*(CASE WHEN c.ifirm_id IS NULL THEN 
                     				--DATE(a.apdate) BETWEEN '03-05-2013' AND '03-05-2013' 
						DATE_PART('month', a.apdate)='{$bulan}' AND DATE_PART('year', a.apdate)='{$ynow}'
        		             	ELSE 
	                        		DATE(a.apdate) < '$tgl_awal'
					END)*/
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
					'vjkp' => $excel ? $rs->fields['jkp'] : $this->format_money($base, $rs->fields['jkp']),
					'vnobayar' => $rs->fields['paycode'],
					'SUBTOTAL_UNIT' => $subtotal_unit,
					'SUBTOTAL_INSTANSI' => $subtotal_instansi,
					'INSTANSI' => $instansi,
					'TANGGAL' => $tgl,
				));
				
				$subjasadr+=$rs->fields['cost_dr'];
				$subjkp+=$rs->fields['jkp'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['jkp'];
				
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
						b.input_date, c.no_reg, d.name_real, b.description, b.cost_dr, (b.cost_dr+b.sales_rs-b.cost_other_orig) as jkp, f.paycode 
				FROM ap_medical_service a
					INNER JOIN bill_patient_row b ON b.bpid=a.bpid AND b.doctor_id=a.pid
					INNER JOIN regpatient c ON c.regpid=b.regpid
					LEFT JOIN person d ON d.pid=c.pid
					JOIN cashbank_inoutdetail e ON e.ref_id=a.amsid
				    	JOIN cashbank_inout f ON f.cbiid=e.cbiid 
				WHERE a.pid={$this->get_var('doc_id')} AND f.cbistatus=4 AND b.cost_dr<>0 AND  
					DATE_PART('month', f.cbidate)='{$bulan}' AND DATE_PART('year', f.cbidate)='{$ynow}'
                                        /*(CASE WHEN c.ifirm_id IS NULL THEN
                                                DATE_PART('month', a.apdate)='{$bulan}' AND DATE_PART('year', a.apdate)='{$ynow}'
                                        ELSE
                                                DATE(a.apdate) < '$tgl_awal'
					END)*/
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
				$subjkp+=$rs->fields['jkp'];
				
				$subinsjasadr+=$rs->fields['cost_dr'];
				$subinsjkp+=$rs->fields['jkp'];
				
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
  
  
  function sub_print_voucher_payment_ap_dokter($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_voucher_payment_ap_dokter.html');
    $this->info_rs($base,$tpl);
    $cbiid = $this->get_var('cbiid');
    $bulan = $this->get_var('bulan');
    $tahun = $this->get_var('tahun');
    $tgl1 = $this->get_var('tgl1');
    $tgl2 = $this->get_var('tgl2');
    #$base->db->debug =true;
    $tpl->assign(array(
          'VKEPADA' => 'Jasa Medis dokter',
          'VTANGGAL'    => date('d-m-Y'),
          'VKETERANGAN' => 'PEMBAYARAN JASA MEDIS DOKTER '
    ));
    
    $sql = "SELECT SUM(a.netto) AS nominal
            FROM (
            select  x.netto, x.pid, x.name_real, sum(x.tunai_rj) as tunai_rj, sum(x.tunai_ri) as tunai_ri,
            					
            					sum(x.jasa_kena_pajak) as jasa_kena_pajak,
            					sum(x.penambahan) as penambahan, sum(x.pengurangan) as pengurangan,
            					x.gross_addless
            			from (
            			select a.cbiid, date_part('year',a.cbidate) as thn, (a.pay_amount-a.pph) as netto, a.pph, b.pid, b.name_real, 
            					sum(case when f.current_dept_nr<>5 then 
            						d.amount else 0 end) as tunai_rj,
            					sum(case when f.ifirm_id is null and f.current_dept_nr=5 then d.amount else 0 end) as tunai_ri,
            					sum(d.amount_gross) as jasa_kena_pajak,
            					sum(case when c.cbid_type=2 and c.debet>0 then c.debet else 0 end) as penambahan, 
            					sum(case when c.cbid_type=2 and c.credit>0 then c.credit else 0 end) as pengurangan,
            					a.gross_addless
            			from cashbank_inout a
            				inner join person b on a.ref_id=b.pid
            				inner join cashbank_inoutdetail c on c.cbiid=a.cbiid
            				left join (SELECT a.bpid, a.amount, a.amsid, (a.amount_gross-bil.bhp_alat) AS amount_gross FROM ap_medical_service a
                                        JOIN (
                                               SELECT SUM(cost_other_orig+cost_jp_orig) AS bhp_alat, doctor_id, bpid 
                                               
                                               FROM bill_patient_row a 
                                               WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                                               GROUP BY doctor_id, bpid
                                                 
                                             ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)	
                            			 ) d on d.amsid=c.ref_id
            				left join bill_patient e on e.bpid=d.bpid
            				left join regpatient f on f.regpid=e.regpid 
            			where a.cbitype=4 and a.cbistatus<>1 and 
                        DATE(a.cbidate) BETWEEN '{$tgl1}' AND '{$tgl2}'
                        ---date_part('month', date(a.cbidate))='$bulan' and date_part('year', date(a.cbidate))='$tahun'
                          
            			group by a.cbiid, date_part('year',a.cbidate), a.pay_amount, a.pph, b.pid, b.name_real, f.current_dept_nr, a.gross_addless
            				) x 
            			group by x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, x.gross_addless
            ) a";
    
    $rs = $base->dbQuery($sql);
    
    $company =  $base->dbGetOne("select data from configs where confname='company_name'");
	$address =  $base->dbGetOne("select data from configs where confname='company_address'");
	$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
	$city    =  $base->dbGetOne("select data from configs where confname='city'");
	$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
	$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
	
	$tpl->assign(array(
	'VCOMPANY'	=> $base->getLang($company),
	'VADDRESS'	=> $base->getLang($address),
	'PHONEFAX'	=> $base->getLang('Phone/Fax'),
	'VLOGO'		=> $vimg,
	'VFAX'		=> $vfax,
	'VPHONE'	=> $phone,
	'VCITY'	    => $city,
    'VPROV'     => $provinsi,
    'VNOMINAL'  => number_format($rs->fields['nominal']*1,0,',','.'),
    'VTOTAL'=> number_format($rs->fields['nominal']*1,0,',','.'),
    'VTERBILANG'=>"# ".$base->money2string(round($rs->fields['nominal']),$_SESSION['language'])." RUPIAH #"
	));
    
    $this->tpl = $tpl;
  } /*}}}*/ 


  function sub_hutang_ap_dokter_jaminan($base)/*{{{*/
  {
	//$base->db->debug = true;
	$xls =$this->get_var('xls');
	
	if ($xls == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=hutang_ap_dokter_jaminan.'.xls);
		$tpl=$base->_get_tpl('hutang_ap_dokter_jaminan_xls.html');
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl=$base->_get_tpl('hutang_ap_dokter_jaminan.html');
	}
	
	$tpl1 = & $tpl->defineDynamicBlock('sub');
	$tpl2 = & $tpl1->defineDynamicBlock('detail');
			
	$mydate1 =$this->get_var('mydate1',date('d-m-Y'));
	$mydate2 =$this->get_var('mydate2',date('d-m-Y'));
	$pid =$this->get_var('pid');
	$ifirm_id=$this->get_var('ifirm_id');
	$is_inpatient=$this->get_var('is_inpatient');
	
	$sql_cb = "select nama,pid from list_dokter order by nama";	
	$rs_cb = $base->dbquery($sql_cb);			
	$cmb = $rs_cb->getmenu2('pid',$pid,true,false,0,'class="textbox"');	

	$sql_cb = "select ifirm_name,ifirm_id from insurance_firm order by ifirm_name";	
	$rs_cb = $base->dbquery($sql_cb);		
	$cmbpenjamin = $rs_cb->getmenu2('ifirm_id',$ifirm_id,true,false,0,'class="textbox"');	
	
	$sql_cb = "select ifirm_name,ifirm_id from insurance_firm order by ifirm_name";	
	$rs_cb = $base->dbquery($sql_cb);		
	$cmbpenjamin = $rs_cb->getmenu2('ifirm_id',$ifirm_id,true,false,0,'class="textbox"');	
	
	$sql_cb = "select 'RAWAT INAP' as nama, 't' as is_inpatient
				UNION ALL
				select 'RAWAT JALAN' as nama, 'f' as is_inpatient";	
	$rs_cb = $base->dbquery($sql_cb);		
	$cmbperawatan = $rs_cb->getmenu2('is_inpatient',$is_inpatient,true,false,0,'class="textbox"');	
		
	if($is_inpatient=='t') 		$title = 'RAWAT INAP';
	elseif($is_inpatient=='f') 	$title = 'RAWAT JALAN';
	else 						$title = 'ALL';
	
	$tpl->assign(array(
		'TITLE'			=> $base->getLang('DATA  HUTANG AP DOKTER DENGAN JAMINAN ASURANSI ( '.$title.' )'),
		'SUBTITLE'		=> $base->getLang('Periode').' : '.$mydate1.' s/d '.$mydate2,
		'MYDATE1'		=> $mydate1,
		'MYDATE2'		=> $mydate2,
		'Perawatan'		=> $base->getLang('Perawatan'),
		'CMBPerawatan'	=> $cmbperawatan,
		'Penjamin'		=> $base->getLang('Penjamin'),
		'CMBPenjamin'	=> $cmbpenjamin,
		'Dokter'		=> $base->getLang('Dokter'),
		'CMBDokter'		=> $cmb,
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		
		'PERIODE SEBELUMNYA' => $base->getLang('PERIODE SEBELUMNYA'),
	));
	
	if($pid != '') 			$sqladd .= " AND a.doctor_id = ".$pid." ";
	if($ifirm_id != '') 	$sqladd .= " AND b.ifirm_id = ".$ifirm_id." ";
	if($is_inpatient != '') $sqladd .= " AND b.is_inpatient = '".$is_inpatient."' ";
	
	$sql = "SELECT c.name_real, d.ifirm_name, e.name_real as dokter, to_char(a.input_date, 'dd-mm-yyyy') as tgl_trans,
					a.description, (a.cost_dr + a.sales_rs) as jasmed, a.cost_dr, a.sales_rs,
					to_char(h.cbidate, 'dd-mm-yyyy') as cbidate, 
					(case when a.input_date < '".$mydate1."' then
						1	-- sebelum periode
					else
						2	-- saat periode
					end) as status, b.is_inpatient
			FROM bill_patient_row a
				 JOIN regpatient b ON a.regpid = b.regpid
				 JOIN person c ON c.pid = b.pid
				 LEFT JOIN insurance_firm d ON b.ifirm_id = d.ifirm_id
				 LEFT JOIN person e ON e.pid = b.doctor_id
				 LEFT JOIN ap_medical_service f ON a.bpid = f.bpid AND a.doctor_id = f.pid
				 LEFT JOIN cashbank_inoutdetail g ON g.ref_id = f.amsid
				 LEFT JOIN cashbank_inout h ON g.cbiid = h.cbiid
			WHERE 
				  -- periode sekarang
				  (DATE(a.input_date) BETWEEN '".$mydate1."' AND '".$mydate2."'
				  OR 
				  -- periode sebelumnya yang belum bayar atau yang bayarnya belakangan
				  (DATE(a.input_date) < '".$mydate1."' AND (h.cbiid IS NULL OR h.cbidate >= '".$mydate1."')))
				  
				  AND b.ifirm_id IS NOT NULL
				  AND a.bpid IS NOT NULL
				  AND a.cost_dr <> 0
				  
				  $sqladd
				  
			ORDER BY input_date";
	$rs = $base->dbquery($sql);
	
	if($rs->EOF)
		$tpl->assign('row','<tr><td colspan="15">'.$base->getLang('Data Kosong').'</td></tr>');
	
	$data = array();
	$data[1] = array();
	$data[2] = array();
	
	while(!$rs->EOF)
	{					
		$data_row = array();
		
		$data_row['VNAMA PASIEN']			= $rs->fields['name_real'];
		$data_row['VJAMINAN / ASURANSI']	= $rs->fields['ifirm_name'];
		$data_row['VDOKTER']				= $rs->fields['dokter'];
		$data_row['VTGL TRANS.']			= $rs->fields['tgl_trans'];
		$data_row['VTINDAKAN']				= $rs->fields['description'];
					
		$data_row['VJASMED']				= $rs->fields['jasmed'];
		$data_row['VSHAREDR']				= $rs->fields['cost_dr'];
		$data_row['VSHARERS']				= $rs->fields['sales_rs'];
					
		$data_row['VBAYAR']					= ($rs->fields['cbidate']=='') ? 0 : $rs->fields['cost_dr'];
		$data_row['VBELUM']					= ($rs->fields['cbidate']=='') ? $rs->fields['cost_dr'] : 0;
		$data_row['VKET']					= $rs->fields['cbidate'];
		$data_row['TIPE_PASIEN']			= ($rs->fields['is_inpatient']=='t')?'IP':'OP';
		
		$data[$rs->fields['status']]['ROW'][] 		= $data_row;
		
		$data[$rs->fields['status']]['TOTJASMED'] 	+= $rs->fields['jasmed'];
		$data[$rs->fields['status']]['TOTSHAREDR'] 	+= $rs->fields['cost_dr'];
		$data[$rs->fields['status']]['TOTSHARERS'] 	+= $rs->fields['sales_rs'];
		
		$data[$rs->fields['status']]['TOTBAYAR'] 	+= ($rs->fields['cbidate']=='') ? 0 : $rs->fields['cost_dr'];
		$data[$rs->fields['status']]['TOTBELUM'] 	+= ($rs->fields['cbidate']=='') ? $rs->fields['cost_dr'] : 0;
		
		$rs->movenext();
	}
	
	//echo '<pre>';
	//print_r($data);
	//echo '</pre>';
	
	foreach($data as $sub =>  $subdata)
	{
		$subtitle = ($sub==1) ? 'PERIODE SEBELUMNYA' : 'PERIODE '.$mydate1.' s/d '.$mydate2;
			
		//echo '<pre>';
		//print_r($subdata);
		//echo '</pre>';
		
		if($sub==1)
		{
			$tjasmed_l 			= ($xls==1) ? $data[1]['TOTJASMED'] : $this->format_money($base,$data[1]['TOTJASMED']);
			$tcost_dr_l 		= ($xls==1) ? $data[1]['TOTSHAREDR'] : $this->format_money($base,$data[1]['TOTSHAREDR']);
			$tsales_rs_l		= ($xls==1) ? $data[1]['TOTSHARERS'] : $this->format_money($base,$data[1]['TOTSHARERS']);
			$tjasmed_t 			= '';
			$tcost_dr_t 		= '';
			$tsales_rs_t		= '';
	
		}
		else
		{
			$tjasmed_l 			= '';
			$tcost_dr_l 		= '';
			$tsales_rs_l		= '';
			$tjasmed_t 			= ($xls==1) ? $data[2]['TOTJASMED'] : $this->format_money($base,$data[2]['TOTJASMED']);
			$tcost_dr_t 		= ($xls==1) ? $data[2]['TOTSHAREDR'] : $this->format_money($base,$data[2]['TOTSHAREDR']);
			$tsales_rs_t		= ($xls==1) ? $data[2]['TOTSHARERS'] : $this->format_money($base,$data[2]['TOTSHARERS']);
		}
		
		$tpl->assignDynamic('sub',array(
			'PERIODE' 			=> $subtitle,
			
			'VTJASMED_L' 		=> $tjasmed_l,
			'VTSHARE DR_L' 		=> $tcost_dr_l,
			'VTSHARE RS_L' 		=> $tsales_rs_l,
			
			'VTJASMED_T' 		=> $tjasmed_t,
			'VTSHARE DR_T' 		=> $tcost_dr_t,
			'VTSHARE RS_T' 		=> $tsales_rs_t,
			
			'VTBAYAR' 			=> ($data[$sub]['TOTBAYAR']==0) ? '' : (($xls==1) ? $data[$sub]['TOTBAYAR'] : $this->format_money($base,$data[$sub]['TOTBAYAR'])),
			'VTBELUM' 			=> ($data[$sub]['TOTBELUM']==0) ? '' : (($xls==1) ? $data[$sub]['TOTBELUM'] : $this->format_money($base,$data[$sub]['TOTBELUM'])),
		));
		
		if(is_array($subdata['ROW']))
		{
			foreach($subdata['ROW'] as $no => $detail)
			{	
				if($sub==1)
				{
					$jasmed_l 		= ($xls==1) ? $detail['VJASMED'] : $this->format_money($base,$detail['VJASMED']);
					$cost_dr_l 		= ($xls==1) ? $detail['VSHAREDR'] : $this->format_money($base,$detail['VSHAREDR']);
					$sales_rs_l		= ($xls==1) ? $detail['VSHARERS'] : $this->format_money($base,$detail['VSHARERS']);
					$jasmed_t 		= '';
					$cost_dr_t 		= '';
					$sales_rs_t		= '';
			
				}
				else
				{
					$jasmed_l 		= '';
					$cost_dr_l 		= '';
					$sales_rs_l		= '';
					$jasmed_t 		= ($xls==1) ? $detail['VJASMED'] : $this->format_money($base,$detail['VJASMED']);
					$cost_dr_t		= ($xls==1) ? $detail['VSHAREDR'] : $this->format_money($base,$detail['VSHAREDR']);
					$sales_rs_t		= ($xls==1) ? $detail['VSHARERS'] : $this->format_money($base,$detail['VSHARERS']);
				}
				
				$sudahbayar 	= ($xls==1) ? $detail['VJASMED'] : $this->format_money($base,$detail['VBAYAR']);
				$belumbayar 	= ($xls==1) ? $detail['VJASMED'] : $this->format_money($base,$detail['VBELUM']);
			
				if($sudahbayar==0) $sudahbayar = '';
				if($belumbayar==0) $belumbayar = '';
			
				$tpl1->assignDynamic('detail',array(
					'VNO' 					=> $no+1,
					'VNAMA PASIEN' 			=> $detail['VNAMA PASIEN'],
					'VJAMINAN / ASURANSI' 	=> $detail['VJAMINAN / ASURANSI'],
					'VDOKTER' 				=> $detail['VDOKTER'],
					'VTGL TRANS.' 			=> $detail['VTGL TRANS.'],
					'VTINDAKAN' 			=> $detail['VTINDAKAN'],
					'VTIPE_PASIEN'			=> $detail['TIPE_PASIEN'],
					'VJASMED_L' 			=> $jasmed_l,
					'VSHARE DR_L' 			=> $cost_dr_l,
					'VSHARE RS_L' 			=> $sales_rs_l,
					
					'VJASMED_T' 			=> $jasmed_t,
					'VSHARE DR_T' 			=> $cost_dr_t,
					'VSHARE RS_T' 			=> $sales_rs_t,
					
					'VBAYAR' 				=> $sudahbayar,
					'VBELUM TERBAYAR' 		=> $belumbayar,
					'VKET' 					=> $detail['VKET'],
				));
				$tpl1->parseConcatDynamic('detail');
			}
		}
		else
		{
			$tpl1->assignDynamic('detail',array(
				'VNO' 					=> '-',
				'VNAMA PASIEN' 			=> '',
				'VJAMINAN / ASURANSI' 	=> '',
				'VDOKTER' 				=> '',
				'VTGL TRANS.' 			=> '',
				'VTINDAKAN' 			=> '',
				'VTIPE_PASIEN'			=> '',	
				'VJASMED_L' 			=> '',
				'VSHARE DR_L' 			=> '',
				'VSHARE RS_L' 			=> '',
				
				'VJASMED_T' 			=> '',
				'VSHARE DR_T' 			=> '',
				'VSHARE RS_T' 			=> '',
				
				'VBAYAR' 				=> '',
				'VBELUM TERBAYAR' 		=> '',
				'VKET' 					=> '',
			));
			$tpl1->parseConcatDynamic('detail');
		}
		
		$tpl->parseConcatDynamic('sub');
		$tpl2->emptyparsedpage();
	}
	
	$tpl->assign(array(		
		'VTAJASMED_L' 		=> ($xls==1) ? $data[1]['TOTJASMED'] : $this->format_money($base,$data[1]['TOTJASMED']),
		'VTASHARE DR_L' 	=> ($xls==1) ? $data[1]['TOTSHAREDR'] : $this->format_money($base,$data[1]['TOTSHAREDR']),
		'VTASHARE RS_L' 	=> ($xls==1) ? $data[1]['TOTSHARERS'] : $this->format_money($base,$data[1]['TOTSHARERS']),
		
		'VTAJASMED_T' 		=> ($xls==1) ? $data[2]['TOTJASMED'] : $this->format_money($base,$data[2]['TOTJASMED']),
		'VTASHARE DR_T' 	=> ($xls==1) ? $data[2]['TOTSHAREDR'] : $this->format_money($base,$data[2]['TOTSHAREDR']),
		'VTASHARE RS_T' 	=> ($xls==1) ? $data[2]['TOTSHARERS'] : $this->format_money($base,$data[2]['TOTSHARERS']),
		
		'VTABAYAR' 			=> ($xls==1) ? ($data[1]['TOTBAYAR'] + $data[2]['TOTBAYAR']) : $this->format_money($base,$data[1]['TOTBAYAR'] + $data[2]['TOTBAYAR']), 
		'VTABELUM' 			=> ($xls==1) ? ($data[1]['TOTBELUM'] + $data[2]['TOTBELUM']) : $this->format_money($base,$data[1]['TOTBELUM'] + $data[2]['TOTBELUM']), 
	));
	
    $this->tpl = $tpl;
  } /*}}}*/ 

	//-----------------------------------------------------------
  	function sub_lap_rekap_jasa_medis ($base) /*{{{*/
  	{
		set_time_limit(0);
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl("lap_rekap_jasa_medis_new.html");

	    $dp = new dateparse;
		$prn = $this->get_var('prn');
		$excel = $this->get_var('to_excel');
	    $jenis_report = $this->get_var('jenis_report', '1');
	    $tipe_report = $this->get_var('tipe_report', '1');
	    $cbistatus = $this->get_var('cbistatus', '2');

		if ($excel) {
			header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=lap_rekap_jasa_medis_new.xls');
            $tpl = $base->_get_tpl('lap_rekap_jasa_medis_new_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');					

			$this->no_format_money = true;
		} elseif($prn)
			$tpl = $base->_get_tpl("lap_rekap_jasa_medis_new_prn.html");

		$tpl->defineDynamicBlock('row');
	    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
	    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

	    $mytgl = explode('-', $tgl1);
	    $bulan = $mytgl[1];
	    $ynow  = $mytgl[2];

	    switch ($bulan) {
			case '01' :
				$vbln = $base->getLang('Januari');
				break;
			case '02' :
				$vbln = $base->getLang('Februari');
				break;
			case '03' :
				$vbln = $base->getLang('Maret');
				break;
			case '04' :
				$vbln = $base->getLang('April');
				break;
			case '05' :
				$vbln = $base->getLang('Mei');
				break;
			case '06' :
				$vbln = $base->getLang('Juni');
				break;
			case '07' :
				$vbln = $base->getLang('Juli');
				break;
			case '08' :
				$vbln = $base->getLang('Agustus');
				break;
			case '09' :
				$vbln = $base->getLang('September');
				break;
			case '10' :
				$vbln = $base->getLang('Oktober');
				break;
			case '11' :
				$vbln = $base->getLang('November');
				break;
			case '12' :
				$vbln = $base->getLang('Desember');
				break;
			default :
				$vbln = 'Not Defined';
				break;
		}

		$bulan = ltrim($m, '0');

		$addSQL = "";
		if ($cbistatus)
			$addSQL .= " AND a.cbistatus = ".$cbistatus;

		// catatan : jangan ada perubahan id department
		// kalo ada perubahan ya rubah aja did yg di query nya
		$sql1 = "SELECT x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, SUM(x.tunai_rj) AS tunai_rj, SUM(x.tunai_ri) AS tunai_ri,
					SUM(x.jasa_kena_pajak) AS jasa_kena_pajak, SUM(x.jasa_kena_pajak_rj) AS jasa_kena_pajak_rj, SUM(x.jasa_kena_pajak_ri) AS jasa_kena_pajak_ri,
	                SUM(x.jasa_rs_rj) AS jasa_rs_rj, SUM(x.jasa_rs_ri) AS jasa_rs_ri, SUM(x.penambahan) AS penambahan, SUM(x.pengurangan) AS pengurangan,
	                SUM(x.addless_after_tax) AS addless_after_tax, x.gross_addless, x.no_rek, x.bank_an, SUM(x.hutang_dokter) AS hutang_dokter,x.guarantee_income
				FROM (SELECT a.cbiid, DATE_PART('YEAR', a.cbidate) AS thn, (a.pay_amount - a.pph) AS netto, a.pph, b.pid, b.name_real,
						SUM(CASE WHEN f.is_inpatient = 'f' THEN d.amount ELSE 0 END) AS tunai_rj,
						SUM(CASE WHEN f.is_inpatient = 't' THEN d.amount ELSE 0 END) AS tunai_ri,
						SUM(d.amount_gross) AS jasa_kena_pajak,
	                    SUM(CASE WHEN f.is_inpatient = 'f' THEN d.amount_gross ELSE 0 END) AS jasa_kena_pajak_rj,
	                    SUM(CASE WHEN f.is_inpatient = 't' THEN d.amount_gross ELSE 0 END) AS jasa_kena_pajak_ri,
	                    SUM(CASE WHEN f.is_inpatient = 'f' THEN d.amount_gross - d.amount ELSE 0 END) AS jasa_rs_rj,
	                    SUM(CASE WHEN f.is_inpatient = 't' THEN d.amount_gross - d.amount ELSE 0 END) AS jasa_rs_ri,
						SUM(CASE WHEN c.cbid_type = 2 AND c.debet > 0 THEN c.debet ELSE 0 END) AS penambahan, 
						SUM(CASE WHEN c.cbid_type = 2 AND c.credit > 0 THEN c.credit ELSE 0 END) AS pengurangan,
	                    SUM(CASE WHEN c.cbid_type = 1 THEN c.debet - c.credit ELSE 0 END) AS addless_after_tax,
	                    SUM(CASE WHEN c.cbid_type = 4 THEN c.debet - c.credit ELSE 0 END) AS hutang_dokter,
						a.gross_addless, a.no_rek, g.bank_an,a.guarantee_income
					FROM cashbank_inout a
					INNER JOIN person b ON a.ref_id = b.pid
					INNER JOIN cashbank_inoutdetail c ON c.cbiid = a.cbiid
					LEFT JOIN (SELECT a.bpid, a.amount, a.amsid, (a.amount_gross) AS amount_gross
						FROM ap_medical_service a
	                    JOIN (SELECT SUM(CASE WHEN a.is_gross_net = 't' THEN sales_rs ELSE 0 END) AS bhp_alat, doctor_id, bpid
	                       	FROM bill_patient_row a
	                        WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr <> 0
	                        GROUP BY doctor_id, bpid) bil ON bil.bpid = a.bpid AND a.pid = bil.doctor_id) d ON d.amsid = c.ref_id
					LEFT JOIN bill_patient e ON e.bpid = d.bpid
					LEFT JOIN regpatient f ON f.regpid = e.regpid
					INNER JOIN emp g ON g.pid = b.pid
					WHERE a.cbitype = 4 AND a.cbistatus <> 1 AND DATE(a.cbidate) BETWEEN '$tgl1' AND '$tgl2' $addSQL
					GROUP BY a.cbiid, DATE_PART('YEAR', a.cbidate), a.pay_amount, a.pph, b.pid, b.name_real, f.current_dept_nr, a.gross_addless, a.no_rek, g.bank_an) x 
				GROUP BY x.cbiid, x.thn, x.pph, x.netto, x.pid, x.name_real, x.gross_addless, x.no_rek, x.bank_an,x.guarantee_income";
		$rs1 = $base->dbQuery($sql1);

	    $cbiid = $rs1->fields['cbiid'];
		$i = 0;
		if (!$rs1->EOF) while (!$rs1->EOF) {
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
	        $arr[$rs1->fields['pid']]['jasa_kena_pajak_ri'] = $rs1->fields['jasa_kena_pajak_ri'];
	        $arr[$rs1->fields['pid']]['jasa_kena_pajak_rj'] = $rs1->fields['jasa_kena_pajak_rj'];
	        $arr[$rs1->fields['pid']]['jasa_rs_rj'] = $rs1->fields['jasa_rs_rj'];
	        $arr[$rs1->fields['pid']]['jasa_rs_ri'] = $rs1->fields['jasa_rs_ri'];
	        $arr[$rs1->fields['pid']]['pelunasan_md'] = $rs1->fields['pelunasan_md'];
			$arr[$rs1->fields['pid']]['bruto'] = $rs1->fields['tunai_rj'] + $rs1->fields['tunai_ri'] + $rs1->fields['guarantee_income'] + $rs1->fields['penambahan'] - $rs1->fields['pengurangan'];
			$arr[$rs1->fields['pid']]['jasa_kena_pajak'] = $rs1->fields['jasa_kena_pajak'] + $rs1->fields['guarantee_income'] + $rs1->fields['penambahan'] + $rs1->fields['gross_addless'] - $rs1->fields['pengurangan'];
			$arr[$rs1->fields['pid']]['penambahan'] = $rs1->fields['penambahan'];
			$arr[$rs1->fields['pid']]['pengurangan'] = $rs1->fields['pengurangan'];
	        $arr[$rs1->fields['pid']]['addless_after_tax'] = $rs1->fields['addless_after_tax'];
	        $arr[$rs1->fields['pid']]['hutang_dokter'] = $rs1->fields['hutang_dokter'];
	        $arr[$rs1->fields['pid']]['cc_pot'] = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$rs1->fields['cbiid']." AND cbid_type = 3");
	        $arr[$rs1->fields['pid']]['keskar'] = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$rs1->fields['cbiid']." AND cbid_type = 5");
			$arr[$rs1->fields['pid']]['no_rek'] = $rs1->fields['no_rek'];
			$arr[$rs1->fields['pid']]['bank_an'] = $rs1->fields['bank_an'];
			$arr[$rs1->fields['pid']]['guarantee_income'] = $rs1->fields['guarantee_income'];

			//opening balance gross income dan pph21
	    	$opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid = ".$rs1->fields['pid']));

			$opbal_gross = $opbal[$rs1->fields['thn']]['gross'];
		    $opbal_tax = $opbal[$rs1->fields['thn']]['tax'];

			$arr[$rs1->fields['pid']]['gross_ob'] = $opbal_gross;
			$arr[$rs1->fields['pid']]['tax_ob'] = $opbal_tax;
			$arr[$rs1->fields['pid']]['pajak'] = $rs1->fields['pph'];
			$arr[$rs1->fields['pid']]['netto'] = $rs1->fields['netto'];

			$i++;

			$rs1->MoveNext();
		}

		$id_dok = "";
		if ($arr && !empty($arr) && count($arr) > 0 && is_array($arr)) foreach ($arr as $k => $v)
			$id_dok .= $k.",";

		$id_dok = trim($id_dok, ',');

	    if ($id_dok)
			$sql = "SELECT a.pid, a.nama AS name_real,b.npwp FROM list_dokter a,emp b WHERE a.pid=b.pid AND a.pid IN ({$id_dok}) ORDER BY LOWER(a.nama)";
		else
	   		$sql = "SELECT '' WHERE FALSE";

		if ($excel || $prn) {
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
		} else {
			$rss = $base->dbQuery($sql);
			$count_row = $rss->RecordCount();

	        $base->kcfg['maxnum'] = 80;
			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");

			if ($count_row > $base->kcfg['maxnum']) {
			  	for ($y = 0; $y < count($links); $y++)
				  	$l .= $links[$y] ."&nbsp;&nbsp;";

				$tpl->assign('PREVNEXT', $l);
			} else
			  	$tpl->assign('PREVNEXT', '');
		}

		if ($rs->EOF)
			$tpl->assign(array(
				'row'		=> '<tr><td colspan="21" class="table-content">Tidak ada data.</td></tr>',
				'PREVNEXT'	=> '',
			));
		else {
			$no = ($base->kcfg['maxnum'] * $this->get_var('row')) + 1;
			$arr_i = ($base->kcfg['maxnum'] * $this->get_var('row'));
			$old_header = "";
	        $tot_ri = $tot_rj = $tot_penambahan = $tot_gross = $tot_dpp = $tot_pengurang = $tot_pajak = $tot_cc = $tot_keskar = $tot_netto = 0;
			while (!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'vno' 					=> $no++,
					'vdokter' 				=> $rs->fields['name_real'],
					'vnpwp'					=> $rs->fields['npwp'],
	                'vnorek' 				=> 'A/N: '.$arr[$rs->fields['pid']]['bank_an'].', No. Rek: '.$arr[$rs->fields['pid']]['no_rek'],
					'vtunai_ri' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['tunai_ri']),
					'vtunai_rj' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['tunai_rj']),
					'vtunai_rd' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['tunai_rd']),
					'vtunai_md' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['tunai_md']),
					'vlunas_ri' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_ri']),
					'vlunas_rj' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_rj']),
					'vlunas_rd' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_rd']),
					'vlunas_md' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['pelunasan_md']),
					'vgross' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['bruto']),
					'vjasa_kena_pajak' 		=> $this->format_money($base, $arr[$rs->fields['pid']]['jasa_kena_pajak']),
					'vpenambahan' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['penambahan']),
					'vpengurangan' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['pengurangan']),
					'vgrossopenbalance'		=> $this->format_money($base, $arr[$rs->fields['pid']]['gross_ob']),
					'vpphpenbalance' 		=> $this->format_money($base, $arr[$rs->fields['pid']]['tax_ob']),
					'vpajak' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['pajak']),
					'vnetto' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['netto']),
					'vkredit_rj' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['kredit_rj']),
					'vkredit_ri' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['kredit_ri']),
					'vkredit_rd' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['kredit_rd']),
					'vkredit_md' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['kredit_md']),
	                'vcc' 					=> $this->format_money($base, $arr[$rs->fields['pid']]['cc_pot']),
	                'vkeskar' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['keskar']),
	                'vjkp_rj' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['jasa_kena_pajak_rj']),
	                'vjkp_ri' 				=> $this->format_money($base, $arr[$rs->fields['pid']]['jasa_kena_pajak_ri']),
	                'vjasars_rj' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['jasa_rs_rj']),
	                'vjasars_ri' 			=> $this->format_money($base, $arr[$rs->fields['pid']]['jasa_rs_ri']),
	                'vaddlass_after' 		=> $this->format_money($base, $arr[$rs->fields['pid']]['addless_after_tax']),
	                'vhutang_pengobatan'	=> $this->format_money($base, $arr[$rs->fields['pid']]['hutang_dokter']),
	                'vguarantee'			=> $this->format_money($base, $arr[$rs->fields['pid']]['guarantee_income']),
	                'hideme'            	=> $tipe_report == '1' ? 'style="display: none;"' : '',
				));

				$tot_ri += $arr[$rs->fields['pid']]['tunai_ri'];
	            $tot_rj += $arr[$rs->fields['pid']]['tunai_rj'];
	            $tot_penambahan +=  $arr[$rs->fields['pid']]['penambahan'];
	            $tot_gross += $arr[$rs->fields['pid']]['bruto'];
	            $tot_dpp += $arr[$rs->fields['pid']]['jasa_kena_pajak'];
	            $tot_pengurang += $arr[$rs->fields['pid']]['pengurangan'];
	            $tot_pajak += $arr[$rs->fields['pid']]['pajak'];
	            $tot_cc += $arr[$rs->fields['pid']]['cc_pot'];
	            $tot_keskar += $arr[$rs->fields['pid']]['keskar'];
	            $tot_netto += $arr[$rs->fields['pid']]['netto'];
	            $totjkp_rj += $arr[$rs->fields['pid']]['jasa_kena_pajak_rj'];
	            $totjkp_ri += $arr[$rs->fields['pid']]['jasa_kena_pajak_ri'];
	            $totjasars_rj += $arr[$rs->fields['pid']]['jasa_rs_rj'];
	            $totjasars_ri += $arr[$rs->fields['pid']]['jasa_rs_ri'];
	            $totaddlass_after += $arr[$rs->fields['pid']]['addless_after_tax'];
	            $tothutang_pengobatan += $arr[$rs->fields['pid']]['hutang_dokter'];
	            $tot_guarantee_income += $arr[$rs->fields['pid']]['guarantee_income'];

				$tpl->parseConcatDynamic('row');			
				$rs->MoveNext();
			}
		}

		$dirut_utama = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'dirut_utama'");
		$dirut_op = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'dirut_op'");
		$ar_jabatan_finance = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ar_jabatan_finance'");
		$kepelayanan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kepelayanan'");
		$james = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'james'");
		$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print'");
		$wadirut_op = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'wadirut_op'");
		$rs_city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
		$kepala_akunting = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kepala_akunting'");
		$user_finance = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'user_finance'");



		$tpl->assign(array(
			'VBLN'					=> $vbln,
	        'VYEAR'					=> $ynow,
	        'VTGL1'					=> $tgl1,
	        'VTGL2'					=> $tgl2,
			'VDATENOW' 				=> $dp->dbtstamp2stringina(date('Y-m-d H:i:s')),
			'VDIRUT_UTAMA'	 		=> $dirut_utama,
			'VDIRUTOP'		 		=> $dirut_op,
			'VKAKEU'	 			=> $ar_jabatan_finance,
			'VKEUA'		 			=> $kepelayanan,
			'VJAMES' 				=> $james,
			'USER'					=> $user_finance,
			'VWAKIL_DIRUT' 			=> $wadirut_op,
			'RSCITY' 				=> $rs_city,
			'HEAD_ACCOUNT'			=> $kepala_akunting,
			'MYDATE'				=> $dp->dbtstamp2stringina(date('Y-m-d')),
			'JUDUL'					=> $jenis_report == '2' ? $base->getlang('REKAPITULASI PENGAJUAN PEMBAYARAN JASA MEDIS') : $base->getlang('LAPORAN REKAP JASA MEDIS'),
			'BULAN'					=> $base->getLang('Bulan'),
			'TAHUN' 				=> $base->getLang('Tahun'),
			'CARI'					=> $base->getLang('Cari'),
			'Nama Dokter' 			=> $base->getLang('Nama Dokter'),
			'Tunai'					=> $base->getLang('Pembayaran'),
			'Pelunasan'				=> $base->getLang('Pelunasan'),
			'Jasa Kena Pajak'		=> $base->getLang('Jasa Kena Pajak'),
			'Penambahan'			=> $base->getLang('Penambahan'),
			'Pengurangan'			=> $base->getLang('Pengurangan'),
			'Pajak'					=> $base->getLang('Pajak'),
			'Kredit'				=> $base->getLang('Kredit'),
			'JENISLAPORAN'			=> $base->getLang('Jenis Laporan'), // add andri faj
			'SAMPAI'				=> $base->getLang('<b>s/d</b>'), // add andri faj
			'STATUS_X'				=> $base->getLang('Status'), // add andri faj
			'TIPELAPORAN'			=> $base->getLang('Tipe Laporan'), // add andri faj
			'SID'					=> MYSID,
	        'vtot_tunai_ri' 		=> $this->format_money($base, $tot_ri),
	        'vtot_tunai_rj' 		=> $this->format_money($base, $tot_rj),
	        'vtot_penambahan' 		=> $this->format_money($base, $tot_penambahan),
	        'vtot_gross'        	=> $this->format_money($base, $tot_gross),
	        'vtot_jasa_kena_pajak' 	=> $this->format_money($base, $tot_pajak),
	        'vtot_pengurangan'  	=> $this->format_money($base, $tot_pengurang),
	        'vtot_pajak'        	=> $this->format_money($base, $tot_pajak),
	        'vtot_cc'           	=> $this->format_money($base, $tot_cc),
	        'vtot_keskar'       	=> $this->format_money($base, $tot_keskar),
	        'vtot_netto'        	=> $this->format_money($base, $tot_netto),
	        'vtotjkp_rj'        	=> $this->format_money($base, $totjkp_rj),
	        'vtotjkp_ri'        	=> $this->format_money($base, $totjkp_ri),
	        'vtotjasars_rj'     	=> $this->format_money($base, $totjasars_rj),
	        'vtotjasars_ri'     	=> $this->format_money($base, $totjasars_ri),
	        'vtotaddlass_after' 	=> $this->format_money($base, $totaddlass_after),
	        'vtothutang_pengobatan'	=> $this->format_money($base, $tothutang_pengobatan),
	        'vtot_guarantee_income'	=> $this->format_money($base, $tot_guarantee_income),
	        'VCBIID'            	=> $cbiid,
	        'sel_jr_1'				=> $jenis_report == '1' ? 'selected="selected"' : '',
	        'sel_jr_2'				=> $jenis_report == '2' ? 'selected="selected"' : '',
	        'sel1'              	=> $tipe_report == '1' ? 'selected="selected"' : '',
	        'sel2'              	=> $tipe_report == '2' ? 'selected="selected"' : '',
	        'hideme'            	=> $tipe_report == '1' ? 'style="display: none;"' : '',
	        'hidedetail'			=> $jenis_report == '2' ? 'style="display: none;"' : '',
	        'hiderekapsimple'		=> $jenis_report == '2' && $tipe_report == '1' ? 'style="display: none;"' : '',
			'SELECT_0'				=> $cbistatus == '0' ? 'selected="selected"' : '',
			'SELECT_2'				=> $cbistatus == '2' ? 'selected="selected"' : '',
			'SELECT_4'				=> $cbistatus == '4' ? 'selected="selected"' : '',
			'header_excel'		=> ($excel) ? $this->temp_kop_excel($base) : '',
			'header_print'		=> ($prn) ? $this->temp_kop_surat($base) : '',
		));

    	$this->tpl =& $tpl;
  	} /*}}}*/
}

?>
