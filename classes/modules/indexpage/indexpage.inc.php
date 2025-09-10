<?php
/*
	 classs must have 'tpl' var contains template object
*/

class indexpage extends Modules
{
	var $tpl = "";

	function indexpage(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("indexpage: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("indexpage: no submenu '$submenu' function");
    return $this;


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
    else
    {
        return $this->sub_default($base);
    }
  }/*}}}*/


  function sub_default($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var_blank.html');
    $tpl->assign('one','keuangan');
    $this->tpl =& $tpl;
    return $tpl;
  }/*}}}*/

  function sub_bartop($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('bartop.html');
    $tpl->assign('ONE','');

    $rs_name = $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name_sort'");
    $tpl->assign('rs_name',$rs_name);

    $use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
    $tpl->assign('use_konsol',$use_konsol == 't' ? '' : 'none');

    $is_latihan = $base->dbGetOne("SELECT LOWER(data) FROM configs_rs WHERE confname='app_latihan'");
    $running_text_header = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='running_text_header'");
		$is_use_esign_configs = (!empty($this->S['userdata']->esign_configs)) ? 't' : 'f';

    if($is_latihan=='t')      
      $app_pelatihan = '<div class="site" style="background: none;text-align: center;margin-top: 1px;font-size: 22pt;width: 570px;color: red;">
                           <blink> <marquee><strong>'.$running_text_header.'</strong></marquee></blink>
                        </div>';
    else
      $app_pelatihan = '';

		$local_addr = explode(' ', exec('hostname -I'))[0];
		$ipnodejs = $local_addr === $_SERVER['SERVER_ADDR'] ? 'ip_nodejs' : 'tunneling_ip_nodejs';
		$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$ipnodejs}'");

    $tpl->assign('APPPELATIHAN',$app_pelatihan);
    $tpl->assign('ipnodejs',$ipnodejs);
		$tpl->assign('DISPLAY_ESIGN',$is_use_esign_configs === 't' ? '' : 'none');

    // list selectbox dokter
    $sq_doc = "SELECT p.name_real 
                        -- || ' - ' || d.name_short  || ' (' ||
                        -- CASE
                        --         WHEN ds.start_hour < 10 THEN trim(to_char(ds.start_hour,'09'))
                        --         ELSE trim(to_char(ds.start_hour,'99'))
                        -- END || ':' ||
                        -- CASE
                        --         WHEN ds.start_minute < 10 THEN trim(to_char(ds.start_minute,'09'))
                        --         ELSE trim(to_char(ds.start_minute,'99'))
                        -- END || ' - ' ||
                        -- CASE
                        --         WHEN ds.end_hour < 10 THEN trim(to_char(ds.end_hour,'09'))
                        --         ELSE trim(to_char(ds.end_hour,'99'))
                        -- END || ':' ||
                        -- CASE
                        --         WHEN ds.end_minute < 10 THEN trim(to_char(ds.end_minute,'09'))
                        --         ELSE trim(to_char(ds.end_minute,'99'))
                        -- END || ')'
                        AS dokter,
                        ds.pid
                  FROM doctor_schedule ds
                  JOIN person p ON ds.pid = p.pid
                  join department d on d.did = ds.did 
                  WHERE ds.weekday = '".date('w')."'
                   group by ds.pid,p.name_real 
                  order by p.name_real ";
    $rs_doc = $base->dbQuery($sq_doc);
    if($this->S['userdata']->is_doctor == 't'){
      $hd = 'style="display:none;"';
      $url = 'index5.php#m/doctor/doctor_worklist/';
    }else{
      $url = 'index5.php#m/nurse/nurse_worklist/';
    }
    // echo $_SESSION['id_dok_slider'];
    $tpl->assign('WL_URL',$url);
    $def_sel = $_SESSION['id_dok_slider'] ? $_SESSION['id_dok_slider'] : $this->S['userdata']->pid;
    $combo_dok = $rs_doc->getMenu2('dokter_id', $def_sel, true, false, 0, $hd."class='form-control input-sm' id='dokter_id' onchange='show_list_patient()'");
    $tpl->assign('CBDOK',$combo_dok);
    $tpl->assign('DIS_WL',$this->S['userdata']->is_doctor == 't' ? '' : 'none');
    // list selectbox dokter

    // menu elarning
    $url_help = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'url_knowledge'");
    $tpl->assign('URL',$url_help);
    $tpl->assign('IMG_URL',$base->kcfg['relpath'] . 'templates/' . $_SESSION['template'].'/img/icons/education.png');
    // menu elarning

    $loggedin_pid = $this->S['userdata']->pid;
    $tpl->assign('LOGGEDIN_PID', $loggedin_pid);

    $url_nodejs = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'ip_nodejs'");
    $tpl->assign('URL_NODEJS', $url_nodejs);

    $use_konsep_blocking_encounter = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'use_konsep_blocking_encounter'");
    $tpl->assign('USE_KONSEP_BLOCKING_ENCOUNTER', $use_konsep_blocking_encounter);


    $this->tpl =& $tpl;
    return $tpl;
  }/*}}}*/

