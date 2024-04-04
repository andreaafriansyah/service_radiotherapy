<?php
/**
 * @author pr
 * @copyright 2021
 */
 
loadClass('dateparse');
class webservice_jknv2 extends Modules
{
  //B: mobile_jknv2_new
  var $batas_waktu_akses_jkn = 8; // Dalam detik
  var $ifirm_bpjs_hardcode = "9285"; // Hardcode ACC kang eko dibuat hardcode karna infonya tidak sama seperti penjamin yg di config
  var $petugas_jkn = "-705"; // Hardcode pid petugas JKN
  //E: mobile_jknv2_new

  function webservice_jknv2(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("webservice jkn v2: base class not loaded");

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

  function sub_main($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG',$base->getLang($this->get_var('title')));
    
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
  } /*}}}*/

  function _send_request_jkn($base,$url,$data) /*{{{*/
	{
    $username = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'username_jkn_mobile_cloud'");
    $password = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'password_jkn_mobile_cloud'");
    $auth = base64_encode($username.":".$password);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");  
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS,$data);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1); 
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(                                                                          
      'Authorization: Basic '.$auth
    ));  

    curl_setopt($ch,CURLOPT_CONNECTTIMEOUT,10); //Limit 10 Detik
    curl_setopt($ch,CURLOPT_TIMEOUT,10); //Limit 10 Detik
    $result = curl_exec($ch);

    curl_close($ch);  // Seems like good practice

    return $result;
    
  } /*}}}*/

  function sub_send_conf($base,$confname,$d) /*{{{*/
  {
    if($confname != ''){
      $conf_base_url = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'base_url_cloud_jkn_mobile'");
      
      if($confname == 'quota_pasien_jkn'){
        $url = $conf_base_url."/sync/update_kuota";
        $data['kuota'] = $d;
      }
      elseif($confname == 'jam_mulai_akses_jkn'){
        $url = $conf_base_url."/sync/set_jam_mulai";
        $data['jam_mulai'] = $d;
      }
      elseif($confname == 'jam_selesai_akses_jkn'){
        $url = $conf_base_url."/sync/set_jam_selesai";
        $data['jam_selesai'] = $d;
      }

      if($url){
        $response = $this->_send_request_jkn($base,$url,$data);
        return $response;
      }

    }
  } /*}}}*/
  
  function check_authorization_jkn($base, $return_type) /*{{{*/
	{
    $req_secret_user  = $_SERVER['PHP_AUTH_USER'];
    $req_secret_pass  = $_SERVER['PHP_AUTH_PW'];

    $req_auth = base64_encode($req_secret_user.':'.$req_secret_pass);
    $secret_user = 'terakorp'; //inpo mang opan diharcode sajo :D
    $secret_pass = 'jknmantap'; //inpo mang opan diharcode sajo :D
    $auth = base64_encode($secret_user.':'.$secret_pass);
    //if($this->S['userdata']->pid == 1){ echo $auth.'2'; die();           }

    if($req_auth != $auth) {
      $no_auth = true;
      header('Content-Type: application/json');
      $data = array(
        'response'  => 'failed',
        'message'   => 'no authorization',
        'code'      =>  400,
      );

      $return = json_encode($data);
      die($return);
    } else {
      $no_auth = false;
    }

    return $no_auth ;
  } /*}}}*/

  function sub_add_pasien_baru($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('jknv2_add_pasien_baru.html');
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_add_get_antrean($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('jknv2_add_get_antrean.html');
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_add_sisa_antrean($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('jknv2_add_sisa_antrean.html');
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_add_status_antrean($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('jknv2_add_status_antrean.html');
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_add_batal_antrean($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('jknv2_add_batal_antrean.html');
    $this->tpl = $tpl;
  } /*}}}*/

    //mobile_jknv2_new //ganti function
  function sub_getSisaAntrean_oldpadang($base) /*{{{*/
	{
    //$base->db->debug = true;
    $check_auth = $this->check_authorization_jkn($base, $return_type);
    //$check_auth = false;
    if($check_auth == false) {
      $message = 'OK'; //default
      $code = 200; //default
      $kodebooking = $this->get_var('kodebooking');

      $rs1 = $base->dbquery("SELECT 't' as cek FROM ant_klik_kiostombol WHERE date(create_time) = date(now()) and kode_booking_jkn = '".$kodebooking."'");
      
      if($rs1->fields['cek'] == 't'){
        $rs2 = $base->dbquery("SELECT is_called from ant_klik_kiostombol where kode_booking_jkn = '".$kodebooking."'");

        if($rs2->fields['is_called'] != 't' ){
          $sql = "SELECT *
                  FROM ant_klik_kiostombol akk                    
                  WHERE akk.kode_booking_jkn = '".$kodebooking."'"; 
          $rs = $base->dbquery($sql);

          $data_ret['nomorantrean']   = $rs->fields['kode']."-".$rs->fields['count'];
          $data_ret['namapoli']       = $base->dbgetone("select name_formal from department where did = ".$rs->fields['did']);
          $data_ret['namadokter']     = $base->dbgetone('select p.name_real from person p, emp e where e.pid = p.pid and e.kd_dpjp = '.$rs->fields['kd_dokter']);
          $data_ret['sisaantrean']    = $base->dbgetone('select count(count) from ant_klik_kiostombol where did ='.$rs->fields['did']."and date(create_time) = date(now()) and clicked is not true and kd_dokter = ".$rs->fields['kd_dokter']) ;
          $data_ret['antreanpanggil'] = $base->dbgetone('select kode || count from ant_klik_kiostombol where did ='.$rs->fields['did']." and kd_dokter = ".$rs->fields['kd_dokter']." and plasmocur = 't'") == '' ? '-' :  $base->dbgetone('select kode || count from ant_klik_kiostombol where did ='.$rs->fields['did']." and kd_dokter = ".$rs->fields['kd_dokter']." and plasmocur = 't'")  ;
          $data_ret['waktutunggu']    = 9000;
          $data_ret['keterangan']     = '';
          
          $data_meta['message'] = $message;
          $data_meta['code']    = $code;
          if($code == 200)
            $data['response'] = $data_ret;
          
          $data['metadata'] = $data_meta;
          die(json_encode($data));
          
          if(!$rs){
            $message = "Antrean tidak ditemukan";
            $code = 201;
          }
        } else { 
          $message = "no kode booking sudah dipanggil";
          $code    = 402;
        }
      } else {
        $message = "tidak bisa mengecek sisa antrian yang bukan hari ini";
        $code    = 401;
      }
      
      $data_meta['message'] = $message;
      $data_meta['code'] = $code;
      
      if($code == 200)
        $data['response'] = $data_ret;
      
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
  } /*}}}*/

  //mobile_jknv2_new //ganti function 
  function sub_getStatusAntrean_oldpadang($base) /*{{{*/
  {
    // $base->db->debug = true;
    $check_auth = false; //$this->check_authorization_jkn($base, $return_type);
    //echo $check_auth."12"; 
    if($check_auth == false) {
      $message = 'OK'; //default
      $code = 200; //default
      $kodepoli = $this->get_var('kodepoli');
      $kodedokter = $this->get_var('kodedokter');
      $tanggalperiksa = $this->get_var('tanggalperiksa');
      $jampraktek = $this->get_var('jampraktek');

      //b| dummy 
      /*$nomorkartu     =  '123456789'; //$this->get_var('nomorkartu');
      $nik            =  '1111111111'; //$this->get_var('nik');
      $nohp           =  '123456789'; //$this->get_var('nohp');
      $kodepoli       =  'ANA'; //$this->get_var('kodepoli');
      $norm           =  '214'; //$this->get_var('norm');
      $tanggalperiksa =  '2021-06-10'; //$this->get_var('tanggalperiksa');
      $kodedokter     =  '2500'; //$this->get_var('kodedokter');
      $jampraktek     =  '123456789'; //$this->get_var('jampraktek');
      $jeniskunjungan =  '123456789'; //$this->get_var('jeniskunjungan');
      $nomorreferensi =  '123456789'; //$this->get_var('nomorreferensi');*/
      //e| dummy

      if($kodepoli != ''){
        $did = $base->dbQuery("SELECT did,name_formal FROM department WHERE bpjs_dept_code = '{$kodepoli}' ");
        if($did->fields['did'] != ''){
          $rs = $base->dbQuery("SELECT atid, kode, did FROM ant_tombol WHERE did LIKE '%".$did->fields['did'].",%' ");
          while (!$rs->EOF) {
            foreach (explode(",", $rs->fields['did']) as $k => $v) {
              if($v == $did->fields['did']) {
                $kode_antri = $rs->fields['kode'];
                $atid = $rs->fields['atid'];
              }
            }
            $rs->moveNext();
          }
        }
        else{
          $message = 'Poli Tidak Ditemukan ';
          $code = 201;
        }
      }

      if  (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalperiksa)  ) {
        $data_meta['code'] = 201;
        $data_meta['message'] = "Format Tanggal Tidak Sesuai, format yang benar adalah yyyy-mm-dd";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }

      if  ( strtotime($tanggalperiksa) < strtotime('now'))  {
        $data_meta['code'] = 201;
        $data_meta['message'] = "Tanggal Periksa Tidak berlaku";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }  

      if($atid != ''){
        $sql = "SELECT
                  d.name_formal as namapoli ,
                  max(coalesce(akk.count, 0)) + max(coalesce(rs.urutan, 0)) as totalantrean,
                  max(coalesce(rs.urutan, 0)) + max(coalesce(akk.count, 0)) as sisaantrean,           akk.kode || '-' || akk.count as antrianpanggil,
                  coalesce(d.kuota_jkn,0) - coalesce(count(akk.count),0) as sisakuotajkn,
                  d.kuota_jkn as kuotajkn,
                  d.kuota_non_jkn - count(coalesce(rs.urutan,0)) as sisakuotanonjkn,
                  d.kuota_non_jkn as kuotanonjkn ,
                  e.pid 
                FROM 
                  department d 
                  left join ant_klik_kiostombol akk on akk.did = d.did AND akk.no_kartu != ''                   
                  left join doctor_dept dd on dd.did = d.did 
                  left join emp e on e.empid = dd.empid                           
                  left join regpatient_sequence rs on dd.did = rs.did and rs.doc_id = e.pid and date(rs.reg_date) = '".$tanggalperiksa."'       
                WHERE 
                  date(akk.create_time) = '".$tanggalperiksa."' AND
                  e.kd_dpjp = ".$kodedokter." AND
                  d.bpjs_dept_code = '".$kodepoli."' AND
                  akk.kd_dokter = e.kd_dpjp AND
                  --akk.plasmocur = 't' AND
                  akk.atid = $atid
                GROUP BY 
                  d.name_formal , 
                  akk.count , 
                  akk.kode ,
                  d.kuota_jkn ,
                  d.kuota_non_jkn ,
                  rs.urutan,
                  e.pid
                LIMIT 1";
        $rs   = $base->dbquery($sql);
    
        $sql_antrianpanggil  = "select akk.kode || '-' ||  akk.count  as antrianpanggil
                                from ant_klik_kiostombol akk
                                where akk.atid = $atid
                                  and akk.plasmocur = 't' 
                                  AND date(akk.create_time) = '".$tanggalperiksa."' ";
        $antrianpanggil = $base->dbgetone($sql_antrianpanggil);

        $sql_totalantrean  = "select coalesce(max(akk.count),0) + coalesce(max(rs.urutan), 0) as total_antrean 
                              from department d 
                                left join regpatient r on r.current_dept_nr = d.did and r.kode_booking_jkn is null and date(r.reg_date) = date('".$tanggalperiksa."')
                                left join regpatient_sequence rs on rs.did = d.did and date(rs.reg_date) = '".$tanggalperiksa."' and rs.kode_booking_jkn is null 
                                left join ant_klik_kiostombol akk on akk.did = rs.did and date(akk.create_time) = '".$tanggalperiksa."' and akk.no_kartu != ''
                                join doctor_dept dd on dd.did = d.did 
                                join emp e on e.empid = dd.empid 
                              where d.bpjs_dept_code = '".$kodepoli."'
                                and e.kd_dpjp = $kodedokter";
        $totalantrean = $base->dbgetone($sql_totalantrean);
        
        $data_ret['namapoli']         = $base->dbgetone("select name_formal from department d where d.bpjs_dept_code = '".$kodepoli."'");
        $data_ret['namadokter']       = $base->dbgetone("SELECT name_real from person p join emp e on e.pid = p.pid where kd_dpjp = $kodedokter");
        $data_ret['totalantrean']     = $totalantrean;
        $data_ret['sisaantrean']      = $rs->fields['sisaantrean'];
  $data_ret['antreanpanggil']   = $antrianpanggil;
/*
        $data_ret['sisakuotajkn']     = $rs->fields['sisakuotajkn'];
        $data_ret['kuotajkn']         = $rs->fields['kuotajkn'];
        $data_ret['sisakuotanonjkn']  = $rs->fields['sisakuotanonjkn'];
  $data_ret['kuotanonjkn']      = $rs->fields['kuotanonjkn'];
 */
  //B: COba disamain sama getAntrean
  $sql_kuota = "SELECT
                      (d.kuota_jkn - (case when
                            (select
                              count(count)
                            from
                              ant_klik_kiostombol
                            where
                              did = d.did and
            no_kartu != '' and
            is_cancel IS NOT TRUE and
                              kd_dokter = e.kd_dpjp and
                              date(create_time) = date('".$tanggalperiksa."')) is null
                          then 0
                          else
                            (select
                              count(count)
                            from
                              ant_klik_kiostombol
                            where
                              did = d.did and
                              no_kartu != '' and
            kd_dokter = e.kd_dpjp and
            is_cancel IS NOT TRUE and
                              date(create_time) = date('".$tanggalperiksa."') )
                          end )
                      )   as sisa_kuota_jkn,
                      d.kuota_jkn ,
                      ( d.kuota_non_jkn - case when
                            (select
                              count(rs.urutan)
                            from
                              regpatient_sequence rs
                            where
                              rs.did = d.did
            and rs.doc_id = e.pid
            and (rs.kode_booking_jkn IS NULL OR rs.kode_booking_jkn = '')
                              and date(rs.reg_date) = date('".$tanggalperiksa."'))
                              is null
                          then 0
                          else
                            (select
                              count(rs.urutan)
                            from
                              regpatient_sequence rs
                            where
                              rs.did = d.did and
            rs.doc_id = e.pid and
            (rs.kode_booking_jkn IS NULL OR rs.kode_booking_jkn = '') and
                              date(rs.reg_date) = date('".$tanggalperiksa."') )
                            end
                      )as sisa_kuota_non_jkn,
                      d.kuota_non_jkn
                    FROM
                      emp e
                        join person p on e.pid = p.pid
                        join doctor_dept dd on dd.empid = e.empid
                        join department d on d.did = dd.did
                    WHERE
                      kd_dpjp = '{$kodedokter}' and
                      d.bpjs_dept_code = '{$kodepoli}' ";
                        $kuota = $base->dbquery($sql_kuota);
  $data_ret['sisakuotajkn']           = @intval($kuota->fields['sisa_kuota_jkn']);
        $data_ret['kuotajkn']                 = @intval($kuota->fields['kuota_jkn']);
        $data_ret['sisakuotanonjkn']  = @intval($kuota->fields['sisa_kuota_non_jkn']);
  $data_ret['kuotanonjkn']        = @intval($kuota->fields['kuota_non_jkn']);
  //E: COba disamain sama getAntrean
        $data_ret['keterangan']       = '';
        
        if(!$rs){
          $message = "gagal pencarian data";
          $code = 201;
        } 
      }
      
      $data_meta['message'] = $message;
      $data_meta['code']    = $code;
      
      if($code == 200)
        $data['response'] = $data_ret;
      
      $data['metadata'] = $data_meta;
      
      die(json_encode($data));
    }
  } /*}}}*/

  function sub_getAntrean_test($base) /*{{{*/
	{
    //$base->db->debug = true;
    //$check_auth = $this->check_authorization_jkn($base, $return_type);
    
    //if($check_auth == false) {
    if(1==1){
      $message  = 'OK'; //default
      $code     = 200; //default
      $nomorkartu     = $this->get_var('nomorkartu', "0000053741204"); 
      $nik            = $this->get_var('nik',      "3204374103950020");
      $nohp           = $this->get_var('nohp',      "085635228888");
      $kodepoli       = $this->get_var('kodepoli',      "INT");
      $norm           = $this->get_var('norm',     "115");
      $tanggalperiksa = $this->get_var('tanggalperiksa',     "2021-11-09");
      $kodedokter     = $this->get_var('kodedokter',     17756);
      $jampraktek     = $this->get_var('jampraktek',      "11:00-13:00");
      $jeniskunjungan = $this->get_var('jeniskunjungan',      1);
      $nomorreferensi = $this->get_var('nomorreferensi',      "0001R0040116A000001");           
  
      //b| dummy 
      /*$nomorkartu     =  '0012345679'; //$this->get_var('nomorkartu');
      $nik            =  '888899999111'; //$this->get_var('nik');
      $nohp           =  '123456789'; //$this->get_var('nohp');
      $kodepoli       =  'ANA'; //$this->get_var('kodepoli');
      $norm           =  '113'; //$this->get_var('norm');
      $tanggalperiksa =  '2021-10-28'; //$this->get_var('tanggalperiksa');
      $kodedokter     =  '2500'; //$this->get_var('kodedokter');
      $jampraktek     =  '09:30-11:00'; //$this->get_var('jampraktek');
      $jeniskunjungan =  '1'; //$this->get_var('jeniskunjungan');
      $nomorreferensi =  '123456789'; //$this->get_var('nomorreferensi');*/
      //e| dummy

      if($nomorkartu == '' || $nik == '' || $nohp == '' ||  $kodepoli == '' || $norm == '' || $tanggalperiksa == '' || $kodedokter == '' || $jampraktek == '' ||$nomorreferensi == '' ) 
      {
        $message = 'ada inputan yang tidak diisi';
        $code = 201;
        $data_meta['message'] = $message;
        $data_meta['code'] = $code;
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }
      
      $hari_ke  = DATE('N', strtotime($tanggalperiksa));
      $jampraktek_  = explode("-", $jampraktek);
      $waktumulai   = explode(":", $jampraktek_[0]);
      $waktuakhir   = explode(":", $jampraktek_[1]);
      
      $sql_chk_jadwal  = "SELECT
                            COUNT(dsid) as jadwal
                          FROM
                            doctor_schedule a
                              JOIN department b ON a.did = b.did
                              join doctor_dept dd on b.did = b.did 
                              join emp e on e.empid = dd.empid 
                          WHERE
                            b.bpjs_dept_code = '".$kodepoli."'
                            AND a.weekday = $hari_ke
                            and e.kd_dpjp = ".$kodedokter."
                            and a.pid = e.pid 
                            and (a.start_hour < $waktumulai[0] or (a.start_hour = $waktumulai[0] and a.start_minute <= $waktumulai[1] ) )
                            and (a.end_hour > $waktuakhir[0] or (a.end_hour = $waktuakhir[0] and a.end_minute >= $waktuakhir[1] ) );
                          ";
      $chk_jadwal = $base->dbGetOne($sql_chk_jadwal);

      //$data['metadata'] = $data_meta;
      //die(json_encode($data));

      if($kodepoli != ''){
        $did = $base->dbQuery("SELECT did,name_formal FROM department WHERE bpjs_dept_code = '{$kodepoli}' ");
        if($did->fields['did'] != ''){
          $rs = $base->dbQuery("SELECT atid, kode, did FROM ant_tombol WHERE did LIKE '%".$did->fields['did'].",%' ");
          while (!$rs->EOF) {
            foreach (explode(",", $rs->fields['did']) as $k => $v) {
              if($v == $did->fields['did']) {
                $kode_antri = $rs->fields['kode'];
                $atid = $rs->fields['atid'];
              }
            }
            $rs->moveNext();
          }
        }
        else{
          $message = 'Poli Belum Di Set !!';
          $code = 401;
        }
      }

      $depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
      $huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
      $tahun = date('y');
      $bulan = date('m');
      $kode_booking = $tahun.$depan.$bulan.$huruf;

      if($atid){
        if($chk_jadwal > 0){
          $aktid  = $base->dbGetOne("SELECT aktid FROM ant_kiostombol WHERE atid = ".$atid);
          if($aktid){
            $base->db->beginTrans();
            $time = date("Y-m-d",strtotime($tanggalperiksa))." ".date('H').":".date('i').":".date('s');
            $kode = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol WHERE aktid=$aktid LIMIT 1");
            
            $sqllok  = "SELECT 
                          * 
                        FROM 
                          global_setup x 
                        WHERE 
                          x.setup_name = 'antrian_awal_related' 
                        FOR UPDATE";
            $rslok = $base->dbQuery($sqllok);
            
            $sqlc  = "SELECT 
                        * 
                      FROM 
                        ant_kiostombol kt 
                          INNER JOIN ant_kios k ON (kt.akid=k.akid) 
                          INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
                      WHERE 
                        kt.aktid = ".$aktid;
            $rsc = $base->dbQuery($sqlc);
            
            $jumlah = $base->dbGetOne("SELECT MAX(x.count) FROM ant_klik_kiostombol x WHERE kode='".$rsc->fields['kode']."' AND date(x.create_time) = date('".$time."') ");
            $jumlahnya = @intval($jumlah)+1;

            $cek_double = $base->dbGetone("SELECT 
                                            akktid 
                                          FROM 
                                            ant_klik_kiostombol 
                                          WHERE 
                                            no_referensi = '{$nomorreferensi}' 
                                            AND DATE(create_time) = DATE('{$time}') 
                                            AND did = {$did->fields['did']} 
                                            AND no_kartu = '{$nomorkartu}' ");
            
            if($cek_double){
              $message = 'Sudah pernah melakukan booking di tgl '.date('d-m-Y',strtotime($time)).' untuk no kartu, no refernsi dan poli yang sama !!';
              $code = 401;
            }else{
              $cek_pasien_baru = $base->dbgetone("select 
                                                    pid
                                                  from 
                                                    person 
                                                  where 
                                                    pid = '{$norm}' and  
                                                    nat_id_nr = '{$nik}'  
                                                    -- and nopeg = '{$nomorkartu}'");

              if($cek_pasien_baru == ''){
                $message  = "Pasien baru";
                $code     = 202;
                $pasien_baru  = 1;
              } else {
                $pasien_baru  = 0;
                $record['aktid']  = $aktid;
                $record['akid']   = $rsc->fields['akid'];
                $record['akname']   = $rsc->fields['akname'];
                $record['atid']   = $rsc->fields['atid'];
                $record['atname']   = $rsc->fields['atname'];
                $record['create_time']  = $time;
                $record['count']  = $jumlahnya;
                $record['kode']   = $rsc->fields['kode'];
                $record['kode_booking_jkn']   = $kode_booking;
                $record['no_kartu'] = $nomorkartu;
                $record['no_referensi'] = $nomorreferensi;
                $record['did'] = $did->fields['did'];
                $record['kd_dokter'] = $kodedokter;
                
                $sql = "SELECT * FROM ant_klik_kiostombol WHERE 1=2";
                $rs  = $base->dbquery($sql);
                $sql = $base->db->getInsertSQL($rs,$record);
                
                if($sql!='')
                {
                  $ok  = $base->dbquery($sql);
                }
                if($base->db->debug)
                {
                  $base->db->rollbackTrans();
                  //die("DEBUG");
                }
                if($ok)
                {
                  $base->db->commitTrans();

                  //here
                  /*$uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
                  $completeurl  = "$uri"."antrean/updatewaktu";
                  $kode_update  = 1;
                  $data = array (              
                    'kodebooking'   => $kode_booking,                                 'taskid'  => $kode_update,
                    'waktu'     => time(),
                  );
            
                  //echo $completeurl;
                  $data = json_encode($data);

                  $this->myprint_r($data);
                                $su = $this->_send_updatewaktu($completeurl, $this->HashBPJS($base), $data, $base);     
        
                  $save_local_log_jkn = $this->save_log_jkn($base, $kode_booking, $kode_update);  
                  */
                  //die($su); 

                }
                else 
                {
                  $base->db->rollbackTrans();
                }
              }
            }
          }
        }else{
          $message = 'Tidak ada jadwal praktek dokter !!!';
          $code = 201;
        }
      } else {
        $message = 'Loket Belum Di Set per Poli !!';
        $code = 401;
      }
      
      $jam_mulai_pelayanan_poli = @intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'jam_mulai_pelayanan_poli' "));
      $menit_dilayani_per_pasien = @intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menit_dilayani_per_pasien' "));

      if($jam_mulai_pelayanan_poli < 0 || $jam_mulai_pelayanan_poli > 24) $jam_mulai_pelayanan_poli = 0;
      if($menit_dilayani_per_pasien < 0 || $menit_dilayani_per_pasien > 60) $menit_dilayani_per_pasien = 0;
      $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));
      $waktu_kali = ($menit_dilayani_per_pasien * ($jumlahnya-1));
      $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai_pelayanan_poli}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

      $nama_dokter  = $base->dbGetOne("SELECT 
                                        name_real 
                                      FROM 
                                        emp e 
                                        JOIN person p on e.pid = p.pid 
                                      WHERE 
                                        kd_dpjp = ".$kodedokter);
      
      $sql_kuota = "SELECT 
                      (d.kuota_jkn - (case when 
                              (select 
                                count(count)
                              from 
                                ant_klik_kiostombol 
                              where 
                                did = d.did and 
                                no_kartu != '' and
                                kd_dokter = e.kd_dpjp and
                                date(create_time) = date('".$tanggalperiksa."')) is null 
                            then 0
                            else 
                              (select 
                                count(count)
                              from 
                                ant_klik_kiostombol 
                              where 
                                did = d.did and 
                                no_kartu != '' and 
                                kd_dokter = e.kd_dpjp and
                                date(create_time) = date('".$tanggalperiksa."') ) 
                            end 
                          )
                      ) as sisa_kuota_jkn,
                      d.kuota_jkn ,
                      ( d.kuota_non_jkn - case when 
                            (select 
                              count(rs.urutan)
                            from 
                              regpatient_sequence rs 
                            where 
                              rs.did = d.did 
                              and rs.doc_id = e.pid 
                              and date(rs.reg_date) = date('".$tanggalperiksa."')) 
                              is null 
                            then 0 
                            else 
                            (select 
                              count(rs.urutan)
                            from 
                              regpatient_sequence rs 
                            where 
                              rs.did = d.did and 
                              rs.doc_id = e.pid and 
                              date(rs.reg_date) = date('".$tanggalperiksa."') )
                            end 
                      )as sisa_kuota_non_jkn,
                      d.kuota_non_jkn 
                    FROM 
                      emp e 
                        join person p on e.pid = p.pid
                        join doctor_dept dd on dd.empid = e.empid 
                        join department d on d.did = dd.did
                  WHERE 
                    kd_dpjp = '{$kodedokter}' and
                    d.bpjs_dept_code = '{$kodepoli}' ";
      $kuota = $base->dbquery($sql_kuota);
      
      $data_ret['nomorantrian']     = $kode_antri."-".$jumlahnya;
      $data_ret['angkaantrian']     = $jumlahnya;
      $data_ret['kodebooking']      = $kode_booking;
      $data_ret['pasienbaru']       = $pasien_baru;
      $data_ret['norm']             = $norm;
      $data_ret['namapoli']         = $did->fields['name_formal'];
      $data_ret['namadokter']       = $nama_dokter;
      $data_ret['estimasidilayani'] = strtotime($est_dilayani);
      $data_ret['sisakuotajkn']     = $kuota->fields['sisa_kuota_jkn'];
      $data_ret['kuotajkn']         = $kuota->fields['kuota_jkn'];
      $data_ret['sisakuotanonjkn']  = $kuota->fields['sisa_kuota_non_jkn'];
      $data_ret['kuota_non_jkn']    = $kuota->fields['kuota_non_jkn'];
      $data_ret['keterangan']       = "Peserta harap 60 menit lebih awal guna pencatatan administrasi";
    
      $data_meta['message'] = $message;
      $data_meta['code']    = $code;
      
      if($code == 200){
        $data['response'] = $data_ret;
        $data_post_ws['kodebooking']      = $data_ret['kodebooking'];
        $data_post_ws['jenispasien']      = 'JKN';
        $data_post_ws['nomorkartu']       = $nomorkartu;
        $data_post_ws['nik']              = $nik;
        $data_post_ws['nohp']             = $nohp;
        $data_post_ws['kodepoli']         = $kodepoli;
        $data_post_ws['namapoli']         = $data_ret['namapoli'];
        $data_post_ws['pasien_baru']      = '0';
        $data_post_ws['norm']             = $norm;
        $data_post_ws['tanggalperiksa']   = $tanggalperiksa;
        $data_post_ws['kodedokter']       = $kodedokter;
        $data_post_ws['namadokter']       = $nama_dokter;
        $data_post_ws['jampraktek']       = $jampraktek;
        $data_post_ws['jeniskunjungan']   = $jeniskunjungan;
        $data_post_ws['nomorreferensi']   = $nomorreferensi;
        $data_post_ws['nomorantrean']     = $data_ret['nomorantrian'];
        $data_post_ws['angkaantrean']     = $jumlahnya;
        $data_post_ws['estimasidilayani'] = strtotime($est_dilayani);
        $data_post_ws['sisakuotajkn']     = $kuota->fields['sisa_kuota_jkn'];
        $data_post_ws['kuotajkn']         = $kuota->fields['kuota_jkn'];
        $data_post_ws['sisakuotanonjkn']  = $kuota->fields['sisa_kuota_non_jkn'];
        $data_post_ws['kuotanonjkn']      = $kuota->fields['kuota_non_jkn'];
        $data_post_ws['keterangan']       = $data_ret['keterangan'];

        $data_post_ws = json_encode($data_post_ws);

        $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
        $completeurl  = "$uri"."/antrean/add";
        $dpw = $this->tambah_antrian($completeurl , $this->HashBPJS($base) , $data_post_ws , $base );

        $dpw = json_decode($dpw, true);
  
        if($dpw['metadata']['code'] == '200'){
          $uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
          $completeurl  = "$uri"."antrean/updatewaktu";
          $kode_update  = 1;
          $data_post_up = array (              
            'kodebooking' => $kode_booking,                                 
            'taskid'      => $kode_update,
            'waktu'       => time(),
          );

          $data_post_up = json_encode($data_post_up);

          $su = $this->_send_updatewaktu($completeurl, $this->HashBPJS($base), $data_post_up, $base);             
          $su = json_decode($su, true); 
          if ($su['metadata']['code'] == '200'){
            $save_local_log_jkn = $this->save_log_jkn($base, $kode_booking, $kode_update);                  
          } 

          $this->myprint_r($data_post_ws);

          $this->myprint_r($dpw);
          die($dpw);
        }
      }
      
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
  } /*}}}*/

  //mobile_jknv2_new //ganti function
  function sub_getAntrean_oldpadang($base) /*{{{*/
	{
    // $base->db->debug = true;
    $check_auth = $this->check_authorization_jkn($base, $return_type);

     //$check_auth = false;
    if($check_auth == false) {
    // if(1==1){
      $message  = 'OK'; //default
      $code     = 200; //default
      $nomorkartu = $this->get_var('nomorkartu'); 
      $nik        = $this->get_var('nik');
      $nohp       = $this->get_var('nohp');
      $kodepoli   = $this->get_var('kodepoli');
      $norm       = $this->get_var('norm');
      $tanggalperiksa = $this->get_var('tanggalperiksa');
      $kodedokter     = $this->get_var('kodedokter');
      $jampraktek     = $this->get_var('jampraktek');
      $jeniskunjungan = $this->get_var('jeniskunjungan');
      $nomorreferensi = $this->get_var('nomorreferensi');

      // $this->myprint_r($this->Q);
  
      if($nomorkartu == '' || $nik == '' || $nohp == '' ||  $kodepoli == '' /*|| $norm == ''*/ || $tanggalperiksa == '' || $kodedokter == '' || $jampraktek == '' || $nomorreferensi == '' ) 
      {
        $message = 'Terdapat data yang tidak diisi';
        $code = 201;
        $data_meta['message'] = $message;
        $data_meta['code'] = $code;
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }

      $norm = preg_replace("/\D/","",$norm);
      $chars = preg_split('//', $norm, -1, PREG_SPLIT_NO_EMPTY);
      foreach($chars as $k=>$v)
      {
        if($v>0)
        {
          $norm=substr($norm,$k);
          break;
        }
      }
      
      $hari_ke      = DATE('N', strtotime($tanggalperiksa));
      $jampraktek_  = explode("-", $jampraktek);
      $waktumulai   = explode(":", $jampraktek_[0]);
      $waktuakhir   = explode(":", $jampraktek_[1]);        
      
      $jam_tutup_poli = $base->dbGetOne("SELECT end_hour FROM department d WHERE bpjs_dept_code = '".$kodepoli."' ");
      $nama_poli = $base->dbGetOne("SELECT name_formal FROM department d WHERE bpjs_dept_code = '".$kodepoli."' ");

      $jam_tutup_poli = $jam_tutup_poli != '' ? $jam_tutup_poli : '01:00';
      if($jam_tutup_poli < $waktu_akhir){
        $message = 'Pendaftaran ke Poli '.$nama_poli.' Sudah tutup Jam '.$jam_tutup_poli;
        $code = 201;
        $data_meta['message'] = $message;
        $data_meta['code'] = $code;
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }

      $sql_chk_jadwal  = "SELECT
                            COUNT(dsid) as jadwal
                          FROM
                            doctor_schedule a
                              JOIN department b ON a.did = b.did
                              join doctor_dept dd on b.did = b.did 
                              join emp e on e.empid = dd.empid 
                          WHERE
                            b.bpjs_dept_code = '".$kodepoli."'
                            AND a.weekday = $hari_ke
                            and e.kd_dpjp = ".$kodedokter."
                            and a.pid = e.pid 
                            and (a.start_hour < $waktumulai[0] or (a.start_hour = $waktumulai[0] and a.start_minute <= $waktumulai[1] ) )
                            and (a.end_hour > $waktuakhir[0] or (a.end_hour = $waktuakhir[0] and a.end_minute >= $waktuakhir[1] ) )
                          ";
      $chk_jadwal = $base->dbGetOne($sql_chk_jadwal);
      
      if($kodepoli != ''){
        $did = $base->dbQuery("SELECT did,name_formal FROM department WHERE bpjs_dept_code = '{$kodepoli}' ");
        
        // B: Ganti acuan loket
        /* khusus Klinik BEC acuan loket dibagi jadi 2 Pagi dan Sore
        * jadi acuan loketnya lihat dari jam mulai praktek dokter, kondisi sementara sbb :
        * < jam 12:00 = loket pagi
        * >= jam 12:00 = loket sore
        */
        if(strtotime($jampraktek_[0]) < strtotime('12:00')) {
          // echo('pagi');
          $myatid = 3;
        } else {
          // echo('sore');
          $myatid = 2;
        }
        // E: Ganti acuan loket
       /* 
        if($myatid != '') {
          $sql = "SELECT atid, kode, did FROM ant_tombol WHERE atid = $myatid";
        } else if($did->fields['did'] != ''){
          $sql = "SELECT atid, kode, did FROM ant_tombol WHERE did LIKE '%".$did->fields['did'].",%' ";
        }
  */
  $sql = "SELECT atid, kode, did FROM ant_tombol WHERE did LIKE '%".$did->fields['did'].",%' ";

        if($sql != '') {
          $rs = $base->dbQuery($sql);
        
          while (!$rs->EOF) {
            foreach (explode(",", $rs->fields['did']) as $k => $v) {
              if($v == $did->fields['did'] || $myatid !='') {
                $kode_antri = $rs->fields['kode'];
                $atid = $rs->fields['atid'];
              }
            }
            $rs->moveNext();
          }
        } else{
          $message = 'Poli antrean belum diset !!';
          $code = 201;
        }
      } 
      
      $depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
      $huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
      $tahun = date('y');
      $bulan = date('m');
      $kode_booking = $tahun.$depan.$bulan.$huruf;
      
      if($atid){
        if($chk_jadwal > 0){
          $aktid  = $base->dbGetOne("SELECT aktid FROM ant_kiostombol WHERE atid = ".$atid);
          if($aktid){
            $base->db->beginTrans();
            $time = date("Y-m-d",strtotime($tanggalperiksa))." ".date('H').":".date('i').":".date('s');
            $kode = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol WHERE aktid=$aktid LIMIT 1");
  
            $sqllok  = "SELECT 
                          * 
                        FROM 
                          global_setup x 
                        WHERE 
                          x.setup_name = 'antrian_awal_related' 
                        FOR UPDATE";
            $rslok = $base->dbQuery($sqllok);
              
            $sqlc  = "SELECT 
                        * 
                      FROM 
                        ant_kiostombol kt 
                          INNER JOIN ant_kios k ON (kt.akid=k.akid) 
                          INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
                      WHERE 
                        kt.aktid = ".$aktid;
            $rsc = $base->dbQuery($sqlc);
              
            $jumlah = $base->dbGetOne("SELECT MAX(x.count) FROM ant_klik_kiostombol x WHERE kode='".$rsc->fields['kode']."' AND date(x.create_time) = date('".$time."') ");
            $jumlahnya = @intval($jumlah)+1;

            $cek_double  = $base->dbGetone("SELECT 
                                              akktid 
                                            FROM 
                                              ant_klik_kiostombol 
                                             WHERE 
                                              no_referensi = '{$nomorreferensi}' 
                                              AND DATE(create_time) = DATE('{$time}') 
                                              AND did = {$did->fields['did']} 
                                              AND no_kartu = '{$nomorkartu}' 
                                              AND is_cancel != 't'");
              
            if($cek_double){
              $message = 'Nomor Antrean Hanya Dapat Diambil 1 Kali Pada Tanggal Yang Sama';
              $code = 201;
            }else{

              $cek_pasien_baru = $base->dbgetone("select 
                                                    pid
                                                  from 
                                                    person 
                                                  where 
                                                   -- pid = '{$norm}' and  
                                                    nat_id_nr = '{$nik}'  
                                                    -- and nopeg = '{$nomorkartu}'");

              if($cek_pasien_baru == ''){
                $message  = "Data pasien ini tidak ditemukan, silahkan datang ke bagian pendaftaran ";
                //$code     = 202;
                $code                 = 201; // Permintaan padang dirubah ke 201
                $pasien_baru  = 1;
              } else {
                $pasien_baru  = 0;
                $record['aktid']            = $aktid;
                $record['akid']             = $rsc->fields['akid'];
                $record['akname']           = $rsc->fields['akname'];
                $record['atid']             = $rsc->fields['atid'];
                $record['atname']           = $rsc->fields['atname'];
                $record['create_time']      = $time;
                $record['count']            = $jumlahnya;
                $record['kode']             = $rsc->fields['kode'];
                $record['kode_booking_jkn'] = $kode_booking;
                $record['no_kartu']         = $nomorkartu;
                $record['no_referensi']     = $nomorreferensi;
                $record['did']              = $did->fields['did'];
                $record['kd_dokter']        = $kodedokter;
                $record['dsid'] =  $base->dbGetOne("SELECT
                                                      dsid
                                                    FROM
                                                      doctor_schedule a
                                                        JOIN department b ON a.did = b.did
                                                        join doctor_dept dd on b.did = b.did 
                                                        join emp e on e.empid = dd.empid 
                                                    WHERE
                                                      b.bpjs_dept_code = '".$kodepoli."'
                                                      AND a.weekday = $hari_ke
                                                      and e.kd_dpjp = ".$kodedokter."
                                                      and a.pid = e.pid 
                                                      and (a.start_hour < $waktumulai[0] or (a.start_hour = $waktumulai[0] and a.start_minute <= $waktumulai[1] ) )
                                                      and (a.end_hour > $waktuakhir[0] or (a.end_hour = $waktuakhir[0] and a.end_minute >= $waktuakhir[1] ) )
                                                    LIMIT 1 ");
                
                $sql = "SELECT * FROM ant_klik_kiostombol WHERE 1=2";
                $rs  = $base->dbquery($sql);
                $sql = $base->db->getInsertSQL($rs,$record);
              
                if($sql!='')
                {
                  $ok  = $base->dbquery($sql);
                }
                if($base->db->debug)
                {
                  $base->db->rollbackTrans();
                  //die("DEBUG");
                }
                if($ok)
                {
                  $base->db->commitTrans();

                  //here
                                /*$uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
                        $completeurl  = "$uri"."antrean/updatewaktu";
                        $kode_update  = 1;
                  $data = array (              
                    'kodebooking'   => $kode_booking,                                 'taskid'  => $kode_update,
                    'waktu'     => time(),
                        );
              
                  //echo $completeurl;
                  $data = json_encode($data);

                  $this->myprint_r($data);
                                $su = $this->_send_updatewaktu($completeurl, $this->HashBPJS($base), $data, $base);     
        
                  $save_local_log_jkn = $this->save_log_jkn($base, $kode_booking, $kode_update);  
                  */
                  //die($su); 

                }
                else 
                {
                  $base->db->rollbackTrans();
                }
              }
            }
    }else{
      $message = 'Konfigurasi Tombol Kios Antrian ';
            $code = 201;
    }
        }else{
          $message = 'Jadwal Dokter Tersebut Belum Tersedia, Silahkan Reschedule Tanggal dan Jam Praktek Lainnya ';
          $code = 201;
        }
      } else {
        $message = 'Loket Belum Di Set per Poli !!';
        $code = 201;
      }

      if($record['dsid'] != ''){
              $rs_dsid = $base->dbQuery("SELECT a.* FROM doctor_schedule a WHERE dsid = ".$record['dsid']);
        $jam_mulai_ = @intval($rs_dsid->fields['start_hour']);
        $menit_mulai_ = @intval($rs_dsid->fields['start_minute']);
        $jam_mulai_pelayanan_poli = str_pad($jam_mulai_,2,"0",STR_PAD_LEFT).":".str_pad($menit_mulai_,2,"0",STR_PAD_LEFT);
        $menit_dilayani_per_pasien = @intval($rs_dsid->fields['spare_time']);
  
        $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));
        $waktu_kali = ($menit_dilayani_per_pasien * ($jumlahnya-1));
      }else{

        $jam_mulai_pelayanan_poli = @intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'jam_mulai_pelayanan_poli' "));
        $menit_dilayani_per_pasien = @intval($base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'menit_dilayani_per_pasien' "));

        if($jam_mulai_pelayanan_poli < 0 || $jam_mulai_pelayanan_poli > 24) $jam_mulai_pelayanan_poli = 0;
        if($menit_dilayani_per_pasien < 0 || $menit_dilayani_per_pasien > 60) $menit_dilayani_per_pasien = 0;
        $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));
        $waktu_kali = ($menit_dilayani_per_pasien * ($jumlahnya-1));
      }
      $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai_pelayanan_poli}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

      $nama_dokter = $base->dbGetOne("SELECT 
                                        name_real 
                                      FROM 
                                        emp e 
                                          JOIN person p on e.pid = p.pid 
                                      WHERE 
                                        kd_dpjp = ".$kodedokter);
      
      $sql_kuota = "SELECT 
                      (d.kuota_jkn - (case when 
                            (select 
                              count(count)
                            from 
                              ant_klik_kiostombol 
                            where 
                              did = d.did and 
            no_kartu != '' and
            is_cancel IS NOT TRUE and
                              kd_dokter = e.kd_dpjp and
                              date(create_time) = date('".$tanggalperiksa."')) is null 
                          then 0
                          else 
                            (select 
                              count(count)
                            from 
                              ant_klik_kiostombol 
                            where 
                              did = d.did and 
            no_kartu != '' and 
            is_cancel IS NOT TRUE and
                              kd_dokter = e.kd_dpjp and
                              date(create_time) = date('".$tanggalperiksa."') ) 
                          end )
                      )   as sisa_kuota_jkn,
                      d.kuota_jkn ,
                      ( d.kuota_non_jkn - case when 
                            (select 
                              count(rs.urutan)
                            from 
                              regpatient_sequence rs 
                            where 
                              rs.did = d.did 
            and rs.doc_id = e.pid 
            and (rs.kode_booking_jkn IS NULL OR rs.kode_booking_jkn = '') 
                              and date(rs.reg_date) = date('".$tanggalperiksa."')) 
                              is null 
                          then 0 
                          else 
                            (select 
                              count(rs.urutan)
                            from 
                              regpatient_sequence rs 
                            where 
                              rs.did = d.did and 
            rs.doc_id = e.pid and 
            (rs.kode_booking_jkn IS NULL OR rs.kode_booking_jkn = '') and
                              date(rs.reg_date) = date('".$tanggalperiksa."') )
                            end 
                      )as sisa_kuota_non_jkn,
                      d.kuota_non_jkn 
                    FROM 
                      emp e 
                        join person p on e.pid = p.pid
                        join doctor_dept dd on dd.empid = e.empid 
                        join department d on d.did = dd.did
                    WHERE 
                      kd_dpjp = '{$kodedokter}' and
                      d.bpjs_dept_code = '{$kodepoli}' ";
      $kuota = $base->dbquery($sql_kuota);
      
      $data_ret['nomorantrean']     = $kode_antri."-".$jumlahnya;
      $data_ret['angkaantrean']     = $jumlahnya;
      $data_ret['kodebooking']      = $kode_booking;
      $data_ret['pasienbaru']       = $pasien_baru;
      $data_ret['norm']             = $norm;
      $data_ret['namapoli']         = $did->fields['name_formal'];
      $data_ret['namadokter']       = $nama_dokter;
      $data_ret['estimasidilayani'] = strtotime($est_dilayani)*1000;
      $data_ret['sisakuotajkn']     = @intval($kuota->fields['sisa_kuota_jkn']);
      $data_ret['kuotajkn']         = @intval($kuota->fields['kuota_jkn']);
      $data_ret['sisakuotanonjkn']  = @intval($kuota->fields['sisa_kuota_non_jkn']);
      $data_ret['kuotanonjkn']    = @intval($kuota->fields['kuota_non_jkn']);
      $data_ret['keterangan']       = "Peserta harap 60 menit lebih awal guna pencatatan administrasi";

      $data_meta['message'] = $message;
      $data_meta['code']    = $code;
      if($code == 200){
        $data['response'] = $data_ret;
        
  $data_post_ws['kodebooking']      = $data_ret['kodebooking'];
        $data_post_ws['jenispasien']      = 'JKN';
        $data_post_ws['nomorkartu']       = $nomorkartu;
        $data_post_ws['nik']              = $nik;
        $data_post_ws['nohp']             = $nohp;
        $data_post_ws['kodepoli']         = $kodepoli;
        $data_post_ws['namapoli']         = $data_ret['namapoli'];
        $data_post_ws['pasien_baru']      = '0';
        $data_post_ws['norm']             = $norm;
        $data_post_ws['tanggalperiksa']   = $tanggalperiksa;
        $data_post_ws['kodedokter']       = $kodedokter;
        $data_post_ws['namadokter']       = $nama_dokter;
        $data_post_ws['jampraktek']       = $jampraktek;
        $data_post_ws['jeniskunjungan']   = $jeniskunjungan;
        $data_post_ws['nomorreferensi']   = $nomorreferensi;
        $data_post_ws['nomorantrean']     = $data_ret['nomorantrian'];
  $data_post_ws['angkaantrean']     = $jumlahnya;
  $data_post_ws['estimasidilayani'] = strtotime($est_dilayani)*1000;
  $data_post_ws['sisakuotajkn']     = @intval($kuota->fields['sisa_kuota_jkn']);
  $data_post_ws['kuotajkn']         = @intval($kuota->fields['kuota_jkn']);
  $data_post_ws['sisakuotanonjkn']  = @intval($kuota->fields['sisa_kuota_non_jkn']);
  $data_post_ws['kuotanonjkn']      = @intval($kuota->fields['kuota_non_jkn']);
  $data_post_ws['keterangan']       = $data_ret['keterangan'];

  $data_post_ws = json_encode($data_post_ws);

  $uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
        $completeurl  = "$uri"."/antrean/add";
  $dpw = $this->tambah_antrian($completeurl , $this->HashBPJS($base) , $data_post_ws , $base );

        /*$dpw = json_decode($dpw, true);
        
        if($dpw['metadata']['code'] == '200'){
          $uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
          $completeurl  = "$uri"."antrean/updatewaktu";
          $kode_update  = 1;
          $data_post_up = array (              
            'kodebooking' => $kode_booking,                                 
            'taskid'      => $kode_update,
            'waktu'       => time(),
          );
          
          $data_post_up = json_encode($data_post_up);

          // $su = $this->_send_updatewaktu($completeurl, $this->HashBPJS($base), $data_post_up, $base);              
          $su = json_decode($su, true); 
          if ($su['metadata']['code'] == '200'){
            $save_local_log_jkn = $this->save_log_jkn($base, $kode_booking, $kode_update);                  
          } 
        }
        */
      }
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
  } /*}}}*/

  function tambah_antrian($url , $hashsignature , $data , $base ) /*{{{*/
	{
    $timestmp = time();
    $uid      = $base->dbGetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $ukey     = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

    $session = curl_init($url);
    $arrheader =  array(
      'Content-Type: Application/json',
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: '.$ukey,
      //'Content-length: '.strlen($data)
    );

    /*  $this->myprint_r($url);*/
    //$this->myprint_r($arrheader);
    
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);    
    curl_setopt($session , CURLOPT_CUSTOMREQUEST, "POST");
    curl_setopt($session, CURLOPT_POSTFIELDS,$data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
  
    $response = curl_exec($session);
    if(!$response) {
      return false;
    }

    return $response;
  } /*}}}*/

  function save_log_jkn($base, $kode_booking, $kode_update) /*{{{*/
	{
    $record_log['kode_booking'] = $kode_booking;
    $record_log['status']       = $kode_update;
    if($kode_update == 1){
      $record_log['waktu_tunggu_admisi'] = 'now()';
    } else if($kode_update == 2){
      $record_log['waktu_layan_admisi']  = 'now()';
    }

    $cek_kode_booking   = $base->dbgetone("select 1 from log_waktu_jkn where kode_booking = '".$kode_booking."'");
    if($cek_kode_booking == 1) {
      $sql = "SELECT * FROM log_waktu_jkn WHERE kode_booking = '".$kode_booking."'";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getUpdateSql($rs, $record_log);
      $ok  = $base->dbquery($sql);
    } else {    
      $sql = "SELECT * FROM log_waktu_jkn WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSql($rs,$record_log);  
      $ok = $base->dbquery($sql);
    }

    return $ok;
  } /*}}}*/

  function sub_pasienBaru($base) /*{{{*/
	{
    $check_auth = $this->check_authorization_jkn($base, $return_type);
    //  if($this->S['userdata']->pid == 1) $base->db->debug = true; 
    if($check_auth == false) {
      $base->db->beginTrans();

      $message  = 'OK'; //default
      $code     = 200; //default
      $nomorkartu   = $this->get_var('nomorkartu');
      $nik          = $this->get_var('nik');
      $nomorkk      = $this->get_var('nomorkk');
      $nama         = $this->get_var('nama');
      $jeniskelamin = $this->get_var('jeniskelamin');
      $tanggallahir = $this->get_var('tanggallahir');
      $nohp         = $this->get_var('nohp');
      $alamat       = $this->get_var('alamat');
      $kodeprop     = $this->get_var('kodeprop');
      $namaprop     = $this->get_var('namaprop');
      $kodedati2    = $this->get_var('kodedati2');
      $namadati2    = $this->get_var('namadati2');
      $kodekec      = $this->get_var('kodekec');
      $namakec      = $this->get_var('namakec');
      $kodekel      = $this->get_var('kodekel');
      $namakel      = $this->get_var('namakel');
      $rw           = $this->get_var('rw');
      $rt           = $this->get_var('rt'); 
      
      /*$nomorkartu     = "00012345679";
      $nik            = "3212345678987653";
      $nomorkk        = "3212345678987654";
      $nama           = "sumarsono";
      $jeniskelamin   = "L";
      $tanggallahir   = "1985-03-01";
      $nohp           = "085635228888";
      $alamat         = "alamat yang muncul merupakan alamat lengkap";
      $kodeprop       = "11";
      $namaprop       = "Jawa Barat";
      $kodedati2      = "0120";
      $namadati2      = "Kab. Bandung";
      $kodekec        = "1319";
      $namakec        = "Soreang";
      $kodekel        = "D2105";
      $namakel        = "Cingcin";
      $rw             = "001";
      $rt             = "013";*/

      $nik_ada = $base->dbgetone("select pid from person where pid > 1 AND nat_id_nr = '".$nik."'");
      $nopeg = $base->dbgetone("select nopeg from person where nopeg = '".$nomorkartu."'");
      //echo  strlen($nomorkartu);
      if ((!preg_match('/^[0-9]*$/', $nomorkartu)) || strlen($nomorkartu) <> 13){
        // Error
        $data_meta['code'] = 201;
        $data_meta['message'] = "Format Nomor kartu tidak sesuai";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      } else if((!preg_match('/^[0-9]*$/', $nik)) || strlen($nik) <> 16) {
        // Continue
        $data_meta['code'] = 201;
        $data_meta['message'] = "Format NIK tidak sesuai";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      } else if ( (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggallahir) ) || ( strtotime($tanggallahir) > strtotime('now') ) ) {
        $data_meta['code'] = 201;
        $data_meta['message'] = "tanggal lahir tidak sesuai, atau tanggal lahir lebih dari hari ini";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      } 
      //B: mobile_jknv2_new
      //B: Permintaan custom padang
      else if($nik_ada != '' ) {
        /*
        $data_meta['code'] = 201;
  $data_meta['message'] = "Data peserta sudah pernah di entrikan ";
         */
  $data_ret['norm'] = $nik_ada;
  $data_meta['code'] = 200;
  $data_meta['message'] = "Pasien dengan NIK ".$nik." sudah mempunyai Nomer RM";
  $data['response'] = $data_ret;
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }else{
  $data_meta['code'] = 201;
  $data_meta['message'] = "Data tidak ditemukan, Harap datang ke admisi untuk melengkapi data rekam medis";
  $data['metadata'] = $data_meta;
  die(json_encode($data));
      } 
      //E: Permintaan custom padang
      //E: mobile_jknv2_new
      /*
      else if($nopeg != '' ) {
        $data_meta['code'] = 201;
        $data_meta['message'] = "Data peserta sudah pernah di entrikan !";
        $data['metadata'] = $data_meta;
        die(json_encode($data));
      }
      */
      //$new_pid =    $base->dbgetone("select nextval('person_pid_seq'::regclass)") +10000;
      //$new_pid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1;
              //B: Inpo kang eko disamakan dgn kondisi di bunda
              $is_konsol = $this->is_konsolidasi_mr($base);
                    if($is_konsol=='t')
                    {
                            $new_pid = $this->get_pid_bunda_medik($base,$is_konsol); // Pengkondisian tambahan untuk pasien morula
                    }
                    else
                    {
                            $new_pid = $this->get_pid_bunda_medik($base,'f'); // Pengkondisian tambahan untuk pasien morula
        }
        //E: Inpo kang eko disamakan dgn kondisi di bunda

      $record['pid']            = $new_pid;                   
      $record['nopeg']          = $nomorkartu;
      $record['ifirm_id']       = $base->dbgetone("select ifirm_id from insurance_firm if2 where ifirm_code = 'BPJS' limit 1") == '' ? 7287 :   $base->dbgetone("select ifirm_id from insurance_firm if2 where ifirm_code = 'BPJS' limit 1");
      $record['nat_id_nr']      = $nik;
      $record['other_id_nr']    = $nomorkk;
      $record['name_real']      = $nama;
      $record['sex']            = $jeniskelamin == 'L' ? 'm' : 'f';
      $record['date_birth']     = $tanggallahir;
      $record['mobile_nr1']     = $nohp;
      $record['addr_str1']      = $alamat;
      //$record['']             = $kodeprop;
      $record['addr_province']  = $namaprop;
      //$record['']             = $kodedati2;
      $record['kabupaten']      = $namadati2;
      //$record['']             = $kodekec;
      $record['kecamatan']      = $namakec;
      //$record['']             = $kodekel;
      $record['kelurahan']      = $namakel;
      $record['rw']             = $rw;
      $record['rt']             = $rt;
      
      $sql = "SELECT * FROM person WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);

      if($sql!='')
      {
        $ok  = $base->dbquery($sql);
      }
      if($base->db->debug)
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }
      if($ok)
      {
        $base->db->commitTrans();
        //$new_pid =    $base->dbgetone("select currval('person_pid_seq'::regclass)") + 10000;

        $data_ret['norm'] = $new_pid;
        
        $data_meta['message'] = "Harap datang ke admisi untuk melengkapi data rekam medis";
        $data_meta['code'] = $code;
        if($code == 200)
            $data['response'] = $data_ret;
        $data['metadata'] = $data_meta;
        die(json_encode($data));

      }
      else 
      {
        $base->db->rollbackTrans();
        $data_meta['code'] = 201;
        $data_meta['message'] = "Gagal simpan data";
        $data['metadata'] = $data_meta;
        die(json_encode($data));  
      }
    }
  }  /*}}}*/

  function _send_updatewaktu($url , $hashsignature , $data , $base ) /*{{{*/
	{
    $timestmp   = time();
    $uid        = $base->dbGetOne("select data from configs_rs where confname='user_jkn_bpjs'");
   $ukey        = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

    $session = curl_init($url);
    $arrheader =   array(
      //'Content-Type: Application/json',
     'Content-Type: Application/x-www-form-urlencoded',
     'Accept: application/json',
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: '.$ukey,
      //'Content-length: '.strlen($data)
    );
    
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);    
    //curl_setopt($session , CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt ( $session, CURLOPT_POST, true );
    curl_setopt($session, CURLOPT_POSTFIELDS,$data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);

    //$debug = curl_error($session);
    //echo $debug;

    if(!$response) {
      return false;
    }

    return $response;
  } /*}}}*/

  //mobile_jknv2_new //ganti function
  function sub_getBatalAntrean_oldpadang($base) /*{{{*/
	{
    $check_auth = $this->check_authorization_jkn($base, $return_type);
    // $check_auth = false;
    if($check_auth == false) {
      // $base->db->beginTrans();

      $message  = 'OK'; //default
      $code     = 200; //default
      $kodebooking  = $this->get_var('kodebooking');
      $keterangan   = $this->get_var('keterangan');
    
      if($kodebooking != ''){
        $sql = "SELECT 
                  kode_booking_jkn
                FROM 
                  ant_klik_kiostombol 
                WHERE 
                  kode_booking_jkn = '".$kodebooking."'";

        //$sql = "SELECT datname FROM pg_database offset 1";
        $rs   = $base->dbquery($sql);
        
        /*$data_meta['message'] = $rs->fields['datname'];
        $data['metadata'] = $data_meta;
        die(json_encode($data));*/

        if($rs->EOF){
          $code     = 201;
          $message  = "Antrean tidak ditemukan " ;
        } else {
          $cek_layani  = $base->dbgetone("SELECT
                                            kode_booking_jkn
                                          FROM
                                            regpatient
                                          WHERE
                                            kode_booking_jkn = '".$kodebooking."'");
          if($cek_layani != ''){
            $data_meta['code'] = 201;
            $data_meta['message'] = 'Pasien Sudah Dilayani, Antrean Tidak dapat dibatalkan ';
            $data['metadata'] = $data_meta;
            die(json_encode($data));    
          }
        
          $cek_tbtl  = $base->dbgetone("SELECT
                                          kode_booking_jkn
                                        FROM
                                          ant_klik_kiostombol
                                        WHERE
                                          is_cancel = 't' AND
                                          kode_booking_jkn = '".$kodebooking."'");
          if($cek_tbtl != ''){
            $data_meta['code'] = 201;
            $data_meta['message'] = 'Antrean Tidak ditemukan atau sudah dibatalkan ';
            $data['metadata'] = $data_meta;
            die(json_encode($data));    
          }

          $sql = "UPDATE 
                    ant_klik_kiostombol 
                  SET 
                    keterangan = '".$keterangan."' , 
                    is_cancel = 't'
                  WHERE
                    kode_booking_jkn = '".$kodebooking."'
                  ";  
          $rs   = $base->dbquery($sql);

          $code     = 200;
          $message  = "OK";   
        }
      } else {
        $code     = 201;
        $message  = "kode booking tidak diisi";
      }

      $data_meta['code'] = $code;
      $data_meta['message'] = $message;
      $data['metadata'] = $data_meta;
      die(json_encode($data));    
    }
  } /*}}}*/

  //mobile_jknv2_new //ganti function
  function sub_getCheckIn_oldpadang($base) /*{{{*/
	{
    $check_auth = $this->check_authorization_jkn($base, $return_type);
    
    if($check_auth == false) {
      $base->db->beginTrans();
      
      $message  = 'OK'; //default
      $code     = 200; //default
      $kodebooking  = $this->get_var('kodebooking');
      $waktu    = $this->get_var('waktu');
    
      if($kodebooking != ''){
        $sql = "SELECT 
                  * 
                FROM 
                  ant_klik_kiostombol 
                WHERE is_cancel IS NOT TRUE and
                  kode_booking_jkn = '".$kodebooking."'";
        $rs   = $base->dbquery($sql);
        $waktu = date('d-m-y h:i', $waktu);   
      
        //if($rs->fields['kode_booking_jkn'] == '')
        if(1==1)
        {
          /*
          $code     = 201;
                $message  = "tidak ada data dengan kode booking tersebut";
                */
        } else {
          $sql = "UPDATE 
                    ant_klik_kiostombol 
                  SET 
                    checkin_time = '".$waktu."' , 
                    is_checkin = 't'
                  WHERE
                    kode_booking_jkn = '".$kodebooking."'
                  ";  
          $rs   = $base->dbquery($sql);
          
          if($rs){  
            $base->db->commitTrans();
            $code     = 200;
            $message  = "ok";   
          } else {
            $code = 201;
            $message = "gagal update waktu checkin";
          }
        }       
      } else {
        $code     = 201;
        $message  = "kode booking tidak diisi";
      }

      $data_meta['code'] = $code;
      $data_meta['message'] = $message;
      $data['metadata'] = $data_meta;
      die(json_encode($data));    
    }
  } /*}}}*/

  function _insert_update_jkn_ok($base,$poid,$terlaksana=0,$type,$data_send,$userid,$status) /*{{{*/
  {
    $record['poid'] = $poid;
    $record['status_terlaksana'] = $terlaksana;
    $record['activity'] = $type;
    $record['data_send'] = $data_send;

    if($status == 200){ //Jika berhasill kirim ke cloud
      $record['status_kirim'] = 't';
      $record['status_time'] = 'NOW()';
      $record['status_by'] = $userid;
    }else{ //Jika tidak berhasil kirim ke cloud
      $record['status_kirim'] = 'f';
      $record['status_time'] = NULL;
      $record['status_by'] = NULL;
    }

    $cek_dah_ada = $base->dbGetOne("SELECT poid FROM perjanjian_operasi_jkn WHERE poid = ".$poid);
    if($cek_dah_ada == ''){
      $rs = $base->dbQuery("SELECT * FROM perjanjian_operasi_jkn WHERE 1=2 ");
      $sql  = $base->db->getInsertSQL($rs,$record);
    }
    else{
      $rs = $base->dbQuery("SELECT * FROM perjanjian_operasi_jkn WHERE poid = ".$record['poid']);
      $sql  = $base->db->getUpdateSQL($rs,$record);
    }

    return $base->dbQuery($sql);
  } /*}}}*/

  function sub_send_jkn_ok($base,$type='',$id='',$regpid='') /*{{{*/
  {
    unset($rec);
    unset($rec_update);
    unset($data);
    $conf_base_url = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'base_url_cloud_jkn_mobile'");
    $url_insert = $conf_base_url."/sync/operasi/insert_operasi";
    if($this->S['userdata']->pid != ''){
      $userid = $this->S['userdata']->pid;
    } else $userid = -9999;

    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' ");

    if($type == 'tambah_janji' || $type == 'edit_janji'){
        
      $rs = $base->dbQuery("SELECT a.*,b.bpjs_dept_code,b.name_formal,c.tdkname 
                            FROM perjanjian_operasi a 
                              JOIN department b ON (a.did = b.did)
                              JOIN or_tindakan c ON (c.otdkid = a.otdkid)
                            WHERE a.poid = ".$id);

      if($rs->fields['is_bpjs'] == 't' && $rs->fields['did'] <> 5 && $rs->fields['bpjs_dept_code'] <> ''){
        //B: kirim ke cloud
        $data['pid'] = $rs->fields['pid'];
        $data['no_kartu'] = $rs->fields['no_kartu_bpjs'];
        $data['kd_poli'] = $rs->fields['bpjs_dept_code'];
        $data['nama_poli'] = $rs->fields['name_formal'];
        $data['kd_booking'] = $rs->fields['kode_booking'];
        $data['tgl_operasi'] = date('d-m-Y',strtotime($rs->fields['tgl_operasi']))." ".$rs->fields['jam_operasi'].":00";
        $data['jenis_tindakan'] = $rs->fields['tdkname'];
        $data['terlaksana'] = 0; // belum terlaksana
        $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud
        //E: kirim ke cloud
        
        //B: Masukin ke tbl monitoring pengiriman
        $ok = $this->_insert_update_jkn_ok($base,$id,$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
        //E: Masukin ke tbl monitoring pengiriman

        return $ok;
      }
    }
    elseif($type == 'hapus_janji'){
      $cek_poid = $base->dbGetone("SELECT poid FROM perjanjian_operasi_jkn WHERE poid = ".$id);
      if($cek_poid){
        $rs = $base->dbQuery("SELECT a.*,b.bpjs_dept_code,b.name_formal,c.tdkname 
                              FROM perjanjian_operasi_backup a 
                                JOIN department b ON (a.did = b.did)
                                JOIN or_tindakan c ON (c.otdkid = a.otdkid)
                              WHERE a.poid = ".$id);

        //B: kirim ke cloud
        $data['pid'] = $rs->fields['pid'];
        $data['no_kartu'] = $rs->fields['no_kartu_bpjs'];
        $data['kd_poli'] = $rs->fields['bpjs_dept_code'];
        $data['nama_poli'] = $rs->fields['name_formal'];
        $data['kd_booking'] = $rs->fields['kode_booking'];
        $data['tgl_operasi'] = date('d-m-Y',strtotime($rs->fields['tgl_operasi']))." ".$rs->fields['jam_operasi'].":00";
        $data['jenis_tindakan'] = $rs->fields['tdkname'];
        $data['terlaksana'] = 2; // tidak terlaksana
        $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud
        //E: kirim ke cloud

        //B: Masukin ke tbl monitoring pengiriman
        $ok = $this->_insert_update_jkn_ok($base,$id,$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
        //E: Masukin ke tbl monitoring pengiriman
    
        return $ok;
      }
    }
    elseif($type == 'link_regis'){
      if($id != '' && $regpid != ''){
        $cek = $base->dbQuery("SELECT * FROM perjanjian_operasi_jkn WHERE poid = ".$id." AND status_terlaksana = 0 ");
        if($cek->fields['pojid'] != ''){ //Jika ada, berarti awalnya memang perjanjian operasi BPJS
          $rs = $base->dbQuery("SELECT a.*,COALESCE(e.bpjs_dept_code,b.bpjs_dept_code) as bpjs_dept_code
                                  ,COALESCE(e.name_formal,b.name_formal) as name_formal,c.tdkname ,d.ifirm_id,d.is_inpatient
                                FROM perjanjian_operasi a 
                                  JOIN department b ON (a.did = b.did)
                                  JOIN or_tindakan c ON (c.otdkid = a.otdkid)
                                  JOIN regpatient d ON (d.regpid = a.regpid)
                                  JOIN department e ON (d.current_dept_nr = e.did)
                                WHERE a.poid = ".$id);
          //Cek jika ketika di klik "Link Registrasi", apakah registrasinya adalah rawat inap atau bukan BPJS, 
          //jika ya, sesuai inpo dari mang opan, maka kirim status terlaksanan "1" (terlaksana) ke cloud
          if($rs->fields['bpjs_dept_code'] != '' && ($rs->fields['ifirm_id'] != $ifirm_bpjs || $rs->fields['is_inpatient'] == 't')){
            //B: kirim ke cloud
            $data['pid'] = $rs->fields['pid'];
            $data['no_kartu'] = $rs->fields['no_kartu_bpjs'];
            $data['kd_poli'] = $rs->fields['bpjs_dept_code'];
            $data['nama_poli'] = $rs->fields['name_formal'];
            $data['kd_booking'] = $rs->fields['kode_booking'];
            $data['tgl_operasi'] = date('d-m-Y',strtotime($rs->fields['tgl_operasi']))." ".$rs->fields['jam_operasi'].":00";
            $data['jenis_tindakan'] = $rs->fields['tdkname'];
            $data['terlaksana'] = 1; // terlaksana
            $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud
            //E: kirim ke cloud

            //B: Masukin ke tbl monitoring pengiriman
            $ok = $this->_insert_update_jkn_ok($base,$id,$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
            //E: Masukin ke tbl monitoring pengiriman

            return $ok;
          }
        }
      }
    }
    elseif($type == 'edit_penjamin' || $type == 'tambah_tindakan' || $type == 'tambah_tindakan_janji' || $type == 'hapus_tindakan'){
      if($regpid != ''){
        $sql_ok = "SELECT a.*, b.ooid as is_order,c.ooid as is_tdk_asli, d.poid as is_janjian
                    , e.poid as is_jkn,d.is_bpjs,e.status_terlaksana
                    ,(CASE WHEN g.bpjs_dept_code IS NOT NULL AND g.bpjs_dept_code <> '' THEN g.bpjs_dept_code ELSE f.bpjs_dept_code END) as bpjs_dept_code
                    ,(CASE WHEN g.bpjs_dept_code IS NOT NULL AND g.bpjs_dept_code <> '' THEN g.name_formal ELSE f.name_formal END) as name_formal
                    ,d.no_kartu_bpjs,d.kode_booking,d.tgl_operasi,d.jam_operasi,c.tdkname as tdkname_asli,h.tdkname as tdkname_janji
                    ,b.tgl_operasi as tgl_operasi_asli
                  FROM regpatient a
                    LEFT JOIN or_order b ON (a.regpid = b.regpid)
                    LEFT JOIN (
                      SELECT xx.tdkname,yy.ooid 
                      FROM or_tindakan xx 
                        JOIN or_order_tdk yy ON (xx.otdkid = yy.otdkid)
                      WHERE yy.ootid IN (
                        SELECT MIN(aa.ootid) as ootid
                        FROM or_order_tdk aa
                        JOIN or_order bb ON (aa.ooid = bb.ooid)
                        WHERE bb.regpid = {$regpid}
                      )
                    ) c ON (c.ooid = b.ooid)
                    LEFT JOIN perjanjian_operasi d ON (a.regpid = d.regpid)
                    LEFT JOIN perjanjian_operasi_jkn e ON (e.poid = d.poid)
                    LEFT JOIN department f ON (d.did = f.did)
                    JOIN department g ON (a.current_dept_nr = g.did)
                    LEFT JOIN or_tindakan h ON (d.otdkid = h.otdkid)
                  WHERE a.regpid = ".$regpid;
        $rs_ok = $base->dbQuery($sql_ok);
        
        if($rs_ok->fields['ifirm_id'] != $ifirm_bpjs){ //jika di edit penjamin ke tidak BPJS
          //B: Jika Sebelumnya Ada Perjanjian Operasi BPJS dan status terlaksana nya masih 0 atau 2
          if($rs_ok->fields['is_jkn'] != '' && $rs_ok->fields['status_terlaksana'] != 1){
            //B: kirim ke cloud
            $data['pid'] = $rs_ok->fields['pid'];
            $data['no_kartu'] = $rs_ok->fields['no_kartu_bpjs'];
            $data['kd_poli'] = $rs_ok->fields['bpjs_dept_code'];
            $data['nama_poli'] = $rs_ok->fields['name_formal'];
            $data['kd_booking'] = $rs_ok->fields['kode_booking'];
            $data['tgl_operasi'] = date('d-m-Y',strtotime($rs_ok->fields['tgl_operasi']))." ".$rs_ok->fields['jam_operasi'].":00";
            $data['jenis_tindakan'] = ($rs_ok->fields['tdkname_asli'] != '') ? $rs_ok->fields['tdkname_asli'] : $rs_ok->fields['tdkname_janji'] ;
            $data['terlaksana'] = 1; // terlaksana
            $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud
            //E: kirim ke cloud

            //B: Masukin ke tbl monitoring pengiriman
            $ok = $this->_insert_update_jkn_ok($base,$rs_ok->fields['is_jkn'],$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
            //E: Masukin ke tbl monitoring pengiriman

            return $ok;
          }
          //E: Jika Sebelumnya Ada Perjanjian Operasi BPJS dan status terlaksana nya masin 0 atau 2
        }
        elseif($rs_ok->fields['ifirm_id'] == $ifirm_bpjs){ //jika di edit penjamin ke BPJS
          if($rs_ok->fields['is_jkn'] != ''){ //jika sudah ada perjanjian operasi BPJS
            //B: kirim ke cloud
            $data['pid']        = $rs_ok->fields['pid'];
            $data['no_kartu']   = ($rs_ok->fields['nopeg']!='')?$rs_ok->fields['nopeg']:$rs_ok->fields['no_kartu_bpjs'];
            $data['kd_poli']    = $rs_ok->fields['bpjs_dept_code'];
            $data['nama_poli']  = $rs_ok->fields['name_formal'];
            $data['kd_booking'] = $rs_ok->fields['kode_booking'];
            //jika sudah ada tindakan dan status terlaksana belum/tidak terlaksana
            if($rs_ok->fields['is_tdk_asli'] != '' && $rs_ok->fields['status_terlaksana'] != 1){
              $data['tgl_operasi'] = date('d-m-Y H:i:s',strtotime($rs_ok->fields['tgl_operasi_asli']));
              $data['jenis_tindakan'] = $rs_ok->fields['tdkname_asli'];
              $data['terlaksana'] = 1; // terlaksana
              $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud

              //B: Masukin ke tbl monitoring pengiriman
              $ok = $this->_insert_update_jkn_ok($base,$rs_ok->fields['is_jkn'],$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
              //E: Masukin ke tbl monitoring pengiriman
          
              return $ok;
            }
            //jika belum ada tindakan dan status terlaksana bukan "belum terlaksana"
            elseif($rs_ok->fields['is_tdk_asli'] == '' && $rs_ok->fields['status_terlaksana'] != 0){
              $data['tgl_operasi'] = date('d-m-Y',strtotime($rs_ok->fields['tgl_operasi']))." ".$rs_ok->fields['jam_operasi'].":00";
              $data['jenis_tindakan'] = $rs_ok->fields['tdkname_janji'] ;
              $data['terlaksana'] = 0; // belum terlaksana
              $response = json_decode($this->_send_request_jkn($base,$url_insert,$data)); // kirim data ke cloud

              //B: Masukin ke tbl monitoring pengiriman
              $ok = $this->_insert_update_jkn_ok($base,$rs_ok->fields['is_jkn'],$data['terlaksana'],$type,serialize($data),$userid,$response->metadata->status);
              //E: Masukin ke tbl monitoring pengiriman

              return $ok;
            }
            //E: kirim ke cloud
          }
        }
      }
    }

    return true;
  } /*}}}*/

  function sub_send_operasi($base) /*{{{*/
  {
    //$base->db->debug = true;
    $ok = false;
    $conf_base_url = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'base_url_cloud_jkn_mobile'");
    $url = $conf_base_url."/sync/operasi/insert_operasi";
    $ifirm_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs' ");
    $rs_tdk = $base->dbQuery("SELECT a.tdkname,e.pojid
                              FROM or_tindakan a
                                JOIN or_order_tdk b ON (a.otdkid = b.otdkid)
                                JOIN or_order c ON (b.ooid = c.ooid)
                                JOIN perjanjian_operasi d ON (c.regpid = d.regpid)
                                JOIN (
                                  SELECT pojid,poid 
                                  FROM perjanjian_operasi_jkn 
                                  WHERE status_kirim IS NOT TRUE
                                  ORDER BY pojid ASC LIMIT 10
                                ) e ON (d.poid = e.poid)
                              ORDER BY b.ootid DESC");
    while(!$rs_tdk->EOF){
      $data_tdk[$rs_tdk->fields['pojid']] = $rs_tdk->fields['tdkname'];
      $rs_tdk->moveNext();
    }
    
    $sql = "SELECT a.*
              ,COALESCE(b.pid,c.pid) as pid
              ,b.no_kartu_bpjs as no_kartu_bpjs_janji
              ,c.no_kartu_bpjs as no_kartu_bpjs_backup
              ,d.nopeg,d.ifirm_id
              ,e.bpjs_dept_code as bpjs_dept_code_janji,f.bpjs_dept_code as bpjs_dept_code_regis
              ,e.name_formal as name_formal_janji, f.name_formal as name_formal_regis
              ,COALESCE(b.kode_booking,c.kode_booking) as kode_booking
              ,(COALESCE(b.tgl_operasi,c.tgl_operasi)||' '||COALESCE(b.jam_operasi,c.jam_operasi)) as tgl_janji
              ,g.tgl_operasi as tgl_regis,h.tdkname
            FROM perjanjian_operasi_jkn a
              LEFT JOIN perjanjian_operasi b ON (a.poid = b.poid AND a.status_terlaksana IN (0,1))
              LEFT JOIN perjanjian_operasi_backup c ON (a.poid = c.poid AND a.status_terlaksana = 2)
              LEFT JOIN regpatient d ON (d.regpid = b.regpid)
              LEFT JOIN department e ON (e.did = COALESCE(b.did,c.did))
              LEFT JOIN department f ON (d.current_dept_nr = f.did)
              LEFT JOIN or_order g ON (d.regpid = g.regpid)
              LEFT JOIN or_tindakan h ON (h.otdkid = COALESCE(b.otdkid,c.otdkid))
            WHERE a.status_kirim IS NOT TRUE
            ORDER BY a.pojid ASC LIMIT 10";
    $rs = $base->dbQuery($sql);
    
    while(!$rs->EOF){
      //B: kirim ke cloud
      $data['pid'] = $rs->fields['pid'];
      
      if($rs->fields['status_terlaksana'] == 0){
        $data['no_kartu'] = $rs->fields['no_kartu_bpjs_janji'];
        $data['kd_poli'] = $rs->fields['bpjs_dept_code_janji'];
        $data['nama_poli'] = $rs->fields['name_formal_janji'];
        $data['tgl_operasi'] = date('d-m-Y H:i:s',strtotime($rs->fields['tgl_janji']));
        $data['jenis_tindakan'] = $rs->fields['tdkname'];
      }
      elseif($rs->fields['status_terlaksana'] == 1){
        $nokartu = $dept = $dept_name = $tgl_op = $tdk_op = '';

        if($rs->fields['ifirm_id'] == $ifirm_bpjs) $nokartu = ($rs->fields['nopeg'])?$rs->fields['nopeg']:$rs->fields['no_kartu_bpjs_janji'];
        else $nokartu = $rs->fields['no_kartu_bpjs_janji'];

        $dept = ($rs->fields['bpjs_dept_code_regis']) ? $rs->fields['bpjs_dept_code_regis'] : $rs->fields['bpjs_dept_code_janji'];
        $dept_name = ($rs->fields['bpjs_dept_code_regis']) ? $rs->fields['name_formal_regis'] : $rs->fields['name_formal_janji'];
        $tgl_op = ($rs->fields['tgl_regis']) ? date('d-m-Y H:i:s',strtotime($rs->fields['tgl_regis'])) : date('d-m-Y H:i:s',strtotime($rs->fields['tgl_janji']));
        $tdk_op = ($data_tdk[$rs->fields['pojid']]) ? $data_tdk[$rs->fields['pojid']] : $rs->fields['tdkname'];
        $data['no_kartu'] = $nokartu;
        $data['kd_poli'] = $dept;
        $data['nama_poli'] = $dept_name;
        $data['tgl_operasi'] = $tgl_op;
        $data['jenis_tindakan'] = $tdk_op;
      }
      elseif($rs->fields['status_terlaksana'] == 2){
        $data['no_kartu'] = $rs->fields['no_kartu_bpjs_backup'];
        $data['kd_poli'] = $rs->fields['bpjs_dept_code_janji'];
        $data['nama_poli'] = $rs->fields['name_formal_janji'];
        $data['tgl_operasi'] = date('d-m-Y H:i:s',strtotime($rs->fields['tgl_janji']));
        $data['jenis_tindakan'] = $rs->fields['tdkname'];
      }
      $data['kd_booking'] = $rs->fields['kode_booking'];
      $data['terlaksana'] = $rs->fields['status_terlaksana'];
      $response = json_decode($this->_send_request_jkn($base,$url,$data)); // kirim data ke cloud
      //E: kirim ke cloud

      //B: Masukin ke tbl monitoring pengiriman
      $ok = $this->_insert_update_jkn_ok($base,$rs->fields['poid'],$data['terlaksana'],'CRONTAB',serialize($data),'-9999',$response->metadata->status);
      //E: Masukin ke tbl monitoring pengiriman

      echo "pojid=".$rs->fields['pojid'];
      echo $this->myprint_r($response->metadata);
      $rs->moveNext();
    }

    die('CRONTAB');
  } /*}}}*/

  function _decripsi_respon_bpjs($uid, $pas, $data, $times) /*{{{*/
  {
    $session = curl_init('http://localhost:8301');
    $key = $uid . $pas . $times;
    $datakirim = array(
      'key' => $key,
      'text' => $data,
    );
    $arrheader = array(
      'Accept: application/xml'
    );
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session, CURLOPT_POST, 1);
    curl_setopt($session, CURLOPT_POSTFIELDS, json_encode($datakirim));
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($session);
    //myprint_r(json_decode($response,true));
    return json_decode($response, true);
  } /*}}}*/

  //start jkn v2.1
  function sub_refrensi_poli($base) /*{{{*/
	{
    $tpl  = $base->_get_tpl('bpjs/refrensi_poli_bpjs.html');
    $tpl->defineDynamicBlock('row');

    $uid  = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $pas  =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");
    $completeurl  = "$uri"."ref/poli";
    $timestmp       = time();
    $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);
    $response = json_decode($response, true);
    
    if ($response['metadata']['code'] == '1')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    
    $mylist = $response['response'];
    $no = 1;

    if(is_array($mylist)){
      foreach ($mylist as $i => $data ){
        $tpl->assignDynamic('row',array(
          'VNO'       => $no++,
          'VNM_POLI'  => $mylist[$i]['nmpoli'],
          'VNM_SUBS'  => $mylist[$i]['nmsubspesialis'],
          'VKD_SUBS'  => $mylist[$i]['kdsubspesialis'],
          'VKD_POLI'  => $mylist[$i]['kdpoli'],
        ));
        $tpl->parseConcatDynamic('row');
      }
    }else{
      $tpl->assign('row','<tr><td colspan="10" align="center">Tidak Ada Data</td></tr>');
    }


    $this->tpl = $tpl;
  }  /*}}}*/

  function sub_refrensi_data_dokter($base) /*{{{*/
	{
    $tpl  = $base->_get_tpl('bpjs/refrensi_dokter_bpjs.html');
    $tpl->defineDynamicBlock('row');
  
    $uid  = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $pas  = $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");
    
    $completeurl  = "$uri"."ref/dokter";
    $timestmp     = time();
    $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);
    
    $response = json_decode($response, true);

    if ($response['metadata']['code'] == '1')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }
    
    $mylist = $response['response'];
    $no = 1;
    
    if(is_array($mylist)) {
      foreach($mylist as $k => $v){
        $v['namadokter'] = str_replace("'","",$v['namadokter']);
        $sql_dpjp .= ($sql_dpjp != '') ? " union " : "";
        $sql_dpjp .= "select '{$v['namadokter']}' as nm_dpjp, '{$v['kodedokter']}' as kd_dpjp";
      }

      $sql_dpjp  = "SELECT *
                    FROM (
                      $sql_dpjp
                    ) dpjp
                    ORDER BY dpjp.nm_dpjp";
      $rs_dpjp = $base->dbQuery($sql_dpjp);
      
      while(!$rs_dpjp->EOF) {
        $tpl->assignDynamic('row',array(
          'VNO'         => $no++,
          'VNM_DOKTER'  => $rs_dpjp->fields['nm_dpjp'],
          'VKD_DOKTER'  => $rs_dpjp->fields['kd_dpjp'],
         ));
        $tpl->parseConcatDynamic('row');
        
        $rs_dpjp->moveNext();
      }
    } else {
      $tpl->assign('row','');
    }
    $this->tpl = $tpl;
  }  /*}}}*/

  function sub_refrensi_jadwal_dokter($base) /*{{{*/
	{
    $method   = $this->get_var('method'); 
    $cari     = trim($this->get_var('cari'));
    $poli     = $this->get_var('poli', 'INT');        
    $tanggal  = $this->get_var('tanggal', '10-11-2021');   
    $tanggal  = explode("-",$tanggal);
    $tanggal  = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];     
    
    $uid  = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $completeurl  = "$uri"."jadwaldokter/kodepoli/".$poli."/tanggal/".$tanggal;

    $timestmp = time();
    // $this->myprint_r($completeurl);
    $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);

    // $this->myprint_r($response);

    //$this->myprint_r($completeurl);
  } /*}}}*/

  function sub_report_list_waktu($base) /*{{{*/
	{

                $tpl = $base->_get_tpl('bpjs/report_list_waktu.html');
                $dp  = new dateparse;
                $tpl->defineDynamicBlock('row');

                $kodebooking    = $this->get_var('kodebooking');

                $tpl->assign(array(
                        'kodebooking' => $kodebooking,
                ));

                $uid            = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
                $ukey        = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

                $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
                //$uri          = "https://apijkn-dev.bpjs-kesehatan.go.id/antreanrs_dev/";
                $pas            =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");

                $url    = "$uri"."antrean/getlisttask";

                $timestmp       = time();
                //$this->myprint_r($url);
                //$response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);

                $data = array (
                                'kodebooking'   => $kodebooking,
                        );
                //$this->myprint_r($data);
                $data = json_encode($data);
                $session = curl_init($url);

                $arrheader =   array(
                                        'Content-Type: Application/x-www-form-urlencoded',
                                        'X-cons-id: '.$uid,
                                        'X-timestamp: '.$timestmp,
                                        'X-signature: '.$this->HashBPJS($base),
                                        'user_key: '.$ukey,
                                );

                //$this->myprint_r($arrheader);
                curl_setopt($session, CURLOPT_VERBOSE, 0);
                curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
                curl_setopt($session, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($session, CURLOPT_POSTFIELDS,$data);
                curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

                $response = curl_exec($session);

                $response = json_decode($response, true);

                //$this->myprint_r($response);

                if ($response['metadata']['code'] == '200')
                {
                        $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
                        if ($response['response'] == '')
                        {
                                die('encryp gagal');
                        }


                        $mylist = $response['response'];
      $no = 0;
      foreach ($mylist as $i => $data ){
        $no++;
                                $tpl->assignDynamic('row',array(
                                        'VNO'                   => $no,
                                        'VWAKTURS'              => $mylist[$i]['wakturs'],
                                        'VWAKTU'                => $mylist[$i]['waktu'],
                                        'VNMTASK'               => $mylist[$i]['taskname'],
                                        'VIDTASK'               => $mylist[$i]['taskid'],
                                        'VKDBOOKING'            => $mylist[$i]['kodebooking'],
                                ));
                        $tpl->parseConcatDynamic('row');
      }

      if($no == 0){
        $tpl->assign('row', '<td colspan="6" align="center">Data Tidak DItemukan</td>');
      }
                } else {
                        $tpl->assign('row', '<td colspan="6" align="center">Data Tidak DItemukan</td>');
                }

                $this->tpl = $tpl;
        } /*}}}*/

  function sub_refrensi_dokter($base) /*{{{*/
	{
    $tpl = $base->_get_tpl('bpjs/refrensi_dokter.html');
    $dp  = new dateparse;
    $tpl->defineDynamicBlock('row');

    $tanggal      = $this->get_var('tanggal',date('d-m-Y'));    
    $departmen    = $base->dbQuery("SELECT name_formal, bpjs_dept_code FROM department where bpjs_dept_code != '' ORDER BY name_formal ");
    $cb_departmen = $departmen->getMenu2('poli', $this->get_var('poli'),true, false, 0, 'class="textbox" id="combobox"');

    $tpl->assign(array(
      'tanggal' => $tanggal,
      'cb_dept' => $cb_departmen,
    )); 
    
    $method = $this->get_var('method');
    $cari   = $this->get_var('doSearch');
    $poli   = $this->get_var('poli', 'INT');
    $tanggal  = $this->get_var('tanggal', '10-11-2021');
    $tanggal  = explode("-",$tanggal);
    $tanggal  = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];

    $uid  = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $pas  =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");

    $completeurl  = "$uri"."jadwaldokter/kodepoli/".$poli."/tanggal/".$tanggal;
    $timestmp     = time();
    //$this->myprint_r($completeurl);
    
    if(empty($this->P)) {
      $tpl->assign("row","<tr><td colspan='12' align='center' style='color:red;'>Silakan klik <i>button</i> <b>'Cari'</b> untuk menampilkan data.</td></tr>");
    } else {
      $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);
      $response = json_decode($response, true);

      // $this->myprint_r($response);
      if ($response['metadata']['code'] == '200')
      {
        if($response['response'] != '') {
          $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
          if ($response['response'] == '')
          {
            die('encryp gagal');
          }
        }
      }

      if ($response['metadata']['code'] != '200'){
        $tpl->assign("row","<tr><td colspan='12' align='center' style='color:red;'>Response from WS BPJS : [".$response['metadata']['code']."] ".$response['metadata']['message']."</td></tr>");
      } else {
        $mylist = $response['response'];
        $no = 1;

        foreach ($mylist as $i => $data ){
          $tpl->assignDynamic('row',array(
            'VNO'         => $no++,
            'VKD_SUBS'    => $mylist[$i]['kodesubspesialis'],
            'VHARI'       => $mylist[$i]['hari'],
            'VKAPASITAS'  => $mylist[$i]['kapasitaspasien'],
            'VLIBUR'      => $mylist[$i]['libur'],
            'VNAMA_HARI'  => $mylist[$i]['namahari'],
            'VJADWAL'     => $mylist[$i]['jadwal'],
            'VNM_SUBS'    => $mylist[$i]['namasubspesialis'],
            'VNM_DOKTER'  => $mylist[$i]['namadokter'],
            'VKD_POLI'    => $mylist[$i]['kodepoli'],
            'VNM_POLI'    => $mylist[$i]['namapoli'],
            'VKD_DOKTER'  => $mylist[$i]['kodedokter'],
          ));
          $tpl->parseConcatDynamic('row');
        }
      }
    }
    
    $this->tpl = $tpl;
  } /*}}}*/

  //mobile_jknv2_new (revisi fungsi ini)
  function sub_report_dashboard_bulan($base) /*{{{*/
	{

                $tpl = $base->_get_tpl('bpjs/report_dashboard_bulan.html');
                $dp  = new dateparse;
                $tpl->defineDynamicBlock('row');

                        $waktu          = $this->get_var('waktu');
                $dp= new dateparse;
                $m = $this->get_var('m',date('m'));
                $y = $this->get_var('y',date('Y'));

                $tpl->assign(array(
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'MONTHS' => $dp->get_combo_option_month_long($m),
                        'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
                        'waktu_1' => $waktu == 'rs' ? 'selected' : '',
                        'waktu_2' => $waktu == 'server' ? 'selected' : '',
                ));

                $uid            = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
                $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
                $pas            =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");

                $completeurl    = "$uri"."dashboard/waktutunggu/bulan/".$m."/tahun/".$y."/waktu/".$waktu;

                $timestmp       = time();
                //$this->myprint_r($completeurl);
                $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);
                $response = json_decode($response, true);

                //$this->myprint_r($response);

                if ($response['metadata']['code'] == '200')
                {
                        /*$response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
                        if ($response['response'] == '')
                        {
                                die('encryp gagal');
                        }*/

                        $mylist = $response['response']['list'];
                        $no = 1;
                        //$this->myprint_r($mylist);
      if(is_array($mylist)){
        foreach ($mylist as $i => $data ){
          if(strpos($mylist[$i]['insertdate'],"-") > 0) $insertdate = $mylist[$i]['insertdate'];
                                        else $insertdate = gmdate("M d Y H:i:s", ($mylist[$i]['insertdate']/1000) );
          $tpl->assignDynamic('row',array(
            'VNO'                  => $no++,
            'VKD_PPK'               => $mylist[$i]['kdppk'],
            'VNM_PPK'               => $mylist[$i]['nmppk'],
            'VWAKTU_T1'             => gmdate("H:i:s",$mylist[$i]['waktu_task1']),
            'VWAKTU_T2'             => gmdate("H:i:s", $mylist[$i]['waktu_task2']),
            'VWAKTU_T3'             =>  gmdate("H:i:s", $mylist[$i]['waktu_task3']),
            'VWAKTU_T4'             => gmdate("H:i:s",  $mylist[$i]['waktu_task4']),
            'VWAKTU_T5'             => gmdate("H:i:s",  $mylist[$i]['waktu_task5']),
            'VWAKTU_T6'             => gmdate("H:i:s", $mylist[$i]['waktu_task6']),
            'VAVG_WAKTUT1'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task1']),
            'VAVG_WAKTUT2'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task2']),
            'VAVG_WAKTUT3'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task3']),
            'VAVG_WAKTUT4'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task4']),
            'VAVG_WAKTUT5'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task5']),
            'VAVG_WAKTUT6'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task6']),
            'VNM_POLI'              => $mylist[$i]['namapoli'],
            'VJML_ANTREAN'          => $mylist[$i]['jumlah_antrean'],
            'VWAKTU_IN'             => $insertdate,
            'VTGL'                  => $mylist[$i]['tanggal'],
          ));
          $tpl->parseConcatDynamic('row');
        }
      }else{
        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data</td></tr>');
      }

    }else{
      if($response['metadata']['message'] != '') {
        if($response['metadata']['code'] == -999)
          $msg = "Gagal Load Data : ".$response['metadata']['message'];
        else
          $msg = "BPJS Response : ".$response['metadata']['message'];
      }
                        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data ! <br> '.$msg.'</td></tr>');
    }


                $this->tpl = $tpl;
        } /*}}}*/

  //mobile_jknv2_new (revisi fungsi ini)
  function sub_report_dashboard_tanggal($base) /*{{{*/
	{

                $tpl = $base->_get_tpl('bpjs/report_dashboard_tanggal.html');
                $dp  = new dateparse;
                $tpl->defineDynamicBlock('row');

                $tanggal        = $this->get_var('tanggal',date('d-m-Y'));
                $tanggal2       = $this->get_var('tanggal2',date('d-m-Y'));


                $tpl->assign(array(
                        'tanggal' => $tanggal,
                        'tanggal2' => $tanggal2,
                ));

                $method         = $this->get_var('method');
                $waktu          = $this->get_var('waktu');

                $cari           = trim($this->get_var('cari'));

                $tanggal        = $this->get_var('tanggal', '10-11-2021');
                $tanggal        = explode("-",$tanggal);
                $tanggal        = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];

                $tanggal2        = $this->get_var('tanggal2', '10-11-2021');
                $tanggal2       = explode("-",$tanggal2);
                $tanggal2       = $tanggal2[2].'-'.$tanggal2[1].'-'.$tanggal2[0];

                $uid            = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");

                $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");

                $pas            =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");

                $completeurl    = "$uri"."dashboard/waktutunggu/tanggal/".$tanggal."/waktu/".$waktu;

                $timestmp       = time();
                //$this->myprint_r($completeurl);
                $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);
                $response = json_decode($response, true);

                //$this->myprint_r($response);

                if ($response['metadata']['code'] == '200')
                {
                        /*$response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
                        if ($response['response'] == '')
                        {
                                die('encryp gagal');
                        }*/

                        $mylist = $response['response']['list'];
                        $no = 1;
                        //$this->myprint_r($mylist);
      if(is_array($mylist)){
        foreach ($mylist as $i => $data ){
          if(strpos($mylist[$i]['insertdate'],"-") > 0) $insertdate = $mylist[$i]['insertdate'];
          else $insertdate = gmdate("M d Y H:i:s", ($mylist[$i]['insertdate']/1000) );
          $tpl->assignDynamic('row',array(
            'VNO'                  => $no++,
            'VKD_PPK'               => $mylist[$i]['kdppk'],
            'VNM_PPK'               => $mylist[$i]['nmppk'],
            'VWAKTU_T1'             => gmdate("H:i:s",$mylist[$i]['waktu_task1']),
            'VWAKTU_T2'             => gmdate("H:i:s", $mylist[$i]['waktu_task2']),
            'VWAKTU_T3'             =>  gmdate("H:i:s", $mylist[$i]['waktu_task3']),
            'VWAKTU_T4'             => gmdate("H:i:s",  $mylist[$i]['waktu_task4']),
            'VWAKTU_T5'             => gmdate("H:i:s",  $mylist[$i]['waktu_task5']),
            'VWAKTU_T6'             => gmdate("H:i:s", $mylist[$i]['waktu_task6']),
            'VAVG_WAKTUT1'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task1']),
            'VAVG_WAKTUT2'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task2']),
            'VAVG_WAKTUT3'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task3']),
            'VAVG_WAKTUT4'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task4']),
            'VAVG_WAKTUT5'          => gmdate("H:i:s",  $mylist[$i]['avg_waktu_task5']),
            'VAVG_WAKTUT6'          => gmdate("H:i:s", $mylist[$i]['avg_waktu_task6']),
            'VNM_POLI'              => $mylist[$i]['namapoli'],
            'VJML_ANTREAN'          => $mylist[$i]['jumlah_antrean'],
            'VWAKTU_IN'             => $insertdate,
            'VTGL'                  => $mylist[$i]['tanggal'],
          ));
          $tpl->parseConcatDynamic('row');
        }
      }else{
        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data</td></tr>');
      }

    }else{
      if($response['metadata']['message'] != '') {
                                if($response['metadata']['code'] == -999)
                                        $msg = "Gagal Load Data : ".$response['metadata']['message'];
                                else
                                        $msg = "BPJS Response : ".$response['metadata']['message'];
                        }
                        $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data ! <br> '.$msg.'</td></tr>');
    }


                $this->tpl = $tpl;
        } /*}}}*/

  function sub_update_jadwal_dokter($base) /*{{{*/
	{
    $tpl  = $base->_get_tpl('bpjs/bpjs_jadwal_dokter.html');
    $d    = new dateparse;

    $dcode  = $this->get_var('dcode', 0);
    $sdid   = $this->get_var('sdid');
    $bday   = $this->get_var('bday', $rs->fields['weekday']);
    $start_hour   = $this->get_var('hour_start', $rs->fields['start_hour']);
    $start_minute = $this->get_var('minute_start', $rs->fields['start_minute']);
    $end_minute   = $this->get_var('minute_end', $rs->fields['end_minute']);
    $jam_sel='';
    for($i=0;$i<=24;$i++){
      if($rs->fields['end_hour'] == $i) $selected = "selected";
      else $selected = "";
      $jam_sel .= "<option value=\"$i\" $selected>$i</option>";
    }

    $onchange = " onChange=\"window.location.replace('?mod=".$this->get_var('mod')."&cmd=update_jadwal_dokter&dcode='+ this.options[this.selectedIndex].value +'&".MYSID."');message('Please Wait...');\"";

    $sql = "SELECT 
              name_formal, 
              bpjs_dept_code
            FROM 
              department
            WHERE
              1=1 
              --(dept_type IN ('0','1') AND is_del<>'t') OR did IN (15,16)
              AND bpjs_dept_code != ''
            ORDER BY 
              name_short";
    $rs = $base->dbquery($sql);
    $cmb_dept =  $rs->getMenu2('dcode',$dcode,false,false,0, '  id="dcode" class="textbox" '.$onchange);  
    //$did = $base->dbgetone("select did from department where bpjs_dept_code = '".$dcode."' LIMIT 1");
    $sql_sub = "SELECT
                  'ALL' ,
                  '-1' 
                UNION
                SELECT
                  nama_sub,
                  kode_jkn_sub
                FROM
                  sub_departemen sd inner join department d on sd.did=d.did 
                WHERE
                  d.bpjs_dept_code = '".$dcode."'";
    $rs    = $base->dbquery($sql_sub);
    $cmb_sub =  $rs->getMenu2('sdid',$sdid,false,false,0, '  id="sdid" class="textbox" ');  

    $sql_dokter  = "SELECT 
                      p.name_real ,
                      e.kd_dpjp
                    FROM  
                      doctor_dept dd
                        JOIN emp e ON e.empid = dd.empid
                        JOIN person p ON p.pid = e.pid
                        join department d on d.did = dd.did
                    WHERE 
                      d.bpjs_dept_code = '".$dcode."'
                      AND e.kd_dpjp is not null"; 
    $rs = $base->dbquery($sql_dokter);
    $cmb_dokter   =  $rs->getMenu2('doc_id',$doc_id,false,false,0, '  id="doc_id" class="textbox" '); 

    $tpl->Assign(array(
      'VDEPT'   => $cmb_dept,
      'VSUBS'   => $cmb_sub,
      'VDOK'    => $cmb_dokter,
      'OPT_DAY'       => $d->get_combo_option_day($bday),
      'OPT_HOUR'      => $d->get_combo_option_hour($start_hour),
      'OPT_HOUR_E'    => $jam_sel,
      'OPT_MINUTE_S'  => $d->get_combo_option_minute($start_minute),
      'OPT_MINUTE_E'  => $d->get_combo_option_minute($end_minute),
    ));
  
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_act_update_jadwal_dokter($base) /*{{{*/
	{
    $uri          = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $completeurl  = $uri."/jadwaldokter/updatejadwaldokter";
    
    $this->myprint_r($this->P);
    $kodepoli = $this->get_var('dcode');
    // $kodepoli = 'INT';
    $kodesubspesialis = $this->get_var('sdid') == -1 ? $kodepoli :  $this->get_var('sdid') ;
    $kodedokter       = $this->get_var('doc_id');
    $hari             = $this->get_var('bday', array());
    $buka             =  $this->get_var('hour_start').':'.$this->get_var('minute_start');
    $tutup            = $this->get_var('hour_end').':'.$this->get_var('minute_end');

    $this->myprint_r($hari);

    $data_jadwal = array();

    /*for ($x = 0; $x < count($duplicate); $x++) {
      $double_sep .= '('.$duplicate[$x]['nomor_rm'].') '.$duplicate[$x]['nama_pasien'].' , ';
    }*/

    foreach($hari as $k => $v){
      $data_jadwal[$k]['hari'] = $v;
      $data_jadwal[$k]['buka'] = $buka;
      $data_jadwal[$k]['tutup'] = $tutup;
    }
    
    $this->myprint_r($data_jadwal);

    $data = array (
      'kodepoli'          => $kodepoli,
      'kodesubspesialis'  => $kodesubspesialis,
      'kodedokter'        => $kodedokter,                 
      'jadwal'             => $data_jadwal /*array(array(
      'hari'              => $hari,
      'buka'              => $buka,
      'tutup'             => $tutup*/
    );
    
    $data = json_encode($data);
  
    $this->myprint_r($data);
    
    $response    = $this->_send_update_jadwal_dokter($completeurl, $this->HashBPJS($base), $data, $base);
    // $this->myprint_r($response);
  
    $response_log = json_decode($response, true);
    $codestatus   = $response_log['metadata']['code'];
    $message      = $response_log['metadata']['message'];
    $error_no     = $response_log['metadata']['error_no'];
  
    if($codestatus == 200){}else{}
    
    die("<script language='javascript'>alert('".$codestatus ." :: ". $message ." \\n  '); window.history.back();</script>");
  } /*}}}*/

  function _send_update_jadwal_dokter($url , $hashsignature, $data, $base) /*{{{*/
	{
    $timestmp   = time();
    $uid  = $base->dbGetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $ukey = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

    $session = curl_init($url);
    $arrheader =   array(
      'Content-Type: Application/x-www-form-urlencoded',
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: '.$ukey,
      //'Content-length: '.strlen($data)
    );
    
    $this->myprint_r($arrheader);   
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);    
    curl_setopt($session, CURLOPT_POSTFIELDS,$data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    if(!$response) {
      return false;
    }

    return $response;

  } /*}}}*/

  function sub_cancel_antrian($base) /*{{{*/
	{
    $timestmp   = time();
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $url  = $uri."/antrean/batal";
 
    $kodebooking = $this->get_var('kodebooking');
    $uid  = $base->dbGetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    $ukey = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

    $data = array (
      'kodebooking' => $kodebooking,
      'keterangan'  => 'Antrian dibatalkan, terjadi perubahan jadwal dokter',
    );

    $data = json_encode($data);
    $this->myprint_r($data);   

    $session = curl_init($url);

    $arrheader =   array(
        'Content-Type: Application/x-www-form-urlencoded',
        'X-cons-id: '.$uid,
        'X-timestamp: '.$timestmp,
        'X-signature: '.$this->HashBPJS($base),
        'user_key: '.$ukey,
    );
    
    $this->myprint_r($arrheader);   
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, true);    
    curl_setopt($session, CURLOPT_POSTFIELDS,$data);
    curl_setopt($session, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($session, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($session);
    /*if(!$response) {
      return false;
    }*/

    $response = json_decode($response, true);
    $this->myprint_r($response);
    $codestatus = $response['metadata']['code'];
    $message    = $response['metadata']['message'];

    if($codestatus != 200){
      die("<script language='javascript'>alert('".$codestatus ." :: ". $message ." canccel antrian gagal  \\n  '); window.history.back();</script>");
    } else {
      $sql_del = "DELETE FROM ant_klik_kiostombol WHERE kode_booking_jkn = '".$kodebooking."'";
      $ok_del = $base->dbquery($sql_del);

      die("<script language='javascript'>alert('".$codestatus ." :: ". $message ." cancel antrian berhasil  \\n  '); window.history.back();</script>");
    }

    return $response;
  } /*}}}*/

  function sub_generate_signa_timestmp($base) /*{{{*/
	{
    $timestmp   = time();
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
    $url  = $uri."/antrean/batal";
    $ukey = $base->dbGetOne("select data from configs_rs where confname='user_key_jkn'");

    $kodebooking = $this->get_var('kodebooking');
    $uid  = $base->dbGetOne("select data from configs_rs where confname='user_jkn_bpjs'");

    $arrheader =   array(
      'Content-Type: Application/x-www-form-urlencoded',
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$this->HashBPJS($base),
      'user_key: '.$ukey,
    );
    
    if($this->S['userdata']->pid == 1){
      echo "<br><br><br><br><br><br>" ;
      $this->myprint_r($arrheader);   
    } else {
      echo "anda bukan admin";
    }   
  } /*}}}*/

  function HashBPJS($base) /*{{{*/
	{
    $uid = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
    //B: mobile_jknv2_new
    $timestmp = time();
    //date_default_timezone_set('UTC');
    //$timestmp = strval(time()-strtotime('1970-01-01 00:00:00'));
    //E: mobile_jknv2_new
    $str = $uid."&".$timestmp;
    $secret =  $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");
    $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;       
    return $hasher; //array($uid, $timestmp, $hasher);
  } /*}}}*/

  //mobile_jknv2_new (revisi fungsi ini)
  function _send_request_jkn_v2_1($url, $hashsignature, $uid, $timestmp, $base) /*{{{*/
	{
    $batas_waktu    = $this->batas_waktu_akses_jkn;
    $user_key = $base->dbgetOne("select data from configs_rs where confname='user_key_jkn'");
    $session = curl_init($url);
    $arrheader =  array(
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: '.$user_key,
      'Accept: application/json'
    );
    //$this->myprint_r($arrheader); 
    curl_setopt($session, CURLOPT_URL, $url); 
    curl_setopt($session, CURLOPT_VERBOSE, 0);
    curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
    curl_setopt($session , CURLOPT_CUSTOMREQUEST, "GET");
    curl_setopt($session , CURLOPT_POSTFIELDS,$data);
    curl_setopt($session , CURLOPT_FOLLOWLOCATION , true);
    curl_setopt($session , CURLOPT_HTTP_VERSION , CURL_HTTP_VERSION_1_1);

    curl_setopt($session,CURLOPT_CONNECTTIMEOUT,$batas_waktu); //Limit
    curl_setopt($session,CURLOPT_TIMEOUT,$batas_waktu); //Limit

    $result = curl_exec($session);
        if(curl_errno($session) == 28){ // cek apakah si waktu akses url na melebihi batas waktu
                        $response['metadata']['code'] = -999;
      $response['metadata']['message'] = 'Waktu akses URL '.$url.' lebih dari waktu yang ditentukan ('.$batas_waktu.' detik) ';
      $result = json_encode($response);
    }
    //$debug = curl_error($session);
    //echo $debug;
    curl_close($session);  // Seems like good practice
    
    //$this->myprint_r($result); 
    return $result;
    
  } /*}}}*/

  //end

  //B: Konsep Padang
  //B: mobile_jknv2_new
  function sub_getAntrean($base) /*{{{*/
  {
  //$base->db->debug = true;
    $check_auth = $this->check_authorization_jkn($base, $return_type);
      //$check_auth = false;
  if($check_auth == false) {
    $message    = 'OK'; //default
    $code           = 200; //default
    
                $nomorkartu   = $this->get_var('nomorkartu');
          $nik            = $this->get_var('nik');
          $nohp           = $this->get_var('nohp');
                $kodepoli       = $this->get_var('kodepoli');
                $norm           = $this->get_var('norm');
          $tanggalperiksa = $this->get_var('tanggalperiksa');
                $kodedokter     = $this->get_var('kodedokter');
          $jampraktek     = $this->get_var('jampraktek');
                $jeniskunjungan = $this->get_var('jeniskunjungan');
    $nomorreferensi = $this->get_var('nomorreferensi'); 

    //B: Bloking parameter kosong
    if($nomorkartu == '' || $nik == '' || $nohp == '' ||  $kodepoli == '' || $tanggalperiksa == '' || $kodedokter == '' || $jampraktek == '' || $nomorreferensi == '' )
                {
            $message = 'Terdapat data yang tidak diisi';
            $code = 201;
                  $data_meta['message'] = $message;
            $data_meta['code'] = $code;
            $data['metadata'] = $data_meta;
            die(json_encode($data));
          }
    //E: Bloking parameter kosong
    
    $norm = preg_replace("/\D/","",$norm);
          $chars = preg_split('//', $norm, -1, PREG_SPLIT_NO_EMPTY);
          foreach($chars as $k=>$v)
          {
            if($v>0)
            {
                $norm=substr($norm,$k);
                break;
            }
          }

    $hari_ke      = DATE('N', strtotime($tanggalperiksa));
    $jampraktek_  = explode("-", $jampraktek);
                $waktumulai       = explode(":", $jampraktek_[0]);
                $waktuakhir       = explode(":", $jampraktek_[1]);

                $jam_tutup_poli = $base->dbGetOne("SELECT end_hour FROM department d WHERE bpjs_dept_code = '".$kodepoli."' ");
                $nama_poli = $base->dbGetOne("SELECT name_formal FROM department d WHERE bpjs_dept_code = '".$kodepoli."' ");

    $jam_tutup_poli = $jam_tutup_poli != '' ? $jam_tutup_poli : '23:59'; // default akhir hari
    //B: Bloking jika jam praktek melebihi jam akhir poli
                if($jam_tutup_poli < $jampraktek_[1]){
                  $message = 'Pendaftaran ke Poli '.$nama_poli.' Sudah tutup Jam '.$jam_tutup_poli;
            $code = 201;
                        $data_meta['message'] = $message;
            $data_meta['code'] = $code;
            $data['metadata'] = $data_meta;
            die(json_encode($data));
                }
    //E: Bloking jika jam praktek melebihi jam akhir poli

    if($kodepoli != ''){
      $did = $base->dbQuery("SELECT did,name_formal FROM department WHERE bpjs_dept_code = '{$kodepoli}' ");
      //B: Bloking jika kode poli belum di set
      if($did->fields['did'] == ''){
        $message = "Poli dengan kode '".$kodepoli."' tidak ditemukan !!";
                          $code = 201;
                          $data_meta['message'] = $message;
                          $data_meta['code'] = $code;
                          $data['metadata'] = $data_meta;
                          die(json_encode($data));
      }
      //E: Bloking jika kode poli belum di set
    }

    $sql_chk_jadwal  = "SELECT
        dsid
        FROM
          doctor_schedule a
            JOIN department b ON a.did = b.did
            join doctor_dept dd on b.did = b.did 
            join emp e on e.empid = dd.empid 
        WHERE
          b.bpjs_dept_code = '".$kodepoli."'
          AND a.weekday = $hari_ke
          and e.kd_dpjp = ".$kodedokter."
          and a.pid = e.pid 
          and (a.start_hour < $waktumulai[0] or (a.start_hour = $waktumulai[0] and a.start_minute <= $waktumulai[1] ) )
          and (a.end_hour > $waktuakhir[0] or (a.end_hour = $waktuakhir[0] and a.end_minute >= $waktuakhir[1] ) )
        LIMIT 1";
                $dsid = $base->dbGetOne($sql_chk_jadwal);

    if(@intval($dsid) > 0 && $dsid != ''){
      $depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
            $huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
            $tahun = date('y');
      $bulan = date('m');
      $tgl   = date('d');
      $jam   = date('H');
      $kode_booking = $tahun.$depan.$bulan.$huruf.$tgl.$jam;

      $time = date("Y-m-d",strtotime($tanggalperiksa))." ".date('H').":".date('i').":".date('s');
      $cek_double  = $base->dbQuery("SELECT xx.peid FROM (
              -- B: Cek yg masih data perjanjian
              (SELECT peid
                                                  FROM perjanjian
                                                  WHERE 1=1 -- no_referensi_jkn = '{$nomorreferensi}'
                                                  AND DATE(tgl_janji) = DATE('{$time}')
                                                  AND no_kartu_jkn = '{$nomorkartu}'
              AND dsid = ".$dsid.") 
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
                          $message = 'Nomor Antrean Hanya Dapat Diambil 1 Kali Pada Tanggal Yang Sama';
        $code = 201;
        $data_meta['message'] = $message;
                          $data_meta['code'] = $code;
                          $data['metadata'] = $data_meta;
                          die(json_encode($data));
      }
      //E: Bloking kalo sudah ada di perjanjian

      $rs_pasien = $base->dbQuery("SELECT a.*
                , (CASE WHEN 
                  (a.old_rm IS NOT NULL AND a.old_rm <> '') 
                  OR 
                  (SELECT COUNT(xx.regpid) FROM regpatient xx WHERE xx.pid = a.pid) > 0
                   THEN 0
                   ELSE 1
                  END) as pasien_baru
                FROM person a
                WHERE a.pid > 1 AND a.nat_id_nr = '{$nik}'
                AND merge_pid IS NULL -- Tambahan kecuali pasien merge
                -- AND pid = '{$norm}'
                -- AND nopeg = '{$nomorkartu}' 
                "); // Permintaan padang hanya di cek dari NIK

      if($rs_pasien->EOF){
        $message  = "Data pasien ini tidak ditemukan, silahkan datang ke bagian pendaftaran ";
        //$code   = 202;
        $pasien_baru    = 1;
        //B: Permintaan padang di Bloking dan dirubah ke 201
        $code           = 201;
        $data_meta['message'] = $message;
                                $data_meta['code'] = $code;
                                $data['metadata'] = $data_meta;
                                die(json_encode($data));
        //E: Permintaan padang di Bloking dan dirubah ke 201
      }else{
        $cek_jml_pasien = 0;
        while(!$rs_pasien->EOF){
          $cek_jml_pasien++;
          $rs_pasien->moveNext();
        }

        if($cek_jml_pasien > 1){
          //B: Info kang eko, jika lebih dari 1 pasien dgn NIK yg sama di blok
          $message        = "Terdapat Lebih dari 1 pasien dengan NIK ".$nik." di rekam medis rumah sakit, silahkan datang ke bagian pendaftaran ";
          $code           = 201;
                                  $data_meta['message'] = $message;
                                  $data_meta['code'] = $code;
                                  $data['metadata'] = $data_meta;
          die(json_encode($data));
          //E: Info kang eko, jika lebih dari 1 pasien dgn NIK yg sama di blok
        }else{
          $rs_pasien->moveFirst();
        }
        $pasien_baru    = $rs_pasien->fields['pasien_baru'];
      }

      $rs_dsid = $base->dbQuery("SELECT a.*, b.name_formal , get_doctor_name(a.pid) as nama_dokter
              FROM doctor_schedule a 
              JOIN department b ON (a.did = b.did)
              WHERE dsid = ".$dsid);
                        $jam_mulai_ = @intval($rs_dsid->fields['start_hour']);
                        $menit_mulai_ = @intval($rs_dsid->fields['start_minute']);
                        $jam_mulai_pelayanan_poli = str_pad($jam_mulai_,2,"0",STR_PAD_LEFT).":".str_pad($menit_mulai_,2,"0",STR_PAD_LEFT);
                        $menit_dilayani_per_pasien = @intval($rs_dsid->fields['spare_time']);

                        $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));

      //B: Pengambilan antrian
      //Antrian Bunda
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
      //E: Pengambilan antrian

      $waktu_kali = ($menit_dilayani_per_pasien * ($urutan-1));
                        $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai_pelayanan_poli}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

      $ifirm_bpjs = 9285; // Info kang eko Hardcode ke BPJS Kesehatan1
      $petugas_id = $this->petugas_jkn; // Hardcode pid
      //B: Mulai insert data
      $base->db->beginTrans();

      $data['pid']              = $rs_pasien->fields['pid'];
      $data['nama']             = $rs_pasien->fields['name_real'];
      $data['alamat']           = $rs_pasien->fields['addr_str1'];
      $data['tgl_janji']      = $est_dilayani;
      $data['did']              = $rs_dsid->fields['did'];
      $data['doctor_id']        = $rs_dsid->fields['pid'];
      $data['telp']             = $nohp;//$rs_pasien->fields['mobile_nr1']; // Ambil dari request
      $data['create_id']        = $petugas_id;
      $data['dsid']             = $dsid;
      $data['sex']              = $rs_pasien->fields['sex'];
      $data['urutan']           = $urutan;
      $data['date_birth']       = $rs_pasien->fields['date_birth'];
      $data['birth_place']      = $rs_pasien->fields['birth_place'];
      $data['no_urut']          = $urutan;
      $data['notes']            = 'Pasien Mobile JKN';
      $data['tipe_janji']       = 0;
      $data['doc_change']       = 0;
      $data['ifirm_id']         = $ifirm_bpjs;

      $data['no_referensi_jkn'] = $nomorreferensi;
      $data['no_kartu_jkn']   = $nomorkartu;
      $data['kode_booking_jkn'] = $kode_booking;

      $sql = "SELECT * FROM perjanjian WHERE 1=2";
                        $rs  = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$data);

      if($sql!='')
                  {
                      $ok  = $base->dbquery($sql);
      }

                  if($base->db->debug)
                  {
                      $base->db->rollbackTrans();
                      //die("DEBUG");
      }
        $rs_kuota = $this->_get_kuota_jkn($base, $dsid, $tanggalperiksa);
        
        $sisakuotajkn = $rs_kuota->fields['kuota_jkn'] - ($rs_kuota->fields['jml_jkn_regis'] + $rs_kuota->fields['jml_jkn_janji']);
        $kuotajkn = $rs_kuota->fields['kuota_jkn'];
        $sisakuotanonjkn = $rs_kuota->fields['kuota_non_jkn'] - ($rs_kuota->fields['jml_nonjkn_regis'] + $rs_kuota->fields['jml_nonjkn_janji']);
        $kuotanonjkn = $rs_kuota->fields['kuota_non_jkn'];

        //B: Data respon
        $data_resp['nomorantrean'] = $urutan;
        $data_resp['angkaantrean'] = $urutan;
                                $data_resp['kodebooking'] = $kode_booking;
                                $data_resp['norm'] = $rs_pasien->fields['pid'];
        $data_resp['namapoli'] = $rs_dsid->fields['name_formal'];
        $data_resp['namadokter'] = $rs_dsid->fields['nama_dokter'];
                                $data_resp['estimasidilayani'] = strtotime($est_dilayani)*1000;
        $data_resp['sisakuotajkn'] = @intval($sisakuotajkn);
        $data_resp['kuotajkn'] = @intval($kuotajkn);
                                $data_resp['sisakuotanonjkn'] = @intval($sisakuotanonjkn);
        $data_resp['kuotanonjkn'] = @intval($kuotanonjkn);
        $data_resp['keterangan'] = "Peserta harap 60 menit lebih awal guna pencatatan administrasi.";
        //E: Data respon

        //B: Data kirim ke BPJS API "Tambah Antrean"
        $data_ant['kodebooking'] = $data_resp['kodebooking'];
        $data_ant['jenispasien'] = "JKN";
        $data_ant['nomorkartu'] = $nomorkartu;
        $data_ant['nik'] = $nik;
        $data_ant['nohp'] = $nohp;
        $data_ant['kodepoli'] = $kodepoli;
        $data_ant['namapoli'] = $data_resp['namapoli'];
        $data_ant['pasienbaru'] = $pasien_baru;
        $data_ant['norm'] = $data_resp['norm'];
        $data_ant['tanggalperiksa'] = $tanggalperiksa;
        $data_ant['kodedokter'] = $kodedokter;
        $data_ant['namadokter'] = $data_resp['namadokter'];
        $data_ant['jampraktek'] = $jampraktek;
        $data_ant['jeniskunjungan'] = $jeniskunjungan;
        $data_ant['nomorreferensi'] = $nomorreferensi;
        $data_ant['nomorantrean'] = $data_resp['nomorantrean'];
                                $data_ant['angkaantrean'] = $data_resp['angkaantrean'];
        $data_ant['estimasidilayani'] = $data_resp['estimasidilayani'];
        $data_ant['sisakuotajkn'] = $data_resp['sisakuotajkn'];
        $data_ant['kuotajkn'] = $data_resp['kuotajkn'];
        $data_ant['sisakuotanonjkn'] = $data_resp['sisakuotanonjkn'];
        $data_ant['kuotanonjkn'] = $data_resp['kuotanonjkn'];
        $data_ant['keterangan'] = $data_resp['keterangan'];
        //E: Data kirim ke BPJS API "Tambah Antrean"

        // Info pihak BPJS, jika dari mobile JKN, tidak perlu tambah antrean
        /*
        $kode_update = -1; // Tambah Antrean
        $save_data = $this->sub_save_log_jkn_new($base, $kode_booking, $kode_update, $data_ant, $petugas_id, '', $data_ant['norm']); // save data lokal
        if($save_data == '200'){
          $this->sub_send_log_jkn($base, $kode_booking, $kode_update); // kirim data JKN
        }
        */
                  if($ok)
                  {
                      $base->db->commitTrans();
                  }
                  else 
                  {
                      $base->db->rollbackTrans();
                  }
      //E: Mulai insert data

    }else{
      //B: Bloking jika jadwal dokter tidak ada
      $message = 'Jadwal Dokter Tersebut Belum Tersedia, Silahkan Reschedule Tanggal dan Jam Praktek Lainnya ';
      $code = 201;
      $data_meta['message'] = $message;
                        $data_meta['code'] = $code;
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
      //E: Bloking jika jadwal dokter tidak ada
    }
    /*
    $data_res['get'] = $this->Q;
    $data_res['post'] = $this->P;
    $data_meta['message']  = $data_res;
    */
    $data_meta['message']   = $message;
    $data_meta['code']      = $code;
    $d['response'] = $data_resp;
    $d['metadata'] = $data_meta;
          die(json_encode($d));
  }
  } /*}}}*/

  function sub_save_log_jkn_new($base, $kode_booking='', $kode_update, $data, $petugas_id, $regpid='', $pid='', $kirim_ulang='', $from_log='', $d_ifirm_id='', $from_sep='') /*{{{*/ //jknvalidate (tambah from_sep)
  {
  //if($this->S['userdata']->pid == 1) $base->db->debug = true;
  $is_use_jkn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_mobile'");
  if(trim(strtolower($is_use_jkn)) != 't'){ // Jika tidak menggunakan JKN Mobile
    return false;
  }

  $ifirm_bpjs = $this->ifirm_bpjs_hardcode;
  $arr_ifirm = explode(",",$ifirm_bpjs);
  $data_regpid = $regpid;
  $data_pid = $pid;

  //B: Defaut set waktu
  $cek_data = $base->dbQuery("SELECT * FROM log_waktu_jkn WHERE (kode_booking = '".$kode_booking."' OR kode_booking_asal = '".$kode_booking."') AND status = '".$kode_update."' ");
  if($cek_data->fields['lwjid'] != '' && $cek_data->fields['waktu'] != ''){ // Jika sudah ada data sblumnya, waktu ambil dari yg sblumnya
    $waktu = $cek_data->fields['waktu'];
  }else{
    $waktu = strtotime(date('d-m-Y H:i:s'))*1000; //Waktu realtime
  }
  //E: Default set waktu

  if($regpid != ''){
    $data_regpid = $regpid;
    $data_pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = ".$regpid);
    if($data_pid == '') $data_pid = 'NULL';
  }
  elseif($regpid == ''){
    $data_regpid = 'NULL';
    if($pid == '') $data_pid = 'NULL';
  }

  if($regpid != '' && $kode_update > 0 && $kode_update <=7){ // Kalo regpid ada dan kode_update 1 s/d 7
    //Cek dgn acuan jika dari mobile JKN datanya ada di perjanjian backup dan kartu JKN tidak kosong
    $cek_jkn = $base->dbQuery("SELECT * FROM perjanjian_for_backup WHERE regpid = ".$regpid." AND delete_note = 'registered' AND no_kartu_jkn IS NOT NULL");
    $cek_is_mobile_jkn = $cek_jkn->fields['kode_booking_jkn'];

                if($cek_is_mobile_jkn){ // Jika data dari mobile JKN
                        $real_kode_booking = $cek_is_mobile_jkn;
                }
    else{ // Jika walk-in (Bukan dari mobile JKN)
      $real_kode_booking = $base->dbGetOne("SELECT kode_booking_jkn FROM regpatient WHERE regpid = ".$regpid);
      if($real_kode_booking == '' && $kode_update == 3){ // Jika dari taskid 3 dan belum ada kode_booking, maka generate + update kode booking nya
				//B: jknvalidate
				if($kode_booking != '') $real_kode_booking = $kode_booking;
				else{
					//E: jknvalidate
					$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
					$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
					$tahun = date('y');
					$bulan = date('m');
					$tgl   = date('d');
					$jam   = date('H');
					$real_kode_booking = $tahun.$depan.$bulan.$huruf.$tgl.$jam;
				} // jknvalidate
        $ok = $base->dbQuery("UPDATE regpatient SET kode_booking_jkn = '".$real_kode_booking."' WHERE regpid = ".$regpid);
      }
                }

    if(trim($real_kode_booking) == '') return false; // Jika ada regpid tapi tanpa kode_booking, maka gagal

                //B: Set data_request
    $kode_booking = $real_kode_booking;
    $cek_data = $base->dbQuery("SELECT * FROM log_waktu_jkn WHERE kode_booking = '".$kode_booking."' AND status = '".$kode_update."' ");
          if($cek_data->fields['lwjid'] != '' && $cek_data->fields['waktu'] != ''){ // Jika sudah ada data sblumnya, waktu ambil dari yg sblumnya
                  $waktu = $cek_data->fields['waktu'];
          }else{
                  $waktu = strtotime(date('d-m-Y H:i:s'))*1000; //Waktu realtime
    }
    $data = array();
    $is_checkin_mobile = 'f';
    if($kode_update == 3 && $cek_is_mobile_jkn != '' && $cek_jkn->fields['is_checkin_jkn'] == 't'){
      $is_checkin_mobile = 't'; // Jika saatregistrasi JKN Mobile sudah check-in dari HP, maka tidak perlu kirim taskid 3
    }else{
                  $data['kodebooking'] = $real_kode_booking;
                  $data['taskid'] = $kode_update;
                  $data['waktu'] = $waktu;
    }
                //E: Set data_request 
	}elseif($kode_update == 99 || $kode_update == -4 || $kode_update == -5 || $kode_update == -6 || $kode_update == -7){ // antfarm_jkn (tambah -5) // jknvalidate (tambah -6)  // icare_jkn (tambah -7)
    if($d_ifirm_id != ''){
      if( !(in_array($d_ifirm_id, $arr_ifirm)) ){ // Termasuk pasien NON JKN
        $add_is_non_jkn1 = " , is_non_jkn ";
        $add_is_non_jkn2 = " , 't' ";
        $add_is_non_jkn3 = " , is_non_jkn = 't' ";
      }
    }
    $data = array();
                $data['kodebooking'] = $kode_booking;
                $data['taskid'] = $kode_update;
                $data['waktu'] = $waktu;
  }

  if($kode_update == 5 && $regpid != ''){
    $rs_lwj = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a
                        WHERE a.kode_booking = '".$kode_booking."'
                        AND a.regpid = $regpid
                        AND status IN ('4')
      ORDER BY a.lwjid ASC");
    if($rs_lwj->EOF){ // Jika taskid 4 belum ada tapi ada penginputan ke taskid 5, maka gagalin
      return false;
    }
  }

  if($kode_update == 6 && $regpid != ''){
                $rs_lwj = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a
                        WHERE a.kode_booking = '".$kode_booking."'
                        AND a.regpid = $regpid
                        AND status IN ('4', '5')
                        ORDER BY a.lwjid ASC");

                if(!$rs_lwj->EOF){
                        while(!$rs_lwj->EOF){
                                $data_cek[@intval($rs_lwj->fields['status'])] = $kode_booking;
                                $rs_lwj->moveNext();
                        }

                        // jika taskid 4 ada tapi taskid 5 tidak ada, sesuai inpo kang eko dan ACC kang akhmad auto insert taskid 5 saat proses taskid 6
                        if($data_cek[4] != '' && $data_cek[5] == ''){
                            $data_req = array();
                            $data_req['kodebooking'] = $kode_booking;
                            $data_req['taskid'] = 5;
                            $data_req['waktu'] = $waktu;
                            $ok = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, regpid, waktu, data_request, create_id, create_time, modify_id, modify_time )
                                                    VALUES ('".$kode_booking."', '5', ".$regpid.", '".$waktu."', '".serialize($data_req)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()' )");
                            if($ok){
                                if($this->sub_get_config_send_jkn($base,5)){ // Cek config pengiriman
                                        $this->sub_send_log_jkn($base, $kode_booking, 5, $regpid);
                                }
                            }
                        }
                }
        }

  if($kode_update == 3 || ($kode_update == -1 && $from_log == 't')){ // kondisi khusus taskid 3 (akhir waktu layan admisi/mulai waktu tunggu poli) & tambah antrean dari log
    if($regpid != ''){
      //B: Rubah semua kode_booking hasil generate antrian pendaftaran (taskid 1 dan 2) di log_waktu_jkn ke kode_booking asli
                        $no_antrian_pendaftaran = $base->dbGetOne("SELECT no_antrian_pendaftaran FROM regpatient WHERE regpid = ".$regpid);
                        if($no_antrian_pendaftaran != ''){ // Jika pasien ambil antrian pendaftaran terlebih dahulu
        $data_antrian = preg_match_all("/[A-Z]+|\d+/", $no_antrian_pendaftaran, $matches); // Misahin str dan num, misal A2 jadi [[0]=>A, [1]=>2]
        $kode_kios = $matches[0][0];
        $count = $matches[0][1];
                                if($kode_kios != '' && $count != ''){
                                        $kode_booking_asal = $base->dbGetOne("SELECT kode_booking_jkn FROM ant_klik_kiostombol
                    WHERE count = ".@intval($count)." AND TRIM(kode) = '".trim($kode_kios)."' 
                    AND DATE(create_time) = DATE(NOW())");
          if($kode_booking_asal != ''){
            if($from_log == 't') $addSql_lwj = " AND a.regpid <> ".$regpid; // Kondisi jika kirim ulang dari log, khusus yg belum ada regpidnya
                                                // RUbah untuk taskid 1 dan 2
                                                $rs_lwj = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a
                                                             WHERE a.kode_booking = '".$kode_booking_asal."'
                                                             AND status IN ('1', '2') {$addSql_lwj}
                ORDER BY a.lwjid ASC");
            if(!$rs_lwj->EOF){
                                                  while(!$rs_lwj->EOF){
                                                        //B: Rubah data request dan kode
                                                        $data_req = array();
                                                        $data_req['kodebooking'] = $real_kode_booking;
                                                        $data_req['taskid'] = @intval($rs_lwj->fields['status']);
              $data_req['waktu'] = $rs_lwj->fields['waktu'];

              //Jika sblumnya sudah ada isian kode_booking_asal, maka jangan rubah supaya tetep bisa relasi dgn ant_klik_kiostombol
              if($cek_data->fields['kode_booking_asal'] != '') $kb_asal = $cek_data->fields['kode_booking_asal'];
              else $kb_asal = $kode_booking_asal;

                                                        $ok = $base->dbQuery("UPDATE log_waktu_jkn
                                                                                SET data_request = '".serialize($data_req)."' ,
                                                                                    kode_booking = '".$real_kode_booking."',
                        kode_booking_asal = '".$kb_asal."',
                        regpid = ".$regpid.",
                                                                                    modify_id = ".$petugas_id.",
                        modify_time = 'NOW()',
                        data_response = '' ,
                                                    status_kirim = 'f' ,
                                                    status_code = '' ,
                                                    completeurl = '' ,
                                                    arrheader = ''
                                                                                WHERE lwjid = ".$rs_lwj->fields['lwjid']);
              //E: Rubah data request dan kode

              $data_cek[@intval($rs_lwj->fields['status'])] = $real_kode_booking;
              $data_kode_booking_asal[@intval($rs_lwj->fields['status'])] = $kb_asal;

                                                        $rs_lwj->moveNext();
              }

              // jika taskid 1 ada tapi taskid 2 tidak ada, sesuai kesepakatan auto insert taskid 2, karna akan gagal kirim di taskid selanjutnya
                                                  if($data_cek[1] != '' && $data_cek[2] == ''){
                                                        $data_req = array();
                                                        $data_req['kodebooking'] = $real_kode_booking;
                                                        $data_req['taskid'] = 2;
                                                        $data_req['waktu'] = $waktu;
                                                        $ok = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, regpid, waktu, data_request, create_id, create_time, modify_id, modify_time, kode_booking_asal )
                                                                                VALUES ('".$real_kode_booking."', '2', ".$regpid.", '".$waktu."', '".serialize($data_req)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".$data_kode_booking_asal[1]."' )");
                                                  }
            }
                                        }
                                }
                        }
      //E: Rubah semua kode_booking hasil generate antrian pendaftaran (taskid 1 dan 2) di log_waktu_jkn ke kode_booking asli

      //B: Pasien walk-in
      if($cek_is_mobile_jkn == ''){ // Jika bukan dari mobile JKN, lakukan pengriman ke WS BPJS "Tambah Antrean" Terlebih dahulu
        $rs_pasien = $base->dbQuery("SELECT a.* 
              , b.no_rujukan as no_rujukan_bpjs, b.nosurat as skdp
              , c.nat_id_nr, c.mobile_nr1, d.bpjs_dept_code, d.name_formal as nama_poli
              , (CASE WHEN
                                                                        (c.old_rm IS NOT NULL AND c.old_rm <> '')
                                                                        OR
                                                                        (SELECT COUNT(xx.regpid) FROM regpatient xx WHERE xx.pid = a.pid) > 0
                                                                   THEN 0
                                                                   ELSE 1
                  END) as pasien_baru
              , e.kd_dpjp, get_doctor_name(a.doctor_id) as nama_dokter
              , f.start_hour, f.start_minute, f.end_hour, f.end_minute, f.spare_time
              , (CASE WHEN a.ifirm_id IN (".$ifirm_bpjs.") THEN 'f' ELSE 't' END) as is_non_jkn
              , a.no_sep
              FROM regpatient a
              JOIN person c ON (a.pid = c.pid)
              JOIN department d ON (a.current_dept_nr = d.did)
              JOIN doctor_schedule f ON (a.dsid = f.dsid)
              LEFT JOIN emp e ON (a.doctor_id = e.pid)
              LEFT JOIN verifikasi_bpjs b ON (a.regpid = b.regpid)
              WHERE a.regpid = ".$regpid);

        if(!$rs_pasien->EOF){
          $jam_mulai = str_pad($rs_pasien->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_pasien->fields['start_minute'],2,"0",STR_PAD_LEFT);
                                        $jam_akhir = str_pad($rs_pasien->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_pasien->fields['end_minute'],2,"0",STR_PAD_LEFT);
          $jeniskunjungan = 1;

          //Info pihak BPJS kalo bisa nomer SKDP atau rujukan, akan tetapi jika dua2 nya ga ada boleh pake no SEP
                                        $nomorreferensi = (trim($rs_pasien->fields['skdp']) != '') ? trim($rs_pasien->fields['skdp']) : trim($rs_pasien->fields['no_rujukan_bpjs']);
                                        if($nomorreferensi == '') $nomorreferensi = trim($rs_pasien->fields['no_sep']);

                                        $waktu_kali = (@floatval($rs_pasien->fields['spare_time']) * (@intval($rs_pasien->fields['no_urut'])-1));
                                        $format_tgl = date('d-m-Y', strtotime($rs_pasien->fields['reg_date']));
          $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

          //B: Query Kuota (disamkaan dgn getAntrean)
          $rs_kuota = $this->_get_kuota_jkn($base, $rs_pasien->fields['dsid'], $format_tgl);

                                  $sisakuotajkn = $rs_kuota->fields['kuota_jkn'] - ($rs_kuota->fields['jml_jkn_regis'] + $rs_kuota->fields['jml_jkn_janji']);
                                  $kuotajkn = $rs_kuota->fields['kuota_jkn'];
                                  $sisakuotanonjkn = $rs_kuota->fields['kuota_non_jkn'] - ($rs_kuota->fields['jml_nonjkn_regis'] + $rs_kuota->fields['jml_nonjkn_janji']);
                                  $kuotanonjkn = $rs_kuota->fields['kuota_non_jkn']; 
          //E: Query Kuota (disamakan dgn getAntrean)

          if($rs_pasien->fields['is_non_jkn'] == 't'){ // Kondisi jika Non-JKN
            $jenispasien = "NON JKN"; 
          }
          else{
            $jenispasien = "JKN";
          }

          $mobile_nr = str_replace(' ','',$rs_pasien->fields['mobile_nr1']);
                                        $mobile_nr = str_replace('-','',$mobile_nr);
                                        $mobile_nr = str_replace('+62','0',$mobile_nr);

          //B: Data kirim ke BPJS API "Tambah Antrean"
              $data_ant['kodebooking'] = $kode_booking;
                          $data_ant['jenispasien'] = $jenispasien;
                          $data_ant['nomorkartu'] = str_replace(' ','',$rs_pasien->fields['nopeg']);
                          $data_ant['nik'] = str_replace(' ','',$rs_pasien->fields['nat_id_nr']);
                          $data_ant['nohp'] = $mobile_nr;
                          $data_ant['kodepoli'] = $rs_pasien->fields['bpjs_dept_code'];
                          $data_ant['namapoli'] = $rs_pasien->fields['nama_poli'];
                          $data_ant['pasienbaru'] = $rs_pasien->fields['pasien_baru'];
                          $data_ant['norm'] = $rs_pasien->fields['pid'];
                          $data_ant['tanggalperiksa'] = date('Y-m-d', strtotime($rs_pasien->fields['reg_date']));
                          $data_ant['kodedokter'] = $rs_pasien->fields['kd_dpjp'];
                          $data_ant['namadokter'] = $rs_pasien->fields['nama_dokter'];
                          $data_ant['jampraktek'] = $jam_mulai."-".$jam_akhir;
                          $data_ant['jeniskunjungan'] = $jeniskunjungan;
                          $data_ant['nomorreferensi'] = $nomorreferensi;
                          $data_ant['nomorantrean'] = $rs_pasien->fields['no_urut'];
                          $data_ant['angkaantrean'] = $rs_pasien->fields['no_urut'];
                          $data_ant['estimasidilayani'] = strtotime($est_dilayani)*1000;
                          $data_ant['sisakuotajkn'] = $sisakuotajkn;
                          $data_ant['kuotajkn'] = $kuotajkn;
                          $data_ant['sisakuotanonjkn'] = $sisakuotanonjkn;
                          $data_ant['kuotanonjkn'] = $kuotanonjkn;
                          $data_ant['keterangan'] = "Peserta harap 30 menit lebih awal guna pencatatan administrasi.";
          //E: Data kirim ke BPJS API "Tambah Antrean"
           
          //B: Insert/Update ke Log JKN, taskid  -1 custom internal tera
          $cek_data_tambah_antrean = $base->dbQuery("SELECT lwjid, status_code FROM log_waktu_jkn WHERE regpid = ".$data_regpid." AND status = '-1' ");
          if($cek_data_tambah_antrean->fields['lwjid'] != ''){
            $sudah_berhasil = 'f';
            if($cek_data_tambah_antrean->fields['status_code'] == '200' || $cek_data_tambah_antrean->fields['status_code'] == '208'){
              $sudah_berhasil = 't';
            }
            if($kirim_ulang == 't' || $sudah_berhasil != 't'){ // Jika sebelumnya sudah mantap (200) atau sudah ada (208), tidak perlu edit data lagi
              $ok = $base->dbQuery("UPDATE log_waktu_jkn SET
                                              regpid = ".$data_regpid." ,
                                              norm = ".$data_pid." ,
                                              waktu = '".$waktu."' ,
                                              data_request = '".serialize($data_ant)."' ,
                                              modify_id = ".$petugas_id." ,
                                              modify_time = 'NOW()' ,
                                              data_response = '' ,
                                              status_kirim = 'f' ,
                                              status_code = '' ,
                                              completeurl = '' ,
                                              arrheader = ''
                   WHERE regpid = ".$data_regpid." AND status = '-1' ");

              if($ok) {
                if($from_log == 't'){
                  if($kode_update == 3){ // Jikas taskid 3 dan bukan dari mobile JKN, info BPJS tetap tambah_antrean
                    if($this->sub_get_config_send_jkn($base,9)){ // Cek config pengiriman
                                                                                        $this->sub_send_log_jkn($base, $kode_booking, -1, $regpid); //Kirim Tambah Antrean
                                                                                }
                                                                  }else return $ok; // khusus dari log, disini hanya simpan saja
                }else{
                  if($this->sub_get_config_send_jkn($base,9)){ // Cek config pengiriman
                                                                          $this->sub_send_log_jkn($base, $kode_booking, -1, $regpid); //Kirim Tambah Antrean
                                                                        }
                }
              }
            }
          }else{
            $ok = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, regpid, norm, waktu, data_request, create_id, create_time, modify_id, modify_time)
            VALUES ('".$kode_booking."', '-1', ".$data_regpid.", ".$data_pid.", '".$waktu."', '".serialize($data_ant)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()')");
            if($ok) {
              if($from_log == 't'){
                                                                if($kode_update == 3){ // Jikas taskid 3 dan bukan dari mobile JKN, info BPJS tetap tambah_antrean
                                                                        if($this->sub_get_config_send_jkn($base,9)){ // Cek config pengiriman
                                                                                $this->sub_send_log_jkn($base, $kode_booking, -1, $regpid); //Kirim Tambah Antrean
                                                                        }
                                                                }else return $ok; // khusus dari log, disini hanya simpan saja
                                                        }else{
                                                                if($this->sub_get_config_send_jkn($base,9)){ // Cek config pengiriman
                                                                        $this->sub_send_log_jkn($base, $kode_booking, -1, $regpid); //Kirim Tambah Antrean
                                                                }
                                                        }
            }
          }

          //E: Insert/Update ke Log JKN, taskid  -1 custom internal tera
        }
      }
      //E: Pasien walk-in
    }
  }

  if($cek_data->fields['lwjid'] != ''){
    if($from_log == 't'){
      if($cek_data->fields['status_code'] == '200' || $cek_data->fields['status_code'] == '208') return false; // Jika dari log tera, jgn rubah klo udh 200 or 208
    }else{
      // jika taskid diatas 3 dan sudah pernah berhasil atau sudah ada di BPJS (208) maka jangan rubah lagi
      if($kode_update > 3 && ($cek_data->fields['status_code'] == '200' || $cek_data->fields['status_code'] == '208')) return false; 
    }

    $ok = $base->dbQuery("UPDATE log_waktu_jkn SET
          regpid = ".$data_regpid." ,
          norm = ".$data_pid." ,
          waktu = '".$waktu."' ,
          data_request = '".serialize($data)."' ,
          modify_id = ".$petugas_id." ,
          modify_time = 'NOW()' ,
          data_response = '' ,
          status_kirim = 'f' ,
          status_code = '' ,
          completeurl = '' ,
          arrheader = '' 
          ".$add_is_non_jkn3."
             WHERE kode_booking = '".$kode_booking."' AND status = '".$kode_update."' ");
  }else{
		//B: jknvalidate
		if($from_sep != ''){
			$add_is_non_jkn1 .= ", is_from_verif ";
			$add_is_non_jkn2 .= ", 't'";

      //B: autosep_vclaim
      if($from_sep == 'tt') // jika "t" nya 2, maka dari auto SEP
      {
        $add_is_non_jkn1 .= ", is_from_autosep ";
        $add_is_non_jkn2 .= ", 't'";
      }
      //E: autosep_vclaim
		}
		//E: jknvalidate

    $ok = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, regpid, norm, waktu, data_request, create_id, create_time, modify_id, modify_time ".$add_is_non_jkn1.")
      VALUES ('".$kode_booking."', '".$kode_update."', ".$data_regpid.", ".$data_pid.", '".$waktu."', '".serialize($data)."', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()' ".$add_is_non_jkn2.")");
  }

  if($kode_update == 3 && $is_checkin_mobile == 't'){
    return false; // di return false jika registrasi JKN sudah checkin dari HP, supaya ga ngirim taskid 3
  }else{
    return $ok;
  }
     
  } /*}}}*/

  function sub_send_log_jkn($base, $kode_booking, $kode_update, $regpid = '') /*{{{*/
  {
    
  //if($this->S['userdata']->pid == 1) $base->db->debug = true;
  $conf_non_jkn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pengiriman_taskid_non_jkn'");

  if($regpid != ''){
    if(trim(strtolower($conf_non_jkn)) != 't'){ // Jika NON JKN dibuat tidak ngirim
      if($kode_update != 99){
        $is_non_jkn = $base->dbGetOne("SELECT regpid FROM regpatient WHERE regpid = ".$regpid." 
            AND (ifirm_id NOT IN (".$this->ifirm_bpjs_hardcode.") OR ifirm_id IS NULL)");
        if($is_non_jkn != ''){ // Jika NON JKN
          $response['metadata']['code'] = -997;
          $response['metadata']['message'] = 'Gagal mengirimkan data, konfigurasi pengiriman NON JKN bernilai false';
                                        $resp = serialize($this->_replace_karakter($response, "'", "`"));
                                        $skip = 't';
        }
      }else{
        $data_send = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a WHERE a.kode_booking = '".$kode_booking."' AND a.status = '".$kode_update."' ");
        if($data_send->fields['is_non_jkn'] == 't'){
          $response['metadata']['code'] = -997;
                                        $response['metadata']['message'] = 'Gagal mengirimkan data, konfigurasi pengiriman NON JKN bernilai false';
                                        $resp = serialize($this->_replace_karakter($response, "'", "`"));
                                        $skip = 't';
        } 
      }
    }

    if($kode_booking == ''){
      //Cek dgn acuan jika dari mobile JKN datanya ada di perjanjian backup dan kartu JKN tidak kosong
      $cek_is_mobile_jkn = $base->dbGetOne("SELECT kode_booking_jkn FROM perjanjian_for_backup WHERE regpid = ".$regpid." AND delete_note = 'registered' AND no_kartu_jkn IS NOT NULL");
      if($cek_is_mobile_jkn){ // Jika data dari mobile JKN
              $real_kode_booking = $cek_is_mobile_jkn;
      }
      else{ // Jika walk-in (Bukan dari mobile JKN)
              $real_kode_booking = $base->dbGetOne("SELECT kode_booking_jkn FROM regpatient WHERE regpid = ".$regpid);
      }

      $kode_booking = $real_kode_booking;
    }
  }

  $data_send = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a WHERE a.kode_booking = '".$kode_booking."' AND a.status = '".$kode_update."' ");
  if($data_send->EOF){
    $data_return['msg'] = 'Data tidak ditemukan di log';
    $data_return['status_code'] = '400';
    return $data_return;
  }else{

    if($kode_update == 3 || $kode_update == 6 || $kode_update == 7){
      //Jika taskid 6 atau 7, Cek taskid 3 s/d 5 nya
      if($kode_update == 6) $ls_status = " AND a.status IN ('3', '4', '5') ";
      elseif($kode_update == 7) $ls_status = " AND a.status IN ('6') ";
      elseif($kode_update == 3) $ls_status = " AND a.status IN ('1','2') AND a.kode_booking_asal IS NOT NULL ";
      $cek_data_lama = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a 
                WHERE a.kode_booking = '".$kode_booking."' 
                  {$ls_status}
                  AND (a.status_code NOT IN ('200','208') OR a.status_code IS NULL)"); // 200 => OK, 208 => Terdpt duplikasi Kode alias sudah ada di bpjs
      if(!$cek_data_lama->EOF){
        while(!$cek_data_lama->EOF){
          if($skip != 't'){
            $txt_param = (unserialize($cek_data_lama->fields['data_request']));
                              if(count($txt_param) > 0){ // Kalo data taskid antara 3,4,5 belum terkirim dan ada data request nya
              $response['metadata']['code'] = -998;
              $response['metadata']['message'] = 'Terdapat data taskid '.$cek_data_lama->fields['status'].' pada kode booking '.$kode_booking.' belum selesai terkirim';
              $resp = serialize($this->_replace_karakter($response, "'", "`"));
              $skip = 't';
            }
          }else{
            break;
          }
          $cek_data_lama->moveNext();
        }
      }
    }

    $uid            = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'");
                $pas            = $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'");
                $user_key       = $base->dbgetOne("select data from configs_rs where confname='user_key_jkn'");
                $uri            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'");
                $data           = json_encode(unserialize($data_send->fields['data_request']));
                $batas_waktu    = $this->batas_waktu_akses_jkn; // Limit dlm detik
                if($kode_update == -1){ // Tambah Antrean
                        $completeurl    = $uri."antrean/add";
                }else{ // Update Waktu ANtrean
                        $completeurl    = $uri."antrean/updatewaktu";
                }
                $timestmp       = time();
                $session = curl_init($completeurl);
                $arrheader =  array(
                        'X-cons-id: '.$uid,
                        'X-timestamp: '.$timestmp,
                        'X-signature: '.$this->HashBPJS($base),
                        'user_key: '.$user_key,
                        'Accept: application/json'
                );
    
    //$this->myprint_r($arrheader);
    //$this->myprint_r($completeurl);
    //$this->myprint_r($data);
    if($skip != 't'){ 
      curl_setopt($session , CURLOPT_URL, $completeurl);
      curl_setopt($session , CURLOPT_VERBOSE, 0);
      curl_setopt($session , CURLOPT_HTTPHEADER, $arrheader);
      curl_setopt($session , CURLOPT_RETURNTRANSFER, true);
      curl_setopt($session , CURLOPT_CUSTOMREQUEST, "POST");
      curl_setopt($session , CURLOPT_POSTFIELDS,$data);
      curl_setopt($session , CURLOPT_FOLLOWLOCATION , true);
      curl_setopt($session , CURLOPT_HTTP_VERSION , CURL_HTTP_VERSION_1_1);

      curl_setopt($session,CURLOPT_CONNECTTIMEOUT,$batas_waktu); //Limit 
            curl_setopt($session,CURLOPT_TIMEOUT,$batas_waktu); //Limit 

      $result = curl_exec($session);
    
      //var_dump($result);
      //echo "<hr>";
    
      if(curl_errno($session) == 28){ // cek apakah si waktu akses url na melebihi batas waktu
        $response['metadata']['code'] = -999;
              $response['metadata']['message'] = 'Waktu akses lebih dari waktu yang ditentukan ('.$batas_waktu.' detik) ';
      }else{
        $response = json_decode($result, true);
      }

      curl_close($session);  // Seems like good practice
      if(is_array($response)){
        $resp = serialize($this->_replace_karakter($response, "'", "`"));
      }else{
        $resp = str_replace("'", "`", $response);
      }

    }
    $ok = $base->dbQuery("UPDATE log_waktu_jkn SET
                                        data_response = '".$resp."' ,
                                        status_kirim = 't' ,
                                        status_code = '".$response['metadata']['code']."' ,
                                        completeurl = '".$completeurl."' ,
                                        arrheader = '".serialize($arrheader)."'
             WHERE kode_booking = '".$kode_booking."' AND status = '".$kode_update."' ");
    if($ok){
      $data_return['msg'] = $response['metadata']['message'];
      $data_return['status_code'] = $response['metadata']['code'];
      return $data_return;
    }else{
      $data_return['msg'] = 'Gagal simpan data';
      $data_return['status_code'] = '400';
      return $data_return;
    }
    }
  
  } /*}}}*/

  function sub_getCheckIn($base) /*{{{*/
  {
  $check_auth = $this->check_authorization_jkn($base, $return_type);

  if($check_auth == false) {
    $message        = 'OK'; //default
                $code             = 200; //default
                $kodebooking      = $this->get_var('kodebooking');
    $waktu            = $this->get_var('waktu');

    if($kodebooking != ''){
      $rs = $base->dbQuery("SELECT a.* FROM perjanjian a WHERE TRIM(a.kode_booking_jkn) = '".trim($kodebooking)."' ");
      if($rs->EOF){
        $code           = 201;
                          $message        = "Tidak terdapat data dengan kode booking '".trim($kodebooking)."'";
      }else{
        if($rs->fields['is_checkin_jkn'] == 't'){
          $waktu_checkin  = date('d F Y, H:i:s', @intval($rs->fields['checkin_time_jkn'])/1000 );
          $code           = 201;
                                  $message        = "Kode booking ".trim($kodebooking)." sudah melakukan Checkin pada ".$waktu_checkin;
        }elseif($rs->fields['is_checkin_jkn_manual'] == 't'){ // Jika dari manual checkin oleh pihak RS
          $data_ser = unserialize($rs->fields['data_checkin_jkn_manual']);
          $waktu_checkin  = date('d F Y, H:i:s', @intval($data_ser['waktu_checkin'])/1000 );
          $code           = 201;
                                        $message        = "Kode booking ".trim($kodebooking)." sudah melakukan Checkin Manual pada ".$waktu_checkin;
        }else{
          $base->db->beginTrans();
          
          $ok = $base->dbQuery("UPDATE perjanjian SET checkin_time_jkn = '".$waktu."', is_checkin_jkn = 't' WHERE peid = ".$rs->fields['peid']);

          if($ok){
                                                $base->db->commitTrans();
          } else {
            $base->db->rollbackTrans();
                                                $code = 201;
                                                $message = "Gagal update waktu checkin, Harap hubungi bagianm administrasi";
                                        }
        }
      }
    }else{
      $code           = 201;
                        $message        = "kode booking tidak diisi";
    }

    $data_meta['code'] = $code;
          $data_meta['message'] = $message;
          $data['metadata'] = $data_meta;
          die(json_encode($data));
  }
  } /*}}}*/

  function _replace_karakter($arr, $from, $to) /*{{{*/
  {
  if(is_array($arr)){
    $ret_data = array();
    foreach($arr as $k => $v){
      if(is_array($v)){
        $ret_data[$k] = $this->_replace_karakter($v, $from, $to);
      }else{
        $ret_data[$k] = str_replace($from, $to, $v);
      }
    }
    return $ret_data;
  }else{
    return $arr;
  }

  } /*}}}*/

  function sub_cek_noantrian($base, $no_antri = '') /*{{{*/
  {
    //$base->db->debug = true;
    $no_antrian_pendaftaran = strtoupper($this->get_var('no_antrian_pendaftaran',$no_antri));
  $data_antrian = preg_match_all("/[A-Z]+|\d+/", trim($no_antrian_pendaftaran), $matches); // Misahin str dan num, misal A2 jadi [[0]=>A, [1]=>2]
  $kode_kios = $matches[0][0];
  $count = $matches[0][1];
  $from = $this->get_var('from','');
  $regpid = $this->get_var('regpid','');
  if($regpid != '') {
    $reg_date = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);
    $addWaktu = " DATE('".$reg_date."') ";
  }
  else $addWaktu = " DATE(NOW()) ";
        $akktid = $base->dbGetOne("SELECT akktid FROM ant_klik_kiostombol
                                                                WHERE count = ".@intval($count)." AND TRIM(kode) = '".trim($kode_kios)."'
              AND DATE(create_time) = ".$addWaktu);
  if($akktid){
    if($regpid != '') $addSql = " AND regpid <> ".$regpid." ";
    $cek_ant = $base->dbGetOne("SELECT regpid FROM regpatient WHERE DATE(reg_date) = {$addWaktu} {$addSql} AND no_antrian_pendaftaran = '".strtoupper(trim($no_antrian_pendaftaran))."'");
    if($cek_ant != ''){ // sudah digunakan
      $ret['code'] = 201;
      if($regpid != '')
        $ret['message'] = "Data antrian ".$no_antrian_pendaftaran." sudah digunakan di registrasi lain tanggal ".date('d-m-Y',strtotime($reg_date));
      else
        $ret['message'] = "Data antrian ".$no_antrian_pendaftaran." sudah digunakan di registrasi lain hari ini.";
    }else{
      $ret['code'] = 200;
      $ret['akktid'] = $akktid;
    }
  }else{
    $ret['code'] = 201;
    if($regpid != '')
      $ret['message'] = "Data antrian ".$no_antrian_pendaftaran." tidak ditemukan di tanggal ".date('d-m-Y',strtotime($reg_date));
                else
                  $ret['message'] = "Data antrian ".$no_antrian_pendaftaran." tidak ditemukan di hari ini.";
  }
  
    if($from == 'ajax'){
    die(json_encode($ret));
  }
  else{
    return $ret;
  }
  } /*}}}*/

  function sub_crontab_jknv2_antrian($base) /*{{{*/
  {
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$kode_booking = $this->get_var('kode_booking','');
		$tipe = $this->get_var('tipe','');

		if($tipe == 'hapus_data'){
			$bulan_hapus = @intval(preg_replace("/[^0-9]/", "", $this->get_var('bulan_hapus')));
			if($bulan_hapus < 1 || $bulan_hapus == ''){
				die('Gagal Hapus Data, bulan hapus tidak sesuai');
			}else{
				$date_hapus = date("t-m-Y",strtotime("-".$bulan_hapus." month"));
				$ok_hapus = $base->dbQuery("DELETE FROM log_waktu_jkn WHERE DATE(create_time) <= DATE('".$date_hapus."')");
			}
		}else{
			$is_use_jkn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_jkn_mobile'");
			if(trim(strtolower($is_use_jkn)) != 't'){ // Jika tidak menggunakan JKN Mobile
				die('Konfigurasi Penggunaan JKN Mobile tidak di set true');
			}

			$addSql = " AND DATE(a.create_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ";
			if($kode_booking != ''){
				$addSql .= " AND a.kode_booking = '".trim($kode_booking)."' ";
			}

			$rs = $base->dbQuery("SELECT a.*
				FROM log_waktu_jkn a
				WHERE 1=1 {$addSql}
				ORDER BY lwjid DESC");

			if($rs->EOF){
				die('Data LOG tidak ada');
			}else{
				while(!$rs->EOF){
					//B: disamakan dgn kondisi checkist-an laporan log internal
					$txt_param = (unserialize($rs->fields['data_request']));
					$kode_booking = $rs->fields['kode_booking'];
					if(($rs->fields['status'] == '1' || $rs->fields['status'] == '2' || $rs->fields['status'] == '3') && count($txt_param) == 0){
						$kode_booking = '-';
					}

					$dis_kirim = '';
					if($rs->fields['status_code'] == '200' || $rs->fields['status_code'] == '208' || $kode_booking == '-' || $rs->fields['status'] == '-2' || $rs->fields['status'] == '-3' || $rs->fields['is_from_verif'] == 't' || $rs->fields['status'] == '-7'){ // jknvalidate (tambah kondisi is_from_verif) // icare_jkn (tambah -7)
						$dis_kirim = 'none';
					}
					//E: disamakan dgn kondisi checkist-an laporan log internal

					if($dis_kirim != 'none'){
						$ls_lwjid .= $rs->fields['lwjid'].",";
					}

					$rs->moveNext();
				}
				if($ls_lwjid != ''){
					$this->sub_act_send_back_jkn_mobile($base,$ls_lwjid);
				}else{
					die('Tidak ada data yang perlu dikirim ulang');
				}
			}
		}
  } /*}}}*/

  function sub_monitoring_pengiriman($base)  /*{{{*/
  {
    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$excel = $this->get_var('excel');
		$print = $this->get_var('print');

		if($excel == 't'){
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=monitoring_pengiriman_jkn.xls');
			$tpl = $base->_get_tpl('bpjs/monitoring_pengiriman_jkn_prn.html');
			$filename       = $base->kcfg['basedir']."/images/style.css";
			$fd             = fopen ($filename, "r");
			$css            = fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'        , $css);
			$tpl->defineDynamicBlock(array('XLSHIDE'));
			$tpl->assign('XLSHIDE', '');
		}elseif($print == 't'){
			$tpl = $base->_get_tpl('bpjs/monitoring_pengiriman_jkn_prn.html');
		}else{
			$tpl = $base->_get_tpl('bpjs/monitoring_pengiriman_jkn.html');
		}

		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$kode_booking_get = $this->get_var('kode_booking');
		$task_id = $this->get_var('task_id','');
		$kode_respon = $this->get_var('kode_respon','');
		$status_pengiriman = $this->get_var('status_pengiriman','');
		$dept = $this->get_var('dept');
		$noreg = $this->get_var('no_reg');
		$norm = $this->get_var('no_rm');

		$rs_dept = $base->dbQuery("SELECT name_formal, did FROM department WHERE bpjs_dept_code IS NOT NULL AND bpjs_dept_code <> '' ORDER BY name_formal");
		$cbdept = $rs_dept->getMenu2('dept', $dept,true, false, 0, 'class="textbox" id="dept"');

		$addSql = " AND DATE(a.create_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ";
		$vfilter = " <b>Periode </b> : ".date('d M Y',strtotime($tgl1))." s/d ".date('d M Y',strtotime($tgl2))."<br>";

		if(trim($kode_booking_get) != ''){
			$addSql .= " AND trim(a.kode_booking) = '".trim($kode_booking_get)."' ";
			$vfilter .= " <b>Kode Booking </b> : ".trim($kode_booking_get)."<br>";
		}

		if($task_id != ''){
			$addSql .= " AND a.status = '".$task_id."' ";
			if($task_id != '-1' && $task_id != '-2' && $task_id != '-3' && $task_id != '-4' && $task_id != '-5' && $task_id != '-6' && $task_id != '-7') { // antfarm_jkn (tambah -5) // jknvalidate (tambah -6) // icare_jkn (tambah -7)
				$vfilter .= " <b>Jenis Pengiriman </b> : Task ID ".$task_id."<br>";
			} else if($task_id == -1) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (Tambah Antrean WS BPJS)<br>";
			} else if($task_id == -2) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (API Rujukan [Kebutuhan Pengecekan Jenis Kunjungan])<br>";
			} else if($task_id == -3) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (API SEP [Kebutuhan Pengecekan Jenis Kunjungan])<br>";
			} else if($task_id == -4) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (Batal Antrean WS BPJS)<br>";
			//B: antfarm_jkn
			} else if($task_id == -5) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (Tambah Antrean Farmasi WS BPJS)<br>";
			//E: antfarm_jkn

			//B: jknvalidate
			} else if($task_id == -6) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (API Rujukan Jumlah SEP)<br>";
			//E: jknvalidate

			//B: icare_jkn
			} else if($task_id == -7) {
				$vfilter .= " <b>Jenis Pengiriman </b> : (API iCare JKN)<br>";
			} //E: icare_jkn
		}

		if($kode_respon != ''){
			if($kode_respon == 99){
				$addSql .= " AND COALESCE(a.status_code,'0') <> '200' ";
				$vfilter .= " <b>Kode Respon </b> : Selain 200 <br>";
			}elseif($kode_respon == 98){
				$addSql .= " AND COALESCE(a.status_code,'0') <> '200' AND COALESCE(a.status_code,'0') <> '208' ";
				$vfilter .= " <b>Kode Respon </b> : Selain 200 & 208 <br>";
			}else{
				$addSql .= " AND a.status_code = '".$kode_respon."' ";
				$vfilter .= " <b>Kode Respon </b> : ".$kode_respon." <br>";
			}
		}

		if($status_pengiriman != ''){
			$addSql .= " AND a.status_kirim = '".$status_pengiriman."' ";
			if($status_pengiriman == 't')
				$vfilter .= " <b>Status Pengiriman</b> : Sudah Terkirim <br>";
			else
				$vfilter .= " <b>Status Pengiriman</b> : Belum Terkirim <br>";
		}

		if($dept != ''){
			$addSql .= " AND (CASE WHEN aa.regpid IS NOT NULL
				THEN ac.did
				ELSE bc.did
			END) = ".$dept;
			$vfilter .= " <b>Department</b> : ".$base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$dept)." <br>";
		}

		if($noreg != ''){
			$addSql .= " AND (CASE WHEN aa.regpid IS NOT NULL
					THEN ab.no_reg
					ELSE bb.no_reg
				END) = '".trim($noreg)."' ";
			$vfilter .= " <b>No. Reg</b> : ".trim($noreg)." <br>";
		}

		if($norm != ''){
			// B: jknvalidate
			/*
			$addSql .= " AND COALESCE((CASE WHEN aa.regpid IS NOT NULL
					THEN ab.pid
					ELSE bb.pid
				END),d.pid) = ".(preg_replace("/[^0-9]/", "", $norm ))." ";
			*/
			$addSql .= " AND COALESCE((CASE WHEN aa.regpid IS NOT NULL
					THEN ab.pid
					WHEN ab.regpid IS NULL AND bb.regpid IS NULL AND a.norm IS NOT NULL THEN a.norm
					ELSE bb.pid
				END),d.pid) = ".(preg_replace("/[^0-9]/", "", $norm ))." ";
			// E: jknvalidate
			$vfilter .= " <b>No. RM</b> : ".$norm." <br>";
		}

  $sql = "SELECT a.*
        , (CASE WHEN a.create_id = -9999 THEN 'CRONTAB' ELSE get_name(a.create_id) END) as nama_buat
        , (CASE WHEN a.modify_id = -9999 THEN 'CRONTAB' ELSE get_name(a.modify_id) END) as nama_modify 
        , b.count, b.kode, d.name_real as nama_cancel, format_rm(d.pid) as no_rm_cancel
        , (CASE WHEN aa.regpid IS NOT NULL
                                   THEN aa.regpid
                                   ELSE ab.regpid
                                END) as regpid
                                , (CASE WHEN aa.regpid IS NOT NULL
                                   THEN ab.no_reg
                                   ELSE bb.no_reg
                                END) as no_reg
                                , (CASE WHEN aa.regpid IS NOT NULL
                                   THEN (CASE WHEN ab.pid = 0 THEN ab.nama_bebas ELSE get_name(ab.pid) END)
																		WHEN ab.regpid IS NULL AND bb.regpid IS NULL AND a.norm IS NOT NULL THEN get_name(a.norm) -- jknvalidate
                                   ELSE (CASE WHEN bb.pid = 0 THEN bb.nama_bebas ELSE get_name(bb.pid) END)
                                END) as nama_pasien
                                , (CASE WHEN aa.regpid IS NOT NULL
                                   THEN format_rm(ab.pid)
																		WHEN ab.regpid IS NULL AND bb.regpid IS NULL AND a.norm IS NOT NULL THEN format_rm(a.norm) -- jknvalidate
                                   ELSE format_rm(bb.pid)
                                END) as no_rm
                                , (CASE WHEN aa.regpid IS NOT NULL
                                   THEN ac.name_formal
                                   ELSE bc.name_formal
                                END) as dept
        FROM log_waktu_jkn a 
        LEFT JOIN ant_klik_kiostombol b ON (b.kode_booking_jkn = COALESCE(a.kode_booking_asal, a.kode_booking))

        -- Relasi cancel regis --
                                LEFT JOIN regcancel c ON (a.regpid = c.regpid)
                                LEFT JOIN person d ON (c.pid = d.pid)

                                -- Relasi dari JKN Mobile --
                                LEFT JOIN perjanjian_for_backup aa ON (aa.regpid = a.regpid)
                                LEFT JOIN regpatient ab ON (aa.regpid = ab.regpid AND aa.delete_note = 'registered')
                                LEFT JOIN department ac ON (ab.current_dept_nr = ac.did)

                                -- Relasi NON JKN atau JKN offline --
                                LEFT JOIN regpatient bb ON (bb.regpid = a.regpid)
        LEFT JOIN department bc ON (bb.current_dept_nr = bc.did)

        WHERE 1=1 {$addSql}
        ORDER BY lwjid DESC";

  if($excel == 't' || $print == 't'){ 
    $rs = $base->dbQuery($sql);
    $tpl->assign('PREVNEXT','');
  }
  else {
    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
    $data_perpage = 100;
		$p = new TeraNavbar($base);
		$rsn = $rs = $p->Execute($sql,$data_perpage,$data_perpage);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $data_perpage)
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

	if($rs->EOF){
		$tpl->assign('row','<tr><td colspan="10" align="center">Tidak Ada Data</td></tr>');
  }else{
    /*
    $ls_kode_booking = '';
    while(!$rs->EOF){
      $ls_kode_booking .= "'".$rs->fields['kode_booking']."',";
      $rs->moveNext();
    }

    if($ls_kode_booking) {
      $ls_kode_booking = substr($ls_kode_booking,0,-1);

      $rs_pasien = $base->dbQuery("SELECT a.kode_booking_jkn,a.regpid, b.no_reg
             , (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE get_name(b.pid) END) as nama_pasien
             , format_rm(b.pid) as no_rm
             , c.name_formal as dept
          FROM perjanjian_for_backup a
          JOIN regpatient b ON (a.regpid = b.regpid AND a.delete_note = 'registered')
          JOIN department c ON (b.current_dept_nr = c.did)
          WHERE a.kode_booking_jkn IN (".$ls_kode_booking.")
             UNION ALL 
             SELECT b.kode_booking_jkn,b.regpid, b.no_reg
                                     , (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE get_name(b.pid) END) as nama_pasien
                                     , format_rm(b.pid) as no_rm
                                     , c.name_formal as dept
                                        FROM regpatient b
                                        JOIN department c ON (b.current_dept_nr = c.did)
          WHERE b.kode_booking_jkn IN (".$ls_kode_booking.")");
      while(!$rs_pasien->EOF){
        $data_pasien[$rs_pasien->fields['kode_booking_jkn']]['nama_pasien'] = $rs_pasien->fields['nama_pasien'];
        $data_pasien[$rs_pasien->fields['kode_booking_jkn']]['no_rm'] = $rs_pasien->fields['no_rm'];
                                $data_pasien[$rs_pasien->fields['kode_booking_jkn']]['dept'] = $rs_pasien->fields['dept'];
                                $data_pasien[$rs_pasien->fields['kode_booking_jkn']]['no_reg'] = $rs_pasien->fields['no_reg'];
        $rs_pasien->moveNext();
      }
    }
    $rs->moveFirst();
     */

    $no = ($this->get_var('row',0)*$data_perpage) + 1;
    while(!$rs->EOF){
      $data_pasien[$rs->fields['kode_booking']]['nama_pasien'] = $rs->fields['nama_pasien'];
                        $data_pasien[$rs->fields['kode_booking']]['no_rm'] = $rs->fields['no_rm'];
                        $data_pasien[$rs->fields['kode_booking']]['dept'] = $rs->fields['dept'];
                        $data_pasien[$rs->fields['kode_booking']]['no_reg'] = $rs->fields['no_reg'];

      $txt_param = (unserialize($rs->fields['data_request']));
      if($print != 't' && $excel != 't'){
                          if(is_array($txt_param)){
                                  $req = $this->_munculin_json($txt_param);
                          }else{
                                  $req = $txt_param;
                          }
      }

      $txt_response = (unserialize($rs->fields['data_response']));
      if($print != 't' && $excel != 't'){
                          if(is_array($txt_response)){
                                  $res = $this->_munculin_json($txt_response);
                          }else{
                                  if($txt_response)
                                          $res = $txt_response;
                                  else
                                          $res = htmlentities($rs->fields['data_response']);
                          }
      }
      $head = '';
                        $txt_header = (unserialize($rs->fields['arrheader']));
                        if(is_array($txt_header)){
                                foreach($txt_header as $k => $v){
                                        $head .= $v."<br>";
                                }
                        }else{
                                $head = $txt_header;
                        }
      
      if($rs->fields['status'] == '1' && ($rs->fields['create_id'] == 0) || $rs->fields['create_id'] == '') {
        $rs->fields['nama_buat'] = 'KiosK';
      }
      if($rs->fields['status'] == '1' || $rs->fields['status'] == '2'){
        if($rs->fields['count'] != ''){
          $rs->fields['nama_buat'] .= ' ['.$rs->fields['kode'].$rs->fields['count'].']';
        }
      }

      $nama_user = $rs->fields['nama_buat'];
      if($rs->fields['modify_id'] != $rs->fields['create_id']){
        $nama_user = "<b>User Create :</b> ".$rs->fields['nama_buat']."<br><b>User Modify :</b> ".$rs->fields['nama_modify'];
      }

      $waktu = date('d F Y H:i:s',strtotime($rs->fields['create_time']));
      if($rs->fields['create_time'] != $rs->fields['modify_time']){
        $waktu = "<b>Create Time :</b> ".date('d F Y H:i:s',strtotime($rs->fields['create_time']))."<br><b>Modify Time :</b> ".date('d F Y H:i:s',strtotime($rs->fields['modify_time']));
      }
      
      $status = $rs->fields['status'];
      if($status == -1) $status = "(Tambah Antrean)";
			elseif($status == -2) $status = "(API Rujukan)";
			elseif($status == -3) $status = "(API SEP)";
			elseif($status == -4) $status = "(Batal Antrean)";
			elseif($status == -5) $status = "(Tambah Antrean Farmasi)"; //antfarm_jkn
			elseif($status == -6) $status = "(API Rujukan Jumlah SEP)"; //jknvalidate
			elseif($status == -7) $status = "(API iCare JKN)"; //icare_jkn

      $dis_detail = '';
      if(count($txt_param) == 0){
        $dis_detail = 'none';
      }

      $kode_booking = $rs->fields['kode_booking'];

			//B: jknvalidate
			$txt_no_sep = '';
			if($rs->fields['no_sep'] != ''){
				$txt_no_sep = "<br><i style='color:red;font-size:7pt;'>".$rs->fields['no_sep']."</i>";
			}
			//E: jknvalidate

      if(($rs->fields['status'] == '1' || $rs->fields['status'] == '2' || $rs->fields['status'] == '3') && count($txt_param) == 0){
        $kode_booking = '-';
      }

      $bg = '';
      if($rs->fields['status_kirim'] != 't') $bg = "#ffd1d1";

      $dis_kirim = '';
      if($rs->fields['status_code'] == '200' || $rs->fields['status_code'] == '208' || $kode_booking == '-'){
        $dis_kirim = 'none';
      }

      $short_url = '';
      if($rs->fields['completeurl'] != ''){
        $short_url = str_replace("https://apijkn-dev.bpjs-kesehatan.go.id","",$rs->fields['completeurl']);
      }

      $nama_pasien = $no_reg = '';
      if($data_pasien[$rs->fields['kode_booking']]['nama_pasien'] != ''){
        $nama_pasien = $data_pasien[$rs->fields['kode_booking']]['nama_pasien']." [".$data_pasien[$rs->fields['kode_booking']]['no_rm']."]";
        $no_reg = $data_pasien[$rs->fields['kode_booking']]['no_reg'];
      }elseif($rs->fields['nama_cancel'] != ''){
        $nama_pasien = $rs->fields['nama_cancel']." [".$rs->fields['no_rm_cancel']."]";
        $no_reg = 'Batal Regis';
      }

                        $tpl->assignDynamic('row',array(
                                'VNO'           => $no,
                                'VLWJID'        => $rs->fields['lwjid'],
        'VNOORDER'      => $kode_booking,
        'VNOORDER_ASLI' => $rs->fields['kode_booking'],
                                'VUSER'         => $nama_user,
                                'VCREATE_TIME'  => $waktu,
                                'VURL'          => $short_url,
                                'VREQUEST'      => "<b>Complete URL : </b> ".$rs->fields['completeurl']."<br><b>Request : </b><br>".$req,
                                'VRESPONSE'     => $res,
        'VHEADER'       => $head,
        'VTASKID' => $status,
        'VSTATUS_KIRIM' => ($rs->fields['status_kirim'] == 't') ? 'T' : 'F',
        'VCODE_STATUS'  => $rs->fields['status_code'],
        'VDISDETAIL'  => $dis_detail,
        'VBG'   => $bg,
        'VDISKIRIM' => $dis_kirim,
        'CHK_SEND_BACK' => ($dis_kirim == 'none') ? '' : '<input type="checkbox" name="kirim_ulang['.$rs->fields['lwjid'].']" id="kirim_ulang_'.$rs->fields['lwjid'].'" onClick="chk_kirim(this.value);" value="'.$rs->fields['lwjid'].'" class="kirim_ulan_chk" style="display:{VDISKIRIM};" />',
        'VPASIEN' => $nama_pasien,
        'VNO_REG' => $no_reg,
        'VPOLI'   => $data_pasien[$rs->fields['kode_booking']]['dept'],
        'VMESSAGE'  => $txt_response['metadata']['message'],

				'TXTNOSEP'      => $txt_no_sep, // jknvalidate
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rs->moveNext();
		}
	}

	$tpl->assign(array(
		'VTGL1'												=> $tgl1,
		'VTGL2'         							=> $tgl2,
    'VKODE_BOOKING' 							=> $kode_booking_get,
    'VSETI'.$task_id 							=> 'selected="selected"',
    'VSELKR'.$kode_respon   			=> 'selected="selected"',
    'VSELST'.$status_pengiriman 	=> 'selected="selected"',
    'VFILTER'     								=> $vfilter,
    'VNO_RM'      								=> $norm,
    'VNO_REG'     								=> $noreg,
    'CBDEPT'      								=> $cbdept,
	));


  /*
                $petugas_id = $this->S['userdata']->pid;
                $data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
    //$this->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, 124127); // hanya di save lokal tanpa kirim karna data belum lengkap
                //$this->sub_send_log_jkn($base, '', 1, $vregpid); // Kirim taskid 1
                //$this->sub_send_log_jkn($base, '', 2, $vregpid); // Kirim taskid 2
                $this->sub_send_log_jkn($base, '', -1, 124140); // Kirim taskid 3
   */
  $this->tpl = $tpl;              
  } /*}}}*/

  function _munculin_json($txt_param) /*{{{*/
  {
                $req = '{';
                foreach($txt_param as $k => $v){
                        if(is_array($v)){
                                $req .= '<br>&nbsp;&nbsp;';
                                $req .= '"'.$k.'": [';
                                $t = '';
                                foreach($v as $k2 => $v2){
                                        $t=1;
                                        if(is_array($v2)){
                                                $req .= '{';
                                                foreach($v2 as $k3 => $v3){
                                                        $req .= '<br>';
                                                        $req .= '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
                                                        $req .= '"'.$k3.'": "'.$v3.'",';
                                                }
                                                $req = substr($req,0,-1);
                                                $req .= '<br>&nbsp;&nbsp;&nbsp;&nbsp;} , ';
                                        }else{
                                                $req .= '{<br>';
                                                $req .= '&nbsp;&nbsp;&nbsp;&nbsp;';
                                                $req .= '"'.$k2.'": "'.$v2.'",';
                                                $req .= '}';
                                        }
                                }
                                if($t == 1)
                                $req = substr($req,0,-2);
                                $req .= '],';
                        }else{
                                $req .= '<br>&nbsp;&nbsp;';
                                $req .= '"'.$k.'": "'.$v.'",';
                        }
                }
                $req = substr($req,0,-1);
                $req .= '<br>}<br>';
                return $req;
  } /*}}}*/

  function sub_act_send_back_jkn_mobile($base, $data_cron='') /*{{{*/
  {
  $data_kirim_ulang = $this->get_var('data_kirim_ulang',$data_cron);
  $petugas_id = ($data_cron != '') ? -9999 : $this->S['userdata']->pid;
  if($data_kirim_ulang != ''){
    $data_kirim_ulang = substr($data_kirim_ulang,0,-1);

    //B: antfarm_jkn
		//$rs = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a WHERE a.lwjid IN (".$data_kirim_ulang.") AND status NOT IN ('-2','-3') ORDER BY a.status::INTEGER ASC");	
    $rs = $base->dbQuery("SELECT aa.* FROM (
                          (SELECT 1 as tipe_urut,a.* FROM log_waktu_jkn a WHERE a.lwjid IN (".$data_kirim_ulang.") AND status NOT IN ('-2','-3','-4','-5','-6','-7')) -- jknvalidate (tambah -6), -- icare_jkn (tambah -7)
                          UNION ALL
                          (SELECT 2 as tipe_urut,a.* FROM log_waktu_jkn a WHERE a.lwjid IN (".$data_kirim_ulang.") AND status IN ('-4','-5'))
                        ) aa ORDER BY aa.tipe_urut ASC, aa.status::INTEGER ASC");
    //E: antfarm_jkn

    $msg = '';
    while(!$rs->EOF){
      $txt_param = (unserialize($rs->fields['data_request']));
      if(count($txt_param) == 0){ // Kalo belum ada parameter jgn dikirim 
        $msg .= "[".$rs->fields['kode_booking']."] => Gagal, belum ada request\n";
      }else{
           if($rs->fields['status_code'] != '200' && $rs->fields['status_code'] != '208'){ // Jika sblumnya belum berhasil atau sudah ada di BPJS (208)
           $ok_save = $this->sub_save_log_jkn_new($base, $rs->fields['kode_booking'], $rs->fields['status'], '', $petugas_id, $rs->fields['regpid'], '', '', 't');
           if($ok_save){
             if($rs->fields['status'] == -1){
                                                $ket = "Tambah Antrean";
                                           }else{
                                            $ket = "taskid ".$rs->fields['status'];
                                           }
             $id_kirim = $rs->fields['status'];
             if($rs->fields['status'] == -1) $id_kirim = 9;
             elseif($rs->fields['status'] == 99) $id_kirim = 8;

             if($this->sub_get_config_send_jkn($base,$id_kirim)){ // Cek config pengiriman
               $ok_send = $this->sub_send_log_jkn($base, $rs->fields['kode_booking'], $rs->fields['status'], $rs->fields['regpid']);
               $msg .= "[".$rs->fields['kode_booking']." ".$ket."] => (".$ok_send['status_code'].") ".$ok_send['msg']."\n";
             }else{
              $msg .= "[400] => Konfigurasi pengiriman ".$ket." tidak bernilai true\n";
             }
           }
         }
      }
      $rs->moveNext();
    }
    $data_ret['code'] = '200';
                $data_ret['msg'] = $msg;
  }else{
    $data_ret['code'] = '400';
    $data_ret['msg'] = 'Tidak Ada Data terkirim !';
  }

  die(json_encode($data_ret));
  } /*}}}*/

  function sub_change_no_antrian($base) /*{{{*/
  {
  $tpl = $base->_get_tpl('bpjs/change_no_antrian.html');
  $noreg = $this->get_var('noreg');
  $act = $this->get_var('act');
  $regpid = $this->get_var('regpid');
  $rs = $base->dbQuery("SELECT a.*, b.name_formal as nama_poli
        , (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE get_name(a.pid) END) as nama_pasien
        , format_rm(a.pid) as no_rm
            FROM regpatient a
            JOIN department b ON (a.current_dept_nr = b.did)
            WHERE a.no_reg = '".$noreg."'");
  
  $tpl->assign(array(
    'VNAMA_PASIEN'    => $rs->fields['nama_pasien'],
    'VNO_RM'    => $rs->fields['no_rm'],
    'VNO_REG'   => $noreg,
    'VPOLI'     => $rs->fields['nama_poli'],
    'VANTRIAN_POLI'   => $rs->fields['no_urut'],
    'VANTRIAN_ASAL'   => ($rs->fields['no_antrian_pendaftaran'] == '') ? '-' : $rs->fields['no_antrian_pendaftaran'],
    'VANTRIAN'    => $rs->fields['no_antrian_pendaftaran'],
    'VREGPID'   => $rs->fields['regpid'],
  ));

  if($act == 'yes'){
    $no_antrian_pendaftaran = strtoupper(trim($this->get_var('no_antrian_pendaftaran')));
    $no_antrian_pendaftaran_asal = $rs->fields['no_antrian_pendaftaran'];
    if($no_antrian_pendaftaran != $no_antrian_pendaftaran_asal) $kirim_ulang = 't';
    else $kirim_ulang = 'f';

    $ok = $base->dbQuery("UPDATE regpatient SET no_antrian_pendaftaran = '".$no_antrian_pendaftaran."' WHERE regpid = ".$regpid);
    $data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
    $petugas_id = $this->S['userdata']->pid;
    $ok_save_jkn = $this->sub_save_log_jkn_new($base, '', 3, $data_req, $petugas_id, $regpid, '', $kirim_ulang); // hanya di save lokal tanpa kirim karna data belum lengkap
    if($ok_save_jkn){
      if($no_antrian_pendaftaran != ''){ // Khusus jika no_antrian_pendaftaran tidak kosong, maka kirim 1 dan 2
        //B: taskid 1
        if($this->sub_get_config_send_jkn($base,1)){ // Cek config pengiriman
                      $ok_send_jkn = $this->sub_send_log_jkn($base, '', 1, $regpid); // Kirim taskid 1
        }else{
                                  $ok_send_jkn['status_code'] = '200'; // Default jika config di false
        }
        //E: taskid 1
      
        //B: taskid 2
        if($this->sub_get_config_send_jkn($base,2)){ // Cek config pengiriman
          if($ok_send_jkn['status_code'] != '-999'){ // Cek jika pengiriman sebelumnya bukan gagal karna waktu akses url na melebihi batas waktu
                        $this->sub_send_log_jkn($base, '', 2, $regpid); // Kirim taskid 2
          }
        }else{
                                  $ok_send_jkn['status_code'] = '200'; // Default jika config di false
                          }
        //E: taskid 2
      }else{
                                $ok_send_jkn['status_code'] = '200'; // Default jika walkin tanpa antrian pendaftaran
                        }

      //B: taskid 3
      if($this->sub_get_config_send_jkn($base,3)){ // Cek config pengiriman
                                if($ok_send_jkn['status_code'] != '-999'){ // Cek jika pengiriman sebelumnya bukan gagal karna waktu akses url na melebihi batas waktu
          $this->sub_send_log_jkn($base, '', 3, $regpid); // Kirim taskid 3
        }
      }else{
                                $ok_send_jkn['status_code'] = '200'; // Default jika config di false
      }
      //E: taskid 3
    }
    if($ok){
      die('<script type="text/javascript">alert("Berhasil Simpan Data");window.close();</script>');
    }else{
      die('<script type="text/javascript">alert("Gagal Simpan Data");window.close();</script>');
    }
  }else{
    if($rs->fields['dsid'] == ''){
      die('<script type="text/javascript">alert("Registrasi bukan termasuk registrasi poli !!");window.close();</script>');
    }
  }

  $this->tpl = $tpl;
  } /*}}}*/

  function _get_kuota_jkn($base, $dsid, $tgl) /*{{{*/
  {
  $ifirm_bpjs = $this->ifirm_bpjs_hardcode; 
    $rs_kuota = $base->dbQuery("SELECT d.kuota_jkn, d.kuota_non_jkn
                                                                , SUM((CASE WHEN c.ifirm_id IN ({$ifirm_bpjs}) THEN 1 ELSE 0 END)) AS jml_jkn_regis
                                                                , SUM((CASE WHEN e.ifirm_id IN ({$ifirm_bpjs}) THEN 1 ELSE 0 END)) AS jml_jkn_janji
                                                                , SUM((CASE WHEN c.ifirm_id NOT IN ({$ifirm_bpjs}) OR (c.ifirm_id IS NULL AND c.regpid IS NOT NULL) THEN 1 ELSE 0 END)) AS jml_nonjkn_regis
                                                                , SUM((CASE WHEN e.ifirm_id NOT IN ({$ifirm_bpjs}) OR (e.ifirm_id IS NULL AND e.peid IS NOT NULL) THEN 1 ELSE 0 END)) AS jml_nonjkn_janji
                                                                FROM department d
                                                                JOIN doctor_schedule b ON (d.did = b.did AND b.dsid = {$dsid})
                                                                LEFT JOIN regpatient c ON (b.dsid = c.dsid AND DATE(c.reg_date) = date('".$tgl."'))
                                                                LEFT JOIN perjanjian e ON (b.dsid = e.dsid AND DATE(e.tgl_janji) = date('".$tgl."'))
                GROUP BY d.kuota_jkn, d.kuota_non_jkn");
  return $rs_kuota;
  } /*}}}*/

  function sub_getStatusAntrean($base) /*{{{*/
  {
  // $base->db->debug = true;
  //$check_auth = false; 
  $check_auth = $this->check_authorization_jkn($base, $return_type);
      if($check_auth == false) {
    $message = 'OK'; //default
    $code = 200; //default
    $kodepoli = $this->get_var('kodepoli');
    $kodedokter = $this->get_var('kodedokter');
    $tanggalperiksa = $this->get_var('tanggalperiksa');
    $jampraktek = $this->get_var('jampraktek');

    //B: Bloking parameter kosong
    if($kodepoli == '' || $kodedokter == '' || $tanggalperiksa == '' || $jampraktek == '')
                {
                        $message = 'Terdapat data yang tidak diisi';
                        $code = 201;
                        $data_meta['message'] = $message;
                        $data_meta['code'] = $code;
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
                }
    //E: Bloking parameter kosong
    
    //B: Bloking poli tidak ditemukan
    if($kodepoli != ''){
      $did = $base->dbQuery("SELECT did,name_formal FROM department WHERE bpjs_dept_code = '{$kodepoli}' ");
      if($did->fields['did'] == ''){
        $message = 'Poli Tidak Ditemukan';
        $code = 201;  
        $data_meta['message'] = $message;
                          $data_meta['code'] = $code;
                          $data['metadata'] = $data_meta;
                          die(json_encode($data));
      }
    }
    //E: Bloking poli tidak ditemukan
    
    //B: Bloking format tanggal
    if  (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalperiksa)  ) {
      $data_meta['code'] = 201;
      $data_meta['message'] = "Format Tanggal Tidak Sesuai, format yang benar adalah yyyy-mm-dd";
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
    //E: Bloking format tanggal
  
    //B: Bloking tanggal lebih kecil dari skrg
    if  ( strtotime(date('d-m-Y',strtotime($tanggalperiksa))) < strtotime(date('d-m-Y')))  {
      $data_meta['code'] = 201;
      $data_meta['message'] = "Tanggal Periksa Tidak boleh lebih kecil dari hari ini ";
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
    //E: Bloking tanggal lebih kecil dari skrg
  
    //B: Check Jadwal (disamakan dgn getAntrean)
    $hari_ke      = DATE('N', strtotime($tanggalperiksa));
                $jampraktek_  = explode("-", $jampraktek);
                $waktumulai       = explode(":", $jampraktek_[0]);
                $waktuakhir       = explode(":", $jampraktek_[1]);
    $sql_chk_jadwal  = "SELECT
                    dsid, get_doctor_name(a.pid) as nama_dokter
                    FROM
                      doctor_schedule a
                        JOIN department b ON a.did = b.did
                        join doctor_dept dd on b.did = b.did
                        join emp e on e.empid = dd.empid
                    WHERE
                      b.bpjs_dept_code = '".$kodepoli."'
                      AND a.weekday = $hari_ke
                      and e.kd_dpjp = ".$kodedokter."
                      and a.pid = e.pid
                      and (a.start_hour < $waktumulai[0] or (a.start_hour = $waktumulai[0] and a.start_minute <= $waktumulai[1] ) )
                      and (a.end_hour > $waktuakhir[0] or (a.end_hour = $waktuakhir[0] and a.end_minute >= $waktuakhir[1] ) )
                    LIMIT 1";
    $dsid = $base->dbQuery($sql_chk_jadwal);

    if($dsid->fields['dsid'] == ''){
      $data_meta['code'] = 201;
                        $data_meta['message'] = "Jadwal dokter tidak ditemukan";
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
    }
    //E: Check Jadwal (disamakan dgn getAntrean)

    $rs = $base->dbQuery("SELECT MAX(aa.antrean_tertinggi) as antrean_tertinggi 
              , SUM(aa.jml_pulang) as jml_pulang
              , SUM(aa.jml_completed) as jml_completed
              , SUM(aa.antreanpanggil) as antreanpanggil
              , SUM(aa.total_antrean) as total_antrean
              FROM (
          (SELECT MAX(a.no_urut) as antrean_tertinggi
          , SUM(CASE WHEN a.is_discharged IS TRUE THEN 1 ELSE 0 END) as jml_pulang
          , SUM(CASE WHEN a.is_discharged IS NOT TRUE AND a.patient_status = '2' THEN 1 ELSE 0 END) as jml_completed
          , (SELECT MAX(aa.no_urut) as antreanpanggil
                                                FROM regpatient aa
                                                WHERE aa.dsid = {$dsid->fields['dsid']}
            AND DATE(aa.reg_date) = DATE('".$tanggalperiksa."')
            AND aa.patient_status = '1'
            AND aa.is_discharged IS NOT TRUE
             ) as antreanpanggil
          , COUNT(a.regpid) as total_antrean
          FROM regpatient a
          WHERE a.dsid = {$dsid->fields['dsid']} 
          AND DATE(a.reg_date) = DATE('".$tanggalperiksa."') ) 
               UNION ALL
          (SELECT MAX(a.urutan) as antrean_tertinggi
          , 0 as jml_pulang
          , 0 as jml_completed
          , 0 as antreanpanggil
          , COUNT(a.peid) as total_antrean
          FROM perjanjian a
          WHERE a.dsid = {$dsid->fields['dsid']}
          AND DATE(a.tgl_janji) = DATE('".$tanggalperiksa."') )
               ) aa
          ");

    $rs_kuota = $this->_get_kuota_jkn($base, $dsid->fields['dsid'], $tanggalperiksa);
                $sisakuotajkn = $rs_kuota->fields['kuota_jkn'] - ($rs_kuota->fields['jml_jkn_regis'] + $rs_kuota->fields['jml_jkn_janji']);
                $kuotajkn = $rs_kuota->fields['kuota_jkn'];
                $sisakuotanonjkn = $rs_kuota->fields['kuota_non_jkn'] - ($rs_kuota->fields['jml_nonjkn_regis'] + $rs_kuota->fields['jml_nonjkn_janji']);
                $kuotanonjkn = $rs_kuota->fields['kuota_non_jkn'];

    $data_ret['namapoli']     = $did->fields['name_formal'];
    $data_ret['namadokter']   = $dsid->fields['nama_dokter'];
    $data_ret['totalantrean'] = @intval($rs->fields['total_antrean']); // Total Antrean
    // sisaantrean = Jumlah antrian dikurang yg sudah pulang dan sudah completed
    $data_ret['sisaantrean']  = @intval($rs->fields['total_antrean']) - @intval($rs->fields['jml_pulang']) - @intval($rs->fields['jml_completed']);
    $data_ret['antreanpanggil'] = $rs->fields['antreanpanggil']; // Pasien dgn patient_status = 1 (Engaged) dan belum pulang
    $data_ret['sisakuotajkn']   = @intval($sisakuotajkn);
    $data_ret['kuotajkn']   = @intval($kuotajkn);
    $data_ret['sisakuotanonjkn']  = @intval($sisakuotanonjkn);
    $data_ret['kuotanonjkn']  = @intval($kuotanonjkn);
    $data_ret['keterangan']   = "";

    $data_meta['message'] = $message;
                $data_meta['code']    = $code;
                $data['response'] = $data_ret;
    $data['metadata'] = $data_meta;

    die(json_encode($data));
  }  
  } /*}}}*/

  function sub_getSisaAntrean($base) /*{{{*/
  {
  // $base->db->debug = true;
        //$check_auth = false;
        $check_auth = $this->check_authorization_jkn($base, $return_type);
        if($check_auth == false) {
                $message = 'OK'; //default
    $code = 200; //default
    $kodebooking = $this->get_var('kodebooking');

    //B: Bloking parameter kosong
                if($kodebooking == '')
                {
                        $message = 'Terdapat data yang tidak diisi';
                        $code = 201;
                        $data_meta['message'] = $message;
                        $data_meta['code'] = $code;
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
                }
    //E: Bloking parameter kosong
    
    //B: Cek di Hari H Pelayanan
    $rs_ant = $base->dbQuery("SELECT a.peid as id, a.urutan, a.dsid, 1 as stat FROM perjanjian a WHERE DATE(a.tgl_janji) = DATE(NOW()) AND TRIM(a.kode_booking_jkn) = '".trim($kodebooking)."'
          UNION ALL
             SELECT a.peid as id, a.urutan, a.dsid, 2 as stat FROM perjanjian_for_backup a WHERE DATE(a.tgl_janji) = DATE(NOW()) AND TRIM(a.kode_booking_jkn) = '".trim($kodebooking)."'
                                        UNION ALL
             SELECT a.regpid as id, a.urutan, a.dsid, 3 as stat FROM regpatient a WHERE DATE(a.reg_date) = DATE(NOW()) AND TRIM(a.kode_booking_jkn) = '".trim($kodebooking)."'");
    if($rs_ant->EOF){
      $message = 'Kode Booking tidak ditemukan di hari ini';
                        $code = 201;
                        $data_meta['message'] = $message;
                        $data_meta['code'] = $code;
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
    }
    //E: Cek di Hari H Pelayanan

    $rs = $base->dbQuery("SELECT 
                                         (SELECT MAX(aa.no_urut) as antreanpanggil
                                                FROM regpatient aa
                                                WHERE aa.dsid = {$rs_ant->fields['dsid']}
                                                AND DATE(aa.reg_date) = DATE(NOW())
                                                AND COALESCE(aa.patient_status,'0') = '1'
                                                AND aa.is_discharged IS NOT TRUE
                                           ) as antreanpanggil
          , b.name_formal as dept_name
          , get_doctor_name(c.pid) as doctor_name
          , c.spare_time
          FROM (
            SELECT xx.regpid as id, xx.dsid, xx.current_dept_nr as did 
            FROM regpatient xx 
            WHERE xx.dsid = {$rs_ant->fields['dsid']} AND DATE(xx.reg_date) = DATE(NOW())
            UNION ALL
            SELECT yy.peid as id, yy.dsid, yy.did
            FROM perjanjian yy
            WHERE yy.dsid = {$rs_ant->fields['dsid']} AND DATE(yy.tgl_janji) = DATE(NOW())
          ) a
          JOIN department b ON (a.did = b.did)
          JOIN doctor_schedule c ON (a.dsid = c.dsid)
          GROUP BY b.name_formal, get_doctor_name(c.pid), c.spare_time");
    //sisaantrean di API ini adalah menghitung berapa antrean aktif lagi untuk dilayani, jika sudah lewat maka diisi 0 
    $sisa_antrian = $base->dbGetOne("SELECT COUNT(a.regpid) 
            FROM regpatient a 
            WHERE a.is_discharged IS NOT TRUE AND COALESCE(a.patient_status,'0') <> '2' -- yg masih aktif
            AND a.dsid = {$rs_ant->fields['dsid']} AND DATE(a.reg_date) = DATE(NOW()) 
            AND a.no_urut > ".@intval($rs->fields['antreanpanggil'])." 
            AND a.no_urut <= ".@intval($rs_ant->fields['urutan'])." ");
    if(@intval($sisa_antrian) < 1) {
      $sisa_antrian = 0;
      $waktu_tunggu = 0;
    }else{
      $waktu_tunggu = ($rs->fields['spare_time'] * 60 * ($sisa_antrian));
    }

    $data_ret['nomorantrean'] = $rs_ant->fields['urutan'];
    $data_ret['namapoli']   = $rs->fields['dept_name'];
    $data_ret['namadokter']   = $rs->fields['doctor_name'];
    $data_ret['sisaantrean']  = $sisa_antrian;
    $data_ret['antreanpanggil'] = $rs->fields['antreanpanggil'];
    $data_ret['waktutunggu']  = $waktu_tunggu;
    $data_ret['keterangan']   = "";

                $data_meta['message'] = $message;
                $data_meta['code']    = $code;
                $data['response'] = $data_ret;
                $data['metadata'] = $data_meta;
    die(json_encode($data));    
  } 
  } /*}}}*/

  function sub_getBatalAntrean($base) /*{{{*/
  {
    // $base->db->debug = true;
        //$check_auth = false;
        $check_auth = $this->check_authorization_jkn($base, $return_type);
        if($check_auth == false) {
                $message = 'OK'; //default
                $code = 200; //default
    $kodebooking = $this->get_var('kodebooking');
    $keterangan = $this->get_var('keterangan');

                //B: Bloking parameter kosong
                if($kodebooking == '' || $keterangan == '')
                {
                        $message = 'Terdapat data yang tidak diisi';
                        $code = 201;
                        $data_meta['message'] = $message;
                        $data_meta['code'] = $code;
                        $data['metadata'] = $data_meta;
                        die(json_encode($data));
                }
    //E: Bloking parameter kosong

    //B: Cek kode_booking dari mobile JKN  yg sudah di tbl backup
    $reg = $base->dbQuery("SELECT peid, delete_note FROM perjanjian_for_backup WHERE TRIM(kode_booking_jkn) = '".trim($kodebooking)."' ");
    if($reg->fields['peid'] != ''){
      $data_meta['code'] = 201;
      if($reg->fields['delete_note'] == 'registered')
        $data_meta['message'] = 'Pasien Sudah Dilayani, Antrean Tidak dapat dibatalkan ';
      else
        $data_meta['message'] = 'Antrean Tidak ditemukan atau sudah dibatalkan ';

      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
    //E: Cek kode_booking dari mobile JKN yg sudah di tbl backup

    //B: Cek kode_booking dari mobile JKN (di perjanjian)
    $peid = $base->dbGetOne("SELECT peid FROM perjanjian WHERE TRIM(kode_booking_jkn) = '".trim($kodebooking)."' ");
    if($peid == ''){
      $data_meta['code'] = 201;
      $data_meta['message'] = 'Antrean Tidak ditemukan';
      $data['metadata'] = $data_meta;
      die(json_encode($data));
    }
    //E: Cek kode_booking dari mobile JKN (di perjanjian)
    $pid = $this->petugas_jkn; // Hardcode pid
    $ok = $base->dbquery("INSERT INTO perjanjian_for_backup SELECT {$pid},'now()','".$keterangan."',* FROM perjanjian where peid='$peid'");
    if($ok){
      $ok_hapus = $base->dbquery("delete from perjanjian where peid='$peid'");
      if($ok_hapus){
        $kode_update = 99; // tidak hadir/batal
                                $data_req['kodebooking'] = $kodebooking;
                                $data_req['taskid'] = @intval($kode_update);
                                $data_req['waktu'] = @intval(strtotime(date('d-m-Y H:i:s'))*1000); //Waktu realtime
                                $ok_save_jkn = $this->sub_save_log_jkn_new($base, $kodebooking, $kode_update, $data_req, $pid);
        if($ok_save_jkn) {
          if($this->sub_get_config_send_jkn($base,8)){ // Cek config pengiriman
            $this->sub_send_log_jkn($base, $kodebooking, $kode_update); // Kirim taskid 99
                            }
        }
      }
    } 
    $data_meta['code'] = $code;
    $data_meta['message'] = $message;
    $data['metadata'] = $data_meta;
    die(json_encode($data));
  }
  } /*}}}*/

    function sub_manual_checkin($base) /*{{{*/
    {
    $peid = $this->get_var('peid');
    $act = $this->get_var('act','');
    if($peid == ''){
      die("<script type='text/javascript'>alert('ID Janji tidak valid ');window.close();</script>");
    }

    $tpl = $base->_get_tpl('bpjs/manual_checkin_jkn.html');

    $rs = $base->dbQuery("SELECT a.*, format_rm(a.pid) as no_rm FROM perjanjian a WHERE a.peid = ".$peid);
    if($rs->EOF){
      die("<script type='text/javascript'>alert('Data Perjanjian tidak ditemukan');window.close();</script>");
    }else{
      if($rs->fields['is_checkin_jkn'] == 't' || $rs->fields['is_checkin_jkn_manual'] == 't'){
         die("<script type='text/javascript'>alert('Data Perjanjian sudah dilakukan checkin !!');window.close();</script>");
      }

      $pasien = $rs->fields['nama']." [".$rs->fields['no_rm']."]";
      $data = $rs->fields['kode_booking_jkn']." / ".$rs->fields['no_referensi_jkn']." / ".$rs->fields['no_kartu_jkn'];
      $tpl->assign(array(
        'VPEID'   => $peid,
        'VPASIEN' => $pasien,
        'VDATA'   => $data, 
      ));
    }

    if($act == 'yes'){
      
      $data_ser['user_checkin'] = $this->S['userdata']->pid;
      $data_ser['waktu_checkin'] = strtotime(date('d-m-Y H:i:s'))*1000;
      $data_ser['alasan_checkin'] = $this->get_var('txt_alasan');
      $ok = $base->dbQuery("UPDATE perjanjian SET is_checkin_jkn_manual = 't', data_checkin_jkn_manual = '".serialize($data_ser)."' WHERE peid = ".$peid);
      if($ok){
         die("<script type='text/javascript'>alert('Berhasil proses checkin manual');window.close();window.opener.location.reload();</script>");
      }else{
        die("<script type='text/javascript'>alert('Gagal proses checkin manual, harap hubungi Administrator');window.close();</script>");
      }
    }

    $this->tpl = $tpl;
    } /*}}}*/

	function sub_get_config_send_jkn($base, $id_kirim = '') /*{{{*/
  {
  /*
    id_kirim :
    1 => taskid 1
    2 => taskid 2
    3 => taskid 3
    4 => taskid 4
    5 => taskid 5
    6 => taskid 6
    7 => taskid 7
    8 => taskid 99
    9 => tambah antrean (-1)
   */
  if($id_kirim == '' || @intval($id_kirim) < 1){
    return false;  
  }else{
    $data = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pengiriman_taskid_jkn'");
    if($data == '') return false;
    else{
      $arr = explode(",",$data);

      if(strtolower(trim($arr[@intval($id_kirim)-1])) == 't') return true;
      else return false;
    }
  }
  } /*}}}*/
  //E: mobile_jknv2_new

  //B: bmcjknv2_report
  function sub_report_antrean($base) /*{{{*/
  {
	//$base->db->debug = true;
    $tpl = $base->_get_tpl('bpjs/report_antrean_jkn.html');
    $tpl->defineDynamicBlock('row');
    $tanggal = $this->get_var('tanggal', date('d-m-Y'));
    $kode_booking = $this->get_var('kode_booking');
    $tipe_laporan = $this->get_var('tipe_laporan',1);
    $doSearch = $this->get_var('doSearch');
    $kode_poli = $this->get_var('kode_poli');
    $kode_dokter = $this->get_var('kode_dokter');
    $hari = $this->get_var('hari');
    $jam_praktek = $this->get_var('jam_praktek');
 
    if($doSearch != ''){
      $uid            = $this->jkn_data_conf($base,'user_jkn_bpjs'); //$base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'"); // new_config_file
      $uri            = $this->jkn_data_conf($base,'link_jkn_bpjs'); //$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'"); // new_config_file
      $pas            = $this->jkn_data_conf($base,'pass_jkn_bpjs'); //$base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'"); // new_config_file

      if($tipe_laporan == 1) {
        $completeurl    = "$uri"."antrean/pendaftaran/tanggal/".date('Y-m-d',strtotime($tanggal));
      }elseif($tipe_laporan == 2) {
        $completeurl    = "$uri"."antrean/pendaftaran/kodebooking/".$kode_booking;
      }elseif($tipe_laporan == 3) {
        $completeurl    = "$uri"."antrean/pendaftaran/aktif";
      }elseif($tipe_laporan == 4) {
        $completeurl    = "$uri"."antrean/pendaftaran/kodepoli/".$kode_poli."/kodedokter/".$kode_dokter."/hari/".$hari."/jampraktek/".$jam_praktek;
      }

      $timestmp       = time();
      //$this->myprint_r($completeurl);
      $resp = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base, 20);
      $response = json_decode($resp, true);
      
      //$this->myprint_r($response);
      if(!(is_array($response))){
        $tpl->assign('row','<tr><td colspan="20" align="center">'.$resp.'</td></tr>');
      }
      elseif($response['metadata']['code'] == '200'){
        if($response['response'] != '') {
          $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
          if ($response['response'] == '')
          {
            $tpl->assign('row','<tr><td colspan="20" align="center">Proses Encrypt Gagal</td></tr>');
          }else{
            if(is_array($response['response'])){
              $no = 1;
              $rs_dok = $base->dbQuery("SELECT a.name_real, b.kd_dpjp FROM person a, emp b WHERE a.pid = b.pid AND b.kd_dpjp IS NOT NULL");
              while(!$rs_dok->EOF){
                $data_dok[$rs_dok->fields['kd_dpjp']] = $rs_dok->fields['name_real'];
                $rs_dok->moveNext();
              }
              foreach($response['response'] as $k => $v){

                $tpl->assignDynamic('row',array(
                  'vno' => $no,
                ));

                foreach($v as $kk => $vv){
                  if($kk == 'jeniskunjungan'){
                    if($vv == '1') $vv = 'Rujukan FKTP';
                    elseif($vv == '2') $vv = 'Rujukan Internal';
                    elseif($vv == '3') $vv = 'Kontrol';
                    elseif($vv == '4') $vv = 'Rujukan Antar RS';
                  }

                  if($kk == 'createdtime') $vv = date('d-m-Y H:i:s', ($vv/1000));
                  if($kk == 'estimasidilayani') $vv = date('d-m-Y H:i:s', ($vv/1000));
                  if($kk == 'kodedokter') {
                    $tpl->assignDynamic('row',array(
                      'vnamadokter' => $data_dok[$vv],
                    ));
                  }

                  $tpl->assignDynamic('row',array(
                    'v'.$kk   => $vv,
                  ));
                }

                $no++;
                $tpl->parseConcatDynamic('row');
              }
            }else{
              $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Tidak Valid</td></tr>');
            }
          }
        }else{
          $tpl->assign('row','<tr><td colspan="20" align="center">Data Respon Kosong</td></tr>');
        }
        //$this->myprint_r($response);
      }else{
        if($response['metaData']['code'] == '-999') $message = "[".$response['metaData']['code']."] ".$response['metaData']['message'];
        else $message = "[".$response['metadata']['code']."] ".$response['metadata']['message'];
        $tpl->assign('row','<tr><td colspan="20" align="center">'.$message.'</td></tr>');
      }
    }else{
      $tpl->assign('row','<tr><td colspan="20" align="center">Tidak Ada Data</td></tr>');
    }
    

    $rsd = $base->dbQuery("SELECT name_formal,bpjs_dept_code FROM department WHERE bpjs_dept_code IS NOT NULL AND bpjs_dept_code <> '' ORDER BY name_formal ");
    $cbd = $rsd->getMenu2('kode_poli', $kode_poli,false, false, 0, 'class="textbox" id="kode_poli" onChange="chTipe();"');

    $tpl->assign(array(
      'tanggal'                 => $tanggal,
      'kode_booking'            => $kode_booking,
      'seltipe_'.$tipe_laporan  => 'selected="selected"',
      'selhari_'.$hari          => 'selected="selected"',
      'CBPOLI'                  => $cbd,
      'jam_praktek'             => $jam_praktek,
      'kode_dokter'             => $kode_dokter,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_refrensi_data_report($base) /*{{{*/
  {
    $tipe = $this->get_var('tipe');
    $kode_poli = $this->get_var('kode_poli');
    $kode_dokter = $this->get_var('kode_dokter');
    if($tipe == 'dokter'){
      $rs = $base->dbQuery("SELECT p.name_real, e.kd_dpjp 
                          FROM person p, emp e, doctor_schedule d, department f 
                          where p.pid = d.pid AND 
                                e.pid = p.pid AND 
                                e.kd_dpjp IS NOT NULL AND 
                                d.did = f.did AND 
                                f.bpjs_dept_code = '".$kode_poli."' 
                          GROUP BY p.name_real, e.kd_dpjp ORDER BY p.name_real");
      
      $cb = $rs->getMenu2('kode_dokter','',false, false, 0, 'id="kode_dokter" onChange="chJam();"');
    }elseif($tipe == 'jam'){
      $rs = $base->dbQuery("SELECT ( (LPAD(d.start_hour::TEXT,2,'0'))||':'||(LPAD(d.start_minute::TEXT,2,'0'))||'-'||(LPAD(d.end_hour::TEXT,2,'0'))||':'||(LPAD(d.end_minute::TEXT,2,'0')) ),                                   ( (LPAD(d.start_hour::TEXT,2,'0'))||':'||(LPAD(d.start_minute::TEXT,2,'0'))||'-'||(LPAD(d.end_hour::TEXT,2,'0'))||':'||(LPAD(d.end_minute::TEXT,2,'0')) )
                            FROM person p, emp e, doctor_schedule d, department f
                          where p.pid = d.pid AND
                                e.pid = p.pid AND
                                e.kd_dpjp IS NOT NULL AND
                                d.did = f.did AND
                                f.bpjs_dept_code = '".$kode_poli."' AND
                                e.kd_dpjp = ".$kode_dokter."
                          GROUP BY ( (LPAD(d.start_hour::TEXT,2,'0'))||':'||(LPAD(d.start_minute::TEXT,2,'0'))||'-'||(LPAD(d.end_hour::TEXT,2,'0'))||':'||(LPAD(d.end_minute::TEXT,2,'0')) )
                          ORDER BY ( (LPAD(d.start_hour::TEXT,2,'0'))||':'||(LPAD(d.start_minute::TEXT,2,'0'))||'-'||(LPAD(d.end_hour::TEXT,2,'0'))||':'||(LPAD(d.end_minute::TEXT,2,'0')) )");

      $cb = $rs->getMenu2('jam_praktek','',false, false, 0, 'id="jam_praktek"');
    }

    die($cb);
  } /*}}}*/
  //E: bmcjknv2_report

  //B: jknvalidate
  function _add_antrean_sep($base, $data_req = array(), $is_auto_sep = 'f') /*{{{*/ // autosep_vclaim (tambah is_auto_sep, t => rjtl, tt => pasca ranap)
  {
    //B: autosep_vclaim
    if($is_auto_sep == 't' && @intval($data_req['peid']) > 0) // jika dari auto SEP dan ada perjanjian, cek jenis janji nya
    {
      $rs_janji = $base->dbQuery("SELECT a.* FROM perjanjian a WHERE peid = ".@intval($data_req['peid'])." AND a.kode_booking_jkn IS NOT NULL AND a.kode_booking_jkn <> ''");
      if(!$rs_janji->EOF) // jika ternyata janji JKN, langsung balikin aja bos
      {
        $ret[] = '200';
        $ret[] = $rs_janji->fields['kode_booking_jkn'];
        return $ret;
      }
    }
    //E: autosep_vclaim

    loadclass('modules.webservice.vclaim');
    $ws_bpjs = new vclaim($base,'_dummy');
    $uid     = $ws_bpjs->uid;
    $uri     = $ws_bpjs->url;
    $petugas_id = $this->S['userdata']->pid;
    $dsid = $data_req['dsid'];
    $waktu = strtotime(date('d-m-Y H:i:s'))*1000; //Waktu realtime
    $tanggalperiksa = date('d-m-Y');
    $depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
    $huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
    $tahun = date('y',strtotime($tanggalperiksa));
    $bulan = date('m',strtotime($tanggalperiksa));
    $tgl   = date('d',strtotime($tanggalperiksa));
    $jam   = date('H');
    $kode_booking = $tahun.$depan.$bulan.$huruf.$tgl.$jam;

    if($data_req['poly_rujukan'] != '') // Dari klik di list rujukan atau dari pencarian berdasarkan rujukan
    {
      $poly_rujukan = $data_req['poly_rujukan'];
    }
    else // Jika bukan dari klik, cari poly nya ke API "Rujukan Berdasarkan Nomor Rujukan"
    {
        if($data_req['asalrujukan'] == '1'){
          //B: Cek rujukan Dari Klinik/PCare (FKTP)
          $timestmp = time();
          $comp_url_rujukan = $uri."/Rujukan/".trim($data_req['no_rujukan']);
          $resp_rujuk = $ws_bpjs->_send_request_new_validate($comp_url_rujukan, $ws_bpjs->HashBPJS($base), $uid, $timestmp);
          //E: Cek rujukan Dari Klinik/PCare (FKTP)
        }else{
          //B: Cek rujukan dari RS (FKRTL)
          $timestmp = time();
          $comp_url_rujukan = $uri."/Rujukan/RS/".trim($data_req['no_rujukan']);
          $resp_rujuk = $ws_bpjs->_send_request_new_validate($comp_url_rujukan, $ws_bpjs->HashBPJS($base), $uid, $timestmp);
          //E: Cek rujukan dari RS (FKRTL)
        }

        $data_save_resp = $resp_rujuk;
        $response = json_decode($resp_rujuk, true);
        if(is_array($response)){
          if($response['metaData']['code'] == '200'){
            if($response['response'] != '') {
              $response['response'] = $ws_bpjs->_decripsi_respon_bpjs($uid, $ws_bpjs->secret, $response['response'], $timestmp);
              if ($response['response'] == '')
              {
                $data_save_resp['metadata_code'] = '-996';
                $data_save_resp['metadata_message'] = 'Gagal Decrypt Response (7)';
              }else{
                $data_save_resp = $response;
              }
            }else{
              $data_save_resp = $response;
            }
          }else{
            $data_save_resp = $response;
          }
        }

        $ok_rujuk = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, norm, waktu, data_request, create_id, create_time, modify_id, modify_time, data_response, status_kirim, status_code, completeurl, arrheader)
        VALUES ('".$kode_booking."', '-2', ".@intval($data_req['norm']).", '".$waktu."', '', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".serialize($data_save_resp)."', 't', '200', '".$comp_url_rujukan."', ''  )");
        $resp_rujuk = $response;
        if($resp_rujuk['metaData']['code'] == '200'){
          $poly_rujukan = $resp_rujuk['response']['rujukan']['poliRujukan']['kode'];
        }
        else // Gagal cari jml SEP
        {
          //B: jknvalidate_pascaranap
          /*
          $ret[] = $resp_rujuk['metaData']['code'];
          $ret[] = "[JKN] - Proses Pengecekan Rujukan Gagal (1), " . $response['metaData']['message']." (".$kode_booking.")";
          return $ret;
          */
          if($data_req['noskdp'] != '') // Jika nomor rujukan yg di isi ternyata bukan dari rujukan dan terdapat SKDP, maka pasca ranap
          {
            //Dibuat auto 3 (kontrol) dengan SKDP
            $is_pasca_ranap = 't';
            $jeniskunjungan = 3; // (Kontrol)
            $nomorreferensi = $data_req['noskdp'];
          }else{
            $ret[] = $resp_rujuk['metaData']['code'];
            $ret[] = "[JKN] - Proses Pengecekan Rujukan ".trim($data_req['no_rujukan'])." Pada Faskes ".$data_req['asalrujukan']." Gagal (1), " . $response['metaData']['message']." (".$kode_booking.")";
            return $ret;
          }
          //E: jknvalidate_pascaranap
        }

    }

    if($is_pasca_ranap != 't' && $is_auto_sep == 'f'){ // jknvalidate_pascaranap (jika bukan pasca ranap) // autosep_vclaim (dan bukan dari auto SEP)
      //B: Cek jumlah SEP yang dibentuk oleh nomor rujukan nya
      $timestmp       = time();
      $str            = $uid."&".$timestmp;
      $completeurl    = "$uri"."Rujukan/JumlahSEP/".$data_req['asalrujukan']."/".$data_req['no_rujukan'];
      $resp_ruj       = $ws_bpjs->_send_request_new_validate($completeurl, $ws_bpjs->HashBPJS($base), $uid, $timestmp);

      $data_save_resp = $resp_ruj;
      $response = json_decode($resp_ruj, true);
      if(is_array($response)){
        if($response['metaData']['code'] == '200'){
          if($response['response'] != '') {
            $response['response'] = $ws_bpjs->_decripsi_respon_bpjs($uid, $ws_bpjs->secret, $response['response'], $timestmp);
            if ($response['response'] == '')
            {
              $data_save_resp['metadata_code'] = '-996';
              $data_save_resp['metadata_message'] = 'Gagal Decrypt Response (6)';
            }else{
              $data_save_resp = $response;
            }
          }else{
            $data_save_resp = $response;
          }
        }else{
          $data_save_resp = $response;
        }
      }

      $ok_rujuk = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, norm, waktu, data_request, create_id, create_time, modify_id, modify_time, data_response, status_kirim, status_code, completeurl, arrheader)
        VALUES ('".$kode_booking."', '-6', ".@intval($data_req['norm']).", '".$waktu."', '', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".serialize($data_save_resp)."', 't', '200', '".$completeurl."', ''  )");

      if($response['metaData']['code'] == '200'){
        $jml_sep = $response['response']['jumlahSEP'];
      }
      else // Gagal cari jml SEP
      {
        $ret[] = $response['metaData']['code'];
        $ret[] = "[JKN] - Proses Pengecekan Rujukan Gagal (2), " . $response['metaData']['message']." (".$kode_booking.")";
        return $ret;
      }
      //E: Cek jumlah SEP yang dibentuk oleh nomor rujukan nya
  
      $jeniskunjungan = $nomorreferensi = '';

      if($poly_rujukan != $data_req['poly']) // Jika poli rujukan berbeda dengan poly tujuan
      {
        if(@intval($jml_sep) >= 1) $jeniskunjungan = 2; // (Rujukan Internal)
      }
      else // Jika poli rujukan sama dengan poly tujuan
      {
        if(@intval($jml_sep) >= 1) {
          $jeniskunjungan = 3; // (Kontrol)
          $nomorreferensi = $data_req['noskdp'];
        }
        else{
          if($data_req['asalrujukan'] == 1) $jeniskunjungan = 1;// (Rujukan FKTP)
          else $jeniskunjungan = 4;// (Rujukan Antar RS)

          $nomorreferensi = $data_req['no_rujukan'];
        }
      }
    } // jknvalidate_pascaranap

    //B: autosep_vclaim
    if($is_auto_sep == 't') // t nya satu, RJTL
    {
      $jeniskunjungan = $data_req['jeniskunjungan'];
      $nomorreferensi = $data_req['nomorreferensi'];

      if(isset($this->S['session_jml_sep'][$data_req['norm']])) // insert API jml SEP auto SEP
      {
        $resp_sess_rujuk = $this->S['session_jml_sep'][$data_req['norm']]['response'];
        $url_sess_rujuk = $this->S['session_jml_sep'][$data_req['norm']]['completeurl'];
        $code_sess_rujuk = $this->S['session_jml_sep'][$data_req['norm']]['code'];


        $ok_rujuk = $base->dbQuery("INSERT INTO log_waktu_jkn (kode_booking, status, norm, waktu, data_request, create_id, create_time, modify_id, modify_time, data_response, status_kirim, status_code, completeurl, arrheader)
        VALUES ('".$kode_booking."', '-6', ".@intval($data_req['norm']).", '".$waktu."', '', ".$petugas_id.", 'NOW()', ".$petugas_id.", 'NOW()', '".serialize($resp_sess_rujuk)."', 't', '".$code_sess_rujuk."', '".$url_sess_rujuk."', ''  )");

        if($ok_rujuk) UNSET($this->S['session_jml_sep'][$data_req['norm']]);
      }
    }
    elseif($is_auto_sep == 'tt')  // t nya dua, Pasca Ranap
    {
      $jeniskunjungan = $data_req['jeniskunjungan'];
      $nomorreferensi = $data_req['nomorreferensi'];
    }
    //E: autosep_vclaim

    $rs_dsid = $base->dbQuery("SELECT a.*, b.name_formal , get_doctor_name(a.pid) as nama_dokter
                FROM doctor_schedule a
                JOIN department b ON (a.did = b.did)
                WHERE dsid = ".$dsid);
    $jam_mulai_ = @intval($rs_dsid->fields['start_hour']);
    $menit_mulai_ = @intval($rs_dsid->fields['start_minute']);
    $jam_mulai_pelayanan_poli = str_pad($jam_mulai_,2,"0",STR_PAD_LEFT).":".str_pad($menit_mulai_,2,"0",STR_PAD_LEFT);
    $menit_dilayani_per_pasien = @intval($rs_dsid->fields['spare_time']);
    $format_tgl = date("d-m-Y",strtotime($tanggalperiksa));

    $rs_kuota = $this->_get_kuota_jkn($base, $dsid, $tanggalperiksa);

    $sisakuotajkn = $rs_kuota->fields['kuota_jkn'] - ($rs_kuota->fields['jml_jkn_regis'] + $rs_kuota->fields['jml_jkn_janji']);
    $kuotajkn = $rs_kuota->fields['kuota_jkn'];
    $sisakuotanonjkn = $rs_kuota->fields['kuota_non_jkn'] - ($rs_kuota->fields['jml_nonjkn_regis'] + $rs_kuota->fields['jml_nonjkn_janji']);
    $kuotanonjkn = $rs_kuota->fields['kuota_non_jkn'];

    $jam_mulai = str_pad($rs_dsid->fields['start_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['start_minute'],2,"0",STR_PAD_LEFT);
    $jam_selesai = str_pad($rs_dsid->fields['end_hour'],2,"0",STR_PAD_LEFT).":".str_pad($rs_dsid->fields['end_minute'],2,"0",STR_PAD_LEFT);

      //B: Pengambilan antrian
      if(@intval($data_req['peid']) > 0) // Jika dari perjanjian
      {
        $urutan = $base->dbGetOne("SELECT urutan FROM perjanjian WHERE peid = ".$data_req['peid']." AND date(tgl_janji) = DATE(NOW())");
      }
      else
      {
        //Silahkan bisa di sesuaikan dgn konsep projek masing-masing (Hardcode)
        /*
        //Antrian Bunda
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
        //disamakan dgn pengambilan antrean pada function sub_getAntrean
        $que = $this->_quereg($base, $dsid, date("d",strtotime($tanggalperiksa)), date("m",strtotime($tanggalperiksa)), date("Y",strtotime($tanggalperiksa)), 't', 0);
        $urutan = $que['quereg']; 
      }
      //E: Pengambilan antrian
    $waktu_kali = ($menit_dilayani_per_pasien * ($urutan-1));
    $est_dilayani = $base->dbGetOne("SELECT TO_CHAR('{$format_tgl} {$jam_mulai_pelayanan_poli}:00'::TIMESTAMP + INTERVAL '{$waktu_kali} minutes', 'DD-MM-YYYY HH24:MI:SS')") ;

    $rs_pasien = $base->dbQuery("SELECT a.* FROM person a WHERE a.pid = ".@intval($data_req['norm']));

    if($jeniskunjungan == 2){
      $nomorreferensi = str_pad($kode_booking,19,"0",STR_PAD_LEFT);
    }

    $data_ant['kodebooking'] = $kode_booking;
    $data_ant['jenispasien'] = "JKN";
    $data_ant['nomorkartu'] = $data_req['nokartu'];
    $data_ant['nik'] = $rs_pasien->fields['nat_id_nr'];
    $data_ant['nohp'] = $rs_pasien->fields['mobile_nr1'];
    $data_ant['kodepoli'] = $data_req['bpjs_dept_code'];
    $data_ant['namapoli'] = $rs_dsid->fields['name_formal'];
    $data_ant['pasienbaru'] = 0;
    $data_ant['norm'] = $rs_pasien->fields['pid'];
    $data_ant['tanggalperiksa'] = date("Y-m-d",strtotime($tanggalperiksa));
    $data_ant['kodedokter'] = $data_req['kd_dpjp'];
    $data_ant['namadokter'] = $rs_dsid->fields['nama_dokter'];
    $data_ant['jampraktek'] = $jam_mulai."-".$jam_selesai;
    $data_ant['jeniskunjungan'] = $jeniskunjungan;
    $data_ant['nomorreferensi'] = $nomorreferensi;
    $data_ant['nomorantrean'] = $urutan;
    $data_ant['angkaantrean'] = $urutan;
    $data_ant['estimasidilayani'] = strtotime($est_dilayani)*1000;
    $data_ant['sisakuotajkn'] = @intval($sisakuotajkn)-1;
    $data_ant['kuotajkn'] = @intval($kuotajkn);
    $data_ant['sisakuotanonjkn'] = @intval($sisakuotanonjkn);
    $data_ant['kuotanonjkn'] = @intval($kuotanonjkn);
    $data_ant['keterangan'] = "Peserta harap 60 menit lebih awal guna pencatatan administrasi.";

    $kode_update = -1; // Tambah Antrean

    //B: autosep_vclaim
    if($is_auto_sep == 't') $flag_auto = 'tt'; // "t" nya dua untuk pembeda auto_sep
    else $flag_auto = 't';
    //E: autosep_vclaim

    $save_data = $this->sub_save_log_jkn_new($base, $kode_booking, $kode_update, $data_ant, $petugas_id, '', $rs_pasien->fields['pid'], '', '', '', $flag_auto); // save data lokal // autosep_vclaim (ganti hardcode "t" jadi $flag_auto)
    if($save_data){
      $send_data = $this->sub_send_log_jkn($base, $kode_booking, $kode_update); // kirim data JKN
      if($send_data['status_code'] == '200'){ // Jika berhasil simpan dan kirim data JKN
        $ret[] = $send_data['status_code'];
        $ret[] = $kode_booking;
        return $ret;
      }else{
        $ret[] = $send_data['status_code'];
        $ret[] = "[JKN] - Proses Pengiriman data JKN Mobile Gagal, " . $send_data['msg']." (".$kode_booking.")";
        return $ret;
      }
    }else{
      $ret[] = '400';
      $ret[] = "[JKN] - Proses Simpan data JKN Mobile Gagal (".$kode_booking.")";
      return $ret;
    }

  } /*}}}*/

  function _batal_antrean_sep($base, $data_req = array(), $kode_booking, $codestatus='', $message='') /*{{{*/
  {
    //B: Proses API batal
    $kode_update = -4; // API Batal
    $data_req = array();
    $data_req['kodebooking'] = $kode_booking;
    $data_req['keterangan'] = "Gagal Create SEP, (".$codestatus." - ".$message.")";
    $ok_save_jkn = $this->sub_save_log_jkn_new($base, $kode_booking, $kode_update, $data_req, $this->S['userdata']->pid, '', '', '', '', '', 't');
    if($ok_save_jkn) {
      //if($this->sub_get_config_send_jkn($base,10)) // Cek config pengiriman
      if(1==1)
      {
        $this->sub_send_log_jkn($base, $kode_booking, $kode_update);
      }
    }
    //E: Proses API batal

    return true;
  } /*}}}*/
  //E: jknvalidate

  //B: autosep_vclaim
  function sub_popDetailJKN($base)
  {
    $tpl = $base->_get_tpl('bpjs/popDetailJKN.html');
    $kode_booking = $this->get_var('kode_booking');
    $taskid = $this->get_var('taskid');

    $act = $this->get_var('act');

    if($act == 'batal_antrean')
    {
      $kode_update = -4; // API Batal
      $data_req = array();
      $data_req['kodebooking'] = $kode_booking;
      $data_req['keterangan'] = 'Batal Antrean (Auto SEP)';
      $ok_save_jkn = $this->sub_save_log_jkn_new($base, $data_req['kodebooking'], $kode_update, $data_req, $this->S['userdata']->pid);
      if($ok_save_jkn) {
        if($this->sub_get_config_send_jkn($base,10)){ // Cek config pengiriman
          $ok_send_jkn = $this->sub_send_log_jkn($base, $data_req['kodebooking'], $kode_update); // Kirim taskid -2
        }
      }

      if($ok_send_jkn['status_code'] == '200'){
        $rs = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a WHERE a.kode_booking = '".$kode_booking."' AND status = '-1' ");
        $pid_pasien = @intval($rs->fields['norm']);
        if($pid_pasien > 0){
          UNSET($this->S['session_auto_sep_jkn'][$pid_pasien]);
        }
      }

      die(json_encode($ok_send_jkn));
    }

    if($taskid == ''){
      die("<script type='text/javascript'>alert('Parameter taskid kosong !');window.close();</script>");
    }

    $rs = $base->dbQuery("SELECT a.* FROM log_waktu_jkn a WHERE a.kode_booking = '".$kode_booking."' AND status = '".$taskid."' ");

    if($rs->EOF){
      die("<script type='text/javascript'>alert('Data tidak ditemukan !');window.close();</script>");
    }else{
      if($taskid == '-1')
      {
        $ket = 'API Tambah Antrean (WS BPJS)';
      }

      $txt_param = (unserialize($rs->fields['data_request']));
      if($print != 't' && $excel != 't'){
          if(is_array($txt_param)){
              $req = $this->_munculin_json($txt_param);
          }else{
              $req = $txt_param;
          }
      }

      $txt_response = (unserialize($rs->fields['data_response']));
      if($print != 't' && $excel != 't'){
          if(is_array($txt_response)){
              $res = str_replace("Array","","<pre>".print_r($txt_response,true)."</pre>");
              //$res = $this->_munculin_json($txt_response);
          }else{
              if($txt_response)
                  $res = $txt_response;
              else
                  $res = htmlentities($rs->fields['data_response']);
          }
      }

      $btn_cancel = '';
      if($taskid == '-1' && $rs->fields['status_code'] == '200' && $rs->fields['regpid'] == '')
      {
        $btn_cancel = '<button class="btn btn-primary btn-cancel" onClick="batal_antrean(\''.$rs->fields['kode_booking'].'\');" style="text-align:right;">Batal Antrean</button>';
      }

      $tpl->assign(array(
        'VREQUEST'      => $req,
        'VRESPONSE'     => $res,
        'VURL'          => $rs->fields['completeurl'],
        'VKET'          => $ket,
        'VBTN_CANCEL'   => $btn_cancel,
      ));
    }

    $this->tpl = $tpl;
  }
  //E: autosep_vclaim

  //E: Konsep Padang

  function get_dokter_dpjp_v2($base) /*{{{*/
	{
    $uid  = $base->dbgetOne("select data from configs_rs where confname='user_jkn_bpjs'"); // new_config_file
    $uri  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='link_jkn_bpjs'"); // new_config_file
    $pas  = $base->dbgetOne("select data from configs_rs where confname='pass_jkn_bpjs'"); // new_config_file

    $completeurl  = "$uri"."ref/dokter";
    $timestmp     = time();
    $response = $this->_send_request_jkn_v2_1($completeurl, $this->HashBPJS($base), $uid, $timestmp, $base);

    $response = json_decode($response, true);

    if ($response['metadata']['code'] == '1')
    {
      if($response['response'] != '') {
        $response['response'] = $this->_decripsi_respon_bpjs($uid, $pas, $response['response'], $timestmp);
        if ($response['response'] == '')
        {
          die('encryp gagal');
        }
      }
    }

    $hasil = array();
    if($response['metadata']['code'] == '1') {
      foreach ($response['response'] as $key => $value) {
        $hasil[$key] = $value;
      }
    }

    return $hasil;
  } /*}}}*/

} /*}}}*/


?>
