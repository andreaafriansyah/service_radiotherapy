<?php
/**
 * @author  Icep  <icep@terakorp.com> [04-12-2012]
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');


class bloodbank_report extends bloodbank
{

	var $tpl = "";
	var $modname = "Bloodbank Report";
	var $pesan = "";

	function bloodbank_report(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("Bloodbank Report: base class not loaded");

    //run parent's constructor
    	$this->modules();

    	if (method_exists($this,"sub_$submenu"))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else htmldie("Bloodbank Report: no submenu '$submenu' function");
    		return $this;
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
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("bloodbank_report_list.html");
        $this->info_rs($base, $tpl);
        $companyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
        $tpl->assign(array(
            'DISPLAY' => '',
            'IMG'     => 'images/hotel_flow.png',
            'SID'     => MYSID,
            'TITLE'							                         =>	$base->getLang('Laporan Bank Darah'),
            'Laporan_Bank_Darah_Keuangan'							 =>	$base->getLang('Laporan Bank Darah Keuangan'),
            'Laporan_Bank_Darah_PMI'							     =>	$base->getLang('Laporan Bank Darah PMI'),
            'Laporan_Bank_Darah_RS'							         =>	$base->getLang('Laporan Bank Darah ').$companyname,
            'Laporan_Keuangan_Unit_Transfusi_Darah'				     =>	$base->getLang('Laporan Keuangan Unit Transfusi Darah'),
            'Laporan_Keuangan_Rawat_Inap'                            =>	$base->getLang('Laporan Keuangan Rawat Inap'),
            'Laporan_Keuangan_Rawat_Jalan'                           =>	$base->getLang('Laporan Keuangan Rawat Jalan'),
            'Laporan_Pengiriman_Tagihan_Askes'                       =>	$base->getLang('Laporan Pengiriman Tagihan ASKES'),
            'Laporan_Lembar_Ke-1'                                    =>	$base->getLang('Laporan Lembar Ke-1'),
            'Laporan_Lembar_Ke-2'                                    =>	$base->getLang('Laporan Lembar Ke-2'),
            'Laporan_Lembar_Ke-3'                                    =>	$base->getLang('Laporan Lembar Ke-3'),
            'Laporan_Lembar_Ke-4'                                    =>	$base->getLang('Laporan Lembar Ke-4'),
            'Laporan_Lembar_Ke-5'                                    =>	$base->getLang('Laporan Lembar Ke-5'),
            'Laporan_Bulanan_Pemakaian_Darah_RS'                     =>	$base->getLang('Laporan Bulanan Pemakaian Darah ').$companyname,
            'Laporan_Bulanan_Pemakaian_Komponen_Darah'               =>	$base->getLang('Laporan Bulanan Pemakaian Komponen Darah'),
            'Laporan_Bulanan_Pemasukan'                              =>	$base->getLang('Laporan Bulanan Pemasukan / Droping'),
        ));
        $this->tpl =& $tpl;
	}/*}}}*/
    
    
}


?>
