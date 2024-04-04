<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
class webservice extends Modules
{

    var $mpi_server = "http://api.asterix.co.id/SepRest";

	function webservice(&$base,$submenu="") {
		if (!defined("BASE_LOADED")) die("webservice: base class not loaded");

		//run parent's constructor
		$this->modules();

		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		#else htmldie("patient: no submenu '$submenu' function");
		return $this;
	}

  function sub_controller($base) {
    $submenu = $this->get_var('cmd');
    if(method_exists($this,"sub_$submenu") && $submenu!='controller')
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }else{
    
    return $this->sub_main($base);
     //return $this->sub_panggil($base);      
    }
  }/*}}}*/



	function sub_main($base) {
    $tpl = $base->_get_tpl('module_flow.html');
  
		$this->info_rs($base,$tpl);    

    $tpl->assign('IMG','Bpjs Kesehatan');
    
    $vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
    $vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
    $vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
    $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
    $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

    $tpl->assign(array(
      'RS NAME' => $vcompanyname,
      'RS ADDRESS' => $vcompanyaddress,
      'RS PHONE' => $vcompanyphone,
      'RS CITY' => $vcompanycity,
      'RS PROVINSI' => $vcompanyprovinsi,
      'Modul' => $base->getLang('Modul'),
    ));
    $this->tpl =& $tpl;
	}

  function sub_bpjs_menu($base) {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
        // $base->getLang('Pencarian Peserta')      => array('icd_pasien.png','?mod=verifikasi_bpjs_new&cmd=cari_kepesertaan&' . MYSID),
        $base->getLang('SEP')    => array(
            'ekspedisi_rm.png', array( 
                //$base->getLang('Ekspedisi Masuk')     => '?mod=expedisi&cmd=patient_list_file_inside&' . MYSID,
                $base->getLang('Pengajuan SEP') => '?mod=verifikasi_bpjs_new&cmd=pengajuan_sep&' . MYSID,
                $base->getLang('Approval SEP') => '?mod=verifikasi_bpjs_new&cmd=approval_sep&' . MYSID,
                $base->getLang('Lembar Pengajuan Klaim') =>'?mod=verifikasi_bpjs_new&cmd=lembar_pengajuan_klaim&' . MYSID,
                $base->getLang('Rujukan') =>'?mod=verifikasi_bpjs_new&cmd=rujukan&' . MYSID,
                // $base->getLang('Data Lembar Pengajuan Klaim (vclaim)') =>'?mod=verifikasi_bpjs_new&cmd=data_lembar_pengajuan_klaim&' . MYSID,
                $base->getLang('Detail SEP Peserta') => '?mod=verifikasi_bpjs_new&cmd=cari_detail_sep&' . MYSID,
                $base->getLang('Monitoring Verifikasi Claim') => '?mod=verifikasi_bpjs_new&cmd=monitoring_verifikasi_claim&' . MYSID,
                $base->getLang('Data Kunjungan Peserta') => '?mod=verifikasi_bpjs_new&cmd=kunjungan_peserta&' . MYSID,
                $base->getLang('Data Riwayat Pelayanan Peserta') => '?mod=verifikasi_bpjs_new&cmd=riwayat_pelayanan&' . MYSID,
                $base->getLang('Laporan SEP') => '?mod=verifikasi_bpjs_new&cmd=laporan_sep&' . MYSID,
                $base->getLang('Laporan Kunjungan Peserta') => '?mod=pasien_bpjs&cmd=laporan_kunjungan_peserta&' . MYSID,
                //$base->getLang('Integrasi SEP dengan Inacbg 4.1') => '?mod=verifikasi_bpjs_new&cmd=integrasi_inacbg&' . MYSID,
            )
        ),
        // $base->getLang('Bridging Aplicares')    => array('management_kamar.png', array( 
        //     $base->getLang('Mapping Class') => '?mod=verifikasi_bpjs_new&cmd=mapping_class&' . MYSID,
        //     $base->getLang('Mapping Room') => '?mod=verifikasi_bpjs_new&cmd=mapping_room&' . MYSID,
        //     $base->getLang('Insert Class (Room)') => '?mod=verifikasi_bpjs_new&cmd=insert_class&' . MYSID,
        //     $base->getLang('Update Class (Room)') => '?mod=verifikasi_bpjs_new&cmd=update_class&' . MYSID,
        //     $base->getLang('Metode Agent') => '?mod=verifikasi_bpjs_new&cmd=metode_agent&' . MYSID,
        // )),

      $base->getLang('Bridging E-Klaim')    => array('akses_aplikasi.png', array( 
          $base->getLang('Payment Plan Name Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_setup_payor&' . MYSID,
          $base->getLang('Coder Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_coder_setup&' . MYSID,
          $base->getLang('Jenis Tarif Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_jenis_tarif&' . MYSID,
          $base->getLang('COB  Setup') => '?mod=verifikasi_bpjs_new&cmd=cob_setup&' . MYSID,
          $base->getLang('Update Data Pasien') => '?mod=verifikasi_bpjs_new&cmd=eclaim_update_data_pasien&' . MYSID,
          $base->getLang('Coding / Grouping') => '?mod=verifikasi_bpjs_new&cmd=eclaim_list_patient&' . MYSID,
      )),
      
      
      $base->getLang('Konfigurasi')    => array('setup.png', array( 
          $base->getLang('Control Panel') => '?mod=verifikasi_bpjs_new&cmd=control_panel&' . MYSID,
      )),
    );

    $mod = $this->get_var('mod');    
    $this->set_topmenu($menus,$tpl);  
    $this->tpl =& $tpl;
  }
  

		// start new bpjs
    //vclaim 1.0
    function sub_cari_detail_sep($base){
      $tpl        = $base->_get_tpl("bpjs/detail_sep.html");
      $cari       = trim($this->get_var('cari'));
      $disp       = ($cari!='')?'':'none';
      $nosepfound = '';
			
      if ($cari !=''){
				$uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
				$timestmp       = time();
				$str            = $uid."&".$timestmp;
				$method         = $this->get_var('method');
				$cari           = trim($this->get_var('cari'));
				$uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
				$completeurl    = "$uri"."SEP/".$cari;
				$response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
				
				if(!$response){
					die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
				}
				
        $detail_sep     = json_decode($response, true);
        $codestatus     = $detail_sep['metaData']['code'];
        $message        = $detail_sep['metaData']['message'];
				
				//DATA SEP -> PESERTA
        $noKartu        = $detail_sep['response']['peserta']['noKartu'];
        $namaPeserta    = $detail_sep['response']['peserta']['nama'];
        $nmJenisPeserta = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
        $nik            = $detail_sep['response']['peserta']['nik'];
        $sex            = $detail_sep['response']['peserta']['kelamin'];
        $tglcetak       = $detail_sep['response']['peserta']['tglCetakKartu'];
        $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$detail_sep['response']['peserta']['tglLahir'])));
        $kdProvider     = $detail_sep['response']['peserta']['provUmum']['kdProvider'];
        $nmProvider     = $detail_sep['response']['peserta']['provUmum']['nmProvider'];
        $umur_sekarang	= $detail_sep['response']['peserta']['umur']['umurSekarang'];
        $statuspeserta 	= $detail_sep['response']['peserta']['statusPeserta']['keterangan'];
        $tglTAT					= $detail_sep['response']['peserta']['tglTAT'];
        $tglTMT					= $detail_sep['response']['peserta']['tglTMT'];
        $dinsos					= $detail_sep['response']['peserta']['dinsos'];
        $iuran					= $detail_sep['response']['peserta']['informasi']['iuran'];
        $noSKTM					= $detail_sep['response']['peserta']['informasi']['noSKTM'];
        $prolanisPRB		= $detail_sep['response']['peserta']['informasi']['prolanisPRB'];
        $pisa						= $detail_sep['response']['peserta']['pisa'];
        $asuransi				= $detail_sep['response']['peserta']['asuransi'];
        $noMr						= $detail_sep['response']['peserta']['noMr'];
        $hakKelas				= $detail_sep['response']['peserta']['hakKelas'];
        $jnsPeserta			= $detail_sep['response']['peserta']['jnsPeserta'];
				
        if ($pisa=='1')
					$pisa_desc  = "PESERTA";
        if ($pisa=='2')
					$pisa_desc  = "SUAMI";
        if ($pisa=='3')
					$pisa_desc  = "ISTRI";
        if ($pisa=='4')
					$pisa_desc  = "ANAK";
        if ($pisa=='5')
					$pisa_desc  = "TAMBAHAN";
				if ($pisa=='A')
					$pisa_desc  = "ANAK";
				if ($pisa=='A1')
					$pisa_desc  = "ANAK PERTAMA";
				if ($pisa=='A2')
					$pisa_desc  = "ANAK KEDUA";
				if ($pisa=='A3')
					$pisa_desc  = "ANAK KETIGA";
				if ($pisa=='A4')
					$pisa_desc  = "ANAK KEEMPAT";
				if ($pisa=='A5')
					$pisa_desc  = "ANAK KELIMA";
				if ($pisa=='I')
					$pisa_desc  = "ISTRI";
				if ($pisa=='P')
					$pisa_desc  = "PESERTA";
				if ($pisa=='S')
					$pisa_desc  = "SUAMI";
				if ($pisa=='T')
					$pisa_desc  = "TAMBAHAN";
				if ($pisa=='T1')
					$pisa_desc  = "TANGGUNGAN PERTAMA";
				if ($pisa=='T2')
					$pisa_desc  = "TANGGUNGAN KEDUA";
				if ($pisa=='T3')
					$pisa_desc  = "TANGGUNGAN KETIGA";
				if ($pisa=='T4')
					$pisa_desc  = "TANGGUNGAN KEEMPAT";
				if ($pisa=='T5')
					$pisa_desc  = "TANGGUNGAN KELIMA";

				// DATA SEP
        $noSEP					= $detail_sep['response']['noSep'];
        $tglSep					= $detail_sep['response']['tglSep'];
        $jnsPelayanan		= $detail_sep['response']['jnsPelayanan'];
        $kdDiag					= $detail_sep['response']['diagAwal']['kdDiag'];
        $nmDiag					= $detail_sep['response']['diagAwal']['nmDiag'];
        $diagnosa				= $detail_sep['response']['diagnosa'];
        $kelasrawat			= $detail_sep['response']['kelasRawat'];
        $penjamin				= $detail_sep['response']['penjamin'];
        $poliEksekutif	= $detail_sep['response']['poliEksekutif'];
        $lakalantas			= $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
        $poliTujuan			= $detail_sep['response']['poliTujuan']['kdPoli'].' '.$detail_sep['response']['poliTujuan']['nmPoli'];
        $poli						= $detail_sep['response']['poli'];
        $noRujukan			= $detail_sep['response']['noRujukan'];
        $kdperujuk			= $detail_sep['response']['provRujukan']['kdProvider'];
        $nmperujuk			= $detail_sep['response']['provRujukan']['nmProvider'];
        $tglpulang			= $detail_sep['response']['tglPulang'];
        $tglRujukan			= $detail_sep['response']['tglRujukan'];
        $tagihan				= $detail_sep['response']['byTagihan'];
        $catatan				= $detail_sep['response']['catatan'];
        $statSep				= $detail_sep['response']['statSep']['kdStatSep'].' '.$detail_sep['response']['statSep']['ketStatSep'].' '.$detail_sep['response']['statSep']['nmStatSep'];
        $statusCOB			= $detail_sep['response']['statusCOB']['kodeCOB'].' '.$detail_sep['response']['statusCOB']['namaCOB'];
				
				/* 
        echo '<pre>';
        print_r($detail_sep);
        echo '</pre>';
				 */

        if ($codestatus !='200'){
					$disp       = "none";
					$nosepfound = $codestatus.' '.$message;
        }
      }

			// START CARI REG RS
      $cek_reg        =  $base->dbGetOne("select count(*) from regpatient where upper(no_sep) like upper('%".$noSEP."%')");
      $status_mapping = "<H1 style=color:red>NO SEP BELUM DI REGISTRASIKAN DI RUMAH SAKIT</H1>";
      $dispr           = 'none';
			if ($cek_reg > 0) {
				if ($noSEP!=''){
					// $base->db->debug =true;
					$rscari						= $base->dbQuery("SELECT * FROM regpatient a 
																									LEFT JOIN person b ON (a.pid=b.pid) 
																									INNER JOIN department c ON (a.current_dept_nr=c.did) WHERE upper(no_sep) like upper('%".$noSEP."%')");
					$pasien						= $rscari->fields['name_real'];
					$noreg						= $rscari->fields['no_reg'];
					$noreg						= $rscari->fields['no_reg'];
					$pid							= $rscari->fields['pid'];
					$reg_date					= $rscari->fields['reg_date'];
					$discharge_date		= ($rscari->fields['discharge_date']!='')?date('d M Y',strtotime($rscari->fields['discharge_date'])):'-';
					$politujuan				= $rscari->fields['name_formal'];
					$regpid						= $rscari->fields['regpid'];
					$map							= $base->dbGetOne("select is_mapping from verifikasi_bpjs where sep='".$noSEP."' AND regpid=".$rscari->fields['regpid']);
					$status_mapping		= ($map=='t')?'TELAH DI MAPPING':'BELUM DI MAPPING';
					$bg								= ($map=='t')?'#0C0':'red';
				}

				$dispr	= '';
			}
			
			// END CARI REG RS

			$tpl->Assign(array(
				'VPASIEN'           => $pasien,
				'DISPR'             => $dispr,
				'BG'                => $bg,
				'REGPID'            => $regpid,
				'VRM'               => $this->get_medical_record_id($pid),
				'REGDATE'           => date('d M Y',strtotime($reg_date)),
				'VNOREG'            => $noreg,
				'DISDATE'           => $discharge_date,
				'POLITUJUAN'        => $politujuan,
				'STATUS_MAP'        => $status_mapping,
				'NOFOUNDSEP'        => $nosepfound,
				'DISP'              => $disp,
				'METHOD'            => $method,
				'UMURSEKARANG'      => $umur_sekarang,   
				'STATUSPESERTA'     => $statuspeserta,   
				'VSTATUSSERVER'     => $status_server,
				'TAT'               => date('d M Y',strtotime($tglTAT)),
				'TMT'               => date('d M Y',strtotime($tglTMT)),
				'DINSOS'            => $dinsos,
				'IURAN'             => $iuran,
				'SKTM'              => $noSKTM,
				'PRB'               => $prolanisPRB,
				'PISA'              => $pisa.' '.$pisa_desc,
				'NAMAPESERTA'       => $namaPeserta,
				'NOKARTU'           => $noKartu,
				'NMJNSPESERTA'      => $nmJenisPeserta,
				'NMKELAS'           => $nmKelas,
				'KDKELAS'           => $kdKelas,
				'KDPROV'            => $kdProvider,
				'NMPROV'            => $nmProvider,
				'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
				'VALAMATPROV'       => '',
				'ALMPROVIDER'       => '',
				'VTGLLAHIR'         => date('d M Y',strtotime($tglLahir)),
				'NIK'               => $nik,
				'SEX'               => $sex,
				'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
				'TLAHIR'            => date('d M Y',strtotime($tglLahir)),
				'TGLRUJUK'          => date('d M Y',strtotime($tglrujuk)),
				'VREADRUJ'          => $readonlyruj,
				'CARI'              => $cari,

				// DATA SEP
				'VNOSEP'            => $noSEP,
				'TGLSEP'            => date('d M Y',strtotime($tglSep)),
				'VDIAG'             => $diagnosa,
				'JENISP'            => $jnsPelayanan,
				'KELASRAWAT'        => (in_array($kelasrawat,array(1,2,3))) ? "Kelas $kelasrawat" : "-",
				'LAKALANTAS'        => $lakalantas,
				'VPOLY'             => $poli,
				'PENJAMIN'					=> $penjamin,
				'poliEksekutif'			=> ($poliEksekutif == '0') ? 'Tidak' : 'Ya',
				'NORUJUK'           => $noRujukan,
				'PERUJUK'           => $kdperujuk.' '.$nmperujuk,
				'VPULANG'           => date('d M Y',strtotime($tglpulang)),
				'VRUJUK'            => date('d M Y',strtotime($tglRujukan)),
				'TAGIHAN'           => $tagihan,
				'CATATAN'           => $catatan,
				
				'STATSEP'           => $statSep,
				'STATCOB'           => $statusCOB,
				
				'ASURANSI'					=> $asuransi,
				'NORM'							=> $noMr,
				'HAKKELAS'					=> $hakKelas,
				'JNSPESERTA'				=> $jnsPeserta,
				'TGLLAHIR'					=> $tglLahir,
			));

      $this->tpl =& $tpl;
    }

    function sub_cari_detail_sep_ws2_1($base){
      $tpl        = $base->_get_tpl("bpjs/detail_sep.html");
      $cari       = trim($this->get_var('cari'));
      $disp       = ($cari!='')?'':'none';
      $nosepfound = '';
      if ($cari !=''){

          $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp       = time();
          $str            = $uid."&".$timestmp;
          $method         = $this->get_var('method');
          $cari           = $this->get_var('cari');
          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $completeurl    = "$uri"."SEP/".$cari;
          $response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }


        $detail_sep     = json_decode($response, true);
        $codestatus     = $detail_sep['metaData']['code'];
        $message        = $detail_sep['metaData']['message'];
        $noKartu        = $detail_sep['response']['peserta']['noKartu'];
        $namaPeserta    = $detail_sep['response']['peserta']['nama'];
        $nmJenisPeserta = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
        $nik            = $detail_sep['response']['peserta']['nik'];
        $sex            = $detail_sep['response']['peserta']['sex'];
        $tglcetak       = $detail_sep['response']['peserta']['tglCetakKartu'];
        $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$detail_sep['response']['peserta']['tglLahir'])));
        $kdProvider     = $detail_sep['response']['peserta']['provUmum']['kdProvider'];
        $nmProvider     = $detail_sep['response']['peserta']['provUmum']['nmProvider'];
        $umur_sekarang     = $detail_sep['response']['peserta']['umur']['umurSekarang'];
        $statuspeserta     = $detail_sep['response']['peserta']['statusPeserta']['keterangan'];
        $tglTAT            = $detail_sep['response']['peserta']['tglTAT'];
        $tglTMT            = $detail_sep['response']['peserta']['tglTMT'];
        $dinsos            = $detail_sep['response']['peserta']['dinsos'];
        $iuran             = $detail_sep['response']['peserta']['informasi']['iuran'];
        $noSKTM            = $detail_sep['response']['peserta']['informasi']['noSKTM'];
        $prolanisPRB       = $detail_sep['response']['peserta']['informasi']['prolanisPRB'];
        $pisa              = $detail_sep['response']['peserta']['pisa'];
        if ($pisa=='1')
              $pisa_desc  = "PESERTA";
        if ($pisa=='2')
              $pisa_desc  = "SUAMI";
        if ($pisa=='3')
              $pisa_desc  = "ISTRI";
        if ($pisa=='4')
              $pisa_desc  = "ANAK";
        if ($pisa=='5')
              $pisa_desc  = "TAMBAHAN";
        if ($pisa=='A')
              $pisa_desc  = "ANAK";
        if ($pisa=='A1')
              $pisa_desc  = "ANAK PERTAMA";
        if ($pisa=='A2')
              $pisa_desc  = "ANAK KEDUA";
        if ($pisa=='A3')
              $pisa_desc  = "ANAK KETIGA";
        if ($pisa=='A4')
              $pisa_desc  = "ANAK KEEMPAT";
        if ($pisa=='A5')
              $pisa_desc  = "ANAK KELIMA";
        if ($pisa=='I')
              $pisa_desc  = "ISTRI";
        if ($pisa=='P')
              $pisa_desc  = "PESERTA";
        if ($pisa=='S')
              $pisa_desc  = "SUAMI";
        if ($pisa=='T')
              $pisa_desc  = "TAMBAHAN";
        if ($pisa=='T1')
              $pisa_desc  = "TANGGUNGAN PERTAMA";
        if ($pisa=='T2')
              $pisa_desc  = "TANGGUNGAN KEDUA";
        if ($pisa=='T3')
              $pisa_desc  = "TANGGUNGAN KETIGA";
        if ($pisa=='T4')
              $pisa_desc  = "TANGGUNGAN KEEMPAT";
        if ($pisa=='T5')
              $pisa_desc  = "TANGGUNGAN KELIMA";

// DATA SEP

        $noSEP             = $detail_sep['response']['noSep'];
        $tglSep            = $detail_sep['response']['tglSep'];
        $jnsPelayanan      = $detail_sep['response']['jnsPelayanan'];
        $kdDiag            = $detail_sep['response']['diagAwal']['kdDiag'];
        $nmDiag            = $detail_sep['response']['diagAwal']['nmDiag'];
        $lakalantas        = $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
        $kelasrawat        = $detail_sep['response']['klsRawat']['kdKelas'].' '.$detail_sep['response']['klsRawat']['nmKelas'];
        $poliTujuan        = $detail_sep['response']['poliTujuan']['kdPoli'].' '.$detail_sep['response']['poliTujuan']['nmPoli'];
        $noRujukan         = $detail_sep['response']['noRujukan'];
        $kdperujuk         = $detail_sep['response']['provRujukan']['kdProvider'];
        $nmperujuk         = $detail_sep['response']['provRujukan']['nmProvider'];
        $tglpulang         = $detail_sep['response']['tglPulang'];
        $tglRujukan        = $detail_sep['response']['tglRujukan'];
        $tagihan           = $detail_sep['response']['byTagihan'];
        $catatan           = $detail_sep['response']['catatan'];
        $statSep           = $detail_sep['response']['statSep']['kdStatSep'].' '.$detail_sep['response']['statSep']['ketStatSep'].' '.$detail_sep['response']['statSep']['nmStatSep'];
        $statusCOB           = $detail_sep['response']['statusCOB']['kodeCOB'].' '.$detail_sep['response']['statusCOB']['namaCOB'];

/*
        echo '<pre>';
        print_r($detail_sep);
        echo '</pre>';
*/

        if ($codestatus !='200'){
            $disp       = "none";
            $nosepfound = $codestatus.' '.$message;
        }
        
      }


// START CARI REG RS
      $cek_reg        =  $base->dbGetOne("select count(*) from regpatient where upper(no_sep) like upper('%".$noSEP."%')");
      $status_mapping = "<H1 style=color:red>NO SEP BELUM DI REGISTRASIKAN DI RUMAH SAKIT</H1>";
      $dispr           = 'none';
          if ($cek_reg > 0) {
              if ($noSEP!=''){
        //        $base->db->debug =true;
              $rscari             = $base->dbQuery("SELECT * FROM regpatient a 
                                                        LEFT JOIN person b ON (a.pid=b.pid) 
                                                        INNER JOIN department c ON (a.current_dept_nr=c.did) WHERE upper(no_sep) like upper('%".$noSEP."%')");
              $pasien             = $rscari->fields['name_real'];
              $noreg              = $rscari->fields['no_reg'];
              $noreg              = $rscari->fields['no_reg'];
              $pid                = $rscari->fields['pid'];
              $reg_date           = $rscari->fields['reg_date'];
              $discharge_date     = ($rscari->fields['discharge_date']!='')?date('d M Y',strtotime($rscari->fields['discharge_date'])):'-';
              $politujuan         = $rscari->fields['name_formal'];
              $regpid             = $rscari->fields['regpid'];
              $map                = $base->dbGetOne("select is_mapping from verifikasi_bpjs where sep='".$noSEP."' AND regpid=".$rscari->fields['regpid']);
              $status_mapping     = ($map=='t')?'TELAH DI MAPPING':'BELUM DI MAPPING';
              $bg                 = ($map=='t')?'#0C0':'red';
            }

              $dispr           = '';
      }
// END CARI REG RS

            $tpl->Assign(array(
              'VPASIEN'           => $pasien,
              'DISPR'             => $dispr,
              'BG'                => $bg,
              'REGPID'            => $regpid,
              'VRM'               => $this->get_medical_record_id($pid),
              'REGDATE'           => date('d M Y',strtotime($reg_date)),
              'VNOREG'            => $noreg,
              'DISDATE'           => $discharge_date,
              'POLITUJUAN'        => $politujuan,
              'STATUS_MAP'        => $status_mapping,
              'NOFOUNDSEP'        => $nosepfound,
              'DISP'              => $disp,
              'METHOD'            => $method,
              'UMURSEKARANG'      => $umur_sekarang,   
              'STATUSPESERTA'     => $statuspeserta,   
              'VSTATUSSERVER'     => $status_server,
              'TAT'               => date('d M Y',strtotime($tglTAT)),
              'TMT'               => date('d M Y',strtotime($tglTMT)),
              'DINSOS'            => $dinsos,
              'IURAN'             => $iuran,
              'SKTM'              => $noSKTM,
              'PRB'               => $prolanisPRB,
              'PISA'              => $pisa.' '.$pisa_desc,
              'NAMAPESERTA'       => $namaPeserta,
              'NOKARTU'           => $noKartu,
              'NMJNSPESERTA'      => $nmJenisPeserta,
              'NMKELAS'           => $nmKelas,
              'KDKELAS'           => $kdKelas,
              'KDPROV'            => $kdProvider,
              'NMPROV'            => $nmProvider,
              'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
              'VALAMATPROV'       => '',
              'ALMPROVIDER'       => '',
              'VTGLLAHIR'         => date('d M Y',strtotime($tglLahir)),
              'NIK'               => $nik,
              'SEX'               => $sex,
              'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
              'TLAHIR'            => date('d M Y',strtotime($tglLahir)),
              'TGLRUJUK'          => date('d M Y',strtotime($tglrujuk)),
              'CATATAN'           => $catatan,
              'VREADRUJ'          => $readonlyruj,
              'CARI'              => $cari,

              // DATA SEP
              'VNOSEP'            => $noSEP,
              'TGLSEP'            => date('d M Y',strtotime($tglSep)),
              'VDIAG'             => $kdDiag.' <b>'.$nmDiag.'</b>',
              'JENISP'            => $jnsPelayanan,
              'KELASRAWAT'        => $kelasrawat,
              'LAKALANTAS'        => $lakalantas,
              'VPOLY'             => $poliTujuan,
              'NORUJUK'           => $noRujukan,
              'PERUJUK'           => $kdperujuk.' '.$nmperujuk,
              'VPULANG'           => date('d M Y',strtotime($tglpulang)),
              'VRUJUK'            => date('d M Y',strtotime($tglRujukan)),
              'TAGIHAN'           => $tagihan,
              'CATATAN'           => $catatan,
              'STATSEP'           => $statSep,
              'STATCOB'           => $statusCOB,
              ));


      $this->tpl =& $tpl;
    }

		function sub_update_tgl_pulang($base) {
	
			$sep = $this->get_var('sep');
			$act = $this->get_var('act');
		
			$tpl = $base->_get_tpl("bpjs/update_tgl_pulang.html");
			
			$tpl->assign(array(
				'SEP' => $sep,
			));
			
			if ($act=='2') {
				$sep = $this->get_var('sep');
				$tglplg = $this->get_var('tglplg');
				$update = $this->_manual_update_tglplg($base,$sep,$tglplg);
				echo($update);
			}
			
			$this->tpl = $tpl;
		}


    function sub_mapping_transaksi($base){
      $nosep  = $this->get_var('sep');
      $noreg  = $this->get_var('noreg');

      LoadClass('modules.webservice.send_mapping');
      $tpr = new send_mapping($base);
      $mapping     = $tpr->sub_kirim_mapping($base,$noreg,$nosep);
      if ($mapping=='OK'){
      die('<script language="javascript">
          alert(\''.$base->getLang('Response BPJS : "'.$mapping.'" ').'\');
          window.close();
          </script>');  
      }
		}

    function sub_cari_kepesertaan_act($base){
        $cari       = trim($this->get_var('cari'));
        $pid        = $this->get_var('pid');        
        $new        = $this->get_var('new');        
        if($cari==''){
          die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
        }
        
      $tpl        = $base->_get_tpl("bpjs/kepesertaan.html");
      $tpl->defineDynamicBlock('last_row');
    
      $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $timestmp   = time();
      $str        = $uid."&".$timestmp;
      $method     = $this->get_var('method');
      $cari       = $this->get_var('cari');
      $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl = "$uri".$method."/".$cari;

      if ($method=='Peserta/nokartu' || $method=='Peserta/nik')
                $completeurl = "$uri".$method."/".$cari.'/tglSEP/'.date('Y-m-d');

echo $completeurl;


        $data_peserta  = json_decode($response, true);
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];
      $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
        if ($codestatus!=200){
                $message    = strtoupper($message);
                die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.location.replace('?mod=verifikasi_bpjs_new&cmd=cari_kepesertaan')</script>");
        }


/*
echo $codestatus;
echo '<pre>';
print_r($data_peserta);
echo '</pre>';
*/



        $noKartu           = $data_peserta['response']['peserta']['noKartu'];
        $namaPeserta       = $data_peserta['response']['peserta']['nama'];
        $nmJenisPeserta    = $data_peserta['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas           = $data_peserta['response']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas           = $data_peserta['response']['peserta']['kelasTanggungan']['kdKelas'];
        $nik               = $data_peserta['response']['peserta']['nik'];
        $sex               = $data_peserta['response']['peserta']['sex'];
        $tglcetak          = $data_peserta['response']['peserta']['tglCetakKartu'];
        $tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['peserta']['tglLahir'])));
        $kdProvider        = $data_peserta['response']['peserta']['provUmum']['kdProvider'];
        $nmProvider        = $data_peserta['response']['peserta']['provUmum']['nmProvider'];
        $umur_sekarang     = $data_peserta['response']['peserta']['umur']['umurSekarang'];
        $statuspeserta     = $data_peserta['response']['peserta']['statusPeserta']['keterangan'];
        $tglTAT            = $data_peserta['response']['peserta']['tglTAT'];
        $tglTMT            = $data_peserta['response']['peserta']['tglTMT'];
        $dinsos            = $data_peserta['response']['peserta']['dinsos'];
        $iuran             = $data_peserta['response']['peserta']['informasi']['iuran'];
        $noSKTM            = $data_peserta['response']['peserta']['informasi']['noSKTM'];
        $prolanisPRB       = $data_peserta['response']['peserta']['informasi']['prolanisPRB'];
        $pisa              = $data_peserta['response']['peserta']['pisa'];

if($method=='rujukan'){
        $noKartu        = $data_peserta['response']['item']['peserta']['noKartu'];
        $namaPeserta    = $data_peserta['response']['item']['peserta']['nama'];
        $nmJenisPeserta = $data_peserta['response']['item']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas        = $data_peserta['response']['item']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas        = $data_peserta['response']['item']['peserta']['kelasTanggungan']['kdKelas'];
        $nik            = $data_peserta['response']['item']['peserta']['nik'];
        $sex            = $data_peserta['response']['item']['peserta']['sex'];
        $tglcetak       = $data_peserta['response']['item']['peserta']['tglCetakKartu'];
        $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['peserta']['tglLahir'])));
        $kdProvider     = $data_peserta['response']['item']['provKunjungan']['kdProvider'];
        $nmProvider     = $data_peserta['response']['item']['provKunjungan']['nmProvider'];
        $tglrujuk       = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
        $nokunjungan    = $data_peserta['response']['item']['noKunjungan'];
        $diagnosa       = $data_peserta['response']['item']['diagnosa']['kdDiag'];
        $diagnosa_nm    = $data_peserta['response']['item']['diagnosa']['nmDiag'];
        $kodepoli       = $data_peserta['response']['item']['poliRujukan']['kdPoli'];
        $tglrujuk       = $data_peserta['response']['item']['tglKunjungan'];
    }

/*
echo '<pre>';
print_r($data_peserta);
echo '</pre>';
*/
              if ($pisa=='1')
                    $pisa_desc  = "PESERTA";
              if ($pisa=='2')
                    $pisa_desc  = "SUAMI";
              if ($pisa=='3')
                    $pisa_desc  = "ISTRI";
              if ($pisa=='4')
                    $pisa_desc  = "ANAK";
              if ($pisa=='5')
                    $pisa_desc  = "TAMBAHAN";
              if ($pisa=='A')
                    $pisa_desc  = "ANAK";
              if ($pisa=='A1')
                    $pisa_desc  = "ANAK PERTAMA";
              if ($pisa=='A2')
                    $pisa_desc  = "ANAK KEDUA";
              if ($pisa=='A3')
                    $pisa_desc  = "ANAK KETIGA";
              if ($pisa=='A4')
                    $pisa_desc  = "ANAK KEEMPAT";
              if ($pisa=='A5')
                    $pisa_desc  = "ANAK KELIMA";
              if ($pisa=='I')
                    $pisa_desc  = "ISTRI";
              if ($pisa=='P')
                    $pisa_desc  = "PESERTA";
              if ($pisa=='S')
                    $pisa_desc  = "SUAMI";
              if ($pisa=='T')
                    $pisa_desc  = "TAMBAHAN";
              if ($pisa=='T1')
                    $pisa_desc  = "TANGGUNGAN PERTAMA";
              if ($pisa=='T2')
                    $pisa_desc  = "TANGGUNGAN KEDUA";
              if ($pisa=='T3')
                    $pisa_desc  = "TANGGUNGAN KETIGA";
              if ($pisa=='T4')
                    $pisa_desc  = "TANGGUNGAN KEEMPAT";
              if ($pisa=='T5')
                    $pisa_desc  = "TANGGUNGAN KELIMA";

    
           /* if($uri=='http://api.asterix.co.id/'){
                $uri = "api.asterix.co.id";
            }
            $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));*/

            $host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");

            $fp      = @fsockopen($host,$i,$errno,$errstr,10);
            if($fp)
            {
                $status_server  =  "BPJS SERVER Connected To " . $host . "\n";
                $colorr         = "#093";
                fclose($fp);
            }
            else
            {
                $status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
                $colorr         = "#F60";
            }
            flush();


      $completeurl_poly = $uri.'poli/ref/poli';
      $timestmp2        = time();
      $getPoly          = $this->_send_request_poly($completeurl_poly, $this->HashBPJS($base), $uid, $timestmp2);
      $responsePoly         = json_decode($getPoly, true);
      $polyData             = $responsePoly['response'];
      $countPoly            = $polyData['count'];
      $limitPoly            = $polyData['limit'];
      $listPoly             = $polyData['list'];
      $jumlahPoly           = count($listPoly);
    $dataP  = '<select name="poly"  id="poly">
                    <option value="">-- Pilih Poly Khusus Rajal--</option>';
    for ($x = 0; $x < $jumlahPoly; $x++) {
        $dataP     .="<option value='".$polyData['list'][$x]['kdPoli']."'>".$polyData['list'][$x]['nmPoli']."</option>";
    } 
    $dataP  .= '</select>';

            $tpl->Assign(array(
              'DISP'              => ($cari!='')?'':'none',
              'METHOD'            => $method,
              'UMURSEKARANG'      => $umur_sekarang,   
              'STATUSPESERTA'     => $statuspeserta,   
              'VSTATUSSERVER'     => $status_server,
              'TAT'               => $tglTAT,
              'TMT'               => $tglTMT,
              'DINSOS'            => $dinsos,
              'IURAN'             => $iuran,
              'SKTM'              => $noSKTM,
              'PRB'               => $prolanisPRB,
              'PISA'              => $pisa.' '.$pisa_desc,

              'COLORR'            => $colorr,
              'VPASIEN'           => $rs_pasien->fields['name_real'],
              'VKTP'              => $rs_pasien->fields['nat_id_nr'],
              'CARI'              => $cari,
              'PID'               => $this->get_var('pid'),
              'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
              'NAMAPESERTA'       => $namaPeserta,
              'NOKARTU'           => $noKartu,
              'NMJNSPESERTA'      => $nmJenisPeserta,
              'NMKELAS'           => $nmKelas,
              'KDKELAS'           => $kdKelas,
              'KDPROV'            => $kdProvider,
              'NMPROV'            => $nmProvider,
              'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
              'VALAMATPROV'       => '',
              'ALMPROVIDER'       => '',
              'VTGLLAHIR'         => $tglLahir,
              'NIK'               => $nik,
              'SEX'               => $sex,
              'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
              'TLAHIR'            => $tglLahir,
              'DISPLAY'           => $display,
              'DISPLAY2'          => $display2,
              'ONCLICK'           => $onclick,
              'VPOLY'             => $cmb,
              'VPENJAMIN'         => $cbo_firm,
              'VDISMAN'           => $vdisman,
              'TIPE'              => $this->get_var('tipe'),
              'DRANAP'            => $dranap,
              'DRAJAL'            => $drajal,
              'NORUJUK'           => $nokunjungan,
              'TGLRUJUK'          => $tglrujuk,
              'VDIAG'             => $diagnosa,
              'CATATAN'           => $catatan,
              'VREADRUJ'          => $readonlyruj,
              'IFIMBPJS'  => $base->dbGetOne("select data FROM configs_rs WHERE confname='ifirm_bpjs'"),
              'SID'           => MYSID,
              'VTGLSEP'           =>date('Y-m-d'),
              'VDIS'                => '',
              'VPOLY'             => $dataP
              ));


// LAST RIWAYAT
          $timestmp   = time();
          $completeurl_last = "$uri"."/sep/peserta/".$noKartu;
          $response_last = $this->_send_request_last($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
          $data_peserta_last  = json_decode($response_last, true);
          $no     = 1;
          $code   =  $data_peserta_last['metadata']['code'];
      if ($code == 200){  
               foreach ($data_peserta_last['response']['list'] as $i => $data ){
                        if(strval(intval($i)) == strval($i)){
                                $tgl_pulang     = $data['tglPulang'];
                                $tgl_pulang     = date('Y',strtotime($tgl_pulang));
                                $tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);

                              $tpl->assignDynamic('last_row',array(
                                    'VNO'                  => $no++,
                                    'VJNSPELAYANAN'        => 'Rawat '. $data['jnsPelayanan'],
                                    'VTAG'                 => $data['biayaTagihan'],
                                    'VSEP'                 => $data['noSEP'],
                                    'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
                                    'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
                                    'TGLPLG'               => $tgl_pulang,
                                    'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
                                    'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],
                              ));
                            $tpl->parseConcatDynamic('last_row');
                                continue;

                        }else{
                                $tgl_pulang     = $data['tglPulang'];
                                $tgl_pulang     = date('Y',strtotime($tgl_pulang));
                                $tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);


                              $tpl->assignDynamic('last_row',array(
                                    'VNO'                  => $no++,
                                    'VJNSPELAYANAN'        => 'Rawat '.$data['jnsPelayanan'],
                                    'VTAG'                 => $data['biayaTagihan'],
                                    'VSEP'                 => $data['noSEP'],
                                    'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
                                    'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
                                    'TGLPLG'               => $tgl_pulang,
                                    'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
                                    'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],                              ));
                            $tpl->parseConcatDynamic('last_row');
                                break;
                        }
                   }
                }else{
                    $tpl->Assign('last_row','<tr><td align=center colspan=8>'.$base->getLang('Tidak Ada Data').'</td></tr>');
                }    

            $this->tpl =& $tpl;
            }

		function sub_get_sep_new($base){

    $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    $timestmp = time();
    $str = $uid."&".$timestmp;
    $secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
    $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        

        $rm   = trim(str_replace('-','',$this->get_var('pid')));
        $cek_rm   = $base->dbGetOne("select count(*) from person where pid=".$rm);
        if ($cek_rm  < 1){

            $data2        = array();
            $data2[]      = '3009';
            $data2[]      = "RM yang Di Input Tidak Tersedia!!!";
            $data2[]      = '-';

            $data = json_encode($data2);
            die($data);
        }

       if($this->get_var('jp')==1){
              if($this->get_var('nmkelas') == '1'){
                  $kelasnya   = 1;
              }else if($this->get_var('nmkelas') == '2'){
                  $kelasnya   = 2;
              }else{
                  $kelasnya   = 3;
              }
        
                  $data = array (
                  'request'     => array(
                              't_sep'  => array(
                                    'noKartu'         => '"'.$this->get_var('nokartu').'"',
                                    'tglSep'          => $this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00",
                                    'tglRujukan'      => $this->get_var('tgl_rujukan')." 01:00:00",
                                    'noRujukan'       => '"'.$this->get_var('no_rujukan').'"',
                                    'ppkRujukan'      => '"'.$this->get_var('perujuk_rs').'"',
                                    'ppkPelayanan'    => '"'.$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'").'"',
                                    'jnsPelayanan'    => '"'.$this->get_var('jp').'"',
                                    'catatan'         => '"'.$this->get_var('catatan').'"',
                                    'diagAwal'        => '"'.$this->get_var('diagnosa').'"',
                                    'poliTujuan'      => '"'.$this->get_var('poly').'"',
                                    'klsRawat'        => '"'.$kelasnya.'"',
                                    'lakaLantas'      => '"'.$this->get_var('lakalantas').'"',
                                    'lokasiLaka'      => '"'.$this->get_var('lokasilaka').'"',
                                    'user'            => '"'.$base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid).'"',
                                    'noMr'            => '"'.$this->get_medical_record_id($this->get_var('pid').'"')
                                           )
                                )
                  );
                  $data  = json_encode($data);
                  $data    = str_replace('\n','',$data);
                  $data    = str_replace('\"','',$data);

        }else{
           $kelasnya    = 3;

                  $data = array (
                  'request'     => array(
                            't_sep'  => array(
                                  'noKartu'         => $this->get_var('nokartu'),
                                  'tglSep'          => $this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00",
                                  'tglRujukan'      => $this->get_var('tgl_rujukan')." 00:00:00",
                                  'noRujukan'       => $this->get_var('no_rujukan'),
                                  'ppkRujukan'      => $this->get_var('perujuk_rs'),
                                  'ppkPelayanan'    => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                                  'jnsPelayanan'    => $this->get_var('jp'),
                                  'catatan'         => $this->get_var('catatan'),
                                  'diagAwal'        => $this->get_var('diagnosa'),
                                  'poliTujuan'      => $this->get_var('poly'),
                                  'klsRawat'        => '"'.$kelasnya.'"',
                                  'lakaLantas'      => $this->get_var('lakalantas'),
                                  'lokasiLaka'      => $this->get_var('lokasilaka'),
                                  'user'            => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                                  'noMr'            => $this->get_medical_record_id($this->get_var('pid'))
                                         )
                              )
                  );
                  $data  = json_encode($data);
                  $data    = str_replace('\n','',$data);
                  $data    = str_replace('\"','',$data);
       }
    // echo "<pre>";
    // var_dump($this->P); die();


                  // echo '<pre>';
                  // print_r("Content-Type:Application/x-www-form-urlencoded");
                  // print_r("X-cons-id:18613");
                  // print_r("X-timestamp:1480313782");
                  // print_r("X-signature:6yJ9hxgFAHYkkTmk7nEwftXX0bZ1OXD813Lv4CLFxrI=+");
                  // print_r($data);
                  // echo '</pre>';




                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
//                $url         = str_replace('devwslokalrest/','',$url);

                $response    = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
                $data_peserta  = json_decode($response, true);
                $codestatus     = $data_peserta['metadata']['code'];
                $message        = $data_peserta['metadata']['message'];


                if($response==''){
                    die($response);
                }

                $data_peserta   = json_decode($response, true);
                $codestatus     = $data_peserta['metadata']['code'];
                $message        = $data_peserta['metadata']['message'];
                $sep            = $data_peserta['response'];
              if($codestatus!=200){

                      $data2        = array();
                      $data2[]      = $codestatus;
                      $data2[]      = $message;
                      $data2[]      = $sep;

                    $arr  = array(
                        'hasil'                 => '0',
                        'codestatus'            => $codestatus,
                        'message'               => $message,
                        'sep'                   => $sep,
                    );
                }else{
                      $data2        = array();
                      $data2[]      = $codestatus;
                      $data2[]      = $message;
                      $data2[]      = $sep;
                    $arr  = array(
                        'hasil'                 => '1',
                        'codestatus'            => $codestatus,
                        'message'               => $message,
                        'sep'                   => $sep,
                    );

                }
        $data = json_encode($data2);
        die($data);
                    
        }





  function sub_cari_kepesertaan($base){
            $tpl        = $base->_get_tpl("bpjs/kepesertaan.html");
            $cari       = $this->get_var('cari');
        
            $res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
                $cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'),
                                                true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
        
                $tpl->Assign(array(
                  'VPERUJUK' =>$cbo_firm ));
        
        
        
                if($this->get_var('tipe')==1){
                    $dranap             = '';
                    $drajal             = 'none';
                }else{
                    $dranap             = 'none';
                    $drajal             = '';
                }
                
                if($did){
                    $poli = $base->dbgetone("SELECT dept_code FROM department WHERE did = ".$did);
                }
        
            $sql_cb = "select name_formal,dept_code from department order by name_formal asc";
            $rs_cb = $base->dbquery($sql_cb);
            
            $cmb = $rs_cb->getmenu2('poly',$poli,true,false,0,'class="textbox" id="poly"');     
              
              /*$uri     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");

                if($uri=='http://api.asterix.co.id/'){
                    $uri = "api.asterix.co.id";
                }
                $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));*/

                $host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");
                $fp      = @fsockopen($host,$i,$errno,$errstr,10);

                if($fp)
                {
                    $status_server  =  "BPJS SERVER Connected To " . $host . "\n";
                    $colorr         = "#093";
                    fclose($fp);
                }
                else
                {
                    $status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
                    $colorr         = "#F60";
                }
                flush();

        
                $tpl->Assign(array(
                  'COLORR'            => $colorr,
                  'VSTATUSSERVER'     => $status_server,
                  'CARI'              => $cari,
                  'PID'               => $this->get_var('pid'),
                  'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
                  'VPASIEN'           => $rs_pasien->fields['name_real'],
                  'VKTP'              => $rs_pasien->fields['nat_id_nr'],
                  'KDPROV'            => $kdProvider,
                  'NMPROV'            => $nmProvider, 
                  'VTGLLAHIR'         => $tglLahir,
                  'NAMAPESERTA'       => '-',
                  'NOKARTU'           => '-',
                  'NMJNSPESERTA'      => '-',
                  'NMKELAS'           => '-',
                  'KDKELAS'           => '-',
                  'NIK'               => '',
                  'SEX'               => '-',
                  'SEX2'               => '-',
                  'TLAHIR'            => '-',
                  'SEP'               => '-',
                  'DISPLAY'           => 'none',
                  'DISPLAY2'          => 'none',
                  'VDISMAN'           => 'none',
                  'VTGLSEP'           => $this->get_var('tgl_sep',date('Y-m-d')),
                  'TIPE'              => $this->get_var('tipe'),
                  'DRANAP'            => $dranap,
                  'DRAJAL'            => $drajal,
                  'NORUJUK'           => $nokunjungan,
                  'TGLRUJUK'          => $tglrujuk,
                  'VDIAG'             => $diagnosa,
                  'CATATAN'           => $catatan,
                  'VREADRUJ'          => $readonlyruj,
                  'VPOLY'             => $cmb,
                  'VDIS'              => 'none',
                  'DISP'              => 'none',
              'SID'         => MYSID
                  ));
        
                $this->tpl =& $tpl;
      }


// end sini

      function sub_cobahash($base){
          
          $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
              $data = $uid;
          $secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
              $secretKey = $secret;
              date_default_timezone_set('UTC');
              $tStamp = strval(time()-strtotime('1970-01-01 00:00:00'));
              $signature = hash_hmac('sha256', $data."&".$tStamp, $secretKey, true);
              $encodedSignature = base64_encode($signature);
              echo "X-cons-id: " .$data ."<br>";
              echo "X-timestamp:" .$tStamp ."<br>";
              echo "X-signature: " .$encodedSignature;
      }
        
    
      function HashBPJS($base){
        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;       
        return $hasher; //array($uid, $timestmp, $hasher);
      }
    
      function HashBPJS2($base){
        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret =  $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        return $hasher; //array($uid, $timestmp, $hasher);
      }
       
      function _send_request_last($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature,
          'Accept: application/xml'
          );
                
        curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
        $response = curl_exec($session);
        return $response;
    
      }
 
      function _send_request($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature,
          'Accept: application/xml'
          );
                
        curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE); 
        
        curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);   
        $response = curl_exec($session);
        return $response;
    
      }

	function cari_rujukan_by_no_kartu($base, $url, $uid) {
		$timestamp_rujukan = time();
		$response_rujukan = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp_rujukan);
		$data_rujukan = json_decode($response_rujukan, true);
 
		$hasil_rujukan = array();
		if($data_rujukan['metaData']['code'] == '200') {
			$rujukan = $data_rujukan['response']['rujukan'];
			foreach($rujukan as $key => $value) {
				$data = array();
				$data['no_rujukan'] = $rujukan[$key]['noKunjungan'];
                                $data['faskes'] = 1;
				$data['data'] = $value;
				array_push($hasil_rujukan, $data);
			}
		}
		return $hasil_rujukan;
  }
  
  function get_dokter_dpjp($base, $url, $uid) {
    $timestamp = time();
		$response = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp);
		$data = json_decode($response, true);
 
		$hasil = array();
		if($data['metaData']['code'] == '200') {
			foreach ($data['response']['list'] as $key => $value) {
        array_push($hasil, $value);
      }
		}
		return $hasil;
  }

    
	function sub_data_bpjs($base){
    //    $base->db->debug =true;
		$cari       = trim($this->get_var('cari'));
		$tipe       = $this->get_var('tipe');
		$pid        = $this->get_var('pid');
		$did        = $this->get_var('did');
		$new        = $this->get_var('new');
		$regpid     = $this->get_var('regpid');
		$from_print     = $this->get_var('from_print');
		
		// $this->myprint_r($this->P);
		
		if($cari==''){
			die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
		}
		
		if($new=='t'){
			$tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_baru.html");
		}else{
			$tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_new.html");
			$sqlpasien  = "SELECT name_real,nat_id_nr,mobile_nr FROM person WHERE pid='".$pid."'";
			$rs_pasien  = $base->dbQuery($sqlpasien);
		}
		$tpl->defineDynamicBlock('last_row');
		
		if($regpid != '') {
			$tipe = $base->dbGetOne("SELECT (CASE WHEN (is_inpatient='t') THEN 1 ELSE 2 END) FROM regpatient WHERE regpid=$regpid");
			$did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=$regpid");
		}
    
		$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
		$timestmp   = time();
		$str        = $uid."&".$timestmp;
		$method     = $this->get_var('method');
		$cari       = $this->get_var('cari');
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$completeurl = "$uri".$method."/".$cari;

		if ($method=='Peserta/nokartu' || $method=='Peserta/nik')
			$completeurl = "$uri".$method."/".$cari.'/tglSEP/'.date('Y-m-d');

		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);

		if (strlen(strstr($response,'Server Error'))>0) {
			echo $completeurl;
			echo $response;
		}
		
		// $this->myprint_r($completeurl);
		// $this->myprint_r($response);

		if(!$response){
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		}

		$data_peserta  = json_decode($response, true);
		$codestatus     = $data_peserta['metaData']['code'];
		$message        = $data_peserta['metaData']['message'];

		if ($codestatus!=200){
			$message    = strtoupper($message);
		 die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$this->get_var('pid')."&tipe=".$this->get_var('tipe')."')</script>");
		}

		$tampil_rujukan = 'tidak';
		$hasil_rujukan = array();
		if($method == 'Peserta/nokartu') {
			$tampil_rujukan = 'ya';
			$url_cari_rujukan = $uri."Rujukan/List/Peserta/{$cari}";
	 
			$hasil_rujukan = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan, $uid);
		} else if ($method == 'Peserta/nik') {
			$tampil_rujukan = 'ya';
			$noKa = $data_peserta['response']['peserta']['noKartu'];
			$url_cari_rujukan = $uri."Rujukan/List/Peserta/{$noKa}";
	 
			$hasil_rujukan = $this->cari_rujukan_by_no_kartu($base, $url_cari_rujukan, $uid);
    }
    
    // start search dokter dpjp
    if(!isset($_SESSION['dokter_dpjp']) && count($_SESSION['dokter_dpjp']) <= 0) {
      $tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
      $tgl_pelayanan = date('Y-m-d');
      $kode_spesialis = 'ALL';
      
      $url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
      
      $dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);
      $_SESSION['dokter_dpjp'] = $dokter_dpjp;
    } else {
      $dokter_dpjp = $_SESSION['dokter_dpjp'];
    }

    $select_dpjp = "<select id='combobox' class='textbox' name='dokter_dpjp'><option></option>";
    if(count($dokter_dpjp) > 0) {
      foreach ($dokter_dpjp as $key => $value) {
        $select_dpjp .= "<option value='".$value['kode']."'>{$value['nama']}</option>";
      }
    }
    $select_dpjp .= "</select>";
    // end search dokter dpjp

		$noKartu           = $data_peserta['response']['peserta']['noKartu'];
		$namaPeserta       = $data_peserta['response']['peserta']['nama'];
		$nmJenisPeserta    = $data_peserta['response']['peserta']['jenisPeserta']['keterangan'];
		$nmKelas           = $data_peserta['response']['peserta']['hakKelas']['keterangan'];
		$kdKelas           = $data_peserta['response']['peserta']['hakKelas']['kode'];
		$nik               = $data_peserta['response']['peserta']['nik'];
		$sex               = $data_peserta['response']['peserta']['sex'];
		$tglcetak          = $data_peserta['response']['peserta']['tglCetakKartu'];
		$tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['peserta']['tglLahir'])));
		$kdProvider        = $data_peserta['response']['peserta']['provUmum']['kdProvider'];
		$nmProvider        = $data_peserta['response']['peserta']['provUmum']['nmProvider'];
		$umur_sekarang     = $data_peserta['response']['peserta']['umur']['umurSekarang'];
		$statuspeserta     = $data_peserta['response']['peserta']['statusPeserta']['keterangan'];
		$tglTAT            = $data_peserta['response']['peserta']['tglTAT'];
		$tglTMT            = $data_peserta['response']['peserta']['tglTMT'];
		$dinsos            = $data_peserta['response']['peserta']['dinsos'];
		$iuran             = $data_peserta['response']['peserta']['informasi']['iuran'];
		$noSKTM            = $data_peserta['response']['peserta']['informasi']['noSKTM'];
		$prolanisPRB       = $data_peserta['response']['peserta']['informasi']['prolanisPRB'];
		$pisa              = $data_peserta['response']['peserta']['pisa'];

		// $this->myprint_r($data_peserta['response']);
		
		if($method=='Rujukan' || $method=='Rujukan/RS' || $method=='Rujukan/RS/Peserta' || $method=='Rujukan/Peserta'){
			$noKartu           = $data_peserta['response']['rujukan']['peserta']['noKartu'];
			$namaPeserta       = $data_peserta['response']['rujukan']['peserta']['nama'];
			$nmJenisPeserta    = $data_peserta['response']['rujukan']['peserta']['jenisPeserta']['keterangan'];
			$nmKelas           = $data_peserta['response']['rujukan']['peserta']['hakKelas']['keterangan'];
			$kdKelas           = $data_peserta['response']['rujukan']['peserta']['hakKelas']['kode'];
			$nik               = $data_peserta['response']['rujukan']['peserta']['nik'];
			$sex               = $data_peserta['response']['rujukan']['peserta']['sex'];
			$tglcetak          = $data_peserta['response']['rujukan']['peserta']['tglCetakKartu'];
			$tglLahir          = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['rujukan']['peserta']['tglLahir'])));
			$kdProvider        = $data_peserta['response']['rujukan']['peserta']['provUmum']['kdProvider'];
			$nmProvider        = $data_peserta['response']['rujukan']['peserta']['provUmum']['nmProvider'];
			$umur_sekarang     = $data_peserta['response']['rujukan']['peserta']['umur']['umurSekarang'];
			$statuspeserta     = $data_peserta['response']['rujukan']['peserta']['statusPeserta']['keterangan'];
			$tglTAT            = $data_peserta['response']['rujukan']['peserta']['tglTAT'];
			$tglTMT            = $data_peserta['response']['rujukan']['peserta']['tglTMT'];
			$dinsos            = $data_peserta['response']['rujukan']['peserta']['informasi']['dinsos'];
			$iuran             = $data_peserta['response']['rujukan']['peserta']['informasi']['iuran'];
			$noSKTM            = $data_peserta['response']['rujukan']['peserta']['informasi']['noSKTM'];
			$prolanisPRB       = $data_peserta['response']['rujukan']['peserta']['informasi']['prolanisPRB'];
			$pisa              = $data_peserta['response']['rujukan']['peserta']['pisa'];

			$kdProvider				 = $data_peserta['response']['rujukan']['provPerujuk']['kode'];
			$nmProvider     	 = $data_peserta['response']['rujukan']['provPerujuk']['nama'];
			$tglrujuk       	 = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
			$nokunjungan    	 = $data_peserta['response']['rujukan']['noKunjungan'];

			$diagnosa					= $data_peserta['response']['rujukan']['diagnosa']['kode'];
			$diagnosa_nm			= $data_peserta['response']['rujukan']['diagnosa']['nama'];
			$politujuan       = $data_peserta['response']['rujukan']['poliRujukan']['kode'];
			$politujuan_name	= $data_peserta['response']['rujukan']['poliRujukan']['nama'];
			$tglrujuk       	= $data_peserta['response']['rujukan']['tglKunjungan'];
			
			$tipe = $data_peserta['response']['rujukan']['pelayanan']['kode'];
    }
		
		//B: Cari History No Sep
		$timestmp   = time();
		$datde = date("d-m-Y");
		$datde = strtotime("{$datde} - 3 month");
		$datde = date("Y-m-d",$datde);
		$noka_histori = ($method=='Peserta/nokartu' || $method=='Peserta/nik') ? $cari : $noKartu;
		$completeurl2 = $uri."monitoring/HistoriPelayanan/NoKartu/".$noka_histori."/tglAwal/".$datde."/tglAkhir/".date("Y-m-d")."";
		$response2 = $this->_send_request($completeurl2, $this->HashBPJS($base), $uid, $timestmp);
		
		$data_peserta2  = json_decode($response2, true);
		$codestatus2    = $data_peserta2['metaData']['code'];
		$message2       = $data_peserta2['metaData']['message'];

		$datapesres = $data_peserta2['response']['histori'];
		$nosepdd=0;
		if (is_array($datapesres)){
			foreach ($datapesres as $i => $res )
			{ //if($res['ppkPelayanan']=='RS SUMBER WARAS'){
				if($nosepdd==5){
					break;
				}
				if($res['jnsPelayanan']==1){ 
					$tplayan="RANAP"; 
					$noSepA = "<span href='#' onClick='use_sep(\"".$res['noSep']."\",\"".$res['ppkPelayanan']."\");' style='color: #1d4389;font-weight: bold; cursor:pointer;font-size: 11px;display:inline;'>".$res['noSep']."</span>";
				} else { 
					$tplayan="RAJAL"; 
					$noSepA = $res['noSep'];
				}
				$datasep     .= "<tr>
													<td>$noSepA<br>({$res['ppkPelayanan']})</td>
													<td>".$res['tglSep']."</td>
													<td style='text-align:left;'>".$res['poli']."</td>
													<td>".$tplayan."</td>
												</tr>";
					
				$nosepdd++;
				//}
			}
		}
		//B: Cari History No Sep

		if ($pisa=='1')
			$pisa_desc  = "PESERTA";
		if ($pisa=='2')
			$pisa_desc  = "SUAMI";
		if ($pisa=='3')
			$pisa_desc  = "ISTRI";
		if ($pisa=='4')
			$pisa_desc  = "ANAK";
		if ($pisa=='5')
			$pisa_desc  = "TAMBAHAN";
		if ($pisa=='A')
			$pisa_desc  = "ANAK";
		if ($pisa=='A1')
			$pisa_desc  = "ANAK PERTAMA";
		if ($pisa=='A2')
			$pisa_desc  = "ANAK KEDUA";
		if ($pisa=='A3')
			$pisa_desc  = "ANAK KETIGA";
		if ($pisa=='A4')
			$pisa_desc  = "ANAK KEEMPAT";
		if ($pisa=='A5')
			$pisa_desc  = "ANAK KELIMA";
		if ($pisa=='I')
			$pisa_desc  = "ISTRI";
		if ($pisa=='P')
			$pisa_desc  = "PESERTA";
		if ($pisa=='S')
			$pisa_desc  = "SUAMI";
		if ($pisa=='T')
			$pisa_desc  = "TAMBAHAN";
		if ($pisa=='T1')
			$pisa_desc  = "TANGGUNGAN PERTAMA";
		if ($pisa=='T2')
			$pisa_desc  = "TANGGUNGAN KEDUA";
		if ($pisa=='T3')
			$pisa_desc  = "TANGGUNGAN KETIGA";
		if ($pisa=='T4')
			$pisa_desc  = "TANGGUNGAN KEEMPAT";
		if ($pisa=='T5')
			$pisa_desc  = "TANGGUNGAN KELIMA";

		// ADDING SESSION KEPESERTAAN BPJS
		UNSET($this->S['verifikasi_bpjs_sess'][$pid]);
		$data[$pid]                      = $response;
		$this->S['verifikasi_bpjs_sess'] = $data;
		// END SESSION KEPESERTAAN BPJS

		$varsml =  print_r($sml,true);
		if($noKartu!=''){
			$display        = '';
			$display2       = '';
			$vdisman        = 'none';
		}else{
			$display        = 'none';
			$display2       = 'none';
			$vdisman        = '';
		}
		
		if($rs_pasien->fields['nat_id_nr'] == trim($nik) ){
			$onclick    = "";
		}else if($nik==''){
			$onclick    = "";
		}else{
			$onclick    = "alert('Nomor KTP Tidak Sesuai');return false;";
		}
		$didranap     =  $kodepoli;
		if($tipe=='1'){
			$didranap           = 'RAWAT INAP';
		}
		//$get_no_kontrol = $base->dbGetOne("SELECT (count(jenis_pelayanan))+1 FROM verifikasi_bpjs WHERE jenis_pelayanan='t'");
		//$get_no_kontrol = str_pad($get_no_kontrol, 6, 0, STR_PAD_LEFT); 
		
		$dfaskes	= '';
		if($tipe==1){
			$dranap		= '';
			$drajal				= 'disabled="disabled"';
			$ppk_pelayanan			= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
			//$kdProvider	= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_rujukan_bpjs'");
			//$nokunjungan	= $rjukann;
			//$noskdp		    = $get_no_kontrol;
			//$get_no_kontrol2    = $base->dbGetOne("SELECT (count(jenis_pelayanan))+1 FROM verifikasi_bpjs WHERE jenis_pelayanan='t' AND nosurat is not null");
			//$get_no_kontrol2    = str_pad($get_no_kontrol2, 6, 0, STR_PAD_LEFT);
			//$nokunjungan	    = $get_no_kontrol2;
		}else if ($tipe==10){
			$dranap             = '';
			$drajal             = '';
		}else{
			$ppk_pelayanan			= $kdProvider;
			$dranap             = 'disabled="disabled"';
			$drajal             = '';
		}
		
		if ($method=='Peserta/nokartu' || $method=='Peserta/nik') {
			$ppk_pelayanan = trim($ppk_pelayanan);
			$data_faskes = $this->_cari_faskes($base,$ppk_pelayanan);
			// $this->myprint_r($data_faskes);
			if (count($data_faskes) > 0) {
				$asal_faskes	= $data_faskes['asal_faskes'];
				$kdProvider		= $data_faskes['kode_faskes'];
				$nmProvider		= $data_faskes['nama_faskes'];
				if($tipe==1){
					//lock faskes ke rs langsung ketika pilih ranap & cari by noka/nik
					$dfaskes			= 'disabled="disabled"';
					$tglrujuk			= date('Y-m-d');
				}
			}
		}

		$res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
		$cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'), true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
		$tpl->Assign(array(
			'VPERUJUK' =>$cbo_firm 
		));

		if($uri=='http://api.asterix.co.id/'){
			$uri = "api.asterix.co.id";
		}

		//$host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));

		$host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");

		$fp      = @fsockopen($host,$i,$errno,$errstr,10);

		//echo $host.'::'.$i.'::'.$errno.'::'.$errstr.'<br>';
		//var_dump($fp);

		if($fp)
		{
			$status_server  =  "BPJS SERVER Connected To " . $host . "\n";
			$colorr         = "#093";
			fclose($fp);
		}
		else
		{
			$status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
			$colorr         = "#F60";
		}
		flush();

		$respenjaminlakalantas = $base->dbQuery("SELECT nama_penjamin, kode_penjamin FROM penjamin_lakalantas  ORDER BY kode_penjamin asc ");
		$penjaminlakalantas    = $respenjaminlakalantas->getMenu2('penjamin', '',true, true, 0, 'id="penjamin"');
		
		//B: Display Form
		if(in_array($did,array(18))) {
			$disp_skdp_dpjp 	= "display:none;";
			$disp_cob_katarak = "display:none;";
			$disp_search_poli = "display:none;";
			
			$politujuan 			= "IGD";
			$politujuan_name	= "INSTALASI GAWAT DARURAT";
		} else {
			$disp_skdp_dpjp 	= "";
			$disp_cob_katarak = "";
			
			$disp_search_poli = "";
		}
		
		$tpl->Assign(array(
			'DISP_SKDP_DPJP'    => $disp_skdp_dpjp,
			'DISP_COB_KATARAK'	=> $disp_cob_katarak,
			'DISP_SEARCH_POLI'	=> $disp_search_poli,
			'DFASKES'						=> $dfaskes,
		));
		//E: Display Form

		$tpl->Assign(array(
			'TIPE_PASIEN'       => $tipe,
			'REGPID'       			=> $regpid,
			'FROM_PRINT'       	=> $from_print,
			'DID'       				=> $did,

			'CHKMETHOD1'        => ($method=='Peserta/nokartu') ? 'selected' : '',
			'CHKMETHOD2'        => ($method=='Peserta/nik') ? 'selected' : '',
			'CHKMETHOD3'        => ($method=='Rujukan') ? 'selected' : '',
			'CHKMETHOD4'        => ($method=='Rujukan/RS') ? 'selected' : '',
			'CHKMETHOD5'        => ($method=='Rujukan/Peserta') ? 'selected' : '',
			'CHKMETHOD6'        => ($method=='Rujukan/RS/Peserta') ? 'selected' : '',

			'CHKFASKES1'        => ($method=='Rujukan' || $method=='Rujukan/Peserta' || $asal_faskes=='1') ? 'selected' : '',
			'CHKFASKES2'        => ($method=='Rujukan/RS' || $method=='Rujukan/RS/Peserta' || $asal_faskes=='2') ? 'selected' : '',
			'VDATASEP'    			=> $datasep,
			'UMURSEKARANG'      => $umur_sekarang,   
			'STATUSPESERTA'     => $statuspeserta,   
			'TAT'               => date('d M Y',strtotime($tglTAT)),
			'TMT'               => date('d M Y',strtotime($tglTMT)),
			'DINSOS'            => $dinsos,
			'IURAN'             => $iuran,
			'SKTM'              => $noSKTM,
			'PRB'               => $prolanisPRB,
			'PISA'              => $pisa.' '.$pisa_desc,
			'VSTATUSSERVER'     => $status_server,
			'COLORR'            => $colorr,
			'VPASIEN'           => $rs_pasien->fields['name_real'],
			'VKTP'              => trim($rs_pasien->fields['nat_id_nr']),
			'CARI'              => $cari,
			'PID'               => $this->get_var('pid'),
			'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
			'NAMAPESERTA'       => $namaPeserta,
			'NOKARTU'           => $noKartu,
			'NMJNSPESERTA'      => $nmJenisPeserta,
			'NMKELAS'           => $nmKelas,
			'KDKELAS'           => $kdKelas,
			'KDPROV'            => $kdProvider,
			'NMPROV'            => $nmProvider,
			'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
			'VALAMATPROV'       => '',
			'ALMPROVIDER'       => '',
			'VTGLLAHIR'         => $tglLahir,
			'NIK'               => trim($nik),
			'SEX'               => $sex,
			'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
			'TLAHIR'            => $tglLahir,
			'DISPLAY'           => $display,
			'DISPLAY2'          => $display2,
			'ONCLICK'           => $onclick,
			'VPENJAMIN'         => $cbo_firm,
			'VDISMAN'           => $vdisman,
			'TIPE'              => $this->get_var('tipe'),
			'DRANAP'            => $dranap,
			'DRAJAL'            => $drajal,
			'NORUJUK'           => $nokunjungan,
			'TGLRUJUK'          => $tglrujuk,
			'VDIAG'             => $diagnosa,
			'VDIAG2'            => $diagnosa_nm,
			'CATATAN'           => $catatan,
			'VREADRUJ'          => $readonlyruj,
			'IFIMBPJS'          => $base->dbGetOne("select data FROM configs_rs WHERE confname='ifirm_bpjs'"),
			'SID'               => MYSID,
			'NOSKDP'            => $noskdp,
			'KODEDPJP'          => $kodedpjp,
			'VTGLSEP'           => date('Y-m-d'),
			'VTGLKECELAKAAN'    => '', //date('Y-m-d'),
			'VKETERANGAN'       => $keterangan,
			'VDIS'              => '',
			'poly'              => $politujuan,
			'polyx'             => '',
			'poly2'             => $politujuan_name,
			'PENJAMINLAKALANTAS'  => $penjaminlakalantas,
			'telppasien'          => $rs_pasien->fields['mobile_nr'],
			'CHKLS1'              => ($kdKelas=='1')?'selected="selected"':'',
			'CHKLS2'              => ($kdKelas=='2')?'selected="selected"':'',
			'CHKLS3'              => ($tipe !=1)?'selected="selected"':($kdKelas=='3')?'selected="selected"':'',
			'HASIL_RUJUKAN'			=> json_encode($hasil_rujukan),
			'DOKTER_DPJP'     	=> json_encode($dokter_dpjp),
			'CB_DOKTER_DPJP'  	=> $select_dpjp,
			'TAMPIL_RUJUKAN'		=> ($tampil_rujukan == 'ya') ? '' : 'display:none'
		));

		$timestmp   = time();
		$completeurl_last = "$uri"."sep/peserta/".$noKartu;
		$response_last = $this->_send_request_last($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
		$data_peserta_last  = json_decode($response_last, true);
		$no     = 1;
		$code   =  $data_peserta_last['metadata']['code'];
		if ($code == 200){ 
			foreach ($data_peserta_last['response']['list'] as $i => $data ){
				if(strval(intval($i)) == strval($i)){
					$tgl_pulang     = $data['tglPulang'];
					$tgl_pulang     = date('Y',strtotime($tgl_pulang));
					$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);

					$tpl->assignDynamic('last_row',array(
						'VNO'                  => $no++,
						'VJNSPELAYANAN'        => 'Rawat '. $data['jnsPelayanan'],
						'VTAG'                 => $data['biayaTagihan'],
						'VSEP'                 => $data['noSEP'],
						'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
						'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
						'TGLPLG'               => $tgl_pulang,
						'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
						'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],
					));
					$tpl->parseConcatDynamic('last_row');
					continue;
				}else{
					$tgl_pulang     = $data['tglPulang'];
					$tgl_pulang     = date('Y',strtotime($tgl_pulang));
					$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPulang']);

					$tpl->assignDynamic('last_row',array(
						'VNO'                  => $no++,
						'VJNSPELAYANAN'        => 'Rawat '.$data['jnsPelayanan'],
						'VTAG'                 => $data['biayaTagihan'],
						'VSEP'                 => $data['noSEP'],
						'KDPOLY'               => isset($data['poliTujuan']['kdPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'RI':$data['poliTujuan']['kdPoli']:'',
						'NMPOLY'               => isset($data['poliTujuan']['nmPoli'])?($data['jnsPelayanan']=='Rawat Inap')?'Rawat Inap':$data['poliTujuan']['nmPoli']:'',
						'TGLPLG'               => $tgl_pulang,
						'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
						'VDIAG'                => $data['diagnosa']['kodeDiagnosa'].' :: '.$data['diagnosa']['namaDiagnosa'],
					));
					$tpl->parseConcatDynamic('last_row');
					break;
				}
			}
		}else{
			$tpl->Assign('last_row','<tr><td align=center colspan=8>'.$base->getLang('Tidak Ada Data').'</td></tr>');
		}

		$this->tpl =& $tpl;
	}
	
	function sub_cari_pasien($base){
		$tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_new.html");
		$cari       = $this->get_var('cari');
		$pid        = $this->get_var('pid');        
		$regpid     = $this->get_var('regpid');        
		$from_print = $this->get_var('from_print');
		$sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
		$rs_pasien  = $base->dbQuery($sqlpasien);
		$did        = $this->get_var('did');//add cv 

		UNSET($this->S['session_bpjs']);
		UNSET($this->S['bpjs_sep_sess']);
		UNSET($this->S['verifikasi_bpjs_sess']);

		$res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
		$cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'), true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');

		$tpl->Assign(array(
			'VPERUJUK' =>$cbo_firm 
		));

		if($this->get_var('tipe')==1){
			$dranap	= '';
			$drajal	= 'none';
		}else{
			$dranap	= 'none';
			$drajal	= '';
		}
		
		/* 
		if($did){
			$poli = $base->dbgetone("SELECT dept_code FROM department WHERE did = ".$did);
		}

		$sql_cb = "select name_formal,dept_code from department order by name_formal asc";
		$rs_cb = $base->dbquery($sql_cb);
	
		$cmb = $rs_cb->getmenu2('poly',$poli,true,false,0,'class="textbox" id="poly"');     
		*/
		
		/*
		$uri     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			
		if($uri=='http://api.asterix.co.id/'){
			$uri = "api.asterix.co.id";
		}
		$host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));
		*/

		$host = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs_test_connection'");

		$fp      = @fsockopen($host,$i,$errno,$errstr,10);
		if($fp)
		{
			$status_server  =  "BPJS SERVER Connected To " . $host . "\n";
			$colorr         = "#093";
			fclose($fp);
		}
		else
		{
			$status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
			$colorr         = "#F60";
		}
		flush();

		$tpl->Assign(array(
			'COLORR'            => $colorr,
			'VSTATUSSERVER'     => $status_server,
			'CARI'              => $cari,
			'REGPID'            => $this->get_var('regpid'),
			'PID'               => $this->get_var('pid'),
			'FROM_PRINT'        => $this->get_var('from_print'),
			'VRM'               => $this->get_medical_record_id($this->get_var('pid')),
			'VPASIEN'           => $rs_pasien->fields['name_real'],
			'VKTP'              => $rs_pasien->fields['nat_id_nr'],
			'KDPROV'            => $kdProvider,
			'NMPROV'            => $nmProvider, 
			'VTGLLAHIR'         => $tglLahir,
			'NAMAPESERTA'       => '-',
			'NOKARTU'           => '-',
			'NMJNSPESERTA'      => '-',
			'NMKELAS'           => '-',
			'KDKELAS'           => '-',
			'NIK'               => '',
			'SEX'               => '-',
			'SEX2'              => '-',
			'TLAHIR'            => '-',
			'SEP'               => '-',
			'DISPLAY'           => 'none',
			'DISPLAY2'          => 'none',
			'VDISMAN'           => 'none',
			'VTGLSEP'           => $this->get_var('tgl_sep',date('Y-m-d')),
			'TIPE'              => $this->get_var('tipe'),
			'DRANAP'            => $dranap,
			'DRAJAL'            => $drajal,
			'NORUJUK'           => $nokunjungan,
			'TGLRUJUK'          => $tglrujuk,
			'VDIAG'             => $diagnosa,
			'CATATAN'           => $catatan,
			'VREADRUJ'          => $readonlyruj,
			'VPOLY'             => $cmb,
			'VDIS'              => 'none',
			'DID'               => $did,

			'SID'         => MYSID
		));

		$this->tpl =& $tpl;
	}
        
        
        
        
         function _xrequestSEP($url, $hashsignature, $uid, $timestmp, $data){

            // Genarate SEP
            $session = curl_init($url);
            $arrheader =   array(
              'X-cons-id: '.$uid,
              'X-timestamp: '.$timestmp,
              'X-signature: '.$hashsignature,
              'Accept: application/xml',
              //         'Content-Type: text/xml',
              'Application/x‐www‐form‐urlencoded',
              'Content-length: '.strlen($data)
            );

            curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
            curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
            curl_setopt($session, CURLOPT_POST, 1);
            curl_setopt($session, CURLOPT_POSTFIELDS, $data);
            curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

            $response = curl_exec($session);
            return $response;
         }
 
     function sub_get_sep($base){
        
        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        

        if($this->get_var('jp')==1){

          if($this->get_var('nmkelas') == '1')
          {
            $kelasnya   = 1;
          }
          else if($this->get_var('nmkelas') == '2'){
            $kelasnya   = 2;
          }
          else{
            $kelasnya   = 3;
          }

        }
        else
        {
          $kelasnya   = 3;
        }
				
				$tglrujuk = $this->get_var('tgl_rujukan');
				$ppk_pelayanan = $this->get_var('perujuk_rs');
				if(trim($this->get_var('no_rujukan')) == '' && $tglrujuk != '' && $ppk_pelayanan != '') {
					$rujukan_auto = true;
					
					$urutan_rujukan = $base->dbGetOne("SELECT coalesce((max(a.urutan)::INTEGER+1),1) 
																						 FROM bpjs_no_rujukan a 
																						 WHERE a.faskes_perujuk='$ppk_pelayanan'
																								AND to_char(a.tanggal_rujukan, 'YYYYMM')=to_char(date('$tglrujuk'), 'YYYYMM')
																					 ");
					$arr_tglrujuk = explode('-',$tglrujuk);
					$no_rujukan = $ppk_pelayanan; //ppk pelayanan
					$no_rujukan .= $arr_tglrujuk[1]; //bln rujukan
					$no_rujukan .= substr($arr_tglrujuk[0],2); //tahun rujukan
					$no_rujukan .= 'X'.str_pad($urutan_rujukan,6,0,STR_PAD_LEFT); //urutan rujukan
				} else {
					$rujukan_auto = false;
					
					$no_rujukan = $this->get_var('no_rujukan');
				}

        $new_rujukan    = array(
          'asalRujukan'         => '"'.$this->get_var('asalrujukan').'"',
          'tglRujukan'          => $tglrujuk,
          'noRujukan'           => '"'.$no_rujukan.'"',
          'ppkRujukan'          => $ppk_pelayanan,
        );

        $new_poli       = array(
          'tujuan'          => $this->get_var('poly'),
          'eksekutif'       => $this->get_var('eksekutif'),
        );

        $new_cob       = array(
          'cob'             => $this->get_var('cob'),
        );

        $new_katarak      = array(
          'katarak'             => $this->get_var('katarak'),
        );

        $new_jaminan   = array(
          'lakaLantas' => $this->get_var('lakalantas'),
          'penjamin'   => array(
                              'penjamin'     => str_replace('0,','',$this->get_var('penjamin')),
                              'tglKejadian'  => ($this->get_var('lakalantas')==0) ? '' : $this->get_var('tgl_kejadian'),
                              'keterangan'   => $this->get_var('keterangan'),
                              'suplesi'      => array(
                                                    'suplesi'      => $this->get_var('suplesi'),
                                                    'noSepSuplesi' => $this->get_var('no_suplesi'),
                                                    'lokasiLaka'   => array(
                                                                          'kdPropinsi'  => $this->get_var('provinsi'),
                                                                          'kdKabupaten' => $this->get_var('kabupaten'),
                                                                          'kdKecamatan' => $this->get_var('kecamatan'),                                                        
                                                                      )
                                                ),
                        ),
        );

				//no surat kontrol auto generate ketika create SEP
				//reset ke 1 per bulannya
				$noskdp = trim($this->get_var('noskdp'));
				$tgl_nomor = date('Y-m-d');
				$get_no_kontrol = $base->dbGetOne("SELECT coalesce((max(no_kontrol)::INTEGER+1),1) FROM surat_kontrol_patient WHERE to_char(tanggal_nomor, 'YYYYMM')=to_char(date('$tgl_nomor'), 'YYYYMM') ");
				$no_skdp = str_pad($get_no_kontrol, 6, 0, STR_PAD_LEFT);
				$no_skdp = ( $noskdp == '' ) ? $no_skdp : $noskdp;
				
        $new_skdp      = array(
          'noSurat'   => $no_skdp,
          'kodeDPJP'  => $this->get_var('kodeDPJP'),
        );
        
        $data = array (
                'request'     => array(
                        't_sep'  => array(
                                    'noKartu'         => $this->get_var('nokartu'),
                                    'tglSep'          => $this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00",
                                    'ppkPelayanan'    => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                                    'jnsPelayanan'    => $this->get_var('jp'),
                                    'klsRawat'        => '"'.$kelasnya.'"',
                                    'noMR'            => $this->get_medical_record_id($this->get_var('pid')),
                                    'rujukan'         => $new_rujukan,
                                    'catatan'         => $this->get_var('catatan'),
                                    'diagAwal'        => $this->get_var('diagnosa'),
                                    'poli'            => $new_poli,
                                    'cob'             => $new_cob,
                                    'katarak'         => $new_katarak,
                                    'jaminan'         => $new_jaminan,
                                    'skdp'            => $new_skdp ,
                                    'noTelp'          => $this->get_var('notelp'),
                                    'user'            => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                                    'prolprb'         => $this->get_var('prolprb'),
                          )
                  )
        );

        $datasim = array (
                'request'     => array(
                        't_sep'  => array(
                                    'noKartu'         => $this->get_var('nokartu'),
                                    'tglSep'          => $this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00",
                                    'ppkPelayanan'    => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                                    'jnsPelayanan'    => $this->get_var('jp'),
                                    'klsRawat'        => '"'.$kelasnya.'"',
                                    'noMR'            => $this->get_medical_record_id($this->get_var('pid')),
                                    'rujukan'         => $new_rujukan,
                                    'catatan'         => $this->get_var('catatan'),
                                    'diagAwal'        => $this->get_var('diagnosa'),
                                    'poli'            => $new_poli,
                                    'cob'             => $new_cob,
                                    'katarak'         => $new_katarak,
                                    'jaminan'         => $new_jaminan,
                                    'skdp'            => $new_skdp ,
                                    'noTelp'          => $this->get_var('notelp'),
                                    'user'            => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                                    'prolprb'         => $this->get_var('prolprb'),
                          )
                  )
        );


        //$this->myprint_r($data);
        //die('DEBUG');

        $datasimpan = json_encode($data);
        $data = json_encode($data);

        $url            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
        $data           = str_replace('\n','',$data);
        $data           = str_replace('\"','',$data);

        $response       = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
        $data_peserta   = json_decode($response, true);
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];

        if($response==''){
          die($response);
        }

        $data_peserta   = json_decode($response, true);
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];
        $sep            = $data_peserta['response']['sep']['noSep'];
        if($codestatus!=200)
        {
          $data2        = array();
          $data2[]      = $codestatus;
          $data2[]      = $message;
          $data2[]      = $sep;

          $arr  = array(
            'hasil'                 => '0',
            'codestatus'            => $codestatus,
            'message'               => $message,
            'sep'                   => $sep,
          );
        }else
        {
          $data2        = array();
          $data2[]      = $codestatus;
          $data2[]      = $message;
          $data2[]      = $sep;
          $arr  = array(
            'hasil'                 => '1',
            'codestatus'            => $codestatus,
            'message'               => $message,
            'sep'                   => $sep,
          );
          //print_r($response); 
			
					//insert history surat kontrol yg auto generate
					if($no_skdp !='' && $noskdp == '') {
						$rec_sk = array();
						$rec_sk['no_kontrol'] = $no_skdp;
						$rec_sk['tanggal_nomor'] = $tgl_nomor;
						$rec_sk['no_sep'] = $sep;
						$rec_sk['no_kartu'] = $data_peserta['response']['sep']['peserta']['noKartu'];
						$rec_sk['nama_pasien'] = $data_peserta['response']['sep']['peserta']['nama'];
						$rec_sk['create_id'] = $this->S['userdata']->pid;
						
						$rs_skdp = $base->dbQuery("SELECT * FROM surat_kontrol_patient WHERE 1 = 2");
						$sqli_skdp = $base->db->GetInsertSQL($rs_skdp, $rec_sk);
						$ok_bpjs = $base->dbQuery($sqli_skdp);
					}
					
					if($rujukan_auto) {
						$rec_no_rujuk = array();
						if ($this->get_var('jp') == '2') {
							$pelayanan = ($this->get_var('poly') == 'IGD') ? 3 : 2;
						} else {
							$pelayanan = 1;
						}
						
						$rec_no_rujuk['no_rujukan'] = $no_rujukan;
						$rec_no_rujuk['faskes_perujuk'] = $ppk_pelayanan;
						$rec_no_rujuk['tanggal_rujukan'] = $tglrujuk;
						$rec_no_rujuk['urutan'] = $urutan_rujukan;
						$rec_no_rujuk['no_kartu'] = $data_peserta['response']['sep']['peserta']['noKartu'];
						$rec_no_rujuk['nama_pasien'] = $data_peserta['response']['sep']['peserta']['nama'];
						$rec_no_rujuk['no_sep'] = $sep;
						$rec_no_rujuk['pelayanan'] = $pelayanan;
						$rec_no_rujuk['create_id'] = $this->S['userdata']->pid;
						
						$rs_no_rujuk = $base->dbQuery("SELECT * FROM bpjs_no_rujukan WHERE 1 = 2");
						$sqli_no_rujuk = $base->db->GetInsertSQL($rs_no_rujuk, $rec_no_rujuk);
						$ok_bpjs = $base->dbQuery($sqli_no_rujuk);
					}
        }

        $data = json_encode($data2);

        UNSET($this->S['session_bpjs_new'][$pid]);
        $datax[$this->get_var('pid')] = $datasimpan;
        $this->S['session_bpjs_new'] = $datax;
							
				//bikin session response
        if($this->S['session_bpjs_response'][$pid] != NULL)UNSET($this->S['session_bpjs_response'][$pid]);
				if(!empty($data_peserta['response'])) {
					foreach($data_peserta['response'] as $key => $val) {
						 $data_peserta2['sep_vclaim_1.1'] = $val;
					}
					$datax2[$this->get_var('pid')] = json_encode($data_peserta2);
						} else {
					$datax2 = array();
				}
        $this->S['session_bpjs_response'] = $datax2;	

        die($data);

        die(json_encode($arr));

      }


     function sub_get_sep___originaleinasis($base){
        
    $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
    $timestmp = time();
    $str = $uid."&".$timestmp;
    $secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
    $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
        
        if($this->get_var('jp')==1){
            if($this->get_var('nmkelas') == '1'){
                
                $kelasnya   = 1;
            }else if($this->get_var('nmkelas') == '2'){
                $kelasnya   = 2;
            }else{
                $kelasnya   = 3;
            }
            
        }else{
           $kelasnya    = 3;
        }

         $data = "<request>
                    <data>
                        <t_sep>
                            <noKartu>".$this->get_var('nokartu')."</noKartu>
                            <tglSep>".$this->get_var('tgl_sep',date('Y-m-d'))." 00:00:00</tglSep>
                            <tglRujukan>".$this->get_var('tgl_rujukan')." 00:00:00</tglRujukan>
                            <noRujukan>".$this->get_var('no_rujukan')."</noRujukan>
                            <ppkRujukan>".$this->get_var('perujuk_rs')."</ppkRujukan>
                            <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            <jnsPelayanan>".$this->get_var('jp')."</jnsPelayanan>
                            <catatan> bridging :: ".$this->get_var('catatan')."</catatan>
                            <diagAwal>".$this->get_var('diagnosa')."</diagAwal>
                            <poliTujuan>".$this->get_var('poly')."</poliTujuan>
                            <klsRawat>".$kelasnya."</klsRawat>
                            <lakaLantas>2</lakaLantas>
                            <user>".$base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid)."</user>
                            <noMr>".$this->get_medical_record_id($this->get_var('pid'))."</noMr>
                        </t_sep>
                    </data>
                </request>";

                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
                $response    = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
                $data_peserta  = json_decode($response, true);
                $codestatus     = $data_peserta['metadata']['code'];
                $message        = $data_peserta['metadata']['message'];


                if($response==''){
                    die($response);
                }

                $data_peserta   = json_decode($response, true);
                $codestatus     = $data_peserta['metadata']['code'];
                $message        = $data_peserta['metadata']['message'];
                $sep            = $data_peserta['response'];
              if($codestatus!=200){
                $pesan = 'gagal';
                die('gagal!! '.$sep." ".$message);
              }else{
                $pesan ='';
                    if($sep=='Invalid Signature'){
                        die('gagal!! '.$sep." ".$message);
                      }

                    if($sep==''){
                  //      die('gagal');
                      }
                    
        // ADDING SESSION KEPESERTAAN BPJS
        $data[$this->get_var('pid')]                      = $sep;
        $this->S['bpjs_sep_sess']                         = $data;
        // END SESSION KEPESERTAAN BPJS

           //print_r($response); 
                die($sep);
              }
        }

    
         function sub_get_sep_manual($base){
          $tanpa_verifikasi     = $this->get_var('tanpa_verifikasi');  
          $koders       = $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
          $bulan        = date('m');
          $tahun        = date('y');
          $sequence     = sprintf('%06s',$base->dbGetOne("select nextval('manual_sep')"));
          
          
          if($tanpa_verifikasi=='ya'){
          $sep          = $koders.$bulan.$tahun.'8'.$sequence;    
          }else{
          $sep          = $koders.$bulan.$tahun.'5'.$sequence;    
          }
    
          die($sep);
        }
				
	function sub_bpjs_faskes_auto($base) {
		$cari					= trim($this->get_var('q'));
		$asalrujukan	= $this->get_var('asalrujukan');

		if ($cari !=''){
			$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			$completeurl = "$uri"."referensi/faskes/".rawurlencode($cari).'/'.$asalrujukan;

			$response = $this->_send_request_faskes($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			
			$decode = json_decode($response, true);
			$bpjs_ref  =  $decode['response']['faskes'];

			if (is_array($bpjs_ref))
			{
				foreach ($bpjs_ref as $i => $data_ref )
				{
					$faskes_nama = str_replace("'", "`", $data_ref['nama']);
					$faskes_kode = $data_ref['kode'];
					
					echo ($faskes_nama.'|'.$faskes_kode."\n");
				}
			}
		}
		
		die();
	}
	
	function sub_bpjs_dpjp_auto($base) {
		$cari = trim($this->get_var('q'));
		
		if ($cari !=''){
			// start search dokter dpjp
			if(!isset($this->S['bpjs_dpjp']['sql']) || ($this->S['bpjs_dpjp']['jumlah']) <=1 ) {
				$tipe_pelayanan = 1; // 1. Rawat Inap, 2. Rawat Jalan
				$tgl_pelayanan = date('Y-m-d');
				$kode_spesialis = 'ALL';
				
				$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
				$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
				$url_get_dokter_dpjp = $uri."referensi/dokter/pelayanan/{$tipe_pelayanan}/tglPelayanan/{$tgl_pelayanan}/Spesialis/{$kode_spesialis}";
				
				$dokter_dpjp = $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid);

				//create SQL dokternya
				$sql_dpjp = "SELECT ''::TEXT AS dok_name, 0  AS dok_id";
				$jml_dpjp = 1;
				if(count($dokter_dpjp) > 0) {
					foreach ($dokter_dpjp as $key => $value) {
						$sql_dpjp .= " UNION SELECT '{$value['nama']}' AS dok_name , {$value['kode']} AS dok_id";
						$jml_dpjp++;
					}
				}
				
				$this->S['bpjs_dpjp']['sql'] = $sql_dpjp;
				$this->S['bpjs_dpjp']['jumlah'] = $jml_dpjp;
			} else {
				$sql_dpjp = $this->S['bpjs_dpjp']['sql'];
			}
			
			$sql = "select * from (
								$sql_dpjp
							) x 
							where 1=1 and x.dok_name ilike '%$cari%'
							order by x.dok_name";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);
			
			while(!$rs->EOF) {
				echo ($rs->fields['dok_name'].'|'.$rs->fields['dok_id']."\n");
				$rs->moveNext();
			}
			
			// end search dokter dpjp
		}
		die();
	}
	
	//B : referensi diagnosa bpjs 
	function _send_request_diagnosa($url, $hashsignature, $uid, $timestmp){
		$session = curl_init($url);
		$arrheader =  array(
			'X-cons-id: '.$uid,
			'X-timestamp: '.$timestmp,
			'X-signature: '.$hashsignature,
			'Accept: application/xml'
		);
		
		curl_setopt($session, CURLOPT_VERBOSE, 0);
		curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
		curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
		curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
		curl_setopt($session , CURLOPT_POSTFIELDS,$data);
		curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
		$response = curl_exec($session);
		return $response;
	}
	
	function _cari_diagnosa_bpjs($base,$cari){
		if ($cari !=''){
			$cari = trim($cari);
			$uid          = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
			$timestmp     = time();
			$str          = $uid."&".$timestmp;
			$uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			$completeurl	= "$uri"."referensi/diagnosa/".rawurlencode($cari);
			
			$response = $this->_send_request_diagnosa($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			
			$decode = json_decode($response, true);
			$icd_data  =  $decode['response'];
			
			return $icd_data;
		}
	}
	
	function sub_bpjs_diagnosa_auto($base){
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			$icd_data  =  $this->_cari_diagnosa_bpjs($base,$cari);
			
			if (is_array($icd_data)){
				foreach ($icd_data['diagnosa'] as $i => $dataicd ){
					$icd_code = $dataicd['kode'];
					$icd_name = str_replace("'","`",$dataicd['nama']);
					
					echo ($icd_name.'|'.$icd_code."\n");
				}
			}
		}
		
		die();
	}

	function sub_bpjs_diagnosa_search($base){
		$tpl        = $base->_get_tpl("bpjs/bpjs_diagnosa_search.html");
		$cari       = $this->get_var('cari');
		$data       = '';

		if ($cari !=''){
			$icd_data  =  $this->_cari_diagnosa_bpjs($base,$cari);

			if (is_array($icd_data)){
				foreach ($icd_data['diagnosa'] as $i => $dataicd ){
					$icd_name = str_replace("'","`",$dataicd['nama']);
					$pilih    = '<input type="button" class="btn btn-default" name="button" value="Pilih" onclick= "pilih(\''.$dataicd['kode'].'\',\''.$icd_name.'\')"; />';
					$data     .="<tr>
												<td>".$dataicd['kode']."</td>
												<td>".$icd_name."</td>
												<td>".$pilih."</td>
											 </tr>";

				}
			}
		}
		/*
		echo '<pre>';
		print_r($faskes_data);
		echo '</pre>';
		*/

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));
		
		$this->tpl =& $tpl;
	}
	//E : referensi diagnosa bpjs
	
	//B : referensi poli bpjs
	function _cari_poli_bpjs($base,$cari) {
		if($cari!='') {
			$cari = trim($cari);
			$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			$completeurl = "$uri"."referensi/poli/".rawurlencode($cari);

			$response = $this->_send_request_diagnosa($completeurl, $this->HashBPJS($base), $uid, $timestmp);

			$decode = json_decode($response, true);
			$poly_data  =  $decode['response'];
			
			return $poly_data;
		}
	}
	
	function sub_bpjs_poli_auto($base) {
		$cari = trim($this->get_var('q'));
		if ($cari !=''){
			$poly_data  =  $this->_cari_poli_bpjs($base,$cari);
			
			if (is_array($poly_data)){
				foreach ($poly_data['poli'] as $i => $datapoly ){
					$kode_poli = $datapoly['kode'];
					$nama_poli = $datapoly['nama'];
					
					echo ($nama_poli.'|'.$kode_poli."\n");
				}
			}
		}
		
		die();
	}

	function sub_bpjs_poly_search($base) {
		$tpl        = $base->_get_tpl("bpjs/bpjs_poly_search.html");
		$cari       = $this->get_var('cari');
		$data       = '';

		if ($cari !=''){
			$poly_data  =  $this->_cari_poli_bpjs($base,$cari);
			
			if (is_array($poly_data)){
				foreach ($poly_data['poli'] as $i => $datapoly ){
					$pilih    = '<input type="button" class="btn btn-default" name="button" value="Pilih" onclick= "pilih(\''.$datapoly['kode'].'\',\''.$datapoly['nama'].'\')"; />';
					$data     .="<tr>
												<td>".$datapoly['kode']."</td>
												<td>".$datapoly['nama']."</td>
												<td>".$pilih."</td>
											 </tr>";
				}
			}
		}

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));
		
		$this->tpl =& $tpl;
	}
	
	function _send_request_poly($url, $hashsignature, $uid, $timestmp){
		$session = curl_init($url);
		$arrheader =  array(
			'X-cons-id: '.$uid,
			'X-timestamp: '.$timestmp,
			'X-signature: '.$hashsignature,
			'Accept: application/xml'
		);
		
		curl_setopt($session, CURLOPT_VERBOSE, 0);
		curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
		curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
		curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
		curl_setopt($session , CURLOPT_POSTFIELDS,$data);
		$response = curl_exec($session);
		return $response;
	}
	//E : referensi poli bpjs
	
	//B : referensi poli faskes
	function _cari_faskes($base,$kode_faskes,$asal_faskes = 1, $bycode = true) {
		$res = array();
		if($kode_faskes != '') {
			if($bycode) { //cari by kode faskes [defaul]
				$kode_faskes = str_pad($kode_faskes,8,0,STR_PAD_LEFT);
			} else { //cari by nama lengkap faskes 
				$kode_faskes = trim($kode_faskes);
			}
			
			// var_dump($kode_faskes);
			$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			$completeurl = "$uri"."referensi/faskes/".rawurlencode($kode_faskes).'/'.$asal_faskes;
			
			$response = $this->_send_request_faskes($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			$decode = json_decode($response, true);
			
			if($asal_faskes <= 2) {
				if($decode['metaData']['code'] != '200') {
					$asal_faskes ++;
					$res = $this->_cari_faskes($base,$kode_faskes,$asal_faskes,$bycode);
				} else if($decode['metaData']['code'] == '200'){
					// $this->myprint_r($decode);
					$res['asal_faskes'] = $asal_faskes;
					$res['kode_faskes'] = $decode['response']['faskes'][0]['kode'];
					$res['nama_faskes'] = $decode['response']['faskes'][0]['nama'];
					// $this->myprint_r($res);
				}
			}
		}
		return $res;
	}

	function sub_get_faskes_bpjs($base){
		$kode_faskes = $this->get_var('kode_faskes');
		$bycode = ($this->get_var('bycode') == 'f') ? false : true;
		
		if($kode_faskes != '') {
			$data_faskes = $this->_cari_faskes($base,$kode_faskes,1, $bycode);
			
			$res_data_faskes = json_encode($data_faskes);
			
			die ($res_data_faskes);
		}
	}
	
	function sub_faskes_bpjs($base){
		$tpl        = $base->_get_tpl("bpjs/faskes_bpjs.html");
		$cari       = $this->get_var('cari');
		$asalrujukan       = $this->get_var('asalrujukan');
		$data       = '';

		if ($cari !=''){
			$uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
			$timestmp   = time();
			$str        = $uid."&".$timestmp;
			$method     = $this->get_var('method');
			$cari       = $this->get_var('cari');
			$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");


			$completeurl = "$uri"."referensi/faskes/".rawurlencode($cari).'/'.$asalrujukan;

			//echo $completeurl;

			$response = $this->_send_request_faskes($completeurl, $this->HashBPJS($base), $uid, $timestmp);

			//echo $response;

			$decode = json_decode($response, true);
			$bpjs_ref  =  $decode['response']['faskes'];

			if (is_array($bpjs_ref))
			{
				foreach ($bpjs_ref as $i => $data_ref )
				{
					$data_ref['nama'] = str_replace("'", "\'", $data_ref['nama']);

					$pilih    = '<input class="btn btn-default" type="button" name="button" value="Pilih" onclick= "pilih(\''.$data_ref['kode'].'\',\''.$data_ref['nama'].'\')"; />';
					$data     .="<tr>
												<td>".$data_ref['kode']."</td>
												<td>".$data_ref['nama']."</td>
												<td>".$pilih."</td>
											 </tr>";
				}
			}
		}

		/*
			echo '<pre>';
			print_r($decode);
			echo '</pre>';
		*/

		$tpl->Assign(array(
			'CARI'              => $cari,
			'DATA'              => $data,
		));

		$this->tpl =& $tpl;
	}


	function _send_request_faskes($url, $hashsignature, $uid, $timestmp){
		$session = curl_init($url);
		$arrheader =  array(
			'X-cons-id: '.$uid,
			'X-timestamp: '.$timestmp,
			'X-signature: '.$hashsignature,
			'Accept: application/xml'
			);
						
		curl_setopt($session, CURLOPT_VERBOSE, 0);
		curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
		curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
		curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
		curl_setopt($session , CURLOPT_POSTFIELDS,$data);
		curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
		curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
		$response = curl_exec($session);
		return $response;

	}
	//E : referensi poli faskes

            function sub_cari_perujuk_rs($base){


                $tpl        = $base->_get_tpl("bpjs/cari_perujuk_bpjs.html");
                $tpl->defineDynamicBlock('row');
                $cari       = $this->get_var('cari');
                
                if($cari !=''){
                    $addsql     = " WHERE upper(nama_ppk) LIKE UPPER('%".$cari."%') or  upper(kode_ppk) LIKE UPPER('%".$cari."%')";
                }
                
                $sql        = "SELECT * FROM ppk_perujuk $addsql";
        
                
              foreach($this->P as $k => $v)
              {
                $add_link .= "&".$k."=".$v;
              } 
                  
              foreach($this->Q as $k => $v)
              {
                if($k!='row' && $k!='mod' && $k!='cmd')
                $add_link .= "&".$k."=".$v;
              } 
                  
              $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
              global $QUERY_STRING;
              $QUERY_STRING = $link; 
              $p = new TeraNavbar($base);
              $p->show_page_num=false;
              $rs = $p->Execute($sql,'25','25');
              $l = "";
              $links = $p->getlinks("all", "on");
              for ($y = 0; $y < count($links); $y++)
              {
                 $l .= $links[$y] . "&nbsp;&nbsp;";
              }
              $tpl->assign('PREVNEXT',$l);
            
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  ));
        
        
            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }
          while (!$rs->EOF)
            {
                if($rs->fields['alamat_ppk']!=''){
                    $alamat     = '<span style="font-size:.9em; margin-top:0; color:gray"> | '.$rs->fields['alamat_ppk'].'</span>';
                }else{
                    $alamat     = '';
                }
                 
              $tpl->assignDynamic('row', array(
                        'VKODE'             => str_replace('.','',$rs->fields['kode_ppk']),
                        'VNAMA'             => $rs->fields['nama_ppk'],
                        'VALAMAT'             => $alamat,
                        'KDKC'             => $rs->fields['kdkc'],
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }
        
        
                $this->tpl =& $tpl;
            }


            function sub_search_diagnosa($base) /*{{{*/
            {
              $q   = $this->get_var('q');
              
              $sql = "SELECT kode,nama FROM ICD10 
                  AND lower(nama) LIKE lower('%$q%') OR lower(kode) LIKE lower('%$q%')";

              $rs  = $base->dbQuery($sql);
              while(!$rs->EOF)
              {    
               //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
                //if ($pos!== false) {
                  echo $rs->fields['kode'].'|'.$rs->fields['nama']."\n";        
               //}
                $rs->moveNext();
              }
              
              die();
              
            }/*}}}*/
        
            function sub_cari_diagnosa($base){
                $tpl        = $base->_get_tpl("bpjs/cari_diagnosa.html");
                $tpl->defineDynamicBlock('row');
                $cari       = $this->get_var('cari');
                
                if($cari !=''){
                    $addsql     = " WHERE  upper(replace(kode,'.','')) LIKE UPPER('%".$cari."%') or  upper(nama) LIKE UPPER('%".$cari."%')";
                }
                
                $sql        = "SELECT * FROM ICD10  $addsql";
        
                
              foreach($this->P as $k => $v)
              {
                $add_link .= "&".$k."=".$v;
              } 
                  
              foreach($this->Q as $k => $v)
              {
                if($k!='row' && $k!='mod' && $k!='cmd')
                $add_link .= "&".$k."=".$v;
              } 
                  
              $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
              global $QUERY_STRING;
              $QUERY_STRING = $link; 
              $p = new TeraNavbar($base);
              $p->show_page_num=false;
              $rs = $p->Execute($sql,'25','25');
              $l = "";
              $links = $p->getlinks("all", "on");
              for ($y = 0; $y < count($links); $y++)
              {
                 $l .= $links[$y] . "&nbsp;&nbsp;";
              }
              $tpl->assign('PREVNEXT',$l);
            
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  ));
        
        
            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=3 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }
          while (!$rs->EOF)
            {
                 
              $tpl->assignDynamic('row', array(
                        'VKODE'             => $rs->fields['kode'],//str_replace('.','',$rs->fields['kode']),
                        'VNAMA'             => $rs->fields['nama'],
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }
        
        
                $this->tpl =& $tpl;
            }
        
        
            function sub_cari_pasien_baru($base){
                $tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_baru.html");
                $cari       = $this->get_var('cari');
                $pid        = $this->get_var('pid');        
        
                $tpl->Assign(array(
                  'CARI'              => $cari,
                  'NAMAPESERTA'       => '-',
                  'NOKARTU'           => '-',
                  'NMJNSPESERTA'      => '-',
                  'NMKELAS'           => '-',
                  'KDKELAS'           => '-',
                  'NIK'               => '-',
                  'SEX'               => '-',
                  'TLAHIR'            => '-',
                  'SEP'               => '-',
                  'DISPLAY'           => 'none',
                  'DISPLAY2'          => 'none',
                  ));
        
                $this->tpl =& $tpl;
        }
        
        function sub_data_bpjs_baru($base){
            
            $tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs.html");
            $cari       = $this->get_var('cari');
            $pid        = $this->get_var('pid');        
            $sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
            $rs_pasien  = $base->dbQuery($sqlpasien);
            $SEP        = ''.//$this->get_sep($base);
          $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp   = time();
          $str        = $uid."&".$timestmp;
            $method     = $this->get_var('method');
            $cari       = $this->get_var('cari');
            
            
          $uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $completeurl = "$uri".$method."/".$cari;
            
          $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
            if(!$response){
                die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
            }
            
          $sml = new SimpleXMLElement($response);
            
            
            if($method=='peserta/nik'){
                      $noKartu = $sml->response->list->peserta->noKartu;
                      $namaPeserta = $sml->response->list->peserta->nama;
                      $nmJenisPeserta = $sml->response->list->peserta->jenisPeserta->nmJenisPeserta;
                      $nmKelas = $sml->response->list->peserta->kelasTanggungan->nmKelas;
                      $kdKelas = $sml->response->list->peserta->kdKelas;
                      $nik     = $sml->response->list->peserta->nik;
                      $sex     = $sml->response->list->peserta->sex;
                      $tglLahir = $sml->response->list->peserta->tglLahir;
                      $kdProvider = $sml->response->list->peserta->provUmum->kdProvider;
                      $nmProvider = $sml->response->list->peserta->provUmum->nmProvider;
            }else{
                      $noKartu = $sml->response->peserta->noKartu;
                      $namaPeserta = $sml->response->peserta->nama;
                      $nmJenisPeserta = $sml->response->peserta->jenisPeserta->nmJenisPeserta;
                      $nmKelas  = $sml->response->peserta->kelasTanggungan->nmKelas;
                      $kdKelas  = $sml->response->peserta->kdKelas;
                      $nik      = $sml->response->peserta->nik;
                      $sex      = $sml->response->peserta->sex;
                      $tglLahir = $sml->response->peserta->tglLahir;
                      $kdProvider = $sml->response->peserta->provUmum->kdProvider;
                      $nmProvider = $sml->response->peserta->provUmum->nmProvider;
            }
          $codestatus = $sml->metadata->code;
        
        
          $varsml =  print_r($sml,true);
        
        //echo '<pre>';
        //print_r($varsml);
        //echo '</pre>';
        
            if($noKartu!=''){
                $display        = '';
                $display2       = '';
            }else{
                $display        = 'none';
                $display2       = 'none';
            }
            
            if($rs_pasien->fields['nat_id_nr'] == $nik ){
                $onclick    = "";
            }else if($nik==''){
                $onclick    = "";
            }else{
                $onclick    = "alert('Nomor KTP Tidak Sesuai');return false;";
            }
        
        
        
            $sql_cb = "select name_formal,bpjs_dept_code from department order by name_formal asc";
            $rs_cb = $base->dbquery($sql_cb);
            
            $cmb = $rs_cb->getmenu2('poly','',true,false,0,'class="textbox" id="poly"');        
        
                $tpl->Assign(array(
                  'VPASIEN'           => $rs_pasien->fields['name_real'],
                  'VKTP'              => $rs_pasien->fields['nat_id_nr'],
                  'CARI'              => $cari,
                  'PID'               => $this->get_var('pid'),
                  'NAMAPESERTA'       => $namaPeserta,
                  'NOKARTU'           => $noKartu,
                  'NMJNSPESERTA'      => $nmJenisPeserta,
                  'NMKELAS'           => $nmKelas,
                  'KDKELAS'           => $kdKelas,
                  'KDPROV'            => $kdProvider,
                  'NMPROV'            => $nmProvider, 
                  'VTGLLAHIR'         => $tglLahir,
                  'NIK'               => $nik,
                  'SEX'               => $sex,
                  'TLAHIR'            => $tglLahir,
                  'DISPLAY'           => $display,
                  'DISPLAY2'          => $display2,
                  'ONCLICK'           => $onclick,
                  'VPOLY'             => $cmb,
                  'VPENJAMIN'         => $cbo_firm
                  ));
        
        
                $this->tpl =& $tpl;
        }

        function sub_update_ktp($base){
            $tpl        = $base->_get_tpl("bpjs/update_ktp.html");
            $pid        = $this->get_var('pid');
            $tpl->Assign(array(
              'PID'               => $pid,
              'VNAMAPASIEN'       => $base->dbgetOne("SELECT name_real FROM person WHERE pid=".$pid),
              'VKTP'              => $base->dbgetOne("SELECT nat_id_nr FROM person WHERE pid=".$pid),
              ));
            $this->tpl =& $tpl;
        }
        
        function sub_update_ktp_act($base){
            $pid        = $this->get_var('pid');
            $ktp        = $this->get_var('ktp');
            
            $sql        = "UPDATE person SET nat_id_nr='".$ktp."' WHERE pid=".$pid;
            $ok         = $base->dbquery($sql);
            
            if($ok){
            die("<script>
                    window.opener.document.getElementById('vktp').value='".$ktp."';
                    window.opener.document.getElementById('ktpnya').innerHTML='".$ktp."';
                    window.close();</script>");
                
            }
        }
    

          function _xml_to_array_list_sep($myxml) 
          {   
            $myxml = str_replace('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',"",$myxml);
            $xml = new DOMDocument();
            $xml->loadXML($myxml);  
            $xmlArray = $this->_xml_to_array_process($xml);
                $xmlArray  = $xmlArray['result']['response']['list']['sep'];
        
            return $xmlArray;
          }
          
            
            
          function _xml_to_array($myxml) 
          {   
            $myxml = str_replace('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',"",$myxml);
            $xml = new DOMDocument();
            $xml->loadXML($myxml);  
            $xmlArray = $this->_xml_to_array_process($xml);
            //    
                $method = $this->get_var('method');
            
            if($method=='rujukan/tglrujuk'){
                $xmlArray  = $xmlArray['result']['response']['list']['rujukLanjut'];
            }else{
                $xmlArray  = $xmlArray['result']['response'];
            }
            return $xmlArray;
          }
          
          function _xml_to_array_process($root) 
          {
            $result = array();
          
            if ($root->hasAttributes()) {
              $attrs = $root->attributes;
              foreach ($attrs as $attr) {
                $result[$attr->name] = trim($attr->value);
              }
            }
          
            if ($root->hasChildNodes()) {
              $children = $root->childNodes;
              if ($children->length == 1) {
                $child = $children->item(0);
                if ($child->nodeType == XML_TEXT_NODE) {
                  $result['_value'] = trim($child->nodeValue);
                  return count($result) == 1 ? $result['_value'] : $result;
                }
              }
              $groups = array();
              foreach ($children as $child) {
                if (!isset($result[$child->nodeName])) 
                {           
                  if($child->nodeName!='#text')
                  {
                    //$use_node = str_replace("ns1:","",$child->nodeName);
                    $use_node = trim($child->nodeName);
                    $result[$use_node] = $this->_xml_to_array_process($child);
                  }
                } else {      
                  //$use_node = str_replace("ns1:","",$child->nodeName);  
                  $use_node = trim($child->nodeName);       
                  if (!isset($groups[$use_node])) {
                      $result[$use_node] = array($result[$use_node]);
                      $groups[$use_node] = 1;
                  }       
                  $result[$use_node][] = $this->_xml_to_array_process($child);
                }
              }
            }
          
            return $result;
          }
            
            
      function sub_ttonline($base){
                    
      header("Content-type: application/xml");
    
            $sql        = "SELECT a.kode_tt_online,a.hcid, 
                    a.class_name,
                    (SELECT COUNT(b.hrid) 
                      FROM hotel_room b 
                      WHERE b.hcid=a.hcid 
                      AND b.is_temporary_closed='f' 
                      AND b.is_del='f'
                    ) AS jml_room,
                    (SELECT COUNT(c.hbid) 
                      FROM hotel_bed c,hotel_room d 
                      WHERE c.hrid=d.hrid 
                      AND d.hcid=a.hcid 
                      AND c.is_del='f'
                    ) AS jml_bed,
                    a.description,
                    (b.dcccode || '  ' || b.dccname) as dccname ,
                    COALESCE((SELECT c.tarif FROM hotel_tarif c WHERE a.hcid=c.hcid and c.fgid=1  LIMIT 1),0) as tarif
                  FROM hotel_class a 
                  LEFT JOIN dept_cost_center b ON a.dccid=b.dccid
                  --WHERE a.is_temp_closed='f' 
                  WHERE a.hcid <> 79 AND a.kode_tt_online NOTNULL
                  ORDER BY a.hcid";
            $rs         = $base->dbQuery($sql);
    
        
            $data   = "";
          while (!$rs->EOF)
            {
        
        
        $terpakai   = $base->dbGetOne("SELECT COUNT(regpid)
                                         FROM regpatient
                                         WHERE current_bed_nr IN (select hbid from vhotel_allbed where hcid = ".$rs->fields['hcid'].")
                                         AND is_discharged='f'");
         
            $data .= '<data>
                            <kelas>'.$rs->fields['kode_tt_online'].'</kelas>
                            <typepasien>0000</typepasien>
                            <total>'.$rs->fields['jml_bed'].'</total>
                            <terpakai>'.$terpakai.'</terpakai>
                            <update>'.date('Y-m-d H:i:s').'</update>
                  </data>';
              $rs->moveNext();
            }
        
        
          $content = '<TempatTidurOnline xmlns="'.$kcfg['url'].'?mod=ttonline">
                    '.$data.'
                </TempatTidurOnline>';    
            die($content);
            }


     function _send_update_sep($url, $hashsignature, $uid, $timestmp, $data){


         $session = curl_init($url);
         $arrheader =   array(
         'Content-Type:  Application/x-www-form-urlencoded',
         'X-cons-id: '.$uid,
         'X-timestamp: '.$timestmp,
         'X-signature: '.$hashsignature,
         //'Content-length: '.strlen($data)
         );

 
      curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
 
        $response = curl_exec($session);
        if(!$response) {
            return false;
        }

      return $response;
     }
 
    
      function sub_update_sep($base,$sep){
            
          $timestmp   = time();
          $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        
          $str        = $uid."&".$timestmp;
          $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        
        $completeurl = $uri."Sep/updtglplg";    
        $data = array (
              'request'     => array(
                  't_sep'  => array(
                          'noSep'        => $sep,
                          'tglPulang'       => date('Y-m-d'),
                          'user'         => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                         )
                  )
                );

    $data = json_encode($data);
     $response    = $this->_xrequest_put($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
//               $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        //  $sml         = new SimpleXMLElement($response);
        
        
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['metaData']['code'];

        return $xresponse;
          //      die('dikdik '.$completeurl);
          }  
  

          function sub_manual_update_sep($base){
            
          $timestmp   = time();
          $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        
          $str        = $uid."&".$timestmp;
          $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        
          $completeurl = "$uri/sep/updtglplg/";
          $sep = $this->get_var('sep');
          $tglplg = $this->get_var('tglplg');
        
        
         $data = "<request>
                        <data>
                            <t_sep>
                                <noSep>".$sep."</noSep>
                                <tglPlg>".$tglplg." 00:00:00</tglPlg>
                                <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                            </t_sep>
                        </data>
                    </request>"; 
        
               $response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
               $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        
        //  $sml         = new SimpleXMLElement($response);
        
        
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
             echo '<pre>';
             print_r($data);
             print_r($response);
             echo '</pre>';
        
        return $xresponse;
          //      die('dikdik '.$completeurl);
          }  


  function sub_hapus_sep($base,$sep,$regpid){          
    $timestmp   = time();
    $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
		$ppk_pelayanan  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual			= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
  
    $str        = $uid."&".$timestmp;
    $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    $completeurl = $uri.'SEP/Delete';
		
		$addRegpid = ($regpid != '') ? " and regpid=$regpid" : '' ;
    $delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."' $addRegpid");
    $update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$this->S['userdata']->pid." where sep='".$sep."'");

		if($sep == $sep_manual) { //hapus sep_manual
			$response['metaData']['code'] = 200;
			$response = json_encode($response);
		} else {
			$data = array (
								'request' =>  array(
										't_sep'  => array(
												'noSep'        => $sep,
												'user'         => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
										)
								)
							);
			
			// $this->myprint_r($completeurl);
			// $this->myprint_r("Content-Type:Application/x-www-form-urlencoded");
			// $this->myprint_r("X-cons-id:".$uid);
			// $this->myprint_r("X-timestamp:".$timestmp);
			// $this->myprint_r("X-signature:".$this->HashBPJS($base));
			// $this->myprint_r($data);
			
			$data = json_encode($data);
			
			$response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
		}
		
    return $response;
        
    // echo '<pre>';
    // print_r($response);
    // print_r($response2);
    // echo '</pre>';
  }
   
   function _send_hapus_sep($url, $hashsignature, $uid, $timestmp, $data){
    
             $session = curl_init($url);
             $arrheader =   array(
             'Content-Type: Application/x-www-form-urlencoded',
             'X-cons-id: '.$uid,
             'X-timestamp: '.$timestmp,
             'X-signature: '.$hashsignature,
             //'Content-length: '.strlen($data)
             );
            
            // $this->myprint_r('Content-Type:Application/x-www-form-urlencoded');
            // $this->myprint_r('X-cons-id:'.$uid);
            // $this->myprint_r('X-timestamp:'.$timestmp);
            // $this->myprint_r('X-signature:'.$hashsignature);
            // $this->myprint_r($url);
     
            curl_setopt($session, CURLOPT_VERBOSE, 0);
            curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
            curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
            curl_setopt($session , CURLOPT_CUSTOMREQUEST, "DELETE");
            curl_setopt($session , CURLOPT_POSTFIELDS,$data);
            curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
            
            $response = curl_exec($session);
            if(!$response) {
                return false;
            }
    
             return $response;
         }
    
    function sub_manual_hapus_sep_($base){
        
      $timestmp   = time();
      $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    
      $str        = $uid."&".$timestmp;
      $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
      $completeurl = $uri."SEP/Delete";
      $sep         = $this->get_var('sep');
      $delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."'");
      $update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$this->S['userdata']->pid." where sep='".$sep."'");
    $data = array (
              'request' =>  array(
                  't_sep'  => array(
                      'noSep'        => $sep,
                      'user'         => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                  )
              )
            );
    
        $data        = json_encode($data);
        $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);

      print_r($response); 
    
    }  
    
      function sub_ceksep($base){    
        $sepnya        = $this->get_var('sepnya');
        $timestmp   = time();
        $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        $str        = $uid."&".$timestmp;
        $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
        // $completeurl = "$uri/sepcbg/sep/".$sepnya;
        $completeurl = "$uri/SEP/".$sepnya;
        $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
        $response = json_decode($response, true);
        $this->myprint_r($response);
        die();
        $sml = new SimpleXMLElement($response);
        $mylist     =   $this->_xml_to_array($response);
    
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        
        if ($mylist['pesertasep'] !='') {
          echo("<center>
              <table style='margin-top:25px;'>
                <tr><td colspan='2'><b>DATA SEP DI BPJS<b></td></tr>
                <tr><td width='100px'>SEP</td><td>: $sepnya</td>");
          foreach ($mylist['pesertasep'] as $k => $v) {
            echo("<tr><td width='100px'>$k</td><td>: $v</td>");
          }
          echo("  </table>
             </center>");
        } else {
          print_r('Data Not Found.');
        }
        // echo '<pre>';
        // print_r($mylist['pesertasep']);
        // echo '</pre>';
      } 
      
      function sub_frm_update_tglplg($base) {
    
        $pid = $this->get_var('pid');
        $act = $this->get_var('act');
      
        $tpl = $base->_get_tpl("bpjs/frm_update_tglplg.html");
        
        $tpl->assign(array(
          'VNAMAPASIEN' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=$pid"),
          'VRM' => $this->get_medical_record_id($pid),
          'PID' => $pid,
        ));
        
        if ($act=='2') {
          $sep = $this->get_var('sep');
          $tglplg = $this->get_var('tglplg');
          $update = $this->_manual_update_tglplg($base,$sep,$tglplg);
          echo($update);
        }
        
        $this->tpl = $tpl;
      }
      
      function _manual_update_tglplg($base,$sep,$tglplg){
        $timestmp     = time();
        $uid          = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
				$ppkPelayanan	= $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
        $str          = $uid."&".$timestmp;
        $uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        $completeurl	= $uri."Sep/updtglplg";    
        $data = array (
									'request'     => array(
										't_sep'  => array(
											'noSep'					=> $sep,
											'tglPulang'			=> $tglplg." 00:00:00",
											'ppkPelayanan'	=> $ppkPelayanan,
											// 'user'            => '"'.$base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid).'"',
										 )
                  )
                );

				$data = json_encode($data);

        $response		= $this->_xrequest_put($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $decode 		= json_decode($response, true);
        $this->myprint_r($decode);
        $xresponse  = $decode['response'];
        $xresponse  = $decode['metaData']['message'];
        die ("<script type='text/javascript'>alert('{$xresponse}');window.close();</script>");
        //      die('dikdik '.$completeurl);
      }
    
         function _xrequest_put($url, $hashsignature, $uid, $timestmp, $data){
         // Genarate SEP
         $session = curl_init($url);
         $arrheader =   array(
         'X-cons-id: '.$uid,
         'X-timestamp: '.$timestmp,
         'X-signature: '.$hashsignature,
         'Application/x-www-form-urlencoded',
         'Content-length: '.strlen($data)
         );

         curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
         curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
         curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
         curl_setopt($session, CURLOPT_POST, 1);
         curl_setopt($session, CURLOPT_POSTFIELDS, $data);
          curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
          curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);


            $response = curl_exec($session);
            return $response;
         }




    function sub_hapus_sep_bpjs($base){
      $sep        = $this->get_var('sep');

      // cek registrasi 
      $cek_reg    = $base->dbGetOne("select count(*) from regpatient where no_sep='".$sep."'");

      if ($cek_reg > 0){
          die("<script language='javascript'>alert('SEP TIDAK BISA DI HAPUS, SEP INI MASIH TERPAKAI DI REGISTRASI'); window.close();</script>");
       }


      $timestmp   = time();
      $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
      
      $str        = $uid."&".$timestmp;
      $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl = $uri.'SEP/Delete';

     $delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."'");
     $update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$this->S['userdata']->pid." where sep='".$sep."'");

 $data = array (
              'request' =>  array(
                  't_sep'  => array(
                      'noSep'        => $sep,
                      'user'         => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                  )
              )
            );

        $data = json_encode($data);

        $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['metaData']['message'];

print_r($response);
        die ("<script type='text/javascript'>alert('{$xresponse}');window.opener.location.reload();window.close();</script>");

                return $xresponse;
          }  



      function sub_get_data_from_sep($base){    
        $sepnya        = trim($this->get_var('sepnya'));
        $regpid        = $this->get_var('regpid',0);
        $pid        = $this->get_var('pid');
        $timestmp   = time();
        $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
        $str        = $uid."&".$timestmp;
        $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    
        $completeurl = $uri."SEP/sep/".$sepnya;
        $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
        $decode = json_decode($response, true);
        $sep         = $decode['response']['noSep'];
        $codestatus  = $decode['metadata']['code'];
        $message  = $decode['metadata']['message'];
        if($codestatus !=200){
          $result = $codestatus.'|'.$message;
        }else{

//          $mylist = $decode['response']['peserta']['nama'];
          if ($regpid != '' or $regpid ==0){
            $sql = "SELECT d.bpjs_dept_code, r.reg_date,p.nat_id_nr,r.is_inpatient
                FROM regpatient r
                  LEFT JOIN department d ON (r.current_dept_nr=d.did)
                  LEFT JOIN person p ON (r.pid=p.pid)
                WHERE r.regpid=$regpid";
            $rs = $base->dbQuery($sql);
                   //  $mylist['kode_response']    = $codestatus;
                      $mylist['poli_tujuan']     = $decode['response']['peserta']['poliTujuan'];
                      $mylist['tgl_sep']         = date('d-m-Y',strtotime($decode['response']['tglSep'])); //->fields['reg_date'];
                      $mylist['nama_peserta']    = $decode['response']['peserta']['nama'];
                      $mylist['nopeg']           = $decode['response']['peserta']['noKartu'];
                      $mylist['nik']             = $decode['response']['peserta']['nik'];//$rs->fields['nat_id_nr'];
                      $mylist['jenis_pelayanan'] = ($decode['response']['jnsPelayanan']=='Jalan')?'f':'t';// $rs->fields['is_inpatient'];
                      $mylist['norujukan']       = $decode['response']['noRujukan'];
                      $mylist['kdKelas']         = $decode['response']['klsRawat']['kdKelas'];
                      $mylist['nmKelas']         = $decode['response']['klsRawat']['nmKelas'];
                      $mylist['kdProvider']      = $decode['response']['peserta']['provUmum']['kdProvider'];
                      $mylist['nmProvider']      = $decode['response']['peserta']['provUmum']['nmProvider'];
                      $mylist['nik']             = $decode['response']['peserta']['nik'];
                      $mylist['tglLahir']        = $decode['response']['peserta']['tglLahir'];
                      $mylist['tglRujukan']      = $decode['response']['tglRujukan'];
                      $mylist['kdPoli']          = $decode['response']['poliTujuan']['kdPoli'];
                      $mylist['nmPoli']          = $decode['response']['poliTujuan']['nmPoli'];
                      $mylist['diagaawal']       = $decode['response']['diagAwal']['kdDiag'];



          }else{
//   $mylist['kode_response']    = '';
            $mylist['poli_tujuan']     = '';
            $mylist['tgl_sep']         = date('d-m-Y',strtotime($decode['response']['tglSep'])); //->fields['reg_date'];
            $mylist['nama_peserta']    = '';
            $mylist['nopeg']           = '';
            $mylist['nik']             = '';
            $mylist['jenis_pelayanan'] = '';
            $mylist['norujukan']       = '';
            $mylist['kdKelas']         = '';
            $mylist['nmKelas']         = '';
            $mylist['kdProvider']      = '';
            $mylist['nmProvider']      = '';
            $mylist['tglLahir']        = '';
            $mylist['tglRujukan']      = '';
            $mylist['kdPoli']          = '';
            $mylist['nmPoli']          = '';
            $mylist['diagaawal']       = '';

            $mylist['diagaawal']       = '';

          }
          $mylist['kode']       = $codestatus;

//print_r($mylist);
             $result = implode("|",$mylist);
                $result = implode("|",$mylist);
        }

//        // if array_filter()

        
        die($result);
        // $decode = json_decode($response, true);
        // $xresponse  =  $decode['response'];
        // echo '<pre>';
        // print_r($sml);
        // echo '</pre>';
      }

  function sub_get_data_from_sep2 ($base) /*{{{*/
  {

    $sepnya = trim($this->get_var('sepnya'));
    $regpid = $this->get_var('regpid', 0);
    $pid = $this->get_var('pid');
    $timestmp = time();
    $uid = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname ='user_bpjs'");
    $str = $uid."&".$timestmp;
    $uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_bpjs'");

    $cek_double_reg = $base->dbGetOne("SELECT COUNT(regpid) FROM regpatient WHERE no_sep = '".$sepnya."' AND DATE(reg_date) = DATE(NOW())");
    if ($cek_double_reg > 0) {
      //sementara skip dulu
      // $result = json_encode($data);
      // $mylist['ada']         = 1;
      // $result = implode("|", $mylist);     
      // die($result);
    }

    $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
    $completeurl    = "$uri"."SEP/".$sepnya;
    $timestmp = time();
    $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
		
    $decode     = json_decode($response, true);
    $sep        = $decode['response']['noSep'];
    $codestatus = $decode['metaData']['code'];
    $message    = $decode['metaData']['message'];

    /* 
    echo "<pre>";
    print_r($decode);
    echo "</pre>"; 
     */
    
    if ($codestatus != 200) {
      $result = $codestatus.'|'.$message;
    } else {    
      $data_sep = $decode['response'];
			
      $mylist['poli_tujuan']      =  $data_sep['poliTujuan']['kdPoli'];
      $mylist['tgl_sep']          = $data_sep['tglSep'];
      $mylist['nama_peserta']     = $data_sep['peserta']['nama'];
      $mylist['nopeg']            = $data_sep['peserta']['noKartu'];
      $mylist['nik']              = $data_sep['peserta']['nik'];
      $mylist['jenis_pelayanan']  = (strtoupper($data_sep['jnsPelayanan'])=='RAWAT INAP')?'1':'2';
      $mylist['no_rujukan']         = $data_sep['noRujukan'];
      $mylist['tlahir']             = $data_sep['peserta']['tglLahir'];
      $mylist['nmjnspeserta']       = $data_sep['peserta']['jnsPeserta'];
      $mylist['kdkelasTanggungan']  = $data_sep['peserta']['hakKelas'];
      $mylist['nmkelasTanggungan']  = $data_sep['peserta']['kelasTanggungan']['nmKelas'];
      $mylist['kdProvider']         = $data_sep['provRujukan']['kdProvider'];
      $mylist['nmProvider']         = $data_sep['provRujukan']['nmProvider'];
      $mylist['tgl_rujukan']        = $data_sep['tglRujukan'];
      $mylist['diagnosa']           = $data_sep['diagnosa'];
      $mylist['nmDiag']             = $data_sep['diagAwal']['nmDiag'];
      $mylist['catatan']            = $data_sep['catatan'];             
      $mylist['kelasRawat']         = $data_sep['kelasRawat'];             
      $mylist['poli']      				  = $data_sep['poli'];             
      $mylist['poliEksekutif']      = $data_sep['poliEksekutif'];             

      $result = implode("|", $mylist);
			
			//cari data peserta lagi
			$timestmp2 = time();
			$completeurl2    = "$uri"."Peserta/nokartu/".$mylist['nopeg']."/tglSEP/".$mylist['tgl_sep'];
			$response2 = $this->_send_request($completeurl2, $this->HashBPJS($base), $uid, $timestmp2);
				
			$decode2 = json_decode($response2, true);
			$codestatus2 = $decode2['metaData']['code'];
			$message2    = $decode2['metaData']['message'];
					
			if ($codestatus2 != 200) {
				$result = "201|Response BPJS [$codestatus2] :\n$message2";
			} else {
				// $this->myprint_r($decode2['response']);
				
				$peserta = $decode2['response']['peserta'];
				
				$noTelp = $base->dbGetOne("SELECT mobile_nr FROM person WHERE pid=$pid");
				$noTelp = (trim($noTelp)=='') ? $peserta['mr']['noTelepon'] : $noTelp ;

							$new_rujukan    = array(
									'asalRujukan'         => '',
									'tglRujukan'          => '',
									'noRujukan'           => '',
									'ppkRujukan'          => '',
							);
						
				//cari kode poli
				$time_poli = time();
				$url_poli  = "$uri"."referensi/poli/".rawurlencode($mylist['poli']);
				$res_poli  = $this->_send_request($url_poli, $this->HashBPJS($base), $uid, $time_poli);
				$decode_poli = json_decode($res_poli, true);
				$kode_poli = $decode_poli['response']['poli'][0]['kode'];

							$new_poli       = array(
									'tujuan'          => $kode_poli,
									'eksekutif'       => $mylist['poliEksekutif'],
							);

							$new_cob       = array(
									'cob'             => '',
							);

							$new_katarak      = array(
									'katarak'             => '',
							);

							$new_jaminan   = array(
								'lakaLantas' => '',
								'penjamin'   => array(
																	'penjamin'     => '',
																	'tglKejadian'  => '',
																	'keterangan'   => '',
																	'suplesi'      => array(
																												'suplesi'      => '',
																												'noSepSuplesi' => '',
																												'lokasiLaka'   => array(
																																							'kdPropinsi'  => '',
																																							'kdKabupaten' => '',
																																							'kdKecamatan' => '',
																																					)
																									 ),
													 ),
						 );

							$new_skdp      = array(
								'noSurat'   => '',
								'kodeDPJP'  => '',
							);
						
							$data = array (
											'request'     => array(
															't_sep'  => array(
																					'noKartu'         => $mylist['nopeg'],
																					'tglSep'          => $mylist['tgl_sep'],
																					'ppkPelayanan'    => $base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
																					'jnsPelayanan'    => $mylist['jenis_pelayanan'],
																					'klsRawat'        => ($mylist['kelasRawat'] == "-") ? '3' : $mylist['kelasRawat'],
																					'noMR'            => $this->get_medical_record_id($pid),
																					'rujukan'         => $new_rujukan,
																					'catatan'         => $mylist['catatan'],
																					'diagAwal'        => $mylist['diagnosa'],
																					'poli'            => $new_poli,
																					'cob'             => $new_cob,
																					'katarak'         => $new_katarak,
																					'jaminan'         => $new_jaminan,
																					'skdp'            => $new_skdp ,
																					'noTelp'          => $noTelp,
																					'user'            => $base->dbGetOne("select get_name({$this->S['userdata']->pid})"),
																)
												)
							);
				
				$data_informasi['verifikasi_bpjs'] = 'sep_susulan' ;
				$data_informasi['informasi'] = $peserta['informasi'];
					
				$arr_request = $data;
				$arr_response['response'] = array_merge($data_sep,$data_informasi);
						
				// $this->myprint_r($arr_request);
				// $this->myprint_r($arr_response);
				
				UNSET($this->S['session_bpjs_new'][$pid]);
				$datax[$pid] = json_encode($arr_request);
				$this->S['session_bpjs_new'] = $datax;
				
				//bikin session response
				if($this->S['session_bpjs_response'][$pid] != NULL)UNSET($this->S['session_bpjs_response'][$pid]);
				if(!empty($arr_response['response'])) {
					$data_peserta2['sep_vclaim_1.1'] = $arr_response['response'];
					$datax2[$pid] = json_encode($data_peserta2);
				} else {
					$datax2 = array();
				}
				$this->S['session_bpjs_response'] = $datax2;
			}
		}

 
    /*
    echo "<pre>";
    print_r($mylist);
    echo "</pre>";
    */
    
    die($result);
  } /*}}}*/

	function sub_get_data_kepesertan($base) {
		$no_kartu = $this->get_var('no_kartu');
		
		$timestmp   = time();
		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		
		$completeurl = "$uri/peserta/nokartu/".$no_kartu.'/tglSEP/'.date('Y-m-d');
		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
		
		if (strlen(strstr($response,'Server Error'))>0) {
			echo $completeurl;
			echo $response;
		}

		if(!$response){
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		}

		$response_decode	= json_decode($response, true);
		$codestatus				= $response_decode['metaData']['code'];
		$message        	= $response_decode['metaData']['message'];
		
		if ($codestatus!=200){
			$res['code'] = $codestatus;
			$res['message'] = $message;
			$res['response'] = '';
		} else {
			$data_peserta = $response_decode['response']['peserta'];
			
			$res['code'] = $codestatus;
			$res['message'] = $message;
			
			$res['response']['noKartu']	        = $data_peserta['noKartu'];
			$res['response']['namaPeserta']	    = $data_peserta['nama'];
			$res['response']['nmJenisPeserta']	= $data_peserta['jenisPeserta']['keterangan'];
			$res['response']['nmKelas']	        = $data_peserta['hakKelas']['keterangan'];
			$res['response']['kdKelas']	        = $data_peserta['hakKelas']['kode'];
			$res['response']['nik']	            = $data_peserta['nik'];
			$res['response']['sex']	            = ($data_peserta['sex'] == 'L') ? 'm' : 'f';
			$res['response']['tglcetak']	      = $data_peserta['tglCetakKartu'];
			$res['response']['tglLahir']	      = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['tgl_lahir']	      = date('d',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['bln_lahir']	      = date('m',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['thn_lahir']	      = date('Y',strtotime(str_replace('00:00:00','',$data_peserta['tglLahir'])));
			$res['response']['kdProvider']	    = $data_peserta['provUmum']['kdProvider'];
			$res['response']['nmProvider']	    = $data_peserta['provUmum']['nmProvider'];
			$res['response']['umur_sekarang']	  = $data_peserta['umur']['umurSekarang'];
			$res['response']['statuspeserta']	  = $data_peserta['statusPeserta']['keterangan'];
			$res['response']['tglTAT']	        = $data_peserta['tglTAT'];
			$res['response']['tglTMT']	        = $data_peserta['tglTMT'];
			$res['response']['dinsos']	        = $data_peserta['informasi']['dinsos'];
			$res['response']['noSKTM']	        = $data_peserta['informasi']['noSKTM'];
			$res['response']['prolanisPRB']	    = $data_peserta['informasi']['prolanisPRB'];
			$res['response']['pisa']	          = $data_peserta['pisa'];
		}
		
		$result = json_encode($res);
		
		die($result);
	}
    
         function sub_sepharcode($base){
            
        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    
            
            if($this->get_var('jp')==1){
                
                if($this->get_var('nmkelas') == 'Kelas I'){
                    
                    $kelasnya   = 1;
                }else if($this->get_var('nmkelas') == 'Kelas II'){
                    $kelasnya   = 2;
                }else{
                    $kelasnya   = 3;
                }
                
            }
            
             $data = "<request>
                        <data>
                            <t_sep>
                                <noKartu>0000114803717</noKartu >
                                <tglSep>".date('Y-m-d')." 00:00:00</tglSep>
                                <tglRujukan>".date('Y-m-d')." 00:00:00</tglRujukan>
                                <noRujukan>1234567890987654321</noRujukan>
                                <ppkRujukan>".$base->dbGetOne("select data from configs_rs where confname='ppk_rujukan_bpjs'")."</ppkRujukan>
                                <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                                <jnsPelayanan>2</jnsPelayanan>
                                <catatan>B010</catatan>
                                <diagAwal>B010</diagAwal>
                                <poliTujuan>SAR</poliTujuan>
                                <klsRawat>".$kelasnya."</klsRawat>
                                <user>TESTING</user>
                                <noMr>020202020</noMr>
                            </t_sep>
                        </data>
                    </request>";
                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
            
                $response    = $this->_xrequestSEPHARCODE($url, $this->HashBPJS($base), $uid, $timestmp, $data);
            
                if($response==''){
                    die($response);
                }
            
              $sml         = new SimpleXMLElement($response);
            
              $sep         = $sml->response;
              $codestatus  = $sml->metadata->code;
            
              if($codestatus==400){
                die('gagal!! '.$sep);
              }else{
                die($sep);
              }
             }
    
         function _xrequestSEPHARCODE($url, $hashsignature, $uid, $timestmp, $data){
         // Genarate SEP
             $session = curl_init($url);
             $arrheader =   array(
             'X-cons-id: '.$uid,
             'X-timestamp: '.$timestmp,
             'X-signature: '.$hashsignature,
             'Accept: application/xml',
             'Content-Type: text/xml',
             'Content-length: '.strlen($data)
             );
             
             curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
             curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
             curl_setopt($session, CURLOPT_POST, 1);
             curl_setopt($session, CURLOPT_POSTFIELDS, $data);
              curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
              curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
            
                $response = curl_exec($session);
                return $response;
         }
    
    
    
        function sub_last_sep($base){
                $tpl        = $base->_get_tpl("bpjs/last_sep.html");
              $tpl->defineDynamicBlock('last_row');
                $SEP        = '';//$this->get_sep($base);
              $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
              $timestmp   = time();
              $str        = $uid."&".$timestmp;
                $method     = $this->get_var('method');
                $cari       = $this->get_var('cari');
              $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
              $completeurl = "$uri"."sep/peserta/0000062375139/";
                
              $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
                
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }
                
              $sml = new SimpleXMLElement($response);
                $mylist     =   $this->_xml_to_array_list_sep($response);  
                $no     = 1;
                foreach ($mylist as $i => $data ){
                  $tpl->assignDynamic('last_row',array(
                        'VNO'                  => $no++,
                        'VJNSPELAYANAN'        => $mylist[$i]['jnsPelayanan'],
                        'VSEP'                 => $mylist[$i]['noSep'],
                        'KDPOLY'               => $mylist[$i]['poliTujuan']['kdPoli'],
                        'NMPOLY'               => $mylist[$i]['poliTujuan']['nmPoli'],
                        'TGLPLG'               => $mylist[$i]['tglPulang'],
                        'TGLSEP'               => $mylist[$i]['tglSep'],            
                  ));
                $tpl->parseConcatDynamic('last_row');
                    
                }
                
               $this->tpl =& $tpl;
        }
    
	function sub_detail_sep($base){
		// $base->db->debug =true;

		$tpl            = $base->_get_tpl('bpjs/print_bpjs.html');
		$pid            = $this->get_var('pid');
		$regpid         = $this->get_var('regpid');
		$uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
		$timestmp       = time();
		$str            = $uid."&".$timestmp;
		$method         = $this->get_var('method');
		$cari           = $this->get_var('cari');
		$uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$status_backup  = $this->get_var('status_backup',2);
		$sep_old        = $this->get_var('sep_old');
		$sep            = $this->get_var('sep');
		$completeurl    = "$uri"."SEP/".$sep;
		$response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
		
		if(!$response){
			die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		}

		$detail_sep  = json_decode($response, true);
		$codestatus     = $detail_sep['metadata']['code'];
		$message        = $detail_sep['metadata']['message'];

		// $this->myprint_r($detail_sep);
		// die();

		// $base->db->debug = true;      
		$base->db->beginTrans();
		$catatan                        = $detail_sep['response']['catatan'];
		$kdDiag                         = $detail_sep['response']['diagAwal']['kdDiag'];
		$nmDiag                         = $detail_sep['response']['diagnosa'];
		$dirujukRs                      = $detail_sep['response']['dirujukRs'];
		$jnsPelayanan                   = $detail_sep['response']['jnsPelayanan'];
		$kdKelas                        = $detail_sep['response']['klsRawat']['kdKelas'];
		$nmKelas                        = $detail_sep['response']['peserta']['hakKelas'];
		$noRujukan                      = $detail_sep['response']['klsRawat']['nmKelas'];
		$kdJenisPeserta                 = $detail_sep['response']['peserta']['jenisPeserta']['kdJenisPeserta'];
		$nmJenisPeserta                 = $detail_sep['response']['peserta']['jnsPeserta'];
		$kdkelasTanggungan              = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
		//$nmkelasTanggungan              = $detail_sep['response']['peserta']['kelasRawat'];
		$nmkelasTanggungan              = $detail_sep['response']['kelasRawat'];
		$nama                           = $detail_sep['response']['peserta']['nama'];
		$nik                            = $detail_sep['response']['peserta']['nik'];
		$noKartu                        = $detail_sep['response']['peserta']['noKartu'];
		$pisa                           = $detail_sep['response']['peserta']['pisa'];
		$kdProvider                     = $detail_sep['response']['peserta']['kdProvider'];
		$nmProvider                     = $detail_sep['response']['peserta']['nmProvider'];
		$sex                            = $detail_sep['response']['peserta']['sex'];
		$tglCetakKartu                  = $detail_sep['response']['peserta']['tglCetakKartu'];
		$tglLahir                       = $detail_sep['response']['peserta']['tglLahir'];
		//$kdPoli                         = $detail_sep['response']['poliTujuan']['kdPoli'];
		//$nmPoli                         = $detail_sep['response']['poliTujuan']['nmPoli'];
		$nama_poli                      = $detail_sep['response']['poli'];
		$provPelayanankdProvider        = $detail_sep['response']['provPelayanan']['kdProvider'];
		$provPelayanannmProvider        = $detail_sep['response']['provPelayanan']['nmProvider'];
		$provRujukankdProvider          = $detail_sep['response']['provRujukan']['kdProvider'];
		$provRujukannmProvider          = $detail_sep['response']['provRujukan']['nmProvider'];
		$statSepkdStatSep               = $detail_sep['response']['statSep']['kdStatSep'];
		$statSepnmStatSep               = $detail_sep['response']['statSep']['nmStatSep'];
		$tglPulang                      = $detail_sep['response']['tglPulang'];
		$tglRujukan                     = $detail_sep['response']['tglRujukan'];
		$tglSep                         = $detail_sep['response']['tglSep'];

		//$completepeserta = $uri."Rujukan/RS/Peserta/".$detail_sep['response']['peserta']['noKartu'];
		//$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
		// if(!$response2){
		//   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		// }

		//$detail_sep2  = json_decode($response2, true);
		//$codestatus2     = $detail_sep2['metadata']['code'];
		//$message2        = $detail_sep2['metadata']['message'];

		$timestmp       = time();
		$completepeserta = $uri."Rujukan/RS/".$detail_sep['response']['noRujukan'];
		$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
		//if(!$response2){
		//   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		//}

		$detail_sep2  = json_decode($response2, true);
		$codestatus2     = $detail_sep2['metaData']['code'];
		$message2        = $detail_sep2['metaData']['message'];
		//$this->myprint_r($detail_sep2);
		//$this->myprint_r($codestatus2.'ada');
		if($codestatus2!=200){
			//echo 'Masuk 1';
			$timestmp       = time();
			$completepeserta = $uri."Rujukan/".$detail_sep['response']['noRujukan'];
			$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
			//if(!$response2){
			//   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
			// }

			$detail_sep2  = json_decode($response2, true);
			$codestatus2     = $detail_sep2['metaData']['code'];
			$message2        = $detail_sep2['metaData']['message'];
		}
		
		if($codestatus2!=200){
			//echo 'Masuk 2';
			$timestmp       = time();
			$completepeserta = $uri."Rujukan/RS/Peserta/".$detail_sep['response']['peserta']['noKartu'];
			$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
			 //if(!$response2){
			 //   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
			//}

			$detail_sep2  = json_decode($response2, true);
			$codestatus2     = $detail_sep2['metaData']['code'];
			$message2        = $detail_sep2['metaData']['message'];
		}

		if($codestatus2!=200){
			//echo 'Masuk 3';
			$timestmp       = time();
			$completepeserta = $uri."Rujukan/Peserta/".$detail_sep['response']['peserta']['noKartu'];
			$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
			 //if(!$response2){
			 //   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		 // }

			$detail_sep2  = json_decode($response2, true);
			$codestatus2     = $detail_sep2['metaData']['code'];
			$message2        = $detail_sep2['metaData']['message'];
		}
		
		$kdProvider='';
		$nmProvider='';
		if($codestatus2!=200){
			//echo 'Masuk 3';
			$timestmp       = time();
			$completepeserta = $uri."Peserta/nokartu/".$detail_sep['response']['peserta']['noKartu']."/tglSEP/".date('Y-m-d');
			$response2 = $this->_send_request($completepeserta, $this->HashBPJS($base), $uid, $timestmp);
			 //if(!$response2){
			 //   die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
		 // }

			$detail_sep2  = json_decode($response2, true);
			$codestatus2     = $detail_sep2['metaData']['code'];
			$message2        = $detail_sep2['metaData']['message'];
			$kdProvider      = $detail_sep2['response']['peserta']['provUmum']['kdProvider'];
			$nmProvider      = $detail_sep2['response']['peserta']['provUmum']['nmProvider'];
		}
		
		$arr_bpjs_diag = $this->_cari_diagnosa_bpjs($base,$nmDiag);
		if (is_array($arr_bpjs_diag)){
			if($arr_bpjs_diag['diagnosa'][0]['kode'])
				$nmDiag = $arr_bpjs_diag['diagnosa'][0]['kode'];
		}
		
		$arr_bpjs_poli = $this->_cari_poli_bpjs($base,$nama_poli);
		if (is_array($arr_bpjs_poli)){
			if($arr_bpjs_poli['poli'][0]['kode'])
				$nama_poli = $arr_bpjs_poli['poli'][0]['kode'];
		}

		$sql = "SELECT nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,kdprovider,nmprovider,
								tgl_lahir,tgl_rujukan,jenis_pelayanan,diagnosa_awal,catatan,
								poli_tujuan,modify_id, modify_time,tgl_sep,sep
						FROM verifikasi_bpjs WHERE regpid='".$regpid."' AND sep='".$sep_old."'";
		$rs = $base->dbquery($sql);
		$jenspesertadb      = $base->dbGetOne("select jenis_peserta from verifikasi_bpjs where regpid='".$regpid."' AND sep='".$sep."'");
		$is_inpatient 	= $base->dbGetOne("select is_inpatient from regpatient where regpid=".$regpid);

		if($rs->fields['kdprovider']!="" || $rs->fields['nmprovider']!=""){
			$kdProvider                     = $rs->fields['kdprovider'];
			$nmProvider                     = $rs->fields['nmprovider'];
		}
		
		$sql_bu = "INSERT INTO verifikasi_bpjs_backup 
							 SELECT *,{$this->S['userdata']->pid},now(),$status_backup FROM verifikasi_bpjs WHERE regpid='$regpid' AND sep='$sep_old'";
		$rs_bu = $base->dbQuery($sql_bu);
		
		if($nmkelasTanggungan == '1'){
			$nmkelasTanggungan   = 'KELAS I';
		}else if($nmkelasTanggungan == '2'){
			$nmkelasTanggungan   = 'KELAS II';
		}else if($nmkelasTanggungan == '3'){
			$nmkelasTanggungan   = 'KELAS III';
		}

		// tutup update field yang ngga ada di response-nya 
		$record = array(
			'nama_peserta'	      => $nama,
			'jenis_peserta'	      => ($jenspesertadb)?$jenspesertadb:$kdJenisPeserta.' '.$nmJenisPeserta,
			'no_kartu'	          => $noKartu,
			'nama_kelas_jaminan'	=> strtoupper($nmkelasTanggungan),
			//'nik'	              => $nik,
			'kdprovider'	        => $kdProvider,
			'nmprovider'	        => $nmProvider,
			'tgl_lahir'	          => $tglLahir,
			//'tgl_rujukan'	      => $tglRujukan,
			'jenis_pelayanan'	    => ($is_inpatient=='f')?'f':'t',
			'diagnosa_awal'	      => $nmDiag, // field diagnosa_awal itu isinya kode diagnosa, bukan nama diagnosa
			'catatan'	            => $catatan,
			//'poli_tujuan'	      => $kdPoli.' '.$nmPoli,
			'poli_tujuan'	        => $nama_poli,                    
			'sep'	        				=> $sep,                    
			'modify_id'	          => $this->S['userdata']->pid, 
			'tgl_sep'	            => date('Y-m-d',strtotime($tglSep)),
			'modify_time'	        => 'now()'
		);
		$sql_update_sep     = $base->db->getUpdateSQL($rs,$record);  
		$ok                 = $base->dbquery($sql_update_sep);

		if($ok)
			$ok2            = $base->dbGetOne("update regpatient set no_sep='$sep', tgl_sep='".$tglSep."' where regpid=".$regpid);

		if($base->db->debug)
		{
				$base->db->rollBackTrans();
				die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/
	
		if($ok)
		{   
			$base->db->CommitTrans();      
			$dtJSON[] = array(
				'ok' => 'ok',
			);

			die(json_encode($dtJSON));

			die("<script language='javascript'>window.location.replace('index.php?mod=verifikasi_bpjs&cmd=print_bpjs&regpid=".$regpid."')</script>");
			$error_msg = 'UPDATE SEP BERHASIL';
		}
		else
		{
			$base->db->rollBackTrans();     
			$error_msg = 'GAGAL UPDATE SEP';
		}	
	
		$sql = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
								(CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,b.*,
								(CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
								(CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
								(CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
								to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,
								a.current_bed_nr,a.is_inpatient,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd
						FROM regpatient a 
								LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (a.pid=c.pid)
								LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
								LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
						WHERE a.regpid='".$regpid."'"; 
		$rs = $base->dbQuery($sql);
		$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));

		$tpl->assign(array(
			'VRS'	          => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VNOSEP'	      => $sep,
			'VTGLSEP'	      => $tglSep,
			'VNOKARTU'	    => $noKartu,
			'VNOREG'	      => $rs->fields['no_reg'],
			'NMPESERTA'	    => $nama,
			'VLAHIR'	      => date('d-m-Y',strtotime(str_replace('00:00:00','',$tglLahir))),
			'VKELAMIN'	    => ($sex)?'Perempuan':'Laki Laki',
			'VPESERTA'	    => $rs->fields['jenis_peserta'],
			'VJNSRAWAT'	    => $rs->fields['jenis_rawat'],
			'VKRAWAT'	      => $rs->fields['nama_kelas_jaminan'],
			'VDIAG'	        => $rs->fields['diagnosa_awal'].' '.$rs->fields['nama_icd'],
			'VASAL'	        => ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'],   
			'VCATATAN'	    => $rs->fields['catatan'],
			'VTUJUAN'	      => ($rs->fields['is_inpatient']=='f')?'Poli Tujuan':'Ruangan Tujuan',
			'VPOLY'	        => ($rs->fields['is_inpatient']=='f')?$base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr'])/*$rs->fields['name_formal']*/:$base->dbgetOne("select class_name ||' - '|| room_location from vhotel_allbed where hbid=".$rs->fields['current_bed_nr']),
			'VNOPID'	      => $this->get_medical_record_id($rs->fields['pid']),
			'VOLDRM'	      => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
			'UMUR'	        => $umur,
			'VREGPID'	      => $regpid,
			'COUNTER_PRINT'	=> $hasil_counter,
			'VNOW'	        => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
			'VLOGIN'	      => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$this->S['userdata']->pid."'"),
			'SID'	          => MYSID,
		));

		$this->tpl = $tpl;
	}

    function sub_reg_session_bpjs(){
        $pid    = $this->get_var('pid');;
        UNSET($this->S['session_bpjs'][$pid]);
//        UNSET($this->S['session_bpjs_new'][$pid]);
        $data[$this->get_var('pid')] = $this->Q;
        $this->S['session_bpjs'] = $data;
      die('registered');

/*
*/

    }

    function sub_get_department_json ($base) /*{{{*/
    {
      $sql = "SELECT name_formal, did FROM department WHERE dept_type = '0' ORDER BY name_formal";
      $rs = $base->dbQuery($sql);

      $data = array();

      while (!$rs->EOF) {
        $data[] = $rs->fields;

        $rs->movenext();
      }

      // echo "<pre>";
      // print_r($data);
      // echo "</pre>";

      die(json_encode($data));
    } /*}}}*/


    function sub_update_data_sep($base){
      $tpl        = $base->_get_tpl("bpjs/form_update_sep.html");
      $nosepfound = '';
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $sep            = trim($this->get_var('sep'));
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl    = "$uri"."SEP/".$sep;
      $response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);

      //$this->myprint_r($response);

      if(!$response){
          die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
      }

	     $rs 		= $base->dbQuery("select * , to_char(tgl_kejadian,'YYYY-mm-dd') as tgl_kejadian, 
					to_char(tgl_rujukan,'YYYY-mm-dd') as tgl_rujukan2
                                from verifikasi_bpjs a 
                                      INNER JOIN regpatient b ON (a.regpid=b.regpid) 
                                      INNER JOIN person c ON (b.pid=c.pid) 
                                where sep='".$sep."'");

        $detail_sep     = json_decode($response, true);
        $codestatus     = $detail_sep['metaData']['code'];
        $message        = $detail_sep['metaData']['message'];
        $noKartu        = $detail_sep['response']['peserta']['noKartu'];
        $namaPeserta    = $detail_sep['response']['peserta']['nama'];
        $nmJenisPeserta = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas        = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
        $nik            = $detail_sep['response']['peserta']['nik'];
        $sex            = $detail_sep['response']['peserta']['sex'];
        $tglcetak       = $detail_sep['response']['peserta']['tglCetakKartu'];
        $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$detail_sep['response']['peserta']['tglLahir'])));
        $kdProvider     = $rs->fields['kdprovider'];//$detail_sep['response']['peserta']['provUmum']['kdProvider'];
        $nmProvider     = $detail_sep['response']['peserta']['provUmum']['nmProvider'];
        $umur_sekarang     = $detail_sep['response']['peserta']['umur']['umurSekarang'];
        $statuspeserta     = $detail_sep['response']['peserta']['statusPeserta']['keterangan'];
        $tglTAT            = $detail_sep['response']['peserta']['tglTAT'];
        $tglTMT            = $detail_sep['response']['peserta']['tglTMT'];
        $dinsos            = $detail_sep['response']['peserta']['dinsos'];
        $iuran             = $detail_sep['response']['peserta']['informasi']['iuran'];
        $noSKTM            = $detail_sep['response']['peserta']['informasi']['noSKTM'];
        $prolanisPRB       = $detail_sep['response']['peserta']['informasi']['prolanisPRB'];
        $pisa              = $detail_sep['response']['peserta']['pisa'];
        if ($pisa=='1')
              $pisa_desc  = "PESERTA";
        if ($pisa=='2')
              $pisa_desc  = "SUAMI";
        if ($pisa=='3')
              $pisa_desc  = "ISTRI";
        if ($pisa=='4')
              $pisa_desc  = "ANAK";
        if ($pisa=='5')
              $pisa_desc  = "TAMBAHAN";
        if ($pisa=='A')
              $pisa_desc  = "ANAK";
        if ($pisa=='A1')
              $pisa_desc  = "ANAK PERTAMA";
        if ($pisa=='A2')
              $pisa_desc  = "ANAK KEDUA";
        if ($pisa=='A3')
              $pisa_desc  = "ANAK KETIGA";
        if ($pisa=='A4')
              $pisa_desc  = "ANAK KEEMPAT";
        if ($pisa=='A5')
              $pisa_desc  = "ANAK KELIMA";
        if ($pisa=='I')
              $pisa_desc  = "ISTRI";
        if ($pisa=='P')
              $pisa_desc  = "PESERTA";
        if ($pisa=='S')
              $pisa_desc  = "SUAMI";
        if ($pisa=='T')
              $pisa_desc  = "TAMBAHAN";
        if ($pisa=='T1')
              $pisa_desc  = "TANGGUNGAN PERTAMA";
        if ($pisa=='T2')
              $pisa_desc  = "TANGGUNGAN KEDUA";
        if ($pisa=='T3')
              $pisa_desc  = "TANGGUNGAN KETIGA";
        if ($pisa=='T4')
              $pisa_desc  = "TANGGUNGAN KEEMPAT";
        if ($pisa=='T5')
              $pisa_desc  = "TANGGUNGAN KELIMA";

// DATA SEP

        $noSEP             = $detail_sep['response']['noSep'];
        $noMr              = $detail_sep['response']['peserta']['noMr'];
        $tglSep            = $detail_sep['response']['tglSep'];
        $jnsPelayanan      = $detail_sep['response']['jnsPelayanan'];
        $kdDiag            =  $rs->fields['diagnosa_awal'];//$detail_sep['response']['diagAwal']['kdDiag'];
        $nmDiag            = $detail_sep['response']['diagnosa'];
        $lakalantas        = $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
        $lakalantas2       = $detail_sep['response']['lakaLantas']['status'];
        $lakalantas_a      = $detail_sep['response']['lakaLantas']['status'];
        $lakalantas_b      = $detail_sep['response']['lakaLantas']['keterangan'];
        $kelasrawat        = $detail_sep['response']['klsRawat']['kdKelas'].' '.$detail_sep['response']['klsRawat']['nmKelas'];
        $poliTujuan        = $rs->fields['poli_tujuan'];
        $poliTujuan_name   = $detail_sep['response']['poli'];
	$asalRujukan       = $rs->fields['asal_rujukan'];
        $noRujukan         = $rs->fields['no_rujukan'];//$detail_sep['response']['noRujukan'];
        $kdperujuk         = $rs->fields['kdprovider'];
        $nmperujuk         = $rs->fields['nmprovider'];
        $tglpulang         = $detail_sep['response']['tglPulang'];
        $tglRujukan        = $rs->fields['tgl_rujukan2'];
        $tagihan           = $detail_sep['response']['byTagihan'];
        $catatan           = $detail_sep['response']['catatan'];
        $statSep           = $detail_sep['response']['statSep']['kdStatSep'].' '.$detail_sep['response']['statSep']['ketStatSep'].' '.$detail_sep['response']['statSep']['nmStatSep'];
        $statusCOB           = $detail_sep['response']['statusCOB']['kodeCOB'].' '.$detail_sep['response']['statusCOB']['namaCOB'];

        $katarak                = $rs->fields['katarak'];
        $noskpd                 = $rs->fields['nosurat'];
        $tgl_kejadian           = $rs->fields['tgl_kejadian'];
        $keterangan_lakalantas  = $rs->fields['keterangan_lakalantas'];
        $suplesi                = $rs->fields['suplesi'];
        $nosepsuplesi           = $rs->fields['nosepsuplesi'];


              $penjaminid = explode(",", $rs->fields['penjamin']);
              $chjaminan1 = $chjaminan2 = $chjaminan3 = $chjaminan4 = '';
                $array_jamin      = array();
                foreach($penjaminid as $key => $val) {
                    $array_jamin[]  = $val;
                 }



            $respenjaminlakalantas = $base->dbQuery("SELECT nama_penjamin, kode_penjamin FROM penjamin_lakalantas  ORDER BY kode_penjamin asc ");
            //$penjaminlakalantas    = $respenjaminlakalantas->getMenu2('penjamin',$array_jamin,true, true, 0, 'id="penjamin"');
	    $penjaminlakalantas    = $respenjaminlakalantas->getMenu2('penjamin',$penjaminid[0],true,false,0, 'class="textbox" id="penjamin"');
	    $kdPropinsi		= $rs->fields['kdpropinsi'];
	    $kdKabupaten	= $rs->fields['kdkabupaten'];
	    $kdKecamatan	= $rs->fields['kdkecamatan'];
/*
        echo '<pre>';
        print_r($detail_sep);
        echo '</pre>';
*/
        
        if($jnsPelayanan=='Jalan'){
            $dranap             = 'disabled="disabled"';
            $drajal             = 'selected="selected"';
        }else{
            $dranap             = 'selected="selected"';
            $drajal             = 'disabled="disabled"';
        }


        if ($codestatus !='200'){
            $disp       = "none";
            $nosepfound = $codestatus.' '.$message;
        }
        



            $tpl->Assign(array(
              'chjaminan1'           => $chjaminan1,
              'chjaminan2'           => $chjaminan2,
              'chjaminan3'           => $chjaminan3,
              'chjaminan4'           => $chjaminan4,

              'LOKASI'              => $rs->fields['lokasilaka'],
              'chri'                => ($rs->fields['jenis_pelayanan']=='t')?'selected="selected"':'',
              'chrj'                => ($rs->fields['jenis_pelayanan']=='f')?'selected="selected"':'',
              'cheks1'                => ($rs->fields['eksekutif']=='1')?'selected="selected"':'',
              'cheks2'                => ($rs->fields['eksekutif']=='0')?'selected="selected"':'',
              'lakalantas1'                => ($rs->fields['lakalantas']=='1')?'checked="checked"':'',
              'lakalantas2'                => ($rs->fields['lakalantas']=='0')?'checked="checked"':'',
		'kdPropinsi'					=> $kdPropinsi,
		'kdKabupaten'					=> $kdKabupaten,
		'kdKecamatan'					=> $kdKecamatan,

              'kl1'                => ($rs->fields['nama_kelas_jaminan']=='1' || $rs->fields['nama_kelas_jaminan']=='KELAS I')?'selected="selected"':'',
              'kl2'                => ($rs->fields['nama_kelas_jaminan']=='2' || $rs->fields['nama_kelas_jaminan']=='KELAS II')?'selected="selected"':'',
              'kl3'                => ($rs->fields['nama_kelas_jaminan']=='3' || $rs->fields['nama_kelas_jaminan']=='KELAS III')?'selected="selected"':'',

              'PENJAMINLAKALANTAS'  => $penjaminlakalantas,
              'poly'              => $poliTujuan,
              'poly2'             => $poliTujuan_name,
              'telppasien'          => $rs->fields['mobile_nr'],
              'TAT'               => date('d M Y',strtotime($tglTAT)),
              'TMT'               => date('d M Y',strtotime($tglTMT)),
              'DINSOS'            => $dinsos,
              'MR'                => $noMr,
              'IURAN'             => $iuran,
              'SKTM'              => $noSKTM,
              'PRB'               => $prolanisPRB,
              'PISA'              => $pisa.' '.$pisa_desc,
              'NAMAPESERTA'       => $namaPeserta,
              'NOKARTU'           => $noKartu,
              'NMJNSPESERTA'      => $nmJenisPeserta,
              'NMKELAS'           => $nmKelas,
              'KDKELAS'           => $kdKelas,
              'KDPROV'            => $kdperujuk,
              'NMPROV'            => $nmperujuk,
              'VTGLCETAK'         => str_replace('00:00:00','',$tglcetak), 
              'VALAMATPROV'       => '',
              'ALMPROVIDER'       => '',
              'VTGLLAHIR'         => $tglLahir,
              'NIK'               => $nik,
              'SEX'               => $sex,
              'SEX2'              => ($sex=='P')?'Perempuan':'Laki Laki',
              'TLAHIR'            => $tglLahir,
              'CHKFASKES1'          => ($asalRujukan == 1) ? "selected='selected'" : "",
              'CHKFASKES2'          => ($asalRujukan == 2) ? "selected='selected'" : "",
              'TGLRUJUK'          => $tglRujukan,
              'CATATAN'           => $catatan,
              'VREADRUJ'          => $readonlyruj,
              'CARI'              => $cari,

              // DATA SEP
              'VNOSEP'            => $rs->fields['no_sep'],
              'SEP'               => $rs->fields['no_sep'],
              'TGLSEP'            => $tglSep,
              'VDIAG'             => $kdDiag,
              'VDIAG2'             => $kdDiag.' '.$nmDiag.'</b>',
              'JENISP'            => $jnsPelayanan,
              'KELASRAWAT'        => $kelasrawat,
              'LAKALANTAS'        => $lakalantas,
              'VPOLY'             => $dataP,
              'NORUJUK'           => $noRujukan,
              'PERUJUK'           => $kdperujuk.' '.$nmperujuk,
              'VPULANG'           => $tglpulang,
              'VRUJUK'            => $tglRujukan,
              'TAGIHAN'           => $tagihan,
              'CATATAN'           => $catatan,
              'STATSEP'           => $statSep,
              'STATCOB'           => $statusCOB,
              'DRANAP'            => $dranap,
              'DRAJAL'            => $drajal,
              'VTGLSEP'           => $tglSep,
              'LAKAA'             => ($lakalantas_a==0)?'checked="checked"':'',
              'LAKAA2'            => ($lakalantas_a==1)?'checked="checked"':'',
              'LAKAB'             => $lakalantas_b,
              'LAKALANTAS2'       => $lakalantas2,
              'CHKK1'              => ($kdKelas==1)?'selected="selected"':'disabled',
              'CHKK2'              => ($kdKelas==2)?'selected="selected"':'disabled',
              'CHKK3'              => ($kdKelas==3)?'selected="selected"':'disabled',

              'CHKKATARAK1'        => $katarak == 1 ? 'selected' : '',
              'CHKKATARAK0'        => $katarak == 0 ? 'selected' : '',
              'NOSKDP'             => $noskpd,
              'KODEDPJP'           => '',
              'VTGLKECELAKAAN'     => $tgl_kejadian,
              'VKETERANGAN'        => $keterangan_lakalantas,
		'VSUPLESI'						=> $suplesi,
              'CHKSUPLESI1'        => $suplesi == 1 ? 'selected="selected"' : '',
              'CHKSUPLESI0'        => $suplesi == 0 ? 'selected="selected"' : '',
              'NOSEPSUPLESI'       => $nosepsuplesi,

              ));

      $this->tpl =& $tpl;

        }



      function sub_act_update_data_sep($base){

        $uid = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
        $timestmp = time();
        $str = $uid."&".$timestmp;
        $secret = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
        $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;

        if($this->get_var('jp')==1){
          if($this->get_var('nmkelas') == '1'){
            $kelasnya   = 1;
          }else if($this->get_var('nmkelas') == '2'){
            $kelasnya   = 2;
          }else{
            $kelasnya   = 3;
          }
        }else{
          $kelasnya    = 3;
        }

        $new_rujukan    = array(
          'asalRujukan'         => '"'.$this->get_var('asalrujukan').'"',
          'tglRujukan'          => date('Y-m-d',strtotime($this->get_var('tgl_rujukan'))),
          'noRujukan'           => '"'.$this->get_var('no_rujukan').'"',
          'ppkRujukan'          => $this->get_var('perujuk_rs'),
        );

        $new_poli       = array(
          //'tujuan'      => $this->get_var('poly'),
          'eksekutif'       => $this->get_var('eksekutif'),
        );

        $new_cob       = array(
          'cob'             => $this->get_var('cob'),
        );

        $new_katarak      = array(
          'katarak'             => $this->get_var('katarak'),
        );

        $new_skdp      = array(
          'noSurat'   => $this->get_var('noskdp'),
          'kodeDPJP'  => $this->get_var('kodeDPJP'),
        );

        $new_jaminan   = array(
          'lakaLantas' => $this->get_var('lakalantas'),
          'penjamin'   => array(
                              'penjamin'     => str_replace('0,','',$this->get_var('penjamin')),
                              'tglKejadian'  => ($this->get_var('lakalantas')==0) ? '' : $this->get_var('tgl_kejadian'),
                              'keterangan'   => $this->get_var('keterangan'),
                              'suplesi'      => array(
                                                    'suplesi'      => $this->get_var('suplesi'),
                                                    'noSepSuplesi' => $this->get_var('no_suplesi'),
                                                    'lokasiLaka'   => array(
                                                                          'kdPropinsi'  => $this->get_var('provinsi'),
                                                                          'kdKabupaten' => $this->get_var('kabupaten'),
                                                                          'kdKecamatan' => $this->get_var('kecamatan'),                                                        
                                                                      )
                                                ),
                        ),
        );

        $data = array (
          'request'     => array(
            't_sep'  => array(
              'noSep'          => $this->get_var('sep'),
              'klsRawat'        => '"'.$kelasnya.'"',
              'noMR'            => '"'.$this->get_var('pid').'"',
              'rujukan'         => $new_rujukan,
              'catatan'         => $this->get_var('catatan'),
              'diagAwal'        => $this->get_var('diagnosa'),
              'poli'            => $new_poli,
              'cob'             => $new_cob,
              'katarak'         => $new_katarak,
              'skdp'            => $new_skdp,
              'jaminan'         => $new_jaminan,
              'noTelp'          => $this->get_var('notelp'),
              'user'            => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
                     )
            )
        );

        //$this->myprint_r($data);

        $data  = json_encode($data);
        $data    = str_replace('\n','',$data);
        $data    = str_replace('\"','',$data);    // echo "<pre>";

        //echo $data;

        $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep_update'");

        //echo $url;

        $response    = $this->_xrequest_updateSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
        $data_peserta  = json_decode($response, true);               
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];


        if($response==''){
          die($response);
        }

        $data_peserta   = json_decode($response, true);
        $codestatus     = $data_peserta['metaData']['code'];
        $message        = $data_peserta['metaData']['message'];
        $sep            = $data_peserta['response'];
        if($codestatus!=200){

          $data2        = array();
          $data2[]      = $codestatus;
          $data2[]      = $message;
          $data2[]      = $sep;

          $arr  = array(
            'hasil'                 => '0',
            'codestatus'            => $codestatus,
            'message'               => $message,
            'sep'                   => $sep,
          );
        }
        else
        {
          $data2        = array();
          $data2[]      = $codestatus;
          $data2[]      = $message;
          $data2[]      = $sep;
          $arr  = array(
            'hasil'                 => '1',
            'codestatus'            => $codestatus,
            'message'               => $message,
            'sep'                   => $sep,
          );
          //$base->db->debug =true;

          $sql = "SELECT * FROM verifikasi_bpjs WHERE sep='".$this->get_var('sep')."'";
          $rs = $base->dbquery($sql);

          $record['tgl_rujukan']            = date('Y-m-d',strtotime($this->get_var('tgl_rujukan')));
          $record['no_rujukan']             = $this->get_var('no_rujukan');
          $record['kdprovider']             = $this->get_var('perujuk_rs');

          $record['nmProvider']             = $this->get_var('nmProvider');
          $record['nmProvider']             = str_replace("\\", "", $record['nmProvider']);
          $record['nmProvider']             = str_replace("'", "\'", $record['nmProvider']);

          $record['poli_tujuan']            = $this->get_var('poly');
          $record['eksekutif']              = $this->get_var('eksekutif');
          $record['cob']                    = $cob;
          $record['lakalantas']              = $this->get_var('lakalantas');
          $record['penjamin']               = str_replace('0,','',$this->get_var('penjamin'));
          $record['lokasilaka']             = $this->get_var('lokasilaka');

          if($kelasnya == '1'){
            $kelasnya   = 'KELAS I';
          }else if($kelasnya == '2'){
            $kelasnya   = 'KELAS II';
          }else{
            $kelasnya   = 'KELAS III';
          }

          $record['nama_kelas_jaminan']     = $kelasnya;
          $record['catatan']                = $this->get_var('catatan');
          $record['diagnosa_awal']          = $this->get_var('diagnosa');

          $record['katarak']                  = $this->get_var('katarak');
          $record['tgl_kejadian']             = $this->get_var('tgl_kejadian');
          $record['keterangan_lakalantas']    = $this->get_var('keterangan');
          $record['suplesi']                  = $this->get_var('suplesi');
          $record['nosepsuplesi']             = $this->get_var('nosepsuplesi');
          $record['kdpropinsi']               = $this->get_var('provinsi');
          $record['kdkabupaten']              = $this->get_var('kabupaten');
          $record['kdkecamatan']              = $this->get_var('kecamatan');
	  $record['nosurat']                  = $this->get_var('noskdp');
          $record['kodedpjp']                 = $this->get_var('kodedpjp');
          $record['no_telp']                 = $this->get_var('notelp');
	  $record['asal_rujukan']	= $this->get_var('asalrujukan');

          $sql = $base->db->getUpdateSQL($rs,$record);

          //die($sql);

          $rss = $base->dbquery($sql);
        }
        $data = json_encode($data2);
        die($data);

      }


      function _xrequest_updateSEP($url, $hashsignature, $uid, $timestmp, $data){
          // Genarate SEP
          $session = curl_init($url);
          $arrheader =   array(
            'X-cons-id: '.$uid,
            'X-timestamp: '.$timestmp,
            'X-signature: '.$hashsignature,
            'Accept: application/xml',
            //         'Content-Type: text/xml',
            'Application/x‐www‐form‐urlencoded',
            'Content-length: '.strlen($data)
          );

          curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
          curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
          curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
          curl_setopt($session, CURLOPT_POST, 1);
          curl_setopt($session, CURLOPT_POSTFIELDS, $data);
          curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
          curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

        
          $response = curl_exec($session);
          return $response;
      }


    function sub_monitoring_verifikasi_claim($base){
      $tpl          = $base->_get_tpl("bpjs/monitoring_claim.html");
      $tglmasuk     = $this->get_var('tglmasuk',date('Y-m-d'));
      $tglkeluar    = $this->get_var('tglkeluar',date('Y-m-d'));
      $kdKelas      = $this->get_var('kelasrawat');
      $jnsPelayanan = $this->get_var('jp');
      $cari         = $this->get_var('cari');
      $status       = $this->get_var('status');



        if($jnsPelayanan=='1'){
            $dranap             = 'selected="selected"';
            $drajal             = '';
        }else{
            $dranap             = '';
            $drajal             = 'selected="selected"';
        }

      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $timestmp       = time();
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl    = $uri."Monitoring/Klaim/Tanggal/".$tglmasuk."/JnsPelayanan/".$jnsPelayanan."/status/".$status;


      $response       = $this->_send_request_monitoring($completeurl, $this->HashBPJS($base), $uid, $timestmp);
      $decode         = json_decode($response, true);

      $decode = json_decode($response, true);
      $bpjs_ref  =  $decode['response']['klaim'];

            if (is_array($bpjs_ref)){

                  foreach ($bpjs_ref as $i => $data_ref ){

          $data     .="<tr>
                            <td>".$no++."</td>
                            <td>".$data_ref['noSep']."</td>
                            <td>".$data_ref['peserta']['noKartu']."</td>
                            <td>".$data_ref['peserta']['nama']."</td>
                            <td>".$data_ref['noMR']."</td>
                            <td></td>
                            <td>".$data_ref['tglSep']."</td>
                            <td>".$data_ref['tglPulang']."</td>
                            <td>".$data_ref['jnsPelayanan']."</td>
                            <td>".$data_ref['Inacbg']['kode']."</td>
                            <td>".$data_ref['Inacbg']['kdSeverity']."</td>
                            <td>".$data_ref['Inacbg']['nama']."</td>
                            <td>".$data_ref['byTagihan']."</td>
                            <td>".$data_ref['byTarifGruper']."</td>
                            <td>".$data_ref['byTarifRS']."</td>
                            <td>".$data_ref['byTopup']."</td>
                        </tr>";
                  }

            }



        $tpl->Assign(array(
          'VDIS'                => '',
          'TGLMASUK'            => $tglmasuk,
          'TGLKELUAR'           => $tglkeluar,
          'CHKC0'               => ($cari==0)?'selected="selected"':'',
          'CHKC1'               => ($cari==1)?'selected="selected"':'',
          'CHKK1'               => ($kdKelas==1)?'selected="selected"':'',
          'CHKK2'               => ($kdKelas==2)?'selected="selected"':'',
          'CHKK3'               => ($kdKelas==3)?'selected="selected"':'',
          'DRANAP'              => $dranap,
          'DRAJAL'              => $drajal,
          'CHS1'                => ($status=='1')?'selected="selected"':'',
          'CHS2'                => ($status=='2')?'selected="selected"':'',
          'CHS3'                => ($status=='3')?'selected="selected"':'',
          'DATA'                => $data,
          ));
      $this->tpl =& $tpl;

    }


      function _send_request_monitoring($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature,
          'Accept: application/xml'
          );
                
        curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
 
        $response = curl_exec($session);
        return $response;
    
      }



    function sub_riwayat_pelayanan($base){
      $tpl          = $base->_get_tpl("bpjs/riwayat_pelayanan.html");
      $tpl->defineDynamicBlock('last_row');
			
      $cari				= trim($this->get_var('cari'));
      $tglMulai		= $this->get_var('tglMulai',date('01-m-Y'));
      $tglAkhir		= $this->get_var('tglAkhir',date('d-m-Y'));
			$tgl_mulai	= explode("-",$tglMulai);
			$tgl_mulai	= $tgl_mulai[2].'-'.$tgl_mulai[1].'-'.$tgl_mulai[0];
			$tgl_akhir	= explode("-",$tglAkhir);
			$tgl_akhir	= $tgl_akhir[2].'-'.$tgl_akhir[1].'-'.$tgl_akhir[0];
			$tpl->Assign(array(
				'CARI'				=> $cari,
				'VTGL_MULAI'	=> $tglMulai,
				'VTGL_AKHIR'	=> $tglAkhir,
			));

			if($cari != '') {
				$uid                = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
				$uri                = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
				$timestmp           = time();
				$completeurl_last   = "$uri"."monitoring/HistoriPelayanan/NoKartu/".rawurlencode($cari)."/tglAwal/$tgl_mulai/tglAkhir/$tgl_akhir";
				$response_last      = $this->_send_request_last($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
				$data_peserta_last  = json_decode($response_last, true);

				$no     = 1;
				$code   =  $data_peserta_last['metaData']['code'];
				$list_histori = $data_peserta_last['response']['histori'];
				if ($code == 200 && is_array($list_histori)){
					foreach ($list_histori as $i => $data ){
						$tgl_pulang     = $data['tglPlgSep'];
						$tgl_pulang     = date('Y',strtotime($tgl_pulang));
						$tgl_pulang     = ($tgl_pulang=='1900')?'Aktif': str_replace('00:00:00','',$data['tglPlgSep']);
						$pelayanan = ($data['jnsPelayanan'] == '1') ? 'Inap' : 'Jalan';
						$tpl->assignDynamic('last_row',array(
							'VNO'						=> $no++,
							'VSEP'	=> $data['noSep'],
							'VPPK_PELAYANAN'	=> $data['ppkPelayanan'],
							'VJNSPELAYANAN'	=> 'Rawat '.$pelayanan,
							'NMPOLY'	=> ($data['jnsPelayanan'] == '2') ? $data['poli'] : '-',
							'KELAS_RAWAT'	=> ($data['jnsPelayanan'] == '1') ? $data['kelasRawat'] : '-',
							'VDIAG2'	=> $data['diagnosa'],
							'VNO_RUJUKAN'	=> $data['noRujukan'],
							'TGLPLG'	=> ($data['tglPlgSep'] != '') ? dateparse::iddate2isodate($data['tglPlgSep']) : '',
							'TGLSEP'	=> dateparse::iddate2isodate($data['tglSep']),
						));
						$tpl->parseConcatDynamic('last_row');
					}
					
					$data_noka = $list_histori[0]['namaPeserta'];
					$data_noka .= " [ ".$list_histori[0]['noKartu']." ]";
				}else{
					$tpl->Assign('last_row','<tr><td align=center colspan=10>'.$base->getLang('Tidak Ada Data').'</td></tr>');
				}
			} else {
				$tpl->Assign('last_row','<tr><td align=center colspan=10>'.$base->getLang('Tidak Ada Data').'</td></tr>');
			}
			
			$tpl->assign(array(
				'DATA_NOKA'		=> $data_noka,
			));

      $this->tpl =& $tpl;
    }


    function sub_integrasi_inacbg($base){
          $tpl = $base->_get_tpl("bpjs/integrasi_sep_inacbg.html");
          $cari               = $this->get_var('cari');
          $uid                = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $uri                = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $timestmp           = time();
          $completeurl        = "$uri"."sep/cbg/".$cari;
          $response           = $this->_send_request_integrasi($completeurl, $this->HashBPJS2($base), $uid, $timestmp);
          $integrasi_data     = json_decode($response, true);

        $tpl->Assign(array(
          'CARI'                => $cari,
          'VKELASMIN'           => $integrasi_data['response']['pesertasep']['kelamin'],
          'VKELAS'              => $integrasi_data['response']['pesertasep']['klsRawat'],
          'VNAMA'               => $integrasi_data['response']['pesertasep']['nama'],
          'VKARTU'              => $integrasi_data['response']['pesertasep']['noKartuBpjs'],
          'VRM'                 => $integrasi_data['response']['pesertasep']['noMr'],
          'VRUJUK'              => $integrasi_data['response']['pesertasep']['noRujukan'],
          'VTANGGALLAHIR'       => $integrasi_data['response']['pesertasep']['tglLahir'],
          'VPELAYANAN'          => $integrasi_data['response']['pesertasep']['tglPelayanan'],
          'TKTPELAYANAN'        => $integrasi_data['response']['pesertasep']['tktPelayanan'],
          ));
                $this->tpl =& $tpl;
    }


      function _send_request_integrasi($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature,
          'Accept: application/xml'
          );
                
        curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
        $response = curl_exec($session);
        return $response;
    
      }


    function sub_kunjungan_peserta($base){
      $tpl = $base->_get_tpl('bpjs/kunjungan_peserta.html');
      $cari           = $this->get_var('cari');
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $timestmp       = time();
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl    = $uri."sep/integrated/Kunjungan/sep/".$cari;
      $response       = $this->_send_request_monitoring($completeurl, $this->HashBPJS($base), $uid, $timestmp);
      $decode         = json_decode($response, true);
      $detail         = $decode['response'];
      $count          = $detail['count'];
      $limit          = $detail['limit'];
      $list           = $detail['list'];
      $jumlah_row     = count($list);

/*
  echo '<pre>';
  print_r($decode);
  echo '</pre>';
*/
      $no             = 1;
      $data           = '';
      for ($x = 0; $x < $jumlah_row; $x++) {
          $status_sep     = $detail['list'][$x]['statSep']['kdStatSep'];

          if ($status_sep=='00'){
            $statusSEP      = "KLAIM BARU";
          }else if ($status_sep=='10'){
            $statusSEP      = "KALIM TERIMA CBG";
          }else if ($status_sep=='21'){
            $statusSEP      = "KLAIM LAYAK";
          }else if ($status_sep=='22'){
            $statusSEP      = "KLAIM TIDAK LAYAK";
          }else if ($status_sep=='23'){
            $statusSEP      = "KLAIM PENDING";
          }else if ($status_sep=='30'){
            $statusSEP      = "TERVERIVIKASI";
          }else if ($status_sep=='40'){
            $statusSEP      = "PROSES CABANG";
          }
          $data     .="<tr>
                            <td>".$no++."</td>
                            <td>".$detail['list'][$x]['noSep']."</td>
                            <td>".$detail['list'][$x]['peserta']['noKartu']."</td>
                            <td>".$detail['list'][$x]['peserta']['nama']."</td>
                            <td>".$detail['list'][$x]['noMR']."</td>
                            <td>".$statusSEP."</td>
                            <td>".$detail['list'][$x]['tglSep']."</td>
                            <td>".$detail['list'][$x]['tglPulang']."</td>
                            <td>".$detail['list'][$x]['jnsPelayanan']."</td>
                            <td>".$detail['list'][$x]['Inacbg']['kdInacbg']."</td>
                            <td>".$detail['list'][$x]['Inacbg']['kdSeverity']."</td>
                            <td>".$detail['list'][$x]['Inacbg']['nmInacbg']."</td>
                            <td>".$detail['list'][$x]['byTagihan']."</td>
                            <td>".$detail['list'][$x]['byTarifGruper']."</td>
                            <td>".$detail['list'][$x]['byTarifRS']."</td>
                            <td>".$detail['list'][$x]['byTopup']."</td>
                        </tr>";
      } 


        $tpl->Assign(array(
          'CARI'              => $cari,
          'DATA'                => $data,
          ));

      $this->tpl =& $tpl;

    }

		function sub_edit_sep($base){
			$sepnya        = trim($this->get_var('sepnya'));
			$regpid        = $this->get_var('regpid',0);
			$pid 	= $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
			$sql_regis	= "select a.* from v_regpatien_simple a where a.regpid=$regpid";
			$rs_regis = $base->dbQuery($sql_regis);
			
			$mylist['regpid'] = $regpid;
			$mylist['sepnya'] = $sepnya;

			$result = implode("|",$mylist);
			die($result);
			
			//$base->db->debug =true;
	    $cek 	= $base->dbgetOne("select count(*) from verifikasi_bpjs where  sep='".$sepnya."' AND regpid=".$regpid);
			if($cek == 0){
				$ok1    = $base->dbQuery("update regpatient set no_sep='".$sepnya."' where regpid=".$regpid);
				$ok2    = $base->dbQuery("insert into verifikasi_bpjs (sep,pid,regpid,create_id,create_time) values ('".$sepnya."','".$pid."','".$regpid."','".$this->S['userdata']->pid."',now())");
			} else {
				$ok1    = $base->dbQuery("update regpatient set no_sep='".$sepnya."' where regpid=".$regpid);
				$ok2    = $base->dbQuery("update verifikasi_bpjs set sep='".$sepnya."',pid='".$pid."' where regpid=".$regpid);
			}
			$mylist['regpid'] = $regpid;
			$mylist['sepnya'] = $sepnya;

			$result = implode("|",$mylist);
			die($result);
    }
    
    // update ktp waktu verifikasi bpjs
    function sub_update_ktp_act_rest($base){
      $pid        = $this->get_var('pid');
      $ktp        = $this->get_var('ktp');
      
      $sql        = "UPDATE person SET nat_id_nr='".$ktp."' WHERE pid=".$pid;
      $ok         = $base->dbquery($sql);
      
      if($ok){
        $result = "success";
      } else {
        $result = "failed";
      }

      die($result);
    }
    
    ############################################### Control Pannel ################################################################
    function sub_control_panel($base){
      #$base->db->debug = true;
      $tpl = $base->_get_tpl('bpjs/control_panel.html');
      
      $tpl->defineDynamicBlock('row');
      $data = $this->get_var('data');
      $deskripsi = $this->get_var('deskripsi');
      $cgid = $this->get_var('cgid');
      $mod = $this->get_var('mod');   
      $sql_cb = "select cg_name,cgid from configs_group order by cg_urutan";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmb = $rs_cb->getmenu2('cgid',$cgid,true,false,0,'class="textbox"'); 
      
      $tpl->assign(array(
        'TITLE'     => $img.$base->getLang('Control Panel'),
        'DESC'      => $base->getLang('Deskripsi'),
        'DATA'      => $base->getLang('Data'),
        'TYPE'      => $base->getLang('Tipe'),
        'Group'     => $base->getLang('Group'),
        'VDESKRIPSI'=> $deskripsi,
        'vdata'     => $data,
        'CBGROUP'   => $cmb,
        'MOD'       => $mod,
        'SID'       => MYSID,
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
                  WHERE a.cgid = b.cgid AND a.is_show is true  AND b.cgid=22
                      {$addsql})          
                  UNION ALL         
                  (SELECT  a.confname, a.keterangan as description, a.data, '' as data_type, a.cgid, b.cg_name, b.cg_urutan, 2 as conftype, a.is_editable
                  FROM configs a, configs_group b
                  WHERE a.cgid = b.cgid AND a.is_show is true AND b.cgid=22
                      {$addsql2} )
              ) aa
              ORDER BY aa.cg_urutan, aa.cg_name, aa.description";
  
      $rs  = $base->dbQuery($sql);
      if($rs->EOF)
      {
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
      }
      while(!$rs->EOF)
      {
        if($old_group != $rs->fields['cgid'])
          $configsub = '<tr><td colspan="3" class="red"><strong>'.strtoupper($rs->fields['cg_name']).'</strong></td></tr>';
        else
          $configsub = '';
        
        if($rs->fields['is_editable']=='t')
          $desc = '<a href="?mod=edit_masterdata_control_panel&confname='.$rs->fields['confname'].'&type='.$rs->fields['conftype'].'&'.MYSID.'" onClick="NewWindow(this.href,\'\',600,260,\'auto\');return false;">'.$rs->fields['description'].'</a>';
        else
          $desc = $rs->fields['description'];
        
        $tpl->assignDynamic('row',array(
          'CONFIGSUB' => $configsub,
          'VCONFNAME' => $rs->fields['confname'],
          'VDESC'   => $desc,
          'VDATA'   => $rs->fields['data'],
          'VTYPE'   => $rs->fields['data_type'],
          'TYPE'    => $rs->fields['conftype']
        ));
        $tpl->parseConcatDynamic('row');
        
        $old_group = $rs->fields['cgid'];     
        
        $rs->movenext();
      }
      $this->tpl = $tpl;
    }

############################################### SERVICE APPLICARE BY dharmadhiester ################################################################
    
    function _applicare_send_request($url, $hashsignature, $uid, $timestmp,$data){
      $session = curl_init($url);
      $arrheader =   array(
        'X-cons-id: '.$uid,
        'X-timestamp: '.$timestmp,
        'X-signature: '.$hashsignature,
        'Accept: application/json',
        'Content-Type: application/json',
        'Content-length: '.strlen($data)
      );


      curl_setopt ( $session, CURLOPT_URL, $url );
      curl_setopt ( $session, CURLOPT_HTTPHEADER, $arrheader );
      curl_setopt ( $session, CURLOPT_VERBOSE, true );
      curl_setopt ( $session, CURLOPT_SSL_VERIFYPEER, false);
      curl_setopt ( $session, CURLOPT_SSL_VERIFYHOST, false);
      curl_setopt ( $session, CURLOPT_POST, true );
      curl_setopt ( $session, CURLOPT_POSTFIELDS, $data );
      curl_setopt ( $session, CURLOPT_RETURNTRANSFER, TRUE );

      $response = curl_exec ( $session );
      return $response;
    }
     
    function sub_mapping_class($base){
      $tpl = $base->_get_tpl('bpjs/mapping_class.html');
      $tpl->defineDynamicBlock('row');

      $rs   = $base->dbQuery("select * from hotel_class where is_temp_closed='f' and is_delete='f' order by urutan asc");
      $no   = 1;
      while (!$rs->EOF)
      {
        $res_mapping = $base->dbQuery("
                    (SELECT 'LAIN LAIN' as nama_mapping,'NON' as kode_mapping)
                      UNION ALL
                    (SELECT 'VVIP' as nama_mapping,'VVP' as kode_mapping)
                      UNION ALL
                    (SELECT 'VIP' as nama_mapping,'VIP' as kode_mapping)
                      UNION ALL
                    (SELECT 'UTAMA' as nama_mapping,'UTM' as kode_mapping)
                      UNION ALL
                    (SELECT 'KELAS 1' as nama_mapping,'KL1' as kode_mapping)
                      UNION ALL
                    (SELECT 'KELAS 2' as nama_mapping,'KL2' as kode_mapping)
                      UNION ALL
                    (SELECT 'KELAS 3' as nama_mapping,'KL3' as kode_mapping)
                      UNION ALL
                    (SELECT 'ICU' as nama_mapping,'ICU' as kode_mapping)
                      UNION ALL
                    (SELECT 'ICCU' as nama_mapping,'ICC' as kode_mapping)
                      UNION ALL
                    (SELECT 'NICU' as nama_mapping,'NIC' as kode_mapping)
                      UNION ALL
                    (SELECT 'PICU' as nama_mapping,'PIC' as kode_mapping)
                      UNION ALL
                    (SELECT 'IGD' as nama_mapping,'IGD' as kode_mapping)
                      UNION ALL
                    (SELECT 'UGD' as nama_mapping,'UGD' as kode_mapping)
                      UNION ALL
                    (SELECT 'RUANG BERSALIN' as nama_mapping,'SAL' as kode_mapping)
                      UNION ALL
                    (SELECT 'HCU' as nama_mapping,'HCU' as kode_mapping)
                      UNION ALL
                    (SELECT 'RUANG ISOLASI' as nama_mapping,'ISO' as kode_mapping)
                    ");
        $cbo_mapping = $res_mapping->getMenu2('perujuk_rs', $rs->fields['applicare_code'],true,false,0,'id="'.$rs->fields['hcid'].'"');
      
        $tpl->assignDynamic('row', array(
          'VNO'               => $no++,
          'VRS'               => $rs->fields['class_name'],
          'VMAPPING'          => $cbo_mapping,
          'HCID'              => $rs->fields['hcid'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
        'RS NAME' => $vcompanyname,
      ));
      $this->tpl =& $tpl;
    }

    function sub_insert_class($base){
      $tpl = $base->_get_tpl('bpjs/insert_class.html');
      $tpl->defineDynamicBlock('row');

      $rs   = $base->dbQuery("select * from hotel_class order by urutan asc");
      $no   = 1;
      while (!$rs->EOF)
      {
        $rsroom     = $base->dbQuery("select * from hotel_room where hcid=".$rs->fields['hcid']." and is_del <> 't'");
        while (!$rsroom->EOF)
        {
          $roomname    .= '-'.$rsroom->fields['room_prefix'].' '.$rsroom->fields['room_nr'].'<br>';
          $rsroom->moveNext();
        }

        $tpl->assignDynamic('row', array(
          'VNO'               => $no++,
          'VRS'               => $rs->fields['class_name'],
          'VMAPPING'          => $rs->fields['applicare_code'],
          'HCID'              => $rs->fields['hcid'],
          'VRUANG'            => $roomname,
        ));
        $roomname = '';
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
        'RS NAME' => $vcompanyname,
      ));
      $this->tpl =& $tpl;

    }

    function sub_update_class($base){
      $tpl = $base->_get_tpl('bpjs/update_class.html');
      $tpl->defineDynamicBlock('row');

      $rs   = $base->dbQuery("select * from hotel_class order by urutan asc");
      $no   = 1;
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'VNO'               => $no++,
          'VRS'               => $rs->fields['class_name'],
          'VMAPPING'          => $rs->fields['applicare_code'],
          'HCID'              => $rs->fields['hcid'],
        ));
  
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
          'RS NAME' => $vcompanyname,
      ));
      $this->tpl =& $tpl;

    }
    
    function sub_mapping_act($base){
      $hcid     = $this->get_var('hcid');
      // $base->db->debug =true;
      $kode_kelas_mapping     = $this->get_var('kode_kelas_mapping');

      $ok  = $base->dbquery("update hotel_class set applicare_code='".$kode_kelas_mapping."' where hcid=".$hcid);

      if ($ok){
        die("<script language='javascript'>alert('Mapping Berhasil'); window.opener.location.reload();window.close();</script>");
      }else{
        die ("ERROR!!");
      }
    }

    function sub_send_mapping_room_applicare($base){
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $ppk_pelayanan  = $base->dbgetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $cari           = $this->get_var('cari');
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bpjs_applicare_link'");
      $hcid           = $this->get_var('hcid');
      $applicare_code = $base->dbGetOne("select applicare_code from hotel_class where hcid=".$hcid);

      $completeurl    = $uri.'bed/create/'.$ppk_pelayanan;

      $rs_ruang       = $base->dbQuery("SELECT a.hrid,a.room_prefix,a.room_nr,a.room_applicare_code,
                                          (SELECT COUNT(b.hbid) FROM hotel_bed b
                                           WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
                                          a.room_location 
                                        FROM hotel_room a
                                        WHERE a.hcid=".$hcid." AND
                                          a.is_temporary_closed='f' AND
                                          a.is_del='f' ORDER BY a.room_nr");
      $response   = '';
      $no=1;
      while (!$rs_ruang->EOF)
      {
        $jml_empty_beds     = $this->_jumlah_empty_bed($base,$rs_ruang->fields['hrid']);
        $data = array(
                  'kodekelas'           => $applicare_code,
                  'koderuang'           => $rs_ruang->fields['room_applicare_code'],
                  'namaruang'           => $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'],
                  'kapasitas'           => $rs_ruang->fields['jml_bed'],
                  'tersedia'            => $jml_empty_beds,
                  'tersediapria'        => "0",
                  'tersediapriawanita'  => "0",
                );
        $data = trim(json_encode($data),'[]');
        $data           = str_replace('\n','',$data);
        $data           = str_replace('\"','',$data);

        $timestmp       = time();
        $response       = $this->_applicare_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $resmessage     = json_decode($response, true);
        $messagestatus  .= "<tr>
                                <td height=40>
                                  <br><b style=color:red>Applicares Response : </b>&nbsp;&nbsp;
                                   ".$rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr']." ". $resmessage['metadata']['message'].'<br><br>
                                </td>
                            </tr>';

        $rs_ruang->moveNext();
      }

      echo '<h1>RESPONSE INPUT DATA RUANGAN</h1>

            <div class="listing">
              <table width="100%" style="font-size:1em">
                '.$messagestatus.'
              </table>
              <div style="margin:auto; text-align:center">
                <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">&nbsp;
                <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
              </div>
            </div>';
    }
     
    function sub_update_room_applicare($base){
      //$base->db->debug =true;
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $ppk_pelayanan  = $base->dbgetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $cari           = $this->get_var('cari');
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bpjs_applicare_link'");
      $hcid           = $this->get_var('hcid');
      $applicare_code = $base->dbGetOne("select applicare_code from hotel_class where hcid=".$hcid);

      $completeurl    = $uri.'bed/update/'.$ppk_pelayanan;

      $rs_ruang       = $base->dbQuery("SELECT a.hrid,a.room_prefix,a.room_nr,a.room_applicare_code,
                                          (SELECT COUNT(b.hbid) FROM hotel_bed b
                                            WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
                                              a.room_location 
                                        FROM hotel_room a
                                        WHERE a.hcid=".$hcid." AND
                                          a.is_temporary_closed='f' AND
                                          a.is_del='f' ORDER BY a.room_nr");
      $response   = '';
      while (!$rs_ruang->EOF)
      {
        $jml_empty_beds     = $this->_jumlah_empty_bed($base,$rs_ruang->fields['hrid']);
        // echo  $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'].'===?'.$jml_empty_beds;
        $data = array(
                  'kodekelas'           => $applicare_code,
                  'koderuang'           => $rs_ruang->fields['room_applicare_code'],
                  'namaruang'           => $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'],
                  'kapasitas'           => $rs_ruang->fields['jml_bed'],
                  'tersedia'            => $jml_empty_beds,
                  'tersediapria'        => "0",
                  'tersediapriawanita'  => "0",
                );

        $data = trim(json_encode($data),'[]');
        $data           = str_replace('\n','',$data);
        $data           = str_replace('\"','',$data);

      print_r($completeurl);
        $timestmp       = time();
        $response       = $this->_applicare_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);

        print_r($response);
        $resmessage     = json_decode($response, true);
        $messagestatus  .= "<tr>
                              <td height=40>
                                <br><b style=color:red>Applicares Response : </b>&nbsp;&nbsp;
                                 ".$rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr']." ". $resmessage['metadata']['message'].'<br><br>
                              </td>
                            </tr>';

        $rs_ruang->moveNext();
      }
      
      echo '<h1>RESPONSE INPUT DATA RUANGAN</h1>

             <div class="listing">
                  <table width="100%" style="font-size:1em">
                            '.$messagestatus.'
                  </table>
                  <div style="margin:auto; text-align:center">
                  <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">&nbsp;
                  <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
                  </div>

            </div>';

    }
     
    function _jumlah_empty_bed($base,$hrid){
      $jml_all_beds = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                                    FROM  person f,regpatient g 
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid 
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND b.is_del='f' AND c.is_del='f' AND c.hrid=".$hrid);
    
      //hitung jumlah beds filled
      $jml_beds_filled = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                                    FROM  person f,regpatient g 
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid 
                                        LEFT JOIN (SELECT x.peid,x.hcid,x.hrid,x.hbid FROM perjanjian x WHERE  x.hcid is not null AND date(x.tgl_janji) >= date(now())  
                                ) e ON e.hbid = c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND ((c.is_booked='t' AND c.patient_in = 't') OR (c.is_booked='t' AND d.is_in_dept = 't' AND d.is_differ = 't') OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL)
                                        AND b.is_del='f' AND c.is_del='f' AND c.hrid =".$hrid);
        
      //hitung jumlah beds lockin
      $jml_beds_lockin = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                                    SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                              g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                                    FROM  person f,regpatient g 
                                    WHERE   f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                                ) d ON d.current_bed_nr=c.hbid 
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND c.is_temporary_closed = 't'
                                        AND b.is_del='f' AND c.is_del='f' AND c.hrid =".$hrid);
      //hitung jumlah empty beds
      $jml_empty_beds = $jml_all_beds - ($jml_beds_lockin + $jml_beds_filled);

      return $jml_empty_beds;
    }

    function sub_metode_agent($base){
      $tpl = $base->_get_tpl('bpjs/method_agent.html');

      // $this->sub_url_agent_method($base);  

      $url    = $base->kcfg['url']."/index.php?mod=verifikasi_bpjs_new&cmd=url_agent_method";
      $tpl->assign(array(
        'URL'             => $url,
        'KURL'            => $base->kcfg['url'],
      ));
         
      $this->tpl =& $tpl;
    }

    function sub_for_iframe($base){
      $url    = $base->kcfg['url']."/index.php?mod=verifikasi_bpjs_new&cmd=url_agent_method";
      $json = file_get_contents($url);
      $obj = json_decode($json,true);

      echo '<pre>';
        print_r($obj);
      echo '</pre>';
      die;
    }

    function sub_url_agent_method($base){
      header('Content-Type: application/json');
      $resp = "";
      $rs_ruang = $base->dbQuery("SELECT a.hrid,a.room_prefix,a.room_nr,a.room_applicare_code,b.applicare_code,
                                    (SELECT COUNT(b.hbid) FROM hotel_bed b
                                        WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
                                    a.room_location 
                                  FROM hotel_room a, hotel_class b
                                  WHERE a.hcid=b.hcid  AND
                                    -- a.hcid=".$hcid." AND
                                    a.is_temporary_closed='f' AND
                                    a.is_del='f' ORDER BY a.room_nr");
      $item = array();
      $response   = '';
      while (!$rs_ruang->EOF)
      {
        $jml_empty_beds     = $this->_jumlah_empty_bed($base,$rs_ruang->fields['hrid']);

        $item[] = array(
                  'kodekelas'           => $rs_ruang->fields['applicare_code'],
                  'koderuang'           => $rs_ruang->fields['room_applicare_code'],
                  'namaruang'           => $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'],
                  'kapasitas'           => $rs_ruang->fields['jml_bed'],
                  'tersedia'            => $jml_empty_beds,
                  'tersediapria'        => "0",
                  'tersediapriawanita'  => "0",
                  );

        $rs_ruang->moveNext();
      }
      
      $resp = array( 'response'=>array('list' => $item));
      $data = trim(json_encode($resp),'[]');
      
      // print_r($data);

      die($data);
    }
        
    function sub_mapping_room($base){
      $tpl = $base->_get_tpl('bpjs/mapping_room.html');
      $tpl->defineDynamicBlock('row');
      $hcid   = $this->get_var('hcid');
      $addsql = '';
      if ($hcid!=''){
        $addsql .= " where  hcid=".$hcid;
      }

      $res_mapping = $base->dbQuery("select class_name,hcid from hotel_class where is_temp_closed='f' and is_delete='f' order by urutan asc");
      $cbo_mapping = $res_mapping->getMenu2('hcid', $hcid,true,false,0);

      $rs   = $base->dbQuery("select * from hotel_room  {$addsql}  order by hrid asc");
      $no   = 1;
      while (!$rs->EOF)
      {
        $tpl->assignDynamic('row', array(
          'VNO'               => $no++,
          'VRS'               => $rs->fields['room_prefix'].''.$rs->fields['room_nr'],
          'HRID'              => $rs->fields['hrid'],
          'VAPCODE'           => $rs->fields['room_applicare_code'],
        ));
    
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
          'RS NAME' => $vcompanyname,
          'VKELAS'  => $cbo_mapping,
      ));
      $this->tpl =& $tpl;

    }

    function sub_mapping_room_act($base){
      // $base->db->debug =true;
      $hrid     = $this->get_var('hrid');
      $kode_room_mapping     = $this->get_var('kode_room_mapping');

      $ok  = $base->dbquery("update hotel_room set room_applicare_code='".$kode_room_mapping."' where hrid=".$hrid);

      if ($ok){
        die("<script language='javascript'>alert('Mapping Berhasil'); window.opener.location.reload();window.close();</script>");
      }else{
        die ("ERROR!!");
      }
    }
     
    function sub_applicare_update_room_all($base){
      //$base->db->debug =true;
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $ppk_pelayanan  = $base->dbgetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $cari           = $this->get_var('cari');
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bpjs_applicare_link'");
      $hcid           = $this->get_var('hcid');

      $completeurl    = $uri.'bed/update/'.$ppk_pelayanan;
      $rs_ruang       = $base->dbQuery("SELECT a.hrid,a.room_prefix,a.room_nr,a.room_applicare_code,
                                          (SELECT COUNT(b.hbid) FROM hotel_bed b
                                                            WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
                                                        a.room_location,b.applicare_code
                                          FROM hotel_room a
                                          INNER JOIN hotel_class b ON (a.hcid=b.hcid)
                                              WHERE b.is_temp_closed='f' and b.is_delete='f'  AND
                                                    a.is_temporary_closed='f' AND
                                                    a.is_del='f' and COALESCE(a.room_applicare_code,NULL) NOTNULL and COALESCE(b.applicare_code,NULL) NOTNULL
                                                    ORDER BY a.room_nr");

      $response   = '';
      while (!$rs_ruang->EOF)
      {
        $jml_empty_beds     = $this->_jumlah_empty_bed($base,$rs_ruang->fields['hrid']);
        $data = array(
                  'kodekelas'           => $rs_ruang->fields['applicare_code'],
                  'koderuang'           => $rs_ruang->fields['room_applicare_code'],
                  'namaruang'           => $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'],
                  'kapasitas'           => $rs_ruang->fields['jml_bed'],
                  'tersedia'            => $jml_empty_beds,
                  'tersediapria'        => "0",
                  'tersediapriawanita'  => "0",
                );                 

        $data = trim(json_encode($data),'[]');
        $data           = str_replace('\n','',$data);
        $data           = str_replace('\"','',$data);

        $timestmp       = time();
        $response       = $this->_applicare_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        echo '<pre>';
        print_r($response);
        echo '</pre>';
        $resmessage     = json_decode($response, true);
        $messagestatus  .= "<tr>
                                <td height=40>
                                  <br><b style=color:red>Applicares Response : </b>&nbsp;&nbsp;
                                   ".$rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr']." ". $resmessage['metadata']['message'].'<br><br>
                                </td>
                            </tr>';
                            
        $rs_ruang->moveNext();
      }
        
      echo '<h1>RESPONSE INPUT DATA RUANGAN</h1>

             <div class="listing">
                  <table width="100%" style="font-size:1em">
                            '.$messagestatus.'
                  </table>
                  <div style="margin:auto; text-align:center">
                  <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">&nbsp;
                  <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
                  </div>

            </div>';

    }

    function sub_applicare_insert_room_all($base){
      // $base->db->debug =true;
      $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $ppk_pelayanan  = $base->dbgetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'");
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $method         = $this->get_var('method');
      $cari           = $this->get_var('cari');
      $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='bpjs_applicare_link'");
      $hcid           = $this->get_var('hcid');

      $completeurl    = $uri.'bed/create/'.$ppk_pelayanan;

      $rs_ruang       = $base->dbQuery("SELECT a.hrid,a.room_prefix,a.room_nr,a.room_applicare_code,
                                          (SELECT COUNT(b.hbid) FROM hotel_bed b
                                                            WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
                                                        a.room_location,b.applicare_code
                                          FROM hotel_room a
                                          INNER JOIN hotel_class b ON (a.hcid=b.hcid)
                                              WHERE b.is_temp_closed='f' and b.is_delete='f'  AND
                                                    a.is_temporary_closed='f' AND
                                                    a.is_del='f' and COALESCE(a.room_applicare_code,NULL) NOTNULL and COALESCE(b.applicare_code,NULL) NOTNULL
                                                    ORDER BY a.room_nr");
      $response   = '';
      $no=1;
      while (!$rs_ruang->EOF)
      {
        $jml_empty_beds     = $this->_jumlah_empty_bed($base,$rs_ruang->fields['hrid']);
        $data = array(
                  'kodekelas'           => $rs_ruang->fields['applicare_code'],
                  'koderuang'           => $rs_ruang->fields['room_applicare_code'],
                  'namaruang'           => $rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr'],
                  'kapasitas'           => $rs_ruang->fields['jml_bed'],
                  'tersedia'            => $jml_empty_beds,
                  'tersediapria'        => "0",
                  'tersediapriawanita'  => "0",
                );
        $data = trim(json_encode($data),'[]');
        $data           = str_replace('\n','',$data);
        $data           = str_replace('\"','',$data);

        $timestmp       = time();
        echo '<pre>';
        print_r($data);
        echo '</pre>';
        $response       = $this->_applicare_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $resmessage     = json_decode($response, true);
        $messagestatus  .= "<tr>
                                <td height=40>
                                  <br><b style=color:red>Applicares Response : </b>&nbsp;&nbsp;
                                   ".$rs_ruang->fields['room_prefix'].' '.$rs_ruang->fields['room_nr']." ". $resmessage['metadata']['message'].'<br><br>
                                </td>
                            </tr>';

        $rs_ruang->moveNext();
      }
        
      echo '<h1>RESPONSE INPUT DATA RUANGAN</h1>

             <div class="listing">
                  <table width="100%" style="font-size:1em">
                            '.$messagestatus.'
                  </table>
                  <div style="margin:auto; text-align:center">
                  <input type="button" value="Tutup" onclick="window.close();" id="buttonsGreen">&nbsp;
                  <input type="button" value="Refresh / Kirim Ulang" onclick="window.location.reload();" id="buttonsRed">
                  </div>

            </div>';

    }

######################################################################### E-CLAIM ###################################################################

    function sub_cob_setup($base){
      $tpl        = $base->_get_tpl("bpjs/eclaim_cob.html");
      $tpl->defineDynamicBlock('row');

      $sql        = "SELECT * FROM eclaim_cob ORDER BY ecobid ASC";
      $rs         = $base->dbQuery($sql);
      
      if($rs->EOF) {
        $tpl->assign('row',"<tr><td colspan='5' align='center'>jenis tarif belum ada</td></tr>");
      } else {
        $no         = 1;
        while(!$rs->EOF)
        {    

          $tpl->assignDynamic('row',array(
                'VNO'                  => $no++,
                'ECOBID'               => $rs->fields['ecobid'],
                'NAMA'                 => $rs->fields['cob_name'],
                'KODE'                 => $rs->fields['cob_cd'],
                'PERUSAHAAN'           => $rs->fields['perusahaan'],
                'ALAMAT'               => $rs->fields['alamat'],
                'URI'                  => $rs->fields['uri_endpoint'],
                'STATUS'               => ($rs->fields['status']=='f')?'TIDAK AKTIF':'AKTIF',
          ));
          $tpl->parseConcatDynamic('row');

          $rs->moveNext();
        }
      }
      
      $this->tpl =& $tpl;

    }

    function sub_add_edit_cob($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_setup_add_cob.html");
    $ecobid       = $this->get_var('ecobid');

    if ($ecobid !=''){
      $rs       = $base->dbQuery("select * from eclaim_cob where ecobid=".$ecobid);
        $nama         = $rs->fields['cob_name'];
        $kode         = $rs->fields['cob_cd'];
        $perusahaan   = $rs->fields['perusahaan'];
        $alamat       = $rs->fields['alamat'];
        $uri          = $rs->fields['uri_endpoint'];
        $status       = $rs->fields['status'];
    }else{
        $nama         = '';
        $kode         = '';
        $perusahaan   = '';
        $alamat       = '';
        $uri          = '';
        $status       = '';
    }


      $tpl->assign(array(
                    'NAMA'                 => $nama,
                    'KODE'                 => $kode,
                    'ECOBID'               => $ecobid,
                    'PERUSAHAAN'           => $perusahaan,
                    'ALAMAT'               => $alamat,
                    'URI'                  => $uri,
                    'CH'                   => ($status=='t')?'checked="checked"':'',
      ));

          $this->tpl =& $tpl;

    }


    function sub_add_edit_cob_act($base){
      //  $base->db->debug =true;
      $ecobid      = $this->get_var('ecobid',-1);
      $nama        = $this->get_var('nama');
      $kode        = $this->get_var('kode');
      $perusahaan  = $this->get_var('perusahaan');
      $alamat      = $this->get_var('alamat');
      $uri         = $this->get_var('uri');
      $status      = $this->get_var('status','f');


      $sql  = "SELECT * FROM eclaim_cob where ecobid=".$ecobid;
      $rs = $base->dbquery($sql);

      $record = array();
      $record['cob_name']                          = $nama;
      $record['cobe_cd']                           = $kode;
      $record['perusahaan']                        = $perusahaan;
      $record['alamat']                            = $alamat;
      $record['uri_endpoint']                      = $uri;
      $record['status']                            = $status;

      if($ecobid > 0){

            $sql        = $base->db->getUpdateSQL($rs,$record);
      }else{
            $sql        = $base->db->getInsertSQL($rs,$record);
      }

      $ok               = $base->dbQuery($sql);

      if ($ok){
              die("<script language='javascript'>alert('Berhasil'); window.location.replace('index.php?mod=verifikasi_bpjs_new&cmd=cob_setup&".MYSID."')</script>");          
      }

    }


    function sub_testing($base){
      $eclaim_encrypt = $base->dbGetOne("select data from configs_rs where confname='eclaim_encrypt'");
      $request =  array(
                    "metadata"=>array(
                                  "method"=>"get_claim_data"
                                ),
                    "data"    =>array(
                                  "nomor_sep"=>"0301R00112140006067"
                                )
                  );

      $json_request = json_encode($request);

      echo '<b>HASIL ENCRIPT: <br></b>';
      $encrypted = $this->_mc_encrypt($base,$json_request);

      echo '<br><br><br>';
      echo '<b>HASIL DECRIPT: <br></b>';

      $decrypted = $this->_mc_decrypt($base,$encrypted);

      echo "$decrypted\n";         
    }

    function _mc_encrypt($base,$data) {       
      $data2 = serialize($data);
      $data2 = base64_encode($data2);
      $key  = $base->dbGetOne("select data from configs_rs where confname='eclaim_encrypt'");
      $key2 = serialize($key);
      $key2 = base64_encode($key2);

      exec("/usr/bin/php5.6 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php encrypt $data2 $key2 ",$reff);

      $enc = '';
      foreach ($reff as $k => $v) {
        $enc .= $v;
      }
      
      return $enc;

    }

    // Decryption
    function _mc_decrypt($base,$str){
      $str2 = serialize($str);
      $str2 = base64_encode($str2);
      $eclaim_encrypt = $base->dbGetOne("select data from configs_rs where confname='eclaim_encrypt'");
      $strkey2        = serialize($eclaim_encrypt);
      $strkey2        = base64_encode($strkey2);
      //echo "/usr/bin/php5 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php decrypt $str2 $strkey2";
      exec("/usr/bin/php5.6 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php decrypt $str2 $strkey2 ",$reff);

      $response = '';
      foreach($reff as $x => $response) {
        $response = $response;
      }

      return $response;
    }
    
    function _eclaim_send_services($url, $post){
      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");  
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_POSTFIELDS,$post);
      curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); 
      curl_setopt($ch, CURLOPT_HTTPHEADER, array(                                                                          
        'Content-Type: application/text',                                                                                
        'Content-Length: ' . strlen($post))                                                                       
      );  
      $result = curl_exec($ch);

      curl_close($ch);  // Seems like good practice
      $result          = str_replace('----BEGIN ENCRYPTED DATA----','',$result);
      $result          = str_replace('----END ENCRYPTED DATA----','',$result);

      return $result;
    }
    

    function sub_eclaim_list_patient($base){
      // if($this->S['userdata']->pid==1)$base->db->debug =true;
      $tpl = $base->_get_tpl('bpjs/eclaim_list_patient.html');
      $tpl->defineDynamicBlock('row');
      $start            = $this->get_var('tgl1',date('d-m-Y'));   
      $end              = $this->get_var('tgl2',date('d-m-Y')); 
      $tipe             = $this->get_var('tipe'); 
      $sep              = $this->get_var('sep'); 
      $statusf          = $this->get_var('statusf'); 
      $rm               = $this->get_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('rm')))));
      // $rm               = $this->return_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('rm')))));
      $oldrm      = $this->get_var('oldrm');
      $firm_bpjs        = $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");

      $stf        = "SELECT 'FINAL' as status,'t' as statusf 
                      UNION ALL
                     SELECT 'BELUM FINAL' as status,'f' as statusf
                    ";
      $rsstf      = $base->dbquery($stf);
      $statusx    = $rsstf->getMenu2('statusf',$statusf,true,false,0,' class="textbox" id="statusf"');

      $addsql = '';
      $rm = str_replace('-','',$rm);
      if ($this->get_var('rm') !=''){
        $addsql       .= " AND b.pid=".$rm;
      }

      if ($tipe !=''){
        $addsql       .= " AND a.is_inpatient='".$tipe."'";
      }

      if ($oldrm !=''){
        $addsql       .= " AND b.old_rm='".$oldrm."'";
      }

      if ($sep !=''){
        $addsql       .= " AND upper(d.sep)=upper('".$sep."')";
      }

      if ($statusf !=''){
        $addsql       .= " AND coalesce(e.finalisasi,'f')='".$statusf."'";
      }

      $sql = "SELECT a.no_reg,a.pid,a.regpid,a.is_inpatient,b.old_rm,d.nama_kelas_jaminan,
                  b.name_real as nama_pasien,
                  c.name_real as nama_dokter,
                  d.no_kartu,
                  d.sep,
                  date (b.date_birth) as tanggal_lahir,
                  date (a.reg_date) as tanggal_masuk,
                  date (a.discharge_date) as tanggal_keluar,
                  to_char (a.reg_date,'dd Mon YYYY') as tanggal_masuk_view,
                  to_char (a.discharge_date,'dd Mon YYYY') as tanggal_keluar_view,
                  (CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.finalisasi,
                  (CASE WHEN l.dijamin_sejumlah_uang > 0 
                   THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
                  e.tarif_alternatif_kelas1,e.tarif_alternatif_kelas2,e.tarif_alternatif_kelasvip,
                  e.naik_kelas,e.value_naik_kelas,e.kelas_kirim,
                  tarif_cbg,tarif_sp,tarif_prothesis,tarif_sinv,tarif_sdrug,tarif_subacute,tarif_cronic                                      
              FROM regpatient a
                  INNER JOIN person b ON (a.pid = b.pid)
                  INNER JOIN person c ON (a.doctor_id = c.pid)
                  INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                  LEFT JOIN history_cbg e ON (a.regpid=e.regpid)
                  LEFT JOIN (
                      SELECT SUM(amount+potongan) AS allbill,SUM(case when is_fix=1 then potongan else amount end) as dijamin,regpid
                      FROM bill_patient_row 
                      GROUP BY regpid
                  ) k ON (a.regpid=k.regpid)
                  LEFT JOIN (
                      SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                      FROM bill_patient aa
                          LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                      WHERE bb.pay_type=3 AND ifirm_id IN ($firm_bpjs)
                      GROUP BY regpid, bb.ifirm_id
                  ) l ON (a.regpid=l.regpid)
                  LEFT JOIN (
                      SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                      FROM bill_patient aa
                          LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                      WHERE bb.pay_type=1
                      GROUP BY regpid
                  ) m ON (a.regpid=m.regpid)
              WHERE date (reg_date) BETWEEN DATE ('".$start."') AND DATE ('".$end."')
                    --AND a.is_discharged ='t' AND date(a.discharge_date) IS NOT NULL 
										--AND (CASE WHEN l.dijamin_sejumlah_uang > 0 
										--			THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) > 0                              
                    {$addsql}
							ORDER BY a.regpid ASC
              ";
      // $this->myprint_r($sql);
      $rs = $base->dbQUery($sql);

      $no = 1;
      if ($rs->EOF){
        $tpl->Assign('row','<tr><td align=center colspan=8>'.$base->getLang('Tidak Ada Data').'</td></tr>');
      }

      while (!$rs->EOF)
      {
        if ($rs->fields['kelas_kartu']=='KELAS I'){
            $kelas_kartu      = 1;
        }else if ($rs->fields['kelas_kartu']=='KELAS II'){
            $kelas_kartu      = 2;
        }else if ($rs->fields['kelas_kartu']=='KELAS III'){
            $kelas_kartu      = 3;
        }else{
            $kelas_kartu      = '';
        }

        $naik_kelas         = $rs->fields['naik_kelas'];

        if ($naik_kelas=='t'){
          //$total  =   $rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];
          // selisih nya di ambil dari tarif_cbg aja g usah sama special nya

          $total  = $rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];

          if ($rs->fields['value_naik_kelas'] == 'kelas_1'){
              $tipe_naik_kelas        = "Selisih Kelas BPJS";
              $kelas_alt              = 1;
              $nominal_selisih_kelas  =  $rs->fields['tarif_cbg'] - $rs->fields['tarif_alternatif_kelas1'];

          }elseif ($rs->fields['value_naik_kelas'] == 'kelas_2'){
              $tipe_naik_kelas        = "Selisih Kelas BPJS";
              $kelas_alt              = 2;
              $nominal_selisih_kelas  =  $rs->fields['tarif_cbg'] - $rs->fields['tarif_alternatif_kelas2'];
          }elseif ($rs->fields['value_naik_kelas'] == 'vip'){
              $tipe_naik_kelas        = "Selisih Kelas NON BPJS";
              $kelas_alt              = 'vip';
              $nominal_selisih_kelas  =  $rs->fields['tarif_cbg'] - $rs->fields['dijamin'];
          }
          
          // echo $rs->fields['kelas_kirim'].'---------'.$kelas_alt;
        }

        $tpl->assignDynamic('row', array(
          'VNO'                       => $no++,
          'STATUS'                    => ($rs->fields['finalisasi']=='t')?'FINAL':'BELUM FINAL',
          'VPASIEN'                   => $rs->fields['nama_pasien'],
          'VNOREG'                    => $rs->fields['no_reg'],
          'REGPID'                    => $rs->fields['regpid'],
          'VLAHIR'                    => $rs->fields['tanggal_lahir'],
          'VNOKA'                     => $rs->fields['no_kartu'],
          'VSEP'                      => $rs->fields['sep'],
          'VRM'                       => ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])),
          'VSEX'                      => ($rs->fields['gender']==2)?'Perempuan':'Laki Laki',

          'NOKA'                      => $rs->fields['no_kartu'],
          'SEP'                       => $rs->fields['sep'],
          'RMVIEW'                    => ($rs->fields['old_rm']!='')?str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])).' / '.$rs->fields['old_rm']:$this->get_medical_record_id($rs->fields['pid']),
          'RM'     => ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])),
//          'RM'                        => $this->get_medical_record_id($rs->fields['pid']),
          'NAMA'                      => $rs->fields['nama_pasien'],
          'GENDER'                    => $rs->fields['gender'],
          'TGLLAHIR'                  => $rs->fields['tanggal_lahir'],
          'TARIFRS'                   => $this->format_money($base,$rs->fields['dijamin']),
          'TAK1'                   => $this->format_money($base,$rs->fields['tarif_alternatif_kelas1']),
          'TAK2'                   => $this->format_money($base,$rs->fields['tarif_alternatif_kelas2']),
          'TAK3'                   => $this->format_money($base,$rs->fields['tarif_alternatif_kelasvip']),
          'VTIPE'                     => ($rs->fields['is_inpatient']=='t')?'Rawat Inap':'Rawat Jalan',
          'VTGL'                      => $rs->fields['tanggal_masuk_view'].' s/d '.$rs->fields['tanggal_keluar_view'],
          'TS'                        => $tipe_naik_kelas,
          'ST'                        => $this->format_money($base,abs($nominal_selisih_kelas)),
          'KELASKARTU'                => 'Kelas Tanggungan : '.$rs->fields['nama_kelas_jaminan']
        ));
  
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
        'tgl1'          => $start,
        'tgl2'          => $end,
        'VRM'           => $this->get_var('rm'),
        'VOLDRM'    => $oldrm,
        'SEP'           => $this->get_var('sep'),
        'CHTRI'         => ($tipe=='t')?'selected="selected"':'',
        'CHTRJ'         => ($tipe=='f')?'selected="selected"':'',
        'STATUSF'       => $statusx,
      ));

      $this->tpl =& $tpl;
    }




	function sub_detail_eclaim_popup($base){
		// $base->db->debug =true;
    
		//kalo session login'a habis
		//login ulang dulu, biar ga error nyari NIK'a
		if(!is_object($this->S['userdata'])) { 
			$submod=$this->get_var('mod');
			$subcmd=$this->get_var('cmd');
			die("<script>var x = screen.width/2 - 450/2; var y = screen.height/2 - 500/2; window.open('{$base->kcfg['url']}login.php?mod=mainlogin&submod=".$submod."&subcmd=".$subcmd."&".MYSID."', 'blew', 'width=450, height=400,left='+x+',top='+y);</script>");
		}
		
		$tpl = $base->_get_tpl("bpjs/detail_eclaim_popup.html");
		$tpl->defineDynamicBlock(array('row_icd9','row_icd10'));
		$regpid			= $this->get_var('regpid');
		$kelas_rs		= 'KELAS '.$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
		$firm_bpjs	= $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");
		$coder_nik	= $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);

		$sql = "SELECT x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,b.date_birth,
								b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
								date (b.date_birth) as tanggal_lahir,date (a.reg_date) as tanggal_masuk,
								date (a.discharge_date) as tanggal_keluar,
								(CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.ifirm_name,
								to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
								to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
								(CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE j.weight::varchar END) as weight,
								(CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
										ELSE  (date(a.discharge_date) - date(a.reg_date)+1 ) END) as los,
								(CASE WHEN l.dijamin_sejumlah_uang > 0 
										THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
								to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
								y.nama_tarif,b.old_rm,
                ( CASE WHEN coalesce(tarif_rs_non_bedah,0) <> 0 THEN tarif_rs_non_bedah  ELSE coalesce(nonbedah,0)  END ) as tarif_rs_non_bedah,
								( CASE WHEN coalesce(tarif_rs_bedah,0) <> 0 THEN tarif_rs_bedah  ELSE coalesce(bedah,0)  END ) as tarif_rs_bedah,
								( CASE WHEN coalesce(tarif_rs_konsultasi,0) <> 0 THEN tarif_rs_konsultasi  ELSE coalesce(konsul,0)  END ) as tarif_rs_konsultasi,
								( CASE WHEN coalesce(tarif_rs_keperawatan,0) <> 0 THEN tarif_rs_keperawatan  ELSE coalesce(keperawatan,0) END ) as tarif_rs_keperawatan,
								( CASE WHEN coalesce(tarif_rs_penunjang,0) <> 0 THEN tarif_rs_penunjang  ELSE coalesce(penunjang,0)  END ) as tarif_rs_penunjang,
								( CASE WHEN coalesce(tarif_rs_radiologi,0) <> 0 THEN tarif_rs_radiologi  ELSE coalesce(radiologi,0) END ) as tarif_rs_radiologi,
								( CASE WHEN coalesce(tarif_rs_laboratorium,0) <> 0 THEN tarif_rs_laboratorium  ELSE coalesce(laboratorium,0) END ) as tarif_rs_laboratorium,
								( CASE WHEN coalesce(tarif_rs_pelayanan_darah,0) <> 0 THEN tarif_rs_pelayanan_darah  ELSE coalesce(darah,0)  END ) as tarif_rs_pelayanan_darah,
								( CASE WHEN coalesce(tarif_rs_rehabilitasi,0) <> 0 THEN  tarif_rs_rehabilitasi  ELSE coalesce(rehab,0) END ) as tarif_rs_rehabilitasi,
								( CASE WHEN coalesce(tarif_rs_kamar,0) <> 0 THEN tarif_rs_kamar  ELSE coalesce(kamar,0) END ) as tarif_rs_kamar,
								( CASE WHEN coalesce(tarif_rs_rawat_intensif,0) <> 0 THEN tarif_rs_rawat_intensif  ELSE coalesce(intensif,0) END ) as tarif_rs_rawat_intensif,
								( CASE WHEN coalesce(tarif_rs_obat,0) <> 0 THEN tarif_rs_obat  ELSE coalesce(obat,0)  END ) as tarif_rs_obat,
								( CASE WHEN coalesce(tarif_rs_alkes,0) <> 0 THEN tarif_rs_alkes  ELSE coalesce(alkes,0)  END ) as tarif_rs_alkes,
								( CASE WHEN coalesce(tarif_rs_bmhp,0) <> 0 THEN tarif_rs_bmhp  ELSE coalesce(bmhp,0) END ) as tarif_rs_bmhp,
								( CASE WHEN coalesce(tarif_rs_sewa_alat,0) <> 0 THEN tarif_rs_sewa_alat  ELSE coalesce(peralatan,0) END ) as tarif_rs_sewa_alat
						FROM regpatient a
								INNER JOIN person b ON (a.pid = b.pid)
								INNER JOIN person c ON (a.doctor_id = c.pid)
								INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
								INNER JOIN insurance_firm e ON (a.ifirm_id=e.ifirm_id)
								LEFT JOIN history_cbg x ON (a.regpid=x.regpid)
								LEFT JOIN general j ON (a.regpid=j.regpid)
								LEFT JOIN (
										SELECT SUM(amount+potongan) AS allbill,SUM(case when is_fix=1 then potongan else amount end) as dijamin,regpid
										FROM bill_patient_row 
										GROUP BY regpid
								) k ON (a.regpid=k.regpid)
								LEFT JOIN (
										SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
										FROM bill_patient aa
												LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
										WHERE bb.pay_type=3 AND ifirm_id IN ($firm_bpjs)
										GROUP BY regpid, bb.ifirm_id
								) l ON (a.regpid=l.regpid)
								LEFT JOIN (
										SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
										FROM bill_patient aa
												LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
										WHERE bb.pay_type=1
										GROUP BY regpid
								) m ON (a.regpid=m.regpid)
								LEFT JOIN mom_child n ON (a.regpid=n.child_regpid)
								LEFT JOIN eclaim_jenis_tarif y ON (x.kode_tarif=y.kode_tarif)
								LEFT JOIN (
										SELECT 
												SUM(CASE WHEN bphid=3 AND is_konsul <> 't' AND b.tdkcode NOT IN ('TP070', 'TP067', 'TP068', 'TP069') THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as nonbedah,
												SUM(CASE WHEN is_konsul <> 't' AND b.tdkcode IN ('TP070', 'TP067', 'TP068', 'TP069') THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as keperawatan,
												SUM(CASE WHEN ((a.bphid =8) or (b.is_konsul='t')) THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as konsul,
												a.regpid
										FROM bill_patient_row a
												LEFT JOIN poly_tdk_list b ON (a.base_id = b.ptiid)
										WHERE a.regpid = {$regpid} AND
												-- is_konsul <> 't' AND
												a.bphid IN (3,8)
										GROUP BY a.regpid
								) t_nbedah ON (t_nbedah.regpid=a.regpid)
								LEFT JOIN (
                      SELECT 
													SUM(CASE WHEN ((a.bphid=5) or a.bphid_assign=5) THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as radiologi,
													SUM(CASE WHEN ((a.bphid=4) or a.bphid_assign=4) THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as laboratorium,
													SUM(CASE WHEN a.bphid=48 THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as rehab,
													SUM(CASE WHEN (a.bphid IN (49,42,26,1,24) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN
															(case when is_fix=1 then potongan else amount end) 
															WHEN (a.bphid IN (17) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN 
															(case when is_fix=1 then potongan else amount end) 
															ELSE 0 END
													) as penunjang,
													SUM(CASE WHEN (a.bphid IN (7) AND a.hcid NOT IN (9,10,8,12))  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as kamar,
													SUM(CASE WHEN a.bphid IN (7) AND a.hcid IN (9,10,8,12)  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as intensif,
													SUM(CASE WHEN a.bphid IN (33)  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as darah,
													SUM(CASE WHEN a.bphid IN (16,30) AND mb.kel_brg='OBAT' THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as obat,
													SUM(CASE WHEN a.bphid IN (16,30) AND mb.kel_brg='ALKES' THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as alkes,
													SUM(CASE WHEN a.bphid IN (2)  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as peralatan,
													SUM(CASE WHEN a.bphid IN (9,10,11,29,14)  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as bedah,
													SUM(CASE WHEN a.bphid IN (40)  THEN (case when is_fix=1 then potongan else amount end) ELSE 0 END) as bmhp,
													a.regpid
                      FROM bill_patient_row a
													LEFT JOIN mst_barang mb on (a.base_id=mb.mbid)
													LEFT JOIN equipment eq on (a.base_id=eq.eqid)
                      WHERE a.regpid = {$regpid} AND
													(a.bphid IN (2,4,5,16,20,30,10,11,29,9,48,49,42,26,1,24,33,40,7,33,14,17))
                      GROUP BY a.regpid
								) t_tarif ON (t_tarif.regpid=a.regpid)
						WHERE  a.regpid={$regpid}
						";
      // $this->myprint_r($sql);
      $rs = $base->dbQUery($sql);

      $umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4))-1;

      $kel = "SELECT 'Atas Persetujuan Dokter' as status_keluar,1 as id 
							UNION ALL
							SELECT 'Di Rujuk' as status_keluar, 2 as id
							UNION ALL
							SELECT 'Atas Permintaan Pasien' as status_keluar,3 as id 
							UNION ALL
							SELECT 'Meninggal Dunia' as status_keluar, 4 as id ";
      $rskel	= $base->dbquery($kel);
			$cara_keluar = ($rs->fields['cara_keluar'] == '' ) ? 1 : $rs->fields['cara_keluar'] ;
      $cb_kel	= $rskel->getMenu2('keluar',$cara_keluar,true,false,0,' class="textbox" id="keluar"');

      $jtec        	= "SELECT  nama_tarif,kode_tarif FROM eclaim_jenis_tarif WHERE is_aktif = 't' order by kode_tarif asc";
      $rsjtec      	= $base->dbquery($jtec);
      $jenis_tarif	= $rsjtec->getMenu2('kode_tarif',$rs->fields['kode_tarif'],false,false,0,' class="textbox" id="kodetarif"');

      $payor        = "SELECT  payment_plan_name,code FROM eclaim_payor order by epid asc";
      $rspayor      = $base->dbquery($payor);
      $cbpayor_cd   = $rspayor->getMenu2('payor_cd',$rs->fields['payor_cd'],false,false,0,' class="textbox" id="payor_cd"');
          
      $rs_icd10     = $base->dbQuery("SELECT a.paid,b.icdid,b.kode,b.nama,a.is_utama from patient_icd_eklaim a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
      $icdview      = '';
      $icdsend      = '';
      
			if($rs_icd10->EOF) {
				$tpl->assign('row_icd10','');
			} else {
				while (!$rs_icd10->EOF)
				{  
					if ($rs_icd10->fields['is_utama'] =='t'){
						$icdx     = 'Utama';
					}else{
						$icdx     = 'Sekunder';
					}
					$icdview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rs_icd10->fields['nama'].'  <b>'.$rs_icd10->fields['kode'].'</b><i style=" color:#999; margin-left:1%">'.$icdx.'</i></div>';
					$icdsend  .= $rs_icd10->fields['kode']."-";
					
					$tpl->assignDynamic('row_icd10',array(
						'paid'			=> $rs_icd10->fields['paid'],
						'kode'			=> $rs_icd10->fields['kode'],
						'nama'			=> $rs_icd10->fields['nama'],
						'is_utama'	=> ($rs_icd10->fields['is_utama'] == 't') ? false : true,
					));
					$tpl->parseConcatDynamic('row_icd10');

					$rs_icd10->moveNext();
				}
			}
      $icdview      .= '';
      $icdsend      .= '-';
      $icdsend      = str_replace('--','',$icdsend);

      $sql_diag9           = "SELECT b.code , b.str,a.picd9
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      $icd9send     = '';
			
			if($rsx9->EOF) {
				$tpl->assign('row_icd9','');
			} else {
				while (!$rsx9->EOF)
				{
					$icd9view  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rsx9->fields['str'].'  <b>'.$rsx9->fields['code'].'</b></div>';
					$icd9send  .= $rsx9->fields['code']."-";
					
					$tpl->assignDynamic('row_icd9',array(
						'paid'			=> $rsx9->fields['picd9'],
						'kode'			=> $rsx9->fields['code'],
						'nama'			=> $rsx9->fields['str'],
					));
					$tpl->parseConcatDynamic('row_icd9');

					$rsx9->moveNext();
				}
			}

      $icd9send      .= '-';
      $icd9send      = str_replace('--','',$icd9send);

      if (strtoupper($rs->fields['nama_kelas_jaminan']) =='KELAS I'){
            $kelasjaminan       = 1;
      }else if (strtoupper($rs->fields['nama_kelas_jaminan'])=='KELAS II'){
            $kelasjaminan       = 2;
      }else if (strtoupper($rs->fields['nama_kelas_jaminan'])=='KELAS III'){
            $kelasjaminan       = 3;
      }

      if ($rs->fields['nama_kelas_jaminan'] ==1){
            $kelasjaminan       = 1;
      }else if ($rs->fields['nama_kelas_jaminan']==2){
            $kelasjaminan       = 2;
      }else if ($rs->fields['nama_kelas_jaminan']==3){
            $kelasjaminan       = 3;
      }

      $fungsi = "<a onclick=\"popFullScreen(this.href='?mod=patient_icd&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&did=".$rs->fields['current_dept_nr']."&".MYSID."');return false;\" href=\"\"><img width=\"16\" align=\"absmiddle\" title=\"Lihat Data ICD Pasien\" alt=\"Lihat Data ICD Pasien\" src=\"images/icon/data_medis.gif\"></a>";

      $total  = $rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];
      $send_special_cmg     = '-'.$rs->fields['sa'].'-'.$rs->fields['s_procedure'].'-'.$rs->fields['s_prothesis'].'-'.$rs->fields['s_sinv'].'-'.$rs->fields['s_drug'].'-';
      $send_special_cmg     = str_replace('--','',$send_special_cmg);

      $is_inpatient         = $rs->fields['is_inpatient'];
      if ($is_inpatient=='t'){
          $disrj           = '';
          $dropkelas       = '<input type="hidden" id="sendkelas" name="sendkelas" value="'.$kelasjaminan.'">'.$rs->fields['nama_kelas_jaminan'];
          $rs_kelas     = $base->dbQuery("SELECT 'Kelas 1' as nama, 1 as id UNION ALL
                                          SELECT 'Kelas 2' as nama, 2 as id UNION ALL
                                          SELECT 'Kelas 3' as nama, 3 as id");
          $vsendkelas = ($rs->fields['kelas_kirim']!='') ? $rs->fields['kelas_kirim'] : $rs->fields['nama_kelas_jaminan'];
          $dropkelas  = $rs_kelas->getMenu2('sendkelas', $vsendkelas,
                                          false, false, 0, 'class="textbox" id="sendkelas" onChange=""');

      }else{
          $disrj           = 'disabled="disabled"';

          $res_person = $base->dbQuery("(SELECT 'Reguler' as nama, 3 as id ) union all SELECT 'Eksekutif' as nama, 1 as id ");
          $dropkelas  = $res_person->getMenu2('sendkelas', $rs->fields['tipe_kelas_kirim_rajal'],
                                          false, false, 0, 'class="textbox" id="sendkelas" onChange="nolkan_tarif_eks(this.value)"');
      }

      /*SPECIAL CMG*/
      $sp         = $rs->fields['s_procedure'];
      $sel_sp     = explode(',', $sp);
      $note_sp    = ($sp != '') ? "-- Pilih Special Procedure --" : "None";
      $spro       = $rs->fields['s_prothesis'];
      $sel_spro   = explode(',', $spro);
      $note_spro    = ($spro != '') ? "-- Pilih Special Prosthesis --" : "None";
      $si         = $rs->fields['s_sinv'];
      $sel_si     = explode(',', $si);
      $note_si    = ($si != '') ? "-- Pilih Special Investigation --" : "None";
      $sd         = $rs->fields['s_drug'];
      $sel_sd     = explode(',', $sd);
      $note_sd    = ($sd != '') ? "-- Pilih Special Drug --" : "None";

      $selectSP = "<select name='special_SP' id='special_SP' onChange='grouping_kedua();'>
                    <option value=''>$note_sp</option>";
                    if($sp != '') {
                      foreach ($sel_sp as $key => $value) {
                        $data    = explode('|', $value);

                        $sel      = $rs->fields['cmg_selected_sp'];
                        if ($sel == $data[0]) $select_cmgp  = 'selected="selected"';

                        $selectSP     .= "<option value=".$data[0]." {$select_cmgp}>".$data[0].' '.$data[1]."</option>";
                      }
                    }
      $selectSP .= "</select>";

      $selectSPRO = "<select name='special_SPRO' id='special_SPRO' onChange='grouping_kedua();'>
                      <option value=''>$note_spro</option>";
                      if($spro != '') {
                        foreach ($sel_spro as $key => $value) {
                          $data    = explode('|', $value);
                          $sel      = $rs->fields['cmg_selected_spro'];
                          if ($sel == $data[0]) $select_cmgpro  = 'selected="selected"';

                          $selectSPRO     .= "<option value=".$data[0]." {$select_cmgpro}>".$data[0].' '.$data[1]."</option>";
                        }
                      }
      $selectSPRO .= "</select>";

      $selectSI = "<select name='special_SI' id='special_SI' onChange='grouping_kedua();'>
                    <option value=''>$note_si</option>";
                    if($si != '') {
                      foreach ($sel_si as $key => $value) {
                        $data    = explode('|', $value);
                        $sel      = $rs->fields['cmg_selected_sinv'];
                        if ($sel == $data[0]) $select_cmgsi  = 'selected="selected"';
                        $selectSI     .= "<option value=".$data[0]." {$select_cmgsi}>".$data[0].' '.$data[1]."</option>";
                      }
                    }
      $selectSI .= "</select>";

      $selectSD = "<select name='special_SD' id='special_SD' onChange='grouping_kedua();'>
                    <option value=''>$note_sd</option>";
                    if($sd != '') {
                      foreach ($sel_sd as $key => $value) {
                        $data    = explode('|', $value);
                        $sel      = $rs->fields['cmg_selected_sdrug'];
                        if ($sel == $data[0]) $select_cmgsd  = 'selected="selected"';
                        $selectSD     .= "<option value=".$data[0]." {$select_cmgsd}>".$data[0].' '.$data[1]."</option>";
                      }
                    }
      $selectSD .= "</select>";
      
      if($rs->fields['eccid']!='') {
        $coder = $base->dbGetOne("SELECT get_name(pid) FROM eclaim_coder WHERE eccid={$rs->fields['eccid']}");
      } else {
        $coder = 'INACBG';
      }


    $cob     = $rs->fields['cob'];
    $res_person = $base->dbQuery("SELECT cob_name, cob_cd FROM eclaim_cob");
    $vcob       = $res_person->getMenu2('ecobid', $cob,true, false, 0, 'class="textbox" id="cob_cd"');

        $disselvip = "none";
        if ($rs->fields['value_naik_kelas']=='vip'){
              $disselvip = "";
        }

// start  PMK No4
          $tarif_kelas_1  = $rs->fields['tarif_alternatif_kelas1'];
          $tarif_kelas_2  = $rs->fields['tarif_alternatif_kelas2'];
          $tarif_kelas_3  = $rs->fields['tarif_alternatif_kelas3'];

          if ($rs->fields['kelas_kirim']==1){
            $kelas_hitung           = $rs->fields['tarif_alternatif_kelas1'];
          }else if ($rs->fields['kelas_kirim']==2){
            $kelas_hitung           = $rs->fields['tarif_alternatif_kelas2'];
          }else if ($rs->fields['kelas_kirim']==3){
            $kelas_hitung           = $rs->fields['tarif_alternatif_kelas3'];
          }

      if ($rs->fields['value_naik_kelas']=='vip' && $rs->fields['kelas_kirim']==1){        
        // kalau naik dari kelas 1 ke vip
        $hitungan_pmk       = $tarif_kelas_1 - $kelas_hitung + ($tarif_kelas_1 * ($rs->fields['pct']/100));
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_1).' - '.'Rp. '.$this->format_money($base,$kelas_hitung).' + ('.'Rp. '.$this->format_money($base,$tarif_kelas_1).' x '.$rs->fields['pct'].' %)';
        $viewnaikkelas      = 'Kelas VIP';
      }else if ($rs->fields['value_naik_kelas']=='vip' && $rs->fields['kelas_kirim']==2){
        // kalau naik dari kelas 2 ke vip
        $hitungan_pmk       = $tarif_kelas_1 - $kelas_hitung + ($tarif_kelas_1 * ($rs->fields['pct']/100));
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_1).' - '.'Rp. '.$this->format_money($base,$kelas_hitung).' + ('.'Rp. '.$this->format_money($base,$tarif_kelas_1).' x '.$rs->fields['pct'].' %)';
        $viewnaikkelas      = 'Kelas VIP';

      }else if ($rs->fields['value_naik_kelas']=='vip' && $rs->fields['kelas_kirim']==3){
        // kalau naik dari kelas 3 ke vip
        $hitungan_pmk       = $tarif_kelas_1 - $kelas_hitung + ($tarif_kelas_1 * ($rs->fields['pct']/100));
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_1).' - '.'Rp. '.$this->format_money($base,$kelas_hitung).' + ('.'Rp. '.$this->format_money($base,$tarif_kelas_1).' x '.$rs->fields['pct'].' %)';
        $viewnaikkelas      = 'Kelas VIP';

      }else if ($rs->fields['value_naik_kelas']=='kelas_1' && $rs->fields['kelas_kirim']==2){
        // kalau naik dari kelas 2 ke kelas 1

        $hitungan_pmk       = $tarif_kelas_1 - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_1).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas 1';

      }else if ($rs->fields['value_naik_kelas']=='kelas_1' && $rs->fields['kelas_kirim']==3){
        // kalau naik dari kelas 3 ke kelas 1
        $hitungan_pmk       = $tarif_kelas_1 - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_1).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas 1';

      }else if ($rs->fields['value_naik_kelas']=='kelas_2' && $rs->fields['kelas_kirim']==3){
        // kalau naik dari kelas 3 ke kelas 2
        $hitungan_pmk       = $tarif_kelas_2 - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$tarif_kelas_2).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas 2';
      }else if ($rs->fields['value_naik_kelas']=='vvip' && $rs->fields['kelas_kirim']==1){        
        // kalau naik dari kelas 1 ke vip
        $hitungan_pmk       = $rs->fields['dijamin'] - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$rs->fields['dijamin']).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas VVIP';
      }else if ($rs->fields['value_naik_kelas']=='vvip' && $rs->fields['kelas_kirim']==2){
        // kalau naik dari kelas 2 ke vip
        $hitungan_pmk       = $rs->fields['dijamin'] - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$rs->fields['dijamin']).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas VVIP';

      }else if ($rs->fields['value_naik_kelas']=='vvip' && $rs->fields['kelas_kirim']==3){
        // kalau naik dari kelas 3 ke vip
        $hitungan_pmk       = $rs->fields['dijamin'] - $kelas_hitung;
        $view_hitungan_pmk  = 'Rp. '.$this->format_money($base,$rs->fields['dijamin']).' - '.'Rp. '.$this->format_money($base,$kelas_hitung);
        $viewnaikkelas      = 'Kelas VVIP';
      }



// end  PMK No4


      /*SPECIAL CMG*/
      $tpl->assign(array(
        'RPSELISIHVIP'              => $view_hitungan_pmk,
        'SELTAMBAHAN'               => 'Rp. '.$this->format_money($base,$hitungan_pmk),
        'PCT'                       => ($rs->fields['value_naik_kelas']=='vip')?($rs->fields['pct'])?$rs->fields['pct']:0:0,
        'FUNGSI'                    => $fungsi,
        'DISSELVIP'                 => $disselvip,
        'VIEWNAIKKELAS'             => $viewnaikkelas,
        'VCOB'                      => $vcob,
        'DISRJ'                     => $disrj,
        'DROPKELAS'                 => $dropkelas,
        'REGPID'                    => $regpid, 
        'PID'                    		=> $rs->fields['pid'], 
        'VPASIEN'                   => $rs->fields['nama_pasien'],
        'VNOREG'                    => $rs->fields['no_reg'],
        'VLAHIR'                    => $rs->fields['tanggal_lahir'],
        'VNOKA'                     => $rs->fields['no_kartu'],
        'VSEP'                      => $rs->fields['sep'],
        'VRM'                       => ($rs->fields['old_rm']!='')?$this->get_medical_record_id($rs->fields['pid']).' ('.$rs->fields['old_rm'].')':$this->get_medical_record_id($rs->fields['pid']),
        'VSEX'                      => ($rs->fields['gender']==2)?'Perempuan':'Laki Laki',
        'NOKA'                      => $rs->fields['no_kartu'],
        'SEP'                       => $rs->fields['sep'],
        'RM'                        => $this->get_medical_record_id($rs->fields['pid']),
        'NAMA'                      => $rs->fields['nama_pasien'],
        'DOKTER'                    => $rs->fields['nama_dokter'],
        'GENDER'                    => $rs->fields['gender'],
        'TGLLAHIR'                  => $rs->fields['tanggal_lahir'],    
        'REGDATE'                   => $rs->fields['tanggal_masuk'],    
        'DISDATE'                   => $rs->fields['tanggal_keluar'],    
        'SENDREGDATE'               => $rs->fields['send_reg'],    
        'SENDDISDATE'               => $rs->fields['send_dis'],    
        'PENJAMIN'                  => $rs->fields['ifirm_name'],    
        'TIPE'                      => ($rs->fields['is_inpatient']=='t')?'RI':'RJ',    
        'JNSRAWAT'                  => ($rs->fields['is_inpatient']=='t')?'INAP':'JALAN',
        'SENDJNSRAWAT'              => ($rs->fields['is_inpatient']=='t')?1:2,
        'CBG'                       => '-',
        'STATUS'                    => '-',
        'PETUGAS'                   => '-',
        'SUBACUTE'                  => ($rs->fields['sub_acute']!='')?$rs->fields['sub_acute']:0,
        'CRONIC'                    => ($rs->fields['cronic']!='')?$rs->fields['cronic']:0,
        'VENTILATOR'                => ($rs->fields['ventilator']!='')?$rs->fields['ventilator']:0,
        'BERAT'                     => ($rs->fields['weight']!='')?$rs->fields['weight']:0,
        'VKELAS'                    => $rs->fields['nama_kelas_jaminan'],
        'TARIF_POLY_EKS'            => ($rs->fields['tarif_poly_eks'])?$rs->fields['tarif_poly_eks']:0,
        'DISEKS'                    => ($rs->fields['tipe_kelas_kirim_rajal']==1)?'':'none',
        'VUMUR'                     => $umur,
        'CARAPULANG'                => $cb_kel,
        'VTARIFRS'                  => 'Rp. '.$this->format_money($base,$rs->fields['dijamin']),
        'TARIFRS'                   => $rs->fields['dijamin'],
        'RAWATINTENSIF'             => $rs->fields['icu_los'],
        'LOS'                       => $rs->fields['los'],
        'JENISTARIF'                => $jenis_tarif,
        'ICD10'                     => $icdview,
        'ICD10SEND'                 => $icdsend,
        'ICD9'                      => $icd9view,
        'ICD9SEND'                  => $icd9send,
        'KLSRAWAT'                  => ($rs->fields['is_inpatient']=='t')?$kelasjaminan:3,
        'CODERNIK'                  => $coder_nik,
        'PAYORCD'                   => $cbpayor_cd,
        'ROWINTENSIF'               => ($rs->fields['icu_indikator']==1)?'':'none',
        'VCHECKEDARI'               => ($rs->fields['icu_indikator']=='1')?'checked="checked"':'',
        'ROWNAIKKELAS'              => ($rs->fields['naik_kelas']=='t')?'':'none',
        'VCHECKNAIK'                => ($rs->fields['naik_kelas']=='t')?'checked="checked"':'',
        'LOASNAIKKELAS'             => $rs->fields['los_naik_kelas'],
        'CHKK2'                     => ($rs->fields['value_naik_kelas']=='kelas_2')?'checked="checked"':'',
        'CHKK1'                     => ($rs->fields['value_naik_kelas']=='kelas_1')?'checked="checked"':'',
        'CHKKVIP'                   => ($rs->fields['value_naik_kelas']=='vip')?'checked="checked"':'',
        'CHKKVVIP'                   => ($rs->fields['value_naik_kelas']=='vvip')?'checked="checked"':'',

        // GROUPING RESULT
        'DISSTAGE1'                 => ($rs->fields['cbg_code']=='')?'none':'',
        'DESCRIPTION'               => $rs->fields['description'],
        'CBGCODE'                   => $rs->fields['cbg_code'],
        'TARIF'                     => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cbg']),

        'SPROCEDUREOPTION'          => $selectSP,
        'SPROSTESISOPTION'          => $selectSPRO,
        'SINVESOPTION'              => $selectSI,
        'SDRUGOPTION'               => $selectSD,

        'COLOR_SP'                  => ($sp != '') ? "wheat" : "#fff",
        'COLOR_SPRO'                => ($spro != '') ? "wheat" : "#fff",
        'COLOR_SI'                  => ($si != '') ? "wheat" : "#fff",
        'COLOR_SD'                  => ($sd != '') ? "wheat" : "#fff",

        'SPROCEDURE'                => $rs->fields['special_cmg_procedure'],
        'SPROSTESIS'                => $rs->fields['special_cmg_prosthesis'],
        'SINVES'                    => $rs->fields['special_cmg_inv'],
        'SDRUG'                     => $rs->fields['special_cmg_drug'],

        'TARIF_SPROC'               => 'Rp. '.$this->format_money($base,$rs->fields['tarif_sp']),
        'TARIF_SPROS'               => 'Rp. '.$this->format_money($base,$rs->fields['tarif_prothesis']),
        'TARIF_INVE'                => 'Rp. '.$this->format_money($base,$rs->fields['tarif_sinv']),
        'TARIF_SDRUG'               => 'Rp. '.$this->format_money($base,$rs->fields['tarif_sdrug']),
        'TARIFF_ACUTE'              => 'Rp. '.$this->format_money($base,$rs->fields['tarif_subacute']),
        'TARIF_CRONIC'              => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cronic']),
        'TOTAL'                     => 'Rp. '.$this->format_money($base,$total),

        'JENISRAWAT'                => ($rs->fields['is_inpatient']=='t')?'Rawat Inap Kelas '.$rs->fields['kelas_kirim'].' ('.$rs->fields['los'].' hari)':'Rawat Jalan',
        'INFO'                      => $coder.' @'. $rs->fields['tgl_grouping_new'].' &bull; &bull; '.$kelas_rs.' &bull; &bull; Tarif : '.$rs->fields['nama_tarif'],
        'SPECIALCMG'                => $send_special_cmg,

        'FINALISASI'                => ($rs->fields['finalisasi']=='t')?'FINAL':'BELUM FINAL',
        'FINALISASICOLOR'           => ($rs->fields['finalisasi']=='t')?'green':'red',

          'tarif_rs'                                  => $this->format_money($base,$rs->fields['dijamin']),
          'tarif_rs_noformat'           => $rs->fields['dijamin'],
          'tarif_rs_non_bedah'                        => ($rs->fields['tarif_rs_non_bedah'])?str_replace('.00','',$rs->fields['tarif_rs_non_bedah']):0,
          'tarif_rs_bedah'                            => ($rs->fields['tarif_rs_bedah'])?str_replace('.00','',$rs->fields['tarif_rs_bedah']):0,
          'tarif_rs_konsultasi'                       => ($rs->fields['tarif_rs_konsultasi'])?str_replace('.00','',$rs->fields['tarif_rs_konsultasi']):0,
          'tarif_rs_tenaga_ahli'                      => ($rs->fields['tarif_rs_tenaga_ahli'])?str_replace('.00','',$rs->fields['tarif_rs_tenaga_ahli']):0,
          'tarif_rs_keperawatan'                      => ($rs->fields['tarif_rs_keperawatan'])?str_replace('.00','',$rs->fields['tarif_rs_keperawatan']):0,
          'tarif_rs_penunjang'                        => ($rs->fields['tarif_rs_penunjang'])?str_replace('.00','',$rs->fields['tarif_rs_penunjang']):0,
          'tarif_rs_radiologi'                        => ($rs->fields['tarif_rs_radiologi'])?str_replace('.00','',$rs->fields['tarif_rs_radiologi']):0,
          'tarif_rs_laboratorium'                     => ($rs->fields['tarif_rs_laboratorium'])?str_replace('.00','',$rs->fields['tarif_rs_laboratorium']):0,
          'tarif_rs_pelayanan_darah'                  => ($rs->fields['tarif_rs_pelayanan_darah'])?str_replace('.00','',$rs->fields['tarif_rs_pelayanan_darah']):0,
          'tarif_rs_rehabilitasi'                     => ($rs->fields['tarif_rs_rehabilitasi'])?str_replace('.00','',$rs->fields['tarif_rs_rehabilitasi']):0,
          'tarif_rs_kamar'                            => ($rs->fields['tarif_rs_kamar'])?str_replace('.00','',$rs->fields['tarif_rs_kamar']):0,
          'tarif_rs_rawat_intensif'                   => ($rs->fields['tarif_rs_rawat_intensif'])?str_replace('.00','',$rs->fields['tarif_rs_rawat_intensif']):0,
          'tarif_rs_obat'                             => ($rs->fields['tarif_rs_obat'])?str_replace('.00','',$rs->fields['tarif_rs_obat']):0,
          'tarif_rs_alkes'                            => ($rs->fields['tarif_rs_alkes'])?str_replace('.00','',$rs->fields['tarif_rs_alkes']):0,
          'tarif_rs_bmhp'                             => ($rs->fields['tarif_rs_bmhp'])?str_replace('.00','',$rs->fields['tarif_rs_bmhp']):0,
          'tarif_rs_sewa_alat'                        => ($rs->fields['tarif_rs_sewa_alat'])?str_replace('.00','',$rs->fields['tarif_rs_sewa_alat']):0,

					'SID'																				=> MYSID,
      ));

      $this->tpl =& $tpl;
    }   
		
		function sub_eclaim_view_bill($base)/*{{{*/
    {
			$dp = new dateparse;
			$regpid = $this->get_var('regpid');
			$firm_bpjs	= $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");
			
			$tpl = $base->_get_tpl("bpjs/eclaim_view_bill.html");
			$tpl->defineDynamicBlock('row');
			
			$sql = "SELECT b.*,a.ifirm_id, a.is_inpatient, a.pid, date(a.reg_date) as tgl_masuk, d.no_kartu, d.sep, 
									e.name_real, e.sex,date(e.date_birth) as tgl_lahir, f.dijamin_sejumlah_uang, c.hdrname
							FROM regpatient a
									LEFT JOIN (
											select bpr.bprid, bpr.regpid, bpr.description, bpr.is_fix, bpr.amount,bpr.potongan, 
													(bpr.amount+bpr.potongan) as allbill,bpr.numcount,bpr.input_date,
													(case when bpr.bphid_assign is not null then bpr.bphid_assign else bpr.bphid end) as bphid
											from bill_patient_row bpr
									) b ON (b.regpid=a.regpid) 
									LEFT JOIN bill_patient_header c ON (c.bphid = b.bphid)
									LEFT JOIN verifikasi_bpjs d ON (d.regpid=a.regpid)
									LEFT JOIN person e ON (e.pid=a.pid)
									LEFT JOIN (
											select SUM(bpy.amount) as dijamin_sejumlah_uang,bp.regpid, bpy.ifirm_id
											from bill_patient bp
													left join bill_patient_payment bpy on (bpy.bpid=bp.bpid)
											where bpy.pay_type=3 and bpy.ifirm_id in ($firm_bpjs)
											group by bp.regpid, bpy.ifirm_id
									) f ON (f.regpid=a.regpid)
							WHERE a.regpid = $regpid
							ORDER BY c.no_urut, b.input_date";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF){
			} else {
				$no_rm	      = $this->get_medical_record_id($rs->fields['pid']);
				$nama_pasien	= $rs->fields['name_real'];
				$no_kartu	    = $rs->fields['no_kartu'];
				$jk	          = ($rs->fields['sex'] == 'm') ? 'Laki-laki' : 'Perempuan';
				$no_sep	      = $rs->fields['sep'];
				$tgl_lahir	  = dateparse::iddate2isodate($rs->fields['tgl_lahir']);
				$dept	        = ($rs->fields['is_inpatient'] == 't') ? "Rawat Inap" : "Rawat Jalan";
				$tgl_masuk	  = dateparse::iddate2isodate($rs->fields['tgl_masuk']);
				$dijamin_sejumlah_uang	    = $rs->fields['dijamin_sejumlah_uang'];
				
				$no = 0;
				$tot_pribadi = 0;
				$tot_dijamin = 0;
				while(!$rs->EOF){
					if($bphid_tmp != $rs->fields['bphid']) {
						$tr_header = "<tr><td colspan='5'><b>".$rs->fields['hdrname']."</b></td></tr>";
					} else {
						$tr_header = "";
					}
					
					$tot_pribadi += $rs->fields['amount'];
					$tot_potongan += $rs->fields['potongan'];
					
					$tpl->assignDynamic('row',array(
						'TR_HEADER'		=> $tr_header,
						'VNO'	        => $no++,
						'VTINDAKAN'	  => $rs->fields['description'],
						'VINPUT_DATE'	=> $dp->dbtstamp2stringlong($rs->fields['input_date']),
						'VNUMCOUNT'	  => $this->format_money($base,$rs->fields['numcount']),
						'VAMOUNT'	    => $this->format_money($base,$rs->fields['amount']),
						'VPOTONGAN'	  => $this->format_money($base,$rs->fields['potongan']),
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}
			
			$dijamin = ($dijamin_sejumlah_uang > 0) ? $dijamin_sejumlah_uang : $tot_potongan;
			$note_dijamin = ($dijamin_sejumlah_uang > 0) ? "Sejumlah Uang" : "Semua Komponen Dijamin";
			
			$tpl->assign(array(
				'NO_RM'	      => $no_rm,
				'NAMA_PASIEN'	=> $nama_pasien,
				'NO_KARTU'	  => $no_kartu,
				'JK'	        => $jk,
				'NO_SEP'	    => $no_sep,
				'TGL_LAHIR'	  => $tgl_lahir,
				'DEPT'	      => $dept,
				'TGL_MASUK'	  => $tgl_masuk,
				
				'TOT_PRIBADI'	  => $this->format_money($base,$tot_pribadi),
				'TOT_POTONGAN'	=> $this->format_money($base,$tot_potongan),
				'TOT_DIJAMIN'		=> $this->format_money($base,$dijamin),
				'NOTE_DIJAMIN'	=> $note_dijamin,
			));
			
			$this->tpl = $tpl;
    }/*}}}*/

    function sub_send_new_claim_and_reg($base){
      $url            = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'"); ///."?mode=debug";
      $noka           = $this->get_var('nomor_kartu');
      $no_sep         = $this->get_var('nomor_sep');
      $no_rm          = $this->get_var('nomor_rm');
      $nama_pasien    = $this->get_var('nama_pasien');
      $tgl_lahir      = $this->get_var('tgl_lahir');
      $gender         = $this->get_var('gender');
      $request = array(
                   "metadata"=>array(
                                  "method"=>"new_claim"
                               ),
                   "data"    =>array(
                                  "nomor_kartu" => $noka,
                                  "nomor_sep"   => $no_sep,
                                  "nomor_rm"    => $no_rm,
                                  "nama_pasien" => $nama_pasien,
                                  "tgl_lahir"   => $tgl_lahir." 00:00:00",
                                  "gender"      => $gender
                               )
                );

      $json_request         = json_encode($request);
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);

      $response_log         = json_decode($response, true);
      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];
      $duplicate            = $response_log['duplicate'];



    $double_sep = '';
    for ($x = 0; $x < count($duplicate); $x++) {

        $double_sep .= '('.$duplicate[$x]['nomor_rm'].') '.$duplicate[$x]['nama_pasien'].' , ';
    } 


      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
              "double_sep"               => $double_sep,
            );

      die (json_encode($arr));       
    }

    function sub_eclaim_delete_pasien($base){
      $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
      $request = array(
                   "metadata"=>array(
                                  "method"=>"delete_patient"
                               ),
                   "data"    =>array(
                                  "nomor_rm"    => "12",
                                  "coder_nik"   => "300908"
                               )
                );
      $json_request = json_encode($request);

      $ok   = $this->_send_claim($base,$url,$json_request);

      print_r($ok);
    }


    function sub_eclaim_fill_update($base){
//       $base->db->debug =true;

      $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
      $regpid                 = $this->get_var('regpid');
      $no_sep                 = $this->get_var('sep');
      $regdate                = $base->dbgetOne("select to_char(reg_date,'YYYY-mm-dd') from regpatient where regpid=".$regpid); //$this->get_var('regdate');
      $disdate                = $base->dbgetOne("select to_char(discharge_date,'YYYY-mm-dd')  from regpatient where regpid=".$regpid); //$this->get_var('disdate');
			$disdate								= ($disdate == '' ) ? date('Y-m-d'): $disdate;
      $jnsrawat               = $this->get_var('jnsrawat');
      $klsrawat               = $this->get_var('klsrawat');

      $berat                  = $this->get_var('berat');
      $disstatus              = $this->get_var('disstatus');
      $icd10                  = str_replace('-','#',$this->get_var('icd10'));
      $icd9                   = str_replace('-','#',$this->get_var('icd9'));
      $subacute               = $this->get_var('subacute');
      $cronic                 = $this->get_var('cronic');
      $tarif_rs_               = $this->get_var('tarif_rs');
      $tarif_poly_eks         = $this->get_var('tarif_poly_eks');
      $dpjp                   = $this->get_var('dpjp');
      $icu_indikator          = $this->get_var('icu_indikator');
      $icu_los                = $this->get_var('icu_los');
      $ventilator             = $this->get_var('ventilator');
      $kodetarif              = $this->get_var('kodetarif');
      $payor_cd               = $this->get_var('payor_cd');
      $payor_id               = $base->dbGetOne("select payor_id from eclaim_payor where code='".$payor_cd."'");
      $coder_nik              = $this->get_var('coder_nik');
      $naik_kelas             = $this->get_var('naik_kelas','f');
      $cob_cd                 = $this->get_var('cob_cd','-');
      $pct                   = $this->get_var('pct','0');

        $tarif_rs_non_bedah             = $this->get_var('tarif_rs_non_bedah');
        $tarif_rs_bedah                 = $this->get_var('tarif_rs_bedah');
        $tarif_rs_konsultasi            = $this->get_var('tarif_rs_konsultasi');
        $tarif_rs_tenaga_ahli           = $this->get_var('tarif_rs_tenaga_ahli');
        $tarif_rs_keperawatan           = $this->get_var('tarif_rs_keperawatan');
        $tarif_rs_penunjang             = $this->get_var('tarif_rs_penunjang');
        $tarif_rs_radiologi             = $this->get_var('tarif_rs_radiologi');
        $tarif_rs_laboratorium          = $this->get_var('tarif_rs_laboratorium');
        $tarif_rs_pelayanan_darah       = $this->get_var('tarif_rs_pelayanan_darah');
        $tarif_rs_rehabilitasi          = $this->get_var('tarif_rs_rehabilitasi');
        $tarif_rs_kamar                 = $this->get_var('tarif_rs_kamar');
        $tarif_rs_rawat_intensif        = $this->get_var('tarif_rs_rawat_intensif');
        $tarif_rs_obat                  = $this->get_var('tarif_rs_obat');
        $tarif_rs_alkes                 = $this->get_var('tarif_rs_alkes');
        $tarif_rs_bmhp                  = $this->get_var('tarif_rs_bmhp');
        $tarif_rs_sewa_alat             = $this->get_var('tarif_rs_sewa_alat');


      if ($naik_kelas=='t'){
          $naik_kelas_send  = 1;
      }else{
          $naik_kelas_send  = 0;
      }

      $naik_ke_kelas          = $this->get_var('naik_ke_kelas');
      $los_naikkelas          = $this->get_var('los_naikkelas');

                       $tarif_rs = array(
                                        "prosedur_non_bedah"          =>  $tarif_rs_non_bedah,
                                        "prosedur_bedah"              =>  $tarif_rs_bedah,
                                        "konsultasi"                  =>  $tarif_rs_konsultasi,
                                        "tenaga_ahli"                 =>  $tarif_rs_tenaga_ahli,
                                        "keperawatan"                 =>  $tarif_rs_keperawatan,
                                        "penunjang"                   =>  $tarif_rs_penunjang,
                                        "radiologi"                   =>  $tarif_rs_radiologi,
                                        "laboratorium"                =>  $tarif_rs_laboratorium,
                                        "pelayanan_darah"             =>  $tarif_rs_pelayanan_darah,
                                        "rehabilitasi"                =>  $tarif_rs_rehabilitasi,
                                        "kamar"                       =>  $tarif_rs_kamar,
                                        "rawat_intensif"              =>  $tarif_rs_rawat_intensif,
                                        "obat"                        =>  $tarif_rs_obat,
                                        "alkes"                       =>  $tarif_rs_alkes,
                                        "bmhp"                        =>  $tarif_rs_bmhp,
                                        "sewa_alat"                   =>  $tarif_rs_sewa_alat,
                                      );

      $request = array(
                    "metadata"=>array(
                        "method"          => "set_claim_data",
                        "nomor_sep"       => $no_sep,
                    ),
                    "data"    =>array(
                        "nomor_sep"                 => $no_sep,
                        "tgl_masuk"                 => $regdate,
                        "tgl_pulang"                => $disdate,
                        "jenis_rawat"               => $jnsrawat,
                        "kelas_rawat"               => $klsrawat,
                        "upgrade_class_ind"         => $naik_kelas_send,
                        "upgrade_class_class"       => $naik_ke_kelas,
                        "upgrade_class_los"         => $los_naikkelas,
                        
                        "add_payment_pct"           => $pct,

                        "birth_weight"              => $berat,
                        "discharge_status"          => $disstatus,
                        "diagnosa"                  => $icd10,
                        "procedure"                 => $icd9,
                        "adl_sub_acute"             => $subacute,
                        "adl_chronic"               => $cronic,
                        "tarif_rs"                  => $tarif_rs,
                        "tarif_poli_eks"            => $tarif_poly_eks,
                        "nama_dokter"               => $dpjp,
                        "icu_indikator"             => $icu_indikator,
                        "icu_los"                   => $icu_los,
                        "ventilator_hour"           => $ventilator,
                        "kode_tarif"                => $kodetarif,
                        "payor_id"                  => $payor_id,
                        "payor_cd"                  => $payor_cd,
                        "coder_nik"                 => $coder_nik,
                        "cob_cd"                    => $cob_cd
                    )
                );


//$this->my_print_r($request);
      $json_request         = json_encode($request);
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];

      if ($base->db->debug ==true){
        echo '<pre>';
        print_r($response);
        print_r($response_log);
        echo '</pre>';
      }

      if ($codestatus =='200'){
        // mulai input ke history_cbg
        $base->db->beginTrans();
        $record = array();

        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs = $base->dbquery($sql);

        if($cek <1){
            $record['regpid']               = $regpid;
            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
        }


        $record['tgl_kirim']                          = 'now()';
        $record['kelas_kirim']                        = $klsrawat;
        $record['cob']                                = ($cob_cd=='-')?NULL:$cob_cd;
        $record['pct']                                = $pct;
        $record['cara_keluar']                        = $disstatus;
        $record['tgl_keluar']                         = $disdate;
        $record['jnsrawat']                           = $jnsrawat;
        $record['berat']                              = $berat;
        $record['icd10']                              = $icd10;
        $record['icd9']                               = $icd9;
        $record['sub_acute']                          = $subacute;
        $record['cronic']                             = $cronic;
        $record['tarif_rs']                           = $tarif_rs_;
        $record['dpjp']                               = $dpjp;
        $record['icu_indikator']                      = $icu_indikator;
        $record['icu_los']                            = $icu_los;
        $record['ventilator']                         = $ventilator;
        $record['kode_tarif']                         = $kodetarif;
        $record['payor_cd']                           = $payor_cd;
        $record['payor_id']                           = $payor_id;
        $record['coder_nik']                          = $coder_nik;
        $record['naik_kelas']                         = $naik_kelas;
        $record['value_naik_kelas']                   = $naik_ke_kelas;
        $record['los_naik_kelas']                     = $los_naikkelas;
        $record['tarif_cbg']                          = '';
        $record['s_procedure']                        = '';
        $record['s_prothesis']                        = '';
        $record['s_sinv']                             = '';
        $record['s_drug']                             = '';
        $record['special_cmg_procedure']              = '';
        $record['special_cmg_procedure_desc']         = '';
        $record['tarif_sp']                           = '';
        $record['special_cmg_prosthesis']             = '';
        $record['special_cmg_prosthesis_desc']        = '';
        $record['tarif_prothesis']                    = '';
        $record['special_cmg_inv']                    = '';
        $record['special_cmg_inv_desc']               = '';
        $record['tarif_sp']                           = '';
        $record['special_cmg_drug']                   = '';
        $record['special_cmg_drug_desc']              = '';
        $record['tarif_sdrug']                        = '';
        $record['cmg_selected_sp']                    = '';
        $record['cmg_selected_spro']                  = '';
        $record['cmg_selected_sinv']                  = '';
        $record['cmg_selected_sdrug']                 = '';
        $record['finalisasi']                        = 'f';
                                $record['tarif_rs_non_bedah']                    = $tarif_rs_non_bedah;
                                $record['tarif_rs_bedah']                        = $tarif_rs_bedah;
                                $record['tarif_rs_konsultasi']                   = $tarif_rs_konsultasi;
                                $record['tarif_rs_tenaga_ahli']                  = $tarif_rs_tenaga_ahli;
                                $record['tarif_rs_keperawatan']                  = $tarif_rs_keperawatan;
                                $record['tarif_rs_penunjang']                    = $tarif_rs_penunjang;
                                $record['tarif_rs_radiologi']                    = $tarif_rs_radiologi;
                                $record['tarif_rs_laboratorium']                 = $tarif_rs_laboratorium;
                                $record['tarif_rs_pelayanan_darah']              = $tarif_rs_pelayanan_darah;
                                $record['tarif_rs_rehabilitasi']                 = $tarif_rs_rehabilitasi;
                                $record['tarif_rs_kamar']                        = $tarif_rs_kamar;
                                $record['tarif_rs_rawat_intensif']               = $tarif_rs_rawat_intensif;
                                $record['tarif_rs_obat']                         = $tarif_rs_obat;
                                $record['tarif_rs_alkes']                        = $tarif_rs_alkes;
                                $record['tarif_rs_bmhp']                         = $tarif_rs_bmhp;
                                $record['tarif_rs_sewa_alat']                    = $tarif_rs_sewa_alat;


        if ($jnsrawat==2){
          $record['tipe_kelas_kirim_rajal']             = $klsrawat;
          // jika kelas eksekutif (rajal)
          if ($klsrawat==1){
            $record['tarif_poly_eks']   = $tarif_poly_eks;
          }
        }
        
        if($cek >=1){
          $sql        = $base->db->getUpdateSQL($rs,$record);
        }else{
          $sql        = $base->db->getInsertSQL($rs,$record);
        }
        
        $ok = $base->dbQuery($sql);

        if($base->db->debug==true)
        {
          $base->db->rollBackTrans();
          die('error : Debug');
        }

        if ($ok){
            $base->db->commitTrans(); 
        }else{
            $base->db->rollBackTrans();
        }
        // akhir input ke history_cbg
      }

      if ($codestatus != 200){
            $duplicate            = $response_log['duplicate'];
            $double_sep = '';
            for ($x = 0; $x < count($duplicate); $x++) {

                $double_sep .= '('.$duplicate[$x]['nomor_rm'].') '.$duplicate[$x]['nama_pasien'].' , ';
            } 

      }
      $arr = array(
          "response_code"            => $codestatus,
          "response_msg"             => $message,
          "double_sep"             => $double_sep,
      );



      die (json_encode($arr));
    }


    function sub_eclaim_fill_update_51($base){
//       $base->db->debug =true;

      $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
      $regpid                 = $this->get_var('regpid');
      $no_sep                 = $this->get_var('sep');
      $regdate                = $base->dbgetOne("select to_char(reg_date,'YYYY-mm-dd HH24:mm:ss') from regpatient where regpid=".$regpid); //$this->get_var('regdate');
      $disdate                = $base->dbgetOne("select to_char(discharge_date,'YYYY-mm-dd HH24:mm:ss')  from regpatient where regpid=".$regpid); //$this->get_var('disdate');
      $jnsrawat               = $this->get_var('jnsrawat');
      $klsrawat               = $this->get_var('klsrawat');

      $berat                  = $this->get_var('berat');
      $disstatus              = $this->get_var('disstatus');
      $icd10                  = str_replace('-','#',$this->get_var('icd10'));
      $icd9                   = str_replace('-','#',$this->get_var('icd9'));
      $subacute               = $this->get_var('subacute');
      $cronic                 = $this->get_var('cronic');
      $tarif_rs               = $this->get_var('tarif_rs');
      $tarif_poly_eks         = $this->get_var('tarif_poly_eks');
      $dpjp                   = $this->get_var('dpjp');
      $icu_indikator          = $this->get_var('icu_indikator');
      $icu_los                = $this->get_var('icu_los');
      $ventilator             = $this->get_var('ventilator');
      $kodetarif              = $this->get_var('kodetarif');
      $payor_cd               = $this->get_var('payor_cd');
      $payor_id               = $base->dbGetOne("select payor_id from eclaim_payor where code='".$payor_cd."'");
      $coder_nik              = $this->get_var('coder_nik');
      $naik_kelas             = $this->get_var('naik_kelas','f');
      $cob_cd                 = $this->get_var('cob_cd','-');
      $pct                   = $this->get_var('pct','0');

      if ($naik_kelas=='t'){
          $naik_kelas_send  = 1;
      }else{
          $naik_kelas_send  = 0;
      }

      $naik_ke_kelas          = $this->get_var('naik_ke_kelas');
      $los_naikkelas          = $this->get_var('los_naikkelas');

      $request = array(
                    "metadata"=>array(
                        "method"          => "set_claim_data",
                        "nomor_sep"       => $no_sep,
                    ),
                    "data"    =>array(
                        "nomor_sep"                 => $no_sep,
                        "tgl_masuk"                 => $regdate,
                        "tgl_pulang"                => $disdate,
                        "jenis_rawat"               => $jnsrawat,
                        "kelas_rawat"               => $klsrawat,
                        "upgrade_class_ind"         => $naik_kelas_send,
                        "upgrade_class_class"       => $naik_ke_kelas,
                        "upgrade_class_los"         => $los_naikkelas,
                        
                        "add_payment_pct"           => $pct,

                        "birth_weight"              => $berat,
                        "discharge_status"          => $disstatus,
                        "diagnosa"                  => $icd10,
                        "procedure"                 => $icd9,
                        "adl_sub_acute"             => $subacute,
                        "adl_chronic"               => $cronic,
                        "tarif_rs"                  => $tarif_rs,
                        "tarif_poli_eks"            => $tarif_poly_eks,
                        "nama_dokter"               => $dpjp,
                        "icu_indikator"             => $icu_indikator,
                        "icu_los"                   => $icu_los,
                        "ventilator_hour"           => $ventilator,
                        "kode_tarif"                => $kodetarif,
                        "payor_id"                  => $payor_id,
                        "payor_cd"                  => $payor_cd,
                        "coder_nik"                 => $coder_nik,
                        "cob_cd"                    => $cob_cd
                    )
                );


//$this->my_print_r($request);
      $json_request         = json_encode($request);
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];

      if ($base->db->debug ==true){
        echo '<pre>';
        print_r($response);
        print_r($response_log);
        echo '</pre>';
      }

      if ($codestatus =='200'){
        // mulai input ke history_cbg
        $base->db->beginTrans();
        $record = array();

        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs = $base->dbquery($sql);

        if($cek <1){
            $record['regpid']               = $regpid;
            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
        }


        $record['tgl_kirim']                          = 'now()';
        $record['kelas_kirim']                        = $klsrawat;
        $record['cob']                                = ($cob_cd=='-')?NULL:$cob_cd;
        $record['pct']                                = $pct;
        $record['cara_keluar']                        = $disstatus;
        $record['tgl_keluar']                         = $disdate;
        $record['jnsrawat']                           = $jnsrawat;
        $record['berat']                              = $berat;
        $record['icd10']                              = $icd10;
        $record['icd9']                               = $icd9;
        $record['sub_acute']                          = $subacute;
        $record['cronic']                             = $cronic;
        $record['tarif_rs']                           = $tarif_rs;
        $record['dpjp']                               = $dpjp;
        $record['icu_indikator']                      = $icu_indikator;
        $record['icu_los']                            = $icu_los;
        $record['ventilator']                         = $ventilator;
        $record['kode_tarif']                         = $kodetarif;
        $record['payor_cd']                           = $payor_cd;
        $record['payor_id']                           = $payor_id;
        $record['coder_nik']                          = $coder_nik;
        $record['naik_kelas']                         = $naik_kelas;
        $record['value_naik_kelas']                   = $naik_ke_kelas;
        $record['los_naik_kelas']                     = $los_naikkelas;
        $record['s_procedure']                        = '';
        $record['s_prothesis']                        = '';
        $record['s_sinv']                             = '';
        $record['s_drug']                             = '';
        $record['special_cmg_procedure']              = '';
        $record['special_cmg_procedure_desc']         = '';
        $record['tarif_sp']                           = '';
        $record['special_cmg_prosthesis']             = '';
        $record['special_cmg_prosthesis_desc']        = '';
        $record['tarif_prothesis']                    = '';
        $record['special_cmg_inv']                    = '';
        $record['special_cmg_inv_desc']               = '';
        $record['tarif_sp']                           = '';
        $record['special_cmg_drug']                   = '';
        $record['special_cmg_drug_desc']              = '';
        $record['tarif_sdrug']                        = '';
        $record['cmg_selected_sp']                    = '';
        $record['cmg_selected_spro']                  = '';
        $record['cmg_selected_sinv']                  = '';
        $record['cmg_selected_sdrug']                 = '';
        $record['finalisasi']                        = 'f';

        if ($jnsrawat==2){
          $record['tipe_kelas_kirim_rajal']             = $klsrawat;
          // jika kelas eksekutif (rajal)
          if ($klsrawat==1){
            $record['tarif_poly_eks']   = $tarif_poly_eks;
          }
        }
        
        if($cek >=1){
          $sql        = $base->db->getUpdateSQL($rs,$record);
        }else{
          $sql        = $base->db->getInsertSQL($rs,$record);
        }
        
        $ok = $base->dbQuery($sql);

        if($base->db->debug==true)
        {
          $base->db->rollBackTrans();
          die('error : Debug');
        }

        if ($ok){
            $base->db->commitTrans(); 
        }else{
            $base->db->rollBackTrans();
        }
        // akhir input ke history_cbg
      }

      if ($codestatus != 200){
            $duplicate            = $response_log['duplicate'];
            $double_sep = '';
            for ($x = 0; $x < count($duplicate); $x++) {

                $double_sep .= '('.$duplicate[$x]['nomor_rm'].') '.$duplicate[$x]['nama_pasien'].' , ';
            } 

      }
      $arr = array(
          "response_code"            => $codestatus,
          "response_msg"             => $message,
          "double_sep"             => $double_sep,
      );



      die (json_encode($arr));
    }


    function sub_eclaim_grouping_stage1($base){
      //   $base->db->debug =true;

      $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
      $eccid              = ($this->S['userdata']->pid != '') ? $base->dbGetOne("select eccid from eclaim_coder where status='t' AND pid=".$this->S['userdata']->pid) : NULL ;
      $regpid                 = $this->get_var('regpid');
      $no_sep                 = $this->get_var('sep');

      $request = array(
                   "metadata"=>array(
                                  "method"          => "grouper",
                                  "stage"           => 1,
                               ),
                   "data"    =>array(
                                "nomor_sep"         => $no_sep
                                )

                );

      $json_request         = json_encode($request);
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];


      if($base->db->debug==true){
        echo '<pre>';
        print_r($response_log);
        echo '</pre>';
      }

      $special_cmg_option                         = $response_log['special_cmg_option'];
      $tipe_sp                                    = $special_cmg_option['0']['type'];
      $tipe_spros                                 = $special_cmg_option['1']['type'];
      $tipe_si                                    = $special_cmg_option['2']['type'];
      $tipe_sd                                    = $special_cmg_option['3']['type'];

      if ($tipe_sp!=''){
        $selectSP      = "<select name='special_SP' id='special_SP'>";
        $selectSPROS   = "<select name='special_SPROS' id='special_SPROS'>";
        $selectSD      = "<select name='special_SD id='special_SD'>";

        $s_sp          = '';
        $s_spro        = '';
        $s_si          = '';
        $s_sd          = '';

        if (is_array($special_cmg_option)) {
          foreach ($special_cmg_option as $row) {
            $tipe   = $row['type'];

            if ($tipe =='Special Procedure'){
              
                $selectSP     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_sp         .= ($s_sp != '') ? ',' : ''; //separator koma
                $s_sp         .= $row['code'].'|'.$row['description'];

            }else if ($tipe=='Special Prosthesis'){

                $selectSPROS     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_spro         .= ($s_spro != '') ? ',' : ''; //separator koma
                $s_spro         .= $row['code'].'|'.$row['description'];

            }else if ($tipe=='Special Drug'){

                $selectSD     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_sd         .= ($s_sd != '') ? ',' : ''; //separator koma
                $s_sd         .= $row['code'].'|'.$row['description'];

            }
          }
        }
        $selectSP        .= "</select>";
        $selectSPROS     .= "</select>";
        $selectSD        .= "</select>";
      }

      //echo $s_sp.'=='.$s_spro.'=='.$s_si.'=='.$s_sd;   
      
      if ($codestatus =='200'){
        // mulai input ke history_cbg

        $base->db->beginTrans();

        $record = array();

        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs = $base->dbquery($sql);
    
        if($cek <1){
          $record['regpid']               = $regpid;
          $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
        }

        $record['cbg_code']                          = $response_log['response']['cbg']['code'];
        $record['description']                       = $response_log['response']['cbg']['description'];
        $record['tarif_cbg']                         = $response_log['response']['cbg']['tariff'];

        // tarif alternatif
        $record['tarif_alternatif_kelas1']           = $response_log['tarif_alt']['0']['tarif_inacbg'];
        $record['tarif_alternatif_kelas2']           = $response_log['tarif_alt']['1']['tarif_inacbg'];
        $record['tarif_alternatif_kelas3']         = $response_log['tarif_alt']['2']['tarif_inacbg'];
        $record['tgl_grouping']                      = 'now()';

        // SPECIAL CMG

        $special_cmg_option                          = $response_log['special_cmg_option'];
        $tipe_cmg                                    = $special_cmg_option['0']['type'];

        $record['s_procedure']                       = $s_sp;
        $record['s_prothesis']                       = $s_spro;
        $record['s_sinv']                            = $s_si;
        $record['s_drug']                            = $s_sd;
        
        $record['eccid']                            = $eccid;
            
        if($cek >=1){
          $sql        = $base->db->getUpdateSQL($rs,$record);
        }else{
          $sql        = $base->db->getInsertSQL($rs,$record);
        }
        
        $ok               = $base->dbQuery($sql);

        if($base->db->debug==true)
        {
          $base->db->rollBackTrans();
          die('error : Debug');
        }

        if ($ok){
            $base->db->commitTrans(); 
        }else{
            $base->db->rollBackTrans();
        }
        // akhir input ke history_cbg
      }

        $arr = array(
                "response_code"            => $codestatus,
                "response_msg"             => $message,
            );

        die (json_encode($arr));

      }



    function sub_eclaim_grouping_stage1_ooollddss($base){
      //   $base->db->debug =true;

      $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
      $eccid              = ($this->S['userdata']->pid != '') ? $base->dbGetOne("select eccid from eclaim_coder where status='t' AND pid=".$this->S['userdata']->pid) : NULL ;
      $regpid                 = $this->get_var('regpid');
      $no_sep                 = $this->get_var('sep');

      $request = array(
                   "metadata"=>array(
                                  "method"          => "grouper",
                                  "stage"           => 1,
                               ),
                   "data"    =>array(
                                "nomor_sep"         => $no_sep
                                )

                );

      $json_request         = json_encode($request);
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];


      if($base->db->debug==true){
        echo '<pre>';
        print_r($response_log);
        echo '</pre>';
      }

      $special_cmg_option                         = $response_log['special_cmg_option'];
      $tipe_sp                                    = $special_cmg_option['0']['type'];
      $tipe_spros                                 = $special_cmg_option['1']['type'];
      $tipe_si                                    = $special_cmg_option['2']['type'];
      $tipe_sd                                    = $special_cmg_option['3']['type'];

      if ($tipe_sp!=''){
        $selectSP      = "<select name='special_SP' id='special_SP'>";
        $selectSPROS   = "<select name='special_SPROS' id='special_SPROS'>";
        $selectSD      = "<select name='special_SD id='special_SD'>";

        $s_sp          = '';
        $s_spro        = '';
        $s_si          = '';
        $s_sd          = '';

        if (is_array($special_cmg_option)) {
          foreach ($special_cmg_option as $row) {
            $tipe   = $row['type'];

            if ($tipe =='Special Procedure'){
              
                $selectSP     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_sp         .= $row['code'].'|'.$row['description'].',';

            }else if ($tipe=='Special Prosthesis'){

                $selectSPROS     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_spro         .= $row['code'].'|'.$row['description'].',';

            }else if ($tipe=='Special Drug'){

                $selectSD     .= "<option value=".$row['code'].">".$row['code'].' '.$row['description']."</option>";
                $s_sd         .= $row['code'].'|'.$row['description'].',';

            }
          }
        }
        $selectSP        .= "</select>";
        $selectSPROS     .= "</select>";
        $selectSD        .= "</select>";
      }

      //echo $s_sp.'=='.$s_spro.'=='.$s_si.'=='.$s_sd;   
      
      if ($codestatus =='200'){
        // mulai input ke history_cbg

        $base->db->beginTrans();

        $record = array();

        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs = $base->dbquery($sql);
    
        if($cek <1){
          $record['regpid']               = $regpid;
          $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
        }

        $record['cbg_code']                          = $response_log['response']['cbg']['code'];
        $record['description']                       = $response_log['response']['cbg']['description'];
        $record['tarif_cbg']                         = $response_log['response']['cbg']['tariff'];

        // tarif alternatif
        $record['tarif_alternatif_kelas1']           = $response_log['tarif_alt']['0']['tarif_inacbg'];
        $record['tarif_alternatif_kelas2']           = $response_log['tarif_alt']['1']['tarif_inacbg'];
        $record['tarif_alternatif_kelas3']         = $response_log['tarif_alt']['2']['tarif_inacbg'];
        $record['tgl_grouping']                      = 'now()';

        // SPECIAL CMG

        $special_cmg_option                          = $response_log['special_cmg_option'];
        $tipe_cmg                                    = $special_cmg_option['0']['type'];

        $record['s_procedure']                       = $s_sp;
        $record['s_prothesis']                       = $s_spro;
        $record['s_sinv']                            = $s_si;
        $record['s_drug']                            = $s_sd;
        
        $record['eccid']                            = $eccid;
            
        if($cek >=1){
          $sql        = $base->db->getUpdateSQL($rs,$record);
        }else{
          $sql        = $base->db->getInsertSQL($rs,$record);
        }
        
        $ok               = $base->dbQuery($sql);

        if($base->db->debug==true)
        {
          $base->db->rollBackTrans();
          die('error : Debug');
        }

        if ($ok){
            $base->db->commitTrans(); 
        }else{
            $base->db->rollBackTrans();
        }
        // akhir input ke history_cbg
      }

        $arr = array(
                "response_code"            => $codestatus,
                "response_msg"             => $message,
            );

        die (json_encode($arr));

      }

    function sub_eclaim_final($base){
      // $base->db->debug =true;

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $regpid                 = $this->get_var('regpid');
        $no_sep                 = $this->get_var('sep');
        $special_cmg            = str_replace('-','#',$this->get_var('special_cmg'));
        $coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' AND pid=".$this->S['userdata']->pid);

        $request = array(
                     "metadata"=>array(
                                    "method"          => "claim_final",
                                    "stage"           => 2,
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $no_sep,
                                  "coder_nik"         => $coder_nik,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];


     if($base->db->debug==true){
          echo '<pre>';
          print_r($response_log);
          echo '</pre>';
      }




    if ($codestatus =='200'){

// mulai input ke history_cbg

                      $base->db->beginTrans();

                      $record = array();

                        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
                        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
                        $rs = $base->dbquery($sql);
                  
                        if($cek <1){
                            $record['regpid']               = $regpid;
                            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
                        }

                      $record['finalisasi']                        = 't';
                    
                    if($cek >=1){
                          $sql        = $base->db->getUpdateSQL($rs,$record);
                    }else{
                          $sql        = $base->db->getInsertSQL($rs,$record);
                    }
                    
                    $ok               = $base->dbQuery($sql);

                    if($base->db->debug==true)
                    {
                      $base->db->rollBackTrans();
                      die('error : Debug');
                    }

                    if ($ok){
                        $base->db->commitTrans(); 
                    }else{
                        $base->db->rollBackTrans();
                    }


  // akhir input ke history_cbg

      }

      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));
    }

    function sub_eclaim_data_center_individual($base){

//       $base->db->debug =true;

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $regpid                 = $this->get_var('regpid');
        $no_sep                 = $this->get_var('sep');
        $special_cmg            = str_replace('-','#',$this->get_var('special_cmg'));
        $coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);

        $request = array(
                     "metadata"=>array(
                                    "method"          => "send_claim_individual",
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $no_sep,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];


     if($base->db->debug==true){
          echo '<pre>';
          print_r($response_log);
          echo '</pre>';
      }




    if ($codestatus =='200'){

// mulai input ke history_cbg

                      $base->db->beginTrans();

                      $record = array();

                        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
                        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
                        $rs = $base->dbquery($sql);
                  
                        if($cek <1){
                            $record['regpid']               = $regpid;
                            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
                        }

                      $record['kemenkes_dc_status']                            = '';
                      $record['bpjs_dc_status']                                = '';

                    if($cek >=1){
                          $sql        = $base->db->getUpdateSQL($rs,$record);
                    }else{
                          $sql        = $base->db->getInsertSQL($rs,$record);
                    }
                    
                    $ok               = $base->dbQuery($sql);

                    if($base->db->debug==true)
                    {
                      $base->db->rollBackTrans();
                      die('error : Debug');
                    }

                    if ($ok){
                        $base->db->commitTrans(); 
                    }else{
                        $base->db->rollBackTrans();
                    }


  // akhir input ke history_cbg

      }

      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));
    }

    function sub_eclaim_reedit($base){

//        $base->db->debug =true;

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $regpid                 = $this->get_var('regpid');
        $no_sep                 = $this->get_var('sep');
        $special_cmg            = str_replace('-','#',$this->get_var('special_cmg'));
        $coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);

        $request = array(
                     "metadata"=>array(
                                    "method"          => "reedit_claim",
                                    "stage"           => 2,
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $no_sep,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];


     if($base->db->debug==true){
          echo '<pre>';
          print_r($response_log);
          echo '</pre>';
      }




    if ($codestatus =='200'){

// mulai input ke history_cbg

                      $base->db->beginTrans();

                      $record = array();

                        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
                        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
                        $rs = $base->dbquery($sql);
                  
                        if($cek <1){
                            $record['regpid']               = $regpid;
                            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
                        }

                      $record['finalisasi']                        = 'f';
                    
                    if($cek >=1){
                          $sql        = $base->db->getUpdateSQL($rs,$record);
                    }else{
                          $sql        = $base->db->getInsertSQL($rs,$record);
                    }
                    
                    $ok               = $base->dbQuery($sql);

                    if($base->db->debug==true)
                    {
                      $base->db->rollBackTrans();
                      die('error : Debug');
                    }

                    if ($ok){
                        $base->db->commitTrans(); 
                    }else{
                        $base->db->rollBackTrans();
                    }

  // akhir input ke history_cbg

      }

      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));

    }

    function sub_eclaim_grouping_stage2($base){

//        $base->db->debug =true;

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $regpid                 = $this->get_var('regpid');
        $no_sep                 = $this->get_var('sep');
        $special_cmg            = str_replace('-','#',$this->get_var('special_cmg'));

        $request = array(
                     "metadata"=>array(
                                    "method"          => "grouper",
                                    "stage"           => 2,
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $no_sep,
                                  "special_cmg"       => $special_cmg,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];


     if($base->db->debug==true){
          echo '<pre>';
          print_r($response_log);
          echo '</pre>';
      }




    if ($codestatus =='200'){

// mulai input ke history_cbg

                      $base->db->beginTrans();

                      $record = array();

                        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
                        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
                        $rs = $base->dbquery($sql);
                  
                        if($cek <1){
                            $record['regpid']               = $regpid;
                            $record['pid']                  = $base->dbGetOne("select pid from regpatient where regpid=".$regpid);
                        }

                      $record['cbg_code']                          = $response_log['response']['cbg']['code'];
                      $record['description']                       = $response_log['response']['cbg']['description'];
                      $record['tarif_cbg']                         = $response_log['response']['cbg']['tariff'];

                      // tarif alternatif
                      $record['tarif_alternatif_kelas1']           = $response_log['tarif_alt']['0']['tarif_inacbg'];
                      $record['tarif_alternatif_kelas2']           = $response_log['tarif_alt']['1']['tarif_inacbg'];
                      $record['tarif_alternatif_kelasvip']           = $response_log['tarif_alt']['2']['tarif_inacbg'];
                      $record['tgl_grouping']                      = 'now()';

                      /* start di kosongkan dulu*/
                      $record['special_cmg_procedure']             = $row['code'];
                      $record['special_cmg_procedure_desc']        = $row['description'];
                      $record['tarif_sp']                          = $row['tariff'];
                      $record['special_cmg_prosthesis']            = $row['code'];
                      $record['special_cmg_prosthesis_desc']       = $row['description'];
                      $record['tarif_prothesis']                   = $row['tariff'];
                      $record['special_cmg_drug']                  = $row['code'];
                      $record['special_cmg_drug_desc']             = $row['description'];
                      $record['tarif_sdrug']                       = $row['tariff'];
                      /* end di kosongkan dulu*/


                      $special_cmg_option                         = $response_log['response']['special_cmg'];
                      $tipe_sp                                    = $special_cmg_option['0']['type'];
                      $tipe_spros                                 = $special_cmg_option['1']['type'];
                      $tipe_si                                    = $special_cmg_option['2']['type'];
                      $tipe_sd                                    = $special_cmg_option['3']['type'];


                      if ($tipe_sp!=''){
                                  if (is_array($special_cmg_option)) {
                                      foreach ($special_cmg_option as $row) {
                                        $tipe   = $row['type'];
                                                if ($tipe =='Special Procedure'){
                                                      $record['special_cmg_procedure']             = $row['code'];
                                                      $record['special_cmg_procedure_desc']        = $row['description'];
                                                      $record['tarif_sp']                          = $row['tariff'];

                                                }else if ($tipe=='Special Prosthesis'){
                                                      $record['special_cmg_prosthesis']             = $row['code'];
                                                      $record['special_cmg_prosthesis_desc']        = $row['description'];
                                                      $record['tarif_prothesis']                   = $row['tariff'];

                                                }else if ($tipe=='Special Drug'){
                                                      $record['special_cmg_drug']             = $row['code'];
                                                      $record['special_cmg_drug_desc']        = $row['description'];
                                                      $record['tarif_sdrug']                  = $row['tariff'];
                                                }
                                         }
                                    }
                              }

                      $record['cmg_selected_sp']                       = $this->get_var('sp');
                      $record['cmg_selected_spro']                     = $this->get_var('spro');
                      $record['cmg_selected_sinv']                     = $this->get_var('sinv');
                      $record['cmg_selected_sdrug']                    = $this->get_var('sdrug');

                    
                    if($cek >=1){
                          $sql        = $base->db->getUpdateSQL($rs,$record);
                    }else{
                          $sql        = $base->db->getInsertSQL($rs,$record);
                    }
                    
                    $ok               = $base->dbQuery($sql);

                    if($base->db->debug==true)
                    {
                      $base->db->rollBackTrans();
                      die('error : Debug');
                    }

                    if ($ok){
                        $base->db->commitTrans(); 
                    }else{
                        $base->db->rollBackTrans();
                    }


  // akhir input ke history_cbg

      }

      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));
      


    }

    function sub_eclaim_get_data_perclaim($base){

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $request = array(
                     "metadata"=>array(
                                    "method"        => "set_claim_data",
                                    "nomor_sep"     => "0301R00112140006067"
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => "0301R00112140006061",
                                  "tgl_masuk"         => "2015-07-01 07:00:00",
                                  "tgl_pulang"        => "2016-01-07 15:00:00",
                                  "jenis_rawat"       => "1",
                                  "kelas_rawat"       => "3",
                                  "birth_weight"      => "",
                                  "discharge_status"  => "1",
                                  "diagnosa"          => "D56.1#A41.3",
                                  "procedure"         => "36.6#88.09",
                                  "adl_sub_acute"     => "15",
                                  "adl_chronic"       => "12",
                                  "tarif_rs"          => "2500000",
                                  "tarif_poli_eks"    => "100000",
                                  "nama_dokter"       => "dr. Erna",
                                  "icu_indikator"     => "1",
                                  "icu_los"           => "2",
                                  "ventilator_hour"   => "5",
                                  "kode_tarif"        => "AP",
                                  "payor_id"          => "3",
                                  "payor_cd"          => "JKN",
                                  "coder_nik"         => "123123123123"
                                  )

                  );
         $json_request = json_encode($request);

          $ok   = $this->_send_claim($base,$url,$json_request);

        print_r($ok);

    }

    function sub_eclaim_pull_data($base){


        $tpl        = $base->_get_tpl("bpjs/eclaim_pull_data.html");
        $tpl->defineDynamicBlock('row');
        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $start            =  date('Y-m-d',strtotime($this->get_var('tgl1',date('Y-m-d'))));   
        $end              =  date('Y-m-d',strtotime($this->get_var('tgl2',date('Y-m-d')))); 
        $tipe             = $this->get_var('tipe'); 

        if ($tipe=='t'){
            $tipe =1;
        }else if ($tipe=='f') {
            $tipe = 2;
        }else {
          $tipe  = '';
        }


        $request = array(
                     "metadata"=>array(
                                    "method"          => "pull_claim",
                                 ),
                     "data"    =>array(
                                  "start_dt"            => $start,
                                  "stop_dt"             => $end,
                                  "jenis_rawat"         => $tipe,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];
        $datax                = $response_log['response']['data'];
/*
echo '<pre>';
print_r($datax);
echo '</pre>';
*/
if ($codestatus==200){
            $delimiter = "\n";
            $splitcontents = explode($delimiter, $datax);
            $no =0;
            $tabel    = '<table width="100%" border="1">';
            foreach ( $splitcontents as $line )
            {
                $data_nya = explode("\t", $line);


                $no++;

                if (count($data_nya) <= 1)continue;

                if ($no==1){

                      $tabel_a  = '<thead><tr>';
                      for ($i=0; $i < 59; $i++) { 
                            $tabel_a  .= '<th>'.$data_nya[$i].'</th>';
                      }

                      $tabel_a  .= '<tr></thead>';
                      $tabel    .= $tabel_a;

                }else{

                      $tabel_a  = '<tr>';
                      for ($i=0; $i < 59; $i++) { 
                        $tabel_a  .= '<td>'.$data_nya[$i].'</td>';
                      }
                      $tabel_a  .= '<tr>';
                      $tabel    .= $tabel_a;


                }



            }

                $tabel .= '</table>';

      }else{

        $tabel    = '<h1 style="text-align:center">'.$codestatus.' '.$message.'</h1>';
      }

  if ($tipe==1){
    $tipenya  = 'Rawat Inap';
  }else{
    $tipenya  = 'Rawat Jalan';
  }
  $tpl->assign(array(
      'DATANA'           => $tabel,
      'PERIODA'          => $start.' s/d '.$end.' Jenis Rawat : '.$tipe.' ('.$tipenya.') ',
  ));


  $this->tpl =& $tpl;

    }

    function sub_eclaim_get_per_claim($base){

        $tpl        = $base->_get_tpl("bpjs/eclaim_pull_data_perclaim.html");
        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $sep              = $this->get_var('nomor_sep'); 

        if ($tipe=='t'){
            $tipe =1;
        }else if ($tipe=='f') {
            $tipe = 2;
        }else {
          $tipe  = '';
        }


        $request = array(
                     "metadata"=>array(
                                    "method"          => "get_claim_data",
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $sep,
                                  )

                  );

        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];
        $datax                = $response_log['response']['data'];

/*
echo '<pre>';
print_r($datax);
echo '</pre>';
*/
      if ($codestatus==200){
          $responsenya      = $codestatus.' '.$message;
          $color            = 'green';
      }else{
          $responsenya      = ' ['.$codestatus.'] '.$message;
          $color            = 'red';
            die("<script language='javascript'>alert('".$responsenya."'); window.close();</script>");
      }

      $datana       = '';

      foreach ($datax as $key => $value) {


          if(is_array($value)){

                foreach ($value as $key2 => $value2) {
/*
CAN BERES DI SKIPP DL HARUS DI TANYAIN
                  echo $value2;

                    echo '<pre>';
                      print_r($value);
                    echo '</pre>';


                  $datana2    = "## ".$value2['response']['cbg'].'<br>';
                  echo 'xxx : '.$datana2;
                  */

                  # code...
                }

          }

        $datana       .= '<tr><td class="label" style="height:20px; width:30%; font-size:1.2em">'.str_replace('_',' ', strtoupper($key)).'</td><td>'.$value.$datana2.'</td></tr>';
        # code...
      }

  $tpl->assign(array(

        'RESPONSE'                        => $responsenya,
        'COLOR'                           => $color,
        'DATANA'                          => $datana,

  ));


  $this->tpl =& $tpl;

    }

  function sub_eclaim_setup_payor($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_setup_payor.html");
    $tpl->defineDynamicBlock('row');

    $sql        = "SELECT * FROM eclaim_payor ORDER BY epid ASC";
    $rs         = $base->dbQuery($sql);
    
    if($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='6' align='center'>data <i>payor</i> belum ada</td></tr>");
    } else {
      $no         = 1;
      while(!$rs->EOF)
      {    
        $tpl->assignDynamic('row',array(
              'VNO'                  => $no++,
              'PAYORID'              => $rs->fields['payor_id'],
              'PAYORCODE'            => $rs->fields['code'],
              'PPN'                  => $rs->fields['payment_plan_name'],
              'EPID'                 => $rs->fields['epid'],
              'STATUS'               => ($rs->fields['status']=='f')?'TIDAK AKTIF':'AKTIF',
        ));
        $tpl->parseConcatDynamic('row');

        $rs->moveNext();
      }
    }

    $this->tpl =& $tpl;

  }

    function sub_add_edit_payor($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_setup_add_payor.html");
    $epid       = $this->get_var('epid');

    if ($epid !=''){
      $rs       = $base->dbQuery("select * from eclaim_payor where epid=".$epid);
        $payor_id         = $rs->fields['payor_id'];
        $payor_cd         = $rs->fields['code'];
        $ppn              = $rs->fields['payment_plan_name'];
        $status           = $rs->fields['status'];
    }else{
        $payor_id         = '';
        $payor_cd         = '';
        $ppn              = '';
        $status           = '';
    }


      $tpl->assign(array(
                    'PAYORID'              => $payor_id,
                    'PAYORCODE'            => $payor_cd,
                    'PPN'                  => $ppn,
                    'EPID'                 => $epid,
                    'CH'                   => ($status=='t')?'checked="checked"':'',
      ));

          $this->tpl =& $tpl;

    }

    function sub_add_edit_payor_act($base){
//        $base->db->debug =true;
      $epid        = $this->get_var('epid',-1);
      $payorid     = $this->get_var('payorid');
      $payorcode   = $this->get_var('payorcode');
      $ppn         = $this->get_var('ppn');
      $status      = $this->get_var('status','f');


      $sql  = "SELECT * FROM eclaim_payor where epid=".$epid;
      $rs = $base->dbquery($sql);

      $record = array();
      $record['payor_id']                           = $payorid;
      $record['payment_plan_name']                  = $ppn;
      $record['code']                               = $payorcode;
      $record['status']                             = $status;

      if($epid > 0){

            $sql        = $base->db->getUpdateSQL($rs,$record);
      }else{
            $sql        = $base->db->getInsertSQL($rs,$record);
      }

      $ok               = $base->dbQuery($sql);

      if ($ok){
              die("<script language='javascript'>alert('Berhasil'); window.location.replace('index.php?mod=verifikasi_bpjs_new&cmd=eclaim_setup_payor&".MYSID."')</script>");          
      }

    }

  function sub_eclaim_coder_setup($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_coder_setup.html");
    $tpl->defineDynamicBlock('row');

    $sql        = "SELECT a.*,b.name_real FROM eclaim_coder a inner join person b ON (a.pid=b.pid) ORDER BY b.name_real ASC";
    $rs         = $base->dbQuery($sql);
    
    if($rs->EOF) {
      $tpl->assign('row',"<tr><td colspan='4' align='center'>data <i>coder</i> belum ada</td></tr>");
    } else {
      $no         = 1;
      while(!$rs->EOF)
      {    
        $tpl->assignDynamic('row',array(
          'VNO'                  => $no++,
          'ECCID'                => $rs->fields['eccid'],
          'CODER'                => $rs->fields['name_real'],
          'NIK'                  => $rs->fields['eclaim_nik'],
        ));
        $tpl->parseConcatDynamic('row');

        $rs->moveNext();
      }
    }
    $this->tpl =& $tpl;
      
  }

    function sub_eclaim_print($base){
//        $base->db->debug =true;
      $tpl        = $base->_get_tpl("bpjs/eclaim_print.html");
      $regpid     = $this->get_var('regpid');

      $sql              = "SELECT x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,b.date_birth,
                                    b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
                                    date (b.date_birth) as tanggal_lahir,date (a.reg_date) as tanggal_masuk,date (a.discharge_date) as tanggal_keluar,
                                    (CASE WHEN b.sex='m' THEN '1 Laki Laki' ELSE '2 Perempuan' END) as gender,e.ifirm_name,
                                    to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
                                    to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
                                   (CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE j.weight::varchar END) as weight,
                                   (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
                                       ELSE  (date(a.discharge_date) - date(a.reg_date) ) END) as los,
                                   (CASE WHEN l.dijamin_sejumlah_uang > 0 
                                     THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
                                    to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
                                    y.nama_tarif, 
                                    EXTRACT(YEAR FROM b.date_birth) as tahun_lahir,
                                    (date(a.reg_date) - date(b.date_birth)) as age_hari,

                                    (CASE 
                                        WHEN x.cara_keluar = 1 THEN  'Atas Persetujuan Dokter'
                                        WHEN x.cara_keluar = 2 THEN  'Di Rujuk'
                                        WHEN x.cara_keluar = 3 THEN  'Atas Permintaan Pasien'
                                        WHEN x.cara_keluar = 4 THEN  'Meninggal Dunia'
                                        ELSE 
                                            ''
                                        END) as cara_keluar

                            FROM regpatient a
                                 INNER JOIN person b ON (a.pid = b.pid)
                                 INNER JOIN person c ON (a.doctor_id = c.pid)
                                 INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                                 INNER JOIN insurance_firm e ON (a.ifirm_id=e.ifirm_id)
                                LEFT JOIN history_cbg x ON (a.regpid=x.regpid)
                                LEFT JOIN general j ON (a.regpid=j.regpid)
                                LEFT JOIN (
                                      SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
                                                FROM bill_patient_row 
                                                    GROUP BY regpid
                                            ) k ON (a.regpid=k.regpid)
                                LEFT JOIN (
                                      SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                                                FROM bill_patient aa
                                                    LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                    WHERE bb.pay_type=3
                                                    GROUP BY regpid, bb.ifirm_id
                                            ) l ON (a.regpid=l.regpid)
                                LEFT JOIN (
                                      SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                                                FROM bill_patient aa
                                                    LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                    WHERE bb.pay_type=1
                                                    GROUP BY regpid
                                            ) m ON (a.regpid=m.regpid)
                               LEFT JOIN mom_child n ON (a.regpid=n.child_regpid)
                               LEFT JOIN eclaim_jenis_tarif y ON (x.kode_tarif=y.kode_tarif)

                            WHERE  a.regpid={$regpid}
                            ";

        $rs               = $base->dbQUery($sql);


      $kd_rs                  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kode_rs'");
      $kelas_rs               = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
      $nm_rs                  = $base->dbGetOne("SELECT upper(data) FROM configs WHERE confname='company_name'");
      $eclaim_jenis_tarif     = $base->dbGetOne("SELECT upper(data) FROM configs_rs WHERE confname='eclaim_jenis_tarif'");
      $umur_tahun         = (date('Y') - $rs->fields['tahun_lahir'])-1;
      if ($umur_tahun < 1) $umur_tahun =0;

      $jnsprwtn               = ($rs->fields['is_inpatient']=='t')?'1 Rawat Inap':'2 Rawat Jalan';

      if ($rs->fields['kelas_kirim']==1){
        $kelasrawat     = '1 - Kelas 1';
      }else if ($rs->fields['kelas_kirim']==2){
        $kelasrawat     = '2 - Kelas 2';
      }else if ($rs->fields['kelas_kirim']==3){
        $kelasrawat     = '3 - Kelas 3';
      }
      
        $rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
        $icdview      = '';
        $icdview_add      = '';
        while (!$rs_icd10->EOF)
          {  
            if ($rs_icd10->fields['is_utama'] =='t'){
              // $icdview  .= '<div style="padding:2px; width:97%;">'.$rs_icd10->fields['kode'].'  '.$rs_icd10->fields['nama'].'</div>';
              $icdview  .= $rs_icd10->fields['kode'].'  '.$rs_icd10->fields['nama'];
            }else{
              // $icdview_add  .= '<div style="padding:2px; width:97%;">'.$rs_icd10->fields['kode'].'  '.$rs_icd10->fields['nama'].'</div>';
              $icdview_add  .= $rs_icd10->fields['kode'].'  '.$rs_icd10->fields['nama'];
            }

            $rs_icd10->moveNext();
          }
        $icdview      .= '';


      $sql_diag9           = "SELECT b.code , b.str
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      while (!$rsx9->EOF)
      {
        // $icd9view  .= '<div style="padding:2px; width:97%;">'.$rsx9->fields['code'].'  '.$rsx9->fields['str'].'</div>';
        $icd9view  .= $rsx9->fields['code'].'  '.$rsx9->fields['str']."<br>";
        $rsx9->moveNext();
      }


      $total  = $rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];
      $tpl->assign(array(
                    'REGPID'                  => $regpid,
                    'KODERS'                  => $kd_rs,
                    'KELASRS'                 => $kelas_rs,
                    'NAMARS'                  => $nm_rs,
                    'JENISTRF'                => $eclaim_jenis_tarif,
                    'NOKA'                    => $rs->fields['no_kartu'],
                    'NOSEP'                   => $rs->fields['sep'],
                    'NORM'                    => $this->get_medical_record_id($rs->fields['pid']),
                    'TGLMSK'                  => date('d/m/Y',strtotime($rs->fields['tanggal_masuk'])),
                    'TGLKLR'                  => date('d/m/Y',strtotime($rs->fields['tanggal_keluar'])),
                    'DISDATE'                 => date('d/m/Y',strtotime($rs->fields['tanggal_keluar'])),
                    'UMURTHN'                 => $umur_tahun.' Tahun',
                    'UMURHR'                  => $rs->fields['age_hari'].' Hari',
                    'JNSPRAWATAN'             => $jnsprwtn,
                    'TGLLAHIR'                => date('d/m/Y',strtotime($rs->fields['tanggal_lahir'])),
                    'CARAPLG'                 => $rs->fields['cara_keluar'],
                    'JNSKELAMIN'              => $rs->fields['gender'],
                    'LOS'                     => $rs->fields['los']. ' Hari',
                    'KLSPERAWATAN'            => $kelasrawat,
                    'BERATLAHIR'              => ($rs->fields['weight']!='')?$rs->fields['weight']:'-',
                    'DIAGNOSAUTAMA'           => $icdview,
                    'DIAGNOSASEK'             => $icdview_add,
                    'ICD9'                    => $icd9view,
                    'ACUTE'                   => $rs->fields['sub_acute'],
                    'CRONIC'                  => $rs->fields['cronic'],
                    'KODECBG'                 => $rs->fields['cbg_code'],
                    'DESC'                    => $rs->fields['description'],
                    'TOTCBG'                  => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cbg']),
                    'SUBACUTE'                => 'Rp. '.$this->format_money($base,$rs->fields['tarif_subacute']),
                    'CRONICRP'                => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cronic']),
                    'TOTALTARIF'              => 'Rp. '.$this->format_money($base,$total),
                    'TARIFRS'                 => 'Rp. '.$this->format_money($base,$rs->fields['dijamin']),
                    'NAMA_PASIEN'             => $rs->fields['nama_pasien'],
      ));

      $this->tpl =& $tpl;

    }

    function sub_add_edit_coder($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_setup_add_coder.html");
    $eccid       = $this->get_var('eccid');

    if ($eccid !=''){
      $rs       = $base->dbQuery("select * from eclaim_coder where eccid=".$eccid);
        $pid              = $rs->fields['pid'];
        $eclaim_nik       = $rs->fields['eclaim_nik'];
        $status           = $rs->fields['status'];
    }else{
        $pid              = '';
        $eclaim_nik       = '';
        $status           = '';
    }

    $res_person = $base->dbQuery("SELECT name_real, pid FROM person where pid < 2 order by name_real asc");
    $cb_person  = $res_person->getMenu2('pid', $pid,
                                    true, false, 0, 'class="textbox"');

      $tpl->assign(array(
                    'ECCID'                => $eccid,
                    'CODER'                => $cb_person,
                    'NIK'                  => $eclaim_nik,
                    'CH'                   => ($status=='t')?'checked="checked"':'',
      ));

          $this->tpl =& $tpl;
    }

    function sub_add_edit_coder_act($base){
//       $base->db->debug =true;
      $eccid       = $this->get_var('eccid',-1);
      $pid         = $this->get_var('pid');
      $nik         = $this->get_var('nik');
      $status      = $this->get_var('status','f');


      $sql  = "SELECT * FROM eclaim_coder where eccid=".$eccid;
      $rs = $base->dbquery($sql);

      $record = array();
      $record['pid']                                = $pid;
      $record['eclaim_nik']                         = $nik;
      $record['status']                             = $status;

//print_r($record);

      if($eccid  > 0 ){

            $sql        = $base->db->getUpdateSQL($rs,$record);
      }else{
            $sql        = $base->db->getInsertSQL($rs,$record);
      }

      $ok               = $base->dbQuery($sql);

      if ($ok){
              die("<script language='javascript'>alert('Berhasil'); window.location.replace('index.php?mod=verifikasi_bpjs_new&cmd=eclaim_coder_setup&".MYSID."')</script>");          
      }

    }

    function sub_eclaim_jenis_tarif($base){
      $tpl        = $base->_get_tpl("bpjs/eclaim_setup_tarif.html");
      $tpl->defineDynamicBlock('row');

      $sql        = "SELECT * FROM eclaim_jenis_tarif ORDER BY jtecid ASC";
      $rs         = $base->dbQuery($sql);
      
      if($rs->EOF) {
        $tpl->assign('row',"<tr><td colspan='5' align='center'>jenis tarif belum ada</td></tr>");
      } else {
        $no         = 1;
        while(!$rs->EOF)
        {    

          $tpl->assignDynamic('row',array(
                'VNO'                  => $no++,
                'JTECID'               => $rs->fields['jtecid'],
                'NAMA'                 => $rs->fields['nama_tarif'],
                'KODE'                 => $rs->fields['kode_tarif'],
                'STATUS'               => ($rs->fields['is_aktif']=='f')?'TIDAK AKTIF':'AKTIF',
          ));
          $tpl->parseConcatDynamic('row');

          $rs->moveNext();
        }
      }
      
      $this->tpl =& $tpl;

    }

    function sub_add_edit_tarif($base){
    $tpl        = $base->_get_tpl("bpjs/eclaim_setup_add_tarif.html");
    $jtecid       = $this->get_var('jtecid');

    if ($jtecid !=''){
      $rs       = $base->dbQuery("select * from eclaim_jenis_tarif where jtecid=".$jtecid);
        $nama         = $rs->fields['nama_tarif'];
        $kode         = $rs->fields['kode_tarif'];
        $status       = $rs->fields['is_aktif'];
    }else{
        $nama         = '';
        $kode         = '';
        $status       = '';
    }


      $tpl->assign(array(
                    'NAMA'                 => $nama,
                    'KODE'                 => $kode,
                    'JTECID'               => $jtecid,
                    'CH'                   => ($status=='t')?'checked="checked"':'',
      ));

          $this->tpl =& $tpl;

    }

    function sub_add_edit_tarif_act($base){
//        $base->db->debug =true;
      $jtecid      = $this->get_var('jtecid',-1);
      $nama        = $this->get_var('nama');
      $kode        = $this->get_var('kode');
      $status      = $this->get_var('status','f');


      $sql  = "SELECT * FROM eclaim_jenis_tarif where jtecid=".$jtecid;
      $rs = $base->dbquery($sql);

      $record = array();
      $record['nama_tarif']                           = $nama;
      $record['kode_tarif']                           = $kode;
      $record['is_aktif']                               = $status;

      if($jtecid > 0){

            $sql        = $base->db->getUpdateSQL($rs,$record);
      }else{
            $sql        = $base->db->getInsertSQL($rs,$record);
      }

      $ok               = $base->dbQuery($sql);

      if ($ok){
              die("<script language='javascript'>alert('Berhasil'); window.location.replace('index.php?mod=verifikasi_bpjs_new&cmd=eclaim_jenis_tarif&".MYSID."')</script>");          
      }

    }

    function sub_eclaim_update_data_pasien($base){
    //$base->db->debug =true;
    $tpl        = $base->_get_tpl("bpjs/udpate_data_pasien.html");
    // $rm         = ($this->get_var('pid')!='')?$this->return_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('pid'))))):'';
   // $rm         = ($this->get_var('pid')!='')?$this->get_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('pid'))))):'';
    $rm         = ($this->get_var('pid')!='')?$this->get_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('pid'))))):'';

    if ($rm==''){
      $addsql     = " WHERE 1=2";
    }else{
      //$addsql     = " WHERE a.pid=".$rm;
      $addsql     = " WHERE a.pid=".$this->get_var('pid');
    }
    $rs         = $base->dbQuery("select a.*,b.no_kartu from  person a left join verifikasi_bpjs b ON (a.pid=b.pid) {$addsql} LIMIT 1");

      $tpl->assign(array(
                    'VRM'                 => ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:$this->get_var('pid'),
                    'VRM2'                 => $this->get_var('pid'),
                    'VNAMA'               => $rs->fields['name_real'],
                    'VNORM'               => $this->get_medical_record_id($rs->fields['pid']),
                    'VLAHIR'              => date('d M Y',strtotime($rs->fields['date_birth'])),
                    'VLAHIR2'             => date('Y-m-d',strtotime($rs->fields['date_birth'])),
                    'VKELAMIN'            => ($rs->fields['sex']=='f')?'Perempuan':'Laki Laki',
                    'SEX'                 => ($rs->fields['sex']=='f')?2:1,
                    'NOKA'                => $rs->fields['no_kartu'],
      ));

          $this->tpl =& $tpl;
    }

    function sub_eclaim_update_data_pasien_act($base){

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $rm           = $this->get_var('rm');
        $rmlama       = $this->get_var('rmlama');
        $nomorkartu   = $this->get_var('nomorkartu');
        $tgl_lahir    = $this->get_var('tgl_lahir');
        $nama_pasien  = $this->get_var('nama');
        $rmdieklaim        = $this->get_var('rmdieklaim');
        $gender       = $this->get_var('gender');
        if ($rmdieklaim=='') $rmdieklaim = $rm;

        if ($rmdieklaim=='unll') $rmdieklaim = $rm;


        if ($rmlama!=''){
          $rm       = $rmlama;
        }
        $request = array(
                     "metadata"=>array(
                                    "method"      => "update_patient",
                                    "nomor_rm"    => $rmdieklaim
                                         ),
                     "data"    =>array(
                                    "nomor_kartu"   => $nomorkartu,
                                    "nomor_rm"      => $rm,
                                    "nama_pasien"   => $nama_pasien,
                                    "tgl_lahir"     => $tgl_lahir,
                                    "gender"        => $gender
                                 )
                  );
        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];


      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));

        echo '<pre>';
        print_r($request);
        print_r($response_log);
        echo '</pre>';
    }

    function sub_eclaim_delete_patient($base){

        $url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $coder_nik            = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);
        $rm                   = $this->get_var('rm');

        $request = array(
                     "metadata"=>array(
                                    "method"      => "delete_patient",
                                         ),
                     "data"    =>array(
                                    "nomor_rm"         => $rm,
                                    "coder_nik"        => $coder_nik
                                 )
                  );
        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];



      $arr = array(
              "response_code"            => $codestatus,
              "response_msg"             => $message,
          );

      die (json_encode($arr));
        echo '<pre>';
        print_r($request);
        print_r($response_log);
        echo '</pre>';


    }

    function sub_eclaim_delete_claim($base){

        $url                  = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
        $coder_nik            = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);
        $nomor_sep            = $this->get_var('nomor_sep');
        $regpid               = $this->get_var('regpid');
        $request = array(
                     "metadata"=>array(
                                    "method"        => "delete_claim",
                                 ),
                     "data"    =>array(
                                  "nomor_sep"         => $nomor_sep,
                                  "coder_nik"         => $coder_nik,
                                  )

                  );
        $json_request         = json_encode($request);
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];
        $error_no             = $response_log['metadata']['error_no'];
        $dbdelete             = "Database Teramedik Belum Terhapus";
        if ($codestatus==200){
          $rs                = $base->db->Query("DELETE FROM history_cbg where regpid=".$regpid);
          $dbdelete          = 'Terhapus';
        }

        die("<script language='javascript'>alert('".$codestatus ." :: ". $message ." \\n  Status Data Teramedik :".$dbdelete."'); window.close();</script>");

        echo '<pre>';
        print_r($request);
        print_r($response_log);
        echo '</pre>';


    }
		
###################################################################### END E-CLAIM ######################################################################

      function sub_pengajuan_sep($base){
				$tpl        = $base->_get_tpl("bpjs/pengajuan_sep.html");

				$from = $this->get_var('from');
				$noka = $this->get_var('noka');
				$namapeserta = $this->get_var('namapeserta');
				$nama = ($noka!='' && $namapeserta!='') ? " : $namapeserta [ $noka ] ": '';
				
				$tpl->assign(array(
					'FROM'	=> $from,
					'NOKA'	=> $noka,
					'NAMAPESERTA'	=> $namapeserta,
					'NAMA'	=> $nama,
					'SEL1'	=> ($this->get_var('jp')==1) ? "selected='selected'" : "",
					'SEL2'	=> ($this->get_var('jp')==2) ? "selected='selected'" : "",
				));
				
				$this->tpl =& $tpl;
      }

      function sub_pengajuan_sep_act($base){
//        $base->db->debug =true;
          $nokartu          = $this->get_var('nokartu');

          $from           = $this->get_var('from');
          $tglsep           = $this->get_var('tglsep');
          $jp               = $this->get_var('jp');
          $keterangan       = $this->get_var('keterangan');
          $namapeserta       = $this->get_var('namapeserta');

          $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp       = time();
          $str            = $uid."&".$timestmp;
          $user           = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);

           $data = array (
                'request'     => array(
                              't_sep'  => array(
                                    'noKartu'         => $nokartu,
                                    'tglSep'          => $tglsep,
                                    'jnsPelayanan'    => $jp,
                                    'keterangan'      => $keterangan,
                                    'user'            => $user,
                                           )
                                )
          );

          $data           = json_encode($data);
          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $url            = "$uri"."Sep/pengajuanSEP";
          $data           = str_replace('\n','',$data);
          $data           = str_replace('\"','',$data);

          $response       = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
          $pengajuanSEP   = json_decode($response, true);
          $codestatus     = $pengajuanSEP['metaData']['code'];
          $message        = $pengajuanSEP['metaData']['message'];

          if($codestatus==200){
            $ok     = $base->dbQuery("insert into pengajuan_sep 	
																				(nokartu,tgl_sep,jns_pelayanan,keterangan,user_send,create_id)
																			values 
																				('".$nokartu."','".$tglsep."','".$jp."','".$keterangan."','".$user."',".$this->S['userdata']->pid.")");

						if($ok){
							$msg = "[$codestatus] $message" ;
							if($from=='sep') {
								die("<script language='javascript'>alert('$msg'); window.opener.close();window.close();</script>");
							} else {
								die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=verifikasi_bpjs_new&cmd=approval_sep')</script>");
							}
						}
          }else{
						$msg = "BPJS Response :   \\n [$codestatus] $message";
						if($from=='sep') {
              die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=verifikasi_bpjs&cmd=pengajuan_sep&from=$from&noka=$nokartu&namapeserta=$namapeserta&jp=$jp&".MYSID."')</script>");
						} else {
              die("<script language='javascript'>alert('$msg'); window.location.replace('?mod=verifikasi_bpjs_new&cmd=pengajuan_sep')</script>");
						}
					}
      }


      function sub_approval_sep($base){
//        $base->db->debug =true;
        $tpl        = $base->_get_tpl("bpjs/approval_sep.html");
        $tpl->defineDynamicBlock('row');
      
        $start            = $this->get_var('tgl1',date('d-m-Y'));   
        $end              = $this->get_var('tgl2',date('d-m-Y')); 
      
        $rs         = $base->dbQuery("SELECT * FROM pengajuan_sep where DATE(tgl_sep) between date('".$start."') AND date('".$end."')");
      
          if($rs->EOF){
              $tpl->Assign(array(
                'row'              => '<tr><td colspan=5 align=center>Tidak Ada Data</td></tr>',
                ));        
          }
          $no=1;
          while (!$rs->EOF)
            {

              $tpl->assignDynamic('row', array(
                        'no'                        => $no++,
                        'nokartu'                   => $rs->fields['nokartu'],
                        'tgl_sep'                   => date('d M Y',strtotime($rs->fields['tgl_sep'])),
                        'jenis_pelayanan'           => ($rs->fields['jns_pelayanan']==1)?'Rawat Inap':'Rawat Jalan',
                        'status'                    => ($rs->fields['status_approve']=='t')?'<img src="images/mark4.gif">':'<img src="images/mark2.gif" style="cursor:pointer" onclick= popFullScreen("?mod=verifikasi_bpjs&cmd=approval_sep_act&psid='.$rs->fields['psid'].'")>',
                        'keterangan'                => $rs->fields['keterangan'],
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }
        

              $tpl->Assign(array(
                  'tgl1'                => $start,
                  'tgl2'                => $end,

                ));        

            $this->tpl =& $tpl;

      }




      function sub_approval_sep_act($base){
        $psid    = $this->get_var('psid');

        $rs               = $base->dbQuery("select * from pengajuan_sep where psid=".$psid); 


          $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp       = time();
          $str            = $uid."&".$timestmp;
          $user           = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);

           $data = array (
                'request'     => array(
                              't_sep'  => array(
                                    'noKartu'         => $rs->fields['nokartu'],
                                    'tglSep'          => date('d M Y',strtotime($rs->fields['tgl_sep'])),
                                    'jnsPelayanan'    => $rs->fields['jns_pelayanan'],
                                    'keterangan'      => $rs->fields['keterangan'],
                                    'user'            => $user,
                                           )
                                )
          );

          $data           = json_encode($data);
          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $url            = "$uri"."Sep/aprovalSEP";
          $data           = str_replace('\n','',$data);
          $data           = str_replace('\"','',$data);

          $response       = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
          $approval_sep   = json_decode($response, true);
          $codestatus     = $approval_sep['metaData']['code'];
          $message        = $approval_sep['metaData']['message'];

          if($codestatus==200){
                      $ok   = $base->dbQuery("update pengajuan_sep set status_approve='t',approval_date=date(now()), approved_by='".$this->S['userdata']->pid."',user_approved='".$user."' where psid=".$psid);
                      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.close();window.opener.location.reload();</script>");

          }else{

                      die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.close();</script>");

              }

      }



  function sub_lembar_pengajuan_klaim($base){
    //$base->db->debug =true;
          $tpl        = $base->_get_tpl("bpjs/lpk.html");
          $tpl->defineDynamicBlock('row');
          $cari       = $this->get_var('cari');
          $start            = $this->get_var('tgl1',date('d-m-Y'));   
          $end              = $this->get_var('tgl2',date('d-m-Y')); 
          $tipe             = $this->get_var('tipe'); 
          $sudah             = $this->get_var('sudah');

          $filter           = '';
          if($tipe!='') $filter .= " AND a.is_inpatient='".$tipe."'";
          if($sudah!=''){
		if($sudah=='t'){
			$filter .= " AND d.lpkid NOTNULL";
		}else{
			$filter .= "AND d.lpkid IS NULL";
		}
	}


          $sql              ="SELECT a.regpid,c.name_real,
                                     b.no_kartu,
                                     b.sep,
                                     date (a.reg_date) as reg_date,
                                     date (a.discharge_date) as discharge_date,
				     d.lpkid
                              FROM regpatient a
                                   INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
                                   INNER JOIN person c ON (a.pid = c.pid)
				   LEFT JOIN lpk d ON (a.regpid=d.regpid)
                              WHERE DATE (a.reg_date) BETWEEN DATE ('$start') AND DATE ('$end')
                                    AND a.is_discharged ='t'
                                    $filter";

          $rs                 = $base->dbQuery($sql);
          $no                 = 1;

            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=5 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }

          while (!$rs->EOF)
            {

              $tpl->assignDynamic('row', array(
                        'VNO'                => $no++,
                        'VRM'                => $this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA'              => $rs->fields['name_real'],
                        'VNOKA'              => $rs->fields['no_kartu'],
                        'VSEP'               => $rs->fields['sep'],
                        'TGLMASUK'           => $rs->fields['reg_date'],
                        'TGLKELUAR'          => $rs->fields['discharge_date'],
                        'REGPID'             => $rs->fields['regpid'],
                        'STATUS'             => $alamat,
			'LPK'		     => ($rs->fields['lpkid']!='')?'<b>Sudah Dibuat LPK</b>':'<p style="color:red">Belum Dibuat LPK</p>'
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }


          $tpl->assign(array(
                'tgl1'          => $start,
                'tgl2'          => $end,
                'SEP'           => $this->get_var('sep'),
                'CHTRI'         => ($tipe=='t')?'selected="selected"':'',
                'CHTRJ'         => ($tipe=='f')?'selected="selected"':'',
                'CHS'         => ($sudah=='t')?'selected="selected"':'',
                'CHB'         => ($sudah=='f')?'selected="selected"':'',
          ));

        
            $this->tpl =& $tpl;
      }


      function sub_detail_lpk($base){
//    $base->db->debug =true;
          $tpl               = $base->_get_tpl("bpjs/detail_lpk.html");
          $cari              = $this->get_var('cari');
          $regpid            = $this->get_var('regpid');   

          $sql              ="SELECT a.pid,a.regpid,c.name_real,d.*,
                                     b.no_kartu,
                                     b.sep,
                                     date (a.reg_date) as reg_date,
                                     date (a.discharge_date) as discharge_date
                              FROM regpatient a
                                   INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
                                   INNER JOIN person c ON (a.pid = c.pid)
                                   LEFT JOIN lpk d ON (a.regpid = d.regpid)
                              WHERE a.is_discharged ='t'
                                    AND a.regpid=".$regpid."";

          $rs                 = $base->dbQuery($sql);

          $rs_tindakLanjut = $base->dbQuery("SELECT 'Diperbolehkan Pulang' as tindaklanjutname,1 as tindaklanjutkode
                                                UNION ALL
                                                SELECT 'Pemeriksaan Penunjang' as tindaklanjutname,2 as tindaklanjutkode
                                                UNION ALL
                                                SELECT 'Dirujuk Ke' as tindaklanjutname,3 as tindaklanjutkode
                                                UNION ALL
                                                SELECT 'Kontrol Kembali' as tindaklanjutname,4 as tindaklanjutkode
                                                ");

          $cb_tindakLanjut = $rs_tindakLanjut->getMenu2('tindaklanjut', $rs->fields['tindak_lanjut'],
                                          true, false, 0, 'class="textbox"  id="tindaklanjut"');


      $rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
      $icdview      = '';
      $icdsend      = '';
      
      while (!$rs_icd10->EOF)
      {  
        if ($rs_icd10->fields['is_utama'] =='t'){
          $icdx     = 'Utama';
        }else{
          $icdx     = 'Sekunder';
        }
        $icdview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rs_icd10->fields['nama'].'  <b>'.$rs_icd10->fields['kode'].'</b><i style=" color:#999; margin-left:1%">'.$icdx.'</i></div>
                   ';
        $icdsend  .= $rs_icd10->fields['kode']."-";

        $rs_icd10->moveNext();
      }
      $icdview      .= '';
      $icdsend      .= '-';
      $icdsend      = str_replace('--','',$icdsend);
      $sql_diag9           = "SELECT b.code , b.str
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      $icd9send     = '';
      while (!$rsx9->EOF)
      {
        $icd9view  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rsx9->fields['str'].'  <b>'.$rsx9->fields['code'].'</b></div>';
        $icd9send  .= $rsx9->fields['code']."-";
        $rsx9->moveNext();
      }

      $icd9send      .= '-';
      $icd9send      = str_replace('--','',$icd9send);



          $tpl->assign(array(
                'PID'                   => $rs->fields['pid'],
                'VNAMA'                 => $rs->fields['name_real'],
                'VNOKA'                 => $rs->fields['no_kartu'],
                'SEP'                   => $rs->fields['sep'],
                'TGLMASUK'              => $rs->fields['reg_date'],
                'TGLKELUAR'             => $rs->fields['discharge_date'],
                'REGPID'                => $rs->fields['regpid'],
                'POLI'                  => $rs->fields['poli'],
                'POLITEXT'              => $rs->fields['politext'],
                'TINDAKLANJUT'          => $cb_tindakLanjut,
                'RUANGRAWAT'            => $rs->fields['ruangrawat'],
                'RUANGRAWATTEXT'        => $rs->fields['ruangrawattext'],
                'KELASRAWAT'            => $rs->fields['kelasrawat'],
                'KELASRAWATTEXT'        => $rs->fields['kelasrawattext'],
                'SPESIALISTIK'          => $rs->fields['spesialistik'],
                'SPESIALISTIKTEXT'      => $rs->fields['spesialistiktext'],
                'CARAKELUAR'            => $rs->fields['cara_keluar'],
                'CARAKELUARTEXT'        => $rs->fields['carakeluartext'],
                'KONDISIPULANG'         => $rs->fields['kondisi_pulang'],
                'KONDISIPULANGTEXT'     => $rs->fields['pascapulangtext'],
                'REGPID'                => $regpid,
                'LPKID'                 => $rs->fields['lpkid'],
                'KDPROV'                => $rs->fields['dirujuk_ke'],
                'NMPROV'                => $rs->fields['nmprovider'],
                'DIAGNOSA'              => $rs->fields[''],
                'DIAGNOSATEXT'          => $rs->fields[''],
                'PROCEDURE'             => $rs->fields[''],
                'PROCEDURETEXT'         => $rs->fields[''],
                'DIAGNOSA'              => $icdview,
                'DIAGNOSASEND'          => $icdsend,
                'PROCEDURE'             => $icd9view,
                'PROCEDURESEND'         => $icd9send,

                'TGLKONTROL'            => date('Y-m-d',strtotime($rs->fields['tgl_kontrol'])),
                'POLIKONTROL'           => $rs->fields['polikontrol'],
                'POLIKONTROLTEXT'       => $rs->fields['polikontroltext'],
                'DOKTER'                => $rs->fields['dpjp'],
                'DOKTERTEXT'            => $rs->fields['doktertext'],
          ));


            $this->tpl =& $tpl;

      }


      function _send_request_ref($url, $hashsignature, $uid, $timestmp){
        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature
          );
                
        curl_setopt($session, CURLOPT_VERBOSE, 0);
        curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        $response = curl_exec($session);
        return $response;
    
      }



      function sub_bpjs_referensi($base){

          $tpl        = $base->_get_tpl("bpjs/bpjs_referensi.html");
          $cari       = $this->get_var('cari');
          $tipe       = $this->get_var('tipe');
          $data       = '';

                $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $timestmp   = time();
                $str        = $uid."&".$timestmp;
                $method     = $this->get_var('method');
                $cari       = $this->get_var('cari');
                $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");

                if($tipe=='ruangrawat'){
                    $completeurl = "$uri"."referensi/ruangrawat";
                    $tipe_list   = 'list';
                }else if ($tipe=='poli'){
                    $completeurl = "$uri"."referensi/poli/".$cari;
                    $tipe_list   = 'poli';
                }else if ($tipe=='polikontrol'){
                    $completeurl = "$uri"."referensi/poli/".$cari;
                    $tipe_list   = 'poli';
                }else if ($tipe=='dokter'){
                    $completeurl = "$uri"."referensi/dokter/".$cari;
                    $tipe_list   = 'list';
                }else if ($tipe=='procedure'){
                    $completeurl = "$uri"."referensi/procedure/".$cari;
                    $tipe_list   = 'procedure';
                }else if ($tipe=='kelasrawat'){
                    $completeurl = "$uri"."referensi/kelasrawat";
                    $tipe_list   = 'list';
                }else if ($tipe=='spesialistik'){
                    $completeurl = "$uri"."referensi/spesialistik";
                    $tipe_list   = 'list';
                }else if ($tipe=='carakeluar'){
                    $completeurl = "$uri"."referensi/carakeluar";
                    $tipe_list   = 'list';
                }else if ($tipe=='pascapulang'){
                    $completeurl = "$uri"."referensi/pascapulang";
                    $tipe_list   = 'list';
                }else if ($tipe=='diagnosa'){
                    $completeurl = "$uri"."referensi/diagnosa/".$cari;
                    $tipe_list   = 'diagnosa';
                }

                $response = $this->_send_request_ref($completeurl, $this->HashBPJS($base), $uid, $timestmp);

            $decode = json_decode($response, true);

            if($decode['metaData']['message']) {
              $data = "<tr><td align='center' colspan='3'>Tidak Ada Data</td></tr>";
            } else {
              $bpjs_ref  =  $decode['response'][$tipe_list];

              if (is_array($bpjs_ref)){
                foreach ($bpjs_ref as $i => $data_ref ){
                  $pilih    = '<input type="button" name="button" value="Pilih" onclick= "pilih(\''.$data_ref['kode'].'\',\''.$data_ref['nama'].'\')"; />';
                  $data     .="<tr>
                                <td>".$data_ref['kode']."</td>
                                <td>".$data_ref['nama']."</td>
                                <td>".$pilih."</td>
                                </tr>";
                }
              }
            }
/*
  echo '<pre>';
  print_r($faskes_data);
  echo '</pre>';
*/

           $tpl->Assign(array(
                  'CARI'              => $cari,
                  'tipe'              => $tipe,
                  'DATA'              => $data,
                  ));

  
          $this->tpl =& $tpl;
      }



      function sub_send_lpk($base){

     //   $base->db->debug =true;
          $sep                   = $this->get_var('sep');
          $regd                  = $this->get_var('regd');
          $disd                  = $this->get_var('disd');
          $jaminan               = $this->get_var('jaminan');
          $poli                  = $this->get_var('poli');
          $ruangrawat            = $this->get_var('ruangrawat');
          $kelasrawat            = $this->get_var('kelasrawat');
          $spesialistik          = $this->get_var('spesialistik');
          $carakeluar            = $this->get_var('carakeluar');
          $kondisipulang         = $this->get_var('kondisipulang');
          $tindaklanjut          = $this->get_var('tindaklanjut');
          $kodePPK               = $this->get_var('kodePPK');
          $tglkontrol            = $this->get_var('tglkontrol');
          $polikontrol           = $this->get_var('polikontrol');
          $dpjp                  = $this->get_var('dpjp');
          $tglmasuk              = $this->get_var('regd');
          $regpid                = $this->get_var('regpid');
          $politext              = $this->get_var('politext'); 
          $ruangrawattext        = $this->get_var('ruangrawattext');
          $kelasrawattext        = $this->get_var('kelasrawattext');
          $spesialistiktext      = $this->get_var('spesialistiktext');
          $carakeluartext        = $this->get_var('carakeluartext');
          $pascapulangtext       = $this->get_var('pascapulangtext');
          $nmprovider            = $this->get_var('nmprovider');
          $polikontroltext       = $this->get_var('polikontroltext');
          $doktertext            = $this->get_var('doktertext');
          $lpkid                 = $this->get_var('lpkid');


          $user               = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);


      $rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
      $icd10      = '';
      $noicd      = 1;
      while (!$rs_icd10->EOF)
      {  
        $icd10 .= '
                      {
                          "kode": "'.$rs_icd10->fields['kode'].'",
                          "level": "'.$noicd++.'"
                          },';
        $rs_icd10->moveNext();
      }

      $sql_diag9           = "SELECT b.code , b.str
                              FROM patient_icd9 a
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9     = '';
      while (!$rsx9->EOF)
      {

        $icd9  .= '
                          {
                              "kode": "'.$$rsx9->fields['code'].'"
                            },';
        $rsx9->moveNext();
      }





          $dataLpk ='{
                 "request": {
                    "t_lpk": {
                       "noSep": "'.$sep.'",
                       "tglMasuk": "'.$tglmasuk.'",
                       "tglKeluar": "'.$disd.'",
                       "jaminan": "'.$jaminan.'",
                       "poli": {
                          "poli": "'.$poli.'"
                       },
                       "perawatan": {
                          "ruangRawat": "'.$ruangrawat.'",
                          "kelasRawat": "'.$kelasrawat.'",
                          "spesialistik": "'.$spesialistik.'",
                          "caraKeluar": "'.$carakeluar.'",
                          "kondisiPulang": "'.$kondisipulang.'"
                       },
                       "diagnosa": [
                          '.$icd10.'
                       ],
                       "procedure": [
                          '.$icd9.'
                       ],
                       "rencanaTL": {
                          "tindakLanjut": "'.$tindaklanjut.'",
                          "dirujukKe": {
                             "kodePPK": "'.$kodePPK.'"
                          },
                          "kontrolKembali": {
                             "tglKontrol": "'.$tglkontrol.'",
                             "poli": "'.$polikontrol.'"
                          }
                       },
                       "DPJP": "'.$dpjp.'",
                       "user": "'.$user.'"
                    }
                 }
              }               
                       ';

//$this->myprint_r($dataLpk);


                $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $timestmp       = time();
                $str            = $uid."&".$timestmp;
                $secret         = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
                $hasher         = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
                $url            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $completeurl    = "$url"."LPK/insert";
                if($lpkid!=''){
                    $completeurl    = "$url"."LPK/update";
                }
                $response       = $this->_post_lpk($completeurl, $this->HashBPJS($base), $uid, $timestmp, $dataLpk);
                $response_data  = json_decode($response, true);
                $codestatus     = $response_data['metaData']['code'];
                $message        = $response_data['metaData']['message'];

//$this->myprint_r($response_data);
        $arr = array(
                "response_code"            => $codestatus,
                "response_msg"             => $message,
            );


        if($codestatus==200){
                if($lpkid!=''){
                    $sql  = "SELECT * FROM lpk where lpkid=".$lpkid;
                }else{
                    $sql  = "SELECT * FROM lpk where 1=2";
                }

                $rs = $base->dbquery($sql);

                $record = array();
//echo $pascapulangtext;                
                $record['regpid']                            = $regpid;
                $record['sep']                               = $sep;
                $record['poli']                              = $poli;
                $record['jaminan']                           = $jaminan;
                $record['ruangrawat']                        = $ruangrawat;
                $record['kelasrawat']                        = $kelasrawat;
                $record['spesialistik']                      = $spesialistik;
                $record['cara_keluar']                       = $carakeluar;
                $record['kondisi_pulang']                    = $kondisipulang;
                $record['tindak_lanjut']                     = $tindaklanjut;
                $record['dirujuk_ke']                        = $kodePPK;
                $record['tgl_kontrol']                       = $tglkontrol;
                $record['polikontrol']                       = $polikontrol;
                $record['dpjp']                              = $dpjp;
                $record['userbpjs']                          = $user;
                $record['politext']                          = $politext;
                $record['ruangrawattext']                    = $ruangrawattext;
                $record['kelasrawattext']                    = $kelasrawattext;
                $record['spesialistiktext']                  = $spesialistiktext;
                $record['carakeluartext']                    = $carakeluartext;
                $record['pascapulangtext']                   = $pascapulangtext;
                $record['nmprovider']                        = $nmprovider;
                $record['polikontroltext']                   = $polikontroltext;
                $record['doktertext']                        = $doktertext;
                $record['lpk_kode']                          = $response_data['response'];
                $record['create_id']                         = $this->S['userdata']->pid;
                $record['modify_id']                         = $this->S['userdata']->pid;


                if($lpkid !=''){

                $record['modify_id']                         = $this->S['userdata']->pid;
                $record['modify_time']                       = 'now()';
                      $sql        = $base->db->getUpdateSQL($rs,$record);
                }else{
                      $sql        = $base->db->getInsertSQL($rs,$record);
                }

                $ok               = $base->dbQuery($sql);

        }

        die (json_encode($arr));

      }


      function _post_lpk($url, $hashsignature, $uid, $timestmp,$data){

        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature
          );
                
        curl_setopt($session, CURLOPT_VERBOSE, 0);
        curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        if($this->get_var('lpkid')!=''){
          curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
        }else{
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "POST");
        }
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        $response = curl_exec($session);
        return $response;

      }     

      function _post_lpk_del($url, $hashsignature, $uid, $timestmp,$data){

        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature
          );
                
        curl_setopt($session, CURLOPT_VERBOSE, 0);
        curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, "DELETE");
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        $response = curl_exec($session);
        return $response;

      }        


      function sub_lokasi_laka_search($base){
          $tipe       = $this->get_var('tipe');
          $val       = $this->get_var('val');

          $timestmp   = time();

          $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");

          if($tipe=='provinsi')
            $completeurl = "$uri"."referensi/propinsi";
          if($tipe=='kabupaten')
            $completeurl = "$uri"."referensi/kabupaten/propinsi/".$val;
          if($tipe=='kecamatan')
            $completeurl = "$uri"."referensi/kecamatan/kabupaten/".$val;

          $response = $this->_send_request_diagnosa($completeurl, $this->HashBPJS($base), $uid, $timestmp);

          $decode = json_decode($response, true);

          $mydata = $decode['response']['list'];

          //$this->myprint_r($decode);

          die(json_encode($mydata));
      }        

	function sorting_dpjp_by_name($a, $b) {
		return strcmp($a['nama'], $b['nama']);
	}

      function sub_bpjs_dpjp_search($base)
      {
          $tpl            = $base->_get_tpl("bpjs/bpjs_dpjp_search.html");
          $jenis_layanan  = $this->get_var('jenis_layanan');
          $cari           = $this->get_var('cari');
          $mydate         = $this->get_var('mydate',date('d-m-Y'));
          $data           = '';

          if ($cari !=''){
              $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
              $timestmp   = time();
              $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
              
              $mytgl = explode("-",$mydate);
              $mytgl = $mytgl[2].'-'.$mytgl[1].'-'.$mytgl[0];

              $completeurl = "$uri"."referensi/dokter/pelayanan/".$jenis_layanan."/tglPelayanan/".$mytgl."/Spesialis/".$cari;

              //echo $completeurl;

              $response = $this->_send_request_diagnosa($completeurl, $this->HashBPJS($base), $uid, $timestmp);

              $decode = json_decode($response, true);

              $codestatus		= $decode['metaData']['code'];
              $message			= $decode['metaData']['message'];
              $dokter_dpjp	= $decode['response']['list'];							
              
							//$this->myprint_r($dokter_dpjp);
							if($codestatus == '200' && !empty($dokter_dpjp)) {

								usort($dokter_dpjp, array($this, 'sorting_dpjp_by_name'));

								if (is_array($dokter_dpjp)){
									foreach ($dokter_dpjp as $i => $data_dokter )
									{
										$pilih    = '<input type="button" name="button" value="Pilih" onclick= "pilih(\''.$data_dokter['kode'].'\',\''.$data_dokter['nama'].'\')"; />';
										$data     .="<tr>
																	<td>".$data_dokter['kode']."</td>
																	<td>".$data_dokter['nama']."</td>
																	<td>".$pilih."</td>
																 </tr>";
									}
								}
							} else {
								$data     .="<tr><td colspan='3' align='center' color='red'>Response BPJS : <b>$message<b></td></tr>";
							}
          }

          $sql_cb = "Select name_short, bpjs_dept_code from department 
                      where COALESCE(bpjs_dept_code,'') <> '' AND is_del IS FALSE AND is_inactive IS FALSE
                      ORDER BY name_short";

          $rs_cb = $base->dbquery($sql_cb);     
          $cmbpoly = $rs_cb->getmenu2('cari',$cari,true,false,0,'id="cari" class="textbox"');

          $tpl->Assign(array(
            'CARI'    => $cari,
            'CMBPOLY' => $cmbpoly,
            'DATA'    => $data,
            'MYDATE'  => $mydate,
            'DRANAP'  => $jenis_layanan == 1 ? 'selected' : '',
            'DRAJAL'  => $jenis_layanan == 2 ? 'selected' : '',
          ));
  
          $this->tpl =& $tpl;
      }

  function sub_rujukan($base){
    //$base->db->debug =true;
          $tpl        = $base->_get_tpl("bpjs/rujukan.html");
          $tpl->defineDynamicBlock('row');
          $cari       = $this->get_var('cari');
          $start            = $this->get_var('tgl1',date('d-m-Y'));   
          $end              = $this->get_var('tgl2',date('d-m-Y')); 
          $tipe             = $this->get_var('tipe'); 
          $strujuk             = $this->get_var('strujuk'); 
          $filter           = '';

          if($tipe!='') $filter .= " AND a.is_inpatient='".$tipe."'";
          if($strujuk !=''){
              if($strujuk =='t'){
                  $filter .= " AND  d.rujid IS NOT NULL";
              }else{
                  $filter .= " AND  d.rujid IS NULL";
              }
          }

          $sql              ="SELECT a.regpid,c.name_real,
                                     b.no_kartu,
                                     b.sep,
                                     date (a.reg_date) as reg_date,
                                     date (a.discharge_date) as discharge_date,d.no_rujukan,d.rujid
                              FROM regpatient a
                                   INNER JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
                                   INNER JOIN person c ON (a.pid = c.pid)
                                   LEFT JOIN rujukan d ON (b.bpjsid=d.bpjsid)
                              WHERE DATE (a.reg_date) BETWEEN DATE ('$start') AND DATE ('$end')
--                                    AND a.is_discharged ='t'
                                    $filter";

          $rs                 = $base->dbQuery($sql);
          $no                 = 1;

            if($rs->EOF){
                $tpl->Assign(array(
                  'row'              => '<tr><td colspan=5 align=center>Tidak Ada Data</td></tr>',
                  ));        
            }

          while (!$rs->EOF)
            {

              $tpl->assignDynamic('row', array(
                        'VNO'                => $no++,
                        'VRM'                => $this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA'              => $rs->fields['name_real'],
                        'VNOKA'              => $rs->fields['no_kartu'],
                        'VSEP'               => $rs->fields['sep'],
                        'TGLMASUK'           => $rs->fields['reg_date'],
                        'TGLKELUAR'          => $rs->fields['discharge_date'],
                        'REGPID'             => $rs->fields['regpid'],
                        'NORUJUKAN'          => $rs->fields['no_rujukan'],
                        'STATUS'             => $alamat,
                        'RUJID'              => $rs->fields['rujid'],
                        'DSP'                => ($rs->fields['no_rujukan']!='')?'':'none',
                ));
        
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
            }


          $tpl->assign(array(
                'tgl1'          => $start,
                'tgl2'          => $end,
                'SEP'           => $this->get_var('sep'),
                'CHTRI'         => ($tipe=='t')?'selected="selected"':'',
                'CHTRJ'         => ($tipe=='f')?'selected="selected"':'',
                        'CHS'                => ($strujuk=='t')?'selected="selected"':'',
                        'CHB'                => ($strujuk=='f')?'selected="selected"':'',
          ));

        
            $this->tpl =& $tpl;
      }

      function sub_form_rujukan($base){
      //  $base->db->debug =true;
      $tpl        = $base->_get_tpl("bpjs/form_rujukan.html");
      $regpid     = $this->get_var('regpid');

      $rs         = $base->dbQUery("select a.sep,b.tgl_rujukan,b.*,
                                            a.bpjsid,b.rujid
                                            from verifikasi_bpjs a 
                                            LEFT JOIN rujukan b  ON (a.bpjsid=b.bpjsid) where a.regpid=".$regpid);

      $rstipe     = $base->dbQuery("(SELECT 'Penuh' as tipe, 0 as kode)
                                    union all
                                    (SELECT 'Partial' as tipe, 1 as kode)
                                    union all
                                    (SELECT 'Rujuk Balik' as tipe, 2 as kode)
                                    ");
      $tprjk      = $rstipe->getMenu2('tiperujukan', $rs->fields['tipe_rujukan'],
                                          true, false, 0, 'class="textbox" id="tipe_rujukan"');
             
        $tpl->assign(array(
                      'REGPID'                 => $regpid,
                      'NOSEP'                  => $rs->fields['sep'],
                      'tglrujukan'             => ($rs->fields['tgl_rujukan'] !='')?date('Y-m-d',strtotime($rs->fields['tgl_rujukan'])):'',
                      'PPK_DIRUJUK'            => $rs->fields['ppk_dirujuk'],
                      'PPK_DIRUJUK_TEXT'       => $rs->fields['ppk_dirujuk_nama'],
                      'VDIAG'                  => $rs->fields['diagnosa'],
                      'VDIAGTEXT'              => $rs->fields['diagnosa_nama'],
                      'TIPERUJUKAN'            => $tprjk,
                      'POLIRUJUK'              => $rs->fields['poli_rujukan'],
                      'POLITEXT'               => $rs->fields['poli_rujukan_nama'],
                      'RUJID'                  => $rs->fields['rujid'],
                      'BPJSID'                 => $rs->fields['bpjsid'],
                      'NORUJUKAN'              => $rs->fields['no_rujukan'],
          'catatan'          => $rs->fields['catatan'],
		      'jenis_pelayanan'		       => ($rs->fields['jenis_pelayanan'])?$rs->fields['jenis_pelayanan']:0,
                      'selri'                  => ($rs->fields['jenis_pelayanan']=='1')?'selected="selected"':'',
                      'selrj'                  => ($rs->fields['jenis_pelayanan']=='2')?'selected="selected"':'',
        ));

            $this->tpl =& $tpl;

      }
      function sub_print_rujukan($base){
        $tpl      = $base->_get_tpl("bpjs/print_rujukan.html");
        $rujid    = $this->get_var('rujid');
        $rs       = $base->dbQuery("SELECT a.*,b.nama_peserta,b.no_kartu ,d.sex
                                                  FROM rujukan a 
                                                  INNER JOIN verifikasi_bpjs b ON (a.bpjsid=b.bpjsid)  
                                                  INNER JOIN regpatient c ON (b.regpid=c.regpid)  
                                                  INNER JOIN person d ON (c.pid=d.pid)  
                                    WHERE a.rujid=".$rujid);


          if($rs->fields['tipe_rujukan']==0){
                $tiperujukan      = 'RUJUKAN PENUH';
          }elseif($rs->fields['tipe_rujukan']==1){
                $tiperujukan      = 'RUJUKAN PARTIAL';
          }elseif($rs->fields['tipe_rujukan']==2){
                $tiperujukan      = 'RUJUKAN RUJUK BALIK';
          }

          $tpl->assign(array(
                'norujukan'          => $rs->fields['no_rujukan'],
                'ppk_dirujuk_nama'   => $rs->fields['ppk_dirujuk_nama'],
                'NAMA'               => $rs->fields['nama_peserta'],
                'NOKA'               => $rs->fields['no_kartu'],
                'keterangan'         => $rs->fields['catatan'],
                'poli_rujukan_nama'  => $rs->fields['poli_rujukan_nama'],
                'RAWAT'              => ($rs->fields['jenis_pelayanan']==1)?'RAWAT INAP':'RAWAT JALAN',
                'DIAGNOSA'           => $rs->fields['diagnosa'] .' - '.$rs->fields['diagnosa_nama'],
                'SEX'                => ($rs->fields['sex']=='f')?'Perempuan':'Laki Laki',
                'RSNAME'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
                'DATE'               => date('d M Y'),
                'TIPERUJUKAN'        => $tiperujukan,
          ));

        
            $this->tpl =& $tpl;
      }
      function sub_rujukan_act($base){

      //  $base->db->debug =true;
          $nokartu            = $this->get_var('nokartu');

          $tglsep             = $this->get_var('tglsep');
          $jp                 = $this->get_var('jp');
          $keterangan         = $this->get_var('keterangan');

          $uid                = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp           = time();
          $str                = $uid."&".$timestmp;
          $user               = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);
          $sep                = $this->get_var('sep');
          $tglrujukan         = $this->get_var('tglrujukan');
          $jp                 = $this->get_var('jp');
          $dirujuk            = $this->get_var('dirujuk');
          $dirujuk_nama       = $this->get_var('dirujuk_nama');
          $diagnosa           = $this->get_var('diagnosa');
          $diagnosa_nama      = $this->get_var('diagnosa_nama');
          $polirujuk          = $this->get_var('polirujuk');
          $politext           = $this->get_var('politext');
          $catatan            = $this->get_var('catatan');
          $tiperujukan        = $this->get_var('tiperujukan');
          $bpjsid             = $this->get_var('bpjsid');
          $rujid             = $this->get_var('rujid');

          $norujukan             = $this->get_var('norujukan');
          $user               = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);


      if($norujukan==''){
                           $data = array (
                                'request'     => array(
                                              't_rujukan'  => array(
                                                    'noSep'                    => $sep,
                                                    'tglRujukan'               => $tglrujukan,
                                                    'ppkDirujuk'               => $dirujuk,
                                                    'jnsPelayanan'             => $jp,
                                                    'catatan'                  => $catatan,
                                                    'diagRujukan'              => $diagnosa,
                                                    'tipeRujukan'              => $tiperujukan,
                                                    'poliRujukan'              => $polirujuk,
                                                    'user'                     => '"'.$user.'"',
                                                           )
                                                )
                          );


                          $data           = json_encode($data);
                          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                          $url            = "$uri"."Rujukan/insert";
                          $data           = str_replace('\n','',$data);
                          $data           = str_replace('\"','',$data);
                          $caraupdate     = 'POST';
                          $response       = $this->_insert_rujukan($url, $this->HashBPJS($base), $uid, $timestmp, $data,$caraupdate);
                          $rujukandata    = json_decode($response, true);
                          $codestatus     = $rujukandata['metaData']['code'];
                          $message        = $rujukandata['metaData']['message'];
                          $datarujuk      = $rujukandata['response'];
                          $norujukan      = $datarujuk['rujukan']['noRujukan'];
                      }else{

                           $data = array (
                                'request'     => array(
                                              't_rujukan'  => array(
                                                    'noRujukan'                => $norujukan,
                                                    'tglRujukan'               => $tglrujukan,
                                                    'ppkDirujuk'               => $dirujuk,
                                                    'jnsPelayanan'             => $jp,
                                                    'catatan'                  => $catatan,
                                                    'diagRujukan'              => $diagnosa,
                                                    'tipeRujukan'              => $tiperujukan,
                                                    'poliRujukan'              => $polirujuk,
                                                    'user'                     => '"'.$user.'"',
                                                           )
                                                )
                          );


                          $data           = json_encode($data);
                          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                          $url            = "$uri"."Rujukan/update";
                          $data           = str_replace('\n','',$data);
                          $data           = str_replace('\"','',$data);
                          $caraupdate     = 'PUT';
                          $response       = $this->_insert_rujukan($url, $this->HashBPJS($base), $uid, $timestmp, $data,$caraupdate);
                          $rujukandata    = json_decode($response, true);
                          $codestatus     = $rujukandata['metaData']['code'];
                          $message        = $rujukandata['metaData']['message'];
                          $datarujuk      = $rujukandata['response'];

                      }



//          $this->myprint_r($rujukandata);


          if($codestatus==200){

                if($rujid!=''){
                    $sql  = "SELECT * FROM rujukan where rujid=".$rujid;
                }else{
                    $sql  = "SELECT * FROM rujukan where 1=2";
                }

                $rs = $base->dbquery($sql);

                $record = array();
                $record['bpjsid']                            = $bpjsid;
                $record['no_rujukan']                        = $norujukan;
                $record['tgl_rujukan']                       = $tglrujukan;
                $record['diagnosa']                          = $diagnosa;
                $record['diagnosa_nama']                     = $diagnosa_nama;
                $record['poli_rujukan']                      = $polirujuk;
                $record['poli_rujukan_nama']                 = $politext;
                $record['ppk_dirujuk']                       = $dirujuk;
                $record['ppk_dirujuk_nama']                  = $dirujuk_nama;
                $record['catatan']                           = $catatan;
                $record['jenis_pelayanan']                   = $jp;
                $record['tipe_rujukan']                      = $tiperujukan;
                $record['user_send']                         = $user;
                $record['create_id']                         = $this->S['userdata']->pid;
                $record['modify_id']                         = $this->S['userdata']->pid;


                if($rujid !=''){

                $record['modify_id']                         = $this->S['userdata']->pid;
                $record['modify_time']                       = 'now()';
                      $sql        = $base->db->getUpdateSQL($rs,$record);
                }else{
                      $sql        = $base->db->getInsertSQL($rs,$record);
                }

                $ok               = $base->dbQuery($sql);



                  if($ok){

                      die("<script language='javascript'>alert('[".$codestatus."] ".$message." '); window.close();</script>");

                  }


          }else{

                die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); 
                  window.close();</script>");

              }

      }


      function _insert_rujukan($url, $hashsignature, $uid, $timestmp,$data,$caraupdate){

        $session = curl_init($url);
        $arrheader =  array(
          'X-cons-id: '.$uid,
          'X-timestamp: '.$timestmp,
          'X-signature: '.$hashsignature
          );
                
        curl_setopt($session, CURLOPT_VERBOSE, 0);
        curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
        curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
        curl_setopt($session , CURLOPT_CUSTOMREQUEST, $caraupdate);
        curl_setopt($session , CURLOPT_POSTFIELDS,$data);
        $response = curl_exec($session);
        return $response;

      }        


      function sub_del_lpk($base){

     //   $base->db->debug =true;
          $sep                   = $this->get_var('sep');
          $regpid                = $this->get_var('regpid');
          $lpkid                 = $this->get_var('lpkid');


          $user               = $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid);


          $dataLpk ='  {
                       "request": {
                          "t_lpk": {
                             "noSep": "'.$sep.'"             
                          }
                       }
                    } ';

//$this->myprint_r($dataLpk);


                $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $timestmp       = time();
                $str            = $uid."&".$timestmp;
                $secret         = $base->dbgetOne("select data from configs_rs where confname='pass_bpjs'");
                $hasher         = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
                $url            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $completeurl    = "$url"."LPK/delete";
                $response       = $this->_post_lpk_del($completeurl, $this->HashBPJS($base), $uid, $timestmp, $dataLpk);
                $response_data  = json_decode($response, true);
                $codestatus     = $response_data['metaData']['code'];
                $message        = $response_data['metaData']['message'];

//$this->myprint_r($response_data);
        $arr = array(
                "response_code"            => $codestatus,
                "response_msg"             => $message,
            );


        if($codestatus==200){

                $ok               = $base->dbQuery("DELETE FROM lpk where regpid='".$regpid."' AND lpkid=".$lpkid);

        }

        die (json_encode($arr));

      }
	
	function sub_print_bpjs_count($base)/*{{{*/
	{
		$array['create_id']     = $this->S['userdata']->pid;
		$array['regpid']        = $this->get_var('regpid');
		$sql                    = "SELECT * FROM history_print_sep WHERE 1=2";
		$rs                     = $base->dbquery($sql);
		$rs                     = $base->dbquery($base->db->getInsertSql($rs,$array));
	}/*}}}*/

  function sub_print_bpjs($base)/*{{{*/
  {
    $regpid         	= $this->get_var('regpid');
    $ifirmx         	= $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
    $pid            	= $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);
    $print          	= $this->get_var('print','no');
    $ppk_pelayanan		= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual				= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
		$verifikasi_bpjs	= $this->get_var('verifikasi_bpjs');
    
    $counter                = "SELECT count(A.regpid) FROM history_print_sep A WHERE A.regpid='$regpid'"; 
    $hasil_counter          = $base->dbGetOne($counter);
    
    /* if($print == 'yes'){
			$tpl            = $base->_get_tpl('bpjs/print_bpjs_2.html');
			$array['create_id']     = $this->S['userdata']->pid;
			$array['regpid']        = $regpid;
			$sql                    = "SELECT * FROM history_print_sep WHERE 1=2";
			$rs                     = $base->dbquery($sql);
			$rs                     = $base->dbquery($base->db->getInsertSql($rs,$array));
			$hasil_counter  = $hasil_counter + 1;
    }else{ */
			$tpl            = $base->_get_tpl('bpjs/print_bpjs.html');
        
			$hasil_counter+=1;
    // }
		
		if($verifikasi_bpjs != '') {
			loadclass('modules.person.patient');
			$app = new patient($base,'_dummy');
			$app-> _add_for_bpjs($base,$pid,$regpid,$ifirmx);
		}
    
		// $base->db->debug = true;
		$sql = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
								(CASE WHEN c.sex='m' THEN  'Laki-laki' ELSE 'Perempuan' END) AS sex,b.*,
								(CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
								(CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
								(CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
								to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,
								a.current_bed_nr,a.is_inpatient,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd,e.kode
						FROM regpatient a 
								LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
								LEFT JOIN person c ON (a.pid=c.pid)
								LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
								--LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
								LEFT JOIN icd10 e ON (lower(e.nama)=lower(b.diagnosa_awal) OR (e.kode=b.diagnosa_awal))
						WHERE a.regpid='".$regpid."'"; 
    $rs = $base->dbQuery($sql);

		// if($this->S['userdata']->pid==1) echo "<pre>$sql</pre>";

		if($rs->fields['kode'] != '' && $rs->fields['nama_icd'] != '') {
			$diagnosa = $rs->fields['kode'].'-'.$rs->fields['nama_icd'];
		} else {
			$diagnosa = $rs->fields['diagnosa_awal'];
		}
		
		$response_bpjs = $rs->fields['response_bpjs'];
		if($response_bpjs != '') {
			$response_data = json_decode($response_bpjs,true);
			$response_data = $response_data['sep_vclaim_1.1'];
			// echo("<br><br><br><br><br><br>");
			// $this->myprint_r($response_data);
			$poly = ($response_data['poli'] !='') ? $response_data['poli'] : $base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr']);
		} else {
			$poly = $base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr']);
		}

		$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));
    $tpl->assign(array(
			'VRS'	          => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VNOSEP'	      => $rs->fields['sep'],
			'KET_PRB'	      => ($rs->fields['prolanis_prb'] != '' && strtoupper($rs->fields['prolanis_prb']) != 'NULL' ) ? "* PASIEN POTENSI PRB<br>" : "",
			'KET_KATARAK'	  => ($rs->fields['katarak'] == '1' ) ? "* PASIEN OPERASI KATARAK<br>" : "",
			'KET_SEP_MANUAL'=> ($rs->fields['sep'] == $sep_manual ) ? "* SEP MANUAL" : "",
			'DISP_CR_SEP'		=> ($rs->fields['sep'] == $sep_manual ) ? "" : "display:none;",
			'DISP_SYNC_SEP'	=> ($rs->fields['sep'] == $sep_manual ) ? "display:none;" : "",
			'VTGLSEP'	      => str_replace("/ 00:00:00","",$rs->fields['tgl_sep']),
			'VNOKARTU'	    => $rs->fields['no_kartu'],
			'VNOREG'	      => $rs->fields['no_reg'],
			'VNOTELP'	      => $rs->fields['no_telp'],
			'NMPESERTA'	    => $rs->fields['nama_peserta'],
			'VLAHIR'	      => $rs->fields['tgl_lahir_bpjs'],
			'VPENJAMIN'	    => $penjamin,
			'VKELAMIN'	    => $rs->fields['sex'],
			'VPESERTA'	    => $rs->fields['jenis_peserta'],
			'VJNSRAWAT'	    => $rs->fields['jenis_rawat'],
			'VKRAWAT'	      => ($rs->fields['jenis_pelayanan']=='t') ? $rs->fields['nama_kelas_jaminan'] : '-',
			'VDIAG'	        => $diagnosa,
			'VASAL'	        => ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'],   
			'VCATATAN'	    => $rs->fields['catatan'],
			'IS_MANUAL'	    => $rs->fields['is_manual'],
			// 'VTUJUAN'	      => ($rs->fields['is_inpatient']=='f')?'Sub/Spesialis':'Ruangan Tujuan',
			'VTUJUAN'	      => 'Sub/Spesialis',
			'VPOLY'	        => ($rs->fields['is_inpatient']=='f')?$poly : '-',
			'VNOPID'	      => $this->get_medical_record_id($rs->fields['pid']),
			'VOLDRM'	      => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
			'UMUR'	        => $umur,
			'VREGPID'	      => $regpid,
			'VPID'	      	=> $pid,
			'COUNTER_PRINT'	=> $hasil_counter,
			'VNOW'	        => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
			'VLOGIN'	      => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$this->S['userdata']->pid."'"),
			'SID'	          => MYSID,
     ));
     $this->tpl = $tpl;
  }/*}}}*/   

  // add by isal - 10 oktober 2018
	// hapus rujukan
	function sub_hapus_rujukan($base)
	{
		// if($this->S['userdata']->pid==1)$base->db->debug=true;
		$rujid 			 = $this->get_var('rujid');
		$no_rujukan  = $this->get_var('no_rujukan');
		$timestmp    = time();
		$uid         = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");

		$str         = $uid."&".$timestmp;
		$uri         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$completeurl = $uri.'Rujukan/delete';
		$insert_rujukan_backup = $base->dbQuery("insert into rujukan_backup 
																						 select rujid,bpjsid,no_rujukan,tgl_rujukan,ppk_dirujuk,ppk_dirujuk_nama,jenis_pelayanan,
																									catatan,diagnosa,diagnosa_nama,tipe_rujukan,poli_rujukan,poli_rujukan_nama,user_send,
																									create_id,create_time,modify_id,modify_time,(select nextval('rujukan_backup_rujbid_seq')) as rujbid,
																									".$this->S['userdata']->pid." as delete_id,'now()' as delete_time 
																						 from rujukan where rujid='".$rujid."'");
		$delete_rujukan = $base->dbQuery("delete from rujukan where rujid='".$rujid."' and no_rujukan='".$no_rujukan."'");

		$data = array (
			'request' =>  array(
					't_rujukan'  => array(
							'noRujukan'        => $no_rujukan,
							'user'         => $base->dbGetOne('select name_real from person where pid='.$this->S['userdata']->pid),
					)
			)
		);

    // $this->myprint_r($completeurl);
    // $this->myprint_r("Content-Type:Application/x-www-form-urlencoded");
    // $this->myprint_r("X-cons-id:".$uid);
    // $this->myprint_r("X-timestamp:".$timestmp);
    // $this->myprint_r("X-signature:".$this->HashBPJS($base));
    // $this->myprint_r($data);

		$data = json_encode($data);

		$response     = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
		$rujukandata	= json_decode($response, true);
		$codestatus	  = $rujukandata['metaData']['code'];
		$message	    = $rujukandata['metaData']['message'];
		$datarujuk	  = $rujukandata['response'];

		// return $response;
	  // echo '<pre>';
    // print_r($response);
    // print_r($response2);
    // echo '</pre>';

		if($code_status ==200){
			if($ok){
				die("<script language='javascript'>alert('[".$codestatus."] ".$message." '); window.opener.location.reload();window.close();</script>");
			}
		}else{
			die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." ');window.opener.location.reload();
						window.close();</script>");
		}

		return $response;
	}
	// end add by isal - 10 oktober 2018
	
	function sub_laporan_sep($base) /*{{{*/
	{
		$dp = new dateparse;
		
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		
		if($is_print=='t'){
			$tpl = $base->_get_tpl("bpjs/laporan_sep_print.html");
			if($is_excel=='t'){
				$tpl->defineDynamicBlock('print');
				$tpl->assign('print','');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_sep.xls');
			}
		} else {
			$tpl = $base->_get_tpl("bpjs/laporan_sep.html");
		}
		$tpl->defineDynamicBlock('row');
		
		$tgl1       = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2       = $this->get_var('tgl2',date('d-m-Y'));
		$no_sep     = trim($this->get_var('no_sep'));
		$no_reg     = trim($this->get_var('no_reg'));
		$pid        = trim($this->get_var('pid'));
		$pasien     = $this->get_var('pasien');
		$status_sep = $this->get_var('status_sep');
		$tipe_sep   = $this->get_var('tipe_sep');
		
		$pidX       = str_replace('-','',$pid);
		$tgl1X      = $dp->iddate2isodate($tgl1);
		$tgl2X      = $dp->iddate2isodate($tgl2);
		
		$addSql = "";
		
		if ($tgl1 !='' AND $tgl2 != '') {
			$addSql .= " AND (date(b.tgl_sep) BETWEEN date('$tgl1X') AND date('$tgl2X'))";
		} else if ($tgl1 !='' OR $tgl2 != '') {
			$tglX = ($tgl1 == '') ? $tgl2X : $tgl1X;
			$addSql .= " AND date(a.tgl_sep) = date('$tglX')";
		}
		
		$addSql .= ($no_sep != '' ) ? " AND LOWER(a.sep) = LOWER('$no_sep')" : "";
		$addSql .= ($no_reg != '' ) ? " AND b.no_reg='$no_reg' " : "";
		$addSql .= ($pidX != '' ) ? " AND a.pid=$pidX " : "";
		$addSql .= ($status_sep != '' ) ? " AND a.keterangan = '$status_sep' " : "";
		$addSql .= ($pasien != '' ) ? " AND a.nama_peserta ILIKE '%$pasien%' " : "";
		$addSql .= ($tipe_sep != '' ) ? " AND b.is_inpatient = '$tipe_sep' " : "";
		
		$sql = "SELECT a.pid, a.nama_peserta, a.no_kartu, date(b.tgl_sep) tgl_sep,
							b.no_reg, a.keterangan, a.sep, b.is_inpatient, a.is_manual,
							get_name(COALESCE(a.create_id,b.create_id)) as user_input,b.regpid
						FROM verifikasi_bpjs a
							INNER JOIN regpatient b ON (a.regpid=b.regpid)
							LEFT JOIN person c ON (c.pid = b.pid)
						WHERE 1=1 $addSql
						ORDER BY b.tgl_sep DESC, a.nama_peserta ASC";
		
		// $this->myprint_r($sql);
							
		if($is_print=='t'){
			$rs = $base->dbQuery($sql);
			
			$no = 1;
		} else {
			$p = new TeraNavbar($base);
			// $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$max_row = 25;
			$max_page = 20;
			$rs = $rss = $p->Execute($sql,$max_row,$max_page);
		
			$l = "";
			$links = $p->getlinks("all", "on");
			$tot_page = 0;
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
				$tot_page++;
			}
	
			$tpl->assign('PREVNEXT',$l);
			
			$no = $max_row * $this->get_var('row') + 1;
		}
		
		$ppk_pelayanan  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ppk_pelayanan_bpjs'");
		$sep_manual			= str_pad($ppk_pelayanan,19,'X',STR_PAD_RIGHT);
		if ($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='10' align='center'>data tidak ada.</td></tr>");
		} else {
			while(!$rs->EOF) {
				if($rs->fields['is_manual'] == 't') {
					$vstatus_sep = ($rs->fields['sep'] != $sep_manual) ? 'SEP Manual (Update SEP)' : 'SEP Manual';
				} else {
					$vstatus_sep = ($rs->fields['keterangan'] == 'sep susulan') ? 'SEP Susulan' : 'Generate From TeraMedik';
				}
				
				$fungsi = '';
				//print sep
				$fungsi .= "<img src='images/icons/modules/medrec.png' title='Print SEP' alt='Print SEP' onClick=\"popFullScreen2('cetak.php?mod=verifikasi_bpjs&cmd=print_bpjs&regpid={$rs->fields['regpid']}&print=no');\" style='cursor:pointer; height:20px; width:20px;' >";
				
				$tpl->assignDynamic('row',array(
					'VNO'				  => $no++,
					'VRM'				  => $this->get_medical_record_id($rs->fields['pid']),
					'VPASIEN'		  => $rs->fields['nama_peserta'],
					'VNO_KARTU'	  => $rs->fields['no_kartu'],
					'VNOREG'		  => $rs->fields['no_reg'],
					'VTGL_SEP'	  => ($is_excel=='t') ? $rs->fields['tgl_sep'] : $dp->iddate2isodate($rs->fields['tgl_sep']),
					'VSTATUS_SEP'	=> $vstatus_sep,
					'VTIPE_SEP'	  => ($rs->fields['is_inpatient']=='t') ? 'Rawat Inap' : 'Rawat Jalan',
					'VNO_SEP'		  => $rs->fields['sep'],
					'VUSER'			  => $rs->fields['user_input'],
					'VFUNGSI'			=> $fungsi,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$sql_tipe = "select * from (
											SELECT 'Rawat Jalan' as txt, 'f' ket UNION
											SELECT 'Rawat Inap' as txt, 't' ket
									 ) a ";
		$rs_tipe = $base->dbQuery($sql_tipe);
		$cb_tipe = $rs_tipe->getMenu2("tipe_sep",$tipe_sep,true,false,0," id='tipe_sep' ");
		
		$sql_status = "select * from (
											SELECT 'Generate From TeraMedik' as txt, 'verifikasi' ket UNION
											SELECT 'SEP Manual' as txt, 'sep manual' ket UNION
											SELECT 'SEP Susulan' as txt, 'sep susulan' ket
									 ) a ";
		$rs_status = $base->dbQuery($sql_status);
		$cb_status = $rs_status->getMenu2("status_sep",$status_sep,true,false,0," id='status_sep' ");
		
		$tpl->assign(array(
			'TITLE'			=> 'Laporan SEP (From Teramedik)',
			
			'TGL1'			=> $tgl1,
			'TGL2'			=> $tgl2,
			'NO_SEP'		=> $no_sep,
			'NO_REG'		=> $no_reg,
			'PID'				=> $pid,
			'PASIEN'		=> $pasien,
			'CB_STATUS'	=> $cb_status,
			'CB_TIPE'		=> $cb_tipe,
			
			'URL_XLS'		=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
}
