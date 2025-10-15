<?php
/**
 * @author dikdik darmadhi
 * @copyright 2014
 */
 
loadClass('dateparse');
class idrg extends webservice
{

  var $mpi_server = "http://api.asterix.co.id/SepRest";

    function idrg(&$base,$submenu="")/*{{{*/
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
  
    $this->info_rs($base,$tpl);  
    
    $tpl->assign(array(
        'IMG'   => 'Bpjs Kesehatan',
        'Modul' => $base->getLang('Modul')
    ));

    $this->tpl =& $tpl;
  }


  function sub_bpjs_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
//              $base->getLang('Pencarian Peserta')      => array('icd_pasien.png','?mod=verifikasi_bpjs_new&cmd=cari_kepesertaan&' . MYSID),
              $base->getLang('SEP')    => array('ekspedisi_rm.png', array( 
                  //$base->getLang('Ekspedisi Masuk')     => '?mod=expedisi&cmd=patient_list_file_inside&' . MYSID,
                  $base->getLang('Pengajuan SEP') => '?mod=vclaim_all&cmd=pengajuan_sep&' . MYSID,
                  $base->getLang('Approval SEP') => '?mod=vclaim_all&cmd=approval_sep&' . MYSID,
                  $base->getLang('Lembar Pengajuan Klaim') =>'?mod=vclaim_all&cmd=lembar_pengajuan_klaim&' . MYSID,
                  $base->getLang('Rujukan') =>'?mod=vclaim_all&cmd=rujukan&' . MYSID,
                  $base->getLang('Pembuatan Rujuk Balik(PRB)') => '?mod=vclaim_prb&cmd=list_prb&' . MYSID,
//                  $base->getLang('Data Lembar Pengajuan Klaim (vclaim)') =>'?mod=verifikasi_bpjs_new&cmd=data_lembar_pengajuan_klaim&' . MYSID,
                  $base->getLang('Detail SEP Peserta') => '?mod=vclaim_all&cmd=cari_detail_sep&' . MYSID,
                  $base->getLang('Monitoring Verifikasi Claim') => '?mod=vclaim_all&cmd=monitoring_verifikasi_claim&' . MYSID,
                  $base->getLang('Data Kunjungan Peserta') => '?mod=vclaim_all&cmd=kunjungan_peserta&' . MYSID,
                  $base->getLang('Data Riwayat Pelayanan Peserta') => '?mod=vclaim_all&cmd=riwayat_pelayanan&' . MYSID,
                  $base->getLang('Integrasi SEP dengan Inacbg 4.1') => '?mod=vclaim_all&cmd=integrasi_inacbg&' . MYSID,
              $base->getLang('Sep Internal') => '?mod=vclaim_all&cmd=sep_internal&' . MYSID,
            $base->getLang('Master Validasi Finger Print') => '?mod=vclaim_all&cmd=master_validasi_finger_print&' . MYSID,
            $base->getLang('List Pasien Finger Print') => '?mod=vclaim_all&cmd=list_finger_print_n&' . MYSID,
      $base->getLang('Rencana Kontrol') => '?mod=vclaim_spri&cmd=rencana_kontrol&' . MYSID,
            $base->getLang('List Pasien Pulang') => '?mod=vclaim_all&cmd=list_pasien_plgn&' . MYSID,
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
                  $base->getLang('COB  Setup') => '?mod=verifikasi_bpjs_new&cmd=cob_setup&' . MYSID,
                  $base->getLang('Update Data Pasien') => '?mod=verifikasi_bpjs_new&cmd=eclaim_update_data_pasien&' . MYSID,
                  $base->getLang('Coding / Grouping') => '?mod=verifikasi_bpjs_new&cmd=eclaim_list_patient&' . MYSID,
		  $base->getLang('Laporan Rekap Klaim BPJS') => '?mod=webservice&cmd=report_klaim_bpjs&' . MYSID,
	          $base->getLang('Laporan Rekap Klasim BPJS New ') => '?mod=verifikasi_bpjs_new&cmd=report_rekap_klaim_bpjs&' . MYSID,

	      )),
              
              
              $base->getLang('Konfigurasi')    => array('setup.png', array( 
                  $base->getLang('Control Panel') => '?mod=verifikasi_bpjs_new&cmd=control_panel&' . MYSID,
		  $base->getLang('Komponen Grouping') => '?mod=verifikasi_bpjs_new&cmd=setup_komponen_grouping&' . MYSID,

                         $base->getLang('Mapping Department - JKN') => '?mod=verifikasi_bpjs_new&cmd=mapping_dept_jkn&' . MYSID, // buat_mobile_jkn
 $base->getLang('Refrensi poli') => '?mod=webservice_jkn_v2_head&cmd=refrensi_poli&' . MYSID, // buat_mobile_jkn       v2.1
  $base->getLang('Refrensi Dokter') => '?mod=webservice_jkn_v2_head&cmd=refrensi_data_dokter&' . MYSID, // buat_mobile_jkn     v2.1
    $base->getLang('Mapping Department - JKN') => '?mod=verifikasi_bpjs_new&cmd=mapping_dept_jkn&' . MYSID, // buat_mobile_jkn    
                  $base->getLang('Refrensi jadwal dokter') => '?mod=webservice_jkn_v2_head&cmd=refrensi_dokter&' . MYSID, // buat_mobile_jkn    v2.1
     //           $base->getLang('Update jadwal dokter') => '?mod=webservice_jkn_v2_head&cmd=update_jadwal_dokter&' . MYSID, // buat_mobile_jkn   v2.1
                $base->getLang('Generate Timestamp dan Signature, (admin only)') => '?mod=webservice_jkn_v2&cmd=generate_signa_timestmp&' . MYSID, // buat_mobile_jkn   v2.1
                $base->getLang('Kirim Ulang Task ID') => '?mod=webservice_jkn_v2_head&cmd=kirim_lagi_taskid&' . MYSID, // buat_mobile_jkn   v2.1

              $base->getLang('Cek Koneksi Bpjs') => '?mod=cek_koneksi_bpjs&' . MYSID, 
              
            $base->getLang('Mapping Kelengkapan Berkas') => '?mod=verifikasi_bpjs_new&cmd=mapping_dokumen&'. MYSID,
              )),
  
               $base->getLang('Laporan JKN ')    => array('setup.png', array(
                  $base->getLang('Report List waktu') => '?mod=webservice_jkn_v2_head&cmd=report_list_waktu&' . MYSID,
                $base->getLang('Report Log list waktu lokal') => '?mod=verifikasi_bpjs_new&cmd=report_log_list_waktu&' . MYSID,

                  $base->getLang('Reprt Dashboard per tanggal') => '?mod=webservice_jkn_v2_head&cmd=report_dashboard_tanggal&' . MYSID, // buat_mobile_jkn      v2.1
                   $base->getLang('Report Dashboard per bulan') => '?mod=webservice_jkn_v2_head&cmd=report_dashboard_bulan&' . MYSID, // buat_mobile_jkn        v2.1
                   $base->getLang('Report Pengiriman') => '?mod=webservice_jkn_v2_head&cmd=report_pengiriman_internal&' . MYSID, // ???
		   $base->getLang('Log Internal Pengiriman JKN') => '?mod=webservice_jkn_v2_head&cmd=monitoring_pengiriman&' . MYSID, // mobile_jknv2_new
		   $base->getLang('Batal KodeBooking (Admin Only)') => '?mod=webservice_jkn_v2_head&cmd=batal_antrian&' . MYSID,
              )),

		$base->getLang('Bridging IDRG') => array('akses_aplikasi.png', array(
			$base->getLang('Coding / Grouping') => '?mod=idrg&cmd=idrg_list_patient&' . MYSID,
		)),
           );
    $mod = $this->get_var('mod');    
    $this->set_topmenu($menus,$tpl);  
    $this->tpl =& $tpl;
  }/*}}}*/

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

      exec("/usr/bin/php5 ".KCFG_BASEDIR."classes/modules/webservice/mc_encrypt.php decrypt $str2 $strkey2 ",$reff);

      $response = '';
      foreach($reff as $x => $response) {
        $response = $response;
      }
    
      return $enc;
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

      // comment for no-encrypt development
      $result          = str_replace('----BEGIN ENCRYPTED DATA----','',$result);
      $result          = str_replace('----END ENCRYPTED DATA----','',$result);

      return $result;
    }

    function sub_send_new_claim_and_reg($base){
      $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
      $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
      $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
      $url            = $url_idrg;

      $noka           = $this->get_var('nomor_kartu');
      $no_sep         = $this->get_var('nomor_sep');
      $no_rm          = $this->get_var('nomor_rm');
      $no_rm          = str_pad($no_rm,8,"0", STR_PAD_LEFT); 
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
                                  //"nomor_sep"   => 'UJICOBA_INYONG', // TODO: edit
                                  "nomor_rm"    => $no_rm,
                                  "nama_pasien" => $nama_pasien,
                                  "tgl_lahir"   => $tgl_lahir." 00:00:00",
                                  "gender"      => $gender
                               )
                );

      $json_request         = json_encode($request);

      // if($this->S['userdata']->pid == 1){ 
      //     $this->myprint_r($json_request);    
      //     $this->myprint_r($request);
      //     die();
      // }

      if($encript_data_eclaim == 't'){
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
      } else if ($encript_data_eclaim == 'f'){
        $ok                   = $this->_eclaim_send_services($url,$json_request);
        $response_log         = json_decode($ok, true);
      }

      // $encrypted            = $this->_mc_encrypt($base,$json_request);
      //$ok                   = $this->_eclaim_send_services($url,$json_request);
      // $response             = $this->_mc_decrypt($base,$ok);


      //$response_log         = json_decode($response, true);
      //$response_log         = json_decode($ok, true);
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

    function sub_eclaim_fill_update($base){

      //if($this->S['userdata']->pid == 1)$base->db->debug =true;

      $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
      $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
      $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
      $url            = $url_idrg;
      $regpid                 = $this->get_var('regpid');
      $rsregis = $base->dbquery("select to_char(reg_date,'YYYY-mm-dd HH24:MI:00') as tgl_masuk,to_char(discharge_date,'YYYY-mm-dd HH24:MI:00') as tgl_keluar,pid from regpatient where regpid=".$regpid);
      $no_sep                 = $this->get_var('sep');
      $noka                   = $this->get_var('noka');
      $regdate                = $rsregis->fields['tgl_masuk'];
      $disdate                = $rsregis->fields['tgl_keluar'];

      $jnsrawat               = $this->get_var('jnsrawat');
      $klsrawat               = $this->get_var('klsrawat');

      //B: update_5.8.0b#1
      $cara_masuk             = $this->get_var('cara_masuk');
      $sistole                = $this->get_var('sistole');
      $diastole               = $this->get_var('diastole');
      //E: update_5.8.0b#1
  //B: update_5.8.3b#1
  $percendializer   = $this->get_var('percendializer');
  $totpercendializer      = $this->get_var('totpercendializer');
  $dializerp      = $this->get_var('dializerp');
  $psb                    = $this->get_var('psb');
  $kantong_darah    = $this->get_var('kantong_darah');
  //E: update_5.8.3b#1
  //B: update_5.8.3b#1new
  /*$appearance_1 = $this->get_var('appearance_1');
  $pulse_1 = $this->get_var('pulse_1');
  $grimace_1 = $this->get_var('grimace_1');
  $activity_1 = $this->get_var('activity_1');
  $respiration_1 = $this->get_var('respiration_1');
  $appearance_2 = $this->get_var('appearance_2');
  $pulse_2 = $this->get_var('pulse_2');
  $grimace_2 = $this->get_var('grimace_2');
  $activity_2 = $this->get_var('activity_2');
  $respiration_2 = $this->get_var('respiration_2');*/
  //E: update_5.8.3b#1new

  // S:update_data_clinis_from_eclaim
      //B: update_5.8.3b#1
      $dializer_single_use    = $this->get_var('dializer_single_use');
      $deliveries         = $this->get_var('deliveries');
      $persalinan         = array(
          "usia_kehamilan"=> $this->get_var("usia_kehamilan"),
          "gravida"=> $this->get_var("gravida"),
          "partus"=> $this->get_var("partus"),
          "abortus"=> $this->get_var("abortus"),
          "onset_kontraksi"=> $this->get_var("onset_kontraksi"),
          "delivery"=>null, # update: 27122023: spesimen shk
      );

      // $rsicd10 = $base->dbQuery("SELECT a.code FROM diagnosa_procedure_inagrouper a WHERE a.regpid = $regpid AND a.is_diagnosa = 't'");
      // $is_persalinan = true;
      // while(!$rsicd10->EOF){
      //     switch (substr($rsicd10->fields['code'],0,3)) {
      //       case 'O80': $is_persalinan = true;break;
      //   case 'O81': $is_persalinan = true;break;
      //   case 'O82': $is_persalinan = true;break;
      //   case 'O83': $is_persalinan = true;break;
      //   case 'O84': $is_persalinan = true;break;
      //   case 'Z37': $is_persalinan = true;break;
      //     }
      //         $rsicd10->moveNext();
      // }

      # update: 27122023: spesimen shk
      //if($is_persalinan == true){
        $persalinan["delivery"] = $deliveries;
      //}

      $appear_1 = $this->get_var('appear_1');
      $pulse_1 = $this->get_var('pulse_1');
      $grimace_1 = $this->get_var('grimace_1');
      $activity_1 = $this->get_var('activity_1');
      $resp_1 = $this->get_var('resp_1');
      $appear_5 = $this->get_var('appear_5');
      $pulse_5 = $this->get_var('pulse_5');
      $grimace_5 = $this->get_var('grimace_5');
      $activity_5 = $this->get_var('activity_5');
      $resp_5 = $this->get_var('resp_5');

      $apgar_menit1 = array(
          'appearance'=>@floatval($appear_1),
          'pulse'=>@floatval($pulse_1),
              'grimace'=>@floatval($grimace_1),
              'activity'=>@floatval($activity_1),
              'respiration'=>@floatval($resp_1),
      );

      $apgar_menit5 = array(
              'appearance'=>@floatval($appear_5),
              'pulse'=>@floatval($pulse_5),
              'grimace'=>@floatval($grimace_5),
              'activity'=>@floatval($activity_5),
              'respiration'=>@floatval($resp_5),
      );
      
      $apgar = array(
          'menit_1'=>$apgar_menit1,
          'menit_5'=>$apgar_menit5,
      );

      $is_apgar = false;
      $umur1 = $base->dbGetOne("SELECT substring(age(date_birth)::text,1,8) as umur FROM person WHERE pid = (SELECT pid FROM regpatient WHERE regpid = $regpid)");
      $umurArr = explode(" ",$umur1);
      // kalo pasien umurnya labih kecil dari 7 hari
      if($umurArr[0] < 7 && ($umurArr[1] == 'day' || $umurArr[1] == 'days')){
              $is_apgar = true;
      }

      if($this->S['userdata']->pid == 1){
          //myprint_r($persalinan);
          //myprint_r($apgar);
          //myprint_r($deliveries);
          // die('admin');
      }
      //E: update_5.8.3b#1

      // E:update_data_clinis_from_eclaim

      $berat                  = $this->get_var('berat');
      $disstatus              = $this->get_var('disstatus');
      $icd10                  = str_replace('-','#',$this->get_var('icd10'));
      $icd9                   = str_replace('-','#',$this->get_var('icd9'));
       //B: update_ina_grouper
      $diagina          = str_replace('-','#',$this->get_var('diagina'));
      $proina         = str_replace('-','#',$this->get_var('proina'));
      //E: update_ina_grouper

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

//B: update_5.8.3b#1venti
  $ventilatordat= array("use_ind"=> $this->get_var('isventi',0),
      "start_dttm"=> date('Y-m-d',strtotime($this->get_var('tgl1'))).' '.$this->get_var('jam1'),
      "stop_dttm"=> date('Y-m-d',strtotime($this->get_var('tgl2'))).' '.$this->get_var('jam2'));
  //E: update_5.8.3b#1venti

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
   $tarif_rs_obat_kemoterapi       = $this->get_var('tarif_rs_obat_kemoterapi',0);
    $tarif_rs_obat_kronis           = $this->get_var('tarif_rs_obat_kronis',0);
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
   "obat_kronis"                 =>  $tarif_rs_obat_kronis,
                                    "obat_kemoterapi"             =>  $tarif_rs_obat_kemoterapi,
                                        "alkes"                       =>  $tarif_rs_alkes,
                                        "bmhp"                        =>  $tarif_rs_bmhp,
                                        "sewa_alat"                   =>  $tarif_rs_sewa_alat,
                                      );

      $request = array(
                    "metadata"=>array(
                        "method"          => "set_claim_data",
                        "nomor_sep"       => $no_sep
                    ),
                    "data"    =>array(
                        "nomor_sep"                 => $no_sep,
                        "nomor_kartu"               => $noka,
                        "tgl_masuk"                 => $regdate,
                        "tgl_pulang"                => $disdate,
                        "cara_masuk"                => $cara_masuk, //update_5.8.0b#1
                        "jenis_rawat"               => $jnsrawat,
                        "kelas_rawat"               => $klsrawat,
                        "adl_sub_acute"             => $subacute,
                        "adl_chronic"               => $cronic,
                        "icu_indikator"             => $icu_indikator,
                        "icu_los"                   => $icu_los,
                        "upgrade_class_ind"         => $naik_kelas_send,
                        "add_payment_pct"           => $pct,
                        "birth_weight"              => $berat,
                        //B: update_5.8.0b#1
                        "sistole"                   => @floatval($sistole),
                        "diastole"                  => @floatval($diastole),
                        //E: update_5.8.0b#1
                        "discharge_status"          => $disstatus,
                        "tarif_rs"                  => $tarif_rs,
                        "pemulasaraan_jenazah"      => '',
                        "kantong_jenazah"           => '',
                        "peti_jenazah"              => '',
                        "plastik_erat"              => '',
                        "desinfektan_jenazah"       => '',
                        "mobil_jenazah"             => '',
                        "desinfektan_mobil_jenazah" => '',
                        "covid19_status_cd"         => '',
                        "nomor_kartu_t"             => '',
                        "episodes"                  => '',
                        "akses_naat"                => '',
                        "isoman_ind"                => '',
                        "bayi_lahir_status_cd"      => '',
                        "dializer_single_use"       => $dializer_single_use,//update_5.8.3b#1
                        "kantong_darah"             => $kantong_darah,//update_5.8.3b#1
                        "alteplase_ind"             => '',
                        // S:update_data_clinis_from_eclaim
                        //B: update_5.8.3b#1
                        "apgar"                  => $apgar,
                        "persalinan"            => $persalinan,
                        //E: update_5.8.3b#1
                        // E:update_data_clinis_from_eclaim
                        "tarif_poli_eks"            => $tarif_poly_eks,
                        "nama_dokter"               => $dpjp,
                        "kode_tarif"                => $kodetarif, // TODO: edit $kodetarif,
                        "payor_id"                  => $payor_id,
                        "payor_cd"                  => $payor_cd,
                        "cob_cd"                    => $cob_cd,
                        "coder_nik"                 => $coder_nik,
                        "upgrade_class_class"       => $naik_ke_kelas,
                        "upgrade_class_los"         => $los_naikkelas,
                        "upgrade_class_payor"       => $psb,//update_5.8.0b#1   
                        "ventilator_hour"           => $ventilator,
                        "ventilator"    => $ventilatordat,//update_5.8.3b#1venti
                        
                    )
                );

      $json_request         = json_encode($request);

      if($encript_data_eclaim == 't'){
        $encrypted            = $this->_mc_encrypt($base,$json_request);
        $ok                   = $this->_eclaim_send_services($url,$encrypted);
        $response             = $this->_mc_decrypt($base,$ok);
        $response_log         = json_decode($response, true);
      } else if ($encript_data_eclaim == 'f'){
        $ok                   = $this->_eclaim_send_services($url,$json_request);
        $response_log         = json_decode($ok, true);
      }

      $codestatus           = $response_log['metadata']['code'];
      $message              = $response_log['metadata']['message'];

      if ($codestatus =='200'){
        // mulai input ke history_cbg
        $base->db->beginTrans();
        $record = array();

        $cek            = $base->dbGetOne("select count(regpid) from history_cbg where regpid='".$regpid."'");
        $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs = $base->dbquery($sql);

        if($cek <1){
            $record['regpid']               = $regpid;
            $record['pid']                  = $rsregis->fields['pid'];
            $record['create_id']            = $this->S['userdata']->pid;
            $record['create_time']          = 'now()';
        }


        $record['tgl_kirim']                          = 'now()';
        $record['modify_id']                          = $this->S['userdata']->pid;
        $record['modify_time']                        = 'now()';
        $record['kelas_kirim']                        = $klsrawat;
        $record['cob']                                = ($cob_cd=='-')?NULL:$cob_cd;
        $record['pct']                                = $pct;
        $record['cara_keluar']                        = $disstatus;
        $record['tgl_keluar']                         = $disdate;
        $record['jnsrawat']                           = $jnsrawat;
        $record['berat']                              = $berat;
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
    $record['tarif_rs_obat_kemoterapi']                         = $tarif_rs_obat_kemoterapi;
                            $record['tarif_rs_obat_kronis']                         = $tarif_rs_obat_kronis;
                                $record['tarif_rs_alkes']                        = $tarif_rs_alkes;
                                $record['tarif_rs_bmhp']                         = $tarif_rs_bmhp;
                                $record['tarif_rs_sewa_alat']                    = $tarif_rs_sewa_alat;

//B: update_5.8.0b#1
                        $record['cara_masuk']                   = $cara_masuk;
                        $record['sistole']                      = $sistole;
                        $record['diastole']                     = $diastole;
                        //E: update_5.8.0b#1
      //B: update_5.8.3b#1
      if($dializerp==''){
      $record['percendializer']               = NULL;
                        $record['totpercendializer']            = NULL;
                        $record['dializer_single_use']          = NULL;
      }else{
      $record['percendializer']   = $percendializer;
      $record['totpercendializer']    = $totpercendializer;
      $record['dializer_single_use']    = $dializerp;
      }
      $record['upgrade_class_payor']          = $psb;
      $record['kantong_darah']    = $kantong_darah;
      //E: update_5.8.3b#1
      //B: update_5.8.3b#1new
      // $record['appearance_1']=$appear_1;
      // $record['pulse_1']=$pulse_1;
      // $record['grimace_1']=$grimace_1;
      // $record['activity_1']=$activity_1;
      // $record['respiration_1']=$resp_1;
      // $record['appearance_2']=$appear_5;
      // $record['pulse_2']=$pulse_5;
      // $record['grimace_2']=$grimace_5;
      // $record['activity_2']=$activity_5;
      // $record['respiration_2']=$resp_5;
      //if($is_persalinan){
        $record['usia_kehamilan']               = $persalinan['usia_kehamilan'];
        $record['gravida']                  = $persalinan['gravida'];
        $record['partus']                       = $persalinan['partus'];
        $record['abortus']                      = $persalinan['abortus'];
        $record['onset_kontraksi']          = $persalinan['onset_kontraksi'];
        //}
        if($is_apgar){ #apgar admin
        $record['appear_1']         = $appear_1;
        $record['pulse_1']                      = $pulse_1;
        $record['grimace_1']                    = $grimace_1;
        $record['activity_1']                   = $activity_1;
        $record['resp_1']                       = $resp_1;
        $record['appear_5']                     = $appear_5;
                    $record['pulse_5']                      = $pulse_5;
                    $record['grimace_5']                    = $grimace_5;
                    $record['activity_5']                   = $activity_5;
                    $record['resp_5']                       = $resp_5;
        }
      //E: update_5.8.3b#1new
//B: update_5.8.3b#1venti
      $record['is_ventilator']    = $this->get_var('isventi',0);
      $record['tglintubasi']      = date('Y-m-d',strtotime($this->get_var('tgl1'))).' '.$this->get_var('jam1');
      $record['tglekstubasi']     = date('Y-m-d',strtotime($this->get_var('tgl2'))).' '.$this->get_var('jam2');
      //E: update_5.8.3b#1venti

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

         #S: update_5.8.3b#1
        if($ok && count($deliveries)> 0){// && $is_persalinan){
          //if($this->S['userdata']->pid == 1){
          $hcbgid = $base->dbGetOne("SELECT hcbgid FROM history_cbg WHERE regpid=$regpid");
          if($hcbgid){
              $base->dbQuery("DELETE FROM history_persalinan_delivery WHERE hcbgid = $hcbgid");
              $rsdel = $base->dbQuery("SELECT * FROM history_persalinan_delivery WHERE 1=2");
              foreach ($deliveries as $deliv){
                  $deliv['hcbgid'] = $hcbgid;// update: 27122023: spesimen shk
                if(trim($deliv['shk_spesimen_dttm']) == "") $deliv['shk_spesimen_dttm'] = null;
                  $sql = $base->db->getInsertSQL($rsdel,$deliv);
                  $ok = $base->dbQuery($sql);
              }
          }
          //}
        }
        #E: update_5.8.3b#1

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

      //B: changelog_20221221_20230106_sitb
      //if($this->S['userdata']->pid == 1)
      if(1 == 1)
      {
              //$base->db->debug = true;
              $is_pasien_tb_ya = $this->get_var('is_pasien_tb_ya','f');

              $cek_sitb = $base->dbQuery("SELECT * FROM history_cbg_sitb WHERE regpid = ".$regpid." AND nomor_sep = '".$no_sep."' AND is_use IS TRUE AND tipe_send = 'sitb_validate' ");
              if($cek_sitb->EOF){
                      if($is_pasien_tb_ya == 't' && $this->get_var('nomor_register_sitb', '') != ''){ // Jika belum pernah validate, tapi di ceklis dan ada nomer SITB di inputannya, coba validate
                        $resp_sitb = $this->sub_verifikasi_sitb($base, 'grouping1' , $this->get_var('nomor_register_sitb'), $no_sep, $regpid, 'sitb_validate');
                      }
              }else{
                if($cek_sitb->fields['status'] == 'VALID' && $is_pasien_tb_ya != 't'){ // Jika sebelumnya valid, tapi pas grouping di uncheck
                        $resp_sitb = $this->sub_verifikasi_sitb($base, 'grouping1' , $cek_sitb->fields['nomor_register_sitb'], $no_sep, $regpid, 'sitb_invalidate');
                }elseif($cek_sitb->fields['status'] != 'VALID' && $is_pasien_tb_ya == 't' && $this->get_var('nomor_register_sitb', '') != ''){ // Jika sebelumnya belum valid, tapi di ceklis dan ada nomer SITB di inputannya, coba validate lagi
                        $resp_sitb = $this->sub_verifikasi_sitb($base, 'grouping1' , $this->get_var('nomor_register_sitb'), $no_sep, $regpid, 'sitb_validate');

                }
              }
              //$this->myprint_r();
      }
      //E: changelog_20221221_20230106_sitb

      die (json_encode($arr));
    }

    //B: new_discharge_covid
    function _mc_encrypt_berkas($base,$data) {
    $key = $base->dbGetOne("select data from configs_rs where confname='eclaim_encrypt'");
    $key = hex2bin($key);
    /// check key length, must be 256 bit or 32 bytes
    if (mb_strlen($key, "8bit") !== 32) {
    throw new Exception("Needs a 256-bit key!");
    }
    /// create initialization vector
    $iv_size = openssl_cipher_iv_length("aes-256-cbc");
    $iv = openssl_random_pseudo_bytes($iv_size); // dengan catatan dibawah
    /// encrypt
    $encrypted = openssl_encrypt($data,
    "aes-256-cbc",
    $key,
    OPENSSL_RAW_DATA,
    $iv );
    /// create signature, against padding oracle attacks
    $signature = mb_substr(hash_hmac("sha256",
    $encrypted,
    $key,
    true),0,10,"8bit");
    /// combine all, encode, and format
    $encrypted = chunk_split(base64_encode($signature.$iv.$encrypted));

    return $encrypted;
    }

    function _mc_decrypt_berkas($base, $str){ 
        /// make binary representation of $key 
            $key = $base->dbGetOne("select data from configs_rs where confname='eclaim_encrypt'");
        $key = hex2bin($key); 
                /// check key length, must be 256 bit or 32 bytes 
                if (mb_strlen($key, "8bit") !== 32) { 
                        throw new Exception("Needs a 256-bit key!"); 
        }
                /// calculate iv size 
                $iv_size = openssl_cipher_iv_length("aes-256-cbc"); 
                /// breakdown parts 
        $decoded = base64_decode($str); 
        $signature = mb_substr($decoded,0,10,"8bit"); 
                $iv = mb_substr($decoded,10,$iv_size,"8bit"); 
                $encrypted = mb_substr($decoded,$iv_size+10,NULL,"8bit"); 
                /// check signature, against padding oracle attack 
        $calc_signature = mb_substr(hash_hmac("sha256",$encrypted,$key,true),0,10,"8bit");
        
                if(!($this->inacbg_compare($signature,$calc_signature))) 
                { 
                        return "SIGNATURE_NOT_MATCH"; /// signature doesn't match 
        } 
         

        $decrypted = openssl_decrypt($encrypted,"aes-256-cbc",$key,OPENSSL_RAW_DATA,$iv); 
                return $decrypted;
    }
    function inacbg_compare($a, $b) { /// compare individually to prevent timing attacks
                /// compare length
                if (strlen($a) !== strlen($b)) return false;
                /// compare individual
                $result = 0;
                for($i = 0; $i < strlen($a); $i ++) { $result |= ord($a[$i]) ^ ord($b[$i]); }
                return $result == 0;
        }
        
    function sub_eclaim_print_new($base,$regpid_prn=''){
        if($regpid_prn == ''){
        die('<script type="text/javascript">alert("Registrasi tidak ditemukan !!");window.close();</script>');
    }
    
    $rs = $base->dbQuery("SELECT a.no_claim_covid, COALESCE(d.sep,a.no_sep) as sep
                FROM regpatient a
                LEFT JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                WHERE a.regpid = ".$regpid_prn);

    //echo $rs->fields['sep'];

    if($rs->fields['no_claim_covid'] != '') $sep = $rs->fields['no_claim_covid'];
    else $sep = $rs->fields['sep'];

    $request = array (
                "metadata" => array (
                        "method" => "claim_print"
                ),
                "data"  => array (
                        "nomor_sep" => $sep,
                )
        );
    
    $url                  = $base->dbGetOne("select data from configs_rs where confname='link_eclaim_idrg'");
    $json_request = json_encode($request);
    $ok                   = $this->_eclaim_send_services($url,$json_request);
    $response_log         = json_decode($ok, true);
    $codestatus       = $response_log['metadata']['code'];
    $message      = $response_log['metadata']['message'];
    if($codestatus == '200'){
        header("Content-type:application/pdf");
        echo base64_decode($response_log['data']);
    }else{
        die('<script type="text/javascript">alert("Gagal ambil data cetak_claim dari E-Klaim, harap hubungi administrator !! \nRespon BPJS : ['.$codestatus.'] : '.$message.'");window.close();</script>');
    }
    }
    //E: new_discharge_covid

    function sub_eclaim_print($base){
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

      //B: new_discharge_covid
    $ext = $this->get_var('ext','f');
    if($ext != 't'){
        return $this->sub_eclaim_print_new($base,$this->get_var('regpid',$regpid_prn));
    }
    //E: new_discharge_covid
      
      $tpl        = $base->_get_tpl("bpjs/eclaim_print.html");
      $regpid     = $this->get_var('regpid');
      $is_merge	  = $this->get_var('is_merge');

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
                                                WHERE regpid={$regpid}
                                                    GROUP BY regpid
                                            ) k ON (a.regpid=k.regpid)
                                LEFT JOIN (
                                      SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                                                FROM bill_patient aa
                                                    LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                    WHERE bb.pay_type=3 AND regpid={$regpid}
                                                    GROUP BY regpid, bb.ifirm_id
                                            ) l ON (a.regpid=l.regpid)
                                LEFT JOIN (
                                      SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                                                FROM bill_patient aa
                                                    LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                                                    WHERE bb.pay_type=1 AND regpid={$regpid}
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

      // buat format HTML untuk icd10
      $icd10_arr = explode('#', $rs->fields['icd10']);
      $icdview = "<table style=\"width:100%;\"><tr><td width=\"30%\">";
      $icdview_add = "<table style=\"width:100%;\">";

      foreach($icd10_arr as $idx => $code){
        $rs_icd10 = $base->dbQuery("SELECT kode,nama FROM icd10 WHERE kode = '$code'");

        if($idx == 0){
          $icdview .= $rs_icd10->fields['kode'] . "</td><td>" . $rs_icd10->fields['nama'] . "</td></tr></table>";
          continue;
        }

        $icdview_add .= "<tr><td width=\"30%\">" . $rs_icd10->fields['kode'] . "</td><td>" . $rs_icd10->fields['nama'] . "</td></tr>";
      }
      $icdview_add .= "</table>";

      // buat format HTML untuk icd9
      $icd9_arr = explode('#', $rs->fields['icd9']);
      $icd9view = "<table style=\"width:100%;\">";

      foreach($icd9_arr as $idx => $code){
        $rs_icd9 = $base->dbQuery("SELECT code,str FROM icd9_rel WHERE icd9_2010 = 't' AND code = '$code'");

        $icd9view .= "<tr><td width=\"30%\">" . $rs_icd9->fields['code'] . "</td><td>" . $rs_icd9->fields['str'] . "</td></tr>";
      }
      $icd9view .= "</table>";

      // buat HTML untuk special cmg
      $sp_code    = $rs->fields['special_cmg_procedure'] != NULL ? $rs->fields['special_cmg_procedure'] : '-';
      $spros_code = $rs->fields['special_cmg_prosthesis'] != NULL ? $rs->fields['special_cmg_prosthesis'] : '-';
      $si_code    = $rs->fields['special_cmg_inv'] != NULL ? $rs->fields['special_cmg_inv'] : '-';
      $sd_code    = $rs->fields['special_cmg_drug'] != NULL ? $rs->fields['special_cmg_drug'] : '-';

      $sp_desc    = $rs->fields['special_cmg_procedure_desc'] != NULL ? $rs->fields['special_cmg_procedure_desc'] : '-';
      $spros_desc = $rs->fields['special_cmg_prosthesis_desc'] != NULL ? $rs->fields['special_cmg_prosthesis_desc'] : '-';
      $si_desc    = $rs->fields['special_cmg_inv_desc'] != NULL ? $rs->fields['special_cmg_inv_desc'] : '-';
      $sd_desc    = $rs->fields['special_cmg_drug_desc'] != NULL ? $rs->fields['special_cmg_drug_desc'] : '-';

      $sp_tarif     = $rs->fields['tarif_sp'] != NULL ? 'Rp. '.$this->format_money($base,$rs->fields['tarif_sp']) : '-';
      $spros_tarif  = $rs->fields['tarif_prothesis'] != NULL ? 'Rp. '.$this->format_money($base,$rs->fields['tarif_prothesis']) : '-';
      $si_tarif     = $rs->fields['tarif_sinv'] != NULL ? 'Rp. '.$this->format_money($base,$rs->fields['tarif_sinv']) : '-';
      $sd_tarif     = $rs->fields['tarif_sdrug'] != NULL ? 'Rp. '.$this->format_money($base,$rs->fields['tarif_sdrug']) : '-';

      $cmg_code = "<table>
                    <tr><td>$sp_code</td></tr>
                    <tr><td>$spros_code</td></tr>
                    <tr><td>$si_code</td></tr>
                    <tr><td>$sd_code</td></tr>
                  </table>";

      $cmg_desc = "<table>
                          <tr><td>$sp_desc</td></tr>
                          <tr><td>$spros_desc</td></tr>
                          <tr><td>$si_desc</td></tr>
                          <tr><td>$sd_desc</td></tr>
                        </table>";

      $cmg_tarif = "<table>
                          <tr><td>$sp_tarif</td></tr>
                          <tr><td>$spros_tarif</td></tr>
                          <tr><td>$si_tarif</td></tr>
                          <tr><td>$sd_tarif</td></tr>
                        </table>";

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
                    'ACUTE'                   => ($rs->fields['sub_acute'] == 0) ? '-' : $rs->fields['sub_acute'] ,
                    'CRONIC'                  => $rs->fields['cronic'] == 0 ? '-' : $rs->fields['cronic'],
                    'KODECBG'                 => $rs->fields['cbg_code'],
                    'DESC'                    => $rs->fields['description'],
                    'TOTCBG'                  => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cbg']),
                    'SUBACUTE'                => 'Rp. '.$this->format_money($base,$rs->fields['tarif_subacute']),
                    'CRONICRP'                => 'Rp. '.$this->format_money($base,$rs->fields['tarif_cronic']),
                    'TOTALTARIF'              => 'Rp. '.$this->format_money($base,$total),
                    'TARIFRS'                 => 'Rp. '.$this->format_money($base,$rs->fields['dijamin']),
                    'NAMA_PASIEN'             => $rs->fields['nama_pasien'],
		                'VNONE'		                => ($is_merge == 't')? 'none' : '',
                    'SPECIAL_CMG_CODE'        => $cmg_code,
                    'SPECIAL_CMG_DESC'        => $cmg_desc,
                    'SPECIAL_CMG_TARIF'       => $cmg_tarif

      ));

      $this->tpl =& $tpl;
    }

        //B: changelog_20221221_20230106_sitb
    function sub_verifikasi_sitb($base, $d_from = '', $d_no_sitb = '', $d_no_sep = '', $d_regpid = '', $d_tipe_send = 'sitb_validate'){
        $no_sitb = $this->get_var('no_sitb', $d_no_sitb);
        $no_sep  = $this->get_var('no_sep', $d_no_sep);
        $regpid  = $this->get_var('regpid', $d_regpid);
        $tipe_send = $this->get_var('tipe_send', $d_tipe_send);

        $cek_final = $base->dbGetOne("SELECT finalisasi FROM history_cbg WHERE regpid = ".$regpid);
        if($cek_final == 't'){ // Kalo sudah final claim
                $arr = array(
                        "response_code"            => 400,
                        "response_msg"             => 'Klaim sudah final'
                );
                if($d_from != '') return $arr;
                else die (json_encode($arr));
        }

        $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
        $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
        $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
        $url            = $url_idrg;

        $request = array(
                   "metadata"=>array(
                                  "method"=>$d_tipe_send
                               ),
                   "data"    =>array(
                                  "nomor_sep"    => "$no_sep",
                                  "nomor_register_sitb"   => "$no_sitb"
                               )
                );
        $json_request = json_encode($request);
//echo $json_request;
        //$encrypted            = $this->_mc_encrypt($base,$json_request);
        //$ok                   = $this->_eclaim_send_services($url,$json_request);
        //$response             = $this->_mc_decrypt($base,$ok);

        if($encript_data_eclaim == 't'){
          $encrypted            = $this->_mc_encrypt($base,$json_request);
          $ok                   = $this->_eclaim_send_services($url,$encrypted);
          $response             = $this->_mc_decrypt($base,$ok);
          $response_log         = json_decode($response, true);
        } else if ($encript_data_eclaim == 'f'){
          $ok                   = $this->_eclaim_send_services($url,$json_request);
          $response_log         = json_decode($ok, true);
        }

        //$response_log         = json_decode($ok, true);
        $codestatus           = $response_log['metadata']['code'];
        $message              = $response_log['metadata']['message'];
        $status               = $response_log['response']['status'];
        $detail               = $response_log['response']['detail'];

        // if($this->S['userdata']->pid == 1){
                
        //         $this->myprint_r($url);
        //         $this->myprint_r($request);
        //         $this->myprint_r($response_log);
        //         die("test");
        // }

        $base->db->beginTrans();
        $status_sitb = 't';
        $is_skip_false = 'f';
        if(($status != 'VALID' && $d_tipe_send == 'sitb_validate') ){ // Kalo proses gagal, tapi sebelumnya valid dan aman
                $check_before = $base->dbGetOne("SELECT hcbgsid FROM history_cbg_sitb WHERE regpid = ".$regpid." AND status = 'VALID' AND is_use IS TRUE ");
                if($check_before != ''){
                        $status_sitb = 'f';
                        $is_skip_false = 't';
                }
        }elseif($d_tipe_send == 'sitb_invalidate' && $codestatus != '200'){ // Kalo proses gagal, tapi sebelumnya valid dan aman
                $check_before = $base->dbGetOne("SELECT hcbgsid FROM history_cbg_sitb WHERE regpid = ".$regpid." AND status = 'VALID' AND is_use IS TRUE ");
                if($check_before != ''){
                        $status_sitb = 'f';
                        $is_skip_false = 't';
                }

        }

        if($is_skip_false == 'f')
                $ok = $base->dbQuery("UPDATE history_cbg_sitb SET is_use = 'f' WHERE regpid = ".$regpid);

        $ok = $base->dbQuery("INSERT INTO history_cbg_sitb (regpid, nomor_sep, nomor_register_sitb, code, message, status, detail, create_id, is_use, from_method, tipe_send)
                                VALUES (".$regpid.", '".$no_sep."', '".$no_sitb."', '".$codestatus."', '".$message."', '".$status."', '".$detail."', ".$this->S['userdata']->pid.",'".$status_sitb."','".$d_from."','".$d_tipe_send."') ");

        if($base->db->debug == true){
                $base->db->rollbackTrans();
                echo "<hr>";
                echo "<b>URL : </b>".$url;
                echo "<hr>";
                echo "<b>Request :</b>";
                myprint_r($request);
                echo "<hr>";
                echo "<b>Response :</b>";
                myprint_r($response_log);
                die('DEBUG');
        }

        if($ok){
                $base->db->commitTrans();
                $arr = array(
                        "response_code"            => $codestatus,
                        "response_msg"             => $message,
                        "response_status"          => $status,
                        "response_detail"          => $detail,
                );

                if($d_from != '') return $arr;
                else die (json_encode($arr));
        }else{
                $base->db->rollbackTrans();
                $arr = array(
                        "response_code"            => 400,
                        "response_msg"             => 'Gagal simpan data'
                );

                if($d_from != '') return $arr;
                else die (json_encode($arr));
        }
    }
    //E: changelog_20221221_20230106_sitb

    //E: buat_mobile_jkn

function sub_idrg_list_patient($base){
  // if($this->S['userdata']->pid==1)$base->db->debug =true;

      $xls = $this->get_var('xls');
        if ($xls == 't')
        {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=IDRG Data Pasien.xls');
                $tpl = $base->_get_tpl('bpjs/idrg_list_patient_xls.html');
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

	$tpl = $base->_get_tpl('bpjs/idrg_list_patient.html');
	}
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
		, e.kemenkes_dc_status
              FROM regpatient a
                  INNER JOIN person b ON (a.pid = b.pid)
                  INNER JOIN person c ON (a.doctor_id = c.pid)
                  INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                  LEFT JOIN history_cbg e ON (a.regpid=e.regpid)
                  LEFT JOIN (
                      SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
                      FROM bill_patient_row 
                    WHERE date (input_date) BETWEEN DATE ('".$start."') AND DATE ('".$end."')
                      GROUP BY regpid
                  ) k ON (a.regpid=k.regpid)
                  LEFT JOIN (
                      SELECT SUM(bb.amount) AS dijamin_sejumlah_uang
                      ,aa.regpid, bb.ifirm_id
                      FROM bill_patient aa
                          LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
                      WHERE bb.pay_type IN (3) AND ifirm_id=$firm_bpjs
                    AND date (aa.bill_date) BETWEEN DATE ('".$start."') AND DATE ('".$end."')
                      GROUP BY regpid, bb.ifirm_id
                  ) l ON (a.regpid=l.regpid)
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

        $chk_send_eclaim = "<input type='checkbox' class='chk_send_' name='chk_send[{$rs->fields['sep']}]' value='{$rs->fields['sep']}' id='chk_send_{$rs->fields['sep']}'/>";
         $regpid_send_eclaim  = "<input type='hidden' class='hidd_regpid' name='regpid_hidd[{$rs->fields['regpid']}]' value='{$rs->fields['regpid']}' id='regpid_hidd{$rs->fields['regpid']}'/>";


        $tpl->assignDynamic('row', array(
          'VNO'                       => $no++,
          'STATUS'                    => ($rs->fields['finalisasi']=='t')?'FINAL':'BELUM FINAL',
          'VPASIEN'                   => $rs->fields['nama_pasien'],
          'VNOREG'                    => $rs->fields['no_reg'],
          'REGPID'                    => $rs->fields['regpid'],
          'PID'                       => $rs->fields['pid'],
          'VLAHIR'                    => $rs->fields['tanggal_lahir'],
          'VNOKA'                     => $rs->fields['no_kartu'],
          'VSEP'                      => $rs->fields['sep'],
          'VRM'                       => ($rs->fields['old_rm']!='')?$rs->fields['old_rm']:str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])),
          'VSEX'                      => ($rs->fields['gender']==2)?'Perempuan':'Laki Laki',

          'NOKA'                      => $rs->fields['no_kartu'],
          'SEP'                       => $rs->fields['sep'],
          //'SEP'                       => 'UJICOBA_INYONG',
          'RMVIEW'                    => ($rs->fields['old_rm']!='')?str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])).' / '.$rs->fields['old_rm']:$this->get_medical_record_id($rs->fields['pid']),
          'RM'     => ($rs->fields['old_rm']!='')?$rs->fields['old_rm']: $rs->fields['pid'], 
      //  str_replace('-','',$this->get_medical_record_id($rs->fields['pid'])),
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
          'KELASKARTU'                => 'Kelas Tanggungan : '.$rs->fields['nama_kelas_jaminan'],
          'VCHK_SEND_DC'              => $chk_send_eclaim,
          'VHIDD_REGPID'              => $regpid_send_eclaim,
	  'DCSTATUS'	=> strtoupper($rs->fields['kemenkes_dc_status']),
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
        'DIS_ADMIN'     => ($this->S['userdata']->pid == 1)? '' : 'none' ,
      ));

      $this->tpl =& $tpl;
    }

