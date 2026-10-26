<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class MasterData extends Modules
{
  var $tpl     = "";
  var $modname = "Master Data";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function masterdata(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','masterdata');
    $this->info_rs($base,$tpl);	
    $this->tpl =& $tpl;
	}/*}}}*/

  function sub_masterdata_menu($base){
  	//note bila mencari menu yg di komen / hide ada di fungsi sub_masterdata_menu_old
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $cek_cp = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 904");
    $is_new_menu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_new_menu'");

		if ($is_new_menu == 't') {
			$menus = array(
				$base->getLang('Data Pegawai')=>array('akses_aplikasi.png',array( 
					$base->getLang('Daftar Pegawai (Selain Dokter)')=>array('akses_aplikasi.png',array( 
						$base->getLang('Daftar Pegawai') => '?mod=nurse_list&' . MYSID,
			            $base->getLang('Tambah Data Pegawai') => '?mod=nurse_assign&act=add&' . MYSID,
					)),
					$base->getLang('Data Dokter')=>array('akses_aplikasi.png',array( 
						$base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
				        $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
				        $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
					)),
				)),
				$base->getLang('Akses Aplikasi')=>array('akses_aplikasi.png',array( 
					$base->getLang('Group Akses') => '?mod=masterdata_group&cmd=list_group&' . MYSID,
	        $base->getLang('User Akses') => '?mod=masterdata_user&cmd=list_user&' . MYSID,
					$base->getLang('Otorisasi Akses') => '?mod=otorisasi&' . MYSID,
	        $base->getLang('Akses User Login') => '?mod=user_login&cmd=list_login&' . MYSID,
				)),
				$base->getLang('Database')=>array('database.png',array( 
					$base->getLang('Penjamin')=>array('insurance.png',array( 
						$base->getLang('Daftar Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . MYSID,
						$base->getLang('Daftar TPA') => '?mod=penjamin&cmd=list_tpa&' . MYSID,
						$base->getLang('Daftar Asuransi') => '?mod=penjamin&cmd=list_tpa_insurance&' . MYSID,
						$base->getLang('Daftar Perusahan') => '?mod=penjamin&cmd=list_corporate_insurance&' . MYSID,
						$base->getLang('Setup COA Master Penjamin') => '?mod=penjamin&cmd=penjamin_setup_coa&' . MYSID,
			     	$base->getLang('Setup Diskon & Promo')  					=> '?mod=promo_tarif&' . MYSID,
						$base->getLang('Laporan Monitoring Perusahaan Dan Corporate Insurance') => '?mod=penjamin&cmd=penjamin_verifikasi_list&' . MYSID,
					)),
					//B: JKN Mobile 2.0
					//$base->getLang('Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
					$base->getLang('Departemen') => array('setup.png',
						array(
							$base->getLang('Data Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
							$base->getLang('Data Sub Spesialis') => '?mod=poly_list_sub_spesialis&' . MYSID,
							$base->getLang('Data Report Medis') => '?mod=poly_ctrl&cmd=poly_dept_group_list&' . MYSID,
						),
					),
					//E: JKN Mobile 2.0
					$base->getLang('Gudang') => '?mod=gudang_list&' . MYSID,
					$base->getLang('Diagnosa (NCP)') => array('setup.png',array(
						$base->getLang('diagnosa keperawatan (NCP)')	=> '?mod=masterdata_ruprak&cmd=diagnosa_keperawatan&' . MYSID,
						$base->getLang('Diagnosa Gizi (NCP)') 			=> '?mod=masterdata_ruprak&cmd=diagnosa_gizi&' . MYSID,
					)),
					$base->getLang('Data Pendaftaran') => array('setup.png',array(
    				$base->getLang('Master Pekerjaan') 				=> '?mod=masterdata_pekerjaan&' . MYSID,
    				$base->getLang('Master Pendidikan') 			=> '?mod=masterdata_pendidikan&' . MYSID,
        		$base->getLang('Master Suku Bangsa') 			=> '?mod=masterdata_suku_bangsa&' . MYSID,
    				$base->getLang('Data Perujuk (Luar RS)')		=> '?mod=perujuk_luar&cmd=daftar_perujuk_luar&' . MYSID,
    				$base->getLang('Status Pasien (Blacklist)')		=> '?mod=blacklist&cmd=list&' . MYSID,
        			$base->getLang('Wilayah Alamat Domisili') => array('setup.png',array(
        				$base->getLang('Propinsi') 						=> '?mod=region&cmd=daftar_propinsi&' . MYSID,
        				$base->getLang('Kabupaten/Kota') 						=> '?mod=region&cmd=daftar_kabupaten&' . MYSID,
        				$base->getLang('Kecamatan') 						=> '?mod=region&cmd=daftar_kecamatan&' . MYSID,
        				$base->getLang('Kelurahan') 						=> '?mod=region&cmd=daftar_kelurahan&' . MYSID,
        			)),
						$base->getLang('Status Pulang Pasien') => '?mod=discharge_status&' . MYSID,
						$base->getLang('Master Specialist') => '?mod=specialist&cmd=list_specialist&' . MYSID,
        	)),
        	$base->getLang('Master Tenaga Medis') 			=> '?mod=masterdata_tenaga_medis&' . MYSID,
        	$base->getLang('Master Grouping ina-CBG')		=> '?mod=masterdata_ruprak&cmd=list_mst_grouping_incbgs&' . MYSID,
        	$base->getLang('Master Alat Penunjang')			=> '?mod=masterdata_ruprak&cmd=list_mst_alat_penunjang&' . MYSID,
        	$base->getLang('Lokasi Plasma') 				=> '?mod=masterdata_plasma&cmd=dept_lokasi_plasma&' . MYSID,
        	$base->getLang('Terminologi Diagnosis Gizi')	=> '?mod=masterdata_ruprak&cmd=terminologi_diagnosis_gizi&' . MYSID,
        	$base->getLang('Signa Resep')	=> '?mod=masterdata_ruprak&cmd=signa_resep&' . MYSID,
        	$base->getLang('Data Gambar Poliklinik')=> '?mod=poly_image&cmd=list_image&' . MYSID,
				)),
				$base->getLang('Tarif') =>array('setup.png','?mod=masterdata_ruprak&cmd=list_setup_tarif&' . MYSID),
        $base->getLang('Upload')=> array('uploads.png',array(
					$base->getLang('Pegawai')  => '?mod=upload_patient&cmd=form_upload_pegawai&' . MYSID,
					$base->getLang('Pasien')  => '?mod=upload_patient&cmd=form_upload&' . MYSID,
					$base->getLang('Tarif Peralatan')  => '?mod=upload_peralatan&cmd=form_upload_peralatan&' . MYSID,
					$base->getLang('Laboratorium') => array('setup.png',array(
						$base->getLang('Tindakan Laboratorium') => '?mod=masterdata_updol_lab&cmd=updol_lab&' .MYSID,
						$base->getLang('Parent Child')			=> '?mod=masterdata_updol_lab&cmd=updol_parent_child&' . MYSID,
						$base->getLang('Nilai Normal')			=> '?mod=masterdata_updol_lab&cmd=updol_nilai_normal&' .MYSID,
						$base->getLang('Tarif Laboratorium')	=> '?mod=masterdata_updol_lab&cmd=updol_tarif_lab&' .MYSID,
					)),
					$base->getLang('Tarif Radiologi') => '?mod=upload_tarif_rad&' . MYSID,
					$base->getLang('Tarif Tindakan') => '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
					$base->getLang('Tarif Visite Dokter') => '?mod=tarif_visite_upload&' . MYSID,
					$base->getLang('Tarif Operasi') => '?mod=tarif_operasi_upload&' . MYSID,
					$base->getLang('MCU') => array('setup.png',array(
						$base->getLang('MCU Module')			=> '?mod=mcu_sub_setup&cmd=mcu_updol_module&' . MYSID,
						$base->getLang('MCU Paket') 			=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket&' . MYSID,
						$base->getLang('MCU Paket Detail') 		=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_detail&' . MYSID,
						$base->getLang('MCU Paket Penjamin') 	=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_penjamin&' . MYSID,
		            )),
		            $base->getLang('Satuan Dosis') => '?mod=masterdata_migrasi_import&cmd=import_obat_satuan_dosis&' . MYSID,
					
				)),
				$base->getLang('Form Builder')=> array('tariff.png',array(
						// $base->getLang('Mapping Dokumen Pasien').'' => 'index.php?mod=masterdata_controller&cmd=mapping_dokumen&' . MYSID,
            $base->getLang('Dokumen').':target="_blank"' => 'index5.php#m/form_builder/?cmd=list_askep&' . MYSID,
						$base->getLang('Mapping Dokumen Sesuai Akses').':target="_blank"' => 'index5.php#m/form_builder/?cmd=group_provider&' . MYSID,
						$base->getLang('Askep PDF').':target="_blank"' => 'index5.php#m/askep_pdf/?cmd=list_askep_pdf&' . MYSID,
				)),
			);
		}else{
			$menus = array(
	      	$base->getLang('Akses Aplikasi')=>array('akses_aplikasi.png',array( 
					$base->getLang('Daftar Pegawai (Selain Dokter)')=>array('akses_aplikasi.png',array( 
						$base->getLang('Daftar Pegawai') => '?mod=nurse_list&' . MYSID,
			            $base->getLang('Tambah Data Pegawai') => '?mod=nurse_assign&act=add&' . MYSID,
					)),
					$base->getLang('Data Dokter')=>array('akses_aplikasi.png',array( 
						$base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
				        $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
				        $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
					)),
					$base->getLang('Akses Login')=>array('akses_aplikasi.png',array( 
						$base->getLang('Group Akses') => '?mod=masterdata_group&cmd=list_group&' . MYSID,
		            	$base->getLang('User Akses') => '?mod=masterdata_user&cmd=list_user&' . MYSID,
						$base->getLang('Otorisasi Akses') => '?mod=otorisasi&' . MYSID,
		                $base->getLang('Akses User Login') => '?mod=user_login&cmd=list_login&' . MYSID,
					)),
				)),	
				$base->getLang('Penjamin')=>array('insurance.png',array( 
					$base->getLang('Daftar Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . MYSID,
					$base->getLang('Daftar TPA') => '?mod=penjamin&cmd=list_tpa&' . MYSID,
					$base->getLang('Daftar Perusahan') => '?mod=penjamin&cmd=list_corporate_insurance&' . MYSID,
					$base->getLang('Setup COA Master Penjamin') => '?mod=penjamin&cmd=penjamin_setup_coa&' . MYSID,
		      $base->getLang('Setup Diskon & Promo')  					=> '?mod=promo_tarif&' . MYSID,
				)),
				$base->getLang('Peralatan')=> array('bersalin.png',array(
					$base->getLang('Peralatan') =>'?mod=masterdata_equipment&cmd=list&' . MYSID,
					$base->getLang('Default COA Master Peralatan') => '?mod=masterdata_equipment&cmd=default_coa_equipment&' . MYSID,
				)),
				$base->getLang('Persalinan')=> array('bersalin.png',array(
					$base->getLang('Tindakan Persalinan') => '?mod=persalinan_jenis&' . MYSID,
					$base->getLang('Kamar Persalinan')  => '?mod=persalinan_kamar&' . MYSID,
					$base->getLang('Tipe Persalinan') => '?mod=persalinan_tipe&cmd=persalinan_tipe&' . MYSID,
				)),
				$base->getLang('Operasi')=> array('operasi_mon.png',array(
					$base->getLang('Jenis Operasi') => '?mod=operasi_jenis&cmd=setup_jenis_operasi&' . MYSID,
					$base->getLang('Tipe Operasi') => '?mod=operasi_jenis&cmd=operasi_type&' . MYSID,
					$base->getLang('Tindakan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_tindakan&' . MYSID,
					$base->getLang('Tipe Penggunaan Operasi') => '?mod=operasi_jenis&cmd=operasi_type_penggunaan&' . MYSID,
					$base->getLang('Ruangan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_ruangan&' . MYSID,
					$base->getLang('Kamar Recovery')  => '?mod=persalinan_kamar&from_operasi=yes&' . MYSID
				)),
				$base->getLang('Setup')=>array('setup.png',array( 
					$base->getLang('PACS Configs')  					=> '?mod=masterdata_config_setup&cmd=configs_pacs&' . MYSID,
					$base->getLang('Master') => array('setup.png',array(
						$base->getLang('Paket') 						=> '?mod=paket_rawat&cmd=daftar_paket_rawat&umum=t&sub_paket=t&' . MYSID,
						$base->getLang('Data Pendaftaran') => array('setup.png',array(
		    				$base->getLang('Master Pekerjaan') 				=> '?mod=masterdata_pekerjaan&' . MYSID,
		    				$base->getLang('Master Pendidikan') 			=> '?mod=masterdata_pendidikan&' . MYSID,
        				$base->getLang('Master Suku Bangsa') 			=> '?mod=masterdata_suku_bangsa&' . MYSID,
		    				$base->getLang('Data Perujuk (Luar RS)')		=> '?mod=perujuk_luar&cmd=daftar_perujuk_luar&' . MYSID,
		    				$base->getLang('Status Pasien (Blacklist)')		=> '?mod=blacklist&cmd=list&' . MYSID,
		        			$base->getLang('Wilayah Alamat Domisili') => array('setup.png',array(
		        				$base->getLang('Propinsi') 						=> '?mod=region&cmd=daftar_propinsi&' . MYSID,
		        				$base->getLang('Kabupaten/Kota') 						=> '?mod=region&cmd=daftar_kabupaten&' . MYSID,
		        				$base->getLang('Kecamatan') 						=> '?mod=region&cmd=daftar_kecamatan&' . MYSID,
		        				$base->getLang('Kelurahan') 						=> '?mod=region&cmd=daftar_kelurahan&' . MYSID,
		        			)),
		        		)),
						$base->getLang('Master Tenaga Medis') 			=> '?mod=masterdata_tenaga_medis&' . MYSID,
						$base->getLang('Master Grouping ina-CBG')		=> '?mod=masterdata_ruprak&cmd=list_mst_grouping_incbgs&' . MYSID,
						$base->getLang('Master Alat Penunjang')			=> '?mod=masterdata_ruprak&cmd=list_mst_alat_penunjang&' . MYSID,
						$base->getLang('Lokasi Plasma') 				=> '?mod=masterdata_plasma&cmd=dept_lokasi_plasma&' . MYSID,						
						$base->getLang('Terminologi Diagnosis Gizi')	=> '?mod=masterdata_ruprak&cmd=terminologi_diagnosis_gizi&' . MYSID,
						$base->getLang('Signa Resep')	=> '?mod=masterdata_ruprak&cmd=signa_resep&' . MYSID,
						$base->getLang('List Arsip Laporan')	=> '?mod=masterdata_ruprak&cmd=list_report&' . MYSID,
						$base->getLang('Setup Mandatory SOAP')	=> '?mod=masterdata_ruprak&cmd=setup_soap&' . MYSID,
		    		)),   	
					$base->getLang('Administrasi') => array('setup.png',array(
						$base->getLang('Administrasi Pendaftaran')	=> '?mod=adm_rawat_jalan&' . MYSID,
			        	$base->getLang('Administrasi Rawat Inap') 	=> '?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&' . MYSID,
			        	$base->getLang('Materai') 					=> '?mod=masterdata_materai&cmd=view_masterdata_materai&' . MYSID,
		            )),
					$base->getLang('Manajemen Kamar') => '?mod=masterdata_kamar&cmd=view_masterdata_materai&' . MYSID,
		            $base->getLang('MCU') => array('setup.png',array(
						$base->getLang('Daftar Paket') => '?mod=mcu_sub_setup&cmd=list_paket_mcu&' . MYSID,
						$base->getLang('Setup Module') => '?mod=mcu_sub_setup&cmd=mcu_setup_module&' . MYSID,
						$base->getLang('Setup Report Template') => '?mod=mcu_sub_setup&cmd=mcu_setup_report_template&' . MYSID,
		            )),
								//B: JKN Mobile 2.0
								//$base->getLang('Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
								$base->getLang('Departemen') => array('setup.png',
									array(
										$base->getLang('Data Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
										$base->getLang('Data Sub Spesialis') => '?mod=poly_list_sub_spesialis&' . MYSID,
										$base->getLang('Data Report Medis') => '?mod=poly_ctrl&cmd=poly_dept_group_list&' . MYSID,
									),
								),
								//E: JKN Mobile 2.0
		            $base->getLang('Gudang') => '?mod=gudang_list&' . MYSID,
		            $base->getLang('Poliklinik') => array('setup.png', array(
		                $base->getLang('Data Tindakan Poliklinik') => '?mod=poly_tindakan&'.MYSID,
										$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
										$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID
		            )),
					$base->getLang('Penunjang Medis') => array('setup.png',array(
						$base->getLang('Laboratorium')	=> '?mod=setup_lab&' . MYSID,
						$base->getLang('Radiologi') 	=> '?mod=setup_jns_periksa&' . MYSID,
		      )),
					$base->getLang('Diagnosa (NCP)') => array('setup.png',array(
						$base->getLang('diagnosa keperawatan (NCP)')	=> '?mod=masterdata_ruprak&cmd=diagnosa_keperawatan&' . MYSID,
						$base->getLang('Diagnosa Gizi (NCP)') 			=> '?mod=masterdata_ruprak&cmd=diagnosa_gizi&' . MYSID,
					)),
					$base->getLang('Lepas Relasi Ibu dan Bayi') => '?mod=masterdata_ruprak&cmd=lepas_momchild&' . MYSID,
					$base->getLang('Persentase Jasa Keperawatan') => '?mod=masterdata_ruprak&cmd=jasa_keperawatan&' . MYSID,
				)),	
				$base->getLang('Upload')=> array('uploads.png',array(
					$base->getLang('Pegawai')  => '?mod=upload_patient&cmd=form_upload_pegawai&' . MYSID,
					$base->getLang('Pasien')  => '?mod=upload_patient&cmd=form_upload&' . MYSID,
					$base->getLang('Tarif Peralatan')  => '?mod=upload_peralatan&cmd=form_upload_peralatan&' . MYSID,
					$base->getLang('Laboratorium') => array('setup.png',array(
						$base->getLang('Tindakan Laboratorium') => '?mod=masterdata_updol_lab&cmd=updol_lab&' .MYSID,
						$base->getLang('Parent Child')			=> '?mod=masterdata_updol_lab&cmd=updol_parent_child&' . MYSID,
						$base->getLang('Nilai Normal')			=> '?mod=masterdata_updol_lab&cmd=updol_nilai_normal&' .MYSID,
						$base->getLang('Tarif Laboratorium')	=> '?mod=masterdata_updol_lab&cmd=updol_tarif_lab&' .MYSID,
					)),
					$base->getLang('Tarif Radiologi') => '?mod=upload_tarif_rad&' . MYSID,
					$base->getLang('Tarif Tindakan') => '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
					$base->getLang('Tarif Visite Dokter') => '?mod=tarif_visite_upload&' . MYSID,
					$base->getLang('Tarif Operasi') => '?mod=tarif_operasi_upload&' . MYSID,
					$base->getLang('MCU') => array('setup.png',array(
						$base->getLang('MCU Module')			=> '?mod=mcu_sub_setup&cmd=mcu_updol_module&' . MYSID,
						$base->getLang('MCU Paket') 			=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket&' . MYSID,
						$base->getLang('MCU Paket Detail') 		=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_detail&' . MYSID,
						$base->getLang('MCU Paket Penjamin') 	=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_penjamin&' . MYSID,
          )),
          $base->getLang('Satuan Dosis') => '?mod=masterdata_migrasi_import&cmd=import_obat_satuan_dosis&' . MYSID,
				)),
				$base->getLang('Tarif')=> array('tariff.png',array(
		          	$base->getLang('Periode Tarif') => '?mod=periode_tarif&' . MYSID,
		          	$base->getLang('Penyamaan / Copy Tarif')=> array('tariff.png',array(
									$base->getLang('Penyamaan Komponen Tarif Kelas') 	=> '?mod=kelas_tarif_clone&' . MYSID,					
									$base->getLang('Laporan Penyamaan Tarif') 	=> '?mod=kelas_tarif_clone&cmd=laporan_penyamaan&' . MYSID,					
		          	)),
								$base->getLang('Daftar Group Tarif')  				=> '?mod=pricelist&cmd=list&' . MYSID,
								$base->getLang('Buat Group Tarif Dari Template')  	=> '?mod=pricelist&cmd=create_copy&' . MYSID,
				)),
				$base->getLang('Form Builder')=> array('tariff.png',array(
						// $base->getLang('Mapping Dokumen Pasien').'' => 'index.php?mod=masterdata_controller&cmd=mapping_dokumen&' . MYSID,
		        $base->getLang('Dokumen').':target="_blank"' => 'index5.php#m/form_builder/?cmd=list_askep&' . MYSID,
		        $base->getLang('Mapping Dokumen Sesuai Akses').':target="_blank"' => 'index5.php#m/form_builder/?cmd=group_provider&' . MYSID,
		        $base->getLang('Askep PDF').':target="_blank"' => 'index5.php#m/askep_pdf/?cmd=list_askep_pdf&' . MYSID,
				)),
				$base->getLang('Control Panel') =>array('setup.png','?mod=masterdata_control_panel&' . MYSID),
			);

		}
		if ($cek_cp == 't') {
			$menus[$base->getLang('Clinical Pathway')] = array('setup.png','index5.php#m/patient/clinical_pathway/?cmd=list_cp&' . MYSID);
		}

		if($this->S['userdata']->pid == 1){
			$menus[$base->getLang('Pengaturan')] = array('pengaturan.png',array( 
																					      $base->getLang('Control Panel')	=> '?mod=masterdata_control_panel&' . MYSID,
																					      $base->getLang('Mobile Apps Configs')	=> '?mod=masterdata_ruprak&cmd=konfigurasi_mobile&' . MYSID,
																					      $base->getLang('PACS Configs')  					=> '?mod=masterdata_config_setup&cmd=configs_pacs&' . MYSID,
																					      $base->getLang('List Arsip Laporan')	=> '?mod=masterdata_ruprak&cmd=list_report&' . MYSID,
																								$base->getLang('Setup Mandatory SOAP')	=> '?mod=masterdata_ruprak&cmd=setup_soap&' . MYSID,
																							));
			$menus[$base->getLang('Demo Marketing')] = array('setup.png','?mod=masterdata_ruprak&cmd=modul_aplikasi&' . MYSID);
		}

		if($this->S['userdata']->is_admin == 't'){
			$menus[$base->getLang('Monitoring Load Server')] = array('setup.png', '?mod=masterdata_pgmonitorv2&cmd=monitor&' . MYSID);
		}

		$mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
	
  }

  function sub_masterdata_menu_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    /*
		$menus = array(
			$base->getLang('Peralatan') => '?mod=masterdata_equipment&cmd=list&' . SID,
			$base->getLang('Akses Aplikasi') => '?mod=masterdata_user&cmd=akses&' . SID,
			$base->getLang('Persalinan') => '?mod=persalinan&' . SID,
			$base->getLang('Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . SID,
			$base->getLang('Data Pegawai')=> '?mod=nurse&' . MYSID,
            $base->getLang('Setup Tarif') => '?mod=kelas_tarif_clone&' . MYSID,
			$base->getLang('Upload') => '?mod=masterdata_upload&' . MYSID,
			$base->getLang('Setup') => '?mod=masterdata_setup&' . MYSID,
			$base->getLang('Price List Setup') => '?mod=pricelist&' . MYSID,
			);
	*/
			if ($this->S['userdata']->pid == 1) {
				$menus = array(
      		$base->getLang('Akses Aplikasi')=>array('akses_aplikasi.png',
			array( 
				$base->getLang('Daftar Pegawai (Selain Dokter)')=>array('akses_aplikasi.png',array( 
					$base->getLang('Daftar Pegawai') => '?mod=nurse_list&' . MYSID,
            		$base->getLang('Tambah Data Pegawai') => '?mod=nurse_assign&act=add&' . MYSID,
				)),
				$base->getLang('Data Dokter')=>array('akses_aplikasi.png',array( 
					$base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
			        $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
			        $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
				)),
				$base->getLang('Akses Login')=>array('akses_aplikasi.png',array( 
					$base->getLang('Group Akses') => '?mod=masterdata_group&cmd=list_group&' . MYSID,
	            	$base->getLang('User Akses') => '?mod=masterdata_user&cmd=list_user&' . MYSID,
					$base->getLang('Otorisasi Akses') => '?mod=otorisasi&' . MYSID,
	                $base->getLang('Akses User Login') => '?mod=user_login&cmd=list_login&' . MYSID,
				)),
			)),	
			$base->getLang('Penjamin')=>array('insurance.png',
			array( 
				$base->getLang('Daftar Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . MYSID,
				$base->getLang('Daftar TPA') => '?mod=penjamin&cmd=list_tpa&' . MYSID,
				$base->getLang('Daftar Perusahan') => '?mod=penjamin&cmd=list_corporate_insurance&' . MYSID,
				$base->getLang('Setup COA Master Penjamin') => '?mod=penjamin&cmd=penjamin_setup_coa&' . MYSID,
				// $base->getLang('Setup Piutang')=>array('insurance.png',array( 
				// 	$base->getLang('Setup Piutang Rawat Jalan') => '?mod=penjamin&cmd=model_report_list&is_inpatient=f&' . MYSID,
    //           		$base->getLang('Setup Piutang Rawat Inap') => '?mod=penjamin&cmd=model_report_list&is_inpatient=t&' . MYSID,
				// )),
              	$base->getLang('Setup Diskon & Promo')  					=> '?mod=promo_tarif&' . MYSID,
			)),
			$base->getLang('Peralatan')=> array('bersalin.png',
			array(
				$base->getLang('Peralatan') =>'?mod=masterdata_equipment&cmd=list&' . MYSID,
				$base->getLang('Default COA Master Peralatan') => '?mod=masterdata_equipment&cmd=default_coa_equipment&' . MYSID,
			)),
			$base->getLang('Persalinan')=> array('bersalin.png',
			array(
				$base->getLang('Tindakan Persalinan') => '?mod=persalinan_jenis&' . MYSID,
				$base->getLang('Kamar Persalinan')  => '?mod=persalinan_kamar&' . MYSID,
				$base->getLang('Tipe Persalinan') => '?mod=persalinan_tipe&cmd=persalinan_tipe&' . MYSID,
			)),
			$base->getLang('Operasi')=> array('operasi_mon.png',
			array(
				$base->getLang('Jenis Operasi') => '?mod=operasi_jenis&cmd=setup_jenis_operasi&' . MYSID,
				$base->getLang('Tipe Operasi') => '?mod=operasi_jenis&cmd=operasi_type&' . MYSID,
				$base->getLang('Tindakan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_tindakan&' . MYSID,
				$base->getLang('Tipe Penggunaan Operasi') => '?mod=operasi_jenis&cmd=operasi_type_penggunaan&' . MYSID,
				$base->getLang('Ruangan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_ruangan&' . MYSID,
				$base->getLang('Kamar Recovery')  => '?mod=persalinan_kamar&from_operasi=yes&' . MYSID
			)),
			$base->getLang('Setup')=>array('setup.png',array( 
				//$base->getLang('MCU') => '?mod=medical_check_up_setup&' . MYSID,
				//$base->getLang('MCU') => '?mod=mcu_setup&' . MYSID,
				$base->getLang('PACS Configs')  					=> '?mod=masterdata_config_setup&cmd=configs_pacs&' . MYSID,
				$base->getLang('Master') => array('setup.png',
	                array(
						$base->getLang('Paket') 						=> '?mod=paket_rawat&cmd=daftar_paket_rawat&umum=t&sub_paket=t&' . MYSID,
						$base->getLang('Data Pendaftaran') => array('setup.png',
        			array(
        				$base->getLang('Master Pekerjaan') 				=> '?mod=masterdata_pekerjaan&' . MYSID,
        				$base->getLang('Master Pendidikan') 			=> '?mod=masterdata_pendidikan&' . MYSID,
        				$base->getLang('Data Perujuk (Luar RS)')		=> '?mod=perujuk_luar&cmd=daftar_perujuk_luar&' . MYSID,
        				$base->getLang('Status Pasien (Blacklist)')		=> '?mod=blacklist&cmd=list&' . MYSID,
        				$base->getLang('Wilayah Alamat Domisili') => array('setup.png',
		        			array(
		        				//$base->getLang('Kode POS') 						=> '?mod=region&cmd=daftar_kodepos&' . MYSID,
		        				$base->getLang('Propinsi') 						=> '?mod=region&cmd=daftar_propinsi&' . MYSID,
		        				$base->getLang('Kabupaten/Kota') 						=> '?mod=region&cmd=daftar_kabupaten&' . MYSID,
		        				$base->getLang('Kecamatan') 						=> '?mod=region&cmd=daftar_kecamatan&' . MYSID,
		        				$base->getLang('Kelurahan') 						=> '?mod=region&cmd=daftar_kelurahan&' . MYSID,
		        			)),
        			)),
						$base->getLang('Master Tenaga Medis') 			=> '?mod=masterdata_tenaga_medis&' . MYSID,
						$base->getLang('Master Grouping ina-CBG')		=> '?mod=masterdata_ruprak&cmd=list_mst_grouping_incbgs&' . MYSID,
						$base->getLang('Master Alat Penunjang')			=> '?mod=masterdata_ruprak&cmd=list_mst_alat_penunjang&' . MYSID,
						$base->getLang('Lokasi Plasma') 				=> '?mod=masterdata_plasma&cmd=dept_lokasi_plasma&' . MYSID,						
						$base->getLang('Terminologi Diagnosis Gizi')	=> '?mod=masterdata_ruprak&cmd=terminologi_diagnosis_gizi&' . MYSID,
						$base->getLang('Signa Resep')	=> '?mod=masterdata_ruprak&cmd=signa_resep&' . MYSID,
						$base->getLang('List Arsip Laporan')	=> '?mod=masterdata_ruprak&cmd=list_report&' . MYSID,
						// $base->getLang('Tambah Alasan PR / PO')				=> '?mod=alasan_po_form&type=add&' .MYSID,
    		// 	        $base->getLang('Data Alasan PR / PO')				=> '?mod=alasan_po_list&type=list&' . MYSID,
    		)),   

	        	
				$base->getLang('Administrasi') => array('setup.png',
	                array(
						$base->getLang('Administrasi Pendaftaran')	=> '?mod=adm_rawat_jalan&' . MYSID,
      	        		$base->getLang('Administrasi Rawat Inap') 	=> '?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&' . MYSID,
      	        		$base->getLang('Materai') 					=> '?mod=masterdata_materai&cmd=view_masterdata_materai&' . MYSID,
	                )),

				$base->getLang('Manajemen Kamar') => '?mod=masterdata_kamar&cmd=view_masterdata_materai&' . MYSID,
                $base->getLang('MCU') => array('setup.png',
                    array(
						$base->getLang('Daftar Paket') => '?mod=mcu_sub_setup&cmd=list_paket_mcu&' . MYSID,
						$base->getLang('Setup Module') => '?mod=mcu_sub_setup&cmd=mcu_setup_module&' . MYSID,
						$base->getLang('Setup Report Template') => '?mod=mcu_sub_setup&cmd=mcu_setup_report_template&' . MYSID,
                    )),
      	        $base->getLang('Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
                $base->getLang('Gudang') => '?mod=gudang_list&' . MYSID,
                $base->getLang('Poliklinik') => array('setup.png', 
                    array(
                        //$base->getLang('Data Poliklinik')=> '?mod=poly_list&' . MYSID,
                        $base->getLang('Data Tindakan Poliklinik') => '?mod=poly_tindakan&'.MYSID,
						$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
						//$base->getLang('Setup Pembagian Dokter')=> '?mod=poly_share&cmd=pembagian_dokter&' . MYSID,
						$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID
                    )),

				$base->getLang('Penunjang Medis') => array('setup.png',
	                array(
						$base->getLang('Laboratorium')	=> '?mod=setup_lab&' . MYSID,
						$base->getLang('Radiologi') 	=> '?mod=setup_jns_periksa&' . MYSID,
	                )),

				//$base->getLang('Rehab Medik') => '?mod=rehab_medik_setup&' . MYSID,
				//$base->getLang('IGD') => '?mod=setup_igd&' . MYSID,
				/*$base->getLang('IGD') =>array('setup.png',
                    array(
                        $base->getLang('Tambah Tindakan IGD') => '?mod=ugd_assign&' . MYSID,
						$base->getLang('List Tindakan IGD')=> '?mod=ugd_list&' . MYSID
                    )),*/
              	//$base->getLang('Dokter') => '?mod=doctor_assign&' . MYSID,
               //  $base->getLang('Dokter') => array('setup.png',
               //      array(
               //          $base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
    			        // $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
    			        // $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
               //      )),

				//$base->getLang('General Setup') => '?mod=masterdata_general_setup&' . MYSID,
				//$base->getLang('Konfigurasi Setup') => '?mod=masterdata_config_setup&' . MYSID,
      	        //$base->getLang('Paket Askes') => '?mod=paket_rawat&cmd=daftar_paket_rawat&' . MYSID,
				#$base->getLang('Membership') => '?mod=mst_membership&cmd=list_member_mst&' . MYSID,
				#$base->getLang('Ruang Praktek') => '?mod=masterdata_ruprak&cmd=list_ruprak&' . MYSID,

				$base->getLang('Diagnosa (NCP)') => array('setup.png',
	                array(
						$base->getLang('diagnosa keperawatan (NCP)')	=> '?mod=masterdata_ruprak&cmd=diagnosa_keperawatan&' . MYSID,
						$base->getLang('Diagnosa Gizi (NCP)') 			=> '?mod=masterdata_ruprak&cmd=diagnosa_gizi&' . MYSID,
					)),
				// // start hendri 10-05-2018
				// $base->getLang('Alasan PO') => array('setup.png',
    //                 array(
    //                     $base->getLang('Tambah Alasan PO') => '?mod=alasan_po_form&type=add&' .MYSID,
    // 			        $base->getLang('Data Alasan PO')=> '?mod=alasan_po_list&type=list&' . MYSID
    //                 ))
				// // end hendri 10-05-2018

								/*
      	        $base->getLang('Paket Askes') => '?mod=askes_paket&cmd=askes_paket_list&' . MYSID,
								$base->getLang('Paket Umum') => array('setup.png',
                    array(
                        $base->getLang('Daftar Paket') => '?mod=package&cmd=list_paket&' . MYSID,
												$base->getLang('Tambah Paket') => '?mod=package&cmd=add_paket&' . MYSID,
												$base->getLang('Referensi PAKET') 	 => '?mod=package&cmd=paket_list&' . MYSID,
											)),*/
				$base->getLang('Lepas Relasi Ibu dan Bayi') => '?mod=masterdata_ruprak&cmd=lepas_momchild&' . MYSID,
				$base->getLang('Persentase Jasa Keperawatan') => '?mod=masterdata_ruprak&cmd=jasa_keperawatan&' . MYSID,
			)),	
			$base->getLang('Upload')=> array('uploads.png',
			array(
				$base->getLang('Pegawai')  => '?mod=upload_patient&cmd=form_upload_pegawai&' . MYSID,
				$base->getLang('Pasien')  => '?mod=upload_patient&cmd=form_upload&' . MYSID,
				$base->getLang('Tarif Peralatan')  => '?mod=upload_peralatan&cmd=form_upload_peralatan&' . MYSID,

				//$base->getLang('Tarif Laboratorium')  => '?mod=upload_tarif_lab&' . MYSID,
				$base->getLang('Laboratorium') => array('setup.png',
					array(
						$base->getLang('Tindakan Laboratorium') => '?mod=masterdata_updol_lab&cmd=updol_lab&' .MYSID,
						$base->getLang('Parent Child')			=> '?mod=masterdata_updol_lab&cmd=updol_parent_child&' . MYSID,
						$base->getLang('Nilai Normal')			=> '?mod=masterdata_updol_lab&cmd=updol_nilai_normal&' .MYSID,
						$base->getLang('Tarif Laboratorium')	=> '?mod=masterdata_updol_lab&cmd=updol_tarif_lab&' .MYSID,
					)),

				$base->getLang('Tarif Radiologi') => '?mod=upload_tarif_rad&' . MYSID,
				$base->getLang('Tarif Tindakan') => '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
				$base->getLang('Tarif Visite Dokter') => '?mod=tarif_visite_upload&' . MYSID,
				$base->getLang('Tarif Operasi') => '?mod=tarif_operasi_upload&' . MYSID,
				$base->getLang('MCU') => array('setup.png',
	                array(
						$base->getLang('MCU Module')			=> '?mod=mcu_sub_setup&cmd=mcu_updol_module&' . MYSID,
						$base->getLang('MCU Paket') 			=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket&' . MYSID,
						$base->getLang('MCU Paket Detail') 		=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_detail&' . MYSID,
						$base->getLang('MCU Paket Penjamin') 	=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_penjamin&' . MYSID,
	                )),
                $base->getLang('Satuan Dosis') => '?mod=masterdata_migrasi_import&cmd=import_obat_satuan_dosis&' . MYSID,
				
				//$base->getLang('Tarif Rawat Inap')  => '?mod=upload_tarif_ranap&' . MYSID,
				//$base->getLang('Tarif Askes') => '?mod=upload_askes&cmd=form_upload&' . MYSID		
			)),
				$base->getLang('Tarif')=> array('tariff.png',array(
          $base->getLang('Periode Tarif') => '?mod=periode_tarif&' . MYSID,
          $base->getLang('Penyamaan / Copy Tarif')=> array('tariff.png',array(
						$base->getLang('Penyamaan Komponen Tarif Kelas') 	=> '?mod=kelas_tarif_clone&' . MYSID,					
						$base->getLang('Laporan Penyamaan Tarif') 	=> '?mod=kelas_tarif_clone&cmd=laporan_penyamaan&' . MYSID,					
          )),
					$base->getLang('Daftar Group Tarif')  				=> '?mod=pricelist&cmd=list&' . MYSID,
					$base->getLang('Buat Group Tarif Dari Template')  	=> '?mod=pricelist&cmd=create_copy&' . MYSID,
					// $base->getLang('Perubahan Group Tarif')  				=> '?mod=pricelist&cmd=markup_tarif&' . MYSID,
					// $base->getLang('Perubahan Tarif (Wizard)')  		=> '?mod=pricelist&cmd=markup_tarif_wizard&' . MYSID,
			)),
				$base->getLang('Form Builder')=> array('tariff.png',array(
                    $base->getLang('Dokumen').':target="_blank"' => 'index5.php#m/form_builder/?cmd=list_askep&' . MYSID,
                    $base->getLang('Clinical Pathway').':target="_blank"' => 'index5.php#m/patient/clinical_pathway/?cmd=list_cp&' . MYSID,
			)),

			$base->getLang('Demo Marketing') =>array('setup.png','?mod=masterdata_ruprak&cmd=modul_aplikasi&' . MYSID),
			$base->getLang('Control Panel') =>array('setup.png','?mod=masterdata_control_panel&' . MYSID),
	 	);
			}else{
				$menus = array(
      		$base->getLang('Akses Aplikasi')=>array('akses_aplikasi.png',
			array( 
				$base->getLang('Daftar Pegawai (Selain Dokter)')=>array('akses_aplikasi.png',array( 
					$base->getLang('Daftar Pegawai') => '?mod=nurse_list&' . MYSID,
            		$base->getLang('Tambah Data Pegawai') => '?mod=nurse_assign&act=add&' . MYSID,
				)),
				$base->getLang('Data Dokter')=>array('akses_aplikasi.png',array( 
					$base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
			        $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
			        $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
				)),
				$base->getLang('Akses Login')=>array('akses_aplikasi.png',array( 
					$base->getLang('Group Akses') => '?mod=masterdata_group&cmd=list_group&' . MYSID,
	            	$base->getLang('User Akses') => '?mod=masterdata_user&cmd=list_user&' . MYSID,
					$base->getLang('Otorisasi Akses') => '?mod=otorisasi&' . MYSID,
	                $base->getLang('Akses User Login') => '?mod=user_login&cmd=list_login&' . MYSID,
				)),
			)),	
			$base->getLang('Penjamin')=>array('insurance.png',
			array( 
				$base->getLang('Daftar Penjamin') => '?mod=penjamin&cmd=penjamin_list&' . MYSID,
				$base->getLang('Daftar TPA') => '?mod=penjamin&cmd=list_tpa&' . MYSID,
				$base->getLang('Daftar Perusahan') => '?mod=penjamin&cmd=list_corporate_insurance&' . MYSID,
				$base->getLang('Setup COA Master Penjamin') => '?mod=penjamin&cmd=penjamin_setup_coa&' . MYSID,
				// $base->getLang('Setup Piutang')=>array('insurance.png',array( 
				// 	$base->getLang('Setup Piutang Rawat Jalan') => '?mod=penjamin&cmd=model_report_list&is_inpatient=f&' . MYSID,
    //           		$base->getLang('Setup Piutang Rawat Inap') => '?mod=penjamin&cmd=model_report_list&is_inpatient=t&' . MYSID,
				// )),
              	$base->getLang('Setup Diskon & Promo')  					=> '?mod=promo_tarif&' . MYSID,
			)),
			$base->getLang('Peralatan')=> array('bersalin.png',
			array(
				$base->getLang('Peralatan') =>'?mod=masterdata_equipment&cmd=list&' . MYSID,
				$base->getLang('Default COA Master Peralatan') => '?mod=masterdata_equipment&cmd=default_coa_equipment&' . MYSID,
			)),
			$base->getLang('Persalinan')=> array('bersalin.png',
			array(
				$base->getLang('Tindakan Persalinan') => '?mod=persalinan_jenis&' . MYSID,
				$base->getLang('Kamar Persalinan')  => '?mod=persalinan_kamar&' . MYSID,
				$base->getLang('Tipe Persalinan') => '?mod=persalinan_tipe&cmd=persalinan_tipe&' . MYSID,
			)),
			$base->getLang('Operasi')=> array('operasi_mon.png',
			array(
				$base->getLang('Jenis Operasi') => '?mod=operasi_jenis&cmd=setup_jenis_operasi&' . MYSID,
				$base->getLang('Tipe Operasi') => '?mod=operasi_jenis&cmd=operasi_type&' . MYSID,
				$base->getLang('Tindakan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_tindakan&' . MYSID,
				$base->getLang('Tipe Penggunaan Operasi') => '?mod=operasi_jenis&cmd=operasi_type_penggunaan&' . MYSID,
				$base->getLang('Ruangan Operasi') => '?mod=operasi_jenis&cmd=operasi_list_ruangan&' . MYSID,
				$base->getLang('Kamar Recovery')  => '?mod=persalinan_kamar&from_operasi=yes&' . MYSID
			)),
			$base->getLang('Setup')=>array('setup.png',array( 
				//$base->getLang('MCU') => '?mod=medical_check_up_setup&' . MYSID,
				//$base->getLang('MCU') => '?mod=mcu_setup&' . MYSID,
				$base->getLang('PACS Configs')  					=> '?mod=masterdata_config_setup&cmd=configs_pacs&' . MYSID,
				$base->getLang('Master') => array('setup.png',
	                array(
						$base->getLang('Paket') 						=> '?mod=paket_rawat&cmd=daftar_paket_rawat&umum=t&sub_paket=t&' . MYSID,
						$base->getLang('Data Pendaftaran') => array('setup.png',
        			array(
        				$base->getLang('Master Pekerjaan') 				=> '?mod=masterdata_pekerjaan&' . MYSID,
        				$base->getLang('Master Pendidikan') 			=> '?mod=masterdata_pendidikan&' . MYSID,
        				$base->getLang('Data Perujuk (Luar RS)')		=> '?mod=perujuk_luar&cmd=daftar_perujuk_luar&' . MYSID,
        				$base->getLang('Status Pasien (Blacklist)')		=> '?mod=blacklist&cmd=list&' . MYSID,
        				$base->getLang('Wilayah Alamat Domisili') => array('setup.png',
		        			array(
		        				//$base->getLang('Kode POS') 						=> '?mod=region&cmd=daftar_kodepos&' . MYSID,
		        				$base->getLang('Propinsi') 						=> '?mod=region&cmd=daftar_propinsi&' . MYSID,
		        				$base->getLang('Kabupaten/Kota') 						=> '?mod=region&cmd=daftar_kabupaten&' . MYSID,
		        				$base->getLang('Kecamatan') 						=> '?mod=region&cmd=daftar_kecamatan&' . MYSID,
		        				$base->getLang('Kelurahan') 						=> '?mod=region&cmd=daftar_kelurahan&' . MYSID,
		        			)),
        			)),
						$base->getLang('Master Tenaga Medis') 			=> '?mod=masterdata_tenaga_medis&' . MYSID,
						$base->getLang('Master Grouping ina-CBG')		=> '?mod=masterdata_ruprak&cmd=list_mst_grouping_incbgs&' . MYSID,
						$base->getLang('Master Alat Penunjang')			=> '?mod=masterdata_ruprak&cmd=list_mst_alat_penunjang&' . MYSID,
						$base->getLang('Lokasi Plasma') 				=> '?mod=masterdata_plasma&cmd=dept_lokasi_plasma&' . MYSID,						
						$base->getLang('Terminologi Diagnosis Gizi')	=> '?mod=masterdata_ruprak&cmd=terminologi_diagnosis_gizi&' . MYSID,
						$base->getLang('Signa Resep')	=> '?mod=masterdata_ruprak&cmd=signa_resep&' . MYSID,
						$base->getLang('List Arsip Laporan')	=> '?mod=masterdata_ruprak&cmd=list_report&' . MYSID,
						// $base->getLang('Tambah Alasan PR / PO')				=> '?mod=alasan_po_form&type=add&' .MYSID,
    		// 	        $base->getLang('Data Alasan PR / PO')				=> '?mod=alasan_po_list&type=list&' . MYSID,
    		)),   

	        	
				$base->getLang('Administrasi') => array('setup.png',
	                array(
						$base->getLang('Administrasi Pendaftaran')	=> '?mod=adm_rawat_jalan&' . MYSID,
      	        		$base->getLang('Administrasi Rawat Inap') 	=> '?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&' . MYSID,
      	        		$base->getLang('Materai') 					=> '?mod=masterdata_materai&cmd=view_masterdata_materai&' . MYSID,
	                )),

				$base->getLang('Manajemen Kamar') => '?mod=masterdata_kamar&cmd=view_masterdata_materai&' . MYSID,
                $base->getLang('MCU') => array('setup.png',
                    array(
						$base->getLang('Daftar Paket') => '?mod=mcu_sub_setup&cmd=list_paket_mcu&' . MYSID,
						$base->getLang('Setup Module') => '?mod=mcu_sub_setup&cmd=mcu_setup_module&' . MYSID,
						$base->getLang('Setup Report Template') => '?mod=mcu_sub_setup&cmd=mcu_setup_report_template&' . MYSID,
                    )),
      	        $base->getLang('Departemen') => '?mod=poly_ctrl&cmd=poly_dept_list&' . MYSID,
                $base->getLang('Gudang') => '?mod=gudang_list&' . MYSID,
                $base->getLang('Poliklinik') => array('setup.png', 
                    array(
                        //$base->getLang('Data Poliklinik')=> '?mod=poly_list&' . MYSID,
                        $base->getLang('Data Tindakan Poliklinik') => '?mod=poly_tindakan&'.MYSID,
						$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
						//$base->getLang('Setup Pembagian Dokter')=> '?mod=poly_share&cmd=pembagian_dokter&' . MYSID,
						$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID
                    )),

				$base->getLang('Penunjang Medis') => array('setup.png',
	                array(
						$base->getLang('Laboratorium')	=> '?mod=setup_lab&' . MYSID,
						$base->getLang('Radiologi') 	=> '?mod=setup_jns_periksa&' . MYSID,
	                )),

				//$base->getLang('Rehab Medik') => '?mod=rehab_medik_setup&' . MYSID,
				//$base->getLang('IGD') => '?mod=setup_igd&' . MYSID,
				/*$base->getLang('IGD') =>array('setup.png',
                    array(
                        $base->getLang('Tambah Tindakan IGD') => '?mod=ugd_assign&' . MYSID,
						$base->getLang('List Tindakan IGD')=> '?mod=ugd_list&' . MYSID
                    )),*/
              	//$base->getLang('Dokter') => '?mod=doctor_assign&' . MYSID,
               //  $base->getLang('Dokter') => array('setup.png',
               //      array(
               //          $base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
    			        // $base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
    			        // $base->getLang('Tipe Dokter')=> '?mod=masterdata_ruprak&cmd=tipe_dokter&' .MYSID,
               //      )),

				//$base->getLang('General Setup') => '?mod=masterdata_general_setup&' . MYSID,
				//$base->getLang('Konfigurasi Setup') => '?mod=masterdata_config_setup&' . MYSID,
      	        //$base->getLang('Paket Askes') => '?mod=paket_rawat&cmd=daftar_paket_rawat&' . MYSID,
				#$base->getLang('Membership') => '?mod=mst_membership&cmd=list_member_mst&' . MYSID,
				#$base->getLang('Ruang Praktek') => '?mod=masterdata_ruprak&cmd=list_ruprak&' . MYSID,

				$base->getLang('Diagnosa (NCP)') => array('setup.png',
	                array(
						$base->getLang('diagnosa keperawatan (NCP)')	=> '?mod=masterdata_ruprak&cmd=diagnosa_keperawatan&' . MYSID,
						$base->getLang('Diagnosa Gizi (NCP)') 			=> '?mod=masterdata_ruprak&cmd=diagnosa_gizi&' . MYSID,
					)),
				// // start hendri 10-05-2018
				// $base->getLang('Alasan PO') => array('setup.png',
    //                 array(
    //                     $base->getLang('Tambah Alasan PO') => '?mod=alasan_po_form&type=add&' .MYSID,
    // 			        $base->getLang('Data Alasan PO')=> '?mod=alasan_po_list&type=list&' . MYSID
    //                 ))
				// // end hendri 10-05-2018

								/*
      	        $base->getLang('Paket Askes') => '?mod=askes_paket&cmd=askes_paket_list&' . MYSID,
								$base->getLang('Paket Umum') => array('setup.png',
                    array(
                        $base->getLang('Daftar Paket') => '?mod=package&cmd=list_paket&' . MYSID,
												$base->getLang('Tambah Paket') => '?mod=package&cmd=add_paket&' . MYSID,
												$base->getLang('Referensi PAKET') 	 => '?mod=package&cmd=paket_list&' . MYSID,
											)),*/
				$base->getLang('Lepas Relasi Ibu dan Bayi') => '?mod=masterdata_ruprak&cmd=lepas_momchild&' . MYSID,
				$base->getLang('Persentase Jasa Keperawatan') => '?mod=masterdata_ruprak&cmd=jasa_keperawatan&' . MYSID,
			)),	
			$base->getLang('Upload')=> array('uploads.png',
			array(
				$base->getLang('Pegawai')  => '?mod=upload_patient&cmd=form_upload_pegawai&' . MYSID,
				$base->getLang('Pasien')  => '?mod=upload_patient&cmd=form_upload&' . MYSID,
				$base->getLang('Tarif Peralatan')  => '?mod=upload_peralatan&cmd=form_upload_peralatan&' . MYSID,
				$base->getLang('Tarif Laboratorium')  => '?mod=upload_tarif_lab&' . MYSID,
				$base->getLang('Tarif Radiologi') => '?mod=upload_tarif_rad&' . MYSID,
				$base->getLang('Tarif Tindakan') => '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
				$base->getLang('Tarif Visite Dokter') => '?mod=tarif_visite_upload&' . MYSID,
				$base->getLang('Tarif Operasi') => '?mod=tarif_operasi_upload&' . MYSID,
				$base->getLang('MCU') => array('setup.png',
	                array(
						$base->getLang('MCU Module')			=> '?mod=mcu_sub_setup&cmd=mcu_updol_module&' . MYSID,
						$base->getLang('MCU Paket') 			=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket&' . MYSID,
						$base->getLang('MCU Paket Detail') 		=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_detail&' . MYSID,
						$base->getLang('MCU Paket Penjamin') 	=> '?mod=mcu_sub_setup&cmd=mcu_updol_paket_penjamin&' . MYSID,
	                )),
                $base->getLang('Satuan Dosis') => '?mod=masterdata_migrasi_import&cmd=import_obat_satuan_dosis&' . MYSID,
				
				//$base->getLang('Tarif Rawat Inap')  => '?mod=upload_tarif_ranap&' . MYSID,
				//$base->getLang('Tarif Askes') => '?mod=upload_askes&cmd=form_upload&' . MYSID		
			)),
				$base->getLang('Tarif')=> array('tariff.png',array(
          $base->getLang('Periode Tarif') => '?mod=periode_tarif&' . MYSID,
          $base->getLang('Penyamaan / Copy Tarif')=> array('tariff.png',array(
						$base->getLang('Penyamaan Komponen Tarif Kelas') 	=> '?mod=kelas_tarif_clone&' . MYSID,					
						$base->getLang('Laporan Penyamaan Tarif') 	=> '?mod=kelas_tarif_clone&cmd=laporan_penyamaan&' . MYSID,					
          )),
					$base->getLang('Daftar Group Tarif')  				=> '?mod=pricelist&cmd=list&' . MYSID,
					$base->getLang('Buat Group Tarif Dari Template')  	=> '?mod=pricelist&cmd=create_copy&' . MYSID,
					// $base->getLang('Perubahan Group Tarif')  				=> '?mod=pricelist&cmd=markup_tarif&' . MYSID,
					// $base->getLang('Perubahan Tarif (Wizard)')  		=> '?mod=pricelist&cmd=markup_tarif_wizard&' . MYSID,
			)),
				$base->getLang('Form Builder')=> array('tariff.png',array(
                    $base->getLang('Dokumen').':target="_blank"' => 'index5.php#m/form_builder/?cmd=list_askep&' . MYSID,
                    $base->getLang('Clinical Pathway').':target="_blank"' => 'index5.php#m/patient/clinical_pathway/?cmd=list_cp&' . MYSID,
			)),

			$base->getLang('Control Panel') =>array('setup.png','?mod=masterdata_control_panel&' . MYSID),
	 	);
			}
		
		$mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_upload($base)
  {
  	$tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->defineDynamicBlock('lst');
	$tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));
	
	$menus = array(		
		$base->getLang('Upload Tarif Askes') 	=> '?mod=upload_askes&cmd=form_upload&' . MYSID,		
		$base->getLang('Upload Pasien') 		=> '?mod=upload_patient&cmd=form_upload&' . MYSID,
		$base->getLang('Upload Tarif Rad')	=> '?mod=upload_tarif_rad&' . MYSID,
		$base->getLang('Upload Tarif Rawat Inap')	=> '?mod=upload_tarif_ranap&' . MYSID,
		//$base->getLang('Upload Advertisement') => '?mod=plasma_&cmd=form_upload&' . MYSID,
		//$base->getLang('Upload Advertisement') => '?mod=plasma_&cmd=form_upload&' . MYSID,
	);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
	$this->tpl =& $tpl;
  }
  
  function sub_setup($base)
  {
  	$tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->defineDynamicBlock('lst');
	$tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang($this->modname)));
	
	$menus = array(		
		$base->getLang('MCU')=> '?mod=mcu_setup&' . MYSID,
		$base->getLang('Poliklinik') => '?mod=setup_poly&'.MYSID,
		$base->getLang('Laboratorium') => '?mod=setup_lab&' . MYSID,
		$base->getLang('Setup Jenis Pemeriksaan')   => '?mod=setup_jns_periksa&' .MYSID,
		$base->getLang('Rehab Medik')   => '?mod=rehab_medik_setup&' .MYSID,
		$base->getLang('IGD') => '?mod=setup_igd&'.MYSID,
		$base->getLang('Dokter') => '?mod=doctor_assign&' .MYSID,
		//$base->getLang('Ruang Bedah') => '?mod=ops_menu&' . MYSID,
		$base->getLang('General Setup')=> '?mod=masterdata_general_setup&' . MYSID,
		$base->getLang('Setup Paket Askes') => '?mod=askes_paket&cmd=askes_paket_list&' . MYSID,
		$base->getLang('Setup Paket') => '?mod=package&cmd=list&' . MYSID,
		//$base->getLang('Upload Advertisement') => '?mod=plasma_&cmd=form_upload&' . MYSID,
	);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
	//$this->tpl =& $tpl;
  }

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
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


  function sub_menu_hospital($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->Assign('SUBMODULENAME',$base->getLang('Pelayanan RS'));
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      $base->getLang('Peralatan') => '?mod=masterdata_equipment&cmd=list&' . SID,
      $base->getLang('Instalasi Medis')=> '?mod=masterdata&cmd=instalasi&' . SID,
			$base->getLang('OneDayCare ') => '?mod=onedaycare&' . SID,
			$base->getLang('Persalinan') => '?mod=persalinan&' . SID);

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_masterdata_control_panel($base) /*{{{*/
	{
	   
    //       $base->db->debug = true;
        $tpl = $base->_get_tpl('control_panel.html');
		
		$tpl->defineDynamicBlock('row');
		$data = $this->get_var('data');
		$deskripsi = $this->get_var('deskripsi');
		$cgid = $this->get_var('cgid');
				
		// $sql_cb = "select cg_name,cgid from configs_group order by cg_urutan"; //tidak rapih combo nya
		$sql_cb = "select cg_name,cgid from configs_group order by cg_name";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmb = $rs_cb->getmenu2('cgid',$cgid,true,false,0,'class="textbox"');	
		
		$tpl->assign(array(
			'TITLE'		=> $img.$base->getLang('Control Panel'),
			'DESC'		=> $base->getLang('Deskripsi'),
			'DATA'		=> $base->getLang('Data'),
			'TYPE'		=> $base->getLang('Tipe'),
			'Group'		=> $base->getLang('Group'),
			'VDESKRIPSI'=> $deskripsi,
			'vdata'		=> $data,
			'CBGROUP'	=> $cmb,
			'VDISADMIN' => $this->S['userdata']->pid == 1 ? '' : 'none', // new_config_file
			'SID'		=> MYSID,
		));
		
		$addsql = '';
		$addsql2 = '';
		
		if ($data != '') 
		{
			$addsql .= " AND lower(a.data) like '%".strtolower($data)."%'" ;
			$addsql2 .= " AND lower(a.data) like '%".strtolower($data)."%'" ;
		}
		
		if ($deskripsi != '') 
		{
			$addsql .= " AND lower(a.description) like '%".strtolower($deskripsi)."%'" ;
			$addsql2 .= " AND lower(a.keterangan) like '%".strtolower($deskripsi)."%'" ;
		}
		
		if ($cgid)
		{
			$addsql .= " AND a.cgid = ".$cgid." " ;
			$addsql2 .= " AND a.cgid = ".$cgid." " ;
		}
		
		$sql = "SELECT *
				FROM (
						(SELECT  a.confname, a.description, a.data, a.data_type, a.cgid, b.cg_name, b.cg_urutan, 1 as conftype, a.is_editable
						FROM configs_rs  a, configs_group b
						WHERE a.cgid = b.cgid AND a.is_show is true 
							  {$addsql})					
						UNION ALL					
						(SELECT  a.confname, a.keterangan as description, a.data, '' as data_type, a.cgid, b.cg_name, b.cg_urutan, 2 as conftype, a.is_editable
						FROM configs a, configs_group b
						WHERE a.cgid = b.cgid AND a.is_show is true 
							  {$addsql2} )
					 ) aa
				ORDER BY  aa.cg_name, aa.cg_urutan, aa.description";
		
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
		while(!$rs->EOF)
		{
			//B: buat_mobile_jkn
			if($this->S['userdata']->pid != 1){
				if(
						$rs->fields['confname'] == 'base_url_cloud_jkn_mobile' ||
						$rs->fields['confname'] == 'password_jkn_mobile_cloud' ||
						$rs->fields['confname'] == 'username_jkn_mobile_cloud'
					)
				{
					$rs->movenext();
					continue;
				}
			}
			//E: buat_mobile_jkn

			if($old_group != $rs->fields['cgid'])
				$configsub = '<tr><td colspan="2" class="bg-color-blueLight"><strong>'.strtoupper($rs->fields['cg_name']).'</strong></td></tr>';
			else
				$configsub = '';
			
			if($rs->fields['is_editable']=='t')
				$desc = '<a href="?mod=edit_masterdata_control_panel&confname='.$rs->fields['confname'].'&type='.$rs->fields['conftype'].'&'.MYSID.'" onClick="NewWindow(this.href,\'\',600,308,\'auto\');return false;">'.$rs->fields['description'].'</a>';
			else
				$desc = $rs->fields['description'];
			
			$tpl->assignDynamic('row',array(
				'CONFIGSUB'	=> $configsub,
				'VCONFNAME'	=> $rs->fields['confname'],
				'VDESC'		=> $desc,
				'VDATA'		=> $rs->fields['data'],
				'VTYPE'		=> $rs->fields['data_type'],
				'TYPE'		=> $rs->fields['conftype']
			));
			$tpl->parseConcatDynamic('row');
			
			$old_group = $rs->fields['cgid'];			
			
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	function sub_edit_masterdata_control_panel($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('control_panel_edit.html');
		$confname = $this->get_var('confname');
		$type = $this->get_var('type');
		
		if($type==1)
			$sql = "select * from configs_rs where confname='$confname'";
		
		if($type==2)
			$sql = "select * from configs where confname='$confname'";
			
		$rs  = $base->dbQuery($sql);

		# myTask : Konfirmasi Pasien Pulang di Farmasi
		$cbgroup = false;
		if ( $confname == 'group_farmasi_alert' )
		{
			$rsgroup = $base->dbQuery("SELECT wgname, wgid FROM web_group ORDER BY wgname");
			$cbgroup = $rsgroup->getMenu2('wgid[]','',false,0,false,'id="cbgroup" multiple');
		}

		$tpl->assign(array(

			'execjs' => $confname == 'group_farmasi_alert' ? 'yes' : 'no', # myTask : Konfirmasi Pasien Pulang di Farmasi
			'cbgroup' => $cbgroup, # myTask : Konfirmasi Pasien Pulang di Farmasi

			'VCONFNAME'	=> $confname,
			'VDESC'		=> ($type==1) ? $rs->fields['description'] : $rs->fields['keterangan'],
			
			'description'	=> ($type==1) ? 'description' : 'keterangan',
			
			'VDATA'		=> $rs->fields['data'],
			'VTYPE'		=> $rs->fields['data_type'],
			
			'TITLE'		=> $base->getLang('Edit Control Panel'),
			'DESC'		=> $base->getLang('Deskripsi'),
			'DATA'		=> $base->getLang('Data'),
			'TYPE'		=> $base->getLang('tipe data').":"."&nbsp;",
			
			'MYTYPE'	=> $type,
			
			'SUBMIT'	=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*/
		
	function sub_act_edit_masterdata_control_panel($base) /*{{{*/
	{
		$type = $this->get_var('type');
		
		$confname = $this->get_var('confname');
		$data = $this->P;
		
		# myTask : Konfirmasi Pasien Pulang di Farmasi
		if ( $confname == 'group_farmasi_alert' )
		{
			$wgid = $this->get_var('wgid');
			if ( $wgid )
			{
				$data['data'] = implode(',', $wgid);
			}
		}

		$data_before[$confname] = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = '".$confname."' "); //new_config_file

		if($type==1)
			$sql = "select * from configs_rs where confname='$confname'";
		
		if($type==2)
			$sql = "select * from configs where confname='$confname'";
			
		$rs  = $base->dbQuery($sql);
		$sqlu= $base->db->getUpdateSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
			//B: buat_mobile_jkn
			LoadClass('modules.webservice');
			$tpr 		= new webservice($base);
			$oke = $tpr->sub_send_conf($base,$confname,$this->P['data']);
			// var_dump($oke);
			// die();
			//E: buat_mobile_jkn

			//B: new_config_file (loadclass webservice harus udh ada diatasnya)
			$data_after[$confname] = $this->P['data'];
			$tpr->sub_set_config_file($base, json_encode($data_after), json_encode($data_before), 1);
			//E: new_config_file
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.close();window.opener.location.reload();</script>");
	} /*}}}*/
		
	function sub_general_setup($base) /*{{{*/
	{
		//$base->db->debug = true;
        $tpl = $base->_get_tpl('general_setup_list.html');
		
		$tpl->defineDynamicBlock('row');
		$data = $this->get_var('data');
		$deskripsi = $this->get_var('deskripsi');
		//$img = "<img src=images/icon/setup.gif width='20' height='20'>";
		$tpl->assign(array(
			'TITLE'		=> $img.$base->getLang(' General Setup'),
			'DESC'		=> $base->getLang('Deskripsi'),
			'DATA'		=> $base->getLang('Data'),
			'TYPE'		=> $base->getLang('Tipe'),
			'VDESKRIPSI'=> $deskripsi,
			'vdata'		=> $data,
			'SID'		=> MYSID,
		));
		if (($deskripsi != '') && ($data != '')) $addsql .= " WHERE lower(description) like '%".strtolower($deskripsi)."%' AND lower(data) like '%".strtolower($data)."%'" ;
		else if ($data != '') $addsql .= " WHERE lower(data) like '%".strtolower($data)."%'" ;
		else if ($deskripsi != '') $addsql .= " WHERE lower(description) like '%".strtolower($deskripsi)."%'" ;
		
		
		$sql = "select * from configs_rs {$addsql} ORDER BY description";
		
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VCONFNAME'	=> $rs->fields['confname'],
				'VDESC'		=> $rs->fields['description'],
				'VDATA'		=> $rs->fields['data'],
				'VTYPE'		=> $rs->fields['data_type'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_edit_general_setup($base) /*{{{*/
	{
	   //$base->db->debug = true;
		$tpl = $base->_get_tpl('general_setup_edit.html');
		$confname = $this->get_var('confname');
		$sql = "select * from configs_rs where confname like'%$confname%'";
		$rs  = $base->dbQuery($sql);
		$tpl->assign(array(
			'VCONFNAME'	=> $confname,
			'VDESC'		=> $rs->fields['description'],
			'VDATA'		=> $rs->fields['data'],
			'VTYPE'		=> $rs->fields['data_type'],
			
			'TITLE'		=> $base->getLang('Edit General Setup'),
			'DESC'		=> $base->getLang('Deskripsi'),
			'DATA'		=> $base->getLang('Data'),
			'TYPE'		=> $base->getLang('tipe data').":"."&nbsp;",
			
			'SUBMIT'	=> $base->getLang('Simpan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_edit_general_setup($base) /*{{{*/
	{
	   //$base->db->debug =true;
		$confname = $this->get_var('confname');
		$data = $this->P;
		$sql = "select * from configs_rs where confname like '%$confname%'";
		$rs  = $base->dbQuery($sql);
		$sqlu= $base->db->getUpdateSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		
	} /*}}}*/
	
	//UPLOAD / DOWNLOAD TARIF
  function sub_setup_tarif_ranap($base)/*{{{*/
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
      $deptname = $base->dbGetOne("SELECT name_short FROM department WHERE did=".intval($did));
      $fgname = $base->dbGetOne("SELECT fgname,fgid FROM firm_group WHERE fgid=".intval($fgid));
      $ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));

      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename="Tariff '.$deptname.'.csv"');

      $separator = "\t";
      //line1=header
      $hdr = array("TTID","TARIFF TYPE","FGID","FIRM GROUP","DID","RUANG");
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
        FROM department a
        JOIN poly_tdk_sub d ON (a.did=d.did)
        JOIN poly_tdk_list b ON (d.ptsid=b.ptsid)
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
        
        //cleaning up
        $sql = "DELETE FROM poly_tdk_tarif WHERE ptiid={$csv[0][0]}
            AND fgid={$fgid} AND ttid={$ttid}";
        //echo $sql . "<br>\r\n";
        if ($ok) $ok = $base->dbquery($sql);
        else return $this->rollback_and_error_page($base,"CLEANING ERROR");

        //$base->db->debug = true;
        foreach($kelas as $n=>$hcid)
        {
          $tarif = floatval($csv[0][$n+4]);
          $total = floatval($csv[0][$n]) + floatval($csv[0][$n+1]) +floatval($csv[0][$n+2]) +floatval($csv[0][$n+3]);
		  
          if ($total > 0) $tarif = $total;
          if ($tarif > 0)
          {
            $osql = $sql;
            $sql = "INSERT INTO poly_tdk_tarif (ptiid,hcid,ttid,fgid,create_id,modify_id,tarif_tdk,cost_dr,cost_jp,cost_other,sales_rs) VALUES ({$csv[0][0]},$hcid,$ttid,$fgid,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$tarif,".floatval($csv[0][$n]).",".floatval($csv[0][$n+1]).",".floatval($csv[0][$n+2]).",".floatval($csv[0][$n+3]).")";
            if ($ok) $ok = $base->dbquery($sql);
            else return $this->rollback_and_error_page($base,"INSERT ERROR $osql");
          //echo $sql ."<br>\r\n";
          }
        }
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
    $sql = "SELECT name_short,did FROM department where did in (5,54) ORDER BY name_short";
    $rs = $base->dbQuery($sql);
    $ptipe = $rs->getMenu2('did',$did,false,0);

    $tpl->assign(array(
    'TTIPE'   => $ttipe,
    'CTIPE'   => $ctipe,
    'PTIPE'   => $ptipe,
    'Company Type' => $base->getLang('Tarif Group Perusahaan'),
    'Tariff Type'  => $base->getLang('Tarif Dokter'),
    'Poly Type'=> $base->getLang('Tipe Poly'),
    'Download Tarif' => $base->getLang('Download Tarif Rawat Inap'),
    ));
    $this->tpl = $tpl;
  }  /*}}}*/

  function sub_dept_lokasi_plasma_ngaco($base)
	{
		$tpl = $base->_get_tpl('masterdata.dept_lokasi_plasma.html');
		$tpl->defineDynamicBlock('row');
		$plid = $this->get_var('plid', -1);
		$plname = $this->get_var('plname');
		$act = $this->get_var('act');
		

		if($plname!='')
			$sql_filter .= " AND LOWER(a.plname) LIKE '%".strtolower($plname)."%'";


		$sql = "SELECT * 
				FROM plasma_lokasi a
				WHERE 1=1 ".$sql_filter." 
				ORDER BY plid";
		$rs = $base->dbQuery($sql);

		if($rs->EOF)
			$tpl->assign('row','<tr><td colspan="4">'.$base->getLang('Data Kosong').'</td></tr>');
		
		$no = 1;
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'PLID'			=> $rs->fields['plid'],
				'VPLNAME'		=> $rs->fields['plname'],
				'MYSID'			=> MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'No'								=>	$base->getLang('No'),
			'Nama'								=>	$base->getLang('Nama'),
			'Tambah'							=>	$base->getLang('Tambah'),
			'Daftar Lokasi Plasma'				=>	$base->getLang('Daftar Lokasi Plasma'),
			'Setup Lokasi Plasma'				=>	$base->getLang('Setup Lokasi Plasma'),
			'Nama Lokasi Plasma'				=>	$base->getLang('Nama Lokasi Plasma'),
			'Fungsi'							=>  $base->getLang('Fungsi'),
			'VPLNAME'							=>	$plname,	
			'Cari'								=>  $base->getLang('Cari'),
			'Hapus data ini'					=>	$base->getLang('Hapus data ini'),
			'MYSID'								=>	MYSID
		));
		
		$this->tpl = $tpl;
	}

	function sub_dept_lokasi_plasma_add($base)
	{
		$tpl = $base->_get_tpl('masterdata.dept_lokasi_plasma_add.html');

		$act = $this->get_var('act');
		$plid = $this->get_var('plid', -1);

		$sql = "SELECT * FROM plasma_lokasi WHERE plid = $plid";
		$rs = $base->dbQuery($sql);

		$tpl->assign(array(
			'Setup Lokasi Plasma'		=>	$base->getLang('Setup Lokasi Plasma'),
			'Nama Lokasi Plasma'		=>	$base->getLang('Nama Lokasi Plasma'),
			'PLID'						=> 	$plid,
			'ACT'						=> 	$act,
			'VPLNAME'					=>	$rs->fields['plname'],	
			'SUBMIT'					=> $base->getLang('Simpan'),
			'BATAL'						=> $base->getLang('Batal'),
			'MYSID'						=>	MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_dept_lokasi_plasma_act($base)
	{
		$act = $this->get_var('act');

		$bid = $this->get_var('bid', -1);
		$plid = $this->get_var('plid', -1);

		$rec['bid'] = $this->get_var('bid');
		$rec['plname'] = $this->get_var('plname');

		if($act=='add') 
		{
			$sql = "SELECT * FROM plasma_lokasi WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$sqlu = $base->db->getInsertSql($rs, $rec);
			$msg = 'Data berhasil disimpan';
		} 
		elseif($act=='edit') 
		{
			$sql = "SELECT * FROM plasma_lokasi WHERE plid=$plid";
			$rs = $base->dbQuery($sql);

			$sqlu = $base->db->getUpdateSql($rs, $rec);
			$msg = 'Data berhasil diubah';
		}
		elseif($act=='del') 
		{
			$sqlu = "DELETE FROM plasma_lokasi WHERE plid = $plid";
			$msg = 'Data berhasil dihapus';
		}		
		
		if($sqlu != '')
			$ok = $base->dbQuery($sqlu);

		die('<script language="javascript">
							alert("'.$msg.'");
							window.close();
							window.opener.location.reload();
					</script>');
	}
	
	function sub_dept_lokasi_plasma($base)
	{
		$tpl = $base->_get_tpl('masterdata.dept_lokasi_plasma.html');
		$tpl->defineDynamicBlock('row');
		$plid = $this->get_var('plid', -1);
		$act = $this->get_var('act');
		
		if($act=='add') {
			$sql = "SELECT * FROM plasma_lokasi WHERE plid=$plid";
			$rs = $base->dbQuery($sql);
			
			$rec['plname'] = $this->get_var('plname');
			$rec['pid'] = $this->get_var('pid');
			if($rs->EOF) { # INSERT
				$sqlu = $base->db->getInsertSql($rs, $rec);
			} else { # UPDATE
				$sqlu = $base->db->getUpdateSql($rs, $rec);
			}
			$ok = $base->dbQuery($sqlu);
			die('<script language="javascript">
								window.location.replace(\'?mod=masterdata_plasma&'.MYSID.'\');
						</script>');
		} elseif($act=='del') {
			$sql = "DELETE FROM plasma_lokasi WHERE plid = $plid";
			$base->dbQuery($sql);
			die('<script language="javascript">
								window.location.replace(\'?mod=masterdata_plasma&'.MYSID.'\');
						</script>');
		}
		
		$sql = "SELECT * FROM plasma_lokasi ORDER BY plid";
		$rs = $base->dbQuery($sql);
		$no = 1;
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'PLID'		=> $rs->fields['plid'],
				'VPLNAME'	=> $rs->fields['plname'],
				'MYSID'		=> MYSID,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$sql = "SELECT * FROM plasma_lokasi WHERE plid = $plid";
		$rs = $base->dbQuery($sql);

		$id_plasma = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_plasma'");
		$rs_pl = $base->dbQuery("SELECT name_real,pid FROM person WHERE pid IN (".$id_plasma.")");
		$cbplasma=$rs_pl->getMenu2('pid',$rs->fields['pid'],true,0,true,'class="textbox"');
				
		$tpl->assign(array(
			'No'												=>	$base->getLang('No'),
			'Nama'											=>	$base->getLang('Nama'),
			'Daftar Lokasi Plasma'			=>	$base->getLang('Daftar Lokasi Plasma'),
			'Setup Lokasi Plasma'				=>	$base->getLang('Setup Lokasi Plasma'),
			'Nama Lokasi Plasma'				=>	$base->getLang('Nama Lokasi Plasma'),
			'PLID'											=> 	$plid,
			'VPLNAME'										=>	$rs->fields['plname'],		
			'SUBMIT'										=>	$base->getLang('SUBMIT'),
			'Hapus data ini'						=>	$base->getLang('Hapus data ini'),
			'CBPLASMA'		=> $cbplasma,
			'MYSID'											=>	MYSID
		));
		
		$this->tpl = $tpl;
	}

	function sub_daftar_dept_plasma($base)
	{		
		$tpl = $base->_get_tpl('masterdata.dept_plasma.html');
		$tpl->defineDynamicBlock('row');
		
		$plid = $this->get_var('plid');
		
		if($plid == '')
			die('PILIH LOKASI PLASMA');
		
		$namalokasi = $base->dbgetone('SELECT plname FROM plasma_lokasi WHERE plid = '.$plid);
		
		$sql = "SELECT a.name_short, a.did, b.plid
				FROM department a
					 LEFT JOIN plasma_dept b ON a.did = b.did AND b.plid = ".$plid."
				WHERE a.is_sub_dept IS TRUE AND
					  a.dept_type = '0' AND
					  a.is_del IS NOT TRUE AND
					  a.admit_outpatient IS TRUE
				ORDER BY a.name_short ";
		
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');
		
		while(!$rs->EOF)
		{			
			$tpl->assignDynamic('row',array(
				'DID' 		=> $rs->fields['did'],
				'CHKPILIH'	=> ($rs->fields['plid'] == $plid) ? 'checked="checked"' : '',
				'DEPTNAME' 	=> $rs->fields['name_short'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'Daftar Departemen Plasma'	=>	$base->getLang('Daftar Departemen Plasma'),
			'VLOKASIPLASMA'				=> $base->getLang('Nama Lokasi Plasma').' : '.$namalokasi, 
			'Pilih'						=>	$base->getLang('Pilih'),
			'Nama'						=>	$base->getLang('Nama Departemen'),
			'PLID'						=> $plid,
			'SIMPAN'					=> $base->getLang('Simpan'),
			'MYSID'						=>	MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	
	function sub_act_daftar_dept_plasma($base)
	{		
		// $base->db->debug = true;	

		$plid = $this->get_var('plid');
		$pilih = $this->get_var('pilih');
		
		// $this->myprint_r($pilih);

		if(is_array($pilih))
		{
			$base->db->beginTrans();

			$sqli = array();

			// hapus yang ngga dichecklist lagi
			$sqld = "DELETE FROM plasma_dept WHERE plid= ".$plid." AND did NOT IN (".implode(",", $pilih).")";
			$ok = $base->dbQuery($sqld);

			foreach($pilih as $k => $v)
			{
				$cek = $base->dbgetone("SELECT pldid FROM plasma_dept WHERE plid = ".$plid." AND did =".$k);

				if($cek=='')
				{
					$sqli = "INSERT INTO plasma_dept (plid, did) VALUES (".$plid.", ".$k.")";
					$ok = $base->dbQuery($sqli);
				}
			}			
		
			/*-----------------DEBUG-----------------*/
			if($base->db->debug)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			/*-----------------DEBUG-----------------*/
			
			if($ok)
			{
				$base->db->CommitTrans();		
				$error_msg = 'Data telah disimpan.';
			}
			
		}
						
		die('<script language="javascript">alert(\''.$error_msg.'\');window.close();</script>');
	}


  function sub_monitor_old ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $jeda = $this->get_var('jeda',7);
    $now = date('H:i:s');
    $top = array();$tops = '';
    $tops .= "==============================TOP RESULT============================\n";
    exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    foreach ($top as $k=>$v) $tops .= $v ."\n";

    $tops .= "\n==============================PS RESULT============================\n";
    $top = array();
    exec('ps -ax -k-pcpu -o pid,user,pcpu,%mem,cmd|head -n 40',$top);
    foreach ($top as $k=>$v) $tops .= substr($v,0,90) ."\n";
    //
    $sql = "SELECT *,(NOW()-query_start) as waktu FROM pg_stat_activity 
      ORDER BY current_query DESC, waktu DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="listing">
      <table border=1><tr><td>PID</td><td>IP</td><td>TIME</td><td>DB</td><td>QUERY</td></tr>';
    while (!$rs->EOF)
    {
      $stat .= "<tr><td>{$rs->fields['procpid']}</td><td>{$rs->fields['client_addr']}</td><td>{$rs->fields['waktu']}</td><td>{$rs->fields['datname']}</td><td><pre>".htmlentities($rs->fields['current_query'])."</pre></td></tr>\n";
      $rs->moveNext();
    }
    $stat .= "</table></div>";


    $ref = "<META http-equiv=\"refresh\" content=\"$jeda;URL=?mod=masterdata_dept_plasma_popup&cmd=monitor&jeda=$jeda\">";
    if ($this->get_var('stop') != '') $ref = '';


    $tpl->Assign('ONE',"
        $ref
        <br>
        <form action='' method='GET'>
        <b>MONITORING</b> Time: $now<br>
        <input type=hidden name='mod' value='masterdata_dept_plasma_popup'>
        <input type=hidden name='cmd' value='monitor'>
        Interval: <input type=text name='jeda' value='$jeda'><br>
        <input type=submit name='submit' value='START & Update Interval'>
        <input type=submit name='stop' value='STOP'>
        </form>
        <br>
        <table border=1>
        <tr>
        <td>
        <pre>
        $tops
        </pre>
        </td>
        <td valign=top>$stat</td>
        </tr>
        </table>

        ");
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_monitor ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $jeda = $this->get_var('jeda',7);
    $now = date('H:i:s');
    $top = array();$tops = '';
    $tops .= "==============================TOP RESULT============================\n";
    exec('top -b -n 1 -d 0.5 |head -n 30',$top);
    foreach ($top as $k=>$v) $tops .= $v ."\n";

    $tops .= "\n==============================PS RESULT============================\n";
    $top = array();
    exec('ps -ax -k-pcpu -o pid,user,pcpu,%mem,cmd 2>/dev/null|head -n 40',$top);
    foreach ($top as $k=>$v) $tops .= substr($v,0,90) ."\n";
    //
    $sql = "SELECT *,(NOW()-query_start) as waktu FROM pg_stat_activity 
      ORDER BY query DESC, waktu DESC";
    $rs = $base->dbquery($sql);
    $stat = '<div class="listing">
      <table border=1><tr><td>PID</td><td>CMD</td><td>IP</td><td>TIME</td><td>DB</td><td>QUERY</td></tr>';
    while (!$rs->EOF)
    {
      $stat .= "<tr><td>{$rs->fields['pid']}</td><td><a href='?mod=masterdata_dept_plasma_popup&cmd=kill_pid&pid={$rs->fields['pid']}' target='_blank' onClick=\"if (confirm('Stop proses ini?')){return true;}else return false;\">Kill</a></td><td>{$rs->fields['client_addr']}</td><td>{$rs->fields['waktu']}</td><td>{$rs->fields['datname']}</td><td><pre>".htmlentities($rs->fields['query'])."</pre></td></tr>\n";
      $rs->moveNext();
    }
    $stat .= "</table></div>";


    $ref = "<META http-equiv=\"refresh\" content=\"$jeda;URL=?mod=masterdata_dept_plasma_popup&cmd=monitor&jeda=$jeda\">";
    if ($this->get_var('stop') != '') $ref = '';


    $tpl->Assign('ONE',"
        $ref
        <br>
        <form action='' method='GET'>
        <b>MONITORING</b> Time: $now<br>
        <input type=hidden name='mod' value='masterdata_dept_plasma_popup'>
        <input type=hidden name='cmd' value='monitor'>
        Interval: <input type=text name='jeda' value='$jeda'><br>
        <input type=submit name='submit' value='START & Update Interval'>
        <input type=submit name='stop' value='STOP'>
        </form>
        <br>
        <table border=1>
        <tr>
        <td>
        <pre>
        $tops
        </pre>
        </td>
        <td valign=top>$stat</td>
        </tr>
        </table>

        ");
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_kill_pid ($base)/*{{{*/
  {
    $base->db->debug = true;
    $pid = $this->get_var('pid');
    $sql = "SELECT pg_cancel_backend($pid)";
    $base->dbquery($sql);
    die( "<script>alert('proses killed');window.close();</script>");
  }/*}}}*/
	
	function sub_list_ruprak ($base)/*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('list_ruprak.html');

	    $tpl->defineDynamicBlock('row');
	    $rmname = $this->get_var('rmname');

	    $addSQL = "";
	    if ($rmname) $addSQL .= "AND LOWER(room_name) LIKE LOWER('%$rmname%')";

	    $sql = "SELECT * FROM ruang_praktek WHERE 1=1 AND is_del IS FALSE $addSQL ORDER BY room_name";
	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF) $tpl->assign('row', '<tr><td align="center" colspan="3">Data Tidak Ditemukan</td></tr>');

	    $no = 1;
	    $fungsi = "";
	    while (!$rs->EOF) {
	    	$rpid = $rs->fields['rpid'];
	    	$is_aktif = $rs->fields['is_aktif'];

	    	$fungsi = '<img onclick="act_data(0, '.$rpid.');" title="Edit" src="images/icns/edit.gif" style="border: 0; cursor: pointer;">';
	    	$fungsi .= '<img onclick="act_data(1, '.$rpid.');" title="Delete" src="images/icns/delete.gif" style="border: 0; cursor: pointer;">';

	    	if ($is_aktif=='f') {
	    		$warna = 'style="background:red;"';
	    	}else{
	    		$warna = '';
	    	}

	    	$tpl->assignDynamic('row', array(
	    		'VNO'		=> $no++,
	    		'VRPID'		=> $rpid,
	    		'VNMROOM'	=> $rs->fields['room_name'],
	    		'VFUNGSI'	=> $fungsi,
	    		'VCOLOR'	=> $warna,
	    	));

	    	$tpl->parseConcatDynamic('row');
	    	$rs->moveNext();
	    }

	    $tpl->assign(array(
	    	'TITLE'		=> $base->getLang("List Ruangan Praktek"),
	    	'ROOMNAME'	=> $base->getLang("Nama Ruangan"),
	    	'VROOMNAME'	=> $rmname,
	    	'CARI'		=> $base->getLang("Tampil"),
	    	'NEW'		=> $base->getLang("New"),
	    	'NO'		=> $base->getLang("No"),
	    	'SID'		=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_add_ruprak ($base)/*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

  		$simpan = $this->get_var('simpan');
  		if ($simpan=='yes') {

  			$base->db->beginTrans();

  			$rpid_act = $this->get_var('rpid');
  			$rmname = $this->get_var('rmname');
  			$status = $this->get_var('status');
  			$user_id = $_SESSION['userdata']->pid;

  			$rec = array();
  			$rec['room_name'] = $rmname;
			$rec['is_aktif'] = $status;
			$rec['create_id'] = $user_id;
			$rec['modify_id'] = $user_id;

  			if ($rpid_act==''){
  				$sql = "SELECT * FROM ruang_praktek WHERE 1=2";
  				$newsql = $base->dbQuery($sql);
				$sql = $base->db->getInsertSQL($newsql,$rec);
  			}else{
  				$rec['modify_time'] = 'now()';
				$rec['modify_id'] = $user_id;

  				$sql = "SELECT * FROM ruang_praktek WHERE rpid=".$rpid_act;
  				$newsql = $base->dbQuery($sql);
				$sql = $base->db->getUpdateSQL($newsql,$rec);
  			}

			$ok = $base->dbQuery($sql);

			if ($base->db->debug) {
				$base->db->rollBackTrans();
				die('END DEBUG');
			}

			if ($ok) {
                $base->db->commitTrans();
                $msg = '1';
            }else {
                $base->db->rollbackTrans();
                $msg = '2';
            }

            $dtJSON[] = array(
                'alert_msg' => $msg,
            );

            die(json_encode($dtJSON));
  		}

	    $tpl = $base->_get_tpl('add_ruprak.html');

	    $rpid = $this->get_var('rpid');
	    $rmnm = $CHKAKTIF = $CHKNONAKTIF = "";

	    if ($rpid!='') {
	    	$sql = "SELECT * FROM ruang_praktek WHERE rpid=".$rpid;
	    	$rs = $base->dbQuery($sql);

	    	$rmnm = $rs->fields['room_name'];
	    	$CHKAKTIF = ($rs->fields['is_aktif']=='t') ? "checked=checked" : "";
	    	$CHKNONAKTIF = ($rs->fields['is_aktif']=='f') ? "checked=checked" : "";
	    }

	    $tpl->assign(array(
	    	'TITLE'			=> $base->getLang("Add Ruangan Praktek"),
	    	'VRPID'			=> $rpid,
	    	'ROOMNAME'		=> $base->getLang("Nama Ruangan"),
	    	'VROOMNAME'		=> $rmnm,
	    	'STATUS'		=> $base->getLang("Staus"),
	    	'AKTIF'			=> $base->getLang("Aktif"),
	    	'CHKAKTIF'		=> $CHKAKTIF,
	    	'NONAKTIF'		=> $base->getLang("Tidak Aktif"),
	    	'CHKNONAKTIF'	=> $CHKNONAKTIF,
	    	'SAVE'			=> $base->getLang("Simpan"),
	    	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_del_ruprak ($base)/*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$base->db->beginTrans();
		
		$rpid = $this->get_var('rpid');
		$user_id = $_SESSION['userdata']->pid;

		$sql = "UPDATE ruang_praktek SET is_del='t', user_del=$user_id WHERE rpid=".$rpid;
		$ok = $base->dbQuery($sql);

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('END DEBUG');
		}

		if ($ok) {
            $base->db->commitTrans();
            $msg = '1';
        }else {
            $base->db->rollbackTrans();
            $msg = '2';
        }

        $dtJSON[] = array(
            'alert_msg' => $msg,
        );

        die(json_encode($dtJSON));
  	}/*}}}*/

    function sub_tipe_dokter ($base) /*{{{*/
    {
      $tpl = $base->_get_tpl('tipe_dokter.html');

      $dp = New DateParse;
      $tpl->defineDynamicBlock('row');
      $key = trim($this->get_var('key'));

      $addSQL = "";
      if ($key)
        $addSQL = " AND LOWER(ttname) LIKE LOWER('%$key%')";

      $sql = "SELECT a.*, get_name(a.create_id) AS user_input, get_name(a.modify_id) AS user_edit
          FROM tariff_type a
          WHERE 1 = 1 $addSQL
          ORDER BY UPPER(a.ttname)";
      $rs = $base->dbQuery($sql);

      if ($rs->EOF) $tpl->assign('row', '<tr><td align="center" colspan="5">Data Tidak Ditemukan</td></tr>');

      $no = 1;
      while (!$rs->EOF)
      {
        $ttid = $rs->fields['ttid'];

        $tpl->assignDynamic('row', array(
          'VNO'     => $no++,
          'VTTID'     => $rs->fields['ttid'],
          'VTIPE_DOKTER'  => $rs->fields['ttname'],
          'VUSER_INPUT' => $rs->fields['user_input'].' [ '.$rs->fields['create_time'].' ]',
          'VUSER_EDIT'  => $rs->fields['user_edit'].' [ '.$rs->fields['modify_time'].' ]',
        ));

        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }

      $tpl->assign(array(
        'VKEY'  => $key,
        'SID' => MYSID
      ));

      $this->tpl = $tpl;
    } /*}}}*/

    function sub_tipe_dokter_add ($base) /*{{{*/
    {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('tipe_dokter_add.html');

      $ttid = $this->get_var('ttid', 0);
      $act = $this->get_var('act');

      if ($act == 'yes')
      {
        $base->db->BeginTrans();

          $record = array();
          $record['ttname'] = $this->get_var('ttname');
		  $record['service_code'] = $this->get_var('service_code');

          if ($ttid != 0)
          {
            $record['modify_id']  = $_SESSION['userdata']->pid;
            $record['modify_time']  = 'NOW()';

            $sql = "SELECT * FROM tariff_type WHERE ttid = ".$ttid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $record);
            $ok = $base->dbQuery($newsql);
          }
          else
          {
            $record['create_id']  = $record['modify_id'] = $_SESSION['userdata']->pid;

            $sql = "SELECT * FROM tariff_type WHERE 1 = 2";
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetInsertSQL($rs, $record);
            $ok = $base->dbQuery($newsql);
          }

          if ($base->db->debug)
          {
            $base->db->RollBackTrans();
            die('DEBUG SYSTEM');
          }

          if ($ok)
          {
            $base->db->CommitTrans();
            die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
          }
          else
          {
            $base->db->RollBackTrans();
            die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
          }
      }

      $sql = "SELECT * FROM tariff_type WHERE ttid = ".$ttid;
      $rs = $base->dbQuery($sql);

      $title = 'Tambah';
      if (!$rs->EOF)
      {
        $title = 'Edit';
        $ttid = $rs->fields['ttid'];
        $ttname = $rs->fields['ttname'];
		$service_code = $rs->fields['service_code'];
      }

      $tpl->assign(array(
          'TITLE'   => $base->getLang($title.' Tipe Dokter'),
          'VTTID'   => $ttid,
          'VTTNAME' => $ttname,
          'VSERVICECODE' => $service_code,
          'SID'   => MYSID,
      ));

      $this->tpl = $tpl;
    } /*}}}*/

    	function sub_diagnosa_keperawatan($base){
//  		$base->db->debug =true;
        $tpl = $base->_get_tpl('diagnosa_keperawatan_master.html');
	    $tpl->defineDynamicBlock('row');
	    $mod 	= $this->get_var('mod');
	    $cari 	= $this->get_var('cari');
	    $tipe 	= $this->get_var('tipe');
	    $from 	= $this->get_var('from');

			$sql_cb = "SELECT 'Assesment' AS type ,'a' AS tipe
							   UNION ALL
							   SELECT 'Planning' AS type, 'p' AS tipe";
			
			$rs_cb = $base->dbquery($sql_cb);			
			$cmb = $rs_cb->getmenu2('tipe',$tipe,false,false,0,'class="textbox"');	

      $tpl->Assign(array(
	      'from'    => $from,
	      'CARI'    => $cari,
	      'CMBTIPE'    => $cmb,
	      'MOD'    => $mod,
	      'DISP'		=> $from == 'SOAP' ? 'none' : '',
      ));
      $this->tpl = $tpl;

	    if ($cari !='')
	    		$addsql = " AND (UPPER(diagnosa) LIKE upper('%".$cari."%') or UPPER(kode) LIKE upper('%".$cari."%')) ";


	    if ($tipe !='')
	    		$addsql .= " AND tipe = '".$tipe."' ";

	    $rs 	= $base->dbQUery("select * from keperawatan where 1=1 {$addsql} order by domain asc");

			if($rs->EOF)
				$tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');

    	while(!$rs->EOF)
    	{

    		$btnpilih = '<input class="btn btn-small btn-primary" type="button" value="Pilih" onClick="pilih(\''.$rs->fields['tipe'].'\',\''.$rs->fields['kode'].' '.$rs->fields['diagnosa'].'\')" />';

		    if ($rs->fields['tipe']=='a'){
		    		$tipe = 'Assesment';
		    }else if($rs->fields['tipe']=='p'){
		    		$tipe = 'Planning';
		    }else{
		    		$tipe = 'NOT SET';
		    }

				$tpl->assignDynamic('row',array(
					'DOMAIN'  			=> $rs->fields['domain'],
					'KODE' 				=> $rs->fields['kode'],
					'DIAGNOSA' 			=> $rs->fields['diagnosa'],
					'KID' 			=> $rs->fields['kid'],
					'TIPE' 				=> $tipe,
					'BTNPILIH'		=> $from == 'SOAP' ? $btnpilih : '',
				));

				$tpl->parseConcatDynamic('row');
   				$rs->moveNext();
	    }

  	}

  	function sub_edit_diagnosa_perawat($base){
        $tpl = $base->_get_tpl('diagnosa_keperawatan_master_edit.html');
        $kid 	= $this->get_var('kid');

        if ($kid==''){
		    $rs 	= $base->dbQUery("select * from keperawatan where 1=2");
        }else{
		    $rs 	= $base->dbQUery("select * from keperawatan where kid={$kid}");
        }
	    if ($rs->fields['tipe']=='a'){
	    	$ch1 = 'selected=selected';
	    	$ch2 = '';
	    }else if($rs->fields['tipe']=='b'){
	    	$ch1 = '';
	    	$ch2 = 'selected=selected';
	    }else{
	    	$ch1 = '';
	    	$ch2 = '';
	    }

        $tpl->Assign(array(
					'DOMAIN'  			=> $rs->fields['domain'],
					'KODE' 				=> $rs->fields['kode'],
					'DIAGNOSA' 			=> $rs->fields['diagnosa'],
					'KID' 				=> $rs->fields['kid'],
					'ch1'				=> $ch1,
					'ch2'				=> $ch2,
                    ));
        $this->tpl = $tpl;

  	}

  	function sub_act_diagnosa_perawat($base){
  		$base->db->debug =true;
  	$kid 	= $this->get_var('kid');
  	$domain 	= $this->get_var('domain');
  	$diagnosa 	= $this->get_var('diagnosa');
  	$kode 	= $this->get_var('kode');
  	$tipe 	= $this->get_var('tipe');

	  	if ($kid !=''){

	  		$sql 	= "UPDATE keperawatan SET 
	  										domain= UPPER('".$domain."'),
	  										kode='".$kode."',
	  										diagnosa='".$diagnosa."',
	  										tipe='".$tipe."',
	  										modify_id='".$_SESSION['userdata']->pid."',
	  										modify_time= now()
	  								WHERE kid='".$kid."'";
	  	}else{

			$sql 	= "INSERT INTO keperawatan (domain,kode,diagnosa,tipe,create_id,modify_id)
										VALUES (UPPER('".$domain."'),'".$kode."','".$diagnosa."','".$tipe."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."')"	;
	  	}

	  	$ok 	= $base->dbQuery($sql);

	  	if ($ok){
			die('<script language="javascript">
								window.location.replace(\'?mod=masterdata_ruprak&cmd=diagnosa_keperawatan&'.MYSID.'\');
						</script>');
	  	}

  	}

  	function sub_diagnosa_gizi($base){
//  		$base->db->debug =true;
        $tpl = $base->_get_tpl('diagnosa_gizi_master.html');
	    $tpl->defineDynamicBlock('row');
	    $cari 	= $this->get_var('cari');
	    $cari2 	= $this->get_var('cari2');

	    $sqlcari = "SELECT '', '' UNION
					SELECT 'Anthropometri', 'a' UNION
					SELECT 'Biokimia', 'b' UNION
					SELECT 'Klinis / Fisik', 'c' UNION
					SELECT 'Riwayat Gizi', 'd' UNION
					SELECT 'Riwayat Personal', 'e' UNION
					SELECT 'Diagnosis Gizi', 'f'
				";
		$rscari=$base->dbQuery($sqlcari); 
		$cb=$rscari->getMenu2('cari2',$cari2,true,0,true,'class="textbox"');

	    if ($cari !=''){
	   		$addsql = " AND (UPPER(diagnosa) LIKE upper('%".$cari."%') or UPPER(domain) LIKE upper('%".$cari."%') or UPPER(kode) LIKE upper('%".$cari."%') or UPPER(hasil) LIKE upper('%".$cari."%')) ";
	    }elseif ($cari2 !='') {
	    	$add = " AND tipe LIKE '".$cari2."'";
	    }

	    $rs 	= $base->dbQUery("select * from gizi_master where 1=1 {$addsql} {$add} order by domain asc");
    	while(!$rs->EOF)
    	{

	    if ($rs->fields['tipe']=='a'){
	    		$tipe = 'Anthropometri';
	    }else if($rs->fields['tipe']=='b'){
	    		$tipe = 'Biokimia';
	    }else if($rs->fields['tipe']=='c'){
	    		$tipe = 'Klinis / Fisik';
	    }else if($rs->fields['tipe']=='d'){
	    		$tipe = 'Riwayat Gizi';
	    }else if($rs->fields['tipe']=='e'){
	    		$tipe = 'Riwayat Personal';
	    }else if($rs->fields['tipe']=='f'){
	    		$tipe = 'Diagnosis Gizi';
	    }else{
	    		$tipe = 'NOT SET';
	    }

		$tpl->assignDynamic('row',array(
			'DOMAIN'  			=> $rs->fields['domain'],
			'KODE' 				=> $rs->fields['kode'],
			'DIAGNOSA' 			=> $rs->fields['diagnosa'],
			'GMID' 				=> $rs->fields['gmid'],
			'TIPE' 				=> $tipe,
			'HASIL' 			=> $rs->fields['hasil'],
		));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
	    }

        $tpl->Assign(array(
                    'from'    => $this->get_var('from'),
                    'CARI'    => $cari,
                    'CARI2'    => $cb,
                    ));
        $this->tpl = $tpl;

  	}


  	function sub_edit_diagnosa_gizi($base){
  		// $base->db->debug = true;
        $tpl = $base->_get_tpl('diagnosa_gizi_master_edit.html');
        $gmid 	= $this->get_var('gmid');

        if ($gmid==''){
		    $rs 	= $base->dbQUery("select * from gizi_master where 1=2");
        }else{
		    $rs 	= $base->dbQUery("select * from gizi_master where gmid={$gmid}");
        }
	    if ($rs->fields['tipe']=='a'){
	    	$ch1 = 'selected=selected';
	    	$ch2 = '';
	    	$ch3 = '';
	    	$ch4 = '';
	    	$ch5 = '';
	    	$ch6 = '';
	    }else if($rs->fields['tipe']=='b'){
	    	$ch1 = '';
	    	$ch2 = 'selected=selected';
	    	$ch3 = '';
	    	$ch4 = '';
	    	$ch5 = '';
	    	$ch6 = '';
	    }else if($rs->fields['tipe']=='c'){
	    	$ch1 = '';
	    	$ch2 = '';
	    	$ch3 = 'selected=selected';
	    	$ch4 = '';
	    	$ch5 = '';
	    	$ch6 = '';
	    }else if($rs->fields['tipe']=='d'){
	    	$ch1 = '';
	    	$ch2 = '';
	    	$ch3 = '';
	    	$ch4 = 'selected=selected';
	    	$ch5 = '';
	    	$ch6 = '';
	    }else if($rs->fields['tipe']=='e'){
	    	$ch1 = '';
	    	$ch2 = '';
	    	$ch3 = '';
	    	$ch4 = '';
	    	$ch5 = 'selected=selected';
	    	$ch6 = '';
	    }else if($rs->fields['tipe']=='f'){
	    	$ch1 = '';
	    	$ch2 = '';
	    	$ch3 = '';
	    	$ch4 = '';
	    	$ch5 = '';
	    	$ch6 = 'selected=selected';
	    }else{
	    	$ch1 = '';
	    	$ch2 = '';
	    }

        $tpl->Assign(array(
					'DOMAIN'  			=> $rs->fields['domain'],
					'KODE' 				=> $rs->fields['kode'],
					'DIAGNOSA' 			=> $rs->fields['diagnosa'],
					'HASIL' 			=> $rs->fields['hasil'],
					'GMID' 				=> $rs->fields['gmid'],
					'ch1'				=> $ch1,
					'ch2'				=> $ch2,
					'ch3'				=> $ch3,
					'ch4'				=> $ch4,
					'ch5'				=> $ch5,
					'ch6'				=> $ch6,
                    ));
        $this->tpl = $tpl;

  	}

  	function sub_act_diagnosa_gizi($base){
//  		$this->db->debug =true;
  	$gmid 	= $this->get_var('gmid');
  	$domain 	= $this->get_var('domain');
  	$diagnosa 	= $this->get_var('diagnosa');
  	$hasil 	= $this->get_var('hasil');
  	$kode 	= $this->get_var('kode');
  	$tipe 	= $this->get_var('tipe');

	  	if ($gmid !=''){

	  		$sql 	= "UPDATE gizi_master SET 
	  										domain= UPPER('".$domain."'),
	  										kode='".$kode."',
	  										diagnosa='".$diagnosa."',
	  										hasil='".$hasil."',
	  										tipe='".$tipe."',
	  										modify_id='".$_SESSION['userdata']->pid."',
	  										modify_time= now()
	  								WHERE gmid='".$gmid."'";
	  	}else{

			$sql 	= "INSERT INTO gizi_master (domain,kode,diagnosa,tipe,create_id,modify_id, hasil)
										VALUES (UPPER('".$domain."'),'".$kode."','".$diagnosa."','".$tipe."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."', '".$hasil."')"	;
	  	}

	  	$ok 	= $base->dbQuery($sql);

	  	if ($ok){
			die('<script language="javascript">
								window.location.replace(\'?mod=masterdata_ruprak&cmd=diagnosa_gizi&'.MYSID.'\');
						</script>');
	  	}

  	}

  	function sub_terminologi_diagnosis_gizi($base){
//  		$base->db->debug =true;
        $tpl = $base->_get_tpl('terminologi_diagnosis_gizi_master.html');
	    $tpl->defineDynamicBlock('row');
	    $cari 	= $this->get_var('cari');

	    if ($cari !=''){
	   		$addsql = " AND (UPPER(diagnosa) LIKE upper('%".$cari."%')  or UPPER(kode) LIKE upper('%".$cari."%')) ";
	    }

	    $rs 	= $base->dbQUery("select * from gizi_terminologi_diagnosis_gizi_master where 1=1 {$addsql} order by kode asc");
    	while(!$rs->EOF)
    	{

		$tpl->assignDynamic('row',array(
			'KODE' 				=> $rs->fields['kode'],
			'DIAGNOSA' 			=> $rs->fields['diagnosa'],
			'TDGID'				=> $rs->fields['tdgid'],
		));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
	    }

        $tpl->Assign(array(
                    'from'    => $this->get_var('from'),
                    'CARI'    => $cari,
                    ));
        $this->tpl = $tpl;

  	}

  	function sub_edit_terminologi_diagnosis_gizi($base){
  		// $base->db->debug = true;
        $tpl = $base->_get_tpl('terminologi_diagnosis_gizi_master_edit.html');
        $tdgid 	= $this->get_var('tdgid');

        if ($tdgid==''){
		    $rs 	= $base->dbQUery("select * from gizi_terminologi_diagnosis_gizi_master where 1=2");
        }else{
		    $rs 	= $base->dbQUery("select * from gizi_terminologi_diagnosis_gizi_master where tdgid={$tdgid}");
        }
	    
        $tpl->Assign(array(
					'KODE' 				=> $rs->fields['kode'],
					'DIAGNOSA' 			=> $rs->fields['diagnosa'],
					'TDGID' 			=> $rs->fields['tdgid'],
                    ));
        $this->tpl = $tpl;

  	}


  	function sub_act_terminologi_diagnosis_gizi($base){
	// $base->db->debug =true;
  	$tdgid 	= $this->get_var('tdgid');
  	$diagnosa 	= $this->get_var('diagnosa');
  	$kode 	= $this->get_var('kode');

	  	if ($tdgid !=''){

	  		$sql 	= "UPDATE gizi_terminologi_diagnosis_gizi_master SET 
	  										kode='".$kode."',
	  										diagnosa='".$diagnosa."',
	  										modify_id='".$_SESSION['userdata']->pid."',
	  										modify_time= now()
	  								WHERE tdgid='".$tdgid."'";
	  	}else{

			$sql 	= "INSERT INTO gizi_terminologi_diagnosis_gizi_master (kode,diagnosa,create_id,modify_id)
										VALUES ('".$kode."','".$diagnosa."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."')";
	  	}

	  	$ok 	= $base->dbQuery($sql);

	  	if ($ok){
			die('<script language="javascript">
								window.location.replace(\'?mod=masterdata_ruprak&cmd=terminologi_diagnosis_gizi&'.MYSID.'\');
						</script>');
	  	}

  	}
  	
	function sub_list_mst_grouping_incbgs ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('list_mst_grouping_incbgs.html');

		$is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes')
    {
    	header('content-type: application/vnd.ms-excel');
    	header('Content-Disposition: attachment; filename=list_mst_grouping_incbgs.xls');
    	$tpl = $base->_get_tpl('list_mst_grouping_incbgs_prn.html');

			// CSS. dadan 2006-08-31
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd         = fopen ($filename, "r");
      $css        = fread ($fd, filesize ($filename));
      fclose ($fd);

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
      $tpl->assign('STYLE.CSS', $css);

      $this->no_format_money = true;
    }
    elseif ($is_print == 'yes')
    	$tpl = $base->_get_tpl('list_mst_grouping_incbgs_prn.html');

    $dp = New Dateparse;
    $tpl->defineDynamicBlock('header');
		$tpl2 =& $tpl->defineDynamicBlock('rowmgbid');
		$tpl3 =& $tpl2->defineDynamicBlock('rowval');
		$key = $this->get_var('key');

    $addSQL = '';
    if ($key)
    	$addSQL .= "AND LOWER(a.kode_grouping || a.deskripsi) LIKE LOWER('%$key%')";

    $sql = "SELECT a.mgbid, a.kode_grouping, a.deskripsi, b.mgbdid, b.hcid, c.class_name, b.tarif, a.is_aktif,
    					get_name(a.create_id) AS useri, a.create_time, get_name(a.modify_id) AS usere, a.modify_time
						FROM mst_grouping_bpjs a
						INNER JOIN mst_grouping_bpjs_d b ON a.mgbid = b.mgbid
						INNER JOIN hotel_class c ON c.hcid = b.hcid
						WHERE 1 = 1 $addSQL
						ORDER BY a.mgbid, b.hcid";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			// Row Data Header
			$rs_val = array();

			// Row Data Tarif Per Kelas
			$rs_mgbid[4][0]['mgbdid'] = 0;
			$rs_mgbid[4][0]['tarif'] = 0;
			$rs_mgbid[5][0]['mgbdid'] = 0;
			$rs_mgbid[6][0]['tarif'] = 0;
			$rs_mgbid[6][0]['mgbdid'] = 0;
			$rs_mgbid[6][0]['tarif'] = 0;
		}

		while (!$rs->EOF)
		{
			// Row Data Header
			$rs_val[$rs->fields['mgbid']]['kode'] = $rs->fields['kode_grouping'];
			$rs_val[$rs->fields['mgbid']]['nama'] = $rs->fields['deskripsi'];
			$rs_val[$rs->fields['mgbid']]['status'] = $rs->fields['is_aktif'];
			$rs_val[$rs->fields['mgbid']]['useri'] = $rs->fields['useri'];
			$rs_val[$rs->fields['mgbid']]['datei'] = $rs->fields['create_time'];
			$rs_val[$rs->fields['mgbid']]['usere'] = $rs->fields['usere'];
			$rs_val[$rs->fields['mgbid']]['datee'] = $rs->fields['modify_time'];

			// Row Data Tarif Per Kelas
			$rs_mgbid[$rs->fields['hcid']][$rs->fields['mgbid']]['mgbdid'] = $rs->fields['mgbdid'];
			$rs_mgbid[$rs->fields['hcid']][$rs->fields['mgbid']]['tarif'] = $rs->fields['tarif'];

			$rs->MoveNext();
		}

		// Row Header
		$data_kelas = $base->dbGetOne("SELECT STRING_AGG(b.hcid::VARCHAR || '|' || b.class_name, ',') FROM mst_grouping_bpjs_kelas a, hotel_class b WHERE b.hcid = a.hcid");

		$data_kelas = explode(',' , $data_kelas);
		sort($data_kelas);

		foreach ($data_kelas as $val)
		{
			$row = explode('|', $val);

			$rs_head[$row[0]] = $row[1];
		}

		// Show Row Header
		if ($rs_head && is_array($rs_head) && count($rs_head) > 0) foreach ($rs_head as $hcid => $class)
		{
			$tpl->assignDynamic('header', array(
				'VCLASS' => $class,
			));

			$tpl->parseConcatDynamic('header');
			++$cols;
		}

		// Show Row Data Header
		if ($rs_val && is_array($rs_val) && count($rs_val) > 0) foreach ($rs_val as $mgbid => $val)
		{
			$tpl->assignDynamic('rowmgbid', array(
				'VNO' 		=> ++$no,
				'VMGBID' 	=> $mgbid,
				'VKODE'		=> $val['kode'],
				'VDESC'		=> $val['nama'],
				'VSTAT'		=> $val['status'] == 't' ? $base->getLang('Aktif') : $base->getLang('Tidak Aktif'),
				'VUSERC'	=> $val['useri'].'&nbsp('.$dp->dbtstamp2stringina($val['datei']).'&nbsp;'.date('H:i:s', strtotime($val['datei'])).')',
				'VUSERE'	=> $val['usere'].'&nbsp('.$dp->dbtstamp2stringina($val['datee']).'&nbsp;'.date('H:i:s', strtotime($val['datee'])).')',
			));

			// Show Row Data Tarif Per Kelas
			if ($rs_head && is_array($rs_head) && count($rs_head) > 0) foreach ($rs_head as $hcid => $class)
			{
				$tpl2->assignDynamic('rowval', array(
					'VTARIF'	=> $this->format_money($base, $rs_mgbid[$hcid][$mgbid]['tarif'], false, 2),
				));

				$tpl2->parseConcatDynamic('rowval');
			}

			$tpl->parseConcatDynamic('rowmgbid');
			$tpl3->emptyparsedpage();
		}
		else
			$tpl->assign('rowmgbid', '<tr><td colspan="10" align="center">Data Tidak Ditemukan</td></tr>');

		$this->_infors($base, $tpl);

		$tpl->assign(array(
			'TITLE'		=> $base->getLang('List Master Grouping ina-CBG'),
			'KEY'			=> $base->getLang('Key'),
			'VKEY'		=> $key,
			'VIEW'		=> $base->getLang('View'),
			'ADD'			=> $base->getLang('Add'),
			'KODE'		=> $base->getLang('Kode Grouping ina-CBG'),
			'DESC'		=> $base->getLang('Deskripsi'),
			'CLASS'		=> $base->getLang('Kelas'),
			'STAT'		=> $base->getLang('Status'),
			'USERC'		=> $base->getLang('User Input'),
			'USERE'		=> $base->getLang('User Edit'),
			'COLS'		=> @intval($cols),
			'EDIT'		=> $base->getLang('Edit'),
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_list_mst_grouping_incbgs_add ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('list_mst_grouping_incbgs_add.html');

		$tpl->defineDynamicBlock('header');
		$tpl2 =& $tpl->defineDynamicBlock('tarif');
    $mgbid = @intval($this->get_var('mgbid'));
    $userid = $_SESSION['userdata']->pid;
    $act = $this->get_var('act');

    if ($act)
    {
    	$kode_grouping = $this->get_var('kode_grouping');
	    $desc_grouping = $this->get_var('desc_grouping');
	    $status = $this->get_var('status');
	    $tarif = $this->get_var('tarif');

      $base->db->BeginTrans();

      if ($mgbid == 0)
      {
      	$mgbid = $base->dbGetOne("SELECT NEXTVAL('mst_grouping_bpjs_mgbid_seq')");

      	$sqli[] = "INSERT INTO mst_grouping_bpjs (mgbid, kode_grouping, deskripsi, is_aktif, create_id, modify_id)
                  	VALUES ($mgbid, '$kode_grouping', '$desc_grouping', '$status', $userid, $userid)";
      }
      else
      {
      	$sqli[] = "UPDATE mst_grouping_bpjs
      						SET kode_grouping = '$kode_grouping',
      							deskripsi = '$desc_grouping',
      							is_aktif = '$status',
      							modify_id = $userid,
      							modify_time = 'NOW()'
      						WHERE mgbid = ".$mgbid;
      }

      foreach ($tarif as $id_head => $row)
			{
				foreach ($row as $data)
				{
					$mgbdid = intval($data['mgbdid']);
					$hcid = intval($data['hcid']);
					$tarif = floatval($data['tarif']);

					if ($mgbdid == 0)
					{
						$sqli[] = "INSERT INTO mst_grouping_bpjs_d (mgbid, hcid, tarif, create_id, modify_id)
                   		VALUES ($mgbid, $hcid, $tarif, $userid, $userid)";
					}
					else
					{
						$sqli[] = "UPDATE mst_grouping_bpjs_d SET hcid = $hcid, tarif = $tarif, modify_id = $userid, modify_time = 'NOW()' WHERE mgbid = $mgbid AND mgbdid = ".$mgbdid;
					}
				};
			}

      $ret = $base->array_trans_execute($sqli, $base->db->debug);

      if ($base->db->debug)
      {
        $base->db->RollBackTrans();
        die('DEBUG SYSTEM');
      }

      if ($ret == '')
      {
        $base->db->CommitTrans();
        die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
      }
      else
      {
        $base->db->RollBackTrans();
        die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
      }
    }

		$sql = "SELECT a.mgbid, a.kode_grouping, a.deskripsi, b.mgbdid, b.hcid, c.class_name, b.tarif, a.is_aktif
						FROM mst_grouping_bpjs a
						INNER JOIN mst_grouping_bpjs_d b ON (a.mgbid = b.mgbid)
						INNER JOIN hotel_class c ON (c.hcid = b.hcid)
						WHERE a.mgbid = $mgbid
						ORDER BY b.hcid";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			// Row Data Header
			$rs_val[0]['kode'] = '';
			$rs_val[0]['nama'] = '';
			$rs_val[0]['status'] = 't';

			// Row Data Tarif Per Kelas
			$rs_mgbid[0][1]['mgbdid'] = 0;
			$rs_mgbid[0][1]['hcid'] = 0;
			$rs_mgbid[0][1]['tarif'] = 0;
			$rs_mgbid[0][2]['mgbdid'] = 0;
			$rs_mgbid[0][2]['hcid'] = 0;
			$rs_mgbid[0][2]['tarif'] = 0;
			$rs_mgbid[0][3]['mgbdid'] = 0;
			$rs_mgbid[0][3]['hcid'] = 0;
			$rs_mgbid[0][3]['tarif'] = 0;
		}

		while (!$rs->EOF)
		{
			// Row Data Header
			$rs_val[$rs->fields['mgbid']]['kode'] = $rs->fields['kode_grouping'];
			$rs_val[$rs->fields['mgbid']]['nama'] = $rs->fields['deskripsi'];
			$rs_val[$rs->fields['mgbid']]['status'] = $rs->fields['is_aktif'];

			// Row Data Tarif Per Kelas
			++$mgbdid_idx;
			$rs_mgbid[$rs->fields['mgbid']][$mgbdid_idx]['mgbdid'] = $rs->fields['mgbdid'];
			$rs_mgbid[$rs->fields['mgbid']][$mgbdid_idx]['hcid'] = $rs->fields['hcid'];
			$rs_mgbid[$rs->fields['mgbid']][$mgbdid_idx]['tarif'] = $rs->fields['tarif'];

			$rs->MoveNext();
		}

		// Row Header
		$data_kelas = $base->dbGetOne("SELECT STRING_AGG(b.hcid::VARCHAR || '|' || b.class_name, ',') FROM mst_grouping_bpjs_kelas a, hotel_class b WHERE b.hcid = a.hcid");

		$data_kelas = explode(',' , $data_kelas);
		sort($data_kelas);

		foreach ($data_kelas as $val)
		{
			$row = explode('|', $val);

			$rs_head[$row[0]] = $row[1];
		}

		// Show Row Header
		if ($rs_head && is_array($rs_head) && count($rs_head) > 0) foreach ($rs_head as $hcid => $class)
		{
			$tpl->assignDynamic('header', array(
				'VCLASS' => $class,
			));

			$tpl->parseConcatDynamic('header');
			++$cols;
		}

		// Show Row Data Header
		if ($rs_val && is_array($rs_val) && count($rs_val) > 0) foreach ($rs_val as $mgbid => $val)
		{
			$kode = $val['kode'];
			$nama = $val['nama'];
			$status = $val['status'];

			// Show Row Data Tarif Per Kelas
			if ($rs_head && is_array($rs_head) && count($rs_head) > 0) foreach ($rs_head as $hcid => $class)
			{
				++$hcid_idx;

				$mgbdid = $rs_mgbid[$mgbid][$hcid_idx]['mgbdid'];
				$tarif = $rs_mgbid[$mgbid][$hcid_idx]['tarif'];

				$tpl->assignDynamic('tarif', array(
					'VMGBDID'		=> intval($mgbdid),
					'VHCID'			=> $hcid,
					'VTARIF'		=> floatval($tarif) == 0 ? 0 : $tarif,
					'VHCID_IDX'	=> $hcid_idx,
				));

				$tpl->parseConcatDynamic('tarif');			
			}
		}

		$tpl->assign(array(
			'TITLE'			=> $mgbid == 0 ? $base->getLang('Tambah Master Grouping ina-CBG') : $base->getLang('Edit Master Grouping ina-CBG'),
			'VMGBID'		=> $mgbid,
			'KODE'			=> $base->getLang('Kode Grouping ina-CBG'),
			'VKODE'			=> $kode,
			'DESC'			=> $base->getLang('Deskripsi'),
			'VDESC'			=> $nama,
			'CLASS'			=> $base->getLang('Kelas'),
			'STAT'			=> $base->getLang('Status'),
			'CHKST'			=> $status == 't' ? 'checked=""' : '',
			'CHKSF'			=> $status == 't' ? '' : 'checked=""',
			'AKTIF'			=> $base->getLang('Aktif'),
			'NONAKTIF'	=> $base->getLang('Tidak Aktif'),
			'SAVE'			=> $base->getLang('Simpan'),
			'CLOSE'			=> $base->getLang('Tutup'),
			'SID'				=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

  	function sub_list_mst_alat_penunjang ($base) /*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  		$tpl = $base->_get_tpl('list_mst_alat_penunjang.html');

  		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes')
        {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_mst_alat_penunjang.xls');
            $tpl = $base->_get_tpl('list_mst_alat_penunjang_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
            $tpl->assign('STYLE.CSS', $css);

            $this->no_format_money = true;
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('list_mst_alat_penunjang_prn.html');

        $dp = New Dateparse;
        $tpl->defineDynamicBlock('row');
        $type_alat = $this->get_var('type_alat');
        $key = $this->get_var('key');

        $addSQL = '';
        if ($key)
        	$addSQL .= "AND LOWER(a.kode_alat || a.nama_alat) LIKE LOWER('%$key%')";

		if ($type_alat)
        	$addSQL .= "AND type_alat = $type_alat";

        $sql = "SELECT a.*, get_name(a.create_id) AS user_input, get_name(a.modify_id) AS user_edit
				FROM mst_alat_penunjang a
				WHERE 1 = 1 $addSQL
				ORDER BY a.kode_alat";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="9" align="center">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');

		$no = 1;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO' 			=> $no++,
				'VCOL' 			=> $rs->fields['is_aktif'] == 't' ? '' : 'style="color: #FA0008;"',
				'VMAPID' 		=> $rs->fields['mapid'],
				'VKODE_ALAT'	=> $rs->fields['kode_alat'],
				'VNAMA_ALAT'	=> $rs->fields['nama_alat'],
				'VTYPE_ALAT'	=> $this->_get_combo_type_alat_penunjang($base, 2, $rs->fields['type_alat']),
				'VNOMOR_ALAT'	=> $rs->fields['nomor_alat'],
				'VSTATUS'		=> $rs->fields['is_aktif'] == 't' ? $base->getLang('Aktif') : $base->getLang('Tidak Aktif'),
				'VUSER_INPUT'	=> $rs->fields['user_input'].'&nbsp('.$dp->dbtstamp2stringina($rs->fields['create_time']).'&nbsp;'.date('H:i:s', strtotime($rs->fields['create_time'])).')',
				'VUSER_EDIT'	=> $rs->fields['user_edit'].'&nbsp('.$dp->dbtstamp2stringina($rs->fields['modify_time']).'&nbsp;'.date('H:i:s', strtotime($rs->fields['modify_time'])).')',
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

        $this->_infors($base, $tpl);
  		$tpl->assign(array(
  			'CBTYPE'	=> $this->_get_combo_type_alat_penunjang($base, 1, $type_alat),
  			'VKEY'		=> $key,
  			'SID'		=> MYSID,
  		));

  		$this->tpl = $tpl;
  	} /*}}}*/

  	function sub_list_mst_alat_penunjang_add ($base) /*{{{*/
  	{
  		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  		$tpl = $base->_get_tpl('list_mst_alat_penunjang_add.html');

        $mapid = @intval($this->get_var('mapid'));
        $status = $this->get_var('status');
        $kode_alat = $this->get_var('kode_alat');
        $nama_alat = $this->get_var('nama_alat');
        $type_alat = $this->get_var('type_alat');
        $nomor_alat = $this->get_var('nomor_alat');
        $is_aktif = $this->get_var('is_aktif', 't');
        $userid = $_SESSION['userdata']->pid;
        $act = $this->get_var('act');

        $sql = "SELECT * FROM mst_alat_penunjang WHERE mapid = ".$mapid;
		$rs = $base->dbQuery($sql);

        if ($act) {
            $base->db->BeginTrans();

            $record = array();
            $record['kode_alat'] 	= $kode_alat;
            $record['nama_alat'] 	= $nama_alat;
            $record['type_alat'] 	= $type_alat;
            $record['nomor_alat']	= $nomor_alat;
            $record['is_aktif'] 	= $is_aktif;

            if ($rs->EOF)
			{
				$record['create_id']	= $userid;
            	$record['modify_id'] 	= $userid;

            	$sqli = $base->db->GetInsertSQL($rs, $record); 
			}
			else
			{
				$record['modify_id'] 	= $userid;
            	$record['modify_time']	= 'NOW()';

            	$sqli = $base->db->GetUpdateSQL($rs, $record); 
			}

            $ok = $base->dbQuery($sqli);

            if ($base->db->debug)
            {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ok)
            {
                $base->db->CommitTrans();
                die('<script language="javascript">window.alert(\'Data Berhasil Diproses !!!\');window.close();window.opener.location.reload();</script>');
            }
            else
            {
                $base->db->RollBackTrans();
                die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
            }
        }

		if (!$rs->EOF)
		{
			$mapid = $rs->fields['mapid'];
			$kode_alat = $rs->fields['kode_alat'];
			$nama_alat = $rs->fields['nama_alat'];
			$type_alat = $rs->fields['type_alat'];
			$nomor_alat = $rs->fields['nomor_alat'];
			$is_aktif = $rs->fields['is_aktif'];
		}

  		$tpl->assign(array(
  			'TITLE'			=> $mapid == 0 ? $base->getLang('Tambah Master Alat Penunjang') : $base->getLang('Edit Master Alat Penunjang'),
  			'VMAPID'		=> $mapid,
  			'VKODE_ALAT'	=> $kode_alat,
  			'VNAMA_ALAT'	=> $nama_alat,
  			'CBTYPE'		=> $this->_get_combo_type_alat_penunjang($base, 1, $type_alat),
  			'VNOMOR_ALAT'	=> $nomor_alat,
  			'CHKST'			=> $is_aktif == 't' ? 'checked="checked"' : '',
  			'CHKSF'			=> $is_aktif == 'f' ? 'checked="checked"' : '',
  			'SID'			=> MYSID,
  		));

  		$this->tpl = $tpl;
  	} /*}}}*/

  	function sub_mst_suku($base)
  	{
  		$tpl = $base->_get_tpl('mst_suku.html');

  		$cari_nama = $this->get_var('cari_nama', '');

  		$tpl->defineDynamicBlock('data');

  		$addCond = '';

  		if ( $cari_nama )
  			$addCond .= " AND lower(nama) LIKE lower('".$cari_nama."') ";

  		$q = "SELECT * FROM mst_suku WHERE 1 = 1 $addCond ORDER BY nama";
  		$r = $base->dbQuery($q);

  		if ( $r->EOF )
  			$tpl->assign(array('data', '<tr><td colspan=3 align="center">Tidak ada data/td></tr>'));

  		$no = 1;

  		while ( !$r->EOF )
  		{
  			$tpl->assignDynamic('data', array(
  				'no' 					=> $no++,
  				'nama'				=> $r->fields['nama'],
  				'keterangan'	=> $r->fields['keterangan'],
  			));
  			$tpl->parseConcatDynamic('data');
  			$r->moveNext();
  		}

  		$tpl->assign(array(
  			'cari_nama' => $cari_nama,
  		));

  		$this->tpl = $tpl;
  	}

  	function sub_mst_suku_add($base)
  	{
  		$nama = $this->get_var('nama', '');
  		$ket = $this->get_var('keterangan', '');
  		$user = $this->S['userdata']->pid;

  		$q = "INSERT INTO mst_suku(nama, keterangan, create_id) VALUES('$nama', '$keterangan', $user)";
  		$r = $base->dbQuery($q);

  		if ( $r )
  			die('<script>alert("Data suku berhasil disimpan"); window.location.reload();</script>');
  		else
  			die('<script>alert("Data suku gagal disimpan"); window.location.replace("?mod=mst_suku");</script>');
  	}

  	function sub_searchAlat ($base) /*{{{*/
	{
		 //$base->db->debug = true;

		$q = $this->get_var('q');
		$type_alat = $this->get_var('type_alat', 0);

		$sql = "SELECT mapid, kode_alat, nama_alat, nomor_alat
				FROM mst_alat_penunjang a
				WHERE a.is_aktif = 't' AND a.type_alat = $type_alat AND LOWER(a.kode_alat || a.nama_alat) LIKE LOWER('%$q%')
				ORDER BY LOWER(nama_alat), LOWER(kode_alat)";
		$rs = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			echo $rs->fields['nama_alat'].'|'.$rs->fields['mapid'].'|'.$rs->fields['kode_alat'].'|'.$rs->fields['nomor_alat']."\n";

			$rs->MoveNext();
		}

		die();
	} /*}}}*/
	
	function sub_pilih_lokasi($base){
		$act = $this->get_var('act');
		if ($act) {
			$tpl = $base->_get_tpl('pilih_lokasi_reset.html');	
			$tpl->defineDynamicBlock('row');
		  	$sql = "SELECT a.plname,d.name_real,e.name_short,b.dlid FROM plasma_lokasi a,disp_loket b,doctor_schedule c, person d,department e WHERE a.plid = b.plid AND b.dsid = c.dsid AND c.pid = d.pid AND e.did = c.did ORDER BY plname";
		    $rs = $base->dbQuery($sql);
			  $no = 1;
			  while(!$rs->EOF)
			  {
			    $tpl->assignDynamic('row', array(
			    'VNO'   => $no,
			    'dlid'   => $rs->fields['dlid'],
			    'plname'   => $rs->fields['plname'],
			    'nama'   => $rs->fields['name_real'],
			    'dept'   => $rs->fields['name_short'],
			    'dsid'   => $dsid,
			    'act'   => $act,
			    'lokasi'   => $rs->fields['plname'],
			    // 'user'    => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['plasma_id']),
			    'SID'   => MYSID,
			    ));
			    $tpl->parseConcatDynamic('row');
			    $no++;
			    $rs->moveNext();
			  }
		}else{
			$tpl = $base->_get_tpl('pilih_lokasi.html');
			$dsid = $this->get_var('dsid');
			// $act = $this->get_var('act');
		  	$tpl->defineDynamicBlock('row');
		  	$sql = "SELECT * FROM plasma_lokasi ORDER BY plname";
		    $rs = $base->dbQuery($sql);
			  $no = 1;
			  while(!$rs->EOF)
			  {
			    $tpl->assignDynamic('row', array(
			    'VNO'   => $no,
			    'plid'   => $rs->fields['plid'],
			    'dsid'   => $dsid,
			    'act'   => $act,
			    'lokasi'   => $rs->fields['plname'],
			    // 'user'    => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['plasma_id']),
			    'SID'   => MYSID,
			    ));
			    $tpl->parseConcatDynamic('row');
			    $no++;
			    $rs->moveNext();
			  }
		}

		$this->tpl = $tpl;
	  }

	  function sub_ini_lokasi($base){
	  	$plid = $this->get_var('plid');
		$dsid = $this->get_var('dsid');
		$dlid = $this->get_var('dlid');
		$act = $this->get_var('act');
	  	if ($act=='reset') {
	  		$del = $base->dbQuery("DELETE FROM disp_loket WHERE dlid = ".$dlid);
	  		die("<script>
								alert('Berhasil !');
								window.opener.location.reload();
								window.close();
							</script>");
	  	}
	  	$doctor_id = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = ".$dsid);


	  	if ($dsid=='') {
	  		die("<script>alert('Gagal Tidak Ada Jadwal!'); window.close();</script>");
	  	}else{

	  		//CEK APAKAH SUDAH 4 SLOT ATAU BELUM UNTUK HARI INI
	  		$cek = $base->dbGetOne("SELECT count(dlid) FROM disp_loket WHERE plid = ".$plid." AND date(create_time) = date('NOW()')");

	  		if ($cek>=4)
	  			die("<script>alert('Tambah jadwal lokasi Gagal, karena lokasi sudah memenuhi kuota maksimal (4 kuota) !'); window.close();</script>");

	  		$sql = "INSERT INTO disp_loket (plid,doctor_id,create_time,dsid,is_khusus) VALUES ($plid,$doctor_id,'NOW()',$dsid,'f')";
		    $ok = $base->dbQuery($sql);

		    if($ok)
		    {
					die("<script>
								alert('Berhasil !');
								window.opener.location.reload();
								window.close();
							</script>");
		    }
		    else
		    {
		      die("<script>alert('Gagal !'); window.close();</script>");
		    }
	  	}
	  }

	  function sub_jasa_keperawatan($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('persentase_jasa_perawat.html');
			$tpl->defineDynamicBlock(array('row'));
			$tpl->defineDynamicBlock(array('riw'));

			$mode = $this->get_var('mode','');
			$fgid = $this->get_var('fgid',1);
			$setup = $this->get_var('setup');
			// $gsetup =$base->dbgetone("Select data From configs_rs where confname = 'perhitungan_biaya_adm'");
			$gsetup ='Persentasi';
			$sql_g = "select fgname,fgid from firm_group order by fgid";
			$rs_g = $base->dbquery($sql_g);

			$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");
			$periode_id = $this->get_var('periode_id',$curr_periode_id);
			$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id
				 FROM periode_tarif ORDER BY periode_start DESC";
			$rs4  = $base->dbQuery($sql4);

			if($mode=='edit')
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=masterdata_ruprak&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');
				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=masterdata_ruprak&cmd=view_adm_rawat_inap&mode=edit&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');

				if(($gsetup=='Perkelas') || ($setup=='Perkelas'))
				{
					$kelas_chk = 'checked="checked"';
					$dispersen = 'none';
					$disperkelas = 'show';
				}
				else
				{
					$persen_chk = 'checked="checked"';
					$dispersen = 'show';
					$disperkelas = 'none';
				}
				$gsetup = '<input name="general_s" type="radio" value="Perkelas" '.$kelas_chk.' onchange="display_kelas(this);" /> Perkelas &nbsp;&nbsp;&nbsp;&nbsp;<input name="general_s" type="radio" value="Persentasi" '.$persen_chk.' onchange="display_persen(this);"  /> Persentasi';
			}
			else
			{
				$cbogroup = $rs_g->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=masterdata_ruprak&cmd=view_adm_rawat_inap&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&'.MYSID.'\')"');

				$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=masterdata_ruprak&cmd=jasa_keperawatan&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&setup=Perkelas&'.MYSID.'\')"');
				if($gsetup=='Perkelas')
				{
					$dispersen = 'none';
					$disperkelas = 'show';

				}
				else
				{
					$dispersen = 'show';
					$disperkelas = 'none';
				}
			}

			$tpl->Assign(array(
				'Periode' => $base->getLang('Periode'),
				'CMBPERIODE' => $cmb_periode,
				'PERIODE_ID' => $periode_id,
			));

//======================= START SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\
			$sql2 = "SELECT a.ajpid,b.fgid,b.fgname,c.ifirm_name, c.ifirm_id, a.is_min,a.is_max,a.harga_min,a.harga_max,a.persentasi, a.periode_id
					 FROM firm_group b
					 		LEFT JOIN adm_jasa_perawat a ON a.fgid= b.fgid AND periode_id = ".$periode_id."
					 		LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
					 ORDER BY a.ajpid, c.ifirm_id";
			$rs2 = $base->dbquery($sql2);

			if($rs2->EOF)
			{
				$tpl->assignDynamic('riw','');
				$tpl->parseConcatDynamic('riw');
			}

			while(!$rs2->EOF)
			{
				if($mode=='edit')
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_minv = ($rs2->fields['is_min']=='t')?'':'disabled';
					$dis_maxv = ($rs2->fields['is_max']=='t')?'':'disabled';
					$persentasi='<input type="text" name="persentasi['.$rs2->fields['ajpid'].']" value="'.$rs2->fields['persentasi'].'" size="3" maxlength="3" onchange="cek_val(this);" style="width:50"> % ';
					$hrg_min = '<input type="text" name="harga_min['.$rs2->fields['ajpid'].']" id="harga_min['.$rs2->fields['ajpid'].']" value="'.$rs2->fields['harga_min'].'" size="12" '.$dis_minv.' >';
					$hrg_max = '<input type="text" name="harga_max['.$rs2->fields['ajpid'].']" id="harga_max['.$rs2->fields['ajpid'].']" value="'.$rs2->fields['harga_max'].'" size="12" '.$dis_maxv.' >';
				}
				else
				{
					$cek_min = ($rs2->fields['is_min']=='t')?'checked="checked"':'';
					$cek_max = ($rs2->fields['is_max']=='t')?'checked="checked"':'';
					$dis_min = 'disabled';
					$dis_max = 'disabled';
					$persentasi=$rs2->fields['persentasi'];
					$hrg_min = $rs2->fields['harga_min'];
					$hrg_max = $rs2->fields['harga_max'];
				}

				if($rs2->fields['ifirm_name']=='')
					$tambah_penjamin = "<input class=\"btn btn-small btn-primary\" name=\"tambah\" type=\"button\" onclick=\"NewWindow('?mod=adm_rawat_inap_np&cmd=adm_rawat_inap_add_penjamin&fgid=".$rs2->fields['fgid']."&periode_id=".$rs2->fields['periode_id']."&".MYSID."','paket','600','300','yes')\" value=\"".$base->getlang("Tambah Penjamin")."\" />";
				else
					$tambah_penjamin = "<input class=\"btn btn-small btn-default\" name=\"hapus\" type=\"button\" onclick=\"if(confirm('".$base->getlang('Hapus biaya administrasi rawat inap, teruskan')."?')) NewWindow('?mod=adm_rawat_inap_np&cmd=del_adm_rawat_inap_add_penjamin&ajpid=".$rs2->fields['ajpid']."&".MYSID."','paket','600','300','yes')\" value=\"".$base->getlang("Hapus")."\" />";;

				$tpl->assignDynamic('riw',array(
					'VAJPID'					=> $rs2->fields['ajpid'],
					'FGID_V'					=> $rs2->fields['fgid'],
					'VGROUP'					=> $rs2->fields['fgname'],
					'IFIRMID_V'					=> $rs2->fields['ifirm_id'],
					'VPENJAMIN'					=> ($rs2->fields['ifirm_name']=='') ? 'ALL' : $rs2->fields['ifirm_name'],
					'VPERSENTASI'				=> $persentasi,
					'CEK_MIN'					=> $cek_min,
					'HRG_MIN'					=> $hrg_min,
					'CEK_MAX'					=> $cek_max,
					'HRG_MAX'					=> $hrg_max,
					'DISMIN'					=> $dis_min,
					'DISMAX'					=> $dis_max,
					'TAMBAHPENJAMIN'			=> $tambah_penjamin,
				));
				$tpl->parseConcatDynamic('riw');

				$rs2->movenext();
			}
//======================= END SQL Looping Untuk Persentasi ===========================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================================\\

			$tpl->assign(array(
				'TITLE'						=> (($mode=='edit') ? 'Edit' : 'Setup').' '.$base->getLang('Persentase Jasa Keperawatan'),
				'General Setup'		=> $base->getLang('General Setup Administrasi Rawat Inap'),
				'VGENERAL'				=> $gsetup,
				'Firm Group'			=> $base->getLang('Tarif Grup Perusahaan'),
				'CBOGROUP'				=> $cbogroup,
				'Tarif Perkelas'	=> $base->getLang('Tarif Perkelas'),
				'KELAS'						=> $base->getLang('Nama Kelas'),
				'TARIF'						=> $base->getLang('Tarif'),
				'Simpan'					=> $base->getLang('Simpan'),
				'Batal'						=> $base->getLang('Batal'),
				'DISPEDIT'				=> ($mode=='edit') ? 'none' : '',
				'DISPSAVE'				=> ($mode=='edit') ? '' : 'none',
				'Group'					=> $base->getLang('Group Tarif'),
				'Persentasi'			=> $base->getLang('Persentasi'),
				'Minimum'				=> $base->getLang('Minimum'),
				'FMinimum'				=> $base->getLang('Nilai Minimum'),
				'Maximum'				=> $base->getLang('Maximum'),
				'FMaximum'				=> $base->getLang('Nilai Maximum'),
				'FGID'						=> $fgid,
				'DISPERCEN'					=> $dispersen,
				'DISPKELAS'					=> $disperkelas,
				'Tarif_Per_group_tarif'		=> $base->getLang('Group Per Tarif'),
				'war_val_per'				=> $base->getLang('Tidak Bisa Lebih dari 100'),
				'SID'							=> MYSID
			));

			$this->tpl = $tpl;
	} /*{{{*/

	function sub_act_jasa_keperawatan($base)/*{{{*/
	{
		// $base->db->debug = true;

		$fgid = $this->get_var('fgid');
		$tarif = $this->get_var('tarif');
		$general_s = $this->get_var('general_s');
		$persentasi = $this->get_var('persentasi');
		$is_min = $this->get_var('is_min');
		$is_max = $this->get_var('is_max');
		$harga_min = $this->get_var('harga_min');
		$harga_max = $this->get_var('harga_max');
		$fgid_arr = $this->get_var('fgid_arr');
		$ifirm_id_arr = $this->get_var('ifirm_id_arr');

		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

		$base->db->beginTrans();

		//$sqlu = "UPDATE configs_rs SET data = '".$general_s."' WHERE confname='perhitungan_biaya_adm'";
		//$ok = $base->dbquery($sqlu);
		// if(!ok)
		// {
		// 	$base->db->rollBackTrans();
		// 	die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=adm_rawat_inap&cmd=view_adm_rawat_inap&fgid='.$fgid.'&'.MYSID.'\')</script>');
		// }

		if($general_s == 'Perkelas')
		{
			$rs_i = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE 1<>1 ');

			if(is_array($tarif))
			{
				foreach($tarif as $hcid => $tarif_adm)
				{
					$cek = $base->dbgetone('SELECT aitid FROM adm_inap_tarif WHERE fgid='.$fgid.' and hcid = '.$hcid.' and periode_id = '.$periode_id.'');

					$rec['fgid'] = $fgid;
					$rec['hcid'] = $hcid;
					$rec['tarif_adm'] = $tarif_adm;

					if($cek != '')
					{
						$rs_u = $base->dbquery('SELECT * FROM adm_inap_tarif WHERE aitid = '.$cek);
						$sqlu = $base->db->getUpdateSql($rs_u, $rec);

						$ok = $base->dbquery($sqlu);
					}
					else
					{
						$rec["periode_id"] 		= $periode_id;
						$rec["periode_start"] 	= $periode_start;
						$rec["is_active"]		= $is_active;

						$sqlu = $base->db->getInsertSql($rs_i, $rec);

						$ok = $base->dbquery($sqlu);
					}

					if(!ok)
						break;
				}
			}
		}
		else
		{
			if(is_array($persentasi))
			{
				foreach($persentasi as $ajpid => $vpercent)
				{
					if($is_min[$ajpid] !='t')
					{
						$is_min[$ajpid] = 'f';
					}
					if($is_max[$ajpid] !='t')
					{
						$is_max[$ajpid] = 'f';
					}

					if($vpercent == '')
					{
						$vpercent = 'null';
					}

					if(($harga_min[$ajpid] == '') && ($is_min[$ajpid] != 't'))
					{
						$harga_min[$ajpid] = 'null';
					}
					else if(($harga_min[$ajpid] == '') && ($is_min[$ajpid] == 't'))
					{
						die("<script>alert('Nilai Minimum harus diisi!!');history.back();</script>");
					}

					if(($harga_max[$ajpid] == '') && ($is_max[$ajpid] != 't'))
					{
						$harga_max[$ajpid] = 'null';
					}
					else if(($harga_max[$ajpid] == '') && ($is_max[$ajpid] == 't'))
					{
						die("<script>alert('Nilai Maximum harus diisi!!');history.back();</script>");
					}

					$myifirm_id = ($ifirm_id_arr[$ajpid]=='') ? 0 : $ifirm_id_arr[$ajpid];

					$cek = $base->dbgetone('SELECT ajpid FROM adm_jasa_perawat WHERE periode_id='.$periode_id.' AND fgid='.$fgid_arr[$ajpid].' AND COALESCE(ifirm_id,0)='.$myifirm_id.' ');

					if($cek > 0)
						$base->dbQuery("UPDATE adm_jasa_perawat SET fgid={$fgid_arr[$ajpid]},persentasi={$vpercent},
										is_min='{$is_min[$ajpid]}',is_max='{$is_max[$ajpid]}',harga_min={$harga_min[$ajpid]},harga_max={$harga_max[$ajpid]}
										,modify_id='".$this->S['userdata']->pid."',modify_time='now()'
										WHERE fgid={$fgid_arr[$ajpid]} AND periode_id={$periode_id} AND COALESCE(ifirm_id,0)=".$myifirm_id." ");
					else
						$base->dbQuery("INSERT INTO adm_jasa_perawat (fgid, ifirm_id, persentasi, is_min, is_max, harga_min, harga_max, periode_id, periode_start, is_active,modify_id,modify_time)
										VALUES ({$fgid_arr[$ajpid]},".$myifirm_id.",{$vpercent}, '{$is_min[$ajpid]}','{$is_max[$ajpid]}',{$harga_min[$ajpid]},{$harga_max[$ajpid]}, ".$periode_id.", '".$periode_start."', '".$is_active."', '".$this->S['userdata']->pid."', 'now()')");
				}
			}
		}
		if($base->db->debug==true)
		{
			die('D.E.B.U.G.');
		}

		if(!ok)
		{
			$base->db->rollBackTrans();
			die('<script language="JavaScript">alert("Gagal menyimpan data.");window.location.replace(\'?mod=masterdata_ruprak&cmd=jasa_keperawatan&fgid='.$fgid.'&'.MYSID.'\')</script>');
		}

		$base->db->commitTrans();
		die('<script language="JavaScript">alert("Data telah disimpan.");window.location.replace(\'?mod=masterdata_ruprak&cmd=jasa_keperawatan&fgid='.$fgid.'&'.MYSID.'\')</script>');
	} /*{{{*/

	function sub_signa_resep($base)
	{
		$base->db->debug=true;
		$excel = $this->get_var('excel');
    if ($excel=='t'){
        $tpl      = $base->_get_tpl('signa_resep_xls.html');
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=signa_resep.'.xls);
    }else{
        $tpl = $base->_get_tpl("signa_resep.html");
    }
    $tpl->defineDynamicBlock(array('row'));

    $key = $this->get_var('key');
    $tpl->assign('key',$key);

    $tipe = $this->get_var('tipe');
    $rst = $base->dbQuery("SELECT 'SIGNA',1 UNION ALL SELECT 'SIGNA TAMBAHAN',2");
    $cbtipe = $rst->getmenu2('tipe',$tipe,true,false,0,'class="textbox"');	
    $tpl->assign('CBTIPE',$cbtipe);

    $addsql = '';
    if ($key) $addsql .= " AND (lower(scode) like lower('%".$key."%') OR lower(sdesc) like lower('%".$key."%'))";
    if ($tipe) $addsql .= " AND type = ".$tipe;

    $rs = $base->dbQuery("SELECT * FROM signa WHERE type IN (1,2) ".$addsql." ORDER BY scode");

    $no=1;
    if($rs->EOF) $tpl->assign('row',"<tr><td colspan='4'>".$base->getLang('Tidak ada data')."</td></tr>");
    while(!$rs->EOF){
          $tpl->assignDynamic('row',array(
            'no' => $no++,
            'scode' => $rs->fields['scode'],
            'sdesc' => $rs->fields['sdesc'],
            'type' => $rs->fields['type'],
          ));
          $tpl->parseConcatDynamic('row');
          $rs->moveNext();
    }
    $this->tpl = $tpl;
	}

	function sub_list_report($base){
		$tpl = $base->_get_tpl("list_report.html");
		$tpl->defineDynamicBlock(array('row'));

		$rst = $base->dbQuery("SELECT nama,lrthid FROM list_report_teramedik_header WHERE is_aktif = 't' AND lrthid <> 7");
    $cbkelompok = $rst->getmenu2('kelompok',$kelompok,true,false,0,'class="textbox" id="kelompok"');	
    $tpl->assign('cbkelompok',$cbkelompok);

    $rst = $base->dbQuery("SELECT 'Sudah OK (Icon Biru)','ok' UNION ALL SELECT 'Laporan Baru (Icon New)','new' UNION ALL SELECT 'Masih dalam Pengecekan (Icon Merah)','qc'");
    $cbstatus = $rst->getmenu2('status',$status,true,false,0,'class="textbox" id="status"');	
    $tpl->assign('cbstatus',$cbstatus);

		$rs = $base->dbQuery("SELECT a.*,b.nama as nama_kelompok,b.is_aktif as stat_header
													FROM list_report_teramedik a
													LEFT JOIN list_report_teramedik_header b ON a.kelompok = b.lrthid 
													WHERE a.kelompok <> 7 ORDER BY kelompok,lrtid");

		while(!$rs->EOF){

			if ($kelompok != $rs->fields['kelompok']) {
				$card1 = '<div class="card-1" id="'.$rs->fields['kelompok'].'">'.$rs->fields['nama_kelompok'].'<i id="minus'.$rs->fields['kelompok'].'" class="fa fa-minus" onClick="detail('.$rs->fields['kelompok'].')"></i><i id="plus'.$rs->fields['kelompok'].'" class="fa fa-plus" style="display:none" onClick="detail('.$rs->fields['kelompok'].')"></i></div>';	
				if ($rs->fields['is_aktif'] == 't') {
					$card2 = '<div class="card-2 kelompok'.$rs->fields['kelompok'].'"><label>'.$rs->fields['nama'].'</label><i class="fas fa-times" onClick="edit_laporan('.$rs->fields['lrtid'].',\'f\');"></i><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lrtid'].',\'t\');"></i></div>';
				}else{
					$card2 = '<div class="card-2dis kelompok'.$rs->fields['kelompok'].'"><label>'.$rs->fields['nama'].'</label><i class="fa fa-check" onClick="edit_laporan('.$rs->fields['lrtid'].',\'f\');"></i><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lrtid'].',\'t\');"></i></div>';
				}
			}else{
				$card1 = '';
				if ($rs->fields['is_aktif'] == 't') {
					$card2 = '<div class="card-2 kelompok'.$rs->fields['kelompok'].'"><label>'.$rs->fields['nama'].'</label><i class="fas fa-times" onClick="edit_laporan('.$rs->fields['lrtid'].',\'f\');"></i><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lrtid'].',\'t\');"></i></div>';
				}else{
					$card2 = '<div class="card-2dis kelompok'.$rs->fields['kelompok'].'"><label>'.$rs->fields['nama'].'</label><i class="fa fa-check" onClick="edit_laporan('.$rs->fields['lrtid'].',\'f\');"></i><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lrtid'].',\'t\');"></i></div>';
				}
			}

      $tpl->assignDynamic('row',array(
        'card1' => $card1,
        'card2' => $card2,
      ));
      $kelompok = $rs->fields['kelompok'];
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $tpl->assign(array(
    	'lrthid' => '',
    	'lrtid' => '',
    	'nama' => '',
    	'is_aktif' => '',
    	'keterangan' => '',
    	'url' => '',
    ));

    $this->tpl = $tpl;
	}

	function sub_edit_data_laporan($base){
		$header = $this->get_var('header');
		$id = $this->get_var('id');
		$edit = $this->get_var('edit');

		if ($header=='t') {
			if ($edit == 't') {
				$rs = $base->dbQuery("SELECT * FROM list_report_teramedik_header WHERE lrthid = ".$id);
				$data['lrthid'] = $rs->fields['lrthid'];
				$data['nama'] = $rs->fields['nama'];
				$data['is_aktif'] = $rs->fields['is_aktif'];
				$data['delete'] = 'f';
			}else{
				$aktif = $base->dbGetOne("SELECT is_aktif FROM list_report_teramedik_header WHERE lrthid = ".$id);
				if ($aktif == 't') {
					$is_aktif = 'f';
				}else{
					$is_aktif = 't';
				}
				$rs = $base->dbQuery("UPDATE list_report_teramedik_header SET is_aktif = '".$is_aktif."' WHERE lrthid = ".$id);
				$data['delete'] = 't';
			}
		}else{
			if ($edit == 't') {
				$rs = $base->dbQuery("SELECT * FROM list_report_teramedik WHERE lrtid = ".$id);
				$data['lrtid'] = $rs->fields['lrtid'];
				$data['nama'] = $rs->fields['nama'];
				$data['keterangan'] = $rs->fields['keterangan'];
				$data['url'] = $rs->fields['url'];
				$data['kelompok'] = $rs->fields['kelompok'];
				$data['status'] = $rs->fields['status'];
				$data['delete'] = 'f';
			}else{
				$aktif = $base->dbGetOne("SELECT is_aktif FROM list_report_teramedik WHERE lrtid = ".$id);
				if ($aktif == 't') {
					$is_aktif = 'f';
				}else{
					$is_aktif = 't';
				}
				$rs = $base->dbQuery("UPDATE list_report_teramedik SET is_aktif = '".$is_aktif."' WHERE lrtid = ".$id);
				$data['delete'] = 't';
			}
		}
		die(json_encode($data));
	}

	function sub_act_edit_laporan($base){
		$header = $this->get_var('header');
		if ($header=='t') {
			$lrthid = $this->get_var('lrthid');
			$nama = $this->get_var('nama');
			$is_aktif = $this->get_var('is_aktif');

			if (!$lrthid) {
				$ok = $base->dbQuery("INSERT INTO list_report_teramedik_header (nama,is_aktif,create_id,create_time) VALUES ('".$nama."','".$is_aktif."',".$this->S['userdata']->pid.",'NOW()')");
			}else{
				$ok = $base->dbQuery("UPDATE list_report_teramedik_header SET nama = '".$nama."',is_aktif = '".$is_aktif."',modify_id = ".$this->S['userdata']->pid.",modify_time='NOW()' WHERE lrthid = ".$lrthid);
			}
		}else{
			$lrtid = $this->get_var('lrtid');
			$nama = $this->get_var('nama');
			$keterangan = $this->get_var('keterangan');
			$url = $this->get_var('url');
			$kelompok = $this->get_var('kelompok');
			$status = $this->get_var('status');

			if (!$lrtid) {
				$ok = $base->dbQuery("INSERT INTO list_report_teramedik (nama,url,keterangan,kelompok,status,create_id,create_time) VALUES ('".$nama."','".$url."','".$keterangan."',".$kelompok.",'".$status."',".$this->S['userdata']->pid.",'NOW()')");
			}else{
				$ok = $base->dbQuery("UPDATE list_report_teramedik SET nama = '".$nama."',url = '".$url."',keterangan = '".$keterangan."',kelompok = ".$kelompok.",status = '".$status."',modify_id = ".$this->S['userdata']->pid.",modify_time='NOW()' WHERE lrtid = ".$lrtid);
			}
		}
		if ($ok) {
			die('<script language="JavaScript">alert("Data Berhasil Disimpan.");window.location.replace(\'?mod=masterdata_ruprak&cmd=list_report&'.MYSID.'\')</script>');
		}
	}

	 function sub_modul_aplikasi($base){
        $tpl = $base->_get_tpl("modul_aplikasi.html");
        $tpl->defineDynamicBlock(array('row'));

        $rs = $base->dbQuery("SELECT * FROM appmenu_paket ORDER BY apmid,addon");

        while(!$rs->EOF){
        	if ($rs->fields['addon'] == 't') {
        		$head = '<fieldset><header>List Fitur Khusus</header></fieldset>';
        	}else{
        		$head = '<fieldset><header>List Modul</header></fieldset>';
        	}

        	if ($addon != $rs->fields['addon']) {
        		$vhead = $head;
        	}else{
        		$vhead = '';
        	}

              $tpl->assignDynamic('row',array(
                'apmid' => $rs->fields['apmid'],
                'title' => $rs->fields['title'],
                'HEAD'	=> $vhead,
                'show' => $rs->fields['is_show'] == 't' ? 'checked' : '',
              ));
              $tpl->parseConcatDynamic('row');
              $addon = $rs->fields['addon'];
              $isi_head = $head;
              $rs->moveNext();
        }

        $tpl->assign(array(
		    	'conf' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_demo'") == 't' ? 'checked' : '',
		    ));

        $this->tpl = $tpl;     
  }

  function sub_act_modul_aplikasi($base){
        $apmid = $this->get_var('apmid');
        $is_show = $this->get_var('is_show');
        $conf = $this->get_var('conf','f');
        // $this->myprint_r($is_show);
        foreach ($apmid as $key => $v) {
                // $ok = $base->dbQuery("UPDATE appmenu SET is_show = '".($is_show[$v] == '' ? 'f' : 't')."' WHERE apmid = ".$v);
                $ok = $base->dbQuery("UPDATE appmenu_paket SET is_show = '".($is_show[$v] == '' ? 'f' : 't')."' WHERE apmid = ".$v);
        }
        $update = $base->dbQuery("UPDATE configs_rs SET data = '".$conf."' WHERE confname = 'is_demo'");
        if ($ok) {
                die('<script>alert("Data Berhasil Diupdate");location.replace(\'?mod=logout&\');</script>');          
                // die('<script>alert("Data Berhasil Diupdate");location.replace(\'?mod=masterdata_ruprak&cmd=modul_aplikasi&\');</script>');          
        }
  }

  function sub_cek_perm($base){
        $cek = $this->get_var('cek');
        $test = $base->dbQuery("SELECT wgperm FROM web_group");
        while (!$test->EOF) {
                $per = unserialize($test->fields['wgperm']);
                $jml = count($per);
                for ($i=0; $i < $jml; $i++) { 
                        $arr_per = explode('-',$per[$i]);
                        if ($amid != $arr_per[0]) {
                                $data[] = $arr_per[0];
                        }
                        $amid = $arr_per[0];
                }
                $test->moveNext();
        }
        if (in_array($cek,$data )) {
                $data2 = 't';
        }else{
                $data2 = 'f';
        }
        die(json_encode($data2));
  }

  function sub_setup_soap($base){
  	$tpl = $base->_get_tpl("setup_soap.html");
  	$tpl->defineDynamicBlock(array('row'));

  	$sql_header = "SELECT 's' as grup , 'Subjective' as grup_name
  								 UNION ALL
  								 SELECT 'o' as grup , 'Objective' as grup_name
  								 UNION ALL
  								 SELECT 'a' as grup , 'Assesment' as grup_name
  								 UNION ALL
  								 SELECT 'p' as grup , 'Planning' as grup_name";

  	$rs = $base->dbQuery("SELECT a.*,b.grup_name,b.grup
													FROM list_konten_soap a
													LEFT JOIN (".$sql_header.") b ON a.grup = b.grup 
													ORDER BY lksid");

  	while(!$rs->EOF){
			if ($grup != $rs->fields['grup']) {
				$card1 = '<div class="card-1" id="'.$rs->fields['grup'].'">'.$rs->fields['grup_name'].'<i id="minus'.$rs->fields['grup'].'" class="fa fa-minus" onClick="detail(\''.$rs->fields['grup'].'\')"></i><i id="plus'.$rs->fields['grup'].'" class="fa fa-plus" style="display:none" onClick="detail(\''.$rs->fields['grup'].'\')"></i></div>';	
				if ($rs->fields['mandatory'] == 'f') {
					$card2 = '<div class="card-2 grup'.$rs->fields['grup'].'"><label>'.$rs->fields['param_name'].'</label><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lksid'].',\'t\');"></i></div>';
				}else{
					$card2 = '<div class="card-2dis grup'.$rs->fields['grup'].'"><label>'.$rs->fields['param_name'].'</label><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lksid'].',\'t\');"></i></div>';
				}
			}else{
				$card1 = '';
				if ($rs->fields['mandatory'] == 'f') {
					$card2 = '<div class="card-2 grup'.$rs->fields['grup'].'"><label>'.$rs->fields['param_name'].'</label><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lksid'].',\'t\');"></i></div>';
				}else{
					$card2 = '<div class="card-2dis grup'.$rs->fields['grup'].'"><label>'.$rs->fields['param_name'].'</label><i class="fa fa-edit" onClick="edit_laporan('.$rs->fields['lksid'].',\'t\');"></i></div>';
				}
			}

      $tpl->assignDynamic('row',array(
        'card1' => $card1,
        'card2' => $card2,
      ));
      $grup = $rs->fields['grup'];
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }


  	$this->tpl = $tpl;     
  }

  function sub_edit_data_soap($base){
		$header = $this->get_var('header');
		$id = $this->get_var('id');
		$edit = $this->get_var('edit');

		if ($edit == 't') {
			$rs = $base->dbQuery("SELECT * FROM list_konten_soap WHERE lksid = ".$id);
			if ($rs->fields['grup'] == 's') {
				$grup = 'Subjective';
			}elseif ($rs->fields['grup'] == 'o') {
				$grup = 'Objective';
			}elseif ($rs->fields['grup'] == 'a') {
				$grup = 'Assesment';
			}elseif ($rs->fields['grup'] == 'p') {
				$grup = 'Planning';
			}
			$data['lksid'] = $rs->fields['lksid'];
			$data['param_name'] = $rs->fields['param_name'];
			$data['mandatory'] = $rs->fields['mandatory'];
			$data['grup'] = $grup;
		}else{
			$aktif = $base->dbGetOne("SELECT mandatory FROM list_konten_soap WHERE lksid = ".$id);
			if ($aktif == 't') {
				$mandatory = 'f';
			}else{
				$mandatory = 't';
			}
			$rs = $base->dbQuery("UPDATE list_konten_soap SET mandatory = '".$mandatory."' WHERE lksid = ".$id);
		}

		die(json_encode($data));
	}

	function sub_act_edit_setup_soap($base){
		$lksid = $this->get_var('lksid');
		$param_name = $this->get_var('param_name');
		$mandatory = $this->get_var('is_mandatory','f');

		$ok = $base->dbQuery("UPDATE list_konten_soap SET mandatory = '".$mandatory."' WHERE lksid = ".$lksid);
		
		if ($ok) {
			die('<script language="JavaScript">alert("Data Berhasil Disimpan.");window.location.replace(\'?mod=masterdata_ruprak&cmd=setup_soap&'.MYSID.'\')</script>');
		}
	}

	function sub_list_setup_tarif($base){
		$tpl = $base->_get_tpl("list_setup_tarif.html");

		$did_gizi = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'gizi' ORDER BY did");
		$did_rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'rehab' ORDER BY did");

		$tpl->assign(array(
			'DID_GIZI' => $did_gizi,
			'DID_REHAB' => $did_rehab,
		));
		$this->tpl = $tpl;    
	}


	function sub_mapping_dokumen($base) {
		// $base->db->debug = 1;
    $tpl = $base->_get_tpl('iframe_formbuilder/masterdata.html');
    $tpl->defineDynamicBlock('data');
    $did = $this->get_var('did', 1);
    $assign_for = $this->get_var('assign_for', 'dokter');

    $q = $base->dbQuery("
                    SELECT a.alid, a.mpdid, b.listcode || ' - ' || b.listname as listname, c.name_real as create_name, a.create_time, d.name_real as modify_name, a.modify_time FROM mapping_patient_document a
                    INNER JOIN askep_list b ON b.alid = a.alid
                    LEFT JOIN person c ON c.pid = a.create_id
                    LEFT JOIN person d ON d.pid = a.modify_id
                    WHERE a.did = '$did' AND a.assign_for = '$assign_for'
                    AND b.is_active IS TRUE
                    ORDER BY a.sequence ASC
    ");

    if($q->EOF) {
            $tpl->assign('data', '<tr><td colspan="5">- Tidak Ada Data -</td></tr>');
    }

    $no = 1;
    while(!$q->EOF) {
            $tpl->assignDynamic('data', array(
                                    'NO' => $no,
                                    'NAMA_DOKUMEN' => $q->fields['listname'],
                                    'ADDED_BY' => "{$q->fields['create_name']} @ ".date('d-m-Y H:i:s', strtotime($q->fields['create_time']))."",
                                    'MODIFY_BY' => "{$q->fields['modify_name']} @ ".date('d-m-Y H:i:s', strtotime($q->fields['modify_time']))."",
                                    'MPDID' => $q->fields['mpdid']
            ));
            $no++;
            $already_mapped[] = $q->fields['alid'];
            $tpl->parseConcatDynamic('data');
            $q->moveNext();
    }

                        
    $sql = "SELECT name_short,did FROM department ORDER BY name_short";
    $rs = $base->dbQuery($sql);
    $department = $rs->getMenu2('did',$did,false,0);
		$sql = "SELECT 'Dokter', 'dokter' UNION SELECT 'Perawat', 'perawat'";
	  $rs = $base->dbQuery($sql);
	  $tipe_tenaga_medis = $rs->getMenu2('assign_for', $assign_for,false,0);

    if(count($already_mapped) > 0) $add = ' AND alid NOT IN('.implode(",", $already_mapped).') ';
    $sql = "SELECT listcode || ' - ' || listname as listname, alid FROM askep_list WHERE is_active IS TRUE {$add}";
    $rs = $base->dbQuery($sql);
    $dokumen = $rs->getMenu2('alid',$alid,false,0);

    $tpl->assign(array(
            'CB_DEPARTMENT' => $department,
            'CB_TENAGA_MEDIS' => $tipe_tenaga_medis,
            'CB_DOKUMEN'    => $dokumen,
            'MOD'   => $this->get_var('mod'),
            'CMD' => $this->get_var('cmd')
    ));

    $this->tpl = $tpl;
	}

	function sub_apiMappingDocumentPosition($base) {
    // $base->db->debug = 1;
    $data = $this->get_var('data');
    $data = explode(",", $data);
    for($i=0;$i<count($data);$i++) {
            $d = explode("|", $data[$i]);
            $mpdid = $d[0];
            $urutan = $d[1];
            $q = $base->dbQuery("UPDATE mapping_patient_document SET sequence = '$urutan' WHERE mpdid = '$mpdid'");
    }
    echo "OK";
  }

  function sub_apiMappingDocument($base) {

    header('Content-Type: application/json; charset=utf-8');
    $method = $_SERVER['REQUEST_METHOD'];
    $did = $this->get_var('did');
    $assign_for = $this->get_var('assign_for');
    $alid = $this->get_var('alid');
    $mpdid = $this->get_var('mpdid', '', 'int');

    if($method == "GET") {
    	$get = $base->dbQuery("SELECT * FROM mapping_patient_document WHERE mpdid = '$mpdid'");
      if($get->EOF) {
      	die(json_encode(array(
      												'status'=> 'error',
															'msg'   => 'Data Tidak Ditemukan, Atau Sudah Dihapus.'
                            )));
      }else{
        die(json_encode(array(
                        'mpdid' => $mpdid,
                        'did' => $get->fields['did'],
                        'assign_for' => $get->fields['assign_for'],
                        'alid' => $get->fields['alid']
        )));
      }
    }elseif($method == "POST") { //Buat ADD Baru
      $checkExist = $base->dbGetone("SELECT mpdid FROM mapping_patient_document WHERE did = '$did' AND assign_for = '$assign_for' AND alid = '$alid'");
      if(!empty($checkExist)) {
        die(json_encode(array(
            'status'=> 'error',
            'msg'   => 'Dokumen Sudah Ada Pada Departement Dan Tipe Tenaga Medis Yang Dipilih.'
        )));
      }else{
        $base->db->beginTrans();

        $d = array();
        $d['did'] = $did;
        $d['assign_for'] = $assign_for;
        $d['alid'] = $alid;
        $d['create_time'] = "NOW()";
        $d['create_id'] = $_SESSION['userdata']->pid;
        $d['modify_time'] = "NOW()";
        $d['modify_id'] = $_SESSION['userdata']->pid;
        $sql = "SELECT * FROM mapping_patient_document WHERE mpdid = -1";
		    $rs = $base->dbQuery($sql);
		    $q = $base->db->getInsertSQL($rs,$d);
		    $exec = $base->dbQuery($q);
        if($exec && !$base->db->debug) {
          $base->db->commitTrans();
          die(json_encode(array(
                  'status'        => 'success',
                  'msg'   => 'Mapping Dokumen Berhasil Disimpan.'
          )));
        }else{
          $base->db->rollBackTrans();
          die(json_encode(array(
                  'status'        => 'error',
                  'msg'   => 'Gagal, Mohon Coba Beberapa Saat Lagi.'
          )));
       	}
 			}
    }elseif($method == "PUT"){
      $base->db->beginTrans();
      $update = json_decode(file_get_contents("php://input"), true);

      $d['did'] = $update['did'];
      $d['assign_for'] = $update['assign_for'];
      $d['alid'] = $update['alid'];
      $d['modify_time'] = "NOW()";
      $d['modify_id'] = $_SESSION['userdata']->pid;
      $sql = "SELECT * FROM mapping_patient_document WHERE mpdid = '{$update['mpdid']}'";
      $rs = $base->dbQuery($sql);
      $q = $base->db->getUpdateSql($rs,$d);
      $exec = $base->dbQuery($q);

      if($exec && !$base->db->debug) {
        $base->db->commitTrans();
        die(json_encode(array(
                'status'        => 'success',
                'msg'   => 'Perubahan Mapping Dokumen Berhasil Disimpan.'
        )));
      } else {
	      $base->db->rollBackTrans();
	      die(json_encode(array(
	              'status'        => 'error',
	              'msg'   => 'Gagal, Mohon Coba Beberapa Saat Lagi.'
	      )));
      }
    }elseif($method == "DELETE") {
	    $base->db->beginTrans();
	    $delete = json_decode(file_get_contents("php://input"), true);
	    $del = $base->dbQuery("DELETE FROM mapping_patient_document WHERE mpdid = '{$delete['mpdid']}'");
      if($del && !$base->db->debug) {
        $base->db->commitTrans();
        die(json_encode(array(
                'status'        => 'success',
                'msg'   => 'Hapus Mapping Dokumen Berhasil.'
        )));
      }else{
        $base->db->rollBackTrans();
        die(json_encode(array(
                'status'        => 'error',
                'msg'   => 'Gagal, Mohon Coba Beberapa Saat Lagi.'
        )));
			}
		}
  }

  function sub_show_kemenkes($base) /*{{{*/
	{
		
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('show_kemenkes.html');
		$tpl->defineDynamicBlock(array('row_tanpa','row_dengan','row_tipe2'));	
		$cek = $base->dbQuery("SELECT *,(CASE WHEN DATE(create_time) >= DATE(NOW()) THEN 't' ELSE 'f' END) as is_old FROM kemenkes_pasien WHERE regpid = ".$regpid);
		//$is_old = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'app_latihan'"); // is_old ini jika true, maka yg terbaru
		$acuan_baru = mktime(0,0,0,10,1,2021); // hardcode per 1 oktober 2021
		$skrg = mktime(0,0,0,@intval(date('m')),@intval(date('d')),@intval(date('Y')));
		$is_old = ($skrg >= $acuan_baru) ? 't' : 'f'; // is_old ini jika true, maka yg terbaru
		$cek_regdate = $base->dbGetOne("SELECT (CASE WHEN DATE(reg_date) <= DATE('30-09-2021') THEN 'f' ELSE 't' END) FROM regpatient WHERE regpid = ".$regpid);
		if($cek_regdate == 'f') $is_old = 'f';
		//if($this->S['userdata']->pid == 1) echo $is_old;
		$rsi = $base->dbQuery("SELECT 
					(CASE WHEN a.is_inpatient IS NOT TRUE AND a.reg_status <> 'dead' THEN 0 ELSE DATE_PART('day',AGE(a.discharge_date,a.reg_date)) END) as hari,
					(CASE WHEN a.is_inpatient IS NOT TRUE AND a.reg_status <> 'dead' THEN 0 ELSE DATE_PART('hour',AGE(a.discharge_date,a.reg_date)) END) as jam,			
					(CASE WHEN a.is_inpatient IS NOT TRUE AND a.reg_status <> 'dead' THEN 0 ELSE DATE_PART('day',AGE(DATE(a.discharge_date),DATE(a.reg_date))) END) as murni_hari,
					a.discharge_date,a.reg_date,a.ifirm_id,a.is_inpatient,a.reg_status
					FROM regpatient a 
					WHERE a.regpid = {$regpid} AND (CASE WHEN a.is_inpatient IS NOT TRUE THEN 1=1 ELSE a.is_discharged IS TRUE END)");

		$ifirm_kemenkes = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_kemenkes'");
		$arr_ifirm_kemenkes = explode(",",$ifirm_kemenkes);
		$lama = $vvar = $vvar_asli = '-';
		if(in_array(@intval($rsi->fields['ifirm_id']),$arr_ifirm_kemenkes)){
			//B: Penyesuaian itungan hari permintaan mang amad ##Task : Penyesuaian kriteria jam kemenkes (150821 15:30-an)
			//if($this->S['userdata']->pid == 1){
				//B: untuk simulasi sajo
				/*
				$rsi->fields['murni_hari'] = 3;
				$rsi->fields['hari'] = 2;
				$rsi->fields['jam'] = 22;
				*/
				//E: Untuk simulasi sajo
			//}
			if($rsi->fields['reg_status'] == 'dead'){
				if($rsi->fields['is_inpatient'] == 't'){
					$rsi->fields['hari'] = $rsi->fields['murni_hari'] + 1;
                                        $rsi->fields['jam'] = 0;
				}else{
					$rsi->fields['jam'] = 0;
					$rsi->fields['hari'] = 1; //jika rajal meninggal dihardcode 1
				}
			}
			else{
				if($rsi->fields['is_inpatient'] == 't'){
					if($rsi->fields['jam'] >= 6 && $rsi->fields['murni_hari'] == 0) { // Jika tidak beda hari dan lebih dari samadengan 6 jam, buletin ke 1 hari
						$rsi->fields['jam'] = 0;
						$rsi->fields['hari'] = 1;
					}elseif($rsi->fields['murni_hari'] >= 1){ // Jika beda tgl, abaikan jam dan itungan menjadi selisih tgl + 1
						$rsi->fields['hari'] = $rsi->fields['murni_hari'] + 1;
			                        $rsi->fields['jam'] = 0;
					}
				}else{
					
				}
			}
			//E: Penyesuaian itungan hari permintaan mang amad ##Task : Penyesuaian kriteria jam kemenkes (150821 15:30-an)
			
			$lama = @intval($rsi->fields['hari'])." Hari, ".@intval($rsi->fields['jam'])." Jam";
			$hari_rawat = @intval($rsi->fields['hari']);
			$jam_rawat = @intval($rsi->fields['jam']);
			$var = $base->dbQuery("SELECT a.* FROM kemenkes_variabel a 
				WHERE 
				".((@intval($rsi->fields['jam']*60))+(@intval($rsi->fields['hari']*3600)))." >= ((a.start_hour*60)+(a.start_day*3600)) AND
				".((@intval($rsi->fields['jam']*60))+(@intval($rsi->fields['hari']*3600)))." <= ((a.end_hour*60)+59+(a.end_day*3600)) AND
				a.is_inactive IS NOT TRUE
				ORDER BY a.kvid DESC LIMIT 1");
			if($rsi->fields['reg_status'] == 'dead'){
				$var = $base->dbQUery("SELECT a.* FROM kemenkes_variabel a
                                WHERE a.tipe_value = 100 AND -- hardcode ambil yg 100%
                                a.is_inactive IS NOT TRUE
                                ORDER BY a.kvid DESC LIMIT 1");
			}

			//B: Penambahan kondisi permintaan mas eko, jika pulang nya aps atau dirujuk, hardcode 50% untuk presentase nya
			if($is_old == 't'){
				if($rsi->fields['reg_status'] == 'rujuk' || $rsi->fields['reg_status'] == 'permintaan_sendiri' ){
					$var = $base->dbQuery("SELECT '1' as tipe, 50 as tipe_value, 't' as is_apsrujuk");
				}
			}
			//E: Penambahan kondisi permintaan mas eko, jika pulang nya aps atau dirujuk, hardcode 50% untuk presentase nya

			if(!$var->EOF){
				$tipe_var = $var->fields['tipe'];
				if($var->fields['tipe'] == '1'){
					$vvar = 'Persentase ( '.$var->fields['tipe_value'].'% )';
					if($var->fields['is_apsrujuk'] == 't') $vvar .= ' [Pasien Rujuk / APS]';
					$distipe1 = '';
					$distipe2 = 'none';
				}else{
					$vvar = 'Sesuai Tarif INACBG';
					$tpl->assign(array(
                                                        'VTIPE_VALUE'           => $this->format_money($base, @intval($var->fields['tipe_value'])),
                                                        'VTIPE_VALUE2'          => $this->format_money($base, @intval($var->fields['tipe_value2'])),
						));
					$distipe1 = 'none';
                                        $distipe2 = '';
				}
				$vvar_asli = $vvar;
				$rs = $base->dbQuery("SELECT a.* FROM kemenkes_master a 
							WHERE a.is_inactive IS NOT TRUE
							ORDER BY a.tipe, a.description");
				if($rs->EOF){
					$tpl->assign('row_tanpa','<tr><td colspan="10" align="center">Tidak ada master !!</td></tr>');
					$tpl->assign('row_dengan','<tr><td colspan="10" align="center">Tidak ada master !!</td></tr>');
				}else{
					if($var->fields['tipe'] == '1'){
						$no_tanpa = $no_dengan = 0;
						while(!$rs->EOF){
							if($is_old == 't'){
                                                                $no_tanpa++;
                                                                $no_dengan++;
							}

							$tp = (@intval($rs->fields['tarif'])*@intval($var->fields['tipe_value'])) / 100;
							if($is_old == 't')
								$tk = $tp;
							else
								$tk = $tp * ((@intval($rsi->fields['hari']) == 0) ? 1 : @intval($rsi->fields['hari']));
							if($rs->fields['tipe'] == '1'){
								if($is_old != 't')
									$no_tanpa++;
								$tpl->assignDynamic('row_tanpa',array(
									'VNO'		=> $no_tanpa,
									'VKRITERIA'	=> $rs->fields['description'],
									'VTARIF'	=> $this->format_money($base, $rs->fields['tarif'], false, 2),
									'VTP'           => $this->format_money($base, $tp),
                                                                        'VTK'           => $this->format_money($base, $tk),
									'VKMID'		=> $rs->fields['kmid'],
									'VTARIF_REAL'   => $rs->fields['tarif'],
									'VDISTEST'              => ($is_old == 't') ? 'none' : '',
								));
								$tpl->parseConcatDynamic('row_tanpa');
							}else{
								if($is_old != 't')
                                                                        $no_dengan++;
								$tpl->assignDynamic('row_dengan',array(
									'VNO'           => $no_dengan,
									'VKRITERIA'	=> $rs->fields['description'],
									'VTARIF'	=> $this->format_money($base, $rs->fields['tarif'], false, 2),
									'VTP'		=> $this->format_money($base, $tp),
                                                                        'VTK'		=> $this->format_money($base, $tk),
									'VKMID'         => $rs->fields['kmid'],
									'VTARIF_REAL'	=> $rs->fields['tarif'],
									'VDISTEST'              => ($is_old == 't') ? 'none' : '',
								));
								$tpl->parseConcatDynamic('row_dengan');
							}
							$rs->moveNext();
						}
					}
				}
			}else{
				$vvar = 'Tidak Masuk ke Range di Master Variabel';
				$tpl->assign('row_tanpa','<tr><td colspan="10" align="center">Tidak Masuk ke Range di Master Variabel !!</td></tr>');
				$tpl->assign('row_dengan','<tr><td colspan="10" align="center">Tidak Masuk ke Range di Master Variabel !!</td></tr>');
				$distipe1 = $distipe2 = 'none';
			}
			
		}else{
			$tpl->assign('row_tanpa','<tr><td colspan="10" align="center">Pasien belum dipulangkan atau bukan termasuk pasien kemenkes !!</td></tr>');
			$tpl->assign('row_dengan','<tr><td colspan="10" align="center">Pasien belum dipulangkan atau bukan termasuk pasien kemenkes !!</td></tr>');
			$tpl->assign('row_tipe2','<tr><td colspan="10" align="center">Pasien belum dipulangkan atau bukan termasuk pasien kemenkes !!</td></tr>');
		}

		$dis_k = $dis_k2 = 'none';
		if(!$cek->EOF){
			$lama = @intval($cek->fields['lama_rawat_hari'])." Hari, ".@intval($cek->fields['lama_rawat_jam'])." Jam";
			if($is_old == 't' && $cek->fields['is_old'] == 't'){
				$tipe_txt = '';
				$tpl->assign('VDISEOLD','none');
			}else{
				if($cek->fields['tipe']=='1') $tipe_txt = ' <font style="color:red;">[Tanpa Komorbid]</font>';
				elseif($cek->fields['tipe']=='2')  $tipe_txt = ' <font style="color:red;">[Dengan Komorbid]</font>';
			}

			if($cek->fields['tipe_variabel'] == 1){
				$vvar = 'Persentase ( '.$cek->fields['tipe_value'].'% )';
				if($is_old == 't' && $cek->fields['kvid'] == '') $vvar .= ' [Pasien Rujuk / APS]'; // khusus aps / rujuk hardcode permintaan mas eko
			}else{
				$vvar = 'Sesuai Tarif INACBG';
			}

			$d_kriteria = $cek->fields['description'].$tipe_txt;
			$d_tarif = $this->format_money($base, $cek->fields['tarif_daily']);
			$d_tk = $this->format_money($base, $cek->fields['tarif_claim']);
			$distipe1 = $distipe2 = 'none';
			$kpid = $cek->fields['kpid'];
			$dis_k = $dis_k2 = '';
		}

		$cek_bpid = $base->dbGetOne("SELECT bpid FROM bill_patient WHERE regpid = ".$regpid);
		if($cek_bpid != '') $dis_k2 = 'none';
		$tpl->assign(array(
			'VLAMA'			=> $lama,
			'VVAR'			=> $vvar,
			'VREGPID'		=> $regpid,
			'VVAR_ASLI'		=> $vvar_asli,
			'D_KRITERIA'		=> $d_kriteria,
			'D_TARIF'		=> $d_tarif,
			'D_TK'			=> $d_tk,
			'VDISTIPE1'		=> $distipe1,
			'VDISTIPE2'		=> $distipe2,
			'VHARI'			=> @intval($hari_rawat),
			'VJAM'			=> @intval($jam_rawat),
			'VTIPEVAR'		=> $tipe_var,
			'VKPID'			=> $kpid,
			'VDISK'			=> $dis_k,
			'VDISK2'		=> $dis_k2,
			'VDISRANAP'		=> $rsi->fields['is_inpatient'] == 't' ? '' : 'none',
			'VDISTEST'		=> ($is_old == 't') ? 'none' : '',
			'TARIFMASTER'		=> ($is_old == 't') ? 'Tarif Master' : 'Tarif Master Per Hari',
			'TOTALKLAIM'		=> ($is_old == 't') ? 'Total Klaim' : 'Total Klaim',

		));
			
		$this->tpl = $tpl;
		 
	} /*}}}*/

	function sub_konfigurasi_mobile($base)
	{
		$tpl = $base->_get_tpl('konfigurasi_mobile.html');
		$rs = $base->dbQuery("SELECT data,confname FROM configs_rs WHERE confname IN (
                                                                            'pendaftaran_cek_kuota'
                                                                            ,'mobileapps_v2'
                                                                            ,'apimobile_v2'
                                                                            ,'rsidmobile_v2'
                                                                            ,'token_v2'
                                                                            ,'kiosk_user'
                                                                            ,'curl_send_mobile_appointment'
                                                                            ,'curl_send_mobile')");
		while (!$rs->EOF) {
        $data[$rs->fields['confname']] = $rs->fields['data'];
        $rs->moveNext();
    }

    $tpl->assign(array(
    	'pendaftaran_cek_kuota' => $data['pendaftaran_cek_kuota'],
			'mobileapps_v2' => $data['mobileapps_v2'],
			'apimobile_v2' => $data['apimobile_v2'],
			'rsidmobile_v2' => $data['rsidmobile_v2'],
			'token_v2' => $data['token_v2'],
			'kiosk_user' => $data['kiosk_user'],
			'curl_send_mobile_appointment' => $data['curl_send_mobile_appointment'],
			'curl_send_mobile' => $data['curl_send_mobile'],
    ));
    $this->tpl =& $tpl;
	}

	function sub_save_konfigurasi($base)
  {
    // $base->db->debug=true;
    $tipe = $this->get_var('tipe');
    $data['pendaftaran_cek_kuota'] = $this->get_var('pendaftaran_cek_kuota');
    $data['mobileapps_v2'] = $this->get_var('mobileapps_v2');
    $data['apimobile_v2'] = $this->get_var('apimobile_v2');
    $data['rsidmobile_v2'] = $this->get_var('rsidmobile_v2');
    $data['token_v2'] = $this->get_var('token_v2');
    $data['kiosk_user'] = $this->get_var('kiosk_user');
    $data['curl_send_mobile_appointment'] = $this->get_var('curl_send_mobile_appointment');
    $data['curl_send_mobile'] = $this->get_var('curl_send_mobile');
    

    foreach ($data as $confname => $val) {
        $update = $base->dbQuery("UPDATE configs_rs SET data = '".$val."' WHERE confname = '".$confname."'");
    }

    die("<script language='javascript'>alert('Konfigurasi Berhasil diSimpan'); window.location.replace('?mod=masterdata_ruprak&cmd=konfigurasi_mobile&')</script>");

  }

  function sub_list_askep_export(&$base) /*{{{*/
  {
    $is_excel = $this->get_var('is_excel');
    $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
    
    if ($is_excel == 1) {
      header('Content-Type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=askep_list_excel.xls');
      $tpl = $base->_get_tpl('modules/form_builder/list_askep_excel.html');

      $filename = $base->kcfg['basedir'] . "/images/style.css";
      if (file_exists($filename)) {
        $fd = fopen($filename, "r");
        $css = fread($fd, filesize($filename));
        fclose($fd);
        $tpl->assign('STYLE.CSS', $css);
      } else {
        $tpl->assign('STYLE.CSS', '');
      }
  
      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->assign('XLSHIDE', '');
  
      $tpl->defineDynamicBlock('row');
  
      $sql = "SELECT a.*, to_char(a.modify_time, 'DD-MM-YYYY HH24:MI:SS') AS modify_time0, b.nama_kategori,
			COALESCE(STRING_AGG(DISTINCT d.description, ', '), 'All') AS nama_provider, c.wgid AS apid, 
			a.listname, adl.alid AS is_used
		FROM askep_list a 
		LEFT JOIN askep_kategori b ON a.akid = b.akid 
		LEFT JOIN web_group c ON a.apid = c.wgid
		LEFT JOIN askep_provider_module apm ON a.alid = apm.alid
		LEFT JOIN appsubmodule d ON apm.asmid = d.asmid
		LEFT JOIN askep_data_list adl ON a.alid = adl.alid
		WHERE is_form_builder = 't'
		GROUP BY a.alid, a.urutan, a.modify_time, c.wgid, a.listname, adl.alid, b.nama_kategori
		ORDER BY a.urutan ASC, a.listname ASC";
      $rs = $base->dbquery($sql);
  
      $row_count = 0;
      while (!$rs->EOF) {
        $row_count++;
  
        $tipe = $rs->fields['is_inpatient'] == 't' ? 'Inpatient' : ($rs->fields['is_inpatient'] == 'f' ? 'Outpatient' : 'Semua');
        $status = $rs->fields['is_valid'] == 't' ? 'Enabled' : 'Disabled';
        $trcolor = ($rs->fields['is_active'] == 't') ? '' : 'background-color: #f1c8c8;';
		$active_status = ($rs->fields['is_active'] == 't') ? 't' : 'f'; 
    	$isUsedStatus = ($rs->fields['is_used'] == "") ? 'f' : 't'; 

		if ($isUsedStatus == 't') {
			$trcolor = 'background-color: #baefff';
		}
        
        $tpl->assignDynamic('row', array(
          'KODE' => $rs->fields['listcode'],
          'NAMA' => $rs->fields['listname'],
          'TIPE' => $tipe,
          'IFORM' => $rs->fields['iform'],
		  'URUTAN' => $rs->fields['urutan'],
          'KAT' => $rs->fields['nama_kategori'],
          'PROV' => $rs->fields['nama_provider'],
          'LAST' => $rs->fields['modify_time0'],
          'TRSTYLE' => $trcolor,
          'STATUS' => $status,
		  'ACTIVE_STATUS' => $active_status, 
          'USED_STATUS' => $isUsedStatus,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
  
    } else {
      $tpl = $base->_get_tpl('modules/form_builder/list_askep.html');
    }

	$this->tpl = $tpl;
	
  }

  function sub_list_specialist($base)/*{{{*/
	{
		//$base->db->debug = false;

		$exc       = $this->get_var('exc');
		$specialist  = $this->get_var('specialist_name');

		// =========================
		// TEMPLATE
		// =========================
		if ($exc) {

			$tpl = $base->_get_tpl("tenaga_medis_excel.html");

			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');

			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd       = fopen($filename, "r");
			$css      = fread($fd, filesize($filename));
			fclose($fd);

			$tpl->assign('STYLE.CSS', $css);

		} else {

			$tpl = $base->_get_tpl("list_specialist.html");
		}

		$tpl->defineDynamicBlock('row');

		// =========================
		// SEARCH
		// =========================
		if ($specialist != "") {
			$add_sql = "WHERE LOWER(specialist_name) LIKE LOWER('%$specialist%')";
		} else {
			$add_sql = "ORDER BY msid ASC";
		}

		$sql = "SELECT * FROM mst_specialist $add_sql";
		$rs  = $base->dbQuery($sql);

		$no = 1;

		if ($rs->EOF) {

			$tpl->assign('row',
				'<tr><td colspan="3">Tidak ada data</td></tr>');

		} else {

			while (!$rs->EOF) {

				$mtid   = $rs->fields['msid'];
				$status = $rs->fields['is_status'];

				// tombol status
				if ($status == 't') {
					$btn = "
						<a href='?mod=specialist&cmd=update_status_specialist&msid=$msid' style='text-decoration:none;'>
							<input type='button' class='btn btn-default' value='NON-AKTIFKAN'/>
						</a>
					";
				} else {
					$btn = "
						<a href='?mod=specialist&cmd=update_status_specialist&msid=$msid' style='text-decoration:none;'>
							<input type='button' class='btn btn-default' value='AKTIFKAN'/>
						</a>
					";
				}

				$tpl->assignDynamic('row', array(
					'vno'    => $no++,
					'VK'     => $rs->fields['specialist_name'],
					'FUNGSI' => $btn
				));

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		// =========================
		// STATIC
		// =========================
		$tpl->assign(array(
			'pekerjaan'  => $base->getLang('TPA'),
			'LIST TITLE' => $base->getLang('Master Specialist'),
			'no'         => $base->getLang('No'),
			'aksi'       => $base->getLang('Aksi'),
		));

		$this->tpl = $tpl;

	}/*}}}*/
	
	function sub_add_specialist($base)/*{{{*/
	{
		//$base->db->debug = false;

		$exc       = $this->get_var('exc');
		$specialist  = $this->get_var('specialist_name');

		// =========================
		// TEMPLATE
		// =========================
		if ($exc) {

			$tpl = $base->_get_tpl("tenaga_medis_excel.html");

			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_harian_jalan_aminah.xls');

			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd       = fopen($filename, "r");
			$css      = fread($fd, filesize($filename));
			fclose($fd);

			$tpl->assign('STYLE.CSS', $css);

		} else {

			$tpl = $base->_get_tpl("add_specialist.html");
		}

		// =========================
		// GENERATE ID
		// =========================
		$sql_id  = "SELECT msid FROM mst_specialist ORDER BY msid DESC LIMIT 1";
		$rs_id   = $base->dbQuery($sql_id);
		$id_baru = $rs_id->fields['msid'] + 1;

		$user = $this->S['userdata']->pid;

		// =========================
		// INSERT
		// =========================
		if ($this->get_var('aksi') == 'ok') {

			$sql_insert = "
				INSERT INTO mst_specialist (msid, specialist_name, create_id, modify_id)
				VALUES ($id_baru, '$specialist', $user, $user)
			";

			$ok = $base->dbQuery($sql_insert);

			if ($ok) {

				$base->db->commitTrans();

				echo "
					<script>
						window.alert('Specialist Berhasil Ditambahkan!');
						location.replace('?mod=specialist&cmd=list_specialist');
					</script>
				";

			} else {

				$base->db->rollbackTrans();

				echo "
					<script>
						window.alert('Specialist Menambah TPA!');
						location.replace('?mod=specialist&cmd=list_specialist');
					</script>
				";
			}
		}

		// =========================
		// STATIC
		// =========================
		$tpl->assign(array(
			'LIST TITLE' => $base->getLang('Master Specialist'),
			'Tambah'     => $base->getLang('Tambah'),
			'BATAL'      => $base->getLang('Batal'),
			'SID'        => MYSID
		));

		$this->tpl = $tpl;

	}/*}}}*/


	function sub_update_status_spesialis($base)/*{{{*/
	{
		//$base->db->debug = true;

		$msid = $this->get_var('msid');

		$sql = "SELECT * FROM mst_specialist WHERE msid = '$msid'";
		$rs  = $base->dbQuery($sql);

		// =========================
		// TOGGLE STATUS
		// =========================
		if ($rs->fields['is_status'] == 't') {
			$status = 'f';
		} else {
			$status = 't';
		}

		$sql_update = "
			UPDATE mst_specialist
			SET is_status = '$status'
			WHERE msid = '$msid'
		";

		$base->dbQuery($sql_update);

		echo "
			<script>
				window.location.replace('?mod=specialist&cmd=list_specialist');
			</script>
		";

		$this->tpl = $tpl;

	}/*}}}*/
	
  
  
}
?>
