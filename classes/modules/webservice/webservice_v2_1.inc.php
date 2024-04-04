<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
class webservice extends Modules
{

  var $mpi_server = "http://api.asterix.co.id/SepRest";

    function webservice(&$base,$submenu="")/*{{{*/
    {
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
    }/*}}}*/


  function sub_controller($base)/*{{{*/
  {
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



    function sub_main($base){
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','BPJS Kesehatan');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
   }


  function sub_bpjs_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
              $base->getLang('Pencarian Peserta')      => array('icd_pasien.png','?mod=verifikasi_bpjs_new&cmd=cari_kepesertaan&' . MYSID),
              $base->getLang('SEP')    => array('ekspedisi_rm.png', array( 
                  //$base->getLang('Ekspedisi Masuk')     => '?mod=expedisi&cmd=patient_list_file_inside&' . MYSID,
                  $base->getLang('Detail SEP Peserta') => '?mod=verifikasi_bpjs_new&cmd=cari_detail_sep&' . MYSID,
                  $base->getLang('Monitoring Verifikasi Claim') => '?mod=verifikasi_bpjs_new&cmd=monitoring_verifikasi_claim&' . MYSID,
                  $base->getLang('Data Kunjungan Peserta') => '?mod=verifikasi_bpjs_new&cmd=kunjungan_peserta&' . MYSID,
                  $base->getLang('Data Riwayat Pelayanan Peserta') => '?mod=verifikasi_bpjs_new&cmd=riwayat_pelayanan&' . MYSID,
                  $base->getLang('Integrasi SEP dengan Inacbg 4.1') => '?mod=verifikasi_bpjs_new&cmd=integrasi_inacbg&' . MYSID,
              )),

							/*
              $base->getLang('Bridging Aplicares')    => array('management_kamar.png', array( 
                  $base->getLang('Mapping Class') => '?mod=verifikasi_bpjs_new&cmd=mapping_class&' . MYSID,
                  $base->getLang('Mapping Room') => '?mod=verifikasi_bpjs_new&cmd=mapping_room&' . MYSID,
                  $base->getLang('Insert Class (Room)') => '?mod=verifikasi_bpjs_new&cmd=insert_class&' . MYSID,
                  $base->getLang('Update Class (Room)') => '?mod=verifikasi_bpjs_new&cmd=update_class&' . MYSID,
                  $base->getLang('Metode Agent') => '?mod=verifikasi_bpjs_new&cmd=metode_agent&' . MYSID,
              )),
							*/

              $base->getLang('Bridging E-Klaim')    => array('akses_aplikasi.png', array( 
                  $base->getLang('Payment Plan Name Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_setup_payor&' . MYSID,
                  $base->getLang('Coder Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_coder_setup&' . MYSID,
                  $base->getLang('Jenis Tarif Setup') => '?mod=verifikasi_bpjs_new&cmd=eclaim_jenis_tarif&' . MYSID,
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
  }/*}}}*/
  

// start new bpjs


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
          $cari           = $this->get_var('cari');
          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $completeurl    = "$uri"."SEP/".$cari;
          $response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }


        $detail_sep     = json_decode($response, true);
        $codestatus     = $detail_sep['metadata']['code'];
        $message        = $detail_sep['metadata']['message'];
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
    //    $base->db->debug =true;
        $cari       = trim($this->get_var('cari'));

        $new        = $this->get_var('new');        
        if($cari==''){
          die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back(-1);</script>");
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
       
      $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);

        if(!$response){
            die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
        }



        $data_peserta  = json_decode($response, true);

        $codestatus     = $data_peserta['metadata']['code'];
        $message        = $data_peserta['metadata']['message'];
        if ($codestatus!=200){
                $message    = strtoupper($message);
                die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.location.replace('?mod=verifikasi_bpjs_new&cmd=cari_kepesertaan')</script>");
        }


        $noKartu        = $data_peserta['response']['peserta']['noKartu'];
        $namaPeserta    = $data_peserta['response']['peserta']['nama'];
        $nmJenisPeserta = $data_peserta['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
        $nmKelas        = $data_peserta['response']['peserta']['kelasTanggungan']['nmKelas'];
        $kdKelas        = $data_peserta['response']['peserta']['kelasTanggungan']['kdKelas'];
        $nik            = $data_peserta['response']['peserta']['nik'];
        $sex            = $data_peserta['response']['peserta']['sex'];
        $tglcetak       = $data_peserta['response']['peserta']['tglCetakKartu'];
        $tglLahir       = date('d-m-Y',strtotime(str_replace('00:00:00','',$data_peserta['response']['peserta']['tglLahir'])));
        $kdProvider     = $data_peserta['response']['peserta']['provUmum']['kdProvider'];
        $nmProvider     = $data_peserta['response']['peserta']['provUmum']['nmProvider'];
        $umur_sekarang     = $data_peserta['response']['peserta']['umur']['umurSekarang'];
        $statuspeserta     = $data_peserta['response']['peserta']['statusPeserta']['keterangan'];
        $tglTAT            = $data_peserta['response']['peserta']['tglTAT'];
        $tglTMT            = $data_peserta['response']['peserta']['tglTMT'];
        $dinsos            = $data_peserta['response']['peserta']['dinsos'];
        $iuran             = $data_peserta['response']['peserta']['informasi']['iuran'];
        $noSKTM            = $data_peserta['response']['peserta']['informasi']['noSKTM'];
        $prolanisPRB       = $data_peserta['response']['peserta']['informasi']['prolanisPRB'];
        $pisa              = $data_peserta['response']['peserta']['pisa'];

if($method=='rujukan/rujukan'){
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
        $tglrujuk          = str_replace('00:00:00','',$mylist['rujukLanjut']['tglKunjungan']);
        $nokunjungan       = $data_peserta['response']['item']['noKunjungan'];
        $diagnosa          = $data_peserta['response']['item']['diagnosa']['kdDiag'];
        $kodepoli          = $data_peserta['response']['item']['poliRujukan']['kdPoli'];
        $tglrujuk          = $data_peserta['response']['item']['tglKunjungan'];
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

    
            if($uri=='http://api.asterix.co.id/'){
                $uri = "api.asterix.co.id";
            }
            $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));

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
                                    'user'            => '"'.$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid).'"',
                                    'noMr'            => '"'.$this->get_medical_record_id($this->get_var('pid').'"')
                                           )
                                )
                  );
                  $data	 = json_encode($data);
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
                                  'user'            => $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
                                  'noMr'            => $this->get_medical_record_id($this->get_var('pid'))
                                         )
                              )
                  );
                  $data	 = json_encode($data);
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
              $uri     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                if($uri=='http://api.asterix.co.id/'){
                    $uri = "api.asterix.co.id";
                }
                $host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));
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
        $response = curl_exec($session);
        return $response;
    
      }

    
    function sub_data_bpjs($base) {
			// $base->db->debug =true;
			$cari       = trim($this->get_var('cari'));
			$pid        = $this->get_var('pid');        
			$regpid        = $this->get_var('regpid');        
			$new        = $this->get_var('new');        
			if($cari==''){
				die("<script language='javascript'>alert('ERROR!!! Pencarian Tidak Boleh Kosong');window.history.back();</script>");
			}
			
			if($new=='t'){
				$tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_baru.html");
			}else{
				$tpl        = $base->_get_tpl("bpjs/cari_pasien_bpjs_new.html");
				$sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
				$rs_pasien  = $base->dbQuery($sqlpasien);
			}
      $tpl->defineDynamicBlock('last_row');
    
      $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
      $timestmp   = time();
      $str        = $uid."&".$timestmp;
      $method     = $this->get_var('method');
      $cari       = $this->get_var('cari');
      $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
      $completeurl = "$uri".$method."/".$cari;
       
			// Untuk debug pake ARC 
			// $this->myprint_r($completeurl);
			// $this->myprint_r("X-cons-id:$uid");
			// $this->myprint_r("X-timestamp:$timestmp");
			// $this->myprint_r("X-signature:".$this->HashBPJS($base));
			// die();
			
			// var_dump($this->HashBPJS($base));
      $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
			if(!$response){
				die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
			}

			$data_peserta  = json_decode($response, true);
			$codestatus     = $data_peserta['metadata']['code'];
			$message        = $data_peserta['metadata']['message'];

			/*
			echo '<pre>';
			print_r($data_peserta);
			echo '</pre>';
			*/

			if ($codestatus!=200){
				$message    = strtoupper($message);
				die("<script language='javascript'>alert(' BPJS Response Error :   \\n [".$codestatus."] ".$message." '); window.location.replace('?mod=verifikasi_bpjs&cmd=cari_pasien&pid=".$this->get_var('pid')."&tipe=".$this->get_var('tipe')."')</script>");
			}
			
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
			UNSET($_SESSION['verifikasi_bpjs_sess'][$pid]);
			$data[$pid]                      = $response;
			$_SESSION['verifikasi_bpjs_sess'] = $data;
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
			
			$didranap	    =  $kodepoli;
			if($this->get_var('tipe')=='1'){
				$didranap           = 'RAWAT INAP';
			}
    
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
				if ($kodepoli==$polyData['list'][$x]['kdPoli']){
					$select ='selected="selected"';
				}else{
					$select = '';
				}

				$dataP .="<option value='".$polyData['list'][$x]['kdPoli']."' {$select}>".$polyData['list'][$x]['nmPoli']."</option>";
      } 
      $dataP.= '</select>';

			if($this->get_var('tipe')==1){
				$dranap             = '';
				$drajal             = 'disabled="disabled"';
			}else if ($this->get_var('tipe')==10){
				if ($regpid != '') {
					$is_ranap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
					$dranap             = ($is_ranap=='t') ? "selected='selected'" : '';
					$drajal             = ($is_ranap=='f') ? "selected='selected'" : '';
				} else {
					$dranap             = '';
					$drajal             = '';
				}
			}else{
				$dranap             = 'disabled="disabled"';
				$drajal             = '';
			}

			$res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
			$cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'), true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
			$tpl->Assign(array(
				'VPERUJUK' =>$cbo_firm 
			));
    
			if($uri=='http://api.asterix.co.id/'){
				$uri = "api.asterix.co.id";
			}
			
			$host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));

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
				'VPOLY'             => $dataP,
				'VPENJAMIN'         => $cbo_firm,
				'VDISMAN'           => $vdisman,
				'TIPE'              => $this->get_var('tipe'),
				'DRANAP'            => $dranap,
				'DRAJAL'            => $drajal,
				'NORUJUK'           => $nokunjungan,
				'TGLRUJUK'          => $tglrujuk,
				'VDIAG'             => $diagnosa,
				'VDIAG2' 		  => $diagnosa_nm,
				'CATATAN'           => $catatan,
				'VREADRUJ'          => $readonlyruj,
				'IFIMBPJS'  => $base->dbGetOne("select data FROM configs_rs WHERE confname='ifirm_bpjs'"),
				'SID'           => MYSID,
				'VTGLSEP'           =>date('Y-m-d'),
				'VDIS'                => '',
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

					} else {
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
			$regpid        = $this->get_var('regpid');        
			$sqlpasien  = "SELECT name_real,nat_id_nr FROM person WHERE pid='".$pid."'";
			$rs_pasien  = $base->dbQuery($sqlpasien);
			$did        = $this->get_var('did');//add cv 

			UNSET($_SESSION['session_bpjs']);
			UNSET($_SESSION['bpjs_sep_sess']);
			UNSET($_SESSION['verifikasi_bpjs_sess']);             
        
			$res_firm = $base->dbQuery("SELECT nama_ppk, kode_ppk FROM ppk_perujuk where kdkc='102' ORDER BY nama_ppk asc ");
			$cbo_firm = $res_firm->getMenu2('perujuk_rs', $this->get_var('ifirm_id'), true, false, 0, 'class="textbox" onChange="'.$on_ch.'" id="combobox"');
        
			$tpl->Assign(array(
				'VPERUJUK' =>$cbo_firm 
			));
			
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
			$uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
			if($uri=='http://api.asterix.co.id/'){
				$uri = "api.asterix.co.id";
			}
			$host    = str_replace("/SepLokalRest/",'',(str_replace("http://",'',$uri)));
			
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
				'REGPID'            => $this->get_var('regpid'),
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
				if($this->get_var('nmkelas') == '1'){						
					$kelasnya   = 1;
				}else if($this->get_var('nmkelas') == '2'){
					$kelasnya   = 2;
				}else{
					$kelasnya   = 3;
				}
			
				$data = array (
									'request'=> array(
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
																							'user'            => '"'.$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid).'"',
																							'noMr'            => '"'.$this->get_medical_record_id($this->get_var('pid').'"')
																						)
															)
								);
			}else{
				$kelasnya    = 3;
				$data = array (
									'request'  => array(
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
																								'user'            => $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
																								'noMr'            => $this->get_medical_record_id($this->get_var('pid'))
																							)
																)
								);
			}

			$data = json_encode($data);
			
			// $this->myprint_r($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'"));
			// $this->myprint_r("Content-Type:Application/x-www-form-urlencoded");
			// $this->myprint_r("X-cons-id:$uid");
			// $this->myprint_r("X-timestamp:$timestmp");
			// $this->myprint_r("X-signature:".$this->HashBPJS($base));
			// $this->myprint_r($data);

			// die();
			$url            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_sep'");
			$data           = str_replace('\n','',$data);
			$data           = str_replace('\"','',$data);
			$response       = $this->_xrequestSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
			$data_peserta   = json_decode($response, true);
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
				
				//print_r($response); 

			}
			$data = json_encode($data2);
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
                            <user>".$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid)."</user>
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
        $_SESSION['bpjs_sep_sess']                         = $data;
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


      function sub_bpjs_diagnosa_search($base){
          $tpl        = $base->_get_tpl("bpjs/bpjs_diagnosa_search.html");
          $cari       = $this->get_var('cari');
          $data       = '';

          if ($cari !=''){
                $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $timestmp   = time();
                $str        = $uid."&".$timestmp;
                $method     = $this->get_var('method');
                $cari       = $this->get_var('cari');
                $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $completeurl = "$uri"."diagnosa/ref/diagnosa/".$cari;
                 
                $response = $this->_send_request_diagnosa($completeurl, $this->HashBPJS($base), $uid, $timestmp);

            $decode = json_decode($response, true);
            $icd_data  =  $decode['response'];
            $count        = $icd_data['count'];
            $limit        = $icd_data['limit'];
            $list         = $icd_data['list'];
            $jumlah_row   = count($list);


            for ($x = 0; $x < $jumlah_row; $x++) {
                $pilih    = '<input type="button" name="button" value="Pilih" onclick= "pilih(\''.$icd_data['list'][$x]['kodeDiagnosa'].'\',\''.str_replace("'","",$icd_data['list'][$x]['namaDiagnosa']).'\')"; />';
                $data     .="<tr>
                              <td>".$icd_data['list'][$x]['kodeDiagnosa']."</td>
                              <td>".$icd_data['list'][$x]['namaDiagnosa']."</td>
                              <td>".$pilih."</td>
                             </tr>";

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
        


      function sub_faskes_bpjs($base){
          $tpl        = $base->_get_tpl("bpjs/faskes_bpjs.html");
          $cari       = $this->get_var('cari');
          $data       = '';

          if ($cari !=''){
                $uid        = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
                $timestmp   = time();
                $str        = $uid."&".$timestmp;
                $method     = $this->get_var('method');
                $cari       = $this->get_var('cari');
                $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $completeurl = "$uri"."/provider/ref/provider/query?nama=".$cari."&start=1&limit=1000";
                 
                $response = $this->_send_request_faskes($completeurl, $this->HashBPJS($base), $uid, $timestmp);


            $decode = json_decode($response, true);
            $faskes_data  =  $decode['response'];
            $count        = $faskes_data['count'];
            $limit        = $faskes_data['limit'];
            $list         = $faskes_data['list'];
            $jumlah_row   = count($list);
            for ($x = 0; $x < $jumlah_row; $x++) {
                $pilih    = '<input type="button" name="button" value="Pilih" onclick= "pilih(\''.$faskes_data['list'][$x]['kdProvider'].'\',\''.$faskes_data['list'][$x]['nmProvider'].'\')"; />';
                $data     .="<tr>
                              <td>".$faskes_data['list'][$x]['kdCabang']."</td>
                              <td>".$faskes_data['list'][$x]['kdProvider']."</td>
                              <td>".$faskes_data['list'][$x]['nmCabang']."</td>
                              <td>".$faskes_data['list'][$x]['nmProvider']."</td>
                              <td>".$pilih."</td>
                             </tr>";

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
        $response = curl_exec($session);
        return $response;
    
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
        $response = curl_exec($session);
        return $response;
    
      }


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
                          'tglPlg'       => date('Y-m-d h:i:s'),
                          'ppkPelayanan' =>$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                         )
                  )
                );

    $data = json_encode($data);
     $response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
//               $response2    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        //  $sml         = new SimpleXMLElement($response);
        
        
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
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

	function sub_hapus_sep($base,$sep){          
		$timestmp   = time();
		$uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
	
		$str        = $uid."&".$timestmp;
		$uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
		$completeurl = $uri.'SEP/Delete';
		$delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."'");
		$update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$_SESSION['userdata']->pid." where sep='".$sep."'");

		$data = array (
							'request' => 	array(
									't_sep'  => array(
											'noSep'        => $sep,
											'ppkPelayanan' =>$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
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

		
		$decode = json_decode($response, true);
		$xresponse  =  $decode['response'];
		return $xresponse;
        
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
			$update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$_SESSION['userdata']->pid." where sep='".$sep."'");

			$data = "<request>
                    <data>
                        <t_sep>
                            <noSep>".$sep."</noSep>
                            <ppkPelayanan>".$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'")."</ppkPelayanan>
                        </t_sep>
                    </data>
                </request>"; 
    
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
        $timestmp   = time();
        $uid        = $base->dbGetOne("select data from configs_rs where confname='user_bpjs'");
    
        $str        = $uid."&".$timestmp;
        $uri        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
        $completeurl = $uri."Sep/updtglplg";    
        $data = array (
              'request'     => array(
                  't_sep'  => array(
                          'noSep'        => $sep,
                          'tglPlg'       => $tglplg." 00:00:00",
                          'ppkPelayanan' =>$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                         )
                  )
                );

    $data = json_encode($data);

        $response    = $this->_send_update_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['metadata']['message'];
        die ("<script type='text/javascript'>alert('{$xresponse}');window.close();</script>");
        //      die('dikdik '.$completeurl);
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
			$completeurl = $uri.'SEP/DELETE';

     $delete_sep_backup = $base->dbQuery("delete from verifikasi_bpjs where sep='".$sep."'");
     $update_sep_backup = $base->dbQuery("update verifikasi_bpjs_backup set cancel_id=".$_SESSION['userdata']->pid." where sep='".$sep."'");

        $data = array (
              'request'     => array(
                  't_sep'  => array(
                          'noSep'        => $sep,
                          'ppkPelayanan' =>$base->dbGetOne("select data from configs_rs where confname='ppk_pelayanan_bpjs'"),
                         )
                  )
                );
        $data = json_encode($data);

        $response    = $this->_send_hapus_sep($completeurl, $this->HashBPJS($base), $uid, $timestmp, $data);
        $decode = json_decode($response, true);
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['response'];
        $xresponse  =  $decode['metadata']['message'];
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
		$response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
       
		$decode     = json_decode($response, true);
		$sep        = $decode['response']['noSep'];
		$codestatus = $decode['metadata']['code'];
		$message    = $decode['metadata']['message'];

		/* 
		echo "<pre>";
		print_r($decode);
		echo "</pre>"; 
		 */
		
		if ($codestatus != 200)
			$result = $codestatus.'|'.$message;
		else {		
			$mylist['poli_tujuan']      =  $decode['response']['poliTujuan']['kdPoli'];
			$mylist['tgl_sep']          = date('d-m-Y', strtotime($decode['response']['tglSep']));
			$mylist['nama_peserta']     = $decode['response']['peserta']['nama'];
			$mylist['nopeg']            = $decode['response']['peserta']['noKartu'];
			$mylist['nik']              = $decode['response']['peserta']['nik'];
			$mylist['jenis_pelayanan']  = ($decode['response']['jnsPelayanan']=='INAP')?'t':'f';
			$mylist['no_rujukan']         = $decode['response']['noRujukan'];
			$mylist['tlahir']             = $decode['response']['peserta']['tglLahir'];
			$mylist['nmjnspeserta']       = $decode['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
			$mylist['kdkelasTanggungan']  = $decode['response']['peserta']['kelasTanggungan']['kdKelas'];
			$mylist['nmkelasTanggungan']  = $decode['response']['peserta']['kelasTanggungan']['nmKelas'];
			$mylist['kdProvider']         = $decode['response']['provRujukan']['kdProvider'];
			$mylist['nmProvider']         = $decode['response']['provRujukan']['nmProvider'];
			$mylist['tgl_rujukan']        = $decode['response']['tglRujukan'];
			$mylist['diagnosa']           = $decode['response']['diagAwal']['kdDiag'];
			$mylist['nmDiag']             = $decode['response']['diagAwal']['nmDiag'];
			$mylist['catatan']            = $decode['response']['catatan'];							

			$result = implode("|", $mylist);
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
        $completeurl = "$uri/peserta/".$no_kartu;
        $response = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
        
        $sml = new SimpleXMLElement($response);
        $mylist     =   $this->_xml_to_array($response);
        
        $sep         = $sml->response;
        $codestatus  = $sml->metadata->code;
        $message  = $sml->metadata->message;
        
        if($codestatus==404){
          $result = '404|'.$message;
        } else {      
          $mylist2[0] = $mylist['peserta']['jenisPeserta']['nmJenisPeserta'];
          $mylist2[1] = $mylist['peserta']['kelasTanggungan']['nmKelas'];
          $mylist2[2] = $mylist['peserta']['kelasTanggungan']['kdKelas'];
          $mylist2[3] = $mylist['peserta']['nik'];
          $mylist2[4] = $mylist['peserta']['provUmum']['kdProvider'];
          $mylist2[5] = $mylist['peserta']['provUmum']['nmProvider'];
          $mylist2[6] = date('Y-m-d');
          $result = implode("|",$mylist2);
        }
        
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
          $tpl            = $base->_get_tpl('bpjs/print_bpjs.html');
          $pid            = $this->get_var('pid');
          $regpid         = $this->get_var('regpid');
          $uid            = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $timestmp       = time();
          $str            = $uid."&".$timestmp;
            $method         = $this->get_var('method');
            $cari           = $this->get_var('cari');
          $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
            $sep            = $this->get_var('sep');
          $completeurl    = "$uri"."SEP/".$sep;
          $response       = $this->_send_request($completeurl, $this->HashBPJS($base), $uid, $timestmp);
           
                if(!$response){
                    die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
                }


        $detail_sep  = json_decode($response, true);
        $codestatus     = $detail_sep['metadata']['code'];
        $message        = $detail_sep['metadata']['message'];

                //$base->db->debug = true;      
                $base->db->beginTrans();

                $catatan                        = $detail_sep['response']['catatan'];
                $kdDiag                         = $detail_sep['response']['diagAwal']['kdDiag'];
                $nmDiag                         = $detail_sep['response']['diagAwal']['nmDiag'];
                $dirujukRs                      = $detail_sep['response']['dirujukRs'];
                $jnsPelayanan                   = $detail_sep['response']['jnsPelayanan'];
                $kdKelas                        = $detail_sep['response']['klsRawat']['kdKelas'];
                $nmKelas                        = $detail_sep['response']['klsRawat']['nmKelas'];
                $noRujukan                      = $detail_sep['response']['klsRawat']['nmKelas'];
                $kdJenisPeserta                 = $detail_sep['response']['peserta']['jenisPeserta']['kdJenisPeserta'];
                $nmJenisPeserta                 = $detail_sep['response']['peserta']['jenisPeserta']['nmJenisPeserta'];
                $kdkelasTanggungan              = $detail_sep['response']['peserta']['kelasTanggungan']['kdKelas'];
                $nmkelasTanggungan              = $detail_sep['response']['peserta']['kelasTanggungan']['nmKelas'];
                $nama                           = $detail_sep['response']['peserta']['nama'];
                $nik                            = $detail_sep['response']['peserta']['nik'];
                $noKartu                        = $detail_sep['response']['peserta']['noKartu'];
                $pisa                           = $detail_sep['response']['peserta']['pisa'];
                $kdProvider                     = $detail_sep['response']['peserta']['kdProvider'];
                $nmProvider                     = $detail_sep['response']['peserta']['nmProvider'];
                $sex                            = $detail_sep['response']['peserta']['sex'];
                $tglCetakKartu                  = $detail_sep['response']['peserta']['tglCetakKartu'];
                $tglLahir                       = $detail_sep['response']['peserta']['tglLahir'];
                $kdPoli                         = $detail_sep['response']['poliTujuan']['kdPoli'];
                $nmPoli                         = $detail_sep['response']['poliTujuan']['nmPoli'];
                $provPelayanankdProvider        = $detail_sep['response']['provPelayanan']['kdProvider'];
                $provPelayanannmProvider        = $detail_sep['response']['provPelayanan']['nmProvider'];
                $provRujukankdProvider          = $detail_sep['response']['provRujukan']['kdProvider'];
                $provRujukannmProvider          = $detail_sep['response']['provRujukan']['nmProvider'];
                $statSepkdStatSep               = $detail_sep['response']['statSep']['kdStatSep'];
                $statSepnmStatSep               = $detail_sep['response']['statSep']['nmStatSep'];
                $tglPulang                      = $detail_sep['response']['tglPulang'];
                $tglRujukan                     = $detail_sep['response']['tglRujukan'];
                $tglSep                         = $detail_sep['response']['tglSep'];
        $sql  = "SELECT 
                        nama_peserta,jenis_peserta,no_kartu,nama_kelas_jaminan,nik,kdprovider,nmprovider,
                        tgl_lahir,tgl_rujukan,jenis_pelayanan,diagnosa_awal,catatan,
                        poli_tujuan,modify_id, modify_time
                        FROM verifikasi_bpjs WHERE regpid='".$regpid."' AND sep='".$sep."'";
        $rs = $base->dbquery($sql);
        $jenspesertadb      = $base->dbGetOne("select jenis_peserta from verifikasi_bpjs where regpid='".$regpid."' AND sep='".$sep."'");
        
        $record = array(
                    'nama_peserta'                  => $nama,
                    'jenis_peserta'                 => ($jenspesertadb)?$jenspesertadb:$kdJenisPeserta.' '.$nmJenisPeserta,
                    'no_kartu'                      => $noKartu,
                    'nama_kelas_jaminan'            => strtoupper($nmkelasTanggungan),
                    'nik'                           => $nik,
                    'kdprovider'                    => $provRujukankdProvider,
                    'nmprovider'                    => $provRujukannmProvider,
                    'tgl_lahir'                     => $tglLahir,
                    'tgl_rujukan'                   => $tglRujukan,
                    'jenis_pelayanan'               => ($jnsPelayanan=='Jalan')?'f':'t',
                    'diagnosa_awal'                 => $kdDiag,
                    'catatan'                       => $catatan,
                    'poli_tujuan'                   => $kdPoli.' '.$nmPoli,
                    'modify_id'                     => $_SESSION['userdata']->pid, 
                    'modify_time'                   => 'now()'
        );
        $sql_update_sep     = $base->db->getUpdateSQL($rs,$record);  
        $ok                 = $base->dbquery($sql_update_sep);
        if($ok)
            $ok2            = $base->dbGetOne("update regpatient set tgl_sep='".$tglSep."' where regpid=".$regpid);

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
                die("<script language='javascript'>window.location.replace('index.php?mod=kasir_controller_popup&cmd=print_bpjs&regpid=".$regpid."')</script>");
            $error_msg = 'UPDATE SEP BERHASIL';
        }
        else
        {
            $base->db->rollBackTrans();     
            $error_msg = 'GAGAL UPDATE SEP';
        }
        
        
      $sql            = "SELECT b.*,to_char(b.tgl_lahir,'dd/mm/YYYY') as tgl_lahir_bpjs,
                            (CASE WHEN c.sex='m' THEN  'L' ELSE 'P' END) AS sex,b.*,
                            (CASE WHEN b.jenis_pelayanan='t' THEN  'Rawat Inap' ELSE 'Rawat Jalan' END) AS jenis_rawat,
                            (CASE WHEN b.no_kartu='-' THEN a.nopeg ELSE b.no_kartu END) as no_kartu,
                            (CASE WHEN b.nama_peserta='-'  THEN c.name_real WHEN  b.nama_peserta='' THEN c.name_real ELSE b.nama_peserta END) as nama_peserta,
                            to_char(a.tgl_sep,'dd MON YYYY / HH24:MI:SS') as tgl_sep,a.current_dept_nr,d.name_formal, AGE(b.tgl_lahir) as umur,a.current_bed_nr,a.is_inpatient
                            ,a.referrer_dr, c.old_rm, a.no_reg,e.nama as nama_icd
                            FROM regpatient a 
                            LEFT JOIN verifikasi_bpjs b ON (a.regpid=b.regpid) 
                            LEFT JOIN person c ON (a.pid=c.pid)
                            LEFT JOIN department d ON (b.poli_tujuan=d.bpjs_dept_code)
                            LEFT JOIN icd10 e ON (replace(e.kode,'.','')=b.diagnosa_awal)
                           WHERE a.regpid='".$regpid."'"; 
        $rs             = $base->dbQuery($sql);
      $umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['umur'])));

        $tpl->assign(array(
                        'VRS'                => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
                        'VNOSEP'             => $sep,
                        'VTGLSEP'            => $tglSep,
                        'VNOKARTU'           => $noKartu,
                        'VNOREG'             => $rs->fields['no_reg'],
                        'NMPESERTA'          => $nama,
                        'VLAHIR'             => date('d-m-Y',strtotime(str_replace('00:00:00','',$tglLahir))),
                        'VKELAMIN'           => ($sex)?'Perempuan':'Laki Laki',
                        'VPESERTA'           => $rs->fields['jenis_peserta'],
                        'VJNSRAWAT'          => $rs->fields['jenis_rawat'],
                        'VKRAWAT'            => $rs->fields['nama_kelas_jaminan'],
                        'VDIAG'              => $rs->fields['diagnosa_awal'].' '.$rs->fields['nama_icd'],
                        'VASAL'              => ($rs->fields['nmprovider']=='')?$rs->fields['referrer_dr']:$rs->fields['nmprovider'],   
                        'VCATATAN'           => $rs->fields['catatan'],
                        'VTUJUAN'            => ($rs->fields['is_inpatient']=='f')?'Poli Tujuan':'Ruangan Tujuan',
                        'VPOLY'              => ($rs->fields['is_inpatient']=='f')?$base->dbgetOne("select a.name_formal from department a where a.did=".$rs->fields['current_dept_nr'])/*$rs->fields['name_formal']*/:$base->dbgetOne("select class_name ||' - '|| room_location from vhotel_allbed where hbid=".$rs->fields['current_bed_nr']),
                        'VNOPID'             => $this->get_medical_record_id($rs->fields['pid']),
                        'VOLDRM'             => ($rs->fields['old_rm']=='' || $rs->fields['old_rm']==0) ? "-" : $rs->fields['old_rm'],
                        'UMUR'               => $umur,
                        'VREGPID'            => $regpid,
                        'COUNTER_PRINT'      => $hasil_counter,
                        'VNOW'               => date_format(date_create($base->dbGetOne("SELECT now();")), 'd/m/Y H:i:s A'),   
                        'VLOGIN'             => $base->dbgetOne("SELECT name_real FROM person WHERE pid='".$_SESSION['userdata']->pid."'"),
                      'SID'              => MYSID,
         ));
     
     $this->tpl = $tpl;
        }

    function sub_reg_session_bpjs(){
        $pid    = $this->get_var('pid');;
        UNSET($_SESSION['session_bpjs'][$pid]);
        $data[$this->get_var('pid')] = $this->Q;
        $_SESSION['session_bpjs'] = $data;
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
            if(!$response){
                die("<script language='javascript'>alert('ERROR!!!!! Koneksi Link Verifikasi BPJS Terputus'); window.close();</script>");
            }


        $detail_sep     = json_decode($response, true);
        $codestatus     = $detail_sep['metadata']['code'];
        $message        = $detail_sep['metadata']['message'];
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
        $noMr              = $detail_sep['response']['peserta']['noMr'];
        $tglSep            = $detail_sep['response']['tglSep'];
        $jnsPelayanan      = $detail_sep['response']['jnsPelayanan'];
        $kdDiag            = $detail_sep['response']['diagAwal']['kdDiag'];
        $nmDiag            = $detail_sep['response']['diagAwal']['nmDiag'];
        $lakalantas        = $detail_sep['response']['lakaLantas']['status'].' '.$detail_sep['response']['lakaLantas']['keterangan'];
        $lakalantas2        = $detail_sep['response']['lakaLantas']['status'];
        $lakalantas_a        = $detail_sep['response']['lakaLantas']['status'];
        $lakalantas_b        = $detail_sep['response']['lakaLantas']['keterangan'];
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

          $cek  = $detail_sep['response']['poliTujuan']['kdPoli'];

          if ($cek==$polyData['list'][$x]['kdPoli']){
            $dataP     .="<option value='".$polyData['list'][$x]['kdPoli']."' selected=selected>".$polyData['list'][$x]['nmPoli']."</option>";
          }else{
            $dataP     .="<option value='".$polyData['list'][$x]['kdPoli']."'>".$polyData['list'][$x]['nmPoli']."</option>";
          }
    } 
    $dataP  .= '</select>';


            $tpl->Assign(array(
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
              'TGLRUJUK'          => $tglRujukan,
              'CATATAN'           => $catatan,
              'VREADRUJ'          => $readonlyruj,
              'CARI'              => $cari,

              // DATA SEP
              'VNOSEP'            => $noSEP,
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

                  $data = array (
                  'request'     => array(
                            't_sep'  => array(
                                  'noSep'           => $this->get_var('sep'),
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
                                  'user'            => $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
                                  'noMr'            => $this->get_var('mr')
                                         )
                              )
                  );
                  $data  = json_encode($data);
                  $data    = str_replace('\n','',$data);
                  $data    = str_replace('\"','',$data);    // echo "<pre>";

    // var_dump($this->P); die();



                $url         = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                $url         = $url."Sep/Update";

                $response    = $this->_xrequest_updateSEP($url, $this->HashBPJS($base), $uid, $timestmp, $data);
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
      $completeurl    = $uri."sep/integrated/Kunjungan/tglMasuk/".$tglmasuk."/tglKeluar/".$tglkeluar."/KlsRawat/".$kdKelas."/Kasus/".$jnsPelayanan."/Cari/".$cari."/status/".$status;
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
          'CHS1'                => ($status=='00')?'selected="selected"':'',
          'CHS2'                => ($status=='10')?'selected="selected"':'',
          'CHS3'                => ($status=='21')?'selected="selected"':'',
          'CHS4'                => ($status=='22')?'selected="selected"':'',
          'CHS5'                => ($status=='23')?'selected="selected"':'',
          'CHS6'                => ($status=='30')?'selected="selected"':'',
          'CHS7'                => ($status=='40')?'selected="selected"':'',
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
 
        $response = curl_exec($session);
        return $response;
    
      }



    function sub_riwayat_pelayanan($base){
      $tpl          = $base->_get_tpl("bpjs/riwayat_pelayanan.html");
      $tpl->defineDynamicBlock('last_row');
      $cari         = $this->get_var('cari');
        $tpl->Assign(array(
          'CARI'                => $cari,
          ));

          $uid                = $base->dbgetOne("select data from configs_rs where confname='user_bpjs'");
          $uri                = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
          $timestmp           = time();
          $completeurl_last   = "$uri"."sep/peserta/".$cari;
          $response_last      = $this->_send_request_last($completeurl_last, $this->HashBPJS2($base), $uid, $timestmp);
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
                                    'KDPOLY'               => $data['poliTujuan']['kdPoli'],
                                    'NMPOLY'               => $data['poliTujuan']['nmPoli'],
                                    'TGLPLG'               => $tgl_pulang,
                                    'TGLSEP'               => str_replace('00:00:00','',$data['tglSEP']),
                                    'VDIAG'                => $data['diagnosa']['kodeDiagnosa'],
                                    'VDIAG2'               => $data['diagnosa']['namaDiagnosa'],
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


            $ok1    = $base->dbQuery("update regpatient set no_sep='".$sepnya."' where regpid=".$regpid);
            $ok2    = $base->dbQuery("update verifikasi_bpjs set sep='".$sepnya."' where regpid=".$regpid);
            $mylist['regpid'] = $regpid;
            $mylist['sepnya'] = $sepnya;

            $result = implode("|",$mylist);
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

			exec("/usr/bin/php5 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php encrypt $data2 $key2 ",$reff);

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
			if ($_SESSION['userdata']->pid==1){
			//echo "/usr/bin/php5 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php decrypt $str2 $strkey2";
			}
			exec("/usr/bin/php5 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php decrypt $str2 $strkey2 ",$reff);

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
			// if($_SESSION['userdata']->pid==1)$base->db->debug =true;
			$tpl = $base->_get_tpl('bpjs/eclaim_list_patient.html');
			$tpl->defineDynamicBlock('row');
			$start            = $this->get_var('tgl1',date('d-m-Y'));   
			$end              = $this->get_var('tgl2',date('d-m-Y')); 
			$tipe             = $this->get_var('tipe'); 
			$sep              = $this->get_var('sep'); 
			$statusf          = $this->get_var('statusf'); 
			$rm               = $this->get_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('rm')))));
			// $rm               = $this->return_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('rm')))));
			$oldrm 	    = $this->get_var('oldrm');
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
											SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
											FROM bill_patient_row 
											GROUP BY regpid
									) k ON (a.regpid=k.regpid)
									LEFT JOIN (
											SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
											FROM bill_patient aa
													LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
											WHERE bb.pay_type=3 AND ifirm_id=$firm_bpjs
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
										AND a.is_discharged ='t' AND date(a.discharge_date) IS NOT NULL AND
										(CASE WHEN l.dijamin_sejumlah_uang > 0 
										 THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) > 0                              
										{$addsql}
							";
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
					//$total  = 	$rs->fields['tarif_cbg']+$rs->fields['tarif_sp']+$rs->fields['tarif_prothesis']+$rs->fields['tarif_sinv']+$rs->fields['tarif_sdrug']+$rs->fields['tarif_subacute']+$rs->fields['tarif_cronic'];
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
					'VRM'                       => $this->get_medical_record_id($rs->fields['pid']),
					'VSEX'                      => ($rs->fields['gender']==2)?'Perempuan':'Laki Laki',

					'NOKA'                      => $rs->fields['no_kartu'],
					'SEP'                       => $rs->fields['sep'],
					'RMVIEW'                    => ($rs->fields['old_rm']!='')?$this->get_medical_record_id($rs->fields['pid']).' / '.$rs->fields['old_rm']:$this->get_medical_record_id($rs->fields['pid']),
					#'RM'			=> ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:$this->get_medical_record_id($rs->fields['pid']),
					'RM'			    => $this->get_medical_record_id($rs->fields['pid']),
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
				'VOLDRM'		=> $oldrm,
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
			if(!is_object($_SESSION['userdata'])) { 
				$submod=$this->get_var('mod');
				$subcmd=$this->get_var('cmd');
				die("<script>var x = screen.width/2 - 450/2; var y = screen.height/2 - 500/2; window.open('{$base->kcfg['url']}login.php?mod=mainlogin&submod=".$submod."&subcmd=".$subcmd."&".MYSID."', 'blew', 'width=450, height=400,left='+x+',top='+y);</script>");
			}
			
			$tpl = $base->_get_tpl("bpjs/detail_eclaim_popup.html");
			$regpid               = $this->get_var('regpid');
			$kelas_rs             = 'KELAS '.$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
			$firm_bpjs            = $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");
			$coder_nik            = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$_SESSION['userdata']->pid);

			$sql = "SELECT x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,b.date_birth,
									b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
									date (b.date_birth) as tanggal_lahir,date (a.reg_date) as tanggal_masuk,date (a.discharge_date) as tanggal_keluar,
									(CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.ifirm_name,
									to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
									to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
								 (CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE j.weight::varchar END) as weight,
								 (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
										 ELSE  (date(a.discharge_date) - date(a.reg_date) ) END) as los,
								 (CASE WHEN l.dijamin_sejumlah_uang > 0 
									 THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) as dijamin,
									to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
									y.nama_tarif,b.old_rm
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
																			WHERE bb.pay_type=3 AND ifirm_id=$firm_bpjs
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
			$rs = $base->dbQUery($sql);

			$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4));

			$kel        = "SELECT 'Atas Persetujuan Dokter' as status_keluar,1 as id 
                          UNION ALL
                          SELECT 'Di Rujuk' as status_keluar, 2 as id
                          UNION ALL
                          SELECT 'Atas Permintaan Pasien' as status_keluar,3 as id 
                          UNION ALL
                          SELECT 'Meninggal Dunia' as status_keluar, 4 as id ";
			$rskel      = $base->dbquery($kel);
			$cb_kel     = $rskel->getMenu2('keluar',$rs->fields['cara_keluar'],true,false,0,' class="textbox" id="keluar"');

			$jtec        = "SELECT  nama_tarif,kode_tarif FROM eclaim_jenis_tarif WHERE is_aktif = 't' order by kode_tarif asc";
			$rsjtec      = $base->dbquery($jtec);
			$jenis_tarif     = $rsjtec->getMenu2('kode_tarif',$rs->fields['kode_tarif'],false,false,0,' class="textbox" id="kodetarif"');

			$payor        = "SELECT  payment_plan_name,code FROM eclaim_payor order by epid asc";
			$rspayor      = $base->dbquery($payor);
			$cbpayor_cd   = $rspayor->getMenu2('payor_cd',$rs->fields['payor_cd'],false,false,0,' class="textbox" id="payor_cd"');
          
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
				$icdview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rs_icd10->fields['nama'].'  <b>'.$rs_icd10->fields['kode'].'</b><i style=" color:#999; margin-left:1%">'.$icdx.'</i></div>';
				$icdsend  .= $rs_icd10->fields['kode']."-";

				$rs_icd10->moveNext();
			}
			$icdview      .= '';
			$icdsend      .= '-';
			$icdsend      = str_replace('--','',$icdsend);

			$sql_diag9           = "SELECT b.code , b.str
															FROM patient_icd9 a
															LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid." AND a.pid = ".$rs->fields['pid'];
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
					$rs_kelas			= $base->dbQuery("SELECT 'Kelas 1' as nama, 1 as id UNION ALL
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
			$spro       = $rs->fields['s_prothesis'];
			$sel_spro   = explode(',', $spro);
			$si         = $rs->fields['s_sinv'];
			$sel_si     = explode(',', $si);
			$sd         = $rs->fields['s_drug'];
			$sel_sd     = explode(',', $sd);

			$selectSP = "<select name='special_SP' id='special_SP'>
										<option value=''>None</option>";
										foreach ($sel_sp as $key => $value) {
											$data    = explode('|', $value);

											$sel      = $rs->fields['cmg_selected_sp'];
											if ($sel == $data[0]) $select_cmgp  = 'selected="selected"';

											$selectSP     .= "<option value=".$data[0]." {$select_cmgp}>".$data[0].' '.$data[1]."</option>";
										}
			$selectSP .= "</select>";

			$selectSPRO = "<select name='special_SPRO' id='special_SPRO'>
											<option value=''>None</option>";
											foreach ($sel_spro as $key => $value) {
												$data    = explode('|', $value);
												$sel      = $rs->fields['cmg_selected_spro'];
												if ($sel == $data[0]) $select_cmgpro  = 'selected="selected"';

												$selectSPRO     .= "<option value=".$data[0]." {$select_cmgpro}>".$data[0].' '.$data[1]."</option>";
											}
			$selectSPRO .= "</select>";

			$selectSI = "<select name='special_SI' id='special_SI'>
										<option value=''>None</option>";
                    foreach ($sel_si as $key => $value) {
											$data    = explode('|', $value);
											$sel      = $rs->fields['cmg_selected_sinv'];
											if ($sel == $data[0]) $select_cmgsi  = 'selected="selected"';
											$selectSI     .= "<option value=".$data[0]." {$select_cmgsi}>".$data[0].' '.$data[1]."</option>";
                    }
			$selectSI .= "</select>";

			$selectSD = "<select name='special_SD' id='special_SD'>
										<option value=''>None</option>";
                    foreach ($sel_sd as $key => $value) {
											$data    = explode('|', $value);
											$sel      = $rs->fields['cmg_selected_sdrug'];
											if ($sel == $data[0]) $select_cmgsd  = 'selected="selected"';
											$selectSD     .= "<option value=".$data[0]." {$select_cmgsd}>".$data[0].' '.$data[1]."</option>";
                    }
			$selectSD .= "</select>";
			
			if($rs->fields['eccid']!='') {
				$coder = $base->dbGetOne("SELECT get_name(pid) FROM eclaim_coder WHERE eccid={$rs->fields['eccid']}");
			} else {
				$coder = 'INACBG';
			}

			/*SPECIAL CMG*/
			$tpl->assign(array(
				'FUNGSI'                    => $fungsi,
				'DISRJ'                     => $disrj,
				'DROPKELAS'                 => $dropkelas,
				'REGPID'                    => $regpid, 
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

				// GROUPING RESULT
				'DISSTAGE1'                 => ($rs->fields['cbg_code']=='')?'none':'',
				'DESCRIPTION'               => $rs->fields['description'],
				'CBGCODE'                   => $rs->fields['cbg_code'],
				'TARIF'                     => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cbg']),

				'SPROCEDUREOPTION'          => $selectSP,
				'SPROSTESISOPTION'          => $selectSPRO,
				'SINVESOPTION'              => $selectSI,
				'SDRUGOPTION'               => $selectSD,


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
			));

			$this->tpl =& $tpl;
		}        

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

			$arr = array(
							"response_code"            => $codestatus,
							"response_msg"             => $message,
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
			// $base->db->debug =true;

			$url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
			$regpid                 = $this->get_var('regpid');
			$no_sep                 = $this->get_var('sep');
			$regdate                = $this->get_var('regdate');
			$disdate                = $this->get_var('disdate');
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
										)
								);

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
				$record['cara_keluar']                        = $disstatus;
				$record['tgl_keluar']                         = $disdate;
				$record['jnsrawat']                           = $jnsrawat;
				$record['berat']                              = $berat;
				$record['icd10']                              = $icd10;
				$record['icd9']                               = $icd9;
				$record['sub_acute']                           = $subacute;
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

			$arr = array(
					"response_code"            => $codestatus,
					"response_msg"             => $message,
			);

			die (json_encode($arr));
		}

		function sub_eclaim_grouping_stage1($base){
			//   $base->db->debug =true;

			$url = $base->dbGetOne("select data from configs_rs where confname='link_eclaim'");
			$eccid              = ($_SESSION['userdata']->pid != '') ? $base->dbGetOne("select eccid from eclaim_coder where status='t' AND pid=".$_SESSION['userdata']->pid) : NULL ;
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
				$record['tarif_alternatif_kelasvip']         = $response_log['tarif_alt']['2']['tarif_inacbg'];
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
				$coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' AND pid=".$_SESSION['userdata']->pid);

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
				$coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$_SESSION['userdata']->pid);

				$request = array(
										 "metadata"=>array(
																		"method"          => "send_claim_invidual",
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
				$coder_nik              = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$_SESSION['userdata']->pid);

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
		$rm         = ($this->get_var('pid')!='')?$this->get_medical_record_id(@intval(trim(str_replace('-','',$this->get_var('pid'))))):'';

		if ($rm==''){
			$addsql     = " WHERE 1=2";
		}else{
		//	$addsql     = " WHERE a.pid=".$rm;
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
				$coder_nik            = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$_SESSION['userdata']->pid);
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
}
?>