function sub_detail_idrg($base){
      // if($this->S['userdata']->pid == 1)$base->db->debug =true;
      
      //kalo session login'a habis
      //login ulang dulu, biar ga error nyari NIK'a
      if(!is_object($this->S['userdata'])) { 
        $submod=$this->get_var('mod');
        $subcmd=$this->get_var('cmd');
        die("<script>var x = screen.width/2 - 450/2; var y = screen.height/2 - 500/2; window.open('{$base->kcfg['url']}login.php?mod=mainlogin&submod=".$submod."&subcmd=".$subcmd."&".MYSID."', 'blew', 'width=450, height=400,left='+x+',top='+y);</script>");
      }
      $tpl = $base->_get_tpl("bpjs/detail_idrg.html");
      //if($_SESSION['userdata']->pid == -1289) $tpl = $base->_get_tpl("bpjs/detail_idrg_admin.html");
      
      if($this->S['userdata']->pid != 1){
        // $tpl->assign('VDIS_ADM','none');
      }
      $regpid               = $this->get_var('regpid');
      $tpl->defineDynamicBlock(array('row_diagina', 'row_proina')); // update_ina_grouper

      //B: update_data_clinis_from_eclaim
      $tpl->defineDynamicBlock('row_kelahiran');
      //E: update_data_clinis_from_eclaim

      $kelas_rs             = 'KELAS '.$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='kelas_rs'");
      $kodetrans            = $base->dbGetOne("SELECT kode_trans FROM transaksi WHERE noreg = $regpid AND not_billed is true");
      $firm_bpjs            = $this->ifirm; // $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");
      $coder_nik            = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);
    $firm_bpjs            = $base->dbGetOne("select data from configs_rs where confname='ifirm_bpjs'");  
 
      $use_config_eklaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_config_eklaim' ");
      //if($this->S['userdata']->pid == 1) $use_config_eklaim = 't';

      $list_opsi_tambahan = $base->dbGetOne("SELECT list_opsi_tambahan FROM mapping_komponen_eklaim WHERE id_head = 1");
       if($list_opsi_tambahan){
        $arr_list_opsi_tambahan = unserialize($list_opsi_tambahan);
      }
      if($arr_list_opsi_tambahan['31']['and']['bill_patient_row.base_id'] != '') {
          $val_id = $arr_list_opsi_tambahan['31']['and']['bill_patient_row.base_id'];
          $val_id = substr($val_id, 0,-1);
        }

