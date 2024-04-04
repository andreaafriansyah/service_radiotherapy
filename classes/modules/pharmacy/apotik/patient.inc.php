<?php
// $Id: patient.inc.php, v1.3 2004/09/14 15:16:04 firman Exp $
/**
 * @author Luki R <luki@terakorp.com>
 * @updated jaya <jaya_studiocs@yahoo.com> wed, feb 18 2004
 * @author Firman Wandayandi <firman@php.net>
 * TODO:
 * - doctor di assign ke date kunjungan saat ada pasien masuk (default null)
 * - bila transfer bed pasien, apa action lainnya ? (default none)
 * - bila pasien belum discharge, boleh add admit lagi ? (default N)
 * - bila pasien belum discharge, boleh edit tujuan layanan / dept ? (default Y)
 * - bila pasien sudah discharge, boleh edit ? (default Y)
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/11 15:29:52
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class patient extends person
{
    var $tpl = "";
    var $modname = "Patient";
    var $group_tpp = array(35=>'yes',36=>'yes');

    //parameter 'base' is a caller class that extends base class
    function patient(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("patient: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("patient: no submenu '$submenu' function");
    return $this;
    }/*}}}*/
  function sub_patient_search_result($base)/*{{{*/
  {
	$d = new DateParse;
    $tpl = $base->_get_tpl('patient_list.html');
    $tpl->defineDynamicBlock('row');

    $keyw = strtolower($this->Q['keyword']);
        //from admission search
    if (isset($this->Q['pid']))
    {
      $pid = preg_replace("/\D/","",$this->Q['pid']); //change this to reflect medrec numbering format
      $keyword1 =  rtrim(strtolower($this->Q['keyword1']));
      $keyword2 =  rtrim(strtolower($this->Q['keyword2']));

      $sql = "SELECT pid,name_real,name_marga, date_birth,birth_place,sex,addr_str FROM person WHERE";
      $sql.= " is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid<>'0' AND pid > 0";
      
      if($pid !='')
      {
        $chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
        foreach($chars as $k=>$v)
        {
          if($v>0)
          {
            $pid=substr($pid,$k);
            break;
          }
        }
        $sql.=" AND pid='$pid'";
      }
      if($keyword1 != '')
        $sql.=" AND ((LOWER(name_real) LIKE '%%{$keyword1}%%') OR (LOWER(name_marga) LIKE '%%{$keyword1}%%'))";
      if ($keyword2 != '')
        $sql.=" AND (LOWER(addr_str) LIKE '%%{$keyword2}%%')";
      
      //lama/*{{{*/
      /*
      $sql = "SELECT pid,name_real,name_marga, date_birth,birth_place,sex,addr_str FROM person";

      if ($pid != '') //only search from this.
      {
        $pid = @intval($pid); //change this to reflect medrec numbering format
        $sql .= " WHERE (pid='$pid') ";
      }
      else
      {
        if ($keyword1 != '')
        {
          $sql .= " WHERE ( (LOWER(name_real) LIKE '%%{$keyword1}%%' OR"
                          //." LOWER(name_family) LIKE '%%{$keyword1}%%' OR" 
                          ." LOWER(name_marga) LIKE '%%{$keyword1}%%') ) ";
          if ($keyword2 != '')
          {
            $sql .= " AND (LOWER(addr_str) LIKE '%%{$keyword2}%%') ";
          }
        }
        elseif ($keyword2 != '')
        {
          $sql .= " WHERE (LOWER(addr_str) LIKE '%%{$keyword2}%%') ";
        }
                else
                {
                    $sql .= " WHERE 1=1 ";
                }
      }


      $sql .= " AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid<>'0'";
      *//*}}}*/
    }
    else
    {
            //TODO: please check no. rekmed standard
      $mypid = preg_replace("/\D/","",$keyw);
      $chars = preg_split('//', $mypid, -1, PREG_SPLIT_NO_EMPTY);
      foreach($chars as $k=>$v)
      {
        if($v>0)
        {
          $mypid=substr($mypid,$k);
          break;
        }
      }

      /* Quoted, Firman Wandayandi <firman@php.net>, 2005/01/04 10:59:22
      $sql="SELECT pid,name_real,name_marga,addr_str,date_birth,birth_place,sex
              FROM person
            WHERE
             (
                  pid = '{$mypid}' OR
              (lpad(pid,6,'0') = '{$keyw}' OR
              LOWER(name_real) LIKE '%%{$keyw}%%'";
             // OR LOWER(name_family) LIKE '%%{$keyw}%%' 
             // OR LOWER(name_marga) LIKE '%%{$keyw}%%'
      */

      $sql = 'SELECT pid,name_real,name_marga,addr_str,date_birth,birth_place,sex
              FROM person
              WHERE
              (';

      $sql .= (!empty($mypid)) ? "pid = $mypid OR " : '';
      $sql .= "LOWER(name_real) LIKE '%%{$keyw}%%'
              )
             AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid <> '0' AND pid > 0";
    }
	$sql .=($sortby=$this->get_var('sortby')!='')?" ORDER BY ".$this->get_var('sortby'):" ORDER BY pid";

	// to get incoming url
	$link = "?";
    foreach($this->Q as $k => $v)
	{
		$link .= $k."=".$v."&";
	}

    $tpl->Assign(array(
		'TITLE'	=> $base->getLang('Hasil pencarian pasien'),
		'ACT_BYNAMA'	=> $link."sortby=LOWER(name_real)",
		'ACT_BYNORM'	=> $link."sortby=pid",
	));

        // for PREVNEXT
        $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");

    if ($rs->recordCount() == 1) // by pass ke data user
    {
      die("<script language=\"javascript\">window.location.replace('?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."');</script>");
      $this->Q['pid'] = $rs->fields['pid'];
      $this->Q['cmd'] = 'view_detail';
      return $this->sub_patient_detail($base);
    }

         if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT',$l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

    if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="4">
                                        <font color ="maroon"><em>Data Tidak Ditemukan</em></font></td></tr>');


    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
                'HREF'    => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
                'VSEX'    => $this->get_sex_image($rs->fields['sex']),
        'NAMA'     => ucwords($rs->fields['name_real']),
        'NAMA2'     => ucwords($rs->fields['name_marga']),
        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str'],
        'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
        'PILIH'    => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_patient_search($base)/*{{{*/
  {
    $this->sub_person_search($base);
    $this->tpl->assign('MOD','?mod=patient_search');
    //mode search bisa bermacam-macam tergantung dr link mana dijalankan
    $cmd = $this->Q['cmd'];
    if ($cmd == '') $cmd = 'view_detail';

    $this->tpl->assign('SEARCH',$base->getLang('Cari Pasien') . "<input type=hidden name=mod value='patient_search'>\r\n<input type=hidden name='cmd' value='$cmd'>");
  }/*}}}*/

  function sub_patient_search_medrec($base)/*{{{*/
  {
    $this->sub_person_search($base);
    $this->tpl->assign('MOD','?mod=patient_search_medrec');
    $this->tpl->assign('SEARCH',$base->getLang('Cari Pasien') . "<input type=hidden name=mod value='patient_search'>");
  }/*}}}*/

  function sub_search_to_admit($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('patient_search_admit.html');

    $tpl->assign(array(
          'AHREF'   => '?' . MYSID,
          'NAMA'    => 'Nama',
          'ALAMAT'  => 'Alamat',
		  'PASIEN_BEBAS'	=> $base->getLang('Pasien Bebas'),
          'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
          'HIDDEN'  => "<input type=hidden name=mod value='patient_search_admission'><input type='hidden' name='cmd' value='admission'>",
          'TITLE'   => $base->getLang('Cari Pasien untuk reservasi')));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_add_patient($base)/*{{{*/
  {
    //funcgsi sama dengan add untuk class person
    die('Please use class: Person function: add_person');
    //$this->add_person($base);
    //tapi disini langsung di admission
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("patient_flow.html");
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_patient($base)/*{{{*/
  {
        $tpl = $base->_get_tpl("patient_menu.html");

        $tpl->assign(array(
                    'SID'    => MYSID,
                    'BARU'   => $base->getLang('Pasien Baru'),
                    'REG'    => $base->getLang('Registrasi Pelayanan'),
                    'LIST'   => $base->getLang('Pasien yg Sedang Dirawat'),
            //  'NOMOR'   => $base->getLang('Register Penomoran'),
                    'PERJANJIAN'=>$base->getLang('Pasien Perjanjian'),
                    'BILL'   => $base->getLang('Billing'),
                    'LOOK'   => $base->getLang('Cari pasien'),
                    'CARI'   => '&nbsp; '.$base->getLang('Cari') . ' &nbsp;'
                    ));
        /*
        $tpl->defineDynamicBlock('lst');
        $menus = array(
                            $base->getLang('Pasien Baru')   => '?mod=person_add&' .MYSID,
                            $base->getLang('Registrasi Pelayanan') => '?mod=patient_admission&' .MYSID,
                            $base->getLang('List Pasien Rawat') => '?mod=patient_inside&' .MYSID,
                            $base->getLang('MedRec')    => '?mod=patient_medrec&' .MYSID,
                            $base->getLang('Billing')   => '?mod=patient_billing&' .MYSID
                     );

        foreach ($menus as $k=>$v)
        {
            $tpl->assignDynamic('lst',array(
          'AHREF' => $v,
          'TITLE' => $k));
            $tpl->parseConcatDynamic('lst');
        }
        */

    $this->tpl =& $tpl;
  }/*}}}*/

  /** link dari hasil search pasien */
  function sub_pasien_select($base)/*{{{*/
  {
        $_SESSION['janji'] = '';
        unset($_SESSION['janji']);
    switch ($this->Q['cmd'])
    {
      case 'view_detail':
        $this->sub_patient_detail($base);
        break;
      default:
        $this->tpl = $base->getMessagePage('konteks tidak ada');
        break;
    }
  }/*}}}*/

  /** view patient data */
  function sub_patient_detail($base)/*{{{*/
  {
    $this->sub_person_detail($base);
  }/*}}}*/

    //============FORM ADD ADMIT PASIEN===========

  /** admit pasien */
  function sub_patient_admit($base)/*{{{*/
  {
    $upid = @intval($this->Q['pid']);
    if (!$upid) $upid = $this->P['pid'];
    if ($upid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Harap memilih pasien.'));
      return;
    }

        $cek = $this->check_is_admitted($base,$upid);
        if ($cek != '')
        {
            $this->tpl = $cek;
            return;
        }
		

    $tipe = $this->Q['tipe'];
    if (!$tipe) $tipe = $this->P['tipe'];

    switch ($tipe)
    {
      case 0:
        $this->sub_patient_admit_inap($base);
        break;
      case 1:
        $this->sub_patient_admit_jalan($base);
        break;
      case 2:
        $this->sub_patient_admit_ugd($base);
        break;
      default:
        $this->sub_patient_admit_jalan($base);
        break;
    }
  }/*}}}*/

  /** admit pasien rawat inap */
  function sub_patient_admit_inap($base)/*{{{*/
  {
    $d = new DateParse();
    $upid = @intval($this->Q['pid']);
    if ($upid == '') $upid = @intval($this->P['pid']);

    $tpl = $base->_get_tpl('patient_form_admit_inap.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$upid), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }

    $sql = "SELECT * FROM person WHERE pid='$upid'";
    $rs = $base->dbquery($sql);


    //$sql = "SELECT class_name,hcid FROM hotel_class";
    //$rs2 = $base->dbquery($sql);

        $this->_fill_static_patient_admit($base,$tpl);
        $this->_fill_dynamic_patient_admit($base,$upid,$rs,$d,$tpl);

        //khusus
        $tpl->assign('REGISTRASI',$base->getLang('REGISTRASI PASIEN RAWAT INAP'));

      $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $sql = "SELECT a.pid,a.name_real,b.short_id,b.ir_code FROM person a,emp b
            WHERE a.pid=b.pid AND a.is_doctor='t' AND a.is_dead='f' AND b.is_discharged='f'";
    $rs = $base->dbquery($sql);
    $doctor_id = $this->get_var('doctor_id');

    $str = "<select name=\"doctor_id\" class=\"textbox\"><option></option>\r\n";
    while (!$rs->EOF)
    {
      $sel = "";

      $str .= "<option value=\"{$rs->fields['pid']}\">{$rs->fields['short_id']} {$rs->fields['name_real']} {$rs->fields['ir_code']}</option>\r\n";
      $rs->moveNext();
    }
    $str .= "</select>\r\n";

        $tpl->assign('SELECT_DOCTOR',$str);
   $this->tpl = $tpl;
  }/*}}}*/

  /** admit pasien rawat jalan */
  function sub_patient_admit_jalan($base)/*{{{*/
  {
    $_SESSION['from']='';
    $d = new DateParse();
    $upid = @intval($this->Q['pid']);
    if ($upid == '') $upid = intval($this->P['pid']);

    $did = $this->get_var('did');
    $dsid = $this->get_var('dsid');
    $h   = $this->get_var('h');

    $tpl = $base->_get_tpl('patient_form_admit_jalan.html');
    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    $tpl->assign('LIHAT_JADWAL_DOKTER','Pilih Jadwal Dokter');
        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$upid), 'template');	
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }


    $sql = "SELECT * FROM person WHERE pid='$upid'";
    $rs = $base->dbquery($sql);

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$upid,$rs,$d,$tpl);

    //khusus
    $tpl->assign('REGISTRASI',$base->getLang('REGISTRASI PASIEN RAWAT JALAN'));

    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $reload_str = "onChange=\"window.location.replace('?mod=patient_admit&tipe=1&pid={$upid}&did='+did.options[did.selectedIndex].value+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";

    $d = @intval($this->get_var('d',date('j')));
    $m = @intval($this->get_var('m',date('m')));
    $y = @intval($this->get_var('y',date('Y')));
    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

    $tgls = "<select name=\"d\" class=\"textbox\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\" $reload_str >\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);


    $sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
    $rs2 = $base->dbquery($sql);

    //default deptid yang ada
    //$defdid = $rs2->fields['did'];
    $defdid = '';
    if ($did == '') $did = $defdid;
    $did = @intval($did);

        //Utk link lihat dokter
        $dates = getdate($tstamp);
        $numday = $dates['wday'];
        $tpl->assign(array(
                'DAY'       =>  $d,
                'MONTH'   =>    $m,
        'H' =>$h,
                'MM'=>$m,
                'DD'=>$d,
                'YY'=>$y,
                'DDID'=>$this->get_var('did'),
                'YEAR'    =>    $y,
                'DID'       =>  $did,
                'PID'       =>  $upid,
                'VPAYB'=> 'checked',
                'VNUMDAY'   =>  $numday
                ));

    $tpl->assign(array(
          'JUMLAH_ANTRI'   => $base->getLang('Jumlah Antrian').' : ',
          'SELECT'          => $rs2->getMenu2('did',$did,true,false,0,"class=\"textbox\" $reload_str ")));

    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\" >\r\n";

    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";

        $strs .= "<option></option>";

    foreach ($sesi as $k=>$v)
    {
      if ($dsid != '')
      {
        $v['selected'] = '';
        if ($dsid == $v['dsid'])
        {
          $v['selected'] = 'selected';
        }
      }
      $jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
      $jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
      $strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
      if ($v['selected'] != '')
      {
        $dsid = $v['dsid'];
        $jml_antri = $v['jml'] . ' <font color=red>'. $v['status'].'</font>';
        $doctor_id = $v['doctor_id'];
      }
      if ($i == 0)
      {
        $default_antrian = $v['jml'];
        $default_doctor_id = $v['doctor_id'];
      }
      $i++;
    }
    $strs  .= "</select>\r\n";

    $jstr  .= "</script>\r\n";

    // Get queue count for current doctor's schedule.
    $queued = false;
    if (!empty($dsid)) {
        $reg_date = date("Y-m-d",mktime(0,0,0,date($m),date($d),date($y)));

        $sql = 'SELECT '.
                    'COUNT(peid) '.
               'FROM '.
                    'perjanjian '.
               'WHERE '.
                    "DATE(tgl_janji) = DATE('$reg_date') AND ".
                    "dsid = $dsid";
        $jml_antri = $base->dbgetOne($sql);

        $sql = 'SELECT '.
                   'COUNT(1) '.
               'FROM '.
                   'regpatient '.
               'WHERE '.
                   "DATE(reg_date) = DATE('$reg_date') AND ".
                   "dsid = $dsid";

        $jml_antri += $base->dbgetOne($sql);

        $sql = 'SELECT urutan '.
               'FROM perjanjian '.
               'WHERE '.
                    "DATE(tgl_janji) = DATE('$reg_date') AND ".
                    "pid = $upid AND ".
                    "dsid = $dsid";

        #print $sql;
        $res = $base->dbQuery($sql);
        if (!$res->EOF) {
            $nourut = $res->fields['urutan'];
            $queued = true;
        }

        $sql = 'SELECT '.
                    'MAX(perjanjian.urutan) as queue_a, '.
                    'MAX(regpatient.urutan) as queue_b '.
               'FROM '.
                    'perjanjian, regpatient '.
               'WHERE '.
                    "(DATE(perjanjian.tgl_janji) = DATE('$reg_date') AND ".
                        "perjanjian.dsid = $dsid) OR ".
                    "(DATE(regpatient.reg_date) = DATE('$reg_date') AND ".
                        "regpatient.dsid = $dsid) ";

        $sql = 'SELECT ' .
                 'MAX(max_urut) ' .
               'FROM (' .
                 'SELECT ' .
                    'MAX(urutan) AS max_urut '.
                 'FROM perjanjian '.
                 "WHERE DATE(tgl_janji) = DATE('$reg_date') AND dsid = $dsid" .
                 'UNION '.
                 'SELECT '.
                   'MAX(urutan) AS max_urut '.
                 'FROM regpatient '.
                 "WHERE DATE(reg_date) = DATE('$reg_date') AND dsid = $dsid".
               ') AS tb_urut';

        #print_r($res->fields);
        #print $sql;
        $nourut = ((int) $base->dbGetOne($sql)) + 1;
        /*$nourut = 0;
        if (!$res->EOF) {
            $nourut = max((int) $res->fields['queue_a'], (int) $res->fields['queue_b']);
            print $nourut;
        }*/
    }

    #print $nourut;
    #$nourut =  ($queued) ? $nourut : 1;
    if (($jml_antri == "?") && ($default_antrian != "?"))
    {
      $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
      #$nourut = ($queued) ? $nourut : intval($default_antrian) + 1;
    }
    elseif ($jml_antri != "?")
    {
      #$nourut =  ($queued) ? $nourut : $jml_antri + 1;
      $jml_antri = "<strong>$jml_antri</strong> pasien";
    }

    if ($jml_antri == "?")
    {
      $jml_antri = '[<strong>'.$base->getLang('jadwal tidak terdaftar').'</strong>]';
    }

    // Pasien Perjanjian.
    if(($peid = $this->get_var('peid', null)) !== null) {
        $sql_janji = "SELECT urutan, tgl_janji, dsid FROM perjanjian WHERE peid=$peid";
        #print $sql_janji;
        $res = $base->dbQuery($sql_janji);
        if (!$res->EOF) {
            $nourut = $res->fields['urutan'];

            $sql_janji = 'SELECT '.
                            'MAX(urutan) AS antrian '.
                         'FROM '.
                            'perjanjian '.
                         'WHERE '.
                            'dsid = '. $res->fields['dsid'] . ' AND '.
                            "DATE(tgl_janji) = DATE('". $res->fields['tgl_janji'] ."')";
            $res = $base->dbQuery($sql_janji);
            //$jml_antri = $res->fields['antrian'];
        }
    }

    if ($doctor_id == '') $doctor_id = $default_doctor_id;

    $sql_doc = "SELECT b.pid,b.name_real,c.ir_code,c.short_id
            FROM
              person b,emp c,doctor_dept d
            WHERE
              b.is_doctor='t' AND b.pid=c.pid AND
              c.is_discharged='f' AND b.is_dead='f' AND c.empid=d.empid AND
              d.did='$did'";

    $rs = $base->dbquery($sql_doc);
    $str  = "<select name=\"doctor_id\" class=\"textbox\" >";
        $str .= "<option></option>";

        $y=@intval($this->get_var('y'));
        $m=@intval($this->get_var('m'));
        $d=@intval($this->get_var('d'));
        $doc_id =@intval($this->get_var('doctor_id'));
        $dsid = @intval($this->get_var('dsid'));

        while (!$rs->EOF)
    {
      $sel = '';
      if ($rs->fields['pid'] == $doctor_id) $sel = 'selected';
      $str .= "<option value=\"{$rs->fields['pid']}\" $sel>".$rs->fields['short_id'] .' '. $rs->fields['name_real'] . ' ' . $rs->fields['ir_code'] . "</option>\r\n";
      $rs->moveNext();
    }
    $str  .= "</select>\r\n";

        //cek jadwal sebelumnya berdasarkan tanggal dan jam
        $sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
                             where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m'
                                                 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
                                                 and (select EXTRACT(year from mulai))='$y'
                                                 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

        $rs_cek = $base->dbquery($sql);
        $id_dok = $rs_cek->fields['pid'];
        $str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "Dokter sedang berhalangan": '';

        // menampilkan dokter cadangan
        $sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid
                                                                and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
        $rs= $base->dbquery($sql_doc_cad);
        $str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'class="textbox"');

        $dok_backup = ($str_doc !='' )?     "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">Dokter Pengganti</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";

        $tpl->assign(array(
                    'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
                    'CEK_DOK'=>$str_doc,
                    'DOC_CADANGAN'=>$dok_backup,
          'VDOKTER' => $str,
                    'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
                    'DDSID'=>($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid'),
          'SESI'    => $jstr . $strs,
          'NOURUT'    => $nourut,
          'VANTRI'  => $jml_antri

      ));

    //no. panggil & waktu masuk pasien
    $sql = "SELECT a.start_hour,a.end_hour FROM doctor_schedule a WHERE a.dsid='$dsid'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $js = intval($rs->fields['start_hour']);
      $je = intval($rs->fields['end_hour']);
      $jd = ($je-$js) * 60;
      $bg = $base->kcfg['lama_periksa'];

    }

    $jam_masuk = '';
    $tpl->Assign('JAM_MASUK',$jam_masuk);
    

        $this->tpl = $tpl;
  }/*}}}*/

  /** admit pasien UGD */
  function sub_patient_admit_ugd($base)/*{{{*/
  {
        //$this->tpl = $base->getMessagePage('notyet');

  }/*}}}*/


    //============FORM EDIT ADMIT PASIEN===========

  /** edit admit pasien, ID based on regpid */
  function sub_patient_edit_admit($base)/*{{{*/
  {
    $regpid = $this->Q['regpid'];
    if (!$regpid) $regpid = $this->P['regpid'];
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Harap memilih kunjungan.'));
      return;
    }
    $regpid = @intval($regpid);

    $tipe = $this->get_admit_type($base,$regpid);

    switch ($tipe)
    {
      case 0:
        $this->sub_patient_edit_admit_inap($base);
        break;
      case 1:
        $this->sub_patient_edit_admit_jalan($base);
        break;
      case 2:
        $this->sub_patient_edit_admit_ugd($base);
        break;
      default:
                $this->tpl = $base->getMessagePage($base->getLang('Tipe kedatangan pasien tidak diketahui.'));
                return;
    }
  }/*}}}*/

  /** edit admit pasien rawat inap */
  function sub_patient_edit_admit_inap($base)/*{{{*/
  {
    $d = new DateParse();
    $regpid = $this->Q['regpid'];
    if (!$regpid) $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);

    $tpl = $base->_get_tpl('patient_form_admit_inap.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }


    $sql = "SELECT * FROM vregpatient WHERE regpid='$regpid'";
    $rs = $base->dbquery($sql);

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$rs->fields['pid']), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,$regpid), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }

    $sql = "SELECT class_name,hcid FROM hotel_class";
    $rs2 = $base->dbquery($sql);
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

        $this->_fill_static_patient_admit($base,$tpl);

    $tpl->assign(array(
                'REGPID'       => $regpid,
        'REGISTRASI'   => $base->getLang('EDIT REGISTRASI PASIEN RAWAT INAP'),
        'NOTYET'       => $this->get_medical_record_id($regpid),
        'VTGLREG'       => $d->dbtstamp2string($rs->fields['reg_date']),
        'PID'          => $rs->fields['pid'],
        'VNAMA_PASIEN'    => $rs->fields['name_real'] . ($rs->fields['name_marga'] ? " , {$rs->fields['name_marga']}" : ""),
        'VNAMA_KELUARGA'    => $rs->fields['name_family'],
        'VBIRTH'    => $d->isodate2string($rs->fields['date_birth']),
        'VJK'    => $this->get_sex($rs->fields['sex']),
        'VALAMAT_RUMAH'    => $rs->fields['addr_str'],
                'CLNAME'          => $rs->fields['class_name'],
        'SELECT_KELAS'    => '',
        //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$rs->fields['hcid'],false,false,0,'class="textbox"'),
        'SELECT_DOCTOR'   => $rs->fields['nama_dokter'],
        'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Pindah Kamar Rawat'),
        'NOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
        'HBID' => $rs->fields['hbid'],
        'VBED_NR' => $rs->fields['bed_nr'],
        'VROOM_NR' => $rs->fields['room_prefix'] .' '. $rs->fields['room_nr'],
        'VRUJUK' => $rs->fields['referrer_dr'],
        'VDIAG' => $rs->fields['referrer_diagnosis'],
        'VASURANSI' => $rs->fields['insurance_class_nr'],
        'VTERAPI' => $rs->fields['referrer_recom_therapy'],
        'VNOTE' => $rs->fields['referrer_notes'],
        'VPAYA' => ($rs->fields['financial_class_nr'] == '1') ? 'checked' : '',
        'VPAYP' => ($rs->fields['financial_class_nr'] == '2') ? 'checked' : '',
        'VPAYB' => ($rs->fields['financial_class_nr'] == '3') ? 'checked' : ''
        ));

    $this->tpl = $tpl;
  }/*}}}*/

  /** edit admit pasien rawat jalan *//*dikerjakan ntar lebih lanjut
  function sub_patient_edit_admit_jalan($base)/*{{{*/
