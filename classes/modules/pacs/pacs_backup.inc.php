<?php

class pacs extends Modules
{
  // tipe pacs yg digunakan: terapacs atau other
  var $pacs_type = 'other'; //other / terapacs

  //////////////////// NEW CONFIG: UNTUK KONEKSI WORKLIST BY SQL QUERY
  var $dbhost = '192.168.0.3';
  var $dbname = 'irad';
  var $dbuser = 'rr';
  var $dbpass = 'rr';
  var $dbtype = 'mysqlt'; // sesuai format adodb php
  var $dbport = '5432';
  var $db; // adodb db connection object
  //////////////////////////////////////////////////////////////////

    function _dbinit (&$base) /*{{{*/
    {

      if (!is_object($this->db))
      {
        // init
        $kcfg = array(
            'dbtype' => $this->dbtype,
            'dbhost' => $this->dbhost,
            'dbuser' => $this->dbuser,
            'dbpass' => $this->dbpass,
            'dbname' => $this->dbname,
            'dbport' => $this->dbport,
        );

          //db connection
          $this->db = &ADONewConnection($kcfg['dbtype']);

          // $this->db->debug = true;
          if ($kcfg['dbport'] == '')
            $this->db->Connect($kcfg['dbhost'], $kcfg['dbuser'], $kcfg['dbpass'], $kcfg['dbname']);
          else // special port ...
          {
            if ($kcfg['dbtype'] != 'postgres7')
              $this->db->Connect("{$kcfg['dbhost']}:{$kcfg['dbport']}", $kcfg['dbuser'], $kcfg['dbpass'], $kcfg['dbname']);
            else
              $this->db->Connect('host='.$kcfg['dbhost'].' port='.$kcfg['dbport'].' dbname='.$kcfg['dbname'].' user='.$kcfg['dbuser'].' password='.$kcfg['dbpass']);
          }
      }
    } /*}}}*/