//        echo $val_id;

      //if($this->S['userdata']->pid == 1) $use_config_eklaim = t;

      if($use_config_eklaim != 't'){
        $sql_old = "SELECT x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,b.date_birth,
                    b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
                    date (b.date_birth) as tanggal_lahir,date (a.reg_date) as tanggal_masuk,date (a.discharge_date) as tanggal_keluar,
                    (CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.ifirm_name,
                    to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
                    to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
                   (CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE (j.weight)::varchar END) as weight,
                   (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
                       ELSE  (date(a.discharge_date) - date(a.reg_date)+1 ) END) as los,
                   -- (CASE WHEN l.dijamin_sejumlah_uang > 0 
                   --   THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) 
                    k.allbill as dijamin,
                    to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
                    y.nama_tarif,b.old_rm,

                  -- ( CASE WHEN coalesce(tarif_rs_bedah,NULL) IS NOT NULL THEN tarif_rs_bedah  ELSE (COALESCE(bedah,0))+(COALESCE(peralatan,0))  END ) as tarif_rs_bedah,
                  ( CASE WHEN coalesce(tarif_rs_bedah,NULL) IS NOT NULL THEN tarif_rs_bedah  ELSE bedah  END ) as tarif_rs_bedah,
                  -- ( CASE WHEN coalesce(tarif_rs_non_bedah,NULL) IS NOT NULL THEN tarif_rs_non_bedah  ELSE nonbedah  END ) as tarif_rs_non_bedah,
                  ( CASE WHEN coalesce(tarif_rs_non_bedah,NULL) IS NOT NULL THEN tarif_rs_non_bedah  ELSE 0  END ) as tarif_rs_non_bedah,
                  ( CASE WHEN coalesce(tarif_rs_konsultasi,NULL) IS NOT NULL THEN tarif_rs_konsultasi  ELSE konsul  END ) as tarif_rs_konsultasi,
                  ( CASE WHEN coalesce(tarif_rs_penunjang,NULL) IS NOT NULL THEN tarif_rs_penunjang  ELSE penunjang  END ) as tarif_rs_penunjang,
      --( CASE WHEN coalesce(tarif_rs_penunjang,NULL) IS NOT NULL THEN tarif_rs_penunjang  ELSE tarif_rs_penunjang  END ) as tarif_rs_penunjang,
                  ( CASE WHEN coalesce(tarif_rs_obat,NULL) IS NOT NULL THEN tarif_rs_obat  ELSE obat  END ) as tarif_rs_obat,
                  ( CASE WHEN coalesce(tarif_rs_obat_kemoterapi,NULL) IS NOT NULL THEN tarif_rs_obat_kemoterapi  ELSE obat_kemoterapi  END ) as tarif_rs_obat_kemoterapi,
                  ( CASE WHEN coalesce(tarif_rs_obat_kronis,NULL) IS NOT NULL THEN tarif_rs_obat_kronis  ELSE obat_kronis  END ) as tarif_rs_obat_kronis,
      ( CASE WHEN coalesce(tarif_rs_keperawatan,NULL) IS NOT NULL THEN tarif_rs_keperawatan ELSE keperawatan END ) as tarif_rs_keperawatan,
                  --( CASE WHEN (coalesce(tarif_rs_keperawatan,0)+coalesce(tarif_rs_penunjang,0)) <> 0 THEN (tarif_rs_keperawatan)  ELSE (keperawatan+penunjang) END ) as tarif_rs_keperawatan,
                  ( CASE WHEN coalesce(tarif_rs_laboratorium,NULL) IS NOT NULL THEN tarif_rs_laboratorium  ELSE laboratorium END ) as tarif_rs_laboratorium,
                  ( CASE WHEN coalesce(tarif_rs_sewa_alat,NULL) IS NOT NULL THEN tarif_rs_sewa_alat  ELSE peralatan END ) as tarif_rs_sewa_alat,
      --( CASE WHEN coalesce(tarif_rs_sewa_alat,NULL) IS NOT NULL THEN tarif_rs_sewa_alat  ELSE 0 END ) as tarif_rs_sewa_alat,
                  ( CASE WHEN coalesce(tarif_rs_bmhp,NULL) IS NOT NULL THEN tarif_rs_bmhp  ELSE bmhp END ) as tarif_rs_bmhp,
                  ( CASE WHEN coalesce(tarif_rs_radiologi,NULL) IS NOT NULL THEN tarif_rs_radiologi  ELSE radiologi END ) as tarif_rs_radiologi,
                  ( CASE WHEN coalesce(tarif_rs_kamar,NULL) IS NOT NULL THEN tarif_rs_kamar  ELSE COALESCE(kamar,0) + COALESCE(nonbedah,0) END ) as tarif_rs_kamar,
                  ( CASE WHEN coalesce(tarif_rs_alkes,NULL) IS NOT NULL THEN tarif_rs_alkes  ELSE alkes  END ) as tarif_rs_alkes,
                  ( CASE WHEN coalesce(tarif_rs_rehabilitasi,NULL) IS NOT NULL THEN  tarif_rs_rehabilitasi  ELSE rehab END ) as tarif_rs_rehabilitasi,
                  ( CASE WHEN coalesce(tarif_rs_rawat_intensif,NULL) IS NOT NULL THEN tarif_rs_rawat_intensif  ELSE intensif END ) as tarif_rs_rawat_intensif,
                  ( CASE WHEN coalesce(tarif_rs_pelayanan_darah,NULL) IS NOT NULL THEN tarif_rs_pelayanan_darah  ELSE darah  END ) as tarif_rs_pelayanan_darah,
      (tarif_rs_penunjang) as tarif_rs_penunjang_ori , penunjang as penunjang_ori

      , a.current_dept_nr,x.dializer_single_use,x.totpercendializer,x.percendializer,x.upgrade_class_payor,x.kantong_darah--update_5.8.3b#1
        , x.is_ventilator,x.tglintubasi,x.tglekstubasi--update_5.8.3b#1venti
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
                    LEFT JOIN (
                        SELECT 
                        --SUM(CASE WHEN bphid=3 AND is_konsul <> 't' AND b.tdkcode NOT IN ('TP070', 'TP067', 'TP068', 'TP069') THEN potongan ELSE 0 END) as nonbedah,
        --0 as nonbedah,
                         SUM(CASE WHEN bphid IN (1,24) THEN potongan ELSE 0 END) as nonbedah,
                        --(SUM(CASE WHEN is_konsul <> 't' AND b.tdkcode IN ('TP070', 'TP067', 'TP068', 'TP069') THEN potongan ELSE 0 END) + SUM(CASE WHEN bphid=3 AND is_konsul <> 't' AND b.tdkcode NOT IN ('TP070', 'TP067', 'TP068', 'TP069') THEN potongan ELSE 0 END))
                         SUM(CASE WHEN bphid IN (3) AND b.is_konsul IS NOT TRUE THEN potongan ELSE 0 END) as keperawatan,
                         SUM(CASE WHEN ((a.bphid =8) or (b.is_konsul='t' AND a.bphid = 3)) THEN potongan ELSE 0 END) as konsul,
              a.regpid
                        FROM bill_patient_row a
                             LEFT JOIN poly_tdk_list b ON (a.base_id = b.ptiid)
                        WHERE a.regpid = {$regpid} AND
  --                            is_konsul <> 't' AND
                              a.bphid IN (1,24,3,8)
                        GROUP BY a.regpid
                    ) t_nbedah ON (t_nbedah.regpid=a.regpid)

                    LEFT JOIN (
                        SELECT 
                        SUM(CASE WHEN ((a.bphid=5) or a.bphid_assign=5) THEN potongan ELSE 0 END) as radiologi,
                        SUM(CASE WHEN ((a.bphid=4) or a.bphid_assign=4) THEN potongan ELSE 0 END) as laboratorium,
                        SUM(CASE WHEN a.bphid=48 THEN potongan ELSE 0 END) as rehab,
              SUM(CASE
                         -- WHEN (a.bphid IN (49,42,26,1,24,14) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN potongan
                         -- note hapus biaya tindakan kamar bersalin karena sudah ada di prosedur bedah
        WHEN (a.bphid IN (49,42,26) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN potongan
                      WHEN (a.bphid IN (17) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN potongan
                      ELSE 0 END) as penunjang,
              SUM(CASE WHEN (a.bphid IN (7) AND a.hcid NOT IN (9,10,8,12))  THEN potongan ELSE 0 END) as kamar,
              SUM(CASE WHEN a.bphid IN (7) AND a.hcid IN (9,10,8,12)  THEN potongan ELSE 0 END) as intensif,
              SUM(CASE WHEN a.bphid IN (33)  THEN potongan ELSE 0 END) as darah,
                        SUM(CASE WHEN a.bphid IN (16,30) AND mb.kel_brg<>'ALAT KESEHATAN' AND mb.is_bpjs IS NOT TRUE THEN potongan ELSE 0 END) as obat,
                        SUM(CASE WHEN a.bphid IN (16,30) AND mb.kel_brg='ALAT KESEHATAN' AND mb.is_bpjs IS NOT TRUE THEN potongan ELSE 0 END) as alkes,
                        SUM(CASE WHEN a.bphid IN (2)  THEN potongan ELSE 0 END) as peralatan,
                        -- note tambah biaya alat operasi
                        SUM(CASE WHEN a.bphid IN (9,10,11,12,29,14)  THEN potongan ELSE 0 END) as bedah,
                        SUM(CASE WHEN a.bphid IN (40)  AND mb.is_bpjs IS NOT TRUE THEN potongan ELSE 0 END) as bmhp,
                        SUM(CASE WHEN a.bphid IN (16,30,40) AND mb.is_bpjs IS TRUE THEN potongan ELSE 0 END) as obat_kemoterapi,
                        SUM(0) as obat_kronis, --Inpo Mang AMad.. nol kan saja dulu.. biar ntar dikantor dikupas tuntas na :D
                        a.regpid
                        FROM bill_patient_row a
                        LEFT JOIN mst_barang mb on (a.base_id=mb.mbid)
                        LEFT JOIN equipment eq on (a.base_id=eq.eqid)
                        WHERE a.regpid = {$regpid} AND
                              (a.bphid IN (2,4,5,16,20,30,10,11,12,29,9,48,49,42,26,1,24,33,40,7,33,14,17))
                        GROUP BY a.regpid
                    ) t_tarif ON (t_tarif.regpid=a.regpid)
                WHERE  a.regpid={$regpid}
                ";
		  $sql = "SELECT (CASE WHEN a.discharge_date is not null THEN (date(a.discharge_date)-date(b.date_birth)) ELSE (date(now())-date(b.date_birth)) END) as umur_baru,x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,b.date_birth,
            b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
            date (b.date_birth) as tanggal_lahir,date (a.reg_date) as tanggal_masuk,a.reg_date as tanggal_masuk1,date (a.discharge_date) as tanggal_keluar,a.discharge_date as tanggal_keluar1,
            (CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.ifirm_name,
            to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
            to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
          (CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE j.weight::varchar END) as weight,
          (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1
              ELSE  (date(a.discharge_date) - date(a.reg_date)+1 ) END) as los,
          (CASE WHEN l.dijamin_sejumlah_uang > 0
            THEN l.dijamin_sejumlah_uang ELSE k.dijamin END)+
            COALESCE((SELECt bx.amount 
            FROM bill_patient_payment bx
            LEFT JOIN bill_patient cz ON cz.bpid=bx.bpid
            WHERE a.regpid=cz.regpid AND bx.pay_type=3 AND bx.ifirm_id=18155),0) as dijamin,
            to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
            y.nama_tarif,b.old_rm,

            /*( CASE WHEN coalesce(tarif_rs_bedah,0) <> 0 THEN tarif_rs_bedah  ELSE bedah  END ) as tarif_rs_bedah,
            ( CASE WHEN coalesce(tarif_rs_non_bedah,0) <> 0 THEN tarif_rs_non_bedah  ELSE nonbedah  END ) as tarif_rs_non_bedah,
            ( CASE WHEN coalesce(tarif_rs_konsultasi,0) <> 0 THEN tarif_rs_konsultasi  ELSE konsul  END ) as tarif_rs_konsultasi,
            ( CASE WHEN coalesce(tarif_rs_penunjang,0) <> 0 THEN tarif_rs_penunjang  ELSE penunjang  END ) as tarif_rs_penunjang,
            ( CASE WHEN coalesce(tarif_rs_obat,0) <> 0 THEN tarif_rs_obat  ELSE obat  END ) as tarif_rs_obat,
            ( CASE WHEN coalesce(tarif_rs_keperawatan,0) <> 0 THEN tarif_rs_keperawatan  ELSE keperawatan END ) as tarif_rs_keperawatan,
            ( CASE WHEN coalesce(tarif_rs_laboratorium,0) <> 0 THEN tarif_rs_laboratorium  ELSE laboratorium END ) as tarif_rs_laboratorium,
            ( CASE WHEN coalesce(tarif_rs_sewa_alat,0) <> 0 THEN tarif_rs_sewa_alat  ELSE peralatan END ) as tarif_rs_sewa_alat,
            ( CASE WHEN coalesce(tarif_rs_bmhp,0) <> 0 THEN tarif_rs_bmhp  ELSE bmhp END ) as tarif_rs_bmhp,
            ( CASE WHEN coalesce(tarif_rs_radiologi,0) <> 0 THEN tarif_rs_radiologi  ELSE radiologi END ) as tarif_rs_radiologi,
            ( CASE WHEN coalesce(tarif_rs_kamar,0) <> 0 THEN tarif_rs_kamar  ELSE kamar END ) as tarif_rs_kamar,
            ( CASE WHEN coalesce(tarif_rs_alkes,0) <> 0 THEN tarif_rs_alkes  ELSE alkes  END ) as tarif_rs_alkes,
            ( CASE WHEN coalesce(tarif_rs_rehabilitasi,0) <> 0 THEN  tarif_rs_rehabilitasi  ELSE rehab END ) as tarif_rs_rehabilitasi,
            ( CASE WHEN coalesce(tarif_rs_rawat_intensif,0) <> 0 THEN tarif_rs_rawat_intensif  ELSE intensif END ) as tarif_rs_rawat_intensif,
            ( CASE WHEN coalesce(tarif_rs_pelayanan_darah,0) <> 0 THEN tarif_rs_pelayanan_darah  ELSE darah  END ) as tarif_rs_pelayanan_darah*/

            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_bedah  ELSE bedah  END ) as tarif_rs_bedah,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_non_bedah  ELSE nonbedah  END ) as tarif_rs_non_bedah,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_konsultasi  ELSE konsul  END ) as tarif_rs_konsultasi,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_penunjang  ELSE penunjang  END ) as tarif_rs_penunjang,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_obat  ELSE obat  END ) as tarif_rs_obat,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_keperawatan  ELSE keperawatan END ) as tarif_rs_keperawatan,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_laboratorium  ELSE laboratorium END ) as tarif_rs_laboratorium,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_sewa_alat  ELSE peralatan END ) as tarif_rs_sewa_alat,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_bmhp  ELSE bmhp END ) as tarif_rs_bmhp,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_radiologi  ELSE radiologi END ) as tarif_rs_radiologi,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_kamar  ELSE kamar END ) as tarif_rs_kamar,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_alkes  ELSE alkes  END ) as tarif_rs_alkes,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_rehabilitasi  ELSE rehab END ) as tarif_rs_rehabilitasi,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_rawat_intensif  ELSE intensif END ) as tarif_rs_rawat_intensif,
            ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_pelayanan_darah  ELSE darah  END ) as tarif_rs_pelayanan_darah,
	    ( CASE WHEN x.hcbgid IS NOT NULL THEN x.tarif_rs_pelayanan_darah  ELSE 
            (SELECt bx.amount 
            FROM bill_patient_payment bx
            LEFT JOIN bill_patient cz ON cz.bpid=bx.bpid
            WHERE a.regpid=cz.regpid AND bx.pay_type=3 AND bx.ifirm_id=18155)  END ) as tarif_rs_obat_kronis
            /*bedah as tarif_rs_bedah,
nonbedah as tarif_rs_non_bedah,
konsul as tarif_rs_konsultasi,
penunjang as tarif_rs_penunjang,
obat as tarif_rs_obat,
keperawatan as tarif_rs_keperawatan,
laboratorium as tarif_rs_laboratorium,
peralatan as tarif_rs_sewa_alat,
bmhp as tarif_rs_bmhp,
radiologi as tarif_rs_radiologi,
kamar as tarif_rs_kamar,
alkes as tarif_rs_alkes,
rehab as tarif_rs_rehabilitasi,
intensif as tarif_rs_rawat_intensif,
darah as tarif_rs_pelayanan_darah*/
				-- B: changelog_20221221_20230106_sitb
                                , hcs.nomor_register_sitb, hcs.detail as detail_resp_sitb, hcs.status as status_sitb
                                -- E: changelog_20221221_20230106_sitb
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
                              WHERE regpid=$regpid
                                  GROUP BY regpid
                          ) k ON (a.regpid=k.regpid)
              LEFT JOIN (
                    SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                              FROM bill_patient aa
                                  LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)
                                  WHERE bb.pay_type=3 AND ifirm_id=$firm_bpjs AND regpid=$regpid
                                  GROUP BY regpid, bb.ifirm_id
                          ) l ON (a.regpid=l.regpid)
              LEFT JOIN (
                    SELECT SUM(bb.amount) AS wajib_bayar,aa.regpid
                              FROM bill_patient aa
                                  LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)
                                  WHERE bb.pay_type=1 AND regpid=$regpid
                                  GROUP BY regpid
                          ) m ON (a.regpid=m.regpid)
              LEFT JOIN mom_child n ON (a.regpid=n.child_regpid)
              LEFT JOIN eclaim_jenis_tarif y ON (x.kode_tarif=y.kode_tarif)
			       -- B: changelog_20221221_20230106_sitb
                                LEFT JOIN history_cbg_sitb hcs ON (a.regpid = hcs.regpid AND is_use IS TRUE AND hcs.tipe_send = 'sitb_validate')
                                -- E: changelog_20221221_20230106_sitb
              LEFT JOIN (
                  SELECT
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN bphid IN (3,42) AND is_konsul <> 't' AND lower(b.tdkname) NOT LIKE '%usg%' AND lower(b.tdkname) NOT LIKE '%treadmill%' AND b.tdkcode NOT IN ('TP070', 'TP067', 'TP068', 'TP069') THEN (amount+potongan) WHEN bphid IN (31) and a.paket_id IN ($val_id) THEN amount+potongan ELSE 0 END) ELSE (CASE WHEN bphid IN (3,42) AND is_konsul <> 't' AND lower(b.tdkname) NOT LIKE '%usg%' AND lower(b.tdkname) NOT LIKE '%treadmill%' AND b.tdkcode NOT IN ('TP070', 'TP067', 'TP068', 'TP069') THEN potongan WHEN bphid IN (31)  and a.paket_id IN ($val_id)  THEN potongan ELSE 0 END) END) as nonbedah,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN is_konsul <> 't' AND b.tdkcode IN ('TP070', 'TP067', 'TP068', 'TP069') THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN is_konsul <> 't' AND b.tdkcode IN ('TP070', 'TP067', 'TP068', 'TP069') THEN potongan ELSE 0 END) END) as keperawatan,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN ((a.bphid =8) or (b.is_konsul='t')) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN ((a.bphid =8) or (b.is_konsul='t')) THEN potongan ELSE 0 END) END) as konsul,
                    a.regpid
                  FROM bill_patient_row a
                      LEFT JOIN regpatient r ON r.regpid=a.regpid
                      LEFT JOIN poly_tdk_list b ON (a.base_id = b.ptiid)
                  WHERE a.regpid = {$regpid} AND
          --                            is_konsul <> 't' AND
                        a.bphid IN (3,8,42,31)
                  GROUP BY a.regpid
              ) t_nbedah ON (t_nbedah.regpid=a.regpid)

              LEFT JOIN (
                  SELECT
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN ((a.bphid=5) or a.bphid_assign=5) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN ((a.bphid=5) or a.bphid_assign=5) THEN potongan ELSE 0 END) END) as radiologi,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN ((a.bphid=4) or a.bphid_assign=4) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN ((a.bphid=4) or a.bphid_assign=4) THEN potongan ELSE 0 END) END) as laboratorium,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid=48 THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid=48 THEN potongan ELSE 0 END) END) as rehab,
                    SUM(CASE
                        WHEN (a.bphid IN (24) AND (coalesce(a.bphid_assign,0) not in (4,5)) AND a.bphid_type not in (-1) ) OR (a.bphid IN (49,26,1) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN (CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (24) AND (coalesce(a.bphid_assign,0) not in (4,5)) AND a.bphid_type not in (-1) ) OR (a.bphid IN (49,26,1) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (24) AND (coalesce(a.bphid_assign,0) not in (4,5)) AND a.bphid_type not in (-1) ) OR (a.bphid IN (49,26,1) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN potongan ELSE 0 END) END)
                        WHEN (a.bphid IN (17) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN (CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (17) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (17) AND (coalesce(a.bphid_assign,0) not in (4,5))) THEN potongan ELSE 0 END) END)
                        WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%usg%') THEN (CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%usg%') THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%usg%') THEN potongan ELSE 0 END) END)
                        WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%treadmill%') THEN (CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%treadmill%') THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (3) AND lower(b.tdkname) LIKE '%treadmill%') THEN potongan ELSE 0 END) END)
                        ELSE 0 END
                    ) as penunjang,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (24) AND (coalesce(a.bphid_assign,0) not in (4,5)) AND a.bphid_type=-1 ) OR (a.bphid IN (7,15) AND a.hcid NOT IN (9,10,8,12)) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (24) AND (coalesce(a.bphid_assign,0) not in (4,5)) AND a.bphid_type=-1 ) OR (a.bphid IN (7,15) AND a.hcid NOT IN (9,10,8,12)) THEN potongan ELSE 0 END) END) as kamar,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (7) AND a.hcid IN (9,10,8,12) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (7) AND a.hcid IN (9,10,8,12) THEN potongan ELSE 0 END) END) as intensif,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (33) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (33) THEN potongan ELSE 0 END) END) as darah,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (16,30) AND mb.kel_brg='OBAT') OR (a.bphid=29 AND mb.kel_brg='OBAT') THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (16,30) AND mb.kel_brg='OBAT') OR (a.bphid=29 AND mb.kel_brg='OBAT') THEN potongan ELSE 0 END) END) as obat,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid=29 AND mb.kel_brg in ('ALKES','ALAT BEBAS')) OR (a.bphid IN (16,30) AND mb.kel_brg='ALKES') THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid=29 AND mb.kel_brg in ('ALKES','ALAT BEBAS')) OR (a.bphid IN (16,30) AND mb.kel_brg='ALKES') THEN potongan ELSE 0 END) END) as alkes,
                    --SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (2) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (2) THEN potongan ELSE 0 END) END) as peralatan,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (2,12) AND a.base_id!=1038 THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (2,12) AND a.base_id!=1038 THEN potongan ELSE 0 END) END) as peralatan,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (9,10,11,14) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (9,10,11,14) THEN potongan ELSE 0 END) END) as bedah,
                    --SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN a.bphid IN (40) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN a.bphid IN (40) THEN potongan ELSE 0 END) END) as bmhp,
                    SUM(CASE WHEN r.ins_pay_type = 1 THEN (CASE WHEN (a.bphid IN (40)) OR (a.bphid IN (2) AND a.base_id=1038) THEN (amount+potongan) ELSE 0 END) ELSE (CASE WHEN (a.bphid IN (40)) OR (a.bphid IN (2) AND a.base_id=1038) THEN potongan ELSE 0 END) END) as bmhp,
                    a.regpid
                  FROM bill_patient_row a
                  LEFT JOIN regpatient r ON r.regpid=a.regpid
                  LEFT JOIN poly_tdk_list b ON (a.base_id = b.ptiid)
                  LEFT JOIN mst_barang mb on (a.base_id=mb.mbid)
                  LEFT JOIN equipment eq on (a.base_id=eq.eqid)
                  WHERE a.regpid = {$regpid} AND
                        (a.bphid IN (2,3,4,5,16,20,30,10,11,12,29,9,48,49,26,1,24,33,40,7,33,14,17,15))
                  GROUP BY a.regpid
              ) t_tarif ON (t_tarif.regpid=a.regpid)
          WHERE  a.regpid={$regpid}
          ";
	$tpl->assign(array(
        'nonbedahdetail'=>'',
        'bedahdetail'=>'',
        'konsuldetail'=>'',
        't_ahlidetail'=>'',
        'keperawatandetail'=>'',
        'penunjangdetail'=>'',
        'raddetail'=>'',
        'labdetail'=>'',
        'darahdetail'=>'',
        'rehabdetail'=>'',
        'kamardetail'=>'',
        'intensifdetail'=>'',
        'obatdetail'=>'',
        'obat_kemoterapidetail'=>'',
        'obat_kronisdetail'=>'',
        'alkesdetail'=>'',
        'bmhpdetail'=>'',
        'alatdetail'=>'',
        ));

      }
      else //Jika Menggunakan Configs
      {
        $rs_conf = $base->dbQuery("SELECT * FROM mapping_komponen_eklaim");
        while (!$rs_conf->EOF) {
          $data_conf[$rs_conf->fields['id_head']]['list_bphid'] = $rs_conf->fields['list_bphid'];
          $data_conf[$rs_conf->fields['id_head']]['list_is_all'] = $rs_conf->fields['list_is_all'];
          $data_conf[$rs_conf->fields['id_head']]['list_opsi_tambahan'] = $rs_conf->fields['list_opsi_tambahan'];
          if($rs_conf->fields['list_bphid']){
            $arr_list_is_all = unserialize($rs_conf->fields['list_is_all']);
            $arr_list_opsi_tambahan = unserialize($rs_conf->fields['list_opsi_tambahan']);
            $arr_list_bphid = explode(",", $rs_conf->fields['list_bphid']);
            foreach ($arr_list_bphid as $k => $bphid) {
              $ada_or = $ada_and = 0;
                       //karena mappingnya
                      $add_or = ''; 
                      if($rs_conf->fields['id_head'] == 1 and $bphid == 3){
                            $add_or = " AND base_id not in (21640,20773,22652,22726,20919,21723,21723,22045,21859) ";
                      }

                  if($rs_conf->fields['id_head'] == 18 and $bphid == 2){
                            $add_or = " AND base_id not in (1404,1332,1314,1449,1698,1686,1406,1402,1453,1395,1396,1397,1398,1399,1400,1394,1401,1403,1341,1343,1706,1342,1899,1407,1442,1333,1315,1444,2007,1422,1417,1419,1420,1421,2006,1423,1424,1472,1473,1466,1471,1467,1468,1469,1470,1323,1335,1317,1351,1352,1356,1355,1357) ";
                      }

                      if($rs_conf->fields['id_head'] == 10){
                           $add_or = " AND base_id not in (22101,21907)";
                      }

                      if($rs_conf->fields['id_head'] == 8){
                            $add_or = " AND base_id NOT IN (21640,20950,21028,22045)";
                      }
                      

              // if($rs_conf->fields['id_head'] == 6){
                $addQuery[$rs_conf->fields['id_head']] .= " (bill_patient_row.bphid = {$bphid} $add_or ";
                if($arr_list_is_all[$bphid] == 't'){

                }
                //B: Untuk Clause "AND"
                if(is_array($arr_list_opsi_tambahan[$bphid]['and'])){
                  foreach ($arr_list_opsi_tambahan[$bphid]['and'] as $field => $value) {
                    if($value != ''){
                      $ada_and = 1;
                      if(($bphid == 16 || $bphid == 29 || $bphid == 30 || $bphid == 40) && strlen($value) > 1){
                        //B: Hardcode rubah id karena id na text :D
                        $value = substr($value, 0, -1);
                        $value = str_replace("QAZ", "(", $value);
                        $value = str_replace("WSX", ")", $value);
                        $value = str_replace("RFV", " ", $value);
                        $value = str_replace("TGB", "&", $value);
                        $value = str_replace("YHN", "/", $value);
                        $arr_value = explode(",", $value);
                        $value = "";
                        foreach ($arr_value as $k => $kate) {
                          $value .= "'".$kate."',";
                        }
                        //E: Hardcode rubah id karena id na text :D
                      }

                      if($value == 't'){
                        $addQuery_opsi_and[$rs_conf->fields['id_head']] .= " AND ".$field." IS TRUE ";
                      }elseif($value == 'f'){
                        $addQuery_opsi_and[$rs_conf->fields['id_head']] .= " AND ".$field." IS NOT TRUE ";
                      }elseif($value == 'self'){
                        $addQuery_opsi_and[$rs_conf->fields['id_head']] .= " AND ".$field." = ".$bphid;
                      }elseif($value == 'not_self'){
                        $addQuery_opsi_and[$rs_conf->fields['id_head']] .= " AND ".$field." <> ".$bphid;
                      }else{
                        $addQuery_opsi_and[$rs_conf->fields['id_head']] .= " AND ".$field." IN (".substr($value, 0, -1).") ";
                      }

                                         }
                  }
                }
                if($ada_and == 1)
                  $addQuery[$rs_conf->fields['id_head']] .= " AND ( (1=1 {$addQuery_opsi_and[$rs_conf->fields['id_head']]}) ";
                //E: Untuk Clause "AND"

                //B: Untuk Clause "OR"
                if(is_array($arr_list_opsi_tambahan[$bphid]['or'])){
                  foreach ($arr_list_opsi_tambahan[$bphid]['or'] as $field => $value) {
                    if($value != ''){
                      $ada_or = 1;
                      if(($bphid == 16 || $bphid == 29 || $bphid == 30 || $bphid == 40) && strlen($value) > 1){
                        //B: Hardcode rubah id karena id na text :D
                        $value = substr($value, 0, -1);
                        $value = str_replace("QAZ", "(", $value);
                        $value = str_replace("WSX", ")", $value);
                        $value = str_replace("RFV", " ", $value);
                        $value = str_replace("TGB", "&", $value);
                        $value = str_replace("YHN", "/", $value);
                        $arr_value = explode(",", $value);
                        $value = "";
                        foreach ($arr_value as $k => $kate) {
                          $value .= "'".$kate."',";
                        }
                        //E: Hardcode rubah id karena id na text :D
                      }

                      if($value == 't'){
                        $addQuery_opsi_or[$rs_conf->fields['id_head']] .= $field." IS TRUE OR";
                      }elseif($value == 'f'){
                        $addQuery_opsi_or[$rs_conf->fields['id_head']] .= $field." IS NOT TRUE OR";
                      }elseif($value == 'self'){
                        $addQuery_opsi_or[$rs_conf->fields['id_head']] .= $field." = ".$bphid." OR";
                        
                      }elseif($value == 'not_self'){
                        $addQuery_opsi_or[$rs_conf->fields['id_head']] .= $field." <> ".$bphid." OR";
                      }else{
                        $addQuery_opsi_or[$rs_conf->fields['id_head']] .= $field." IN (".substr($value, 0, -1).") OR";
                      }
                    }
                  }
                }
                if($ada_or == 1){

                  $addQuery_opsi_or[$rs_conf->fields['id_head']] = substr($addQuery_opsi_or[$rs_conf->fields['id_head']], 0, -2);
                  $addQuery[$rs_conf->fields['id_head']] .= " OR ". $addQuery_opsi_or[$rs_conf->fields['id_head']];
                  if($ada_and == 1) $addQuery[$rs_conf->fields['id_head']] .= " )";
                }

                if($ada_and == 1){
                  $addQuery[$rs_conf->fields['id_head']] .= " )"; 
                }
                //E: Untuk Clause "OR"
                
              $addQuery[$rs_conf->fields['id_head']] .= " ) OR";
            }
            if($addQuery[$rs_conf->fields['id_head']]) $addQuery[$rs_conf->fields['id_head']] = substr($addQuery[$rs_conf->fields['id_head']], 0,-2);
          }
          $rs_conf->moveNext();
        }

        //B: ID nya di hardcode karna ini mah ga ada master nya :D
        $data_head[1] = 'Prosedur Non Bedah';
        $data_head[2] = 'Prosedur Bedah';
        $data_head[3] = 'Konsultasi';
        $data_head[4] = 'Tenaga Ahli';
        $data_head[5] = 'Keperawatan';
        $data_head[6] = 'Penunjang';
        $data_head[7] = 'Radiologi';
        $data_head[8] = 'Laboratorium';
        $data_head[9] = 'Pelayanan Darah';
        $data_head[10] = 'Rehabilitasi';
        $data_head[11] = 'Kamar / Akomodasi';
        $data_head[12] = 'Rawat Intensif';
        $data_head[13] = 'Obat';
        $data_head[14] = 'Obat Kemoterapi';
        $data_head[15] = 'Obat Kronis';
        $data_head[16] = 'Alkes';
        $data_head[17] = 'BMHP';
        $data_head[18] = 'Sewa Alat';
        foreach ($data_head as $k_head => $v_head) {
          if(!$addQuery[$k_head]) $addQuery[$k_head] = " 1=2 ";
        }
        //E: ID nya di hardcode karna ini mah ga ada master nya :D

        $harga_conf[1] = $harga_conf[2] = $harga_conf[3] = $harga_conf[4] = $harga_conf[5] = $harga_conf[6] = $harga_conf[7] = $harga_conf[8] = $harga_conf[9] = $harga_conf[10] = $harga_conf[11] = $harga_conf[12] = $harga_conf[13] = $harga_conf[14] = $harga_conf[15] = $harga_conf[16] = $harga_conf[17] = $harga_conf[18] = 0;

        $addQueryOpt3 = " OR (bill_patient_row.bphid = 48   AND ( (1=1 AND bill_patient_row.base_id IN (22101) )  ) )";
        $addQueryOpt11 = " OR (bill_patient_row.bphid = 48   AND ( (1=1 AND bill_patient_row.base_id IN (21907) )  ) )";

        $sql_harga = "SELECT bill_patient_header.hdrname,
                    SUM(CASE WHEN ({$addQuery[1]}) THEN bill_patient_row.potongan ELSE 0 END) as nonbedah,
                    SUM(CASE WHEN ({$addQuery[2]}) THEN bill_patient_row.potongan ELSE 0 END) as bedah,
                    SUM(CASE WHEN ({$addQuery[3]}) {$addQueryOpt3} THEN bill_patient_row.potongan ELSE 0 END) as konsul,
                    SUM(CASE WHEN ({$addQuery[4]}) THEN bill_patient_row.potongan ELSE 0 END) as t_ahli,
                    SUM(CASE WHEN ({$addQuery[5]}) THEN bill_patient_row.potongan ELSE 0 END) as keperawatan,
                    SUM(CASE WHEN ({$addQuery[6]}) THEN bill_patient_row.potongan ELSE 0 END) as penunjang,
                    SUM(CASE WHEN ({$addQuery[7]}) THEN bill_patient_row.potongan ELSE 0 END) as rad,
                    SUM(CASE WHEN ({$addQuery[8]}) THEN bill_patient_row.potongan ELSE 0 END) as lab,
                    SUM(CASE WHEN ({$addQuery[9]}) THEN bill_patient_row.potongan ELSE 0 END) as darah,
                    SUM(CASE WHEN ({$addQuery[10]}) THEN bill_patient_row.potongan ELSE 0 END) as rehab,
                    SUM(CASE WHEN ({$addQuery[11]}) {$addQueryOpt11} THEN bill_patient_row.potongan ELSE 0 END) as kamar,
                    SUM(CASE WHEN ({$addQuery[12]}) THEN bill_patient_row.potongan ELSE 0 END) as intensif,
                    SUM(CASE WHEN ({$addQuery[13]}) THEN bill_patient_row.potongan ELSE 0 END) as obat,
                    SUM(CASE WHEN ({$addQuery[14]}) THEN bill_patient_row.potongan ELSE 0 END) as obat_kemoterapi,
                    SUM(CASE WHEN ({$addQuery[15]}) THEN bill_patient_row.potongan ELSE 0 END) as obat_kronis,
                    SUM(CASE WHEN ({$addQuery[16]}) THEN bill_patient_row.potongan ELSE 0 END) as alkes,
                    SUM(CASE WHEN ({$addQuery[17]}) THEN bill_patient_row.potongan ELSE 0 END) as bmhp,
                    SUM(CASE WHEN ({$addQuery[18]}) THEN bill_patient_row.potongan ELSE 0 END) as alat
                    FROM bill_patient_row
                    LEFT JOIN poly_tdk_list ON (poly_tdk_list.ptiid = bill_patient_row.base_id)
                    LEFT JOIN mst_barang ON (mst_barang.mbid = bill_patient_row.base_id)
                    LEFT JOIN equipment on (bill_patient_row.base_id=equipment.eqid)
		    LEFT JOIN bill_patient_header ON (bill_patient_header.bphid=bill_patient_row.bphid)
                    WHERE bill_patient_row.regpid = {$regpid}
		    GROUP BY bill_patient_header.hdrname";
        $rs_harga = $base->dbQuery($sql_harga);
	while (!$rs_harga->EOF)
      	{	
		$nonbedah+=$rs_harga->fields['nonbedah'];
		$bedah+=$rs_harga->fields['bedah'];
		$konsul+=$rs_harga->fields['konsul'];
		$t_ahli+=$rs_harga->fields['t_ahli'];
		$keperawatan+=$rs_harga->fields['keperawatan'];
		$penunjang+=$rs_harga->fields['penunjang'];
		$rad+=$rs_harga->fields['rad'];
		$lab+=$rs_harga->fields['lab'];
		$darah+=$rs_harga->fields['darah'];
		$rehab+=$rs_harga->fields['rehab'];
		$kamar+=$rs_harga->fields['kamar'];
		$intensif+=$rs_harga->fields['intensif'];
		$obat+=$rs_harga->fields['obat'];
		$obat_kemoterapi+=$rs_harga->fields['obat_kemoterapi'];
		$obat_kronis+=$rs_harga->fields['obat_kronis'];
		$alkes+=$rs_harga->fields['alkes'];
		$bmhp+=$rs_harga->fields['bmhp'];
		$alat+=$rs_harga->fields['alat'];
		if($rs_harga->fields['nonbedah']!=0){
			$arraydetail['nonbedahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['nonbedah'];
		}
		if($rs_harga->fields['bedah']!=0){
			$arraydetail['bedahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['bedah'];
		}
		if($rs_harga->fields['konsul']!=0){
			$arraydetail['konsuldetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['konsul'];
		}
		if($rs_harga->fields['t_ahli']!=0){
			$arraydetail['t_ahlidetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['t_ahli'];
		}
		if($rs_harga->fields['keperawatan']!=0){
			$arraydetail['keperawatandetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['keperawatan'];
		}
		if($rs_harga->fields['penunjang']!=0){
			$arraydetail['penunjangdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['penunjang'];
		}
		if($rs_harga->fields['rad']!=0){
			$arraydetail['raddetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['rad'];
		}
		if($rs_harga->fields['lab']!=0){
			$arraydetail['labdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['lab'];
		}
		if($rs_harga->fields['darah']!=0){
			$arraydetail['darahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['darah'];
		}
		if($rs_harga->fields['rehab']!=0){
			$arraydetail['rehabdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['rehab'];
		}
		if($rs_harga->fields['kamar']!=0){
			$arraydetail['kamardetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['kamar'];
		}
		if($rs_harga->fields['intensif']!=0){
			$arraydetail['intensifdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['intensif'];
		}
		if($rs_harga->fields['obat']!=0){
			$arraydetail['obatdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat'];
		}
		if($rs_harga->fields['obat_kemoterapi']!=0){
			$arraydetail['obat_kemoterapidetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat_kemoterapi'];
		}
		if($rs_harga->fields['obat_kronis']!=0){
			$arraydetail['obat_kronisdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat_kronis'];
		}
		if($rs_harga->fields['alkes']!=0){
			$arraydetail['alkesdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['alkes'];
		}
		if($rs_harga->fields['bmhp']!=0){
			$arraydetail['bmhpdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['bmhp'];
		}
		if($rs_harga->fields['alat']!=0){
			$arraydetail['alatdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['alat'];
		}
		$rs_harga->movenext();
	}
	//myprint_r($arraydetail);
	//if ($rs_harga->fields['nonbedah'] == 0 && $rs_harga->fields['bedah'] == 0 && $rs_harga->fields['konsul'] == 0 && $rs_harga->fields['t_ahli'] == 0 && $rs_harga->fields['keperawatan'] == 0 && $rs_harga->fields['penunjang'] == 0 && $rs_harga->fields['rad'] == 0 && $rs_harga->fields['lab'] == 0 && $rs_harga->fields['darah'] == 0 && $rs_harga->fields['rehab'] == 0 && $rs_harga->fields['kamar'] == 0 && $rs_harga->fields['intensif'] == 0 && $rs_harga->fields['obat'] == 0 && $rs_harga->fields['obat_kemoterapi'] == 0 && $rs_harga->fields['obat_kronis'] == 0 && $rs_harga->fields['alkes'] == 0 && $rs_harga->fields['bmhp'] == 0 && $rs_harga->fields['alat'] == 0) {
	if ($nonbedah == 0 && $bedah == 0 && $konsul == 0 && $t_ahli == 0 && $keperawatan == 0 && $penunjang == 0 && $rad == 0 && $lab == 0 && $darah == 0 && $rehab == 0 && $kamar == 0 && $intensif == 0 && $obat == 0 && $obat_kemoterapi == 0 && $obat_kronis == 0 && $alkes == 0 && $bmhp == 0 && $alat == 0) {
    $sql_harga = "SELECT bill_patient_header.hdrname,
                    SUM(CASE WHEN ({$addQuery[1]}) THEN bill_patient_row.amount ELSE 0 END) as nonbedah,
                    SUM(CASE WHEN ({$addQuery[2]}) THEN bill_patient_row.amount ELSE 0 END) as bedah,
                    SUM(CASE WHEN ({$addQuery[3]}) THEN bill_patient_row.amount ELSE 0 END) as konsul,
                    SUM(CASE WHEN ({$addQuery[4]}) THEN bill_patient_row.amount ELSE 0 END) as t_ahli,
                    SUM(CASE WHEN ({$addQuery[5]}) THEN bill_patient_row.amount ELSE 0 END) as keperawatan,
                    SUM(CASE WHEN ({$addQuery[6]}) THEN bill_patient_row.amount ELSE 0 END) as penunjang,
                    SUM(CASE WHEN ({$addQuery[7]}) THEN bill_patient_row.amount ELSE 0 END) as rad,
                    SUM(CASE WHEN ({$addQuery[8]}) THEN bill_patient_row.amount ELSE 0 END) as lab,
                    SUM(CASE WHEN ({$addQuery[9]}) THEN bill_patient_row.amount ELSE 0 END) as darah,
                    SUM(CASE WHEN ({$addQuery[10]}) THEN bill_patient_row.amount ELSE 0 END) as rehab,
                    SUM(CASE WHEN ({$addQuery[11]}) THEN bill_patient_row.amount ELSE 0 END) as kamar,
                    SUM(CASE WHEN ({$addQuery[12]}) THEN bill_patient_row.amount ELSE 0 END) as intensif,
                    SUM(CASE WHEN ({$addQuery[13]}) THEN bill_patient_row.amount ELSE 0 END) as obat,
                    SUM(CASE WHEN ({$addQuery[14]}) THEN bill_patient_row.amount ELSE 0 END) as obat_kemoterapi,
                    SUM(CASE WHEN ({$addQuery[15]}) THEN bill_patient_row.amount ELSE 0 END) as obat_kronis,
                    SUM(CASE WHEN ({$addQuery[16]}) THEN bill_patient_row.amount ELSE 0 END) as alkes,
                    SUM(CASE WHEN ({$addQuery[17]}) THEN bill_patient_row.amount ELSE 0 END) as bmhp,
                    SUM(CASE WHEN ({$addQuery[18]}) THEN bill_patient_row.amount ELSE 0 END) as alat
                    FROM bill_patient_row
                    LEFT JOIN poly_tdk_list ON (poly_tdk_list.ptiid = bill_patient_row.base_id)
                    LEFT JOIN mst_barang ON (mst_barang.mbid = bill_patient_row.base_id)
                    LEFT JOIN equipment on (bill_patient_row.base_id=equipment.eqid)
		    LEFT JOIN bill_patient_header ON (bill_patient_header.bphid=bill_patient_row.bphid)
                    WHERE bill_patient_row.regpid = {$regpid}
                    AND COALESCE(status_obat,0) = 0 --tid_130579 budi medika ngga ngitung kronis di eklaim nya
		    GROUP BY bill_patient_header.hdrname";
        $rs_harga = $base->dbQuery($sql_harga);
	while (!$rs_harga->EOF)
    	{
    		$nonbedah+=$rs_harga->fields['nonbedah'];
        	$bedah+=$rs_harga->fields['bedah'];
        	$konsul+=$rs_harga->fields['konsul'];
        	$t_ahli+=$rs_harga->fields['t_ahli'];
        	$keperawatan+=$rs_harga->fields['keperawatan'];
        	$penunjang+=$rs_harga->fields['penunjang'];
        	$rad+=$rs_harga->fields['rad'];
        	$lab+=$rs_harga->fields['lab'];
        	$darah+=$rs_harga->fields['darah'];
        	$rehab+=$rs_harga->fields['rehab'];
       	 	$kamar+=$rs_harga->fields['kamar'];
        	$intensif+=$rs_harga->fields['intensif'];
        	$obat+=$rs_harga->fields['obat'];
        	$obat_kemoterapi+=$rs_harga->fields['obat_kemoterapi'];
        	$obat_kronis+=$rs_harga->fields['obat_kronis'];
        	$alkes+=$rs_harga->fields['alkes'];
        	$bmhp+=$rs_harga->fields['bmhp'];
        	$alat+=$rs_harga->fields['alat'];
		if($rs_harga->fields['nonbedah']!=0){
			$arraydetail['nonbedahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['nonbedah'];
		}
		if($rs_harga->fields['bedah']!=0){
			$arraydetail['bedahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['bedah'];
		}
		if($rs_harga->fields['konsul']!=0){
			$arraydetail['konsuldetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['konsul'];
		}
		if($rs_harga->fields['t_ahli']!=0){
			$arraydetail['t_ahlidetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['t_ahli'];
		}
		if($rs_harga->fields['keperawatan']!=0){
			$arraydetail['keperawatandetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['keperawatan'];
		}
		if($rs_harga->fields['penunjang']!=0){
			$arraydetail['penunjangdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['penunjang'];
		}
		if($rs_harga->fields['rad']!=0){
			$arraydetail['raddetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['rad'];
		}
		if($rs_harga->fields['lab']!=0){
			$arraydetail['labdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['lab'];
		}
		if($rs_harga->fields['darah']!=0){
			$arraydetail['darahdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['darah'];
		}
		if($rs_harga->fields['rehab']!=0){
			$arraydetail['rehabdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['rehab'];
		}
		if($rs_harga->fields['kamar']!=0){
			$arraydetail['kamardetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['kamar'];
		}
		if($rs_harga->fields['intensif']!=0){
			$arraydetail['intensifdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['intensif'];
		}
		if($rs_harga->fields['obat']!=0){
			$arraydetail['obatdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat'];
		}
		if($rs_harga->fields['obat_kemoterapi']!=0){
			$arraydetail['obat_kemoterapidetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat_kemoterapi'];
		}
		if($rs_harga->fields['obat_kronis']!=0){
			$arraydetail['obat_kronisdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['obat_kronis'];
		}
		if($rs_harga->fields['alkes']!=0){
			$arraydetail['alkesdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['alkes'];
		}
		if($rs_harga->fields['bmhp']!=0){
			$arraydetail['bmhpdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['bmhp'];
		}
		if($rs_harga->fields['alat']!=0){
			$arraydetail['alatdetail'][$rs_harga->fields['hdrname']]=$rs_harga->fields['alat'];
		}
		$rs_harga->movenext();
	}
}
       	//if($this->S['userdata']->pid==1)myprint_r($arraydetail);
	$tpl->assign(array(
	'nonbedahdetail'=>'',
	'bedahdetail'=>'',
	'konsuldetail'=>'',
	't_ahlidetail'=>'',
	'keperawatandetail'=>'',
	'penunjangdetail'=>'',
	'raddetail'=>'',
	'labdetail'=>'',
	'darahdetail'=>'',
	'rehabdetail'=>'',
	'kamardetail'=>'',
	'intensifdetail'=>'',
	'obatdetail'=>'',
	'obat_kemoterapidetail'=>'',
	'obat_kronisdetail'=>'',
	'alkesdetail'=>'',
	'bmhpdetail'=>'',
	'alatdetail'=>'',
	));
	if($arraydetail!=''){
	foreach ($arraydetail as $namadetail => $detailheader) {
		$table="<table>";
		foreach ($detailheader as $namaheader => $nilaiheader){
			$table.="<tr><td classes='label'>$namaheader</td><td align='right'>".round($nilaiheader)."</td></tr>";
		}
		$table.="</table>";
		$tpl->assign(array(
			$namadetail=>$table,
		));
	}
	}
	/*$tpl->assign(array(
		foreach($arraydetail as $val => $nil){
			echo $val;
		}
	));*/
        if($nonbedah)
          $harga_conf[1] = $nonbedah;
        if($bedah)
          $harga_conf[2] = $bedah;
        if($konsul)
          $harga_conf[3] = $konsul;
        if($t_ahli)
          $harga_conf[4] = $t_ahli;
        if($keperawatan)
          $harga_conf[5] = $keperawatan;
        if($penunjang)
          $harga_conf[6] = $penunjang;
        if($rad)
          $harga_conf[7] = $rad;
        if($lab)
          $harga_conf[8] = $lab;
        if($darah)
          $harga_conf[9] = $darah;
        if($rehab)
          $harga_conf[10] = $rehab;
        if($kamar)
          $harga_conf[11] = $kamar;
        if($intensif)
          $harga_conf[12] = $intensif;
        if($obat)
          $harga_conf[13] = $obat;
        if($obat_kemoterapi)
          $harga_conf[14] = $obat_kemoterapi;
        if($obat_kronis)
          $harga_conf[15] = $obat_kronis;
        if($alkes)
          $harga_conf[16] = $alkes;
        if($bmhp)
          $harga_conf[17] = $bmhp;
        if($alat)
          $harga_conf[18] = $alat;

        /*if($rs_harga->fields['nonbedah'])
          $harga_conf[1] = $rs_harga->fields['nonbedah'];
        if($rs_harga->fields['bedah'])
          $harga_conf[2] = $rs_harga->fields['bedah'];
        if($rs_harga->fields['konsul'])
          $harga_conf[3] = $rs_harga->fields['konsul'];
        if($rs_harga->fields['t_ahli'])
          $harga_conf[4] = $rs_harga->fields['t_ahli'];
        if($rs_harga->fields['keperawatan'])
          $harga_conf[5] = $rs_harga->fields['keperawatan'];
        if($rs_harga->fields['penunjang'])
          $harga_conf[6] = $rs_harga->fields['penunjang'];
        if($rs_harga->fields['rad'])
          $harga_conf[7] = $rs_harga->fields['rad'];
        if($rs_harga->fields['lab'])
          $harga_conf[8] = $rs_harga->fields['lab'];
        if($rs_harga->fields['darah'])
          $harga_conf[9] = $rs_harga->fields['darah'];
        if($rs_harga->fields['rehab'])
          $harga_conf[10] = $rs_harga->fields['rehab'];
        if($rs_harga->fields['kamar'])
          $harga_conf[11] = $rs_harga->fields['kamar'];
        if($rs_harga->fields['intensif'])
          $harga_conf[12] = $rs_harga->fields['intensif'];
        if($rs_harga->fields['obat'])
          $harga_conf[13] = $rs_harga->fields['obat'];
        if($rs_harga->fields['obat_kemoterapi'])
          $harga_conf[14] = $rs_harga->fields['obat_kemoterapi'];
        if($rs_harga->fields['obat_kronis'])
          $harga_conf[15] = $rs_harga->fields['obat_kronis'];
        if($rs_harga->fields['alkes'])
          $harga_conf[16] = $rs_harga->fields['alkes'];
        if($rs_harga->fields['bmhp'])
          $harga_conf[17] = $rs_harga->fields['bmhp'];
        if($rs_harga->fields['alat'])
          $harga_conf[18] = $rs_harga->fields['alat'];*/

        $sql = "SELECT x.*,a.no_reg,a.pid,a.regpid,a.is_inpatient,d.nama_kelas_jaminan,AGE(b.date_birth) as umur,b.nat_id_nr,
                        b.name_real as nama_pasien,c.name_real as nama_dokter,d.no_kartu,d.sep,
                        date (b.date_birth) as tanggal_lahir,(a.reg_date) as tanggal_masuk,(a.discharge_date) as tanggal_keluar,
                        (CASE WHEN b.sex='m' THEN 1 ELSE 2 END) as gender,e.ifirm_name,
                        to_char(a.reg_date,'YYYY-mm-dd HH24:mi:ss') as send_reg,
                        to_char(a.discharge_date,'YYYY-mm-dd HH24:mi:ss') as send_dis,
                       (CASE WHEN n.berat NOTNULL THEN n.berat::varchar ELSE (j.weight)::varchar END) as weight,
                       (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 
                           ELSE  (date(a.discharge_date) - date(a.reg_date)+1 ) END) as los,
                       -- (CASE WHEN l.dijamin_sejumlah_uang > 0 
                       --   THEN l.dijamin_sejumlah_uang ELSE k.dijamin END) 
                        k.allbill as dijamin,
                     /*(CASE WHEN l.dijamin_sejumlah_uang > 0 AND a.ins_pay_type <> 1
            THEN l.dijamin_sejumlah_uang ELSE k.dijamin END)+
            COALESCE((SELECt bx.amount 
            FROM bill_patient_payment bx
            LEFT JOIN bill_patient cz ON cz.bpid=bx.bpid
            WHERE a.regpid=cz.regpid AND bx.pay_type=3 AND bx.ifirm_id=11540 LIMIT 1),0) as dijamin,*/
                        to_char(x.tgl_grouping,'YYYY-mm-dd HH24:mi:ss') as tgl_grouping_new,
                        y.nama_tarif,b.old_rm,

                      ( CASE WHEN coalesce(tarif_rs_non_bedah,NULL) IS NOT NULL THEN tarif_rs_non_bedah  ELSE {$harga_conf[1]}  END ) as tarif_rs_non_bedah,
                      ( CASE WHEN coalesce(tarif_rs_bedah,NULL) IS NOT NULL THEN tarif_rs_bedah  ELSE {$harga_conf[2]}  END ) as tarif_rs_bedah,
                      ( CASE WHEN coalesce(tarif_rs_konsultasi,NULL) IS NOT NULL THEN tarif_rs_konsultasi  ELSE {$harga_conf[3]}  END ) as tarif_rs_konsultasi,
		      --( CASE WHEN coalesce(tarif_rs_tenaga_ahli,NULL) IS NOT NULL THEN tarif_rs_konsultasi  ELSE {$harga_conf[4]}  END ) as tarif_rs_tenaga_ahli,
		      ( CASE WHEN coalesce(tarif_rs_tenaga_ahli,NULL) IS NOT NULL THEN {$harga_conf[4]}  ELSE {$harga_conf[4]}  END ) as tarif_rs_tenaga_ahli,
                      ( CASE WHEN coalesce(tarif_rs_keperawatan,NULL) IS NOT NULL THEN tarif_rs_keperawatan ELSE {$harga_conf[5]} END ) as tarif_rs_keperawatan,
                      ( CASE WHEN coalesce(tarif_rs_penunjang,NULL) IS NOT NULL THEN tarif_rs_penunjang  ELSE {$harga_conf[6]} END ) as tarif_rs_penunjang,
                      ( CASE WHEN coalesce(tarif_rs_radiologi,NULL) IS NOT NULL THEN tarif_rs_radiologi  ELSE {$harga_conf[7]} END ) as tarif_rs_radiologi,
                      ( CASE WHEN coalesce(tarif_rs_laboratorium,NULL) IS NOT NULL THEN tarif_rs_laboratorium  ELSE {$harga_conf[8]} END ) as tarif_rs_laboratorium,
                      ( CASE WHEN coalesce(tarif_rs_pelayanan_darah,NULL) IS NOT NULL THEN tarif_rs_pelayanan_darah  ELSE {$harga_conf[9]} END ) as tarif_rs_pelayanan_darah,
                      ( CASE WHEN coalesce(tarif_rs_rehabilitasi,NULL) IS NOT NULL THEN  tarif_rs_rehabilitasi  ELSE {$harga_conf[10]} END ) as tarif_rs_rehabilitasi,
                      ( CASE WHEN coalesce(tarif_rs_kamar,NULL) IS NOT NULL THEN tarif_rs_kamar  ELSE {$harga_conf[11]} END ) as tarif_rs_kamar,
                      ( CASE WHEN coalesce(tarif_rs_rawat_intensif,NULL) IS NOT NULL THEN tarif_rs_rawat_intensif  ELSE {$harga_conf[12]} END ) as tarif_rs_rawat_intensif,
                      ( CASE WHEN coalesce(tarif_rs_obat,NULL) IS NOT NULL THEN tarif_rs_obat  ELSE {$harga_conf[13]}  END ) as tarif_rs_obat,
                      ( CASE WHEN coalesce(tarif_rs_obat_kemoterapi,NULL) IS NOT NULL THEN tarif_rs_obat_kemoterapi  ELSE {$harga_conf[14]}  END ) as tarif_rs_obat_kemoterapi,
                      ( CASE WHEN coalesce(tarif_rs_obat_kronis,NULL) IS NOT NULL THEN tarif_rs_obat_kronis  ELSE {$harga_conf[15]}  END ) as tarif_rs_obat_kronis,
                      ( CASE WHEN coalesce(tarif_rs_alkes,NULL) IS NOT NULL THEN tarif_rs_alkes  ELSE {$harga_conf[16]}  END ) as tarif_rs_alkes,
                      ( CASE WHEN coalesce(tarif_rs_bmhp,NULL) IS NOT NULL THEN tarif_rs_bmhp  ELSE {$harga_conf[17]} END ) as tarif_rs_bmhp,
                      ( CASE WHEN coalesce(tarif_rs_sewa_alat,NULL) IS NOT NULL THEN tarif_rs_sewa_alat  ELSE {$harga_conf[18]} END ) as tarif_rs_sewa_alat,
                      (tarif_rs_penunjang) as tarif_rs_penunjang_ori , {$harga_conf[6]} as penunjang_ori
                          /*, case when lower(d.nama_kelas_jaminan) like lower('%'||va.class_name||'%') then 'tidak' else 'naik' end as ket_naik */
/*                      , case when lower(d.nama_kelas_jaminan) like lower('%diatas kelas 1%') 
                      then 'naik'
                      when lower(d.nama_kelas_jaminan) like lower('%'||d.hak_kelas_peserta||'%') then 'tidak' else 'naik' end as ket_naik*/
 ,                   	(case
                      		when COALESCE(NULLIF(regexp_replace(d.nama_kelas_jaminan, '[^0-9]', '', 'g'), ''), '0')	< COALESCE(NULLIF(regexp_replace(d.hak_kelas_peserta, '[^0-9]', '', 'g'), ''), '0')
                      			then 'naik'
                      		else 'tidak'
                      	end) as ket_naik
--                      , case when lower(d.nama_kelas_jaminan) like lower('%diatas kelas 1%') 
  --                    then 'naik'
--                      when lower(d.nama_kelas_jaminan) like lower('%'||d.hak_kelas_peserta||'%') then 'tidak' else 'naik' end as ket_naik
                      , va.class_name
                      , case when lower(va.class_name) like lower('%kelas I%') then '1' 
                      when lower(va.class_name) like lower('%kelas II%') then '2'  
                      when lower(va.class_name) like lower('%vip%') then 'vip'  
                      when lower(va.class_name) like lower('%vvip%') then 'vvip' 
                      end as ket_naik_kelasnya
			-- B: changelog_20221221_20230106_sitb
                                , hcs.nomor_register_sitb, hcs.detail as detail_resp_sitb, hcs.status as status_sitb
                                -- E: changelog_20221221_20230106_sitb
                    FROM regpatient a
                        INNER JOIN person b ON (a.pid = b.pid)
                        INNER JOIN person c ON (a.doctor_id = c.pid)
                        INNER JOIN verifikasi_bpjs d ON (a.regpid = d.regpid)
                        INNER JOIN insurance_firm e ON (a.ifirm_id=e.ifirm_id)
                        LEFT JOIN history_cbg x ON (a.regpid=x.regpid)
                        LEFT JOIN general j ON (a.regpid=j.regpid)
                        left join vhotel_allbed va on va.hbid = a.current_bed_nr 
                        LEFT JOIN (
                              SELECT SUM(amount+potongan) AS allbill,SUM(potongan) as dijamin,regpid
                                        FROM bill_patient_row 
                                        WHERE COALESCE(status_obat,0) = 0 --tid_130579 budi medika ngga ngitung kronis di eklaim nya
                                            GROUP BY regpid
                                    ) k ON (a.regpid=k.regpid)
                        LEFT JOIN (
                              SELECT SUM(bb.amount) AS dijamin_sejumlah_uang,aa.regpid, bb.ifirm_id
                                        FROM bill_patient aa
                                            LEFT JOIN bill_patient_payment bb ON (aa.bpid=bb.bpid)  
						LEFT JOIN regpatient cc ON aa.regpid = cc.regpid
                                            WHERE bb.pay_type=3 AND bb.ifirm_id=$firm_bpjs AND cc.ins_pay_type = 1
                                            GROUP BY aa.regpid, bb.ifirm_id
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
			-- B: changelog_20221221_20230106_sitb
                                LEFT JOIN history_cbg_sitb hcs ON (a.regpid = hcs.regpid AND is_use IS TRUE AND hcs.tipe_send = 'sitb_validate')
                                -- E: changelog_20221221_20230106_sitb
                    WHERE  a.regpid={$regpid}
                    ";
      }

  // echo "<pre>$sql</pre>";
      $rs = $base->dbQUery($sql);
  /*if($rs->fields['penunjang_ori'] != 0 && $rs->fields['tarif_rs_penunjang_ori'] == 0) {
    $rs->fields['tarif_rs_keperawatan'] += $rs->fields['penunjang_ori'];
    $rs->fields['tarif_rs_penunjang'] = 0;
  }*/
      //$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4))-1;

      $umur = $rs->fields['umur'];
      $umur = str_replace('mons', 'Bulan', $umur);
      $umur = str_replace('years', 'Tahun', $umur);
      $umur = str_replace('days', 'Hari', $umur);
      $umur = str_replace('mon', 'Bulan', $umur);
      $umur = str_replace('year', 'Tahun', $umur);
      $umur = str_replace('day', 'Hari', $umur);

      //B: Kondisi Jika Bayi
      //Kondisi Bunda Sejahtera ::Tatambah
      //Jika pasien tercatat lahir di Rumah Sakit, maka usia selalu memunculkan 0 hari untuk registrasi pertama saja
      $cek_is_have_mom = $base->dbGetOne("SELECT child_regpid FROM mom_child WHERE child_regpid = ".$regpid);
      if($cek_is_have_mom)
        $umur = "0 Hari";
      //E: Kondisi Jika Bayi

      //B: update_data_clinis_from_eclaim
      //B: update_5.8.3b#1 apgar
      $is_apgar = false;
      $umur1 = $base->dbGetOne("SELECT substring(age(date_birth)::text,1,8) as umur FROM person WHERE pid = ".$rs->fields['pid']);
      $umurArr = explode(" ",$umur1);
      // kalo pasien umurnya labih kecil dari 7 hari
      if($umurArr[0] < 7 && ($umurArr[1] == 'day' || $umurArr[1] == 'days')){
          $is_apgar = true;
      }
      //E: update_5.8.3b#1 apgar

      //B: update_5.8.3b#1
      $is_persalinan = false;
      $rsicd10 = $base->dbQuery("SELECT a.* FROM diagnosa_procedure_inagrouper a WHERE a.regpid = $regpid AND a.is_diagnosa = 't'");
      while(!$rsicd10->EOF){
                switch (substr($rsicd10->fields['code'],0,3)) {
                  case 'O80': $is_persalinan = true;break;
                  case 'O81': $is_persalinan = true;break;
                  case 'O82': $is_persalinan = true;break;
                  case 'O83': $is_persalinan = true;break;
                  case 'O84': $is_persalinan = true;break;
                  case 'Z37': $is_persalinan = true;break;
                }
                $rsicd10->moveNext();
      }
      $tpl->assign('DISPPERSALINAN', $is_persalinan ? '' : 'none');
      //E: update_5.8.3b#1



      //E: update_data_clinis_from_eclaim

      $kel        = "SELECT 'Atas Persetujuan Dokter' as status_keluar,1 as id 
                          UNION ALL
                          SELECT 'Di Rujuk' as status_keluar, 2 as id
                          UNION ALL
                          SELECT 'Atas Permintaan Pasien' as status_keluar,3 as id 
                          UNION ALL
                          SELECT 'Meninggal Dunia' as status_keluar, 4 as id ";
      $rskel      = $base->dbquery($kel);
      $cb_kel     = $rskel->getMenu2('keluar',$rs->fields['cara_keluar'],false,false,0,' class="textbox" id="keluar"');

      $jtec        = "SELECT  nama_tarif,kode_tarif FROM eclaim_jenis_tarif WHERE is_aktif = 't' order by kode_tarif asc";
      $rsjtec      = $base->dbquery($jtec);
      $jenis_tarif     = $rsjtec->getMenu2('kode_tarif',$rs->fields['kode_tarif'],false,false,0,' class="textbox" id="kodetarif"');

      $payor        = "SELECT  payment_plan_name,code FROM eclaim_payor order by epid asc";
      $rspayor      = $base->dbquery($payor);
      $cbpayor_cd   = $rspayor->getMenu2('payor_cd',$rs->fields['payor_cd'],false,false,0,' class="textbox" id="payor_cd"');
      $reg_date     = date('d-m-Y',strtotime($rs->fields['tanggal_masuk']));
      if(date("d-m-Y",strtotime($reg_date)) >= date("d-m-Y",strtotime("23/08/2024"))){ 
      	$rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by is_utama desc, urut asc");
      }else{
	      $rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama from patient_icd a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by is_utama desc, urut asc");
      }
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
                              LEFT JOIN icd9_rel b ON (a.aui=b.aui) WHERE a.regpid=".$regpid."";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      $icd9send     = '';
    $disdializer="none";//update_5.8.3b#1new
      while (!$rsx9->EOF)
      {
//update_5.8.3b#1new
  if($rsx9->fields['code']=='39.95'){
    $disdializer="";
  }
	$rs_procedure = $base->dbQuery("SELECT prosedur as val,code FROM mst_tdk_medis");
  	$cbprocedure =  $rs_procedure->getMenu2('procedure','',true,false,0, 'id="procedure" class="textbox procedure" onchange="setProcedure(this,\''.$rsx9->fields['picd9'].'\')"');

  //update_5.8.3b#1new
        $icd9view  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">'.$rsx9->fields['str'].'  <b>'.$rsx9->fields['code'].'</b>&nbsp;'.$cbprocedure.'</div>';
        $icd9send  .= $rsx9->fields['code']."-";
        $rsx9->moveNext();
      }

      $icd9send      .= '-';
      $icd9send      = str_replace('--','',$icd9send);
      
      //B: update_ina_grouper
		  $sql_diagina           = "SELECT a.* FROM diagnosa_procedure_inagrouper a WHERE a.regpid = ".$regpid." AND a.is_diagnosa = 't'";
        $rsdi                = $base->dbQuery($sql_diagina);
        $diaginaview     = '';
        $diaginasend     = '';

        if ($rsdi->EOF || 1==1) {
            $tpl->assign('row_diagina', '');
        } else {
            while (!$rsdi->EOF) {
                    $diaginaview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">' . $rsdi->fields['str'] . '  <b>' . $rsdi->fields['code'] . '</b></div>';
                    $diaginasend  .= $rsdi->fields['code'] . "-";

                    $tpl->assignDynamic('row_diagina', array(
                        'data_dpid'       => $rsdi->fields['dpid'],
                        'code'            => $rsdi->fields['code'],
                        'desc'            => $rsdi->fields['description'],
                        'is_diagnosa'     => $rsdi->fields['is_diagnosa'],
                        'regpid'          => $regpid,
                    ));
                    $tpl->parseConcatDynamic('row_diagina');

                    $rsdi->moveNext();
                }
        }

        $diaginasend      .= '-';
        $diaginasend      = str_replace('--', '', $diaginasend);

        $sql_proina           = "SELECT a.* FROM diagnosa_procedure_inagrouper a WHERE a.regpid = ".$regpid." AND a.is_diagnosa = 'f'";
        $rspi                = $base->dbQuery($sql_proina);
        $proinaview     = '';
        $proinasend     = '';

        if ($rspi->EOF || 1==1) {
            $tpl->assign('row_proina', '');
        } else {
            while (!$rspi->EOF) {
                    $proinaview  .= '<div style="padding:10px; width:97%; margin-left:2%; border-bottom:#666 solid 1px;">' . $rspi->fields['str'] . '  <b>' . $rspi->fields['code'] . '</b></div>';
                    $proinasend  .= $rspi->fields['code'] . "-";

                    $tpl->assignDynamic('row_proina', array(
                        'data_dpid'       => $rspi->fields['dpid'],
                        'code'            => $rspi->fields['code'],
                        'desc'            => $rspi->fields['description'],
                        'is_diagnosa'     => $rspi->fields['is_diagnosa'],
                        'regpid'          => $regpid,
                    ));
                    $tpl->parseConcatDynamic('row_proina');

                    $rspi->moveNext();
                }
        }

        $proinasend      .= '-';
        $proinasend      = str_replace('--', '', $proinasend);
        //E: update_ina_grouper

      /*$rs_icd10     = $base->dbQuery("SELECT b.icdid,b.kode,b.nama,a.is_utama,a.status from patient_icd_casemix a inner join icd10 b ON (a.icdid=b.icdid) where regpid=".$regpid." order by urut asc,is_utama desc");
      $icdview      = '';
      $icdsend      = '';

      $arr_icd_kode_10 = array();
      $arr_icd_tipe_10 = array();
      while (!$rs_icd10->EOF)
      {
        $is_tambahan = ($rs_icd10->fields['is_utama']=='t') ? 1 : 0;
        if ($is_tambahan == 1){
          $icdx     = 'Utama';
          $disp     = 'none';
        }else{
          $icdx     = 'Tambahan';
          $disp     = '';
        }

        $data = $rs_icd10->fields['icdid'].';'.$rs_icd10->fields['kode'].';'.$rs_icd10->fields['status'].';'.$is_tambahan;
        $icdview  .= '
                                <div class="data-icd-10" data-icd-10='.$data.'>
                                '.$rs_icd10->fields['nama'].'  <b>'.$rs_icd10->fields['kode'].'</b>
        <i style=" color:#999; margin-left:1%">'.$icdx.'</i><input type="button" onClick="window.location.replace(\'?mod=verifikasi_bpjs_new&cmd=switch_icd&kode='.$rs_icd10->fields['icdid'].'&regpid='.$regpid.'\')" style="width:100px;display:'.$disp.';cursor:pointer;margin-left:10%!important" value="SWITCH ICD">
        <span class="remove-icd-10" data-kode="'.$rs_icd10->fields['kode'].'" data-icdid="'.$rs_icd10->fields['icdid'].'">X</span>
                                </div>';
	if($rs_icd10->fields['is_utama']=='t'){
		$arr_diag_utama[] = $rs_icd10->fields['kode'];
	}else{
		$arr_diag_tambahan[] = $rs_icd10->fields['kode'];
	}
        //$icdsend  .= $rs_icd10->fields['kode']."-";

        $arr_icd_kode_10[] = $rs_icd10->fields['kode'];
        $arr_icd_tipe_10[] = $icdx;

        $rs_icd10->moveNext();
      }

      if(is_array($arr_diag_utama)){
	foreach($arr_diag_utama as $k => $v){
		$icdsend  .= $v."-";
	}
      }

      if(is_array($arr_diag_tambahan)){
        foreach($arr_diag_tambahan as $k => $v){
                $icdsend  .= $v."-";
        }
      }

      $arr_icd_kode_9 = array();
      $arr_icd_tipe_9 = array();

      $icdview      .= '';
      $icdsend      .= '-';
      $icdsend      = str_replace('--','',$icdsend);
	
      $pidnya = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);
      $sql_diag9           = "SELECT pi.picd9,pi.cui,pi.aui,ir.str AS nama, ir.code AS kode, COALESCE(ir.code, '') || ' - ' || COALESCE(ir.str, '') as str
                                  FROM patient_icd9  pi
                              LEFT JOIN   icd9 i on (pi.aui=i.aui)
                              LEFT JOIN icd9_rel ir on (i.aui=ir.aui)
                                  WHERE regpid=$regpid AND pid = $pidnya";
      $rsx9                = $base->dbQuery($sql_diag9);
      $icd9view     = '';
      $icd9send     = '';
      while (!$rsx9->EOF)
      {
        $data = $rsx9->fields['cui'].';'.$rsx9->fields['kode'].';'.$rsx9->fields['aui'];
        $icd9view  .= '
          <div class="data-icd-9" data-icd-9='.$data.'>
          '.$rsx9->fields['nama'].'  <b>'.$rsx9->fields['kode'].'</b>
          <span class="remove-icd-9" data-kode="'.$rsx9->fields['kode'].'" data-cui="'.$rsx9->fields['cui'].'">X</span>
          </div>';

	$arr_icd_kode_9[] = $rsx9->fields['kode'];

        $icd9send  .= $rsx9->fields['kode']."-";
        $rsx9->moveNext();
      }

      $icd9send      .= '-';
      $icd9send      = str_replace('--','',$icd9send);
*/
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


      if ($rs->fields['nama_kelas_jaminan'] == 'Kelas 1'){
            $kelasjaminan       = 1;
      }else if ($rs->fields['nama_kelas_jaminan']== 'Kelas 2'){
            $kelasjaminan       = 2;
      }else if ($rs->fields['nama_kelas_jaminan']== 'Kelas 3'){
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

          $vsendkelas = ($rs->fields['kelas_kirim']!='') ? $rs->fields['kelas_kirim'] : $kelasjaminan;//$rs->fields['nama_kelas_jaminan'];
          $dropkelas  = $rs_kelas->getMenu2('sendkelas', $vsendkelas,
                                          false, false, 0, 'class="textbox" id="sendkelas" onChange=""');

      }else{
          $disrj           = 'disabled="disabled"';

          $res_person = $base->dbQuery("(SELECT 'Reguler' as nama, 3 as id ) union all SELECT 'Eksekutif' as nama, 1 as id ");
          $dropkelas  = $res_person->getMenu2('sendkelas', $rs->fields['tipe_kelas_kirim_rajal'],
                                          false, false, 0, 'class="textbox" id="sendkelas" onChange="nolkan_tarif_eks(this.value)"');
      }

          $rsjnsrawat     = $base->dbQuery("SELECT 'Rawat Inap' as nama, 1 as id UNION ALL
                                          SELECT 'Rawat Jalan' as nama, 2 as id ");
          $jnsrawatdef = ($rs->fields['is_inpatient']=='t')?1:2;
          $vsendjnsrawat = ($rs->fields['jnsrawat']!='') ? $rs->fields['jnsrawat'] : $jnsrawatdef;
          $dropjnsrawat  = $rsjnsrawat->getMenu2('sendjnsrawat', $vsendjnsrawat,
                                          false, false, 0, 'class="textbox" id="sendjnsrawat"');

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

      /*$host = 'http://192.168.1.3/eklaim/';
                $session = curl_init($host);
                ob_start();
                $response=curl_exec($session);
                ob_end_clean();
                curl_close($session);
                if($response)
                {
                    $status_server  =  "BPJS SERVER Connected To " . $host . "\n";
                    $colorr         = "#093";
                }
                else
                {
                    $status_server  =  "BPJS SERVER Disconnected " . $host . "\n";
                    $colorr         = "#F60";
                }*/
      /*SPECIAL CMG*/
    //B: update_5.8.0b#1
        $mas = "SELECT 'Rujukan FKTP' as cara_masuk, 'gp' as id UNION ALL
                SELECT 'Rujukan FKRTL' as cara_masuk, 'hosp-trans' as id UNION ALL
                SELECT 'Rujukan Spesialis' as cara_masuk, 'mp' as id UNION ALL
                SELECT 'Dari Rawat Jalan' as cara_masuk, 'outp' as id UNION ALL
                SELECT 'Dari Rawat Inap' as cara_masuk, 'inp' as id UNION ALL
                SELECT 'Dari Rawat Darurat' as cara_masuk, 'emd' as id UNION ALL
                SELECT 'Lahir di RS' as cara_masuk, 'born' as id UNION ALL
                SELECT 'Rujukan Panti Jompo' as cara_masuk, 'nursing' as id UNION ALL
                SELECT 'Rujukan dari RS Jiwa' as cara_masuk, 'psych' as id UNION ALL
                SELECT 'Rujukan Fasilitas Rehab' as cara_masuk, 'rehab' as id UNION ALL
                SELECT 'Lain-lain' as cara_masuk, 'other' as id ";
        $rsmas  = $base->dbquery($mas);
        $cara_masuk = ($rs->fields['cara_masuk'] == '') ? 'gp' : $rs->fields['cara_masuk'];
        $cb_mas = $rsmas->getMenu2('cara_masuk', $cara_masuk, false, false, 0, ' class="textbox" id="cara_masuk" ');

        $sistole = ($rs->fields['sistole'] == '') ? '0' : $rs->fields['sistole'];
        $diastole = ($rs->fields['diastole'] == '') ? '0' : $rs->fields['diastole'];
        //E: update_5.8.0b#1

 // B:update_data_clinis_from_eclaim
      //B: update_5.8.3b#1 persalinan
      $datenow = date('Y-m-d');
      $timenow = date('H:i:s');
  $defaultItem = '<tr id="kelahiran1" class="ini-kelahiran">
                                              <script>jQuery(function($){$("#jam_kelahiran_1").mask("99:99:99");});</script>
                                              <td><input class="urutan_kelahiran" type="text" name="urutan_kelahiran" value="1" readonly /></td>
                                              <td>
                                                      <input type="text" name="tgl_kelahiran_1" id="tgl_kelahiran_1" value="'.$datenow.'" class="tgl_kelahiran float" style="width:120px !important;" />
                                                      <span class="btn-calendar float append fas fa-calendar-alt" data-idinput="tgl_kelahiran_1" onclick="return showCalendar(this.dataset.idinput, \'y-mm-dd\')"></span>
                                                      <input type="text" name="jam_kelahiran_1" id="jam_kelahiran_1" value="'.$timenow.'" class="jam_kelahiran float" style="width:80px !important;" />
                                              </td>
                                              <td>
                                                      <input name="delivery_method_1" class="delivery_method" type="radio" value="vaginal"/><lbl>Vaginal</lbl><br>
                                                      <input name="delivery_method_1" class="delivery_method"type="radio" value="sc"/><lbl>Sectio Caesarean</lbl>
                                                      <br><br>
                                                      <input name="use_manual_1" class="use_manual" type="checkbox" {VCHECKEDARI} /> Manual Aid<br>
                                                      <input name="use_forcep_1" class="use_forcep" type="checkbox" {VCHECKEDARI} /> Forcep<br>
                                                      <input name="use_vacuum_1" class="use_vacuum" type="checkbox" {VCHECKEDARI} /> Vacuum<br>
                                              </td>
                                              <td>
                                                      <input name="letak_janin_1" class="letak_janin" type="radio" value="kepala" /><lbl>Kepala</lbl><br>
                                                      <input name="letak_janin_1" class="letak_janin" type="radio" value="sungsang" /><lbl>Sungsang</lbl><br>
                                                      <input name="letak_janin_1" class="letak_janin" type="radio" value="lintang" /><lbl>Lintang/Oblique</lbl>
                                              </td>
                                              <td>
                                                      <input name="kondisi_1" class="kondisi" type="radio" value="livebirth" /><lbl>Hidup</lbl><br>
                                                      <input name="kondisi_1" class="kondisi" type="radio" value="stillbirth" /><lbl>Meninggal</lbl>
                                              </td>
                                          <!-- S: update: 27122023: spesimen shk -->
                                          <td>
                                            <input name="spesimen_ambil_1" class="spesimen" type="radio" value="ya" onclick="changeSpesimen(this,1)" /> <lbl>Diambil</lbl><br>
                                            <input name="spesimen_ambil_1" class="spesimen" type="radio" value="tidak" onclick="changeSpesimen(this,1)" checked /><lbl>Tidak Diambil</lbl>
                                            <div id="spesimen_wrap_tidak_1">
                                              <b>Alasan tidak diambil:</b><br>
                                              <input name="shk_alasan_1" class="spesimen" type="radio" value="tidak-dapat" checked /> <lbl>Tidak dapat dilakukan</lbl><br>
                                              <input name="shk_alasan_1" class="spesimen" type="radio" value="akses-sulit" /><lbl>Akses sulit</lbl>
                                            </div>
                                            <div id="spesimen_wrap_ya_1" style="display:none;">
                                              <b>Lokasi pengambilan:</b><br>
                                              <input name="shk_lokasi_1" class="spesimen" type="radio" value="tumit" /> <lbl>Tumit</lbl><br>
                                              <input name="shk_lokasi_1" class="spesimen" type="radio" value="vena" /><lbl>Vena</lbl>
                                              <br><b>Waktu Pengambilan:</b><br>
                                              <input type="text" name="shk_spesimen_dttm_1" id="shk_spesimen_dttm_1" class="float" style="width:120px !important;" />
                                              <span class="float append fas fa-calendar-alt" onclick="return showCalendar(\'shk_spesimen_dttm_1\', \'y-mm-dd\')"></span>
                                              <input type="text" name="shk_spesimen_dttm_jam_1" id="shk_spesimen_dttm_jam_1" class="float" style="width:80px !important;" />
                                            </div>
                                          </td>
                                          <!-- E: update: 27122023: spesimen shk -->
                                              <td align="center"><button type="button" class="btn btn-sm btn-delete" data-trid="kelahiran1" onclick="deleteKelahiranItem(this.dataset.trid);"> <i class="fas fa-trash fa-lg text-danger"></i></button></td>
                  </tr>';
              $tpl->assign(array(
                      'MDATENOW'      => $datenow,
                      'MTIMENOW'      => $timenow,
              ));
  if($rs->fields['hcbgid']){
      $rskl = $base->dbQuery("SELECT * FROM history_persalinan_delivery WHERE hcbgid = ".$rs->fields['hcbgid']);
      if($rskl->EOF){
          $tpl->assign('row_kelahiran',$defaultItem);
      }
      while(!$rskl->EOF){
          $tpl->assignDynamic('row_kelahiran',array(
              'VURUTAN'   => $rskl->fields['delivery_sequence'],
              'VKLDATE'   => date('Y-m-d', strtotime($rskl->fields['delivery_dttm'])),
              'VKLTIME'   => date('H:i:s', strtotime($rskl->fields['delivery_dttm'])),
              'VCHKLJ1'   => $rskl->fields['letak_janin'] == 'kepala' ? 'checked="checked"' : '',
              'VCHKLJ2'       => $rskl->fields['letak_janin'] == 'sungsang' ? 'checked="checked"' : '',
              'VCHKLJ3'       => $rskl->fields['letak_janin'] == 'lintang' ? 'checked="checked"' : '',
              'VCHKDM1'   => $rskl->fields['delivery_method'] == 'vaginal' ? 'checked="checked"' : '',
              'VCHKDM2'       => $rskl->fields['delivery_method'] == 'sc' ? 'checked="checked"' : '',
              'VCHKKD1'   => $rskl->fields['kondisi'] == 'livebirth' ? 'checked="checked"' : '',
              'VCHKKD2'       => $rskl->fields['kondisi'] == 'stillbirth' ? 'checked="checked"' : '',
              'VCHKMNL'   => $rskl->fields['use_manual'] == '1' ? 'checked="checked"' : '',
              'VCHKFRC'   => $rskl->fields['use_forcep'] == '1' ? 'checked="checked"' : '',
              'VCHKVCM'   => $rskl->fields['use_vacuum'] == '1' ? 'checked="checked"' : '',
    # S: update: 27122023: spesimen shk
    'VCHKSPE1' => $rskl->fields['shk_spesimen_ambil'] == 'ya' ? 'checked="checked"' : '',
    'VCHKSPE2' => $rskl->fields['shk_spesimen_ambil'] == 'tidak' ? 'checked="checked"' : '',
    'VCHKALSPE1' => $rskl->fields['shk_alasan'] == 'tidak-dapat' ? 'checked="checked"' : '',
    'VCHKALSPE2' => $rskl->fields['shk_alasan'] == 'akses-sulit' ? 'checked="checked"' : '',
    'VCHKLOKSPE1' => $rskl->fields['shk_lokasi'] == 'tumit' ? 'checked="checked"' : '',
    'VCHKLOKSPE2' => $rskl->fields['shk_lokasi'] == 'vena' ? 'checked="checked"' : '',
    'VDISP_SPE_YA' => $rskl->fields['shk_spesimen_ambil'] == 'ya' ? '' : 'none',
    'VDISP_SPE_TIDAK' => $rskl->fields['shk_spesimen_ambil'] == 'tidak' ? '' : 'none',
    'VSPEDTTM' => ($rskl->fields['shk_spesimen_dttm'] != null || $rskl->fields['shk_spesimen_dttm'] != '') ? date('Y-m-d',strtotime($rskl->fields['shk_spesimen_dttm'])) : $rskl->fields['shk_spesimen_dttm'],
    'VSPEDTTM_JAM' => ($rskl->fields['shk_spesimen_dttm'] != null || $rskl->fields['shk_spesimen_dttm'] != '') ? date('H:i:s',strtotime($rskl->fields['shk_spesimen_dttm'])) : $rskl->fields['shk_spesimen_dttm'],
    # E: update: 27122023: spesimen shk
          ));
          $tpl->parseConcatDynamic('row_kelahiran');
          $rskl->moveNext();
      }
  }else{
      $tpl->assign('row_kelahiran',$defaultItem);
  }

  // ambil data GPA dari askep
  if($rs->fields['hcbgid'] == null && $is_persalinan == true){
      $sqlaskep = "select data_json from askep_data_list where regpid = $regpid and alid = 256 order by adlid desc limit 1"; //256
      $rsaskep = $base->dbQuery($sqlaskep);

      $form_data = json_decode($rsaskep->fields['data_json']);
              $data_form = array();
              foreach ($form_data as $k => $v)
              {
                $data_form[$k] = str_replace(array("'", '"'), '', $v);
                $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
      }

      $vgravida = $data_form['g'];
      $vpartus = $data_form['p'];
      $vabortus = $data_form['a'];
  }
  
  //E: update_5.8.3b#1 persalinan

  //B: update_5.8.3b#1 apgar
  if($rs->fields['hcbgid'] == null && $is_apgar == true){
      $sqlaskep = "select data_json from askep_data_list where regpid = $regpid and alid = 232 order by adlid desc limit 1";
              $rsaskep = $base->dbQuery($sqlaskep);

      $form_data = json_decode($rsaskep->fields['data_json']);
      $data_form = array();
      foreach ($form_data as $k => $v)
              {
                $data_form[$k] = str_replace(array("'", '"'), '', $v);
                $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
              }
      //myprint_r($data_form);
      $vappear_1 = $data_form['1menit_1'];
      $pulse_1 = $data_form['1menit_2'];
      $grimace_1 = $data_form['1menit_3'];
      $activity_1 = $data_form['1menit_4'];
      $resp_1 = $data_form['1menit_5'];
      $vappear_5 = $data_form['5menit_1'];
              $pulse_5 = $data_form['5menit_2'];
              $grimace_5 = $data_form['5menit_3'];
              $activity_5 = $data_form['5menit_4'];
              $resp_5 = $data_form['5menit_5'];
  }
  //E: update_5.8.3b#1 apgar
// E:update_data_clinis_from_eclaim

  //B: update_5.8.3b#1
  $sqldep = "SELECT did FROM department WHERE dept_code='hemodialisa'";
        $rsdep = $base->dbquery($sqldep);
        $curr_dept = $rsdep->fields['did'];
  //E: update_5.8.3b#1

      $rs_covid = $base->dbQuery("SELECT 
                                            a.regpid, a.reg_status, a.tipe_meninggal_covid
                                          FROM
                                            regpatient a
                                            LEFT JOIN rekap_pasien_covid b ON a.regpid = b.regpid
                                          WHERE
                                            b.regpid = $regpid AND b.tpcroid!='0' LIMIT 1");
      if(!$rs_covid->EOF){
        $tpl->assign(array(
          'VDISJENAZAH'  => ($rs_covid->fields['reg_status'] == 'dead')?'':'none',
        ));
      }else{
        $tpl->assign(array(
          'VDISJENAZAH'  => 'none',
        ));
      }

	#b| FT-150809-TC54340
	$get_bb_bayi = $base->dbgetone("SELECT data_json FROM askep_data_list WHERE alid = 131 AND regpid = ".$regpid);
	$bb_bayi = json_decode($get_bb_bayi, true);

	// Mengambil nilai gramsds
	$berat_bayi = $bb_bayi['gramsds'];
	#e | FT-150809-TC54340

  $petugas = '';
  if ($rs->fields['eccid'] != NULL){
    $eccid = $rs->fields['eccid'];
    $petugas = $base->dbGetOne("SELECT b.name_real FROM eclaim_coder a
                      JOIN person b ON a.pid = b.pid
                      WHERE eccid= $eccid");
  }

  // DIAGNOSAFREETEXT
  $inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
  if($inap == 't'){
    $soap_latest = $base->dbQuery("SELECT * FROM kunjungan_dokter WHERE regpid = ".$regpid." ORDER BY kdid DESC limit 1");
  }else{
    $soap_latest = $base->dbQuery("SELECT * FROM ops_diagnosa WHERE regpid = ".$regpid." ORDER BY odid DESC limit 1");
  }
  $assesment = $this->getContents($soap_latest->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
  // DIAGNOSAFREETEXT
  
  $tpl->assign(array(
	'TERA_ONLY' => ($_SESSION['userdata']->pid == -1289) ? 'yes' : 'no',
        'DIAGFREE'  => nl2br($assesment[0]),
    //update_5.8.3b#1venti
  'VCHKIS_VENTILATOR'=> ($rs->fields['is_ventilator']=='t')?'checked':'',
  //update_5.8.3b#1venti
      //B: update_5.8.3b#1new
  'VAPPEARANCE_1'=> $rs->fields['appearance_1'],
  'VPULSE_1'=> $rs->fields['pulse_1'],
  'VGRIMACE_1'=> $rs->fields['grimace_1'],
  'VACTIVITY_1'=> $rs->fields['activity_1'],
  'VRESPIRATION_1'=> $rs->fields['respiration_1'],
  'VAPPEARANCE_2'=> $rs->fields['appearance_2'],
  'VPULSE_2'=> $rs->fields['pulse_2'],
  'VGRIMACE_2'=> $rs->fields['grimace_2'],
  'VACTIVITY_2'=> $rs->fields['activity_2'],
  'VRESPIRATION_2'=> $rs->fields['respiration_2'],
  //E: update_5.8.3b#1new
  'KODETRANS' => $kodetrans,
//B: update_5.8.3b#1
  'VDISDIALIZER'      => $disdializer,
  'CBDSU1'      => ($disdializer=='' && $rs->fields['dializer_single_use']=='0')?'checked':'',
  'CBDSU2'      => (($rs->fields['dializer_single_use']=='' || $rs->fields['dializer_single_use']=='1') && $disdializer=='')?'checked':'',
  'VDIALIZERSTAT'     => $rs->fields['dializer_single_use'],
  'CBPSB1'         => ($rs->fields['upgrade_class_payor'] == 'Peserta') ? 'checked="checked"' : '',
        'CBPSB2'         => ($rs->fields['upgrade_class_payor'] == 'Pemberi Kerja') ? 'checked="checked"' : '',
        'CBPSB3'         => ($rs->fields['upgrade_class_payor'] == 'Asuransi Tambahan') ? 'checked="checked"' : '',
  'VKANTONGDARAH'  => $rs->fields['kantong_darah'],
  //E: update_5.8.3b#1
  //B: update_5.8.3b#1venti
  'VTGLINTUBASI'      => ($rs->fields['tglintubasi'] != '') ? date('d-m-Y', strtotime($rs->fields['tglintubasi'])) : date('d-m-Y'),
  'VTGLEKSTUBASI'     => ($rs->fields['tglekstubasi'] != '') ? date('d-m-Y', strtotime($rs->fields['tglekstubasi'])): date('d-m-Y'),
  'VJAMINTUBASI'                  => ($rs->fields['tglintubasi'] != '') ?  date('H:i:s', strtotime($rs->fields['tglintubasi'])) : date('H:i:s'),
        'VJAMEKSTUBASI'                 => ($rs->fields['tglekstubasi'] != '') ? date('H:i:s', strtotime($rs->fields['tglekstubasi'])) : date('H:i:s'),
  //E: update_5.8.3b#1venti
	'VSTATUSSERVER'     => '', //$status_server,
    'VCOLOR'            => $colorr,
	'VDISADMIN'			=> $this->S['userdata']->is_admin == 't' ? '' : 'none',
        'DATA_ICD_10'               => json_encode($arr_icd_kode_10),
        'DATA_ICD_TYPE_10'              => json_encode($arr_icd_tipe_10),
        'DATA_ICD_9'                => json_encode($arr_icd_kode_9),
        'DATA_ICD_TYPE_9'                 => json_encode($arr_icd_tipe_9),
        'RPSELISIHVIP'              => $view_hitungan_pmk,
        'SELTAMBAHAN'               => 'Rp. '.$this->format_money($base,$hitungan_pmk),
        'PCT'                       => ($rs->fields['value_naik_kelas']=='vip')?($rs->fields['pct'])?$rs->fields['pct']:0:0,
        'FUNGSI'                    => $fungsi,
        'DISSELVIP'                 => $disselvip,
        'VIEWNAIKKELAS'             => $viewnaikkelas,
        'VCOB'                      => $vcob,
        'DISRJ'                     => $disrj,
        'DROPKELAS'                 => $dropkelas,
        'DROPJNSRAWAT'              => $dropjnsrawat,
        'REGPID'                    => $regpid, 
        'VPASIEN'                   => $rs->fields['nama_pasien'],
        'VNOREG'                    => $rs->fields['no_reg'],
        'VLAHIR'                    => $rs->fields['tanggal_lahir'],
        'VNOKA'                     => $rs->fields['no_kartu'],
        'VNIK'                     => $rs->fields['nat_id_nr'],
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
	'REGDATE'                   => date('d-m-Y',strtotime($rs->fields['tanggal_masuk'])) . " " . date('H:i:s',strtotime($rs->fields['tanggal_masuk1'])),//$rs->fields['tanggal_masuk'],        
        'DISDATE'                   => date('d-m-Y',strtotime($rs->fields['tanggal_keluar'])). " " . date('H:i:s',strtotime($rs->fields['tanggal_keluar1'])),//$rs->fields['tanggal_keluar'],    
        'SENDREGDATE'               => $rs->fields['send_reg'],    
        'SENDDISDATE'               => $rs->fields['send_dis'],    
        'PENJAMIN'                  => $rs->fields['ifirm_name'],    
        'TIPE'                      => ($rs->fields['is_inpatient']=='t')?'RI':'RJ',    
        'JNSRAWAT'                  => ($rs->fields['is_inpatient']=='t')?'INAP':'JALAN',
        'SENDJNSRAWAT'              => ($rs->fields['is_inpatient']=='t')?1:2,
        'CBG'                       => $rs->fields['cbg_code'],
        'STATUS'                    => $rs->fields['is_claim_send'] == 't' ? 'Terkirim' : '-',
        'PETUGAS'                   => $petugas,
        'SUBACUTE'                  => ($rs->fields['sub_acute']!='')?$rs->fields['sub_acute']:0,
        'CRONIC'                    => ($rs->fields['cronic']!='')?$rs->fields['cronic']:0,
        'VENTILATOR'                => ($rs->fields['ventilator']!='')?$rs->fields['ventilator']:0,
        // 'BERAT'                     => ($rs->fields['weight']!='')?ROUND($rs->fields['weight'],2) :0,
	 'BERAT'                     => ($berat_bayi !='')?ROUND($berat_bayi) :0, #FT-150809-TC54340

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
        'ROWNAIKKELAS'              => ($rs->fields['naik_kelas']=='t'  || $rs->fields['ket_naik'] == 'naik' )?'':'none',
        'VCHECKNAIK'                => ($rs->fields['naik_kelas']=='t' || $rs->fields['ket_naik'] == 'naik')?'checked="checked"':'',
        'LOASNAIKKELAS'             => $rs->fields['los_naik_kelas'],
        'CHKK2'                     => ($rs->fields['value_naik_kelas']=='kelas_2' || $rs->fields['ket_naik_kelasnya'] == '2')?'checked="checked"':'',
        'CHKK1'                     => ($rs->fields['value_naik_kelas']=='kelas_1' || $rs->fields['ket_naik_kelasnya'] == '1' )?'checked="checked"':'',
        'CHKKVIP'                   => ($rs->fields['value_naik_kelas']=='vip' || $rs->fields['ket_naik_kelasnya'] == 'vip' )?'checked="checked"':'',
        'CHKKVVIP'                   => ($rs->fields['value_naik_kelas']=='vvip' || $rs->fields['ket_naik_kelasnya'] == 'vvip' )?'checked="checked"':'',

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
          'VTOTALNUM'       => $total,//update_5.8.3b#1

        'JENISRAWAT'                => ($rs->fields['is_inpatient']=='t')?'Rawat Inap Kelas '.$rs->fields['kelas_kirim'].' ('.$rs->fields['los'].' hari)':'Rawat Jalan',
        'INFO'                      => $coder.' @'. $rs->fields['tgl_grouping_new'].' &bull; &bull; '.$kelas_rs.' &bull; &bull; Tarif : '.$rs->fields['nama_tarif'],
        'SPECIALCMG'                => $send_special_cmg,

        'FINALISASI'                => ($rs->fields['finalisasi']=='t')?'FINAL':'BELUM FINAL',
        'FINALISASICOLOR'           => ($rs->fields['finalisasi']=='t')?'green':'red',

          'tarif_rs'                                  => $this->format_money($base,$rs->fields['dijamin']),
          'tarif_rs_noformat'           => $rs->fields['dijamin'],
	  
	'tarif_rs_non_bedah'                        => ($rs->fields['tarif_rs_non_bedah'])?@intval($rs->fields['tarif_rs_non_bedah']):0,
	'tarif_rs_non_bedah_format'                        => ($rs->fields['tarif_rs_non_bedah'])?$this->format_money($base,@intval($rs->fields['tarif_rs_non_bedah'])):0,
          'tarif_rs_bedah'                            => ($rs->fields['tarif_rs_bedah'])?@intval($rs->fields['tarif_rs_bedah']):0,
          'tarif_rs_bedah_format'                            => ($rs->fields['tarif_rs_bedah'])?$this->format_money($base,@intval($rs->fields['tarif_rs_bedah'])):0,
          'tarif_rs_konsultasi'                       => ($rs->fields['tarif_rs_konsultasi'])?@intval($rs->fields['tarif_rs_konsultasi']):0,
          'tarif_rs_konsultasi_format'                       => ($rs->fields['tarif_rs_konsultasi'])?$this->format_money($base,@intval($rs->fields['tarif_rs_konsultasi'])):0,
          'tarif_rs_tenaga_ahli'                      => ($rs->fields['tarif_rs_tenaga_ahli'])?@intval($rs->fields['tarif_rs_tenaga_ahli']):0,
          'tarif_rs_tenaga_ahli_format'                      => ($rs->fields['tarif_rs_tenaga_ahli'])?$this->format_money($base,@intval($rs->fields['tarif_rs_tenaga_ahli'])):0,
          'tarif_rs_keperawatan'                      => (($rs->fields['tarif_rs_keperawatan'])?@intval($rs->fields['tarif_rs_keperawatan']):0),
          'tarif_rs_keperawatan_format'                      => (($rs->fields['tarif_rs_keperawatan'])?$this->format_money($base,@intval($rs->fields['tarif_rs_keperawatan'])):0),
          'tarif_rs_penunjang'                        => ($rs->fields['tarif_rs_penunjang'])?@intval($rs->fields['tarif_rs_penunjang']):0,
          'tarif_rs_penunjang_format'                        => ($rs->fields['tarif_rs_penunjang'])?$this->format_money($base,@intval($rs->fields['tarif_rs_penunjang'])):0,
          'tarif_rs_radiologi'                        => ($rs->fields['tarif_rs_radiologi'])?@intval($rs->fields['tarif_rs_radiologi']):0,
          'tarif_rs_radiologi_format'                        => ($rs->fields['tarif_rs_radiologi'])?$this->format_money($base,@intval($rs->fields['tarif_rs_radiologi'])):0,
          'tarif_rs_laboratorium'                     => ($rs->fields['tarif_rs_laboratorium'])?@intval($rs->fields['tarif_rs_laboratorium']):0,
          'tarif_rs_laboratorium_format'                     => ($rs->fields['tarif_rs_laboratorium'])?$this->format_money($base,@intval($rs->fields['tarif_rs_laboratorium'])):0,
          'tarif_rs_pelayanan_darah'                  => ($rs->fields['tarif_rs_pelayanan_darah'])?@intval($rs->fields['tarif_rs_pelayanan_darah']):0,
          'tarif_rs_pelayanan_darah_format'                  => ($rs->fields['tarif_rs_pelayanan_darah'])?$this->format_money($base,@intval($rs->fields['tarif_rs_pelayanan_darah'])):0,
          'tarif_rs_rehabilitasi'                     => ($rs->fields['tarif_rs_rehabilitasi'])?@intval($rs->fields['tarif_rs_rehabilitasi']):0,
          'tarif_rs_rehabilitasi_format'                     => ($rs->fields['tarif_rs_rehabilitasi'])?$this->format_money($base,@intval($rs->fields['tarif_rs_rehabilitasi'])):0,
          'tarif_rs_kamar'                            => ($rs->fields['tarif_rs_kamar'])?@intval($rs->fields['tarif_rs_kamar']):0,
          'tarif_rs_kamar_format'                            => ($rs->fields['tarif_rs_kamar'])?$this->format_money($base,@intval($rs->fields['tarif_rs_kamar'])):0,
          'tarif_rs_rawat_intensif'                   => ($rs->fields['tarif_rs_rawat_intensif'])?@intval($rs->fields['tarif_rs_rawat_intensif']):0,
          'tarif_rs_rawat_intensif_format'                   => ($rs->fields['tarif_rs_rawat_intensif'])?$this->format_money($base,@intval($rs->fields['tarif_rs_rawat_intensif'])):0,
          'tarif_rs_obat'                             => ($rs->fields['tarif_rs_obat'])?@intval($rs->fields['tarif_rs_obat']):0,
          'tarif_rs_obat_format'                             => ($rs->fields['tarif_rs_obat'])?$this->format_money($base,@intval($rs->fields['tarif_rs_obat'])):0,
          'tarif_rs_obat_kemoterapi'                             => ($rs->fields['tarif_rs_obat_kemoterapi'])?@intval($rs->fields['tarif_rs_obat_kemoterapi']):0,
          'tarif_rs_obat_kemoterapi_format'                             => ($rs->fields['tarif_rs_obat_kemoterapi'])?$this->format_money($base,@intval($rs->fields['tarif_rs_obat_kemoterapi'])):0,
          'tarif_rs_obat_kronis'                             => ($rs->fields['tarif_rs_obat_kronis'])?@intval($rs->fields['tarif_rs_obat_kronis']):0,
          'tarif_rs_obat_kronis_format'                             => ($rs->fields['tarif_rs_obat_kronis'])?$this->format_money($base,@intval($rs->fields['tarif_rs_obat_kronis'])):0,
          'tarif_rs_alkes'                            => ($rs->fields['tarif_rs_alkes'])?@intval($rs->fields['tarif_rs_alkes']):0,
          'tarif_rs_alkes_format'                            => ($rs->fields['tarif_rs_alkes'])?$this->format_money($base,@intval($rs->fields['tarif_rs_alkes'])):0,
          'tarif_rs_bmhp'                             => ($rs->fields['tarif_rs_bmhp'])?@intval($rs->fields['tarif_rs_bmhp']):0,
          'tarif_rs_bmhp_format'                             => ($rs->fields['tarif_rs_bmhp'])?$this->format_money($base,@intval($rs->fields['tarif_rs_bmhp'])):0,
          'tarif_rs_sewa_alat'                        => ($rs->fields['tarif_rs_sewa_alat'])?@intval($rs->fields['tarif_rs_sewa_alat']):0,
          'tarif_rs_sewa_alat_format'                        => ($rs->fields['tarif_rs_sewa_alat'])?$this->format_money($base,@intval($rs->fields['tarif_rs_sewa_alat'])):0,

//B: update_5.8.0b#1
            'CARAMASUK'                                 => $cb_mas,
            'VSISTOLE'                                  => $sistole,
            'VDIASTOLE'                                 => $diastole,
            //E: update_5.8.0b#1
            //B: update_data_clinis_from_eclaim
            //B: update_5.8.3b#1
        'CHKDIAL0'                  => $rs->fields['dializer_single_use'] == '0' ? 'checked="checked"' : '',
        'CHKDIAL1'                                  => $rs->fields['dializer_single_use'] == '1' ? 'checked="checked"' : '',
        'VUSIA_KEHAMILAN'               => $rs->fields['usia_kehamilan'],
        'VGRAVIDA'                  => $rs->fields['gravida'] ? $rs->fields['gravida'] : $vgravida,
        'VPARTUS'                   => $rs->fields['partus'] ? $rs->fields['partus'] : $vpartus,
        'VABORTUS'                  => $rs->fields['abortus'] ? $rs->fields['abortus'] : $vabortus,
        'CHKONSET1'                 => $rs->fields['onset_kontraksi'] == 'spontan' ? 'checked="checked"' : '',
        'CHKONSET2'                                 => $rs->fields['onset_kontraksi'] == 'induksi' ? 'checked="checked"' : '',
        'CHKONSET3'                                 => $rs->fields['onset_kontraksi'] == 'non_spontan_non_induksi' ? 'checked="checked"' : '',
        'VDISP_APGAR'               => $is_apgar == true ? '' : 'none',

        'VAPPEAR_1'                                 => $rs->fields['appear_1'] ? $rs->fields['appear_1'] : $vappear_1,
            'VPULSE_1'                                  => $rs->fields['pulse_1'] ? $rs->fields['pulse_1'] : $pulse_1,
            'VGRIMACE_1'                                => $rs->fields['grimace_1'] ? $rs->fields['grimace_1'] : $grimace_1,
            'VACTIVITY_1'                               => $rs->fields['activity_1'] ? $rs->fields['activity_1'] : $activity_1,
            'VRESP_1'                                   => $rs->fields['resp_1'] ? $rs->fields['resp_1'] : $resp_1,
            'VAPPEAR_5'                                 => $rs->fields['appear_5'] ? $rs->fields['appear_5'] : $vappear_5,
            'VPULSE_5'                                  => $rs->fields['pulse_5'] ? $rs->fields['pulse_5'] : $pulse_5,
            'VGRIMACE_5'                                => $rs->fields['grimace_5'] ? $rs->fields['grimace_5'] : $grimace_5,
            'VACTIVITY_5'                               => $rs->fields['activity_5'] ? $rs->fields['activity_5'] : $activity_5,
            'VRESP_5'                                   => $rs->fields['resp_5'] ? $rs->fields['resp_5'] : $resp_5,
        //E: update_5.8.3b#1
	  	  //B: update_ina_grouper
        //E: update_data_clinis_from_eclaim

	    'MDC'                                       => (($rs->fields['mdc_number'] != '') ? "[".$rs->fields['mdc_number']."] " : "").$rs->fields['mdc_description'],
            'DRG'                                       => (($rs->fields['drg_code'] != '') ? "[".$rs->fields['drg_code']."] " : "").$rs->fields['drg_description'],
	    'DIAGINASEND'                               => $diaginasend,
            'PROINASEND'                                => $proinasend,
	    //E: update_ina_grouper
//B: changelog_20221221_20230106_sitb
            'VSITB'                                     => $rs->fields['nomor_register_sitb'],
            'VIS_VALID_SITB'                            => $rs->fields['status_sitb'] == 'VALID' ? 't' : 'f',
            'VTXT_STATUS_SITB'                          => $rs->fields['detail_resp_sitb'],
            'VCHKIS_PASIEN_TB'                          => $rs->fields['status_sitb'] == 'VALID' ? 'checked="checked"' : '',
            'VIS_FINALISASI'                            => $rs->fields['finalisasi'],
            //E: changelog_20221221_20230106_sitb
      
            'BPID' => $base->dbGetOne("SELECT bpid FROM bill_patient WHERE regpid = $regpid limit 1"),
            'SID' => MYSID,
            'PID' => $rs->fields['pid'],
            'VIDRG' => $rs->fields['hcbgid'] != '' ? '' : 'none'

      ));
      $this->tpl =& $tpl;
    
    }

function sub_patient_icd10($base){
	//if ($this->S['userdata']->pid == 1) $base->db->debug = true;	
	$regpid = $this->get_var('regpid');
    	
	$sql = "SELECT b.nama, b.kode, a.is_utama
          FROM patient_icd a
          LEFT JOIN icd10 b ON (a.icdid=b.icdid)
          WHERE a.regpid = $regpid
          ORDER BY a.is_utama DESC";

  $rs = $base->dbQuery($sql);

	$dtJSON = array();
    
	while(!$rs->EOF){
    $dtJSON[] = $rs->fields;
    $rs->moveNext();
  }
     
    die(json_encode($dtJSON));
	}

function sub_patient_icd9($base){
	$regpid = $this->get_var('regpid');

	$sql = "SELECT b.code, b.str FROM patient_icd9 a
		LEFT JOIN icd9_rel b ON a.aui = b.aui
		WHERE regpid = $regpid";

	$rs = $base->dbQuery($sql);

	$dtJSON = array();

        while(!$rs->EOF)
        {
                $dtJSON[] = $rs->fields;
                $rs->moveNext();
        }


        die(json_encode($dtJSON));
}

  function sub_get_icd9($base){
	  $aui = $this->get_var('aui');

        $sql = "SELECT a.aui,a.cui,a.code,a.str,(SELECT nextval('patient_icd9_picd9_seq'::regclass)) as id 
                                FROM icd9_rel a LEFT JOIN icd9 b ON (a.aui = b.paui)
                WHERE b.paui IS NULL AND a.aui='{$aui}'";
    
	  $rs  = $base->dbQuery($sql);

    	$dtJSON = array();
    	if($rs->EOF)
    	{
      		$dtJSON[] = array('status'=>'0');
    	}
    	else
    	{
      		$dtJSON[] = array('status'=>'1');
      
	  while(!$rs->EOF)
      	{
        	$dtJSON[] = $rs->fields;
        	$rs->moveNext();
      	}
    	}

    die(json_encode($dtJSON));
  }

  function sub_search_icd9($base){
		//if( $this->S['userdata']->pid == '1' ) $base->db->debug=1;
		$key = $this->get_var('q');
		
		$sql= "SELECT code, COALESCE(code, '') || ' - ' || COALESCE(str, '') as str, validcode
          FROM icd9_rel
          WHERE icd9_2010 = 't'
          AND (lower(str) LIKE lower('%".$key."%') 
          OR replace(lower(code), '.', '') LIKE lower('%".$key."%')
          OR lower(code) LIKE lower('%".$key."%')
          )
          ORDER BY
            CASE 
              WHEN code ~ '^[0-9]+(\.[0-9]+)*$'  -- hanya angka & titik
              THEN string_to_array(code, '.')::int[]
            END,
            code
          ";
		
		$rs  = $base->dbQuery($sql);
    $arr = array();

		while(!$rs->EOF)
		{    
      $arr[] = array(
        'str'       => $rs->fields['str'],
        'code'       => $rs->fields['code'],
        'validcode' => $rs->fields['validcode']
      );
			$rs->moveNext();
		}
		
		header('Content-Type: application/json; charset=UTF-8');
		die(json_encode($arr));
	}

  function sub_search_icd9_inacbg($base){
		//if( $this->S['userdata']->pid == '1' ) $base->db->debug=1;
		$key = $this->get_var('q');
		
		$sql= "SELECT aui, COALESCE(code, '') || ' - ' || COALESCE(str, '') as str 
          FROM icd9_rel
          WHERE icd9_2010 = 't' AND im = 'f' AND validcode_inacbg = 't'
          AND (lower(str) LIKE lower('%".$key."%') 
          OR replace(lower(code), '.', '') LIKE lower('%".$key."%')
          OR lower(code) LIKE lower('%".$key."%')
          )
          ORDER BY
            CASE 
              WHEN code ~ '^[0-9]+(\.[0-9]+)*$'  -- hanya angka & titik
              THEN string_to_array(code, '.')::int[]
            END,
            code
          ";
		
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
      echo ($rs->fields['str'].'|'.$rs->fields['aui']."\n");
			$rs->moveNext();
		}
		
		die();
	}

  function sub_search_icd10_inacbg($base){
    $key = $this->get_var('q');

    $sql= "SELECT kode, nama, 
            COALESCE(kode, '') || ' - ' || COALESCE(nama, '') as str
            FROM icd10
            WHERE icd2010 = 't' AND im = 'f' AND validcode_inacbg = 't'
            AND (lower(nama) LIKE lower('%".$key."%') 
                OR replace(lower(kode), '.', '') LIKE lower('%".$key."%')
                OR lower(kode) LIKE lower('%".$key."%')
              )
              ORDER BY
            CASE 
              WHEN kode ~ '^[0-9]+(\.[0-9]+)*$'  -- hanya angka & titik
              THEN string_to_array(kode, '.')::int[]
            END,
            kode
          ";
		
		$rs  = $base->dbQuery($sql);
    while(!$rs->EOF)
    {    
      echo ($rs->fields['str'].'|'.$rs->fields['kode']."\n");
      $rs->moveNext();
    }
    
    die();
  }

  function sub_search_icd10($base){
		// if( $this->S['userdata']->pid == '1' ) $base->db->debug=1;
		$key = $this->get_var('q');
		
		$sql= "SELECT kode, validcode, accpdx, asterisk, nama, 
            COALESCE(kode, '') || ' - ' || COALESCE(nama, '') as str
            FROM icd10
            WHERE icd2010 = 't' 
            AND (lower(nama) LIKE lower('%".$key."%') 
                OR replace(lower(kode), '.', '') LIKE lower('%".$key."%')
                OR lower(kode) LIKE lower('%".$key."%')
              )
              ORDER BY
              CASE 
                WHEN kode ~ '^[0-9]+(\.[0-9]+)*$'  -- hanya angka & titik
                THEN string_to_array(kode, '.')::int[]
              END,
              kode
          ";
		
		$rs  = $base->dbQuery($sql);
    $arr = array();
    
		while(!$rs->EOF)
		{    
      $arr[] = array(
        'str'       => $rs->fields['str'],
        'kode'      => $rs->fields['kode'],
        'nama'      => $rs->fields['nama'],
        'validcode' => ($rs->fields['validcode'] == 't') ? 't' : 'f',
        'accpdx'    => ($rs->fields['accpdx'] == 't') ? 't' : 'f',
        'asterisk'  => ($rs->fields['asterisk'] == 't') ? 't' : 'f'
      );
			$rs->moveNext();
		}
 
		die(json_encode($arr));
	}

  function sub_get_diagnosa($base){
    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $sep = $this->get_var('sep');

    $request = array(
      "metadata"  => array(
        "method"    => "idrg_diagnosa_get"
      ),
      "data"      => array(
        "nomor_sep" => $sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      die($response);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      die($ok);
    }
  }

  function sub_get_prosedur($base){
    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $sep = $this->get_var('sep');

    $request = array(
      "metadata"  => array(
        "method"    => "idrg_procedure_get"
      ),
      "data"      => array(
        "nomor_sep" => $sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      die($response);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      die($ok);
    }
  }

  function sub_set_diagnosa($base){
    $diagnosa = $this->get_var('diagnosa');
    $sep      = $this->get_var('sep');
    $regpid   = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "idrg_diagnosa_set",
        "nomor_sep"   => $sep
        ),
      "data"      => array(
        "diagnosa"    => $diagnosa
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['icd10_idrg'] = $diagnosa;

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    die($response);
  }

  function sub_set_prosedur($base){
    $prosedur = $this->get_var('prosedur');
    $sep      = $this->get_var('sep');
    $regpid   = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"    => "idrg_procedure_set",
        "nomor_sep" => $sep
      ),
      "data"      => array(
        "procedure" => $prosedur
      ),
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['icd9_idrg'] = $prosedur;

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    die($response);
  }

  function sub_idrg_grouping($base){
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $regpid   = $this->get_var('regpid');
    $no_sep   = $this->get_var('no_sep');
    $pid_user = $this->S['userdata']->pid;

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $jenis_rawat = $base->dbGetOne("SELECT (CASE WHEN current_dept_nr = 5 THEN 'Rawat Inap' ELSE 'Rawat Jalan' END ) AS jenis_rawat FROM regpatient WHERE regpid = $regpid
");

    $request = array(
      "metadata" => array(
        "method"    => "grouper",
        "stage"     => "1",
        "grouper"   => "idrg"
      ),
      "data"     => array(
        "nomor_sep" => $no_sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];
    $mdc_number      = $response_log['response_idrg']['mdc_number'];
    $mdc_description = $response_log['response_idrg']['mdc_description'];
    $drg_code        = $response_log['response_idrg']['drg_code'];
    $drg_description = $response_log['response_idrg']['drg_description'];

    $mdc_color       = (strpos($mdc_description, 'Unrelated') !== false) ? 'red' : 'black';
    $drg_color       = $mdc_color == 'red' ? 'red' : 'black';

    $date = date("d M Y G:i");
    $formatted_date = sprintf("%02d %s %d %02d:%02d", date("d"), date("M"), date("Y"), date("G"), date("i"));
    
    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['drg_code']         = $drg_code;
      $record['drg_description']  = $drg_description;
      $record['mdc_number']       = $mdc_number;
      $record['mdc_description']  = $mdc_description;
      $record['is_final_idrg']    = 'f';
      $record['is_claim_send']    = 'f';
      $record['modify_id']        = $this->S['userdata']->pid;
      $record['modify_time']      = 'now()';

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    $arr = array(
      "response_code"   => $codestatus,
      "response_msg"    => $message,
      "mdc_num"         => $mdc_number,
      "mdc_desc"        => $mdc_description,
      "drg_code"        => $drg_code,
      "drg_desc"        => $drg_description,
      "info"            => "iDRG @ " . $formatted_date,
      "mdc_color"       => $mdc_color,
      "drg_color"       => $drg_color,
      'status'          => 'normal',
      'header'          => 'Hasil Grouping iDRG',
      'bg_color_header' => '#fff',
      'bg_color_body'   => '#fff'
    );

    die(json_encode($arr));       
  }

  function sub_idrg_final($base){
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $regpid   = $this->get_var('regpid');
    $pid_user = $this->S['userdata']->pid;
    $no_sep   = $this->get_var('no_sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;    

    $request = array(
      "metadata"  => array(
        "method"      => "idrg_grouper_final"
        ),
      "data"      => array(
        "nomor_sep"   => $no_sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus           = $response_log['metadata']['code'];
    $message              = $response_log['metadata']['message'];

    $date = date("d M Y G:i");
    $formatted_date = sprintf("%02d %s %d %02d:%02d", date("d"), date("M"), date("Y"), date("G"), date("i"));

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['is_final_idrg'] = 't';
      $record['modify_id']     = $this->S['userdata']->pid;
      $record['modify_time']   = 'now()';

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    $arr = array(
      "response_code"     => $codestatus,
      "response_msg"      => $message,
      "status"            => 'Final',
      "header"            => 'Hasil Grouping iDRG - Final',
      "bg_color_header"   => '#ccddcc',
      "bg_color_body"     => '#eeffee',
    );

    die(json_encode($arr));
  }

  function sub_idrg_edit($base){
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $regpid = $this->get_var('regpid');
    $no_sep = $this->get_var('no_sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg; 

    $request = array(
      "metadata"  => array(
        "method"      => "idrg_grouper_reedit"
        ),
      "data"      => array(
        "nomor_sep"   => $no_sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }
    
    $codestatus           = $response_log['metadata']['code'];
    $message              = $response_log['metadata']['message'];

    $date = date("d M Y G:i");
    $formatted_date = sprintf("%02d %s %d %02d:%02d", date("d"), date("M"), date("Y"), date("G"), date("i"));

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['is_final_idrg']    = 'f';
      $record['is_claim_send']    = 'f';
      $record['is_final_inacbg']  = 'f';
      $record['modify_id']        = $this->S['userdata']->pid;
      $record['modify_time']      = 'now()';
      

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }



    $arr = array(
      "response_code"     => $codestatus,
      "response_msg"      => $message,
      "status"            => 'normal',
      "header"            => 'Hasil Grouping iDRG',
      "bg_color_header"   => '#fff',
      "bg_color_body"     => '#fff',
    );

    die(json_encode($arr));
  }

  function sub_import_idrg_to_inacbg($base){
    $sep   = $this->get_var('sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;    

    $request = array(
      "metadata"  => array(
        "method"    => "idrg_to_inacbg_import"
      ),
      "data"      => array(
        "nomor_sep" => $sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }    

    $codestatus     = $response_log['metadata']['code'];
    $message        = $response_log['metadata']['message'];
    $diagnosa       = $response_log['data']['diagnosa']['expanded'];
    $prosedur       = $response_log['data']['procedure']['expanded'];

    $arr  = array(
      "response_code" => $codestatus,
      "response_msg"  => $message,
      "diagnosa"      => $diagnosa,
      "prosedur"      => $prosedur
    );

    die(json_encode($arr));
  }

  function sub_get_diagnosa_inacbg($base){
    $sep = $this->get_var('sep');
    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"    => "inacbg_diagnosa_get"
      ),
      "data"      => array(
        "nomor_sep" => $sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      die($response);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      die($ok);
    }
  }

  function sub_get_prosedur_inacbg($base){
    $sep = $this->get_var('sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"    => "inacbg_procedure_get"
      ),
      "data"      => array(
        "nomor_sep" => $sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      die($response);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      die($ok);
    }
  }

  function sub_set_diagnosa_inacbg($base){
    $diagnosa = $this->get_var('diagnosa');
    $sep      = $this->get_var('sep');
    $regpid   = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "inacbg_diagnosa_set",
        "nomor_sep"   => $sep
        ),
      "data"      => array(
        "diagnosa"    => $diagnosa
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['icd10'] = $diagnosa;

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      }
    }

    die($response);
  }

  function sub_set_prosedur_inacbg($base){
    $prosedur = $this->get_var('prosedur');
    $sep      = $this->get_var('sep');
    $regpid   = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"    => "inacbg_procedure_set",
        "nomor_sep" => $sep
      ),
      "data"      => array(
        "procedure" => $prosedur
      ),
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['icd9'] = $prosedur;

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    die($response);
  }

  function sub_inacbg_grouping_1($base){
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $regpid = $this->get_var('regpid');
    $no_sep = $this->get_var('no_sep');
    $eccid  = ($this->S['userdata']->pid != '') ? $base->dbGetOne("select eccid from eclaim_coder where status='t' AND pid=".$this->S['userdata']->pid) : NULL ;

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata" => array(
        "method"    => "grouper",
        "stage"     => "1",
        "grouper"   => "inacbg"
      ),
      "data"     => array(
        "nomor_sep" => $no_sep
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];
    $cbg_code        = $response_log['response_inacbg']['cbg']['code'];
    $cbg_description = $response_log['response_inacbg']['cbg']['description'];
    $base_tariff     = $response_log['response_inacbg']['base_tariff'];
    $tariff          = $response_log['response_inacbg']['tariff'];
    $kelas           = $response_log['response_inacbg']['kelas'];
    $inacbg_version  = $response_log['response_inacbg']['inacbg_version'];

    $special_cmg_option = $response_log['special_cmg_option'];
    $tipe_sp            = $special_cmg_option['0']['type'];
    $tipe_spros         = $special_cmg_option['1']['type'];
    $tipe_si            = $special_cmg_option['2']['type'];
    $tipe_sd            = $special_cmg_option['3']['type'];

    if ($tipe_sp!=''){
      $selectSP      = "<select name='special_SP' id='special_SP' onchange=\"inacbg_grouping_2()\"><option>None</option>";
      $selectSPROS   = "<select name='special_SPROS' id='special_SPROS' onchange=\"inacbg_grouping_2()\"><option>None</option>";
      $selectSD      = "<select name='special_SD' id='special_SD' onchange=\"inacbg_grouping_2()\"><option>None</option>";
      $selectSI      = "<select name='special_SI' id='special_SI' onchange=\"inacbg_grouping_2()\"><option>None</option>";

      $s_sp          = '';
      $s_spro        = '';
      $s_si          = '';
      $s_sd          = '';
      
      if (is_array($special_cmg_option)) {
        foreach ($special_cmg_option as $row) {
          $tipe   = $row['type'];

          if ($tipe =='Special Procedure'){
              $selectSP     .= "<option value=".$row['code'].">".$row['description']."</option>";
              $s_sp         .= $row['code'].'|'.$row['description'].',';
          }else if ($tipe=='Special Prosthesis'){
              $selectSPROS  .= "<option value=".$row['code'].">".$row['description']."</option>";
              $s_spro       .= $row['code'].'|'.$row['description'].',';
          }else if ($tipe=='Special Drug'){
              $selectSD     .= "<option value=".$row['code'].">".$row['description']."</option>";
              $s_sd         .= $row['code'].'|'.$row['description'].',';
          } else if ($tipe=='Special Investigation'){  #b| QC-151344-TC54546
              $selectSI     .= "<option value=".$row['code'].">".$row['description']."</option>";
              $s_si         .= ($s_si == '') ? '' : ',';
              $s_si         .= $row['code'].'|'.$row['description'].',';
          } #e | QC-151344-TC54546
        }
      }
      $selectSP        .= "</select>";
      $selectSPROS     .= "</select>";
      $selectSD        .= "</select>";
      $selectSI        .= "</select>"; # QC-151344-TC54546      
    }

    if($special_cmg_option == ''){
      $selectSP      = "<select style='width:50%' name='special_SP' id='special_SP' disabled><option value='none'>None</option></select>";
      $selectSPROS   = "<select style='width:50%' name='special_SPROS' id='special_SPROS' disabled><option value='none'>None</option></select>";
      $selectSD      = "<select style='width:50%' name='special_SD' id='special_SD' disabled><option value='none'>None</option></select>";
      $selectSI      = "<select style='width:50%' name='special_SI' id='special_SI' disabled><option value='none'>None</option></select>";
    }

    $date = date("d M Y G:i");
    $formatted_date = sprintf("%02d %s %d %02d:%02d", date("d"), date("M"), date("Y"), date("G"), date("i"));

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['cbg_code']         = $cbg_code;
      $record['description']      = $cbg_description;
      $record['tarif_cbg']        = $base_tariff;
      $record['is_final_inacbg']  = 'f';
      $record['s_procedure']      = $s_sp;
      $record['s_prothesis']      = $s_spro;
      $record['s_sinv']           = $s_si;
      $record['s_drug']           = $s_sd;
      $record['eccid']            = $eccid;
      $record['tgl_grouping']     = 'now()';
      $record['inacbg_version']   = $inacbg_version;
      $record['modify_id']        = $this->S['userdata']->pid;
      $record['modify_time']      = 'now()';

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }else{
      $cbg_code = 'X-';
    }

    $header           = 'Hasil Grouping INACBG';
    $status           = 'normal';
    $bg_color_header  = '#fff';
    $bg_color_body    = '#fff';
    $pointer_events   = 'auto';

    $arr = array(
      "response_code"   => $codestatus,
      "response_msg"    => $message,
      "info"            => "INACBG @ " . $formatted_date,
      "cbg_code"        => $cbg_code,
      "cbg_description" => $cbg_description,
      "base_tariff"     => $base_tariff != null ? $base_tariff : 0,
      "tariff"          => $tariff != null ? $tariff : 0,
      "kelas"           => $kelas,
      "inacbg_version"  => $inacbg_version,
      "selectSP"        => $selectSP,
      "selectSPROS"     => $selectSPROS,
      "selectSD"        => $selectSD,
      "selectSI"        => $selectSI,
      'status'          => $status,
      'header'          => $header,
      'bg_color_header' => $bg_color_header,
      'bg_color_body'   => $bg_color_body,
      'pointer_events'  => $pointer_events,
      'is_final_inacbg' => 'f'
    );

    die(json_encode($arr)); 
  }

  function sub_inacbg_grouping_2($base){
    $no_sep       = $this->get_var('no_sep');
    $regpid       = $this->get_var('regpid');
    $special_cmg  = $this->get_var('special_cmg');
    $sp           = $this->get_var('sp');
    $spro         = $this->get_var('spro');
    $si           = $this->get_var('si');
    $sd           = $this->get_var('sd');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;


    $request = array(
      "metadata" => array(
        "method"    => "grouper",
        "stage"     => "2",
        "grouper"   => "inacbg"
      ),
      "data"     => array(
        "nomor_sep"   => $no_sep,
        "special_cmg" => $special_cmg
      )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];
    $cbg_code        = $response_log['response_inacbg']['cbg']['code'];
    $cbg_description = $response_log['response_inacbg']['cbg']['description'];
    $base_tariff     = $response_log['response_inacbg']['base_tariff'];
    $tariff          = $response_log['response_inacbg']['tariff'];
    $kelas           = $response_log['response_inacbg']['kelas'];
    $inacbg_version  = $response_log['response_inacbg']['inacbg_version'];
    $special_cmg     = $response_log['response_inacbg']['special_cmg'];

    $sp_code = $sp_desc = $sp_tariff = $spros_code = $spros_desc = $spros_tariff 
    = $sd_code = $sd_desc = $sd_tariff = $si_code = $si_desc = $si_tariff = '';

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['cbg_code']     = $cbg_code;
      $record['description']  = $cbg_description;
      $record['tarif_cbg']    = $base_tariff;
      $record['tgl_grouping'] = 'now()';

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
      $record['special_cmg_inv']                   = $row['code'];
      $record['special_cmg_inv_desc']              = $row['description'];
      $record['tarif_sinv']                        = $row['tariff'];
      /* end di kosongkan dulu*/

      if (is_array($special_cmg)){
        foreach ($special_cmg as $row) {
          $tipe   = $row['type'];

          if ($tipe =='Special Procedure'){
            $record['special_cmg_procedure']      = $sp_code      = $row['code'];
            $record['special_cmg_procedure_desc'] = $sp_desc      = $row['description'];
            $record['tarif_sp']                   = $sp_tariff    = $row['tariff'];
          }else if ($tipe=='Special Prosthesis'){
            $record['special_cmg_prosthesis']     = $spros_code   = $row['code'];
            $record['special_cmg_prosthesis_desc']= $spros_desc   = $row['description'];
            $record['tarif_prothesis']            = $spros_tariff = $row['tariff'];
          }else if ($tipe=='Special Drug'){
            $record['special_cmg_drug']           = $sd_code      = $row['code'];
            $record['special_cmg_drug_desc']      = $sd_desc      = $row['description'];
            $record['tarif_sdrug']                = $sd_tariff    = $row['tariff'];
          } else if ($tipe=='Special Investigation'){
            $record['special_cmg_inv']            = $si_code      = $row['code'];
            $record['special_cmg_inv_desc']       = $si_desc      = $row['description'];
            $record['tarif_sinv']                 = $si_tariff    = $row['tariff'];
          }
        }
      }

      $record['cmg_selected_sp']                  = $sp;
      $record['cmg_selected_spro']                = $spro;
      $record['cmg_selected_sinv']                = $si;
      $record['cmg_selected_sdrug']               = $sd;
      $record['is_final_inacbg']                  = 'f';

      $sql    = $base->db->getUpdateSQL($rs,$record);
      $res    = $base->dbQuery($sql);

      if($base->db->debug==true)
      {
        $base->db->rollBackTrans();
        die('error : Debug');
      }

      if ($res){
        $base->db->commitTrans(); 
      }else{
        $base->db->rollBackTrans();
      } 
    }

    $arr = array(
      "response_code"   => $codestatus,
      "response_msg"    => $message,
      "info"            => "INACBG @ " . $formatted_date,
      "cbg_code"        => $cbg_code,
      "cbg_description" => $cbg_description,
      "base_tariff"     => $base_tariff,
      "tariff"          => $tariff,
      "kelas"           => $kelas,
      "inacbg_version"  => $inacbg_version,
      "sp_code"         => $sp_code, 
      "sp_desc"         => $sp_desc,
      "sp_tariff"       => $sp_tariff,
      "spros_code"      => $spros_code,
      "spros_desc"      => $spros_desc,
      "spros_tariff"    => $spros_tariff,
      "sd_code"         => $sd_code,
      "sd_desc"         => $sd_desc,
      "sd_tariff"       => $sd_tariff,
      "si_code"         => $si_code,
      "si_desc"         => $si_desc,
      "si_tariff"       => $si_tariff
    );

    die(json_encode($arr)); 
  }

  function sub_inacbg_final($base){
    $regpid   = $this->get_var('regpid');
    $pid_user = $this->S['userdata']->pid;
    $no_sep   = $this->get_var('no_sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "inacbg_grouper_final"
        ),
      "data"      => array(
        "nomor_sep"   => $no_sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus           = $response_log['metadata']['code'];
    $message              = $response_log['metadata']['message'];
    
    if ($codestatus == 200){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['modify_id']        = $pid_user;
      $record['modify_time']      = 'now()';
      $record['is_final_inacbg']  = 't';

      $sql  = $base->db->getUpdateSQL($rs,$record);
      $ok   = $base->dbQuery($sql);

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
    }

    $arr = array(
      "response_code"     => $codestatus,
      "response_msg"      => $message,
      "status"            => 'Final',
      "header"            => 'Hasil Grouping INACBG - Final',
      "bg_color_header"   => '#ccddcc',
      "bg_color_body"     => '#eeffee',
    );

    die(json_encode($arr));
  }

  function sub_inacbg_edit($base){
    $regpid   = $this->get_var('regpid');
    $pid_user = $this->S['userdata']->pid;
    $no_sep   = $this->get_var('no_sep');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "inacbg_grouper_reedit"
        ),
      "data"      => array(
        "nomor_sep"   => $no_sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus           = $response_log['metadata']['code'];
    $message              = $response_log['metadata']['message'];
    
    if ($codestatus == 200){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['modify_id']        = $pid_user;
      $record['modify_time']      = 'now()';
      $record['is_final_inacbg']  = 'f';

      $sql  = $base->db->getUpdateSQL($rs,$record);
      $ok   = $base->dbQuery($sql);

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
    }

    $arr = array(
      "response_code"     => $codestatus,
      "response_msg"      => $message,
      "status"            => 'normal',
      "header"            => 'Hasil Grouping INACBG',
      "bg_color_header"   => '#fff',
      "bg_color_body"     => '#fff',
    );

    die(json_encode($arr));
  }

  function sub_get_grouping_idrg($base){
    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $regpid = $this->get_var('regpid');
    $arr    = array();

    $rs = $base->dbQuery("SELECT * FROM history_cbg WHERE regpid = $regpid");

    if(!$rs->EOF){
      if($rs->fields['is_final_idrg'] == 'f'){
        $mdc_color  = 'black';
        $drg_color  = 'black';
        $status     = 'normal';
        $header     = 'Hasil Grouping iDRG';
        $bg_color_header  = '#fff';
        $bg_color_body    = '#fff';
        $pointer_events   = 'auto';
      } else if($rs->fields['is_final_idrg'] == 't'){
        $mdc_color  = 'black';
        $drg_color  = 'black';
        $status     = 'Final';
        $header     = 'Hasil Grouping iDRG - Final';
        $bg_color_header  = '#ccddcc';
        $bg_color_body    = '#eeffee';
        $pointer_events   = 'none';
      }

      $mdc_number           = $rs->fields['mdc_number'];
      $mdc_description      = $rs->fields['mdc_description'];
      $drg_code             = $rs->fields['drg_code'];
      $drg_description      = $rs->fields['drg_description'];

      $datetimeString = $rs->fields['modify_time'];
      $cleanDatetime = substr($datetimeString, 0, 19);
      $timestamp = strtotime($cleanDatetime);
      $formatted_date = date('d F Y H:i', $timestamp);

      $arr = array(
        "mdc_num"         => $mdc_number,
        "mdc_desc"        => $mdc_description,
        "drg_code"        => $drg_code,
        "drg_desc"        => $drg_description,
        "info"            => "iDRG @ " . $formatted_date,
        "mdc_color"       => $mdc_color,
        "drg_color"       => $drg_color,
        'status'          => $status,
        'header'          => $header,
        'bg_color_header' => $bg_color_header,
        'bg_color_body'   => $bg_color_body,
        'pointer_events'  => $pointer_events,
        'is_final_idrg'   => $rs->fields['is_final_idrg']
      );
    }
    die(json_encode($arr));
  }

  function sub_get_grouping_inacbg($base){
    $regpid = $this->get_var('regpid');
    $arr    = array();

    $rs = $base->dbQuery("SELECT * from history_cbg where regpid = $regpid");

    if(!$rs->EOF){
      if($rs->fields['is_final_inacbg'] == 't'){
        $header           = 'Hasil Grouping INACBG - Final';
        $status           = 'Final';
        $bg_color_header  = '#ccddcc';
        $bg_color_body    = '#eeffee';
        $pointer_events   = 'none';
      } else {
        $header           = 'Hasil Grouping INACBG';
        $status           = 'normal';
        $bg_color_header  = '#fff';
        $bg_color_body    = '#fff';
        $pointer_events   = 'auto';        
      }

      $cbg_code           = $rs->fields['cbg_code'];  
      $cbg_description    = $rs->fields['description'];
      $base_tariff        = $rs->fields['tarif_cbg'];

      $pengurang_klaim = ($rs->fields['cara_keluar'] == '2' || $rs->fields['cara_keluar'] == '3') ? $rs->fields['covid_top_up_rawat'] : 0; // new_discharge_covid
      $tariff             = $rs->fields['tarif_cbg'] + $rs->fields['tarif_sp'] + $rs->fields['tarif_sdrug'] + $rs->fields['tarif_prothesis'] + $rs->fields['tarif_sinv']  + $rs->fields['tarif_sdrug'] + $rs->fields['tarif_subacute'] + $rs->fields['tarif_cronic'] + $rs->fields['covid_terapi_konvalesen'] + $rs->fields['covid_top_up_jenazah'] - $pengurang_klaim; // new_discharge_covid | (tambah covid_);
      $kelas              = $rs->fields['kelas_kirim'];
      $inacbg_version     = $rs->fields['inacbg_version'];

      $s_procedure        = $rs->fields['s_procedure'];
      $s_prothesis        = $rs->fields['s_prothesis'];
      $s_si               = $rs->fields['s_sinv'];
      $s_sd               = $rs->fields['s_drug'];

      // buat select option dari data db
      if($s_procedure != ''){
        $selectSP      = "<select name='special_SP' id='special_SP' onchange=\"inacbg_grouping_2()\">";

        $s_procedure_arr = explode(",", rtrim($s_procedure, ','));

        foreach ($s_procedure_arr as $data) {
            list($code, $desc) = explode("|", $data);
            $selectSP .= "<option value=".$code.">".$desc."</option>";
        }

        $selectSP .= "</select>";
      } else {
        $selectSP      = "<select style='width:50%' name='special_SP' id='special_SP' disabled><option value='none'>None</option></select>";
      }

      if($s_prothesis != ''){
        $selectSPROS      = "<select name='special_SPROS' id='special_SPROS' onchange=\"inacbg_grouping_2()\">";

        $s_prothesis_arr = explode(",", rtrim($s_prothesis, ','));

        foreach ($s_prothesis_arr as $data) {
            list($code, $desc) = explode("|", $data);
            $selectSPROS .= "<option value=".$code.">".$desc."</option>";
        }

        $selectSPROS .= "</select>";
      } else {
        $selectSPROS      = "<select style='width:50%' name='special_SPROS' id='special_SPROS' disabled><option value='none'>None</option></select>";
      }

      if($s_si != ''){
        $selectSI      = "<select name='special_SI' id='special_SI' onchange=\"inacbg_grouping_2()\">";

        $s_si_arr = explode(",", rtrim($s_si, ','));

        foreach ($s_si_arr as $data) {
            list($code, $desc) = explode("|", $data);
            $selectSI .= "<option value=".$code.">".$desc."</option>";
        }

        $selectSI .= "</select>";
      } else {
        $selectSI      = "<select style='width:50%' name='special_SI' id='special_SI' disabled><option value='none'>None</option></select>";
      }

      if($s_sd != ''){
        $selectSD      = "<select name='special_SD' id='special_SD' onchange=\"inacbg_grouping_2()\">";

        $s_sd_arr = explode(",", rtrim($s_sd, ','));

        foreach ($s_sd_arr as $data) {
            list($code, $desc) = explode("|", $data);
            $selectSD .= "<option value=".$code.">".$desc."</option>";
        }

        $selectSD .= "</select>";
      } else {
        $selectSD      = "<select style='width:50%' name='special_SD' id='special_SD' disabled><option value='none'>None</option></select>";
      }

      $datetimeString = $rs->fields['modify_time'];
      $cleanDatetime = substr($datetimeString, 0, 19);
      $timestamp = strtotime($cleanDatetime);
      $formatted_date = date('d F Y H:i', $timestamp);

      // kosongkan value grouping inacbg 2 jika belum final
      // menghindari bugs tampilan tidak sama dengan value db
      if($rs->fields['is_final_inacbg'] != 't'){
        $base->db->beginTrans();
        $record = array();

        $sql_update = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
        $rs_update = $base->dbquery($sql_update);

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
        $record['special_cmg_inv']                   = $row['code'];
        $record['special_cmg_inv_desc']              = $row['description'];
        $record['tarif_sinv']                        = $row['tariff'];
        /* end di kosongkan dulu*/

        $sql_up = $base->db->getUpdateSQL($rs_update,$record);
        $res    = $base->dbQuery($sql_up);

        if($base->db->debug==true)
        {
          $base->db->rollBackTrans();
          die('error : Debug');
        }

        if ($res){
          $base->db->commitTrans(); 
        }else{
          $base->db->rollBackTrans();
        } 
      }

      $arr = array(
        "response_code"   => $codestatus,
        "response_msg"    => $message,
        "cbg_code"        => $cbg_code,
        "cbg_description" => $cbg_description,
        "base_tariff"     => $base_tariff,
        "tariff"          => $tariff,
        "kelas"           => $kelas,
        "inacbg_version"  => $inacbg_version,
        "info"            => "INACBG @ " .  $formatted_date,
        "header"          => $header,
        "status"          => $status,
        "selectSP"        => $selectSP,
        "selectSPROS"     => $selectSPROS,
        "selectSD"        => $selectSD,
        "selectSI"        => $selectSI,
        "bg_color_header" => $bg_color_header,
        "bg_color_body"   => $bg_color_body,
        "pointer_events"  => $pointer_events,
        'is_final_idrg'   => $rs->fields['is_final_idrg'],
        'is_final_inacbg' => $rs->fields['is_final_inacbg'],
        'finalisasi'      => $rs->fields['finalisasi'],
        'is_claim_send'   => $rs->fields['is_claim_send'],
        'special_cmg_procedure_desc'  => $rs->fields['special_cmg_procedure_desc'] != NULL ? $rs->fields['special_cmg_procedure_desc'] : '-',
        'special_cmg_procedure'       => $rs->fields['special_cmg_procedure'] != NULL ? $rs->fields['special_cmg_procedure'] : '-',
        'tarif_sp'                    => $rs->fields['tarif_sp'] != NULL ? $rs->fields['tarif_sp'] : 0,
        'special_cmg_drug'            => $rs->fields['special_cmg_drug'] != NULL ? $rs->fields['special_cmg_drug'] : '-',
        'special_cmg_drug_desc'       => $rs->fields['special_cmg_drug_desc'] != NULL ? $rs->fields['special_cmg_drug_desc'] : '-',
        'tarif_sdrug'                 => $rs->fields['tarif_sdrug'] != NULL ? $rs->fields['tarif_sdrug'] : 0,
        'special_cmg_prosthesis'      => $rs->fields['special_cmg_prosthesis'] != NULL ? $rs->fields['special_cmg_prosthesis'] : '-', 
        'special_cmg_prosthesis_desc' => $rs->fields['special_cmg_prosthesis_desc'] != NULL ? $rs->fields['special_cmg_prosthesis_desc'] : '-',
        'tarif_prothesis'             => $rs->fields['tarif_prothesis'] != NULL ? $rs->fields['tarif_prothesis'] : 0,
        'special_cmg_inv'             => $rs->fields['special_cmg_inv'] != NULL ? $rs->fields['special_cmg_inv'] : '-',
        'special_cmg_inv_desc'        => $rs->fields['special_cmg_inv_desc'] != NULL ? $rs->fields['special_cmg_inv_desc'] : '-',
	'tarif_sinv'                  => $rs->fields['tarif_sinv'] != NULL ? $rs->fields['tarif_sinv'] : 0,
	'dializer_single_use'	=> $rs->fields['dializer_single_use']
      );
    }

    die(json_encode($arr));
  }

  function sub_claim_final($base){
    $coder_nik  = $base->dbGetOne("select eclaim_nik from eclaim_coder where status='t' and pid=".$this->S['userdata']->pid);
    $sep        = $this->get_var('sep');
    $regpid     = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "claim_final"
        ),
      "data"      => array(
        "nomor_sep"   => $sep,
        "coder_nik"   => $coder_nik
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){

      $base->db->beginTrans();
      $record = array();

      $response_serial = serialize($response_log);

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['modify_id']        = $this->S['userdata']->pid;
      $record['modify_time']      = 'NOW()';
      $record['finalisasi']       = 't';

      $sql  = $base->db->getUpdateSQL($rs,$record);
      $ok   = $base->dbQuery($sql);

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
    }

    $arr = array(
      "response_code"           => $codestatus,
      "response_msg"            => $message,
      "status"                  => 'Final',
      "status_dc_kemkes"        => 'Klaim belum terkirim ke Pusat Data Kementerian Kesehatan',
      "color_status_dc_kemkes"  => 'red'
    );

    die(json_encode($arr));
  }

  function sub_claim_edit($base){
    $sep        = $this->get_var('sep');
    $regpid     = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "reedit_claim"
        ),
      "data"      => array(
        "nomor_sep"   => $sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }
    $codestatus      = $response_log['metadata']['code'];
    $message         = $response_log['metadata']['message'];

    if($codestatus == '200'){

      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['modify_id']        = $this->S['userdata']->pid;
      $record['modify_time']      = 'NOW()';
      $record['finalisasi']       = 'f';

      $sql  = $base->db->getUpdateSQL($rs,$record);
      $ok   = $base->dbQuery($sql);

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
    }

    $arr = array(
      "response_code"           => $codestatus,
      "response_msg"            => $message,
      "status_dc_kemkes"        => 'Klaim belum terkirim ke Pusat Data Kementerian Kesehatan',
      "color_status_dc_kemkes"  => 'red'
    );

    die(json_encode($arr));
  }

  function sub_claim_send($base){
    $sep        = $this->get_var('sep');
    $regpid     = $this->get_var('regpid');

    $encript_data_eclaim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'encript_data_eclaim'");
    $url_idrg        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim_idrg'");
    $url_prod       = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_eclaim'");
    $url            = $url_idrg;

    $request = array(
      "metadata"  => array(
        "method"      => "send_claim_individual"
        ),
      "data"      => array(
        "nomor_sep"   => $sep
        )
    );

    $json_request = json_encode($request);

    if($encript_data_eclaim == 't'){
      $encrypted            = $this->_mc_encrypt($base,$json_request);
      $ok                   = $this->_eclaim_send_services($url,$encrypted);
      $response             = $this->_mc_decrypt($base,$ok);
      $response_log         = json_decode($response, true);
    } else if ($encript_data_eclaim == 'f'){
      $ok                   = $this->_eclaim_send_services($url,$json_request);
      $response_log         = json_decode($ok, true);
    }

    $codestatus       = $response_log['metadata']['code'];
    $message          = $response_log['metadata']['message'];
    $tgl_pulang       = $response_log['response']['data'][0]['tgl_pulang'];   
    $kemkes_dc_status = $response_log['response']['data'][0]['kemkes_dc_status'];
    $bpjs_dc_status   = $response_log['response']['data'][0]['bpjs_dc_status'];

    if($codestatus == '200'){
      $base->db->beginTrans();
      $record = array();

      $sql = "SELECT * FROM history_cbg WHERE regpid='".$regpid."'";
      $rs = $base->dbquery($sql);

      $record['modify_id']            = $this->S['userdata']->pid;
      $record['modify_time']          = 'NOW()';
      $record['is_claim_send']        = 't';
      $record['kemenkes_dc_status']   = $kemkes_dc_status;
      $record['bpjs_dc_status']       = $bpjs_dc_status;


      $sql  = $base->db->getUpdateSQL($rs,$record);
      $ok   = $base->dbQuery($sql);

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
    }

    $arr = array(
      "response_code"           => $codestatus,
      "response_msg"            => $message,
      "tgl_pulang"              => $tgl_pulang,
      "status_dc_kemkes"        => ($kemkes_dc_status == 'sent')? 'Terkirim' : 'Klaim belum terkirim ke Pusat Data Kementerian Kesehatan',
      "color_status_dc_kemkes"  => ($kemkes_dc_status == 'sent')? 'black' : 'red',
      "bpjs_dc_status"          => $bpjs_dc_status
    );

    die(json_encode($arr));
  }

  function sub_set_data_diagpro($base) /**/
    {
    //if($this->S['userdata']->pid == 1) $base->db->debug = true;
	    $regpid = $this->get_var('regpid');
    $code = $this->get_var('code');
    $desc = $this->get_var('desc');
    $is_diagnosa = $this->get_var('is_diagnosa','t');
    $act = $this->get_var('act');

    $base->db->beginTrans();
    $cek_final = $base->dbGetOne("SELECT finalisasi FROM history_cbg WHERE regpid = ".$regpid);
    if($act == 'insert'){
        $cek = $base->dbGetOne("SELECT dpid FROM diagnosa_procedure_inagrouper WHERE code = '".$code."' AND is_diagnosa = '".$is_diagnosa."' AND regpid = ".$regpid);
        if($cek != ''){
            $ret['msg'] = "Data ".$code." sudah ada !!";
            $ok = false;
        }elseif($cek_final == 't'){
                        $ret['msg'] = "Gagal input data ! \nData Grouping Sudah di Finalisasi";
                        $ok = false;
	}else{

	    $desc = str_replace("'", "`", $desc);
            $dpid = $base->dbGetOne("SELECT nextval('diagnosa_procedure_inagrouper_dpid_seq')");
            $ok = $base->dbQuery("INSERT INTO diagnosa_procedure_inagrouper (dpid, regpid, code, description, is_diagnosa, create_id, create_time)
                VALUES({$dpid}, {$regpid}, '".$code."', '".$desc."', '".$is_diagnosa."', ".$this->S['userdata']->pid.", 'now()')");
        }
    }elseif($act == 'delete'){
        if($cek_final == 't'){
            $ret['msg'] = "Gagal Hapus data ! \nData Grouping Sudah di Finalisasi";
            $ok = false;
        }else{
            $dpid = $this->get_var('dpid');
            $ok = $base->dbQuery("DELETE FROM diagnosa_procedure_inagrouper WHERE code = '".$code."' AND is_diagnosa = '".$is_diagnosa."' AND regpid = ".$regpid);
        }
    }

    if($base->db->debug == true){
        $base->db->rollbackTrans();
        $this->myprint_r($ret);
        die('DEBUG');
    }

    if($ok){
        $base->db->commitTrans();
        $ret['code'] = '200';
        $ret['dpid'] = $dpid;
    }else{
        $base->db->rollbackTrans();
        $ret['code'] = '400';
    }

    die(json_encode($ret));

    } /*}}}*/
    //E: update_ina_grouper

}
// ?>