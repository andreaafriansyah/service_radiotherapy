<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki
 * last modified: 2010-02-11 04:03:56 PM
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class Keuangan extends Modules
{
  var $tpl     = "";
  var $modname = "Finance";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function keuangan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("keuangan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
   	$tpl->assign('IMG','keuangan');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
	}/*}}}*/

  function sub_view_acc_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_acct_flow.png');
    $this->info_rs($base,$tpl);

    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_keuangan_menu($base)/*{{{*/
  {
  		// NOTE UNTUK MENU LAMA ADA DI sub_keuangan_menu_old , DIBUATNYA MENU BARU AGAR KODINGAN RAPIH TIDAK TERLALU BANYAK KODINGAN KOMEN
    	$tpl = $base->_get_tpl("top_menu.html");
    	$tpl->defineDynamicBlock('lst');

    	/*
    		ada pengecekan paket aplikasi , dilakukan pemisahan menu terkait paket akunting dan standard AP AR
    		penyesuaianya ada di halaman MASTERDATA->DEMO MARKETING (CEKLIS akunting bila  FULL AKUNTING , BILA TIDAK maka akan default ke STANDARD AP AR)
    	*/
    	$cek_akunting = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 13");
   	 	$cek_ap_ar = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 900");
    	if ($cek_ap_ar=='t' && $cek_akunting != 't') {
    		$menus = array(
					$base->getLang('Hutang')	=> array('payable.png', array(
	        	$base->getLang('Supplier')	=> array('ap.png', array(
							$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
							$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
							$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
							$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
							$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
							$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
							$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
							$base->getLang('Data Supplier') 	=> '?mod=keuangan_data_pbf&from=keuangan&' . MYSID,
							$base->getLang('Setup Coa Master Supllier') 	=> '?mod=keuangan_setup_supplier&cmd=farmasi_setup_supplier&from=keuangan&' . MYSID,
						)),
						$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
							$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
							$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
						)),
						$base->getLang('Dokter')	=> array('ap.png', array(
							$base->getLang('Verifikasi Billing Pasien [Hutang Dokter]') => '?mod=report_per_day_keu&cmd=rekap_verifikasi_pasien&' . MYSID,
							$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
							$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
							$base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
						)),
					)),
					$base->getLang('Piutang')	=> array('receivable.png', array(
						$base->getLang('Penjamin') => array('ap.png', array(
							$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          	$base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          	$base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
							$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
						)),
						$base->getLang('Karyawan') => array('ap.png', array(
							$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
						)),
						$base->getLang('Jurnal Piutang') => array('ap.png', array(
							$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
							$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
							$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
						)),
					)),
	    );
    	}else{
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
						$base->getLang('Akuntansi')				=> array('ap.png', array(
							$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
							$base->getLang('Approval Jurnal Manual') => '?mod=accounting&cmd=approval_jurnal_manual&' . MYSID,
							$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
							$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
							$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
							$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
							$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
						)),
						$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
							$base->getLang('Cashflow Report') => '?mod=cashflow_sentra&cmd=setup_cashflow_sentra_report&' . MYSID,
							$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
							$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
							$base->getLang('Laba / Rugi')	=> array('ap.png', array(
								$base->getLang('Laporan Laba Rugi')     => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
								$base->getLang('Laporan Laba Rugi Detail (Sentra)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
								//$base->getLang('Laporan Laba Rugi (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
					/*$base->getLang('Laporan Laba Rugi Daily (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily&cmd=mainpage&' . MYSID,
					$base->getLang('Laporan Laba Rugi Daily Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily_detail&cmd=mainpage&' . MYSID,
				*/
							)),
							$base->getLang('Neraca')	=> array('ap.png', array(
								$base->getLang('Laporan Neraca Standard')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
							 	$base->getLang('Laporan Neraca Summary')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	              $base->getLang('Laporan Neraca Detail')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
	            )),
							$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
							$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
							$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,                           
						)),
					)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        	$base->getLang('Supplier')	=> array('ap.png', array(
							$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
							$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
							$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
							$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
							$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
							$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
							$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
							$base->getLang('Data Supplier') 	=> '?mod=keuangan_data_pbf&from=keuangan&' . MYSID,
							$base->getLang('Setup Coa Master Supllier') 	=> '?mod=keuangan_setup_supplier&cmd=farmasi_setup_supplier&from=keuangan&' . MYSID,
						)),
						$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
							$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
							$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
						)),
						$base->getLang('Dokter')	=> array('ap.png', array(
							$base->getLang('Verifikasi Billing Pasien [Hutang Dokter]') => '?mod=report_per_day_keu&cmd=rekap_verifikasi_pasien&' . MYSID,
							$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
							$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
							$base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
						)),
					)),
					$base->getLang('Piutang')	=> array('receivable.png', array(
						$base->getLang('Penjamin') => array('ap.png', array(
							$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          	$base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          	$base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
							$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
						)),
						$base->getLang('Karyawan') => array('ap.png', array(
							$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
							$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
						)),
						$base->getLang('Jurnal Piutang') => array('ap.png', array(
							$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
							$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
							$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
						)),
					)),
					$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
						$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
						$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
						$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
						$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
						// FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] START
						$base->getLang('Laporan Bridging Aktiva Tetap Teramedik Vs Hamster') => '?mod=fixed_asset&cmd=report_bridging_hamster&'. MYSID,
						// FT-226753-TC92824-CR_2413_-_Report_Pengiriman_Fata_ke_Hamster[AI] END
						$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
						$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
							$base->getLang('Master Rumah Sakit') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
							$base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
							$base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
							$base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
	    			)),
					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
						$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
						$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
						$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
						$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
						$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
						$base->getLang('Advance Rep. (Rekap)')	=>	'?mod=advanced&cmd=advance_report_rekap&' . MYSID
					)),
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
						$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
						$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
						$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
						$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
						$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
						$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
						$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
	        )),
				$base->getLang('Laporan')	=> array('accreport.png', array(
					$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
						$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
						$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
						$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
						$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
						$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
						$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
						$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
						$base->getLang('Laporan Pasien Baru Dokter')        => '?mod=report_per_day_keu&cmd=pasien_baru_dokter&' . MYSID,
						$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
						$base->getLang('Laporan Visite Dokter New')         => '?mod=rekap_ap_dokter&cmd=visite_dokter_new&' . MYSID,
						$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
						$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
						$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
						$base->getLang('Laporan Jasa Perawat (Penjamin)')          => "?mod=finance_ap&cmd=laporan_jasa_perawat_penjamin&".MYSID,
						$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
					)),
					$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( 
						$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, 
						$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, 
						$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, 
						$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, 
						$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
						$base->getLang('Laporan Pembayaran Hutang (Sentra)') => "?mod=finance_ap_report&cmd=laporan_pembayaran_sentra&".MYSID,
						$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
						$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,  
						$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
						$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
					)),
					$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
						$base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
						$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
						$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
						$base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
						$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
						$base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
						$base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
						$base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
						$base->getLang('Laporan Summary Plafon Penjamin') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
						$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
						$base->getLang('Laporan Transaksi Plafon Pegawai')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
	        )),
	        $base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
					$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
						$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	          $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
					)),
					$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 		$base->getLang('Laporan A/R Pegawai/Dokter **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
						$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					)),															
					$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
						$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
					)),
					$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
					$base->getLang('Laporan Edit Dokter dan Share Jasa Medis Dokter') 	=> "?mod=rekap_ap_dokter&cmd=laporan_edit_dokter&".MYSID,
					$base->getLang('Laporan Pendapatan (Accounting)')  => "?mod=accounting_report&cmd=report_pendapatan_new&".MYSID,
					$base->getLang('Laporan Pendapatan (gross margin)')  => "?mod=accounting_report&cmd=report_pendapatan_gross&".MYSID,
					$base->getLang('Laporan Pendapatan Dan Tipe Sales')  => "?mod=accounting_report&cmd=report_pendapatan_sales&".MYSID,
					/*$base->getLang('Laporan Pendapatan (gross margin)')  => "?mod=accounting_report&cmd=report_pendapatan_gross&".MYSID, */
				)),
				 $base->getLang('Laporan KSO [ teraMedik ]')=> array('setup.png',array(
          $base->getLang('Laporan KSO Rekap')             => '?mod=report_top_keuangan&cmd=show_all_rekap_kso&' . MYSID,
          $base->getLang('Laporan KSO Detail')    => '?mod=report_top_keuangan&cmd=show_all_detail_kso&' . MYSID
        )),
				$base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
	        $base->getLang('Master COA')	=> array('kartu_kredit.png',array(
					$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
	          $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
	          $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
	          //$base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
	          $base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
	      	)),
					$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
					$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	          $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        )),
					$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
					$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412
					$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
						$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	        	$base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
						$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        )),
			$base->getLang('Cashflow Sentra')	=> array('setup.png',array(
				$base->getLang('Cashflow Header') => '?mod=cashflow_sentra&cmd=setup_cashflow_sentra_header&' . MYSID,
				$base->getLang('Cashflow Mapping') => '?mod=cashflow_sentra&cmd=setup_cashflow_sentra_mapping&' . MYSID,
				$base->getLang('Cashflow Assign') => '?mod=cashflow_sentra&cmd=setup_cashflow_sentra_assign&' . MYSID,
	        )),
	        $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
						$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	          $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        )),
	        $base->getLang('Setup Laporan Format Baru')	=> array('kartu_kredit.png',array(
						$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
						$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
						$base->getLang('Setup Pos Rugi Laba Rekap')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba_rekap&' . MYSID,
						$base->getLang('Setup POS Anggaran')    => '?mod=keuangan_cmd&cmd=setup_anggaran&' . MYSID,
						$base->getLang('List Setup POS Rugi Laba')                 => '?mod=accounting&cmd=settlement_pos_rugi_laba&' . MYSID,
					)),
					$base->getLang('Setup Harga Rata-Rata') => '?mod=keuangan_farmasi_average&cmd=farmasi_average_list&'.MYSID,
			 		$base->getLang('Control Panel')       => '?mod=accounting&cmd=masterdata_control_panel&' . MYSID,
				)),  
	    );
    }
    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }  

  function sub_keuangan_menu_old($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl("top_menu.html");
    	$tpl->defineDynamicBlock('lst');
    	if($this->S['userdata']->pid==1){
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
	    			//$base->getLang('Accounting')				=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
				//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
				//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
				//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
				//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
				//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				//	)),
				// andri faj
					$base->getLang('Akuntansi')				=> array('ap.png', array(
						$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
						$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
						$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
						$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
						$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
						$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
//						$base->getLang('Settlement POS Rugi Laba')                 => '?mod=accounting&cmd=settlement_pos_rugi_laba&' . MYSID,
					//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
					)),
					// end andri faj 

					//$base->getLang('Report Accounting')	=> array('ap.png', array(
					//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					//)),
					$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
//						$base->getLang('Buku Kas dan Bank Harian ( BKBH )')	=> '?mod=accounting&cmd=laporan_bkbh&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						

	                    $base->getLang('Rugi / Laba')	=> array('ap.png', array(
					$base->getLang('Laporan Rugi Laba')     => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
    
				    $base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
				    $base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
//				    $base->getLang('Laporan Rugi Laba Detail ( COA )')     => '?mod=accounting_report&getrep=rugi_laba_coa&cmd=mainpage&' . MYSID,
	                    	$base->getLang('Laporan Rugi Laba Daily (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily&cmd=mainpage&' . MYSID,
	                    	$base->getLang('Laporan Rugi Laba Daily Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily_detail&cmd=mainpage&' . MYSID,
	                    //	$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,



	                    )),
						$base->getLang('Neraca')	=> array('ap.png', array(
							$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
							 $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
	                    )),

						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						
	                                        
	                                       
					)),
				)),

	        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
									$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
									$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
									$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
									$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
									//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
									$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
									$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
									$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
									//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
									//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
									//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
					)),*/
	        /*$base->getLang('Accounting Report') => array('custom_report.png',array( 
									#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
									$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
									//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
									$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
									//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
									$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
									#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
									$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
									#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
					)),*/

	        	//$base->getLang('Account Payable')	=> array('payable.png', array(
	        	//	$base->getLang('Supplier')	=> array('ap.png', array(
			//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
			//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
			//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
			//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
			//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
			//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
			//		)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        		$base->getLang('Supplier')	=> array('ap.png', array(
						//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
						$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
						$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
						$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
						$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
						$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
						$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
						$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,

						$base->getLang('Data PBF') 	=> '?mod=keuangan_data_pbf&from=keuangan&' . MYSID,
						$base->getLang('Setup Coa Master Supllier') 	=> '?mod=keuangan_setup_supplier&cmd=farmasi_setup_supplier&from=keuangan&' . MYSID,
					)),

					$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
						$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
						$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					)),
					

					$base->getLang('Dokter')	=> array('ap.png', array(
						$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
						//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
						$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
						$base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
//			            $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
					)),

				//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				//	)),

				//	$base->getLang('Doctor')	=> array('ap.png', array(
				//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				//	)),
				)),

				//$base->getLang('Account Receivable')	=> array('receivable.png', array(
				//	$base->getLang('Guarantor') => array('ap.png', array(
				//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				//	)),
				$base->getLang('Piutang')	=> array('receivable.png', array(
					$base->getLang('Penjamin') => array('ap.png', array(
						$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          // start hendri 30-04-2019 #pembayaran piutang bpjs
	          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
	          // end hendri 30-04-2019 #pembayaran piutang bpjs
						$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
						$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
					)),

					$base->getLang('Karyawan') => array('ap.png', array(
						$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
					)),

					//$base->getLang('Jurnal A/R') => array('ap.png', array(
					//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					//)),
					$base->getLang('Jurnal Piutang') => array('ap.png', array(
						$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
						$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
						$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					)),
				)),

	    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
					// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
					// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
					// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
					// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
					// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
					// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 				)),
					// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
					// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
					// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
					// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
					// 				array(
					// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
	    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
					// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
	    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
					// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					// 				)),
					// )),
	    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
					// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
					// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
					// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
	    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
	    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
					// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
					// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
					// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 				//Aditional Report for Fianance (Antio)	
					// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
					// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					// 				$base->getLang('Report New') => array('ap.png',
					// 				array (
					// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
	    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
	    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
					// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
					// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
					// 				)),
	    //                             $base->getLang('Report') => array('ap.png',
					// 				array (
					// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
					// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
										
					// 					//NEW LAPORAN BILL
					// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
					// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
					// 				)),
					// )),
	        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
		//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
		//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
		//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
		//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
		//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
		//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
		//			)),

		$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
									$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
									$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
									$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
									//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
									$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
									$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
									$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
										$base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
										$base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
										$base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
										$base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
		        					)),
					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
									$base->getLang('Advance Rep. (Rekap)')	=>	'?mod=advanced&cmd=advance_report_rekap&' . MYSID
								)),
			/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),*/
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
									$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
									$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
									$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
									$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
	    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
									$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
									$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
					)),*/

					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
									$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
									$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
									// $base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
	        )),

			
			$base->getLang('Laporan')	=> array('accreport.png', array(
				$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
					$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
					$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
					$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
					$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
					$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
					$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
					$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
				)),


				$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
					$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
					// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
					// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
					// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
					//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
					//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
					$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj 
					$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
					$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
				)),

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
									$base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
									$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
									$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
									$base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
									$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
									$base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
									//  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
									//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
									$base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
									$base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
									$base->getLang('Laporan Summary Plafon Penjamin') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
									$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
									$base->getLang('Laporan Transaksi Plafon Pegawai')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

				$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
				// $base->getLang('Laporan Piutang') => array('ap.png', array(
				// 	$base->getLang('Laporan Belum Simpan Transaksi')						=> '?mod=report_unbill&from=ar&'.MYSID, # ok
				// 	$base->getLang('Laporan Outstanding Bill')	=> '?mod=report_osbill&'.MYSID, # ok
				// 	$base->getLang('Laporan Outstanding Bill Penjamin') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID, # ok
				// 	//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
				// 	$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID, #ok
				// 	//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID, #ok
				// 	$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID, #ok
				// 	$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID, # ok
				// 	$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID, # ok
				// 	//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=", #ok
				// 	$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID, #ok
				// 	$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID, #ok
				// 	$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
				// 	$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

				// 	//sfii
				// 	$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

				// 	//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
				// )),

				$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),	

				

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
//					$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),															
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

				
				

				$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
				$base->getLang('Laporan Edit Dokter dan Share Jasa Medis Dokter') 	=> "?mod=rekap_ap_dokter&cmd=laporan_edit_dokter&".MYSID,
				$base->getLang('Laporan Pendapatan')  => "?mod=accounting_report&cmd=report_pendapatan_new&".MYSID,
				$base->getLang('Laporan Pendapatan New')  => "?mod=report_pop&cmd=report_pendapatan&".MYSID,
			)),

			#$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
		 // $base->getLang('Laporan Edelweiss')   => array('kartu_kredit.png',array(
			//  $base->getLang('Buku Kas Harian dan Buku Bank Harian ( BKHBBH )')     => '?mod=accounting&cmd=laporan_bkbh&' . MYSID,
			//  $base->getLang('Jurnal XXX')     => '?mod=accounting&cmd=jurnal_umum&' . MYSID,
   //              )),

	        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
	        	$base->getLang('Master COA')	=> array('kartu_kredit.png',array(
					$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
	                $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
	                $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
	                $base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
	                $base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
	        	)),
				$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
				$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        	)),
				$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
				$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412
				$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
					$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
					$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        	)),
	            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        	)),
	        	$base->getLang('Setup Laporan Format Baru')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba Rekap')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba_rekap&' . MYSID,
					$base->getLang('Setup POS Anggaran')    => '?mod=keuangan_cmd&cmd=setup_anggaran&' . MYSID,
					$base->getLang('List Setup POS Rugi Laba')                 => '?mod=accounting&cmd=settlement_pos_rugi_laba&' . MYSID,
				)),
			 $base->getLang('Control Panel')       => '?mod=accounting&cmd=masterdata_control_panel&' . MYSID,
									//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
									//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
									//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
									//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
	                //ngga kepake
									//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,


				//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,

			)),
	        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
	        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
	       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
	        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
	        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
	        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
	        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
			#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
			//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
	    );
    	}
    	else{
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
	    			//$base->getLang('Accounting')				=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
				//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
				//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
				//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
				//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
				//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				//	)),
				// andri faj
					$base->getLang('Akuntansi')				=> array('ap.png', array(
						$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
						$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
						$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
						$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
						$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
						$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
//						$base->getLang('Settlement POS Rugi Laba')                 => '?mod=accounting&cmd=settlement_pos_rugi_laba&' . MYSID,
					//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
					)),
					// end andri faj 

					//$base->getLang('Report Accounting')	=> array('ap.png', array(
					//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					//)),
					/*$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
						$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
					)),*/
					$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
//						$base->getLang('Buku Kas dan Bank Harian ( BKBH )')	=> '?mod=accounting&cmd=laporan_bkbh&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						

	                    $base->getLang('Rugi / Laba')	=> array('ap.png', array(
					$base->getLang('Laporan Laba Rugi')     => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
				    				$base->getLang('Laporan Laba Rugi Detail (Sentra)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
						/*$base->getLang('Laporan Laba Rugi (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID
						$base->getLang('Laporan Laba Rugi Daily (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Laba Rugi Daily Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_daily_detail&cmd=mainpage&' . MYSID,*/	



	                    )),
						$base->getLang('Neraca')	=> array('ap.png', array(
							$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
							 $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
	                    )),

						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						
	                                        
	                                       
					)),
				)),

	        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
									$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
									$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
									$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
									$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
									//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
									$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
									$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
									$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
									//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
									//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
									//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
					)),*/
	        /*$base->getLang('Accounting Report') => array('custom_report.png',array( 
									#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
									$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
									//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
									$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
									//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
									$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
									#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
									$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
									#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
					)),*/

	        	//$base->getLang('Account Payable')	=> array('payable.png', array(
	        	//	$base->getLang('Supplier')	=> array('ap.png', array(
			//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
			//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
			//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
			//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
			//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
			//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
			//		)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        		$base->getLang('Supplier')	=> array('ap.png', array(
						//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
						$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
						$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
						$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
						$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
						$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
						$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
						$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
					)),

					$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
						$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
						$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					)),
					

					$base->getLang('Dokter')	=> array('ap.png', array(
						$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
						//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
						$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
						// $base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
			            // $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
					)),

				//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				//	)),

				//	$base->getLang('Doctor')	=> array('ap.png', array(
				//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				//	)),
				)),

				//$base->getLang('Account Receivable')	=> array('receivable.png', array(
				//	$base->getLang('Guarantor') => array('ap.png', array(
				//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				//	)),
				$base->getLang('Piutang')	=> array('receivable.png', array(
					$base->getLang('Penjamin') => array('ap.png', array(
						$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          // start hendri 30-04-2019 #pembayaran piutang bpjs
	          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
	          // end hendri 30-04-2019 #pembayaran piutang bpjs
						$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
						$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
					)),

					$base->getLang('Karyawan') => array('ap.png', array(
						$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
					)),

					//$base->getLang('Jurnal A/R') => array('ap.png', array(
					//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					//)),
					$base->getLang('Jurnal Piutang') => array('ap.png', array(
						$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
						$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
						$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					)),
				)),

	    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
					// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
					// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
					// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
					// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
					// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
					// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 				)),
					// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
					// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
					// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
					// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
					// 				array(
					// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
	    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
					// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
	    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
					// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					// 				)),
					// )),
	    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
					// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
					// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
					// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
	    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
	    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
					// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
					// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
					// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 				//Aditional Report for Fianance (Antio)	
					// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
					// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					// 				$base->getLang('Report New') => array('ap.png',
					// 				array (
					// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
	    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
	    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
					// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
					// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
					// 				)),
	    //                             $base->getLang('Report') => array('ap.png',
					// 				array (
					// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
					// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
										
					// 					//NEW LAPORAN BILL
					// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
					// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
					// 				)),
					// )),
	        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
		//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
		//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
		//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
		//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
		//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
		//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
		//			)),

		$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
									$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
									$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
									$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
									//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
									$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
									$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
									 $base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
                                                                                $base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
                                                                                $base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
                                                                                $base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
                                                                                $base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
                                                                )),
					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),
			/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),*/
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
									$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
									$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
									$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
									$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
	    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
									$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
									$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
					)),*/

					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
									$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
									$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
									// $base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
	        )),

			
			$base->getLang('Laporan')	=> array('accreport.png', array(
				$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
				// $base->getLang('Laporan Piutang') => array('ap.png', array(
				// 	$base->getLang('Laporan Belum Simpan Transaksi')						=> '?mod=report_unbill&from=ar&'.MYSID,
				// 	$base->getLang('Laporan Outstanding Bill')	=> '?mod=report_osbill&'.MYSID,
				// 	$base->getLang('Laporan Outstanding Bill Penjamin') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
				// 	//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
				// 	$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				// 	//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
				// 	$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
				// 	$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
				// 	$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
				// 	//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
				// 	$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
				// 	$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
				// 	$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
				// 	$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

				// 	//sfii
				// 	$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

				// 	//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
				// )),
				$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),	

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
                    $base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
                    $base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
                     $base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
                    $base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
                  //  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
                    $base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
                    $base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
                    $base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				//	$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

				$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
					$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
					$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
					$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
					$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
					$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
					$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
					$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
				)),

				$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
					$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
					// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
					// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
					// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
					//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
					//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
					$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj 
					$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
					$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
				)),

				$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
				$base->getLang('Laporan Edit Dokter dan Share Jasa Medis Dokter') 	=> "?mod=rekap_ap_dokter&cmd=laporan_edit_dokter&".MYSID,
				$base->getLang('Laporan Pendapatan')  => "?mod=accounting_report&cmd=report_pendapatan_new&".MYSID,
				$base->getLang('Laporan Pendapatan New')  => "?mod=report_pop&cmd=report_pendapatan&".MYSID,
			)),

		// 	$base->getLang('Laporan Edelweiss')   => array('kartu_kredit.png',array(
		// 		$base->getLang('Buku Kas Harian dan Buku Bank Harian ( BKHBBH )')     => '?mod=accounting&cmd=laporan_bkbh&' . MYSID,
		// 		$base->getLang('Jurnal XXX')     => '?mod=accounting&cmd=jurnal_umum&' . MYSID,
		// )),

	        #$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
	        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
									$base->getLang('Master COA')	=> array('kartu_kredit.png',array(
					$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
	                $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
	                $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
	                $base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
	                $base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
	        	)),
				$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
				$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        	)),
				$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
				$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412
				$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
					$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
					$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        	)),
	            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        	)),
	        	$base->getLang('Setup Laporan Format Baru')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba Rekap')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba_rekap&' . MYSID,
					$base->getLang('Setup POS Anggaran')    => '?mod=keuangan_cmd&cmd=setup_anggaran&' . MYSID,
					$base->getLang('List Setup POS Rugi Laba')                 => '?mod=accounting&cmd=settlement_pos_rugi_laba&' . MYSID,
				)),
			$base->getLang('Control Panel')       => '?mod=accounting&cmd=masterdata_control_panel&' . MYSID
									//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
									//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
									//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
									//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
	                //ngga kepake
									//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,


				//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,
			)),
	        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
	        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
	       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
	        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
	        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
	        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
	        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
			#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
			//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
	    );
    	}

    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_keuangan_menu13082020($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl("top_menu.html");
    	$tpl->defineDynamicBlock('lst');
    	if($this->S['userdata']->pid==1){
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
	    			//$base->getLang('Accounting')				=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
				//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
				//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
				//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
				//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
				//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				//	)),
				// andri faj
					$base->getLang('Akuntansi')				=> array('ap.png', array(
						$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
						$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
						$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
						$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
						$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
						$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
					//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
					)),
					// end andri faj

					//$base->getLang('Report Accounting')	=> array('ap.png', array(
					//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					//)),
					$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
						$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
	//					 $base->getLang('Laporan Rugi Laba Detail ( COA )')     => '?mod=accounting_report&getrep=rugi_laba_coa&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
					)),
				)),

	        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
									$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
									$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
									$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
									$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
									//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
									$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
									$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
									$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
									//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
									//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
									//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
					)),*/
	        /*$base->getLang('Accounting Report') => array('custom_report.png',array(
									#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
									$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
									//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
									$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
									//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
									$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
									#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
									$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
									#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
					)),*/

	        	//$base->getLang('Account Payable')	=> array('payable.png', array(
	        	//	$base->getLang('Supplier')	=> array('ap.png', array(
			//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
			//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
			//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
			//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
			//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
			//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
			//		)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        		$base->getLang('Supplier')	=> array('ap.png', array(
						//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
						$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
						$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
						$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
						$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
						$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
						$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
						$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
					)),

					$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
						$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
						$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					)),


					$base->getLang('Dokter')	=> array('ap.png', array(
						$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
						//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
						$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
						$base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
			            $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
					)),

				//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				//	)),

				//	$base->getLang('Doctor')	=> array('ap.png', array(
				//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				//	)),
				)),

				//$base->getLang('Account Receivable')	=> array('receivable.png', array(
				//	$base->getLang('Guarantor') => array('ap.png', array(
				//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				//	)),
				$base->getLang('Piutang')	=> array('receivable.png', array(
					$base->getLang('Penjamin') => array('ap.png', array(
						$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          // start hendri 30-04-2019 #pembayaran piutang bpjs
	          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
	          // end hendri 30-04-2019 #pembayaran piutang bpjs
						$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
						$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
					)),

					$base->getLang('Karyawan') => array('ap.png', array(
						$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
					)),

					//$base->getLang('Jurnal A/R') => array('ap.png', array(
					//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					//)),
					$base->getLang('Jurnal Piutang') => array('ap.png', array(
						$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
						$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
						$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					)),
				)),

	    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
					// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
					// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
					// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
					// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
					// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
					// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 				)),
					// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
					// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
					// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
					// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
					// 				array(
					// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
	    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
					// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
	    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
					// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					// 				)),
					// )),
	    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
					// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
					// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
					// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
	    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
	    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
					// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
					// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
					// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 				//Aditional Report for Fianance (Antio)
					// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
					// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					// 				$base->getLang('Report New') => array('ap.png',
					// 				array (
					// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
	    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
	    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
					// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
					// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
					// 				)),
	    //                             $base->getLang('Report') => array('ap.png',
					// 				array (
					// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
					// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,

					// 					//NEW LAPORAN BILL
					// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
					// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
					// 				)),
					// )),
	        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
		//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
		//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
		//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
		//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
		//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
		//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
		//			)),

		$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
									$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
									$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
									$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
									//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
									$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
									$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
									$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
										$base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
										$base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
										$base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
										$base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
		        					)),
					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),
			/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),*/
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
									$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
									$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
									$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
									$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
	    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
									$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
									$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
					)),*/

					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
									$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
									$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
									// $base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
	        )),


			$base->getLang('Laporan')	=> array('accreport.png', array(
				$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
				// $base->getLang('Laporan Piutang') => array('ap.png', array(
				// 	$base->getLang('Laporan Belum Simpan Transaksi')						=> '?mod=report_unbill&from=ar&'.MYSID, # ok
				// 	$base->getLang('Laporan Outstanding Bill')	=> '?mod=report_osbill&'.MYSID, # ok
				// 	$base->getLang('Laporan Outstanding Bill Penjamin') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID, # ok
				// 	//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
				// 	$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID, #ok
				// 	//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID, #ok
				// 	$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID, #ok
				// 	$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID, # ok
				// 	$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID, # ok
				// 	//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=", #ok
				// 	$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID, #ok
				// 	$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID, #ok
				// 	$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
				// 	$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

				// 	//sfii
				// 	$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

				// 	//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
				// )),

				$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
                    $base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
                    $base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
                     $base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
                    $base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
                  //  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
                    $base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
                    $base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
                    $base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				//	$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

				$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
					$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
					$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
					$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
					$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
					$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
					$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
					$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
				)),

				$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
					$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
					// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
					// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
					// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
					//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
					//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
					$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj
					$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
					$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
				)),

				$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
			)),

	        #$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
	        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
	        	$base->getLang('Master COA')	=> array('kartu_kredit.png',array(
					$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
	                $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
	                $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
	                $base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
	                $base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
	        	)),
				$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
				$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        	)),
				$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
				$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412
				$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
					$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
					$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        	)),
	            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        	)),
	        	$base->getLang('Setup Laporan Format Baru')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
	        	)),
									//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
									//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
									//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
									//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
	                //ngga kepake
									//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,


				//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,

			)),
	        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
	        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
	       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
	        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
	        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
	        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
	        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
			#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
			//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
	    );
    	}
    	else{
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
	    			//$base->getLang('Accounting')				=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
				//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
				//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
				//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
				//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
				//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				//	)),
				// andri faj
					$base->getLang('Akuntansi')				=> array('ap.png', array(
						$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
						$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
						$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
						$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
						$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
						$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
					//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
					)),
					// end andri faj

					//$base->getLang('Report Accounting')	=> array('ap.png', array(
					//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					//)),
					$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
						$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
					)),
				)),

	        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
									$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
									$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
									$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
									$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
									//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
									$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
									$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
									$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
									//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
									//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
									//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
					)),*/
	        /*$base->getLang('Accounting Report') => array('custom_report.png',array(
									#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
									$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
									//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
									$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
									//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
									$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
									#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
									$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
									#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
					)),*/

	        	//$base->getLang('Account Payable')	=> array('payable.png', array(
	        	//	$base->getLang('Supplier')	=> array('ap.png', array(
			//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
			//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
			//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
			//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
			//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
			//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
			//		)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        		$base->getLang('Supplier')	=> array('ap.png', array(
						//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
						$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
						$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
						$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
						$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
						$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
						$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
						$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
					)),

					$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
						$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
						$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					)),


					$base->getLang('Dokter')	=> array('ap.png', array(
						$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
						//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
						$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
						// $base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
			            // $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
					)),

				//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				//	)),

				//	$base->getLang('Doctor')	=> array('ap.png', array(
				//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				//	)),
				)),

				//$base->getLang('Account Receivable')	=> array('receivable.png', array(
				//	$base->getLang('Guarantor') => array('ap.png', array(
				//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				//	)),
				$base->getLang('Piutang')	=> array('receivable.png', array(
					$base->getLang('Penjamin') => array('ap.png', array(
						$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          // start hendri 30-04-2019 #pembayaran piutang bpjs
	          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
	          // end hendri 30-04-2019 #pembayaran piutang bpjs
						$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
						$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
					)),

					$base->getLang('Karyawan') => array('ap.png', array(
						$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
					)),

					//$base->getLang('Jurnal A/R') => array('ap.png', array(
					//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					//)),
					$base->getLang('Jurnal Piutang') => array('ap.png', array(
						$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
						$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
						$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					)),
				)),

	    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
					// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
					// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
					// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
					// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
					// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
					// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 				)),
					// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
					// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
					// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
					// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
					// 				array(
					// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
	    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
					// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
	    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
					// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					// 				)),
					// )),
	    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
					// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
					// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
					// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
	    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
	    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
					// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
					// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
					// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 				//Aditional Report for Fianance (Antio)
					// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
					// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					// 				$base->getLang('Report New') => array('ap.png',
					// 				array (
					// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
	    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
	    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
					// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
					// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
					// 				)),
	    //                             $base->getLang('Report') => array('ap.png',
					// 				array (
					// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
					// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,

					// 					//NEW LAPORAN BILL
					// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
					// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
					// 				)),
					// )),
	        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
		//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
		//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
		//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
		//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
		//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
		//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
		//			)),

		$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
									$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
									$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
									$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
									//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
									$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
									$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
									$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
                                                                                $base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
                                                                                $base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
                                                                                $base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
                                                                                $base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
                                                                )),

					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),
			/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),*/
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
									$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
									$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
									$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
									$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
	    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
									$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
									$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
					)),*/

					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
									$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
									$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
									// $base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
	        )),


			$base->getLang('Laporan')	=> array('accreport.png', array(
				$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
				// $base->getLang('Laporan Piutang') => array('ap.png', array(
				// 	$base->getLang('Laporan Belum Simpan Transaksi')						=> '?mod=report_unbill&from=ar&'.MYSID,
				// 	$base->getLang('Laporan Outstanding Bill')	=> '?mod=report_osbill&'.MYSID,
				// 	$base->getLang('Laporan Outstanding Bill Penjamin') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
				// 	//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
				// 	$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				// 	//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
				// 	$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
				// 	$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
				// 	$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
				// 	//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
				// 	$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
				// 	$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
				// 	$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
				// 	$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

				// 	//sfii
				// 	$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

				// 	//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
				// )),
				$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
                    $base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
                    $base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
                     $base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
                    $base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
                  //  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
                    $base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
                    $base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
                    $base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				//	$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

				$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
					$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
					$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
					$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
					$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
					$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
					$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
					$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
				)),

				$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
					$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
					// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
					// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
					// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
					//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
					//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
					$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj
					$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
					$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
				)),

				$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
			)),

	        #$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
	        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
									$base->getLang('Master COA')	=> array('kartu_kredit.png',array(
					$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
	                $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
	                $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
	                $base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
	                $base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
	        	)),
				$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
				$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        	)),
				$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
				$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412
				$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
					$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
					$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        	)),
	            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        	)),
	        	$base->getLang('Setup Laporan Format Baru')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
					$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
	        	)),
									//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
									//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
									//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
									//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
	                //ngga kepake
									//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,


				//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,
			)),
	        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
	        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
	       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
	        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
	        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
	        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
	        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
			#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
			//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
	    );
    	}

    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_keuangan_menu_11agustus2020($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl("top_menu.html");
	$tpl->defineDynamicBlock('lst');
	if($this->S['userdata']->pid==1){
    	$menus = array(
    		$base->getLang('Akunting') => array('accounting.png', array(
    			//$base->getLang('Accounting')				=> array('ap.png', array(
			//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
			//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
			//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
			//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
			//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
			//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
			//	)),
			// andri faj
				$base->getLang('Akuntansi')				=> array('ap.png', array(
					$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
					$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
					$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
					$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
					$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
					$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
				//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				)),
				// end andri faj 

				//$base->getLang('Report Accounting')	=> array('ap.png', array(
				//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
				//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
				//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
				//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
				//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
				//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
				//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
				//)),
				$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
					$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					$base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
                                        $base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
                                        $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
				)),
			)),

        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
								$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
								$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
								$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
								$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
								//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
								$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
								$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
								$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
								//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
								//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
								//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
				)),*/
        /*$base->getLang('Accounting Report') => array('custom_report.png',array( 
								#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
								$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
								$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
								$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
								//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
								$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
								$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
								$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
								$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
								$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
								//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
								$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
								$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
								$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
								#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
								$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
								#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
				)),*/

        	//$base->getLang('Account Payable')	=> array('payable.png', array(
        	//	$base->getLang('Supplier')	=> array('ap.png', array(
		//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
		//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
		//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
		//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
		//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
		//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
		//		)),
				$base->getLang('Hutang')	=> array('payable.png', array(
        		$base->getLang('Supplier')	=> array('ap.png', array(
					//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
					$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
					$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
					$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
					$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
				)),

				$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
					$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				)),
				

				$base->getLang('Dokter')	=> array('ap.png', array(
					$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
					$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					$base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
		            $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
				)),

			//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
			//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
			//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
			//	)),

			//	$base->getLang('Doctor')	=> array('ap.png', array(
			//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
			//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
			//	)),
			)),

			//$base->getLang('Account Receivable')	=> array('receivable.png', array(
			//	$base->getLang('Guarantor') => array('ap.png', array(
			//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
			//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
			//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
			//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
			//	)),
			$base->getLang('Piutang')	=> array('receivable.png', array(
				$base->getLang('Penjamin') => array('ap.png', array(
					$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
          // start hendri 30-04-2019 #pembayaran piutang bpjs
          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
          // end hendri 30-04-2019 #pembayaran piutang bpjs
					$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				)),

				$base->getLang('Karyawan') => array('ap.png', array(
					$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
				)),

				//$base->getLang('Jurnal A/R') => array('ap.png', array(
				//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
				//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
				//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
				//)),
				$base->getLang('Jurnal Piutang') => array('ap.png', array(
					$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
				)),
			)),

    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
				// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
				// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
				// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
				// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
				// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
				// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
				// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
				// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
				// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
				// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
				// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
				// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
				// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
				// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
				// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
				// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
				// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
				// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
				// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
				// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
				// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
				// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
				// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
				// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
				// 				)),
				// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
				// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
				// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
				// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
				// 				array(
				// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
				// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
				// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
				// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
				// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
				// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
				// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
				// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
				// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
				// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
				// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
				// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
				// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
				// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
				// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
				// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
				// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
				// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
				// 				)),
				// )),
    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
				// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
				// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
				// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
				// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
				// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
				// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
				// 				//Aditional Report for Fianance (Antio)	
				// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
				// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
				// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
				// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
				// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
				// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
				// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
				// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
				// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
				// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
				// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
				// 				$base->getLang('Report New') => array('ap.png',
				// 				array (
				// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
				// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
				// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
				// 				)),
    //                             $base->getLang('Report') => array('ap.png',
				// 				array (
				// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
				// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
				// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
				// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
				// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
				// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
				// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
				// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
				// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
									
				// 					//NEW LAPORAN BILL
				// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
				// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
				// 				)),
				// )),
        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
	//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
	//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
	//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
	//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
	//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
	//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
	//			)),

	$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
								$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
								$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
								$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
								//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
								$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
								$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
								$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
                                                                                $base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
                                                                                $base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
                                                                                $base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
                                                                                $base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
                                                                )),

				)),
    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
								$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
								$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
								$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
								$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
								$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
				)),
		/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
								$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
								$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
								$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
								$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
								$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
				)),*/
    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
								$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
								$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
								$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
								$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
								$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
				)),
    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
								$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
								$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
								$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
				)),*/

				$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
								$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
								$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
