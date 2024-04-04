<?php

  /**
  *
  *  "...good code is easy to understand and readable..."
  *
  **/

  # load patient class
  require '../patient.php';

  class patient_anestesi_sedasi extends patient
  {
    function __construct(&$base)
    {
      parent::__construct($base);
    }

    function run(&$base)
    {
      check_login($base);

      $base->dbsetMode(ADODB_FETCH_ASSOC);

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
      /* start codingan */
      LoadClass('dateparse');
      $orderid = intval($this->get_var('adlid'));
      $alid = intval($this->get_var('alid'));
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $regnum = $this->get_var('regnum');
      $mdl = $this->get_var('mdl','');
      $back = $this->get_var('back', '');

      $tpl = $base->_get_tpl('modules/patient/patient_anestesi_sedasi/patient_anestesi_sedasi.html');

      $_JWT = create_token();

      $sqlDocUrologi = "SELECT name_real, pid FROM person WHERE pid < 0 AND is_doctor='t' ORDER BY UPPER(name_real)";
      $rsDocUrologi = $base->db->Execute($sqlDocUrologi);
      $cbDocUrologi = $rsDocUrologi->getMenu2('eswl_doc_id', '', true, false, 0, 'id="eswl_doc_id" class="input-sm" myid="check_cara" type="select"');

      $tpl->assign(array(
        'RELPATH'         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'], // m
        'PROFILE_HEADER'  => _getProfilePasientHeader ($base, $pid, $regnum, $_JWT, $regpid), // m for patient modul
        'NAV'             => _getNav($base, $pid, $regnum, $_JWT, $regpid), // m for patient modul
        'REGPID'          => $regpid,
        'ALERT'           => $alert,
        'PID'             => $pid,
        'ALID'            => $alid,
        'cbDocUrologi'    => $cbDocUrologi,  
      ));

      if($orderid > 0) {
        $sql = "SELECT data_json FROM askep_data_list WHERE adlid = ?";
        $base->dbsetMode(ADODB_FETCH_ASSOC);
        $rs = $base->db->Execute($sql, array($orderid));
      }        

      # set javascript variable
      echo "<script>
              var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
              var _JWT = '".$_JWT."';
              var _PID = '".$pid."';
              var _REGNUM = '".$regnum."';
              var _REGPID = '".$regpid."';
              var _ORDERID = '".$orderid."';
              var _MYDATA = '".$rs->fields['data_json']."';
              var _SID = '".MYSID."';
          </script>";
      
      $tpl->echoParsedPage();
    }

  }

  auto_exec(__FILE__);