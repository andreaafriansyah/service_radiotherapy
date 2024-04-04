<?php
/**
 * @author teguh
 * @modul Pembuatan Rencana Balik Vclaim 2.0
 * @copyright 2021
 */
 
loadClass('dateparse');
class vclaim_prb extends vclaim
{
  //parameter 'base' is a caller class that extends base class
	function vclaim_prb(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("vclaim_prb: base class not loaded");

    //run parent's constructor
    $this->modules();
    
    $this->sub_set_config($base);

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("vclaim_prb: no submenu '$submenu' function");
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
    else return $this->sub_main($base);
  }/*}}}*/
  
  function _ws_prb_ins($base,$return_request) /*{{{*/
  {
    $sep        = $this->get_var('sep','','txt');
    $noka       = $this->get_var('noka','','txt');
    $alamat     = $this->get_var('alamat','','txt');
    $email      = $this->get_var('email','','txt');
    $kdPRB      = $this->get_var('kdProgramPRB','','txt');
    $nmPRB      = $this->get_var('nmProgramPRB','','txt');
    $kdDpjp     = $this->get_var('kdDpjp','','txt');
    $nmDpjp     = $this->get_var('nmDpjp','','txt');
    $keterangan = $this->get_var('keterangan','','txt');
    $saran      = $this->get_var('saran','','txt');
    $kodeObat   = $this->get_var('kode');
    $signa1     = $this->get_var('signa1');
    $signa2     = $this->get_var('signa2');
    $jumlah     = $this->get_var('jumlah');
    $user_id    = $this->S['userdata']->pid;
    $user       = trim($this->S['userdata']->real_name);
    
    if(is_array($kodeObat)) {
      foreach($kodeObat as $k => $kdObat) {
        $arr_obat[] = array(
          'kdObat'  => $kdObat,
          'signa1'  => $signa1[$k],
          'signa2'  => $signa2[$k],
          'jmlObat' => $jumlah[$k],
        );
      }
    }
    
    $data = array(
      "request" => array(
        "t_prb" => array(
          "noSep"       => $sep,
          "noKartu"     => $noka,
          "alamat"      => $alamat,
          "email"       => $email,
          "programPRB"  => $kdPRB,
          "kodeDPJP"    => $kdDpjp,
          "keterangan"  => $keterangan,
          "saran"       => $saran,
          "user"        => $user_id,
          "obat"        => $arr_obat,
        ),
      ),
    );
    
    $data_req = json_encode($data);
    $data_req = str_replace('\n','',$data_req);
    $data_req = str_replace('\"','',$data_req);
    
    $uid      = $this->uid;
    $url      = $this->url;
    $secret   = $this->secret;
    $timestmp = time();
    $completeurl = $url."PRB/insert";
    
    $response['res'] = $this->_send_request_post($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data_req);
    
    if($return_request) {
      $response['req'] = $data;
    }
    
    // $this->myprint_r($data_req);
    // $this->myprint_r($response['res']);
    // die();
    
    return $response;
  } /*}}}*/
  
  function _ws_prb_upd($base,$return_request) /*{{{*/
  {
    $noSrb      = $this->get_var('noSrb','','txt');
    $sep        = $this->get_var('sep','','txt');
    $alamat     = $this->get_var('alamat','','txt');
    $email      = $this->get_var('email','','txt');
    $kdDpjp     = $this->get_var('kdDpjp','','txt');
    $nmDpjp     = $this->get_var('nmDpjp','','txt');
    $keterangan = $this->get_var('keterangan','','txt');
    $saran      = $this->get_var('saran','','txt');
    $kodeObat   = $this->get_var('kode');
    $signa1     = $this->get_var('signa1');
    $signa2     = $this->get_var('signa2');
    $jumlah     = $this->get_var('jumlah');
    $user_id    = $this->S['userdata']->pid;
    
    if(is_array($kodeObat)) {
      foreach($kodeObat as $k => $kdObat) {
        $arr_obat[] = array(
          'kdObat'  => trim($kdObat),
          'signa1'  => trim($signa1[$k]),
          'signa2'  => trim($signa2[$k]),
          'jmlObat' => trim($jumlah[$k]),
        );
      }
    }
    
    $data_req = array(
      "request" => array(
        "t_prb" => array(
          "noSrb"       => $noSrb,
          "noSep"       => $sep,
          "alamat"      => $alamat,
          "email"       => $email,
          "kodeDPJP"    => $kdDpjp,
          "keterangan"  => $keterangan,
          "saran"       => $saran,
          "user"        => $user_id,
          "obat"        => $arr_obat,
        ),
      ),
    );
    
    $data = json_encode($data_req);
    $data = str_replace('\n','',$data);
    $data = str_replace('\"','',$data);
    
    $uid      = $this->uid;
    $url      = $this->url;
    $secret   = $this->secret;
    $timestmp = time();
    $completeurl = $url."PRB/Update";
    
    $response = $this->_send_request_put($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data);
    
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    $response['res'] = $response;
    
    if($return_request) {
      $response['req'] = $data_req;
    }
    
    return $response;
  } /*}}}*/
  
