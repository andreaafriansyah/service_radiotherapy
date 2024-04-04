<?php 

	# load class patient
	require_once('../patient.php');

	class visite_doctor extends patient
	{
		function __construct(&$base)
		{
			parent::__construct($base);
		}

		function run(&$base)
		{
      check_login($base);
			$submenu = $this->get_var('cmd');
      if (method_exists($this,"sub_{$submenu}") && (!eregi('run',$submenu)))
      {
          $func = "sub_{$submenu}";
          $this->$func($base);
      }
      else 
          $this->index($base);
		}

		function index(&$base)
		{
      $tpl = $base->_get_tpl('modules/patient/visite_doctor/visite_doctor.html');
      $pid = $this->get_var('pid');      
      $regnum = $this->get_var('regnum');
      $regpid = $this->get_var('regpid');
      $jwt = create_token();

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'PROFILE_HEADER'  => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
        'NAV'     => _getNav($base, $pid, $regnum, $jwt, $regpid),
        'randomId'     => uniqid('',true),
      ));

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$jwt."';
              var _PID = '".$pid."';
              var _REGPID = '".$regpid."';
              var _REGNUM = '".$regnum."';
              var _SID = '".MYSID."';
            </script>";

	   	$tpl->echoParsedPage();
		}

		function sub_apiGetVisiteDoctor(&$base)/*{{{*/
		{
      //validate_token();
      //$base->db->debug = 1; 
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');

      $sql = "SELECT a.kdid, b.pid, b.no_reg AS regnum, a.regpid, a.status, a.tgl_kunjungan AS tgl, c.name_real AS nama,
                (CASE WHEN COALESCE(a.replacement_doc_id, 0) <> 0 THEN d.name_real ELSE '-' END) AS nama_rep,
                e.class_name, f.name_real AS input_by, a.is_keluarga
             FROM kunjungan_dokter a
             INNER JOIN regpatient b ON b.regpid = a.regpid
             INNER JOIN person c ON c.pid = a.pid
             LEFT JOIN person d ON a.replacement_doc_id = d.pid
             LEFT JOIN hotel_class e ON a.hcid = e.hcid
             INNER JOIN person f ON f.pid = a.create_id
             WHERE a.regpid = ?
             ORDER BY tgl";

      //supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $rs = $base->db->Execute($sql,array($regpid));

      $data = array();

      $no = 1;

      while( !$rs->EOF )
      {

        $data[] = array(
          $rs->fields['kdid'].'|'.$rs->fields['pid'].'|'.$rs->fields['regnum'].'|'.$rs->fields['regpid'].'|'.$rs->fields['status'].'|'.$rs->fields['is_keluarga'],
          date('F d, Y',strtotime($rs->fields['tgl'])),
          $rs->fields['nama'],
          $rs->fields['nama_rep'],
          $rs->fields['class_name'],
          $rs->fields['input_by'],
          ''
        );

        $rs->moveNext();
      }
        
      die(json_encode($data));
		}/*}}}*/    

    function sub_apiDelVisiteDoctor($base)/*{{{*/
  {
    # untuk function api harus validasi token dulu
      #validate_token();
    //$base->db->debug = true;
    $base->db->beginTrans();
    
    $rowid = $this->get_var('idorder');
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $is_discharged = $base->dbGetOne("select is_discharged from regpatient where regpid=".$regpid);
        //var_dump($rowid.$regpid.$pid);
    //die('masuk sini gak?');
    if($is_discharged == 't') //todo : cek untuk bill yg sudah di confirmed gak bisa di hapus.
    {
      die(json_encode(array('success'=>false,'msg'=>'Transaction aborted,patient has been discharged')));
    }
    else
    {
      $doc_id = $base->dbgetone("SELECT pid FROM kunjungan_dokter WHERE kdid=".$rowid);
      
      $sql = "DELETE FROM kunjungan_dokter WHERE kdid=".$rowid;
      $ok  = $base->db->Execute($sql);
      if($ok)
      {
        if($doc_id!='')  // kalau ada dokter yangsama dalam hari yang sama tapi isiannya dari soap, update aja supaya bill nya di generate triger
        {
          $sql = "UPDATE kunjungan_dokter SET alergi = NULL WHERE regpid=".$regpid." AND pid = ".$doc_id;
          $ok  = $base->db->Execute($sql);
        }
      }
    }
    
    if(!$ok)
    {
      $base->db->rollbackTrans();
      die(json_encode(array('success'=>false,'msg'=>'Penghapusan/Update Gagal')));
    }
    
    if($base->db->debug == true)
    {
      $base->db->rollbackTrans();
      die('D E B U G');
    }
    
    $base->db->commitTrans();

    die(json_encode(array('success'=>true,'msg'=>'Proses Done!')));
  }/*}}}*/ 

	}

	auto_exec(__FILE__);
