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
                $base->getLang('PEREMAJAAN Data Barang ! ') => '?mod=migrasi_panel&cmd=peremajaan_barang&' . MYSID,
        )),
        //add icep 300413
        $base->getLang('Setup Department') => array('custom_report.png',array(
                $base->getLang('List Department') => '?mod=migrasi_panel&cmd=list_department&' . MYSID,
                $base->getLang('Tambah Department') => '?mod=migrasi_panel&cmd=add_department&' . MYSID,
                $base->getLang('Reset Department') => '?mod=migrasi_panel&cmd=reset_department&' . MYSID,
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
				$base->getLang('Upload Download Data Principal') => '?mod=migrasi_panel&cmd=updol_principal&' . MYSID,
				$base->getLang('Check WAC Abnormal') => '?mod=migrasi_panel&cmd=check_wac&' . MYSID,
				$base->getLang('FIX WAC') => '?mod=migrasi_panel&cmd=fix_wac&' . MYSID,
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
				$base->getLang('Login Akses')  => '?mod=migrasi_panel&cmd=upload_download_user&' . MYSID,
				$base->getLang('Jadwal Dokter')  => '?mod=migrasi_panel&cmd=upload_download_jadwal_dokter&' . MYSID,
				$base->getLang('Pasien')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload&' . MYSID,
				$base->getLang('Peralatan')  => '?mod=migrasi_panel&cmd=list&submod=upload_peralatan&subcmd=form_upload_peralatan&' . MYSID,
				$base->getLang('Tarif Laboratorium')  => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_lab&' . MYSID,
				$base->getLang('Nilai Normal Laboratorium')  => '?mod=migrasi_panel&cmd=upload_nilai_normal_lab&' . MYSID,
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
      $base->db->debug==true;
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


  function sub_check_wac ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      global $gSQLMaxRows;
      $gSQLMaxRows = 2000;
      include_once(KCFG_CLASSDIR . "adodb/tohtml.inc.php");
      $tipe = $this->get_var('tipe','transaksi');
      $coaid = intval($this->get_var('coaid',0));
      $kali = intval($this->get_var('kali',1));
      $limit = intval($this->get_var('limit',500));
      $tgl1 = $this->get_var('tgl1');
      $addsql = '';
      $brg = $this->get_var('brg');
      if ($brg != '')
      {
        if (strpos($brg,'%') === false)
          $addsql = "AND a.kode_brg='$brg'";
        else
          $addsql = "AND a.kode_brg LIKE '$brg'";
      }
      $nama_brg = $this->get_var('nama_brg');
      if ($nama_brg != '')
      {
        if (strpos($nama_brg,'%') === false)
          $addsql .= "AND b.nama_brg='$nama_brg'";
        else
          $addsql .= "AND b.nama_brg LIKE '$nama_brg'";
      }



      $sql = "SELECT b.hna,ABS((a.debet-a.credit)/(a.vol*c.isikecil)) AS wac, b.kode_brg,b.nama_brg, a.*
        FROM gl_transdetail a, mst_barang b, barang_satuan c
        WHERE  a.kode_brg=b.kode_brg  AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL 
        AND ABS((a.debet-a.credit)/(a.vol*c.isikecil)) > ($kali * b.hna)
        /** AND ABS((a.debet-a.credit)/a.vol) = 0 **/ AND a.coaid=$coaid AND a.vol<>0 AND DATE(a.trans_date) >= '$tgl1'
        $addsql
        ORDER BY a.trans_date,a.gltdid
        limit $limit";

      if ($tipe != 'transaksi')
      {
        $sql = "SELECT b.hna,ABS(SUM(a.debet-a.credit)/SUM(a.vol*c.isikecil)) AS wac, b.kode_brg,b.nama_brg
        FROM gl_transdetail a, mst_barang b, barang_satuan c
        WHERE  a.kode_brg=b.kode_brg  AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan
        AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL 
        AND a.coaid=$coaid AND DATE(a.trans_date) <= '$tgl1'
        $addsql
        GROUP BY b.kode_brg,b.nama_brg,b.hna
        HAVING SUM(a.vol*c.isikecil)<>0 AND ABS(SUM(a.debet-a.credit)/SUM(a.vol*c.isikecil)) > ($kali * b.hna)
        limit $limit";

      }
      //$base->db->debug = true;


      $rs = $base->dbquery($sql);
      $html = rs2html($rs,false,false,false,false);
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->Assign('ONE',"<div class=\"listing\">Search Kali HNA:$kali<br>\n".$html.'</div>');
      $this->tpl = $tpl;
      return $tpl;
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      $rs = $base->dbQuery("SELECT DISTINCT a.coacode||' '||a.coaname,a.coaid FROM gl_coa a, mst_kel_brg b WHERE a.coaid=b.coa_inv");
      $coa = $rs->getMenu2('coaid',$coaid,false,0,0);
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

    function addBrg(kode, item)
    {
      var o = GetObjectByName("brg");
      o.value = kode;
    }


</script>
<h1>Search Transaksi dengan Nilai WAC Barang yg tidak wajar</h1>
<br>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=check_wac&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">COA Barang </td>
      <td>'.$coa.'
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Kode Barang (kosongkan untuk all, tambahkan % untuk LIKE) </td>
      <td><input type="text" name="brg" value="" size="8" id="brg" />
              <input type="button" value="..." id="item1" class="button" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');" />
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Nama Barang (kosongkan untuk all, tambahkan % untuk LIKE) </td>
      <td><input type="text" name="nama_brg" value="" size="8" id="nama_brg" />
      </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Cari Mulai Dari Tanggal (Untuk tipe pencarian Detail transaksi)<br>
      Per Tanggal (ntuk tipe pencarian Detail WAC per tanggal)
      </td>
      <td><input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" />
      </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Cari yg nilainya berapa kali HNA?
      </td>
      <td><input type="text" name="kali" id="kali" size="11" maxlength="10" value="2" /> 
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Tipe Pencarian Membandingkan dengan
      </td>
      <td>
      <select name="tipe"><option value="transaksi">Detail Transaksi</option><option value="current">Nilai WAC pertanggal</option> </select>
      </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Limit 
      </td>
      <td><input type="text" name="limit" id="limit" size="11" maxlength="10" value="500" />
      </td>
    </tr>


  </table>
  <input type="button" name="Button" value=" Cari "  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>


      ');
      $this->tpl = $tpl;
    }

  }/*}}}*/

  function sub_fix_wac ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      //$base->db->debug = true;
      $tipe = $this->get_var('tipe','echo');
      $coaid = intval($this->get_var('coaid',0));
      //$kali = intval($this->get_var('kali',1));
      //$limit = intval($this->get_var('limit',500));
      $tgl1 = $this->get_var('tgl1');
      $addsql = '';
      $brg = $this->get_var('brg');
      if ($brg != '') $addsql = " AND kode_brg='$brg'";

      //step 0: cari semua barang yg pernah pemakaian barang di ruangan dengan debet/credit 0
      $base->db->beginTrans();
      $sql = "CREATE TEMPORARY TABLE tmp_fix ON COMMIT DROP AS SELECT DISTINCT kode_brg
        FROM gl_transdetail a
        WHERE a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL 
        AND (a.debet+a.credit) = 0
        AND a.gttid=10 AND a.kode_brg <> 'OBT00000'
        $addsql
        --sementara
        --AND a.kode_brg='INF0000011'
        ";
      $base->dbquery($sql);

      //step 1: cari wacc untuk semua trans, cari dari pembelian terakhir sebelum tgl pencarian
      $sql = "SELECT (SELECT ((a.debet-a.credit)/(a.vol*c.isikecil)) AS wac
        FROM gl_transdetail a, mst_barang b, barang_satuan c,tmp_fix d
        WHERE  a.kode_brg=b.kode_brg  AND a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan AND a.kode_brg=d.kode_brg
        AND a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL 
        AND a.gttid=5 
        AND a.kode_brg=aa.kode_brg
        AND (a.debet-a.credit) <> 0
        ORDER BY a.trans_date ASC LIMIT 1) AS wac,aa.kode_brg
        FROM tmp_fix aa
        ";
      $rs = $base->dbquery($sql);
      $waccs = array();
      while (!$rs->EOF)
      {
        $waccs[$rs->fields['kode_brg']] = $rs->fields['wac'];
        $rs->moveNext();
      }

      /**
      //step 1B: cari semua transaksi khusus gttid=60 yg mengandung kdoe_brg
      //kalo bs item yg ga error nnga usah di replay wc nya ...
      $sql = "
        SELECT DISTINCT h.kode_brg 
        FROM gl_transdetail h
        LEFT JOIN tmp_fix j ON (h.kode_brg=j.kode_brg)
        ,
        (
        SELECT DISTINCT gltid FROM gl_transdetail a, tmp_fix f WHERE a.kode_brg=f.kode_brg
        ) i
        WHERE h.gltid=i.gltid AND j.kode_brg IS NULL";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $sql = "INSERT INTO tmp_fix VALUES ('{$rs->fields['kode_brg']}')";
        $base->dbquery($sql);
        $rs->moveNext();
      }
      **/

      $orig_sql = "SELECT  e.coacode,e.coaname,d.*,COALESCE(c.isikecil,1) AS isikecil, a.*
        FROM gl_transdetail a
        LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan), mst_barang b, mst_kel_brg d,gl_coa e
        --1
        ,tmp_fix f
        --2
        WHERE  a.kode_brg=b.kode_brg  AND b.kel_brg=d.kel_brg 
        --1
        AND a.kode_brg=f.kode_brg
        --2
        AND a.coaid=e.coaid
        AND a.coaid IN (d.coa_inv, d.coa_cogs, d.coa_cogs_inpatient,d.coa_adjustment)
        AND a.gttid<>5 AND a.gttid<>30 AND DATE(a.trans_date) >= '$tgl1'  
        AND 1=1
        ORDER BY a.gltid,a.credit DESC,a.gltdid";


      //step 2: cari semua transaksi utk dibenerin
      $sql = "SELECT  e.coacode,e.coaname,d.*,COALESCE(c.isikecil,1) AS isikecil, a.*
        ,f.kode_brg AS mykode_brg,i.gltid AS mygltid
        FROM gl_transdetail a
        LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)
        LEFT JOIN tmp_fix f ON (a.kode_brg=f.kode_brg)
        LEFT JOIN
        (
        SELECT DISTINCT gltid FROM gl_transdetail a, tmp_fix f WHERE a.kode_brg=f.kode_brg AND gttid=60
        ) i ON (a.gltid=i.gltid)
        , mst_barang b, mst_kel_brg d,gl_coa e
       
        WHERE  a.kode_brg=b.kode_brg  AND b.kel_brg=d.kel_brg 
        AND a.coaid=e.coaid
        AND a.coaid IN (d.coa_inv, d.coa_cogs, d.coa_cogs_inpatient,d.coa_adjustment)
        AND a.gttid<>5 AND a.gttid<>30 AND DATE(a.trans_date) >= '$tgl1'  
        AND (f.kode_brg IS NOT NULL OR i.gltid IS NOT NULL)
        ORDER BY a.gltid,a.credit DESC,a.gltdid";
        //ORDER BY a.trans_date DESC,a.gltid,a.kode_satuan,a.kode_brg,a.gltdid";
      $rs = $base->dbquery($sql);
      $old_gltid = 0;
      $old_gltdid = 0;
      $totdeb = $totcre = 0;
      $deb = $cre = 0;
      $coaidcek = array();
      $sqlu = array();
      $sqlu[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";
      $gltid_to_check = -9999;
      $check = true;
      $gttid60 = array();
      while (!$rs->EOF)
      {
        if ($waccs[$rs->fields['kode_brg']] == '')
        {
          $waccs[$rs->fields['kode_brg']] = $base->dbGetOne("SELECT harga_beli FROM mst_barang WHERE kode_brg='{$rs->fields['kode_brg']}'");

        }

        //check balance
        if (($old_gltid <> $rs->fields['gltid']) && ($old_gltid <> 0))
        {
          if (($rs->fields['gltid'] >= $gltid_to_check) && ($check))
          {
            echo "<br>old_gltid=$old_gltid gltid={$rs->fields['gltid']} $deb :: $cre // $totdeb :::: $totcre";
            if ($rs->fields['gltid'] > $gltid_to_check)
            {
              $check = false;
            }
          }

          //echo "<br>gltid=$old_gltid $deb :: $cre // $totdeb :::: $totcre";
          if (ABS(round($deb)- round($cre)) > 1)
          {
            $debet = 0; $credit = 0;
            //coba untuk fix item yg coaid nya ada yg diganti di masternya
            $sql = "SELECT * FROM gl_transdetail WHERE gltid={$old_gltid} AND gltdid<>{$old_gltdid}";
            $rs3 = $base->dbquery($sql);
            if ($rs3->recordCount() == 1) //pas
            {
              $beda = $deb - $cre;
              if ($beda > 0)
              {
                $totcre += $beda;
                $credit = $beda;
              }
              else
              {
                $totdeb += ABS($beda);
                $debet = ABS($beda);
              }
              $sqlu[] = "UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs3->fields['gltdid']}";
            }
            else
              die("<h1> OLDGLTID:$old_gltid GLTID: {$rs->fields['gltid']} ".round($deb)." != ".round($cre)." GA BALANCE</h1>");
          }
          //else echo ".";
          //check data yg lalu, balance ngga ..
          if (ABS(round($totdeb) - round($totcre)) > 5)
          {
            die("<br><br>TOTALNYA, GLTID: {$rs->fields['gltid']} tidak balance ".round($totdeb)." :: ".round($totcre));
          }
          $totdeb = 0; $totcre = 0;
          $deb = 0; $cre = 0;
          $old_gltid = $rs->fields['gltid'];
        }

        $debet = 0; $credit = 0;

        if (($rs->fields['gttid'] == 10) || ($rs->fields['gttid'] == 52) || ($rs->fields['gttid'] == 59))
        {
          if ($rs->fields['vol'] > 0) //cogs
          {
            $debet = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          }
          else//if ($rs->fields['credit'] > 0)
          {
            $credit = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          }
          /**
          else
          {
            echo "\n<br><br>here !!! ";print_r($rs->fields);
            if ($rs->fields['vol'] < 0) 
            {
              $credit = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
            }
            else
            {
              $debet = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
            }
          }
          **/
        }
        elseif ($rs->fields['gttid'] == 60) //fabrikasi, spesial
        {
          if ($rs->fields['mykode_brg'] != '') //barang ada yg salesnya 0
          {
            if ($rs->fields['debet'] > 0) //last row
            {
              $debet = $cre;
              $waccs[$rs->fields['kode_brg']] = ABS($debet/$rs->fields['vol']);
            }
            else
            {
              $credit = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
            }
          }
          else //barang ga ada yg salesnya0, tapi ada di fabrikasi
          {
            if ($rs->fields['debet'] > 0) //last row
            {
              $debet = $cre;
              $waccs[$rs->fields['kode_brg']] = ABS($debet/$rs->fields['vol']);
            }
            else
            {
              $credit = $rs->fields['credit'];
            }
          }
        }
        else
        {
          if ($rs->fields['debet'] > 0)
          {
            $debet = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          }
          else
          {
            $credit = $waccs[$rs->fields['kode_brg']] * ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          }
        }
        $totdeb += $debet;
        $totcre += $credit;

        $deb += $debet;
        $cre += $credit;
        $coaidcek[$rs->fields['coaid']]['debet'] += $debet;
        $coaidcek[$rs->fields['coaid']]['credit'] += $credit;

        $sqlu[] = "UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}";


        if ($rs->fields['gltid'] == $gltid_to_check)
        {
          echo "<br><br>ALL old_gltid=$old_gltid gltid={$rs->fields['gltid']} $deb :: $cre // $totdeb :::: $totcre <br>\n";
        }

        $old_gltid = $rs->fields['gltid'];
        $old_gltdid = $rs->fields['gltdid'];

        $rs->moveNext();
      }
      $sqlu[] = "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL";
      $base->db->commitTrans();


      //=======++CHECK

      if ($deb <> $cre) die("<h1>GA BALANCE $deb ::: $cre</h1>");
      if (ABS(round($totdeb) - round($totcre)) > 5)
      {
        echo "<br>TOTAL GA BALANCE $totdeb :::: $totcre";
        echo "CHECK BAL: $deb == $cre <br>\nCOAID;DEBET;CREDIT<br>\n";
        foreach ($coaidcek as $k=>$v)
        {
          echo "$k;{$v['debet']};{$v['credit']}<br>\n";
        }
        exit;
      }

      //die('STOP DULU DISINI ... ');

      if ($tipe == 'echo')
      {
        $s = '';
        foreach ($sqlu as $k=>$v)
        {
          $s .= $v . ";\n";
        }
        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE',"<pre>". $s . "</pre>");
        $this->tpl = $tpl;
      }
      else
      {
        $base->array_trans_execute($sqlu);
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
/**
  if (document.getElementById(\'brg\').value == "")
  {
    alert("Please fill Barang");
    return false;
  }
*/  
  if (confirm("Anda Yakin akan fix dan replay WAC ?"))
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
<h1>Fix dan replay Nilai WAC Barang</h1>
<p>
Proses ini akan melakukan fix dan replay WAC dengan mengubah debet/credit <br>
pada seluruh transaksi pengeluaran barang dimulai dengan tanggal yg dipilih. <br>
Bila ada Accounting maka setelah melakukan ini Anda *HARUS* melakukan balance_ledger_tb <br>
pada bulan dan tahun yang terlibat dimulai dari tanggal dipilih sampai sekarang.
</p>
<br>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=fix_wac&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Kode Barang (kosongkan untuk semua)</td>
      <td><input type="text" name="brg" value="" size="8" id="brg" />
              <input type="button" value="..." id="item1" class="button" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');" />
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Fix Mulai Dari Tanggal
      </td>
      <td><input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" />
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Tipe Eksekusi
      </td>
      <td>
      <select name="tipe"><option value="echo">Echo SQL saja, tanpa eksekusi</option><option value="exec">Langsung Eksekusi</option> </select>
      </td>
    </tr>


  </table>
  <input type="button" name="Button" value="simpan"  onClick="plwait();"> 
</form>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>

<script type="text/javascript">
    
    function addBrg(kode, item)
    {
      var o = GetObjectByName("brg");
      o.value = kode;
    }
</script>

      ');
      $this->tpl = $tpl;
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
            $sqlu = "UPDATE hotel_bed SET is_temporary_closed='f', is_booked='t', start_booked='{$rec['reg_date']}' WHERE hbid='{$rec['current_bed_nr']}'";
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

      $sqli[] = "ALTER TABLE bill_patient_row DISABLE TRIGGER tfaiud_bill_patient_row_v2";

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
            $rec['skip_trigger'] = 't';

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
        $sqli[] = "ALTER TABLE bill_patient_row ENABLE TRIGGER tfaiud_bill_patient_row_v2";
        $sqli[] = "UPDATE bill_patient_row SET skip_trigger = 'f' WHERE input_date > '$tgl' AND gmtid='-1' AND bphid=17";
        $sqli[] = "UPDATE bill_patient_row SET description=description||' ' WHERE input_date > '$tgl' AND gmtid='-1' AND bphid=17";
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '4%' AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode LIKE '5%' OR coacode LIKE '4%') AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa_cost = $rs->getMenu2('coaid_cost', 'false', 0);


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
  
  //menampilkan list department di migrasi panel, khusus migrasi
  // author icep@terakorp.com 20-04-2013
  function sub_list_department($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('migrasi_dept_list.html');
    $tpl->defineDynamicBlock('row');
    $is_inactive = $this->get_var('is_inactive');
    $isdel = $this->get_var('isdel');
    $name= $this->get_var('name');
    $dept_list= $this->get_var('dept_list');
    $dept_type= $this->get_var('dept_type');
    
    $this->_fill_static_dept_migrasi($base,$tpl);
    
    $addSql = "";
    if($name!='')
        $addSql .= " AND lower(name_short) LIKE lower('%".$name."%') ";
    
    if($is_inactive!='')
        $addSql .= " AND is_inactive = '".$is_inactive."'";
    
    if($isdel!='')
        $addSql .= " AND is_del = '".$isdel."' ";
        
    if($dept_list!='')
        $addSql .= " AND is_dept_list = '".$dept_list."' ";
        
    if($dept_type!='')
        $addSql .= " AND dept_type= '".$dept_type."' ";
        
    $sql = "SELECT * FROM department
            WHERE 1=1 ".$addSql."
            ORDER BY name_short";
    $rs = $base->dbquery($sql);

	if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    
    $vno = 1;
    while (!$rs->EOF)
    {
      $href = "?mod=migrasi_panel&cmd=view_department&did={$rs->fields['did']}&".MYSID;
	  $href_delete = "?mod=migrasi_panel_noheader&cmd=view_before_delete_dept&did={$rs->fields['did']}&".MYSID;
      //echo $href;
      $edit = $base->getLang('Edit');
	  
      $fungsi = '<input type="button" name="Button"  value="{Edit}" onClick="window.location.replace(\''.$href.'\')"/>';
	  $fungsi .= '&nbsp; <input type="button" name="Button"  value="Hapus" onClick="NewWindow(\''.$href_delete.'\', \'myname\', \'900\', \'900\', \'yes\')"/>';
                             
      $tpl->AssignDynamic('row', array(
        'NAME'    => $rs->fields['name_short'],
        'LONGNAME'=> $rs->fields['name_formal'],
        'CODE'    => "&nbsp;{$rs->fields['iphone']}",
        'WAIT'    => "&nbsp;{$rs->fields['waitnum']}",
		'START'		=> "&nbsp;{$rs->fields['start_hour']}",
		'END'			=> "&nbsp;{$rs->fields['end_hour']}",
        'LOCATION'=> "&nbsp;{$rs->fields['dept_location']}",
        'VFUNGSI'=>$fungsi,
        'VNO'=> $vno++,
        //'Edit'=>$base->getLang('Edit'),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $cbsql = "SELECT 'Active' as name, 'f' as status UNION ALL SELECT 'Inactive' as name, 't' as status";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_inactive =  $cbrs->getMenu2('is_inactive',$is_inactive,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'True' as name, 't' as status UNION ALL SELECT 'False' as name, 'f' as status";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_isdel =  $cbrs->getMenu2('isdel',$isdel,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT dept_type ,dept_type as id FROM department GROUP BY dept_type";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_dept_type =  $cbrs->getMenu2('dept_type',$dept_type,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'Administrasi' as name, '1' as id 
              UNION ALL SELECT 'Poliklinik dan UGD' as name, '2' as id
              UNION ALL SELECT 'Unit Penunjang' as name, '3' as id
              UNION ALL SELECT 'Office' as name, '4' as id
              UNION ALL SELECT 'Lain-lain' as name, '5' as id";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_dept_list =  $cbrs->getMenu2('dept_list',$dept_list,true,false,0, ' onchange="this.form.submit();" class="textbox"');

	$tpl->assign(array(
        'VNAMA'=>$name,
        'CB_DEPT_TYPE'=>$cb_dept_type,
        'CB_DEPT_LIST'=>$cb_dept_list,
        'CBINACTIVE'=>$cb_inactive,
        'CBISDEL'=>$cb_isdel,
		));
		
    $this->tpl = $tpl;
  }/*}}}*/
  
  //menampilkan form view department di migrasi panel, khusus migrasi
  // author icep@terakorp.com 20-04-2013
  function sub_view_department($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('migrasi_dept_view_detail.html');

	$did = $this->get_var('did');
	$tpl->assign('SID',MYSID);
	$tpl->defineDynamicBlock('row');
	
	$this->_fill_static_dept_migrasi($base,$tpl);
    
	$sql = "SELECT a.*,(b.dcccode || '  ' || b.dccname) as dccname  FROM department a    
			LEFT JOIN dept_cost_center b ON a.dccid=b.dccid  
			WHERE a.did='" . $did . "'";
	$rs = $base->dbquery($sql);

	$sql2 = "SELECT * FROM department WHERE did='" . $did . "'";
	$rs2 = $base->dbquery($sql2);

	if (!$rs)
	{
    $tpl = $base->getMessagePage('No data.');
	}
	else
	{

	$tpl->assign('TITLE', $base->getLang('Detail Department') );

	$plasma_lokasi = ($rs->fields('plid')) ? $base->dbGetOne("SELECT plname FROM plasma_lokasi WHERE plid = " . $rs->fields('plid')) : '';
    
    if($rs->fields['iis_dept_list']=='1'){
        $menu_list_d = $base->getLang('Administrasi');
    }else if ($rs->fields['is_dept_list']=='2'){
        $menu_list_d = $base->getLang('Poliklinik dan UGD');
    }else if ($rs->fields['is_dept_list']=='3'){
        $menu_list_d = $base->getLang('Unit Penunjang');
    }else if ($rs->fields['is_dept_list']=='4'){
        $menu_list_d = $base->getLang('Office');
    }else if ($rs->fields['is_dept_listt']=='5'){
        $menu_list_d = $base->getLang('Lain-lain');
    }else{
        $menu_list_d = '';
    }
	$tpl->assign(array(
      'DEPT_CODE' => '&nbsp;' . $rs->fields('dept_code'),
      'DEPTNAME'   => '&nbsp;' . $rs->fields('name_short'),
      'DEPTNAME_LONG' => '&nbsp;' . $rs->fields('name_formal'),
      'IPHONE' => '&nbsp;' . $rs->fields('iphone'),
      'DESCRIPTION' => '&nbsp;' . $rs->fields('description'),
      'START' => '&nbsp;' . $rs2->fields('start_hour'),
	  'END' => '&nbsp;' . $rs2->fields('end_hour'),
      'DEPT_LOCATION' => '&nbsp;' . $rs->fields('dept_location'),
	  'DID' => $rs->fields('did'),
	  'VDID'     => $this->get_var('did'),
	  'VCOST' =>'&nbsp;' . $rs->fields('dccname'),	  
	  'PLASMA_LOCATION'	=>	'&nbsp;' .$plasma_lokasi,
      'VDEPT_TYPE' => '&nbsp;' . $rs->fields('dept_type'),
      'VMENU_LIST_D' => '&nbsp;' .$menu_list_d,
      'VINACTIVE' => ($rs->fields('is_inactive')=='f')? '&nbsp;Active' : '&nbsp;Inactive',
      'VISDEL' => ($rs->fields('is_del')=='f')? '&nbsp;False' : '&nbsp;True',
	  'VIS_SUB_DEPT' => ($rs->fields('is_sub_dept')=='f')? '&nbsp;False' : '&nbsp;True',
      
	  ));
    }
    
    $mytype = array(
		'COA Consult Fee (inpatient)' => 'consult_in',
		'COA Consult Fee (outpatient)' => 'consult_out',
		'COA OT Fee (inpatient)' => 'ot_in',
		'COA OT Fee (outpatient)' => 'ot_out',
		'COA Treatment Fee (inpatient)' => 'treatment_in',
		'COA Treatment Fee (outpatient)' => 'treatment_out',
	);
			
	foreach($mytype as $k=>$v)
	{	
		$coa = $base->dbquery("SELECT g.coacode||' '||g.coaname as coaname,g.coaid, h.coacode||' '||h.coaname as coaname_cogs,d.coaid_cost,(SELECT coacode||' '||coaname FROM gl_coa WHERE coaid=d.coaid_provision) AS provisi
							   FROM department_coa d
										LEFT JOIN gl_coa g ON (d.coaid=g.coaid)
										LEFT JOIN gl_coa h ON (d.coaid_cost=h.coaid)
								where mytype='$v' AND did=$did ORDER BY d.coaid");

		$tpl->assignDynamic('row',array(
            'VCOA' => $coa->fields['coaname'],
            'VCOACOGS' => $coa->fields['coaname_cogs'],
            'TCOA' => $k,
        ));
        
        $coaid_provision = $coa->fields['provisi'];
  
        $tpl->parseConcatDynamic('row');
	}
    
    $tpl->assign(array('VJDOC' =>'&nbsp;' . $coaid_provision));
	
	$this->tpl = $tpl;
  }/*}}}*/
  
  //menampilkan form tambah department di migrasi panel, khusus migrasi
  // author icep@terakorp.com 20-04-2013
  function sub_add_department($base)/*{{{*/
  {
    //$base->db->debug="true";
    $did = $this->get_var('did');
    $edit = $this->get_var('edit');
    //echo "edit=".$edit;
    //if($edit=='t')
	   $tpl = $base->_get_tpl('migrasi_dept_edit.html');
    //else
        //$tpl = $base->_get_tpl('migrasi_add_department.html');
	$tpl->defineDynamicBlock('row');
	
    $this->_fill_static_dept_migrasi($base,$tpl);
    
	if($edit=='t'){
    	$sql = "SELECT * FROM department WHERE did='" . $this->Q['did']."'";
    	$rs = $base->dbquery($sql);
    	$plid = $rs->fields['plid'];
    	$sql2 = "SELECT * FROM department WHERE did='" . $this->Q['did'] . "'";
    	$rs2 = $base->dbquery($sql2);
    	$dccid=$rs->fields['dccid'];
        
    	$sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
    	$rs4 = $base->dbquery($sql4);
    	$tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
    		
    	$sqP = "SELECT plname,plid FROM plasma_lokasi";
      	$rsP = $base->dbquery($sqP);
    	$cbPlasma = $rsP->getMenu2('plid', $plid, true,false,0, 'class="textbox"');
        
        //Flaging untuk keperluan list department di laporan atau menu2 lainnya yang berhubungan
        $is_dept_list = $rs->fields['is_dept_list'];
        $rs_dept = $base->dbquery("(SELECT 'Administrasi', 1) UNION ALL
                    (SELECT 'Polikklinik dan UGD', 2) UNION ALL
                    (SELECT 'Unit Penunjang', 3) UNION ALL 
                    (SELECT 'Office', 4) UNION ALL
                    (SELECT 'Other', 5)");
        if ($rs)
    	{
    		$tpl->assign(array(
    			'DEPT_CODE' => $rs->fields['dept_code'],
    			'DEPTNAME'   => $rs->fields['name_short'],
    			'DEPTNAME_LONG' => $rs->fields['name_formal'],
    			'IPHONE' => $rs->fields['iphone'],
    			'DESCRIPTION' => $rs->fields['description'],
    			'START' => $rs2->fields['start_hour'],
    			'END' => $rs2->fields['end_hour'],
    			'DEPT_LOCATION' => $rs->fields['dept_location'],
    			'DID' => $rs->fields['did'],
    			'cbPlasma'			=>	$cbPlasma,
                'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'class="textbox"'),
                'VEDIT' => 't',
    		));
    		//$sql4 = "SELECT * FROM department_coa where mytype='consult_in'";
    		
    		
    		$rs5 = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
    				FROM gl_coa
    				WHERE coacode LIKE '2%' AND allow_post=TRUE
    				ORDER BY coacode");
    		$tpl->assign('VJDOC', $rs5->getMenu2('jdoc',$this->get_var('jdoc',$selected->fields['coaid_provision']),false,false,0, 'class="textbox"'));
    	
    		//print_r($rs);	
    					
    		$tpl->assign(array(
    				'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.SID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
    				));
        }
    }else{
        
        //die("undercontruction");
        
        $did = $this->get_var('did');
		
		$sql = "SELECT * FROM department WHERE is_sub_dept='t' AND did='".intval($did)."'";

		$rs = $base->dbquery($sql);
		if (!$rs)
		{
		}
		else
		{
			$tpl->assign('TITLE', $base->getLang('Tambah Department') );
			$tpl->assign(array(
				'DEPT_CODE' => $rs->fields('dept_code'),
				'DEPTNAME'   => $rs->fields('name_short'),
				'DEPTNAME_LONG' => $rs->fields('name_formal'),
				'IPHONE' => $rs->fields('iphone'),
				'DESCRIPTION' => $rs->fields('description'),
				'WORK_HOURS' => $rs->fields('work_hours'),
				'DEPT_LOCATION' => $rs->fields('dept_location'),
				'DID' => $rs->fields('did'),
                'VEDIT' => 'f',
		));
			//$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
			//$rs4 = $base->dbquery($sql4);
			$consultIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$consultOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$otIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$otOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$treatmentIn = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$treatmentOut = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '4%' AND allow_post=TRUE
							ORDER BY coacode");
			$rs5 = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
					FROM gl_coa
					WHERE coacode LIKE '2%' AND allow_post=TRUE
					ORDER BY coacode");
            //add icep 100712,  Flaging untuk keperluan list department di laporan atau menu2 lainnya yang berhubungan
            $rs_dept = $base->dbquery("(SELECT 'Administrasi', 1) UNION ALL
                        (SELECT 'Polikklinik dan UGD', 2) UNION ALL
                        (SELECT 'Unit Penunjang', 3) UNION ALL 
                        (SELECT 'Office', 4) UNION ALL
                        (SELECT 'Other', 5)");
			
			
			$tpl->assign(array(
					'TOMBOL'=> '<input type="button" class="buttons" name="tambah2" value="Tambah Akun Baru" onClick="NewWindow(\'?mod=poly_gl_edit_coa&gctid=4&'.MYSID.'\', \'myname\', \'600\', \'400\', \'auto\')">',
					'VCONSULT_IN' => $consultIn->getMenu2('mytype[consult_in]',$this->get_var('consult_in'),false,false,0,'class="textbox"'),
					'VCONSULT_OUT' => $consultOut->getMenu2('mytype[consult_out]',$this->get_var('consult_out'),false,false,0,'class="textbox"'),
					'VOT_IN' => $otIn->getMenu2('mytype[ot_in]',$this->get_var('ot_in'),false,false,0,'class="textbox"'),
					'VOT_OUT' => $otOut->getMenu2('mytype[ot_out]',$this->get_var('ot_out'),false,false,0,'class="textbox"'),
					'VTREATMENT_IN' => $treatmentIn->getMenu2('mytype[treatment_in]',$this->get_var('treatment_in'),false,false,0,'class="textbox"'),
					'VTREATMENT_OUT' => $treatmentOut->getMenu2('mytype[treatment_out]',$this->get_var('treatment_out'),false,false,0,'class="textbox"'),
					'VJDOC' => $rs5->getMenu2('jdoc',$jdoc,false,false,0, 'class="textbox"'),
                    'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'class="textbox"'),//add icep 100712  
					));			

            $sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
            $rs4 = $base->dbquery($sql4);
            $tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
		
        } 
        //echo "ada";
    }
    $sqP = "SELECT plname,plid FROM plasma_lokasi";
   	$rsP = $base->dbquery($sqP);
    $cbPlasma = $rsP->getMenu2('plid', $plid, true,false,0, 'class="textbox"');
        
    $cbsql = "SELECT 'Active' as name, 'f' as status UNION ALL SELECT 'Inactive' as name, 't' as status";
	$cbrs  = $base->dbQuery($cbsql);
    $is_inactive = ($edit=='t')? $rs->fields['is_inactive']:$is_inactive;
	$cb_inactive =  $cbrs->getMenu2('is_inactive',$is_inactive,false,false,0, ' class="textbox"');
    
    $cbsql = "SELECT 'True' as name, 't' as status UNION ALL SELECT 'False' as name, 'f' as status";
	$cbrs  = $base->dbQuery($cbsql);
    $isdel = ($edit=='t')? $rs->fields['is_del']:$isdel;
	$cb_isdel =  $cbrs->getMenu2('isdel',$isdel,false,false,0, ' class="textbox"');
	
	$sql_dept = ($edit=='t')? $base->dbgetone("SELECT is_sub_dept FROM department WHERE did=".$did):"";
	if ($sql_dept=='t'){
		$select1 = 'selected="selected"';
		$select2 = "";
	}else{
		$select1 = "";
		$select2 = 'selected="selected"';
	}
    
    $tpl->assign(array(
        'cbPlasma' => $cbPlasma,
        'CBINACTIVE' => $cb_inactive,
        'CBISDEL' => $cb_isdel,
        'VDEPT_TYPE' => ($edit=='t')? $rs->fields['dept_type']:$dept_type,
        'START' => $this->get_var('start_hour'),
        'END' => $this->get_var('end_hour'),
        'DISP1' => ($edit=='t')?'':'none',
        'DISP2' => ($edit=='t')?'none':'',
		'select1'	=> $select1,
		'select2'	=> $select2,
	));
    
    $mytype = array(
    			'COA Consult Fee (inpatient)' => 'consult_in',
    			'COA Consult Fee (outpatient)' => 'consult_out',
    			'COA OT Fee (inpatient)' => 'ot_in',
    			'COA OT Fee (outpatient)' => 'ot_out',
    			'COA Treatment Fee (inpatient)' => 'treatment_in',
    			'COA Treatment Fee (outpatient)' => 'treatment_out',
    		);
    		
	foreach($mytype as $k=>$v)
	{	
		if($did!='')
            $addSql = " AND did=$did";
        $selected = $base->dbquery("SELECT coaid,coaid_cost,coaid_provision FROM department_coa 
				where mytype='$v' ".$addSql);
			
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$coacogs = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
									FROM gl_coa
									WHERE (coacode LIKE '4%' OR coacode LIKE '5%') AND allow_post=TRUE
									ORDER BY coacode");
		
					
		$tpl->assignDynamic('row',array(
            'VCOA' => $coa->getMenu2("mytype[".$v."]",$this->get_var($v,$selected->fields['coaid']),false,false,0,'class="textbox"'),
            'VCOACOGS' => $coacogs->getMenu2("mytypecogs[".$v."]",$this->get_var($v,$selected->fields['coaid_cost']),false,false,0,'class="textbox"'),
            'TCOA' => $k,
         ));
        //$selected->fields['coaid'] = '';
         $tpl->parseConcatDynamic('row');
	}
    $this->tpl = $tpl;
  }/*}}}*/
  
    
  //proses penambahan department
  // author icep@terakorp.com 20-04-2013
  function sub_act_add_department($base)/*{{{*/
  {
    //$base->db->debug = true;
	$tpl = $base->_get_tpl('one_var.html');
	$did = $this->get_var('did');
    $edit = $this->get_var('edit');
	$tpl->assign('SID',SID);
    
    $sqli = array();
        
	if($edit=='t'){	
        $sql = "SELECT dept_code,name_short,name_formal,iphone,description,start_hour,end_hour,dept_location,modify_id,modify_time,dccid,is_dept_list,
                    plid, is_inactive, is_del, dept_type,is_sub_dept
				FROM department WHERE did=$did";
		$rs = $base->dbquery($sql);
		
		$record = array();
		$record['dept_code'] = $this->get_var('dept_code');
		$record['name_short'] = $this->get_var('deptname');
		$record['name_formal'] = $this->get_var('deptname_long');
		$record['iphone'] = $this->get_var('iphone');
		$record['description'] = $this->get_var('description');
		$record['start_hour'] = $this->get_var('start_hour');
		$record['end_hour'] = $this->get_var('end_hour');
		$record['dept_location'] = $this->get_var('dept_location');
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['modify_time'] = date('Y-m-d');
		$record['dccid'] = $this->get_var('dccid');
        $record['is_dept_list'] = $this->get_var('is_dept_list');//add icep 100712
        $record['plid'] = $this->get_var('plid'); 
        $record['is_inactive'] = $this->get_var('is_inactive'); 
        $record['is_del'] = $this->get_var('isdel'); 
        $record['dept_type'] = $this->get_var('dept_type'); 
		$record['is_sub_dept']		= $this->get_var('is_sub_dept');
        
		$sqli[] = $base->db->getUpdateSQL($rs,$record);
		//var_dump($record);die();		
		$mytype = $this->get_var('mytype');
		$mytypecogs = $this->get_var('mytypecogs');
		foreach($mytype as $k=>$v)
		{
			$sql2 = "SELECT * FROM department_coa WHERE mytype='$k' AND did=$did";
			$rs2 = $base->dbquery($sql2);
						
			$record2 = array();
			$record2['coaid'] = $v;
			$record2['coaid_cost'] = $mytypecogs[$k];
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_time'] = date('Y-m-d');
			$record2['coaid_provision'] = $this->get_var('jdoc');
			
			if($rs2->EOF)
			{
				$record2['create_id'] = $_SESSION['userdata']->pid;
				$record2['create_time'] = date('Y-m-d');
				$record2['did'] = $did;
				$record2['mytype'] = $k;
				
			
				$sqli[] = $base->db->getInsertSQL($rs2,$record2);
			}
			else
				$sqli[] = $base->db->getUpdateSQL($rs2,$record2);				
		}
		
		
		// khusus untuk LAB dan RAD, update juga ke parameter/tindakan masing2
		if($did == 15)
		{
			$sqli[] = "UPDATE laboratory_param 
					   SET coaid = ".$mytype['treatment_out'].",
					   	   coaid_inpatient = ".$mytype['treatment_in'].",
						   coaid_cost = ".$mytypecogs['treatment_out'].",
						   coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
						   coaid_provision = ".$this->get_var('jdoc');
		}	
		if($did == 16)
		{
			$sqli[] = "UPDATE radiologi_setup 
					   SET coaid = ".$mytype['treatment_out'].",
					   	   coaid_inpatient = ".$mytype['treatment_in'].",
						   coaid_cost = ".$mytypecogs['treatment_out'].",
						   coaid_cost_inpatient = ".$mytypecogs['treatment_in'].",
						   coaid_provision = ".$this->get_var('jdoc');
		}	
	}else{
	   $sql = "SELECT * FROM department WHERE did=-1";
		$rs = $base->dbquery($sql);

		$record = array();
		$record['dept_type'] = '0';
		$record['dept_code'] = $this->P['dept_code'];
		$record['name_short'] = $this->P['deptname'];
		$record['name_formal'] = $this->P['deptname_long'];
		$record['iphone'] = $this->P['iphone'];
		$record['description'] = $this->P['description'];
		$record['start_hour'] = $this->P['start_hour'];
		$record['end_hour'] = $this->P['end_hour'];
		$record['dept_location'] = $this->P['dept_location'];
		$record['sig_line'] = 't';
		$record['sig_stamp'] = 't';
		$record['admit_inpatient'] = 't';
		$record['admit_outpatient'] = 't';
		$record['has_oncall_doc'] = 't';
		$record['has_oncall_nurse'] = 't';
		$record['does_surgery'] = 't';
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['dccid'] = $this->P['dccid'];
        $record['is_dept_list'] = $this->P['is_dept_list'];
        $record['plid'] = $this->P['plid']; 
        $record['is_inactive'] = $this->P['is_inactive']; 
        $record['is_del'] = $this->P['isdel']; 
        $record['dept_type'] = $this->P['dept_type'];
		$record['is_sub_dept']		= $this->P['is_sub_dept'];
		echo "creatid=".$record['create_id']." modifid=".$record['modify_id'];
		$sqli[] = $base->db->getInsertSQL($rs,$record);
		 
		$mytype = $this->get_var('mytype');
		foreach($mytype as $k=>$v)
		{
			/*$sql2 = "SELECT did,coaid,mytype,modify_id,modify_time FROM department_coa WHERE 1=2";
			$rs2 = $base->dbquery($sql2);
			
			$record2 = array();
			$record2['did'] = "currval('department_did_seq')";
			$record2['coaid'] = $v;
			$record2['mytype'] = $k;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_time'] = date('Y-m-d');
			$sqli[] = $base->db->getInsertSQL($rs2,$record2); */
			
			$sqli[] = "INSERT INTO department_coa(did,coaid,mytype,coaid_provision,modify_id,modify_time) VALUES(currval('department_did_seq'),".$v.",'".$k."','".$this->get_var('jdoc')."',".$_SESSION['userdata']->pid.",now()) ";
		}
	}
    	
	if($base->db->debug == true)
	{
		echo '<pre>';
		print_r($this->P);
		print_r($sqli);
		echo '</pre>';
		die('DEBUG');
	}
	
	$ret = $base->array_trans_execute($sqli);
    //var_dump($sqli);die();
	if ($ret == '')
	{			
		if($edit=='t')
            $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'index.php?mod=migrasi_panel&cmd=view_department&did='.$did.'&'.MYSID.'\');</script>');
        else
            $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'index.php?mod=migrasi_panel&cmd=list_department&'.MYSID.'\');</script>');
	}
	else //error
	{
		$tpl->Assign('ONE',$ret);
	}				
		

    $this->tpl = $tpl;
  }/*}}}*/
  
  // proses reset department di kembalikan seperti master di teramedikv3.1
  // author icep@terakorp.com 20-04-2013
  // jalankan dulu reset_department.sql trus data di injek ulang dengan insert_department.sql
  function sub_reset_department($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $base->db->debug = true;
      set_time_limit(0);
      $files = array(
          "reset_department.sql",
          "insert_department.sql"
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
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_department&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/
  
  function sub_view_before_delete_dept($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('migrasi_dept_list_hardcode.html');
    $tpl->defineDynamicBlock('row');
    $is_inactive = $this->get_var('is_inactive');
    $isdel = $this->get_var('isdel');
    $name= $this->get_var('name');
    $dept_list= $this->get_var('dept_list');
    $dept_type= $this->get_var('dept_type');
	$did = $this->get_var('did');
    
    $this->_fill_static_dept_migrasi($base,$tpl);
    
   
        
    $sql = "SELECT * FROM department
            WHERE 1=1 AND did in (5,8,15,16,18,23,26,27,29,46,54,57,61,66,67,77,81,97) --hardcode
            ORDER BY name_short";
    $rs = $base->dbquery($sql);

	if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    
    $vno = 1;
    while (!$rs->EOF)
    {
      $href = "?mod=migrasi_panel&cmd=view_department&did={$rs->fields['did']}&".MYSID;
	  $href_delete = "?mod=migrasi_panel&cmd=view_before_delete_dept&did={$rs->fields['did']}&".MYSID;
      //echo $href;
      $edit = $base->getLang('Edit');
	  
      $fungsi = '<input type="button" name="Button"  value="{Edit}" onClick="window.location.replace(\''.$href.'\')"/>';
	  $fungsi .= '&nbsp; <input type="button" name="Button"  value="Hapus" onClick="NewWindow(\''.$href_delete.'\', \'myname\', \'900\', \'900\', \'yes\')"/>';
                             
      $tpl->AssignDynamic('row', array(
        'NAME'    => $rs->fields['name_short'],
        'LONGNAME'=> $rs->fields['name_formal'],
        'CODE'    => "&nbsp;{$rs->fields['iphone']}",
        'WAIT'    => "&nbsp;{$rs->fields['waitnum']}",
		'START'		=> "&nbsp;{$rs->fields['start_hour']}",
		'END'			=> "&nbsp;{$rs->fields['end_hour']}",
        'LOCATION'=> "&nbsp;{$rs->fields['dept_location']}",
        'VFUNGSI'=>$fungsi,
        'VNO'=> $vno++,
        //'Edit'=>$base->getLang('Edit'),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $cbsql = "SELECT 'Active' as name, 'f' as status UNION ALL SELECT 'Inactive' as name, 't' as status";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_inactive =  $cbrs->getMenu2('is_inactive',$is_inactive,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'True' as name, 't' as status UNION ALL SELECT 'False' as name, 'f' as status";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_isdel =  $cbrs->getMenu2('isdel',$isdel,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT dept_type ,dept_type as id FROM department GROUP BY dept_type";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_dept_type =  $cbrs->getMenu2('dept_type',$dept_type,true,false,0, ' onchange="this.form.submit();" class="textbox"');
    
    $cbsql = "SELECT 'Administrasi' as name, '1' as id 
              UNION ALL SELECT 'Poliklinik dan UGD' as name, '2' as id
              UNION ALL SELECT 'Unit Penunjang' as name, '3' as id
              UNION ALL SELECT 'Office' as name, '4' as id
              UNION ALL SELECT 'Lain-lain' as name, '5' as id";
	$cbrs  = $base->dbQuery($cbsql);
	$cb_dept_list =  $cbrs->getMenu2('dept_list',$dept_list,true,false,0, ' onchange="this.form.submit();" class="textbox"');
	
	$name_dept = $base->dbgetone("SELECT name_formal FROM department WHERE did=".$did);

	$tpl->assign(array(
        'VNAMA'=>$name,
        'CB_DEPT_TYPE'=>$cb_dept_type,
        'CB_DEPT_LIST'=>$cb_dept_list,
        'CBINACTIVE'=>$cb_inactive,
        'CBISDEL'=>$cb_isdel,
		'LIST_DEPT' => $base->getLang('List Department Hard code'),
		'vname_dept'=> $name_dept,
		'vdid'		=> $did,
		));
		
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_delete_department($base)/*{{{*/
  {
    //$base->db->debug = true;
	$did = $this->get_var('did');
	
	//cek ke registrasi pasien
	$chek = $base->dbgetone("SELECT 'ada' FROM regpatient WHERE current_dept_nr=".$did." LIMIT 1");
	if ($chek =='ada'){
		die("<script> alert('Delete Departement Gagal,sudah ada registrasi pasien. Mohon Reset registrasi terlebih dahulu'); window.close();</script>");
	}else {
		$ok = $base->dbquery("DELETE FROM department WHERE did=".$did);
		
		if($base->db->debug==true){
			$url = "?mod=migrasi_panel_noheader&cmd=view_before_delete_dept&did=".$did;
			$base->db->rollBackTrans();
			die("<script>alert('DEBUG');window.location.replace('$url')</script>");
		}
		
		if($ok){
			//$urlbalik = "?mod=migrasi_panel&cmd=upload_nilai_normal_lab&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Delete berhasil');
				  window.opener.refresh_page();
				 window.close();</script>");
		}else {
			return $this->rollback_and_error_page($base,"DELETE ERROR ");
		}
		
	}
  }
  
  function _fill_static_dept_migrasi($base,&$tpl)/*{{{*/
  {
    $tpl->assign(array(
        'Edit'=>$base->getLang('Edit'),
        'LIST' => $base->getLang('List of Departments'),
        'SID' => MYSID,
        'Nama'=>$base->getlang('Nama'),
        'search'=>$base->getLang('Search'),
        'INACTIVE'=>$base->getLang('Active / Inactive'),
        'ISDEL'=>$base->getLang('Is del'),
        'DEPT_TYPE'=>$base->getLang('Department Types'),
        'DEPT_LIST'=>$base->getLang('List Of Departments Menu'),
        'Telepon'=>$base->getlang('Telepon'),
		'Jml.Pasien_Tunggu'=>$base->getlang('Jml.Pasien Tunggu'),
		'Jam_Kerja'=>$base->getlang('Jam Kerja'),
		'Lokasi'=>$base->getlang('Lokasi'),
        'FUNGSI'=>$base->getlang('Fungsi'),
        'KODE' =>  '&nbsp;' . $base->getLang('Kode'),
        'NAMA' => '&nbsp;' . $base->getLang('Nama'),
        'NAMA_LONG'  => '&nbsp;' . $base->getLang('Nama Departemen'),
        'TELEPON' => '&nbsp;' . $base->getlang('Telepon'),
        'TIPE' => '&nbsp;' . $base->getLang('Tipe'),
        'DESKRIPSI' => '&nbsp;' . $base->getLang('Deskripsi'),
        'JAM_KERJA' => '&nbsp;' . $base->getLang('Jam Kerja'),
        'LOKASI' => '&nbsp;' . $base->getLang('Lokasi'),
        'DOBACK' => $base->getLang('Kembali'),
        'COA' => $base->getLang('COA'),
        'SALES' => $base->getLang('COA SALES'),
        'DOEDIT'     => $base->getLang('Edit'),
	    'DFT_TINDAKAN'     => $base->getLang('Daftar Tindakan'),
        'TCOST' => $base->getLang('Cost Center'),
	    'JDOC' => $base->getLang('Hutang Jasa Dokter'),
        'LOKASI PLASMA'	=>	$base->getLang('Lokasi Plasma'),
        'KODE' =>  $base->getLang('Kode'),
        'NAMA' => $base->getLang('Nama'),
        'NAMA_LONG'  => $base->getLang('Nama Departemen'),
        'TELEPON' => $base->getlang('Telepon'),
        'DESKRIPSI' => $base->getLang('Deskripsi'),
        'JAM_KERJA' => $base->getLang('Jam Kerja'),
        'SAMPLE'	=> $base->getLang('(Contoh : 07:30 - 17:00)'),
        'LOKASI' => $base->getLang('Lokasi'),
        'Y' => $base->getLang('Ya'),
		'T' => $base->getLang('Tidak'),
        'SAMPAI' => $base->getLang('Sampai'),
		'DOBACK' => $base->getLang('Kembali'),
		'CONSULT_IN'	=>	$base->getLang('COA Consult Fee (inpatient)'),
		'CONSULT_OUT'	=>	$base->getLang('COA Consult Fee (outpatient)'),
		'OT_IN'	=>	$base->getLang('COA OT Fee (inpatient)'),
		'OT_OUT'	=>	$base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
		'TREATMENT_IN'	=>	$base->getLang('COA Treatment Fee (inpatient)'),
		'TREATMENT_OUT'	=>	$base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
		'COSTC'=> $base->getLang('Cost Center'),
		'JDOC'=> $base->getLang('Jasa Hutang Dokter'),
		'MENU_LIST_D'=> $base->getLang('Menu List Department'),  
        'TITLE' => $base->getLang('Edit Detail Poliklinik'),
		'KODE' => $base->getLang('Kode'),
		'NAMA' => $base->getLang('Nama'),
		'NAMA_LONG' => $base->getLang('Nama Poliklinik'),
		'TELEPON' => $base->getlang('Telepon'),
		'TIPE' => $base->getLang('Tipe'),
		'DESKRIPSI' => $base->getLang('Deskripsi'),
		'JAM_KERJA' => $base->getLang('Jam Kerja'),
		'LOKASI' => $base->getLang('Lokasi'),
		'Y' => $base->getLang('Ya'),
		'T' => $base->getLang('Tidak'),
		'DOBACK' => $base->getLang('Kembali'),
        'COA' => $base->getLang('COA'),
		'SALES' => $base->getLang('COA SALES'),
		'CONSULT_IN' =>	$base->getLang('COA Consult Fee (inpatient)'),
		'CONSULT_OUT' => $base->getLang('COA Consult Fee (outpatient)'),
		'OT_IN'	=> $base->getLang('COA OT Fee (inpatient)'),
		'OT_OUT' =>	$base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
		'TREATMENT_IN' => $base->getLang('COA Treatment Fee (inpatient)'),
		'TREATMENT_OUT' => $base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
		'SID' => MYSID,
		'COSTC' => $base->getLang('Cost Center'),
		'JDOC' => $base->getLang('Jasa Hutang Dokter'),
		'LOKASI PLASMA' => $base->getLang('Lokasi Plasma'),
		//'cbPlasma'			=>	$cbPlasma,
        'MENU_LIST_D' => $base->getLang('List Of Departments Menu'),//add icep 100712  
        //'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'class="textbox"'),//add icep 100712 
        'SAMPLE' => $base->getLang('(Contoh : 07:30 - 17:00)'),
        'INACTIVE' => $base->getLang('Active / Inactive'),
        'ISDEL' => $base->getLang('Is del'),    
		'POLY'	=> $base->getLang('Is Poli'),
    ));
  }/*}}}*/

  function sub_upload_nilai_normal_lab($base)
  {
	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('upload_download_nilai_normal.html');
	$mode = $this->get_var('mode');
	if ($mode=='download')
	{
		$csv = new Bs_CsvUtil;
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="nilai_normal.csv"');
		$separator = ";";
		$hdr = array("LPNID","LPID","Nama Pemeriksaan","Jenis kelamin","Dari Umur","Sampai Umur","MIN","MAX","REF","NREF CHOICE","Tipe Hasil");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		
		$sql = "select b.lpid,a.lpnid,a.ref,a.jkel, 
					a.var1 as var1,
					a.var2 as var2,
					a.note,
					a.min, a.max , a.nref_choise,b.tipe_hasil
				from laboratory_param b LEFT JOIN lab_param_nreff a  ON (a.lpid = b.lpid and a.is_del = 'f')
				 order by a.lpid";
		$rs = $base->dbquery($sql);
		
		while (!$rs->EOF)
		{
			$arr = array();
			$arr[] = $rs->fields['lpnid'];
			$arr[] = $rs->fields['lpid'];
			$arr[] = $base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid=".$rs->fields['lpid']);
			$arr[] = $rs->fields['jkel'];
			$arr[] = $rs->fields['var1'];
			$arr[] = $rs->fields['var2'];
			$arr[] = $rs->fields['min'];
			$arr[] = $rs->fields['max'];
			$arr[] = $rs->fields['ref'];
			$arr[] = $rs->fields['nref_choise'];
			$arr[] = $rs->fields['tipe_hasil'];
			echo $csv->arrayToCsvString($arr,$separator)."\n";
			$rs->moveNext();
		}
		
		exit;
	}
	elseif ($mode == 'upload')
	{
		//$base->db->debug = true;
		$bs = new Bs_CsvUtil;
		$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		$fp = @fopen($files[0]['tmp_name'],'r');
		if (!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		$sep = "\t";
		$ok = true;
		$i=0;
		
		
		while (!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			
			if ($i == 0) //check for separator first and other requirement
			{
				if (count($csv[0]) < 4)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if (count($csv[0]) < 4)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 4){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!='LPNID') return $this->sub_error_page($base,$base->getLang("1st column must 'LPNID'"));
				$i++;continue;//skip header
			
			}
				
				if((trim($csv[0][0])=='') && (intval($csv[0][1]) !=0))
				{
					$sql = "INSERT INTO lab_param_nreff(lpid,jkel,var1,var2,min,max,ref,nref_choise) VALUES(
						".intval($csv[0][1]).",'".$csv[0][3]."',".intval($csv[0][4]).",".intval($csv[0][5]).",".floatval($csv[0][6]).",
						".floatval($csv[0][7]).",'".$csv[0][8]."',".intval($csv[0][9])."
					)";
				}
				else if((trim($csv[0][0])!='') && (intval($csv[0][1]) !=0)){
					$sql = "UPDATE lab_param_nreff SET 
						lpid = ".intval($csv[0][1]).",
						jkel ='".$csv[0][3]."',
						var1 =".intval($csv[0][4]).",
						var2 =".intval($csv[0][5]).",
						min  =".floatval($csv[0][6]).",
						max  =".floatval($csv[0][7]).",
						ref  ='".$csv[0][8]."',
						nref_choise =".intval($csv[0][9])."
					WHERE lpnid=".intval($csv[0][0]);
				}
				else{
					continue;
				}
				$ok = $base->dbquery($sql);
				
				if((intval($csv[0][10]) >= 1) || (intval($csv[0][10]) < 5)){
					$ok = $base->dbQuery("Update laboratory_param SET tipe_hasil=".intval(trim($csv[0][10]))." WHERE lpid=".intval($csv[0][1])."");
				}
		}
		
		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('<script>alert("DEBUG");'.$alertnya.'</script>');
		}
		
		if($ok){
			$urlbalik = "?mod=migrasi_panel&cmd=upload_nilai_normal_lab&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$loggingerror
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR ".$sql);
		}
	}
	
	
	
	$this->tpl = $tpl;
  }
  
  
  function sub_upload_download_user($base)
  {
	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('upload_download_user.html');
	$tpl ->defineDynamicBlock('row');
	
	$sql_gdg = "SELECT kode_otoritas_d,otoritas_d FROM mst_otoritas_d";
	$rs_gdg = $base->dbQuery($sql_gdg);
	while(!$rs_gdg->EOF){
		$tpl->assignDynamic('row',array(
			'VKODE' => $rs_gdg->fields['kode_otoritas_d'],
			'VGUDANG' =>  $rs_gdg->fields['otoritas_d']
		));
		$tpl->parseConcatDynamic('row');
		
		$rs_gdg->movenext();
	}
	
	$mode = $this->get_var('mode');
	if ($mode=='download')
	{
	   //$base->db->debug =true;
		$csv = new Bs_CsvUtil;
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="login_user.csv"');
		$separator = ";";
		$hdr = array("LoginID","PID","Nama Pasien","Login Name","Login Pass","Kode Gudang","Webgroups");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		
		$sql = "SELECT a.*,b.login_id,b.gudang,b.webgroups FROM person a LEFT JOIN web_users b ON (a.pid=b.pid) WHERE a.pid < 0";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$arr = array();
			$arr_gudang = array();
			$arr_gudang = unserialize($rs->fields['gudang']);
			$data_gudang="";
			if(is_array($arr_gudang)){
				foreach($arr_gudang as $k => $v){
					$data_gudang.= "".$v.'::';
				}
			}

			$arr_group = array();
			$arr_group = unserialize($rs->fields['webgroups']);
			$data_group="";
			if(is_array($arr_group)){
				foreach($arr_group as $k => $v){
					$data_group.= "".$v.'::';
				}
			}

			
			$arr[] = $rs->fields['login_id'];
			$arr[] = $rs->fields['pid'];
			$arr[] = $rs->fields['name_real'];
			$arr[] = $rs->fields['login_name'];
			$arr[] = "";
			$arr[] = $data_gudang;
			$arr[] = $data_group;
			echo $csv->arrayToCsvString($arr,$separator)."\n";
			$rs->moveNext();
		}
		
		exit;
	}
	elseif ($mode == 'upload')
	{
	  // $base->db->debug =true;
		$bs = new Bs_CsvUtil;
		$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		$fp = @fopen($files[0]['tmp_name'],'r');
		if (!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		$sep = "\t";
		$ok = true;
		$i=0;
		
		
		while (!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			
			if ($i == 0) //check for separator first and other requirement
			{
				if (count($csv[0]) < 4)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if (count($csv[0]) < 4)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 4){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				echo $csv[0][0];
				if (strtoupper(rtrim($csv[0][0]))!=strtoupper('LoginID')) return $this->sub_error_page($base,$base->getLang("1st column must 'LoginID'"));
				$i++;continue;//skip header
			
			}
				
				$vgudang = "";
				if(trim($csv[0][5]) != ''){
					$arr_gudang = array();
					$gudang = explode('::',$csv[0][5]);
					foreach($gudang as $k => $v){
						if($v !=trim(''))
							$arr_gudang[] = $v;
					}
					
					$vgudang = serialize($arr_gudang);
				}


				$vwebgroup = "";
				if(trim($csv[0][6]) != ''){
                   $arr_group = array();
					$grp = explode('::',$csv[0][6]);
                    $ixx  = 0;

					foreach($grp as $k => $v){
					   $ixx=$v;
						if($v !=trim(''))
							$arr_group[$ixx] = $v;

            $itungarray   = count($arr_group).'<br>';                            

            for($i22=0; $i22<=$itungarray; $i22++){
           
					$vwebgroup = serialize($arr_group);
                    
            }
            


					}
					
				}


				
				if((trim($csv[0][0])=='') && (intval($csv[0][1]) !=0))
				{
					if((trim($csv[0][3]) != '') or (trim($csv[0][4]) != '')){
						$sql = "INSERT INTO web_users(login_name,login_pass,pid,gudang,webgroups) VALUES(
							'".$csv[0][3]."',md5('".$csv[0][4]."'),".intval($csv[0][1]).",'".$vgudang."','".$vwebgroup."')
						";
						$ok = $base->dbquery($sql);
					}
				}
				else if((trim($csv[0][0])!='') && (intval($csv[0][1]) !=0)){
					if((trim($csv[0][3]) != '') or (trim($csv[0][4]) != '')){
                       
                       $pidnya =  trim(intval($csv[0][1]));
						$sql = "UPDATE web_users SET 
							login_name = '".$csv[0][3]."',
							login_pass =md5('".$csv[0][4]."'),
							pid			= ".$pidnya.",
							gudang		= '".$vgudang."',
							webgroups		= '".$vwebgroup."'
						WHERE login_id=".intval($csv[0][0]);
						$ok = $base->dbquery($sql);
					}
				}
				else{
					continue;
				}
			
		}
		
		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('<script>alert("DEBUG");'.$alertnya.'</script>');
		}
		
		if($ok){
			$urlbalik = "?mod=migrasi_panel&cmd=upload_download_user&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$loggingerror
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR ".$sql);
		}
	}
	
	$this->tpl = $tpl;
  }
  
  function sub_upload_download_jadwal_dokter($base)
  {
	loadclass('Bs_CsvUtil');
	$tpl = $base->_get_tpl('upload_download_jadwal_dokter.html');
	$tpl ->defineDynamicBlock('row');
	$mode = $this->get_var('mode');
	$sql_dept ="SELECT * FROM department WHERE is_dept_list IN ('2','3')";
	$rs_dept =$base->dbQuery($sql_dept);
	while(!$rs_dept->EOF){
		$tpl->assignDynamic('row',array(
			'VKODE' => $rs_dept->fields['did'],
			'VDEPT' =>  $rs_dept->fields['name_formal']
		));
		$tpl->parseConcatDynamic('row');
		
		$rs_dept->movenext();
	}
	
	
	if ($mode=='download')
	{
		$csv = new Bs_CsvUtil;
		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="jadwal_dokter.csv"');
		$separator = ";";
		$hdr = array("ScheduleID","DepartmentID","DoctorID","Nama Dokter","Kode Weekday","Mulai jam","Mulai menit","Sampai Jam","Menit Jam","Ruang","Lama Periksa");
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		
		$sql = "SELECT a.pid as id,a.name_real,b.* FROM person a LEFT JOIN doctor_schedule b ON (a.pid=b.pid) WHERE a.pid < 0 and is_doctor='t'";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$arr = array();
			$arr[] = $rs->fields['dsid'];
			$arr[] = $rs->fields['did'];
			$arr[] = $rs->fields['id'];
			$arr[] = str_replace(',','',$rs->fields['name_real']);
			$arr[] = $rs->fields['weekday'];
			$arr[] = $rs->fields['start_hour'];
			$arr[] = $rs->fields['start_minute'];
			$arr[] = $rs->fields['end_hour'];
			$arr[] = $rs->fields['end_minute'];
			$arr[] = $rs->fields['daily_room'];
			$arr[] = $rs->fields['spare_time'];
			echo $csv->arrayToCsvString($arr,$separator)."\n";
			$rs->moveNext();
		}
		
		exit;
	}
	elseif ($mode == 'upload')
	{
		//$base->db->debug = true;
		$bs = new Bs_CsvUtil;
		$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
		$fp = @fopen($files[0]['tmp_name'],'r');
		if (!$fp){
			return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->BeginTrans();
		$sep = "\t";
		$ok = true;
		$i=0;
		
		
		while (!feof($fp))
		{
			$str = rtrim(fgets($fp,16384));
			$csv = $bs->csvArrayToArray(array($str),$sep);
			
			if ($i == 0) //check for separator first and other requirement
			{
				if (count($csv[0]) < 4)//separatornya salah
				{
					$old_csv = $csv;
					$sep = ';';
					$csv = $bs->csvArrayToArray(array($str),$sep);
					//check again
					if (count($csv[0]) < 4)
					{
						$old_csv = $csv;
						$sep = ',';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 4){
							return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
						}
					}
				}
				//valid?
				if (strtoupper(rtrim($csv[0][0]))!=strtoupper('ScheduleID')) return $this->sub_error_page($base,$base->getLang("1st column must 'ScheduleID'"));
				$i++;continue;//skip header
			
			}
				
				if((trim($csv[0][0])==''))
				{
					if((trim($csv[0][1]) != '') and (trim($csv[0][2]) != '')){
						$sql = "INSERT INTO doctor_schedule(did,pid,weekday,start_hour,start_minute,end_hour,end_minute,daily_room,spare_time) VALUES(
							".intval($csv[0][1]).",".intval($csv[0][2]).",".intval($csv[0][4]).",".intval($csv[0][5]).",".intval($csv[0][6]).",".intval($csv[0][7]).",".intval($csv[0][8]).",'".$csv[0][9]."',".intval($csv[0][10]).")
						";
						$ok = $base->dbquery($sql);
					}
				}
				else if((trim($csv[0][0])!='')){
					if((trim($csv[0][1]) != '') and (trim($csv[0][2]) != '')){
						$sql = "UPDATE doctor_schedule SET 
								did=".intval($csv[0][1]).",
								pid=".intval($csv[0][2]).",
								weekday=".intval($csv[0][4]).",
								start_hour=".intval($csv[0][5]).",
								start_minute=".intval($csv[0][6]).",
								end_hour=".intval($csv[0][7]).",
								end_minute=".intval($csv[0][8]).",
								daily_room='".$csv[0][9]."',
								spare_time=".intval($csv[0][10])."
						WHERE dsid=".intval($csv[0][0]);
						$ok = $base->dbquery($sql);
					}
				}
				else{
					continue;
				}
			
		}
		
		if($base->db->debug==true){
			$base->db->rollBackTrans();
			die('<script>alert("DEBUG");'.$alertnya.'</script>');
		}
		
		if($ok){
			$urlbalik = "?mod=migrasi_panel&cmd=upload_download_jadwal_dokter&".MYSID;
			$base->db->commitTrans();
			die("<script>alert('Upload berhasil');$loggingerror
				 window.location.replace('$urlbalik');</script>");
		}
		else
		{
			return $this->rollback_and_error_page($base,"UPDATE ERROR ".$sql);
		}
	}
	
	$this->tpl = $tpl;
  }
  
  /*==================== BEGIN UPDOL DATA PRINCIPAL ==============*/
  function sub_updol_principal($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('updol_principal.html');
	$tpl->assign(array(
	'SID'	=> MYSID,
	'Update_Pasien'	=>$base->getLang('update pasien'),
	'untuk'			=>$base->getLang('untuk'),
	'Simpan'		=>$base->getLang('simpan'),
	));
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_updol_principal($base)/*{{{*/
	{
		$tipe = $this->get_var('tipe');
		if($tipe=='download'){
			require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
			$objReader = PHPExcel_IOFactory::createReader('Excel5');
			$objPHPExcel = $objReader->load(dirname(__FILE__)."/data_principal.xls");

			$sql = "SELECT * from mst_pabrik ORDER BY nama_pabrik";
			$rs = $base->dbquery($sql);

			$row = 12;
			while (!$rs->EOF)
			{
				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValue("A{$row}", $rs->fields['kode_pabrik'])
				->setCellValue("B{$row}", $rs->fields['nama_pabrik'])
				->setCellValue("C{$row}", $rs->fields['alamat_pabrik'])
				->setCellValue("D{$row}", $rs->fields['kota_pabrik'])
				->setCellValue("E{$row}", $rs->fields['kode_pos'])
				->setCellValue("F{$row}", $rs->fields['ket_pabrik'])
				->setCellValue("G{$row}", " ".$rs->fields['kontak']);
				$rs->moveNext();
				$row++;
			}
			$objPHPExcel->setActiveSheetIndex(0);
			$xls = 'data_principal';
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
			foreach($data as $key=>$col)
			{
				//1-11 tuh header aja so skip
				if($key>=12){
					$kode_pabrik = trim($col[1]);
					$nama_pabrik = str_replace("'", "''", trim($col[2]));
					$alamat_pabrik = str_replace("'", "''", trim($col[3]));
					$kota_pabrik = str_replace("'", "''", trim($col[4]));
					$kode_pos = trim($col[5]);
					$ket_pabrik = str_replace("'", "''", trim($col[6]));
					$kontak =  str_replace("'", "''", trim($col[7]));
					
					//cek kalo kode nama_pabrik kosong dan namanya kosong skip
					if(($kode_pabrik != '')&&($nama_pabrik != ''))
					{
						if (strlen($kode_pabrik ) > 4 ) {
							$base->db->rollBackTrans();
							die("<script type='text/javascript'>alert('Kode pabrik \"$kode_pabrik\" lebih dari 4 karakter. Kode pabrik maksimal 4 karakter.');
									window.location.replace('?mod=migrasi_panel&cmd=updol_principal&".MYSID."');</script>");
						} else {
							//cek kode_pabrik kalo ada update kalo ga ada insert
							$cekkode = $base->dbGetOne("SELECT count(a.kode_pabrik) FROM mst_pabrik a WHERE a.kode_pabrik = '".$col[1]."' ");
							if($cekkode==0)
							{
								$sql = "INSERT INTO mst_pabrik(kode_pabrik, nama_pabrik,alamat_pabrik,kota_pabrik,kode_pos,ket_pabrik,kontak) VALUES 
										('".$kode_pabrik."','".$nama_pabrik."','".$alamat_pabrik."','".$kota_pabrik."','".$kode_pos."','".$ket_pabrik."','".$kontak."')";
							}
							elseif($cekkode==1)
							{
								$sql = "UPDATE mst_pabrik SET 
											nama_pabrik		= '".$nama_pabrik."', 
											alamat_pabrik		= '".$alamat_pabrik."', 
											kota_pabrik		= '".$kota_pabrik."',
											kode_pos		= '".$kode_pos."',
											ket_pabrik		= '".$ket_pabrik."',
											kontak		= '".$kontak."'
										WHERE kode_pabrik = '".$kode_pabrik."'";
							}elseif($cekkode>1){
								$loggingerror[] = "Data : kode pabrik[".$kode_pabrik. "] : nama pabrik[".$nama_pabrik."] > duplicate count";
								continue;
							}else{
								$loggingerror[] = "Data : kode pabrik[".$kode_pabrik. "] : nama pabrik[".$nama_pabrik."] > minus count";
								continue;
							}
							$ok = $base->dbquery($sql);
						}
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
				$urlbalik = "?mod=migrasi_panel&cmd=updol_principal&".MYSID;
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
	/*==================== END UPDOL DATA PRINCIPAL ==============*/

}

// vim: sw=2 ts=2 foldmethod=marker cindent
