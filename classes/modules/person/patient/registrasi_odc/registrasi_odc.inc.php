<?php
/**
  * @author Luki R <luki@terakorp.com> 
  * @author Firman Wandayandi <firman@php.net>
  * last: [ Tue May 18 18:05:39 WIT 2004 ]
  * update: Wed, Sep 29, 2004 15:54:02
*/
loadclass('dateparse');
class Registrasi_ODC extends Patient
{
  var $modname = 'Registrasi Rehabilitasi ODC';
  
  function registrasi_odc(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_ODC: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_ODC: no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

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
    else return $this->sub_list_registrasi_odc($base);
  }/*}}}*/
  
  function sub_admit_odc($base)/*{{{*/
  {
          //$base->db->debug=true;
    $pid = $this->get_var('pid');   
    $poid=$this->get_var('poid','');
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

    $tpl = $base->_get_tpl('patient_form_admit_odc.html');
    $tpl->defineDynamicBlock('param');
    $tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
    

    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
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
    //edit icep
        }elseif($this->get_var('rujukan') == 3){
      $tpl->assign(array(
                  'VRUJUK_LUAR' =>"",
                  'VRUJUK_DALAM' =>"",
                  'VRUJUK_SENDIRI' =>"CHECKED"
                  ));
        }else{
      $tpl->assign(array(
                  'VRUJUK_LUAR' =>"",
                  'VRUJUK_DALAM' =>"",
                  'VRUJUK_SENDIRI' =>""
                  ));
    }
    
    $doc_id = $this->get_var('doc_id');
    $sql="select nama,pid from list_dokter where is_discharged<>'t' order by nama";
    $rs  =$base->dbQuery($sql);
    $doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'class="float" style="width:88%;"');
    $tpl->assign('DOC',$doc);

    $q_endoskopi = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= 'now()' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = 1 AND d.ttid = 1
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
            INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
            INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = 114) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE 
            ORDER BY x.name_formal || ' : ' || a.tdkname";
    $sql_endoskopi = "SELECT x.value, x.id FROM ($q_endoskopi) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
    $rs_endoskopi  =$base->dbQuery($sql_endoskopi);
    $endoskopi  = $rs_endoskopi->getMenu2('endoskopi','-1',true,false,0,'');
    $tpl->assign('CMB_ENDOSKOPI',$endoskopi);

    $q_eswl = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= 'now()' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = 1 AND d.ttid = 1
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
            INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
            INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = 331) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE 
            ORDER BY x.name_formal || ' : ' || a.tdkname";
    $sql_eswl = "SELECT x.value, x.id FROM ($q_eswl) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
    $rs_eswl  =$base->dbQuery($sql_eswl);
    $eswl  = $rs_eswl->getMenu2('eswl','-1',true,false,0,'');
    $tpl->assign('CMB_ESWL',$eswl);


    $q_cathlab = "SELECT a.ptiid as id, x.name_formal || ' : ' || a.tdkname as value
                  ,(SELECT d.tarif_tdk 
                    FROM poly_tdk_tarif d 
                    WHERE d.ptiid = a.ptiid AND d.periode_start <= 'now()' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = 1 AND d.ttid = 1
                    ORDER BY d.periode_start DESC LIMIT 1) as tarif
            FROM poly_tdk_list a
            INNER JOIN poly_tdk_list_sub c ON (c.ptiid = a.ptiid)
            INNER JOIN (SELECT * FROM poly_tdk_sub b INNER JOIN department c ON c.did = b.did WHERE b.did = 466) x ON x.ptsid = c.ptsid
            WHERE a.is_del IS FALSE 
            ORDER BY x.name_formal || ' : ' || a.tdkname";
    $sql_cathlab = "SELECT x.value, x.id FROM ($q_cathlab) x WHERE COALESCE(x.tarif,0) > 0 ORDER BY x.value";
    $rs_cathlab  =$base->dbQuery($sql_cathlab);
    $cathlab  = $rs_cathlab->getMenu2('cathlab','-1',true,false,0,'');
    $tpl->assign('CMB_CATHLAB',$cathlab);

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_odc($base,$tpl);

    // DOKTER
    if($this->get_var('poid')!='')
    {
        $doc=$base->dbGetOne("SELECT dr_operator FROM  perjanjian_operasi WHERE poid='".$this->get_var('poid')."'");     
  
    }
    else
    {
        $doc=$this->get_var('doctor_id');
    }
    $sql2="select nama,pid from list_dokter where is_discharged<>'t' order by nama";
      $rs2 = $base->dbquery($sql2);
    $doc_rawat= $rs2->getMenu2('doc_rawat',$doc,true,false,0,'');
    $tpl->assign('SELECT_DOCTOR',$doc_rawat);
    
    $tgls = "<select name=\"d\" disabled=\"\" class=\"float\" style=\"width:30%\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>";
    $tgls .= "<select name=\"m\" disabled=\"\" class=\"float\" style=\"width:30%\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>";
    $tgls .= "<select name=\"y\" disabled=\"\" class=\"float\" style=\"width:40%\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>";
    $tpl->Assign('VTGLREG',$tgls);
   $tpl->Assign('POID',$poid);