  function sub_navbar($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('navbar.html');

    $pid_login = $this->S['userdata']->pid;
    //get all menu
    $menus = array();
    $sql = "SELECT * FROM appmenu WHERE is_show = 't' ORDER BY urutan";
    // $sql = "SELECT * FROM appmenu WHERE apmid not in (20) ORDER BY urutan";
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $cek = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = ".$rs->fields['apmid']);
      if ($cek != 't') {
        //CEK MODUL AKUNTING
        if ($rs->fields['apmid'] == '13') {
          $cek_ap_ar = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 900");
          if ($cek_ap_ar=='t') {
            $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
            $menus[$rs->fields['apmid']]['data'] = array();    
          }
        }
      }else{
        $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
        $menus[$rs->fields['apmid']]['data'] = array();
      }
      
      // $menus[$rs->fields['apmid']]['menu'] = $rs->fields;
      // $menus[$rs->fields['apmid']]['data'] = array();
      $rs->moveNext();
    }

    if ($_SESSION['userdata']->is_admin == 't') 
    {
      $page_nav = array();
      foreach ($menus as $k=>$v)
      {
        $findnewurl = strpos($v['menu']['url'], 'index5.php#m'); // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru

        $v['menu']['title'] = $base->getLang($v['menu']['title']);

        $page_nav[$v['menu']['title']]['title'] = $v['menu']['title'];
        $page_nav[$v['menu']['title']]['icon'] = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'].'/img/icons/'.$v['menu']['imgurl'];
        if($findnewurl !== false) // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru
          $page_nav[$v['menu']['title']]['url'] = str_replace('index5.php#', '', $v['menu']['url']);
        else { // templates lama
                $page_nav[$v['menu']['title']]['url'] = 'main.php'.$v['menu']['url'];
                $page_nav[$v['menu']['title']]['attr'] = array(
                                                          'onclick' => "window.location.replace('".$page_nav[$v['menu']['title']]['url']."');",
                                                          'style' => "cursor: pointer;"
                                                              );
        }
      }

    } 
    else
    {

      $page_nav = array();
      //isi dgn nav array

      $sql = "SELECT * FROM appmenu_ref ";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        $menus[$rs->fields['apmid']]['data'][] = $rs->fields['amid'];
        $rs->moveNext();
      }

      //check perm --> menu
      $amids = array();
      if(!is_array($_SESSION['userdata']->group_permission))$_SESSION['userdata']->group_permission=array();
      foreach ($_SESSION['userdata']->group_permission as $k=>$v)
      {
        foreach ($v as $kk=>$asmid)
        {
          if ($amids[$asmid] != '') continue;
          $sql = "SELECT amid FROM appsubmodule WHERE asmid=$asmid";
          $amid = $base->dbGetOne($sql);
          if ($amid != '') $amids[$asmid] = $amid;
        }
      }

      if(!is_array($_SESSION['userdata']->permission))$_SESSION['userdata']->permission=array();
      foreach ($_SESSION['userdata']->permission as $k=>$v)
      {
        foreach ($v as $kk=>$asmid)
        {
          if ($amids[$asmid] != '') continue;
          $sql = "SELECT amid FROM appsubmodule WHERE asmid=$asmid";
          $amid = $base->dbGetOne($sql);
          if ($amid != '') $amids[$asmid] = $amid;
        }
      }
      
