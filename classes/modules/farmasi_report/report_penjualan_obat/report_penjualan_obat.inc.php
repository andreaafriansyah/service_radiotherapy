<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

class report_penjualan_obat extends modules
{
	var $tpl = '';

	function report_penjualan_obat(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("farmasi_report: base class not loaded");

		//run parent's constructor
		$this->modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("farmasi_report: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		//echo( "HERE submenu=$submenu <br>\r\n");
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return;
	}/*}}}*/
	
	function sub_penjualan_obat($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laporan_penjualan_obat.html');
		$opsi = $this->get_var('opsi');
		$per = $this->get_var('per');
		$start = $this->get_var('start');
		$end = $this->get_var('end');		
        $asal_pasien = $this->get_var('asal_pasien','all');
		$kode_gk = $this->get_var('kode_gk');
	    #$base->db->debug =true;
		//XLS ATAU HTML ?
		if ($this->get_var('xls') == 'yes')
		{
			$tpl->defineDynamicBlock('xlshide');
			$tpl1 =& $tpl->defineDynamicBlock('row');
			//$tpl2 =& $tpl1->defineDynamicBlock('row1');
			$tpl->Assign('xlshide','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=penjualan_obat_per_perusahaan_penjamin_report.xls');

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
			//$tpl->defineDynamicBlock('row');
			$tpl1 =& $tpl->defineDynamicBlock('row');
			//$tpl2 =& $tpl1->defineDynamicBlock('row1');
		}
		
		if($opsi=='penjamin')
		{
            $sql = "SELECT ifirm_name, ifirm_id FROM insurance_firm WHERE is_penjamin='t' AND ftid=1 ORDER BY ifirm_name";
		}
		elseif($opsi=='pabrik')
		{
			$sql = "SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik";
		}
		elseif($opsi=='supplier')
		{
			$sql = "SELECT nama_supp,coid FROM mst_supplier ORDER BY nama_supp";
		}
		else
		{
			#$sql = "SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE ftid=1 ORDER BY ifirm_name";
			$sql = "SELECT DISTINCT dd.ifirm_name,dd.ifirm_id, cd.pid
                    FROM transaksi_d a 
                    JOIN gl_transdetail b ON (a.kode_trans_d=b.gttid_type AND b.gttid=10)
                    JOIN gl_trans c ON (b.gltid=c.gltid)
                    JOIN transaksi d ON (a.kode_trans=d.kode_trans)
                    JOIN mst_barang bb ON (a.kode_brg=bb.kode_brg)
                    JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16 AND cc.is_dijamin='t' )
                    JOIN regpatient cd ON (cc.regpid=cd.regpid)
					LEFT JOIN insurance_firm dd ON(dd.ifirm_id=cd.ifirm_id AND dd.ftid=1 )
                    WHERE  a.bphid=16 --AND cc.ifirm_id IS NOT NULL";
		}
		
		
		$rs = $base->dbQuery($sql);
		$pabrik = $rs->getMenu2('per', $this->get_var('per'), true,false,0,'onchange="fillIt()" class="textbox" id="per" {OFF}');
		

		$checked1 = ($opsi=='penjamin')?"checked='checked'":'';
		$checked2 = ($opsi=='pabrik')?"checked='checked'":'';
		$checked3 = ($opsi=='supplier')?"checked='checked'":'';
        $checked4 = ($opsi=='otc')?"checked='checked'":'';
        $checked5 = ($opsi=='outpatient')?"checked='checked'":'';
		
			 $sqli = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d";
			 $rsg = $base->dbQuery($sqli);
		$tpl->assign(array(
			'VGUDANG'=>$rsg->getMenu2('kode_gk', $this->get_var('kode_gk'), true,false,0,'class="textbox" id="kode_gk"'),
			'VMOD'	    => $this->get_var('mod'),
			'gudang'	=>$base->getLang('Gudang Asal Obat'),
			'LIST'      => $base->getLang('Laporan Penjualan Obat'),
			'VPERSH'    => $base->getLang('Nama'),
			'CPERSH'    => $pabrik,
			'LIHAT'     => $base->getLang('LIHAT'),
			'NO'        => $base->getLang('No'),
			'NAMA'      => $base->getLang('Nama'),			
			'KODE_BRG'  => $base->getLang('Kode Barang'),
			'NAMA_BRG'  => $base->getLang('Nama Barang'),
			'TGL'       => $base->getLang('Tanggal'),
			'INFO'      => $base->getLang('Harga'),
			'VOPSI2'    => $inp_opsi,
			'SID'       => MYSID,
			'pilihan'   => $base->getLang('Pilihan'),
			'penjamin'  => $base->getLang('Penjamin'),
			'principal' => $base->getLang('Principal'),
            'JUMLAH'    => $base->getLang('JUMLAH'),
            'HARGA'     => $base->getLang('HARGA'),
            'AMOUNT'    => $base->getLang('AMOUNT'),    
			'PBF'       => $base->getLang('PBF'),
			'VTGL'      => $base->getLang('Tanggal'),
            'Asal Pasien'=> $base->getLang('Asal Pasien'),
			'vstart'    => $this->get_var('start',date('01-m-Y')),
			'vend'      => $this->get_var('end',date('d-m-Y')),
            'PROFIT'    => $base->getLang('PROFIT'),
			'VCHECKED1' => ($checked2==''&&$checked3=='')?'checked':$checked1,
			'VCHECKED2' => $checked2,
			'VCHECKED3' => $checked3,
            'VCHECKED4' => $checked4,
			'VCHECKED5' => $checked5,
            'SEL1'      => ($asal_pasien=='all')?"selected='selected'":"",
            'SEL2'      => ($asal_pasien=='ip')?"selected='selected'":"",
            'SEL3'      => ($asal_pasien=='op')?"selected='selected'":"",
            'OFF'       => ($opsi=='otc'||$opsi=='outpatient')?"disabled='disabled'":"",
			'outpatient' => $base->getLang('Pasien Umum'),
        ));
        
        
		if($this->get_var('ok')==1)
		{
			//$base->db->debug = true;
			
			$addsql = '';
			if($asal_pasien=='ip')
            {
                $addsql .= " AND f.is_inpatient='t'";
            }
            elseif($asal_pasien=='op')
            {
                $addsql .= " AND f.is_inpatient='f'";
            }
			
			if($kode_gk!=''){ $addsql .= " AND b.kode_gk={$kode_gk}";}
			
			if($opsi=='penjamin')
			{
				if($per!='')
				{
					$addsql .= " AND g.ifirm_id=$per";
				}
                        
                $sql = "SELECT DISTINCT d.kode_brg, CASE WHEN d.kode_brg='OBT00000' THEN d.nama_barang ELSE bb.nama_brg END AS nama_brg, 
                               d.banyak, d.harga_satuan, (d.jumlah-d.embalase) AS amount, e.name_real AS nama, g.ifirm_name,f.pid, b.kode_satuan,
                               gr.bentuk AS group, gg.golongan, gg.kode_golongan, gd.otoritas_d AS ruang, a.trans_date
                        FROM gl_trans a 
                        INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.credit>0)
                        INNER JOIN transaksi_d d ON(b.gttid_type=d.kode_trans_d)
                        INNER JOIN transaksi tr ON(tr.kode_trans=d.kode_trans)
                        INNER JOIN regpatient f ON(f.regpid=tr.noreg)
                        INNER JOIN person e ON(e.pid=f.pid)
                        LEFT JOIN insurance_firm g ON(f.ifirm_id=g.ifirm_id AND g.ftid=1)
                        INNER JOIN mst_barang bb ON(d.kode_brg=bb.kode_brg)
                        INNER JOIN mst_otoritas_d gd ON(gd.kode_otoritas_d=b.kode_gk)
                        LEFT JOIN mst_bentuk gr ON(bb.kode_benbrg=gr.kode_bentuk)
                        LEFT JOIN mst_golongan gg ON(gg.kode_golongan=bb.kode_golbrg)
                        WHERE a.gttid=10 $addsql AND DATE(a.trans_date) BETWEEN DATE('$start') AND DATE('$end')
                        ORDER BY a.trans_date";

		//New Query By cx : 30maret2011 Bugs Obat Racikan yg ditampilkan hanya header racikan aja coyy
		$sql = "SELECT d.kode_brg, CASE WHEN d.kode_brg='OBT00000' THEN 'Racikan ' || d.nama_barang ELSE bb.nama_brg END AS nama_brg, 
                               d.banyak, d.harga_satuan, (d.jumlah-d.embalase) AS amount, e.name_real AS nama, g.ifirm_name,f.pid, d.kode_satuan,
                               gr.bentuk AS group, gg.golongan, gg.kode_golongan, gd.otoritas_d AS ruang
                        FROM gl_trans a 
                        INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.credit>0)
                        INNER JOIN transaksi_d d ON(b.gttid_type=d.kode_trans_d)
                        INNER JOIN transaksi tr ON(tr.kode_trans=d.kode_trans)
                        INNER JOIN regpatient f ON(f.regpid=tr.noreg)
                        INNER JOIN person e ON(e.pid=f.pid)
                        LEFT JOIN insurance_firm g ON(f.ifirm_id=g.ifirm_id AND g.ftid=1)
                        INNER JOIN mst_barang bb ON(d.kode_brg=bb.kode_brg)
                        INNER JOIN mst_otoritas_d gd ON(gd.kode_otoritas_d=b.kode_gk)
                        LEFT JOIN mst_bentuk gr ON(bb.kode_benbrg=gr.kode_bentuk)
                        LEFT JOIN mst_golongan gg ON(gg.kode_golongan=bb.kode_golbrg)
                        WHERE a.gttid=10 $addsql AND DATE(a.trans_date) BETWEEN DATE('$start') AND DATE('$end')
                        GROUP BY d.kode_brg, d.nama_barang, bb.nama_brg, d.kode_satuan, d.banyak, d.harga_satuan, d.jumlah, d.embalase, e.name_real, g.ifirm_name, f.pid, 
                                 gr.bentuk, gg.golongan, gg.kode_golongan, gd.otoritas_d, a.trans_date
                        ORDER BY a.trans_date";
			}
			elseif($opsi=='pabrik')
			{
				if($per!='')
				{
					$addsql .= " AND g.kode_pabrik='$per'";
				}
                        
                $sql = "SELECT DISTINCT d.kode_brg, CASE WHEN d.kode_brg='OBT00000' THEN d.nama_barang ELSE bb.nama_brg END AS nama_brg, 
                               d.banyak, d.harga_satuan, (d.jumlah-d.embalase) AS amount, e.name_real AS nama, g.nama_pabrik, b.kode_satuan,
                               f.pid, gr.bentuk AS group, gg.golongan, gg.kode_golongan, gd.otoritas_d AS ruang, a.trans_date
                        FROM gl_trans a 
                        INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.credit>0)
                        INNER JOIN transaksi_d d ON(b.gttid_type=d.kode_trans_d)
                        INNER JOIN transaksi tr ON(tr.kode_trans=d.kode_trans)
                        INNER JOIN regpatient f ON(f.regpid=tr.noreg)
                        INNER JOIN person e ON(e.pid=f.pid)
                        INNER JOIN mst_barang bb ON(d.kode_brg=bb.kode_brg)
                        INNER JOIN mst_pabrik g ON(g.kode_pabrik=bb.kode_pabrik)
                        INNER JOIN mst_otoritas_d gd ON(gd.kode_otoritas_d=b.kode_gk)
                        LEFT JOIN mst_bentuk gr ON(bb.kode_benbrg=gr.kode_bentuk)
                        LEFT JOIN mst_golongan gg ON(gg.kode_golongan=bb.kode_golbrg)
                        WHERE a.gttid=10 $addsql AND DATE(a.trans_date) BETWEEN DATE('$start') AND DATE('$end')
                        ORDER BY a.trans_date";
		
