<?php
/**
  * @author: Luki R <luki@terakorp.com>
  *
  */

class patient_cancel extends modules
{
  var $tpl = "";
  var $modname = "Pembatalan Registrasi";
  var $page_msg = "";

  //parameter 'base' is a caller class that extends base class
  function patient_cancel(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("patient_cancel: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("patient_cancel: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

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
    else return $this->patient_cancel($base);
  }/*}}}*/

  /** form cancel registrasi */
  function sub_cancel_registration($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('patient_cancel_reg.html');

    $regpid = $this->get_var('regpid',-1);
    $pid = $this->get_var('pid',-1);

    $isout = $this->_check_isdischarged($base,$regpid);
    if ($isout == 't')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pasien sudah menjalani perawatan'));
      return;
    }
    elseif ($isout == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data pasien tidak ditemukan'));
      return;
    }

 

  # ID DEPARTMENT
  $sql_reg = "SELECT current_dept_nr, doctor_id, is_send_adt, schedule_number FROM regpatient WHERE regpid = $regpid";
  $rs_reg = $base->dbQuery($sql_reg);
  $current_dept_nr = $rs_reg->fields['current_dept_nr'];
  $doctor_id = $rs_reg->fields['doctor_id'];

  if($rs_reg->fields['is_send_adt'] === 't' || $rs_reg->fields['schedule_number'] != ''){
	  $tpl = $base->_get_tpl('message_action.html');
	  $tpl->assign(array(
      		'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena sudah ada pengiriman ke Mosaiq Elekta.'),
      		'CLOSE'   => $base->getLang('Tutup'),
	  ));

	  return $this->tpl = $tpl;
  }

  
  $sql = "SELECT 't' FROM radiologi_order_mst WHERE regpid='".$regpid."'";
  if($base->dbGetOne($sql)=='t' && $current_dept_nr <> 27)
  {
    $tpl = $base->_get_tpl('message_action.html');
    $tpl->assign(array(
      'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena sudah ada order radiologi.'),
      'CLOSE'   => $base->getLang('Tutup'),
    ));
    return $this->tpl = $tpl;
  }
  
  $sql = "SELECT 't' FROM laboratory_order_chem WHERE regpid='".$regpid."'";
  if($base->dbGetOne($sql)=='t' && $current_dept_nr <> 27)
  {
    $tpl = $base->_get_tpl('message_action.html');
    $tpl->assign(array(
      'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena sudah ada order laboratorium.'),
      'CLOSE'   => $base->getLang('Tutup'),
    ));
    return $this->tpl = $tpl;
  }
  
	if (!empty($doctor_id)) {
		//$sql = "SELECT 't' FROM patient_tindakan WHERE regpid='".$regpid."'";
		# tambahan kondisi kecuali tindakan auto discharge - isal (6 april 2020)
		// $sql = "SELECT 't' FROM patient_tindakan WHERE regpid='".$regpid."' AND ptiid IN (SELECT ptiid FROM poly_tdk_list WHERE is_autocharge IS NOT TRUE)";
		$sql = "SELECT 't' FROM patient_tindakan WHERE regpid='".$regpid."' AND ptiid NOT IN (SELECT b.ptiid FROM emp b WHERE b.pid = {$doctor_id})";
		if($base->dbGetOne($sql)=='t' && $current_dept_nr <> 27)
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
				'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena sudah ada tindakan.'),
				'CLOSE'   => $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
	}

  // ddn @ 05-02-16
  $sql = "SELECT 't' FROM transaksi WHERE noreg='".$regpid."'";
  if($base->dbGetOne($sql)=='t')
  {
    $tpl = $base->_get_tpl('message_action.html');
    $tpl->assign(array(
      'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena transaksi pemakaian obat dan alat kesehatan sudah dilakukan'),
      'CLOSE'   => $base->getLang('Tutup'),
    ));
    return $this->tpl = $tpl;
  }
  $sql_soap = "SELECT 't' FROM ops_diagnosa WHERE regpid='".$regpid."'";
  if($base->dbGetOne($sql_soap)=='t')
  {
    $tpl = $base->_get_tpl('message_action.html');
    $tpl->assign(array(
      'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena data SOAP sudah diisi'),
      'CLOSE'   => $base->getLang('Tutup'),
    ));
    return $this->tpl = $tpl;
  }

  $sql_bill = "SELECT 't' FROM bill_patient_row WHERE regpid='".$regpid."' AND bphid NOT IN (1,3,6)";
  if($base->dbGetOne($sql_bill)=='t' && $current_dept_nr <> 27)
  {
    $tpl = $base->_get_tpl('message_action.html');
    $tpl->assign(array(
      'ALERTMSG'  => $base->getLang('Registrasi tidak bisa dibatalkan karena sudah ada tindakan atau item yang di buat.'),
      'CLOSE'   => $base->getLang('Tutup'),
    ));
    return $this->tpl = $tpl;
  }
    
  $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid=$regpid");
  $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
  $arr_ifirm_bpjs = explode(',', $ifirm_bpjs);
  $tpl->assign(array(
		'VDISP_SEP'   => (in_array($ifirm_id,$arr_ifirm_bpjs)) ? '' : 'display:none;',
  ));

  $this->_fill_static_cancel($base,$tpl);
    $this->_fill_dynamic_cancel($base,$regpid,$pid,$tpl);
    $this->page_msg = '';
    $this->tpl = $tpl;
  }/*}}}*/

  //TODO: akutansi
  function sub_act_cancel_registration($base)/*{{{*/
  {
  
     //    if($this->S['userdata']->pid == 1)$base->kcfg['soft_error'] = true;
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    loadClass('modules.kasir');
    $regpid = $this->get_var('regpid',-1);
    $pid = $this->get_var('pid',-1);
  
    //B: mobile_jknv2_new
    $data_booking_jkn = $base->dbQuery("SELECT COALESCE(x.kode_booking_jkn,y.kode_booking_jkn) as kode_booking_jkn, COALESCE(y.ifirm_id,-1) as ifirm_id, y.regpid
      FROM regpatient y
      LEFT JOIN perjanjian_for_backup x ON (y.regpid = x.regpid AND x.delete_note = 'registered')
      WHERE y.regpid = ".$regpid);
    $kode_booking_jkn = $data_booking_jkn->fields['kode_booking_jkn'];
    //E: mobile_jknv2_new

  //transaction
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
  
  $ok = true;
  
    //check pass
    $sql = "SELECT login_id 
      FROM web_users 
      WHERE login_id='{$_SESSION['userdata']->login_id}' 
          AND login_pass='".md5($this->get_var('pass'))."' 
          AND pid='{$_SESSION['userdata']->pid}'";
    $lid = $base->dbGetOne($sql);
  #echo '<pre>'.$sql.'</pre><br>' . $lid . ' => ' . $_SESSION['userdata']->login_id;
  #die();
    if ($lid == '' || $lid != $_SESSION['userdata']->login_id)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Autorisasi pembatalan gagal'));
      return;
    }
    //check pid & regpid
    $sql = "SELECT a.*,b.rcid
            FROM regpatient a LEFT JOIN regcancel b ON
              (a.regpid=b.regpid AND a.pid=b.pid)
            WHERE a.pid='$pid' AND a.regpid='$regpid'";
    $rs = $base->dbquery($sql);
    $sep            = $rs->fields['no_sep'];
    $ifirm_reg      = $rs->fields['ifirm_id'];
    $is_inpatient   = $rs->fields['is_inpatient'];
    $current_dept_nr = $rs->fields['current_dept_nr'];
    $doctor_id 			= $rs->fields['doctor_id'];
            
    if ($rs->fields['regpid']=='')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      return;
    }

    // //B: mobile_jknv2_new
    // $data_booking_jkn = $base->dbQuery("SELECT COALESCE(x.kode_booking_jkn,y.kode_booking_jkn) as kode_booking_jkn, COALESCE(y.ifirm_id,-1) as ifirm_id, y.regpid
    //     FROM regpatient y
    //     LEFT JOIN perjanjian_for_backup x ON (y.regpid = x.regpid AND x.delete_note = 'registered')
    //     WHERE y.regpid = ".$regpid);
    // $kode_booking_jkn = $data_booking_jkn->fields['kode_booking_jkn'];
    // //E: mobile_jknv2_new

    //sheck mom_child
    $sql="SELECT mcid FROM mom_child WHERE regpid='{$regpid}' OR child_regpid='{$regpid}'";
    $mom_child=$base->dbGetOne($sql);
    if($mom_child!='')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pembatalan Tidak Bisa Di Lakukan. Ada data bayi - Ibu.'));
      return;
    }
  
  // check paket
  $sql_cekpaket = "select b.bprid
          from paket_pasien a 
            left join bill_patient_row b on b.regpid=a.regpid and b.bphid=31 and b.bill_id=a.ppid
          where a.regpid={$regpid} order by b.bprid desc limit 1";
  $cek_ppid=$base->dbGetOne($sql_cekpaket);
  if($cek_ppid!='')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pembatalan Tidak Bisa Di Lakukan dikarenakan masih ada paket. Hubungi kasir supaya menghapus data paketnya.'));
      return;
    } else {
    $sqlu_paket = "delete from paket_pasien where regpid={$regpid}";
    $ok = $base->dbquery($sqlu_paket);
  }
  
    //clean the history bed
    $sql_hbid = "UPDATE hotel_bed
            SET  
              is_booked='f',
              start_booked=NULL,
              modify_id='{$_SESSION['userdata']->pid}',
              modify_time=NOW()
            WHERE hbid IN 
                (SELECT b.current_bed_nr FROM regpatient b 
                WHERE 
                  (b.regpid=$regpid OR b.parent_regpid=$regpid) 
                  AND b.is_inpatient='t')";
    $rs_hbid = $base->dbquery($sql_hbid);

    //B: websocket plasma ranap
    loadClass('modules.person.patient.plasma');
    $ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
    $ws_sql = "SELECT 'update-hrid' AS mode, va.hrid, va.hcid, class_name
        , (va.room_prefix||' '||va.room_nr) AS  room_prefix
        , count(va.hbid) AS total_bed
        , count(va.hbid) FILTER (WHERE va.is_booked IS TRUE) AS bed_terisi
        , count(va.hbid) FILTER (WHERE va.is_booked IS NOT TRUE) AS bed_kosong
      FROM vhotel_allbed va, hotel_room hr, hotel_bed hb 
      WHERE (is_class_closed OR is_room_closed OR is_bed_closed OR hb.is_del) IS NOT TRUE
        AND (hr.is_aktif AND hb.is_aktif) IS TRUE
        AND va.hrid = hr.hrid AND va.hbid = hb.hbid 
        AND hr.hrid = (SELECT hrid FROM hotel_bed 
          WHERE hbid IN (SELECT b.current_bed_nr FROM regpatient b WHERE (b.regpid=$regpid OR b.parent_regpid=$regpid)) 
        LIMIT 1)
      GROUP BY va.hrid, va.hcid, class_name, va.room_prefix, va.room_nr
      ORDER BY class_name, room_prefix LIMIT 1";
    $ws_rs = $base->dbQuery($ws_sql);
    if (!$ws_rs->EOF) $ws = plasma::update_dashboard_ranap($ip_nodejs, $ws_rs->fields);
    //E: websocket plasma ranap
    
    //check if allready submitted
    if ($rs->fields['rcid'] != '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Registrasi pasien sudah dibatalkan'));
      return;
    }
    //check discharged
    if ($rs->fields['is_discharged'] == 't')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pasien sudah keluar'));
      return;
    }

    # cek apakah ada dp
    $sqlDP = "select deposit from person where pid=$pid";
    $deposit = $base->dbGetOne($sqlDP);
    if($deposit > 0) {

    //  $this->tpl = $base->getMessagePage($base->getLang('Pasien masih mempunyai deposit. Jika mau proses cancel registrasi tetap diteruskan. Deposit harus di nolkan dulu.'));
    //  return;
    }

    //copy all data from previous inserted actions
    $old_data = array();
    //payment
    $old_data['bill_patient_payment'] = array();
    $sql = "SELECT * FROM bill_patient_payment WHERE bpid IN (SELECT b.bpid FROM bill_patient b WHERE b.regpid='$regpid')";
    $rss = $base->dbquery($sql);
    if (!$rss->EOF)
    {
      $old_data['bill_patient_payment'] = $rss->getRows();
    }
    //bill_detail
    $old_data['bill_patient_row'] = array();
    $sql = "SELECT * FROM bill_patient_row WHERE regpid='$regpid'";
    $rss = $base->dbquery($sql);
    if (!$rss->EOF)
    {
      $old_data['bill_patient_row'] = $rss->getRows();
    }
    //bll
    $old_data['bill_patient'] = array();
    $sql = "SELECT * FROM bill_patient WHERE regpid='$regpid'";
    $rss = $base->dbquery($sql);
    if (!$rss->EOF)
    {
      $old_data['bill_patient'] = $rss->getRows();
    }

    //oke here ...
    $totpay = @floatval(kasir::get_total_paid($base,$regpid,$pid));
    $record = array();
    $record['regpid'] = $regpid;
    $record['pid'] = $pid;
    $record['did'] = $rs->fields['current_dept_nr'];
    $record['doctor_id'] = $rs->fields['doctor_id'];
    $record['reg_date'] = $rs->fields['reg_date'];
    $record['cancel_date'] = str_replace("'",'',$base->db->dbtimestamp(time()));
    $record['cancel_by'] = $_SESSION['userdata']->pid;
    $record['amount_paid'] = $totpay;
    $record['amount_repaid'] = '0.00';
    $record['cancel_reason'] = $this->get_var('cancel_reason');
    $record['modify_id'] = $_SESSION['userdata']->pid;
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['history']   = serialize($old_data);
    //add icep 200613
    $record['no_reg']   = $rs->fields['no_reg'];
    $record['no_rm']   = $this->get_medical_record_id($pid); //die($this->get_medical_record_id($pid));
    $record['nama_pasien']   = ($pid==0 OR $pid == NULL)?'':$base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid);
    $record['is_send_adt'] = $rs->fields['is_send_adt'];
    //end
    $sql = "SELECT * FROM regcancel WHERE 1=2";
    $rs = $base->dbquery($sql);

    $sqlx = array();
    //delete all payment
    $sqlx[0] = "DELETE FROM bill_patient_payment WHERE bpid IN (SELECT b.bpid FROM bill_patient b WHERE b.regpid='$regpid')";

    # delete tindakan autocharge otomatis
    if($is_inpatient == 'f' && $current_dept_nr <> 27 && $doctor_id != '')
    {
			/*
      $sqlx[1] = "DELETE FROM bill_patient_row WHERE regpid = $regpid AND (
        (bphid = 3 AND bill_id IN (
            SELECT ptid FROM patient_tindakan WHERE regpid = $regpid AND ptiid IN (
              SELECT a.ptiid
              FROM poly_tdk_list a, poly_tdk_list_sub b, poly_tdk_sub c
              WHERE a.ptiid = b.ptiid AND b.ptsid = c.ptsid
                AND c.did = $current_dept_nr
                AND is_autocharge IS TRUE
            )
          )
        )
        OR
        bphid = 1
      )";
			*/
			$sqlx[1] = "DELETE FROM bill_patient_row WHERE regpid = $regpid AND (
				(bphid = 3 AND bill_id IN (
						SELECT ptid FROM patient_tindakan WHERE regpid = $regpid
							AND ptiid IN (SELECT b.ptiid FROM emp b WHERE b.pid = $doctor_id)
					)
				)
				OR
				bphid = 1
			)";
    }

    # RADIOLOGI
    $sqlx[2] = "DELETE FROM radiologi_order WHERE regpid='$regpid'";
    $sqlx[3] = "DELETE FROM radiologi_order_mst WHERE regpid='$regpid'";
    
    # LABORATORIUM
    $sqlLab = "SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid='$regpid'";
    $rsLab = $base->dbQuery($sqlLab);
    if(!$rsLab->EOF) while(!$rsLab->EOF) {
      $locidArray[] = $rsLab->fields['locid'];
      $rsLab->moveNext();
    }
    $sqlx[4] = "DELETE FROM laboratory_order_chem_detail WHERE locid IN (SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid='$regpid')";
    $sqlx[5] = "DELETE FROM laboratory_order_chem WHERE regpid='$regpid'";

    $sqlx[6] = "DELETE FROM mcu_firm_d WHERE regpid='$regpid'";

     $sqlx[7] = "DELETE FROM esign_document WHERE regpid = '$regpid'";

     $sqlx[8] = "DELETE FROM plasma_single_antrian_checkin WHERE regpid = '$regpid'";

     $sqlx[9] = "DELETE FROM makanan_extra WHERE idmak IN (SELECT idmak FROM makanan WHERE regpid = '$regpid')";

    //delete regpatient
     $sqlx[10] = "DELETE FROM regpatient WHERE regpid='$regpid'";
    //set deposit to 0 ==== do not do this ... [Tue May 11 10:10:16 WIT 2004]
    ////$sqlx[2] = "UPDATE person SET deposit=0 WHERE pid='$pid'";
    //insert to regcancel
    if (($totpay <= 0) || ($totpay==''))//no repay ...
    {
      $record['amount_paid'] = '0.00';
      $record['is_repaid']   = 't';
      $record['repaid_by']   =  $_SESSION['userdata']->pid;
      $record['repaid_date'] = $record['cancel_date'];
    }
     $sqlx[11] = $base->db->getInsertSQL($rs,$record);