  function _ws_prb_del($base,$return_request) /*{{{*/
  {
    $noSrb    = $this->get_var('noSrb','','txt');
    $sep      = $this->get_var('sep','','txt');
    $user_id  = $this->S['userdata']->pid;
    
    $data_req = array(
      "request" => array(
        "t_prb" => array(
          "noSrb" => $noSrb,
          "noSep" => $sep,
          "user"  => $user_id,
        ),
      ),
    );
    
    $data = json_encode($data_req);
    $data = str_replace('\n','',$data);
    $data = str_replace('\"','',$data);
    
    $uid      = $this->uid;
    $url      = $this->url;
    $secret   = $this->secret;
    $timestmp = time();
    $completeurl = $url."PRB/Delete";
    
    $response = $this->_send_request_delete($completeurl, $this->HashBPJS($base, $uid, $secret), $uid, $timestmp, $data);
    
    if ($response['metaData']['code'] == '200')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $this->secret, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    $response['res'] = $response;
    
    if($return_request) {
      $response['req'] = $data_req;
    }
    
    return $response;
  } /*}}}*/
  
  function _ws_cari_data_srb($base)
  {
    $no_srb = $this->get_var('no_srb','','txt');
    $no_sep = $this->get_var('no_sep','','txt');
    
    $timestamp  = time();
    $uid        = $this->uid;
    $url        = $this->url;
    $secret     = $this->secret;
    
    $completeurl = $url."prb/$no_srb/nosep/$no_sep";
    
    $response = $this->_send_request_get($completeurl, $this->HashBPJS($base, $uid,$secret), $uid, $timestamp);
    
    return $response;
  }
  
  function _ws_list_data_srb($base)
  {
    $dp = new dateparse;
    $tgl1   = $this->get_var('tgl1',date('d-m-Y'),'txt');
    $tgl2   = $this->get_var('tgl2',date('d-m-Y'),'txt');
    $tgl1X  = $dp->iddate2isodate($tgl1);
    $tgl2X  = $dp->iddate2isodate($tgl2);
    
    $timestamp  = time();
    $uid        = $this->uid;
    $url        = $this->url;
    $secret     = $this->secret;
    
    $completeurl = $url."prb/tglMulai/$tgl1X/tglAkhir/$tgl2X";
    
    $response = $this->_send_request_get($completeurl, $this->HashBPJS($base, $uid,$secret), $uid, $timestamp);
    
    return $response;
  }
  
