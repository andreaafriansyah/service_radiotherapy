<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2012-06-05 12:51:42 PM
 * Showing main App migrasi_import
 *
*/

class migrasi_import extends modules
{
  var $tpl = "";
  var $modname = "Migrasi Panel";
  var $pesan = "";

  var $msg = '';

  //parameter 'base' is a caller class that extends base class
  function migrasi_import(&$base,$submenu="")/*{{{*/
  {
    ini_set("memory_limit", "1024M");
    if (!defined("BASE_LOADED")) die("migrasi_import: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("migrasi_import: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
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
    else 
			return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_migrasi_import_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu_report_keuangan.html");
    $tpl->Assign('SUBMODULENAME','Migrasi Panel');
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      $base->getLang('List Fixed Asset') => '?mod=migrasi_import&cmd=list_fa&' 
      . MYSID,
      $base->getLang('Reset Fixed Asset (!)') => '?mod=migrasi_import&cmd=reset_fa&' 
      . MYSID,
      $base->getLang('Import Asset Report') => '?mod=migrasi_import&cmd=import_fa&' 
      . MYSID,

      );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_panel_menu($base)/*{{{*/
  {
      $tpl = $base->_get_tpl("top_menu.html");
      $tpl->defineDynamicBlock('lst');
      $menus = array(
        $base->getLang('SYSTEM') => array('custom_report.png',array(
                $base->getLang('RESET TRANS INCLUDE PASIEN (kecuali masterdata spt. dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans&' . MYSID,
				$base->getLang('RESET TRANS (kecuali masterdata spt. pasien,dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans_reg&' . MYSID,
                $base->getLang('RESET Pasien, Dokter, User') => '?mod=migrasi_panel&cmd=reset_part&tipe=dokter&' . MYSID,
                $base->getLang('RESET Obat, Supplier') => '?mod=migrasi_panel&cmd=reset_part&tipe=obat&' . MYSID,
                $base->getLang('RESET Tindakan, Persalinan, Operasi, Paket, Alat, Penjamin') => '?mod=migrasi_panel&cmd=reset_part&tipe=tindakan&' . MYSID,
                $base->getLang('RESET MASTER & TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=masterlabrad&' . MYSID,
                $base->getLang('RESET ONLY TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=labrad&' . MYSID,
                $base->getLang('RESET ALL ! ') => '?mod=migrasi_panel&cmd=reset_all&' . MYSID,
                $base->getLang('CHECK TERAMEDIKV3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
                //$base->getLang('Reset dokter') => '?mod=migrasi_panel&cmd=reset_dokter&' . MYSID,
                //$base->getLang('Acak Nama Dokter') => '?mod=migrasi_panel&cmd=acak_dokter*' . MYSID,
                //$base->getLang('Reset Journal only') => '?mod=migrasi_panel&cmd=reset_journal&' . MYSID,
        )),

        $base->getLang('Perusahaan Penjamin') => array('custom_report.png',array(
                $base->getLang('List Penjamin') => '?mod=migrasi_panel&cmd=list&submod=penjamin&subcmd=penjamin_list&' . MYSID,
                $base->getLang('Reset Penjamin') => '?mod=migrasi_panel&cmd=reset_penjamin&' . MYSID,
                $base->getLang('Import Penjamin') => '?mod=migrasi_panel&cmd=import_penjamin&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_penjamin&' . MYSID,
        )),
        $base->getLang('Supplier') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=farmasi_data_pbf&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_supplier&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_supplier&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_supplier&' . MYSID,
        )),
        $base->getLang('Fixed Asset') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
                $base->getLang('List Fixed Asset') => '?mod=migrasi_panel&cmd=list&submod=fixed_asset&subcmd=list_fa&' . MYSID,
                $base->getLang('Reset Fixed Asset') => '?mod=migrasi_panel&cmd=reset_fa&' . MYSID,
                $base->getLang('Import Fixed Asset') => '?mod=migrasi_panel&cmd=import_fa&' . MYSID,
                $base->getLang('Reset Fixed Asset Category') => '?mod=migrasi_panel&cmd=reset_fa_category&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_fa&' . MYSID,
                $base->getLang('Generate Journal Migrasi') => '?mod=migrasi_panel&cmd=generate_journal_fa&' . MYSID,
        )),

        $base->getLang('Obat/Alkes') => array('custom_report.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
                $base->getLang('List Obat') => '?mod=migrasi_panel&cmd=list&submod=farmasi_list_obat_barang&' . MYSID,
                //$base->getLang('Reset Obat') => '?mod=migrasi_panel&cmd=reset_obat&' . MYSID,
                $base->getLang('Import Barang') => '?mod=migrasi_panel&cmd=import_obat&' . MYSID,
                $base->getLang('Download Template Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_barang&' . MYSID,
                $base->getLang('Import Tarif Obat') => '?mod=migrasi_panel&cmd=import_tarif_obat&' . MYSID,
                $base->getLang('Download Template Tarif Obat') => '?mod=migrasi_panel&cmd=export_tarif_obat&' . MYSID,
                $base->getLang('Import Stock Barang') => '?mod=migrasi_panel&cmd=import_stock_barang&' . MYSID,
                $base->getLang('Download Template Stock Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_stock_barang&' . MYSID,
                $base->getLang('Download List Gudang') => '?mod=migrasi_panel&cmd=dl_list_gudang&' . MYSID,
				$base->getLang('Upload Download Satuan Barang') => '?mod=migrasi_panel&cmd=updol_satuan&' . MYSID,
        )),



        $base->getLang('Accounting Journal') => array('akuntansi.png',array(
        $base->getLang('Trial Balance (minus A/R , A/P , F/A)') => array('akuntansi.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&subcmd=mainpage&varname=getrep&varvalue=trial_balance&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_tb&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_tb&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_tb&' . MYSID,
        )),

        $base->getLang('A/R Pasien') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_arprivate&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_arprivate&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_arprivate&' . MYSID,
        )),
        $base->getLang('A/R Penjamin') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_arpenjamin&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_arpenjamin&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_arpenjamin&' . MYSID,
        )),
        $base->getLang('A/P Supplier') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apsupplier&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apsupplier&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apsupplier&' . MYSID,
        )),
        $base->getLang('A/P Dokter') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apdokter&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apdokter&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apdokter&' . MYSID,
        )),
        )),
      $base->getLang('Upload Masterdata')=> array('upload.png',
      array(
        $base->getLang('Pegawai')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload_pegawai&' . MYSID,
        $base->getLang('Pasien')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload&' . MYSID,
        $base->getLang('Peralatan')  => '?mod=migrasi_panel&cmd=list&submod=upload_peralatan&subcmd=form_upload_peralatan&' . MYSID,
        $base->getLang('Tarif Laboratorium')  => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_lab&' . MYSID,
        $base->getLang('Tarif Radiologi') => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_rad&' . MYSID,
        $base->getLang('Tarif Tindakan') => '?mod=migrasi_panel&cmd=list&submod=poly_ctrl&subcmd=setup_tarif&' . MYSID,
        $base->getLang('Tarif Visite Dokter') => '?mod=migrasi_panel&cmd=list&submod=tarif_visite_upload&' . MYSID,
        $base->getLang('Tarif Operasi') => '?mod=migrasi_panel&cmd=list&submod=tarif_operasi_upload&' . MYSID,

        //$base->getLang('Tarif Rawat Inap')  => '?mod=upload_tarif_ranap&' . MYSID,
        //$base->getLang('Tarif Askes') => '?mod=upload_askes&cmd=form_upload&' . MYSID   
      )),

      $base->getLang('Rekam Medis')=> array('upload.png',
      array(
        $base->getLang('Registrasi Pasien Lama') => array('akuntansi.png',array(
                $base->getLang('List Registrasi') => '?mod=migrasi_panel&cmd=list_regpatient&' . MYSID,
                //$base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_regpatient&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_regpatient&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_regpatient&' . MYSID,
                $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
        )),
        $base->getLang('Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
                $base->getLang('List Pasien Rawin') => '?mod=migrasi_panel&cmd=list_rawin&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_rawin&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_rawin&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_rawin&' . MYSID,
                $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
                $base->getLang('Download Kelas dan Bed') => '?mod=migrasi_panel&cmd=dl_bed&' . MYSID,
                $base->getLang('Download Penjamin') => '?mod=migrasi_panel&cmd=dl_penjamin&' . MYSID,
        )),
        $base->getLang('Billing Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
                $base->getLang('List Billing Pasien Rawin') => '?mod=migrasi_panel&cmd=list_bill_rawin&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_bill_rawin&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_bill_rawin&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_bill_rawin&' . MYSID,
                $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
                $base->getLang('Download Bill Header') => '?mod=migrasi_panel&cmd=dl_bill_header&' . MYSID,
        )),
        $base->getLang('Down Payment Pasien') => array('akuntansi.png',array(
                $base->getLang('List DP Pasien') => '?mod=migrasi_panel&cmd=list_dp_pasien&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_dp_pasien&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_dp_pasien&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_dp_pasien&' . MYSID,
        )),




      )),

    );

    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