/*  {
    $d = new DateParse();
    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $tpl = $base->_get_tpl('patient_form_admit_jalan.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }

    $tpl->assign('LIHAT_JADWAL_DOKTER','Lihat Jadwal Dokter');

    $sql = "SELECT * FROM vregpatient_jalan WHERE regpid='$regpid'";
    $rs = $base->dbquery($sql);

    $upid = $rs->fields['pid'];
    $did  = $rs->fields['current_dept_nr'];

    $dsid = $this->get_var('dsid');

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_ops_menu($base,$rs->fields['regpid'],$rs->fields['is_discharged']), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,$regpid), 'template');

    if($this->get_var('rujukan') == 1){
            $tpl->assign(array(
                                    'VRUJUK_DALAM' =>"CHECKED",
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }elseif($this->get_var('rujukan') == 2){
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"CHECKED",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>""
                                    ));
        }else{
            $tpl->assign(array(
                                    'VRUJUK_LUAR' =>"",
                                    'VRUJUK_DALAM' =>"",
                                    'VRUJUK_SENDIRI' =>"CHECKED"
                                    ));
        }

    $tpl->assign(array(
                        'REGISTRASI'=>$base->getLang('EDIT REGISTRASI PASIEN RAWAT JALAN'),
                        'NOREG'=>$base->getLang('No Registrasi'),
                        'NORM'=>$base->getLang('No. Rekam Medis'),
                        'NAMA_PASIEN'=>$base->getLang('Nama Pasien'),
                        'NAMA_KELUARGA'=>$base->getLang('Nama Keluarga'),
                        'BIRTH'=>$base->getLang('Tanggal Lahir'),
                        'JK'=>$base->getLang('Jenis Kelamin'),
                        'ALAMAT_RUMAH'=>$base->getLang('Alamat Rumah'),
                        'TGLREG'=>$base->getLang('Tanggal Registrasi'),
                        'KLINIK_/_DEPARTMENT'=>$base->getLang('Klinik / Unit Tujuan'),
                        'SESI_PERIKSA'=>$base->getLang('Sesi Periksa'),
                        'NAMA_DOKTER'=>$base->getLang('Dokter Pemeriksa'),
                        'DIRUJUK_OLEH'=>$base->getLang('Dirujuk Oleh'),
                        'CATATAN_RUJUKAN'=>$base->getLang('Catatan Rujukan'),
                        'TIPE_PEMBAYARAN'=>$base->getLang('Tipe Pembayaran'),
                        'ASURANSI'=>$base->getLang('Asuransi'),
                        'PERUSAHAAN'=>$base->getLang('Perusahaan'),
                        'BAYAR_CASH'=>$base->getLang('Bayar Cash'),
                        'SAVE'=>$base->getLang('Save'),
                        'BATAL'=>$base->getLang('Batal')
                        ));
    $tpl->assign(array(
                        'NOTYET'=>$this->get_medical_record_id($regpid),
                        'NOREKMED'=>$this->get_medical_record_id($rs->fields['pid']),
                        'VNAMA_PASIEN'=>$rs->fields['name_real'].''.$rs->fields['name_marga'],
                        'VNAMA_KELUARGA'=>$rs->fields['name_family'],
                        'VBIRTH'=>$rs->fields['date_birth'],
                        'VTGLREG'=>$d->dbtstamp2string($rs->fields['reg_date']),
                        'VJK'=>ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
                        'VALAMAT_RUMAH'=>$rs->fields['addr_str'],
                    ));

    $sql = "SELECT name_formal,did FROM department";
    $rs2 = $base->dbquery($sql);

        $arrdate = getdate(time());
        $weekday = $arrdate['wday'];//0=minggu, 6=sabtu
        $hourday = $arrdate['hours'];

    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));


    $sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
    $rs2 = $base->dbquery($sql);
    //Utk link lihat dokter
        $dates = getdate($tstamp);
        $numday = $dates['wday'];
        $tpl->assign(array(
                'DAY'       =>  $d,
                'MONTH'   =>    $m,
                'YEAR'    =>    $y,
                'DID'       =>  $did,
                'PID'       =>  $upid,
                'VNUMDAY'   =>  $numday
                ));
    $tpl->assign(array(
          'JUMLAH_ANTRI'   => $base->getLang('Jumlah Antrian').' : ',
          'SELECT'              => $rs2->getMenu2('did',$did,false,false,0,"class=\"textbox\" $reload_str")));



    $this->tpl = $tpl;
  }/*}}}*/


  function sub_patient_edit_admit_jalan_orig($base)/*{{{*/
  {
    $d = new DateParse();
    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $did = $this->get_var('did');
    $dsid = $this->get_var('dsid');

    $tpl = $base->_get_tpl('patient_form_admit_jalan.html');

    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    $tpl->assign('LIHAT_JADWAL_DOKTER','Pilih Jadwal Dokter');

    $sql = "SELECT * FROM vregpatient_jalan WHERE regpid='$regpid'";
    $rs = $base->dbquery($sql);

        //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$rs->fields['pid']), 'template');
        //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,$regpid), 'template');

    $sql = "SELECT name_formal,did FROM department";
    $rs2 = $base->dbquery($sql);

        $arrdate = getdate(time());
        $weekday = $arrdate['wday'];//0=minggu, 6=sabtu
        $hourday = $arrdate['hours'];

        //construst javascript
        $sql = "SELECT pid,short_id,name_real,ir_code
                        FROM all_doctor_schedule
                        WHERE weekday='$weekday'";



        $this->_fill_static_patient_admit($base,$tpl);

    $tpl->assign(array(
                'REGPID'       => $regpid,
        'REGISTRASI'   => $base->getLang('EDIT REGISTRASI PASIEN RAWAT JALAN'),
        'NOTYET'       => $this->get_medical_record_id($regpid),
        'VTGLREG'       => $d->dbtstamp2string($rs->fields['reg_date']),
        'PID'          => $rs->fields['pid'],
        'VNAMA_PASIEN'    => $rs->fields['name_real'] . ($rs->fields['name_marga'] ? " , {$rs->fields['name_marga']}" : ""),
        'VNAMA_KELUARGA'    => $rs->fields['name_family'],
        'VBIRTH'    => $d->isodate2string($rs->fields['date_birth']),
        'VJK'    => $this->get_sex($rs->fields['sex']),
        'VALAMAT_RUMAH'    => $rs->fields['addr_str'],
        'SELECT'    => $rs2->getMenu2('did',$rs->fields['current_dept_nr'],false,false,0,'class="textbox"'),
        'NOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
        'VRUJUK' => $rs->fields['referrer_dr'],
        'VDIAG' => $rs->fields['referrer_diagnosis'],
        'VASURANSI' => $rs->fields['insurance_class_nr'],
        'VTERAPI' => $rs->fields['referrer_recom_therapy'],
        'VNOTE' => $rs->fields['referrer_notes'],
        'VPAYA' => ($rs->fields['financial_class_nr'] == '1') ? 'checked' : '',
        'VPAYP' => ($rs->fields['financial_class_nr'] == '2') ? 'checked' : '',
        'VPAYB' => ($rs->fields['financial_class_nr'] == '3') ? 'checked' : ''
        ));

    $this->tpl = $tpl;
  }/*}}}*/


    //=============== ACT ADMIT ============ */

    /** act admit pasien */
    function sub_act_admit_patient($base)/*{{{*/
    {
    $upid = @intval($this->P['pid']);

        if ($this->P['regpid'] == '') //add baru
        {
            $cek = $this->check_is_admitted($base,$upid);
            if ($cek    != '')
            {
                $this->tpl = $cek;
                return;
            }
        }

    $tipe = $this->P['tipe'];
    switch ($tipe)
    {
      case 0:
        $this->act_admit_inap($base,$upid);
        break;
      case 1:
        $this->act_admit_jalan($base,$upid);
        break;
      case 2:
        $this->act_admit_ugd($base,$upid);
        break;
      default:
        $this->act_admit_jalan($base,$upid);
        break;
    }
    }/*}}}*/

    /** act admit pasien inap */
    function act_admit_inap($base,$upid)/*{{{*/
    {
    $hbid = @intval($this->P['hbid']);
        $regpid = @intval($this->P['regpid']);

        if($hbid =='')
        {
            $this->page_msg = ("<script language=javascript>alert(\"Harap memilih kamar rawat !\");</script>");
             return $this->sub_patient_admit_inap($base);
        }

        $rujukan = $this->P['rujukan'];
        if($rujukan == '1')//dr dari dalam
        {
            $ref_dr = "Dokter BMC";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = $this->get_var('rujuk_id');
        }elseif($rujukan == '2'){  //dr dari luar
            $ref_dr = "Dari Luar";
            $ref_name = $this->P['nama_luar'];
            $ref_addr = $this->P['alm_luar'];
            $rdid = $this->P['id_luar'];
            $ref_int_dr = "";
        }elseif($rujukan == '3'){   //keinginan sendiri
            $ref_dr = "Keinginan Sendiri";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = "";
        }
        if ($this->P['regpid'] != '') //edit
        {
            $sql = "SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='{$this->P['regpid']}'";
            $oldhbid = $base->dbgetOne($sql);
            if ($this->P['hbid'] != $oldhbid) //transfer
            {
                $sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
            }
        }
        else //add
        {
            $sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
        }
        //check room ... again !!
    $chbid = $base->dbGetOne($sql);

    if ((!$chbid) || ($chbid != $hbid)) // weird ...
    {
      $this->tpl = $base->getMessagePage($base->getLang('Bed ini tidak dapat di tempati.'));//."({$chbid} : {$hbid} : $sql)"));
      return;
    }

    //update regpatient
    $record = array();
    if ($this->P['doctor_id'] != '') $record['doctor_id'] = $this->P['doctor_id'];

        if ($regpid == '') //add
        {
          $record['pid'] = $this->P['pid'];
          $record['is_inpatient'] = 't';
          $record['is_perjanjian'] = 'f';
          $record['is_icu'] = 'f';
          $record['is_disharged'] = 'f';
          $record['is_in_dept']  = 'f';
          $record['reg_date']    = "'". $base->db->dbtimestamp(time()) . "'";
          $record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
          $record['create_id']   = $_SESSION['userdata']->pid;
        }

        $record['referrer_name'] = $ref_name;
        $record['referrer_address'] = $ref_addr;
        $record['referrer_internal_dr'] = $ref_int_dr;
        $record['reg_procedure'] = $this->P['pros_msk'];
        $record['referrer_dr'] = $ref_dr;
        $record['rdid'] = $rdid;

        $record['current_dept_nr'] = $base->dbGetOne("SELECT did FROM department WHERE dept_code='RI'");
        $record['current_bed_nr'] = $this->P['hbid'];
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
        $record['referrer_diagnosis'] = $this->P['diag'];
        $record['referrer_recom_therapy'] = $this->P['terapi'];
        $record['referrer_notes'] = $this->P['catatan'];
        $record['financial_class_nr'] = $this->P['pay'];
        $record['insurance_class_nr'] = $this->P['asuransi'];
        $record['ifirm_id'] = (!empty($this->P['ifirm_id'])) ?(int) $this->P['ifirm_id'] : 'null';

        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
        
        $record['req_hcid'] = $this->get_var('req_hcid');
        $record['is_differ'] = ($this->get_var('hcid')!=$this->get_var('req_hcid'))?'t':'f';
    // Sets adodb to converting all PHP nulls to SQL nulls.
    # !!SQL error.
    //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);

    $myid = $_SESSION['userdata']->pid;

        if ($this->P['regpid'] == '') //add baru
        {
            $sql = "SELECT * FROM regpatient WHERE regpid=-1";
      $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        $sql1 = "UPDATE hotel_bed SET is_booked='t',start_booked=NULL,modify_id='$myid' WHERE hbid='{$this->P['hbid']}'";

        //bila ada error jgn langsung die, tp kembali ke page awal
      $base->kcfg['soft_error'] = true;

        $base->db->BeginTrans();
      $rss = $base->dbquery($sql);
        if ($rss) $rss = $base->dbquery($sql1);
        if ($rss){
                $base->db->CommitTrans();

                //delete pasien perjanjian
                $cek_prj = $base->dbgetOne("select COUNT(pid) from hotel_waiting where pid='".$this->P['pid']."'");
                if($cek_prj > 0) $base->dbquery("delete from hotel_waiting where pid='".$this->P['pid']."'");

      }else{
        $this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
                $base->db->RollBackTrans();
            }

        $base->kcfg['soft_error'] = false;
        }
        else //update , pindah ruang
        {
        $sql = "SELECT * FROM regpatient WHERE regpid='{$this->P['regpid']}'";
      $rs = $base->dbquery($sql);
            $sql2 = '';
            if ($rs->fields['current_bed_nr'] != $this->P['hbid'])
            {
                //TODO: action when transfer patient to other room !!!!!!!!!!!
            $sql2 = "UPDATE hotel_bed SET is_booked='f' WHERE hbid='{$rs->fields['current_bed_nr']}'";
            }
        $sql = $base->db->getUpdateSQL($rs,$record);
        $sql1 = "UPDATE hotel_bed SET is_booked='t',start_booked=NULL WHERE hbid='{$this->P['hbid']}'";


        //bila ada error jgn langsung die, tp kembali ke page awal
      $base->kcfg['soft_error'] = true;

        $base->db->BeginTrans();
      $rss = $base->dbquery($sql);
        if ($rss) $rss = $base->dbquery($sql1);
        if (($rss) && ($sql2 != ''))
            {
                $rss = $base->dbquery($sql2);
            }

        if ($rss)
            {
                $base->db->CommitTrans();
                //delete pasien perjanjian rawat inap
                $base->dbquery("delete from hotel_waiting where pid='$pid' ");
            }
      else
            {
        $this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
                $base->db->RollBackTrans();
            }

        $base->kcfg['soft_error'] = false;
        }

    if ($rss == false)
    {
      $this->sub_patient_admit_inap($base);
      return;
    }

    if ($regpid == '')
    {
      //lihat person pid baru
      $sql = "select currval('regpatient_regpid_seq')";
      $newpid = $base->dbGetOne($sql);
      $this->Q['regpid'] = $newpid;
    }
    else
    {
      $this->Q['regpid'] = $regpid;
    }

        //OKE here ...
    LoadClass('modules.person.patient.printpopup');
    $tpr = new PrintPopUp($base,'do_nothing');
        $tpr->tmp_regpid = $this->Q['regpid'];
        $tpr->sub_print_tracer($base);

    $this->sub_patient_admit_detail($base);
    }/*}}}*/

    /** act admit pasien jalan */
    function act_admit_jalan($base,$upid)/*{{{*/
    {
        //die('stop');
        $rujukan = $this->get_var('rujukan');
        $pid=@intval($this->get_var('pid'));
    //catat jam reg, sesuai pilihan
    $h = $this->get_var('h');
    if ($h == '') $h = date('G');

        $tstamp = mktime($h,date('i'),00,$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
    $reg_date = date('Y-m-d H:i:s',$tstamp);

        $date = date('Y-m-d',$tstamp);

        $date_now = date('Y-m-d');
        // cek input tanggal
        if ($date < $date_now && $this->get_var('dd') !=''){

            $this->page_msg = ("<script language=javascript>alert(\"Tidak boleh memilih sebelum hari ini.\");</script>");
             return $this->sub_patient_admit_jalan($base);
    }
        // cek input tanggal skr
        if ($date != $date_now){

            $this->page_msg = ("<script language=javascript>alert(\"Tidak boleh registrasi selain hari ini sebelum hari ini.\");</script>");
             return $this->sub_patient_admit_jalan($base);
    }

        if($rujukan == '1')//dr dari dalam
        {
            $ref_dr = "Dokter BMC";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = $this->get_var('rujuk_id');
        }elseif($rujukan == '2'){  //dr dari luar
            $ref_dr = "Dari Luar";
            $ref_name = $this->get_var('nama_luar');
            $ref_addr = $this->get_var('alm_luar');
            $rdid = $this->get_var('id_luar');
            $ref_int_dr = "";
        }elseif($rujukan == '3'){   //keinginan sendiri
            $ref_dr = "Keinginan Sendiri";
            $ref_name = "";
            $ref_addr = "";
            $rdid = "";
            $ref_int_dr = "";
        }


    $dsid = @intval($this->get_var('ddsid'));
        $doctor_id = @intval($this->get_var('ddoctor_id'));
        $did = @intval($this->get_var('ddid'));
    if ($dsid != '' || $doctor_id !='' || $did !='')
    {
      $sql = "SELECT start_hour,end_hour FROM doctor_schedule WHERE dsid='$dsid'";
      $rs=$base->dbquery($sql);
            $start_hour = $rs->fields['start_hour'];
            $end_hour = $rs->fields['end_hour'];
    }
    else 
    {    //cek isi data

             $this->page_msg = ("<script language=javascript>alert(\"Harap memilih Jadwal !\");</script>");
             return $this->sub_patient_admit_jalan($base);
    }

        $hour_now=date('H');
        // cek input jam jadwal
        if($hour_now >= $end_hour && $date_now >= $date )
        {
            $this->page_msg = ("<script language=javascript>alert(\"Jam tidak boleh sebelum jam sekarang ! \");</script>");
            return $this->sub_patient_admit_jalan($base);
        }

        //die($this->get_var('ddsid').'-'.$this->get_var('ddoctor_id').'-'.$this->get_var('ddid').'-'.$date.'-'.$date_now);

    loadclass('modules.doctorservice');
    $ds = new DoctorService($base);
    $nomer_urut = intval($ds->get_jumlah_antrian($base,$dsid));
    $nomer_urut++;

    //die("TEST: dsid=$dsid " . $base->db->dbtimestamp($tstamp) ."$start_hour,0,0,{$this->P['m']},{$this->P['d']},{$this->P['y']}");


    $record = array();
        $mydoctor_id = @intval($this->get_var('doc_cad'));
        if ($mydoctor_id == '0' || $mydoctor_id == '') $mydoctor_id = $this->get_var('ddoctor_id');
      $record['doctor_id'] = $mydoctor_id;

        if ($this->P['regpid'] == '') //add
        {
          $record['pid'] = $this->P['pid'];
          $record['is_inpatient'] = 'f';
          $record['is_icu'] = 'f';
          $record['is_discharged'] = 'f';
          $record['is_in_dept']  = 'f';
          $record['reg_date']    = "'". $base->db->dbtimestamp($tstamp) . "'";
          $record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
          $record['create_id']   = $_SESSION['userdata']->pid;
          $record['status']   = $nomer_urut;
          $ssql = "SELECT dept_code FROM department where did='".$this->get_var('ddid',-1)."'";
          $dept_code = $base->dbGetOne($ssql);
          if ($dept_code == 'ugd')
          {
            $record['is_perjanjian']   = 'f';
          }
          elseif ($date_now == $date)
          {
            $record['is_perjanjian']   = 'f';
          }
        }

        if ($dsid != '')
        {
          $record['dsid'] = $dsid;
        }
        $record['referrer_name'] = $ref_name;
        $record['referrer_address'] = $ref_addr;
        if($ref_int_dr != '')$record['referrer_internal_dr'] = $ref_int_dr;
        $record['reg_procedure'] = $this->P['pros_msk'];
        $record['referrer_dr'] = $ref_dr;
        $record['rdid'] = $rdid;
        
        $record['current_dept_nr'] = $this->P['ddid'];
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
        $record['referrer_diagnosis'] = $this->P['diag'];
        $record['referrer_recom_therapy'] = $this->P['terapi'];
        $record['referrer_notes'] = $this->P['catatan'];
        $record['financial_class_nr'] = $this->P['pay'];
        $record['insurance_class_nr'] = $this->P['asuransi'];
        $record['ifirm_id'] = (!empty($this->P['ifirm_id']))?(int) $this->P['ifirm_id'] : 'null';
        $record['urutan'] = $this->P['urutan'];
        
        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
		$record['is_malam']	= $this->get_var('is_malam');

    // Sets adodb to converting all PHP nulls to SQL nulls.
    # !!SQL error.
    //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);


        //db update
        if ($this->P['regpid'] != '') //edit
        {
          $sql = "SELECT * FROM regpatient WHERE regpid='{$this->P['regpid']}'";
          $rs = $base->dbquery($sql);
          $sql = $base->db->getUpdateSQL($rs,$record);
        }
        else //add
        {
		  $newregpid = $base->dbGetOne("select nextval('regpatient_regpid_seq')");
		  $record['regpid'] = $newregpid;		  
          $sql = "SELECT * FROM regpatient WHERE regpid=-1";
          $rs = $base->dbquery($sql);
          $sql = $base->db->getInsertSQL($rs,$record);
			if($dept_code == 'rehab')
			{
				$record2['regpid']	  = $newregpid;
				$record2['did']		  = $this->P['ddid'];
				$record2['diagnosa']  = $this->P['catatan'];
				$record2['modify_id'] = $_SESSION['userdata']->pid;
				$record2['create_id'] = $_SESSION['userdata']->pid;
				//$record2['tgl_order'] = $reg_date;
				$record2['status']    = 'f';			
				$sql_rehab = "select * from jangmed_order where 1 = 2";
				$rs_rehab = $base->dbquery($sql_rehab);
				$sql_rehab = $base->db->getInsertSql($rs_rehab,$record2);
			}		  		  
        }

//      print_r($this->P);echo "<br>\r\n<br>";
//      print("TEST: $sql <br>");
//      die("ddoctor_id:".$this->get_var('ddoctor_id')." doc_cad:".$this->get_var('doc_cad'));

      //bila ada error jgn langsung die, tp kembali ke page awal
        $base->kcfg['soft_error'] = true;
        $rs = $base->dbquery($sql);
        $base->kcfg['soft_error'] = false;

        if ($rs == false)
        {
          /*$this->page_msg = ("<script language=javascript>alert(\"Kesalahan input data!\");</script>"); */
          $this->page_msg = ("<strong>Kesalahan input data! $sql ".$base->db->errormsg()."</strong>");
          $this->sub_patient_admit_jalan($base);
          return;
        }
		$ok_rehab = $base->dbQuery($sql_rehab);

        //go to detail page
        if ($this->P['regpid'] == '') //add
        {
          //lihat regpid baru
          $sql = "select currval('regpatient_regpid_seq')";
          $newpid = $base->dbGetOne($sql);
          $this->Q['regpid'] = $newpid;
        }
        else
        {
          $this->Q['regpid'] = $this->P['regpid'];
        }

        //OKE here ...
        LoadClass('modules.person.patient.printpopup');
        $tpr = new PrintPopUp($base,'do_nothing');
        $tpr->tmp_regpid = $this->Q['regpid'];
        $tpr->sub_print_tracer($base);
        $this->sub_patient_admit_detail($base);
    }/*}}}*/

    //============DETAIL ADMIT PASIEN===========

    /** detail admitted pasien */
    function sub_patient_admit_detail($base)/*{{{*/
    {
    //cari tipe pasien
    $regpid = $this->Q['regpid'];
    if ($regpid == '') $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);
        //check admit type
        $cek = $this->get_admit_type($base,$regpid);
        switch ($cek)
        {
            case '0':
                return $this->sub_patient_admit_detail_inap($base);
            case '1':
                return $this->sub_patient_admit_detail_jalan($base);
            case '2':
                return $this->sub_patient_admit_detail_ugd($base);
            case '3':
                return $this->sub_patient_admit_detail_odc($base);
            case '4':
                return $this->sub_patient_admit_detail_mcu($base);
            default:
                $this->tpl = $base->getMessagePage($base->getLang('Tipe kedatangan pasien tidak diketahui.(' . $cek . ')'));
                return;
        }
    }/*}}}*/

    /** detail admitted pasien rawat inap */
  function sub_patient_admit_detail_inap($base)/*{{{*/
  {
        $d = new dateparse;
        $pid = $this->get_var('pid',-1);
        $regpid = $this->get_var('regpid',-1);

    $tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('other','edit','odc'));

        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" kembali \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'other'
        $tpl->assign('other','');
        $tpl->assign('odc','');

    $regpid = @intval($regpid);

    $sql = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
        a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
        d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,
        (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
        (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
        (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai

            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
        b.regpid='{$regpid}' AND
        a.pid=b.pid AND
        b.current_bed_nr=e.hbid AND
        e.hrid=c.hrid AND
        c.hcid=d.hcid
        ";
        //  b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);
        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            $pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
    $pid = @intval($rs->fields['pid']);
        if ($pid == '') $pid = 0;
        //check pasien meninggal
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid='$pid' AND reg_status='dead'");
        if (!$dead)
        {
            //check apakah pasien sudah dimasukkan ke kamar sesuai bednya ??
            //$check = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid=$regpid AND is_in_dept='t'");
            $SqlCheck ="SELECT is_in_dept,is_discharged FROM regpatient WHERE regpid=$regpid";
            $rsCheck = $base->dbquery($SqlCheck);
            //if ($check)
            if($rsCheck->fields['is_in_dept']=='f' && $rsCheck->fields['is_discharged']=='f')
            {
                //die($pid.'pid');
                $tpl_bed_menu = $this->get_bed_block($base,$pid,$regpid);
                $tpl->assign('OPS_MENU', $tpl_bed_menu, 'template');
            }
            else
            {
                $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
                $tpl->assign('OPS_MENU',$ops_menu,'template');
            }
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
		
		$tpl->assign('ADMIT','');
        $this->_fill_static_patient_admit($base,$tpl);

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.referrer_internal_dr AND z.pid=y.pid) AS doctor,a.referrer_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = $rs_doc->fields['doctor'];
            if ($rs->fields['referrer_dr']=='Dokter BMC')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
        $rdid = $rs_doc->fields['rdid'];
        if ( $rdid == '')  $rdid = 1;
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rdid}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        //$sqlg = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
        //$rsg = $base->dbquery($sqlg);
        //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rsg->fields['current_dept_nr']}'";
        //$rsj = $base->dbquery($sqlj);
	if(strtolower($rs->fields['referrer_dr'])=="dokter bmc")
		$dirujuk_oleh = "Dokter Dalam";
	else
		$dirujuk_oleh = $rs->fields['referrer_dr'];
		
    $tpl->assign(array(
          'TRACER' => "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Cetak Tracer\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">",
          'JAMIN' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"Cetak Jaminan\" onClick=\"NewWindow('?mod=jaminan&regpid={REGPID}&pid={PID}&{SID}','Jaminan','500','350','no');return false;\">",
        'RUJUK' =>  $rujuk,
        'CHARGE'=>'',
		'SUBSPESIALIS'	=> '',
        'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
        'JUDUL'   => $base->getLang('DATA PASIEN RAWAT INAP') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
        'VNO._REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
        'STATUS'    =>   $base->getLang('Status'),
        'VSTATUS'   =>   $pstatus,
        'VTGL_REGISTRASI'  => $d->dbtstamp2string($rs->fields['reg_date']),
        'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA_PASIEN_'    => ucwords($rs->fields['name_real']),
        'VNAMA_MARGA'      => $rs->fields['name_marga'],
        'VDOCTOR'          => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'VNAMA_KELUARGA_'  => $rs->fields['name_family'],
        'VTGL_LAHIR_'      => $d->dbtstamp2string($rs->fields['date_birth']),
        'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex']),
        'VALAMAT_RUMAH_'   => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
        'VKELAS'           => $rs->fields['class_name'],
        'VKAMAR_/_RUANG'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VNO._TEMPAT_TIDUR'=> $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
        'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
        'VDIRUJUK_OLEH'    => $dirujuk_oleh,
        'VTERAPI__'        => $rs->fields['referrer_recom_therapy'],
        'VCATATAN_RUJUKAN' => $rs->fields['referrer_notes'],
        'VTIPE_PEMBAYARAN' => $base->getLang($tipebayar),
        'VPERUSAHAAN_/_ASURANSI' => ($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
		'VDISP'			=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',
		  'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		  'VBAGIAN'	=> $rs->fields['bagian'],
		  'VGROUP'	=> $rs->fields['subgroup'],
		  'VNOPEG'	=> $rs->fields['nopeg'],
		  'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		  'VHUBPEG'	=> $rs->fields['hub_pegawai'],
      'VKLS_MIN'=>($rs->fields['req_hcid']!='')?$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid='{$rs->fields['req_hcid']}'"):'',
      'PID'=>$pid,
                //'DIMGID'=>$rsj->fields['dimgid'],
                //'SID'=> MYSID,
        'VPETUGAS_REGISTRASI'    => $rs->fields['petugas'],
                'DOCTOR_ID'          => $rs->fields['doctor_id'],
         ));

    $this->tpl = $tpl;
  }/*}}}*/

    function sub_patient_admit_detail_jalan($base)/*{{{*/
    {
    $base->kcfg['debug_level'] = 2;
        $d = new dateparse;
        $pid = @intval($this->get_var('pid'));
        $regpid = @intval($this->Q['regpid']);
    	$tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('inap','edit','odc'));

        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" kembali \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'inap'
        $tpl->assign('inap','');
        $tpl->assign('odc','');

    if ($regpid == '') $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);

    $sql = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
                            a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,c.dept_code,
                date_part('month',b.reg_date) as month,
                date_part('year',b.reg_date) as year,
                            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
                            (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
                            c.name_formal,c.is_sub_dept,
                (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai
            FROM person a,regpatient b, department c
            WHERE
                            b.regpid='{$regpid}' AND
                            a.pid=b.pid AND
                            b.current_dept_nr = c.did
                            ";
                            //b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);

        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            $pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
        }

        $dept = $rs->fields['current_dept_nr'] ;
        if($dept != '18' && $dept != '15' && $dept != '16' && $dept != '23' && $dept != '24' && $dept != '27' && $dept != '45' )
        {
            $wlist = "<a href=\"?mod=poly_wait_list&did=".$rs->fields['current_dept_nr']."&d=".$rs->fields['day']."&m=".$rs->fields['month']."&y=".$rs->fields['year']."&".MYSID."\"><img src=\"images/patient_report.gif\" border=\"0\" align=\"absmiddle\">&nbsp;Lihat Waiting List</a>";
        }else{
            $wlist = "";
        }

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.referrer_internal_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = ($rs_doc->fields['referrer_internal_dr']!='')?$this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr'])):$rs_doc->fields['doctor']  ;
            if ($rs->fields['referrer_dr']=='Dokter BMC')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rs_doc->fields['rdid']}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        if($rs->fields['dept_code']=='ugd' || $rs->fields['dept_code']=='rehab'){
            $ugd_tracer = "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Cetak Tracer\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">";
        }
        else
        {
        $ugd_tracer =" ";
        }
       
        if($rs->fields['is_sub_dept']=='t')
        {
          $charge="<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Charge Slip\" 
            onClick=\"NewWindow('print.php?mod=charge_leaf&regpid={$regpid}&pid={$rs->fields['pid']}&".MYSID."',
          'Charge_Leaf','600','500','yes');return false;\">"; 
		  $subsp = "<input type=\"button\" class=\"buttons\" name=\"subsp\" value=\"Konsul Sub-Spesialis\" onclick=\"NewWindow('?mod=patient_konsul_subspecialist&pid=".$pid."&regpid=".$regpid."&".MYSID."','subspecialist','500','200','auto');\">";
        }
        else
        {
          $charge="";
		  $subsp = "";
        }
	if(strtolower($rs->fields['referrer_dr'])=="dokter bmc")
		$dirujuk_oleh = "Dokter dalam";
	else
		$dirujuk_oleh = $rs->fields['referrer_dr'];
		
    $tpl->assign(array(
          'TRACER' => $ugd_tracer,
          'RUJUK'   =>  $rujuk,
          'JAMIN' => '',
          'CHARGE'=>$charge,
		  'SUBSPESIALIS'	=> $subsp,
          'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
          'JUDUL'   => $base->getLang('DATA PASIEN RAWAT JALAN') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
          'VNO._REGISTRASI'  => $this->get_admit_id($rs->fields['regpid']),
          'STATUS'    =>   $base->getLang('Status'),
          'VSTATUS'    =>   $pstatus,
          'VTGL_REGISTRASI'  => $d->dbtstamp2string($rs->fields['reg_date']),
          'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
          'VNAMA_PASIEN_'   => ucwords($rs->fields['name_real']),
          'VNAMA_MARGA'   => $rs->fields['name_marga'],
          'VNAMA_KELUARGA_'   => $rs->fields['name_family'],
          'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['date_birth']),
          'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex']),
          'VALAMAT_RUMAH_'  => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
          'VDOCTOR'  =>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
          'VDEPT'  => $rs->fields['name_formal'],
          'D'             =>$rs->fields['day'],
          'M'             =>$rs->fields['month'],
          'Y'       =>$rs->fields['year'],
          'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
          'VDIRUJUK_OLEH'   => $dirujuk_oleh,
          'VTERAPI__'   => $rs->fields['referrer_recom_therapy'],
          'VCATATAN_RUJUKAN'   => $rs->fields['referrer_notes'],
          'VTIPE_PEMBAYARAN'   => $base->getLang($tipebayar),
          'VPERUSAHAAN_/_ASURANSI'   => ($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
		  'VDISP'			=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',  
		  'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		  'VBAGIAN'	=> $rs->fields['bagian'],
		  'VGROUP'	=> $rs->fields['subgroup'],
		  'VNOPEG'	=> $rs->fields['nopeg'],
		  'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		  'VHUBPEG'	=> $rs->fields['hub_pegawai'],
		  
          'VPETUGAS_REGISTRASI'   => $rs->fields['petugas'],
          'DID'   => $rs->fields['current_dept_nr'],
          'SID'   => MYSID,
          'WLIST'   => $wlist,
          ));
        
        //menu
        $med_menu = $this->_get_med_menu($base,$regpid,$locid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
        if (!$dead)
        {
            $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
            $tpl->assign('OPS_MENU',$ops_menu,'template');
			
			$tpl_admit_menu = $this->_get_admit_menu($base,$pid);
			$tpl->assign('ADMIT', $tpl_admit_menu, 'template');
			
//			$tpl_admitted = $this->get_admitted_menu_block($base,$pid,$regpid);
//	       	$tpl->assign('ADMIT', $tpl_admitted, 'template');
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
        /*$ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');*/

        /**
         * Tambah icon pemberitahuan jika konsultasi telah selesai.
         *
         * Firman Wandayandi <firman@php.net>, 2005/02/11 14:44:53
         */
        $sql = "SELECT is_finished FROM order_konsul WHERE regpid=$regpid " .
               'ORDER BY konsul_date DESC';
        $res = $base->dbQuery($sql);
        $row = $res->getRows(1);
        if ($row[0]['is_finished'] == 't') {
            $tpl->assign('KONSUL_NOTIFY', '<img src="images/icon/present.gif" width="12" height="12" />');
        } else {
            $tpl->assign('KONSUL_NOTIFY', '');
        }

        $this->_fill_static_patient_admit($base,$tpl);
        
        if($pid=='0') //pasien bebas
        {
          $tpl->assign(array(
                'MED_MENU'=>'',
                'VNAMA_PASIEN_'   => ucwords($rs->fields['nama_bebas']),
                'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['lahir_bebas']),
                'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex_bebas']),
                'VALAMAT_RUMAH_'  => ucwords($rs->fields['alamat_bebas']),
                ));
        }
        $this->tpl = $tpl;
    }/*}}}*/

    // {{{ sub_patient_admit_detail_mcu()

    function sub_patient_admit_detail_mcu(&$base)
    {
        $base->kcfg['debug_level'] = 2;
        $d = new dateparse;
        $pid = @intval($this->get_var('pid'));
        $regpid = @intval($this->Q['regpid']);
        $tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('inap','edit','odc'));

        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" kembali \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'inap'
        $tpl->assign('inap','');
        $tpl->assign('odc','');

    if ($regpid == '') $regpid = $this->P['regpid'];
    $regpid = @intval($regpid);

    $sql = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
                            a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,c.dept_code,
                date_part('month',b.reg_date) as month,
                date_part('year',b.reg_date) as year,
                            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
                            (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
                            c.name_formal,c.is_sub_dept,
                (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai
            FROM person a,regpatient b, department c
            WHERE
                            b.regpid='{$regpid}' AND
                            a.pid=b.pid AND
                            b.current_dept_nr = c.did
                            ";
                            //b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);

        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            $pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
        }

        $dept = $rs->fields['current_dept_nr'] ;
        if($dept != '18' && $dept != '15' && $dept != '16' && $dept != '23' && $dept != '24' && $dept != '27')
        {
            $wlist = "<a href=\"?mod=poly_wait_list&did=".$rs->fields['current_dept_nr']."&d=".$rs->fields['day']."&m=".$rs->fields['month']."&y=".$rs->fields['year']."&".MYSID."\"><img src=\"images/patient_report.gif\" border=\"0\" align=\"absmiddle\">&nbsp;Lihat Waiting List</a>";
        }else{
            $wlist = "";
        }

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor,a.referrer_dr,a.referrer_internal_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = ($rs_doc->fields['referrer_internal_dr']!='')?$this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr'])):$rs_doc->fields['doctor']  ;
            if ($rs->fields['referrer_dr']=='Dokter BMC')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rs_doc->fields['rdid']}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        if($rs->fields['dept_code']=='ugd' || $rs->fields['dept_code']=='rehab'){
            $ugd_tracer = "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Cetak Tracer\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">";
        }
        else
        {
        $ugd_tracer =" ";
        }
       
        if($rs->fields['is_sub_dept']=='t')
        {
          $charge="<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Charge Slip\" 
            onClick=\"NewWindow('print.php?mod=charge_leaf&regpid={$regpid}&pid={$rs->fields['pid']}&".MYSID."',
          'Charge_Leaf','600','500','yes');return false;\">"; 
		  $subsp = "<input type=\"button\" class=\"buttons\" name=\"subsp\" value=\"Konsul Sub-Spesialis\" onclick=\"NewWindow('?mod=patient_konsul_subspecialist&pid=".$pid."&regpid=".$regpid."&".MYSID."','subspecialist','500','200','auto');\">";
        }
        else
        {
          $charge="";
		  $subsp = "";
        }
	if(strtolower($rs->fields['referrer_dr'])=="dokter bmc")
		$dirujuk_oleh = "Dokter Dalam";
	else
		$dirujuk_oleh = $rs->fields['referrer_dr'];		
		
    $tpl->assign(array(
          'TRACER' => $ugd_tracer,
          'RUJUK'   =>  $rujuk,
          'JAMIN' => '',
          'CHARGE'=>$charge,
		  'SUBSPESIALIS'	=> $subsp,
          'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
          'JUDUL'   => $base->getLang('DATA PASIEN MEDICAL CHECKUP') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
          'VNO._REGISTRASI'  => $this->get_admit_id($rs->fields['regpid']),
          'STATUS'    =>   $base->getLang('Status'),
          'VSTATUS'    =>   $pstatus,
          'VTGL_REGISTRASI'  => $d->dbtstamp2string($rs->fields['reg_date']),
          'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
          'VNAMA_PASIEN_'   => ucwords($rs->fields['name_real']),
          'VNAMA_MARGA'   => $rs->fields['name_marga'],
          'VNAMA_KELUARGA_'   => $rs->fields['name_family'],
          'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['date_birth']),
          'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex']),
          'VALAMAT_RUMAH_'  => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
          'VDOCTOR'  =>$this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
          'VDEPT'  => $rs->fields['name_formal'],
          'D'             =>$rs->fields['day'],
          'M'             =>$rs->fields['month'],
          'Y'       =>$rs->fields['year'],
          'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
          'VDIRUJUK_OLEH'   => $dirujuk_oleh,
          'VTERAPI__'   => $rs->fields['referrer_recom_therapy'],
          'VCATATAN_RUJUKAN'   => $rs->fields['referrer_notes'],
          'VTIPE_PEMBAYARAN'   => $base->getLang($tipebayar),
          'VPERUSAHAAN_/_ASURANSI'   => ($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
			'VDISP'			=> ($rs->fields['ifirm_name'] == NULL) ? 'none':'',  
		  'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		  'VBAGIAN'	=> $rs->fields['bagian'],
		  'VGROUP'	=> $rs->fields['subgroup'],
		  'VNOPEG'	=> $rs->fields['nopeg'],
		  'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		  'VHUBPEG'	=> $rs->fields['hub_pegawai'],
		  
          'VPETUGAS_REGISTRASI'   => $rs->fields['petugas'],
          'DID'   => $rs->fields['current_dept_nr'],
          'SID'   => MYSID,
          'WLIST'   => $wlist,
          ));
        
        //menu
        $med_menu = $this->_get_med_menu($base,$regpid,$locid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
        if (!$dead)
        {
            $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
            $tpl->assign('OPS_MENU',$ops_menu,'template');
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }
        /*$ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');*/

        $this->_fill_static_patient_admit($base,$tpl);
        
        if($pid=='0') //pasien bebas
        {
          $tpl->assign(array(
                'MED_MENU'=>'',
                'VNAMA_PASIEN_'   => ucwords($rs->fields['nama_bebas']),
                'VTGL_LAHIR_'  => $d->dbtstamp2string($rs->fields['lahir_bebas']),
                'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex_bebas']),
                'VALAMAT_RUMAH_'  => ucwords($rs->fields['alamat_bebas']),
                ));
        }
        $this->tpl = $tpl;
    }

    // }}}

    function sub_patient_admit_detail_ugd($base)
    {
        $this->tpl = $base->getMessagePage('notyet');
    }

  function sub_patient_admit_detail_odc($base)/*{{{*/
  {
        $d = new dateparse;
        $pid = $this->get_var('pid',-1);
        $regpid = $this->get_var('regpid',-1);

    $tpl = $base->_get_tpl('patient_admit_detail.html');
        //TODO kalo udah di discharged, masih bisa di edit ?
        $tpl->defineDynamicBlock(array('other','edit','odc'));

        $back_button = "<input name=\"edit\" type=\"button\" class=\"buttons\" value=\" kembali \" onclick=\"document.location='?mod=nurse_icd_search_result&".MYSID."'\">&nbsp;&nbsp;&nbsp;" ;
        ($this->get_var('ref') != '')? $tpl->assign('BACK',$back_button):$tpl->assign('BACK','') ;

        //ilangin block 'other'
        $tpl->assign('other','');

    $regpid = @intval($regpid);

    $sql = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
        a.kabupaten,a.date_birth,b.*,b.doctor_id,
        (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
        (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
        (SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
				(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
				b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai

            FROM person a,regpatient b
            WHERE
        b.regpid='{$regpid}' AND
        a.pid=b.pid
        ";
        //  b.parent_regpid IS NULL AND

    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'.$sql));
      return;
    }

        //tipe pembayaran
        $tipebayar = $this->get_patient_payment_type($rs->fields['financial_class_nr']);
        //status keluar / masuk
        if ($rs->fields['is_discharged'] == 't') //sudah keluar
        {
            $pstatus = '<font color="red">'.$base->getLang('sudah pulang').'</font>';
        }
        else
        {
            $pstatus = '<font color="red">'.$base->getLang('masih dirawat').'</font>';
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
    $pid = @intval($rs->fields['pid']);
        if ($pid == '') $pid = 0;
        //check pasien meninggal
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid='$pid' AND reg_status='dead'");
        if (!$dead)
        {
            //check apakah pasien sudah dimasukkan ke kamar sesuai bednya ??
            //$check = $base->dbGetOne("SELECT is_in_dept FROM regpatient WHERE regpid=$regpid AND is_in_dept='t'");
            $SqlCheck ="SELECT is_in_dept,is_discharged FROM regpatient WHERE regpid=$regpid";
            $rsCheck = $base->dbquery($SqlCheck);
/*
            if($rsCheck->fields['is_in_dept']=='f' && $rsCheck->fields['is_discharged']=='f')
            {
                //die($pid.'pid');
                $tpl_bed_menu = $this->get_bed_block($base,$pid,$regpid);
                $tpl->assign('OPS_MENU', $tpl_bed_menu, 'template');
            }

            else
*/
            {
                $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
                $tpl->assign('OPS_MENU',$ops_menu,'template');
            }
        }
        else
        {
            $tpl_dead_menu = $this->get_dead_block($base,$pid,$regpid);
            $tpl->assign('OPS_MENU', $tpl_dead_menu, 'template');
        }

        $this->_fill_static_patient_admit($base,$tpl);

        //sql patient yg sedang dirawat ?
        $sql = "SELECT a.regpid,a.doctor_id,a.referrer_diagnosis,(SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.referrer_internal_dr AND z.pid=y.pid) AS doctor,a.referrer_dr,a.reg_date,a.referrer_name,a.referrer_address,a.rdid FROM regpatient a WHERE a.regpid=$regpid";

        $rs_doc = $base->dbquery($sql);
        if (!$rs_doc->EOF)
        {
            $diagnosa = $rs_doc->fields['referrer_diagnosis'];
            $dokter = $rs_doc->fields['doctor'];
            if ($rs->fields['referrer_dr']=='Dokter BMC')
            {
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Dokter').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$dokter.'</td>
          </tr>';
            }
            elseif ($rs->fields['referrer_dr']=='Dari Luar')
            {
        $rdid = $rs_doc->fields['rdid'];
        if ( $rdid == '')  $rdid = 1;
                $rs->fields['referrer_dr'] = $base->dbGetOne("SELECT deptname FROM referrer_dept WHERE rdid='{$rdid}'");
                $rujuk = '<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Nama Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_name'].'</td>
          </tr>';
                $rujuk = $rujuk.'<tr valign="top">
            <td height="20" align="left" bgcolor="EAF6EC">'.$base->getLang('Alamat Perujuk').'</td>
            <td height="20" colspan="3" align="left" bgcolor="#F5F5F5">'.$rs_doc->fields['referrer_address'].'</td>
          </tr>';
            }
                else
            {
                $rujuk = '';
            }
        }

        //$sqlg = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
        //$rsg = $base->dbquery($sqlg);
        //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rsg->fields['current_dept_nr']}'";
        //$rsj = $base->dbquery($sqlj);
	if(strtolower($rs->fields['referrer_dr'])=="dokter bmc")
		$dirujuk_oleh = "Dokter Dalam";
	else
		$dirujuk_oleh = $rs->fields['referrer_dr'];
		
    $tpl->assign(array(
    'TRACER' => "<input name=\"tracer\" type=\"button\" class=\"buttons\" value=\"Cetak Tracer\" onClick=\"NewWindow('print.php?mod=print_tracer&regpid={REGPID}&{SID}','Tracer','490','150','no');return false;\">",
    'JAMIN' => "<input name=\"jaminan\" type=\"button\" class=\"buttons\" value=\"Cetak Jaminan\" onClick=\"NewWindow('?mod=jaminan&regpid={REGPID}&pid={PID}&{SID}','Jaminan','500','350','no');return false;\">",
    'RUJUK' =>  $rujuk,
        'CHARGE'=>'',
		'SUBSPESIALIS'	=> '',
        'REGPID'  => "{$rs->fields['regpid']}&".MYSID,
        'JUDUL'   => $base->getLang('DATA PASIEN ODC') . ' ' . $this->get_medical_record_id($rs->fields['pid']),
        'VNO._REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
        'STATUS'    =>   $base->getLang('Status'),
        'VSTATUS'   =>   $pstatus,
        'VTGL_REGISTRASI'  => $d->dbtstamp2string($rs->fields['reg_date']),
        'VNO._REKAM_MEDIS' => $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA_PASIEN_'    => ucwords($rs->fields['name_real']),
        'VNAMA_MARGA'      => $rs->fields['name_marga'],
        'VDOCTOR'          => $this->_get_doctor_name($base,@intval($rs->fields['doctor_id'])),
        'VNAMA_KELUARGA_'  => $rs->fields['name_family'],
        'VTGL_LAHIR_'      => $d->dbtstamp2string($rs->fields['date_birth']),
        'VJENIS_KELAMIN_'  => $this->get_sex($rs->fields['sex']),
        'VALAMAT_RUMAH_'   => ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
        'VKELAS'           => $rs->fields['class_name'],
        'VKAMAR_/_RUANG'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VNO._TEMPAT_TIDUR'=> $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
        'VDIAGNOSA_AWAL'   => $rs->fields['referrer_diagnosis'],
        'VDIRUJUK_OLEH'    => $dirujuk_oleh,
        'VTERAPI__'        => $rs->fields['referrer_recom_therapy'],
        'VCATATAN_RUJUKAN' => $rs->fields['referrer_notes'],
        'VTIPE_PEMBAYARAN' => $base->getLang($tipebayar),
        'VPERUSAHAAN_/_ASURANSI' => ($rs->fields['ifirm_name'] !== null) ? $rs->fields['ifirm_name'] : '-',
		  'VPENJAMIN'	=> $rs->fields['firm_mem_name'],
		  'VBAGIAN'	=> $rs->fields['bagian'],
		  'VGROUP'	=> $rs->fields['subgroup'],
		  'VNOPEG'	=> $rs->fields['nopeg'],
		  'VNAMAPEG'	=> $rs->fields['nama_pegawai'],
		  'VHUBPEG'	=> $rs->fields['hub_pegawai'],		
		
                'PID'=>$pid,
                //'DIMGID'=>$rsj->fields['dimgid'],
                //'SID'=> MYSID,
        'VPETUGAS_REGISTRASI'    => $rs->fields['petugas'],
                'DOCTOR_ID'          => $rs->fields['doctor_id'],
         ));
        $tpl->defineDynamicBlock('inap');
        $tpl->assign('inap','');


    $this->tpl = $tpl;
  }/*}}}*/


    //============DETAIL ADMIT PASIEN===========

    function sub_patient_discharge($base)/*{{{*/
    {
		$regpid = @intval($this->get_var('regpid'));
		/* dadan
		#	jika bill_status masih 0 ato 1 maka tampil message bahwa pasien belum bisa dikeluarkan
		#	@14-feb-05
		*/
		$bill_stat 	= $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp   	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		if($bill_stat !=2 && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
				'ALERTMSG'	=> $base->getLang('Pasien belum bisa dikeluarkan karena tagihan pasien belum dikonfirmasikan'),
				'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
		
        $act_ref = $this->get_var('act_ref');
    $romid =  $this->get_var('romid');
    //$romid="10";
        $tpl = $base->_get_tpl('patient_discharge_auth.html');
        $href = ($this->get_var('mod') =='patient_discharge')? "patient_discharge" : "radiologi_discharge" ;

        if ($this->P['dologin'] != '') //proses
        {
            $rnd = rand(1,10000);
            //cek tanggal
                $cek_tgl="select reg_date from regpatient where regpid='$regpid'";
                $rs_tgl = substr($base->dbgetOne($cek_tgl),0,10);
                $date_now= date('Y-m-d');

                if($date_now< $rs_tgl )
                {
                    die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('pasient discharge sebelum tanggal periksa ! ');</script>");
                }

            //check kalo rawat inap hanya bisa oleh TPP
            $sqlc = "SELECT is_inpatient FROM regpatient WHERE regpid='$regpid'";
            $cek_rawin = $base->dbGetOne($sqlc);
            if (($cek_rawin == 't')  && ($_SESSION['userdata']->is_admin == 'f') && ($act_ref != "radiologi_inap"))//rawat inap
            {
//              print_r($_SESSION['userdata']->group);exit;
                $found_group = false;
                foreach ($_SESSION['userdata']->group as $gk=>$gv)
                {
                    if ($this->group_tpp[$gk] == 'yes')
                    {
                        $found_group = true;
                        break;
                    }
                }
                if (!$found_group)
                {
                    die("<script language='javascript'>window.location.replace('?mod=patient_discharge&regpid=".$regpid."&".MYSID."');alert('Discharge pasien rawat inap hanya bisa dilakukan di TPP !');</script>");
                }
            }

            //check pass
            $upass = md5($this->P['pass']);
            $sql = "SELECT login_id FROM web_users
                            WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
            $cek = $base->dbGetOne($sql);

            if ($cek != '') //okay
            {
        if($act_ref == "radiologi_inap")
        {
            $sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
            $base->dbquery($sql_rad_discharge);
            die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
        }


                $sql = "SELECT * FROM regpatient WHERE regpid=$regpid";
                $rs_bed = $base->dbquery($sql);

                //====LAB
                $did_lab = $base->dbGetOne("SELECT did FROM department WHERE dept_code='lab'");
                if (($act_ref == 'lab') && ($rs_bed->fields['current_dept_nr'] != $did_lab))
                {
                    //die("TEST: $act_ref : {$rs->fields['current_dept_nr']} : $did_lab");
                        //do not discharge from bed!!
                        $locid = $this->get_var('special_id');
                        if ($locid == '')
                        {
                            htmldie($base->getLang('Tidak ada id.'));
                        }
                        $sql = "UPDATE lab_order_chem SET is_finished='t' WHERE locid='$locid'";
                        $base->dbgetOne($sql);
            die("<script language='javascript'>window.opener.location.replace('?mod=laboratorium_list_order&rnd=".$rnd."&".MYSID."'); window.close();</script>");
                }


                //insert patient_bed_usage
                if ($rs_bed->fields['is_inpatient']=='t') // pasien rawat inap
                {

                    $hbid = $rs_bed->fields['current_bed_nr'];
                    $sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
                    $rs_bed = $base->dbquery($sql);
                    $price = $rs_bed->fields['stdprice'];
                    $start_date = $rs_bed->fields['start_booked'];
                    if ($start_date == '')
                    {
                        $sql = "SELECT reg_date FROM regpatient WHERE regpid=$regpid";
                        $start_date = $base->dbgetOne($sql);
                        $sql = "UPDATE hotel_bed SET start_booked='$start_date' WHERE hbid = $hbid";
                        $base->dbquery($sql);
                    }

                    $exit_date = date("Y-m-d H:i:s");
                    $create_id=$_SESSION['userdata']->pid;
                    $sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id)";
                    $rs = $base->dbquery($sql);
                }

                //update db
                $sql1 = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='{$this->Q['regpid']}' OR parent_regpid='{$this->Q['regpid']}'";
                $sql2 = "UPDATE hotel_bed
                                 SET
                                        is_booked='f',
                                        last_booked=NOW(),
                                        start_booked=NULL,
                                        modify_id='{$_SESSION['userdata']->pid}',
                                        modify_time=NOW()
                                 WHERE hbid IN
                                    (SELECT b.current_bed_nr FROM regpatient b
                                     WHERE
                                        (b.regpid='{$this->Q['regpid']}' OR b.parent_regpid='{$this->Q['regpid']}')
                                        AND b.is_inpatient='t')";

                //die($sql1 . ":" . $sql2);

                $base->kcfg['soft_error'] = true;
                $base->db->BeginTrans();
                $rs = $base->dbquery($sql1);
                if ($rs) $rs = $base->dbquery($sql2);
                if ($rs) $base->db->CommitTrans();
                else
                {
                    $this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
                    $base->db->RollBackTrans();
                }

                $base->kcfg['soft_error'] = false;
                if ($rs)
                {
                  if($act_ref == "lab")
                  {
                    die("<script language='javascript'>window.opener.location_replace('?mod=laboratorium_list_order&rnd=".$rnd."&".MYSID."');   window.close();</script>");
                  }
                  elseif($act_ref == "patient")
                  {
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "radiologi")
                  {
                    $sql_rad_discharge="UPDATE radiologi_order_mst SET status='t' WHERE romid=$romid";
                    $base->dbquery($sql_rad_discharge);
                    die("<script language='javascript'>window.opener.location.replace('?mod=radiologi_list_order&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                  elseif($act_ref == "billing")
                  {
                    $rnd = rand(1,10000);
                    die("<script language='javascript'>window.opener.location.replace(window.opener.location.href+'&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                    /*die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
					*/
                  }
                  else
                  {
                    die("<script language='javascript'>window.opener.location.replace('?mod=patient_view_admit&pid={$this->Q['pid']}&regpid={$this->Q['regpid']}&rnd=".$rnd."&".MYSID."');  window.close();</script>");
                  }
                }
            }
            else
            {
                $this->errormsg = $base->getLang('Password salah.');
            }
        }

            $tpl->assign(array(
                        'PID' => $this->Q['pid'],
                        'V_ROMID' => $romid,
                        'ALERTMSG' => 'Pasien Akan Dikeluarkan Dari Rumah Sakit',
                        'REGPID' => $this->Q['regpid'] . '&'. MYSID,
                        'TITLE' => $base->getLang('Autorisasi'),
                        'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
                        'REASON' => $base->getLang('Alasan Keluar'),
                        'ENTER' => $base->getLang('Password Autorisasi'),
                        'CLOSE' => $base->getLang('Batal'),
                        'VACT_REF' =>$act_ref,
                        'VSPECIAL_ID' => $this->get_var('special_id'),
                        'HREF' =>$href,
                        'ERRMSG' => $this->errormsg
                    ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_patient_inside($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_list_rawat.html');
        $tpl->defineDynamicBlock(array('row'));
        $is_inp = $this->get_var('is_inp');
        $is_mcu = $this->get_var('is_mcu');
        $is_bebas = $this->get_var('is_bebas');

        if (!$this->Q['d'] || !$this->Q['m'] || !$this->Q['y'])
        {
            $this->Q['d'] = date('d',time());
            $this->Q['m'] = date('m',time());
            $this->Q['y'] = date('Y',time());
        }

        $dsearch = "{$this->Q['y']}-{$this->Q['m']}-{$this->Q['d']}";

        if ($this->Q['cmd'] == 'archive') //list pasien masuk per tgl
        {
            $addsql = " AND b.reg_date='{$dsearch}'";
        }
        else //current pasien rawat list
        {
            $addsql = " AND b.is_discharged='f'";
        }

        $now = date('Y-m-d');

        //query untuk waktu sekarang dan sebelumnya
    /*
        $sql = "SELECT
                            a.name_real,a.name_family,name_marga,a.pid,a.addr_str,a.sex,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept
                        FROM person a,regpatient b
                        WHERE
                            a.pid=b.pid $addsql and date(b.reg_date) <= (select CURRENT_DATE)
                        ORDER BY LOWER(a.name_real)
                        ";
    */
        $sql = "SELECT
                            a.name_real,a.name_family,name_marga,a.pid,a.addr_str,a.sex,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,
                            b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr
                        FROM person a,regpatient b
                        WHERE
                            a.pid=b.pid $addsql and b.is_perjanjian='f'";
			
		$sql .= ($is_inp!='') ? " AND is_inpatient='$is_inp'" : "";
		$sql .= ($is_mcu=='t')? " AND b.current_dept_nr = '27'":"";	
		$sql .= ($is_mcu=='f')? " AND b.current_dept_nr <>'27'":"";	
      	$sql .= ($is_bebas=='t') ? " AND a.pid='0'" : "";
      	$sql .= ($is_bebas=='f') ? " AND a.pid<>'0'" : "";
		$sql .= ($sortby=$this->get_var('sortby')=='name')?" ORDER BY LOWER(a.name_real)":'';
		$sql .= ($sortby=$this->get_var('sortby')=='date' || $sortby=='')?" ORDER BY b.reg_date desc":'';

        //AND b.parent_regpid IS NULL
      if($is_inp!='')
        $rawat = ($is_inp=='t') ? 'Rawat Inap' : 'Rawat Jalan';
      elseif($is_mcu=='t')
        $rawat = 'Medical Check Up';
      elseif($is_bebas=='t')
        $rawat = 'Bebas';
	
	$link  = ($is_inp!='')?'&is_inp='.$this->get_var('is_inp'):'';
	$link .= ($is_bebas!='')?'&is_bebas='.$this->get_var('is_bebas'):'';
	$link .= ($is_mcu!='')?'&is_mcu='.$this->get_var('is_mcu'):'';
	
      $tpl->Assign(array(
            'TITLE'	=> $base->getLang('List Pasien '.$rawat),
			'ACT_BYNAMA'=> '?mod='.$this->get_var('mod').$link.'&sortby=name&'.MYSID,
			'ACT_BYTGL'=> '?mod='.$this->get_var('mod').$link.'&sortby=date&'.MYSID,
            'TABCLR_RI'	=> ($is_inp=='t') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_RJ'	=> ($is_inp=='f') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_MC' => ($is_mcu=='t') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_BE' => ($is_bebas=='t') ? '#ADC2B3' : '#DADDD0',
            'SID'			=> MYSID,
            ));

      $rss= $base->db->Execute($sql);
      $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
        if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT', $l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

        $kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"6\"><font color=\"maroon\"><em>Tidak ada pasien yang dirawat<em></font></td></tr>";
        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KOSONG',$kosong);
        }else{
            $tpl->assign('KOSONG','');
        }
		
        while (!$rs->EOF)
        {
			if($rs->fields['is_inpatient']=='t')
			{
				$sql = "SELECT b.room_prefix||''||b.room_nr as ruang
						FROM hotel_bed a,hotel_room b,hotel_class c
						WHERE b.hrid=a.hrid AND c.hcid=b.hcid AND a.hbid=".$rs->fields['current_bed_nr'];
				 $vdept = $base->dbGetOne($sql);
			}
			else
			{ 	
				$vdept = $rs->fields['dept'];
			}
          $nama1=ucwords($rs->fields['name_real'])."&nbsp;".ucwords($rs->fields['name_marga']);
          $nama2=$rs->fields['nama_bebas'];
          $href1="?mod=patient_select&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&cmd=view_detail&".MYSID."";
          $href2="?mod=patient_view_admit&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&".MYSID."";
            $tpl->assignDynamic('row', array(
                'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
                'VSEXX'   => $this->get_sex($rs->fields['sex']),
                'VSEX'    => ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']),
                'VALAMAT' => ($rs->fields['pid']==0)?$rs->fields['alamat_bebas']:$rs->fields['addr_str'],
                'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
                'VDEPT'   => $vdept,
                'HREF'    => ($rs->fields['pid']==0)?$href2:$href1,
                //'HREF'    => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
                'VNAMA'   => ($rs->fields['pid']==0)?$nama2:$nama1,
                'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
                'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/

    /*======================Register Penomoran===========================*/
    function sub_register_penomoran($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('register_penomoran.html');
        $tpl->defineDynamicBlock('row');
        $dt = new dateparse;

        $company_sort =  $base->dbGetOne("select data from configs where confname='company_name_sort'");

        //assign static
        $tpl->assign(array(
                    'TITLE' =>  $base->getLang('Register Penomoran'),
                    'NOMOR' =>  $base->getLang('Nomor'),
                    'URUT'  =>  $base->getLang('Urut'),
                    'RM'    =>  $base->getLang('RM'),
                    'NM_REAL'   =>  $base->getLang('Nama Sendiri'),
                    'NM_FAMILY' =>  $base->getLang('Nama Keluarga'),
                    'IN_HOSPITAL'   =>  $base->getLang("$company_sort"),
                    'URL'   =>  '?mod=patient_penomoran',
                    'VMOD'  =>  'patient_penomoran',
                    'EX_HOSPITAL'  =>  $base->getLang("Non $company_sort"),
                    'NAMA'  =>  $base->getLang('Nama'),
                    'SEARCH'    =>  $base->getLang('Tampilkan'),
                    'TGL_LHR'   =>  $base->getLang('Tanggal Lahir'),
                    'DOKTER'    =>  $base->getLang('Dokter'),
                    'TGL_KUNJUNG1'  =>  $base->getLang('Tgl. Kunj Klinik yang Pertama')
                    ));

                    $d=$this->get_var('d');
                    if ($d) $m=$this->get_var('m');
                    if (!$d)    $d=date("d");
                    if ($m) $y=$this->get_var('y');
                    if (!$m)    $m=date("m");
                    if ($y) $tgl_reg=$y.'-'.str_pad($m,2,"0",STR_PAD_LEFT).'-'.str_pad($d,2,"0",STR_PAD_LEFT);
                    if (!$y)    $y=date("Y");
                    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
                    //untk tgl search
                    $tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_date($d) .
                                    "</select>&nbsp;/&nbsp;\r\n";
                    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_month($m) .
                                    "</select>&nbsp;/&nbsp;\r\n";
                    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
                                        dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
                                    "</select>\r\n";
                    $tpl->Assign('VTGLREG',$tgls);

        //sql
        $sql = "SELECT pid,name_real,is_born_here,name_marga,name_family,date_birth,sex
                        FROM person
            WHERE
              is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date(create_time) = date('$tgl_reg')
            ORDER BY pid ASC";
        //echo $sql;
        $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");

        if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT',$l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KET','Data Tidak Ada!');
            $tpl->assign('PRINT','');
        }
        else
        {
            $tpl->assign('KET','');
            $tpl->assign('PRINT','<a href="?mod=print_reg_penomoran&tgl_reg='.$tgl_reg.'&'.MYSID.'" onclick="popFullScreen(this.href);return false;"><input type="button" name="print" value="Print" class="buttons"></a>');
        }
        $no = 1;
        while (!$rs->EOF)
        {
            $pid = $rs->fields['pid'];
            //utk regpatient
            $sql = "SELECT regpid,reg_date,doctor_id FROM regpatient WHERE pid=$pid ORDER BY regpid";
            $rs_regpid = $base->dbquery($sql);
            if (!$rs_regpid->EOF)
            {
                $regpid = $rs_regpid->fields['regpid'];
                $tgl_kunj=$dt->dbtstamp2string($rs_regpid->fields['reg_date']);
                $pid_doc=$rs_regpid->fields['doctor_id'];
                if ($pid_doc)
                {
                    //sql dokter
                    $sql = "SELECT a.name_real,b.short_id,b.ir_code FROM person a,emp b WHERE (a.pid=$pid_doc AND b.pid=$pid_doc)";

                    $rs_doc = $base->dbquery($sql);
                    $dokter = $rs_doc->fields['short_id'].'. '.$rs_doc->fields['name_real'].' '.$rs_doc->fields['ir_code'];
                }
                else
                {
                    $dokter = '';
                }
            }
            $tpl->assignDynamic('row',array(
                        'VNO'   =>  $no,
                        'VRM'   =>  $this->get_medical_record_id($rs->fields['pid']),
                        'VNM_REAL'  =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
                        'VNM_FML'   =>  ucwords($rs->fields['name_family']),
                        'VIN_HOSPITAL'  =>  ($rs->fields['is_born_here']=='t')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
                        'VEX_HOSPITAL' =>  ($rs->fields['is_born_here']=='f')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
                        'VDOKTER'   =>  ucwords($dokter),
                        'VTGL_KUNJUNG1' =>  $tgl_kunj,
                        'VSEX'    => $this->get_sex_image($rs->fields['sex']),
                        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex']))
                        ));
            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
            $no++;
        }

        $this->tpl = $tpl;
    }/*}}}*/

    //======================printing------------------

  function sub_print_member_card($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('card.html');

    $pid = $this->get_var('pid');

    $sql = "SELECT
      (SELECT data FROM configs WHERE confname='company_name') as company,
      (SELECT data FROM configs WHERE confname='company_address') as addr,
      pid,name_real,name_family, name_marga
      FROM person
      WHERE pid='{$pid}'";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
      $tpl->echoParsedPage();
      exit;
    }

    srand(time());
    $rnd = rand(0,1000);

    $tpl->assign(array(
      'NAMA'   => $rs->fields['name_real'] . ' ' . $rs->fields['name_marga'],
      'PID'  => $pid,
      'SID' => MYSID,
      'RND' => $rnd,
      'NORM' => $this->get_medical_record_id($pid),
      'COMPANY' => $rs->fields['company'],
      'COMPANY_ADDR' => $rs->fields['addr']
    ));

    $tpl->echoParsedPage();
    exit;
  }/*}}}*/

	function patient_list_ops_select_o_mata($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('catper_select_o_mata.html');
		$tpl->assign(array(
			'TEST'	=> ""
		));
		$this->tpl = $tpl;
	} /*}}}*/

    // {{{ patient_list_ops_select_0_mata()

    /**
     * dadan 07-mar-2005
     *
     * @param object $base An instance of Base object.
	 * TODO : put submitted fields into parent diagnosa o.
	 * change the configs to adjust
     */
	
	function patient_list_ops_select_o_mata_act($base)/*{{{*/
	{
		$od = $this->get_var('od');
		$os = $this->get_var('os');
		//configs
		# space = 1;
		$max_char = 80; //textarea = max_left + space + max_mid + space + max_right
		$max_left = 33; 
		$max_mid  = 8;
		$max_right = 33;
		
		$isi = "OD                                OS\\n";
		$static = array("AV","Koreksi","TIO","Ked.","Perg.","P","CB","C","COA","I/P","L","V","F");
		foreach($static as $k => $v)
		{
			$od[$k] = preg_replace("/\n|\r\n|\r/"," ",$od[$k]);
			$os[$k] = preg_replace("/\n|\r\n|\r/"," ",$os[$k]);

			$len1 = strlen($od[$k]); $len2 = strlen($static[$k]); $len3 = strlen($os[$k]);
			if($len1==0) $len1=1;
			unset($tmp_left);	unset($tmp_mid);	unset($tmp_right);
			
			//kiri
			for($i=0; $i<($len1/$max_left); $i++)
			{
				$tmp_left[$i] = substr($od[$k],$i*$max_left,$max_left);
				if($tmp_left[$i] < $max_left)
				{
					for($j=strlen($tmp_left[$i]); $j<$max_left; $j++)
					{
						$tmp_left[$i] .= " ";
					}
				}
			}
			$lines[0] = $i;
			
			//tengah
			$tmp_mid[$k] = $static[$k];
			for($i=0; $i<($max_mid-strlen($static[$k])); $i++)
			{
				$tmp_mid[$k] .= " ";
			}
			
			//kanan
			for($i=0; $i<($len3/$max_right); $i++)
			{
				$tmp_right[$i] = substr($os[$k],$i*$max_right,$max_right);
				if($tmp_right[$i] < $max_right)
				{
					for($j=strlen($tmp_right[$i]); $j<$max_right; $j++)
					{
						$tmp_right[$i] .= " ";
					}
				}				
			}
//			print_r($tmp_right);die();
			$lines[1] = $i;
			$longest = ($lines[0]>=$lines[1])?$lines[0]:$lines[1];
			for($i=0; $i<$longest; $i++)
			{
				if($tmp_left[$i]=="")
				{
					for($j=0; $j<$max_left; $j++)
					{
						$tmp_left[$i] .= " ";
					}
				}
				$tmp_mid[$i] = ($tmp_mid[$k]=="")?"        ":$tmp_mid[$k];
				$isi .= $tmp_left[$i]." ".$tmp_mid[$i]." ".$tmp_right[$i]."\\n";
				$tmp_mid[$k] = "";
			}
		}
		$tpl = $base->_get_tpl('catper_select_o_mata.html');
		$tpl->assign(array(
			'TEST'	=> "window.opener.put_o_mata('".$isi."');window.close();",
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
    // {{{ patient_list_ops_select_diagnosa()

    /**
     * List of doctor notes for current patient.
     *
     * @param object $base An intance of Base object.
     *
     * @access public
     * @see _getAllDiagnosa()
     * @uses _getAllDiagnosa()
     * @since 2004/09/14 15:17:29
     */
    function patient_list_ops_select_diagnosa(&$base)
    {
        $regpid = @intval($this->get_var('regpid'));
        $pid = @intval($this->get_var('pid'));
        $d = new dateparse;
        $tpl = &$base->_get_tpl('laporan_dokter.html');
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row_konsul');

        // Disabling page form
        $regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
        if ($regpid < $regpid_user) {
            $tpl->assign('DISABLE','onload="return disable_formSOAP(document.frm);"');
        } else {
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }


        //TODO: sementara
        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);

        $sql = "SELECT * FROM vregpatient_jalan WHERE regpid={$regpid}";
        $rs = $base->dbquery($sql);

        $tpl->assign(array(
            'TITLE'         => $base->getLang('CATATAN PERKEMBANGAN'),
            'NO_REG'        => $base->getLang('No. Registrasi'),
            'NO_RM'         => $base->getLang('No. Rekam Medis'),
            'INFO'          => $base->getLang('Info Ruang Inap'),
            'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
            'TANGGAL'       => $base->getLang('Tanggal'),
            'WAKTU'         => $base->getLang('Waktu'),
            'CATATAN'       => $base->getLang('Catatan'),
            'NAMA_OBAT'     => $base->getLang('Nama Obat'),
            'DOKTER'        => $base->getLang('Dokter'),
            'TUTUP'         => $base->getLang('Tutup'),
            'SAVE'          => $base->getLang('Simpan'),
            'POLIKLINIK'    => $base->getLang('Poly/Unit Layanan'),
            'NAME_DOKTER'   => $rs->fields('nama_dokter'),
            'DOC_ID'        => $rs->fields('doctor_id')
        ));

        $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did={$rs->fields['current_dept_nr']}";
        $rsj = $base->dbquery($sqlj);

        $tpl->Assign(array(
            'SID'    => MYSID,
            'DIMGID' => $rsj->fields['dimgid'],
            'SIMG'   => $rsj->getMenu2('dimgid',$rsj->fields['dimgid'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
        ));

        $sqldept = 'SELECT '.
                        'a.name_real, a.name_marga, a.name_family, a.sex, '.
                        'a.addr_str, a.kabupaten,a.date_birth,b.*, '.
                        "date_part('day',b.reg_date) as day, ".
                        "date_part('month',b.reg_date) as month, " .
                        "date_part('year',b.reg_date) as year, " .
                        '(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas, '.
                        '(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter, '.
                        'c.name_formal '.
                   'FROM person a,regpatient b, department c '.
                   'WHERE ' .
                        "b.regpid='{$regpid}' AND " .
                        'a.pid=b.pid AND ' .
                        'b.current_dept_nr = c.did ';

        $rsdept = $base->dbquery($sqldept);

        //pemilahan antara rawat jalan Poliklinik dengan IGD
        $vdid=$rsdept->fields['current_dept_nr'];
        $is_ugd=$base->dbgetOne("SELECT dept_code FROM department WHERE did=$vdid");
        if ($is_ugd == "ugd") {
            $unit="I.G.D";
        } else {
            $unit="POLIKLINIK";
        }
		$style = 'cols="80"';
    $row = '5';
		//case for poliklinik mata, current_dept_nr = 9
		if($rs->fields['current_dept_nr']==9)
		{
			$tombol_mata = '<input type="button" class="buttons" value="Diagnosa O" onclick="NewWindow(\'?mod=patient_ops&cmd=select_o_mata&'.MYSID.'\',\'select_o_mata\',600,600,\'yes\');">';
			$tombol_mata .= '<input type="hidden" name="current_dept_nr" value="'.$rs->fields['current_dept_nr'].'">';
			$style = 'style ="font-family : courier;font-size: 12;" cols="80"';
      $row = '6';
		}
        $tpl->assign(array(
            'VNOREG'        => $this->get_medical_record_id($rs->fields('pid')),
            'NOREG'         => $this->get_admit_id($rs->fields('regpid')),
            'NAME_REAL'     => $rs->fields('name_real'),
            'NAME_FAMILY'   => $rs->fields['name_marga'],
            'VNORM'         => $rs->fields['pid'],
            'KELAS'         => $rs->fields['roomprefix'],
            'RUANG'         => $rs->fields['room_prefix'],
            'BED'           => $rs->fields['bed_prefix'],
            'DATENOW'       => date('d-m-Y',time()),
            'TIMENOW'       => date('H:m',time()),
            'REGPID'        => $rs->fields['regpid'],
            'PID'           => $rs->fields['pid'],
            'UNIT'          => $unit,
            'VPOLIKLINIK'   => $rsdept->fields['name_formal'],
			'BUTTON_MATA'	=> $tombol_mata,
			'VSTYLE'		=> $style,		
      'VROW'      => $row,
        ));

    /*
    $sql2 = "SELECT
            regpid, to_char(diag_date,'HH24:MI') as jam, to_char(diag_date,'YYYY-MM-dd') as tanggal, doctor_id, diagnosa, is_cat,img,odid,resep,create_id
            FROM ops_diagnosa WHERE regpid='{$regpid}'";

    $rs2 = $base->dbquery($sql2);

    if ($rs2->EOF)
    {
      $tpl->Assign('row','');
    }

    $i = 0;
    while (!$rs2->EOF)
    {
      if ($rs2->fields['img'] != '')
      {
        $img = "<br><a href=\"?mod=applet_image_show&cmd=show_ops_image&odid={$rs2->fields['odid']}&".MYSID."\" onClick=\"NewWindow(this.href,'image',640,400,'yes');return false;\">[view image]</a>";
      }
      else
      {
        $img = '';
      }
            if($rs2->fields['resep'] !='') $resep="<u><b>RESEP : </b></u><pre>".$rs2->fields['resep']."</pre>";
            else $resep=" ";
      $i++;
            $ventry=(!empty($rs2->fields['create_id']))?$this->_get_doctor_name($base,$rs2->fields['create_id']):$this->_get_doctor_name($base,$rs2->fields['doctor_id']);

      $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tanggal']),
                        'TIME' => $rs2->fields['jam'],
                        'NOTE' => nl2br($rs2->fields['diagnosa']),
                        'RESEP' => $resep,
                        'NAME_DOK' => $rs2->fields['perawat'],
                        'OBAT' => $rs2->fields['obat'],
                        'CHECKED' => ($rs2->fields['is_cat']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'',
            'IMG' => $img,
                        'ENTRY'  =>$base->getLang('Entry To System by :'),
                        'VENTRY' =>$ventry,

        ));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
    }
    */
        $warn_img = '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">';
        //$data = $this->_getAllDiagnosa($base, $regpid);
		$tmp_did = @intval($vdid);
		$data = $this->_getAllDiagnosa_by_RM($base, $pid, $tmp_did, $regpid);
        $count_konsul = 0;
        $count_diag = 0;
        foreach ($data as $k=>$val) {
            $data = $val['data'];
            if ($val['table'] == 'ops_diagnosa') {
                $count_diag++;
                $resep = $data['resep'] !='' ? '<u><b>RESEP : </b></u><pre>'.$data['resep'].'</pre>' : '';
                $img = '<br><a '.
                            'href="?mod=applet_image_show&cmd=show_ops_image&'.
                            "odid={$data['odid']}&" . MYSID .'" '.
                            'onClick="NewWindow(this.href,\'image\',640,400,\'yes\');'.
                            'return false;\">[view image]'.
                        '</a>';
               // print $data['img'];
                $img = $data['img'] != '' ? $img : '';
				if($_SESSION['userdata']->is_admin=='t')
				{	
					$hapus = '
							<table width="100%">
								<tr align="center">
									<td>
										<input type="button" class="textbox" value="Hapus" onClick="if(window.confirm(\'Hapus ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
									</td>
								</tr>
							</table>';
				}
				else
				{
					$hapus = '';
				}
				// ddn @ 04 apr 05
				if($val['data']['regpid'] == $regpid) $bgcolor = 'bgcolor="#C2C7C7"';
				else $bgcolor = 'bgcolor="#E0E0E0"';
				
                $tpl->assignDynamic('row', array(
					'VBGCOLOR'	=> $bgcolor,
                    'DATE'     => $d->dbtstamp2string($data['tanggal']),
                    'TIME'     => $data['jam'],
                    'NOTE'     => nl2br(str_replace(" "," ",$data['diagnosa'])),
                    'RESEP'    => $resep,
                    'NAME_DOK' => $data['perawat'],
                    'OBAT'     => $data['obat'],
                    'CHECKED'  => ($data['is_cat']=='t') ? $warn_img:'',
                    'IMG'      => $img,
                    'ENTRY'    => $base->getLang('Entry To System:'),
//                    'VENTRY'   => $data['entry_by']
                    'VENTRY'   => $this->_get_doctor_name($base,$data['create_id']),
					'HAPUS'		=> $hapus,
                ));

                $tpl->parseConcatDynamic('row');
            } elseif ($val['table'] = 'order_konsul') {
                $count_konsul++;
                $data['diag_awal'] = wordwrap($data['diag_awal'], 50, "<br />\n", 1);
                $data['diag_akhir'] = wordwrap($data['diag_akhir'], 50, "<br />\n", 1);
                $tpl->assignDynamic('row_konsul', array(
                    'TGL_WAKTU'     => $base->getLang('Tgl/Waktu'),
                    'DOKTER'        => $base->getLang('Nama Dokter'),
                    'ENTRY_BY'      => $base->getLang('Entry by'),
                    'NOTE'          => $base->getLang('Catatan'),
                    'KONSULTASI'    => $base->getLang('Konsultasi'),
                    'VNO'           => $count_konsul,
                    'KONSUL_DAY'    => $d->dbtstamp2string($data['konsul_date']),
                    'KONSUL_TIME'   => $data['konsul_jam'],
                    'FINISHED_DAY'  => $d->dbtstamp2string($data['finished_date']),
                    'FINISHED_TIME' => $data['finished_jam'],
                    'FROM_DOCTOR'   => $data['from_doctor'],
                    'TO_DOCTOR'     => $data['to_doctor'],
                    'CREATE_BY'     => $data['create_by'],
                    'MODIFY_BY'     => $data['modify_by'],
                    'DIAG_AWAL'     => $data['diag_awal'],
                    'DIAG_AKHIR'    => $data['diag_akhir'],
					'HAPUS'			=> ''
                ));

                $tpl->parseConcatDynamic('row_konsul');
            }
        }

        if ($count_konsul == 0) {
            $tpl->assign('row_konsul', '');
        }

        if ($count_diag == 0) {
            $tpl->assign('row', '');
        }

        $this->tpl = &$tpl;

    }
	/**
	 * delete_diagnosa
	 * @only superAdmin can enter this function
	 *
	 * ddn .... 21 mar 05
	 */
	function patient_list_ops_delete_diagnosa(&$base) /* {{{ */
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$odid = @intval($this->get_var('odid'));
		$sql = "delete from ops_diagnosa where odid=".$odid;
		$ok  = $base->dbQuery($sql);
		if(!$ok)
		{
			echo "<script language='javascript'>window.alert('Delete Failed');</script>";
		}
		die("<script language='javascript'>document.location='?mod=patient_ops&cmd=select_diagnosa&regpid=".$regpid."&pid=".$pid."&".MYSID."';</script>");
	} /* }}} */

    // }}}
    // {{{ _getAllDiagnosa()
    

    /**
     * Get all diagnosa records.
     *
     * @param object $base An instance of Base object.
     * @param int $regpid Patient's registration id.
     *
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/14 15:17:49
     */
    function _getAllDiagnosa(&$base, $regpid)
    {
        $retval = array();
        $tmp = array();
        $tmpdata = array();

        // Get all SOAP type diagnosa.
        $sql = "SELECT regpid, diag_date, to_char(diag_date,'HH24:MI') as jam, " .
                "to_char(diag_date,'YYYY-MM-dd') as tanggal, doctor_id, ".
                'diagnosa, is_cat,img,odid,resep,create_id, '.
                '(SELECT login_name FROM web_users a '.
                'WHERE a.pid = ops_diagnosa.create_id) AS entry_by '.
                "FROM ops_diagnosa WHERE regpid='{$regpid}'";

        $res = $base->dbQuery($sql);
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['diag_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'ops_diagnosa',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Get all Konsultasi type diagnosa.
        $sql = 'SELECT order_konsul.*, '.
                    "to_char(order_konsul.konsul_date, 'HH24:MI') AS konsul_jam, ".
                    "to_char(order_konsul.konsul_date, 'YYYY-MM-dd') AS konsul_hari, ".
                    "to_char(order_konsul.finished_date, 'HH24:MI') AS finished_jam, ".
                    "to_char(order_konsul.finished_date, 'YYYY-MM-dd') AS finished_hari, ".
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.from_doctor_id) AS from_doctor, '.
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.to_doctor_id) AS to_doctor, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.create_id) AS create_by, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.modify_id) AS modify_by '.
               'FROM order_konsul '.
               "WHERE regpid={$regpid} AND order_konsul.is_finished='t'";
        $rr = $res = $base->dbQuery($sql);
		
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['finished_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'order_konsul',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Sorting temporary array values.
        natsort($tmp);
        $tmp = array_keys($tmp);

        // Sorting data.
        $data = array();
        foreach ($tmp as $k=>$key) {
            $data[] = $tmpdata[$key];
        }
        return $data;
    }

    function _getAllDiagnosa_by_RM(&$base, $pid, $did, $regpid='')
    {
        $retval = array();
        $tmp = array();
        $tmpdata = array();

        // Get all SOAP type diagnosa.
        $sql = "SELECT a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam, " .
                "to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, ".
                'a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id, '.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.create_id) AS entry_by '.
                'FROM ops_diagnosa a,regpatient b '.
				"WHERE a.regpid=b.regpid AND b.pid='{$pid}' AND b.current_dept_nr='{$did}'";

        $res = $base->dbQuery($sql);
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['diag_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'ops_diagnosa',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Get all Konsultasi type diagnosa.
        $sql = 'SELECT order_konsul.*, '.
                    "to_char(order_konsul.konsul_date, 'HH24:MI') AS konsul_jam, ".
                    "to_char(order_konsul.konsul_date, 'YYYY-MM-dd') AS konsul_hari, ".
                    "to_char(order_konsul.finished_date, 'HH24:MI') AS finished_jam, ".
                    "to_char(order_konsul.finished_date, 'YYYY-MM-dd') AS finished_hari, ".
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.from_doctor_id) AS from_doctor, '.
                    '(SELECT nama FROM list_dokter_perawat a '.
                    'WHERE a.pid=order_konsul.to_doctor_id) AS to_doctor, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.create_id) AS create_by, '.
                    '(SELECT login_name FROM web_users a '.
                    'WHERE a.pid=order_konsul.modify_id) AS modify_by '.
               'FROM order_konsul '.
               "WHERE regpid={$regpid} AND order_konsul.is_finished='t'";
        $rr = $res = $base->dbQuery($sql);
		
        while(!$res->EOF) {
            preg_match('|(\d{1,4})\-(\d{1,2})\-(\d{1,2})\s+(\d{1,2}):(\d{1,2}).*|',
                       $res->fields['finished_date'], $matches);
            $ts = mktime($matches[4], $matches[5], 0, $matches[2], $matches[3], $matches[1]);
            $tmp[] = $ts;
            $tmpdata[] = array(
                'table' => 'order_konsul',
                'data'  => $res->fields
            );
            $res->moveNext();
        }

        // Sorting temporary array values.
        natsort($tmp);
        $tmp = array_keys($tmp);

        // Sorting data.
        $data = array();
        foreach ($tmp as $k=>$key) {
            $data[] = $tmpdata[$key];
        }
        return $data;
    }

    // }}}

    // {{{ sub_patient_diagnosa_add()

    /**
     * Tambah diagnosa pasien.
     *
     * <pre>
     * CHANGELOG:
     * = 2005/02/24 11:33:35 Fixed bugs, salah masukkan data doctor_id.
     *
     * </pre>
     *
     * @todo fixed bugs, due image data not inserted to database table.
     */
    function sub_patient_diagnosa_add($base)/*{{{*/
    {
        loadclass('modules.draw_applet');
		if($this->P['current_dept_nr']==9)
		{
			$this->P['diagnosa_o'] = "<font face=\"courier\">".str_replace(" ","&nbsp;",$this->P['diagnosa_o'])."</font>";
		}
        $diagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->P['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->P['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->P['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->P['diagnosa_p'].'</td></tr></table>';

        $resep=$this->P['resep'];
        $dimgid = $this->get_var('dimgid',-1);
        $w = $this->get_var('w',500);
        $h = $this->get_var('h',400);
        $dt = $this->get_var('data');
        $dimgid = $this->get_var('dimgid',-1);

        // TODO: dt is empty!
        $data = draw_applet::sub_get_ops_image($base,$w,$h,$dimgid,$dt);

        // kondisi jika tidak ada id dokter (pasien ODC)
        if($this->P['doctor_id'] == '')
        {
            $doctor_id = $_SESSION['userdata']->pid;
        }
        else
        {
            $doctor_id = $this->P['doctor_id'];
        }

        $datenow = date('Y-m-d H:i:s', time());
        $record = array();
        $record['regpid'] = $this->Q['regpid'];
        //$record['doctor_id'] = $this->P['doctor_id'];
        $record['doctor_id'] = $doctor_id;
        $record['diagnosa'] = $diagnosa;
        $record['diag_date'] = $datenow;
        $record['referrer_diag_date'] = $datenow;
        $record['modify_id'] = $_SESSION['userdata']->pid;
        $record['create_id'] = $_SESSION['userdata']->pid;
        $record['is_cat'] = $this->P['is_cat'];
        $record['img'] = $data;
        $record['resep'] = $resep;
        $record['status_resep'] = 'f';


        if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
        {
      /*      die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=patient_ops&cmd=select_diagnosa&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
*/        }else{
            $sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            $rs = $base->dbquery($sql);
            $newsql = $base->db->getInsertSQL($rs,$record);
            $base->dbquery($newsql);
        }

        die("<script language=\"javascript\">alert('Data sudah disimpan'); window.location.replace('?mod=patient_ops&cmd=select_diagnosa&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
    }
  /*}}}*/

    //============LINK DARI OPS MENU===========

    function sub_patient_list_ops($base)/*{{{*/
    {
        //cari apakah fungsi tersedia di class ini
    if (method_exists($this,"patient_list_ops_{$this->Q['cmd']}"))
    {
      $func = "patient_list_ops_{$this->Q['cmd']}";
      $this->$func($base);
    }
        else
        {
            $this->tpl = $base->getMessagePage($base->getLang('Fungsi tidak tersedia.'));
            return;
        }
    }/*}}}*/

    //============REPORT2 LINK DARI OPS MENU===========

    function sub_patient_rep_rrpp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_rep_rrpp.html');

        $rrppid = $this->get_var('rrppid');
                            //c.name_real,AGE(c.date_birth) as umurp,
        $sql = "SELECT
            b.current_bed_nr,b.reg_date,b.discharge_date,
            b.rdid,b.referrer_dr,b.referrer_name,b.referrer_address,b.referrer_internal_dr,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.ethnic_orig,c.religion,
            c.name_real||' '||c.name_marga as name_real,
            AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            f.*,
            (SELECT h.short_id || ' ' || g.name_real || ' ' || h.ir_code
            FROM person g,emp h WHERE g.is_doctor='t' AND g.pid=h.pid AND g.pid=b.doctor_id) AS DOCTOR,
            (SELECT data FROM configs WHERE confname='company_address') AS VOADDR,
            (SELECT data FROM configs WHERE confname='company_phone') AS VTELP,
            (SELECT data FROM configs WHERE confname='company_name') AS VCOMPNAME,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c,ops_rrpp f
            WHERE
             f.rrppid='{$rrppid}' AND b.pid=c.pid AND f.regpid=b.regpid";
//die($sql);
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage('no report');
            return;
        }

        foreach ($rs->fields as $k=>$v)
        {
            $tpl->Assign(strtoupper($k),nl2br(htmlentities($v)));
        }

        $alm_bmc = "<b>".$rs->fields['vcompname']."</b><br>".$rs->fields['voaddr']."<br>".$rs->fields['vtelp'];
                $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
                if(strtolower($rs->fields['referrer_dr']) == 'dokter bmc' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
                if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')       {
                       $addr_pengirim = "";
                }elseif(strtolower($rs->fields['referrer_dr']) == 'dokter bmc'){
                                $addr_pengirim =$alm_bmc;
                }else{
                $addr_pengirim = $rs->fields['referrer_address'];
                }

        $tpl->assign(array(
            'PENGIRIM'     => $pengirim,
            'ALM_PENGIRIM'     => $addr_pengirim,
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'UMUR'    => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
      'REGPID'  => $rs->fields['regpid'],
      'PID'     => $rs->fields['pid'],
      'RRPPID'  => $rs->fields['rrppid'],
            ));

        $this->tpl = $tpl;
    }/*}}}*/

    //===============private===============

  /** select mau add atau preview rrpp */
  function patient_list_ops_select_r2pp($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');
    $rrppid = $base->dbgetOne("SELECT rrppid FROM ops_rrpp WHERE regpid='$regpid'");
    if ($rrppid == '') $this->patient_list_ops_add_r2pp($base);
    else
    {
      $this->Q['rrppid'] = $rrppid;
      $this->patient_list_ops_view_r2pp($base);
    }
  }/*}}}*/

    /** list R2PP */
    function patient_list_ops_r2pp($base)/*{{{*/
    {
        $tpl =& $this->_get_ops_list_tpl($base);

        //1 record untuk 1 kunjungan
        $tpl->defineDynamicBlock('tambah');
        $tpl->assign('tambah','');

        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');

        $norm = $this->get_medical_record_id($pid);

        $sql = "SELECT
                            a.regpid,a.reg_date,a.discharge_date,a.is_discharged,a.pid,
                            b.rrppid
                        FROM regpatient a LEFT JOIN ops_rrpp b ON a.regpid=b.regpid
                        WHERE a.pid='{$pid}' AND a.parent_regpid IS NULL
                        ORDER BY a.regpid";

    $rss= $base->db->Execute($sql);
        $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");

        if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT',$l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

        $tpl->Assign(array(
                    'PID'    => $pid,
                    'REGPID' => $regpid,
                    'JUDUL'  => $base->getLang('LIST RINGKASAN RIWAYAT PASIEN PULANG') ." - {$norm}",
                    'ADD'    => ' ' . $base->getLang('Tambah') . ' ',
                    'CLOSE'  => ' ' . $base->getLang('Tutup') .' ',
                    'ICON'   => 'patient_report.gif'
                    ));

        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }

        while (!$rs->EOF)
        {
            if ($rs->fields['rrppid'] == '') //blm dibuat
            {
                $vrep = "[".$base->getLang('Buat Laporan')."]";
                $cmd  = "add_r2pp";
                $oc = "";
            }
            else
            {
                $vrep = "[".$base->getLang('Lihat Laporan')."]";
                $cmd  = "view_r2pp&rrppid={$rs->fields['rrppid']}";
                $oc ="popFullScreen('?mod=patient_rep_rrpp&rrppid={$rs->fields['rrppid']}&".MYSID."');return false;";
            }
            $tpl->assignDynamic('row', array(
                'NOREG'   => 'No. Reg: &nbsp;' . $this->get_admit_id($rs->fields['regpid']),
                'ONCLICK' => $oc,
                'CMD'     => $cmd,
                'REGPID'  => $rs->fields['regpid'] . '&' . MYSID,
                'VREP'    => $vrep
                ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
        $this->tpl = $tpl;
    }/*}}}*/

    /** add R2PP */
    function patient_list_ops_add_r2pp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        //$rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);
        //if ($rs->fields['pengirim'])
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$this->P['pengirim'].'">';
        //}
        //else
        //{
        //  $pengirim = '<input type="text" name="pengirim" maxlength="63" class="textbox" value="'.$rs->fields['referrer_dr'].'">';
        //}
        //$alm_bmc = "Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
		$alm_bmc = $base->dbGetOne('select data from configs where confname=\'company_address\'').' Phone/Fax : '.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'dokter bmc' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'dokter bmc'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
        $rs2 = $base->dbquery($sql2);

        $tpl->Assign(array(
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,

            ));

        //laboratorium
        $str_lab = '';
        $sql = "SELECT a.*,e.lpname,c.result FROM lab_order_chem a,regpatient b,lab_order_chem_detail c,lab_test_param d,lab_param e WHERE b.regpid=$regpid AND b.regpid=a.regpid AND a.locid=c.locid AND c.ltpid=d.ltpid AND d.lpid=e.lpid AND c.result<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_lab = 'Pemeriksaan Laboratorium :'.chr(13);
        while (!$rs->EOF)
        {
            $str_lab.='- '.trim($rs->fields['lpname']).' = '.$rs->fields['result'].''.chr(13);
            $rs->MoveNext();
        }
        //utk radiologi
        $str_rad = '';
        $sql = "SELECT a.diagnosa,b.jenis_periksa FROM radiologi_order a,radiologi_setup b WHERE a.regpid=$regpid AND a.rsid=b.rsid AND a.diagnosa<>''";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_rad = 'Pemeriksaan Radiologi :'.chr(13);
        while (!$rs->EOF)
        {
            $str_rad.='- '.trim($rs->fields['jenis_periksa']).' = '.$rs->fields['diagnosa'].''.chr(13);
            $rs->MoveNext();
        }
        //utk diag
        $str_diag = '';
        $sql = "SELECT a.status,b.nama FROM patient_icd a,icd10 b WHERE a.regpid=$regpid AND a.icdid=b.icdid";
        $rs = $base->dbquery($sql);
        if (!$rs->EOF)  $str_diag = 'Diagnosa ICD-10 :'.chr(13);
        while (!$rs->EOF)
        {
            $str_diag.='- '.trim($rs->fields['nama']).' = '.$rs->fields['status'].chr(13);
            $rs->MoveNext();
        }
        //utk pembedahan
        $str_pembedahan = '';
        $sql = "SELECT a.log_operasi,a.tgl_operasi,a.tgl_selesai,b.tdkname FROM or_order a,or_tindakan b WHERE a.regpid=$regpid AND a.log_operasi<>'' AND a.otdkid=b.otdkid";
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
            $str_pembedahan.='- '.trim($rs->fields['tdkname']).' : '.$rs->fields['log_operasi'].chr(13);
            $rs->MoveNext();
        }
        $tpl->Assign(array(
            'DIAG'  => ($str_diag!='')?trim($str_diag):(htmlentities($this->P['diag'])),
            'ANAMNESA'          => htmlentities($this->P['anamnesa']),
            'KEADAAN'               => htmlentities($this->P['keadaan']),
            'FARING'                => htmlentities($this->P['faring']),
            'CARDIO'                => htmlentities($this->P['cardio']),
            'PULMO'                 => htmlentities($this->P['pulmo']),
            'ABDOMEN'               => htmlentities($this->P['abdomen']),
            'EXTREMITAS'        => htmlentities($this->P['extremitas']),
            'PEMBEDAHAN'        => ($str_pembedahan!='')?trim($str_pembedahan):(htmlentities($this->P['pembedahan'])),
            'LAB'                       => ($str_lab!='')?trim($str_lab):(htmlentities($this->P['lab'])),
            'RADIOLOGI'         => ($str_rad!='')?trim($str_rad):(htmlentities($this->P['radiologi'])),
            'TERAPI'                => htmlentities($this->P['terapi']),
            'KONSULTASI'        => htmlentities($this->P['konsultasi']),
            'FOLLOWUP'          => htmlentities($this->P['followup']),
			'RIWAYAT'          => htmlentities($this->P['riwayat'])
                    ));


        $this->tpl = $tpl;
    }/*}}}*/

    /** edit R2PP */
    function patient_list_ops_edit_r2pp($base)/*{{{*/
    {
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_rrpp_window.html');
        $regpid = @intval($this->get_var('regpid'));
        $pid=@intval($this->get_var('pid'));
        $rrppid=@intval($this->get_var('rrppid'));

        // disable page input
        if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
        {
                $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }else{
                $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');

        $sql = "SELECT
            b.current_bed_nr,b.referrer_address,b.referrer_internal_dr,b.rdid,
            b.referrer_name,b.referrer_dr,b.reg_date,b.discharge_date,
            b.doctor_id AS regdoctor_id,b.pid,
            c.sex,c.addr_str,c.kabupaten,c.ethnic_orig,c.religion,
            c.name_real,c.name_marga,AGE(cast(cast(c.date_birth as text) as timestamp)) as umurp,
            (SELECT d.room_prefix||' '||d.room_nr
             FROM hotel_room d,hotel_bed e
             WHERE d.hrid=e.hrid AND e.hbid=b.current_bed_nr) as room
            FROM regpatient b,person c
            WHERE
             b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);

        $alm_bmc ="Jl. Padjajaran Indah V No. 97 Phone/Fax : 0251 - 346 002 Bogor - Jawa Barat";
        $pengirim =($rs->fields['rdid'] == '')? $rs->fields['referrer_dr']: $rs->fields['referrer_name'];
        if(strtolower($rs->fields['referrer_dr']) == 'dokter bmc' ) $pengirim = $this->_get_doctor_name($base,@intval($rs->fields['referrer_internal_dr']));
        if(strtolower($rs->fields['referrer_dr']) == 'keinginan sendiri')   {
                $addr_pengirim = $rs->fields['addr_str'].' '.$rs->fields['kabupaten'];
        }elseif(strtolower($rs->fields['referrer_dr']) == 'dokter bmc'){
                $addr_pengirim =$alm_bmc;
        }else{
        $addr_pengirim = $rs->fields['referrer_address'];
        }
        $sql2 = "SELECT
            b.short_id || ' ' || a.name_real || ' ' || b.ir_code AS doctor,a.pid
             FROM person a,emp b WHERE a.is_doctor='t' AND a.pid=b.pid";
        $rs2 = $base->dbquery($sql2);

        $tpl->Assign(array(
            'VNAMA'   => ucfirst($rs->fields['name_real']).' '.$rs->fields['name_marga'],
            'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
            'VUMUR'   => str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp'])))),
            'VLANTAI' => $rs->fields['room'],
            'VJK'     => $this->get_sex($rs->fields['sex']),
            'VTGLIN'  => $d->dbtstamp2string($rs->fields['reg_date']),
            'VTGLOUT' => $d->dbtstamp2string($rs->fields['discharge_date']),
            'VSK'     => $rs->fields['ethnic_orig'],
            'VAGAMA'  => $rs->fields['religion'],
            'VDOCTOR' => $rs2->getMenu2('doctor_id',$rs->fields['regdoctor_id'],false,false,false,0,'class="textbox"'),
            'VWHO'    => $pengirim,
            'VADDR'   => $addr_pengirim,
            'ICON'   => 'patient_report.gif',
            'JUDUL'  => $base->getLang('Form Ringkasan Riwayat Pasien Pulang'),
            'ERRMSG' => $this->errormsg,
            'REGPID' => $regpid,
            'RRPID'  => $rrppid,
            'PID'    => $pid,
            ));


    //current value
    $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
    $rsc = $base->dbquery($sql);
    if ($rsc->fields['rrppid'] == '')
    {
      die('no data.');
    }

        $tpl->Assign(array(
            'DIAG'          => htmlentities($rsc->fields['diagnosa']),
            'ANAMNESA'          => htmlentities($rsc->fields['anamnesa']),
            'KEADAAN'               => htmlentities($rsc->fields['keadaan']),
            'FARING'                => htmlentities($rsc->fields['faring']),
            'CARDIO'                => htmlentities($rsc->fields['cardio']),
            'PULMO'                 => htmlentities($rsc->fields['pulmo']),
            'ABDOMEN'               => htmlentities($rsc->fields['abdomen']),
            'EXTREMITAS'        => htmlentities($rsc->fields['extremitas']),
            'PEMBEDAHAN'        => htmlentities($rsc->fields['pembedahan']),
            'LAB'                       => htmlentities($rsc->fields['lab']),
            'RADIOLOGI'         => htmlentities($rsc->fields['radiologi']),
            'TERAPI'                => htmlentities($rsc->fields['terapi']),
            'KONSULTASI'        => htmlentities($rsc->fields['konsultasi']),
            'FOLLOWUP'          => htmlentities($rsc->fields['followup']),
      'RRPPID'        => $rrppid,
      'PID'           => $pid,
                    ));


        $this->tpl = $tpl;
    }/*}}}*/

    /** LIST R2MK */
    function sub_patient_list_ops_add_r2mk($base)/*{{{*/
    {
        $d = new dateparse;
    if ($this->get_var('printable')=='yes')
    {
          $tpl = $base->_get_tpl('patient_form_rrmk_window_printable.html');
    }
    else
    {
          $tpl = $base->_get_tpl('patient_form_rrmk_window.html');
    }
	$this->info_rs($base, $tpl);
        $regpid = @intval($this->get_var('regpid'));

        $sql = "SELECT b.*,AGE(cast(cast(c.date_birth as text) as timestamp)) as umur,
                        (SELECT bed_nr FROM vregpatient WHERE regpid=b.regpid) as bed_nr,
                        (SELECT roomprefix||'.'||room_nr FROM vregpatient WHERE regpid=b.regpid) as room,
                        c.*,(select class_name from vregpatient where regpid=b.regpid)as class_nr,
                        AGE(b.discharge_date,(b.reg_date-interval '1 days')) as hari,
                        (SELECT y.short_id||'. '||z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=b.doctor_id
                        AND z.pid=y.pid) AS doctor
                        FROM regpatient b,person c WHERE b.regpid='{$regpid}' AND b.pid=c.pid";
        $rs = $base->dbquery($sql);
        $now = date('Y-m-d');
        //if($rs->fields['financial_class_nr'] =='1') $jaminan = "Asuransi";
        //if($rs->fields['financial_class_nr'] =='2') $jaminan = "Perusahaan";
        //if($rs->fields['financial_class_nr'] =='3') $jaminan = "Bayar cash";
        $jml_chr = str_replace('mons','bln.',str_replace('days','',str_replace('years','thn.',$rs->fields['hari'])));
        $jml_chr= (strcmp('day',$jml_chr))? str_replace('day','',$jml_chr):$jml_chr;
        $hari = (strlen($rs->fields['hari']) >=16)? substr($jml_chr,0,strlen($jml_chr)-16).' hari':"";
        $jml_chr = str_replace('day','hari',$jml_chr);
        $jml_chr = str_replace('year','thn',$jml_chr);
        $jml_chr = str_replace('blns','bln',$jml_chr);

        //utk diagnosa utama&sekunder [ICD-10]
        $sql = "SELECT a.*,b.* FROM patient_icd a,icd10 b WHERE a.regpid=$regpid AND a.icdid=b.icdid";
        $rs_icd = $base->dbquery($sql);
        while (!$rs_icd->EOF)
        {
            //status='Most responsible'
            if ($rs_icd->fields['status']=='Most responsible')
            {
                $diagutama.='- '.$rs_icd->fields['nama'];
                $kode1.='- '.$rs_icd->fields['kode'];
            }
            else
            {
                if ($diagsek) $diagsek.='<br>';
                $diagsek.='- '.$rs_icd->fields['nama'];
                if ($kode2) $kode2.='<br>';
                $kode2.='- '.$rs_icd->fields['kode'];
            }
            $rs_icd->MoveNext();
        }
        $dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']);

        if ($rs->fields['referrer_dr']=='Dokter BMC')
        {
            $nmpengirim=$dokter;
            //$alamat_pengirim= "&nbsp;".$base->dbGetOne('select data from configs where confname=\'company_address\'');
			      //$telp_pengirim='<b>Phone/Fax : </b>'.$base->dbGetOne('select data from configs where confname=\'company_phone\'');
            $alamat_pengirim= "";
			      $telp_pengirim="";
        }
        elseif ($rs->fields['referrer_dr']=='Dari Luar')
        {
            $nmpengirim=$rs->fields['referrer_name'];
            $alamat_pengirim='
      <br>&nbsp;'.ucwords($rs->fields['referrer_address']);
            $telp_pengirim='';
        }
        else
        {
            $nmpengirim=$rs->fields['referrer_dr'];
            $alamat_pengirim='';
            $telp_pengirim='';
        }
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");				  
        $tpl->Assign(array(
				'VCOMPANY'	=> $base->getLang($company),
				'VADDRESS'	=> $base->getLang($address),
				'PHONEFAX'	=> $base->getLang('Phone/Fax'),
				'VPHONE'	=> $phone,
				'VCITY'	=> $city,
				'VPROV'	=> $base->getLang($provinsi),
		  
            'NORM'=> $this->get_medical_record_id($rs->fields['pid']),
            'VREGPID'=> $this->get_admit_id($regpid),
            'REGPID'=> $regpid,
            'SID'=> MYSID,
            'PID'=> $rs->fields['pid'],
            'TGL'=> $d->dbtstamp2string($rs->fields['reg_date']),
            'JAM'=>substr($rs->fields['reg_date'],11,strlen($rs->fields['reg_date'])),
            'VTGL_SKR'=>$d->dbtstamp2string($now),
            'DOKTER'=>$this->_get_doctor_name($base,$rs->fields['doctor_id']),
            'VNM_LENGKAP'=>$rs->fields['name_real']." ".$rs->fields['name_marga'],
            'VALMT_TETAP'=> ucwords($rs->fields['addr_str']." ".$rs->fields['kelurahan']." ".$rs->fields['kecamatan'])."<br>".ucwords($rs->fields['kabupaten']." ".$rs->fields['addr_city']." ".$rs->fields['addr_province']." ".$rs->fields['addr_zip']),
            //'VTMP_TGL_LHR'=>$rs->fields['birth_place'].", ".$d->dbtstamp2string($rs->fields['date_birth']),
            'VTMP_TGL_LHR'=>$rs->fields['birth_place'],
            'VTGL_LHR'=>$d->dbtstamp2string($rs->fields['date_birth']),
            'VSEX'=>$this->get_sex($rs->fields['sex']),
            'VSTATUS'=>$rs->fields['status'],
            'VAGAMA'=>$rs->fields['religion'],
            'VNO_KTP'=>$rs->fields['nat_id_nr'],
            'VBGS'=>$rs->fields['citizenship'],
            'VUMUR'=>str_replace('mon','bln',str_replace('year','thn',str_replace('day','hr',str_replace('mons','bln',str_replace('days','hr',str_replace('years','thn',str_replace('17:00','',$rs->fields['umur']))))))),
            'VSUKU'=>$rs->fields['ethnic_orig'],
            'VNM_CONTACT'=>$rs->fields['contact_person'],
            'VHUB'=>$rs->fields['contact_relation'],
            'VTELP'=>$rs->fields['contact_ph_code']."-".$rs->fields['contact_ph_nr'],
            'VALMT_CONTACT'=>$rs->fields['contact_addr'],
            'VALMT_CONTACT_CITY'=>$rs->fields['contact_kabupaten']." - ".$rs->fields['contact_province'],
            'VPENDIDIKAN'=>$rs->fields['last_education'],
            'VPROSEDUR_MASUK'=>$rs->fields['reg_procedure'],
            'PEKERJAAN'=>ucwords($rs->fields['job']),
            'VKANTOR'=>$rs->fields['workplace'],
            'VALMT_KANTOR'=>ucwords($rs->fields['office_addr']),
            'VTELP_KANTOR'=>($rs->fields['office_ph_nr']!='')?'&nbsp;'.$rs->fields['office_ph_nr']:'',
            'VNM_PENGIRIM'=>$nmpengirim,
            'VALMT_PENGIRIM'=>$alamat_pengirim,
            'VTELP_PENGIRIM'=>$telp_pengirim,
            'VDIAGNOSA_MSK'=>$rs->fields['referrer_notes'],
            'VGOLDARAH'=>$rs->fields['blood_group'],
            'VALERGI'=>$rs->fields['alergy'],
            'VKELAS'=>$rs->fields['class_nr'],
            'VROOM_NR'=>$rs->fields['room'],
            'VTMP_TIDUR'=>$rs->fields['bed_nr'],
            //'VJAMINAN'=>$jaminan,
            'VDIAG_UTAMA'=>$diagutama,
            'VKODE_PENY1'=>$kode1,
            'VKODE_PENY2'=>$kode2,
            'VDIAG_SEK'=>$diagsek,
            'VPENYULIT'=>'',
            'VPENY_KEM'=>'',
            'VTGL_KEM'=> '',
            'VJAM_KEM'=>'',
            'VTGL_TK'=>'',
            'VINFEKSI'=>'',
            'VHARI'=>$hari,
            'VTGL_KELUAR'=>($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'',
            'VJAM_KELUAR'=>substr($rs->fields['discharge_date'],11,8),
            'VDOCTOR_ID'=>'',
            'VNM_TERIMA'=>'',
            'VNM_RAWAT'=>'',
            'VKOMPILASI'=>'',
            ));


        $this->tpl = $tpl;
    }/*}}}*/

    function patient_list_ops_actadd_r2pp($base)/*{{{*/
    {
      //cek
      $regpid = $this->get_var('regpid');
      if (!$regpid)
      {
        $this->errormsg = $base->getLang('kesalahan: Tidak ada nomor registrasi');
        return $this->patient_list_ops_add_r2pp($base);
      }
      $rrppid = $this->get_var('rrppid');
      //if ($rrppid == '') $rrppid = -1;
      
      $pid = $this->get_var('pid');
      
      //cara cepet aje, asal nama input sama ama nama field db
      $record = array();
      foreach ($this->P as $k=>$v)
      {
        $record[$k] = $v;
      }
      
      $record['create_id'] = $_SESSION['userdata']->pid;
      $record['modify_id'] = $_SESSION['userdata']->pid;
      $record['modify_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      $record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
      
      if ($rrppid =='') //add
      {
        $sql = "SELECT * FROM ops_rrpp WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
      }
      else //update
      {
        $sql = "SELECT * FROM ops_rrpp WHERE rrppid=$rrppid";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$record);
      }
      //die($sql); 
      //bila ada error jgn langsung die, tp kembali ke page awal
      $base->kcfg['soft_error'] = true;
      $rs = $base->dbquery($sql);
      if (!$rs)
      {
        $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
        if ($rrppid == '')
          return $this->patient_list_ops_add_r2pp($base);
        else            
          return $this->patient_list_ops_edit_r2pp($base);
      }
      
      if ($rrppid =='')
      {
        $sql = "select currval('ops_rrpp_rrppid_seq')";
        $newpid = $base->dbGetOne($sql);
        $this->Q['rrppid'] = $newpid;
      }
      else
      {
        $this->Q['rrppid'] = $rrppid;
      }
      $base->kcfg['soft_error'] = false;
      
      //return $this->patient_list_ops_r2pp($base);
      return $this->sub_patient_rep_rrpp($base);
    }/*}}}*/

    function patient_list_ops_view_r2pp($base)/*{{{*/
    {
        $this->sub_patient_rep_rrpp($base);
    }/*}}}*/

	function patient_list_ops_delete_catper_kundok($base)
	{
		$rowid = $this->get_var('rowid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$is_kun = $this->get_var('is_kunjungan');
		$is_discharged = $base->dbGetOne("select is_discharged from regpatient where regpid=".$regpid);
		if($is_discharged == 't')
		{
			if($is_kun == 'f')
				$sql = "UPDATE ops_catper SET catatan=NULL WHERE catperid=".$rowid;
			if($is_kun == 't')
				$sql = "UPDATE kunjungan_dokter SET diagnosa=NULL WHERE kdid=".$rowid;
			$ok  = $base->dbQuery($sql);
		}
		else
		{
			if($is_kun == 'f')
				$sql = "DELETE FROM ops_catper WHERE catperid=".$rowid;
			if($is_kun == 't')
				$sql = "DELETE FROM kunjungan_dokter WHERE kdid=".$rowid;
			$ok  = $base->dbQuery($sql);
		}
		if(!$ok)
		{
			echo "<script language='javascript'>window.alert('Penghapusan/Update Gagal');</script>";
		}
		die("<script language='javascript'>window.location.replace('?mod=patient_ops&cmd=select_catper&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}

  //==============catatan perkembangan rawat inap============

  function patient_list_ops_select_catper($base)/*{{{*/
  {
        $regpid = @intval($this->get_var('regpid'));
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_form_catper_window.html');
        $tpl->defineDynamicBlock(array('row'));
        $pid=intval($this->get_var('pid'));


        // disable page input
        $dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=$pid AND reg_status='dead'");
        if (!$dead)
        {
            if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
             {
                    $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
             }
            elseif($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid")=='2')
            {
              $tpl->assign('DISABLE','onload="return disable_form_confirm(document.all);"');
            }
            else
            {
                    $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
             }
        }
        else
        {
            $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
        }

    $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
    $rs = $base->dbquery($sql);

    $sql9 = "SELECT
            a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
            a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
            d.class_name, e.bed_nr,e.bed_prefix,
            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
            (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
            b.regpid='{$regpid}' AND
            b.parent_regpid IS NULL AND
            a.pid=b.pid AND
            b.current_bed_nr=e.hbid AND
            e.hrid=c.hrid AND
            c.hcid=d.hcid";
    //$rs9 = $base->dbquery($sql9);

    $tpl->assign(array(
                'TITLE'=>$base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
                'TANGGAL'=> $base->getLang('Tanggal'),
                'WAKTU'=> $base->getLang('Waktu'),
                'CATATAN_DOKTER'=> $base->getLang('Catatan Dokter'),
                'CATATAN_PERAWAT'=> $base->getLang('Catatan Perawat'),
                'CATATAN_DOKTER_S'=> $base->getLang('Catatan Dokter S'),
                'CATATAN_PERAWAT_S'=> $base->getLang('Catatan Perawat S'),
                'CATATAN_DOKTER_O'=> $base->getLang('Catatan Dokter O'),
                'CATATAN_PERAWAT_O'=> $base->getLang('Catatan Perawat O'),
                'CATATAN_DOKTER_A'=> $base->getLang('Catatan Dokter A'),
                'CATATAN_PERAWAT_A'=> $base->getLang('Catatan Perawat A'),
                'CATATAN_DOKTER_P'=> $base->getLang('Catatan Dokter P'),
                'CATATAN_PERAWAT_P'=> $base->getLang('Catatan Perawat P'),
                'DOKTER'=>$base->getLang('Dokter'),
                'PERAWAT'=> $base->getLang('Perawat'),
                'USE'=> $base->getLang('Gunakan Tanda Ini'),
                'TUTUP'=> $base->getLang('Tutup'),
                'SAVE'=> $base->getLang('Simpan'),
                'SID'=> MYSID
                ));

    $tpl->assign(array(
                                'VNOREG' => $this->get_admit_id($rs->fields('regpid')),
                                'NAME_REAL' => $rs->fields('name_real'),
                                'NAME_FAMILY' => $rs->fields['name_marga'],
                                'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
                                'KELAS' => $rs->fields['roomprefix'],
                                'RUANG' => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
                                'BED' => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
                                //'RUANG' => $rs9->fields['room_prefix'] ." ". $rs9->fields['room_nr'],
                                //'BED' => $rs9->fields['bed_prefix'] . " " . $rs9->fields['bed_nr'],
                                'DATENOW' => date('d/m/Y',time()),
                                'TIMENOW' => date('H:i'),
                                'REGPID' => $rs->fields['regpid'],
                                'PID' => $rs->fields['pid']
                             ));




        //2005_03_04: tampilkan catatan dokter terakhir sebelum pasien masuk rawin
        // dalam waktu 1x24 jam
        $sql = "SELECT DATE(reg_date) FROM regpatient WHERE regpid=$regpid";
        $tgl_regpid = $base->dbGetOne($sql);
        $sql = "SELECT MAX(regpid) FROM regpatient WHERE regpid <> $regpid AND pid=$pid AND DATE(reg_date)='$tgl_regpid'";
        $cek_regpid = intval($base->dbGetOne($sql));
        $has_row = false;
        if ($cek_regpid > 0)
        {
          $datas = $this->_getAllDiagnosa($base,$cek_regpid);
          foreach ($datas as $k=>$v)
          {
          $has_row = true;
            $data = $v['data'];
            $sql = "SELECT nama FROM list_dokter_perawat WHERE pid=".intval($data['doctor_id']);
            $dokter = $base->dbGetOne($sql);
            $sql = "SELECT name_short FROM department WHERE did=(SELECT current_dept_nr FROM regpatient WHERE regpid=$cek_regpid)";
            $dept = $base->dbGetOne($sql);
            $bag_perawat = '';
            $tpl->assignDynamic('row', array(
              'DATE' => $d->dbtstamp2string($data['tanggal']),
              'TIME' => $data['jam'],
              'VPERAWAT' => '',
              'VCATATAN_PERAWAT' => '',
              'VDOKTER' => $dokter,
              'VCATATAN_DOKTER' => "(catatan dari $dept)<br>".nl2br($data['diagnosa']),
              'VPERAWAT2' => '',
              'VCATATAN_PERAWAT2' =>'',
              'VDOKTER2' => '',
              'VCATATAN_DOKTER2' => '',
              'BATAS'=>'',
              'BATAS2'=>'',
              'ENTRY'  =>$base->getLang('Entry To System By :'),
              'VENTRY' =>$data['entry_by'],
            ));
            $tpl->parseConcatDynamic('row');

          }

        }

	// BUAT ADMIN ONLY
	#  ddn @ 31_mar_05 @ sariasih
	if($_SESSION['userdata']->is_admin == 't')
	{
/*    	$sql2 = "SELECT notes||'<br><input type=\"button\" class=\"buttons\" value=\"Hapus\" onClick=\"if(window.confirm(\'Hapus ?\')){window.location.replace(\'?mod=patient_ops&cmd=delete_catper_kundok&is_kunjungan='||CASE WHEN is_kunjungan=TRUE THEN 't' ELSE 'f' END||'&rowid='||rowid||'&regpid='||regpid||'&pid=".$pid."'||'\');}\">' AS notes,
				 regpid,pid,is_catatan,nama,tgl,rowid,is_kunjungan,bag_perawat,input_by 
				 FROM v_visite WHERE regpid=$regpid ORDER BY tgl";//echo $sql2."<br>";
*/				 
    	$sql2 = "SELECT notes||'<br><input type=\"button\" class=\"buttons\" value=\"Hapus\" onClick=\"if(window.confirm(\''||CASE WHEN(SELECT is_discharged FROM regpatient WHERE regpid={$regpid})='t' THEN 'SOAP tidak dapat dihapus tapi akan dikosongkan, Lanjutkan ?' ELSE 'Hapus SOAP ?' END||'\')){window.location.replace(\'?mod=patient_ops&cmd=delete_catper_kundok&is_kunjungan='||CASE WHEN is_kunjungan=TRUE THEN 't' ELSE 'f' END||'&rowid='||rowid||'&regpid='||regpid||'&pid=".$pid."'||'\');}\">' AS notes,
				 regpid,pid,is_catatan,nama,tgl,rowid,is_kunjungan,bag_perawat,input_by 
				 FROM v_visite WHERE regpid=$regpid ORDER BY tgl";//echo $sql2;				 
				 
	}
	else
	{
		$sql2 = "SELECT * FROM v_visite WHERE regpid=$regpid ORDER BY tgl";
	}	
    $rs2 = $base->dbquery($sql2);
    if ($rs2->EOF && !$has_row)  
    {
        $tpl->assign('row','');
    }


    $ocek = array();
    while (!$rs2->EOF)
    {
      //bagian keperawatan
      $bag_perawat = '';
      if ($rs2->fields['bag_perawat'] != '')
      {
        $bag_perawat = " (" . $rs2->fields['bag_perawat'] . ")";
      }

            $lewat=FALSE;
            $kunjungan=$rs2->fields['is_kunjungan'];
            $cur = $rs2->CurrentRow();
            $rowid1=$rs2->fields['rowid'];
            $tempdate1=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam1=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan1 = $rs2->fields['is_kunjungan'];
            $tempnote1 = $rs2->fields['notes'];
            if ($tempkunjungan1=='f')
            {
                $tempperawat1=$rs2->fields['nama'];
                $tempcek1 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter1=$rs2->fields['nama'];
        $entry1=$base->getLang('Entry To System By :');
        $ventry1=$rs2->fields['input_by'];

            }
            $cur+=1;
            $rs2->Move($cur);
            $rowid2=$rs2->fields['rowid'];
            $tempdate2=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam2=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan2 = $rs2->fields['is_kunjungan'];
            $tempnote2 = $rs2->fields['notes'];
            if ($tempkunjungan2=='f')
            {
                $tempperawat2=$rs2->fields['nama'];
                $tempcek2 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter2=$rs2->fields['nama'];
        $entry2=$base->getLang('Entry To System by :');
        $ventry2=$rs2->fields['input_by'];
            }



            if (($tempdate1==$tempdate2)&&($tempjam1==$tempjam2))
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $tempdate1,
                        'TIME' => $tempjam1
                                    ));

                if (($tempkunjungan1=='f')&&($tempkunjungan2=='t'))
                {

($rs2->fields['is_catatan']=='t')?($notes='<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">'.$tempnote1):($notes=$tempnote1);
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' =>$tempperawat1 . $bag_perawat,
                        'VCATATAN_PERAWAT' => nl2br($notes),
                        'VDOKTER' => $tempdokter2,
                        'VCATATAN_DOKTER' => nl2br($tempnote2),
            'ENTRY'  =>$entry2,
            'VENTRY' =>$ventry2,
                        ));
                        $lewat=TRUE;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='f'))
                {
                        ($rs2->fields['is_catatan']=='t')?($notes='<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">'.$tempnote2):($notes=$tempnote2);
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => $tempperawat2 . $bag_perawat,
                        'VCATATAN_PERAWAT' => nl2br($notes),
                        'VDOKTER' => $tempdokter1,
                        'VCATATAN_DOKTER' => nl2br($tempnote1),
            'ENTRY'  =>$entry1,
            'VENTRY' =>$ventry1,
                                ));
                        $lewat=TRUE;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='t')&&($rowid1!=$rowid2))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => $tempdokter1.'<br>'.$tempdokter2,
                        'VCATATAN_DOKTER' => nl2br($tempnote1).'<br>'.nl2br($tempnote2),
            'ENTRY'  =>$entry1.'<br>'.$entry2,
            'VENTRY' =>$ventry1.'<br>'.$ventry2,
                        ));
                        $lewat=TRUE;
                }
                elseif (($tempkunjungan1=='f')&&($tempkunjungan2=='f')&&($rowid1!=$rowid2))
                {
                    if ($tempcek1=='t') $tempnote1='<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">'.$tempnote1;
                    if ($tempcek2=='t') $tempnote2='<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">'.$tempnote2;
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => $tempperawat1.'<br>'.$tempperawat2,
                        'VCATATAN_PERAWAT' => nl2br($tempnote1).'<br>'.nl2br($tempnote2),
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' =>''
                        ));
                    $lewat=TRUE;
                }
                else
                {
                    $cur-=1;
                    $rs2->Move($cur);
                }
            }
            else
            {
                $cur-=1;
                $rs2->Move($cur);
            }

            IF (($kunjungan=='f')&&(!$lewat))
            {
                ($rs2->fields['is_catatan']=='t')?($notes='<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">'.$rs2->fields['notes']):($notes=$rs2->fields['notes']);
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => $rs2->fields['nama']  . $bag_perawat,
                        'VCATATAN_PERAWAT' => nl2br($notes),
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' => '',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' =>'',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
            'ENTRY'  =>'',
            'VENTRY' =>'',
                        ));
            }
            ELSEIF (!$lewat)
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => $rs2->fields['nama'],
                        'VCATATAN_DOKTER' => nl2br($rs2->fields['notes']),
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' =>'',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
            'ENTRY'  =>$base->getLang('Entry To System By :'),
            'VENTRY' =>$rs2->fields['input_by'],
                        ));
            }
                $tpl->parseConcatDynamic('row');
                $rs2->MoveNext();

                //$x++;
                //if ($x>= 6) {$this->tpl = $tpl;return;}

          if (($ocek['tgl'] != '') && ($ocek['tgl'] == $rs2->fields['tgl']) && ($ocek['rowid'] == $rs2->fields['rowid']) && ($ocek['is_kunjungan'] == $rs2->fields['is_kunjungan']))
            {
                $rs2->moveNext();
                continue;
            }
            else
            {
                $ocek['tgl'] = $rs2->fields['tgl'];
                $ocek['rowid'] = $rs2->fields['rowid'];
                $ocek['is_kunjungan'] = $rs2->fields['is_kunjungan'];
            }

    }

    //select dokter
    if($doc_id =='') $doc_id = $_SESSION['userdata']->pid;
    $sql = ("select nama,pid from list_dokter order by nama");
    $rs_dok =$base->dbquery($sql);
    $tpl->assign('VDOC',$rs_dok->getmenu2('doc_id',$doc_id,true,false,0,'class="textbox"'));

    // select perawat
    if($per_id =='') $per_id = $_SESSION['userdata']->pid;
    $sql = ("SELECT z.name_real||' '||z.name_marga||' '||y.ir_code AS perawat,z.pid FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid");
    $rs_nurse =$base->dbquery($sql);
    $tpl->assign('VNURSE',$rs_nurse->getmenu2('perawat_id',$per_id,true,false,0,'class="textbox"'));

    /*
$sql1="SELECT z.pid,z.name_real||' '||z.name_marga||' '||y.ir_code AS perawat FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid";
    $rs1=$base->dbquery($sql1);
    if ($rs1->EOF)
    {
        $tpl->assign('row1','');
    }
    while (!$rs1->EOF)
    {
        if ($rs1->fields['pid']==$_SESSION['userdata']->pid)
        {
            $tpl->assignDynamic('row1',array(
                'SEL1'=> ' SELECTED'
                ));
        }
        else
        {
            $tpl->assignDynamic('row1',array(
                'SEL1'=> ''
                ));
        }
        $tpl->assignDynamic('row1',array(
            'NURSE'=>$rs1->fields['perawat'],
            'VPERAWAT_ID'=>$rs1->fields['pid']
        ));
        $tpl->parseConcatDynamic('row1');
        $rs1->MoveNext();
    }

    $sql7="SELECT z.pid,y.short_id||'. '||z.name_real||' '||y.ir_code AS doctor FROM person z,emp y WHERE z.is_doctor='t' AND z.pid=y.pid";
    $rs7=$base->dbquery($sql7);

    if ($rs7->EOF)
    {
        $tpl->assign('row7','');
    }
    while (!$rs7->EOF)
    {
        if ($rs7->fields['pid']==$_SESSION['userdata']->pid)
        {
            $tpl->assignDynamic('row7',array(
                'SEL'=> ' SELECTED'
                ));
        }
        else
        {
            $tpl->assignDynamic('row7',array(
                'SEL'=> ''
                ));
        }
        $tpl->assignDynamic('row7',array(
            'DOCTER'=>$rs7->fields['doctor'],
            'VDOC_ID'=>$rs7->fields['pid']
        ));
        $tpl->parseConcatDynamic('row7');
        $rs7->MoveNext();
    }

    */

    $this->tpl = $tpl;
    return;
  }/*}}}*/

    function sub_patient_catper_add($base)/*{{{*/
    {
        $pid=$this->get_var('pid');
        $regpid=$this->get_var('regpid');
        $jam=$this->get_var('waktu');
        $tanggal=$this->get_var('tanggal');
        $cat_dok="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=20><b>S : </b></td><td>".$this->P['cat_dokter_s']."</td></tr><tr><td valign=top width=20><b>O : </b></td><td>".$this->P['cat_dokter_o']."</td></tr><tr><td valign=top width=20><b>A : </b></td><td>".$this->P['cat_dokter_a']."</td></tr><tr><td valign=top width=20><b>P : </b></td><td>".$this->P['cat_dokter_p']."</td></tr></table>";
    $bag_perawat = $this->get_var('bag_perawat');

        //$cat_dokter_s="<b>S : </b>".$this->get_var('cat_dokter_s')."<br>";
        //$cat_dokter_o="<b>O : </b>".$this->get_var('cat_dokter_o')."<br>";
        //$cat_dokter_a="<b>A : </b>".$this->get_var('cat_dokter_a')."<br>";
        //$cat_dokter_p="<b>P : </b>".$this->get_var('cat_dokter_p')."<br>";

        $cat_per="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=20><b>S : </b></td><td>".$this->P['cat_perawat_s']."</td></tr><tr><td valign=top width=20><b>O : </b></td><td>".$this->P['cat_perawat_o']."</td></tr><tr><td valign=top width=20><b>A : </b></td><td>".$this->P['cat_perawat_a']."</td></tr><tr><td valign=top width=20><b>P : </b></td><td>".$this->P['cat_perawat_p']."</td></tr></table>";

        //$cat_perawat_s="<b>S : </b>".$this->get_var('cat_perawat_s')."<br>";
        //$cat_perawat_o="<b>O : </b>".$this->get_var('cat_perawat_o')."<br>";
        //$cat_perawat_a="<b>A : </b>".$this->get_var('cat_perawat_a')."<br>";
        //$cat_perawat_p="<b>P : </b>".$this->get_var('cat_perawat_p')."<br>";

        $doc_id=@intval($this->get_var('doc_id'));
        $perawat=$this->get_var('perawat_id');
        $is_cat=$this->get_var('is_catatan');
        if (!$is_cat) $is_cat='f';
        $create_id=$_SESSION['userdata']->pid;
        $hcid=$this->get_var('hcid');
        $tgl_kunj = substr($tanggal,6,4).'-'.substr($tanggal,3,2).'-'.substr($tanggal,0,2).' '.$jam.':00';

        //$cat_dok = $cat_dokter_s.$cat_dokter_o.$cat_dokter_a.$cat_dokter_p;
        //$cat_per = $cat_perawat_s.$cat_perawat_o.$cat_perawat_a.$cat_perawat_p;


        $sql="SELECT a.hcid FROM hotel_class a,hotel_room b,hotel_bed c,regpatient d WHERE (d.regpid=$regpid AND d.current_bed_nr=c.hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
        $rs = $base->dbquery($sql);
        $hcid = $rs->fields['hcid'];

        if($this->P['Submit'] !='' && $doc_id !='')
        {
            // insert kunjungan dokter
            $sql1="INSERT INTO kunjungan_dokter(pid,regpid,diagnosa,tgl_kunjungan,modify_id,create_id,hcid) VALUES ('{$doc_id}','{$regpid}','{$cat_dok}','{$tgl_kunj}','{$create_id}','{$create_id}','{$hcid}')";
            $rs1 = $base->dbquery($sql1);
        }


        if($this->P['Submit'] !='' && $perawat !='')
        {
            // insert ops_catper
            $sql2="INSERT INTO ops_catper(regpid,pid,catatan,jam,tanggal,is_catatan,bag_perawat) VALUES ('{$regpid}','{$perawat}','{$cat_per}','{$jam}','{$tanggal}','{$is_cat}','$bag_perawat')";
            $rs2 = $base->dbquery($sql2);
        }

        $this->patient_list_ops_select_catper($base);
    /*  die("<script language=\"javascript\">window.location.replace('?mod=patient_ops&cmd=select_catper&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");*/
    }/*}}}*/

    function sub_print_catper($base)/*{{{*/
    {
        $regpid = $this->get_var('regpid');
        $d = new dateparse;
        $tpl = $base->_get_tpl('catper_print.html');
        $tpl->defineDynamicBlock('row');
        $pid=$this->get_var('pid');

        $sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
        $rs = $base->dbquery($sql);

    $sql9 = "SELECT
            a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
            a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
            d.class_name, e.bed_nr,e.bed_prefix,
            (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
            (SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
            b.regpid='{$regpid}' AND
            b.parent_regpid IS NULL AND
            a.pid=b.pid AND
            b.current_bed_nr=e.hbid AND
            e.hrid=c.hrid AND
            c.hcid=d.hcid
            ";
    //$rs9 = $base->dbquery($sql9);

    $tpl->assign(array (
                            'TITLE_CAT' => $base->getLang('CATATAN PERKEMBANGAN'),
                            'TITLE'=> $base->getLang('CATATAN PERKEMBANGAN'),
                            'NRM'=> $base->getLang('No. Rekam Medis'),
                            'NPASIEN'=> $base->getLang('Nama Pasien'),
                            'SEX'=> $base->getLang('Jenis Kelamin'),
                            'UMUR'=>$base->getLang('Umur'),
                                'RUANG' => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
                                'BED' => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
                            'TGL_MSK'=>$base->getLang('Tanggal Masuk'),
                            'TGL'=>$base->getLang('Tanggal'),
                            'DOKTER'=>$base->getLang('Dokter'),
                            'PERAWAT'=>$base->getLang('Perawat'),
                            ));

        $sql= "SELECT *,AGE(cast(cast(date_birth as text) as timestamp)) as umurp FROM person WHERE pid=$pid";
        $rs=$base->dbquery($sql);
        $umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umurp']))));
        $sqldate="SELECT reg_date from regpatient WHERE pid=$pid";
        $rsdate=$base->dbquery($sqldate);
        $tpl->assign(array(
                            'VNORM' => $this->get_medical_record_id($this->get_var('pid')),
                            'VNPASIEN'=> $rs->fields('name_real').' '.$rs->fields('name_marga'),
                            'VSEX'    => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
                            'VUMUR'=> $umur,
                            'VTGL_MSK'=> substr($rsdate->fields['reg_date'],0,10)
                          ));

    $sql2 = "SELECT * FROM v_visite WHERE regpid=$regpid ORDER BY tgl";
    $rs2 = $base->dbquery($sql2);
    $count_row= $rs2->RecordCount();
    if ($rs2->EOF)  {
        $tpl->assign('row','');
    }
    $NO=1;$i=1;
    while (!$rs2->EOF)
    {
            $lewat=FALSE;
            $kunjungan=$rs2->fields['is_kunjungan'];
            $cur = $rs2->CurrentRow();
            $rowid1=$rs2->fields['rowid'];
            $tempdate1=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam1=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan1 = $rs2->fields['is_kunjungan'];
            $tempnote1 = $rs2->fields['notes'];
            $entry1=$base->getLang('Entry To System By :');
      $ventry1=$rs2->fields['input_by'];

            if ($tempkunjungan1=='f')
            {
                $tempperawat1=$rs2->fields['nama'];
                $tempcek1 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter1=$rs2->fields['nama'];
                $entry1=$base->getLang('Entry To System By :');
        $ventry1=$rs2->fields['input_by'];
            }
            $cur+=1;
            $rs2->Move($cur);
            $rowid2=$rs2->fields['rowid'];
            $tempdate2=$d->dbtstamp2string($rs2->fields['tgl']);
            $tempjam2=substr($rs2->fields['tgl'],11,5);
            $tempkunjungan2 = $rs2->fields['is_kunjungan'];
            $tempnote2 = $rs2->fields['notes'];
            $entry2=$base->getLang('Entry To System by :');
      $ventry2=$rs2->fields['input_by'];
            if ($tempkunjungan2=='f')
            {
                $tempperawat2=$rs2->fields['nama'];
                $tempcek2 =$rs2->fields['is_catatan'];
            }
            else
            {
                $tempdokter2=$rs2->fields['nama'];
                $entry2=$base->getLang('Entry To System By :');
        $ventry2=$rs2->fields['input_by'];

            }

            if (($tempdate1==$tempdate2)&&($tempjam1==$tempjam2))
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $tempdate1,
                        'TIME' => $tempjam1
                                    ));
                if (($tempkunjungan1=='f')&&($tempkunjungan2=='t'))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '<br>&nbsp;'.$tempperawat1.'</td></tr>',
                        'VCATATAN_PERAWAT' =>'<tr><td width="100%">'.nl2br($tempnote1).'<br>',
                        'VDOKTER' => '<br>&nbsp;'.$tempdokter2.'</td></tr>',
                        'VCATATAN_DOKTER' =>'<tr><td width="100%">'.nl2br($tempnote2).'<br>',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry2,
            'VENTRY' =>$ventry2,
                        ));
                        $lewat=TRUE;
                        $NO++;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='f'))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '<br>&nbsp;'.$tempperawat2.'</td></tr>',
                        'VCATATAN_PERAWAT' =>'<tr><td width="100%">'.nl2br($tempnote2).'<br>',
                        'VDOKTER' => '<br>&nbsp;'.$tempdokter1.'</td></tr>',
                        'VCATATAN_DOKTER' =>'<tr><td width="100%">'.nl2br($tempnote1).'<br>',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry1,
            'VENTRY' =>$ventry1,
                                ));
                        $lewat=TRUE;
                        $NO++;
                }
                elseif (($tempkunjungan1=='t')&&($tempkunjungan2=='t')&&($rowid1!=$rowid2))
                {
                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => '<br>&nbsp;'.$tempdokter1.'</td></tr>',
                        'VCATATAN_DOKTER' =>'<tr><td width="100%">'.nl2br($tempnote1).'<br>',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '<br>&nbsp;'.$tempdokter2.'</td></tr>',
                        'VCATATAN_DOKTER2' =>'<tr><td width="100%">'.nl2br($tempnote2).'<br>',
                        'BATAS'=>'<tr><td><hr></td></tr>',
                        'BATAS2'=>'',
                        'ENTRY'  =>$entry1.'<br>'.$entry2,
            'VENTRY' =>$ventry1.'<br>'.$ventry2,
                        ));
                        $lewat=TRUE;
                        $NO++;
                }
                elseif (($tempkunjungan1=='f')&&($tempkunjungan2=='f')&&($rowid1!=$rowid2))
                {

                    $tpl->assignDynamic('row', array(
                        'VPERAWAT' => '<br>&nbsp;'.$tempperawat1.'</td></tr>',
                        'VCATATAN_PERAWAT' =>'<tr><td width="100%">'.nl2br($tempnote1).'<br>',
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' =>'',
                        'VPERAWAT2' => '<br>&nbsp;'.$tempperawat2.'</td></tr>',
                        'VCATATAN_PERAWAT2' =>'<tr><td width="100%">'.nl2br($tempnote2).'<br>',
                        'VDOKTER2' =>'',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'<tr><td><hr></td></tr>',
                        'ENTRY'  =>'',
            'VENTRY' =>'',
                        ));
                    $lewat=TRUE;
                    $NO++;
                }
                else
                {
                    $cur-=1;
                    $rs2->Move($cur);
                }
            }
            else
            {
                $cur-=1;
                $rs2->Move($cur);
            }

            IF (($kunjungan=='f')&&(!$lewat))
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => '<br>&nbsp;'.$rs2->fields['nama'].'</td></tr>',
                        'VCATATAN_PERAWAT' => '<tr><td width="100%">&nbsp;'.nl2br($rs2->fields['notes']).'<br>',
                        'VDOKTER' => '',
                        'VCATATAN_DOKTER' => '',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>'',
            'VENTRY' =>'',
                        ));
                        $NO++;
            }
            ELSEIF (!$lewat)
            {
                $tpl->assignDynamic('row', array(
                        'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
                        'TIME' => substr($rs2->fields['tgl'],11,5),
                        'VPERAWAT' => '',
                        'VCATATAN_PERAWAT' => '',
                        'VDOKTER' => '<br>&nbsp;'.$rs2->fields['nama'].'</td></tr>',
                        'VCATATAN_DOKTER' => '<tr><td width="100%">&nbsp;'.nl2br($rs2->fields['notes']).'<br>',
                        'VPERAWAT2' => '',
                        'VCATATAN_PERAWAT2' => '',
                        'VDOKTER2' => '',
                        'VCATATAN_DOKTER2' => '',
                        'BATAS'=>'',
                        'BATAS2'=>'',
                        'ENTRY'  =>$base->getLang('Entry To System By :'),
            'VENTRY' =>$rs2->fields['input_by'],
                        ));
                        $NO++;
            }
            $last_regpid=$rs->fields['regpid'];
            if ($NO==2)
            {
                $tpl->assignDynamic('row','CSSTYPE','TDBorder');
            }
            elseif ($count_row==$i)
            {
                $tpl->assignDynamic('row','CSSTYPE','TDBorder');
            }
            else
            {
                $cur=$rs2->CurrentRow();
                $cur++;
                $rs2->Move($cur);
                if ($last_regpid==$rs2->fields['regpid']) $tpl->assignDynamic('row','CSSTYPE','border_1');
                else $tpl->assignDynamic('row','CSSTYPE','TDBorder');
                $cur--;
                $rs2->Move($cur);
            }
                $tpl->parseConcatDynamic('row');
                $rs2->MoveNext();
                $i++;
    }
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_patient_subspecialist($base, $err='', $tit='') /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_subspecialist.html');
		$regpid = $this->get_var('regpid');
		$is_subsp = $base->dbGetOne("select is_subspecialist from regpatient where regpid='$regpid'");
		
		$tpl->assign(array(
			'REGPID'	=> $regpid,
			'PID'		=> $this->get_var('pid'),
			'ERRMSG'	=> ($err!='')?$err:'&nbsp;',
			'STAT'		=> 'Status Konsul',
			'VSTAT'		=> ($is_subsp=='f')?'Biasa':'Sub Specialist',
			'TITLE'		=> ($is_subsp=='f')?'Aksi ini akan mengubah pasien ke Konsul SubSpesialist':'Aksi ini akan mengubah pasien ke Konsul biasa',
			'ENTER'		=> $base->getLang('Password Otorisasi'),
			'SUBMIT'	=> 'Submit',
			'CLOSE'		=> 'Close',
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_patient_subspecialist_act($base) /*{{{*/
	{
		$log_id = $_SESSION['userdata']->login_id;
		$regpid = $this->get_var('regpid');
		$pass = $this->get_var('pass');
		$sql = "select login_pass from web_users where login_id='$log_id'";
		$old_pass = $base->dbGetOne($sql);
		if(md5($pass) == $old_pass)
		{
			$is_subsp = $base->dbGetOne("select is_subspecialist from regpatient where regpid='$regpid'");
			//die($is_subsp);
			$data['is_subspecialist'] = ($is_subsp=='f')?'t':'f';
			$sql = "select is_subspecialist from regpatient where regpid='".$regpid."'";
			$rs  = $base->dbquery($sql);
			$sqlu= $base->db->getUpdateSql($rs,$data);
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = $base->dbQuery($sqlu);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				//die('gagal');
			}
			else
			{
				$base->db->commitTrans();
			}
			$base->kcfg['soft_error'] = false;
			die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		}
		else
		{
			$this->sub_patient_subspecialist($base, $err='Password Masih Salah');
		}
		
	} /*}}}*/

    // {{{ sub_patient_change_bill_status()

    function sub_patient_change_bill_status(&$base)
    {
		$regpid = $this->get_var('regpid', '');
        $errmsg = '';
		if(!empty($regpid))
		{
			$prev_bill_stat = $base->dbGetOne($sq="select bill_status from regpatient where regpid='$regpid'");
		}
			//if dihandap didisabeul ku sayah & tutupna oge
			//if (isset($this->P['doAuth'])) {
            if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) {
                if (!empty($regpid)) {
					$new_bill_stat[0] = 1;
					$new_bill_stat[1] = 0;
					$new_bill_stat[2] = 1;
                    $base->dbQuery('UPDATE regpatient SET bill_status = '.$new_bill_stat[$prev_bill_stat].' ,validator_id='.$_SESSION['userdata']->pid.' '.
                                   'WHERE regpid = ' . $regpid);
                }
                die('<script language="javascript" type="text/javascript">'.
                    'if (window.opener) {' .
                        'window.opener.location.replace(window.opener.location);' .
                    '}'.
                    'window.close();'.
                    '</script>');
            } else {
                $errmsg = 'Password salah';
            }
			//}
		
		switch($prev_bill_stat)
		{
			case 0 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien siap pulang</b>');break;
			case 1 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien belum siap pulang</b>');break;
			case 2 : $alertmsg= $base->getLang('Status tagihan pasien akan dirubah menjadi <b>pasien siap pulang <br>(tagihan belum di konfirmasi)</b>');break;
			default : $alertmsg= $base->getLang('Status tagihan pasien akan diubah');
		}

        $this->tpl =& $base->_get_tpl('form_auth.html');
        $this->tpl->assign(array(
            'ERRMSG'    => $errmsg,
            'ACTION'    => '?' . $_SERVER['QUERY_STRING'],
            'ALERTMSG'  => $alertmsg,
            'TITLE'     => $base->getLang('Otorisasi'),
            'PASSWD'    => $base->getLang('Password'),
            'LOGIN'     => $base->getLang('OK'),
            'CLOSE'     => $base->getLang('Batal')
        ));
    }

    // }}}
	
    function _fill_static_patient_admit($base,&$tpl)/*{{{*/
    {
    $tpl->assign(array(
        'SID'   => MYSID,
        'NOREG'    =>   $base->getLang('No. Registrasi'),
        'TGLREG'    =>   $base->getLang('Tgl. Registrasi'),
        'NORM'    =>   $base->getLang('No. Rekam medis'),
        'NAMA_PASIEN'    =>   $base->getLang('Nama Pasien'),
        'NAMA_KELUARGA'    =>   $base->getLang('Nama Keluarga '),
        'BIRTH'    =>   $base->getLang('Tgl. Lahir'),
        'JK'    =>   $base->getLang('Jenis Kelamin'),
        'ALAMAT_RUMAH'    =>   $base->getLang('Alamat Rumah'),
        'KELAS'   => $base->getLang('Kelas'),
        'NAMA_DOKTER'   => $base->getLang('Dokter Praktek'),
        'SESI_PERIKSA'   => $base->getLang('Waktu Praktek'),
                'KLINIK_/_DEPARTMENT' => $base->getLang('Klinik / Unit Tujuan'),
        'KAMAR_/_RUANG'   => $base->getLang('Kamar / Ruang'),
        'NO._TEMPAT_TIDUR'   => $base->getLang('No. Tempat Tidur'),
        'NAMA_DOKTER'=> $base->getLang('Dokter Pemeriksa'),
        'DOCTOR'=> $base->getLang('Dokter Pemeriksa'),
        'DEPT'  => 'Poly / Unit Layanan',
        'DIAGNOSA_AWAL'   => $base->getLang('Diagnosa Awal'),
        'DIRUJUK_OLEH'   => $base->getLang('Dirujuk Oleh'),
		'POLI'			 => $base->getLang('Poli'),
        'TERAPI'   => $base->getLang('Terapi'),
        'CATATAN_RUJUKAN'   => $base->getLang('Diagnosa Awal'),
                'PROSEDURE_MSK'=>$base->getLang('Prosedur Masuk RS'),
        'TIPE_PEMBAYARAN'   => $base->getLang('Tipe Pembayaran'),
        'ASURANSI'   => $base->getLang('Asuransi'),
        'PERUSAHAAN'   => $base->getLang('Perusahaan'),
        'BAYAR_CASH'   => $base->getLang('Bayar Cash'),
        'PERUSAHAAN_/_ASURANSI'   => $base->getLang('Perusahaan / Asuransi'),
        'PETUGAS_REGISTRASI'   => $base->getLang('Registrasi Oleh'),
        'SAVE'   => $base->getLang('Simpan'),
        'BATAL'   => $base->getLang('Batal'),
        'TUTUP'   => $base->getLang('Tutup'),
        'PENJAMIN' => $base->getLang('Penjamin'),
        'PENJAMIN_A'=>$base->getLang('Perusahaan'),
        'BAGIAN'  =>$base->getLang('Bagian'),
        'GROUP'=>$base->getLang('Group'),
        'NOPEG'=>$base->getLang('No Pegawai'),
        'NAMAPEG'=>$base->getLang('Nama Pegawai'),
        'HUBPEG'=>$base->getLang('Hubungan'),
        'MCU_KOOR'=> $base->getLang('Koordinator Team'),
        'KLS_MIN'=>$base->getLang('Kelas Yang Diminta'),
                    ));
    }/*}}}*/

    /** untuk add admit */
    function _fill_dynamic_patient_admit($base,$upid,$rs,$d,&$tpl)/*{{{*/
    {

        //$dr_luar = array('RSU/RSK/RB','Puskesmas','Dr/Drg','Paramedik','Dukun Terlatih','Kasus Polisi');

      $sql_rujuk = $base->dbquery("select deptname,rdid from referrer_dept order by rdid");
      $slc = $sql_rujuk->getMenu2('id_luar',$this->get_var('id_luar'),false,false,0,'class="textbox"');


        // {{{ insurance_firm combo box
        // @author Firman Wandayandi <firman@php.net>, 2004/09/28 14:26:08
        // edited by rio [Thu Oct  7 12:11:23 WIT 2004] 
        $on_ch ="window.location.replace('?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&reload=yes";
        $on_ch.="&tipe=".$this->get_var('tipe');
        $on_ch.="&did=".$this->get_var('did')."&dsid=".$this->get_var('dsid');//poly
        $on_ch.="&pid={$upid}&ifirm_id='+ifirm_id.options[ifirm_id.selectedIndex].value+'";
		if($upid==0)
		{
			$on_ch.="&nama_bebas='+frm.nama_bebas.value+'&alamat_bebas='+frm.alamat_bebas.value+'";
			$on_ch.="&lahir_bebas_dd='+frm.lahir_bebas_dd.value+'";
			$on_ch.="&lahir_bebas_mm='+frm.lahir_bebas_mm.value+'";
			$on_ch.="&lahir_bebas_yy='+frm.lahir_bebas_yy.value+'";
			$on_ch.="&sex_bebas='+frm.sex_bbs.value+'";
		}
		$on_ch.="&".MYSID."');";

        $res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
            FROM insurance_firm a,firm_type b 
            WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid");
        $cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
        // }}}
        //insurance_firm_member  combo box/*{{{*/
        // @author Ary Andriansyah 2004/10/15 3:45:39
        $dis_jamin='none';
        if($this->get_var('ifirm_id')!='')
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
        }
        /*}}}*/
		
		// jika pid nya 0 berarti pasien 'bebas'  /* dadan */ /*{{{*/
		if($upid==0) 	/* dadan */
		{
			if(!empty($_SESSION['admit_lab']))
			{
				$this->P = $_SESSION['admit_lab'];
			}
		
			$dp = new dateparse;
			$dd = $dp->get_combo_option_date($this->get_var('lahir_bebas_dd'));
			$mm = $dp->get_combo_option_month_long($this->get_var('lahir_bebas_mm'));
			$yy = $dp->get_combo_option_year($this->get_var('lahir_bebas_yy'), date('Y') - 80, date('Y'));
			$vnama_pasien = "<input type='text' name='nama_bebas' value='".$this->get_var('nama_bebas')."' class='textbox'>";		
			$valamat_rumah = "<input type='text' size='45' name='alamat_bebas' value='".$this->get_var('alamat_bebas')."' class='textbox'>";		
			
			$vbirth = '<select name="lahir_bebas_dd" class="textbox"><option value=""></option>'.$dd.'</select>&nbsp;';		
			$vbirth .= '<select name="lahir_bebas_mm" class="textbox"><option value=""></option>'.$mm.'</select>&nbsp;';
			$vbirth .= '<select name="lahir_bebas_yy" class="textbox"><option value=""></option>'.$yy.'</select>';
			
			$gender  = $this->get_var('sex_bebas');
			$check_m = ($gender=='m' || $gender=='')?'checked':'';
			$check_f = ($gender=='f')?'checked':'';
			$gender  = ($gender=='')?'m':$gender;
			$vjk = "<input type=\"radio\" name=\"sex_bebas\" value=\"m\" ".$check_m." onClick=\"frm.sex_bbs.value='m';\">Laki-laki &nbsp;&nbsp;<input type=\"hidden\" name=\"sex_bbs\" value=".$gender.">";
			$vjk .= "<input type=\"radio\" name=\"sex_bebas\" value=\"f\" ".$check_f." onClick=\"frm.sex_bbs.value='f';\">Perempuan	";
		}
		else
		{
			$vnama_pasien = ucwords($rs->fields['name_real']).($rs->fields['name_marga']?" , {$rs->fields['name_marga']}":"");
			$valamat_rumah= $rs->fields['addr_str'];
			$vbirth = $d->isodate2string($rs->fields['date_birth']);
			$vjk = $this->get_sex($rs->fields['sex']);
		}
	/*}}}*/
    //kelas yang d minta  @author Ary Andriansyah
    $sql_kls = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs_kls = $base->dbquery($sql_kls);
    
    $tpl->assign(array(
          'VDISP'		=> ($upid==0)?'none':'',
          'VRJK_LUAR'=>$slc,
          'REGPID'       => '',
          'REGISTRASI'   => $base->getLang('REGISTRASI PASIEN RAWAT INAP'),
          'REGISTRASI_MCU'   => $base->getLang('REGISTRASI PASIEN MEDICAL CHECKUP'),
          'NOTYET'       => $base->getLang('belum tersedia'),
          'VTGLREG'       => $base->getLang('belum tersedia'),
          'PID'          => $upid,
          'VNAMA_PASIEN'=> $vnama_pasien,
          'VNAMA_KELUARGA'    => $rs->fields['name_family'],
          'VBIRTH'    => $vbirth,
          'VJK'    => $vjk,
          'VALAMAT_RUMAH'    => $valamat_rumah,
          'VALM_LUAR'=>$this->P['alm_luar'],
          'VNAMA_LUAR'=>$this->P['nama_luar'],
          'CLNAME'          => $this->P['clname'],
          'SELECT_KELAS'    => '',
          //'SELECT_KELAS'    => $rs2->getMenu2('hcid',$this->P['hcid'],false,false,0,'class="textbox"'),
          'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'   => $base->getLang('Pilih Kamar Rawat'),
          'NOREKMED'     => $this->get_medical_record_id($upid),
          'HBID' => $this->P['hbid'],
          'VBED_NR' => $this->P['bed_nr'],
          'VROOM_NR' => $this->P['room_nr'],
          'VRUJUK' => $this->P['rujuk'],
          'VDIAG' => $this->P['diag'],
          'VASURANSI' => $this->P['asuransi'],
          'VTERAPI' => $this->P['terapi'],
          'VNOTE' => $this->P['catatan'],
          'VPAYA' => ($this->P['pay'] == '1') ? 'checked' : '',
          'VPAYP' => ($this->P['pay'] == '2') ? 'checked' : '',
          'VPAYB' => ($this->P['pay'] == '3') ? 'checked' : '',
          'VPENJAMIN' => $cbo_firm,
          'VPENJAMIN_A'=>$cbo_firm1,
          'VDISJAMIN'=>$dis_jamin,
          'VBAGIAN'  =>$this->get_var('bagian'),
          'VGROUP'=>$this->get_var('subgroup'),
          'VNOPEG'=>$this->get_var('nopeg'),
          'VNAMAPEG'=>$this->get_var('nama_pegawai'),
          'VHUBPEG'=>$this->get_var('hub_pegawai'),
          'VKLS_MIN'=>$rs_kls->getMenu2('req_hcid',$this->get_var('hcid'),false,false,0,'class="textbox"'),
          ));
    }/*}}}*/

    function _get_ops_list_tpl($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('patient_list_ops.html');
        $tpl->defineDynamicBlock(array('row'));

        $regpid = @intval($this->get_var('regpid'));

        //menu
        $med_menu = $this->_get_med_menu($base,$regpid);
        $tpl->assign('MED_MENU',$med_menu,'template');
        $ops_menu = $this->_get_ops_menu($base,$regpid,$rs->fields['is_discharged']);
        $tpl->assign('OPS_MENU',$ops_menu,'template');
        return $tpl;
    }/*}}}*/

}

?>
