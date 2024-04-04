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

    $tpl = $base->_get_tpl('verifikasi_pasien_list.html');

    $tpl->defineDynamicBlock('row');

    $nik = $this->get_var('nik');
    $nama = $this->get_var('nama');
    $alamat = $this->get_var('alamat');

    $data = $base->dbQuery("SELECT * FROM perjanjian WHERE referrer_dr = 'mobile appointment' AND pid = 0 AND data_lain IS NOT NULL");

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
        $ektp = $data_json['ektp'];
        $foto = $data_json['foto'];

        $agama = '';
        $goldar = '';
        $pekerjaan = '';
        $keluarga = '';
        $hubungankel = '';
        $alamatkel = '';
        $telpkel = '';
        if ( isset($data_json['otc_info']) ) {
         $otc_info = json_decode($data_json['otc_info'], true);
         $agama = $otc_info['religion'];
         $goldar = $otc_info['blood_type'];
         $pekerjaan = $otc_info['occupation'];
         $keluarga = $otc_info['family_member'];
         $hubungankel = $otc_info['family_relationship'];
         $alamatkel = $otc_info['family_address'];
         $telpkel = $otc_info['family_phone'];
        }

          $tgl = $data->fields['date_birth'];
          $hariday  = $this->date_part_day($tgl);
          $bln = $this->date_part_month($tgl);
          $thn = $this->date_part_year($tgl);

          $mod="person_add&name_real=".rawurlencode(ucwords($data->fields['nama']))."&birth_place=".rawurlencode($data->fields['birth_place'])."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".rawurlencode($data->fields['alamat'])."";
          $mod .="&ifirm_id=".$data->fields['ifirm_id']."&hcid=".$data->fields['hcid']."&hrid=".$data->fields['hrid']."&hbid=".$data->fields['hbid']."";
        $mod .= "&daftarlink=pj";

        $tpl->assignDynamic('row', array(
          'daftarmod'     => "?mod=$mod&".MYSID,
          'no' => $no++,
          'peid' => $data->fields['peid'],
          'nik' => $data->fields['nik'],
          'nama' => $data->fields['nama'],
          'alamat' => $data->fields['alamat'],
          'agama' => $agama,
          'goldar' => $goldar,
          'pekerjaan' => $pekerjaan,
          'keluarga' => $keluarga,
          'hubungankel' => $hubungankel,
          'alamatkel' => $alamatkel,
          'telpkel' => $telpkel,
          'ektp' => $ektp ? '<a href="ektpmobile/'.$ektp.'" height="100" onclick="openImg(this.href); return false;" style="cursor:pointer">eKTP</a>' : 'Tidak ada data eKTP',
          'foto' => $foto ? '<a href="ektpmobile/'.$foto.'" height="100" onclick="openImg(this.href); return false;" style="cursor:pointer">Foto</a>' : 'Tidak ada data foto',
        ));

        $tpl->parseConcatDynamic('row');

        $data->moveNext();
      }
    }

    $tpl->assign(array(
      's_nik' => $nik,
      's_nama' => $nama,
      's_alamat' => $alamat,
    ));

    $this->tpl =& $tpl;
  }

  function sub_updatePid($base)
  {
    $apimobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile'");
    $rsid           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile'");

    $endpoint  = $apimobile.'/Push/setPidUsers/';
    $json_data = json_encode(array(
        'token'     => '09888gtgdbjkei838ksmsbgysbx8',
        "rsid"      => $rsid,
        "peid"      => intval($this->get_var("peid")),
        "otc_info"  => 'verified',
        "pid"       => intval($this->get_var("pid"))
      ));

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($json_data))
    );
    $result_app = curl_exec($ch);
    $httpcode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ( $httpcode == 200 )
    {
      $base->dbQuery("UPDATE perjanjian SET pid = ".intval($this->get_var("pid")).", verifikasip_id = ".$this->S['userdata']->pid.", verifikasip_time = 'now()' WHERE peid = " . intval($this->get_var("peid")));
      die(json_encode(array('message'=>'success')));
    }
    else
    {
      die(json_encode(array('message'=>'failed')));
    }
  }

  function sub_get_data($base)
  {
    $peid = $this->get_var('_dataid');

    try
    {
      $data_perjanjian = $base->dbQuery("SELECT * FROM perjanjian WHERE peid = " . intval($peid));

      $data_json = json_decode($data_perjanjian->fields['data_lain'], true);
      $nik = trim($data_json['dataektp']['nik']);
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
        $data_nik = $base->dbQuery("SELECT pid, name_real FROM person WHERE pid > 1 AND nat_id_nr = '{$nik}'");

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
        $data = $base->dbQuery("SELECT pid, name_real, to_char(date_birth, 'DD Mon YYYY') as db, addr_str1 as addr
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
        $peid = $this->get_var('peid');
        //$base->db->debug=true;
        $alasan_tidak_diverifikasi = $this->get_var('alasan_tidak_diverifikasi');
    $ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT *,".$this->S['userdata']->pid.",'now()','t','".$alasan_tidak_diverifikasi."' FROM perjanjian where peid IN ($peid)");



    //Start Mobile Batal Verifikasi
                    $cekmobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps'");
                    $apimobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile'");
                    $rsid           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile'");

                    if($cekmobile == 't'){
                        $json_data = array(
                            "token" => "09888gtgdbjkei838ksmsbgysbx8",
                            "rsid"  => $rsid,
                            "peid"  => $peid,
                            "alasan"    => $alasan_tidak_diverifikasi,
                        );
                        $json_data = json_encode($json_data);

                        $ch = curl_init($apimobile.'/Push/rejectNewPatient');
                        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
                        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                            'Content-Type: application/json',
                            'Content-Length: ' . strlen($json_data))
                        );
                        $result_app = curl_exec($ch);

                    }
                //End Mobile Batal Verifikasi
        if(!$ok){
            die("<script language=javascript>window.alert('Backup data perjanjian gagal ...!');window.close();');</script>");
        }
      $base->dbquery("delete from perjanjian where peid IN ($peid)");
    die("<script language='JavaScript'>window.opener.location.reload();window.close();</script>");
    }/*}}}*/
}
