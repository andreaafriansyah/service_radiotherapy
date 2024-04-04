<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-04-14 11:19:49 AM
**/  
class payroll extends modules
{
  var $tpl = '';

  function payroll(&$base,$submenu="")/*{{{*/
  {
    //$base->db->debug = true;
    if (!defined("BASE_LOADED")) die("payroll: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("payroll: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/mod_payroll.jpg');
    $this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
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
    else return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_module_name($base)
  {
	$tpl = $base->_get_tpl('one_var.html');

	$tpl->assign("ONE", '<style type="text/css">
      @import url("images/assets_p/styles/reset.css");
      @import url("images/assets_p/styles/frame.css");
    </style>
        <style type="text/css" media="print">
      @import url("images/assets_p/styles/print.css");
    </style>
	');
	$this->tpl = $tpl;
  }

  function sub_payroll_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_payroll.html");
    //$tpl = $base->_get_tpl("payroll_patient_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
    $base->getLang('Transaction') => array('registration.png', array(
    $base->getLang('Transaction') => '?mod=payroll_transaksi&'. MYSID,
    $base->getLang('Set Payment Mode') => '?mod=payroll_bank_account_bln_ini&'. MYSID,
    $base->getLang('Employee Loan') => '?mod=payroll_advance&'. MYSID,
    //$base->getLang('THR') => '?mod=payroll_transaksi&cmd=list_thr&'. MYSID,
		$base->getLang('Journal') => '?mod=payroll_transaksi&cmd=search_period&'. MYSID,
		//$base->getLang('Process Payroll') => '?mod=payroll_transaksi&cmd=search_period&'. MYSID,
		//$base->getLang('Process Transaction') => '?mod=payroll_transaksi&cmd=process_transaction&'. MYSID,
      )),
    $base->getLang('Report') => array('report.png', array(
			$base->getLang('Report List Salary') => '?mod=payroll_report_list_salary&'. MYSID,
			//$base->getLang('Report List Salary Per Section') => '?mod=payroll_report_section&cmd=list_report&'. MYSID,
			$base->getLang('Report Summary Time Sheet') => '?mod=payroll_report_summary_timesheet&cmd=list_report&'. MYSID,
			$base->getLang('Report Monthly Salary') => '?mod=payroll_slipgaji&cmd=list_slipgaji&'. MYSID,
			$base->getLang('Report Employee\'s Salary Payment') => '?mod=payroll_pembayaran&cmd=list_pembayaran&'. MYSID,
			//$base->getLang('Report Year To Date') => '?mod=payroll_ytd&'. MYSID,
			$base->getLang('Employee Transaction Detail') => '?mod=payroll_ytd&cmd=emp_trans&'. MYSID,
			//$base->getLang('Report Month To Date') => '?mod=payroll_ytd2&'. MYSID,
			//$base->getLang('Report Month To Date Per Section') => '?mod=payroll_ytd2_section&'. MYSID,
			//$base->getLang('Report Year To Date Employee') => '?mod=payroll_ytd_emp&'. MYSID,
			$base->getLang('Report Detail PPh21') => '?mod=payroll_pph&cmd=search_list&'. MYSID,
			$base->getLang('Daftar Bukti Pemotongan PPh21') => '?mod=payroll_pph&cmd=daftar_bukti_pemotongan_pph21&'. MYSID,
			$base->getLang('Payable Summary') => '?mod=payroll_report_summary_timesheet&cmd=payable_summary_report&'. MYSID,
			$base->getLang('Jamsostek') => '?mod=payroll_report&cmd=report_perhitungan_jamsostek&'. MYSID,
			$base->getLang('Daftar Upah Tenaga Kerja') => '?mod=payroll_report&cmd=daftar_upah_tenaga_kerja&'. MYSID,
			$base->getLang('Pendaftaran Jamsostek') => '?mod=payroll_report&cmd=pendaftaran_jamsostek&'. MYSID,
      )),
    $base->getLang('Company') => array('perjanjian.png', array(
    //$base->getLang('PTKP') => '?mod=payroll_ptkp&cmd=list_ptkp&'. MYSID,
    $base->getLang('Jamsostek') => '?mod=payroll_jamsostek&cmd=list_jamsostek&'. MYSID,
    $base->getLang('Tarif PPH 21') => '?mod=payroll_pph21&cmd=list_pph21&'. MYSID,
      )),
    $base->getLang('Employee') => array('poliklinik.png', array(
    $base->getLang('List Of Employee') => '?mod=payroll_person&cmd=list_person&'. MYSID,
    $base->getLang('Overtime') => '?mod=payroll_otime&cmd=list_otime&'. MYSID,
    $base->getLang('Effective Work') => '?mod=payroll_efwork&cmd=list_efwork&'. MYSID,
    $base->getLang('Upload Time Sheet') => '?mod=payroll_upload_timesheet&cmd=list_upload_timesheet&'. MYSID,
      )),
    $base->getLang('Setup') => array('poliklinik.png', array(
    $base->getLang('Setup Payroll Component') => '?mod=payroll_setupdata&cmd=list_setup_component&'. MYSID,
    $base->getLang('Setup Employee Type') => '?mod=payroll_employeetype&cmd=list_employeetype&'. MYSID,
    $base->getLang('Setup Departement') => '?mod=payroll_department&cmd=list_department&'. MYSID,
    $base->getLang('Setup Job Title') => '?mod=payroll_jobtitle&cmd=list_jobtitle&'. MYSID,
    $base->getLang('Setup Location') => '?mod=payroll_location&cmd=list_location&'. MYSID,
    $base->getLang('Setup OT,WH') => '?mod=payroll_overtime&cmd=list_overtime&'. MYSID,
    $base->getLang('Setup Holiday') => '?mod=payroll_calendar&'. MYSID,
    //$base->getLang('Setup THR Payment') => '?mod=payroll_thr&'. MYSID,
    $base->getLang('Setup Bank') => '?mod=payroll_bank&'. MYSID,
    //$base->getLang('Setup User') => '?mod=payroll_setupuser&'. MYSID,
    //$base->getLang('Setup Data') => '?mod=payroll_setupdata&'. MYSID,
    $base->getLang('Setup Periode, Cost Position And Accounting') => '?mod=payroll_setupdata&cmd=setup_coa&'. MYSID,
		$base->getLang('Setup Jamsostek') => '?mod=payroll_setupdata&cmd=setup_jamsostek&'. MYSID,
		$base->getLang('Setup PTKP') => '?mod=payroll_setupdata&cmd=setup_ptkp&'. MYSID,
		
      )),

    );

    //CARA BARU SET MENU!!!
    $this->set_topmenu($menus,$tpl);

    $this->tpl = $tpl;
  }/*}}}*/


}
?>
