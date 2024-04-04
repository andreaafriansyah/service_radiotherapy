<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

class verifikasi_pasien extends patient
{
    var $tpl = "";
    var $modname = "verifikasi_pasien_baru";

    function verifikasi_pasien(&$base,$submenu="")
    {
      if (!defined("BASE_LOADED")) die("verifikasi_pasien: base class not loaded");

      //run parent's constructor
      $this->modules();
      if (method_exists($this,"sub_$submenu"))
      {
          $func = "sub_$submenu";
          $this->$func($base);
      }

      return $this;
    }
  
  function sub_controller($base)
  {
    $submenu = $this->get_var('cmd');
    if(method_exists($this,"sub_$submenu") && $submenu!='controller')
    {
        $func = "sub_$submenu";
        $this->$func($base);
    }
  }

  function sub_list($base)
  {
    // $base->db->debug=true;
    $tpl = $base->_get_tpl('verifikasi_pasien_list.html');

    $tpl->defineDynamicBlock('row');

    $nik = $this->get_var('nik');
    $nama = $this->get_var('nama');
    $alamat = $this->get_var('alamat');
    $src = $this->get_var('src');
    $tgl = $this->get_var('tgl','');
    $tgl_pengajuan = $this->get_var('tgl_pengajuan','');
    $status = $this->get_var('status',1);

    $addsql = '';
    if ($src) {
      $addsql .= " AND (a.pid::text = '".$src."' OR a.nik = '".$src."' OR lower(a.nama) LIKE lower('%".$src."%'))";
    }

    if ($tgl) {
      $addsql .= " AND date(a.date_birth) = date('".$tgl."')";
    }

    if ($tgl_pengajuan) {
      $addsql .= " AND date(a.create_time) = date('".$tgl_pengajuan."')";
    }

    if ($status != '' && $status != '0') {
      $addsql .= " AND a.status = '".$status."'";
    }

    $data = $base->dbQuery("SELECT a.*,b.tgl_janji
                            FROM verifikasi_pasien a
                            INNER JOIN perjanjian b ON a.peid = b.peid
                            LEFT JOIN person c ON c.pid = a.pid
                            WHERE 1=1 $addsql
                            ORDER BY a.create_time DESC
                            ");

    if ( $data->EOF )
    {
      $tpl->assign('row', '<tr><td colspan="6" align="center">Data tidak ditemukan</td></tr>');
    }
    else
    {
      $no = 1;
      while ( !$data->EOF )
      {
        
        $data_json = json_decode($data->fields['data_lain'], true);
        $extktp = substr($data_json['otc_info']['idCardTempFile'],-3);
        $extfoto = substr($data_json['otc_info']['selfieTempFile'],-3);
        $ektp = md5(str_replace('otc/','',$data_json['otc_info']['idCardTempFile']));
        $foto = md5(str_replace('otc/','',$data_json['otc_info']['selfieTempFile']));

        $agama = '';
        $goldar = '';
        $pekerjaan = '';
        $keluarga = '';
        $hubungankel = '';
        $alamatkel = '';
        $telpkel = '';

        if ( isset($data_json['otc_info']) ) {
         $otc_info = $data_json['otc_info'];
         $agama = $otc_info['religion'];
         $goldar = $otc_info['blood_type'];
         $pekerjaan = $otc_info['occupation'];
         $keluarga = $otc_info['family_member'];
         $hubungankel = $otc_info['family_relationship'];
         $alamatkel = $otc_info['family_address'];
         $telpkel = $otc_info['family_phone'];
        }

          $tgl_lahir = $data->fields['date_birth'];
          $hariday  = $this->date_part_day($tgl_lahir);
          $bln = $this->date_part_month($tgl_lahir);
          $thn = $this->date_part_year($tgl_lahir);

          $mod="person_add&name_real=".rawurlencode(ucwords($data->fields['nama']))."&birth_place=".rawurlencode($data->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($data->fields['alamat'])."";
          $mod .="&ifirm_id=".$data->fields['ifirm_id']."&hcid=".$data->fields['hcid']."&hrid=".$data->fields['hrid']."&hbid=".$data->fields['hbid']."&nat_idnr=".$data->fields['nik']."";           
        $mod .= "&daftarlink=pj";

        if ($data->fields['status'] == '2') {
          $label_status = 'Dibatalkan';
          $cls_status = 'danger';
          $disable = 'disabled';
          $noact = 'cursor: no-drop; display:none;';
        }elseif ($data->fields['status'] == '3') {
          $label_status = 'Berhasil';
          $cls_status = 'success';
          $disable = 'disabled';
          $noact = 'cursor: no-drop; display:none;';
        }else{
          $label_status = 'Menunggu';
          $cls_status = 'warning';
          $disable = '';
          $noact = '';
        }

        $tpl->assignDynamic('row', array(
          'daftarmod'     => "?mod=$mod&".MYSID,
          'no' => $no++,
          'vpid' => $data->fields['vpid'],
          'peid' => $data->fields['peid'],
          'norm' => ($data->fields['status'] == '3' && $data->fields['pid']) ? '(No. RM : '.$this->get_medical_record_id($data->fields['pid']).')' : '',
          'nik' => $data->fields['nik'],
          'nama' => $data->fields['nama'],
          'alamat' => $data->fields['alamat'],
          'telp' => $data->fields['telp'],
          'status' => $label_status,
          'cls_status' => $cls_status,
          'disable' => $disable,
          'noact' => $noact,
          'tgl_lahir' => date('d F Y',strtotime($data->fields['date_birth'])),
          'tgl_janji' => date('d F Y',strtotime($data->fields['tgl_janji'])),
          'tgl_pengajuan' => date('d F Y',strtotime($data->fields['create_time'])),
          'agama' => $agama,
          'goldar' => $goldar,
          'pekerjaan' => $pekerjaan,
          'keluarga' => $keluarga,
          'hubungankel' => $hubungankel,
          'alamatkel' => $alamatkel,
          'telpkel' => $telpkel,
          'ektp' => $ektp ? '<a href="ektpmobile/'.$ektp.'_ektp.'.$extktp.'" height="100" onclick="openImg(this.href); return false;" style="cursor:pointer">eKTP</a>' : 'Tidak ada data eKTP',
          'foto' => $foto ? '<a href="ektpmobile/'.$foto.'_foto.'.$extfoto.'" height="100" onclick="openImg(this.href); return false;" style="cursor:pointer">Foto</a>' : 'Tidak ada data foto',
        ));

        $tpl->parseConcatDynamic('row');

        $data->moveNext();
      }
    }


    $rs = $base->dbQuery("SELECT sum(x.jml_wait) as jml_wait,sum(x.jml_not) as jml_not,sum(x.jml_acc) as jml_acc
                          from 
                          (
                          SELECT 
                                  (CASE WHEN a.status = '1' THEN COUNT(vpid) END) as jml_wait,
                                  (CASE WHEN a.status = '2' THEN COUNT(vpid) END) as jml_not,
                                  (CASE WHEN a.status = '3' THEN COUNT(vpid) END) as jml_acc
                                  FROM verifikasi_pasien a
                                  INNER JOIN perjanjian b ON a.peid = b.peid
                                  GROUP BY a.status
                          ) x");

    $tpl->assign(array(
      's_nik' => $nik,
      's_nama' => $nama,
      's_alamat' => $alamat,
      'src' => $src,
      'tgl' => $tgl,
      'tgl_pengajuan' => $tgl_pengajuan,
      'status0' => $status == '0' ? 'selected' : '',
      'status1' => $status == '1' ? 'selected' : '',
      'status2' => $status == '2' ? 'selected' : '',
      'status3' => $status == '3' ? 'selected' : '',
      'jml_wait' => $rs->fields['jml_wait'],
      'jml_not' => $rs->fields['jml_not'],
      'jml_acc' => $rs->fields['jml_acc'],
    ));

    $this->tpl =& $tpl;
  }

  function sub_updatePid($base)
  {
    $url        = "/push/setPidUsers";
    $json_data  = array(
      "rsid"  => $rsid,
      "peid"  => intval($this->get_var("peid")),
      "pid"   => intval($this->get_var("pid")),
      "patientotc"   => true
    );

    $sync_data_mobile = $this->get_var('sync_data_mobile');

    $modRequest = $this->mobileRequest($url, $json_data, true);


    if ($modRequest)
    {
      $base->dbQuery("UPDATE perjanjian SET pid = ".intval($this->get_var("pid")).", verifikasip_id = ".$this->S['userdata']->pid.", verifikasip_time = 'now()' WHERE peid = " . intval($this->get_var("peid")));
      $base->dbQuery("UPDATE verifikasi_pasien SET pid = ".intval($this->get_var("pid")).", status = '3' , verify_id = ".$this->S['userdata']->pid.", verify_time = 'now()' WHERE peid = " . intval($this->get_var("peid")));
      $base->dbQuery("UPDATE person SET mobile_sync_status = true WHERE pid = ".intval($this->get_var("pid")));
      // SYNC DATA PASIEN TO MOBILE
      if ($sync_data_mobile == 't') {
        $data_pat = $base->dbQuery("SELECT * FROM person WHERE pid = ".intval($this->get_var("pid")));  
        $url2    = "/push/editPatient";
        $json_data2  = array(
          "pid"  => $data_pat->fields['pid'],
          "nama"  => $data_pat->fields["name_real"],
          "tanggal"   => $data_pat->fields["date_birth"],
          "idcard"   => $data_pat->fields["nat_id_nr"],
          "sex"   => $data_pat->fields["sex"],
          "alamat"   => $data_pat->fields['addr_ktp'],
          "ifirm_id"   => $data_pat->fields['ifirm_id'],
          "no_kartu"   => $data_pat->fields['nopeg'],
          "mobile"   => $data_pat->fields["mobile_nr1"]
        );
        $modRequest2 = $this->mobileRequest($url2, $json_data2, true);
      }
      // SYNC DATA PASIEN TO MOBILE 
      die(json_encode(array('message'=>'success')));
    }
    else
    {
      die(json_encode(array('message'=>'failed')));
    } 
  }

  function sub_get_data($base)
  {
    // $base->db->debug=true;
    $vpid = $this->get_var('_dataid');

    try
    {
      $data_perjanjian = $base->dbQuery("SELECT * FROM verifikasi_pasien WHERE vpid = " . intval($vpid));

      $data_json = json_decode($data_perjanjian->fields['data_lain'], true);
      $nik = trim($data_perjanjian->fields['nik']);
      $ektp = $data_json['ektp'];
      $foto = $data_json['foto'];
      $nama = strtolower(trim($data_json['dataektp']['nama']));
      if ( !$nama ) $nama = strtolower($data_perjanjian->fields['nama']);

      $tgl_lahir = trim($data_json['dataektp']['tanggal_lahir']);
      if ( !$tgl_lahir ) $tgl_lahir = $data_perjanjian->fields['date_birth'];

      $alamat = strtolower(trim($data_json['dataektp']['alamat']));
      if ( !$alamat ) $alamat = $data_perjanjian->fields['alamat'];
      $alamat = str_replace(array('jl', 'jalan', 'jl.'), array('', '', ''), $alamat);

      if ( $nik )
      {
        /* pengecekan berdasarkan nik */
        $data_nik = $base->dbQuery("SELECT pid, name_real, to_char(date_birth, 'DD Mon YYYY') as db, addr_str1 as addr,nat_id_nr FROM person WHERE pid > 1 AND nat_id_nr = '{$nik}'");

        /* return data jika ada */
        if ( !$data_nik->EOF )
        {
            die(json_encode(array('message' => 'success', 'data' => $data_nik->fields, 'ektp' => $ektp, 'foto' => $foto, 'type' => 1)));
        }
      }

      if ( $nama )
      {

        $addCond = " ((LOWER(name_real) LIKE '%{$nama}%')) ";

        if ( $tgl_lahir ) { $addCond = " (LOWER(name_real) LIKE '%{$nama}%' AND date(date_birth) = date('{$tgl_lahir}')) "; }
        if ( $alamat ) { $addCond .= " OR (LOWER(name_real) LIKE '%{$nama}%' AND LOWER(addr_str1) LIKE '%{$alamat}%') "; }

        /* pengecekan berdasarkan nama, alamat, tanggal lahir */
        $data = $base->dbQuery("SELECT pid, name_real, to_char(date_birth, 'DD Mon YYYY') as db, addr_str1 as addr,nat_id_nr
                  FROM person 
                  WHERE 1 = 1
                  AND pid > 1 
                  AND (
                    $addCond
                  )
                  LIMIT 10
                ");

        /* return data jika ada */
        if ( !$data->EOF )
        {
          $ret = array();

          while( !$data->EOF )
          {
            $ret[] = $data->fields;
            $data->moveNext();
          }

          die(json_encode(array('message' => 'success', 'data' => $ret, 'ektp' => $ektp, 'foto' => $foto, 'type' => 2)));
        }
      }

      die(json_encode(array('message' => 'success', 'data' => null)));
    }
    catch (Exception $e)
    {
      header('HTTP/1.1 500 Internal Server');
          header('Content-Type: application/json; charset=UTF-8');
          die(json_encode(array('message' => 'Terjadi kesalahan saat pengambilan data', 'code' => 500)));
    }
  }

    function sub_batal_verifikasi_pasien($base)/*{{{*/
    {
        $peid = $this->get_var('peid');
        $tpl = $base->_get_tpl('batal_verifikasi_pasien.html');
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Batal verifikasi pasien'),
                    'VPEID'    =>  $peid,
                    'SUBMIT'    =>  $base->getLang('Simpan')
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_batal_verifikasi_pasien_act($base)   /*{{{*/
    {
      $peid = @intval($this->get_var('peid'));
      $pid = $this->S['userdata']->pid;
      $alasan_tidak_diverifikasi = $this->get_var('alasan_tidak_diverifikasi');
      $date_now = 'now()';

      // $base->db->debug=true;
      
      $alasannya = $this->get_var('alasan_tidak_diverifikasi');
      
       if($alasan_tidak_diverifikasi == '1'){
            $alasan_tidak_diverifikasinya = 'Data tidak sesuai dengan ktp';
          }else if($alasan_tidak_diverifikasi == '2'){
            $alasan_tidak_diverifikasinya = 'Foto KTP tidak ada';
          }else if($alasan_tidak_diverifikasi == '3'){
            $alasan_tidak_diverifikasinya = 'Foto KTP tidak jelas';
          }else if($alasan_tidak_diverifikasi =='4'){
            $alasan_tidak_diverifikasinya = 'Foto diri beserta KTP tidak ada';
          }else if($alasan_tidak_diverifikasi =='5'){
            $alasan_tidak_diverifikasinya = 'Foto diri beserta ktp tidak jelas';
          }else  if($alasan_tidak_diverifikasi == '6'){
            $alasan_tidak_diverifikasinya = 'Data tidak lengkap';
          }else  if($alasan_tidak_diverifikasi == '7'){
            $alasan_tidak_diverifikasinya = 'Sudah mempunyai no medrek, namun pencarian no rm tidak berhasil';
          }

      $ok = $base->dbQuery("UPDATE verifikasi_pasien SET alasan_batal_verifikasi= '".$alasan_tidak_diverifikasinya."', status = '2' , verify_id = ".$this->S['userdata']->pid.", verify_time = 'now()' WHERE peid = " . intval($this->get_var("peid")));

      $url        = "/push/rejectPatient";
      $json_data  = array(
        "rsid"  => $rsid,
        "peid"  => $peid,
        "ket_alasan"   =>  $alasan_tidak_diverifikasinya,
        "alasan" => $alasan_tidak_diverifikasi,
      );

      $modRequest = $this->mobileRequest($url, $json_data, true);
      $base->db->debug=true;
      var_dump($modRequest);
       if(!$ok){
              die("<script language=javascript>window.alert('Backup data perjanjian gagal ...!');window.close();');</script>");
          }
        $base->dbquery("UPDATE perjanjian SET verifikasip_id = ".$this->S['userdata']->pid.", verifikasip_time = 'now()',is_tidak_verifikasi ='t',alasan_tidak_diverifikasi =".$alasan_tidak_diverifikasi." where peid IN ($peid)");
      die("<script language='JavaScript'>window.opener.location.reload();window.close();</script>");
    }

    function sub_view_data_verif($base)
    {
        $peid = $this->get_var('peid');
        $vpid = $this->get_var('vpid');
        $tpl = $base->_get_tpl('data_verifikasi_pasien.html');

        $rs = $base->dbQuery("SELECT * from verifikasi_pasien WHERE vpid = ".$vpid);
        $arr_img = json_decode($rs->fields['images']);
        if ($arr_img) {
          foreach ($arr_img as $key => $value) {
            if ($key == 'id_card') {
              $ktp = $value;
            }
            if ($key == 'selfie_img') {
              $selfie = $value;
            }
          }
        }
        $data = $base->dbQuery("SELECT * FROM perjanjian where peid = ".$peid);
        $data_json = json_decode($rs->fields['data_lain'], true);
        $extktp = substr($data_json['otc_info']['idCardTempFile'],-3);
        $extfoto = substr($data_json['otc_info']['selfieTempFile'],-3);
        $ektp = md5(str_replace('otc/','',$data_json['otc_info']['idCardTempFile']));
        $foto = md5(str_replace('otc/','',$data_json['otc_info']['selfieTempFile']));
        $tgl_lahir = $data->fields['date_birth'];
        $hariday  = $this->date_part_day($tgl_lahir);
        $bln = $this->date_part_month($tgl_lahir);
        $thn = $this->date_part_year($tgl_lahir);
        $no_kartu = $data_json['info_asuransi']['nomor'];

        $mod="person_add&name_real=".rawurlencode(ucwords($data->fields['nama']))."&birth_place=".rawurlencode($data->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($data->fields['alamat'])."&addr_ktp=".rawurlencode($data->fields['alamat'])."";
        $mod .="&ifirm_id=".$data->fields['ifirm_id']."&hcid=".$data->fields['hcid']."&hrid=".$data->fields['hrid']."&nat_idnr=".$data->fields['nik']."&hbid=".$data->fields['hbid']."&sex=".$data->fields['sex']."";           
        $mod .="&email=".$rs->fields['email']."&mobile_nr1=".$data->fields['telp']."&nopeg=".$no_kartu."";           
        $mod .= "&daftarlink=pj&vpid=".$vpid."&peid=".$peid;

        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('verifikasi pasien'),
                    'PEID'    =>  $peid,
                    'VPID'    =>  $vpid,
                    'VNAMA_PASIEN'    =>  $rs->fields['nama'],
                    'ktp'     => str_replace($base->kcfg['basedir'], '', $ktp),
                    'selfie'     => str_replace($base->kcfg['basedir'], '', $selfie),
                    'daftarmod'     => "?mod=$mod&".MYSID,
                    'SUBMIT'    =>  $base->getLang('Simpan')
                    ));

        $this->tpl = $tpl;
    }
       
}
