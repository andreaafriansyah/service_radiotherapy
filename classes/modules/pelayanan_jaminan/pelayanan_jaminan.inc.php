<?php
/**
  * @author nur.ihsan@teramedik.com
  * @2022
  * @taskid 112229 => [SRS0335] Membuat Satu Modul Baru dengan Nama "PELAYANAN JAMINAN"
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');

class pelayanan_jaminan extends Modules
{
  var $tpl = "";
  var $modname = "pelayanan_jaminan";
  var $page_msg = "";

  function pelayanan_jaminan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("pelayanan_jaminan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("pelayanan_jaminan: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','Pelayanan Jaminan');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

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

  function sub_pelayanan_jaminan_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
      $base->getLang('Konfirmasi Penunjang BPJS') => array('setup.png', '?mod=pelayanan_jaminan_kasir&cmd=konfirmasi_penunjang_medis&' . MYSID),
      $base->getLang('Monitoring Perkiraan Tarif BPJS') => array('setup.png', '?mod=pelayanan_jaminan_inacbg&cmd=list_perkiraan_tarif&' . MYSID),
      $base->getLang('Laporan') => array('setup.png', array(
				$base->getLang('Laporan Konfirmasi Penunjang BPJS') => '?mod=pelayanan_jaminan_report_jangmed&cmd=report_konfirmasi_penunjang&is_bpjs=t&' . MYSID,
			)),
    );
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/
}