//								$base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
								$base->getLang('Laporan Outstanding Credit Card Control Account **') => '?mod=cc_process&cmd=report_outstanding_cc&' . MYSID,								
        )),

		
		$base->getLang('Laporan')	=> array('accreport.png', array(
			$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
/*			$base->getLang('Laporan Piutang') => array('ap.png', array(
				$base->getLang('Laporan Belum Simpan Transaksi **')						=> '?mod=report_unbill&from=ar&'.MYSID,
				$base->getLang('Laporan Outstanding Bill **')	=> '?mod=report_osbill&'.MYSID,
				$base->getLang('Laporan Outstanding Bill Penjamin **') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
				//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
				$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
				$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
				$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
				$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
				//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
				$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
				$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
				$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
				$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

				//sfii
				$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

				//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
			)),*/

			$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
                    $base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
                    $base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
                     $base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
                    $base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
                  //  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
                    $base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
                    $base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
                    $base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				//	$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

			$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
				$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
				$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
				$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
				$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
				$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
				$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
				$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
				$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
				$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
//				$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
				$base->getLang('Laporan Aging Dokter Belum Verifikasi **')	=> '?mod=accounting_report&cmd=utang_dokter_belum_proses&' . MYSID,
				$base->getLang('Laporan Aging Dokter Sudah Verifikasi **')	=> '?mod=accounting_report&cmd=utang_dokter_sudah_proses&' . MYSID,				
				$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
				$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
			)),

			$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
