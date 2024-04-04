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
	 //$base->getLang('Purchase Request') => '?mod=depo_purchasing&cmd=list_pr&from=depo&'.MYSID,
          $base->getLang('Pemesanan Barang Ruangan') => '?mod=room_depot&cmd=list&from=depo&'.MYSID,
          $base->getLang('Distribusi Obat / Alkes') => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=depo&'.MYSID,
          $base->getLang('Konfirmasi Distribusi Obat / Alkes') => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&from=depo&t_konfirm=t&'.MYSID,
	  //$base->getLang('Cost Item Usage') => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=depo&'.MYSID, //Rename sama yg dibawah
	  $base->getLang('Pemakaian Barang di Unit/Bagian')       => '?mod=depo_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center&from=depo&'.MYSID,
	  $base->getLang('Pengajuan')       => '?mod=depo_advanced&cmd=submission_list&from=depo&'.MYSID,
	  // $base->getLang('Retur Resep Ruangan') => '?mod=room_depot&cmd=list_retur_resep_ruangan&'.MYSID,
            $base->getLang('CSSD') => array('transaksi.png', array(
              $base->getLang('Konfirmasi Distribusi CSSD')  => '?mod=depo_cssd&cmd=list_konfirmasi_mutasi&'.MYSID,
              $base->getLang('Distribusi CSSD(USAGE)')      => '?mod=depo_cssd&cmd=list_mutasi&'.MYSID,
            )),
          )),
        $base->getLang('Laporan') => array('laporan.png', array( 
		$base->getLang('Stock Status') => '?mod=room_depot&cmd=list_stok&from=depo&'.MYSID,
    $base->getLang('Kartu Stock')     => '?mod=room_depot&cmd=kartu_stock&from=depo&'.MYSID,
		$base->getLang('Pemakaian Obat dan Alkes Ruangan')	=>	'?mod=room_depot&cmd=list_not_billed&from=depo'.MYSID,
          )),
    );
    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    $this->tpl =& $tpl;

  }/*}}}*/


}

?>