/* // done in kasir.inc.php
    //update deposit is_taken
    $sqlx[4] = "UPDATE bill_patient_deposit SET is_taken='t',modify_id='{$_SESSION['userdata']->pid}',modify_time=NOW() WHERE pid='$pid'";
 */     

    foreach ($sqlx as $k=>$v)
    {
      	if(!$ok){
	  if(($k-1) == -1 || ($k-1) == 6){
	  	if($base->db->debug == true){
      			$base->db->RollbackTrans();
        		$this->myprint_r($k.$v);
      			die('DEBUG'.$this->get_var('act'));
   	  	}

          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, Karena sudah ada Billing');window.close();</script>");
        }elseif(($k-1) == 1 || ($k-1) == 2){
          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, Karena sudah ada orderan Radiologi');window.close();</script>");
        }elseif(($k-1) == 3 || ($k-1) == 4){
          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, Karena sudah ada orderan Laboratorium');window.close();</script>");
        }elseif(($k-1) == 5){
          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, Karena sudah ada orderan MCU');window.close();</script>");
	}else{
		if($base->db->debug == true)
    {
      $base->db->RollbackTrans();
        $this->myprint_r($k.$v);
      die('DEBUG'.$this->get_var('act'));
    }

          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, Karena sudah ada Billing');window.close();</script>");
        }
      }
      if ($ok){
        $ok = $base->dbquery($v);
      } 
      else break;
      $sql = $v;
    }

    $base->kcfg['soft_error'] = false;

    /* E : HAPUS SEP */
    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);

    // begin UPDATE cek KE rujukan BPJS 
    //if ($ifirm_reg == $ifirm_bpjs)
    if (in_array($ifirm_reg,$arr_ifirm_bpjs))
    {
      if($this->get_var('hapus_sep','t')=='t') {
        LoadClass('modules.webservice.vclaim');
        $tpr = new vclaim($base);
        $hapus = $tpr->sub_hapus_sep($base, $sep, $regpid);

        // $decode      = json_decode($hapus, true);
        $decode      = $hapus;
        $message     = $decode['metaData']['message'];
        $codestatus  = $decode['metaData']['code'];

        if ($codestatus != '200')
        {
          $base->db->RollbackTrans();
          die("<script language=\"javascript\">alert('Tidak Bisa Cancel Registrasi, ".$message."');window.close();</script>");
        }

				UNSET($_SESSION['session_bpjs']);
				UNSET($_SESSION['bpjs_sep_sess']);
				UNSET($_SESSION['verifikasi_bpjs_sess']);
      }
    }
    // END ypdate rujukan
    /* E : HAPUS SEP */

    if($base->db->debug == true)
    {     
      $base->db->RollbackTrans();
      die('DEBUG'.$this->get_var('act'));
    }

    if ($ok)
    {
        # SYSMEX
        if($locidArray && is_array($locidArray)) foreach($locidArray as $k => $locid) {
            $wsf = $this->_write_sysmax_file($base, $locid, 'CA');
        }

        //B: teramobilev3
        $url    = "/push/cancelPerjanjian";
        $peid   = $base->dbGetOne("SELECT peid FROM perjanjian_for_backup WHERE regpid = $regpid AND asal_bOoking = 'mobile'");
        if($peid != ''){
            $json_data = array(
            "peid"  => $peid
            );
            $modRequest = $this->mobileRequest($url, $json_data, true);
        }
        //E: teramobilev3
      
      $base->db->CommitTrans();

      //TRIGGER WORKLIST
      $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
      $url = $ipnodejs.'/pendaftaran/batal-regis';
      $data['regpid'] = $regpid;
      $data['doctor_id'] = $data_doctor_id;
      $data['dsid'] = $data_dsid;
      $payload = json_encode($data);
      $session = curl_init($url);
      curl_setopt($session, CURLOPT_HTTPHEADER, array(
          'Content-Type: application/json',
          'Content-Length: ' . strlen($payload))
      );
      curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
      curl_setopt($session, CURLOPT_POST, 1);
      curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
      $response = curl_exec($session);
      //TRIGGER WORKLIST

      # start update mobile apps - 7 oktober 2019 (isal)
  //Start Mobile {BASE_API}/Push/cancelPerjanjian
        $cekmobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mobileapps'");
        $apimobile      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='apimobile'");
        $rsid           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='rsidmobile'");
        $peid           = $base->dbGetOne("SELECT peid FROM perjanjian_for_backup WHERE regpid = $regpid AND referrer_dr = 'mobile appointment'");

        if($cekmobile == 't' && $peid != ''){
            $json_data = array(
                "token" => "09888gtgdbjkei838ksmsbgysbx8",
                "peid"  => $peid,
                "rsid"  => $rsid,
            );
            $json_data = json_encode($json_data);

            $ch = curl_init($apimobile.'/Push/cancelPerjanjian/');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($json_data))
            );
            $result_app = curl_exec($ch);
        }
    //End Mobile {BASE_API}/Push/cancelPerjanjian
    # end update mobile apps - 7 oktober 2019 (isal)
    }
    else //rollback
    {
      $this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg() . $sql);
      $base->db->RollbackTrans();
      return;
    }

		//B: mobile_jknv2_new
    if(trim($kode_booking_jkn) != ''){
			LoadClass('modules.webservice_jknv2');
			$jkn = new webservice_jknv2($base);
			$petugas_id = $this->S['userdata']->pid;
			$kode_update = 99; // Sepakat acuan tidak hadir/batal
			$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
			$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, $kode_booking_jkn, $kode_update, $data_req, $petugas_id, $data_booking_jkn->fields['regpid'], '', '', '', $data_booking_jkn->fields['ifirm_id']); // hanya di save lokal tanpa kirim karna data belum lengkap
			if($ok_save_jkn){ // Jika berhasil save data
				if($base->db->debug == true){
					// debug
				}
				elseif($jkn->sub_get_config_send_jkn($base,8)){ // Cek config pengiriman
					$ok_send_jkn = $jkn->sub_send_log_jkn($base, $kode_booking_jkn, $kode_update, $data_booking_jkn->fields['regpid']); // Kirim taskid
				}
			}
    }
    //E: mobile_jknv2_new
        
    if($this->get_var('act')=='is_perj') 
      die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
    else {
      #die("<script language=\"javascript\">window.opener.parent.location.replace('?mod=patient_ops_select_diagnosa&pid=".$pid."&page=identity&is_janji=f&".MYSID."'); window.opener.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid=$pid&".SID."');window.close();</script>");

      die("<script language=\"javascript\">window.opener.parent.location.replace('index5.php#m/patient/patient_profile/?pid=$pid'); window.close();</script>");
    }
  }/*}}}*/


  //========================PRIVATE============================

  function _fill_static_cancel($base,&$tpl)/*{{{*/
  {
    $tpl->Assign(array(
      'KEMBALI'         => $base->getLang('Tutup'),
      'ALASAN'          => $base->getLang('Alasan Pembatalan'),
      'INFORMASI_BATAL' => $base->getLang('Informasi Pembatalan Registrasi Pasien'),
      'DOBATAL'    => $base->getLang('Batalkan Registrasi'),
      'TGL_BATAL'  => $base->getLang('Tanggal'),
      'PETUGAS'    => $base->getLang('Petugas'),
      'PASSWORD'   => $base->getLang('Password Akses'),
      'KONFIRMASI' => $base->getLang('Lakukan Pembatalan ?'),
    'PERHATIAN'=> $base->getLang('Perhatian'),
    'AKSI_INI_AKAN_MENGHAPUS_SEMUA_DATA_REGISTRASI'=> $base->getLang('aksi ini akan menghapus semua data registrasi'),
    'PASIEN_BERSANGKUTAN'=> $base->getLang('pasien bersangkutan'),
    'TERMASUK_REKAM_MEDIS,CATATAN_DOKTER_DSB.'=> $base->getLang('termasuk rekam medis,catatan dokter,dsb'),
      'ERRMSG'     => $base->getLang($this->page_msg)
    ));
  }/*}}}*/

  function _fill_dynamic_cancel($base,$regpid,$pid,&$tpl)/*{{{*/
  {
    loadclass('dateparse');
    $d = new dateparse;
    $tpl->assign(array(
      'PID'           => $pid,
      'REGPID'        => $regpid,
    'IS_PERJ'     =>  $this->get_var('act'),
      'SID'           => SID,
      'VTGL_BATAL'    => $d->isodate2string(date('Y-m-d')),
      'VPETUGAS'      => $_SESSION['userdata']->real_name
    ));
  }/*}}}*/

  function _check_isdischarged($base,$regpid)/*{{{*/
  {
    $sql = "SELECT is_discharged FROM regpatient WHERE regpid='$regpid'";
    return $base->dbGetOne($sql);
  }/*}}}*/

}
?>
