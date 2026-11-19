<?php
/**
 * Luki R <luki@terakorp.com>
 * Last By Jaya <jaya_studiocs@yahoo.com> 27 Jan 2004 11:40 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class depo extends Modules
{
	var $tpl = "";
	var $modname = "depo";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function depo(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("depo: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("depo: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pharmacy_flow.html');
		$this->tpl =& $tpl;
	}/*}}}*/

  function sub_depo_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
        $base->getLang('Transaksi') => array('transaksi.png', array(
          $base->getLang('Pemesanan Barang Ruangan') => '?mod=room_depot&cmd=list&from=depo&'.MYSID,
          $base->getLang('Distribusi Obat / Alkes') => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=depo&'.MYSID,
          $base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=depo&t_konfirm=t&'.MYSID,
          $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=depo&'.MYSID,
          $base->getLang('Pengajuan')       => '?mod=depo_advanced&cmd=submission_list&from=depo&'.MYSID,
          $base->getLang('Pengajuan Reuse')       => '?mod=depo_cssd&cmd=daftar_cssd&from=depo&'.MYSID,
        )),
        
        $base->getLang('Laporan') => array('laporan.png', array( 
          $base->getLang('Stock Status') => '?mod=room_depot&cmd=list_stok&from=depo&'.MYSID,
          $base->getLang('Kartu Stock')     => '?mod=room_depot&cmd=kartu_stock&from=depo&'.MYSID,
          $base->getLang('Pemakaian Obat dan Alkes Ruangan')	=>	'?mod=room_depot&cmd=list_not_billed&from=depo'.MYSID,
          $base->getLang('Laporan Reuse') => array('setup.png',array(
		$base->getLang('Laporan Penggunaan')	=> '?mod=room_depot&cmd=report_penggunaan_reuse&' . MYSID,
		$base->getLang('Laporan List Stok') 			=> '?mod=room_depot&cmd=report_stok_reuse&' . MYSID,
		// FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] START
                $base->getLang('Kartu Stok Item Reuse') => '?mod=room_depot&cmd=kartu_stok_item_reuse&'.MYSID,
                $base->getLang('Kartu Item Reuse')      => '?mod=room_depot&cmd=kartu_item_reuse&'.MYSID,
                // FT-250190-TC109283-CR_2494_-_Report_Reuse[AI] END
	  )),
        )),
    );
    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    $this->tpl =& $tpl;

  }/*}}}*/


}

?>