      $found = false;
      foreach ($menus as $k=>$v)
      {
        foreach ($v['data'] as $kk=>$vv)
        {
          foreach ($amids as $kkk=>$vvv)
          {
            if ($vv == $vvv)
            {
              $findnewurl = strpos($v['menu']['url'], 'index5.php#m'); // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru

              $v['menu']['title'] = $base->getLang($v['menu']['title']);

              $page_nav[$v['menu']['title']]['title'] = $v['menu']['title'];
              $page_nav[$v['menu']['title']]['icon'] = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'].'/img/icons/'.$v['menu']['imgurl'];
              
              if($findnewurl !== false) // 09 FEB 2018 - haekal: tambahan untuk loncat ke versi template baru
                $page_nav[$v['menu']['title']]['url'] = str_replace('index5.php#', '', $v['menu']['url']);
              else { // templates lama
                $page_nav[$v['menu']['title']]['url'] = 'main.php'.$v['menu']['url'];
                $page_nav[$v['menu']['title']]['attr'] = array(
                                                          'onclick' => "window.location.replace('".$page_nav[$v['menu']['title']]['url']."');",
                                                          'style' => "cursor: pointer;"
                                                              );
              }

              $found = true;
              continue 3;
            }
          }
        }
      }

      if (!$found)
      {
        $menus = array();
      }      

    }

    //require_once(KCFG_TPLDIR . $_SESSION['template'] . '/lib/smartui/class.smartui.php');
    $ui = new SmartUI();
    $navbar = $ui->create_nav($page_nav)->print_html(true);

    // BEGIN :: LIST PASIEN
    $is_doctor = (isset($pid_login)) ? $base->dbGetOne("SELECT is_doctor FROM person WHERE pid = ".$pid_login) : 'f';
    //$is_doctor = 't';

    $page_pasien = array();

    $navbar_pasien = '';

    if ( $is_doctor == 't' ) {

           $sql_pasien = "SELECT a.pid,a.regpid,b.name_real,b.sex,a.no_reg,c.start_hour,c.start_minute,c.end_hour,c.end_minute,format_rm(a.pid) AS format_rm,a.urutan
                          FROM regpatient a
                          JOIN person b ON (a.pid = b.pid)
                          JOIN doctor_schedule c ON (c.dsid = a.dsid)
                          WHERE a.doctor_id = '".$pid_login."' AND date(reg_date) = date(now())
                          --a.current_dept_nr = 8
                          AND a.is_inpatient IS NOT TRUE AND a.is_discharged IS NOT TRUE
                          --AND a.pid > 900
                          ORDER BY a.regpid
                          ";

           $rp = $base->dbquery($sql_pasien);

           if ( !$rp->EOF ) {
              $list_pasien = '<ul>';
              while( !$rp->EOF ) {

                $jam_mulai = $rp->fields['start_hour'];
                $menit_mulai = $rp->fields['start_minute'];
                $jam_selesai = $rp->fields['end_hour'];
                $menit_selesai = $rp->fields['end_minute'];
                
                if ( $jam_mulai < 9 ) {
                      $jam_mulai = '0'.$jam_mulai;
                }

                if ( $menit_mulai < 9 ) {
                     $menit_mulai = '0'.$menit_mulai;
                }

                if ( $jam_selesai < 9 ) {
                      $jam_selesai = '0'.$jam_selesai;
                }

                if ( $menit_selesai < 9 ) {
                     $menit_selesai = '0'.$menit_selesai;
                }

                $jadwal = $jam_mulai.':'.$menit_mulai.' - '.$jam_selesai.':'.$menit_selesai;
                $img = ($rp->fields["sex"] == "m" ) ? "img/icons/person-male.png" : "img/icons/person-female.png";
                $list_pasien .= '<li>';
                $list_pasien .= '<a title="'.$rp->fields["name_real"].'" href="#m/patient/patient_notes/?pid='.$rp->fields["pid"].'&regpid='.$rp->fields["regpid"].'&regnum='.$rp->fields["no_reg"].'&tab=tabSOAP" style="cursor: pointer;font-size:11px !important" data-regpid="'.$rp->fields["regpid"].'">';
                $list_pasien .= '<table width="100%">';
                $list_pasien .= '<tr>
                                  <td rowspan="3" width="22%"><img src="'.$img.'" alt="" style="width:45px;height: 45px; margin-left:-13px"> </td>
                                  <td style="font-size: 9pt; padding-bottom: 2px; font-weight:bold">'.$rp->fields["name_real"].'</td>
                                </tr>';
                $list_pasien .= '<tr>
                                  <td style="color: black; padding-bottom: 2px;">'.$rp->fields["format_rm"].'</td>
                                </tr>';
                $list_pasien .= '<tr>
                                  <td>
                                    <button style="width:40px !important;height:20px !important;padding:0px;" class="btn btn-default btn-xs btn-call-pas" rel="tooltip" data-placement="top" data-original-title="Call Patient" data-urutan="'.$rp->fields['urutan'].'" id="callPatient"><i class="fa fa-bullhorn"></i></button>
                                    <button style="width:40px !important;height:20px !important;padding:0px;" class="btn btn-default btn-xs btn-begin-pas" rel="tooltip" data-placement="top" data-original-title="Start Encounter" id="startEnc"><i class="fa fa-play"></i></button>
                                    <button style="width:40px !important;height:20px !important;padding:0px;" class="btn btn-default btn-xs btn-stop-pas" rel="tooltip" data-placement="top" data-original-title="Stop Encounter" id="stopEnc"><i class="fa fa-stop"></i></button>        
                                  </td>
                                </tr>';
                $list_pasien .= '</table>';
                $list_pasien .= '</a>';
                $list_pasien .= '</li>';

                $page_pasien[$rp->fields['regpid']] = array(
                                'title' => $rp->fields['name_real'],
                                /*'icon'  => ($rp->fields['sex'] == 'm' ) ? 'img/icons/person-male.png' : 'img/icons/person-female.png' ,*/
                                'url'   => 'index.php?mod=patient_select&pid='.$rp->fields['pid'].'&regpid='.$rp->fields['regpid'].'&cmd=view_detail&'.MYSID,
                                'attr'  => array(
          // 'onclick' => "window.parent.location.replace('index.php?mod=patient_select&pid=".$rp->fields['pid']."&regpid=".$rp->fields['regpid']."  &cmd=view_detail&".MYSID."');",
              'href'=>"#m/patient/patient_notes/?pid=".$rp->fields['pid']."&regpid=".$rp->fields['regpid']."&regnum=".$rp->fields['no_reg']."&tab=tabSOAP",
                                            'style'   => 'cursor: pointer;font-size:11px !important',
                                            'data-regpid'   => $rp->fields['regpid'],

                                            ),
                                'span_bawah' => $rp->fields['no_reg'].' - ( '.$jadwal.' )',
                                );
                $rp->moveNext();
              }
              $list_pasien .= '</ul>';
           }

          if ( count ($page_pasien) > 0 ) {

            $navbar_pasien = $ui->create_nav($page_pasien)->print_html(true);

          }
    }
    // END :: LIST PASIEN


    $tpl->Assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'NAVBAR' => $navbar,
        'NAVBAR_PASIEN' => $list_pasien,
        'LOGGED' => $this->S['userdata']->real_name
    ));



    $tpl->assign('ONE','');
    $this->tpl =& $tpl;
    return $tpl;
  }/*}}}*/


  function sub_ribbon ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('ribbon.html');
    $tpl->assign('ONE','');

    $username = $_SESSION['userdata']->pid ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid) : '';
    $tpl->assign('username', $username);

    $is_latihan = $base->dbGetOne("SELECT LOWER(data) FROM configs_rs WHERE confname='app_latihan'");

    if($is_latihan=='t')   
      $bglatihan = 'style="background: #d54848 !important;"';
    else
      $bglatihan = '';

    $tpl->assign('BGLATIHAN',$bglatihan);   

    $this->tpl =& $tpl;
    return $tpl;

  }/*}}}*/


  function sub_footer ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('footer.html');
    $tpl->Assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
    ));
    $tpl->assign('ONE','');
    $this->tpl =& $tpl;
    return $tpl;

  }/*}}}*/

  function sub_footer_script ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('footer_script.html');
    $tpl->assign(array(
        'ONE' => '',
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
    ));

    $this->tpl =& $tpl;
    return $tpl;

  }/*}}}*/

  function sub_hello ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign('ONE','<script>alert("hello");</script>');
    $this->tpl = $tpl;
    return $tpl;
  }/*}}}*/



}
?>
