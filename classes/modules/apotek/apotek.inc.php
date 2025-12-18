<?php
/**
 * @author Luki R (luki@terakorp.com)
 * @last Thu Mar 25 10:45:32 WIT 2004
 * Pemesan diubah dari ruangan menjadi menjadi gudang kecil (gk) ke GB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class apotek extends Modules
{
	var $tpl = "";
	var $modname = "Apotek";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function apotek(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("apotek: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("apotek: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG',' Instalasi Farmasi');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu medical_depot module **/
  function sub_apotek_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');

		$username = $_SESSION['userdata']->pid ? $base->dbgetone("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid) : '';

		$tpl->Assign(array(
	  		'show' 		=> 't',
	  		'username'	=> ucfirst(strtolower($username)),
	  	));

		$tot_verif = $base->dbGetOne("SELECT count(regpid) from regpatient where bill_status=2 AND konfirmasi_apotek is null and is_discharged is not true AND is_inpatient = 't'");

		//CEK PAKET ANTRIAN ATAU TIDAK
    $cek_ant = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 903");
    if ($cek_ant != 't') {
    	$cek_kios = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 902");
    	if ($cek_kios != 't') {
    		$menus = array(
					$base->getLang('Penjualan') => array('transaksi.png', array(
						//$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
						$base->getLang('Penjualan Resep') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID, // andri faj
						$base->getLang('Retur Resep') => '?mod=retur_resep&cmd=list_retur&'.MYSID,
						//$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
						$base->getLang(' Daftar Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID, // andri faj
						$base->getLang('Outstanding Daily Resep') => '?mod=resep_pasien&cmd=outstanding&'.MYSID,
						//$base->getLang('Purchase Request') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID,
						$base->getLang('Permintaan Pembelian Barang') => array('setup.png', array(
							$base->getLang('Pembelian Barang Rawat Inap') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=t&'.MYSID,
							$base->getLang('Pembelian Barang Rawat Jalan') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=f&'.MYSID,
						)),
						$base->getLang('Pemesanan Barang Ruangan') => '?mod=apotek_pharmacy_depot&cmd=list&from=apotek&'.MYSID,
						$base->getLang('Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&'.MYSID,
						$base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&t_konfirm=t&'.MYSID,
		  			//$base->getLang('Cost Item Usage') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID, //Rename sama yg dibawah
					  $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID,
					)),
					$base->getLang('Antrian') => array('setup.png', array(
						$base->getLang('Antrian Farmasi') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&'.MYSID,
						$base->getLang('Antrian Farmasi (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&is_bpjs=t&'.MYSID,
						$base->getLang('Antrian Farmasi (Single Antrian)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&is_bpjs=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (Single Antrian)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&single_antrian=t&'.MYSID,
						$base->getLang('Report Waktu Antrian') => '?mod=ant_farmasi_user&cmd=report_waktu_antrian&'.MYSID,
						$base->getLang('Dashboard Farmasi') => '?mod=dash_farmasi&cmd=dashboard_farmasi&'.MYSID,
					)),
					$base->getLang('Laporan') => array('laporan.png', array(
						$base->getLang('Laporan Stok')	=> array('report.png', array(
					  	$base->getLang('Status Stok') 		=> '?mod=apotek_pharmacy_depot&from=apotek&cmd=list_stok&'.MYSID,
							$base->getLang('Informasi Stok Detail')	=> '?mod=apotek_pharmacy_depot&cmd=stock_detail&from=apotek&'.MYSID,
							$base->getLang('Kartu Stok') 		=> '?mod=apotek_pharmacy_depot&cmd=kartu_stock&from=apotek&'.MYSID,		 
						)),
						$base->getLang('Informasi Waktu Kadaluarsa Obat/Alkes') => '?mod=apotek_report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
						$base->getLang('Informasi Harga Obat/Alkes') => '?mod=info_harga_obat&'.MYSID,
						$base->getLang('Penjualan Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
						/*$base->getLang('Penjualan Obat') => '?mod=apotek_laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,		 
						$base->getLang('Pemakaian Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,*/
						//$base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_perdokter&'.MYSID,
						//$base->getLang('Resep Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_dokter_stat&'.MYSID,
						//$base->getLang('Resep(elektronik) Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_elektronik&'.MYSID,
						$base->getLang('Tebusan Resep(elektronik)') => '?mod=apotek_farmasi_report_stat&cmd=tebusan_resep_elektronik&'.MYSID,
						$base->getLang('Laporan Pendapatan Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r&'.MYSID,
						$base->getLang('Laporan Insentif Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r_new&'.MYSID,
						$base->getLang('Laporan Retur Resep') => '?mod=retur_resep&cmd=report_retur_resep&'.MYSID,
						#$base->getLang('Laporan <i>Morning Briefing</i>') => '?mod=farmasi_report_apotek&cmd=report_morning_briefing&'.MYSID,
						#$base->getLang('Laporan Penulisan Resep') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep&'.MYSID,
						#$base->getLang('Laporan Rekapitulasi Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=report_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Jumlah Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Total Tagihan Obat Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&is_billing=t&'.MYSID,
						#$base->getLang('Laporan Penuisan Resep Kuartal') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep_kuartal&'.MYSID,
						'<p style="color: red;">'.$base->getLang('Laporan Resep Farmasi').' *</p>'	=>	'?mod=apotek_pharmacy_depot&cmd=laporan_resep_farmasi_new&'.MYSID,
						$base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
						$base->getLang('Laporan Cancel Resep') => '?mod=farmasi_report_apotek&cmd=lap_cancel_resep&'.MYSID,
						$base->getLang('Laporan Acknowledge') => '?mod=farmasi_acknowledge&'.MYSID	
					)),
					$base->getLang('Setup') => array('setup.png', array(          
						$base->getLang('Minimal Stok') => '?mod=apotek_farmasi_setup_minimal_stok',          
					)),
					// $base->getLang('Konfirmasi Pasien Pulang') => array('setup.png', '?mod=lap_petugas_r&cmd=confirm_pasien_pulang&from=apotek&'.MYSID),
					'<p1 style="background:#B9EDDD;font-weight:bold;padding:7px;border:2px dashed #577D86;color:#000">'.$base->getLang('Siap Pulang').' : '.$tot_verif.'</p1>'   => array('custom_report.png','?mod=lap_petugas_r&cmd=confirm_pasien_pulang&' . MYSID),        
					#$base->getLang('Konfirmasi Penunjang Medis') => array('setup.png','?mod=apotek_konfirmasi_jangmed&cmd=konfirmasi_penunjang_medis&' . MYSID),
			);
    	}else{
    		$menus = array(
					$base->getLang('Penjualan') => array('transaksi.png', array(
						//$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
						$base->getLang('Penjualan Resep') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID, // andri faj
						$base->getLang('Retur Resep') => '?mod=retur_resep&cmd=list_retur&'.MYSID,
						//$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
						$base->getLang(' Daftar Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID, // andri faj
						$base->getLang('Outstanding Daily Resep') => '?mod=resep_pasien&cmd=outstanding&'.MYSID,
						//$base->getLang('Purchase Request') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID,
						// $base->getLang('Permintaan Pembelian Barang') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID, // andri faj
						$base->getLang('Permintaan Pembelian Barang') => array('setup.png', array(
							$base->getLang('Pembelian Barang Rawat Inap') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=t&'.MYSID,
							$base->getLang('Pembelian Barang Rawat Jalan') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=f&'.MYSID,
						)),
						$base->getLang('Pemesanan Barang Ruangan') => '?mod=apotek_pharmacy_depot&cmd=list&from=apotek&'.MYSID,
						$base->getLang('Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&'.MYSID,
						$base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&t_konfirm=t&'.MYSID,
		  			//$base->getLang('Cost Item Usage') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID, //Rename sama yg dibawah
					  $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID,
					)),
					/*$base->getLang('Antrian') => array('setup.png', array(
						$base->getLang('Kios Antrian') => 'index.php?mod=ant_menu_farmasi&cmd=setting_kios&from=farmasi&'. MYSID,
	          $base->getLang('Plasma Antrian') => 'index.php?mod=ant_menu2_farmasi&cmd=setting_plasma&from=farmasi&'. MYSID,
					)),*/
					$base->getLang('Laporan') => array('laporan.png', array(
						$base->getLang('Laporan Stok')	=> array('report.png', array(
					  	$base->getLang('Status Stok') 		=> '?mod=apotek_pharmacy_depot&from=apotek&cmd=list_stok&'.MYSID,
							$base->getLang('Informasi Stok Detail')	=> '?mod=apotek_pharmacy_depot&cmd=stock_detail&from=apotek&'.MYSID,
							$base->getLang('Kartu Stok') 		=> '?mod=apotek_pharmacy_depot&cmd=kartu_stock&from=apotek&'.MYSID,		 
						)),
						$base->getLang('Informasi Waktu Kadaluarsa Obat/Alkes') => '?mod=apotek_report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
						$base->getLang('Informasi Harga Obat/Alkes') => '?mod=info_harga_obat&'.MYSID,
						$base->getLang('Penjualan Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
						/*$base->getLang('Penjualan Obat') => '?mod=apotek_laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,		 
						$base->getLang('Pemakaian Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,*/
						//$base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_perdokter&'.MYSID,
						//$base->getLang('Resep Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_dokter_stat&'.MYSID,
						//$base->getLang('Resep(elektronik) Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_elektronik&'.MYSID,
						$base->getLang('Tebusan Resep(elektronik)') => '?mod=apotek_farmasi_report_stat&cmd=tebusan_resep_elektronik&'.MYSID,
						$base->getLang('Laporan Pendapatan Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r&'.MYSID,
						$base->getLang('Laporan Insentif Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r_new&'.MYSID,
						$base->getLang('Laporan Retur Resep') => '?mod=retur_resep&cmd=report_retur_resep&'.MYSID,
						#$base->getLang('Laporan <i>Morning Briefing</i>') => '?mod=farmasi_report_apotek&cmd=report_morning_briefing&'.MYSID,
						#$base->getLang('Laporan Penulisan Resep') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep&'.MYSID,
						#$base->getLang('Laporan Rekapitulasi Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=report_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Jumlah Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Total Tagihan Obat Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&is_billing=t&'.MYSID,
						#$base->getLang('Laporan Penuisan Resep Kuartal') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep_kuartal&'.MYSID,
						'<p style="color: red;">'.$base->getLang('Laporan Resep Farmasi').' *</p>'	=>	'?mod=apotek_pharmacy_depot&cmd=laporan_resep_farmasi_new&'.MYSID,
						$base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
						$base->getLang('Laporan Cancel Resep') => '?mod=farmasi_report_apotek&cmd=lap_cancel_resep&'.MYSID,
						$base->getLang('Laporan Acknowledge') => '?mod=farmasi_acknowledge&'.MYSID	
					)),
					$base->getLang('Setup') => array('setup.png', array(          
						$base->getLang('Minimal Stok') => '?mod=apotek_farmasi_setup_minimal_stok',          
					)),
					// $base->getLang('Konfirmasi Pasien Pulang') => array('setup.png', '?mod=lap_petugas_r&cmd=confirm_pasien_pulang&from=apotek&'.MYSID),
					'<p1 style="background:#B9EDDD;font-weight:bold;padding:7px;border:2px dashed #577D86;color:#000">'.$base->getLang('Siap Pulang').' : '.$tot_verif.'</p1>'   => array('custom_report.png','?mod=lap_petugas_r&cmd=confirm_pasien_pulang&' . MYSID),        
					#$base->getLang('Konfirmasi Penunjang Medis') => array('setup.png','?mod=apotek_konfirmasi_jangmed&cmd=konfirmasi_penunjang_medis&' . MYSID),
			);
    	}
    }else{
    	$cek_kios = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 902");
  		if ($cek_kios != 't') {
  			$menus = array(
					$base->getLang('Penjualan') => array('transaksi.png', array(
						//$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
						$base->getLang('Penjualan Resep') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID, // andri faj
						$base->getLang('Retur Resep') => '?mod=retur_resep&cmd=list_retur&'.MYSID,
						//$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
						$base->getLang(' Daftar Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID, // andri faj
						$base->getLang('Outstanding Daily Resep') => '?mod=resep_pasien&cmd=outstanding&'.MYSID,
						//$base->getLang('Purchase Request') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID,
						// $base->getLang('Permintaan Pembelian Barang') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID, // andri faj
						$base->getLang('Permintaan Pembelian Barang') => array('setup.png', array(
							$base->getLang('Pembelian Barang Rawat Inap') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=t&'.MYSID,
							$base->getLang('Pembelian Barang Rawat Jalan') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=f&'.MYSID,
						)),
						$base->getLang('Pemesanan Barang Ruangan') => '?mod=apotek_pharmacy_depot&cmd=list&from=apotek&'.MYSID,
						$base->getLang('Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&'.MYSID,
						$base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&t_konfirm=t&'.MYSID,
		  			//$base->getLang('Cost Item Usage') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID, //Rename sama yg dibawah
					  $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID,
					)),
					$base->getLang('Antrian') => array('setup.png', array(
						$base->getLang('Antrian Farmasi') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&'.MYSID,
						$base->getLang('Antrian Farmasi (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&is_bpjs=t&'.MYSID,
						$base->getLang('Antrian Farmasi (Single Antrian)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&is_bpjs=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (Single Antrian)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&single_antrian=t&'.MYSID,
						$base->getLang('Report Waktu Antrian') => '?mod=ant_farmasi_user&cmd=report_waktu_antrian&'.MYSID,
						$base->getLang('Dashboard Farmasi') => '?mod=dash_farmasi&cmd=dashboard_farmasi&'.MYSID,
					)),
					$base->getLang('Laporan') => array('laporan.png', array(
						$base->getLang('Laporan Stok')	=> array('report.png', array(
					  	$base->getLang('Status Stok') 		=> '?mod=apotek_pharmacy_depot&from=apotek&cmd=list_stok&'.MYSID,
							$base->getLang('Informasi Stok Detail')	=> '?mod=apotek_pharmacy_depot&cmd=stock_detail&from=apotek&'.MYSID,
							$base->getLang('Kartu Stok') 		=> '?mod=apotek_pharmacy_depot&cmd=kartu_stock&from=apotek&'.MYSID,		 
						)),
						$base->getLang('Informasi Waktu Kadaluarsa Obat/Alkes') => '?mod=apotek_report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
						$base->getLang('Informasi Harga Obat/Alkes') => '?mod=info_harga_obat&'.MYSID,
						$base->getLang('Penjualan Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
						/*$base->getLang('Penjualan Obat') => '?mod=apotek_laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,		 
						$base->getLang('Pemakaian Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,*/
						//$base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_perdokter&'.MYSID,
						//$base->getLang('Resep Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_dokter_stat&'.MYSID,
						//$base->getLang('Resep(elektronik) Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_elektronik&'.MYSID,
						$base->getLang('Tebusan Resep(elektronik)') => '?mod=apotek_farmasi_report_stat&cmd=tebusan_resep_elektronik&'.MYSID,
						$base->getLang('Laporan Pendapatan Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r&'.MYSID,
						$base->getLang('Laporan Insentif Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r_new&'.MYSID,
						$base->getLang('Laporan Retur Resep') => '?mod=retur_resep&cmd=report_retur_resep&'.MYSID,
						#$base->getLang('Laporan <i>Morning Briefing</i>') => '?mod=farmasi_report_apotek&cmd=report_morning_briefing&'.MYSID,
						#$base->getLang('Laporan Penulisan Resep') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep&'.MYSID,
						#$base->getLang('Laporan Rekapitulasi Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=report_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Jumlah Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Total Tagihan Obat Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&is_billing=t&'.MYSID,
						#$base->getLang('Laporan Penuisan Resep Kuartal') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep_kuartal&'.MYSID,
						'<p style="color: red;">'.$base->getLang('Laporan Resep Farmasi').' *</p>'	=>	'?mod=apotek_pharmacy_depot&cmd=laporan_resep_farmasi_new&'.MYSID,
						$base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
						$base->getLang('Laporan Cancel Resep') => '?mod=farmasi_report_apotek&cmd=lap_cancel_resep&'.MYSID,
						$base->getLang('Laporan Acknowledge') => '?mod=farmasi_acknowledge&'.MYSID	
					)),
					$base->getLang('Setup') => array('setup.png', array(          
						$base->getLang('Minimal Stok') => '?mod=apotek_farmasi_setup_minimal_stok',          
					)),
					// $base->getLang('Konfirmasi Pasien Pulang') => array('setup.png', '?mod=lap_petugas_r&cmd=confirm_pasien_pulang&from=apotek&'.MYSID),
					'<p1 style="background:#B9EDDD;font-weight:bold;padding:7px;border:2px dashed #577D86;color:#000">'.$base->getLang('Siap Pulang').' : '.$tot_verif.'</p1>'   => array('custom_report.png','?mod=lap_petugas_r&cmd=confirm_pasien_pulang&' . MYSID),      
					#$base->getLang('Konfirmasi Penunjang Medis') => array('setup.png','?mod=apotek_konfirmasi_jangmed&cmd=konfirmasi_penunjang_medis&' . MYSID),
			);
  		}else{
  			$menus = array(
					$base->getLang('Penjualan') => array('transaksi.png', array(
						//$base->getLang('Resep Pasien') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID,
						$base->getLang('Penjualan Resep') => '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID, // andri faj
						$base->getLang('Retur Resep') => '?mod=retur_resep&cmd=list_retur&'.MYSID,
						//$base->getLang('List Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID,
						$base->getLang(' Daftar Resep Pasien') => '?mod=resep_pasien&cmd=list_resep&'.MYSID, // andri faj
						$base->getLang('Outstanding Daily Resep') => '?mod=resep_pasien&cmd=outstanding&'.MYSID,
						//$base->getLang('Purchase Request') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID,
						// $base->getLang('Permintaan Pembelian Barang') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&'.MYSID, // andri faj
						$base->getLang('Permintaan Pembelian Barang') => array('setup.png', array(
							$base->getLang('Pembelian Barang Rawat Inap') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=t&'.MYSID,
							$base->getLang('Pembelian Barang Rawat Jalan') => '?mod=apotek_depo_purchasing&cmd=list_pr&from=apotek&is_inpatient=f&'.MYSID,
						)),
						$base->getLang('Pemesanan Barang Ruangan') => '?mod=apotek_pharmacy_depot&cmd=list&from=apotek&'.MYSID,
						$base->getLang('Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&'.MYSID,
						$base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=apotek&t_konfirm=t&'.MYSID,
		  			//$base->getLang('Cost Item Usage') => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID, //Rename sama yg dibawah
					  $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=apotek&'.MYSID,
					)),
					$base->getLang('Antrian') => array('setup.png', array(
						//$base->getLang('Antrian Farmasi') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&'.MYSID,
						//$base->getLang('Antrian Farmasi (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&is_bpjs=t&'.MYSID,
						$base->getLang('Antrian Farmasi Reguler Non JKN') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&'.MYSID,
						$base->getLang('Antrian Farmasi Reguler JKN') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&is_bpjs=t&'.MYSID,
						$base->getLang('Antrian Farmasi SWICC Non JKN') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&is_swicc=t&'.MYSID,
						$base->getLang('Antrian Farmasi SWICC JKN') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&single_antrian=t&is_bpjs=t&is_swicc=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (BPJS)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&is_bpjs=t&'.MYSID,
						$base->getLang('Plasma Farmasi For User (Single Antrian)') => '?mod=ant_farmasi_user_noauth&cmd=plasmauser&plasma=t&single_antrian=t&'.MYSID,
						$base->getLang('Report Waktu Antrian') => '?mod=ant_farmasi_user&cmd=report_waktu_antrian&'.MYSID,
						$base->getLang('Dashboard Farmasi') => '?mod=dash_farmasi&cmd=dashboard_farmasi&'.MYSID,
						#$base->getLang('Kios Antrian') => 'index.php?mod=ant_menu_farmasi&cmd=setting_kios&from=farmasi&'. MYSID,
	          #$base->getLang('Plasma Antrian') => 'index.php?mod=ant_menu2_farmasi&cmd=setting_plasma&from=farmasi&'. MYSID,
					)),
					$base->getLang('Laporan') => array('laporan.png', array(
						$base->getLang('Laporan Stok')	=> array('report.png', array(
					  	$base->getLang('Status Stok') 		=> '?mod=apotek_pharmacy_depot&from=apotek&cmd=list_stok&'.MYSID,
							$base->getLang('Informasi Stok Detail')	=> '?mod=apotek_pharmacy_depot&cmd=stock_detail&from=apotek&'.MYSID,
							$base->getLang('Kartu Stok') 		=> '?mod=apotek_pharmacy_depot&cmd=kartu_stock&from=apotek&'.MYSID,		 
						)),
						$base->getLang('Informasi Waktu Kadaluarsa Obat/Alkes') => '?mod=apotek_report_info_expired_obat_alkes&cmd=list_info_expire&'.MYSID,
						$base->getLang('Informasi Harga Obat/Alkes') => '?mod=info_harga_obat&'.MYSID,
						$base->getLang('Penjualan Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang&'.MYSID,
						/*$base->getLang('Penjualan Obat') => '?mod=apotek_laporan_penjualan_obat&cmd=penjualan_obat&'.MYSID,		 
						$base->getLang('Pemakaian Obat/Alkes') => '?mod=apotek_farmasi_report_stat&cmd=pemakaian_barang&'.MYSID,*/
						//$base->getLang('Pemakaian Obat/Alkes Tiap Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_perdokter&'.MYSID,
						//$base->getLang('Resep Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_dokter_stat&'.MYSID,
						//$base->getLang('Resep(elektronik) Dokter') => '?mod=apotek_farmasi_report_stat&cmd=resep_elektronik&'.MYSID,
						$base->getLang('Tebusan Resep(elektronik)') => '?mod=apotek_farmasi_report_stat&cmd=tebusan_resep_elektronik&'.MYSID,
						$base->getLang('Laporan Pendapatan Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r&'.MYSID,
						$base->getLang('Laporan Insentif Tuslah') => '?mod=lap_petugas_r&cmd=list_uang_r_new&'.MYSID,
						$base->getLang('Laporan Retur Resep')	=> array('report.png', array(
					  		$base->getLang('Laporan Retur Resep Old') => '?mod=retur_resep&cmd=report_retur_resep&'.MYSID,
							$base->getLang('Laporan Retur Resep New') => '?mod=retur_resep&cmd=report_retur_resep_new&'.MYSID,	 
						)),
						#$base->getLang('Laporan <i>Morning Briefing</i>') => '?mod=farmasi_report_apotek&cmd=report_morning_briefing&'.MYSID,
						#$base->getLang('Laporan Penulisan Resep') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep&'.MYSID,
						#$base->getLang('Laporan Rekapitulasi Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=report_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Jumlah Resep Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&'.MYSID,
						#$base->getLang('Graphik 5 Besar Total Tagihan Obat Per Penjamin') => '?mod=farmasi_report_apotek&cmd=graphik_rekap_resep_firm&is_billing=t&'.MYSID,
						#$base->getLang('Laporan Penuisan Resep Kuartal') => '?mod=farmasi_report_apotek&cmd=report_penulisan_resep_kuartal&'.MYSID,
						'<p style="color: red;">'.$base->getLang('Laporan Resep Farmasi').' *</p>'	=>	'?mod=apotek_pharmacy_depot&cmd=laporan_resep_farmasi_new&'.MYSID,
						$base->getLang('Laporan Penjualan Obat Konsinyasi Pasien') => '?mod=apotek_farmasi_report_stat&cmd=laporan_penjualan_barang_konsinyasi_pasien&'.MYSID,
						$base->getLang('Laporan Cancel Resep') => '?mod=farmasi_report_apotek&cmd=lap_cancel_resep&'.MYSID,
						$base->getLang('Laporan Acknowledge') => '?mod=farmasi_acknowledge&'.MYSID	
					)),
					$base->getLang('Setup') => array('setup.png', array(          
						$base->getLang('Minimal Stok') => '?mod=apotek_farmasi_setup_minimal_stok',          
					)),
					// $base->getLang('Konfirmasi Pasien Pulang') => array('setup.png', '?mod=lap_petugas_r&cmd=confirm_pasien_pulang&from=apotek&'.MYSID),
					'<p1 style="background:#B9EDDD;font-weight:bold;padding:7px;border:2px dashed #577D86;color:#000">'.$base->getLang('Siap Pulang').' : '.$tot_verif.'</p1>'   => array('custom_report.png','?mod=lap_petugas_r&cmd=confirm_pasien_pulang&' . MYSID),      
					#$base->getLang('Konfirmasi Penunjang Medis') => array('setup.png','?mod=apotek_konfirmasi_jangmed&cmd=konfirmasi_penunjang_medis&' . MYSID),
			);	
  		}
    	
    }
		
    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);
		
    $this->tpl =& $tpl;
  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  }/*}}}*/
	
	# myTask : Konfirmasi Pasien Pulang di Farmasi
	function sub_cek_pasien_konfirmasi_pulang($base)
	{
		$q = $base->dbGetOne("SELECT COUNT(regpid) 
													FROM regpatient 
													WHERE konfirmasi_apotek IS NULL AND bill_status = 2
														AND (is_inpatient='t' or current_dept_nr = 26) 
            								AND is_discharged IS NOT TRUE");
		die(json_encode($q));
	}
	 
}

?>
