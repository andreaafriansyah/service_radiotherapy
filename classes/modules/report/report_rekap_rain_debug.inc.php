<?php
/**
 * @author  Rio  <rio@terakorp.com>
 * @updated Jaya [Tue Jan 20 11:02:37 WIB 2004]
 * @updated luki <luki@terakorp.com> [Mon Jun 20 11:28:50 WIT 2005]
 * @updated antio <antio_7@yahoo.com> [Thurs Feb 21 16:16:50 2008]  --- > line 8699 ; line 8997 ; line 8999
*/
loadClass('dateparse');
class report extends modules
{
    var $tpl = "";
    var $modname = "Report";
    var $errormsg="";
    var $icd_db_attributes = array(
    0 =>'0',
    1 =>'1',
    2 =>'1_4',
    3 =>'5_9',
    4 =>'10_14',
    5 =>'15_19',
    6 =>'20_24',
    7 =>'25_29',
    8 =>'30_34',
    9 =>'35_39',
    10 =>'40_44',
    11 =>'45_49',
    12 =>'50_54',
    13 =>'55_59',
    14 =>'60_65',
    15 =>'65'
    ); //luki
    var $icd_view_cols = array(
    array(0,0,'0'), //0<28 hr
    array(1,1,'1'), //28hr<X<1thn
    array(2,2,'1_4'), //1-4 thn
    array(3,4,'5_14'), //5-14
    array(5,6,'15_24'),   //15-24
    array(7,10,'25_44'),  //25-44
    array(11,14,'45_65'), //45-65
    array(15,15,'65') //65< ..
    );
    
	//parameter 'base' is a caller class that extends base class
	function report(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("report: base class not loaded");
        //run parent's constructor
        $this->modules();
        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
//        else htmldie("report: no submenu '$submenu' function");
  //      return $this;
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
		
		
 	function sub_tes($base)/*{{{*/
  	{		
		
				$tpl = $base->_get_tpl("report_tes.html");
        $tpl->defineDynamicBlock('data');
				
				$tpl->assign ('TEs', 'Hasil TES 123');
				$sql="SELECT name_real,name_family FROM person limit 10";				
				$rs = $base->dbquery($sql);
				
				while(!$rs->EOF)
				{
					//echo $rs->fields['name_real'].' '.$rs->fields['name_family'].'<br />';
					$tpl->assignDynamic('data',array(
					'NAMA'	=> $rs->fields['name_real'],
					'KELUARGA' =>$rs->fields['name_family']
					));
					$tpl->parseConcatDynamic('data');
					$rs->moveNext();
				
				}
				
				echo $this->nama;
				$this->tpl = $tpl;
				
				
        
  	}/*}}}*/
		
function _patient_sebelumd2($base,$tgl)/*{{{*/
    {
    return $base->dbGetOne("SELECT patient_sebelum_new_d2('{$tgl}')");
    
      //jml pasien sebelumnya yang udah keluar
            $sql_pa_se1 = "
                    SELECT count(b.regpid) AS jml
          FROM v_pbu_class b 
          WHERE date(b.start_date) < '{$tgl}' AND date(b.exit_date) >='{$tgl}'
                    ";

            //jml pasien sebelumnya yang blm keluar
            $sql_pa_se2 = "
                    SELECT count(a.regpid) AS jml FROM v_reg_bed_class a
                    WHERE date(a.reg_date) < '{$tgl}' AND 
            is_discharged='f' AND a.regpid NOT IN 
                      (SELECT b.regpid FROM v_pbu_class b 
             WHERE date(b.start_date) < '{$tgl}' 
                    AND date(b.exit_date) >='{$tgl}')
                    ";

   
        $pa_se=0;
    //kalau tgl adalah hari ini atau yg akan datang, jgn make cache ...
    $tglt = $base->db->UnixTimeStamp($tgl);
    
    if ($tglt >= time())
    {
        //jml pasien sebelumnya yang udah keluar
            $pa_se +=$base->dbGetOne($sql_pa_se1);
            //jml pasien sebelumnya yang blm keluar
            $pa_se +=$base->dbGetOne($sql_pa_se2);
    }
    else
    {
      /*
        //jml pasien sebelumnya yang udah keluar
      $rs = $base->db->CacheExecute($sql_pa_se1);
            $pa_se += $rs->fields['jml'];
            //jml pasien sebelumnya yang blm keluar
      $rs = $base->db->CacheExecute($sql_pa_se2);
            $pa_se += $rs->fields['jml'];
      */
      
            $pa_se +=$base->dbGetOne($sql_pa_se1);
            $pa_se +=$base->dbGetOne($sql_pa_se2);
    }
            return $pa_se;
    }/*}}}*/
	  function sub_menu_report($base)/*{{{*/
	  {
			$tpl = $base->_get_tpl("top_menu.html");
			$tpl->defineDynamicBlock('lst');
			$menus = array(
				$base->getLang('Report List')   => array('report.png','?mod=report&' .MYSID),
				$base->getLang('Report Keuangan')   => array('custom_report.png',
				array( 
					#$base->getLang('Summary Pembayaran pasien') => '?mod=report_keuangan2&' . MYSID,
					$base->getLang('Summary Pembayaran pasien') => '?mod=report&cmd=link_summary_cash_register&' . MYSID,
					$base->getLang('Pendapatan Laboratorium') =>  '?mod=keuangan_pendapatan2&cmd=pendapatan_lab&' . MYSID,
					$base->getLang('Pendapatan Radiologi') => '?mod=keuangan_pendapatan2&cmd=pendapatan_rad&' . MYSID,
                    $base->getLang('Pendapatan Penunjang Diagnostik') => '?mod=keuangan_pendapatan2&cmd=pendapatan_diagnostik&' . MYSID,
                    $base->getLang('Pendapatan Poliklinik Gigi') => '?mod=keuangan_pendapatan2&cmd=pendapatan_gigi&' . MYSID,
				))
			);
			$mod = $this->get_var('mod');
			$this->set_topmenu($menus,$tpl);
		$this->tpl =& $tpl;
	  }/*}}}*/
	  
    function sub_view_flow($base)/*{{{*/
    {
        $tpl = $base->_get_tpl("report_list.html");
        $this->info_rs($base, $tpl);
        $tpl->assign(array(
        'DISPLAY' => '',
        'IMG'     => 'images/hotel_flow.png',
        'SID'     => MYSID,
        'Laporan_Dalam_Bentuk_Angka'							 =>	$base->getLang('Laporan Dalam Bentuk Angka'),
        'Laporan_Rawat_Jalan'									 =>	$base->getLang('Laporan Rawat Jalan'),
        'Sensus_Harian_Pasien_Rawat_Jalan'					     =>	$base->getLang('Sensus Harian Pasien Rawat Jalan'),
        'Laporan_Harian_Poliklinik'					             =>	$base->getLang('Laporan Harian Poliklinik'),
        'Laporan_Bulanan_Poliklinik'					         =>	$base->getLang('Laporan Bulanan Poliklinik'),
		'Rekapitulasi_Data_Kunjungan_Pasien_per_Poliklinik'	     =>	$base->getLang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
        'Rekapitulasi_Jumlah_Kunjungan_Poliklinik_Per_Wilayah'   => $base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
        'Rekapitulasi_Data_Kunjungan_Pasien_per_Dokter'		     =>	$base->getLang('Rekapitulasi Data Kunjungan Pasien per Dokter'),
        'Sensus_Bulanan_Rawat_Inap'							     => $base->getLang('Sensus Bulanan Rawat Inap'),
        'Laporan_Dokter_Perujuk_Rawat_Inap'					     => $base->getLang('Laporan Dokter Perujuk Rawat Inap'),
        'Laporan_Pasien_Aktif_Rawat_Inap'						 => $base->getLang('Laporan Pasien Aktif Rawat Inap'),
        'Laporan_Listing_Paket'								     => $base->getLang('Laporan Listing Paket'),
        'Rekapitulasi_Data_Kunjungan_IGD_per_Dokter'			 => $base->getLang('Rekapitulasi Data Kunjungan IGD per Dokter'),
        'Rekapitulasi_Pasien_Rawat_Jalan'						 => $base->getLang('Rekapitulasi Pasien Rawat Jalan'),
        'Rekapitulasi_Pasien_Rujukan_Rawat_Jalan'				 => $base->getLang('Rekapitulasi Pasien Rujukan Rawat Jalan'),
        'Tingkat_Morbiditas_Pasien_(RL2b)'					     => $base->getLang('Tingkat Morbiditas Pasien (RL2b)'),
        'Tingkat_Survey_Lan_(RL2b1)'							 =>	$base->getLang('Tingkat Surveylan (RL2b1)'),
        'Laporan Penyakit Terbesar'							     => $base->getLang('Laporan Penyakit Terbesar'),
        'Laporan Parameter HD'  							     => $base->getLang('Laporan Parameter HD'),
        'Laporan_Jumlah_Pasien_Lama_Baru'						 => $base->getLang('Laporan Jumlah Pasien Lama Baru'),
        'Laporan_Rawat_Inap'									 =>	$base->getLang('Laporan Rawat Inap'),
        'Sensus_Harian_Pasien_Rawat_Inap'						 =>	$base->getLang('Sensus Harian Pasien Rawat Inap'),
		 'Rekapitulasi_Sensus_Harian_Pasien_Rawat_Inap'			=>	$base->getLang('Rekapitulasi Sensus Harian Pasien Rawat Inap'),
        'Sensus_Harian_Pasien_Rawat_Inap_per_Bulan'			     =>	$base->getLang('Sensus Harian Pasien Rawat Inap per Bulan'),
        'Rekapitulasi_Pasien_Rujukan_Rawat_Inap'				 =>	$base->getLang('Rekapitulasi Pasien Rujukan Rawat Inap'),	  		  
        'Rekapitulasi_Kunjungan_Imunisasi'					     => $base->getLang('Rekapitulasi Kunjungan Imunisasi'),
        'Data_Pasien_Rawat_Inap'								 =>	$base->getLang('Data Pasien Rawat Inap'),
        'Laporan_Pasien_Yang_Sudah_Pulang'					     =>	$base->getLang('Laporan Pasien Yang Sudah Pulang'),
        'Tingkat_Morbiditas_Pasien_(RL2a)'					     =>	$base->getLang('Tingkat Morbiditas Pasien (RL2a)'),
        'Tingkat_Survey_Lan(RL2a1)'							     =>	$base->getLang('Tingkat Surveylan (RL2a1)'),
        'Report_Transfer_Ruangan'								 => $base->getLang('Laporan Transfer Ruangan'),
        'Rujukan Pasien Rawat Inap'                              => $base->getLang('Rujukan Pasien Rawat Inap'),
        
        'Top_Up_Deposit_Status_Report'						     => $base->getLang('Top Up Deposit Status Report'),
        'Tingkat_Penyakit_Tertinggi'							 =>	$base->getLang('Tingkat Penyakit Tertinggi'),
        'Sensus_Harian_Kegiatan_IGD'							 =>	$base->getLang('Sensus Harian Kegiatan IGD'),
        'Report RL1'											 => $base->getlang('Report RL1'),
        'Sensus_Bulanan_Rawat_Jalan'							 => $base->getlang('Sensus Bulanan Rawat Jalan'),
        'Laporan_Lainnya'			                             =>	$base->getLang('Laporan Lainnya'),
        
        'Rekapitulasi Pasien Rawat Inap'	                     => $base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
        'Laporan Pengguna Ruang Perawatan'	                     =>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
        'Rekapitulasi Pasien Rawat Inap'	                     =>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
        'Laporan Pasien Rawat Inap'		                         => $base->getLang('Laporan Pasien Rawat Inap'),		  
        'Sensus_Harian_Kegiatan_Igd'							 => $base->getLang('Sensus Harian Kegiatan IGD'),
        'Rekapitulasi Pasien Rawat Inap'	                     =>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),		  
        'Laporan Pengguna Ruang Perawatan'	                     =>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
        'Laporan Pengguna Ruang Perawatan'	                     =>	$base->getLang('Laporan Pengguna Ruang Perawatan'),		  
        'Laporan Pasien Rawat Inap'		                         =>	$base->getLang('Laporan Pasien Rawat Inap'),		  
        													
        'Laporan Harian Kunjungan Pasien'						 =>	$base->getLang('Laporan Harian Kunjungan Pasien'),		  
        'Laporan_Rekapitulasi_Harian_Perbandingan_Data_Kinerja_Profesional'	=>	$base->getLang('Laporan BOR'),
        'Laporan_Tagihan_Pasien_Medical_Check_Up(MCU)Perusahaan' =>	$base->getLang('Laporan Tagihan Pasien Medical Check Up(MCU)Perusahaan'),
        'Laporan Tipe Kunjungan'                                 => $base->getLang('Laporan Tipe Kunjungan'),
        'Rekapan_Kunjungan_Perusahaan_Rekanan'	                 =>	$base->getLang('Rekapan Kunjungan Perusahaan Rekanan'),
        'Laporan_Medical_Check_Up_Per_Dokter'					 =>	$base->getLang('Laporan Medical Check Up Per Dokter'),
        'Rekapitulasi_Pasien_Perusahaan'						 =>	$base->getLang('Rekapitulasi Pasien Perusahaan'),		  
        'Laporan Pembayaran Paket'		                         =>	$base->getLang('Laporan Pembayaran Paket'),
		'RS NAME'												 => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
        
        'Laporan_Dalam_Bentuk_Grafik'							 =>	$base->getLang('Laporan Dalam Bentuk Grafik'),
        'Grafik_Trend_Kunjungan_Poliklinik'					     =>	$base->getLang('Grafik Trend Kunjungan Poliklinik'),
        'Grafik_Perbandingan_Kunjungan_Poliklinik'			     =>	$base->getLang('Grafik Perbandingan Kunjungan Poliklinik'),
        'Grafik_Trend_Statistik_Rawat_Inap'					     =>	$base->getLang('Grafik Trend Statistik Rawat Inap'),
        'Grafik_Perbandingan_Kunjungan_Pasien_Perusahaan'		 =>	$base->getLang('Grafik Perbandingan Kunjungan Pasien Perusahaan'),
        'Laporan_Pemeriksaan_Diagnostik'						 =>	$base->getLang('Laporan Pemeriksaan Diagnostik'),
        'Laporan Unbill'						                 =>	$base->getLang('Laporan Unbill'),
        'Laporan Pasien Keluar'				               =>	$base->getLang('Laporan Pasien Keluar'),
        'Cancel_Registrasi'				                   =>	$base->getLang('Cancel Registrasi'),
        'Laporan Bill Pasien dan Discount'				   =>	$base->getLang('Laporan Bill Pasien dan Discount'),
        'Laporan_Pasien_baru_per_hari'               => $base->getLang('Index Pasien Baru Per Hari'),
	'lap_list_ugd'										=> $base->getLang('List Lap UGD'),
	'Laporan pasien baru/lama per/SMF'				=> $base->getLang('Laporan pasien baru/lama per/SMF'),
        
        // --------------------- add Special report (Antio) --------------//
        
        'Laporan Ibu Melahirkan'				                 =>	$base->getLang('Laporan Ibu Melahirkan'),
        'Laporan Ibu Hamil'				                         =>	$base->getLang('Laporan Ibu Hamil'),
        'Laporan Kunjungan VK'				                     =>	$base->getLang('Laporan Kunjungan VK'),
        'Laporan Kunjungan OK'				                     =>	$base->getLang('Laporan Kunjungan OK'),
        'Laporan Bulanan OK'				                     =>	$base->getLang('Laporan Jumlah Kasus danJenis Pelayanan Kamar Operasi Bulanan OK'),
        'Laporan Soap OP'				                         =>	$base->getLang('Laporan Soap OP'),
        'Laporan Soap IP'				                         =>	$base->getLang('Laporan Soap IP'),
        'Laporan Patient Visit Lebih dari 2 Jam'				 =>	$base->getLang('Laporan Patient Visit Lebih dari 2 Jam'),
        'Laporan Sensus SOAP'                                    =>	$base->getLang('Laporan Sensus SOAP'),
        'Laporan USG'                                            =>	$base->getLang('Laporan USG'),
        'Laporan_Medical_Check_Up(MCU)'	                         =>	$base->getLang('Laporan Tagihan Medical Check Up (MCU)'),
        'Laporan ODC'	                                         =>	$base->getLang('Laporan ODC'),
        'Laporan Tindakan Dokter'	                             =>	$base->getLang('Laporan Tindakan Dokter'),
        'Laporan BMC'			                                 => $base->getLang('Laporan BMC'),
        'Laporan Tindakan Penunjang Medis'                       => $base->getLang('Laporan Tindakan Penunjang Medis'),
        'Laporan Cancel Bill'	                                 => $base->getLang('Laporan Cancel Bill'),
	    'Laporan Cancel Payment'	                             => $base->getLang('Laporan Cancel Payment'),
        'Laporan Uncheck Bill'	                                 => $base->getLang('Laporan Uncheck Bill'),
        'Laporan Pasien UGD Yang Order Laboratorium/Radiologi'   =>	$base->getLang('Laporan Pasien UGD Yang Order Laboratorium/Radiologi'),
        'Laporan Pasien Meninggal'	                             =>	$base->getLang('Laporan Pasien Meninggal'),
        'Laporan Pasien MCU'		                             =>	$base->getLang('Laporan Pasien MCU'),
        'Grafik_Perbandingan_Kunjungan'		                     =>	$base->getLang('Grafik Perbandingan Kunjungan'),
        'Grafik_Perbandingan_Kunjungan_in'		                 =>	$base->getLang('Grafik Perbandingan Kunjungan InPatient'),
        'Grafik_Perbandingan_Kunjungan_regional'		         =>	$base->getLang('Grafik Perbandingan Kunjungan Regional'),
		
		'Rekapitulasi_Data_Kunjungan_Pasien'		         =>	$base->getLang('Rekapitulasi Data Kunjungan Pasien Baru Lama Per Poli'),
		'Grafik_Pasien_OK'										 => $base->getLang('Grafik Perbandingan Kunjungan Pasien OK'),
		'Grafik_Pasien_VK'										 => $base->getLang('Grafik Perbandingan Kunjungan Pasien VK'),
		'Grafik_Barberjohnson'									 => $base->getLang('Grafik Barber Johnson'),
        'lap_delete_resep'  									 => $base->getLang('Laporan Delete Transaksi Resep Apotik'),
        'Grafik_Pasien_Meninggal'                                => $base->getLang('Laporan Grafik Pasien Meninggal'),

//add dikdik
        'LAPORAN_RL'                                             => $base->getLang('Laporan RL'),
        'RL1.1DATADASAR'                                         => $base->getLang('RL 1.1 Data Dasar'),
        'RL1.2indikator_pelayanan'                               => $base->getLang('RL 1.2 Indikator Pelayanan'),
        'RL1.3tempat_tidur'                                      => $base->getLang('RL 1.3 Tempat Tidur'),
        
        'RL2ketenagaan'                                          => $base->getLang('RL 2 Ketenagaan'),
        
        'RL3.1rawatinap'                                         => $base->getLang('RL 3.1 Rawat Inap'),
        'RL3.2.rawatdarurat'                                     => $base->getLang('RL 3.2 Rawat Darurat'),
        'RL3.3.gigimulut'                                        => $base->getLang('RL 3.3 Gigi Mulut'),
        'RL3.4.kebidanan'                                        => $base->getLang('RL 3.4 Kebidanan'),
        'RL3.5.perinatologi'                                     => $base->getLang('RL 3.5 Perinatologi'),
        'RL3.6.pembedahan'                                       => $base->getLang('RL 3.6 Pembedahan'),
        'RL3.7.radiologi'                                        => $base->getLang('RL 3.7 Radiologi'),
        'RL3.8.laboratorium'                                     => $base->getLang('RL 3.8 Laboratorium'),
        'RL3.9.rehabmedik'                                       => $base->getLang('RL 3.9 Rehab Medik'),
        'RL3.10.pelayanankhusus'                                 => $base->getLang('RL 3.10 Pelayanan Khusus'),
        'RL3.11.kesehatanjiwa'                                   => $base->getLang('RL 3.11 Kesehatan Jiwa'),
        'RL3.12.keluargaberencana'                               => $base->getLang('RL 3.12 Keluarga Berencana'),
        'RL3.13.obat'                                            => $base->getLang('RL 3.13 Obat'),
        'RL3.14.rujukan'                                         => $base->getLang('RL 3.14 Rujukan'),
        'RL3.15.carabayar'                                       => $base->getLang('RL 3.15 Cara Bayar'),

        'RL4.A.penyakitrawatinap'                                => $base->getLang('RL 4.A Penyakit Rawat Inap'),
        'RL4.A.penyakitrawatinap-penyebabkecelakaan'             => $base->getLang('RL 4.A Penyakit Rawat Inap - Penyebab Kecelakaan'),
        'RL4.B.penyakitrawatjalan'                               => $base->getLang('RL 4.B Penyakit Rawat Jalan'),
        'RL4.B.penyakitrawatjalan-penyebabkecelakaan'            => $base->getLang('RL 4.B Penyakit Rawat Jalan - Penyebab Kecelakaan'),

        'RL5.1.pengunjung'                                       => $base->getLang('RL 5.1 Pengunjung'),
        'RL5.2.kunjunganrawatjalan'                              => $base->getLang('RL 5.2 Kunjungan Rawat Jalan'),
        'RL5.3.10besarpenyakitrawatinap'                         => $base->getLang('RL 5.3 10 Besar Penyakit Rawat Inap'),
        'RL5.4.10besarpenyakitrawatjalan'                        => $base->getLang('RL 5.4 10 Besar Penyakit Rawat Jalan'),
	'Laporan_penggunaan_kamar'                               => $base->getLang('Laporan Penggunaan Kamar'),
	'Laporan rawat jalan pernama'				 => $base->getLang('Laporan rawat jalan pernama (Fisioterapi)'),
     	'Laporan rawat inap pernama'				 => $base->getLang('Laporan rawat inap pernama (Fisioterapi)'), 
	'Laporan Hasil Imunisasi'		                 => $base->getLang('Laporan Hasil Imunisasi'),
	//erfin
	'Data_Appointment_Pasien'                                => $base->getLang('Laporan Data Appointment Pasien *'),
      ));
        $this->tpl =& $tpl;
    }/*}}}*/

  
	function sub_report_imunisasi($base)/*{{{*/
  {
  	$tpl=$base->_get_tpl('report_kunjungan_imunisasi.html');
  	$tpl->defineDynamicBlock('row');
	//$base->db->debug=true;
  	// ----------- BEGIN DATE ------------- //
				
		$thn = $this->get_var('y1',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$dp = new dateparse;
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
					
		$sql = "SELECT c.icddid,c.diagnosa_name
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-01'
								) AS bulan_1
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-02'
								) AS bulan_2
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-03'
								) AS bulan_3
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-04'
								) AS bulan_4
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-05'
								) AS bulan_5
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-06'
								) AS bulan_6
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-07'
								) AS bulan_7
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-08'
								) AS bulan_8
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-09'
								) AS bulan_9
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-10'
								) AS bulan_10
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-11'
								) AS bulan_11
					   ,(SELECT COUNT(x.icdid) FROM icd10 x, patient_icd y
								WHERE x.icdid=y.icdid AND x.icddid=c.icddid
									  AND TO_CHAR(DATE(y.create_time),'YYYY-MM')='".$thn."-12'
								) AS bulan_12
				FROM   icd_diagnosa c
				WHERE  c.is_imunisasi='t'
				ORDER BY c.icddid";
		$rs=$base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','Data Tidak Ditemukan');
		
		
		$no=1;
		while(!$rs->EOF)
		{
			$jum_jan = $rs->fields['bulan_1'];
			$jum_feb = $rs->fields['bulan_2'];
			$jum_mar = $rs->fields['bulan_3'];
			$jum_apr = $rs->fields['bulan_4'];
			$jum_mei = $rs->fields['bulan_5'];
			$jum_jun = $rs->fields['bulan_6'];
			$jum_jul = $rs->fields['bulan_7'];
			$jum_aug = $rs->fields['bulan_8'];
			$jum_sep = $rs->fields['bulan_9'];
			$jum_okt = $rs->fields['bulan_10'];
			$jum_nov = $rs->fields['bulan_11'];
			$jum_des = $rs->fields['bulan_12'];
			$jum_total=$jum_jan+$jum_feb+$jum_mar+$jum_apr+$jum_mei+$jum_jun+$jum_jul+$jum_aug+$jum_sep+$jum_okt+$jum_nov+$jum_des;
						
				
				$tpl->assignDynamic('row',array(
            			'vn'=>$no,
						'vimunisasi'=>$rs->fields['diagnosa_name'],
						'v1'=>($jum_jan>0?$jum_jan:''),
						'v2'=>($jum_feb>0?$jum_feb:''),
						'v3'=>($jum_mar>0?$jum_mar:''),
						'v4'=>($jum_apr>0?$jum_apr:''),
						'v5'=>($jum_mei>0?$jum_mei:''),
						'v6'=>($jum_jun>0?$jum_jun:''),
						'v7'=>($jum_jul>0?$jum_jul:''),
						'v8'=>($jum_aug>0?$jum_aug:''),
						'v9'=>($jum_sep>0?$jum_sep:''),
						'v10'=>($jum_okt>0?$jum_okt:''),
						'v11'=>($jum_nov>0?$jum_nov:''),
						'v12'=>($jum_des>0?$jum_des:''),
						'vtot'=>($jum_total>0?$jum_total:''),
						
						));
      				
					
					$tpl->parseConcatDynamic('row');	
			
			$jum_all_total+=$jum_total;	
			$no+=1;
			$rs->MoveNext();
		}
		
		
		// ---------- END DATE -------------- //
  
        $this->info_rs($base, $tpl);
		$tpl->assign(array(
			'jan'=>$base->getLang('Jan'),
			'feb'=>$base->getLang('feb'),
			'mar'=>$base->getLang('mar'),
			'apr'=>$base->getLang('apr'),
			'mei'=>$base->getLang('mei'),
			'jun'=>$base->getLang('jun'),
			'jul'=>$base->getLang('Jul'),
			'agust'=>$base->getLang('agust'),
			'sept'=>$base->getLang('sept'),
			'okt'=>$base->getLang('okt'),
			'nov'=>$base->getLang('Nov'),
			'des'=>$base->getLang('Des'),
			'area'=>$base->getLang('area'),
			'no.'=>$base->getLang('no.'),
			'REKAPITULASI_JUMLAH_KUNJUNGAN_POLIKLINIK_PER_WILAYAH'=>$base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getLang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Periode'=>$base->getLang('Periode'),
			'Tampil'=>$base->getLang('Tampil'),
			'Tutup'=>$base->getLang('Tutup'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'IMUNISASI'=>$base->getLang('Imunisasi'),
			'REKAPITULASI_KUNJUNGAN_IMUNISASI'=>$base->getLang('Rekapitulasi Kunjungan Imunisasi'),
			'Total'=>$base->getLang('Total'),
			'al1'=>($all_jan>0?$all_jan:''),
			'al2'=>($all_feb>0?$all_feb:''),
			'al3'=>($all_mar>0?$all_mar:''),
			'al4'=>($all_apr>0?$all_apr:''),
			'al5'=>($all_mei>0?$all_mei:''),
			'al6'=>($all_jun>0?$all_jun:''),
			'al7'=>($all_jul>0?$all_jul:''),
			'al8'=>($all_aug>0?$all_aug:''),
			'al9'=>($all_sep>0?$all_sep:''),
			'al10'=>($all_okt>0?$all_okt:''),
			'al11'=>($all_nov>0?$all_nov:''),
			'al12'=>($all_des>0?$all_des:''),
			'vltot'=>($jum_all_total>0?$jum_all_total:''),
			
			));
  	$this->tpl=$tpl;
  
  }/*}}}*/
  function sub_laporan_penyakit_terbesar($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_penyakit_terbesar.html');	
  	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	//$base->db->debug=true;
	$dept=$this->get_var('dept',-1);
	
	//print 'Dept : ' . $dept . '<br>';
	
	$d	= $this->get_var('d',1);				
	$m	= $this->get_var('m',date("m"));		
	$y	= $this->get_var('y',date("Y"));		
	$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
	$mm	= $this->get_var('mm',date("m"));
	$yy	= $this->get_var('yy',date("Y"));
		
		
	$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
	if($dd != $check_range)
	{
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
	}
	
	$start = $y."-".$m."-".$d;
	$end = $yy."-".$mm."-".$dd;
  	
	$sql="SELECT name_short,did FROM department ORDER BY name_short";
	$rs=$base->dbquery($sql);
	$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox"');
	
	$tpl->assign(array(
		'D'			=> $dp->get_combo_option_date($date1[0]),
		'M'			=> $dp->get_combo_option_month_long($m),
		'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DD'		=> $dp->get_combo_option_date($dd),
		'MM'		=> $dp->get_combo_option_month_long($mm),
		'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		'VJML'		=> $this->format_money($base,$total_all),
		'VDEPT'		=> $dept2,
		));
	
	$sq="SELECT C.icdid,A.icddid,B.diagnosa_name FROM icd10_dept A INNER JOIN icd_diagnosa B ON A.icddid=B.icddid
         INNER JOIN icd10 C ON B.icddid=C.icddid INNER JOIN patient_icd D ON D.icdid=C.icdid WHERE date(D.create_time) 
		 BETWEEN '".$start."' AND '".$end."' AND A.did='$dept' GROUP BY C.icdid,A.icddid,B.diagnosa_name";
	$rq=$base->dbquery($sq);
	
	if($rq->EOF)
		$tpl->assign('row','Data Tidak Ditemukan');
	
	$no=1;
	$all_jum=0;
	
	while(!$rq->EOF)
	{
		$icdid=$rq->fields['icdid'];
		$sb="SELECT count(A.paid) FROM patient_icd A WHERE A.icdid='$icdid'";
		$jml=$base->dbGetOne($sb);
		
		$all_jum+=$jml;
		
		$tpl->assignDynamic('row',array(
			'VNO'  		=>$no,
			'VDIAGNOSA' =>$rq->fields['diagnosa_name'],
			'VJUMLAH'  	=>$jml,
			   	));
						  
      	$tpl->parseConcatDynamic('row');
		
		$no+=1;
		$rq->MoveNext();
	}
	
	
	
		$tpl->assign(array(
			'Laporan Penyakit Terbesar'=>$base->getLang('Laporan Penyakit Terbesar'),
			'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
			'Diagnosa'=>$base->getLang('Diagnosa'),
			'Tipe_Kunjungan'=>$base->getLang('Tipe Kunjungan'),
			'Tampil'=>$base->getLang('Tampil'),
			'Tutup'=>$base->getLang('Tutup'),
			'Departement'=>$base->getlang('departement'),
			'Jumlah'=>$base->getLang('jumlah'),
			'Total'=>$base->getLang('Total'),
			'Vtotal'=>$all_jum,
				));
  
  	$this->tpl=$tpl;
  }/*}}}*/

  function sub_lap_tipe_kunjungan($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_tipe_kunjungan.html');	
  	$tpl->defineDynamicBlock('row');
  
  	$vtipe=$this->get_var('trtype',3);
	$visit_tipe=$this->get_var('VISIT',0);
  	$dp = new dateparse;
		
	
	/*$d	= $this->get_var('d',1);				
	$m	= $this->get_var('m',date("m"));		
	$y	= $this->get_var('y',date("Y"));		
	$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
	$mm	= $this->get_var('mm',date("m"));
	$yy	= $this->get_var('yy',date("Y"));
		
		
	$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
	if($dd != $check_range)
	{
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
	}
	
	$start = $y."-".$m."-".$d;
	$end = $yy."-".$mm."-".$dd;
  	*/
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
    ));	
	
		$sel="";
		if($vtipe!=0)
		{
			if($vtipe==1)
				$sel.=" AND A.is_inpatient='t'";
			else
				$sel.=" AND A.is_inpatient='f'";	
		}
		
		if($vtipe!=0)
		{
			if($vtipe==1)
				$sel2.=" AND B.is_inpatient='t'";
			else
				$sel2.=" AND B.is_inpatient='f'";	
		}
  				
				
		$sqh="SELECT A.pid FROM regpatient A WHERE true $sel GROUP BY A.pid";
		$rh=$base->dbquery($sqh);
		
		$MAX=0;
		while(!$rh->EOF)
		{
			$pid_2=$rh->fields['pid'];
			
			$count_sql="SELECT count(A.regpid) FROM regpatient A WHERE A.pid='$pid_2' $sel";
			$jum_count=$base->dbGetOne($count_sql);
					
			if($MAX<=$jum_count)
				$MAX=$jum_count;
			
			
			$rh->MoveNext();		
		}
		
		$jml=$MAX;
		
		/*if($vtipe==0)
		{
			$option.="<option value=0 ></option>";		
		}	*/
		$option		  .="<option value=0 ></option>";
		if($jml!=0)
		{
			$a=1;
			while($a<=$jml)
			{
				if($this->get_var('VISIT')==$a)
					$select="SELECTED";
				else
					$select="";
				
				
				if($vtipe==1)	{
					$tipekunjungan = '';
					$option  	  .="<option value=$a $select>IP $a</option>";			
				}elseif ($vtipe==2) {
					$tipekunjungan = '';
					$option		  .="<option value=$a $select>OP $a</option>";
				}else {
					$tipekunjungan = 'none';
				}
					
				$a+=1;
			}
		
			$tpl->assign('VISIT',$option);
			$tpl->assign('TIPEKUNJUNGAN',$tipekunjungan);
		}
			
		
	$sql="SELECT '".$base->getLang('Rawat Inap')."' AS VT ,1 AS trtype UNION
		  SELECT '".$base->getLang('Rawat Jalan')."' AS VT,2 AS trtype ORDER BY trtype";
		  
  	$rst = $base->dbquery($sql);
    	$vtipe2 = $rst->getMenu2('trtype',$vtipe,true,0,true,'class="textbox" onChange="window.location.replace(\'?mod=lap_tipe_kunjungan&trtype=\'+this.value+\'\');"');
  
  	  
  	$tpl->assign(array(
		'D'			=> $dp->get_combo_option_date($date1[0]),
		'M'			=> $dp->get_combo_option_month_long($m),
		'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
		'DD'		=> $dp->get_combo_option_date($dd),
		'MM'		=> $dp->get_combo_option_month_long($mm),
		'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		'VJML'		=> $this->format_money($base,$total_all),
		'VTIPE'		=> $vtipe2,
		));
  if($visit_tipe==0){
    $addsqlc = "";
  }else{
    $addsqlc = "and count='$visit_tipe'";
  }
  	 	
		$sn="SELECT B.pid,B.is_inpatient,A.regpid,A.doctor_id,A.current_dept_nr,A.nama_bebas,A.no_reg
       		 FROM view_count_patient B INNER JOIN regpatient A ON A.pid=B.pid 
			 WHERE date(A.reg_date) BETWEEN date('".$start."') AND date('".$end."') $sel2 $sel $addsqlc ORDER BY B.pid";
	    //echo "<pre>$sn</pre>";
		$rn=$base->dbquery($sn);
		
		//echo $sn;
		if($rn->EOF)
			$tpl->assign('row','<tr><td colspan=13>Data Tidak Ditemukan</td></tr>');
		
		$no=1;
		
		$pid_satu="";		
		$temp_no=0;
		while(!$rn->EOF)
		{
			$pid_cek2=$rn->fields['pid'];
				
			// ======================== BEGIN CEK PASIEN DI LUAR TANGGAL BATASAN ======================= //
/*				
				$sq_c="SELECT A.regpid FROM regpatient A WHERE A.pid='$pid_cek2' AND (A.reg_date<'".$start."'
       or A.reg_date>'".$end."')";
				$hasil_pid=$base->dbGetOne($sq_c);
				
				if($hasil_pid!='')
				{
					if($pid_satu!=$pid_cek2)
					{
						if($no==1)
							$tpl->assign('row','Data Tidak Ditemukan');
													
						$pid_satu==$pid_cek2;
						$rn->MoveNext();
						continue;
					}
					else
					{
						if($rn->Movelast())
							$tpl->assign('row','Data Tidak Ditemukan');
							
						$rn->MoveNext();
						continue;
					}		
				}
								
				// ======================== END CEK PASIEN DI LUAR TANGGAL BATASAN ======================== //	
*/				
						
				// ---------------- BEGIN CEK NAMA DOKTER ------------- //
		
					$doc_id=$rn->fields['doctor_id'];
				
					if($doc_id!='')
					{
						$sql2="SELECT A.nama FROM list_dokter A WHERE A.pid='$doc_id'";
						$nama=$base->dbGetOne($sql2);
					}
					else
						$nama='-';
			
				// ---------------- END CEK NAMA DOKTER ------------- //	
			
			
			
			
				// ---------------- BEGIN CEK DEPARTMENT ------------- //
			
					$dept=$rn->fields['current_dept_nr'];
				
					if(dept!='')
					{
						$sq_2="SELECT A.name_formal FROM department A WHERE A.did='$dept'";
						$nama_dept=$base->dbGetOne($sq_2);
					}
					else
						$nama_dept='';
		
				// ---------------- END CEK DEPARTEMENT -------------- //	
			
			
			
			
			
				// ---------------- BEGIN NAMA --------------- //
				
					$pid_=$rn->fields['pid'];
					if ($pid_ != 0){
						$sq_nama="SELECT (CASE WHEN A.pid = 0 THEN b.nama_bebas ELSE A.name_real END) AS name_real 
								  FROM person A,regpatient b WHERE A.pid = b.pid AND A.pid='$pid_'";
						$nama_pasien=$base->dbGetOne($sq_nama);
						
					} else {
						$nama_pasien = $rn->fields['nama_bebas'];
						
					}
					//echo "$sq_nama";
				
				
				// ---------------- END NAMA ---------------- //	
				
				// ---------------- BEGIN KUNJUNGAN --------- //
					
					$upid =$rn->fields['pid'];
					if ($upid != 0){
						if ($vtipe==1){
							$ipp = $base->dbgetone("SELECT (SELECT MAX(a_counter)  AS a_max FROM regpatient WHERE pid=".$upid.")");
							$ip = ($ipp!='')?'IP'.$ipp:'-';
							$op = '-';
						}else if ($vtipe==2){
							$opp = $base->dbgetone("(SELECT MAX(v_counter) AS v_max FROM regpatient WHERE pid=".$upid.")");
							$op = ($opp!='')?'OP'.$opp:'-';
							$ip = '-';
						}else {
							$sql = "SELECT (SELECT MAX(a_counter) FROM regpatient WHERE pid=".$upid.") AS a_max
							,(SELECT MAX(v_counter) FROM regpatient WHERE pid=".$upid.") AS v_max";
							$rs  = $base->dbQuery($sql);
							$a   = $rs->fields['a_max'];
							$v   = $rs->fields['v_max'];
							$ip = ($a!='')?'IP'.$a:'-';
							$op = ($v!='')?'OP'.$v:'-';
						}
					} else {
						$ip = '-';
						$op = '-';
					}
					
				// ---------------- END KUNJUNGAN ----------- //			
				
				
				$tpl->assignDynamic('row',array(
						 'VNO'  		=>$no,
						 'Vnoreg'   	=>$this->get_admit_key($rn->fields['no_reg']),
						 'Vnorm'  		=>$this->get_medical_record_id($rn->fields['pid']),
						 'Vnama'  		=>$nama_pasien,
						 'Vnama_dok'    =>$nama,
						 'Vunit_pel' 	=>$nama_dept,
						 'VkunjunganIP' =>$ip,
						 'VkunjunganOP' =>$op,
                 ));
						  
      				$tpl->parseConcatDynamic('row');
			
			
			$no+=1;
			$rn->MoveNext();
		}
	
  
  	$tpl->assign(array(
		'Laporan Tipe Kunjungan'=>$base->getLang('Laporan Tipe Kunjungan'),
		'Periode_Tanggal'		=>$base->getlang('Periode Tanggal'),
		'Tipe_Kunjungan'		=>$base->getLang('Tipe Kunjungan'),
		'Tampil'				=>$base->getLang('Tampil'),
		'Tutup'					=>$base->getLang('Tutup'),
		'No Reg'				=>$base->getlang('no registrasi'),
		'No.Rekam'				=>$base->getLang('No.Rekam Medis'),
		'Nama_Pasien'			=>$base->getLang('nama pasien'),
		'Nama_Dokter'			=>$base->getLang('nama dokter'),
		'Unit_Pelayanan'		=>$base->getLang('Unit_Pelayanan'),
		'kunjungan'				=>$base->getLang('Kunjungan'),
		'IP'					=>$base->getLang('Rawat Inap'),
		'OP'					=>$base->getLang('Rawat Jalan'),
		));
  
  	$this->tpl = $tpl;
	
  }/*}}}*/



  function sub_link_summary_cash_register($base)
	{
		$tpl = $base->_get_tpl('one_var.html');
		$one = '<script language="javascript">
							popFullScreen(\'?mod=kasir_list_transaksi_print&cmd=summary_cash_register&m='.date('m').'&y='.date('Y').'&' . MYSID .'\');
						</script>';
		$tpl->assign('ONE', $one);
		$this->tpl = $tpl;
	}

function _cek_financial_class($base,$finclass='')/*{{{*/
  {
	switch ($finclass)
	{
		case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
		case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
		case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
		case ''  : $jaminan=''.$base->getLang('-').''; break;
	}
	return $jaminan;
  }

  //=====Sensus Harian Pasien Rawat Inap Antara per-Hari Jam 00:00 s/d 24:00===
  function sub_sensus_rawatinap($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;//echo "icep";
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=sensus_harian_pasien_rawat_inap_excel.xls');
		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap.html');
	}
	
	$tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5'));
	$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
	$dt = new dateparse;
	$hcid=$this->get_var('hcid');
	$hnsid=$this->get_var('hnsid',1);
	$wing=$this->get_var('wing');
	
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$tpl->assign(array(
	'tgl1' => $start,
    ));
    $tgl_key = $start;                    
   
   	//utk nurse station
    $sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
	'VNURSE_STATION'  => $rs->getMenu2('hnsid',$hnsid,false,false,0,'class=textbox"')
	));
    //utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
		'CLASS'  => $rs->getMenu2('hcid',$hcid,true,false,0,'class=textbox"')
		));
	
	//utk wing
    $sql = "SELECT UPPER(room_location),UPPER(room_location) FROM hotel_room WHERE is_del='f' AND LOWER(room_location)<>'rwi campuran' GROUP BY UPPER(room_location) ORDER BY UPPER(room_location)";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
			'CBWING'  => $rs->getMenu2('wing',$wing,true,false,0,'class=textbox"')
		));
	
    //utk row1 ,Pasien_Masuk_rawat_Dari_TPP_Rawat_INAP
    $sql = "SELECT a.pid, e.is_discharged, e.regpid, e.current_bed_nr, e.financial_class_nr,
				   (myconcats(a.name_real,a.name_marga))as name,
					get_doctor_name(e.doctor_id) as doctor, e.referrer_notes 
			FROM person a,regpatient e 
			WHERE a.pid=e.pid AND date(e.reg_date) = date('$tgl_key') AND e.is_inpatient='t' ";
    $rs = $base->dbquery($sql);
    //if($_SESSION['userdata']->pid=='1') echo "<pre>".$sql."</pre>";
    if ($rs->EOF){
		$tpl->assign('row1',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no1 = 0;
		while (!$rs->EOF)
		{
			$regpid = $rs->fields['regpid'];
			$discharged = $rs->fields['is_discharged'];
			$curr = $rs->fields['current_bed_nr'];
			$jaminan = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			//ambil ruangan pertama yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT 	a.hbid,b.hrid,c.hcid,b.room_prefix||' '||COALESCE(b.room_nr,'-')||'/'||c.class_name AS rc 
                    ,date(z.start_date) as tgl_msk1
					FROM patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c, hotel_nurse_station d 
			        WHERE z.regpid=$regpid AND z.hbid=a.hbid 
					  AND a.hrid=b.hrid AND b.hcid=c.hcid 
					  AND b.hnsid=d.hnsid AND b.hnsid='".$hnsid."'
                      --cek icep tambah filter tgl start_date
                      --AND date(z.start_date) = date('$tgl_key')
						";
                        
			if($hcid) $sql .= " AND c.hcid = $hcid";
			if($wing) $sql .= " AND UPPER(trim(b.room_location)) = UPPER(trim('".$wing."'))";
			$sql .= " ORDER BY z.pbuid";
            //echo $rs->fields['tgl_msk1'];
            //if($_SESSION['userdata']->pid=='1') echo "<pre>".$sql."</pre>";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF)
			{
				$no1++;
				$tpl->assignDynamic('row1',array(
				'VNO1'  		=> $no1,
				'VNMPASIEN1'    => $rs->fields['name'],
				'VRM1'  		=> $this->get_medical_record_id($rs->fields['pid']),
				'VRC1'  		=> $rs_cek->fields['rc'],
				'VJAMINAN1'   	=> $base->getLang($jaminan),
				'VDOK1' 		=> $rs->fields['doctor'],
				'VDIAG1'  		=> $rs->fields['referrer_notes'],
                'VTGL_MSK1'     => $dt->dbtstamp2string($rs_cek->fields['tgl_msk1']),
				));
				$tpl->parseConcatDynamic('row1');
			}else{
				//cek nurse roomnya
				$sql = "SELECT 	a.hbid, b.hrid, c.hcid, b.room_prefix||' '||COALESCE(b.room_nr,'-')||'/'||c.class_name AS rc 
					    FROM regpatient z, hotel_bed a, hotel_room b, hotel_class c, hotel_nurse_station d 
			            WHERE z.regpid=$regpid AND z.current_bed_nr=a.hbid 
					      AND a.hrid=b.hrid AND b.hcid=c.hcid 
					      AND b.hnsid=d.hnsid AND b.hnsid='".$hnsid."'";
				if($hcid) $sql .= " AND c.hcid = $hcid";
				if($wing) $sql .= " AND UPPER(trim(b.room_location)) = UPPER(trim('".$wing."'))";			
				$rs_cek = $base->dbquery($sql);
				if (!$rs_cek->EOF)
				{	
					$no1++;
					$tpl->assignDynamic('row1',array(
					'VNO1'  		=> $no1,
					'VNMPASIEN1'    => $rs->fields['name'],
					'VRM1'  		=> $this->get_medical_record_id($rs->fields['pid']),
					'VRC1'  		=> $rs_cek->fields['rc'],
					'VJAMINAN1'   	=> $base->getLang($jaminan),
					'VDOK1' 		=> $rs->fields['doctor'],
					'VDIAG1'  		=> $rs->fields['referrer_notes'],
                    'VTGL_MSK1'     => '', //tgl pasien masuk kamar hanay di lihat dari tgl start_date
					));
					$tpl->parseConcatDynamic('row1');
				}
			}
			$rs->MoveNext();
		}
	}	
    if ($no1==0)
    {
		$tpl->assign('row1',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	
	
     //utk row2, Pasien_Keluar_Rawat
     $sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.current_bed_nr, 
		 			(myconcats(a.name_real,a.name_marga))as name, 
					get_doctor_name(e.doctor_id) as doctor,
					e.referrer_notes, e.reg_date , e.discharge_date, e.regpid  
			 FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e  
			 WHERE  a.pid=e.pid AND 
					e.current_bed_nr=b.hbid AND 
					b.hrid=c.hrid AND
					c.hcid=d.hcid AND
					c.hnsid='".$hnsid."' AND
					e.is_discharged='t' AND
					date(e.discharge_date) = date('$tgl_key') AND
					e.reg_status<>'dead' AND
					e.is_inpatient='t' ";
			if($hcid) $sql .= " AND d.hcid = $hcid";
			if($wing) $sql .= " AND UPPER(trim(c.room_location)) = UPPER(trim('".$wing."'))";
			
	$rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row2',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
	}else{
		$no2=0;
		while (!$rs->EOF)
		{
		    //ambil ruangan terakhir yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT z.start_date, z.exit_date
					FROM patient_bed_usage z 
			        WHERE z.regpid = ".$rs->fields['regpid']." 
					  AND z.hbid = ".$rs->fields['current_bed_nr']." 
			        ORDER BY z.pbuid DESC";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF){
				$awal_date  = $rs_cek->fields['start_date'];
				$akhir_date = $rs_cek->fields['exit_date'];
			}else{
				$awal_date  = $rs->fields['reg_date'];
				$akhir_date = $rs->fields['discharge_date'];
			}
			$lm_rawat = $this->_lama_rawat_hari($awal_date,$akhir_date);
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no2++;
			$tpl->assignDynamic('row2',array(
			'VNO2'		  => $no2,
			'VNMPASIEN2'  => $rs->fields['name'],
			'VRM2'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC2'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN2'   => $base->getLang($jaminan),
			'VDOK2' 	  => $rs->fields['doctor'],
			'VDIAG2' 	  => $rs->fields['referrer_notes'],
			'VTGL_MSK2'   => $dt->dbtstamp2string($awal_date),
			'VLM_RAWAT2'  => $lm_rawat //$lm_rawat.' Jam'
			));
			$tpl->parseConcatDynamic('row2');
			$rs->MoveNext();
		}
	}	  
	
	//utk row3,Pasien_Pindahan_Dari_Instansi/Ruangan_Lain
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.regpid, d.class_name,
				   (myconcats(a.name_real,a.name_marga))as name, 
				   get_doctor_name(e.doctor_id) as doctor,
				   e.referrer_notes, f.start_date, f.exit_date,
				   (SELECT COALESCE(cx.room_prefix,'')||' '||COALESCE(cx.room_nr,'')||'/'||COALESCE(dx.class_name,'') 
				    FROM patient_bed_usage fx, hotel_bed bx, hotel_room cx, hotel_class dx 
					WHERE fx.hbid = bx.hbid 
					  AND bx.hrid = cx.hrid 
					  AND cx.hcid = dx.hcid
					  AND fx.pbuid = f.pbuid) as dari_rc 
		    FROM patient_bed_usage f, regpatient e, person a, hotel_bed b,hotel_room c, hotel_class d  
		    WHERE f.regpid = e.regpid 
		 	  AND e.pid    = a.pid 
			  AND f.hbid_to::integer = b.hbid 
			  AND b.hrid   = c.hrid 
			  AND c.hnsid  = '".$hnsid."' 
			  AND c.hcid   = d.hcid 
			  AND DATE(f.exit_date) = date('".$tgl_key."')";
		if($hcid) $sql .= " AND d.hcid = $hcid";
		if($wing) $sql .= " AND UPPER(trim(c.room_location)) = UPPER(trim('".$wing."'))";
		$sql .= " ORDER BY f.exit_date";
			
    $rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row3',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no3=0;
		while (!$rs->EOF)
		{
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no3++;
			$tpl->assignDynamic('row3',array(
			'VNO3'		  => $no3,
			'VNMPASIEN3'  => $rs->fields['name'],
			'VRM3'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC3'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN3'   => $base->getLang($jaminan),
			'VDOK3' 	  => $rs->fields['doctor'],
			'VDIAG3' 	  => $rs->fields['referrer_notes'],
			'VDARI3'   	  => $rs->fields['dari_rc'],
			'VTGL_MASUK'  => $dt->dbtstamp2string($rs->fields['exit_date']),	
			));
			$tpl->parseConcatDynamic('row3');
			$rs->MoveNext();
		}      
	}
    if ($no3==0)
    {
		$tpl->assign('row3',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	  
	
	//utk row4, Pasien_Pindahkan_ke_instalasi/ruangan_lain
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.regpid, d.class_name,
				   (myconcats(a.name_real,a.name_marga))as name, 
				   get_doctor_name(e.doctor_id) as doctor,
				   e.referrer_notes, f.start_date, f.exit_date,
				   (SELECT COALESCE(cx.room_prefix,'')||' '||COALESCE(cx.room_nr,'')||'/'||COALESCE(dx.class_name,'') 
				    FROM patient_bed_usage fx, hotel_bed bx, hotel_room cx, hotel_class dx 
					WHERE fx.hbid_to::integer = bx.hbid 
					  AND bx.hrid = cx.hrid 
					  AND cx.hcid = dx.hcid
					  AND fx.pbuid = f.pbuid) as to_rc 
		    FROM patient_bed_usage f, regpatient e, person a, hotel_bed b,hotel_room c, hotel_class d  
		    WHERE f.regpid = e.regpid 
		 	  AND e.pid    = a.pid 
			  AND f.hbid   = b.hbid 
			  AND b.hrid   = c.hrid 
			  AND c.hnsid  = '".$hnsid."' 
			  AND c.hcid   = d.hcid 
			  AND DATE(f.exit_date) = date('".$tgl_key."') 
			  AND f.hbid_to is not null";
	if($hcid) $sql .= " AND d.hcid = $hcid";
	if($wing) $sql .= " AND UPPER(trim(c.room_location)) = UPPER(trim('".$wing."'))";
	$sql .= " ORDER BY f.exit_date";
	
    $rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row4',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no4=0;
		while (!$rs->EOF)
		{
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no4++;
			$tpl->assignDynamic('row4',array(
			'VNO4'		  => $no4,
			'VNMPASIEN4'  => $rs->fields['name'],
			'VRM4'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC4'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN4'   => $base->getLang($jaminan),
			'VDOK4' 	  => $rs->fields['doctor'],
			'VDIAG4' 	  => $rs->fields['referrer_notes'],
			'VKE4'   	  => $rs->fields['to_rc'],
			'VTGL_KELUAR' => $dt->dbtstamp2string($rs->fields['exit_date']),	
			));
			$tpl->parseConcatDynamic('row4');
			$rs->MoveNext();
		}      
	}
    if ($no4==0)
    {
		$tpl->assign('row4',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	
	//untuk row5, Pasien_Meninggal
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.current_bed_nr, 
		 			(myconcats(a.name_real,a.name_marga))as name, 
					get_doctor_name(e.doctor_id) as doctor,
					e.referrer_notes, e.reg_date , e.discharge_date, e.regpid  
			 FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e  
			 WHERE  a.pid=e.pid AND 
					e.current_bed_nr=b.hbid AND 
					b.hrid=c.hrid AND
					c.hcid=d.hcid AND
					c.hnsid='".$hnsid."' AND
					e.is_discharged='t' AND
					date(e.discharge_date) = date('$tgl_key') AND
					e.reg_status='dead' AND
					e.is_inpatient='t'";
	if($hcid) $sql .= " AND d.hcid = $hcid";
	if($wing) $sql .= " AND UPPER(trim(c.room_location)) = UPPER(trim('".$wing."'))";
	
	$rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row5',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
	}else{
        $no5=0;
        while (!$rs->EOF)
        {
			//ambil ruangan terakhir yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT z.start_date, z.exit_date
					FROM patient_bed_usage z 
			        WHERE z.regpid = ".$rs->fields['regpid']." 
					  AND z.hbid = ".$rs->fields['current_bed_nr']." 
			        ORDER BY z.pbuid DESC";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF){
				$awal_date  = $rs_cek->fields['start_date'];
				$akhir_date = $rs_cek->fields['exit_date'];
			}else{
				$awal_date  = $rs->fields['reg_date'];
				$akhir_date = $rs->fields['discharge_date'];
			}
			$lm_rawat = $this->_lama_rawat($awal_date,$akhir_date);
			$lm_rawat1 = $lm_rawat2 = "";
            if($lm_rawat>=48){
				$lm_rawat2 = $lm_rawat;
			}else{
				$lm_rawat1 = $lm_rawat;
			}
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no5++;
			$tpl->assignDynamic('row5',array(
			'VNO5'		  => $no5,
			'VNMPASIEN5'  => $rs->fields['name'],
			'VRM5'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VJAMINAN5'   => $base->getLang($jaminan),
			'VDOK5' 	  => $rs->fields['doctor'],
			'VDIAG5' 	  => $rs->fields['referrer_notes'],
			'VTGL_MSK5'   => $dt->dbtstamp2string($awal_date),
			'VLM_RAWAT_A5'  =>  $lm_rawat1,
			'VLM_RAWAT_B5'  =>  $lm_rawat2,
			));
			$tpl->parseConcatDynamic('row5');
			$rs->MoveNext();
		}
	} 
	
	//untuk total dan kapasitas
    //---kapasitas
	$sql = "SELECT count(c.hbid) 
			FROM hotel_class a, hotel_room b, hotel_bed c 
			WHERE a.hcid = b.hcid
			  AND b.hrid = c.hrid 
			  AND b.hnsid='".$hnsid."'
			  AND c.is_del is not TRUE
			  AND b.is_del is not TRUE
			  AND a.is_delete is not TRUE
			  AND a.is_temp_closed is not TRUE
			  AND b.is_temporary_closed is not TRUE
			  AND c.is_temporary_closed is not TRUE";
	if($hcid) $sql .= " AND a.hcid = $hcid";
	if($wing) $sql .= " AND UPPER(trim(b.room_location)) = UPPER(trim('".$wing."'))";
	$kapasitas = $base->dbgetone($sql);
	//---tersedia
	$sql = "SELECT count(c.hbid) 
			FROM hotel_class a, hotel_room b, hotel_bed c  
				 INNER JOIN (
				  SELECT g.current_bed_nr
				  FROM person f,regpatient g 
				  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  
				  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
				 ) d ON d.current_bed_nr = c.hbid AND c.is_booked='t' 
			WHERE a.hcid = b.hcid
			  AND b.hrid = c.hrid 
			  AND b.hnsid='".$hnsid."'
			  AND c.is_del is not TRUE
			  AND b.is_del is not TRUE
			  AND a.is_delete is not TRUE
			  AND a.is_temp_closed is not TRUE
			  AND b.is_temporary_closed is not TRUE
			  AND c.is_temporary_closed is not TRUE";
	if($hcid) $sql .= " AND a.hcid = $hcid";
	if($wing) $sql .= " AND UPPER(trim(b.room_location)) = UPPER(trim('".$wing."'))";			
	$tersedia = $base->dbgetone($sql);
    
	$tpl->assign(array(
	'Total'			=> $base->getlang('Total'),
	'VPASIEN_MASUK'	=> @intval($no1),
	'VPASIEN_KELUAR'	=> @intval($no2),
	'VTRANSFER_MASUK'	=> @intval($no3),
	'VTRANSFER_KELUAR'	=> @intval($no4),
	'VMENINGGAL'		=> @intval($no5),
	'VKAPASITAS'		=> @intval($kapasitas),
	'VTERSEDIA'			=> @intval($tersedia),
	));	
	
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");	 
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vtgl = date('d');
	$vbln = date('m');
	$vthb = date('Y');
	
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=sensus_harian_rawat_inap&tgl1='.$this->get_var('tgl1').'&hnsid='.$this->get_var('hnsid').'&hcid='.$hcid.'&wing='.$wing.'&submit=Tampil&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'VCITY'		=> $vcompanycity,
	'COMPANY'		=> $vcompanyname,
	'PASIEN'		=>$base->getlang('Pasien'),
	'TRANSFER'		=>$base->getlang('Transfer'),
	'VTGL'		=> $vtgl,
	'VBLN'		=> $vbln,
	'VTAHUN'		=> $vthb,
	
	'PASIEN_MASUK'		=>$base->getlang('Masuk'),
	'PASIEN_KELUAR'		=>$base->getlang('Keluar'),
	'TRANSFER_MASUK'	=>$base->getlang('Masuk'),
	'TRANSFER_KELUAR'	=>$base->getlang('Keluar'),
	'MENINGGAL'			=>$base->getlang('Meninggal'),
	'KAPASITAS'			=>$base->getlang('Kapasitas '),
	'TERSEDIA'			=>$base->getlang('Tersedia'),
	
	'Total_dan_kapasitas' =>$base->getlang('Total dan Kapasitas'),
	'Tanggal'			=>$base->getlang('Tanggal'),
	'Lantai'			=>$base->getlang('Floor'),
	'Instalasi/Ruangan'	=>$base->getlang('Instalasi/Ruangan'),
	'SENSUS_HARIAN_PASIEN'=>$base->getlang('Sensus Harian Pasien')." of ",
	'RAWAT_INAP'		=>$base->getlang('RAWAT INAP'),
	'JUMLAH'			=>$base->getlang('JUMLAH'),
	'PAGI'				=>$base->getlang('PAGI'),
	'SORE'				=>$base->getlang('SORE'),
	'MALAM'				=>$base->getlang('MALAM'),
	'Pasien_Masuk_rawat_Dari_TPP_Rawat_INAP'=>$base->getlang('Pasien Masuk Rawat Dari TPP Rawat INAP'),
	'Pasien_Keluar_Rawat'=>$base->getlang('Pasien Keluar Rawat'),
	'Pasien_Pindahan_Dari_Instansi/Ruangan_Lain'=>$base->getlang('Pasien Pindahan Dari Instansi/ Ruangan Lain'),
	'Pasien_Pindahkan_ke_instalasi/ruangan_lain'=>$base->getlang('Pasien Pindahkan Ke Instalasi/ Ruangan lain'),
	'Rekapitulasi'		=>$base->getlang('Rekapitulasi'),
	'Pasien_Meninggal'	=>$base->getlang('Pasien Meninggal'),
	'DARI'	=> $base->getLang('DARI RUANGAN'),
	'KE'	=> $base->getLang('KE RUANGAN'),
	'No_Urut'			=>$base->getlang('No'),
	'NAMA_PASIEN'		=>$base->getlang('NAMA PASIEN'),
	'NOMOR'				=>$base->getlang('NOMOR'),
	'JAMINAN'			=>$base->getlang('JAMINAN'),
	'DOKTER'			=>$base->getlang('DOKTER'),
	'DIAGNOSIS'			=>$base->getlang('DIAGNOSIS'),
	'Nama_Pasien'		=>$base->getlang('Nama Pasien'),
	'Nomor'				=>$base->getlang('Nomor'),
	'TGL_MSK_RUANGAN'	=>$base->getlang('Tanggal MASUK Kamar'),
	'LAMA_RWT'			=>$base->getlang('LAMA RAWAT'),
	'Ke'				=>$base->getlang('Ke'),
	'TGL_MSK_RUANG'		=>$base->getlang('Tanggal MASUK'),
	'Jaminan'			=>$base->getlang('Jaminan'),
	'LAMA_RAWAT'		=>$base->getlang('LAMA RAWAT'),
	'Jam'				=>$base->getlang('Jam '),
	'TGL_MASUK'		=>$base->getlang('Tgl Masuk Ruang'),
	'TGL_KELUAR'		=>$base->getlang('Tgl Keluar Ruang'),
	'JUMLAH_Pasien_Hari_Sebelumnya'=>$base->getlang('JUMLAH Pasien Hari Sebelumnya'),
	'JUMLAH_Pasien_Masuk_Perawatan'=>$base->getlang('JUMLAH Pasien Masuk Perawatan'),
	'JUMLAH_Pasien_Pindahan_Dari_UPF_Lain(Ruangan Lain)'=>$base->getlang('JUMLAH Pasien Pindahan Dari UPF Lain(Ruangan Lain)'),	
	'JUMLAH_Pasien'		=>$base->getlang('JUMLAH Pasien'),
	'JUMLAH_Pasien_Keluar_Hidup'=>$base->getlang('JUMLAH Pasien Keluar Hidup'),	
	'JUMLAH_Pasien_Dipindahkan_Ke_UPF_Lain(Ruangan)'=>$base->getlang('JUMLAH Pasien Dipindahkan Ke UPF Lain(Ruangan)'),
	'JUMLAH_Pasien_Meninggal'=>$base->getlang('JUMLAH Pasien Meninggal'),
	'JUMLAH_SISA_PASIEN_JAM'=>$base->getlang('JUMLAH SISA PASIEN JAM'),
	'TEMPAT_TIDUR'		=>$base->getlang('TEMPAT TIDUR'),
	'Kapasitas'			=>$base->getlang('Kapasitas'),
	'Tersedia'			=>$base->getlang('Tersedia'),
	'MENGETAHUI'		=>$base->getlang('MENGETAHUI'),
	'Ka.Ruangan/Instalasi'=>$base->getlang('Ka.Ruangan/Instalasi'),
	'PARAF&amp;NAMA'	=>$base->getlang('PARAF & NAMA'),
	'Yang_Membuat'		=>$base->getlang('Yang Membuat'),
	'KMR/KLS'			=> $base->getlang('KMR/KLS'),
	'Kelas'				=> $base->getlang('Kelas'),
	'Wing'				=> $base->getlang('Wing'),
		
	'VLANTAI'			=> ($hnsid) ? $base->dbGetOne("SELECT nurse_station_name FROM hotel_nurse_station WHERE hnsid = $hnsid") : "",
	'VKELAS'			=> ($hcid) ? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid") : "",
	'VWING'				=> $wing,
	));	 
	$this->tpl = $tpl;
  }/*}}}*/
  			
  //=====Sensus Harian Pasien Rawat Inap Antara per-Hari Jam 00:00 s/d 24:00===
  function sub_sensus_rawatinap_27_Jan_2011($base)/*{{{*/
  {
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=sensus_harian_pasien_rawat_inap_excel.xls');
		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap.html');
	}
	
	$tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5'));
	$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
	$dt = new dateparse;
	$hcid=$this->get_var('hcid');
	$hnsid=$this->get_var('hnsid',1);

	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$tpl->assign(array(
	'tgl1' => $start,
    ));
    $tgl_key = $start;                    
   
   	//utk nurse station
    $sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
	'VNURSE_STATION'  => $rs->getMenu2('hnsid',$hnsid,false,false,0,'class=textbox"')
	));
    //utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
	'CLASS'  => $rs->getMenu2('hcid',$hcid,true,false,0,'class=textbox"')
	));
	
    //utk row1
    $sql = "SELECT a.pid, e.is_discharged, e.regpid, e.current_bed_nr, e.financial_class_nr,
				   (myconcats(a.name_real,a.name_marga))as name,
					get_doctor_name(e.doctor_id) as doctor, e.referrer_notes 
			FROM person a,regpatient e 
			WHERE a.pid=e.pid AND date(e.reg_date) = date('$tgl_key') AND e.is_inpatient='t' ";
    $rs = $base->dbquery($sql);
    if ($rs->EOF){
		$tpl->assign('row1',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no1 = 0;
		while (!$rs->EOF)
		{
			$regpid = $rs->fields['regpid'];
			$discharged = $rs->fields['is_discharged'];
			$curr = $rs->fields['current_bed_nr'];
			$jaminan = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			//ambil ruangan pertama yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT 	a.hbid,b.hrid,c.hcid,b.room_prefix||' '||COALESCE(b.room_nr,'-')||'/'||c.class_name AS rc 
					FROM patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c, hotel_nurse_station d 
			        WHERE z.regpid=$regpid AND z.hbid=a.hbid 
					  AND a.hrid=b.hrid AND b.hcid=c.hcid 
					  AND b.hnsid=d.hnsid AND b.hnsid='".$hnsid."'
			        ORDER BY z.pbuid";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF)
			{
				$no1++;
				$tpl->assignDynamic('row1',array(
				'VNO1'  		=> $no1,
				'VNMPASIEN1'    => $rs->fields['name'],
				'VRM1'  		=> $this->get_medical_record_id($rs->fields['pid']),
				'VRC1'  		=> $rs_cek->fields['rc'],
				'VJAMINAN1'   	=> $base->getLang($jaminan),
				'VDOK1' 		=> $rs->fields['doctor'],
				'VDIAG1'  		=> $rs->fields['referrer_notes']
				));
				$tpl->parseConcatDynamic('row1');
			}else{
				//cek nurse roomnya
				$sql = "SELECT 	a.hbid, b.hrid, c.hcid, b.room_prefix||' '||COALESCE(b.room_nr,'-')||'/'||c.class_name AS rc 
					    FROM regpatient z, hotel_bed a, hotel_room b, hotel_class c, hotel_nurse_station d 
			            WHERE z.regpid=$regpid AND z.current_bed_nr=a.hbid 
					      AND a.hrid=b.hrid AND b.hcid=c.hcid 
					      AND b.hnsid=d.hnsid AND b.hnsid='".$hnsid."'";
				$rs_cek = $base->dbquery($sql);
				if (!$rs_cek->EOF)
				{	
					$no1++;
					$tpl->assignDynamic('row1',array(
					'VNO1'  		=> $no1,
					'VNMPASIEN1'    => $rs->fields['name'],
					'VRM1'  		=> $this->get_medical_record_id($rs->fields['pid']),
					'VRC1'  		=> $rs_cek->fields['rc'],
					'VJAMINAN1'   	=> $base->getLang($jaminan),
					'VDOK1' 		=> $rs->fields['doctor'],
					'VDIAG1'  		=> $rs->fields['referrer_notes']
					));
					$tpl->parseConcatDynamic('row1');
				}
			}
			$rs->MoveNext();
		}
	}	
    if ($no1==0)
    {
		$tpl->assign('row1',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	
	
     //utk row2
     $sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.current_bed_nr, 
		 			(myconcats(a.name_real,a.name_marga))as name, 
					get_doctor_name(e.doctor_id) as doctor,
					e.referrer_notes, e.reg_date , e.discharge_date, e.regpid  
			 FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e  
			 WHERE  a.pid=e.pid AND 
					e.current_bed_nr=b.hbid AND 
					b.hrid=c.hrid AND
					c.hcid=d.hcid AND
					c.hnsid='".$hnsid."' AND
					e.is_discharged='t' AND
					date(e.discharge_date) = date('$tgl_key') AND
					e.reg_status<>'dead' AND
					e.is_inpatient='t' ";
	$rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row2',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
	}else{
		$no2=0;
		while (!$rs->EOF)
		{
		    //ambil ruangan terakhir yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT z.start_date, z.exit_date
					FROM patient_bed_usage z 
			        WHERE z.regpid = ".$rs->fields['regpid']." 
					  AND z.hbid = ".$rs->fields['current_bed_nr']." 
			        ORDER BY z.pbuid DESC";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF){
				$awal_date  = $rs_cek->fields['start_date'];
				$akhir_date = $rs_cek->fields['exit_date'];
			}else{
				$awal_date  = $rs->fields['reg_date'];
				$akhir_date = $rs->fields['discharge_date'];
			}
			$lm_rawat = $this->_lama_rawat_hari($awal_date,$akhir_date);
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no2++;
			$tpl->assignDynamic('row2',array(
			'VNO2'		  => $no2,
			'VNMPASIEN2'  => $rs->fields['name'],
			'VRM2'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC2'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN2'   => $base->getLang($jaminan),
			'VDOK2' 	  => $rs->fields['doctor'],
			'VDIAG2' 	  => $rs->fields['referrer_notes'],
			'VTGL_MSK2'   => $dt->dbtstamp2string($awal_date),
			'VLM_RAWAT2'  => $lm_rawat //$lm_rawat.' Jam'
			));
			$tpl->parseConcatDynamic('row2');
			$rs->MoveNext();
		}
	}	  
	
	//utk row3
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.regpid, d.class_name,
				   (myconcats(a.name_real,a.name_marga))as name, 
				   get_doctor_name(e.doctor_id) as doctor,
				   e.referrer_notes, f.start_date, f.exit_date,
				   (SELECT COALESCE(cx.room_prefix,'')||' '||COALESCE(cx.room_nr,'')||'/'||COALESCE(dx.class_name,'') 
				    FROM patient_bed_usage fx, hotel_bed bx, hotel_room cx, hotel_class dx 
					WHERE fx.hbid = bx.hbid 
					  AND bx.hrid = cx.hrid 
					  AND cx.hcid = dx.hcid
					  AND fx.pbuid = f.pbuid) as dari_rc 
		    FROM patient_bed_usage f, regpatient e, person a, hotel_bed b,hotel_room c, hotel_class d  
		    WHERE f.regpid = e.regpid 
		 	  AND e.pid    = a.pid 
			  AND f.hbid_to::integer = b.hbid 
			  AND b.hrid   = c.hrid 
			  AND c.hnsid  = '".$hnsid."' 
			  AND c.hcid   = d.hcid 
			  AND DATE(f.exit_date) = date('".$tgl_key."') 
		    ORDER BY f.exit_date ";
    $rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row3',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no3=0;
		while (!$rs->EOF)
		{
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no3++;
			$tpl->assignDynamic('row3',array(
			'VNO3'		  => $no3,
			'VNMPASIEN3'  => $rs->fields['name'],
			'VRM3'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC3'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN3'   => $base->getLang($jaminan),
			'VDOK3' 	  => $rs->fields['doctor'],
			'VDIAG3' 	  => $rs->fields['referrer_notes'],
			'VDARI3'   	  => $rs->fields['dari_rc'],
			'VTGL_MASUK'  => $dt->dbtstamp2string($rs->fields['exit_date']),	
			));
			$tpl->parseConcatDynamic('row3');
			$rs->MoveNext();
		}      
	}
    if ($no3==0)
    {
		$tpl->assign('row3',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	  
	
	//utk row4
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.regpid, d.class_name,
				   (myconcats(a.name_real,a.name_marga))as name, 
				   get_doctor_name(e.doctor_id) as doctor,
				   e.referrer_notes, f.start_date, f.exit_date,
				   (SELECT COALESCE(cx.room_prefix,'')||' '||COALESCE(cx.room_nr,'')||'/'||COALESCE(dx.class_name,'') 
				    FROM patient_bed_usage fx, hotel_bed bx, hotel_room cx, hotel_class dx 
					WHERE fx.hbid_to::integer = bx.hbid 
					  AND bx.hrid = cx.hrid 
					  AND cx.hcid = dx.hcid
					  AND fx.pbuid = f.pbuid) as to_rc 
		    FROM patient_bed_usage f, regpatient e, person a, hotel_bed b,hotel_room c, hotel_class d  
		    WHERE f.regpid = e.regpid 
		 	  AND e.pid    = a.pid 
			  AND f.hbid   = b.hbid 
			  AND b.hrid   = c.hrid 
			  AND c.hnsid  = '".$hnsid."' 
			  AND c.hcid   = d.hcid 
			  AND DATE(f.exit_date) = date('".$tgl_key."') 
			  AND f.hbid_to is not null
		    ORDER BY f.exit_date ";
    $rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row4',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }else{
		$no4=0;
		while (!$rs->EOF)
		{
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no4++;
			$tpl->assignDynamic('row4',array(
			'VNO4'		  => $no4,
			'VNMPASIEN4'  => $rs->fields['name'],
			'VRM4'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VRC4'  	  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
			'VJAMINAN4'   => $base->getLang($jaminan),
			'VDOK4' 	  => $rs->fields['doctor'],
			'VDIAG4' 	  => $rs->fields['referrer_notes'],
			'VKE4'   	  => $rs->fields['to_rc'],
			'VTGL_KELUAR' => $dt->dbtstamp2string($rs->fields['exit_date']),	
			));
			$tpl->parseConcatDynamic('row4');
			$rs->MoveNext();
		}      
	}
    if ($no4==0)
    {
		$tpl->assign('row4',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
    }
	
	//untuk row5
	$sql = "SELECT a.pid, c.room_prefix,c.room_nr,d.class_name, e.financial_class_nr, e.current_bed_nr, 
		 			(myconcats(a.name_real,a.name_marga))as name, 
					get_doctor_name(e.doctor_id) as doctor,
					e.referrer_notes, e.reg_date , e.discharge_date, e.regpid  
			 FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e  
			 WHERE  a.pid=e.pid AND 
					e.current_bed_nr=b.hbid AND 
					b.hrid=c.hrid AND
					c.hcid=d.hcid AND
					c.hnsid='".$hnsid."' AND
					e.is_discharged='t' AND
					date(e.discharge_date) = date('$tgl_key') AND
					e.reg_status='dead' AND
					e.is_inpatient='t'";
	$rs = $base->dbquery($sql);
	if ($rs->EOF){
		$tpl->assign('row5',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
	}else{
        $no5=0;
        while (!$rs->EOF)
        {
			//ambil ruangan terakhir yg dimasukin kalo null ambil curent bed nr nya
			$sql = "SELECT z.start_date, z.exit_date
					FROM patient_bed_usage z 
			        WHERE z.regpid = ".$rs->fields['regpid']." 
					  AND z.hbid = ".$rs->fields['current_bed_nr']." 
			        ORDER BY z.pbuid DESC";
			$rs_cek = $base->dbquery($sql);
			if (!$rs_cek->EOF){
				$awal_date  = $rs_cek->fields['start_date'];
				$akhir_date = $rs_cek->fields['exit_date'];
			}else{
				$awal_date  = $rs->fields['reg_date'];
				$akhir_date = $rs->fields['discharge_date'];
			}
			$lm_rawat = $this->_lama_rawat($awal_date,$akhir_date);
			$lm_rawat1 = $lm_rawat2 = "";
            if($lm_rawat>=48){
				$lm_rawat2 = $lm_rawat;
			}else{
				$lm_rawat1 = $lm_rawat;
			}
			$jaminan  = $this->_cek_financial_class($base,$rs->fields['financial_class_nr']);
			$no5++;
			$tpl->assignDynamic('row5',array(
			'VNO5'		  => $no5,
			'VNMPASIEN5'  => $rs->fields['name'],
			'VRM5'  	  => $this->get_medical_record_id($rs->fields['pid']),
			'VJAMINAN5'   => $base->getLang($jaminan),
			'VDOK5' 	  => $rs->fields['doctor'],
			'VDIAG5' 	  => $rs->fields['referrer_notes'],
			'VTGL_MSK5'   => $dt->dbtstamp2string($awal_date),
			'VLM_RAWAT_A5'  =>  $lm_rawat1,
			'VLM_RAWAT_B5'  =>  $lm_rawat2,
			));
			$tpl->parseConcatDynamic('row5');
			$rs->MoveNext();
		}
	} 
	
	//untuk total dan kapasitas
    //---kapasitas
	$sql = "SELECT count(c.hbid) 
			FROM hotel_class a, hotel_room b, hotel_bed c 
			WHERE a.hcid = b.hcid
			  AND b.hrid = c.hrid 
			  AND b.hnsid='".$hnsid."'
			  AND c.is_del is not TRUE
			  AND b.is_del is not TRUE
			  AND a.is_delete is not TRUE
			  AND a.is_temp_closed is not TRUE
			  AND b.is_temporary_closed is not TRUE
			  AND c.is_temporary_closed is not TRUE";
	$kapasitas = $base->dbgetone($sql);
	//---tersedia
	$sql = "SELECT count(c.hbid) 
			FROM hotel_class a, hotel_room b, hotel_bed c  
				 INNER JOIN (
				  SELECT g.current_bed_nr
				  FROM person f,regpatient g 
				  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  
				  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
				 ) d ON d.current_bed_nr = c.hbid AND c.is_booked='t' 
			WHERE a.hcid = b.hcid
			  AND b.hrid = c.hrid 
			  AND b.hnsid='".$hnsid."'
			  AND c.is_del is not TRUE
			  AND b.is_del is not TRUE
			  AND a.is_delete is not TRUE
			  AND a.is_temp_closed is not TRUE
			  AND b.is_temporary_closed is not TRUE
			  AND c.is_temporary_closed is not TRUE";
	$tersedia = $base->dbgetone($sql);
    
	$tpl->assign(array(
	'Total'			=> $base->getlang('Total'),
	'VPASIEN_MASUK'	=> @intval($no1),
	'VPASIEN_KELUAR'	=> @intval($no2),
	'VTRANSFER_MASUK'	=> @intval($no3),
	'VTRANSFER_KELUAR'	=> @intval($no4),
	'VMENINGGAL'		=> @intval($no5),
	'VKAPASITAS'		=> @intval($kapasitas),
	'VTERSEDIA'			=> @intval($tersedia),
	));	
	
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");	 
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vtgl = date('d');
	$vbln = date('m');
	$vthb = date('Y');
	
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=sensus_harian_rawat_inap&tgl1='.$this->get_var('tgl1').'&hnsid='.$this->get_var('hnsid').'&submit=Tampil&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'VCITY'		=> $vcompanycity,
	'COMPANY'		=> $vcompanyname,
	'PASIEN'		=>$base->getlang('Pasien'),
	'TRANSFER'		=>$base->getlang('Transfer'),
	'VTGL'		=> $vtgl,
	'VBLN'		=> $vbln,
	'VTAHUN'		=> $vthb,
	
	'PASIEN_MASUK'		=>$base->getlang('Masuk'),
	'PASIEN_KELUAR'		=>$base->getlang('Keluar'),
	'TRANSFER_MASUK'	=>$base->getlang('Masuk'),
	'TRANSFER_KELUAR'	=>$base->getlang('Keluar'),
	'MENINGGAL'			=>$base->getlang('Meninggal'),
	'KAPASITAS'			=>$base->getlang('Kapasitas '),
	'TERSEDIA'			=>$base->getlang('Tersedia'),
	
	'Total_dan_kapasitas' =>$base->getlang('Total dan Kapasitas'),
	'Tanggal'			=>$base->getlang('Tanggal'),
	'Lantai'			=>$base->getlang('Floor'),
	'Instalasi/Ruangan'	=>$base->getlang('Instalasi/Ruangan'),
	'SENSUS_HARIAN_PASIEN'=>$base->getlang('Sensus Harian Pasien')." of ",
	'RAWAT_INAP'		=>$base->getlang('RAWAT INAP'),
	'JUMLAH'			=>$base->getlang('JUMLAH'),
	'PAGI'				=>$base->getlang('PAGI'),
	'SORE'				=>$base->getlang('SORE'),
	'MALAM'				=>$base->getlang('MALAM'),
	'Pasien_Masuk_rawat_Dari_TPP_Rawat_INAP'=>$base->getlang('Pasien Masuk Rawat Dari TPP Rawat INAP'),
	'Pasien_Keluar_Rawat'=>$base->getlang('Pasien Keluar Rawat'),
	'Pasien_Pindahan_Dari_Instansi/Ruangan_Lain'=>$base->getlang('Pasien Pindahan Dari Instansi/ Ruangan Lain'),
	'Pasien_Pindahkan_ke_instalasi/ruangan_lain'=>$base->getlang('Pasien Pindahkan Ke Instalasi/ Ruangan lain'),
	'Rekapitulasi'		=>$base->getlang('Rekapitulasi'),
	'Pasien_Meninggal'	=>$base->getlang('Pasien Meninggal'),
	'DARI'	=> $base->getLang('DARI RUANGAN'),
	'KE'	=> $base->getLang('KE RUANGAN'),
	'No_Urut'			=>$base->getlang('No'),
	'NAMA_PASIEN'		=>$base->getlang('NAMA PASIEN'),
	'NOMOR'				=>$base->getlang('NOMOR'),
	'JAMINAN'			=>$base->getlang('JAMINAN'),
	'DOKTER'			=>$base->getlang('DOKTER'),
	'DIAGNOSIS'			=>$base->getlang('DIAGNOSIS'),
	'Nama_Pasien'		=>$base->getlang('Nama Pasien'),
	'Nomor'				=>$base->getlang('Nomor'),
	'TGL_MSK_RUANGAN'	=>$base->getlang('Tanggal MASUK'),
	'LAMA_RWT'			=>$base->getlang('LAMA RAWAT'),
	'Ke'				=>$base->getlang('Ke'),
	'TGL_MSK_RUANG'		=>$base->getlang('Tanggal MASUK'),
	'Jaminan'			=>$base->getlang('Jaminan'),
	'LAMA_RAWAT'		=>$base->getlang('LAMA RAWAT'),
	'Jam'				=>$base->getlang('Jam '),
	'TGL_MASUK'		=>$base->getlang('Tgl Masuk Ruang'),
	'TGL_KELUAR'		=>$base->getlang('Tgl Keluar Ruang'),
	'JUMLAH_Pasien_Hari_Sebelumnya'=>$base->getlang('JUMLAH Pasien Hari Sebelumnya'),
	'JUMLAH_Pasien_Masuk_Perawatan'=>$base->getlang('JUMLAH Pasien Masuk Perawatan'),
	'JUMLAH_Pasien_Pindahan_Dari_UPF_Lain(Ruangan Lain)'=>$base->getlang('JUMLAH Pasien Pindahan Dari UPF Lain(Ruangan Lain)'),	
	'JUMLAH_Pasien'		=>$base->getlang('JUMLAH Pasien'),
	'JUMLAH_Pasien_Keluar_Hidup'=>$base->getlang('JUMLAH Pasien Keluar Hidup'),	
	'JUMLAH_Pasien_Dipindahkan_Ke_UPF_Lain(Ruangan)'=>$base->getlang('JUMLAH Pasien Dipindahkan Ke UPF Lain(Ruangan)'),
	'JUMLAH_Pasien_Meninggal'=>$base->getlang('JUMLAH Pasien Meninggal'),
	'JUMLAH_SISA_PASIEN_JAM'=>$base->getlang('JUMLAH SISA PASIEN JAM'),
	'TEMPAT_TIDUR'		=>$base->getlang('TEMPAT TIDUR'),
	'Kapasitas'			=>$base->getlang('Kapasitas'),
	'Tersedia'			=>$base->getlang('Tersedia'),
	'MENGETAHUI'		=>$base->getlang('MENGETAHUI'),
	'Ka.Ruangan/Instalasi'=>$base->getlang('Ka.Ruangan/Instalasi'),
	'PARAF&amp;NAMA'	=>$base->getlang('PARAF & NAMA'),
	'Yang_Membuat'		=>$base->getlang('Yang Membuat'),
	'KMR/KLS'			=> $base->getlang('KMR/KLS'),
	));	 
	$this->tpl = $tpl;
  }/*}}}*/
	
	
	//=====Sensus Harian Pasien Rawat Inap Antara per-Hari Jam 00:00 s/d 24:00===
  function sub_sensus_rawatinap_ORI2NOV2010($base)/*{{{*/
  {
	  //$base->db->debug = true;
    $tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap.html');
    $tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5'));
		$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
    $dt = new dateparse;
    //$d=$this->get_var('d');
    $hcid=$this->get_var('hcid');
		$hnsid=$this->get_var('hnsid',1);
    //if ($d) $m=$this->get_var('m');
    //if (!$d) $d=date("d");
	//if ($m) $y=$this->get_var('y');
    //if (!$m) $m=date("m");
    //if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    //if (!$y) $y=date("Y");
    //if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    //$hariini = date("Y-m-d H:i:s");
    //$tstamp = mktime(date('G'),0,0,$m,$d,$y);
    //$tgl_key = date('Y-m-d',$tstamp);
    
    
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$tpl->assign(array(
        'tgl1' => $start,
    ));
    $tgl_key = $start;   
	$kelas = $this->get_var('kelas');
	if($kelas!='')
		{
			$addsql2 = " AND b.class_name='$kelas' ";
			$addsql3 = " AND d.class_name='$kelas' ";
		}                 
    //print_r($tgl_key);    
    //untk tgl search
    //$tgls = "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    //$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    //$tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    //$tpl->Assign('TGL',$tgls);
		//utk nurse station
    $sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY hnsid";
    $rs = $base->dbquery($sql);
	
	//utk kelas
	$sql2 = "select class_name from hotel_class where hcid !=0";
		$kelas = $base->dbquery($sql2);
	
    $tpl->assign(array(
    			'VNURSE_STATION'  => $rs->getMenu2('hnsid',$hnsid,false,false,0,'class=textbox"'),
				'CKELAS' => $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox"'),
          ));
    //utk kelas
 /*   $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
    			'CLASS'  => $rs->getMenu2('hcid',$hcid,true,false,0,'class=textbox"')
          ));
		  
	*/	  
    //utk row1
   $sql = "SELECT 	a.pid,e.is_discharged,e.regpid,a.name_real,a.name_marga,e.current_bed_nr,e.financial_class_nr
										,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor
										,e.referrer_diagnosis , b.class_name as klass, to_char(e.reg_date,'HH24:MI') as jam_masuk
						FROM 		person a,regpatient e 
								JOIN vhotel_allbed b ON (e.current_bed_nr=b.hbid)
								LEFT JOIN hotel_class h ON (h.hcid=b.hcid)
						WHERE 	(
									 	a.pid=e.pid AND
									 	DATE(e.reg_date) = '$tgl_key' AND
									 	e.is_inpatient='t' $addsql2
									 	)";
      
    $rs = $base->dbQuery($sql);
    $diisi=FALSE;
    if ($rs->EOF)
    {
      $diisi=TRUE;
      $tpl->assignDynamic('row1',array(
                          'VNO1'  =>      '1',
                          'VNMPASIEN1'    =>      '&nbsp;',
                          'VRM1'  =>      '&nbsp;',
                          'VRC1'  =>      '&nbsp;',
                          'VJAMINAN1'     =>      '&nbsp;',
                          'VDOK1' =>      '&nbsp;',
                          'VDIAG1'        =>      '&nbsp;',
						  'VJAMMASUK1'        =>      '&nbsp;',
						  
                          ));
      $tpl->parseConcatDynamic('row1');
    }
    $no1=0;
    while (!$rs->EOF)
    {
      $regpid=$rs->fields['regpid'];
      $discharged=$rs->fields['is_discharged'];
      $curr=$rs->fields['current_bed_nr'];
			$curr=$rs->fields['current_bed_nr'];
      switch ($rs->fields['financial_class_nr'])
      {
      	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
        case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
        case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
      }
      //ambil ruangan pertama yg dimasukin
      $sql = "SELECT 	a.hbid,b.hrid,c.hcid,b.room_prefix||' '||COALESCE(b.room_nr,'-')||'/'||c.class_name AS rc 
							FROM 		patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c, hotel_nurse_station d 
							WHERE 	z.regpid=$regpid AND z.hbid=a.hbid AND a.hrid=b.hrid AND b.hcid=c.hcid AND b.hnsid=d.hnsid
											AND b.hnsid='".$hnsid."'
							ORDER BY z.pbuid";
      $rs_cek = $base->dbquery($sql);
			
			// HACK ------------------------------------------
			//$hcid = $rs_cek->fields['hcid'];
			// ------------------------------------------------
			
      if (!$rs_cek->EOF) // >=1
      {
        //if ($rs_cek->fields['hcid']==$hcid)
        //{
          $diisi=TRUE;
          $no1++;
          $tpl->assignDynamic('row1',array(
                'VNO1'  => $no1,
                'VNMPASIEN1'    =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                'VRM1'  => $this->get_medical_record_id($rs->fields['pid']),
                'VRC1'  => $rs_cek->fields['rc'],
                'VJAMINAN1'   =>  $base->getLang($jaminan),
                'VDOK1' =>  $rs->fields['doctor'],
                'VDIAG1'  => $rs->fields['referrer_diagnosis'],
				'VJAMMASUK1'  => $rs->fields['jam_masuk']
                ));
           $tpl->parseConcatDynamic('row1');
         //}
       }
/*       else
       {
         $sql = "	SELECT 	a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc 
				 					FROM 		regpatient z,hotel_bed a,hotel_room b,hotel_class c 
				 					WHERE 	(z.regpid=$regpid AND a.hbid=$curr AND a.hrid=b.hrid AND b.hcid=c.hcid)";
         $rs_cek = $base->dbquery($sql);
         //if ($rs_cek->fields['hcid']==$hcid)
         //{
           $diisi=TRUE;
           $no1++;
           $tpl->assignDynamic('row1',array(
                   'VNO1'  =>   $no1,
                   'VNMPASIEN1'  => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                   'VRM1'  =>  $this->get_medical_record_id($rs->fields['pid']),
                   'VRC1'  =>  $rs_cek->fields['rc'],
                   'VJAMINAN1'  => $base->getLang($jaminan),
                   'VDOK1' => $rs->fields['doctor'],
                   'VDIAG1'  =>  $rs->fields['referrer_diagnosis']
                   ));
            $tpl->parseConcatDynamic('row1');
          //}
        }
*/        $rs->MoveNext();
		}
    if (!$diisi)
    {
      $tpl->assignDynamic('row1',array(
            'VNO1'  =>      '1',
            'VNMPASIEN1'    =>      '&nbsp;',
            'VRM1'  =>      '&nbsp;',
            'VRC1'  =>      '&nbsp;',
            'VJAMINAN1'     =>      '&nbsp;',
            'VDOK1' =>      '&nbsp;',
            'VDIAG1'        =>      '&nbsp;',
			'VJAMMASUK1'        =>      '&nbsp;'
            ));
       $tpl->parseConcatDynamic('row1');
     }
     //utk row2
     $sql = "SELECT a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr
		 								,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor
										,e.referrer_diagnosis,f.start_date,f.exit_date , to_char(f.exit_date,'HH24:MI') AS jam_keluar
						FROM 		person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f 
						WHERE (
										a.pid=e.pid AND
										e.current_bed_nr=b.hbid AND
										b.hrid=c.hrid AND
										c.hcid=d.hcid AND
										c.hnsid='".$hnsid."' AND
										e.is_discharged='t' AND
                                        date(e.discharge_date) = date('$tgl_key') AND
										e.reg_status<>'dead' AND
										e.is_inpatient='t' AND
										f.hbid=e.current_bed_nr AND e.regpid=f.regpid $addsql3
									)";
                                                                   
     $rs = $base->dbquery($sql);
     if ($rs->EOF)
     {
       $tpl->assignDynamic('row2',array(
             'VNMPASIEN2'    =>      '&nbsp;',
             'VRM2'  =>   '&nbsp;',
             'VRC2'  =>    '&nbsp;',
             'VJAMINAN2' =>  '&nbsp;',
             'VDOK2' =>  '&nbsp;',
             'VDIAG2'  => '&nbsp;',
             'VTGL_MSK2' => '&nbsp;',
             'VLM_RAWAT2' => '&nbsp;',
			 'VJAMKELUAR2' => '&nbsp;'
             ));
        $tpl->parseConcatDynamic('row2');
      }
      $no2=0;
      while (!$rs->EOF)
      {
         $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
         switch ($rs->fields['financial_class_nr'])
         {
           case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
           case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
           case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
         }
         $no2++;
         $tpl->assignDynamic('row2',array(
                'VNMPASIEN2'  => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                'VRM2'  => $this->get_medical_record_id($rs->fields['pid']),
                'VRC2'  => $rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'/'.$rs->fields['class_name'],
                'VJAMINAN2'  =>  $base->getLang($jaminan),
                'VDOK2' => $rs->fields['doctor'],
                'VDIAG2' => $rs->fields['referrer_diagnosis'],
                'VTGL_MSK2' => $dt->dbtstamp2string($rs->fields['start_date']),
                'VLM_RAWAT2' => $lm_rawat.' Jam',
				'VJAMKELUAR2' => $rs->fields['jam_keluar'],
          ));
          $tpl->parseConcatDynamic('row2');
          $rs->MoveNext();
      }
      //utk row3
     $sql = "SELECT a.pid,e.reg_status,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid
										,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr
										,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor
										,e.referrer_diagnosis
										,(SELECT v.room_prefix||'/'||u.class_name 
											FROM 	hotel_class u,hotel_room v,hotel_bed w 
											WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=f.hbid) AS rc 
							FROM 	person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f 
							WHERE (
            				a.pid=e.pid AND
										f.hbid=b.hbid AND
										b.hrid=c.hrid AND
										c.hcid=d.hcid AND
										e.regpid=f.regpid AND
										e.is_inpatient='t'
										AND c.hnsid='".$hnsid."'
										AND (DATE(f.start_date)='".$tgl_key."'
												 OR
												 DATE(f.exit_date)='".$tgl_key."') $addsql3

           ) ORDER BY f.pbuid";#echo $sql;
      $rs = $base->dbquery($sql);
      $diisi=FALSE;
      if ($rs->EOF)
      {
        if ($rs->EOF)
        {
          $diisi=TRUE;
          $tpl->assignDynamic('row3',array(
                'VNO3'  =>      '1',
                'VNMPASIEN3'    =>      '&nbsp;',
                'VRM3'  =>      '&nbsp;',
                'VRC3'  =>      '&nbsp;',
                'VJAMINAN3'     =>      '&nbsp;',
                'VDOK3' =>      '&nbsp;',
                'VDIAG3'        =>      '&nbsp;',
                'VDARI3'        =>      '&nbsp;'
           ));
           $tpl->parseConcatDynamic('row3');
         }
       }
			$no3=0;
      $first=TRUE;$done=TRUE;			
      $regpid=0;
      $hrid=0;
      while (!$rs->EOF)
      {
      	switch ($rs->fields['financial_class_nr'])
        {
        	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
          case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
          case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
        }
        if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&(substr($rs->fields['start_date'],0,10)==$tgl_key))
        {
        	$diisi=TRUE;
          $no3++;
          $tpl->assignDynamic('row3',array(
                   'VNO3'  =>      $no3,
                   'VNMPASIEN3' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                   'VRM3' => $this->get_medical_record_id($rs->fields['pid']),
                   'VRC3'  =>  $rs->fields['rc'],
                   'VJAMINAN3'   =>  $base->getLang($jaminan),
                   'VDOK3' => $rs->fields['doctor'],
                   'VDIAG3'  =>  $rs->fields['referrer_diagnosis'],
                   'VDARI3'  =>  $dari_rc
                  ));
          $tpl->parseConcatDynamic('row3');
					$done=TRUE;
        }
        $dari_rc = $rs->fields['rc'];
        $regpid = $rs->fields['regpid'];
        $hrid = $rs->fields['hrid'];
				if ((substr($rs->fields['exit_date'],0,10)==$tgl_key)&&(!$done))
        {
        	//cek curr
         $sql = "SELECT 	a.pid,e.current_bed_nr,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr
													,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor
													,e.referrer_diagnosis,(SELECT v.room_prefix||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc 
									FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e 
									WHERE (
												a.pid=e.pid AND
												e.regpid=$regpid AND
												e.current_bed_nr=b.hbid AND
												b.hrid=c.hrid AND
												c.hcid=d.hcid AND
												--d.hcid=$hcid AND
												--c.hnsid='".$hnsid."' AND
												e.is_inpatient='t' AND
												DATE(b.start_booked)='$tgl_key' $addsql3
												)";//echo $sql;
          $rs_cek = $base->dbquery($sql);
          if ((!$rs_cek->EOF)&&($rs_cek->fields['hrid']!=$hrid))
          {
          	switch ($rs_cek->fields['financial_class_nr'])
            {
            	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
              case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
              case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
            }
            $diisi=TRUE;
            $no3++;
            $tpl->assignDynamic('row3',array(
                   'VNO3'  =>      $no3,
                   'VNMPASIEN3' => ucwords($rs_cek->fields['name_real'].' '.$rs_cek->fields['name_marga']),
                   'VRM3' => $this->get_medical_record_id($rs_cek->fields['pid']),
                   'VRC3'  =>  $rs_cek->fields['rc'],
                   'VJAMINAN3'   =>  $base->getLang($jaminan),
                   'VDOK3' => $rs_cek->fields['doctor'],
                   'VDIAG3'  =>  $rs_cek->fields['referrer_diagnosis'],
                   'VDARI3'  =>  $dari_rc
                  ));
	          $tpl->parseConcatDynamic('row3');
          }
        }
        $first = FALSE;
				$done=FALSE;
        $rs->MoveNext();
      }      
      if (!$diisi)
      {
      	$tpl->assignDynamic('row3',array(
                 'VNO3'  => '1',
                 'VNMPASIEN3' =>'&nbsp;',
                 'VRM3'  => '&nbsp;',
                 'VRC3'  =>  '&nbsp;',
                 'VJAMINAN3'  => '&nbsp;',
                 'VDOK3' => '&nbsp;',
                 'VDIAG3'  => '&nbsp;',
                 'VDARI3'  => '&nbsp;'
                 ));
        $tpl->parseConcatDynamic('row3');
      }
      //utk row4
      $sql = "SELECT 	a.pid,e.current_bed_nr,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid
											,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr
											,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor
											,e.referrer_diagnosis
											,(SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=f.hbid) AS rc,(f.exit_date-f.start_date) AS lama_rawat 
							FROM 		person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f 
							WHERE (
											a.pid=e.pid AND
											f.hbid=b.hbid AND
											b.hrid=c.hrid AND
											c.hcid=d.hcid AND
											c.hnsid='".$hnsid."' AND
											e.regpid=f.regpid AND
											e.is_inpatient='t'  $addsql3
										) ORDER BY f.pbuid DESC";
         $rs = $base->dbquery($sql);
         $diisi=FALSE;
         if ($rs->EOF)
         {
           if ($rs->EOF)
           {
             $diisi=TRUE;
             $tpl->assignDynamic('row4',array(
                   'VNMPASIEN4' => '&nbsp;',
                   'VRM4'  =>  '&nbsp;',
                   'VRC4'  => '&nbsp;',
                   'VJAMINAN4' => '&nbsp;',
                   'VDOK4' => '&nbsp;',
                   'VDIAG4' => '&nbsp;',
                   'VKE4'  => '&nbsp;',
                   'VTGL_MSK4' => '&nbsp;',
                   'VLM_RAWAT4' => '&nbsp;'
                   ));
             $tpl->parseConcatDynamic('row3');
           }
         }
        $first=TRUE;
        $regpid=0;
        $hrid=0;
        $no4=0;
        while (!$rs->EOF)
        {
        	$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
          switch ($rs->fields['financial_class_nr'])
          {
          	case '1' : $jaminan='Asuransi'; break;
            case '2' : $jaminan='Perusahaan'; break;
            case '3' : $jaminan='Bayar Cash'; break;
          }
          if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&(substr($rs->fields['exit_date'],0,10)==$tgl_key))
          {
          	$diisi=TRUE;
            $no4++;
            $tpl->assignDynamic('row4',array(
               				'VNMPASIEN4' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                      'VRM4' => $this->get_medical_record_id($rs->fields['pid']),
                      'VRC4' => $rs->fields['rc'],
                      'VJAMINAN4' => $base->getLang($jaminan),
                      'VDOK4' => $rs->fields['doctor'],
                      'VDIAG4' => $rs->fields['referrer_diagnosis'],
                      'VKE4' => $ke_rc,
                      'VTGL_MSK4' => $rs->fields['start_date'],
                      'VLM_RAWAT4' => $lm_rawat.' Jam'
                      ));
          	$tpl->parseConcatDynamic('row4');
            $no++;
          }
          $ke_rc = $rs->fields['rc'];
          $regpid = $rs->fields['regpid'];
          $hrid = $rs->fields['hrid'];
          if ((substr($rs->fields['exit_date'],0,10)==$tgl_key)&&($rs->fields['hcid']==$hcid))
          {
          	//cek curr
            $sql = "SELECT (SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                    a.pid=e.pid AND
                    e.regpid=$regpid AND
                    e.current_bed_nr=b.hbid AND
                    b.hrid=c.hrid AND
                    c.hcid=d.hcid AND
                    e.is_inpatient='t' AND
                    e.is_discharged='f'  $addsql3
                    )";
            $rs_cek = $base->dbquery($sql);
            if (!$rs_cek->EOF)
            {
            	switch ($rs->fields['financial_class_nr'])
              {
              	case '1' : $jaminan=''.$base->getLang('Asuransi').''; break;
                case '2' : $jaminan=''.$base->getLang('Perusahaan').''; break;
                case '3' : $jaminan=''.$base->getLang('Bayar Cash').''; break;
              }
              $diisi=TRUE;
              $no4++;
              $tpl->assignDynamic('row4',array(
                       'VNMPASIEN4' => ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                       'VRM4'  => $this->get_medical_record_id($rs->fields['pid']),
                       'VRC4'  => $rs->fields['rc'],
                       'VJAMINAN4' =>  $base->getLang($jaminan),
                       'VDOK4' =>  $rs->fields['doctor'],
                       'VDIAG4'  => $rs->fields['referrer_diagnosis'],
                       'VKE4'  => $rs_cek->fields['rc'],
                       'VTGL_MSK4' =>  $rs->fields['start_date'],
                       'VLM_RAWAT4'  =>  $lm_rawat.' Jam'
                       ));
              $tpl->parseConcatDynamic('row4');
            }
          }
          $first = FALSE;
          $rs->MoveNext();
        }
        if (!$diisi)
        {
           $tpl->assignDynamic('row4',array(
                 'VNMPASIEN4' => '&nbsp;',
                 'VRM4'  => '&nbsp;',
                 'VRC4'  => '&nbsp;',
                 'VJAMINAN4'=> '&nbsp;',
                 'VDOK4' => '&nbsp;',
                 'VDIAG4'  => '&nbsp;',
                 'VKE4'  => '&nbsp;',
                 'VTGL_MSK4' => '&nbsp;',
                 'VLM_RAWAT4' => '&nbsp;'
                 ));
           $tpl->parseConcatDynamic('row4');
         }
         //utk TEMPAT TIDUR
         //---kapasitas
         $sql = "	SELECT (	SELECT	COUNT(c.hbid) 
				 									FROM 		hotel_bed c,hotel_room d 
				 									WHERE 	c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time) <= date('$tgl_key')
																	AND d.hnsid='".$hnsid."') AS jml_bed 
									FROM 		hotel_class a, hotel_room b 
									WHERE 	
													b.hnsid='".$hnsid."' AND 
													
													a.is_temp_closed='f'";
         //echo $sql;
         $rs = $base->dbquery($sql);
         $tpl->assign('VKAPASITAS',intval($rs->fields['jml_bed']));
         //---tersedia
         $sql = "	SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
				 									WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid 
																AND date(c.create_time) <= date('$tgl_key')
																AND d.hnsid='".$hnsid."') AS jml_bed 
									FROM 	hotel_class a, hotel_room b 
									WHERE 
												b.hnsid='".$hnsid."' AND 
												--a.hcid=$hcid AND 
												a.is_temp_closed='f'";
         $rs = $base->dbquery($sql);
         $tpl->assign('VTERSEDIA',intval($rs->fields['jml_bed']));
         //utk TGL
         $tpl->assign(array(
                 'VTGL'  =>  $d,
                 'VBLN'  =>  $m,
                 'VTAHUN'  =>  $y
                 ));
        //utk row5
        $sql = "SELECT 	a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=e.doctor_id AND z.pid=y.pid) AS doctor,e.referrer_diagnosis,f.start_date,f.exit_date , to_char(f.exit_date,'HH24:MI') as jam_meninggal
								FROM 		person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
                        a.pid=e.pid AND
                        e.current_bed_nr=b.hbid AND
                        b.hrid=c.hrid AND
                        c.hcid=d.hcid AND
                        
												c.hnsid='".$hnsid."' AND
                        e.is_discharged='t' AND
                        date(e.discharge_date) = date('$tgl_key') AND
                        e.reg_status LIKE 'dead' AND
                        e.is_inpatient='t' AND
                        f.hbid=e.current_bed_nr AND e.regpid=f.regpid $addsql3
                        )";
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $tpl->assignDynamic('row5',array(
          			'VNMPASIEN5'    =>      '&nbsp;',
                'VRM5'  =>      '&nbsp;',
                'VJAMINAN5'     =>      '&nbsp;',
                'VDOK5' =>      '&nbsp;',
                'VDIAG5'        =>      '&nbsp;',
                'VTGL_MSK5'     =>      '&nbsp;',
                'VLM_RAWAT_A5'  =>      '&nbsp;',
                'VLM_RAWAT_B5'  =>      '&nbsp;',
				'VKELAS5'  =>      '&nbsp;',
				'VROOM5'  =>      '&nbsp;',
				'VJAM_MENINGGAGAL' =>      '&nbsp;'
                ));
          $tpl->parseConcatDynamic('row5');
        }
        $no5=0;
        while (!$rs->EOF)
        {
          $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
          ($lm_rawat>=48)?($lm_rawat2=$lm_rawat.' Jam'):($lm_rawat1=$lm_rawat.' Jam');
          switch ($rs->fields['financial_class_nr'])
          {
            case '1' : $jaminan='Asuransi'; break;
            case '2' : $jaminan='Perusahaan'; break;
            case '3' : $jaminan='Bayar Cash'; break;
          }
          $no5++;
          $tpl->assignDynamic('row5',array(
          		'VNMPASIEN5'  =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
              'VRM5'  => $this->get_medical_record_id($rs->fields['pid']),      
              'VJAMINAN5' =>  $base->getLang($jaminan),
			  'VKELAS5' =>  $rs->fields['class_name'],
			  'VROOM5' =>  $rs->fields['room_prefix'],
              'VDOK5' => $rs->fields['doctor'],
              'VDIAG5'    => $rs->fields['referrer_diagnosis'],
              'VTGL_MSK5'  =>  $dt->dbtstamp2string($rs->fields['start_date']),
              'VLM_RAWAT_A5'  =>  $lm_rawat1,
              'VLM_RAWAT_B5'  =>  $lm_rawat2,
			  'VJAM_MENINGGAGAL'  =>  $rs->fields['jam_meninggal']
              ));
          $tpl->parseConcatDynamic('row5');
          $rs->MoveNext();
     }
     //utk REKAPITULASI
		 $d1=$d-1;$d2=$d+1;		 
		 $tstamp = mktime(date('G'),0,0,$m,$d1,$y);
     $tgl_key1 = date('Y-m-d',$tstamp);
		 $tstamp = mktime(date('G'),0,0,$m,$d2,$y);
     $tgl_key2 = date('Y-m-d',$tstamp);
     
		 $sql = "	SELECT 	a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid 
		 					FROM 		regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e 
							WHERE 	a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid 
											AND date(a.reg_date) < date('$tgl_key') AND (date(a.discharge_date)>=date('$tgl_key') OR a.discharge_date IS NULL)
							ORDER BY e.name_real";
     $rs = $base->dbquery($sql);
		 $jmlpas=0;
		 while (!$rs->EOF)
		 {
			 $regpid = $rs->fields['regpid'];
			 //cek histori sipasien
			 $sql = "	SELECT 	a.* 
			 					FROM 		patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d 
								WHERE 	a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid 
												AND c.hcid=d.hcid 
												--AND d.hcid=$hcid 
												AND date(a.exit_date) >= date('$tgl_key2')";
			 $rs_cek = $base->dbquery($sql);
			 if (!$rs_cek->EOF)
			 {
				 $jmlpas++;
			 }
			 else
			 {
				 if (($rs->fields['hcid']==$hcid)&&($rs->fields['start_booked']<$tgl_key))
				 {
					 $jmlpas++;
				 }
			 }			 
			 $rs->MoveNext();
		 }
/*		 $p_awal	=$this->_patient_sebelum($base,$hcid,$tgl_key);
		 $p_msk	=$this->_patient_masuk($base,$hcid,$tgl_key,$tgl_key);
		 $p_krl	=$this->_patient_keluar($base,$hcid,$tgl_key,$tgl_key);
*/
         $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
     $tpl->assign(array(
              'COMPANY'       => strtoupper($company),
              'VJMLP_SBLM'    => $p_awal,
              'VJMLP_MSK'     => $p_msk['msk'],
              'VJMLP_MSKPDH'  => $p_msk['pin'],
              'VJMLP123'      => $p_msk['pin']+$p_msk['msk']+$p_awal,
              'VJMLP_KLHDP'   => $p_krl['hdp'],
              'VJMLP_KLPDH'   => $p_krl['dpin'],
              'VJMLP_MATI'    => $p_krl['mtk2']+$p_krl['mtl2'],
              'VJMLP567'      => $p_krl['hdp']+$p_krl['dpin']+$p_krl['mtk2']+$p_krl['mtl2'],
              'VJMLP'					=> (($p_msk['pin']+$p_msk['msk']+$p_awal)-($p_krl['hdp']+$p_krl['dpin']+$p_krl['mtk2']+$p_krl['mtl2']))
              ));
     //utk JML.NURSE&JML.DOKTER
		 $tpl->assign(array(
					 'VNPAGI'	=>	'&nbsp;',
					 'VNSORE'	=>	'&nbsp;',
					 'VNMLM'	=>	'&nbsp;',
					 'VDPAGI'	=>	'&nbsp;',
					 'VDSORE'	=>	'&nbsp;',
					 'VDMLM'	=>	'&nbsp;'
					 ));	
		 
	$tpl->assign(array(
		'Tanggal'			=>$base->getlang('Tanggal'),
		'Kelas'			=>$base->getlang('Kelas'),
		'Instalasi/Ruangan'	=>$base->getlang('Instalasi/Ruangan'),
		'SENSUS_HARIAN_PASIEN'=>$base->getlang('SENSUS HARIAN PASIEN')." of ",
		'RAWAT_INAP'		=>$base->getlang('RAWAT INAP'),
		'JUMLAH'			=>$base->getlang('JUMLAH'),
		'PAGI'				=>$base->getlang('PAGI'),
		'SORE'				=>$base->getlang('SORE'),
		'MALAM'				=>$base->getlang('MALAM'),
		'Pasien_Masuk_rawat_Dari_TPP_Rawat_INAP'=>$base->getlang('Pasien Masuk Rawat Dari TPP Rawat NAP'),
		'Pasien_Keluar_Rawat'=>$base->getlang('Pasien Keluar Rawat'),
		'Pasien_Pindahan_Dari_Instansi/Ruangan_Lain'=>$base->getlang('Pasien Pindahan Dari Instansi/Ruangan Lain'),
		'Pasien_Pindahkan_ke_instalasi/ruangan_lain'=>$base->getlang('Pasien Pindahkan Ke Instalasi/ruangan lain'),
		'Rekapitulasi'		=>$base->getlang('Rekapitulasi'),
		'Pasien_Meninggal'	=>$base->getlang('Pasien Meninggal'),
		'DARI'	=> $base->getLang('DARI'),
		'No_Urut'			=>$base->getlang('No Urut'),
		'NAMA_PASIEN'		=>$base->getlang('NAMA PASIEN'),
		'NOMOR'				=>$base->getlang('NOMOR'),
		'JAM_MASUK'				=>$base->getlang('MASUK JAM'),
		'JAMINAN'			=>$base->getlang('JAMINAN'),
		'DOKTER'			=>$base->getlang('DOKTER'),
		'JAM_KELUAR'			=>$base->getlang('JAM KELUAR'),
		'DIAGNOSIS'			=>$base->getlang('DIAGNOSIS'),
		'Nama_Pasien'		=>$base->getlang('Nama Pasien'),
		'Nomor'				=>$base->getlang('Nomor'),
		'TGL_MSK_RUANGAN'	=>$base->getlang('Tanggal MASUK'),
		'LAMA_RWT'			=>$base->getlang('LAMA RAWAT'),
		'Ke'				=>$base->getlang('Ke'),
		'TGL_MSK_RUANG'		=>$base->getlang('Tanggal MASUK'),
		'Jaminan'			=>$base->getlang('Jaminan'),
		'LAMA_RAWAT'		=>$base->getlang('LAMA RAWAT'),
		'Jam'				=>$base->getlang('Jam '),
		'JUMLAH_Pasien_Hari_Sebelumnya'=>$base->getlang('JUMLAH Pasien Hari Sebelumnya'),
		'JUMLAH_Pasien_Masuk_Perawatan'=>$base->getlang('JUMLAH Pasien Masuk Perawatan'),
		'JUMLAH_Pasien_Pindahan_Dari_UPF_Lain(Ruangan Lain)'=>$base->getlang('JUMLAH Pasien Pindahan Dari UPF Lain(Ruangan Lain)'),	
		'JUMLAH_Pasien'		=>$base->getlang('JUMLAH Pasien'),
		'JUMLAH_Pasien_Keluar_Hidup'=>$base->getlang('JUMLAH Pasien Keluar Hidup'),	
		'JUMLAH_Pasien_Dipindahkan_Ke_UPF_Lain(Ruangan)'=>$base->getlang('JUMLAH Pasien Dipindahkan Ke UPF Lain(Ruangan)'),
		'JUMLAH_Pasien_Meninggal'=>$base->getlang('JUMLAH Pasien Meninggal'),
		'JUMLAH_SISA_PASIEN_JAM'=>$base->getlang('JUMLAH SISA PASIEN JAM'),
		'TEMPAT_TIDUR'		=>$base->getlang('TEMPAT TIDUR'),
		'Kapasitas'			=>$base->getlang('Kapasitas'),
		'Tersedia'			=>$base->getlang('Tersedia'),
		'MENGETAHUI'		=>$base->getlang('MENGETAHUI'),
		'Ka.Ruangan/Instalasi'=>$base->getlang('Ka.Ruangan/Instalasi'),
		'PARAF&amp;NAMA'	=>$base->getlang('PARAF & NAMA'),
		'Yang_Membuat'		=>$base->getlang('Yang Membuat'),
		'KMR/KLS'			=> $base->getlang('KMR/KLS'),
		'JAM_MENINGGAL' =>$base->getlang('JAM MENINGGAL'),
		
		));	 
	
     $this->tpl = $tpl;
   }/*}}}*/
	
   function sub_sensus_rawatjln($base)/*{{{*/
	 {
    $awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln.html');
		$tpl->defineDynamicBlock('poli');
		$dt = $this->fill_date_options($base,$tpl);

		$tot_br=$tot_lm=0;
		
		$tpl->assign(array(
          'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
          ));
    
    $hp1=$dt['wkt']-$dt['week'];
    $hp2=$dt['wkt'];

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $jml_poli=split('[,]',str_replace('{','',
            $base->dbGetOne($sq="SELECT patient_poli_detail('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
	  $jml_poli_firm=split('[,]',str_replace('{','',
            $base->dbGetOne($sq="SELECT patient_poli_detail_firm('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
			
      $jml_baru=intval($jml_poli[0]);
      $jml_lama=intval($jml_poli[1]);
      $jml_rawat=intval($jml_poli[2]);

      /*
      echo 'did : '.$rs->fields['did'].'<br>';
      echo 'baru : '.($jml_baru - intval($jml_poli_firm[0])).'<br>';
      echo 'lama : '.($jml_lama - intval($jml_poli_firm[1])).'<br><br>';
      */
	  
      $jml_baru_p=intval($jml_poli_firm[0]);
      $jml_lama_p=intval($jml_poli_firm[1]);

     //die($jml_baru."HUHUY"); 
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
	  $tot1p+=$jml_baru_p;
      $tot2p+=$jml_lama_p;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=> $jml_baru - $jml_baru_p,
            'V2'		=> $jml_lama - $jml_lama_p,
			'VR'		=> $jml_rawat,
			
			'V1P'		=> $jml_baru_p,
            'V2P'		=> $jml_lama_p,
            
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  	=>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;
	$tot_brp += $tot1p;
    $tot_lmp += $tot2p;
    $tot_rw += $tot3;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1 - $tot1p,
          'VTP2'		=>$tot2 - $tot2p,
          'VTP21'		=>$tot3,
		  'VTP1P'		=>$tot1p,
          'VTP2P'		=>$tot2p,
		  
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $jml_mcu=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
	$jml_mcu_firm=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli_firm('{$mcu}','{$dt['start']}','{$dt['end']}')")));
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);
	$tot_brp += intval($jml_mcu_firm[0]);
    $tot_lmp += intval($jml_mcu_firm[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]) - intval($jml_mcu_firm[0]),
          'V2II'		=>intval($jml_mcu[1]) - intval($jml_mcu_firm[1]),
		  'V1IIP'		=>intval($jml_mcu_firm[0]),
          'V2IIP'		=>intval($jml_mcu_firm[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]) - intval($jml_mcu_firm[0]),
          'VMC2'		=>intval($jml_mcu[1]) - intval($jml_mcu_firm[1]),
		  'VMC1P'		=>intval($jml_mcu_firm[0]),
          'VMC2P'		=>intval($jml_mcu_firm[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
 /*   $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
*/
		//end igd/umum/*}}}*/

		//begin igd_detail/*{{{*/
    $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne($sq="SELECT patient_igd_detail('{$dt['start']}','{$dt['end']}')")));
	$jml_igd_firm=split('[,]',str_replace('{','',$base->dbGetOne($sq="SELECT patient_igd_detail_firm('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt_r=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_rwt_s=$this->_get_ado(intval($jml_igd[8]),intval($jml_igd[9]),$hp2);
    $ado_td1=$this->_get_ado(intval($jml_igd[3]),intval($jml_igd[6]),$hp2);	
    $ado_tm1=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[5]),$hp2);	
    $ado_tp1=$this->_get_ado(intval($jml_igd[4]),intval($jml_igd[7]),$hp2);	
    $ado_td2=$this->_get_ado(intval($jml_igd[11]),intval($jml_igd[14]),$hp2);	
    $ado_tm2=$this->_get_ado(intval($jml_igd[10]),intval($jml_igd[13]),$hp2);	
    $ado_tp2=$this->_get_ado(intval($jml_igd[12]),intval($jml_igd[15]),$hp2);			
		$jigd1 =intval($jml_igd[3])+intval($jml_igd[2])+intval($jml_igd[4])+intval($jml_igd[11])+intval($jml_igd[10])+intval($jml_igd[12])+intval($jml_igd[0])+intval($jml_igd[8]); 
		$jigd2 =intval($jml_igd[6])+intval($jml_igd[5])+intval($jml_igd[7])+intval($jml_igd[14])+intval($jml_igd[13])+intval($jml_igd[15])+intval($jml_igd[1])+intval($jml_igd[9]); 
		$jigd1p =intval($jml_igd_firm[3])+intval($jml_igd_firm[2])+intval($jml_igd_firm[4])+intval($jml_igd_firm[11])+intval($jml_igd_firm[10])+intval($jml_igd_firm[12])+intval($jml_igd_firm[0])+intval($jml_igd_firm[8]); 
		$jigd2p =intval($jml_igd_firm[6])+intval($jml_igd_firm[5])+intval($jml_igd_firm[7])+intval($jml_igd_firm[14])+intval($jml_igd_firm[13])+intval($jml_igd_firm[15])+intval($jml_igd_firm[1])+intval($jml_igd_firm[9]); 
		$jigd1_umum = $jigd1 - $jigd1p;
		$jigd2_umum = $jigd2 - $jigd2p;
    $ado_all2=$this->_get_ado(intval($jigd1),intval($jigd2),$hp2);
	
    $tot_br	+=intval($jigd1);
    $tot_lm	+=intval($jigd2);
	$tot_brp	+=intval($jigd1p);
    $tot_lmp	+=intval($jigd2p);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
			  'TD1A'		=> intval($jml_igd[3]) - intval($jml_igd_firm[3]),
			  'TD1B'		=> intval($jml_igd[6]) - intval($jml_igd_firm[6]),
			  'TD1AP'		=> intval($jml_igd_firm[3]),
			  'TD1BP'		=> intval($jml_igd_firm[6]),
          'TM1A'		=> intval($jml_igd[2]) - intval($jml_igd_firm[2]),
          'TM1B'		=> intval($jml_igd[5]) - intval($jml_igd_firm[5]),
		  'TM1AP'		=> intval($jml_igd_firm[2]),
          'TM1BP'		=> intval($jml_igd_firm[5]),
			  'TP1A'		=> intval($jml_igd[4]) - intval($jml_igd_firm[4]),
			  'TP1B'		=> intval($jml_igd[7]) - intval($jml_igd_firm[7]),
			  'TP1AP'		=> intval($jml_igd_firm[4]),
			  'TP1BP'		=> intval($jml_igd_firm[7]),
	  'TD2A'    => intval($jml_igd[11]) - intval($jml_igd_firm[11]),
	  'TD2B'    => intval($jml_igd[14]) - intval($jml_igd_firm[14]),
	  'TD2AP'    => intval($jml_igd_firm[11]),
	  'TD2BP'    => intval($jml_igd_firm[14]),
			  'TM2A'    => intval($jml_igd[10]) - intval($jml_igd_firm[10]),
			  'TM2B'    => intval($jml_igd[13]) - intval($jml_igd_firm[13]),
			  'TM2AP'    => intval($jml_igd_firm[10]),
          	  'TM2BP'    => intval($jml_igd_firm[13]),
          'TP2A'    => intval($jml_igd[12]) - intval($jml_igd_firm[12]),
          'TP2B'    => intval($jml_igd[15]) - intval($jml_igd_firm[15]),
		  'TP2AP'    => intval($jml_igd_firm[12]),
          'TP2BP'    => intval($jml_igd_firm[15]),
			'R1A'    => intval($jml_igd[0]) - intval($jml_igd_firm[0]),
			'R1B'    => intval($jml_igd[1]) - intval($jml_igd_firm[1]),
			'R1AP'   => intval($jml_igd_firm[0]),
			'R1BP'   => intval($jml_igd_firm[1]),
          'R2A'    => intval($jml_igd[8]) - intval($jml_igd_firm[8]),
          'R2B'    => intval($jml_igd[9]) - intval($jml_igd_firm[9]),
		  'R2AP'   => intval($jml_igd_firm[8]),
          'R2BP'   => intval($jml_igd_firm[9]),
          'HPIGD'		=> $hp2,
          'JR1'		=> $ado_rwt_r['all'],
          'JR2'		=> $ado_rwt_s['all'],
          'JTD1'		=> $ado_td1['all'],
          'JTM1'		=> $ado_tm1['all'],
          'JTP1'		=> $ado_tp1['all'],
          'JTD2'		=> $ado_td2['all'],
          'JTM2'		=> $ado_tm2['all'],
          'JTP2'		=> $ado_tp2['all'],
			  'JIGD1'		=> $jigd1_umum,
			  'JIGD2'		=> $jigd2_umum,
			  'JIGD1P'		=> $jigd1p,
			  'JIGD2P'		=> $jigd2p,
          'JIGD'			=> $jigd1+$jigd2,
          'ADOAI'			=> $ado_all2['adoa'],
          'ADOADI'			=> $ado_all2['adoad'],
          'ADPPI'			=> $ado_all2['adoapp'],
          ));
		//end igd_detail/*}}}*/
          
		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;

    $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));
    $jml_jang_firm=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med_firm('{$dt['start']}','{$dt['end']}')")));
    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]) - intval($jml_jang_firm[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]) - intval($jml_jang_firm[$i+1]),
			'V1IV'.$k.'P'    => intval($jml_jang_firm[$i]),
            'V2IV'.$k.'P'    => intval($jml_jang_firm[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
	  $jang_brp +=intval($jml_jang_firm[$i]);
      $jang_lmp +=intval($jml_jang_firm[$i+1]);
      
	  $jang_br_umum +=intval($jml_jang[$i]) - intval($jml_jang_firm[$i]);
      $jang_lm_umum +=intval($jml_jang[$i+1]) - intval($jml_jang_firm[$i+1]);
	  $jang_br_firm +=intval($jml_jang_firm[$i]);
      $jang_lm_firm +=intval($jml_jang_firm[$i+1]);
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
	$tot_brp += $jang_brp;
    $tot_lmp += $jang_lmp;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br_umum,
          'VPM2'		=>$jang_lm_umum,
		  'VPM1P'		=>$jang_br_firm,
          'VPM2P'		=>$jang_lm_firm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br - $tot_brp,
          'VTOT2'		=>$tot_lm - $tot_lmp,
		  'VTOT1P'		=>$tot_brp,
          'VTOT2P'		=>$tot_lmp,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $tpl->assign(array(
			 'SID'		=>MYSID,
			 ));	
    $akhir = $this->myutime();
    $beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
 //edit sensus_rawatjln
   function sub_sensus_rawatjln2($base)/*{{{*/
	 {
    $awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln2.html');
		$tpl->defineDynamicBlock('poli');
		$dt = $this->fill_date_options($base,$tpl);

		$tot_br=$tot_lm=0;
		
		$tpl->assign(array(
          'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
          ));
    
    $hp1=$dt['wkt']-$dt['week'];
    $hp2=$dt['wkt'];

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $jml_poli=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli_detail('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
      
      $jml_baru=intval($jml_poli[0]);
      $jml_lama=intval($jml_poli[1]);
      $jml_rawat=intval($jml_poli[2]);
     //die($jml_baru."HUHUY"); 
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      $tot3+=$jml_rawat;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'VR'		=>$jml_rawat,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;
    $tot_rw += $tot3;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP21'		=>$tot3,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $jml_mcu=split('[,]',str_replace('{','',
            $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
 /*   $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
*/
		//end igd/umum/*}}}*/

		//begin igd_detail/*{{{*/
    $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd_detail('{$dt['start']}','{$dt['end']}')")));
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    $ado_rwt_r=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_rwt_s=$this->_get_ado(intval($jml_igd[8]),intval($jml_igd[9]),$hp2);
    $ado_td1=$this->_get_ado(intval($jml_igd[3]),intval($jml_igd[6]),$hp2);	
    $ado_tm1=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[5]),$hp2);	
    $ado_tp1=$this->_get_ado(intval($jml_igd[4]),intval($jml_igd[7]),$hp2);	
    $ado_td2=$this->_get_ado(intval($jml_igd[11]),intval($jml_igd[14]),$hp2);	
    $ado_tm2=$this->_get_ado(intval($jml_igd[10]),intval($jml_igd[13]),$hp2);	
    $ado_tp2=$this->_get_ado(intval($jml_igd[12]),intval($jml_igd[15]),$hp2);	
    $jigd1 =intval($jml_igd[3])+intval($jml_igd[2])+intval($jml_igd[4])+intval($jml_igd[11])+intval($jml_igd[10])+intval($jml_igd[12])+intval($jml_igd[0])+intval($jml_igd[8]); 
    $jigd2 =intval($jml_igd[6])+intval($jml_igd[5])+intval($jml_igd[7])+intval($jml_igd[14])+intval($jml_igd[13])+intval($jml_igd[15])+intval($jml_igd[1])+intval($jml_igd[9]); 
    $ado_all2=$this->_get_ado(intval($jigd1),intval($jigd2),$hp2);
	
    $tot_br	+=intval($jigd1);
    $tot_lm	+=intval($jigd2);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
		  'TD1A'		=> intval($jml_igd[3]),
		  'TD1B'		=> intval($jml_igd[6]),
          'TM1A'		=> intval($jml_igd[2]),
          'TM1B'		=> intval($jml_igd[5]),
          'TP1A'		=> intval($jml_igd[4]),
          'TP1B'		=> intval($jml_igd[7]),
          'TD2A'    => intval($jml_igd[11]),
          'TD2B'    => intval($jml_igd[14]),
          'TM2A'    => intval($jml_igd[10]),
          'TM2B'    => intval($jml_igd[13]),
          'TP2A'    => intval($jml_igd[12]),
          'TP2B'    => intval($jml_igd[15]),
          'R1A'    => intval($jml_igd[0]),
          'R1B'    => intval($jml_igd[1]),
          'R2A'    => intval($jml_igd[8]),
          'R2B'    => intval($jml_igd[9]),
          'HPIGD'		=> $hp2,
          'JR1'		=> $ado_rwt_r['all'],
          'JR2'		=> $ado_rwt_s['all'],
          'JTD1'		=> $ado_td1['all'],
          'JTM1'		=> $ado_tm1['all'],
          'JTP1'		=> $ado_tp1['all'],
          'JTD2'		=> $ado_td2['all'],
          'JTM2'		=> $ado_tm2['all'],
          'JTP2'		=> $ado_tp2['all'],
          'JIGD1'			=> $jigd1,
          'JIGD2'			=> $jigd2,
          'JIGD'			=> $jigd1+$jigd2,
          'ADOAI'			=> $ado_all2['adoa'],
          'ADOADI'			=> $ado_all2['adoad'],
          'ADPPI'			=> $ado_all2['adoapp'],
          ));
		//end igd_detail/*}}}*/
          
		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;

    $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));
    
    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $tpl->assign(array(
			 'SID'		=>MYSID,
			 ));	
    $akhir = $this->myutime();
    $beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
 
  // ** start by haekal ** //
  function sub_sensus_rawatjln_new($base)/*{{{*/
  {
  
  	//$base->db->debug=true;
  	$is_excel = $this->get_var('is_excel');
	$dp = new dateparse;
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('lap_rawat_jln_new_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	    $tpl = $base->_get_tpl('lap_rawat_jln_new.html');
    
	
	
	$tpl->defineDynamicBlock('row');
    
   	$d=$this->get_var('d');
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);
    $is_malam = $this->get_var('is_malam','f');
	 
    $tpl->assign(array(
          'D' =>  $dp->get_combo_option_date($d),
          'M' =>  $dp->get_combo_option_month_long($m),
          'Y' =>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
          ));

    if($is_malam == 'f') 
	{
      $tpl->assign('p', 'SELECTED');
      $wkt = 'PAGI';
    } 
	else 
	{
      $tpl->assign('s', 'SELECTED');
      $wkt = 'SORE';
	}


	// ========================= BEGIN CONVERT TO EXCEL ========================== //


	if(!empty($this->P))
	  {
	  	$arr = $this->P;
		$link = "&mod=sensus_harian_rawat_jalan_new";
		$link_excel = "print2.php?mod=sensus_harian_rawat_jalan_new";
	  }
	  else
	  {
	  	$arr = $this->Q;	
		$link_excel = "print2.php?1=1";
	  }
	  foreach($arr as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  
      $link .= $add_link;
	  $link_excel .= $add_link;
	  
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
	   
	  $save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						 ';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
    //print 'TANGGAL  : ' . $tgl_key . '<br>';
    // ========================= END CONVERT TO EXCEL ========================== //

	/*
    $sql_2 = "
            select a.pid, a.name_real, a.addr_str1,a.sex
                  , AGE(cast(cast(a.date_birth as text) as timestamp)) as umur
                  , b.regpid, b.reg_date, b.is_perjanjian, b.rdid, d.kode, d.nama
            from person a, regpatient b, patient_icd c, icd10 d
            where a.pid=b.pid and b.regpid=c.regpid and c.icdid=d.icdid
                  and b.reg_date LIKE '$tgl_key%' 
                  and b.is_malam='$is_malam'
            ";
    */
		
	$sql="SELECT A.pid, A.name_real,D.icddid,C.icdid,A.addr_city,A.addr_str1,A.sex
                  , AGE(cast(cast(A.date_birth as text) as timestamp)) as umur
                  , B.regpid, B.reg_date, B.is_perjanjian, B.rdid, D.kode, D.nama FROM person A
       INNER JOIN regpatient B ON A.pid=B.pid
       LEFT JOIN patient_icd C ON B.regpid=C.regpid
       LEFT JOIN icd10 D ON C.icdid=D.icdid
WHERE B.reg_date LIKE '$tgl_key%' and B.is_malam='$is_malam'";
	//echo $sql;
    	
	$rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
      $no = 1;
      $vrm_lama = 0; $vrm_baru = 0;
      $vup = 0; $vlp = 0;
      $vkb = 0; $vkl = 0;
      $vdts = 0; $vprj = 0;
      $vrpol = 0; $vrll = 0;
      $vtelp = 0; $vcod = 0;
      $vdkpol = 0; $vdkrw = 0;
      $vdkll = 0;
      
      while(!$rs->EOF)
      {

        $sqb = "select count(regpid) as bl from regpatient where pid=".$rs->fields['pid'];
        $bl = $base->dbGetOne($sqb);

        if($bl > 1) {
          $lama = $this->get_medical_record_id($rs->fields['pid']);
		  $baru = '';
          $vrm_lama += 1;
        } else {
		  $lama = '';
          $baru = $this->get_medical_record_id($rs->fields['pid']);
          $vrm_baru += 1;
        }

        if($rs->fields['sex'] == 'm') {
          $lp = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
          $up = '';
		  $vlp += 1;
        } else {
          $up = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur'])))))));
		 $lp = ''; 
          $vup += 1;
        }

        $sqb = "select count(regpid) as pi from patient_icd where regpid=".$rs->fields['regpid'];
        $pi = $base->dbGetOne($sqb);

        if($pi > 1) {
          $kl = 'V';
		  $kb = '';
          $vkl += 1;
        } else {
		  $kl = '';
          $kb = 'V';
          $vkb += 1;
        }

        if($rs->fields['is_perjanjian']=='f') {
          $dts = 'V';
		  $prj = '';
          $vdts += 1;
          $ket = 'Datang Sendiri';
        } else {
          $dts = '';
		  $prj = 'V';
          $vprj += 1;
          $ket = 'Perjanjian';
        }

        if($rs->fields['rdid'] == 6) {
          $rpol = 'V';
		  $rll = '';
          $vrpol += 1;
        } else {
		  $rpol = '';
          $rll = 'V';
          $vrll += 1;
        }
        
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
		}
		else
			$rs_name='-';
			
			
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		
        $tpl->assignDynamic('row',array(
              'no'        => $no++,
              'bgc'       => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'baru'      => $baru,
              'lama'      => $lama,
              'pasien'    => $rs->fields['name_real'],
			  'valm'	  => $rs->fields['addr_str1'],
			  'vwil'	  => $rs->fields['addr_city'],
              'up'        => $up,
              'lp'        => $lp,
              'kb'        => $kb,
              'kl'        => $kl,
              'diagnosa'  => $rs_name2,
              'icdx'      => $rs_name,
              'dts'       => $dts,
              'telp'      => '', // ?
              'prj'       => $prj,
              'cod'       => '', // ?
              'rpol'      => $rpol,
              'rll'       => $rll,
              'ket'       => $ket,
              'dkpol'     => '', // ?
              'dkrw'      => '', // ?
              'dkll'      => '', // ?
              'dkket'     => '', // ?
              ));
        
        $tpl->parseConcatDynamic('row');                
        $rs->moveNext();
      }
    }

       
    $tpl->assign(array(
          'WKT'   => $wkt,
          'jbaru' => $vrm_baru,
          'jlama' => $vrm_lama,
          'jup'   => $vup,
          'jlp'   => $vlp,
          'jkb'   => $vkb,
          'jkl'   => $vkl,
          'jdts'  => $vdts,
          'jtelp' => $vtelp,
          'jprj'  => $vprj,
          'jcod'  => $vcod,
          'jrpol' => $vrpol,
          'jrll'  => $vrll,
          'jdkpol'=> $vdkpol,
          'jdkrw' => $vdkrw,
          'jdkll' => $vdkll,
          ));




    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'	=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'Sensus_Harian_Rawat_Jalan'	=>$base->getlang('Sensus Harian Rawat Jalan'),
		'SENSUS_HARIAN_RAWAT_JALAN'	=>$base->getlang('SENSUS HARIAN RAWAT JALAN'),
		'Tampil' =>$base->getlang('Tampil'),
		'TANGGAL'	=>$base->getlang('Tanggal'),
		'Penyakit_Dalam' =>$base->getlang('Penyakit Dalam'),
		'WKT'	=>$base->getlang('WKT'),
		'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Identitas_Pasien'=>$base->getlang('Identitas Pasien'),	
		'Asal_Pasien'=>$base->getlang('Asal Pasien'),
		'Baru'=>$base->getlang('Baru'),
		'Lama'=>$base->getlang('Lama'),
		'Umur'=>$base->getlang('Umur'),
		'Kasus'=>$base->getlang('Kasus'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Rujukan'=>$base->getlang('Rujukan'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'Dirujuk_Ke'=>$base->getlang('Dirujuk Ke'),	
		'ALM'=>$base->getlang('Alamat'),
		'Tutup'=>$base->getLang('Tutup'),
		'JML'=>$base->getLang('Jml'),	
		'WIL'=>$base->getLang('Wilayah'),
			
			));
		
		

    $this->tpl = $tpl;
  }/*}}}*/
 
  function sub_report_rl($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('report_rl.html');
	$tpl->defineDynamicBlock('row');
    
	//$id_tri=$this->get_var('did',0);

	//$year=date('m')+3;


	//print $year . '<br>';
	//print $id_tri . '<br>';
	
	
	/*	
	$stri="SELECT 'Triwulan 1' AS tri, 1 AS id UNION
		  SELECT 'Triwulan 2' AS tri, 2 AS id UNION
		  SELECT 'Triwulan 3' AS tri, 3 AS id UNION
		  SELECT 'Triwulan 4' AS tri, 4 AS id 
		  ";
	$tri=$base->dbquery($stri);
	
	$tpl->assign(array(
		'TRI2'=>$tri->getmenu2('did',$this->get_var('did'),false,false,0,'class="textbox"'),
		
		));
	
	*/
	
		
	$tes_1="SELECT Date(A.reg_date) AS d FROM regpatient A WHERE regpid='45'";
	$rtes=$base->dbquery($tes_1);
	
	//print $rtes->fields['d'] . '<br>';
	
	
	$dp = new dateparse;
    
    /*$d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
    /* ================ BEGIN PERHITUNGAN TRIWULAN ===================== //
    		
		switch($m)
		{
			case 1 : $mtri=10;
					 $ytri=$y-1;
					 break;
			case 2 : $mtri=10;
					 $ytri=$y-1;
					 break;
			case 3 : $mtri=12;
					 $ytri=$y-1;
					 break;
			case 4 :
			case 5 :
			case 6 :
			case 7 :
			case 8 :
			case 9 :
			case 10:
			case 11:
			case 12: $mtri=$m-3;
					 $ytri=$y;
					 break;
		}			
   
    // ================ END PERHITUNGAN TRIWULAN ======================= //
	
	*/
   	
	    $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
	
    //$hariini = date("Y-m-d H:i:s");
    //$tstamp = mktime(date('G'),0,0,$m,$d,$y);
    //$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	//$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
	//$tgl_key = date('Y-m-d',$tstamp);
	//$tgl_key2=date('Y-m-d',$tstamp2);
	//$tgl_key3=date('Y-m-d',$tstamp3);

	//print $tgl_key3 . '--' . $tgl_key;
   
    $tpl->assign(array(
		  'VMOD'	=> '?mod=report_rl',
        /*  'D' 		=>  $dp->get_combo_option_date($d),
          'M' 		=>  $dp->get_combo_option_month_long($m),
          'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
		  'D2'		=>  $dp->get_combo_option_date($d2),
		  'M2'		=>  $dp->get_combo_option_month_long($m2),
		  'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
		  's/d'		=> $base->getLang('sampai'),*/
          ));
	
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
    ));	
	
	$sql="SELECT did,name_formal FROM department ORDER BY did";
	$rs=$base->dbquery($sql);
	
	$no=1;
	while(!$rs->EOF)
	{
		$did=$rs->fields['did'];
		
		
		$sql2="SELECT A.regpid,A.reg_date,A.is_discharged,A.pid,A.discharge_date FROM regpatient A WHERE A.current_dept_nr='$did' AND date(A.reg_date) between date('$start') and date('$end')";//))>= '$tgl_key%' AND A.reg_date<='$tgl_key2%'";

		$rs2=$base->dbquery($sql2);
		
		$pasien_awal_tri=0;
		$pasien_masuk=0;
		$pasien_keluar_hdp=0;
		$pasien_keluar_mati=0;
		$jam_kurang_48=0;
		$jam_lebih_48=0;
		$jml_lama_rwt=0;
		
		// variable kelas
		$jum_vip=0;
		$jum_kls_1=0;
		$jum_kls_2=0;
		$jum_kls_3=0;
						
		
		while(!$rs2->EOF)
		{
			$regpid=$rs2->fields['regpid'];
			$pid=$rs2->fields['pid'];
			
			
			//=========================== BEGIN PASIEN KELUAR ========================= //
			
			if($rs2->fields['is_discharged']=='t')
			{
								
				$sqw="SELECT A.is_dead FROM person A WHERE A.pid='$pid'";
				$rw=$base->dbquery($sqw);
				
				if($rw->fields['is_dead']=='f')
					$pasien_keluar_hdp+=1;
				else
				{	
					$sq="SELECT Date(A.reg_date) AS awal,Date(A.discharge_date) AS akhir FROM regpatient A 
					     WHERE A.regpid='$regpid'";
					$rq=$base->dbquery($sq);
				
					// ======================== BEGIN PERHITUNGAN KEMATIAN JAM
				
					$awal=explode('-',$rq->fields['awal']);
					$a2=0;
    				while(list($key2,$val2)=each($awal))
    				{
      					$start_rs[$a2]=$val2; 
						
						if(ereg('^0',$start_rs[$a2]))
							$start_rs[$a2]=substr($start_rs[$a2],1,1);
			
						$a2+=1; 
    				}
				
					$akhir=explode('-',$rq->fields['akhir']);
					$a=0;
    				while(list($key,$val)=each($akhir))
    				{
      					$exp_rs[$a]=$val; 
						
						if(ereg('^0',$exp_rs[$a]))
							$exp_rs[$a]=substr($exp_rs[$a],1,1);
			
						$a+=1; 
    				}
							
				
					$count_awal=$start_rs[2]+($start_rs[1]*30)+($start_rs[0]*365);
					$count_akhir=$exp_rs[2]+($exp_rs[1]*30)+($exp_rs[0]*365);
					
					$jam=$count_akhir-$count_awal;
					
					if($jam<2)
						$jam_kurang_48+=1;
					else
						$jam_lebih_48+=1;
				
					// ======================= END PERHITUNGAN KEMATIAN JAM
				
				}
				
					// ========================= BEIGN JUMLAH LAMA DIRAWAT =====================//
					
					$sqt="SELECT Date(A.reg_date) AS awal_2,Date(A.discharge_date) AS akhir_2 FROM regpatient A WHERE regpid='$regpid'";
					$rt=$base->dbquery($sqt);
					
					$awal=explode('-',$rt->fields['awal_2']);
					$a2=0;
					while(list($key2,$val2)=each($awal))
					{
						$start_rs[$a2]=$val2; 
							
						if(ereg('^0',$start_rs[$a2]))
							$start_rs[$a2]=substr($start_rs[$a2],1,1);
					
						$a2+=1; 
					}
						
					$akhir=explode('-',$rt->fields['akhir_2']);
					$a=0;
					while(list($key,$val)=each($akhir))
					{
						$exp_rs[$a]=$val; 
								
						if(ereg('^0',$exp_rs[$a]))
							$exp_rs[$a]=substr($exp_rs[$a],1,1);
					
						$a+=1; 
					}
									
						
					$count_awal_2=$start_rs[2]+($start_rs[1]*30)+($start_rs[0]*365);
					$count_akhir_2=$exp_rs[2]+($exp_rs[1]*30)+($exp_rs[0]*365);
						
					$counter=$count_akhir_2-$count_awal_2;			
										
					$jml_lama_rwt+=$counter;
					
					// ======================= END JUMLAH LAMA DIRAWAT ===================//
				
					
					
			  //*********************************************************************************************************//
			
					
					// ======================= BEGIN KELAS / RUANGAN =====================//
				
						$sj="SELECT A.req_hcid FROM regpatient A WHERE A.regpid='$regpid'";
						$rj=$base->dbquery($sj);
						$req_hcid=$rj->fields['req_hcid'];
						
							//print $regpid . '=><font color=red>' . $req_hcid . '</font>&nbsp;.......<br>';
						
						if($req_hcid==1 or $req_hcid==2)
							$jum_vip+=1;
						
						if($req_hcid==3)
							$jum_kls_1+=1;
						
						if($req_hcid==4)
							$jum_kls_2+=1;
						
						if($req_hcid==5)
							$jum_kls_3+=1;
						
					// ======================= END KELAS / RUANGAN =======================//
				
			
			}
			
			//=============================== END PASIEN KELUAR ========================//
			
			
			
			$pasien_masuk+=1;
			$rs2->MoveNext();
		
		}
		
		// ========================== BEGIN PERHITUNGAN PASIEN AWAL TRIWULAN =================== //
		
		$sp="SELECT count(A.regpid) AS jml FROM regpatient A WHERE A.current_dept_nr='$did' AND A.reg_date<='$start'";
		$rp=$base->dbquery($sp);
		
		$jum_tri_before=$rp->fields['jml'];
		
		// ========================== END PERHITUNGAN PASIEN AWAL TRIWULAN ================= //
			
		
		$pasien_akhir_tri=($jum_tri_before+$pasien_masuk) - ($pasien_keluar_hdp+$pasien_keluar_mati);
		$jml_hari_perawatan=$jum_vip+$jum_kls_1+$jum_kls_2+$jum_kls_3;
		
			$tpl->assignDynamic('row',array(
				  'v1'	  =>$no,
				  'v2'	  =>$rs->fields['name_formal'],
				  'v3'	  =>($jum_tri_before>=1)?$jum_tri_before:'',
				  'v4'	  =>($pasien_masuk>=1)?$pasien_masuk:'',
				  'v5'	  =>($pasien_keluar_hdp>=1)?$pasien_keluar_hdp:'',
				  'v6'	  =>($jam_kurang_48>=1)?$jam_kurang_48:'',
				  'v7'	  =>($jam_lebih_48>=1)?$jam_lebih_48:'',
				  'v8'	  =>($pasien_keluar_mati>=1)?$pasien_keluar_mati:'',
				  'v9'	  =>($jml_lama_rwt>=1)?$jml_lama_rwt:'',
				  'v10'	  =>($pasien_akhir_tri>=1)?$pasien_akhir_tri:'',
				  'v11'	  =>($jml_hari_perawatan>=1)?$jml_hari_perawatan:'',
				  'v12'	  =>($jum_vip>=1)?$jum_vip:'',
				  'v13'	  =>($jum_kls_1>=1)?$jum_kls_1:'',
				  'v14'	  =>($jum_kls_2>=1)?$jum_kl_2:'',
				  'v15'	  =>($jum_kls_3>=1)?$jum_kls_3:'',
				  'v16'	  =>'',
				  'v17'	  =>$no,
				 ));
     
       		 $tpl->parseConcatDynamic('row');
		
		$no+=1;
		$rs->MoveNext();
		
	}
	$this->info_rs($base, $tpl);
	$tpl->assign(array(
		'Jenis_Pelayanan'=>$base->getlang('JENIS PELAYANAN'),
		'Pasien'=>$base->getlang('Pasien'),
		'Awal'=>$base->getlang('Awal'),
		'Triwulan'=>$base->getlang('Triwulan'),
		'Pasien_Masuk'=>$base->getlang('Pasien Masuk'),
		'Pasien_Keluar_Hidup'=>$base->getlang('Pasien Keluar Hidup'),
		'Pasien_Keluar_Mati'=>$base->getlang('Pasien Keluar Mati'),
		'Jumlah_Lama_Rawat'=>$base->getlang('Jumlah Lama Rawat'),
		'Jam'=>$base->getlang('Jam '),
		'Jumlah'=>$base->getlang('Jumlah'),
		'Pasien'=>$base->getlang('Pasien'),
		'Akhir'=>$base->getlang('Akhir'),
		'Triwulan'=> 'Triwulan',
		'Hari'=>$base->getlang('Hari'),
		'Perawatan'=>$base->getlang('Perawatan'),
		'Rincian_Hari_Perawatan_per_Kelas'=>$base->getlang('Rincian Hari Perawatan Per Kelas'),
		'Kelas_Utama'=>$base->getlang('Kelas Utama'),
		'Tanpa_Kelas'=>$base->getlang('Tanpa Kelas'),
		'Kelas_I'=>$base->getlang('Kelas')." I",
		'Kelas_II'=>$base->getlang('Kelas')." II",
		'Kelas_III'=>$base->getlang('Kelas')." III",
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		#'REPORT_RL'=>$base->getlang('Pelayanan Rawat Inap'),
		'REPORT_RL'=>$base->getlang('Laporan RL1'),
		'Tampil'=>$base->getlang('Tampil'),
		'Pilih Triwulan'=>$base->getlang('Pilih Triwulan'),
		'Tutup'=>$base->getLang('Tutup'),
		
		));
  
  
  	$this->tpl=$tpl;
  }/*}}}*/
  
  //*********************************************************************
  function sub_sensus_harian_kegiatan_igd__($base)/*{{{*/
  {
   	
	$is_excel=$this->get_var('is_excel');
	$dp = new dateparse;
	/*	
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
	*/

	// new by icep 090413
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}else if($is_excel == 2){ //add icep 090413
	   	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_prn.html');   
	}else{
	    $tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    }
    
	
	$tpl->defineDynamicBlock('row');
    
    
	// =========================== BEGIN CONVERT TO EXCEL ======================= //
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_kegiatan_igd";
			$link_excel = "print2.php?mod=sensus_harian_kegiatan_igd";
		  }
		  else
		  {
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		  }

		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  $link_excel .= $add_link;
		  
		 // echo $link_excel;
		 // break;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		   
		  $save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
							  ';
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
	
	
	
	
	// =========================== END CONVERT TO EXCEL ========================= //
	

		/*$d	= $this->get_var('d',date("d"));				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d"));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = mktime(0, 0, 0, $m, $d, $y); 
		$end =  mktime(0, 0, 0, $mm, $dd, $yy); 

    $tpl->assign(array(
		  'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
          'D' 		=>  $dp->get_combo_option_date($d),
          'M' 		=>  $dp->get_combo_option_month_long($m),
          'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
		  'DD'		=> 	$dp->get_combo_option_date($dd),
		  'MM'		=> 	$dp->get_combo_option_month_long($mm),
		  'YY'		=> 	$dp->get_combo_option_year($yy,$yy-5,$yy+5),
          ));*/
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
             'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
        ));
        	
    $sql = "
            select a.regpid,a.reg_date as regdate,to_char(a.reg_date,'HH24:MI:SS') as regtime,
                  a.pid,b.name_real,b.addr_city,b.addr_str1,b.sex,date(b.date_birth) as date_birth,
                  (select z.name_real as dokter from person z
                  where z.pid=a.doctor_id ) as dokter,
                  (select count(pid) as jmlPid from regpatient z
                  where z.pid=a.pid ) as jmlpid,a.reg_reason,a.reg_status
                  ,a.ifirm_id
                  , AGE(cast(cast(b.date_birth as text) as timestamp)) as umur
				  , a.emg_type, a.illnes_category, a.treatment_notes_igd
            from regpatient a
                 INNER JOIN person b ON a.pid=b.pid
            where                            
                 a.pid<>0 and a.current_dept_nr=18 and date(a.reg_date) between  '".$start."' and '".$end."'
            group by
                 a.regpid,a.doctor_id,a.pid,a.pid,b.name_real,b.addr_str1,b.addr_city,
                 b.sex,date(b.date_birth),
                 a.reg_reason,a.reg_status,a.ifirm_id
				 , a.emg_type, a.illnes_category, a.treatment_notes_igd,a.reg_date
			order by a.reg_date
          ";
      //echo $sql;
      //break    
        //$base->db->debug = true;  
     $rs= $base->db->Execute($sql);
 
    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
        $no = 1;
	// kelamin
	$jkl = 0; $jkp = 0;
	// pasien baru atau lama
	$jpb = 0; $jpl = 0;
	// tindakan bedah / non bedah / obgyn / pedriatic
	$jtb = $jtn = $jobg = $jped = $jkebidanan = $jpsikiatrik = $janak = 0;
	// tindak lanjut
	$jtr = 0; $jtp = 0; $jtm = 0; $jsal = 0; $jral = 0; 
	// sebab kasus
	$jsa = 0; $jsb = 0; $jsc = 0; $jsd = 0; $jse = 0;
	// status bayar 
	$s1 = 0; $s2 = 0; $s3 = 0; $s4 = 0;
	// emergency type
	$jet1 = $jet2 = $jet3 = $jet4 = 0;
		
      while(!$rs->EOF) {
      	
      	
      	 //-----
  /*  
    $sql_diagnosa = "select c.icdid,d.icddid from patient_icd c
                     LEFT JOIN icd10 d ON c.icdid=d.icdid
                     where c.regpid =". $rs->fields['regpid'] ;
					 
				select c.icdid,count(d.icddid) from patient_icd c
								 LEFT JOIN icd10 d ON c.icdid=d.icdid
								 where c.regpid in (select a.regpid from regpatient a
			left join person b on (b.pid=a.pid)
			where a.pid=103 and current_dept_nr='18'
			and a.regpid<=439)
			
			and d.icddid=d.icddid
			group by c.icdid				 
					 
                     
    */
	$tes_pid=$rs->fields['pid'];
	$tes_regpid=$rs->fields['regpid'];
	echo $sql_diagnosa = "select c.icdid,d.icddid,count(d.icddid) as sama from patient_icd c
											 LEFT JOIN icd10 d ON c.icdid=d.icdid
											 where c.regpid in (select a.regpid from regpatient a
						left join person b on (b.pid=a.pid)
						where a.pid=$tes_pid and current_dept_nr='18'
						and a.regpid<=$tes_regpid )
						
						and d.icddid=d.icddid
						group by c.icdid,d.icddid";
	$rs_diagnosa= $base->db->Execute($sql_diagnosa);                 
    	//elfan123
		if (!$rs_diagnosa)
		 {	
			$vkbaru = '';
		 	$vklama = '';
		 }
	
	// end elfan123                 
    /*
    d.nama as namaICD10,d.kode,c.icdid,d.icddid,
    
     LEFT JOIN patient_icd c ON a.regpid=c.regpid
                 LEFT JOIN icd10 d ON c.icdid=d.icdid  
    
    */
    
    //------------DIAGNOSA    
		// TULIS DISINI 
		
		$rs_name='';
		$rs_name2='';
		
		while(!$rs_diagnosa->EOF) 
		{
					$icdid2=$rs_diagnosa->fields['icdid'];
					
					if($icdid2!='')
					{
						$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
						$rs_name.=$base->dbGetOne($sqname2) . ' <br> <br> ';
					}
					else
						$rs_name.=' --- ';
							
					$icddid3=$rs_diagnosa->fields['icddid'];
					
					if($icddid3!='')
					{
						$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
						$rs_name2.=$base->dbGetOne($sqname3) . '<br> <br>' ;

					}
					else
						$rs_name2.=' <br> <br> ';	
						
		
										//elfan lagi mang
		if($rs_diagnosa->fields['sama'] > 1) {
          $vklama = 'V';
		  		$vkbaru = '';
	  			//$jpl += 1;
        } else {
          $vkbaru = 'V';
		  		$vklama = '';
	  			//$jpb += 1;
        }
			
			//end elfan lagi mang						
						
						
				$rs_diagnosa->moveNext();		
		}
		
		//----------END DIAGNOSA
      	
      	
      	
	// kelamin
        if($rs->fields['sex'] == 'm') {
          $vl = 'V';
		  		$vp = '';
	  			$jkl += 1;
        } else {
          $vp = 'V';
		  		$vl = '';
	  			$jkp += 1;
        }
	
	// pasien baru atau lama
        if($rs->fields['jmlpid'] > 1) {
          $vlama = 'V';
		  		$vbaru = '';
	  			$jpl += 1;
        } else {
          $vbaru = 'V';
		  		$vlama = '';
	  			$jpb += 1;
        }

	
	// tindakan ( belum selesai )
	
	// tindak lanjut
		if($rs->fields['reg_status'] == 'inpatient') {
			$vtlr = 'V';
			$vtlm = '';
			$vtlp = '';
			$vsal = '';
			$vral = '';
			$jtr += 1;
		} elseif($rs->fields['reg_status'] == 'normal') {
			$vtlp = 'V';
			$vtlr = '';
			$vtlm = '';
			$vsal = '';
			$vral = '';
			$jtp += 1;
		} elseif($rs->fields['reg_status'] == 'dead') {
			$vtlm = 'V';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = '';
			$jtm += 1;
		} elseif($rs->fields['reg_status'] == 'refusal') {
			$vtlp = '';
			$vtlr = '';
			$vtlm = '';
			$vsal = 'V';
			$vral = '';
			$jsal += 1;
		} elseif($rs->fields['reg_status'] == 'referral') {
			$vtlm = '';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = 'V';
			$jral += 1;
		}
		    
		    
		      $a = '';
					$b = '';
					$c = '';
					$da = '';
					$e = '';
					
	// sebab kasus
        if($rs->fields['reg_reason'] == 1) {
      		$a = 'V';
					$b = '';
					$c = '';
					$da = '';
					$e = '';
	  			
	  			$jsa += 1;
        } elseif($rs->fields['reg_reason'] == 2) {
		      $a = '';
					$b = 'V';
					$c = '';
					$da = '';
					$e = '';
			  	$jsb += 1;
        } elseif($rs->fields['reg_reason'] == 3) {
		      $a = '';
					$b = '';
					$c = 'V';
					$da = '';
					$e = '';
		  		$jsc += 1;
        } elseif($rs->fields['reg_reason'] == 4) {
		      $a = '';
					$b = '';
					$c = '';
					$da = 'V';
					$e = '';
		  		$jsd += 1;
        } elseif($rs->fields['reg_reason'] == 5) {
		      $jse++;
		      $a = '';
					$b = '';
					$c = '';
					$da = '';
					$e = 'V';
			  
        }

		// status bayar ( belum selesai )
		if($rs->fields['ifirm_id'] == '') {
			$satu = 'V';
			$dua = '';
			$tiga = '';
			$empat = '';
			$s1 += 1;
		} else {
			$sqi = "select ifirm_id, is_penjamin, is_askes from insurance_firm where ifirm_id = ".$rs->fields['ifirm_id'];		      
			$ri = $base->dbQuery($sqi);
			if($ri->fields['is_askes'] == 't') {
				$satu = '';
				$dua = 'V';
				$tiga = '';
				$empat = '';
				$s2 += 1;
			}
			if($ri->fields['ifirm_id'] == 354) {
				$satu = '';
				$dua = '';
				$tiga = 'V';
				$empat = '';
				$s3 += 1;
				echo 's3' . $s3;
			}
			if($ri->fields['ifirm_id'] == 1915) {
				$satu = '';
				$dua = '';
				$tiga = '';
				$empat = 'V';
				$s4 += 1;
			}
		}
		
		// bedah / non bedah / obgyn / pedriatic
    
		if($rs->fields['illnes_category']==1) {
			$vbdh = 'V';
			$vnbdh = '';
			//$vobg = '';
      //$vped = '';
      $vkebidanan = '';
      $vpsikiatrik = '';
      $vanak = '';
			$jtb += 1;
		} elseif($rs->fields['illnes_category']==2) {
			$vbdh = '';
			$vnbdh = 'V';
			//$vobg = '';
			//$vped = '';
      $vkebidanan = '';
      $vpsikiatrik = '';
      $vanak = '';
			$jtn += 1;
		}
		elseif($rs->fields['illnes_category']==3) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = 'V';
			//$vped = '';
      $vkebidanan = 'V';
      $vpsikiatrik = '';
      $vanak = '';
			$jkebidanan += 1;
		} elseif($rs->fields['illnes_category']==4) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = '';
			//$vped = 'V';
      $vkebidanan = '';
      $vpsikiatrik = 'V';
      $vanak = '';
			$jpsikiatrik += 1;
		} elseif($rs->fields['illnes_category']==5) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = '';
			//$vped = 'V';
      $vkebidanan = '';
      $vpsikiatrik = '';
      $vanak = 'V';
			$janak += 1;
		}
    
    
   
		
		// emg_type

		if(strtolower($rs->fields['emg_type'])=='tidak darurat') {
			$vet1 = 'V';
			$vet2 = '';
			$vet3 = '';
			$vet4 = '';
			$jet1++;
		} elseif(strtolower($rs->fields['emg_type'])=='darurat') {
			$vet1 = '';
			$vet2 = 'V';
			$vet3 = '';
			$vet4 = '';
			$jet2++;
		} /*elseif($rs->fields['emg_type']==3) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = 'V';
			$vet4 = '';
			$jet3++;
			
		} elseif($rs->fields['emg_type']==4) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = '';
			$vet4 = 'V';
			$jet4++;
		}*/
		
        $tpl->assignDynamic('row',array(
              'VNO'   => $no++,
	      			'bgc'   => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'VPID'  => $this->get_medical_record_id($rs->fields['pid']),
              'VDOCTOR' => $rs->fields['dokter'],
              'VNAMA' => $rs->fields['name_real'],
              'VL'    => $vl,
              'VP'    => $vp,
              'VUMUR' => str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
              'VDIAGNOSA' => $rs_name,//$rs->fields['namaicd10'],
              'VICDX'     => $rs_name2,//$rs->fields['kode'],
              'VBARU'     => $vbaru,
              'VLAMA'     => $vlama,
			  //elfan tambah lagi
			  'VKBARU'     => $vkbaru,
              'VKLAMA'     => $vklama,
			  
			  //end elfan tambah lagi
			  
              'VBDH'      => $vbdh,
              'VNBDH'     => $vnbdh,
			  			'VOBG'      => $vobg,
              'VPED'     => $vped,
              'VKEBIDANAN'  => $vkebidanan,
              'VPSIKIATRIK' => $vpsikiatrik,
              'VANAK'   => $vanak,
              'VTLR'        => $vtlr,
              'VTLP'        => $vtlp,
              'VTLM'        => $vtlm,
			  
			 			 'VSAL'		=> $vsal,
			  			'VRAL'		=> $vral,
			  
			  			'VREGDATE'	=>  $dp->dbtstamp2string($rs->fields['regdate']),
			  			'VREGTIME'	=>  $rs->fields['regtime'],
			  
			  			'VALM'		=>$rs->fields['addr_str1'],
			  			'Vwil'		=>$rs->fields['addr_city'],
              'A'         => $a,
              'B'         => $b,
              'C'         => $c,
              'D'         => $da,
              'E'         => $e,
              '1'         => $satu,
              '2'         => $dua,
              '3'         => $tiga,
              '4'         => $empat,
			  
			  			'VET1'         => $vet1,
              'VET2'         => $vet2,
              'VET3'         => $vet3,
              'VET4'         => $vet4,
              'VTIND'         => $rs->fields['treatment_notes_igd'],              
              ));
      
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }


    $tpl->assign(array(
    	'jkl'	=> $jkl,
		'jkp'	=> $jkp,
		'jpb'	=> $jpb,
		'jpl'	=> $jpl,
		'jtb'	=> $jtb,
		'jtn'	=> $jtn,
		'obg'	=> $jobg,
		'ped'	=> $jped,
    'jkebidanan'  => $jkebidanan,
    'jpsikiatrik' => $jpsikiatrik,
    'janak' => $janak,
		'jtr'	=> $jtr,
		'jtp'	=> $jtp,
		'jtm'	=> $jtm,
		'jsal'	=> $jsal,
		'jral'	=> $jral,
		'jsa'	=> $jsa,
		'jsb'	=> $jsb,
		'jsc'	=> $jsc,
		'jsd'	=> $jsd,
		'jse'	=> $jse,
		's1'	=> $s1,
		's2'	=> $s2,
		's3'	=> $s3,
		's4'	=> $s4,
		'JET1'	=> $jet1,
		'JET2'	=> $jet2,
		'JET3'	=> $jet3,
		'JET4'	=> $jet4,
    		));


    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'SENSUS_HARIAN_KEGIATAN_IGD'=>$base->getlang('Sensus Harian Kegiatan IGD'),
		'TANGGAL'=>$base->getlang('TANGGAL'),
		'Tampil'=>$base->getlang('Tampil'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Kelamin'=>$base->getlang('jenis Kelamin'),
		'Umur'=>$base->getlang('Umur'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Pasien'=>$base->getlang('Pasien'),
		'Baru'=>$base->getlang('Baru'),
		'Lama'=>$base->getlang('Lama'),
		'Tindakan'=>$base->getlang('Tindakan'),
		'Tindak_Lanjut'=>$base->getlang('Tindak Lanjut'),
		'Sebab_Kasus'=>$base->getlang('Sebab Kasus'),
		'Status_Bayar'=>$base->getlang('Status Bayar'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'Kecelakan'=>$base->getlang('Kecelakaan'),
		'Kecelakaan_Kerja'=>$base->getlang('Kecelakaan Kerja'),
		'Perkelahian'=>$base->getlang('Perkelahian'),
		'Keracunan'=>$base->getlang('Keracunan'),
		'lain-lain'=>$base->getlang('lain-lain'),
		'Umum'=>$base->getlang('Umum'),
		'Jaminan'=>$base->getlang('Jaminan'),
		'Karyawan'=>$base->getlang('Karyawan'),
		'Ranap'=>$base->getlang('Ranap'),
		'Pulang'=>$base->getlang('Pulang'),
		'Mati'=>$base->getlang('Mati'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'Alamat'=>$base->getlang('Alamat'),
		'L'		=> 'M',
		'P'		=> 'F',
		'Tutup' =>$base->getLang('Tutup'),
		'JUMLAH'	=> $base->getLang('JUMLAH'),
		'WIL'=>$base->getLang('Wilayah'),		
		'Kasus'=>$base->getLang('Kasus'),
		'DATE' => $dp->isodate2string($start)." - ".$dp->isodate2string($end) //add icep 090413	
		));


    $this->tpl = $tpl;
  }/*}}}*/
  
   
  function sub_sensus_harian_kegiatan_igd($base)/*{{{*/
  {
   	
	$is_excel=$this->get_var('is_excel');
	$dp = new dateparse;
	/*	
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    	*/
	//new icep 090413
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}else if($is_excel == 2){ //add icep 090413
	   	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_prn.html');   
	}else{
	    $tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    }
	
	$tpl->defineDynamicBlock('row');
    
    
	// =========================== BEGIN CONVERT TO EXCEL ======================= //
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_kegiatan_igd";
			$link_excel = "print2.php?mod=sensus_harian_kegiatan_igd";
		  }
		  else
		  {
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		  }

		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  $link_excel .= $add_link;
		  
		 // echo $link_excel;
		 // break;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		   
		  $save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
							  ';
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
	
	
	
	
	// =========================== END CONVERT TO EXCEL ========================= //
	

		/*$d	= $this->get_var('d',date("d"));				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d"));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = mktime(0, 0, 0, $m, $d, $y); 
		$end =  mktime(0, 0, 0, $mm, $dd, $yy); 

    $tpl->assign(array(
		  'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
          'D' 		=>  $dp->get_combo_option_date($d),
          'M' 		=>  $dp->get_combo_option_month_long($m),
          'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
		  'DD'		=> 	$dp->get_combo_option_date($dd),
		  'MM'		=> 	$dp->get_combo_option_month_long($mm),
		  'YY'		=> 	$dp->get_combo_option_year($yy,$yy-5,$yy+5),
          ));*/
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
        $end	= $this->get_var('tgl2',date('d-m-Y'));	
        
        
        $pid_dr = $this->get_var('pid_dr');
        $sql="SELECT a.nama,a.pid FROM list_dokter a 
              WHERE a.pid IN (SELECT DISTINCT doctor_id FROM regpatient WHERE current_dept_nr=18)
              ORDER BY a.nama";
		$rs=$base->dbquery($sql);
		$cbdokter = $rs->getMenu2('pid_dr',$pid_dr,true,0,true,'class="textbox" id="pid_dr" ');
		
        $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
        'CBDOKTER'  => $cbdokter,
        'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
        ));
        $addsql = "";
        if($pid_dr!="") $addsql .= " AND a.doctor_id = $pid_dr ";
        	
    $sql = "
            select a.regpid,a.reg_date as regdate,to_char(a.reg_date,'HH24:MI:SS') as regtime,
                  a.pid,b.name_real,b.addr_city,b.addr_str1,b.sex,date(b.date_birth) as date_birth,
                  (d.name_real) as dokter,
                  (select count(pid) as jmlPid from regpatient z
                  where z.pid=a.pid ) as jmlpid,a.reg_reason,a.reg_status
                  ,a.ifirm_id
                  , AGE(cast(cast(b.date_birth as text) as timestamp)) as umur
				  , a.emg_type, a.illnes_category, a.treatment_notes_igd
            from regpatient a
                 INNER JOIN person b ON a.pid=b.pid 
                 INNER JOIN person d ON d.pid=a.doctor_id
            where                            
                 a.pid<>0 and a.current_dept_nr=18 and date(a.reg_date) between  '".$start."' and '".$end."' {$addsql}
            group by
                 a.regpid,a.doctor_id,a.pid,a.pid,b.name_real,b.addr_str1,b.addr_city,d.name_real,
                 b.sex,date(b.date_birth),
                 a.reg_reason,a.reg_status,a.ifirm_id
				 , a.emg_type, a.illnes_category, a.treatment_notes_igd,a.reg_date
			order by d.name_real, a.reg_date
          ";
      //echo $sql;
      //break    
        //$base->db->debug = true;  
     $rs= $base->db->Execute($sql);
 
    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
        $no = 1;
	// kelamin
	$jkl = 0; $jkp = 0;
	// pasien baru atau lama
	$jpb = 0; $jpl = 0;
	// tindakan bedah / non bedah / obgyn / pedriatic
	$jtb = $jtn = $jobg = $jped = $jkebidanan = $jpsikiatrik = $janak = 0;
	// tindak lanjut
	$jtr = 0; $jtp = 0; $jtm = 0; $jsal = 0; $jral = 0; 
	// sebab kasus
	$jsa = 0; $jsb = 0; $jsc = 0; $jsd = 0; $jse = 0;
	// status bayar 
	$s1 = 0; $s2 = 0; $s3 = 0; $s4 = 0;
	// emergency type
	$jet1 = $jet2 = $jet3 = $jet4 = 0;
		
        
    $xpb = $xpl = $xkb = $xkl = $xbdh = $xnbdh = $xbid = $xpsi = $xanak = $xranap = $xpulang = $xmati = 
    $xref = $xrefr = $xcma = $xcmb = $xcmc = $xcmd = $xcme = $xet1 = $xet2 = $xtreat = $xps1 = $xps2 = $xps3 = 0;
     
    while(!$rs->EOF) 
    {
        //header group dokter
        if($nmdr!=$rs->fields['dokter']){
            $jmldr = "";
            if($no!=1){
                $jmldr = "<tr><td colspan='7' style='text-align:right;'><strong>Total Per Dokter</strong></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjkl</td>   
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjkp</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjpb</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjpl</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjtb</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjtn</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjkebidanan</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjpsikiatrik</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjanak</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjtr</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjtp</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjtm</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjsal</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjral</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjsa</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjsb</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjsc</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjsd</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjse</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjet1</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xjet2</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'></td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xs1</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xs2</td>
                              <td style='border-top:#000 solid 2px;text-align:center;'>$xs3</td>
                          </tr>";    
            }
            $xjkl = $xjkp = $xjpb = $xjpl = $xjtb = $xjtn = $xjobg = $xjped = $xjkebidanan = $xjpsikiatrik = $xjanak =
            $xjtr = $xjtp = $xjtm = $xjsal = $xjral = $xjsa = $xjsb = $xjsc = $xjsd = $xjse = $xs1 = $xs2 = $xs3 = $xs4 = 
            $xjet1 = $xjet2 = $xjet3 = $xjet4 = 0;
            $grupdr = $jmldr."<tr><td colspan='37'>&nbsp;&nbsp;&nbsp;&nbsp;<strong>".$rs->fields['dokter']."</strong></td></tr>";
        }else{
            $grupdr = "";
        }
        //header jumlah dokter
       
       
        
        $sql_diagnosa = "select c.icdid,d.icddid from patient_icd c
                         LEFT JOIN icd10 d ON c.icdid=d.icdid
                         where c.regpid =". $rs->fields['regpid'] ;
        $rs_diagnosa= $base->db->Execute($sql_diagnosa);                 
        $rs_name='';
		$rs_name2='';
		while(!$rs_diagnosa->EOF) 
		{
            $icdid2=$rs_diagnosa->fields['icdid'];
            
            if($icdid2!='')
            {
                $sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
                $rs_name.=$base->dbGetOne($sqname2) . ' <br> <br> ';
            }
            else
                $rs_name.=' --- ';
            
            $icddid3=$rs_diagnosa->fields['icddid'];
            
            if($icddid3!='')
            {
                $sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
                $rs_name2.=$base->dbGetOne($sqname3) . '<br> <br>' ;
            }
            else
                $rs_name2.=' <br> <br> ';	
			
			//tambhana elfan
			
			$sql_baru_euy ="select c.icdid,count(d.icddid) as sama from patient_icd c
							 LEFT JOIN icd10 d ON c.icdid=d.icdid
							 where c.regpid in (select a.regpid from regpatient a
                			left join person b on (b.pid=a.pid)
                			where a.pid=".$rs->fields['pid']." and current_dept_nr='18'
                			and a.regpid<=".$rs->fields['regpid'].")
                			and d.icddid=d.icddid
                			group by c.icdid";	
			$rs_baru_euy= $base->db->Execute($sql_baru_euy);  
			if($rs_baru_euy->fields['sama'] > 1) {
                $vklama = 'V';
                $vkbaru = '';
                //$jpl += 1;
            } else {
                $vkbaru = 'V';
                $vklama = '';
                //$jpb += 1;
			}
			// end tambahan elfan
			$rs_diagnosa->moveNext();		
        }
		//----------END DIAGNOSA
	    // kelamin
        if($rs->fields['sex'] == 'm') 
        {
            $vl = 'V';
            $vp = '';
            $jkl += 1;
            $xjkl += 1;
        } else {
            $vp = 'V';
            $vl = '';
            $jkp += 1;
            $xjkp += 1;
        }
	
	    // pasien baru atau lama
        if($rs->fields['jmlpid'] > 1) {
            $vlama = 'V';
            $vbaru = '';
            $jpl += 1;
            $xjpl += 1; 
        } else {
            $vbaru = 'V';
            $vlama = '';
            $jpb += 1;
            $xjpb += 1;
        }
	    // tindakan ( belum selesai )
	    // tindak lanjut
		if($rs->fields['reg_status'] == 'inpatient') {
			$vtlr = 'V';
			$vtlm = '';
			$vtlp = '';
			$vsal = '';
			$vral = '';
			$jtr += 1;
            $xjtr += 1;
		} elseif($rs->fields['reg_status'] == 'normal') {
			$vtlp = 'V';
			$vtlr = '';
			$vtlm = '';
			$vsal = '';
			$vral = '';
			$jtp += 1;
            $xjtp += 1;
		} elseif($rs->fields['reg_status'] == 'dead') {
			$vtlm = 'V';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = '';
			$jtm += 1;
            $xjtm += 1;
		} elseif($rs->fields['reg_status'] == 'refusal') {
			$vtlp = '';
			$vtlr = '';
			$vtlm = '';
			$vsal = 'V';
			$vral = '';
			$jsal += 1;
            $xjsal += 1;
		} elseif($rs->fields['reg_status'] == 'referral') {
			$vtlm = '';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = 'V';
			$jral += 1;
            $xjral += 1;
		}
        $a = '';
        $b = '';
        $c = '';
        $da = '';
        $e = '';
        
        // sebab kasus
        if($rs->fields['reg_reason'] == 1) {
      		$a = 'V';
            $b = '';
            $c = '';
            $da = '';
            $e = '';
            $jsa += 1;
            $xjsa += 1;
        } elseif($rs->fields['reg_reason'] == 2) {
		    $a = '';
            $b = 'V';
            $c = '';
            $da = '';
            $e = '';
            $jsb += 1;
            $xjsb += 1;
        } elseif($rs->fields['reg_reason'] == 3) {
            $a = '';
            $b = '';
            $c = 'V';
            $da = '';
            $e = '';
            $jsc += 1;
            $xjsc += 1;
        } elseif($rs->fields['reg_reason'] == 4) {
            $a = '';
            $b = '';
            $c = '';
            $da = 'V';
            $e = '';
            $jsd += 1;
            $xjsd += 1;
        } elseif($rs->fields['reg_reason'] == 6) {
            $a = '';
            $b = '';
            $c = '';
            $da = '';
            $e = 'V';
            $jse += 1;
            $xjse += 1;
        }
		// status bayar ( belum selesai )
        //echo $rs->fields['ifirm_id'].'- '.$rs->fields['name_real']."<br>";
		if($rs->fields['ifirm_id'] == '') {
			$satu = 'V';
			$dua = '';
			$tiga = '';
			$empat = '';
			$s1 += 1;
            $xs1 += 1;
		} else {
            if($rs->fields['ifirm_id'] <> 6192) {
                $satu = '';
                $dua = 'V';
                $tiga = '';
                $empat = '';
                $s2 += 1;
                $xs2 += 1;
                //echo 's2' . $s2;
            }
            else
            {
                $satu = '';
                $dua = '';
                $tiga = 'V';
                $empat = '';
                $s3 += 1;
                $xs3 += 1;
            }		
        }
		// bedah / non bedah / obgyn / pedriatic
		if($rs->fields['illnes_category']==1) {
            $vbdh = 'V';
            $vnbdh = '';
            //$vobg = '';
            //$vped = '';
            $vkebidanan = '';
            $vpsikiatrik = '';
            $vanak = '';
			$jtb += 1;
            $xjtb += 1;
		} elseif($rs->fields['illnes_category']==2) {
			$vbdh = '';
			$vnbdh = 'V';
			//$vobg = '';
			//$vped = '';
            $vkebidanan = '';
            $vpsikiatrik = '';
            $vanak = '';
			$jtn += 1;
            $xjtn += 1;
		}
		elseif($rs->fields['illnes_category']==3) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = 'V';
			//$vped = '';
            $vkebidanan = 'V';
            $vpsikiatrik = '';
            $vanak = '';
			$jkebidanan += 1;
            $xjkebidanan += 1;
		} elseif($rs->fields['illnes_category']==4) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = '';
			//$vped = 'V';
            $vkebidanan = '';
            $vpsikiatrik = 'V';
            $vanak = '';
			$jpsikiatrik += 1;
            $xjpsikiatrik += 1;
		} elseif($rs->fields['illnes_category']==5) {
			$vbdh = '';
			$vnbdh = '';
			//$vobg = '';
			//$vped = 'V';
            $vkebidanan = '';
            $vpsikiatrik = '';
            $vanak = 'V';
			$janak += 1;
            $xjanak += 1;
		}
		// emg_type
		if(strtolower($rs->fields['emg_type'])=='tidak darurat') {
			$vet1 = 'V';
			$vet2 = '';
			$vet3 = '';
			$vet4 = '';
			$jet1 += 1;
            $xjet1 += 1;
		} elseif(strtolower($rs->fields['emg_type'])=='darurat') {
			$vet1 = '';
			$vet2 = 'V';
			$vet3 = '';
			$vet4 = '';
			$jet2 += 1;
            $xjet2 += 1;
		} /*elseif($rs->fields['emg_type']==3) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = 'V';
			$vet4 = '';
			$jet3++;
			
		} elseif($rs->fields['emg_type']==4) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = '';
			$vet4 = 'V';
			$jet4++;
		}*/
        
        
    
        $tpl->assignDynamic('row',array(
        'GRUPDR'    => $grupdr,
        
        'VNO'   => $no++,
        'bgc'   => ($no%2==1)?'#FFFFFF':'#F5F5F5',
        'VPID'  => $this->get_medical_record_id($rs->fields['pid']),
        'VDOCTOR' => $rs->fields['dokter'],
        'VNAMA' => $rs->fields['name_real'],
        'VL'    => $vl,
        'VP'    => $vp,
        'VUMUR' => str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
        'VDIAGNOSA' => $rs_name,//$rs->fields['namaicd10'],
        'VICDX'     => $rs_name2,//$rs->fields['kode'],
        'VBARU'     => $vbaru,
        'VLAMA'     => $vlama,
        'VBDH'      => $vbdh,
        'VNBDH'     => $vnbdh,
        'VOBG'      => $vobg,
        'VPED'     => $vped,
        'VKEBIDANAN'  => $vkebidanan,
        'VPSIKIATRIK' => $vpsikiatrik,
        'VANAK'   => $vanak,
        'VTLR'        => $vtlr,
        'VTLP'        => $vtlp,
        'VTLM'        => $vtlm,
        
        'VSAL'		=> $vsal,
        'VRAL'		=> $vral,
        
        'VREGDATE'	=>  $dp->dbtstamp2string($rs->fields['regdate']),
        'VREGTIME'	=>  $rs->fields['regtime'],
        
        'VALM'		=>$rs->fields['addr_str1'],
        'Vwil'		=>$rs->fields['addr_city'],
        'A'         => $a,
        'B'         => $b,
        'C'         => $c,
        'D'         => $da,
        'E'         => $e,
        '1'         => $satu,
        '2'         => $dua,
        '3'         => $tiga,
        '4'         => $empat,
        
        'VET1'         => $vet1,
        'VET2'         => $vet2,
        'VET3'         => $vet3,
        'VET4'         => $vet4,
        'VTIND'         => $rs->fields['treatment_notes_igd'],
        //elfan tambah lagi
        'VKBARU'     => $vkbaru,
        'VKLAMA'     => $vklama,
        //end elfan tambah lagi           
        ));
        $nmdr=$rs->fields['dokter'];
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }
    $jmldr = "<tr><td colspan='7' style='text-align:right;'><strong>Total Per Dokter</strong></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjkl</td>   
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjkp</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjpb</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjpl</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjtb</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjtn</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjkebidanan</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjpsikiatrik</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjanak</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjtr</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjtp</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjtm</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjsal</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjral</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjsa</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjsb</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjsc</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjsd</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjse</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjet1</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xjet2</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'></td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xs1</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xs2</td>
                  <td style='border-top:#000 solid 2px;text-align:center;'>$xs3</td>
              </tr>";
    $tpl->assign(array(
    'TOTDR' => $jmldr,
    'jkl'	=> $jkl,
    'jkp'	=> $jkp,
    'jpb'	=> $jpb,
    'jpl'	=> $jpl,
    'jtb'	=> $jtb,
    'jtn'	=> $jtn,
    'obg'	=> $jobg,
    'ped'	=> $jped,
    'jkebidanan'  => $jkebidanan,
    'jpsikiatrik' => $jpsikiatrik,
    'janak' => $janak,
    'jtr'	=> $jtr,
    'jtp'	=> $jtp,
    'jtm'	=> $jtm,
    'jsal'	=> $jsal,
    'jral'	=> $jral,
    'jsa'	=> $jsa,
    'jsb'	=> $jsb,
    'jsc'	=> $jsc,
    'jsd'	=> $jsd,
    'jse'	=> $jse,
    's1'	=> $s1,
    's2'	=> $s2,
    's3'	=> $s3,
    's4'	=> $s4,
    'JET1'	=> $jet1,
    'JET2'	=> $jet2,
    'JET3'	=> $jet3,
    'JET4'	=> $jet4,
    ));


    $this->info_rs($base, $tpl);
	$tpl->assign(array(
    'No'=>$base->getlang('No'),
    'SENSUS_HARIAN_KEGIATAN_IGD'=>$base->getlang('Sensus Harian Kegiatan IGD'),
    'TANGGAL'=>$base->getlang('TANGGAL'),
    'Tampil'=>$base->getlang('Tampil'),
    'No RM'=>$base->getlang('No. RM'),
    'Nama_Pasien'=>$base->getlang('Nama Pasien'),
    'Kelamin'=>$base->getlang('jenis Kelamin'),
    'Umur'=>$base->getlang('Umur'),
    'Diagnosa'=>$base->getlang('Diagnosa'),
    'Pasien'=>$base->getlang('Pasien'),
    'Baru'=>$base->getlang('Baru'),
    'Lama'=>$base->getlang('Lama'),
    'Tindakan'=>$base->getlang('Tindakan'),
    'Tindak_Lanjut'=>$base->getlang('Tindak Lanjut'),
    'Sebab_Kasus'=>$base->getlang('Sebab Kasus'),
    'Status_Bayar'=>$base->getlang('Status Bayar'),
    'Keterangan'=>$base->getlang('Keterangan'),
    'Kecelakan'=>$base->getlang('Kecelakaan'),
    'Kecelakaan_Kerja'=>$base->getlang('Kecelakaan Kerja'),
    'Perkelahian'=>$base->getlang('Perkelahian'),
    'Keracunan'=>$base->getlang('Keracunan'),
    'lain-lain'=>$base->getlang('lain-lain'),
    'Umum'=>$base->getlang('Umum'),
    'Jaminan'=>$base->getlang('Jaminan'),
    'Karyawan'=>$base->getlang('Karyawan'),
    'Ranap'=>$base->getlang('Ranap'),
    'Pulang'=>$base->getlang('Pulang'),
    'Mati'=>$base->getlang('Mati'),
    //'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
    'Alamat'=>$base->getlang('Alamat'),
    'L'		=> 'M',
    'P'		=> 'F',
    'Tutup' =>$base->getLang('Tutup'),
    'JUMLAH'	=> $base->getLang('JUMLAH'),
    'WIL'=>$base->getLang('Wilayah'),	
    'Kasus'=>$base->getLang('Kasus'),	
    'DATE' => $dp->isodate2string($start)." - ".$dp->isodate2string($end) //add icep 090413
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  //----------------------------------------------------------------
  
  function sub_sensus_harian_kegiatan_igd_origin_feb_2009_($base)/*{{{*/
  {
   	
	$is_excel=$this->get_var('is_excel');
	$dp = new dateparse;
	
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    
	
	$tpl->defineDynamicBlock('row');
    
    
	// =========================== BEGIN CONVERT TO EXCEL ======================= //
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_kegiatan_igd";
			$link_excel = "print2.php?mod=sensus_harian_kegiatan_igd";
		  }
		  else
		  {
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		  }

		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  $link_excel .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		   
		  $save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
							  ';
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
	
	
	
	
	// =========================== END CONVERT TO EXCEL ========================= //
	

		$d	= $this->get_var('d',date("d"));				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d"));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
						
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range)
		$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); 
		
		
		$start = mktime(0, 0, 0, $m, $d, $y); 
		$end =  mktime(0, 0, 0, $mm, $dd, $yy); 

    $tpl->assign(array(
		  'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
          'D' 		=>  $dp->get_combo_option_date($d),
          'M' 		=>  $dp->get_combo_option_month_long($m),
          'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
		  'DD'		=> 	$dp->get_combo_option_date($dd),
		  'MM'		=> 	$dp->get_combo_option_month_long($mm),
		  'YY'		=> 	$dp->get_combo_option_year($yy,$yy-5,$yy+5),
          ));

    $sql = "
            select a.reg_date as regdate,
                  a.pid,b.name_real,b.addr_city,b.addr_str1,b.sex,date(b.date_birth) as date_birth,
                  d.nama as namaICD10,d.kode,c.icdid,d.icddid,
                  (select count(pid) as jmlPid from regpatient z
                  where z.pid=a.pid ) as jmlpid,a.reg_reason,a.reg_status
                  ,a.ifirm_id,c.is_bedah
                  , AGE(cast(cast(b.date_birth as text) as timestamp)) as umur
				  , a.emg_type, a.illnes_category, a.treatment_notes_igd
            from regpatient a
                 INNER JOIN person b ON a.pid=b.pid
                 LEFT JOIN patient_icd c ON a.regpid=c.regpid
                 LEFT JOIN icd10 d ON c.icdid=d.icdid                       
            where                            
                 a.pid<>0 and a.current_dept_nr=18 and date(a.reg_date) between  '".date('d-m-y',$start)."' and '".date('d-m-y',$end)."'
            group by
                 a.pid,a.pid,b.name_real,b.addr_str1,c.icdid,b.addr_city,
                 b.sex,date(b.date_birth),d.nama,d.kode,d.icddid,
                 a.reg_reason,a.reg_status,a.ifirm_id,c.is_bedah
				 , a.emg_type, a.illnes_category, a.treatment_notes_igd,a.reg_date
			order by a.reg_date
          ";
     $rs= $base->db->Execute($sql);
 
    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
        $no = 1;
	// kelamin
	$jkl = 0; $jkp = 0;
	// pasien baru atau lama
	$jpb = 0; $jpl = 0;
	// tindakan bedah / non bedah / obgyn / pedriatic
	$jtb = 0; $jtn = 0; $jobg = 0; $jped = 0;
	// tindak lanjut
	$jtr = 0; $jtp = 0; $jtm = 0; $jsal = 0; $jral = 0; 
	// sebab kasus
	$jsa = 0; $jsb = 0; $jsc = 0; $jsd = 0;
	// status bayar 
	$s1 = 0; $s2 = 0; $s3 = 0; $s4 = 0;
	// emergency type
	$jet1 = $jet2 = $jet3 = $jet4 = 0;
		
      while(!$rs->EOF) {
	// kelamin
        if($rs->fields['sex'] == 'm') {
          $vl = 'V';
		  $vp = '';
	  $jkl += 1;
        } else {
          $vp = 'V';
		  $vl = '';
	  $jkp += 1;
        }
	// pasien baru atau lama
        if($rs->fields['jmlpid'] > 1) {
          $vlama = 'V';
		  $vbaru = '';
	  $jpl += 1;
        } else {
          $vbaru = 'V';
		  $vlama = '';
	  $jpb += 1;
        }
	// tindakan ( belum selesai )
	
	// tindak lanjut
		if($rs->fields['reg_status'] == 'inpatient') {
			$vtlr = 'V';
			$vtlm = '';
			$vtlp = '';
			$vsal = '';
			$vral = '';
			$jtr += 1;
		} elseif($rs->fields['reg_status'] == 'normal') {
			$vtlp = 'V';
			$vtlr = '';
			$vtlm = '';
			$vsal = '';
			$vral = '';
			$jtp += 1;
		} elseif($rs->fields['reg_status'] == 'dead') {
			$vtlm = 'V';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = '';
			$jtm += 1;
		} elseif($rs->fields['reg_status'] == 'refusal') {
			$vtlp = '';
			$vtlr = '';
			$vtlm = '';
			$vsal = 'V';
			$vral = '';
			$jsal += 1;
		} elseif($rs->fields['reg_status'] == 'referral') {
			$vtlm = '';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = 'V';
			$jral += 1;
		}
		
	// sebab kasus
        if($rs->fields['reg_reason'] == 1) {
          	$a = 'V';
			$b = '';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsa += 1;
        } elseif($rs->fields['reg_reason'] == 2) {
          	$a = '';
			$b = 'V';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsb += 1;
        } elseif($rs->fields['reg_reason'] == 3) {
          	$a = '';
			$b = '';
			$c = 'V';
			$dd = '';
			$e = '';
	  		$jsc += 1;
        } elseif($rs->fields['reg_reason'] == 4) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = 'V';
			$e = '';
	  		$jsd += 1;
        } elseif($rs->fields['reg_reason'] == 5) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = '';
			$e = 'V';
	  		$jse += 1;
        }

		// status bayar ( belum selesai )
		if($rs->fields['ifirm_id'] == '') {
			$satu = 'V';
			$dua = '';
			$tiga = '';
			$empat = '';
			$s1 += 1;
		} else {
			$sqi = "select ifirm_id, is_penjamin, is_askes from insurance_firm where ifirm_id = ".$rs->fields['ifirm_id'];		      
			$ri = $base->dbQuery($sqi);
			if($ri->fields['is_askes'] == 't') {
				$satu = '';
				$dua = 'V';
				$tiga = '';
				$empat = '';
				$s2 += 1;
			}
			if($ri->fields['ifirm_id'] == 354) {
				$satu = '';
				$dua = '';
				$tiga = 'V';
				$empat = '';
				$s3 += 1;
			}
			if($ri->fields['ifirm_id'] == 1915) {
				$satu = '';
				$dua = '';
				$tiga = '';
				$empat = 'V';
				$s4 += 1;
			}
		}
		
		// bedah / non bedah / obgyn / pedriatic
		if($rs->fields['illnes_category']==1) {
			$vbdh = 'V';
			$vnbdh = '';
			$vobg = '';
			$vped = '';
			$jtb += 1;
		} elseif($rs->fields['illnes_category']==2) {
			$vbdh = '';
			$vnbdh = 'V';
			$vobg = '';
			$vped = '';
			$jtn += 1;
		}
		elseif($rs->fields['illnes_category']==3) {
			$vbdh = '';
			$vnbdh = '';
			$vobg = 'V';
			$vped = '';
			$jobg += 1;
		} else {
			$vbdh = '';
			$vnbdh = '';
			$vobg = '';
			$vped = 'V';
			$jped += 1;
		}
        
		// TULIS DISINI
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
		}
		else
			$rs_name='-';
		
		
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		// emg_type

		if($rs->fields['emg_type']==1) {
			$vet1 = 'V';
			$vet2 = '';
			$vet3 = '';
			$vet4 = '';
			$jet1++;
		} elseif($rs->fields['emg_type']==2) {
			$vet1 = '';
			$vet2 = 'V';
			$vet3 = '';
			$vet4 = '';
			$jet2++;
		} elseif($rs->fields['emg_type']==3) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = 'V';
			$vet4 = '';
			$jet3++;
		} elseif($rs->fields['emg_type']==4) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = '';
			$vet4 = 'V';
			$jet4++;
		}		
		
        $tpl->assignDynamic('row',array(
              'VNO'   => $no++,
	      'bgc'   => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'VPID'  => $this->get_medical_record_id($rs->fields['pid']),
              'VNAMA' => $rs->fields['name_real'],
              'VL'    => $vl,
              'VP'    => $vp,
              'VUMUR' => str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
              'VDIAGNOSA' => $rs_name,//$rs->fields['namaicd10'],
              'VICDX'     => $rs_name2,//$rs->fields['kode'],
              'VBARU'     => $vbaru,
              'VLAMA'     => $vlama,
              'VBDH'      => $vbdh,
              'VNBDH'     => $vnbdh,
			  'VOBG'      => $vobg,
              'VPED'     => $vped,
              'VTLR'        => $vtlr,
              'VTLP'        => $vtlp,
              'VTLM'        => $vtlm,
			  
			  'VSAL'		=> $vsal,
			  'VRAL'		=> $vral,
			  
			  'VREGDATE'	=>  $dp->dbtstamp2string($rs->fields['regdate']),
			  'VREGTIME'	=>  $rs->fields['regdate'],
			  
			  'VALM'		=>$rs->fields['addr_str1'],
			  'Vwil'		=>$rs->fields['addr_city'],
              'A'         => $a,
              'B'         => $b,
              'C'         => $c,
              'D'         => $dd,
              'E'         => $e,
              '1'         => $satu,
              '2'         => $dua,
              '3'         => $tiga,
              '4'         => $empat,
			  
			  'VET1'         => $vet1,
              'VET2'         => $vet2,
              'VET3'         => $vet3,
              'VET4'         => $vet4,
              'VTIND'         => $rs->fields['treatment_notes_igd'],              
              ));
      
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
    	'jkl'	=> $jkl,
		'jkp'	=> $jkp,
		'jpb'	=> $jpb,
		'jpl'	=> $jpl,
		'jtb'	=> $jtb,
		'jtn'	=> $jtn,
		'obg'	=> $jobg,
		'ped'	=> $jped,
		'jtr'	=> $jtr,
		'jtp'	=> $jtp,
		'jtm'	=> $jtm,
		'jsal'	=> $jsal,
		'jral'	=> $jral,
		'jsa'	=> $jsa,
		'jsb'	=> $jsb,
		'jsc'	=> $jsc,
		'jsd'	=> $jsd,
		'jse'	=> $jse,
		's1'	=> $s1,
		's2'	=> $s2,
		's3'	=> $s3,
		's4'	=> $s4,
		'JET1'	=> $jet1,
		'JET2'	=> $jet2,
		'JET3'	=> $jet3,
		'JET4'	=> $jet4,
    		));

echo 'jese ' . $jse;
    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'SENSUS_HARIAN_KEGIATAN_IGD'=>$base->getlang('Sensus Harian kegiatan IGD'),
		'TANGGAL'=>$base->getlang('TANGGAL'),
		'Tampil'=>$base->getlang('Tampil'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Kelamin'=>$base->getlang('jenis Kelamin'),
		'Umur'=>$base->getlang('Umur'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Pasien'=>$base->getlang('Pasien'),
		'Baru'=>$base->getlang('Baru'),
		'Lama'=>$base->getlang('Lama'),
		'Tindakan'=>$base->getlang('Tindakan'),
		'Tindak_Lanjut'=>$base->getlang('Tindak Lanjut'),
		'Sebab_Kasus'=>$base->getlang('Sebab Kasus'),
		'Status_Bayar'=>$base->getlang('Status Bayar'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'Kecelakan'=>$base->getlang('Kecelakaan'),
		'Kecelakaan_Kerja'=>$base->getlang('Kecelakaan Kerja'),
		'Perkelahian'=>$base->getlang('Perkelahian'),
		'Keracunan'=>$base->getlang('Keracunan'),
		'lain-lain'=>$base->getlang('lain-lain'),
		'Umum'=>$base->getlang('Umum'),
		'Jaminan'=>$base->getlang('Jaminan'),
		'Karyawan'=>$base->getlang('Karyawan'),
		'Ranap'=>$base->getlang('Ranap'),
		'Pulang'=>$base->getlang('Pulang'),
		'Mati'=>$base->getlang('Mati'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'Alamat'=>$base->getlang('Alamat'),
		'L'		=> 'M',
		'P'		=> 'F',
		'Tutup' =>$base->getLang('Tutup'),
		'JUMLAH'	=> $base->getLang('JUMLAH'),
		'WIL'=>$base->getLang('Wilayah'),		
		));


    $this->tpl = $tpl;
  }/*}}}*/
  

  function sub_sensus_harian_kegiatan_igd_old($base)/*{{{*/
  {
   	
	$is_excel=$this->get_var('is_excel');
	$dp = new dateparse;
	
  	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_sensus_harian_kegiatan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('sensus_harian_kegiatan_igd.html');
    
	
	$tpl->defineDynamicBlock('row');
    
    
	// =========================== BEGIN CONVERT TO EXCEL ======================= //
	
		  if(!empty($this->P))
		  {
			$arr = $this->P;
			$link = "&mod=sensus_harian_kegiatan_igd";
			$link_excel = "print2.php?mod=sensus_harian_kegiatan_igd";
		  }
		  else
		  {
			$arr = $this->Q;	
			$link_excel = "print2.php?1=1";
		  }

		  foreach($arr as $k => $v)
		  {
			$add_link .= "&".$k."=".$v;
		  }
		  
		  $link .= $add_link;
		  $link_excel .= $add_link;
		  
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		   
		  $save_to_excel = '  
								<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
							  ';
		  
		  $tpl->assign(array(
			'SAVE_TO_EXCEL'	=> $save_to_excel,
		  ));
	  
	
	
	
	
	// =========================== END CONVERT TO EXCEL ========================= //
	
    $d=$this->get_var('d');
    if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
    $hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tgl_key = date('Y-m-d',$tstamp);

    $tpl->assign(array(
			'VMOD'	=> '?mod=sensus_harian_kegiatan_igd',
          'D' =>  $dp->get_combo_option_date($d),
          'M' =>  $dp->get_combo_option_month_long($m),
          'Y' =>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
          ));

    $sql = "
            select
                  a.pid,b.name_real,b.addr_city,b.addr_str1,b.sex,date(b.date_birth) as date_birth,
                  d.nama as namaICD10,d.kode,c.icdid,d.icddid,
                  (select count(pid) as jmlPid from regpatient z
                  where z.pid=a.pid ) as jmlpid,a.reg_reason,a.reg_status
                  ,a.ifirm_id,c.is_bedah
                  , AGE(cast(cast(b.date_birth as text) as timestamp)) as umur
				  , a.emg_type, a.illnes_category, a.treatment_notes_igd
            from regpatient a
                 INNER JOIN person b ON a.pid=b.pid
                 LEFT JOIN patient_icd c ON a.regpid=c.regpid
                 LEFT JOIN icd10 d ON c.icdid=d.icdid                       
            where                            
                 a.pid<>0 and a.current_dept_nr=18 and date(a.reg_date) = '$tgl_key'
            group by
                 a.pid,a.pid,b.name_real,b.addr_str1,c.icdid,b.addr_city,
                 b.sex,date(b.date_birth),d.nama,d.kode,d.icddid,
                 a.reg_reason,a.reg_status,a.ifirm_id,c.is_bedah
				 , a.emg_type, a.illnes_category, a.treatment_notes_igd
          ";
    //echo $sql;
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();

    $p = new TeraNavbar($base);
    $rsn = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if($rs->EOF) {
      $tpl->assign('row','');
    } else {
        $no = 1;
	// kelamin
	$jkl = 0; $jkp = 0;
	// pasien baru atau lama
	$jpb = 0; $jpl = 0;
	// tindakan bedah / non bedah / obgyn / pedriatic
	$jtb = 0; $jtn = 0; $jobg = 0; $jped = 0;
	// tindak lanjut
	$jtr = 0; $jtp = 0; $jtm = 0; $jsal = 0; $jral = 0; 
	// sebab kasus
	$jsa = 0; $jsb = 0; $jsc = 0; $jsd = 0;
	// status bayar 
	$s1 = 0; $s2 = 0; $s3 = 0; $s4 = 0;
	// emergency type
	$jet1 = $jet2 = $jet3 = $jet4 = 0;
		
      while(!$rs->EOF) {
	// kelamin
        if($rs->fields['sex'] == 'm') {
          $vl = 'V';
		  $vp = '';
	  $jkl += 1;
        } else {
          $vp = 'V';
		  $vl = '';
	  $jkp += 1;
        }
	// pasien baru atau lama
        if($rs->fields['jmlpid'] > 1) {
          $vlama = 'V';
		  $vbaru = '';
	  $jpl += 1;
        } else {
          $vbaru = 'V';
		  $vlama = '';
	  $jpb += 1;
        }
	// tindakan ( belum selesai )
	
	// tindak lanjut
		if($rs->fields['reg_status'] == 'inpatient') {
			$vtlr = 'V';
			$vtlm = '';
			$vtlp = '';
			$vsal = '';
			$vral = '';
			$jtr += 1;
		} elseif($rs->fields['reg_status'] == 'normal') {
			$vtlp = 'V';
			$vtlr = '';
			$vtlm = '';
			$vsal = '';
			$vral = '';
			$jtp += 1;
		} elseif($rs->fields['reg_status'] == 'dead') {
			$vtlm = 'V';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = '';
			$jtm += 1;
		} elseif($rs->fields['reg_status'] == 'refusal') {
			$vtlp = '';
			$vtlr = '';
			$vtlm = '';
			$vsal = 'V';
			$vral = '';
			$jsal += 1;
		} elseif($rs->fields['reg_status'] == 'referral') {
			$vtlm = '';
			$vtlp = '';
			$vtlr = '';
			$vsal = '';
			$vral = 'V';
			$jral += 1;
		}
		
	// sebab kasus
        if($rs->fields['reg_reason'] == 1) {
          	$a = 'V';
			$b = '';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsa += 1;
        } elseif($rs->fields['reg_reason'] == 2) {
          	$a = '';
			$b = 'V';
			$c = '';
			$dd = '';
			$e = '';
	  		$jsb += 1;
        } elseif($rs->fields['reg_reason'] == 3) {
          	$a = '';
			$b = '';
			$c = 'V';
			$dd = '';
			$e = '';
	  		$jsc += 1;
        } elseif($rs->fields['reg_reason'] == 4) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = 'V';
			$e = '';
	  		$jsd += 1;
        } elseif($rs->fields['reg_reason'] == 5) {
          	$a = '';
			$b = '';
			$c = '';
			$dd = '';
			$e = 'V';
	  		$jse += 1;
        }

		// status bayar ( belum selesai )
		if($rs->fields['ifirm_id'] == '') {
			$satu = 'V';
			$dua = '';
			$tiga = '';
			$empat = '';
			$s1 += 1;
		} else {
			$sqi = "select ifirm_id, is_penjamin, is_askes from insurance_firm where ifirm_id = ".$rs->fields['ifirm_id'];		      
			$ri = $base->dbQuery($sqi);
			if($ri->fields['is_askes'] == 't') {
				$satu = '';
				$dua = 'V';
				$tiga = '';
				$empat = '';
				$s2 += 1;
			}
			if($ri->fields['ifirm_id'] == 354) {
				$satu = '';
				$dua = '';
				$tiga = 'V';
				$empat = '';
				$s3 += 1;
			}
			if($ri->fields['ifirm_id'] == 1915) {
				$satu = '';
				$dua = '';
				$tiga = '';
				$empat = 'V';
				$s4 += 1;
			}
		}
		
		// bedah / non bedah / obgyn / pedriatic
		if($rs->fields['illnes_category']==1) {
			$vbdh = 'V';
			$vnbdh = '';
			$vobg = '';
			$vped = '';
			$jtb += 1;
		} elseif($rs->fields['illnes_category']==2) {
			$vbdh = '';
			$vnbdh = 'V';
			$vobg = '';
			$vped = '';
			$jtn += 1;
		}
		elseif($rs->fields['illnes_category']==3) {
			$vbdh = '';
			$vnbdh = '';
			$vobg = 'V';
			$vped = '';
			$jobg += 1;
		} else {
			$vbdh = '';
			$vnbdh = '';
			$vobg = '';
			$vped = 'V';
			$jped += 1;
		}
        
		// TULIS DISINI
		$icdid2=$rs->fields['icdid'];
		if($icdid2!='')
		{
			$sqname2="SELECT (A.nama || '/' || A.kode) AS nama FROM icd10 A WHERE A.icdid='$icdid2'";
			$rs_name=$base->dbGetOne($sqname2);
		}
		else
			$rs_name='-';
		
		
		$icddid3=$rs->fields['icddid'];
		if($icddid3!='')
		{
			$sqname3="SELECT A.diagnosa_name FROM icd_diagnosa A WHERE A.icddid='$icddid3'";
			$rs_name2=$base->dbGetOne($sqname3);
		}
		else
			$rs_name2='-';	
		
		// emg_type
		if($rs->fields['emg_type']==1) {
			$vet1 = 'V';
			$vet2 = '';
			$vet3 = '';
			$vet4 = '';
			$jet1++;
		} elseif($rs->fields['emg_type']==2) {
			$vet1 = '';
			$vet2 = 'V';
			$vet3 = '';
			$vet4 = '';
			$jet2++;
		} elseif($rs->fields['emg_type']==3) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = 'V';
			$vet4 = '';
			$jet3++;
		} elseif($rs->fields['emg_type']==4) {
			$vet1 = '';
			$vet2 = '';
			$vet3 = '';
			$vet4 = 'V';
			$jet4++;
		}		
		
        $tpl->assignDynamic('row',array(
              'VNO'   => $no++,
	      'bgc'   => ($no%2==1)?'#FFFFFF':'#F5F5F5',
              'VPID'  => $this->get_medical_record_id($rs->fields['pid']),
              'VNAMA' => $rs->fields['name_real'],
              'VL'    => $vl,
              'VP'    => $vp,
              'VUMUR' => str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
              'VDIAGNOSA' => $rs_name,//$rs->fields['namaicd10'],
              'VICDX'     => $rs_name2,//$rs->fields['kode'],
              'VBARU'     => $vbaru,
              'VLAMA'     => $vlama,
              'VBDH'      => $vbdh,
              'VNBDH'     => $vnbdh,
			  'VOBG'      => $vobg,
              'VPED'     => $vped,
              'VTLR'        => $vtlr,
              'VTLP'        => $vtlp,
              'VTLM'        => $vtlm,
			  
			  'VSAL'		=> $vsal,
			  'VRAL'		=> $vral,
			  
			  'VALM'		=>$rs->fields['addr_str1'],
			  'Vwil'		=>$rs->fields['addr_city'],
              'A'         => $a,
              'B'         => $b,
              'C'         => $c,
              'D'         => $dd,
              'E'         => $e,
              '1'         => $satu,
              '2'         => $dua,
              '3'         => $tiga,
              '4'         => $empat,
			  
			  'VET1'         => $vet1,
              'VET2'         => $vet2,
              'VET3'         => $vet3,
              'VET4'         => $vet4,
              'VTIND'         => $rs->fields['treatment_notes_igd'],              
              ));
      
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $tpl->assign(array(
    	'jkl'	=> $jkl,
		'jkp'	=> $jkp,
		'jpb'	=> $jpb,
		'jpl'	=> $jpl,
		'jtb'	=> $jtb,
		'jtn'	=> $jtn,
		'obg'	=> $jobg,
		'ped'	=> $jped,
		'jtr'	=> $jtr,
		'jtp'	=> $jtp,
		'jtm'	=> $jtm,
		'jsal'	=> $jsal,
		'jral'	=> $jral,
		'jsa'	=> $jsa,
		'jsb'	=> $jsb,
		'jsc'	=> $jsc,
		'jsd'	=> $jsd,
		'jse'	=> $jse,
		's1'	=> $s1,
		's2'	=> $s2,
		's3'	=> $s3,
		's4'	=> $s4,
		'JET1'	=> $jet1,
		'JET2'	=> $jet2,
		'JET3'	=> $jet3,
		'JET4'	=> $jet4,
    		));


    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'SENSUS_HARIAN_KEGIATAN_IGD'=>$base->getlang('Sensus Harian kegiatan IGD'),
		'TANGGAL'=>$base->getlang('TANGGAL'),
		'Tampil'=>$base->getlang('Tampil'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Kelamin'=>$base->getlang('jenis Kelamin'),
		'Umur'=>$base->getlang('Umur'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Pasien'=>$base->getlang('Pasien'),
		'Baru'=>$base->getlang('Baru'),
		'Lama'=>$base->getlang('Lama'),
		'Tindakan'=>$base->getlang('Tindakan'),
		'Tindak_Lanjut'=>$base->getlang('Tindak Lanjut'),
		'Sebab_Kasus'=>$base->getlang('Sebab Kasus'),
		'Status_Bayar'=>$base->getlang('Status Bayar'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'Kecelakan'=>$base->getlang('Kecelakaan'),
		'Kecelakaan_Kerja'=>$base->getlang('Kecelakaan Kerja'),
		'Perkelahian'=>$base->getlang('Perkelahian'),
		'Keracunan'=>$base->getlang('Keracunan'),
		'lain-lain'=>$base->getlang('lain-lain'),
		'Umum'=>$base->getlang('Umum'),
		'Jaminan'=>$base->getlang('Jaminan'),
		'Karyawan'=>$base->getlang('Karyawan'),
		'Ranap'=>$base->getlang('Ranap'),
		'Pulang'=>$base->getlang('Pulang'),
		'Mati'=>$base->getlang('Mati'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'Alamat'=>$base->getlang('Alamat'),
		'L'		=> 'M',
		'P'		=> 'F',
		'Tutup' =>$base->getLang('Tutup'),
		'JUMLAH'	=> $base->getLang('JUMLAH'),
		'WIL'=>$base->getLang('Wilayah'),		
		));


    $this->tpl = $tpl;
  }/*}}}*/
  // ** end by haekal ** //
   
   function sub_sensus_rawatjln_bln($base)/*{{{*/
	 {
    //$awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln_bln.html');
		$tpl->defineDynamicBlock('poli');
    
    $m1=$this->get_var('m',date('m'));
    $m2=$this->get_var('m2',date('m'));
    $y=$this->get_var('y2',date('Y'));
    
    $m2=($m2<$m1)?$m1:$m2;
	  
    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));

    //simulate required data
    $this->Q['d'] = $this->P['d'] = 1;
    $this->Q['d2'] = $this->P['d2'] = $ed;
		$dt = $this->fill_date_options($base,$tpl);
    $real_hp1=$dt['wkt']-$dt['week'];
    
    $a=date ("z", mktime (0,0,0,$m1,1,$y));
		$b=date ("z", mktime (0,0,0,$m2,$ed,$y));
    
    $c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,1+$i,$y))==0)$j++;
    }
		
		$tpl->assign(array(
          'DATE' => date("F", mktime(0,0,0,$m1,1,$y)).' - '.date("F", mktime(0,0,0,$m2,1,$y)).' '.$y,
          ));
    
    //$hp1=$c-$j;
    $hp1 = $real_hp1;
    $hp2=$c;

    $tot_br=$tot_lm=0;

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t'";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$rs->fields['did']}' AND bagian='1' GROUP BY did";
      //print_r($sql);
      $jml=$base->dbquery($sql);
      
      $jml_baru=intval($jml->fields['baru']);
      $jml_lama=intval($jml->fields['lama']);
      
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$mcu}' AND bagian='2' GROUP BY did";
    $jml=$base->dbquery($sql);
    
    $jml_mcu[0]=$jml->fields['baru'];
    $jml_mcu[1]=$jml->fields['lama'];
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
    $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
    
    $sql1="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='t' AND bagian='3' GROUP BY did";
    
    $sql2="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='f' AND bagian='3' GROUP BY did";
    
    $jml1=$base->dbquery($sql1);
    $jml2=$base->dbquery($sql2);
    
    $jml_igd[0]=$jml1->fields['baru'];
    $jml_igd[1]=$jml1->fields['lama'];
    $jml_igd[2]=$jml2->fields['baru'];
    $jml_igd[3]=$jml2->fields['lama'];
    
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
		//end igd/umum/*}}}*/

		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;
    
    $rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
    $lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
    $gizi = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
    $rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
    
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama,did FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND bagian='4' GROUP BY did";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      switch($rs->fields['did'])
      {
        case $rad:
          $jml_jang[0]=$rs->fields['baru'];
          $jml_jang[1]=$rs->fields['lama'];
          break;
        case $lab:
          $jml_jang[2]=$rs->fields['baru'];
          $jml_jang[3]=$rs->fields['lama'];
          break;
        case $gizi:
          $jml_jang[4]=$rs->fields['baru'];
          $jml_jang[5]=$rs->fields['lama'];
          break;
        case $rehab:
          $jml_jang[6]=$rs->fields['baru'];
          $jml_jang[7]=$rs->fields['lama'];
          break;
      }
      $rs->MoveNext();
    }

    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $modify=$base->dbGetOne("SELECT MAX(modify_time) FROM report_static_rj");
    $tpl->assign(array(
			 'SID'		=>MYSID,
       'VUPDATE'   => $dp->dbtstamp2stringlong($modify),
			 ));	
    //$akhir = $this->myutime();
    //$beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/
   
//editan dari sensus_rawatjln_blm
   
function sub_sensus_rawatjln_bln2($base)/*{{{*/
	 {
    //$awal = $this->myutime();
		$dp = new dateparse;
		$tpl = $base->_get_tpl('lap_rawat_jln_bln2.html');
		$tpl->defineDynamicBlock('poli');
    
    $m1=$this->get_var('m',date('m'));
    $m2=$this->get_var('m2',date('m'));
    $y=$this->get_var('y2',date('Y'));
    
    $m2=($m2<$m1)?$m1:$m2;
	  
    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));

    //simulate required data
    $this->Q['d'] = $this->P['d'] = 1;
    $this->Q['d2'] = $this->P['d2'] = $ed;
		$dt = $this->fill_date_options($base,$tpl);
    $real_hp1=$dt['wkt']-$dt['week'];
    
    $a=date ("z", mktime (0,0,0,$m1,1,$y));
		$b=date ("z", mktime (0,0,0,$m2,$ed,$y));
    
    $c=($b-$a)+1;
	  
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,1+$i,$y))==0)$j++;
    }
		
		$tpl->assign(array(
          'DATE' => date("F", mktime(0,0,0,$m1,1,$y)).' - '.date("F", mktime(0,0,0,$m2,1,$y)).' '.$y,
          ));
    
    //$hp1=$c-$j;
    $hp1 = $real_hp1;
    $hp2=$c;

    $tot_br=$tot_lm=0;

		//begin poli/*{{{*/
		$sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t'";
		$rs = $base->dbquery($sql_poli);
		$no='1';
    while (!$rs->EOF)
    {
      $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$rs->fields['did']}' AND bagian='1' GROUP BY did";
		if($no=='1') echo $sql;
      //print_r($sql);
      $jml=$base->dbquery($sql);
      
      $jml_baru=intval($jml->fields['baru']);
      $jml_lama=intval($jml->fields['lama']);
      
      $ado=$this->_get_ado($jml_baru,$jml_lama,$hp1);
      
      $tot1+=$jml_baru;
      $tot2+=$jml_lama;
      
      $tpl->assignDynamic('poli',array(
            'NO'		=>$no++,
            'VDEPT' =>$rs->fields['name_formal'],
            'V1'		=>$jml_baru,
            'V2'		=>$jml_lama,
            'V6'		=>$ado['all'],
            'V7'		=>$hp1,
            'V8'		=>$ado['adoa'],
            'V9'		=>$ado['adoad'],
            'V10'	  =>$ado['adoapp'],
            ));
      $tpl->parseConcatDynamic('poli');
      $rs->MoveNext();
    }
    //sub total
    $tot_br += $tot1;
    $tot_lm += $tot2;

    $ado=$this->_get_ado($tot1,$tot2,$hp1);
    $tpl->assign(array(
          'VTP1'		=>$tot1,
          'VTP2'		=>$tot2,
          'VTP6'		=>$ado['all'],
          'VTP7'		=>$hp1,
          'VTP8'		=>$ado['adoa'],
          'VTP9'		=>$ado['adoad'],
          'VTP10'	  =>$ado['adoapp'],
          ));
    //end poli/*}}}*/
		
    //begin med cek up/*{{{*/
    $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$mcu}' AND bagian='2' GROUP BY did";
    $jml=$base->dbquery($sql);
    
    $jml_mcu[0]=$jml->fields['baru'];
    $jml_mcu[1]=$jml->fields['lama'];
    
    $ado=$this->_get_ado(intval($jml_mcu[0]),intval($jml_mcu[1]),$hp1);
    
    $tot_br += intval($jml_mcu[0]);
    $tot_lm += intval($jml_mcu[1]);

    $tpl->assign(array(
          'NOII'		=>$no++,
          'V1II'		=>intval($jml_mcu[0]),
          'V2II'		=>intval($jml_mcu[1]),
          'V6II'		=>$ado['all'],
          'V7II'		=>$hp1,
          'V8II'		=>$ado['adoa'],
          'V9II'		=>$ado['adoad'],
          'V10II'	  =>$ado['adoapp'],
          ));	
    //sub total
    $tpl->assign(array(
          'VMC1'		=>intval($jml_mcu[0]),
          'VMC2'		=>intval($jml_mcu[1]),
          'VMC6'		=>$ado['all'],
          'VMC7'		=>$hp1,
          'VMC8'		=>$ado['adoa'],
          'VMC9'		=>$ado['adoad'],
          'VMC10'		=>$ado['adoapp'],
          ));
    //end med cek up/*}}}*/

		//begin igd/umum/*{{{*/
    $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
    
    $sql1="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='t' AND bagian='3' GROUP BY did";
    
    $sql2="SELECT SUM(baru) AS baru,SUM(lama) AS lama FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND did='{$igd}' AND is_rawat='f' AND bagian='3' GROUP BY did";
    
    $jml1=$base->dbquery($sql1);
    $jml2=$base->dbquery($sql2);
    
    $jml_igd[0]=$jml1->fields['baru'];
    $jml_igd[1]=$jml1->fields['lama'];
    $jml_igd[2]=$jml2->fields['baru'];
    $jml_igd[3]=$jml2->fields['lama'];
    
    //rawat baru = $jml_igd[0] || rawat lama = $jml_igd[1] || tdk rawat baru = $jml_igd[2] || tdk rawat lama = $jml_igd[3]
    
    $ado_rwt=$this->_get_ado(intval($jml_igd[0]),intval($jml_igd[1]),$hp2);
    $ado_tdk=$this->_get_ado(intval($jml_igd[2]),intval($jml_igd[3]),$hp2);	
    $ado_all=$this->_get_ado(intval($jml_igd[0])+intval($jml_igd[2]),intval($jml_igd[1])+intval($jml_igd[3]),$hp2);	
    
    $tot_br	+=intval($jml_igd[0])+intval($jml_igd[2]);
    $tot_lm	+=intval($jml_igd[1])+intval($jml_igd[3]);

    $tpl->assign(array(
          'NOIIIA'		=> $no++,
          'V1IIIA'		=> intval($jml_igd[0]),
          'V2IIIA'		=> intval($jml_igd[1]),
          'V6IIIA'		=> $ado_rwt['all'],
          'V7IIIA'		=> $hp2,
          'V8IIIA'		=> $ado_rwt['adoa'],
          'V9IIIA'		=> $ado_rwt['adoad'],
          'V10IIIA'	  => $ado_rwt['adoapp'],
          'NOIIIB'		=> $no++,
          'V1IIIB'		=> intval($jml_igd[2]),
          'V2IIIB'		=> intval($jml_igd[3]),
          'V6IIIB'		=> $ado_tdk['all'],
          'V7IIIB'		=> $hp2,
          'V8IIIB'		=> $ado_tdk['adoa'],
          'V9IIIB'		=> $ado_tdk['adoad'],
          'V10IIIB'	  => $ado_tdk['adoapp'],
          'VUM1'			=> intval($jml_igd[0])+intval($jml_igd[2]),
          'VUM2'			=> intval($jml_igd[1])+intval($jml_igd[3]),
          'VUM6'			=> $ado_all['all'],
          'VUM7'			=> $hp2,
          'VUM8'			=> $ado_all['adoa'],
          'VUM9'			=> $ado_all['adoad'],
          'VUM10'		  => $ado_all['adoapp'],
          ));
		//end igd/umum/*}}}*/

		// jang med/*{{{*/
		$totjangbaru=$totjanglama=$totjangall=0;
    
    $rad = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
    $lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
    $gizi = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
    $rehab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
    
    $sql="SELECT SUM(baru) AS baru,SUM(lama) AS lama,did FROM report_static_rj WHERE bulan>='{$m1}' AND bulan<='{$m2}' 
        AND tahun='{$y}' AND bagian='4' GROUP BY did";
    $rs=$base->dbquery($sql);

    while(!$rs->EOF)
    {
      switch($rs->fields['did'])
      {
        case $rad:
          $jml_jang[0]=$rs->fields['baru'];
          $jml_jang[1]=$rs->fields['lama'];
          break;
        case $lab:
          $jml_jang[2]=$rs->fields['baru'];
          $jml_jang[3]=$rs->fields['lama'];
          break;
        case $gizi:
          $jml_jang[4]=$rs->fields['baru'];
          $jml_jang[5]=$rs->fields['lama'];
          break;
        case $rehab:
          $jml_jang[6]=$rs->fields['baru'];
          $jml_jang[7]=$rs->fields['lama'];
          break;
      }
      $rs->MoveNext();
    }

    //rad baru=$jml_jang[0] || rad lama =$jml_jang[1] 
    //lab baru=$jml_jang[2] || lab lama =$jml_jang[3] 
    //gizi baru=$jml_jang[4] || gizi lama =$jml_jang[5] 
    //rehab baru=$jml_jang[6] || rehab lama =$jml_jang[7] 

    $jangmed=array('A'=>$hp2,'B'=>$hp2,'C'=>$hp2,'D'=>$hp1);
    $jang_br=$jang_lm=$i=0;
    foreach($jangmed as $k=>$v)
    {
      $ado=$this->_get_ado(intval($jml_jang[$i]),intval($jml_jang[$i+1]),$v);
      $tpl->assign(array(
            'NOIV'.$k    => $no++,
            'V1IV'.$k    => intval($jml_jang[$i]),
            'V2IV'.$k    => intval($jml_jang[$i+1]),
            'V6IV'.$k    => $ado['all'],
            'V7IV'.$k    => $v,
            'V8IV'.$k    => $ado['adoa'],
            'V9IV'.$k    => $ado['adoad'],
            'V10IV'.$k   => $ado['adoapp'],
            ));
      $jang_br +=intval($jml_jang[$i]);
      $jang_lm +=intval($jml_jang[$i+1]);
      
      $i=$i+2;
    }
    //sub tot jang med
    $tot_br += $jang_br;
    $tot_lm += $jang_lm;
    
    $ado=$this->_get_ado($jang_br,$jang_lm,$hp2);
    
    $tpl->assign(array(
          'VPM1'		=>$jang_br,
          'VPM2'		=>$jang_lm,
          'VPM6'		=>$ado{'all'},
          'VPM7'		=>$hp2,
          'VPM8'		=>$ado['adoa'],
          'VPM9'		=>$ado['adoad'],
          'VPM10'		=>$ado['adoapp'],
          ));
		//lain2/*}}}*/
    
    //begin jumlah /*{{{*/
    $ado=$this->_get_ado($tot_br,$tot_lm,$hp2);
			
    $tpl->assign(array(
          'VTOT1'		=>$tot_br,
          'VTOT2'		=>$tot_lm,
          'VTOT6'		=>$ado['all'],
          'VTOT7'		=>$hp2,
          'VTOT8'		=>$ado['adoa'],
          'VTOT9'		=>$ado['adoad'],
          'VTOT10'	=>$ado['adoapp'],
          ));
		//end jumlah/*}}}*/
		
    $modify=$base->dbGetOne("SELECT MAX(modify_time) FROM report_static_rj");
    $tpl->assign(array(
			 'SID'		=>MYSID,
       'VUPDATE'   => $dp->dbtstamp2stringlong($modify),
			 ));	
    //$akhir = $this->myutime();

    //$beda = $akhir - $awal;
    //echo "<b>Time required: $beda</b><br>";

		$this->tpl = $tpl;
   }/*}}}*/

   function sub_act_lap_rekap_sts_rj($base)/*{{{*/
   {
     $d=1;
     $d2=date("d");	
    // $m1 = "01";	
     $m=date("m");
     $y=date("Y");
     
     if(($this->get_var('m')!='')&&($this->get_var('y')!=''))//setup
     {
       $m=$this->get_var('m');
       $y=$this->get_var('y');
       $d2=date('t',mktime(0,0,0,$m,1,$y));
     }
       
     $dt= array('start'=>"$y-$m-$d",'end'=>"$y-$m-$d2");
     $tgl_key2 = date('Y-m-d H:i:s');

     
     $sqla=array();
     $i=0;

     //poli/*{{{*/
     $sql_poli="SELECT did,name_formal FROM department WHERE is_sub_dept='t' ORDER BY did";
     $rs = $base->dbquery($sql_poli);
     
     while (!$rs->EOF)
     {
      //$huy="SELECT patient_poli('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')";
      //die($huy);
       $poli=split('[,]',str_replace('{','',
                        $base->dbGetOne("SELECT patient_poli('{$rs->fields['did']}','{$dt['start']}','{$dt['end']}')")));
       $rec=array();
       $rec=array(
           'did'=>$rs->fields['did'],
           'baru'=>intval($poli[0]),
           'lama'=>intval($poli[1]),
           'bagian'=>1,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );
        
       $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$rs->fields['did']}' AND bulan='{$m}' 
                                AND tahun='{$y}'");
       $sql1="SELECT * FROM report_static_rj WHERE did='{$rs->fields['did']}' AND bulan='{$m}' AND tahun='{$y}'";
       $rs1=$base->dbquery($sql1);
       if(empty($restrid))
         $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
       else
         $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
       
       $i++;
       $rs->MoveNext();             
     }
    /*}}}*/

     //MCU/*{{{*/
     $mcu = $base->dbGetOne("SELECT did FROM department WHERE dept_code='mcu'");
     $jml_mcu=split('[,]',str_replace('{','',
           $base->dbGetOne("SELECT patient_poli('{$mcu}','{$dt['start']}','{$dt['end']}')")));
     
     $rec=array();
     $rec=array(
           'did'=>$mcu,
           'baru'=>intval($jml_mcu[0]),
           'lama'=>intval($jml_mcu[1]),
           'bagian'=>2,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$mcu}' AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$mcu}' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     /*}}}*/

     //IGD/*{{{*/
     $igd = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");
     $jml_igd=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_igd('{$dt['start']}','{$dt['end']}')")));
     
     $rec=array();
     $rec=array(
           'did'=>$igd,
           'baru'=>intval($jml_igd[0]),
           'lama'=>intval($jml_igd[1]),
           'bagian'=>3,
           'is_rawat'=>'t',
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$igd}' AND is_rawat='t' 
                              AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$igd}' AND is_rawat='t' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     
     $rec=array();
     $rec=array(
           'did'=>$igd,
           'baru'=>intval($jml_igd[2]),
           'lama'=>intval($jml_igd[3]),
           'bagian'=>3,
           'is_rawat'=>'f',
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

     $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$igd}' AND is_rawat='f' 
                              AND bulan='{$m}' AND tahun='{$y}'");
     
     $sql1="SELECT * FROM report_static_rj WHERE did='{$igd}' AND is_rawat='f' AND bulan='{$m}' AND tahun='{$y}'";
     $rs1=$base->dbquery($sql1);
       
     if(empty($restrid))
       $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
     else
       $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
     $i++;
     /*}}}*/

     //Jang/*{{{*/
     $jang[0] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");
     $jang[1] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
     $jang[2] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
     $jang[3] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rehab'");
     $jml_jang=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_jang_med('{$dt['start']}','{$dt['end']}')")));

     $j=0;
     foreach($jang as $k=>$v)
     {
       $rec=array();
       $rec=array(
           'did'=>$v,
           'baru'=>intval($jml_jang[$j]),
           'lama'=>intval($jml_jang[$j+1]),
           'bagian'=>4,
           'bulan'=>$m,
           'tahun'=>$y,
           'modify_time'=>$tgl_key2,
           );

       $restrid=$base->dbGetOne("SELECT restrid FROM report_static_rj WHERE did='{$v}' AND bulan='{$m}' AND tahun='{$y}'");
       
       $sql1="SELECT * FROM report_static_rj WHERE did='{$v}' AND bulan='{$m}' AND tahun='{$y}'";
       $rs1=$base->dbquery($sql1);
       
       if(empty($restrid))
         $sqla[$i]=$base->db->getInsertSQL($rs1,$rec);
       else
         $sqla[$i]=$base->db->getUpdateSQL($rs1,$rec);
       $i++;
       
       $j=$j+2;
     }
      /*}}}*/

     $ok=true;
     foreach($sqla as $k=>$v)
     {
       if(!$ok)break;
       if($v!='')$ok=$base->dbquery($v);
     }

     if(!$ok)echo '(act_lap_rekap_sts_rj: ERROR BO!!!)';
     else echo '(act_lap_rekap_sts_rj: OK BO !!!)';

   }/*}}}*/

///===========date prinvate===============
   function _get_ado($baru,$lama,$hp)/*{{{*/
   {
     $all     = $baru+$lama;
     $adoa1		= $hp==0?0:(($all)/$hp);
     $adoad1  = $hp==0?0:($baru/$hp);
     $adoapp1	=	$baru==0?0:(($all)/$baru);
     $adoa    = number_format($adoa1, 2, '.', '');
     $adoad   = number_format($adoad1, 2, '.', '');
     $adoapp  = number_format($adoapp1, 2, '.', '');
     return array('all'=>$all, 'adoa'=>$adoa, 'adoad'=>$adoad, 'adoapp'=>$adoapp);
   }/*}}}*/
   
  function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
	
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));

    $d2q= $this->get_var('dq',date('d'));
    $m2q= $this->get_var('mq',date('m'));
    $y2q= $this->get_var('yq',date('Y'));


    $dx = $this->get_var('d',$d2q);
    $mx = $this->get_var('m',$m2q);
    $yx = $this->safe_get_date_var('y',$y2q);



    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    

    $m2q=($m2q<$mx)?$mx:$m2q;
    $d2q=($d2q>date("t",mktime(0,0,0,$m2q,1,$yx)))?date("t",mktime(0,0,0,$m2q,1,$yx)):$d2q;  

    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    



    $optdx  = $dp->get_combo_option_date($dx);
    $optmx  = $dp->get_combo_option_month_long($mx);
    $optyx  = $dp->get_combo_option_year($yx,date('Y')-3,date('Y'));
    $optd2q = $dp->get_combo_option_date($d2q);
    $optm2q = $dp->get_combo_option_month_long($m2q);
    $opty2q = $dp->get_combo_option_year($y2q,date('Y')-3,date('Y'));



    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));


    $tpl->assign(array(
      'DC'   => $optdx,
      'MC'   => $optmx,
      'YC'   => $optyx,
      'D2W'  => $optd2q,
      'M2W'  => $optm2q,
      'Y2W'  => $opty2q,
      'ddw'  => $dx,
      'mmw'  => $mx,
      'yyw'  => $yx,
      'dd2w' => $d2q,
      'mm2w' => $m2q,
      'yy2w' => $y2q,
      'D'   => $optd,
      'M'   => $optm,
      'Y'   => $opty,
      'D2'  => $optd2,
      'M2'  => $optm2,
      'Y2'  => $opty2,
      'dd'  => $d,
      'mm'  => $m,
      'yy'  => $y,
      'dd2' => $d2,
      'mm2' => $m2,
      'yy2' => $y2,
    ));
    $ab=date ("z", mktime (0,0,0,$mx,$dx,$yx));
    $bc=date ("z", mktime (0,0,0,$m2q,$d2q,$y2q));

    if($y2q!=$yx)
      $cd=(((365-$ab)+$bc)+(($y2q-$yx-1)*365))+1;
    else
      $cd=($bc-$ab)+1;
    
    $j=0;
    for($i=0;$i<$cd;$i++)
    {
      if(date('w',mktime (0,0,0,$mx,$dx+$i,$yx))==0)$j++;
    }
      
    return array('startx'=>"$yx-$mx-$dx",'endx'=>"$y2q-$m2q-$d2q",'wkt'=>$cd,'week'=>$j
                  ,'dv'  => $dx
                  ,'mv'  => $mx
                  ,'yv'  => $yx
                  ,'d2g' => $d2q
                  ,'m2g' => $m2q
                  ,'y2g' => $y2q
                  );
				  




    $tpl->assign(array(
      'D'   => $optd,
      'M'   => $optm,
      'Y'   => $opty,
      'D2'  => $optd2,
      'M2'  => $optm2,
      'Y2'  => $opty2,
      'dd'  => $d,
      'mm'  => $m,
      'yy'  => $y,
      'dd2' => $d2,
      'mm2' => $m2,
      'yy2' => $y2,
    ));
    $a=date ("z", mktime (0,0,0,$m,$d,$y));
    $b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
    //$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
    //$week = intval(strftime("%U",$diff));
    
    if($y2!=$y)
      $c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
    else
      $c=($b-$a)+1;
    
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j
                  ,'d'  => $d
                  ,'m'  => $m
                  ,'y'  => $y
                  ,'d2' => $d2
                  ,'m2' => $m2
                  ,'y2' => $y2
                  );
				  
  }/*}}}*/
  
  function fill_date_optionss($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);
    
    $m2=($m2<$m)?$m:$m2;
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
    
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month_long($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-3,date('Y'));
    $optd2 = $dp->get_combo_option_date($d2);
    $optm2 = $dp->get_combo_option_month_long($m2);
    $opty2 = $dp->get_combo_option_year($y2,date('Y')-3,date('Y'));

    $tpl->assign(array(
      'D'   => $optd,
      'M'   => $optm,
      'Y'   => $opty,
      'D2'  => $optd2,
      'M2'  => $optm2,
      'Y2'  => $opty2,
      'dd'  => $d,
      'mm'  => $m,
      'yy'  => $y,
      'dd2' => $d2,
      'mm2' => $m2,
      'yy2' => $y2,
    ));
    $a=date ("z", mktime (0,0,0,$m,$d,$y));
    $b=date ("z", mktime (0,0,0,$m2,$d2,$y2));
    
    //$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
    //$week = intval(strftime("%U",$diff));
    
    if($y2!=$y)
      $c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
    else
      $c=($b-$a)+1;
    
    $j=0;
    for($i=0;$i<$c;$i++)
    {
      if(date('w',mktime (0,0,0,$m,$d+$i,$y))==0)$j++;
    }
      
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$j
                  ,'d'  => $d
                  ,'m'  => $m
                  ,'y'  => $y
                  ,'d2' => $d2
                  ,'m2' => $m2
                  ,'y2' => $y2
                  );
  }/*}}}*/

	 function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
///==========================
	//======Laporan Perbandingan Data Kinerja Profesional skip_dulu===
	function sub_perb_kinerja_prof($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('rekapitulasi_harian.html');
		$tpl->defineDynamicBlock('row');
        $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_short\'');
		$tpl->assign(array(
            'COMPANY' => $company,
            'TAMPIL'  => $base->getLang('Tampil')
        ));

		$dt = new dateparse;
		$d1=$this->get_var('d1');
		$d2=$this->get_var('d2');		
		$hcid=$this->get_var('hcid');
		$m1=$this->get_var('m1');
		$m2=$this->get_var('m2');
		$y=$this->get_var('y');
		
		if (!$d1) $d1=date("d");
		if (!$d2) $d2=date("d");				
		if (!$m1) $m1=$m2=date("m");
		if (!$y) $y=date("Y");
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d',$tstamp);
		$tstamp = mktime(date('G'),0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d',$tstamp);

		$range=$this->_lama_rawat($tgl_key1,$tgl_key2);
		if ($range<0)
		{
			die("<script language='javascript'>alert('".$base->getLang('Tanggal Ke-1 Lebih Besar dari pada tanggal Ke-2')." !!!');window.location.replace('?mod=perb_kinerja_prof&".MYSID."');</script>");
		}
		
    //untk tgl search
    $tgls = "<select name=\"d1\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d1)."</select>\r\n";
		$tpl->Assign('TGL1',$tgls);
	$tgls = "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";		
		$tpl->Assign('TGL2',$tgls);
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
	$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('TGL',$tgls);
		//utk kelas
    
	$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY roomprefix";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$no=1;
		while (!$rs->EOF)
		{
			$hcid = $rs->fields['hcid'];
			//utk TEMPAT TIDUR
      $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE d.is_del='f' AND c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time)<=date('$tgl_key1') ) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
      $rs_tt = $base->dbquery($sql);
      $vtt=intval($rs_tt->fields['jml_bed']);
			//utk jmlpasien sebelumnya
			$dA=$d1-1;$dB=$d1+1;		 
		 	$tstamp = mktime(date('G'),0,0,$m1,$dA,$y);
	    $tgl_keyA = date('Y-m-d',$tstamp);
		 	$tstamp = mktime(date('G'),0,0,$m1,$dB,$y);
     	$tgl_keyB = date('Y-m-d',$tstamp);
     	$sql = "SELECT a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e WHERE a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid AND date(a.reg_date)<date('$tgl_key1') AND (date(a.discharge_date)>=date('$tgl_key1') OR a.discharge_date IS NULL)
		ORDER BY e.name_real";
     	$rs_p = $base->dbquery($sql);
		 	$jmlpas=0;
		 	while (!$rs_p->EOF)
		 	{
		 	 	$regpid = $rs_p->fields['regpid'];
			 	//cek histori sipasien
			 	$sql = "SELECT a.* FROM patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d WHERE a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=$hcid AND (date(a.exit_date)>date('$tgl_keyB')	OR date(a.exit_date)=date('$tgl_key1'))";
			 	$rs_cek = $base->dbquery($sql);
			 	if (!$rs_cek->EOF)
			 	{
				 	$jmlpas++;
			 	}
			 	else
			 	{
					if (($rs_p->fields['hcid']==$hcid)&&($rs_p->fields['start_booked']<$tgl_key1))
				 	{
					 	$jmlpas++;
				 	}
			 	}			 
				$rs_p->MoveNext();
		 	}
     	$vjmlpsblm=intval($jmlpas);
			
			//pasien masuk rawat
			$vpmsk=$this->_jml_pasien_msk($tgl_key1,$tgl_key2,$hcid,$base);
			$vpnd=$this->_jml_pasien_maskpindahan($tgl_key1,$tgl_key2,$hcid,$base);
			$vjmlmsk=$vpmsk+$vpnd;
			
			//pasien keluar
			$vhdp=$this->_jml_pasien_keluarhidup($tgl_key1,$tgl_key2,$hcid,$base);
			$vdipnd=$this->_jml_pasien_keluardipindahkan($tgl_key1,$tgl_key2,$hcid,$base);
			$vmeninggal=$this->_jml_pasien_keluarmati($tgl_key1,$tgl_key2,$hcid,$base);
			$vjmlklr=$vhdp[0]+$vdipnd[0]+$vmeninggal[0]+$vmeninggal[1];
			
			//Lama Dirawat
			$vlmrwt=$vhdp[1]+$vdipnd[1]+$vmeninggal[2];
			if ($vjmlklr==0)
			{
				$vbor=0;
				$vbto=0;
				$vndr=0;
				$vgdr=0;
				$vtoi=0;
			}
			else
			{
				if ($vjmlklr!=0)
				{
					$vbor=round(($vlmrwt/$vjmlklr),2);
					$vbto=($vtt!=0)?round(($vjmlklr/$vtt),2):0;
					$vndr=round(($vmeninggal[0]/$vjmlklr),2);
					$vgdr=round((($vmeninggal[0]+$vmeninggal[1])/$vjmlklr),2);
					$vtoi= round(((365*$vtt) - intval($vjmlpsblm+$vjmlmsk-$vjmlklr))/$vjmlklr,2);
				}
			}
			$a=date ("z", mktime (0,0,0,$m1,$d1,$y));
			$b=date ("z", mktime (0,0,0,$m2,$d2,$y));
			$c=($b-$a);

			$pkrl_hm=$hp=$los=$inv_tt=0;	
			$pkrl_hm=$vjmlklr-$vdipnd[0];
			$hp=$vjmlmsk-$pkrl_hm;
			$los=($pkrl_hm!=0)?round(($hp/$pkrl_hm),2):0;
			$inv_tt=$c*$vtt;
			
			//Assign ROW
			$tpl->assignDynamic('row',array(
					'VNO'		=>  $no,
    				'VRUANG'	=>  $rs->fields['class_name'],
					'VJMLTT'	=>  $vtt,
					'VJMLPSBLM'	=>	$vjmlpsblm,
					'VPMSK'		=>	$vpmsk,
					'VPND'		=>	$vpnd,
					'VJMLMSK'	=>	$vjmlmsk,
					'VHDP'		=>	$vhdp[0],
					'VDIPND'	=>	$vdipnd[0],
					'VMENK48'	=>	$vmeninggal[0],
					'VMENL48'	=>	$vmeninggal[1],
					'VJMLKLR'	=>	$vjmlklr,
					'VLMRWT'	=>	$vlmrwt,
					'VHP'		=>  $hp,
					'VLOS'		=> $los,
					'VALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'VBOR'		=> ($inv_tt!=0)?round((($hp/$inv_tt)*100),2):'0',
					'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$hp)/$pkrl_hm),2):'0',
					'VBTO'		=> ($vtt!=0)?round(($pkrl_hm/$vtt),2):'0',
					'VNDR'		=> ($pkrl_hm!=0)?round((($vmeninggal[1]/$pkrl_hm)*100),2):'0',
					'VGDR'		=> ($pkrl_hm!=0)?round(((($vmeninggal[1]+$vmeninggal[0])/$pkrl_hm)*100),2):'0',
					));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	//======Sensus Harian Pasien Rawat Inap per-Bulan===
	function sub_sensus_harian_perbulan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('sensus_harian_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TAMPIL',	$base->getLang('Tampil'));
		$dt = new dateparse;		
    $hcid=$this->get_var('hcid');
		if (!$hcid)	$hcid=1;
    $m=$this->get_var('m');
		$y=$this->get_var('y');
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) //tahun kabisat
		{			
			if (intval($m)%2==0)
			{
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else
			{
				$d2=31;
			}				
		}
		else
		{			
			if (intval($m)%2==0)
			{
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else
			{
				$d2=31;
			}
		}
    //aldo
    $hariini = date("Y-m-d H:i:s");		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('BLN',$tgls);
		//utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sql);
    $tpl->assign(array(
    			'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class="textbox"')
          ));
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
   	$tgl_key1 = date('Y-m-d',$tstamp);
		//utk TEMPAT TIDUR
    $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time)<=date('$tgl_key1')) AS jml_bed FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f'";
    $rs_tt = $base->dbquery($sql);
    $jmltt=intval($rs_tt->fields['jml_bed']);
		$tpl->assign('JMLTT',$jmltt);
		$vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;
		for ($i=$d1;$i<=$d2;$i++)
		{
			$tstamp = mktime(date('G'),0,0,$m,$i,$y);
    	$tgl_key1 = date('Y-m-d',$tstamp);
  	  $tstamp = mktime(date('G'),0,0,$m,$i,$y);
	    $tgl_key2 = date('Y-m-d',$tstamp);			
			//utk jmlpasien sebelumnya
			$dA=$i-1;$dB=$i+1;		 
		 	$tstamp = mktime(date('G'),0,0,$m,$dA,$y);
	    $tgl_keyA = date('Y-m-d',$tstamp);
		 	$tstamp = mktime(date('G'),0,0,$m,$dB,$y);
     	$tgl_keyB = date('Y-m-d',$tstamp);
     	$sql = "SELECT a.regpid,a.is_discharged,a.discharge_date,d.start_booked,a.current_bed_nr,b.hcid FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e WHERE a.pid=e.pid AND a.is_inpatient='t' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid AND date(a.reg_date)<date('$tgl_key1') AND (date(a.discharge_date)>=date('$tgl_key1') OR a.discharge_date IS NULL)
ORDER BY e.name_real";
     	$rs_p = $base->dbquery($sql);
		 	$jmlpas=0;
		 	while (!$rs_p->EOF)
		 	{
		 	 	$regpid = $rs_p->fields['regpid'];
			 	//cek histori sipasien
			 	$sql = "SELECT a.* FROM patient_bed_usage a,hotel_bed b,hotel_room c,hotel_class d WHERE a.regpid=$regpid AND a.hbid=b.hbid AND b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=$hcid AND (date(a.exit_date)>date('$tgl_keyB')	OR date(a.exit_date)=date('$tgl_key1'))";
			 	$rs_cek = $base->dbquery($sql);
			 	if (!$rs_cek->EOF)
			 	{
				 	$jmlpas++;
			 	}
			 	else
			 	{
					if (($rs_p->fields['hcid']==$hcid)&&($rs_p->fields['start_booked']<$tgl_key1))
				 	{
					 	$jmlpas++;
				 	}
			 	}			 
				$rs_p->MoveNext();
		 	}
     	$vpawal=intval($jmlpas);
			//pasien masuk rawat
			$vpmsk=$this->_jml_pasien_msk($tgl_key1,$tgl_key2,$hcid,$base);
			$vppnd=$this->_jml_pasien_maskpindahan($tgl_key1,$tgl_key2,$hcid,$base);
			$vpjml=$vpawal+$vpmsk+$vppnd;
			//pasien keluar
			$vkhdp=$this->_jml_pasien_keluarhidup($tgl_key1,$tgl_key2,$hcid,$base);
			$vkpnd=$this->_jml_pasien_keluardipindahkan($tgl_key1,$tgl_key2,$hcid,$base);
			$vmeninggal=$this->_jml_pasien_keluarmati($tgl_key1,$tgl_key2,$hcid,$base);
			$vkmati1=$vmeninggal[0]+$vmeninggal[1];
			$vkjml=$vkhdp[0]+$vkpnd[0]+$vkmati1;
			//Lama Dirawat
			$vlmrwt=$vkhdp[1]+$vkpnd[1]+$vmeninggal[2];
			$vakhir=$vpjml-$vkjml;
			//Assign ROW
			$tpl->assignDynamic('row',array(
					'VNO'	=>	$i,					
    			'VPAWAL'  => $vpawal,
					'VPMSK'  => $vpmsk,
					'VPPND'	=>	$vppnd,
					'VPJML'	=>	$vpjml,
					'VKHDP'	=>	$vkhdp[0],
					'VKPND'	=>	$vkpnd[0],
					'VKMATI1'	=>	$vkmati1,
					'VKMATI2'	=>	$vmeninggal[0],
					'VKMATI3'	=>	$vmeninggal[1],
					'VKJML'	=>	$vkjml,
					'VLMRWT'	=>	$vlmrwt,
					'VAKHIR'	=>	$vakhir
					));
			$tpl->parseConcatDynamic('row');
			//utk jumlah keseluruhan
			$vjml2+=$vpawal;
			$vjml3+=$vpmsk;
			$vjml4+=$vppnd;
			$vjml5+=$vpjml;
			$vjml6+=$vkhdp[0];
			$vjml7+=$vkpnd[0];
			$vjml8+=$vkmati1;
			$vjml9+=$vmeninggal[0];
			$vjml10+=$vmeninggal[1];
			$vjml11+=$vkjml;
			$vjml12+=$vlmrwt;
			$vjml13+=$vakhir;
		}
		//--------assign jumlah keseluruhan---------
		$tpl->assign(array(
					'VJML2'	=>	$vjml2,
					'VJML3'	=>	$vjml3,
					'VJML4'	=>	$vjml4,
					'VJML5'	=>	$vjml5,
					'VJML6'	=>	$vjml6,
					'VJML7'	=>	$vjml7,
					'VJML8'	=>	$vjml8,
					'VJML9'	=>	$vjml9,
					'VJML10'	=>	$vjml10,
					'VJML11'	=>	$vjml11,
					'VJML12'	=>	$vjml12,
					'VJML13'	=>	$vjml13
					));
		
		$this->tpl = $tpl;
	}/*}}}*/

	//======Act_morbiditas====
	function sub_act_morbiditas($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('act_report_morbiditas.html');
		$tpl->defineDynamicBlock('row1');
		$tpl->assign('BUTTON',$base->getLang('Lihat'));
		$tpl->assign('SAVE',$base->getLang('Save to Excell'));
		$tpl->assign('TITLE',$base->getLang('Data Morbiditas Pasien'));
		
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;		
		$tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tgls2 = "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$blns = "<select name=\"bln\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		$blns2 = "<select name=\"bln2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
    
    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
		  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
		  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
      $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
      ));
    }

    if($tipe == 1) {
      $type_text = ''.$base->getLang('Rawat Jalan').'';
    } else {
      $type_text = ''.$base->getLang('Rawat Inap').'';
    }
    
    $tpl->Assign(array(
      'THN' => $tgls,
      'BLN' => $blns,
      'THN2' => $tgls2,
      'BLN2' => $blns2,
      'TYPE_TEXT'  => $type_text,
      'TYPE'  => $tipe,
          ));
		$tpl->Assign('Y',$y);
		//sql
		$sql = "SELECT * FROM icd_igroup ORDER BY igid";
		$rs = $base->dbquery($sql);
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row1',array(
							'IGID'	=>	$rs->fields['igid'],
							'IGNM'	=>	$rs->fields['igname']
						));
			$tpl->parseConcatDynamic('row1');
			$rs->MoveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	//======Morbiditas Rawat Jalan===
	function sub_morbiditas($base)/*{{{*/
	{
    	//baru
    	if ($this->get_var('rep') == 'daily')  {
			#return $this->sub_rl2b($base);
			return $this->sub_morbiditas_daily($base);
		}
    
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	{
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGANp'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }

    $bln = $this->get_var('bln',date('m'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid AND (".$sql_tmbh.") 
      ORDER BY a.igid";
//echo $sql_tmbh;
        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
		
		
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

            for ($j=$bln; $j<= $bln2; $j++)
            {
              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
              $sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
            }
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT icdsid,icdid,tipe,tahun,
            $sqlq
            FROM icd10_stat WHERE tipe=$tipe AND tahun=$y) f
          ON (e.icdid=f.icdid)
          ";
		 
		 
    //echo $sql;
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
					$lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=$type_p=0;
				}
				else
				{					
					$jumlah='
							<tr bgcolor="#FFFFFF">
								<td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
								<td align="right" valign="top" bgcolor="#CCCCCC">'.$type_p.'</td>
							</tr>';
							
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
					$lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=$type_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
			  $child='<tr bgcolor="#FFFFFF">
					  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
					  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
			  $l = 0;
			  $p = 0;
			  $lp = 0;
			  $_lp = 0;
			  foreach ($this->icd_view_cols as $kk=>$vv)
			  {
				$l += $rs->fields['l_'.$vv[2]];
				$p += $rs->fields['p_'.$vv[2]];
				$lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
				$_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
				$val = 'lp_'.$vv[2];
				$$val += $_lp;
				$child .= '<td align="right" valign="top">'.$_lp.'</td>';	
			  }

			  if($tipe == 1) {
				$sqt = "
					   select count(b.reg_status)
					   from patient_icd a, regpatient b
					   where a.regpid=b.regpid and a.icdid={$rs->fields['icdid']}
                              ";
			  } elseif($tipe == 2) {
				$sqt = "
					  select count(b.reg_status)
					  from patient_icd a, regpatient b
					  where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icdid']}
					  ";
			  }
			  $type_p = $base->dbGetOne($sqt);
          
			  $child.='
					  <td align="right" valign="top">'.$l.'</td>
					  <td align="right" valign="top">'.$p.'</td>
					  <td align="right" valign="top">'.$lp.'</td>
					  <td align="right" valign="top">'.$type_p.'</td>
					  </tr>';
	
						$thn_l+=$l;
						$thn_p+=$p;
						$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		
		$jumlah='
				<tr bgcolor="#FFFFFF">
				  <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
				  <td align="right" valign="top" bgcolor="#CCCCCC">'.$type_p.'</td>
			  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',

					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

		$this->tpl = $tpl;
	}	/*}}}*/
	
	function sub_morbiditas_daily($base)
	{
		#$base->db->debug = true;
		$is_excel=$this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_morbiditas_RL2B-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('rl2_detail_diagnosa.html');
		
		
		
		/*
		if($this->get_var('excell'))
		{
			$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
			
		}
		*/
		
		
		$tpl->defineDynamicBlock('row');
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;
		
		
		// SELASA 3 SEPTEMBER
		
		
		
		// ==================== BEGIN CONVERT TO EXCEL =================== //
		
			if(!empty($this->P))
	  		{
				$arr = $this->P;
				$link = "&mod=morbiditas&cmd=act";
				$link_excel = "print2.php?mod=rekap_perusahaan&cmd=act";
		  	}
	  		else
	  		{
				$arr = $this->Q;	
				$link_excel = "print2.php?1=1";
	  		}

		    foreach($arr as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
	  
      $link .= $add_link;
	  $link_excel .= $add_link;
	  
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
	   
	  $save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						  ';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
		
		
		// =================== END CONVERT TO EXCEL ====================== //
		
		if ($tipe==1 || $tipe==3)	{
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
		} else { 
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
		}
		
		$day = $this->get_var('d1',date('d'));
		$day2 = $this->get_var('d2',date('d'));
		$bln = $this->get_var('m1',date('m'));
		$bln2 = $this->get_var('m2',date('m'));
		$thn = $this->get_var('y1',date('Y'));
		$thn2 = $this->get_var('y2',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
	
		$dp = new dateparse;
		$vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
		$vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
		$tpl->Assign('VPERIODE',$vperiode);
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				"D$z" => $tanggil[$z]['d'],
				"M$z" => $tanggil[$z]['m'],
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
		//====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
		
		if($tipe==2) $sqltipe = " where uncheck_rl2a <> 't'";
		elseif($tipe==1) $sqltipe = " where uncheck_rl2b <> 't'";
		elseif($tipe==3) $sqltipe = " where check_rl2b1 = 't'";
		else $sqltipe = " where check_rl2a1 = 't'";
		$sql = "
				select e.*,f.*
				from icd10 e LEFT JOIN
					 (
							SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
							$sqlq
							FROM icd10_stat_daily WHERE tipe=$tipe and
							tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
							GROUP BY icdid 
							) f
					 ON (e.icdid=f.icdid)
				$sqltipe
				order by lower(no_dtd), lower(diagnosa_name)
				";
		$sql = "
				SELECT c.*, d.*
				FROM icd_diagnosa c LEFT JOIN
					 (
				SELECT a.icddid as id,b.icdsid,b.tipe, SUM(b.l_0) AS l_0,SUM(b.l_1) AS l_1
					   ,SUM(b.l_1_4) AS l_1_4,SUM(b.l_5_14) AS l_5_14
					   ,SUM(b.l_15_24) AS l_15_24,SUM(b.l_25_44) AS l_25_44
					   ,SUM(b.l_45_65) AS l_45_65,SUM(b.l_65) AS l_65
					   ,SUM(b.p_0) AS p_0,SUM(b.p_1) AS p_1,SUM(b.p_1_4) AS p_1_4
					   ,SUM(b.p_5_14) AS p_5_14,SUM(b.p_15_24) AS p_15_24
					   ,SUM(b.p_25_44) AS p_25_44,SUM(b.p_45_65) AS p_45_65
					   ,SUM(b.p_65) AS p_65
				FROM icd10 a INNER JOIN
						   (
				SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
					   (SUM(l_0)) AS l_0,(SUM(l_1)) AS l_1,(SUM(l_1_4)) AS l_1_4
					   ,(SUM(l_5_9)+SUM(l_10_14)) AS l_5_14
					   ,(SUM(l_15_19)+SUM(l_20_24)) AS l_15_24
					   ,(SUM(l_25_29)+SUM(l_30_34)+SUM(l_35_39)+SUM(l_40_44)) AS l_25_44
					   ,(SUM(l_45_49)+SUM(l_50_54)+SUM(l_55_59)+SUM(l_60_65)) AS l_45_65
					   ,(SUM(l_65)) AS l_65, (SUM(p_0)) AS p_0,(SUM(p_1)) AS p_1
					   ,(SUM(p_1_4)) AS p_1_4,(SUM(p_5_9)+SUM(p_10_14)) AS p_5_14
					   ,(SUM(p_15_19)+SUM(p_20_24)) AS p_15_24
					   ,(SUM(p_25_29)+SUM(p_30_34)+SUM(p_35_39)+SUM(p_40_44)) AS p_25_44
					   ,(SUM(p_45_49)+SUM(p_50_54)+SUM(p_55_59)+SUM(p_60_65)) AS p_45_65
					   ,(SUM(p_65)) AS p_65
				FROM icd10_stat_daily
				WHERE tipe=1 and tanggal BETWEEN DATE('$tgl')
							 AND DATE('$tgl2')
				GROUP BY icdid
						 ) b ON b.icdid=a.icdid
						 GROUP BY a.icddid,b.icdsid,b.tipe
					 ) d ON d.id=c.icddid
				$sqltipe
				ORDER BY lower(c.no_dtd), lower(c.diagnosa_name)
				";
		#echo ("<pre> $sql </pre>");
		$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,'50','50');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
		$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		$i = 1;
		$hr0_28 = $hr_28_1 = $bln1_4 = $bln5_14 = $bln15_24 = $bln25_44 = $bln45_65 = $bln65 = $vkbl = $vkbp = $vjkb = $vtp = 0;
		while(!$rs->EOF)
		{			
			$kbl = $kbp = $jkb = 0;
			foreach ($this->icd_view_cols as $kk=>$vv)
			{
				$kbl += @intval($rs->fields['l_'.$vv[2]]);
				$kbp += @intval($rs->fields['p_'.$vv[2]]);
				$jkb += @intval($rs->fields['l_'.$vv[2]])+@intval($rs->fields['p_'.$vv[2]]);
				$rs->fields['l_'.$vv[2]] = @intval($rs->fields['l_'.$vv[2]])+@intval($rs->fields['p_'.$vv[2]]);						
			}	
			
			if($tipe == 1 || $tipe == 3) {
				$sqt = "
					   select count(b.regpid)
					   from patient_icd a, regpatient b
					   where a.regpid=b.regpid and a.icdid={$rs->fields['icddid']}
							  ";
				//echo $rs->fields['l_15_24'].' => '.$sqt.'<br>';
			} elseif($tipe == 2 || $tipe == 4) {
				$sqt = "
					  select count(b.regpid)
					  from patient_icd a, regpatient b
					  where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}
					  ";
			}			
			#echo $rs->fields['icddid'].'<br>';			
			$type_p = $base->dbGetOne($sqt);		
			
			$type_p = @intval($rs->fields['l_0']) + @intval($rs->fields['l_1']) + @intval($rs->fields['l_1_4']) + @intval($rs->fields['l_5_14']) + @intval($rs->fields['l_15_24']) + @intval($rs->fields['l_25_44']) + @intval($rs->fields['l_45_65']) + @intval($rs->fields['l_65']);
			
			$tpl->assignDynamic('row',array(
				'no'			=>	$i++.'.',
				'dtd'			=>	$rs->fields['no_dtd'],
				'ndt'			=>	$rs->fields['no_terperinci'],
				'diag'			=>	$rs->fields['diagnosa_name'],
				'hr0_28'		=>	($rs->fields['l_0']!='')?$rs->fields['l_0']:'',
				'hr_28_1'		=>	($rs->fields['l_1']!='')?$rs->fields['l_1']:'',
				'bln1_4'		=>	($rs->fields['l_1_4']!='')?$rs->fields['l_1_4']:'',
				'bln5_14'		=>	($rs->fields['l_5_14']!='')?$rs->fields['l_5_14']:'',
				'bln15_24'		=>	($rs->fields['l_15_24']!='')?$rs->fields['l_15_24']:'',
				'bln25_44'		=>	($rs->fields['l_25_44']!='')?$rs->fields['l_25_44']:'',
				'bln45_65'		=>	($rs->fields['l_45_65']!='')?$rs->fields['l_45_65']:'',
				'bln65'			=>	($rs->fields['l_65']!='')?$rs->fields['l_65']:'',
				'kbl'			=>	($kbl==0)?'':$kbl,
				'kbp'			=>	($kbp==0)?'':$kbp,
				'jkb'			=>	($jkb==0)?'':$jkb,
				'tp'			=>	($type_p==0)?'':$type_p
			));
			
			$hr0_28 += $rs->fields['l_0'];
			$hr_28_1 += $rs->fields['l_1'];
			$bln1_4 += $rs->fields['l_1_4'];
			$bln5_14 += $rs->fields['l_5_14'];
			$bln15_24 += $rs->fields['l_15_24'];
			$bln25_44 += $rs->fields['l_25_44'];
			$bln45_65 += $rs->fields['l_45_65'];
			$bln65 += $rs->fields['l_65'];			
			$vkbl += @intval($kbl);
			$vkbp += @intval($kbp);
			$vjkb += @intval($jkb);
			$vtp += @intval($type_p);
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}		
		
		
		$city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province,
			'TIPE'		=> $tipe,
			
			'hr0_28'		=>	($hr0_28==0)?'':$hr0_28,
			'hr_28_1'		=>	($hr_28_1==0)?'':$hr_28_1,
			'bln1_4'		=>	($bln1_4==0)?'':$bln1_4,
			'bln5_14'		=>	($bln5_14==0)?'':$bln5_14,
			'bln15_24'		=>	($bln15_24==0)?'':$bln15_24,
			'bln25_44'		=>	($bln25_44==0)?'':$bln25_44,
			'bln45_65'		=>	($bln45_65==0)?'':$bln45_65,
			'bln65'			=>	($bln65==0)?'':$bln65,
			'kbl'			=>	($vkbl==0)?'':$vkbl,
			'kbp'			=>	($vkbp==0)?'':$vkbp,
			'jkb'			=>	($vjkb==0)?'':$vjkb,
			'tp'			=>	($vtp==0)?'':$vtp
        ));
		
		$hy=$this->get_var('tipe');
		
		
		if($hy==3)
			$tex=''.$base->getLang('tingkat surveylan (RL2b1)').' ';
		elseif($hy==1)
			$tex=''.$base->getLang('Tingkat Morbiditas Pasien (RL2b)').'';
		elseif($hy==2)
			$tex=''.$base->getLang('Tingkat Morbiditas Pasien (RL2a)').'';
		elseif($hy==4)
			$tex=''.$base->getLang('Tingkat Surveylan (RL2a1)').'';
		
        $this->info_rs($base, $tpl);	
		$tpl->assign(array(
			'MORBIDITAS'=>$tex,
			'Periode'=>$base->getlang('Periode'),
			'Tampil'=>$base->getlang('Tampil'),
			'No. Urut'=>$base->getlang('No. Urut'),
			'No. DTD'=>$base->getlang('No. DTD'),
			'No. Daftar Terperinci'=>$base->getlang('No. Daftar Terperinci'),
			'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
			'JUMLAH'=>$base->getlang('JUMLAH'),
			'KASUS BARU'=>$base->getlang('KASUS BARU'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'L'			=> 'M',
			'P'			=> 'F',
			'hr'		=> $base->getLang('hari'),
			'Tutup'		=> $base->getLang('Tutup'),
			
			));
		
		
		$this->tpl = $tpl;
	}
	
	function sub_morbiditas_daily_old($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
			$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
			//	$tpl = $base->_get_tpl('morbiditas.html');
			$tpl = $base->_get_tpl('rl2_detail_diagnosa.html');
		}
		
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		/*
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
		
    	//print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		*/
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
		  $tpl->Assign(array(
			"D$z" => $tanggil[$z]['d'],
			"M$z" => $tanggil[$z]['m'],
			"Y$z" => $tanggil[$z]['y'],
		  ));
		}

    
		$day = $this->get_var('d1',date('d'));
		$day2 = $this->get_var('d2',date('d'));
		$bln = $this->get_var('m1',date('m'));
		$bln2 = $this->get_var('m2',date('m'));
		$thn = $this->get_var('y1',date('Y'));
		$thn2 = $this->get_var('y2',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
	
		$dp = new dateparse;
		$vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
		$vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
		$tpl->Assign('VPERIODE',$vperiode);

			//sql#1  
			$sql0 = "SELECT b.*,c.* 
		  FROM icd_igroup b,icd_grdetail a,icd10 c 
		  WHERE a.igid=b.igid AND a.icdid=c.icdid -- AND (".$sql_tmbh.") 
		  ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
        
        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          ON (e.icdid=f.icdid)
          ";
		$sql = "
				select e.*,f.*
				from icd_diagnosa e LEFT JOIN
					 (
							SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
							$sqlq
							FROM icd10_stat_daily WHERE tipe=$tipe and
							tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
							GROUP BY icdid 
							) f
					 ON (e.icddid=f.icdid)
				";
echo $sql;

    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{			
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					

					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
				$child='<tr bgcolor="#FFFFFF">
					  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
					  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
				$l = 0;
				$p = 0;
				$lp = 0;
				$_lp = 0;
				
				foreach ($this->icd_view_cols as $kk=>$vv)
				{
					echo $vv[2].'<br>';
					$l += $rs->fields['l_'.$vv[2]];
					$p += $rs->fields['p_'.$vv[2]];
					$lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
					$_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
					$val = 'lp_'.$vv[2];
					$$val += $_lp;
					$child .= '<td align="right" valign="top">'.$_lp.'</td>';
				}
				
				$child.='
					  <td align="right" valign="top">'.$l.'</td>
					  <td align="right" valign="top">'.$p.'</td>
					  <td align="right" valign="top">'.$lp.'</td>
					  <td align="right" valign="top">-&nbsp;</td>
					  </tr>';
				
						$thn_l+=$l;
						$thn_p+=$p;
						$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['no_dtd'].'</td>
                      <td align="left" valign="top">'.$rs->fields['diagnosa_name'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
					  <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));		
										
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
					  <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province,
			'TIPE'		=> $tipe
        ));

		$this->tpl = $tpl;
	}	/*}}}*/

	function sub_morbiditas_daily_old2($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			/* die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>"); */
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    
    $day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));

    $dp = new dateparse;
    $vperiode =  $day .' '. $dp->monthname[$bln].' '.$thn . ' - ';
    $vperiode .= $day2 .' '. $dp->monthname[$bln2].' ' .$thn2;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid -- AND (".$sql_tmbh.") 
      ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;
        
        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          ON (e.icdid=f.icdid)
          ";
//echo $sql;

    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

		$this->tpl = $tpl;
	}	/*}}}*/

	function _old_sub_morbiditas($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $bln = $this->get_var('bln',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' '.$y.' - '.$dp->monthname[$bln2].' '.$y2;
    $tpl->Assign('VPERIODE',$vperiode);
		//sql#1  
		$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $l_0=$p_0=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $l_0=$p_0=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					//$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');
			if ($rs->fields['icdid'])
			{
      

				//sql#2/*{{{*/
			$sql="SELECT icdsid,icdid,tipe,tahun,
            (bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
      (bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
      (bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,
      (bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
      (bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,
      (bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4)+
      (bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS lp_1_4,

      (bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) +
      (bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) +
      (bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) +
      (bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS lp_5_14,

      (bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) +
      (bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) +
      (bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) +
      (bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS lp_15_24,

      (bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) +
      (bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) +
    (bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) +
      (bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) +
      (bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) +
      (bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) +
      (bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) +
      (bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS lp_25_44,

      (bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) +
      (bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) +
      (bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) +
      (bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) +
      (bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) +
      (bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) +
      (bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) +
      (bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS lp_45_65,

      (bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) +
      (bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS lp_65,
      thn_l,thn_p,thn_l_p
								FROM icd10_stat WHERE icdid={$rs->fields['icdid']} AND tipe=$tipe AND tahun=$y";					/*}}}*/
				$rs_child = $base->dbquery($sql);
				if (!$rs_child->EOF)
				{					
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['l_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['p_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_1_4'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_5_14'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_15_24'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_25_44'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_45_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
					$l_0+=$rs_child->fields['l_0'];
					$p_0+=$rs_child->fields['p_0'];
					$lp_1_4+=$rs_child->fields['lp_1_4'];
					$lp_5_14+=$rs_child->fields['lp_5_14'];
					$lp_15_24+=$rs_child->fields['lp_15_24'];
					$lp_25_44+=$rs_child->fields['lp_25_44'];
					$lp_45_65+=$rs_child->fields['lp_45_65'];
					$lp_65+=$rs_child->fields['lp_65'];
					$thn_l+=$rs_child->fields['thn_l'];
					$thn_p+=$rs_child->fields['thn_p'];
					$thn_l_p+=$rs_child->fields['thn_l_p'];					
				}
				else
				{
					$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
				}
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

		$this->tpl = $tpl;
	}	/*}}}*/

	function sub_orig_morbiditas($base)/*{{{*/
	{
    //baru
    if ($this->get_var('rep') == 'daily') return $this->sub_morbiditas_daily($base);
    
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
	//	$tpl = $base->_get_tpl('morbiditas.html');
		$tpl = $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=$this->get_var('yy');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "";
    //print_r($igid_arr);
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);

		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $bln = $this->get_var('bln',date('m'));
    $bln2 = $this->get_var('bln2',date('m'));

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

		//sql#1  
		$sql0 = "SELECT b.*,c.* 
      FROM icd_igroup b,icd_grdetail a,icd10 c 
      WHERE a.igid=b.igid AND a.icdid=c.icdid AND (".$sql_tmbh.") 
      ORDER BY a.igid";

        //====luki: construct sql query here, faster in on swoop!
        $sqll = '';
        $sqlp = '';
        foreach($this->icd_view_cols as $kk=>$vv)
        {
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

            for ($j=$bln; $j<= $bln2; $j++)
            {
              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
              $sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
            }
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        $sql = "
          SELECT e.*,f.* FROM ($sql0) e LEFT JOIN (
            SELECT icdsid,icdid,tipe,tahun,
            $sqlq
            FROM icd10_stat WHERE tipe=$tipe AND tahun=$y) f
          ON (e.icdid=f.icdid)
          ";
    
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
            $lp_0=$lp_1=$lp_1_4=$lp_5_14=$lp_15_24=$lp_25_44=$lp_45_65=$lp_45_65=$lp_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

		$this->tpl = $tpl;
	}	/*}}}*/
  
	/*=================================PRIVATE==================================*/
	function _jml_pasien_msk($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.is_discharged,e.regpid,a.name_real,a.name_marga,e.current_bed_nr,e.financial_class_nr FROM person a,regpatient e WHERE (
         a.pid=e.pid AND
         date(e.reg_date)>=date('$tgl1') AND date(e.reg_date)<=date('$tgl2') AND
         e.is_inpatient='t'
         )";
    $rs = $base->dbquery($sql);
    $no=0;
    while (!$rs->EOF)
    {
      $regpid=$rs->fields['regpid'];
      $discharged=$rs->fields['is_discharged'];
      $curr=$rs->fields['current_bed_nr'];
      //ambil ruangan pertama yg dimasukin
      $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM patient_bed_usage z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND z.hbid=a.hbid AND a.hrid=b.hrid AND b.hcid=c.hcid) ORDER BY z.pbuid";
      $rs_cek = $base->dbquery($sql);
      if (!$rs_cek->EOF) // >=1
      {
        if ($rs_cek->fields['hcid']==$hcid)
        {
          $no++;
  	    }
	    }
      else
      {
        $sql = "SELECT a.hbid,b.hrid,c.hcid,b.room_prefix||' '||b.room_nr||'/'||c.class_name AS rc FROM regpatient z,hotel_bed a,hotel_room b,hotel_class c WHERE (z.regpid=$regpid AND a.hbid=$curr AND a.hrid=b.hrid AND b.hcid=c.hcid)";
        $rs_cek = $base->dbquery($sql);
        if ($rs_cek->fields['hcid']==$hcid)
        {
          $no++;
        }
      }
      $rs->MoveNext();
		}
		return $no;
	}/*}}}*/

	function _jml_pasien_maskpindahan($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.reg_status,f.start_date,f.exit_date,e.regpid,a.name_real,
		a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr 
		FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f 
		WHERE (
            a.pid=e.pid AND
            f.hbid=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            e.regpid=f.regpid AND
            e.is_inpatient='t'
           ) ORDER BY f.pbuid";
    $rs = $base->dbquery($sql);      
		$no=0;
    $first=TRUE;			
    $regpid=0;
    $hrid=0;
    while (!$rs->EOF)
    {      	
    	if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&((substr($rs->fields['start_date'],0,10)==$tgl1)||(substr($rs->fields['start_date'],0,10)>$tgl1))&&((substr($rs->fields['start_date'],0,10)==$tgl2)||(substr($rs->fields['start_date'],0,10)<$tgl2)))
      {        	
      	$no++;          
      }
      $dari_rc = $rs->fields['rc'];
      $regpid = $rs->fields['regpid'];
      $hrid = $rs->fields['hrid'];
			if (((substr($rs->fields['exit_date'],0,10)==$tgl1)||(substr($rs->fields['exit_date'],0,10)>$tgl1))&&((substr($rs->fields['exit_date'],0,10)==$tgl2)||(substr($rs->fields['exit_date'],0,10)<$tgl2)))
      {
      	//cek curr
        $sql = "SELECT a.pid,e.current_bed_nr,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                a.pid=e.pid AND
                e.regpid=$regpid AND
                e.current_bed_nr=b.hbid AND
                b.hrid=c.hrid AND
                c.hcid=d.hcid AND
                d.hcid=$hcid AND
                e.is_inpatient='t' AND
                (b.start_booked LIKE '$tgl1%' OR b.start_booked>'$tgl1') AND
								(b.start_booked LIKE '$tgl2%' OR b.start_booked<'$tgl2')
            		)";
        $rs_cek = $base->dbquery($sql);
        if ((!$rs_cek->EOF)&&($rs_cek->fields['hrid']!=$hrid))
        {          	
        	$no++;            
        }
      }
      $first = FALSE;
      $rs->MoveNext();
    }     
		return $no;
	}/*}}}*/

	function _jml_pasien_keluarhidup($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,a.name_real,a.name_marga,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,f.start_date,f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
            a.pid=e.pid AND
            e.current_bed_nr=b.hbid AND
            b.hrid=c.hrid AND
            c.hcid=d.hcid AND
            d.hcid=$hcid AND
            e.is_discharged='t' AND
            date(e.discharge_date)>=date('$tgl1') AND date(e.discharge_date)<=date('$tgl2') AND
            e.reg_status<>'dead' AND
            e.is_inpatient='t' AND
            f.hbid=e.current_bed_nr AND e.regpid=f.regpid
            )";
     $rs = $base->dbquery($sql);
     $n[0]=0;
		 $n[1]=0;
     while (!$rs->EOF)
     {
     		$n[0]++;
				$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
				$n[1]+=$lm_rawat;
        $rs->MoveNext();
		 }
		 return $n;
	}/*}}}*/

	function _jml_pasien_keluardipindahkan($tgl1,$tgl2,$hcid,$base)/*{{{*/
	{
		$sql = "SELECT a.pid,e.current_bed_nr,f.start_date,f.exit_date,e.regpid,a.name_real,a.name_marga,b.hbid,c.hrid,d.hcid,c.room_prefix,c.room_nr,d.class_name,e.financial_class_nr,(f.exit_date-f.start_date) AS lama_rawat FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
                        a.pid=e.pid AND
                        f.hbid=b.hbid AND
                        b.hrid=c.hrid AND
                        c.hcid=d.hcid AND
                        e.regpid=f.regpid AND
                        e.is_inpatient='t'
                        ) ORDER BY f.pbuid DESC";
    $rs = $base->dbquery($sql);
    $first=TRUE;
    $regpid=0;
    $hrid=0;
    $n[0]=0;
		$n[1]=0;
    while (!$rs->EOF)
    { 	
			//utk lama rawat	
			$lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
			if (($rs->fields['hrid']!=$hrid)&&(!$first)&&($rs->fields['hcid']==$hcid)&&($regpid==$rs->fields['regpid'])&&((substr($rs->fields['exit_date'],0,10)>$tgl1)||(substr($rs->fields['exit_date'],0,10)==$tgl1))&&((substr($rs->fields['exit_date'],0,10)<$tgl2)||(substr($rs->fields['exit_date'],0,10)==$tgl2)))
      {
      	$n[0]++;
				$n[1]+=$lm_rawat;
      }
      $ke_rc = $rs->fields['rc'];
      $regpid = $rs->fields['regpid'];
      $hrid = $rs->fields['hrid'];
      if (((substr($rs->fields['exit_date'],0,10)>$tgl1)||(substr($rs->fields['exit_date'],0,10)==$tgl1))&&((substr($rs->fields['exit_date'],0,10)<$tgl2)||(substr($rs->fields['exit_date'],0,10)==$tgl2))&&($rs->fields['hcid']==$hcid))
      {
      	//cek curr
        $sql = "SELECT (SELECT v.room_prefix||' '||v.room_nr||'/'||u.class_name FROM hotel_class u,hotel_room v,hotel_bed w WHERE u.hcid=v.hcid AND v.hrid=w.hrid AND w.hbid=e.current_bed_nr) AS rc FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e WHERE (
                    a.pid=e.pid AND
                    e.regpid=$regpid AND
                    e.current_bed_nr=b.hbid AND
                    b.hrid=c.hrid AND
                    c.hcid=d.hcid AND
                    e.is_inpatient='t' AND
                    e.is_discharged='f'
                    )";
        $rs_cek = $base->dbquery($sql);
        if (!$rs_cek->EOF)
        {
        	$n[0]++;
					$n[1]+=$lm_rawat;
        }
      }
      $first = FALSE;
      $rs->MoveNext();
    }		
		return $n;
	}/*}}}*/

	function _jml_pasien_keluarmati($tgl1,$tgl2,$hcid,$base)/*{{{*/		
	{
		$sql = "SELECT f.start_date,f.exit_date FROM person a,hotel_bed b,hotel_room c,hotel_class d,regpatient e,patient_bed_usage f WHERE (
        a.pid=e.pid AND
        e.current_bed_nr=b.hbid AND
        b.hrid=c.hrid AND
        c.hcid=d.hcid AND
        d.hcid=$hcid AND
        e.is_discharged='t' AND
        date(e.discharge_date)>=date('$tgl1') AND date(e.discharge_date)<=date('$tgl2') AND
        e.reg_status LIKE 'dead' AND
        e.is_inpatient='t' AND
        f.hbid=e.current_bed_nr AND e.regpid=f.regpid
        )";
    $rs = $base->dbquery($sql);
    $n[0]=0;
		$n[1]=0;
		$n[2]=0;
    while (!$rs->EOF)
    {
      $lm_rawat=$this->_lama_rawat($rs->fields['start_date'],$rs->fields['exit_date']);
			($lm_rawat>=48)?($n[1]++):($n[0]++);			
			$n[2]+=$lm_rawat;
			$rs->MoveNext();
    }
		return $n;
	}/*}}}*/
	
	
	###Akim Jeffrey
	function _lama_rawat($time1, $time2, $precision = 6) /*{{{*/
	{
			//echo $time1 ." - ". $time2."<br>";
			$dateDiff = strtotime($time2) - strtotime($time1);
			$fullDays = floor($dateDiff/(60*60*24));
			$fullHours = floor(($dateDiff-($fullDays*60*60*24))/(60*60));
			$fullMinutes = floor(($dateDiff-($fullDays*60*60*24)-($fullHours*60*60))/60);
			$lama_rawat =($fullDays * 24) +$fullHours+($fullMinutes/60);// 
			//echo $fullDays." days,". $fullHours. " hours ". $fullMinutes." minutes ";
			

		return round($lama_rawat);
	}/*}}}*/	
	
	function _lama_rawat_hari($time1, $time2, $precision = 6) /*{{{*/
	{
    // If not numeric then convert texts to unix timestamps
    if (!is_int($time1)) {
      $time1 = strtotime($time1);
    }
    if (!is_int($time2)) {
      $time2 = strtotime($time2);
    }
 
    // If time1 is bigger than time2
    // Then swap time1 and time2
    if ($time1 > $time2) {
      $ttime = $time1;
      $time1 = $time2;
      $time2 = $ttime;
    }
 
    // Set up intervals and diffs arrays
    $intervals = array('year','month','day','hour','minute','second');
    $diffs = array();
 
    // Loop thru all intervals
    foreach ($intervals as $interval) {
      // Set default diff to 0
      $diffs[$interval] = 0;
      // Create temp time from time1 and interval
      $ttime = strtotime("+1 " . $interval, $time1);
      // Loop until temp time is smaller than time2
      while ($time2 >= $ttime) {
	$time1 = $ttime;
	$diffs[$interval]++;
	// Create new temp time from time1 and interval
	$ttime = strtotime("+1 " . $interval, $time1);
      }
    }
 
    $count = 0;
    $times = array();
    // Loop thru all diffs
    foreach ($diffs as $interval => $value) {
      // Break if we have needed precission
      if ($count >= $precision) {
	break;
      }
      // Add value and interval 
      // if value is bigger than 0
      if ($value > 0) {
	// Add s if value is not 1
	if ($value != 1) {
	  $interval .= "s";
	}
	// Add value and interval to times array
	$times[] = $value . " " . $interval;
	$count++;
      }
    }
 
    //print_r($times);
 
    // Return string with times
		
    return implode(", ", $times);
		//return $times[0];
  }/*}}}*/

	function _lama_rawat_asli($tgl1,$tgl2)/*{{{*/
	{
			$date_arr1=split ('[: -]', $tgl1);
			$date_arr2=split ('[: -]', $tgl2);			
			if (intval($date_arr1[0])%4==0)
			{
				$thn1=intval($date_arr1[0])*366*24;
				if (intval($date_arr1[1])%2==0)
				{
					(intval($date_arr1[1])==2)?($bln1=intval($date_arr1[1])*29*24):($bln1=intval($date_arr1[1])*30*24);
				}
				else
				{
					$bln1=intval($date_arr1[1])*31*24;
				}
				
			}
			else
			{
				$thn1=intval($date_arr1[0])*365*24;
				if (intval($date_arr1[1])%2==0)
				{
					(intval($date_arr1[1])==2)?($bln1=intval($date_arr1[1])*28*24):($bln1=intval($date_arr1[1])*30*24);
				}
				else
				{
					$bln1=intval($date_arr1[1])*31*24;
				}
			}
			
			if (intval($date_arr2[0])%4==0)
			{
				$thn2=intval($date_arr2[0])*366*24;
				if (intval($date_arr2[1])%2==0)
				{
					(intval($date_arr2[1])==2)?($bln2=intval($date_arr2[1])*29*24):($bln2=intval($date_arr2[1])*30*24);
				}
				else
				{
					$bln2=intval($date_arr2[1])*31*24;
				}
			}
			else
			{
				$thn2=intval($date_arr2[0])*365*24;
				if (intval($date_arr2[1])%2==0)
				{
					(intval($date_arr2[1])==2)?($bln2=intval($date_arr2[1])*28*24):($bln2=intval($date_arr2[1])*30*24);
				}
				else
				{
					$bln2=intval($date_arr2[1])*31*24;
				}
			}
			
			$lm_rawat=($thn2+$bln2+(intval($date_arr2[2])*24)+intval($date_arr2[3]))-($thn1+$bln1+(intval($date_arr1[2])*24)+intval($date_arr1[3]));
			return $lm_rawat;
	}/*}}}*/
 
	///ary test 6/4/2004
	function sub_lap_rekap($base)/*{{{*/
	{
    //echo date("H:i:s",time())."<br>";
    //$awal = $this->myutime();
	  $tpl = $base->_get_tpl('rekapitulasi_harian.html');
		$tpl->defineDynamicBlock('row');
        $company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_short\'');
		$tpl->assign(array(
            'COMPANY' => $company,
            'TAMPIL'  => $base->getLang('Tampil')
        ));

		$dt = new dateparse;
		$d1=$this->get_var('d1');
		$d2=$this->get_var('d2');		
		$hcid=$this->get_var('hcid');
		$m1=$this->get_var('m1');
		$m2=$this->get_var('m2');
		$y=$this->get_var('y');
    
    $d2=($d2>date("t",mktime(0,0,0,$m2,1,$y)))?date("t",mktime(0,0,0,$m2,1,$y)):$d2;  
	  //echo "<b>".$d2.date("t",mktime(0,0,0,$m2,1,$y))."</b>"; 
    
		if (!$d1) $d1=date("d");
		if (!$d2) $d2=date("d");				
		if (!$m1) $m1=$m2=date("m");
		if (!$y) $y=date("Y");
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(0,0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d H:i:s',$tstamp);
		$tstamp = mktime(0,0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d H:i:s',$tstamp);

		$tgla=date ("z", mktime (0,0,0,$m1,$d1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$d2,$y));
		$range=($tglb-$tgla);
		

		//$range=$this->_lama_rawat($tgl_key1,$tgl_key2);
		if ($range<0)
		{
			die("<script language='javascript'>alert('".$base->getLang('Tanggal Ke-1 Lebih Besar dari pada tanggal Ke-2')." !!!');window.location.replace('?mod=perb_kinerja_prof&".MYSID."');</script>");
		}
		
    //untk tgl search
    $tgls = "<select name=\"d1\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d1)."</select>\r\n";
		$tpl->Assign('TGL1',$tgls);
		$tgls = "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";		
		$tpl->Assign('TGL2',$tgls);
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('TGL',$tgls);
	
		$sql="SELECT class_name,hcid,kapasitas,(date('$tgl_key2')-date('$tgl_key1'))+1 as jangka FROM hotel_class 
						WHERE is_temp_closed='f' AND status <> 2 ORDER BY roomprefix";
		$rs = $base->dbquery($sql);
    
		if ($rs->EOF)$tpl->assign('row','');
		
		
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=0;
		while (!$rs->EOF)
		{
			$col4=$col5=$col6=$col8=$col9=$col10=$col11=0;

			//utk TEMPAT TIDUR   -----AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')
				$sql = "
				SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
								WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND c.is_del='f'
								) AS jml_bed 
				FROM hotel_class a WHERE a.hcid='{$rs->fields['hcid']}' AND a.is_temp_closed='f' 
				";
				$rs_tt = $base->dbquery($sql);
				$vtt=intval($rs_tt->fields['jml_bed']);
				
				$tot3+=$vtt;
			//end jml tt
			//kapasitas manual/*{{{*/
        /*
				switch($rs->fields['hcid'])
				{
					case 1:$kap=0;break;//vvip
					case 2:$kap=7;break;//vip
					case 3:$kap=2;break;//kls1
					case 4:$kap=8;break;//kls2
					case 5:$kap=6;break;//kls3
					case 6:$kap=4;break;//ICU
					case 7:$kap=8;break;//bayi sehat
					case 8:$kap=5;break;//bayi sakit
					case 9:$kap=1;break;//isolasi icu
					case 10:$kap=3;break;//odc
					case 13:$kap=8;break;//kls1+
					case 14:$kap=2;break;//vk
					default:$kap=0;
				}
				$totkap=51;*//*}}}*/
       
        $kap=$rs->fields['kapasitas'];
        $totkap+=$kap;
				//end kapasitas
			//pasien sebelumnya 
				$col4=$this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_key1);
				
				$tot4+=$col4;
        //end pasien sebelumnya
		  
        // utk patient masuk
        $masuk=$this->_patient_masuk($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);
        $col5=$masuk['msk'];
        $col6=$masuk['pin'];
			
        $tot5+=$col5;
        $tot6+=$col6;
        //end patient masuk
        
        //utk patient krl
        $krl=$this->_patient_keluar($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
        $col8 =$krl['hdp'];
        $col9 =$krl['dpin'];
        $col10=$krl['mtk2'];
        $col11=$krl['mtl2'];
        
        $tot8+=$col8;
        $tot9+=$col9;
        $tot10+=$col10;
        $tot11+=$col11;
        //end utk patient krl

        //utk lama rawat
        $sisa=$this->_patient_sisa($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
        
        //utk hp
        $hp=0;
			/*for($i=1;$i<=$rs->fields['jangka'];$i++)
			{
				$tgl_sisa=date ("Y-m-d", mktime (0,0,0,$m1,$d1+$i,$y));
				$hp += $this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_sisa);
			}*/
      //echo "SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')<br>";
      
        $hp=$base->dbGetOne($sq="SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')");
        $tothp+=$hp;
        //end hp
				
        $col7	= $col5+$col6;
        $col12	= $col8+$col9+$col10+$col11;
			
        $tot7+=$col7;
        $tot12+=$col12;
        
        $pkrl_hm=$los=$inv_tt=0;	
        $pkrl_hm=$col12;//-$col9;
        $inv_tt=$rs->fields['jangka']*$vtt;
        $los=$krl['rwthari']+$sisa['rwthari'];
        $totlos+=$los;
        
        //$los=($pkrl_hm!=0)?round(($hp/$pkrl_hm),2):0;
			
        
        $tpl->assignDynamic('row',array(
              'VNO'			=>  $no+1,
              'VRUANG'	=>  $rs->fields['class_name'],
              'VJMLTT'	=>  $vtt,
              'VKAP'		=>  $kap,
              'VJMLPSBLM'	=>	$col4,
              'VPMSK'		=>	$col5,
              'VPND'		=>	$col6,
              'VJMLMSK'	=>	$col7,
              'VHDP'		=>	$col8,
              'VDIPND'	=>	$col9,
              'VMENK48'	=>	$col10,
              'VMENL48'	=>	$col11,
              'VJMLKLR'	=>	$col12,
              //'VLMRWT'	=>	$vlmrwt,
              'VHP'			=>  $hp,
              'VLOS'		=>	$los,
              'VALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
              'VBOR'		=> ($inv_tt!=0)?round((($hp/$inv_tt)*100),2):'0',
              'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$hp)/$pkrl_hm),2):'0',
              'VBTO'		=> ($vtt!=0)?round(($pkrl_hm/$vtt),2):'0',
              'VNDR'		=> ($pkrl_hm!=0)?round((($col11/$pkrl_hm)*100),2):'0',
              'VGDR'		=> ($pkrl_hm!=0)?round(((($col11+$col10)/$pkrl_hm)*100),2):'0',
              ));
              

        $jangka=$rs->fields['jangka'];
        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
        $no++;	
    }
    
	//----------------jumlah
    $pkrl_hm=$los=$inv_tt=0;	
    $pkrl_hm=$tot12;
    $los=$totlos;
    //$los=($pkrl_hm!=0)?round(($tothp/$pkrl_hm),2):0;
    $inv_tt=$jangka*$tot3;
		
    
    $tpl->assign(array(
          'TVJMLTT'		=>  $tot3,
					'TVKAP'			=> $totkap,
					'TVJMLPSBLM'=>	$tot4,
					'TVPMSK'		=>	$tot5,
					'TVPND'			=>	$tot6,
					'TVJMLMSK'	=>	$tot7,
					'TVHDP'			=>	$tot8,
					'TVDIPND'		=>	$tot9,
					'TVMENK48'	=>	$tot10,
					'TVMENL48'	=>	$tot11,
					'TVJMLKLR'	=>	$tot12,
					//'TVLMRWT'	=>	$vlmrwt,
					'TVHP'			=>  $tothp,
					'TVLOS'			=>	$los,
					'TVALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'TVBOR'			=> ($inv_tt!=0)?round((($tothp/$inv_tt)*100),2):'0',
					'TVTOI'			=> ($pkrl_hm!=0)?round((($inv_tt-$tothp)/$pkrl_hm),2):'0',
					'TVBTO'			=> ($tot3!=0)?round(($pkrl_hm/$tot3),2):'0',
					'TVNDR'			=> ($pkrl_hm!=0)?round((($tot11/$pkrl_hm)*100),2):'0',
					'TVGDR'			=> ($pkrl_hm!=0)?round(((($tot11+$tot10)/$pkrl_hm)*100),2):'0',
          'SID'       => MYSID,
					));
  
    //echo date("H:i:s",time())."<br>";
    
    //$akhir = $this->myutime();
    //$beda = $akhir - $awal;
   // echo "<b>Time required: $beda</b><br>";
    
    $this->info_rs($base, $tpl);
	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'Kapasitas'=>$base->getlang('Kapasitas'),
		'Tersedia'=>$base->getlang('Tersedia'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'PASIEN MASUK RAWAT'=>$base->getlang('PASIEN MASUK RAWAT'),
		'PASIEN KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'JML'=>$base->getlang('JML'),
		'MENINGGAL'=>$base->getlang('MENINGGAL'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JML'		=> $base->getlang('JML'),
		'HIDUP'		=> $base->getlang('HIDUP'),
		'DI PND'	=> $base->getlang('DI PND'),
		'JAM'		=> $base->getlang('JAM '),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		'Lama Rawat'=> $base->getlang('Lama Rawat'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('Laporan Rekapitulasi Harian Perbandingan Data Kinerja Profesional'),
		//'RS IBU DAN ANAK BRAWIJAYA'	=> $base->getlang('Rumah Sakit IBU DAN ANAK BRAWIJAYA'),
		'Kembali'	=> $base->getlang('kembali'),
		'Tutup'		=> $base->getlang('tutup'),
		));





    $this->tpl = $tpl;
  }/*}}}*/
  
    //new dikdik, RSIAGF
    function sub_lap_rekap_bulan($base)/*{{{*/
	{
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;  	
		$xls = $this->get_var('xls', 'f');
		$m=$m1=$m2=$this->get_var('m1',date("m"));
		$y=$this->get_var('y',date("Y"));
		if($xls=='t') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekapitulasi_bor_'.$m1.'_'.$y.'.xls');
			$tpl = $base->_get_tpl('rekapitulasi_bor_xls.html');
		} else $tpl = $base->_get_tpl('rekapitulasi_bor.html');
		$tpl->defineDynamicBlock('row');
		
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
	 
	    //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
        //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

        $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
        $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
        //echo 'm1: '.$m1.' m2: '.$m2.' tgl a: ' . $tgla . ' tgl b: '. $tglb.' jangka: '.$jangka.'</br>'; 
    
        if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
        $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
        $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign('THN',$tgls);


	 	//$start = $y.'-'.$m1.'-01';	
       		/* 
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}*/
	 	//$end = $y.'-'.($m2+1).'-01';
             
        //$jml_hari = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        //untuk $jml_hari, pihak RS minta $jml_hari = 8 kalau laporan yang di pilih di bulan september 2013
        if($m=='9' AND $y=='2013')
            $jml_hari = 8;
        else
            $jml_hari = date('t',mktime (0,0,0,$m,1,$y));
        
        $tgl_akhir = date('t',mktime (0,0,0,$m,1,$y));//echo $lastday."<br/>";    
        $start= date('Y-m-d',mktime (0,0,0,$m1,1,$y));
        $end= date('Y-m-d',mktime (0,0,0,$m2,$tgl_akhir,$y));
	 			
		$sql="SELECT a.hcid,a.class_name,
                                   (


SELECT COUNT(c.hbid) 
					FROM hotel_bed c,hotel_room d 
					WHERE c.hrid=d.hrid 
					AND d.hcid=a.hcid 
					AND c.is_del='f'
					AND c.status='1' AND c.is_del ='f'
/*
SELECT COUNT(c.hbid) FROM hotel_bed c, hotel_room d WHERE
                                    c.is_temporary_closed = 'f' AND c.hrid = d.hrid AND d.hcid = a.hcid 
                                     -- AND date (c.create_time) <= '$start' 
                                     AND c.is_del = 'f' AND c.status::integer = 1 
  */                                   ) AS jml_bed
                            FROM hotel_class a
                            WHERE --a.hcid NOT IN (0,8) AND
                                  a.hcid IN (SELECT DISTINCT aa.hcid FROM hotel_class aa, hotel_room bb, hotel_bed cc
                                                WHERE aa.hcid=bb.hcid AND bb.hrid=cc.hrid 
                                                ORDER BY aa.hcid) AND a.hcid <>46 AND
                                  a.is_temp_closed = 'f' 
                                  ORDER BY a.hcid";
							
		$rs = $base->dbquery($sql);

        //cek
        $i=$jml_hari;

		if ($rs->EOF)
		$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		$no=1;

        $totLOS     = 0;
        $totTOI     = 0;
        $totBOR     = 0;
        $totBTO     = 0;
        $totNDR     = 0;
        $totGDR     = 0;

		while(!$rs->EOF)
        { 
            
            //$day= date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
            //$nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$jml_hari,$y));
            //$day= date('Y-m-d',mktime (0,0,0,$m,1,$y));
            //$nextday=date('Y-m-d',mktime (0,0,0,$m,$jml_hari+1,$y));
            //$p_awal     = $this->_patient_sebelum($base,$rs->fields['hcid'],$start); // ini dipake kalau sensus harian
            //$p_akhir    = $this->_patient_sebelum($base,$rs->fields['hcid'],$end); // ini dipake kalau sensus harian
            $p_masuk    = $this->_patient_masuk($base,$rs->fields['hcid'],$start,$end);
            $p_keluar   = $this->_patient_keluar($base,$rs->fields['hcid'],$start,$end);// di lap sensus_harian_bulan yang di pake ini, jadi biar sama, cek aja lagi, pokonya harus sama
			
            //yangini gak dipake !
            //$keluarhidup=$this->_jml_pasien_keluarhidup($start,$end,$rs->fields['hcid'],$base);
			//$keluarpindah=$this->_jml_pasien_keluardipindahkan($start,$end,$rs->fields['hcid'],$base);
			//$keluarmati=$this->_jml_pasien_keluarmati($start,$end,$rs->fields['hcid'],$base);
			//$v_keluarmati=$keluarmati[0]+$keluarmati[1];

            //echo "SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')".'<br>jumlah pasien sebelumnya untuk kelas : '.$rs->fields['class_name'].' = '.$base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')");
            
            //if($_SESSION['userdata']->pid=='1') echo $rs->fields['hcid']." ".$rs->fields['class_name']." m:".$m1." i:".$i." y:".$y." start:".$start." end:".$end." p_awal:".$p_awal." p_akhir:".$p_akhir." p_masuk:".$p_masuk['msk']." p_keluar_k24:".$p_keluar['mtk2']." p_keluar_l24:".$p_keluar['mtl2']." keluarhidup:".$keluarhidup[0]." keluarmati:".$keluarmati." keluarpindah:".$keluarpindah."</br>";
            
            //menghitung lama rawat --> tanggal keluar di kurangi tanggal masuk, jika tanggal keluar dan tanggal mauk di hari yang sama itu di hitung 1
            $lamadirawat = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
                FROM(
                    SELECT
      (CASE WHEN (SELECT COUNT(regpid) FROM v_pbu_class x WHERE x.regpid=a.regpid)>1  THEN 0 ELSE date(exit_date) - date(start_date) END) AS lamarawat
                                        FROM v_pbu_class a
                                        WHERE a.hcid = '".$rs->fields['hcid']."' AND date (a.exit_date) >= '$start' AND date(a.start_date) <= '$end'        
                    ) AS a";

            //if($_SESSION['userdata']->pid=='1') 
 //           echo '<pre>'.$rs->fields['hcid']."=>".$lamadirawat.'</pre>';
            $lama_dirawat = $base->dbGetOne($lamadirawat)+0;
//            echo "lama_dirawat:".$lama_dirawat."<br/>";

            $lastday = date('t',mktime (0,0,0,$m,1,$y));
            
            
            $allpasienhari_rawat = 0;
            $alltot_ps_sebelum   = 0;
            for($i=1;$i<=$lastday;$i++)
            {
                $now=date('Y-m-d H:i:s');
                $day= date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i,$y));
                $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i+1,$y));
                
                if($day > $now)
                {
                    $p_awalx    =0;
                    $p_masukx   = 0;
                    $P_keluarx  = 0;
                    $totpasmas  = 0;
                    $totpaskel  = 0;
                    $tothari_rawat   = 0;
                    $tot_ps_sebelum = 0;
                }else{
                    $p_awalx          = $this->_patient_sebelum($base,$rs->fields['hcid'],$day);
                    $p_masukx         = $this->_patient_masuk($base,$rs->fields['hcid'],$day,$day);
                    $p_keluarx        = $this->_patient_keluar($base,$rs->fields['hcid'],$day,$day);
                    $totpasmas        = $p_masukx['pin']+$p_masukx['msk'];  
                    $totpaskel        = $p_keluarx[hdp] + $p_keluarx[mtk2] + $p_keluarx[mtl2] + $p_keluarx[dpin];
                    $tothari_rawat    = ($p_awalx+$totpasmas) - $totpaskel; // (jml pasien awal + jml pasien masuk + jml pasien pindahan) - (ps keluar hidup + ps keluar mati < 24 + ps keluar mati > 24 + ps keluar dipindahkan)
                    $tot_ps_sebelum   = $p_awalx;
                }
              
                $allpasienhari_rawat    += $tothari_rawat;
                $alltot_ps_sebelum      += $tot_ps_sebelum;
        
           }
           
            //echo "akhir=".$p_akhir." - awal=".$p_awal."<br/>";
            /*
            Untuk laporan  Sensus Harian Pasien Rawat Inap Per Bulan hubungannya dengan laporan bor ada pada jml pasien awal, 
            untuk pengecekan pasien awal, lihat di lap Sensus harian pasien rawat inap per bulan pada tanggal terakhir nya 
            (kalau bln September berarti tgl 30) karena itu saling berhubungan, missal pada tanggal 29 itu pasien akhirnya 3, 
            maka di tanggal 30 pasien awalnya 3, trus ada pasien masuk 4, da nada pasien keluar 1, 
            jadi pasien akhir tgl 30 adalah (3+4) – 1 = 6. Nah nilai 6 itu nanti akan jadi acuan untuk pasien awal di bulan oktober/ pada tanggal 1 oktober.
            */
            
            //$jml_p_sebelum_bln      = $base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')");
            $jml_p_sebelum_bln      = $this->_patient_sebelum($base,$rs->fields['hcid'],$start);//pasien awal atau sebelum itu di lihat dari jml pasien pada tanggal terakhir di bulan kemarin
            //$jml_p_sebelum_bln = $alltot_ps_sebelum;
            // (jml pasien awal + jml pasien masuk + jml pasien pindahan) - (ps keluar hidup + ps keluar mati < 24 + ps keluar mati > 24 + ps keluar dipindahkan)
            $allpasienhari_rawat    = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);
            //$allpasienhari_rawat = $allpasienhari_rawat;
            //$alltot_ps_sebelum      = $tot_ps_sebelum;
            
            $allpasienhari_rawat    = $base->dbGetOne("SELECT SUM(jml) as total
                                                        FROM (
                                                        SELECT regpid,
                                                               hcid,
                                                               date (start_date) as masuk,
                                                               date (exit_date) as keluar,
                                                               
                                                               (CASE WHEN date (exit_date) = date (start_date) THEN 0 ELSE date (exit_date) - date (start_date)+1 END) AS jml
                                                        FROM v_pbu_class
                                                        where
                                                              date (exit_date) between date ('".$start."') AND date ('".$end."') and
                                                               hcid = '".$rs->fields['hcid']."'
                                                        ) AS XXX");
            
            $jml_bed = $rs->fields['jml_bed'];;
            $jml_p_keluar = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'] + $p_keluar[rujuk];
            $jml_p_keluar_hm = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2']+$p_keluar['dpin'] + $p_keluar[rujuk];
            
            /*
            Hari perawatan = total pasien yang masih dirawat (jumlah pasien sisa) --> versi RSIAGF
            Hari Perawatan (HP) = Banyaknya pasien yang dirawat dalam 1 hari periode
            Contoh : Pasien yang dirawat tgl 1 sep = 97 pasien; 2 sep = 98 pasien; 3 sep = 100 pasien; tgl 4 sep = 89 pasien. 
            Maka Jumlah Hari Perawatan dari tgl 1 – 4 Sep adalah 384. Selama 4 hari (periode)
            Lama Hari Perawatan, dihitung dari tanggal pertama pasien tersebut masuk ruang perawatan sampai tanggal pasien tersebut check out atau keluar (hidup atau mati).
            
            Lama Dirawat = Lamanya 1 orang pasien dirawat setelah pasien tersebut keluar hidup (pulang atas izin dokter, pulang paksa, melarikan diri dan dirujuk) atau meninggal.
            Contoh : Pada tanggal 4 Sep ini ada 5 orang pasien pulang.

            Pasien A pulang dengan lama dirawat 4 hari
            Pasien B pulang paksa dengan lama dirawat 2 hari
            Pasien C meninggal dengan lama dirawat 10 hari
            Pasien D pulang dengan lama dirawat 3 hari
            Pasien E pulang dengan lama dirawat 6 hari
            
            Jadi Jumlah Lama Dirawat pada tanggal 4 sep tersebut adalah 25 hari dan pasien yang pulang (baik hidup ataupun meninggal) ada 5 orang
          
            -------------------------------------------------------------------------
            Definisi lamar rawat dan hari perawatan menurut versi RSIAGF :
            Lama Rawat = tgl keluar pasien - tgl masuk pasien
            Hari perawatan = total pasien yang masih dirawat (jumlah pasien sisa)
            -------------------------------------------------------------------------

            BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
            AVLOS = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati) 
            TOI = ((Jumlah tempat tidur X Periode) – Hari perawatan) / Jumlah pasien keluar (hidup +mati)
            
            BTO menurut Huffman (1994) adalah “...the net effect of changed in occupancy rate and length of stay”. 
            BTO menurut Depkes RI (2005) adalah frekuensi pemakaian tempat tidur pada satu periode, berapa kali tempat tidur dipakai dalam satu satuan waktu tertentu. 
            Idealnya dalam satu tahun, satu tempat tidur rata-rata dipakai 40-50 kali
            BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
            
            NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000 ‰
            NDR menurut Depkes RI (2005) adalah angka kematian 48 jam setelah dirawat untuk tiap-tiap 1000 penderita keluar. Indikator ini memberikan gambaran mutu pelayanan di rumah sakit.
            
            GDR menurut Depkes RI (2005) adalah angka kematian umum untuk setiap 1000 penderita keluar.
            GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000 ‰
            */
                        
            //ngitung BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
            
            $dinten     = $jml_bed * $jml_hari;
            $bor        = ($allpasienhari_rawat)?($lama_dirawat / $dinten ) * 100 :0;
            //ngitung los = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati) 
            $los        = ($jml_p_keluar_hm !=0)? $lama_dirawat / $jml_p_keluar_hm : 0;
            //ngitung toi = ((Jumlah tempat tidur X Periode) – Hari perawatan) / Jumlah pasien keluar (hidup +mati)
            $a          = ($jml_bed * $jml_hari) - $allpasienhari_rawat;
            $b          = $jml_p_keluar_hm; //$p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'];
            $toi        = ($b!=0)?$a/$b:0;
            
            $prwthdpmt      = $jml_p_keluar_hm+$p_masuk['msk']+$jml_p_sebelum_bln;
            //ngitung BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
            $bto            =  ($jml_p_keluar_hm!=0)?$jml_p_keluar_hm / $jml_bed:0;
            //ngitung NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000 ‰
            $ndr            = ($p_keluar['mtl2'] !=0)?($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000:0;
            //ngitung GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000 ‰
            $gdr            = ($p_keluar['mtl2']+$p_keluar['mtk2'] !=0)?(($p_keluar['mtl2']+$p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000:0;

			$tpl->assignDynamic('row',array(
    			'VNO'	   => $no++,
    			'VCLASS'   => $rs->fields['class_name'],
    			'VJTT'     => $jml_bed,
                'VJPS'     => $jml_p_sebelum_bln,
                'VJPM'     => $p_masuk['msk'],
                'VJPP'     => $p_masuk['pin'],
                'VJP'      => $p_masuk['msk']+$p_masuk['pin']+$jml_p_sebelum_bln,
                'JPKH'	   => $p_keluar['hdp'],
    			//'JPKH'	   => $keluarhidup[0],
                'JPKRUJUK' => $p_keluar['rujuk'],
    			'VKMK24'   => $p_keluar['mtk2'], // mati <48
    			'VKML24'   => $p_keluar['mtl2'], // mati  > 48
                'VJMLK'    => $jml_p_keluar,
                'JPKPIN'   => $p_keluar['dpin'],
                'VLR'      => $lama_dirawat,
                'VHR'      => $allpasienhari_rawat,
                'VBOR'     => round($bor,2),
                'VLOS'     => round($los,2),
                'VTOI'     => round($toi,2),
                'VBTO'     => round($bto,2),
                'VNDR'     => round($ndr,2),
                'VGDR'     => round($gdr,2),
			));

                        
            //icep
            $VT_JTT     += round($jml_bed,2);
            $VT_JPS     += round( $jml_p_sebelum_bln,2);
            $VT_JPM     += round($p_masuk['msk'],2);
            $VT_JPP     += round($p_masuk['pin'],2);
            $VT_JP      += round($p_masuk['msk']+$p_masuk['pin']+$jml_p_sebelum_bln,2);
            $VT_PKPIN   += round($p_keluar['dpin'],2);
            $VT_PKH     += round($p_keluar['hdp'],2);
            $VT_KMK24   += round($p_keluar['mtk2'],2);
            $VT_KML24   += round($p_keluar['mtl2'],2);
            $VT_JMLK    += round($jml_p_keluar,2);
            $VT_LR      += round($lama_dirawat,2);;
            $VT_HR      += round($allpasienhari_rawat,2);
            $VT_PKRUJUK += round($p_keluar['rujuk']);
            
            $TOTjml_bed             += $jml_bed;
            $TOTjml_p_sebelum_bln   += $jml_p_sebelum_bln;
            $TOTallpasienlmrwt      += $allpasienhari_rawat;
            $TOTjml_p_keluar_hm     += $jml_p_keluar_hm;
            $TOTlama_dirawat        += $lama_dirawat;
            $TOTp_keluar_mtl2       += $p_keluar['mtl2'];
            $TOTp_keluar_mtk2       += $p_keluar['mtk2'];

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
        } 
				
	    if($this->get_var('tipe')=='2') $selectd="selected='selected'";
       
        //ngitung BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
        $totBOR        = ($TOTallpasienlmrwt)?($TOTallpasienlmrwt / ($TOTjml_bed * $jml_hari )) * 100 :0;
        
        //ngitung los = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati) 
        $totLOS        = ($TOTjml_p_keluar_hm !=0)? $TOTlama_dirawat / $TOTjml_p_keluar_hm : 0;
        
        //ngitung toi = ((Jumlah tempat tidur X Periode) – Hari perawatan) / Jumlah pasien keluar (hidup +mati)
        $TOTa          = ($TOTjml_bed * $jml_hari) - $TOTallpasienlmrwt;
        $TOTb          = $TOTjml_p_keluar_hm;
        $totTOI        = ($TOTb!=0)?$TOTa/$TOTb:0;
        
        //$prwthdpmt      = $jml_p_keluar_hm+$p_masuk['msk']+$jml_p_sebelum_bln;
        //ngitung BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
        $totBTO            =  ($TOTjml_p_keluar_hm!=0)?$TOTjml_p_keluar_hm / $TOTjml_bed:0;
        
        //ngitung NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000 ‰
        $totNDR            = ($TOTp_keluar_mtl2 !=0)?($TOTp_keluar_mtl2 / $TOTjml_p_keluar_hm) * 1000:0;
        
        //ngitung GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000 ‰
        $totPas_mati = $TOTp_keluar_mtl2 + $TOTp_keluar_mtk2;
        $totGDR            = ($totPas_mati !=0)?($totPas_mati / $TOTjml_p_keluar_hm) * 1000:0;  
        
	    $tpl->assign(array(
			'XBLN1'		=>	$dt->monthname[$m1],
			'XBLN2'		=>	$dt->monthname[$m1],
			'XTHN'		=>	$y,
            
            'VT_JTT'	=> $VT_JTT,
            'VT_JPS'	=> $VT_JPS,
            'VT_JPM'	=> $VT_JPM,
            'VT_JPP'    => $VT_JPP,
            'VT_JP'	    => $VT_JP,
            'VT_PKH'	=> $VT_PKH,
            'VT_PKPIN'  => $VT_PKPIN,
            'VT_KMK24'  => $VT_KMK24,
            'VT_KML24'  => $VT_KML24,
            'VT_JMLK'	=> $VT_JMLK,
            'VT_PKRUJUK'=> $VT_PKRUJUK,
            'VT_LR'	    => $VT_LR,
            'VT_HR'	    => $VT_HR,
            'VT_BOR'	=> round($totBOR,2), 
            'VT_LOS'	=> round($totLOS,2),
            'VT_TOI'	=> round($totTOI,2),
            'VT_BTO'	=> round($totBTO,2),
            'VT_NDR'	=> round($totNDR,2),
            'VT_GDR'	=> round($totGDR,2),
                       
            'SELEC'	=>	$selectd, 
            'SID'       => MYSID
		));

    	$tpl->assign(array(
    		'PERIODA'=>$base->getlang('PERIODE'),
    		'NO'=>$base->getlang('NO'),
    		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
    		'JML TT'=>$base->getlang('JML TT'),
    		'JML TEMPAT TIDUR'=>$base->getlang('JML TEMPAT TIDUR'),
    		'Tersedia'=>$base->getlang('Kapasitas'),
    		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
    		'JML PASIEN MASUK'=>$base->getlang('JML PASIEN MASUK'),
    		'JUMLAH PASIEN'=>$base->getlang('JML PASIEN'),
    		'JUMLAH PASIEN KELUAR'=>$base->getlang('JML PASIEN KELUAR'),
    		'JUMLAH PASIEN SISA'=>$base->getlang('JML PASIEN SISA'),
    		'LAMA RAWAT'=>$base->getlang('LAMA RAWAT'),
    		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
    		'RUANGAN'	=> $base->getlang('RUANGAN'),
    		'Hari'		=> $base->getlang('Hari'),
    		'Kali'		=> $base->getlang('Kali'),
    		'Tutup'		=> $base->getlang('tutup'),
    		'Keterangan'=> $base->getlang('Keterangan'),
    		'Terakhir'	=> $base->getlang('Terakhir'),
    		'JAM'		=> $base->getlang('JAM '),
    		'DI PND'	=> $base->getlang('DI PND'),
    		'MSK'		=> $base->getlang('MSK'),
    		'PND'		=> $base->getlang('PND'),
    		'JUMLAH'	=> $base->getlang('JUMLAH'),
    		'HARI'		=> $base->getlang('HARI'),
    		'KALI'		=> $base->getlang('kali'),
    		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
    		'HIDUP'		=> $base->getlang('HIDUP'),
    		'MATI'		=> $base->getlang('MATI'),
    		'Jml'		=> $base->getlang('JML'),
    		'HARI RAWAT'=> $base->getlang('HARI RAWAT'),
            'JML PASIEN PINDAH' => $base->getlang('JML PASIEN PINDAH'),
            'DIPINDAH'  => $base->getlang('PINDAH'),
            'DIPINDAHKAN'=> $base->getlang('DIPINDAHKAN'),
            'RUJUK'     => $base->getlang('DIRUJUK'), 
   		));
    		
    	$this->tpl = $tpl;
	}/*}}}*/
    
	
	function sub_lap_rekap_bulan_oldSep13($base)/*{{{*/
	{
		//echo date("H:i:s",time())."<br>";
		//$awal = $this->myutime();
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;  	
		$xls = $this->get_var('xls', 'f');
		$m1=$m2=$this->get_var('m1',date("m"));
		#$m2=$this->get_var('m2',date("m"));
		$y=$this->get_var('y',date("Y"));
		if($xls=='t') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekapitulasi_bor_'.$m1.'-'.$m2.'_'.$y.'.xls');
			$tpl = $base->_get_tpl('rekapitulasi_bor_xls.html');
		} else $tpl = $base->_get_tpl('rekapitulasi_bor.html');
		$tpl->defineDynamicBlock('row');
		
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
	 
        //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
        //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

        $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
        $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
        #echo 'bulan 1 ' . $m1 . 'bulan 2 '. $m2; 
    
        if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
        $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
        $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign('THN',$tgls);
	
        /*
        $sql="SELECT SUM(msk) AS msk, SUM(msk_pin) AS msk_pin, SUM(krl_hdp) AS krl_hdp, SUM(krl_pin) AS krl_pin, 
        SUM(krlk2) AS krlk2, SUM(krll2) AS krll2, SUM(hp) AS hp, SUM(los) AS los, hcid, class
        FROM report_static WHERE bulan >='{$m1}' AND bulan <='{$m2}' AND tahun='{$y}' 
        GROUP BY hcid, class, roomprefix
        ORDER BY roomprefix";*/
   
	 	$start = $y.'-'.$m1.'-01';		
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}
		
	 	$end = $y.'-'.($m2+1).'-01';
	 			
		$sql="SELECT a.hcid,a.class_name,
                                   (SELECT COUNT(c.hbid) FROM hotel_bed c, hotel_room d WHERE
                                    c.is_temporary_closed = 'f' AND c.hrid = d.hrid AND d.hcid = a.hcid 
                                     -- AND date (c.create_time) <= '$start' 
                                     AND c.is_del = 'f'
                                     ) AS jml_bed
                            FROM hotel_class a
                            WHERE a.hcid NOT IN (0) AND
                                  -- a.hcid = 1 AND
                                  a.is_temp_closed = 'f' 
                                  ORDER BY a.hcid";
							
		$rs = $base->dbquery($sql);
		//if($_SESSION['userdata']->pid=='1') echo '<pre>'.$sql.'</pre>';
        //echo $start;
		$jml_hari = $base->dbGetOne("select date('".$end."') - date('".$start."')");
		// echo $end.$jml_hari;				

		if ($rs->EOF)
		$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		$no=1;

        $totLOS     = 0;
        $totTOI     = 0;
        $totBOR     = 0;
        $totBTO     = 0;
        $totNDR     = 0;
        $totGDR     = 0;

		while(!$rs->EOF)
        { 
            
            $day= date('Y-m-d H:i:s',mktime (0,0,0,$m,$i,$y));
            $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$i+1,$y));
            $p_awal =$this->_patient_sebelum($base,$rs->fields['hcid'],$day);
            $p_akhir=$this->_patient_sebelum($base,$rs->fields['hcid'],$nextday);
            $p_msk  =$this->_patient_masuk($base,$rs->fields['hcid'],$start,$end);
            $p_krl  =$this->_patient_keluar($base,$rs->fields['hcid'],$start,$end);
			$vkhdp=$this->_jml_pasien_keluarhidup($start,$end,$rs->fields['hcid'],$base);
			$vkpnd=$this->_jml_pasien_keluardipindahkan($start,$end,$rs->fields['hcid'],$base);
			$vmeninggal=$this->_jml_pasien_keluarmati($start,$end,$rs->fields['hcid'],$base);
			$vkmati1=$vmeninggal[0]+$vmeninggal[1];


            //echo "SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')".'<br>jumlah pasien sebelumnya untuk kelas : '.$rs->fields['class_name'].' = '.$base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')");



            $lmdrwt = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
                FROM(
                    SELECT
                    (CASE WHEN (date(exit_date) - date(start_date) ) = 0 THEN 1 ELSE (date(exit_date) - date(start_date) ) END)
                     as lamarawat
                                        FROM v_pbu_class a
                                        WHERE a.hcid = '".$rs->fields['hcid']."' AND date (a.exit_date) >= '$start' AND date(a.start_date) <= '$end'        
                    ) AS a";


            //echo $lmdrwt.'<br>';
            $rsdrwt = $base->dbGetOne($lmdrwt)+0;


            $lastday = date('t',mktime (0,0,0,$m,1,$y));

            $allpasienlmrwt = 0;
            for($i=1;$i<=$lastday;$i++)
            {
                $now=date('Y-m-d H:i:s');
                $day= date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i,$y));
                $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i+1,$y));
                
                if($day > $now)
                {
                    $p_awalx =0;
                    $p_mskx   = 0;
                    $totpasn    = 0;
                    $totlmrwt = 0;
                
                }else{
                    $p_awalx          = $this->_patient_sebelum($base,$rs->fields['hcid'],$day);
                    $p_mskx           = $this->_patient_masuk($base,$rs->fields['hcid'],$day,$day);
                    $totpasn          = $p_mskx['pin']+$p_mskx['msk'];   
                    $totlmrwt         = $p_awalx+$totpasn;
                }
              
                $allpasienlmrwt     += $totlmrwt;
        
           }

            //ngitung BOR
            $bor        = ($allpasienlmrwt)?($allpasienlmrwt / ($rs->fields['jml_bed'] * $jml_hari )) * 100 :0;
            //ngitung los
            $los        = (($p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2']) !=0)? $rsdrwt / ($p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2']) : 0;
            //ngitung toi
            $a          = ($rs->fields['jml_bed'] * $jml_hari) - $allpasienlmrwt;
            $b          = $p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'];
            $toi        = ($b!=0)?$a/$b:0;
            //ngitung BTO
            $prwthdpmt      = $p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'] +$p_msk['msk']+$base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')");
            $bto            =  ($prwthdpmt!=0)?$prwthdpmt / $rs->fields['jml_bed']:0;
            //ngitung NDR
            $ndr            = ($p_krl['mtl2'] !=0)?($p_krl['mtl2'] / ($p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'])) * 100:0;
            //ngitung GDR
            $gdr            = ($p_krl['mtl2']+$p_krl['mtk2'] !=0)?(($p_krl['mtl2']+$p_krl['mtk2']) / ($p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'])) * 100:0;

			$tpl->assignDynamic('row',array(
    			'VNO'	 => $no++,
    			'VCLASS' => $rs->fields['class_name'],
    			'V1'     => $rs->fields['jml_bed'],
                'V2'     => $base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')"),
                'V3'     => $p_msk['msk'],
                'V4'     => $p_msk['msk']+$base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')"),
    			'VKH'	=>	$vkhdp[0],
    			'VMK24'	=>	$p_krl['mtk2'], // mati <48
    			'VML24'	=>	$p_krl['mtl2'], // mati  > 48
                'V5'    => $p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'],
                'VHR'    => $allpasienlmrwt,
                'V7'     => $rsdrwt,
                'V8'     => round($bor,2),
                'V9'     => round($los,2),
                'V10'     => round($toi,2),
                'V11'     => round($bto,2),
                'VNDR'     => round($ndr,2),
                'VGDR'     => round($gdr,2),
			));

            $totLOS     += round($los,2);
            $totTOI     += round($toi,2);
            $totBOR     += round($bor,2);
            $totBTO     += round($bto,2);
            $totNDR     += round($ndr,2);
            $totGDR     += round($gdr,2);
            
            //icep
            $vt1        += round($rs->fields['jml_bed'],2);
            $vt2        += round( $base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')"),2);
            $vt3        += round($p_msk['msk'],2);
            $vt4        += round($p_msk['msk']+$base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')"),2);
            $vtkh       += round($vkhdp[0],2);
            $vtmk48     += round($p_krl['mtk2'],2);
            $vtml48     += round($p_krl['mtl2'],2);
            $vt5        += round($p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'],2);
            $vt7        += round($rsdrwt,2);;
            $totTHR     += round($allpasienlmrwt,2);

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
        } 
				
	    if($this->get_var('tipe')=='2') $selectd="selected='selected'";
        /*
	    if($tot1!=0)$tot8=round(((($tot7/$jml_hari)/$tot1)*100),2);
	    if($tot5!=0)$tot9=round(($tot7/$tot5),2);
			
	    //if($tot5!=0)$tot10=round((($tot7-$tot6)/($tot5)),2);																	
		if($tot5!=0)$tot10=round(((($tot1 * $jml_hari) * (1-($tot8/100)) )/($tot5)),2);			
					
		if($tot5!=0)$totndr = round(($totmeninggal_48/$tot5)*1000,2);
		if($tot5!=0)$totgdr = round(($totmeninggal/$tot5) * 1000,2);
			
	    $tot11=($tot7==0) ? 0 : round($tot5/$tot7,2);*/
		#echo $tot5."/".$tot7;
		//echo $m2;
        
        //edit icep
        
	    $tpl->assign(array(
			'XBLN1'		=>	$dt->monthname[$m1],
			'XBLN2'		=>	$dt->monthname[$this->get_var('m2',date("m"))],
			'XTHN'		=>	$y,
            /*
            'VT1'	=>  	$tot1,
            'VT2'	=>  	$tot2,
            'VT3'	=>	$tot3,
            'VT4'	=>	$tot4,
            'VT5'	=>	$tot5,
            'VT6'	=>	$tot6,
            'VT7'	=>	$tot7,
            #'VT8'	=>	$tot8,
            'VT8'	=>	$totBOR,
            'VT9'	=>	$totLOS,
            'VT10'	=>	$totTOI,
            'VT11'	=>	$totBTO, 
            'TVNDR'		=> $totNDR,
            'TVGDR'		=> $totGDR,
            'VTKH'		=> $vtkh,
            'VTMK24'		=> $vtmk48,
            'VTML24'		=> $vtml48,
            'VTHR'			=> $vthr, */
            
            'VT1'	=> $vt1,
            'VT2'	=> $vt2,
            'VT3'	=> $vt3,
            'VT4'	=> $vt4,
            'VTKH'	=> $vtkh,
            'VTMK24'=> $vtmk48,
            'VTML24'=> $vtml48,
            'VT5'	=> $vt5,
            'VT7'	=> $vt7,
            'VTHR'	=> $totTHR,
            'VT8'	=> $totBOR, 
            'VT9'	=> $totLOS,
            'VT10'	=> $totTOI,
            'VT11'	=> $totBTO,
            'TVNDR'	=> $totNDR,
            'TVGDR'	=> $totGDR,
                       
            'SELEC'	=>	$selectd, 
            'SID'       => MYSID
		));

    	$tpl->assign(array(
    		'PERIODA'=>$base->getlang('PERIODE'),
    		'NO'=>$base->getlang('NO'),
    		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
    		'JML TT'=>$base->getlang('JML TT'),
    		'JML TEMPAT TIDUR'=>$base->getlang('JML TEMPAT TIDUR'),
    		'Tersedia'=>$base->getlang('Kapasitas'),
    		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
    		'JML PASIEN MASUK'=>$base->getlang('JML PASIEN MASUK'),
    		'JUMLAH PASIEN'=>$base->getlang('JML PASIEN'),
    		'JUMLAH PASIEN KELUAR'=>$base->getlang('JML PASIEN KELUAR'),
    		'JUMLAH PASIEN SISA'=>$base->getlang('JML PASIEN SISA'),
    		'LAMA RAWAT'=>$base->getlang('LAMA RAWAT'),
    		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
    		'RUANGAN'	=> $base->getlang('RUANGAN'),
    		'Hari'		=> $base->getlang('Hari'),
    		'Kali'		=> $base->getlang('Kali'),
    		'Tutup'		=> $base->getlang('tutup'),
    		'Keterangan'=> $base->getlang('Keterangan'),
    		'Terakhir'	=> $base->getlang('Terakhir'),
    		'JAM'		=> $base->getlang('JAM '),
    		'DI PND'	=> $base->getlang('DI PND'),
    		'MSK'		=> $base->getlang('MSK'),
    		'PND'		=> $base->getlang('PND'),
    		'JUMLAH'	=> $base->getlang('JUMLAH'),
    		'HARI'		=> $base->getlang('HARI'),
    		'KALI'		=> $base->getlang('kali'),
    		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
    		'HIDUP'		=> $base->getlang('HIDUP'),
    		'MATI'		=> $base->getlang('MATI'),
    		'Jml'		=> $base->getlang('JML'),
    		'HARI RAWAT'=> $base->getlang('HARI RAWAT'),
    		));
    		
    	$this->tpl = $tpl;
	}/*}}}*/


	function sub_lap_rekap_bulan_oldss($base)/*{{{*/
	{
		//echo date("H:i:s",time())."<br>";
		//$awal = $this->myutime();
		$base->db->debug = true;    	
		$xls = $this->get_var('xls', 'f');
		$m1=$m2=$this->get_var('m1',date("m"));
		#$m2=$this->get_var('m2',date("m"));
		$y=$this->get_var('y',date("Y"));
		if($xls=='t') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekapitulasi_bor_'.$m1.'-'.$m2.'_'.$y.'.xls');
			$tpl = $base->_get_tpl('rekapitulasi_bor_xls.html');
		} else $tpl = $base->_get_tpl('rekapitulasi_bor.html');
		$tpl->defineDynamicBlock('row');
		
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
	 
	 //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
    //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
  #echo 'bulan 1 ' . $m1 . 'bulan 2 '. $m2; 
    
    if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('THN',$tgls);
	
    /*
		$sql="SELECT SUM(msk) AS msk, SUM(msk_pin) AS msk_pin, SUM(krl_hdp) AS krl_hdp, SUM(krl_pin) AS krl_pin, 
      SUM(krlk2) AS krlk2, SUM(krll2) AS krll2, SUM(hp) AS hp, SUM(los) AS los, hcid, class
      FROM report_static WHERE bulan >='{$m1}' AND bulan <='{$m2}' AND tahun='{$y}' 
      GROUP BY hcid, class, roomprefix
      ORDER BY roomprefix";*/
   
	 	$start = $y.'-'.$m1.'-01';		
		
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}
		
	 	$end = $y.'-'.($m2+1).'-01';
	 			
		$sql="select x.hcid,x.class_name,max(xx.kapasitas),sum(coalesce(xx.sebelum,0)) as sebelum,
								sum(coalesce(xx.masuk,0)) as masuk, sum(coalesce(xx.keluar,0)) as keluar, 
								sum(coalesce(xx.meninggal_48,0)) as meninggal_48, sum(coalesce(xx.meninggal,0)) as meninggal
					from
							(select hcid,class_name from hotel_class where hcid NOT IN(0,8,9,52)) x
							LEFT JOIN
							(select c.hcid,c.class_name,
											 (select count(hbid) from vhotel_allbed where hcid = c.hcid) as kapasitas,
											 count(case when a.start_date < '$start' and a.exit_date > '$start' then
																	1
														 else
																 null
														 end) as sebelum,
											 count(case when a.start_date >= '$start' and a.start_date < '$end' then
																	1
														 else
																 null
														 end) as masuk,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' then
																	1
														 else
																 null
														 end) as keluar,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' and date_part('day',age(DATE(a.exit_date),DATE(a.start_date))) >= 2 then
											 					1
														 else
														 		null
														 end) as meninggal_48,
											 count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' then
											 					1
														 else
														 		null
														 end) as meninggal
								from vhotel_allbed c LEFT JOIN patient_bed_usage a ON a.hbid = c.hbid 
														LEFT JOIN regpatient b ON a.regpid = b.regpid
								group by c.class_name,c.hcid
								UNION ALL
								select c.hcid,c.class_name,
											 0 as kapasitas,
											 count(case when b.is_discharged is not true and b.reg_date < '$start' then
																	1
														 else
																 null
														 end) as sebelum,
											 count(case when b.reg_date >= '$start' and b.reg_date < '$end' then
																	1
														 else
																 null
														 end) as masuk,
											 0 as keluar,
											 0 as meninggal_48,
											 0 as meninggal
								from regpatient b, vhotel_allbed c
								where b.current_bed_nr = c.hbid and b.is_discharged is false
											and b.is_inpatient is true
								group by c.class_name,c.hcid) xx ON x.hcid = xx.hcid
						group by x.hcid,x.class_name
						order by x.hcid
						";
							
		$rs = $base->dbquery($sql);
		#echo '<pre>'.$sql.'</pre>';
    
		$jml_hari = $base->dbGetOne("select date('".$end."') - date('".$start."')");
		#echo $jml_hari;				
		
		if ($rs->EOF)
		$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		
		
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		$totndr = $totgdr = $hariRawat = $totBor = $vthr = 0;
		while(!$rs->EOF)
        {
        	$lm_rawat=$base->dbGetOne("SELECT SUM(CASE WHEN (DATE(a.exit_date) - DATE(a.start_date)) = 0 THEN
																								 1 ELSE (DATE(a.exit_date) - DATE(a.start_date)) END)
																			FROM patient_bed_usage a, regpatient b, hotel_bed c, hotel_room d, hotel_nurse_station e
																			WHERE date(a.exit_date) >= '$start' and date(a.exit_date) < '$end' and
																							b.regpid=a.regpid $sql_add
																							AND a.hbid=c.hbid AND c.hrid=d.hrid AND 
																							e.hnsid=d.hnsid and d.hcid=".$rs->fields['hcid']);
					
					if($lm_rawat=='') $lm_rawat =0;
																												
        	$bed_tot=$base->dbGetOne("select count(a.hbid) 
																		from hotel_room d,hotel_bed a 
																		where d.hrid=a.hrid $sql_add AND d.hcid='".$rs->fields['hcid']."'");
																												
        	$pasien_old=$rs->fields['sebelum'];
        	$pasien_in=$rs->fields['masuk'];
			
			#echo 'start: ' . $start . ' :: end: ' . $end . '<br>'; 
			$end_of_the_day = mktime(0, 0, 0, $m2+1, 0, $y);
			$intervalDay = $next_of_the_day = $jmlPasien = $jmlPasienKeluar = $jmlPasienKeluarHidup = $jmlPasienMatiKurang48 = $jmlPasienMatiLebih48 = 0;
			while($next_of_the_day < $end_of_the_day) {			
				$next_of_the_day = mktime(0, 0, 0, $m1, 1+$intervalDay, $y);
				$theDay	= date('Y-m-d', $next_of_the_day);
				$sql_pasien_lama = "SELECT SUM(x.jml) FROM (
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) < '".$theDay."' AND DATE(a.discharge_date) > '".$theDay."' AND
										  c.hcid=".$rs->fields['hcid']."
									UNION ALL
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) < '".$theDay."' AND a.discharge_date IS NULL AND
										  c.hcid=".$rs->fields['hcid'].") x";
				$jmlPasienLamaPerDay = $base->dbGetOne($sql_pasien_lama);
				
				$sql_pasien_masuk = "SELECT SUM(x.jml) FROM (
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) >= '".$theDay."' AND DATE(a.discharge_date) < '".$theDay."' AND
										  c.hcid=".$rs->fields['hcid']."
									UNION ALL
									SELECT COUNT(a.regpid) as jml
									FROM regpatient a, hotel_bed b, hotel_room c
									WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
										  DATE(a.reg_date) >= '".$theDay."' AND a.discharge_date IS NULL AND
										  c.hcid=".$rs->fields['hcid'].") x";
				$jmlPasienMasukPerDay = $base->dbGetOne($sql_pasien_masuk);
				
				# JUMLAH PASIEN
				$jmlPasien+=(intval($jmlPasienLamaPerDay)+intval($jmlPasienMasukPerDay));
				
				# PASIEN KELUAR HIDUP-HIDUP
				$sql_pasien_keluar_hidup = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND (a.reg_status<>'dead' OR a.reg_status IS NULL) AND
								  a.is_inpatient=true AND a.is_discharged=true";				
				$vkh = $base->dbGetOne($sql_pasien_keluar_hidup);
				$jmlPasienKeluarHidup+=$vkh;
						
				# PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM
				$sql_pasien_mati_kurang_samadengan_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
								  a.is_inpatient=true AND a.is_discharged=true AND
								  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) <= 48";
				$vmk48 = $base->dbGetOne($sql_pasien_mati_kurang_samadengan_48);
				$jmlPasienMatiKurang48+=$vmk48;
				
				# PASIEN KELUAR MATI LEBIH DARI 48 JAM
				$sql_pasien_mati_lebih_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) as keluar_mati_kurang_samadengan_dari_24
							FROM regpatient a, hotel_bed b, hotel_room c
							WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
								  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
								  a.is_inpatient=true AND a.is_discharged=true AND
								  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
										 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
								   ELSE
										 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
								   END) > 48";
				$vml48 = $base->dbGetOne($sql_pasien_mati_lebih_48);			
				$jmlPasienMatiLebih48+=$vml48;
				
				$intervalDay++;
			}
			
			# JUMLAH PASIEN KELUAR = JUMLAH PASIEN KELUAR HIDUP + JUMLAH PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM + JUMLAH PASIEN KELUAR MATI LEBIH DARI 48 JAM;
			$jmlPasienKeluar+=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
			
			# HARI RAWAT 
			$hariRawat = $jmlPasien - $jmlPasienKeluar;
			
			# BOR 
			$borNewFormat = ($bed_tot==0) ? 0 : round((($hariRawat/($bed_tot * $jml_hari)) * 100),2);
			$totBor+=$borNewFormat;
			#$pasien_out=$rs->fields['keluar'];
			$pasien_out=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
        	//$bed_tot=$rs->fields['bed_tot'];
			$pasien_tot=$pasien_old+$pasien_in;
        	$pasien_tot_sisa=$pasien_tot-$pasien_out;
					
        	if($bed_tot!=0)			$bor=round(((($lm_rawat/$jml_hari)/$bed_tot)*100),2);
        	else	$bor=0;
					
        	if($pasien_out!=0)	$tol=round(((($bed_tot * $jml_hari)*(1-($bor/100)))/($pasien_out*1)),2);
        	else	$tol=0;
					
        	if($pasien_out!=0)	$los=round(($lm_rawat/($pasien_out*1)),2);
        	else	$los=0;
					
					if($bed_tot==0)
						$bto =0;
					else
        		$bto=round($pasien_out/$bed_tot,2);
					
					//echo $rs->fields['meninggal_48']."-".$rs->fields['keluar']."<br>";
					
					if($rs->fields['keluar']==0)
						$ndr = 0;
					else	
						$ndr = round(($rs->fields['meninggal_48']/$rs->fields['keluar']) * 1000,2);
        	
					if($rs->fields['keluar']==0)
						$gdr = 0;
					else	
						$gdr = round(($rs->fields['meninggal']/$rs->fields['keluar']) * 1000,2);
					
					//echo $rs->fields['meninggal'];
			
                	$tot1=$tot1+$bed_tot;
                	$tot2=$tot2+$pasien_old;
                	$tot3=$tot3+$pasien_in;
                	$tot4=$tot4+$pasien_tot;
                	$tot5=$tot5+$pasien_out;
                	$tot6=$tot6+$pasien_tot_sisa;
                	$tot7=$tot7+$lm_rawat;
        			
        			$vtkh+=$jmlPasienKeluarHidup;
        			$vtmk48+=$jmlPasienMatiKurang48;
        			$vtml48+=$jmlPasienMatiLebih48;
        			$vthr+=$hariRawat;
					
					$totmeninggal_48 += $rs->fields['meninggal_48'];
					$totmeninggal += $rs->fields['meninggal'];
					
					$totndr = $totndr + $ndr;
					$totgdr = $totgdr + $gdr;
        	
					$tpl->assignDynamic('row',array(
			            'VNO'			=>  $no+1,
			            'VCLASS'	=>  $rs->fields['class_name'],
			            'V1'			=>  $bed_tot,
			            'V2'			=>  $pasien_old,
			            'V3'			=>	$pasien_in,
			            'V4'			=>	$pasien_tot,
			            'V5'			=>	$pasien_out,
			            'V6'			=>	$pasien_tot_sisa,
			            'V7'			=>	$lm_rawat,
			            #'V8'			=>	$bor,
						'V8'			=>	$borNewFormat,
			            'V9'			=>	$los,
			            'V10'			=>	$tol,
			            'V11'			=>	$bto, 
						'VNDR'		=> $ndr,
						'VGDR'		=> $gdr,
						
						'VKH'		=> $jmlPasienKeluarHidup,
						'VMK24'		=> $jmlPasienMatiKurang48,
						'VML24'		=> $jmlPasienMatiLebih48,
						'VHR'		=> $hariRawat,
					));
					$tpl->parseConcatDynamic('row');
					$rs->MoveNext();
					$no++;
        } 
				
	    if($this->get_var('tipe')=='2') $selectd="selected='selected'";
	    if($tot1!=0)$tot8=round(((($tot7/$jml_hari)/$tot1)*100),2);
	    if($tot5!=0)$tot9=round(($tot7/$tot5),2);
			
	    //if($tot5!=0)$tot10=round((($tot7-$tot6)/($tot5)),2);																	
			if($tot5!=0)$tot10=round(((($tot1 * $jml_hari) * (1-($tot8/100)) )/($tot5)),2);			
						
			if($tot5!=0)$totndr = round(($totmeninggal_48/$tot5)*1000,2);
			if($tot5!=0)$totgdr = round(($totmeninggal/$tot5) * 1000,2);
			
	    $tot11=($tot7==0) ? 0 : round($tot5/$tot7,2);
		#echo $tot5."/".$tot7;
		//echo $m2;
	    $tpl->assign(array(
			'XBLN1'		=>	$dt->monthname[$m1],
			'XBLN2'		=>	$dt->monthname[$this->get_var('m2',date("m"))],
			'XTHN'		=>	$y,
			            'VT1'	=>  	$tot1,
			            'VT2'	=>  	$tot2,
			            'VT3'	=>	$tot3,
			            'VT4'	=>	$tot4,
			            'VT5'	=>	$tot5,
			            'VT6'	=>	$tot6,
			            'VT7'	=>	$tot7,
			            #'VT8'	=>	$tot8,
						'VT8'	=>	$totBor,
			            'VT9'	=>	$tot9,
			            'VT10'	=>	$tot10,
			            'VT11'	=>	$tot11, 
									'TVNDR'		=> $totndr,
									'TVGDR'		=> $totgdr,
									
						'VTKH'		=> $vtkh,
						'VTMK24'		=> $vtmk48,
						'VTML24'		=> $vtml48,
						'VTHR'			=> $vthr,
						
			            'SELEC'	=>	$selectd, 
	          'SID'       => MYSID
						));

	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'JML TEMPAT TIDUR'=>$base->getlang('JML TEMPAT TIDUR'),
		'Tersedia'=>$base->getlang('Kapasitas'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'JML PASIEN MASUK'=>$base->getlang('JML PASIEN MASUK'),
		'JUMLAH PASIEN'=>$base->getlang('JML PASIEN'),
		'JUMLAH PASIEN KELUAR'=>$base->getlang('JML PASIEN KELUAR'),
		'JUMLAH PASIEN SISA'=>$base->getlang('JML PASIEN SISA'),
		'LAMA RAWAT'=>$base->getlang('LAMA RAWAT'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'Tutup'		=> $base->getlang('tutup'),
		'Keterangan'=> $base->getlang('Keterangan'),
		'Terakhir'	=> $base->getlang('Terakhir'),
		'JAM'		=> $base->getlang('JAM '),
		'DI PND'	=> $base->getlang('DI PND'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JUMLAH'	=> $base->getlang('JUMLAH'),
		'HARI'		=> $base->getlang('HARI'),
		'KALI'		=> $base->getlang('kali'),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		'HIDUP'		=> $base->getlang('HIDUP'),
		'MATI'		=> $base->getlang('MATI'),
		'Jml'		=> $base->getlang('JML'),
		'HARI RAWAT'=> $base->getlang('HARI RAWAT'),
		));
		
	$this->tpl = $tpl;
	}/*}}}*/


	function sub_lap_rekap_bulan_OLD($base)/*{{{*/
	{
    //echo date("H:i:s",time())."<br>";
    //$awal = $this->myutime();
	 $base->db->debug = true; 
    $tpl = $base->_get_tpl('rekapitulasi_bulanan.html');
		$tpl->defineDynamicBlock('row');
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name\'');
		$tpl->assign(array(
            'COMPANY' => ucfirst($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
		
    $m1=$this->get_var('m1',date("m"));
		$m2=$this->get_var('m2',date("m"));
		$y=$this->get_var('y',date("Y"));
	 
	 //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
    //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

    $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
  //echo 'bulan 1 ' . $m1 . 'bulan 2 '. $m2; 
    
    if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
    $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
    $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('THN',$tgls);
	
    /*
		$sql="SELECT SUM(msk) AS msk, SUM(msk_pin) AS msk_pin, SUM(krl_hdp) AS krl_hdp, SUM(krl_pin) AS krl_pin, 
      SUM(krlk2) AS krlk2, SUM(krll2) AS krll2, SUM(hp) AS hp, SUM(los) AS los, hcid, class
      FROM report_static WHERE bulan >='{$m1}' AND bulan <='{$m2}' AND tahun='{$y}' 
      GROUP BY hcid, class, roomprefix
      ORDER BY roomprefix";*/
    $sql="SELECT SUM(a.msk) AS msk, SUM(a.msk_pin) AS msk_pin, SUM(a.krl_hdp) AS krl_hdp, SUM(a.krl_pin) AS krl_pin, 
      SUM(a.krlk2) AS krlk2, SUM(a.krll2) AS krll2, SUM(a.hp) AS hp, SUM(a.los) AS los, a.hcid, a.class
      FROM report_static a, hotel_class b 
      WHERE a.hcid=b.hcid AND b.status <> '2' AND b.is_temp_closed='f' AND 
      a.bulan >='{$m1}' AND a.bulan <='{$m2}' AND a.tahun='{$y}' 
      GROUP BY a.hcid, a.class, a.roomprefix
      ORDER BY a.roomprefix";

		$rs = $base->dbquery($sql);
		//echo $sql;
    
		if ($rs->EOF){
        $tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
		$tpl->assign('IFEOFNONE','none');
		}else{
		$tpl->assign('IFEOFNONE','');
		}
        
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		while (!$rs->EOF)
		{

      $sblm=$base->dbGetOne("SELECT sebelum FROM report_static WHERE hcid='{$rs->fields['hcid']}' 
                                AND bulan ='{$m1}' AND  tahun='{$y}'");
      
      $sql="SELECT kap,sedia,modify_time FROM report_static WHERE hcid='{$rs->fields['hcid']}' 
        AND bulan ='{$m2}' AND tahun='{$y}'";
      $rs1=$base->dbquery($sql);
      
      $pkrl_hm=$rs->fields['krl_hdp']+$rs->fields['krl_pin']+$rs->fields['krlk2']+$rs->fields['krll2'];
			$inv_tt=$jangka*$rs1->fields['sedia'];

		  $totkap+=$rs1->fields['kap'];
      $tot3+=$rs1->fields['sedia'];
      $tot4+=$sblm;
      $tot5+=$rs->fields['msk'];
      $tot6+=$rs->fields['msk_pin'];
      $tot7+=$rs->fields['msk']+$rs->fields['msk_pin'];
      $tot8+=$rs->fields['krl_hdp'];
      $tot9+=$rs->fields['krl_pin'];
      $tot10+=$rs->fields['krlk2'];
      $tot11+=$rs->fields['krll2'];
      $tot12+=$pkrl_hm;;
      $tothp+=$rs->fields['hp'];
      $totlos+=$rs->fields['los'];
			
			$tpl->assignDynamic('row',array(
            'VNO'			=>  $no+1,
            'VRUANG'	=>  $rs->fields['class'],
            'VJMLTT'	=>  $rs1->fields['sedia'],
            'VKAP'		=>  $rs1->fields['kap'],
            'VJMLPSBLM'	=>$sblm,
            'VPMSK'		=>	$rs->fields['msk'],
            'VPND'		=>	$rs->fields['msk_pin'],
            'VJMLMSK'	=>	$rs->fields['msk']+$rs->fields['msk_pin'],
            'VHDP'		=>	$rs->fields['krl_hdp'],
            'VDIPND'	=>	$rs->fields['krl_pin'],
            'VMENK48'	=>	$rs->fields['krlk2'],
            'VMENL48'	=>	$rs->fields['krll2'],
            'VJMLKLR'	=>	$pkrl_hm,
            'VHP'			=>  $rs->fields['hp'],
            'VLOS'		=>	$rs->fields['los'],
            'VALOS'		=> ($pkrl_hm!=0)?round(($rs->fields['los']/$pkrl_hm),2):'0',
            'VBOR'		=> ($inv_tt!=0)?round((($rs->fields['hp']/$inv_tt)*100),2):'0',
            'VTOI'		=> ($pkrl_hm!=0)?round((($inv_tt-$rs->fields['hp'])/$pkrl_hm),2):'0',
            'VBTO'		=> ($rs1->fields['sedia']!=0)?round(($pkrl_hm/$rs1->fields['sedia']),2):'0',
            'VNDR'		=> ($pkrl_hm!=0)?round((($rs->fields['krll2']/$pkrl_hm)*100),2):'0',
            'VGDR'		=> ($pkrl_hm!=0)?round(((($rs->fields['krll2']+$rs->fields['krlk2'])/$pkrl_hm)*100),2):'0',
            ));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
	
    //----------------jumlah
    $pkrl_hm=$los=$inv_tt=0;	
    $pkrl_hm=$tot12;
    $los=$totlos;
    $inv_tt=$jangka*$tot3;
		
    $tpl->assign(array(
					'TVJMLTT'		=>  $tot3,
					'TVKAP'			=>  $totkap,
					'TVJMLPSBLM'=>	$tot4,
					'TVPMSK'		=>	$tot5,
					'TVPND'			=>	$tot6,
					'TVJMLMSK'	=>	$tot7,
					'TVHDP'			=>	$tot8,
					'TVDIPND'		=>	$tot9,
					'TVMENK48'	=>	$tot10,
					'TVMENL48'	=>	$tot11,
					'TVJMLKLR'	=>	$tot12,
					'TVHP'			=>  $tothp,
					'TVLOS'			=>	$los,
					'TVALOS'		=> ($pkrl_hm!=0)?round(($los/$pkrl_hm),2):'0',
					'TVBOR'			=> ($inv_tt!=0)?round((($tothp/$inv_tt)*100),2):'0',
					'TVTOI'			=> ($pkrl_hm!=0)?round((($inv_tt-$tothp)/$pkrl_hm),2):'0',
					'TVBTO'			=> ($tot3!=0)?round(($pkrl_hm/$tot3),2):'0',
					'TVNDR'			=> ($pkrl_hm!=0)?round((($tot11/$pkrl_hm)*100),2):'0',
					'TVGDR'			=> ($pkrl_hm!=0)?round(((($tot11+$tot10)/$pkrl_hm)*100),2):'0',
          'VUPDATE'   => $dt->dbtstamp2stringlong($rs1->fields['modify_time']),
          'SID'       => MYSID
					));




	$tpl->assign(array(
		'PERIODA'=>$base->getlang('PERIODE'),
		'NO'=>$base->getlang('NO'),
		'RAWAT INAP'=>$base->getlang('RAWAT INAP'),
		'JML TT'=>$base->getlang('JML TT'),
		'Kapasitas'=>$base->getlang('Kapasitas'),
		'Tersedia'=>$base->getlang('Kapasitas'),
		'JML PASIEN SEBELUM'=>$base->getlang('JML PASIEN SEBELUM'),
		'PASIEN MASUK RAWAT'=>$base->getlang('PASIEN MASUK RAWAT'),
		'JML'=>$base->getlang('JML'),
		'HIDUP'=>$base->getlang('JML'),
		'PASIEN KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'MENINGGAL'=>$base->getlang('PASIEN KELUAR'),
		'LAPORAN REKAPITULASI HARIAN PERBANDINGAN DATA KINERJA PROFESIONAL'	=> $base->getlang('Laporan Rekapitulasi Harian Perbandingan Data Kinerja Profesional'),
		'RUANGAN'	=> $base->getlang('RUANGAN'),
		'Hari'		=> $base->getlang('Hari'),
		'Kali'		=> $base->getlang('Kali'),
		'Tutup'		=> $base->getlang('tutup'),
		'Keterangan'=> $base->getlang('Keterangan'),
		'Terakhir'	=> $base->getlang('Terakhir'),
		'JAM'		=> $base->getlang('JAM '),
		'DI PND'	=> $base->getlang('DI PND'),
		'MSK'		=> $base->getlang('MSK'),
		'PND'		=> $base->getlang('PND'),
		'JUMLAH'	=> $base->getlang('JUMLAH'),
		'HARI'		=> $base->getlang('HARI'),
		'KALI'		=> $base->getlang('kali'),
		'Pasien Sisa'=> $base->getlang('Pasien Sisa'),
		));
		
	$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_lap_rekap_sts($base)/*{{{*/
	{
    $dt = new dateparse;
		$d1=1;
		$d2=date("d");		
		$m1=date("m");
		$m2=date("m");
		$y=date("Y");
    
    if(($this->get_var('m')!='')&&($this->get_var('y')!=''))//setup
    {
      $m1=$m2=$this->get_var('m');
      $y=$this->get_var('y');
      $d2=date('t',mktime(0,0,0,$m2,1,$y));
    }
    
    $tstamp = mktime(0,0,0,$m1,$d1,$y);
		$tgl_key1 = date('Y-m-d H:i:s',$tstamp);
		$tstamp = mktime(0,0,0,$m2,$d2,$y);
		$tgl_key2 = date('Y-m-d H:i:s',$tstamp);
    $skr=date('Y-m-d H:i:s');
		
    $sql="SELECT class_name,hcid,kapasitas,roomprefix,(date('$tgl_key2')-date('$tgl_key1'))+1 as jangka FROM hotel_class 
						WHERE is_temp_closed='f' ORDER BY roomprefix";
		$rs = $base->dbquery($sql);
		
    while (!$rs->EOF)
		{

			//utk TEMPAT TIDUR   -----AND (c.create_time<'$tgl_key1' OR c.create_time~~'$tgl_key1%')
			$sql = "
				SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
								WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND c.is_del='f'
								) AS jml_bed 
				FROM hotel_class a WHERE a.hcid='{$rs->fields['hcid']}' AND a.is_temp_closed='f' 
				";
			$rs_tt = $base->dbquery($sql);
			$vtt=intval($rs_tt->fields['jml_bed']);
      $sblm=$this->_patient_sebelum($base,$rs->fields['hcid'],$tgl_key1);
      $masuk=$this->_patient_masuk($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);
			$krl=$this->_patient_keluar($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
			$sisa=$this->_patient_sisa($base,$rs->fields['hcid'],$tgl_key1,$tgl_key2);	
      $hp=$base->dbGetOne("SELECT patient_hp('{$rs->fields['jangka']}', '{$rs->fields['hcid']}', '{$tgl_key1}')");
	    
      $rec=array(
          'hcid'      =>$rs->fields['hcid'],
          'roomprefix'=>$rs->fields['roomprefix'],
          'class'     =>$rs->fields['class_name'],
          'kap'       =>$rs->fields['kapasitas'],
          'sedia'     =>$vtt,
          'sebelum'   =>$sblm,
          'msk'       =>$masuk['msk'],
          'msk_pin'   =>$masuk['pin'],
          'krl_hdp'   =>$krl['hdp'],
          'krl_pin'   =>$krl['dpin'],
          'krlk2'     =>$krl['mtk2'],
          'krll2'     =>$krl['mtl2'],
          'hp'        =>$hp,
          'los'       =>$krl['rwthari']+$sisa['rwthari'],
          'bulan'     =>$m1,
          'tahun'     =>$y,
          'modify_time'=>$skr,
          );	
      $restid=$base->dbGetOne("SELECT restid FROM report_static WHERE hcid='{$rs->fields['hcid']}' AND bulan='{$m1}' 
                                AND tahun='{$y}'");

      $sql1="SELECT * FROM report_static WHERE hcid='{$rs->fields['hcid']}' AND bulan='{$m1}' AND tahun='{$y}'";
      $rs1=$base->dbquery($sql1);
      
      if(empty($restid))
        $sql2=$base->db->getInsertSQL($rs1,$rec);
      else
        $sql2=$base->db->getUpdateSQL($rs1,$rec);

      $rs2=(!empty($sql2))?$base->dbquery($sql2):true;
      
      if($rs2)
        echo "ok";
      else 
        echo "error!!!";
			
      $rs->MoveNext();
		}
	}/*}}}*/
    
    //icep, patient_sebelu_hnsid untuk perlantainya 241013
    function _patient_sebelum_hnsid($base,$hcid,$tgl,$hnsid)/*{{{*/
	{
        return $base->dbGetOne("SELECT patient_sebelum_hnsid('{$hcid}','{$tgl}','{$hnsid}')");
 	}/*}}}*/
  
	function _patient_sebelum($base,$hcid,$tgl)/*{{{*/
	{
        return $base->dbGetOne("SELECT patient_sebelum('{$hcid}','{$tgl}')");
        die("icep"); 
        //langsung di retutn, koding yang bawah gak kepake
        //jml pasien sebelumnya yang udah keluar
        $sql_pa_se1 = "
        		SELECT count(b.regpid) AS jml
        FROM v_pbu_class b 
        WHERE b.hcid='{$hcid}' 
        			AND date(b.start_date) < '{$tgl}' AND date(b.exit_date) >='{$tgl}'
        		";
        
        //jml pasien sebelumnya yang blm keluar
        $sql_pa_se2 = "
        		SELECT count(a.regpid) AS jml FROM v_reg_bed_class a
        		WHERE a.hcid='{$hcid}' AND date(a.reg_date) < '{$tgl}' AND 
        is_discharged='f' AND a.regpid NOT IN 
        		  (SELECT b.regpid FROM v_pbu_class b 
         WHERE b.hcid <>'{$hcid}' AND date(b.start_date) < '{$tgl}' 
        		AND date(b.exit_date) >='{$tgl}')
        		";
        
        
        $pa_se=0;
        //kalau tgl adalah hari ini atau yg akan datang, jgn make cache ...
        $tglt = $base->db->UnixTimeStamp($tgl);
        
        if ($tglt >= time())
        {
            //jml pasien sebelumnya yang udah keluar
            $pa_se +=$base->dbGetOne($sql_pa_se1);
            //jml pasien sebelumnya yang blm keluar
            $pa_se +=$base->dbGetOne($sql_pa_se2);
        }else{
            /*
            //jml pasien sebelumnya yang udah keluar
            $rs = $base->db->CacheExecute($sql_pa_se1);
            $pa_se += $rs->fields['jml'];
            //jml pasien sebelumnya yang blm keluar
            $rs = $base->db->CacheExecute($sql_pa_se2);
            $pa_se += $rs->fields['jml'];
            */
            
            $pa_se +=$base->dbGetOne($sql_pa_se1);
            $pa_se +=$base->dbGetOne($sql_pa_se2);
        }
        return $pa_se;
        //die("icep");
        //echo " pasien sebelum:".$base->dbGetOne("SELECT patient_sebelum('{$hcid}','{$tgl}')")." ".$pa_se;
 	}/*}}}*/
 
	function _patient_sisa($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
		$pa_se=$rwtjam=$rwthari=0;
		$tgl_arr2=split ('[: -]', $tgl2);
		$tgl2a  = date('Y-m-d H:i:s',mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]));
		
		//jml pasien sebelumnya yang udah keluar

			$sql1="SELECT b.regpid,b.pbuid,b.start_date,b.exit_date
						FROM v_pbu_class b WHERE b.hcid='{$hcid}' AND date(b.start_date) < '{$tgl2a}' AND date(b.exit_date)>='{$tgl2a}'";
				//loop trus tanya
			$rs1 = $base->dbquery($sql1);
				while (!$rs1->EOF)
				{
					$tgla=($rs1->fields['start_date'] < $tgl1)?$tgl1:$rs1->fields['start_date'];
					$tglb=($rs1->fields['exit_date'] > $tgl2)?$tgl2:$rs1->fields['exit_date'];
					
					$lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
					$rwtjam +=$lama_rawat['jam'];
					$rwthari+=$lama_rawat['hari'];
					$rs1->MoveNext();
				}
			
			//jml pasien sebelumnya yang blm keluar
			$sql2="SELECT a.regpid,a.reg_date FROM v_reg_bed_class a
						WHERE a.hcid='{$hcid}' AND date(a.reg_date) < '{$tgl2a}' AND is_discharged='f' ";
			$rs2 = $base->dbquery($sql2);
				while (!$rs2->EOF)
				{
					$awal=$base->dbGetOne("SELECT a.exit_date FROM v_pbu_class a WHERE a.pbuid=(SELECT max(pbuid) 
															FROM v_pbu_class WHERE regpid='{$rs2->fields['regpid']}' 
															AND date(exit_date) > '{$tgl1}' AND date(exit_date) <= '{$tgl2}')
                              ");
					if(empty($awal))
					{
						$tglc=($rs2->fields['reg_date'] > $tgl1)?$rs2->fields['reg_date']:$tgl1;
					}
          else
          {
						$tglc=$awal;
					}
					$tgld=$tgl2;
					$lama_rawat1=$this->_hitung_waktu($base,$tglc,$tgld);
					$rwtjam +=$lama_rawdat1['jam'];
					$rwthari+=$lama_rawat1['hari'];
					//if($rs2->fields['regpid']=='8960')echo "<br><B><CENTER>".$lama_rawat1['hari']."</CENTER></B><br>";
					$rs2->MoveNext();
				}
			
			return array('rwtjam'=>$rwtjam,'rwthari'=>$rwthari);
	}/*}}}*/
    
    //patient_masuk_hnsid
    //patient masuk di filter berdasarkan lantai (hnsid)), icep 241013
    function _patient_masuk_hnsid($base,$hcid,$tgl1,$tgl2,$hnsid)/*{{{*/
	{
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        //echo "SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')";
        //die("icep");
        $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk_hnsid('{$hcid}','{$tgl1}','{$tgl2}','{$hnsid}')")));
        return array('msk'=>intval($msk[0]),'pin'=>intval($msk[1]));
        //die("icep"); 
	}/*}}}*/ 

	function _patient_masuk($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        //echo "SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')";
        //die("icep");
        $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')")));
        

$mskk   = $base->dbGetOne("SELECT COUNT(a.pid) as jmlmsk 
        					FROM v_rekap_rain a 
                            LEFT JOIN hotel_bed b ON (b.hbid = a.current_bed_nr)
                            INNER JOIN hotel_room c ON (b.hrid = c.hrid)
                            INNER JOIN hotel_class d ON (d.hcid = c.hcid)
    			INNER JOIN regpatient e ON (a.regpid = e.regpid) 
        					WHERE  (date(a.reg_date) >= '{$tgl1}' AND date(a.reg_date) <= '{$tgl2}') AND a.reg_date IS NOT NULL  AND d.hcid='{$hcid}'");
        

        return array('msk'=>intval($mskk),'pin'=>intval($msk[1]));

//        $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')")));
 //       return array('msk'=>intval($msk[0]),'pin'=>intval($msk[1]));
        //die("icep"); 
        //kodingan yang ke bawah gak dipake
        $msk=$pin=0;
    	$sql1="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
    			FROM v_pbu_class a
    			WHERE a.hcid='{$hcid}' AND date(a.start_date) >= '{$tgl1}' AND date(a.start_date) <= '{$tgl2}'
    			";
	    $rs1 = $base->dbquery($sql1);
		while (!$rs1->EOF)
		{
			//cek masuk rawat
			$cex_msk=$base->dbGetOne("
								SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
								WHERE b.regpid='{$rs1->fields['regpid']}' 
								AND b.exit_date <='{$rs1->fields['start_date']}' AND b.pbuid <'{$rs1->fields['pbuid']}')		
								");
			
            if(empty($cex_msk))
			{
				$msk++;//masuk pertama
			}
			elseif($cex_msk != $hcid)
			{
				$pin++;//masuk pindahan
			}
			$rs1->MoveNext();
		}
		//die("masuk".$cex_msk);
		
		//patient yg blm krl 
		$sql3="SELECT a.regpid,date(a.reg_date) as reg_date FROM v_reg_bed_class a 
        WHERE a.hcid='{$hcid}' AND a.is_discharged='f' AND date(a.reg_date) <= '{$tgl2}' ";
		$rs3 = $base->dbquery($sql3);

		while (!$rs3->EOF)
		{
			//cek masuk rawat
			$pernah=$base->dbGetOne("SELECT count(pbuid) FROM v_pbu_class WHERE regpid='{$rs3->fields['regpid']}'");
			$cex_msk1=$base->dbGetOne("
								SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
								WHERE b.regpid='{$rs3->fields['regpid']}' AND date(a.exit_date) >= '{$tgl1}' 
            AND date(a.exit_date) <= '{$tgl2}') 	
								");
			$tgl_arr=split ('[: -]', $rs3->fields['reg_date']);
			$tglcek  = date('Y-m-d H:i:s',mktime (0,0,0,$tgl_arr[1]  ,$tgl_arr[2],$tgl_arr[0]));
			
			if((empty($cex_msk1))&&(($tglcek >= $tgl1)&&($tglcek <= $tgl2))&&($pernah==0))
			{
				$msk++;//masuk pertama
			}
			elseif(($cex_msk1 != $hcid)&&(!empty($cex_msk1)))
			{
				$pin++;//masuk pindahan
			}
			
			$rs3->MoveNext();
		}
        //var_dump(array('msk'=>$msk,'pin'=>$pin)."</br>");
        //die();
		return array('msk'=>$msk,'pin'=>$pin);
	//end patient masuk
	}/*}}}*/
    function _patient_masukd2($base,$tgl1,$tgl2)/*{{{*/
	{
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        //echo "SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')";
        //die("icep");
        $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk_d2('{$tgl1}','{$tgl2}')")));
        

$mskk   = $base->dbGetOne("SELECT COUNT(a.pid) as jmlmsk 
        					FROM v_rekap_rain a 
                            LEFT JOIN hotel_bed b ON (b.hbid = a.current_bed_nr)
                            INNER JOIN hotel_room c ON (b.hrid = c.hrid)
                            INNER JOIN hotel_class d ON (d.hcid = c.hcid)
    			INNER JOIN regpatient e ON (a.regpid = e.regpid) 
        					WHERE  (date(a.reg_date) >= '{$tgl1}' AND date(a.reg_date) <= '{$tgl2}') AND a.reg_date IS NOT NULL ");
        

        return array('msk'=>intval($mskk),'pin'=>intval($msk[1]));

//        $msk=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_masuk('{$hcid}','{$tgl1}','{$tgl2}')")));
 //       return array('msk'=>intval($msk[0]),'pin'=>intval($msk[1]));
        //die("icep"); 
        //kodingan yang ke bawah gak dipake
        $msk=$pin=0;
    	$sql1="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
    			FROM v_pbu_class a
    			WHERE a.hcid='{$hcid}' AND date(a.start_date) >= '{$tgl1}' AND date(a.start_date) <= '{$tgl2}'
    			";
	    $rs1 = $base->dbquery($sql1);
		while (!$rs1->EOF)
		{
			//cek masuk rawat
			$cex_msk=$base->dbGetOne("
								SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
								WHERE b.regpid='{$rs1->fields['regpid']}' 
								AND b.exit_date <='{$rs1->fields['start_date']}' AND b.pbuid <'{$rs1->fields['pbuid']}')		
								");
			
            if(empty($cex_msk))
			{
				$msk++;//masuk pertama
			}
			elseif($cex_msk != $hcid)
			{
				$pin++;//masuk pindahan
			}
			$rs1->MoveNext();
		}
		//die("masuk".$cex_msk);
		
		//patient yg blm krl 
		$sql3="SELECT a.regpid,date(a.reg_date) as reg_date FROM v_reg_bed_class a 
        WHERE a.hcid='{$hcid}' AND a.is_discharged='f' AND date(a.reg_date) <= '{$tgl2}' ";
		$rs3 = $base->dbquery($sql3);

		while (!$rs3->EOF)
		{
			//cek masuk rawat
			$pernah=$base->dbGetOne("SELECT count(pbuid) FROM v_pbu_class WHERE regpid='{$rs3->fields['regpid']}'");
			$cex_msk1=$base->dbGetOne("
								SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT max(b.pbuid) FROM v_pbu_class b 
								WHERE b.regpid='{$rs3->fields['regpid']}' AND date(a.exit_date) >= '{$tgl1}' 
            AND date(a.exit_date) <= '{$tgl2}') 	
								");
			$tgl_arr=split ('[: -]', $rs3->fields['reg_date']);
			$tglcek  = date('Y-m-d H:i:s',mktime (0,0,0,$tgl_arr[1]  ,$tgl_arr[2],$tgl_arr[0]));
			
			if((empty($cex_msk1))&&(($tglcek >= $tgl1)&&($tglcek <= $tgl2))&&($pernah==0))
			{
				$msk++;//masuk pertama
			}
			elseif(($cex_msk1 != $hcid)&&(!empty($cex_msk1)))
			{
				$pin++;//masuk pindahan
			}
			
			$rs3->MoveNext();
		}
        //var_dump(array('msk'=>$msk,'pin'=>$pin)."</br>");
        //die();
		return array('msk'=>$msk,'pin'=>$pin);
	//end patient masuk
	}/*}}}*/
    //_patient_lamarawat , icep 241013
	function _patient_lamarawat($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
	   $lama_dirawat = 0;
       $lamadirawat = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
                FROM(
                    SELECT
                    (CASE WHEN (date(exit_date) - date(start_date) ) = 0 THEN 1 ELSE (date(exit_date) - date(start_date) ) END)
                     as lamarawat
                                        FROM v_pbu_class a
                                        WHERE a.hcid = '".$hcid."' AND date (a.exit_date) >= '$tgl1' AND date(a.start_date) <= '$tgl2'        
                    ) AS a";


        //if($_SESSION['userdata']->pid=='1') echo '<pre>'.$hcid."=>".$lamadirawat.'</pre>';
        $lama_dirawat = $base->dbGetOne($lamadirawat)+0;
        return $lama_dirawat;
    }/*}}}*/
    
    //_patient_lamarawat_hnsid , icep 241013
	function _patient_lamarawat_hnsid($base,$hcid,$tgl1,$tgl2,$hnsid)/*{{{*/
	{
	   $lama_dirawat = 0;
       $lamadirawat = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
                FROM(
                    SELECT
                    (CASE WHEN (date(exit_date) - date(start_date) ) = 0 THEN 1 ELSE (date(exit_date) - date(start_date) ) END)
                     as lamarawat
                                        FROM v_pbu_class_hnsid a
                                        WHERE a.hcid = '".$hcid."' AND a.hnsid = '".$hnsid."' AND date (a.exit_date) >= '$tgl1' AND date(a.start_date) <= '$tgl2'        
                    ) AS a";


        //if($_SESSION['userdata']->pid=='1') echo '<pre>'.$hcid."=>".$lamadirawat.'</pre>';
        $lama_dirawat = $base->dbGetOne($lamadirawat)+0;
        return $lama_dirawat;
    }/*}}}*/
    
    //_patient_keluar_hnsid , icep 241013
	function _patient_keluar_hnsid($base,$hcid,$tgl1,$tgl2,$hnsid)/*{{{*/
	{
        $hdp=$dpin=$mtk2=$mtl2=$rwtjam=$rwthari=$rujuk=0;
		
		$sql2="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
					FROM v_pbu_class_hnsid a
					WHERE a.hcid='{$hcid}' AND date(a.exit_date) >= '{$tgl1}' AND date(a.exit_date) <= '{$tgl2}' AND a.hnsid='{$hnsid}'
					";
		$rs2 = $base->dbquery($sql2);
				
				while (!$rs2->EOF)
				{
					$tgl_arr2=split ('[: -]', $tgl2);
					$tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
					$tgla=($rs2->fields['start_date'] < $tgl1)?$tgl1:$rs2->fields['start_date'];
					$tglb=($rs2->fields['exit_date'] > $tgl2a)?$tgl2:$rs2->fields['exit_date'];
					
					$lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
					$rwtjam +=$lama_rawat['jam'];
					$rwthari+=$lama_rawat['hari'];
					
					//cek krl rawat
					$cex_krl=$base->dbGetOne("
										SELECT a.hcid FROM v_pbu_class_hnsid a WHERE a.pbuid = (SELECT min(b.pbuid) FROM v_pbu_class_hnsid b 
										WHERE b.regpid='{$rs2->fields['regpid']}' 
										AND b.start_date >='{$rs2->fields['exit_date']}' AND b.pbuid >'{$rs2->fields['pbuid']}' AND b.hnsid='$hnsid')		
										");
										
					if(empty($cex_krl))
					{
						$sql_mati="SELECT reg_status,is_discharged,(date(discharge_date)-date(reg_date)) as jml_hari,hcid 
											FROM v_reg_bed_class_hnsid WHERE regpid='{$rs2->fields['regpid']}' AND hnsid='$hnsid'";
						$rsm = $base->dbquery($sql_mati);
						
						if($rsm->fields['is_discharged']=='t')
						{
							if($rsm->fields['reg_status']=='dead')
							{
									if($rsm->fields['jml_hari']<=2)
									{
										$mtk2++;//mati < 48jam
									}
                                    else
                                    {
										$mtl2++;//mati > 48jam
									}
                            }else if($rsm->fields['reg_status']=='rujuk'){
                                $rujuk++; //keluar rujuk
                            }
                            else
                            {
									$hdp++;//krl hidup
                            }
						}
                        else
                        {
								//$cex_dpin=$base->dbGetOne("SELECT a.hcid FROM v_reg_bed_class a WHERE a.regpid='{$rs2->fields['regpid']}'");
								if($rsm->fields['hcid'] != $hcid)$dpin++;
						}

					}
					elseif($cex_krl != $hcid)
					{
						$dpin++;//dipindahkan
					}
					
					$rs2->MoveNext();
				}
				return array('hdp'=>$hdp,'dpin'=>$dpin,'mtk2'=>$mtk2,'mtl2'=>$mtl2,'rwtjam'=>$rwtjam,'rwthari'=>$rwthari,'rujuk'=>$rujuk);
	}/*}}}*/
    //pasien keluar tanpa hcid
	function _patient_keluard2($base,$tgl1,$tgl2)/*{{{*/
    {
    /*echo "SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')";
    $krl=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')")));
        return array(
        'hdp'=>intval($krl[0]),
        'dpin'=>intval($krl[1]),
        'mtk2'=>intval($krl[2]),
        'mtl2'=>intval($krl[3]),
        'rwtjam'=>0,
        'rwthari'=>0
        );
        */
    $hdp=$dpin=$mtk2=$mtl2=$rwtjam=$rwthari=0;
        
        $sql2="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
                    FROM v_pbu_class a
                    WHERE date(a.exit_date) >= '{$tgl1}' AND date(a.exit_date) <= '{$tgl2}'
                    ";
        $rs2 = $base->dbquery($sql2);
                
                while (!$rs2->EOF)
                {
                    $tgl_arr2=split ('[: -]', $tgl2);
                    $tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
                    $tgla=($rs2->fields['start_date'] < $tgl1)?$tgl1:$rs2->fields['start_date'];
                    $tglb=($rs2->fields['exit_date'] > $tgl2a)?$tgl2:$rs2->fields['exit_date'];
                    
                    $lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
                    $rwtjam +=$lama_rawat['jam'];
                    $rwthari+=$lama_rawat['hari'];
                    
                    //cek krl rawat
                    // $cex_krl=$base->dbGetOne("
                    //                     SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT min(b.pbuid) FROM v_pbu_class b 
                    //                     WHERE b.regpid='{$rs2->fields['regpid']}' 
                    //                     AND b.start_date >='{$rs2->fields['exit_date']}' AND b.pbuid >'{$rs2->fields['pbuid']}')        
                    //                     ");
                                        
                    if(empty($cex_krl))
                    {
                        $sql_mati="SELECT reg_status,is_discharged,(date(discharge_date)-date(reg_date)) as jml_hari ---,hcid 
                                            FROM v_reg_bed_class WHERE regpid='{$rs2->fields['regpid']}'";
                        $rsm = $base->dbquery($sql_mati);
                        
                        if($rsm->fields['is_discharged']=='t')
                        {
                            if($rsm->fields['reg_status']=='dead')
                            {
                                    if($rsm->fields['jml_hari']<=2)
                                    {
                                        $mtk2++;//mati < 48jam
                                    }
                  else
                  {
                                        $mtl2++;//mati > 48jam
                                    }
              }
              else
              {
                                    $hdp++;//krl hidup
              }
                        }
            else
            {
                                //$cex_dpin=$base->dbGetOne("SELECT a.hcid FROM v_reg_bed_class a WHERE a.regpid='{$rs2->fields['regpid']}'");
                                if($rsm->fields['hcid'] != $hcid)$dpin++;
                        }

                    }
                    elseif($cex_krl != $hcid)
                    {
                        $dpin++;//dipindahkan
                    }
                    
                    $rs2->MoveNext();
                }
                return array('hdp'=>$hdp,'dpin'=>$dpin,'mtk2'=>$mtk2,'mtl2'=>$mtl2,'rwtjam'=>$rwtjam,'rwthari'=>$rwthari);
    }/*}}}*/
	//end pasien keluar tanpa hcid
    //last modif icep, tambah keluar rujuk, 241013
    function _patient_keluar($base,$hcid,$tgl1,$tgl2)/*{{{*/
	{
    /*echo "SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')";
  	$krl=split('[,]',str_replace('{','',$base->dbGetOne("SELECT patient_keluar('{$hcid}','{$tgl1}','{$tgl2}')")));
		return array(
        'hdp'=>intval($krl[0]),
        'dpin'=>intval($krl[1]),
        'mtk2'=>intval($krl[2]),
        'mtl2'=>intval($krl[3]),
        'rwtjam'=>0,
        'rwthari'=>0
        );
		*/
        $hdp=$dpin=$mtk2=$mtl2=$rwtjam=$rwthari=$rujuk=0;
		
		$sql2="SELECT a.regpid,a.pbuid,a.start_date,a.exit_date
					FROM v_pbu_class a
                    LEFT JOIN hotel_bed b ON (a.regpid=b.regpid)
					WHERE a.hcid='{$hcid}' AND date(a.exit_date) >= '{$tgl1}' AND date(a.exit_date) <= '{$tgl2}'
  					ORDER BY pbuid desc ";
		$rs2 = $base->dbquery($sql2);
        
				while (!$rs2->EOF)
				{
					$tgl_arr2=split ('[: -]', $tgl2);
					$tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
					$tgla=($rs2->fields['start_date'] < $tgl1)?$tgl1:$rs2->fields['start_date'];
					$tglb=($rs2->fields['exit_date'] > $tgl2a)?$tgl2:$rs2->fields['exit_date'];
					
					$lama_rawat=$this->_hitung_waktu($base,$tgla,$tglb);
					$rwtjam +=$lama_rawat['jam'];
					$rwthari+=$lama_rawat['hari'];
					
					//cek krl rawat
					$cex_krl=$base->dbGetOne("
										SELECT a.hcid FROM v_pbu_class a WHERE a.pbuid = (SELECT min(b.pbuid) FROM v_pbu_class b 
										WHERE b.regpid='{$rs2->fields['regpid']}' 
										AND b.start_date >='{$rs2->fields['exit_date']}' AND b.pbuid >'{$rs2->fields['pbuid']}')		
										");
                                        										
					if(empty($cex_krl))
					{
						$sql_mati="SELECT reg_status,is_discharged,(date(discharge_date)-date(reg_date)) as jml_hari,hcid 
											FROM v_reg_bed_class WHERE regpid='{$rs2->fields['regpid']}' AND hcid='".$hcid."'";
						$rsm = $base->dbquery($sql_mati);
                        
						
						if($rsm->fields['is_discharged']=='t')
						{
							if($rsm->fields['reg_status']=='dead')
							{
								if($rsm->fields['jml_hari']<=2)
								{
									$mtk2++;//mati < 48jam
								}
                                else
                                {
									$mtl2++;//mati > 48jam
								}
                            }else if($rsm->fields['reg_status']=='rujuk'){//add icep
                                $rujuk++; //keluar rujuk
                            }
                            else
                            {
								$hdp++;//krl hidup
                            }
						}
                        else
                        {
								//$cex_dpin=$base->dbGetOne("SELECT a.hcid FROM v_reg_bed_class a WHERE a.regpid='{$rs2->fields['regpid']}'");
								if($rsm->fields['hcid'] != $hcid)$dpin++;
						}

					}
					elseif($cex_krl != $hcid)
					{
						$dpin++;//dipindahkan
                        
                        //pasien di pindahkan tidak di hitung saur bu etty
                        $dpin =0;
                        
					}
					
					$rs2->MoveNext();
				}

                //pasien di pindahkan tidak di hitung saur bu etty
                $dpin =0;

    
    				return array('hdp'=>$hdp,'dpin'=>$dpin,'mtk2'=>$mtk2,'mtl2'=>$mtl2,'rwtjam'=>$rwtjam,'rwthari'=>$rwthari,'rujuk'=>$rujuk);
	}/*}}}*/

	function _hitung_waktu($base,$tgl1,$tgl2)/*{{{*/
	{
		//jam
		$tgl1=substr($tgl1,0,16);
		$tgl2=substr($tgl2,0,16);
		$jam =intval((strtotime($tgl2)-strtotime($tgl1))/3600);
		//hari
		$tgl_arr1=split ('[: -]', $tgl1);
		$tgl1a  =mktime (0,0,0,$tgl_arr1[1]  ,$tgl_arr1[2],$tgl_arr1[0]);
		$tgl_arr2=split ('[: -]', $tgl2);
		$tgl2a  = mktime (0,0,0,$tgl_arr2[1]  ,$tgl_arr2[2]+1,$tgl_arr2[0]);
		 
		$hari=intval(($tgl2a-$tgl1a)/86400); 
		return array('jam'=>$jam,'hari'=>$hari);
	}/*}}}*/
    
    //======Sensus Harian Pasien Rawat Inap Bulan===
  //last modif icep 24102013
  function sub_sensus_harian_bulan($base)/*{{{*/
  {
        //$base->db->debug = true; 
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;  
        $xls = $this->get_var('xls', 'f');
        if($xls=='t') {
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=sensus_harian_ranap_perbln_'.$this->get_var('m',date('m')).'_'.$this->get_var('y',date('Y')).'.xls');
    		$tpl = $base->_get_tpl('sensus_harian_pasien_xls.html');
    	} else $tpl = $base->_get_tpl('sensus_harian_pasien.html');         
        //$tpl = $base->_get_tpl('sensus_harian_pasien.html');
        $tpl->defineDynamicBlock('row');
        $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
        $dt = new dateparse;
        $hcid=$this->get_var('hcid');
        if (!$hcid) $hcid=1;
    	$d=$this->get_var('d',date('d'));
        $m=$this->get_var('m',date('m'));
        $y=$this->get_var('y',date('Y'));
        $hnsid = $this->get_var('hnsid');
    	/*
    	$dd=$this->get_var('dd',date('d'));
        $mm=$this->get_var('mm',date('m'));
        $yy=$this->get_var('yy',date('Y'));
    	*/
        if (!$m) $m=date("m");
        if (!$y) $y=date("Y");
        //echo $y.date('Y');
        $vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;
    
        $tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
        //bulan&tahun
    	#$tgls .= "<select name=\"d\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";
    	/*
    	$tgls .= " S/D <select name=\"dd\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($dd)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"mm\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($mm)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"yy\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($yy,$yy-3,$yy)."</select>\r\n";
    	*/
    
        $tpl->Assign('BLN',$tgls);
    
        //utk kelas
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND hcid NOT IN (0,8) ORDER BY hcid";
        $rs = $base->dbquery($sql);
        
        //utk nurse station
        $sqlhnsid = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
        $cbhnsid = $base->dbquery($sqlhnsid);
            
        $tpl->assign(array(
              'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class="textbox"'),
              'CBHNSID'=> $cbhnsid->getMenu2('hnsid', $hnsid, true, false,0,'id="hnsid"'),  
        ));
        //if($_SESSION['userdata']->pid=='1') echo "tgl_key1=".$tgl_key1;
        if($hnsid!='')
            $addSqlTT = " AND d.hnsid='".$hnsid."' "; 
        
        $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
                    WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time)<=date('$tgl_key1') AND c.is_del='f' ".$addSqlTT.") AS jml_bed 
                FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f' ";
        $rs_tt = $base->dbquery($sql);
        $jmltt=intval($rs_tt->fields['jml_bed']);
        $tpl->assign('JMLTT',$jmltt);
    
    
        $lastday = date('t',mktime (0,0,0,$m,1,$y));
        for($i=1;$i<=$lastday;$i++)
        {
            $now=date('Y-m-d H:i:s');
            $day= date('Y-m-d H:i:s',mktime (0,0,0,$m,$i,$y));
            $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$i+1,$y));
            
            if($day > $now)
            {
                $tpl->assignDynamic('row',array(
                    'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                    'VNO'     =>  $i,
                    'VPAWAL'  => '-',
                    'VPMSK'   => '-',
                    'VPPND'   =>  '-',
                    'VPJML'   =>  '-',
                    'VKHDP'   =>  '-',
                    'VKPND'   =>  '-',
                    'VKMATI1' =>  '-',
                    'VKMATI2' =>  '-',
                    'VKMATI3' =>  '-',
                    'VKJML'   =>  '-',
                    'VLMRWT'  =>  '-',
                    'VAKHIR'  =>  '-',
                    'VKRJK'   =>  '-',
                    'VMKHSAMA'=>  '-',
                    ));
            }else{
                $p_awal = ($hnsid!='')? $this->_patient_sebelum_hnsid($base,$hcid,$day,$hnsid) : $this->_patient_sebelum($base,$hcid,$day);
                $p_akhir= ($hnsid!='')? $this->_patient_sebelum_hnsid($base,$hcid,$nextday,$hnsid) : $this->_patient_sebelum($base,$hcid,$nextday);
                $p_msk  = ($hnsid!='')? $this->_patient_masuk_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_masuk($base,$hcid,$day,$day);
                $p_krl  = ($hnsid!='')? $this->_patient_keluar_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_keluar($base,$hcid,$day,$day);
                $p_lama_rwt = ($hnsid!='')? $this->_patient_lamarawat_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_lamarawat($base,$hcid,$day,$day);
                
                //pasien masuk dan keluar registrasi di hari yang sama
                $sql_hnsid = ($hnsid!='')? " AND a.hnsid = '".$hnsid."' " : " ";
                $p_harisama = "
                    SELECT sum(harisama)+0 AS jml_harisama
                    FROM(
                        SELECT
                        (CASE WHEN (date(discharge_date) - date(reg_date) ) = 0 THEN 1 ELSE 0  END)
                         as harisama
                        FROM v_reg_bed_class_hnsid a
                        WHERE a.hcid = '".$hcid."' ".$sql_hnsid."
                        	AND date (a.reg_date) >= '".$day."' AND date(a.discharge_date) <= '".$day."'       
                        ) AS a";


                $jml_p_harisama = $base->dbGetOne($p_harisama)+0;
                
                //echo round($p_msk['msk']);
                $tpl->assignDynamic('row',array(
                    'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                    'VNO'     =>  $i,
                    'VPAWAL'  =>  $p_awal,
                    'VPMSK'   =>  $p_msk['msk'],
                    'VPPND'   =>  $p_msk['pin'],
                    'VPJML'   =>  $p_msk['pin']+$p_msk['msk']+$p_awal,
                    'VKHDP'   =>  $p_krl['hdp'],
                    'VKRJK'   =>  $p_krl['rujuk'],
                    'VKMATI1' =>  $p_krl['mtk2']+$p_krl['mtl2'],
                    'VKMATI2' =>  $p_krl['mtk2'],
                    'VKMATI3' =>  $p_krl['mtl2'],
                    'VKJML'   =>  $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'],
                    'VKPND'   =>  $p_krl['dpin'],
                    'VLMRWT'  =>  $p_lama_rwt,
                    'VAKHIR'  =>  $p_akhir,
                    'VMKHSAMA'=>  $jml_p_harisama,
                ));
                
                //utk jumlah keseluruhan
                $VTPAWAL += $p_awal;
                $VTPMSK  += $p_msk['msk'];
                $VTPPND  += $p_msk['pin'];
                $VTPJML  += $p_msk['pin']+$p_msk['msk']+$p_awal;
                $VTKHDP  += $p_krl['hdp'];
                $VTKRJK  += $p_krl['rujuk'];
                $VTKMATI1+= $p_krl['mtk2']+$p_krl['mtl2'];
                $VTKMATI2+= $p_krl['mtk2'];
                $VTKMATI3+= $p_krl['mtl2'];
                $VTKJML  += $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'];
                $VTLMRWT += $p_lama_rwt;
                $VTAKHIR += $p_akhir;
                $VTKPND  += $p_krl['dpin'];
                $VTMKHSAMA += $jml_p_harisama;
                
                //echo "<br/>vjml3=".$vjml13." awal=".$p_msk['msk'];
            }
            $tpl->parseConcatDynamic('row');
            
        }
        //--------assign jumlah keseluruhan---------
        $tpl->assign(array(
              'VTPAWAL'     =>  $VTPAWAL,
              'VTPMSK'      =>  $VTPMSK,
              'VTPPND'      =>  $VTPPND,
              'VTPJML'      =>  $VTPJML,
              'VTKHDP'      =>  $VTKHDP,
              'VTKPND'      =>  $VTKPND,
              'VTKMATI1'    =>  $VTKMATI1,
              'VTKMATI2'    =>  $VTKMATI2,
              'VTKMATI3'    =>  $VTKMATI3,
              'VTKJML'      =>  $VTKJML,
              'VTLMRWT'     =>  $VTLMRWT,
              'VTAKHIR'     =>  $VTAKHIR,
              'VTKRJK'      =>  $VTKRJK,
              'VTMKHSAMA'   =>  $VTMKHSAMA,
        ));
    
        $nama_kelas = $base->dbGetOne('Select class_name from hotel_class where hcid='.$hcid.'');
    	$tpl->assign(array(
    		'SENSUS_HARIAN_PASIEN_RAWAT_INAP_PER_BULAN'=>$base->getlang('Sensus Harian Pasien Rawat Inap Per Bulan'),
    		'BULAN'=>$base->getlang('BULAN'),
    		'INST'=>$base->getlang('INST'),
    		'Tampil'=>$base->getlang('Tampil'),
    		'JUMLAH_TEMPAT_TIDUR'=>$base->getlang('JUMLAH TEMPAT TIDUR'),
    		'TGL'=>$base->getlang('TGL'),
    		'PASIEN'=>$base->getlang('PASIEN'),
    		'AWAL'=>$base->getlang('AWAL'),
    		'MASUK'=>$base->getlang('MASUK'),
    		'PINDAHAN'=>$base->getlang('PINDAHAN'),
    		'JML'=>$base->getlang('JuMLah'),
    		'PASIEN_KELUAR'=>$base->getlang('PASIEN KELUAR'),
    		'KLR_HIDUP'=>$base->getlang('Keluar HIDUP'),
    		'DIPINDAHKAN'=>$base->getlang('DIPINDAHKAN'),
    		'MENINGGAL'=>$base->getlang('MENINGGAL'),
    		'AKHIR'=>$base->getlang('AKHIR'),
    		'JAM'	=> $base->getLang('JAM '),
            'PERIODA' => "PERIODA : ".$m."-".$y." (".$nama_kelas.")",
            'RUJUK' => $base->getlang('Rujukan'),
            'LAMARAWAT' => $base->getlang('Lama Rawat'),
            'MASUKLUAR' => $base->getlang('Masuk Keluar Reg.'),
            'HARISAMA' => $base->getlang('Hari yang sama'),
		));
        $this->tpl = $tpl;
    }/*}}}*/

	//======Sensus Harian Pasien Rawat Inap Bulan===
  function sub_sensus_harian_bulan_old241013($base)/*{{{*/
  {
    //$base->db->debug = true; 
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;  
    $xls = $this->get_var('xls', 'f');
    if($xls=='t') {
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=sensus_harian_ranap_perbln_'.$this->get_var('m',date('m')).'_'.$this->get_var('y',date('Y')).'.xls');
		$tpl = $base->_get_tpl('sensus_harian_pasien_xls.html');
	} else $tpl = $base->_get_tpl('sensus_harian_pasien.html');         
    //$tpl = $base->_get_tpl('sensus_harian_pasien.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $hcid=$this->get_var('hcid');
    if (!$hcid) $hcid=1;
	$d=$this->get_var('d',date('d'));
    $m=$this->get_var('m',date('m'));
    $y=$this->get_var('y',date('Y'));
    $hnsid = $this->get_var('hnsid');
	/*
	$dd=$this->get_var('dd',date('d'));
    $mm=$this->get_var('mm',date('m'));
    $yy=$this->get_var('yy',date('Y'));
	*/
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    //echo $y.date('Y');
    $vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;

    $tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
	#$tgls .= "<select name=\"d\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";
	/*
	$tgls .= " S/D <select name=\"dd\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($dd)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"mm\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($mm)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"yy\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($yy,$yy-3,$yy)."</select>\r\n";
	*/

    $tpl->Assign('BLN',$tgls);

    //utk kelas
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND hcid NOT IN (0,8) ORDER BY hcid";
    $rs = $base->dbquery($sql);
    
    //utk nurse station
    $sqlhnsid = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
    $cbhnsid = $base->dbquery($sqlhnsid);
        
    $tpl->assign(array(
          'CLASS'  => $rs->getMenu2('hcid',$hcid,false,false,0,'class="textbox"'),
          'CBHNSID'=> $cbhnsid->getMenu2('hnsid', $hnsid, true, false,0,'id="hnsid"'),  
    ));
    //if($_SESSION['userdata']->pid=='1') echo "tgl_key1=".$tgl_key1;
    if($hnsid!='')
        $addSqlTT = " AND d.hnsid='".$hnsid."' "; 
    
    $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
                WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time)<=date('$tgl_key1') AND c.is_del='f' ".$addSqlTT.") AS jml_bed 
            FROM hotel_class a WHERE a.hcid=$hcid AND a.is_temp_closed='f' ";
    $rs_tt = $base->dbquery($sql);
    $jmltt=intval($rs_tt->fields['jml_bed']);
    $tpl->assign('JMLTT',$jmltt);


    $lastday = date('t',mktime (0,0,0,$m,1,$y));
    for($i=1;$i<=$lastday;$i++)
    {
        $now=date('Y-m-d H:i:s');
        $day= date('Y-m-d H:i:s',mktime (0,0,0,$m,$i,$y));
        $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$i+1,$y));
        
        if($day > $now)
        {
            $tpl->assignDynamic('row',array(
                'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                'VNO'     =>  $i,
                'VPAWAL'  => '-',
                'VPMSK'   => '-',
                'VPPND'   =>  '-',
                'VPJML'   =>  '-',
                'VKHDP'   =>  '-',
                'VKPND'   =>  '-',
                'VKMATI1' =>  '-',
                'VKMATI2' =>  '-',
                'VKMATI3' =>  '-',
                'VKJML'   =>  '-',
                'VLMRWT'  =>  '-',
                'VAKHIR'  =>  '-'
                ));
        }else{
            $p_awal = ($hnsid!='')? $this->_patient_sebelum_hnsid($base,$hcid,$day,$hnsid) : $this->_patient_sebelum($base,$hcid,$day);
            $p_akhir= ($hnsid!='')? $this->_patient_sebelum_hnsid($base,$hcid,$nextday,$hnsid) : $this->_patient_sebelum($base,$hcid,$nextday);
            $p_msk  = ($hnsid!='')? $this->_patient_masuk_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_masuk($base,$hcid,$day,$day);
            $p_krl  = ($hnsid!='')? $this->_patient_keluar_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_keluar($base,$hcid,$day,$day);
            
            //echo round($p_msk['msk']);
            $tpl->assignDynamic('row',array(
                'VBG'=>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                'VNO' =>  $i,
                'VPAWAL'  =>  $p_awal,
                'VPMSK'   =>  $p_msk['msk'],
                'VPPND'   =>  $p_msk['pin'],
                'VPJML'   =>  $p_msk['pin']+$p_msk['msk']+$p_awal,
                'VKHDP'   =>  $p_krl['hdp'],
                'VKPND'   =>  $p_krl['dpin'],
                'VKMATI1' =>  $p_krl['mtk2']+$p_krl['mtl2'],
                'VKMATI2' =>  $p_krl['mtk2'],
                'VKMATI3' =>  $p_krl['mtl2'],
                'VKJML'   =>  $p_krl['dpin']+$p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'],
                'VLMRWT'  =>  $vlmrwt,
                'VAKHIR'  =>  $p_akhir
            ));
            
            //utk jumlah keseluruhan
            $vjml2+=$p_awal;
            $vjml3+=$p_msk['msk'];
            $vjml4+=$p_msk['pin'];
            $vjml5+=$p_msk['pin']+$p_msk['msk']+$p_awal;
            $vjml6+=$p_krl['hdp'];
            $vjml7+=$p_krl['dpin'];
            $vjml8+=$p_krl['mtk2']+$p_krl['mtl2'];
            $vjml9+=$p_krl['mtk2'];
            $vjml10+=$p_krl['mtl2'];
            $vjml11+=$p_krl['dpin']+$p_krl['hdp']+$p_krl['mtk2']+$p_krl['mtl2'];
            $vjml12+=$vlmrwt;
            $vjml13+=$p_akhir;
            //echo "<br/>vjml3=".$vjml13." awal=".$p_msk['msk'];
        }
        $tpl->parseConcatDynamic('row');
        
    }
    //--------assign jumlah keseluruhan---------
    $tpl->assign(array(
          'VJML2' =>  $vjml2,
          'VJML3' =>  $vjml3,
          'VJML4' =>  $vjml4,
          'VJML5' =>  $vjml5,
          'VJML6' =>  $vjml6,
          'VJML7' =>  $vjml7,
          'VJML8' =>  $vjml8,
          'VJML9' =>  $vjml9,
          'VJML10'  =>  $vjml10,
          'VJML11'  =>  $vjml11,
          'VJML12'  =>  $vjml12,
          'VJML13'  =>  $vjml13
    ));

    $nama_kelas = $base->dbGetOne('Select class_name from hotel_class where hcid='.$hcid.'');
	$tpl->assign(array(
		'SENSUS_HARIAN_PASIEN_RAWAT_INAP_PER_BULAN'=>$base->getlang('Sensus Harian Pasien Rawat Inap Per Bulan'),
		'BULAN'=>$base->getlang('BULAN'),
		'INST'=>$base->getlang('INST'),
		'Tampil'=>$base->getlang('Tampil'),
		'JUMLAH_TEMPAT_TIDUR'=>$base->getlang('JUMLAH TEMPAT TIDUR'),
		'TGL'=>$base->getlang('TGL'),
		'PASIEN'=>$base->getlang('PASIEN'),
		'AWAL'=>$base->getlang('AWAL'),
		'MASUK'=>$base->getlang('MASUK'),
		'PINDAHAN'=>$base->getlang('PINDAHAN'),
		'JML'=>$base->getlang('JuMLah'),
		'PASIEN_KELUAR'=>$base->getlang('PASIEN KELUAR'),
		'KLR_HIDUP'=>$base->getlang('Keluar HIDUP'),
		'DIPINDAHKAN'=>$base->getlang('DIPINDAHKAN'),
		'MENINGGAL'=>$base->getlang('MENINGGAL'),
		'AKHIR'=>$base->getlang('AKHIR'),
		'JAM'	=> $base->getLang('JAM '),
        'PERIODA' => "PERIODA : ".$m."-".$y." (".$nama_kelas.")",
	
			));
    $this->tpl = $tpl;
  }/*}}}*/


  function sub_rekap_rain($base)/*{{{*/
	{
			$is_excel = $this->get_var('is_excel');
			$row = $this->get_var('row');
			$start	= $this->get_var('tgl1',date('d-m-Y'));		
			$end	= $this->get_var('tgl2',date('d-m-Y'));			
			$hcid = $this->get_var('hcid');
			$wing = $this->get_var('wing');
			#if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			
			if($is_excel==1) {
				$tpl = $base->_get_tpl('rekap_rain_xls.html');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=rekap_pasien_rawat_inap_'.$start.'-'.$end.'.xls');
				
				$tpl->assign(array(
						'DATE' =>  'Periode :'. $start." S/d ".$end ,
				));
			} else 
				$tpl = $base->_get_tpl('rekap_rain.html');
			
			$tpl->defineDynamicBlock('row');
			$dt = new dateparse;
			
			$sql="SELECT UPPER(room_location), UPPER(room_location) 
						FROM hotel_room 
						WHERE is_del='f' AND LOWER(room_location) != 'rwi campuran' 
						GROUP BY UPPER(room_location)
						ORDER BY UPPER(room_location)";
			$rs=$base->dbquery($sql);
			$cbwing=$rs->getMenu2('wing',$wing,true,0,true,'class="textbox"');

			$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
			$rs = $base->dbquery($sql);
			
			$save_to_excel = '<input type="button" value = "All to Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&tgl1='.$start.'&tgl2='.$end.'&hcid='.$hcid.'&wing='.$wing.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
			
			$tpl->assign(array(
					'tgl1' => $start,
					'tgl2' => $end,
					'WING' => $cbwing,
          'CLASS' => $rs->getMenu2('hcid',$hcid,true,false,0,'class=textbox"'),
					'VWING' => $wing,
				        'VKELAS' => ($hcid) ? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid") : "",
					'SAVE_TO_EXCEL' => $save_to_excel,
					
					'JUDUL'		    	=>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),
					'PERIODA'				=>	$base->getLang('Periode'),
					'LKELAS'				=>	$base->getLang('Kelas'),
					'LWING'					=>	$base->getLang('Wing'),
					'TAMPIL'				=>  $base->getLang('Tampil'),
			));	
			
			if($this->get_var('cmd')=="act")
    	{
					/*$sql = "SELECT a.*
									FROM v_rekap_rain a
									WHERE DATE(a.reg_date) >= '".$start."' AND DATE(a.reg_date) <= '".$end."' 
									ORDER BY a.reg_date";*/
					/*$sql = "SELECT * FROM (
										(SELECT c.pid, c.name_real, c.name_marga, b.regpid, a.start_date as reg_date,
														a.exit_date as discharge_date, b.reg_procedure, 
														CASE
														 WHEN b.referrer_dr::text <> 'Keinginan Sendiri' ::character
															varying::text THEN 'rujukan' ::text
														 ELSE 'sendiri' ::text
													 END AS kedatangan,
													 (
														SELECT (((m.short_id::text || ' ' ::character varying::text) ||
														 n.name_real::text) || ' ' ::character varying::text) || m.ir_code::text
														FROM person n,
																 emp m
														WHERE n.pid = m.pid AND
																	n.pid = b.doctor_id
													 ) AS nama_dokter,
													 b.reg_status,
													 CASE
														 WHEN b.referrer_dr::text = 'Dari Luar' ::character varying::text THEN
															'Luar:<br>' ::text || b.referrer_name::text
														 WHEN b.referrer_dr::text = 'Dokter BMC' ::character varying::text THEN
															'Dalam:<br>' ::text ||((
																											SELECT x.nama
																											FROM list_dokter x
																											WHERE x.pid = b.referrer_internal_dr
													 ))
														 ELSE '-' ::text
													 END AS perujuk,
													 c.addr_str,
													 (
														SELECT ((((COALESCE(x.class_name::text, '' ::text) || ' - ' ::text) ||
														 COALESCE(x.room_location::text, '' ::text)) || ' ( ' ::text) ||
															COALESCE(x.bed_prefix::text, '' ::text)) || ' ) ' ::text
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) AS last_bed,
													 a.hbid, 
													 (
														SELECT x.hcid
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) AS hcid, 
													 (
														SELECT x.room_location
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) as room_location
										FROM patient_bed_usage a, regpatient b, person c
										WHERE a.regpid = b.regpid AND b.pid = c.pid AND a.hbid_to IS NOT NULL AND
												 ((DATE(a.start_date) >= '".$start."' AND DATE(a.exit_date) <= '".$end."') OR DATE(a.exit_date) = '".$end."') )
										UNION ALL 
										(SELECT 
													a.pid, a.name_real, a.name_marga, a.regpid,
													(SELECT y.start_date
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) as reg_date,
													(SELECT y.exit_date
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) as discharge_date, 
													a.reg_procedure, a.kedatangan, a.nama_dokter, a.reg_status,
													a.perujuk, a.addr_str, a.last_bed, a.current_bed_nr as hbid, 
													 (
														SELECT x.hcid
														FROM vhotel_allbed x
														WHERE x.hbid = a.current_bed_nr
													 ) AS hcid, 
													 (
														SELECT x.room_location
														FROM vhotel_allbed x
														WHERE x.hbid = a.current_bed_nr
													 ) as room_location
										FROM v_rekap_rain a
										WHERE ((SELECT DATE(y.start_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) >= '".$start."' AND
													(SELECT DATE(y.exit_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) <= '".$end."') OR 
													(SELECT DATE(y.exit_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) = '".$end."'
													)     
										) aa WHERE 1=1";
											
					if($hcid) $sql .= " AND aa.hcid = $hcid";
					if($wing) $sql .= " AND UPPER(trim(aa.room_location)) = trim('$wing')";
					$sql .= " ORDER BY aa.discharge_date";*/
					
					if($hcid!='')
						$sql_filter = " AND x.hcid = $hcid ";	
										
					$sql = "SELECT aa.*, bb.ifirm_name 
							FROM (
										--- YANG SUDAH KELUAR atau SUDAH DITRANSFER( sudah ada row pada patient_bed_usage )
										(SELECT c.pid, c.name_real, c.name_marga, b.regpid, a.start_date as reg_date,
														a.exit_date as discharge_date, b.reg_procedure, 
														CASE
														 WHEN b.referrer_dr::text <> 'Keinginan Sendiri' ::character
															varying::text THEN 'rujukan' ::text
														 ELSE 'sendiri' ::text
													 END AS kedatangan,
													 ((((m.short_id::text || ' ' ::character varying::text) ||
														 n.name_real::text) || ' ' ::character varying::text) || m.ir_code::text) AS nama_dokter,
													 b.reg_status,
													 CASE
														 WHEN b.referrer_dr::text = 'Dari Luar' ::character varying::text THEN
															'Luar:<br>' ::text || b.referrer_name::text
														 WHEN b.referrer_dr::text = 'Dokter BMC' ::character varying::text THEN
															'Dalam:<br>' ::text ||((
																											SELECT x.nama
																											FROM list_dokter x
																											WHERE x.pid = b.referrer_internal_dr
													 ))
														 ELSE '-' ::text
													 END AS perujuk,
													 c.addr_str,
													 ((((COALESCE(x.class_name::text, '' ::text) || ' - ' ::text) ||
														 COALESCE(x.room_location::text, '' ::text)) || ' ( ' ::text) ||
															COALESCE(x.bed_prefix::text, '' ::text)) || ' ) ' ::text AS last_bed,
													 a.hbid, 
													 x.hcid, 
													 x.room_location,
													 b.referrer_notes,
													 c.date_birth as umur,
													 b.ifirm_id,
													c.email, c.mobile_nr
										FROM patient_bed_usage a
											 LEFT JOIN vhotel_allbed x ON x.hbid = a.hbid
											 JOIN regpatient b ON a.regpid = b.regpid
											 LEFT JOIN person n ON n.pid = b.doctor_id
											 LEFT JOIN emp m ON n.pid = m.pid
											 JOIN person c ON b.pid = c.pid
										WHERE (DATE(a.start_date) >= '".$start."' AND DATE(a.exit_date) <= '".$end."') 
												 ".$sql_filter."  )
												 
										UNION ALL 
										
										--- YANG SEDANG DIRAWAT ( belum ada row pada patient_bed_usage )
										(SELECT c.pid, c.name_real, c.name_marga, a.regpid, x.start_booked as reg_date,
														NULL as discharge_date, a.reg_procedure, 
														CASE
														 WHEN a.referrer_dr::text <> 'Keinginan Sendiri' ::character
															varying::text THEN 'rujukan' ::text
														 ELSE 'sendiri' ::text
													 END AS kedatangan,
													 ((((m.short_id::text || ' ' ::character varying::text) ||
														 n.name_real::text) || ' ' ::character varying::text) || m.ir_code::text) AS nama_dokter,
													 a.reg_status,
													 CASE
														 WHEN a.referrer_dr::text = 'Dari Luar' ::character varying::text THEN
															'Luar:<br>' ::text || a.referrer_name::text
														 WHEN a.referrer_dr::text = 'Dokter Dalam' ::character varying::text THEN
															'Dalam:<br>' ::text ||((
																											SELECT x.nama
																											FROM list_dokter x
																											WHERE x.pid = a.referrer_internal_dr
													 ))
														 ELSE '-' ::text
													 END AS perujuk,
													 c.addr_str,
													 ((((COALESCE(x.class_name::text, '' ::text) || ' - ' ::text) ||
														 COALESCE(x.room_location::text, '' ::text)) || ' ( ' ::text) ||
															COALESCE(x.bed_prefix::text, '' ::text)) || ' ) ' ::text AS last_bed,
													 x.hbid, 
													 x.hcid, 
													 x.room_location,
													 a.referrer_notes,
													 c.date_birth as umur,
													 a.ifirm_id,
													c.email, c.mobile_nr
										FROM regpatient a
											 LEFT JOIN vhotel_allbed x ON x.hbid = a.current_bed_nr
											 LEFT JOIN person n ON n.pid = a.doctor_id
											 LEFT JOIN emp m ON n.pid = m.pid
											 JOIN person c ON a.pid = c.pid
										WHERE  a.is_discharged IS NOT TRUE AND
												DATE(x.start_booked) <= '".$end."'
												 ".$sql_filter."  )
												 
										) aa 
										LEFT JOIN insurance_firm bb ON aa.ifirm_id = bb.ifirm_id
								WHERE 1=1";					
																				
					if($wing) $sql .= " AND UPPER(trim(aa.room_location)) = trim('$wing')";
					$sql .= " ORDER BY aa.discharge_date";
					
					
					if($_SESSION['userdata']->pid == 1) echo '<pre>'.$sql.'</pre>';
					
					//die();
					
					if($is_excel==1) 
							$rs= $base->dbquery($sql);
					else {
							foreach($this->P as $k => $v) 
							$add_link .= "&".$k."=".$v;
							$link = "&mod=rekap_rain&cmd=act".$add_link;
							global $QUERY_STRING;
							$QUERY_STRING = $link; 
							$p = new TeraNavbar($base);
							$p->show_page_num=false;
							
							//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
							$rs = $p->Execute($sql,'50','50');
							$l = "";
							$links = $p->getlinks("all", "on");
							for ($y = 0; $y < count($links); $y++)					
									$l .= $links[$y] . "&nbsp;&nbsp;";					
							$tpl->assign('PREVNEXT',$l);
					}
					
					$i = ($row * 50) + 1;
					if($rs->EOF) {
							$tpl->assign('PREVNEXT',"");
							$tpl->assign('row','<tr><td colspan=14>'.$base->getLang('Data Tidak Ada').'</td></tr>');
					} else while(!$rs->EOF) {												
					
							$umur = $rs->fields['umur'];
							$umur = "(".$umur.")";
							
							//Masuk Melalui
							switch($rs->fields['reg_procedure'])
							{
									case 'Unit darurat' : $igd="V"; $poli="-"; $lsg="-"; break;
									case 'Langsung Rawat Inap' :$igd="-"; $poli="-"; $lsg="V"; break;
									case 'Unit Rawat Jalan' : $igd="-"; $poli="V"; $lsg="-"; break;
									default: $igd="-"; $poli="-"; $lsg="V";
							}
							//Kedatangan
							switch($rs->fields['kedatangan'])
							{
									case 'sendiri' : $sendiri="V"; $rujukan="-"; break;
									case 'rujukan' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
									default: $sendiri="V"; $rujukan="-";
							}
							//Keterangan Pulang
							switch ($rs->fields['reg_status'])
							{
									case 'normal' : $kepulangan='Boleh Pulang'; break;
									case 'self' : $kepulangan='Pulang Paksa'; break;
									case 'transfer' : $kepulangan='Dirujuk'; break;
									case 'dead' : $kepulangan='Meninggal'; break;
									case 'runaway' : $kepulangan='Tidak Jelas'; break;
									case 'inpatient' : $kepulangan='Tidak Jelas'; break;
									case '' : $kepulangan='Masih Dirawat'; break;
							}
							
							//pencarian diagnosa pasien
							$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
							$rs_icd=$base->dbQuery($sql_icd);  
							$txticd = '';
							while (!$rs_icd->EOF)
							{
									$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
									$rs_icd->moveNext();
							}
							
							$txtda = $rs->fields['referrer_notes'];
				
							$tpl->assignDynamic('row',array(								
								'VNO'     => $i,
								'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
								'VNAMA'		=> $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
								'VALM'		=> $rs->fields['addr_str'],
        						'VFIRM'		=> $rs->fields['ifirm_name'],								
								'VRK'				=> $rs->fields['last_bed'],
								'VTGL_M'  	=> $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
								'VTGL_K'  	=> $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
								'VIGD'   		=> $igd,
								'VPOLY'   	=> $poli,
								'VLSG' 			=> $lsg,
								'VSENDIRI' 	=> $sendiri,
								'VRUJUK' 		=> $rujukan,
								'VDOKTER'   => $rs->fields['nama_dokter'],
								'VDIAG_A'  	=> $txtda,
								'VDIAG'  		=> $txticd,
								'VPLG'  		=> $kepulangan,
                                                                'VEMAIL'   => $rs->fields['email'],
                                                                'VHP'   => $rs->fields['mobile_nr'],
							));
							
							$i++;
							$tpl->parseConcatDynamic('row');
							$rs->moveNext();
					}
			} else {
					$tpl->assign('row','<tr><td colspan=14>&nbsp;</td></tr>');
			} # endif act
			
			$this->tpl = $tpl;
	}/*}}}*/ 

  function sub_rekap_rain_old($base)/*{{{*/
	{
			//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
            $is_excel = $this->get_var('is_excel');
			$row = $this->get_var('row');
			$start	= $this->get_var('tgl1',date('d-m-Y'));		
			$end	= $this->get_var('tgl2',date('d-m-Y'));			
			$hcid = $this->get_var('hcid');
			$wing = $this->get_var('wing');
			#if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			
			if($is_excel==1) {
				$tpl = $base->_get_tpl('rekap_rain_xls.html');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=rekap_pasien_rawat_inap_'.$start.'-'.$end.'.xls');
				
				$tpl->assign(array(
						'DATE' =>  'Periode :'. $start." S/d ".$end ,
				));
			} else 
				$tpl = $base->_get_tpl('rekap_rain.html');
			
			$tpl->defineDynamicBlock('row');
			$dt = new dateparse;
			
			$sql="SELECT UPPER(room_location), UPPER(room_location) 
						FROM hotel_room 
						WHERE is_del='f' AND LOWER(room_location) != 'rwi campuran' 
						GROUP BY UPPER(room_location)
						ORDER BY UPPER(room_location)";
			$rs=$base->dbquery($sql);
			$cbwing=$rs->getMenu2('wing',$wing,true,0,true,'class="textbox"');

			$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
			$rs = $base->dbquery($sql);
			
			$save_to_excel = '<input type="button" value = "All to Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&tgl1='.$start.'&tgl2='.$end.'&hcid='.$hcid.'&wing='.$wing.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
			
			$tpl->assign(array(
					'tgl1' => $start,
					'tgl2' => $end,
					'WING' => $cbwing,
                    'CLASS' => $rs->getMenu2('hcid',$hcid,true,false,0,'class=textbox"'),
					'VWING' => $wing,
				        'VKELAS' => ($hcid) ? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid") : "",
					'SAVE_TO_EXCEL' => $save_to_excel,
					
					'JUDUL'		    	=>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),
					'PERIODA'				=>	$base->getLang('Periode'),
					'LKELAS'				=>	$base->getLang('Kelas'),
					'LWING'					=>	$base->getLang('Wing'),
					'TAMPIL'				=>  $base->getLang('Tampil'),
			));	
			
			if($this->get_var('cmd')!="act") {
				$tpl->assign('PREVNEXT','');
			}
			
			if($this->get_var('cmd')=="act")
    	{
					/*$sql = "SELECT a.*
									FROM v_rekap_rain a
									WHERE DATE(a.reg_date) >= '".$start."' AND DATE(a.reg_date) <= '".$end."' 
									ORDER BY a.reg_date";*/
					$sql = "SELECT * FROM (
										(SELECT c.pid, c.name_real, c.name_marga, b.regpid, a.start_date as reg_date,
														a.exit_date as discharge_date, b.reg_procedure, 
														CASE
														 WHEN b.referrer_dr::text <> 'Keinginan Sendiri' ::character
															varying::text THEN 'rujukan' ::text
														 ELSE 'sendiri' ::text
													 END AS kedatangan,
													 (
														SELECT (((m.short_id::text || ' ' ::character varying::text) ||
														 n.name_real::text) || ' ' ::character varying::text) || m.ir_code::text
														FROM person n,
																 emp m
														WHERE n.pid = m.pid AND
																	n.pid = b.doctor_id
													 ) AS nama_dokter,
													 b.reg_status,
													 CASE
														 WHEN b.referrer_dr::text = 'Dari Luar' ::character varying::text THEN
															'Luar:<br>' ::text || b.referrer_name::text
														 WHEN b.referrer_dr::text = 'Dokter BMC' ::character varying::text THEN
															'Dalam:<br>' ::text ||((
																											SELECT x.nama
																											FROM list_dokter x
																											WHERE x.pid = b.referrer_internal_dr
													 ))
														 ELSE '-' ::text
													 END AS perujuk,
													 c.addr_str,
													 (
														SELECT ((((COALESCE(x.class_name::text, '' ::text) || ' - ' ::text) ||
														 COALESCE(x.room_location::text, '' ::text)) || ' ( ' ::text) ||
															COALESCE(x.bed_prefix::text, '' ::text)) || ' ) ' ::text
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) AS last_bed,
													 a.hbid, 
													 (
														SELECT x.hcid
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) AS hcid, 
													 (
														SELECT x.room_location
														FROM vhotel_allbed x
														WHERE x.hbid = a.hbid
													 ) as room_location,c.mobile_nr,c.email
										FROM patient_bed_usage a, regpatient b, person c
										WHERE a.regpid = b.regpid AND b.pid = c.pid AND a.hbid_to IS NOT NULL AND
												 ((DATE(a.start_date) >= '".$start."' AND DATE(a.exit_date) <= '".$end."') OR DATE(a.exit_date) = '".$end."') )
										UNION ALL 
										(SELECT 
													a.pid, a.name_real, a.name_marga, a.regpid,
													(SELECT y.start_date
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) as reg_date,
													(SELECT y.exit_date
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) as discharge_date, 
													a.reg_procedure, a.kedatangan, a.nama_dokter, a.reg_status,
													a.perujuk, a.addr_str, a.last_bed, a.current_bed_nr as hbid, 
													 (
														SELECT x.hcid
														FROM vhotel_allbed x
														WHERE x.hbid = a.current_bed_nr
													 ) AS hcid, 
													 (
														SELECT x.room_location
														FROM vhotel_allbed x
														WHERE x.hbid = a.current_bed_nr
													 ) as room_location,a.mobile_nr,a.email
										FROM v_rekap_rain a
										WHERE ((SELECT DATE(y.start_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) >= '".$start."' AND
													(SELECT DATE(y.exit_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) <= '".$end."') OR 
													(SELECT DATE(y.exit_date)
													FROM patient_bed_usage y
													WHERE y.regpid = a.regpid AND y.hbid = a.current_bed_nr
																AND y.hbid_to IS NULL
													ORDER BY y.pbuid DESC LIMIT 1) = '".$end."'
													)     
										) aa WHERE 1=1";
					if($hcid) $sql .= " AND aa.hcid = $hcid";
					if($wing) $sql .= " AND UPPER(trim(aa.room_location)) = trim('$wing')";
					$sql .= " ORDER BY aa.discharge_date";
					#echo '<pre>'.$sql.'</pre>';
					if($is_excel==1) 
							$rs= $base->dbquery($sql);
					else {
							foreach($this->P as $k => $v) 
							$add_link .= "&".$k."=".$v;
							$link = "&mod=rekap_rain&cmd=act".$add_link;
							global $QUERY_STRING;
							$QUERY_STRING = $link; 
							$p = new TeraNavbar($base);
							$p->show_page_num = false;
							//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
							$rs = $p->Execute($sql,20,20);
							$l = "";
							$links = $p->getlinks("all", "on");
							for ($y = 0; $y < count($links); $y++)					
									$l .= $links[$y] . "&nbsp;&nbsp;";					
							$tpl->assign('PREVNEXT',$l);
					}
					
					$i = ($row * 20) + 1;
					if($rs->EOF) {
							$tpl->assign('PREVNEXT',"");
							$tpl->assign('row','<tr><td colspan=14>'.$base->getLang('Data Tidak Ada').'</td></tr>');
					} else while(!$rs->EOF) {												
							$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
        			//$umur = "(".$umur[0].")";
							$umur = "(".$umur.")";
							
							//Masuk Melalui
							switch($rs->fields['reg_procedure'])
							{
									case 'Unit darurat' : $igd="V"; $poli="-"; $lsg="-"; break;
									case 'Langsung Rawat Inap' :$igd="-"; $poli="-"; $lsg="V"; break;
									case 'Unit Rawat Jalan' : $igd="-"; $poli="V"; $lsg="-"; break;
									default: $igd="-"; $poli="-"; $lsg="V";
							}
							//Kedatangan
							switch($rs->fields['kedatangan'])
							{
									case 'sendiri' : $sendiri="V"; $rujukan="-"; break;
									case 'rujukan' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
									default: $sendiri="V"; $rujukan="-";
							}
							//Keterangan Pulang
							switch ($rs->fields['reg_status'])
							{
									case 'normal' : $kepulangan='Boleh Pulang'; break;
									case 'self' : $kepulangan='Pulang Paksa'; break;
									case 'transfer' : $kepulangan='Dirujuk'; break;
									case 'dead' : $kepulangan='Meninggal'; break;
									case 'runaway' : $kepulangan='Tidak Jelas'; break;
									case 'inpatient' : $kepulangan='Tidak Jelas'; break;
									case '' : $kepulangan='Masih Dirawat'; break;
							}
							
							//pencarian diagnosa pasien
							$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
							$rs_icd=$base->dbQuery($sql_icd);  
							$txticd = '';
							while (!$rs_icd->EOF)
							{
									$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
									$rs_icd->moveNext();
							}
							//pencarian diagnosa_awal pasien ; da = diagnosa_awal
							$sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
							$rs_da  = $base->dbQuery($sql_da);  
							$txtda = '';
							while (!$rs_da->EOF)
							{
									$txtda = $rs_da->fields['referrer_notes'];
									$rs_da->moveNext();
							}
				
							$tpl->assignDynamic('row',array(								
								'VNO'     => $i,
								'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
								'VNAMA'		=> $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
								'VALM'		=> $rs->fields['addr_str'],
        				'VFIRM'		=> $this->get_firm_name_by_reg($base, $rs->fields['regpid']),
								
								'VRK'				=> $rs->fields['last_bed'],
								'VTGL_M'  	=> $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
								'VTGL_K'  	=> $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
								'VIGD'   		=> $igd,
								'VPOLY'   	=> $poli,
								'VLSG' 			=> $lsg,
								'VSENDIRI' 	=> $sendiri,
								'VRUJUK' 		=> $rujukan,
								'VDOKTER'   => $rs->fields['nama_dokter'],
								'VDIAG_A'  	=> $txtda,
								'VDIAG'  		=> $txticd,
								'VPLG'  		=> $kepulangan,
								'VEMAIL'	=> $rs->fields['email'],
								'VHP'		=> $rs->fields['mobile_nr'],
							));
							
							$i++;
							$tpl->parseConcatDynamic('row');
							$rs->moveNext();
					}
			} else {
					$tpl->assign('row','<tr><td colspan=14>&nbsp;</td></tr>');
			} # endif act
			
			$this->tpl = $tpl;
	}/*}}}*/ 
  
  function sub_rekap_rain_27_Jan_2011($base)/*{{{*/
  { 
    $is_excel = $this->get_var('is_excel');
  	$row = $this->get_var('row');
	
    /*$d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
	
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
	
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;*/
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
    $end	= $this->get_var('tgl2',date('d-m-Y'));	 
     
	if($is_excel==1)
	{
		$tpl = $base->_get_tpl('rekap_rain_xls.html');
		header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=rekap_pasien_rawat_inap_'.$start.'-'.$end.'.xls');
		
		$tpl->assign(array(
				'DATE' =>  'Periode :'. $start." S/d ".$end ,
		));
	}
	else
	{
		$tpl = $base->_get_tpl('rekap_rain.html');
	}
	
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
    ));	
    
	$save_to_excel = '<input type="button" value = "All to Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
			
	$tpl->assign(array(
            'JUDUL'		    =>	$base->getLang('Rekapitulasi Pasien Rawat Inap'),
            'PERIODA'		=>	$base->getLang('Periode'),
			'SAVE_TO_EXCEL' => $save_to_excel,
	));
	
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
	
    //bulan&tahun
    /*$tgls .= "<select name=\"d\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);*/
    if($this->get_var('cmd')=="act")
    {
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) between date('$start') AND date('$end') 
	  		ORDER BY reg_date";
      //print_r($sql);
      //$rs = $base->dbQuery($sql);

	  
	  if($is_excel==1)
	  {
	  		$rs= $base->dbquery($sql);
	  }
	  else
	  {	
		  foreach($this->P as $k => $v)
		  {
		  $add_link .= "&".$k."=".$v;
		  }
		  $link = "&mod=rekap_rain&cmd=act".$add_link;
		  global $QUERY_STRING;
		  $QUERY_STRING = $link; 
		  $p = new TeraNavbar($base);
		  //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		  $rs = $p->Execute($sql,'50','50');
		  $l = "";
		  $links = $p->getlinks("all", "on");
		  for ($y = 0; $y < count($links); $y++)
		  {
			$l .= $links[$y] . "&nbsp;&nbsp;";
		  }
		  $tpl->assign('PREVNEXT',$l);
      }
	  if($rs->EOF) 
	{
		$tpl->assign('PREVNEXT',"");
		$tpl->assign('row','<tr><td colspan=14>'.$base->getLang('Data Tidak Ada').'</td></tr>');
	}
	  $i=0;
      while(!$rs->EOF)
      {
        $i++;
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
        case 'Unit darurat' : $igd="V"; $poli="-"; $lsg="-"; break;
        case 'Langsung Rawat Inap' :$igd="-"; $poli="-"; $lsg="V"; break;
        case 'Unit Rawat Jalan' : $igd="-"; $poli="V"; $lsg="-"; break;
        default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
        case 'sendiri' : $sendiri="V"; $rujukan="-"; break;
        case 'rujukan' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
        default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
        {
        case 'normal' : $kepulangan='Boleh Pulang'; break;
        case 'self' : $kepulangan='Pulang Paksa'; break;
        case 'transfer' : $kepulangan='Dirujuk'; break;
        case 'dead' : $kepulangan='Meninggal'; break;
        case 'runaway' : $kepulangan='Tidak Jelas'; break;
        case 'inpatient' : $kepulangan='Tidak Jelas'; break;
        case '' : $kepulangan='Masih Dirawat'; break;
        }
        //pencarian diagnosa pasien
        $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
        $rs_icd=$base->dbQuery($sql_icd);  
        $txticd = '';
        while (!$rs_icd->EOF)
        {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
        }
        //pencarian diagnosa_awal pasien ; da = diagnosa_awal
        $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
        $rs_da  = $base->dbQuery($sql_da);  
        $txtda = '';
        while (!$rs_da->EOF)
        {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
        }
        /*
        $sql = "SELECT 	c.class_name||' - '||b.room_nr as kelas_ruang,d.current_bed_nr
        FROM 	hotel_bed a,hotel_room b, hotel_class c, regpatient d
        WHERE 	is_inpatient ='t'
        AND a.hbid = d.current_bed_nr
        AND a.hrid = b.hrid
        AND b.hcid = c.hcid
        AND d.regpid=".$rs->fields['regpid']."
        ORDER BY d.regpid";
        $rs_rk = $base->dbQuery($sql);
        */
        //$base->db->debug = true;
        $sql = "SELECT 	hcid,hrid,class_name,room_nr 
        FROM 	vhotel_bed 
        WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
        GROUP BY hcid,hrid,class_name,room_nr 
        ";
        $rs_pbu = $base->dbQuery($sql);
        $trans = '';$tanda = '';
        while(!$rs_pbu->EOF)
        {
        //$trans .= "#".$rs_pbu->fields['hbid'];
        if($trans != '') $tanda = '<br>';
        $trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
        $rs_pbu->movenext();
        }
        $umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
        //$umur = "(".$umur[0].")";
				$umur = "(".$umur.")";
        
        $alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
        if($alamat == '') $alamat = '-';
        $tpl->assignDynamic('row',array(
        'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
        'VNO'     =>  ($row * 50) + $i,
        'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
        'VALM'		=> $alamat,
        'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
        'VRK'	=> $trans,
        'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
        'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
        'VIGD'   =>  $igd,
        'VPOLY'   =>  $poli,
        'VLSG' =>  $lsg,
        'VSENDIRI' => $sendiri,
        'VRUJUK' =>  $rujukan,
        'VDOKTER'   =>  $rs->fields['nama_dokter'],
        'VDIAG_A'  =>  $txtda,
        'VDIAG'  =>  $txticd,
        'VPLG'  =>  $kepulangan
        ));
        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VALM'		=> '-',
			'VFIRM'		=> '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-'
            ));
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
    function sub_rekap_rain_rujuk($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('rekap_rain_rujuk.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
    if($this->get_var('cmd')=="act")
    {
	/*
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}' 
	  		ORDER BY reg_date";
	*/
		
		$sql = "SELECT 	a.*, b.name_real,b.name_marga
						,(CASE WHEN a.referrer_internal_dr<>0 AND a.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(a.referrer_internal_dr))
							 WHEN a.referrer_name IS NOT NULL THEN
								  a.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim 
						,(get_doctor_name(a.doctor_id)) AS nama_dokter
						,(SELECT '('||x.deptname||')' FROM referrer_dept x WHERE x.rdid=a.rdid) AS dept_perujuk
						,a.referrer_address
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
						AND a.is_inpatient='t'
				ORDER BY a.reg_date DESC";
      #print($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=rekap_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
	  if($rs->EOF)
	  {
		$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		 $tpl->assign('PREVNEXT',"");
	  }
      while(!$rs->EOF)
      {
        $i++;
/* PROSEDUR MASUK GAK USAH
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
          case 'Unit darurat' : $igd="V"; $poli="-"; $lsg="-"; break;
          case 'Langsung Rawat Inap' :$igd="-"; $poli="-"; $lsg="V"; break;
          case 'Unit Rawat Jalan' : $igd="-"; $poli="V"; $lsg="-"; break;
          default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
          case 'sendiri' : $sendiri="V"; $rujukan="-"; break;
          case 'rujukan' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
          default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
      {
			case 'normal' : $kepulangan='Boleh Pulang'; break;
			case 'self' : $kepulangan='Pulang Paksa'; break;
			case 'transfer' : $kepulangan='Dirujuk'; break;
			case 'dead' : $kepulangan='Meninggal'; break;
			case 'runaway' : $kepulangan='Tidak Jelas'; break;
			case 'inpatient' : $kepulangan='Tidak Jelas'; break;
			case '' : $kepulangan='Masih Dirawat'; break;
      }
*/

/* DIAGNOSA GAK USAH
      //pencarian diagnosa pasien
      $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
      $rs_icd=$base->dbQuery($sql_icd);  
      $txticd = '';
      while (!$rs_icd->EOF)
      {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
      }
      //pencarian diagnosa_awal pasien ; da = diagnosa_awal
      $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
      $rs_da  = $base->dbQuery($sql_da);  
      $txtda = '';
      while (!$rs_da->EOF)
      {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
      }
*/

		//$base->db->debug = true;
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			//$trans .= "#".$rs_pbu->fields['hbid'];
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}


		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		//$umur = "(".$umur[0].")";
		$umur = "(".$umur.")";
		
		$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
		if($alamat == '') $alamat = '-';
		
		// JUMLAH KWITANSI
		$sql = "SELECT (total_amount + total_discount) FROM bill_patient WHERE regpid=".$rs->fields['regpid'];
		$jumlah_kwitansi = $base->dbGetOne($sql);
		
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VALM'		=> $alamat,
			'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
			'VRK'	=> $trans,
            'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
			'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan,
			
			'VASAL_P' 	=> $rs->fields['referrer_dr'] . $rs->fields['dept_perujuk'],
			'VPERUJUK'	=> $rs->fields['dokter_pengirim'],
			'VA_PERUJUK'	=> $rs->fields['referrer_address'],
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> "Rp. ".$this->format_money2($base, $jumlah_kwitansi),
			
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
		$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		 $tpl->assign('PREVNEXT',"");
	/*
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VALM'		=> '-',
			'VFIRM'		=> '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-',
			'VASAL_P' 		=> '-',
			'VPERUJUK'		=> '-',
			'VA_PERUJUK'	=> '-',
			'VTELP_PERUJUK'	=> '-',
			'VJUMLAH_KWI'	=> '-',
            ));
		*/
    }
	
	
	
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'No RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Alamat'=>$base->getlang('Alamat'),
		'Penjamin'=>$base->getlang('Penjamin'),
		'Kelas-Ruang'=>$base->getlang('Kelas-Ruang'),
		'Tanggal_Masuk'=>$base->getlang('Tanggal Masuk'),
		'Tanggal_Keluar'=>$base->getlang('Tanggal Keluar'),
		'Dokter_Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
		'Asal_Rujukan'=>$base->getlang('Asal Rujukan'),
		'Dokter/Nama_Perujuk'=>$base->getlang('Dokter/Nama Perujuk'),
		'Alamat_Perujuk'=>$base->getlang('Alamat Perujuk'),
		'No_Telp'=>$base->getlang('No Telp'),
		'Jumlah_Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
		'REKAPITULASI_PASIEN_RUJUKAN_RAWAT_INAP'=>$base->getlang('Rekapitulasi Pasien Rujukan Rawat Inap'),
		'PERIODA'=>$base->getlang('PERIODE'),
		's/d'=>$base->getlang('sampai'),
		'Tampil'=>$base->getlang('Tampil'),
		
			));
	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_rekap_rajal_rujuk($base)/*{{{*/
  { 
  	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_rajal_rujuk_excel.xls');
		$tpl = $base->_get_tpl('rekap_rajal_rujuk_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rekap_rajal_rujuk.html');
	}
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    /*$d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;*/
  $start	= $this->get_var('tgl1',date('d-m-Y'));		
 $end	= $this->get_var('tgl2',date('d-m-Y'));		
  $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
  ));
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    /*$tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);*/
    if($this->get_var('cmd')=="act")
    {
	/*
      $sql="SELECT 	* FROM v_rekap_rain WHERE date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}' 
	  		ORDER BY reg_date";
	*/
		
		$sql = "SELECT 	a.*, (CASE WHEN b.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,b.name_marga
						,(CASE WHEN a.referrer_internal_dr<>0 AND a.referrer_internal_dr IS NOT NULL THEN
								   (SELECT get_doctor_name(a.referrer_internal_dr))
							 WHEN a.referrer_name IS NOT NULL THEN
								  a.referrer_name
							 ELSE
								  '--'
							 END
							 ) AS dokter_pengirim 
						,(get_doctor_name(a.doctor_id)) AS nama_dokter
						,(SELECT '('||x.deptname||')' FROM referrer_dept x WHERE x.rdid=a.rdid) AS dept_perujuk
						,a.referrer_address
						,(SELECT x.name_formal FROM department x WHERE x.did=a.current_dept_nr) AS unit
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
						AND a.is_inpatient='f'
						AND LOWER(a.referrer_dr) <> '".$base->getLang('inisiatif sendiri')."'
				ORDER BY a.reg_date DESC";
     	$rss		= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();
		//echo "<pre>$sql</pre>";
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=act&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while(!$rs->EOF)
			{
				//$base->db->debug = true;
				
				$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
				//$umur = "(".$umur[0].")";
				$umur = "(".$umur.")";
				
				if($rs->fields['pid'] != 0)
				{
					$alamat = $base->dbGetOne("SELECT addr_str1 FROM person WHERE pid=".$rs->fields['pid']);
					if($alamat == '') $alamat = '-';
				}
				else 
				{
					$alamat = $base->dbGetOne("SELECT alamat_bebas FROM regpatient WHERE regpid=".$rs->fields['regpid']);
					if($alamat == '') $alamat = '-';
				}
				
				// JUMLAH KWITANSI
				$sql = "SELECT (total_amount + total_discount) FROM bill_patient WHERE regpid=".$rs->fields['regpid'];
				$jumlah_kwitansi = $base->dbGetOne($sql);
				
				$tpl->assignDynamic('row',array(
				'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     =>  $no,
				'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
				'VALM'		=> $alamat,
				'VFIRM'		=> $this->get_firm_name_by_reg($base,$rs->fields['regpid'])."&nbsp;",
				'VUNIT'		=> (empty($rs->fields['unit']))?'test == ':$rs->fields['unit'],
				'VTGL_M'   	=>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
				'VTGL_K'   	=>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
				'VIGD'   =>  $igd,
				'VPOLY'   =>  $poli,
				'VLSG' =>  $lsg,
				'VSENDIRI' => $sendiri,
				'VRUJUK' =>  $rujukan,
				'VDOKTER'   =>  $rs->fields['nama_dokter'],
				'VDIAG_A'  =>  $txtda,
				'VDIAG'  =>  $txticd,
				'VPLG'  =>  $kepulangan,
				
				'VASAL_P' 	=> $rs->fields['referrer_dr'] . $rs->fields['dept_perujuk'],
				'VPERUJUK'	=> $rs->fields['dokter_pengirim'],
				'VA_PERUJUK'	=> $rs->fields['referrer_address'],
				'VTELP_PERUJUK'	=> '-',
				'VJUMLAH_KWI'	=> "Rp. ".$this->format_money2($base, $jumlah_kwitansi),
				
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->MoveNext();
			} 	
    	}
	}
    else
    {
			$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
			 $tpl->assign('PREVNEXT',"");
    }
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekap_rajal_rujuk&cmd=act&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl1').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'REKAPITULASI PASIEN RUJUKAN RAWAT JALAN'=>$base->getlang('Rekapitulasi Pasien Rujukan Rawat Jalan'),
	'PERIODA'=>$base->getlang('PERIODE'),
	's/d'=>$base->getlang('sampai'),
	'Tampil'=>$base->getlang('Tampil'),
	'No'=>$base->getlang('No'),
	'No RM'=>$base->getlang('NO.RM'),
	'Nama Pasien'=>$base->getlang('nama pasien'),
	'Alamat'=>$base->getlang('Alamat'),
	'Penjamin'=>$base->getlang('Penjamin'),
	'Poli/Unit'=>$base->getlang('Poli/Unit'),
	'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
	'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
	'Dokter Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
	'Asal Rujukan'=>$base->getlang('Asal Rujukan'),
	'Dokter/Nama Perujuk'=>$base->getlang('Nama Dokter Yang Merujuk'),
	'Alamat Perujuk'=>$base->getlang('Alamat Perujuk'),
	'No_Telp.'=>$base->getlang('No_Telp.'),
	'Jumlah Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
	));
    $this->tpl = $tpl;
  }/*}}}*/

  function get_age_by_regpid($base, $regpid) /*{{{*/
  {
  	$sql = "SELECT 	age((CASE WHEN A.pid=0 THEN B.lahir_bebas ELSE A.date_birth END)) as umur
			FROM 	person a, regpatient b
			WHERE 	a.pid = b.pid
					AND b.regpid=".$regpid;
	$age = $base->dbGetOne($sql);
	//$umur = explode(' ',$age);
	$umur = $age;
	$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$umur);
	return $umur;
  } /*}}}*/
  function sub_latest_rain($base)/*{{{*/
  { 
  	//$base->db->debug = true;
    $tpl = $base->_get_tpl('latest_rain.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls2);
	
	$tpl->assign(array(
		'VTODAY' => $dt->isodate2string(date('Y-m-d')),
	));
    if($this->get_var('cmd')=="act")
    {
      $sql="SELECT 	* FROM v_rekap_rain WHERE discharge_date IS NULL
	  		ORDER BY reg_date";
      //die($sql);
      //$rs = $base->dbQuery($sql);

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=latest_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
        //Masuk Melalui
        switch($rs->fields['reg_procedure'])
        {
          case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
          case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
          case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
          default: $igd="-"; $poli="-"; $lsg="V";
        }
        //Kedatangan
        switch($rs->fields['kedatangan'])
        {
          case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
          case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
          default: $sendiri="V"; $rujukan="-";
        }
        //Keterangan Pulang
        switch ($rs->fields['reg_status'])
      {
			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
			case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
			case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
      }
      //pencarian diagnosa pasien
      $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
      $rs_icd=$base->dbQuery($sql_icd);  
      $txticd = '';
      while (!$rs_icd->EOF)
      {
        $txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        $rs_icd->moveNext();
      }
      //pencarian diagnosa_awal pasien ; da = diagnosa_awal
      $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid={$rs->fields['regpid']}";
      $rs_da  = $base->dbQuery($sql_da);  
      $txtda = '';
      while (!$rs_da->EOF)
      {
        $txtda = $rs_da->fields['referrer_notes'];
        $rs_da->moveNext();
      }
		/*
	  	$sql = "SELECT 	c.class_name||' - '||b.room_nr as kelas_ruang,d.current_bed_nr
			FROM 	hotel_bed a,hotel_room b, hotel_class c, regpatient d
			WHERE 	is_inpatient ='t'
				AND a.hbid = d.current_bed_nr
				AND a.hrid = b.hrid
				AND b.hcid = c.hcid
				AND d.regpid=".$rs->fields['regpid']."
			ORDER BY d.regpid";
		*/
		$sql = "SELECT 	a.* 
				FROM 	vhotel_bed a, regpatient b
				WHERE 	a.hbid=b.current_bed_nr
						AND b.regpid=".$rs->fields['regpid'];
		/*
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		*/
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			//$trans .= "#".$rs_pbu->fields['hbid'];
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		//$umur = "(".$umur[0].")";
		$umur = "(".$umur.")";
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
			'VRK'	=> $trans,
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']),
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']),
            'VIGD'   =>  $igd,
            'VPOLY'   =>  $poli,
            'VLSG' =>  $lsg,
            'VSENDIRI' => $sendiri,
            'VRUJUK' =>  $rujukan,
            'VDOKTER'   =>  $rs->fields['nama_dokter'],
			'VDIAG_A'  =>  $txtda,
            'VDIAG'  =>  $txticd,
            'VPLG'  =>  $kepulangan
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
      } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VIGD'   =>  '-',
            'VPOLY'   =>  '-',
            'VLSG' =>  '-',
            'VSENDIRI' =>  '-',
            'VRUJUK' =>  '-',
            'VDOKTER'   =>  '-',
			'VDIAG_A'  =>  '-',
            'VDIAG'  =>  '-',
            'VPLG'  =>  '-'
            ));
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_patient_get_home($base)/*{{{*/
  { 
    $tpl = $base->_get_tpl('patient_get_home.html');
	$this->info_rs($base, $tpl);
	//$tpl = $base->_get_tpl('patient_get_home_.html');
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    $tpl->assign(array(
			'VTGL_SKR' => $dt->isodate2string(date('Y-m-d')),			
		        ));

	$tpl->assign(array(
				'PRINT'		=>	'<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;&nbsp;<input name="tutup" 
								type="button" value="tutup" class="buttons" onclick="window.close();">',
								));
		/*
		if($print != '')
		{
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		}	
		*/	
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
   
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
  
    $end = $y."-".$m."-".$d;
	
	$tpl->assign('END', $end);
 
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AKHIR',$tgls);
    $tpl->Assign('AKHIR2',$dt->dbtstamp2string($end));
    if($this->get_var('cmd')=="act")
    {
     $tpl->Assign('VTGL_KEL',$tgls);
	 $sql="SELECT * 
	  	   FROM   v_rekap_rain WHERE date(discharge_date) = '{$end}' 
           ORDER BY discharge_date";
	 $rs = $base->dbQuery($sql);
    /*-----------Kalau mau pakai PREVNEXT ------------*/
    /*  foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=patient_get_home&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
          $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);*/
 	/*--------------------------------------------*/
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
       $tpl->assign('VJML_P',$i);
	 
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		
		$sql2 = "SELECT 	a.ifirm_name 
				FROM		insurance_firm a, regpatient b, person c 
				WHERE		a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$rs->fields['pid'];
		$rs_2 = $base->dbQuery($sql2);

        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5', 
            'VNO'     =>  $i, 
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'], 
			'VRK'	=> $trans, 
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']), 
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']), 
            'VKET'   =>$rs_2->fields['ifirm_name']
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();

      } 
	  
	  if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="7">
                                        <font color ="maroon"><em>'.$base->getLang('Data Tidak Ditemukan').'</em></font></td></tr>');
	  
	  
    }
    else
    {
        $tpl->assign('PREVNEXT',"");
		$tpl->assign('VTGL_KEL',"");
		$tpl->assign('VJML_P',"-");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VKET'  =>  '-'
            ));
    }
	
    $this->tpl = $tpl;
  }/*}}}*/
  
 
  function sub_patient_get_home_print($base)/*{{{*/
  {
  	//die('test');
  	$tpl = $base->_get_tpl('print_patient_get_home.html');
	$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
	$end = $this->get_var('end');
	$this->info_rs($base, $tpl);
    $tpl->assign(array(
			'VTGL_SKR' => $dt->isodate2string(date('Y-m-d')),
			'PRINT'		=> '<script language="javascript">window.print();</script>',
		        ));
	
    $tpl->Assign('AKHIR', $dt->dbtstamp2string($end));
    
    if($this->get_var('cmd')=="act")
    {
     $tpl->Assign('VTGL_KEL',$tgls);
     $tpl->assign(array(
			'VTGL_KEL' => $dt->dbtstamp2string($end),
		        ));
	  $sql="SELECT * 
	  		FROM   v_rekap_rain WHERE date(discharge_date) = '{$end}' 
            ORDER BY discharge_date";
	  

      foreach($this->P as $k => $v)
      {
      $add_link .= "&".$k."=".$v;
      }
      $link = "&mod=patient_get_home&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
      while(!$rs->EOF)
      {
        $i++;
       $tpl->assign('VJML_P',$i);
	  
		$sql = "SELECT 	hcid,hrid,class_name,room_nr 
				FROM 	vhotel_bed 
				WHERE 	hbid IN(SELECT hbid FROM patient_bed_usage WHERE regpid = ".$rs->fields['regpid']." ORDER BY pbuid) 
				GROUP BY hcid,hrid,class_name,room_nr 
				";
		$rs_pbu = $base->dbQuery($sql);
		$trans = '';$tanda = '';
		while(!$rs_pbu->EOF)
		{
			
			if($trans != '') $tanda = '<br>';
			$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
			$rs_pbu->movenext();
		}
		
		$sql2 = "SELECT 	a.ifirm_name 
				FROM		insurance_firm a, regpatient b, person c 
				WHERE		a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$rs->fields['pid'];
		$rs_2 = $base->dbQuery($sql2);

        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5', //need
            'VNO'     =>  $i, //need
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']), //need
            'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'], //need
			'VRK'	=> $trans, //need
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']), //need
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']), //need
            'VKET'   =>$rs_2->fields['ifirm_name']
            ));
      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();

      } 
    }
    else
    {
        $tpl->assign('PREVNEXT',"");
		$tpl->assign('VTGL_KEL',"");
		$tpl->assign('VJML_P',"-");
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  => '-',
            'VNAMA'   => '-',
			'VRK'   	=> '-',
            'VTGL_M'   =>  '-',
            'VTGL_K'   =>  '-',
            'VKET'  =>  '-'
            ));
    }
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  //author : icep
  //menampilkan list data kamar
  function sub_show_room_class($base) /*{{{*/
    {
    	$hcid = $this->get_var('hcid');
    	$hrid = $this->get_var('hrid');
        $hnsid = $this->get_var('hnsid');
        
        if($hcid!=''){
            if($hnsid!='')
                $addSql = " AND a.hnsid='".$hnsid."' ";
            
            $sqlru = "SELECT b.class_name ||' - '|| a.room_prefix  ||' '|| a.room_location as nama,a.hrid 
                      FROM hotel_room a LEFT JOIN  hotel_class b ON (a.hcid=b.hcid) 
                      WHERE a.hcid=".$hcid." ".$addSql."
                      ORDER BY a.hcid, a.hrid";
        	$rs = $base->dbQuery($sqlru);
            
            $dtJSON = "";
        	if(!$rs->EOF) 
        	{
        		$combo = '<select name="ruangan" id="ruangan" onchange="get_hrid(this.value);">';
        		$combo .= '<option value=""></option>'; 				
        		while(!$rs->EOF)
        		{
        			if($hrid==$rs->fields['hrid']) $combo .= '<option value="'.$rs->fields['hrid'].'" selected>'.$rs->fields['nama'].'</option>';
        			else $combo .= '<option value="'.$rs->fields['hrid'].'">'.$rs->fields['nama'].'</option>'; 				
        			$rs->moveNext();
        		}
        		$combo .= '</select>';
        	} else
        		$combo = "";
        	
        	$dtJSON[] = array('combo'=>$combo);
        	
         }
    	die(json_encode($dtJSON));
    } /*}}}*/
    
  function sub_show_room_class2($base) /*{{{*/
	{
        $hcid = $this->get_var('hcid');
        $arrRoom = array();
        if($hcid!=''){
            $sqlru = "SELECT b.class_name ||' - '|| a.room_prefix  ||' '|| a.room_location as ruangan,a.hrid 
                      FROM hotel_room a LEFT JOIN  hotel_class b ON (a.hcid=b.hcid) 
                      WHERE a.hcid=".$hcid."
                      ORDER BY a.hcid, a.hrid";
        	$rs = $base->dbQuery($sqlru);
            
            if($rs->EOF)
            {
                $arrRoom[] = array('status'=>'0');
            }
            else
            {   
                $arrRoom[] = array('status'=>'1');
                //$arrRoom[] =$rs->getMenu2('ruangan', $ruangan, true, false);
                
                while(!$rs->EOF)
                {
                    $arrRoom[] = $rs->fields;
                    $rs->movenext();
                }
            }    
        }else{
            $arrRoom[] = array('status'=>'0');
        }
        
            
        die(json_encode($arrRoom));
        //die($jml);
    } /*}}}*/
  
  
  function sub_latest_rain2($base)/*{{{*/
	{ 
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$xls	= $this->get_var('xls');	
		if($xls=='t'){
		    header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_pasien_rawat_inap.xls');
			$tpl = $base->_get_tpl('latest_rain2_xls.html'); 
		}else{
			$tpl = $base->_get_tpl('latest_rain2.html');
		}
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TAMPIL',  $base->getLang('Tampil'));
		$dt = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$msk_kluar	= $this->get_var('msk_kluar');	
		$inout = $this->get_var('inout');
		$ruangan = $this->get_var('ruangan');
        $hrid = $this->get_var('hrid');
        $hcid = $this->get_var('hcid');
        $hnsid = $this->get_var('hnsid');
	$dokter_id = $this->get_var('dokter_id');

        /*
		$sqlru = "SELECT b.class_name ||' - '|| a.room_prefix  ||' '|| a.room_location as ruangan,a.hrid FROM hotel_room a LEFT JOIN  hotel_class b ON (a.hcid=b.hcid) ORDER BY a.hcid, a.hrid";
		$rsru = $base->dbQuery($sqlru);
        */
        $sqlcls = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND hcid <> 0 ORDER BY hcid";
		$cbclass = $base->dbQuery($sqlcls);
        
        //utk nurse station
        $sqlhnsid = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
        $cbhnsid = $base->dbquery($sqlhnsid);

		$sql = "SELECT 'Pasien Masuk', 'in' UNION SELECT 'Pasien Keluar' , 'out'";
		$rs = $base->dbQuery($sql);

	$sqldr = "SELECT a.nama, a.pid FROM  list_dokter a ORDER BY a.nama ASC";
        $cbdr = $base->dbquery($sqldr);
	
		$tpl->assign(array(
    		'tgl1' => $start,
    		'tgl2' => $end,
    		'masuk_keluar'=> $rs->getMenu2('inout', $inout, true, false),
            //'KELAS'     => $rsru->getMenu2('ruangan', $ruangan, true, false),
            'CBCLASS'     => $cbclass->getMenu2('hcid', $hcid, true, false,0,'id="hcid"'),
            'hrid'        => ($ruangan)? $hrid : '',
            'CBHNSID'     => $cbhnsid->getMenu2('hnsid', $hnsid, true, false,0,'id="hnsid"'),  
	'CBDOKTER' 	  => $cbdr->getMenu2('dokter_id', $dokter_id, true, false,0,' id="dokter_id" ') ,  
		));
		
		if($this->get_var('cmd')=="act")
		{
    			if($inout != ''){
    				$addsql = ($inout == 'in') ? " (date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}') AND a.reg_date IS NOT NULL " 
    						:  "(date(a.discharge_date) >= '{$start}' AND date(a.discharge_date) <= '{$end}') AND a.discharge_date IS NOT NULL ";
    			}else{
    				$addsql = "((date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}') 
    							OR (date(a.discharge_date) >= '{$start}' AND date(a.discharge_date) <= '{$end}'))";
    			}
                
                if($hcid !=""){
                    //$addsql     .= " AND b.hcid='".$hcid."'";
                    $addsql     .= " AND d.hcid='".$hcid."'";
                }
                
                if($hnsid !=""){
                    //$addsql     .= " AND b.hcid IN (SELECT x.hrid FROM hotel_room x WHERE x.hnsid='".$hnsid."')";
                    $addsql     .= " AND c.hnsid='".$hnsid."' ";                
                }
                
                if($ruangan !=""){
                    //$addsql     .= " AND b.hrid='".$ruangan."'";
                    $addsql     .= " AND c.hrid='".$ruangan."'";                
                }
		if($dokter_id !="") $addsql .= " AND e.doctor_id= $dokter_id ";

                /*
    			$sql = "SELECT a.*,date(a.reg_date) as tglmasuk 
    					FROM v_rekap_rain a 
                        left join vhotel_allbed b on (b.hbid = a.current_bed_nr)
    					WHERE $addsql
    					ORDER BY a.reg_date";      
                */
                //karena ada hnsid, maka qry nya di ganti ajah
                $sql = "SELECT a.*,date(a.reg_date) as tglmasuk 
    					FROM v_rekap_rain a 
                        LEFT JOIN hotel_bed b ON (b.hbid = a.current_bed_nr)
                        INNER JOIN hotel_room c ON (b.hrid = c.hrid)
                        INNER JOIN hotel_class d ON (d.hcid = c.hcid)
			INNER JOIN regpatient e ON (a.regpid = e.regpid) 
    					WHERE $addsql
    					ORDER BY a.reg_date";

               // if($_SESSION['userdata']->pid=='1') echo '<pre>'.$sql.'</pre>';         
                
                /*
    			foreach($this->P as $k => $v)
    			{
    			     $add_link .= "&".$k."=".$v;
    			}
    			
    			$link = "&mod=latest_rain2&cmd=act".$add_link;
    			global $QUERY_STRING;
    			$QUERY_STRING = $link; 
    			
    			$p = new TeraNavbar($base);
                if($xls=='f'){
                    //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		            $rs = $p->Execute($sql,'50','50');
                }else{
                    $rs = $base->dbquery($sql);
                }
    			
    			$l = "";
    			$links = $p->getlinks("all", "on");
    			for ($y = 0; $y < count($links); $y++)
    			{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    			}
    			$tpl->assign('PREVNEXT',$l);
                */
                
                //halaman
                if(!empty($this->P))  $arr=$this->P;
                    else if(!empty($this->Q)) $arr=$this->Q;
                foreach($arr as $k => $v)
                {
                  if($k!='row' && $k!='mod')$add_link .= "&cmd=act&".$k."=".$v;
                }
                $link .= $add_link;
                //echo $link;
                global $QUERY_STRING;
                $QUERY_STRING = $link;
                
                $p = new TeraNavbar($base,'row');
                $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
                //echo "xls".$xls;
                if ($xls=='t')
                {
                  $rs = $base->dbquery($sql); //ngga ada paging
                }
                else
                {
                  //$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
                  $rs = $p->Execute($sql,'50','50');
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
                
    			if($rs->EOF){
    				$tpl->assign(array(
    				'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
    				'PREVNEXT'	=> '',
    				));
    			}
                
                $num = @intval($this->get_var('row') * 50); 
				
				$i=1;
				while(!$rs->EOF)
				{
					
					$regpid = $rs->fields['regpid'];
					$pid = $rs->fields['pid'];
					$um = 0;
					$tothrg = 0;
					$selisih = 0;
					$bill_status = $base->dbGetOne("SELECT a.bill_status FROM regpatient a, person c WHERE a.regpid='$regpid' AND a.pid=c.pid");
					//Masuk Melalui
					switch($rs->fields['reg_procedure']){
						case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
						case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
						case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
						default: $igd="-"; $poli="-"; $lsg="V";
					}
                    

					//Kedatangan
					switch($rs->fields['kedatangan']){
						case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
						case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
						default: $sendiri="V"; $rujukan="-";
					}
					//Keterangan Pulang
					switch ($rs->fields['reg_status']){
						case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
						case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
						case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
						case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
						case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
						case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
						case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
					}
					//pencarian diagnosa pasien
					$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid=".$regpid;
					$rs_icd  = $base->dbQuery($sql_icd);  
					$txticd  = '';
					while (!$rs_icd->EOF){
						$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
						$rs_icd->moveNext();
					}
					//pencarian diagnosa_awal pasien ; da = diagnosa_awal
					$sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid=".$regpid;
					$rs_da  = $base->dbQuery($sql_da);  
					$txtda  = '';
					while(!$rs_da->EOF){
						$txtda = $rs_da->fields['referrer_notes'];
						$rs_da->moveNext();
					}

					$sql = "SELECT 	a.* 
							FROM vhotel_bed a, regpatient b
							WHERE a.hbid=b.current_bed_nr
							  AND b.regpid=".$regpid;
					$rs_pbu = $base->dbQuery($sql);
					$trans = '';$tanda = '';
					while(!$rs_pbu->EOF){
						if($trans != '') $tanda = '<br>';
						$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
						$rs_pbu->movenext();
					}
					$umur = $this->get_age_by_regpid($base, $regpid);
					//$umur = "(".$umur[0].")";
					$umur = "(".$umur.")";
					
					$var = $this->_hitung_tothrg_dp($base,$regpid,$pid);
					$total_dp = $var['total_dp'];
					$tothrg = $var['tothrg'];
					
					$selisih = $tothrg - $total_dp;
					if($selisih >= 2500000) $vselisih = '<a href="?mod=latest_rain2_print&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'"><span style="color:#FF0000;">'.$this->format_money($base,$selisih).'</span></a>';
					else $vselisih = $this->format_money($base,$selisih);
					$alamat = $base->dbGetOne("SELECT addr_str1 FROM person WHERE pid=".$rs->fields['pid']);
					if($alamat == '') $alamat = '-';
					
					// =================== BEGIN RUANGAN =================== //
					$sj = "SELECT * FROM vregpatient WHERE regpid='$regpid'";
					$rj = $base->dbquery($sj);
					$kelas 	= $rj->fields['roomprefix'];
					$ruang 	= $rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed	= $rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
					$vroom	= $kelas . ' / ' . $ruang . ' / ' . $bed;
					$hbid_to = $base->dbGetOne("SELECT A.current_bed_nr FROM regpatient A WHERE A.regpid='$regpid'");
					$sg  = "SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
							FROM hotel_bed A 
							INNER JOIN hotel_room B ON A.hrid=B.hrid
							INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid_to'";
					$rg = $base->dbquery($sg);
					$vroom = $rg->fields['class_name'].' / '.$rg->fields['room_prefix'].'  '.$rg->fields['room_nr'].' / '.$rg->fields['bed_nr'];
					// ================== END RUANGAN ====================== //
					
					$firm_name = $this->get_firm_name_by_reg($base,$rs->fields['regpid']);	
					$ssex = "SELECT a.sex FROM person a WHERE a.pid=".$rs->fields['pid'];
					$sex = $base->dbGetOne($ssex);
                    
                    if($igd=='V' AND $rs->fields['reg_procedure'] == 'Unit darurat'){
                        
                        $sqlugd     = $base->dbGetOne("select doctor_id
                                        from regpatient
                                                    where   date (reg_date) = '".$rs->fields['tglmasuk']."' and
                                                    current_dept_nr = '18' or current_dept_nr = '20' and
                                                     pid = '".$rs->fields['pid']."' order by regpid desc
                                                     limit 1");
                                         
                          //               echo $sqlugd;
                                         
                        $dokugd     = (!$sqlugd)?'':$igd.'  '. $base->dbGetOne("SELECT name_real FROM person WHERE pid='".$sqlugd."'");                 
                        //$dokugd =  $rs->fields['reg_procedure'].'   '.$dokugd.'<br>';
//                        echo $rs->fields['reg_procedure'].' '.$rs->fields['tglmasuk'].'     : '.$rs->fields['pid'].'<br>';
                    }else{
                        $dokugd  = '';
                    }

					
					$tpl->assignDynamic('row',array(
					'VBG'     	=> (($i%2)==0)?'#FFFFFF':'#F5F5F5',
					'VNO'     	=> $i+$num,
                    'VDOKTERUGD' => $dokugd,
					'VNORM'  	=> $this->get_medical_record_id($rs->fields['pid']),
					'VNAMA'   	=> $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
					'VJK'   	=> ($sex=='m') ? 'L':'P',
					'VALM'		=> $alamat,
					'VFIRM'		=> ($firm_name=='') ? 'UMUM' : $firm_name."&nbsp;",
					'VRK'		=> $vroom,
					'VTGL_M'  	=> $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
					'VTGL_K'  	=> $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
					'VIGD'   	=> $igd,
					'VPOLY'   	=> $poli,
					'VLSG' 		=> $lsg,
					'VSENDIRI' 	=> $sendiri,
					'VRUJUK' 	=> $rujukan,
					'VDOKTER'   => $rs->fields['nama_dokter'],
					'VDIAG_A'  	=> $txtda,
					'VDIAG'  	=> $txticd,
					'VPLG'  	=> $kepulangan,
					'U_MUKA'	=> $this->format_money($base,$total_dp),
					'TOTAL'		=> $this->format_money($base,$tothrg),
					'SELISIH'	=> $vselisih,
					));
					$tpl->parseConcatDynamic('row');
					$rs->MoveNext();
                    $i++;
				} 
			
		}
		else
		{
			$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="20">'.$base->getLang('Silakan klik tampil').'</td></tr>',
			'PREVNEXT'	=> '',
			));
		}
		
		
		
		$tpl->assign(array(
			'DATA PASIEN RAWAT INAP'=>$base->getlang('Data Pasien Rawat Inap'),
			's/d'=>$base->getlang('sampai'),
			'No'=>$base->getlang('No'),
			'No RM'=>$base->getlang('No.RM'),
			'Nama Pasien'=>$base->getlang('Nama Pasien'),
			'Jenis Kelamin'=>$base->getlang('Jenis Kelamin'),
			'Alamat'=>$base->getlang('Alamat'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Kelas-Ruang'=>$base->getlang('Kelas-Ruang'),
			'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
			'Masuk Melalui'=>$base->getlang('Masuk Melalui'),
			'IGD'=>$base->getlang('IGD'),
			'Poli'=>$base->getlang('Poli'),
			'Kedatangan'=>$base->getlang('Kedatangan'),
			'Dtg'=>$base->getlang('Dtg'),
			'Sendiri'=>$base->getlang('Sendiri'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'Dokter Yg Merawat'=>$base->getlang('Dokter Yg Merawat'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Awal'=>$base->getlang('Awal'),
			'Akhir'=>$base->getlang('Akhir'),
			'Price'=>$base->getlang('Price'),
			'Total'=>$base->getlang('Total'),
			'Uang Muka'=>$base->getlang('Uang Muka'),
			'Selisih'=>$base->getlang('Selisih'),	
			'PERIODA'=>$base->getlang('PERIODE'),
			'Tampil'=>$base->getlang('Tampil'),	
			'SID'    => MYSID,
			));
		$this->tpl = $tpl;
  }/*}}}*/

	function _hitung_tothrg_dp($base,$regpid,$pid){
		$sqly = "SELECT * FROM (
					SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid
							,a.amount
							,a.numcount,a.discount,a.title
							,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
							,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type,a.is_acc_done
							,b.hdrname,b.no_urut, c.share_visite 
							,(select f.is_malam from regpatient f where f.regpid=a.regpid) as is_malam
							, e.doctor_share, e.doctor_share_m, e.ptiid, a.paket_id, d.is_tub,
							a.is_confirmed, a.confirm_date 
							,a.confirm_pid, a.skb_amount, a.is_paket,a.ppid
					FROM bill_patient_row a
								LEFT JOIN emp c ON (a.doctor_id=c.pid)
								LEFT JOIN patient_tindakan d ON (a.bill_id=d.ptid AND a.bphid=3)
								LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid) ,bill_patient_header b
					WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) 
										AND a.regpid='$regpid'
										AND a.parent_bprid IS NULL
				UNION ALL
					SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
									NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
									a.title,'Jasa Tim Operasi' as description,
									NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
									NULL as create_id,NULL as create_time,
									NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
									NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,
									NULL AS is_acc_done,b.hdrname,b.no_urut, c.share_visite, 
									NULL as is_malam, NULL as doctor_share, NULL as doctor_share_m, NULL as ptiid, 
									NULL as paket_id ,
									NULL as is_tub, NULL as is_confirmed, NULL as confirm_date
									,NULL as confirm_pid 
									, a.skb_amount, a.is_paket,a.ppid
					FROM bill_patient_row a
								LEFT JOIN emp c ON (a.doctor_id=c.pid)
								,bill_patient_header b 
					WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
								AND a.regpid='$regpid' AND title='asisten' 
								AND a.parent_bprid IS NULL
					GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut, c.share_visite , a.skb_amount, a.is_paket,a.ppid				
					) a 
		WHERE a.bphid<>39 {$sql_add} 
		ORDER BY a.no_urut, a.skb_amount, a.is_paket,a.ppid";
		$rsy = $base->dbquery($sqly);
		//jika belum simpan bill
//isu : algoritma ini akan salah ketika dalam 1 registrasi terdapat 1 bill yg sudah bayar dan bill lainnya blum dibayar		
$count_bpid = $base->dbGetOne("SELECT count(bpid) FROM bill_patient_row WHERE regpid = $regpid");
		if($count_bpid<1){
		
		
			$tothrg = 0;
			$osub   = "";
			while (!$rsy->EOF)
			{      
				if($bill_status == 2 || $bill_status == 1)
				$rsy->fields['amount'] = $rsy->fields['amount'] + $rsy->fields['discount'];
				$tothrg += @floatval($rsy->fields['amount']);
				$bsubtotal += @floatval($rsy->fields['amount']);
				$rsy->moveNext();
			}
			$fgid = $this->get_patient_fgid($base,$regpid);
			if($fgid == '' || $fgid < 1)
			$fgid = 1;	
			
			//biaya kamar sekarang sebelum di discharge
			$sqlz = "SELECT menghitung_hari(a.start_booked::timestamp,NOW()::timestamp) AS hari,  a.*,
						  c.tarif as tarif_real,
						  c.tarif_service as tarif_service_real,
						  c.tarif_drjaga as tarif_drjaga_real
					FROM vhotel_bed a LEFT JOIN hotel_tarif c ON a.hcid = c.hcid AND c.fgid = ".$fgid."
					WHERE a.hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid' AND b.is_in_dept='t')";
			$rsz = $base->dbquery($sqlz);
			$hari = @floatval($rsz->fields['hari']);
			if($hari < 1) $hari = 1;
			if (!$rsz->EOF)
			{
				if ($is_perusahaan)
				{
					$harga_kamar = $rsz->fields['tarif_real'];
					$harga_drjaga = $rsz->fields['tarif_drjaga_real'];
					$harga_paramedik = $rsz->fields['tarif_service_real'];
				}
				else
				{
					$harga_kamar = $rsz->fields['tarif_real'];
					$harga_drjaga = $rsz->fields['tarif_drjaga_real'];
					$harga_paramedik = $rsz->fields['tarif_service_real'];
				}
				$tgl_registrasi = $base->dbGetOne("SELECT DATE(reg_date) FROM regpatient WHERE regpid = $regpid");
				$harga = @floatval($harga_kamar) * $hari;
				$tot_drjaga = @floatval($harga_drjaga) * $hari;
				$tot_paramedik = @floatval($harga_paramedik) * $hari;
				$tothrg += $harga;
				
				//cek apakah configs_rs menggunakan tarif dokter jaga
				$cekdrjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_doctor_cost'");						
				if($cekdrjaga=='t')
				{
					//dr. jaga ...
					$tothrg += $tot_drjaga;
				}
				//cek apakah configs_rs menggunakan tarif service
				$ceksvc = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_service_cost'");	  
				if($ceksvc=='t')
				{
					//paramedik ,,,
					if($is_bersalin!='t')
					{
						$tothrg += $tot_paramedik;
					}
				}
			}
			
			
			// Biaya administrasi untuk pasien rawat inap.
			if(!$rs->fields['discharge_date'])
			{
				$general_s = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_biaya_adm'");
				if($general_s=='Perkelas') // kalo adm nya pake tarif flat perkelas
				{
					$hcid_pas = $this->get_patient_hcid($base,$regpid);
					$fgid_pas = $this->get_patient_fgid($base,$regpid);
					$b_administrasi = $base->dbgetone('SELECT tarif_adm FROM adm_inap_tarif WHERE fgid = '.$fgid_pas.' AND hcid = '.$hcid_pas.'');
					if($b_administrasi < 1)
						$b_administrasi = $base->dbgetone('SELECT tarif_adm FROM adm_inap_tarif WHERE fgid = 1 AND hcid = '.$hcid_pas.'');		
				}
				else
				{
					$admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
					$max_administrasi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_max'");
					$b_administrasi = $tothrg * $admin_rawin_percent;
					if($b_administrasi > $max_administrasi && $max_administrasi > 0)
						$b_administrasi = $max_administrasi;
				}
				$tothrg += $b_administrasi;
			}
			$total_dp   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
		}else{
			$tothrg = $base->dbGetOne("Select sum(x.total_amount+x.total_discount) as total_bill from bill_patient x where x.regpid = $regpid");
			
			$sqlx = "SELECT reg_date as reg_date, pay_date as pay_date 
					FROM regpatient a
					LEFT JOIN bill_patient c ON (a.regpid=c.regpid AND c.regpid='$regpid')
					LEFT JOIN bill_patient_payment b ON (b.bpid=c.bpid) 
					WHERE a.regpid=".$regpid." ";
			$rsx = $base->dbQuery($sqlx);
			if($rsx->fields['pay_date'] != '')
			{
				$addsql1 = " AND DATE(a.deposit_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
				$addsql2 = " AND DATE(b.payback_date) BETWEEN DATE('".$rsx->fields['reg_date']."') AND DATE('".$rsx->fields['pay_date']."') ";
			}
			else
			{
				$addsql1 = " AND DATE(a.deposit_date) > DATE('".$rsx->fields['reg_date']."') ";
				$addsql2 = " AND DATE(b.payback_date) > DATE('".$rsx->fields['reg_date']."') ";
			}
			$sqlw = "SELECT * FROM
					(
					 SELECT a.bpdid, a.deposit_date,a.amount,a.pid,bool ('t') AS is_deposit,description
					 FROM bill_patient_deposit a LEFT JOIN bill_patient_deposit_detail b ON (b.bpdid=a.bpdid)
					 WHERE a.pid = '$pid' $addsql1
					   AND (b.regpid IS NULL OR b.regpid=176 )
					 UNION
					 SELECT b.bppid,b.payback_date, b.amount,b.pid,bool ('f'),b.ket as description
					 FROM bill_patient_payback b WHERE b.pid = '$pid' $addsql2
					) AS c ORDER BY deposit_date DESC";
			$rsw = $base->dbQuery($sqlw);
			$total_dp = 0;
			while(!$rsw->EOF)
			{ 
				if ($rsw->fields['is_deposit'] == 'f'){
					$rsw->fields['amount'] = $rsw->fields['amount'] * -1;
				}
				$total_dp += $rsw->fields['amount'];
				$rsw->moveNext();
			}
		}
		$var['total_dp'] = $total_dp;
		$var['tothrg'] 	 = $tothrg;
		return $var;
	}
  
function sub_latest_rain2_OLD20110113($base)/*{{{*/
	{ 
		//$base->db->debug = true;
		
        $xls	= $this->get_var('xls');	
		
		if($xls=='')
			$tpl = $base->_get_tpl('latest_rain2.html');
		else
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_pasien_rawat_inap.xls');
			$tpl = $base->_get_tpl('latest_rain2_xls.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$tpl->assign('TAMPIL',  $base->getLang('Tampil'));
		$dt = new dateparse;
		        	
		
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		$msk_kluar	= $this->get_var('msk_kluar');	
    $inout = $this->get_var('inout');

    $sql = "SELECT 'Pasien Masuk', 'in' UNION SELECT 'Pasien Keluar' , 'out'";
    $rs = $base->dbQuery($sql);
            
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
	     'masuk_keluar'=> $rs->getMenu2('inout', $inout, true, false),
    ));
		
		if($this->get_var('cmd')=="act")
		{
		  if($inout != '') {
        $addsql = ($inout == 'in') ? " (date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}') AND reg_date IS NOT NULL " :  "(date(discharge_date) >= '{$start}' AND date(discharge_date) <= '{$end}') AND discharge_date IS NOT NULL ";
		}else{
			$addsql = "((date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}') OR (date(discharge_date) >= '{$start}' AND date(discharge_date) <= '{$end}'))";
		}
        
      $sql="SELECT 	* 
		  		FROM 	v_rekap_rain 
          WHERE 
		  		$addsql
				ORDER BY reg_date";
				
				
		  
		  if($xls=='')
		  {
			  foreach($this->P as $k => $v)
			  {
				  $add_link .= "&".$k."=".$v;
			  }
			  
			  $link = "&mod=latest_rain2&cmd=act".$add_link;
			  global $QUERY_STRING;
			  $QUERY_STRING = $link; 
			  		
			  $p = new TeraNavbar($base);
			  //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			  $rs = $p->Execute($sql,'50','50');
			  $l = "";
			  $links = $p->getlinks("all", "on");
			  for ($y = 0; $y < count($links); $y++)
			  {
				$l .= $links[$y] . "&nbsp;&nbsp;";
			  }
			  $tpl->assign('PREVNEXT',$l);
		  }
		  else
		  {
		  		$rs = $base->dbquery($sql);
		  }	
		 
		  $i=0;
		  if($rs->EOF)
		  {
		  	$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#F5F5F5"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
				));
		   //$tpl->assign('row','Tidak Ada Data'); // Yuniar
		  }
		  while(!$rs->EOF)
		  {
		  	$i++;
		   $regpid = $rs->fields['regpid'];
		   $pid = $rs->fields['pid'];
		  
			//Masuk Melalui
			switch($rs->fields['reg_procedure'])
			{
			  case ''.$base->getLang('Unit darurat').'' : $igd="V"; $poli="-"; $lsg="-"; break;
			  case ''.$base->getLang('Langsung Rawat Inap').'' :$igd="-"; $poli="-"; $lsg="V"; break;
			  case ''.$base->getLang('Unit Rawat Jalan').'' : $igd="-"; $poli="V"; $lsg="-"; break;
			  default: $igd="-"; $poli="-"; $lsg="V";
			}
			//Kedatangan
			switch($rs->fields['kedatangan'])
			{
			  case ''.$base->getLang('sendiri').'' : $sendiri="V"; $rujukan="-"; break;
			  case ''.$base->getLang('rujukan').'' : $sendiri="-"; $rujukan=$rs->fields['perujuk']; break;
			  default: $sendiri="V"; $rujukan="-";
			}
			//Keterangan Pulang
			switch ($rs->fields['reg_status'])
			{
				case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
				case 'self' : $kepulangan=''.$base->getLang('Pulang Paksa').''; break;
				case 'transfer' : $kepulangan=''.$base->getLang('Dirujuk').''; break;
				case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
				case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
				case 'inpatient' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
				case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;
		  	}
		  //pencarian diagnosa pasien
		  $sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid=".$regpid;
		  $rs_icd=$base->dbQuery($sql_icd);  
		  $txticd = '';
		  while (!$rs_icd->EOF)
		  {
			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
			$rs_icd->moveNext();
		  }
		  //pencarian diagnosa_awal pasien ; da = diagnosa_awal
		  $sql_da = "SELECT referrer_notes FROM regpatient WHERE regpid=".$regpid;
		  $rs_da  = $base->dbQuery($sql_da);  
		  $txtda = '';
		  while (!$rs_da->EOF)
		  {
			$txtda = $rs_da->fields['referrer_notes'];
			$rs_da->moveNext();
		  }

			$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$regpid;
			
			$rs_pbu = $base->dbQuery($sql);
			$trans = '';$tanda = '';
			while(!$rs_pbu->EOF)
			{
				//$trans .= "#".$rs_pbu->fields['hbid'];
				if($trans != '') $tanda = '<br>';
				$trans .= $tanda.$rs_pbu->fields['class_name'].".".$rs_pbu->fields['room_nr'];
				$rs_pbu->movenext();
			}
			
			$umur = $this->get_age_by_regpid($base, $regpid);
			//$umur = "(".$umur[0].")";
			$umur = "(".$umur.")";
			
			
    $sqly = "SELECT * FROM (
            SELECT a.bprid,a.regpid,a.bpid,a.bphid,a.bill_id,a.coaid,a.amount,a.numcount,a.discount,a.title
							,a.description,a.doctor_id,a.is_billed,a.modify_id,a.modify_time,a.create_id,a.create_time
							,a.input_date,a.gmtid,a.real_amount,a.ifirm_id,a.jkid,a.is_paid,a.bill_type,a.potongan,a.bphid_type
							,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
            AND a.regpid='$regpid'
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";
	#$base->db->debug = true;
	#if($_SESSION['userdata']->pid == 2) echo '<pre>'.$sqly.'</pre>';
    $rsy = $base->dbquery($sqly);
	#$base->db->debug = false;
    $tothrg = 0;
    $osub = "";
    while (!$rsy->EOF)
    {      
		if($bill_status == 2)			
				$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }

    $fgid = $this->get_patient_fgid($base,$regpid);
    if($fgid == '' || $fgid < 1)
    $fgid = 1;	

    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              a.*
		,
		c.tarif as tarif_real,
		c.tarif_service as tarif_service_real,
		c.tarif_drjaga as tarif_drjaga_real
            FROM vhotel_bed a LEFT JOIN hotel_tarif c ON a.hcid = c.hcid AND c.fgid = ".$fgid."
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
    $rsz = $base->dbquery($sqlz);
    $hari = @floatval($rsz->fields['hari']);
    if ($hari < 1) $hari = 1;
    if (!$rsz->EOF)
    {
      if ($is_perusahaan)
      {
	$harga_kamar = $rsz->fields['tarif_real'];
        $harga_drjaga = $rsz->fields['tarif_drjaga_real'];
        $harga_paramedik = $rsz->fields['tarif_service_real'];
      }
      else
      {
	$harga_kamar = $rsz->fields['tarif_real'];
        $harga_drjaga = $rsz->fields['tarif_drjaga_real'];
        $harga_paramedik = $rsz->fields['tarif_service_real'];
      }

      $tgl_registrasi = $base->dbGetOne("SELECT DATE(reg_date) FROM regpatient WHERE regpid = $regpid");
      #echo $tgl_registrasi .' < '. date('Y-m-d');
      
      $harga = @floatval($harga_kamar) * $hari;
      $tot_drjaga = @floatval($harga_drjaga) * $hari;
      $tot_paramedik = @floatval($harga_paramedik) * $hari;

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;
    }

    // Biaya administrasi untuk pasien rawat inap.
    if(!$rs->fields['discharge_date']) {
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
    }
		
    //uangmuka
    $um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
    $selisih = $tothrg - $um;
	
			if($selisih >= 2500000) $vselisih = '<a href="?mod=latest_rain2_print&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'"><span style="color:#FF0000;">'.$this->format_money($base,$selisih).'</span></a>';
			else $vselisih = $this->format_money($base,$selisih);			
			
			$alamat = $base->dbGetOne("SELECT addr_str FROM person WHERE pid=".$rs->fields['pid']);
			if($alamat == '') $alamat = '-';
			
			
			
			// =================== BEGIN RUANGAN =================== //
				
					$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
					$rj=$base->dbquery($sj);
					
					
					$kelas=$rj->fields['roomprefix'];
					$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
					
					$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
								
					
					$hbid_to=$base->dbGetOne("SELECT A.current_bed_nr FROM regpatient A WHERE A.regpid='$regpid'");
								
					$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid_to'";
				
					$rg=$base->dbquery($sg);
				
					$vroom=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			
			// ================== END RUANGAN ====================== //
			
			$firm_name = $this->get_firm_name_by_reg($base,$rs->fields['regpid']);	
			$ssex="SELECT a.sex FROM person a WHERE a.pid=".$rs->fields['pid'];
			$sex=$base->dbGetOne($ssex);
			
			
			$tpl->assignDynamic('row',array(
				'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     =>  $i,
				'VNORM'  	=>  $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'   => $rs->fields['name_real']." ".$rs->fields['name_marga'].$umur,
				'VJK'   		=> ($sex=='m') ? 'L':'P',
				'VALM'		=> $alamat,
				'VFIRM'		=> ($firm_name=='') ? 'UMUM' : $firm_name."&nbsp;",
				'VRK'			=> $vroom,
				'VTGL_M'  =>  $dt->dbtstamp2string($rs->fields['reg_date'])." ".$dt->dbtstamp2stringtime($rs->fields['reg_date']),
				'VTGL_K'  =>  $dt->dbtstamp2string($rs->fields['discharge_date'])." ".$dt->dbtstamp2stringtime($rs->fields['discharge_date']),
				'VIGD'   	=>  $igd,
				'VPOLY'   	=>  $poli,
				'VLSG' 		=>  $lsg,
				'VSENDIRI' 	=> $sendiri,
				'VRUJUK' 	=>  $rujukan,
				'VDOKTER'   =>  $rs->fields['nama_dokter'],
				'VDIAG_A'  	=>  $txtda,
				'VDIAG'  	=>  $txticd,
				'VPLG'  	=>  $kepulangan,
				'U_MUKA'	=> 	$this->format_money($base,$um),
				'TOTAL'		=> 	$this->format_money($base,$tothrg),
				'SELISIH'	=> 	 $vselisih,
				));
		  $tpl->parseConcatDynamic('row');
		  $rs->MoveNext();
		  } 
		}
		else
		{
		  $tpl->assign('PREVNEXT',"");
			$tpl->assignDynamic('row',array(
				'VBG'     	=> (($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     	=>  $i,
				'VNORM'  	=> '-',
				'VNAMA'   	=> '-',
				'VL'   	=> '-',
				'VP'   	=> '-',
				'VRK'   	=> '-',
				'VTGL_M'   	=>  '-',
				'VTGL_K'   	=>  '-',
				'VIGD'   	=>  '-',
				'VPOLY'   	=>  '-',
				'VLSG' 		=>  '-',
				'VSENDIRI' 	=>  '-',
				'VRUJUK' 	=>  '-',
				'VDOKTER'   =>  '-',
				'VDIAG_A'  	=>  '-',
				'VDIAG'  	=>  '-',
				'U_MUKA'	=> 	'-',
				'TOTAL'		=> 	'-',
				'SELISIH'	=> 	'-',
				'VPLG'  	=>  '-'
				));
		}
		
		
		
		$tpl->assign(array(
			'DATA PASIEN RAWAT INAP'=>$base->getlang('Data Pasien Rawat Inap'),
			's/d'=>$base->getlang('sampai'),
			'No'=>$base->getlang('No'),
			'No RM'=>$base->getlang('No.RM'),
			'Nama Pasien'=>$base->getlang('Nama Pasien'),
			'Jenis Kelamin'=>$base->getlang('Jenis Kelamin'),
			'Alamat'=>$base->getlang('Alamat'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Kelas-Ruang'=>$base->getlang('Kelas-Ruang'),
			'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
			'Masuk Melalui'=>$base->getlang('Masuk Melalui'),
			'IGD'=>$base->getlang('IGD'),
			'Poli'=>$base->getlang('Poli'),
			'Kedatangan'=>$base->getlang('Kedatangan'),
			'Dtg'=>$base->getlang('Dtg'),
			'Sendiri'=>$base->getlang('Sendiri'),
			'Rujukan'=>$base->getlang('Rujukan'),
			'Dokter Yg Merawat'=>$base->getlang('Dokter Yg Merawat'),
			'Diagnosa'=>$base->getlang('Diagnosa'),
			'Awal'=>$base->getlang('Awal'),
			'Akhir'=>$base->getlang('Akhir'),
			'Price'=>$base->getlang('Price'),
			'Total'=>$base->getlang('Total'),
			'Uang Muka'=>$base->getlang('Uang Muka'),
			'Selisih'=>$base->getlang('Selisih'),	
			'PERIODA'=>$base->getlang('PERIODE'),
			'Tampil'=>$base->getlang('Tampil'),	
			
			));
		$this->tpl = $tpl;
  }/*}}}*/
	

function sub_latest_rain2_print($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('print_latest_rain.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dt = new dateparse;
		$this->info_rs($base, $tpl);
			$tpl->assign(array(
				'PRINT'		=>	'<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;&nbsp;<input name="tutup" type="button" value="tutup" class="buttons" onclick="window.close();">',
			));
			
		if($print != '')
		{
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		}		
		
		$sql="SELECT 	* FROM v_rekap_rain WHERE pid=".$pid;
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT sex FROM person WHERE pid=".$pid;
		$rss = $base->dbQuery($sql);
		
		if($rss->fields['sex'] == 'm') $vgen = 'Tn';
		else $vgen = 'Ny';
		
		$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$rs->fields['regpid'];			
		$rs_pbu = $base->dbQuery($sql);
		
		$sql = "SELECT 	a.ifirm_name 
						FROM 		insurance_firm a, regpatient b, person c 
						WHERE 	a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$pid;
		$rsp = $base->dbQuery($sql);
	
		$var = $this->_hitung_tothrg_dp($base,$regpid,$pid);
		$total_dp = $var['total_dp'];
		$tothrg = $var['tothrg'];
					
		
		$combo_kk = $this->get_var('combo_kk');
		$sql_cb = "select name_real,pid from person where pid IN (-1019,-1069,-1396)";
		$rs_cb = $base->dbquery($sql_cb);
		$combo_kk = $rs_cb->getmenu2('combo_kk',$combo_kk,false,false,0,'class="textbox" id="combo_kk" ');
		$printnya ='';
		$print = $this->get_var('print');
		if($print=='y'){
			$pid_kk = $this->get_var('pid_kk');
			$combo_kk = $base->dbGetOne("select name_real from person where pid = $pid_kk");
			$printnya = "<script>window.print();window.close();</script>";
		}
		
		$tpl->assign(array(
		'PRINTNYA'			=> $printnya,
		'combo_kk'			=> $combo_kk,
		'VDATE'				=> date('j F Y'),
		'VNAME'				=> 	$rs->fields['name_real'],
		'VPENANGGUNG_J'		=> $rsp->fields['ifirm_name'],
		'VGEN'				=>	$vgen,
		'VCLASS'			=>	$rs_pbu->fields['class_name'],
		'VTGL_M'   			=>  $dt->dbtstamp2string($rs->fields['reg_date']),
		'VTGL_K'   			=>  $rs->fields['discharge_date'] ? $dt->dbtstamp2string($rs->fields['discharge_date']) : '',
		'VTOTAL'			=> 	$this->format_money($base,$tothrg),
		'VMUKA'				=> 	$this->format_money($base,$total_dp),
		'VSELISIH'				=> 	$this->format_money($base,($tothrg-$total_dp)),
		'PID'				=>	$pid,
		'REGPID'			=> $regpid,
		'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
  }/*}}}*/


  function sub_latest_rain2_print_OLD20110113($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('print_latest_rain.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dt = new dateparse;
		$this->info_rs($base, $tpl);
			$tpl->assign(array(
				'PRINT'		=>	'<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;&nbsp;<input name="tutup" type="button" value="tutup" class="buttons" onclick="window.close();">',
			));
			
		if($print != '')
		{
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		}		
		
		$sql="SELECT 	* FROM v_rekap_rain WHERE pid=".$pid;
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT sex FROM person WHERE pid=".$pid;
		$rss = $base->dbQuery($sql);
		
		if($rss->fields['sex'] == 'm') $vgen = 'Tn';
		else $vgen = 'Ny';
		
		$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$rs->fields['regpid'];			
		$rs_pbu = $base->dbQuery($sql);
		
		$sql = "SELECT 	a.ifirm_name 
						FROM 		insurance_firm a, regpatient b, person c 
						WHERE 	a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$pid;
		$rsp = $base->dbQuery($sql);
	
	
		$sqly = "SELECT * FROM (
         SELECT a.bprid, a.regpid, a.bpid, a.bphid, a.bill_id, a.coaid, a.amount, a.numcount,
            a.discount, a.title, a.description, a.doctor_id, a.is_billed, a.modify_id, a.modify_time,
            a.create_id, a.create_time, a.input_date,a.gmtid, a.real_amount, a.ifirm_id,a.jkid,
            a.jkid,a.bill_type,a.potongan,a.bphid_type,
            b.hdrname, b.no_urut FROM bill_patient_row a, bill_patient_header b 
            WHERE a.bphid = b.bphid 
            AND (a.bpid IS NULL OR a.is_billed = 'f') 
            AND (a.title <> 'asisten' OR a.title IS NULL) 
            AND a.bphid <> 11 
            AND a.regpid = '$regpid'  
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";
    #if($_SESSION['userdata']->pid == 2) echo '<pre>'.$sqly.'</pre>';
    $rsy = $base->dbquery($sqly);

    $tothrg = 0;
    $osub = "";
    $i = 0;
    while (!$rsy->EOF)
    {      
		//if($bill_status == 2)			
				//$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }
	//echo $tothrg;
    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              *
            FROM vhotel_bed
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
    $rsz = $base->dbquery($sqlz);
    $hari = @floatval($rsz->fields['hari']);
    if ($hari < 1) $hari = 1;
    if (!$rsz->EOF)
    {
      $i++;
      if ($is_perusahaan)
      {
        $harga_kamar = $rsz->fields['stdprice_p'];
        $harga_drjaga = $rsz->fields['drjaga_price_p'];
        $harga_paramedik = $rsz->fields['service_price_p'];
      }
      else
      {
        $harga_kamar = $rsz->fields['stdprice'];
        $harga_drjaga = $rsz->fields['drjaga_price'];
        $harga_paramedik = $rsz->fields['service_price'];
      }
      
      $harga = @floatval($harga_kamar) * $hari;
      $tot_drjaga = @floatval($harga_drjaga) * $hari;
      $tot_paramedik = @floatval($harga_paramedik) * $hari;

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;

    }
	
	//echo "<br>".$tothrg;

    // Biaya administrasi untuk pasien rawat inap.
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
	
		
		$um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
		
		
		$combo_kk = $this->get_var('combo_kk');
		$sql_cb = "select name_real,pid from person where pid IN (-1019,-1069)";
		$rs_cb = $base->dbquery($sql_cb);
		$combo_kk = $rs_cb->getmenu2('combo_kk',$combo_kk,false,false,0,'class="textbox" id="combo_kk" ');
		$printnya ='';
		$print = $this->get_var('print');
		if($print=='y'){
			$pid_kk = $this->get_var('pid_kk');
			$combo_kk = $base->dbGetOne("select name_real from person where pid = $pid_kk");
			$printnya = "<script>window.print();window.close();</script>";
		}
		//echo "<br>".$tothrg;
		$tpl->assign(array(
		'PRINTNYA'			=> $printnya,
		'combo_kk'			=> $combo_kk,
		'VDATE'				=> date('j F Y'),
		'VNAME'				=> 	$rs->fields['name_real'],
		'VPENANGGUNG_J'		=> $rsp->fields['ifirm_name'],
		'VGEN'				=>	$vgen,
		'VCLASS'			=>	$rs_pbu->fields['class_name'],
		'VTGL_M'   			=>  $dt->dbtstamp2string($rs->fields['reg_date']),
		'VTGL_K'   			=>  $dt->dbtstamp2string($rs->fields['discharge_date']),
		'VTOTAL'			=> 	$this->format_money($base,$tothrg),
		'VMUKA'				=> 	$this->format_money($base,$um),
		'VSELISIH'				=> 	$this->format_money($base,($tothrg-$um)),
		'PID'				=>	$pid,
		'REGPID'			=> $regpid,
		'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
  }/*}}}*/
  
	function sub_latest_rain2_printable($base)
  {
		$tpl = $base->_get_tpl('printable_latest_rain.html');
		$this->info_rs($base, $tpl);
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');		
		$dt = new dateparse;
		
			$tpl->assign(array(
					'PRINT'	=> '<script language="javascript">window.print();</script>',
					));		
		
		$sql="SELECT 	* FROM v_rekap_rain WHERE pid=".$pid;
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT sex FROM person WHERE pid=".$pid;
		$rss = $base->dbQuery($sql);
		
		if($rss->fields['sex'] == 'm') $vgen = 'Tn';
		else $vgen = 'Ny';
		
		$sql = "SELECT 	a.* 
					FROM 	vhotel_bed a, regpatient b
					WHERE 	a.hbid=b.current_bed_nr
							AND b.regpid=".$rs->fields['regpid'];			
		$rs_pbu = $base->dbQuery($sql);
		
		$sql = "SELECT 	a.ifirm_name 
						FROM 		insurance_firm a, regpatient b, person c 
						WHERE 	a.ifirm_id=b.ifirm_id AND b.pid=c.pid AND c.pid=".$pid;
		$rsp = $base->dbQuery($sql);
	
	

		$sqly = "SELECT * FROM (
            SELECT a.*,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') AND (a.title <> 'asisten' OR a.title IS NULL) AND a.bphid<>11 
            AND a.regpid='$regpid'
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Tim Operasi' as description,
            NULL as doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut 
            FROM bill_patient_row a,bill_patient_header b 
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f') 
            AND a.regpid='$regpid' AND title='asisten' GROUP BY title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut 
        UNION ALL
            SELECT NULL as bprid,a.regpid,NULL as bpid,a.bphid,NULL as bill_id,
            NULL as coaid,SUM(a.amount) AS amount,a.numcount,NULL as discount,
            a.title,'Jasa Dokter Anastesi,'||(SELECT nama from list_dokter where pid=a.doctor_id) as description,
            a.doctor_id,'f' as is_billed,NULL as modify_id,NULL as modify_time,
            NULL as create_id,NULL as create_time,
            NULL as input_date,NULL as gmtid,NULL as real_amount,NULL as ifirm_id,NULL as jkid,
            NULL as is_paid,NULL as bill_type,NULL as potongan,NULL AS bphid_type,b.hdrname,b.no_urut
            FROM bill_patient_row a,bill_patient_header b
            WHERE a.bphid=b.bphid AND (a.bpid IS NULL OR a.is_billed='f')
            AND a.regpid={$regpid} AND a.bphid=11 GROUP BY a.doctor_id,title,a.bphid,a.numcount,a.regpid,b.hdrname,b.no_urut
            ) a ORDER BY a.no_urut";

    $rsy = $base->dbquery($sqly);

    $tothrg = 0;
    $osub = "";
    $i = 0;
    while (!$rsy->EOF)
    {      
		if($bill_status == 2)			
				$rs->fields['amount'] = $rs->fields['real_amount'];
	
      $tothrg += @floatval($rsy->fields['amount']);
      $bsubtotal += @floatval($rsy->fields['amount']);
      $rsy->moveNext();
    }
    //biaya kamar sekarang sebelum di discharge
    $sqlz = "SELECT
              menghitung_hari(start_booked::timestamp,NOW()::timestamp) AS hari,
              *
            FROM vhotel_bed
            WHERE hbid=(SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='$regpid')";
    $rsz = $base->dbquery($sqlz);
    $hari = @floatval($rsz->fields['hari']);
    if ($hari < 1) $hari = 1;
    if (!$rsz->EOF)
    {
      $i++;
      if ($is_perusahaan)
      {
        $harga_kamar = $rsz->fields['stdprice_p'];
        $harga_drjaga = $rsz->fields['drjaga_price_p'];
        $harga_paramedik = $rsz->fields['service_price_p'];
      }
      else
      {
        $harga_kamar = $rsz->fields['stdprice'];
        $harga_drjaga = $rsz->fields['drjaga_price'];
        $harga_paramedik = $rsz->fields['service_price'];
      }
      
      $harga = @floatval($harga_kamar) * $hari;
      $tot_drjaga = @floatval($harga_drjaga) * $hari;
      $tot_paramedik = @floatval($harga_paramedik) * $hari;

      //kamar ...
      $tothrg += $harga;
      //dr. jaga ...
      $tothrg += $tot_drjaga;
      //paramedik ,,,
      $tothrg += $tot_paramedik;

    }

    // Biaya administrasi untuk pasien rawat inap.
        $admin_rawin_percent = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_prosentase'");
        $b_administrasi = $tothrg * $admin_rawin_percent;
        $tothrg += $b_administrasi;
	
		
		$um   = $base->dbgetOne("SELECT deposit FROM person WHERE pid='$pid'");
		
		$tpl->assign(array(
					'VDATE'				=> date('j F Y'),
					'VNAME'				=> 	$rs->fields['name_real'],
					'VPENANGGUNG_J'		=> $rsp->fields['ifirm_name'],
					'VGEN'				=>	$vgen,
					'VCLASS'			=>	$rs_pbu->fields['class_name'],
					'VTGL_M'   			=>  $dt->dbtstamp2string($rs->fields['reg_date']),
					'VTGL_K'   			=>  $dt->dbtstamp2string($rs->fields['discharge_date']),
					'VTOTAL'			=> 	$this->format_money($base,$tothrg),
					'VMUKA'				=> 	$this->format_money($base,$um),
					'PID'				=>	$pid,
					'REGPID'			=> $regpid,
					'SID'				=> MYSID,
				));
		
		$this->tpl = $tpl;
  }
  
  
    //revisi erik 1 juni 2010
    function sub_rekap_rajal($base)/*{{{*/
    {
        $url    = '?mod=report_noheader&cmd=rekap_rajal_tablist';
        $judul  = 'Rekapitulasi Pasien Rawat Jalan';
        $this->_report_header($base,$type=1,$url,$judul);
    }/*}}}*/
    
        function sub_rekap_rajal_tablist($base)/*{{{*/
    {
		#$base->db->debug=true;
//			print_r($this->P);
			$is_excel = $this->get_var('is_excel');
			$act      = $this->get_var('cmd');
			$row      = $this->get_var('row');
			$start	  = $this->get_var('tgl1',date('d-m-Y'));		
			$end	  = $this->get_var('tgl2',date('d-m-Y'));	
			$tpl      = $base->_get_tpl('rekap_rajal2.html');
			$dept = $this->get_var('dept',-1);
			
        $dp       = new dateparse;
        if ($is_excel == 1) 
        {		
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=rekap_rajal.xls');
            $save_to_excel = "";
    	}
    	else
    	{
            $linkexcel = "?mod=report_noheader&cmd=rekap_rajal_tablist&tgl1=$start&tgl2=$end&is_excel=1&row=$row".MYSID;
            $save_to_excel = "<input type='button' value='".$base->GetLang('Simpan Ke Excel')."' 
            onClick=\"window.location.replace('$linkexcel');\"  class='buttons'>";	
    	}
    	$tpl->definedynamicBlock('row');
    	$tpl->assign(array(
		'NO'           => $base->getLang('No'),
		'TGL'          => $base->getLang('Tanggal'),
		'JAM'          => $base->getLang('Jam'),
		'NO_RM'        => $base->getLang('No.Rekam Medis'),
		'NAMPAS'       => $base->getlang('Nama Pasien'),
		'UMURPAS'       => $base->getlang('Umur'),
		'POL_YG_DTUJU' => $base->getlang('Poliklinik yg dituju'),
		'KUNJUNGAN' => $base->getlang('Kunjungan'),
		'NAMDOKPOL'    => $base->getLang('Nama Dokter Poliklinik'),
        'SDIAGNOSE'    => $base->getLang('Diagnosa Awal'),
        'EDIAGNOSE'    => $base->getLang('Diagnosa'),//$base->getLang('Diagnosa Akhir'),
        'KETPUL'       => $base->getLang('Keterangan Pulang'),
        'CODE'         => $base->getLang('Kode'),
        'NAME'         => $base->getLang('Nama'),
		'Tutup'        => $base->getLang('Tutup'),
		'SAVE_TO_EXCEL'=>$save_to_excel,
		));
		if($dept == -1){ $addsql .= ""; }else{ $addsql .= "and a.current_dept_nr=$dept"; }
		
        $sql = "SELECT 	a.* , b.name_formal
        FROM 	regpatient a, department b
        WHERE	a.current_dept_nr = b.did
        --AND b.dept_type = '0'
        AND a.is_inpatient = 'f'
        AND date(reg_date) BETWEEN '".$start."' AND '".$end."' $addsql";
				        
        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,'50','50');
    	if($rs->EOF)
    	{
            $tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));	
    	}
        else
        {
	  if ($is_excel == 1) 
	  {
	    $rs = $base->dbquery($sql);
	  }
	  else
	  {
            foreach($this->P as $k => $v)
            {
                $add_link .= "&".$k."=".$v;
            }
            $link = "&cmd=rekap_rajal&tampil=1".$add_link;
            global $QUERY_STRING;
            $QUERY_STRING = $link; 
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            if ($is_excel == 1) 
            {
                $tpl->assign('PREVNEXT',"");
            }
            else
            {
                $tpl->assign('PREVNEXT',$l);
            }
	  }
            $i=0;
            
  	    	$no = ($this->get_var('row') * 50) + 1;
			
        	while(!$rs->EOF)
        	{
        		$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
        		$rs_icd=$base->dbQuery($sql_icd);  
        		$txtcicd = '';
        		$txtnicd = '';
        		while (!$rs_icd->EOF)
        		{
        			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        			$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
        			$txtnicd .= $rs_icd->fields['nama'].'<br>';
        			$rs_icd->moveNext();
        		}	
        		switch ($rs->fields['reg_status'])
        		{
        			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
        			case 'self' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'transfer' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
        			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'inpatient' : $kepulangan=''.$base->getLang('Masuk Ra-nap').''; break;
        			case 'consul' : $kepulangan=''.$base->getLang('Konsul Ke Dokter Lain').''; break;
        			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;				
        		}	
						//$sqb = "select count as kunjungan from view_count_patient where is_inpatient='f' AND pid=".$rs->fields['pid'];
						/*$sqb = " SELECT count(a.regpid) AS count
										 FROM regpatient a WHERE pid=".$rs->fields['pid']." AND date(reg_date) BETWEEN '".$start."' AND '".$end."'";
        		$kunjungan = $base->dbGetOne($sqb);*/
				
        		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
        		//$umur = "(".$umur[0].")";	
						//$umur = "(".$umur.")";	
        		$vhour = explode(' ', $rs->fields['reg_date']);
				$time = explode(':',$vhour[1]);
				$jam = $time[0].':'.$time[1].':'.round($time[2],0);
        		$tpl->assignDynamic('row',array(
    			'VBG'     	=>(($no%2)==0)?'#FFFFFF':'#F5F5F5',
    			'VNO'		=> $no,
    			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
    			'VKUNJUNGAN'		=> $rs->fields['v_counter'],
    			//'VNAMA' 	=> $this->_get_patient_name($base,$rs->fields['pid']).$umur,
				'VNAMA' 	=> ($rs->fields['pid'] == 0) ? $this->_get_patient_bebas_name($base,$rs->fields['regpid']) : $this->_get_patient_name($base,$rs->fields['pid']),//.$umur,
					'VUMUR' 	=> $umur,
    			'VTGL_M'   	=> $dp->dbtstamp2string($rs->fields['reg_date']),
					'VJAM'   	=> $jam,
                'VPOLI'		=> $rs->fields['name_formal'],
    			'VDOKTER'	=> ($rs->fields['doctor_id'] !='')?$this->_get_doctor_name($base,$rs->fields['doctor_id']):'-',
    			'VDIAG_A'	=> $rs->fields['referrer_notes'],
    			'VNDIAG'		=> $txtnicd,
    			'VPLG'		=> $kepulangan,
    			'VCDIAG' => $txtcicd,
        		));
        		$tpl->parseConcatDynamic('row');
        		$rs->movenext();
        		$no++;
        	}
        }
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_rekap_rajal_tablist__OLD($base)/*{{{*/
    {
        $is_excel = $this->get_var('is_excel');
        $act      = $this->get_var('cmd');
    	$row      = $this->get_var('row');
        $start	  = $this->get_var('tgl1',date('d-m-Y'));		
    	$end	  = $this->get_var('tgl2',date('d-m-Y'));	
    	$tpl      = $base->_get_tpl('rekap_rajal2.html');
        $dp       = new dateparse;
        if ($is_excel == 1) 
        {		
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=rekap_rajal.xls');
            $save_to_excel = "";
    	}
    	else
    	{
            $linkexcel = "?mod=report_noheader&cmd=rekap_rajal_tablist&tgl1=$start&tgl2=$end&is_excel=1&row=$row".MYSID;
            $save_to_excel = "<input type='button' value='".$base->GetLang('Simpan Ke Excel')."' 
            onClick=\"window.location.replace('$linkexcel');\"  class='buttons'>";	
    	}
    	$tpl->definedynamicBlock('row');
    	$tpl->assign(array(
		'NO'           => $base->getLang('No'),
		'TGL'          => $base->getLang('Tanggal'),
		'NO_RM'        => $base->getLang('No.Rekam Medis'),
		'NAMPAS'       => $base->getlang('nama pasien'),
		'POL_YG_DTUJU' => $base->getlang('Poliklinik yg dituju'),
		'NAMDOKPOL'    => $base->getLang('Nama Dokter Poliklinik'),
        'SDIAGNOSE'    => $base->getLang('Diagnosa Awal'),
        'EDIAGNOSE'    => $base->getLang('Diagnosa'),//$base->getLang('Diagnosa Akhir'),
        'KETPUL'       => $base->getLang('Keterangan Pulang'),
        'CODE'         => $base->getLang('Kode'),
        'NAME'         => $base->getLang('Nama'),
		'Tutup'        => $base->getLang('Tutup'),
		'SAVE_TO_EXCEL'=>$save_to_excel,
		));

        $sql = "SELECT 	a.* , b.name_formal
        FROM 	regpatient a, department b
        WHERE	a.current_dept_nr = b.did
        AND b.dept_type = '0'
        AND a.is_inpatient = 'f'
        AND date(reg_date) BETWEEN '".$start."' AND '".$end."'";

        
        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,'50','50');
    	if($rs->EOF)
    	{
            $tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));	
    	}
        else
        {
            foreach($this->P as $k => $v)
            {
                $add_link .= "&".$k."=".$v;
            }
            $link = "&cmd=rekap_rajal&tampil=1".$add_link;
            global $QUERY_STRING;
            $QUERY_STRING = $link; 
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            if ($is_excel == 1) 
            {
                $tpl->assign('PREVNEXT',"");
            }
            else
            {
                $tpl->assign('PREVNEXT',$l);
            }
            $i=0;
            
  	    	$no = ($this->get_var('row') * 50) + 1;
        	while(!$rs->EOF)
        	{
        		$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
        		$rs_icd=$base->dbQuery($sql_icd);  
        		$txtcicd = '';
        		$txtnicd = '';
        		while (!$rs_icd->EOF)
        		{
        			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
        			$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
        			$txtnicd .= $rs_icd->fields['nama'].'<br>';
        			$rs_icd->moveNext();
        		}	
        		switch ($rs->fields['reg_status'])
        		{
        			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
        			case 'self' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'transfer' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
        			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
        			case 'inpatient' : $kepulangan=''.$base->getLang('Masuk Ra-nap').''; break;
        			case 'consul' : $kepulangan=''.$base->getLang('Konsul Ke Dokter Lain').''; break;
        			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;				
        		}	
        		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
        		//$umur = "(".$umur[0].")";	
						$umur = "(".$umur.")";	
        		$vhour = explode(' ', $rs->fields['reg_date']);		
        		$tpl->assignDynamic('row',array(
    			'VBG'     	=>(($no%2)==0)?'#FFFFFF':'#F5F5F5',
    			'VNO'		=> $no,
    			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
    			'VNAMA' 	=> $this->_get_patient_name($base,$rs->fields['pid']).$umur,
    			'VTGL_M'   	=> $dp->dbtstamp2string($rs->fields['reg_date']) . ' ' . $vhour[1],
                'VPOLI'		=> $rs->fields['name_formal'],
    			'VDOKTER'	=> ($rs->fields['doctor_id'] !='')?$this->_get_doctor_name($base,$rs->fields['doctor_id']):'-',
    			'VDIAG_A'	=> $rs->fields['referrer_notes'],
    			'VNDIAG'		=> $txtnicd,
    			'VPLG'		=> $kepulangan,
    			'VCDIAG' => $txtcicd,
        		));
        		$tpl->parseConcatDynamic('row');
        		$rs->movenext();
        		$no++;
        	}
        }
        $this->tpl = $tpl;
    } /*}}}*/
       
  function sub_rekap_rajal_old($base) /*{{{*/
  {
  	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{		
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_rajal.xls');
		$tpl=$base->_get_tpl('rekap_rajal_excel.html');
		
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl=$base->_get_tpl('rekap_rajal.html');
	}
    	
	$tpl->definedynamicBlock('row');
	$act = $this->get_var('cmd');
	$dp = new dateparse;
    
    /*$d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
	$start = $y."-".$m."-".$d;
	$end = $y2."-".$m2."-".$d2;*/
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
	
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=rekap_rajal&cmd=act&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';	
	
	$tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
		'REKAPITULASI_PASIEN_RAWAT_JALAN'	=>$base->getlang('Rekapitulasi Pasien Rawat Jalan'),
		's/d'=>$base->getlang('sampai'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'Nama_Pasien'=>$base->getlang('nama pasien'),
		'Diagnosa'=>$base->getlang('Diagnosa'),
		'Awal'=>$base->getLang('Awal'),
		'Akhir'=>$base->getLang('Akhir'),
		'PERIODA'=>$base->getLang('periode'),
		'No RM'=>$base->getLang('No.Rekam Medis'),
		'Nama Dokter Poliklinik'=>$base->getLang('Nama Dokter Poliklinik'),
		'Keterangan Pulang'=>$base->getLang('Keterangan Pulang'),
		'Poliklinik_yg_dituju'=>$base->getlang('Poliklinik yg dituju'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tutup'=>$base->getLang('Tutup'),
		'SAVE_TO_EXCEL'=>$save_to_excel,
			));
		
		
    /*$tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
	
    $tpl->Assign(array(
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
	));*/

	if($act == '')
	{
		$tpl->assign(array(
			'row' 		=> '<tr align="center" ><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
			'PREVNEXT'	=> '',
		));
		return $this->tpl = $tpl;
	}
	$sql = "SELECT 	a.* , b.name_formal
			FROM 	regpatient a, department b
			WHERE	a.current_dept_nr = b.did
					AND b.dept_type = '0'
					AND a.is_inpatient = 'f'
	 				AND date(reg_date) BETWEEN '".$start."' AND '".$end."'";
	//echo $sql;
	//$rs  = $base->dbQuery($sql);
      foreach($this->P as $k => $v)
      {
      	$add_link .= "&".$k."=".$v;
      }
	  
      $link = "&mod=rekap_rain&cmd=act".$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 

      $p = new TeraNavbar($base);
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      $rs = $p->Execute($sql,'50','50');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
      $i=0;
	
	if($rs->EOF)
	{
		$tpl->assign(array(
			'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
		));	
	}
	$no = ($this->get_var('row') * 50) + 1;
	while(!$rs->EOF)
	{
		//pencarian diagnosa pasien
		$sql_icd = "SELECT a.kode,a.nama FROM icd10 a,patient_icd b WHERE a.icdid=b.icdid AND b.regpid={$rs->fields['regpid']}";
		$rs_icd=$base->dbQuery($sql_icd);  
		$txtcicd = '';
		$txtnicd = '';
		while (!$rs_icd->EOF)
		{
			$txticd .= '<b>'.$rs_icd->fields['kode'].':</b> '. $rs_icd->fields['nama'] .'<br>';
			
			//Perubahan Permintaan MR (antio_7@yahoo.com)
			$txtcicd .= '<b>'.$rs_icd->fields['kode'].'</b> <br> ';
			$txtnicd .= $rs_icd->fields['nama'].'<br>';
			
			$rs_icd->moveNext();
		}	
//Keterangan Pulang
		switch ($rs->fields['reg_status'])
		{
			case 'normal' : $kepulangan=''.$base->getLang('Boleh Pulang').''; break;
			case 'self' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'transfer' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'dead' : $kepulangan=''.$base->getLang('Meninggal').''; break;
			case 'runaway' : $kepulangan=''.$base->getLang('Tidak Jelas').''; break;
			case 'inpatient' : $kepulangan=''.$base->getLang('Masuk Ra-nap').''; break;
			case 'consul' : $kepulangan=''.$base->getLang('Konsul Ke Dokter Lain').''; break;
			case '' : $kepulangan=''.$base->getLang('Masih Dirawat').''; break;				
		}	
		$umur = $this->get_age_by_regpid($base, $rs->fields['regpid']);
		//$umur = "(".$umur[0].")";
		$umur = "(".$umur.")";	
		$vhour = explode(' ', $rs->fields['reg_date']);		
		$tpl->assignDynamic('row',array(
			'VBG'     	=>(($no%2)==0)?'#FFFFFF':'#F5F5F5',
			'VNO'		=> $no,
			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNAMA' 	=> $this->_get_patient_name($base,$rs->fields['pid']).$umur,
			'VTGL_M'   	=> $dp->dbtstamp2string($rs->fields['reg_date']) . ' ' . $vhour[1],
            //'VTGL_K'   	=> $dp->dbtstamp2string($rs->fields['discharge_date']),
			'VPOLI'		=> $rs->fields['name_formal'],
			'VDOKTER'	=> ($rs->fields['doctor_id'] !='')?$this->_get_doctor_name($base,$rs->fields['doctor_id']):'-',
			'VDIAG_A'	=> $rs->fields['referrer_notes'],
			'VNDIAG'		=> $txtnicd,
			'VPLG'		=> $kepulangan,
			'VCDIAG' => $txtcicd,
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
		$no++;
	}	
	
	$this->tpl = $tpl;
  
  } /*}}}*/
  
  /*
  * fungsi untuk menampilkan rekap pasien perusahaan di radiologi
  */
   function sub_rekap_perusahaan($base)/*{{{*/
  { 
  	//$base->db->debug = true;
  	// SAVE TO EXCEL OK.....!
	$is_excel = $this->get_var('is_excel');
	$row = $this->get_var('row',1);
	$did = $this->get_var('did');
	$ifirm_id = $this->get_var('ifirm_id');
	$from = $this->get_var('from');
	if($from == '')
	{
		$def_did = 23;
	}
	
	$dp = new dateparse;
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_pasien_perusahaan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('rekap_perusahaan_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rekap_perusahaan.html');	
	}
	
	$per_date = $this->get_var('per_tgl');
	
	$tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    
    /*$d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
    */
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
	
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
		'START' => $start,
        'END' => $end,
    ));	
    
	$sql_com = "(SELECT '".$base->getlang('Periode Per Registrasi')."' AS name_formal,1 AS val)
			UNION
			(SELECT '".$base->getlang('Periode Per Payment')."' AS name_formal,2 AS val) order by val";
	$rs_com = $base->dbQuery($sql_com);
	$com_date = $rs_com->getMenu2('per_tgl',$per_date,false,false,0,'class="textbox"');
	
	$sql = "(SELECT 'ALL' AS name_formal,0 AS did ORDER BY name_formal)
			UNION
			(SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
            --dept_type = '0' AND
            is_del = FALSE AND is_inactive = FALSE ORDER BY name_short) order by name_formal,did";
	$rs_d = $base->dbQuery($sql);
	$cb_d = $rs_d->getMenu2('did',$did,false,false,0,'class="textbox"');
	
	$urutid = $this->get_var('urutid','a.reg_date');
	$sql = "		SELECT '".$base->getLang('Tanggal Masuk')."', ' a.reg_date' AS urutid
			UNION 	SELECT '".$base->getLang('Penjamin')."', 'b.ifirm_name' AS urutid";
	$rs_urut  = $base->dbQuery($sql);
	$cb_urut = $rs_urut->getMenu2('urutid',$urutid,false,false,0,'class="textbox"');

	$sql_penj = "select ifirm_name, ifirm_id from insurance_firm order by lower(ifirm_name)";
	$rs_penj  = $base->dbQuery($sql_penj);
	$cb_penj = $rs_penj->getMenu2('ifirm_id',$ifirm_id,true,false,0,'class="textbox"');
	
    $tpl->Assign(array(
		//'AKHIR'	=> $tgls2,
		//'START'	=> $dp->isodate2string($start),
		//'END'	=> $dp->isodate2string($end),
		'VDEPT'	=> $cb_d,
		'VURUT'	=> $cb_urut,
		'CBPENJ' => $cb_penj,
	));
	
    if($this->get_var('cmd')=="act")
    {
	  if(!empty($this->P))
	  {
	  	$arr = $this->P;
		$link = "&mod=rekap_perusahaan&cmd=act";
		$link_excel = "index.php?mod=rekap_perusahaan&cmd=act";
	  }
	  else
	  {
	  	$arr = $this->Q;	
		$link_excel = "index.php?1=1";
	  }
	  foreach($arr as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  
      $link .= $add_link;
	  $link_excel .= $add_link;
	  
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
	   
	  $save_to_excel = '  <input type="button" name="Button" value="'.$base->getLang('Save To Excel').'"  onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');" class="buttons">
						  ';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
	  if($did > 0)
	  	$addwhere = " AND c.did=".$did;
	if($ifirm_id)
	  	$addwhere .= " AND a.ifirm_id=".$ifirm_id;
	  
      /*$sql="SELECT * FROM regpatient a, insurance_firm b, department c, firm_type f
        WHERE a.ifirm_id=b.ifirm_id AND a.current_dept_nr=c.did AND  date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}'  and f.ftid=b.ftid

		".$addwhere."
		";*/
		
	if($per_date == 1)
	{
		$addsql = "AND  date(a.reg_date) BETWEEN '{$start}' AND '{$end}'";
	}
	else if($per_date ==2)
	{
		$addsql = "AND  date(h.pay_date) BETWEEN '{$start}' AND '{$end}'";
	}
	else
	{
		$addsql = "AND  date(a.reg_date) BETWEEN '{$start}' AND '{$end}'";
	}
	
	$sql="SELECT  
	  				a.pid, a.reg_date, a.discharge_date, c.name_formal,
                    (CASE WHEN a.pid IS NULL OR a.pid=0 THEN a.nama_bebas ELSE get_name(a.pid) END) AS name--add icep
					, b.ifirm_name, a.nopeg, a.nama_pegawai, a.bagian
					, a.hub_pegawai, a.subgroup, a.firm_member, f.type_name
					, (case when a.ins_pay_type=1 then 
						(select sum(x.amount) from bill_patient_payment x, bill_patient y 
						 where x.bpid=y.bpid and y.regpid=a.regpid and x.pay_type=3)
						else 
						(select sum(x.total_discount) from bill_patient x where x.regpid=a.regpid)
					   end) as total_asuransi
					, (select count(x.bpid) from bill_patient x where x.regpid=a.regpid) as ada_bpid 
	  		FROM regpatient a              
            LEFT JOIN bill_patient g on (a.regpid=g.regpid)
            LEFT JOIN bill_patient_payment h ON g.bpid = h.bpid,
               insurance_firm b, department c, firm_type f

        	WHERE a.ifirm_id=b.ifirm_id AND a.current_dept_nr=c.did
					$addsql
					AND f.ftid=b.ftid
					".$addwhere;
		if($urutid!='')
	  	$sql .= " ORDER BY ".$urutid;
		#echo $sql;
      $p = new TeraNavbar($base,'baris');
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	  $maxnum = 50;
	  if ($is_excel == 1) 
	  {
      	$rs = $base->dbquery($sql);
      }
	  else
	  {
	  	$rs = $p->Execute($sql,$maxnum,$maxnum);
	  }
	  $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
	  
      $i=@intval($this->get_var('baris') * $maxnum);
      if($rs->EOF)
      {
        $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
			'VJENIS'  => '-',
		'VTOTASURANSI' => '-',
			'VKET' => '-',
            ));
      }

	$total_perhalaman = 0;
        while(!$rs->EOF)
        {
        $i++;
		//echo $i;
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name'],//$this->_get_patient_name($base,$rs->fields['pid']),
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']),
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']),
            'VUNIT'   => $rs->fields['name_formal'],
            'VJAMIN'   =>  $rs->fields['ifirm_name'],
            'VPOLIS'   => $rs->fields['nopeg'],
            'VPEG'    => $rs->fields['nama_pegawai'],
            'VBAG'  => $rs->fields['bagian'],
            'VHUB' => $rs->fields['hub_pegawai'],
            'VGRP'  => $rs->fields['subgroup'],
            'VUSAHA'=> ($rs->fields['firm_member']=='')?'':$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='".$rs->fields['firm_member']."'"),
			'VJENIS'  => $rs->fields['type_name'],
		'VTOTASURANSI' => $is_excel == 1 ? $rs->fields['total_asuransi'] : $this->format_money2($base, $rs->fields['total_asuransi']),
			'VKET' => $rs->fields['total_asuransi'] > 0 ? 'Billed' : 'Unbilled',
            ));
	$total_perhalaman+=$rs->fields['total_asuransi'];
      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
        } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
			'VJENIS'  => '-',
		'VTOTASURANSI' => '-',
			'VKET' => '-',
            ));
		
		$save_to_excel = '  <input type="button" name="Button" value="'.$base->getLang('Save To Excel').'"  onClick="window.location.replace(\'index.php?mod=rekap_perusahaan&cmd=act&is_excel=1\');" class="buttons">
						  ';
	  
		$tpl->assign(array(
				'SAVE_TO_EXCEL'	=> $save_to_excel,
		));
		
		
		
    }
	
	
		$tpl->assign(array(
			'No'=>$base->getlang('No'),
			'No.RM'=>$base->getlang('No.RM'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Tanggal_Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal_Keluar'=>$base->getlang('Tanggal Keluar'),
			'UNIT'=>$base->getlang('UNIT'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Perusahaan'=>$base->getlang('Perusahaan'),
			'No_Pegawai/No.Polis'=>$base->getlang('No Pegawai/No.Polis'),
			'Nama_Pegawai'=>$base->getlang('Nama Pegawai'),
			'Bagian'=>$base->getlang('Bagian'),
			'Group'=>$base->getlang('Group'),
			'Hubungan'=>$base->getlang('Hubungan'),
			'Periode'=>$com_date,
			'Departemen'=>$base->getlang('Departemen'),
			'Urut_Berdasarkan'=>$base->getlang('Urut Berdasarkan'),
			'REKAPITULASI_PASIEN_PERUSAHAAN'=>$base->getlang('Rekapitulasi Pasien Perusahaan'),
			'Tampil'=>$base->getlang('Tampil'),
			's/d'	=> $base->getlang('s/d'),
			'Jenis'	=>'Jenis_Asuransi',
			'Total Asuransi' => $base->getlang('Total Asuransi'),
			'Ket.' => $base->getlang('Ket.'),
			'vtotal_perhalaman' => $is_excel == 1 ? round($total_perhalaman,2) : $this->format_money2($base, $total_perhalaman)
			));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
	// function edit 12-07-2011 by icep
  // last edit 14-07-2011 by icep
  function sub_poli_wilayah($base)/*{{{*/
	{
		$base->db->debug = true;
		$tipe = $this->get_var('tipe');
		if($tipe == 'month') {
				$this->sub_poli_wilayah_bulan($base);
				return;
		}
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        
        if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_poli_wilayah_row'.$row.'.xls');
			$tpl = $base->_get_tpl('report_poli_wilayah_excel2.html');
            
		}
		else
			$tpl = $base->_get_tpl('report_poli_wilayah_bulan2.html');
	
	    $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		$tpl->defineDynamicBlock(array('row','day1','day3'));
        //$tpl2->defineDynamicBlock('day2');
        //--- coding icep ---//
        $m=$this->get_var('m1',date('m'));
        //var_dump($m);		
		$y=$this->get_var('y1',date('Y'));
        $tpl->Assign('m',$m);
 	    $tpl->Assign('y',$y);
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
	
		$thn = $this->get_var('y1',date('Y'));
        $bln2 = $this->get_var('m1',date('M'));
		
		//print $thn . '<bR>';
        
        //--- FORM DATE ---//
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));	
		$dp = new dateparse;
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
              $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
              $tpl->Assign(array(
				"M$z" => $tanggil[$z]['m'],
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		//--- END FORM DATE ---//
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=report_wilayah";
			//$link_excel = "print2.php?mod=report_wilayah";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			//$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			//$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	//$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	  
	  	$tpl->assign(array(
	  		'VY1'	=> $thn,
			//'VM1'	=> $bln2,
		));
        /*
		//--- TANGGAL ---//
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
        for($i=1;$i<=$day;$i++){			
                $tpl->assignDynamic('day1', array(
    				'vdays'=> $i,						
     			));	
                $tpl->parseConcatDynamic('day1');
        		//$tg = $y."-".$m."-".$i;
		}
        */        
        //--- SQL QUERY 12=07-2011 ---//
        $j = 1;
        $tg = $y."-".$m."-".$j;
        /*
        $sql2 = "SELECT COUNT(a.regpid) AS jml,date_part('day',A.reg_date) AS hari, COALESCE(C.kecamatan,'') AS kecamatan
                            FROM regpatient A,person C
                            WHERE A.pid=C.pid AND A.current_dept_nr IN (SELECT d.did FROM department d WHERE d.dept_type='0')
                            AND DATE_TRUNC('month',A.reg_date) = '$tg'
                            GROUP BY
                            COALESCE(C.kecamatan,''), date_part('day',A.reg_date)
                            ORDER BY COALESCE(C.kecamatan,'')";
        */
        $sql ="SELECT date_part('day',a.reg_date) as hari, COUNT(a.regpid) as jml, 
                                (CASE WHEN substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Bekasi'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Bogor'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Kota Tangerang'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Depok'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Pulau Seribu'
                                   THEN
                                        'Bodetabek'
                                   ELSE
                                        substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) 
                                   END) AS kecamatan
                                FROM (SELECT a.* FROM regpatient a, department b 
                                     WHERE a.current_dept_nr = b.did AND b.dept_type = '0' 
                                           AND a.is_inpatient = 'f') a
                                     JOIN person b ON a.pid = b.pid
                                WHERE TO_CHAR(date(a.reg_date), 'MM YYYY') = to_char(date('$tg'), 'MM YYYY')
                                GROUP BY 
                                    (CASE WHEN substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Bekasi'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Bogor'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Kota Tangerang'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Depok'
                                         OR substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) = ' Pulau Seribu'
                                   THEN
                                        'Bodetabek'
                                   ELSE
                                        substring(COALESCE(b.kelurahan, 'Tidak Terdefinisi'),strpos(COALESCE(b.kelurahan, ''), '-') + 1) 
                                   END),
                                    date_part('day',a.reg_date)
                                ORDER BY 
                                    --hari, substring(COALESCE(b.kelurahan,''),strpos(COALESCE(b.kelurahan,''), '-')+1),
                                    kecamatan asc";
		//print("<pre>".$sql."</pre>");
        $jum_total=0;
		$rs=$base->dbquery($sql);
        $arr = array();
        if($rs->EOF) {
            $tpl->assignDynamic('row',array('TR'=>''));
            $tpl->parseConcatDynamic('row');
            }
		while(!$rs->EOF) {
            $arr[$rs->fields['kecamatan']][$rs->fields['hari']] = $rs->fields['jml'];
            $rs->MoveNext();					
			}

        //--- TANGGAL ---//
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
        for($i=1;$i<=$day;$i++){			
                $tpl->assignDynamic('day1', array(
    				'vdays'=> $i,						
     			));	
                $tpl->parseConcatDynamic('day1');
        		//$tg = $y."-".$m."-".$i;
		}
        //--- ISI ---// 
        $jml_kecamatan = count($arr); //menghitung jumlah kecamatan yg di tampilkan
        //$no = 0;
        $jml_hari_total = 0;
        foreach ($arr as $k=>$v)
        {  
              $no++;
              $jml_hari = 0;
              $tr = "<tr><td>$no</td><td>{$k}</td>";
              for ($i=1; $i <= $day; $i++)
              {
                    //$tr .= "<td>{$v[$i]}</td>";
                    if (!$v[$i]) {
                        $tr .= "<td>0</td>";
                    }else {
                        $tr .= "<td>{$v[$i]}</td>";
                    }
                    $jml_hari += $v[$i];
                    //$jml_hari_total += $v[$i];
                    $total_hari[$i] += $v[$i] ;
              }
              $tr .= "<td align='right' bgcolor='#FFCCFF'>$jml_hari</td></tr>";
              $jml_hari_total += $jml_hari;
              $tpl->assignDynamic('row',array('TR'=>$tr));
              $tpl->parseConcatDynamic('row');
        }
        $jml_all_total += $jml_hari_total;

		for($i=1;$i<=$day;$i++){			
                $tpl->assignDynamic('day3', array(
    				'vjml'=> $total_hari[$i],						
     			));	
                $tpl->parseConcatDynamic('day3');
		} 
                
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'area'=>$base->getLang('area'),
			'no.'=>$base->getLang('no.'),
			'REKAPITULASI_JUMLAH_KUNJUNGAN_POLIKLINIK_PER_WILAYAH'=>$base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getLang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Periode'=>$base->getLang('Periode'),
			'Tampil'=>$base->getLang('Tampil'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Tutup'=>$base->getLang('Tutup'),
            //'day'=>$base->getLang('Tanggal'),
			'Total'=>$base->getLang('Total'),
			//'vltot'=>($jum_all_total>0?$jum_all_total:''),
            'vltot'=>($jml_all_total>0?$jml_all_total:''),
            //'vjml'=>$jml_hari,
			'DATE' => $base->getlang('PERIODE') . ' : ' . $thn,
            'VPERIODE' => $base->getlang('PERIODE') . ' : ' . $thn . ' - ' .$bln2,
			//'Y1' => dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			//'M1' => dateparse::get_combo_option_month_long($m),
			));
            
   $add_link='?';
      foreach($this->P as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
      foreach($this->Q as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  $save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$add_link.'&is_excel=1\');">
						 ';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
		
		$this->tpl=$tpl;
	
	}/*}}}*/

	function sub_poli_wilayah_OLDDD($base)/*{{{*/
	{
		//$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
        if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_poli_wilayah_row'.$row.'.xls');
			$tpl = $base->_get_tpl('report_poli_wilayah_excel.html');
		}
		else
			$tpl = $base->_get_tpl('report_poli_wilayah.html');
	
	    $btnSubmit	= $this->get_var('Submit','');	
	    if($btnSubmit == ''){
		  $tpl->assign('DTABEL', 'none');
		}else{
		  $tpl->assign('DTABEL', '');
		}
        
		$tpl->defineDynamicBlock('row');
		
		// ----------- BEGIN DATE JUMAT SORE------------- //
		
		
		$thn = $this->get_var('y1',date('Y'));
		
		//print $thn . '<bR>';
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		
		
		$dp = new dateparse;
		
		
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
		// ---------- END DATE -------------- //
		
		
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link = "&mod=report_wilayah";
			//$link_excel = "print2.php?mod=report_wilayah";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			//$link_excel = "print2.php?1=1";
	  	}
	  	foreach($arr as $k => $v)
	  	{
			//$add_link .= "&".$k."=".$v;
	  	}
	  
      	$link .= $add_link;
	  	//$link_excel .= $add_link;
	  
	  	global $QUERY_STRING;
	  	$QUERY_STRING = $link; 
	   
	  	//$save_to_excel = '  
							
						 //';
	  
	  	$tpl->assign(array(
	  		'VY1'	=> $thn,
	  			));
		
		// --------- BEGIN QUERY ------------ //
		
			$no=0;
			$a=0;
			$all_jan=0;
			$all_feb=0;
			$all_mar=0;
			$all_apr=0;
			$all_mei=0;
			$all_jun=0;
			$all_jul=0;
			$all_aug=0;
			$all_sep=0;
			$all_okt=0;
			$all_nov=0;
			$all_des=0;
			
			while($a<10)
			{
				$no+=1;
			
				if($a==0)
        {
					$ket='Jakarta Pusat';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2)='Jakarta Pusat'";
        }
				if($a==1)
        {
					$ket='Jakarta Utara';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2)='Jakarta Utara'";
          
        }	
				if($a==2)
        {
					$ket='Jakarta Barat';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2)='Jakarta Barat'";
        }
				if($a==3)
        {
					$ket='Jakarta Selatan';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2)='Jakarta Selatan'";
        }	
				if($a==4)
        {
					$ket='Jakarta Timur';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2) = 'Jakarta Timur'";
        }
        if($a==5)
        {
					$ket='Pulau Seribu';
          $addsql="AND SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2) = 'Pulau Seribu'";
        }      
				if($a==6)
        {
					$ket='Bodetabek';
          $addsql="AND (SELECT SUBSTR(C.kecamatan, strpos(C.kecamatan, '-')+2)) IN ('Bogor', 'Depok', 'Kota Tangerang', 'Bekasi')";
        }	
				if($a==7)
        {
					$ket='Dalam Negeri ';
          $addsql="AND C.kecamatan = 'Dalam Negeri'";
        }
        if($a==8)
        {
					$ket='Luar Negeri';
          $addsql="AND C.kecamatan = 'Luar Negeri'";
        }	
        if($a==9)
        {
          $ket='Tidak Terdefinisi';
          $addsql=" AND COALESCE(C.kecamatan,'') = '' ";
        }
        $sql = "SELECT A.regpid,TO_CHAR(A.reg_date,'mm') AS bulan
                        FROM regpatient A,person C
                        WHERE A.pid=C.pid AND A.current_dept_nr IN (SELECT d.did FROM department d WHERE d.dept_type='0')
                        {$addsql} AND TO_CHAR(A.reg_date,'YYYY') ='$thn'";
        /*
				$sql="SELECT A.regpid,TO_CHAR(A.reg_date,'mm') AS bulan 
              FROM regpatient A 
              INNER JOIN department B ON A.current_dept_nr=B.did 
              INNER JOIN person C ON  A.pid =C.pid 
              WHERE B.dept_type='0' {$addsql} 
              AND TO_CHAR(A.reg_date,'YYYY') ='$thn'";
              */
			//echo $sql."<br>";	
				$jum_jan=0;
				$jum_feb=0;
				$jum_mar=0;
				$jum_apr=0;
				$jum_mei=0;
				$jum_jun=0;
				$jum_jul=0;
				$jum_aug=0;
				$jum_sep=0;
				$jum_okt=0;
				$jum_nov=0;
				$jum_des=0;
				$jum_total=0;
				
				$rs=$base->dbquery($sql);
				while(!$rs->EOF)
				{
					$bulan=$rs->fields['bulan'];
					
					switch($bulan)
					{
						case '01': $jum_jan+=1;
								   $all_jan+=1;
								   break;
						case '02': $jum_feb+=1;
								   $all_feb+=1;
								   break;
						case '03': $jum_mar+=1;
								   $all_mar+=1;
								   break;
						case '04': $jum_apr+=1;
								   $all_apr+=1;
								   break;
						case '05': $jum_mei+=1;
								   $all_mei+=1;
								   break;
						case '06': $jum_jun+=1;
								   $all_jun+=1;
								   break;
						case '07': $jum_jul+=1;
								   $all_jul+=1;
								   break;
						case '08': $jum_aug+=1;
								   $all_aug+=1;
								   break;
						case '09': $jum_sep+=1;
								   $all_sep+=1;
								   break;
						case '10': $jum_okt+=1;
								   $all_okt+=1;
								   break;
						case '11': $jum_nov+=1;
								   $all_nov+=1;
								   break;
						case '12': $jum_des+=1;
								   $all_des+=1;
								   break;
											
					}
					
					$jum_total=$jum_jan+$jum_feb+$jum_mar+$jum_apr+$jum_mei+$jum_jun+$jum_jul+$jum_aug+$jum_sep+$jum_okt+$jum_nov+$jum_des;
					
					$rs->MoveNext();
					
				}
				
				$tpl->assignDynamic('row',array(
            			'vn'=>$no,
						'varea'=>$base->getLang($ket),
						'v1'=>($jum_jan>0?$jum_jan:''),
						'v2'=>($jum_feb>0?$jum_feb:''),
						'v3'=>($jum_mar>0?$jum_mar:''),
						'v4'=>($jum_apr>0?$jum_apr:''),
						'v5'=>($jum_mei>0?$jum_mei:''),
						'v6'=>($jum_jun>0?$jum_jun:''),
						'v7'=>($jum_jul>0?$jum_jul:''),
						'v8'=>($jum_aug>0?$jum_aug:''),
						'v9'=>($jum_sep>0?$jum_sep:''),
						'v10'=>($jum_okt>0?$jum_okt:''),
						'v11'=>($jum_nov>0?$jum_nov:''),
						'v12'=>($jum_des>0?$jum_des:''),
						'vtot'=>($jum_total>0?$jum_total:''),
						
						));
      				
					
					$tpl->parseConcatDynamic('row');
				$jum_all_total+=$jum_total;			
				$a+=1;
				
			}
		
		// --------- END QUERY ------------ //
		
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'jan'=>$base->getLang('Jan'),
			'feb'=>$base->getLang('feb'),
			'mar'=>$base->getLang('mar'),
			'apr'=>$base->getLang('apr'),
			'mei'=>$base->getLang('mei'),
			'jun'=>$base->getLang('jun'),
			'jul'=>$base->getLang('Jul'),
			'agust'=>$base->getLang('agust'),
			'sept'=>$base->getLang('sept'),
			'okt'=>$base->getLang('okt'),
			'nov'=>$base->getLang('Nov'),
			'des'=>$base->getLang('Des'),
			'area'=>$base->getLang('area'),
			'no.'=>$base->getLang('no.'),
			'REKAPITULASI_JUMLAH_KUNJUNGAN_POLIKLINIK_PER_WILAYAH'=>$base->getLang('Rekapitulasi Jumlah Kunjungan Poliklinik Per Wilayah'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getLang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'Periode'=>$base->getLang('Periode'),
			'Tampil'=>$base->getLang('Tampil'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'al1'=>($all_jan>0?$all_jan:''),
			'al2'=>($all_feb>0?$all_feb:''),
			'al3'=>($all_mar>0?$all_mar:''),
			'al4'=>($all_apr>0?$all_apr:''),
			'al5'=>($all_mei>0?$all_mei:''),
			'al6'=>($all_jun>0?$all_jun:''),
			'al7'=>($all_jul>0?$all_jul:''),
			'al8'=>($all_aug>0?$all_aug:''),
			'al9'=>($all_sep>0?$all_sep:''),
			'al10'=>($all_okt>0?$all_okt:''),
			'al11'=>($all_nov>0?$all_nov:''),
			'al12'=>($all_des>0?$all_des:''),
			'Tutup'=>$base->getLang('Tutup'),
			'Total'=>$base->getLang('Total'),
			'vltot'=>($jum_all_total>0?$jum_all_total:''),
			'DATE' => $base->getlang('PERIODE') . ' : ' . $thn,
			));
		
		
		$this->tpl=$tpl;
	
	}/*}}}*/  
    
  //====Lap poli dokter
	function sub_poli_dok($base)/*{{{*/
	{
		// Senin 3 September 2007
		$is_excel = $this->get_var('is_excel');
		$dp = new dateparse;
		$var_be=$this->get_var('var_be',0);
		$is_malam=$this->get_var('is_malam');
		$tipe_pasien=$this->get_var('tipe_pasien');
		
		
		if($is_malam=='t') {
			$s_pagi = '';
			$s_sore = 'selected';
		} 
		if($is_malam=='f') {
			$s_pagi = 'selected';
			$s_sore = '';
		}
		
		if($tipe_pasien=='l') {
			$s_baru = '';
			$s_lama = 'selected';
		} 
		if($tipe_pasien=='b') {
			$s_baru = 'selected';
			$s_lama = '';
		}
				
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_data_kunjungan_poliklinik_-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('lap_poli_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
		
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('lap_poli.html');
		
			
		$tpl->defineDynamicBlock('row');
		$dt = $this->fill_date_options($base,$tpl);
		
		
		$tpl->assign(array(
			'DATE' => $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
			'SID'	 => MYSID,
		));

		
		// ===================== BEGIN CONVERT TO EXCEL ========================= //
		
			if(!empty($this->P))
	  		{
				$arr = $this->P;
				$link = "&mod=report_poli";
				$link_excel = "print2.php?mod=report_poli";
			}
			else
			{
				$arr = $this->Q;	
				$link_excel = "print2.php?1=1";
			}
			foreach($arr as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			  
      $link .= $add_link;
	  $link_excel .= $add_link;
	  
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
	   
	  $save_to_excel = ' 
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						  ';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
		
		
		


		// ===================== END CONVEERT TO EXCEL ======================= //

		$sql = "SELECT a.name_formal,c.pid,a.did 
						, (select sum(e.amount + e.discount)
						  from regpatient d, bill_patient_row e
						  where a.did=d.current_dept_nr AND d.regpid=e.regpid
								AND date(d.reg_date) >= '".$dt['start']."'
								AND date(d.reg_date) <= '".$dt['end']."'
								AND d.doctor_id=c.pid
								AND e.description <> 'Registrasi') as amount
				FROM department a,doctor_dept b,list_dokter c
				WHERE a.did=b.did and c.empid=b.empid AND a.is_sub_dept='t'   AND a.dept_type='0'  AND  c.is_discharged='f' ORDER BY LOWER(a.name_formal),LOWER(c.nama)";
		$rs = $base->dbquery($sql);
		#$base->db->debug = true;
		$i=0;$poli='';$jco = '';$vjco = $vamount = 0;
		while (!$rs->EOF)
		{ 
			if($tipe_pasien!='') 
			{			
				/*
				$sql1="SELECT * FROM (
							SELECT COUNT(regpid) as cregpid FROM regpatient WHERE is_inpatient='f' AND is_icu ='f' 
								AND current_dept_nr='{$rs->fields['did']}' AND doctor_id='{$rs->fields['pid']}'
								AND date(reg_date) >= '{$dt['start']}' AND date(reg_date) <= '{$dt['end']}' 
						";
				if($is_malam!='') $sql1 .= " AND is_malam='".$is_malam."'";
				$sql1 .= " ) x";
				if($tipe_pasien=='b') $sql1 .= " WHERE cregpid < 2";
				else $sql1 .= " WHERE cregpid > 1";
				*/
				$sql1 = "
						SELECT COUNT(*) FROM (
								SELECT COUNT(regpid) as cregpid, pid, is_malam
								FROM regpatient 
								WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr='{$rs->fields['did']}' 
									  AND doctor_id='{$rs->fields['pid']}' AND date(reg_date) >= '{$dt['start']}' 
									  AND date(reg_date) <= '{$dt['end']}' 
								GROUP BY pid, is_malam 
								) x
								WHERE 1=1 
						";
				if($is_malam!='') $sql1 .= " AND is_malam='".$is_malam."' ";
				if($tipe_pasien=='b') $sql1 .= " AND cregpid < 2";
				else $sql1 .= " AND cregpid > 1";				
				#if($rs->fields['pid']==-276) echo 'echo : ' . $sql1;
				
				// ========== BEGIN CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			
				$sql_jml="
							SELECT COUNT(*) FROM (
								SELECT COUNT(regpid) as cregpid, pid, is_malam
								FROM regpatient 
								WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr='{$rs->fields['did']}' 
									  AND date(reg_date) >= '{$dt['start']}' 
									  AND date(reg_date) <= '{$dt['end']}' 
								GROUP BY pid, is_malam 
							) x
							WHERE 1=1
						";
				if($is_malam!='') $sql_jml .= " AND is_malam='".$is_malam."' ";
				if($tipe_pasien=='b') $sql_jml .= " AND cregpid < 2";
				else $sql_jml .= " AND cregpid > 1";
				$rc_jml=$base->dbGetOne($sql_jml);			
			
				// ========== END CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			}
			else
			{
				$sql1="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f' 
							AND current_dept_nr='{$rs->fields['did']}' AND doctor_id='{$rs->fields['pid']}'
							AND date(reg_date) >= '{$dt['start']}' AND date(reg_date) <= '{$dt['end']}' 
						";
				if($is_malam!='') $sql1 .= " AND is_malam='".$is_malam."'";				
				
				// ========== BEGIN CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			
				$sql_jml="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f'	
					  AND current_dept_nr='{$rs->fields['did']}' AND date(reg_date) >= '{$dt['start']}' 
					  AND date(reg_date) <= '{$dt['end']}'";
				if($is_malam!='') $sql_jml .= " AND is_malam='".$is_malam."'";			
				$rc_jml=$base->dbGetOne($sql_jml);			
			
				// ========== END CEK SELURUH JUMLAH PASIEN PADA SETIAP DOKTER ========= //
			}
			$jum=($base->dbGetOne($sql1)=='')?0:$base->dbGetOne($sql1);      					
			$sq3 = "SELECT COUNT(pid) 
							FROM	department a,doctor_dept b,emp c
							WHERE a.did=b.did and c.empid=b.empid AND a.is_sub_dept='t' 
										AND c.is_discharged='f' AND a.did=".$rs->fields['did'];
			$j3 = $base->dbGetOne($sq3);
			
			if($rc_jml!=0)
				$vp=round((($jum/$rc_jml) * 100),1);
			else
				$vp=0;
			
			
			//$vp = round((($jum/$j3) * 100),2);
			
			if($poli!=$rs->fields['name_formal'])
			{	$vjco = 0;
				$nm_poli=$rs->fields['name_formal'];
				$i++;
			}else{
				$nm_poli='';	$vjco += $jum;
			}
			//$nm_poli=($poli!=$rs->fields['name_formal'])?$rs->fields['name_formal']:'';
			//$i=($poli!=$rs->fields['name_formal'])?$i++:$i;
			$poli=$rs->fields['name_formal'];
			
			$href="<a href=\"?mod=report_poli_detail&start=".$dt['start']."&end=".$dt['end']."&dok=".$rs->fields['pid']."&poli=".$rs->fields['did']."&is_malam=".$is_malam."&tipe_pasien=".$tipe_pasien."&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'poli_detail','900','650','yes');return false;\">[ Detail ]</a>";

      //$a = (($jco==$rs->fields['name_formal'])||($jco == ''))?'none':''; 
      if(($jco==$rs->fields['name_formal'])||($jco == '')) {
        $a = 'none';		
      } else {
        $a = '';
      }

      		#echo $jum."<br>";
	  		
			$tpl->assignDynamic('row',array(
          			'VDIS'    		=> $a,
					'VBG'			=> ($i%2==0)?"white":"",
					'VPOLI'			=> $nm_poli,
					'VDOK'			=> $this->_get_doctor_name($base,$rs->fields['pid']),
					'VJML'			=> $jum,
					'VDE'			=> ($jum!=0)?$href:"<FONT COLOR='#CCCCCC'>[ Detail ]</FONT>",
					'VP'			=> $vp,
          			'VJ'      		=> $vjco,
		  			'VJP'			=> $this->format_money($base,$vamount),
			));
      
/*			if($jco<>$rs->fields['name_formal']) {
				$vjco = 0;      
				$vamount = 0;
			} else {
				$vjco += $jum;
				$vamount += $rs->fields['amount'];		
			}
*/			
			$jco = $rs->fields['name_formal'];    
      
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		
		 
		
		
		$tpl->assign(array(
			'REKAPITULASI_DATA_KUNJUNGAN_POLIKILNIK_PER_DOKTER'	=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
			'PERIODA'=>$base->getlang('PERIODE'),
			'Tampil'=>$base->getlang('Tampil'),
			'Tutup'=>$base->getlang('Tutup'),
			'Jumlah'=>$base->getlang('Jumlah'),
			'Jumlah Pendapatan'=>$base->getlang('Jumlah Pendapatan'),
			'Poliklinik'	=>	$base->getLang('Poliklinik'),
			'Dokter'	=>	$base->getLang('Dokter'),
			'Jumlah_Pasien'	=>	$base->getLang('Jumlah Pasien'),
			'Persentase'	=>	$base->getLang('Persentase'),
			'Pagi'			=>	$base->getLang('Pagi'),
			'Sore'			=>	$base->getLang('Sore'),
			'Baru'			=>	$base->getLang('Pasien Baru'),
			'Lama'			=>	$base->getLang('Pasien Lama'),
			'S_Pagi'			=>	$s_pagi,
			'S_Sore'			=>	$s_sore,
			'S_Baru'			=>	$s_baru,
			'S_Lama'			=>	$s_lama,
				));
		
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_poli_dok_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lap_poli_detail.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		/*
		echo '<pre>';
		print_r($this->Q);
		echo '</pre>';
		*/
		$start  = $this->get_var('start');
		$end	= $this->get_var('end');
		$dok	= $this->get_var('dok');
		$did	= $this->get_var('poli');
		$is_malam = $this->get_var('is_malam');
		$tipe_pasien = $this->get_var('tipe_pasien');

		$tpl->assign(array(
			'DATE' => $dp->isodate2string($start).' - '.$dp->isodate2string($end),
			'VDOK' => $this->_get_doctor_name($base,$dok),
			'VDEP' => $this->_get_dept_name($base,$did)
		));

		if($tipe_pasien=='') {
			if($is_malam!='') $sqladd = " AND a.is_malam='".$is_malam."' ";
			$sql="SELECT a.pid,a.regpid,a.reg_date,b.sex,b.name_real,b.name_marga,b.addr_str
						, (select sum(c.amount
						  + c.discount) from bill_patient_row c
						  where a.regpid=c.regpid AND c.description <> 'Registrasi') as amount 
						FROM regpatient a,person b 
						WHERE a.pid=b.pid AND a.is_inpatient='f' AND a.is_icu ='f' 
							AND a.current_dept_nr='{$did}' AND a.doctor_id='{$dok}'
							AND date(a.reg_date) BETWEEN date('$start') AND date('$end')  
							{$sqladd}
						ORDER BY a.regpid	
						";
		} else {
			$sqladd = "";
			if($is_malam!='') $sqladd .= " AND x.is_malam='".$is_malam."' ";
			if($tipe_pasien=='b') $sqladd .= " AND x.cregpid < 2";
			else $sqladd .= " AND x.cregpid > 1";
			#echo $is_malam . ' = ' . $tipe_pasien . ' = ' . $sqladd . '<br>';
			$sql = "
					SELECT a.pid,a.regpid,a.reg_date,b.sex,b.name_real,b.name_marga,b.addr_str
										, (select sum(c.amount
										  + c.discount) from bill_patient_row c
										  where a.regpid=c.regpid AND c.description <> 'Registrasi') as amount
					FROM regpatient a, person b
					WHERE b.pid=a.pid AND a.current_dept_nr='{$did}'
						  AND a.doctor_id='{$dok}' AND a.is_inpatient='f'
						  AND a.is_icu ='f'
						  AND date(a.reg_date) BETWEEN date('$start') AND date('$end')  
						  AND a.pid IN (
							  SELECT x.pid FROM (
									 SELECT COUNT(c.regpid) as cregpid, c.pid, c.is_malam
									 FROM regpatient c
									 WHERE c.is_inpatient='f' AND c.is_icu ='f'
										   AND c.current_dept_nr='{$did}'
										   AND c.doctor_id='$dok'
										   AND date(c.reg_date) >= '{$start}'
										   AND date(c.reg_date) <= '{$end}'
									 GROUP BY c.pid, c.is_malam
							  ) x
							  WHERE 1=1 
							  		".$sqladd."
										  )
					";
			#echo $sqladd;
		}
		//$rs = $base->dbquery($sql);
#echo $sql;

		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);


		$tot = 0; // YUNIAR
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="3" align="center"><em>Tidak ada data</em></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tot += $rs->fields['amount'];
			$tpl->assignDynamic('row', array(
					'PID'		=> $rs->fields['pid'],
					'VNORM'		 => $this->get_medical_record_id($rs->fields['pid']),
					'VNOREG'   => $this->get_admit_id($rs->fields['regpid']),
					'VTGLREG'  => $dp->dbtstamp2string($rs->fields['reg_date']),
					'VSEX'     => $this->get_sex_image($rs->fields['sex']),
					'NAMA'     => ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'ALAMAT'   => $rs->fields['addr_str'],
					'VHARGA'	=> $this->format_money($base,$rs->fields['amount']),
					));        
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign('VTOT', $this->format_money($base,$tot));



		$tpl->assign(array(
			'Daftar Pasien'=>$base->getlang('Daftar Pasien'),
			'Department'=>$base->getlang('Department'),
			'Dokter'=>$base->getlang('Dokter'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'No. RM'=>$base->getlang('No. RM'),
			'No. REG'=>$base->getlang('No. REG'),
			'Tgl.Kunjungan'=>$base->getlang('Tgl.Kunjungan'),
			'Nama'=>$base->getlang('Nama'),
			'Alamat'=>$base->getlang('Alamat'),
			'Pendapatan'=>$base->getlang('Pendapatan'),
			'Total'=>$base->getlang('Total'),
			));

		$this->tpl = $tpl;
	}/*}}}*/

  function sub_igd($base) /*{{{*/
  {
  	//last modifikasi icep 03042013
	$is_excel = $this->get_var('is_excel');
	/*
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_igd.xls');
		$tpl = $base->_get_tpl('lap_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('lap_igd.html');
	}*/
	// by icep
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_igd.xls');
		$tpl = $base->_get_tpl('lap_igd_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}elseif($is_excel==2){//modif icep
	   $tpl = $base->_get_tpl('lap_igd_print.html');
	}
	else
	{
		$tpl = $base->_get_tpl('lap_igd.html');
	}
  	
	$tpl->defineDynamicBlock('row');
	/*if(empty($this->P))
	{
		$d = $d2 = date('d');	
		$m = $m2 = date('m');
		$y = $y2 = date('Y');
	}
	else
	{
		$d = $this->P['d'];		$d2 = $this->P['d2'];
		$m = $this->P['m'];		$m2 = $this->P['m2'];
		$y = $this->P['y'];		$y2 = $this->P['y2'];
	}
	$start = $y."-".$m."-".$d;
	$end = $y2."-".$m2."-".$d2;*/
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
    'tgl1' => $start,
    'tgl2' => $end,
    ));
	$sql = "SELECT a.name_formal,c.pid,a.did 
			FROM department a,doctor_dept b,emp c, person d
			WHERE a.did=b.did and c.empid=b.empid AND d.pid=c.pid AND d.is_doctor='t' AND c.is_discharged='f' AND b.did=18
			ORDER BY a.did,c.pid";//did=18 adalah igd
	$rs  = $base->dbQuery($sql);
	if($rs->EOF)
	{
		$tpl->assign('row' , '<tr><td colspan="3" align="center"><em>'.$base->getLang('Tidak ada data').'</em></td></tr>');
	}
    $VTJML_CANCEL = $VJTML = 0;
	while(!$rs->EOF)
	{
		$sql1="SELECT COUNT(regpid) FROM regpatient WHERE is_inpatient='f' AND is_icu ='f' 
					AND current_dept_nr='{$rs->fields['did']}' AND doctor_id='{$rs->fields['pid']}'
					AND date(reg_date) >= '{$start}' AND date(reg_date) <= '{$end}'";
		$jum = @intval($base->dbGetOne($sql1));
		if($jum < 1)
		{
			$detail = "<font color='#CCCCCC'>[ Detail ]</font>";
		}
		else
		{
			$detail = '<a href="?mod=report_igd_detail&dok='.$rs->fields['pid'].'&start='.$start.'&end='.$end.'&'.MYSID.'" onclick="NewWindow(this.href,\'lap_igd_det\',800,600,\'yes\');return false;">[ Detail ]</a>';
		}
		$disabled = ($jum<1)?"disabled":"";
		
		// jumlah cancel registrasi
		$sql2 = "SELECT COUNT(x.regpid)
				FROM   regcancel x
				WHERE  x.doctor_id='".$rs->fields['pid']."'
					   AND x.did<>5
					   AND date(x.reg_date) BETWEEN '".$start."' AND '".$end."'";
		$jum_cancel = $base->dbGetOne($sql2);
		
		$tpl->assignDynamic('row',array(
			'VDOK'	=> $this->_get_doctor_name($base,$rs->fields['pid']),
			'VJML_CANCEL'	=> $jum_cancel,
			'VJML'	=> $jum,
			'VDE'	=> $detail,
			'VBG'	=> '#FFFFFF',
			'MOD'	=> $this->get_var('mod'),
			'SID'	=> MYSID
		));
        $VTJML_CANCEL   += $jum_cancel;
        $VJTML          += $jum;
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}	
	$dp = new dateparse;
	$tpl->assign(array(
	//'D'		=> $dp->get_combo_option_date($d),
	//'M'		=> $dp->get_combo_option_month_long($m),
	//'Y'		=> $dp->get_combo_option_year($y,$y-2,$y+1),
	//'D2'	=> $dp->get_combo_option_date($d2),
	//'M2'	=> $dp->get_combo_option_month_long($m2),
	//'Y2'	=> $dp->get_combo_option_year($y2,$y2-2,$y2+1),
	'DATE'	=> "Periode : ".$start." ".$base->getLang('sampai')." ".$end,
	'MOD'	=> $this->get_var('mod'),
	'SID'	=> MYSID
	));
	
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_igd&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&&is_excel=1&'.MYSID.'\');"  class="buttons">';
	
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'Dokter'=>$base->getlang('Dokter'),
	'Jumlah Pasien'=>$base->getlang('Jumlah Pasien'),
	'REKAPITULASI DATA KUNJUNGAN IGD PER DOKTER'=>$base->getlang('Rekapitulasi Data Kunjungan IGD Per Dokter'),
	'LIHAT'=>$base->getlang('Lihat'),
	'Tampil'=>$base->getlang('Tampil'),
	'Tutup'=>$base->getlang('Tutup'),
	'PERIODA'=>$base->getLang('PERIODE'),
    'VTJML_CANCEL'  => $VTJML_CANCEL,
    'VJTML'         => $VJTML,
	));
	
	$this->tpl = $tpl;
  } /*}}}}*/
  
  function sub_igd_detail($base) /*{{{*/
  {
  	$tpl = $base->_get_tpl('lap_igd_detail.html');
	$dp  = new dateparse;
	$tpl->defineDynamicBlock('row');
	$start = $this->get_var('start');
	$end   = $this->get_var('end');
	$dok   = $this->get_var('dok');
	$sql="SELECT a.pid,a.regpid,a.reg_date,b.sex,b.name_real,b.name_marga,b.addr_str1 , a.illnes_category
				FROM regpatient a,person b 
				WHERE a.pid=b.pid AND a.is_inpatient='f' AND a.is_icu ='f' 
					AND a.current_dept_nr=18 AND a.doctor_id='{$dok}'
					AND date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}'
				ORDER BY a.regpid	
				";	
	$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
	{
			$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);

	//icep 030413
	$no = 1;
	$jmlNo = 0;	
	while(!$rs->EOF)
	{
		if ($rs->fields['illnes_category']=='1')
		
		{
			$tes='Bedah';
		}
		elseif ($rs->fields['illnes_category']=='2')
		
		{
			$tes='Non Bedah';
		}
		elseif ($rs->fields['illnes_category']=='3')
		
		{
			$tes='Kebidanan';
		}
		elseif ($rs->fields['illnes_category']=='4')
		
		{
			$tes='Psikiatric';
		}
		elseif ($rs->fields['illnes_category']=='5')
		
		{
			$tes='Anak';
		}		

		else {$tes='';}
		$hourreg = explode(' ', $rs->fields['reg_date']);
		$hourreg = substr($hourreg[1], 0, 8);
		$tpl->assignDynamic('row',array(
			'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VNOREG'   	=> $this->get_admit_id($rs->fields['regpid']),
			'VTGLREG'  	=> $dp->dbtstamp2string($rs->fields['reg_date']) . ' ' . $hourreg,
			'VSEX'     	=> $this->get_sex_image($rs->fields['sex']),
			'vtes'     	=> $rs->fields['illnes_category'],
			'vtes2'		=>$tes,
			'NAMA'     	=> ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
			'SEX'      	=> $base->getLang($this->get_sex($rs->fields['sex'])),
			'ALAMAT'   	=> $rs->fields['addr_str1'],
			'VNO'       => $no++,//icep 030413
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();

		$jmlNo = $jmlNo + 1; //icep 030413
	}
	$tpl->assign(array(
		'DATE' => $dp->isodate2string($start).' - '.$dp->isodate2string($end),
		'VDOK' => $this->_get_doctor_name($base,$dok),
		'VDEP' => $this->_get_dept_name($base,18)
	));
	
	
	$tpl->assign(array(
		'Department'=>$base->getlang('Departemen'),
		'Dokter'=>$base->getlang('Dokter'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'No. RM'=>$base->getlang('No. RM'),
		'No. REG'=>$base->getlang('No. REG'),
		'Tgl. Kunjungan'=>$base->getlang('Tgl. Kunjungan'),
		'Nama'=>$base->getlang('Nama'),
		'Alamat'=>$base->getlang('Alamat'),
		'JENIS PASIEN' =>$base->getlang('JENIS PASIEN'),
		'JMLNO' => $jmlNo,//icep 030413
		));
	
	$this->tpl = $tpl;
  } /*}}}*/

	function myutime()/*{{{*/
  {
    $time = explode( " ", microtime());
    $usec = (double)$time[0];
    $sec = (double)$time[1];
    return $sec + $usec;
  }/*}}}*/
  ///setup report
  function sub_setup_report($base)/*{{{*/
  {
    //setup bln jan tahun 2004
    $m=1;
    $m1=date("m");
    $y=date("Y");
    $y1=date("Y");
    
    $sql="SELECT * FROM report_static";
    $rs=$base->dbquery($sql);
		if($rs->EOF)
    {
      for($i=$y;$i<=$y1;$i++)
      {
        if($i<$y1)
        {
          for($j=1;$j<=12;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts($base);
          }
        }
        else
        {
          for($j=1;$j<=$m1;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts($base);
          }
        }
      }
    }
    
    $sql="SELECT * FROM report_static_rj";
    $rs=$base->dbquery($sql);
		if($rs->EOF)
    {
      for($i=$y;$i<=$y1;$i++)
      {
        if($i<$y1)
        {
          for($j=1;$j<=12;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts_rj($base);
          }
        }
        else
        {
          for($j=1;$j<=$m1;$j++)
          {
            $this->P['m']=$j;
            $this->P['y']=$i;
            $this->sub_act_lap_rekap_sts_rj($base);
          }
        }
      }
    }
    $this->P['m']='';
    $this->P['y']='';
  }/*}}}*/
  
  //erik 6 jan 2011
  function sub_top_penyakit($base)/* {{{ */
  {
  	$tpl = $base->_get_tpl('top_penyakit_search.html');
	$dp  = new dateparse;
	$yy  = $this->get_var('yy',date('Y'));
	$tanggil = "<select name=\"yy\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";
	$tpl->Assign(array(
	"YY" => $tanggil,
	));
	
	//erik 6 jan 2011
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
	'tgl1' => $start,
	'tgl2' => $end,
    ));	
	
	$tipe = $this->get_var('tipe',1);
	$rep  = $this->get_var('rep','yearly');
	$artipe[$tipe] = "selected";
	$arrep[$rep] = "checked";
	
	if($arrep[yearly]=="checked"){
		$dis_trtahun = '';
		$dis_trtgl	 = 'none';
	}else{
		$dis_trtahun = 'none';
		$dis_trtgl	 = '';
	}
	
	$tpl->assign(array(
	'ARTIPE1'     => $artipe[1],
	'ARTIPE2'     => $artipe[2],
	'CHK1'    	  => $arrep[yearly],
	'CHK2'    	  => $arrep[daily],
	'dis_trtgl'   => $dis_trtgl,
	'dis_trtahun' => $dis_trtahun,
	
	'Pasien'=>$base->getlang('Pasien'),
	'Tipe_Report'=>$base->getlang('Tipe Report'),
	'Perioda_Harian'=>$base->getlang('Perioda Harian'),
	'Tahun'=>$base->getlang('Tahun'),
	'Tahunan'=>$base->getlang('Tahunan'),
	'Harian'=>$base->getlang('Harian'),
	'Lihat'=>$base->getlang('Lihat'),
	'Title'=>$base->getlang('Tingkat Penyakit Tertinggi'),
	'Rawat Jalan'	=> $base->getlang('Rawat Jalan'),
	'Rawat Inap'	=> $base->getlang('Rawat Inap'),
	'Periode'		=> $base->getlang('Periode'),
    'Rekap'         => $base->getlang('Rekap'),
    'CHKREK'        => ($this->get_var('rekap')=='t')? "checked" : "",
	));
	
	$this->tpl = $tpl;
  } /* }}} */
  
  function sub_top_penyakit_lama6jan2010($base)/* {{{ */
  {
  	$tpl = $base->_get_tpl('top_penyakit_search.html');
	$dp = new dateparse;
	if(empty($this->P))
	{
		$date['dd2'] = $date['dd'] = date('d');
		$date['mm2'] = $date['mm'] = date('m');
		$date['yy2'] = $date['yy'] = date('Y');
	}
	else
	{
		$date == $this->P;
	}

    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
		  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(date('d'))."</select>\r\n";
		  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(date('m'))."</select>\r\n";
		  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
      $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
      ));
    }

    $tipe = $this->get_var('tipe',1);
    $artipe[$tipe] = "selected";
	$tpl->assign(array(
        'ARTIPE1'    => $artipe[1],
        'ARTIPE2'    => $artipe[2],
		'DD'		=> $dp->get_combo_option_date($date['dd']),
		'MM'		=> $dp->get_combo_option_month_long($date['mm']),
		'YY'		=> $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
		'DD2'		=> $dp->get_combo_option_date($date['dd2']),
		'MM2'		=> $dp->get_combo_option_month_long($date['mm2']),
		'YY2'		=> $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),		
	));
	
	
	$tpl->assign(array(
		'Pasien'=>$base->getlang('Pasien'),
		'Tipe_Report'=>$base->getlang('Tipe Report'),
		'Perioda_Harian'=>$base->getlang('Perioda Harian'),
		'Tahun'=>$base->getlang('Tahun'),
		'Tahunan'=>$base->getlang('Tahunan'),
		'Harian'=>$base->getlang('Harian'),
		'Lihat'=>$base->getlang('Lihat'),
		'Title'=>$base->getlang('Tingkat Penyakit Tertinggi'),
		'Rawat Jalan'	=> $base->getlang('Rawat Jalan'),
		'Rawat Inap'	=> $base->getlang('Rawat Inap'),
		));
		
	$this->tpl = $tpl;
  } /* }}} */

function sub_rl2($base)/* {{{ */
  {
    $tpl = $base->_get_tpl('rl2_search.html');
  $dp = new dateparse;
  if(empty($this->P))
  {
    $date['dd2'] = $date['dd'] = date('d');
    $date['mm2'] = $date['mm'] = date('m');
    $date['yy2'] = $date['yy'] = date('Y');
  }
  else
  {
    $date == $this->P;
  }
  $tpl->assign(array(
    'DD'    => $dp->get_combo_option_date($date['dd']),
    'MM'    => $dp->get_combo_option_month_long($date['mm']),
    'YY'    => $dp->get_combo_option_year($date['yy'],$date['yy']-3,$date['yy']+3),
    'DD2'   => $dp->get_combo_option_date($date['dd2']),
    'MM2'   => $dp->get_combo_option_month_long($date['mm2']),
    'YY2'   => $dp->get_combo_option_year($date['yy2'],$date['yy2']-3,$date['yy2']+3),
  ));
  $this->tpl = $tpl;
  } /* }}} */  

  //last revisi icep 20131029, rekap tahunan
  function sub_top_penyakit_detail($base) /* {{{ */
  {
		$dp = new dateparse;
        $rekap = $this->get_var('rekap'); //tampil rekap tahunan
		if($this->get_var('excell'))
		{
			$tpl = ($rekap=='t')? $base->_get_tpl('morbiditas_to_excell2_rekap.html') : $base->_get_tpl('morbiditas_to_excell2.html');	
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		} else {
			$tpl = ($rekap=='t')? $base->_get_tpl('rl2_detail_rekap.html') : $base->_get_tpl('rl2_detail.html');
		}
		$tpl->defineDynamicBlock('row');
		
		# get variable
		$tipe = $this->get_var('tipe'); # tipe rawat jalan / inap
		$rep = $this->get_var('rep'); # tipe laporan tahunan / harian
		$yy = $this->get_var('yy'); # laporan tahuan
		$tgl1 = $this->get_var('tgl1', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl1 = explode('-', $tgl1);
		$tgl1 = $arr_tgl1['2'].'-'.$arr_tgl1['1'].'-'.$arr_tgl1['0'];
		$tgl2 = $this->get_var('tgl2', date('d-m-Y')); # laporan harian periode tanggal awal
		$arr_tgl2 = explode('-', $tgl2);
		$tgl2 = $arr_tgl2['2'].'-'.$arr_tgl2['1'].'-'.$arr_tgl2['0'];
		$tinggi = $this->get_var('tinggi');
        
		//icep, 20131029, rekap tahunan
        if($rekap=='t'){
            if($tipe==1) {
    			$addSql .= " and b.is_inpatient=false";
    		} else {
    			$addSql .= " and b.is_inpatient=true";
    		}
            $date   = $base->getlang('Tahun') ." : ". $yy;
            //QRY
            $sql = "select x.*
                    from (select a.kode || ' - ' || a.nama as nama,count(a.kode) as jml,a.bln
                    	from (
                        	select d.kode, d.nama,date_part('month', b.reg_date) as bln
                    		from patient_icd a, regpatient b, person c, icd10 d
                    		where a.is_utama=true and a.regpid=b.regpid and 
                                b.pid=c.pid and a.icdid=d.icdid and a.kasus=1 
                                 $addSql and date_part('year', b.reg_date) = ".$yy."
                            ) a
                    	group by a.kode, a.nama,a.bln) x
                    order by jml desc limit 50";
            $rs = $base->dbquery($sql);
            $arr = array();
            if($rs->EOF){
    			$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->GetLang('Data tidak ditemukan').'</td></tr>');
    		}else{
    		    while (!$rs->EOF)
                {
                    $arr[$rs->fields['nama']][$rs->fields['bln']] = $rs->fields['jml'];
                    $rs->MoveNext();
                }
                
    		}
            //-------- bulannya ----------//
            $tpl->defineDynamicBlock(array('bln','trow'));
            $bulan=array("","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");//var_dump($bulan);
            $jml = count($bulan);
            $i=1;
            for($i==1;$i<$jml;$i++){	
                
    			$tpl->assignDynamic('bln', array(
    				'VBULAN'	=> $bulan[$i],						
    			));	
    			$tpl->parseConcatDynamic('bln');
    		}
            
            //--------- isi nya -----------//
            $jml_dok = count($arr); //menghitung jumlah dokter yg di tampilkan
            $jml_bln_total = 0;
            foreach($arr as $k => $v){
                $no++;
                $jml_bln = 0;
                $td = "<td align='center'>".$no."</td><td align='left'>".$k."</td>";
                for ($i=1; $i <= 12; $i++)
                {
                    if (!$v[$i]) {
                        $td .= "<td align='center'>0</td>";
                    }else {
                        $td .= "<td align='center'>{$v[$i]}</td>";
                    }
                    //$jml_bln += $v[$i];
                    //$jml_hari_total += $v[$i];
                    //$total_bln[$i] += $v[$i] ;
                }
                //$td .= "<td align='center'>$jml_bln</td>";
                //$jml_bln_total += $jml_bln;
                $tpl->assignDynamic('row',array('TD'=>$td));
                $tpl->parseConcatDynamic('row');
            }
            $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=top_penyakit_detail_aja&tipe='.$this->get_var('tipe').'&rep='.$this->get_var('rep').'&yy='.$this->get_var('yy').'&tgl1='.$this->get_var('tgl1', date('d-m-Y')).'&tgl2='.$this->get_var('tgl2', date('d-m-Y')).'&tinggi='.$this->get_var('tinggi').'&rekap=t&excell=1&'.MYSID.'\');"  class="buttons">';
        }else{        
    		if($tipe==1) {
    			$addSql .= " and b.is_inpatient=false";
    		} else {
    			$addSql .= " and b.is_inpatient=true";
    		}
    		
    		if($rep == 'daily') {
    			//$addSql .= " and date(a.create_time) >= '".$tgl1."' and date(a.create_time) <= '".$tgl2."'";
                $addSql .= " and date(b.reg_date) between '".$tgl1."' AND '".$tgl2."'";//icep,permintaan rm 11-10-2013, tanggal ngambil ke tgl reg_date
    		} else {
    			//$addSql .= " and date_part('year', a.create_time) = $yy";
                $addSql .= " and date_part('year', b.reg_date) = $yy";
    		}
    		
    		$sql = "select x.*
    						from (select a.kode, a.nama
    									 , sum(case when 
    													date_part('year', age(a.discharge_date, a.date_birth))::integer<1 AND
    													date_part('month', age(a.discharge_date, a.date_birth))::integer<1 AND
    													date_part('day', age(a.discharge_date, a.date_birth))::integer<29
    										 then 1 else 0 end) as u_0_28
    										 , sum(case when 
    													date_part('year', age(a.discharge_date, a.date_birth))::integer<1 AND
    													date_part('month', age(a.discharge_date, a.date_birth))::integer=1 AND
    													date_part('day', age(a.discharge_date, a.date_birth))::integer>28
    										 then 1 else 0 end) as u_28_1
    										 , sum(case when 
    													date_part('year', age(a.discharge_date, a.date_birth))::integer<1 AND
    													date_part('month', age(a.discharge_date, a.date_birth))::integer>=1 AND
    													date_part('month', age(a.discharge_date, a.date_birth))::integer<=4
    										 then 1 else 0 end) as u_1_4
    										 , sum(case when 
    													(date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)>=5 AND
    													 (date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)<=14
    										 then 1 else 0 end) as u_5_14
    										 , sum(case when 
    													(date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)>=15 AND
    													 (date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)<=24
    										 then 1 else 0 end) as u_15_24
    										 , sum(case when 
    													(date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)>=15 AND
    													 (date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)<=24
    										 then 1 else 0 end) as u_25_44
    										 , sum(case when 
    													(date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)>=45 AND
    													 (date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)<=65
    										 then 1 else 0 end) as u_45_65
    										 , sum(case when 
    													(date_part('year', age(a.discharge_date, a.date_birth))::integer*12)
    													+
    													(date_part('month', age(a.discharge_date, a.date_birth))::integer)>65
    										 then 1 else 0 end) as u_65
    										 , sum(case when a.sex='m' then 1 else 0 end) as male
    										 , sum(case when a.sex='f' then 1 else 0 end) as female
    						from (select d.kode, d.nama, 
    									 (case when b.pid=0 then b.lahir_bebas else c.date_birth end)::timestamp as date_birth, 
    									 (case when b.discharge_date is null then now() 
    										else b.discharge_date end)::timestamp as discharge_date,
    									 (case when b.pid=0 then b.sex_bebas else c.sex end) as sex
    						from patient_icd a, regpatient b, person c, icd10 d
    						where a.is_utama=true and a.regpid=b.regpid and 
    									b.pid=c.pid and a.icdid=d.icdid and a.kasus=1 
    									$addSql) a
    						group by a.kode, a.nama) x
    						order by (x.male+x.female) desc limit 50";
    		$rs = $base->dbQuery($sql);
    		//echo "<pre>".$sql."</pre>";
            if($rs->EOF)
                $tpl->assign('row' , '<tr><td colspan="14" align="center"><em>'.$base->getLang('Tidak ada data').'</em></td></tr>');
    		while (!$rs->EOF)
    		{
    			$tpl->assignDynamic('row', array(
    				'kode' => $rs->fields['kode'],
    				'nama' => $rs->fields['nama'],
    				'3' => $rs->fields['u_0_28'],
    				'4' => $rs->fields['u_28_1'],
    				'5' => $rs->fields['u_1_4'],
    				'6' => $rs->fields['u_5_14'],
    				'7' => $rs->fields['u_15_24'],
    				'8' => $rs->fields['u_25_44'],
    				'9' => $rs->fields['u_45_65'],
    				'10' => $rs->fields['u_65'],
    				'11' => $rs->fields['male'],
    				'12' => $rs->fields['female'],
    				'13' => $rs->fields['male'] + $rs->fields['female'],
    				'14' => '-',				
    			));
    			
    			$tpl->parseConcatDynamic('row');
    			$rs->MoveNext();
    		}
    		
    		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=top_penyakit_detail_aja&tipe='.$this->get_var('tipe').'&rep='.$this->get_var('rep').'&yy='.$this->get_var('yy').'&tgl1='.$this->get_var('tgl1', date('d-m-Y')).'&tgl2='.$this->get_var('tgl2', date('d-m-Y')).'&tinggi='.$this->get_var('tinggi').'&excell=1&'.MYSID.'\');"  class="buttons">';
    	}//end of ($rekap)
        	
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
		$company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
		$address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
		$phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
		$province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

		$tpl->assign(array(
				'VCOMPANY'  => $company,
				'VADDRESS'  => $address,
				'PHONEFAX'  => 'Phone/Fax',
				'VPHONE'    => $phone,
				'VCITY'     => $city,
				'VPROV'     => $province
		));
        		
		$tpl->assign(array(
			'EXCEL' => $save_to_excel,
			'KASUS BARU MENURUT SEX' => $base->getlang('KASUS BARU MENURUT SEX'),
			'GOLONGAN SEBAB-SEBAB SAKIT' => $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R' => $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU' => $base->getlang('KASUS BARU'),
			'MENURUT SEX' => $base->getlang('MENURUT SEX'),
			'JUMLAH' => $base->getlang('JUMLAH'),
			'TYPE_PASIEN' => $base->getlang('TIPE PASIEN'),			
			'MORBIDITAS' => $base->getLang('Morbiditas')." of ",
			'hr' => $base->getLang('hari'),
			'L' => $base->getLang('L'),
			'P' => $base->getLang('P'),
			'JNSPASIEN' => $tipe==1 ? $base->getLang('Rawat Jalan') : $base->getLang('Rawat Inap'),
			'VPERIODE' => $this->get_var('rep') == 'daily' ? $dp->dbtstamp2string($tgl1) .' - '. $dp->dbtstamp2string($tgl2) : $dp->monthname[1].' - '.$dp->monthname[12].' '.$yy,
            'Top_dis' => $base->getlang('Top 10 Diseases'),
            'DATE'=>$date,
		));
		
		$this->tpl = $tpl;
	}

  function sub_top_penyakit_detail_old($base) /* {{{ */
  {
    //baru
    if ($this->get_var('rep') == 'daily') return $this->sub_top_penyakit_detail_daily($base);
    if($this->get_var('excell'))
	{
		$tpl = $base->_get_tpl('morbiditas_to_excell2.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
	}else{
		$tpl = $base->_get_tpl('rl2_detail.html');
	}
	$tpl->defineDynamicBlock(array('row','row1'));
	$y=$this->get_var('yy');
	if (!$y) $y=date("Y");
	
	
	$tipe = $this->get_var('tipe');
	if (!$tipe) $tipe=1;	
	$igid_arr = $this->get_var('igid',array());		
	$sql_tmbh = "";
	$tpl->assign('Y',$y);

	if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('Rawat Jalan'));
	else	$tpl->assign('JNSPASIEN', $base->getLang('Rawat Inap'));

    $bln = 1;
    $bln2 = 12;

    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

	//sql#1  
	$sql0  = "SELECT b.*,c.* 
			  FROM icd_igroup b,icd_grdetail a,icd10 c 
			  WHERE a.igid=b.igid AND a.icdid=c.icdid
			  ORDER BY a.igid";
	//====luki: construct sql query here, faster in on swoop!
	$sqll = '';
	$sqlp = '';
	foreach($this->icd_view_cols as $kk=>$vv)
	{
		$stcol = $vv[0];
		$encol = $vv[1];
		$nmcol = $vv[2];
          
		if ($sqll != '') $sqll .= ',';
		if ($sqlp != '') $sqlp .= ',';
		
		$sqll .= '(';
		$sqlp .= '(';
	
		for ($n=$stcol; $n<=$encol; $n++){
			if ($n > $stcol){
				$sqll .= '+';
				$sqlp .= '+';
			}
			for ($j=$bln; $j<= $bln2; $j++){
				if ($j > $bln){
					$sqll .= '+';
					$sqlp .= '+';
				}
				$sqll .= 'bln'.$j.'_l_'.$this->icd_db_attributes[$n];
				$sqlp .= 'bln'.$j.'_p_'.$this->icd_db_attributes[$n];
			}
		}
		$sqll .= ') AS l_'.$nmcol;
		$sqlp .= ') AS p_'.$nmcol;
	}
	$sqlq = $sqll .', '.$sqlp;
	$sql = "SELECT b.*,a.icdsid,a.icdid,a.tipe,a.tahun,
            $sqlq
            FROM icd10_stat a,icd10 b 
            WHERE a.tipe=$tipe AND a.tahun=$y AND
            a.icdid=b.icdid
            ORDER BY a.thn_l_p DESC
            LIMIT 50";
	$rs = $base->dbquery($sql); //echo $sql;		
	$no=1;$igid_parent='';$first=TRUE;
	while (!$rs->EOF)
	{				
			$tpl->assignDynamic('row','PARENT','');
			$tpl->assignDynamic('row',$base->getLang('JUMLAH'),'');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td>
				  <td align="right" valign="top">-</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr >
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
					  
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr >
                      <td colspan="2" align="center" valign="top" ><strong>'.$base->getLang('Jumlah').'</strong></td>
                      <td align="right" valign="top" >'.$lp_0.'</td>
                      <td align="right" valign="top" >'.$lp_1.'</td>
                      <td align="right" valign="top" >'.$lp_1_4.'</td>
                      <td align="right" valign="top" >'.$lp_5_14.'</td>
                      <td align="right" valign="top" >'.$lp_15_24.'</td>
                      <td align="right" valign="top" >'.$lp_25_44.'</td>
                      <td align="right" valign="top" >'.$lp_45_65.'</td>
                      <td align="right" valign="top" >'.$lp_65.'</td>
                      <td align="right" valign="top" >'.$thn_l.'</td>
                      <td align="right" valign="top" >'.$thn_p.'</td>
                      <td align="right" valign="top" >'.$thn_l_p.'</td>
					  <td align="right" valign="top" >-</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	'',//$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));
        $this->info_rs($base, $tpl);
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=top_penyakit_detail_aja&tipe='.$this->get_var('tipe').'&rep='.$this->get_var('rep').'&yy='.$this->get_var('yy').'&tinggi='.$this->get_var('tinggi').'&excell=1&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		'KASUS BARU MENURUT SEX'=>$base->getlang('KASUS BARU MENURUT SEX'),
		'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
		'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
		'KASUS BARU'=>$base->getlang('KASUS BARU'),
		'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
		'JUMLAH'=>$base->getlang('JUMLAH'),
		'TYPE_PASIEN'=>$base->getlang('TIPE PASIEN'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'MORBIDITAS' => $base->getLang('Morbiditas')." of ",
		'hr'		=> $base->getLang('hari'),
		'L'=>$base->getLang('L'),
		'P'=>$base->getLang('P'),
		));

		$this->tpl = $tpl;

  } /* }}} */

  function sub_top_penyakit_detail_daily($base) /* {{{ */
  {
	if($this->get_var('excell')){
		//$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		$tpl = $base->_get_tpl('morbiditas_to_excell2.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
	}else{
		$tpl = $base->_get_tpl('rl2_detail.html');
	}
	$tpl->defineDynamicBlock(array('row','row1'));
	$y=$this->get_var('yy');
	if (!$y) $y=date("Y");
	$tipe = $this->get_var('tipe');
	if (!$tipe) $tipe=1;	
	$igid_arr = $this->get_var('igid',array());		
	$sql_tmbh = "";
	$tpl->assign('Y',$y);

	if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
	else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));

    $day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));

	//erik 6 jan 2011	
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
	//echo $start.' aa '.$end;
	
    $dp = new dateparse;
    $vperiode = $dp->monthname[$bln].' - '.$dp->monthname[$bln2].' '.$y;
    $tpl->Assign('VPERIODE',$vperiode);

	//====luki: construct sql query here, faster in on swoop!
	$sqll = '';
	$sqlp = '';
	foreach($this->icd_view_cols as $kk=>$vv)
	{
          $stcol = $vv[0];
          $encol = $vv[1];
          $nmcol = $vv[2];
          
          if ($sqll != '') $sqll .= ',';
          if ($sqlp != '') $sqlp .= ',';
          
          $sqll .= '(';
          $sqlp .= '(';

          for ($n=$stcol; $n<=$encol; $n++)
          {
            if ($n > $stcol)
            {
                $sqll .= '+';
                $sqlp .= '+';
            }

              if ($j > $bln)
              {
                $sqll .= '+';
                $sqlp .= '+';
              }
              
              $sqll .= 'SUM(l_'.$this->icd_db_attributes[$n].')';
              $sqlp .= 'SUM(p_'.$this->icd_db_attributes[$n].')';
          }
          
          $sqll .= ') AS l_'.$nmcol;
          $sqlp .= ') AS p_'.$nmcol;
        }

        $sqlq = $sqll .', '.$sqlp;

        /*$sql = "
            SELECT b.*,a.icdsid,a.icdid,a.tipe,a.tahun,
            $sqlq
            FROM icd10_stat a,icd10 b 
            WHERE a.tipe=$tipe AND a.tahun=$y AND
            a.icdid=b.icdid
            ORDER BY a.thn_l_p DESC
            LIMIT 50
          ";
            
           $sql = "
          SELECT e.*,f.* FROM icd10 e,(
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,SUM(l_p) AS l_p,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN DATE('$tgl') AND DATE('$tgl2')
            GROUP BY icdid
            ) f
          WHERE (e.icdid=f.icdid)
            ORDER BY f.l_p DESC
            LIMIT 50
          ";*/
		$sql = "
          SELECT e.*,f.* FROM icd10 e,(
            SELECT 1 AS icdsid,icdid,MAX(tipe) AS tipe,SUM(l_p) AS l_p,
            $sqlq
            FROM icd10_stat_daily WHERE tipe=$tipe AND 
            tanggal BETWEEN date('".$start."') AND date('".$end."')
            GROUP BY icdid
            ) f
          WHERE (e.icdid=f.icdid)
            ORDER BY f.l_p DESC
            LIMIT 50";
        
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			$tpl->assignDynamic('row','PARENT','');
			$tpl->assignDynamic('row','JUMLAH','');

			if ($rs->fields['icdsid'])
			{
      
          $child='<tr bgcolor="#FFFFFF">
                  <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs->fields['nama'].'</td>';
          $l = 0;
          $p = 0;
          $lp = 0;
          $_lp = 0;
          foreach ($this->icd_view_cols as $kk=>$vv)
          {
            $l += $rs->fields['l_'.$vv[2]];
            $p += $rs->fields['p_'.$vv[2]];
            $lp+= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $_lp= $rs->fields['l_'.$vv[2]] + $rs->fields['p_'.$vv[2]];
            $val = 'lp_'.$vv[2];
            $$val += $_lp;
            $child .= '<td align="right" valign="top">'.$_lp.'</td>';

          }
          $child.='
                  <td align="right" valign="top">'.$l.'</td>
                  <td align="right" valign="top">'.$p.'</td>
                  <td align="right" valign="top">'.$lp.'</td></tr>';

					$thn_l+=$l;
					$thn_p+=$p;
					$thn_l_p+=$lp;					
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF">
                      <td align="center" valign="top">'.$rs->fields['kode'].'</td>
                      <td align="left" valign="top">'.$rs->fields['nama'].'</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                      <td align="right" valign="top">-&nbsp;</td>
                  </tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
      $jumlah='
                    <tr bgcolor="#FFFFFF">
                      <td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_0.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_1_4.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_5_14.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_15_24.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_25_44.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_45_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$lp_65.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td>
                      <td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td>
                  </tr>';
      
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

        $this->info_rs($base, $tpl);
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=top_penyakit_detail_aja2&tipe='.$this->get_var('tipe').'&rep='.$this->get_var('rep').'&yy='.$this->get_var('yy').'&tgl1='.$this->get_var('tgl1').'&tgl2='.$this->get_var('tgl2').'&tinggi='.$this->get_var('tinggi').'&excell=1&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		'KASUS BARU MENURUT SEX'=>$base->getlang('KASUS BARU MENURUT SEX'),
		'GOLONGAN SEBAB-SEBAB SAKIT'=>$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
		'KASUS BARU MENURUT GOLONGAN&nbsp;&nbsp;U M U R'=>$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
		'KASUS BARU'=>$base->getlang('KASUS BARU'),
		'MENURUT SEX'=>$base->getlang('MENURUT SEX'),
		'JUMLAH'=>$base->getlang('JUMLAH'),
		'TYPE_PASIEN'=>$base->getlang('TIPE PASIEN'),
		//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
		'MORBIDITAS' => $base->getLang('MORBIDITAS')." of ",
		'hr'		=> $base->getLang('hari'),
		'L'=>$base->getLang('L'),
		'P'=>$base->getLang('P'),
		));




		$this->tpl = $tpl;

  } /* }}} */
  
  function old_sub_top_penyakit_detail($base) /* {{{ */
  {
    $tpl = $base->_get_tpl('top_penyakit_detail.html');
    $tpl->defineDynamicBlock('row');
    $tipe = $this->get_var('tipe',1);
    $y = $this->get_var('yy',date('Y'));
		$igid_arr = array(2,3,4,5,6,7,10,11,12,13,14,17);		
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		//$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
			
      $sql = "SELECT icdsid,a.icdid,tipe,tahun,kode,nama,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4) AS l_1_4,
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS p_1_4,
			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) AS l_5_9,
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) AS p_5_9,
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) AS l_10_14,
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS p_10_14,
			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) AS l_15_19,
									(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) AS p_15_19,
									(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) AS l_20_24,
									(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS p_20_24,
									(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) AS l_25_29,
									(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) AS p_25_29,
									(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) AS l_30_34,
									(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) AS p_30_34,
									(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) AS l_35_39,
									(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) AS p_35_39,
									(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) AS l_40_44,
									(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS p_40_44,
									(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) AS l_45_49,
									(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) AS p_45_49,
									(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) AS l_50_54,
									(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) AS p_50_54,
									(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) AS l_55_59,
									(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) AS p_55_59,
									(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) AS l_60_65,
									(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS p_60_65,
									(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) AS l_65,
									(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS p_65,
									thn_l,thn_p,thn_l_p							
								FROM icd10_stat a,icd10 b WHERE a.icdid=b.icdid AND tipe=$tipe AND tahun=$y 
                ORDER BY thn_l_p desc limit 50";					//echo $sql2."<br><br><br><br><br><br><br><br><br>";
    
		$rs_child=$base->dbquery($sql);//echo $sql;
    if($rs_child->EOF)
    {
      $tpl->assign('row','<tr bgcolor="#FFFFFF" align="center"><td colspan="40">No data</td></tr>');
    }
	 
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs_child->EOF)
    {
      $child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs_child->fields['kode'].'</td><td align="left" valign="top">'.$rs_child->fields['nama'].'</td><td align="right" valign="top">'.$rs_child->fields['l_0'].'</td><td align="right" valign="top">'.$rs_child->fields['p_0'].'</td><td align="right" valign="top">'.$rs_child->fields['l_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['p_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['l_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['p_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['l_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['p_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['l_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['p_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['l_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['p_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['l_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['p_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['l_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['p_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['l_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['p_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['l_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['p_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['l_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['p_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['l_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['p_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['l_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['p_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['l_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['l_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_65'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
      $tpl->assignDynamic('row',array(
        'CHILD' => $child,
      ));
      $tpl->parseConcatDynamic('row');
      $rs_child->movenext();
    }
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));
    
    $this->tpl = $tpl;
  } /* }}} */
  
  function sub_rl2_detail($base) /* {{{ */
  {
    $tpl = $base->_get_tpl('rl2_detail.html');
    $tpl->defineDynamicBlock('row');
    $tipe = $this->get_var('tipe',1);
    $y = $this->get_var('yy',date('Y'));
		$igid_arr = array(2,3,4,5,6,7,10,11,12,13,14,17);		
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		//$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
			
      $sql = "SELECT icdsid,a.icdid,tipe,tahun,kode,nama,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4)+
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS lp_1_4,

			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) +
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) +
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) +
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS lp_5_14,

			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) +
			(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) +
			(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) +
			(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS lp_15_24,

			(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) +
			(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) +
		(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) +
			(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) +
			(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) +
			(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) +
			(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) +
			(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS lp_25_44,

			(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) +
			(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) +
			(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) +
			(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) +
			(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) +
			(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) +
			(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) +
			(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS lp_45_65,

			(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) +
			(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS lp_65,
			thn_l,thn_p,thn_l_p							
			FROM icd10_stat a,icd10 b WHERE a.icdid=b.icdid AND tipe=$tipe AND tahun=$y 
      ORDER BY thn_l_p desc";					//echo $sql2."<br><br><br><br><br><br><br><br><br>";
    
		$rs_child=$base->dbquery($sql);//echo $sql;
    if($rs_child->EOF)
    {
      $tpl->assign('row','<tr bgcolor="#FFFFFF" align="center"><td colspan="40">No data</td></tr>');
    }
	 
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs_child->EOF)
    {
      $child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs_child->fields['kode'].'</td>
                  <td align="left" valign="top">'.$rs_child->fields['nama'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['l_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['p_0'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_1_4'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_5_14'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_15_24'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_25_44'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_45_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['lp_65'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td>
                  <td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
      $tpl->assignDynamic('row',array(
        'CHILD' => $child,
      ));
      $tpl->parseConcatDynamic('row');
      $rs_child->movenext();
    }
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));
    
    $this->tpl = $tpl;
  } /* }}} */

	function sub_morbiditas_backup($base)/*{{{*/
	{
		if($this->get_var('excell'))
		{
		$tpl = $base->_get_tpl('morbiditas_to_excell.html');	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=Data_Morbiditas.xls');
		}
		else
		{
		$tpl = $base->_get_tpl('morbiditas.html');
		}
		$tpl->defineDynamicBlock(array('row','row1'));
		$y = $this->get_var('y');
		if (!$y) $y=date("Y");
		$tipe = $this->get_var('tipe');
		if (!$tipe) $tipe=1;	
		$igid_arr = $this->get_var('igid');		
		if (!$igid_arr)
		{
			die("<script language='javascript'>window.location.replace('?mod=act_morbiditas&".MYSID."');</script>");
		}
		$sql_tmbh = "WHERE ";
		foreach($igid_arr AS $igid)
		{
			if ($sql_tmbh != "WHERE ") $sql_tmbh.=" OR ";
			$sql_tmbh .= "a.igid=$igid ";
		}		
		$tpl->assign('Y',$y);
		//$tpl->assign('TIPE',$tipe);
		//$tpl->assign('IGIDS','?mod=morbiditas&y='.$y.'&tipe='.$tipe);
		//header('content-type: application/vnd.ms-excel');
		//header('Content-Disposition: attachment; filename=test.xls');
		if ($tipe==1)	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
		else	$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
		//sql#1  
		$sql = "SELECT a.*,b.*,c.* FROM icd_igroup b LEFT JOIN icd_grdetail a ON (a.igid=b.igid) LEFT JOIN icd10 c ON (a.icdid=c.icdid) ".$sql_tmbh." ORDER BY a.igid";
		$rs=$base->dbquery($sql);//echo $sql;
		
		$no=1;$igid_parent='';$first=TRUE;
		while (!$rs->EOF)
		{				
			if ($rs->fields['igid']!=$igid_parent)
			{
				$nmgroup = $rs->fields['igname'];
				$icdxmin = $base->dbGetOne("SELECT MIN(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$icdxmax = $base->dbGetOne("SELECT MAX(b.kode) FROM icd_grdetail a,icd10 b WHERE a.igid={$rs->fields['igid']} AND a.icdid=b.icdid");
				$parent = '<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top"><b>'.$nmgroup.'</b><br><b>('.$icdxmin.' - '.$icdxmax.')</b></td><td valign="top" colspan="33">&nbsp;</td></tr>';			
				if ($first)
				{
					$first=FALSE;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
					$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
				}
				else
				{					
					$jumlah='<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td></tr>';
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	'',
								'CHILD'	=>	'',
								'JUMLAH'	=>	$jumlah
								));
					$tpl->parseConcatDynamic('row');
					$l_0=$p_0=$l_1_4=$p_1_4=$l_5_9=$p_5_9=$l_10_14=$p_10_14=$l_15_19=$p_15_19=$l_20_24=$p_20_24=$l_25_29=$p_25_29=$l_30_34=$p_30_34=$l_35_39=$p_35_39=$l_40_44=$p_40_44=$l_45_49=$p_45_49=$l_50_54=$p_50_54=$l_55_59=$p_55_59=$l_60_65=$p_60_65=$l_65=$p_65=$thn_l=$thn_p=$thn_l_p=0;
					$tpl->assignDynamic('row',array(
								'PARENT'	=>	$parent,
								'JUMLAH'	=>	''
								));
				}
			}
			else $tpl->assignDynamic('row','PARENT','');
			if ($rs->fields['icdid'])
			{
				//sql#2/*{{{*/
			$sql="SELECT icdsid,icdid,tipe,tahun,
			(bln1_l_0+bln2_l_0+bln3_l_0+bln4_l_0+bln5_l_0+bln6_l_0+bln7_l_0+bln8_l_0+bln9_l_0+bln10_l_0+bln11_l_0+bln12_l_0) AS l_0,
			(bln1_p_0+bln2_p_0+bln3_p_0+bln4_p_0+bln5_p_0+bln6_p_0+bln7_p_0+bln8_p_0+bln9_p_0+bln10_p_0+bln11_p_0+bln12_p_0) AS p_0,
			(bln1_l_p_0+bln2_l_p_0+bln3_l_p_0+bln4_l_p_0+bln5_l_p_0+bln6_l_p_0+bln7_l_p_0+bln8_l_p_0+bln9_l_p_0+bln10_l_p_0+bln11_l_p_0+bln12_l_p_0) AS lp_0,									
			(bln1_l_1+bln2_l_1+bln3_l_1+bln4_l_1+bln5_l_1+bln6_l_1+bln7_l_1+bln8_l_1+bln9_l_1+bln10_l_1+bln11_l_1+bln12_l_1) AS l_1,
			(bln1_p_1+bln2_p_1+bln3_p_1+bln4_p_1+bln5_p_1+bln6_p_1+bln7_p_1+bln8_p_1+bln9_p_1+bln10_p_1+bln11_p_1+bln12_p_1) AS p_1,									
			(bln1_l_1_4+bln2_l_1_4+bln3_l_1_4+bln4_l_1_4+bln5_l_1_4+bln6_l_1_4+bln7_l_1_4+bln8_l_1_4+bln9_l_1_4+bln10_l_1_4+bln11_l_1_4+bln12_l_1_4) AS l_1_4,
			(bln1_p_1_4+bln2_p_1_4+bln3_p_1_4+bln4_p_1_4+bln5_p_1_4+bln6_p_1_4+bln7_p_1_4+bln8_p_1_4+bln9_p_1_4+bln10_p_1_4+bln11_p_1_4+bln12_p_1_4) AS p_1_4,
			(bln1_l_5_9+bln2_l_5_9+bln3_l_5_9+bln4_l_5_9+bln5_l_5_9+bln6_l_5_9+bln7_l_5_9+bln8_l_5_9+bln9_l_5_9+bln10_l_5_9+bln11_l_5_9+bln12_l_5_9) AS l_5_9,
			(bln1_p_5_9+bln2_p_5_9+bln3_p_5_9+bln4_p_5_9+bln5_p_5_9+bln6_p_5_9+bln7_p_5_9+bln8_p_5_9+bln9_p_5_9+bln10_p_5_9+bln11_p_5_9+bln12_p_5_9) AS p_5_9,
			(bln1_l_10_14+bln2_l_10_14+bln3_l_10_14+bln4_l_10_14+bln5_l_10_14+bln6_l_10_14+bln7_l_10_14+bln8_l_10_14+bln9_l_10_14+bln10_l_10_14+bln11_l_10_14+bln12_l_10_14) AS l_10_14,
			(bln1_p_10_14+bln2_p_10_14+bln3_p_10_14+bln4_p_10_14+bln5_p_10_14+bln6_p_10_14+bln7_p_10_14+bln8_p_10_14+bln9_p_10_14+bln10_p_10_14+bln11_p_10_14+bln12_p_10_14) AS p_10_14,
			(bln1_l_15_19+bln2_l_15_19+bln3_l_15_19+bln4_l_15_19+bln5_l_15_19+bln6_l_15_19+bln7_l_15_19+bln8_l_15_19+bln9_l_15_19+bln10_l_15_19+bln11_l_15_19+bln12_l_15_19) AS l_15_19,
									(bln1_p_15_19+bln2_p_15_19+bln3_p_15_19+bln4_p_15_19+bln5_p_15_19+bln6_p_15_19+bln7_p_15_19+bln8_p_15_19+bln9_p_15_19+bln10_p_15_19+bln11_p_15_19+bln12_p_15_19) AS p_15_19,
									(bln1_l_20_24+bln2_l_20_24+bln3_l_20_24+bln4_l_20_24+bln5_l_20_24+bln6_l_20_24+bln7_l_20_24+bln8_l_20_24+bln9_l_20_24+bln10_l_20_24+bln11_l_20_24+bln12_l_20_24) AS l_20_24,
									(bln1_p_20_24+bln2_p_20_24+bln3_p_20_24+bln4_p_20_24+bln5_p_20_24+bln6_p_20_24+bln7_p_20_24+bln8_p_20_24+bln9_p_20_24+bln10_p_20_24+bln11_p_20_24+bln12_p_20_24) AS p_20_24,
									(bln1_l_25_29+bln2_l_25_29+bln3_l_25_29+bln4_l_25_29+bln5_l_25_29+bln6_l_25_29+bln7_l_25_29+bln8_l_25_29+bln9_l_25_29+bln10_l_25_29+bln11_l_25_29+bln12_l_25_29) AS l_25_29,
									(bln1_p_25_29+bln2_p_25_29+bln3_p_25_29+bln4_p_25_29+bln5_p_25_29+bln6_p_25_29+bln7_p_25_29+bln8_p_25_29+bln9_p_25_29+bln10_p_25_29+bln11_p_25_29+bln12_p_25_29) AS p_25_29,
									(bln1_l_30_34+bln2_l_30_34+bln3_l_30_34+bln4_l_30_34+bln5_l_30_34+bln6_l_30_34+bln7_l_30_34+bln8_l_30_34+bln9_l_30_34+bln10_l_30_34+bln11_l_30_34+bln12_l_30_34) AS l_30_34,
									(bln1_p_30_34+bln2_p_30_34+bln3_p_30_34+bln4_p_30_34+bln5_p_30_34+bln6_p_30_34+bln7_p_30_34+bln8_p_30_34+bln9_p_30_34+bln10_p_30_34+bln11_p_30_34+bln12_p_30_34) AS p_30_34,
									(bln1_l_35_39+bln2_l_35_39+bln3_l_35_39+bln4_l_35_39+bln5_l_35_39+bln6_l_35_39+bln7_l_35_39+bln8_l_35_39+bln9_l_35_39+bln10_l_35_39+bln11_l_35_39+bln12_l_35_39) AS l_35_39,
									(bln1_p_35_39+bln2_p_35_39+bln3_p_35_39+bln4_p_35_39+bln5_p_35_39+bln6_p_35_39+bln7_p_35_39+bln8_p_35_39+bln9_p_35_39+bln10_p_35_39+bln11_p_35_39+bln12_p_35_39) AS p_35_39,
									(bln1_l_40_44+bln2_l_40_44+bln3_l_40_44+bln4_l_40_44+bln5_l_40_44+bln6_l_40_44+bln7_l_40_44+bln8_l_40_44+bln9_l_40_44+bln10_l_40_44+bln11_l_40_44+bln12_l_40_44) AS l_40_44,
									(bln1_p_40_44+bln2_p_40_44+bln3_p_40_44+bln4_p_40_44+bln5_p_40_44+bln6_p_40_44+bln7_p_40_44+bln8_p_40_44+bln9_p_40_44+bln10_p_40_44+bln11_p_40_44+bln12_p_40_44) AS p_40_44,
									(bln1_l_45_49+bln2_l_45_49+bln3_l_45_49+bln4_l_45_49+bln5_l_45_49+bln6_l_45_49+bln7_l_45_49+bln8_l_45_49+bln9_l_45_49+bln10_l_45_49+bln11_l_45_49+bln12_l_45_49) AS l_45_49,
									(bln1_p_45_49+bln2_p_45_49+bln3_p_45_49+bln4_p_45_49+bln5_p_45_49+bln6_p_45_49+bln7_p_45_49+bln8_p_45_49+bln9_p_45_49+bln10_p_45_49+bln11_p_45_49+bln12_p_45_49) AS p_45_49,
									(bln1_l_50_54+bln2_l_50_54+bln3_l_50_54+bln4_l_50_54+bln5_l_50_54+bln6_l_50_54+bln7_l_50_54+bln8_l_50_54+bln9_l_50_54+bln10_l_50_54+bln11_l_50_54+bln12_l_50_54) AS l_50_54,
									(bln1_p_50_54+bln2_p_50_54+bln3_p_50_54+bln4_p_50_54+bln5_p_50_54+bln6_p_50_54+bln7_p_50_54+bln8_p_50_54+bln9_p_50_54+bln10_p_50_54+bln11_p_50_54+bln12_p_50_54) AS p_50_54,
									(bln1_l_55_59+bln2_l_55_59+bln3_l_55_59+bln4_l_55_59+bln5_l_55_59+bln6_l_55_59+bln7_l_55_59+bln8_l_55_59+bln9_l_55_59+bln10_l_55_59+bln11_l_55_59+bln12_l_55_59) AS l_55_59,
									(bln1_p_55_59+bln2_p_55_59+bln3_p_55_59+bln4_p_55_59+bln5_p_55_59+bln6_p_55_59+bln7_p_55_59+bln8_p_55_59+bln9_p_55_59+bln10_p_55_59+bln11_p_55_59+bln12_p_55_59) AS p_55_59,
									(bln1_l_60_65+bln2_l_60_65+bln3_l_60_65+bln4_l_60_65+bln5_l_60_65+bln6_l_60_65+bln7_l_60_65+bln8_l_60_65+bln9_l_60_65+bln10_l_60_65+bln11_l_60_65+bln12_l_60_65) AS l_60_65,
									(bln1_p_60_65+bln2_p_60_65+bln3_p_60_65+bln4_p_60_65+bln5_p_60_65+bln6_p_60_65+bln7_p_60_65+bln8_p_60_65+bln9_p_60_65+bln10_p_60_65+bln11_p_60_65+bln12_p_60_65) AS p_60_65,
									(bln1_l_65+bln2_l_65+bln3_l_65+bln4_l_65+bln5_l_65+bln6_l_65+bln7_l_65+bln8_l_65+bln9_l_65+bln10_l_65+bln11_l_65+bln12_l_65) AS l_65,
									(bln1_p_65+bln2_p_65+bln3_p_65+bln4_p_65+bln5_p_65+bln6_p_65+bln7_p_65+bln8_p_65+bln9_p_65+bln10_p_65+bln11_p_65+bln12_p_65) AS p_65,
									(bln1_l+bln2_l+bln3_l+bln4_l+bln5_l+bln6_l+bln7_l+bln8_l+bln9_l+bln10_l+bln11_l+bln12_l) AS l,
									(bln1_p+bln2_p+bln3_p+bln4_p+bln5_p+bln6_p+bln7_p+bln8_p+bln9_p+bln10_p+bln11_p+bln12_p) AS p,
									(bln1_l_p+bln2_l_p+bln3_l_p+bln4_l_p+bln5_l_p+bln6_l_p+bln7_l_p+bln8_l_p+bln9_l_p+bln10_l_p+bln11_l_p+bln12_l_p) AS lp,thn_l,thn_p,thn_l_p							
								FROM icd10_stat WHERE icdid={$rs->fields['icdid']} AND tipe=$tipe AND tahun=$y";					/*}}}*/
				$rs_child = $base->dbquery($sql);
				if (!$rs_child->EOF)
				{					
					$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td><td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">'.$rs_child->fields['l_0'].'</td><td align="right" valign="top">'.$rs_child->fields['p_0'].'</td><td align="right" valign="top">'.$rs_child->fields['l_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['p_1_4'].'</td><td align="right" valign="top">'.$rs_child->fields['l_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['p_5_9'].'</td><td align="right" valign="top">'.$rs_child->fields['l_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['p_10_14'].'</td><td align="right" valign="top">'.$rs_child->fields['l_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['p_15_19'].'</td><td align="right" valign="top">'.$rs_child->fields['l_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['p_20_24'].'</td><td align="right" valign="top">'.$rs_child->fields['l_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['p_25_29'].'</td><td align="right" valign="top">'.$rs_child->fields['l_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['p_30_34'].'</td><td align="right" valign="top">'.$rs_child->fields['l_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['p_35_39'].'</td><td align="right" valign="top">'.$rs_child->fields['l_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['p_40_44'].'</td><td align="right" valign="top">'.$rs_child->fields['l_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['p_45_49'].'</td><td align="right" valign="top">'.$rs_child->fields['l_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['p_50_54'].'</td><td align="right" valign="top">'.$rs_child->fields['l_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['p_55_59'].'</td><td align="right" valign="top">'.$rs_child->fields['l_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_60_65'].'</td><td align="right" valign="top">'.$rs_child->fields['l_65'].'</td><td align="right" valign="top">'.$rs_child->fields['p_65'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_p'].'</td><td align="right" valign="top">'.$rs_child->fields['thn_l_p'].'</td></tr>';
					$l_0+=$rs_child->fields['l_0'];
					$p_0+=$rs_child->fields['p_0'];
					$l_1_4+=$rs_child->fields['l_1_4'];
					$p_1_4+=$rs_child->fields['p_1_4'];
					$l_5_9+=$rs_child->fields['l_5_9'];
					$p_5_9+=$rs_child->fields['p_5_9'];
					$l_10_14+=$rs_child->fields['l_10_14'];
					$p_10_14+=$rs_child->fields['p_10_14'];
					$l_15_19+=$rs_child->fields['l_15_19'];
					$p_15_19+=$rs_child->fields['p_15_19'];
					$l_20_24+=$rs_child->fields['l_20_24'];
					$p_20_24+=$rs_child->fields['p_20_24'];
					$l_25_29+=$rs_child->fields['l_25_29'];
					$p_25_29+=$rs_child->fields['p_25_29'];
					$l_30_34+=$rs_child->fields['l_30_34'];
					$p_30_34+=$rs_child->fields['p_30_34'];
					$l_35_39+=$rs_child->fields['l_35_39'];
					$p_35_39+=$rs_child->fields['p_35_39'];
					$l_40_44+=$rs_child->fields['l_40_44'];
					$p_40_44+=$rs_child->fields['p_40_44'];
					$l_45_49+=$rs_child->fields['l_45_49'];
					$p_45_49+=$rs_child->fields['p_45_49'];
					$l_50_54+=$rs_child->fields['l_50_54'];
					$p_50_54+=$rs_child->fields['p_50_54'];
					$l_55_59+=$rs_child->fields['l_55_59'];
					$p_55_59+=$rs_child->fields['p_55_59'];
					$l_60_65+=$rs_child->fields['l_60_65'];
					$p_60_65+=$rs_child->fields['p_60_65'];
					$l_65+=$rs_child->fields['l_65'];
					$p_65+=$rs_child->fields['p_65'];
					$thn_l+=$rs_child->fields['thn_l'];
					$thn_p+=$rs_child->fields['thn_p'];
					$thn_l_p+=$rs_child->fields['thn_l_p'];					
				}
				else
				{
					$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td>
<td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td></tr>';
				}
			}
			else
			{
				$child='<tr bgcolor="#FFFFFF"><td align="center" valign="top">'.$rs->fields['kode'].'</td>
<td align="left" valign="top">'.$rs->fields['nama'].'</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td><td align="right" valign="top">-&nbsp;</td></tr>';
			}
			$tpl->assignDynamic('row',array(
							'CHILD'	=>	$child
							));					
			$tpl->parseConcatDynamic('row');
			$igid_parent=$rs->fields['igid'];
			$rs->MoveNext();
			$no++;
		}
		$jumlah='<tr bgcolor="#FFFFFF"><td colspan="2" align="center" valign="top" bgcolor="#CCCCCC"><strong>'.$base->getLang('JUMLAH').'</strong></td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_0.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_1_4.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_5_9.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_10_14.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_15_19.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_20_24.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_25_29.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_30_34.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_35_39.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_40_44.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_45_49.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_50_54.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_55_59.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_60_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$l_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$p_65.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_p.'</td><td align="right" valign="top" bgcolor="#CCCCCC">'.$thn_l_p.'</td></tr>';
		$tpl->assignDynamic('row',array(
					'PARENT'	=>	'',
					'CHILD'	=>	'',
					'JUMLAH'	=>	$jumlah
								));
		$tpl->parseConcatDynamic('row');
		
        $city =  $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
        $company = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'");
        $address = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_address'");
        $phone = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'");
        $province = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'provinsi'");

        $tpl->assign(array(
            'VCOMPANY'  => $company,
            'VADDRESS'  => $address,
            'PHONEFAX'  => 'Phone/Fax',
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $province
        ));

		$this->tpl = $tpl;
	}	/*}}}*/
	

   function sub_rekap_tag_rajal($base)/*{{{*/
	 {
		  $tpl = $base->_get_tpl("rekap_tag_rajal.html");
		
		    $tpl->assign(array(
            'VTITLE'  => 'Undre constracte',
            'VNAME'  => 'by Luthfi',
       		 ));
		  $this->tpl =& $tpl;
	 }/*}}}*/
 function sub_rekap_tag_rain($base)/*{{{*/
	 {
		  $tpl = $base->_get_tpl("rekap_tag_rain.html");
		 $tpl->assign(array(
            'VTITLE'  => 'Undre constracte',
            'VNAME'  => 'by Luthfi',
       		 ));
		  $this->tpl =& $tpl;
	 }/*}}}*/


 function sub_package_listing($base)/*{{{*/
  {

    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    	//apakah dibuatkan file excel??
		$xls = $this->get_var('xls','');
   
	 	//tambah header
	 	//tambah header
	  $tpl->assign('ONE','<table width="95%" border="0" align="center" cellpadding="0" cellspacing="1" id="tbl_normal">
    <tr> 
      <td colspan="5" width="65%" align="center" valign="top"><strong>{RS NAME}</strong><br /><br />
        {RS ADDRESS},<br />  {RS CITY}<br />
        {RS PHONE}<br />
        <br />
        <strong>PACKAGE LISTING SUMMARY REPORT</strong> </td>
    </tr>
		</table><br />');
		$tpl->parseConcat();
		
		//add query nyua		
		$urladd = "<a href=\"index.php?mod=report_noheader&cmd=package_listing_detail";
		if (!$xls)
			$sql = "select ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkcode) as tdkcode , ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkname) as tdkname,format_money(item_price),format_money(package_price),ptiid from v_package_listing WHERE 1=1 {OWHERE} " ;
    else
			$sql = "select tdkcode , tdkname,item_price,package_price,ptiid from v_package_listing WHERE 1=1 {OWHERE} " ;
		
	  //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing','list');
    //hack: replace sql from us
		 $ag->modval['list']['title']  = '';
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['export_xls'] = '';
		if (!$xls)
   	 $ag->modval['list']['search_fields'] = 'f[tdkname]=Package Description';
		
		
		$ag->do_list($base);
	
		if ($xls)
    {
      header('content-type: application/vnd.ms-excel');
      header("Content-Disposition: attachment; filename=PackageSummary.xls");
    }

		
		
		$tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

		
    $tpl->assign('ONE',"<br />
				<div><input type='button' name='toxls' value='To XLS' class='buttons' onclick=\"window.location.href='print.php?mod=report_noheader&xls=true&cmd=package_listing&".MYSID."'\"></div>");$tpl->parseConcat();

   $tpl->assign('ONE',"<br />
				<div><input type='button' name='add_package' value='Add Package' class='buttons' onclick=\"window.location.href='index.php?mod=package&cmd=add_paket&".MYSID."'\"></div>");$tpl->parseConcat();
    $this->info_rs($base, $tpl);
	

    $this->tpl = $tpl;
  }/*}}}*/
	 
	 
	 function sub_package_listing_detail($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');

   
	 	//tambah header
	  $tpl->assign('ONE','<table width="95%" border="0" align="center" cellpadding="0" cellspacing="1" id="tbl_normal">
    <tr> 
      <td colspan="5" width="65%" align="center" valign="top"><strong>{RS NAME}</strong><br /><br />
        {RS ADDRESS},<br /> {RS CITY}<br />
        {RS PHONE}<br />
        <br />
        <strong>PACKAGE LISTING DETAIL REPORT</strong> </td>
    </tr>
		</table><br />');
		$tpl->parseConcat();

		
    $key = strtolower($this->get_var('ptiid'));
		$xls = $this->get_var('xls','');
		//tampilkan table untuk masternya
		if (!$xls)
			$sql = "select '<b>' ||  tdkcode || '</b>', tdkname,format_money(item_price), '<b>' ||  format_money(package_price) || '</b>',ptiid from v_package_listing WHERE 1=1 {OWHERE} AND ptiid = ".  $key;
    else
			$sql = "select tdkcode , tdkname,item_price,package_price,ptiid from v_package_listing WHERE 1=1 {OWHERE} AND ptiid = ".  $key;

		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
		$ag->modval['list']['search_fields'] = '';
    $ag->modval['list']['title'] = "";
		$ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
		$tpl->assign('ONE','<br /> ');
		$tpl->parseConcat();

		
		//ini tampilkan table untuk detailnya
		if (!$xls)
			$sql = "select item_code, item_name,format_money(item_price),qty,format_money(package_price) from v_package_listing_detail WHERE true {OWHERE} AND ptiid = ".  $key;
    else
			$sql = "select item_code, item_name,item_price,qty, package_price from v_package_listing_detail WHERE true {OWHERE} AND ptiid = ".  $key;
	
		$sql .= " ORDER by item_code";

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing_detail','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->do_list($base);
		
		if ($xls)
    {
      header('content-type: application/vnd.ms-excel');
      header("Content-Disposition: attachment; filename=PackageListing.xls");
    }
		
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    $tpl->assign('ONE',"<br />
				<div><input type='button' name='toxls' value='To XLS' class='buttons' onclick=\"window.location.href='print.php?mod=report_noheader&xls=true&ptiid=".$key."&cmd=package_listing_detail&".MYSID."'\"></div>");$tpl->parseConcat();


 		//untuk legendnya belum dipake
 /*   $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        </td></tr></table>');*/
  //  $tpl->parseConcat();
    $this->info_rs($base, $tpl);
    $this->tpl = $tpl;
  }/*}}}*/
  function sub_poli_dok_versi_orang_lembang($base)
  {
  	$base->db->debug = false;
    $is_excel=$this->get_var('is_excel',0);
    
    if($is_excel==1){
         $tpl = $base->_get_tpl('lap_poli_versi_orang_lembang_excel.html');
         header('content-type: application/vnd.ms-excel');
		 header('Content-Disposition: attachment; filename=rekap_kunjungan_pasien_poliklinik.xls');
    }else
  	     $tpl = $base->_get_tpl('lap_poli_versi_orang_lembang.html');
         
	$dp   = new dateparse;
	$tpl1 = & $tpl->defineDynamicBlock('row');
	$tpl2 = & $tpl1->defineDynamicBlock('row1');
	
	$var_be=$this->get_var('var_be',0);
	$is_malam=$this->get_var('is_malam');
	$tipe_pasien=$this->get_var('tipe_pasien');	
    //print_r($this->P);
    $btnSubmit	= $this->get_var('login_button','');	
	if($btnSubmit == ''){
	  $tpl->assign('DTABEL', 'none');
	}else{
	  $tpl->assign('DTABEL', '');
	}
        
	if($is_malam=='t') {
		$s_pagi = '';
		$s_sore = 'selected';
	} 
	if($is_malam=='f') {
		$s_pagi = 'selected';
		$s_sore = '';
	}
	
	if($tipe_pasien=='l') {
		$s_baru = '';
		$s_lama = 'selected';
	} 
	if($tipe_pasien=='b') {
		$s_baru = 'selected';
		$s_lama = '';
	}
	
	if($is_malam!='') $sql1 .= " AND is_malam='".$is_malam."' ";
	if($tipe_pasien!='')
		if($tipe_pasien=='b') $sql1 .= " AND cregpid < 2";
		else $sql1 .= " AND cregpid > 1";
	
	$tpl->defineDynamicBlock('row');
	//$dt = $this->fill_date_options($base,$tpl);
	$start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));		
		
	
	$tpl->assign(array(
		'DATE' => $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
		'SID'	 => MYSID,
        'tgl1' => $start,
        'tgl2' => $end,        
	));
	
	$sql = "SELECT a.did, a.name_formal FROM department a
			WHERE a.is_sub_dept='t' AND a.dept_type='0' and a.did != '61'
			ORDER BY LOWER(a.name_formal)";
	$rs = $base->dbQuery($sql);
	if($rs->EOF) 
		$tpl->assign('row', '');
	else {
		$total = 0;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
							'VPOLI' =>	$rs->fields['name_formal'],											
					));
			
			$sql2 = "
					SELECT c.nama, b.did, c.pid
						   , (SELECT SUM(cregpid) FROM (
									 SELECT COUNT(regpid) as cregpid, pid, is_malam
									 FROM regpatient
									 WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr=b.did
										   AND doctor_id=c.pid AND date(reg_date) BETWEEN '".$start."'
										   AND '".$end."'
									 GROUP BY pid, is_malam
												   ) x
							 WHERE 1=1 $sql1) as total_patients_per_doctor
						   , (SELECT SUM(cregpid) FROM (
									 SELECT COUNT(regpid) as cregpid, pid, is_malam
									 FROM regpatient
									 WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr=b.did
										   AND date(reg_date) BETWEEN '".$start."' AND '".$end."'
									 GROUP BY pid, is_malam
												   ) x
							 WHERE 1=1 $sql1) as total_patients
					FROM doctor_dept b 
						 JOIN list_dokter c ON c.empid=b.empid			
					WHERE b.did=".$rs->fields['did']."		
					ORDER BY LOWER(c.nama)
					";
			$rs2 = $base->dbQuery($sql2);
			$vt_sum = 0;
			if($rs2->EOF) {
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	'',
						'VST'		=>	'',
						'VP'		=>	'',
						'VDE'		=>	'',
					));
			} else {
				while(!$rs2->EOF) 				
				{
					if(@intval($rs2->fields['total_patients'])==0)
						$vpersentase = 0;
					else
						$vpersentase = ((@intval($rs2->fields['total_patients_per_doctor']) / @intval($rs2->fields['total_patients'])) * 100);
					
					$href="<a href=\"?mod=report_poli_detail&start=".$start."&end=".$end."&dok=".$rs2->fields['pid']."&poli=".$rs->fields['did']."&is_malam=".$is_malam."&tipe_pasien=".$tipe_pasien."&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'poli_detail','900','650','yes');return false;\">[ Detail ]</a>";
										
					$tpl1->assignDynamic('row1',array(
					'VDOK' 		=>	$rs2->fields['nama'],
					'VST'		=>	@intval($rs2->fields['total_patients_per_doctor']),
					'VP'		=>	round($vpersentase, 2),
					'VDE'		=>	(@intval($rs2->fields['total_patients_per_doctor']) == 0)?'<FONT COLOR="#CCCCCC">[ Detail ]</FONT>':$href,
					));
					$vt_sum += @intval($rs2->fields['total_patients_per_doctor']);
					
					$tpl1->parseConcatDynamic('row1');
					$rs2->moveNext();
				}
			}
			
			$tpl->assignDynamic('row',array(
			'VT' =>	$vt_sum,				
			));
			
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
			$total += $vt_sum;
			$rs->moveNext();
		}
	}		
	
	$tpl->assign(array(
		'POLI / DOK'	=>	$base->getLang('Poliklinik') . ' / ' . $base->getLang('Dokter'),
		'ST'			=>	$base->getLang('Total Pasien'),
		'P'				=>	$base->getLang('Persentase'),
		'VTot'			=> $total,
		
		'REKAPITULASI_DATA_KUNJUNGAN_POLIKILNIK_PER_DOKTER'	=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
		'PERIODA'		=>$base->getlang('PERIODE'),
		'Tampil'		=>$base->getlang('Tampil'),
		'Tutup'			=>$base->getlang('Tutup'),
		'Pagi'			=>	$base->getLang('Pagi'),
		'Sore'			=>	$base->getLang('Sore'),
		'Baru'			=>	$base->getLang('Pasien Baru'),
		'Lama'			=>	$base->getLang('Pasien Lama'),
		'S_Pagi'		=>	$s_pagi,
		'S_Sore'		=>	$s_sore,
		'S_Baru'		=>	$s_baru,
		'S_Lama'		=>	$s_lama,
        'is_malam'		=>	$is_malam,
        'tipe_pasien'		=>	$tipe_pasien,
	));
	
	$this->tpl = $tpl;
  } 
  
  //function sub_poli_dok_versi_orang_lembang($base)
 /* {
  	$base->db->debug = false;
  	$tpl = $base->_get_tpl('lap_poli_versi_orang_lembang.html');
	$dp = new dateparse;
	$tpl1 = & $tpl->defineDynamicBlock('row');
	$tpl2 = & $tpl1->defineDynamicBlock('row1');
	
	$var_be=$this->get_var('var_be',0);
	$is_malam=$this->get_var('is_malam');
	$tipe_pasien=$this->get_var('tipe_pasien');	
	
	if($is_malam=='t') {
		$s_pagi = '';
		$s_sore = 'selected';
	} 
	if($is_malam=='f') {
		$s_pagi = 'selected';
		$s_sore = '';
	}
	
	if($tipe_pasien=='l') {
		$s_baru = '';
		$s_lama = 'selected';
	} 
	if($tipe_pasien=='b') {
		$s_baru = 'selected';
		$s_lama = '';
	}
	
	if($is_malam!='') $sql1 .= " AND is_malam='".$is_malam."' ";
	if($tipe_pasien!='')
		if($tipe_pasien=='b') $sql1 .= " AND cregpid < 2";
		else $sql1 .= " AND cregpid > 1";
	
	$tpl->defineDynamicBlock('row');
	$dt = $this->fill_date_options($base,$tpl);
	
	
	$tpl->assign(array(
		'DATE' => $base->getlang('PERIODE') . ' : ' . $dp->isodate2string($dt['start']).' - '.$dp->isodate2string($dt['end']),
		'SID'	 => MYSID,
	));
	
	$sql = "SELECT a.did, a.name_formal FROM department a
			WHERE a.is_sub_dept='t' AND a.dept_type='0' and a.did != '61'
			ORDER BY LOWER(a.name_formal)";
	$rs = $base->dbQuery($sql);
	if($rs->EOF) 
		$tpl->assign('row', '');
	else {
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
							'VPOLI' =>	$rs->fields['name_formal'],											
					));
			
			$sql2 = "
					SELECT c.nama, b.did, c.pid
						   , (SELECT SUM(cregpid) FROM (
									 SELECT COUNT(regpid) as cregpid, pid, is_malam
									 FROM regpatient
									 WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr=b.did
										   AND doctor_id=c.pid AND date(reg_date) BETWEEN '".$dt['start']."'
										   AND '".$dt['end']."'
									 GROUP BY pid, is_malam
												   ) x
							 WHERE 1=1 $sql1) as total_patients_per_doctor
						   , (SELECT SUM(cregpid) FROM (
									 SELECT COUNT(regpid) as cregpid, pid, is_malam
									 FROM regpatient
									 WHERE is_inpatient='f' AND is_icu ='f' AND current_dept_nr=b.did
										   AND date(reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									 GROUP BY pid, is_malam
												   ) x
							 WHERE 1=1 $sql1) as total_patients
					FROM doctor_dept b 
						 JOIN list_dokter c ON c.empid=b.empid			
					WHERE b.did=".$rs->fields['did']."		
					ORDER BY LOWER(c.nama)
					";
			$rs2 = $base->dbQuery($sql2);
			if($rs2->EOF) {
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	'',
						'VST'		=>	'',
						'VP'		=>	''
					));
			} else {
				$vt_sum = 0;
				while(!$rs2->EOF) 				
				{
					if(@intval($rs2->fields['total_patients'])==0)
						$vpersentase = 0;
					else
						$vpersentase = ((@intval($rs2->fields['total_patients_per_doctor']) / @intval($rs2->fields['total_patients'])) * 100);
					
					$href="<a href=\"?mod=report_poli_detail&start=".$dt['start']."&end=".$dt['end']."&dok=".$rs2->fields['pid']."&poli=".$rs->fields['did']."&is_malam=".$is_malam."&tipe_pasien=".$tipe_pasien."&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'poli_detail','900','650','yes');return false;\">[ Detail ]</a>";
										
					$tpl1->assignDynamic('row1',array(
						'VDOK' 		=>	$rs2->fields['nama'],
						'VST'		=>	@intval($rs2->fields['total_patients_per_doctor']),
						'VP'		=>	round($vpersentase, 2),
						'VDE'		=>	(@intval($rs2->fields['total_patients_per_doctor']) == 0)?'<FONT COLOR="#CCCCCC">[ Detail ]</FONT>':$href,
					));
					
					$vt_sum += $rs2->fields['total_patients_per_doctor'];
					
					$tpl1->parseConcatDynamic('row1');
					$rs2->moveNext();
				}
			}
			
			$tpl->assignDynamic('row',array(
							'VT'	=>	$vt_sum,				
					));
			
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
			$rs->moveNext();
		}
	}		
	
	$tpl->assign(array(
		'POLI / DOK'	=>	$base->getLang('Poliklinik') . ' / ' . $base->getLang('Dokter'),
		'ST'			=>	$base->getLang('Total Pasien'),
		'P'				=>	$base->getLang('Persentase'),
		
		'REKAPITULASI_DATA_KUNJUNGAN_POLIKILNIK_PER_DOKTER'	=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Poliklinik'),
		'PERIODA'		=>$base->getlang('PERIODE'),
		'Tampil'		=>$base->getlang('Tampil'),
		'Tutup'			=>$base->getlang('Tutup'),
		'Pagi'			=>	$base->getLang('Pagi'),
		'Sore'			=>	$base->getLang('Sore'),
		'Baru'			=>	$base->getLang('Pasien Baru'),
		'Lama'			=>	$base->getLang('Pasien Lama'),
		'S_Pagi'		=>	$s_pagi,
		'S_Sore'		=>	$s_sore,
		'S_Baru'		=>	$s_baru,
		'S_Lama'		=>	$s_lama,
	));
	
	$this->tpl = $tpl;
  }  */
  
  # Tanggal 30 Januari 2008
	# programmer : Haekal
	# fungsi ini tidak memakai fasilitas table icd10_stat_daily
	# karena table tsb tidak bisa mengikuti lagi sesuai kebutuhan yang dipakai
	# seperti di lap ini yang dimunculkan kasus baru nya saja jadi yang ditampilkan "group by diagnosa" walaupun
	# dipasien tersebut sudah ada lebih dari 1 diagnosa yang sama
	# sedangkan di table icd10_stat_daily itu sistemnya update bukan insert 
  function sub_rl2b($base)
  {  	
  	//$base->db->debug = true;
    $tipe = $this->get_var('tipe', 1);
    if($this->get_var('to_excel')) {
      $tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
      if($tipe==2) $type_name = "rl2a";
      elseif($tipe==1) $type_name = "rl2b";
      elseif($tipe==3) $type_name = "rl2b1";
      else $type_name = "rl2a1";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
    } else $tpl = $base->_get_tpl('rl2b.html');
    $tpl->defineDynamicBlock('row');        
    
    /*$day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
          
    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
        $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
        $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
        $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
        ));
    }*/
    $tgl	= $this->get_var('tgl1',date('d-m-Y'));		
	$tgl2	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
        'tgl1' => $tgl,
        'tgl2' => $tgl2,
    ));
    
    if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
    elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
    elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
    else $sqltipe = " WHERE a.check_rl2a1 = 't'";
    
    $sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
        FROM icd_diagnosa a 
        $sqltipe 
       ORDER BY  a.page,a.no_urut ";    
	   //-- ORDER BY lower(a.no_dtd), lower(a.diagnosa_name)";
    $p = new TeraNavbar($base);   
    if($this->get_var('to_excel'))
    {
      $rs = $base->dbquery($sql);
    }
    else
    {
      $rs = $rss = $p->Execute($sql,'47','47');
    }
	
    $l = "";
    $links = $p->getlinks("all", "on");
	$tot_page = 0;
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
	  $tot_page++;
    }
    $tpl->assign('PREVNEXT',$l);
    
    if($rs->EOF) $tpl->assign('row', '');
    else {    
	  // -------------------------- START: ngitung jumlah totalnya ----------------------------------
	  $rs2 = $base->dbQuery($sql);
	  while(!$rs2->EOF && (intval($this->get_var('row'))>=($tot_page-3)))
	  { 
	  	$sqd = "
          SELECT DISTINCT w.pid
               , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
               , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
               , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
               , w.sex , x.kasus
                --, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          --WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
					WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
							AND z.is_inpatient='f'
		AND x.is_utama='t'
              AND y.icddid = ".$rs2->fields['icddid']."
			  ";        
        #$rd2 = $base->dbQuery($sqd . " GROUP BY w.pid,w.sex, x.kasus, z.discharge_date, w.date_birth"); 
        $rd2 = $base->dbQuery($sqd); 
        $data = array();        
        if($rd2->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd2->EOF)
          {
            if($rd2->fields['kasus']==1) 
            {
              if ($rd2->fields['umur'] < 1 && $rd2->fields['umur_bln'] < 1 && $rd2->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd2->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd2->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd2->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd2->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd2->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd2->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd2->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            }
          
            $rd2->moveNext();
          }
        }
                
        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];
				
				if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);            
          $vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(b.regpid)
            from patient_icd a, regpatient b
            where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs2->fields['icddid']}";
          $rs_tp = $base->dbGetOne($sql_tp);                  
          $vtp += @intval($rs_tp);
        }
				$rs2->moveNext();
	  }
	  // -------------------------- END: ngitung jumlah totalnya ------------------------------------
      $row = $this->get_var('row');
      $i = ($row * 47) + 1;   
      #$vhr0_28 = $vhr_28_1 = $vbln1_4 = $vbln5_14 = $vbln15_24 = $vbln25_44 = $vbln45_65 = $vbln65 = 0;
      #$vkbl = $vkbp = 0;
      #$vtp = 0;
      while(!$rs->EOF)
      {	
        $sqd = "
          SELECT DISTINCT w.pid
               , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
               , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
               , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
               , w.sex , x.kasus
                --, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          --WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
					WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
							AND z.is_inpatient='f'
		AND x.is_utama='t'
              AND y.icddid = ".$rs->fields['icddid']."
			  ";        
        #$rd = $base->dbQuery($sqd . " GROUP BY w.pid,w.sex, x.kasus, z.discharge_date, w.date_birth"); 
        $rd = $base->dbQuery($sqd); 
        $data = array();        
        if($rd->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd->EOF)
          {
            if($rd->fields['kasus']==1) 
            {
              if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            }
          
            $rd->moveNext();
          }
        }
                
/*        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];  
*/        
        if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);            
          #$vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(b.regpid)
            from patient_icd a, regpatient b
            where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}";
          $rs_tp = $base->dbGetOne($sql_tp);                  
          #$vtp += @intval($rs_tp);
        }
		
		$link_detail='?kabupaten='.$kabupaten.'&mod=report_noheader&tipe='.$tipe.'&start='.$tgl.'&end='.$tgl2.'&cmd=rl_detail&in=f&icdid='.$rs->fields['icddid'];
        if($data['hr0_28']<=0) $umur_1=0;
        else  $umur_1='<a href="'.$link_detail.'&umur=1" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr0_28'].'</font></a>';
        
        if($data['hr_28_1']<=0) $umur_2='0';
        else  $umur_2='<a href="'.$link_detail.'&umur=2" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['hr_28_1'].'</font></a>';
        
        if($data['bln1_4']<=0) $umur_3='0';
        else  $umur_3='<a href="'.$link_detail.'&umur=3" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln1_4'].'</font></a>';
        
        if($data['bln5_14']<=0) $umur_4='0';
        else  $umur_4='<a href="'.$link_detail.'&umur=4" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln5_14'].'</font></a>';
        
        if($data['bln15_24']<=0) $umur_5='0';
        else  $umur_5='<a href="'.$link_detail.'&umur=5" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln15_24'].'</font></a>';
        
        if($data['bln25_44']<=0) $umur_6='0';
        else  $umur_6='<a href="'.$link_detail.'&umur=6" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln25_44'].'</font></a>';
        
        if($data['bln45_65']<=0) $umur_7='0';
        else  $umur_7='<a href="'.$link_detail.'&umur=7" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln45_65'].'</font></a>';
        
        if($data['bln65']<=0) $umur_8='0';
        else  $umur_8='<a href="'.$link_detail.'&umur=8" onClick="NewWindow(this.href, \'usg_notes\', 900, 500, \'yes\');return false;"><font color="blue">'.$data['bln65'].'</font></a>';
        
        $tpl->assignDynamic('row', array(
            'no'    =>  $i,
            'dtd'   =>  $rs->fields['no_dtd'],
            'ndt'   =>  $rs->fields['no_terperinci'],
            'diag'    =>  $rs->fields['diagnosa_name'], 
            
            // kieu lah mangga weh
            'hr0_28'  =>  $umur_1,//$data['hr0_28'],
            'hr_28_1' =>  $umur_2,//$data['hr_28_1'],
            'bln1_4'  =>  $umur_3,//$data['bln1_4'],
            'bln5_14' =>  $umur_4,//$data['bln5_14'],
            'bln15_24'  =>  $umur_5,//$data['bln15_24'],
            'bln25_44'  =>  $umur_6,//$data['bln25_44'],
            'bln45_65'  =>  $umur_7,//$data['bln45_65'],
            'bln65'   =>  $umur_8,//$data['bln65'],
            
            'kbl'   =>  $data['kbl'],
            'kbp'   =>  $data['kbp'],
            'jkb'   =>  ($data['kbl'] + $data['kbp']),
            
            'tp'    =>  @intval($rs_tp),
        ));               
        unset($data);       
        $i++;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }       
    
    if ($tipe==1 || $tipe==3) {
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }
    if($tipe==2) $type_name = "RL2a";
      elseif($tipe==1) $type_name = "RL2b";
      elseif($tipe==3) $type_name = "RL2b1";
      else $type_name = "RL2a1";
      
    $tpl->assign(array(
	  'DISP_TOTAL' => (intval($this->get_var('row'))>=($tot_page-3))?'':'none',
      'hr0_28'  =>  $vhr0_28,
      'hr_28_1' =>  $vhr_28_1,
      'bln1_4'  =>  $vbln1_4,
      'bln5_14' =>  $vbln5_14,
      'bln15_24'  =>  $vbln15_24,
      'bln25_44'  =>  $vbln25_44,
      'bln45_65'  =>  $vbln45_65,
      'bln65'   =>  $vbln65,
      
      'kbl'   =>  $vkbl,
      'kbp'   =>  $vkbp,
      'jkb'   =>  ($vkbl + $vkbp),
      
      'tp'    =>  $vtp,
      
     // 'vd1'   =>  $day,
      //'vm1'   =>  $bln,
      //'vy1'   =>  $thn,
      //'vd2'   =>  $day2,
      //'vm2'   =>  $bln2,
      //'vy2'   =>  $thn2,
    
      'TIPE'            =>  $tipe,
      'MORBIDITAS'        =>  $base->getlang("Tingkat Morbiditas Pasien ($type_name)"),
      'Periode'         =>  $base->getlang('Periode'),
      'Tampil'          =>  $base->getlang('Tampil'),
      'No. Urut'          =>  $base->getlang('No.'),
      'No. DTD'         =>  $base->getlang('No. DTD'),
      'No. Daftar Terperinci'         =>  $base->getlang('No. Daftar Terperinci'),
      'GOLONGAN SEBAB-SEBAB SAKIT'      =>  $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
      'KASUS BARU MENURUT GOLONGAN U M U R' =>  $base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
      'KASUS BARU'        => $base->getlang('KASUS BARU'),
      'MENURUT SEX'       => $base->getlang('MENURUT SEX'),
      'JUMLAH'          => $base->getlang('JUMLAH'),
      'KASUS BARU'        => $base->getlang('KASUS BARU'),
      //'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
      'L'             => 'M',
      'P'             => 'F',
      'hr'            => $base->getLang('hari'),
      'Tutup'           => $base->getLang('Tutup'),   

      'vrl'           =>  'rl2b',
      'SID'           =>  MYSID,
	  'colom'		=> $row,	
      ));
    
	$this->info_rs($base, $tpl);
    $this->tpl = $tpl;
  }
  
  function sub_rl_detail($base)/*{{{*/
  {
    //$base->db->debug = true;
    $umur=$this->get_var('umur',0);
    $icdid=$this->get_var('icdid');
    $start_date=$this->get_var('start');
    $is_inpatient=$this->get_var('in');
    $end_date=$this->get_var('end');
    $tipe=$this->get_var('tipe');
    $kabupaten=$this->get_var('kabupaten','');
    $sqladd='';
    if($tipe==2) $sqltipe = " and d.uncheck_rl2a <> 't'";
    elseif($tipe==1) $sqltipe = " and d.uncheck_rl2b <> 't'";
    elseif($tipe==4) $sqltipe = " and d.check_rl2b1 = 't'";
    else $sqltipe = " and d.check_rl2a1 = 't'";
    if($kabupaten!='') $sqlkab=" and lower(w.kabupaten)='".strtolower($kabupaten)."'";//jika berdasarkan kabupatens
    if($umur=='1') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 1 
    			     and DATE_PART('month', AGE(z.discharge_date, w.date_birth)) < 1
    			     and DATE_PART('days', AGE(z.discharge_date, w.date_birth)) < 29 ";
    else if ($umur=='2') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 1 
    			     	   and (DATE_PART('month', AGE(z.discharge_date, w.date_birth)) >= 1
    			     	   or DATE_PART('days', AGE(z.discharge_date, w.date_birth)) >= 29) ";
    else if ($umur=='3') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 5 
    				   and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) >=1 ";
    else if ($umur=='4') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 15  
    				   and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) >=5";
    else if ($umur=='5') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 25 
    				   and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) >=15 ";
    else if ($umur=='6') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) < 45 
    				   and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) >=25 ";
    else if ($umur=='7') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) <= 65 
    				   and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) >=45 ";
    else if ($umur=='8') $sqladd=" and DATE_PART('year', AGE(z.discharge_date, w.date_birth)) > 65 ";
    $tpl = $base->_get_tpl('rl2b_detail.html');
    $tpl->defineDynamicBlock('row');
    $sql = "
          SELECT DISTINCT format_rm(w.pid) as mrn,w.pid,w.name_real
               , w.sex , x.kasus,y.kode , d.diagnosa_name, TO_CHAR(z.reg_date,'dd month yyyy') as regdate
               , doc.name_real as doc_name,z.regpid,z.current_dept_nr as did,x.kasus
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN icd_diagnosa d ON d.icddid=y.icddid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
             JOIN person doc ON doc.pid=z.doctor_id
		WHERE TO_CHAR(z.discharge_date,'YYYY') = '$start_date' 
		$sqladd
		AND z.is_inpatient='".$is_inpatient."' $sqltipe $sqlkab
              AND y.icddid = ".$icdid." order by w.name_real
			  ";
    $rs = $base->dbQuery($sql);
    $no=1;
    while(!$rs->EOF)
    {
    	if($rs->fields['sex']='m') $sex='male';
    	else $sex='female';
    	if($rs->fields['kasus']==1)
    	{
       		$tpl->assignDynamic('row', array(
            		'VNO' =>  $no,
            		'VICDID'  =>  $rs->fields['kode'],
            		'VMRN'  =>  $rs->fields['mrn'],
            		'SEX'  =>  $sex,
            		'NAME'   =>  $rs->fields['name_real'],
            		'REG_DATE'   =>  $rs->fields['regdate'],
            		'DOC_NAME'   =>  $rs->fields['doc_name'],
            		'DIAGNOSIS'   =>  $rs->fields['diagnosa_name'],
            		'FUNGSI'   =>  '<input type="button" class="buttons" value="{Rubah}" name="edit" onClick="window.location.replace(\'index.php?mod=patient_icd&from=report&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&did='.$rs->fields['did'].'\')">',
       		));
      		$no++;
      		$tpl->parseConcatDynamic('row');
      	}
      $rs->moveNext();
    }

    $tpl->assign(array(
	  'LIST PASIEN' => $base->getlang('LIST PASIEN'),
	  'No. Daftar Terperinci' => $base->getlang('No. Daftar Terperinci'),
	  'Nama' => $base->getlang('Nama'),
	  'Tgl.Reg' => $base->getlang('Tgl.Reg'),
	  'Dokter Pemeriksa' => $base->getlang('Dokter Pemeriksa'),
	  'Kd. ICD' => $base->getlang('Kode ICD'),
	  'Diagnosa' => $base->getlang('Diagnosa'),
	  'Rubah' => $base->getlang('Rubah'),
	  'Kembali' => $base->getlang('Kembali'),
	  'Tutup' => $base->getlang('Tutup'),
      'SID'           =>  MYSID 
      ));
    $this->tpl = $tpl;
  }/*}}}*/
  

  function sub_rl2a($base, $tpl="")
  {
    $tipe = $this->get_var('tipe', 1);
    if($this->get_var('to_excel')) {
      $tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
      if($tipe==2) $type_name = "rl2a";
      elseif($tipe==1) $type_name = "rl2b";
      elseif($tipe==3) $type_name = "rl2b1";
      else $type_name = "rl2a1";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
    } else $tpl = $base->_get_tpl('rl2b.html');
    $tpl->defineDynamicBlock('row');        
    
    /*$day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
          
    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
        $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
        $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
        $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
        ));
    }*/
    $tgl	= $this->get_var('tgl1',date('d-m-Y'));		
	$tgl2	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
        'tgl1' => $tgl,
        'tgl2' => $tgl2,
    ));
    //if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
    //elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
	if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
    elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
    elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
    else $sqltipe = " WHERE a.check_rl2a1 = 't'";
    
    $sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
        FROM icd_diagnosa a 
        $sqltipe 
        ORDER BY lower(a.no_dtd), lower(a.diagnosa_name)";
    if($this->get_var('to_excel'))
				$rs= $base->dbquery($sql);
		else {
			$p = new TeraNavbar($base);   
			$rs = $p->Execute($sql,'50','50');
			$rs2 = $base->dbQuery($sql);
			$l = "";
			$links = $p->getlinks("all", "on");
		$tot_page = 0;
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tot_page++;
			
			}
			$tpl->assign('PREVNEXT',$l);
		}

    if($rs->EOF) $tpl->assign('row', '');
    else {    
      $row = $this->get_var('row');
	  $i = ($row * 50) + 1;   
      $vhr0_28 = $vhr_28_1 = $vbln1_4 = $vbln5_14 = $vbln15_24 = $vbln25_44 = $vbln45_65 = $vbln65 = 0;
      $vkbl = $vkbp = 0;
      $vtp = 0;
			// ---------------------------- START ngitung jumlah total ----------------------------------
			$rs2 = $base->dbQuery($sql);
	  	while(!$rs2->EOF && (intval($this->get_var('row'))>=($tot_page-3)))
	  	{
					$sqd = "
						SELECT DISTINCT w.pid
								 , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
								 , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
								 , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
								 , w.sex , x.kasus
									--, x.umur, x.umur_bln, x.umur_hari
						FROM patient_icd x
							 JOIN icd10 y ON y.icdid=x.icdid
							 JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
							 JOIN person w ON w.pid=z.pid
						--WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
						WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
								AND z.is_inpatient='t'
								AND x.is_utama='t'
								AND y.icddid = ".$rs2->fields['icddid']."                        
						";
					#if($i==2) echo '<pre>'.$sqd.'</pre>';
					$rd2 = $base->dbQuery($sqd);       
					$data = array();        
					if($rd2->EOF) {
						$data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
						$data['kbl'] = $data['kbp'] = 0;
					} else {
						$data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
						$data['kbl'] = $data['kbp'] = 0;
						while(!$rd2->EOF)
						{
								if ($rd2->fields['umur'] < 1 && $rd2->fields['umur_bln'] < 1 && $rd2->fields['umur_hari'] < 29) {
									$data['hr0_28'] += 1;
								} elseif($rd2->fields['umur'] < 1) {
									$data['hr_28_1'] += 1;
								} elseif($rd2->fields['umur'] < 5) {
									$data['bln1_4'] += 1;
								} elseif($rd2->fields['umur'] < 15) {
									$data['bln5_14'] += 1;
								} elseif($rd2->fields['umur'] < 25) {
									$data['bln15_24'] += 1;
								} elseif($rd2->fields['umur'] < 45) {
									$data['bln25_44'] += 1;
								} elseif($rd2->fields['umur'] <= 65) {
									$data['bln45_65'] += 1;
								} else {
									$data['bln65'] += 1;
								}
							
								if($rd2->fields['sex']=='m') $data['kbl']++;
								else $data['kbp']++;
							
								$rd2->moveNext();
						}
					}
									
					$vhr0_28  = $vhr0_28 + $data['hr0_28'];
					$vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
					$vbln1_4  = $vbln1_4 + $data['bln1_4'];
					$vbln5_14 = $vbln5_14 + $data['bln5_14'];
					$vbln15_24  = $vbln15_24 + $data['bln15_24'];
					$vbln25_44  = $vbln25_44 + $data['bln25_44'];
					$vbln45_65  = $vbln45_65 + $data['bln45_65'];
					$vbln65   = $vbln65 + $data['bln65'];
					
					$vkbl += $data['kbl'];
					$vkbp += $data['kbp'];  
					
					if($tipe == 1 || $tipe == 3) {
						$sql_tp = "SELECT COUNT(x.pid) FROM (";
						$sql_tp .= $sqd;
						$sql_tp .= ") x";
						$rs_tp = $base->dbGetOne($sql_tp);        
						$vtp += @intval($rs_tp);
					} elseif($tipe == 2 || $tipe == 4) {
						$sql_tp = "select count(a.paid)
						FROM patient_icd a
							 --JOIN regpatient b ON b.regpid=a.regpid AND b.reg_status='dead'
							 JOIN icd10 c ON c.icdid=a.icdid
						WHERE c.icddid={$rs2->fields['icddid']} and is_dead = true";      
						$rs_tp = $base->dbGetOne($sql_tp);        
						$vtp += @intval($rs_tp);
					}
					$rs2->moveNext();
			}
			// ---------------------------- END ngitung jumlah total ----------------------------------
      while(!$rs->EOF)
      {
        $sqd = "
          SELECT DISTINCT w.pid
               , DATE_PART('year', AGE(z.discharge_date, w.date_birth)) as umur 
               , DATE_PART('month', AGE(z.discharge_date, w.date_birth)) as umur_bln 
               , DATE_PART('days', AGE(z.discharge_date, w.date_birth)) as umur_hari 
               , w.sex , x.kasus
                --, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          --WHERE DATE(z.reg_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
					WHERE DATE(z.discharge_date) BETWEEN DATE('$tgl') AND DATE('$tgl2')
							AND z.is_inpatient='t'
					AND x.is_utama='t'
              AND y.icddid = ".$rs->fields['icddid']."                        
          ";
        #if($i==2) echo '<pre>'.$sqd.'</pre>';
        $rd = $base->dbQuery($sqd);       
        $data = array();        
        if($rd->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd->EOF)
          {
              if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            
              $rd->moveNext();
          }
        }
/*                
        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];  
*/        
        if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);        
          #$vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(a.paid)
          FROM patient_icd a
             --JOIN regpatient b ON b.regpid=a.regpid AND b.reg_status='dead'
             JOIN icd10 c ON c.icdid=a.icdid
          WHERE c.icddid={$rs->fields['icddid']} and is_dead = true";      
          $rs_tp = $base->dbGetOne($sql_tp);        
          #$vtp += @intval($rs_tp);
        }
        
        $tpl->assignDynamic('row', array(
            'no'    =>  $i,
            'dtd'   =>  $rs->fields['no_dtd'],
            'ndt'   =>  $rs->fields['no_terperinci'],
            'diag'    =>  $rs->fields['diagnosa_name'], 
            
            // kieu lah mangga weh
            'hr0_28'  =>  $data['hr0_28'],
            'hr_28_1' =>  $data['hr_28_1'],
            'bln1_4'  =>  $data['bln1_4'],
            'bln5_14' =>  $data['bln5_14'],
            'bln15_24'  =>  $data['bln15_24'],
            'bln25_44'  =>  $data['bln25_44'],
            'bln45_65'  =>  $data['bln45_65'],
            'bln65'   =>  $data['bln65'],
            
            'kbl'   =>  $data['kbl'],
            'kbp'   =>  $data['kbp'],
            'jkb'   =>  ($data['kbl'] + $data['kbp']),
            
            'tp'    =>  @intval($rs_tp),
			
        ));               
        unset($data);       
        $i++;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }       
    
    if ($tipe==1 || $tipe==3) {
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }
    
	if($tipe==4){
		$tex = "Tingkat Morbiditas Pasien (RL2a1)";
	}
	else{
		$tex = "Tingkat Morbiditas Pasien (RL2a)";
	}
	
    $tpl->assign(array(
	  'DISP_TOTAL' => (intval($this->get_var('row'))>=($tot_page-3))?'':'none',
      'hr0_28'  =>  $vhr0_28,
      'hr_28_1' =>  $vhr_28_1,
      'bln1_4'  =>  $vbln1_4,
      'bln5_14' =>  $vbln5_14,
      'bln15_24'  =>  $vbln15_24,
      'bln25_44'  =>  $vbln25_44,
      'bln45_65'  =>  $vbln45_65,
      'bln65'   =>  $vbln65,
      
      'kbl'   =>  $vkbl,
      'kbp'   =>  $vkbp,
      'jkb'   =>  ($vkbl + $vkbp),
      
      'tp'    =>  $vtp,
      
      'vd1'   =>  $day,
      'vm1'   =>  $bln,
      'vy1'   =>  $thn,
      'vd2'   =>  $day2,
      'vm2'   =>  $bln2,
      'vy2'   =>  $thn2,
    
      'TIPE'            =>  $tipe,
      'MORBIDITAS'        =>  $tex,
      'Periode'         =>  $base->getlang('Periode'),
      'Tampil'          =>  $base->getlang('Tampil'),
      'No. Urut'          =>  $base->getlang('No.'),
      'No. DTD'         =>  $base->getlang('No. DTD'),
      'No. Daftar Terperinci'         =>  $base->getlang('No. Daftar Terperinci'),
      'GOLONGAN SEBAB-SEBAB SAKIT'      =>  $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
      'KASUS BARU MENURUT GOLONGAN U M U R' =>  $base->getlang('Pasien Keluar (Hidup & Mati) Menurut Golongan Umur'),
      'KASUS BARU'        => $base->getlang('PASIEN KEL'),
      'MENURUT SEX'       => $base->getlang('(H & M) MENURUT SEX'),
      'JUMLAH'          => $base->getlang('JUMLAH'),
      //'KASUS BARU'        => $base->getlang('KASUS BARU'),
      //'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
      'L'             => 'M',
      'P'             => 'F',
      'hr'            => $base->getLang('hari'),
      'Tutup'           => $base->getLang('Tutup'),   
      
      'vrl'           =>  'rl2a',
      'SID'           =>  MYSID,
	  'colom' => $row,
      ));
    $this->info_rs($base, $tpl);
    $this->tpl = $tpl;
  }
	function sub_rl2b_old($base)
	{
		$tipe = $this->get_var('tipe', 1);
		if($this->get_var('to_excel')) {
			$tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
			if($tipe==2) $type_name = "rl2a";
			elseif($tipe==1) $type_name = "rl2b";
			elseif($tipe==3) $type_name = "rl2b1";
			else $type_name = "rl2a1";
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		} else $tpl = $base->_get_tpl('rl2b.html');
		$tpl->defineDynamicBlock('row');				
		
		$day = $this->get_var('d1',date('d'));
		$day2 = $this->get_var('d2',date('d'));
		$bln = $this->get_var('m1',date('m'));
		$bln2 = $this->get_var('m2',date('m'));
		$thn = $this->get_var('y1',date('Y'));
		$thn2 = $this->get_var('y2',date('Y'));
		$tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
		$tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
					
		$tanggil = array();
		for ($z=1;$z<=2;$z++)
		{
			  $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
			  $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
			  $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
			  $tpl->Assign(array(
				"D$z" => $tanggil[$z]['d'],
				"M$z" => $tanggil[$z]['m'],
				"Y$z" => $tanggil[$z]['y'],
			  ));
		}
		
		if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
		elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
		elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
		else $sqltipe = " WHERE a.check_rl2a1 = 't'";
		
		$sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name					  
				FROM icd_diagnosa a 
				$sqltipe 
				ORDER BY lower(a.no_dtd), lower(a.diagnosa_name)";
		$p = new TeraNavbar($base);		
		$rs = $p->Execute($sql,'50','50');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		
		if($rs->EOF) $tpl->assign('row', '');
		else {		
			$row = $this->get_var('row');
			$i = ($row * 50) + 1;		
			$vhr0_28 = $vhr_28_1 = $vbln1_4 = $vbln5_14 = $vbln15_24 = $vbln25_44 = $vbln45_65 = $vbln65 = 0;
			$vkbl = $vkbp = 0;
			$vtp = 0;
			while(!$rs->EOF)
			{
				$sqd = "
					SELECT w.pid,x.icdid
						   --, DATE_PART('year', AGE(w.date_birth)) as umur 
						   --, DATE_PART('month', AGE(w.date_birth)) as umur_bln 
						   --, DATE_PART('day', AGE(w.date_birth)) as umur_hari 
						   , w.sex 
               , x.kasus, x.umur, x.umur_bln, x.umur_hari
					FROM patient_icd x
						 JOIN icd10 y ON y.icdid=x.icdid
						 JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
						 JOIN person w ON w.pid=z.pid
					WHERE DATE(z.reg_date) BETWEEN DATE('$tgl')
						  AND DATE('$tgl2')
						  AND y.icddid = ".$rs->fields['icddid']."					
					";
				$rd = $base->dbQuery($sqd . " GROUP BY w.pid,x.icdid,w.sex, x.kasus, x.umur, x.umur_bln, x.umur_hari");	
				$data = array();				
				if($rd->EOF) {
					$data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
					$data['kbl'] = $data['kbp']	= 0;
				} else {
					$data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;	
					$data['kbl'] = $data['kbp']	= 0;
					while(!$rd->EOF)
					{
            if($rd->fields['kasus']==1) 
            {
						  if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 29) {
							  $data['hr0_28'] += 1;
						  } elseif($rd->fields['umur'] < 1) {
							  $data['hr_28_1'] += 1;
					  	} elseif($rd->fields['umur'] < 5) {
							  $data['bln1_4'] += 1;
					  	} elseif($rd->fields['umur'] < 15) {
							  $data['bln5_14'] += 1;
						  } elseif($rd->fields['umur'] < 25) {
					  		$data['bln15_24'] += 1;
						  } elseif($rd->fields['umur'] < 45) {
							  $data['bln25_44'] += 1;
						  } elseif($rd->fields['umur'] <= 65) {
							  $data['bln45_65'] += 1;
						  } else {
							  $data['bln65'] += 1;
						  }
            
						  if($rd->fields['sex']=='m') $data['kbl']++;
						  else $data['kbp']++;
            }
          
						$rd->moveNext();
					}
				}
								
				$vhr0_28	=	$vhr0_28 + $data['hr0_28'];
				$vhr_28_1	=	$vhr_28_1 + $data['hr_28_1'];
				$vbln1_4	=	$vbln1_4 + $data['bln1_4'];
				$vbln5_14	=	$vbln5_14 + $data['bln5_14'];
				$vbln15_24	=	$vbln15_24 + $data['bln15_24'];
				$vbln25_44	=	$vbln25_44 + $data['bln25_44'];
				$vbln45_65	=	$vbln45_65 + $data['bln45_65'];
				$vbln65		=	$vbln65	+ $data['bln65'];
				
				$vkbl += $data['kbl'];
				$vkbp += $data['kbp'];	
				
				if($tipe == 1 || $tipe == 3) {
					$sql_tp = "SELECT COUNT(x.pid) FROM (";
					$sql_tp .= $sqd;
					$sql_tp .= ") x";
					$rs_tp = $base->dbGetOne($sql_tp);				
					$vtp += @intval($rs_tp);
				} elseif($tipe == 2 || $tipe == 4) {
					$sql_tp = "select count(b.regpid)
						from patient_icd a, regpatient b
						where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}";
					$rs_tp = $base->dbGetOne($sql_tp);				
					$vtp += @intval($rs_tp);
				}
				
				$tpl->assignDynamic('row', array(
						'no'		=>	$i,
						'dtd'		=>	$rs->fields['no_dtd'],
						'ndt'		=>	$rs->fields['no_terperinci'],
						'diag'		=>	$rs->fields['diagnosa_name'],	
						
						// kieu lah mangga weh
						'hr0_28'	=>	$data['hr0_28'],
						'hr_28_1'	=>	$data['hr_28_1'],
						'bln1_4'	=>	$data['bln1_4'],
						'bln5_14'	=>	$data['bln5_14'],
						'bln15_24'	=>	$data['bln15_24'],
						'bln25_44'	=>	$data['bln25_44'],
						'bln45_65'	=>	$data['bln45_65'],
						'bln65'		=>	$data['bln65'],
						
						'kbl'		=>	$data['kbl'],
						'kbp'		=>	$data['kbp'],
						'jkb'		=>	($data['kbl'] + $data['kbp']),
						
						'tp'		=>	@intval($rs_tp),
				));								
				unset($data);				
				$i++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}				
		
		if ($tipe==1 || $tipe==3)	{
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
		} else { 
			$tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
			$tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
		}
		
		$tpl->assign(array(
			'hr0_28'	=>	$vhr0_28,
			'hr_28_1'	=>	$vhr_28_1,
			'bln1_4'	=>	$vbln1_4,
			'bln5_14'	=>	$vbln5_14,
			'bln15_24'	=>	$vbln15_24,
			'bln25_44'	=>	$vbln25_44,
			'bln45_65'	=>	$vbln45_65,
			'bln65'		=>	$vbln65,
			
			'kbl'		=>	$vkbl,
			'kbp'		=>	$vkbp,
			'jkb'		=>	($vkbl + $vkbp),
			
			'tp'		=>	$vtp,
			
			'vd1'		=>	$day,
			'vm1'		=>	$bln,
			'vy1'		=>	$thn,
			'vd2'		=>	$day2,
			'vm2'		=>	$bln2,
			'vy2'		=>	$thn2,
		
			'TIPE'						=>	$tipe,
			'MORBIDITAS'				=>	$tex,
			'Periode'					=>	$base->getlang('Periode'),
			'Tampil'					=>	$base->getlang('Tampil'),
			'No. Urut'					=>	$base->getlang('No.'),
			'No. DTD'					=>	$base->getlang('No. DTD'),
			'No. Daftar Terperinci'					=>	$base->getlang('No. Daftar Terperinci'),
			'GOLONGAN SEBAB-SEBAB SAKIT'			=>	$base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
			'KASUS BARU MENURUT GOLONGAN U M U R'	=>	$base->getlang('KASUS BARU MENURUT GOLONGAN UMUR'),
			'KASUS BARU'				=> $base->getlang('KASUS BARU'),
			'MENURUT SEX'				=> $base->getlang('MENURUT SEX'),
			'JUMLAH'					=> $base->getlang('JUMLAH'),
			'KASUS BARU'				=> $base->getlang('KASUS BARU'),
			//'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
			'L'							=> 'M',
			'P'							=> 'F',
			'hr'						=> $base->getLang('hari'),
			'Tutup'						=> $base->getLang('Tutup'),		

      'vrl'           =>  'rl2b',
			'SID'						=>	MYSID	
			));
		
		$this->info_rs($base, $tpl);
		$this->tpl = $tpl;
	}

  function sub_rl2a_old($base)
  {
    $tipe = $this->get_var('tipe', 1);
    if($this->get_var('to_excel')) {
      $tpl = $base->_get_tpl('rl2_detail_diagnosa_excel.html');
      if($tipe==2) $type_name = "rl2a";
      elseif($tipe==1) $type_name = "rl2b";
      elseif($tipe==3) $type_name = "rl2b1";
      else $type_name = "rl2a1";
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
    } else $tpl = $base->_get_tpl('rl2b.html');
    $tpl->defineDynamicBlock('row');        
    
    $day = $this->get_var('d1',date('d'));
    $day2 = $this->get_var('d2',date('d'));
    $bln = $this->get_var('m1',date('m'));
    $bln2 = $this->get_var('m2',date('m'));
    $thn = $this->get_var('y1',date('Y'));
    $thn2 = $this->get_var('y2',date('Y'));
    $tgl = DATE('Y-m-d',mktime(0,0,0,$bln,$day,$thn));
    $tgl2 = DATE('Y-m-d',mktime(0,0,0,$bln2,$day2,$thn2));
          
    $tanggil = array();
    for ($z=1;$z<=2;$z++)
    {
        $tanggil[$z]['d'] = "<select name=\"d{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_date(($this->Q['d' . $z]!='')?$this->Q['d' . $z]:date('d'))."</select>\r\n";
        $tanggil[$z]['m'] = "<select name=\"m{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long(($this->Q['m' . $z]!='')?$this->Q['m' . $z]:date('m'))."</select>\r\n";
        $tanggil[$z]['y'] = "<select name=\"y{$z}\" class=\"textbox\">\r\n".dateparse::get_combo_option_year(($this->Q['y' . $z]!='')?$this->Q['y' . $z]:date('Y'),date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign(array(
        "D$z" => $tanggil[$z]['d'],
        "M$z" => $tanggil[$z]['m'],
        "Y$z" => $tanggil[$z]['y'],
        ));
    }
    
    if($tipe==2) $sqltipe = " WHERE a.uncheck_rl2a <> 't'";
    elseif($tipe==1) $sqltipe = " WHERE a.uncheck_rl2b <> 't'";
    elseif($tipe==3) $sqltipe = " WHERE a.check_rl2b1 = 't'";
    else $sqltipe = " WHERE a.check_rl2a1 = 't'";
    
    $sql = "SELECT a.icddid, a.no_dtd, a.no_terperinci, a.diagnosa_name           
        FROM icd_diagnosa a 
        $sqltipe 
        ORDER BY lower(a.no_dtd), lower(a.diagnosa_name)";
    $p = new TeraNavbar($base);   
    $rs = $p->Execute($sql,'50','50');
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);
    
    if($rs->EOF) $tpl->assign('row', '');
    else {    
      $row = $this->get_var('row');
      $i = ($row * 50) + 1;   
      $vhr0_28 = $vhr_28_1 = $vbln1_4 = $vbln5_14 = $vbln15_24 = $vbln25_44 = $vbln45_65 = $vbln65 = 0;
      $vkbl = $vkbp = 0;
      $vtp = 0;
      while(!$rs->EOF)
      {
        $sqd = "
          SELECT w.pid,x.icdid
               --, DATE_PART('year', AGE(w.date_birth)) as umur 
               --, DATE_PART('month', AGE(w.date_birth)) as umur_bln 
               --, DATE_PART('day', AGE(w.date_birth)) as umur_hari 
               , w.sex
               , x.kasus, x.umur, x.umur_bln, x.umur_hari
          FROM patient_icd x
             JOIN icd10 y ON y.icdid=x.icdid
             JOIN regpatient z ON z.regpid=x.regpid AND z.is_discharged=true 
             JOIN person w ON w.pid=z.pid
          WHERE DATE(z.reg_date) BETWEEN DATE('$tgl')
              AND DATE('$tgl2')
              AND y.icddid = ".$rs->fields['icddid']."                        
          ";
        #if($i==2) echo '<pre>'.$sqd.'</pre>';
        $rd = $base->dbQuery($sqd);       
        $data = array();        
        if($rd->EOF) {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0;
          $data['kbl'] = $data['kbp'] = 0;
        } else {
          $data['hr0_28'] = $data['hr_28_1'] = $data['bln1_4'] = $data['bln5_14'] = $data['bln15_24'] = $data['bln25_44'] = $data['bln45_65'] = $data['bln65'] = 0; 
          $data['kbl'] = $data['kbp'] = 0;
          while(!$rd->EOF)
          {
              if ($rd->fields['umur'] < 1 && $rd->fields['umur_bln'] < 1 && $rd->fields['umur_hari'] < 29) {
                $data['hr0_28'] += 1;
              } elseif($rd->fields['umur'] < 1) {
                $data['hr_28_1'] += 1;
              } elseif($rd->fields['umur'] < 5) {
                $data['bln1_4'] += 1;
              } elseif($rd->fields['umur'] < 15) {
                $data['bln5_14'] += 1;
              } elseif($rd->fields['umur'] < 25) {
                $data['bln15_24'] += 1;
              } elseif($rd->fields['umur'] < 45) {
                $data['bln25_44'] += 1;
              } elseif($rd->fields['umur'] <= 65) {
                $data['bln45_65'] += 1;
              } else {
                $data['bln65'] += 1;
              }
            
              if($rd->fields['sex']=='m') $data['kbl']++;
              else $data['kbp']++;
            
              $rd->moveNext();
          }
        }
                
        $vhr0_28  = $vhr0_28 + $data['hr0_28'];
        $vhr_28_1 = $vhr_28_1 + $data['hr_28_1'];
        $vbln1_4  = $vbln1_4 + $data['bln1_4'];
        $vbln5_14 = $vbln5_14 + $data['bln5_14'];
        $vbln15_24  = $vbln15_24 + $data['bln15_24'];
        $vbln25_44  = $vbln25_44 + $data['bln25_44'];
        $vbln45_65  = $vbln45_65 + $data['bln45_65'];
        $vbln65   = $vbln65 + $data['bln65'];
        
        $vkbl += $data['kbl'];
        $vkbp += $data['kbp'];  
        
        if($tipe == 1 || $tipe == 3) {
          $sql_tp = "SELECT COUNT(x.pid) FROM (";
          $sql_tp .= $sqd;
          $sql_tp .= ") x";
          $rs_tp = $base->dbGetOne($sql_tp);        
          $vtp += @intval($rs_tp);
        } elseif($tipe == 2 || $tipe == 4) {
          $sql_tp = "select count(b.regpid)
            from patient_icd a, regpatient b
            where a.regpid=b.regpid and b.reg_status='dead' and a.icdid={$rs->fields['icddid']}";
          $rs_tp = $base->dbGetOne($sql_tp);        
          $vtp += @intval($rs_tp);
        }
        
        $tpl->assignDynamic('row', array(
            'no'    =>  $i,
            'dtd'   =>  $rs->fields['no_dtd'],
            'ndt'   =>  $rs->fields['no_terperinci'],
            'diag'    =>  $rs->fields['diagnosa_name'], 
            
            // kieu lah mangga weh
            'hr0_28'  =>  $data['hr0_28'],
            'hr_28_1' =>  $data['hr_28_1'],
            'bln1_4'  =>  $data['bln1_4'],
            'bln5_14' =>  $data['bln5_14'],
            'bln15_24'  =>  $data['bln15_24'],
            'bln25_44'  =>  $data['bln25_44'],
            'bln45_65'  =>  $data['bln45_65'],
            'bln65'   =>  $data['bln65'],
            
            'kbl'   =>  $data['kbl'],
            'kbp'   =>  $data['kbp'],
            'jkb'   =>  ($data['kbl'] + $data['kbp']),
            
            'tp'    =>  @intval($rs_tp),
        ));               
        unset($data);       
        $i++;
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }       
    
    if ($tipe==1 || $tipe==3) {
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT JALAN'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH KUNJUNGAN'));
    } else { 
      $tpl->assign('JNSPASIEN', $base->getLang('RAWAT INAP'));
      $tpl->assign('TYPE_PASIEN', $base->getLang('JUMLAH PASIEN KELUAR KARENA MATI'));
    }
    
    $tpl->assign(array(
      'hr0_28'  =>  $vhr0_28,
      'hr_28_1' =>  $vhr_28_1,
      'bln1_4'  =>  $vbln1_4,
      'bln5_14' =>  $vbln5_14,
      'bln15_24'  =>  $vbln15_24,
      'bln25_44'  =>  $vbln25_44,
      'bln45_65'  =>  $vbln45_65,
      'bln65'   =>  $vbln65,
      
      'kbl'   =>  $vkbl,
      'kbp'   =>  $vkbp,
      'jkb'   =>  ($vkbl + $vkbp),
      
      'tp'    =>  $vtp,
      
      'vd1'   =>  $day,
      'vm1'   =>  $bln,
      'vy1'   =>  $thn,
      'vd2'   =>  $day2,
      'vm2'   =>  $bln2,
      'vy2'   =>  $thn2,
    
      'TIPE'            =>  $tipe,
      'MORBIDITAS'        =>  $tex,
      'Periode'         =>  $base->getlang('Periode'),
      'Tampil'          =>  $base->getlang('Tampil'),
      'No. Urut'          =>  $base->getlang('No.'),
      'No. DTD'         =>  $base->getlang('No. DTD'),
      'No. Daftar Terperinci'         =>  $base->getlang('No. Daftar Terperinci'),
      'GOLONGAN SEBAB-SEBAB SAKIT'      =>  $base->getlang('GOLONGAN SEBAB-SEBAB SAKIT'),
      'KASUS BARU MENURUT GOLONGAN U M U R' =>  $base->getlang('Pasien Keluar (Hidup & Mati) Menurut Golongan Umur'),
      'KASUS BARU'        => $base->getlang('PASIEN KEL'),
      'MENURUT SEX'       => $base->getlang('(H & M) MENURUT SEX'),
      'JUMLAH'          => $base->getlang('JUMLAH'),
      //'KASUS BARU'        => $base->getlang('KASUS BARU'),
      //'Rumah_Sakit_Ibu_dan_Anak_Brawijaya'=>$base->getlang('Rumah Sakit Ibu dan Anak Brawijaya'),
      'L'             => 'M',
      'P'             => 'F',
      'hr'            => $base->getLang('hari'),
      'Tutup'           => $base->getLang('Tutup'),   
      
      'vrl'           =>  'rl2a',
      'SID'           =>  MYSID 
      ));
    $this->info_rs($base, $tpl);
    $this->tpl = $tpl;
  }
	
	function sub_odc_report($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=odc_report.'.xls);
			$tpl=$base->_get_tpl('odc_report_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('odc_report.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
        ));	
        
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=odc_report&cmd=odc_report&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';
		
		$sql = "SELECT DATE(a.reg_date), a.regpid,a.referrer_notes,
						    format_rm(b.pid) AS mrn, b.name_real,
       					(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.ifirm_id) AS ifirm_name,
								get_doctor_name(a.doctor_id) AS doctor_name
						FROM   regpatient a, person b, department c
						WHERE  a.pid=b.pid
								AND	a.current_dept_nr=c.did
								AND	c.did=26
								AND DATE(a.reg_date) BETWEEN '$start' AND '$end'
						ORDER BY a.reg_date";
		
		$tpl->assign(array(
            'JUDUL'         => $base->getLang('Laporan ODC'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'NAMA'			=>	$base->getLang('Nama'),
			'DOKTER'		=>	$base->getLang('Dokter'),
			'GUARANTOR'	=>	$base->getLang('Penjamin'),
			'REGDATE'		=>	$base->getLang('Tanggal Registrasi'),
			'Periode'		=>	$base->getLang('Periode'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'SID'	=>	MYSID,
			'DIAGNOSA'=>	'Diagnosa',
            'MRN'           => $base->getLang('Nomor RM'),
		));
		
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=odc_report&cmd=odc_report".$add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  $maxnum = 40;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		$i=@intval($this->get_var('row') * $maxnum);
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
		}
		/* END TERA NAVBAR */
		
		while(!$rs->EOF) 
		{			
			$tpl->assignDynamic('row', array(
				'VNO'						=>	++$i,
				'VMRN' 					=> 	$rs->fields['mrn'],
				'VNAMA'					=>	$rs->fields['name_real'],
				'VREGDATE'			=>	$dp->dbtstamp2string($rs->fields['date']),
				'VDOKTER'		=>	$rs->fields['doctor_name'],
				'VGUARANTOR'		=>	$rs->fields['ifirm_name'],
				'VDIAGNOSA'		=>	$rs->fields['referrer_notes'],
			));
			
					
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
				
		$this->tpl=$tpl;
	}
	 
	 
	//report khusus BMC 
	function sub_report_bmc($base)/*{{{*/
  	{
  		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_soap_ip.xls');
			$tpl=$base->_get_tpl('report_bmc.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_bmc.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
			
				$sql = "SELECT a.pid,get_name(a.pid) as name,a.date_birth,a.addr_str1,a.mobile_nr1,a.create_time,a.member_id,a.member_date from person a where a.member_id is not null order by a.member_id";

//echo $sql;
		$rs = $base->dbQuery($sql);
		
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
					$datebirth = split(' ', $rs->fields['date_birth']);
					$datejoin = split(' ', $rs->fields['member_date']);
					$dateaspatient = split(' ', $rs->fields['create_time']);
					
					$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'VMRN'			=>	$rs->fields['pid'],
					'VNAME'			=>	$rs->fields['name'],
					'VBIRTHDATE'	=>	$datebirth[0],
					'VADRESS'		=>	$rs->fields['addr_str1'],
					'VPHONE'		=>	$rs->fields['mobile_nr1'],
					'VREGDATE'		=>  $dateaspatient[0],
					'VREGBMC'		=>  $datejoin[0],
					'VIDBMC'		=>  $rs->fields['member_id'],
				));
				//echo $rs->fields['age'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=bmc_report&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'Tutup'			=>	$base->getLang('Tutup'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'MRM'			=>	$base->getLang('MRN'),
			'NAME'			=>	$base->getLang('NAME'),
			'TANGGAL LAHIR'	=>	$base->getLang('TANGGAL LAHIR'),
			'ALAMAT'		=>	$base->getLang('ALAMAT'),
			'NO TLP'		=>	$base->getLang('NO TELEPON'),
			'TANGGAL REGISTRASI'			=>	$base->getLang('TANGGAL REGISTRASI PASIEN'),
			'TANGGAL RAGISTRASI BMC'		=>	$base->getLang('TANGGAL REGISTRASI BMC'),
			'ID BMC'		=>	$base->getLang('ID BMC'),
			
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_reg_by_sex($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=odc_report.'.xls);
			$tpl=$base->_get_tpl('report_reg_by_sexexcel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_reg_by_sex.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_reg_by_sex&y='.$this->get_var('y').'"&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';
		
		
		$sex = array('f','m');
		$a = 1;
		$field = array("V1","V2","V3","V4","V5","V6","V7","V8","V9","V10","V11","V12");
		$fieldst = array("VT1","VT2","VT3","VT4","VT5","VT6","VT7","VT8","VT9","VT10","VT11","VT12");
		$fieldt = array("$VT1","$VT2","$VT3","$VT4","$VT5","$VT6","$VT7","$VT8","$VT9","$TV10","$VT11","$VT12");
		$b=1;
		while($b < 13)
		{
			$fieldt[$i-1] = 0;
			$b++;
		}
		while($a <3)
		{
			$i = 1;
			$tot = 0;
			while($i <13)
			{
				$sql = "SELECT count(a.pid) as qty 
								FROM   person  a
								WHERE  a.sex = '".$sex[$a-1]."'
								--and a.pid = b.pid
								--and (a.v_counter = '1' and a.a_counter ='1')
								and a.pid > 0
									AND date_part('month',a.create_time) = '$i'	and date_part('year',a.create_time) = '".$this->get_var('y',date('Y'))."'";
				 // $base->db->debug = true;
				 $rs = $base->dbQuery($sql);
				  //$base->db->debug = false;
				 $tpl->assignDynamic('row', array(
						$field[$i-1]	=>	$rs->fields['qty'],
				 ));
				 $tot = $tot + $rs->fields['qty'];
				 $fieldt[$i-1] =  $fieldt[$i-1]  + $rs->fields['qty'];
				 $i++;
			}
			$tpl->assignDynamic('row', array(
				'VSEX'	=>	$sex[$a-1], 
				'VTOT'	=>  $tot ,
			));
			$tott = $tott + $tot;
			$tpl->parseConcatDynamic('row');
			$a++;
		}
		$b=1;
		while($b < 13)
		{
		 	$tpl->assign($fieldst[$b -1], $fieldt[$b -1]);
			$b++;
		}
		
		$tpl->assign(array(
			'Tampil'		=>	$base->getLang('Tampil'),
			'Jkel'			=>	$base->getLang('Jenis Kelamin'),
		    'Periode'		=>	$base->getLang('Periode'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'VTTOT'			=> $tott,
			'SID'	=>	MYSID,
		));
				
		$this->tpl=$tpl;
	}
	function sub_reg_by_age($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=odc_report.'.xls);
			$tpl=$base->_get_tpl('report_reg_by_age_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_reg_by_age.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=reg_by_age&m='.$this->get_var('m').'&y='.$this->get_var('y').'"&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';
		
		
		$sql = "SELECT  report_age(".$this->get_var('m',date('m')).",".$this->get_var('y',date('Y')).")";
	
	 	$text =  $base->dbGetOne($sql);
		$textsplit = split(':',$text);
		$totalall = (int) $textsplit[0] + (int) $textsplit[1] + (int) $textsplit[2]+ (int) $textsplit[3]+ (int) $textsplit[4]+ (int) $textsplit[5]+ (int) $textsplit[6]+ (int) $textsplit[7]+ (int)$textsplit[8]+ (int) $textsplit[9]+ (int) $textsplit[10]+ (int) $textsplit[11]+ (int) $textsplit[12]+ (int) $textsplit[13]+ (int) $textsplit[14]+ (int) $textsplit[15]+ (int) $textsplit[16]+ (int) $textsplit[17]+ (int) $textsplit[18]+ (int) $textsplit[19]+ (int)  $textsplit[20]+ (int) $textsplit[21]+ (int)  $textsplit[22]+ (int) $textsplit[23]+ (int)  $textsplit[24]+ (int) $textsplit[25]+ (int)  $textsplit[26]+ (int) $textsplit[27];
		
		 	$tpl->assign(array(
			'Tampil'		=>	$base->getLang('Tampil'),
			'Jkel'			=>	$base->getLang('Jenis Kelamin'),
		    'Periode'		=>	$base->getLang('Periode'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'VTTOT'			=>  $tott,
			'SID'			=>	MYSID,
			'V1M'			=>  $textsplit[0],
			'V1F'			=>  $textsplit[1],
			'VT1'			=>  (int) $textsplit[0] + (int) $textsplit[1],
			'V2M'			=>  $textsplit[2],
			'V2F'			=>  $textsplit[3],
			'VT2'			=>  (int) $textsplit[2] + (int) $textsplit[3],
			'V3M'			=>  $textsplit[4],
			'V3F'			=>  $textsplit[5],
			'VT3'			=>  (int) $textsplit[4] + (int) $textsplit[5],
			'V4M'			=>  $textsplit[6],
			'V4F'			=>  $textsplit[7],
			'VT4'			=>  (int) $textsplit[6] + (int) $textsplit[7],
			'V5M'			=>  $textsplit[8],
			'V5F'			=>  $textsplit[9],
			'VT5'			=>  (int) $textsplit[8] + (int) $textsplit[9],
			'V6M'			=>  $textsplit[10],
			'V6F'			=>  $textsplit[11],
			'VT6'			=>  (int) $textsplit[10] + (int) $textsplit[11],
			'V7M'			=>  $textsplit[12],
			'V7F'			=>  $textsplit[13],
			'VT7'			=>  (int) $textsplit[12] + (int) $textsplit[13],
			'V8M'			=>  $textsplit[14],
			'V8F'			=>  $textsplit[15],
			'VT8'			=>  (int) $textsplit[14] + (int) $textsplit[15],
			'V9M'			=>  $textsplit[16],
			'V9F'			=>  $textsplit[17],
			'VT9'			=>  (int) $textsplit[16] + (int) $textsplit[17],
			'V10M'			=>  $textsplit[18],
			'V10F'			=>  $textsplit[19],
			'VT10'			=>  (int) $textsplit[18] + (int) $textsplit[19],
			'V11M'			=>  $textsplit[20],
			'V11F'			=>  $textsplit[21],
			'VT11'			=>  (int) $textsplit[20] + (int) $textsplit[21],
			'V12M'			=>  $textsplit[22],
			'V12F'			=>  $textsplit[23],
			'VT12'			=>  (int) $textsplit[22] + (int) $textsplit[23],
			'V13M'			=>  $textsplit[24],
			'V13F'			=>  $textsplit[25],
			'VT13'			=>  (int) $textsplit[24] + (int) $textsplit[25],
			'V14M'			=>  $textsplit[26],
			'V14F'			=>  $textsplit[27],
			'VT14'			=>  (int) $textsplit[26] + (int) $textsplit[27],
			'VTOT'			=> $totalall,
		));
				
		$this->tpl=$tpl;
	}
	
	function sub_pregnant_report($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl('report_pregnant.html');
		#$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pregnant.'.xls);
			$tpl=$base->_get_tpl('report_pregnant_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_pregnant.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pop&cmd=pregnant_report&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$sql = "SELECT format_rm(a.pid) as mrn, TO_CHAR(a.reg_date, 'DD-MM-YYYY') as reg_date
									 , a.no_reg, c.name_real, TO_CHAR(b.first_date_haid, 'DD-MM-YYYY') as lmp,      replace(
       replace(
       replace(
       replace(
         f.diagnosa
         ,'<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>','')
         ,'</b></td><td>','')
         ,'</td></tr><tr><td valign=top width=25><b>','\n')
         ,'</td></tr></table>','\n') AS soap,
									 CASE WHEN (DATE(a.reg_date) - DATE(b.first_date_haid) BETWEEN 0 AND 84) THEN 1
												WHEN (DATE(a.reg_date) - DATE(b.first_date_haid) BETWEEN 84 AND 196) THEN 2
												WHEN (DATE(a.reg_date) - DATE(b.first_date_haid) BETWEEN 196 AND 294) THEN 3
												ELSE 4
									 END AS trimester
						FROM regpatient a, general b, person c,ops_diagnosa f
						WHERE a.regpid=b.regpid AND a.pid=c.pid
						AND a.regpid=f.regpid
									AND DATE(a.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
									AND b.first_date_haid IS NOT NULL
									AND (DATE(a.reg_date) - DATE(b.first_date_haid)) <= 294";
		
		if($is_excel == 1)
			$rs = $base->dbQuery($sql);
		else
		{
			/* TERA NAVBAR */
			foreach($this->P as $k => $v){
							$add_link .= "&".$k."=".$v;
			}  
			$link .= "mod=report_pop&cmd=pregnant_report".$add_link;
			//$link_excel .= $add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			
			$p = new TeraNavbar($base,'baris');
				//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$maxnum = 40;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		
			$i=@intval($this->get_var('baris') * $maxnum);
		
			if($rs->EOF) 
			{
				$tpl->assign('PREVNEXT',"");
				$tpl->assign('row',$base->getLang('Data Tidak Ada'));
			}
			/* END TERA NAVBAR */
		}
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'NO'	=>	++$i,
				'MRN'	=>	$rs->fields['mrn'],
				'NAME'	=>	$rs->fields['name_real'],
				'VNOREG'	=>	$rs->fields['no_reg'],
				'VREGDATE'	=>	$rs->fields['reg_date'],
				'VLMP'		=>	$rs->fields['lmp'],
				'VTRIM1'	=>	($rs->fields['trimester'] == 1) ? 'v' : '',
				'VTRIM2'	=>	($rs->fields['trimester'] == 2) ? 'v' : '',
				'VTRIM3'	=>	($rs->fields['trimester'] == 3) ? 'v' : '',
				'VMORE'	=>	($rs->fields['trimester'] == 4) ? 'v' : '',
				'VSOAP'		=>  $rs->fields['soap'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'MRN'							=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'REGISTRATION NO.'=> 	$base->getLang('No.registrasi'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'PERIODA'					=>	$base->getLang('Perioda'),
			'REG DATE'				=>	$base->getLang('Tanggal Registrasi'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'DATE1'						=> 	$this->get_var('d').'/'.$this->get_var('m').'/'.$this->get_var('y'),
			'DATE2'						=>	$this->get_var('d2').'/'.$this->get_var('m2').'/'.$this->get_var('y2')
		));

		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_report_rl1($base)/*{{{*/
	{
		#$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_rl1.'.xls);
			$tpl=$base->_get_tpl('report_rl1_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_rl1.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock(array('row','class_name','sum_class'));
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
		$dt['start'] = date("Y-m-d", mktime (0,0,0,$this->get_var('m', date("m")),  1,  $this->get_var('y', date("Y"))));
		$dt['end']	= date("Y-m-d", mktime (0,0,0,$this->get_var('m2', date("m"))+1,  0,  $this->get_var('y2', date("Y"))));
		
		$rs_class = $base->dbQuery("SELECT hcid, class_name FROM hotel_class WHERE hcid <> 0");
		while(!$rs_class->EOF)
		{
			$class[$rs_class->fields['hcid']] = $rs_class->fields['class_name'];
			$tpl->assignDynamic('class_name', 'VCLASS_NAME', '<td width="10%" align="center" valign="middle" class="subhead">'.$rs_class->fields['class_name'].'</td>');
			$tpl->parseConcatDynamic('class_name');
			$rs_class->moveNext();
		}
		
		$sql = "SELECT a.did, a.name_formal, a.dept_code
								 ,COUNT(CASE WHEN DATE(d.reg_date) < '".$dt['start']."' THEN d.reg_date END) as awal
								 ,COUNT(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."' THEN d.reg_date END) as masuk
								 ,COUNT(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
														 AND d.reg_status <> 'dead' AND d.is_discharged='t' THEN d.reg_date END) as keluar_hidup
								 ,COUNT(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
														 AND d.reg_status = 'dead' AND DATE_PART('hour', AGE(d.discharge_date, d.reg_date)) < 48
														 THEN d.reg_date END) as kurang48
								 ,COUNT(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
														 AND d.reg_status = 'dead' AND DATE_PART('hour', AGE(d.discharge_date, d.reg_date)) >= 48
														 THEN d.reg_date END) as lebih48
								 ,COUNT(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
														 AND d.reg_status = 'dead' THEN d.reg_date END) as keluar_mati
								 ,COUNT(CASE WHEN DATE(d.reg_date) <= '".$dt['end']."' THEN d.reg_date END) as akhir
								 ,SUM(COALESCE(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
                 						THEN DATE_PART('day', AGE('".$dt['end']."', d.reg_date)) END,0)) as dirawat
								 ,SUM(COALESCE(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."' THEN
												 (SELECT SUM(COALESCE(DATE_PART('day', AGE(e.exit_date, e.start_date)),0))
													FROM patient_bed_usage e WHERE e.regpid=d.regpid) END,0)) as inap ";
		foreach($class as $k => $v)
		{
			$sql .= " ,SUM(CASE WHEN DATE(d.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."' THEN
												 (SELECT SUM(DATE_PART('day', AGE(e.exit_date, e.start_date)))
													FROM patient_bed_usage e, vhotel_allbed f
													WHERE e.regpid=d.regpid AND e.hbid=f.hbid AND f.hcid=".$k.")
													END) as c".$k." ";
		}	 
		$sql .= " FROM department a, doctor_dept b, emp c, regpatient d
					WHERE a.did=b.did and b.empid=c.empid
								AND d.doctor_id=c.pid
								AND a.did NOT IN(5,15,16,17,30,54,61,65,67)
					GROUP BY a.did, a.name_formal, a.dept_code
					";
		
		$rs = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			$vclass = '';
			foreach($class as $k => $v)
			{
				$vclass .= '<td align="center" valign="top">'.$rs->fields['c'.$k].'</td>';
				$sum[$k] += $rs->fields['c'.$k];
			}
			
			$tpl->assignDynamic('row', array(
				'NO'			=>	++$i,
				'VJENIS'	=>	$rs->fields['name_formal'],
				'VAWAL'		=>	$rs->fields['awal'],
				'VMASUK'	=>	$rs->fields['masuk'],
				'VKELUAR'	=>	$rs->fields['keluar_hidup'],
				'VK48'		=>	$rs->fields['kurang48'],
				'VL48'		=>	$rs->fields['lebih48'],
				'VJUMLAH'	=>	$rs->fields['keluar_mati'],
				'VDIRAWAT'=>	$rs->fields['dirawat'],
				'VAKHIR'	=>	$rs->fields['akhir'],
				'VINAP'		=>	$rs->fields['inap'],
				'VCLASS'	=>	$vclass,
			));	
			$tpl->parseConcatDynamic('row');
			
			$sum_awal		+=	$rs->fields['awal'];
			$sum_masuk	+=	$rs->fields['masuk'];
			$sum_hidup	+=	$rs->fields['keluar_hidup'];
			$sum_kr48		+=	$rs->fields['kurang48'];
			$sum_lb48		+=	$rs->fields['lebih48'];
			$sum_mati		+=	$rs->fields['keluar_mati'];
			$sum_dirawat+=	$rs->fields['dirawat'];
			$sum_akhir	+=	$rs->fields['akhir'];
			$sum_inap		+=	$rs->fields['inap'];
			
			$rs->moveNext();
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_pop&cmd=report_rl1&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		foreach($class as $k => $v)
		{
			$vsum .= '<td align="center" valign="top" style="font-weight:bold" class="sum">'.$sum[$k].'</td>';
		}
		
		$tpl->assign(array(
			'MRN'							=>	$base->getLang('No.RM'),
			'NAME'						=>	$base->getLang('Nama'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'Tampil'					=>	$base->getLang('Tampil'),
			'PERIODA'					=>	$base->getLang('Perioda'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'DATE1'						=> 	$this->get_var('m', date("m")).'/'.$this->get_var('y', date("Y")),
			'DATE2'						=>	$this->get_var('m2', date("m")).'/'.$this->get_var('y2', date("Y")),
			
			'VSUM_AWAL'		=>	$sum_awal,
			'VSUM_MASUK'	=>	$sum_masuk,
			'VSUM_KELUAR'	=>	$sum_hidup,
			'VSUM_K48'		=>	$sum_kr48,
			'VSUM_L48'		=>	$sum_lb48,
			'VSUM_JUMLAH'	=>	$sum_mati,
			'VSUM_DIRAWAT'=>	$sum_dirawat,
			'VSUM_AKHIR'	=>	$sum_akhir,
			'VSUM_INAP'		=>	$sum_inap,
			'VSPAN_CLASS'	=>	count($class),
			'VSUM_CLASS'	=>	$vsum,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_report_labgroup_deases($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=group_deases.'.xls);
			$tpl=$base->_get_tpl('report_labgroup_deases_exel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('report_labgroup_deases.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_labgroupdeases&m='.$this->get_var('m').'&y='.$this->get_var('y').'&is_excel=1&row='.$this->get_var('row').'&'.MYSID.'\');"  class="buttons">';
		
	 	$sql = "select  lgdid, name, description, ltpid from lab_group_deases where is_delete = 'f'";
	    $rs = $base->dbQuery($sql);
		
		 
		 if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$i=1;
			while(!$rs->EOF) 
			{
					$jumlah_item = sizeof(split(";",$rs->fields['ltpid'])) -1;
					
					$sqlitem = "select get_lab_group_deases('{$dt['start']}','{$dt['end']}',".$rs->fields['lgdid'].",$jumlah_item)
						";
	    			$textitem =  $base->dbGetOne($sqlitem);
					$text = split(":",$textitem);
					
					$tpl->assignDynamic('row', array(
					'NO'			=>	$i++,
					'VNAME'			=>	$rs->fields['name'],
					'VDESC'			=>	$rs->fields['description'],
					'VITEM'			=>	$jumlah_item,
					'VTOTAL'		=>	$text[0],
					'VALL'			=>	$text[1],
					'VNOTALL'		=> 	$text[2],
				));
			 	$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
	 	$tpl->assign(array(
			'Tampil'		=>	$base->getLang('Tampil'),
			'DESCRIPTION'	=>	$base->getLang('Keterangan'),
			'ITEM'			=>	$base->getLang('Total Item'),
			'TOTAL'			=>	$base->getLang('Total Order'),
			'ALL_ITEM'		=>	$base->getLang('All Checked'),
			'NOT_ALL_ITEM'	=>	$base->getLang('Not All checked'),
		    'PERIODA'		=>	$base->getLang('Periode'),
			'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'NAME'			=>  $tott,
			'SID'			=>	MYSID,
		));
				
		$this->tpl=$tpl;
	}
	
	//==============================
	
	function sub_report_inpatient_finance($base)/*{{{*/
  	{
		#$base->db->debug = true;
  		$is_inp = $this->get_var('is_inp', 't');
			$is_excel = $this->get_var('is_excel');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_inpatient_finance'.xls);
			$tpl=$base->_get_tpl('report_inpatient_finance_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 				= fopen ($filename, "r");
			$css 				= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_inpatient_finance.html');
		}
		$this->info_rs($base, $tpl);
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);			

					
		 $sql = "SELECT a.regpid,a.no_reg,a.pid,format_rm(a.pid) AS mrn,
              	hc.class_name ,d.name_real ,a.reg_date,a.discharge_date ,
              	c.create_time AS born_date ,a.doctor_id,get_doctor_name(a.doctor_id) AS doctor ,
              	c.total_discount+c.total_amount as total_bill ,
              	c.bill_type || '-' || c.bill_no as bill_no,
              	(select min(x.name_formal) as department from department x, doctor_dept y, emp z where y.did = x.did 
              	 and a.doctor_id=z.pid and z.empid=y.empid group by y.empid) as spec,
              	 (select sum(x.amount) from bill_patient_row x where x.bphid=4 and x.bpid = c.bpid) as lab_amount, 
              	 (select sum(x.amount) from bill_patient_row x where x.bphid=5 and x.bpid = c.bpid) as rad_amount
              FROM regpatient a, bill_patient c, person d, hotel_room hr,
              	hotel_class hc, hotel_bed hb 
              WHERE a.regpid=c.regpid
              	AND d.pid=a.pid
              	AND DATE(c.bill_date) BETWEEN '".$dt['start']."' and '".$dt['end']."'
              	AND a.current_bed_nr = hb.hbid
              	AND hb.hrid=hr.hrid AND hr.hcid=hc.hcid
              ORDER BY c.create_time";		
				
		$rs = $base->dbQuery($sql);
		//echo $sql;
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['reg_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$adm_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['discharge_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$discharge_date = $dp->dbtstamp2string($date[0]);
				
				$date = explode(' ', $rs->fields['born_date']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$born_date = $dp->dbtstamp2string($date[0]);
				
				
				//definisi treatment
				$vtreatment='';
				
				$sql_treatment = "select b.tdkname from patient_tindakan a, poly_tdk_list b 
				                  where a.ptiid=b.ptiid and a.regpid=". $rs->fields['regpid'] .
				                  "group by b.tdkname" ;
				
				$rs_treatment = $base->dbQuery($sql_treatment);
				//echo $sql_treatment; 
				
				while(!$rs_treatment->EOF) 
					{
				    $vtreatment.= $rs_treatment->fields['tdkname'] . '; ';		
						$rs_treatment->moveNext();
					}
				
				//echo 'doc-id' . $rs->fields['doctor_id'] . 'spec' . $rs->fields['spec'];
							
				$tpl->assignDynamic('row', array(
					'NO'							=>	$i++,
					'MRNUMBER'				=>	$rs->fields['mrn'],
					'NAME_REAL'				=>	'-' . $rs->fields['name_real'],
					'ADM DATE'				=>	$adm_date,	
					'DISCHARGE DATE'	=>	$discharge_date,
					'DOCTOR'					=>  $rs->fields['doctor'],
					'VSPEC'						=>  $rs->fields['spec'],
					'NO REGISTRASI'		=>  $rs->fields['no_reg'],
					'NO_BILL'					=>  $rs->fields['bill_no'],
					'VTREATMENT'			=> 	$vtreatment,
					'VLAB_AMT'				=> 	($is_excel == 1) ? $rs->fields['lab_amount'] : $this->format_money($base,$rs->fields['lab_amount']),
					'VRAD_AMT'				=> 	($is_excel == 1) ? $rs->fields['rad_amount'] : $this->format_money($base,$rs->fields['rad_amount']),
					'BILL_MOM'				=> ($is_excel == 1) ? $rs->fields['total_bill'] : $this->format_money($base,$rs->fields['total_bill']),
					'CLASS'						=> $rs->fields['class_name'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
				
		$tpl->assign(array(
			'UNBILL REPORT'	=>	$base->getLang('UNBILL REPORT'),
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Nama'),
			'ADM DATE'		=>	$base->getLang('Tgl. Masuk'),
			'WARD'			=>	$base->getLang('Info Ruang Inap'),
			'Tutup'			=>	$base->getLang('Tutup'), 
		  'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	
	//==============================
    
  /*
  * fungsi untuk menampilkan rekap pasien perusahaan di laboratorium
  * last modified by icep 24/25 April 2012
  */
    function sub_rekap_perusahaan2($base)/*{{{*/
  { 
    
	//$base->db->debug=true;
  	// SAVE TO EXCEL OK.....!
	$is_excel = $this->get_var('is_excel');
	$row = $this->get_var('row',1);
	$did = $this->get_var('did');
	$per_date = $this->get_var('per_tgl');
    $ifirm_id = $this->get_var('ifirm_id');
	$dp = new dateparse;
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rekap_pasien_perusahaan-row_'.$row.'.xls');
		$tpl = $base->_get_tpl('rekap_perusahaan_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rekap_perusahaan2.html');	
	}
	
	$tpl->defineDynamicBlock('row');
    $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
    $dt = new dateparse;
    /*
    $d=$this->get_var('d');
    $m=$this->get_var('m');
    $y=$this->get_var('y');
    $d2=$this->get_var('d2');
    $m2=$this->get_var('m2');
    $y2=$this->get_var('y2');
    if (!$d) $d=date("d");
    if (!$m) $m=date("m");
    if (!$y) $y=date("Y");
    if (!$d2) $d2=date("d");
    if (!$m2) $m2=date("m");
    if (!$y2) $y2=date("Y");
  $start = $y."-".$m."-".$d;
  $end = $y2."-".$m2."-".$d2;
    //$tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
    //bulan&tahun
    $tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    $tpl->Assign('AWAL',$tgls);

    $tgls2 .= "<select name=\"d2\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
	*/
    
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    
	$sql_com = "(SELECT '".$base->getlang('Periode Per Registrasi')."' AS name_formal,1 AS val)
			UNION
			(SELECT '".$base->getlang('Periode Per Payment')."' AS name_formal,2 AS val) order by val";
	$rs_com = $base->dbQuery($sql_com);
	$com_date = $rs_com->getMenu2('per_tgl',$per_date,false,false,0,'class="textbox"');
	
	/*$sql = "(SELECT 'ALL' AS name_formal,0 AS did ORDER BY name_formal)
			UNION
			(SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
            --dept_type = '0' AND
            is_del = FALSE AND is_inactive = FALSE ORDER BY name_short) order by name_formal,did";
	$rs_d = $base->dbQuery($sql);*/
	$rs_d = $this->_get_data_department($base, 'f', '0', 't');
	$cb_d = $rs_d->getMenu2('did',$did,true,false,0,'class="textbox"');
	
	$urutid = $this->get_var('urutid','a.reg_date');
	$sql = "		SELECT '".$base->getLang('Tanggal Masuk')."', ' a.reg_date' AS urutid
			UNION 	SELECT '".$base->getLang('Penjamin')."', 'b.ifirm_name' AS urutid";
	$rs_urut  = $base->dbQuery($sql);
	$cb_urut = $rs_urut->getMenu2('urutid',$urutid,false,false,0,'class="textbox"');
    
    //icep 25-04-12
    $sql_penj = "select ifirm_name, ifirm_id from insurance_firm order by lower(ifirm_name)";
	$rs_penj  = $base->dbQuery($sql_penj);
	$cb_penj = $rs_penj->getMenu2('ifirm_id',$ifirm_id,true,false,0,'class="textbox"');
	
    $tpl->Assign(array(
		'AKHIR'	=> $tgls2,
		//'START'	=> $dp->isodate2string($start),
		//'END'	=> $dp->isodate2string($end),
		'VDEPT'	=> $cb_d,
		'VURUT'	=> $cb_urut,
        //icep
        'tgl1' => $start,
        'tgl2' => $end,
		'START' => $start,
        'END' => $end,
        'CBPENJ' => $cb_penj,
	));
	
    if($this->get_var('cmd')=="act")
    {
	  if(!empty($this->P))
	  {
	  	$arr = $this->P;
		$link = "&mod=rekap_perusahaan2&cmd=act";
		$link_excel = "print2.php?mod=rekap_perusahaan2&cmd=act";
	  }
	  else
	  {
	  	$arr = $this->Q;	
		$link_excel = "print2.php?1=1";
	  }
	  foreach($arr as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  
      $link .= $add_link;
	  $link_excel .= $add_link;
	  
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
	   
	  $save_to_excel = '  <div id="divbut">
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">
						  </div>';
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
	  
	  if($per_date == 1)
	  {
		$addsql = "AND  date(a.reg_date) BETWEEN '{$start}' AND '{$end}'";
	  }
	  else if($per_date ==2)
	  {
		$addsql = "AND  date(e.pay_date) BETWEEN '{$start}' AND '{$end}'";
	  }
	  else
	  {
		$addsql = "AND  date(a.reg_date) BETWEEN '{$start}' AND '{$end}'";
	  }
	  
	  if($did > 0)
	  	$addwhere = " AND c.did=".$did;
      if($ifirm_id)
      	$addwhere .= " AND a.ifirm_id=".$ifirm_id;
	  /*
      $sql="SELECT * FROM regpatient a, insurance_firm b, department c,bill_patient d,bill_patient_payment e
        WHERE a.ifirm_id=b.ifirm_id AND a.regpid=d.regpid AND d.bpid=e.bpid AND a.current_dept_nr=c.did $addsql
       */ 
       //modif by icep 24-04-12,last update 160713
      $sql="SELECT * ,(CASE WHEN a.pid IS NULL OR a.pid=0 THEN a.nama_bebas ELSE get_name(a.pid) END) AS name,a.pid
        FROM regpatient a, insurance_firm b, department c,bill_patient d
        LEFT JOIN bill_patient_payment e ON d.bpid=e.bpid
        WHERE a.ifirm_id=b.ifirm_id AND a.regpid=d.regpid AND a.current_dept_nr=c.did $addsql
		".$addwhere."
		";
		if($urutid!='')
	  	$sql .= " ORDER BY ".$urutid;
		//echo $sql;
      $p = new TeraNavbar($base,'baris');
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	  $maxnum = 50;
	  if ($is_excel == 1) 
	  {
      	$rs = $base->dbquery($sql);
      }
	  else
	  {
	  	$rs = $p->Execute($sql,$maxnum,$maxnum);
	  }
	  $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
        $l .= $links[$y] . "&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
	  
      $i=@intval($this->get_var('baris') * $maxnum);
      if($rs->EOF)
      {
        $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
            ));
      }
        while(!$rs->EOF)
        {
        $i++;
		//echo $i;
        $tpl->assignDynamic('row',array(
            'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     =>  $i,
            'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA'   => $rs->fields['name'],
            'VTGL_M'   =>  $dt->dbtstamp2string($rs->fields['reg_date']),
            'VTGL_K'   =>  $dt->dbtstamp2string($rs->fields['discharge_date']),
            'VUNIT'   => $rs->fields['name_formal'],
            'VJAMIN'   =>  $rs->fields['ifirm_name'],
            'VPOLIS'   => $rs->fields['nopeg'],
            'VPEG'    => $rs->fields['nama_pegawai'],
            'VBAG'  => $rs->fields['bagian'],
            'VHUB' => $rs->fields['hub_pegawai'],
            'VGRP'  => $rs->fields['subgroup'],
            'VUSAHA'=> ($rs->fields['firm_member']=='')?'':$base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='".$rs->fields['firm_member']."'"),
            ));
      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
        } 
    }
    else
    {
      $tpl->assign('PREVNEXT',"");
        $tpl->assignDynamic('row',array(
            'VBG'     => (($i%2)==0)?'#FFFFFF':'#F5F5F5',
            'VNO'     => '-',
            'VNORM'   => '-',
            'VNAMA'   => '-',
            'VTGL_M'  => '-',
            'VTGL_K'  => '-',
            'VUNIT'   => '-',
            'VJAMIN'  => '-',
            'VPOLIS'  => '-',
            'VPEG'    => '-',
            'VBAG'    => '-',
            'VHUB'    => '-',
            'VGRP'    => '-',
            'VUSAHA'  => '-',
            ));
		$tpl->assign(array(
				'SAVE_TO_EXCEL'	=> $base->getlang('Save to Excel'),
		));
		
		
		
    }
	
	
		$tpl->assign(array(
			'No'=>$base->getlang('No'),
			'No.RM'=>$base->getlang('No.RM'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Tanggal_Masuk'=>$base->getlang('Tanggal Masuk'),
			'Tanggal_Keluar'=>$base->getlang('Tanggal Keluar'),
			'UNIT'=>$base->getlang('UNIT'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Perusahaan'=>$base->getlang('Perusahaan'),
			'No_Pegawai/No.Polis'=>$base->getlang('No Pegawai/No.Polis'),
			'Nama_Pegawai'=>$base->getlang('Nama Pegawai'),
			'Bagian'=>$base->getlang('Bagian'),
			'Group'=>$base->getlang('Group'),
			'Hubungan'=>$base->getlang('Hubungan'),
			'Periode'=>$com_date,
			'Departemen'=>$base->getlang('Departemen'),
			'Urut_Berdasarkan'=>$base->getlang('Urut Berdasarkan'),
			'REKAPITULASI_PASIEN_PERUSAHAAN'=>$base->getlang('Rekapitulasi Pasien Perusahaan'),
			'Tampil'=>$base->getlang('Tampil'),
			's/d'	=> $base->getlang('s/d'),
			));
	
    $this->tpl = $tpl;
  }/*}}}*/

    //revisi erik 2 Mei 2010
    //revisi icep 20131029
	function _report_header($base,$type=1,$url,$judul)/*{{{*/
	{
		if($type==1){
            $tpl = $base->_get_tpl('report_header_tgl12.html');
		}else if($type==2){
            $tpl = $base->_get_tpl('report_header_pagisiang.html');
            $is_malam = $this->get_var('is_malam','f');
            if($is_malam == 'f'){
                $tpl->assign('p', 'SELECTED');
                $wkt = 'PAGI';
    		}else{
                $tpl->assign('s', 'SELECTED');
                $wkt = 'SORE';
    		}
		}
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
        $end	= $this->get_var('tgl2',date('d-m-Y'));	
		$dept=$this->get_var('dept',-1);
        $tipe_rep = $this->get_var('tipe_rep',2);
        $rep    = $this->get_var('rep');
		/*		
		$sql="SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
        */
        //new by icep 250412
        $sql = "SELECT name_short,did FROM department WHERE is_dept_list IN ('2','3') AND  
        --dept_type = '0' AND
        is_del = FALSE AND is_inactive = FALSE ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept2=$rs->getMenu2('dept',$dept,true,0,true,'class="textbox" id="dept"');
        
        $dp  = new dateparse;
    	$yy  = $this->get_var('yy',date('Y'));
    	$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($yy,date('Y')-3,date('Y')+3)."</select>\r\n";
    
        //end icep
				
        $tampil = $this->get_var('tampil',0);
        $row    = $this->get_var('row');
        if($row=='') $addrow = ''; else $addrow = '&row='.$row;
        $tpl->assign(array(
        'TGL1'    => $start,
        'TGL2'    => $end,
		'Departement' =>$base->getlang('Poli'),
		'VDEPT' => $dept2,
		'JUDUL'   => $base->getlang($judul),
		'PERIODE' => $base->getlang('Periode'),
        'TAMPIL'  => $base->getlang('Tampil'),
        'TUTUP'   => $base->getlang('Tutup'),
        'FURL'    => $url.$addrow,
		'SID'     => MYSID,
        'Tipe_Report'=> $base->getlang('Tipe Report'),
        'Tahunan'  => $base->getlang('Tahunan'),
        'Harian'   => $base->getlang('Harian'),
        'SHOWTIPE' => ($tipe_rep=='1')? '':'none',
        'TIPE_REP' => $tipe_rep,
        'CHK1'     => ($rep=='daily' || $rep=='')? 'checked="checked"' : '',
        'CHK2'     => ($rep=='yearly')? 'checked="checked"' : '',
        'YY'       => $tanggil,
		));
        
        if($tampil==1){
            $tpl->assign('EXTRAJS', "<script type='text/javascript'>
            $(document).ready(function() { $('input#tampil_button').click() });</script>");
        }else{
            $tpl->assign('EXTRAJS', "");
        }
		$this->tpl = $tpl;
	}/*}}}*/

	function _report_header__OLD($base,$type=1,$url,$judul)/*{{{*/
	{
		if($type==1){
            $tpl = $base->_get_tpl('report_header_tgl12.html');
		}else if($type==2){
            $tpl = $base->_get_tpl('report_header_pagisiang.html');
            $is_malam = $this->get_var('is_malam','f');
            if($is_malam == 'f'){
                $tpl->assign('p', 'SELECTED');
                $wkt = 'PAGI';
    		}else{
                $tpl->assign('s', 'SELECTED');
                $wkt = 'SORE';
    		}
		}
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
	    $end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tampil = $this->get_var('tampil',0);
        $row    = $this->get_var('row');
        if($row=='') $addrow = ''; else $addrow = '&row='.$row;
        $tpl->assign(array(
        'TGL1'    => $start,
        'TGL2'    => $end,
		'JUDUL'   => $base->getlang($judul),
		'PERIODE' => $base->getlang('Periode'),
        'TAMPIL'  => $base->getlang('Tampil'),
        'TUTUP'   => $base->getlang('Tutup'),
        'FURL'    => $url.$addrow,
		'SID'     => MYSID,
		));
        
        if($tampil==1){
            $tpl->assign('EXTRAJS', "<script type='text/javascript'>
            $(document).ready(function() { $('input#tampil_button').click() });</script>");
        }else{
            $tpl->assign('EXTRAJS', "");
        }
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_report_lama_entry_icd($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('report_lama_entri_icd.html');
		
		$lama_entry = $this->get_var('lama_entry');
		$row = $this->get_var('row');
		$is_excel = $this->get_var('is_excel');
		
		if($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_lama_entry_icd-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('report_lama_entri_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		$tpl->defineDynamicBlock('row');
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
		$sql_lama = "SELECT '< 14 hari', 1 
									UNION SELECT '= 14 hari', 2
									UNION SELECT '> 14 hari', 3";
		$rs_lama = $base->dbQuery($sql_lama);
				
		$addsql = "";
		
		$addsql .= " AND DATE(b.reg_date) BETWEEN '$start' AND '$end' ";
		switch($lama_entry)
		{
			case 1: 
				$addsql .= " AND (DATE(a.create_time) - DATE(b.discharge_date)) < 14 "; 
				$lama_entry_txt = 'kurang dari 14hari';
				break;
			case 2:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.discharge_date)) = 14 "; 
				$lama_entry_txt = 'sama dengan 14hari';
				break;
			case 3:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.discharge_date)) > 14 "; 
				$lama_entry_txt = 'lebih dari 14hari';
				break;
			default:
				$addsql .= " "; break;
		}
		
		$sql = "SELECT b.pid, (myconcats(d.name_real,d.name_marga)) as name, d.sex, b.regpid
							, to_char(a.create_time, 'DD Mon YYYY') as tgl_entry
							, AGE(cast(cast(d.date_birth as text) as timestamp)) as usia
							, to_char(b.discharge_date, 'DD Mon YYYY') as tgl_keluar
							, to_char(b.reg_date, 'DD Mon YYYY') as tgl_masuk
							, (myconcats(c.name_real,c.name_marga))as user_entry
							, AGE(DATE(a.create_time), DATE(b.discharge_date)) as lama_entry
							, e.name_formal
						FROM patient_icd a, regpatient b, person c, person d, department e
						WHERE a.regpid=b.regpid AND a.create_id=c.pid AND b.pid=d.pid AND e.did=b.current_dept_nr
							{$addsql}";
		//echo "<pre>$sql</pre>";
		$rss= $base->db->Execute($sql);
 	  $count_row= $rss->RecordCount();

		if($is_excel == 1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			
			foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=report_lama_entry_icd".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=7 align=center>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{	
			$umur = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['usia'])))))));
			
			$tpl->assignDynamic('row', array(
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'		=> $rs->fields['name'],
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
				'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VUMUR'		=> $umur,
				'VTGL_KELUAR'	=> $rs->fields['tgl_keluar'],
				//'VTGL_KELUAR'	=> $rs->fields['tgl_masuk'],
				'VTGL_ENTRY'	=> $rs->fields['tgl_entry'],
				'VLAMA' => ($rs->fields['lama_entry'] == '00:00:00') ? '0 hari' : str_replace('days', 'hari', $rs->fields['lama_entry']),
				'VUSER'	=> $rs->fields['user_entry'],
				'VREGPID2'	=> $rs->fields['regpid'],
				'SID'		=> MYSID,
				'VPID'	=> $rs->fields['pid'],
				'VPOLI'		=> $rs->fields['name_formal'],
				'VNOREG'	=> $this->get_admit_id($rs->fields['regpid']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
		'VLAMA_ENTRY'	=> ($is_excel == 1) ? $lama_entry_txt : $rs_lama->getMenu2('lama_entry', $lama_entry, true, false, 0, 'stryle="width:150px;"'),
		'Periode'	=> $base->getLang('Perioda Pasien Keluar'),
		'LAMA_ENTRY_ICD'	=> $base->getLang('Lama Entry ICD'),
		'TITLE'	=> $base->getLang('Laporan lama entry ICD'),
		'NO.RM'	=> 'No. RM',
		'NAMA'	=> $base->getLang('Nama'),
		'UMUR'	=> $base->getLang('Umur'),
		'TGL.KELUAR'		=> $base->getLang('Tgl. Keluar'),
		//'TGL.KELUAR'		=> $base->getLang('Tgl. Masuk'),
		'TGL.ENTRYICD'	=> $base->getLang('Tgl. Entry ICD'),
		'LAMA_HARI_ENTRY'	=> $base->getLang('Lama Hari Entry'),
		'USER_ENTRY'		=> $base->getLang('User Entry'),
		'FIND'	=> $base->getLang('Tampil'),
		'NAMA POLIKLINIK'	=> 'NAMA POLIKLINIK',
		'NO REGISTRASI'	=> 'NO REGISTRASI',
		'KELAMIN' 	=> 'JENIS KELAMIN',
    	));	
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_report_lama_entry_icd_old($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('report_lama_entri_icd.html');
		
		$lama_entry = $this->get_var('lama_entry');
		$row = $this->get_var('row');
		$is_excel = $this->get_var('is_excel');
		
		if($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_lama_entry_icd-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('report_lama_entri_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		$tpl->defineDynamicBlock('row');
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
		$sql_lama = "SELECT '< 14 hari', 1 
									UNION SELECT '= 14 hari', 2
									UNION SELECT '> 14 hari', 3";
		$rs_lama = $base->dbQuery($sql_lama);
				
		$addsql = "";
		
		$addsql .= " AND DATE(b.reg_date) BETWEEN '$start' AND '$end' ";
		switch($lama_entry)
		{
			case 1: 
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) < 14 "; 
				$lama_entry_txt = 'kurang dari 14hari';
				break;
			case 2:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) = 14 "; 
				$lama_entry_txt = 'sama dengan 14hari';
				break;
			case 3:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) > 14 "; 
				$lama_entry_txt = 'lebih dari 14hari';
				break;
			default:
				$addsql .= " "; break;
		}
		
		$sql = "SELECT b.pid, (myconcats(d.name_real,d.name_marga)) as name, d.sex, b.regpid
							, to_char(a.create_time, 'DD Mon YYYY') as tgl_entry
							, AGE(cast(cast(d.date_birth as text) as timestamp)) as usia
							, to_char(b.discharge_date, 'DD Mon YYYY') as tgl_keluar
							, to_char(b.reg_date, 'DD Mon YYYY') as tgl_masuk
							, (myconcats(c.name_real,c.name_marga))as user_entry
							, AGE(DATE(a.create_time), DATE(b.reg_date)) as lama_entry
							, e.name_formal
						FROM patient_icd a, regpatient b, person c, person d, department e
						WHERE a.regpid=b.regpid AND a.create_id=c.pid AND b.pid=d.pid AND e.did=b.current_dept_nr
							{$addsql}";
		//echo "<pre>$sql</pre>";
		$rss= $base->db->Execute($sql);
    	$count_row= $rss->RecordCount();

		if($is_excel == 1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			
			foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=report_lama_entry_icd".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=7 align=center>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{	
			$umur = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['usia'])))))));
			
			$tpl->assignDynamic('row', array(
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'		=> $rs->fields['name'],
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
				'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VUMUR'		=> $umur,
				'VTGL_KELUAR'	=> $rs->fields['tgl_keluar'],
				//'VTGL_KELUAR'	=> $rs->fields['tgl_masuk'],
				'VTGL_ENTRY'	=> $rs->fields['tgl_entry'],
				'VLAMA' => ($rs->fields['lama_entry'] == '00:00:00') ? '0 hari' : str_replace('days', 'hari', $rs->fields['lama_entry']),
				'VUSER'	=> $rs->fields['user_entry'],
				'VREGPID2'	=> $rs->fields['regpid'],
				'SID'		=> MYSID,
				'VPID'	=> $rs->fields['pid'],
				'VPOLI'		=> $rs->fields['name_formal'],
				'VNOREG'	=> $this->get_admit_id($rs->fields['regpid']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
		'VLAMA_ENTRY'	=> ($is_excel == 1) ? $lama_entry_txt : $rs_lama->getMenu2('lama_entry', $lama_entry, true, false, 0, 'stryle="width:150px;"'),
		'Periode'	=> $base->getLang('Perioda Pasien Keluar'),
		'LAMA_ENTRY_ICD'	=> $base->getLang('Lama Entry ICD'),
		'TITLE'	=> $base->getLang('Laporan lama entry ICD'),
		'NO.RM'	=> 'No. RM',
		'NAMA'	=> $base->getLang('Nama'),
		'UMUR'	=> $base->getLang('Umur'),
		'TGL.KELUAR'		=> $base->getLang('Tgl. Keluar'),
		//'TGL.KELUAR'		=> $base->getLang('Tgl. Masuk'),
		'TGL.ENTRYICD'	=> $base->getLang('Tgl. Entry ICD'),
		'LAMA_HARI_ENTRY'	=> $base->getLang('Lama Hari Entry'),
		'USER_ENTRY'		=> $base->getLang('User Entry'),
		'FIND'	=> $base->getLang('Tampil'),
		'NAMA POLIKLINIK'	=> 'NAMA POLIKLINIK',
		'NO REGISTRASI'	=> 'NO REGISTRASI',
		'KELAMIN' 	=> 'JENIS KELAMIN',
    	));	
		
		$this->tpl = $tpl;
	}/*}}}*/		

	function sub_report_lama_entry_icd_old___($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('report_lama_entri_icd.html');
		
		$lama_entry = $this->get_var('lama_entry');
		$row = $this->get_var('row');
		$is_excel = $this->get_var('is_excel');
		
		if($is_excel == 1)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_lama_entry_icd-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('report_lama_entri_icd_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		$tpl->defineDynamicBlock('row');
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
		
		$sql_lama = "SELECT '< 14 hari', 1 
									UNION SELECT '= 14 hari', 2
									UNION SELECT '> 14 hari', 3";
		$rs_lama = $base->dbQuery($sql_lama);
				
		$addsql = "";
		
		$addsql .= " AND DATE(b.reg_date) BETWEEN '$start' AND '$end' ";
		switch($lama_entry)
		{
			case 1: 
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) < 14 "; 
				$lama_entry_txt = 'kurang dari 14hari';
				break;
			case 2:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) = 14 "; 
				$lama_entry_txt = 'sama dengan 14hari';
				break;
			case 3:
				$addsql .= " AND (DATE(a.create_time) - DATE(b.reg_date)) > 14 "; 
				$lama_entry_txt = 'lebih dari 14hari';
				break;
			default:
				$addsql .= " "; break;
		}
		
		$sql = "SELECT b.pid, (myconcats(d.name_real,d.name_marga)) as name, d.sex, b.regpid
							, to_char(a.create_time, 'DD Mon YYYY') as tgl_entry
							, AGE(cast(cast(d.date_birth as text) as timestamp)) as usia
							, to_char(b.discharge_date, 'DD Mon YYYY') as tgl_keluar
							, to_char(b.reg_date, 'DD Mon YYYY') as tgl_masuk
							, (myconcats(c.name_real,c.name_marga))as user_entry
							, AGE(DATE(a.create_time), DATE(b.reg_date)) as lama_entry
							, e.name_formal
						FROM patient_icd a, regpatient b, person c, person d, department e
						WHERE a.regpid=b.regpid AND a.create_id=c.pid AND b.pid=d.pid AND e.did=b.current_dept_nr
							{$addsql}";
		//echo "<pre>$sql</pre>";
		$rss= $base->db->Execute($sql);
    	$count_row= $rss->RecordCount();

		if($is_excel == 1)
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			
			foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=report_lama_entry_icd".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link;
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}
		
		if($rs->EOF)
			$tpl->assign('row', '<tr><td colspan=7 align=center>Tidak ada data</td></tr>');
		
		while(!$rs->EOF)
		{	
			$umur = str_replace('mon','bln',str_replace('mons','bln',str_replace('day','hr',str_replace('days','hr',str_replace('year','thn',str_replace('years','thn',str_replace('17:00','',$rs->fields['usia'])))))));
			
			$tpl->assignDynamic('row', array(
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'		=> $rs->fields['name'],
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
				'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
				'VUMUR'		=> $umur,
				//'VTGL_KELUAR'	=> $rs->fields['tgl_keluar'],
				'VTGL_KELUAR'	=> $rs->fields['tgl_masuk'],
				'VTGL_ENTRY'	=> $rs->fields['tgl_entry'],
				'VLAMA' => ($rs->fields['lama_entry'] == '00:00:00') ? '0 hari' : str_replace('days', 'hari', $rs->fields['lama_entry']),
				'VUSER'	=> $rs->fields['user_entry'],
				'VREGPID2'	=> $rs->fields['regpid'],
				'SID'		=> MYSID,
				'VPID'	=> $rs->fields['pid'],
				'VPOLI'		=> $rs->fields['name_formal'],
				'VNOREG'	=> $this->get_admit_id($rs->fields['regpid']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
		'tgl1' => $start,
		'tgl2' => $end,
		'VLAMA_ENTRY'	=> ($is_excel == 1) ? $lama_entry_txt : $rs_lama->getMenu2('lama_entry', $lama_entry, true, false, 0, 'stryle="width:150px;"'),
		'Periode'	=> $base->getLang('Perioda Pasien Keluar'),
		'LAMA_ENTRY_ICD'	=> $base->getLang('Lama Entry ICD'),
		'TITLE'	=> $base->getLang('Laporan lama entry ICD'),
		'NO.RM'	=> 'No. RM',
		'NAMA'	=> $base->getLang('Nama'),
		'UMUR'	=> $base->getLang('Umur'),
		//'TGL.KELUAR'		=> $base->getLang('Tgl. Keluar'),
		'TGL.KELUAR'		=> $base->getLang('Tgl. Masuk'),
		'TGL.ENTRYICD'	=> $base->getLang('Tgl. Entry ICD'),
		'LAMA_HARI_ENTRY'	=> $base->getLang('Lama Hari Entry'),
		'USER_ENTRY'		=> $base->getLang('User Entry'),
		'FIND'	=> $base->getLang('Tampil'),
		'NAMA POLIKLINIK'	=> 'NAMA POLIKLINIK',
		'NO REGISTRASI'	=> 'NO REGISTRASI',
		'KELAMIN' 	=> 'JENIS KELAMIN',
    	));	
		
		$this->tpl = $tpl;
	}/*}}}*/
  
	  function sub_lap_list_pasien_baru_perhari($base)
  {
    $base->db->debug = false;
    $is_inp = $this->get_var('is_inpatient');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 't') 
		{
			if($is_inp=='f') $row = 'outpatient';
			elseif($is_inp=='t') $row = 'inpatient';
			else $row = 'all';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_list_pasien_baru_perhari_'.$row.'.xls');
			$tpl=$base->_get_tpl('report_list_pasien_baru_perhari_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_list_pasien_baru_perhari.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);		
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
    $end	= $this->get_var('tgl2',date('d-m-Y'));	
    
    $sq_inout = "SELECT 'Rawat Inap', 't' UNION SELECT 'Rawat Jalan', 'f'";
    $rs_inout = $base->dbQuery($sq_inout);
    $cb_inout = $rs_inout->getMenu2('is_inpatient', $is_inp, true, false);
    
    $addsql = ($is_inp != "") ? " AND x.is_inpatient='".$is_inp."' " : "";
    
    $sql = "SELECT a.pid, CASE WHEN a.pid <> 0 THEN b.name_real ELSE a.nama_bebas END AS name_real
              , CASE WHEN a.pid <> 0 THEN b.date_birth ELSE a.lahir_bebas END AS date_birth
              , b.ph_nr
              , CASE WHEN a.pid <> 0 THEN b.sex ELSE a.sex_bebas END AS sex
              , CASE WHEN a.pid <> 0 THEN b.addr_str ELSE a.alamat_bebas END AS addr_str
			  , b.name_family
            FROM regpatient a, person b
            WHERE a.pid=b.pid {$addsql} AND DATE(reg_date) BETWEEN '{$start}' AND '{$end}' AND 
									b.pid IN ()
									";    
    $sql = "SELECT a.pid, a.name_real, a.date_birth, a.ph_nr, a.sex, COALESCE(a.addr_str, a.addr_str1) addr_str 
						FROM person a
						WHERE a.pid IN (SELECT x.pid 
														FROM regpatient x, person y 
						WHERE x.pid=y.pid AND (DATE(x.reg_date) BETWEEN '{$start}' AND '{$end}'
						AND DATE(y.create_time) BETWEEN '{$start}' AND '{$end}') $addsql
														GROUP BY x.pid
														--HAVING COUNT(x.regpid) = 1
							)";
									
		//echo "<pre>$sql</pre>";						
    if($is_excel == 't')
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			$rss= $base->db->Execute($sql);
   		$count_row= $rss->RecordCount();
			
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}
		
		$i = ($this->get_var('row') * $base->kcfg['maxnum']);
		if($rs->EOF) $tpl->assign('row', '<tr><td colspan=7 align=center>Tidak ada data</td></tr>');   
   else while(!$rs->EOF)
   {
    $date = explode(' ', $rs->fields['date_birth']);				
		$time_x = explode(':', $date[1]);
		$time = $time_x[0].':'.$time_x[1];
		$date_birth = $dp->dbtstamp2string($date[0]);
        
    $tpl->assignDynamic('row', array(
      'VNO' => ++$i,
      'VNAMA' => $rs->fields['name_real'],
	  'VNAMA_KELUARGA' => $rs->fields['name_family'],
      'VTGL_LAHIR'  => $date_birth,
      'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
      'VALAMAT' => $rs->fields['addr_str'],
      'VNO_TELP'  => $rs->fields['ph_nr'],
      'VJENIS_KELAMIN'  => $this->get_sex($rs->fields['sex']),
    ));
    $tpl->parseConcatDynamic('row');
    $rs->moveNext();
   }
    
    $tpl->assign(array(
      'tgl1' => $start,
      'tgl2' => $end,
      'JUDUL' => $base->getLang('Index Pasien Baru Per Hari'),
      'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
      'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
      'INOUT'   => $cb_inout,
      'Tampil'  => $base->getLang('Tampil'),
      'NO_RM'   => $base->getLang('No. RM'),
      'NAMA'    => $base->getLang('Nama Sendiri'),
      'NAMA KELUARGA'    => $base->getLang('Nama Keluarga'),
      'TGL_LAHIR' => $base->getLang('Tanggal Lahir'),
      'ALAMAT'  => $base->getLang('Alamat'),
      'NO_TELP' => $base->getLang('No. Telepon'),
      'JENIS_KELAMIN' => $base->getLang('Jenis Kelamin'),
      'Excel'   => $base->getLang('Excel'),
    ));
    
    $this->tpl = $tpl;
  }
  function sub_lap_list_pasien_baru_perhari_oldddd($base)
  {
//    $base->db->debug = true;
    $is_inp = $this->get_var('is_inpatient');
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 't') 
		{
			if($is_inp=='f') $row = 'outpatient';
			elseif($is_inp=='t') $row = 'inpatient';
			else $row = 'all';
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_list_pasien_baru_perhari_'.$row.'.xls');
			$tpl=$base->_get_tpl('report_list_pasien_baru_perhari_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_list_pasien_baru_perhari.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);		
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
    $end	= $this->get_var('tgl2',date('d-m-Y'));	
    
    $sq_inout = "SELECT 'Rawat Inap', 't' UNION SELECT 'Rawat Jalan', 'f'";
    $rs_inout = $base->dbQuery($sq_inout);
    $cb_inout = $rs_inout->getMenu2('is_inpatient', $is_inp, true, false);
    
    $addsql = ($is_inp != "") ? " AND x.is_inpatient='".$is_inp."' " : "";
    
    $sql = "SELECT a.pid, CASE WHEN a.pid <> 0 THEN b.name_real ELSE a.nama_bebas END AS name_real
              , CASE WHEN a.pid <> 0 THEN b.date_birth ELSE a.lahir_bebas END AS date_birth
              , b.ph_nr
              , CASE WHEN a.pid <> 0 THEN b.sex ELSE a.sex_bebas END AS sex
              , CASE WHEN a.pid <> 0 THEN b.addr_str ELSE a.alamat_bebas END AS addr_str
			  , b.name_family
            FROM regpatient a, person b
            WHERE a.pid=b.pid {$addsql} AND DATE(reg_date) BETWEEN '{$start}' AND '{$end}'";

    $sql = "SELECT a.pid, a.name_real, a.date_birth, a.ph_nr, a.sex, a.addr_str 
						FROM person a
						WHERE a.pid IN (SELECT x.pid 
														FROM regpatient x 
														WHERE DATE(x.reg_date) <= '{$end}' $addsql
														GROUP BY x.pid
														HAVING COUNT(x.regpid) = 1)";
    
    if($is_excel == 't')
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			$rss= $base->db->Execute($sql);
   		$count_row= $rss->RecordCount();
			
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}
		
		$i = ($this->get_var('row') * $base->kcfg['maxnum']);
		if($rs->EOF) $tpl->assign('row', '<tr><td colspan=7 align=center>Tidak ada data</td></tr>');   
   else while(!$rs->EOF)
   {
    $date = explode(' ', $rs->fields['date_birth']);				
		$time_x = explode(':', $date[1]);
		$time = $time_x[0].':'.$time_x[1];
		$date_birth = $dp->dbtstamp2string($date[0]);
        
    $tpl->assignDynamic('row', array(
      'VNO' => ++$i,
      'VNAMA' => $rs->fields['name_real'],
	  'VNAMA_KELUARGA' => $rs->fields['name_family'],
      'VTGL_LAHIR'  => $date_birth,
      'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
      'VALAMAT' => $rs->fields['addr_str'],
      'VNO_TELP'  => $rs->fields['ph_nr'],
      'VJENIS_KELAMIN'  => $this->get_sex($rs->fields['sex']),
    ));
    $tpl->parseConcatDynamic('row');
    $rs->moveNext();
   }
    
    $tpl->assign(array(
      'tgl1' => $start,
      'tgl2' => $end,
      'JUDUL' => $base->getLang('Index Pasien Baru Per Hari'),
      'PERIODA'		=>	$base->getLang('Perioda'),
			'OUTPATIENT'	=>	$base->getLang('Rawat Jalan'),
			'INPATIENT'		=>	$base->getLang('Rawat Inap'),
      'Tutup'			=>	$base->getLang('Tutup'),
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
      'INOUT'   => $cb_inout,
      'Tampil'  => $base->getLang('Tampil'),
      'NO_RM'   => $base->getLang('No. RM'),
      'NAMA'    => $base->getLang('Nama Sendiri'),
      'NAMA KELUARGA'    => $base->getLang('Nama Keluarga'),
      'TGL_LAHIR' => $base->getLang('Tanggal Lahir'),
      'ALAMAT'  => $base->getLang('Alamat'),
      'NO_TELP' => $base->getLang('No. Telepon'),
      'JENIS_KELAMIN' => $base->getLang('Jenis Kelamin'),
      'Excel'   => $base->getLang('Excel'),
    ));
    
    $this->tpl = $tpl;
  }
  
  function sub_lap_cancel_resep($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl=$base->_get_tpl('lap_cancel_resep.html');
        $is_excel = $this->get_var('is_excel');
        $du = $this->get_var('du');
		if($is_excel=='yes') {
			$vnone = 'none';
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lap_cancel_resep.'.xls);
			$tpl=$base->_get_tpl('lap_cancel_resep_xls.html');
			
		}
        $tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $is_status = $this->get_var('is_status','');
        
        //add icep
        $addSQL = "";
        if($du=='d'){
            $chk1 = '';
            $chk2 = 'checked';
            $chk3 = '';
            $addSQL .= "AND a.du='d'";
        }else if ($du=='u'){
            $chk1 = '';
            $chk2 = '';
            $chk3 = 'checked';
            $addSQL .= "AND a.du='u'";
        }else if ($du=='all'){
            $chk1 = 'checked';
            $chk2 = '';
            $chk3 = '';
            $addSQL .= "";
        }else{
            $chk1 = 'checked';
            $chk2 = '';
            $chk3 = '';
            $addSQL .= "";
        }
        
        $statusSQL = "";
        if($is_status != ""){
            $statusSQL .= " AND a.asal_pasien = '".$is_status."' ";
        }else {
            $statusSQL .= "";   
        }
        //end icep
		$sql = "SELECT a.no_resep,a.create_id,a.nama_pasien,a.norm,a.asal_pasien,date(a.tanggal) as tanggal,a.kode_trans,a.status_pasien,a.kode_dr,a.du
                FROM transaksi_backup a  
                WHERE  date(a.tanggal) BETWEEN '".$tgl1."' AND '".$tgl2."' ".$statusSQL." ".$addSQL."";
        //echo "<pre>$sql</pre>";
        $rs = $base->dbquery($sql);
        if($rs->EOF) $tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
		else {  
  
            $i = 1;
            while(!$rs->EOF){
                $dokter = $rs->fields['kode_dr'];
                $user = $base->dbgetone("SELECT name_real FROM person WHERE pid =".$rs->fields['create_id']);
                
                //add icep 210613
                if(trim($rs->fields['du'])=='u'){
                    $vket = $base->getLang('Edit');
                }else if(trim($rs->fields['du'])=='d') {
                    $vket = $base->getLang('Delete');
                }else{
                    $vket = '';
                }   
                //end add icep
                
                $tpl->assignDynamic('row', array(
					'NO'			      =>  $i++,
					'MRN'			      =>  $this->get_medical_record_id($rs->fields['norm']),
                    'DOCTOR'              =>  $this->_get_doctor_name($base,$rs->fields['kode_dr']),
					'NAME'			      =>  $rs->fields['nama_pasien'],
                    'vresep'              =>  $rs->fields['no_resep'],
					'vtanggal_delete'	  =>  $rs->fields['tanggal'],	
					'vstatus_pasien'      =>  $rs->fields['status_pasien'],
                    'vasal_pasien'        =>  $rs->fields['asal_pasien'],
					'WARD'			      =>  $rs->fields['name_formal'],
					'DESC'			      =>  $rs->fields['cancel_reason'],
					'vuser_delete'	      =>  $user,
                    'vkode_trans'         =>  $rs->fields['kode_trans'],
                    'vket'                =>  $vket,//add icep 21-0613
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
            }
        }
        
        $sql ="SELECT 'Rawat Jalan' as val, 'Rawat Jalan' as id UNION
               SELECT 'Rawat Inap' as val, 'Rawat Inap' as id UNION
               SELECT 'OTC' as val, 'OTC' as id";
        $rs_cb =$base->dbquery($sql);
        $cbstatus = $rs_cb->getmenu2('is_status',$is_status,true,false,0,'class="textbox" id="is_status" ');
		$tpl->assign(array(
			
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'TIPE'			=>	$tipe,
            'tgl1'          =>  $tgl1,
            'tgl2'          =>  $tgl2,
            'RESEP'         =>  $base->getLang('Resep'),
            'Tanggal_delete'=>  $base->getLang('Tanggal Delete'),
            'status_pasien' =>  $base->getLang('Status Pasien'),
            'SID'			=>	MYSID,
            //add icep 210613
            'ket'           => $base->getLang('Keterangan'), 
            'chk_1'         =>  $chk1,
            'chk_2'         =>  $chk2,
            'chk_3'         =>  $chk3,
            'CBSTATUS'      => $cbstatus,
        ));
        
		$this->tpl=$tpl;
	}/*{{{*/

	function sub_report_pemakaian_peralatan($base){

        $start      	= $this->get_var('tgl1',date('d-m-Y'));		
        $end        	= $this->get_var('tgl2',date('d-m-Y'));	
        $eqid       	= $this->get_var('eqidtemp');	
        $norm	        = $this->get_var('norm');	
        $noreg	        = $this->get_var('noreg');	
        $nama_pasien	= $this->get_var('nama_pasien');	
        $jenis	        = $this->get_var('jenis');
        $statusbill	    = $this->get_var('statusbill');
        $is_excel	    = $this->get_var('is_excel');
        
        if($jenis=='t'){
            $chek1  = 'selected';
            $chek2  = '';
        }elseif($jenis=='f'){
            $chek1  = '';
            $chek2  = 'selected';
        }

        if($statusbill=='t'){
            $chek3  = 'selected';
            $chek4  = '';
            $statusbillsearch       = "IS NOT NULL";
        }elseif($statusbill=='f'){
            $chek3  = '';
            $chek4  = 'selected';
            $statusbillsearch       = "IS NULL";
        }	
        

		if ($is_excel == 1) 
		{
		  $tpl=$base->_get_tpl('laporan_pemakaian_peralatan_xls.html');
			
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pemakaian_peralatan'.$row.'.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
		  $tpl=$base->_get_tpl('laporan_pemakaian_peralatan.html');
        }
        $tpl->defineDynamicBlock('row');

        $sql = "SELECT longname, eqid as id FROM equipment ORDER BY shortname";
        $rs3 = $base->dbquery($sql);
        $count_rowx = $rs3->RecordCount();
    	$count_rowx = round(@intval($count_rowx) / 2);
        $equ = $rs3->getMenu2('eqidtemp',$eqid,true,false,0,'class=textbox');
        
        
        $addsql  = '';
        if($norm!='') $addsql         .= " AND b.pid='".$norm."'";
        if($noreg!='') $addsql        .= " AND b.no_reg='".$noreg."'";
        if($nama_pasien!='') $addsql  .= " AND upper(c.name_real) like upper('%".$nama_pasien."%') OR  upper(b.nama_bebas) like upper('%".$nama_pasien."%')  ";
        if($eqid!='') $addsql  .= " AND d.eqid='".$eqid."'";
        if($jenis!='') $addsql  .= " AND b.is_inpatient='".$jenis."'";
        if($statusbill!='') $addsql  .= " AND a.bpid ".$statusbillsearch."";
        
       $sql = "SELECT date(a.input_date) as tgl_input,b.no_reg,b.pid,e.shortname,e.longname,
                 (CASE WHEN c.name_real='' THEN b.nama_bebas ELSE c.name_real END) as namapasien,
                 a.numcount as jml,a.amount+a.potongan as harga,
                 (CASE WHEN a.bpid IS NULL THEN 'Not Billed' ELSE 'Billed' END) as status
                  FROM bill_patient_row a 
                    LEFT JOIN regpatient b ON (a.regpid=b.regpid) 
                    LEFT JOIN person c ON (b.pid = c.pid)
                    LEFT JOIN patient_alat d ON (a.bill_id=d.paid)
                    LEFT JOIN equipment e ON (d.eqid=e.eqid)
                    WHERE a.bphid=2
                    AND date(a.input_date) BETWEEN '$start' AND '$end'
                    $addsql
                    ORDER BY input_date,no_reg ASC";
                    
		if ($is_excel == 1) 
		{
			$rs = $base->dbQuery($sql);
		}else{

			$p = new TeraNavbar($base,'row');
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
	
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
		}

			$i = 1+($this->get_var('row')*$base->kcfg['maxnum']);
	if ($rs->EOF)
			$tpl->assign('row',"<tr align='center'><td colspan='9' bgcolor=\"#EEEEEE\"> Tidak Ada Data </td></tr>");

		  while(!$rs->EOF){
                $tpl->assignDynamic('row', array(
					'NO'			      => $i++,
                    'Vnoreg'   	          => $this->get_admit_key($rs->fields['no_reg']),
    				'VRM'   	          => $this->get_medical_record_id($rs->fields['pid']),
                    'VPASIEN'             => $rs->fields['namapasien'],
                    'VALAT'               => $rs->fields['longname'],
                    'VJML'               => intval($rs->fields['jml']),
                    'VSTATUS'               => $rs->fields['status'],
                    'VHARGA'               => $this->format_money($base,$rs->fields['harga']),
                    'VTGLINPUT'               => date('d M Y', strtotime($rs->fields['tgl_input'])),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
              
		  }


        $tpl->assign(array(
          'TGL1' => $start,
          'TGL2' => $end,
          'JUDUL' => $base->getLang('Laporan Pemakaian Peralatan'),
          'Excel'   => $base->getLang('Excel'),
          'EQID'    => $equ,
          'EQIDLINK'    => $eqid,
          'JENIS'    => $jenis,
          'STBILL'    => $statusbill,
          'NORM'    => $norm,
          'NOREG'    => $noreg,
          'NAMAPASIEN'    => $nama_pasien,
          'CHECK1'    => $chek1,
          'CHECK2'    => $chek2,
          'CHECK3'    => $chek3,
          'CHECK4'    => $chek4,
          'MYSID'   => MYSID
        ));
        
        $this->tpl = $tpl;
    }

	//report_bad_usage
	//iceo 221113
	function sub_report_bed_usage($base)/*{{{*/
    {
        $tipe = $this->get_var('tipe','reg');
        $inout = $this->get_var('inout');
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
		$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $norm	        = $this->get_var('norm');	
        $noreg	        = $this->get_var('noreg');	
        $nama_pasien	= $this->get_var('nama_pasien');	
        $jenis	        = $this->get_var('jenis');
        $hrid = $this->get_var('hrid');
        $hcid = $this->get_var('hcid');
        $hnsid = $this->get_var('hnsid');
        $is_excel	    = $this->get_var('xls');
        $dp = new dateparse;

		if ($is_excel == 't') 
		{
		    $tpl=$base->_get_tpl('report_bed_usage_xls.html');
			
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pemakaian_peralatan'.$row.'.xls');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
		  $tpl=$base->_get_tpl('report_bed_usage.html');
        }
        $tpl->defineDynamicBlock('row');
        
        $addsql  = '';
        if($tipe=='reg'){
            if($inout=='in'){
                $addsql .= " AND date(r.reg_date) between '".$start."' AND '".$end."' ";
                $ordersql = " ORDER BY r.reg_date,r.regpid ASC";
            }else if ($inout=='out'){
                $addsql .= " AND date(r.discharge_date) between '".$start."' AND '".$end."' ";
                $ordersql = " ORDER BY r.discharge_date,r.regpid ASC";
            }else{
                $addsql .= " AND ((date(r.reg_date) between '".$start."' AND '".$end."') OR (date(r.discharge_date) between '".$start."' AND '".$end."')) ";
                $ordersql = " ORDER BY r.reg_date,r.discharge_date,r.regpid ASC";
            }
        }else{
            if($inout=='in'){
                $addsql .= " AND date(a.start_date) between '".$start."' AND '".$end."' ";
                $ordersql = " ORDER BY a.start_date,r.regpid ASC";
            }else if ($inout=='out'){
                $addsql .= " AND date(a.exit_date) between '".$start."' AND '".$end."' ";
                $ordersql = " ORDER BY a.exit_date,r.regpid ASC";
            }else{
                $addsql .= " AND ((date(a.start_date) between '".$start."' AND '".$end."') OR (date(a.exit_date) between '".$start."' AND '".$end."')) ";
                $ordersql = " ORDER BY a.start_date,a.exit_date,r.regpid ASC";
            }
        }
        
        if($hcid!=''){
            if($hnsid!=''){
                $addsql .= " AND a.hbid IN (SELECT b.hbid FROM hotel_bed b, hotel_room c, hotel_class d WHERE b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=".$hcid." AND c.hnsid=".$hnsid.") ";
            }else{
                $addsql .= " AND a.hbid IN (SELECT b.hbid FROM hotel_bed b, hotel_room c, hotel_class d WHERE b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=".$hcid.") ";
            }
        }
        if($hcid !='' && $hrid!='')
            $addsql .= " AND a.hbid IN (SELECT b.hbid FROM hotel_bed b, hotel_room c, hotel_class d WHERE b.hrid=c.hrid AND c.hcid=d.hcid AND d.hcid=".$hcid." AND c.hrid=".$hrid.") ";
        
        $sql = "SELECT a.pbuid,r.pid,r.regpid,r.no_reg,p.title,p.name_real as nama_pasien,p.sex, p.addr_str1 as alamat, r.reg_date,get_name(r.create_id) as user_reg,
                	r.discharge_date,get_name(r.discharge_by) as user_disc,a.start_date,a.exit_date,a.hbid,a.hbid_to,get_name(a.create_id) as petugas,
                    to_char(r.reg_date, 'yyyy-mm-dd') as tgl_reg, to_char(r.reg_date, 'HH24:MI:SS') as jam_reg,
                    to_char(r.discharge_date, 'yyyy-mm-dd') as tgl_disch, to_char(r.discharge_date, 'HH24:MI:SS') as jam_disch,
                    to_char(a.start_date, 'yyyy-mm-dd') as tgl_start, to_char(a.start_date, 'HH24:MI:SS') as jam_start,
                    to_char(a.exit_date, 'yyyy-mm-dd') as tgl_exit, to_char(a.exit_date, 'HH24:MI:SS') as jam_exit,
                    (Select x.class_name  ||' '|| c.room_prefix ||' '|| b.bed_nr  FROM hotel_class x, hotel_bed b, hotel_room c WHERE b.hbid=r.current_bed_nr AND c.hrid=b.hrid AND x.hcid=c.hcid) as kelas_regis,
                    (Select x.class_name  ||' '|| c.room_prefix ||' '|| b.bed_nr FROM hotel_class x, hotel_bed b, hotel_room c WHERE b.hbid=a.hbid AND c.hrid=b.hrid AND x.hcid=c.hcid) as kelas_asal,
                	(Select x.class_name  ||' '|| c.room_prefix ||' '|| b.bed_nr FROM hotel_class x, hotel_bed b, hotel_room c WHERE b.hbid=a.hbid_to::integer AND c.hrid=b.hrid AND x.hcid=c.hcid) as kelas_tujuan
                
                FROM  patient_bed_usage a 
                	LEFT JOIN regpatient r ON a.regpid=r.regpid
                    LEFT JOIN person p ON r.pid = p.pid
                WHERE 1=1 
                    ".$addsql." 
                    ".$ordersql."
                ";
        //echo "<pre>".$sql."</pre>";    

        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=report_bed_usage";
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel == 't')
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

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        //phpinfo();
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
	    $no =  1;
        
        while(!$rs->EOF){
            $tpl->assignDynamic('row', array(
        		'VNO' => $no+$num,
                'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
                'VNOREG' => $this->get_admit_key($rs->fields['no_reg']),
                'VNAMA' => ($rs->fields['title']!='')? $rs->fields['nama_pasien'].', '.$rs->fields['title'] : $rs->fields['nama_pasien'],
                'VJK' => ($rs->fields['sex']=='m') ? 'L':'P',
                'VALMT' => $rs->fields['alamat'],
                'VTGL_REG' => $dp->dbtstamp2string($rs->fields['tgl_reg']).'<br/>'.$rs->fields['jam_reg'],
                'VKELAS_REG' => $rs->fields['kelas_regis'],
                'VUSER_REG' => $rs->fields['user_reg'],
                'VTGL_DISC' => $dp->dbtstamp2string($rs->fields['tgl_disch']).'<br/>'.$rs->fields['jam_disch'],
                'VUSER_DISC' => $rs->fields['user_disc'],
                'VTGL_START' => $dp->dbtstamp2string($rs->fields['tgl_start']).'<br/>'.$rs->fields['jam_start'],
                'VTGL_EXIT' => $dp->dbtstamp2string($rs->fields['tgl_exit']).'<br/>'.$rs->fields['jam_exit'],
                'VKELAS_ASAL' => $rs->fields['kelas_asal'],
                'VKELAS_TUJUAN' => $rs->fields['kelas_tujuan'],
                'VPETUGAS' => $rs->fields['petugas'],
                
                
                'VALAT'               => $rs->fields['longname'],
                'VJML'               => intval($rs->fields['jml']),
                'VSTATUS'               => $rs->fields['status'],
                'VHARGA'               => $this->format_money($base,$rs->fields['harga']),
                'VTGLINPUT'               => date('d M Y', strtotime($rs->fields['tgl_input'])),
        	));
        	
        	$tpl->parseConcatDynamic('row');
        	$rs->moveNext();
            $no++;  
        }
        
        
        $sqlcls = "SELECT class_name, hcid FROM hotel_class WHERE is_delete = 'f' AND hcid <> 0 ORDER BY hcid";
		$cbclass = $base->dbQuery($sqlcls);
        
        //utk nurse station
        $sqlhnsid = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
        $cbhnsid = $base->dbquery($sqlhnsid);
        
        $sql = "SELECT 'Pasien Masuk', 'in' UNION SELECT 'Pasien Keluar' , 'out'";
		$rsin = $base->dbQuery($sql);
        
        $tpl->assign(array(
            'Tipe' => $base->getlang('Tipe'),
            'tgl1' => $start,
            'tgl2' => $end,
            'masuk_keluar' => $rsin->getMenu2('inout', $inout, true, false),
            'CBCLASS' => $cbclass->getMenu2('hcid', $hcid, true, false,0,'id="hcid"'),
            'hrid' => ($ruangan)? $hrid : '',
            'CBHNSID' => $cbhnsid->getMenu2('hnsid', $hnsid, true, false,0,'id="hnsid"'),
            'CHK1' => ($tipe=='reg' || $tipe=='')? 'checked' : '',
            'CHK2' => ($tipe=='room')? 'checked' : '',
            
            'TITLE'=> $base->getlang('Laporan Penggunaan Kamar'),
            'PERIODA' => $base->getlang('Periode'),
            'CLASS' => $base->getlang('Class'),
            'ROOM' => $base->getlang('Room'),
            'Tampil' => $base->getlang('Tampil'),
            'No' => $base->getlang('No'),
            'NoRM' => $base->getlang('No RM'),
            'NoReg' => $base->getlang('No Reg'),
            'NamaPasien' => $base->getlang('Nama Pasien'),
            'JenisKelamin' => $base->getlang('Jenis Kelamin'),
            'Alamat' => $base->getlang('Alamat'),
            'Penjamin' => $base->getlang('Penjamin'),
            'Registrasi' => $base->getlang('Registrasi'),
            'Room_usage' => $base->getlang('Penggunaan Kamar'),
            'Tgl_reg' => $base->getlang('Tgl Registrasi'),
            'Tgl_discharge' => $base->getlang('Tgl Discharge'),
            'Kelas_reg' => $base->getlang('Kelas Registrasi'),
            'User_regis' => $base->getlang('User Registrasi'),
            'User_discharge' => $base->getlang('User Discharge'),
            'Start_date' => $base->getlang('Tgl Masuk Kamar'),
            'Exit_date' => $base->getlang('Tgl Keluar Kamar'),
            'Kelas_asal' => $base->getlang('Kelas Asal'),
            'Kelas_tujuan' => $base->getlang('Kelas Tujuan'),
            'Petugas' => $base->getlang('Petugas'),
            'SID'   => MYSID
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/
 function sub_rekap_rajalnama($base)/*{{{*/
    {
       $is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=rajalpernama_excel.xls');
		$tpl = $base->_get_tpl('rajalpernamaxls.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('rajalpernama.html');
	}
        $tahun	= $this->get_var('yy');	
    $now      = date("Y");
    $year   =  "<select name=yy style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('yy')){ $pilih="selected";}else{$pilih="";}
    $year    .= "<option value=$thn $pilih>$thn</option>";}
    $year    .= "</select>";

 
 //$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($tahun,date('Y')-3,date('Y')+3)."</select>\r\n";
 $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");        
 $nowbln      = date("m");
$bln = "<select name='bulan' id='bulan' style=' font-size:11px'>";
	for($y=1;$y<=12;$y++)
	{    
		if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
		$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
	}
	$bln .= "</select>";
     
    $tpl->defineDynamicBlock('row');
    $tpl->assign(array(
    'TAMPIL' => $base->getLang('Tampil'),
     'BULAN'   => $bln,
     'TAHUN'   => $year,
     ));
    $dt = new dateparse;
   
  	
 $bulan	= $this->get_var('bulan');		
  
   
    if($this->get_var('cmd')=="act")
    {

		
	  $sql =  "SELECT max (b.subname) as subname, max(pt.ptiid) as pttid, max(pt.tdkname) as tdkname, count(rd.ptid) as jumlah,max(p.pid) as pid,max(p.name_real) as name,max(p.addr_str1) as alamat
				FROM rehab_medik_tindakan_list rd 
				INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
				INNER JOIN poly_tdk_sub b ON  pt.ptsid=b.ptsid 
				INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
				INNER JOIN person p ON rg.pid = p.pid 
				WHERE rd.is_confirmed='t' 
				  AND date_part('year',rg.reg_date)='".$tahun."' AND date_part('month',rg.reg_date)='".$bulan."'
				  AND rg.is_inpatient='f' 
				  
				GROUP BY p.pid
				ORDER BY p.pid ";
        
     	$rss		= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();
		//echo "<pre>$sql</pre>";
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=act&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while(!$rs->EOF)
			{
				
				
				$tpl->assignDynamic('row',array(
				'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     =>  $no,
				'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'   => $rs->fields['name'],
				'VALM'		=>$rs->fields['alamat'],
		
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->MoveNext();
			} 	
            	    $sqlc = "SELECT count(x.name) as total
                                         FROM (".$sql.") x ";
                                         $rsx = $base->dbquery($sqlc);
    	}
	}
    else
    {
			$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
			 $tpl->assign('PREVNEXT',"");
    }
    
    
		
			
    
    
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekap_rajalnama&cmd=act&bulan='.$this->get_var('bulan').'&yy='.$this->get_var('yy').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'PASIEN  RAWAT JALAN'=>$base->getlang('Pasien Rawat Jalan'),
	'PERIODA'=>$base->getlang('PERIODE'),
	's/d'=>$base->getlang('sampai'),
	'Tampil'=>$base->getlang('Tampil'),
	'No'=>$base->getlang('No'),
	'No RM'=>$base->getlang('NO.RM'),
	'Nama Pasien'=>$base->getlang('nama pasien'),
	'Alamat'=>$base->getlang('Alamat'),
	'Penjamin'=>$base->getlang('Penjamin'),
	'Poli/Unit'=>$base->getlang('Poli/Unit'),
	'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
	'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
	'Dokter Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
	'Asal Rujukan'=>$base->getlang('Asal Rujukan'),
	'Dokter/Nama Perujuk'=>$base->getlang('Nama Dokter Yang Merujuk'),
	'Alamat Perujuk'=>$base->getlang('Alamat Perujuk'),
	'No_Telp.'=>$base->getlang('No_Telp.'),
	'Jumlah Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
   'Total' =>$rsx->fields['total'],
   //'Total' =>"0",
            
	));
    $this->tpl = $tpl;
    }/*}}}*/
    
    
     function sub_lap_rekap_ranap_pernama($base)/*{{{*/
    {
        
       $is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_rekap_ranap_pernama.xls');
		$tpl = $base->_get_tpl('lap_rekap_ranap_pernamaxls.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('lap_rekap_ranap_pernama.html');
	}
    $tahun	= $this->get_var('yy');	
    $now      = date("Y");
    $year   =  "<select name=yy style=' font-size:11px'>";
        for($thn=2009; $thn<=$now; $thn++){
        if($this->get_var('tahun') =='' AND $thn == $now){$pilih="selected";}elseif($thn==$this->get_var('tahun')){ $pilih="selected";}else{$pilih="";}
    $year    .= "<option value=$thn $pilih>$thn</option>";}
    $year    .= "</select>";

 
 //$tanggil = "<select name=\"yy\" id=\"yy\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($tahun,date('Y')-3,date('Y')+3)."</select>\r\n";
 $bulan = array("", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember");        
 $nowbln      = date("m");
$bln = "<select name='bulan' id='bulan' style=' font-size:11px'>";
	for($y=1;$y<=12;$y++)
	{    
		if($this->get_var('bulan') =='' AND $y == $nowbln){$pilih="selected";}elseif($y==$this->get_var('bulan')){ $pilih="selected";}else{$pilih="";}
		$bln    .="<option value=\"$y\" $pilih>$bulan[$y]</option>"."\n";
	}
	$bln .= "</select>";
     
    $tpl->defineDynamicBlock('row');
    $tpl->assign(array(
    'TAMPIL' => $base->getLang('Tampil'),
     'BULAN'   => $bln,
     'TAHUN'   => $year,
     ));
    $dt = new dateparse;
   
 	
 $bulan	= $this->get_var('bulan');		
  
   
    if($this->get_var('cmd')=="act")
    {

		
	/*  $sql = "SELECT  max(c.name_real) as name,max(c.addr_str1) as addr_str1
        FROM 	regpatient a,poly_tdk_sub b,person c
        WHERE	 a.pid=c.pid 
        --AND b.dept_type = '0'
        AND a.is_inpatient = 't' AND b.did='23' 
        AND date_part('year',a.reg_date)='".$tahun."' AND date_part('month',a.reg_date)='".$bulan."'
        group by a.pid";
        echo "<p>".$sql."</p>";
        */
      
       	$sql = "SELECT max (b.subname) as subname, max(pt.ptiid) as pttid, max(pt.tdkname) as tdkname, count(rd.ptid) as jumlah,max(p.pid) as pid,max(p.name_real) as name,max(p.addr_str1) as alamat
				FROM rehab_medik_tindakan_list rd 
				INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
				INNER JOIN poly_tdk_sub b ON  pt.ptsid=b.ptsid 
				INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
				INNER JOIN person p ON rg.pid = p.pid 
				WHERE rd.is_confirmed='t' 
				  AND date_part('year',rg.reg_date)='".$tahun."' AND date_part('month',rg.reg_date)='".$bulan."'
				  AND rg.is_inpatient='t' 
				  
				GROUP BY p.pid
				ORDER BY p.pid ";
               
                 
       
     	$rss		= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();
		//echo "<pre>$sql</pre>";
		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=act&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while(!$rs->EOF)
			{
				
				
				$tpl->assignDynamic('row',array(
				'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
				'VNO'     =>  $no,
				'VNORM'  =>  $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'   => $rs->fields['name'],
				'VALM'		=>$rs->fields['alamat'],
		
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->MoveNext();
			} 	
            	    $sqlc = "SELECT count(x.name) as total
                                         FROM (".$sql.") x ";
                                         $rsx = $base->dbquery($sqlc);
    	}
	}
    else
    {
			$tpl->assign('row' , '<tr align="center"><td colspan="14">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
			 $tpl->assign('PREVNEXT',"");
    }
    
    
		
			
    
    
$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekap_ranap_pernama&cmd=act&bulan='.$this->get_var('bulan').'&yy='.$this->get_var('yy').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'REKAPITULASI PASIEN RUJUKAN RAWAT JALAN'=>$base->getlang(' Pasien Rawat Inap'),
	'PERIODA'=>$base->getlang('PERIODE'),
	's/d'=>$base->getlang('sampai'),
	'Tampil'=>$base->getlang('Tampil'),
	'No'=>$base->getlang('No'),
	'No RM'=>$base->getlang('NO.RM'),
	'Nama Pasien'=>$base->getlang('nama pasien'),
	'Alamat'=>$base->getlang('Alamat'),
	'Penjamin'=>$base->getlang('Penjamin'),
	'Poli/Unit'=>$base->getlang('Poli/Unit'),
	'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
	'Tanggal Keluar'=>$base->getlang('Tanggal Keluar'),
	'Dokter Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),
	'Asal Rujukan'=>$base->getlang('Asal Rujukan'),
	'Dokter/Nama Perujuk'=>$base->getlang('Nama Dokter Yang Merujuk'),
	'Alamat Perujuk'=>$base->getlang('Alamat Perujuk'),
	'No_Telp.'=>$base->getlang('No_Telp.'),
	'Jumlah Tagihan/Kwitansi'=>$base->getlang('Jumlah Tagihan/Kwitansi'),
   'Total' =>$rsx->fields['total'],
   //'Total' =>"0",
            
	));
    $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_sensus_rawatinap_rekap($base)/*{{{*/
  {
    $xls = $this->get_var('xls', 'f');
        if($xls=='t') {
    		header('content-type: application/vnd.ms-excel');
    		header('Content-Disposition: attachment; filename=sensus_harian_pasien_rawat_inap_rekap_'.$this->get_var('m',date('m')).'_'.$this->get_var('y',date('Y')).'.xls');
    		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap_rekap_excel.html');
    	} else $tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap_rekap.html');         
        //$tpl = $base->_get_tpl('sensus_harian_pasien.html');
        $tpl->defineDynamicBlock('row');
        $tpl->assign('TAMPIL',  $base->getLang('Tampil'));
        $dt = new dateparse;
        $hcid=$this->get_var('hcid');
        if (!$hcid){
		$hci="";
		}else{
		$hci="AND a.hcid=$hcid";
		}
    	$d=$this->get_var('d',date('d'));
        $m=$this->get_var('m',date('m'));
        $y=$this->get_var('y',date('Y'));
        $hnsid = $this->get_var('hnsid');
    	/*
    	$dd=$this->get_var('dd',date('d'));
        $mm=$this->get_var('mm',date('m'));
        $yy=$this->get_var('yy',date('Y'));
    	*/
        if (!$m) $m=date("m");
        if (!$y) $y=date("Y");
        //echo $y.date('Y');
        $vjml2=$vjml3=$vjml4=$vjml5=$vjml6=$vjml7=$vjml8=$vjml9=$vjml10=$vjml11=$vjml12=$vjml13=0;
    
        $tgl_key1=date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
        //bulan&tahun
    	#$tgls .= "<select name=\"d\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,$y-3,$y)."</select>\r\n";
    	/*
    	$tgls .= " S/D <select name=\"dd\" class=\"buttons\">\r\n".dateparse::get_combo_option_date($dd)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"mm\" class=\"buttons\">\r\n".dateparse::get_combo_option_month_long($mm)."</select>&nbsp;-&nbsp;\r\n";
        $tgls .= "<select name=\"yy\" class=\"buttons\">\r\n".dateparse::get_combo_option_year($yy,$yy-3,$yy)."</select>\r\n";
    	*/
    if($m==1){ $tang="Januari".$y;}
	else if($m==2){$tang="Februari ".$y;}
	else if($m==3){$tang="Maret ".$y;}
	else if($m==4){$tang="April ".$y;}
	else if($m==5){$tang="Mei ".$y;}
	else if($m==6){$tang="Juni ".$y;}
	else if($m==7){$tang="Juli ".$y;}
	else if($m==8){$tang="Agustus ".$y;}
	else if($m==9){$tang="September ".$y;}
	else if($m==10){$tang="Oktober ".$y;}
	else if($m==11){$tang="Nopember ".$y;}
	else if($m==12){$tang="Desember ".$y;}
        $tpl->Assign('BLN',$tgls);
    
        //utk kelas
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND hcid NOT IN (0,8) ORDER BY class_name";
        $rs = $base->dbquery($sql);
        
        //utk nurse station
        $sqlhnsid = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
        $cbhnsid = $base->dbquery($sqlhnsid);
            
        $tpl->assign(array(
              'CLASS'  => $rs->getMenu2('hcid', $hcid, true, false, 0,'class="hcid"'),
              'CBHNSID'=> $cbhnsid->getMenu2('hnsid', $hnsid, true, false,0,'id="hnsid"'),  
        ));
        //if($_SESSION['userdata']->pid=='1') echo "tgl_key1=".$tgl_key1;
        if($hnsid!='')
            $addSqlTT = " AND d.hnsid='".$hnsid."' "; 
        
        $sql = "SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d 
                    WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND date(c.create_time)<=date('$tgl_key1') AND c.is_del='f' ".$addSqlTT.") AS jml_bed 
                FROM hotel_class a  WHERE a.is_temp_closed='f' $hci ";
        $rs_tt = $base->dbquery($sql);
        $jmltt=intval($rs_tt->fields['jml_bed']);
        $tpl->assign('JMLTT',$jmltt);
    
    
        $lastday = date('t',mktime (0,0,0,$m,1,$y));
        for($i=1;$i<=$lastday;$i++)
        {
            $now=date('Y-m-d H:i:s');
            $day= date('Y-m-d H:i:s',mktime (0,0,0,$m,$i,$y));
            $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$i+1,$y));
            $tg=$i." ".$tang;
            if($day > $now)
            {
                $tpl->assignDynamic('row',array(
                    'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                    'VNO'     =>  $tg,
                    'VPAWAL'  => '-',
                    'VPMSK'   => '-',
                    'VPPND'   =>  '-',
                    'VPJML'   =>  '-',
                    'VKHDP'   =>  '-',
                    'VKPND'   =>  '-',
                    'VKMATI1' =>  '-',
                    'VKMATI2' =>  '-',
                    'VKMATI3' =>  '-',
                    'VKJML'   =>  '-',
                    'VLMRWT'  =>  '-',
                    'VAKHIR'  =>  '-',
                    'VKRJK'   =>  '-',
                    'VMKHSAMA'=>  '-',
					'VPKELUAR' =>  '-',
                    ));
            }else{
			
		$jmla=$base->dbgetone("SELECT count(b.regpid) FROM v_pbu_class b
          WHERE  date(b.start_date) < '".$day."' AND date(b.exit_date) >= '".$day."'");

   $jmlb=$base->dbgetone("SELECT count(a.regpid) FROM v_reg_bed_class a
	  WHERE  date(a.reg_date) < '".$day."' AND a.is_discharged='f' AND 
	  a.regpid NOT IN 
	    (SELECT b.regpid FROM v_pbu_class b WHERE date(b.start_date) < '".$day."' AND date(b.exit_date) >='".$day."')");

$jmly=$jmla+$jmlb;
                $p_awal = ($hcid!='')? $this->_patient_sebelum($base,$hcid,$day) : $this->_patient_sebelumd2($base,$day);
                $p_akhir= ($hnsid!='')? $this->_patient_sebelum($base,$hcid,$nextday) : $this->_patient_sebelumd2($base,$nextday);
                $p_msk  = ($hcid!='')? $this->_patient_masuk($base,$hcid,$day,$day): $this->_patient_masukd2($base,$day,$day);
                $p_krl  = ($hcid!='')? $this->_patient_keluar($base,$hcid,$day,$day) : $this->_patient_keluard2($base,$day,$day);
                /*$p_lama_rwt = ($hnsid!='')? $this->_patient_lamarawat_hnsid($base,$hcid,$day,$day,$hnsid) : $this->_patient_lamarawat($base,$hcid,$day,$day);
                
                //pasien masuk dan keluar registrasi di hari yang sama
                $sql_hnsid = ($hnsid!='')? " AND a.hnsid = '".$hnsid."' " : " ";
                $p_harisama = "
                    SELECT sum(harisama)+0 AS jml_harisama
                    FROM(
                        SELECT
                        (CASE WHEN (date(discharge_date) - date(reg_date) ) = 0 THEN 1 ELSE 0  END)
                         as harisama
                        FROM v_reg_bed_class_hnsid a
                        WHERE a.hcid = '".$hcid."' ".$sql_hnsid."
                        	AND date (a.reg_date) >= '".$day."' AND date(a.discharge_date) <= '".$day."'       
                        ) AS a";


                $jml_p_harisama = $base->dbGetOne($p_harisama)+0;
				*/
                $keluar= $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'];
				$masuk= $p_msk['pin']+$p_msk['msk'];
                //echo round($p_msk['msk']);
                $tpl->assignDynamic('row',array(
                    'VBG'     =>(($i%2)==0)?'#FFFFFF':'#F5F5F5',
                    'VNO'     =>   $tg,
                    'VPAWAL'  =>  $p_awal,
                    'VPMSK'   =>  $p_msk['msk'],
                    'VPPND'   =>  $p_msk['pin'],
                    'VPJML'   =>  $p_msk['pin']+$p_msk['msk'],
	'VPKELUAR' =>  $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'],
                    'VKHDP'   =>  $p_krl['hdp'],
                    'VKRJK'   =>  $p_krl['rujuk'],
                    'VKMATI1' =>  $p_krl['mtk2']+$p_krl['mtl2'],
                    'VKMATI2' =>  $p_krl['mtk2'],
                    'VKMATI3' =>  $p_krl['mtl2'],
                    'VKJML'   =>  $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'],
                    'VKPND'   =>  $p_krl['dpin'],
                    'VLMRWT'  =>  $p_lama_rwt,
                    'VAKHIR'  =>  $p_akhir,
                    'VMKHSAMA'=>  $jml_p_harisama,
                ));
                
                //utk jumlah keseluruhan
                $VTPAWAL += $p_awal;
                $VTPMSK  += $p_msk['pin']+$p_msk['msk'];
				$VTPKELUAR +=$keluar;
                $VTPPND  += $p_msk['pin'];
                $VTPJML  += $p_msk['pin']+$p_msk['msk']+$p_awal;
                $VTKHDP  += $p_krl['hdp'];
                $VTKRJK  += $p_krl['rujuk'];
                $VTKMATI1+= $p_krl['mtk2']+$p_krl['mtl2'];
                $VTKMATI2+= $p_krl['mtk2'];
                $VTKMATI3+= $p_krl['mtl2'];
                $VTKJML  += $p_krl['hdp']+$p_krl['rujuk']+$p_krl['mtk2']+$p_krl['mtl2'];
                $VTLMRWT += $p_lama_rwt;
                $VTAKHIR += $p_akhir;
                $VTKPND  += $p_krl['dpin'];
                $VTMKHSAMA += $jml_p_harisama;
                
                //echo "<br/>vjml3=".$vjml13." awal=".$p_msk['msk'];
            }
            $tpl->parseConcatDynamic('row');
            
        }
        //--------assign jumlah keseluruhan---------
        $tpl->assign(array(
              'VTPAWAL'     =>  $VTPAWAL,
              'VTPMSK'      =>  $VTPMSK,
              'VTPPND'      =>  $VTPPND,
              'VTPJML'      =>  $VTPJML,
              'VTKHDP'      =>  $VTKHDP,
              'VTKPND'      =>  $VTKPND,
              'VTKMATI1'    =>  $VTKMATI1,
              'VTKMATI2'    =>  $VTKMATI2,
              'VTKMATI3'    =>  $VTKMATI3,
              'VTKJML'      =>  $VTKJML,
              'VTLMRWT'     =>  $VTLMRWT,
              'VTAKHIR'     =>  $VTAKHIR,
              'VTKRJK'      =>  $VTKRJK,
              'VTMKHSAMA'   =>  $VTMKHSAMA,
			  'VTPKELUAR'	=> $VTPKELUAR,
        ));
    
       /* $nama_kelas = $base->dbGetOne('Select class_name from hotel_class where hcid='.$hcid.'');*/
    	$tpl->assign(array(
    		'SENSUS_HARIAN_PASIEN_RAWAT_INAP_PER_BULAN'=>$base->getlang('Sensus Harian Pasien Rawat Inap Per Bulan'),
    		'BULAN'=>$base->getlang('BULAN'),
    		'INST'=>$base->getlang('INST'),
    		'Tampil'=>$base->getlang('Tampil'),
    		'JUMLAH_TEMPAT_TIDUR'=>$base->getlang('JUMLAH TEMPAT TIDUR'),
    		'TGL'=>$base->getlang('TGL'),
    		'PASIEN'=>$base->getlang('PASIEN'),
    		'AWAL'=>$base->getlang('AWAL'),
    		'MASUK'=>$base->getlang('MASUK'),
    		'PINDAHAN'=>$base->getlang('PINDAHAN'),
    		'JML'=>$base->getlang('JuMLah'),
    		'PASIEN_KELUAR'=>$base->getlang('PASIEN KELUAR'),
    		'KLR_HIDUP'=>$base->getlang('Keluar HIDUP'),
    		'DIPINDAHKAN'=>$base->getlang('DIPINDAHKAN'),
    		'MENINGGAL'=>$base->getlang('MENINGGAL'),
    		'AKHIR'=>$base->getlang('AKHIR'),
    		'JAM'	=> $base->getLang('JAM '),
            'PERIODA' => "PERIODA : ".$m."-".$y." (".$nama_kelas.")",
            'RUJUK' => $base->getlang('Rujukan'),
            'LAMARAWAT' => $base->getlang('Lama Rawat'),
            'MASUKLUAR' => $base->getlang('Masuk Keluar Reg.'),
            'HARISAMA' => $base->getlang('Hari yang sama'),
		));
        $this->tpl = $tpl;
  }/*}}}*/
  
  	/*erfin*/
	function sub_report_data_appointment_pasien($base)/*{{{*/
    {
        // $tpl = $base->_get_tpl('report_data_appointment_pasien.html');
        #$base->db->debug=true;
        $dp = new dateparse;
        $start = $this->get_var('tgl1',date("d-m-Y"));
        $end = $this->get_var('tgl2',date("d-m-Y"));
        $printable = $this->get_var('printable');
        // $tpl->defineDynamicBlock('row');

        if($printable != '')
        {
            $tpl = $base->_get_tpl('print_report_data_appointment_pasien.html');
        }
        else
        {
            $tpl= $base->_get_tpl('report_data_appointment_pasien.html');
        }         
        if ($this->get_var('xls') == 't')
                    {
                      $tpl->defineDynamicBlock(array('row','xlshide'));
                      $tpl->Assign('xlshide','');
                      header('content-type: application/vnd.ms-excel');
                      header('Content-Disposition: attachment; filename=report_data_appointment_pasien.xls');

                      $filename   = $base->kcfg['basedir']."/images/style.css";
                      $fd     = fopen ($filename, "r");
                      $css    = fread ($fd, filesize ($filename));
                      fclose ($fd);
                      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
                      $fd     = fopen ($filename, "r");
                      $css    .= fread ($fd, filesize ($filename));
                      fclose ($fd);
                      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
                      $fd     = fopen ($filename, "r");
                      $css    .= fread ($fd, filesize ($filename));
                      fclose ($fd);
                      $newtpl = $base->_get_tpl('one_var.html');
                      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
                      $newtpl->parseConcat();
                    }
                    else
                    {
                      $tpl->defineDynamicBlock(array('row'));
                    }

                $url = "?mod=report_data_appointment_pasien&printable=yes&tgl1=".$tgl1."&tgl2=".$tgl2;
                if(!empty($this->P))
                {
                    foreach($this->P as $k => $v)
                    {
                        if($k=='mod' || $k=='Submit' ) continue;
                        $url .= "&".$k."=".$v;
                    }
                }        
        $tpl->assign(array(
            'TITLE'             =>$base->getLang('LAPORAN DATA APPOINTMENT PASIEN'),
            'TANGGAL'           =>$base->getLang('Tanggal'),
            'BRANCH'            =>$base->getLang('Cabang'),
            'Tampil'            =>$base->getLang('Tampil'),
            'Tutup'             =>$base->getLang('Tutup'),
            'BULAN'             =>$base->getLang('Bulan'),
            'tgl1'              =>$start,
            'tgl2'              =>$end,
            'vtgl1'             =>date('d-M-Y',strtotime($start)),
            'vtgl2'             =>date('d-M-Y',strtotime($end)),
            'SID'               =>MYSID,
            'Tgl'               =>$base->getLang('Hari,Tanggal'),
            'Appt'              =>$base->getLang('Appointment'),
            'Cancel'            =>$base->getLang('Cancel'),
            'TA'                =>$base->getLang('Tanpa Appointment'),
            'AH'                =>$base->getLang('Appointment H'),
            'Total_Akhir'       =>$base->getLang('Total Hadir'),
            'Jam_terakhir'      =>$base->getLang('Jam Terakhir'),
            'ket'               =>$base->getLang('Keterangan'),
            'PRINT_URL'         =>$url,
            ));


        $sql = "SELECT tgl, sum(perjanjianx) as pj,sum(ta) as ta,
							(SELECT COUNT(*) FROM perjanjian_for_backup WHERE date(create_time)=date(x.tgl)) as cancel,
							--sum(pj_cancel) as cancel,
							sum(ah) as ah,
                            sum(perjanjianx)+sum(ta)+sum(ah) as total_hadir,
                            (SELECT max(tgl_janji) from regpatient where date(x.tgl) = date(reg_date)) as tgl_janji_akhir
                FROM
                (
                    SELECT date(a.reg_date)as tgl,
                    CASE WHEN a.is_perjanjian = 'true' AND a.reg_date > a.tgl_janji THEN count(a.is_perjanjian) ELSE 0 END AS perjanjianx,
                    CASE WHEN a.is_perjanjian = 'false' THEN count(a.is_perjanjian) ELSE 0 END AS ta,
                    CASE WHEN b.cancel_reason is not null THEN count(b.rcid) ELSE 0 END as pj_cancel,
                    CASE WHEN a.reg_date = a.tgl_janji THEN count(a.is_perjanjian) ELSE 0 END as ah
                    FROM regpatient a
                    LEFT JOIN regcancel b ON (a.pid = b.pid)
                    WHERE a.pid <> 0 
                    GROUP BY a.reg_date,a.is_perjanjian,b.doctor_id,b.pid, b.rcid, b.cancel_reason,a.tgl_janji 
                    ORDER by a.reg_date
                )x WHERE tgl BETWEEN '".$start."' AND '".$end."' GROUP BY x.tgl ORDER BY x.tgl DESC";
        $rs= $base->db->Execute($sql);

        if ($rs->EOF){
            //$tpl->assign('row3',"<tr align='center'><td colspan='15' bgcolor=\"#EEEEEE\">".$base->getLAng('Tidak ada data')."</td></tr>");
            $tpl->assign(array(
                'display1' =>$base->getLang(''),
                'display2' =>$base->getLang('display:none;')
                ));

        }else{
            $tpl->assign(array(
                'display1' =>$base->getLang('display:none;'),
                'display2' =>$base->getLang('')
                ));
            while(!$rs->EOF)
            {
				if($rs->fields['cancel']>0) $cancel = '<a href="#" onclick="NewWindow(\'?mod=report_noheader&cmd=detail_cancel_appoinment&tgl='.$rs->fields['tgl'].'\',\'detail\',\'1050\',\'650\',\'yes\');">'.$rs->fields['cancel'].'</a>'; 
				else $cancel = $rs->fields['cancel']; 
                $tpl->assignDynamic('row', array(
                    'vtgl1'          => date("l",strtotime($rs->fields['tgl'])),
                    'vtgl2'          => date("d-m-Y",strtotime($rs->fields['tgl'])),
                    'vappt'         => $rs->fields['pj'],
                    'vcancel'       => $cancel,//$rs->fields['cancel'],
                    'vta'           => $rs->fields['ta'],
                    'vah'           => $rs->fields['ah'],
                    'vtot'          => $rs->fields['total_hadir'],
                    'vjam'          => date("H:i , d-m-Y ",strtotime($rs->fields['tgl_janji_akhir'])),
                    // 'vket'          => $rs->fields[''],
                    'SID'           =>MYSID,
                   ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }
        }

        $this->tpl = $tpl;
    }/*{{{*/
  
  /*erfin*/
  function sub_detail_cancel_appoinment($base){/*}}}*/
  	#$base->db->debug=true;
  	$xls = $this->get_var('xls', 'f');
	
	if($xls=='t') {
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=sensus_harian_pasien_rawat_inap_rekap_'.$this->get_var('m',date('m')).'_'.$this->get_var('y',date('Y')).'.xls');
		$tpl = $base->_get_tpl('sensus_harian_pasien_rawat_inap_rekap_excel.html');
	} else $tpl = $base->_get_tpl('detail_pembatalan_appoinment.html');
	
	$tpl->defineDynamicBlock('row');
	
	$tgl = $this->get_var('tgl');
	
	$tpl->assign(array(
		'title'		=> $base->getlang('DETAIL CANCEL APPOINTMENT'),
		'no'		=> $base->getlang('NO'),
		'tgl'		=> date("l, d M Y",strtotime($tgl)),
		//table
		'pasien'	=> $base->getlang('NAMA'),
		'rm'		=> 'NO.RM',
		'usia'		=> $base->getlang('USIA'),
		'alamat'	=> $base->getlang('ALAMAT'),
		'tgl_janji'	=> $base->getlang('TANGGAL JANJI'),
		'sex'		=> $base->getlang('KELAMIN'),
		'user'		=> $base->getlang('USER'),
		//'tgl_delete'=> $base->getlang('TANGGAL CANCEL'),
		'Tutup'		=> $base->getlang('Tutup'),
	));
	
	$no = 1;
	$sql = "	SELECT a.nama, a.alamat, date_part('year',age((a.date_birth))) as usia, 
				CASE WHEN a.sex = 'f' THEN 'Wanita' ELSE 'Pria' END AS sex, 
				b.name_real AS user, --date(a.delete_time) AS tgl_delete,
				c.pid, date(a.tgl_janji) AS tgl_janji
				FROM perjanjian_for_backup a 
				LEFT JOIN person b ON (b.pid=a.delete_id)
				LEFT JOIN person c ON (c.pid=a.pid)
				WHERE date(a.create_time) = date('$tgl')
				ORDER BY tgl_janji,nama
			";
	//echo '<pre>'.$sql.'</pre>';
	$rs = $base->dbquery($sql);
	
	$no=1;	
	while(!$rs->EOF)
	{
		$tpl->assignDynamic('row',array(
			'vno'			=> $no,
			'vpasien'		=> $rs->fields['nama'],
			'vusia'			=> ($rs->fields['usia'] != 0) ? $rs->fields['usia'].' Thn':'<p style="text-align:center;">-</p>',
			'valamat'		=> ($rs->fields['alamat'] != '') ? $rs->fields['alamat']:'-',
			'vtgl_janji'	=> date('d-m-Y',strtotime($rs->fields['tgl_janji'])),
			'vrm'  			=> $this->get_medical_record_id($rs->fields['pid']),
			'vsex'			=> ($rs->fields['sex'] != '') ? $rs->fields['sex']:'-',
			'vuser'			=> $rs->fields['user'],
			//'vtgl_delete'	=> date('d-m-Y',strtotime($rs->fields['tgl_delete'])),
		));
						  
		$tpl->parseConcatDynamic('row');
		
		$rs->MoveNext();
		$no+=1;
	}

	$this->tpl = $tpl;
  }/*}}}*/

}

?>