  //parameter 'base' is a caller class that extends base class
  function pacs(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("pacs: base class not loaded");
  
    //run parent's constructor
    $this->Modules();

      // ini db
      // $this->_dbinit($base);

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    
    return $this;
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


  function sub_list_all($base)
  {
    $this->db->debug =true;
    $sql = "SELECT * FROM SERVICE_REQUEST";
    $rs = $this->db->Execute($sql);
    print_r($rs);
    die('test');
    while ($rs->EOF)
    {
      //echo "srid:{$rs->fields['srid']}";
      print_r($rs->fields);echo "<br><br>\n";
      $rs->moveNext();
    }
    exit;
  }


  function _sql_send_data($base, $data, $tipe)/*{{{*/
  { 
    /*echo '<pre>';
    print_r($data);
    echo '</pre>';*/
    
    if(!is_array($data)) return false;
    
    // tambah proses
    if($tipe==1) // add worklist
    {
      /**
      //$data['patientId']        = $this->get_medical_record_id($rs->fields['pid']);
      $data['patientId']        = $rs->fields['pid'] == 0 ? $rs->fields['roid'] * -1 : $this->get_medical_record_id($rs->fields['pid']);
      $data['patientName']      = $rs->fields['pasien'];
      $data['patientBirthDate']     = $rs->fields['date_birth'];
      $data['patientSex']       = $rs->fields['sex'];
      $data['spsId']          = $rs->fields['roid'];
      $data['spsStatus']        = 'SCHEDULED';
      $data['requestProcedureId']   = $rs->fields['roid'];
      $data['accessionNo']      = $rs->fields['roid'];
      //$data['studyiuid']        = $rs->fields['pacs_studyiuid'];
      $data['studyiuid']        = $rs->fields['roid'];
      $data['stationAet']       = 'DCM4CHEE';
      $data['spsStartDate']       = $rs->fields['tgl_order'];
      $data['spsStartTime']       = $rs->fields['jam_order'];
      $data['modality']         = trim($rs->fields['pacs_modality']) ? $rs->fields['pacs_modality'] : 'CT';
      $data['scheduledPerfPhysician'] = $rs->fields['dokter'];
      // bersihkan dari karakter aneh
      $data['spsDescription']     = str_replace('&','and',$rs->fields['radiologi_jenis_periksa']);
      $data['spsDescription']     = str_replace('"','',$data['spsDescription']);
      $data['spsDescription']     = str_replace("'",'',$data['spsDescription']);
      **/

      $this->db->beginTrans();
      //step 1: check patient sudah ada apa belum
        //print_r($this->db);
      $sql = "SELECT * FROM N_PATIENT WHERE patient_id='{$data['patientId']}'";
      $rs = $this->db->Execute($sql);
        //var_dump($rs);
      if ($rs->EOF)
      {
        //insert
        $sql = "SELECT * FROM N_PATIENT WHERE 1=2";
        $rs = $this->db->Execute($sql);
        $rec = array();
        $rec['patient_id'] = $data['patientId'];
        $rec['patient_name'] = $data['patientName'];
        $rec['birth_date'] = $data['patientBirthDate'];
        $rec['sex'] = strtoupper($data['patientSex']);
        //print_r($rs);
        //print_r($rec);
        $sql = $this->db->getInsertSql($rs, $rec);
        //echo "DEBUG:: $sql";
        $ok = $this->db->Execute($sql);
        if (!$ok) die(array('status'=>0, 'status_desc'=>'error insert patient'));
        $pid =  $this->db->insert_Id();
      }
      else
      {
        $pid = $rs->fields['id'];
      }
      //step 2:SERVICE_REQUEST
      $sql = "SELECT * FROM SERVICE_REQUEST WHERE 1=2";
      $rs = $this->db->Execute($sql);
      $rec = array();
      $rec['accession_number'] = $data['spsId'];
      $rec['referring_physicians_names'] = $data['scheduledPerfPhysician'];
      $rec['requesting_physician'] = $data['requesting_physician'];
      //$rec[''] = $data[''];
      $sql = $this->db->getInsertSql($rs, $rec);
      $ok = $this->db->Execute($sql);
      if (!$ok) die(array('status'=>0, 'status_desc'=>'error insert SERVICE_REQUEST'));
      $srid =  $this->db->insert_Id();

      //step 3: REQUESTED_PROCEDURE
      $sql = "SELECT * FROM REQUESTED_PROCEDURE WHERE 1=2";
      $rs = $this->db->Execute($sql);
      $rec = array();
      $rec['study_instance_uid'] = $data['spsId'];
      $rec['req_proc_desc'] = $data['spsDescription'];
      $rec['service_request_id'] = $srid;
      $rec['patient_internal_id'] = $pid;
      $sql = $this->db->getInsertSql($rs, $rec);
      $ok = $this->db->Execute($sql);
      if (!$ok) die(array('status'=>0, 'status_desc'=>'error insert SERVICE_REQUEST'));
      $rpid =  $this->db->insert_Id();
      $sql = "UPDATE REQUESTED_PROCEDURE SET req_proc_id='$rpid' WHERE id='$rpid'";
      $rs = $this->db->Execute($sql);


      //step 4: SCHED_PROC_STEP
      $sql = "SELECT * FROM SCHED_PROC_STEP WHERE 1=2";
      $rs = $this->db->Execute($sql);
      $rec = array();
      $rec['modality'] = $data['modality'];
      //$rec['scheduled_station_ae_title'] = $data['stationAet'];
      $rec['sched_proc_step_desc'] = $data['spsDescription'];
      $rec['req_proc_id'] = $rpid;
      $sql = $this->db->getInsertSql($rs, $rec);
      $ok = $this->db->Execute($sql);
      if (!$ok) die(array('status'=>0, 'status_desc'=>'error insert SCHED_PROC_STEP'));
      $sprid =  $this->db->insert_Id();
      $sql = "UPDATE SCHED_PROC_STEP SET sched_proc_step_id='$sprid' WHERE id='$sprid'";
      $ok = $this->db->Execute($sql);

      $this->db->commitTrans();

      $ret = array('status'=> 1, 'status_desc'=>'Worklist added.');
      //$url = 'modalityworklist?'.$url;
    }
    elseif($tipe==2) // remove worklist
    {
      $roid = intval($data['spsId']);
      $sql = "SELECT *  FROM WORKLIST_VIEW WHERE study_instance_uid='$roid'";
      $rs = $this->db->execute($sql);
      $sql = "DELETE FROM SCHED_PROC_STEP WHERE req_proc_id='{$rs->fields['reqProcId']}'";
      $this->db->execute($sql);
      $sql = "DELETE FROM REQUESTED_PROCEDURE  WHERE study_instance_uid='$roid'";
      $this->db->execute($sql);
      $sql = "DELETE FROM SERVICE_REQUEST WHERE id='{$rs->fields['servReqId']}'";
      $this->db->execute($sql);
      $ret = array('status'=> 1, 'status_desc'=>'Worklist removed.');
      $base->db->commitTrans();
      //$url = 'removeworklist?'.$url;
    }
    elseif($tipe==3) // check status
    {
      $roid = intval($data['spsId']);
      $sql = "SELECT study_instance_uid  FROM WORKLIST_VIEW WHERE study_instance_uid='$roid'";
      $rs = $this->db->Execute($sql);
      if ($rs->fields['study_instance_uid'] == $roid)
      {
        $ret = array('status'=> 1);
      }
      else
      {
        $ret =  array('status'=> 0, 'status_desc'=>'Worklist Not Available');
      }
      //$url = 'spsstatus/getspsstatus?'.$url;
    }
    elseif($tipe==4) // change status
    {
      $roid = intval($data['spsId']);
      $status = $data['status'];
      $sql = "SELECT * FROM WORKLIST_VIEW WHERE study_instance_uid='$roid'";
      $rs = $this->db->Execute($sql);
      if ($rs->fields['pps_status'] == '')
      {
        $sql = "SELECT * FROM MPPS WHERE 1=2";
        $rsi = $this->db->Execute($sql);
        $rec = array();
        $rec['sop_instance_uid'] = $roid;
        $rec['patient_name'] = $rs->fields['patient_name'];
        $rec['patient_id'] = $rs->fields['patient_id'];
        $rec['patient_sex'] = strtoupper($rs->fields['sex']);
        $rec['patient_birth_date'] = $rs->fields['birth_date'];
        $rec['pps_id'] = $roid;
        $rec['pps_status'] = $status;
        $rec['rel_path'] = $roid;
        $sql = $this->db->getInsertSql($rsi, $rec);
        $this->db->Execute($sql);
        $mppsid = $this->db->insert_Id();
        $sql = "INSERT INTO MPPS_SPS (mpps_id, study_instance_uid, accession_number, sps_id) VALUES ('$mppsid','$roid','$roid', '{$rs->fields['sched_proc_step_id']}')";
        $this->db->Execute($sql);
      }
      else
      {
        $sql = "UPDATE MPPS SET pps_status='$status' WHERE sop_instance_uid='$roid'";
        $this->db->Execute($sql);
      }

      $ret = array('status'=> 1, 'status_desc'=>'Worklist status changed.');
      $base->db->commitTrans();

      //$url = 'spsstatus/changespsstatus?'.$url;
    }
    elseif($tipe==5)
      $url = 'statuspatient/withparampatient?'.$url;
    else
    {
      $return['status'] = 0;
      $return['status_desc'] = 'PACS : Metode tidak ditemukan ('.$tipe.')';
      $ret = $return;
    }
        
            
    //$status = json_decode($return,true);  
    /** 
    if (strlen(strstr($return,'404 Not Found'))>0) {
      $status = array();
      $status['status']     = 0;
      $status['status_desc']  = '404 Server Not Found';
    }
    **/
    
    //$this->myprint_r($status);
    //die();
    
    // save history
    $rec['pacs_hprocess'] = $tipe;
    $rec['pacs_hrequest'] = $url;
    $rec['pacs_hresponse']  = $return;
    $rec['create_id']   = $this->S['userdata']->pid;
    $rec['modify_id']   = $this->S['userdata']->pid;    
    $sql = "SELECT * FROM pacs_history WHERE 1=2";
    $rs  = $base->dbQuery($sql);
    $sql = $base->db->getInsertSql($rs, $rec);    
    $ok = $base->dbQuery($sql);
    
    return $ret;
  }/*}}}*/

  function _send_data($base, $data, $tipe)/*{{{*/
  { 
    /*
    echo '<pre>';
    print_r($data);
    echo '</pre>';
    */
    
    if(!is_array($data)) return false;

    if ($this->pacs_type == 'other')
    {
      return $this->_sql_send_data($base, $data, $tipe);
    }

    
    // generate data ke url
    $arr_url = array();
    foreach($data as $param => $var)
    {
      $arr_url[] = $param.'='.$var;
    }   
    $url = implode('&',$arr_url);
        
    // tambah proses
    if($tipe==1) // add worklist
      $url = 'modalityworklist?'.$url;
    elseif($tipe==2) // remove worklist
      $url = 'removeworklist?'.$url;
    elseif($tipe==3) // check status
      $url = 'spsstatus/getspsstatus?'.$url;
    elseif($tipe==4) // change status
      $url = 'spsstatus/changespsstatus?'.$url;
    elseif($tipe==5)
      $url = 'statuspatient/withparampatient?'.$url;
    else
    {
      $return['status'] = 0;
      $return['status_desc'] = 'PACS : Metode tidak ditemukan ('.$tipe.')';
      return $return;
    }
        
    // tambah akses
    $link     = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'url'");
    $username   = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'username'");
    $password   = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'password'");
        
    $url = 'http://'.$link.'/mwlservlet/'.$url.'&username='.$username.'&password='.$password;
        
    $url = str_replace(' ','%20',$url);
    
    //echo $url;
    //die('<br>DIE');
            
    $process = curl_init($url);       
    curl_setopt($process, CURLOPT_RETURNTRANSFER, true);    
    $return = curl_exec($process);        
    $status = json_decode($return,true);  
    
    if (strlen(strstr($return,'404 Not Found'))>0) {
      $status = array();
      $status['status']     = 0;
      $status['status_desc']  = '404 Server Not Found';
    }
    
    //$this->myprint_r($status);
    //die();
    
    // save history
    $rec['pacs_hprocess'] = $tipe;
    $rec['pacs_hrequest'] = $url;
    $rec['pacs_hresponse']  = $return;
    $rec['create_id']   = $this->S['userdata']->pid;
    $rec['modify_id']   = $this->S['userdata']->pid;    
    $sql = "SELECT * FROM pacs_history WHERE 1=2";
    $rs  = $base->dbQuery($sql);
    $sql = $base->db->getInsertSql($rs, $rec);    
    $ok = $base->dbQuery($sql);
    
    curl_close($process);
    
    return $status;
  }/*}}}*/
  
  function sub_popup_add_worklist_by_roid($base)
  {
    //$this->db->debug =true;
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);   
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 

    $cek_pacs_modality = trim($base->dbGetone("SELECT b.pacs_modality FROM radiologi_order a, radiologi_setup b WHERE b.rsid = a.rsid AND a.roid = ".$roid));
    if ($cek_pacs_modality == '')
      die('<script>alert("PACS Modality Masih Kosong.");window.close();</script>');
    
    $return = $this->_check_status_by_roid($base, $roid);
        
    if($return['status'] == 1) // kalau sudah ada work list tidak boleh tambah baru
      die('<script>alert("Duplikat Worklist");window.close();</script>'); 
      
    $return = $this->_add_worklist_by_roid($base, $roid);
      
    if($return['status'] == 0)
    {
      $msg = 'Tambah Worklist Gagal. '.$return['status_desc'];
      //echo $return['status_desc'];
    }
    else
      $msg = $return['status_desc'];
      
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/

    //die('debug');
    
    die('<script>alert("'.$msg.'");window.opener.location.reload();window.close();</script>');    
  }
  
