<?php
/**
 * Luki R <luki@terakorp.com>
 * Last By Jaya <jaya_studiocs@yahoo.com> 27 Jan 2004 11:40 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Pharmacy extends Modules
{
	var $tpl = "";
	var $modname = "Pharmacy";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function pharmacy(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("pharmacy: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("pharmacy: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_flow.html');
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_pharmacy_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('inventory_list.html');
		$tpl->defineDynamicBlock(array('row','row1','row2'));
		
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);
		if (!$itid) $itid=1;
		$gpid = @intval($this->Q['gpid']);
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		if (!$gpid) $gpid=0;
		($itid==1) ? ($jdl="Central Medical Item List") : ($jdl="Central Non-Medical Item List");
		$tpl->assign(array(
					'LIST'  => $base->getLang($jdl),
					'TIPE_ITEM'  => $base->getLang('Tipe Item'),
					'GUDANG'  => $base->getLang('Gudang'),
					'SEMUA_GDG'  => $base->getLang('Semua'),					
					'LIHAT'  => $base->getLang('Lihat'),
					'KODE'  => $base->getLang('Kode'),
					'NM_ITEM'  => $base->getLang('Nama Item'),
					'TERSEDIA'  => $base->getLang('Tersedia'),
					'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
					'UNIT'  => $base->getLang('Unit'),
					'LOKASI'  => $base->getLang('Lokasi'),
					'FUNGSI'  => $base->getLang('Fungsi')
					));		
		//Tipe Item
		$sql = "SELECT itid,itname FROM item_type ORDER BY itid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)
		{
			if ($itid==$rs->fields['itid'])
			{
				$tpl->assignDynamic('row1',array(
						'PILIH1'	=>	" SELECTED",
						'VTIPE_ITEM'	=>	$rs->fields['itid'],
						'TIPE_ITEM'	=>	$rs->fields['itname']
						));
			}
			else
			{
				$tpl->assignDynamic('row1',array(
						'PILIH1'	=>	'',
						'VTIPE_ITEM'	=>	$rs->fields['itid'],
						'TIPE_ITEM'	=>	$rs->fields['itname']
						));				
			}			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
		//Gudang
		$sql = "SELECT gpid,gplocation FROM gudang ORDER BY gpid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row2','');
		}
		while (!$rs->EOF)
		{
			if ($gpid==$rs->fields['gpid'])
			{
				$tpl->assignDynamic('row2',array(
						'PILIH2'	=>	" SELECTED",
						'VGUDANG'	=>	$rs->fields['gpid'],
						'NM_GUDANG'	=>	$rs->fields['gplocation']
						));
			}
			else
			{
				$tpl->assignDynamic('row2',array(
						'PILIH2'	=>	'',
						'VGUDANG'	=>	$rs->fields['gpid'],
						'NM_GUDANG'	=>	$rs->fields['gplocation']
						));
			}
			$tpl->parseConcatDynamic('row2');
			$rs->moveNext();
		}
		if ($gpid != 0) //per gudang
		{
			$sql = "SELECT 
								c.gpid,d.itemid,c.isid,c.item_count,d.item_code,d.item_name,d.stdpack,
								(SELECT b.gplocation FROM gudang b WHERE b.gpid=c.gpid) AS gplocation 
							FROM item d LEFT JOIN item_stock c ON (c.itemid=d.itemid AND c.gpid='$gpid') 
							WHERE d.itid='$itid' ORDER BY d.item_name";
		}
		else //semua gudang
		{
			$sql = "SELECT 
								c.gpid,d.itemid,c.isid,
								(SELECT SUM(z.item_count) FROM item_stock z WHERE z.itemid=d.itemid) as item_count,
								d.item_code,d.item_name,d.stdpack,
								'All' AS gplocation 
							FROM item d LEFT JOIN item_stock c ON c.itemid=d.itemid 
							WHERE d.itid='$itid' ORDER BY d.item_name";
		}		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{			
			if (!$rs->fields['gplocation'])
			{
				($rs->fields['gplocation']="none");
			}
			if (!$rs->fields['item_count'])
			{
				($rs->fields['item_count']="0");
			}
			if (!$rs->fields['stdpack'])
			{
				($rs->fields['stdpack']="-");
			}
			$tpl->assignDynamic('row',array(
					'CODE'    => $rs->fields['item_code'],
					'NAME'    => "<a href='?mod=pharmacy_item_detail&itemid={$rs->fields['itemid']}&itid={$itid}&gpid={$gpid}'>{$rs->fields['item_name']}</a>",
					'ONHAND'  => '&nbsp;' . $rs->fields['item_count'],
					'ONORDER' => '?',
					'UNIT'    => '&nbsp;' . $rs->fields['stdpack'],
					'LOCATION'=> '&nbsp;' . $rs->fields['gplocation'],
					));
			if ($gpid != 0)
			{
				$tpl->assignDynamic('row',array('ADJUST'	=>	"<a href='?mod=pharmacy_adjust&itemid={$rs->fields['itemid']}&gpid={$gpid}&itid={$itid}'>Adjust</a>"));
			}
			else
			{
				$tpl->assignDynamic('row',array('ADJUST'	=>	"Adjust"));
			}
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		
		
		$this->tpl = $tpl;
	}/*}}}*/