/*
    $tpl->Assign('PARAM','Set Parameter Test!');
    $sqlparam = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpid=b.lpid";
    $rsparam = $base->dbquery($sqlparam);   
    $terisi = FALSE;
    $p = $_SESSION['labparam'];
    $total = 0;
    while (!$rsparam->EOF) {
      $paramid = $p[$rsparam->fields['ltpid']];
      if ($paramid)
      {
        $terisi = TRUE;
        $total+=$rsparam->fields['test_price'];
        $tpl->AssignDynamic('param',array(
                        'VALUE_PARAM_ID' => $rsparam->fields['ltpid'],
                        'VALUE_PARAM' => $rsparam->fields['lpname']                       
                  ));
        $tpl->parseConcatDynamic('param');
      }
      $rsparam->moveNext();
    }
    $tpl->assign('VTOTAL',$total);
    if (is_array($p)) 
    {
      $_SESSION['labparam'] = '';
      unset($_SESSION['labparam']);
    }
    if (!$terisi)
    {
      $tpl->assign('param','');     
    }   
  */  

    $sql_anas = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b WHERE a.empid=b.empid AND b.did = 66 ORDER BY UPPER(a.nama)";
    $rs_anas = $base->dbquery($sql_anas);

    $ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
    $sql_reg_ugd = "SELECT count(regpid) FROM regpatient
                                                    WHERE pid=$pid AND current_dept_nr=18
                                                                    AND ifirm_id IN ($ifirm_bpjs) AND DATE(reg_date) = DATE(now())";
    $cek_reg_ugd = $base->dbGetOne($sql_reg_ugd);

    $verifikasi_bpjs        = $this->get_var('verifikasi_bpjs');
    $namapeserta            = $this->get_var('namapeserta');
    $nmjnspeserta           = $this->get_var('nmjnspeserta');
    $nokartu                = $this->get_var('nokartu');
    $nmkelas                = $this->get_var('nmkelas');
    $nik                    = $this->get_var('nik');
    $is_manual              = $this->get_var('is_manual');
    $kdProvider             = $this->get_var('kdProvider');
    $nmProvider             = $this->get_var('nmProvider');
    $tgl_lahirbpjs          = $this->get_var('tgl_lahirbpjs');
    $no_rujukan             = $this->get_var('no_rujukan');
    $tgl_rujukan            = $this->get_var('tgl_rujukan');
    $jenis_pelayanan        = $this->get_var('jenis_pelayanan');
    $diagnosa_awal          = $this->get_var('diagnosa_awal');
    $catatan_bpjs           = $this->get_var('catatan_bpjs');
    $poli_tujuan            = $this->get_var('poli_tujuan');
    $bypass                 = $this->get_var('bypass');
    $verif                  = $this->get_var('status_kepesertaan');
    $sep                    = $this->get_var('no_sjp');

    $tpl->assign(array(
      'cbdokanas' => $rs_anas->getMenu2('dok_anas','',true,false,0,'class="textbox" id="dok_anas"'),
      'IFIRMBPJS'     => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'"),
      'CEK_REG_UGD'     => $cek_reg_ugd,
      'VERIFBPJS'      => $verifikasi_bpjs,
      'NP'      => $namapeserta,
      'JNSPESERTA'      => $nmjnspeserta,
      'NOKARTU'      => $nokartu,
      'NMKELAS'      => $nmkelas,
      'NIK'      => $nik,
      'IS_MANUAL'      => $is_manual,
      'KODEPROVIDER'      => $kdProvider,
      'NMPROVIDER'      => $nmProvider,
      'TGLLHRBPJS'      => $tgl_lahirbpjs,
      'NORUJUKAN'      => $no_rujukan,
      'TGLRUJUKAN'      => $tgl_rujukan,
      'JNSPELAYANAN'      => $jenis_pelayanan,
      'DAWAL'      => $diagnosa_awal,
      'CATATATANBPJS'      => $catatan_bpjs,
      'POLYTUJUAN'      => $poli_tujuan,
      'BYPASS'      => $bypass,
      'VERIF'       => $verif,
      'VNOPEG'=>($nokartu)?$nokartu:$this->get_var('nopeg'),
      'VNO_SEP'=> $sep,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_admit_odc_27april2016($base)/*{{{*/
  {
    $pid = $this->get_var('pid');   
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    $tpl = $base->_get_tpl('patient_form_admit_odc.html');
    $tpl->defineDynamicBlock('param');
    $tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
    

    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$this->get_var('is_perj')), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
     
  //modif icep 15-3-12
  if($this->get_var('rujukan') == 1){
    $tpl->assign(array(
      'VRUJUK_DALAM' =>'checked="checked"',
      'VRUJUK_LUAR' =>"",
      'VRUJUK_BPJS' =>"",
      'VRUJUK_SENDIRI' =>""
    ));
  }elseif($this->get_var('rujukan') == 2){
    $tpl->assign(array(
      'VRUJUK_DALAM' =>"",
      'VRUJUK_LUAR' =>'checked="checked"',
      'VRUJUK_BPJS' =>"",
      'VRUJUK_SENDIRI' =>""
    ));
    }elseif($this->get_var('rujukan') == 3){
    $tpl->assign(array(
      'VRUJUK_LUAR' =>"",
      'VRUJUK_DALAM' =>"",
      'VRUJUK_BPJS' =>"",
      'VRUJUK_SENDIRI' =>'checked="checked"',
    ));
    //cek icep
    }elseif($this->get_var('rujukan') == 4){
        $tpl->assign(array(
      'VRUJUK_LUAR' =>"CHECKED",
      'VRUJUK_DALAM' =>"",
      'VRUJUK_SENDIRI' =>"",
      'VRUJUK_BPJS' =>"CHECKED"
    ));  
  }else{
    $tpl->assign(array(
      'VRUJUK_LUAR' =>"",
      'VRUJUK_DALAM' =>"",
      'VRUJUK_SENDIRI' =>"",
      'VRUJUK_BPJS' =>"",
    ));
  }
    //cek icep
    
    $doc_id = $this->get_var('doc_id');
    $sql="select nama,pid from list_dokter order by nama";
    $rs  =$base->dbQuery($sql);
    $doc  = $rs->getMenu2('doc_id','$doc_id',true,false,0,'class=textbox style="width:200"');
    $tpl->assign('DOC',$doc);

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_odc($base,$tpl);

    // DOKTER
    $sql2="select nama,pid from list_dokter order by nama";
      $rs2 = $base->dbquery($sql2);
    $doc_rawat= $rs2->getMenu2('doc_rawat',$this->get_var('doctor_id'),true,false,0,'class=textbox style="width:200"');
    $tpl->assign('SELECT_DOCTOR',$doc_rawat);
    
    $tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date(date("d")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_month(date("m")) .
            "</select>&nbsp;/&nbsp;\r\n";
    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_year(date("y"),date('Y'),date('Y')+1) .
            "</select>\r\n";
      
    $tpl->Assign('VTGLREG',$tgls);
  
  $verifikasi_bpjs        = $this->get_var('verifikasi_bpjs');
  $namapeserta            = $this->get_var('namapeserta');
  $nmjnspeserta           = $this->get_var('nmjnspeserta');
  $nokartu                = $this->get_var('nokartu');
  $nmkelas                = $this->get_var('nmkelas');
  $nik                    = $this->get_var('nik');
  $is_manual              = $this->get_var('is_manual');
  $kdProvider             = $this->get_var('kdProvider');
  $nmProvider             = $this->get_var('nmProvider');
  $tgl_lahirbpjs          = $this->get_var('tgl_lahirbpjs');
  $no_rujukan             = $this->get_var('no_rujukan');
  $tgl_rujukan            = $this->get_var('tgl_rujukan');
  $jenis_pelayanan        = $this->get_var('jenis_pelayanan');
  $diagnosa_awal          = $this->get_var('diagnosa_awal');
  $catatan_bpjs           = $this->get_var('catatan_bpjs');
  $poli_tujuan            = $this->get_var('poli_tujuan');
  $bypass                 = $this->get_var('bypass');
  $verif                  = $this->get_var('status_kepesertaan');
  // $sep_reg                = $base->dbGetOne("select no_sep from regpatient where regpid=".$regpid);
  $sep                    = ($sep_reg!='')?$sep_reg:$this->get_var('no_sjp');
  $ifirm                  = ($this->P['ifirm_id'])?$this->P['ifirm_id']:$this->get_var('ifirm_id');
  
  $tpl->assign(array(
    'VERIFBPJS'      => $verifikasi_bpjs,
    'NP'      => $namapeserta,
    'JNSPESERTA'      => $nmjnspeserta,
    'NOKARTU'      => $nokartu,
    'NMKELAS'      => $nmkelas,
    'NIK'      => $nik,
    'IS_MANUAL'      => $is_manual,
    'KODEPROVIDER'      => $kdProvider,
    'NMPROVIDER'      => $nmProvider,
    'TGLLHRBPJS'      => $tgl_lahirbpjs,
    'NORUJUKAN'      => $no_rujukan,
    'TGLRUJUKAN'      => $tgl_rujukan,
    'JNSPELAYANAN'      => $jenis_pelayanan,
    'DAWAL'      => $diagnosa_awal,
    'CATATATANBPJS'      => $catatan_bpjs,
    'POLYTUJUAN'      => $poli_tujuan,
    'BYPASS'      => $bypass,
    'VERIF'       => $verif,
    'VNOPEG'=>($nokartu)?$nokartu:$this->get_var('nopeg'),
    'VNO_SEP'=> $sep,
  ));
/*
    $tpl->Assign('PARAM','Set Parameter Test!');
    $sqlparam = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpid=b.lpid";
    $rsparam = $base->dbquery($sqlparam);   
    $terisi = FALSE;
    $p = $_SESSION['labparam'];
    $total = 0;
    while (!$rsparam->EOF) {
      $paramid = $p[$rsparam->fields['ltpid']];
      if ($paramid)
      {
        $terisi = TRUE;
        $total+=$rsparam->fields['test_price'];
        $tpl->AssignDynamic('param',array(
                        'VALUE_PARAM_ID' => $rsparam->fields['ltpid'],
                        'VALUE_PARAM' => $rsparam->fields['lpname']                       
                  ));
        $tpl->parseConcatDynamic('param');
      }
      $rsparam->moveNext();
    }
    $tpl->assign('VTOTAL',$total);
    if (is_array($p)) 
    {
      $_SESSION['labparam'] = '';
      unset($_SESSION['labparam']);
    }
    if (!$terisi)
    {
      $tpl->assign('param','');     
    }   
  */  
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_hal_odc(&$base)/*{{{*/
  {

        
        $regpid = @intval($this->get_var('regpid'));
      $pid = @intval($this->get_var('pid'));
    $var_be=$this->get_var('var_be',0);
    $page = $this->get_var('page');
    $va = $this->get_var('va');
        $peid = $this->get_var('peid');
        
        if (!($pid))
        {
          $sql = "SELECT * FROM perjanjian WHERE peid={$peid}";
          $rs = $base->dbquery($sql);  
          $nama = "&name_real=".$rs->fields["nama"];
          $telp_kantor = $rs->fields["telp_kantor"];
          $nama_kantor  = $rs->fields["nama_kantor"];
          $telp  = $rs->fields["telp"];
          $sex = "&sex=".$rs->fields["sex"];
          $workplace = "&workplace=".$rs->fields["nama_kantor"];
          $o_addr_str = "&o_addr_str=".$rs->fields["alamat"];
          $oph_nr = "&oph_nr=".$rs->fields["telp_kantor"];
          $mobile_nr = "&mobile_nr=".$rs->fields["telp"];
          
          $date_birth = split("-", $rs->fields["date_birth"]);
          $thn = "&byear=".$date_birth[0];
          $bln = "&bmonth=".$date_birth[1];
          $tgl = "&bdate=".$date_birth[2];
          $date_birth = $thn.$bln.$tgl;
          
          $peid = "&peid=".$peid;
            
          $place_birth = "&birth_place=".$rs->fields["birth_place"].$date_birth;
          //$this->tpl = $base->getMessagePage($base->getLang('Harap memilih pasien.'));
          $param = $peid.$sex.$place_birth.$nama.$date_birth.$workplace.$oph_nr.$mobile_nr.$o_addr_str;
          
          header("Location:?mod=person_add".$param."&".MYSID);
          return;
        }
        
        
    /*$regpid = $param['regpid'];
      $pid = $param['pid'];
    $var_be=$param['var_be'] ? $param['var_be'] : 0;
    $page = $param['page'];
    $va = $param['va'];
        $tpl_x = $param['tpl'];
    //echo $tpl."asasd";*/
        
        #$ok = $this->get_var('ok');        
    $d = new dateparse;
    $tpl = &$base->_get_tpl('laporan_dokter_frame.html');
    $tpl->defineDynamicBlock('row');
    #if($ok!='') $tpl->assign('CLOSE', 'window.close();');
    //$sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
    if(!$regpid)
    {
      $sql = "SELECT * FROM regpatient WHERE is_discharged='f' AND pid=".$pid;
          $rs = $base->dbquery($sql);
      if($rs->recordCount() == 1) $regpid = $rs->fields['regpid'];
      //else $regpid = ''; 
    }
    $tpl->assign('V_TOPFRAME','?mod=soap_topframe&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');  
    $tpl->assign('V_LEFTMENU','?mod=soap_leftmenu&page='.$page.'&va='.$va.'&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');  
      if($page=='soap')
        {
            $tpl->assign('V_MAINFRAME','?mod=soap_bar_outpatient&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    }
    elseif($page=='admit')
      $tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    elseif($page=='do_admit')
      $tpl->assign('V_MAINFRAME','?mod=patient_admit&tipe=1&pop_jadwal=yes&is_janji=f&pid='.$pid.'&SID='.MYSID.'');
        elseif($page=='registration')
      $tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    //elseif($page=='registration_inap')
    //  $tpl->assign('V_MAINFRAME','?mod=patient_view_admit&pid='.$pid.'&regpid='.$regpid.'&SID='.MYSID.'');
    else
    {
          //$tpl->assign('V_MAINFRAME','?mod=patient_select_soap&soap=y&pid='.$pid.'&'.MYSID.'');
            $temp = $_SERVER["QUERY_STRING"];
            $temp = str_replace("cmd=hal_odc", "cmd=admit_odc", $temp);
            
            $tpl->assign('V_MAINFRAME', "?".$temp);
    }
    $this->tpl=$tpl;
  
  }/*}}}*/

  function sub_act_set_param($base)/*{{{*/
  {
    $tipe=$this->get_var('tipe');
    $cmd=$this->get_var('cmd');
    $pid=$this->get_var('pid');
    $p = $this->get_var('p');
    $_SESSION['labparam'] = $p;
    $url="?mod=patient_admit_lab&tipe=$tipe&cmd=admit_lab&pid=$pid&";
    die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");
  }/*}}}*/

  function sub_act_admit_odc($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid == 1){
      // $base->db->debug = true;
      // $this->myprint_r($this->P);
    // }
    //die('stop');
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    $pid = $this->get_var('pid');
    $peid = $this->get_var('peid');
    $is_perj = $this->get_var('is_perj');
    $format_date = mktime(00,00,00,$this->get_var('m',date('m')),$this->get_var('d',date('d')),$this->get_var('y',date('Y')));
    $date = date('Y-m-d',$format_date);
    $date_now = date('Y-m-d');
    // cek input tanggal 
    if ($date < $date_now && $this->get_var('d') !='')
    { 
        $this->page_msg = ("<script language=javascript>alert(\"Tanggal tidak boleh sebelum hari ini..\");window.location.replace(\"?mod=patient_admit_odc&tipe=6&cmd=admit_odc&pid=".$pid."\");</script>");
        $this->sub_admit_odc($base);
        return;
      }

      $cek = $this->check_is_admitted($base,$pid);
      if ($cek  != '')
      {
        $this->tpl = $cek;
        return;
      }

    //die('stop'.$date);
    
    $rujukan = $this->get_var('rujukan');
    if($rujukan == '1')//dr dari dalam
    {
      $ref_dr = "Dalam R.S.";
      $ref_name = "";
      $ref_addr = "";
      $rdid = NULL;
      $ref_int_dr = $this->get_var('doc_id');
    }elseif($rujukan == '2'){  //dr dari luar
      $ref_dr = "Dari Luar";
      $ref_name = $this->get_var('nama_luar');
      $ref_addr = $this->get_var('alm_luar');
      $rdid = $this->get_var('id_luar');
      $ref_int_dr = "";
    }elseif($rujukan == '3'){ //keinginan sendiri
      $ref_dr = "Keinginan Sendiri";
      $ref_name = "";
      $ref_addr = "";
      $rdid = NULL;            
      $ref_int_dr = "";
    }
    //$reg_pro = $this->get_var('pros_msk');
    $doc_rawat = $this->get_var('doc_rawat');
    $reg_date = 'now()';//$this->get_var('y').'-'.$this->get_var('m').'-'.$this->get_var('d').' '.date("H:i:s");
    $ref_notes = $this->get_var('catatan');
    //$pay = $this->get_var('pay');
    $no_urut = $this->get_var('nomer_urut');
    $create_id = $_SESSION['userdata']->pid;
    //ambil did dari tabel departement
      $sql = "SELECT did FROM department WHERE dept_code='odc'";
      $rs = $base->dbquery($sql);
      $curr_dept = $rs->fields['did'];
    //insert into regpatient
    $record_reg = array();
    $record_reg['pid'] = $pid;
    // autosave perujuk (luar rs)
    if($rujukan==2 && $this->get_var('plid')=="")
    {
      $sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
      $rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);
      
      if($rs_cek_perujuk->EOF)
      {
        $plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
        $_POST['plid'] = $plid;
        $sql_rujuk = "insert into perujuk_luar(plid,nama,telp,alamat,tipe_perujuk,create_id,modify_id) values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
        $ok = $base->dbQuery($sql_rujuk);
      } else {
        $plid = $rs_cek_perujuk->fields['plid'];
        $ref_name = $rs_cek_perujuk->fields['nama'];
        $ref_addr = $rs_cek_perujuk->fields['alamat'];
      }
    }
    
    $record_reg['id_perujuk_luar'] = $this->get_var('plid', $plid);
    $record_reg['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
    $record_reg['current_dept_nr'] = $curr_dept;
    $record_reg['doctor_id'] = $doc_rawat;
    $record_reg['reg_date'] = $reg_date;
    $record_reg['referrer_notes'] = $ref_notes;
    $record_reg['referrer_dr'] = $ref_dr;
    $record_reg['referrer_name'] = $ref_name;
    $record_reg['referrer_address'] = $ref_addr;
    $record_reg['rdid'] = $rdid;
    $record_reg['referrer_internal_dr'] = $ref_int_dr;
    $record_reg['modify_id'] = $create_id;
    $record_reg['create_id'] = $create_id;
    $record_reg['create_time'] = 'now()';
    $record_reg['modify_time'] = 'now()';
    $record_reg['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null'; 
    $record_reg['firm_member'] = $this->get_var('firm_member');
    $record_reg['bagian'] = $this->get_var('bagian');
    $record_reg['subgroup'] = $this->get_var('subgroup');
    $record_reg['nopeg'] = $this->get_var('nopeg');
    $record_reg['nama_pegawai'] = $this->get_var('nama_pegawai');
    $record_reg['hub_pegawai'] = $this->get_var('hub_pegawai');
  $record_reg['illnes_category'] = ($this->get_var('to_vk')=='t')?6:5;
    $record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
    $record_reg['no_sep']= $this->get_var('no_sjp');
    $record_reg['tgl_sep']= ($this->get_var('no_sjp') != '' ) ? $this->get_var('tgl_sep').' '.date('H:i:s') : '' ;
    $record_reg['surat_rujukan'] = $this->get_var('surat_rujuk','f');
    $record_reg['firm_txt'] = $this->get_var('firm_txt');
    

    switch ( $this->get_var('to_vk') ) {
      case 'f':
        $tujuan = ' - OK';
        break;
      case 'penunjang':
        $tujuan = ' - Endoskopi / ESWL';
        break;
      
      default:
        $tujuan = ' - VK';
        break;
    }

    $record_reg['history'] = $tujuan;
         
    // --- Dadan ---
    // fgid must be set. FINDout fgid.
    if($record_reg['ifirm_id']=='null')
      $record_reg['fgid']=1;
    else
    {
      $sq_fgid = "SELECT A.fgid FROM insurance_firm A where A.ifirm_id='".$record_reg['ifirm_id']."'";
      $rs_fgid = $base->dbGetOne($sq_fgid);
      $record_reg['fgid'] = $rs_fgid;
    }
  
    // promo
    $record_reg['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
    $record_reg['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
    // END - PROMO
  
        // Sets adodb to converting all PHP nulls to SQL nulls.
        # !!SQL Error.
        //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);
  
    $sql = "select * from regpatient where regpid = -1";
    $rs = $base->dbquery($sql);
    $sql_reg = $base->db->getInsertSql($rs,$record_reg);

    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $add_reg = $base->dbquery($sql_reg);
/*
    //die('stop'.$sql);
    if($add_reg)
    {
      //ambil regpid yg baru diinput
      $sql = "select currval('regpatient_regpid_seq')";
      $newregpid = $base->dbGetOne($sql);

      $record2['regpid']    = $newregpid;
      $record2['did']       = $curr_dept;
      $record2['diagnosa']  = $ref_notes;
      $record2['modify_id'] = $create_id;
      $record2['create_id'] = $create_id;
      $record2['tgl_order'] = $reg_date;
      $record2['status']    = 'f';

      $sql = "select * from jangmed_order where jmid = -1";
      $rs = $base->dbquery($sql);
      $sql_loc = $base->db->getInsertSql($rs,$record2);
      $rs_loc = $base->dbquery($sql_loc);
    }
*/
    /*if($rs_loc)
    {  
      $sql = "select currval('lab_order_chem_locid_seq')";
      $newlocid = $base->dbGetOne($sql);

    $ltpid_arr = $this->get_var('ltpid');
        foreach($ltpid_arr as $ltpid)
        {
          $sql = "INSERT INTO lab_order_chem_detail(locid,ltpid,modify_id,create_id) VALUES($newlocid,$ltpid,$create_id,$create_id)";
          $rs = $base->dbquery($sql);
        }
      }*/
      
      $sql = "select currval('regpatient_regpid_seq')";
      $newregpid = $base->dbGetOne($sql);
      
      $ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
            if($this->P['ifirm_id']==$ifirm_bpjs){
                $this-> _add_for_bpjs($base,$this->P['pid'],$newregpid,$this->P['ifirm_id']);
      }
      
      /* ----------- DEBUG -----------*/
      if($base->db->debug) die('END DEBUG PROCESS');
      /* ----------- DEBUG -----------*/
        
      $base->kcfg['soft_error'] = false;

      if($add_reg)
      {
        $base->db->commitTrans();
        // BEGIN HAEKAL : 14 Nov '07
        // ambil regpid yg baru diinput
        $this->Q['regpid'] = $newregpid;
        LoadClass('modules.person.patient.printpopup');
        $tpr = new PrintPopUp($base,'do_nothing');
        $tpr->tmp_regpid = $this->Q['regpid'];
        $tpr->sub_print_tracer($base);
        // END HAEKAL : 14 Nov '07
        
        if($peid!='')
        {
          $sql = "UPDATE perjanjian SET regpid=".$newregpid." WHERE COALESCE(regpid,'') ='' AND peid=".$peid;
          $base->dbQuery($sql);
        }
        
        if($this->get_var('poid')!='')
        $this->__addnew_or_dari_perjanjian($base,$pid,$newregpid,$this->get_var('poid'));

        #Endoskopi

        if($this->get_var('endoskopi') != ''){

          $record_endoskopi['regpid']           = $newregpid;
          $record_endoskopi['did']              = '342';
          $record_endoskopi['doctor_id']        = $doc_rawat;
          $record_endoskopi['ptiid']            = $this->get_var('endoskopi');
          $record_endoskopi['pttid']            = $base->dbGetOne("SELECT d.pttid 
                                                                   FROM poly_tdk_tarif d 
                                                                   WHERE d.ptiid = ".$this->get_var('endoskopi')." 
                                                                        AND d.periode_start <= 'now()' 
                                                                        AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = ".$record_reg['fgid']." 
                                                                        AND d.ttid = 1
                                                                   ORDER BY d.periode_start DESC LIMIT 1");
          $record_endoskopi['jumlah']           = '1';
          $record_endoskopi['kebijakan_tarif']  = '1';
          $record_endoskopi['create_id']        = $create_id;
          $record_endoskopi['create_time']      = 'now()';
          $sql_endoskopi                        = "SELECT * FROM patient_tindakan WHERE ptid = -1";
          $rs_endoskopi                         = $base->dbquery($sql_endoskopi);
          $sql_loc_endoskopi                    = $base->db->getInsertSql($rs_endoskopi,$record_endoskopi);
          $rs_loc_endoskopi                     = $base->dbquery($sql_loc_endoskopi);

          # s : tambahan dokter anastesi
          $dr_anas = $this->get_var('dok_anas');
          if( ($dr_anas != '' && $dr_anas < 0) )
          {

            $tm = date('Y-m-d H:i',time());
            $periode_date = $this->_get_tanggal_periode_tarif($base,$newregpid,$tm);

            $ptiid_anastesi = $base->dbGetone("SELECT ptiid FROM poly_tdk_list WHERE ptiid_header = " . $this->get_var('endoskopi'));

            # jika ternyata id master tindakannya ada, maka dilanjut
            if($ptiid_anastesi > 0) 
            {
              $ttid_anastesi = $base->dbGetone("SELECT ttid FROM person WHERE pid = {$dr_anas}");
              if( $ttid_anastesi == '' ) $ttid_anastesi = 1;

              $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                                    FROM poly_tdk_tarif 
                                    WHERE hcid = 0 AND fgid = ".$record_reg['fgid']." AND ttid = $ttid_anastesi AND ptiid = {$ptiid_anastesi} 
                                      AND DATE(periode_start) <= DATE('".$periode_date."') AND COALESCE(tarif_tdk,0) > 0
                                      AND is_active = 't'
                                    ORDER BY periode_start DESC
                                    LIMIT 1";          

              $rs_pttid_anastesi = $base->dbQuery($sql_pttid_anastesi);
              $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
              $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];
                    
              # kalau masih kosong coba cek tarif group standard
              if( ($tarif_pttid_anastesi == null) || ($tarif_pttid_anastesi < 1) )
              {
                $sql_pttid_anastesi = "SELECT pttid,tarif_tdk 
                                      FROM poly_tdk_tarif 
                                      WHERE hcid = 0 AND fgid = 1 AND ttid = $ttid_anastesi
                                        AND ptiid = {$ptiid_anastesi} AND DATE(periode_start) <= DATE('".$periode_date."')
                                        AND COALESCE(tarif_tdk,0) > 0
                                        AND is_active = 't'
                                      ORDER BY periode_start DESC
                                      LIMIT 1";
                $rs_pttid_anastesi  = $base->dbQuery($sql_pttid_anastesi);
                $tarif_pttid_anastesi  = $rs_pttid_anastesi->fields['tarif_tdk'];
                $pttid_anastesi = $rs_pttid_anastesi->fields['pttid'];  
              }

              $record_anas = array();
              $record_anas['regpid']          = $newregpid;
              $record_anas['did']             = '342';
              $record_anas['jumlah']          = '1';
              $record_anas['kebijakan_tarif'] = '1';
              $record_anas['create_id']       = $create_id;
              $record_anas['create_time']     = 'now()';
              $record_anas['ptiid']           = $ptiid_anastesi;
              $record_anas['pttid']           = $pttid_anastesi;
              $record_anas['doctor_id']       = $dr_anas;
              $sql_anas                       = "SELECT * FROM patient_tindakan WHERE ptid = -1";
              $rs_anas                        = $base->dbquery($sql_anas);
              $sql_loc_anas                   = $base->db->getInsertSql($rs_anas,$record_anas);
              $rs_loc_endoskopi               = $base->dbquery($sql_loc_anas);
            }
          }
          # e : tambahan dokter anastesi

        }

        #Eswl

        if($this->get_var('eswl') != ''){

          $record_eswl['regpid']          = $newregpid;
          $record_eswl['did']           = '331';
          $record_eswl['doctor_id']       = $doc_rawat;
          $record_eswl['ptiid']         = $this->get_var('eswl');
          $record_eswl['pttid']         = $base->dbGetOne("SELECT d.pttid 
                                           FROM poly_tdk_tarif d 
                                           WHERE d.ptiid = ".$this->get_var('eswl')." AND d.periode_start <= 'now()' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = ".$record_reg['fgid']." AND d.ttid = 1
                                           ORDER BY d.periode_start DESC LIMIT 1");
          $record_eswl['jumlah']          = '1';
          $record_eswl['kebijakan_tarif']     = '1';
          $record_eswl['create_id']         = $create_id;
          $record_eswl['create_time']       = 'now()';
          $sql_eswl = "select * from patient_tindakan where ptid = -1";
          $rs_eswl = $base->dbquery($sql_eswl);
          $sql_loc_eswl = $base->db->getInsertSql($rs_eswl,$record_eswl);
          $rs_loc_eswl = $base->dbquery($sql_loc_eswl);

        }

        #Cathlab

        if($this->get_var('cathlab') != ''){

          $record_cathlab['regpid']         = $newregpid;
          $record_cathlab['did']            = '466';
          $record_cathlab['doctor_id']        = $doc_rawat;
          $record_cathlab['ptiid']          = $this->get_var('cathlab');
          $record_cathlab['pttid']          = $base->dbGetOne("SELECT d.pttid 
                                           FROM poly_tdk_tarif d 
                                           WHERE d.ptiid = ".$this->get_var('cathlab')." AND d.periode_start <= 'now()' AND d.is_active IS TRUE AND d.hcid = 0 AND d.fgid = ".$record_reg['fgid']." AND d.ttid = 1
                                           ORDER BY d.periode_start DESC LIMIT 1");
          $record_cathlab['jumlah']         = '1';
          $record_cathlab['kebijakan_tarif']      = '1';
          $record_cathlab['create_id']        = $create_id;
          $record_cathlab['create_time']        = 'now()';
          $sql_cathlab                = "select * from patient_tindakan where ptid = -1";
          $rs_cathlab                 = $base->dbquery($sql_cathlab);
          $sql_loc_cathlab              = $base->db->getInsertSql($rs_cathlab,$record_cathlab);
          $rs_loc_cathlab               = $base->dbquery($sql_loc_cathlab);

        }

        
      } else  {
        $emsg = $base->db->errormsg();
        $base->db->rollBackTrans();

        $this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=patient_admit_odc&tipe=7&cmd=admit_odc&pid=".$pid."\");</script>");
      }
      
    
/*    $regpid = $base->dbgetOne("SELECT CURRVAL('regpatient_regpid_seq')");
    if($this->get_var('pasien_tipe')=='perusahaan')
    {
      die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$regpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
    }
*/    
    /*
    die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
    */
    /*die("<script language='javascript'>window.location.replace('?mod=patient_inside&".MYSID."');</script>");*/

    $regnum = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$newregpid);
    die("<script language='javascript'>window.top.location.replace('index5.php#m/patient/registration_detail/?pid=".$pid."&regpid=".$newregpid."&regnum=".$regnum."&".MYSID."');</script>");
  }/*}}}*/
  
  function sub_list_registrasi_odc($base)/*{{{*/
  {
    $d = new dateparse;
    $tpl = $base->_get_tpl('patient_registrasi_lab.html');
    $tpl->defineDynamicBlock('row');

    if ($this->errmsg != '')
    {
      $tpl->assign('ERRMSG',$this->errmsg . "<br>");
    }
    else
    {
      $tpl->assign('ERRMSG',"");
    }

    $regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);

    $sql = "SELECT a.*,c.name_real,c.name_marga,d.name_formal,
            (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
            (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

    $sql = "SELECT b.tdkname,b.ptiid
            FROM poly_tdk_sub a,poly_tdk_list b 
            WHERE a.ptsid=b.ptsid AND a.did='{$rs->fields['current_dept_nr']}'";
    $rs2 = $base->dbquery($sql);
    $tdk = $rs2->getMenu2('ptiid','',false,false,0,'class=textbox');

    $tpl->assign(array(
      'NOREG' => $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
      'NAME_UNIT' => $rs->fields['name_formal'],
      'NAME_REAL' => $rs->fields['name_real'],
      'NAME_FAMILY' => $rs->fields['name_marga'],
      'RUANG' => $rs->fields['namabed'],
      'DOCTOR_ID' => $rs->fields['doctor_id'],
      'TINDAK' => $tdk,
      'REGPID'=> $regpid,
      'PID'=> $this->get_var('pid'),
      'SID' => MYSID,
      'NAME_DOKTER' => $rs->fields['nama_dokter']));

    $sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname
            FROM regpatient a,patient_registrasi_lab b,person c,department d,poly_tdk_list e
            WHERE 
            (a.regpid={$regpid} AND a.regpid=b.regpid AND a.doctor_id=c.pid 
             AND a.current_dept_nr=d.did AND b.ptiid=e.ptiid)
            ORDER BY b.tgl_registrasi_lab";
    $rs = $base->dbquery($sql);
    $this->_fill_static_registrasi_odc($base,$tpl);
    //list registrasi_lab
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++) 
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs->EOF)
    {       
      $tpl->assignDynamic('row',array(
          'KDID'    => $rs->fields['kdid'],         
          'REGPID'  => $regpid,
          'DATE' => $d->dbtstamp2string($rs->fields['tgl_registrasi_lab']),
          'ACT' => '&nbsp;' . $rs->fields['tdkname'],
          'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'],
          'TIME'   => $rs->userTimeStamp($rs->fields['tgl_registrasi_lab'],'H:i'),
          'SID' => MYSID
          ));     
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $this->tpl = $tpl;
  }/*}}}*/

  //==============================private==================
  function get_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('patient_lab_form.html');
    $tpl2->defineDynamicBlock('row');

    $tpl2->Assign(array(
          'PID' =>  $this->get_var('pid'),
          'TIPE'  =>  $this->get_var('tipe')
          ));
    //sql header
    $pid = $this->get_var('pid');
    $sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=$pid";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $tpl2->assign(array(
            'VNORM' =>  $this->get_medical_record_id($pid),
            'VNPASIEN'  =>  ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
            'VALAMAT' =>  $rs->fields['addr_str']
            ));
    }
    //lab test group
    $sql = "SELECT lpgid,lpgrname FROM lab_paramgroup";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

    $i = 1;$maxelement=0;
    while (!$rs->EOF)
    {
      $tpl3 = $base->_get_tpl('patient_lab_group.html');
      $tpl3->defineDynamicBlock('row');
      $tpl3->assign('GROUP',$rs->fields['lpgrname']);
      $sql = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpgid='{$rs->fields['lpgid']}' AND a.lpid=b.lpid";
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        $tpl3->assign('row','');
      }
      while (!$rs2->EOF)
      {
        $tpl3->assignDynamic('row',array(
          'PARAM'=> $rs2->fields['lpname'],
          'LTPID' => $rs2->fields['ltpid'],
          'VHRG'  => $rs2->fields['test_price']
          ));
        $tpl3->parseConcatDynamic('row');
        $rs2->moveNext();
        $maxelement++;
      }
      $tpl2->assignDynamic('row',"P".$i,$tpl3->parsedPage());
      if ($i == 4)
      {
        $i=1;
        $tpl2->parseConcatDynamic('row');
      }
      else 
      {
        $i++;
      }
      $rs->moveNext();
    }
    if ($i <= 4)
    {
      for ($j=$i;$j<=4;$j++)
      {
        $tpl2->assignDynamic('row',"P".$j,'&nbsp;');
      }
      $tpl2->parseConcatDynamic('row');
    }
    $tpl2->assign('MAXELEMENT',$maxelement);
    
    return $tpl2->parsedPage();
  }/*}}}*/

  function _fill_static_registrasi_odc($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Rehab($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='odc'";
    $rs = $base->dbquery($sql);

    $tpl->assign(array(
      'REGISTRASI'  => $base->getLang('REGISTRASI ONE DAY CARE (ODC)'),
      'PID'  => $this->get_var('pid'),
      //'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      'VANTRI' => ' '.$jml,
      'NOURUT' => $num,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),
      'TUTUP'   => $base->getLang('Tutup'),
    'Dalam Brawijaya' =>$base->getLang('Dalam rs'),
    'Luar Brawijaya'  =>$base->getLang('luar rs'),
      'SID' => MYSID
    ));
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_Rehab($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.jmid) 
           FROM jangmed_order a,regpatient b
           WHERE 
            a.did=(SELECT c.did FROM department c WHERE c.dept_code='odc') AND 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours')";
    return $base->dbGetOne($sql);
  }/*}}}*/

  function sub_value_param($base) /*{{{*/
  {
    $this->sub_admit_lab($base);
  }/*}}}*/
  
   function __addnew_or_dari_perjanjian($base,$pid,$regpid,$poid)/*{{{*/
  {
  // if($_SESSION['userdata']->pid==1)$base->db->debug = true;
    $sql="SELECT * from perjanjian_operasi where poid={$poid}";
    
    $ok = $base->dbQuery("UPDATE perjanjian_operasi SET regpid=$regpid WHERE poid={$poid}");
    
    $rs=$base->dbQuery($sql);
    $doc_id =$rs->fields['dr_operator'];
        $doc_id1 ='';     
    $doc_id_anas = $rs->fields['dr_anas'];  
        $nurses = ''; 
        //$omloop = $this->get_var('omloop');
       // $anastesi =$rs->fields['dr_operator'];
        $is_her =$this->get_var('is_her','f');
    $orrid=$rs->fields['orrid'];
    $or_tdk=$rs->fields['otdkid'];
    $diagnosa=$rs->fields['diagnosa'];
  
    $msg = "";
    
    if($orrid == '') $msg = $base->getLang('Ruangan belum dipilih.');
    //if($this->get_var('otid') == '') $msg = $base->getLang('Tipe Operasi belum dipilih.');
    //if($this->get_var('utid') == '') $msg = $base->getLang('Tipe Penggunaan belum dipilih.');
    if($or_tdk == '') $msg = $base->getLang('Tindakan belum dipilih.');
    if($doc_id=='') $msg = $base->getLang('Dokter Operator belum dipilih.');
    
    if($msg!="")
      die("<script>alert('".$msg."');window.location.replace('?mod=order_or&cmd=order_or_perjanjian_add&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
    
    $tgl =$rs->fields['tgl_operasi'].' '.$rs->fields['jam_operasi'];
    $tdkname = $base->dbGetOne("SELECT tdkname FROM or_tindakan WHERE otdkid=$or_tdk");
    //$tgl_selesai = $this->get_var('y2').'-'.$this->get_var('m2').'-'.$this->get_var('d2').' '.$this->get_var('h2').':'.$this->get_var('i2').':00';
  
    $base->db->beginTrans();
    
    // ORDER    
    $record = array();
        $tmpooid=$base->dbGetOne("SELECT max(ooid) as ooid from or_order where regpid='".$regpid."'");  
     
    //$record['ooid'] = $ooid;
    $record['is_odc'] = 'f';
    $record['regpid'] = $regpid;
    $record['doctor_id'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
    $record['tgl_operasi'] = $tgl;
    $record['log_operasi'] = $this->get_var('otdiagnosa');
    $record['hcid'] = 0;    
    $record['create_id'] = $_SESSION['userdata']->pid;  
    $record['modify_id'] = $_SESSION['userdata']->pid;    
    $record['orrid'] = $orrid;
    $record['otdkid'] =$or_tdk;                
    $record['log_operasi'] =$diagnosa;
    $record['program_ok'] =$tdkname;
    $record['doc_op'] =$doc_id;
    //$record['or_type'] = $this->get_var('otid');
    //$record['use_type'] = $this->get_var('utid');
    //$record['tgl_selesai'] = $tgl_selesai;
    //$record['aoid'] =$this->get_var('oaid');
    $ooid = $base->dbgetone("SELECT NEXTVAL('or_order_ooid_seq')"); 
    $record['ooid'] = $ooid;
    $sql = "SELECT * FROM or_order WHERE ooid= -1";
    $rs = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs,$record);
    $ok = $base->dbquery($sql);          
    
    
    
    // TINDAKAN
    $ootid = $base->dbgetone("SELECT NEXTVAL('or_order_tdk_ootid_seq')");
    $recordtdk['ooid']         = $ooid;
    $recordtdk['ootid']      = $ootid;
    $recordtdk['otdkid']     = $or_tdk; 
    $recordtdk['tgl_tindakan'] = $tgl;
    $recordtdk['hcid']         = 0; 
    $recordtdk['create_id']    = $_SESSION['userdata']->pid;    
    $recordtdk['modify_id']    = $_SESSION['userdata']->pid;    
    $recordtdk['mode']         = 0;     
  //  $recordtdk['is_her']         = $is_her;   
    $recordtdk['discount']         = 100; 
       // $recordtdk['or_type'] = $this->get_var('otid'); //dadang  
    //$recordtdk['oaid']  =$this->get_var('oaid');//dadang
    //$recordtdk['keterangan_her']  =$this->get_var('keteranganher');//dadang
    if($ok) 
    {           
      $sql = "SELECT * FROM or_order_tdk WHERE ootid= -1";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$recordtdk);          
      $ok  = $base->dbquery($sql);  
    }
    
    // DOKTER OPERATOR
    
      if($doc_id1!='')
    {
        $persen=50;
    }
    else
    {
      $persen=100;
    }
    
    $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter,docref_id) VALUES($doc_id,$ooid,'f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,$persen,1,$doc_id)";
    $ok = $base->dbquery($sql);   
    
    if($doc_id1!='')
    {
        $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter,docref_id) VALUES($doc_id1,$ooid,'f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,$persen,1,$doc_id1)";
        $ok = $base->dbquery($sql);   
    }
    // DOKTER ANASTESI
    if ($doc_id_anas!='') {
      $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_anastesi,is_asisten,modify_id,create_id,ootid,prosentase,status_dokter) VALUES($doc_id_anas,$ooid,'t','f',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,100,2)";
      $ok = $base->dbquery($sql); 
    }
         if($nurses!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($nurses,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,3)";
        $ok = $base->dbquery($sql);       
      
         }
         
     if($omloop!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($omloop,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,10)";
        $ok = $base->dbquery($sql);       
      
         }
         
          if($anastesi!='')
         {
            $sql = "INSERT INTO or_order_dokter(doctor_id,ooid,is_asisten,modify_id,create_id,ootid,status_dokter) VALUES($anastesi,$ooid,'t',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$ootid,4)";
        $ok = $base->dbquery($sql);       
      
         }
  //  $sql = "UPDATE or_order SET is_valid = 't' WHERE ooid = ".$ooid;
    //$ok = $base->dbquery($sql); 
    
    if($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('END OF DEBUGING');
    } 
    
    if($ok) 
    {
      $base->db->commitTrans();
      die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid={$pid}&regpid={$regpid}&tipe=7&".MYSID."');</script>");
    }
    else
    {
      $base->db->rollBackTrans();
      die("<script>alert('Gagal menyimpan data.');window.close();</script>");
    } 
  }/*}}}*/
  
}
?>