  function _add_worklist_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
        
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_add_worklist_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }
  
  function _add_worklist_by_roid($base, $roid)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $sql = "SELECT
            a.roid, d.pid, 
            (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as pasien, 
            to_char((CASE WHEN c.pid = 0 THEN c.lahir_bebas ELSE d.date_birth END),'YYYY-MM-DD') as date_birth, 
            UPPER(CASE WHEN c.pid = 0 THEN c.sex_bebas ELSE d.sex END) as sex, 
            to_char(b.tgl_order,'YYYYMMDD') as tgl_order,
            to_char(b.tgl_order,'HH24II') as jam_order,
            e.pacs_modality, f.name_real as dokter, h.name_real as requesting_physician,
            g.rad_group_name||' - '||e.jenis_periksa as radiologi_jenis_periksa 
        FROM radiologi_order a
            JOIN radiologi_order_mst b ON a.romid = b.romid
            JOIN regpatient c ON b.regpid = c.regpid
            JOIN person d ON c.pid = d.pid
            JOIN radiologi_setup e ON a.rsid = e.rsid
            JOIN radiologi_group g ON e.rgrid = g.rgrid
            LEFT JOIN person f ON a.tester_id = f.pid
            LEFT JOIN person h ON b.perujuk_id = h.pid
        WHERE a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)  
    {
      $return['status'] = 0;
      $return['status_desc'] = 'Data radiologi tidak ditemukan ('.$roid.')';
      return $return;
    }
    
    $data = array();
    
    // $data['patientId']         = $this->get_medical_record_id($rs->fields['pid']);
    $data['patientId']        = $rs->fields['pid'] == 0 ? $rs->fields['roid'] * -1 : $this->get_medical_record_id($rs->fields['pid']);
    $data['patientName']      = $rs->fields['pasien'];
    $data['patientBirthDate']     = $rs->fields['date_birth'];
    $data['patientSex']       = $rs->fields['sex'];
    $data['spsId']          = $rs->fields['roid'];
    $data['spsStatus']        = 'SCHEDULED';
    $data['requestProcedureId']   = $rs->fields['roid'];
    $data['accessionNo']      = $rs->fields['roid'];
    //$data['studyiuid']        = $rs->fields['pacs_studyiuid'];
    $data['studyiuid']        = $rs->fields['roid'];
    $data['stationAet']       = 'DCM4CHEE';
    $data['spsStartDate']       = $rs->fields['tgl_order'];
    $data['spsStartTime']       = $rs->fields['jam_order'];
    $data['modality']         = trim($rs->fields['pacs_modality']) ? $rs->fields['pacs_modality'] : 'CT';
    $data['scheduledPerfPhysician'] = $rs->fields['dokter'];
    $data['requesting_physician'] = $rs->fields['requesting_physician'];
    // bersihkan dari karakter aneh
    $data['spsDescription']     = str_replace('&','and',$rs->fields['radiologi_jenis_periksa']);
    $data['spsDescription']     = str_replace('"','',$data['spsDescription']);
    $data['spsDescription']     = str_replace("'",'',$data['spsDescription']);
                
    $return = $this->_send_data($base, $data, 1); 
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '".$data['spsStatus']."' WHERE roid = ".$roid);
    
    return $return; 
  }
  
  function _check_status_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
    
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_check_status_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }


  function _check_status_by_roid($base, $roid)
  {   
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
        
    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
                
    //http://192.168.250.58:8080/mwlservlet/spsstatus/getspsstatus?recProcId=168613&spsId=168613&username=admin&password=admin
    
    $return = $this->_send_data($base, $data, 3);
        
    /*echo '<pre> RETURN : ';
    print_r($return);
    echo '</pre>';*/
  
    $study_link = array();

    /*** ga kepake
    
    if(is_array($return))
    {
      foreach($return as $row_1 => $return_1)
      {
        if($row_1 == 'patients')
        {
          if(is_array($return_1))
          {
            foreach($return_1 as $row_2 => $return_2)
            { 
              if(is_array($return_2))
              {
                foreach($return_2 as $row_3 => $return_3)
                {         
                  if($row_3 == 'studies') 
                  { 
                    if(is_array($return_3))
                    {                     
                      foreach($return_3 as $row_4 => $return_4)
                      {
                        if(is_array($return_4))
                        {                     
                          foreach($return_4 as $row_5 => $return_5)
                          {
                            if($row_5 == 'study_link')  
                            {
                              $study_link[$return_5] = $return_5;
                            }                           
                          }
                        } 
                      }
                    } 
                  }
                }
              }
            }
          }
        }
      }
    }
    
  
    $count_study_link = count($study_link);   
    if($count_study_link > 0)
    {
      if($count_study_link == 1)
        $final_study_link = '';
      else
        $final_study_link = array();
      
      foreach($study_link as $row => $data)
      {
        if($count_study_link == 1)
          $final_study_link = $data;
        else
          $final_study_link[] = $data;
      }
      
      if(is_array($final_study_link))
        $final_study_link = serialize($final_study_link);
    }

    $final_study_link = str_replace('localhost',$link,$final_study_link);
    **/
    
    $link     = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'url'");
    $server_name  = $base->dbgetone("SELECT pacs_cdata FROM pacs_config WHERE pacs_cname = 'servername'");
    
    
    // jadinya hardcode aja, ngga ngambil dari getstatus
    $sql = "SELECT c.pid, d.pacs_studyiuid
        FROM radiologi_order a,
            radiologi_setup d,
            radiologi_order_mst b,
            regpatient c
        WHERE a.romid = b.romid AND
            a.rsid = d.rsid AND
            b.regpid = c.regpid AND
            a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    //$studyUID = $rs->fields['pacs_studyiuid'];
    $pid = $this->get_medical_record_id($rs->fields['pid']);
    
    $final_study_link = "http://".$link."/oviyam2/viewer.html?patientID=".$pid."&studyUID=".$roid."&serverName=".$server_name;
      
    //echo $final_study_link;
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order 
                  SET pacs_status = '".$return['sps_status_desc']."', 
                    pacs_study_link = '".$final_study_link."' 
                  WHERE roid = ".$roid);
    
    return $return;
  }

  function sub_popup_remove_worklist_by_romid ($base)
  {
    $romid = $this->get_var('romid');

    if ($romid == '') $romid = -1;

    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbGetone("SELECT a.is_valid FROM radiologi_order_mst a WHERE a.romid = ".$romid);
    if ($cekis_valid != 't') die('<script>alert("Order belum dikonfirmasi.");window.close();</script>');

    $return = $this->_check_status_by_romid($base, $romid);

    if ($return['status'] == 0) // kalau tidak ada work list tidak boleh hapus
      die('<script>alert("'.$return['status_desc'].'");window.close();</script>');

    $return = $this->_remove_worklist_by_romid($base, $romid);

    /*
    echo '<pre>';
    print_r($return);
    echo '</pre>';
    */

    die('<script>alert("'.$return['status_desc'].'");window.opener.location.reload();window.close();</script>');
  }
  
  function sub_popup_remove_worklist_by_roid($base)
  {
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 
      
    $return = $this->_check_status_by_roid($base, $roid);
    
    if($return['status'] == 0) // kalau tidak ada work list tidak boleh hapus
      die('<script>alert("'.$return['status_desc'].'");window.close();</script>');  
      
    $return = $this->_remove_worklist_by_roid($base, $roid);
          
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
        
    die('<script>alert("'.$return['status_desc'].'");window.opener.location.reload();window.close();</script>');    
  }
  
  function _remove_worklist_by_romid($base, $romid)
  {   
    $romid = ($romid=='') ? -1 : $romid;
        
    $sql = "SELECT *  
        FROM radiologi_order
        WHERE romid = ".$romid;
    $rs = $base->dbquery($sql);
    while(!$rs->EOF)
    {
      if($rs->fields['roid']!='')
        $return = $this->_remove_worklist_by_roid($base, $rs->fields['roid']);
      
      $rs->movenext();
    }
    
    return $return;
  }
    
  function _remove_worklist_by_roid($base, $roid)
  {   
    $roid = ($roid=='') ? -1 : $roid;
    
    // tidak boleh remove worklist yang sudah bukan SCHEDULED   
    $return = $this->_check_status_by_roid($base, $roid);     
    if($return['sps_status'] > 0) // kalau sudah ada work list tidak boleh tambah baru
      die('<script>alert("Worklist tidak bisa dihapus. Worklist status : '.$return['sps_status_desc'].'");window.close();</script>'); 
    
    $data = array();
      
    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
                
    $return = $this->_send_data($base, $data, 2);

    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '' WHERE roid = ".$roid);
    
    return $return;
  }
      
  function sub_change_status_popup($base)
  {
    $tpl = $base->_get_tpl('pacs_change_status.html');
    
    $roid = $this->get_var('roid');
    
    if($roid=='') $roid = -1;
    
    // cek sudah konfirmasi atau belum
    $cekis_valid = $base->dbgetone("SELECT a.is_valid FROM radiologi_order_mst a, radiologi_order b WHERE a.romid = b.romid AND b.roid =".$roid);
    if($cekis_valid!='t')
      die('<script>alert("Order belum dikonfirmasi.");window.close();</script>'); 
      
    $return = $this->_check_status_by_roid($base, $roid);
    
    if($return['status'] == 0) // kalau tidak ada work list tidak boleh edit
      die('<script>alert("'.$return['status_desc'].'");window.close();</script>');  
    
    $rs = $base->dbquery("SELECT b.pacs_stcode , d.rad_group_name||' - '||c.jenis_periksa as radiologi_jenis_periksa
              FROM radiologi_order a
                  LEFT JOIN pacs_status b ON a.pacs_status = b.pacs_stname
                  LEFT JOIN radiologi_setup c ON a.rsid = c.rsid
                  LEFT JOIN radiologi_group d ON c.rgrid = d.rgrid
              WHERE a.roid = ".$roid);
                    
    $curr_status = $rs->fields['pacs_stcode'];
    
    $sql_cb = "select pacs_stname,pacs_stcode from pacs_status order by pacs_stcode";
    
    $rs_cb = $base->dbquery($sql_cb);     
    $cmb = $rs_cb->getmenu2('pacs_stcode',$curr_status,false,false,0,'class="textbox"');

    $tpl->assign(array(     
      'JENISPERIKSA'  => $rs->fields['radiologi_jenis_periksa'],
      'CMBPACSSTATUS' => $cmb,
      'ROID'      => $roid,
      'SID'     => MYSID,
    ));
    
    $this->tpl = $tpl;
  }
    
  function sub_act_change_status_by_roid($base)
  {
    $roid = $this->get_var('roid');
    $pacs_stcode = $this->get_var('pacs_stcode');
    
    $return = $this->_change_status_by_roid($base, $roid, $pacs_stcode);
    
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    die('<script>window.opener.location.reload();window.close();</script>');  
  }
  
  function _change_status_by_roid($base, $roid, $new_status)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
    
    // localhost:8080/mwlservlet/spsstatus/changespsstatus?recProcId=RP-1240&spsId=SPS-1240&status=0&username=nirwan&password=nirwan

    $data['recProcId']  = $roid;
    $data['spsId']    = $roid;
    $data['status']   = $new_status;
                
    $return = $this->_send_data($base, $data, 4);

    $status_name = $base->dbgetone("SELECT pacs_stname FROM pacs_status WHERE pacs_stcode = ".$new_status);
    
    /*echo '<pre>';
    print_r($return);
    echo '</pre>';*/
    
    if($return['status'] == 1) 
      $ok = $base->dbquery("UPDATE radiologi_order SET pacs_status = '".$status_name."' WHERE roid = ".$roid);
    
    return $return;
  }
  
  function _get_list_status_patient_model_by_roid($base, $roid)
  {
    $roid = ($roid=='') ? -1 : $roid;
    
    $data = array();
    
    $sql = "SELECT a.*, b.*,to_char(b.tgl_order,'YYYYMMDD') as tgl_order, to_char(b.tgl_order,'HH24II') as jam_order,
            d.pid, d.name_real as pasien, to_char(d.date_birth,'YYYYMMDD') as date_birth, d.sex, 
            g.rad_group_name||' - '||e.jenis_periksa as radiologi_jenis_periksa, f.name_real as dokter,
            e.pacs_modality, e.pacs_studyiuid
        FROM radiologi_order a
            JOIN radiologi_order_mst b ON a.romid = b.romid
            JOIN regpatient c ON b.regpid = c.regpid
            JOIN person d ON c.pid = d.pid
            JOIN radiologi_setup e ON a.rsid = e.rsid
            JOIN radiologi_group g ON e.rgrid = g.rgrid
            LEFT JOIN person f ON a.tester_id = f.pid
        WHERE a.roid = ".$roid;
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)  
    {
      $return['status'] = 0;
      $return['status_desc'] = 'Data radiologi tidak ditemukan ('.$roid.')';
      return $return;
    }
    
    $data = array();
    
    // 192.168.0.13:8080/mwlservlet/statuspatient/withparampatient?username=admin&password=admin&patientId=9000-14-14-58&patientName=ANG SIN JONG&spsId=111604&spsStatus=0&recProcId=111604&startDatetime=201602152206  
    
    // $data['patientId']         = $this->get_medical_record_id($rs->fields['pid']);   
    $data['patientId']        = $rs->fields['pid'] == 0 ? $rs->fields['roid'] * -1 : $this->get_medical_record_id($rs->fields['pid']);
    $data['patientName']      = $rs->fields['pasien'];
    $data['spsId']          = $rs->fields['roid'];
    $data['spsStatus']        = 'SCHEDULED';
    $data['recProcId']        = $rs->fields['roid'];
    $data['startDatetime']      = $rs->fields['tgl_order'].$rs->fields['jam_order'];
                        
    $return = $this->_send_data($base, $data, 5); 
        
    return $return;     
  }
  
}

?>