//				$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj//			
				$base->getLang('Laporan Hutang Belum Proses AP Purchasing **')                   => "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID,					
				$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
				$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
				// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
				// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
				//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
				// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
				$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
				// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
				$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
				//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
				//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
				$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
				$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
				$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj 
				$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
				$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
			)),

			$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
			$base->getLang('Laporan Edit Dokter dan Share Jasa Medis Dokter') 	=> "?mod=rekap_ap_dokter&cmd=laporan_edit_dokter&".MYSID,
			$base->getLang('Laporan Pendapatan')  => "?mod=accounting_report&cmd=report_pendapatan_new&".MYSID,
			$base->getLang('Laporan Pendapatan New')  => "?mod=report_pop&cmd=report_pendapatan&".MYSID,
		)),

        #$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
								$base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
								$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
								$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
								$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
								$base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
								$base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
								$base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
								//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
								//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
								//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
								//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
                //ngga kepake
								//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,

			$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
				$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
        	)),
			$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
			$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
			$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
				$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
				$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
        	)),

			//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,
			$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412

            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
				$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
        	)),
		)),
        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
		#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
		//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
);
	}
    	else{
    		$menus = array(
	    		$base->getLang('Akunting') => array('accounting.png', array(
	    			//$base->getLang('Accounting')				=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
				//		$base->getLang('Search Transaction') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
				//			$base->getLang('Search Jurnal Detail')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
				//		$base->getLang('Bank Rekonsiliasi') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
				//		$base->getLang('Cost Allocation') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
				//		$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
				//	)),
				// andri faj
					$base->getLang('Akuntansi')				=> array('ap.png', array(
						$base->getLang('Jurnal Manual') 		=> '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
						$base->getLang('Cari Transaksi Jurnal') 	=> '?mod=accounting&cmd=list_manual_journal&' . MYSID,
						$base->getLang('Cari Jurnal (Detail)')	=> '?mod=accounting&cmd=list_journal_detail&' . MYSID,
						$base->getLang('Rekonsiliasi Bank') 	=> '?mod=accounting&cmd=bank_recon&' . MYSID,
						$base->getLang('Alokasi Biaya') 		=> '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
						$base->getLang('Jurnal Koreksi Tahunan') => '?mod=accounting&cmd=jurnal_koreksi&' . MYSID,
					//	$base->getLang('Posting') 				=> '?mod=accounting&cmd=search_to_post&' . MYSID,
					)),
					// end andri faj 

					//$base->getLang('Report Accounting')	=> array('ap.png', array(
					//	$base->getLang('Overview Ledger')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
					//	$base->getLang('Trial Balance')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
					//	$base->getLang('Income Statement')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
					//	$base->getLang('Balance Sheet')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
					//	$base->getLang('Cashflow Report')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
					//	$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
					//	$base->getLang('Ratio Analysis')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
					//)),
					$base->getLang('Laporan Keuangan')	=> array('ap.png', array(
						$base->getLang('Buku Besar (Overview)')	=> '?mod=accounting&cmd=overview_bs&' . MYSID,
						$base->getLang('Neraca Saldo')		=> '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba')	=> '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
						$base->getLang('Neraca')		=> '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Arus Kas')	=> '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Pajak')		=> '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
						$base->getLang('Analisa Rasio')	=> '?mod=accounting_report&getrep=ratio_analisis_rev&cmd=mainpage&' . MYSID,
						$base->getLang('Laporan Rugi Laba (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_rekap_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Rugi Laba Detail (Format Baru)')     => '?mod=accounting_report&getrep=rugi_laba_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca (Format Baru)')     => '?mod=accounting_report&getrep=bs_baru&cmd=mainpage&' . MYSID,
	                                        $base->getLang('Laporan Neraca Detail (Format Baru)')     => '?mod=accounting_report&getrep=bs_detail_baru&cmd=mainpage&' . MYSID,
					)),
				)),

	        /*$base->getLang('Accounting') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
									$base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
									$base->getLang('Bank Reconciliation') => '?mod=accounting&cmd=bank_recon&' . MYSID,
									$base->getLang('Cost Allocation') => '?mod=accounting&cmd=global_cost_allocation&' . MYSID,
									$base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
									//$base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
									$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
									$base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
									$base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
									//$base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
									//$base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
									//$base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
					)),*/
	        /*$base->getLang('Accounting Report') => array('custom_report.png',array( 
									#$base->getLang('Overview Ledger') => '?mod=accounting_report&getrep=overview_ledger&cmd=mainpage&' . MYSID,
									$base->getLang('List Subledger') => '?mod=accounting_report&getrep=subledger&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance') => '?mod=accounting_report&getrep=trial_balance&cmd=mainpage&' . MYSID,
									$base->getLang('Trial Balance , Daily') => '?mod=accounting_report&getrep=trial_balance_csv_daily&cmd=mainpage&' . MYSID,
									//$base->getLang('Income Statement') => '?mod=accounting_report&getrep=income_statement&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statment Group Range Month') => '?mod=accounting_report&getrep=income_statment_group_range_month&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Profit-Cost Center') => '?mod=accounting_report&getrep=income_statement_by_cost_center&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Medical Support') => '?mod=accounting_report&getrep=income_statement_by_penunjang_medis&cmd=mainpage&' . MYSID, #erfin
									$base->getLang('Income Statement vs COA Budget') => '?mod=accounting_report&getrep=income_statement_budget&cmd=mainpage&' . MYSID,
									$base->getLang('Income Statement By Cost Center vs Budget') => '?mod=accounting_report&getrep=income_statement_cc_budget&cmd=mainpage&' . MYSID,
									//$base->getLang('Cashflow') => '?mod=accounting_report&getrep=cash_flow&cmd=mainpage&' . MYSID,
									$base->getLang('Cashflow Report') => '?mod=accounting_report&getrep=cash_flow_new&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , yearly') => '?mod=accounting_report&getrep=balance_sheet&cmd=mainpage&' . MYSID,
									$base->getLang('Balance Sheet , monthly') => '?mod=accounting_report&getrep=balance_sheet_m&cmd=mainpage&' . MYSID,
									#$base->getLang('Ratio Analysis , monthly') => '?mod=accounting_report&getrep=ratio_analysis_m&cmd=mainpage&' . MYSID,
									$base->getLang('Laporan Pajak') => '?mod=accounting_report&cmd=laporan_pajak&' . MYSID,
									#$base->getLang('Laporan Penggunaan Vaksin') => '?mod=report_keuangan3&cmd=laporan_penggunaan_vaksin&' . MYSID,
					)),*/

	        	//$base->getLang('Account Payable')	=> array('payable.png', array(
	        	//	$base->getLang('Supplier')	=> array('ap.png', array(
			//			$base->getLang('Supplier\'s Invoice') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
			//			$base->getLang('A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
			//			$base->getLang('A/P Purchasing Consignee')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
			//			$base->getLang('A/P Purchasing SPK') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
			//			$base->getLang('A/P Purchasing Payment') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
			//			$base->getLang('Payment Cheque / Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
			//		)),
					$base->getLang('Hutang')	=> array('payable.png', array(
	        		$base->getLang('Supplier')	=> array('ap.png', array(
						//$base->getLang('Tagihan Supplier') 		=> "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
						$base->getLang('Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_ap&".MYSID,
						$base->getLang('Hutang Konsinyasi')	=> "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
						$base->getLang('Hutang Jasa dan Servis') 		=> "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
						$base->getLang('DP Supplier') 			=> "?mod=finance_ap&cmd=list_finance_dp&".MYSID,
						$base->getLang('Cicilan Hutang') 			=> "?mod=finance_ap&cmd=list_cicilan&".MYSID,
						$base->getLang('Pembayaran Hutang Pembelian') 	=> "?mod=finance_ap&cmd=list_payment&".MYSID,
						$base->getLang('Pembayaran Cek/Giro') 	=> '?mod=payment&cmd=list_giro&' . MYSID,
					)),

					$base->getLang('Jurnal Hutang')	=> array('ap.png', array(
						$base->getLang('Jurnal Hutang (Manual)') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
						$base->getLang('Daftar Jurnal Hutang (Manual)')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					)),
					

					$base->getLang('Dokter')	=> array('ap.png', array(
						$base->getLang('Hutang Dokter') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
						//$base->getLang('Hutang Dokter (BPJS)') 			=> '?mod=doctor_ap&cmd=list_doctor_jaspel&' . MYSID,
						$base->getLang('Pembayaran Hutang Dokter')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
						// $base->getLang('Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_piutang_dokter&' . MYSID,
			            // $base->getLang('Settlement Pengambilan Tunai Dokter') => '?mod=piutang_dokter&cmd=list_settlement_piutang_dokter&' . MYSID,
					)),

				//	$base->getLang('Jurnal A/P')	=> array('ap.png', array(
				//		$base->getLang('Manual Jurnal A/P') 		=> "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
				//		$base->getLang('List Manual Jurnal A/P')	=> "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
				//	)),

				//	$base->getLang('Doctor')	=> array('ap.png', array(
				//		$base->getLang('A/P Doctor') 			=> '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
				//		$base->getLang('A/P Doctor Payment')	=> "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
				//	)),
				)),

				//$base->getLang('Account Receivable')	=> array('receivable.png', array(
				//	$base->getLang('Guarantor') => array('ap.png', array(
				//		$base->getLang('Create A/R Guarantor') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
				//		$base->getLang('Receivable A/R Guarantor') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
				//		$base->getLang('Settlement A/R Guarantor')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
				//		$base->getLang('List Payment A/R Guarantor')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
				//	)),
				$base->getLang('Piutang')	=> array('receivable.png', array(
					$base->getLang('Penjamin') => array('ap.png', array(
						$base->getLang('Pembuatan Tagihan Piutang Penjamin') 			=> "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
	          $base->getLang('Pembayaran Piutang Penjamin') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
	          // start hendri 30-04-2019 #pembayaran piutang bpjs
	          $base->getLang('Pembayaran Piutang Penjamin BPJS') 		=> "?mod=report_company_bill&cmd=ar_company_bill_list_bpjs&".MYSID,
	          // end hendri 30-04-2019 #pembayaran piutang bpjs
						$base->getLang('Daftar Penyelesaian Piutang Penjamin')		=> "?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
						$base->getLang('Daftar Pembayaran Piutang Penjamin')	=> "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
					)),

					$base->getLang('Karyawan') => array('ap.png', array(
						$base->getLang('Penyelesaian Piutang Karyawan') 		=> '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Karyawan')	=> '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
						$base->getLang('Daftar Penyelesaian Piutang Dokter')    => '?mod=cc_process&cmd=list_piutang_pegawai_settled_dokter&' . MYSID, # isal
					)),

					//$base->getLang('Jurnal A/R') => array('ap.png', array(
					//	$base->getLang('Manual Jurnal A/R') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					//	$base->getLang('List Manual Jurnal A/R')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					//	$base->getLang('Data Customer') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					//)),
					$base->getLang('Jurnal Piutang') => array('ap.png', array(
						$base->getLang('Jurnal Piutang (Manual)') 		=> '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
						$base->getLang('Daftar Jurnal Piutang (Manual)')	=> '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
						$base->getLang('Data Pelanggan') 			=> '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					)),
				)),

	    //     $base->getLang('A/P') => array('ap.png',array(//'?mod=finance_ap&' . MYSID,
					// 				$base->getLang('Supplier\'s Invoice') => "?mod=finance_ap&cmd=list_register_invoice&".MYSID,
					// 				$base->getLang('A/P Purchasing') => "?mod=finance_ap&cmd=list_ap&".MYSID,
					// 				$base->getLang('A/P Purchasing SPK') => "?mod=finance_ap&cmd=list_ap_spk&".MYSID,
					// 				$base->getLang('A/P Purchasing Consignee') => "?mod=finance_ap&cmd=list_ap_consignee&".MYSID,
					// 				$base->getLang('A/P Purchasing Payment') => "?mod=finance_ap&cmd=list_payment&".MYSID,
					// 				$base->getLang('Payment Cheque / Giro') => '?mod=payment&cmd=list_giro&' . MYSID,
					// 				$base->getLang('Manual Jurnal A/P') => "?mod=finance_ap&cmd=manual_jurnal_ap&".MYSID,
					// 				$base->getLang('List Manual Jurnal A/P') => "?mod=finance_ap&cmd=list_manual_ap&".MYSID,
					// 				$base->getLang('REPORT AP Purchasing') => array('ap.png', array(
					// 						//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 						//$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 						$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 						$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 						$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// 						//$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 						$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 						//$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 						//$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 						//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 						//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 						$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					// 						$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 						//$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 						$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 						$base->getLang('Report Manual Jurnal AP') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing_po&".MYSID,
					// 						//$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 				)),
					// 				//$base->getLang('A/P Migration') => "?mod=finance_ap&cmd=list_ap_migration&".MYSID,
					// 				//$base->getLang('A/P Reporting') => "?mod=finance_ap&cmd=ap_report_list&".MYSID,
					// 				$base->getLang('A/P Doctor') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&' . MYSID,
					// 				//$base->getLang('A/P Doctor Keuangan') => '?mod=keuangan_doctor_payment&cmd=list_unbilled_keu&' . MYSID,
					// 				$base->getLang('A/P Doctor Payment') => "?mod=doctor_ap&cmd=list_doctor_payment&".MYSID,
					// 				$base->getLang('REPORT AP Dokter') => array('ap.png',
					// 				array(
					// 					//$base->getLang('A/P Doctor')  => '?mod=keuangan_doctor_payment&cmd=report_doctor_fee&' . MYSID,
					// 					$base->getLang('Laporan Jasa Dokter') => "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					// 					$base->getLang('Settlement A/P Doctor') => "?mod=finance_ap&cmd=ap_doctor_settlement_report&".MYSID,
					// 					//$base->getLang('Aging A/P Purchasing') => "?mod=finance_ap&cmd=aging_ap&".MYSID,
					// 					//$base->getLang('Settlement A/P Purchasing') => "?mod=finance_ap&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('Cancelled A/P Purchasing') => "?mod=finance_ap&cmd=list_c_ap&".MYSID,
	    //                   				$base->getLang('Rekap AP Doctor') => "?mod=rekap_ap_dokter&cmd=rekap_share_dokter&".MYSID,
					// 					//$base->getLang('Rekap AP Purchasing') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					// 					$base->getLang('Rekap Jasa Medis (Honor Dokter)') => "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					// 					$base->getLang('Laporan Diskon') => "?mod=finance_ap_laporan_diskon&cmd=laporan_diskon&".MYSID,
					// 					//$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					// 					$base->getLang('Hutang AP DOKTER dengan JAMINAN ASURANSI') => "?mod=rekap_jasa_medis&cmd=hutang_ap_dokter_jaminan&".MYSID,
					// 					//$base->getLang('Share Doctor') => "?mod=finance_ap&cmd=report_share_dokter&".MYSID, Hide by zuli karena hitumgannya masih salah
					// 					//$base->getLang('Pengajuan Pembayaran PBF') => "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
	    //                                                                     //$base->getLang('Laporan Pembayaran') => "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					// 					$base->getLang('Rekening Bank Dokter') => "?mod=rekening_bank_dokter&cmd=rekening_bank_dokter&".MYSID,
					// 					//$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					// 					$base->getLang('Laporan KSO') => "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					// 					$base->getLang('Laporan Honor Dokter Rinci') => "?mod=rekap_ap_dokter&cmd=rinci&".MYSID,
					// 					$base->getLang('Laporan Jasa Perawat') => "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					// 				)),
					// )),
	    //     $base->getLang('A/R') => array('ar.png',array( //'?mod=finance_ar2&cmd=ar_company_bill_list' . MYSID,
					// 				$base->getLang('Create A/R Comp. Bill') => "?mod=report_company_bill&cmd=company_bill_list&".MYSID,
					// 				$base->getLang('Payment A/R Comp. Bill') => "?mod=report_company_bill&cmd=ar_company_bill_list&".MYSID,
					// 				$base->getLang('List Payment A/R Comp. Bill') => "?mod=finance_ar&cmd=list_payment_ar&".MYSID,
	    //                             //DEDE $base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 				$base->getLang('Settlement A/R Comp. Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
	    //                             //LUKI 2010-07-21: belum di cek kebenarannya ...
					// 				//$base->getLang('A/R Reporting')	=>	"?mod=report_company_bill&cmd=ar_report_list&".MYSID,
					// 				//DEDE $base->getLang('Unbill patient')=>'?mod=report_unbill&'.MYSID,
					// 				//DEDE $base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 				//DEDE $base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 				//Aditional Report for Fianance (Antio)	
					// 				//$base->getLang('Report Bill Patient')   => '?mod=bill_report&cmd=bill_report_list&' .MYSID,
					// 				//DEDE $base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 				//DEDE $base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 				$base->getLang('Tambah settlement piutang pegawai') => '?mod=cc_process&cmd=piutang_pegawai_payment_list&' . MYSID,
					// 				$base->getLang('Daftar settlement piutang pegawai') => '?mod=cc_process&cmd=list_piutang_pegawai_settled&' . MYSID,
					// 				//DEDE $base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Piutang Perusahaan') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 				//DEDE $base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             //DEDE $base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					// 				$base->getLang('Manual Jurnal A/R') => '?mod=report_company_bill&cmd=manual_jurnal_ar&'.MYSID,
					// 				$base->getLang('List Manual Jurnal A/R') => '?mod=report_company_bill&cmd=list_jurnal_manual_ar&'.MYSID,
					// 				$base->getLang('Data Costumer') => '?mod=report_company_bill&cmd=data_costumer&'.MYSID,
					// 				$base->getLang('Report New') => array('ap.png',
					// 				array (
					// 					$base->getLang('Laporan Belum Proses Invoice')	=>	"?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Proses Invoice')	=>	"?mod=report_ar&cmd=rep_proses_inv&".MYSID,
	    //                                 $base->getLang('Laporan Pembayaran')	=>	"?mod=report_ar&cmd=rep_pembayaran&".MYSID,
	    //                                 $base->getLang('Aging Piutang dan Per Asuransi ')	=>	"?mod=report_ar&cmd=rep_aging_piutang&".MYSID,
	    //                                 $base->getLang('Laporan Piutang Perbulan dan Tahun')	=>	"?mod=report_ar&cmd=rep_rekap&".MYSID,
					// $base->getLang('Laporan Rekap Piutang Instansi Detail')	=>	"?mod=report_ar&cmd=rep_rekap_history&".MYSID,
					// 	$base->getLang('Laporan Manual Jurnal AR')	=>	"?mod=report_ar&cmd=rep_manual_jurnal_ar&".MYSID,
					// 				)),
	    //                             $base->getLang('Report') => array('ap.png',
					// 				array (
					// 					$base->getLang('A/R Priv. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=settlement_report&".MYSID,
					// 					//$base->getLang('A/R Comp. Settlement Rep.')	=>	"?mod=report_company_bill&cmd=company_settlement_report_edited&".MYSID,
					// 					$base->getLang('Unbill patient')=>'?mod=report_unbill&from=ar&'.MYSID,
					// 					$base->getLang('Unbill Settlement Rep.') => "?mod=report_unbill&cmd=settlement_report&".MYSID,
					// 					$base->getLang('Outstanding bill patient (Private)')=>'?mod=report_osbill&'.MYSID,
					// 					$base->getLang('Outstanding bill patient (Company)') => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					// 					$base->getLang('A/R Comp. Report')   => '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					// 					$base->getLang('A/R Pegawai Report')   => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					// 					$base->getLang('A/R Dokter Report')   => '?mod=report_company_bill&cmd=ar_dr_report&' .MYSID,
					// 					$base->getLang('Rekap Piutang Asuransi') => '?mod=accounting&cmd=lis_rekap_piutang&' . MYSID,
					// 					$base->getLang('Laporan Cancel Company Bill') => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
	    //                             	$base->getLang('Laporan Cancel Receive Payment') => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
										
					// 					//NEW LAPORAN BILL
					// 					#$base->getLang('Outstanding Bill Patient(Private)**') => '?mod=report_unbill&cmd=report_outsanding_bill_uob&'.MYSID,
					// 					#$base->getLang('Laporan Unbill**') => '?mod=report_unbill&cmd=report_unbill_uob&from=ar&'.MYSID,
					// 				)),
					// )),
	        //$base->getLang('Fixed Asset') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
		//							$base->getLang('List Fixed Asset') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
		//							$base->getLang('Add Fixed Asset') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
		//							$base->getLang('Monthly Update Fixed Asset') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
		//							//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
		//							$base->getLang('Fixed Asset Report') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
		//							$base->getLang('Fixed Assets Category') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
		//			)),

		$base->getLang('Aktiva Tetap') => array('fixed_asset.png',array(//'?mod=fixed_asset&' . MYSID,
									$base->getLang('Daftar Aktiva Tetap') => '?mod=fixed_asset&cmd=list_fa&'. MYSID,
									$base->getLang('Tambah Aktiva Tetap (Manual)') => '?mod=fixed_asset&cmd=add_fa&'. MYSID,
									$base->getLang('Penyusutan Aktiva Tetap Per Bulan') => '?mod=fixed_asset&cmd=update_fa&'. MYSID,
									//$base->getLang('Batch Update Fixed Asset') => '?mod=fixed_asset&cmd=update_batch&'. MYSID,
									$base->getLang('Laporan Aktiva Tetap') => '?mod=fixed_asset&cmd=report_fa&'. MYSID,
									$base->getLang('Kategori Aktiva Tetap') => '?mod=fixed_asset&cmd=fa_category_list&'. MYSID,
									$base->getLang('Settings Aktiva Tetap')   => array('kartu_kredit.png',array(
										$base->getLang('Master Perusahaan') => '?mod=fixed_asset&cmd=fa_settings_perusahaan&' . MYSID,
										$base->getLang('Master Gedung') => '?mod=fixed_asset&cmd=fa_settings&' . MYSID,
										$base->getLang('Master Lantai') => '?mod=fixed_asset&cmd=fa_settings_lantai&' . MYSID,
										$base->getLang('Master Lokasi') => '?mod=fixed_asset&cmd=fa_settings_lokasi&' . MYSID,
		        					)),
					)),
	    		$base->getLang('Advance') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Advance Rep.')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),
			/*$base->getLang('Uang Muka') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Pengajuan') => '?mod=advanced&cmd=submission_list&' . MYSID,
									$base->getLang('Pencairan')	=>	'?mod=advanced&cmd=pencairan&' . MYSID,
									$base->getLang('Settlement')	=>	'?mod=advanced&cmd=settlement_report&' . MYSID,
									$base->getLang('Aging Advance')	=>	'?mod=advanced&cmd=advance_aging&' . MYSID,
									$base->getLang('Laporan Uang Muka')	=>	'?mod=advanced&cmd=advance_report&' . MYSID,
					)),*/
	    		$base->getLang('Kas & Bank') =>  array('advance.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Transaksi Baru') => '?mod=petty_cash&cmd=new&' . MYSID,
									$base->getLang('Daftar Transaksi')	=>	'?mod=petty_cash&cmd=list&' . MYSID,
									$base->getLang('Setting Tipe Transaksi')	=>	'?mod=petty_cash&cmd=setup_type&' . MYSID,
									$base->getLang('Setting Buku Kas')	=>	'?mod=petty_cash&cmd=setup_book&' . MYSID,
									$base->getLang('Laporan')	=>	'?mod=petty_cash&cmd=report&' . MYSID,
					)),
	    		/*$base->getLang('Plafon') =>  array('akuntansi.png',array(//'?mod=advanced&' .MYSID,
									$base->getLang('Plafon Pegawai') 			=> '?mod=plafon&cmd=plafon_pegawai&' . MYSID,
									$base->getLang('Reimbursement Plafon')	=>	'?mod=plafon&cmd=reimbursement_plafon_pegawai&' . MYSID,
									$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,
					)),*/

					$base->getLang('CC / Mulipayment')   => array('kartu_kredit.png',array(
									$base->getLang('Tambah settlement CC/Mulipayment') => '?mod=cc_process&cmd=cc_payment_list&' . MYSID,
									$base->getLang('Daftar settlement CC/Mulipayment') => '?mod=cc_process&cmd=list_settlement&' . MYSID,
									$base->getLang('Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&' . MYSID,
	        )),

			
			$base->getLang('Laporan')	=> array('accreport.png', array(
				$base->getLang('Laporan Promo')						=> '?mod=accounting_report&cmd=promo_report&'.MYSID,
/*				$base->getLang('Laporan Piutang') => array('ap.png', array(
					//$base->getLang('Laporan Belum Simpan Transaksi')						=> '?mod=report_unbill&from=ar&'.MYSID,
					//$base->getLang('Laporan Outstanding Bill')	=> '?mod=report_osbill&'.MYSID,
					//$base->getLang('Laporan Outstanding Bill Penjamin') 	=> '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					//$base->getLang('Laporan Outstanding Bill Asuransi') 	=> '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
					//$base->getLang('Laporan Piutang Pegawai')   			=> '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
					$base->getLang('Laporan Belum Simpan Transaksi **')                                             => '?mod=report_unbill&from=ar&'.MYSID,
                                $base->getLang('Laporan Outstanding Bill **')   => '?mod=report_osbill&'.MYSID,
                                $base->getLang('Laporan Outstanding Bill Penjamin **')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
                                //$base->getLang('Laporan Outstanding Bill Asuransi')   => '?mod=accounting&cmd=laporan_piutang_asuransi&' . MYSID,
                                $base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
                                $base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
					
					//$base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
					$base->getLang('Laporan Belum Proses Invoice')							=> "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Proses Invoice')						=> "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
					$base->getLang('Laporan Pembayaran Piutang Penjamin')			=> "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
					//$base->getLang('Laporan Umur Piutang Pasien Penjamin')			=> "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
					$base->getLang('Laporan Pembatalan Proses Invoice') 	=> '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
					$base->getLang('Laporan Pembatalan Pembayaran Penjamin')	=> '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
					$base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,

					//sfii
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID,

					//'<p style="color: red;">'.$base->getLang('Laporan Piutang Perusahaan').'</p>'	=>	'?mod=report_ar&cmd=laporan_piutang_perusahaan_new&' . MYSID,
				)),*/

				$base->getLang('Laporan Piutang Pasien') => array('ap.png', array(
					$base->getLang('Laporan Belum Simpan Transaksi')  => '?mod=report_unbill&from=ar&'.MYSID,
	                $base->getLang('Laporan Outstanding Bill')   => '?mod=report_osbill&'.MYSID,
				)),

				$base->getLang('Laporan Piutang Penjamin') => array('ap.png', array(
                    $base->getLang('Laporan Outstanding Bill Penjamin')  => '?mod=accounting&cmd=laporan_piutang_perusahaan&' . MYSID,
					$base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSID,
                    $base->getLang('Laporan Piutang Perusahaan')=> '?mod=report_company_bill&cmd=ar_company_report&' .MYSID,
                     $base->getLang('Laporan Belum Proses Invoice')                                                  => "?mod=report_ar&cmd=rep_blm_proses_inv&".MYSID,
					$base->getLang('Laporan Umur Piutang Pasien Penjamin') => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
                    $base->getLang('Laporan Pembayaran Piutang Penjamin')  => "?mod=report_ar&cmd=rep_pembayaran&".MYSID,
                  //  $base->getLang('Laporan Umur Piutang Pasien Penjamin')                  => "?mod=report_ar&cmd=rep_aging_piutang&ftid=",
//                                 $base->getLang('Laporan Proses Invoice')                                                => "?mod=report_ar&cmd=rep_proses_inv&".MYSIDi,
                    $base->getLang('Laporan Pembatalan Proses Invoice')     => '?mod=report_company_bill&cmd=cancel_ar_company_bill_list&'.MYSID,
                    $base->getLang('Laporan Pembatalan Pembayaran Penjamin')        => '?mod=report_company_bill&cmd=cancel_ar_receive_payment_list&'.MYSID,
                    $base->getLang('Laporan Summary Plafon') => '?mod=report_company_bill&cmd=summary_plafon&'.MYSID,
					$base->getLang('Lap. Umur Piutang ( Tanggal Terima )') => '?mod=report_ar&cmd=aging_ar_tanggal_terima&'.MYSID,
					$base->getLang('Laporan Transaksi Plafon')	=>	'?mod=plafon&cmd=laporan_plafon_pegawai&' . MYSID, //sfii
                )),

                // $base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				//	$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
				$base->getLang('Laporan Piutang Pegawai') => array('ap.png', array(
				 $base->getLang('Laporan A/R Pegawai/Dokter Report **') => '?mod=report_company_bill&cmd=ar_pegawai_report_new&'.MYSID,
				$base->getLang('Laporan Piutang Pegawai')                       => '?mod=report_company_bill&cmd=ar_pegawai_report&' .MYSID,
			)),
				// )),
				$base->getLang('Laporan Piutang Kartu Kredit') => array('ap.png', array(
					$base->getLang('Laporan Outstanding Credit Card Control Account') => '?mod=report_company_bill&cmd=report_outstanding_cc&'.MYSID,
				)),

				$base->getLang('Laporan Hutang Dokter') => array('ap.png', array(
					$base->getLang('Laporan Jasa Medis Dokter') 			=> "?mod=rekap_ap_dokter&cmd=laporan_jasa_dokter&".MYSID,
					$base->getLang('Laporan Jasa Medis Dokter (Detail)')	=> "?mod=rekap_jasa_medis&cmd=rinci&".MYSID,
					$base->getLang('Laporan Fee KSO') 						=> "?mod=finance_ap&cmd=laporan_kso&".MYSID,
					$base->getLang('Laporan Pajak Penghasilan Dokter')		=> "?mod=rekap_ap_dokter&cmd=laporan_ap_dokter_new&".MYSID,
					$base->getLang('Laporan Pengajuan Pembayaran Dokter')	=> "?mod=rekap_jasa_medis&cmd=lap_rekap_jasa_medis&".MYSID,
					$base->getLang('Laporan Tindakan Pasien')				=> '?mod=report_per_day_keu&cmd=rekap_tindakan_pasien&' . MYSID,
					$base->getLang('Laporan Kunjungan Pasien')				=> '?mod=laporan_poliklinik_keuangan&' . MYSID,
					$base->getLang('Laporan Visite Dokter')					=> '?mod=rekap_ap_dokter&cmd=visite_dokter&' . MYSID,
					$base->getLang('Aging AP Dokter') 						=> "?mod=accounting_report&cmd=utang_dokter&".MYSID,
					//					$base->getLang('Aging AP Dokter Belum Verifikasi') 		=> "?mod=accounting_report&cmd=utang_dokter_belum_proses&".MYSID,
					$base->getLang('Laporan Aging Dokter Belum Verifikasi **')	=> '?mod=accounting_report&cmd=utang_dokter_belum_proses&' . MYSID,
				$base->getLang('Laporan Aging Dokter Sudah Verifikasi **')	=> '?mod=accounting_report&cmd=utang_dokter_sudah_proses&' . MYSID,
					$base->getLang('Laporan Jasa Perawat') 					=> "?mod=finance_ap&cmd=laporan_jasa_perawat&".MYSID,
					$base->getLang('Laporan Perubahan Dokter Unit Penunjang') => "?mod=finance_ap&cmd=laporan_perubahan_dokter_unit_penunjang&".MYSID,
				)),

				$base->getLang('Laporan Hutang Pembelian') 				=> array('ap.png', array( // andri faj
				//					$base->getLang('Hutang Belum Diproses') 				=> "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID, // andri faj
					$base->getLang('Laporan Hutang Belum Proses AP Purchasing **')                   => "?mod=accounting_report&cmd=utang_supplier_belum_proses&".MYSID,						
					$base->getLang('Umur Hutang Pembelian') 				=> "?mod=finance_ap&cmd=aging_ap&".MYSID, // andri faj
					$base->getLang('Umur Hutang Pembelian (Tgl Penerimaan)') 				=> "?mod=finance_ap&cmd=aging_ap&from=terima&".MYSID, // andri faj
					// $base->getLang('Cancel A/P Purchasing') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID,
					// $base->getLang('Report Supplier Invoice') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					//$base->getLang('Laporan Tagihan Suplier') 			=> "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID, // andri faj
					// $base->getLang('Report Duedate For A/P Payment')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID,
					$base->getLang('Laporan Hutang Jatuh Tempo')	=> "?mod=finance_ap_report&cmd=pengajuan_pemby_pbf&".MYSID, // andri faj
					// $base->getLang('Report A/P Payment') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID,
					$base->getLang('Laporan Pembayaran Hutang') 				=> "?mod=finance_ap_report&cmd=laporan_pembayaran&".MYSID, // andri faj
					//$base->getLang('Report AP Purchasing')				=> "?mod=finance_ap&cmd=ap_purchasing_report&".MYSID,
					//$base->getLang('Report AP Purchasing') => "?mod=finance_ap&cmd=ap_purchasing_report_new&".MYSID,
					$base->getLang('Rekap Hutang Pembelian') => "?mod=rekap_ap_purchasing&cmd=rekap_ap_purchasing&".MYSID,
					$base->getLang('Laporan Tukar Faktur') => "?mod=finance_ap_report&cmd=laporan_tukar_faktur&".MYSID,
					$base->getLang('Pembatalan Hutang Pembelian') 			=> "?mod=finance_ap&cmd=list_c_ap&".MYSID, // andri faj 
					$base->getLang('Report Barang Konsinyasi') => "?mod=finance_ap&cmd=report_konsinyasi&".MYSID,
					$base->getLang('Report Penjualan Barang') => "?mod=report_penjualan&cmd=laporan_penjualan_barang&".MYSID,
				)),

				$base->getLang('Laporan DP Pasien') => '?mod=accounting_report&cmd=ar_deposit_new&'.MYSID,
				$base->getLang('Laporan Edit Dokter dan Share Jasa Medis Dokter') 	=> "?mod=rekap_ap_dokter&cmd=laporan_edit_dokter&".MYSID,
				$base->getLang('Laporan Pendapatan')  => "?mod=accounting_report&cmd=report_pendapatan_new&".MYSID,
				$base->getLang('Laporan Pendapatan New')  => "?mod=report_pop&cmd=report_pendapatan&".MYSID,
			)),

	        #$base->getLang('Custom Report') => array('custom_report.png','?mod=finance_custom_report&' . MYSID),
	        $base->getLang('Settings')=> array('setup.png',array(//'?mod=keuangan_setup&' . MYSID,
									$base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
									$base->getLang('Mata Uang') => '?mod=currency_rate&cmd=list&' . MYSID,
									$base->getLang('Periode Akuntansi') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
									$base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
									$base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
									$base->getLang('Budget COA') => '?mod=currency_rate&cmd=budget_coa&' . MYSID,
									$base->getLang('Kategori COA') => '?mod=item_kategori_coa&cmd=setup_coa&' . MYSID,
									//$base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
									//$base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
									//$base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
									//$base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
	                //ngga kepake
									//$base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,

				$base->getLang('Profit / Cost Center')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Profit / Cost Center')	=> '?mod=keuangan_cmd&cmd=cost_center_setup&' . MYSID,
	                $base->getLang('Anggaran Cost Center')			=> '?mod=report_company_bill&cmd=budget_cost_center&' . MYSID,
	        	)),
				$base->getLang('Setup POS Neraca') => '?mod=keuangan_cmd&cmd=setup_pos_neraca&' . MYSID,
				$base->getLang('Setup Pos Rugi Laba')    => '?mod=keuangan_cmd&cmd=setup_pos_rugi_laba&' . MYSID,
				$base->getLang('CashFlow')	=> array('kartu_kredit.png',array(
					$base->getLang('Setting Arus Kas') 		=> '?mod=accounting&cmd=setup_cashflow&' . MYSID,
	                $base->getLang('Kelompok Arus Kas') 		=> '?mod=accounting&cmd=cashflow_group_list&' . MYSID,
					$base->getLang('Cashflow - COA Mapping')	=> '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
	        	)),

				//$base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,
				$base->getLang('BANK') => '?mod=keuangan_setup&cmd=setup_keuangan_bank&' . MYSID, //by icep 160412

	            $base->getLang('Group Beban')	=> array('kartu_kredit.png',array(
					$base->getLang('Setup Group Beban')			=> '?mod=accounting&cmd=setup_group_beban&' . MYSID,
	                $base->getLang('Mapping COA Group Beban')	=> '?mod=accounting&cmd=mapping_coa_group_beban&' . MYSID,
	        	)),
			)),
	        //$base->getLang('Costing') => '?mod=cost_accounting&' . MYSID,
	        //$base->getLang('Lap. Keuangan') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
	       //$base->getLang('Setup System')=> '?mod=keuangan_setup_system&cmd=list_special_trans&' . MYSID,
	        #$base->getLang('Pemb. Perawat') => '?mod=keuangan_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
	        //$base->getLang('Unit Penunjang') => '?mod=keuangan_pendapatan&' . MYSID,
	        //$base->getLang('Lap. Operasional') => '?mod=report_keuangan&' . MYSID,
	        //$base->getLang('Bill Patient') => '?mod=keuangan_patient&cmd=bill_status_patient_list&' . MYSID,
			#$base->getLang('Penata Rek.') => '?mod=penata_rekening&cmd=nurse_station&' . MYSID
			//$base->getLang('Proses Kartu Kredit')   => '?mod=cc_process&cmd=cc_payment_list&' .MYSID,
	    );
    	}

    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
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

  /** tambahan fungsi accounting, masuk ke sini supaya
      class accounting tidak berubah jadi bisa portabel
  */
  
  function sub_accounting_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Akuntansi'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
            //$base->getLang('Auto Journal') => '?mod=keuangan_gl&cmd=bill_to_journal&' . MYSID,
      $base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
      $base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
      //$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
      //$base->getLang('List Transaksi') => '?mod=accounting&cmd=account_inquiries&' . MYSID,
      $base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
      //$base->getLang('Periode Akunting') => '?mod=accounting&cmd=list_acc_periode&' . MYSID,
      $base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
      $base->getLang('Search Journal (Detail)') => '?mod=accounting&cmd=list_journal_detail&' . MYSID,
      $base->getLang('Cashflow Journal Review') => '?mod=accounting&cmd=list_cashflow_journal&' . MYSID,
      $base->getLang('Cashflow COA Mapping') => '?mod=accounting&cmd=cashflow_coa_map&' . MYSID,
      $base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
      $base->getLang('Cheque') => '?mod=payment&cmd=list_giro&' . MYSID,
      //$base->getLang('COA') => '?mod=accounting&cmd=list_coa&' . MYSID,
      //$base->getLang('Mandatory COA') => '?mod=accounting&cmd=list_mandatory_coa&' . MYSID,