  function sub_list_prb($base) /*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl("bpjs/prb_list.html");
    $tpl->defineDynamicBlock("row");
    
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $btn_submit = $this->get_var('btn_submit');
    $tgl1X = $dp->iddate2isodate($tgl1);
    $tgl2X = $dp->iddate2isodate($tgl2);
    
    if($btn_submit == '') {
      $tpl->assign('row',"<tr><td colspan='13' align='center' style='color:red;'>Silakan <i>klik</> Tombol <b>\"Tampil\"</b> untuk menampilkan data.</td></tr>");
    } else {    
      $response = $this->_ws_list_data_srb($base);
      
      $mdPrb = $response['metaData'];
      $rsPrb = $response['response'];
      // $this->myprint_r($response);
      
      if($mdPrb['code'] != '200') {
        $tpl->assign('row',"<tr><td colspan='13' align='center' style='color:red;'>Response WS Vclaim BPJS : [{$mdPrb['code']}] {$mdPrb['message']}</td></tr>");
      } else {
        if(is_array($rsPrb['prb']['list'])) {
          $no = 1;
          foreach($rsPrb['prb']['list'] as $k => $data) {
            $no_srb = $data['noSRB'];
            $no_sep = $data['noSEP'];
        
            $fungsi = "<img src='bpjs/print.png' width='16px' style='cursor:pointer;' alt='print' title='print' onClick='print_srb(\"$no_srb\",\"$no_sep\");'>";
            $fungsi .= "<img src='bpjs/edit.png' width='16px' style='cursor:pointer;' alt='edit' title='edit' onClick='edit_srb(\"$no_srb\",\"$no_sep\");'>";
            $fungsi .= "<img src='bpjs/delete.png' width='16px' style='cursor:pointer;' alt='hapus' title='hapus' onClick='hapus_srb(\"$no_srb\",\"$no_sep\");'>";
        
            $tpl->assignDynamic('row',array(
              'VNO'           => $no++,
              'VFUNGSI'       => $fungsi,
              'VNO_SRB'       => $no_srb,
              'VTGL_SRB'      => $data['tglSRB'],
              'VNO_SEP'       => $data['noSEP'],
              'VNAMA_PESERTA' => $data['peserta']['nama'],
              'VNOKA'         => $data['peserta']['noKartu'],
              'VALAMAT'       => $data['peserta']['alamat'],
              'VEMAIL'        => $data['peserta']['email'],
              'VPROGRAM_PRB'  => $data['programPRB']['nama'],
              'VDPJP'         => $data['DPJP']['nama'],
              'VKETERANGAN'   => $data['keterangan'],
              'VSARAN'        => $data['saran'],
            ));
            $tpl->parseConcatDynamic('row');
          }
        }
      }
    }
    
    $tpl->assign(array(
      'TITLE' => $base->getLang("List Surat Rujuk Balik [Data From WS Vclaim 2.0]"),
      'SID'   => MYSID,
      'VTGL1' => $tgl1,
      'VTGL2' => $tgl2, 
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_get_data_sep($base) /*{{{*/
  {
    $arr_data_sep = $this->_get_data_from_sep($base);
    
    $codestatus = $arr_data_sep['metaData']['code'];
    $message    = $arr_data_sep['metaData']['message'];
    $response   = $arr_data_sep['response'];
    
    if($codestatus != '200') {
      $data['code'] = $codestatus;
      $data['message'] = $message;
    } else {
      $data = array_merge(array('code' => $codestatus),$response);
    }
    
    $data_encode = json_encode($data);
    die($data_encode);
  } /*}}}*/
  
