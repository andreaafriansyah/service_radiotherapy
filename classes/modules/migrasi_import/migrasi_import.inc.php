<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2012-06-05 12:51:42 PM
 * Showing main App migrasi_import
 *
*/
loadClass('dateparse');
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
    if ($this->get_var('mod') == 'migrasi_panel') {
      $tpl = $base->_get_tpl("module_flow_migrasi_panel.html");
    }else{
      $tpl = $base->_get_tpl("module_flow.html");
    }
    $tpl->assign('IMG', 'Migrasi Panel');
    $tpl->assign(array(
      'url' => $base->kcfg['url'],
      'basedir' => $base->kcfg['basedir'],
      'dbhost' => $base->kcfg['dbhost'],
      'dbname' => $base->kcfg['dbname'],
      'dbport' => $base->kcfg['dbport'],
    ));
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
    else 
      return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    // $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
    $this->tpl->assign('ONE', '');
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
      $show = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_reset_menu'");
      if ($show == 't') {
        $menus = array(
       $base->getLang('System') => array('custom_report.png',array(
                $base->getLang('Setup') => array('custom_report.png',array(
                        $base->getLang('List Table Reset') => '?mod=migrasi_panel&cmd=list_table_reset&' . MYSID,     
                        $base->getLang('Hide/Unhide Menu Reset') => '?mod=migrasi_panel&cmd=hide_unhide&' . MYSID,     
                )),
                $base->getLang('Reset') => array('custom_report.png',array(
                        $base->getLang('Aplikasi HIS') => '?mod=migrasi_panel&cmd=reset&' . MYSID,
                        $base->getLang('Teramobile') => '?mod=migrasi_panel&cmd=reset_mobile&' . MYSID,     
                )),
                $base->getLang('Monitoring') => array('custom_report.png',array(
                        $base->getLang('Check Teramedik V3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
                        $base->getLang('Monitoring Migrasi Data') => '' . MYSID,     
                )),
                $base->getLang('Lainnya') => array('custom_report.png',array(
                        $base->getLang('Peremajaan Data Barang') => '?mod=migrasi_panel&cmd=peremajaan_barang&' . MYSID,     
                        $base->getLang('Update Config PPN') => '?mod=migrasi_panel&cmd=update_ppn_config&' . MYSID,
                )),
                
             
        //   $base->getLang('RESET TRANS INCLUDE PASIEN (kecuali masterdata spt. dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans&' . MYSID,
        // $base->getLang('RESET TRANS (kecuali masterdata spt. pasien,dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans_reg&' . MYSID,
        //         $base->getLang('RESET Pasien, Dokter, User') => '?mod=migrasi_panel&cmd=reset_part&tipe=dokter&' . MYSID,
        //         $base->getLang('RESET Obat, Supplier') => '?mod=migrasi_panel&cmd=reset_part&tipe=obat&' . MYSID,
        //         $base->getLang('RESET Tindakan, Persalinan, Operasi, Paket, Alat, Penjamin') => '?mod=migrasi_panel&cmd=reset_part&tipe=tindakan&' . MYSID,
        //         $base->getLang('RESET MASTER & TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=masterlabrad&' . MYSID,
        //         $base->getLang('RESET ONLY TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=labrad&' . MYSID,
        //         $base->getLang('RESET ALL ! ') => '?mod=migrasi_panel&cmd=reset_all&' . MYSID,
        //         $base->getLang('CHECK TERAMEDIKV3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
        //         //$base->getLang('Reset dokter') => '?mod=migrasi_panel&cmd=reset_dokter&' . MYSID,
        //         //$base->getLang('Acak Nama Dokter') => '?mod=migrasi_panel&cmd=acak_dokter*' . MYSID,
        //         //$base->getLang('Reset Journal only') => '?mod=migrasi_panel&cmd=reset_journal&' . MYSID,
        //         $base->getLang('PEREMAJAAN Data Barang ! ') => '?mod=migrasi_panel&cmd=peremajaan_barang&' . MYSID,
        )),
        $base->getLang('Migrasi Data') => array('custom_report.png','?mod=migrasi_panel&cmd=migrasi_data&' . MYSID),
    
//         //add icep 300413
//         $base->getLang('Setup Department') => array('custom_report.png',array(
//                 $base->getLang('Department') => '?mod=migrasi_panel_department&cmd=poly_dept_list&' . MYSID,
//                 //$base->getLang('Tambah Department') => '?mod=migrasi_panel&cmd=add_department&' . MYSID,
//                 $base->getLang('Reset Department') => '?mod=migrasi_panel&cmd=reset_department&' . MYSID,
//         )),

//         $base->getLang('Perusahaan Penjamin') => array('custom_report.png',array(
//                 $base->getLang('List Penjamin') => '?mod=migrasi_panel&cmd=list&submod=penjamin&subcmd=penjamin_list&' . MYSID,
//                 $base->getLang('Reset Penjamin') => '?mod=migrasi_panel&cmd=reset_penjamin&' . MYSID,
//                 $base->getLang('Import Penjamin') => '?mod=migrasi_panel&cmd=import_penjamin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_penjamin&' . MYSID,
//         )),
//         $base->getLang('Supplier') => array('custom_report.png',array(
//                 $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=farmasi_data_pbf&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_supplier&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_supplier&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_supplier&' . MYSID,
//         )),
//         $base->getLang('Fixed Asset') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
//                 $base->getLang('List Fixed Asset') => '?mod=migrasi_panel&cmd=list&submod=fixed_asset&subcmd=list_fa&' . MYSID,
//                 $base->getLang('Reset Fixed Asset') => '?mod=migrasi_panel&cmd=reset_fa&' . MYSID,
//                 $base->getLang('Import Fixed Asset') => '?mod=migrasi_panel&cmd=import_fa&' . MYSID,
//                 $base->getLang('Reset Fixed Asset Category') => '?mod=migrasi_panel&cmd=reset_fa_category&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_fa&' . MYSID,
//                 $base->getLang('Generate Journal Migrasi') => '?mod=migrasi_panel&cmd=generate_journal_fa&' . MYSID,
//         )),

//         $base->getLang('Obat/Alkes') => array('custom_report.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
//                 $base->getLang('List Obat') => '?mod=migrasi_panel&cmd=list&submod=farmasi_list_obat_barang&' . MYSID,
//                 //$base->getLang('Reset Obat') => '?mod=migrasi_panel&cmd=reset_obat&' . MYSID,
//                 //$base->getLang('Import Barang') => '?mod=migrasi_panel&cmd=import_obat&' . MYSID,
//                 //$base->getLang('Download Template Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_barang&' . MYSID,
//                 $base->getLang('Upload Download Barang') => '?mod=migrasi_panel&cmd=import_obat&' . MYSID,
//                 $base->getLang('Import Tarif Obat') => '?mod=migrasi_panel&cmd=import_tarif_obat&' . MYSID,
//                 $base->getLang('Download Template Tarif Obat') => '?mod=migrasi_panel&cmd=export_tarif_obat&' . MYSID,
//                 $base->getLang('Import Stock Barang') => '?mod=migrasi_panel&cmd=import_stock_barang&' . MYSID,
//                 $base->getLang('Download Template Stock Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_stock_barang&' . MYSID,
//                 $base->getLang('Download List Gudang') => '?mod=migrasi_panel&cmd=dl_list_gudang&' . MYSID,
//                 $base->getLang('Upload Download Satuan Barang') => '?mod=migrasi_panel&cmd=updol_satuan&' . MYSID,
//                 $base->getLang('Upload Download Satuan Dosis') => '?mod=migrasi_panel&cmd=import_obat_satuan_dosis&' . MYSID,
//                 $base->getLang('Upload Download Data Principal') => '?mod=migrasi_panel&cmd=updol_principal&' . MYSID,
//                 $base->getLang('Upload Download Data Obat -> PBF') => '?mod=migrasi_panel&cmd=upload_obat_pbf&' . MYSID,
//                 $base->getLang('Check Unmatch Inventory Daily') => '?mod=migrasi_panel&cmd=check_inventory_daily&' . MYSID,
//                 $base->getLang('Refresh Inventory Daily') => '?mod=migrasi_panel&cmd=refresh_inventory_daily&' . MYSID,
//         )),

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
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list_migrasi_ar&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_arpenjamin&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_arpenjamin&' . MYSID,
								$base->getLang('Import (AR Manual)') => '?mod=migrasi_panel&cmd=import_arpenjamin_manual&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_arpenjamin&' . MYSID,
        )),
        $base->getLang('A/P Supplier') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=finance_ap&subcmd=list_ap_spk&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apmanual&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apmanual&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apsupplier&' . MYSID,
        )),
/*
        $base->getLang('A/P Supplier (jurnal subledger)') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apsupplier&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apsupplier&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apsupplier&' . MYSID,
        )),
*/        
        $base->getLang('A/P Dokter') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apdokter&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apdokter&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apdokter&' . MYSID,
        )),
        )),
//         $base->getLang('Upload Masterdata')=> array('upload.png',array(
//                 $base->getLang('Pegawai')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload_pegawai&' . MYSID,
//                 $base->getLang('Login Akses')  => '?mod=migrasi_panel&cmd=upload_download_user&' . MYSID,
//                 $base->getLang('Jadwal Dokter')  => '?mod=migrasi_panel&cmd=upload_download_jadwal_dokter&' . MYSID,
//                 $base->getLang('Pasien')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload&' . MYSID,
//                 $base->getLang('Peralatan')  => '?mod=migrasi_panel&cmd=list&submod=upload_peralatan&subcmd=form_upload_peralatan&' . MYSID,
//                 $base->getLang('Tindakan Non Medis')  => '?mod=migrasi_panel&cmd=list&submod=migrasi_panel&subcmd=upload_nonmedis&' . MYSID,
                
//                 //$base->getLang('Tarif Laboratorium')  => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_lab&' . MYSID,
//                 //$base->getLang('Nilai Normal Laboratorium')  => '?mod=migrasi_panel&cmd=upload_nilai_normal_lab&' . MYSID,
//                 $base->getLang('Laboratorium') => array('setup.png',
//                     array(
//                         $base->getLang('Tindakan Laboratorium') => '?mod=migrasi_panel_laboratorium&cmd=updol_lab&' .MYSID,
//                         $base->getLang('Parent Child')          => '?mod=migrasi_panel_laboratorium&cmd=updol_parent_child&' . MYSID,
//                         $base->getLang('Nilai Normal')          => '?mod=migrasi_panel_laboratorium&cmd=updol_nilai_normal&' .MYSID,
//                         $base->getLang('Tarif Laboratorium')    => '?mod=migrasi_panel_laboratorium&cmd=updol_tarif_lab&' .MYSID,
//                     )),
                
//                 $base->getLang('Tarif Radiologi') => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_rad&' . MYSID,
//                 $base->getLang('Tarif Tindakan') => '?mod=migrasi_panel&cmd=list&submod=poly_ctrl&subcmd=setup_tarif&' . MYSID,
//                 $base->getLang('Tarif Visite Dokter') => '?mod=migrasi_panel&cmd=list&submod=tarif_visite_upload&' . MYSID,
//                 $base->getLang('Tarif Operasi') => '?mod=migrasi_panel&cmd=list&submod=tarif_operasi_upload&' . MYSID,
//                 $base->getLang('MCU') => array('setup.png',
//                           array(
//                                 $base->getLang('MCU Module')          => '?mod=migrasi_panel_mcu&cmd=mcu_updol_module&' . MYSID,
//                                 $base->getLang('MCU Paket')           => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket&' . MYSID,
//                                 $base->getLang('MCU Paket Detail')    => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket_detail&' . MYSID,
//                                 $base->getLang('MCU Paket Penjamin')  => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket_penjamin&' . MYSID,
//                           )),
//                 //$base->getLang('Tarif Rawat Inap')  => '?mod=upload_tarif_ranap&' . MYSID,
//                 //$base->getLang('Tarif Askes') => '?mod=upload_askes&cmd=form_upload&' . MYSID   
//         )),

//         $base->getLang('Rekam Medis')=> array('upload.png',array(
//                 $base->getLang('Registrasi Pasien Lama') => array('akuntansi.png',array(
//                 $base->getLang('List Registrasi') => '?mod=migrasi_panel&cmd=list_regpatient&' . MYSID,
//                 //$base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_regpatient&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_regpatient&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_regpatient&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//         )),
//         $base->getLang('Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
//                 $base->getLang('List Pasien Rawin') => '?mod=migrasi_panel&cmd=list_rawin&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_rawin&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_rawin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_rawin&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//                 $base->getLang('Download Kelas dan Bed') => '?mod=migrasi_panel&cmd=dl_bed&' . MYSID,
//                 $base->getLang('Download Penjamin') => '?mod=migrasi_panel&cmd=dl_penjamin&' . MYSID,
//         )),
//         $base->getLang('Billing Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
//                 $base->getLang('List Billing Pasien Rawin') => '?mod=migrasi_panel&cmd=list_bill_rawin&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_bill_rawin&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_bill_rawin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_bill_rawin&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//                 $base->getLang('Download Bill Header') => '?mod=migrasi_panel&cmd=dl_bill_header&' . MYSID,
//         )),
//         $base->getLang('Down Payment Pasien') => array('akuntansi.png',array(
//                 $base->getLang('List DP Pasien') => '?mod=migrasi_panel&cmd=list_dp_pasien&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_dp_pasien&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_dp_pasien&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_dp_pasien&' . MYSID,
//         )),

//         )),

      
        $base->getLang('QC')=> array('upload.png',
            array(
              $base->getLang('Check setup TERAMEDIKV3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
              $base->getLang('Check After Go Live') => '?mod=migrasi_panel&cmd=check_after_golive&' . MYSID,
        $base->getLang('Check WAC Abnormal') => '?mod=migrasi_panel&cmd=check_wac&' . MYSID,
      )),

      $base->getLang('Fix Tools') => array('akuntansi.png',array(
              $base->getLang('Edit Share Dokter / RS di Billing') => '?mod=migrasi_panel&cmd=edit_billing&' . MYSID,
              $base->getLang('Backdate Registrasi') => '?mod=migrasi_panel&cmd=backdate_registrasi&' . MYSID,
              //$base->getLang(' &nbsp; ') => '?mod=migrasi_panel',
        //$base->getLang('Warehouse / Obat') => array('akuntansi.png',array(
        //$base->getLang('FIX WAC Yg debet+credit nya 0 dan gttid=60 (Item production)') => '?mod=migrasi_panel&cmd=fix_wac&' . MYSID,
        $base->getLang('Edit WAC di Tanggal Tertentu') => '?mod=migrasi_panel&cmd=edit_wac&' . MYSID,
        $base->getLang('Edit WAC Penerimaan Barang') => '?mod=migrasi_panel&cmd=edit_wac_penerimaan&' . MYSID,
        $base->getLang('Fix WAC Utk Transaksi GTTID 10,20,52,53,59') => '?mod=migrasi_panel&cmd=fix_wac_transaction&' . MYSID,
        $base->getLang('Replay ID Stok') => '?mod=migrasi_panel&cmd=replay_stock_id&' . MYSID,
              //$base->getLang(' &nbsp;  ') => '?mod=migrasi_panel',
              $base->getLang('Balance Ledger &amp; TB') => '?mod=migrasi_panel&cmd=balance_tb&' . MYSID,
              $base->getLang('Edit GL Journal') => '?mod=migrasi_panel&cmd=edit_jurnal&' . MYSID,
              $base->getLang('Laporan Monitoring WACC') => '?mod=migrasi_panel&cmd=monitoring_wacc_search&init=t&'.MYSID,
              //)),
        )),     
        $base->getLang('SMHG') => array('akuntansi.png',array(
          $base->getLang('Migrasi Perjanjian') => '?mod=migrasi_patmig&cmd=migrasi_perjanjian&' . MYSID,
          $base->getLang('Update Harga Jual (Upload)') => '?mod=farmasi_master_migrasi&cmd=update_harga_barang_via_upload&' . MYSID,
        )),
        

    );        
      }else{
        $menus = array(
       $base->getLang('System') => array('custom_report.png',array(
                $base->getLang('Setup') => array('custom_report.png',array(
                        $base->getLang('List Table Reset') => '?mod=migrasi_panel&cmd=list_table_reset&' . MYSID,     
                        $base->getLang('Hide/Unhide Menu Reset') => '?mod=migrasi_panel&cmd=hide_unhide&' . MYSID,     
                )),
                $base->getLang('Monitoring') => array('custom_report.png',array(
                        $base->getLang('Check Teramedik V3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
                        $base->getLang('Monitoring Migrasi Data') => '' . MYSID,     
                )),
                $base->getLang('Lainnya') => array('custom_report.png',array(
                        $base->getLang('Peremajaan Data Barang') => '?mod=migrasi_panel&cmd=peremajaan_barang&' . MYSID,     
                )),
                
             
        //   $base->getLang('RESET TRANS INCLUDE PASIEN (kecuali masterdata spt. dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans&' . MYSID,
        // $base->getLang('RESET TRANS (kecuali masterdata spt. pasien,dokter,obat,supplier dsj)') => '?mod=migrasi_panel&cmd=reset_trans_reg&' . MYSID,
        //         $base->getLang('RESET Pasien, Dokter, User') => '?mod=migrasi_panel&cmd=reset_part&tipe=dokter&' . MYSID,
        //         $base->getLang('RESET Obat, Supplier') => '?mod=migrasi_panel&cmd=reset_part&tipe=obat&' . MYSID,
        //         $base->getLang('RESET Tindakan, Persalinan, Operasi, Paket, Alat, Penjamin') => '?mod=migrasi_panel&cmd=reset_part&tipe=tindakan&' . MYSID,
        //         $base->getLang('RESET MASTER & TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=masterlabrad&' . MYSID,
        //         $base->getLang('RESET ONLY TARIF Lab, Rad') => '?mod=migrasi_panel&cmd=reset_part&tipe=labrad&' . MYSID,
        //         $base->getLang('RESET ALL ! ') => '?mod=migrasi_panel&cmd=reset_all&' . MYSID,
        //         $base->getLang('CHECK TERAMEDIKV3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
        //         //$base->getLang('Reset dokter') => '?mod=migrasi_panel&cmd=reset_dokter&' . MYSID,
        //         //$base->getLang('Acak Nama Dokter') => '?mod=migrasi_panel&cmd=acak_dokter*' . MYSID,
        //         //$base->getLang('Reset Journal only') => '?mod=migrasi_panel&cmd=reset_journal&' . MYSID,
        //         $base->getLang('PEREMAJAAN Data Barang ! ') => '?mod=migrasi_panel&cmd=peremajaan_barang&' . MYSID,
        )),
        $base->getLang('Migrasi Data') => array('custom_report.png','?mod=migrasi_panel&cmd=migrasi_data&' . MYSID),
    
//         //add icep 300413
//         $base->getLang('Setup Department') => array('custom_report.png',array(
//                 $base->getLang('Department') => '?mod=migrasi_panel_department&cmd=poly_dept_list&' . MYSID,
//                 //$base->getLang('Tambah Department') => '?mod=migrasi_panel&cmd=add_department&' . MYSID,
//                 $base->getLang('Reset Department') => '?mod=migrasi_panel&cmd=reset_department&' . MYSID,
//         )),

//         $base->getLang('Perusahaan Penjamin') => array('custom_report.png',array(
//                 $base->getLang('List Penjamin') => '?mod=migrasi_panel&cmd=list&submod=penjamin&subcmd=penjamin_list&' . MYSID,
//                 $base->getLang('Reset Penjamin') => '?mod=migrasi_panel&cmd=reset_penjamin&' . MYSID,
//                 $base->getLang('Import Penjamin') => '?mod=migrasi_panel&cmd=import_penjamin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_penjamin&' . MYSID,
//         )),
//         $base->getLang('Supplier') => array('custom_report.png',array(
//                 $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=farmasi_data_pbf&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_supplier&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_supplier&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_supplier&' . MYSID,
//         )),
//         $base->getLang('Fixed Asset') => array('akuntansi.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
//                 $base->getLang('List Fixed Asset') => '?mod=migrasi_panel&cmd=list&submod=fixed_asset&subcmd=list_fa&' . MYSID,
//                 $base->getLang('Reset Fixed Asset') => '?mod=migrasi_panel&cmd=reset_fa&' . MYSID,
//                 $base->getLang('Import Fixed Asset') => '?mod=migrasi_panel&cmd=import_fa&' . MYSID,
//                 $base->getLang('Reset Fixed Asset Category') => '?mod=migrasi_panel&cmd=reset_fa_category&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_fa&' . MYSID,
//                 $base->getLang('Generate Journal Migrasi') => '?mod=migrasi_panel&cmd=generate_journal_fa&' . MYSID,
//         )),

//         $base->getLang('Obat/Alkes') => array('custom_report.png',array( //'?mod=keuangan_gl&type=accounting&' . MYSID,
//                 $base->getLang('List Obat') => '?mod=migrasi_panel&cmd=list&submod=farmasi_list_obat_barang&' . MYSID,
//                 //$base->getLang('Reset Obat') => '?mod=migrasi_panel&cmd=reset_obat&' . MYSID,
//                 //$base->getLang('Import Barang') => '?mod=migrasi_panel&cmd=import_obat&' . MYSID,
//                 //$base->getLang('Download Template Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_barang&' . MYSID,
//                 $base->getLang('Upload Download Barang') => '?mod=migrasi_panel&cmd=import_obat&' . MYSID,
//                 $base->getLang('Import Tarif Obat') => '?mod=migrasi_panel&cmd=import_tarif_obat&' . MYSID,
//                 $base->getLang('Download Template Tarif Obat') => '?mod=migrasi_panel&cmd=export_tarif_obat&' . MYSID,
//                 $base->getLang('Import Stock Barang') => '?mod=migrasi_panel&cmd=import_stock_barang&' . MYSID,
//                 $base->getLang('Download Template Stock Barang') => '?mod=migrasi_panel&cmd=dl&xls=std_stock_barang&' . MYSID,
//                 $base->getLang('Download List Gudang') => '?mod=migrasi_panel&cmd=dl_list_gudang&' . MYSID,
//                 $base->getLang('Upload Download Satuan Barang') => '?mod=migrasi_panel&cmd=updol_satuan&' . MYSID,
//                 $base->getLang('Upload Download Satuan Dosis') => '?mod=migrasi_panel&cmd=import_obat_satuan_dosis&' . MYSID,
//                 $base->getLang('Upload Download Data Principal') => '?mod=migrasi_panel&cmd=updol_principal&' . MYSID,
//                 $base->getLang('Upload Download Data Obat -> PBF') => '?mod=migrasi_panel&cmd=upload_obat_pbf&' . MYSID,
//                 $base->getLang('Check Unmatch Inventory Daily') => '?mod=migrasi_panel&cmd=check_inventory_daily&' . MYSID,
//                 $base->getLang('Refresh Inventory Daily') => '?mod=migrasi_panel&cmd=refresh_inventory_daily&' . MYSID,
//         )),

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
								$base->getLang('Import (AR Manual)') => '?mod=migrasi_panel&cmd=import_arpenjamin_manual&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_arpenjamin&' . MYSID,
        )),
        $base->getLang('A/P Supplier (Manual Jurnal A/P)') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=finance_ap&subcmd=list_manual_ap&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apmanual&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apmanual&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apsupplier&' . MYSID,
        )),
/*
        $base->getLang('A/P Supplier (jurnal subledger)') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apsupplier&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apsupplier&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apsupplier&' . MYSID,
        )),
*/        
        $base->getLang('A/P Dokter') => array('custom_report.png',array(
                $base->getLang('List') => '?mod=migrasi_panel&cmd=list&submod=accounting_report&varname=getrep&varvalue=subledger&subcmd=mainpage&' . MYSID,
                $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_apdokter&' . MYSID,
                $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_apdokter&' . MYSID,
                $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_apdokter&' . MYSID,
        )),
        )),
//         $base->getLang('Upload Masterdata')=> array('upload.png',array(
//                 $base->getLang('Pegawai')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload_pegawai&' . MYSID,
//                 $base->getLang('Login Akses')  => '?mod=migrasi_panel&cmd=upload_download_user&' . MYSID,
//                 $base->getLang('Jadwal Dokter')  => '?mod=migrasi_panel&cmd=upload_download_jadwal_dokter&' . MYSID,
//                 $base->getLang('Pasien')  => '?mod=migrasi_panel&cmd=list&submod=upload_patient&subcmd=form_upload&' . MYSID,
//                 $base->getLang('Peralatan')  => '?mod=migrasi_panel&cmd=list&submod=upload_peralatan&subcmd=form_upload_peralatan&' . MYSID,
//                 $base->getLang('Tindakan Non Medis')  => '?mod=migrasi_panel&cmd=list&submod=migrasi_panel&subcmd=upload_nonmedis&' . MYSID,
                
//                 //$base->getLang('Tarif Laboratorium')  => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_lab&' . MYSID,
//                 //$base->getLang('Nilai Normal Laboratorium')  => '?mod=migrasi_panel&cmd=upload_nilai_normal_lab&' . MYSID,
//                 $base->getLang('Laboratorium') => array('setup.png',
//                     array(
//                         $base->getLang('Tindakan Laboratorium') => '?mod=migrasi_panel_laboratorium&cmd=updol_lab&' .MYSID,
//                         $base->getLang('Parent Child')          => '?mod=migrasi_panel_laboratorium&cmd=updol_parent_child&' . MYSID,
//                         $base->getLang('Nilai Normal')          => '?mod=migrasi_panel_laboratorium&cmd=updol_nilai_normal&' .MYSID,
//                         $base->getLang('Tarif Laboratorium')    => '?mod=migrasi_panel_laboratorium&cmd=updol_tarif_lab&' .MYSID,
//                     )),
                
//                 $base->getLang('Tarif Radiologi') => '?mod=migrasi_panel&cmd=list&submod=upload_tarif_rad&' . MYSID,
//                 $base->getLang('Tarif Tindakan') => '?mod=migrasi_panel&cmd=list&submod=poly_ctrl&subcmd=setup_tarif&' . MYSID,
//                 $base->getLang('Tarif Visite Dokter') => '?mod=migrasi_panel&cmd=list&submod=tarif_visite_upload&' . MYSID,
//                 $base->getLang('Tarif Operasi') => '?mod=migrasi_panel&cmd=list&submod=tarif_operasi_upload&' . MYSID,
//                 $base->getLang('MCU') => array('setup.png',
//                           array(
//                                 $base->getLang('MCU Module')          => '?mod=migrasi_panel_mcu&cmd=mcu_updol_module&' . MYSID,
//                                 $base->getLang('MCU Paket')           => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket&' . MYSID,
//                                 $base->getLang('MCU Paket Detail')    => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket_detail&' . MYSID,
//                                 $base->getLang('MCU Paket Penjamin')  => '?mod=migrasi_panel_mcu&cmd=mcu_updol_paket_penjamin&' . MYSID,
//                           )),
//                 //$base->getLang('Tarif Rawat Inap')  => '?mod=upload_tarif_ranap&' . MYSID,
//                 //$base->getLang('Tarif Askes') => '?mod=upload_askes&cmd=form_upload&' . MYSID   
//         )),

//         $base->getLang('Rekam Medis')=> array('upload.png',array(
//                 $base->getLang('Registrasi Pasien Lama') => array('akuntansi.png',array(
//                 $base->getLang('List Registrasi') => '?mod=migrasi_panel&cmd=list_regpatient&' . MYSID,
//                 //$base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_regpatient&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_regpatient&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_regpatient&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//         )),
//         $base->getLang('Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
//                 $base->getLang('List Pasien Rawin') => '?mod=migrasi_panel&cmd=list_rawin&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_rawin&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_rawin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_rawin&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//                 $base->getLang('Download Kelas dan Bed') => '?mod=migrasi_panel&cmd=dl_bed&' . MYSID,
//                 $base->getLang('Download Penjamin') => '?mod=migrasi_panel&cmd=dl_penjamin&' . MYSID,
//         )),
//         $base->getLang('Billing Pasien Rawin Masih Dirawat') => array('akuntansi.png',array(
//                 $base->getLang('List Billing Pasien Rawin') => '?mod=migrasi_panel&cmd=list_bill_rawin&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_bill_rawin&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_bill_rawin&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_bill_rawin&' . MYSID,
//                 $base->getLang('Download Dokter') => '?mod=migrasi_panel&cmd=dl_dokter&' . MYSID,
//                 $base->getLang('Download Bill Header') => '?mod=migrasi_panel&cmd=dl_bill_header&' . MYSID,
//         )),
//         $base->getLang('Down Payment Pasien') => array('akuntansi.png',array(
//                 $base->getLang('List DP Pasien') => '?mod=migrasi_panel&cmd=list_dp_pasien&' . MYSID,
//                 $base->getLang('Reset') => '?mod=migrasi_panel&cmd=reset_dp_pasien&' . MYSID,
//                 $base->getLang('Import') => '?mod=migrasi_panel&cmd=import_dp_pasien&' . MYSID,
//                 $base->getLang('Download Template') => '?mod=migrasi_panel&cmd=dl&xls=std_dp_pasien&' . MYSID,
//         )),

//         )),

      
        $base->getLang('QC')=> array('upload.png',
            array(
              $base->getLang('Check setup TERAMEDIKV3.1') => '?mod=migrasi_panel&cmd=check_teramedik31&' . MYSID,
              $base->getLang('Check After Go Live') => '?mod=migrasi_panel&cmd=check_after_golive&' . MYSID,
        $base->getLang('Check WAC Abnormal') => '?mod=migrasi_panel&cmd=check_wac&' . MYSID,
      )),

      $base->getLang('Fix Tools') => array('akuntansi.png',array(
              $base->getLang('Edit Share Dokter / RS di Billing') => '?mod=migrasi_panel&cmd=edit_billing&' . MYSID,
              $base->getLang('Backdate Registrasi') => '?mod=migrasi_panel&cmd=backdate_registrasi&' . MYSID,
              //$base->getLang(' &nbsp; ') => '?mod=migrasi_panel',
        //$base->getLang('Warehouse / Obat') => array('akuntansi.png',array(
        //$base->getLang('FIX WAC Yg debet+credit nya 0 dan gttid=60 (Item production)') => '?mod=migrasi_panel&cmd=fix_wac&' . MYSID,
        $base->getLang('Edit WAC di Tanggal Tertentu') => '?mod=migrasi_panel&cmd=edit_wac&' . MYSID,
        $base->getLang('Edit WAC Penerimaan Barang') => '?mod=migrasi_panel&cmd=edit_wac_penerimaan&' . MYSID,
        $base->getLang('Fix WAC Utk Transaksi GTTID 10,20,52,53,59') => '?mod=migrasi_panel&cmd=fix_wac_transaction&' . MYSID,
        $base->getLang('Replay ID Stok') => '?mod=migrasi_panel&cmd=replay_stock_id&' . MYSID,
              //$base->getLang(' &nbsp;  ') => '?mod=migrasi_panel',
              $base->getLang('Balance Ledger &amp; TB') => '?mod=migrasi_panel&cmd=balance_tb&' . MYSID,
              $base->getLang('Edit GL Journal') => '?mod=migrasi_panel&cmd=edit_jurnal&' . MYSID,
              //)),
        )),     
        

    );        
      }
      

    $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

//==================================================================================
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
<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=check_wac&real=yes&'.MYSID.'" enctype="multipart/form-data" class="forms">
<header>Search Transaksi dengan Nilai WAC Barang yg tidak wajar</header>
  <table width="100%" class="strp typ1">
    <tr> 
      <td class="label" width="30%">COA Barang </td>
      <td>'.$coa.'
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Kode Barang (kosongkan untuk all, tambahkan % untuk LIKE) </td>
      <td><input type="text" name="brg" value="" size="8" id="brg" style="width:150px" />
              <input type="button" value="..." id="item1" class="btn btn-primary btn-small" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');" />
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
      <td>
        <!--<input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" /> -->
        <input class="float" style="width: 150px; text-align: center;" type="text" name="tgl1" id="tgl1" value="" readonly="readonly" />
        <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\');"></span>
      </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Cari yg nilainya berapa kali HNA?
      </td>
      <td><input type="text" name="kali" id="kali" size="11" maxlength="10" value="2" style="width:150px"  /> 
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
      <td><input type="text" name="limit" id="limit" size="11" maxlength="10" value="500" style="width:150px"  />
      </td>
    </tr>


  </table>
  <footer>
  <input type="button" name="Button" value=" Cari "  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>
