<?php
/**
 * @author teguh
 * @modul Rencana Kontrol Vclaim 2.0
 * @copyright 2021
 */
 
loadClass('dateparse');
class vclaim_spri extends vclaim
{
	var $uid      = ''; 
  var $uri      = ''; 
  var $secret   = '';
  var $user_key = '';
  var $sql_pelayanan = "SELECT * FROM (
                          select 'Rawat Inap (SPRI)' as ket, 1 as idx union all
                          select 'Rawat Jalan (Rencana Kontrol)' as ket, 2 as idx
                        )x 
                        ORDER BY x.idx ASC";
  
	//parameter 'base' is a caller class that extends base class
	function vclaim_spri(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("vclaim_spri: base class not loaded");

    //run parent's constructor
    $this->modules();
    
    $this->sub_set_config($base);

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("vclaim_spri: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    
    $this->sub_set_config($base);
    
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    { 
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_view_flow($base);
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','images/modul_bpjs.png');
	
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
		));
		
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function _send_request_del($url, $hashsignature, $timestmp, $data)
  {
    $session = curl_init($url);
    $arrheader = array(
        'X-cons-id: ' . $this->uid,
        'X-timestamp: ' . $timestmp,
        'X-signature: ' . $hashsignature,
        'user_key: ' . $this->user_key,
        'Content-Type: Application/x-www-form-urlencoded'
    );
    
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_CUSTOMREQUEST, "DELETE");
    curl_setopt($session, CURLOPT_POSTFIELDS, $data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($session);
    $response = json_decode($response, true);
    // myprint_r($response);
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($this->uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    
    return $response;
  }
  
  function _send_request_update($url, $hashsignature, $timestmp, $data)
  {
    $session = curl_init($url);
    $arrheader = array(
      'X-cons-id: ' . $this->uid,
      'X-timestamp: ' . $timestmp,
      'X-signature: ' . $hashsignature,
      'user_key: ' . $this->user_key,
      'Content-Type:  Application/x-www-form-urlencoded',
    );

    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($session, CURLOPT_POSTFIELDS, $data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    
    if (!$response)
    {
      return false;
    } else {
      $response = json_decode($response, true);
      if ($response['metaData']['code'] == '200')
      {
        if($response['response'] != '') {
          $response['response'] = $this->_decripsi_respon_bpjs($this->uid, $this->secret, $response['response'], $timestmp);
          if ($response['response'] == '')
          {
            die('encryp gagal');
          }
        }
      }
    }
    
    return $response;
  }

  //WS Modul Insert Rencana Kontrol / SPRI
  function _ws_rencana_kontrol_ins($base,$return_request = false)/*{{{*/
  {
    $dp = new dateparse;
    
    // Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $jns_kontrol = $this->get_var('jns_kontrol',2,'int');
    $jns_kontrol = (intval($jns_kontrol) != 1) ? 2 : 1;
    
    $noSEP = $this->get_var('sep');
    $noka = $this->get_var('noka');
    $kodeDokter = $this->get_var('kode_dokter');
    $poliKontrol = $this->get_var('poli');
    $tgl_kontrol = $this->get_var('tgl_kontrol',date('d-m-Y'));
    $tglRencanaKontrol = $dp->iddate2isodate($tgl_kontrol);
    $user = $this->S['userdata']->real_name;
    
    if($jns_kontrol == 1) {
      $ins_type = "InsertSPRI";
      $data["request"]["noKartu"] = $noka; //nomor Kartu,
    } else {
      $ins_type = "insert";
      $data["request"]["noSEP"] = $noSEP; //nomor SEP,
    }
    
    $data["request"]["kodeDokter"]        = $kodeDokter; //kode dokter,
    $data["request"]["poliKontrol"]       = $poliKontrol; //kode poli,
    $data["request"]["tglRencanaKontrol"] = $tglRencanaKontrol; //tanggal rencana kontrol, format =>  yyyy-MM-dd,
    $data["request"]["user"]              = $user; //user pembuat rencana kontrol,
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/$ins_type";
    
    $data = json_encode($data);
    
    $response['res'] = $this->_send_request_post($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp, $data);
    
    if($return_request) {
      $response['req'] = $data;
    } 
    
    return $response;
  } /*}}}*/
  
  //WS Modul Update Rencana Kontrol / SPRI
  function _ws_rencana_kontrol_upd($base,$return_request = false)/*{{{*/
  {
    $dp = new dateparse;
    
    // Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $jns_kontrol = $this->get_var('jns_kontrol',2,'int');
    $jns_kontrol = (intval($jns_kontrol) != 1) ? 2 : 1;
    
    $noSep = $this->get_var('noSep','','txt');
    $noSurat = $this->get_var('no_kontrol','','txt');
    $kodeDokter = $this->get_var('kode_dokter');
    $poliKontrol = $this->get_var('poli');
    $tgl_kontrol = $this->get_var('tgl_kontrol',date('d-m-Y'));
    $tglRencanaKontrol = $dp->iddate2isodate($tgl_kontrol);
    $user = $this->S['userdata']->real_name;
    
    // $this->myprint_r($this->P);
    
    if($jns_kontrol == 1) {
      $upd_type = "UpdateSPRI";
      
      $data["request"]["noSPRI"] = $noSurat; //nomor surat kontrol,
    } else {
      $upd_type = "Update";
      
      $data["request"]["noSuratKontrol"] = $noSurat; //nomor surat kontrol,
      $data["request"]["noSEP"] = $noSep; //nomor SEP
    }
    
    $data["request"]["kodeDokter"]        = $kodeDokter; //kode dokter,
    $data["request"]["poliKontrol"]       = $poliKontrol; //kode poli,
    $data["request"]["tglRencanaKontrol"] = $tglRencanaKontrol; //tanggal rencana kontrol, format =>  yyyy-MM-dd,
    $data["request"]["user"]              = $user; //user pembuat spri,
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/$upd_type";
    // $this->myprint_r($url);
    // $this->myprint_r($data);
    $data = json_encode($data);
    // die();
    $response['res'] = $this->_send_request_update($url, $this->HashBPJS($base, $this->uid,$this->secret), $timestmp, $data);
    
    if($return_request) {
      $response['req'] = $data;
    } 
    
    return $response;
  } /*}}}*/
  
  //WS Modul Hapus Data REncana Kontrol
  function _ws_rencana_kontrol_del($base)/*{{{*/
  {
    $noSurat = $this->get_var('noSurat','','txt');
    $user = trim($this->S['userdata']->real_name);
    
    $data = array(
      "request" => array(
        "t_suratkontrol"  => array(
          "noSuratKontrol"  => $noSurat,
          "user"            => $user
        ),
      ),
    );
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/Delete";
    
    $data = json_encode($data);
    
    $response = $this->_send_request_del($url, $this->HashBPJS($base, $this->uid,$this->secret), $timestmp, $data);
    
    // $this->myprint_r($response);
    // die();
    
    return $response;
  } /*}}}*/
  
  //WS Modul Cari SEP
  function _ws_cari_sep($base) /*{{{*/
  {
    $sep = trim($this->get_var('sep','','txt'));
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/nosep/$sep";
    
    // $this->myprint_r($url);
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
    
    // return json_decode($response,true);
    return $response;
  } /*}}}*/

  //WS Modul Cari berdasarkan kartu
  function _ws_cari_kartu($base) /*{{{*/
  {
    $kartu = trim($this->get_var('kartu','','txt'));

    $timestmp = time();
    $url      = $this->url."/Peserta/nokartu/$kartu/tglSEP/".date('Y-m-d');

    // $this->myprint_r($url);

    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);

    // return json_decode($response,true);
    return $response;
  } /*}}}*/

  //WS Modul Cari Nomor Surat Kontrol 
  function _ws_cari_surat_kontrol($base)/*{{{*/
  {
    $noSurat = $this->get_var('noSurat','','txt');
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/noSuratKontrol/$noSurat";
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
    
    // return json_decode($response,true);
    return $response;
  } /*}}}*/
  
  //WS Modul Data Nomor Surat Kontrol
  function _ws_list_rencana_kontrol($base) /*{{{*/
  {
    $dp = new dateparse;
    //Parameter 1: Tanggal awal format : yyyy-MM-dd
    $param1 = $this->get_var('tgl1',date('d-m-Y'));
    $param1 = $dp->iddate2isodate($param1);

    // Parameter 2: Tanggal akhir format : yyyy-MM-dd
    $param2 = $this->get_var('tgl2',date('d-m-Y'));
    $param2 = $dp->iddate2isodate($param2);

    //Parameter 3: Format filter --> 1: tanggal entri, 2: tanggal rencana kontrol
    $param3 = $this->get_var('filter_tgl',2);
    $param3 = ($param3 != 1) ? 2 : 1;
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/ListRencanaKontrol/tglAwal/$param1/tglAkhir/$param2/filter/$param3";
    
    // $this->myprint_r($url);
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
    
    // return json_decode($response,true);
    return $response;
  } /*}}}*/
  
  //WS Modul Data Poli/Spesialistik
  function _ws_data_poli($base) /*{{{*/
  {
    $dp = new dateparse;
    
    // Parameter 1: Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $param1 = $this->get_var('jns_kontrol',2,'int');
    $param1 = (intval($param1) != 1) ? 2 : 1;

    // Parameter 2: Nomor --> jika jenis kontrol = 1, maka diisi nomor kartu; jika jenis kontrol = 2, maka diisi nomor SEP
    $param2 = $this->get_var('noka_sep');

    // Parameter 3: Tanggal rencana kontrol --> format yyyy-MM-dd
    $param3 = $this->get_var('tgl_kontrol',date('d-m-Y'));
    $param3 = $dp->iddate2isodate($param3);
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/ListSpesialistik/JnsKontrol/$param1/nomor/$param2/TglRencanaKontrol/$param3";
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
    
    // return json_decode($response,true);
    return $response;
  } /*}}}*/
  
  //WS Modul Data Dokter
  function _ws_data_dpjp($base) /*{{{*/
  {
    $dp = new dateparse;
    
    // Parameter 1: Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $param1 = $this->get_var('jns_kontrol',2,'int');
    $param1 = (intval($param1) != 1) ? 2 : 1;

    // Parameter 2: Kode poli
    $param2 = $this->get_var('kode_poli','','txt');

    // Parameter 3: Tanggal rencana kontrol --> format yyyy-MM-dd
    $param3 = $this->get_var('tgl_kontrol',date('d-m-Y'));
    $param3 = $dp->iddate2isodate($param3);
    
    $timestmp = time();
    $url      = $this->url."RencanaKontrol/JadwalPraktekDokter/JnsKontrol/$param1/KdPoli/$param2/TglRencanaKontrol/$param3";
    
    $response = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
    
    // return json_decode($response,true);
    return $response;
  } /*}}}*/
  
  function sub_rencana_kontrol_cari_poli($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_list_poli.html");
    $data_poli = $this->_ws_data_poli($base);
    
    // $this->myprint_r($data_poli);
    
			$md_poli = $data_poli['metaData'];
			$rs_poli = $data_poli['response']['list'];
    if (is_array($rs_poli)){
      foreach ($rs_poli as $i => $dataPoli ){
        $kodePoli = $dataPoli['kodePoli'];
        $namaPoli = $dataPoli['namaPoli'];
        $kapasitas = $dataPoli['kapasitas'];
        $jmlRK = $dataPoli['jmlRencanaKontroldanRujukan'];
        $prosentase = $dataPoli['persentase'];
        
        echo ($namaPoli.'|'.$kodePoli.'|'.$kapasitas.'|'.$jmlRK.'|'.$prosentase."\n");
      }
    }
    
    $tpl->assign(array(
      'TITLE'     => $base->getLang("Jadwal Praktek Rumah Sakit"),
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_get_cb_poli($base) /*{{{*/
  {
    $data_poli = $this->_ws_data_poli($base);
    $md_poli = $data_poli['metaData'];
    //$rs_poli = $data_poli['response']['list'];
    $rs_poli[0] = $data_poli['response']['list'];
    if($data_poli['metaData']['code']=='200'){
      $rs_poli[1] = '';
    }else{
      $rs_poli[1] = $data_poli['metaData']['message'];
    }

    die(json_encode($rs_poli));
  } /*}}}*/
  
  function sub_get_cb_dokter($base) /*{{{*/
  {
    $data_dpjp = $this->_ws_data_dpjp($base);
    $md_dpjp = $data_dpjp['metaData'];
    $rs_dpjp = $data_dpjp['response']['list'];
    
    if($rs_dpjp !='') {
      $result = $rs_dpjp;
    } else {
      $result = $md_dpjp;
    }
    
    die(json_encode($result));
  } /*}}}*/

  function sub_rencana_kontrol($base)/*{{{*/
  {
    $filter_tgl = $this->get_var('filter_tgl',2);
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    
    $data_rk = array();
    $data_rk_list = array();
    
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_list.html");
    $tpl->defineDynamicBlock("row");
    
    $data_rk = $this->_ws_list_rencana_kontrol($base);
    
    // $this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='14' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $data_rk_list = $data_rk['response']['list'];
      
      $no = 1;
      foreach($data_rk_list as $key => $fileds) {
        $noSurat = $fileds['noSuratKontrol'];
        
        $fungsi = "<img src='bpjs/print.png' width='16px' style='cursor:pointer;' alt='print' title='print' onClick='print_surat(\"".$noSurat."\");'>";
        $fungsi .= "<img src='bpjs/edit.png' width='16px' style='cursor:pointer;' alt='edit' title='edit' onClick='edit_surat(\"".$noSurat."\");'>";
        $fungsi .= "<img src='bpjs/delete.png' width='16px' style='cursor:pointer;' alt='hapus' title='hapus' onClick='hapus_surat(\"".$noSurat."\");'>";
        
        $tpl->assignDynamic('row',array(
          'VNO'             => $no++,
          'VFUNGSI'         => $fungsi,
          'VNO_KONTROL'     => $noSurat,
          'VJNS_KONTROL'    => ($fileds['jnsKontrol'] == '1') ? $base->getLang('Inap') : $base->getLang('Kontrol'),
          'VTGL_RCN_KTRL'   => $fileds['tglRencanaKontrol'],
          'VTGL_TRBT_KTRL'  => $fileds['tglTerbitKontrol'],
          'VSEP_ASAL'       => $fileds['noSepAsalKontrol'],
          'VPOLI_ASAL'      => $fileds['namaPoliAsal'],
          'VPOLI_TUJUAN'    => $fileds['namaPoliTujuan'],
          'VDOKTER'         => $fileds['namaDokter'],
          'VNO_KARTU'       => $fileds['noKartu'],
          'VNAMA'           => $fileds['nama'],
        ));
        $tpl->parseConcatDynamic('row');
      }
    }
    
    $filter_tgl = ($filter_tgl != 1) ? 2 : 1;
    $sql_filter_tgl  = "SELECT * FROM (
                          select 'Tanggal Entri', 1 as fid union all
                          select 'Tanggal Rencana Kontrol', 2 as fid
                        ) x";
    $rs_filter_tgl = $base->dbQuery($sql_filter_tgl);
    $cb_filter_tgl = $rs_filter_tgl->getMenu2('filter_tgl',$filter_tgl, true, false, 0, "class='textbox' id='filter_tgl'" );
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Rencana Kontrol [Data From WS Vclaim 2.0]"),
      'FILTER_BY'     => $base->getLang("Filter Berdasarkan"),
      'sd'            => $base->getLang("s.d."),
      'Tampil'        => $base->getLang("Tampil"),
      'add_rk'        => $base->getLang("Tambah Rencana Kontrol"),
      'FUNGSI'        => $base->getLang("Fungsi"),
      'NO_KONTROL'    => $base->getLang("No. Surat"),
      'JNS_LAYAN'     => $base->getLang("Jenis Pelayanan"),
      'JNS_KONTROL'   => $base->getLang("Kontrol/Inap"),
      'TGL_RCN_KTRL'  => $base->getLang("Tgl. Rencana Kontrol"),
      'TGL_TRBT_KTRL' => $base->getLang("Tgl. Entri"),
      'SEP_ASAL'      => $base->getLang("No. SEP Asal"),
      'POLI_ASAL'     => $base->getLang("Poli Asal"),
      'POLI_TUJUAN'   => $base->getLang("Poli Tuju"),
      'TGL_SEP'       => $base->getLang("Tgl. SEP"),
      'DOKTER'        => $base->getLang("Nama DPJP"),
      'NO_KARTU'      => $base->getLang("No. Kartu"),
      'NAMA'          => $base->getLang("Nama Lengkap"),
      'CB_FILTER_TGL' => $cb_filter_tgl,
      'VTGL1'         => $tgl1,
      'VTGL2'         => $tgl2,
      'NO_SURAT'      => $no_surat,
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_rencana_kontrol_add($base)/*{{{*/
  {
  	// if($this->S['userdata']->pid==1)$base->db->debug==true;
	
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_add.html");

    $sep_cari = $this->get_var('sep_cari','','txt');
    $kartu_cari = $this->get_var('kartu_cari','','txt');
    $jns_kontrol_cari = $this->get_var('jns_kontrol_cari');
    if($sep_cari != '') $this->P['sep'] = $sep_cari;
    if($kartu_cari != '') $this->P['kartu'] = $kartu_cari;

    $sep = $this->get_var('sep',$sep_cari,'txt');
    $kartu = $this->get_var('kartu',$kartu_cari,'txt');
    $act = $this->get_var('act','','txt');
    $noSurat = $this->get_var('noSurat','','txt');
    $jns_kontrol = $this->get_var('jns_kontrol',$jns_kontrol_cari);
    $kode_poli = $this->get_var('sel_poli');
    $kode_dpjp = $this->get_var('sel_dpjp');
    $from = $this->get_var('from','','txt');

    if(($jns_kontrol_cari == '2' && $sep != '') || ($jns_kontrol_cari == '1' && $kartu != '')) {
      $disp_cari_sep = "";
      $disp_cari_sep2 = "display:none;";
      $read_sep = "readonly='readonly'";
      if($jns_kontrol_cari == '2'){
              $response_sep = $this->_ws_cari_sep($base);
      }else{
              $response_sep = $this->_ws_cari_kartu($base);
      }

      $md_sep = $response_sep['metaData'];
      $res_sep = $response_sep['response'];

      if($md_sep['code'] != '200') {
        die("<script language='javascript'>alert('Response WS Vclaim BPJS :\\n[".$md_sep['code']."] ".$md_sep['message']."');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add&".MYSID."')</script>");
      } else {
        $nama_peserta = $res_sep['peserta']['nama'];
        $noka = $res_sep['peserta']['noKartu'];
        $response_sep_saved = json_encode($response_sep);
     	$kd_poli = explode(" - ", $res_sep['poli']);
	$kode_poli = $kd_poli[0];
	$kode_dpjp = $base->dbGetOne("SELECT kd_dpjp_layan FROM verifikasi_bpjs WHERE sep = '".$sep."'");		
      }

      $addAttr = 'onchange="get_cb_poli();"';
      $rs_pelayanan = $base->dbQuery($this->sql_pelayanan);
      $cb_pelayanan = $rs_pelayanan->getMenu2("jns_kontrol", $jns_kontrol, false,false,0,'id="jns_kontrol" class="textbox" '.$addAttr);

      //B: mobilejkn_rk
      $is_use_rk_app_jkn = strtolower(trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_rk_app_jkn'")));
      if($jns_kontrol_cari == '2' && $is_use_rk_app_jkn == 't'){
				$rs_pasien = $base->dbQuery("SELECT a.pid,format_rm(a.pid) as no_rm, b.name_real, b.nat_id_nr,a.is_inpatient
					FROM regpatient a
					INNER JOIN person b ON a.pid = b.pid
					LEFT JOIN mom_child c ON a.regpid = c.child_regpid
					WHERE 1=1
						AND trim(lower(a.no_sep)) = trim(lower('".$sep."'))
						--AND c.mcid IS NULL
					ORDER BY a.reg_date DESC 
					LIMIT 1"); //mobilejkn_aspel - tambah field a.is_inpatient
        $no_rm = $rs_pasien->fields['no_rm'];
        $nik_pasien = $rs_pasien->fields['nat_id_nr'];
	$is_inpatient = $rs_pasien->fields['is_inpatient']; //mobilejkn_aspel
        //if($this->S['userdata']->is_admin == 't')
        if(1==1)
        {
          if($no_rm == ''){ // Saat rebcana kontrol nomer SEP nya wajib ada di registrasi karna akan jadi perjanjian
            die('<script type="text/javascript">alert("Tidak ditemukan registrasi pasien dengan nomer SEP '.$sep.' ");location.replace("?mod=vclaim_spri_nh&cmd=rencana_kontrol_add");</script>');
          }
        }

        $is_rkjanji = 't';
      }
      //E: mobilejkn_rk

    }
    else {
      $disp_cari_sep = "display:none;";
      $disp_cari_sep2 = "";
      $read_sep = "";
      $nama_peserta = "";
      $noka = "";
      $cb_pelayanan = '';
    }

    $rs_pelayanan_cari = $base->dbQuery($this->sql_pelayanan);
    $cb_pelayanan_cari = $rs_pelayanan_cari->getMenu2("jns_kontrol_cari", $jns_kontrol, false,false,0,'id="jns_kontrol_cari" class="textbox" onchange="get_cb_cari();"');

		if ($from == 'rk_pasien') $disp_reset = "display : none;";
    $tpl->assign(array(
      'TITLE'         => ($jns_kontrol == '2') ? $base->getLang("Tambah Rencana Kontrol") : $base->getLang("Tambah SPRI"),
      'Simpan'        => $base->getLang("Simpan"),
      'Batal'         => $base->getLang("Batal"),
      'DISP_RESET'    => $disp_reset,
      'ACT'           => 'insert',
      'RESPONSE_SEP'  => $response_sep_saved,
      'VSEP'          => $sep,
      'VNOKA'         => $noka,
      'VNAMA'         => $nama_peserta,
      'VNAMA_PESERTA' => $nama_peserta,
      'READ_SEP'      => $read_sep,
      'DISP_CARI_SEP' => $disp_cari_sep,
      'DISP_CARI_SEP2'=> $disp_cari_sep2,
      'CB_PELAYANAN'  => $cb_pelayanan,
      'CB_PELAYANAN_CARI' => $cb_pelayanan_cari,
      'VNO_SURAT'     => '',
      'VKODE_POLI'    => $kode_poli,
      'VKODE_DPJP'    => $kode_dpjp,
      'VTGL_KONTROL'  => date('d-m-Y', strtotime('+7 day')),

      // B: mobilejkn_rk
      'VNORM'         => $no_rm,
      'VPID'          => $rs_pasien->fields['pid'],
      'VNIK'          => $nik_pasien,
      'VDISADMIN'     => $this->S['userdata']->is_admin == 't' ? '' : 'none',
      'VUSENEW'       => $this->S['userdata']->is_admin == 't' ? 't' : 'f',
      'VDISRKJANJI'   => ($is_rkjanji == 't') ? '' : 'display:none;',
      'VDISP_ASPEL'   => ($is_rkjanji == 't' && $is_inpatient !='t') ? '' : 'display:none;',//mobilejkn_aspel
      'VISRKJANJI'    => $is_rkjanji,
      //E: mobilejkn_rk

      'IS_INP'        => $is_inpatient,//mobilejkn_aspel
			'IS_USE_KUOTA_JKN' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_kuota_jkn'"), // cek kuota JKN / Non JKN
      'SID'           => MYSID,

      'VDISRK_PASIEN' => $from == 'rk_pasien' ? '' : 'none',
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_rencana_kontrol_add_old_280122($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_add.html");
    
    $sep = $this->get_var('sep','','txt');
    $act = $this->get_var('act','','txt');
    $noSurat = $this->get_var('noSurat','','txt');
    $jns_kontrol = $this->get_var('jns_kontrol');
    $kode_poli = $this->get_var('sel_poli');
    $kode_dpjp = $this->get_var('sel_dpjp');
    
    if($sep != '') {
      $disp_cari_sep = "";
      $disp_cari_sep2 = "display:none;";
      $read_sep = "readonly='readonly'";
      $response_sep = $this->_ws_cari_sep($base);
      
      $md_sep = $response_sep['metaData'];
      $res_sep = $response_sep['response'];
      
      if($md_sep['code'] != '200') {
        die("<script language='javascript'>alert('Response WS Vclaim BPJS :\\n[".$md_sep['code']."] ".$md_sep['message']."');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add&".MYSID."')</script>");
      } else {
        $nama_peserta = $res_sep['peserta']['nama'];
        $noka = $res_sep['peserta']['noKartu'];
        $response_sep_saved = json_encode($response_sep);
      }
      
      $addAttr = 'onchange="get_cb_poli();"';
      $rs_pelayanan = $base->dbQuery($this->sql_pelayanan);
      $cb_pelayanan = $rs_pelayanan->getMenu2("jns_kontrol", $jns_kontrol, false,false,0,'id="jns_kontrol" class="textbox" '.$addAttr);
    } else {
      $disp_cari_sep = "display:none;";
      $disp_cari_sep2 = "";
      $read_sep = "";
      $nama_peserta = "";
      $noka = "";
      $cb_pelayanan = '';
    }
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("Tambah Rencana Kontrol"),
      'Simpan'        => $base->getLang("Simpan"),  
      'Batal'         => $base->getLang("Batal"),
      'DISP_RESET'    => $disp_reset,
      'ACT'           => 'insert',
      'RESPONSE_SEP'  => $response_sep_saved,
      'VSEP'          => $sep,
      'VNOKA'         => $noka,
      'VNAMA'         => $nama_peserta,
      'VNAMA_PESERTA' => $nama_peserta,
      'READ_SEP'      => $read_sep,
      'DISP_CARI_SEP' => $disp_cari_sep,
      'DISP_CARI_SEP2'=> $disp_cari_sep2,
      'CB_PELAYANAN'  => $cb_pelayanan,
      'VNO_SURAT'     => '',
      'VKODE_POLI'    => $kode_poli,
      'VKODE_DPJP'    => $kode_dpjp,
      'VTGL_KONTROL'  => date('d-m-Y'),
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_rencana_kontrol_edit($base) /*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_add.html");
    
    $act      = $this->get_var('act','','txt');
    $noSurat = $this->get_var('noSurat','','txt');
    $response_kontrol = array();
    if($act == 'edit' && $noSurat != '') {
      $disp_cari_sep = "";
      $disp_cari_sep2 = "display:none;";
      $read_sep = "readonly='readonly'";
      
      $response_kontrol = $this->_ws_cari_surat_kontrol($base);
      $rsp_data = $response_kontrol['response'];
      
      // $this->myprint_r($response_kontrol);
      
      $sql = "SELECT *, date(tgl_kontrol) as tgl_kontrol2 
              FROM vclaim_rencana_kontrol_inap 
              WHERE no_surat = '$noSurat'";
      $rs = $base->dbQuery($sql);
      
      $sep = $rs->fields['sep'];
      $noka = $rs->fields['noka'];
      $response_sep_saved = $rs->fields['data_respon_sep'];
      $response_sep = json_decode($response_sep_saved,true);
      
      $nama_peserta = ($response_sep['response']['peserta']['nama'] != '') ? $response_sep['response']['peserta']['nama'] : $rs->fields['nama_peserta'];
      $tgl_kontrol = ($rsp_data['tglRencanaKontrol'] != '' ) ? trim($rsp_data['tglRencanaKontrol']) : $rs->fields['tgl_kontrol2'];
      $jns_kontrol = ($rsp_data['jnsKontrol'] != '' ) ? trim($rsp_data['jnsKontrol']) : $rs->fields['jns_kontrol'];
      $kode_poli = ($rsp_data['poliTujuan'] != '' ) ? trim($rsp_data['poliTujuan']) : $rs->fields['kode_poli'];
      $kode_dpjp = ($rsp_data['kodeDokter'] != '' ) ? trim($rsp_data['kodeDokter']) : $rs->fields['kode_dpjp'];
      
      $addAttr = 'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;" style="background-color:#eee;"';
      $rs_pelayanan = $base->dbQuery($this->sql_pelayanan);
      $cb_pelayanan = $rs_pelayanan->getMenu2("jns_kontrol", $jns_kontrol, false,false,0,'id="jns_kontrol" class="textbox" '.$addAttr);

      //B: mobilejkn_rk
      $is_use_rk_app_jkn = strtolower(trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_rk_app_jkn'")));
      if($rs->fields['jns_kontrol'] == '2' && $is_use_rk_app_jkn == 't'){
        $rs_pasien = $base->dbQuery("SELECT a.pid,format_rm(a.pid) as no_rm, b.name_real, b.nat_id_nr,a.is_inpatient FROM regpatient a, person b WHERE a.pid = b.pid AND trim(lower(a.no_sep)) = trim(lower('".$sep."')) ORDER BY a.reg_date DESC LIMIT 1"); //mobilejkn_aspel - tambah field a.is_inpatient
        $no_rm = $rs_pasien->fields['no_rm'];
        $nik_pasien = $rs_pasien->fields['nat_id_nr'];
				$is_inpatient = $rs_pasien->fields['is_inpatient'];//mobilejkn_aspel
        //if($this->S['userdata']->is_admin == 't')
        if(1==1)
        {
          if($no_rm == ''){ // Saat rebcana kontrol nomer SEP nya wajib ada di registrasi karna akan jadi perjanjian
            die('<script type="text/javascript">alert("Tidak ditemukan registrasi pasien dengan nomer SEP '.$sep.' ");location.replace("?mod=vclaim_spri_nh&cmd=rencana_kontrol_add");</script>');
          }
        }

				$is_rkjanji = 't';
      }
      //E: mobilejkn_rk

    }
    
    $disp_reset = "display : none;";
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("Edit Rencana Kontrol [Data From WS Vclaim 2.0]"),
      'Simpan'        => $base->getLang("Simpan"),  
      'Batal'         => $base->getLang("Batal"),
      'DISP_RESET'    => $disp_reset,
      'ACT'           => 'update',
      'RESPONSE_SEP'  => $response_sep_saved,
      'VSEP'          => $sep,
      'VNOKA'         => $noka,
      'VNAMA'         => $nama_peserta,
      'VNAMA_PESERTA' => $nama_peserta,
      'READ_SEP'      => $read_sep,
      'DISP_CARI_SEP' => $disp_cari_sep,
      'DISP_CARI_SEP2'=> $disp_cari_sep2,
      'CB_PELAYANAN'  => $cb_pelayanan,
      'VNO_SURAT'     => $noSurat,
      'VKODE_POLI'    => trim($kode_poli),
      'VKODE_DPJP'    => $kode_dpjp,
      'VTGL_KONTROL'  => $dp->iddate2isodate($tgl_kontrol),

      // B: mobilejkn_rk
      'VNORM'         => $no_rm,
      'VPID'          => $rs_pasien->fields['pid'],
      'VNIK'          => $nik_pasien,
      'VDISADMIN'     => $this->S['userdata']->is_admin == 't' ? '' : 'none',
      'VUSENEW'       => $this->S['userdata']->is_admin == 't' ? 't' : 'f',
      'VDISRKJANJI'   => ($is_rkjanji == 't' && $is_inpatient !='t') ? '' : 'display:none;',//mobilejkn_aspel
      'VISRKJANJI'    => $is_rkjanji,
      //E: mobilejkn_rk

      'IS_INP'        => $is_inpatient,//mobilejkn_aspel
			'IS_USE_KUOTA_JKN' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_kuota_jkn'"), // cek kuota JKN / Non JKN
      'SID'           => MYSID,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_rencana_kontrol_act($base) /*{{{*/
  {
    $act = strtolower(trim($this->get_var('act')));
    
    // Parameter 1: Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $jns_kontrol = $this->get_var('jns_kontrol',2,'int');
    $jns_kontrol = (intval($jns_kontrol) != 1) ? 2 : 1;
    
    // die('asup');

    //B: mobilejkn_rk
    $is_use_rk_app_jkn = strtolower(trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_rk_app_jkn'")));
    $sel_jadwal = $this->get_var('sel_jadwal');
    $sel_aspel = $this->get_var('sel_aspel',0);# mobilejkn_aspel
    $is_inpatient = $this->get_var('is_inpatient');# mobilejkn_aspel
		$tanggalperiksa = $this->get_var('tgl_kontrol');
		$pid_pasien = $this->get_var('pid_pasien');
		if($sel_jadwal){
          $docs = $base->dbGetOne("SELECT pid FROM doctor_schedule WHERE dsid = $sel_jadwal");

	  // START: Blocking Libur Nasional
	  if ($is_inpatient != 't') {
		  $jkn_blocking_libur_nasional = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'jkn_blocking_libur_nasional'");
		  if ($jkn_blocking_libur_nasional == 't') {
			  $tgl_cek_libur = date('Y-m-d', strtotime($tanggalperiksa));
			  $check_libur = $base->db->Execute("SELECT event FROM perjanjian_tanggal_merah WHERE DATE(tanggal) = ? LIMIT 1", array($tgl_cek_libur));

			  if ($check_libur && !empty($check_libur->fields['event'])) {
				  $nama_libur = $check_libur->fields['event'];
				  $pesan = "Mohon maaf, tidak dapat membuat perjanjian pada tanggal tersebut karena hari libur nasional ({$nama_libur}). Silakan pilih tanggal lain.";

				  die("<script language='javascript'>alert('{$pesan}');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add');</script>");
			  }
		  }
	  }
	  // END: Blocking Libur Nasional
        
          $cek_double  = $base->dbQuery("SELECT xx.peid FROM (
              -- B: Cek yg masih data perjanjian
              (SELECT peid
                                                  FROM perjanjian
                                                  WHERE 1=1 -- no_referensi_jkn = '{$nomorreferensi}'
                                                  AND DATE(tgl_janji) = DATE('{$tanggalperiksa}')
                                                  --AND no_kartu_jkn = '{$nomorkartu}'
                                                  AND pid = '".$pid_pasien."'
              --AND dsid = ".$dsid."
              AND doctor_id = ".$docs."
              )
              -- E: Cek yg masih data perjanjian
              /*
              UNION ALL
              -- B: Cek yg sudah di registrasi (dipadang masuk for_backup)
              (SELECT peid
              FROM perjanjian_for_backup a
              JOIN regpatient b ON (a.regpid = b.regpid)
                                                        WHERE 1=1 -- a.no_referensi_jkn = '{$nomorreferensi}'
                                                        AND DATE(a.tgl_janji) = DATE('{$time}')
                                                        AND a.no_kartu_jkn = '{$nomorkartu}'
              AND a.dsid = ".$dsid.")
              -- E: Cek yg sudah di registrasi (dipadang masuk for_backup)
              */
                  ) xx");
	
		//B: Bloking kalo sudah ada di perjanjian
     	 if(!$cek_double->EOF){
				 die("<script language='javascript'>alert('Nomor Antrean Hanya Dapat Diambil 1 Kali Pada Tanggal dan Dokter Yang Sama');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add');</script>");
				}
		}
      //E: Bloking kalo sudah ada di perjanjian
	
    //if($this->S['userdata']->is_admin == 't')
    if($is_use_rk_app_jkn == 't')
    {
      if($jns_kontrol == 2 && ($act == 'insert' || $act == 'update')){
        if($sel_jadwal == ''){
          die("<script language='javascript'>alert('Jadwal dokter (Teramedik) belum dipilih!');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add');</script>");
        }

        # B: mobilejkn_aspel
        if($sel_aspel == '' && $is_inpatient!='t'){
          die("<script language='javascript'>alert('Assesment Pelayanan belum dipilih!');window.location.replace('?mod=vclaim_spri_nh&cmd=rencana_kontrol_add');</script>");
        }
        # E:mobilejkn_aspel
      }
    }
    //E: mobilejkn_rk

    if($act == 'insert') {
      $note = "Tambah";
      $return_request = true;
      $responseAll = $this->_ws_rencana_kontrol_ins($base,$return_request);
      $response = $responseAll['res'];
    } else if($act == 'update') {
      $note = "Edit";
      $return_request = true;
      $responseAll = $this->_ws_rencana_kontrol_upd($base,$return_request);
      $response = $responseAll['res'];
    } else if($act == 'delete') {
      $note = "Hapus";
      $response = $this->_ws_rencana_kontrol_del($base);
    } else {
      die("<script language='javascript'>alert('Method act=$act tidak tersedia!');history.back(-1);</script>");
    }
    
    $md_res = $response['metaData'];
    $rs_res = $response['response'];
    
    if($act == 'insert' || $act == 'update') {
      if($md_res['code'] == '200') {
        if($jns_kontrol == '2' || $rs_res['noSuratKontrol'] != ''){
          $ttl = "Kunjungan Kontrol";
          $noSurat = $rs_res['noSuratKontrol'];
        } else {
          $ttl = "Inap";
          $noSurat = $rs_res['noSPRI'];
        }
	// Hide atas permintaan user
	//$msg = "$note Sukses..!!\\nNo. Rencana $ttl : $noSurat";
        $reload = "window.opener.location.reload()";
				$prn = "window.open('printnew.php?mod=vclaim_spri_nh&cmd=rencana_kontrol_print&noSurat=".$noSurat."&jnsKontrol=".$jns_kontrol."', 'print surat kontrol', 'toolbar=no,  width=850, height=500, top=100, left=100');";

        $act_db = $this->_ins_upd_del_db($base,$act,$responseAll);

        //B: mobilejkn_rk
        //if($this->S['userdata']->is_admin == 't' && $jns_kontrol == 2 && ($act_db))
        if($jns_kontrol == 2 && ($act_db) && $is_use_rk_app_jkn == 't')
        {
          $act_jkn = $this->_ins_upd_del_jkn_db($base,$act,$response['response']);
        }
        //E: mobilejkn_rk

      } else {
        $msg = "$note Gagal..!!\\nResponse WS Vclaim BPJS :\\n[".$md_res['code']."] ".$md_res['message'];
	$reload = "";
	$prn = "";
      }
      die("<script type='text/javascript'> alert('$msg');$prn;$reload;window.close();</script>");
    } else if($act == 'delete') {
      // $this->myprint_r($response);
      if($md_res['code'] == '200') {
        $msg = "Hapus Sukses..!!";
        
        $act_db = $this->_ins_upd_del_db($base,$act,$response);

        //B: mobilejkn_rk
        //if($this->S['userdata']->is_admin == 't' && ($act_db))
        if(($act_db) && $is_use_rk_app_jkn == 't')
        {
          $nosuratkontrol['noSuratKontrol'] = $this->get_var('noSurat','','txt');
          $act_jkn = $this->_ins_upd_del_jkn_db($base,$act,$nosuratkontrol);
          $msg .= " (".$act_jkn.")";
        }
        //E: mobilejkn_rk

      } else {
        $msg = "Hapus Gagal..!!\nResponse WS Vclaim BPJS :\n[".$md_res['code']."] ".$md_res['message'];
      }
      
      $result['code'] = $md_res['code'];
      $result['message'] = $msg;
      
      $result = json_encode($result);
      die($result);
    }
    
    die($response_json);
  } /*}}}*/
  
  function _ins_upd_del_db($base,$act,$response) /*{{{*/
  {
    $dp = new dateparse;
    // $base->db->debug = true;
    $base->db->beginTrans();
    $user_id = $this->S['userdata']->pid;
    
    $data_sep = $this->get_var('response_sep');
    $no_kontrol = $this->get_var('no_kontrol','','txt');
    $noSurat = $this->get_var('noSurat','','txt');
    
    //Jenis kontrol --> 1: SPRI, 2: Rencana Kontrol
    $jns_kontrol = $this->get_var('jns_kontrol',2,'int');
    $jns_kontrol = (intval($jns_kontrol) != 1) ? 2 : 1;
    
    $tgl_kontrol = $this->get_var('tgl_kontrol',date('d-m-Y'));
    $tgl_kontrol = $dp->iddate2isodate($tgl_kontrol);
    
    //B:Action HAPUS
    if($act == 'delete' && $noSurat!='') {
      $vrkiid = $base->dbGetOne("SELECT vrkiid FROM vclaim_rencana_kontrol_inap WHERE no_surat='$noSurat' LIMIT 1");
      
      $vrkiid_bu = $base->dbGetOne("SELECT nextval('vclaim_rencana_kontrol_inap_bu_vrkiid_bu_seq')");
      $ok1 = $base->dbGetOne("UPDATE vclaim_rencana_kontrol_inap SET vrkiid_bu=$vrkiid_bu WHERE vrkiid=$vrkiid");
      
      $ok2  = $base->dbQuery("INSERT INTO vclaim_rencana_kontrol_inap_bu
                              SELECT * FROM vclaim_rencana_kontrol_inap WHERE vrkiid=$vrkiid");
      
      $ok3  = $base->dbQuery("UPDATE vclaim_rencana_kontrol_inap_bu 
                              SET du = 'd', du_id=$user_id, du_time='now()'
                              WHERE vrkiid_bu=$vrkiid_bu");
      
      $ok = $base->dbQuery("DELETE FROM vclaim_rencana_kontrol_inap WHERE vrkiid=$vrkiid");
    
      if($base->db->debug) {
        $ret = false;
        $base->db->rollBackTrans();
      }
    
      if($ok) {
        $ret = true;
        $base->db->commitTrans();
      } else {
        $ret = false;
        $base->db->rolBackTrans();
      }
      
      return $ret;
    }
    //E:Action HAPUS
    
    if($jns_kontrol == '1'){
      $noSurat = $response['res']['response']['noSPRI'];
      $diagnosa = $response['res']['response']['namaDiagnosa'];
    } else {
      $noSurat = $response['res']['response']['noSuratKontrol'];
      $diagnosa = '';
    }
    
    $rec = array();
    $rec['sep']                   = $this->get_var('sep','','txt');
    $rec['noka']                  = $this->get_var('noka','','txt');
    $rec['nama_peserta']          = $this->get_var('nama','','txt');
    $rec['tgl_kontrol']           = $tgl_kontrol;
    $rec['kode_poli']             = $this->get_var('poli','','txt');
    $rec['nama_poli']             = $this->get_var('nama_poli','','txt');
    $rec['kode_dpjp']             = $this->get_var('kode_dokter','','txt');
    $rec['nama_dpjp']             = $this->get_var('nama_dokter','','txt');
    $rec['data_request_kontrol']  = $response['req'];
    $rec['diagnosa']              = $diagnosa;
    $rec['data_respon_kontrol']   = json_encode($response['res']);
    $rec['modify_id']             = $user_id;
    $rec['modify_time']           = 'now()';
    
    if($act == 'insert') {
      $rec['no_surat']        = $noSurat;
      $rec['jns_kontrol']     = $jns_kontrol;
      $rec['data_respon_sep'] = $data_sep;
      $rec['create_id']       = $user_id;
      
      $sql = "SELECT * FROM vclaim_rencana_kontrol_inap WHERE 1=2";
      $rs = $base->dbQuery($sql);
      $sql = $base->db->getInsertSQL($rs,$rec);
    } elseif($act == 'update' && $no_kontrol!='') {
      $sql = "SELECT * FROM vclaim_rencana_kontrol_inap WHERE no_surat='$no_kontrol' LIMIT 1";
      $rs = $base->dbQuery($sql);
      
      $vrkiid = $rs->fields['vrkiid'];
      
      $vrkiid_bu = $base->dbGetOne("SELECT nextval('vclaim_rencana_kontrol_inap_bu_vrkiid_bu_seq')");
      $ok1 = $base->dbGetOne("UPDATE vclaim_rencana_kontrol_inap SET vrkiid_bu=$vrkiid_bu WHERE vrkiid=$vrkiid");
      
      $ok2  = $base->dbQuery("INSERT INTO vclaim_rencana_kontrol_inap_bu
                              SELECT * FROM vclaim_rencana_kontrol_inap WHERE vrkiid=$vrkiid");
      
      $ok3  = $base->dbQuery("UPDATE vclaim_rencana_kontrol_inap_bu 
                              SET du = 'u', du_id=$user_id, du_time='now()'
                              WHERE vrkiid_bu=$vrkiid_bu");
      
      $sql = $base->db->getUpdateSQL($rs,$rec);
    }
    
    $ok = $base->dbQuery($sql);
    
    if($base->db->debug) {
      $ret = false;
      $base->db->rollBackTrans();
    }
    
    if($ok) {
      $ret = true;
      $base->db->commitTrans();
    } else {
      $ret = false;
      $base->db->rolBackTrans();
    }
    
    return $ret;
  } /*}}}*/
  
  function sub_rencana_kontrol_print($base) /*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_print.html");
    $noSurat = $this->get_var('noSurat','','txt');
    
    $jnsKontrol = $this->get_var('jnsKontrol','','txt');
    $data_rk = $this->_ws_cari_surat_kontrol($base);
    
    $md_data_rk = $data_rk['metaData'];
    $rs_data_rk = $data_rk['response'];
    
    // echo("<br>RESPONSE : ");
    // $this->myprint_r($data_rk);
    
    if($noSurat != '') {
      $sql = "SELECT * FROM vclaim_rencana_kontrol_inap WHERE no_surat='$noSurat'";
      $rs = $base->dbQuery($sql);
      
      $sep = $rs->fields['sep'];
      $noka = $rs->fields['noka'];
      $response_sep_saved = $rs->fields['data_respon_sep'];
      $response_sep = json_decode($response_sep_saved,true);
      
      $getDiagJSON = $base->dbGetone("SELECT response_bpjs FROM verifikasi_bpjs where no_kartu = '$noka' ORDER BY bpjsid DESC LIMIT 1");
      $getDiagDecode = json_decode($getDiagJSON, true);
      $getDiag = $getDiagDecode['sep_vclaim_2.0']['diagnosa']; 
    }

    $getDiagFromResponse = $data_rk['response']['sep']['diagnosa'];
    
    if(trim($rs_data_rk['sep']['peserta']['noKartu']) != '') {
      $no_kartu = $rs_data_rk['sep']['peserta']['noKartu'];
    } else if(trim($response_sep['response']['peserta']['noKartu'])) {
      $no_kartu = $response_sep['response']['peserta']['noKartu'];
    } else {
      $no_kartu = $noka;
    }
    
    if(trim($rs_data_rk['sep']['peserta']['nama'] != '')) {
      $nama = $rs_data_rk['sep']['peserta']['nama'];
    } else {
      $nama = $response_sep['response']['peserta']['nama'];
    }
    
    if(trim($rs_data_rk['sep']['peserta']['kelamin'] != '')) {
      $sex = $rs_data_rk['sep']['peserta']['kelamin'];
    } else {
      $sex = $response_sep['response']['peserta']['kelamin'];
    }
    
    if(trim($rs_data_rk['sep']['peserta']['tglLahir'] != '')) {
      $tglLahir = $rs_data_rk['sep']['peserta']['tglLahir'];
    } else {
      $tglLahir = $response_sep['response']['peserta']['tglLahir'];
    }
    
    if(trim($rs_data_rk['sep']['diagnosa'] != '')) {
      $diagnosa = $rs_data_rk['sep']['diagnosa'];
    } else {
      $diagnosa = $response_sep['response']['diagnosa'];
    }
    
    $dpjp_empty = str_repeat("&nbsp;", 50);
    if($rs_data_rk['jnsKontrol'] == '1') {
      $ttl_kontrol_inap = 'Inap';
      $dpjp = ($rs_data_rk['namaDokter'] == '') ? "<u>$dpjp_empty</u>" : $rs_data_rk['namaDokter'];
      $disp_dr_tuju = "display:none;";
    } else {
      $ttl_kontrol_inap = 'Kontrol';
      $dpjp = ($rs_data_rk['namaDokterPembuat'] == '') ? "<u>$dpjp_empty</u>" : $rs_data_rk['namaDokterPembuat'];
      $disp_dr_tuju = "";
    }

    //B: mobilejkn_rk
    $is_use_rk_app_jkn = strtolower(trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_rk_app_jkn'")));
    if($rs->fields['kode_booking_jkn'] != '' && $is_use_rk_app_jkn == 't'){
      $no_antrian_jkn = $base->dbGetOne("SELECT MAX(aa.no_urut) FROM (
        (SELECT a.no_urut FROM perjanjian a WHERE a.kode_booking_jkn = '".$rs->fields['kode_booking_jkn']."' AND a.no_referensi_jkn = '".$rs_data_rk['noSuratKontrol']."')
        UNION ALL
        (SELECT a.no_urut FROM perjanjian_for_backup a WHERE a.kode_booking_jkn = '".$rs->fields['kode_booking_jkn']."' AND a.no_referensi_jkn = '".$rs_data_rk['noSuratKontrol']."' AND a.delete_note = 'registered')
      ) aa");
    }
    //E: mobilejkn_rk

    $tpl->assign(array(
      'KONTROL_INAP'  => $base->getLang($ttl_kontrol_inap),
      'DISP_DR_TUJU'  => $disp_dr_tuju,
      'VNAMA_RS'      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
      'VNO_SURAT'     => $rs_data_rk['noSuratKontrol'],
      'VNO_KARTU'     => $no_kartu,
      'VNAMA_PESERTA' => $nama,
      'VJK'           => ($sex == 'L') ? "Laki-laki" : "Perempuan",
      'VTGL_LAHIR'    => $dp->isodate2stringina($tglLahir),
      'VDIAGNOSA'     => ($diagnosa != '') ? $diagnosa : (($getDiagFromResponse != '') ? $getDiagFromResponse : $getDiag), 
      'VTGL_KONTROL'  => $dp->isodate2stringina($rs_data_rk['tglRencanaKontrol']),
      'VPOLITUJUAN'   => $rs_data_rk['namaPoliTujuan'],
      'VDOKTER_TUJU'  => $rs_data_rk['namaDokter'],
      'VDPJP'         => $dpjp,
      'VTGL_ENTRY'    => $rs_data_rk['tglTerbit'],
      'VTGL_TODAY'    => date('d-m-Y H:i'),

      //B: mobilejkn_rk
      'VDISANTRIAN'   => $rs->fields['kode_booking_jkn'] != '' ? '' : 'none',
      'VNO_ANTREAN'   => $no_antrian_jkn,
      //E: mobilejkn_rk

      'VKODE_BOOKING' => $rs->fields['kode_booking_jkn'], # mobilejkn_aspel
      'VDISDIAG'      => ($jnsKontrol == '1') ? 'none' : '',
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_pilih_skdp_admission($base)/*{{{*/
  {
    $filter_tgl = $this->get_var('filter_tgl',2);
    $nokartu = $this->get_var('nokartu','');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));

    $data_rk = array();
    $data_rk_list = array();

    if($this->get_var('act') == 'get_surat'){
        $r = $this->_ws_cari_surat_kontrol($base);
        $rsp_data = $r['response'];

        //$this->myprint_r($r);

        $ret['code'] = $r['metaData']['code'];
        $ret['message'] = $r['metaData']['message'];

        if($ret['code'] == '200'){
                $ret['jnsKontrol'] = $r['response']['jnsKontrol'];
                $ret['poliTujuan'] = $r['response']['poliTujuan'];
                $ret['namaPoliTujuan'] = $r['response']['namaPoliTujuan'];
                $ret['kodeDokter'] = $r['response']['kodeDokter'];
                $ret['namaDokter'] = $r['response']['namaDokter'];
                $ret['kodeDokterPembuat'] = $r['response']['kodeDokterPembuat'];
                $ret['namaDokterPembuat'] = $r['response']['namaDokterPembuat'];

                $ret['diagnosa'] = ($r['response']['sep']['diagnosa']) ? $r['response']['sep']['diagnosa'] : '';
                $ret['noRujukan'] = ($r['response']['sep']['provPerujuk']['noRujukan']) ? $r['response']['sep']['provPerujuk']['noRujukan'] : '';
                $ret['kdProviderPerujuk'] = ($r['response']['sep']['provPerujuk']['kdProviderPerujuk']) ? $r['response']['sep']['provPerujuk']['kdProviderPerujuk'] : '';
                $ret['nmProviderPerujuk'] = ($r['response']['sep']['provPerujuk']['nmProviderPerujuk']) ? ($r['response']['sep']['provPerujuk']['nmProviderPerujuk']) : '';
                $ret['asalRujukan'] = $r['response']['sep']['provPerujuk']['asalRujukan'];

                if($r['response']['sep']['noSep'] != '' && $r['response']['kodeDokterPembuat'] == ''){ // Kondisi jika dokter buat kosong tapi info SEP ada, ambil dokter buat dari API SEP
                      $timestmp       = time();
                      $cari           = trim($r['response']['sep']['noSep']);
                      $url            = $this->url."SEP/".$cari;;
                      $res       = $this->_send_request_new($url, $this->HashBPJS($base, $this->uid,$this->secret), $this->uid, $timestmp);
                      //$this->myprint_r($res);
                      $ret['kodeDokterPembuat'] = $res['response']['dpjp']['kdDPJP'];
                      $ret['namaDokterPembuat'] = $res['response']['dpjp']['nmDPJP'];
                }
        }
        //$this->myprint_r($ret);
        die(json_encode($ret));
    }

    $tpl = $base->_get_tpl("bpjs/rencana_kontrol_list_admission.html");
    $tpl->defineDynamicBlock("row");

    $data_rk = $this->_ws_list_rencana_kontrol($base);

    // $this->myprint_r($data_rk);
    if($data_rk['metaData']['code'] != '200') {
      $tpl->assign('row',"<tr><td colspan='14' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
    } else {
      $data_rk_list = $data_rk['response']['list'];

      $no = 0;
      foreach($data_rk_list as $key => $fileds) {
        if(trim($nokartu) != trim($fileds['noKartu'])) continue;
        $no++;
        $noSurat = $fileds['noSuratKontrol'];

        $fungsi = "<input type='button' onClick='pilihIni(\"".$noSurat."\");' value='Pilih' class='btn btn-default btn-pilih' />";

        $tpl->assignDynamic('row',array(
          'VNO'             => $no,
          'VFUNGSI'         => $fungsi,
          'VNO_KONTROL'     => $noSurat,
          'VJNS_KONTROL'    => ($fileds['jnsKontrol'] == '1') ? $base->getLang('Inap') : $base->getLang('Kontrol'),
          'VTGL_RCN_KTRL'   => $fileds['tglRencanaKontrol'],
          'VTGL_TRBT_KTRL'  => $fileds['tglTerbitKontrol'],
          'VSEP_ASAL'       => $fileds['noSepAsalKontrol'],
          'VPOLI_ASAL'      => $fileds['namaPoliAsal'],
          'VPOLI_TUJUAN'    => $fileds['namaPoliTujuan'],
          'VDOKTER'         => $fileds['namaDokter'],
          'VNO_KARTU'       => $fileds['noKartu'],
          'VNAMA'           => $fileds['nama'],
        ));
        $tpl->parseConcatDynamic('row');
      }

      if($no == 0){
            $tpl->assign('row',"<tr><td colspan='14' style='text-align:center;color:red;'>Response WS Vclaim BPJS : [".$data_rk['metaData']['code']."] ".$data_rk['metaData']['message']."</td></tr>");
      }
    }
    $filter_tgl = ($filter_tgl != 1) ? 2 : 1;
    $sql_filter_tgl  = "SELECT * FROM (
                          select 'Tanggal Entri', 1 as fid union all
                          select 'Tanggal Rencana Kontrol', 2 as fid
                        ) x";
    $rs_filter_tgl = $base->dbQuery($sql_filter_tgl);
    $cb_filter_tgl = $rs_filter_tgl->getMenu2('filter_tgl',$filter_tgl, true, false, 0, "class='textbox' id='filter_tgl'" );

    $tpl->assign(array(
      'TITLE'         => $base->getLang("List Rencana Kontrol [No. Kartu ".$nokartu."]"),
      'FILTER_BY'     => $base->getLang("Filter Berdasarkan"),
      'sd'            => $base->getLang("s.d."),
      'Tampil'        => $base->getLang("Tampil"),
      'add_rk'        => $base->getLang("Tambah Rencana Kontrol"),
      'FUNGSI'        => $base->getLang("Fungsi"),
      'NO_KONTROL'    => $base->getLang("No. Surat"),
      'JNS_LAYAN'     => $base->getLang("Jenis Pelayanan"),
      'JNS_KONTROL'   => $base->getLang("Kontrol / Inap"),
      'TGL_RCN_KTRL'  => $base->getLang("Tgl. Rencana Kontrol"),
      'TGL_TRBT_KTRL' => $base->getLang("Tgl. Entri"),
      'SEP_ASAL'      => $base->getLang("No. SEP Asal"),
      'POLI_ASAL'     => $base->getLang("Poli Asal"),
      'POLI_TUJUAN'   => $base->getLang("Poli Tuju"),
      'TGL_SEP'       => $base->getLang("Tgl. SEP"),
      'DOKTER'        => $base->getLang("Nama DPJP"),
      'NO_KARTU'      => $base->getLang("No. Kartu"),
      'NAMA'          => $base->getLang("Nama Lengkap"),
      'CB_FILTER_TGL' => $cb_filter_tgl,
      'VTGL1'         => $tgl1,
      'VTGL2'         => $tgl2,
      'NO_SURAT'      => $no_surat,
      'SID'           => MYSID,
      'VNOKARTU'     => $nokartu,
    ));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_cari_skdp_admission($base) /*{{{*/
  {
                // $base->db->debug=true;
                $kartu = $this->get_var('nokartu');

                $uri = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_bpjs'");
                //myprint_r($data_rujukan);
                $data_rk = $this->_ws_list_rencana_kontrol($base);
                //myprint_r($data_rk);
                if($data_rk['response']!=''){
                        $x=1;
                        //echo $data_rujukan['response']['rujukan']['peserta']['noKartu'];
                        foreach($data_rk['response']['list'] as $key => $value){
                                if($value['noKartu']==$kartu){
                                   $rows[$x]['nosuratkontrol']         = $value['noSuratKontrol'];
                                   $rows[$x]['jnspelayanan']           = $value['jnsPelayanan'];
                                   $rows[$x]['jnskontrol']             = $value['jnsKontrol'];
                                   $rows[$x]['namajnskontrol']         = $value['namaJnsKontrol'];
                                   $rows[$x]['tglrencanakontrol']      = $value['tglRencanaKontrol'];
                                   $rows[$x]['tglterbitkontrol']       = $value['tglTerbitKontrol'];
                                   $rows[$x]['nosepasalkontrol']       = $value['noSepAsalKontrol'];
                                   $rows[$x]['poliasal']               = $value['poliAsal'];
                                   $rows[$x]['namapoliasal']           = $value['namaPoliAsal'];
                                   $rows[$x]['politujuan']             = $value['poliTujuan'];
                                   $rows[$x]['namapolitujuan']         = $value['namaPoliTujuan'];
                                   $rows[$x]['tglsep']                 = $value['tglSEP'];
                                   $rows[$x]['kodedokter']             = $value['kodeDokter'];
                                   $rows[$x]['namadokter']             = $value['namaDokter'];
                                   $rows[$x]['nokartu']                = $value['noKartu'];
                                   $rows[$x]['nama']                   = $value['nama'];
                                   $x++;

                                }
                        }
                if($x>1){
                        $result = array(
                                'success'=>true,
                                'data'=>$rows,
                                'message'=>''
                        );
                }else{
                        $result = array(
                                'success'=>false,
                                'data'=>null,
                                'message'=>'No Surat Kontrol Tidak Di Temukan!'
                        );
                }
        }else{

                $result = array(
                                'success'=>false,
                                'data'=>null,
                                'message'=>'No Surat Kontrol Tidak Di Temukan!'
                        );
        }
        /*echo json_encode($result);*/
        die(json_encode($result));
   }/*}}}*/

   //B: mobilejkn_rk
   function sub_get_jadwal_dokter($base){
       //if($this->S['userdata']->pid == 1) $base->db->debug = true;
      $sel_dpjp = $this->get_var('sel_dpjp');
      $sel_poli = $this->get_var('sel_poli');
      $tgl_kontrol = $this->get_var('tgl_kontrol');

      $weekday = date('w',strtotime($tgl_kontrol));

			//B: Bloking jika dokter cuti
			$addSELECT = "";
			$jkn_blocking_dokter_cuti = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'jkn_blocking_dokter_cuti'");
			if ($jkn_blocking_dokter_cuti == 't') {
				$addSELECT = ", (SELECT TRUE FROM doctor_unschedule aa WHERE a.pid = aa.pid AND '$tgl_kontrol'::date BETWEEN aa.mulai::date AND aa.akhir::date LIMIT 1) AS is_cuti";
			}
			//E: Bloking jika dokter cuti

      $rs = $base->dbQuery("SELECT get_doctor_name(a.pid) as nama_dokter, a.dsid, a.start_hour, a.start_minute, a.end_hour, a.end_minute,
                                a.kuota_jkn, get_sisa_kuota_jadwal_dokter(a.dsid, TRUE, '$tgl_kontrol'::date) AS sisa_kuota_jkn
																$addSELECT
                                      FROM doctor_schedule a
                                        JOIN department b ON (a.did = b.did)
                                        JOIN person c ON (a.pid = c.pid)
                                        JOIN emp d ON (c.pid = d.pid)
                                      WHERE TRIM(LOWER(b.bpjs_dept_code)) = TRIM(LOWER('".$sel_poli."'))
                                            AND d.kd_dpjp = ".$sel_dpjp."
					    AND a.weekday = ".$weekday."
					AND a.is_vip IS FALSE
				      GROUP BY nama_dokter, a.dsid, a.start_hour, a.start_minute, a.end_hour, a.end_minute
				ORDER BY a.start_hour, a.start_minute ASC");
      $option = '<option value=""> -- Pilih Jadwal Dokter  --</option>';
      if($rs->EOF){

      }else{
        while(!$rs->EOF){
          if($rs->fields['dsid'] != '')
            $ls_dsid .= $rs->fields['dsid'].",";

          $rs->moveNext();
        }

        if($ls_dsid != ''){
          $ls_dsid = substr($ls_dsid,0,-1);
          $rs_janji = $base->dbQuery("SELECT a.peid as id, a.dsid FROM perjanjian a WHERE DATE(a.tgl_janji) = DATE('".$tgl_kontrol."') AND a.dsid IN (".$ls_dsid.")
                                      UNION ALL
                                      SELECT a.peid as id, a.dsid FROM perjanjian_for_backup a WHERE DATE(a.tgl_janji) = DATE('".$tgl_kontrol."') AND a.dsid IN (".$ls_dsid.") AND a.delete_note = 'registered'");

          while(!$rs_janji->EOF){
            $data_jum[$rs_janji->fields['dsid']]++;
            $rs_janji->moveNext();
          }
        }
        $rs->moveFirst();
        $no = 1;
        while(!$rs->EOF){
          $jam_mulai = str_pad($rs->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs->fields['start_minute'],2,"0",STR_PAD_LEFT);
          $jam_selesai = str_pad($rs->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs->fields['end_minute'],2,"0",STR_PAD_LEFT);

          if($no == 1) $selected = 'selected';
          else $selected = '';

          $nama_dokter = str_replace("'","`",$rs->fields['nama_dokter']);
					if ($rs->fields['is_cuti'] == 't') {
						$nama_dokter = '(Cuti) '.$nama_dokter;
						$selected = 'disabled';
						$no--;
					}
          $option .= '<option value="'.$rs->fields['dsid'].'" '.$selected.' data-sisa-kuota-jkn="'.$rs->fields['sisa_kuota_jkn'].'">'.($nama_dokter).' ('.$jam_mulai.' - '.$jam_selesai.') | '.$rs->fields['kuota_jkn'].' | '.$rs->fields['sisa_kuota_jkn'].' | '.@intval($data_jum[$rs->fields['dsid']]).'</option>';

          $no++;
          $rs->moveNext();
        }
      }

      echo $option;
      die();
   }

   function _ins_upd_del_jkn_db($base,$act,$response,$from_update = 'f'){
    $pid_pasien = $this->get_var('pid_pasien');
    $nik_pasien = $this->get_var('nik_pasien');
    $sel_jadwal = $this->get_var('sel_jadwal');
    $sel_aspel  = $this->get_var('sel_aspel',0);# mobilejkn_aspel

    if($act == 'insert'){ // berhasil insert rencana kontrol
      $insert_janji = $this->_ins_janji_jkn_db($base,$response);
      return $insert_janji;
    }elseif($act == 'delete'){ // berhasil delete rencana kontrol
      // Cek di backup apakah merupakan rencana kontrol-JKN
      if($from_update == 't') $du = 'u';
      else $du = 'd';

      $cek_bu = $base->dbGetOne("SELECT kode_booking_jkn FROM vclaim_rencana_kontrol_inap_bu
                                  WHERE no_surat='".$response['noSuratKontrol']."'
                                        AND kode_booking_jkn IS NOT NULL
                                        AND kode_booking_jkn <> ''
                                        AND jns_kontrol = '2'
                                        AND du = '".$du."'
                                  ORDER BY du_time DESC LIMIT 1");
      if($cek_bu != ''){ // jika merupakan rk-jkn
        $delete_janji = $this->_del_janji_jkn_db($base,$response,$cek_bu);
        return $delete_janji;
      }else{
        return '';
      }
    }elseif($act == 'update'){ // berhasil update rencana kontrol
      //Hapus dulu janji dan JKN nya
      $delete_janji = $this->_ins_upd_del_jkn_db($base,'delete',$response,'t');
      if($delete_janji != '') echo "<script language='javascript'>alert('".$delete_janji."');</script>";

      //Insert deui anu baru
      $insert_janji = $this->_ins_janji_jkn_db($base,$response);
      return $insert_janji;
    }

   }

   function _del_janji_jkn_db($base,$response,$kode_booking_jkn){
      //if($this->S['userdata']->pid == 1) $base->db->debug = true;
      $ret = '';
      $alasan_hapus = 'Hapus Rencana Kontrol';
      $rs_janji = $base->dbQuery("SELECT * FROM perjanjian WHERE kode_booking_jkn = '".$kode_booking_jkn."' AND no_referensi_jkn = '".$response['noSuratKontrol']."' ORDER BY peid DESC LIMIT 1");
      $peid = $rs_janji->fields['peid'];
      if($peid == '' || @intval($peid) == 0){
        $ret = "Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." tidak ditemukan";
        //echo "<script language='javascript'>alert('Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." tidak ditemukan');</script>";
      }else{
        $pid  = $_SESSION['userdata']->pid;
        $base->db->beginTrans();
        $ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT {$pid},'now()','".$alasan_hapus."',* FROM perjanjian where peid='$peid'");

        if(!$ok){
          $ret = false;
        }else{
          $ok = $base->dbquery("delete from perjanjian where peid='$peid'");
        }

        if($base->db->debug)
        {
          $base->db->rollbackTrans();
          die("DEBUG");
        }

        if($ok) {
          //$ret = true;
          $base->db->commitTrans();
          $ret = "Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." tanggal ".date('d-m-Y',strtotime($rs_janji->fields['tgl_janji']))." berhasil dihapus";
          //echo "<script language='javascript'>alert('Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." berhasil dihapus');</script>";
        } else {
          //$ret = false;
          $base->db->rolBackTrans();
          $ret = "Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." tanggal ".date('d-m-Y',strtotime($rs_janji->fields['tgl_janji']))." gagal dihapus";
          //echo "<script language='javascript'>alert('Perjanjian dengan nomor referensi ".$response['noSuratKontrol']." gagal dihapus');</script>";
        }

        $cek_is_jkn = $base->dbQuery("SELECT (CASE WHEN no_kartu_jkn IS NOT NULL AND no_kartu_jkn <> '' AND kode_booking_jkn IS NOT NULL THEN 't' ELSE 'f' END) as is_mobile_jkn, kode_booking_jkn
                                       FROM perjanjian_for_backup
                                       WHERE peid = ".$peid." AND delete_id = {$pid} ORDER BY peid DESC LIMIT 1");

        if($cek_is_jkn->fields['is_mobile_jkn'] == 't'){ // Jika pasien JKN
          LoadClass('modules.webservice_jknv2');
          $jkn = new webservice_jknv2($base);
          $kode_update = 99; // tidak hadir/batal
          $data_req['kodebooking'] = $cek_is_jkn->fields['kode_booking_jkn'];
          $data_req['taskid'] = @intval($kode_update);
          $data_req['waktu'] = @intval(strtotime(date('d-m-Y H:i:s'))*1000); //Waktu realtime
          $ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update, $data_req, $this->S['userdata']->pid);
          if($ok_save_jkn) {
            if($jkn->sub_get_config_send_jkn($base,8)){ // Cek config pengiriman
              $jkn->sub_send_log_jkn($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update); // Kirim taskid 99
            }
          }

          //B: Proses API batal
          $kode_update = -4; // API Batal
          $data_req = array();
          $data_req['kodebooking'] = $cek_is_jkn->fields['kode_booking_jkn'];
          $data_req['keterangan'] = $alasan_hapus;
          $ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update, $data_req, $this->S['userdata']->pid);
          if($ok_save_jkn) {
            if($jkn->sub_get_config_send_jkn($base,10)){ // Cek config pengiriman
              $jkn->sub_send_log_jkn($base, $cek_is_jkn->fields['kode_booking_jkn'], $kode_update); // Kirim taskid -2
            }
          }
          //E: Proses API batal
        }
      }
      return $ret;
   }

   function _ins_janji_jkn_db($base,$response){
      $pid_pasien = $this->get_var('pid_pasien');
      if(@intval($pid_pasien) == 0 || $pid_pasien == '') return false; // Wajib ada RM
      $nik_pasien = $this->get_var('nik_pasien');
      $sel_jadwal = $this->get_var('sel_jadwal');
      $tanggalperiksa = $this->get_var('tgl_kontrol');
      $dsid = $sel_jadwal;
      $noka = $this->get_var('noka');
      $kode_aspel = $this->get_var('sel_aspel',0); # mobilejkn_aspel

      $rs_pasien = $base->dbQuery("SELECT a.* FROM person a WHERE a.pid = ".$pid_pasien);
      $rs_dsid = $base->dbQuery("SELECT a.*, b.name_formal , get_doctor_name(a.pid) as nama_dokter
                FROM doctor_schedule a
                JOIN department b ON (a.did = b.did)
                WHERE dsid = ".$sel_jadwal);
      $jam_mulai_ = @intval($rs_dsid->fields['start_hour']);
      $menit_mulai_ = @intval($rs_dsid->fields['start_minute']);
      $jam_mulai_pelayanan_poli = str_pad($jam_mulai_,2,"0",STR_PAD_LEFT).":".str_pad($menit_mulai_,2,"0",STR_PAD_LEFT);
      $menit_dilayani_per_pasien = @intval($rs_dsid->fields['spare_time']);
      $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));

      //B: Pengambilan antrian
      //Antrian Bunda
      /*
      $no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence
                          WHERE dsid = $dsid AND date(reg_date) =date('".$tanggalperiksa."')
                          AND urutan NOT IN
                          (
                                  SELECT urutan FROM perjanjian_for_backup
                                  WHERE dsid = $dsid AND date(tgl_janji) =date('".$tanggalperiksa."')
                                  AND regpid IS NOT NULL
                                  UNION ALL
                                  SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date('".$tanggalperiksa."')
                          )");
      //B: Cek antrian perjanjian dan registrasi dari perjanjian
      $ls_ant_janji = $base->dbQuery("SELECT xx.urutan FROM (
                                      SELECT urutan FROM perjanjian_for_backup WHERE dsid = $dsid
                                      AND regpid IS NOT NULL AND date(tgl_janji) =date('".$tanggalperiksa."')
                                      UNION ALL
                                      SELECT urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date('".$tanggalperiksa."')
                              ) xx ORDER BY xx.urutan");
      if(!$ls_ant_janji->EOF){
              while(!$ls_ant_janji->EOF){
                      $rs_ls_ant_janji[] = $ls_ant_janji->fields['urutan'];
                      $ls_ant_janji->moveNext();
              }
              $temp_urutan = $no_urut_sequence+1;
              foreach($rs_ls_ant_janji as $k => $v){
                      if($temp_urutan == $v){
                              $temp_urutan++;
                      }
              }
              $urutan = $temp_urutan;
      }else{
              $urutan = $no_urut_sequence + 1;
      }
      */
      //disamakan dgn "Pengambilan antrian" pada function "sub_getAntrean" di webservice_jknv2.inc.php
      //$que = $this->_quereg($base, $dsid, date("d",strtotime($tanggalperiksa)), date("m",strtotime($tanggalperiksa)), date("Y",strtotime($tanggalperiksa)), 't', 0);
      //$urutan = $que['quereg']; 
      //E: Pengambilan antrian

			  $no_urut_sequence = $base->dbGetOne("SELECT MAX(urutan) FROM regpatient_sequence
                        WHERE dsid = $dsid AND date(reg_date) =date('{$tanggalperiksa}')
                        AND urutan NOT IN
                        (
                            SELECT coalesce(urutan,0) as urutan FROM perjanjian_for_backup
                            WHERE dsid = $dsid AND date(tgl_janji) =date('{$tanggalperiksa}')
                            AND regpid IS NOT NULL
                            UNION ALL
                            SELECT coalesce(urutan,0) as urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date('{$tanggalperiksa}')
        )");

        $ls_ant_janji = $base->dbQuery("SELECT DISTINCT xx.urutan FROM (
                                            SELECT coalesce(urutan,0) as urutan FROM perjanjian_for_backup WHERE dsid = $dsid
                                            AND regpid IS NOT NULL AND date(tgl_janji) =date('{$tanggalperiksa}')
                                            UNION ALL
                                            SELECT coalesce(urutan,0) as urutan FROM perjanjian WHERE dsid = $dsid AND date(tgl_janji) =date('{$tanggalperiksa}')
                                    ) xx ORDER BY xx.urutan");

        $tgl_perjanjian = date('d-m-Y',strtotime($tanggalperiksa));

        $arr_tgl_perjanjian = explode('-', $tgl_perjanjian);

        $year=$arr_tgl_perjanjian[2];
        $month=$arr_tgl_perjanjian[1];
        $day=$arr_tgl_perjanjian[0];

        $tstamp = mktime(date('G'),0,0,$month,$day,$year);
        $dates = getdate($tstamp);
        $numday = $dates['wday'];

				        // s: pola antrian
        // aturan pola antrian yang didahulukan, apakah yg WALKIN atau APPOINTMENT
        $the_first_queue_pattern = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='queuing_first'");

        if($the_first_queue_pattern=='WI') { // WALKIN yang didahulukan
          // aturan antrian untuk dokter bersangkutan,
          // setting nya ada di setup dokter
          $sql_queue_role = "SELECT (string_to_array(a.queuing_rules,':'))[1]::INTEGER as walkin,
                                    (string_to_array(a.queuing_rules,':'))[2]::INTEGER as appointment
                              FROM person a, doctor_schedule b WHERE a.pid=b.pid AND b.dsid = {$dsid}";
          $rs_queue_role = $base->dbquery($sql_queue_role);

          $sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];

          if($sum_queuing_rules == 0) {
            // JIKA DOKTER BELUM DI SETTING AMBIL DEFAULT KE table configs_rs
            $sql_queue_role = "SELECT (string_to_array(a.data,':'))[1]::INTEGER as walkin,
                                    (string_to_array(a.data,':'))[2]::INTEGER as appointment
                              FROM configs_rs a WHERE a.confname = 'queuing_rules'";
            $rs_queue_role = $base->dbquery($sql_queue_role);
            $sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];
            if($sum_queuing_rules == 0) {
              // belum tau tindakan apa, untuk sementara sy kosongin dulu
            }
          }

          // mencari id mod appoinment berdasarkan rumus mod
          $mymodappointment = $rs_queue_role->fields['walkin'];
          for($idarray=1;$idarray<=$mymodappointment;$idarray++) {
            $myidappointment[] = $idarray;
          }
        } else { // APPOINTMENT yang didahulukan
          // aturan antrian untuk dokter bersangkutan,
          // setting nya ada di setup dokter
          $sql_queue_role = "SELECT (string_to_array(a.queuing_rules,':'))[1]::INTEGER as appointment,
                                    (string_to_array(a.queuing_rules,':'))[2]::INTEGER as walkin
                              FROM person a, doctor_schedule b WHERE a.pid=b.pid AND b.dsid = {$dsid}";
          $rs_queue_role = $base->dbquery($sql_queue_role);

          $sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];

          if($sum_queuing_rules == 0) {
            // JIKA DOKTER BELUM DI SETTING AMBIL DEFAULT KE table configs_rs
            $sql_queue_role = "SELECT (string_to_array(a.data,':'))[1]::INTEGER as appointment,
                                    (string_to_array(a.data,':'))[2]::INTEGER as walkin
                              FROM configs_rs a WHERE a.confname = 'queuing_rules'";
            $rs_queue_role = $base->dbquery($sql_queue_role);
            $sum_queuing_rules = $rs_queue_role->fields['walkin'] + $rs_queue_role->fields['appointment'];
            if($sum_queuing_rules == 0) {
              // belum tau tindakan apa, untuk sementara sy kosongin dulu
            }
          }

          // mencari id mod wi berdasarkan rumus mod
          $myidwi[] = 0;
          $mymodwi = $rs_queue_role->fields['appointment'] + 1;
          for($idarray=$mymodwi;$idarray<$sum_queuing_rules;$idarray++) {
            $myidwi[] = $idarray;
          }
        }


        $sql_jadwal = "SELECT   a.name_real,b.*
        FROM    person a, doctor_schedule b
        WHERE   a.pid=b.pid
                        AND b.weekday=".$numday."
                        AND b.dsid=".$dsid;

			
        $rs_jadwal  = $base->dbQuery($sql_jadwal);
        if($rs_jadwal->EOF)
        {
                $pasien['status'] = 0;
               // myprint_r($pasien);
        }
        else
        {
                $per_duration = $rs_jadwal->fields['spare_time'];
                $shour = $rs_jadwal->fields['start_hour'];
                $ehour = $rs_jadwal->fields['end_hour'];
                $sminu = $rs_jadwal->fields['start_minute'];
                $eminu = $rs_jadwal->fields['end_minute'];
                $start_time = mktime($shour,$sminu,0,$month,$day,$year);
                $finish_time = mktime($ehour,$eminu,0,$month,$day,$year);
                //$end_day = mktime(23,50,0,$month,$day,$year);
                $end_day = mktime($rs->fields['end_hour']+1,$rs->fields['end_minute'],0,$month,$day,$year);
                if($per_duration == '' || $per_duration < 1) $per_duration = 10;

                $minute = $sminu;
                $add_minute = 0;
                $next_time = 0;
                $no = 0;

                /*while($next_time < $finish_time)
                {
                        $pasien = array();
                        $add_minute += $per_duration;
                        $next_time = mktime($shour,$minute+$add_minute,0,$month,$day,$year);
                        $until_time = mktime($shour,$minute+$add_minute+$per_duration,0-1,$month,$day,$year);
                        $timeToAssign = getdate($next_time);
                        $jamToPrint = date('H:i',$next_time);

//                                      $add_minute += $per_duration;

                        $data_slot[] = $no."_".$jamToPrint;

                        $no++;
                }*/
        }

			    $temp_urutan = $no_urut_sequence+1;
          if(!$ls_ant_janji->EOF){
						$noss = 1;
            while(!$ls_ant_janji->EOF){
										$modwi = ($noss % $sum_queuing_rules);
//                    echo $noss." || ".$ls_ant_janji->fields['urutan']."<br>";
                    if (in_array($modwi, $myidwi) && $noss != $ls_ant_janji->fields['urutan'])
                    {
                      $rs_ls_ant_janji[] = $noss;
                      $noss++;
                    }
                    $noss++;
                    $rs_ls_ant_janji[] = $ls_ant_janji->fields['urutan'];
                    $ls_ant_janji->moveNext();
            }

						$modwi = ($temp_urutan % $sum_queuing_rules);
            if (in_array($modwi, $myidwi)){
              $temp_urutan++;
            }

            foreach($rs_ls_ant_janji as $k => $v){
                    if($temp_urutan == $v){
                            $temp_urutan++;
                    }
            }

						$modwi = ($temp_urutan % $sum_queuing_rules);
            if (in_array($modwi, $myidwi)){
              $temp_urutan++;
            }

            $urutan = $temp_urutan;
        }else{
            $urutan = $temp_urutan;
        }
//E: Cek antrian perjanjian dan registrasi dari perjanjian

	

      $waktu_kali = ($menit_dilayani_per_pasien * ($urutan-1));
      $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai_pelayanan_poli}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

      $depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
      $huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
      $tahun = date('y',strtotime($tanggalperiksa));
      $bulan = date('m',strtotime($tanggalperiksa));
      $tgl   = date('d',strtotime($tanggalperiksa));
      $jam   = date('H');
      $kode_booking = $tahun.$depan.$bulan.$huruf.$tgl.$jam;

      LoadClass('modules.webservice_jknv2');
      $jkn = new webservice_jknv2($base);

      $ifirm_bpjs = $jkn->ifirm_bpjs_hardcode; // Hardcode ke BPJS Kesehatan1
      $petugas_id = $this->S['userdata']->pid; // Hardcode pid
      //B: Mulai insert data
      $base->db->beginTrans();

			$urutan_seq = $base->dbGetOne("SELECT urutan FROM regpatient_sequence WHERE dsid = $dsid AND DATE(reg_date) = DATE('{$tanggalperiksa}') AND urutan = $urutan");
      if ($urutan_seq) {
				$ret = false;
        $base->db->rolBackTrans();
        echo "<script language='javascript'>alert('Nomor Antrian '.$urutan.' sudah ada pada jadwal dokter di hari ini, silahkan coba lagi');</script>";
			}

      $data_janji['pid']              = $rs_pasien->fields['pid'];
      $data_janji['nama']             = $rs_pasien->fields['name_real'];
      $data_janji['alamat']           = $rs_pasien->fields['addr_str1'];
      $data_janji['tgl_janji']        = $est_dilayani;
      $data_janji['did']              = $rs_dsid->fields['did'];
      $data_janji['doctor_id']        = $rs_dsid->fields['pid'];
      $data_janji['telp']             = $rs_pasien->fields['mobile_nr1'];
      $data_janji['create_id']        = $petugas_id;
      $data_janji['dsid']             = $dsid;
      $data_janji['sex']              = $rs_pasien->fields['sex'];
      $data_janji['urutan']           = $urutan;
      $data_janji['date_birth']       = $rs_pasien->fields['date_birth'];
      $data_janji['birth_place']      = $rs_pasien->fields['birth_place'];
      $data_janji['no_urut']          = $urutan;
      $data_janji['notes']            = 'Pasien Rencana Kontrol (Mobile JKN)';
      $data_janji['tipe_janji']       = 0;
      $data_janji['doc_change']       = 0;
      $data_janji['ifirm_id']         = $ifirm_bpjs;

      $data_janji['no_referensi_jkn'] = $response['noSuratKontrol'];
      $data_janji['no_kartu_jkn']     = $noka;
      $data_janji['kode_booking_jkn'] = $kode_booking;
      $data_janji['asal_booking']     = 'rencana_kontrol_jkn';

      $sql = "SELECT * FROM perjanjian WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$data_janji);

      if($sql!='')
      {
        $ok  = $base->dbquery($sql);
      }

      if($ok){ // jika berhasil simpan janji nya, sikat di table rencana kontrol nya buat penanda
        $ok = $base->dbQuery("UPDATE vclaim_rencana_kontrol_inap SET kode_booking_jkn = '".$kode_booking."',kode_aspel='".$kode_aspel."' WHERE no_surat = '".$response['noSuratKontrol']."'"); # mobilejkn_aspel
      }

      if($base->db->debug)
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }

      if($ok) {
        $ret = true;
        $base->db->commitTrans();
        echo "<script language='javascript'>alert('Perjanjian pasien berhasil dibuat');</script>";
      } else {
        $ret = false;
        $base->db->rolBackTrans();
        echo "<script language='javascript'>alert('Perjanjian pasien gagal dibuat');</script>";
      }

      if($ret){

        $rs_kuota = $jkn->_get_kuota_jkn($base, $dsid, $tanggalperiksa);

        $sisakuotajkn = $rs_kuota->fields['kuota_jkn'] - ($rs_kuota->fields['jml_jkn_regis'] + $rs_kuota->fields['jml_jkn_janji']);
        $kuotajkn = $rs_kuota->fields['kuota_jkn'];
        $sisakuotanonjkn = $rs_kuota->fields['kuota_non_jkn'] - ($rs_kuota->fields['jml_nonjkn_regis'] + $rs_kuota->fields['jml_nonjkn_janji']);
        $kuotanonjkn = $rs_kuota->fields['kuota_non_jkn'];

        $jam_mulai = str_pad($rs_dsid->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['start_minute'],2,"0",STR_PAD_LEFT);
        $jam_selesai = str_pad($rs_dsid->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['end_minute'],2,"0",STR_PAD_LEFT);
        $jeniskunjungan = 3; // Hardcode (Kontrol)
        //B: Data kirim ke BPJS API "Tambah Antrean"
        $kodedokter = $this->get_var('kode_dokter');
        $kodepoli = $this->get_var('poli');
        $tgl_kontrol = $this->get_var('tgl_kontrol',date('d-m-Y'));
        $data_ant['kodebooking'] = $kode_booking;
        $data_ant['jenispasien'] = "JKN";
        $data_ant['nomorkartu'] = $noka;
        $data_ant['nik'] = $nik_pasien;
        $data_ant['nohp'] = $rs_pasien->fields['mobile_nr1'];
        $data_ant['kodepoli'] = $kodepoli;
        $data_ant['namapoli'] = $rs_dsid->fields['name_formal'];
        $data_ant['pasienbaru'] = 0;
        $data_ant['norm'] = $rs_pasien->fields['pid'];
        $data_ant['tanggalperiksa'] = date("Y-m-d",strtotime($tanggalperiksa));
        $data_ant['kodedokter'] = $kodedokter;
        $data_ant['namadokter'] = $rs_dsid->fields['nama_dokter'];
        $data_ant['jampraktek'] = $jam_mulai."-".$jam_selesai;
        $data_ant['jeniskunjungan'] = $jeniskunjungan;
        $data_ant['nomorreferensi'] = $response['noSuratKontrol'];
        $data_ant['nomorantrean'] = $urutan;
        $data_ant['angkaantrean'] = $urutan;
        $data_ant['estimasidilayani'] = strtotime($est_dilayani)*1000;
        $data_ant['sisakuotajkn'] = @intval($sisakuotajkn);
        $data_ant['kuotajkn'] = @intval($kuotajkn);
        $data_ant['sisakuotanonjkn'] = @intval($sisakuotanonjkn);
        $data_ant['kuotanonjkn'] = @intval($kuotanonjkn);
        $data_ant['keterangan'] = "Peserta harap 30 menit lebih awal guna pencatatan administrasi.";

        $kode_update = -1; // Tambah Antrean
        $save_data = $jkn->sub_save_log_jkn_new($base, $kode_booking, $kode_update, $data_ant, $petugas_id, '', $data_ant['norm']); // save data lokal
        if($save_data){
          $send_data = $jkn->sub_send_log_jkn($base, $kode_booking, $kode_update); // kirim data JKN
          if($send_data['status_code'] == '200'){
            $ret = true;
	    //hide atas permintaan user
	    //echo "<script language='javascript'>alert('Tambah Antrean Mobile JKN berhasil terkirim');</script>";
          }else{
            $ret = false;
            echo "<script language='javascript'>alert('Tambah Antrean Mobile JKN gagal terkirim ([".$send_data['status_code']."] - ".$send_data['msg'].")');</script>";
          }
        }else{
          $ret = false;
          echo "<script language='javascript'>alert('Tambah Antrean Mobile JKN gagal terkirim');</script>";
        }
        //E: Data kirim ke BPJS API "Tambah Antrean"
      }

      return $ret;
   }
   //E: mobilejkn_rk

	function sub_select_sep_history($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('select_sep_history.html');

		$tpl->assign(array(
			'TITLE' => 'Pilih SEP Peserta',
			'SID' => MYSID,
		));

		$pid = intval($this->get_var('pid', 0, 'int'));
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs cr WHERE confname = 'ifirm_bpjs_new'");

		$sql = "SELECT a.no_reg, a.no_sep, c.name_formal AS dept, b.name_real AS dpjp, TO_CHAR(a.reg_date, 'DD-MM-YYYY HH24:MI') AS reg_date
			FROM regpatient a
			INNER JOIN person b ON a.doctor_id = b.pid
			INNER JOIN department c ON a.current_dept_nr = c.did
			WHERE 1=1
				AND a.pid = $pid
				AND c.did NOT IN (18)
				AND a.ifirm_id IN ($ifirm_bpjs)
			ORDER BY a.reg_date DESC";
		$rs = $base->dbQuery($sql);

		$tpl->defineDynamicBlock(array('row'));
		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="5">Data tidak ditemukan</td></tr>');
		}

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->assignDynamic('row', array(
				'no' => $no++,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

} //end of class