function sub_pharmacy_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
        $base->getLang('Transaksi') => array('transaksi.png', array(
          $base->getLang('Permintaan Barang Ruangan') => '?mod=pharmacy_depot&cmd=list&'.MYSID,
          //$base->getLang('Pemesanan Barang Dari Ruang') => '?mod=pharmacy_depot&cmd=pesan&'.MYSID,
          $base->getLang('Penerimaan Obat/Alkes') => array('pesanan.png', array(
            $base->getLang('Obat/Alkes Rawat Inap') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=f&is_inpatient=t',
            $base->getLang('Obat/Alkes Rawat Jalan') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=f&is_inpatient=f',
          )),

					$base->getLang('Penerimaan Logistik') => array('pesanan.png', array(
            $base->getLang('Logistik Umum') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=t&is_inpatient=f',
            $base->getLang('Logistik Asset') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=t&is_inpatient=t',
          )),

//          $base->getLang('Penerimaan Logistik') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=t&'.MYSID,
          
          $base->getLang('Distribusi Barang')   => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=pharmacy_depot&'.MYSID,
          $base->getLang('Konfirmasi Distribusi Barang')   => '?mod=farmasi_transfer_obat_alkes_konfirm&cmd=farmasi_list_transfer_obat_alkes&t_konfirm=t&'.MYSID,
          //$base->getLang('Transfer Obat/Alkes Dengan Batch Number') => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes_nobatch&version=batch&'.MYSID,
          //$base->getLang('Cost Item Usage')       => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&'.MYSID, //Rename sama yg dibawah
          $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&'.MYSID,
          //$base->getLang('Pengiriman Obat/Alkes') => '?mod=transaksi_farmasi&cmd=pengiriman&'.MYSID,
          /*
          $base->getLang('Pengiriman Logistik') => '?mod=transaksi_farmasi&cmd=pengiriman_logistik'.MYSID,
          */
          $base->getLang('Retur Tukar Ke Supplier') => '?mod=farmasi_retur_supplier&cmd=retur_supplier&'.MYSID,
          $base->getLang('Terima Retur Tukar dari Supplier') => '?mod=farmasi_retur_supplier&cmd=terima_retur_supplier&'.MYSID,
          $base->getLang('Retur Potong Utang') => '?mod=farmasi_retur_supplier&cmd=retur_potong_utang&'.MYSID,
					
          #$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
          #$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
          )),
          $base->getLang('Stok Opname') => array('revaluation.png', array(
          $base->getLang('Stock Freeze') => '?mod=farmasi_revaluation&cmd=stock_freeze&'.MYSID,
          $base->getLang('Perhitungan Sementara') => '?mod=farmasi_revaluation&cmd=stock_opname_summary&isdraft=t&'.MYSID,
	  $base->getLang('Perhitungan Akhir') => '?mod=farmasi_revaluation&cmd=stock_opname_summary&isdraft=f&'.MYSID,
          $base->getLang('Penyesuaian Stok') => '?mod=pharmacy_depot&cmd=adjustment&awal=true&sr=adj&'.MYSID,
          )),
          $base->getLang('Laporan') => array('laporan.png', array(
          	 $base->getLang('Transaksi') => array('report.png', array(
          	 	 $base->getLang('Penjualan Obat/Alkes') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
          	 	 $base->getLang('Laporan Transaksi Barang') => '?mod=farmasi_report_stat&cmd=laporan_transaksi_barang&'.MYSID,
          	 	 $base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
			 $base->getLang('Summary Masuk dan Keluar') => '?mod=pharmacy_depot&cmd=stok_inout&'.MYSID,
			 $base->getLang('Laporan Obat Not Bill')	=>	'?mod=pharmacy_depot&cmd=list_not_billed&'.MYSID,
			 $base->getLang('Laporan Pemakaian Barang Ruangan')	=>	'?mod=farmasi_transfer_obat_alkes&cmd=report_transfer_cost_center&'.MYSID,
          	 )),

			  $base->getLang('Laporan Narkotika, Psikotropika Dan Morphine') => array('report.png', array(					
				  $base->getLang('Laporan Narkotika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=1&'.MYSID,
				  $base->getLang('Laporan Psikotropika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=2&'.MYSID,
				  $base->getLang('Laporan Morphine') => '?mod=farmasi_report_stat&cmd=laporan_morphine&'.MYSID,
			  )),

			$base->getLang('Laporan Stok')	=> array('report.png', array(
          		$base->getLang('Status Stok') 		=> '?mod=pharmacy_depot&cmd=list_stok&'.MYSID,
          		$base->getLang('Information Stok') => '?mod=pharmacy_depot&cmd=stock_detail&'.MYSID,
          		$base->getLang('Kartu Stock') 		=> '?mod=pharmacy_depot&cmd=kartu_stock&'.MYSID,
          		$base->getLang('Dead Stock') 		=> '?mod=farmasi_report&cmd=report_dead_stok&'.MYSID,
							$base->getLang('Dead Stock (Logistik)')    => '?mod=farmasi_report&cmd=report_dead_stok_log&'.MYSID,
          		$base->getLang('Rekap Stok') 		=> '?mod=pharmacy_depot&cmd=list_stok_rekap&'.MYSID,
			)),
          //$base->getLang('Stock Status') => '?mod=farmasi_report&cmd=stock_status&'.MYSID,
          #$base->getLang('Obat/Alkes Kadaluarsa') => '?mod=pharmacy_depot&cmd=list_stok&mode=barang_kadaluarsa&'.MYSID,
          $base->getLang('Laporan Mutasi Stok') => '?mod=farmasi_transfer_obat_alkes&cmd=movement_report_search&'.MYSID,
          $base->getLang('Laporan Penyesuaian Stok') => '?mod=pharmacy_depot&cmd=adjustment&awal=true&sr=rpt&'.MYSID,
          $base->getLang('Laporan Stok Opname') => '?mod=farmasi_revaluation&cmd=stock_opname_report&'.MYSID,
          //$base->getLang('Reorder Level Obat') => '?mod=pharmacy_depot&cmd=reorder_stock&'.MYSID,
          //$base->getLang('Purchase Order Report') => '?mod=report_po_warehouse&cmd=list_po&is_log=f&wh=t&'.MYSID,
          $base->getLang('Penerimaan Barang') => '?mod=farmasi_report&cmd=penerimaan_barang&'.MYSID,
          $base->getLang('Faktur Jatuh Tempo') => '?mod=farmasi_report&cmd=faktur_jatuh_tempo&'.MYSID,
          /*
          $base->getLang('Penerimaan Logistik') => '?mod=farmasi_report&cmd=penerimaan&tipe=logistik&'.MYSID,
          */
          //$base->getLang('Transfer Obat/Alkes') => '?mod=farmasi_report&cmd=transfer&tipe=obat&'.MYSID,
          /*
          $base->getLang('Transfer Logistik') => '?mod=farmasi_report&cmd=transfer&tipe=logistik&'.MYSID,
          */

          	$base->getLang('Info Barang')	=> array('report.png', array(
          		$base->getLang('Info Obat Kadaluarsa')	=> '?mod=report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
          		$base->getLang('Info Harga Obat')	=> '?mod=info_harga_obat_farmasi&menu=1&'.MYSID,//edit icep, nambah flag buat menu
			)),

          $base->getLang('Slow/Fast Moving') => '?mod=farmasi_report&cmd=slowfast_moving_report&'.MYSID,
		  /*$base->getLang('Penjualan Obat') => '?mod=laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,	
          //$base->getLang('Harga Rata-Rata Obat') => '?mod=farmasi_report_stat&cmd=harga_rata&'.MYSID,
          $base->getLang('Pemakaian Obat/Alkes') => '?mod=farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,
          $base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=farmasi_report_stat&cmd=resep_perdokter&'.MYSID,*/
		  
                  // $base->getLang('Penjualan Obat/Alkes Per Rak') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang_per_rak&'.MYSID,
		  #$base->getLang('Print barcode obat/barang') => '?mod=barcode_obat&cmd=list_barang&'.MYSID, 
		  $base->getLang('Daftar Aktiva Tetap') => '?mod=list_fa&'.MYSID,
		 
		  $base->getLang('Laporan Konsinyasi')	=>	'?mod=pharmacy_depot&cmd=list_konsinyasi&'.MYSID,
          $base->getLang('Laporan Perubahan Harga') => array('setup.png', array(
          	$base->getLang('Laporan Perubahan Harga Jual')	=>	'?mod=histori_tarif&cmd=laporan_perubahan_tarif&'.MYSID,
          	$base->getLang('Laporan Kenaikan HNA')	=>	'?mod=tarif_perusahaan&cmd=laporan_perubahan_tarif_grn&'.MYSID,
          )),
		  
		  
		  #$base->getLang('Laporan Pemakaian Paket Amenitis') => '?mod=farmasi_report_stat&cmd=laporan_pemakaian_paket_amenitis&'.MYSID,
			  //$base->getLang('Laporan Narkotika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=1&'.MYSID,
			  //$base->getLang('Laporan Psikotropika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=2&'.MYSID,
          )),
          $base->getLang('Settings') => array('setup.png', array(
          //$base->getLang('List Karyawan') => '?mod=farmasi_list_karyawan&'.MYSID,
          $base->getLang('Min Max Stok Gudang') => '?mod=farmasi_setup_minimal_stok&'.MYSID,
          # $base->getLang('Embalase dan Pembulatan Harga') => '?mod=farmasi_setup_embalase_pembulatan_harga&'.MYSID,
          $base->getLang('Setup Embalase/Tuslah dan Tipe Racikan') => array('report.png', array(
						$base->getLang('Embalase/Tuslah') => '?mod=farmasi_setup_embalase&'.MYSID,
						$base->getLang('Tipe Racikan') => '?mod=farmasi_setup_embalase_ctrl&cmd=farmasi_setup_tipe_racikan&'.MYSID,
					)),
          $base->getLang('Setup Margin Jual') => '?mod=tarif_perusahaan&cmd=list_margin_jual&'.MYSID,
          $base->getLang('Setup Harga Jual') => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&'.MYSID,
          $base->getLang('Update Harga Jual (Upload)') => '?mod=farmasi_master_gudang&cmd=update_harga_barang_via_upload&'.MYSID,
		  //$base->getLang('Setup Harga Jual Periode Tertentu') => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&'.MYSID,
	  	  //$base->getLang('Setup Harga Rata-Rata') => '?mod=farmasi_average&cmd=farmasi_average_list&'.MYSID,
		  //$base->getLang('Insert Master Barang') => '?mod=farmasi_insert&cmd=form_upload&' . MYSID,
		  
          //$base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat&'.MYSID,
   				//$base->getLang('Tarif Obat per Perusahaan')  => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&' . MYSID,
          $base->getLang('Chart Of Account Kategori') => '?mod=farmasi_setup&cmd=setup_coa&'.MYSID,
	 
	  )),
					
          $base->getLang('Master Data') => array('data_ware.png', array(
          // $base->getLang('Data PBF') => '?mod=farmasi_data_pbf&'.MYSID,
          $base->getLang('Supplier') => array('report.png', array(					
				$base->getLang('Data Supplier Farmasi') => '?mod=farmasi_data_pbf&'.MYSID,
				$base->getLang('Data Supplier Logistik') => '?mod=farmasi_data_pbf&is_medis=f&'.MYSID,
				$base->getLang('Setup COA Master Supplier') => '?mod=farmasi_setup_supplier&cmd=farmasi_setup_supplier&'.MYSID,
	      )),
          $base->getLang('Data Principal') => '?mod=farmasi_data_principal&'.MYSID,
          $base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat&'.MYSID,
		  $base->getLang('Data Satuan') => '?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&'.MYSID,
          $base->getLang('Obat/Alkes') => '?mod=farmasi_list_obat_barang&is_log=f&'.MYSID,
		 // $base->getLang('Master Logistik') => '?mod=farmasi_list_obat_barang&'.MYSID,
          $base->getLang('Barang Logistik') => '?mod=farmasi_list_obat_barang&is_log=t&'.MYSID,
	  	  $base->getLang('Lokasi/Rak Penyimpanan') => '?mod=farmasi_mst_rak&cmd=list_master_rak&'.MYSID,
		  $base->getLang('Lokasi F/A') => '?mod=farmasi_lokasi_fa&cmd=list_lokasi_fa&'.MYSID,//add cv
          $base->getLang('Fabrikasi') => '?mod=fabrikasi&cmd=list_fabrikasi&'.MYSID,
          //$base->getLang('Item -&gt; Suplplier') => '?mod=farmasi_obat_pbf&'.MYSID,
          $base->getLang('Item -&gt; Supplier') => array('report.png', array(					
				$base->getLang('Medis') => '?mod=farmasi_obat_pbf&is_medis=t&'.MYSID,
				$base->getLang('Non Medis') => '?mod=farmasi_obat_pbf&is_medis=f&'.MYSID,
	      )),
          $base->getLang('Obat -&gt; Gol. Obat') => '?mod=farmasi_set_golongan_obat&'.MYSID,
          $base->getLang('Template Paket') => '?mod=template_paket&'.MYSID,
          $base->getLang('Template Keterangan SO') => '?mod=pharmacy_depot&cmd=temp_ket_so&'.MYSID,
          )),
          
          #$base->getLang('Status Stock Obat') => array('masterdata.png', "?mod=pharmacy_depot&cmd=stok_dashboard"),
	  $base->getLang('Status Stok') => array('search_record.png', array(
          	$base->getLang('Status Stock Obat')				=> "?mod=pharmacy_depot&cmd=stok_dashboard&is_log=f",
          	$base->getLang('Status Stock Logistik Umum')	=> "?mod=pharmacy_depot&cmd=stok_dashboard&is_log=t",
        )),

	   $base->getLang('ROP EOQ') => array('data_ware.png', array(
          	 $base->getLang('Perhitungan EOQ') => '?mod=farmasi_setup&cmd=setup_pareto&'.MYSID,
             $base->getLang('Perhitungan ROP') => '?mod=farmasi_setup&cmd=display_rop&'.MYSID,
             $base->getLang('Laporan EOQ') => '?mod=farmasi_report&cmd=laporan_pareto&'.MYSID,
			 $base->getLang('Laporan ROP') => '?mod=farmasi_report&cmd=laporan_rop&'.MYSID,
			 $base->getLang('Laporan Pemesanan Barang') => '?mod=farmasi_report&cmd=laporan_pemesanan_rop&'.MYSID,
        )),

          
    );
    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    /*
    $menus = array(
              $base->getLang('Pesan Barang')    => '?mod=pharmacy_depot&cmd=pesan&' . MYSID,
              //$base->getLang('Terima Barang')   => '?mod=pharmacy_depot&cmd=terima&' . MYSID,
              //$base->getLang('List Terima Barang Pengadaan') => '?mod=pharmacy_depot&cmd=list_terima_pengadaan&' . MYSID,
              $base->getLang('Pengadaan')     => '?mod=pharmacy_depot_pengadaan&cmd=list_pengadaan&' . MYSID,
              $base->getLang('List Pesanan')    => '?mod=pharmacy_depot&cmd=list&' . MYSID  ,
              $base->getLang('Stok Barang')   => '?mod=pharmacy_depot&cmd=list_stok&' . MYSID ,
              $base->getLang('Stok Return')   => '?mod=pharmacy_depot&cmd=return&' . MYSID  ,
              $base->getLang('Adjustment')    => '?mod=pharmacy_depot&cmd=report_adjustment&' . MYSID,
              $base->getLang('Stock Report')    => '?mod=pharmacy_report&cmd=stock_report&' . MYSID,
              $base->getLang('Setup Orders')    => '?mod=medical_order_setting&cmd=list_medical_depot_order&' . MYSID,
              $base->getLang('Pengeluaran Obat')  => '?mod=pharmacy_depot&cmd=medicine_stock_out_report&' . MYSID,
              $base->getLang('Special Report')  => '?mod=pharmacy_depot&cmd=special_report&' . MYSID,
              $base->getLang('Montly Closing')  => '?mod=pharmacy_depot&cmd=monthly_closing&' . MYSID

           );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
          'AHREF' => $v,
          'TITLE' => $k,
          ));
      $tpl->parseConcatDynamic('lst');
    }
    */
    $this->tpl =& $tpl;

  }/*}}}*/

  function sub_pharmacy_menu13082020($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
        $base->getLang('Transaksi') => array('transaksi.png', array(
          $base->getLang('Permintaan Barang Ruangan') => '?mod=pharmacy_depot&cmd=list&'.MYSID,
          //$base->getLang('Pemesanan Barang Dari Ruang') => '?mod=pharmacy_depot&cmd=pesan&'.MYSID,
          $base->getLang('Penerimaan Obat/Alkes') => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=f&'.MYSID,
          $base->getLang('Penerimaan Logistik')   => '?mod=farmasi_list_penerimaan_obat_alkes&is_log=t&'.MYSID,
          $base->getLang('Distribusi Barang')   => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&'.MYSID,
          $base->getLang('Konfirmasi Distribusi Barang')   => '?mod=farmasi_transfer_obat_alkes_konfirm&cmd=farmasi_list_transfer_obat_alkes&t_konfirm=t&'.MYSID,
          //$base->getLang('Transfer Obat/Alkes Dengan Batch Number') => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes_nobatch&version=batch&'.MYSID,
          //$base->getLang('Cost Item Usage')       => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&'.MYSID, //Rename sama yg dibawah
          $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&'.MYSID,
          //$base->getLang('Pengiriman Obat/Alkes') => '?mod=transaksi_farmasi&cmd=pengiriman&'.MYSID,
          /*
          $base->getLang('Pengiriman Logistik') => '?mod=transaksi_farmasi&cmd=pengiriman_logistik'.MYSID,
          */
          $base->getLang('Retur Tukar Ke Supplier') => '?mod=farmasi_retur_supplier&cmd=retur_supplier&'.MYSID,
          $base->getLang('Terima Retur Tukar dari Supplier') => '?mod=farmasi_retur_supplier&cmd=terima_retur_supplier&'.MYSID,
          $base->getLang('Retur Potong Utang') => '?mod=farmasi_retur_supplier&cmd=retur_potong_utang&'.MYSID,
					
          #$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
          #$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
          )),
          $base->getLang('Stok Opname') => array('revaluation.png', array(
          $base->getLang('Stock Freeze') => '?mod=farmasi_revaluation&cmd=stock_freeze&'.MYSID,
          $base->getLang('Perhitungan Sementara') => '?mod=farmasi_revaluation&cmd=stock_opname_summary&isdraft=t&'.MYSID,
	  $base->getLang('Perhitungan Akhir') => '?mod=farmasi_revaluation&cmd=stock_opname_summary&isdraft=f&'.MYSID,
          $base->getLang('Penyesuaian Stok') => '?mod=pharmacy_depot&cmd=adjustment&awal=true&sr=adj&'.MYSID,
          )),
          $base->getLang('Laporan') => array('laporan.png', array(
			  $base->getLang('Laporan Narkotika, Psikotropika Dan Morphine') => array('report.png', array(					
				  $base->getLang('Laporan Narkotika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=1&'.MYSID,
				  $base->getLang('Laporan Psikotropika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=2&'.MYSID,
				  $base->getLang('Laporan Morphine') => '?mod=farmasi_report_stat&cmd=laporan_morphine&'.MYSID,
			  )),

			$base->getLang('Laporan Stok')	=> array('report.png', array(
          		$base->getLang('Status Stok') 		=> '?mod=pharmacy_depot&cmd=list_stok&'.MYSID,
          		$base->getLang('Information Stok') => '?mod=pharmacy_depot&cmd=stock_detail&'.MYSID,
          		$base->getLang('Kartu Stock') 		=> '?mod=pharmacy_depot&cmd=kartu_stock&'.MYSID,
          		$base->getLang('Dead Stock') 		=> '?mod=farmasi_report&cmd=report_dead_stok&'.MYSID,
			)),
          //$base->getLang('Stock Status') => '?mod=farmasi_report&cmd=stock_status&'.MYSID,
          #$base->getLang('Obat/Alkes Kadaluarsa') => '?mod=pharmacy_depot&cmd=list_stok&mode=barang_kadaluarsa&'.MYSID,
          $base->getLang('Laporan Mutasi Stok') => '?mod=farmasi_transfer_obat_alkes&cmd=movement_report_search&'.MYSID,
          $base->getLang('Laporan Penyesuaian Stok') => '?mod=pharmacy_depot&cmd=adjustment&awal=true&sr=rpt&'.MYSID,
          $base->getLang('Laporan Stok Opname') => '?mod=farmasi_revaluation&cmd=stock_opname_report&'.MYSID,
          //$base->getLang('Reorder Level Obat') => '?mod=pharmacy_depot&cmd=reorder_stock&'.MYSID,
          //$base->getLang('Purchase Order Report') => '?mod=report_po_warehouse&cmd=list_po&is_log=f&wh=t&'.MYSID,
          $base->getLang('Penerimaan Barang') => '?mod=farmasi_report&cmd=penerimaan_barang&'.MYSID,
          $base->getLang('Faktur Jatuh Tempo') => '?mod=farmasi_report&cmd=faktur_jatuh_tempo&'.MYSID,
          /*
          $base->getLang('Penerimaan Logistik') => '?mod=farmasi_report&cmd=penerimaan&tipe=logistik&'.MYSID,
          */
          //$base->getLang('Transfer Obat/Alkes') => '?mod=farmasi_report&cmd=transfer&tipe=obat&'.MYSID,
          /*
          $base->getLang('Transfer Logistik') => '?mod=farmasi_report&cmd=transfer&tipe=logistik&'.MYSID,
          */

          	$base->getLang('Info Barang')	=> array('report.png', array(
          		$base->getLang('Info Obat Kadaluarsa')	=> '?mod=report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
          		$base->getLang('Info Harga Obat')	=> '?mod=info_harga_obat_farmasi&menu=1&'.MYSID,//edit icep, nambah flag buat menu
			)),

          $base->getLang('Slow/Fast Moving') => '?mod=farmasi_report&cmd=slowfast_moving_report&'.MYSID,
		  /*$base->getLang('Penjualan Obat') => '?mod=laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,	
          //$base->getLang('Harga Rata-Rata Obat') => '?mod=farmasi_report_stat&cmd=harga_rata&'.MYSID,
          $base->getLang('Pemakaian Obat/Alkes') => '?mod=farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,
          $base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=farmasi_report_stat&cmd=resep_perdokter&'.MYSID,*/
		  $base->getLang('Penjualan Obat/Alkes') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
                  // $base->getLang('Penjualan Obat/Alkes Per Rak') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang_per_rak&'.MYSID,
		  #$base->getLang('Print barcode obat/barang') => '?mod=barcode_obat&cmd=list_barang&'.MYSID, 
		  $base->getLang('Daftar Aktiva Tetap') => '?mod=list_fa&'.MYSID,
		  $base->getLang('Laporan Transaksi Barang') => '?mod=farmasi_report_stat&cmd=laporan_transaksi_barang&'.MYSID,
		  $base->getLang('Laporan Konsinyasi')	=>	'?mod=pharmacy_depot&cmd=list_konsinyasi&'.MYSID,
		  $base->getLang('Laporan Perubahan Harga Jual')	=>	'?mod=histori_tarif&cmd=laporan_perubahan_tarif&'.MYSID,
		  $base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
		  #$base->getLang('Laporan Pemakaian Paket Amenitis') => '?mod=farmasi_report_stat&cmd=laporan_pemakaian_paket_amenitis&'.MYSID,
			  //$base->getLang('Laporan Narkotika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=1&'.MYSID,
			  //$base->getLang('Laporan Psikotropika') => '?mod=farmasi_report_stat&cmd=laporan_narkotika_psikotropika&type=2&'.MYSID,
          )),
          $base->getLang('Settings') => array('setup.png', array(
          //$base->getLang('List Karyawan') => '?mod=farmasi_list_karyawan&'.MYSID,
          $base->getLang('Min Max Stok Gudang') => '?mod=farmasi_setup_minimal_stok&'.MYSID,
          # $base->getLang('Embalase dan Pembulatan Harga') => '?mod=farmasi_setup_embalase_pembulatan_harga&'.MYSID,
          $base->getLang('Setup Embalase/Tuslah dan Tipe Racikan') => array('report.png', array(
						$base->getLang('Embalase/Tuslah') => '?mod=farmasi_setup_embalase&'.MYSID,
						$base->getLang('Tipe Racikan') => '?mod=farmasi_setup_embalase_ctrl&cmd=farmasi_setup_tipe_racikan&'.MYSID,
					)),
          $base->getLang('Setup Margin Jual') => '?mod=tarif_perusahaan&cmd=list_margin_jual&'.MYSID,
          $base->getLang('Setup Harga Jual') => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&'.MYSID,
          $base->getLang('Update Harga Jual (Upload)') => '?mod=farmasi_master_gudang&cmd=update_harga_barang_via_upload&'.MYSID,
		  //$base->getLang('Setup Harga Jual Periode Tertentu') => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&'.MYSID,
	  	  $base->getLang('Setup Harga Rata-Rata') => '?mod=farmasi_average&cmd=farmasi_average_list&'.MYSID,
		  //$base->getLang('Insert Master Barang') => '?mod=farmasi_insert&cmd=form_upload&' . MYSID,
		  
          //$base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat&'.MYSID,
   				//$base->getLang('Tarif Obat per Perusahaan')  => '?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&' . MYSID,
          $base->getLang('Chart Of Account Kategori') => '?mod=farmasi_setup&cmd=setup_coa&'.MYSID,
	 
	  )),
					
          $base->getLang('Master Data') => array('data_ware.png', array(
		  //          $base->getLang('Data PBF') => '?mod=farmasi_data_pbf&'.MYSID,
	  $base->getLang('PBF') => array('report.png', array(					
				$base->getLang('Data PBF') => '?mod=farmasi_data_pbf&'.MYSID,
				$base->getLang('Setup COA Master Supplier') => '?mod=farmasi_setup_supplier&cmd=farmasi_setup_supplier&'.MYSID,
	      )),
          $base->getLang('Data Principal') => '?mod=farmasi_data_principal&'.MYSID,
          $base->getLang('Golongan Obat') => '?mod=farmasi_golongan_obat&'.MYSID,
		  $base->getLang('Data Satuan') => '?mod=farmasi_satuan_obat&cmd=farmasi_satuan_obat&'.MYSID,
          $base->getLang('Obat/Alkes') => '?mod=farmasi_list_obat_barang&is_log=f&'.MYSID,
		 // $base->getLang('Master Logistik') => '?mod=farmasi_list_obat_barang&'.MYSID,
          $base->getLang('Barang Logistik') => '?mod=farmasi_list_obat_barang&is_log=t&'.MYSID,
	  	  $base->getLang('Lokasi/Rak Penyimpanan') => '?mod=farmasi_mst_rak&cmd=list_master_rak&'.MYSID,
		$base->getLang('Lokasi F/A') => '?mod=farmasi_lokasi_fa&cmd=list_lokasi_fa&'.MYSID,//add cv
          $base->getLang('Fabrikasi') => '?mod=fabrikasi&cmd=list_fabrikasi&'.MYSID,
          $base->getLang('Obat -&gt; PBF') => '?mod=farmasi_obat_pbf&'.MYSID,
          $base->getLang('Obat -&gt; Gol. Obat') => '?mod=farmasi_set_golongan_obat&'.MYSID,
          $base->getLang('Template Paket') => '?mod=template_paket&'.MYSID,
          $base->getLang('Template Keterangan SO') => '?mod=pharmacy_depot&cmd=temp_ket_so&'.MYSID,
          )),
          
          #$base->getLang('Status Stock Obat') => array('masterdata.png', "?mod=pharmacy_depot&cmd=stok_dashboard"),
	  $base->getLang('Status Stok') => array('search_record.png', array(
          	$base->getLang('Status Stock Obat')				=> "?mod=pharmacy_depot&cmd=stok_dashboard&is_log=f",
          	$base->getLang('Status Stock Logistik Umum')	=> "?mod=pharmacy_depot&cmd=stok_dashboard&is_log=t",
        )),

	   $base->getLang('ROP EOQ') => array('data_ware.png', array(
          	 $base->getLang('Perhitungan EOQ') => '?mod=farmasi_setup&cmd=setup_pareto&'.MYSID,
             $base->getLang('Perhitungan ROP') => '?mod=farmasi_setup&cmd=display_rop&'.MYSID,
             $base->getLang('Laporan EOQ') => '?mod=farmasi_report&cmd=laporan_pareto&'.MYSID,
			 $base->getLang('Laporan ROP') => '?mod=farmasi_report&cmd=laporan_rop&'.MYSID,
			 $base->getLang('Laporan Pemesanan Barang') => '?mod=farmasi_report&cmd=laporan_pemesanan_rop&'.MYSID,
        )),

          
    );
    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    /*
    $menus = array(
              $base->getLang('Pesan Barang')    => '?mod=pharmacy_depot&cmd=pesan&' . MYSID,
              //$base->getLang('Terima Barang')   => '?mod=pharmacy_depot&cmd=terima&' . MYSID,
              //$base->getLang('List Terima Barang Pengadaan') => '?mod=pharmacy_depot&cmd=list_terima_pengadaan&' . MYSID,
              $base->getLang('Pengadaan')     => '?mod=pharmacy_depot_pengadaan&cmd=list_pengadaan&' . MYSID,
              $base->getLang('List Pesanan')    => '?mod=pharmacy_depot&cmd=list&' . MYSID  ,
              $base->getLang('Stok Barang')   => '?mod=pharmacy_depot&cmd=list_stok&' . MYSID ,
              $base->getLang('Stok Return')   => '?mod=pharmacy_depot&cmd=return&' . MYSID  ,
              $base->getLang('Adjustment')    => '?mod=pharmacy_depot&cmd=report_adjustment&' . MYSID,
              $base->getLang('Stock Report')    => '?mod=pharmacy_report&cmd=stock_report&' . MYSID,
              $base->getLang('Setup Orders')    => '?mod=medical_order_setting&cmd=list_medical_depot_order&' . MYSID,
              $base->getLang('Pengeluaran Obat')  => '?mod=pharmacy_depot&cmd=medicine_stock_out_report&' . MYSID,
              $base->getLang('Special Report')  => '?mod=pharmacy_depot&cmd=special_report&' . MYSID,
              $base->getLang('Montly Closing')  => '?mod=pharmacy_depot&cmd=monthly_closing&' . MYSID

           );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
          'AHREF' => $v,
          'TITLE' => $k,
          ));
      $tpl->parseConcatDynamic('lst');
    }
    */
    $this->tpl =& $tpl;

  }/*}}}*/

	function sub_pharmacy_additem($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_additem.html');
		$itid=$this->get_var('itid');
		$sql = "SELECT catname,icid,itid FROM item_category ORDER BY icid";		
		$ic_rs = $base->dbquery($sql);
		$sql = "SELECT firm_name,mfid FROM medical_firm ORDER BY mfid";
		$mf_rs = $base->dbquery($sql);
		$sql = "SELECT itname,itid FROM item_type ORDER BY itid";
		$vn_rs = $base->dbquery($sql);
		$sql = "SELECT prodname,mfpid,mfid FROM medical_firm_prod ORDER BY mfpid";
		$vp_rs = $base->dbquery($sql);
		$i=0;
		while (!$ic_rs->EOF)
		{
			if ($i>0) $arr_icid.=",";
			$arr_icid .= 'Array('.$ic_rs->fields['itid'].',\''.$ic_rs->fields['catname'].'\','.$ic_rs->fields['icid'].')';
			$ic_rs->MoveNext();
			$i++;
		}
		$ic_rs->MoveFirst();
		$i=0;
		while (!$vp_rs->EOF)
		{
			if ($i>0) $arr_mfpid.=",";
			$arr_mfpid .= 'Array('.$vp_rs->fields['mfid'].',\''.$vp_rs->fields['prodname'].'\','.$vp_rs->fields['mfpid'].')';
			$vp_rs->MoveNext();
			$i++;
		}
		$vp_rs->MoveFirst();
		$tpl->assign(array(					
					'ARR_ICID'	=>	$arr_icid,
					'ARR_MFPID'	=>	$arr_mfpid,
					'VKATEGORI_ITEM'	=>	$ic_rs->getMenu2('icid',$this->get_var('icid'),false,false,0, 'class="textbox"'),					
					'VTIPE_ITEM'	=>	$vn_rs->getMenu2('itid',$this->get_var('itid'),true,false,0, 'class="textbox" onchange="ganti_kategori();"'),
					'VVENDOR'	=>	$mf_rs->getMenu2('mfid',$this->get_var('mfid'),true,false,0, 'class="textbox" onchange="ganti_vendorprod();"'),
					'VVENDOR_PROD'	=>	$vp_rs->getMenu2('mfpid',$this->get_var('mpfid'),false,false,0, 'class="textbox"'),
					'TAMBAH_ITEM'	=> $base->getLang('Tambah Item Inventory'),
					'TIPE_ITEM'	=> $base->getLang('Tipe Item'),
					'KATEGORI_ITEM'	=> $base->getLang('Kategori Item'),
					'VENDOR_ITEM'	=> $base->getLang('Vendor'),
					'VENDORPROD_ITEM'	=> $base->getLang('Vendor Produk'),
					'ITEM_NAME'	=> $base->getLang('Nama Item'),
					'ITEM_CODE'	=> $base->getLang('Kode Item'),
					'ITEM_ALIAS' => $base->getLang('Alias'),
					'ITEM_SERIALNUM' => $base->getLang('Nomor Seri'),
					'ITEM_DESCRIPTION' => $base->getLang('Deskripsi'),
					'STDPACK' => $base->getLang('Pack Standart'),
					'STDPACK_PRICE' => $base->getLang('Harga Pack Standart'),
					'SMALLPACK' => $base->getLang('Pack Kecil'),
					'SMALLPACK_PRICE' => $base->getLang('Harga Pack Kecil'),
					'SMALLTO_STD' => $base->getLang('Kecil ke Standart'),
					'MIN_ORDER' => $base->getLang('Minimum Order'),
					'REORDER' => $base->getLang('ReOrder'),
					'LAST_PRICE' => $base->getLang('Harga Terakhir'),
					'IS_ASSY' => $base->getLang('Assy'),
					'IS_VALID' => $base->getLang('Valid'),
					'VITNAME' => $this->P['itname'],
					'VITEM_CODE' => $this->P['item_code'],
					'VITEM_ALIAS' => $this->P['item_alias'],
					'VITEM_SERIALNUM' => $this->P['item_serialnum'],					
					'VITEM_DESCRIPTION' => $this->P['item_detail'],
					'VSTDPACK' => $this->P['stdpack'],
					'VSTDPACK_PRICE' => $this->P['stdpack_price'],
					'VSMALLPACK' => $this->P['smallpack'],
					'VSMALLPACK_PRICE' => $this->P['smallpack_price'],
					'VSMALLTO_STD' => $this->P['smallto_std'],
					'VMIN_ORDER' => $this->P['min_order'],
					'VREORDER' => $this->P['reorder'],
					'VLAST_PRICE' => $this->P['last_price']
					));
		if ($this->page_msg != "")
		{
			$tpl->assign('PESAN', '<div align="center"><FONT COLOR="#CC0000">'.$this->page_msg).'</FONT></div>';
		}
		else
		{
			$tpl->assign('PESAN', '');
		}
		$tpl->assign('SUBMIT', $base->getLang('Tambah Item'));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pharmacy_act_additem($base)/*{{{*/
	{
		//check
		if (!$this->P['submit'])
		{			
			$this->sub_pharmacy_additem($base);
			return;
		}
		//check unique
		$sql = "SELECT itemid FROM item WHERE item_code='{$this->P['item_code']}'";
		$s = $base->dbGetOne($sql);
		if ($s) //sudah ada kode yg sama
		{
			$this->page_msg = $base->getLang('Kode item sudah ada');
			$this->P['item_code']='';
			$this->sub_pharmacy_additem($base);
			return;
		}
		$sql = "SELECT a.*,b.* FROM item_category a,item_type b WHERE a.icid=".$this->get_var('icid')." AND a.itid=b.itid";
		$cat_rs = $base->dbquery($sql);
		$sql = "SELECT a.*,b.* FROM medical_firm_prod a,medical_firm b WHERE a.mfpid=".$this->get_var('mfpid')." AND a.mfid=b.mfid";
		$firm_rs = $base->dbquery($sql);
		//insert
		$record['itid']	=	$cat_rs->fields['itid'];
		$record['mfid']	=	$firm_rs->fields['mfid'];
		$record['item_code']	=	$this->P['item_code'];
		$record['item_name']	=	$this->P['itname'];
		$record['item_alias']	=	$this->P['item_alias'];
		$record['item_serialnum']	=	$this->P['item_serialnum'];
		$record['item_description']	=	$this->P['item_detail'];
		$record['stdpack']	=	$this->P['stdpack'];
		$record['stdpack_price']	=	$this->P['stdpack_price'];
		$record['small_to_std']	=	$this->P['smallto_std'];
		$record['min_order']	=	$this->P['min_order'];
		$record['reorder_point']	=	$this->P['reorder'];
		$record['last_price']	=	$this->P['last_price'];
		$record['smallpack']	=	$this->P['smallpack'];
		$record['smallpack_price']	=	$this->P['smallpack_price'];
		$record['is_assy']	=	$this->P['is_assy'];
		$record['is_valid']	=	$this->P['is_valid'];
		$record['modify_id']	=	$_SESSION['userdata']->pid;
		$record['create_id']	=	$_SESSION['userdata']->pid;
		$record['mfpid']	=	$this->P['mfpid'];
		$record['icid']	=	$this->P['icid'];
		
		$sql = "SELECT * FROM item WHERE itemid= -1";
		$rs = $base->dbquery($sql);
		$sql = $base->db->getInsertSQL($rs,$record);
		$rs = $base->dbquery($sql);
		//utk pesan
		$sql = "SELECT * FROM medical_firm WHERE mfid=".$this->get_var('mfid')." ";
		$firm_rs = $base->dbquery($sql);
		$kt='Tambah 1 ITEM pada Kategori '.$cat_rs->fields['catname'].' Vendor '.$firm_rs->fields['firm_name'];
		//refresing add item
		$this->P['itname'] = '';
		$this->P['item_code'] = '';
		$this->P['item_alias'] = '';
		$this->P['item_serialnum'] = '';					
		$this->P['item_detail'] = '';
		$this->P['stdpack'] = '';
		$this->P['stdpack_price'] = '';
		$this->P['smallpack'] = '';
		$this->P['smallpack_price'] = '';
		$this->P['smallto_std'] = '';
		$this->P['min_order'] = '';
		$this->P['reorder'] = '';
		$this->P['last_price'] = '';
		$this->P['icid'] = '';
		$this->P['mfid'] = '';
		$this->P['itid'] = '';
		$this->P['mfpid'] = '';
		
		$this->page_msg = $base->getLang($kt);
		$this->sub_pharmacy_additem($base);
	}/*}}}*/

	function sub_pharmacy_item_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_item_detail.html');		
		$tpl->assign(array(					
					'ITEM'	=> $base->getLang('Item Detail'),
					'TIPE_ITEM'	=> $base->getLang('Tipe Item'),
					'KATEGORI_ITEM'	=> $base->getLang('Kategori Item'),
					'VENDOR_ITEM'	=> $base->getLang('Vendor Item'),
					'VENDORPROD_ITEM'	=> $base->getLang('Vendor Produk'),
					'ITEM_NAME'	=> $base->getLang('Nama Item'),
					'ITEM_CODE'	=> $base->getLang('Kode Item'),
					'ITEM_ALIAS' => $base->getLang('Alias'),
					'ITEM_SERIALNUM' => $base->getLang('Nomor Seri'),
					'ITEM_DESCRIPTION' => $base->getLang('Deskripsi'),
					'STDPACK' => $base->getLang('Pack Standart'),
					'STDPACK_PRICE' => $base->getLang('Harga Pack Standart'),
					'SMALLPACK' => $base->getLang('Pack Kecil'),
					'SMALLPACK_PRICE' => $base->getLang('Harga Pack Kecil'),
					'SMALLTO_STD' => $base->getLang('Kecil ke Standart'),
					'MIN_ORDER' => $base->getLang('Minimum Order'),
					'REORDER' => $base->getLang('ReOrder'),
					'LAST_PRICE' => $base->getLang('Harga Terakhir'),
					'IS_ASSY' => $base->getLang('Assy'),
					'IS_VALID' => $base->getLang('Valid'),
					'ITEMID' => $this->Q['itemid'],
					'KEMBALI' => $base->getLang('Kembali'),
					'ITID' => $this->Q['itid'],
					'GPID' => $this->Q['gpid']
					));
		if ($this->page_msg != "")
		{
			$tpl->assign('PESAN', $this->page_msg);
		}
		else
		{
			$tpl->assign('PESAN', '');
		}				
		$sql="SELECT a.*,b.itname FROM item a,item_type b WHERE a.itemid={$this->Q['itemid']} AND a.itid=b.itid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$sql = "SELECT catname,icid,itid FROM item_category ORDER BY icid";		
			$ic_rs = $base->dbquery($sql);
			$sql = "SELECT firm_name,mfid FROM medical_firm ORDER BY mfid";
			$mf_rs = $base->dbquery($sql);
			$sql = "SELECT itname,itid FROM item_type ORDER BY itid";
			$vn_rs = $base->dbquery($sql);
			$sql = "SELECT prodname,mfpid,mfid FROM medical_firm_prod ORDER BY mfpid";
			$vp_rs = $base->dbquery($sql);
			$i=0;
			while (!$ic_rs->EOF)
			{
				if ($i>0) $arr_icid.=",";
				$arr_icid .= 'Array('.$ic_rs->fields['itid'].',\''.$ic_rs->fields['catname'].'\','.$ic_rs->fields['icid'].')';
				$ic_rs->MoveNext();
				$i++;
			}
			$ic_rs->MoveFirst();
			$i=0;
			while (!$vp_rs->EOF)
			{
				if ($i>0) $arr_mfpid.=",";
				$arr_mfpid .= 'Array('.$vp_rs->fields['mfid'].',\''.$vp_rs->fields['prodname'].'\','.$vp_rs->fields['mfpid'].')';
				$vp_rs->MoveNext();
				$i++;
			}
			$vp_rs->MoveFirst();
			$tpl->assign(array(					
					'ARR_ICID'	=>	$arr_icid,
					'ARR_MFPID'	=>	$arr_mfpid,
					'VKATEGORI_ITEM'	=>	$ic_rs->getMenu2('icid',$rs->fields['icid'],false,false,0, 'class="textbox" onchange="rubah_type(this);"'),					
					'VTIPEITEM' => $vn_rs->getMenu2('itid',$rs->fields['itid'],true,false,0, 'id="itid" class="textbox" onchange="ganti_kategori();"'),
					'VVENDOR'	=>	$mf_rs->getMenu2('mfid',$rs->fields['mfid'],true,false,0, 'class="textbox" onchange="ganti_vendorprod();"'),
					'VVENDOR_PROD'	=>	$vp_rs->getMenu2('mfpid',$rs->fields['mpfid'],false,false,0, 'class="textbox"'),
					'VITNAME' => $rs->fields['item_name'],
					'VITEM_CODE' => $rs->fields['item_code'],
					'VITEM_ALIAS' => $rs->fields['item_alias'],
					'VITEM_SERIALNUM' => $rs->fields['item_serialnum'],					
					'VITEM_DESCRIPTION' => $rs->fields['item_description'],
					'VSTDPACK' => $rs->fields['stdpack'],
					'VSTDPACK_PRICE' => $rs->fields['stdpack_price'],
					'VSMALLPACK' => $rs->fields['smallpack'],
					'VSMALLPACK_PRICE' => $rs->fields['smallpack_price'],
					'VSMALLTO_STD' => $rs->fields['small_to_std'],
					'VMIN_ORDER' => $rs->fields['min_order'],
					'VREORDER' => $rs->fields['reorder_point'],
					'VLAST_PRICE' => $rs->fields['last_price']
					));
			//IS ASSAY ?
			if ($rs->fields['is_assy']=='t') 
			{
				$tpl->assign(array(
						'PILIH_AT' => ' CHECKED',
						'PILIH_AF' => '',
							));
			}
			else
			{
				$tpl->assign(array(
						'PILIH_AT' => '',
						'PILIH_AF' => ' CHECKED',
							));
			}
			//IS VALID ?
			if ($rs->fields['is_valid']=='t') 
			{
				$tpl->assign(array(
						'PILIH_VT' => ' CHECKED',
						'PILIH_VF' => '',
							));
			}
			else
			{
				$tpl->assign(array(
						'PILIH_VT' => '',
						'PILIH_VF' => ' CHECKED',
							));
			}
		}
				
		$tpl->assign('SUBMIT', $base->getLang('Update Item'));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pharmacy_act_item_detail($base)/*{{{*/
	{
		//check
		if ((!$this->P['itname']) || (!$this->P['item_code']))
		{
			$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
			$this->sub_pharmacy_edititem($base);
			return;
		}
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);		
		$gpid = @intval($this->Q['gpid']);
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		$itemid = @intval($this->Q['itemid']);
		if (!$itemid) $itemid=@intval($this->P['itemid']);
		$sql = "SELECT a.*,b.* FROM item_category a,item_type b WHERE a.icid=".$this->get_var('icid')." AND a.itid=b.itid";
		$cat_rs = $base->dbquery($sql);
		$sql = "SELECT a.*,b.* FROM medical_firm_prod a,medical_firm b WHERE a.mfpid=".$this->get_var('mfpid')." AND a.mfid=b.mfid";
		$firm_rs = $base->dbquery($sql);
		//update
		$record['itid']	=	$cat_rs->fields['itid'];
		$record['mfid']	=	$firm_rs->fields['mfid'];
		$record['item_code']	=	$this->P['item_code'];
		$record['item_name']	=	$this->P['itname'];
		$record['item_alias']	=	$this->P['item_alias'];
		$record['item_serialnum']	=	$this->P['item_serialnum'];
		$record['item_description']	=	$this->P['item_detail'];
		$record['stdpack']	=	$this->P['stdpack'];
		$record['stdpack_price']	=	$this->P['stdpack_price'];
		$record['small_to_std']	=	$this->P['smallto_std'];
		$record['min_order']	=	$this->P['min_order'];
		$record['reorder_point']	=	$this->P['reorder'];
		$record['last_price']	=	$this->P['last_price'];
		$record['smallpack']	=	$this->P['smallpack'];
		$record['smallpack_price']	=	$this->P['smallpack_price'];
		$record['is_assy']	=	$this->P['is_assy'];
		$record['is_valid']	=	$this->P['is_valid'];
		$record['modify_id']	=	$_SESSION['userdata']->pid;
		$record['modify_time']	=	date("Y-m-d H:i:s");
		$record['mfpid']	=	$this->P['mfpid'];
		$record['icid']	=	$this->P['icid'];
		
		$sql = "SELECT * FROM item WHERE itemid=$itemid";
		$rs = $base->dbquery($sql);
		$sql = $base->db->getUpdateSQL($rs,$record);
		$rs = $base->dbquery($sql);
		
		die("<script language='javascript'>window.location.replace('?mod=pharmacy_list&itid={$itid}&gpid={$gpid}')</script>");
	}/*}}}*/

	function sub_pharmacy_adjustment($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_adjust.html');
		
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);
		$gpid = @intval($this->Q['gpid']);
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		$itemid = @intval($this->Q['itemid']);
		if (!$itemid) $itid=@intval($this->P['itemid']);
		($itid==1) ? ($jdl="Medical Adjustment") : ($jdl="Non-Medical Adjustment");
		$tpl->assign(array(
					'PHARMACY_ADJUST'  => $base->getLang($jdl),
					'KD_ITEM'  => $base->getLang('Kode Item'),
					'NM_ITEM'  => $base->getLang('Nama Item'),					
					'JML_SKR'  => $base->getLang('Jumlah Sekarang'),
					'GUDANG'  => $base->getLang('Lokasi Gudang'),
					'JML_BARU'  => $base->getLang('Jumlah Baru'),
					'ADJUST'  => $base->getLang('Adjustment'),					
					'BATAL'  => $base->getLang('Batal'),
					'ITEMID'  => $itemid,
					'ITID'  => $itid,
					'GPID'  => $gpid,
					'SID'  => SID
					));
		//sql
		$sql = "SELECT a.item_code,a.item_name,(SELECT d.item_count FROM item_stock d WHERE d.itemid=a.itemid) AS jml_skr,(SELECT b.gplocation FROM gudang b WHERE b.gpid='$gpid') AS lokasi FROM item a,item_stock c WHERE a.itemid='$itemid'";		
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			if (!$rs->fields['jml_skr']) $rs->fields['jml_skr']='0';
			if (!$rs->fields['lokasi']) $rs->fields['lokasi']='-';
			$tpl->assign(array(
					'VKD_ITEM'  => $rs->fields['item_code'],
					'VNM_ITEM'  => $rs->fields['item_name'],					
					'VJML_SKR'  => $rs->fields['jml_skr'],
					'VGUDANG'  => $rs->fields['lokasi']					
					));
		}
		$tpl->assign('VJUMLAH_BARU',$this->P['jml_baru']);
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pharmacy_act_adjustment($base)/*{{{*/
	{
		//check input
		if (!$this->P['jml_baru'])
		{
			$this->sub_pharmacy_adjustment($base);
			return;
		}
		$itemid = @intval($this->Q['itemid']);
		if (!$itemid) $itid=@intval($this->P['itemid']);
		$gpid = @intval($this->Q['gpid']);
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		//check stock item
		$sql = "SELECT * FROM item_stock WHERE itemid='$itemid' AND gpid='$gpid'";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF) //Sudah Ada Item-NYA
		{
			//Update
			$sql = "UPDATE item_stock SET item_count={$this->P['jml_baru']} WHERE itemid=$itemid AND gpid=$gpid";			
			$rs = $base->dbquery($sql);
		}
		else //Belum Ada Item di Stock
		{
			//Insert
			$sql = "INSERT INTO item_stock(gpid,itemid,item_count) VALUES($gpid,$itemid,{$this->P['jml_baru']})";
			$rs = $base->dbquery($sql);
		}
		
		$this->sub_pharmacy_list($base);
	}/*}}}*/

	function sub_pharmacy_search_item($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_search_item.html');
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);
		if (!$itid) $itid=1;
		$gpid = @intval($this->Q['gpid']);
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		if (!$gpid) $gpid=0;		
		$sql = "SELECT gplocation,gpid FROM gudang ORDER BY gpid";
		$gdg_rs = $base->dbquery($sql);		
		$sql = "SELECT catname,icid,itid FROM item_category ORDER BY icid";		
			$ic_rs = $base->dbquery($sql);
			$sql = "SELECT firm_name,mfid FROM medical_firm ORDER BY mfid";
			$mf_rs = $base->dbquery($sql);
			$sql = "SELECT itname,itid FROM item_type ORDER BY itid";
			$vn_rs = $base->dbquery($sql);
			$sql = "SELECT prodname,mfpid,mfid FROM medical_firm_prod ORDER BY mfpid";
			$vp_rs = $base->dbquery($sql);
			$i=0;
			while (!$ic_rs->EOF)
			{
				if ($i>0) $arr_icid.=",";
				$arr_icid .= 'Array('.$ic_rs->fields['itid'].',\''.$ic_rs->fields['catname'].'\','.$ic_rs->fields['icid'].')';
				$ic_rs->MoveNext();
				$i++;
			}
			$ic_rs->MoveFirst();
			$i=0;
			while (!$vp_rs->EOF)
			{
				if ($i>0) $arr_mfpid.=",";
				$arr_mfpid .= 'Array('.$vp_rs->fields['mfid'].',\''.$vp_rs->fields['prodname'].'\','.$vp_rs->fields['mfpid'].')';
				$vp_rs->MoveNext();
				$i++;
			}
			$vp_rs->MoveFirst();
			$tpl->assign(array(					
					'ARR_ICID'	=>	$arr_icid,
					'ARR_MFPID'	=>	$arr_mfpid,		
					'VKATEGORI_ITEM'	=>	$ic_rs->getMenu2('icid',$this->get_var('icid'),true,false,0, 'class="textbox"'),
					'VVENDOR'	=>	$mf_rs->getMenu2('mfid',$this->get_var('mfid'),true,false,0, 'class="textbox" onchange="ganti_vendorprod();"'),
					'VVENDOR_PROD'	=>	$vp_rs->getMenu2('mfpid',$this->get_var('mfpid'),true,false,0, 'class="textbox"'),
					'TIPEITEM'	=>	$vn_rs->getMenu2('itid',$this->get_var('itid'),true,false,0, 'class="textbox" onchange="ganti_kategori();"'),
					'GUDANG'	=>	$gdg_rs->getMenu2('gpid',$this->get_var('gpid'),true,false,0, 'class="textbox"'),
					'TITLE'  => $base->getLang('Cari Item'),
					'KODE'  => $base->getLang('Kode Item'),
					'NM_ITEM'  => $base->getLang('Nama Item'),					
					'TIPE_ITEM'  => $base->getLang('Tipe Item'),
					'KATEGORI_ITEM'	=> $base->getLang('Kategori Item'),
					'VENDOR_ITEM'	=> $base->getLang('Vendor Item'),
					'VENDORPROD_ITEM'	=> $base->getLang('Vendor Produk'),
					'LOKASI'  => $base->getLang('Lokasi'),
					'SEMUA_GDG'  => $base->getLang('Semua'),
					'CARI'  => $base->getLang('Cari'),
					'VKEY_KD_ITEM'  => $this->Q['key_kd_item'],
					'VKEY_NM_ITEM'  => $this->Q['key_nm_item']
					));		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pharmacy_act_searchitem($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('pharmacy_act_searchitem.html');
		$tpl->defineDynamicBlock('row');				
		$gpid = @intval($this->Q['gpid']);
		$itid=$this->get_var('itid');
		$icid=$this->get_var('icid');
		$mfid=$this->get_var('mfid');
		$mfpid=$this->get_var('mfpid');
		if (!$gpid) $gpid=@intval($this->P['gpid']);
		$jdl="Hasil Pencarian Inventory Item";
		
		$this->Q['key_kd_item']=strtolower($this->Q['key_kd_item']);
		$this->Q['key_nm_item']=strtolower($this->Q['key_nm_item']);
		
		//check key yg digunakan
		if ($itid) $key="WHERE d.itid=$itid";
		if ($icid) 
		{
			$key.=($key!="")?" AND d.icid=$icid":"WHERE d.icid=$icid";
		}
		if ($mfid)
		{
			$key.=($key!="")?" AND d.mfid=$mfid":"WHERE d.mfid=$mfid";
		}
		if ($mfpid)
		{
			$key.=($key!="")?" AND d.mfpid=$mfpid":"WHERE d.mfpid=$mfpid";
		}
		if ($this->Q['key_kd_item'])
		{
			$key.=($key!="")?" AND LOWER(d.item_code) LIKE '%{$this->Q['key_kd_item']}%'":"WHERE LOWER(d.item_code) LIKE '%{$this->Q['key_kd_item']}%'";
			$this->Q['key_nm_item'] = '';
		}
		else
		{
			if($this->Q['key_nm_item'])
			{
				$key.=($key!="")?" AND LOWER(d.item_name) LIKE '%{$this->Q['key_nm_item']}%'":"WHERE LOWER(d.item_name) LIKE '%{$this->Q['key_nm_item']}%'";
			}
		}
		
		$tpl->assign(array(
					'LIST'  => $base->getLang($jdl),
					'TIPE_ITEM'  => $base->getLang('Tipe Item'),
					'GUDANG'  => $base->getLang('Gudang'),
					'SEMUA_GDG'  => $base->getLang('Semua'),					
					'LIHAT'  => $base->getLang('Lihat'),
					'KODE'  => $base->getLang('Kode'),
					'NM_ITEM'  => $base->getLang('Nama Item'),
					'TERSEDIA'  => $base->getLang('Tersedia'),
					'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
					'UNIT'  => $base->getLang('Unit'),
					'LOKASI'  => $base->getLang('Lokasi')					
					));		
		if ($gpid != 0) //per gudang
		{
			$sql = "SELECT 
								c.gpid,d.itemid,c.isid,c.item_count,d.item_code,d.item_name,d.stdpack,
								(SELECT b.gplocation FROM gudang b WHERE b.gpid=c.gpid) AS gplocation 
							FROM item d LEFT JOIN item_stock c ON (c.itemid=d.itemid AND c.gpid='$gpid') 
							".$key." ORDER BY d.item_name";
		}
		else //semua gudang
		{
			$sql = "SELECT
								c.gpid,d.itemid,c.isid,
								(SELECT SUM(z.item_count) FROM item_stock z WHERE z.itemid=d.itemid) as item_count,
								d.item_code,d.item_name,d.stdpack,
								'All' AS gplocation 
							FROM item d LEFT JOIN item_stock c ON c.itemid=d.itemid 
							".$key." ORDER BY d.item_name";
		}
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}		
		if (count($links)>15)	$tpl->assign('PREVNEXT',$l);
		else $tpl->assign('PREVNEXT','');

		if ($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('KET','<FONT COLOR="#CC0000"><i>Data Tidak ditemukan !</i></FONT>');
		}
		else $tpl->assign('KET','');
		while (!$rs->EOF)
		{			
			if (!$rs->fields['gplocation'])
			{
				($rs->fields['gplocation']="none");
			}
			if (!$rs->fields['item_count'])
			{
				($rs->fields['item_count']="0");
			}
			if (!$rs->fields['stdpack'])
			{
				($rs->fields['stdpack']="-");
			}
			$tpl->assignDynamic('row',array(
					'CODE'    => $rs->fields['item_code'],
					'NAME'    => "<a href='?mod=pharmacy_item_detail&itemid={$rs->fields['itemid']}&itid={$itid}&gpid={$gpid}'>{$rs->fields['item_name']}</a>",
					'ONHAND'  => '&nbsp;' . $rs->fields['item_count'],
					'ONORDER' => '?',
					'UNIT'    => '&nbsp;' . $rs->fields['stdpack'],
					'LOCATION'=> '&nbsp;' . $rs->fields['gplocation'],
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	/*-----------------Pharmacy Order-----------------------*/
	function sub_pharmacy_order($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_order.html');
		//static assign
		$tpl->assign(array(
					'LIST'	=>	$base->getLang('O R D E R&nbsp;&nbsp;&nbsp;I T E M'),
					'SID'	=>	SID
					));
		
		if ($this->Q['new'])
		{			
			$url1 = 'pharmacy_order_new&';
			$url2 = 'pharmacy_order_search&ipoid=';
		}
		elseif($this->Q['ipoid'])
		{
			$url1 = "pharmacy_order_list&ipoid={$this->Q['ipoid']}";
			$url2 = "pharmacy_order_search&ipoid={$this->Q['ipoid']}";
		}
		else
		{
			$url1 = 'pharmacy_order_left&';
			$url2 = 'pharmacy_order_search&';
		}
		$tpl->assign(array(
					'URL_KIRI' => $url1,
					'URL_KANAN' => $url2
					));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pharmacy_order_left($base)/*{{{*/
	{
		$dt = new DateParse();
		$tpl = $base->_get_tpl('order_left.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(					
				'LIST'  => $base->getLang('Order List'),
				'ORDER_LIST_BARU'  => $base->getLang('Order List Baru'),
				'NO_ORDER'  => $base->getLang('Nomor Order'),
				'TGL_ORDER'  => $base->getLang('Tanggal'),
				'WKT_ORDER'  => $base->getLang('Waktu'),
				'CREATED_BY'  => $base->getLang('Oleh'),
				'SID'	=>	SID
				));
		//sql
		$sql = "SELECT a.*,b.login_name FROM inventory_po a,web_users b WHERE (a.is_processed='f' AND a.create_id=b.login_id) ORDER BY a.ipoid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('IF_EMPTY', $base->getLang('Empty at The Moment'));
			$tpl->assign('row','');
		}
		else
		{
			$tpl->assign('IF_EMPTY','');
		}
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VNO_OP'	=>	$rs->fields['vcode'],
						'VIPOID'	=>	$rs->fields['ipoid'],
						'VTGL_ORDER'	=>	$dt->dbtstamp2string($rs->fields['po_date']),
						'VWKT_ORDER'	=>	substr($rs->fields['po_date'],11,5),
						'VCREATED_BY'	=>	$rs->fields['login_name']
						));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pharmacy_order_new($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('order_new.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(					
				'LIST'  => $base->getLang('Order List'),
				'TGL_ORDER'  => $base->getLang('Tanggal'),
				'VTGL_ORDER'  => date("j F Y"),
				'VENDOR'  => $base->getLang('Vendor'),
				'SIMPAN'  => $base->getLang('Simpan'),
				'BATAL'  => $base->getLang('Batal')
				));
		$vid = @intval($this->Q['vid']);
		if (!$vid) $vid = @intval($this->P['vid']);
		//sql
		$sql = "SELECT vid,vname FROM vendor ORDER BY vname";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{
			if ($vid==$rs->fields['vid'])
			{
				$tpl->assignDynamic('row',array(
						'PILIH'	=>	" SELECTED",
						'VVID'	=>	$rs->fields['vid'],
						'NM_VENDOR'	=>	$rs->fields['vname']
						));
			}
			else
			{
				$tpl->assignDynamic('row',array(
						'PILIH'	=>	'',
						'VVID'	=>	$rs->fields['vid'],
						'NM_VENDOR'	=>	$rs->fields['vname']
						));
			}
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pharmacy_act_ordernew($base)/*{{{*/
	{
		//INSERT
		$sql = "INSERT INTO inventory_po(vid,create_id) VALUES({$this->P['vid']},{$_SESSION['userdata']->login_id})";
		$rs = $base->dbquery($sql);
		$sql = "SELECT MAX(ipoid) FROM inventory_po";
		$rs = $base->dbquery($sql);
		$ipoid = $rs->fields['max'];
		//update no order		
		$vcode = "POID".$ipoid;
		$sql = "UPDATE inventory_po SET vcode='{$vcode}' WHERE ipoid={$ipoid}";
		$rs = $base->dbquery($sql);
		die("<script language='javascript'>window.location.replace('?mod=pharmacy_order&ipoid={$ipoid}')</script>");
	}/*}}}*/
	
	function sub_pharmacy_order_right($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('order_right.html');
		$tpl->defineDynamicBlock(array('row1'));
		$tpl->assign(array(					
					'LIST'  => $base->getLang('Search Item'),
					'KODE'  => $base->getLang('Kode Item'),
					'NM_ITEM'  => $base->getLang('Nama Item'),					
					'TIPE_ITEM'  => $base->getLang('Tipe Item'),
					'TAMPIL'  => $base->getLang('Tampilkan'),
					'VKEY_KD_ITEM'  => $this->Q['key_kd_item'],
					'VKEY_NM_ITEM'  => $this->Q['key_nm_item'],
					'VIPOID'  => $this->Q['ipoid']
					));
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);
		if (!$itid) $itid=1;
		//Tipe Item
		$sql = "SELECT itid,itname FROM item_type ORDER BY itid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)
		{
			if ($itid==$rs->fields['itid'])
			{
				$tpl->assignDynamic('row1',array(
						'PILIH1'	=>	" SELECTED",
						'VITID'	=>	$rs->fields['itid'],
						'NM_TIPEITEM'	=>	$rs->fields['itname']
						));
			}
			else
			{
				$tpl->assignDynamic('row1',array(
						'PILIH1'	=>	'',
						'VITID'	=>	$rs->fields['itid'],
						'NM_TIPEITEM'	=>	$rs->fields['itname']
						));				
			}			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_pharmacy_act_searchorder($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('act_searchorder.html');
		$tpl->defineDynamicBlock('row');
		$itid = @intval($this->Q['itid']);
		if (!$itid) $itid=@intval($this->P['itid']);		
		($itid==1) ? ($jdl="Hasil Pencarian Pharmacy Item") : ($jdl="Hasil Pencarian Non-Pharmacy Item");
		
		$this->Q['key_kd_item']=strtolower($this->Q['key_kd_item']);
		$this->Q['key_nm_item']=strtolower($this->Q['key_nm_item']);
		//check key yg digunakan
		if ($this->Q['key_kd_item'])
		{
			$key = " AND LOWER(item_code) LIKE '%{$this->Q['key_kd_item']}%'";
			$this->Q['key_nm_item'] = '';
		}
		else
		{
			if($this->Q['key_nm_item'])
			{
				$key = " AND LOWER(item_name) LIKE '%{$this->Q['key_nm_item']}%'";
			}
			else
			{
				$key = '';
			}
		}
		//static assign
		$tpl->assign(array(
					'LIST'  => $base->getLang($jdl),
					'KODE'  => $base->getLang('Kode'),
					'NM_ITEM'  => $base->getLang('Nama Item'),
					'PCS'	=>	$base->getLang('Pack Standart'),
					'PRICE'	=>	$base->getLang('Harga Item'),
					'VIPOID'	=> $this->Q['ipoid']
					));		
		$sql = "SELECT 
							itemid,itid,item_code,item_name,stdpack_price,stdpack 
						FROM item WHERE (itid={$itid}".$key.") ORDER BY itemid";
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row'	=> '',
						'ADD_TO_ORDER_LIST' => '',
						'UN_CHECKED' => ''
						));
		}
		else
		{
			if ($this->Q['ipoid'])
			{
				$tpl->assign(array(
							'VJMLORDER'	=> "<input type=\"text\" class=\"textbox\" name=\"jml_order{VID_ITEM}\" value=\"{VJML_ORDER}\" size=\"10\" maxlength=\"10\">",
							'VHARGA'	=>	"<input type=\"text\" name=\"price{VID_ITEM}\"  class=\"textbox\" value=\"{VPRICE}\" size=\"10\" maxlength=\"10\"></div>",
							'ADD_TO_ORDER_LIST'	=>	"<input type=\"submit\" name=\"tambah\" class=\"buttons\" value=\"".$base->getLang('Masuk-Kan Ke Order List')."\">",
							'UN_CHECKED' => "<input type=\"button\" name=\"unchecked\" class=\"buttons\" value=\"[ ]\" onclick=\"return un_checked_box()\">"
							));
			}
			else
			{
				$tpl->assign(array(
							'VJMLORDER'	=> '{VPACK_STD}',
							'VHARGA'	=>	'{VPRICE}',
							'ADD_TO_ORDER_LIST'	=>	'',
							'UN_CHECKED' => ''
							));
			}
			$tpl->assign('VMIN',$rs->fields['itemid']);
		}
		$max=1;
		while (!$rs->EOF)
		{		
			if ($this->Q['ipoid'])
			{
				$tpl->assignDynamic('row',array(
							'CHECK'	=>	"<input type=\"checkbox\" name=\"id_item".$rs->fields['itemid']."\" value=\"TRUE\">",
							'VJMLORDER'	=> "<input type=\"text\" class=\"textbox\" name=\"jml_order".$rs->fields['itemid']."\" value=\"".$this->Q['jml_order']."\" size=\"10\" maxlength=\"10\">",
							'VHARGA'	=>	"<input type=\"text\"  class=\"textbox\" name=\"price".$rs->fields['itemid']."\" value=\"".$rs->fields['stdpack_price']."\" size=\"10\" maxlength=\"10\"></div>",
							'ADD_TO_ORDER_LIST'	=>	"<input type=\"submit\" name=\"tambah\" class=\"buttons\" value=\"".$base->getLang('Masuk-Kan Ke Order List')."\">"
							));
			}
			else
			{
				$tpl->assignDynamic('row',array(
							'VJMLORDER'	=> $rs->fields['stdpack'],
							'VHARGA'	=>	$rs->fields['stdpack_price'],
							'ADD_TO_ORDER_LIST'	=>	'',
							'CHECK'	=>	''));
			}
			$tpl->assignDynamic('row',array(					
					'VID_ITEM'    => $rs->fields['itemid'],
					'CODE'    => $rs->fields['item_code'],
					'NAME'    => $rs->fields['item_name']
					));
			$tpl->assign('VMAX',$rs->fields['itemid']);
			$tpl->parseConcatDynamic('row');
			$max++;
			$rs->moveNext();
		}
		$tpl->assign('MAX',intval($max*3));
		
		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_pharmacy_order_list($base)/*{{{*/
	{
		$dt = new DateParse();
		$tpl = $base->_get_tpl('order_list.html');
		$tpl->defineDynamicBlock('row');
		
		$ipoid = @intval($this->Q['ipoid']);
		if (!$ipoid) $ipoid = @intval($this->P['ipoid']);
		$tpl->assign(array(					
					'TGL_ORDER'  => $base->getLang('Tanggal Order'),
					'ID_ITEM'  => $base->getLang('Fungsi'),
					'KODE'  => $base->getLang('Kode Item'),
					'NM_ITEM'  => $base->getLang('Nama Item'),
					'PCS'  => $base->getLang('Pcs.'),					
					'CANCEL' => $base->getLang('Batal'),
					'VIPOID' => $ipoid,
					'SID' => SID
					));		
		//sql date
		$sql = "SELECT po_date,vcode FROM inventory_po WHERE ipoid={$ipoid}";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
					'VTGL_ORDER'	=>	$dt->dbtstamp2string($rs->fields['po_date']),
					'LIST'	=>	"No Order: ".$rs->fields['vcode']
					));
		//sql list order
		$sql = "SELECT a.*,b.item_code,b.item_name FROM inventory_po_item a,item b WHERE (a.ipoid={$ipoid} AND a.itemid=b.itemid)";		
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'IF_EMPTY'	=>	$base->getLang('Empty at The Moment'),
						'TOMBOL'	=>	"<input type=\"button\" name=\"kembali\" class=\"buttons\" value=\"".$base->getLang('Kembali')."\" onClick=\"parent.location='?mod=pharmacy_order&".SID."'\">",
						'row'	=>	''
						));
		}
		else
		{
			$tpl->assign(array(
						'IF_EMPTY'	=>	'',
						'TOMBOL'	=>	"<input type=\"button\" name=\"kembali\" class=\"buttons\" value=\"".$base->getLang('Selesai')."\" onClick=\"window.location='?mod=pharmacy_order_done&ipoid=".$ipoid."&".SID."'\">",
						));			
		}		
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VIPOIID'	=>	$rs->fields['ipoiid'],
						'CODE'	=>	$rs->fields['item_code'],
						'NAME'	=>	$rs->fields['item_name'],						
						'VJML_ORDER'	=>	$rs->fields['item_count']
						));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
			
		$this->tpl = $tpl;
	}/*}}}*/	

	function sub_pharmacy_act_order_list($base)/*{{{*/
	{
		$ipoid = @intval($this->Q['ipoid']);
		if (!$ipoid) $ipoid = @intval($this->P['ipoid']);
		$min = @intval($this->Q['min']);
		if (!$min) $min = @intval($this->P['min']);
		$max = @intval($this->Q['max']);
		if (!$max) $max = @intval($this->P['max']);		
		//check po yg tlh ada
		$sql1 = "SELECT * FROM inventory_po_item WHERE ipoid={$ipoid}";
		$rs1 = $base->dbquery($sql1);
		if (!$rs1->EOF)
		{	
			//check item pd list order
			$sql2 = "SELECT * FROM item WHERE (itemid>={$min} AND itemid<={$max}) ORDER BY itemid";			
			$rs2 = $base->dbquery($sql2);
			while (!$rs2->EOF)
			{				
				if (($this->P['id_item'.$rs2->fields['itemid']])&&
						(@intval($this->P['jml_order'.$rs2->fields['itemid']]>0))&&
						(@intval($this->P['price'.$rs2->fields['itemid']])>0))
				{
					$jml_order = @intval($this->P['jml_order'.$rs2->fields['itemid']]);
					$price = @intval($this->P['price'.$rs2->fields['itemid']]);	
					//check item
					$sql = "SELECT * FROM inventory_po_item WHERE (itemid={$rs2->fields['itemid']} AND ipoid={$ipoid})";
					$rs_check = $base->dbquery($sql);
					if (!$rs_check->EOF)
					{
						$ipoiid = $rs_check->fields['ipoiid'];
						//update
						$sql_update = "UPDATE inventory_po_item SET item_count=(item_count+$jml_order),item_price=(item_price+$price) WHERE ipoiid={$ipoiid}";
						$rs_update = $base->dbquery($sql_update);
					}
					else
					{
						//insert
						$sql_insert = "INSERT INTO inventory_po_item(ipoid,itemid,item_count,item_price) VALUES({$ipoid},{$rs2->fields['itemid']},{$jml_order},{$price})";
						$rs_i = $base->dbquery($sql_insert);
					}			
				}				
				$rs2->movenext();
			}
		}
		else
		{
			//check item pd list order
			$sql = "SELECT * FROM item WHERE (itemid>={$min} AND itemid<={$max}) ORDER BY itemid";
			$rs = $base->dbquery($sql);
			while (!$rs->EOF)
			{					
				if (($this->P['id_item'.$rs->fields['itemid']])&&
						(@intval($this->P['jml_order'.$rs->fields['itemid']]>0))&&
						(@intval($this->P['price'.$rs->fields['itemid']])>0))
				{					 	
					//insert
				 	$jml_order = @intval($this->P['jml_order'.$rs->fields['itemid']]);
					$price = @intval($this->P['price'.$rs->fields['itemid']]);
					$sql_insert = "INSERT INTO inventory_po_item(ipoid,itemid,item_count,item_price) VALUES({$ipoid},{$rs->fields['itemid']},{$jml_order},{$price})";
					$rs_i = $base->dbquery($sql_insert);
				}
				$rs->movenext();
			}
		}

		$this->sub_pharmacy_order_list($base);
	}/*}}}*/

	function sub_pharmacy_order_dellist($base)/*{{{*/
	{
		//sql
		$sql = "DELETE FROM inventory_po_item WHERE ipoiid={$this->Q['ipoiid']}";
		$rs = $base->dbquery($sql);

		$this->sub_pharmacy_order_list($base);
	}/*}}}*/

	function sub_pharmacy_order_done($base)/*{{{*/
	{
		$dt = new DateParse();
		$tpl = $base->_get_tpl('pharmacy_done.html');
		$tpl->defineDynamicBlock('row');
		
		$ipoid = @intval($this->Q['ipoid']);
		if (!$ipoid) $ipoid = @intval($this->P['ipoid']);
		$tpl->assign(array(					
					'TANGGAL'  => $base->getLang('Tanggal Order'),
					'WAKTU'  => $base->getLang('Jam'),
					'NM_ITEM'  => $base->getLang('Nama Item'),
					'JML_PACK'  => $base->getLang('Jumlah'),
					'NO_ORDER'  => $base->getLang('Nomor Order'),
					'KEMBALI'	=>	$base->getLang('Kembali'),
					'CODE_ITEM'	=>	$base->getLang('Kode Item'),
					'VIPOID' => $ipoid,
					'SID' => SID
					));		
		//sql date
		$sql = "SELECT po_date FROM inventory_po WHERE ipoid={$ipoid}";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
					'VTANGGAL'	=>	$dt->dbtstamp2string($rs->fields['po_date']),
					'VWAKTU'	=>	substr($rs->fields['po_date'],11,5)
					));
		//sql list order
		$sql = "SELECT a.*,b.item_code,b.item_name,c.login_name,d.vcode FROM inventory_po_item a,item b,web_users c,inventory_po d WHERE (a.ipoid={$ipoid} AND a.itemid=b.itemid AND d.ipoid=a.ipoid AND d.create_id=c.login_id)";		
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign('IF_EMPTY', $base->getLang('Empty at The Moment'));
			$tpl->assign('row','');
		}
		else
		{
			$tpl->assign('VNO_ORDER',$rs->fields['vcode']);
			$tpl->assign('VOLEH',$rs->fields['login_name']);
		}
		$no=1;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'NO'	=>	$no,
						'VNM_ITEM'	=>	$rs->fields['item_name'],
						'VJML'	=>	$rs->fields['item_count'],
						'VCODE_ITEM'	=> $rs->fields['item_code']
						));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
			
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_fa ($base)/*{{{*/
  {
	  //if($this->S['userdata']->pid==1)
	  //$base->db->debug = true;
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=fixed_asset&cmd=add_fa&__submenu=3";
    //$tpl->assign('ONE','<div id="Content" style="margin-left: 1px; margin-top: 1px;">');$tpl->parseConcat();
    $key = strtolower($this->get_var('key'));
    $sql = "SELECT b.fatname--,format_facode(gfaid,a.fatid,original_startdate) as facode
	   ,a.gfacode_seq as facode,gfaname,age_month/12 AS myage,
			format_money(original_amount) AS orig_value,DATE(startdate) AS startdate,
      a.gfadesc,
			get_list_status('list_fa',gfastatus,'{$urladd}&gfastat='||gfastatus||'&gfaid='||gfaid||'&".MYSID."') as stat 
			FROM gl_fixed_asset a, fixed_asset_type b
      where a.fatid=b.fatid {OWHERE} ORDER BY stat,gfaname ";
   
		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_fa','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['gridHeader'] = "f[]=Category&f[]=Kode&f[]=Nama Asset&f[]=Taksiran Umur (thn)&f[]=Nilai Awal&f[]=Efektif Mulai&f[]=Deskripsi&f[]=Status";
    $ag->modval['list']['orderby'] = "f[stat]=y&f[fatname]=y";
    $ag->modval['list']['title'] = "List Fixed Asset";
		$ag->modval['list']['search_fields'] = "f[format_facode(gfaid,a.fatid,original_startdate)]=Kode&f[gfaname]=Nama Fixed Asset&f[startdate]=Periode (yyyy/mm/dd-yyyy/mm/dd)&f[b.fatname]=kategori&f[a.gfadesc]=Deskripsi";
		$ag->modval['list']['search_date_range'] = "f[startdate]=y";
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        <img src="images/mark5.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Write Off&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();

    //$tpl->assign('ONE','</div>');$tpl->parseConcat();
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_fa_new($base){
           // $base->db->debug = true;
        $is_excel   = $this->get_var('is_excel');
        $is_print   = $this->get_var('is_print');
        $key       = $this->get_var('key', '');
        $filter_id       = $this->get_var('filter_id', '');
        $tgl       = $this->get_var('tgl1', date('d-m-Y'));
        $dp = new dateparse;
        $tpl = $base->_get_tpl('daftar_aktiva_tetap.html');
       

        if ($is_excel == 1) 
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_infeksi_ppi.xls');
            $tpl = $base->_get_tpl('laporan_infeksi_ppi_prn.html');
            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS'    , $css);
            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        }

        
        $tpl->defineDynamicBlock('row'); 

        $addsql='';
        if($filter_id == 1){
        	$addsql .= " AND LOWER(format_facode_old(gfaid,a.fatid,original_startdate)) LIKE LOWER('%".$key."%')";
        }else if($filter_id == 2){
        	$addsql .= " AND LOWER(gfaname) LIKE LOWER('%".$key."%')";
        }else if($filter_id == 3){
        	$addsql .= "  AND DATE(startdate) = DATE('".$tgl."')";
        }else if($filter_id == 4){
        	$addsql .= "  AND LOWER(b.fatname) LIKE LOWER('%".$key."%')";
        }else if($filter_id == 4){
        	$addsql .= "  AND LOWER(a.gfadesc) LIKE LOWER('%".$key."%')";
        }

        $sql="SELECT b.fatname,format_facode_old(gfaid,a.fatid,original_startdate) as facode,gfaname,age_month/12 AS myage,
					format_money(original_amount) AS orig_value,DATE(startdate) AS startdate,
		      a.gfadesc,
					get_list_status('list_fa',gfastatus,'?mod=fixed_asset&cmd=add_fa&__submenu=3&gfastat='||gfastatus||'&gfaid='||gfaid||'&RSMASMITRA=tf21g90jk33h7qse1q5567kbq3') as stat 
					FROM gl_fixed_asset a, fixed_asset_type b
		      where a.fatid=b.fatid $addsql ORDER BY stat,gfaname";
                // echo "<pre>".$sql."</pre>";
        $rs=$base->dbQuery($sql);
        $no=1;
      	while (!$rs->EOF)
		{					
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no++,
				'VCATEGORY'			=>	$rs->fields['fatname'],
				'VKODE'				=> $rs->fields['facode'],
				'VNAMA'				=> $rs->fields['gfaname'],
				'VKODE'				=> $rs->fields['facode'],
				'VUMUR'				=> $rs->fields['myage'],
				'TGL_EFEKTIV'		=> $rs->fields['startdate'],
				'DESC'				=> $rs->fields['gfadesc'],
				'VACTION'			=> $rs->fields['stat'],
				'VTAKSIRAN'			=> $rs->fields['orig_value'],
			));	
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$sql_filter="SELECT 'Kode' AS desc , 1 AS id UNION All
					 SELECT 'Nama Fixed Asset' AS desc , 2 AS id UNION All
					 SELECT 'Periode (yyyy/mm/dd-yyyy/mm/dd)' AS desc , 3 AS id UNION All
					 SELECT 'kategori' AS desc , 4 AS id UNION All
					 SELECT 'Deskripsi' AS desc , 5 AS id";
		$rs_filter=$base->dbQuery($sql_filter);
        $tpl->assign(array(
            'SID'       => MYSID,
            'CB_FLTER'	=>$rs_filter->getMenu2('filter_id',$this->get_var('filter_id'),true,false,0, 'class="textbox" id="filter_id" onchange=change_tgl()'),
            'VKEY'		=> $key,
            'tgl1'		=> $tgl,
            'sty1'		=> ($filter_id == 3) ? '' : 'none' ,
            'sty2'		=> ($filter_id == 3) ? 'none' : '' ,
        ));


        
        $this->tpl = $tpl;
    }
}

?>
