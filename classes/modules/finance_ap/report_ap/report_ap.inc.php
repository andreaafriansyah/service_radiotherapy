<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class report_ap extends finance_ap
{

  //parameter 'base' is a caller class that extends base class
  function report_ap(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("finance_ap.report_ap: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("finance_ap.report_ap: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/finance_ap.png');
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
	
	function sub_list_tanda_terima_barang($base){
		echo 'list tanda terima barang';
	}
	
	function sub_list_tanda_terima_pembayaran($base){
		echo 'list pembayaran';
	}
	
	function sub_tanda_terima_barang($base){
		$tpl = $base->_get_tpl('laporan_tanda_terima.html');
		$exc = $this->get_var('exc');
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_tanda_terima.xls');
			$tpl = $base->_get_tpl('laporan_tanda_terima_xls.html');
			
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
		
		$tpl->defineDynamicBlock('row');
		$sdate = $this->get_var('sdate',Date('d-m-Y'));
		$edate = $this->get_var('edate',Date('d-m-Y'));
		$snama_supp = $this->get_var('nama_supp','');
		
		$sql = "SELECT 2 as tanggal, 3 as no_faktur,4 as jumlah,5 as discount, 6 as ppn, 7 as credit_note,
				8 as ppn_cn,9 as materai,10 as total_bpb,11 as total_proses";
		$rs = $base->dbQuery($sql);
		
		while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'VNO'     => $no,
                  'VTANGGAL'          => $rs->fields['tanggal'],
                  'VNO_FAKTUR'            => $rs->fields['no_faktur'],
                  'VJUMLAH'         => $rs->fields['jumlah'],
                  'VDISKON'         => $rs->fields['discount'],
                  'VPPN'            => $rs->fields['ppn'],
                  'VCREDIT_NOTE'        => $rs->fields['credit_note'],
                  'VPPN_CN'          => $rs->fields['ppn_cn'],
                  'VMATERAI'           => $rs->fields['materai'],
				  'VTOTAL_BPB'			=> $rs->fields['total_bpb'],
				  'VTOTAL_PROSES'		=> $rs->fields['total_proses'],
            ));
            $tpl->parseConcatDynamic('row');
			$no++;
            $rs->movenext();
        }   
		
		
		
		$tgl_jatuh_tempo = '';
		
		$tpl->Assign(array(
			'HEADER'		=> '',
			'TITLE'			=> $base->getLang('Tanda Terima Faktur'),
			'SUB_TITLE'		=> $base->getLang('Sudah Terima Faktur dari').' '.$vnama_supp,
			'VJATUH_TEMPO'	=> $tgl_jatuh_tempo,
			'NO'			=> $base->getLang('No'),
			'Tanggal'			=> $base->getLang('Tanggal'),
			'No. Faktur'			=> $base->getLang('No. Faktur'),
			'Jumlah'			=> $base->getLang('Jumlah'),
			'Diskon'			=> $base->getLang('Diskon'),
			'PPN'			=> $base->getLang('PPN'),
			'Credite Note'			=> $base->getLang('Credit Note'),
			'PPN_CN'			=> $base->getLang('PPN(CN)'),
			'Materai'			=> $base->getLang('Materai'),
			'TOTAL_BPB'			=> $base->getLang('Total BPB'),
			'TOTAL_PROSES'			=> $base->getLang('Total Proses'),
			'SUB_TOTAL'			=> $base->getLang('Sub Total'),
			'DISKON_TAMBAHAN'	=> $base->getLang('Diskon Tambahan'),
			'TOTAL_PPN'			=> $base->getLang('Total PPN'),
			'ONGKOS_KIRIM'		=> $base->getLang('Ongkos Kirim'),
			'Materai'			=> $base->getLang('Materai'),
			'UANG_MUKA'			=> $base->getLang('Uang Muka'),
			'TOTAL'				=> $base->getLang('Total'),
			'VNO_Faktur_TITLE'	=> '',
			'VSUB_TOTAL'		=> 0,
			'VDISKON_TAMBAHAN'	=> 0,
			'VTOTAL_PPN'		=> 0,
			'VONGKOS_KIRIM'		=> 0,
			'VTOTMATERAI'		=> 0,
			'VTOTAL_PPN'		=> 0,
			'VUANG_MUKA'		=> 0,
			'VTOTAL'			=> 0,
			'SID'	=> MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_laporan_tt_tukar_faktur($base)
	{
		$inv = $this->get_var('inv');
		$tpl = $base->_get_tpl('laporan_tt_tukar_faktur.html');
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_tanda_terima.xls');
			$tpl = $base->_get_tpl('laporan_tt_tukar_faktur_xls.html');
			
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
		$tpl->Assign(array(
			'HEADER'			=> '',
			'PERIODE_TANGGAL'	=> $base->getlang('Periode Tanggal'),
			'Nama_Supp'			=> $base->getLang('Nama Supplier'),
			'TITLE'			=> $base->getLang('Laporan Tanda Terima Tukar Faktur'),
		));
		
		$sql = "SELECT c.nama_supp, c.tglfaktur, c.faktur, c.jumlah, c.disc, c.ppn, c.matrai
				FROM header_invoice a  
					INNER JOIN gl_ap_ar  b ON(a.hiid=b.id_group AND b.mytype=2)
					INNER JOIN (
						SELECT ms.nama_supp, gltd.other_reff_code as po, gltd.other_date AS tglfaktur,
								gltd.other_code as faktur, sum(gltd.debet) as jumlah,
								sum(gltd.other_value) as disc, glt.other_value as ppn,
								glt.other_data as matrai
						FROM gl_transdetail gltd
							INNER JOIN  gl_trans glt ON (gltd.gltid=glt.gltid)
							LEFT JOIN  mst_supplier ms ON (gltd.coid=ms.coid)
						WHERE gltd.gttid = 5 AND gltd.kode_brg NOTNULL AND gltd.kode_gk NOTNULL AND 
							gltd.vol NOTNULL AND gltd.kode_satuan NOTNULL AND 
							gltd.reff_date NOTNULL AND gltd.vol>0 AND gltd.gttid_type=1
						GROUP BY ms.nama_supp, gltd.other_reff_code, gltd.other_date, gltd.other_code,
								glt.other_value, glt.other_data
					) c ON c.po=b.mynote
				WHERE b.ref_text='{$inv}'";
		$rs = $base->dbQuery($sql);
		
		echo '<pre>';
		print_r($rs->fields);
		echo '</pre>';
		
		$this->tpl = $tpl;
	}
	

	function sub_laporan_tukar_faktur($base){
	//by dedy tgl 21 maret 2104	
	//$base->db->debug = true;
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl = $base->_get_tpl('laporan_tukar_faktur.html');
		$exc = $this->get_var('exc');
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_tukar_faktur.xls');
			$tpl = $base->_get_tpl('laporan_tukar_faktur_xls.html');
			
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
		
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		
		$sdate = $this->get_var('sdate',Date('d-m-Y'));
		$edate = $this->get_var('edate',Date('d-m-Y'));
		$vkode_supp = $this->get_var('kode_supp','');

		$header_print = $this->temp_kop_surat($base);
    		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
      			'header_print' => ($exc != 't') ? $header_print : '',
      			'header_excel' => ($exc == 't') ? $header_excel : '',
			'PERIODE' => 'Periode : '.$sdate.' s/d '.$edate,
    		));
		
		$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier");
		$cb_supp = $rs_supp->getMenu2('kode_supp',$vkode_supp,true,false,1,'id="kode_supp"');
		
		$supp_title="";
		$add_sql="";
		if($vkode_supp != ''){
			$add_sql=" AND c.kode_supp = '{$vkode_supp}' ";
			$supp_title = $base->getLang("Untuk Supplier")." ".$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp = '{$vkode_supp}'");
		}
        
        //add icep 160913
        $mystatus = $this->get_var('mystatus');
        $rs_mystatus = $base->dbQuery("SELECT 'Process', '4' UNION SELECT 'Not Process', '1' ");
        $cb_mystatus = $rs_mystatus->getMenu2('mystatus', $this->get_var('mystatus'), true, false, 0, 'id="mystatus"');
        
        $SQLmystatus = "";
        if($mystatus=='1')
            $SQLmystatus = " AND b.mystatus = 1";
        if($mystatus=='4')
            $SQLmystatus = " AND b.mystatus = 4";
 
            
	   //tambahan dedy ($add_sql) untuk filtering by supplier
        /*$sql = "SELECT a.reff_code AS apocde, c.nama_supp, a.other_data AS diskon,
                       SUM(CASE WHEN b.gttid_type=1 OR b.gttid_type=8 OR b.gttid_type=5 THEN b.debet - b.credit ELSE 0 END) AS harga_jual,  
                       SUM(CASE WHEN b.gttid_type=3 THEN b.debet ELSE 0 END) AS ppn,
                       c.npwp, a.other_date AS tgl_faktuk_pajak, a.other_code AS invoice, a.other_text AS no_faktur_pajak,
                       MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) AS ada_ppn
                FROM gl_trans a
                INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
                INNER JOIN mst_supplier c ON(a.coid=c.coid)
                WHERE a.gltid=b.gltid AND a.is_posted='t' AND a.gttid = 6 AND DATE(a.trans_date) BETWEEN '".$sdate."' AND '".$edate."' 
                $add_sql 
                GROUP BY a.reff_code, c.nama_supp, a.other_data,
                       c.npwp, a.other_date, a.other_code, a.other_text
                ORDER BY MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) DESC, a.reff_code";*/
                
                
                //sql new by dedy
                $sql = "SELECT a.reff_code AS apocde, c.nama_supp, -- a.other_data AS diskon,
                          b.coid,
					  
					   SUM(CASE WHEN b.gttid = 62 THEN b.credit ELSE 0 END) as penerimaan,
					   SUM(CASE WHEN b.gttid = 62 THEN b.credit ELSE 0 END) as diakui,
					   SUM(CASE WHEN b.gttid = 62 AND b.gttid_type = 3 THEN b.debet ELSE 0 END) as ppn,
					   --SUM(CASE WHEN b.gttid = 62 AND b.gttid_type = 2 THEN b.credit ELSE 0 END) as diskon,
             SUM(CASE WHEN b.gttid IN (6,62) AND b.gttid_type = 2 THEN b.credit ELSE 0 END) as diskon,
					   SUM(CASE WHEN b.gttid = 62 THEN b.credit ELSE 0 END) as total,
					   SUM(CASE WHEN b.gttid = 64 THEN b.debet ELSE 0 END) as dibayar,
                       a.faktur_pajak,
                       
                       SUM(CASE WHEN b.gttid_type=1 OR b.gttid_type=8 OR b.gttid_type=5 THEN b.debet - b.credit ELSE 0 END) AS harga_jual,  
                       SUM(CASE WHEN b.gttid_type=3 THEN b.debet ELSE 0 END) AS ppn,
                       c.npwp, a.other_date AS tgl_faktuk_pajak, --a.other_code
                       (CASE WHEN b.gttid = 6 THEN bb.no_invoice ELSE a.other_code END) AS invoice, a.other_text AS no_faktur_pajak,
                       MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) AS ada_ppn     
                       
                FROM gl_trans a
                LEFT JOIN (SELECT a.gaaid, b.no_invoice, b.hiid
                  FROM gl_ap_ar a, header_invoice b
                  WHERE a.id_group = b.hiid AND a.mytype = 2) bb ON a.other_data2 = bb.hiid AND a.gttid = 6 AND a.other_id IS NULL, gl_transdetail b, mst_supplier c
                
                                      
                WHERE a.gltid=b.gltid
                AND c.coid = b.coid
                and c.coid = a.coid 
                AND a.gttid IN (5,6,28,62,64)
               
                AND a.is_posted='t' 
                
                AND DATE(a.trans_date) BETWEEN '".$sdate."' AND '".$edate."' 
                AND DATE(b.trans_date) BETWEEN '".$sdate."' AND '".$edate."' 
		AND b.gttid in (6,62)
                $add_sql 
                
                GROUP BY a.reff_code, c.nama_supp, a.other_data,
                       c.npwp, a.other_date, --a.other_code
                       (CASE WHEN b.gttid = 6 THEN bb.no_invoice ELSE a.other_code END), a.other_text, b.coid, a.faktur_pajak
                ORDER BY MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) DESC, a.reff_code";
				
		$rs = $base->dbQuery($sql);
		$no  = 1;
        //no2 dibuat urut lagi dari awal by dedy
        $no2 = 1;
        $vtotalperiode = $vtotalperiode2 = 0;
		$valldiscount = $valldiscount2 = 0;
		$vppnallperiode = $vppnallperiode2 = 0;
		$vgrantot = $vgrantot2 = 0;
        $vtotdpp = $vtotdpp2 = 0;
		if($rs->EOF){
			 $tpl->assign(array('row1'=>'', 'row2'=>''));
		}
        
        if($exc=='t') $this->no_format_money = true;

    $row1_empty = false;
    $row2_empty = false;
        
		while(!$rs->EOF)
        {
            if($rs->fields['ada_ppn']=='1')
            {
                $row1_empty = true;

                $tpl->assignDynamic('row1',array(
                      'VNO'                 => $no,
                      'VAP_NUMBER'          => ($rs->fields['apocde']==null)? '-': $rs->fields['apocde'],
                      'VINV_NO'             => ($rs->fields['invoice']==null)? '-': $rs->fields['invoice'],
                      'VNAMA_SUPPLIER'      => $rs->fields['nama_supp'],
                      'VNPWP'               => $rs->fields['npwp'],
                      'VTGL_FAKTUR_PAJAK'   => date('d-m-Y',strtotime($rs->fields['tgl_faktuk_pajak'].' 00:00:00')),
                      'VNO_FAKTUR_PAJAK'    => $rs->fields['no_faktur_pajak'],
                      'VHARGA_BELI'         => ($this->format_money($base,$rs->fields['harga_jual'])==0)? $this->format_money($base,$rs->fields['penerimaan']): $this->format_money($base,$rs->fields['harga_jual']) ,
                      'VDISCOUNT'           => ($this->format_money($base,$rs->fields['diskon'])==0)? $this->format_money($base,$rs->fields['diskon2']): $this->format_money($base,$rs->fields['diskon']),
                      'VDPP'                => ($this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'])==0)? $this->format_money($base,$rs->fields['penerimaan'] - $rs->fields['diskon2']): $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon']),
                      'VPPN'                => ($this->format_money($base,$rs->fields['ppn'])==0)? $this->format_money($base,$rs->fields['ppn2']): $this->format_money($base,$rs->fields['ppn']),
    				  'VGRAN_TOTAL'		 => ($this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'])==0)? $this->format_money($base,$rs->fields['total']): $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn']) ,
                
                ));
                $tpl->parseConcatDynamic('row1');
    			
    			$vtotalperiode1 +=$rs->fields['harga_jual'];
                $vtotalperiode2 +=$rs->fields['penerimaan'];
                $vtotalperiode = $vtotalperiode1 + $vtotalperiode2;
                
    			$valldiscount1 += $rs->fields['diskon'];
                $valldiscount2 += $rs->fields['diskon2'];
                $valldiscount = $valldiscount1 + $valldiscount2;
                
                $vtotdpp1 = $vtotdpp1 + $rs->fields['harga_jual'] - $rs->fields['diskon'];
                $vtotdpp2 = $vtotdpp2 + $rs->fields['penerimaan'] - $rs->fields['diskon2'];
                $vtotdpp = $vtotdpp1 + $vtotdpp2;
                
    			$vppnallperiode1 += $rs->fields['ppn'];
                $vppnallperiode2 += $rs->fields['ppn2'];
                $vppnallperiode = $vppnallperiode21 + $vppnallperiode22;
                
    	
                $vgrantot1 = $vgrantot1 + $rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'];
                $vgrantot2 = $vgrantot2 + $rs->fields['penerimaan'] - $rs->fields['diskon2'] + $rs->fields['ppn2'];
		$vgrantot  = $vgrantot1 + $vgrantot2 ;    	
		$no++;
            }
            else
            {
                $row2_empty = true;

                $tpl->assignDynamic('row2',array(
                      'VNO2'                 => $no2,
                      'VAP_NUMBER2'          => ($rs->fields['apocde']==null)? '-': $rs->fields['apocde'],
                      'VINV_NO2'             => ($rs->fields['invoice']==null)? '-': $rs->fields['invoice'],
                      'VNAMA_SUPPLIER2'      => $rs->fields['nama_supp'],
                      'VNPWP2'               => $rs->fields['npwp'],
                      'VTGL_FAKTUR_PAJAK2'   => date('d-m-Y',strtotime($rs->fields['tgl_faktuk_pajak'].' 00:00:00')),
                      'VNO_FAKTUR_PAJAK2'    => $rs->fields['no_faktur_pajak'],
                      'VHARGA_BELI2'         => ($this->format_money($base,$rs->fields['harga_jual'])==0)? $this->format_money($base,$rs->fields['penerimaan']): $this->format_money($base,$rs->fields['harga_jual']) ,
                      'VDISCOUNT2'           => ($this->format_money($base,$rs->fields['diskon'])==0)? $this->format_money($base,$rs->fields['diskon2']): $this->format_money($base,$rs->fields['diskon']),
                      'VDPP2'                => ($this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'])==0)? $this->format_money($base,$rs->fields['penerimaan'] - $rs->fields['diskon2']): $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon']),
                      'VPPN2'                => ($this->format_money($base,$rs->fields['ppn'])==0)? $this->format_money($base,$rs->fields['ppn2']): $this->format_money($base,$rs->fields['ppn']),
    				  'VGRAN_TOTAL2'		 => ($this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'])==0)? $this->format_money($base,$rs->fields['total']): $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn']) ,
                ));
                $tpl->parseConcatDynamic('row2');
    			
    			$vtotalperiode21 +=$rs->fields['harga_jual'];
                $vtotalperiode22 +=$rs->fields['penerimaan'];
                $vtotalperiode2 = $vtotalperiode21 + $vtotalperiode22;
                
    			$valldiscount21 += $rs->fields['diskon'];
                $valldiscount22 += $rs->fields['diskon2'];
                $valldiscount2 = $valldiscount21 + $valldiscount22;
                
                $vtotdpp21 = $vtotdpp21 + $rs->fields['harga_jual'] - $rs->fields['diskon'];
                $vtotdpp22 = $vtotdpp22 + $rs->fields['penerimaan'] - $rs->fields['diskon2'];
                $vtotdpp2 = $vtotdpp21 + $vtotdpp22;
                
    			$vppnallperiode21 += $rs->fields['ppn'];
                $vppnallperiode22 += $rs->fields['ppn2'];
                $vppnallperiode2 = $vppnallperiode21 + $vppnallperiode22;
                
    	
                $vgrantot21 = $vgrantot21 + $rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'];
                $vgrantot22 = $vgrantot22 + $rs->fields['penerimaan'] - $rs->fields['diskon2'] + $rs->fields['ppn2'];
		$vgrantot2 = $vgrantot21 + $vgrantot22 ;    	
		$no2++;
            }
            
            $rs->movenext();
        }  

    if (!$row1_empty) $tpl->assign('row1', '');

        if (!$row2_empty) $tpl->assign('row2', ''); 
		
		$tpl->assign(array(
			'Nama_Supp'		=> $base->getLang('Nama Supplier'),
			'PERIODE_TANGGAL' => $base->getLang('Periode'),
			'SD' => $base->getLang('<b>s/d</b>'),
			'TITILE'	=> strtoupper($base->getLang('laporan Tukar Faktur')),
			'SUBTITLE'	=> $base->getLang('Pembelian Dengan PPN'),
			'SUBTITLE2'	=> $base->getLang('Pembelian Tanpa PPN'),
            'NO' => $base->getLang('No'),
			'NO_TUKAR_FAKTUR'	=> $base->getLang('No. Tukar Faktur'),
			'NAMA_SUPPLIER'	=> $base->getLang('Nama Supplier'),
			'TOTAL'	=> $base->getLang('Total'),
			'DISCOUNT'	=> $base->getLang('Discount'),
			'PPN'	=> $base->getLang('No. Tukar Faktur'),
			'PPN'	=> $base->getLang('PPN'),
			'CREDIT_NOTE'	=> $base->getLang('Credit Note'),
			'PPN_CN'	=> $base->getLang('PPN CN'),
			'METERAI'	=> $base->getLang('Meterai'),
			'ONGKOS'	=> $base->getLang('Ongkos'),
			'GRAN_TOTAL'	=> $base->getLang('GRAND TOTAL'),
			'TITLETOT_ALL'	=> $base->getLang('Total Pembelian Dengan PPN'),
			'TITLETOT_ALL2'	=> $base->getLang('Total Pembelian Tanpa PPN'),
			'TITLEPERIODE'	=> $base->getLang('Total'),
            'Process'	=> $base->getLang('Process'),
			
			
			//dynamic assign
			'SDATE'	                 => $sdate,
			'EDATE'	                 => $edate,
			'CBNAME_SUPP'            => $cb_supp,
			'VDATE'			         => ' Per Periode '.$sdate .' dan '. $edate." ".$supp_title,
			'VTOTALALLPERIODE'       => $this->format_money($base,$vtotalperiode),
			'VDISCOUNTALLPERIODE'    => $this->format_money($base,$valldiscount),
			'VPPNALLPERIODE'	     => $this->format_money($base,$vppnallperiode),
			'VGRAN_TOTALALLPERIODE'  => $this->format_money($base,$vgrantot),
			'VTOTALALL'	             => $this->format_money($base,$total_all),
			'VDISCOUNTALL'           => $this->format_money($base,$totaldiscount_all),
			'VPPNALL'	             => $this->format_money($base,$totalppn_all),
            'VTOTDPP'                => $this->format_money($base,$vtotdpp),
            'VTOTALALLPERIODE2'      => $this->format_money($base,$vtotalperiode2),
            'VDISCOUNTALLPERIODE2'   => $this->format_money($base,$valldiscount2),
            'VTOTDPP2'               => $this->format_money($base,$vtotdpp2),
            'VPPNALLPERIODE2'        => $this->format_money($base,$vppnallperiode2),
            'VGRAN_TOTALALLPERIODE2' => $this->format_money($base,$vgrantot2),
			'SID'	=> MYSID,
        ));
		
		$this->tpl = $tpl;
	}
	


	





  	function sub_laporan_tukar_faktur21032014($base){
		#$base->db->debug = true;
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$tpl = $base->_get_tpl('laporan_tukar_faktur.html');
		$exc = $this->get_var('exc');
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_tukar_faktur.xls');
			$tpl = $base->_get_tpl('laporan_tukar_faktur_xls.html');
			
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
		
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');
		
		$sdate = $this->get_var('sdate',Date('d-m-Y'));
		$edate = $this->get_var('edate',Date('d-m-Y'));
		$vkode_supp = $this->get_var('kode_supp','');
		
		$rs_supp = $base->dbQuery("SELECT nama_supp, kode_supp FROM mst_supplier");
		$cb_supp = $rs_supp->getMenu2('kode_supp',$vkode_supp,true,false,1,'id="kode_supp"');
		
		$supp_title="";
		$add_sql="";
		if($vkode_supp != ''){
			$add_sql=" AND c.kode_supp = '{$vkode_supp}' ";
			$supp_title = $base->getLang("Untuk Supplier")." ".$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp = '{$vkode_supp}'");
		}
        
        //add icep 160913
        $mystatus = $this->get_var('mystatus');
        $rs_mystatus = $base->dbQuery("SELECT 'Process', '4' UNION SELECT 'Not Process', '1' ");
        $cb_mystatus = $rs_mystatus->getMenu2('mystatus', $this->get_var('mystatus'), true, false, 0, 'id="mystatus"');
        
        $SQLmystatus = "";
        if($mystatus=='1')
            $SQLmystatus = " AND b.mystatus = 1";
        if($mystatus=='4')
            $SQLmystatus = " AND b.mystatus = 4";
	
	//tambahan dedy ($add_sql) untuk filtering by supplier
	 
        $sql = "SELECT a.reff_code AS apocde, c.nama_supp, a.other_data AS diskon,
                       SUM(CASE WHEN b.gttid_type=1 OR b.gttid_type=8 OR b.gttid_type=5 THEN b.debet - b.credit ELSE 0 END) AS harga_jual,  
                       SUM(CASE WHEN b.gttid_type=3 THEN b.debet ELSE 0 END) AS ppn,
                       c.npwp, a.other_date AS tgl_faktuk_pajak, a.other_code AS invoice, a.other_text AS no_faktur_pajak,
                       MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) AS ada_ppn
                FROM gl_trans a
                INNER JOIN gl_transdetail b ON(a.gltid=b.gltid)
                INNER JOIN mst_supplier c ON(a.coid=c.coid)
                WHERE a.gltid=b.gltid AND a.is_posted='t' AND a.gttid=6 AND DATE(a.trans_date) BETWEEN '".$sdate."' AND '".$edate."'
		$add_sql 
                GROUP BY a.reff_code, c.nama_supp, a.other_data,
                       c.npwp, a.other_date, a.other_code, a.other_text
                ORDER BY MAX(CASE WHEN b.gttid_type=3 THEN 1 ELSE 0 END) DESC, a.reff_code";
				
		$rs = $base->dbQuery($sql);
		$no = 1;
		//no2 dibuat urut lagi dari awal by dedy
		$no2 = 1;
		$vtotalperiode = $vtotalperiode2 = 0;
		$valldiscount = $valldiscount2 = 0;
		$vppnallperiode = $vppnallperiode2 = 0;
		$vgrantot = $vgrantot2 = 0;
        $vtotdpp = $vtotdpp2 = 0;
		if($rs->EOF){
			 $tpl->assign(array('row1'=>'', 'row2'=>''));
		}
        
        if($exc=='t') $this->no_format_money = true;
        
		while(!$rs->EOF)
        {
            if($rs->fields['ada_ppn']=='1')
            {
                $tpl->assignDynamic('row1',array(
                      'VNO'                 => $no,
                      'VAP_NUMBER'    => $rs->fields['apocde'],
                      'VINV_NO'             => $rs->fields['invoice'],
                      'VNAMA_SUPPLIER'      => $rs->fields['nama_supp'],
                      'VNPWP'               => $rs->fields['npwp'],
                      'VTGL_FAKTUR_PAJAK'   => date('d-m-Y',strtotime($rs->fields['tgl_faktuk_pajak'].' 00:00:00')),
                      'VNO_FAKTUR_PAJAK'    => $rs->fields['no_faktur_pajak'],
                      'VHARGA_BELI'         => $this->format_money($base,$rs->fields['harga_jual']),
                      'VDISCOUNT'           => $this->format_money($base,$rs->fields['diskon']),
                      'VDPP'                => $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon']),
                      'VPPN'                => $this->format_money($base,$rs->fields['ppn']),
    				  'VGRAN_TOTAL'		    => $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn']),
                ));
                $tpl->parseConcatDynamic('row1');
    			
    			$vtotalperiode +=$rs->fields['harga_jual'];
    			$valldiscount += $rs->fields['diskon'];
                $vtotdpp = $vtotdpp + $rs->fields['harga_jual'] - $rs->fields['diskon'];
    			$vppnallperiode += $rs->fields['ppn'];
    			$vgrantot = $vgrantot + $rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'];
    			$no++;
            }
            else
            {
                $tpl->assignDynamic('row2',array(
                      'VNO2'                 => $no2,
                      'VAP_NUMBER2'          => $rs->fields['apocde'],
                      'VINV_NO2'             => $rs->fields['invoice'],
                      'VNAMA_SUPPLIER2'      => $rs->fields['nama_supp'],
                      'VNPWP2'               => $rs->fields['npwp'],
                      'VTGL_FAKTUR_PAJAK2'   => date('d-m-Y',strtotime($rs->fields['tgl_faktuk_pajak'].' 00:00:00')),
                      'VNO_FAKTUR_PAJAK2'    => $rs->fields['no_faktur_pajak'],
                      'VHARGA_BELI2'         => $this->format_money($base,$rs->fields['harga_jual']),
                      'VDISCOUNT2'           => $this->format_money($base,$rs->fields['diskon']),
                      'VDPP2'                => $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon']),
                      'VPPN2'                => $this->format_money($base,$rs->fields['ppn']),
    				  'VGRAN_TOTAL2'		 => $this->format_money($base,$rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn']),
                ));
                $tpl->parseConcatDynamic('row2');
    			
    			$vtotalperiode2 +=$rs->fields['harga_jual'];
    			$valldiscount2 += $rs->fields['diskon'];
                $vtotdpp2 = $vtotdpp2 + $rs->fields['harga_jual'] - $rs->fields['diskon'];
    			$vppnallperiode2 += $rs->fields['ppn'];
    			$vgrantot2 = $vgrantot2 + $rs->fields['harga_jual'] - $rs->fields['diskon'] + $rs->fields['ppn'];
    			$no2++;
            }
            
            $rs->movenext();
        }   
		
		$tpl->assign(array(
			'Nama_Supp'		=> $base->getLang('Nama Supplier'),
			'PERIODE_TANGGAL' => $base->getLang('Periode Tanggal'),
			'TITILE'	=> $base->getLang('laporan Tukar Faktur Gabungan'),
			'SUBTITLE'	=> $base->getLang('Pembelian Dengan PPN'),
			'SUBTITLE2'	=> $base->getLang('Pembelian Tanpa PPN'),
            'NO' => $base->getLang('No'),
			'NO_TUKAR_FAKTUR'	=> $base->getLang('No. Tukar Faktur'),
			'NAMA_SUPPLIER'	=> $base->getLang('Nama Supplier'),
			'TOTAL'	=> $base->getLang('Total'),
			'DISCOUNT'	=> $base->getLang('Discount'),
			'PPN'	=> $base->getLang('No. Tukar Faktur'),
			'PPN'	=> $base->getLang('PPN'),
			'CREDIT_NOTE'	=> $base->getLang('Credit Note'),
			'PPN_CN'	=> $base->getLang('PPN CN'),
			'METERAI'	=> $base->getLang('Meterai'),
			'ONGKOS'	=> $base->getLang('Ongkos'),
			'GRAN_TOTAL'	=> $base->getLang('GRAND TOTAL'),
			'TITLETOT_ALL'	=> $base->getLang('Total Pembelian Dengan PPN'),
			'TITLETOT_ALL2'	=> $base->getLang('Total Pembelian Tanpa PPN'),
			'TITLEPERIODE'	=> $base->getLang('Total'),
            'Process'	=> $base->getLang('Process'),
			
			
			//dynamic assign
			'SDATE'	                 => $sdate,
			'EDATE'	                 => $edate,
			'CBNAME_SUPP'            => $cb_supp,
			'VDATE'			         => ' Per Periode '.$sdate .' dan '. $edate." ".$supp_title,
			'VTOTALALLPERIODE'       => $this->format_money($base,$vtotalperiode),
			'VDISCOUNTALLPERIODE'    => $this->format_money($base,$valldiscount),
			'VPPNALLPERIODE'	     => $this->format_money($base,$vppnallperiode),
			'VGRAN_TOTALALLPERIODE'  => $this->format_money($base,$vgrantot),
			'VTOTALALL'	             => $this->format_money($base,$total_all),
			'VDISCOUNTALL'           => $this->format_money($base,$totaldiscount_all),
			'VPPNALL'	             => $this->format_money($base,$totalppn_all),
            'VTOTDPP'                => $this->format_money($base,$vtotdpp),
            'VTOTALALLPERIODE2'      => $this->format_money($base,$vtotalperiode2),
            'VDISCOUNTALLPERIODE2'   => $this->format_money($base,$valldiscount2),
            'VTOTDPP2'               => $this->format_money($base,$vtotdpp2),
            'VPPNALLPERIODE2'        => $this->format_money($base,$vppnallperiode2),
            'VGRAN_TOTALALLPERIODE2' => $this->format_money($base,$vgrantot2),
			'SID'	=> MYSID,
        ));
		
		$this->tpl = $tpl;
	}
	
	function sub_laporan_belum_tukar_faktur($base){
		$tpl = $base->_get_tpl('laporan_belum_tukar_faktur.html');
		$exc = $this->get_var('exc');
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_belum_tukar_faktur.xls');
			$tpl = $base->_get_tpl('laporan_belum_tukar_faktur_xls.html');
			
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
		
		$tpl->defineDynamicBlock('row');
		
		$sdate = $this->get_var('sdate',Date('d-m-Y'));
		$edate = $this->get_var('edate',Date('d-m-Y'));
		$snama_supp = $this->get_var('nama_supp','');
		
		$sql = "SELECT 2 as nama_pbf, 3 as tanggal,4 as no_faktur,5 as tanggal, 6 as jml_transaksi, 7 as diskon_detail,
				8 as diskon_header,9 as ppn,10 as materai,11 as ongkos_kirim, 12 as total,13 as blm_tukar_faktur,14 as kurs";
				
		$rs = $base->dbQuery($sql);
		$no = 1;
		while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                  'VNO'     => $no,
                  'VNAMA_PBF'            	=> $rs->fields['nama_pbf'],
                  'VNO_FAKTUR_KIRIM'        => $rs->fields['no_faktur'],
				  'VTANGGAL'				=> $rs->fields['tanggal'],
				  'VJUMLAH_TRANSAKSI'		=> $rs->fields['jml_transaksi'],
				  'VDISKON_DETAIL'			=> $rs->fields['diskon_detail'],
				  'VDISKON_HEADER'			=> $rs->fields['diskon_header'],
				  'VPPN'					=> $rs->fields['ppn'],
				  'VMETERAI'				=> $rs->fields['materai'],
				  'VONGKOS'				=> $rs->fields['ongkos_kirim'],
				  'VTOTAL'				=> $rs->fields['total'],
				  'VBELUM_TUKAR_FAKTUR'				=> $rs->fields['blm_tukar_faktur'],
				  'VKURS'				=> $rs->fields['kurs'],
            ));
            $tpl->parseConcatDynamic('row');
			$no++;
            $rs->movenext();
        }   
		
		$vrow_per_supp = '';
		
		$tpl->assign(array(
			'Nama_Supp'		=> $base->getLang('Nama Supplier'),
			'PERIODE_TANGGAL' => $base->getLang('Periode Tanggal'),
			'TITILE'	=> $base->getLang('Laporan Belum Tukar Faktur'),
            'NO' => $base->getLang('No'),
			'NO_FAKTUR_KIRIM'	=> $base->getLang('No Kirim/Faktur'),
			'NAMA_PBF'	=> $base->getLang('Nama Supplier'),
			'TOTAL'	=> $base->getLang('Total'),
			'TANGGAL'	=> $base->getLang('Tanggal'),
			'JUMLAH_TRANSAKSI'	=> $base->getLang('JUMLAH TRANSAKSI'),
			'DISKON_DETAIL'	=> $base->getLang('DISKON DETAIL'),
			'DISKON_HEADER'	=> $base->getLang('DISKON HEADER'),
			'PPN'	=> $base->getLang('PPN'),
			'METERAI'	=> $base->getLang('Meterai'),
			'ONGKOS'	=> $base->getLang('Ongkos Kirim'),
			'TOTAL'	=> $base->getLang('Total'),
			'BELUM_TUKAR_FAKTUR' => $base->getLang('Belum Tukar Faktur'),
			'KURS'		=> $base->getLang('Kurs'),
			'TITLETOT_ALL'	=> $base->getLang('Grand Total'),
			
			//dynamic assign
			'SDATE'	=> $sdate,
			'EDATE'	=> $edate,
			'VTOT_PERSUPP' => $vrow_per_supp,
			'VNAME_SUPP' => $snama_supp,
			'VDATE'			=> 'Periode '.$sdate .' dan '. $edate,
			'VTOT_DISKON_DETAIL' => 0,
			'VTOT_DISKON_HEADER' => 0,
			'VTOT_PPN'	=> 0,
			'VTOT_MATERAI'	=> 0,
			'VTOT_ONGKOS_KIRIM'	=> 0,
			'VTOT_TOTAL'	=> 0,
			'VTOT_BLM_TKR_FAKTUR'	=> 0,
			'VTOT_KURS' => 0,
			'SID'	=> MYSID
        ));
		
		$this->tpl = $tpl;
	}

	function sub_pengajuan_pemby_pbf ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tipe = $this->get_var('tipe', 1);
		$paystat = $this->get_var('paystat');

		if ($tipe == 1)
			$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf.html');
		else
			$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf_2.html');

		$sdate = $this->get_var('sdate', date('d-m-Y'));
		$edate = $this->get_var('edate', date('d-m-Y'));
		$exc = $this->get_var('exc');

		if ($exc == 't')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pengajuan_pembayaran_pbf.xls');

			if ($tipe == 1)
				$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf_xls.html');
			else
				$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf_xls_2.html');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);

			$newtpl     = $base->_get_tpl('one_var.html');
			$newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
			$newtpl->parseConcat();

			$this->no_format_money = true;
		}
		elseif ($this->get_var('prn'))
		{
			if ($tipe == 1)
				$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf_prn.html');
			else
				$tpl = $base->_get_tpl('laporan_pengajuan_pembayaran_pbf_prn_2.html');
		}

		$header_print = $this->temp_kop_surat($base);
    		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
      			'header_print' => ($exc != 't') ? $header_print : '',
      			'header_excel' => ($exc == 't') ? $header_excel : '',
    		));

		$tpl->defineDynamicBlock('row');
		$arr_tgl_awal = explode('-', $sdate);
		$tgl_awal = $arr_tgl_awal[2].'-'.$arr_tgl_awal[1].'-'.$arr_tgl_awal[0];
		$arr_tgl_akhir = explode('-', $edate);
		$tgl_akhir = $arr_tgl_akhir[2].'-'.$arr_tgl_akhir[1].'-'.$arr_tgl_akhir[0];

		$addSQL = "";
		/*if ($paystat == 't')
			$addSQL = "AND aa.gltid IN (SELECT (CASE WHEN b.gltid IS NULL THEN 0 ELSE a.gltid END) AS gltid
					    	FROM gl_transdetail a
					        LEFT JOIN gl_transdetail b ON a.reff_code = b.other_code AND a.coid = b.coid AND b.coaid = a.coaid AND a.gttid <> b.gttid
					        WHERE a.gttid_type = 6)";
		elseif ($paystat == 'f')
			$addSQL = "AND aa.gltid NOT IN (SELECT (CASE WHEN b.gltid IS NULL THEN 0 ELSE a.gltid END) AS gltid
					    	FROM gl_transdetail a
					        LEFT JOIN gl_transdetail b ON a.reff_code = b.other_code AND a.coid = b.coid AND b.coaid = a.coaid AND a.gttid <> b.gttid
					        WHERE a.gttid_type = 6)";

		$sql = "SELECT c.nama_supp, c.atas_nama, c.no_rekening, c.bank, SUM(a.credit) AS jumlah,
					TO_CHAR(a.reff_date, 'DD Mon YYYY') AS due_date, c.rek_pbf, c.bank_pbf,
					c.kontak_person, b.no_tukar_faktur
				FROM (SELECT * FROM gl_trans a WHERE a.gttid = 6 AND a.other_id IS NULL) aa
				JOIN (SELECT * FROM gl_transdetail a WHERE a.gttid = 6) a ON aa.gltid = a.gltid
				JOIN mst_supplier c ON c.coid = a.coid AND c.coaid_ap = a.coaid
				JOIN (SELECT c.gaaid, MAX(a.no_invoice) AS no_tukar_faktur
					FROM header_invoice a
					JOIN gl_ap_ar c ON a.hiid = c.id_group AND a.no_invoice IS NOT NULL
					GROUP BY c.gaaid) b ON b.gaaid = aa.other_data2
				WHERE DATE(a.reff_date) BETWEEN '$tgl_awal' AND '$tgl_akhir' $addSQL
				GROUP BY c.nama_supp, c.atas_nama, c.no_rekening, c.bank, DATE(a.reff_date), c.rek_pbf,
					c.bank_pbf, c.kontak_person, b.no_tukar_faktur";*/

		if ($paystat == 't')
			$addSQL = "AND (CASE WHEN aa.gttid = 62 THEN
								ROUND(b.amount - b.total_payment) = 0
							ELSE
								aa.gltid IN (SELECT (CASE WHEN b.gltid IS NULL THEN 0 ELSE a.gltid END) AS gltid
							    	FROM gl_transdetail a
							        LEFT JOIN gl_transdetail b ON a.reff_code = b.other_code AND a.coid = b.coid AND b.coaid = a.coaid AND a.gttid <> b.gttid
							        WHERE a.gttid_type = 6)
							END)";
		elseif ($paystat == 'f')
			$addSQL = "AND (CASE WHEN aa.gttid = 62 THEN
								ROUND (b.amount - b.total_payment) > 0
							ELSE
								aa.gltid NOT IN (SELECT (CASE WHEN b.gltid IS NULL THEN 0 ELSE a.gltid END) AS gltid
							    	FROM gl_transdetail a
							        LEFT JOIN gl_transdetail b ON a.reff_code = b.other_code AND a.coid = b.coid AND b.coaid = a.coaid AND a.gttid <> b.gttid
							        WHERE a.gttid_type = 6)
							END)";

		// New Query, data dari A/P Purchasing & Manual Jurnal A/P
    $sql = "SELECT c.nama_supp, c.atas_nama, c.no_rekening, c.bank, SUM(a.credit) AS jumlah,
            TO_CHAR(a.reff_date, 'DD Mon YYYY') AS due_date, c.rek_pbf, c.bank_pbf, c.kontak_person,
            (CASE WHEN aa.gttid = 62 THEN b.ref_text ELSE b.no_tukar_faktur END)
        FROM (SELECT * FROM gl_trans a WHERE a.gttid IN (6, 62) AND a.other_id IS NULL) aa
        JOIN (SELECT * FROM gl_transdetail a WHERE a.gttid IN (6, 62)) a ON aa.gltid = a.gltid
        JOIN mst_supplier c ON c.coid = a.coid AND c.coaid_ap = a.coaid
        LEFT JOIN (SELECT a.coid, a.gaaid, a.ref_text, (a.myamount + a.ppn_amount) AS amount, a.total_payment,
            MAX(c.no_invoice) AS no_tukar_faktur
          FROM gl_ap_ar a
          LEFT JOIN header_invoice c ON a.id_group = c.hiid AND c.no_invoice IS NOT NULL
          GROUP BY a.coid, a.gaaid, a.ref_text, amount, a.total_payment) b ON (CASE WHEN aa.gttid = 62 AND a.other_text != '' THEN b.ref_text = a.other_text AND b.coid = a.coid ELSE b.gaaid = aa.other_data2 END)
        WHERE DATE(a.reff_date) BETWEEN '$tgl_awal' AND '$tgl_akhir' $addSQL
        GROUP BY c.nama_supp, c.atas_nama, c.no_rekening, c.bank, DATE(a.reff_date), c.rek_pbf,
            c.bank_pbf, c.kontak_person, (CASE WHEN aa.gttid = 62 THEN b.ref_text ELSE b.no_tukar_faktur END)";

		if (!empty($this->P))
			$arr = $this->P;
		else if (!empty($this->Q))
			$arr = $this->Q;

		foreach ($arr as $k => $v)
		  	if ($k != 'row' && $k != 'mod')
		  		$add_link .= "&".$k."=".$v."&cmd=pengajuan_pemby_pbf";

		$link .= $add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link;

		$p = new TeraNavbar($base, 'row');
		$p->show_page_num = false;
		$maxnum = 20;

		if ($this->get_var('exc') || $this->get_var('prn'))
		  	$rs = $base->dbQuery($sql); //ngga ada paging
		else
		  	$rs = $p->Execute($sql, $maxnum, $maxnum);

		$l = "";
		$links = $p->getlinks("all", "on");

		if (count($links) > 0)
		{
		  	for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] ."&nbsp;&nbsp;";

		  	$tpl->assign('PREVNEXT', $l);
		}
		else
		  	$tpl->assign('PREVNEXT', '');

		if ($rs->recordCount() < 1)
		  	$tpl->assign('row', '<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

		$no = 1 + ($arr['row'] * $base->kcfg['maxnum']);
		$total_all = 0;
		while (!$rs->EOF)
        {
            $tpl->assignDynamic('row', array(
				'VNO'				=> $no,
				'VNAMA_PBF'			=> $rs->fields['nama_supp'],
				'VNO_INVOICE'		=> $rs->fields['no_tukar_faktur'],
				'VBANK'				=> $rs->fields['bank_pbf'],
				'VATAS_NAMA'		=> $rs->fields['atas_nama'],
				'VNO_REKENING'		=> $rs->fields['rek_pbf'],
				'VJUMLAH'			=> $this->format_money($base, $rs->fields['jumlah']),
				'VTGL_JATUH_TEMP'	=> $rs->fields['due_date'],
			));

			$no++;
			$total_all += $rs->fields['jumlah'];

            $tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$title_tgl_awal = date('d M Y', mktime(0, 0, 0, $arr_tgl_awal[1], $arr_tgl_awal[0], $arr_tgl_awal[2]));
		$title_tgl_akhir = date('d M Y', mktime(0, 0, 0, $arr_tgl_akhir[1], $arr_tgl_akhir[0], $arr_tgl_akhir[2]));

		$sql_tipe = "SELECT 'Tipe 1', 1 AS id UNION ALL
					 SELECT 'Tipe 2', 2 AS id";
		$rt = $base->dbQuery($sql_tipe);
		$combo_tipe = $rt->getMenu2('tipe', $tipe, false, false, 0, "class='textboxt' id='tipe'");

		$sqlp = "SELECT 'Lunas', 't' AS id UNION ALL
				SELECT 'Belum Lunas', 'f' AS id
				ORDER BY id DESC";
		$rsp = $base->dbQuery($sqlp);
		$cmbpaystat = $rsp->getMenu2('paystat', $paystat, true, false, 0, "class='textboxt' id='paystat'");

		$tpl -> Assign(array(
			'HEADER' 			=> '',
			'PERIODE_TANGGAL'	=> $base->getLang('Periode'),
			'S_D'	=> $base->getLang('<b>s/d</b>'),
			'TITLE' 			=> strtoupper($base->getLang('Laporan Hutang Jatuh Tempo')),
			'SUB_TITLE' 		=> $base->getLang('Periode').' '.$title_tgl_awal.' s/d '.$title_tgl_akhir,
			'SDATE'				=> $sdate,
			'EDATE'				=> $edate,
			'NO'				=> $base->getLang('NO'),
			'NAMA_PBF'			=> $base->getLang('Nama PBF'),
			'ATAS_NAMA'			=> $base->getLang('Atas Nama'),
			'NO_REKENING'		=> $base->getLang('No. Rekening'),
			'BANK'				=> $base->getLang('Bank'),
			'JUMLAH'			=> $base->getLang('Jumlah'),
			'TGL_JATUH_TEMP'	=> $base->getlang('Tgl Jatuh Tempo'),
			'TITLETOT_ALL'		=> $base->getLang('Total'),
			'VTOTALALL'			=> $this->format_money($base, $total_all),
			'VCOMBO_TIPE'		=> $combo_tipe,
			'CMBPAYSTAT'		=> $cmbpaystat,
			'VTIPE'				=> $this->get_var('tipe'),
			'SID'				=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_laporan_pembayaran_lama($base)
	{
		$tpl = $base->_get_tpl('laporan_pembayaran_hutang.html');		
		$sdate = $this->get_var('sdate',date('d-m-Y'));
		$edate = $this->get_var('edate',date('d-m-Y'));
		$exc = $this->get_var('exc');
		#$base->db->debug = true;
		if($exc=='t')
		{
			$base->db->debug = true;
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pembayaran_hutang.xls');
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_xls.html');
			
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
		} elseif($this->get_var('prn'))
		{
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_prn.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$arr_tgl_awal = explode('-', $sdate);
		$tgl_awal = $arr_tgl_awal[2].'-'.$arr_tgl_awal[1].'-'.$arr_tgl_awal[0];
		$arr_tgl_akhir = explode('-', $edate);
		$tgl_akhir = $arr_tgl_akhir[2].'-'.$arr_tgl_akhir[1].'-'.$arr_tgl_akhir[0];
		
		/*$sql = "select a.reff_code as no_bayar, c.nama_supp,
						d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
						a.other_text as no_voucher, aa.credit as pembayaran,
						get_payment_type(a.other_id) as paytype			  
				from gl_trans a
					join gl_transdetail aa on (aa.gltid=a.gltid and aa.gttid_type=3)
					left join mst_supplier c on c.coid=a.coid
					left join company0 d on d.coid=a.reff_id
				where a.gttid = 28 AND date(a.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}'
				order by get_payment_type(a.other_id) desc, date(a.trans_date)";*/
		
		/*$sql = "SELECT x.* FROM 
				(
					select a.other_id, a.trans_date, a.reff_code as no_bayar, c.nama_supp,
								d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
								a.other_text as no_voucher, aa.credit as pembayaran,
								get_payment_type(a.other_id) as paytype			  
						from gl_trans a
							join gl_transdetail aa on (aa.gltid=a.gltid)
							left join mst_supplier c on c.coid=a.coid
							left join company0 d on d.coid=a.reff_id
						where a.gttid IN ( 28 ) 
					
					UNION ALL
					
					select 3 as other_id, a.trans_date, a.gcode as no_bayar, c.nama_supp,
								d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
								aa.other_code as no_voucher, aa.debet as pembayaran,
								get_payment_type(3) as paytype			  
						from gl_trans a
							join gl_transdetail aa on (aa.gltid=a.gltid and aa.debet > 0)
							left join mst_supplier c on c.coid=aa.coid
							left join company0 d on d.reffid=(select z.coaid from gl_transdetail z where z.gltid=a.gltid AND z.credit>0 LIMIT 1)
						where a.gttid IN ( 64 ) 
				)		
				
				x
				
				WHERE date(x.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}'
				order by get_payment_type(x.other_id) desc, date(x.trans_date)";*/

		  $sql = " SELECT x.* FROM
      				(
        				SELECT aa.other_id,aa.trans_date,aa.no_bayar as no_bayar,c.nama_supp,d.coname as bank,aa.tgl_voucher
						,aa.no_voucher,aa.pembayaran,get_payment_type(aa.other_id) as paytype,bb.tgl_faktur
					FROM
						(
							SELECT a.other_id,a.trans_date,a.gcode as no_bayar,a.reff_code, 
		      						a.coid,a.reff_id as myreff_id, MAX(CASE WHEN aa.gttid=28 THEN a.reff_code ELSE '' END) as no_voucher
								,to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
		      						sum(CASE WHEN aa.gttid_type = 3 AND aa.gttid = 28 THEN aa.credit ELSE 0 END) as pembayaran
		      						,max(COALESCE(aa.reff_id,0)) as reff_id
		      					FROM gl_trans a 
								JOIN gl_transdetail aa on (aa.gltid=a.gltid )
							WHERE a.gttid = 28 AND date(a.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}' 
							GROUP BY a.reff_code,to_char(a.trans_date, 'DD Mon YYYY'),a.coid,a.reff_id
								,a.other_text,a.other_id,a.trans_date,a.gcode
						) aa
		  
						INNER JOIN (SELECT cc.gltid,to_char(min(dd.tgl_faktur), 'DD Mon YYYY') as tgl_faktur 
							    FROM gl_transdetail cc 
			    				     LEFT JOIN gl_ap_ar dd on(dd.mytype=2 AND dd.mystatus=4 AND dd.ref_text=cc.other_code AND dd.coid = cc.coid)
			    				    WHERE cc.gttid = 6 AND gttid_type = 6 GROUP BY cc.gltid) bb on (aa.reff_id=bb.gltid)
						LEFT join mst_supplier c on c.coid=aa.coid
						LEFT join company0 d on d.coid=aa.myreff_id

					UNION ALL

					select 3 as other_id, a.trans_date, a.gcode as no_bayar, c.nama_supp,
						d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
						aa.other_code as no_voucher, aa.debet as pembayaran
						,get_payment_type(3) as paytype,'' as tgl_faktur
					from gl_trans a
						join gl_transdetail aa on (aa.gltid=a.gltid and aa.debet > 0)
						left join mst_supplier c on c.coid=aa.coid
						left join company0 d on d.reffid=(select z.coaid from gl_transdetail z where z.gltid=a.gltid AND z.credit>0 LIMIT 1)
					where a.gttid IN ( 64 )
				) x

			WHERE date(x.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}'
			order by get_payment_type(x.other_id) desc, date(x.trans_date) ";
		
		
		if(!empty($this->P))  $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		//echo '<pre>'.$sql.'</pre>';
		foreach($arr as $k => $v)
		{
		  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=laporan_pembayaran";
		}
		$link .= $add_link;
	
		global $QUERY_STRING;
		$QUERY_STRING = $link;  
		  
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false;
		if ($this->get_var('exc') || $this->get_var('prn'))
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
	
		if ($rs->recordCount()<1)
		{
		  $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
		}
		
		$no=1+($arr['row']*$base->kcfg['maxnum']);
		$paytype = $tgl_date = "";
		while(!$rs->EOF)
        {
			if($paytype!=$rs->fields['paytype'])
			{
				$title_pembayaran = '<tr>
									<td colspan="10" valign="top" class="label th_border">'.$rs->fields['paytype'].'</td>
									</tr>';
				$paytype=$rs->fields['paytype'];
			}
			else
			{
				$title_pembayaran = "";
			}
			
			$rs->fields['total']=$rs->fields['pembayaran'];
            $tpl->assignDynamic('row',array(
				'TITLE_PEMBAYARAN'	=> $title_pembayaran,
				'VNO'				=> $rs->fields['no_bayar'],
				'VSUPPLIER'			=> $rs->fields['nama_supp'],
				'VBANK'				=> $rs->fields['bank'],
				'VTGL_VOUCHER'		=> $rs->fields['tgl_voucher'],
				'VNO_VOUCHER'		=> $rs->fields['no_voucher'],
				'VPEMBAYARAN'		=> $this->get_var('exc') ? round($rs->fields['pembayaran']) : $this->format_money($base, $rs->fields['pembayaran']),
				'VPPN'				=> $this->get_var('exc') ? round($rs->fields['ppn']) : $this->format_money($base, $rs->fields['ppn']),
				'VPPH'				=> $this->get_var('exc') ? round($rs->fields['pph']) : $this->format_money($base, $rs->fields['pph']),
				'VTOTAL'			=> $this->get_var('exc') ? round($rs->fields['total']) : $this->format_money($base, $rs->fields['total']),
				'none_title'		=> '',
				'SUBTOTAL'			=> '',
				'VTGL_FAKTUR'		=> $rs->fields['tgl_faktur'],
			));
            $tpl->parseConcatDynamic('row');
			
			$totalall_pembayaran += $rs->fields['pembayaran'];
			$totalall_ppn		 += $rs->fields['ppn'];
			$totalall_pph		 += $rs->fields['pph'];
			$totalall_total		 += $rs->fields['total'];
			$no++;
			$tgl_date_awal = $rs->fields['tgl_voucher'];
			$rs->moveNext();
			
			//echo $paytype.'!='.$rs->fields['paytype'] .'&&'. $tgl_date .'!='. $rs->fields['tgl_voucher'] . '<br>';
			if($tgl_date != $rs->fields['tgl_voucher'])
			{
				$subtotal = '<tr>
							<td colspan="6" valign="top" class="sum th_border" align="right">'.$base->getlang('Total').' per Tanggal '.($tgl_date?$tgl_date:$tgl_date_awal).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_pembayaran : $this->format_money($base, $totalall_pembayaran)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_ppn : $this->format_money($base, $totalall_ppn)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_pph : $this->format_money($base, $totalall_pph)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_total : $this->format_money($base, $totalall_total)).'</td>
						  </tr>';
				$tpl->assignDynamic('row',array(
					'TITLE_PEMBAYARAN'	=> '',
					'SUBTOTAL'		=> $subtotal,
					'none_title'	=> 'none',
				));
				$tgl_date = $rs->fields['tgl_voucher'];
				
				$totalall_pembayaran = 0;
				$totalall_ppn		 = 0;
				$totalall_pph		 = 0;
				$totalall_total		 = 0;
				
				$tpl->parseConcatDynamic('row');
			}
			
		}
		
		$title_tgl_awal = date('d M Y', mktime(0,0,0,$arr_tgl_awal[1], $arr_tgl_awal[0], $arr_tgl_awal[2]));
		$title_tgl_akhir = date('d M Y', mktime(0,0,0,$arr_tgl_akhir[1], $arr_tgl_akhir[0], $arr_tgl_akhir[2]));
		
		$tpl -> Assign(array(
			'HEADER' 		=> '',
			'PERIODE_TANGGAL'	=> $base->getLang('Periode Tanggal'),
			'TITLE' 		=> $base->getLang('Laporan Pembayaran Hutang'),
			'SUB_TITLE' 	=> $base->getLang('Periode').' '.$title_tgl_awal.' s/d '.$title_tgl_akhir,
			'SDATE'			=> $sdate,
			'EDATE'			=> $edate,
			'NO'			=> $base->getLang('NO Bayar'),
			'SUPPLIER'		=> $base->getLang('Supplier'),
			'BANK'			=> $base->getLang('Bank'),
			'TGL_VOUCHER'	=> $base->getLang('Tanggal Payment'),
			'NO_VOUCHER'	=> $base->getLang('No Voucher'),
			'PEMBAYARAN'	=> $base->getLang('Pembayaran'),
			'PPN'			=> $base->getlang('PPN'),
			'PPH'			=> $base->getlang('PPH'),
			//'TITLETOT_ALL'	=> $base->getlang('Total'),
			'VTOTALALLPEMBAYARAN' => $this->get_var('exc') ? $totalall_pembayaran : $this->format_money($base, $totalall_pembayaran),
			'VTOTALALLPPN'	=> $this->get_var('exc') ? $totalall_ppn : $this->format_money($base, $totalall_ppn),
			'VTOTALALLPPH'	=> $this->get_var('exc') ? $totalall_pph : $this->format_money($base, $totalall_pph),
			'VTOTALALL'		=> $this->get_var('exc') ? $totalall_total : $this->format_money($base, $totalall_total),
			'TOTAL'			=> $base->getLang('Total'),
			'TGL_FAKTUR'	=> $base->getLang('Tanggal Faktur'),
			'SID'			=> MYSID
		));
		$this->tpl = $tpl;
	}	

	function sub_laporan_pembayaran($base)
	{
		$tpl = $base->_get_tpl('laporan_pembayaran_hutang.html');		
		$sdate = $this->get_var('sdate',date('d-m-Y'));
		$edate = $this->get_var('edate',date('d-m-Y'));
		$exc = $this->get_var('exc');
		$nopo = $this->get_var('nopo');
		//if($this->S['userdata']->pid==1)$base->db->debug = true;
		if($exc=='t')
		{
			//$base->db->debug = true;
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pembayaran_hutang.xls');
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_xls.html');
			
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
		} elseif($this->get_var('prn'))
		{
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_prn.html');
		}
		
		// add by man
     		$header_print = $this->temp_kop_surat($base);
     		$header_excel = $this->temp_kop_excel($base);
     		$tpl->assign(array(
        		'header_print' => ($this->get_var('prn')) ?  $header_print : '',
        		'header_excel' => ($exc=='t') ? $header_excel : ''
     		));
		// end by man
		
		$tpl->defineDynamicBlock('row');
		$arr_tgl_awal = explode('-', $sdate);
		$tgl_awal = $arr_tgl_awal[2].'-'.$arr_tgl_awal[1].'-'.$arr_tgl_awal[0];
		$arr_tgl_akhir = explode('-', $edate);
		$tgl_akhir = $arr_tgl_akhir[2].'-'.$arr_tgl_akhir[1].'-'.$arr_tgl_akhir[0];
		
		//dedy 16072014
        	if($nopo!=''){
            		$sqladd .="AND x.no_po like '%".$nopo."%'";
        		}
		//end dedy		

		/*$sql = "select a.reff_code as no_bayar, c.nama_supp,
						d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
						a.other_text as no_voucher, aa.credit as pembayaran,
						get_payment_type(a.other_id) as paytype			  
				from gl_trans a
					join gl_transdetail aa on (aa.gltid=a.gltid and aa.gttid_type=3)
					left join mst_supplier c on c.coid=a.coid
					left join company0 d on d.coid=a.reff_id
				where a.gttid = 28 AND date(a.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}'
				order by get_payment_type(a.other_id) desc, date(a.trans_date)";*/
		
		/*$sql = "SELECT x.* FROM 
				(
					select a.other_id, a.trans_date, a.reff_code as no_bayar, c.nama_supp,
								d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
								a.other_text as no_voucher, aa.credit as pembayaran,
								get_payment_type(a.other_id) as paytype			  
						from gl_trans a
							join gl_transdetail aa on (aa.gltid=a.gltid)
							left join mst_supplier c on c.coid=a.coid
							left join company0 d on d.coid=a.reff_id
						where a.gttid IN ( 28 ) 
					
					UNION ALL
					
					select 3 as other_id, a.trans_date, a.gcode as no_bayar, c.nama_supp,
								d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
								aa.other_code as no_voucher, aa.debet as pembayaran,
								get_payment_type(3) as paytype			  
						from gl_trans a
							join gl_transdetail aa on (aa.gltid=a.gltid and aa.debet > 0)
							left join mst_supplier c on c.coid=aa.coid
							left join company0 d on d.reffid=(select z.coaid from gl_transdetail z where z.gltid=a.gltid AND z.credit>0 LIMIT 1)
						where a.gttid IN ( 64 ) 
				)		
				
				x
				
				WHERE date(x.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}'
				order by get_payment_type(x.other_id) desc, date(x.trans_date)";*/

		  $sql = " SELECT x.* FROM
      				(
        				SELECT aa.other_id,aa.trans_date,aa.no_bayar as no_bayar,c.nama_supp,d.coname as bank,aa.tgl_voucher
						,aa.no_voucher,aa.pembayaran,get_payment_type(aa.other_id) as paytype,bb.tgl_faktur,bb.tgl_purchasing, bb.no_po,bb.no_inv,bb.no_invoice_baru
					FROM
						(
							SELECT a.other_id,a.trans_date,a.gcode as no_bayar,a.reff_code, 
		      						a.coid,a.reff_id as myreff_id, MAX((SELECT no_invoice from header_invoice where hiid = (SELECT id_group from gl_ap_ar where gaaid = aa.reff_id)))as no_voucher
								,to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
		      						sum(CASE WHEN aa.gttid_type = 3 AND aa.gttid = 28 THEN aa.credit ELSE 0 END) as pembayaran
		      						,max(COALESCE(aa.reff_id,0)) as reff_id
									
		      					FROM gl_trans a 
								JOIN gl_transdetail aa on (aa.gltid=a.gltid )
							WHERE a.gttid = 28 AND date(a.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}' 
							GROUP BY a.reff_code,to_char(a.trans_date, 'DD Mon YYYY'),a.coid,a.reff_id
								,a.other_text,a.other_id,a.trans_date,a.gcode, a.other_text
						) aa
		  
						INNER JOIN (SELECT cc.gltid,to_char(min(dd.tgl_faktur), 'DD Mon YYYY') as tgl_faktur,to_char(cc.trans_date, 'DD Mon YYYY') as tgl_purchasing, cc.other_reff_code AS no_po, cc.other_code AS no_inv,(SELECT no_invoice from header_invoice where hiid = dd.id_group) as no_invoice_baru 
							    FROM gl_transdetail cc 
							    JOIN gl_trans zz ON (cc.gltid =zz.gltid)
			    				     LEFT JOIN gl_ap_ar dd on(dd.mytype=2 AND dd.mystatus=4 AND dd.ref_text=cc.other_code AND dd.coid = cc.coid AND dd.id_group = zz.other_data2)
			    				    WHERE cc.gttid = 6 AND gttid_type = 6 GROUP BY cc.gltid,cc.trans_date,dd.id_group,cc.other_reff_code,cc.other_code) bb on (aa.reff_id=bb.gltid)
						LEFT join mst_supplier c on c.coid=aa.coid
						LEFT join company0 d on d.coid=aa.myreff_id

					UNION ALL

					select 3 as other_id, a.trans_date, a.gcode as no_bayar, c.nama_supp,
						d.coname as bank, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher,
						--format_apcode(cc.ref_id, mydate, cc.gaaid)  as no_voucher,
						(SELECT no_invoice from header_invoice where hiid = (SELECT id_group from gl_ap_ar where gaaid = cc.gaaid)) as no_voucher
						,aa.debet as pembayaran
						,get_payment_type(3) as paytype,to_char(cc.tgl_faktur, 'DD Mon YYYY') as tgl_faktur
						,tgl_purchasing,'' no_po,'' no_inv,'' no_invoice_baru
					from gl_trans a
						join gl_transdetail aa on (aa.gltid=a.gltid and aa.debet > 0)
						LEFT JOIN gl_ap_ar cc on (aa.reff_id = cc.gaaid)
						LEFT JOIN (SELECT ee.reff_id,to_char(ee.trans_date, 'DD Mon YYYY') as tgl_purchasing,ee.gttid FROM gl_trans ee WHERe gttid = 62
							  ) dd 
						on ( dd.reff_id = cc.gaaid)
						left join mst_supplier c on c.coid=aa.coid
						left join company0 d on d.reffid=(select z.coaid from gl_transdetail z where z.gltid=a.gltid AND z.credit>0 LIMIT 1)
					where a.gttid IN ( 64 )
				) x

			WHERE date(x.trans_date) BETWEEN '{$tgl_awal}' AND '{$tgl_akhir}' $sqladd
			order by get_payment_type(x.other_id) desc, date(x.trans_date) ";
		
		
		if(!empty($this->P))  $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		//echo '<pre>'.$sql.'</pre>';
		foreach($arr as $k => $v)
		{
		  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=laporan_pembayaran";
		}
		$link .= $add_link;
	
		global $QUERY_STRING;
		$QUERY_STRING = $link;  
		  
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false;
		if ($this->get_var('exc') || $this->get_var('prn'))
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
	
		if ($rs->recordCount()<1)
		{
		  $tpl->assign('row','<tr><td colspan="8" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
		}
		
		$no=1+($arr['row']*$base->kcfg['maxnum']);
		$paytype = $tgl_date = "";
		while(!$rs->EOF)
        {
			if($paytype!=$rs->fields['paytype'])
			{
				$title_pembayaran = '<tr>
									<td colspan="10" valign="top" class="label th_border">'.$rs->fields['paytype'].'</td>
									</tr>';
				$paytype=$rs->fields['paytype'];
			}
			else
			{
				$title_pembayaran = "";
			}
			
			$rs->fields['total']=$rs->fields['pembayaran'];
            $tpl->assignDynamic('row',array(
				'TITLE_PEMBAYARAN'	=> $title_pembayaran,
				'VNO'				=> $rs->fields['no_bayar'],
				'VSUPPLIER'			=> $rs->fields['nama_supp'],
				'VBANK'				=> $rs->fields['bank'],
				'VTGL_VOUCHER'		=> $rs->fields['tgl_voucher'],
				'VNO_VOUCHER'		=> $rs->fields['no_invoice_baru'],
				'VPEMBAYARAN'		=> $this->get_var('exc') ? $rs->fields['pembayaran'] : $this->format_money($base, $rs->fields['pembayaran']),
				'VPPN'				=> $this->get_var('exc') ? $rs->fields['ppn'] : $this->format_money($base, $rs->fields['ppn']),
				'VPPH'				=> $this->get_var('exc') ? $rs->fields['pph'] : $this->format_money($base, $rs->fields['pph']),
				'VTOTAL'			=> $this->get_var('exc') ? $rs->fields['total'] : $this->format_money($base, $rs->fields['total']),
				'none_title'		=> '',
				'SUBTOTAL'			=> '',
				'VTGL_FAKTUR'		=> $rs->fields['tgl_faktur'],
				'VTGL_PUR'		=> $rs->fields['tgl_purchasing'],
				'VNO_PO'            	=> $rs->fields['no_po'],
				'VNO_INV'		=> $rs->fields['no_inv'],
			));
            $tpl->parseConcatDynamic('row');
			
			$totalall_pembayaran += $rs->fields['pembayaran'];
			$totalall_ppn		 += $rs->fields['ppn'];
			$totalall_pph		 += $rs->fields['pph'];
			$totalall_total		 += $rs->fields['total'];
			$no++;
			$tgl_date_awal = $rs->fields['tgl_voucher'];
			$rs->moveNext();
			
			//echo $paytype.'!='.$rs->fields['paytype'] .'&&'. $tgl_date .'!='. $rs->fields['tgl_voucher'] . '<br>';
			if($tgl_date != $rs->fields['tgl_voucher'])
			{
				$subtotal = '<tr>
							<td colspan="6" valign="top" class="sum th_border" align="right">'.$base->getlang('Total').' per Tanggal '.($tgl_date?$tgl_date:$tgl_date_awal).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_pembayaran : $this->format_money($base, $totalall_pembayaran)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_ppn : $this->format_money($base, $totalall_ppn)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_pph : $this->format_money($base, $totalall_pph)).'</td>
							<td align="right" valign="top" class="sum th_border">'.($this->get_var('exc') ? $totalall_total : $this->format_money($base, $totalall_total)).'</td>
						  </tr>';
				$tpl->assignDynamic('row',array(
					'TITLE_PEMBAYARAN'	=> '',
					'SUBTOTAL'		=> $subtotal,
					'none_title'	=> 'none',
				));
				$tgl_date = $rs->fields['tgl_voucher'];
				
				$totalall_pembayaran = 0;
				$totalall_ppn		 = 0;
				$totalall_pph		 = 0;
				$totalall_total		 = 0;
				
				$tpl->parseConcatDynamic('row');
			}
			
		}
		
		$title_tgl_awal = date('d M Y', mktime(0,0,0,$arr_tgl_awal[1], $arr_tgl_awal[0], $arr_tgl_awal[2]));
		$title_tgl_akhir = date('d M Y', mktime(0,0,0,$arr_tgl_akhir[1], $arr_tgl_akhir[0], $arr_tgl_akhir[2]));
		
		$tpl -> Assign(array(
			'HEADER' 		=> '',
			'PERIODE_TANGGAL'	=> $base->getLang('Periode'),
			'TITLE' 		=> strtoupper($base->getLang('Laporan Pembayaran Hutang')),
			'S_D'	=> $base->getLang('<b>s/d</b>'), 
			'SUB_TITLE' 	=> $base->getLang('Periode').' '.$title_tgl_awal.' s/d '.$title_tgl_akhir,
			'SDATE'			=> $sdate,
			'EDATE'			=> $edate,
			'VNOPO'         => $nopo,
            		'NO_PO'          => $base->getLang('NO PO'),
			'NO'			=> $base->getLang('NO Bayar'),
			'SUPPLIER'		=> $base->getLang('Supplier'),
			'BANK'			=> $base->getLang('Bank'),
			'TGL_VOUCHER'	=> $base->getLang('Tanggal Pembayaran'),
			'NO_VOUCHER'	=> $base->getLang('No Voucher'),
			'PEMBAYARAN'	=> $base->getLang('Pembayaran'),
			'PPN'			=> $base->getlang('PPN'),
			'PPH'			=> $base->getlang('PPH'),
			//'TITLETOT_ALL'	=> $base->getlang('Total'),
			'VTOTALALLPEMBAYARAN' => $this->get_var('exc') ? $totalall_pembayaran : $this->format_money($base, $totalall_pembayaran),
			'VTOTALALLPPN'	=> $this->get_var('exc') ? $totalall_ppn : $this->format_money($base, $totalall_ppn),
			'VTOTALALLPPH'	=> $this->get_var('exc') ? $totalall_pph : $this->format_money($base, $totalall_pph),
			'VTOTALALL'		=> $this->get_var('exc') ? $totalall_total : $this->format_money($base, $totalall_total),
			'TOTAL'			=> $base->getLang('Total'),
			'TGL_FAKTUR'	=> $base->getLang('Tanggal Faktur'),
			'SID'			=> MYSID
		));
		$this->tpl = $tpl;
	}	
	
	function sub_tt_pembayaran($base){
		$tpl = $base->_get_tpl('laporan_tanda_terima_pembayaran.html');
		$tpl->defineDynamicBlock('row');
		$gltid = $this->get_var('gltid',0);
		
		$sql = "select c.nama_supp AS coname,
			  a.reff_code as kode,
			  Date(a.trans_date) as cbidate,
			  get_payment_type(a.other_id) as paytype,
			  a.other_text,aa.other_code as no_faktur,
			  format_money(aa.credit)  as total
			  from gl_trans a
			  JOIN gl_transdetail aa ON (aa.gltid=a.gltid AND aa.gttid_type=3)
			  left join mst_supplier c on c.coid=a.coid
			  left join company0 d on d.coid=a.reff_id
			  where 
			  a.gttid =28 AND a.gltid={$gltid}";
		$rs = $base->dbQuery($sql);
		$no=1;
		$total_transaksi = 0;
		$total_pembayaran=0;
		while(!$rs->EOF){
			$tpl->assignDynamic('row',array(
				'VNO'	 		=> $no,
				'VNO_FAKTUR'	=> $rs->fields['no_faktur'],
				'VTOTAL'		=> $rs->fields['total']
			));
			
			$vifirm_name =$rs->fields['coname'];
			$vnm_dibukukan =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tanda_tangan_bukti_pembayaran'"); 
			$vno_bayar = $rs->fields['kode'];
			$vcara_bayar = $rs->fields['paytype'];
			$vno_giro = '';
			
			$total_transaksi += $rs->fields['total'];
			$total_pembayaran += $rs->fields['total'];
            $tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		
		
		$tpl->Assign(array(
			'HEADER'			=> '',
			'TITLE'				=> $base->getLang('Bukti Pengeluaran Barang Kesejahteraan'),
			'DIBAYARKAN_KEPADA'	=> $base->getLang('Dibayarkan Kepada'),
			'NO_BAYAR'			=> $base->getLang('No bayar'),
			'CARA_BAYAR'		=> $base->getLang('CARA_BAYAR'),
			'NO_GIRO_PEMBAYARAN'=> $base->getLang('DIBAYARKAN Dengan No Giro'),
			'DIBUKUKAN'			=> $base->getLang('Dibukukan'),
			'YANG_MENERIMA'		=> $base->getLang('Yang Menerima'),
			'NO'				=> $base->getLang('No'),
			'NO_FAKTUR'			=> $base->getLang('No Faktur'),
			'TOTAL'				=> $base->getlang('Total'),
			'TOTAL_TRANSAKSI'	=> $base->getLang('Total Transaksi'),
			'TOTAL_PEMBAYARAN'	=> $base->getLang('Total Pembayaran'),
			'VTOTAL_TRANSAKSI'	=> $total_transaksi,
			'VTOTAL_PEMBAYARAN'	=> $total_pembayaran,
			'VDIBAYARKAN_KEPADA'	=> $vifirm_name,
			'VNO_BAYAR'			=> $vno_bayar,
			'VCARA_BAYAR'		=> $vcara_bayar,
			'VNM_DIBUKUKAN'		=> $vnm_dibukukan,
			'VNM_YGMENERIMA'	=> $vifirm_name,
			'VNO_GIRO'			=> $vno_giro,
		));
		$this->tpl = $tpl;
	}
	
	function sub_laporan_aging_hutang($base){
		$tpl = $base->_get_tpl('laporan_aging_hutang.html');
		$tgl = $this->get_var('tgl',Date('d-m-Y'));
		if($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_aging_hutang.xls');
			$tpl = $base->_get_tpl('laporan_aging_hutang_xls.html');
			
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
		
		$tpl->defineDynamicBlock('row');
		
		$sql = "SELECT 2 as no_faktur, 3 as tanggal,4 as tanggal_jatuh,5 as satu_hari,6 as dua_hari,7 as tiga_hari,
				8 as empat_hari,9 as lima_hari,10 as total";
		$rs = $base->dbQuery($sql);
		$total1 = 0;
		$total2 = 0;
		$total3 = 0;
		$total4 = 0;
		$total5 = 0;
		$sub_total = 0;
		while(!$rs->EOF){
			$tpl->assignDynamic('row',array(
				'VNO_FAKTUR' => $rs->fields['no_faktur'],
				'VTANGGAL' => $rs->fields['tanggal'],
				'VTANGGAL_JATUH' => $rs->fields['tanggal_jatuh'],
				'V_30_HARI' => $rs->fields['satu_hari'],
				'V_30_60_HARI' => $rs->fields['dua_hari'],
				'V_60_90_HARI' => $rs->fields['tiga_hari'],
				'V_90_120_HARI' => $rs->fields['empat_hari'],
				'V_DIATAS_120_HARI' => $rs->fields['lima_hari'],
				'VTOTAL'	=> $rs->fields['total'],
				'VROW_SUB_TOTAL' => '',
			));
			$total1 += $rs->fields['satu_hari'];
			$total2 += $rs->fields['dua_hari'];
			$total3  += $rs->fields['tiga_hari'];
			$total4 +=  $rs->fields['empat_hari'];
			$total5 += $rs->fields['lima_hari'];
			$sub_total += $rs->fields['total'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->Assign(array(
			'HEADER'			=> '',
			'PERIODE_TANGGAL'	=> $base->getLang('Periode Tanggal'),
			'TITLE'				=> $base->getLang('Laporan Anging Hutang'),
			'SUB_TITLE'			=> $base->getLang('Tanggal Analisa').': '.$tgl, 
			'NO_FAKTUR'			=> $base->getlang('No Faktur'),
			'TANGGAL'			=> $base->getLang('Tanggal'),
			'TANGGAL_JATUH'		=> $base->getLang('Tgl Jatuh'),
			'30_HARI'			=> $base->getlang('s/d 30 hari'),
			'30_60_HARI'		=> $base->getlang('30 s/d 60 hari'),
			'60_90_HARI'		=> $base->getlang('60 s/d 90 hari'),
			'90_120_HARI'		=> $base->getlang('90 s/d 120 hari'),
			'DIATAS_120_HARI'	=> $base->getlang('diatas 120 hari'),
			'TOTAL'				=> $base->getLang('TOTAL'),
			'GRAND_TOTAL'		=> $base->getLang('Grand Total'),
			'VGRAND_TOTAL'		=> 0,
			'VTGL'				=> $tgl
		));
		$this->tpl = $tpl;
	}

	function sub_laporan_pembayaran_sentra ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('laporan_pembayaran_hutang_sentra.html');
		$sdate = $this->get_var('sdate',date('d-m-Y'));
		$edate = $this->get_var('edate',date('d-m-Y'));
		$exc = $this->get_var('exc', '', 'txt');
		$prn = $this->get_var('prn', '', 'txt');
		$supplier = $this->get_var('coid', '', 'int');
		$payp = $this->get_var('payp', '', 'txt');
		$apcode = $this->get_var('apcode', '', 'txt');
		$d = new dateparse;

		if ($exc=='t')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pembayaran_hutang.xls');
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_sentra_xls.html');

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
			$this->no_format_money = true;
		} elseif($this->get_var('prn')) {
			$tpl = $base->_get_tpl('laporan_pembayaran_hutang_sentra_prn.html');
		}

		// add by man
     		$header_print = $this->temp_kop_surat($base);
     		$header_excel = $this->temp_kop_excel($base);
     		$tpl->assign(array(
        		'header_print' => ($this->get_var('prn')) ?  $header_print : '',
        		'header_excel' => ($exc=='t') ? $header_excel : ''
     		));
		// end by man


		$tpl->defineDynamicBlock('row');
		$tgl_awal = $d->iddate2isodate($sdate);
		$tgl_akhir = $d->iddate2isodate($edate);

		$sql_supp = "SELECT nama_supp||'-'||kode_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
		$rs_supp  = $base->dbQuery($sql_supp);
		$cbsupp = $rs_supp->getMenu2('coid', $supplier, true, false, 0, 'class="textbox" id="coid"');

		if ($apcode != '') {
			$addSQL .=" AND b.reff_code like '%".$apcode."%'";
		}

		if ($payp != '') {
			$addSQL .=" AND a.reff_code like '%".$payp."%'";
		}

		if ($supplier != '') {
			$addSQL .= " AND a.coid = {$supplier}";
		}

		$sql = "SELECT 
				a.gltid, (CASE WHEN a.gttid = 64 THEN ac.paytype ELSE a.other_id END) AS other_id, a.trans_date, a.gcode as no_bayar
				, (CASE WHEN a.gttid = 64 THEN format_apcode(ab.ref_id, ab.mydate, ab.gaaid) ELSE a.reff_code END) AS reff_code
				, a.coid, a.reff_id as myreff_id
				, (CASE WHEN a.gttid = 64 THEN ab.ref_text ELSE c.no_invoice END) AS no_voucher
				, to_char(a.trans_date, 'DD Mon YYYY') as tgl_voucher
				, COALESCE(bb.credit - bb.debet, 0) AS nilai_ap
				, COALESCE(SUM(cc.amount), 0) * (CASE WHEN a.gttid = 64 THEN -1 ELSE 1 END) AS terbayar
				, COALESCE(bb.credit - bb.debet, 0) - COALESCE(SUM(cc.amount), 0) AS saldo_awal
				, (aa.debet - aa.credit) AS pembayaran
				, COALESCE(bb.credit - bb.debet, 0) - COALESCE(SUM(cc.amount), 0) - (aa.debet - aa.credit) AS sisa
				, (CASE WHEN a.gttid = 64 THEN format_apcode(ab.ref_id, ab.mydate, ab.gaaid) ELSE bb.reff_code END) AS ap_code
				, COALESCE(bc.log_data, bc.other_reff_code) AS other_reff_code
				, d.nama_supp, e.coname
				, get_payment_type(CASE WHEN a.gttid = 64 THEN ac.paytype ELSE a.other_id END) AS paytype
				, to_char((CASE WHEN a.gttid = 64 THEN ab.tgl_faktur ELSE f.tgl_faktur END), 'DD Mon YYYY') as tgl_faktur
				, to_char(b.trans_date, 'DD Mon YYYY') as ap_date
				, bb.other_code AS no_invoice
				, (DATE(a.trans_date) - DATE(b.trans_date)) AS lama_bayar
			FROM gl_trans a
			INNER JOIN gl_transdetail aa on (aa.gltid = a.gltid AND (CASE WHEN a.gttid = 64 THEN aa.reff_id IS NOT NULL AND aa.dccid IS NULL ELSE aa.gttid_type = 1 END))
			LEFT JOIN gl_ap_ar ab ON a.reff_id = ab.gaaid
			LEFT JOIN cashbank_inout ac ON a.cbiid = ac.cbiid
			LEFT JOIN gl_trans b ON b.gttid IN (6,62) AND (CASE WHEN a.gttid = 64 THEN ab.gaaid = b.reff_id ELSE aa.reff_id = b.gltid END)
			LEFT JOIN gl_transdetail bb on (bb.gltid = b.gltid AND (CASE WHEN b.gttid = 62 THEN bb.reff_date IS NOT NULL AND bb.coaid NOT IN (6385) ELSE bb.gttid_type IN (6) END))
			LEFT JOIN gl_transdetail bc on (bc.gltid = b.gltid AND (CASE WHEN b.gttid = 62 THEN FALSE ELSE bc.gttid_type IN (1) END))
			LEFT JOIN header_invoice c ON b.other_data2 = c.hiid
			LEFT JOIN (
				SELECT cca.gltid, ccb.other_code, cca.reff_id, (ccb.debet - ccb.credit) AS amount
				FROM gl_trans cca
				INNER JOIN gl_transdetail ccb ON cca.gltid = ccb.gltid
				WHERE cca.gttid IN (28,64)
					AND (CASE WHEN cca.gttid = 64 THEN ccb.reff_date IS NOT NULL ELSE ccb.gttid_type = 1 END)
			) cc ON cc.gltid < a.gltid AND (CASE WHEN a.gttid = 64 THEN a.reff_id = cc.reff_id ELSE cc.other_code = bb.reff_code END)
			LEFT JOIN mst_supplier d ON a.coid = d.coid
			LEFT JOIN company0 e ON (CASE WHEN b.gttid = 62 THEN ac.bank_id ELSE a.reff_id END) = e.coid
			LEFT JOIN gl_ap_ar f on(f.mytype = 2 AND f.mystatus = 4 AND f.ref_text = bb.other_code AND f.coid = b.coid AND f.id_group = b.other_data2)
			WHERE a.gttid IN (28,64) AND date(a.trans_date) BETWEEN date('{$tgl_awal}') AND date('{$tgl_akhir}') {$addSQL}
			GROUP BY a.gltid, aa.gltdid, ab.gaaid, b.gltid, bb.gltdid, bc.gltdid, ac.cbiid, c.hiid, d.kode_supp, e.coid, f.gaaid
			ORDER BY a.gltid";

		global $QUERY_STRING;
		$QUERY_STRING = $link;  

		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false;
		if ($this->get_var('exc') || $this->get_var('prn')) {
			$rs = $base->dbquery($sql); //ngga ada paging
		} else {
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		}

		$l= "";
		$links = $p->getlinks("all","on");
		if(count($links) > 0) {
			for ($y = 0; $y < count($links); $y++) {
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
		}
		$tpl->assign('PREVNEXT', $l);

		if ($rs->recordCount()<1) {
			$tpl->assign('row','<tr><td colspan="8" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
		}

		$no=1+($arr['row']*$base->kcfg['maxnum']);
		$paytype = $tgl_date = "";

		while(!$rs->EOF) {
			if($paytype != $rs->fields['paytype']) {
				$title_pembayaran = '<tr>
					<td colspan="16" valign="top" class="label th_border">'.$rs->fields['paytype'].'</td>
				</tr>';
				$paytype = $rs->fields['paytype'];
			} else {
				$title_pembayaran = "";
			}

			$rs->fields['total'] = $rs->fields['pembayaran'];

			$tpl->assignDynamic('row', array(
				'TITLE_PEMBAYARAN' => $title_pembayaran,
				'VNO'	=> $rs->fields['no_bayar'],
				'VNO_GRN' => $rs->fields['other_reff_code'],
				'VNO_VOUCHER' => $rs->fields['no_voucher'],
				'VAP_DATE' => $rs->fields['ap_date'],
				'VAP_CODE' => $rs->fields['ap_code'],
				'VSALDO_AWAL'	=> $this->format_money($base, $rs->fields['saldo_awal']),
				'VSISA'	=> $this->format_money($base, $rs->fields['sisa']),
				'VSUPPLIER'	=> $rs->fields['nama_supp'],
				'VBANK'	=> $rs->fields['coname'],
				'VTGL_VOUCHER' => $rs->fields['tgl_voucher'],
				'VPAYP'	=> $rs->fields['reff_code'],
				'VLAMA_BAYAR'	=> $rs->fields['lama_bayar'],
				'VNO_INV'	=> $rs->fields['no_invoice'],
				'VPEMBAYARAN'	=> $this->format_money($base, $rs->fields['pembayaran']),
				'VPPN' => $this->format_money($base, $rs->fields['ppn']),
				'VPPH' => $this->format_money($base, $rs->fields['pph']),
				'VTOTAL' => $this->format_money($base, $rs->fields['total']),
				'none_title' => '',
				'SUBTOTAL' => '',
			));
			$tpl->parseConcatDynamic('row');

			$totalall_saldo_awal 	+= $rs->fields['saldo_awal'];
			$totalall_sisa 				+= $rs->fields['sisa'];
			$totalall_pembayaran 	+= $rs->fields['pembayaran'];
			$totalall_ppn 				+= $rs->fields['ppn'];
			$totalall_pph 				+= $rs->fields['pph'];
			$totalall_total 			+= $rs->fields['total'];
			$no++;
			$tgl_date = $rs->fields['tgl_voucher'];
			$rs->moveNext();

			//echo $paytype.'!='.$rs->fields['paytype'] .'&&'. $tgl_date .'!='. $rs->fields['tgl_voucher'] . '<br>';
			if($tgl_date != $rs->fields['tgl_voucher'])
			{
				$subtotal = '<tr>
					<td colspan="11" valign="top" class="sum th_border" align="right">'.$base->getlang('Total').' per Tanggal '.($tgl_date?$tgl_date:$tgl_date_awal).'</td>
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_saldo_awal).'</td>
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_pembayaran).'</td>
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_sisa).'</td>
					<!--
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_ppn).'</td>
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_pph).'</td>
					<td align="right" valign="top" class="sum th_border">'.$this->format_money($base, $totalall_total).'</td>
					-->
				</tr>';
				$tpl->assignDynamic('row',array(
					'TITLE_PEMBAYARAN'	=> '',
					'SUBTOTAL'		=> $subtotal,
					'none_title'	=> 'none',
				));
				$tgl_date = $rs->fields['tgl_voucher'];

				$totalall_pembayaran 	= 0;
				$totalall_ppn 				= 0;
				$totalall_pph 				= 0;
				$totalall_total 			= 0;

				$tpl->parseConcatDynamic('row');
			}
		}

		$title_tgl_awal = date('d M Y', strtotime($tgl_awal));
		$title_tgl_akhir = date('d M Y', strtotime($tgl_akhir));

		$tpl->assign(array(
			'HEADER' 		=> '',
			'TITLE' 		=> strtoupper($base->getLang('Laporan Pembayaran Hutang')),
			'S_D'	=> $base->getLang('<b>s/d</b>'), 
			'SUB_TITLE' 	=> $base->getLang('Periode').' '.$title_tgl_awal.' s/d '.$title_tgl_akhir,
			'SDATE'			=> $sdate,
			'EDATE'			=> $edate,
			'VNOPO'         => $nopo,
			'NO'			=> $base->getLang('NO Bayar'),
			'SUPPLIER'		=> $base->getLang('Supplier'),
			'BANK'			=> $base->getLang('Bank'),
			'TGL_VOUCHER'	=> $base->getLang('Tanggal Pembayaran'),
			'NO_VOUCHER'	=> $base->getLang('No Voucher'),
			'PEMBAYARAN'	=> $base->getLang('Pembayaran'),
			'PPN'			=> $base->getlang('PPN'),
			'PPH'			=> $base->getlang('PPH'),
			'VTOTALALLPEMBAYARAN' => $this->get_var('exc') ? $totalall_pembayaran : $this->format_money($base, $totalall_pembayaran),
			'VTOTALALLPPN'	=> $this->get_var('exc') ? $totalall_ppn : $this->format_money($base, $totalall_ppn),
			'VTOTALALLPPH'	=> $this->get_var('exc') ? $totalall_pph : $this->format_money($base, $totalall_pph),
			'VTOTALALL'		=> $this->get_var('exc') ? $totalall_total : $this->format_money($base, $totalall_total),
			'TOTAL'			=> $base->getLang('Total'),
			'TGL_FAKTUR'	=> $base->getLang('Tanggal Faktur'),
			'VSUPP'	=> $cbsupp,
			'APCODE' => $apcode,
			'PAYP' => $payp,
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/
    
  //-----------------------------------------------------------
}

?>