//==================================================================================

  function sub_reset_trans_reg ($base)/*{{{*/
  {
	  $this->sub_reset_trans($base, 'reg');
  }/*}}}*/

  function sub_reset_trans ($base, $tipe="")/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
	  if($this->get_var('a')=='t')
	  	$rfile = dirname(__FILE__) . '/resetreg.sql';
	  else
      	$rfile = dirname(__FILE__) . '/reset.sql';	  
      set_time_limit(0);
      $sqlx = file($rfile);
      $sqls = implode('',$sqlx);
      /*
      foreach ($sqlx as $k=>$v)
      {
        if (rtrim($v) != '') $sqls[] = $v;
      }
      */
      //print_r($sqls);
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $base->db->execute($sqls);
    }
    else
    {
	  if($tipe=="reg")
	  	$tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&a=t&real=yes&".MYSID."');}</script>");
	  else
      	$tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_all ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $base->db->debug = true;
      set_time_limit(0);
      $files = array(
          "reset.sql",
          "reset_dokter.sql",
          "reset_masterlabrad.sql",
          "reset_labrad.sql",
          "reset_obat.sql",
          "reset_tindakan.sql"
          );
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      foreach ($files as $k=>$v)
      {
        $rfile = dirname(__FILE__) . "/$v";
        $sqlx = file($rfile);
        $sqls = implode('',$sqlx);
        $base->db->execute($sqls);
        //print_r($sqls);
      }
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_all&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_part ($base)/*{{{*/
  {
    $tipe = basename($this->get_var('tipe'));
    if ($this->get_var('real') == 'yes')
    {
      $rfile = dirname(__FILE__) . '/reset_'.$tipe.'.sql';
      set_time_limit(0);
      $sqlx = @file($rfile) or die('File SQL tidak ditemukan');
      $sqls = implode('',$sqlx);
      /*
      foreach ($sqlx as $k=>$v)
      {
        if (rtrim($v) != '') $sqls[] = $v;
      }
      */
      //print_r($sqls);
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $base->db->execute($sqls);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_part&real=yes&tipe=$tipe&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/


  function sub_list ($base)/*{{{*/
  {
      $submod = $this->get_var('submod');
      $subcmd = $this->get_var('subcmd');
      $varname = $this->get_var('varname');
      $varvalue = $this->get_var('varvalue');
      if ($varname != '') $addurl = "&{$varname}={$varvalue}&";
      $tpl = $base->getMessagePage("Please See New Window<script>NewWindow('?mod=$submod&cmd=$subcmd&$addurl".MYSID."', 'popUploadMasterdata',800,600,'yes');</script>");
      $this->tpl = $tpl;
  }/*}}}*/

  function rand_string( $length ) /*{{{*/
  {
    $chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";  

    $size = strlen( $chars );
    for( $i = 0; $i < $length; $i++ ) {
      $str .= $chars[ rand( 0, $size - 1 ) ];
    }

    return $str;
  }/*}}}*/

  function sub_dl ($base)/*{{{*/
  {
      $xls = basename($this->get_var('xls'));
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls.'.xls');
      $fp = fopen(dirname(__FILE__)."/$xls.xls","rb") or exit;
      while (!feof($fp))
      {
        echo(fread($fp,1024));
      }
      fclose($fp);
      exit;
  }/*}}}*/


  function sub_check_teramedik31 ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign("ONE","<h1>Proses Check System Setup Teramedikv3.1</h1>");
    $tpl->parseConcat();

    $img_yes = 'images/mark4.gif';
    $img_no = 'images/mark1.gif';
    $img_ask = 'images/question.png';
    //check COA asset
    $img = $img_yes; $txt = '';
    $sql = "select * from gl_coa WHERE (coatid=1 OR coacode LIKE '1%') AND default_debet=false AND coaname NOT LIKE 'AKM%' AND coaname NOT LIKE 'ACCUM%'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 1. Check COA Asset, default_pos harus debet kecuali COA akumulasi penyusutan <br>\n$txt");
    $tpl->parseConcat();
    //check COA hutang
    $img = $img_yes; $txt = '';
    $sql = "select * from gl_coa WHERE coatid IN (2,3) AND default_debet=true";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 2. Check COA Kepala 2 dan 3, default_pos harus credit <br>\n$txt");
    $tpl->parseConcat();
    //check COA P/L
    $img = $img_yes; $txt = '';
    $sql = "select * from gl_coa WHERE (coatid=4 AND default_debet=true) OR (coatid=5 AND default_debet=false)";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 3. Check COA P/L, default_pos harus credit untuk kepala 4, lainnya harus debet <br>\n$txt");
    $tpl->parseConcat();
    //check mandatory COA 
    $img = $img_yes; $txt = '';
    $sql = "SELECT a.* FROM gl_default_coa a LEFT JOIN gl_coa b ON (a.default_account=b.default_account)
      WHERE a.is_mandatory=true AND a.default_account NOT IN ('MY_DP','MY_PPH_29','MY_PPN_MSH_HRS_DIBAYAR') AND b.coaid IS NULL";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 4. Check default COA yg mandatory <br>\n$txt");
    $tpl->parseConcat();
    //check department COA
    $img = $img_yes; $txt = '';
    $sql = "
      select b.coacode,b.coaname, c.coacode AS coacode_cost, c.coaname AS coaname_cost, d.coacode AS coacode_prov, d.coaname AS coaname_prov,d.coatid
      from department_coa a
      LEFT JOIN gl_coa b ON( a.coaid=b.coaid)
      LEFT JOIN gl_coa c ON( a.coaid_cost=c.coaid)
      LEFT JOIN gl_coa d ON( a.coaid_provision=d.coaid)
      WHERE (COALESCE(b.coatid,4)<4 OR COALESCE(c.coatid,4)<4 OR COALESCE(d.coatid,2)<>2)
      GROUP BY b.coacode,b.coaname, c.coacode , c.coaname , d.coacode , d.coaname ,d.coatid      
      ";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 5. Check COA Department yg tidak sesuai <br>\n$txt");
    $tpl->parseConcat();
    //check kategori barang COA
    $img = $img_yes; $txt = '';
    $sql = "select a.kel_brg,b.coacode  AS coacode_out, b.coaname AS coaname_out,c.coacode AS coacode_in, c.coaname AS coaname_in,
      d.coacode AS coacode_cogs_in, d.coaname AS coaname_cogs_in,e.coacode AS coacode_cogs_out,e.coaname AS coaname_cogs_out
      ,f.coacode AS coacode_inv,f.coaname AS coaname_inv
      ,g.coacode AS coacode_ap_konsinyasi, g.coaname AS coaname_ap_konsinyasi
      ,h.coacode AS coacode_cogs_in_consignee, h.coaname AS coaname_cogs_in_consignee
      ,i.coacode AS coacode_cogs_out_consignee, i.coaname AS coaname_cogs_out_consignee
      ,a.*
      from mst_kel_brg a
      LEFT JOIN gl_coa b ON (a.coa_sales_outpatient=b.coaid)
      LEFT JOIN gl_coa c ON (a.coa_sales_inpatient=c.coaid)
      LEFT JOIN gl_coa d ON (a.coa_cogs_inpatient=d.coaid)
      LEFT JOIN gl_coa e ON (a.coa_cogs=e.coaid)
      LEFT JOIN gl_coa f ON (a.coa_inv=f.coaid)
      LEFT JOIN gl_coa g ON (a.coa_cogs_ap_konsinyasi=g.coaid)
      LEFT JOIN gl_coa h ON (a.coa_cogs_inpatient_konsinyasi=h.coaid)
      LEFT JOIN gl_coa i ON (a.coa_cogs_outpatient_konsinyasi=i.coaid)
      WHERE 1=1 --- AND is_consignee is true 
      AND COALESCE(b.coaid,COALESCE(c.coaid,coalesce(d.coaid,e.coaid))) IS NOT NULL
      ";
    $rs = $base->dbquery($sql);
    /*
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
    }
    */
    while (!$rs->EOF)
    {
      //check coa sales
        $coas = array('coacode_in','coacode_out');
        foreach ($coas as $k=>$v)
        {
          if ((substr($rs->fields[$v],0,1) != '4') && ($rs->fields[$v] != ''))
          {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA SALES ($v) harus kepala 4 ({$rs->fields['kel_brg']})</font><br>\n";
            //break;
          }
        }
        $coas = array('coacode_cogs_in','coacode_cogs_out');
        foreach ($coas as $k=>$v)
        {
          if ((substr($rs->fields[$v],0,1) != '5') && ($rs->fields[$v] != '') && ($rs->fields['is_consignee'] != 't'))
          {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA COGS ($v) harus kepala 5 ({$rs->fields['kel_brg']})</font><br>\n";
            //break;
          }
        }


      //check konsinyasi
      if ($rs->fields['is_consignee'] == 't')
      {
        $coas = array('coacode_cogs_in','coacode_cogs_out','coacode_inv');
        foreach ($coas as $k=>$v)
        {
          if (substr($rs->fields[$v],0,1) != '2')
          {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA COGS ($v) konsinyasi harus kepala 2 ({$rs->fields['kel_brg']})</font><br>\n";
            //break;
          }
        }
        $coas = array('coacode_ap_konsinyasi');
        foreach ($coas as $k=>$v)
        {
          if (substr($rs->fields[$v],0,1) != '5')
          {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA A/P ($v) konsinyasi harus kepala 5 ({$rs->fields['kel_brg']})</font><br>\n";
            //break;
          }
        }

      }
      $rs->moveNext();
    }

    $tpl->Assign("ONE","(<img src='$img'>) 6. Check COA Kategori Barang yg tidak sesuai <br>\n$txt");
    $tpl->parseConcat();
    //check supplier COA
    $img = $img_yes; $txt = '';
    $sql = "SELECT a.nama_supp, b.coacode, b.coaname,a.*
      FROM mst_supplier a
      LEFT JOIN gl_coa b ON (a.coaid_ap=b.coaid) --and coaid_ap is not null
      WHERE a.coaid_ap is null or (a.is_tunai='f' AND (coacode NOT LIKE '2%' AND coacode NOT LIKE '4%'))
      order by nama_supp
            ";
    $rs = $base->dbquery($sql);

    while (!$rs->EOF)
    {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA Supplier harus kepala 2/4 atau set harus di set tunai ({$rs->fields['nama_supp']})</font><br>\n";
      $rs->moveNext();
    }

    $tpl->Assign("ONE","(<img src='$img'>) 7. Check COA Supplier yg tidak sesuai <br>\n$txt");
    $tpl->parseConcat();
    //check F/A
    $img = $img_yes; $txt = '';
    $sql = "SELECT a.gfaname, b.coacode, b.coaname AS coaname
      , c.coacode AS coacode_accu, c.coaname AS coaname_accu
      , d.coacode AS coacode_depr, d.coaname AS coaname_depr
      FROM gl_fixed_asset a
      LEFT JOIN gl_coa b ON (a.coaid=b.coaid)
      LEFT JOIN gl_coa c ON (a.coaid_accumulated=c.coaid)
      LEFT JOIN gl_coa d ON (a.coaid_depreciation=d.coaid)
            ";
    $rs = $base->dbquery($sql);

    while (!$rs->EOF)
    {
      $coa = preg_split('//',$rs->fields['coacode'], -1, PREG_SPLIT_NO_EMPTY);
      $coa_accu = preg_split('//', $rs->fields['coacode_accu'], -1, PREG_SPLIT_NO_EMPTY);
      $coa_depr =preg_split('//',$rs->fields['coacode_depr'] ,-1, PREG_SPLIT_NO_EMPTY);
      if (($coa[0] != 1) || ($coa_accu[0] != 1))
      {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA ID Fixed Asset dan akumulasinya harus kepala 1 ({$rs->fields['gfaname']} = {$rs->fields['coacode']}, {$rs->fields['coacode_accu']})</font><br>\n";
      }
      elseif ($coa[0].$coa[1].$coa_accu[0].$coa_accu[1] != '1212')
      {
            $img = $img_ask;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=blue> &nbsp; (-) Check COA ID Fixed Asset dan akumulasinya harus kepala 12 ({$rs->fields['gfaname']} = {$rs->fields['coacode']}, {$rs->fields['coacode_accu']})</font><br>\n";
      }
      //
      if ($coa_depr[0] != 5)
      {
            $img = $img_no;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=green> &nbsp; &gt;&gt; COA ID Beban F/A harus kepala 5 ({$rs->fields['gfaname']} = {$rs->fields['coacode_depr']})</font><br>\n";
      }
      elseif ($coa_depr[0].$coa_depr[1] != '55')
      {
            $img = $img_ask;
            if ($txt == '') $txt = "<pre>$sql</pre><br>\n";
            $txt .= "<font color=blue> &nbsp; (-) Check COA Akumulasi Fixed Asset harus kepala 55 ({$rs->fields['gfaname']} = {$rs->fields['coacode_depr']})</font><br>\n";
      }

      $rs->moveNext();
    }

    $tpl->Assign("ONE","(<img src='$img'>) 8. Check COA Fixed Asset yg tidak sesuai <br>\n$txt");
    $tpl->parseConcat();

    //check doble dccid di department
    $img = $img_yes; $txt = '';
    $sql ="SELECT dccid,MIN(name_short) nama1, MAX(name_short) AS nama2
      FROM department GROUP BY dccid
      HAVING COUNT(dccid)>1";

    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
      while (!$rs->EOF)
      {
        $txt .= "<font color=green> &nbsp; &gt;&gt; Department yg sama cost centernya: {$rs->fields['nama1']} dan {$rs->fields['nama2']} </font><br>\n";
        $rs->moveNext();
      }

    }
    $tpl->Assign("ONE","(<img src='$img'>) 9. Check Cost Center Department yang dobel <br>\n$txt");
    $tpl->parseConcat();
    //check doble dccid di department
    $img = $img_yes; $txt = '';
    $sql ="SELECT dccid,MIN(class_name) AS nama1, MAX(class_name) AS nama2
      FROM hotel_class GROUP BY dccid
      HAVING COUNT(dccid)>1";

    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";
      while (!$rs->EOF)
      {
        $txt .= "<font color=green> &nbsp; &gt;&gt; Kelas Perawatan yg sama cost centernya: {$rs->fields['nama1']} dan {$rs->fields['nama2']} </font><br>\n";
        $rs->moveNext();
      }

    }
    $tpl->Assign("ONE","(<img src='$img'>) 10. Check Cost Center Kelas Perawatan yang dobel <br>\n$txt");
    $tpl->parseConcat();





    $this->tpl = $tpl;
  }/*}}}*/
  
  //=================PENJAMIN=================================================================

  function sub_reset_penjamin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $base->db->execute("truncate insurance_firm cascade");
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_penjamin&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_penjamin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs = $base->dbquery("SELECT * FROM insurance_firm WHERE 1=2");
      $fields = array();
      $sqli = array();

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) $rec[$v] = trim($row[$k]);
            //jika fgid kosong defaultkan 1
            if(($v=='fgid')&&(trim($row[$k])== '')) $rec['fgid'] = 1;
            
          }
          if ($rec['ifirm_name'] != '') $rec['ifirm_code'] = $this->rand_string(6);
		  $rec['is_penjamin'] = 't';
          $sqli[] = $base->db->getInsertSQL($rs,$rec);
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "ifirm_name")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "NAMA PERUSAHAAN PENJAMIN (*)") || (rtrim($row[3]) == "ALAMAT"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "$row[0] :: $row[1] :: $row[2] <br>";
        }
      }
      //
      if (count($sqli) > 0)
      {
        $base->db->debug = true;
        $base->array_trans_execute($sqli); 
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      
      $list_fgid = '
      <div class="listing">
        <table width="100%" style="margin: 0 auto;">
        <tr>
            <td width="50%">
                
                <div class="listwrap">
                <table width="100%" id="scrolled">
                <thead>
                <tr>
                    <th width="5%">ID</th>
                    <th>Group Penjamin</th>
                </tr>
                </thead>
                <tbody>';
      $sqlg = "SELECT * FROM firm_group ORDER BY fgid";
      $rsg  = $base->dbQuery($sqlg);
      if($rsg->EOF){
          $list_fgid .= '<tr><td colspan=2>Data Kosong</td></tr>';  
      }else{
          while(!$rsg->EOF){
              $list_fgid .= '<tr><td>'.$rsg->fields['fgid'].'</td><td>'.$rsg->fields['fgname'].'</td></tr>';  
              $rsg->moveNext();  
          }
      }
                
                
      $list_fgid .= '</tbody>
                </table>
                
            </td>
            <td>
            <strong>Note :</strong>
            <ul style="color: red;">
                <li>* Untuk kolom group lihat list group di sebelah kiri</li>
                <li>* Jika group belum ada di list, isi kolom group dengan data baru maka akan otomatis di tambahkan dalam list group penjamin</li>
            </ul>
            </td>
        </tr>
        </table>
      </div>';
      
                        
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk perusahaan penjamin</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_penjamin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
<div style="clear:both;">'.$list_fgid.'</div>');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================SUPPLIER=================================================================

  function sub_reset_supplier ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "truncate mst_supplier CASCADE",
        "truncate obatsupplier CASCADE",
        "TRUNCATE spb_gudang_kecil CASCADE",
        "TRUNCATE spb_gudang_besar CASCADE",
        "TRUNCATE approval_proses_d CASCADE",
        "select setval('mst_supplier_coid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_supplier&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_supplier ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs = $base->dbquery("SELECT * FROM mst_supplier WHERE 1=2");
      $fields = array();
      $sqli = array();
      $kode = array();

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[2]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if ($k == 1)
            {
              if ($row[1] == '') //buat kode sendiri
              {
                $row[1] = $this->rand_string(4);
                $i = 0;
                while ($kode[$row[1]] != '')
                {
                  $i++;
                  $row[1] = $this->rand_string(4);
                  if ($i > 1000) die('generate random kode failed');
                }
                $kode[$row[1]] = 'ada';
              }
              $rec[$v] = $row[1];
            }

            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          $sqli[] = $base->db->getInsertSQL($rs,$rec);
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "kode_supp")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA (*)") || (rtrim($row[9]) == "COAID_AP (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "$row[0] :: $row[1] :: $row[2] <br>";
        }
      }
      //
      if (count($sqli) > 0)
      {
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk supplier purchasing</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_supplier&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================F/A=================================================================

  function sub_reset_fa ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "truncate gl_fixed_asset CASCADE",
        "truncate gl_fixed_asset_reg CASCADE",
        "select setval('gl_fixed_asset_gfaid_seq',1)",
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_trans WHERE gttid=14",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data F/A akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_fa&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_fa_category ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "truncate fixed_asset_category CASCADE"
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Yakin F/A Category akan direset, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_fa_category&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/
  
  function sub_import_fa ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs = $base->dbquery("SELECT * FROM gl_fixed_asset WHERE 1=2");
      $fields = array();
      $sqli = array();
      $kode = array();

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[2]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if ($k == 11)
            {
              if ($row[11] == '') //buat kode sendiri
              {
                $row[11] = $this->rand_string(6);
                $i = 0;
                while ($kode[$row[11]] != '')
                {
                  $i++;
                  $row[11] = $this->rand_string(4);
                  if ($i > 1000) die('generate random kode failed');
                }
                $kode[$row[11]] = 'ada';
              }
              //$rec[$v] = $row[11];
            }

            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gfastatus'] = 4;
            if ($rec['sisa'] != 0)
            {
              $rec['calculated_amount'] = ($rec['original_amount'] - $rec['akumulasi']) / $rec['sisa'];
            }
            $prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$rec['startdate'] = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval)");
            //$rec['startdate'] = $base->dbGetOne("select DATE(DATE('$prevdate') - '1 month'::interval)");
            if ($this->get_var('sudah_disusutkan') == 'no')
            {
              $prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') - '1 day'::interval)");
            }
            else
            {
              $prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            }
            $rec['startdate'] = $row[12];
            //cek, stardate valid ngga?
            $sisa_umur = intval($row[5]) - intval($row[13]) - 1; //hrs min satu
            $sql = "SELECT DATE(DATE_TRUNC('month', DATE('$prevdate') - '$sisa_umur month'::interval)) AS harusnya, DATE(DATE_TRUNC('month',DATE('{$row[12]}'))) AS inputan";
            $rscek = $base->dbquery($sql);
            if ($rscek->fields['harusnya'] != $rscek->fields['inputan'])
            {
              echo "[NOTE] tanggal beli {$row[11]} {$row[2]} di update jadi {$rscek->fields['harusnya']} dari {$rscek->fields['inputan']} <br>";
              $rec['startdate'] = $rscek->fields['harusnya'];
              //$row[12] = $rec['startdate'];
            }
            //$rec['age_month'] = $rec['age_month']+1;
            if (($rec['calculated_amount'] != 0) && ($rec['age_month'] != 0))
            {
              //bila betul perhitungannya skip

              $nilai_penyusutan = $rec['original_amount'] / $rec['age_month'];
              if ($nilai_penyusutan == $rec['calculated_amount'])
              {
                $rec['calculated_amount'] = NULL;
                unset($rec['calculated_amount']);
              }
            }

            $sqli[] = $base->db->getInsertSQL($rs,$rec);
            //brp kali sudah run fa?
            //$jml_run = round(floatval($row[4])/(floatval($row[3])/intval($row[5])));
            $jml_run = intval($row[5]) - intval($row[13]);
            //buat fa run?
            for ($n=1; $n <= $jml_run; $n++)
            {
              if ($n == $jml_run) $rp = floatval($row[4]);
              else $rp = 0;
              $sql = "INSERT INTO gl_fixed_asset_reg (gfaid,regdate,regamount,create_id,modify_id,original_amount) VALUES (currval('gl_fixed_asset_gfaid_seq'),'$prevdate',".$rp.",1,1,".floatval($row[3]).")";
              $sqli[] = $sql;
            }
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "fatid")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "TIPE (*)") || (rtrim($row[2]) == "NAMA (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[3]::".(rtrim($row[1]) == 'TIPE (*)')."::$row[2]<br>";
        }
      }
      //
      if (count($sqli) > 0)
      {
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk fixed asset</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_fa&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m').'"> (yyyy-mm)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Saat migrasi sudah dilakukan penyusutan ?
      </td>
      <td>
      <select name="sudah_disusutkan">
      <option value="yes">Sudah</option>
      <option value="no">Belum</option>
      </select>


        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_generate_journal_fa ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $coaid = $this->get_var('coaid');
      $sql = "select a.coaid, a.coaid_accumulated, a.coaid_depreciation, MAX(b.regdate) AS tgl,
      MAX(ab.harga_beli) AS harga_beli, 
      SUM(coalesce(regamount,0)) AS total_akumulasi
      FROM gl_fixed_asset a 
      JOIN (SELECT coaid, coaid_accumulated, coaid_depreciation, SUM(aa.original_amount) AS harga_beli 
              FROM gl_fixed_asset aa GROUP BY coaid, coaid_accumulated, coaid_depreciation) ab
          ON (a.coaid=ab.coaid AND a.coaid_accumulated=ab.coaid_accumulated AND a.coaid_depreciation=ab.coaid_depreciation)
      LEFT JOIN gl_fixed_asset_reg b ON (a.gfaid=b.gfaid)
      GROUP BY a.coaid, a.coaid_accumulated, a.coaid_depreciation";
      $rs = $base->dbquery($sql);
      $sqli = array();
      $sqli[] = "INSERT INTO gl_trans (trans_date,gttid,description,create_id,modify_id) VALUES ('{$rs->fields['tgl']}',14,'Migrasi F/A',1,1)";
      while (!$rs->EOF)
      {
        $sqli[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,detailnote,create_id,modify_id,trans_date) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid']},{$rs->fields['harga_beli']},'migrasi F/A, asset',1,1,'{$rs->fields['tgl']}')";
        //lawannya
        $sqli[] = "INSERT INTO gl_transdetail (gltid,coaid,credit,detailnote,create_id,modify_id,trans_date) VALUES (currval('gl_trans_gltid_seq'),$coaid,{$rs->fields['harga_beli']},'migrasi F/A, asset',1,1,'{$rs->fields['tgl']}')";
        if ($rs->fields['total_akumulasi'] != 0)
        {
          $sqli[] = "INSERT INTO gl_transdetail (gltid,coaid,credit,detailnote,create_id,modify_id,trans_date,gttid_type) VALUES (currval('gl_trans_gltid_seq'),{$rs->fields['coaid_accumulated']},{$rs->fields['total_akumulasi']},'migrasi F/A, akumulasi asset',1,1,'{$rs->fields['tgl']}',1)";
          //lawannya
          $sqli[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,detailnote,create_id,modify_id,trans_date,gttid_type) VALUES (currval('gl_trans_gltid_seq'),$coaid,{$rs->fields['total_akumulasi']},'migrasi F/A, akumulasi asset',1,1,'{$rs->fields['tgl']}',1)";
        }
        $rs->moveNext();
      }
      $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=currval('gl_trans_gltid_seq')";

      $base->db->debug = true;
      $base->array_trans_execute($sqli);
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode > '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);
      $tpl = $base->getMessagePage("
          <form name=frm id=frm action='?mod=migrasi_panel&cmd=generate_journal_fa&real=yes&".$MYSID."' method='post'>
          COA MIGRASI: $coa
          <br>
          <input type=button value='Buat Jurnal Migrasi' onClick='if (confirm(\"Submit?\")){ frm.submit();}'>
          </form>
          ");
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================TB=================================================================

  function sub_reset_tb ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='TB'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='TB'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"select setval('gl_trans_gltid_seq',1)",
        //"select setval('gl_transdetail_gltdid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Journal akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_tb&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_tb ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24;
            $rec['other_text'] = 'TB';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['description'] = "Migrasi COA {$row[1]}";
            $rec['coaid'] = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='{$row[1]}'");
            if ($rec['coaid'] == '') die("COA {$row[1]} {$row[1]} tidak ditemukan");
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace(' ) VALUES ( 0,'," ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            $rec['debet'] += 0;
            $rec['credit'] += 0;
            $total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace(' ) VALUES ( 0,'," ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "coacode")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "KODE COA (*)") && (rtrim($row[3]) == "DEBET (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        //die('Tidak balance sejumlah: '.$total);
        echo "NOTE: TB Tidak balance sejumlah: $total ..";
      }
      //
      if (count($sqli) > 0)
      {
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode > '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Trial Balance (minus A/R, A/P, F/A)</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_tb&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================A/R Private=================================================================

  function sub_reset_arprivate ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='AR_PRIV'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='AR_PRIV'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"select setval('gl_trans_gltid_seq',1)",
        //"select setval('gl_transdetail_gltdid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Journal A/R Private akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_arprivate&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_arprivate ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_ar = $this->get_var('coaid_ar');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24;
            $rec['other_text'] = 'AR_PRIV';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['other_date'] = $row[5];
            $rec['reff_date'] = $row[5];
            $rec['description'] = "Migrasi A/R Private {$row[1]} {$row[2]}";
            $rec['coaid'] = $coaid_ar;
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['trans_date'] = $row[5];
            $rec['debet'] = floatval($row[4]);
            $rec['credit'] = 0;
            $rec['detailnote'] = $row[1].'_'.str_replace(':','_',$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "rm")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA PASIEN (*)") && (rtrim($row[3]) == "NO. INVOICE (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        die('Tidak balance sejumlah: '.$total);
      }
      //
      if (count($sqli) > 0)
      {
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode < '200000' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk A/R Pasien Private</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_arprivate&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA A/R Private Patient
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================A/R Penjamin=================================================================

  function sub_reset_arpenjamin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='AR_PENJAMIN'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='AR_PENJAMIN'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"select setval('gl_trans_gltid_seq',1)",
        //"select setval('gl_transdetail_gltdid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Journal A/R Perusahaan Penjamin akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_arpenjamin&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_arpenjamin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_ar = $this->get_var('coaid_ar');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24;
            $rec['other_text'] = 'AR_PENJAMIN';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['other_date'] = $row[5];
            $rec['reff_date'] = $row[5];
            $rec['description'] = "Migrasi A/R Perusahaan Penjamin {$row[1]} {$row[2]}";
            $rec['coaid'] = $coaid_ar;
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['trans_date'] = $row[5];
            $rec['debet'] = floatval($row[4]);
            $rec['credit'] = 0;
            $rec['detailnote'] = $row[1].'_'.str_replace(':','_',$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "kode")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA PERUSAHAAN (*)") && (rtrim($row[3]) == "NO. INVOICE (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        die('Tidak balance sejumlah: '.$total);
      }
      //
      if (count($sqli) > 0)
      {
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode < '200000' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk A/R Perusahaan Penjamin</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_arpenjamin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA A/R Perusahaan Penjamin
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================A/P Supplier=================================================================

  function sub_reset_apsupplier ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='AP_SUPPLIER'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='AP_SUPPLIER'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"select setval('gl_trans_gltid_seq',1)",
        //"select setval('gl_transdetail_gltdid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Journal A/P Supplier akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_apsupplier&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_apsupplier ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_ar = $this->get_var('coaid_ar');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24;
            $rec['other_text'] = 'AP_SUPPLIER';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['other_date'] = $row[5];
            $rec['reff_date'] = $row[5];
            $rec['description'] = "Migrasi A/P Supplier {$row[1]} {$row[2]}";
            $rec['coaid'] = $coaid_ar;
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['trans_date'] = $row[5];
            $rec['credit'] = floatval($row[4]);
            $rec['debet'] = 0;
            $rec['detailnote'] = str_replace(':','_',$row[1].' '.$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "kode")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA SUPPLIER (*)") && (rtrim($row[3]) == "NO. INVOICE (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        die('Tidak balance sejumlah: '.$total);
      }
      //
      if (count($sqli) > 0)
      {
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '2%' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk A/P Supplier</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_apsupplier&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA A/P Supplier
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================A/P Dokter=================================================================

  function sub_reset_apdokter ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='AP_DOKTER'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='AP_DOKTER'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"select setval('gl_trans_gltid_seq',1)",
        //"select setval('gl_transdetail_gltdid_seq',1)",
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Journal A/P Dokter akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_apdokter&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_apdokter ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_ar = $this->get_var('coaid_ar');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24;
            $rec['other_text'] = 'AP_DOKTER';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['other_date'] = $row[5];
            $rec['reff_date'] = $row[5];
            $rec['description'] = "Migrasi A/P Dokter {$row[1]} {$row[2]}";
            $rec['coaid'] = $coaid_ar;
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['trans_date'] = $row[5];
            $rec['credit'] = floatval($row[4]);
            $rec['debet'] = 0;
            $rec['detailnote'] = str_replace(':','_',$row[1].' '.$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "kode")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA DOKTER (*)") && (rtrim($row[3]) == "NO. INVOICE (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        die('Tidak balance sejumlah: '.$total);
      }
      //
      if (count($sqli) > 0)
      {
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '2%' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk A/P Dokter</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_apdokter&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA A/P Dokter
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/


//=================OBAT=================================================================

  function sub_import_obat ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM mst_barang WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM mst_harga_perusahaan WHERE 1=2");
      $rs3 = $base->dbquery("SELECT * FROM barang_satuan WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[2]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['harga_beli'] = $rec['harga_dasar'];
            //
            if (rtrim($rec['kode_brg']) == '')
            {
              $rec['kode_brg'] = str_replace(' ','',substr($rec['nama_brg'],0,3) . rand(0,9) . rand(0,9) . rand(0,9) . rand(0,9));
            }
            //
            if ($rec['hna']> 0)
            {
              $rec['persenhna'] = (($rec['hna']-$rec['harga_dasar']) / $rec['harga_dasar']) * 100;
            }
            elseif ($rec['persenhna'] > 0)
            {
              $rec['hna'] = ($rec['harga_dasar'] * $rec['persenhna'] / 100) + $rec['harga_dasar'];
            }
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            $kode_satuan_kecil = $rec['kode_satuan'];
            //barang satuan isikecil
            $rec['no_item'] = 1;
            $rec['isikecil'] = 1;
            $sqli[] = $base->db->getInsertSQL($rs3,$rec);
            //barang satuan isibesar
            if ($rec['qty_kecil'] != '' && $rec['satuan_besar'] != '')
            {
            $rec['no_item'] = 2;
            $rec['isikecil'] = $rec['qty_kecil'];
            $rec['kode_satuan'] = $rec['satuan_besar'];
            $sqli[] = $base->db->getInsertSQL($rs3,$rec);
            $rec['kode_satuan'] = $kode_satuan_kecil;
            }
            //harga
            /**
            $rec['fgid'] = 1;
            $rec['hna'] = $rec['harga_dasar'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            */
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "kode_brg")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "KATEGORI (*)") && (rtrim($row[3]) == "NAMA BARANG (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if (count($sqli) > 0)
      {
        //print_r($sqli);exit;
        //post
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk masterdata Obat/Barang</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_obat&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_dl_list_gudang ($base)/*{{{*/
  {
      $xls = "list_gudang.xls";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls);
      $sql = "SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d >0 ORDER BY lower(otoritas_d)";
      $rs = $base->dbquery($sql);
      echo "<html><body><table><tr><td>Kode Gudang</td><td>Nama Gudang</td></tr>\n";
      while (!$rs->EOF)
      {
        echo "<tr><td>".$rs->fields['kode_otoritas_d']."</td><td>".$rs->fields['otoritas_d']."</td></tr>\n";
        $rs->moveNext();
      }
      echo "</table></body></html>\n";

      exit;
  }/*}}}*/

  function sub_import_stock_barang ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_all = array();
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 30; //"Inventory Supplies Transfer", 24=migration
            //$rec['other_text'] = 'AP_DOKTER';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['reff_date'] = $row[6];
            $rec['description'] = "Migrasi Stock Barang {$row[1]} {$row[2]} {$row[3]}";
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail stok
            $rec['coaid'] = $coaid_all[$rec['kode_brg']];
            if ($rec['coaid'] == '')
            {
              $sql = "SELECT coa_inv FROM mst_kel_brg a, mst_barang b WHERE a.kel_brg=b.kel_brg AND b.kode_brg='{$rec['kode_brg']}' LIMIT 1";
              $rec['coaid'] = $base->dbGetOne($sql);
              $coaid_all[$rec['kode_brg']] = $rec['coaid'];
            }
            if ($rec['coaid'] == '') die("COA INV untuk {$rec['kode_brg']} {$rec['nama_brg']} di kode_gk {$rec['kode_gk']} Tidak ditemukan !");
            
            //ADD CX
            $cek_satuan =$base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg='".$rec['kode_brg']."' AND kode_satuan='".$rec['kode_satuan']."'");
            
            if($cek_satuan=='') die("KODE SATUAN {$rec['kode_satuan']} UNTUK BARANG {$rec['kode_brg']} BELUM MEMILIKI SATUAN KONVERSI (barang_satuan)");
            
            $rec['credit'] = 0;
            $rec['detailnote'] = $rec['description'];
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('REFF_DATE ) VALUES ( 0,',"REFF_DATE ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['reff_date'] = '';
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = 0;
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('REFF_DATE ) VALUES ( 0,',"REFF_DATE ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
        }
        elseif ((rtrim($row[1] == "kode_gk")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "KODE BARANG (*)") && (rtrim($row[4]) == "VOLUME (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if ($total <> 0)
      {
        //die('Tidak balance sejumlah: '.$total);
      }
	  	  
      //
      if (count($sqli) > 0)
      {
        //print_r($sqli);exit;
        //post
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=30 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '2%' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Stock Barang</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_stock_barang&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_export_tarif_obat ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $kel_brg = $this->get_var('kel_brg');
      $hcid = $this->get_var('hcid');
      $fgid = $this->get_var('fgid');
      require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      $objPHPExcel = $objReader->load(dirname(__FILE__)."/std_tarif_obat.xls");
      /*
      $objPHPExcel->setActiveSheetIndex(0)
              ->setCellValue('A2', 'Hello')
              ->setCellValue('B2', 'world!')
              ->setCellValue('C2', 'Hello')
              ->setCellValue('D2', 'world!');
      */

      if ($kel_brg != -1) $addsql = " AND c.kel_brg='$kel_brg'";
      if ($hcid != -1) $addsql .= " AND d.hcid=$hcid";
      if ($fgid != -1) $addsql .= " AND b.fgid=$fgid";

      $sql = "SELECT aa.*,a.hna,a.margin_persen,a.margin_rp,a.selling FROM
      (
      SELECT c.nama_brg,b.fgid,b.fgname,c.kode_brg,d.hcid,d.class_name
      FROM mst_barang c 
      FULL JOIN firm_group b ON (1=1)
      FULL JOIN hotel_class d ON (1=1)
      WHERE 1=1 $addsql
      ) aa LEFT JOIN mst_harga_perusahaan a ON (aa.hcid=a.hcid AND aa.fgid=a.fgid AND aa.kode_brg=a.kode_brg)
      ORDER BY aa.fgid, LOWER(aa.nama_brg), aa.hcid
      ";
      $rs = $base->dbquery($sql);

      $col = 12;
      while (!$rs->EOF)
      {
        $objPHPExcel->setActiveSheetIndex(0)
          ->setCellValue("A{$col}", $rs->fields['fgid'])
          ->setCellValue("B{$col}", $rs->fields['fgname'])
          ->setCellValue("C{$col}", $rs->fields['kode_brg'])
          ->setCellValue("D{$col}", $rs->fields['nama_brg'])
          ->setCellValue("E{$col}", $rs->fields['hcid'])
          ->setCellValue("F{$col}", $rs->fields['class_name'])
          ->setCellValue("G{$col}", $rs->fields['hna'])
          ->setCellValue("H{$col}", $rs->fields['margin_rp'])
          ->setCellValue("I{$col}", $rs->fields['margin_persen'])
          ->setCellValue("J{$col}", $rs->fields['selling']);

        $rs->moveNext();
        $col++;
      }


      $objPHPExcel->setActiveSheetIndex(0);

      $xls = 'std_tarif_obat';
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
      header('Cache-Control: max-age=0');

      $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
      $objWriter->save('php://output');

      exit;
    }
    else
    {
      $sql = "SELECT 'ALL' AS fgname,-1 AS fgid UNION ALL SELECT fgname,fgid FROM firm_group ORDER BY fgname";
      $rs = $base->dbquery($sql);
      $fgid = $rs->getMenu2('fgid', 'false', 0);

      $sql = "SELECT 'ALL' AS class_name,-1 AS hcid UNION ALL SELECT class_name, hcid FROM hotel_class ORDER BY hcid";
      $rs = $base->dbquery($sql);
      $hcid = $rs->getMenu2('hcid', 'false', 0);

      $sql = "SELECT 'ALL' AS kel_brg,'-1' AS kel_brg UNION ALL SELECT kel_brg,kel_brg FROM mst_kel_brg";
      $rs = $base->dbquery($sql);
      $kel_brg = $rs->getMenu2('kel_brg', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Download Tarif Obat</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=export_tarif_obat&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Group Perusahaan
      </td>
      <td>
        '.$fgid.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Kelas Perawatan
      </td>
      <td>
       '.$hcid.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Kategori Barang
      </td>
      <td>
       '.$kel_brg.'
        </td>
    </tr>

  </table>
  <input type="button" name="Button" value="Download"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;

    }
  }/*}}}*/

  function sub_import_tarif_obat ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs2 = $base->dbquery("SELECT * FROM mst_harga_perusahaan WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[2]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            //
            if ((floatval($rec['hna']) > 0) && ((floatval($rec['margin_rp']) > 0) || (floatval($rec['margin_persen']) > 0) || (floatval($rec['selling']) > 0)))
            {
              //autofix
              if (floatval($rec['selling']) <= 0)
              {
                if (intval($rec['margin_rp']) > 0)
                {
                  $rec['selling'] = intval($rec['hna']) + intval($rec['margin_rp']);
                }
                else
                {
                  $rec['selling'] = intval($rec['hna']) + (intval($rec['hna']) * floatval($rec['margin_persen'])/100);
                }
              }
              //
              if (intval($rec['margin_rp']) <= 0)
              {
                $rec['margin_rp'] = $rec['selling'] - $rec['hna'];
              }
              //
              if (intval($rec['margin_persen']) <= 0)
              {
                $rec['margin_persen'] = 100 * (($rec['selling'] - $rec['hna'])/$rec['hna']);
              }

              //hapus dulu
              $sqli[] = "DELETE FROM mst_harga_perusahaan WHERE hcid={$rec['hcid']} AND fgid={$rec['fgid']} AND kode_brg='{$rec['kode_brg']}'";
              //insert
              $sqli[] = $base->db->getInsertSQL($rs2,$rec);

            }
            else
            {
              //what to do ?
            }

          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "fgid")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "KODE GROUP TARIF (*)") && (rtrim($row[3]) == "KODE BARANG (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if (count($sqli) > 0)
      {
        //$this->myprint_r($sqli);exit;
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Tarif Obat/Barang</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_tarif_obat&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/


	function sub_updol_satuan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('updol_satuan.html');
		$tpl->assign(array(
		'SID'	=> MYSID,
		'Update_Pasien'	=>$base->getLang('update pasien'),
		'untuk'			=>$base->getLang('untuk'),
		'Simpan'		=>$base->getLang('simpan'),
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_updol_satuan($base)/*{{{*/
	{
		$tipe = $this->get_var('tipe');
		if($tipe=='download'){
			require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
			$objReader = PHPExcel_IOFactory::createReader('Excel5');
			$objPHPExcel = $objReader->load(dirname(__FILE__)."/satuan_barang.xls");

			$sql = "SELECT a.kode_satuan, a.satuan, a.desc, a.desc2 
					FROM mst_satuan a ";
			$rs = $base->dbquery($sql);

			$col = 12;
			while (!$rs->EOF)
			{
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValue("A{$col}", $rs->fields['kode_satuan'])
				->setCellValue("B{$col}", $rs->fields['satuan'])
				->setCellValue("C{$col}", $rs->fields['desc'])
				->setCellValue("D{$col}", $rs->fields['desc2']);
				$rs->moveNext();
				$col++;
			}
			$objPHPExcel->setActiveSheetIndex(0);
			$xls = 'satuan_barang';
			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
			header('Cache-Control: max-age=0');
			$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
			$objWriter->save('php://output');
			exit;
			
		}else if($tipe=='upload'){
			
			loadClass('Spreadsheet_Excel_Reader');
      		$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$loggingerror = "";
			//$base->db->debug = true;
			$base->db->BeginTrans();
			foreach($data as $key=>$row)
			{
				//1-11 tuh header aja so skip
				if($key>=12){
					$kode_satuan = trim($row[1]);
					$satuan = trim($row[2]);
					$desc = trim($row[3]);
					$desc2 = trim($row[4]);
					//cek kalo kode satuan kosong dan namanya kosong skip
					if(($kode_satuan != '')&&($satuan != ''))
					{
						//cek kode_satuan kalo ada update kalo ga ada insert
						$cekkode = $base->dbGetOne("SELECT count(a.kode_satuan) FROM mst_satuan a WHERE a.kode_satuan = '".$row[1]."' ");
						if($cekkode==0)
						{
							$sql = "INSERT INTO mst_satuan(kode_satuan, satuan, \"desc\", desc2) VALUES 
									('".$kode_satuan."','".$satuan."','".$desc."','".$desc2."')";
						}
						elseif($cekkode==1)
						{
							$sql = "UPDATE mst_satuan SET 
									satuan		= '".$satuan."', 
									\"desc\"		= '".$desc."', 
									desc2		= '".$desc2."' 
									WHERE kode_satuan = '".$kode_satuan."'";
						}elseif($cekkode>1){
							$loggingerror[] = "Data : kode_satuan[".$kode_satuan. "] : satuan[".$satuan."] > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data : kode_satuan[".$kode_satuan. "] : satuan[".$satuan."] > minus count tarif";
							continue;
						}
						$ok = $base->dbquery($sql);
					}
				}
			}
			if(!empty($loggingerror)){ 
				$alertnya = 'alert("Tapi terdapat beberapa invalid data';
				foreach($loggingerror as $kl=>$kv){
					$alertnya .= '\n'.$kv;
				}
				$alertnya .= '");';
			}
			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die('<script>alert("DEBUG");'.$alertnya.'</script>');
			}
			if($ok){
				$urlbalik = "?mod=migrasi_panel&cmd=updol_satuan&".MYSID;
				$base->db->commitTrans();
				die("<script>alert('Upload berhasil');$loggingerror
					 window.location.replace('$urlbalik');</script>");
			}
			else
			{
				return $this->rollback_and_error_page($base,"UPDATE ERROR");
			}
		}
	}/*}}}*/

//=================REKAM MEDIS=================================================================

//=================REGPATIENT=================================================================
  function sub_list_regpatient ($base)/*{{{*/
  {
    loadclass('navbar.teranavbar');
    require_once(KCFG_BASEDIR.'classes/adodb/tohtml.inc.php');

    $sql = "SELECT a.reg_date,b.pid,b.old_rm,b.name_real FROM regpatient a, person b WHERE a.pid=b.pid  ORDER BY reg_date";

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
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
        }
        //$tpl->assign('PREVNEXT',$l);

        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE', $l);
        $tpl->parseConcat();
        $tpl->Assign('ONE', rs2html($rs,'border=2 cellpadding=3',array('Tgl Reg.','PID','OLD RM','Pasien'),true,false));
        $tpl->parseConcat();

        $this->tpl = $tpl;


  }/*}}}*/

  function sub_import_regpatient ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $doctor_id = $this->get_var('doctor_id');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM regpatient WHERE 1=2");
      $fields = array();
      $sqli = array();
      $sqli[0] = 'true'; //nanti disii
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['referrer_notes'] = '(migrasi) ' . $rec['referrer_notes'];
            $rec['referrer_recom_therapy'] = $rec['old_reg'];
            if ($rec['doctor_id'] == '') $rec['doctor_id'] = $doctor_id;
            $rec['pid'] = $base->dbGetOne("SELECT pid FROM person WHERE pid>0 AND old_rm='{$rec['old_rm']}' LIMIT 1");
            if ($rec['pid'] == '') die ("PID pasien OLD RM  {$rec['old_rm']} tidak ditemukan. Anda harus migrasi table patient dulu.");
            $rec['reg_status'] = 'normal';
            $rec['referrer_dr'] = 'Keinginan Sendiri';
            $rec['is_discharged'] = 't';
            $rec['history'] = 'migrasi';
            $rec['discharge_by'] = $_SESSION['userdata']->pid;
            $rec['fgid'] = 1;
            $rec['discharge_notes'] = 'No Reg. Lama: '.$rec['old_regpid'];
            if ($rec['current_dept_nr']==5)
            {
              $rec['bill_status'] = '2';
              $rec['is_inpatient'] = 't';
            }
            else
            {
              $rec['is_inpatient'] = 'f';
            }
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "current_dept_nr")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "ID DEPARTEMEN (*)") && (rtrim($row[2]) == "NO. RM LAMA (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      if (count($sqli) > 1)
      {
        //trigger before insert perlu untuk isi a_counter,v_counter dan no_reg
        $sqli[0] = "ALTER TABLE regpatient DISABLE TRIGGER taiu_regpatient";
        $sqli[count($sqli)] = "ALTER TABLE regpatient ENABLE TRIGGER taiu_regpatient";
        //$this->myprint_r($sqli);exit;
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $sql = "SELECT DISTINCT ON (a.pid,LOWER(a.name_real)) a.name_real,a.pid
                  FROM person a,emp b
                      WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'
              ORDER BY LOWER(a.name_real)";
      $rs = $base->dbquery($sql);
      $doctor = $rs->getMenu2('doctor_id', 'false', 0);

      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Registrasi Pasien</h1>
(Anda harus import patient dulu) <br>
Bila doctor_id kosong maka default akan sesuai dengan dokter yang dipilih...<br><br>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_regpatient&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Dokter Default
      </td>
      <td>
       '.$doctor.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_dl_dokter ($base)/*{{{*/
  {
      $xls = "list_dokter.xls";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls);
      $sql = "SELECT * FROM list_dokter ORDER BY nama";
      $rs = $base->dbquery($sql);
      echo "<html><body><table><tr><td>PID Dokter</td><td>Nama Dokter</td></tr>\n";
      while (!$rs->EOF)
      {
        echo "<tr><td>".$rs->fields['pid']."</td><td>".$rs->fields['nama']."</td></tr>\n";
        $rs->moveNext();
      }
      echo "</table></body></html>\n";

      exit;

  }/*}}}*/

//=================RAWIN=================================================================
  function sub_list_rawin ($base)/*{{{*/
  {
    loadclass('navbar.teranavbar');
    require_once(KCFG_BASEDIR.'classes/adodb/tohtml.inc.php');

    $sql = "SELECT a.reg_date,b.pid,b.old_rm,b.name_real FROM regpatient a, person b 
      WHERE a.pid=b.pid  AND a.is_inpatient='t' AND a.is_discharged='f'
      ORDER BY reg_date";

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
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
        }
        //$tpl->assign('PREVNEXT',$l);

        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE', $l);
        $tpl->parseConcat();
        $tpl->Assign('ONE', rs2html($rs,'border=2 cellpadding=3',array('Tgl Reg.','PID','OLD RM','Pasien'),true,false));
        $tpl->parseConcat();

        $this->tpl = $tpl;


  }/*}}}*/

  function sub_import_rawin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $doctor_id = $this->get_var('doctor_id');
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM regpatient WHERE 1=2");
      $fields = array();
      $sqli = array();
      $sqli[0] = 'true'; //nanti disii
      $total = 0;
	  
	  // ADD UCOK
      $tgl = $this->get_var('tgl');
      if ($tgl == '') die("Harap mengisi tanggal migrasi / tanggal TB");

      $doctors = array();
      $beds = array();

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['referrer_notes'] = '(migrasi) ' . $rec['referrer_notes'];
            $rec['referrer_recom_therapy'] = $rec['old_reg'];
            if ($rec['doctor_id'] == '') 
            {
              die('Anda harus mengisi ID DOKTER');
            }
            if ($doctors[$rec['doctor_id']] == '')
            {
              if ($base->dbGetOne("SELECT pid FROM person WHERE pid={$rec['doctor_id']}") == '')
              {
                die("PID dokter: {$rec['doctor_id']} tidak ditemukan di DB");
              }
              $doctors[$rec['doctor_id']] = 'ada';
            }
            $rec['pid'] = $base->dbGetOne("SELECT pid FROM person WHERE pid>0 AND old_rm='{$rec['old_rm']}' LIMIT 1");
            if ($rec['pid'] == '') die ("PID pasien OLD RM  {$rec['old_rm']} tidak ditemukan. Anda harus migrasi table patient dulu.");
            //$rec['reg_status'] = 'normal';
            $rec['referrer_dr'] = 'Keinginan Sendiri';
            $rec['is_discharged'] = 'f';
            $rec['history'] = 'migrasi';
            //$rec['discharge_by'] = $_SESSION['userdata']->pid;
            if ($rec['ifirm_id'] != '')
            {
              $rec['fgid'] = $base->dbGetOne("select fgid from insurance_firm WHERE is_penjamin='t' AND ifirm_id='{$rec['ifirm_id']}'");
              if ($rec['fgid'] == '')
              {
                die("ID PENJAMIN: {$rec['ifirm_id']} tidak ditemukan di DB");
              }
            }

            $rec['is_inpatient'] = 't';
            $rec['current_dept_nr']=5;
            $rec['is_in_dept'] = 't';
            $rec['is_perjanjian'] = 'f';

            if ($beds[$rec['current_bed_nr']] != '')
            {
              die ("ID BED: {$rec['current_bed_nr']} SUDAH TERISI OLEH RECORD SEBELUMNYA");
            }
            $beds[$rec['current_bed_nr']] = 'ada';

            $sql = "select c.hbid
                      from hotel_class a, hotel_room b, hotel_bed c
                              WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.hcid='{$rec['hcid']}' AND c.hbid='{$rec['current_bed_nr']}'";
            $tes = $base->dbGetOne($sql);
            if ($tes == '')
            {
              die("ID BED {$rec['current_bed_nr']} PADA ID KELAS {$rec['hcid']} TIDAK DITEMUKAN");
            }


            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //update hotel bed
			// ADD UCOK
            $sqlu = "UPDATE hotel_bed SET is_temporary_closed='f', is_booked='t', start_booked='".$tgl." 00:00:00' WHERE hbid='{$rec['current_bed_nr']}'";
            $sqli[] = $sqlu;
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "current_bed_nr")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "ID BED (*)") && (rtrim($row[2]) == "NO. RM LAMA (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      if (count($sqli) > 1)
      {
        //trigger before insert perlu untuk isi a_counter,v_counter dan no_reg
        $sqli[0] = "ALTER TABLE regpatient DISABLE TRIGGER taiu_regpatient";
        $sqli[count($sqli)] = "ALTER TABLE regpatient ENABLE TRIGGER taiu_regpatient";
        //$this->myprint_r($sqli);exit;
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $sql = "SELECT DISTINCT ON (a.pid,LOWER(a.name_real)) a.name_real,a.pid
                  FROM person a,emp b
                      WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'
              ORDER BY LOWER(a.name_real)";
      $rs = $base->dbquery($sql);
      $doctor = $rs->getMenu2('doctor_id', 'false', 0);

      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Pasien Rawat Inap Masih Dirawat</h1>
(Anda harus import patient dulu) <br>
<br>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_rawin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
  
  	<!--ADD UCOK-->
  	<tr>
		<td class="label"> Tanggal Migrasi
      </td>	  
      <td> <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)</td>
	</tr>
	
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_dl_bed ($base)/*{{{*/
  {
      $xls = "list_bed.xls";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls);
      $sql = "select a.hcid,a.class_name,b.room_prefix,c.hbid,c.bed_nr,c.bed_prefix 
        from hotel_class a, hotel_room b, hotel_bed c
        WHERE a.hcid=b.hcid AND b.hrid=c.hrid
        ORDER BY a.hcid,b.hrid,c.bed_nr,c.bed_prefix
        ";
      $rs = $base->dbquery($sql);
      echo "<html><body><table><tr><td>ID KELAS (*)</td><td>KELAS</td><td>RUANG</td><td>ID BED (*)</td><td>NOMOR BED</td><td>DESKRIPSI BED</td></tr>\n";
      while (!$rs->EOF)
      {
        echo "<tr><td><b>".$rs->fields['hcid']."</b></td><td>".$rs->fields['class_name']."</td><td>{$rs->fields['room_prefix']}</td><td><b>{$rs->fields['hbid']}</b></td><td>{$rs->fields['bed_nr']}</td><td>{$rs->fields['bed_prefix']}</td></tr>\n";
        $rs->moveNext();
      }
      echo "</table></body></html>\n";

      exit;

  }/*}}}*/

  function sub_dl_penjamin ($base)/*{{{*/
  {
      $xls = "list_bed.xls";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls);
      $sql = "select * from insurance_firm WHERE is_penjamin='t' ORDER BY LOWER(ifirm_name)
        ";
      $rs = $base->dbquery($sql);
      echo "<html><body><table><tr><td>ID PENJAMIN</td><td>NAMA PERUSAHAAN PENJAMIN</td></tr>\n";
      while (!$rs->EOF)
      {
        echo "<tr><td><b>".$rs->fields['ifirm_id']."</b></td><td>".$rs->fields['ifirm_name']."</td></tr>\n";
        $rs->moveNext();
      }
      echo "</table></body></html>\n";

      exit;

  }/*}}}*/

  function sub_reset_rawin ($base, $tipe="")/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $sqls = array();
      $sqls[] = "ALTER TABLE regpatient DISABLE TRIGGER ALL";
      $sqls[] = "UPDATE hotel_bed SET is_booked='f'";
      $sqls[] = "DELETE FROM regpatient WHERE is_inpatient='t' AND is_discharged='f' AND history='migrasi'";
      $sqls[] = "ALTER TABLE regpatient ENABLE TRIGGER ALL";
      //print_r($sqls);
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $base->array_trans_execute($sqls);
    }
    else
    {
	  	$tpl = $base->getMessagePage("<script>if (confirm('Semua data rawin sedang dirawat akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_rawin&a=t&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

//=================BILL RAWIN=================================================================
  function sub_list_bill_rawin ($base)/*{{{*/
  {
    loadclass('navbar.teranavbar');
    require_once(KCFG_BASEDIR.'classes/adodb/tohtml.inc.php');

    $sql = "SELECT a.reg_date,b.pid,b.old_rm,b.name_real
      ,a.referrer_recom_therapy,d.hdrname
      ,c.description,c.numcount,c.amount,c.sales_rs,c.cost_dr,c.discount,c.input_date
      ,e.name_real AS dokter
      FROM regpatient a 
      LEFT JOIN bill_patient_row c ON (a.regpid=c.regpid)
      LEFT JOIN bill_patient_header d ON (c.bphid_assign=d.bphid)
      LEFT JOIN person e ON (c.doctor_id=e.pid), person b 
      WHERE a.pid=b.pid  AND a.is_inpatient='t' AND a.is_discharged='f' AND a.history='migrasi'
      ORDER BY a.reg_date,a.regpid,c.bphid_assign,c.input_date";

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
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
        }
        //$tpl->assign('PREVNEXT',$l);

        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE', $l);
        $tpl->parseConcat();
        $tpl->Assign('ONE', rs2html($rs,'border=2 cellpadding=3',array('Tgl Reg.','PID','OLD RM','Pasien','OLD REGNUM','Bill Header',
                'Deskripsi','qty','Amount','Sales RS','Cost dr','Discount','Input Date','Dokter'),true,false));
        $tpl->parseConcat();

        $this->tpl = $tpl;


  }/*}}}*/

  function sub_dl_bill_header ($base)/*{{{*/
  {
      $xls = "list_dl_bill_header.xls";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$xls);
      $sql = "select * from bill_patient_header ORDER BY no_urut,hdrname
        ";
      $rs = $base->dbquery($sql);
      echo "<html><body><table><tr><td>ID BILL HEADER</td><td>NAMA BILL HEADER</td></tr>\n";
      while (!$rs->EOF)
      {
        echo "<tr><td><b>".$rs->fields['bphid']."</b></td><td>".$rs->fields['hdrname']."</td></tr>\n";
        $rs->moveNext();
      }
      echo "</table></body></html>\n";

      exit;

  }/*}}}*/

  function sub_import_bill_rawin ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $tgl = $this->get_var('tgl');
      if ($tgl == '') die("Harap mengisi tanggal migrasi / tanggal TB");
      $coaid_migrasi = $this->get_var('coaid_migrasi');
      $coaid = $this->get_var('coaid');
      $coaid_cost = $this->get_var('coaid_cost');
      $coaid_ar = $this->get_var('coaid_ar');
      $rs1 = $base->dbquery("SELECT * FROM bill_patient_row WHERE 1=2");
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $fields = array();
      $sqli = array();
      $total = 0;
      $cek_regpid = array();

      //$sqli[] = "ALTER TABLE bill_patient_row DISABLE TRIGGER tfaiud_bill_patient_row_v2";

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gmtid'] = -1;
            $rec['coaid'] = $coaid;
            $rec['bphid'] = 17;
            $rec['bill_id'] = 0;
            $rec['cost_dr_orig'] = $rec['cost_dr'];
            $rec['sales_rs_orig'] = $rec['sales_rs'];
            if ($rec['cost_dr'] <> 0)
            {
              $rec['coaid_cost'] = $coaid_cost;
              $rec['coaid_charges'] = $coaid_ar;
            }
            $rec['amount'] = $rec['cost_dr'] + $rec['sales_rs'];
            $rec['original_amount'] = $rec['amount'];

            if ($cek_regpid[$row[2]] == '')
            {
              $rscek = $base->dbquery("SELECT b.old_rm,b.pid,regpid FROM regpatient a, person b 
                  WHERE a.pid=b.pid AND referrer_recom_therapy='".rtrim($row[2])."' AND a.history='migrasi'");
              if ($rscek->fields['regpid'] == '') die("regpid {$row[2]} tidak ditemukan");
              if ($rscek->fields['old_rm'] != $row[1]) die("OLD RM {$row[1]} berbeda dengan DB {$rscek->fields['old_rm']} !!");
              $cek_regpid[$row[2]] = $rscek->fields['regpid'];
            }
            $rec['regpid'] = $cek_regpid[$row[2]];
            //$rec['skip_trigger'] = 't';

            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
          }
          //echo $sqli . "<br>\n";
        }
        elseif ((rtrim($row[1] == "old_rm")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "NO. RM LAMA (*)") && (rtrim($row[5]) == "ID BILL HEADER (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
      //
      if (count($sqli) > 1)
      {
        //$sqli[] = "ALTER TABLE bill_patient_row ENABLE TRIGGER tfaiud_bill_patient_row_v2";
        //$sqli[] = "UPDATE bill_patient_row SET skip_trigger = 'f' WHERE input_date > '$tgl' AND gmtid='-1' AND bphid=17";
        //$sqli[] = "UPDATE bill_patient_row SET description=description||' ' WHERE input_date > '$tgl' AND gmtid='-1' AND bphid=17";
        $sqli[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";
        $sqli[] = "UPDATE gl_transdetail SET coaid=$coaid_migrasi WHERE coaid=$coaid AND DATE(trans_date)<='$tgl' AND regpid IS NOT NULL";
        $sqli[] = "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL";
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=3 AND DATE(trans_date)<='$tgl' AND regpid IS NOT NULL";
        //
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '4%' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode LIKE '5%' OR coacode LIKE '4%') AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa_cost = $rs->getMenu2('coaid_cost', 'false', 0);
      $rs->moveFirst();
      $coa_migrasi = $rs->getMenu2('coaid_migrasi', 'false', 0);


      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '2%' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Billing Sementara Pasien Masih Dirawat</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_bill_rawin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Tanggal Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Migrasi
      </td>
      <td>
       '.$coa_migrasi.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">COA Pendapatan
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="30%">COA Cost Of Sales
      </td>
      <td>
       '.$coa_cost.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="30%">COA A/P Dokter Unbill
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>


    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_bill_rawin ($base, $tipe="")/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $sqls = array();
      //$sqls[] = "ALTER TABLE regpatient DISABLE TRIGGER ALL";
      //$sqls[] = "UPDATE hotel_bed SET is_booked='f'";
      $sqls[] = "DELETE FROM bill_patient_row WHERE gmtid='-1' AND bphid=17";
      //$sqls[] = "ALTER TABLE regpatient ENABLE TRIGGER ALL";
      //print_r($sqls);
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $base->array_trans_execute($sqls);
    }
    else
    {
	  	$tpl = $base->getMessagePage("<script>if (confirm('Semua data BILLING rawin sedang dirawat akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_bill_rawin&a=t&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/


//=================Down Payment Pasien=================================================================
  function sub_list_dp_pasien ($base)/*{{{*/
  {
    loadclass('navbar.teranavbar');
    require_once(KCFG_BASEDIR.'classes/adodb/tohtml.inc.php');

    $sql = "SELECT b.old_rm,a.pid,b.name_real,a.deposit_date,a.amount FROM bill_patient_deposit a, person b 
      WHERE a.pid=b.pid ORDER BY b.old_rm,a.pid";


        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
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
        }
        //$tpl->assign('PREVNEXT',$l);

        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE', $l);
        $tpl->parseConcat();
        $tpl->Assign('ONE', rs2html($rs,'border=2 cellpadding=3',array('OLD RM','PID','Pasien','Tanggal Deposit','Sisa Deposit'),true,false));
        $tpl->parseConcat();

        $this->tpl = $tpl;


  }/*}}}*/

  function sub_import_dp_pasien ($base)/*{{{*/
  {

    $sql = "SELECT * FROM gl_coa WHERE default_account='DEPOSIT_PATIENT'";
    $rsc = $base->dbquery($sql);

    if ($this->get_var('real') == 'yes')
    {
      loadClass('Spreadsheet_Excel_Reader');
      $xls = new Spreadsheet_Excel_Reader;
      //$xls->setOutputEncoding('CP1251'); //menentukan encoding
      $xls->read($_FILES['file']['tmp_name']);
      $data = $xls->sheets[0]['cells'];
      $remove_header = true;
      $auto_exit = false;
      $coaid = $this->get_var('coaid');
      $coaid_all = array();
//      $base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $rs3 = $base->dbquery("SELECT * FROM bill_patient_deposit WHERE 1=2");
      $fields = array();
      $sqli = array();
      $sqli[] = "ALTER TABLE bill_patient_deposit DISABLE TRIGGER ALL";
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
          $rec3 = array(); // ADD CX
          foreach($fields as $k=>$v)
          {
            if (($v != '') && ($row[$k] != '')) 
            {
              $rec[$v] = $row[$k];
              //print_r($rec);
            }
          }
          //
          if (count($rec)>1)
          {
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 24; //migrasi ...
            $rec['other_text'] = 'DP Pasien';
            $rec['gmtid'] = -1976; //migrasi ...
            $rec['coaid'] = $rsc->fields['coaid'];
            $rec['pid'] = $base->dbGetOne("SELECT pid FROM person WHERE old_rm='{$row[1]}'");
            if ($rec['pid'] == '')
            {
              die("PID pasien {$row[2]} RM: {$row[1]} tidak ditemukan ... ");
            }
            //$rec['other_text'] = 'AP_DOKTER';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            $rec['deposit_date'] = $prevdate;
            $rec['description'] = "Migrasi DP pasien OLD RM:{$row[1]} Nama:{$row[2]}";
            $sqli[] = $base->db->getInsertSQL($rs3,$rec);
            //
            if ($this->get_var('buat_jurnal') == 'yes')
            {
              $rec['trans_date'] = $prevdate;
              $rec['reff_id'] = $rec['pid'];
              $sqli[] = $base->db->getInsertSQL($rs1,$rec);
              $rec['gltid'] = -9999999;
              $rec['debet'] = $row[4];
              $rec['credit'] = 0;
              $rec['detailnote'] = $rec['description'];
              $gltid = "currval('gl_trans_gltid_seq')";
              $sqli[] = str_replace($rec['gltid'],"{$gltid}",$base->db->getInsertSQL($rs2,$rec));
              //lawannya
              $rec['coaid'] = $this->get_var('coaid');
              $rec['debet'] = 0;
              $rec['credit'] = $row[4];
              $sqli[] = str_replace($rec['gltid'],"{$gltid}",$base->db->getInsertSQL($rs2,$rec));

            }
            //ADD CX
            $rs_person = $base->dbQuery("SELECT * FROM person WHERE old_rm='".$rec['pid']."'");
            
            $rec3['deposit'] = $row[4];
            
            $sqli[] = $base->db->getUpdateSQL($rs_person,$rec3);
          }
        }
        elseif ((rtrim($row[3] == "deposit_date")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[1]) == "NO. RM LAMA (*)") && (rtrim($row[4]) == "SISA DOWN PAYMENT (*)"))
        {
          $start_parse = true;
        }
        else
        {
          //echo "ini: $row[1]::".(rtrim($row[1]) == 'KODE COA (*)')."::$row[2]<br>";
        }
      }
	  	  
      //
      if (count($sqli) > 0)
      {
        $sqli[] = "ALTER TABLE bill_patient_deposit ENABLE TRIGGER ALL";
        $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f' AND other_text='DP Pasien' AND DATE(trans_date)='$prevdate'";
        //print_r($sqli);exit;
        //post
        $base->db->debug = true;
        $base->array_trans_execute($sqli);
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
      else
      {
        print_r($fields);
        die('no data?');
      }
    }
    else
    {
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode >= '500000' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);


      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE','
<script language="JavaScript">
var count = 0;
function plwait()
{
  if (document.getElementById(\'file\').value == "")
  {
    alert("Please fill file to upload");
    return false;
  }
  obj1 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'msg\');

  obj1.style.visibility = "hidden";
  obj1.style.display = "none";
  obj2.style.visibility = "";
  obj2.style.display = "";
  
  updating(obj2); // disini terjadi sebuah looping
  obj1.submit();
}
function updating(obj2)
{
  count++;
  obj2.innerHTML = obj2.innerHTML + ".";
  if(count < 60)
  {
    setTimeout("updating(obj2);", 200);
  }
}
</script>
<h1>Upload File untuk Stock Barang</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_dp_pasien&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="50%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="50%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="50%">Buat Jurnal Transaksi ? (default ke COA '.$rsc->fields['coacode'] .' '.$rsc->fields['coaname'].')
      </td>
      <td>
       <select name="buat_jurnal"><option value="yes"> YES </option><option> NO </option></select>
        </td>
    </tr>

    <tr> 
      <td class="label" width="50%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>
      ');
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_dp_pasien ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=24 AND other_text='DP Pasien'",
        "DELETE FROM gl_trans WHERE gttid=24 AND other_text='DP Pasien'",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        //"ALTER TABLE bill_patient_deposit DISABLE TRIGGER ALL",
        "DELETE FROM bill_patient_deposit",
        //"ALTER TABLE bill_patient_deposit ENABLE TRIGGER ALL",
        
        );
      $base->array_trans_execute($sqli);
    }
    else
    {
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data deposit dan Journalnya akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_dp_pasien&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/


}

// vim: sw=2 ts=2 foldmethod=marker cindent 