/*
      $base->getLang('A/P') => '?mod=accounting&cmd=ap&' . MYSID,
      $base->getLang('A/R') => '?mod=accounting&cmd=ar&' . MYSID,
      $base->getLang('List Pembayaran A/R') => '?mod=accounting&cmd=list_ar&' . MYSID,
*/
      );


    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
	{
		$tpl->assign(array(
			'Tipe_Account'		=>$base->getLang('Account Type'),
			'Tambah_COA_Baru'	=>$base->getLang('tambah coa baru'),
			'Tampilkan'			=>$base->getLang('tampil'),
			));
	}
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_accounting_menu_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Akuntansi'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
            //$base->getLang('Auto Journal') => '?mod=keuangan_gl&cmd=bill_to_journal&' . MYSID,
      $base->getLang('Manual Journal') => '?mod=accounting&cmd=manual_journal_nonadmin&' . MYSID,
      $base->getLang('Overview Ledger') => '?mod=keuangan_gl&type=accounting&cmd=overview_ledger_list&' . MYSID,
      //$base->getLang('Overview Ledger') => '?mod=accounting&cmd=overview_bs&' . MYSID,
      //$base->getLang('List Transaksi') => '?mod=accounting&cmd=account_inquiries&' . MYSID,
      $base->getLang('Report') => '?mod=accounting_report&cmd=mainpage&' . MYSID,
      //$base->getLang('Periode Akunting') => '?mod=accounting&cmd=list_acc_periode&' . MYSID,
      $base->getLang('Search Transaction') => '?mod=accounting&cmd=list_manual_journal&' . MYSID,
      $base->getLang('Posting') => '?mod=accounting&cmd=search_to_post&' . MYSID,
      //$base->getLang('COA') => '?mod=accounting&cmd=list_coa&' . MYSID,
      //$base->getLang('Mandatory COA') => '?mod=accounting&cmd=list_mandatory_coa&' . MYSID,