<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>


      ');
      $this->tpl = $tpl;
    }

  }/*}}}*/
  
  
  function sub_reset_trans_reg ($base)/*{{{*/
  {
    $this->sub_reset_trans($base, 'reg');
  }/*}}}*/

  function sub_reset_trans ($base, $tipe="")/*{{{*/
  {
    $tipe_eksekusi = $this->get_var('tipe_eksekusi','echo');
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
      if ($tipe_eksekusi=='echo') {
        $this->myprint_r($sqls);
        $base->db->rollBackTrans();
        $this->tpl->Assign('ONE', '<br><br>Just SQL !'.str_repeat('&nbsp;<br>',20));
      }else{
        $base->db->debug = true;
        $base->db->execute($sqls);
      }
    }
    else
    {
    if($tipe=="reg"){
      if ($tipe_eksekusi == 'echo') {
        $tpl = $base->getMessagePage("<script>if (confirm('Aksi ini hanya akan menampilkan Query RESET, Query tidak akan langsung di eksekusi, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&a=t&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>"); 
      }else{
        $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&a=t&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>");
      }
    }
    else{
      if ($tipe_eksekusi == 'echo') {
        $tpl = $base->getMessagePage("<script>if (confirm('Aksi ini hanya akan menampilkan Query RESET, Query tidak akan langsung di eksekusi, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>");
      }else{
        $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_trans&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>");
      }
    }
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_all ($base)/*{{{*/
  {
    $tipe_eksekusi = $this->get_var('tipe_eksekusi','echo');
    if ($this->get_var('real') == 'yes')
    {
      $base->db->debug = true;
      set_time_limit(0);
      $files = array(
          "reset_all.sql",
          "reset_tambahan.sql",
          "reset.sql",
          "reset_dokter.sql",
          "reset_masterlabrad.sql",
          "reset_labrad.sql",
          "reset_obat.sql",
          "reset_tindakan.sql",
          "reset_periode_tarif.sql"
      );
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      foreach ($files as $k=>$v)
      {
        $rfile = dirname(__FILE__) . "/$v";
        $sqlx = file($rfile);
        $sqls = implode('',$sqlx);

        if ($tipe_eksekusi=='echo') {
                $this->myprint_r($sqls);
                $base->db->rollBackTrans();
                $this->tpl->Assign('ONE', '<br><br>Just SQL !'.str_repeat('&nbsp;<br>',20));
        }else{
                $base->db->debug = true;
                $base->db->execute($sqls);
        }
        // $base->db->execute($sqls);
        //print_r($sqls);
      }
    }
    else
    {
      if ($tipe_eksekusi=='echo') {
        $tpl = $base->getMessagePage("<script>if(confirm('Aksi ini hanya akan menampilkan Query RESET, Query tidak akan langsung di eksekusi, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_all&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>");
      }else{
        $tpl = $base->getMessagePage("<script>if(confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_all&real=yes&tipe_eksekusi=$tipe_eksekusi&".MYSID."');}else{location.replace('?mod=migrasi_panel&cmd=reset&')}</script>");
      }
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_reset_part ($base)/*{{{*/
  {
    $tipe = basename($this->get_var('tipe'));
    $tipe_eksekusi = $this->get_var('tipe_eksekusi','echo');
    if ($this->get_var('real') == 'yes')
    {
      $rfile = dirname(__FILE__) . '/reset_'.$tipe.'.sql';
      set_time_limit(0);
      $sqlx = @file($rfile) or die('File SQL tidak ditemukan');
      $sqls = implode('',$sqlx);
        // foreach ($sqlx as $k=>$v)
        // {
        //         if (rtrim($v) != '') $sqls[] = $v;
        // }
      //print_r($sqls);
      
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', '<br><br>DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      if ($tipe_eksekusi=='echo') {
        $this->myprint_r($sqls);
        $base->db->rollBackTrans();
        $this->tpl->Assign('ONE', '<br><br>Just SQL !'.str_repeat('&nbsp;<br>',20));
      }else{
        $base->db->debug = true;
        $base->db->execute($sqls);
      }
      
    }
    else
    {
      if ($tipe_eksekusi == 'echo') {
        $tpl = $base->getMessagePage("<script>if (confirm('Aksi ini hanya akan menampilkan Query RESET, Query tidak akan langsung di eksekusi, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_part&real=yes&tipe=$tipe&tipe_eksekusi=$tipe_eksekusi&".MYSID."');} else{location.replace('?mod=migrasi_panel&cmd=reset');}</script>");
      }else{
        $tpl = $base->getMessagePage("<script>if (confirm('Semua data akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_part&real=yes&tipe=$tipe&tipe_eksekusi=$tipe_eksekusi&".MYSID."');} else{location.replace('?mod=migrasi_panel&cmd=reset');}</script>");
      }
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

      if ($xls == 'std_supplier') {
        // $base->db->debug=true;
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/std_supplier.xls");

        
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT a.*,MYCONCATS(c.coacode, MYCONCATS(' :: ', c.coaname)) as coaname,c.coaid
            from setup_coa_supplier a,gl_coa c
            where a.coaid = c.coaid --AND a.is_del IS NOT TRUE";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $rs->fields['is_tunai'] = $rs->fields['is_tunai'] == 't' ? 'Tunai' : 'Non Tunai';
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['coaid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['coaname'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['is_tunai']);
          // echo $rs->fields['coaid'].">>>>".$rs->fields['coaname'].">>>>>>>>>>>".$rs->fields['is_tunai']."<br>";
          $myidx++;
          $rs->movenext();
        }

        $objPHPExcel->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  

        // die();
      }elseif ($xls == 'std_penjamin') {
        // $base->db->debug=true;
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/std_penjamin.xls");

        
        $objPHPExcel->setActiveSheetIndex(1);

        $sql = "SELECT a.*,MYCONCATS(c.coacode, MYCONCATS(' :: ', c.coaname)) as coaname
                from setup_coa_insurance a,gl_coa c
                where a.coaid = c.coaid AND a.is_del IS NOT TRUE";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['coaid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['coaname'],  PHPExcel_Cell_DataType::TYPE_STRING);
          // echo $rs->fields['coaid'].">>>>".$rs->fields['coaname'].">>>>>>>>>>>".$rs->fields['is_tunai']."<br>";
          $myidx++;
          $rs->movenext();
        }

        $objPHPExcel->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }
      elseif ($xls == 'std_apsupplier') {
        // $base->db->debug=true;
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/std_apsupplier.xls");

        
        $objPHPExcel->setActiveSheetIndex(1);

        $sql = "select kode_supp, nama_supp  from mst_supplier ms where ms.is_aktif ='t' order by nama_supp";
        $rs = $base->dbquery($sql);

        $myidx = 3;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("B".$myidx, $rs->fields['kode_supp']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['nama_supp'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $myidx++;
          $rs->movenext();
        }

        $objPHPExcel->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }
            elseif($xls =='std_arpenjamin')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/".$xls.".xls");

        
        $objPHPExcel->setActiveSheetIndex(1);

        $sql = "select ifirm_id, ifirm_name  from insurance_firm if2 where status_aktif ='t' and is_penjamin ='t' order by ifirm_name";
        $rs = $base->dbquery($sql);

        $myidx = 3;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("B".$myidx, $rs->fields['ifirm_id']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['ifirm_name'],  PHPExcel_Cell_DataType::TYPE_STRING);
          // echo $rs->fields['coaid'].">>>>".$rs->fields['coaname'].">>>>>>>>>>>".$rs->fields['is_tunai']."<br>";
          $myidx++;
          $rs->movenext();
        }

        $objPHPExcel->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }
      else{
        ob_clean();
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename='.$xls.'.xls');
        $fp = fopen(dirname(__FILE__)."/$xls.xls","rb") or exit;
        while (!feof($fp))
        {
          echo(fread($fp,1024));
        }
        fclose($fp);
        exit;
      }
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
      $base->db->debug = true;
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

            //jika coaid kosong defaultkan akun default_account = 'C_RECEIVABLE_ACCT_COMPANY'
            if(($v=='coaid_ar')&&(trim($row[$k])== '')) {
              $rec['coaid_ar'] = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'C_RECEIVABLE_ACCT_COMPANY'");
              if($rec['coaid_ar'] == '') die('Harus setting default COA AR: C_RECEIVABLE_ACCT_COMPANY');
            }
            
          }
          if ($rec['ifirm_name'] != '') $rec['ifirm_code'] = $this->rand_string(6);
          $rec['is_penjamin'] = 't';
          $rec['create_id'] = $this->S['userdata']->pid;
          $rec['modify_id'] = $this->S['userdata']->pid;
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
        $base->array_trans_execute($sqli, false); 
        $this->tpl = $base->_get_tpl('one_var.html');
        $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      }
    }
    else
    {
      $tpl = $base->_get_tpl('one_var.html');
      
      $list_fgid = '
      <div class="listing">
        <div class="messages info" style="display: ;">
            <b>NOTE</b>
            <br>
            <ul style="">
                <li>* Untuk kolom group lihat list group di sebelah kiri</li>
                <li>* Jika group belum ada di list, isi kolom group dengan data baru maka akan otomatis di tambahkan dalam list group penjamin</li>
            </ul>
        </div>
        <table width="100%" style="margin: 0 auto;" class="typ1 strp">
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
<form name="frm" id="frm" class="forms" method="post" action="?mod=migrasi_panel&cmd=import_penjamin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="centered">
<header>Upload File untuk perusahaan penjamin</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer>
  <input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_supplier&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk supplier purchasing</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
              $rec['gfacode_seq'] = $row[11];
              $rec['gfacode']     = null;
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_fa&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk fixed asset</header>
  <table width="100%">
    <tr> 
      <td class="label" width="20%%">Tahun-bulan Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m').'"> (yyyy-mm)
        </td>
    </tr>
    <tr> 
      <td class="label" width="20%%">Saat migrasi sudah dilakukan penyusutan ?
      </td>
      <td>
      <select name="sudah_disusutkan">
      <option value="yes">Sudah</option>
      <option value="no">Belum</option>
      </select>


        </td>
    </tr>

    <tr> 
      <td class="label" width="20%%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
          <form name=frm id=frm action='?mod=migrasi_panel&cmd=generate_journal_fa&real=yes&".$MYSID."' method='post' class=\"forms\">
          
          <table width='100%'>
            <tr>
              <td class='label'>COA MIGRASI</td>
              <td>$coa</td>
            </tr>
          </table>

          <footer><input type=button value='Buat Jurnal Migrasi' onClick='if (confirm(\"Submit?\")){ frm.submit();}' class='btn btn-primary'></footer>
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode > '500000' OR coacode = '39000000' OR coacode = '199999999') AND allow_post='t' ORDER BY coacode DESC";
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
        "DELETE FROM gl_transdetail WHERE gttid=63 AND gttid_type=63",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid=63 AND other_text='AR_PENJAMIN'",
        //"truncate gl_trans CASCADE",
        //"truncate gl_summary CASCADE",
        "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL",
        "ALTER TABLE gl_trans ENABLE TRIGGER ALL",
        "DELETE FROM gl_ap_ar WHERE mytype=105"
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

	  function sub_import_arpenjamin_manual ($base)/*{{{*/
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
        echo print_r($row);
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

       $coid = $base->dbGetOne("SELECT coid FROM mst_costumer WHERE kode_costumer='".$row[1]."'");

			            if($coid=='')
            {
                die("<script>alert('master perusahaan ".$row[2]." tidak ditemukan !');window.location.replace('?mod=migrasi_panel&cmd=import_arpenjamin&".MYSID."');</script>");

            }

            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 63;
            $rec['other_text'] = 'AR_PENJAMIN';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['other_date'] = $row[5];
            $rec['reff_date'] = $row[5];
            $rec['description'] = "Migrasi A/R Perusahaan Penjamin {$row[1]} {$row[2]}";
            $rec['coaid'] = $coaid_ar;
						$rec['coid'] = $coid;
      $sqli[] = $base->db->getInsertSQL($rs1,$rec);

      $gaaid=$base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')");
            $sqli[] = "INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, coaid, ref_id, mytype, myamount,myamount_curr,  payment_date, create_time, create_id, modify_time, modify_id, mystatus, ref_text, mynote, ardate,gcid ) VALUES ($gaaid, '".$prevdate."', '".$row[5]."', ".$coid.", $coaid_ar, (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar a left join gl_trans b on a.gaaid=b.reff_id
where b.gttid=63),1, ".floatval($row[4]).",".floatval($row[4])." ,'".$row[5]."', now(), 1, now(),1, 4, '".$row[6]."', '".$row[3]."', '".$prevdate."',1)";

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
						$rec['other_id'] = $coid;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
    //echo $sqli . "<br>\n";
    $sqli[] = "UPDATE gl_trans SET is_posted='t', reff_id=$gaaid WHERE gttid=63 AND is_posted='f'";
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
        //$sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=24 AND is_posted='f'";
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '39000000' OR coacode = '199999999') AND allow_post='t' ORDER BY coacode DESC";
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_arpenjamin_manual&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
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

  function sub_import_arpenjamin ($base) /*{{{*/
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
      #$base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $rs3 = $base->dbquery("SELECT * FROM gl_ar_detail WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;

      $myinvoice = "";
      $myifirm = -1;
      $tot_baris = count($data);
      $baris = 1;
      $first = true;
      foreach($data as $key=>$row)
      {#var_dump($row[2]);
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
            //$coid = $base->dbGetOne("SELECT coid FROM mst_costumer WHERE kode_costumer='".$row[1]."'");
            $coid = $base->dbGetOne("SELECT ifirm_id FROM insurance_firm WHERE ifirm_id=".$row[1]);

            if($coid=='')
            {
                die("<script>alert('master penjamin ".$row[2]." tidak ditemukan !');window.location.replace('?mod=migrasi_panel&cmd=import_arpenjamin&".MYSID."');</script>");

            }

            $coaid_ar = $base->dbGetOne("SELECT coaid_ar FROM insurance_firm WHERE ifirm_id=".trim($row[1]));

            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['gttid'] = 63;
            $rec['coid'] = coid;
            $rec['other_text'] = 'AR_PENJAMIN';
            $rec['reff_code'] = $row[3];
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $row[9];
            $rec['other_date'] = $row[7];
            $rec['reff_date'] = $row[7];
            $rec['description'] = "Migrasi A/R Perusahaan Penjamin {$row[2]}";
            $rec['coaid'] = $coaid_ar;
            
            if(trim($myinvoice) != trim($row[3]) OR trim($myifirm) != trim($row[1]))
            {
              if(!$first)
              {
                $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid;
              }

              $gaaid=$base->dbGetOne("SELECT nextval('gl_ap_ar_gaaid_seq')");
              $gltid=$base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");

              $rec['reff_id'] = $gaaid;
              $rec['gltid'] = $gltid;
              $sqli[] = $base->db->getInsertSQL($rs1,$rec);
              $sqli[] = "INSERT INTO gl_ap_ar (gaaid, mydate, duedate, coid, coaid, ref_id, mytype, myamount,myamount_curr,  payment_date, create_time, create_id, modify_time, modify_id, mystatus, ref_text, mynote, ardate,gcid, invoice_num, jenis_diskon ) VALUES ($gaaid, '".$row[9]."', '".$row[7]."', ".$coid.", $coaid_ar, (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar a left join gl_trans b on a.gaaid=b.reff_id
  where b.gttid=63),105, ".floatval($row[6]).",".floatval($row[6])." ,'".$row[7]."', now(), 1, now(),1, 4, '".$row[8]."', '".$row[3]."', '".$row[9]."',1,'".$row[3]."',1)";
            }
            else
            {
              $sqli[] = "UPDATE gl_ap_ar SET myamount=myamount +".$row[6].", myamount_curr=myamount_curr + ".$row[6]." WHERE gaaid=".$gaaid;
            }

            $gadid=$base->dbGetOne("SELECT nextval('gl_ar_detail_gadid_seq')");

            $sqli[] = "INSERT INTO gl_ar_detail(gadid,gaaid, pid, nama_pasien, amount, keterangan) VALUES(".$gadid.",".$gaaid.",".$row[4].",'".$row[5]."',".$row[6].",'".$row[8]."')";

            //detail
            $rec['trans_date'] = $row[9];
            $rec['debet'] = floatval($row[6]);
            $rec['credit'] = 0;
            $rec['detailnote'] = $row[1].'_'.str_replace(':','_',$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[8]).'::RM:'.$row[4].' :: '.$row[5];
            $rec['gltid'] = $gltid;
            $rec['gttid_type'] = 63; //dibuat 63 tuk pembeda dengan manual AR dari customer /tenant
            $rec['other_id'] = $row[4]; //pid/ RM pasien
            $rec['other_text'] = $row[5]; //nama pasien
            $rec['reff_id'] = $gadid;

            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
          }
          
          if($baris == $tot_baris)
          $sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid;

          $myinvoice = $row[3];
          $myifirm = $row[1];
          $first = false;
        }
        elseif ((rtrim($row[1] == "kode")) && ($start_parse === false))
        {
          $fields = $row;
        }
        elseif ((rtrim($row[2]) == "NAMA PENJAMIN (*)") && (rtrim($row[3]) == "NO. INVOICE (*)"))
        {
          $start_parse = true;
        }
        else
        {
          #echo "ini: $row[1]::"."::$row[2]"."::$row[3]<br>";
        }
        $baris++;
      }
      //
      if ($total <> 0)
      {
        die('Tidak balance sejumlah: '.$total);
      }

      if (count($sqli) > 0)
      {
        //post
       // $sqli[] = "UPDATE gl_trans SET is_posted='t', reff_id=$gaaid WHERE gttid=63 AND is_posted='f'";
        $base->db->debug = true;
        $base->array_trans_execute($sqli,false);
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '39000000' OR coacode='13160001') OR coaid = 6385 AND allow_post='t' ORDER BY coacode DESC";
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
  <!--<input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)-->
  Mengacu kepada tanggal invoice dari template excel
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
  }
  
  function sub_import_arpenjamin_OLD11ags2022 ($base)/*{{{*/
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
        echo print_r($row);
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '39000000') AND allow_post='t' ORDER BY coacode DESC";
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

//=================A/P Supplier [Manual Jurnal A/P] ===================================================

  function sub_reset_apmanual ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $this->tpl = $base->_get_tpl('one_var.html');
      $this->tpl->Assign('ONE', 'DONE? please see error messages (if any) !'.str_repeat('&nbsp;<br>',20));
      $base->db->debug = true;
      $sqli = array(
        "ALTER TABLE gl_trans DISABLE TRIGGER ALL",
        "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL",
        "DELETE FROM gl_transdetail WHERE gttid=62 AND other_code='migrasi A/P'",
        "DELETE FROM gl_transdetail WHERE gttid=6 AND other_data='migrasi A/P'",
        //"truncate gl_transdetail CASCADE",
        "DELETE FROM gl_trans WHERE gttid IN(6,62) AND other_text='migrasi A/P'",
        "DELETE FROM gl_ap_ar WHERE ar_ap_type=62",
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
      $tpl = $base->getMessagePage("<script>if (confirm('Semua data Manual Journal A/P (hasil migrasi) akan hilang, lanjutkan?')) {location.replace('?mod=migrasi_panel&cmd=reset_apmanual&real=yes&".MYSID."');}</script>");
      $this->tpl = $tpl;
    }
  }/*}}}*/

  function sub_import_apmanual ($base)/*{{{*/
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
			$tipe_ap = $this->get_var('tipe_ap');
//      if($this->S['userdata']->pid==1)$base->db->debug==true;
      $proses=false;
      $msgerror='';
      $recbrg='';
      $start_parse = false;
      $rs1 = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
      $rs2 = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
      $rs3 = $base->dbquery("SELECT * FROM gl_ap_ar WHERE 1=2");
      $fields = array();
      $sqli = array();
      $total = 0;
      #$base->db->debug = true;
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

          $rs_supp = $base->dbquery("SELECT coid, coaid_ap FROM mst_supplier WHERE kode_supp='".$row[1]."'");

          if ($rs_supp->fields['coid'] == '') die("COID SUPPLIER {$row[1]} {$row[2]} TIDAK DITEMUKAN !!");

          if($this->get_var('from_spk') == 'yes'){
              $rec['gltid'] = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
              $rec['gcid'] = 1;
              $rec['modify_id'] = 1;
              $rec['create_id'] = 1;
              $rec['glstatus'] = 4;
              $rec['gttid'] = 6;
              $rec['other_text'] = 'migrasi A/P';
              $rec['other_code'] = '';
              $prevdate = $this->get_var('tgl',date('Y-m-d'));
              //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
              //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
              $rec['trans_date'] = $prevdate;
              $rec['description'] = "A/P Purchasing : {$row[2]}, SUPP.INV# {$row[3]} . KET : {$row[6]}";
              $rec['recurring_note'] = $row[6];
              $row[1] = rtrim($row[1]);
              $rec['coid'] = $rs_supp->fields['coid']; //$base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='{$row[1]}'");
              //if ($rec['coid'] == '') die("COID SUPPLIER {$row[1]} {$row[2]} TIDAK DITEMUKAN !!");
              $sqli[] = $base->db->getInsertSQL($rs1,$rec);
              //detail
              unset($rec['other_text']);
              $rec['coaid'] = $rs_supp->fields['coaid_ap']; //$coaid_ar;
              $rec['reff_date'] = $row[5];
              $rec['other_code'] = $row[3];
              $rec['credit'] = floatval($row[4]);
              $rec['debet'] = 0;
              $rec['coid'] = $rs_supp->fields['coid'];//$base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='{$row[1]}'");
              $rec['gttid'] = 6;
              $rec['gttid_type'] = 6;
              $rec['gttid_sub_type'] = 'SPK';
              $rec['gttid'] = 6;
              $rec['debet_curr'] = 0;
              $rec['credit_curr'] = 0;
              $rec['reff_id'] = $rec['coid'];
              $rec['subid'] = 0;
              $rec['other_data'] = 'migrasi A/P';
              //$rec['detailnote'] = str_replace(':','_',$row[1].' '.$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
              $rec['detailnote'] = "A/P Purchasing : {$row[2]}, SUPP.INV# {$row[3]} . KET : {$row[6]}";
              //$rec['gltid'] = "currval('gl_trans_gltid_seq')";
              $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
              //lawannya
              $rec['coaid'] = $coaid;
              $rec['detailnote'] = "A/P Purchasing : {$row[2]}, SUPP.INV# {$row[3]} . KET : {$row[6]}";
              $rec['gttid'] = 6;
              $rec['gttid_type'] = 1;
              $rec['gttid_sub_type'] = 'SPK';
              $rec['coid'] = $rs_supp->fields['coid'];//$base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='{$row[1]}'");
              $tmp = $rec['debet'];
              $rec['debet'] = $rec['credit'];
              $rec['credit'] = $tmp;
              $rec['other_data'] = 'migrasi A/P';
              //$total += ($rec['debet'] - $rec['credit']);
              $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));

              $sqli[]="update gl_trans set is_posted=true, glstatus = 4 where gltid=".$rec['gltid']." ";
          }else{
            if (count($rec)>1)
            {
              $rec['gltid'] = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
              $rec['gcid'] = 1;
              $rec['modify_id'] = 1;
              $rec['create_id'] = 1;
              $rec['glstatus'] = 62;
              $rec['gttid'] = $tipe_ap;
	            $rec['other_text'] = ($tipe_ap == 62 ) ? 'migrasi A/P' : 'migrasi A/P Unbill';
							$rec['other_code'] = $row[6];;
              $prevdate = $this->get_var('tgl',date('Y-m-d'));
              //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
              //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
              $rec['trans_date'] = $prevdate;
							$rec['description'] = ($tipe_ap == 62 ) ? "Manual Jurnal A/P: {$row[3]}" : "Manual Jurnal A/P Unbill: {$row[3]}" ;
						  $rec['recurring_note'] = $row[3];
              $row[1] = rtrim($row[1]);
              $rec['coid'] = $rs_supp->fields['coid']; //$base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='{$row[1]}'");
              //if ($rec['coid'] == '') die("COID SUPPLIER {$row[1]} {$row[2]} TIDAK DITEMUKAN !!");
              $sqli[] = $base->db->getInsertSQL($rs1,$rec);
              //detail
              $rec['coaid'] = $coaid_ar;//$rs_supp->fields['coaid_ap'];//$coaid_ar;
              $rec['reff_date'] = $row[5];
              $rec['other_code'] = ($tipe_ap == 62 ) ? 'migrasi A/P' : 'migrasi A/P Unbill';
              $rec['other_text'] = $row[3];
              $rec['credit'] = floatval($row[4]);
              $rec['debet'] = 0;
              $rec['debet_curr'] = 0;
              $rec['credit_curr'] = 0;
              $rec['reff_id'] = $rec['coid'];
              //$rec['detailnote'] = str_replace(':','_',$row[1].' '.$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
              $rec['detailnote'] = "Manual Jurnal Ap {$row[3]}";
              //$rec['gltid'] = "currval('gl_trans_gltid_seq')";
              $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
              //lawannya
              $rec['coaid'] = $coaid;
              $tmp = $rec['debet'];
              $rec['debet'] = $rec['credit'];
              $rec['credit'] = $tmp;
              //$total += ($rec['debet'] - $rec['credit']);
              $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
              //gl_ap_ar
							if ( $tipe_ap == 62 ) {
              $sqli[] = "INSERT INTO gl_ap_ar (mydate, duedate, coid, coaid, ref_id, mytype, myamount, payment_date, create_time, create_id, modify_time, modify_id, mystatus, gcid, ref_text,  curr_rate, myamount_curr,mynote,tgl_faktur,ar_ap_type,ap_ref_id) VALUES
                  ('{$prevdate}', '{$row[5]}', {$rec['coid']}, ".$rs_supp->fields['coaid_ap'].", (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar),1, ".floatval($row[4]).", '{$row[5]}', now(), 1, now(),1, 4, 1,'{$row[3]}', 1, 0,'',now(),62,NULL)";
              $sqli[]="update gl_trans set is_posted=true, reff_id=currval('gl_ap_ar_gaaid_seq') where gltid=".$rec['gltid']." ";
							}else{
   	            $sqli[]="update gl_trans set is_posted=true where gltid=currval('gl_trans_gltid_seq')";
	            }


            }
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
        //print_r($sqli);exit;
        //post
        //$sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=62 AND is_posted='f'";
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '39000000' OR coacode = '211400' OR coacode = '199999999') AND allow_post='t' ORDER BY coacode DESC";
      $rs = $base->dbquery($sql);
      $coa = $rs->getMenu2('coaid', 'false', 0);

      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '2%' AND allow_post='t' ORDER BY coacode";
      $rs = $base->dbquery($sql);
      $coa_ar = $rs->getMenu2('coaid_ar', 'false', 0);

			// coaid_default_ap_unbill sama kek penerimaan non tunai
      $coaid_ap_unbill = $base->dbgetone("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");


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

function checktype(){
  var coaid_default_ap_unbill = '.$coaid_ap_unbill.';

  if ($(\'select[id="tipe_ap"] option:selected\').val() == 24 ) {
     $(\'select[name="coaid_ar"]\').val(coaid_default_ap_unbill);
     $(\'select[name="coaid_ar"]\').css(\'pointer-events\',\'none\');
  }else{
     $(\'select[name="coaid_ar"]\').css(\'pointer-events\',\'\');
  }

}

</script>
<h1>Upload File untuk Manual Jurnal A/P</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_apmanual&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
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
       <td class="label">Tipe AP</td>
       <td>
         <select name="tipe_ap" id="tipe_ap" onchange="checktype()">
          <option value="62">AP Bill</option>
          <option value="24">AP Unbill</option>
         </select>
       </td>
    </tr>

    <tr>
      <td class="label" width="30%">SPK/AP SUPPLIER</td>
      <td>
        <input type="checkbox" name="from_spk" value="yes" checked="checked"/>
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
  
  function sub_import_apmanual_old ($base)/*{{{*/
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
      $rs3 = $base->dbquery("SELECT * FROM gl_ap_ar WHERE 1=2");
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
            $rec['gcid'] = 1;
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
            $rec['glstatus'] = 62;
            $rec['gttid'] = 62;
            $rec['other_text'] = 'migrasi A/P';
            $rec['other_code'] = '';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            //$prevdate = $this->get_var('tgl',date('Y-m'))."-01";
            //$prevdate = $base->dbGetOne("select DATE(DATE('$prevdate') + '1 month'::interval - '1 day'::interval)");
            $rec['trans_date'] = $prevdate;
            $rec['description'] = "Manual Jurnal A/P: {$row[3]}";
            $rec['recurring_note'] = $row[3];
            $row[1] = rtrim($row[1]);
            $rec['coid'] = $base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='{$row[1]}'");
            if ($rec['coid'] == '') die("COID SUPPLIER {$row[1]} {$row[2]} TIDAK DITEMUKAN !!");
            $sqli[] = $base->db->getInsertSQL($rs1,$rec);
            //detail
            $rec['coaid'] = $coaid_ar;
            $rec['reff_date'] = $row[5];
            $rec['other_code'] = 'migrasi A/P';
            $rec['other_text'] = '';
            $rec['credit'] = floatval($row[4]);
            $rec['debet'] = 0;
            $rec['debet_curr'] = 0;
            $rec['credit_curr'] = 0;
            $rec['reff_id'] = $rec['coid'];
            //$rec['detailnote'] = str_replace(':','_',$row[1].' '.$row[2]).'::'.$row[3].'::'.str_replace(':','_',$row[6]);
            $rec['detailnote'] = "Manual Jurnal Ap {$row[3]}";
            $rec['gltid'] = "currval('gl_trans_gltid_seq')";
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //lawannya
            $rec['coaid'] = $coaid;
            $tmp = $rec['debet'];
            $rec['debet'] = $rec['credit'];
            $rec['credit'] = $tmp;
            //$total += ($rec['debet'] - $rec['credit']);
            $sqli[] = str_replace('OTHER_TEXT ) VALUES ( 0,',"OTHER_TEXT ) VALUES ( {$rec['gltid']},",$base->db->getInsertSQL($rs2,$rec));
            //gl_ap_ar
            $sqli[] = "INSERT INTO gl_ap_ar (mydate, duedate, coid, coaid, ref_id, mytype, myamount, payment_date, create_time, create_id, modify_time, modify_id, mystatus, gcid, ref_text,  curr_rate, myamount_curr,mynote,tgl_faktur,ar_ap_type,ap_ref_id) VALUES
                ('{$prevdate}', '{$row[5]}', {$rec['coid']}, $coaid_ar, (SELECT COALESCE(MAX(ref_id)+1,1) FROM gl_ap_ar),1, ".floatval($row[4]).", '{$row[5]}', now(), 1, now(),1, 4, 1,'{$row[3]}', 1, 0,'',now(),62,NULL)";
            $sqli[]="update gl_trans set is_posted=true, reff_id=currval('gl_ap_ar_gaaid_seq') where gltid=currval('gl_trans_gltid_seq')";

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
        //print_r($sqli);exit;
        //post
        //$sqli[] = "UPDATE gl_trans SET is_posted='t' WHERE gttid=62 AND is_posted='f'";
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '39000000') AND allow_post='t' ORDER BY coacode DESC";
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
<h1>Upload File untuk Manual Jurnal A/P</h1>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_apmanual&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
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

//=================A/P Supplier [old] =================================================================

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
      //$base->db->debug = true;
      $tpl = $base->_get_tpl('updol_obat.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        $rs_ins_barang = $base->dbquery("SELECT * FROM mst_barang WHERE 1=2");
        $rs_ins_satuan = $base->dbquery("SELECT * FROM barang_satuan WHERE 1=2");

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MASTER DATA BARANG")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=migrasi_panel&cmd=import_obat&".MYSID."');
                </script>");
        }

        // ambil dulu data is logistik mst_kel_brg
				$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
        $sql_kel = "SELECT * FROM mst_kel_brg";
        $rs_kel = $base->dbquery($sql_kel);
				$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
				$msg_kel_brg = $rs_kel->GetAssoc();
				$rs_kel->moveFirst();

        $is_logistik = array();
        while(!$rs_kel->EOF)
        {
          $is_logistik[$rs_kel->fields['kel_brg']] = $rs_kel->fields['is_log'];
          $rs_kel->movenext();
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        // cek apakah OBT00000 sudah ada atau belum, kalau belum ada di insert aja (RACIKAN)
        $cek_racikan = $base->dbGetOne("SELECT kode_brg FROM mst_barang WHERE kode_brg = 'OBT00000'");
        if($cek_racikan=='') // kalau belum ada di insert saja
        {

          $record = array();

          $record['kode_brg']     = 'OBT00000';
          $record['kel_brg']      = 'OBAT';
          $record['nama_brg']     = 'RACIKAN';
          $record['harga_dasar']  = 0;
          $record['persenhna']    = 0;
          $record['hna']          = 0;
          $record['persenip']     = 0;
          $record['persenop']     = 10;
          $record['kode_satuan']  = 'BKS';
          $record['kode_benbrg']  = '9C';
          $record['kode_pabrik']  = '9999';
          $record['kode_golbrg']  = '999';
          $record['kode_lokasi']  = 0;
          $record['is_askes']     = 'f';
          $record['is_logistik']  = 'f';
          $record['generik']      = 0;

          //$this->myprint_r($record);

          $sqli = $base->db->getInsertSql($rs_ins_barang, $record);
          if($sqli!='')
            $ok = $base->dbquery($sqli);

          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'BKS'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'BKS';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }

          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'BTL'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'BTL';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }

          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'POT'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'POT';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }
          
          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'CAP'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'CAP';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }

          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'BH'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'BH';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }

          $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = 'OBT00000' AND kode_satuan = 'TUBE'");
          if($ceksatkecil=='') // kalau belum ada, insert
          {
            $record_satuan = array();
            $record_satuan['no_item'] = 1;
            $record_satuan['kode_brg'] = 'OBT00000';
            $record_satuan['kode_satuan'] = 'TUBE';
            $record_satuan['isikecil'] = 1;

            $sqli_satuan = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
            if($sqli_satuan!='')
              $ok = $base->dbquery($sqli_satuan);
          }
        }

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              // myprint_r($myrow);

              $record = array();

              $record['kode_brg'] = $myrow[1];

              if($myrow[2]=="") $error_msg .= "Kolom Kategori masih kosong (CELL: B".$myidx.") <br>";
              $record['kel_brg']  = $myrow[2];

              if($myrow[3]=="") $error_msg .= "Kolom Nama Barang masih kosong (CELL: C".$myidx.") <br>";
              $record['nama_brg'] = $myrow[3];

              // kalau kosong generate kode baru, insert
              if($record['kode_brg']=='') // insert
              {
                $insert='t';

                $record['kode_brg'] = $msg_kel_brg[$record['kel_brg']]['karakter_kode_brg'];
                $record['kode_brg'] = $record['kode_brg'] . $base->dbGetOne("SELECT COALESCE(MAX(REGEXP_REPLACE(kode_brg, '\D', '', 'g')::int), 0) + 1 FROM mst_barang WHERE kel_brg = '{$record['kel_brg']}'");
                // $record['kode_brg'] = str_replace(' ','',substr($record['nama_brg'],0,3) . rand(0,9) . rand(0,9) . rand(0,9) . rand(0,9));
              }
              else
              {
                // cek apakah kode barang sudah ada
                $cek_kode = $base->dbGetOne("SELECT kode_brg FROM mst_barang WHERE kode_brg = '".$record['kode_brg']."'");

                if($cek_kode=='') // kode barang tidak ditemukan ,  insert 
                {
                  $insert = 't';
                }
                else // kode barang ditemukan ,  edit
                {
                  $insert = 'f';
                }
              }

              if($myrow[4]=="" || $myrow[4]=="0" || $myrow[4] < 1) $error_msg .= "Kolom HNA masih kosong atau 0 (CELL: D".$myidx.") <br>";
              $record['harga_dasar']  = $myrow[4];
              $record['harga_beli']  = $myrow[4];

              if($myrow[5]=="") $error_msg .= "Kolom (% PPN BELI) HNA masih kosong (CELL: E".$myidx.") <br>";
              $record['persenhna']    = $myrow[5];

              if($myrow[6]=="") $error_msg .= "Kolom HNA+PPN BELI masih kosong (CELL: F".$myidx.") <br>";
              $record['hna']          = (($record['persenhna']/100) + 1) * $myrow[4];

              $record['persenip']     = ($myrow[7]=='') ? 0 : $myrow[7];
              $record['persenop']     = ($myrow[8]=='') ? 0 : $myrow[8];

              if($myrow[9]=="") $error_msg .= "Kolom KODE SATUAN TERKECIL masih kosong (CELL: I".$myidx.") <br>";
              $record['kode_satuan']  = $myrow[9];

              // insert satuan besar
              $sqli_kecil = "";
              $ceksatkecil = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = '".$record['kode_brg']."' AND kode_satuan = '".$record['kode_satuan']."'");
              if($ceksatkecil=='') // kalau belum ada, insert
              {
                $record_satuan = array();
                $record_satuan['no_item'] = 1;
                $record_satuan['kode_brg'] = $record['kode_brg'];
                $record_satuan['kode_satuan'] = $record['kode_satuan'];
                $record_satuan['isikecil'] = 1;

                $sqli_kecil = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
              }

              $record['qty_kecil']    = $myrow[10];
              $record['satuan_besar'] = $myrow[11];

              // insert satuan besar
              $sqli_besar = ""; 
              if($record['satuan_besar']!='' && $record['qty_kecil']!='')
              {
                if($record['qty_kecil'] > 1)
                {
                  $ceksatbesar = $base->dbGetOne("SELECT kode_satuan FROM barang_satuan WHERE kode_brg = '".$record['kode_brg']."' AND kode_satuan = '".$record['satuan_besar']."'");
                  if($ceksatbesar=='') // kalau belum ada, insert
                  {  
                    $record_satuan = array();
                    $record_satuan['no_item'] = 2;
                    $record_satuan['kode_brg'] = $record['kode_brg'];
                    $record_satuan['kode_satuan'] = $record['satuan_besar'];
                    $record_satuan['isikecil'] = $record['qty_kecil'];

                    $sqli_besar = $base->db->getInsertSql($rs_ins_satuan, $record_satuan);
                  }
                }
              }

              $record['kode_benbrg']  = $myrow[12];

              if($myrow[13]=="") $error_msg .= "Kolom KODE PABRIK masih kosong (CELL: M".$myidx.") <br>";
              $record['kode_pabrik']  = $myrow[13];

              if($myrow[14]=="") $error_msg .= "Kolom KODE GOLONGAN masih kosong (CELL: N".$myidx.") <br>";
              $record['kode_golbrg']  = $myrow[14];

              $record['kode_lokasi']  = $myrow[15];
              $record['is_askes']     = ($myrow[16]=='t') ? 't' : 'f';

              // cek data is logistiknya sesuai dengan kel_brg atau tidak
              if($myrow[17]!=$is_logistik[$record['kel_brg']]) $error_msg .= "Kolom BARANG LOGISTIK: (".$myrow[17].") tidak sesuai dengan KATEGORI BARANG: ".$record['kel_brg']." (".$is_logistik[$record['kel_brg']]."). (CELL: Q".$myidx.") <br>";
              $record['is_logistik']  = $is_logistik[$record['kel_brg']];

              /*if($myrow[18] == 'GENERIK')
                $generik = '1';
              elseif($myrow[18] == 'GENERIK BERMERK')
                $generik = '2';
              elseif($myrow[18] == 'PATEN')
                $generik = '3';
              else
                $generik = '4';*/

              $myrow[18] = $myrow[18] == '' ? 4 : $myrow[18];
              $record['generik']      = $myrow[18];
              $record['komposisi']  = $myrow[19];
              $record['is_aktif']  = $myrow[20];
              $record['kode_produk']  = $myrow[21];
              $record['is_obat_luar']  = $myrow[22];
							$record['p_umum']  = $myrow[23];
							$record['p_bpjs']  = $myrow[24];
			  			$record['skid']  = $myrow[25];
			 			  $record['satuan_dosis']  = $myrow[26];
						  $record['dosis']  = $myrow[27];
							$record['id_konsol']  = $myrow[28];
							$record['kode_brg_lama']  = $myrow[29];
              //$this->myprint_r($record);

              if($insert=='t')  // insert
              {
                $sqli = $base->db->getInsertSql($rs_ins_barang, $record);
              }
              else  // update
              {
                $sql = "SELECT * FROM mst_barang WHERE kode_brg = '".$record['kode_brg']."'";
                $rsi  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rsi, $record);
              }

              if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
              {
                if($sqli!='')
                  $ok = $base->dbquery($sqli);

                if($sqli_kecil!='')
                  $ok = $base->dbquery($sqli_kecil);

                if($sqli_besar!='')
                  $ok = $base->dbquery($sqli_besar);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=migrasi_panel&cmd=import_obat&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=migrasi_panel&cmd=import_obat&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {

        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_obat.xls");
        
        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // ambil dulu satuan barang besar (ambil yang terakhir aja)
        $sql_satuan = "SELECT * FROM barang_satuan WHERE isikecil <> 1 ORDER BY kode_brg, isikecil";
        $rs_satuan = $base->dbquery($sql_satuan);

        $barang_satuan = array();
        while(!$rs_satuan->EOF)
        {
          $barang_satuan[$rs_satuan->fields['kode_brg']]['isikecil'] = $rs_satuan->fields['isikecil'];
          $barang_satuan[$rs_satuan->fields['kode_brg']]['kode_satuan'] = $rs_satuan->fields['kode_satuan'];
          $rs_satuan->movenext();
        }

        // ambil data barang nya
        $sql = "SELECT a.* 
                FROM mst_barang a
                WHERE kode_brg <> 'OBT00000'
                      ".$sql_filter."
                ORDER BY nama_brg";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {

          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_brg']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_brg'],  PHPExcel_Cell_DataType::TYPE_STRING);
          // $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, date('m/d/Y'));
	        // $objPHPExcel->getActiveSheet()->getStyle("A".$myidx)->getNumberFormat()->setFormatCode('[$-id-ID]dd mmmm yyyy');

          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['kel_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['nama_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['harga_dasar']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['persenhna']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['hna']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['persenip']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['persenop']);

          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $rs->fields['kode_satuan']);

          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $barang_satuan[$rs->fields['kode_brg']]['isikecil']);
          $objPHPExcel->getActiveSheet()->setCellValue("K".$myidx, $barang_satuan[$rs->fields['kode_brg']]['kode_satuan']);

          //$objPHPExcel->getActiveSheet()->setCellValue("L".$myidx, $rs->fields['kode_benbrg']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("L".$myidx, $rs->fields['kode_benbrg'],  PHPExcel_Cell_DataType::TYPE_STRING);

          //$objPHPExcel->getActiveSheet()->setCellValue("M".$myidx, $rs->fields['kode_pabrik']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("M".$myidx, $rs->fields['kode_pabrik'],  PHPExcel_Cell_DataType::TYPE_STRING);

          //$objPHPExcel->getActiveSheet()->setCellValue("N".$myidx, $rs->fields['kode_golbrg']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("N".$myidx, $rs->fields['kode_golbrg'],  PHPExcel_Cell_DataType::TYPE_STRING);

          //$objPHPExcel->getActiveSheet()->setCellValue("O".$myidx, $rs->fields['kode_lokasi']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("O".$myidx, $rs->fields['kode_lokasi'],  PHPExcel_Cell_DataType::TYPE_STRING);

          $objPHPExcel->getActiveSheet()->setCellValue("P".$myidx, $rs->fields['is_askes']);
          $objPHPExcel->getActiveSheet()->setCellValue("Q".$myidx, $rs->fields['is_logistik']);

          /*if($rs->fields['generik'] == 1)
            $generik = 'GENERIK';
          if($rs->fields['generik'] == 2)
            $generik = 'GENERIK BERMERK';
          if($rs->fields['generik'] == 3)
            $generik = 'PATEN';
          if($rs->fields['generik'] == 4)
            $generik = 'LAIN';*/

          $objPHPExcel->getActiveSheet()->setCellValue("R".$myidx, $rs->fields['generik']);
          $objPHPExcel->getActiveSheet()->setCellValue("S".$myidx, $rs->fields['komposisi']);
          $objPHPExcel->getActiveSheet()->setCellValue("T".$myidx, $rs->fields['is_aktif']);
          $objPHPExcel->getActiveSheet()->setCellValue("U".$myidx, $rs->fields['kode_produk']);
          $objPHPExcel->getActiveSheet()->setCellValue("V".$myidx, $rs->fields['is_obat_luar']);
					$objPHPExcel->getActiveSheet()->setCellValue("W".$myidx, $rs->fields['p_umum']);
					$objPHPExcel->getActiveSheet()->setCellValue("X".$myidx, $rs->fields['p_bpjs']);
					$objPHPExcel->getActiveSheet()->setCellValue("Y".$myidx, $rs->fields['skid']);
					$objPHPExcel->getActiveSheet()->setCellValue("Z".$myidx, $rs->fields['satuan_dosis']);
					$objPHPExcel->getActiveSheet()->setCellValue("AA".$myidx, $rs->fields['dosis']);
					$objPHPExcel->getActiveSheet()->setCellValue("AB".$myidx, $rs->fields['id_konsol']);
					$objPHPExcel->getActiveSheet()->setCellValue("AC".$myidx, $rs->fields['kode_brg_lama']);
          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('Y')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('Z')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('AA')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('AB')->setAutoSize(true);
					$objPHPExcel->getActiveSheet()->getColumnDimension('AC')->setAutoSize(true);

        }
        //END - GROUP PENJAMIN 

        //KATEGORI BARANG
        $objPHPExcel->setActiveSheetIndex(1);

        $sql = "SELECT a.*,
                        b.coacode||' - '||b.coaname as coa_inv,

                        c.coacode||' - '||c.coaname as coa_in,
                        d.coacode||' - '||d.coaname as coa_out,

                        e.coacode||' - '||e.coaname as coa_cogs_in,
                        f.coacode||' - '||f.coaname as coa_cogs_out,

                        g.coacode||' - '||g.coaname as coa_adj,

                        h.coacode||' - '||h.coaname as coa_ap_kon,
                        i.coacode||' - '||i.coaname as coa_in_kon,
                        j.coacode||' - '||j.coaname as coa_out_kon
                FROM mst_kel_brg a
                      LEFT JOIN gl_coa b ON b.coaid = a.coa_inv

                      LEFT JOIN gl_coa c ON c.coaid = a.coa_sales_inpatient
                      LEFT JOIN gl_coa d ON d.coaid = a.coa_sales_outpatient

                      LEFT JOIN gl_coa e ON e.coaid = a.coa_cogs_inpatient
                      LEFT JOIN gl_coa f ON f.coaid = a.coa_cogs

                      LEFT JOIN gl_coa g ON g.coaid = a.coa_adjustment

                      LEFT JOIN gl_coa h ON h.coaid = a.coa_cogs_ap_konsinyasi
                      LEFT JOIN gl_coa i ON i.coaid = a.coa_cogs_inpatient_konsinyasi
                      LEFT JOIN gl_coa j ON j.coaid = a.coa_cogs_outpatient_konsinyasi
                ORDER BY kel_brg";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kel_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['coa_inv']);

          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['coa_in']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['coa_out']);

          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['coa_cogs_in']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['coa_cogs_out']);

          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['coa_adj']);

          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['coa_ap_kon']);
          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $rs->fields['coa_in_kon']);
          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $rs->fields['coa_out_kon']);

          $objPHPExcel->getActiveSheet()->setCellValue("K".$myidx, $rs->fields['is_consignee']);
          $objPHPExcel->getActiveSheet()->setCellValue("L".$myidx, $rs->fields['is_fixed_asset']);

          $myidx++;
          $rs->movenext();
        }

        $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true);
        $objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true);        
        //END - KATEGORI BARANG       

        //GOLONGAN
        $objPHPExcel->setActiveSheetIndex(2);
        
        $sql = "SELECT * FROM mst_golongan ORDER BY golongan";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_golongan']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_golongan'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['golongan']);
          $myidx++;
          $rs->movenext();
        }
        //END - GOLONGAN 

        //PABRIK 
        $objPHPExcel->setActiveSheetIndex(3);
        
        $sql = "SELECT * FROM mst_pabrik ORDER BY nama_pabrik";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_pabrik']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_pabrik'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['nama_pabrik']);
          $myidx++;
          $rs->movenext();
        }
        //END - PABRIK

        //MATERIAL 
        $objPHPExcel->setActiveSheetIndex(4);
        
        $sql = "SELECT * FROM mst_bentuk ORDER BY kode_bentuk";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_bentuk']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_bentuk'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['bentuk']);
          $myidx++;
          $rs->movenext();
        }
        //END - MATERIAL

        //SATUAN 
        $objPHPExcel->setActiveSheetIndex(5);
        
        $sql = "SELECT * FROM mst_satuan ORDER BY satuan";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['satuan']);
          $myidx++;
          $rs->movenext();
        }
        //END - SATUAN

        //COMMODITY
        $objPHPExcel->setActiveSheetIndex(6);
        
        $sql = "SELECT * FROM mst_lokasi ORDER BY lokasi";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_lokasi']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_lokasi'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['keterangan']);
          $myidx++;
          $rs->movenext();
        }
        //END - COMMODITY

        //ZAT AKTIF
        $objPHPExcel->setActiveSheetIndex(8);
        
        $sql = "select sdesc,scode from signa where type='5' ORDER BY sdesc";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_lokasi']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['sdesc'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['scode']);
          $myidx++;
          $rs->movenext();
        }
        //END - ZAT AKTIF

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_obat.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;
  
  }/*}}}*/