  function sub_add_prb($base) /*{{{*/
  {
    $tpl = $base->_get_tpl("bpjs/prb_add.html");
    
    $tpl->defineDynamicBlock('row_obat');
    
    $no_srb = $this->get_var('no_srb','','txt');
    $no_sep = $this->get_var('no_sep','','txt');
    $act = $this->get_var('act','1','txt');
    
    if($act == '2' && $no_srb != '' && $no_sep != '') {
      $response = $this->_ws_cari_data_srb($base);
      $data_srb = $response['response']['prb'];
      
      // $this->myprint_r($data_srb);
      
      $nama_peserta = trim($data_srb['peserta']['nama']);
      $noka = trim($data_srb['peserta']['noKartu']);
      $email = trim($data_srb['peserta']['email']);
      $alamat = trim($data_srb['peserta']['alamat']);
      $kdProgramPRB = trim($data_srb['programPRB']['kode']);
      $nmProgramPRB = trim($data_srb['programPRB']['nama']);
      $kd_dpjp = trim($data_srb['DPJP']['kode']);
      $nm_dpjp = trim($data_srb['DPJP']['nama']);
      $keterangan = trim($data_srb['keterangan']);
      $saran      = trim($data_srb['saran']);
      $arr_obat   = $data_srb['obat']['obat'];
      
      if(is_array($arr_obat)) {
        foreach($arr_obat as $k => $data_obat) {
          $tpl->assignDynamic('row_obat',array(
            'kd_obat' => trim($data_obat['kdObat']),
            'nm_obat' => trim($data_obat['nmObat']),
            'signa1'  => trim($data_obat['signa1']),
            'signa2'  => trim($data_obat['signa2']),
            'jumlah'  => trim($data_obat['jmlObat']),
          ));
          $tpl->parseConcatDynamic('row_obat');
        }
      } else {
        $tpl->assign('row_obat','');
      }
    } else {
      $tpl->assign('row_obat','');
    }
    
    //B: Cari Program PRB
    $program_prb = array();
    if(!isset($this->S['bpjs_program_prb']['sql']) || ($this->S['bpjs_program_prb']['jumlah']) <=1 ) {
      $program_prb = $this->_cari_program_prb($base);
      
      //create SQL dokternya
      $sql_program_prb = "SELECT ''::TEXT AS prog_name, '0'::TEXT  AS prog_id";
      $jml_dpjp = 1;
      if(count($program_prb) > 0) {
        foreach ($program_prb as $key => $value) {
          $sql_program_prb .= " UNION SELECT '{$value['nama']}' AS prog_name , '{$value['kode']}'::TEXT AS prog_id";
          $jml_dpjp++;
        }
      }
      
      $this->S['bpjs_program_prb']['sql'] = $sql_program_prb;
      $this->S['bpjs_program_prb']['jumlah'] = $jml_dpjp;
    } else {
      $sql_program_prb = $this->S['bpjs_program_prb']['sql'];
    }
    
    $sql_prog_prb = "select * from (
                      $sql_program_prb
                    ) x 
                    where 1=1
                    order by x.prog_name";
    // $this->myprint_r($sql);
    $rs_prog_prb = $base->dbQuery($sql_prog_prb);
    
    //B : readonly select box program prb
    if($act == '1') {
      $ro_program_prb = "";
      $ro_sep = "";
      $css_sep = "";
    } else {
      $ro_program_prb = "disabled:'readonly',";
      $ro_sep = "readonly='readonly'";
      $css_sep = "background : #eee;";
    }
    //E : readonly select box program prb
    
    $cb_program_prb = $rs_prog_prb->getMenu2("kdProgramPRB", $kdProgramPRB, true, false, 0, "class='textbox' id='kdProgramPRB' style='width:280px;'");
    //E: Cari Program PRB
    