/*
      $base->getLang('A/P') => '?mod=accounting&cmd=ap&' . MYSID,
      $base->getLang('A/R') => '?mod=accounting&cmd=ar&' . MYSID,
      $base->getLang('List Pembayaran A/R') => '?mod=accounting&cmd=list_ar&' . MYSID,
*/
      );


    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
	{
		$tpl->assign(array(
			'Tipe_Account'		=>$base->getLang('Account Type'),
			'Tambah_COA_Baru'	=>$base->getLang('tambah coa baru'),
			'Tampilkan'			=>$base->getLang('tampil'),
			));
	}
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_setup_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->Assign('SUBMODULE',$base->getLang('Setup'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
            //$base->getLang('Auto Journal') => '?mod=keuangan_gl&cmd=bill_to_journal&' . MYSID,
      $base->getLang('(Un)Lock COA') => '?mod=keuangan_setup&cmd=lock_unlock_group&' . MYSID,
      $base->getLang('Currency') => '?mod=currency_rate&cmd=list&' . MYSID,
      $base->getLang('Periode Akunting') => '?mod=keuangan_setup&cmd=list_acc_periode&' . MYSID,
      $base->getLang('COA') => '?mod=keuangan_setup&cmd=list_coa&' . MYSID,
      $base->getLang('Mandatory COA') => '?mod=keuangan_setup&cmd=list_mandatory_coa&' . MYSID,
      $base->getLang('Budget COA') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_coa&' . MYSID,
      $base->getLang('Item Category COA') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=setup_coa_kel_brg&' . MYSID,
      $base->getLang('Item Category') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=mst_barang&' . MYSID,
      $base->getLang('Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=dept_cost_center&' . MYSID,
      $base->getLang('Budget Cost Center') => '?mod=autogen&realmod=keuangan&cmd=list&tblname=budget_cost_center&' . MYSID,
      $base->getLang('GL Coding') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=gl_voucher_coding&' . MYSID,
      $base->getLang('Set CashFlow') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=accounting_cashflow_rep&' . MYSID,      
      $base->getLang('BANK') => '?mod=autogen&cmd=list&realmod=keuangan&tblname=bank&' . MYSID,      
      //$base->getLang('Kode Transaksi') => '?mod=keuangan_setup_system&cmd=master_transaction&' . MYSID,
      );


    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/


  function sub_overview_ledger_list ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('overview_ledger_list.html');
    $tpl->defineDynamicBlock(array('row'));
    
    //general
    $lists[] = array(
      'MOD' => 'mod=accounting&cmd=overview_bs',
      'TITLE' => $base->getLang('General Overview Ledger'),
      'SID' => MYSID);
      
    $lists[] = array(
      'MOD' => 'mod=accounting&cmd=overview_bs_faster',
      'TITLE' => $base->getLang('General Overview Ledger WITHOUT Other Info (EXCEL ONLY)'),
      'SID' => MYSID);  

    $lists[] = array(
      'MOD' => 'mod=accounting&cmd=overview_bs&reptype=simple',
      'TITLE' => $base->getLang('General Overview Ledger (No Subtotal, Faster, with custom Options)'),
      'SID' => MYSID);

    
    /*
    //list 
    $lists[] = array(
      'MOD' => 'mod=accounting&cmd=overview_reg_performance',
      'TITLE' => $base->getLang('Performance Per Registration'),
      'SID' => MYSID);
    */

    foreach ($lists as $k=>$v)
    {
      $tpl->assignDynamic('row',$v);
      $tpl->parseConcatDynamic('row');
    }

    $this->tpl = $tpl;
  }/*}}}*/

//================ BILL TO JOURNAL =================

  //masukin data akutansi dari kegiatan operasional
  function sub_bill_to_journal($base,$max_num = 50,$backdate = 0)/*{{{*/
  {
    //$base->db->debug = true;
    //todo: buat tabel untuk lihat log error2 saat proses
    //todo: tb payment untuk apotik
    //todo: tb transaksi untuk apotik
    
    $tpl = $base->_get_tpl('one_var.html');
    
    $sql_limit = '';
    //$max_num = max row to process
    if ($max_num > 0) //limit
    {
      $sql_limit = " LIMIT $max_num";
    }

    //sqls

    //bill_patient_row
    //special treatment for pemakaian alat, 
    //karena biaya alat,dokter,bahan dijadikan satu transaksi
    $sql_bill_patient_row = "
            FROM bill_patient_row a JOIN regpatient b ON (a.regpid=b.regpid) 
            JOIN gl_master_trans c ON (a.gmtid=c.gmtid) 
            LEFT JOIN insurance_firm d ON (a.ifirm_id=d.ifirm_id) 
            LEFT JOIN gl_master_trans e ON (d.gmtid_payment=e.gmtid)
            WHERE 
            (a.is_acc_done IS NULL OR a.is_acc_done <> 't')
            AND b.is_discharged='t'
            AND a.bphid<>12
            AND (a.amount>0 OR a.discount>0)
            AND DATE(b.discharge_date) <= DATE(NOW())-$backdate";
            //AND DATE(b.discharge_date) = DATE(NOW())";

    $sql_bill_patient_payment = "
            FROM bill_patient_payment a 
            JOIN bill_patient c ON (a.bpid=c.bpid) 
            JOIN regpatient b ON (b.regpid=c.regpid) 
            LEFT JOIN gl_master_trans d ON (a.gmtid=d.gmtid)
            WHERE 
            (a.is_acc_done IS NULL OR a.is_acc_done <> 't')
            AND b.is_discharged='t' 
            AND DATE(b.discharge_date) <= DATE(NOW())-$backdate";
            //AND DATE(b.discharge_date) = DATE(NOW())";

    $sql_bill_patient_deposit = "
      FROM bill_patient_deposit a
      LEFT JOIN gl_master_trans d ON (a.gmtid=d.gmtid)
      LEFT JOIN insurance_firm c ON (a.cc_id=c.ifirm_id AND c.ftid=6)
      WHERE
      (a.is_acc_done IS NULL OR a.is_acc_done <> 't')";
      //AND DATE(a.deposit_date) <= DATE(NOW())-$backdate";

    $sql_bill_patient_payback = "
      FROM bill_patient_payback a
      WHERE
      (a.is_acc_done IS NULL OR a.is_acc_done <> 't')";

    /**include di bill_patient_row
    $sql_pembayaran_reg = "
      FROM pembayaran a JOIN transaksi b ON (a.kode_trans=b.kode_trans)
      JOIN regpatient c ON (b.noreg=c.regpid)
      WHERE c.is_discharged='t' 
      AND b.is_paketrawat='t'
      AND DATE(c.discharge_date)<=DATE(NOW())-$backdate
      AND (a.is_acc_done IS NULL OR a.is_acc_done <> 't')";
    */
      
    $sql_pembayaran_free = "
      FROM pembayaran a JOIN transaksi b ON (a.kode_trans=b.kode_trans)
      LEFT JOIN insurance_firm c ON (a.company_id=c.ifirm_id)
      LEFT JOIN system_gmt e ON (e.keyname='cash_apotik')
      LEFT JOIN gl_master_trans d ON (d.gmtid=e.gmtid)
      LEFT JOIN mst_login g ON (a.nama_user=g.nama_user)
      LEFT JOIN gl_master_trans f ON (f.gmtid=c.gmtid_payment)
      WHERE (b.noreg IS NULL OR b.is_paketrawat='f')
      AND (a.is_acc_done IS NULL OR a.is_acc_done <> 't')";

    //SEMUA DATA PASIEN YG SUDAH KELUAR $backdate HARI YG LALU AKAN DI PROSES
    
    //proses sekarang?
    if ($this->get_var('donow') == 'yes')
    {

      $sqls = array();
      $tmpnum = 0;

      
      //todo: g/l askes
      //semua biaya masuk ke piutang pelayanan dulu
      //================PROSES bill_patient_row/*{{{*/
      $sql = "SELECT a.bprid,a.bphid,a.gmtid,a.amount,a.discount,a.potongan,
                a.description,a.regpid,mylpad(a.regpid,10,'0') AS txtlpad,
                a.modify_id,coalesce(a.create_id,0) as create_id,
                a.input_date,coalesce(a.bpid,0) AS bpid,a.ifirm_id,a.bill_type,
                c.coaid,c.coaid_pos,
                c.bal_coaid,c.bal_coaid_pos,c.gmtdesc,
                d.gmtid_payment,e.gmtdesc AS firm_gmtdesc,
                e.coaid AS firm_coaid,e.coaid_pos AS firm_coaid_pos,
                e.bal_coaid AS firm_bal_coaid,e.bal_coaid_pos AS firm_bal_coaid_pos
              $sql_bill_patient_row $sql_limit";

      $rs = $base->dbquery($sql);

      while (!$rs->EOF)
      {
        $tmpnum++;
        $addtxt = '';
        if ($rs->fields['bphid']==2) $addtxt = " ({$rs->fields['description']})";
        $amount = $rs->fields['amount']+$rs->fields['discount']+$rs->fields['potongan'];
        if ($amount > 0)
        {
          if ($rs->fields['modify_id'] == '') $rs->fields['modify_id'] = 0;
          if ($rs->fields['create_id'] == '') $rs->fields['create_id'] = 0;
          //gl_trans
          $sql = "INSERT INTO gl_trans (regpid,gttid,description,trans_date,is_posted,modify_id,create_id,gmtid,reff_id,bpid) VALUES 
            ({$rs->fields['regpid']},4,'{$rs->fields['gmtdesc']} $addtxt reg. {$rs->fields['txtlpad']}','{$rs->fields['input_date']}','f',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['gmtid']},{$rs->fields['bprid']},{$rs->fields['bpid']})";
          $sqls[] = $sql;
          
          //gl_transdetail
          if ($rs->fields['coaid_pos']=='D')
          {
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$amount},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$amount})";
            $sqls[] = $sql;
          }
          else
          {
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$amount},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$amount})";
            $sqls[] = $sql;
          }
        }

        //patient perusahaan
        if (($rs->fields['discount']>0) && ($rs->fields['firm_coaid']=='') && ($rs->fields['ifirm_id']!=''))
        {
          //cek: kalo perusahaan ga punya gmtid, 
          //tapi punya parent perusahaan penjamin, make gmtid parentnya ...
          $sql = "SELECT 
                    b.gmtid_payment,e.gmtdesc AS firm_gmtdesc,
                    e.coaid AS firm_coaid,e.coaid_pos AS firm_coaid_pos,
                    e.bal_coaid AS firm_bal_coaid,
                    e.bal_coaid_pos AS firm_bal_coaid_pos
                  FROM gl_master_trans e, insurance_firm b
                  WHERE e.gmtid=b.gmtid_payment AND b.ifirm_id=c.parent_firm AND c.ifirm_id={$rs->fields['ifirm_id']}";
          $rsg = $base->dbquery($sql,$sql);
          if (!$rsg->EOF)
          {
            $rs->fields['firm_coaid'] = $rsg->fields['firm_coaid'];
            $rs->fields['firm_bal_coaid'] = $rsg->fields['firm_bal_coaid'];
            $rs->fields['firm_gmtdesc'] = $rsg->fields['firm_gmtdesc'];
            $rs->fields['firm_coaid_pos'] = $rsg->fields['firm_coaid_pos'];
            $rs->fields['firm_bal_coaid_pos'] = $rsg->fields['firm_bal_coaid_pos'];
          }
        }
        
        //patient perusahaan
        if (($rs->fields['discount']>0) && ($rs->fields['firm_coaid']!=''))
        {
          //================A/R payment
          //gl_trans
          $sql = "INSERT INTO gl_trans (regpid,gttid,description,trans_date,is_posted,modify_id,create_id,gmtid) VALUES ({$rs->fields['regpid']},4,'{$rs->fields['firm_gmtdesc']} reg. {$rs->fields['txtlpad']}','{$rs->fields['input_date']}','f',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['gmtid_payment']});";
          $sqls[] = $sql;

          //gl_transdetail
          if ($rs->fields['firm_coaid_pos']=='D')
          {
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['firm_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['discount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['firm_bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['discount']})";
            $sqls[] = $sql;
          }
          else
          {
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['firm_bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['discount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rs->fields['firm_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['discount']})";
            $sqls[] = $sql;
          }

        }
        elseif (($rs->fields['discount']>0) && ($rs->fields['ifirm_id']==''))
        {
          //print_r($rs->fields);exit;
          //TODO:log ME !!!...
        }

        //F.O.C / discount
        if (($rs->fields['potongan']>0))
        {
          $rsg = null;
          if ($rs->fields['bill_type']=='f') //F.O.C
          {
            $sql = "SELECT a.* FROM gl_master_trans a, system_gmt b
                    WHERE a.gmtid=b.gmtid AND b.keyname='kasir_foc'";
            $rsg = $base->dbquery($sql);
          }
          elseif ($rs->fields['bill_type']=='d') //discount
          {
            $sql = "SELECT a.* FROM gl_master_trans a, system_gmt b
                    WHERE a.gmtid=b.gmtid AND b.keyname='kasir_discount'";
            $rsg = $base->dbquery($sql);
          }

          if ($rsg && !$rsg->EOF)
          {

            //gl_trans
            $sql = "INSERT INTO gl_trans (regpid,gttid,description,trans_date,is_posted,modify_id,create_id,gmtid) VALUES ({$rs->fields['regpid']},9,'{$rsg->fields['gmtdesc']} reg. {$rs->fields['txtlpad']}','{$rs->fields['input_date']}','f',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rsg->fields['gmtid']});";
            $sqls[] = $sql;

            //gl_transdetail
            if ($rsg->fields['coaid_pos']=='D')
            {
              $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rsg->fields['coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['potongan']},0)";
              $sqls[] = $sql;
              
              $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rsg->fields['bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['potongan']})";
              $sqls[] = $sql;
            }
            else
            {
              $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rsg->fields['bal_coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['potongan']},0)";
              $sqls[] = $sql;
              
              $sql = "INSERT INTO gl_transdetail (bprid,gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES ({$rs->fields['bprid']},currval('gl_trans_gltid_seq'),{$rsg->fields['coaid']},'{$rs->fields['input_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['potongan']})";
              $sqls[] = $sql;
            }

          }
        }
        
        //update bill_patient_row
        $sql = "UPDATE bill_patient_row SET is_acc_done='t' WHERE bprid={$rs->fields['bprid']}";
        $sqls[] = $sql;
        $rs->moveNext();
      }
      /*}}}*/

      
      //check dulu: kalo lebih dari limit ya ga usah ...
      if ($tmpnum < $max_num)
      {
        
      //================PROSES bill_patient_payment/*{{{*/
      $sql = "SELECT a.bpayid,a.bpid,a.amount,a.pay_date,a.gmtid,
                coalesce(a.create_id,0) AS create_id,
                coalesce(a.modify_id,0) AS modify_id,
                b.regpid,mylpad(b.regpid,10,'0') AS txtlpad,
                d.coaid,d.coaid_pos,
                d.bal_coaid,d.bal_coaid_pos,d.gmtdesc
              $sql_bill_patient_payment  $sql_limit";
      $rs = $base->dbquery($sql);
      while ((!$rs->EOF) && ($tmpnum < $max_num))
      {
        $tmpnum++;
        if (($rs->fields['amount'] > 0) && ($rs->fields['coaid'] != ''))
        {
          $sql = "INSERT INTO gl_trans (bpid,regpid,gttid,description,trans_date,is_posted,modify_id,create_id,gmtid,reff_id) VALUES ({$rs->fields['bpid']},{$rs->fields['regpid']},6,'{$rs->fields['gmtdesc']} reg. {$rs->fields['txtlpad']}','{$rs->fields['pay_date']}','f',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['gmtid']},{$rs->fields['bpayid']})";
          $sqls[] = $sql;

          //gl_transdetail
          if ($rs->fields['coaid_pos']=='D')
          {
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['pay_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['pay_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
            $sqls[] = $sql;
          }
          else
          {
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['pay_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['pay_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
            $sqls[] = $sql;
          }

        }
        elseif (($rs->fields['amount'] > 0) && ($rs->fields['coaid'] == ''))
        {
          //todo: log me!!!
        }
        

        //update bill_patient_payment
        $sql = "UPDATE bill_patient_payment SET is_acc_done='t' WHERE bpayid={$rs->fields['bpayid']}";
        $sqls[] = $sql;

        $rs->moveNext();
      }/*}}}*/

      }


    //test: di skip dulu
    //if (1==2)
    //{
      //check dulu: kalo lebih dari limit ya ga usah ...
      if ($tmpnum < $max_num)
      {

      //================PROSES bill_patient_deposit/*{{{*/
      $sql = "SELECT a.bpdid,a.pid,a.amount,a.deposit_date,a.gmtid,
              a.cc_id,a.cc_number,c.ifirm_name,
              coalesce(a.create_id,0) AS create_id,
              coalesce(a.modify_id,0) AS modify_id,
              mylpad(a.pid,6,'0') AS txtlpad,
              d.coaid,d.coaid_pos,
              d.bal_coaid,d.bal_coaid_pos,d.gmtdesc
              $sql_bill_patient_deposit $sql_limit";
  
      //echo $sql;
      $rs = $base->dbquery($sql);
      while ((!$rs->EOF) && ($tmpnum < $max_num))
      {
        $tmpnum++;
        if (($rs->fields['amount'] > 0) && ($rs->fields['coaid'] != ''))
        {
          $addtxt = '';
          //todo: kalo uang muka dari CC ...
          if ($rs->fields['cc_id'] != '' && $rs->fields['cc_number'] != '')
          {
            $addtxt = " CC# {$rs->fields['cc_number']} {$rs->fields['ifirm_name']}";
          }
          $sql = "INSERT INTO gl_trans (gttid,description,trans_date,is_posted,modify_id,create_id,gmtid,reff_id) VALUES (7,'{$rs->fields['gmtdesc']} pid. {$rs->fields['txtlpad']} $addtxt','{$rs->fields['deposit_date']}','f',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['gmtid']},{$rs->fields['bpdid']})";
          $sqls[] = $sql;

          //gl_transdetail
          if ($rs->fields['coaid_pos']=='D')
          {
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['deposit_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['deposit_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
            $sqls[] = $sql;
          }
          else
          {
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['bal_coaid']},'{$rs->fields['deposit_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
            $sqls[] = $sql;
            
            $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},'{$rs->fields['deposit_date']}',{$rs->fields['modify_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
            $sqls[] = $sql;
          }

          
        }

        //update bill_patient_deposit
        $sql = "UPDATE bill_patient_deposit SET is_acc_done='t' WHERE bpdid={$rs->fields['bpdid']}";
        $sqls[] = $sql;

        $rs->moveNext();
        
      }/*}}}*/
          
      }


      //check dulu: kalo lebih dari limit ya ga usah ...
      if ($tmpnum < $max_num)
      {

        //================PROSES bill_patient_payback/*{{{*/
        $sql = "SELECT a.*,mylpad(a.pid,6,'0') AS txtlpad 
          $sql_bill_patient_payback $sql_limit";
        $rs = $base->dbquery($sql);

        $sql = "SELECT b.* FROM system_gmt a,gl_master_trans b 
          WHERE a.keyname='kbl_um' AND a.gmtid=b.gmtid";
        $rsg = $base->dbquery($sql);
        
        while ((!$rs->EOF) && (!$rsg->EOF) && ($tmpnum < $max_num))
        {
          $tmpnum++;

          if (($rs->fields['amount'] > 0))
          {
            $sql = "INSERT INTO gl_trans (gttid,description,trans_date,is_posted,modify_id,create_id,gmtid,reff_id) VALUES (8,'{$rsg->fields['gmtdesc']} pid. {$rs->fields['txtlpad']} {$rs->fields['ket']}','{$rs->fields['payback_date']}','f',{$rs->fields['create_id']},{$rs->fields['create_id']},{$rsg->fields['gmtid']},{$rs->fields['bppid']})";
            $sqls[] = $sql;

            //gl_transdetail
            if ($rsg->fields['coaid_pos']=='D')
            {
              $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rsg->fields['coaid']},'{$rs->fields['payback_date']}',{$rs->fields['create_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
              $sqls[] = $sql;
              
              $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rsg->fields['bal_coaid']},'{$rs->fields['payback_date']}',{$rs->fields['create_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
              $sqls[] = $sql;
            }
            else
            {
              $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rsg->fields['bal_coaid']},'{$rs->fields['payback_date']}',{$rs->fields['create_id']},{$rs->fields['create_id']},{$rs->fields['amount']},0)";
              $sqls[] = $sql;
              
              $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$rsg->fields['coaid']},'{$rs->fields['payback_date']}',{$rs->fields['create_id']},{$rs->fields['create_id']},0,{$rs->fields['amount']})";
              $sqls[] = $sql;
            }

          }
          elseif (($rs->fields['amount'] > 0) && ($rsg->fields['coaid'] == ''))
          {
            //todo: log me!!!
          }

          //update bill_patient_payback
          $sql = "UPDATE bill_patient_payback SET is_acc_done='t' WHERE bppid={$rs->fields['bppid']}";
          $sqls[] = $sql;
          
          $rs->moveNext();
        }/*}}}*/
        
      }

    
      //check dulu: kalo lebih dari limit ya ga usah ...
      if ($tmpnum < $max_num)
      {

      //================PROSES pembayaran (pasien luar)/*{{{*/
        $sql = "SELECT a.*,'' AS txtlpad, c.gmtid_payment,
        b.no_resep,
        d.gmtid AS cash_gmtid,
        d.coaid,d.coaid_pos, d.bal_coaid,d.bal_coaid_pos,d.gmtdesc,
        f.coaid AS cc_coaid,f.coaid_pos AS cc_coaid_pos,
        f.bal_coaid AS cc_bal_coaid,f.bal_coaid_pos AS cc_bal_coaid_pos,
        f.gmtdesc AS cc_gmtdesc,
        g.pid AS mypid
        $sql_pembayaran_free $sql_limit";
        //echo $sql;exit;
        $rs = $base->dbquery($sql);

        while ((!$rs->EOF) && ($tmpnum < $max_num))
        {
          $tmpnum++;
          //tipe bayar
          if ($rs->fields['pay_type']==1)//cash
          {
            $mygmtid = $rs->fields['cash_gmtid'];
            $mycoaid = $rs->fields['coaid'];
            $mybal_coaid = $rs->fields['bal_coaid'];
            $ket = $rs->fields['gmtdesc'] . " {$rs->fields['no_resep']}";
          }
          elseif ($rs->fields['pay_type']==2) //CC
          {
            $mygmtid = $rs->fields['gmtid_payment'];
            $mycoaid = $rs->fields['cc_coaid'];
            //balcoaid ambil dari cash_apotik
            $mybal_coaid = $rs->fields['bal_coaid'];
            $ket = 'Pembayaran Apotik CC#' . $rs->fields['cc_number'] . ' ' . $rs->fields['cc_gmtdesc'] . " {$rs->fields['no_resep']}";
            //dobel cek
            if ($rs->fields['cc_coaid_pos'] == $rs->fields['bal_coaid_pos'])
            {
              echo "<br><font color=red>WARNING: C.O.A gltrans tidak cocok, check {$rs->fields['gmtdesc']} dan {$rs->fields['cc_gmtdesc']}</font><br>";
              $rs->moveNext();
              continue;
            }
          }
          else//perusahaan??
          {
            $mygmtid = '';
            $mycoaid = '';
            $mybal_coaid = '';
            $ket = '';
          }

          //check
          if ($mygmtid == '')
          {
            $rs->moveNext();
            continue;
          }

          $sql = "INSERT INTO gl_trans (gttid,description,trans_date,is_posted,modify_id,create_id,gmtid,reff_id) VALUES (10,'{$ket}','{$rs->fields['tanggal']}','f',{$rs->fields['mypid']},{$rs->fields['mypid']},{$mygmtid},{$rs->fields['id_pembayaran']})";
          $sqls[] = $sql;

          //default
          $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$mycoaid},'{$rs->fields['tanggal']}',{$rs->fields['mypid']},{$rs->fields['mypid']},{$rs->fields['jumlah']},0)";
          $sqls[] = $sql;
              
          $sql = "INSERT INTO gl_transdetail (gltid,coaid,trans_date,modify_id,create_id,debet,credit) VALUES (currval('gl_trans_gltid_seq'),{$mybal_coaid},'{$rs->fields['tanggal']}',{$rs->fields['mypid']},{$rs->fields['mypid']},0,{$rs->fields['jumlah']})";
          $sqls[] = $sql;

          $sql = "UPDATE pembayaran SET is_acc_done='t' WHERE id_pembayaran={$rs->fields['id_pembayaran']}";
          $sqls[] = $sql;

          $rs->moveNext();
        }/*}}}*/
        
      }

      
    //}//test skip


    //disable dulu ....
    if (2==1)
    {
       //check dulu: kalo lebih dari limit ya ga usah ...
      if (count($sqls) < $max_num)
      {

      //================PROSES pembayaran (pasien dalam)/*{{{*/
        $sql = "SELECT a.*,mylpad(b.no_reg,10,'0') AS txtlpad 
                $sql_pembayaran_reg $sql_limit";

        $sql = "SELECT b.* FROM system_gmt a,gl_master_trans b 
          WHERE a.keyname='kbl_um' AND a.gmtid=b.gmtid";
        $rsg = $base->dbquery($sql);
        
        while (!$rs->EOF && !$rsg->EOF)
        {
          $rs->moveNext();
        }/*}}}*/
        
      }
    }//disable dulu ...

   


    //$base->db->debug = true;
    //print('<pre>');
    //print_r($sqls);
    //print('</pre>');
    //die();
      //================executes .../*{{{*/
      if (count($sqls) > 0)
      {
        $base->db->beginTrans();
        $base->kcfg['soft_error'] = true;
        $ok = true;
        foreach ($sqls as $k=>$v)
        {
          //echo $v . "<br>\r\n";
          if ($ok)
            $ok = $base->dbquery($v);
          else
            break;
        }
      
        if ($ok)
        {
          $base->db->commitTrans();
        }
        else
        {
          $errmsg = 'ERROR: ' . $base->db->errorMsg() . ':'.$v;
          $base->db->rollbackTrans();
        }
        $base->kcfg['soft_error'] = false;
      }/*}}}*/

    }
    
    
    //bill_patient_row
    $sql = "SELECT COUNT(a.bprid) $sql_bill_patient_row";
    $bprnum = $base->dbGetOne($sql);
    //echo $bprnum . " ($sql) ". ' //bill_patient_row <br>';

    //bill_patient_payment
    $sql = "SELECT COUNT(a.bpayid) $sql_bill_patient_payment";
    $bprnum += $base->dbGetOne($sql);
    //echo $bprnum . ' //bill_patient_payment <br>';

    //test: di skip dulu
    ///*
      
    //bill_patient_deposit
    $sql = "SELECT COUNT(bpdid) $sql_bill_patient_deposit";
    $bprnum += $base->dbGetOne($sql);
    //echo $bprnum . ' //bill_patient_deposit <br>';

    //bill_patient_payback
    $sql = "SELECT COUNT(bppid) $sql_bill_patient_payback";
    $bprnum += $base->dbGetOne($sql);
    //echo $bprnum . ' //bill_patient_payback <br>';

    //pembayaran (pasien bebas)
    $sql = "SELECT COUNT(id_pembayaran) $sql_pembayaran_free";
    $bprnum += $base->dbGetOne($sql);
    //echo $bprnum . ' //pembayaran (pasien bebas) <br>';

    //*///test skip


    //disable dulu ....
    if (2==1)
    {
    //pembayaran (pasien dalam)
    $sql = "SELECT COUNT(id_pembayaran) $sql_pembayaran_reg";
    $bprnum += $base->dbGetOne($sql);
    //echo $bprnum . '<br>';
    //echo $sql;
    }//disable dulu ....

    $tpl->assign('ONE',"<font color=red>$errmsg</font><br><br><strong>".$base->getLang('Proses ini akan melakukan input journal akuntansi')."<br>
        ".$base->getLang('berdasar dari data billing secara otomatis')."<br>
        
        ".$base->getLang('Jumlah data yang belum di proses sekarang').": <font color='red'>{$bprnum}<?font><br><br>
        <form name='frm' id='frm' action='?mod=keuangan_gl&cmd=bill_to_journal&donow=yes&".MYSID."' method='POST'>
        <input type=button class=buttons value='".$base->getLang('Proses Auto Journal')."' onClick=\"if (confirm('".$base->getLang('Lakukan Auto Journal')." ?')) frm.submit();\">
        </form>
        ");


    $this->tpl = $tpl;
  }/*}}}*/

  //sama dengan sub_bill_to_journal tp ga ada limit
  //url= "?mod=auto_bill_to_journal&donow=yes
  function sub_auto_bill_to_journal($base)/*{{{*/
  {
    $cek = $this->get_var('donow');
    if ($cek == 'yes')
    {
      $this->sub_bill_to_journal($base,-1);
      echo 'OK';exit;
    }
    exit;
  }/*}}}*/

  function sub_trash_expired_item ($base)/*{{{*/
  {
    $sql = "SELECT d.otoritas_d, b.kode_brg,b.kode_brg_asli
    ,b.nama_brg,a.exp_date,a.jumlah,b.kode_satuan
    ,a.kode_gk,a.id_stok,a.tgl_stok,b.hargaratarata
    FROM stok_gudang_kecil a, mst_barang b, mst_kel_brg c, mst_otoritas_d d
    WHERE a.kode_brg=b.kode_brg AND b.kel_brg=c.kel_brg 
    AND a.kode_gk=d.kode_otoritas_d
    AND COALESCE(a.isold,'f')='f' AND DATE(a.exp_date) < DATE(NOW())
    AND a.jumlah <> 0
    ORDER BY a.kode_gk";

    $rsx = $base->dbquery("SELECT * FROM adjusment_gk WHERE 1=2");
    $rs = $base->dbquery($sql);
    $sqli = array();
    while (!$rs->EOF)
    {
      $a = array();
      $a['tgl_adj'] = '2008-07-27 23:59:59';
      $a['kode_brg'] = $rs->fields['kode_brg'];
      $a['tgl_stok'] = $rs->fields['tgl_stok'];
      $a['exp_date'] = $rs->fields['exp_date'];
      $a['jumlah_stok'] = $rs->fields['jumlah'];
      $a['adjusment'] = $rs->fields['jumlah']*-1;
      $a['selisih'] = $a['adjusment'];
      $a['keterangan'] = 'Expired Date Adjustment';
      $a['kode_gk'] = $rs->fields['kode_gk'];
      $a['real_stok'] = 0;
      $a['stock_akhir'] = 0;
      $a['hargaratarata'] = $rs->fields['hargaratarata'];
      $a['id_stok'] = $rs->fields['id_stok'];
      $a['create_id'] = 1;
      $a['modify_id'] = 1;
      $a['isold'] = 't';
      $sqli[] = $base->db->getInsertSQL($rsx,$a);
      $sqli[] = "UPDATE stok_gudang_kecil SET jumlah=0 WHERE id_stok={$rs->fields['id_stok']}";
      $rs->moveNext();
    }
    //print_r($sqli);
    $base->array_trans_execute($sqli);



  }/*}}}*/
  //----------------------------------------------------------
  
  function sub_download_budget($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');
    $tpl = $base->_get_tpl('setup_tarif_poly.html');
    $mode = $this->get_var('mode');

    $ttid = $this->get_var('ttid',0);
    $fgid = $this->get_var('fgid',0);
    $did = intval($this->get_var('did'));

    if ($mode=='download')
    {
      $csv = new Bs_CsvUtil;
      $deptname = $base->dbGetOne("SELECT name_short FROM poly_list WHERE did=".intval($did));
      $fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
      $ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="Tariff '.$deptname.'.csv"');

      $separator = "\t";
      //line1=header
      $hdr = array("TTID","TARIFF TYPE","FGID","FIRM GROUP","DID","POLYNAME");
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
      $hdr = array($ttid,$ttname,$fgid,$fgname,$did,$deptname);
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";

      //kelas
      $hdr = $hdr2 = array();
      $hdr[] = "ID#";
      $hdr[] = "CODE";
      $hdr[] = "NAME";
      $hdr2 = array("","","");
      $sql = "SELECT hcid,class_name FROM hotel_class ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $kelas = array();
      while (!$rs->EOF)
      {
        $hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
        $hdr[] = '';
        $hdr[] = '';
        $hdr[] = '';
        $hdr[] = '';
        $hdr2[] = 'Doctor Cost';
        $hdr2[] = 'Services Cost';
        $hdr2[] = 'Other Cost';
        $hdr2[] = 'Hospital Revenue';
        $hdr2[] = 'TOTAL PRICE';
        $rs->moveNext();
      }
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
      echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";


      $sql = "
        SELECT
        b.ptiid,b.tdkcode,b.tdkname
        FROM poly_list a
        JOIN poly_tdk_sub d ON (a.did=d.did)
        JOIN poly_tdk_list b ON (d.ptsid=b.ptsid)
        --ORDER BY b.tdkcode
        WHERE a.did=$did ORDER BY b.ptiid
        ";
      $rs = $base->dbQuery($sql);
      $arr = array();
      while (!$rs->EOF)
      {
        $arr = array($rs->fields['ptiid'],$rs->fields['tdkcode'],$rs->fields['tdkname']);
        //cari detail harga yg sdh ada per kalas
        $sql = "SELECT tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs FROM hotel_class a 
            LEFT JOIN poly_tdk_tarif b ON (a.hcid=b.hcid AND ptiid={$rs->fields['ptiid']} AND fgid={$fgid} AND ttid={$ttid}) 
            ORDER BY a.hcid";
        $rs2 = $base->dbquery($sql);
        while (!$rs2->EOF)
        {
          $arr[] = $rs2->fields['cost_dr'];
          $arr[] = $rs2->fields['cost_jp'];
          $arr[] = $rs2->fields['cost_other'];
          $arr[] = $rs2->fields['sales_rs'];
          $arr[] = $rs2->fields['tarif_tdk'];
          $rs2->moveNext();
        }

        echo $csv->arrayToCsvString($arr,$separator)."\r\n";
        $rs->moveNext();
      }


      exit;
    }
    elseif ($mode == 'upload')
    {
      $bs = new Bs_CsvUtil;
      $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      $fp = @fopen($files[0]['tmp_name'],'r');
      if (!$fp)
      {
        return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
        //htmldie('Can not open '.htmlentities($files[0]['tmp_name']));
      }

      $alldata = array();
      
      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();

      $sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
      $i = 0;
      $kelas = array();
      $ok = true;
      while (!feof($fp))
      {
        $str = rtrim(fgets($fp,16384));
        $csv = $bs->csvArrayToArray(array($str),$sep);
        if ($i == 0) //check for separator first and other rewuirement
        {
          if (count($csv[0]) < 6)//separatornya salah
          {
            $old_csv = $csv;
            $sep = ';';
            $csv = $bs->csvArrayToArray(array($str),$sep);
            //check again
            if (count($csv[0]) < 6)
            {
              $old_csv = $csv;
              $sep = ',';
              $csv = $bs->csvArrayToArray(array($str),$sep);
              //check again
              if (count($csv[0]) < 6)
              {
                return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
              }
            }
          }
          //valid?
          if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
          if (strtoupper(rtrim($csv[0][2]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
          $i++;continue;//skip header
        }
        elseif ($i==1) //header content
        {
          $ttid = $csv[0][0];
          $fgid = $csv[0][2];
          $did = $csv[0][4];

          $sql = "SELECT a.* FROM poly_tdk_tarif a,poly_tdk_list b, poly_tdk_sub c
            WHERE a.fgid=$fgid AND a.ttid=$ttid AND a.ptiid=b.ptiid AND b.ptsid=c.ptsid AND c.did=$did";
          $rsall = $base->dbquery($sql);
          while (!$rsall->EOF)
          {
            $key = $rsall->fields['ttid'].'-'.$rsall->fields['fgid'].'-'.$rsall->fields['ptiid'].'-'.$rsall->fields['hcid'];
            $alldata[$key] = $rsall->fields['pttid'];
            $rsall->moveNext();
          }

          $i++;continue;//skip header
        }
        elseif ($i==2)//blank
        {
          $i++;continue;//skip header
        }
        elseif ($i==3)//detail header 
        {
          //cari ID hcid
          for ($n=3;;$n+=5)
          {		  		
              if ($csv[0][$n]=='') break;
              $_kelas = explode(':',$csv[0][$n]);
              $kelas[$n] = $_kelas[1];
          }
          $i++;continue;//skip header
        }
        elseif ($i==4)//detail header2
        {
          $i++;continue;//skip header
        }
        if ($csv[0][0]==''){$i++;continue;}
        
        /**PAU: di edit aja
        //cleaning up
        $sql = "DELETE FROM poly_tdk_tarif WHERE ptiid={$csv[0][0]}
            AND fgid={$fgid} AND ttid={$ttid}";
        //echo $sql . "<br>\r\n";
        if ($ok) $ok = $base->dbquery($sql);
        else return $this->rollback_and_error_page($base,"CLEANING ERROR");
        */

        

        //$base->db->debug = true;
        foreach($kelas as $n=>$hcid)
        {
          $tarif = floatval($csv[0][$n+4]);
          $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
		  
          if ($total > 0) $tarif = $total;
          if ($tarif > 0)
          {
            $osql = $sql;
            $key = $ttid.'-'.$fgid.'-'.$csv[0][0].'-'.$hcid;
            if ($alldata[$key] != '') //update
            {
              $sql = "UPDATE poly_tdk_tarif SET modify_id=".$_SESSION['userdata']->pid.", 
                modify_time=NOW(), tarif_tdk=$tarif, cost_dr=".floatval($csv[0][$n]).", 
                cost_jp=".floatval($csv[0][$n+1]).", cost_other=".floatval($csv[0][$n+2]).",
                sales_rs=".floatval($csv[0][$n+3])." WHERE pttid={$alldata[$key]}";
                 
                //jika kode tindakan = 'DEL' maka dinonaktifkan kalo kode tindakan = 1 aktifkan lagi
                if ($csv[0][1]=='DEL') $sql_update_desc = "UPDATE poly_tdk_list set is_del = TRUE where ptiid = ".$csv[0][0];
								else $sql_update_desc = "UPDATE poly_tdk_list set tdkname = '". $csv[0][2]."', billname = '". $csv[0][2]."',tdkcode = '".$csv[0][1]."', is_del = FALSE where ptiid = ".$csv[0][0];
                
                
            }
            else //new
            {
              $sql = "INSERT INTO poly_tdk_tarif (ptiid,hcid,ttid,fgid,create_id,modify_id,tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs) VALUES ({$csv[0][0]},$hcid,$ttid,$fgid,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$tarif,".floatval($csv[0][$n]).",".floatval($csv[0][$n+1]).",".floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).")";
            }
            if ($ok) $ok = $base->dbquery($sql);
            else return $this->rollback_and_error_page($base,"INSERT ERROR $osql");
          //echo $sql ."<br>\r\n";
          }
        }
        
        $oks = $base->dbquery($sql_update_desc);
        
      }	 
      if ($ok) {echo "<b>OK.</b>"; $ok = $base->db->commitTrans();}
      else return $this->rollback_and_error_page($base,"UPDATE ERROR");
    }

    //company
    $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
    $rs = $base->dbQuery($sql);
    $ctipe = $rs->getMenu2('fgid',$fgid,false,0);

    //tipe tariff
    $sql = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
    $rs = $base->dbQuery($sql);
    $ttipe = $rs->getMenu2('ttid',$ttid,false,0);

    //poly
    $sql = "SELECT name_short,did FROM poly_list ORDER BY name_short";
    $rs = $base->dbQuery($sql);
    $ptipe = $rs->getMenu2('did',$did,false,0);

    $tpl->assign(array(
      'TTIPE'   => $ttipe,
      'CTIPE'   => $ctipe,
      'PTIPE'   => $ptipe,
    ));


    $this->tpl = $tpl;
  }  /*}}}*/

	function sub_cost_center_setup($base)
  {
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=setup_cost_center.xls');
			$tpl = $base->_get_tpl('cost_center_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

			$this->no_format_money = true;
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('cost_center_prn.html');
		} else {
			$tpl = $base->_get_tpl('cost_center.html');
		}

		$page=$this->get_var('page',0);
        $tpl->defineDynamicBlock('row');
        #$base->db->debug = true;

	$header_print = $this->temp_kop_surat($base);
        $header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
          'header_print' => ($is_print == 'yes') ?  $header_print : '',
	  'header_excel' => ($is_excel == 'yes') ? $header_excel : '',
        ));

        $dcccode = trim($this->get_var('dcccode'));
        
        $dccname = trim($this->get_var('dccname'));
        
        if($dcccode!='') $add_filter = " AND a.dcccode='$dcccode'";
        
        if($dccname!='') $add_filter .=" AND lower(a.dccname) LIKE lower('%$dccname%')";

        // if($this->get_var('tipe')!= '')
        // {
        // 	if($this->get_var('tipe') == '1')
        // 	{
        // 		$add_filter .=" AND a.tipe = '1'";
        // 	}
        // 	elseif($this->get_var('tipe') == '2')
        // 	{
        // 		$add_filter .=" AND a.tipe is null";
        // 	}
        // 	else
        // 	{
        // 		$add_filter .= "";
        // 	}
        // }

        if ($this->get_var('tipe') == 1)
        	$add_filter .= " AND a.tipe = '1'";
        elseif ($this->get_var('tipe') == 2)
        	$add_filter .= " AND a.tipe = '2'";

		$sql = "SELECT dcccode,dccname,a.dccid, 
                      CASE WHEN a.tipe='1' THEN 'Profit Center' ELSE 'Cost Center' END AS tipe,a.tipe as cas,
					b.group_name, c.kategori_name
				FROM dept_cost_center a
				LEFT JOIN dept_cost_center_group b ON a.dccgid = b.dccgid
				LEFT JOIN dept_cost_center_kategori c ON a.dcckid = c.dcckid
				WHERE  1=1 $add_filter
                ORDER BY dcccode";
		//$rs=$base->dbQuery($sql);
               
		// add---------------
		$p = new TeraNavbar($base,'page');
        
		if($is_excel || $is_print) {
			$rs= $base->dbquery($sql);
		} else {
			// echo "<pre>".$sql."</pre>";
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$base->kcfg['maxnum'] = 60;
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		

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
		$tpl->assign(array(
							'TITLE' => 'Profit / Cost Center',
              'SID' => MYSID,
              'sdcccode' => $dcccode,
              'sdccname' => $dccname,
              'sel0'=> ($this->get_var('tipe') == 0) ? 'selected' : '',
              'sel1'=> ($this->get_var('tipe') == 1) ? 'selected' : '',
              'sel2'=> ($this->get_var('tipe') == 2) ? 'selected' : '',
        ));
        
        if($rs->EOF) $tpl->assign('row','<tr><td colspan="5">Data tidak ditemukan</td></tr>'); 
        
		$i=1;
		while(!$rs->EOF)
		{	
			
			$hapus="<a href='?mod=keuangan_cmd&cmd=delete_cost_center_setup&".MYSID."&dccid=".$rs->fields['dccid']."' onClick='if (confirm(\'Delete this row ?\')) {return true;} else { return false;}'><img border=0 src='images/delete.gif' title='DELETE'></a>";
			$edit="<a href='?mod=keuangan_cmd&cmd=cost_center_setup_edit&mode=edit&".MYSID."&dccid=".$rs->fields['dccid']."'><img border=0 src='images/edit_modify.gif' title='EDIT'></a>";
			$tpl->assignDynamic('row',array(
				'NO'			=> ($page*$base->kcfg['maxnum'])+$i,
				'CODE'			=> $rs->fields['dcccode'],
				'COST_CENTER'	=> $rs->fields['dccname'],
				'COA'			=> $rs->fields['coa'],
                'vtipe'         => $rs->fields['tipe'],
				'ACTION'		=> $edit.'&nbsp; &nbsp;'.$hapus,
				'GROUP_NAME'=> $rs->fields['group_name'],
				'KATEGORI_NAME'=> $rs->fields['kategori_name'],
			));
			
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->movenext();
		}
		$this->tpl=$tpl;
  }
  
  
  function sub_cost_center_setup_old($base)
  {
		$tpl = $base->_get_tpl('cost_center.html');
		$page=$this->get_var('page',0);
		$sql = "SELECT dcccode,dccname,text_sum(c.coacode||' ') AS coa,a.dccid 
				FROM dept_cost_center a 
				LEFT JOIN cost_center_coa b ON (a.dccid=b.dccid) 
				LEFT JOIN gl_coa c ON (b.coaid=c.coaid) 
				WHERE  1=1 GROUP BY dcccode,dccname,a.dccid ORDER BY dcccode";
		//$rs=$base->dbQuery($sql);
		// add---------------
		$p = new TeraNavbar($base,'page');
		$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
		
		$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		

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
		$tpl->assign('SID',MYSID);
		$tpl->defineDynamicBlock('row');
		$i=1;
		while(!$rs->EOF)
		{
			$hapus="<a href='?mod=keuangan_cmd&cmd=delete_cost_center_setup&".MYSID."&dccid=".$rs->fields['dccid']."' onClick='if (confirm(\'Delete this row ?\')) {return true;} else { return false;}'><img border=0 src='images/delete.gif' title='DELETE'></a>";
			$edit="<a href='?mod=keuangan_cmd&cmd=cost_center_setup_edit&mode=edit&".MYSID."&dccid=".$rs->fields['dccid']."'><img border=0 src='images/edit_modify.gif' title='EDIT'></a>";
			$tpl->assignDynamic('row',array(
				'NO'			=>($page*$base->kcfg['maxnum'])+$i,
				'CODE'			=>$rs->fields['dcccode'],
				'COST_CENTER'	=>$rs->fields['dccname'],
				'COA'			=>$rs->fields['coa'],
				'ACTION'		=>$edit.'&nbsp; &nbsp;'.$hapus,
			));
			
			$tpl->parseConcatDynamic('row');
			$i++;
			$rs->movenext();
		}
		$this->tpl=$tpl;
  }

  	function sub_cost_center_setup_edit ($base) /*{{{*/
  	{
		$tpl = $base->_get_tpl('cost_center_addedit.html');

		$mode = $this->get_var('mode');
		$dccid = $this->get_var('dccid');

		$sqlg = "SELECT group_name, dccgid FROM dept_cost_center_group ORDER BY group_name";
		$rsg = $base->dbQuery($sqlg);

		$sqlk = "SELECT kategori_name, dcckid FROM dept_cost_center_kategori ORDER BY kategori_name";
    $rsk = $base->dbQuery($sqlk);

		if ($mode == 'edit')
		{
			$sql = "SELECT dcccode, dccname, tipe, dccid, dccgid,dcckid FROM dept_cost_center WHERE dccid = ".$dccid;
			$rs = $base->dbQuery($sql);

			$tpl->assign(array(
				'DCID'		=> $dccid,
				'DCCODE'	=> $rs->fields['dcccode'],
				'DCNAME'	=> $rs->fields['dccname'],
				'MODE'		=> $mode,
				'tipe'		=> $rs->fields['tipe'],
                'sel1'      => ($rs->fields['tipe'] == '1') ? 'selected="selected"' : '',
                'sel2'      => ($rs->fields['tipe'] == '2') ? 'selected="selected"' : '',
                'CBGCC'		=> $rsg->getMenu2('dccgid', $rs->fields['dccgid'], true, false, 0, 'class="textbox" id="dccgid"'),
								'CBKCC'   => $rsk->getMenu2('dcckid', $rs->fields['dcckid'], true, false, 0, 'class="textbox" id="dcckid"'),
			));
		}
		else
		{
			$tpl->assign(array(
				'DCID'		=> "",
				'DCCODE'	=> "",
				'DCNAME'	=> "",
				'MODE'		=> $mode,
                'sel1'      => '',
                'sel2'      => '',
                'CBGCC'		=> $rsg->getMenu2('dccgid', '', true, false, 0, 'class="textbox" id="dccgid"'),
								'CBKCC'   => $rsk->getMenu2('dcckid', '', true, false, 0, 'class="textbox" id="dcckid"'),

			));
		}

		$this->tpl = $tpl;
  	} /*}}}*/

  	function sub_cost_center_setup_edit_act ($base) /*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  		$base->db->BeginTrans();

		$dccid = $this->get_var('dccid', 0);
		$mode = $this->get_var('mode');
		$dcccode = $this->get_var('dcccode');
		$dccname = $this->get_var('dccname');
        $tipe = $this->get_var('tipe', '1');
        $dccgid = $this->get_var('dccgid');
				$dcckid = $this->get_var('dcckid');
        $userid = $_SESSION['userdata']->pid;

        $record = array();
        $record['dcccode'] 	= $dcccode;
        $record['dccname'] 	= $dccname;
        $record['tipe']		= $tipe;
        $record['dccgid'] 	= $dccgid ? $dccgid : NULL;
				$record['dcckid']   = $dcckid ? $dcckid : NULL;

		if ($mode == 'edit')
		{
			$record['modify_id']	= $userid;
	        $record['modify_time'] 	= 'NOW()';
        
			$sql = "SELECT * FROM dept_cost_center WHERE dccid = ".$dccid;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);
		}
		else
		{
			$record['create_id'] = $record['modify_id'] = $userid;

			$sql = "SELECT * FROM dept_cost_center WHERE 1 = 2";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $record);
		}

		$ok = $base->dbQuery($newsql);

		if ($base->db->debug) {
			$base->db->RollbackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok)
			$base->db->CommitTrans();
		else
			$base->db->RollbackTrans();

		die("<script>window.location.replace('?mod=keuangan_cmd&cmd=cost_center_setup&".MYSID."');</script>");
  	} /*}}}*/

  function sub_cost_center_setup_edit_old($base)
  {
		$mode = $this->get_var('mode');
		$dccid =$this->get_var('dccid');
		$tpl = $base->_get_tpl('cost_center_addedit.html');
		
		if($mode == 'edit')
		{
			$sql="SELECT dcccode,dccname FROM dept_cost_center WHERE  dccid='".$dccid."'";
			$rs=$base->dbQuery($sql);
			$tpl->assign(array(
				'DCID'		=> $dccid,
				'DCCODE'	=> $rs->fields['dcccode'],
				'DCNAME'	=> $rs->fields['dccname'],
				'MODE'		=> $mode
			));
		}
		else
		{
			$tpl->assign(array(
				'DCID'		=> "",
				'DCCODE'	=> "",
				'DCNAME'	=> "",
				'MODE'		=> $mode
			));
		}
		
		$this->tpl=$tpl;
  }

  function sub_cost_center_setup_edit_act_old($base)
  {
		$dccid=$this->get_var('dccid');
		$mode=$this->get_var('mode');
		$dcccode=$this->get_var('dcccode');
		$dccname=$this->get_var('dccname');
		if($mode=='edit')
		{
			$base->dbQuery("UPDATE dept_cost_center SET dcccode ='".$dcccode."',dccname='".$dccname."' WHERE  dccid='".$dccid."'");
		}
		else
		{
			$base->dbQuery("INSERT INTO dept_cost_center (dcccode,dccname) VALUES ('".$dcccode."','".$dccname."')");
		}
		$sql="SELECT dcccode,dccname FROM dept_cost_center WHERE  dccid='".$dccid."'";
		die("<script>window.location.replace('?mod=keuangan_cmd&cmd=cost_center_setup&".MYSID."');</script>");
  }
  
  function sub_delete_cost_center_setup($base)
  {
		$dccid=$this->get_var('dccid');
		$sql="DELETE FROM dept_cost_center WHERE  dccid='".$dccid."'";
		$base->dbQuery($sql);
		die("<script>window.location.replace('?mod=keuangan_cmd&cmd=cost_center_setup&".MYSID."');</script>");
  }
  //-----------------------------------------------------------

  function sub_setup_pos_neraca($base){

     $tpl = $base->_get_tpl('setup_pos_neraca.html');

     $tpl->defineDynamicBlock('row');

     $rs = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid>0 ORDER BY urutan");

     if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');

     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['kode_na'].' '.$rs->fields['nama_na'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;
        $tpl->assignDynamic('row',array(
            'urutan' => $rs->fields['urutan'],
            'kode' => $rs->fields['kode_na'],
            'nama' => $space.$nama,
            'ppnid' => $rs->fields['ppnid']
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }
     $this->tpl = $tpl;
  }

  function sub_proses_setup_neraca($base){

     $tpl = $base->_get_tpl('proses_setup_neraca.html');

     $ppnid = $this->get_var('ppnid',-100);

     $rs = $base->dbQuery("SELECT * FROM pos_na WHERE ppnid=$ppnid");

     $tpl->assign(array(
        'ppnid' => $ppnid,
        'kode_na' => $rs->fields['kode_na'],
        'nama_na' => $rs->fields['nama_na'],
        'urutan' => $rs->fields['urutan'],
        'level' => $rs->fields['level'],
        'checked1' => ($rs->fields['is_header']=='t')?'checked="checked"':'',
        'checked2' => ($rs->fields['is_header']=='f')?'checked="checked"':'',

     ));
     $this->tpl = $tpl;
  }


  function sub_save_setup_neraca($base){

      $ppnid = $this->get_var('ppnid',-100);
      $kode_na = $this->get_var('kode_na');
      $nama_na = $this->get_var('nama_na');
      $is_header = $this->get_var('is_header','f');
      $level = $this->get_var('level','0');
      $urutan = $this->get_var('urutan');
//      $base->db->debug = true;
      if($ppnid=='-100')
        $rs = $base->dbQuery("INSERT INTO pos_na(kode_na, nama_na, is_header, level, urutan) VALUES('$kode_na','$nama_na','$is_header',$level,$urutan)");
      else
        $rs = $base->dbQuery("UPDATE pos_na SET kode_na='$kode_na', nama_na='$nama_na', is_header='$is_header', level='$level',urutan=$urutan WHERE ppnid=$ppnid");

      if($rs)
        die('<script>alert("Sukses !");window.location.replace("?mod=keuangan_cmd&cmd=setup_pos_neraca");</script>');
      else
        die('<script>alert("GAGAL !");window.location.replace("?mod=keuangan_cmd&cmd=proses_setup_neraca&pplid='.$ppnid.'");</script>');

  }

  function sub_setup_pos_rugi_laba($base){

     $tpl = $base->_get_tpl('setup_pos_rugi_laba.html');

     $tpl->defineDynamicBlock('row');

     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid>0 ORDER BY urutan");

     if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');

     while(!$rs->EOF)
     {
	$space = '&nbsp;&nbsp;&nbsp;&nbsp;';
	$space = str_repeat($space,$rs->fields['level']);
	$nama = $rs->fields['kode_pl'].' '.$rs->fields['nama_pl'];
	$nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;
	$tpl->assignDynamic('row',array(
	    'urutan' => $rs->fields['urutan'],
	    'kode' => $rs->fields['kode_pl'],
	    'nama' => $space.$nama,
	    'header' => ($rs->fields['is_header'] == 't') ? 'Ya' : 'Tidak',
	    'pendapatan' => ($rs->fields['is_pendapatan'] == 't') ? 'Ya' : 'Tidak',
	    'parent_pos' => ($rs->fields['pplid_total'] != '') ? $base->dbGetOne("SELECT nama_pl FROM pos_pl WHERE pplid = ".$rs->fields['pplid_total']) : '',
	    'pos_rekap'	=> ($rs->fields['pplrid'] != '') ?  $base->dbGetOne("SELECT nama FROM pos_pl_rekap WHERE pplrid = ".$rs->fields['pplrid']) : '',
	    'pplid' => $rs->fields['pplid']
	));

	$tpl->parseConcatDynamic('row');
	$rs->movenext();
     }
     $this->tpl = $tpl;
  }

  function sub_proses_setup_rugi_laba($base){

     $tpl = $base->_get_tpl('proses_setup_rugi_laba.html');

     $pplid = $this->get_var('pplid',-100);

     $rs = $base->dbQuery("SELECT * FROM pos_pl WHERE pplid=$pplid");

     $rs_pos = $base->dbquery("SELECT nama_pl,pplid from pos_pl where is_header = 't' ORDER BY urutan ASC");
     $cb_pos = $rs_pos->getMenu2('pplid_total',$rs->fields['pplid_total'], true, false,0, 'class="textbox" id="pplid_total"');

     $rs_pos_rekap = $base->dbquery("SELECT nama,pplrid from pos_pl_rekap where 1=1 ORDER BY urutan ASC");
     $cb_pos_rekap = $rs_pos_rekap->getMenu2('pplrid',$rs->fields['pplrid'], true, false,0, 'class="textbox" id="pplrid"');

     $tpl->assign(array(
	'pplid' => $pplid,
	'kode_pl' => $rs->fields['kode_pl'],
	'nama_pl' => $rs->fields['nama_pl'],
	'urutan' => $rs->fields['urutan'],
	'level' => $rs->fields['level'],
	'checked1' => ($rs->fields['is_header']=='t')?'checked="checked"':'',
	'checked2' => ($rs->fields['is_header']=='f')?'checked="checked"':'',
	'vchecked1' => ($rs->fields['is_pendapatan']=='t')?'checked="checked"':'',
        'vchecked2' => ($rs->fields['is_pendapatan']=='f')?'checked="checked"':'',
	'CB_POS'	=> $cb_pos,
	'CB_REKAP'	=> $cb_pos_rekap,
	'disp_header' => $rs->fields['is_header']=='f' ? '' : 'none',

     ));
     $this->tpl = $tpl;
  }

  function sub_save_setup_rugi_laba($base){

      $pplid = $this->get_var('pplid',-100);
      $kode_pl = $this->get_var('kode_pl');
      $nama_pl = $this->get_var('nama_pl');
      $is_header = $this->get_var('is_header','f');
      $is_pendapatan = $this->get_var('is_pendapatan','f');
      $level = $this->get_var('level');
      $urutan = $this->get_var('urutan');
      $pplid_total = $this->get_var('pplid_total',0);
      $pplrid = $this->get_var('pplrid',0);
      //if($this->S['userdata']->pid == 1)$base->db->debug = true;
      if($pplid=='-100')
	$rs = $base->dbQuery("INSERT INTO pos_pl(kode_pl, nama_pl, is_header, level, urutan, pplid_total ,pplrid ,is_pendapatan) VALUES('$kode_pl','$nama_pl','$is_header',$level,$urutan,$pplid_total,$pplrid,'$is_pendapatan')");
      else
	$rs = $base->dbQuery("UPDATE pos_pl SET kode_pl='$kode_pl', nama_pl='$nama_pl', is_header='$is_header', level='$level',urutan=$urutan,pplid_total=$pplid_total,pplrid=$pplrid, is_pendapatan='$is_pendapatan' WHERE pplid=$pplid");

      if($rs)
      	die('<script>alert("Sukses !");window.location.replace("?mod=keuangan_cmd&cmd=setup_pos_rugi_laba");</script>');
      else
	die('<script>alert("GAGAL !");window.location.replace("?mod=keuangan_cmd&cmd=proses_setup_rugi_laba&pplid='.$pplid.'");</script>');

  }

function sub_setup_pos_rugi_laba_rekap($base){

     $tpl = $base->_get_tpl('setup_pos_rugi_laba_rekap.html');

     $tpl->defineDynamicBlock('row');

     $rs = $base->dbQuery("SELECT * FROM pos_pl_rekap WHERE pplrid > 0 ORDER BY urutan");

     if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');

     while(!$rs->EOF)
     {
        $space = '&nbsp;&nbsp;&nbsp;&nbsp;';
        $space = str_repeat($space,$rs->fields['level']);
        $nama = $rs->fields['nama'];
        $nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;
        $tpl->assignDynamic('row',array(
            'urutan' => $rs->fields['urutan'], 
            'nama' => $space.$nama,
            'header' => ($rs->fields['is_header'] == 't') ? 'Ya' : 'Tidak',
            'pendapatan' => ($rs->fields['is_pendapatan'] == 't') ? 'Ya' : 'Tidak',
            'parent_pos' => ($rs->fields['pplrid_total'] != '') ? $base->dbGetOne("SELECT nama FROM pos_pl_rekap WHERE pplrid = ".$rs->fields['pplrid_total']) : '',
            'pplrid' => $rs->fields['pplrid']
        ));

        $tpl->parseConcatDynamic('row');
        $rs->movenext();
     }
     $this->tpl = $tpl;
  }


function sub_proses_setup_rugi_laba_rekap($base){

     $tpl = $base->_get_tpl('proses_setup_rugi_laba_rekap.html');

     $pplrid = $this->get_var('pplrid',-100);

     $rs = $base->dbQuery("SELECT * FROM pos_pl_rekap WHERE pplrid=$pplrid");

     $rs_pos = $base->dbquery("SELECT nama,pplrid from pos_pl_rekap where 1=1  ORDER BY urutan ASC");
     $cb_pos = $rs_pos->getMenu2('pplrid_total',$rs->fields['pplrid_total'], true, false,0, 'class="textbox" id="pplrid_total"');
     
     $tpl->assign(array(
        'pplrid' => $pplrid,
        'nama' => $rs->fields['nama'],
        'urutan' => $rs->fields['urutan'],
        'level' => $rs->fields['level'],
        'checked1' => ($rs->fields['is_header']=='t')?'checked="checked"':'',
        'checked2' => ($rs->fields['is_header']=='f')?'checked="checked"':'',
        'vchecked1' => ($rs->fields['is_pendapatan']=='t')?'checked="checked"':'',
        'vchecked2' => ($rs->fields['is_pendapatan']=='f')?'checked="checked"':'',
        'CB_POS'        => $cb_pos,
        'disp_header' => $rs->fields['is_header']=='f' ? '' : 'none',

     ));
     $this->tpl = $tpl;
  }


 function sub_save_setup_rugi_laba_rekap($base){

      $pplrid = $this->get_var('pplrid',-100);
      $nama = $this->get_var('nama');
      $is_header = $this->get_var('is_header','f');
      $is_pendapatan = $this->get_var('is_pendapatan','f');
      $level = $this->get_var('level',0);
      $urutan = $this->get_var('urutan',0);
      $pplrid_total = $this->get_var('pplrid_total',0);
//      if($this->S['userdata']->pid == 1)$base->db->debug = true;
      if($pplrid=='-100')
        $rs = $base->dbQuery("INSERT INTO pos_pl_rekap(nama, is_header, level, urutan, pplrid_total ,is_pendapatan) VALUES('$nama','$is_header',$level,$urutan,$pplrid_total,'$is_pendapatan')");
      else
        $rs = $base->dbQuery("UPDATE pos_pl_rekap SET nama='$nama', is_header='$is_header', level='$level',urutan=$urutan, pplrid_total=$pplrid_total, is_pendapatan='$is_pendapatan' WHERE pplrid=$pplrid");

      if($rs)
        die('<script>alert("Sukses !");window.location.replace("?mod=keuangan_cmd&cmd=setup_pos_rugi_laba_rekap");</script>');
      else
        die('<script>alert("GAGAL !");window.location.replace("?mod=keuangan_cmd&cmd=proses_setup_rugi_laba_rekap&pplrid='.$pplrid.'");</script>');

  }

  
  function sub_setup_anggaran($base){

     $tpl = $base->_get_tpl('setup_anggaran.html');

     $tpl->defineDynamicBlock('row');

     $rs = $base->dbQuery("SELECT * FROM pos_anggaran WHERE paid>0 ORDER BY urutan");

     if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');

     while(!$rs->EOF)
     {
	$space = '&nbsp;&nbsp;&nbsp;&nbsp;';
	$space = str_repeat($space,$rs->fields['level']);
	$nama = $rs->fields['kode_pa'].' '.$rs->fields['nama_pa'];
	$nama = ($rs->fields['is_header']=='t')?'<strong>'.$nama.'</strong>':$nama;
	$tpl->assignDynamic('row',array(
	    'urutan' => $rs->fields['urutan'],
	    'kode' => $rs->fields['kode_pa'],
	    'nama' => $space.$nama,
	    'header' => ($rs->fields['is_header'] == 't') ? 'Ya' : 'Tidak',
	    'pendapatan' => ($rs->fields['is_pendapatan'] == 't') ? 'Ya' : 'Tidak',
	    'parent_pos' => ($rs->fields['paid_total'] != '') ? $base->dbGetOne("SELECT nama_pa FROM pos_anggaran WHERE paid = ".$rs->fields['paid_total']) : '',
	    'paid' => $rs->fields['paid']
	));

	$tpl->parseConcatDynamic('row');
	$rs->movenext();
     }
     $this->tpl = $tpl;
  }

  function sub_proses_setup_anggaran($base){

     $tpl = $base->_get_tpl('proses_setup_anggaran.html');

     $paid = $this->get_var('paid',-100);

     $rs = $base->dbQuery("SELECT * FROM pos_anggaran WHERE paid=$paid");

     $rs_pos = $base->dbquery("SELECT nama_pa,paid from pos_anggaran where is_header = 't' ORDER BY urutan ASC");
     $cb_pos = $rs_pos->getMenu2('paid_total',$rs->fields['paid_total'], true, false,0, 'class="textbox" id="paid_total"');

     $tpl->assign(array(
	'paid' => $paid,
	'kode_pa' => $rs->fields['kode_pa'],
	'nama_pa' => $rs->fields['nama_pa'],
	'urutan' => $rs->fields['urutan'],
	'level' => $rs->fields['level'],
	'checked1' => ($rs->fields['is_header']=='t')?'checked="checked"':'',
	'checked2' => ($rs->fields['is_header']=='f')?'checked="checked"':'',
	'vchecked1' => ($rs->fields['is_pendapatan']=='t')?'checked="checked"':'',
        'vchecked2' => ($rs->fields['is_pendapatan']=='f')?'checked="checked"':'',
	'CB_POS'	=> $cb_pos,
	'CB_REKAP'	=> $cb_pos_rekap,
	'disp_header' => $rs->fields['is_header']=='f' ? '' : 'none',

     ));
     $this->tpl = $tpl;
  }

  function sub_save_setup_anggaran($base){

      $paid = $this->get_var('paid',-100);
      $kode_pa = $this->get_var('kode_pa');
      $nama_pa = $this->get_var('nama_pa');
      $is_header = $this->get_var('is_header','f');
      $is_pendapatan = $this->get_var('is_pendapatan','f');
      $level = $this->get_var('level');
      $urutan = $this->get_var('urutan');
      $paid_total = $this->get_var('paid_total',0);
      //if($this->S['userdata']->pid == 1)$base->db->debug = true;
      if($paid=='-100')
	$rs = $base->dbQuery("INSERT INTO pos_anggaran (kode_pa, nama_pa, is_header, level, urutan, paid_total ,is_pendapatan) VALUES('$kode_pa','$nama_pa','$is_header',$level,$urutan,$paid_total,'$is_pendapatan')");
      else
	$rs = $base->dbQuery("UPDATE pos_anggaran SET kode_pa='$kode_pa', nama_pa='$nama_pa', is_header='$is_header', level='$level',urutan=$urutan,paid_total=$paid_total, is_pendapatan='$is_pendapatan' WHERE paid=$paid");

      if($rs)
      	die('<script>alert("Sukses !");window.location.replace("?mod=keuangan_cmd&cmd=setup_anggaran");</script>');
      else
	die('<script>alert("GAGAL !");window.location.replace("?mod=keuangan_cmd&cmd=proses_setup_anggaran&paid='.$paid.'");</script>');

  }

}

?>