//=================OBAT=================================================================

  function sub_import_obat_satuan_dosis ($base)/*{{{*/
  {
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_obat_satuan_dosis.html');

      $mod = $this->get_var('mod','','txt');
      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'MOD' => $mod,
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        $rs_ins_barang = $base->dbquery("SELECT * FROM mst_barang WHERE 1=2");
        $rs_ins_satuan = $base->dbquery("SELECT * FROM barang_satuan WHERE 1=2");

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MASTER DATA BARANG SATUAN DOSIS")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$mod."&cmd=import_obat&".MYSID."');
                </script>");
        }


        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              //this->myprint_r($myrow);

              $record = array();

              $record['kode_brg'] = $myrow[1];

              // cek apakah kode satuannya ada 
              $ceksatuan = $base->dbgetone("SELECT kode_satuan FROM mst_satuan WHERE kode_satuan = '".$myrow[4]."'");
              if($ceksatuan=='') $error_msg .= "Kolom KODE SATUAN DOSIS tidak ditemukan pada master data satuan (CELL: D".$myidx.") <br>";

              $record['satuan_dosis'] = $myrow[4];
              $record['dosis'] = $myrow[5] == '' ? 0 : $myrow[5];
              $record['is_pembulatan'] = $myrow[6] == '' ? 't' : $myrow[6];
              $record['lama_hari'] = $myrow[7] == '' ? 0 : $myrow[7];
              $record['keterangan_dosis'] = $myrow[8];

              //$this->myprint_r($record);

              $sql = "SELECT * FROM mst_barang WHERE kode_brg = '".$record['kode_brg']."'";
              $rsi  = $base->dbQuery($sql);
              $sqli = $base->db->getUpdateSql($rsi, $record);

              if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
              {
                if($sqli!='')
                  $ok = $base->dbquery($sqli);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$mod."&cmd=import_obat_satuan_dosis&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$mod."&cmd=import_obat_satuan_dosis&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {

        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_obat_satuan_dosis.xls");
        
        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // ambil data barang nya
        $sql = "SELECT a.* 
                FROM mst_barang a
                WHERE kode_brg <> 'OBT00000'
                      ".$sql_filter."
                ORDER BY nama_brg";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {

          //$objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_brg']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['kode_brg'],  PHPExcel_Cell_DataType::TYPE_STRING);

          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['nama_brg']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['kode_satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['satuan_dosis']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['dosis']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['is_pembulatan']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['lama_hari']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['keterangan_dosis']);

          $myidx++;
          $rs->movenext();
        }

        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true);
        }
        //END - MASTER DATA

        //SATUAN 
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT * FROM mst_satuan ORDER BY satuan";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['kode_satuan']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['satuan']);
          $myidx++;
          $rs->movenext();
        }
        //END - SATUAN

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_obat_satuan_dosis.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;
  
  }/*}}}*/

  function sub_import_obat_old ($base)/*{{{*/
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
              if($k==18){
                if($row[$k] == 'GENERIK'){$rec[$v] = '0';}
                if($row[$k] == 'PATEN'){$rec[$v] = '1';}
                if($row[$k] == 'LAIN'){$rec[$v] = '2';}
              }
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
        // bandingkan nilai average dengan hna master barang (WAC dengan HNA), kalau lebih dari 10X batalkan karena nilainya jomplang       
              $sql_hna = "SELECT hna FROM mst_barang WHERE kode_brg='{$rec['kode_brg']}'";
        $hna_brg = $base->dbGetOne($sql_hna);
        
        if($rec['kode_brg'] != 'OBT00000')
        {
          if(($rec['average']/$hna_brg) > 10){
		  die("Nilai Average(WAC) lebih besar 10X dengan HNA master barang untuk {$rec['kode_brg']} {$rec['nama_brg']} di kode_gk {$rec['kode_gk']} !");
	  }

	   if($rec['kode_satuan'] != '' && $rec['kode_brg'] !='')
	   {
		$cek_satuan = $base->dbGetone("SELECT count(a.kode_satuan) from mst_barang a,barang_satuan b 
WHERE a.kode_brg = b.kode_brg and a.kode_satuan = b.kode_satuan 
AND TRIM(a.kode_brg)=TRIM('".$rec['kode_brg']."') AND a.kode_satuan = '".$rec['kode_satuan']."'");

		if($cek_satuan < 1){
			die("Satuan Berbeda dengan satuan master barang untuk {$rec['kode_brg']} {$rec['nama_brg']} satuan {$rec['kode_satuan']}!");
		}
	   }

        }
        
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE ((coacode >= '500000' OR default_account='NOTINVOICEDRECEIPTS_ACCT') OR coacode = '39000000' OR coaid = 6385) AND allow_post='t' ORDER BY coacode DESC ";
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
<form name="frm" id="frm" class="forms" method="post" action="?mod=migrasi_panel&cmd=import_stock_barang&real=yes&'.MYSID.'" enctype="multipart/form-data" class="centered">
<header>Upload File untuk Stock Barang</header>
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
  <input type="button" name="Button" value="simpan" class="btn btn-primary"  onClick="plwait();"> 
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
      $periode_id = $this->get_var('periode_id');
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

      $sql = "SELECT aa.*,a.hna,a.margin_persen,a.margin_rp,a.selling 
          FROM
          (
          SELECT c.nama_brg,b.fgid,b.fgname,c.kode_brg,d.hcid,d.class_name
          FROM mst_barang c 
            FULL JOIN firm_group b ON (1=1)
            FULL JOIN hotel_class d ON (1=1)
          WHERE 1=1 $addsql
          ) aa LEFT JOIN mst_harga_perusahaan a ON (aa.hcid=a.hcid AND aa.fgid=a.fgid AND aa.kode_brg=a.kode_brg) AND a.periode_id = ".$periode_id."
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

    //periode tarif 
    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
    $periode_id = $this->get_var('periode_id',$curr_periode_id);  
    $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
    $rs4  = $base->dbQuery($sql4);
    $cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');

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
    <td class="label" width="150px">Periode</td>
    <td>'.$cmb_periode.'</td>
  </tr>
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
    
    $periode_id = $this->get_var('periode_id_upload');
    $periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
    $is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[2]) != ''))
        {
          $rec = array();
      
      $rec["periode_id"]    = $periode_id;
      $rec["periode_start"]   = $periode_start;
      $rec["is_active"]     = $is_active;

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

              //backup dulu atuh
              $userid = $this->S['userdata']->pid;
              $sqli[] = "INSERT INTO mst_harga_perusahaan_history SELECT *,".$rec['selling'].",".$userid.",now(),".$rec['hna'].",".$rec['margin_persen'].",".$rec['margin_rp']." FROM mst_harga_perusahaan where periode_id=".$periode_id." AND hcid={$rec['hcid']} AND fgid={$rec['fgid']} AND kode_brg='{$rec['kode_brg']}'";

              //hapus dulu
              $sqli[] = "DELETE FROM mst_harga_perusahaan WHERE periode_id=".$periode_id." AND hcid={$rec['hcid']} AND fgid={$rec['fgid']} AND kode_brg='{$rec['kode_brg']}'";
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
    
    $curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
    $periode_id = $this->get_var('periode_id',$curr_periode_id);  
    $sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
    $rs4  = $base->dbQuery($sql4);
    $cmb_periode =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
    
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_tarif_obat&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk Tarif Obat/Barang</header>
  <table width="100%">
        <tr>
            <td class="label" width="20%">Periode</td>
            <td>'.$cmb_periode.'</td>
        </tr>
    <tr> 
      <td class="label" width="20%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
    'SID' => MYSID,
    'Update_Pasien' =>$base->getLang('update pasien'),
    'untuk'     =>$base->getLang('untuk'),
    'Simpan'    =>$base->getLang('simpan'),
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
                  satuan    = '".$satuan."', 
                  \"desc\"    = '".$desc."', 
                  desc2   = '".$desc2."' 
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
<div class="messages info" style="display: ;">
    <b>NOTE</b>
    <br>
    (Anda harus import patient dulu) <br>
    Bila doctor_id kosong maka default akan sesuai dengan dokter yang dipilih...<br><br>
</div>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_regpatient&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk Registrasi Pasien</header>
  <table width="100%">
    <tr> 
      <td class="label" width="20%">Dokter Default
      </td>
      <td>
       '.$doctor.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="20%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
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
<div class="messages info" style="display: ;">
    <b>NOTE</b>
    <br>
    (Anda harus import patient dulu)
</div>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_rawin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk Pasien Rawat Inap Masih Dirawat</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_bill_rawin&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk Billing Sementara Pasien Masih Dirawat</header>
  <table width="100%">
    <tr> 
      <td class="label" width="20%">Tanggal Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>

    <tr> 
      <td class="label" width="20%">COA Pendapatan
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="20%">COA Cost Of Sales
      </td>
      <td>
       '.$coa_cost.'
        </td>
    </tr>

    <tr> 
      <td class="label" width="20%">COA A/P Dokter Unbill
      </td>
      <td>
       '.$coa_ar.'
        </td>
    </tr>


    <tr> 
      <td class="label" width="20%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer>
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
			// $rs4 = $base->dbquery("SELECT * FROM bill_patient_deposit_header WHERE 1=2");
      $fields = array();
      $sqli = array();
      $sqli[] = "ALTER TABLE bill_patient_deposit DISABLE TRIGGER ALL";
      $total = 0;

      foreach($data as $key=>$row)
      {
        if (($start_parse === true) && (rtrim($row[1]) != ''))
        {
          $rec = array();
      $rec_person = array();
      $rec_deposit_header = array();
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
						/*
						$rec_deposit_header['bpdhid'] = $base->dbGetOne("SELECT nextval('bill_patient_deposit_header_bpdhid_seq')");
						$rec_deposit_header['modify_id'] = 1;
						$rec_deposit_header['create_id'] = 1;

						$sqli[] = $base->db->getInsertSQL($rs4,$rec_deposit_header);
						*/
        
            $rec['modify_id'] = 1;
            $rec['create_id'] = 1;
						// $rec['bpdhid'] = $rec_deposit_header['bpdhid'];
						$rec['bpdhid'] = '';
            $rec['gttid'] = 24; //migrasi ...
            $rec['other_text'] = 'DP Pasien';
            $rec['gmtid'] = -1976; //migrasi ...
            $rec['coaid'] = $rsc->fields['coaid'];
      $sql_person = "SELECT pid,old_rm,deposit FROM person WHERE old_rm='{$row[1]}'";
      $rs_person = $base->dbquery($sql_person);
            $rec['pid'] = $rs_person->fields['pid'];
            if ($rec['pid'] == '')
            {
              die("PID pasien {$row[2]} RM: {$row[1]} tidak ditemukan ... ");
            }
            //$rec['other_text'] = 'AP_DOKTER';
            $prevdate = $this->get_var('tgl',date('Y-m-d'));
            $rec['deposit_date'] = $prevdate;
            $rec['description'] = "Migrasi DP pasien OLD RM:{$row[1]} Nama:{$row[2]}";
            $sqli[] = $base->db->getInsertSQL($rs3,$rec);
      
      // update deposit di table person
      $rec_person['deposit'] = $rs_person->fields['deposit'] + $row[4];
      $sqli[] = $base->db->getUpdateSQL($rs_person,$rec_person);
      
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
      $sql = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE (coacode >= '500000' OR coacode = '199999999') AND allow_post='t' ORDER BY coacode DESC";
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
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=import_dp_pasien&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 100%;" class="forms">
<header>Upload File untuk Uang Muka Pasien</header>
  <table width="100%">
    <tr> 
      <td class="label" width="20%">Tahun-bulan-tgl Migrasi
      </td>
      <td>
        <input id="tgl" name="tgl" type="text" size="15" value="'.date('Y-m-d').'"> (yyyy-mm-dd)
        </td>
    </tr>
    <tr> 
      <td class="label" width="20%">COA Migrasi
      </td>
      <td>
       '.$coa.'
        </td>
    </tr>
    <tr> 
      <td class="label" width="20%">Buat Jurnal Transaksi ? (default ke COA '.$rsc->fields['coacode'] .' '.$rsc->fields['coaname'].')
      </td>
      <td>
       <select name="buat_jurnal"><option value="yes"> YES </option><option> NO </option></select>
        </td>
    </tr>

    <tr> 
      <td class="label" width="20%">File
      </td>
      <td>
        <input id="file" name="file" type="file" size="40" >
        (*.XLS)</td>
    </tr>
  </table>
  <footer><input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> </footer
></form>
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
    "UPDATE person SET deposit=0",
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
    'START'   => "&nbsp;{$rs->fields['start_hour']}",
    'END'     => "&nbsp;{$rs->fields['end_hour']}",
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
    'PLASMA_LOCATION' =>  '&nbsp;' .$plasma_lokasi,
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
          'cbPlasma'      =>  $cbPlasma,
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
    'select1' => $select1,
    'select2' => $select2,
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
    $record['is_sub_dept']    = $this->get_var('is_sub_dept');
        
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
    $record['is_sub_dept']    = $this->P['is_sub_dept'];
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
    'START'   => "&nbsp;{$rs->fields['start_hour']}",
    'END'     => "&nbsp;{$rs->fields['end_hour']}",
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
    'vdid'    => $did,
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
  }/*}}}*/
  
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
        'LOKASI PLASMA' =>  $base->getLang('Lokasi Plasma'),
        'KODE' =>  $base->getLang('Kode'),
        'NAMA' => $base->getLang('Nama'),
        'NAMA_LONG'  => $base->getLang('Nama Departemen'),
        'TELEPON' => $base->getlang('Telepon'),
        'DESKRIPSI' => $base->getLang('Deskripsi'),
        'JAM_KERJA' => $base->getLang('Jam Kerja'),
        'SAMPLE'  => $base->getLang('(Contoh : 07:30 - 17:00)'),
        'LOKASI' => $base->getLang('Lokasi'),
        'Y' => $base->getLang('Ya'),
    'T' => $base->getLang('Tidak'),
        'SAMPAI' => $base->getLang('Sampai'),
    'DOBACK' => $base->getLang('Kembali'),
    'CONSULT_IN'  =>  $base->getLang('COA Consult Fee (inpatient)'),
    'CONSULT_OUT' =>  $base->getLang('COA Consult Fee (outpatient)'),
    'OT_IN' =>  $base->getLang('COA OT Fee (inpatient)'),
    'OT_OUT'  =>  $base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
    'TREATMENT_IN'  =>  $base->getLang('COA Treatment Fee (inpatient)'),
    'TREATMENT_OUT' =>  $base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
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
    'CONSULT_IN' => $base->getLang('COA Consult Fee (inpatient)'),
    'CONSULT_OUT' => $base->getLang('COA Consult Fee (outpatient)'),
    'OT_IN' => $base->getLang('COA OT Fee (inpatient)'),
    'OT_OUT' => $base->getLang('COA OT Fee (outpatient)'),//Kode Transaksi Dokter Visite
    'TREATMENT_IN' => $base->getLang('COA Treatment Fee (inpatient)'),
    'TREATMENT_OUT' => $base->getLang('COA Treatment Fee (outpatient)'),//Kode Transaksi Dokter Visite
    'SID' => MYSID,
    'COSTC' => $base->getLang('Cost Center'),
    'JDOC' => $base->getLang('Jasa Hutang Dokter'),
    'LOKASI PLASMA' => $base->getLang('Lokasi Plasma'),
    //'cbPlasma'      =>  $cbPlasma,
        'MENU_LIST_D' => $base->getLang('List Of Departments Menu'),//add icep 100712  
        //'CB_MENU_LIST_D'=>$rs_dept->getMenu2('is_dept_list',$is_dept_list,false,false,0,'class="textbox"'),//add icep 100712 
        'SAMPLE' => $base->getLang('(Contoh : 07:30 - 17:00)'),
        'INACTIVE' => $base->getLang('Active / Inactive'),
        'ISDEL' => $base->getLang('Is del'),    
    'POLY'  => $base->getLang('Is Poli'),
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
  $tpl ->defineDynamicBlock(array('row','row2'));
  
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
  
  $sql_gdg = "SELECT wgid,wgname FROM web_group ORDER BY wgid";
  $rs_gdg = $base->dbQuery($sql_gdg);
  while(!$rs_gdg->EOF){
    $tpl->assignDynamic('row2',array(
      'VIDG' => $rs_gdg->fields['wgid'],
      'VGROUP' =>  $rs_gdg->fields['wgname']
    ));
    $tpl->parseConcatDynamic('row2');
    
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
	elseif ($mode == 'download_akses')
	{
		$csv = New Bs_CsvUtil;

		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="login_user.csv"');

		$separator = ";";
		$hdr = array("Nama User", "Login Name", "Group Akses", "Akses");
		echo $csv->arrayToCsvString($hdr, $separator)."\r\n";

		$sql = "SELECT a.*, b.login_id, b.login_name, b.webgroups, b.permission
						FROM person a
						LEFT JOIN web_users b ON a.pid = b.pid
						WHERE a.pid < 0
						ORDER BY a.pid";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			$arr = array();

			// B: Show Group Akses
			$arr_group = array();
			$arr_group = unserialize($rs->fields['webgroups']);
			$data_group = "";
			$mulai_group = false;
			$br_group = '';
			if (is_array($arr_group))
			{
				foreach ($arr_group as $k => $v)
				{
					if ($mulai_group) $br_group = "\n";

					$sql_wg = "SELECT * FROM web_group WHERE wgid = ".intval($v);
					$rs_wg = $base->dbQuery($sql_wg);

					if (!$rs_wg->EOF)
					{
						$wgname = $rs_wg->fields['wgname'];
						$data_group .= $br_group.$wgname;

						if ($rs_wg->fields['wgperm'] != '')
						{
							$arr_wgperm = array();
							$arr_wgperm = unserialize($rs_wg->fields['wgperm']);

							foreach ($arr_wgperm as $k => $v)
							{
								$asmid_wg = explode('-', $v);
								$asmid_desc = $base->dbGetOne("SELECT description FROM appsubmodule WHERE asmid = ".intval($asmid_wg[1]));

								$data_group .= "\n".'  ~ '.$asmid_desc;
								$mulai_group_d = true;
							}
						}
					}

					$mulai_group = true;
				}
			}
			// E: Show Group Akses

			// B: Show Akses
			$arr_permission = array();
			$arr_permission = unserialize($rs->fields['permission']);
			$data_permission = "";
			$mulai_permission = false;
			$br_permission = '';
			if (is_array($arr_permission))
			{
				foreach ($arr_permission as $k => $v)
				{
					foreach ($v as $kk => $vv)
					{
						$id = intval($vv);

						if ($mulai_permission) $br_permission = "\n";

						$data_akses = $base->dbGetOne("SELECT description FROM appsubmodule WHERE asmid = ".$id);
						if ($data_akses == '')
						{
							$data_akses = $base->dbGetOne("SELECT modtitle FROM appmodule WHERE amid = ".$id);
							$simbol = '- ';
						}
						else $simbol = '  ~ ';

						$data_permission .= $br_permission.$simbol.$data_akses;
						$mulai_permission = true;
					}
				}
			}
			// E: Show Akses

			$arr[] = $rs->fields['name_real'];
			$arr[] = $rs->fields['login_name'];
			$arr[] = $data_group;
			$arr[] = $data_permission;
			echo $csv->arrayToCsvString($arr, $separator)."\n";

			$rs->MoveNext();
		}

		exit;
	}
  elseif ($mode == 'upload')
  {
     $base->db->debug =true;
    $bs = new Bs_CsvUtil;
    $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
    $fp = @fopen($files[0]['tmp_name'],'r');
    if (!$fp){
      return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
    }
    $base->kcfg['soft_error'] = true;
    $base->db->BeginTrans();

    $fps = fread(fopen($files[0]['tmp_name'],'r'),filesize($files[0]['tmp_name']));
    if(strpos($fps,";")!==false){
        $sep = ";";
    }elseif(strpos($fps,"\t")!==false){
        $sep = "\t";
    }else{
        $sep = ",";
    }

    // $sep = "\t";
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
          $sep = ',';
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
              pid     = ".$pidnya.",
              gudang    = '".$vgudang."',
              webgroups   = '".$vwebgroup."'
            WHERE login_id=".intval($csv[0][0]);
            $ok = $base->dbquery($sql);
          }
        }
        else{
          continue;
        }
      
    }
    /*
    if($base->db->debug==true){
      $base->db->rollBackTrans();
      die('<script>alert("DEBUG");'.$alertnya.'</script>');
    }
    */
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

  function sub_upload_download_user_7feb2020 ($base) /*{{{*/
  {
    loadclass('Bs_CsvUtil');

    $tpl = $base->_get_tpl('upload_download_user.html');

    $tpl ->defineDynamicBlock(array('row', 'row2'));

    $sql_gdg = "SELECT kode_otoritas_d, otoritas_d FROM mst_otoritas_d ORDER BY kode_otoritas_d";
    $rs_gdg = $base->dbQuery($sql_gdg);

    while (!$rs_gdg->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VKODE'   => $rs_gdg->fields['kode_otoritas_d'],
        'VGUDANG' => $rs_gdg->fields['otoritas_d']
      ));

      $tpl->parseConcatDynamic('row');
      $rs_gdg->MoveNext();
    }

    $sql_gdg = "SELECT wgid, wgname FROM web_group ORDER BY wgid";
    $rs_gdg = $base->dbQuery($sql_gdg);

    while (!$rs_gdg->EOF)
    {
      $tpl->assignDynamic('row2', array(
        'VIDG'    => $rs_gdg->fields['wgid'],
        'VGROUP'  => $rs_gdg->fields['wgname']
      ));

      $tpl->parseConcatDynamic('row2');
      $rs_gdg->MoveNext();
    }

    $tpl->assign(array(
      'SID' => MYSID,
    ));

    $mode = $this->get_var('mode');
    if ($mode == 'download')
    {
      // $base->db->debug = true;

      $csv = New Bs_CsvUtil;

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="login_user.csv"');

      $separator = ";";
      $hdr = array("LoginID", "PID", "Nama User", "Login Name", "Login Pass", "Kode Gudang", "Webgroups");
      echo $csv->arrayToCsvString($hdr, $separator)."\r\n";

      $sql = "SELECT a.*, b.login_id, b.login_name, b.gudang, b.webgroups
              FROM person a
              LEFT JOIN web_users b ON a.pid = b.pid
              WHERE a.pid < 0
              ORDER BY a.pid";
      $rs = $base->dbQuery($sql);

      while (!$rs->EOF)
      {
        $arr = array();
        $arr_gudang = array();
        $arr_gudang = unserialize($rs->fields['gudang']);
        $data_gudang = "";
        if (is_array($arr_gudang))
        {
          foreach ($arr_gudang as $k => $v)
            $data_gudang .= "".$v.'::';
        }

        $arr_group = array();
        $arr_group = unserialize($rs->fields['webgroups']);
        $data_group = "";
        if (is_array($arr_group))
        {
          foreach ($arr_group as $k => $v)
            $data_group .= "".$v.'::';
        }

        $arr[] = $rs->fields['login_id'];
        $arr[] = $rs->fields['pid'];
        $arr[] = $rs->fields['name_real'];
        $arr[] = $rs->fields['login_name'];
        $arr[] = "";
        $arr[] = $data_gudang;
        $arr[] = $data_group;
        echo $csv->arrayToCsvString($arr, $separator)."\n";

        $rs->MoveNext();
      }

      exit;
    }
    elseif ($mode == 'download_akses')
    {
      $csv = New Bs_CsvUtil;

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="login_user.csv"');

      $separator = ";";
      $hdr = array("Nama User", "Login Name", "Group Akses", "Akses");
      echo $csv->arrayToCsvString($hdr, $separator)."\r\n";

      $sql = "SELECT a.*, b.login_id, b.login_name, b.webgroups, b.permission
              FROM person a
              LEFT JOIN web_users b ON a.pid = b.pid
              WHERE a.pid < 0
              ORDER BY a.pid";
      $rs = $base->dbQuery($sql);

      while (!$rs->EOF)
      {
        $arr = array();

        // B: Show Group Akses
        $arr_group = array();
        $arr_group = unserialize($rs->fields['webgroups']);
        $data_group = "";
        $mulai_group = false;
        $br_group = '';
        if (is_array($arr_group))
        {
          foreach ($arr_group as $k => $v)
          {
            if ($mulai_group) $br_group = "\n";

            $sql_wg = "SELECT * FROM web_group WHERE wgid = ".intval($v);
            $rs_wg = $base->dbQuery($sql_wg);

            if (!$rs_wg->EOF)
            {
              $wgname = $rs_wg->fields['wgname'];
              $data_group .= $br_group.$wgname;

              if ($rs_wg->fields['wgperm'] != '')
              {
                $arr_wgperm = array();
                $arr_wgperm = unserialize($rs_wg->fields['wgperm']);

                foreach ($arr_wgperm as $k => $v)
                {
                  $asmid_wg = explode('-', $v);
                  $asmid_desc = $base->dbGetOne("SELECT description FROM appsubmodule WHERE asmid = ".intval($asmid_wg[1]));

                  $data_group .= "\n".'  ~ '.$asmid_desc;
                  $mulai_group_d = true;
                }
              }
            }

            $mulai_group = true;
          }
        }
        // E: Show Group Akses

        // B: Show Akses
        $arr_permission = array();
        $arr_permission = unserialize($rs->fields['permission']);
        $data_permission = "";
        $mulai_permission = false;
        $br_permission = '';
        if (is_array($arr_permission))
        {
          foreach ($arr_permission as $k => $v)
          {
            foreach ($v as $kk => $vv)
            {
              $id = intval($vv);

              if ($mulai_permission) $br_permission = "\n";

              $data_akses = $base->dbGetOne("SELECT description FROM appsubmodule WHERE asmid = ".$id);
              if ($data_akses == '')
              {
                $data_akses = $base->dbGetOne("SELECT modtitle FROM appmodule WHERE amid = ".$id);
                $simbol = '- ';
              }
              else $simbol = '  ~ ';

              $data_permission .= $br_permission.$simbol.$data_akses;
              $mulai_permission = true;
            }
          }
        }
        // E: Show Akses

        $arr[] = $rs->fields['name_real'];
        $arr[] = $rs->fields['login_name'];
        $arr[] = $data_group;
        $arr[] = $data_permission;
        echo $csv->arrayToCsvString($arr, $separator)."\n";

        $rs->MoveNext();
      }

      exit;
    }
    elseif ($mode == 'upload')
    {
      // $base->db->debug = true;

      $bs = New Bs_CsvUtil;
      $files = $base->get_uploaded_files('file', array('csv', 'xls'), false, true);
      $fp = @fopen($files[0]['tmp_name'], 'r');

      if (!$fp)
        return $this->sub_error_page($base, 'Can not open '.htmlentities($files[0]['tmp_name']));

      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();
      $sep = "\t";
      $ok = true;
      $i = 0;

      while (!feof($fp))
      {
        $str = rtrim(fgets($fp, 16384));
        $csv = $bs->csvArrayToArray(array($str), $sep);

        if ($i == 0) // check for separator first and other requirement
        {
          if (count($csv[0]) < 4) // separatornya salah
          {
            $old_csv = $csv;
            $sep = ';';
            $csv = $bs->csvArrayToArray(array($str), $sep);

            // check again
            if (count($csv[0]) < 4)
            {
              $old_csv = $csv;
              $sep = ',';
              $csv = $bs->csvArrayToArray(array($str), $sep);

              // check again
              if (count($csv[0]) < 4)
                return $this->sub_error_page($base, $base->getLang('CSV File ERROR.'));
            }
          }

          // valid?
          if (strtoupper(rtrim($csv[0][0])) != strtoupper('LoginID')) return $this->sub_error_page($base, $base->getLang("1st column must 'LoginID'"));

          $i++;
          continue; // skip header
        }

        $vgudang = "";
        $arr_gudang = $csv[0][5];
        if(trim($arr_gudang) != '')
        {
          $arr_gudang = array();
          $gudang = explode('::', $arr_gudang);
          foreach ($gudang as $k => $v)
          {
            if ($v != trim(''))
              $arr_gudang[] = $v;
          }

          $vgudang = serialize($arr_gudang);
        }

        $vwebgroup = "";
        $arr_group = $csv[0][6];
        if (trim($arr_group) != '')
        {
          $arr_group = array();
          $grp = explode('::', $arr_group);
          $ixx = 0;

          foreach ($grp as $k => $v)
          {
            $ixx = $v;
            if ($v != trim(''))
              $arr_group[$ixx] = $v;

            $itungarray = count($arr_group).'<br>';

            for ($i22 = 0; $i22 <= $itungarray; $i22++)
              $vwebgroup = serialize($arr_group);
          }
        }

        if (trim($csv[0][0]) == '' && intval($csv[0][1]) != 0)
        {
          if (trim($csv[0][3]) != '' || trim($csv[0][4]) != '')
          {
            $sql = "INSERT INTO web_users (login_name, login_pass, pid, gudang, webgroups)
                    VALUES ('".$csv[0][3]."', MD5('".$csv[0][4]."'), ".intval($csv[0][1]).", '".$vgudang."', '".$vwebgroup."')";
            $ok = $base->dbQuery($sql);
          }
        }
        elseif (trim($csv[0][0]) != '' && intval($csv[0][1]) != 0)
        {
          if (trim($csv[0][3]) != '' || trim($csv[0][4]) != '')
          {
            $pidnya = trim(intval($csv[0][1]));

            $sql = "UPDATE web_users
                    SET login_name = '".$csv[0][3]."',
                      login_pass = MD5('".$csv[0][4]."'),
                      pid = ".$pidnya.",
                      gudang = '".$vgudang."',
                      webgroups = '".$vwebgroup."'
                    WHERE login_id = ".intval($csv[0][0]);
            $ok = $base->dbQuery($sql);
          }
        }
        else
          continue;
      }

      if ($base->db->debug == true)
      {
        $base->db->rollBackTrans();
        die('<script>alert("DEBUG");'.$alertnya.'</script>');
      }

      if ($ok)
      {
        $urlbalik = "?mod=migrasi_panel&cmd=upload_download_user&".MYSID;
        $base->db->commitTrans();
        die("<script>alert('Upload berhasil');$loggingerrorwindow.location.replace('$urlbalik');</script>");
      }
      else
        return $this->rollback_and_error_page($base, "UPDATE ERROR ".$sql);
    }

    $this->tpl = $tpl;
  } /*}}}*/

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
  'SID' => MYSID,
  'Update_Pasien' =>$base->getLang('update pasien'),
  'untuk'     =>$base->getLang('untuk'),
  'Simpan'    =>$base->getLang('simpan'),
  ));
  $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_updol_principal($base)/*{{{*/
  {
  //if($this->S['userdata']->pid==1)$base->db->debug=true;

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
                      nama_pabrik   = '".$nama_pabrik."',
                      alamat_pabrik   = '".$alamat_pabrik."',
                      kota_pabrik   = '".$kota_pabrik."',
                      kode_pos    = '".$kode_pos."',
                      ket_pabrik    = '".$ket_pabrik."',
                      kontak    = '".$kontak."'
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
  
  function sub_act_updol_principal_old($base)/*{{{*/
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
                      nama_pabrik   = '".$nama_pabrik."', 
                      alamat_pabrik   = '".$alamat_pabrik."', 
                      kota_pabrik   = '".$kota_pabrik."',
                      kode_pos    = '".$kode_pos."',
                      ket_pabrik    = '".$ket_pabrik."',
                      kontak    = '".$kontak."'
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
  
  /*==================== BATMAN BEGIN UPDOL DATA OBAT -> PBF ==============*/
  function sub_upload_nonmedis($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('upload_nonmedis.html');
    $tpl->assign(array(
      'SID' => MYSID,
      'Update_Pasien' =>$base->getLang('update pasien'),
      'untuk'     =>$base->getLang('untuk'),
      'Simpan'    =>$base->getLang('simpan'),
      
    ));
    
    $sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
    $rs = $base->dbQuery($sql);
    $ctipe = $rs->getMenu2('fgid',$fgid,false,0);
    
    $tpl->assign(array(
      'CTIPE'       => $ctipe,
      'Company Type'  => $base->getLang('Tarif Group Perusahaan'),
    ));
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_upload_nonmedis($base)/*{{{*/
  {
    loadclass('Bs_CsvUtil');
    $tipe = $this->get_var('tipe');
    $fgid = $this->get_var('fgid',0);
    
    if($tipe=='download')
    {
      $csv = new Bs_CsvUtil;
      $fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="Tarif_Tindakan_NonMedis_'.$fgname.'.csv"');
      $separator = "\t";
      //line1=header
      $hdr = array("FGID","FIRM GROUP");
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
      $hdr = array($fgid,$fgname);
      echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
      //kelas
      $hdr = $hdr2 = array();
      $hdr[] = "ID#";
      $hdr[] = "Shortname";
      $hdr[] = "Longname";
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
      
      $sql = "SELECT a.nmid,a.shortname,a.longname FROM non_medical a ORDER BY a.nmid ";
      $rs = $base->dbQuery($sql);
      $arr = array();
      while (!$rs->EOF)
      {
        $arr = array(' '.$rs->fields['nmid'],str_replace(",","",$rs->fields['shortname']),str_replace(",","",$rs->fields['longname']));
        //cari detail harga yg sdh ada per kalas
        $sql = "SELECT a.hcid,a.class_name,
              b.cost_dr, b.cost_other,b.sales_rs, b.cost_jp, b.fgid,
              b.nmtid, b.tarif,b.skb,(b.tarif - b.skb) as iurbayar  
          FROM hotel_class a LEFT JOIN non_medical_tarif b 
          ON (a.hcid=b.hcid AND b.nmid='".$rs->fields['nmid']."' AND b.fgid=".intval($fgid).")
          WHERE a.is_delete IS false
          ORDER BY a.hcid";
        $rs2 = $base->dbquery($sql);
        while (!$rs2->EOF)
        {
          $arr[] = $rs2->fields['cost_dr'];
          $arr[] = $rs2->fields['cost_jp'];
          $arr[] = $rs2->fields['cost_other'];
          $arr[] = $rs2->fields['sales_rs'];
          $arr[] = $rs2->fields['tarif'];
          $rs2->moveNext();
        }
        echo $csv->arrayToCsvString($arr,$separator)."\r\n";
        $rs->moveNext();
      }
      exit;
      
    }else if($tipe=='upload'){
      
      #$base->db->debug = true;
      $bs = new Bs_CsvUtil;
      $files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
      $fp = @fopen($files[0]['tmp_name'],'r');
      if(!$fp){
        return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
      }
      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();
      $sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
      $i = 0;
      $kelas = array();
      $ok = true;
      $loggingerror = "";
      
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
          //if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
          if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
          $i++;continue;//skip header
        }
        elseif ($i==1) //header content
        {
          $fgid = $csv[0][0];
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
            // echo $_kelas[1].'<br>';
          }
          $i++;continue;//skip header
        }
        elseif ($i==4)//detail header2
        {
          $i++;continue;//skip header
        }
        
        //cek ID di csv
        if(($csv[0][0]=='')&&($csv[0][1]!=''))
        {
          $csv[0][0]=$base->dbgetone("select nextval('non_medical_nmid_seq'::regclass) as kode");
          $sqltdk = "INSERT INTO non_medical(nmid,shortname,longname) values(".$csv[0][0].",'".$csv[0][1]."','".$csv[0][2]."')";
          $ok = $base->dbquery($sqltdk);
          if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
          
        }
        elseif($csv[0][0]!='')
        {
          //cek tdknamena hapus bukan
          if(trim(strtolower($csv[0][1]))=='hapus'){ 
            $sqltdk = "DELETE FROM non_medical WHERE nmid = ".$csv[0][0];
            $ok = $base->dbquery($sqltdk);
            if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
            
          }
        }
        else
        {
          $i++;continue;
        }
        
        //cek id nmid na aya teu
        $cek_nmid = $base->dbGetOne("SELECT count(nmid) FROM non_medical WHERE nmid = ".@intval($csv[0][0]));
        //tataripanna didieu
        if((!empty($kelas)) && $cek_nmid>0 )
        {
          #print_r($kelas);
          #print_r($csv);
          foreach($kelas as $n=>$hcid)
          {
            $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
            //cek ada harga per kelasnya
            $cek_nmtid = $base->dbGetOne("SELECT count(nmtid) FROM non_medical_tarif a WHERE a.fgid=$fgid AND a.nmid = ".$csv[0][0]." AND hcid=$hcid ");
            if ($cek_nmtid <= 0) // insert
            {
              $sql = "insert into non_medical_tarif(modify_id,create_id,tarif_khusus,cost_dr,cost_jp,cost_other,sales_rs,fgid,nmid,hcid)
              values(".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$total.",". floatval($csv[0][$n]).",". floatval($csv[0][$n+1])."
              ,". floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).",$fgid,".$csv[0][0].",$hcid )";
              $ok = $base->dbquery($sql);
              if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
            }
            else//update
            {
              $sql = "UPDATE non_medical_tarif SET modify_id=".$_SESSION['userdata']->pid.", 
                modify_time=NOW(), tarif=".$total.", cost_dr=".floatval($csv[0][$n]).", 
                cost_jp=".floatval($csv[0][$n+1]).", cost_other=".floatval($csv[0][$n+2]).",
                sales_rs=".floatval($csv[0][$n+3])." WHERE fgid=$fgid AND nmid = ".$csv[0][0]." AND hcid=".$hcid ;
              $ok = $base->dbquery($sql);
              if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
            }
          }//end looping kelas
        }
      }//end while
      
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
        $urlbalik = "?mod=migrasi_panel_noheader&cmd=upload_nonmedis&".MYSID;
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
  /*==================== BATMAN END UPDOL DATA OBAT -> PBF ==============*/

  /*==================== BATMAN BEGIN UPDOL DATA OBAT -> PBF ==============*/
  function sub_upload_obat_pbf($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('upload_obat_pbf.html');

    $is_excel = $this->get_var('is_excel');
    $setting  = $this->get_var('setting','set_obat');
    $msg= '';
    if ($this->get_var('is_upload') == 't')
    {
      $ret = $this->_act_upload($base);
      if ($ret === null)
      {
        $msg = "<font color='blue'><b>Data uploaded.</b></font>";
      }
      else
      {
        $msg = "<font color='red'><b>Cancelled. Error data kode_brg='{$ret[1]}' kode_supp='{$ret[2]}'</b></font>";
      }
    }
    $tpl->Assign('UPLOAD_MSG', $msg);

    if ($this->get_var('is_excel') == '1')
    {

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=farmasi_obat_pbf.xls');
      $tpl = $base->_get_tpl('farmasi_obat_pbf_excel.html');
    }
    $tpl->defineDynamicBlock(array('row','row2'));
//  if($_SESSION['userdata']->pid=='1') $base->db->debug=true;
        $name     = $this->get_var('name');
    $oto      = $this->get_var('oto');
        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg',($kode_brg!='')?$base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$kode_brg}'"):"");
        $setting  = $this->get_var('setting','set_obat');
    $itemsearch = $this->get_var('itemsearch');

        //$base->db->debug = true;
    $sql1 = "SELECT nama_supp,kode_supp FROM mst_supplier ORDER BY nama_supp";
    $rs1=$base->dbQuery($sql1);
    $comb_name=$rs1->getMenu2('name',$name,true,0,true,'class="textbox" onchange="document.getElementById(\'myForm\').submit();" id="name"');
    $act = $this->get_var('act');
        $os_id = $this->get_var('os_id');

        if($act=='remove')
        {
            $base->dbQuery("DELETE FROM obatsupplier WHERE os_id=$os_id");
        }

    $tpl->assign(array(
      'CARI'            => $base->getLang('  CARI  '),
      'Golongan Obat'   => $base->getLang('Golongan Obat'),
      'Nama Obat / Alkes' => $base->getLang('Nama Obat / Alkes'),
      'Kode'            => $base->getLang('Kode'),
      'Stok'            => $base->getLang('Stok'),
      'Nama PBF'        => $base->getLang('Nama PBF'),
      'Gudang'        => $base->getLang('Gudang'),
      'TAMBAH'        => $base->getLang('TAMBAH'),
            'Harga'             => $base->getLang('Harga'),
      'Satuan'        => $base->getLang('Satuan'),
      'Obat PBF'        => $base->getLang('Obat PBF'),
            'Nama Obat'         => $base->getLang('Nama Obat'),
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Alamat'            => $base->getLang('ALamat'),
            'Contact Person'    => $base->getLang('Contact Person'),
            'Set sebagai supplier utama' => $base->getLang('Set sebagai supplier utama'),
      'COMB_PBF'        => $comb_name,
            'Action'            => $base->getLang('Action'),
            'VNAMA_BRG'         => $nama_brg,
            'VKODE_BRG'         => $kode_brg,
            'CHK1'              => ($setting=='set_obat')?"checked='checked'":"",
            'CHK2'              => ($setting=='set_supp')?"checked='checked'":"",
            'HIDE1'             => ($setting=='set_supp')?"style='display:none'":"",
            'HIDE2'             => ($setting=='set_obat')?"style='display:none'":"",
    'VITEM'       => $itemsearch,
      //'COMB_GUDANG'   => $comb_oto,
    ));
    if((($name!="") && ($setting=='set_obat')) or ($itemsearch!="")) {

    //if($oto!="") $sqladd.=" AND b.kode_gk=".$oto;
    $sql_add2='';
    if($name!='') $sql_add2 .= " AND TRIM(a.kode_supp)=TRIM('$name')";
    if($itemsearch!="") {$sql_add2 .= " AND (upper(c.nama_brg) LIKE upper('%".$itemsearch."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$itemsearch."%') )";}
      $sql = "SELECT a.os_id, a.kode_brg ,c.nama_brg, a.harga, a.disc_persen
                    FROM obatsupplier a
            INNER JOIN mst_barang c on c.kode_brg=a.kode_brg
            WHERE 1=1 AND c.is_aktif='t' $sql_add2 ORDER BY c.nama_brg";


      if(!empty($this->P))
            $arr=$this->P;
        else if(!empty($this->Q))
            $arr=$this->Q;
        // $this->myprint_r($sql);
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        //if ($this->get_var('xls') == 'yes')
  if ($is_excel == '1')//kalo copas makanya cek dulu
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
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }

      if($rs->EOF)
      {
        $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
      }
      $no=1*$arr['row']*$base->kcfg['maxnum'];
      //$no=1*$arr['row']*$maxnum;
      while(!$rs->EOF)
      {
        $no++;
        $tpl->assignDynamic('row',array(
          'VNO'   => $no,
                    'VSOID'     => $rs->fields['os_id'],
          'VKODE'   => $rs->fields['kode_brg'],
          'VNAME'   => addslashes($rs->fields['nama_brg']),
          'VSTOCK'  => $rs->fields['stok'],
                    'VHARGA'    => $rs->fields['harga'],
                    'VDISKON'   => $rs->fields['disc_persen'],
          'VSATUAN' => $rs->fields['kode_satuan'],
        ));
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    }
    else {
      $tpl->assign('row',"<tr><td colspan='7'>&nbsp;</td></tr>");
    }
        if(($kode_brg!='') && ($setting=='set_supp'))
        {
            $sql = "SELECT b.kode_supp, b.nama_supp, b.alamat_supp, b.kontak_person, a.is_supplier_utama FROM obatsupplier a
                    INNER JOIN mst_supplier b ON(a.kode_supp=b.kode_supp) WHERE kode_brg='{$kode_brg}'";

      // $this->myprint_r($sql);
              if(!empty($this->P))
            $arr=$this->P;
        else if(!empty($this->Q))
            $arr=$this->Q;

        // add---------------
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
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
      if($rs->EOF)
      {
        $tpl->assign('row2',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
      }
      $no=1*$arr['row']*$base->kcfg['maxnum'];
      //$no=1*$arr['row']*$maxnum;
      while(!$rs->EOF)
      {
        $no++;
        $tpl->assignDynamic('row2',array(
          'VNO'    => $no,
                    'VKODE_SUPP' => $rs->fields['kode_supp'],
                    'VNAMA_SUPP' => $rs->fields['nama_supp'],
          'VALAMAT'  => $rs->fields['alamat'],
          'VCONTACT'   => $rs->fields['kontak_person'],
          'VSTATUS'  => ($rs->fields['is_supplier_utama']=='t')?"yes":"no",
        ));
        $tpl->parseConcatDynamic('row2');
        $rs->movenext();
      }
        }
        else
        {
            $tpl->assign('row2',"<tr><td colspan='7'>&nbsp;</td></tr>");

        }

    $this->tpl = $tpl;
  } /*}}}*/
  function sub_upload_obat_pbf_29juni2020($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('upload_obat_pbf.html');
    $tpl->assign(array(
      'SID' => MYSID,
      'Update_Pasien' =>$base->getLang('update pasien'),
      'untuk'     =>$base->getLang('untuk'),
      'Simpan'    =>$base->getLang('simpan'),
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_upload_obat_pbf($base)/*{{{*/
  {
    $tipe = $this->get_var('tipe');
    if($tipe=='download'){
      require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
      $objReader = PHPExcel_IOFactory::createReader('Excel5');
      $objPHPExcel = $objReader->load(dirname(__FILE__)."/obat_pbf.xls");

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
                      nama_pabrik   = '".$nama_pabrik."', 
                      alamat_pabrik   = '".$alamat_pabrik."', 
                      kota_pabrik   = '".$kota_pabrik."',
                      kode_pos    = '".$kode_pos."',
                      ket_pabrik    = '".$ket_pabrik."',
                      kontak    = '".$kontak."'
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
  /*==================== BATMAN END UPDOL DATA OBAT -> PBF ==============*/

  function sub_check_inventory_daily (&$base)/*{{{*/
  {
      //$base->db->debug = true;
    $tpl = $base->_get_tpl('one_var.html');
    $title = 'Check Unmatch Inventory Daily';

    $addsql = '';
    if ($this->get_var('view') == 'y')
    {
      if ($this->get_var('kel_brg') != '')
      {
        $addsql = " AND cc.kel_brg='".$this->get_var('kel_brg')."'";
      }
      if ($this->get_var('kode_gk') != '')
      {
        $addsql .= " AND aa.kode_gk=".intval($this->get_var('kode_gk'))."";
      }
      if ($this->get_var('tgl') != '')
      {
        $addsql .= " AND date(aa.trans_date)<='".$this->get_var('tgl')."'";
      }


      $sql = "SELECT aa.kode_gk, aa.gudang, aa.coaid, aa.kode_brg, aa.nama_brg, aa.kode_satuan, SUM(aa.stok_gl) AS stok_gl, SUM(aa.stok_daily) AS stok_daily
      FROM (
      SELECT aa.kode_gk, dd.otoritas_d AS gudang, aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, ROUND(SUM(aa.vol * bb.isikecil::NUMERIC), 4) AS stok_gl, 0 AS stok_daily
      FROM gl_transdetail aa
      INNER JOIN barang_satuan bb ON bb.kode_brg = aa.kode_brg AND bb.kode_satuan = aa.kode_satuan
      INNER JOIN mst_barang cc ON cc.kode_brg = aa.kode_brg
      INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
      INNER JOIN mst_otoritas_d dd ON dd.kode_otoritas_d = aa.kode_gk
      WHERE
          cc.is_aktif = 't' AND DATE(aa.trans_date) <= DATE(NOW()) $addsql
          AND DATE(aa.trans_date) <= DATE(NOW())
          AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
          AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
          AND aa.gttid IS NOT NULL
      GROUP BY aa.kode_gk, dd.otoritas_d, aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan

      UNION ALL

      SELECT aa.kode_gk, dd.otoritas_d AS gudang, aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan, 0 AS stok_gl, ROUND(SUM(aa.vol * bb.isikecil::NUMERIC), 4) AS stok_daily
      FROM inventory_daily aa
      INNER JOIN barang_satuan bb ON bb.kode_brg = aa.kode_brg AND bb.kode_satuan = aa.kode_satuan
      INNER JOIN mst_barang cc ON cc.kode_brg = aa.kode_brg
      INNER JOIN mst_kel_brg ee ON ee.kel_brg = cc.kel_brg AND ee.coa_inv = aa.coaid
      INNER JOIN mst_otoritas_d dd ON dd.kode_otoritas_d = aa.kode_gk
      WHERE 
          cc.is_aktif = 't' AND DATE(aa.trans_date) <= DATE(NOW()) $addsql
          AND DATE(aa.trans_date) <= DATE(NOW())
          AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL
          AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
          AND aa.gttid IS NOT NULL
      GROUP BY aa.kode_gk, dd.otoritas_d, aa.coaid, aa.kode_brg, cc.nama_brg, cc.kode_satuan
      ) aa
      GROUP BY aa.kode_gk, aa.gudang, aa.coaid, aa.kode_brg, aa.nama_brg, aa.kode_satuan
      HAVING (SUM(aa.stok_gl) - SUM(stok_daily)) <> 0
      ORDER BY aa.kode_brg";

      $rs = $base->dbquery($sql);

      $no = 0;
      $tbl = "<div class=\"general-container\">
              <table width=\"100%\" class=\"typ1 strp\"> 
              <div class='header'>".$title."</div>
              <thead>
              <tr><th>No</th><th>Kode Gudang</th><th>Gudang</th><th>Kode Brg</th><th>Brg</th><th>Satuan</th><th>Stock GL</th><th>Stock Daily</th></tr>
              </thead>
              <tbody>\n";
      while (!$rs->EOF)
      {
        $no++;
        $tbl .= "<tr><td>$no</td><td>{$rs->fields['kode_gk']}</td><td>{$rs->fields['gudang']}</td><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['kode_satuan']}</td><td>{$rs->fields['stok_gl']}</td><td>{$rs->fields['stok_daily']}</td><td>[Action]</td></tr>\n";
        $rs->moveNext();
      }
      $tbl .= "<tr><td>&nbsp;</td><td> </td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
                </tbody>
              </table>
              </div>\n";
      $tpl->Assign('ONE', $tbl);

    }
    elseif ($this->get_var('real') == '')
    {
      //$base->db->debug = true;
      $sql = "SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY kel_brg";
      $rs = $base->dbquery($sql);

      $sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d";
      $rs2 = $base->dbquery($sql);

      $frm = "<div class=\"general-container\">
        <form action='?' class='forms'>
        <header>".$title."</header>
        <input type='hidden' name='mod' value='migrasi_panel'>
        <input type='hidden' name='cmd' value='check_inventory_daily'>
        <input type='hidden' name='view' value='y'>

        <div class=\"padding-10 form-bg\">
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\"> Kategori Barang  </label>
                ". $rs->getMenu2('kel_brg',$kel_brg,true,false,0, ' class="textbox"') ."
            </div>
        </fieldset>
        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\"> Gudang </label>
                ".  $rs2->getMenu2('kode_gk',$kode_gk,true,false,0, ' class="textbox"') ."
            </div>
        </fieldset>

        <fieldset class=\"thd\">
            <div>
                <label class=\"float-fix\"> Per tanggal </label>
                ".'<input class="float" style="width: 32%; text-align: center;" type="text" name="tgl" id="tgl" value="'.date('Y-m-d').'" readonly="" />
                <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl\', \'dd-mm-y\');"></span>'."
                <!--input type='text' id='tgl' name='tgl' value='".date('Y-m-d')."'> <img src=\"images/date_picker.gif\" width=\"16\" align=\"top\" onclick=\"return showCalendar('tgl', 'y-mm-dd')\"-->
            </div>
        </fieldset>
        <footer>
        <input type='submit' class=\"btn btn-primary\">
        </footer>
        </div>
        </form>
        ";
      $tpl->Assign('ONE', $frm);
    }

    $this->tpl = $tpl;
    return $tpl;

  }/*}}}*/

  function sub_check_after_golive ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign("ONE","<h1>Proses Check Setelah Go Live</h1>");
    $tpl->parseConcat();

    //setup periode check
    $hari_kasir = intval($this->get_var('hari_kasir',2));
    $hari_jurnal = intval($this->get_var('hari_jurnal',30));
    $hari_bill_no_jurnal = intval($this->get_var('hari_bill_no_jurnal',20));
    $hari_bill_notmatch = intval($this->get_var('hari_bill_notmatch',20));
    $tpl->Assign("ONE","
    <form action='?mod=migrasi_panel&cmd=check_after_golive' method='post'>
    <input type=\"button\" value='Show settingan' onClick='MWJ_findObj(\"settingan\").style.display=\"\";'>
    <p id=\"settingan\" style=\"display:none\">
    <table>
    <tr><td>1. Check Setoran Kasir: lama (hari) sebelum :</td><td><input type='text' name='hari_kasir' value='$hari_kasir'></td></tr>
    <tr><td>2. Check Jurnal Manual: lama (hari) sebelum :</td><td><input type='text' name='hari_jurnal' value='$hari_jurnal'> </td></tr>
    <tr><td>3. Check Bill tidak ada jurnal: lama (hari) sebelum :</td><td><input type='text' name='hari_bill_no_jurnal' value='$hari_bill_no_jurnal'> </td></tr>
    <tr><td>4. Check Bill tidak sama dengan detail bill row: lama (hari) sebelum :</td><td><input type='text' name='hari_bill_notmatch' value='$hari_bill_notmatch'> </td></tr>
    </form>
    </table>
    <input type=\"submit\" value='restart QC'>
    </p>
    <br><br>
        \n");
    $tpl->parseConcat();

    $img_yes = 'images/mark4.gif';
    $img_no = 'images/mark1.gif';
    $img_ask = 'images/question.png';

    //=====check cetoran kasir
    $img = $img_yes; $txt = '';
    $sql = "SELECT DATE(NOW())-DATE(a.trans_date) AS hari,DATE(a.trans_date) AS tgl
      ,a.reff_id,a.gltid,get_name(a.create_id) as nama_user
      ,a.is_posted,TO_CHAR(a.create_time,'DD-MM-YYYY') AS create_time,
      b.debet as total,a.reff_name,a.recurring_note 
        FROM gl_trans a LEFT JOIN gl_transdetail b ON (a.gltid=b.gltid AND b.reff_code='KASIR_SETOR') 
        WHERE  a.other_code='SETORAN_KASIR' AND a.gttid=67
        ORDER BY a.trans_date DESC
        limit 1";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $img = $img_no;
    }
    elseif ($rs->fields['hari'] > $hari_kasir)
    {
      $img = $img_no;
      $txt = "<font color='green'>transaksi terakhir {$rs->fields['hari']} hari yang lalu !</font><br><br>\n";
    }
    else
    {
      $img = $img_yes; $txt = '';
    }
    $txt = "(<img src='$img'>) 1. Check transaksi Setoran Kasir sudah dilakukan sejak $hari_kasir hari lalu <br>\n$txt";
    $tpl->Assign("ONE",$txt);
    $tpl->parseConcat();

    //======chcek ada jurnal manual dalam 30 hr
    $img = $img_yes; $txt = '';
    $sql = "SELECT gltid FROM gl_trans 
            WHERE gttid=1 AND DATE(trans_date)>=DATE(now())-'$hari_jurnal days'::interval
            LIMIT 1";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $img = $img_no;
    }
    $txt = "(<img src='$img'>) 2. Check Jurnal Manual sudah dilakukan sejak $hari_jurnal hari lalu <br>\n$txt";
    $tpl->Assign("ONE",$txt);
    $tpl->parseConcat();

    //====check bill_patient_row yg tidak ada jurnalnya
    $img = $img_yes; $txt = '';
    $sql = "select c.no_reg,b.description
        from bill_patient_row b
        JOIN regpatient c ON (b.regpid=c.regpid)
        LEFT JOIN gl_trans a ON (a.reff_id=b.bprid and a.gttid=3)
        WHERE DATE(b.input_date) >= DATE(NOW())-'$hari_bill_no_jurnal days'::interval
        AND a.gltid IS NULL AND b.amount+b.potongan+b.discount <> 0
        LIMIT 5";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      while (!$rs->EOF)
      {
        $txt .= "noreg: {$rs->fields['no_reg']} , {$rs->fields['description']}<br>\n";
        $rs->moveNext();
      }
    }
    $txt = "(<img src='$img'>) 3. Check billing yang tidak ada jurnalnya sejak $hari_bill_no_jurnal hari lalu <br>\n$txt";
    $tpl->Assign("ONE",$txt);
    $tpl->parseConcat();


    //====check selisih bill_patient dan bill_patient_row
    $img = $img_yes; $txt = '';
    $sql = "SELECT d.no_reg, SUM(b.amount + COALESCE(b.potongan, 0)) - (c.total_amount + c.total_discount) AS beda
            FROM bill_patient_row b
            JOIN bill_patient c ON c.bpid = b.bpid
            JOIN regpatient d ON d.regpid = b.regpid
            WHERE DATE(c.bill_date) >= DATE(NOW()) - '$hari_bill_notmatch days'::INTERVAL
            GROUP BY b.bpid, c.total_amount, c.total_discount, d.no_reg
            HAVING SUM(b.amount + COALESCE(b.potongan, 0)) <> (c.total_amount + c.total_discount)
            LIMIT 20";
    $rs = $base->dbQuery($sql);

    if (!$rs->EOF)
    {
      $img = $img_no;
      while (!$rs->EOF)
      {
        $txt .= "noreg: {$rs->fields['no_reg']} , selisih: ".$this->format_money($base,$rs->fields['beda'])."<br>\n";
        $rs->moveNext();
      }
    }
    $txt = "(<img src='$img'>) 4. Check Bill yang tidak sama dengan detail bill sejak $hari_bill_notmatch hari lalu <br>\n$txt";
    $tpl->Assign("ONE",$txt);
    $tpl->parseConcat();

    //11. check backup
    $img = $img_ask; $txt = '';
    $dircheck = "/home/terakorp/backup/";
    $txt = exec("/bin/ls -1st $dircheck|head -n 2|tail -n 1|cut -d ' ' -f2");
    if ($txt == '')
    {
      $img = $img_no;
      $txt = "<font color=green> &nbsp; &gt;&gt; Belum ada direktory $dircheck atau file tidak ada!! </font><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 5. File terakhir di /home/terakorp/backup: Check crontab backup sudah bekerja dan lihat tanggal filenya <br>\n$txt<br>\n");
    $tpl->parseConcat();


    //df
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("df -h",$out);
    $txt = "<table border=1><tr><td><pre>". str_replace('    ',"\t",implode('<br>',$out)) . "</pre></td></tr></table>\n";
    $tpl->Assign("ONE","(<img src='$img'>) 6. Check space hardisk, harusnya ga ada yg diatas 90% <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //uptime
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("uptime");
    $tpl->Assign("ONE","(<img src='$img'>) 7. Check uptime server <br>\n$txt<br><br>\n");
    $tpl->parseConcat();

    //date
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("date");
    $txt2 = $base->dbGetOne("SELECT NOW()");
    $txt = "<table border=1><tr><td>waktu server apache</td><td>$txt</td></tr><tr><td>waktu server postgresql</td><td>$txt2</td></tr></table>";
    $tpl->Assign("ONE","(<img src='$img'>) 8. Check date server: <br>\n$txt<br><br>\n");
    $tpl->parseConcat();

    //stok minusA
    $img = $img_ask; $txt = "<table border=1><th><td>Nama Barang</td><td>Kode</td><td>Gudang</td></th>\n";
    $kel = array('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI');
    $txt2 = '';
    //$base->db->debug = true;

    foreach ($kel as $k=>$v)
    {
      $txt2 .= "$v,";
      $sql = "  SELECT aa.nama_brg, aa.kode_brg,aa.otoritas_d,aa.kode_otoritas_d FROM (
                  SELECT a.kode_brg, cc.nama_brg, zz.otoritas_d,zz.kode_otoritas_d,
                  round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
                  FROM gl_transdetail a 
                  INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                  INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                  INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
                  INNER JOIN mst_otoritas_d zz ON (a.kode_gk=zz.kode_otoritas_d AND (zz.kode_otoritas_d=1 OR zz.is_apotek='1'))
                  WHERE cc.kel_brg='$v' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                  GROUP BY (a.kode_brg), cc.nama_brg, a.reff_date,zz.kode_otoritas_d,zz.otoritas_d
                  HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
            WHERE aa.volume_sisa<0 GROUP BY aa.nama_brg, aa.kode_brg,aa.kode_otoritas_d,aa.otoritas_d ORDER BY aa.nama_brg";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['kode_otoritas_d']} : {$rs->fields['otoritas_d']}</td><td></td>\n";
        $rs->moveNext();
      }
    }
    $txt .= "</table>\n";

    $tpl->Assign("ONE","(<img src='$img'>) 9. Check stok minus ($txt2) di gudang utama dan apotek: <br>\n$txt<br>\n");
    $tpl->parseConcat();


    //========================================TB===================================
    $img = $img_ask; $txt = '';
    $totcre = $totdeb = 0;
    loadclass('modules.accounting_report');
    $app = new accounting_report($base,'_dummy');
    $ryear = date('Y');
    $rmonth = date('m');
    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE 
      DATE('$ryear-$rmonth-1') BETWEEN 
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);
    if (!$rs->EOF)
    {

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql
    if ($tbtype == '')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";
    }
    elseif ($tbtype == 'group')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";

    }
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
    }
    $i = 0;
    $totdeb = $totcre = $totdebg = $totcreg = $bbg = $ebg = 0;
    $old_coagroup = '';
    while (!$rs->EOF)
    {
      //print subtotal
      $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
      if (($i > 0) && ($old_coagroup <> $coagroup))
      {
        //get coadetail
        $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000'";
        $rsd = $base->dbquery($sql);
        $coacode = $rsd->fields['coacode'];
        $coaname = $rsd->fields['coaname'];
        if ($rsd->EOF)
        {
          $coacode = $old_coagroup.'000';
          $coaname = '';
        }
        /* ebg, bbg sudah di jml sesuai default_debetnya ...*/

        $old_coagroup = $coagroup;
        $totdebg = $totcreg = $bbg = $ebg = 0;
      }
      elseif ($old_coagroup=='')
      {
        $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
        $old_coagroup = $coagroup;
      }

      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $app->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
        $totdeb += $deb;
        $totcre += $cre;
      }

      $totdebg += $deb;
      $totcreg += $cre;
      if (($rs->fields['default_debet'] == 'f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
      {
        $bbg += (-1 * $bb);
        $ebg += (-1 * $eb);
      }
      else//default debet
      {
        $bbg += $bb;
        $ebg += $eb;
      }
/*
        //luki: harusnya minus
        if ($rs->fields['default_account']=='RETAINEDEARNING_ACCT')
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
*/
      $i++;
      if ($tbtype == '')
      {
        /* lihat dulu nilai normalnya ...*/
        if (($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
      }
      $rs->moveNext();
    }

    /**
    //SUBTOTAL
    $tpl->assignDynamic('row', array(
        'VNO'   => '',
        'VCOA'  => '',
        'VDESC' => '<b>S U B T O T A L</b>',
        'SNORM' => '',
        'BBAL'  => '',
        'EB'    => '',
        'KRE'   => $this->format_money($base,$totcre,false,2),
        'DEB'   => $this->format_money($base,$totdeb,false,2),
    ));
    $tpl->parseConcatDynamic('row');
    **/

    } //ada gl_period

    if (abs(round($totdeb-$totcre)) > 50)
    {
      $img = $img_no;
    }
    elseif (abs(round($totdeb-$totcre)) == 0)
    {
      $img = $img_yes;
    }

    $txt = "<table border=1><tr><td>Debet</td><td>". $this->format_money($base,$totdeb,false,2)."</td></tr><td>Credit</td><td>".$this->format_money($base,$totcre,false,2)."</td></tr>
      <tr><td>perbedaan</td><td>" .  $this->format_money($base,round($totdeb-$totcre),false,2)."</td></tr></table>";
    $tpl->Assign("ONE","(<img src='$img'>) 10. Check TB balance Tahun $ryear Bulan $rmonth  <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //11. check backup
    $img = $img_ask; $txt = '';
    $dircheck = "/home/terakorp/backup/";
    $txt = exec("/bin/ls -1st $dircheck|head -n 2|tail -n 1|cut -d ' ' -f2");
    if ($txt == '') 
    {
      $img = $img_no;
      $txt = "<font color=green> &nbsp; &gt;&gt; Belum ada direktory $dircheck atau file tidak ada!! </font><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 11. File terakhir di /home/terakorp/backup: Check crontab backup sudah bekerja dan lihat tanggal filenya <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //--------------------SETUP SATUAN
    $img = $img_yes; $txt = '';
    $sql = "SELECT a.isikecil,a.kode_brg ,b.nama_brg,COUNT(a.kode_brg) AS jml,MAX(a.kode_satuan) AS kode_satuan_maks, MIN(a.kode_satuan) AS kode_satuan_mins
      FROM barang_satuan a, mst_barang b
      WHERE a.is_aktif='t' AND a.kode_brg=b.kode_brg AND b.is_aktif='t'
      GROUP BY a.kode_brg,b.nama_brg,a.isikecil
      HAVING COUNT(a.kode_brg)>1";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $txt .= "<tr><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['jml']}</td><td>{$rs->fields['isikecil']}</td><td>{$rs->fields['kode_satuan_maks']}</td><td>{$rs->fields['kode_satuan_mins']}</td></tr>\n";
      $rs->moveNext();
    }
    if ($txt != '')
    {
      $img = $img_no;
      $txt = "<table border=1><tr><td>Kode</td><td>Nama</td><td>Jumlah Yg Sama</td><td>isikecil</td><td>Satuan</td><td>Satuan</td></tr>\n$txt\n</table>\n";
    }

    $tpl->Assign("ONE","(<img src='$img'>) 12. Check Satuan berbeda, kode_brang sama, tetapi nilai isikecil nya sama (dobel satuan) <br>\n$txt");
    $tpl->parseConcat();


    $this->tpl = $tpl;
    return $tpl;
  }/*}}}*/
  
  function sub_check_teramedik31 ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign("ONE","<h1>Proses Check System Setup Teramedikv3.X</h1>");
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

      $txt .= "<table border=1>\n";
      $txt .= "<tr><td>coaid</td><td>coacode</td><td>coaname</td></tr>\n";
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>".$rs->fields['coaid']."</td><td>".$rs->fields['coacode']."</td><td>".$rs->fields['coaname']."</td></tr>\n";
        $rs->movenext();
      }
      $txt .= "</table>\n";

    }
    $tpl->Assign("ONE","(<img src='$img'>) 1. Check COA Asset, default_pos harus debet kecuali COA akumulasi penyusutan <br>\n$txt <br>");
    $tpl->parseConcat();

    //check COA hutang
    $img = $img_yes; $txt = '';
    $sql = "select * from gl_coa WHERE coatid IN (2,3) AND default_debet=true";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";

      $txt .= "<table border=1>\n";
      $txt .= "<tr><td>coaid</td><td>coacode</td><td>coaname</td></tr>\n";
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>".$rs->fields['coaid']."</td><td>".$rs->fields['coacode']."</td><td>".$rs->fields['coaname']."</td></tr>\n";
        $rs->movenext();
      }
      $txt .= "</table>\n";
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

      $txt .= "<table border=1>\n";
      $txt .= "<tr><td>coaid</td><td>coacode</td><td>coaname</td></tr>\n";
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>".$rs->fields['coaid']."</td><td>".$rs->fields['coacode']."</td><td>".$rs->fields['coaname']."</td></tr>\n";
        $rs->movenext();
      }
      $txt .= "</table>\n";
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

      $txt .= "<table border=1>\n";
      $txt .= "<tr><td>gdcid</td><td>default_account</td><td>description</td></tr>\n";
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>".$rs->fields['gdcid']."</td><td>".$rs->fields['default_account']."</td><td>".$rs->fields['description']."</td></tr>\n";
        $rs->movenext();
      }
      $txt .= "</table>\n";

    }
    $tpl->Assign("ONE","(<img src='$img'>) 4. Check default COA yg mandatory <br>\n$txt");
    $tpl->parseConcat();

    //check department COA
    $img = $img_yes; $txt = '';
    $sql = "
      select e.did, e.dept_code, e.name_short, b.coacode,b.coaname, c.coacode AS coacode_cost, c.coaname AS coaname_cost, d.coacode AS coacode_prov, d.coaname AS coaname_prov,d.coatid
      from department_coa a
      LEFT JOIN gl_coa b ON( a.coaid=b.coaid)
      LEFT JOIN gl_coa c ON( a.coaid_cost=c.coaid)
      LEFT JOIN gl_coa d ON( a.coaid_provision=d.coaid)
      LEFT JOIN department e ON a.did = e.did
      WHERE (COALESCE(b.coatid,4)<4 OR COALESCE(c.coatid,4)<4 OR COALESCE(d.coatid,2)<>2)
      GROUP BY e.did, e.dept_code, e.name_short, b.coacode,b.coaname, c.coacode , c.coaname , d.coacode , d.coaname ,d.coatid      
      ";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $img = $img_no;
      $txt = "<pre>$sql</pre><br>\n";

      $txt .= "<table border=1>\n";
      $txt .= "<tr><td>did</td><td>dept_code</td><td>name_short</td></tr>\n";
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>".$rs->fields['did']."</td><td>".$rs->fields['dept_code']."</td><td>".$rs->fields['name_short']."</td></tr>\n";
        $rs->movenext();
      }
      $txt .= "</table>\n";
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

    //11. check backup
    $img = $img_ask; $txt = '';
    $dircheck = "/home/terakorp/backup/";
    $txt = exec("/bin/ls -1st $dircheck|head -n 2|tail -n 1|cut -d ' ' -f2");
    if ($txt == '') 
    {
      $img = $img_no;
      $txt = "<font color=green> &nbsp; &gt;&gt; Belum ada direktory $dircheck atau file tidak ada!! </font><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 11. File terakhir di /home/terakorp/backup: Check crontab backup sudah bekerja dan lihat tanggal filenya <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //12. check APT
    $img = $img_yes; $txt = '';
    $filecheck = "/etc/apt/apt.conf.d/10periodic";
    $txt = exec("grep 'APT::Periodic::Update-Package-Lists \"1\"' /etc/apt/apt.conf.d/10periodic",$out,$ret);
    if (($txt != '') && ($ret == 0))
    {
      $img = $img_no;
      $txt = "<font color=green> &nbsp; &gt;&gt; Harusnya salahsatu isinya adalah APT::Periodic::Update-Package-Lists \"0\"; </font><br>\n";
    }
    $tpl->Assign("ONE","(<img src='$img'>) 12. Check konfigurasi APT: $filecheck <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //df
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("df -h",$out);
    $txt = "<table border=1><tr><td><pre>". str_replace('    ',"\t",implode('<br>',$out)) . "</pre></td></tr></table>\n";
    $tpl->Assign("ONE","(<img src='$img'>) 13. Check space hardisk, harusnya ga ada yg diatas 90% <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //uptime
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("uptime");
    $tpl->Assign("ONE","(<img src='$img'>) 14. Check uptime server <br>\n$txt<br><br>\n");
    $tpl->parseConcat();

    //date
    $img = $img_ask; $txt = '';unset($out);
    $txt = exec("date");
    $txt2 = $base->dbGetOne("SELECT NOW()");
    $txt = "<table border=1><tr><td>waktu server apache</td><td>$txt</td></tr><tr><td>waktu server postgresql</td><td>$txt2</td></tr></table>";
    $tpl->Assign("ONE","(<img src='$img'>) 15. Check date server: <br>\n$txt<br><br>\n");
    $tpl->parseConcat();

    //stok minusA
    $img = $img_ask; $txt = "<table border=1><th><td>Nama Barang</td><td>Kode</td><td>Gudang</td></th>\n";
    $kel = array('OBAT', 'ALKES', 'ALKES KONSINYASI', 'OBAT KONSINYASI');
    $txt2 = '';

    foreach ($kel as $k=>$v)
    {
      $txt2 .= "$v,";
      $sql = "  SELECT aa.nama_brg, aa.kode_brg,aa.otoritas_d,aa.kode_otoritas_d FROM (
                  SELECT a.kode_brg, cc.nama_brg, zz.otoritas_d,zz.kode_otoritas_d,
                  round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
                  FROM gl_transdetail a 
                  INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                  INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                  INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
                  INNER JOIN mst_otoritas_d zz ON (a.kode_gk=zz.kode_otoritas_d AND (zz.kode_otoritas_d=1 OR zz.is_apotek='1'))
                  WHERE cc.kel_brg='$v' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                  GROUP BY (a.kode_brg), cc.nama_brg, a.reff_date,zz.kode_otoritas_d,zz.otoritas_d
                  HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
            WHERE aa.volume_sisa<0 GROUP BY aa.nama_brg, aa.kode_brg,aa.kode_otoritas_d,aa.otoritas_d ORDER BY aa.nama_brg";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $txt .= "<tr><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['kode_otoritas_d']} : {$rs->fields['otoritas_d']}</td><td></td>\n";
        $rs->moveNext();
      }
    }
    $txt .= "</table>\n";

    $tpl->Assign("ONE","(<img src='$img'>) 16. Check stok minus ($txt2) di gudang utama dan apotek: <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //========================================TB===================================
    $img = $img_ask; $txt = '';
    $totcre = $totdeb = 0;
    loadclass('modules.accounting_report');
    $app = new accounting_report($base,'_dummy');
    $ryear = date('Y');
    $rmonth = date('m');
    $sql = "
    SELECT a.*, DATE_PART('month',a.gpbegin) AS month_begin
    FROM gl_period a
    WHERE 
      DATE('$ryear-$rmonth-1') BETWEEN 
      a.gpbegin AND a.gpend
    ORDER BY a.gpbegin DESC
      ";
    $rs = $base->dbQuery($sql);
    if (!$rs->EOF)
    {

    $mymonth = intval($rmonth) - intval($rs->fields['month_begin']) + 1;
    if ($mymonth < 1)
    {
      $mymonth = 12 - intval($rs->fields['month_begin']) + intval($rmonth);
    }
    $curgpid = $rs->fields['gpid'];
    //real sql
    if ($tbtype == '')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";
    }
    elseif ($tbtype == 'group')
    {
      $sql = "
    SELECT a.*,
      b.coatid,b.coacode,b.coaname,b.default_debet, b.period_reset,b.default_account
    FROM gl_summary a, gl_coa b, gl_period c
    WHERE a.coaid=b.coaid AND a.gpid=c.gpid AND 
      c.gpend=(
        SELECT MAX(d.gpend) 
        FROM gl_summary e,gl_period d 
        WHERE e.gpid=d.gpid AND e.coaid=a.coaid AND d.gpend<=DATE('{$rs->fields['gpend']}')) 
    ORDER BY b.coacode";

    }
    $rs = $base->dbQuery($sql);
    if ($rs->EOF)
    {
    }
    $i = 0;
    $totdeb = $totcre = $totdebg = $totcreg = $bbg = $ebg = 0;
    $old_coagroup = '';
    while (!$rs->EOF)
    {
      //print subtotal
      $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
      if (($i > 0) && ($old_coagroup <> $coagroup))
      {
        //get coadetail
        $sql = "SELECT coacode,coaname FROM gl_coa WHERE coacode='{$old_coagroup}000'";
        $rsd = $base->dbquery($sql);
        $coacode = $rsd->fields['coacode'];
        $coaname = $rsd->fields['coaname'];
        if ($rsd->EOF)
        {
          $coacode = $old_coagroup.'000';
          $coaname = '';
        }
        /* ebg, bbg sudah di jml sesuai default_debetnya ...*/

        $old_coagroup = $coagroup;
        $totdebg = $totcreg = $bbg = $ebg = 0;
      }
      elseif ($old_coagroup=='')
      {
        $coagroup = substr($rs->fields['coacode'],0,$num_digit_group);
        $old_coagroup = $coagroup;
      }

      //print_r($rs->fields);echo "<br>\r\n";
      $bb = $app->calc_opening_bal($base,$mymonth,$rs,$curgpid);
      if ($curgpid != $rs->fields['gpid']) //prev acc.period values ...
      {
        if ($rs->fields['period_reset'] == 'f')
        {
          $eb = $bb;
        }
        else
        {
          $eb = 0; // P/L account is resetted on new period
          $bb = 0; // P/L account is resetted on new period
          $rs->moveNext();continue;
        }
        $cre = 0;
        $deb = 0;
      }
      else
      {
        $eb = $bb + $rs->fields['amount'.$mymonth];
        //echo "$eb = $bb + ".$rs->fields['amount'.$mymonth]." month: $mymonth<br>\r\n";
        $cre = $rs->fields['amount'.$mymonth.'_credit'];
        $deb = $rs->fields['amount'.$mymonth.'_debet'];
        $totdeb += $deb;
        $totcre += $cre;
      }

      $totdebg += $deb;
      $totcreg += $cre;
      if (($rs->fields['default_debet'] == 'f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
      {
        $bbg += (-1 * $bb);
        $ebg += (-1 * $eb);
      }
      else//default debet
      {
        $bbg += $bb;
        $ebg += $eb;
      }
/*
        //luki: harusnya minus
        if ($rs->fields['default_account']=='RETAINEDEARNING_ACCT')
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
*/
      $i++;
      if ($tbtype == '')
      {
        /* lihat dulu nilai normalnya ...*/
        if (($rs->fields['default_debet']=='f') && ($rs->fields['default_account']!='RETAINEDEARNING_ACCT'))
        {
          $bb = $bb * -1;
          $eb = $eb * -1;
        }
      }
      $rs->moveNext();
    }

    /**
    //SUBTOTAL
    $tpl->assignDynamic('row', array(
        'VNO'   => '',
        'VCOA'  => '',
        'VDESC' => '<b>S U B T O T A L</b>',
        'SNORM' => '',
        'BBAL'  => '',
        'EB'    => '',
        'KRE'   => $this->format_money($base,$totcre,false,2),
        'DEB'   => $this->format_money($base,$totdeb,false,2),
    ));
    $tpl->parseConcatDynamic('row');
    **/

    } //ada gl_period

    if (abs(round($totdeb-$totcre)) > 50)
    {
      $img = $img_no;
    }
    elseif (abs(round($totdeb-$totcre)) == 0)
    {
      $img = $img_yes;
    }

    $txt = "<table border=1><tr><td>Debet</td><td>". $this->format_money($base,$totdeb,false,2)."</td></tr><td>Credit</td><td>".$this->format_money($base,$totcre,false,2)."</td></tr>
      <tr><td>perbedaan</td><td>" .  $this->format_money($base,round($totdeb-$totcre),false,2)."</td></tr></table>";
    $tpl->Assign("ONE","(<img src='$img'>) 17. Check TB balance Tahun $ryear Bulan $rmonth  <br>\n$txt<br>\n");
    $tpl->parseConcat();

    //--------------------SETUP SATUAN
    $img = $img_yes; $txt = '';
    $sql = "SELECT a.isikecil,a.kode_brg ,b.nama_brg,COUNT(a.kode_brg) AS jml,MAX(a.kode_satuan) AS kode_satuan_maks, MIN(a.kode_satuan) AS kode_satuan_mins
      FROM barang_satuan a, mst_barang b
      WHERE a.is_aktif='t' AND a.kode_brg=b.kode_brg AND b.is_aktif='t'
      GROUP BY a.kode_brg,b.nama_brg,a.isikecil
      HAVING COUNT(a.kode_brg)>1";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $txt .= "<tr><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['jml']}</td><td>{$rs->fields['isikecil']}</td><td>{$rs->fields['kode_satuan_maks']}</td><td>{$rs->fields['kode_satuan_mins']}</td></tr>\n";
      $rs->moveNext();
    }
    if ($txt != '')
    {
      $img = $img_no;
      $txt = "<table border=1><tr><td>Kode</td><td>Nama</td><td>Jumlah Yg Sama</td><td>isikecil</td><td>Satuan</td><td>Satuan</td></tr>\n$txt\n</table>\n";
    }

    $tpl->Assign("ONE","(<img src='$img'>) 18. Check Satuan berbeda, kode_brang sama, tetapi nilai isikecil nya sama (dobel satuan) <br>\n$txt");
    $tpl->parseConcat();


    $this->tpl = $tpl;
  }/*}}}*//*==================== BEGIN FIX TOOLS ==============*/

  function sub_edit_billing ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $noreg = $this->get_var('noreg');
    $tgl1 = $this->get_var('tgl1');
    $bphid = $this->get_var('bphid');

    if (($this->get_var('real') != 'edit') && ($this->get_var('real') != 'act_edit'))
    {
      $sql = "SELECT hdrname,bphid FROM bill_patient_header ORDER BY no_urut";
      $rs = $base->dbquery($sql);
      $sel = $rs->getMenu2('bphid', $this->get_var('bphid'),true);
      $s = '
<script language="JavaScript">
var count = 0;
function plwait()
{
//var obj1;
  obj1 = document.getElementById(\'frm\');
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
<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>
<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=edit_billing&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="forms">
<header>Edit Share Dokter / RS di Billing</header>
  <table width="100%" class="typ1 strp">
    <tr> 
      <td class="label" width="30%"> NO. REG (Nomor registrasi , wajib diisi)</td>
      <td><input type="text" name="noreg" value="'.$noreg.'" size="8" id="noreg" style="width: 150px;" />
              <input type="button" value="..." id="item1" class="btn btn-primary" onClick="NewWindow(\'?mod=kasir_pembayaran&{SID}\',\'detail_stok\',\'800\',\'600\',\'yes\');" />
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Tanggal Bill (kosongkan untuk semua)
      </td>
      <td>
      <!--input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="'.$tgl1.'" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" /-->
                <input class="float" style="width: 150px; text-align: center;" type="text" name="tgl1" id="tgl1" value="'.$tgl1.'" readonly="" />
                <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\');"></span>
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Tipe Billing
      </td>
      <td>
      '.$sel.'
      </td>
    </tr>

<!--
    <tr> 
      <td class="label" width="30%">Tipe Eksekusi
      </td>
      <td>
      <select name="tipe"><option value="echo">Echo SQL saja, tanpa eksekusi</option><option value="exec">Langsung Eksekusi</option> </select>
      </td>
    </tr>
-->

  </table>
  <footer>
  <input type="button" name="Button" value="search"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
  Proses ini akan melakukan edit dan update nilai Billing tertentu selain bphid 16 (Obat) dan 40 (Pemakaian Obat Ruangan).<br>
Harap berhati-hati karena proses ini bisa mengubah seluruh nilai sharing sehingga nilai amount bisa berubah, efeknya nilai total bill bisa beda dengan nilai bill_patient.<br>
<font color=blue>Bila bill sudah di create dan kita akan merubah nilai amountnya maka kita harus mengubah pada row bill yang lain sehingga nilainya bisa saling merevisi dan membuat nilai total bill tetap sama </font><br>
Proses ini akan otomatis melakukan jurnal balik, oleh karena itu harus di buka periode accountingnya.
</div>

<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>

<script type="text/javascript">
    
    function addBrg(kode, item)
    {
      var o = GetObjectByName("brg");
      o.value = kode;
    }
</script>

      ';

      //
      if ($noreg != '')
      {
        //$base->db->debug = true;
        $addsql = '';
        if ($tgl1 != '') $addsql .= " AND DATE(input_date)='$tgl1'";
        if ($bphid != '') $addsql .= " AND a.bphid=$bphid";
        $sql = "SELECT to_char(input_date,'YYYY-MM-DD HH24:MI') AS tanggal,hdrname,a.title,description,d.name_real AS dokter
          ,to_char(real_amount,'999G999G999G999') AS real_amount
          ,to_char(amount,'999G999G999G999') AS amount,
          to_char(cost_dr,'999G999G999G999') AS cost_dr, to_char(sales_rs,'999G999G999G999') AS sales_rs, to_char(discount,'999G999G999G999') AS discount, to_char(potongan ,'999G999G999G999') AS potongan
          ,'<a href=\"?mod=migrasi_panel&cmd=edit_billing&real=edit&bprid='||bprid||'\" target=\"_new\">[edit]</a>'::text AS mycmd
          FROM bill_patient_row a LEFT JOIN person d ON (a.doctor_id=d.pid), regpatient b, bill_patient_header c 
          WHERE a.bphid=c.bphid AND a.regpid=b.regpid AND b.no_reg='$noreg' 
          $addsql AND a.bphid NOT IN (16, 40)
          ORDER BY input_date";
        $rs = $base->dbquery($sql);
        //$s .= "<table border=1>\n";
          //$s .= "<tr><td>{$rs->fields['input_date']}</td><td>{$rs->fields['title']}</td><td>{$rs->fields['amount']}</td><td>< a href='?mod=migrasi_panel&cmd=edit_bill_row&bprid={$rs->fields['bprid']}'>[edit]</a></td></tr>\n";

        require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
        $s .= "\n<div class='general-container'>\n";
        $s .= str_replace("<TABLE", "<table class='typ1 strp'",rs2html($rs,false,false,false,false));
            //$s .= "</table>";
      }
    }
    elseif ($this->get_var('real') == 'edit')
    {
      $bprid = intval($this->get_var('bprid'));
        $sql = "SELECT to_char(input_date,'YYYY-MM-DD HH24:MI') AS tanggal,
          '['||e.pid||'] ' || e.name_real AS nama_pasien,
          b.no_reg AS NoREG,
          hdrname,a.title,description,d.name_real AS dokter
          ,to_char(real_amount,'999G999G999G999') AS real_amount
          ,to_char(amount,'999G999G999G999') AS amount,
          --amount,
          to_char(cost_dr,'999G999G999G999') AS cost_dr, 
          to_char(sales_rs,'999G999G999G999') AS sales_rs, 
          to_char(discount,'999G999G999G999') AS discount, 
          to_char(potongan ,'999G999G999G999') AS potongan,
          to_char(cost_jp,'999G999G999G999') AS cost_jp, 
          to_char(cost_other,'999G999G999G999') AS cost_other
          FROM bill_patient_row a LEFT JOIN person d ON (a.doctor_id=d.pid), regpatient b, bill_patient_header c , person e
          WHERE a.bphid=c.bphid AND a.regpid=b.regpid AND a.bprid=$bprid AND b.pid=e.pid
          ";
        $rs = $base->dbquery($sql);
        require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
        $s = "\n<div class='general-container'>\n";
        $s .= str_replace("<TABLE", "<table class='typ1 strp'",rs2html($rs,false,false,false,false));
        //yg nominalnya ga di format hehe males
        $sql = "SELECT to_char(input_date,'YYYY-MM-DD HH24:MI') AS tanggal,hdrname,a.title,description,d.name_real AS dokter
          ,real_amount, amount, cost_dr, sales_rs, discount, potongan,b.no_reg,a.cost_jp, a.cost_other
          FROM bill_patient_row a LEFT JOIN person d ON (a.doctor_id=d.pid), regpatient b, bill_patient_header c 
          WHERE a.bphid=c.bphid AND a.regpid=b.regpid AND a.bprid=$bprid
          ";
        $rs = $base->dbquery($sql);


      $s .= '

<script language="JavaScript">
var count = 0;
function plwait()
{
  var orig;
  orig = '.($rs->fields['amount'] + $rs->fields['potongan']).';
  obj4 = document.getElementById(\'frm\');
  obj2 = document.getElementById(\'cost_dr\');
  obj3 = document.getElementById(\'sales_rs\');
  /**
  if ((parseInt(obj3.value) +  parseInt(obj2.value)) != parseInt(orig))
  {
    alert("Nilai Penjumlahan tidak sesuai");
  }
  else
  {
    if (confirm("Update Nilai billing ?"))
      obj4.submit();
    else
      alert("Cancelled");
  }
  **/

    if (confirm("Update Nilai billing ?"))
      obj4.submit();
    else
      alert("Cancelled");


}

function updateval(val)
{
  var orig;
  orig = '.($rs->fields['amount'] + $rs->fields['potongan']).';
  obj1 = document.getElementById(\'subtot\');
  obj2 = document.getElementById(\'cost_dr\');
  obj3 = document.getElementById(\'sales_rs\');
  /**
  if (val == \'sales_rs\')
  {
    if ((parseInt(orig) - parseInt(obj3.value)) < 0)
    {
      alert("Nilai tidak boleh minus");
      obj3.value = parseInt(orig) - parseInt(obj2.value);
      return false;
    }
    obj2.value = parseInt(orig) - parseInt(obj3.value);
  }
  else
  {
    if ((parseInt(orig) - parseInt(obj2.value)) < 0)
    {
      obj2.value = parseInt(orig) - parseInt(obj3.value);
      alert("Nilai tidak boleh minus");
      return false;
    }
    obj3.value = parseInt(orig) - parseInt(obj2.value);
  }
  **/
  
  if (val == \'sales_rs\')
  {
    if (parseInt(obj3.value) < 0)
    {
      alert("Nilai tidak boleh minus");
      obj3.value = parseInt(orig) - parseInt(obj2.value);
      if (parseInt(obj3.value) < 0) obj3.value = 0;
      return false;
    }
  }
  else if (val == \'cost_dr\')
  {
    if (parseInt(obj2.value) < 0)
    {
      alert("Nilai tidak boleh minus");
      obj2.value = parseInt(orig) - parseInt(obj2.value);
      if (parseInt(obj2.value) < 0) obj2.value = 0;
      return false;
    }

  }

  obj1.value = parseInt(obj2.value) + parseInt(obj3.value);
  return true;
}

</script>

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
RUMUS: amount + potongan = cost_dr + sales_rs <br>
Kolom lain tidak akan mempengaruhi.
</div>

<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=edit_billing&real=act_edit&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="forms">
<header>Edit Billing</header>
  <table width="100%" class="strp typ1">
    <tr> 
      <td class="label" width="30%"> Amount + Potongan, Rp.</td>
      <td><input type="hidden" name="bprid" id="bprid" value="'.$bprid.'">
      <input type="text" name="subtot" value="'.($rs->fields['amount'] + $rs->fields['potongan']).'" size="16" id="subtot" readonly="read-only"/> </td>
    </tr>

    <tr> 
      <td class="label" width="30%"> Sharing untuk Dokter (cost_dr) Rp.</td>
      <td><input type="text" name="cost_dr" value="'.$rs->fields['cost_dr'].'" size="16" id="cost_dr" onKeyUp="return updateval(\'cost_dr\');" /> </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Sharing untuk RS (sales_rs) Rp. </td>
      <td><input type="text" name="sales_rs" id="sales_rs" size="16" value="'.$rs->fields['sales_rs'].'" onKeyUp="return updateval(\'sales_rs\');" /> </td>
    </tr>

    <tr> 
      <td class="label" width="30%">field cost_jp Rp. </td>
      <td><input type="text" name="cost_jp" id="cost_jp" size="16" value="'.$rs->fields['cost_jp'].'" /> </td>
    </tr>
    <tr> 
      <td class="label" width="30%">field cost_other Rp. </td>
      <td><input type="text" name="cost_other" id="cost_other" size="16" value="'.$rs->fields['cost_other'].'" /> </td>
    </tr>


<!--    
    <tr> 
      <td class="label" width="30%">Tipe Billing
      </td>
      <td>
      '.$sel.'
      </td>
    </tr>
-->
    <tr> 
      <td class="label" width="30%">Tipe Eksekusi
      </td>
      <td>
      <select name="tipe"><option value="echo">Echo SQL saja, tanpa eksekusi</option><option value="exec">Langsung Eksekusi</option> </select>
      </td>
    </tr>

  </table>
  <footer>
  <input type="button" name="Button" value="Update"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
<div>
        ';
    }
    elseif ($this->get_var('real') == 'act_edit')
    {
      $subtot = $this->get_var('subtot',0);
      $cost_dr = $this->get_var('cost_dr',0);
      $sales_rs = $this->get_var('sales_rs',0);
      $cost_jp = $this->get_var('cost_jp',0);
      $cost_other = $this->get_var('cost_other',0);
      $bprid = intval($this->get_var('bprid'));
      $tipe = $this->get_var('tipe');

      $sql = "SELECT amount, cost_dr, sales_rs, potongan, cost_jp, cost_other, bpid,real_amount, modify_id, modify_time
          FROM bill_patient_row  
          WHERE bprid=$bprid
          ";
      $rs = $base->dbquery($sql);
      if ($rs->EOF) die("DATA ERROR: Data billing tidak ditemukan");

      /**
      if (($cost_dr + $sales_rs) <> ($rs->fields['amount'] + $rs->fields['potongan']))
      {
        die("INPUT ERROR: Cost_dr + Sales_rs harus sama dengan Amount + Potongan.");
      }
      **/
      $amount = $rs->fields['amount'] / ($rs->fields['amount'] + $rs->fields['potongan']) * ($cost_dr + $sales_rs);
      $potongan = $rs->fields['potongan'] / ($rs->fields['amount'] + $rs->fields['potongan']) * ($cost_dr + $sales_rs);
      if ($cost_dr < 0 || $sales_rs < 0) die("Nilai tidak boleh minus");

      $data = array();
      $data['cost_dr'] = $cost_dr;
      $data['sales_rs'] = $sales_rs;
      if (($rs->fields['amount '] != $amount) || ($rs->fields['potongan'] != $potongan))
      {
        $data['amount'] = $amount;
        $data['potongan'] = $potongan;
        $data['real_amount'] = $amount + $potongan;
      }
      $data['cost_jp'] = $cost_jp;
      $data['cost_other'] = $cost_other;
      $data['modify_id'] = $_SESSION['userdata']->pid;
      $data['modify_time'] = date('Y-m-d H:i:s');

      $sqlu = $base->db->getUpdateSQL($rs,$data);
      if ($tipe == 'exec')
      {
        $base->db->debug = true;
        $base->kcfg['soft_error'] = true;
        $err = 'ERROR.';
        if (intval($rs->fields['bpid']) <> 0)
        {
          $sqli = array();
          $sqli[] = "UPDATE bill_patient_row SET bpid = NULL WHERE bprid=$bprid";
          $sqli[] = $sqlu;
          $sqli[] = "UPDATE bill_patient_row SET bpid={$rs->fields['bpid']} WHERE bprid=$bprid";
          $ret = $base->array_trans_execute($sqli);
          if ($ret == '') $ok = true;
          else
          {
            $ret = false;
            $err = $ret;
          }
        }
        else
        {
          $ok = $base->dbquery($sqlu, $err);
        }
      }
      else
      {
        echo "ECHO SQL ONLY:<br>\n<b>$sqlu</b>";
        $ok = true;
      }
      if ($ok == FALSE)
      {
        $js = str_replace("\n","<br>",$err);
      }
      else
      {
        $js = 'OK.';
      }

      die('<script language="javascript">alert(\''.$js.'\');window.opener.plwait();window.close();</script>');
    }

    $tpl->Assign('ONE',$s);

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_backdate_registrasi ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $noreg = $this->get_var('noreg');
    $tgl1 = $this->get_var('tgl1');
    $bphid = $this->get_var('bphid');

    if (($this->get_var('real') != 'edit') && ($this->get_var('real') != 'act_edit'))
    {
      $s = '
<script language="JavaScript">
var count = 0;
function plwait()
{
//var obj1;
  obj1 = document.getElementById(\'frm\');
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

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>

<div class="general-container">

<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=backdate_registrasi&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="forms">
<header>Backdate Data Tanggal Registrasi</header>
  <table width="100%" class="typ1 strp">
    <tr> 
      <td class="label" width="30%"> NO. REG (Nomor registrasi bisa mengunakan % bila banyak)</td>
      <td>
          <input type="text" name="noreg" value="'.$noreg.'" size="8" id="noreg" style="width:120px"/>
          <input type="button" value="..." id="item1" onClick="NewWindow(\'?mod=kasir_pembayaran&{SID}\',\'detail_stok\',\'800\',\'600\',\'yes\');" class="btn btn-primary btn-small" />
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Tanggal Registrasi (kosongkan untuk semua)
      </td>
      <td>
        <!--input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="'.$tgl1.'" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" /-->
        <input class="float" style="width: 120px; text-align: center;" type="text" name="tgl1" id="tgl1" value="'.$tgl1.'" readonly="" />
        <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\');"></span>
      </td>
    </tr>

  </table>
  <footer>
  <input type="button" name="Button" value="search"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>

1. Tidak berlaku untuk rawat inap yang sudah create bill<br>
2. Bila belum create bill maka ada opsi hanya merubah tanggal registrasi dan hotel_bed saja<br>
3. Bila Rajal ada pilihan untuk update tanggal2 detail billing juga (bill_patient_row) <br>
4. Bila sudah create bill maka ada pilihan ubah tanggal create bill (bill_patient) <br>
5. Bila sudah payment maka ada opsi ubah tanggal Payment (bill_patient_payment) <br>
6. Bila Merubah tanggal create bill dan payment dan lewat bulan maka jurnal berubah dan harus ada balance_Ledger_tb di bulan tsb.<br>
7. Tools ini tidak merubah Deposit Payment !
8. Tools ini tidak akan merubah tanggal transaksi inventory yang berhubungan dengan coa inv. stok dan cogs!

</div>

<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>

      ';

      //
      if ($noreg != '')
      {
        //$base->db->debug = true;
        $addsql = '';
        if ($tgl1 != '') $addsql .= " AND b.DATE(reg_date)='$tgl1'";
        $sql = "SELECT to_char(b.reg_date,'YYYY-MM-DD HH24:MI') AS tanggal,d.name_real AS nama_pasien
      ,to_char(b.discharge_date,'YYYY-MM-DD HH24:MI') AS tgl_pulang
          ,CASE WHEN b.is_inpatient='t' THEN 'Rawin' ELSE 'Rajal' END AS tipe_rawat
          ,(CASE WHEN (SELECT MAX(coalesce(f.bpid,0)) FROM bill_patient_row f WHERE f.regpid=b.regpid) <> 0 THEN 'Sudah' ELSE 'Belum' END) AS sudah_bill
          ,'<a href=\"?mod=migrasi_panel&cmd=backdate_registrasi&real=edit&regpid='||b.regpid||'\" target=\"_new\">[edit]</a>'::text AS mycmd
          FROM regpatient b LEFT JOIN person d ON (b.pid=d.pid)
          WHERE b.no_reg LIKE '{$noreg}%' 
          AND NOT ((CASE WHEN (SELECT MAX(coalesce(f.bpid,0)) FROM bill_patient_row f WHERE f.regpid=b.regpid) > 0 THEN 'Sudah' ELSE 'Belum' END)='Sudah' AND b.is_inpatient='t')
          $addsql
          ORDER BY reg_date";
        $rs = $base->dbquery($sql);

        require_once(KCFG_CLASSDIR.'adodb/tohtml.inc.php');
        $s .= "\n<br><br><div class='listing'>\n";
        $s .= rs2html($rs,false,false,false,false);

            //$s .= "</table>";
      }
    }
    elseif ($this->get_var('real') == 'edit')
    {
      $regpid = intval($this->get_var('regpid'));
        $sql = "SELECT to_char(b.reg_date,'YYYY-MM-DD HH24:MI') AS tanggal,d.name_real AS nama_pasien, b.no_reg
      ,to_char(b.discharge_date,'YYYY-MM-DD HH24:MI') AS tgl_pulang, b.is_discharged
          ,(CASE WHEN (SELECT MAX(coalesce(f.bpid,0)) FROM bill_patient_row f WHERE f.regpid=b.regpid) <> 0 THEN 'Sudah' ELSE 'Belum' END) AS sudah_bill
          ,CASE WHEN b.is_inpatient='f' THEN 'RAWAT JALAN' ELSE 'RAWAT INAP' END AS tipe
          ,(SELECT to_char(MIN(bill_date),'YYYY-MM-DD HH24:MI') FROM bill_patient g WHERE regpid=$regpid) AS tanggal_bill
          ,(SELECT to_char(MIN(pay_date),'YYYY-MM-DD HH24:MI') FROM bill_patient_payment a, bill_patient b WHERE a.pay_type NOT IN (5,9,8) AND a.bpid=b.bpid AND b.regpid=$regpid) AS tanggal_pay
          ,'<a href=\"?mod=migrasi_panel&cmd=backdate_registrasi&real=edit&regpid='||b.regpid||'\" target=\"_new\">[edit]</a>'::text AS mycmd
          FROM regpatient b LEFT JOIN person d ON (b.pid=d.pid)
          WHERE b.regpid=$regpid";
        $rs = $base->dbquery($sql);

        $status = 'Belum Create Bill';
          $edit_pulang = 'none';
          $edit_bill = 'none';
          $edit_payment = 'none';
    if($rs->fields['is_discharged'] == 't' && $rs->fields['tgl_pulang']!='')
    {
       $edit_pulang = '';
    }
        if ($rs->fields['tanggal_bill'] != '') 
        {
          $status = 'Sudah Bill';
          $edit_bill = '';
        }
        if ($rs->fields['tanggal_pay'] != '')
        {
          $status .= '<br>Sudah Payment';
          $edit_payment = '';
        }
        else $status .= '<br>Belum Payment';

      $s = '

<script language="JavaScript">
var count = 0;
function plwait()
{
  obj4 = document.getElementById(\'frm\');
  if (confirm("Update Nilai billing ?"))
    obj4.submit();
  else
    alert("Cancelled");
}

function edit_bill(nilai,tgl,img)
{
  //alert("Ini: "+nilai);
  if (nilai == true)
  {
    document.getElementById(tgl).style.display=\'\';
    document.getElementById(img).style.display=\'\';
  }
  else
  {
    document.getElementById(tgl).style.display=\'none\';
    document.getElementById(img).style.display=\'none\';
  }
}

</script>

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>
<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=backdate_registrasi&real=act_edit&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="forms">
<header>Backdate Registrasi</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%"> Nomor Registrasi</td>
      <td><input type="hidden" name="regpid" id="regpid" value="'.$regpid.'">'.$rs->fields['no_reg'].' ::: '.$rs->fields['tipe'].'
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%"> Nama Pasien</td>
      <td>'.$rs->fields['nama_pasien'].' </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Status Bill</td>
      <td>'.$status.' </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Tanggal Registrasi</td>
      <td>'.$rs->fields['tanggal'].' </td>
    </tr>
    <tr style="display:{edit_reg"> 
      <td nowrap class="label" width="30%">Edit Tanggal Registrasi<input type="checkbox" name="ubahreg" id="ubahreg" value="yes" onChange="edit_bill(this.checked,\'tgl1\',\'img_tgl_reg\');"></td>
      <td><input type="text" name="tgl1" id="tgl1" size="16" maxlength="16" value="'.$rs->fields['tanggal'].'"  style="display:none" /> 
        <img id="img_tgl_reg" name="img_tgl_reg" src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'y-mm-dd\')"  style="display:none"/> format (YYYY-MM-DD HH:MM)
      </td>
    </tr>
    <tr style="display:' . $edit_pulang . '"> 
      <td nowrap class="label" width="30%">Edit Tanggal Keluar<input type="checkbox" name="ubahpulang" id="ubahpulang" value="yes" onChange="edit_bill(this.checked,\'tgl_pulang\',\'img_tgl_pulang\');"></td>
      <td><input type="text" name="tgl_pulang" id="tgl_pulang" size="16" maxlength="16" value="'.$rs->fields['tgl_pulang'].'"  style="display:none" /> 
        <img id="img_tgl_pulang" name="img_tgl_pulang" src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl_pulang\', \'y-mm-dd\')"  style="display:none"/> format (YYYY-MM-DD HH:MM)
      </td>
    </tr>
    <tr style="display:'.$edit_bill.'"> 
      <td nowrap class="label" width="30%">Edit Tanggal Create Bill <input type="checkbox" name="ubahbill" id="ubahbill" value="yes" onChange="edit_bill(this.checked,\'tgl_bill\',\'img_tgl_bill\');"></td>
      <td><input type="text" name="tgl_bill" id="tgl_bill" size="16" maxlength="16" value="'.$rs->fields['tanggal_bill'].'" style="display:none"/> 
        <img id="img_tgl_bill" name="img_tgl_bill" src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl_bill\', \'y-mm-dd\')" style="display:none"/> format (YYYY-MM-DD HH:MM)
      </td>
    </tr>
    <tr style="display:'.$edit_payment.'"> 
      <td nowrap class="label" width="30%">Edit Tanggal Payment <input type="checkbox" name="ubahpay" id="ubahpay" value="yes" onChange="edit_bill(this.checked,\'tgl_pay\',\'img_tgl_pay\');"></td>
      <td><input type="text" name="tgl_pay" id="tgl_pay" size="16" maxlength="16" value="'.$rs->fields['tanggal_pay'].'" style="display:none"/> 
        <img id="img_tgl_pay" name="img_tgl_pay" src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl_pay\', \'y-mm-dd\')" style="display:none"/> format (YYYY-MM-DD HH:MM)
      </td>
    </tr>
    <!--
    <tr> 
      <td class="label" width="30%">Opsi Perubahan </td>
      <td>
      <input type="radio" name="ubah_transaksi" id="ubah_transaksi" value="none" checked /> Hanya merubah tanggal registrasi dan hotel_bed dan hotel_bed_usage (bila rawin) saja  <br>
      <input type="radio" name="ubah_transaksi" id="ubah_transaksi" value="all" /> Ubah juga semua tanggal transaksi pasien beserta tanggal billing dan payment (bila ada)
      </td>
    </tr>
    -->
    <tr> 
      <td class="label" width="30%">Tipe Eksekusi
      </td>
      <td>
      <select name="tipe"><option value="echo">Echo SQL saja, tanpa eksekusi</option><option value="exec">Langsung Eksekusi</option> </select>
      </td>
    </tr>

  </table>
  <footer>
  <input type="button" name="Button" value="Update"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
  Jangan lupa masukkan jam bila perlu
</div>
        ';
    }
    elseif ($this->get_var('real') == 'act_edit')
    {
      //print_r($this->P);exit;

      $tgl1 = $this->get_var('tgl1');
      $tgl_pulang = $this->get_var('tgl_pulang');
      $tgl_bill = $this->get_var('tgl_bill');
      $tgl_pay = $this->get_var('tgl_pay');
      $regpid = intval($this->get_var('regpid'));
      $tipe = $this->get_var('tipe');
      //$ubah_transaksi = $this->get_var('ubah_transaksi');
      $ubahreg = $this->get_var('ubahreg');
      $ubahpulang = $this->get_var('ubahpulang');
      $ubahbill = $this->get_var('ubahbill');
      $ubahpay = $this->get_var('ubahpay');

      $sql = "SELECT to_char(b.reg_date,'DD-MM-YYYY') AS tanggal,b.no_reg,b.reg_date
          ,(CASE WHEN (SELECT MAX(coalesce(f.bpid,0)) FROM bill_patient_row f WHERE f.regpid=b.regpid) <> 0 THEN 'Sudah' ELSE 'Belum' END) AS sudah_bill
          ,CASE WHEN b.is_inpatient='f' THEN 'RAWAT JALAN' ELSE 'RAWAT INAP' END AS tipe
          ,DATE('$tgl1')<=DATE(reg_date) AS lebih_awal
          FROM regpatient b
          WHERE b.regpid=$regpid";

      $rs = $base->dbquery($sql);
      if ($rs->EOF) die("DATA ERROR: Data billing tidak ditemukan");
      if ($rs->fields['tipe']=='RAWAT INAP' && $rs->fields['sudah_bill']=='Sudah') die ("Rawat inap yang sudah create bill tidak bisa edit tanggal!");

      if (($rs->fields['tipe'] == 'RAWAT INAP') && ($rs->fields['lebih_awal'] != 't')) die("Rawat inap tanggalnya harus lebih awal dari tanggal aslinya");

      $sqlu = array();
      if ($ubahreg == 'yes' || $ubahpulang == 'yes')
      {
        $sql = "SELECT reg_date,discharge_date,current_bed_nr FROM regpatient WHERE regpid=$regpid";
        $rsu = $base->dbquery($sql);
        $data = array();
        if ($ubahreg == 'yes') $data['reg_date'] = $tgl1;
        if($ubahpulang == 'yes') $data['discharge_date'] = $tgl_pulang;
        $sqlu[] = $base->db->getUpdateSQL($rsu,$data);
        //
        $sqlu[] = "UPDATE bill_patient_row SET input_date='$tgl1',description=description||' ' WHERE DATE(input_date)=DATE('{$rs->fields['reg_date']}') AND regpid=$regpid";
      }
      //
      //disini karena bill_patient_ro di atas otomatis jurnal balik
      $sqlu[] = "ALTER TABLE gl_trans DISABLE TRIGGER ALL";
      $sqlu[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";
      //
      if (($ubahbill == 'yes') && ($tgl_bill != ''))
      {
        if ($ubahreg == 'yes') $tgcheck = $tgl1;
        else $tgcheck = $rs->fields['reg_date'];
        //check & recheck
        $sql = "SELECT DATE('$tgl_bill') < DATE('$tgcheck')";
        $check = $base->dbGetOne($sql);
        if ($check=='t') die("Tanggal Bill tidak boleh lebih kecil dari tanggal registrasi");
        $sql = "SELECT bill_date FROM bill_patient WHERE regpid=$regpid";
        $rsu = $base->dbquery($sql);
        $data = array();
        $data['bill_date'] = $tgl_bill;
        $sqlu[] = $base->db->getUpdateSQL($rsu,$data);
        //
        $sqlu[] = "UPDATE gl_trans SET trans_date='$tgl_bill' WHERE gttid=4 AND regpid=$regpid AND bpid IN (SELECT d.bpid FROM bill_patient d WHERE d.regpid=$regpid)";
        $sqlu[] = "UPDATE gl_transdetail SET trans_date='$tgl_bill' WHERE regpid=$regpid AND gltid IN (SELECT d.gltid FROM gl_trans d WHERE d.gttid=4 AND d.regpid=$regpid AND d.bpid IN (SELECT e.bpid FROM bill_patient e WHERE e.regpid=$regpid))";
      }
      //
      if (($ubahpay == 'yes') && ($tgl_pay != ''))
      {
        //check & recheck
        if ($ubahreg == 'yes') $tgcheck = $tgl1;
        else $tgcheck = $rs->fields['reg_date'];
        $sql = "SELECT DATE('$tgl_pay') < DATE('$tgcheck')";
        $check = $base->dbGetOne($sql);
        if ($check=='t') die("Tanggal Payment tidak boleh lebih kecil dari tanggal registrasi");
        //check bill dan payment
        if (($ubahbill == 'yes')  && ($tgl_bill != ''))
        {
          $tgcheck = $tgl_bill;
          $sql = "SELECT DATE('$tgl_pay') < DATE('$tgcheck')";
          $check = $base->dbGetOne($sql);
          if ($check=='t') die("Tanggal Payment tidak boleh lebih kecil dari tanggal bill");
        }

        $sqlu[] = "UPDATE bill_patient_payment SET pay_date='$tgl_pay' WHERE pay_type NOT IN (5,9,8) AND bpid IN (SELECT e.bpid FROM bill_patient e WHERE e.regpid=$regpid)";
        //
        $sqlu[] = "UPDATE gl_trans SET trans_date='$tgl_pay' WHERE gttid=15 AND regpid=$regpid AND reff_id IN (SELECT d.bpayid FROM bill_patient_payment d WHERE d.bpid IN (SELECT e.bpid FROM bill_patient e WHERE e.regpid=$regpid) )";
        $sqlu[] = "UPDATE gl_transdetail SET trans_date='$tgl_pay' WHERE regpid=$regpid AND gltid IN (SELECT d.gltid FROM gl_trans d WHERE d.gttid=15 AND d.regpid=$regpid AND d.reff_id IN (SELECT f.bpayid FROM bill_patient_payment f WHERE f.bpid IN (SELECT e.bpid FROM bill_patient e WHERE e.regpid=$regpid))) ";

        //
      }

      if ($rs->fields['tipe']=='RAWAT INAP')
      {
        //update hotelbed, patient_bed_usage
        $sql = "SELECT * FROM hotel_bed WHERE hbid={$rsu->fields['current_bed_nr']}";
        $rsa = $base->dbquery($sql);
        if (!$rsa->EOF)
        {
          //update tgl
          $rec = array();
          $rec['start_booked'] = $tgl1;
          $rec['last_booked'] = $tgl1;
          $sqlu[] = $base->db->getUpdateSQL($rsa, $rec);
        }
        //patient_bed_usage yang kosong: pasien backdate
        $sql = "SELECT * FROM patient_bed_usage WHERE regpid=$regpid AND DATE(start_date) > '$tgl1' ORDER BY start_date";
        $rsa = $base->dbquery($sql);
        if (!$rsa->EOF)
        {
          //sudah ada transfer
          $sqlu[] = "UPDATE patient_bed_usage SET start_date='$tgl1' WHERE pbuid={$rsa->fields['pbuid']}";
        }
      }

      //
      $sqlu[] = "ALTER TABLE gl_trans ENABLE TRIGGER ALL";
      $sqlu[] = "ALTER TABLE gl_transdetail ENABLE TRIGGER ALL";

      if ($tipe == 'exec')
      {
        $base->db->debug = true;
        $base->kcfg['soft_error'] = true;
        $err = $base->array_trans_execute($sqlu);
        if ($ret == '') $ok = true;
        else $ok = false;
      }
      else
      {
        echo "ECHO SQL ONLY:<br>\n<b><PRE>";
        print_r($sqlu);echo "</PRE></b>";
        $ok = true;
      }
      if ($ok == FALSE)
      {
        $js = str_replace("\n","<br>",$err);
      }
      else
      {
        $js = 'OK.';
      }

      die('<script language="javascript">alert(\''.$js.'\');window.opener.plwait();</script>');
      //die('<script language="javascript">alert(\''.$js.'\');window.opener.plwait();window.close();</script>');
    }

    $tpl->Assign('ONE',$s);

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_edit_wac ($base)/*{{{*/

  {

    if ($this->get_var('real') == 'yes')

    {

      //$base->db->debug = true;

      $tipe = $this->get_var('tipe','echo');

      //$kali = intval($this->get_var('kali',1));

      //$limit = intval($this->get_var('limit',500));

      $tgl1 = $this->get_var('tgl1') . ' 23:59:00';

      $addsql = '';

      $wac = $this->get_var('wac');

      $brg = $this->get_var('brg');

      $kode_brg = $brg;

      $kode_gk = $this->get_var('kode_gk');

      if ($brg != '') $addsql = " AND kode_brg='$brg'";



      //die('STOP DULU DISINI ... ');



      //1. cari WAC original

      $sql = "SELECT aa.kode_brg, cc.nama_brg,cc.kode_satuan,

                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 

                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,  

                SUM(aa.vol*bb.isikecil) AS stok,

                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,

                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 

                FROM 

            gl_transdetail aa

          LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)

          INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)

          INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)                                              

                WHERE 1=1

                     AND TRIM(aa.kode_brg)=TRIM('$brg')

          AND date(aa.trans_date) <= date('$tgl1')

                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0

                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL

                    AND aa.gttid IS NOT NULL                    

                GROUP BY aa.kode_brg, cc.nama_brg,cc.kode_satuan";



      //echo "<pre>$sql</pre>\n";



      //$base->db->BeginTrans();      

      //$base->db->Query($this->lock_sql);

      $rs = $base->dbquery($sql);



      //2. cari selisih untuk mencapai WAC final

      if ($wac > $rs->fields['wacc']) $kali = 1;

      else $kali = -1;

      $selisih = ($wac * $rs->fields['stok']) - $rs->fields['debminkredit'] + $kali;

      if ($selisih >=0 ) //min1 plus1

      {

        $vol1 = -1;

        $deb1 = 0;

        $cre1 = 1;

        //

        $vol2 = 1;

        $deb2 = $selisih;

        $cre2 = 0;

      }

      else //plus1 min1

      {

        $vol1 = 1;

        $deb1 = 1;

        $cre1 = 0;

        //

        $vol2 = -1;

        $deb2 = 0;

        $cre2 = ($selisih * -1);

      }



      //3. adjustment

      $coaadj=$base->dbGetOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");

      $coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");   

      $dccid=$base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);

      $dccid=($dccid=='')?"NULL":$dccid;

      $iduser = $_SESSION['userdata']->pid;



      if ($coaadj =='' || $coainv=='')

      {

        die("CANCELLED: COA ADJUSTMENT ATAU INVENTORY BELUM DI SET!!!");

      }



      $kode_satuan = $rs->fields['kode_satuan'];

      $pavg=$rs->fields['wacc'];



      print ("{$rs->fields['nama_brg']} ({$rs->fields['kode_satuan']}) per tanggal {$tgl1}<br>\nAWAL::: WAC={$rs->fields['wacc']} VOL={$rs->fields['stok']} TOTAL={$rs->fields['debminkredit']} <br>\n");



      $sqlu = array();

      $sqlu[] = "INSERT INTO gl_trans(trans_date,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code,other_code) values('$tgl1',20,'ADJUSTMENT WAC STOK {$rs->fields['brg']} {$rs->fields['nama_brg']}',$iduser,$iduser,1,$kode_gk,'GADJ2','ADJWAC')";

      //trans 1

      if ($kali > 0) //insert adj selisih baru adj 1 biar ada reff_id nya

      {

        //selisih plus

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol2,'$kode_satuan', 0,$cre2,

                 $deb2,$cre2,$deb2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,0,'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

        //minus 1

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol1,'$kode_satuan', 0,$cre1,

                 $deb1,$cre1,$deb1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,currval('gl_transdetail_gltdid_seq'),'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

      }

      else //insert adj 1 baru adj selisih

      {

        //plus 1

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol1,'$kode_satuan', 0,$cre1,

                 $deb1,$cre1,$deb1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,0,'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

        //selisih min

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol2,'$kode_satuan', 0,$cre2,

                 $deb2,$cre2,$deb2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,currval('gl_transdetail_gltdid_seq'),'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

      }

        //baru lawan2nya ke COA adjustment

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coaadj,$vol2,NULL, 0,$deb2,

                 $cre2,$deb2,$cre2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,2,'$kode_brg',$kode_gk,0,'GADJ2',NULL,'ADJUSTMENT WAC')";

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coaadj,$vol1,NULL, 0,$deb1,

                 $cre1,$deb1,$cre1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,2,'$kode_brg',$kode_gk,0,'GADJ2',NULL,'ADJUSTMENT WAC')";



        $sqlu[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=currval('gl_trans_gltid_seq')";





      //$base->db->rollbackTrans();

        //$this->myprint_r($sqlu);

      //die('<br>STOP DULU');



      if ($tipe == 'echo')

      {

        $s = '';

        foreach ($sqlu as $k=>$v)

        {

          $s .= $v . ";\n";

        }

        $tpl = $base->_get_tpl('one_var.html');

        $tpl->Assign('ONE',"<h1>ECHO ONLY</h1>\n<pre>". $s . "</pre>");

        $this->tpl = $tpl;

      }

      else

      {

        $base->db->debug = true;

        $base->array_trans_execute($sqlu);

        $base->db->debug = false;

        $rs = $base->dbquery($sql);

        print ("\n<br>AKHIR ::: WAC={$rs->fields['wacc']} VOL={$rs->fields['stok']} TOTAL={$rs->fields['debminkredit']} <br>\n");

      }

    }

    else

    {

      $tpl = $base->_get_tpl('one_var.html');



      //gudang

      $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 

              UNION ALL

              (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 

                   FROM mst_otoritas_d b 

                   WHERE b.is_show='t'

             ORDER BY b.otoritas_d)";

      $rsg = $base->dbquery($sql);

      $sel = $rsg->getMenu2('kode_gk','',true);





      $tpl->Assign('ONE','

<script language="JavaScript">

var count = 0;

function plwait()

{

  if (document.getElementById(\'brg\').value == "")

  {

    alert("Please fill Barang");

    return false;

  }

  if (document.getElementById(\'wac\').value == "")

  {

    alert("Please fill Nilai WAC");

    return false;

  }

  if (document.getElementById(\'tgl1\').value == "")

  {

    alert("Please fill Nilai Tanggal");

    return false;

  }





  if (confirm("Anda Yakin akan Edit WAC ?"))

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

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>


<div class="general-container">

<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=edit_wac&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 700px;" class="forms">
<header>Edit Nilai WAC Barang</header>

  <table width="100%">

    <tr> 

      <td class="label" width="30%">Kode Barang (wajib diisi)</td>

      <td><input type="text" name="brg" value="" size="8" id="brg"  style="width: 120;" />

              <input type="button" value="..." id="item1" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');"  class="btn btn-primary btn-small"/>

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Nilai WAC Barang (wajib diisi)</td>

      <td><input type="text" name="wac" value="" size="8" id="wac" />

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Gudang (wajib diisi)</td>

      <td>'.$sel.'

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Tanggal Edit

      </td>

      <td>
        <!--input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="" readonly="readonly" /> 

        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" /-->

                <input class="float" style="width: 120; text-align: center;" type="text" name="tgl1" id="tgl1" value="" readonly="" />
                <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\');"></span>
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

  <footer>
  <input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> 
  </footer>

</form>

</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
Proses ini akan melakukan edit dan update nilai WAC yg efektif berlaku pada tanggal yg dipilih jam 23:59. <br>

Proses ini *TIDAK* melakukan update terhadap transaksi2 yang ada.<br>

Caranya adalah dengan melakukan adjustment +1 dan -1 pada gudang yg dipilih, <br>

sehingga jurnal yang terjadi hanya jurnal adjustment saja. <br>

Jurnalnya pada table gltrans dengan gttid=20 dan Kolom other_code=ADJWAC.<br>

Hasilnya bisa di lihat di report stok status.<br>
</div>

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

  function sub_edit_wac_penerimaan ($base)/*{{{*/

  {

    if ($this->get_var('real') == 'yes')

    {

      //$base->db->debug = true;

      $tipe = $this->get_var('tipe','echo');

      //$kali = intval($this->get_var('kali',1));

      //$limit = intval($this->get_var('limit',500));

      $kode = $this->get_var('kode');

      $addsql = '';

      $wac = $this->get_var('wac');

      $brg = $this->get_var('brg');

      $kode_brg = $brg;

      $kode_gk = $this->get_var('kode_gk');

      if ($brg != '') $addsql = " AND kode_brg='$brg'";



      //$base->db->debug = true;



      //WACC yg dibetulkan adalah WAC saat penerimaan ini saja ..

      //1. cari WAC original

      $sql = "SELECT MAX(aa.trans_date) AS trans_date,aa.kode_brg, cc.nama_brg,cc.kode_satuan,

                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc, 

                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END * SUM(aa.vol*bb.isikecil) AS debminkredit,  

                SUM(aa.vol*bb.isikecil) AS stok

                FROM 

            gl_transdetail aa

          LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)

          INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)

          INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)                                              

          WHERE (aa.reff_code='$kode' AND aa.gttid=5 {GANTIAKU}) AND (aa.debet-aa.credit) <> 0

                     AND TRIM(aa.kode_brg)=TRIM('$brg')

                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0

                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL

                    AND aa.gttid IS NOT NULL                    

                GROUP BY aa.kode_brg, cc.nama_brg,cc.kode_satuan";



      //echo "<pre>$sql</pre>\n";

      $sqlf = str_replace('{GANTIAKU}','', $sql);



      //$base->db->Query($this->lock_sql);

      $rs = $base->dbquery($sqlf);



      if ($rs->EOF)

      {

        die("CANCELLED: Data Kode Penerimaan {$kode} tidak ditemukan");

      }



      $tgl1 = $rs->fields['trans_date'];



      //2. cari selisih untuk mencapai WAC final

      if ($wac > $rs->fields['wacc']) $kali = 1;

      else $kali = -1;

      $selisih = ($wac * $rs->fields['stok']) - $rs->fields['debminkredit'] + $kali;

      if ($selisih >=0 ) //min1 plus1

      {

        $vol1 = -1;

        $deb1 = 0;

        $cre1 = 1;

        //

        $vol2 = 1;

        $deb2 = $selisih;

        $cre2 = 0;

      }

      else //plus1 min1

      {

        $vol1 = 1;

        $deb1 = 1;

        $cre1 = 0;

        //

        $vol2 = -1;

        $deb2 = 0;

        $cre2 = ($selisih * -1);

      }



      //3. adjustment

      $coaadj=$base->dbGetOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");

      $coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");   

      $dccid=$base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);

      $dccid=($dccid=='')?"NULL":$dccid;

      $iduser = $_SESSION['userdata']->pid;



      if ($coaadj =='' || $coainv=='')

      {

        die("CANCELLED: COA ADJUSTMENT ATAU INVENTORY BELUM DI SET!!!");

      }



      $kode_satuan = $rs->fields['kode_satuan'];

      $pavg=$rs->fields['wacc'];



      print ("{$rs->fields['nama_brg']} ({$rs->fields['kode_satuan']}) Penerimaan:$kode tanggal {$tgl1}<br>\nAWAL::: WAC={$rs->fields['wacc']} VOL={$rs->fields['stok']} TOTAL={$rs->fields['debminkredit']} <br>\n");



      $sqlu = array();

      $sqlu[] = "INSERT INTO gl_trans(trans_date,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code,other_code,other_text) values('$tgl1',20,'ADJUSTMENT WAC STOK {$rs->fields['brg']} {$rs->fields['nama_brg']}',$iduser,$iduser,1,$kode_gk,'GADJ2','ADJWAC2','$kode')";

      //trans 1

      if ($kali > 0) //insert adj selisih baru adj 1 biar ada reff_id nya

      {

        //selisih plus

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol2,'$kode_satuan', 0,$cre2,

                 $deb2,$cre2,$deb2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,0,'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

        //minus 1

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol1,'$kode_satuan', 0,$cre1,

                 $deb1,$cre1,$deb1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,currval('gl_transdetail_gltdid_seq'),'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

      }

      else //insert adj 1 baru adj selisih

      {

        //plus 1

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol1,'$kode_satuan', 0,$cre1,

                 $deb1,$cre1,$deb1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,0,'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

        //selisih min

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coainv,$vol2,'$kode_satuan', 0,$cre2,

                 $deb2,$cre2,$deb2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,1,'$kode_brg',$kode_gk,currval('gl_transdetail_gltdid_seq'),'GADJ2',DATE(now()),'ADJUSTMENT WAC')";

      }

        //baru lawan2nya ke COA adjustment

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coaadj,$vol2,NULL, 0,$deb2,

                 $cre2,$deb2,$cre2,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,2,'$kode_brg',$kode_gk,0,'GADJ2',NULL,'ADJUSTMENT WAC')";

        $sqlu[] = "INSERT INTO gl_transdetail (trans_date,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,

                 modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (

                 '$tgl1',currval('gl_trans_gltid_seq'),20,$coaadj,$vol1,NULL, 0,$deb1,

                 $cre1,$deb1,$cre1,'GADJ WACC BRG#".$kode_brg."(".$qty_adj." $kode_satuan)',$iduser,$iduser,

                 1 ,2,'$kode_brg',$kode_gk,0,'GADJ2',NULL,'ADJUSTMENT WAC')";



        $sqlu[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=currval('gl_trans_gltid_seq')";





      //$base->db->rollbackTrans();

        //$this->myprint_r($sqlu);



        //die('<h1>UNDER CONSTRUCTION');

      if ($tipe == 'echo')

      {

        $s = '';

        foreach ($sqlu as $k=>$v)

        {

          $s .= $v . ";\n";

        }

        $tpl = $base->_get_tpl('one_var.html');

        $tpl->Assign('ONE',"<h1>ECHO ONLY</h1>\n<pre>". $s . "</pre>");

        $this->tpl = $tpl;

      }

      else

      {

        $base->db->debug = true;

        $base->array_trans_execute($sqlu);

        $base->db->debug = false;

        $mygltid = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");

        $sqlf = str_replace('{GANTIAKU}'," OR gltid=$mygltid", $sql);

        $rs = $base->dbquery($sqlf);

        print ("\n<br>AKHIR ::: WAC={$rs->fields['wacc']} VOL={$rs->fields['stok']} TOTAL={$rs->fields['debminkredit']} <br>\n");

      }

    }

    else

    {

      $tpl = $base->_get_tpl('one_var.html');



      //gudang

      $sql = "(SELECT 'ALL' AS nama_ruang,'0' AS kode_ruang) 

              UNION ALL

              (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 

                   FROM mst_otoritas_d b 

                   WHERE b.is_show='t'

             ORDER BY b.otoritas_d)";

      $rsg = $base->dbquery($sql);

      $sel = $rsg->getMenu2('kode_gk',$this->get_var('kode_gk'),true);





      $tpl->Assign('ONE','

<script language="JavaScript">

var count = 0;

function plwait()

{

  if (document.getElementById(\'brg\').value == "")

  {

    alert("Please fill Barang");

    return false;

  }

  if (document.getElementById(\'wac\').value == "")

  {

    alert("Please fill Nilai WAC");

    return false;

  }

  if (document.getElementById(\'kode\').value == "")

  {

    alert("Please fill Nomor Penerimaan");

    return false;

  }





  if (confirm("Anda Yakin akan Edit WAC ?"))

  {

  obj1 = document.getElementById(\'frm\');

  obj2 = document.getElementById(\'msg\');



  obj1.real.value="yes";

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

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>

<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=edit_wac_penerimaan&'.MYSID.'" enctype="multipart/form-data" style="width: 700px;" class="forms">
<header>Edit WAC Penerimaan Barang</header>

  <table width="100%">

    <tr> 

      <td class="label" width="30%">Kode Barang (wajib diisi)</td>

      <td><input type="text" name="brg" value="'.$this->get_var('brg').'" size="8" id="brg" style="width:120px" />

              <input type="button" value="..." id="item1" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');"  class="btn btn-primary"/>

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Nilai WAC Barang (wajib diisi)</td>

      <td><input type="text" name="wac" value="'.$this->get_var('wac').'" size="8" id="wac" />

      <input type="hidden" name="real" value="" id="real" />

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Gudang (wajib diisi)</td>

      <td>'.$sel.'

      </td>

    </tr>

    <tr> 

      <td class="label" width="30%">Nomor Penerimaan Barang

      </td>

      <td><input type="text" name="kode" id="kode" value="'.$this->get_var('kode').'" style="width:180px" /> 

        <input type="button" name="btnpilih" align="top" onclick="NewWindow(\'?mod=farmasi_list_penerimaan_obat_alkes&is_log=f&'.SID.'\')" value="..." class="btn btn-primary" />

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

        <footer>
  <input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> 
        </footer>

</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
Proses ini akan melakukan edit dan update nilai WAC yg efektif berlaku pada waktu yg sama dngn penerimaan barang <br>

Proses ini *TIDAK* melakukan update terhadap transaksi2 yang ada.<br>

Caranya adalah dengan melakukan adjustment +1 dan -1 pada gudang yg dipilih, <br>

sehingga jurnal yang terjadi hanya jurnal adjustment saja. <br>

Jurnalnya pada table gltrans dengan gttid=20 dan Kolom other_code=ADJWAC2 dan other_text=kode_penerimaan .<br>

Hasilnya bisa di lihat di report stok status.<br>
</div>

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

  function sub_fix_wac_transaction (&$base, $from_other_function=false)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      if ($from_other_function == false)
      {
        $base->db->debug = true;
      }
      $tipe = $this->get_var('tipe','echo');
      $coaid = intval($this->get_var('coaid',0));
      //$kali = intval($this->get_var('kali',1));
      //$limit = intval($this->get_var('limit',500));
      $tgl1 = $this->get_var('tgl1');
      $tgl2 = $this->get_var('tgl2');
      $addsql = '';
      $brg = $this->get_var('brg');
      if ($brg != '') $addsql = " AND kode_brg='$brg'";
      else die('ERROR: harus input Kode Barang');

      $gltid = intval($this->get_var('gltid'));
      $sql_add3 = "AND date(aa.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')";
      if ($gltid != 0)
      {
        $sql_add3 = " AND a.gltid > ".$gltid;
      }

      $sqlgroup = "SELECT a.gltid  FROM 
            gl_trans a
          JOIN gl_transdetail aa ON (a.gltid=aa.gltid)
          WHERE
          aa.kode_brg='$brg'
          $sql_add3
          AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
          AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
          AND (aa.gttid IN (10, 11, 30, 52,53, 55, 59, 60) OR (aa.gttid = 20 AND COALESCE(a.other_code,'') NOT LIKE 'ADJWAC%'))
          GROUP BY a.gltid ";

      //step 2: cari semua transaksi utk dibenerin
      $sql = "SELECT  e.coacode,e.coaname,d.*,COALESCE(c.isikecil,1) AS isikecil, a.*
        ,i.gltid AS mygltid
        FROM gl_transdetail a
        JOIN
        (
         $sqlgroup
        ) i ON (a.gltid=i.gltid)
        LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)
        , mst_barang b, mst_kel_brg d,gl_coa e
       
        WHERE  a.kode_brg=b.kode_brg  AND b.kel_brg=d.kel_brg 
        AND a.coaid=e.coaid
        AND b.kode_brg = '$brg' AND a.coaid IN (d.coa_inv, d.coa_cogs, d.coa_cogs_inpatient,d.coa_adjustment,d.coa_ciu,d.coa_ciu_non_medis,d.coa_adjustment_non_medis)
        AND a.gttid IN (10,11,20,30,52,53,55,59, 60 ) 
        ----AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
        ORDER BY a.trans_date,a.gltid,a.credit DESC,a.gltdid";

      //echo "<pre>$sql</pre>";exit;

      $totdeb = 0;$totcre = 0;
      //$sqlu = array();
      //$sqlu[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";

      $stmt = $base->db->Prepare('SELECT 
                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc 
                FROM 
            gl_transdetail aa
          INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
          INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
          INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)                                              
          WHERE aa.kode_brg=\''.$brg.'\'
          AND aa.trans_date < ?
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL                    
          ');

      $oldg = '';
      $rs = $base->dbquery($sql);

      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      //$base->dbquery("ALTER TABLE gl_transdetail DISABLE TRIGGER ALL");

      while (!$rs->EOF)
      {
        $debet = 0;
        $credit = 0;
        if ($oldg != $rs->fields['gltid'])
        {
          if ($oldg != '')
          {
            //check
            if (abs($deb - $cre) > 0.001)
            {
              $base->db->rollbackTrans();
              die("Transaksi gltid $oldg tidak balance $deb :: $cre");
              exit;
            }
            //reset
            $deb = 0;
            $cre = 0;
            //unset($sqlu);
            //$sqlu = array();

          }
          //cari wac
          if ($from_other_function == false)
            $base->db->debug = false;
          $rsw = $base->db->Execute($stmt,array((string) $rs->fields['trans_date']));
          if (!$from_other_function)
            $base->db->debug = true;
          $wacc = $rsw->fields['wacc'];
          if (!$from_other_function)
            echo "\n<br>WACC: $wacc , gltdid={$rs->fields['gltdid']}, trans_date={$rs->fields['trans_date']}";
          $oldg = $rs->fields['gltid'];
        }
        //
        if (($rs->fields['gttid'] == 10) || ($rs->fields['gttid'] == 11) || ($rs->fields['gttid'] == 52) || ($rs->fields['gttid'] == 59) || ($rs->fields['gttid'] == 30) || ($rs->fields['gttid'] == 60) )
        {
          if ($rs->fields['vol'] > 0) //cogs
          {
            $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          else//if ($rs->fields['credit'] > 0)
          {
            $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }

          if($rs->fields['vol']== 0){
            $debet = 0; $credit = 0;
          }
        }
        elseif($rs->fields['gttid']==55)
        {
          if($rs->fields['reff_date']!='')
          {
           $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']); 
          }else
          {
            $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
        }
        else
        {
          if ($rs->fields['debet'] > 0)
          {
            $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          elseif ($rs->fields['credit'] > 0)
          {
            $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          elseif ($rs->fields['debet'] < 0)
          {
            $debet = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
          }
          else
          {
            $credit = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
          }

        }

        //
        if (ABS(($debet+$credit) - ($rs->fields['debet']+$rs->fields['credit'])) > 0)
        {
            //echo "\n<br> ++ update gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)." , orig=" . ($rs->fields['debet']+$rs->fields['credit']);
            $totdeb += $debet;
            $totcre += $credit;

            $deb += $debet;
            $cre += $credit;

            //$sqlu[] = "UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}";
            $ok = $base->dbquery("UPDATE gl_transdetail SET is_fast_update='t', debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}");
            if ($ok == FALSE)
            {
              $err = $base->db->errormsg();
              $base->db->rollbackTrans();
              $this->htmldie($err . " . transaksi di rollback.");
              exit;
            }
        }
        else
        {
          $myvalx = ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          if (!$from_other_function)
            echo "\n<br> -- skip gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)/$myvalx." , orig=" . ($rs->fields['debet']+$rs->fields['credit'])/$myvalx;
        }

        $rs->moveNext();
      }

      //$base->dbquery("ALTER TABLE gl_transdetail ENABLE TRIGGER ALL");

      //=======++CHECK

      if (ABS(round($totdeb) - round($totcre)) > 5)
      {
        if ($from_other_function == false)
        {
          $base->db->rollbackTrans();
          echo "<br>TOTAL GA BALANCE $totdeb :::: $totcre <pre>";
          print_r($sqlu);echo "\n</pre>\n";
          exit;
        }
        else
        {
          $this->msg = "<br>TOTAL JURNAL NOT BALANCED: $totdeb :::: $totcre <pre>";
          return false;
        }
      }

      //die('STOP DULU DISINI ... ');

      if ($tipe == 'echo')
      {
        /**
        $s = '';
        foreach ($sqlu as $k=>$v)
        {
          $s .= $v . ";\n";
        }
        $tpl->Assign('ONE',"<pre>". $s . "</pre>");
        $this->tpl = $tpl;
        **/

        if ($from_other_function == false)
        {
          $base->db->rollbackTrans();
          $tpl = $base->_get_tpl('one_var.html');
          $tpl->Assign('ONE',"<font color='red'><h1>========== ALL DATA HAS BEEN ROLLBACK ===========");
          $this->tpl = $tpl;
        }
        else
        {
          $base->db->rollbackTrans();
          $this->msg = "<br>ECHO MODE: ALL DATA HAS BEEN ROLLBACK <pre>";
          return false;
        }
      }
      else
      {
        //$base->db->debug = true;
        if ($from_other_function == false)
        {
          $base->db->commitTrans();
        }
        else
        {
          return true;
        }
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

  if (document.getElementById(\'brg\').value == "")
  {
    alert("Please fill Barang");
    return false;
  }
  if (document.getElementById(\'tgl1\').value == "")
  {
    alert("Please fill Tanggal Awal");
    return false;
  }
  if (document.getElementById(\'tgl2\').value == "")
  {
    alert("Please fill Tanggal Akhir");
    return false;
  }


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

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>

<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=fix_wac_transaction&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 700px;" class="forms">
<header>Fix dan replay Nilai WAC Barang per Transaksi</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Kode Barang (wajib diisi)</td>
      <td><input type="text" name="brg" value="" size="8" id="brg"  style="width: 120px;" />
          <input type="button" value="..." id="item1" onClick="NewWindow(\'?mod=farmasi_list_transfer_gudang&cmd=popup_movement&{SID}&item=\'+brg.value,\'detail_stok\',\'600\',\'600\',\'yes\');" class="btn btn-primary"/>
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">Fix Mulai Dari Tanggal
      </td>
      <td><!--input type="text" name="tgl1" id="tgl1" size="11" maxlength="10" value="01-01-2012" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\')" /-->
                <input class="float" style="width: 32%; text-align: center;" type="text" name="tgl1" id="tgl1" value="01-01-2012" readonly="" />
                <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl1\', \'dd-mm-y\');"></span>
      </td>
    </tr>
    <tr> 
      <td class="label" width="30%">... Sampai Tanggal
      </td>
      <td><!--input type="text" name="tgl2" id="tgl2" size="11" maxlength="10" value="30-06-2016" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl2\', \'dd-mm-y\')" /-->
        <input class="float" style="width: 32%; text-align: center;" type="text" name="tgl2" id="tgl2" value="01-01-2021" readonly="" />
        <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'tgl2\', \'dd-mm-y\');"></span>
      </td>
    </tr>

    <tr> 
      <td class="label" width="30%">Tipe Eksekusi
      </td>
      <td>
      <select name="tipe"><option value="exec">Langsung Eksekusi</option> <option value="echo">Echo SQL saja, tanpa eksekusi</option> </select>
      </td>
    </tr>


  </table>
  <footer>
  <input type="button" name="Button" value="simpan"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
Untuk Transaksi gttid 10 (Penjualan Barang), 20 (Inventory Adjustment kecuali adjustment WAC), 52 (Inv. Movement) , 59 (Cost Item Usage), 53 (Stock Opname)<br>
WAC yang digunakan adalah WAC hari per hari sesuai transaksi <br>
Proses ini akan melakukan fix dan replay WAC dengan mengubah debet/credit <br>
pada seluruh transaksi sesuai gttid diatas dimulai dengan tanggal yg dipilih. <br>
Bila ada Accounting maka setelah melakukan ini Anda *HARUS* melakukan balance_ledger_tb <br>
pada bulan dan tahun yang terlibat dimulai dari tanggal dipilih sampai sekarang.
</div>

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

  function sub_fix_wac_transaction_old ($base)/*{{{*/
  {
    if ($this->get_var('real') == 'yes')
    {
      $base->db->debug = true;
      $tipe = $this->get_var('tipe','echo');
      $coaid = intval($this->get_var('coaid',0));
      //$kali = intval($this->get_var('kali',1));
      //$limit = intval($this->get_var('limit',500));
      $tgl1 = $this->get_var('tgl1');
      $tgl2 = $this->get_var('tgl2');
      $addsql = '';
      $brg = $this->get_var('brg');
      if ($brg != '') $addsql = " AND kode_brg='$brg'";
      else die('ERROR: harus input Kode Barang');


      $sqlgroup = "SELECT a.gltid  FROM 
            gl_trans a
          JOIN gl_transdetail aa ON (a.gltid=aa.gltid)
          WHERE
          TRIM(aa.kode_brg)=TRIM('$brg')
          AND date(aa.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
          AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
          AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
          AND (aa.gttid IN (10,52,53, 59) OR (aa.gttid = 20 AND COALESCE(a.other_code,'') NOT LIKE 'ADJWAC%'))
          GROUP BY a.gltid ";

      //step 2: cari semua transaksi utk dibenerin
      $sql = "SELECT  e.coacode,e.coaname,d.*,COALESCE(c.isikecil,1) AS isikecil, a.*
        ,i.gltid AS mygltid
        FROM gl_transdetail a
        JOIN
        (
         $sqlgroup
        ) i ON (a.gltid=i.gltid)
        LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)
        , mst_barang b, mst_kel_brg d,gl_coa e
       
        WHERE  a.kode_brg=b.kode_brg  AND b.kel_brg=d.kel_brg 
        AND a.coaid=e.coaid
        AND a.coaid IN (d.coa_inv, d.coa_cogs, d.coa_cogs_inpatient,d.coa_adjustment)
        AND a.gttid IN (10,20,52,53, 59) AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
        ORDER BY a.trans_date,a.gltid,a.credit DESC,a.gltdid";

      //echo "<pre>$sql</pre>";exit;

      $totdeb = 0;$totcre = 0;
      //$sqlu = array();
      //$sqlu[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER ALL";

      $stmt = $base->db->Prepare('SELECT 
                SUM(aa.debet - aa.credit) / CASE WHEN SUM(aa.vol*bb.isikecil)=0 THEN 1 ELSE SUM(aa.vol*bb.isikecil) END AS wacc 
                FROM 
            gl_transdetail aa
          LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
          INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
          INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)                                              
                WHERE
                     TRIM(aa.kode_brg)=TRIM(\''.$brg.'\')
          AND aa.trans_date < ?
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL                    
          ');

      $oldg = '';
      $rs = $base->dbquery($sql);

      $base->db->beginTrans();
      $base->kcfg['soft_error'] = true;
      $base->dbquery("ALTER TABLE gl_transdetail DISABLE TRIGGER ALL");

      while (!$rs->EOF)
      {
        $debet = 0;
        $credit = 0;
        if ($oldg != $rs->fields['gltid'])
        {
          if ($oldg != '')
          {
            //check
            if (abs($deb - $cre) > 20)
            {
              $base->db->rollbackTrans();
              $this->htmldie("Transaksi gltid $oldg tidak balance $deb :: $cre");
              exit;
            }
            //reset
            $deb = 0;
            $cre = 0;
            //unset($sqlu);
            //$sqlu = array();

          }
          //cari wac
          $base->db->debug = false;
          $rsw = $base->db->Execute($stmt,array((string) $rs->fields['trans_date']));
          $base->db->debug = true;
          $wacc = $rsw->fields['wacc'];
          echo "\n<br>WACC: $wacc , gltdid={$rs->fields['gltdid']}";
          $oldg = $rs->fields['gltid'];
        }
        //
        if (($rs->fields['gttid'] == 10) || ($rs->fields['gttid'] == 52) || ($rs->fields['gttid'] == 59))
        {
          if ($rs->fields['vol'] > 0) //cogs
          {
            $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          else//if ($rs->fields['credit'] > 0)
          {
            $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
        }
        else
        {
          if ($rs->fields['debet'] > 0)
          {
            $debet = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          elseif ($rs->fields['credit'] > 0)
          {
            $credit = floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']);
          }
          elseif ($rs->fields['debet'] < 0)
          {
            $debet = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
          }
          else
          {
            $credit = -1 * (floatval($wacc * ABS($rs->fields['vol']) * $rs->fields['isikecil']));
          }

        }

        //
        if (ABS(($debet+$credit) - ($rs->fields['debet']+$rs->fields['credit'])) > 20)
        {
            //echo "\n<br> ++ update gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)." , orig=" . ($rs->fields['debet']+$rs->fields['credit']);
            $totdeb += $debet;
            $totcre += $credit;

            $deb += $debet;
            $cre += $credit;

            //$sqlu[] = "UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}";
            $ok = $base->dbquery("UPDATE gl_transdetail SET debet=$debet, credit=$credit, debet_curr=$debet, credit_curr=$credit WHERE gltdid={$rs->fields['gltdid']}");
            if ($ok == FALSE)
            {
              $err = $base->db->errormsg();
              $base->db->rollbackTrans();
              $this->htmldie($err . " . transaksi di rollback.");
              exit;
            }
        }
        else
        {
          $myvalx = ABS($rs->fields['vol']) * $rs->fields['isikecil'];
          echo "\n<br> -- skip gltdid={$rs->fields['gltdid']} wacc=".($debet+$credit)/$myvalx." , orig=" . ($rs->fields['debet']+$rs->fields['credit'])/$myvalx;
        }

        $rs->moveNext();
      }

      $base->dbquery("ALTER TABLE gl_transdetail ENABLE TRIGGER ALL");

      //=======++CHECK

      if (ABS(round($totdeb) - round($totcre)) > 5)
      {
        $base->db->rollbackTrans();
        echo "<br>TOTAL GA BALANCE $totdeb :::: $totcre <pre>";
        print_r($sqlu);echo "\n</pre>\n";
        exit;
      }

      //die('STOP DULU DISINI ... ');

      if ($tipe == 'echo')
      {
        /**
        $s = '';
        foreach ($sqlu as $k=>$v)
        {
          $s .= $v . ";\n";
        }
        $tpl->Assign('ONE',"<pre>". $s . "</pre>");
        $this->tpl = $tpl;
        **/
        $base->db->rollbackTrans();
        $tpl = $base->_get_tpl('one_var.html');
        $tpl->Assign('ONE',"<font color='red'><h1>========== ALL DATA HAS BEEN ROLLBACK ===========");
        $this->tpl = $tpl;
      }
      else
      {
        //$base->db->debug = true;
        $base->db->commitTrans();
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

  if (document.getElementById(\'brg\').value == "")
  {
    alert("Please fill Barang");
    return false;
  }
  if (document.getElementById(\'tgl1\').value == "")
  {
    alert("Please fill Tanggal Awal");
    return false;
  }
  if (document.getElementById(\'tgl2\').value == "")
  {
    alert("Please fill Tanggal Akhir");
    return false;
  }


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
<h1>Fix dan replay Nilai WAC Barang per Transaksi</h1>
<h2> Untuk Transaksi gttid 10 (Penjualan Barang), 20 (Inventory Adjustment kecuali adjustment WAC), 52 (Inv. Movement) , 59 (Cost Item Usage), 53 (Stock Opname)</h2>
<p>
WAC yang digunakan adalah WAC hari per hari sesuai transaksi <br>
Proses ini akan melakukan fix dan replay WAC dengan mengubah debet/credit <br>
pada seluruh transaksi sesuai gttid diatas dimulai dengan tanggal yg dipilih. <br>
Bila ada Accounting maka setelah melakukan ini Anda *HARUS* melakukan balance_ledger_tb <br>
pada bulan dan tahun yang terlibat dimulai dari tanggal dipilih sampai sekarang.
</p>
<br>
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=fix_wac_transaction&real=yes&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="centered">
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Kode Barang (wajib diisi)</td>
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
      <td class="label" width="30%">... Sampai Tanggal
      </td>
      <td><input type="text" name="tgl2" id="tgl2" size="11" maxlength="10" value="" readonly="readonly" /> 
        <img src="images/date_picker.gif" width="16"  align="top" onclick="return showCalendar(\'tgl2\', \'dd-mm-y\')" />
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


  function sub_balance_tb ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $noreg = $this->get_var('noreg');
    $tgl1 = $this->get_var('tgl1');
    $bphid = $this->get_var('bphid');

    //if ($this->get_var('real') != 'yes')
    //{
      $sql = "SELECT hdrname,bphid FROM bill_patient_header ORDER BY no_urut";
      $rs = $base->dbquery($sql);
      $sel = $rs->getMenu2('bphid', $this->get_var('bphid'),true);
      $sql = "SELECT 'All'::text,'0'::text UNION ALL  SELECT generate_series::text,generate_series::text FROM generate_series(1,12) ";
      $rs = $base->dbquery($sql);
      $bulan = $rs->getMenu2('month', $this->get_var('month'),false);
      $sql = "SELECT generate_series::text,generate_series::text FROM generate_series((date_part('year',NOW())-5)::integer,date_part('year',NOW())::integer) ORDER BY generate_series DESC";
      $rs = $base->dbquery($sql);
      $tahun = $rs->getMenu2('year', $this->get_var('year'),false);

      $s = '
<script language="JavaScript">
var count = 0;
function plwait()
{
//var obj1;
  obj1 = document.getElementById(\'frm\');
  if (confirm(\'Balance now ?\')) obj1.submit();
  else alert(\'cancelled\');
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

<style type="text/css">
  .alert-warning {
      border-color: #dfb56c;
      color: #826430;
      background-color: #efe1b3;
  }

  .alert {
      margin-bottom: 20px;
      margin-top: 0;
      color: #675100;
      border-width: 0;
      border-left-width: 5px;
      padding: 10px;
      border-radius: 0;
      -webkit-border-radius: 0;
      -moz-border-radius: 0;
  }
</style>

<div class="general-container">
<form name="frm" id="frm" method="post" action="?mod=migrasi_panel&cmd=balance_tb&real=y&'.MYSID.'" enctype="multipart/form-data" style="width: 500px;" class="forms">
<header>Balance Ledger TB</header>
  <table width="100%">
    <tr> 
      <td class="label" width="30%">Periode Accounting
      </td>
      <td>Tahun: </td> <td> '.$tahun.' </td> <td> Bulan:  </td> <td>'.$bulan.' </td>
      </td>
    </tr>

  </table>
  <footer>
  <input type="button" name="Button" value="Balance Ledger"  onClick="plwait();" class="btn btn-primary"> 
  </footer>
</form>
</div>

<div class="alert alert-warning" style="text-align: justify;">
  <strong><i class="fa fa-info-circle"></i> Penjelasan Fitur : </strong> <br>
  Proses ini akan melakukan sinkronisasi data ledger ke TB dan semua laporan accounting.<br>
</div>

<div id="msg" style="display:none; visibility:hidden;">Please Wait</div>

      ';
    //}

    if ($this->get_var('real') == 'y')
    {
      loadclass('modules.accounting');
      $app = new Accounting($base, '_dummy');
      $t = $app->sub_balance_ledger_tb($base);
    }

    $tpl->Assign('ONE',$s);

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_edit_jurnal ($base)/*{{{*/
  {
    // if($this->S['userdata']->pid==1)$base->db->debug=true;
    $tpl = $base->_get_tpl('one_var.html');
    $noreg = $this->get_var('noreg');
    $tgl1 = $this->get_var('tgl1');
    $bphid = $this->get_var('bphid');

    if (($this->get_var('real') != 'edit') && ($this->get_var('real') != 'act_edit') && ($this->get_var('real') != 'detail'))
    {
      $glcode = $this->get_var('glcode');
      $gltid = $this->get_var('gltid');

      if ($gltid != '')
      {
        $sql = "SELECT gltid FROM gl_trans WHERE gltid=".intval($gltid);
        $rst = $base->dbquery($sql);
        if (!$rst->EOF)
        {
          $this->redirect("?mod=migrasi_panel&real=detail&cmd=edit_jurnal&gltid=$gltid&".MYSID);
        }
      }

      //kalau ada langsung aja ...
      if ($glcode != '')
      {
        $sql = "SELECT gltid FROM gl_trans a, gl_transtype b
          WHERE a.gttid=b.gttid AND format_glcode(a.trans_date,b.prefix_code,a.form_id,a.gltid)='".$glcode."'";
        $rst = $base->dbquery($sql);
        if (!$rst->EOF)
        {
          $this->redirect("?mod=migrasi_panel&real=detail&cmd=edit_jurnal&gltid={$rst->fields['gltid']}&".MYSID);
        }
      }

      loadclass('modules.accounting');
      $app = new Accounting($base,'_dummy');
      if ($this->get_var('tipe') == 'detail')
      {
        $app->sub_list_journal_detail($base);
        $tipe = "<a href='?mod=migrasi_panel&cmd=edit_jurnal'>[[ Search Normal Mode ]]</a>";
      }
      else //normal
      {
        $app->sub_list_manual_journal($base);
        $tipe = "<a href='?mod=migrasi_panel&cmd=edit_jurnal&tipe=detail'>[[ Search Detail Mode ]]</a>";
      }
      $app->tpl->_content['search_by_date']['INPUT']->assign(array(
        'CMD'=>'edit_jurnal',
        'CTRL' => 'migrasi_panel'
      ));
      //title tambahan
      $app->tpl->_content['search_by_date']['INPUT']->assignDynamic('addh','ADDHIDDEN',"<input type='hidden' name='tipe' value='".$this->get_var('tipe')."'>");
      $app->tpl->_content['search_by_date']['INPUT']->parseConcatDynamic('addh');
      //
     /* $app->tpl->_content['search_by_date']['INPUT']->assignDynamic('addh','ADDHIDDEN',
      "<tr><td colspan='4'>
        <h1>Edit GL Journal</h1>
        <p>
        Proses ini akan melakukan edit jurnal accounting <font color=blue>sekaligus membuat backupnya</font><br>
        Harap berhati-hati karena proses ini bisa membuat tidak sinkronnya data aplikasi dan jurnalnya.<br>
        <font color=blue>Gunakan hanya bila anda tahu cara dan efeknya! </font><br>
        Proses ini akan otomatis melakukan balance ledger tb pada tanggal sebelum dan sesudah edit.
        </p>
        $tipe
      </td></tr>");*/
      $app->tpl->_content['search_by_date']['INPUT']->assignDynamic('addh','ADDHIDDEN',
      '<div class="alert alert-warning" style="text-align: justify;">
          <strong><i class="fa fa-info-circle"></i> Edit GL Journal : </strong> <br>
        Proses ini akan melakukan edit jurnal accounting <font color=blue>sekaligus membuat backupnya</font><br>
        Harap berhati-hati karena proses ini bisa membuat tidak sinkronnya data aplikasi dan jurnalnya.<br>
        <font color=blue>Gunakan hanya bila anda tahu cara dan efeknya! </font><br>
        Proses ini akan otomatis melakukan balance ledger tb pada tanggal sebelum dan sesudah edit.<br>
        '.$tipe.'
        </div>');
      $app->tpl->_content['search_by_date']['INPUT']->parseConcatDynamic('addh');


      $s = $app->tpl->parsedPage();
      //hack: ubah url nya ke migrasi. panel
      $s = str_replace('mod=accounting&cmd=detail_jurnal','mod=migrasi_panel&cmd=edit_jurnal&real=detail',$s);
      //$s = str_replace('mod=accounting&','mod=migrasi_panel&',$s);
      //$s = str_replace('&cmd=detail_jurnal&','&cmd=edit_jurnal&real=detail&',$s);
    }
    elseif ($this->get_var('real') == 'detail')
    {
      loadclass('modules.accounting');
      $app = new Accounting($base,'_dummy');
      $app->sub_detail_jurnal($base);
      $app->tpl->assign(array(
        "NOTE" => $app->tpl->_content['NOTE']['INPUT'] . " &nbsp; <input type='button' value='E D I T !!!' onClick='location.assign(\"?mod=migrasi_panel&cmd=edit_jurnal&real=edit&gltid=".$this->get_var('gltid')."\");'> <font color='red'>&lt;&lt;&lt;&lt;&lt;=== Click untuk EDIT ..</font>"
      ));
      $s = $app->tpl->parsedPage();

    }
    elseif (($this->get_var('real') == 'edit') || (($this->get_var('real') == 'act_edit') && ($this->get_var('save')<>'t')))
    {
      if ($this->get_var('gltid') == '')
      {
        die('Tidak bisa csv');
      }
      loadclass('modules.accounting');
      $app = new Accounting($base,'_dummy');
      $app->sub_edit_trans($base);
      $app->tpl->defineDynamicBlock(array('approval'));
      $app->tpl->Assign(array(
        "ERR" => '',
        'DUE_DATE' => '',
        'NO_REG' => '',
        'RECNOTE' => '',
        'approval' => '',
        'POP_COA' => 'pop_all_coa_nonAdmin'
      ));
      $s = $app->tpl->parsedPage();
      $s = str_replace('mod=accounting&cmd=edit_trans','mod=migrasi_panel&cmd=edit_jurnal&real=act_edit',$s);
      $s = str_replace('mod=accounting&cmd=manual_journal_nonadmin','mod=migrasi_panel&cmd=edit_jurnal&real=act_edit',$s);
    }
    elseif ($this->get_var('real') == 'act_edit')
    {
      $s = 'Please see result above !!!';
      //myprint_r($this->P);
      //myprint_r($this->Q);

      $gltid = $this->get_var('gltid');
      if ($this->get_var('trans_date') == '') die('error: tidak ada tanggal');

      $sql = "SELECT *,NOW() AS newdate,(DATE(trans_date)<>DATE('".$this->get_var('trans_date')."')) AS update_tgl FROM gl_trans WHERE gltid=$gltid";
      $rs = $base->dbquery($sql);
      if ($rs->EOF)
      {
        die('cancelled. No data');
      }
      //bila tanggal sama .. jangan diubah
      $update_tgl = $rs->fields['update_tgl'];
      if ($update_tgl == 'f')
      {
        $this->Q['trans_date'] = $rs->fields['trans_date'];
        $this->P['trans_date'] = $rs->fields['trans_date'];
      }

      //untuk caritahu perbedaan tanggal
      $trans_date = $this->get_var('trans_date');
      $sql = "SELECT date_part('year',DATE('{$rs->fields['trans_date']}')) AS tahun0, date_part('month',DATE('{$rs->fields['trans_date']}')) AS bulan0, date_part('year',DATE('{$trans_date}')) AS tahun1, date_part('month',DATE('{$trans_date}')) AS bulan1";
      $rsc = $base->dbquery($sql);

      $rs_numline = $base->dbquery("SELECT * FROM gl_transdetail WHERE gltid=$gltid");
      $orignumline = $rs_numline->recordCount();
      //
      // $numline = $this->get_var('numline');
      $numline = $orignumline;
      $debet = $this->get_var('debet',array());
      $credit = $this->get_var('credit',array());
      $coacode = $this->get_var('coacode_detail',array());
      $detailnote = $this->get_var('detailnote',array());
      // echo $numline.' | '.count($coacode);
      // if ((count($debet) <> $numline) || (count($credit) <> $numline) || (count($coacode) <> $numline))
      if ((count($debet) <> $numline) || (count($credit) <> $numline) || (count($coacode) <> $numline))
      {
        die('Jumlah array row tidak sama dengan jumlah line');
      }

      $totd = 0; $totc = 0;
      foreach ($debet as $k=>$v)
      {
        if ($v < 0 || $credit[$k] < 0) die('Nilai debet atau credit tidak boleh minus');
        $totd += $v;
        $totc += $credit[$k];
      }
      if ($totd <> $totc) die ('Debet '.$totd.' tidak sama dengan credit '.$totc);
      if (count($debet) <> count($credit)) die('jumlah baris debet todak sama dengan credit');

      $sqli = array();
      $sqli[] = "ALTER TABLE gl_trans DISABLE TRIGGER gl_trans_tr";
      $sqli[] = "ALTER TABLE gl_trans DISABLE TRIGGER gl_trans_tr1";
      $sqli[] = "ALTER TABLE gl_trans DISABLE TRIGGER tfau_gl_trans";
      $sqli[] = "ALTER TABLE gl_trans DISABLE TRIGGER tfbu_gl_trans";
      $sqli[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER gl_transdetail_tr";
      $sqli[] = "ALTER TABLE gl_transdetail DISABLE TRIGGER tfaiud_gl_transdetail";
      $sqli[] = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gltid";
      $sqli[] = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gltid";
      $sqli[] = "UPDATE gl_trans_backup SET modify_id=1, modify_time='{$rs->fields['newdate']}' WHERE gltid=$gltid AND modify_time='{$rs->fields['modify_time']}'";
      $sqli[] = "UPDATE gl_transdetail_backup SET modify_id=1, modify_time='{$rs->fields['newdate']}' WHERE gltid=$gltid AND DATE(modify_time)=DATE('{$rs->fields['modify_time']}')";
      //
      $rec = array();
      $rec['trans_date'] = $this->get_var('trans_date',null);
      $rec['description'] = $this->get_var('description',null);

      $sql = $base->db->getUpdateSQL($rs,$rec);
      if ($sql != '')
      {
        $sqli[] = $sql;
      }
      //
      $rs = $base->dbquery("SELECT * FROM gl_transdetail WHERE gltid=$gltid");
      $orignumline = $rs->recordCount();
      foreach ($debet as $k=>$v)
      {
        $rs = $base->dbquery("SELECT * FROM gl_transdetail WHERE gltdid=$k AND gltid=$gltid");
        unset ($rec);
        $rec = array();
        if ($update_tgl != 'f')
        {
          $rec['trans_date'] = $this->get_var('trans_date',null);
        }
        $rec['coaid'] = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND coacode='".$coacode[$rs->fields['gltdid']]."'");
        if ($rec['coaid'] == '') die ('COA '.$coacode[$rs->fields['gltdid']].' tidak ada');
        $rec['detailnote'] = $detailnote[$rs->fields['gltdid']];
        if ((round($debet[$rs->fields['gltdid']],4) <> round($rs->fields['debet'],4)) || (round($credit[$rs->fields['gltdid']],4) <> round($rs->fields['credit'],4)))
        {
          $rec['debet'] = $debet[$rs->fields['gltdid']];
          $rec['credit'] = $credit[$rs->fields['gltdid']];
        }
        $sql = $base->db->getUpdateSQL($rs,$rec);
        if ($sql != '')
        {
          $sqli[] = $sql;
        }
       
        //$rs->moveNext();
      }

      $sqli[] = "ALTER TABLE gl_trans ENABLE TRIGGER gl_trans_tr";
      $sqli[] = "ALTER TABLE gl_trans ENABLE TRIGGER gl_trans_tr1";
      $sqli[] = "ALTER TABLE gl_trans ENABLE TRIGGER tfau_gl_trans";
      $sqli[] = "ALTER TABLE gl_trans ENABLE TRIGGER tfbu_gl_trans";
      $sqli[] = "ALTER TABLE gl_transdetail ENABLE TRIGGER gl_transdetail_tr";
      $sqli[] = "ALTER TABLE gl_transdetail ENABLE TRIGGER tfaiud_gl_transdetail";
      myprint_r($sqli);
      $base->db->debug = true;
      $ret = $base->array_trans_execute($sqli);
      $base->db->debug = false;

      //balance ledger tb
      loadclass('modules.accounting');
      $app = new Accounting($base, '_dummy');
      $app->Q['real'] = 'y'; //post or not
      $app->Q['year'] = $rsc->fields['tahun0'];
      $app->Q['month'] = $rsc->fields['bulan0'];
      //myprint_r($app->Q);
      $app->sub_balance_ledger_tb($base);
      if (($rsc->fields['tahun0'] <> $rsc->fields['tahun1']) || ($rsc->fields['bulan0'] <> $rsc->fields['bulan1']))
      {
        $app->Q['year'] = $rsc->fields['tahun1'];
        $app->Q['month'] = $rsc->fields['bulan1'];
        $app->sub_balance_ledger_tb($base);
      }
      //myprint_r($app->Q);


      
    }

    $tpl->Assign('ONE',$s);

    $this->tpl = $tpl;
  }/*}}}*/

    function sub_refresh_inventory_daily($base)
  {
    $tpl = $base->_get_tpl('one_var.html');

    # $base->db->debug = 1;

    $sql_gudang = "SELECT otoritas_d,kode_otoritas_d
                FROM mst_otoritas_d
                WHERE kode_otoritas_d IN (SELECT distinct kode_gk FROM gl_transdetail WHERE kode_gk IS NOT NULL) ORDER BY otoritas_d";
    $rg = $base->dbquery($sql_gudang);
    $combo_gudang = $rg->getMenu2('kode_gk',$this->get_var('kode_gk'),true,false,0,"class='textbox' id='kode_gk'");

    $startdate = $this->get_var('startdate',date('d-m-Y'));
    $enddate = $this->get_var('enddate',date('d-m-Y'));
    $process = $this->get_var('process',0);

    if ( $process == 1 )
    {
      $base->db->beginTrans();
      $start = $this->get_var('startdate');
      $end   = $this->get_var('enddate');
      $kode_gk = $this->get_var('kode_gk');
      $kode_brg = $this->get_var('kode_brg');

      $first = 0;

      if($kode_brg !='')
      {
          $kode_brg = explode(',',$kode_brg);
          foreach($kode_brg as $k=>$v)
          {
              if($first==0)$koma="";
              else $koma=",";

              $kode_brg_new .= $koma."'".$v."'";
              $first =1;
          }
      }

      if($first==1)
      {
        $ok = $base->dbquery(" SELECT refresh_inventory_daily('".date('Y-m-d',strtotime($start))."','".date('Y-m-d',strtotime($end))."',".$kode_gk.",ARRAY[".$kode_brg_new."])");
      }
      else if ( $kode_gk )
      {
        $ok = $base->dbquery(" SELECT refresh_inventory_daily('".date('Y-m-d',strtotime($start))."','".date('Y-m-d',strtotime($end))."',".$kode_gk.")");
      }
      else
      {
        $ok = $base->dbquery(" SELECT refresh_inventory_daily('".date('Y-m-d',strtotime($start))."','".date('Y-m-d',strtotime($end))."')");
      }

      if($base->db->debug == true || !$ok)
      {
          echo "<pre>";
          var_dump($base->db->errormsg());
          $base->db->rollbackTrans();
          die('DEBUG / ERROR');
      }
      else
      {
          $base->db->commitTrans();
          die("<script language='javascript'>alert('Proses Berhasil');window.location.replace('?mod=migrasi_panel&cmd=refresh_inventory_daily');</script>");
      }
    }
    $t = "<Center>
            <div class='general-container' style='width:500px;'>
                <form class='forms' method='post' name='frm' id='frm' action='?mod=migrasi_panel&cmd=refresh_inventory_daily'>
                    <input type='hidden' name='process' value='1' />
                    <header>Refresh Inventory Daily</header>
                    <div class='padding-10 form-bg'>
                       <fieldset style='text-align:left'>
                            <div>
                              <label class='float-fix'>Tanggal Awal</label>
                              <input class='float' style='width: 91%;' type='text' class='textbox' id='startdate' name='startdate' value='".$startdate."' size='11' maxlength='10'>
                                                    <span class='float fas fa-calendar append' style='margin-right: 10px;' onclick='return showCalendar('startdate', 'dd-mm-y')'></span>
                            </div>
                       </fieldset>
                       <fieldset style='text-align:left'>
                            <div>
                              <label class='float-fix'>Tanggal Akhir</label>
                                    <input class='float' style='width: 91%;' type='text' class='textbox' id='enddate' name='enddate' value='".$enddate."' size='11' maxlength='10'>
                                                    <span class='float fas fa-calendar append' style='margin-right: 10px;' onclick='return showCalendar('enddate', 'dd-mm-y')'></span>
                            </div>
                       </fieldset>
                       <fieldset style='text-align:left'>
                            <div>
                              <label>Gudang</label>
                               ".$combo_gudang."
                            </div>
                       </fieldset>
                       <fieldset style='text-align:left'>
                            <div>
                              <label>Kode Barang</label>
                              <input type='text' name='kode_brg' id='kode_brg'/>
                            </div>
                       </fieldset>
                    </div>
                    <footer>
                     <input type='submit' value='Eksekusi' id='btn_simpan' name='btn_simpan' class='btn btn-primary'/>
                    </footer>
                </form>
            </div>
          </center>";

    $tpl->Assign('ONE', $t);

    $this->tpl = $tpl;
    return $tpl;
  }

   function sub_replay_stock_id($base){

    $tpl = $base->_get_tpl('replay_stock_id.html');

    $rs_gudang = $base->dbQuery("SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
               FROM mst_otoritas_d b 
               ORDER BY b.otoritas_d ");

    $tpl->assign(array(
      'cb_gudang' => $rs_gudang->getMenu2('kode_gk','',true,false,1,'id="kode_gk"'),
    ));
    $this->tpl = $tpl;
  }

  function sub_act_replay_stok_gudang($base){

    $limit = $this->get_var('limit',50);

    $kode_gk = $this->get_var('kode_gk');
    #$base->db->debug = true;
      // $res = $base->dbQuery("SELECT a.kode_brg, b.nama_brg FROM (SELECT a.kode_brg
      //             FROM gl_transdetail a 
      //                 INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
      //                 INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
      //                 INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
      //             WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
      //             AND a.kode_gk=$kode_gk
      //             GROUP BY (a.kode_brg),(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
      //             HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <0) a
      //             INNER JOIN mst_barang b ON a.kode_brg=b.kode_brg
      //             GROUP BY a.kode_brg, b.nama_brg
      //             LIMIT $limit OFFSET 0");

    $res = $base->dbQuery("SELECT (a.kode_brg) as kode_brg,cc.nama_brg,round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa
                          FROM 
                          gl_transdetail a 
                              INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                              INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                              INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid AND ee.is_fixed_asset!='t')
                          WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                          AND a.kode_gk=$kode_gk
                          GROUP BY (a.kode_brg), a.reff_date,cc.nama_brg
                          HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <0
                          LIMIT $limit OFFSET 0");

    while(!$res->EOF){

      $this->Q['kode_brg'] = $res->fields['kode_brg'];

      $this->sub_act_replay_stock_id($base);
      $res->moveNext();
    }


  }

  function sub_act_replay_stock_id($base){

    $kode_gk = $this->get_var('kode_gk',0,'int');

    $kode_brg = trim($this->get_var('kode_brg','','txt'));

    // var_dump('reply id kode_barang : '.$kode_brg.'<br>');

    // $base->db->debug = true;

    $kode_satuan_default = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='".$kode_brg."'");
    
    $sql = "SELECT (a.kode_brg) as kode_brg
              ,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date,
              round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa
            FROM gl_transdetail a 
              INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
              INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
              INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
            WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
              AND a.kode_gk=$kode_gk AND a.kode_brg='$kode_brg'
            GROUP BY (a.kode_brg), a.reff_date
            HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <>0
            ORDER BY round(sum(a.vol*b.isikecil)::NUMERIC,4)";

    $rs = $base->dbQuery($sql);

    $data = array();
    while (!$rs->EOF) {
      if($rs->fields['volume_sisa'] > 0)
        $data['plus'][$rs->fields['reff_date1']] = $rs->fields;
      else
        $data['min'][$rs->fields['reff_date1']] = $rs->fields;

      $rs->movenext();
    }
    
    // $this->myprint_r($data['min']);
    ksort($data['plus']);
    // $this->myprint_r($data['plus']);

    if(count($data['min']) > 0)
    {
      $base->db->beginTrans();
      $ok = true;

      foreach ($data['min'] as $key => $val_min) {

        //ambil semua data yang menggunakan ED $val_min['reff_date'];
        $sql_min = "SELECT a.gltdid, a.vol*b.isikecil AS qty_movement
                      ,(CASE WHEN a.vol < 1 THEN 'move' ELSE 'source' END) AS tipe
                      , a.kode_brg, a.kode_gk, to_char(a.reff_date,'DD-MM-YYYY') as reff_date1
                    FROM gl_transdetail a, barang_satuan b
                    WHERE kode_gk=$kode_gk AND a.kode_brg='".$val_min['kode_brg']."' AND reff_date='".$val_min['reff_date']."'
                      AND reff_date NOTNULL AND a.kode_satuan NOTNULL
                      AND a.kode_satuan=b.kode_satuan AND a.kode_brg=b.kode_brg
                    ORDER BY qty_movement ASC, a.gltdid ASC
                    ";
        $rs_min = $base->dbQuery($sql_min);

        $stok_min = 0;
        $source_plus = false;
        $reff_date_plus = '';
        while (!$rs_min->EOF)
        {
          // $this->myprint_r($stok_min.'+'.$rs_min->fields['qty_movement']);
          $stok_min += $rs_min->fields['qty_movement'];

          if($rs_min->fields['tipe']=='source'){
            $source_plus = true;
            $reff_date_plus = $rs_min->fields['reff_date1'];
          }
          else
          {
            if($reff_date_plus!='' AND $rs_min->fields['reff_date1'] != $reff_date_plus AND $stok_min >= 0)
            {
              if($ok)
                $ok = $base->dbQuery("UPDATE gl_transdetail SET reff_date='".$reff_date_plus."' WHERE gltdid=".$rs_min->fields['gltdid']);
            }
          }
          //jika sudah minus maka harus dimapping ulang ke reff_id & reff_date ke record positif lainnya
          if($stok_min < 0)
          {
            $stok_plus = $sisa_split = 0;
            $ada_split = false;

            if(floatval($rs_min->fields['qty_movement']) < floatval($stok_min) AND $source_plus)
            {
              if($ok)
                $ok = $base->dbQuery("UPDATE gl_transdetail SET vol=".($rs_min->fields['qty_movement'] - $stok_min).", kode_satuan='$kode_satuan_default' WHERE gltdid=".$rs_min->fields['gltdid']);

              if($ok)
              {
                $ada_split = true;
                $stok_plus = $stok_min;
                $split_pertama = $stok_min;
              }
            }

            //looping untuk mencari row positif yg masih tersisa
            foreach ($data['plus'] as $key => $val_plus)
            {
              if($val_plus['volume_sisa'] <= 0)
                continue;

              if(!$ada_split)
                $stok_plus = $val_plus['volume_sisa'] + ($rs_min->fields['qty_movement']);
              else
                $stok_plus = $val_plus['volume_sisa'] + $stok_plus;

              /*
              jika record positif mencukupi maka update reff_id & reff_date sesuai data record positif sekarang
              else maka harus displit sebagian ke record positif sekarang & sebagian lg tuk record positif next
              */
              if($stok_plus >= 0)
              {
                if(!$ada_split)
                  {
                    if($ok)
                      $ok = $base->dbQuery("UPDATE gl_transdetail SET reff_date='".$val_plus['reff_date1']."', kode_satuan='$kode_satuan_default' WHERE gltdid=".$rs_min->fields['gltdid']);
                  }
                  else
                  {
                    $sisa_split = ($split_pertama < 0)? $split_pertama:$sisa_split;

                    if($ok)
                      $ok = $base->dbQuery("INSERT INTO gl_transdetail 
                                SELECT nextval('gl_transdetail_gltdid_seq') AS gltdid, gltid, coaid, 0 AS debet, 0 AS credit, detailnote, modify_id, 'now()' AS modify_time, create_id, 'now()' As create_time, bprid, trans_date, regpid, other_id, dccid, NULL AS reff_id, subid, 0 as debet_curr, 0 AS credit_curr, curr_rate,  't' AS is_fast_update, cf_group_id, ".($sisa_split)." AS vol, 
                                        kode_brg, kode_gk, coid, gttid, gttid_type, gttid_sub_type, '".$kode_satuan_default."' AS kode_satuan, other_date, other_code, reff_code, '".$val_plus['reff_date1']."' AS reff_date,other_reff_code, reff_kode_gk, other_value, other_subtotal, gcid, is_posted, other_text, log_data, conf_date, po_reff,null as reff_id_konsinyasi
                                FROM gl_transdetail WHERE gltdid=".$rs_min->fields['gltdid']);
                  }

                  //update jg record vol plus biar tidak dipakai terus terusan
                  if($ok)
                    $data['plus'][$key]['volume_sisa'] = $stok_plus;

                  break;
              }
              else
              {
                //jika blm split maka hanya update row, selain itu insert baru sesuai data parent kecuali vol ref_id & reff_date menyesuaikan, debet credit dibuat nol
                if(!$ada_split)
                {
                  if($ok)
                    $ok = $base->dbQuery("UPDATE gl_transdetail SET reff_date='".$val_plus['reff_date1']."', vol=".($val_plus['volume_sisa']*-1).", kode_satuan='$kode_satuan_default' WHERE gltdid=".$rs_min->fields['gltdid']);
                }
                else
                {
                  if($ok)
                    $ok = $base->dbQuery("INSERT INTO gl_transdetail 
                        SELECT nextval('gl_transdetail_gltdid_seq') AS gltdid, gltid, coaid, 0 AS debet, 0 AS credit, detailnote, modify_id, now() AS modify_time, create_id, now() As create_time, bprid, trans_date, regpid, other_id, dccid, NULL AS reff_id, subid, 0 as debet_curr, 0 AS credit_curr, curr_rate,  't' AS is_fast_update, cf_group_id, ".($val_plus['volume_sisa']*-1)." AS vol, 
                                kode_brg, kode_gk, coid, gttid, gttid_type, gttid_sub_type, '".$kode_satuan_default."' AS kode_satuan, other_date, other_code, reff_code, '".$val_plus['reff_date1']."' AS reff_date,other_reff_code, reff_kode_gk, other_value, other_subtotal, gcid, is_posted, other_text, log_data, conf_date, po_reff,null as reff_id_konsinyasi
                        FROM gl_transdetail WHERE gltdid=".$rs_min->fields['gltdid']);
                }

                $sisa_split = $stok_plus*1;
                $ada_split = true;

                //update jg record vol plus biar tidak dipakai terus terusan
                if($ok)
                  $data['plus'][$key]['volume_sisa'] = 0;
              }

              $split_pertama = 0;
            }//end foreach plus

            if($stok_plus >=0)
              $stok_min = 0;
            else
            {
              $base->db->rollbackTrans();
              echo"<br>Stok positif tidak mencukupi untuk item ".$rs_min->fields['kode_brg']." dan kode_gk=".$rs_min->fields['kode_gk']." Proses GAGAL.";
              $ok = false;
              break;
            }
          }

          // $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['".$val_min['kode_brg']."'])");

          $rs_min->movenext();
        }

      }//end foreach min

      if($ok) {
        $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['".$val_min['kode_brg']."'])");
      }

      if($base->db->debug) {
        $base->db->rollbackTrans();
        die("DEBUGCX");
      }

      if($stok_min==0 AND $ok)
      {
        $base->db->commitTrans();
        echo "<br>Proses update item ".$kode_brg." di gudang kode_gk=".$kode_gk." Berhasil.";
      }
      else
      {
        $base->db->rollbackTrans();
        echo "<br>Proses update item ".$kode_brg." di gudang kode_gk=".$kode_gk." GAGAL.";
      }
    }
    else
    {
      echo "<br>Qty minus pada item ".$kode_brg." kode_gk=".$kode_gk." tidak ditemukan !";
    }
  }

    function sub_list_stok_min_adj($base) {

    $tpl = $base->_get_tpl('list_stok_min_adj.html');

    $tpl->defineDynamicBlock('row');

    $kode_gk = $this->get_var('kode_gk');

    $tpl->assign(array(
      'nama_gudang' => $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=$kode_gk")
    ));

    // $base->db->debug=true;

    // $rs = $base->dbQuery("SELECT (a.kode_brg) as kode_brg,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date,
    //     round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa,cc.nama_brg
    // FROM gl_transdetail a 
    //     INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
    //     INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
    //     INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
    // WHERE a.bid = $bid AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL  
    //   AND a.kode_gk=$kode_gk and (a.bid)=('$bid')
    // GROUP BY (a.kode_brg), a.reff_date  ,cc.nama_brg   
    // HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) < 0
    // ORDER BY reff_date desc");

    // SELECT (a.kode_brg) as kode_brg,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date,
    // round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa
    // FROM 
    // gl_transdetail a 
    //     INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
    //     INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
    //     INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid AND ee.is_fixed_asset!='t')
    // WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
   
    // AND a.kode_gk=1
    // GROUP BY (a.kode_brg), a.reff_date
     
    // HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <0
    // ORDER BY reff_date desc   

    // $rs = $base->dbQuery("SELECT a.kode_brg, b.nama_brg FROM (SELECT a.kode_brg
    //             FROM gl_transdetail a 
    //                 INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
    //                 INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
    //                 INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid AND ee.is_fixed_asset!='t')
    //             WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
    //             AND a.kode_gk=$kode_gk
    //             GROUP BY (a.kode_brg),(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
    //             HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <0) a
    //             INNER JOIN mst_barang b ON a.kode_brg=b.kode_brg
    //             GROUP BY a.kode_brg, b.nama_brg");

    $rs = $base->dbQuery("SELECT (a.kode_brg) as kode_brg,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date,
                                round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa,cc.nama_brg
                                FROM 
                                gl_transdetail a 
                                    INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                                    INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                                    INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid AND ee.is_fixed_asset!='t')
                                WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                               
                                AND a.kode_gk=1
                                GROUP BY (a.kode_brg), a.reff_date,cc.nama_brg
                                 
                                HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <0
                                ORDER BY reff_date desc   ");

    $no=1;
    if($rs->EOF)
      {
        $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang('Tidak ada data')."</td></tr>");
      }
    while(!$rs->EOF){

      $tpl->assignDynamic('row',array(
        'no' => $no++,
        'kode_brg' => $rs->fields['kode_brg'],
        'nama_brg' => $rs->fields['nama_brg']
      ));

      $tpl->parseConcatDynamic('row');

      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }

  function sub_list_table_reset($base){
        $excel = $this->get_var('excel');
        if ($excel=='t'){
            $tpl      = $base->_get_tpl('list_table_reset_xls.html');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_table_reset.'.xls);
        }else{
            $tpl = $base->_get_tpl("list_table_reset.html");
        }
        $tpl->defineDynamicBlock(array('row'));

        $nama = $this->get_var('nama');
        $tpl->assign('nama',$nama);
        if ($nama) $addsql = " WHERE lower(nama) like lower('%".$nama."%')";

        $rs = $base->dbQuery("SELECT * FROM list_table_reset ".$addsql." ORDER BY nama");

        $no=1;
        if($rs->EOF) $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang('Tidak ada data')."</td></tr>");
        while(!$rs->EOF){
              $tpl->assignDynamic('row',array(
                'no' => $no++,
                'nama' => $rs->fields['nama'],
                'ket' => $rs->fields['ket'],
                'ltrid' => $rs->fields['ltrid'],
                'log' => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".($rs->fields['modify_id'] == '' ? $rs->fields['create_id'] : $rs->fields['modify_id']))." (".date('d-m-Y H:i',strtotime(($rs->fields['modify_time'] == '' ? $rs->fields['create_time'] : $rs->fields['modify_time']))).")",
              ));
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
        }
        $this->tpl = $tpl;
  }

  function sub_add_list_table_reset($base){
        $tpl = $base->_get_tpl("add_list_table_reset.html");
        $ltrid = $this->get_var('ltrid',0);

        $rs = $base->dbQuery("SELECT * FROM list_table_reset WHERE ltrid = ".$ltrid);

        $tpl->assign(array(
                'nama' => $rs->fields['nama'],
                'ket' => $rs->fields['ket'],
                'ltrid' => $rs->fields['ltrid'],
        ));

        $this->tpl = $tpl;
  }

  function sub_act_list_table_reset($base){
        $ltrid = $this->get_var('ltrid',0);
        $nama = $this->get_var('nama');                
        $ket = $this->get_var('ket');                

        if ($ltrid!=0) {
                $ok = $base->dbQuery("UPDATE list_table_reset SET nama = '".$nama."',ket='".$ket."',modify_id=".$this->S['userdata']->pid.",modify_time='NOW()' WHERE ltrid = ".$ltrid);
        }else{
                $cek = $base->dbGetOne("SELECT ltrid FROM list_table_reset WHERE lower(nama) = '".strtolower($nama)."'");
                if($cek){
                  die('<script>alert("Data Gagal Ditambahkan/Rubah. Nama table sudah berada dalam list.");window.opener.location.reload();window.close();</script>');    
                }else{
                  $ok = $base->dbQuery("INSERT INTO list_table_reset (nama,ket,create_id,create_time,modify_id,modify_time) VALUES ('".$nama."','".$ket."',".$this->S['userdata']->pid.",'NOW()',".$this->S['userdata']->pid.",'NOW()')");
                }
        }

        if ($ok) {
                die('<script>alert("Data Berhasil Ditambahkan/Rubah");window.opener.location.reload();window.close();</script>');
        }else{
                die('<script>alert("Data Gagal Ditambahkan/Rubah");window.opener.location.reload();window.close();</script>');
        }
  }

  function sub_hide_unhide($base){
        $tpl = $base->_get_tpl("hide_unhide.html");

        $data = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_reset_menu'");

        $tpl->assign(array(
                'chk' => $data == 't' ? 'checked' : '',
        ));

        $act = $this->get_var('act');
        $chk = $this->get_var('chk');

        if ($act) {
                $ok = $base->dbquery("UPDATE configs_rs SET data = '".$chk."' WHERE confname = 'show_reset_menu'");
                if ($ok) {
                        die('<script>alert("Data Berhasil Diupdate");location.replace(\'?mod=migrasi_panel&cmd=hide_unhide&\');</script>');          
                }
        }

        $this->tpl = $tpl;
  }

  function sub_reset($base){
        $tpl = $base->_get_tpl("reset.html");

        $show = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_reset_menu'");

        $tpl->assign(array(
                'disp' => $show == 't' ? '' : 'none',
                'disp_notif' => $show != 't' ? '' : 'none',
                'url' => $base->kcfg['url'],
                'basedir' => $base->kcfg['basedir'],
                'dbhost' => $base->kcfg['dbhost'],
                'dbname' => $base->kcfg['dbname'],
                'dbport' => $base->kcfg['dbport'],
        ));

        $this->tpl = $tpl;     
  }

  function sub_monitoring_wacc_search($base) /*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('monitoring_wacc_search.html');
    $cari     = $this->get_var('search');
    $xls      = $this->get_var('xls');
    $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
    $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
    $brg      = trim($this->get_var('brg'));
    $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item','notype'));
    $itemnya[$item] = 'checked';
    $transfer = $this->get_var('transfer','yes');
    $kat_brg = $this->get_var('kat_brg', '');
    $gol = $this->get_var('gol', '');
    //echo ("INI $transfer");
    
    $tpl->assign('POPUP','');
    if($xls=='yes'){
      $tpl->assign('POPUP',"<script language=\"javascript\">window.location.replace('print.php?mod=migrasi_panel_nh&cmd=monitoring_wacc_list&kat_brg=".$kat_brg."&gol=".$gol."&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }

    if($cari!=''){
      if (($brg=='') && ($gol=='') && ($kat_brg==''))
      {
        die("<script>alert('Harap mengisi salah satu dari kode barang atau kode gudang atau kategori barang atau Jenis Barang!');
            window.location.replace('index.php?mod=migrasi_panel&cmd=monitoring_wacc_search')
          </script>");
      }
      $tpl->assign('POPUP',"<script language=\"javascript\">popFullScreen('print.php?mod=migrasi_panel_nh&cmd=monitoring_wacc_list&kat_brg=".$kat_brg."&gol=".$gol."&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }

    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);

    $sql_katbrg = "select kel_brg,kel_brg from mst_kel_brg WHERE is_fixed_asset IS NOT TRUE AND is_consignee IS NOT TRUE ORDER BY kel_brg";
    $rs_katbrg=$base->dbQuery($sql_katbrg); 
   	$cb_katbrg = $rs_katbrg->getMenu2('kat_brg',$kat_brg,true,0,true,'class="textbox" id="kat_brg" ');

    $tpl->assign(array(
      'TITLE'     => $base->getLang("Laporan Monitoring WACC"),
      'tanggal'   => $base->getLang("Tgl. Transaksi"),
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'Cari_dasar'  => $base->getLang("Cari Berdasarkan"),
      'Kode Item'   => $base->getLang("Kode Item"),
      'Item Type'   => $base->getLang("Tipe Item"),
      'brg'         => $brg,
      'brg2'        => $brg2,
      'notype'        => $itemnya['notype'],
      'type'        => $itemnya['type'],
      'Departement' => $base->getLang("Bagian"),
      'IRT'       => $base->getLang("Include Room Transfer"),
      'VTRANSFER'   => ($transfer=='yes')?"checked='checked'":"",
      'GOL2'			  => $base->getLang('Tampilkan'),
      'CB_KATBRG'       => $cb_katbrg,//icep
      'CB_GOL2'		  => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox' id='gol'"),
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_monitoring_wacc_list($base)
{
    // if ($_SESSION['userdata']->pid == '1') $base->db->debug = true;
    $xls      = $this->get_var('xls');

    $tgl1   = trim($this->get_var('tgl1', date('d-m-Y')));
    $tgl2     = trim($this->get_var('tgl2', date('d-m-Y')));

    $brg      = trim($this->get_var('brg'));
    $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item', 'notype'));
    $kode_gk  = trim($this->get_var('kode_gk'));
    $kel_brg  = trim($this->get_var('kel_brg'));
    $coaid    = trim($this->get_var('coaid'));
    $transfer = $this->get_var('transfer', '');
    $kat_brg = $this->get_var('kat_brg', '');
    $gol = $this->get_var('gol', '');

    if ($this->get_var('xls') == 'yes') {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=monitoring_wacc.xls');
        $tpl = $base->_get_tpl('monitoring_wacc_list_excel.html');
    } else {
        $tpl = $base->_get_tpl('monitoring_wacc_list.html');
    }
    $arr = $this->Q;
    foreach ($arr as $k => $v) {
        $vnya = $v;
        if ($k == 'xls') $vnya = 'yes';
        $link_excel .= "&" . $k . "=" . $vnya;
    }
    $save_to_excel = 'print.php?' . $link_excel;
    $tpl->assign(array(
        'URL_excel' => $save_to_excel,
    ));
    $tpl->defineDynamicBlock('row');

    //declare variabel
    $tpl->assign(array(
        'MOVREP'   => $base->getLang('Laporan Monitoring WACC'),
        'TGL1'     => $tgl1,
        'TGL2'     => $tgl2,
        'MOVEDATE'   => $base->getLang('Tgl. Matusai'),
        'REFNO'      => $base->getLang('No Reff.'),
        'TRANSTYPE'  => $base->getLang('Tipe Transaksi'),
        'BATCH'      => $base->getLang('Batch'),
        'EXPDATE'    => $base->getLang('Tgl. Kadaluarsa'),
        'UOM'        => $base->getLang('Satuan'),
        'WACOST'     => $base->getLang('Harga Rata - Rata'),
        'FROM'       => $base->getLang('Dari'),
        'TO'         => $base->getlang('To'),
        'OUT'        => $base->getLang('Jmlh. Keluar'),
        'IN'         => $base->getLang('Jmlh. Masuk'),
        'AMOUNT'     => $base->getLang('Nominal'),
        'AMOUNT OUT' => $base->getLang('Nominal Keluar'),
        'AMOUNT IN'  => $base->getLang('Nominal Masuk'),
        'QTY'        => $base->getLang('Jumlah'),
        'FUNGSI'     => $base->getLang('Fungsi'),
        'Tutup'      => $base->getLang('Tutup'),
        'OTHER_REFNO' => $base->getLang('No Reff. Other'),
        'SID'        => MYSID
    ));


    $addsql = '';
    if ($brg != '') {
        $addsql .= " AND b.kode_brg='$brg'";
        $nama_brg = $base->dbgetone("SELECT nama_brg FROM mst_barang WHERE kode_brg = '" . $brg . "'");

        $tpl->assign(array(
            'BARANG'    => $brg . ' - ' . $nama_brg,
        ));
    } 

    if ($transfer != 'yes') {
      $addsql .= " AND b.gttid <> 52";
    }

    if($kat_brg !=''){
      $addsql = " AND i.kel_brg = '".$kat_brg."'";
      $coainvs = $base->dbGetOne("SELECT coa_inv FROM mst_kel_brg WHERE kel_brg = '".$kat_brg."' ");
      $addsql .= " AND i.coa_inv = $coainvs ";
		}

    // pakai kondisi untuk buat saldo awal, yg lebih kecil dari awal periode mesti di group sebagai saldo awal
    $sql = "WITH ranked_trans AS (
        SELECT 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' 
                THEN DATE('" . $tgl1 . "') - interval '1 day' 
                ELSE a.trans_date END) as mytrans_date,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.reff_code END) as myreff_code,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.other_reff_code END) as myother_reff_code,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN 'Saldo Awal' ELSE d.typename END) as mytypename, 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.reff_date END) as myexp_date,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE c.kode_satuan END) as mykode_satuan, 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.kode_gk END) as mykode_gk,

            b.kode_brg,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE 
                (CASE WHEN b.gttid = 20 THEN f.otoritas_d 
                    WHEN b.vol < 0 THEN f.otoritas_d 
                    WHEN b.gttid = 52 THEN g.otoritas_d 
                    WHEN b.gttid = 5 THEN 'SUPP : '||h.nama_supp 
                    ELSE '' END)
            END) as myfrom,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE 
                (CASE WHEN b.gttid = 20 THEN '' 
                    WHEN b.vol > 0 THEN f.otoritas_d 
                    WHEN b.gttid IN (52,59) THEN g.otoritas_d 
                    WHEN b.gttid = 10 THEN 'PS : '||b.other_reff_code
                    ELSE '' END)
            END) as myto,

            ROUND(SUM(b.vol * e.isikecil)) as vol,
            SUM(b.debet - b.credit) as amount,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.create_id END) AS user,

            a.trans_date,

            ROW_NUMBER() OVER (
                PARTITION BY b.kode_brg
                ORDER BY a.trans_date DESC, b.gltid DESC
            ) as rn

        FROM gl_trans a
            JOIN gl_transdetail b ON a.gltid = b.gltid
            JOIN mst_otoritas_d f ON b.kode_gk = f.kode_otoritas_d
            LEFT JOIN mst_otoritas_d g ON b.reff_kode_gk = g.kode_otoritas_d AND b.gttid IN (52,59)
            LEFT JOIN mst_supplier h ON b.gttid = 5 AND b.coid = h.coid
            JOIN barang_satuan e ON b.kode_brg = e.kode_brg AND b.kode_satuan = e.kode_satuan
            JOIN mst_barang c ON b.kode_brg = c.kode_brg
            INNER JOIN mst_kel_brg i ON (i.kel_brg = c.kel_brg AND i.coa_inv = b.coaid)
            JOIN gl_transtype d ON COALESCE(b.gttid, a.gttid) = d.gttid

        WHERE DATE(a.trans_date) <= '" . $tgl2 . "'
            AND b.kode_brg IS NOT NULL
            AND b.kode_gk IS NOT NULL
            AND b.kode_satuan IS NOT NULL
            AND b.reff_date IS NOT NULL
            " . $addsql . "   
        GROUP BY 
            mytrans_date, myreff_code, myother_reff_code, mytypename, myexp_date,
            mykode_satuan, myfrom, myto, mykode_gk,
            b.kode_brg,
            a.trans_date,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.create_id END),
            b.gltid
    )

    SELECT *
    FROM ranked_trans
    WHERE rn = 1
      and amount <> 0
    ORDER BY kode_brg ASC";

    $rs = $base->dbquery($sql);
    $tpl->assign('PREVNEXT', "");
    $d = new dateparse;

    $totvol = 0;
    $totamount = 0;
    $adadetail = false;

    // kalau row pertama adalah saldo awal
    if ($rs->fields['mytypename'] == 'Saldo Awal') {
        $tpl->assign(array(
            'VVOLAWAL'    => $this->format_money($base, $rs->fields['vol']),
            'VSALDOAWAL'  => $this->format_money($base, $rs->fields['amount']),
        ));
        $totvol += $rs->fields['vol'];
        $totamount += $rs->fields['amount'];
        $rs->movenext();
    } else // kalau ngga ada saldo awal
    {
        $tpl->assign(array(
            'VVOLAWAL'    => $this->format_money($base, 0),
            'VSALDOAWAL'  => $this->format_money($base, 0),
        ));
    }

    // kalau row berikutnya kosong
    if ($rs->EOF)
        $tpl->assign('row', '');

    // kalau ada row berikutnya
    while (!$rs->EOF) {
        if ($rs->fields['mytypename'] == 'Inventory Return From Patient') {
            $gltid    = $base->dbgetone("SELECT gltid 
                                       FROM gl_transdetail 
                                       WHERE gttid=55 
                                       AND reff_code = '" . $rs->fields['myreff_code'] . "'");

            $no_resep = $base->dbgetone("SELECT other_reff_code 
                                       FROM gl_transdetail 
                                       WHERE gltid = '" . $gltid . "' 
                                       AND other_reff_code is not null");

            $rs->fields['mytypename'] = "Inventory Return From Patient <b>( No. Resep : " . $no_resep . " )</b>";
        }

        $is_excel = ($this->get_var('xls') == 'yes');
        $tpl->assignDynamic('row', array(
            'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['mytrans_date']),
            'VREFNO'      => $rs->fields['myreff_code'],
            'VUSER'       => ($rs->fields['user'] != '') ? $base->dbgetone("SELECT name_real FROM person WHERE pid = '" . $rs->fields['user'] . "'") : '',
            'VTRANSTYPE'  => $rs->fields['mytypename'],
            'VEXPDATE'    => $d->dbtstamp2string($rs->fields['myexp_date']),

            'VUOM'        => $rs->fields['mykode_satuan'],
            'VWACOST'     => ($is_excel)
                ? number_format(abs($rs->fields['amount']) / abs($rs->fields['vol']), 0, '', '')
                : $this->format_money($base, abs($rs->fields['amount']) / abs($rs->fields['vol'])),

            'VFROM'       => $rs->fields['myfrom'],
            'VTO'         => $rs->fields['myto'],

            'VOUT'        => ($rs->fields['vol'] < 0) ? abs($rs->fields['vol']) : '',
            'VAMOUNT_OUT' => ($rs->fields['vol'] < 0)
                ? ($is_excel ? number_format(abs($rs->fields['amount']), 0, '', '')
                    : $this->format_money($base, abs($rs->fields['amount'])))
                : '',

            'VIN'         => ($rs->fields['vol'] > 0) ? $rs->fields['vol'] : '',
            'VAMOUNT_IN'  => ($rs->fields['vol'] > 0)
                ? ($is_excel ? number_format($rs->fields['amount'], 0, '', '')
                    : $this->format_money($base, $rs->fields['amount']))
                : '',
            'VKODE_BRG'   => $rs->fields['kode_brg'],
            'VOTHER_REFNO' => $rs->fields['myother_reff_code'],
        ));
        $tpl->parseConcatDynamic('row');

        $rs->movenext();
    }

    $tpl->assign(array(
      'VVOLAKHIR'    => $totvol,
      'VSALDOAKHIR'  => $this->format_money($base, $totamount),
    ));

    $this->tpl = $tpl;
  }

  function sub_migrasi_data($base){
        $tpl = $base->_get_tpl("migrasi_data.html");
        $act = $this->get_var('act');
        $ceklis = $this->get_var('ceklis');
        if ($act == 't') {
          // $this->myprint_r($ceklis);
          $del = $base->dbquery("TRUNCATE tdl_migrasi");
          foreach ($ceklis as $k => $v) {
            $in = $base->dbquery("INSERT INTO tdl_migrasi (no) VALUES (".$v.")");
          }
          die("<script language='javascript'>window.location.replace('?mod=migrasi_panel&cmd=migrasi_data');</script>");
        }

        for($i=0;$i<86;$i++){
          $tpl->assign(array(
            "ceklis".$i => '',
            "status".$i => '<span class="label2 label2-danger">UNFINISHED</span>',
          ));
        }
        $rs = $base->dbquery("SELECT * FROM tdl_migrasi");
        while (!$rs->EOF) {
          $tpl->assign(array(
            "ceklis".$rs->fields['no'] => 'checked',
            "status".$rs->fields['no'] => '<span class="label2 label2-success">FINISHED</span>',
          ));
          $rs->moveNext();
        }

        $jml = $base->dbGetOne("SELECT count(tdl_id) FROM tdl_migrasi");
        $persen = ($jml/85)*100;
        if ($persen <= 40) {
          $cls = 'danger';
        }elseif ($persen > 40 && $persen <= 70) {
          $cls = 'warning';
        }elseif ($persen > 70 && $persen <= 99) {
          $cls = 'success';
        }elseif ($persen > 99) {
          $cls = 'primary';
        }else{
          $cls = '';
        }
        $tpl->assign(array(
            "persen" => round($persen),
            'cls'   => $cls,
        ));


        $this->tpl = $tpl;     
  }

  function sub_con_main($base){
        $main = $this->get_var('main');

        $tpl = $base->_get_tpl("con_main.html");

        //config
        $rfile = '/var/www/php56/master/latest/teramedik/migrasi/config/config.inc.php';
        $sqlx = @file($rfile) or die('File SQL tidak ditemukan');
        $sqls = implode('',$sqlx);
        // $conf = $this->myprint_r($sqls);
        //config

        //main
        $rfile2 = '/var/www/php56/master/latest/teramedik/migrasi/config/main.inc.php';
        $sqlx2 = @file($rfile2) or die('File SQL tidak ditemukan');
        $sqls2 = implode('',$sqlx2);
        // $main = $this->myprint_r($sqls2);
        //main

        $tpl->assign(array(
            'isi' => $main == 't' ? nl2br($sqls2) : nl2br($sqls),
            'title' => $main == 't' ? 'main.inc.php' : 'config.inc.php',
            'url' => $base->kcfg['url'],
            'basedir' => $base->kcfg['basedir'],
            'dbhost' => $base->kcfg['dbhost'],
            'dbname' => $base->kcfg['dbname'],
            'dbport' => $base->kcfg['dbport'],
        ));

        $this->tpl = $tpl;      
  }
  /*==================== END FIX TOOLS ==============*/

  function sub_list_migrasi_ar($base)
  {
      $tpl = $base->_get_tpl('list_migrasi_ar.html');

      $tpl->defineDynamicBlock('row');

      $rs = $base->dbquery("select c.ifirm_name , a.mydate , a.duedate , a.invoice_num , b.pid , b.nama_pasien , b.amount , b.amount_settled , b.keterangan 
                            from gl_ap_ar a
                            join gl_ar_detail b on a.gaaid =b.gaaid 
                            left join insurance_firm c on a.coid =c.ifirm_id 
                            where a.mytype =105
                            order by a.gaaid");

      if($rs->EOF)
        $tpl->assign('row','<tr><td colspan="8">Data tidak ditemukan</td></tr>');

      while (!$rs->EOF)
      {
          $tpl->assignDynamic('row',[
              'penjamin' => $rs->fields['ifirm_name'],
              'tgl_invoice' => date('d-m-Y',strtotime($rs->fields['mydate'])),
              'no_invoice' => $rs->fields['invoice_num'],
              'norm' => $rs->fields['pid'],
              'nama_pasien' => $rs->fields['nama_pasien'],
              'nominal' => number_format($rs->fields['amount'],0,',','.'),
              'duedate' => date('d-m-Y',strtotime($rs->fields['duedate'])),
              'keterangan' => $rs->fields['keterangan']
          ]);

          $tpl->parseConcatDynamic('row');
          $rs->moveNext();
      }

      $this->tpl = $tpl;
  }


  function sub_reset_mobile($base){
        $tpl = $base->_get_tpl("reset_mobile.html");

        $show = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_reset_menu'");

        $tpl->assign(array(
                'disp' => $show == 't' ? '' : 'none',
                'disp_notif' => $show != 't' ? '' : 'none',
                'url' => $base->kcfg['url'],
                'basedir' => $base->kcfg['basedir'],
                'dbhost' => $base->kcfg['dbhost'],
                'dbname' => $base->kcfg['dbname'],
                'dbport' => $base->kcfg['dbport'],
        ));

        $this->tpl = $tpl;     
  }

  function sub_resetMobile($base)
  {
      $username = $this->get_var('username');
      $pass     = $this->get_var('pass');

      $cek = $base->dbGetOne("SELECT login_id FROM web_users WHERE login_name = '".$username."' and login_pass = '".md5($pass)."'");
      if($cek){
        $req = $this->mobileRequest('/push/resetall', '', false);
        if($req){
          $log['username'] = $this->S['userdata']->login_name;
          $log['login_id'] = $this->S['userdata']->pid;
          $log['tanggal'] = 'now()';
          $log['alasan'] = $this->get_var('alasan');
          $rs = $base->dbQuery("SELECT * FROM log_reset_mobile WHERE 1=2");
          $sqli = $base->db->getInsertSQL($rs,$log);
          $ok = $base->dbQuery($sqli);

          $del = $base->dbQuery("DELETE FROM mobile_app_upload_v2");

          $data['status'] = 1;
          $data['messages'] = 'OK';
          die(json_encode($data));
        }
      }else{
        $data['status'] = 0;
        $data['messages'] = 'Gagal';
        die(json_encode($data));
      }
  }

  function sub_update_ppn_config($base){
      $tpl = $base->_get_tpl("update_ppn_config.html");

      $tpl->assign(array(
          'url' => $base->kcfg['url'],
          'basedir' => $base->kcfg['basedir'],
          'dbhost' => $base->kcfg['dbhost'],
          'dbname' => $base->kcfg['dbname'],
          'dbport' => $base->kcfg['dbport'],
          'ppn_keluaran' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ppn_keluaran'"),
      ));

      $this->tpl = $tpl;     
  }

  function sub_update_ppn_config_act ($base)
  {
    $base->db->debug = false;
    $username = $this->get_var('username', '', 'txt');
    $pass     = $this->get_var('pass', '', 'txt');
    $update_harga = $this->get_var('update_harga','', 'txt'); 
    $tgl_update = $this->get_var('tgl_update','', 'txt'); 
    $is_periode_tarif = $this->get_var('is_periode_tarif','', 'txt'); 
    $ppn_beli = $this->get_var('ppn_beli','', 'txt'); 
    $ppn_rj = $this->get_var('ppn_rj', '','txt');

    $cek = $base->dbGetOne("SELECT login_id FROM web_users WHERE login_name = '".$username."' and login_pass = '".md5($pass)."'");

    if($cek){
      $ppn     = $this->get_var('ppn', '', 'txt');

      if($is_periode_tarif == 't'){
        $table = ", (select max(periode_start) as periode_start from periode_tarif WHERE periode_start<='".$tgl_update." 00:00:00' and is_active='t') c";
        $where = " and a.periode_start >=c.periode_start";
        $table2 = ",(select max(periode_start) as periode_start from periode_tarif where periode_start<='".$tgl_update." 00:00:00' and is_active='t') c";
        $where2 = " and mst_harga_perusahaan.periode_start >=c.periode_start";
      }else{
        $table = '';
        $where = '';
        $table2 = '';
        $where2 = '';
      }

      if($ppn_rj == '1'){
        $addPPNrj = '(case when persenop <> 0 then '.$ppn.' else 0 end)';
      }elseif($ppn_rj == '2'){
        $addPPNrj = $ppn;
      }


      $sqli[] = "UPDATE configs SET is_show='false' WHERE confname='persen_harga_dasar'";
      $sqli[] = "UPDATE configs_rs SET is_show='false' WHERE confname='is_tax'";

      if($ppn_beli=='t'){
        $sqli[] = "UPDATE configs SET data = '".$ppn."' WHERE confname='persenhargabeli'";
        $sqli[] = "UPDATE mst_barang set persenhna=".$ppn.", hna=harga_beli*1.".$ppn.", persenop=".$addPPNrj." WHERE persenhna <>".$ppn."";
        $sqli[] = "INSERT INTO auth_history (autid, pid, autgid, description, modify_id, create_id)
                    SELECT 3, 1, 2, a.kode_brg||'::'||a.nama_brg||' '||'Update PPN ".$ppn."%', 1, 1
                    FROM mst_barang a
                    WHERE a.persenhna = ".$ppn."";
      }else{
        $sqli[] = "UPDATE mst_barang set persenop=".$addPPNrj." WHERE persenop <>".$ppn."";
        $sqli[] = "INSERT INTO auth_history (autid, pid, autgid, description, modify_id, create_id)
                    SELECT 3, 1, 2, a.kode_brg||'::'||a.nama_brg||' '||'Update PPN ".$ppn."%', 1, 1
                    FROM mst_barang a
                    WHERE a.persenop = ".$ppn."";
      }

      $cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
      $cek_ppn_ip = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");

      if ($cek_ppn_op == 't'){
        $addSELPPNOP = 'b.persenop';
      }else{
        $addSELPPNOP = '0';
      }

      if ($cek_ppn_ip == 't'){
        $addSELPPNIP = 'b.persenip';
      }else{
        $addSELPPNIP = '0';
      }

      if($update_harga == 't'){
        $sqli[] = "INSERT INTO mst_harga_perusahaan_history                 
                      SELECT a.*, 
                            ROUND(
                                CASE 
                                    WHEN a.hcid = 0 
                                    THEN (b.hna * (a.margin_persen + 100) / 100 * (100 + $addSELPPNOP) / 100) 
                                    ELSE (b.hna * (a.margin_persen + 100) / 100 * (100 + $addSELPPNIP) / 100) 
                                END
                            ) AS selling_new, 
                            1 as create_id_edit , now() as create_time_edit                
                          ,b.hna as hna_new, a.margin_persen as margin_persen_new, b.hna*a.margin_persen/100 as margin_rp_new, 0 as gltid             
                          FROM mst_harga_perusahaan a, mst_barang b $table
                      WHERE a.kode_brg =b.kode_brg $where";
        $sqli[] = "UPDATE mst_harga_perusahaan set
                        hna=b.hna,             
                        selling = ROUND(
                            CASE 
                                WHEN mst_harga_perusahaan.hcid = 0 
                                THEN (b.hna * (mst_harga_perusahaan.margin_persen + 100) / 100 * (100 + $addSELPPNOP) / 100) 
                                ELSE (b.hna * (mst_harga_perusahaan.margin_persen + 100) / 100 * (100 + $addSELPPNIP) / 100) 
                            END
                        ),        
                        margin_rp =b.hna*mst_harga_perusahaan.margin_persen/100, modify_id = 1, modify_time = now()           
                    FROM mst_barang b $table2                
                    WHERE mst_harga_perusahaan.kode_brg =b.kode_brg $where2";
      }

      $base->array_trans_execute($sqli,$base->db->debug);
      $data = [
          'status' => 1,
          'messages' => 'OK',
      ];
      die(json_encode($data));
    }else{
      $data['status'] = 0;
      $data['messages'] = 'Otorisasi Gagal';
      die(json_encode($data));
    }
  }

}