    $tpl->assign(array(
      'SID'             => MYSID,
      'ACT'             => $act,
      'TITLE'           => $base->getLang("Pembuatan Surat Rujuk Balik"),
      'DISP_CARI_SEP'   => ($act == '1') ? "" : "display:none;",
      'VSEP'            => $no_sep,
      'RO_SEP'          => $ro_sep,
      'CSS_SEP'         => $css_sep,
      'VNO_SRB'         => $no_srb,
      'VNAMA_PESERTA'   => $nama_peserta.(($noka != '') ? "[$noka]" :"" ),
      'VNAMA'           => $nama_peserta,
      'VNOKA'           => $noka,
      'VEMAIL'          => $email,
      'CB_PROGRAM_PRB'  => $cb_program_prb,
      'RO_PROGRAM_PRB'  => $ro_program_prb,
      'NM_PRB'          => $nmProgramPRB,
      'VDPJP'           => ($nm_dpjp != '') ? " : <font color='red'>$nm_dpjp</font>" : "",
      'KD_DPJP'         => $kd_dpjp,
      'NM_DPJP'         => $nm_dpjp,
      'VALAMAT'         => $alamat,
      'VKETERANGAN'     => $keterangan,
      'VSARAN'          => $saran,
    ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_prb_act($base) /*{{{*/
  {
    $act = strtolower(trim($this->get_var('act')));
    
    if($act == "1") {
      $note = "Tambah";
      $return_request = true;
      $responseAll = $this->_ws_prb_ins($base,$return_request);
      $response = $responseAll['res'];
      $addUrl = "";
    } else if($act == "2") {
      $note = "Edit";
      $return_request = true;
      $responseAll = $this->_ws_prb_upd($base,$return_request);
      $response = $responseAll['res'];
      $addUrl = "&act=2&no_srb={$this->get_var('noSrb','','txt')}&no_sep={$this->get_var('sep','','txt')}";
    } else if($act == "3") {
      $note = "Hapus";
      $return_request = true;
      $responseAll = $this->_ws_prb_del($base,$return_request);
      $response = $responseAll['res'];
    } else {
      die("<script language='javascript'>alert('Method act=$act tidak tersedia!');history.back(-1);</script>");
    }
    
    $md_res = $response['metaData'];
    $rs_res = $response['response'];
    
    if($md_res['code'] != '200') {
      $msg = "$note Gagal..!!\\nResponse WS Vclaim BPJS :\\n[".$md_res['code']."] ".$md_res['message'];
      
      if($act == "3") {
        $result['code'] = $md_res['code'];
        $result['message'] = $msg;
        $result = json_encode($result);
        die($result);
      } else {
        $reload = "window.location.replace('?mod=vclaim_prb_nh&cmd=add_prb&".MYSID."$addUrl')";
      }
    } else {
      if($act == "1") {
        $noSurat = $rs_res['noSRB'];
      } else {
        $noSurat = $rs_res;
      }
      
      $msg = "$note Sukses..!!\\nNo. SRB : $noSurat";
      if($act == "3") {
        $result['code'] = $md_res['code'];
        $result['message'] = $msg;
        $result = json_encode($result);
        die($result);
      } else {
        $reload = "window.opener.location.reload()";
      }
      
      $act_db = $this->_ins_upd_del_db($base,$act,$response);
    }
    die("<script type='text/javascript'> alert('$msg');$reload;</script>");
  } /*}}}*/
  
  function _ins_upd_del_db($base,$act,$response) /*{{{*/
  {
    // $base->db->debug = true;
    $base->db->beginTrans();
    $user_id = $this->S['userdata']->pid;
    
    $nosrb  = $this->get_var('noSrb','','txt');
    $nosep  = $this->get_var('sep','','txt');
    
    $vpid = $base->dbGetOne("SELECT vpid FROM vclaim_prb WHERE nosrb='$nosrb' AND nosep='$nosep' LIMIT 1");
    
    if($act == '3' && $vpid != '') {
      $ok1  = $base->dbQuery("INSERT INTO vclaim_prb_backup
                              SELECT * FROM vclaim_prb WHERE vpid=$vpid");
      
      $ok2  = $base->dbQuery("UPDATE vclaim_prb_backup 
                              SET delete_id=$user_id, delete_time='now()'
                              WHERE vpid=$vpid");
      
      $sql = "DELETE FROM vclaim_prb WHERE vpid=$vpid";
    } else {
      $kodeObat   = $this->get_var('kode');
      $namaObat   = $this->get_var('nama');
      $signa1     = $this->get_var('signa1');
      $signa2     = $this->get_var('signa2');
      $jumlah     = $this->get_var('jumlah');
    
      if(is_array($kodeObat)) {
        foreach($kodeObat as $k => $kdObat) {
          $arr_obat[] = array(
            'kdObat'  => $kdObat,
            'nama'    => $namaObat[$k],
            'signa1'  => $signa1[$k],
            'signa2'  => $signa2[$k],
            'jmlObat' => $jumlah[$k],
          );
        }
      }
      
      $rec = array();
      $rec['alamat']      = $this->get_var('alamat','','txt');
      $rec['email']       = $this->get_var('email','','txt');
      $rec['kd_dpjp']     = $this->get_var('kdDpjp','','txt');
      $rec['nm_dpjp']     = $this->get_var('nmDpjp','','txt');
      $rec['keterangan']  = $this->get_var('keterangan','','txt');
      $rec['saran']       = $this->get_var('saran','','txt');
      $rec['obat']        = json_encode($arr_obat);
      $rec['modify_id']   = $user_id;
      $rec['modify_time'] = 'now()';
      
      if ($act == '2' && $vpid != '') {
        $sql = "SELECT * FROM vclaim_prb WHERE vpid=$vpid";
        $rs = $base->dbQuery($sql);
        $sql = $base->db->getUpdateSQL($rs,$rec);
      } else if($act == '1') {
        $rec['nosep']             = $nosep;
        $rec['noka']              = $this->get_var('noka','','txt');
        $rec['kd_program']        = $this->get_var('kdProgramPRB','','txt');
        $rec['nm_program']        = $this->get_var('nmProgramPRB','','txt');
        $rec['data_request_ins']  = json_encode($data_req);
        $rec['nosrb']             = $data_res['response']['noSRB'];
        $rec['tgl_srb']           = $data_res['response']['tglSRB'];
        $rec['data_respon_ins']   = json_encode($data_res);
        $rec['create_id']         = $user_id;
        $rec['create_time']       = 'now()';
      
        $sql = "SELECT * FROM vclaim_prb WHERE 1=2";
        $rs = $base->dbQuery($sql);
        $sql = $base->db->getInsertSQL($rs,$rec);
      } else {
        return false;
      }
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
  
  function sub_print_prb($base) /*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl("bpjs/prb_print.html");
    
    $no_srb = $this->get_var('no_srb','','txt');
    $no_sep = $this->get_var('no_sep','','txt');
    
    if($no_srb != '' && $no_sep != '') {
      $response = $this->_ws_cari_data_srb($base);
      
      // echo("<br><br><br><br>");
      // $this->myprint_r($response);
      
      $data_srb = $response['response']['prb'];
     
      $no_surat   = $data_srb['noSRB'];
      $tgl_srb    = $dp->isodate2stringina($data_srb['tglSRB']);
      $noka       = $data_srb['peserta']['noKartu'];
      $nama       = $data_srb['peserta']['nama'];
      $kelamin    = $data_srb['peserta']['kelamin'];
      $tglLahir   = $data_srb['peserta']['tglLahir'];
      $keterangan = $data_srb['keterangan'];
      $saran      = $data_srb['saran'];
      $arr_obat   = $data_srb['obat']['obat'];
      
      $tglLahir   = explode("-",$tglLahir);
      $tglLahir   = $tglLahir[2].'/'.$tglLahir[1].'/'.$tglLahir[0];
      
      // $this->myprint_r($arr_obat);
      if(is_array($arr_obat)) {
        $no_obat = 1;
        $obat = "<table width='100%' class='data_obat'>";
        $obat .= "<colgroup>
                    <col width='5%'>
                    <col width='10%'>
                    <col width='75%'>
                    <col width='10%'>
                  </colgroup>";
        $obat .= "<tr><td colspan='4'>R/.</td></tr>";
        foreach($arr_obat as $k => $data_obat) {
          $obat .= "<tr>
                      <td>{$no_obat}.</td>
                      <td align='center'>{$data_obat[signa1]}x{$data_obat[signa2]}</td>
                      <td>{$data_obat['nmObat']}</td>
                      <td align='right'>{$data_obat['jmlObat']}</td>
                    </tr>
                    ";
          $no_obat++;
        }
        $obat .= "</table>";
      }
    }
    
    $tpl->assign(array(
      'TITLE'         => $base->getLang("SURAT RUJUK BALIK (PRB)"),
      'VNAMA_RS'      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
      'VNO_SURAT'     => $no_surat,
      'VTGL_SRB'      => $tgl_srb,
      'VDPJP'         => $dpjp,
      'VNO_KARTU'     => $noka,
      'VNAMA_PESERTA' => $nama,
      'VJK'           => $kelamin,
      'VTGL_LAHIR'    => $tglLahir,
      'VDIAGNOSA'     => $diagnosa,
      'VKETERANGAN'   => $keterangan,
      'VSARAN'        => $saran,
      'VOBAT'         => $obat,
      'VTGL_TODAY'    => date('d-m-Y g:i a'),
      'VMENGETAHUI'   => str_repeat('&nbsp;',20),
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/
}