		//New Query By cx : 30maret2011 Bugs Obat Racikan yg ditampilkan hanya header racikan aja coyy
		$sql = "SELECT d.kode_brg, CASE WHEN d.kode_brg='OBT00000' THEN 'Racikan ' || d.nama_barang ELSE bb.nama_brg END AS nama_brg,
                               d.banyak, d.harga_satuan, (d.jumlah-d.embalase) AS amount, e.name_real AS nama, g.nama_pabrik, d.kode_satuan,
                               f.pid, gr.bentuk AS group, gg.golongan, gg.kode_golongan, gd.otoritas_d AS ruang
                        FROM gl_trans a
                        INNER JOIN gl_transdetail b ON(a.gltid=b.gltid AND b.credit>0)
                        INNER JOIN transaksi_d d ON(b.gttid_type=d.kode_trans_d)
                        INNER JOIN transaksi tr ON(tr.kode_trans=d.kode_trans)
                        INNER JOIN regpatient f ON(f.regpid=tr.noreg)
                        INNER JOIN person e ON(e.pid=f.pid)
                        INNER JOIN mst_barang bb ON(d.kode_brg=bb.kode_brg)
                        INNER JOIN mst_pabrik g ON(g.kode_pabrik=bb.kode_pabrik)
                        INNER JOIN mst_otoritas_d gd ON(gd.kode_otoritas_d=b.kode_gk)
                        LEFT JOIN mst_bentuk gr ON(bb.kode_benbrg=gr.kode_bentuk)
                        LEFT JOIN mst_golongan gg ON(gg.kode_golongan=bb.kode_golbrg)
                        WHERE a.gttid=10 $addsql AND DATE(a.trans_date) BETWEEN DATE('$start') AND DATE('$end')
                        GROUP BY d.kode_brg, a.trans_date, d.banyak, d.nama_barang, bb.nama_brg, d.harga_satuan, e.name_real, 
                                 g.nama_pabrik, f.pid, gr.bentuk, gg.golongan, gg.kode_golongan, gd.otoritas_d, d.jumlah, d.embalase, d.kode_satuan
                        ORDER BY a.trans_date";
			}
			elseif($opsi=='supplier')
			{
				if($per!='')
				{
					$addsql .= " AND b.coid=$per";
				}
				
				$sql = "SELECT b.kode_brg,b.kode_supp,g.nama_brg,p.nama_supp as nama,g.harga_beli as harga 
                        FROM transaksi_d a
						LEFT JOIN transaksi t ON (a.kode_trans=t.kode_trans)
						LEFT JOIN obatsupplier b ON (a.kode_brg=b.kode_brg)
						LEFT JOIN mst_supplier p ON (p.kode_supp=b.kode_supp)
						LEFT JOIN mst_barang g ON (b.kode_brg=g.kode_brg)
						WHERE a.bphid=16 AND b.kode_brg IS NOT NULL
						AND t.tanggal BETWEEN '$start' AND '$end' $addsql
						GROUP BY b.kode_brg,b.kode_supp,g.nama_brg,p.nama_supp,g.harga_beli";
                        
                $sql = "SELECT DISTINCT a.kode_trans, a.kode_brg, bb.nama_brg, a.banyak, a.harga_satuan, 
                               a.jumlah AS amount, d.tanggal, p.nama_supp AS nama
                        FROM transaksi_d a 
                        INNER JOIN gl_transdetail b ON(a.kode_trans_d=b.gttid_type AND b.gttid=10)
                        INNER JOIN gl_trans c ON(b.gltid=c.gltid)
                        INNER JOIN transaksi d ON(a.kode_trans=d.kode_trans)
                        INNER JOIN mst_barang bb ON(a.kode_brg=bb.kode_brg)
                        INNER JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16)
                        LEFT JOIN mst_supplier p ON (p.coid=b.coid)
                        WHERE  a.bphid=16 $addsql 
                        AND DATE(d.tanggal) BETWEEN DATE('$start') AND DATE('$end')";
			}
            elseif($opsi=='otc')
            {
               /* $sql = "SELECT DISTINCT a.kode_trans, a.kode_brg, bb.nama_brg, a.banyak, a.harga_satuan, 
                               a.jumlah AS amount, d.tanggal, '-' AS nama
                        FROM transaksi_d a 
                        INNER JOIN gl_transdetail b ON(a.kode_trans_d=b.gttid_type AND b.gttid=10)
                        INNER JOIN gl_trans c ON(b.gltid=c.gltid)
                        INNER JOIN transaksi d ON(a.kode_trans=d.kode_trans)
                        INNER JOIN mst_barang bb ON(a.kode_brg=bb.kode_brg)
                        INNER JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16)
                        WHERE  a.bphid=16 AND cc.regpid=0
                        AND DATE(d.tanggal) BETWEEN DATE('$start') AND DATE('$end')";
				*/
				
				$sql = "SELECT DISTINCT 
                a.kode_trans, a.kode_brg, bb.nama_brg, a.banyak, a.harga_satuan, 
                               a.jumlah AS amount, d.tanggal, d.nama_pasien AS nama
                               ,cc.regpid
                        FROM transaksi_d a 
                        JOIN gl_transdetail b ON(a.kode_trans_d=b.gttid_type AND b.gttid=10)
                        JOIN gl_trans c ON(b.gltid=c.gltid)
                        JOIN transaksi d ON(a.kode_trans=d.kode_trans)
                        JOIN mst_barang bb ON(trim(a.kode_brg)=trim(bb.kode_brg))
                        JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16)
                        JOIN regpatient bc ON(bc.regpid=cc.regpid)
                        JOIN person cd ON(bc.pid=cd.pid AND cd.pid=0)
                        WHERE  a.bphid=16 
                        AND DATE(d.tanggal) BETWEEN DATE('$start') AND DATE('$end')"; 
   

            }
            elseif($opsi=='outpatient')
            {
				$sql = "SELECT DISTINCT 
                a.kode_trans, a.kode_brg, bb.nama_brg, a.banyak, a.harga_satuan, 
                               a.jumlah AS amount, d.tanggal, d.nama_pasien AS nama
                               ,cc.regpid
                        FROM transaksi_d a 
                        JOIN gl_transdetail b ON(a.kode_trans_d=b.gttid_type AND b.gttid=10)
                        JOIN gl_trans c ON(b.gltid=c.gltid)
                        JOIN transaksi d ON(a.kode_trans=d.kode_trans)
                        JOIN mst_barang bb ON(trim(a.kode_brg)=trim(bb.kode_brg))
                        JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16)
                        JOIN regpatient bc ON(bc.regpid=cc.regpid)
                        JOIN person cd ON(bc.pid=cd.pid)
                        WHERE a.bphid=16 AND bc.ifirm_id IS NULL
                        AND DATE(d.tanggal) BETWEEN DATE('$start') AND DATE('$end')"; 
   

            }
			#echo '<PRE>'.$sql.'</PRE>';
			$p = new TeraNavbar($base);
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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
              $tpl->assign('row','<tr><td colspan="13">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
            }
            
			$first = true;
			$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
			while (!$rs->EOF)
			{				
					/*if($kode != $rs->fields['kode'])
					{
						$kode = $rs->fields['kode'];										
						if(!$first)
						{
							//echo $kode;
							$tpl->assignDynamic('row', array(
								'subtotal' => $this->format_money($base,$subtotal),
								'tot_discount' => $tot_discount,
								'total' => $this->format_money($base,$total)
							));
							$tpl->parseConcatDynamic('row');
							$tpl2->emptyParsedPage();							
						}
							
						$tpl->assignDynamic('row', array(
							'pbf' => $rs->fields['pbf'],
							'grn' => $rs->fields['grn'],
							'code' => $kode,					
							'ppn' => $this->format_money($base,$rs->fields['ppn']),
							'materai' => $this->format_money($base,$rs->fields['materai']),
						));
						$first = false;			
						$tot_discount = 0;
						$subtotal = 0;
						$total = 0;					
					}*/
				    $wacc   = $base->dbGetOne("SELECT get_avg_value_new('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
                    $amount = $wacc * $rs->fields['banyak'];
                    $profit = floatval($rs->fields['amount']) - $amount;
					
					$tpl->assignDynamic('row', array(						
						'VNO'	    => ++$no,
						'VNAMA'     => "[".$this->get_medical_record_id($rs->fields['pid'])."] ".$rs->fields['nama'],
						'VKODE_BRG' => $rs->fields['kode_brg'],
						'VNAMA_BRG' => $rs->fields['nama_brg'],		
                        'VMAT_GROUP'=> $rs->fields['group'],
                        'VGOL'      => '['.$rs->fields['kode_golongan'].'] '. $rs->fields['golongan'],			
						'VJUMLAH'   => $rs->fields['banyak'],
                        'VWACC'     => ($this->get_var('xls') == 'yes')?$wacc:number_format($wacc,2,',','.'),
                        'VAM_COGS'  => ($this->get_var('xls') == 'yes')?$amount:number_format($amount,2,',','.'),
                        'VHARGA'    => ($this->get_var('xls') == 'yes')?$rs->fields['harga_satuan']:number_format($rs->fields['harga_satuan'],2,',','.'),
                        'VAMOUNT'   => ($this->get_var('xls') == 'yes')?$rs->fields['amount']:number_format($rs->fields['amount'],2,',','.'),
                        'VPROFIT'   => ($this->get_var('xls') == 'yes')?$profit:number_format($profit,2,',','.'),
                        'VRUANG'    => $rs->fields['ruang']
					));
					$tpl->parseConcatDynamic('row');				
				$rs->moveNext();
			}
		}		
		else
		{
			$tpl->Assign(array('row'=>'','PREVNEXT'=>''));
		}
		
		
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
	
	
	function sub_getCombo($base)/*{{{*/
	{
		$opsi = $this->get_var('opsi');
		$val = $this->get_var('per');	
		
		if($opsi=='penjamin')
		{
			// asuranci penjamin
			#$sql = "SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE ftid=1 ORDER BY ifirm_name";
			$sql = "SELECT DISTINCT dd.ifirm_name, dd.ifirm_id
                        FROM transaksi_d a 
                        INNER JOIN gl_transdetail b ON(a.kode_trans_d=b.gttid_type AND b.gttid=10)
                        INNER JOIN gl_trans c ON(b.gltid=c.gltid)
                        INNER JOIN transaksi d ON(a.kode_trans=d.kode_trans)
                        INNER JOIN mst_barang bb ON(a.kode_brg=bb.kode_brg)
                        INNER JOIN bill_patient_row cc ON(cc.bill_id=a.kode_trans_d AND cc.bphid=16 AND cc.is_dijamin='t')
                        LEFT JOIN insurance_firm dd ON(dd.ifirm_id=cc.ifirm_id AND dd.ftid=1)
                        WHERE a.bphid=16";
		}
		elseif($opsi=='pabrik')
		{
			$sql = "SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik";
		}
		elseif($opsi=='supplier')
		{
			$sql = "SELECT nama_supp,kode_supp FROM mst_supplier ORDER BY nama_supp";
		}
		
		$rs = $base->dbQuery($sql);
		$per = $rs->getMenu2('per', $this->get_var('per'), true,false,0,'onchange="fillIt()" class="textbox" id="per"');
		
		echo $per;
		die;
	}/*}}}*/
	
}
?>
