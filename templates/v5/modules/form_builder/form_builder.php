<?php

  include(dirname(__FILE__)."/../tera.php");
  
  class form_builder extends tera
  {
    
    function __construct(&$base)
    {
      $this->tera($base);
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
        $this->sub_list_askep($base);
        //die(json_encode(array('success'=>false)));
    }

    function sub_build_askep (&$base)/*{{{*/
    {
      $tpl = $base->_get_tpl('modules/form_builder/form_builder.html');

      $alid = intval($this->get_var('alid'));
      $rs = $base->dbquery("SELECT * FROM askep_list WHERE alid=$alid");

      $copy = $this->get_var('copy');
      if ($copy == 'yes')
      {
        //$sql = "SELECT * FROM askep_list WHERE 1=2";
        //$rsn = $base->dbquery($sql);
        //$rs->fields['alid'] = null;
        unset($rs->fields['modify_time']);
        unset($rs->fields['create_time']);
        unset($rs->fields['alid']);
        $rs->fields['listname'] .= ' (copy)';
        $rs->fields['listcode'] .= '-'. rand(99,9999);
        $rs->fields['create_id'] = $this->S['userdata']->pid;
        $rs->fields['modify_id'] = $rs->fields['create_id'];
        $sqli = $base->db->getInsertSQL($rs, $rs->fields);
        $base->db->beginTrans();
        $base->dbquery($sqli);
        $alid = $base->dbGetOne("SELECT currval('askep_list_alid_seq')");
        $base->db->commitTrans();
      }


      //$sql = "SELECT  nama_provider, apid FROM askep_provider ORDER BY urutan";
      $sql = "SELECT description, asmid FROM appsubmodule WHERE amid=34";
      $rsp = $base->dbquery($sql);

      $sql = "SELECT nama_kategori, akid FROM askep_kategori";
      $rsk = $base->dbquery($sql);

      $sql = "SELECT 'Rawat Jalan' AS a,'f' AS b UNION ALL SELECT 'Rawat Inap','t' UNION ALL SELECT 'Semua',''";
      $rst = $base->dbquery($sql);

      $isUsed = $base->dbGetone("SELECT alid FROM askep_data_list WHERE alid = '{$alid}'");
      // if ($isUsed == "" || $alid == '') {
        $saveBtn = '<button id="save" class="btn btn-primary" onclick="FormBuilder.save()" type="button">Save</button>';
      // } else {
      //   $saveBtn = '<i class="text-danger">*Form sudah digunakan transaksi, silahkan nonaktifkan form ini lalu buat form baru bila ada perubahan format form</i>';
      // }

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'url'     => $kcfg['url'] . 'index5.php#templates/v5/modules',
        'JSON_DATA'     => htmlentities($rs->fields['form_data']),
        'ALID'     => $alid,
        'RND'     => rand(999,99999),
        // 'PROV'    => $rsp->getMenu2('apid', $rs->fields['apid'],true,0,false,'id="apid"'),
        'CB_PROV'     => $rsp->getMenu2('prov_mod[]', $rs->fields['apid'],false,0,false,'id="prov_mod" multiple class="form-control" '), //update cv 140421
        'KAT'     => $rsk->getMenu2('akid', $rs->fields['akid'],false,0,false,'id="akid" class="form-control" style="height: 2.2em;"'),
        'TIPE'     => $rst->getMenu2('is_inpatient', $rs->fields['is_inpatient'],false,0,false,'id="is_inpatient"'),
        'ASKEP_FORM' => $rs->fields['listname'],
        'LISTCODE' => $rs->fields['listcode'],
        'KODE_SATUSEHAT' => $rs->fields['kode_askep_satuseshat'],
        'DOKUMEN_SATUSEHAT' => $rs->fields['is_satusehat'] ? 'checked' : '',
        'IFORM' => $rs->fields['iform'],
        'SAVE_BUTTON' => $saveBtn
      ));

      $tpl->echoParsedPage();
    }/*}}}*/

    function sub_apiGetProvider($base)/*{{{*/
    {
      $alid = intval($this->get_var('alid'));
      $sql = "SELECT a.asmid, b.description AS provider FROM askep_provider_module a, appsubmodule b WHERE a.asmid=b.asmid AND a.alid=".$alid;
      $rs = $base->db->Execute($sql);

      $data = array();

      while (! $rs->EOF )
      {
          $data[] = $rs->fields;

          $rs->MoveNext();
      }

      header("Content-type:application/json");
      die(json_encode($data));
    }/*}}}*/

    function sub_apiSaveProvider (&$base)/*{{{*/
    {
      // $base->db->debug = true;
      $alid = intval($this->get_var('alid'));
      $prov_mod = $this->get_var('prov_mod');
      // myprint_r($prov_mod);

      if(isset($prov_mod) && $alid!='')
      {
        $cek_alid = $base->dbGetOne("SELECT COUNT(apmid) FROM askep_provider_module WHERE alid = ".$alid);
        if($cek_alid > 0){
          $sql = "DELETE FROM askep_provider_module WHERE alid=".$alid;
          
            $ok = $base->dbquery($sql);
        }

        if(is_array($prov_mod)){//kalo di select baru di insert, kalo gak ada yg di select berarti di kosongkan meskipun di atas sudah di hapus
          foreach($prov_mod  AS $k => $data)
          { 
            foreach($data AS $v => $val){
              if($val!='' && @intval($val)>0){
                  $listcode = $base->dbGetOne("SELECT listcode FROM askep_list WHERE alid={$alid}"); //update cv 030521
                  $sql = "INSERT INTO askep_provider_module (alid,listcode,asmid) VALUES ({$alid},'{$listcode}',{$val})";
                  
                    $ok = $base->dbquery($sql);
              }
            }
          }
        }
      }
      // E : add cv 160421, update multiple providers

      //print_r($this->Q);
      //print_r($this->P);

      $base->db->beginTrans();

      $base->kcfg['soft_error'] = true;
      $base->kcfg['debug_level'] = 1;

      //$err = ''; pindah keatas
      //$ok = $base->dbquery($sql, $err);

      if ($ok && $base->db->debug != true)
      {
        $base->db->commitTrans();
        $ret = array('ret'=>'ok');
      }
      else
      {
        $base->db->rollbackTrans();
        $ret = array('ret'=>'error/debug', 'msg'=>$err);
      }

      echo json_encode($ret);
      exit;
    }/*}}}*/

    function sub_apiGetAskepForm (&$base)/*{{{*/
    {
      $alid = intval($this->get_var('alid'));
      $sql = "SELECT form_data FROM askep_list WHERE alid=$alid";
      return $base->dbGetOne($sql);
    }/*}}}*/

    function sub_apiSaveAskepForm (&$base)/*{{{*/
    {
      $alid = intval($this->get_var('alid'));
      $akid = intval($this->get_var('akid'));
      $apid = intval($this->get_var('apid'));
      $iform = strval($this->get_var('iform'));
      $data = $this->get_var('data');
      $listname = $this->get_var('listname');
      $kode = $this->get_var('kode');
      $prov_mod = $this->get_var('prov_mod'); 
      $kode_askep_satuseshat = $this->get_var('kode_satusehat', null, 'string');
      $is_satusehat = $this->get_var('dokumen_satusehat');

      if ($kode == '' || $kode == 'auto') $kode = rand(99,9999) .'-'. rand(999,999999);

      $sqla = "SELECT COUNT ('alid') from askep_list WHERE lower(iform) = lower('$iform') AND is_active IS TRUE AND alid != $alid";
      $check = $base->dbGetone($sqla);

      if ($check > 0) {
        $ret = array('ret'=>'error/debug', 'msg'=> 'Inisial Form sudah digunakan untuk form lain. Harap nonaktifkan form lain terlebih dahulu.');
        die(json_encode($ret));
      }

      if ($kode == '' || $kode == 'auto') $kode = rand(99,9999) .'-'. rand(999,999999);
      $ok = true;
      $sql = "SELECT * FROM askep_list WHERE alid=$alid";
      $rs = $base->dbquery($sql);

      if ($akid==2) {
        $is_scan    = 't';
        $link_askep = '';
        $link_scan  = '#m/patient/patient_medical_document/?cmd=form_askep_scan';
      } else {
        $is_scan    = 'f';
        $link_askep ='#m/patient/patient_medical_document/?cmd=askep_form';
        $link_scan  ='';
      }

      if($alid==''){
        $alid = $base->dbGetOne("SELECT nextval('askep_list_alid_seq')");
      }

      $rec = array(
        'alid' => $alid,
        'akid' => $akid,
        'apid' => $apid,
        'form_data' => $data,
        'listname' => $listname,
        'listcode' => $kode,
        'is_inpatient' => $this->get_var('is_inpatient',null),
        'is_form_builder' => 't',
        'is_scan' => $is_scan,
        'link_askep' => $link_askep,
        'link_scan' => $link_scan,
        'create_id' => $this->S['userdata']->pid,
        'modify_id' => $this->S['userdata']->pid,
        'iform' => $iform,
        'kode_askep_satuseshat' => $kode_askep_satuseshat,
        'is_satusehat' => $is_satusehat
      );


      if ($rs->EOF)
      {
        $sql = $base->db->getInsertSQL($rs, $rec);
      }
      else
      {
        $sql = $base->db->getUpdateSQL($rs, $rec);
      }

      if($sql!='')
      $ok = $base->dbquery($sql);
      if(isset($prov_mod) && $alid!='')
      {
        $cek_alid = $base->dbGetOne("SELECT COUNT(apmid) FROM askep_provider_module WHERE alid = ".$alid);
        if($cek_alid > 0){
          $sql = "DELETE FROM askep_provider_module WHERE alid=".$alid;
          if($ok)
            $ok = $base->dbquery($sql);
        }

        if(is_array($prov_mod)){//kalo di select baru di insert, kalo gak ada yg di select berarti di kosongkan meskipun di atas sudah di hapus
          foreach($prov_mod  AS $k => $data)
          { 
            foreach($data AS $v => $val){
              if($val!='' && @intval($val)>0){
                  $listcode = $base->dbGetOne("SELECT listcode FROM askep_list WHERE alid={$alid}"); //update cv 030521
                  $sql = "INSERT INTO askep_provider_module (alid,listcode,asmid) VALUES ({$alid},'{$listcode}',{$val})";
                  if($ok)
                    $ok = $base->dbquery($sql);
              }
            }
          }
        }
      }

      //print_r($this->Q);
      //print_r($this->P);

      $base->db->beginTrans();

      $base->kcfg['soft_error'] = true;
      $base->kcfg['debug_level'] = 1;

      // $err = '';
      // $ok = $base->dbquery($sql);


      if ($ok && $base->db->debug != true)
      {
        $base->db->commitTrans();
        $ret = array('ret'=>'ok');
      }
      else
      {
        $err = $base->db->errormsg();
        $base->db->rollbackTrans();
        $ret = array('ret'=>'error/debug', 'msg'=>$err);
      }

      echo json_encode($ret);
      exit;
    }/*}}}*/

    function sub_list_askep (&$base)/*{{{*/
    {
      $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $tpl = $base->_get_tpl('modules/form_builder/list_askep.html');
      
      $jwt = create_token(null,300);

      $tpl->defineDynamicBlock(array('row'));
      $sql = "SELECT a.*, to_char(a.modify_time, 'DD-MM-YYYY HH24:MI:SS') AS modify_time0, b.nama_kategori,
              COALESCE(STRING_AGG(DISTINCT d.description, ', '), 'All') AS nama_provider, c.wgid AS apid, a.listname
          FROM askep_list a 
          LEFT JOIN askep_kategori b ON a.akid = b.akid 
          LEFT JOIN web_group c ON a.apid = c.wgid
          LEFT JOIN askep_provider_module apm ON a.alid = apm.alid
          LEFT JOIN appsubmodule d ON apm.asmid = d.asmid 
          WHERE is_form_builder = 't'
          GROUP BY a.alid, a.urutan, a.modify_time, c.wgid, a.listname, b.nama_kategori  
          ORDER BY a.urutan ASC, a.listname ASC";
      $rs = $base->dbquery($sql);
      while (!$rs->EOF)
      {
        if ($rs->fields['is_inpatient'] == 't')
          $tipe = 'Inpatient';
        elseif ($rs->fields['is_inpatient'] == 'f')
          $tipe = 'Outpatient';
        else
          $tipe = 'Semua';

        if ($rs->fields['is_valid']=='t') 
        {
          $status = 'Enabled';
        }
        else
        {
          $status = 'Disabled';
         }

  $isActive = $base->dbGetone("SELECT is_active FROM askep_list WHERE alid = '{$rs->fields['alid']}'");
        if($isActive == "t") {
          $trcolor = '';
          $active_status = 't';
        } else {
          $trcolor = 'background-color: #f1c8c8;';
          $active_status = 'f';
        }
          $editCondition = "href=\"#m/form_builder/?cmd=build_askep&alid={$rs->fields['alid']}\"";

  $isUsed = $base->dbGetone("SELECT alid FROM askep_data_list WHERE alid = '{$rs->fields['alid']}'");
        if($isUsed == "") {
          $isUsedStatus = 'f';
        } else {
          if ($this->S['userdata']->pid != 1) $editCondition = 'href="javascript:void(0);" onclick="disableEdit();"';
          $trcolor = 'background-color: #baefff';
          $isUsedStatus = 't';
        }
        $tpl->assignDynamic('row',array(
          'ALID' => $rs->fields['alid'],
          'KODE' => $rs->fields['listcode'],
          'TIPE' => $tipe,
          'IFORM' => $rs->fields['iform'],
          'URUTAN' => $rs->fields['urutan'],
          'STATUS' => $status,
          'KAT'=> $rs->fields['nama_kategori'],
          'PROV'=> $rs->fields['nama_provider'],
          'NAMA'=> $rs->fields['listname'],
          'LAST' => $rs->fields['modify_time0'],
          // 'CMD' => "<a {$editCondition} href=\"#m/form_builder/?cmd=build_askep&alid={$rs->fields['alid']}\" title=\"Edit\"><i class=\"fa fa-edit\"></i></a> &nbsp; <a title=\"Create New Copy\" onCLick=\"if (confirm('Create New (Copy) ?')) location.href='#m/form_builder/?cmd=build_askep&alid={$rs->fields['alid']}&copy=yes';\"><i class=\"fa fa-copy\"></i></a> &nbsp; <a href=\"#m/form_builder/?cmd=build_print_askep&alid={$rs->fields['alid']}\" title=\"Print Editor\"><i class=\"fa fa-print\"></i></a> &nbsp; <a onClick=\"if (confirm('Change Status?')) {location.href='#m/form_builder/?cmd=change_status_askep&alid={$rs->fields['alid']}';}\" title=\"Enable/Disable\"><i class=\"fa fa-unlock-alt\"></i></a>",
          'CMD' => "<a {$editCondition} href=\"#m/form_builder/?cmd=build_askep&alid={$rs->fields['alid']}\" title=\"Edit\"><i class=\"fa fa-edit\"></i></a> &nbsp; <a title=\"Create New Copy\" onCLick=\"if (confirm('Create New (Copy) ?')) location.href='#m/form_builder/?cmd=build_askep&alid={$rs->fields['alid']}&copy=yes';\"><i class=\"fa fa-copy\"></i></a> &nbsp; <a onClick=\"if (confirm('Change Status?')) {location.href='#m/form_builder/?cmd=change_status_askep&alid={$rs->fields['alid']}';}\" title=\"Enable/Disable\"><i class=\"fa fa-unlock-alt\"></i></a>",
  'TRSTYLE' => $trcolor,
  'STATUS'  => $isActive,
  'USED_STATUS' => $isUsedStatus,
  'ACTIVE_STATUS' => $active_status
  ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }


      $statusql = $base->dbQuery("SELECT 'Aktif' as texts, 't' as value 
                                  UNION SELECT 'Nonaktif', 'f'
                                ");

      $tipesql = $base->dbQuery("SELECT 'Inpatient' as texts, 'Inpatient' as value 
                                  UNION SELECT 'Outpatient', 'Outpatient'
                                  UNION SELECT 'Semua', 'Semua'
                                ");

      $status = $this->get_var('status','t');
      $tipe = $this->get_var('tipe');

      $sql = "SELECT description, asmid FROM appsubmodule WHERE amid=34"; //update cv 29092020
      $rsp = $base->dbquery($sql);
      $cbx = "";
      while (!$rsp->EOF) {
        $cbx .= "<input type=\"checkbox\" name=\"provider\" class=\"provider\" value=\"{$rsp->fields['asmid']}\"> {$rsp->fields['description']}<br>";
        $rsp->moveNext();
      }

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'url'     => $kcfg['url'] . 'index5.php#templates/v5/modules',
        'CBX'     => $cbx,
        'JWT'     => $jwt,
        'STATUS'    => $statusql->getMenu2('status', $status,true,0,false,'class="form-control" style="height: 2.2em;"'),
        'TIPE'    => $tipesql->getMenu2('tipe', $status,true,0,false,'class="form-control" style="height: 2.2em;"'),
      ));


      $tpl->echoParsedPage();

    }/*}}}*/

    function sub_build_print_askep (&$base)/*{{{*/
    {
      $tpl = $base->_get_tpl('modules/form_builder/print_builder.html');

      $alid = intval($this->get_var('alid'));
      $rs = $base->dbquery("SELECT * FROM askep_list a
          LEFT JOIN askep_provider b ON (a.apid=b.apid)
          LEFT JOIN askep_kategori c ON (a.akid=c.akid)
          WHERE a.alid=$alid");

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
        'url'     => $kcfg['url'] . 'index5.php#templates/v5/modules',
        'JSON_DATA'     => $rs->fields['form_data'],
        'ALID'     => $alid,
        'RND'     => rand(999,99999),
        'ASKEP_FORM' => $rs->fields['listname'],
        'PRINT_DATA' => $rs->fields['print_data'],
        'LISTCODE' => $rs->fields['listcode'],
        'PROV' => $rs->fields['nama_provider'],
        'KAT' => $rs->fields['nama_kategori'],
        'TIPE' => $rs->fields['is_inpatient']=='t' ? 'Rawat Inap':'Rawat Jalan',
      ));

      $tpl->echoParsedPage();
    }/*}}}*/

    function sub_apiSaveAskepPrint (&$base)/*{{{*/
    {
      //$base->db->debug = true;
      $alid = intval($this->get_var('alid'));
      $data = $this->get_var('data');
      $sql = "SELECT print_data,create_id,modify_id FROM askep_list WHERE alid=$alid";
      $rs = $base->dbquery($sql);
      $rec = array(
        'print_data' => $data,
        'create_id' => $this->S['userdata']->pid,
        'modify_id' => $this->S['userdata']->pid,
      );

      //$sql = $base->db->getUpdateSQL($rs, $rec);
      $sql = "UPDATE askep_list SET print_data=?, create_id=?, modify_id=?,modify_time=NOW() WHERE alid=?";

      $base->db->beginTrans();

      $base->kcfg['soft_error'] = true;
      $base->kcfg['debug_level'] = 1;

      //echo $sql;
      //print_r($rec);
      //print_r($rs);
      $param = array($data,$this->S['userdata']->pid,$this->S['userdata']->pid, $alid);

      $err = '';
      $ok = $base->db->Execute($sql, $param);

      if ($ok && $base->db->debug != true)
      {
        $base->db->commitTrans();
        $ret = array('ret'=>'ok');
      }
      else
      {
        $base->db->rollbackTrans();
        $ret = array('ret'=>'error/debug', 'msg'=>$ok);
      }

      echo json_encode($ret);
      exit;
    }/*}}}*/

    function sub_change_status_askep($base)
    {
  $alid = $this->get_var('alid');
    $aktif = $base->dbGetOne("SELECT is_active FROM askep_list WHERE alid = ".$alid);
    if ($aktif == 't') {
      $set = 'f';
      $notif = 'Dinonaktifkan';
    }else{
      $set = 't';
      $notif = 'Diaktifkan';
    }
    $update = $base->dbQuery("UPDATE askep_list SET is_active = '".$set."' WHERE alid = ".$alid);
    die("<script language='javascript'>window.alert('Form Askep Berhasil ".$notif."');document.location='index5.php#m/form_builder/?cmd=list_askep&".MYSID."';</script>");  
    }

    /**
     * fungsi list_group_provider
     * created by cv 190421
    **/
    function sub_group_provider($base)/*{{{*/
    {
      //if($this->S['userdata']->pid==1) $base->db->debug=true;
      $relpath = $base->kcfg['relpath'];
      $tpl = $base->_get_tpl('modules/form_builder/list_group_provider.html');
      $jwt = create_token(null,300);
      $nama_group = $this->get_var('nama_group','');

      $tpl->defineDynamicBlock(array('row'));
			
			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$rs_did = $base->dbQuery("SELECT did, name_formal FROM department");
			$did_list = $rs_did->GetAssoc();
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

      $sql = "SELECT a.*, (CASE WHEN a.modify_time IS NULL THEN get_name(a.create_id) ELSE get_name(a.modify_id) END) AS user_edit FROM askep_provider_group a WHERE 1=1 /*AND a.is_active IS TRUE*/ ORDER BY a.apgname";

      $rs = $base->dbquery($sql);

      //add cv 18082020
      if($rs->EOF)
        $tpl->Assign('row','');

      while (!$rs->EOF)
      {
        $apg_detail = unserialize($rs->fields['apg_detail']);
        $nr = 0;
        unset($gprov);
        unset($dprov);

        $group_did = json_decode($rs->fields['did_detail']);
        $gdid_list = array();
        foreach ($group_did as $gdid) {
          $did = $gdid->did;
          if ($did == 18) $k = 1;
          else if (in_array($did, array(5, 40, 107))) $k = 2;
          else $k = 3;
          $gdid_list[$k][] = $did;
        }
        $mst_gdid = array(
          '1' => 'IGD',
          '2' => 'RAWAT INAP',
          '3' => 'RAWAT JALAN',
        );
        foreach ($gdid_list as $k => $v) {
          $dprov .= '<strong>[&nbsp;&nbsp;'.$mst_gdid[$k].'&nbsp;&nbsp;]</strong>'.'<br>';
          foreach ($v as $did) {
            $dprov .= "<div style='margin-left:20px;'>".$did_list[$did].'</div>'  ;
          }
        }

       // echo "<br>".$rs->fields['apgid']." ".$rs->fields['apgname']; $this->myprint_r($apg_detail);
        if (is_array($apg_detail)){
          foreach($apg_detail as $k =>$v)
          {
            $v =explode('^^^',$v); // asmid = $v[0], listcode = $v[1]
            //echo " | asmid : ".$v[0]." alid : ".$v[1];
            $apm = $base->dbquery("SELECT a.alid, a.asmid, b.description AS provider, c.listname
                                    FROM askep_provider_module a
                                    INNER JOIN appsubmodule b ON (a.asmid=b.asmid)
                                    INNER JOIN askep_list c ON (a.alid=c.alid)
                                    WHERE b.amid=34 AND a.asmid=".$v[0]." AND a.listcode='".$v[1]."'
                                    ORDER BY b.description, c.listname ");

            $mod =  ($v[0] != $apm->fields['asmid'])? '': '<strong>[&nbsp;&nbsp;'.$apm->fields['provider'].'&nbsp;&nbsp;]</strong>'.'<br>';
            if($asmid_old == $v[0] && $nr >0 ) $mod ='';

            $gprov .= $mod."<div style='margin-left:20px;'>".$apm->fields['listname'].'</div>'  ;
            $asmid_old = $v[0];
            $nr++;
          }
        }

        $vlast = ($rs->fields['modify_time'])? date('d F Y H:i:s',strtotime($rs->fields['modify_time'])) : date('d F Y H:i:s',strtotime($rs->fields['create_time']));

        $icon_status = ($rs->fields['is_active']=='t')? 'fa fa-unlock' : 'fa fa-lock';

        $tpl->assignDynamic('row', array(
          'VNAMA'   => $rs->fields['apgname'],
          'VAPGID'  => $rs->fields['apgid'],
          'VGPROV'  => $gprov,
          'VLAST'   => $vlast."<br> [by ".$rs->fields['user_edit']."]",
          'VSTATUS' => ($rs->fields['is_active']=='t')? 'Active' : 'Inactive',
          'VCMD'    => "<a onclick=\"NewWindow('#m/form_builder/?cmd=build_group_provider&apgid={$rs->fields['apgid']}','new','1200','800','yes')\" title=\"Edit\"><i class=\"fa fa-edit\"></i></a> &nbsp;&nbsp;&nbsp; <a onClick=\"if (confirm('Change Status?')) {change_status({$rs->fields['apgid']},'{$rs->fields['is_active']}');}\" title=\"Active/inactive\"><i class=\"".$icon_status."\"></i></a>",
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->assign(array(
        'RELPATH' => $base->kcfg['relpath'] ,
        'url'     => $base->kcfg['relpath'] . '/modules',
        'JWT'     => $jwt,
      ));

      $tpl->echoParsedPage();
    }/*}}}*/

    /**
     * fungsi build_group_provider
     * created by cv 200421
    **/
    function sub_build_group_provider($base)/*{{{*/
    {
      //if($this->S['userdata']->pid==1) $base->db->debug=true;
      $tpl = $base->_get_tpl('modules/form_builder/build_group_provider.html');
      $tpl->defineDynamicBlock(array('row'));
      $tpl->defineDynamicBlock(array('row_dept'));
      $alid = intval($this->get_var('alid'));
      $listcode = intval($this->get_var('listcode'));
      $apgid= intval($this->get_var('apgid'));
      $act = ($apgid !='')? 'edit':'add';

      $name ='';
      $show_del ='display:none;';

      if($apgid){
        $sql_gr = "SELECT apgname, apg_detail,did_detail FROM askep_provider_group WHERE apgid=".$apgid;
        $rs_gr = $base->dbquery($sql_gr);
        $name_gr = $rs_gr->fields['apgname'];
        $arr_did = json_decode($rs_gr->fields['did_detail']);
        $show_del = '';
      }


      $tpl->assign(array(
        'VAPGID'=>$apgid,
        'VACT' =>$act,
        'VNAMA_GROUP' => $name_gr,
        'SHOW_DEL'=>$show_del,
        'SID' => MYSID,

        'RELPATH' => $base->kcfg['relpath'] ,
        'url'     => $base->kcfg['relpath'] . '/modules',
        'JSON_DATA'     => htmlentities($rs->fields['form_data']),
        'ALID'     => $alid,
        'RND'     => rand(999,99999),
        'ASKEP_FORM' => $rs->fields['listname'],
        'LISTCODE' => $rs->fields['listcode'],
        'BASE_URL' => $base->kcfg['url'] ,

      ));

      
      $sql = "SELECT did,name_short,
              case 
                when did = 18 then '1'
                when did IN (5,40,107) then '2'
                else '3'
              end as tipe_dept
              from department where is_inactive is false ORDER BY tipe_dept";
      $data_dept = $base->dbquery($sql);
      if($data_dept->EOF)
      {
        $tpl->assign('row_dept','');
      }else{
        $jml_igd = $jml_ranap = $jml_rajal = 0;
        $no_igd = $no_ranap = $no_rajal = 0;
        foreach ($data_dept as $key => $val) {
          if ($val['tipe_dept']=='1') {
            $jml_igd++;
          }
          if ($val['tipe_dept']=='2') {
            $jml_ranap++;
          }
          if ($val['tipe_dept']=='3') {
            $jml_rajal++;
          }

            // $this->myprint_r($arr_did);
          if (is_array($arr_did)) {
            if (in_array((object)array('did' => $val['did']), $arr_did)) {
              if ($val['tipe_dept'] == '1') {
                $no_igd++;
              }elseif ($val['tipe_dept'] == '2') {
                $no_ranap++;
              }elseif ($val['tipe_dept'] == '3') {
                $no_rajal++;
              }
            }
          }

        }
        $data_dept->moveFirst();
        while(!$data_dept->EOF)
        {
          
          if ($data_dept->fields['tipe_dept'] == '1') {
            $label_tipe = 'IGD';
          }elseif ($data_dept->fields['tipe_dept'] == '2') {
            $label_tipe = 'RAWAT INAP';
          }else{
            $label_tipe = 'RAWAT JALAN';
          }

          if (is_array($arr_did)) {
            if (in_array((object)array('did' => $data_dept->fields['did']), $arr_did)) {
              $check = 'checked';
            }else{
              $check = '';
            }
          }
          // echo "igd:".$no_igd."<br>";
          // echo "ranap:".$no_ranap."<br>";
          // echo "rajal:".$no_rajal."<br>";
          if ($tipe != $data_dept->fields['tipe_dept']) {
            $chk = '';
            if ($no_igd==$jml_igd && $data_dept->fields['tipe_dept'] == '1') {
              $chk = 'checked';
            }
            if ($no_ranap==$jml_ranap && $data_dept->fields['tipe_dept'] == '2') {
              $chk = 'checked';
            }
            if ($no_rajal==$jml_rajal && $data_dept->fields['tipe_dept'] == '3') {
              $chk = 'checked';
            }
            $tpl->assignDynamic('row_dept',array(
                'VMOD'      =>"<tr><td align=\"left\" class=\"linebuttom_grey\" bgcolor=\"#E2E2E2\"><a id=\"show_".$data_dept->fields['tipe_dept']."\" href=\"#\" onClick=\"showDetailDept(this,'".$data_dept->fields['tipe_dept']."','f');return false;\" style=\"margin-right:5px;\">[+]</a><a href=\"#\" id=\"hide_".$data_dept->fields['tipe_dept']."\" onClick=\"showDetailDept(this,'".$data_dept->fields['tipe_dept']."','t');return false;\" style=\"margin-right:5px;display:none\">[-]</a><input type=\"checkbox\" name=\"dept[".$data_dept->fields['tipe_dept']."]\" id=\"dept[".$data_dept->fields['tipe_dept']."]\" onclick=\"selAllDept(this,'".$data_dept->fields['tipe_dept']."');\" style=\"margin-right:5px;\" ".$chk."><strong>".$label_tipe."</strong></td></tr>\r\n",
                'VSUBMOD'   =>"<tr style=\"display:none;\" class=\"detail_".$data_dept->fields['tipe_dept']."\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"did[]\" value=\"".$data_dept->fields['did']."\" class=\"small_checkbox chk_".$data_dept->fields['tipe_dept']."\" style=\"margin-right:5px;\" ".$check.">".$data_dept->fields['name_short']."</td></tr>\r\n",
                'VDESC'     =>$label_tipe,
            ));
          }else{
            $tpl->assignDynamic('row_dept',array(
                'VMOD'      =>'',
                'VSUBMOD'   =>"<tr style=\"display:none;\" class=\"detail_".$data_dept->fields['tipe_dept']."\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"did[]\" value=\"".$data_dept->fields['did']."\" class=\"small_checkbox chk_".$data_dept->fields['tipe_dept']."\" style=\"margin-right:5px;\" ".$check.">".$data_dept->fields['name_short']."</td></tr>\r\n",
                'VDESC'     =>$data_dept->fields['name_short'],
            ));
          }
          $tipe = $data_dept->fields['tipe_dept'];
          $chk = '';
          $tpl->parseConcatDynamic('row_dept');
          $data_dept->moveNext();
        }
      }
      

      $sql = "SELECT a.apmid ,a.asmid, b.description AS provider, a.alid, c.listcode, c.listname
              FROM askep_provider_module a
              INNER JOIN appsubmodule b ON (a.asmid=b.asmid)
              INNER JOIN askep_list c ON (a.alid=c.alid)
              WHERE b.amid=34
              ORDER BY b.description, c.listname";
      $rss= $base->db->Execute($sql);
      $jml_row= $rss->RecordCount();

      $rs = $base->dbquery($sql);

      if($rs->EOF)
      {
        $tpl->assign('row','');
      }
      $cek="f";
      $no=-1;
      while(!$rs->EOF)
      {
        $max=$base->dbGetOne("SELECT COUNT(asmid) FROM askep_provider_module WHERE asmid=".$rs->fields['asmid']." ");

        //kebutuhan untuk checked
        $alid_apg=array();
        if($apgid != '')
        {
          $alid_apg = unserialize($rs_gr->fields['apg_detail']);
          $listcode = $rs->fields['listcode'];
          if (is_array($alid_apg)){
            foreach($alid_apg as $v => $k)
            {
              $cek_data = explode('^^^',$k); #$cek_data[0]=asmid, $cek_data[1]=listcode
              ($cek_data[1] == $listcode && $cek_data[0] == $rs->fields['asmid'])? $check ="CHECKED" : $check ="";
              if ($cek_data[1]==$listcode && $cek_data[0] == $rs->fields['asmid']) break;
            }
          }
        }
        if($jml_row % 2 == '0')
        {
          $jml_baris = $jml_row / 2;
        }else{
          $jml_baris = ceil($jml_row / 2) ;
        }

        for($a=0;$a<3;$a++)
        {
          ($a == 0 )?$tr = "<tr>": $tr = "";
          ($a == 2 )?$tre = "</tr>": $tre = "";

          if($asmid == $rs->fields['asmid'] )
          {

            $tpl->assignDynamic('row',array(
                'TR'        =>$tr,
                'TRE'       =>$tre,
                'VMOD'      =>'',
                'VSUBMOD'   =>"<tr style=\"display:none;\" id=\"trc[".$no."][".($mo)."]\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"listcode[]\" id=\"t[$no][$mo]\" value=\"{VASMID}^^^{VLISTCODE}\" onClick=\"toogle_parent($no,$max);\" class=\"small_checkbox\" style=\"margin-right:5px;\" {CHECK}>{VDESC}</td></tr>\r\n",
                'VDESC'     =>$rs->fields['listname'],
                'VLISTCODE' =>$rs->fields['listcode'],
                'VASMID'    =>$rs->fields['asmid'],
                'CHECK'     =>$check
            ));

          }else{

            $temp_maxparent=0;
            if (is_array($alid_apg)){
              foreach($alid_apg as $v => $k)
              {
                $cek_data = explode('^^^',$k);
                if ($cek_data[0]==$rs->fields['asmid']) $temp_maxparent++;
              }
            }

            ($temp_maxparent==$max)?$check1="CHECKED" : $check1="";
            $mo=0;
            $no++;
            $tpl->assignDynamic('row',array(
                'TR'        =>'',
                'TRE'       =>'',
                'VMOD'      =>"<tr><td align=\"left\" class=\"linebuttom_grey\" bgcolor=\"#E2E2E2\"><a href=\"#\" onClick=\"showHide($no,$max,this);return false;\" style=\"margin-right:5px;\">[+]</a><input type=\"checkbox\" name=\"asmid[{VASMID}]\" id=\"t[$no][$mo]\" value=\"{VASMID}\" $check1 onclick=\"toogle_child(this,$no,$max);\" style=\"margin-right:5px;\"><strong>".$rs->fields['provider']."</strong></td></tr>\r\n",
                'VSUBMOD'   =>"<tr style=\"display:none;\" id=\"trc[".$no."][".($mo+1)."]\"><td align=\"left\" class=\"linebuttom_grey\">&nbsp;&nbsp;&nbsp;&nbsp;<input type=\"checkbox\" name=\"listcode[]\" id=\"t[$no][".($mo+1)."]\" value=\"{VASMID}^^^{VLISTCODE}\" {CHECK} onClick=\"toogle_parent($no,$max);\" class=\"small_checkbox\" style=\"margin-right:5px;\">{VDESC}</td></tr>\r\n",
                'VDESC'     =>$rs->fields['listname'],
                'VASMID'    =>$rs->fields['asmid'],
                'VLISTCODE' =>$rs->fields['listcode'],
                'CHECK'     =>$check
            ));
            $mo++;

          }
        }
        $mo++;
        $asmid = $rs->fields['asmid'];
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

      $tpl->echoParsedPage();
      //$this->echo_page($base, $tpl);
    }/*}}}*/

    /**
     * fungsi build_group_provider_act
     * created by cv 220421
    **/
    function sub_build_group_provider_act($base)/*{{{*/
    {
      // if($this->S['userdata']->pid==1) $base->db->debug=true;
      $act        = $this->get_var('act');
      $apgid      = @intval($this->get_var('apgid'));
      $apgname    = $this->get_var('nama_group');
      //$alid       = $this->P['alid'];
      $listcode       = $this->P['listcode'];
      $did       = $this->P['did'];
      $is_active  = $this->get_var('is_active','t');
      //$apg_detail = serialize($alid);
      $apg_detail = serialize($listcode);
      // $did_detail = serialize($did);

      foreach ($did as $key => $val) {
        $did_detail[$key]['did'] = $val;
      }

      $did_detail = json_encode($did_detail);

      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $ok = true;
      $err = '';

      //nama group provider tidak boleh kosong
      if($apgid=='' && $apgname==''){
        $base->db->rollBackTrans();
        $ret = array('ret'=>'error', 'msg'=>'Nama group provider wajib di isi, tambah gagal !');
        echo json_encode($ret);
        exit;
      }

      if($act =='add')
      {
        //cek jika dah ada alert
        $jml = $base->dbgetone("SELECT count(*) as JML FROM askep_provider_group WHERE UPPER(TRIM(apgname)) LIKE upper(TRIM('$apgname'))");
        if($jml>0){
            $base->db->rollBackTrans();
            $ret = array('ret'=>'error', 'msg'=>'Group provider dengan nama "'.$apgname.'" sudah ada, tambah gagal !');
            echo json_encode($ret);
            exit;
        }
        $sqli = "INSERT INTO askep_provider_group(apgname,apg_detail,did_detail,create_id) values ('$apgname','$apg_detail','$did_detail',".$this->S['userdata']->pid.")";
        if($ok) $ok = $base->dbquery($sqli,$err);

      }elseif($act =='edit'){
        $sqlu = "UPDATE askep_provider_group SET apgname='$apgname', apg_detail='$apg_detail', did_detail='$did_detail', modify_id=".$this->S['userdata']->pid.", modify_time='".date('Y-m-d H:i:s')."' WHERE apgid='".$apgid."'";
        if($ok) $ok = $base->dbquery($sqlu,$err);

      }elseif($act =='delete'){
        $sqld = "DELETE FROM askep_provider_group WHERE apgid='".$apgid."'";
        if($ok) $ok = $base->dbquery($sqld,$err);
      }elseif($act =='update_status'){
        //echo "edit status";
        $is_active = ($is_active=='t')? 'f':'t';
        $sqld = "UPDATE askep_provider_group SET is_active='{$is_active}' WHERE apgid='".$apgid."'";
        if($ok) $ok = $base->dbquery($sqld,$err);
      }

      /*********************** DEBUG ***********************/
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        $ret = array('ret'=>'debug', 'msg'=>'END OF DEBUG');
        $base->kcfg['soft_error'] = false;
        echo json_encode($ret);
        exit;
      }
      /*********************** DEBUG ***********************/

      if($ok)
      {
        $base->db->commitTrans();
        $ret = array('ret'=>'ok', 'msg'=>'Process successful');
      }else{
        $base->db->rollBackTrans();
        $ret = array('ret'=>'error/debug', 'msg'=>'Process failed... sql error :'.$err);
      }

      $base->kcfg['soft_error'] = false;

      echo json_encode($ret);
      exit;

    }/*}}}*/

  }

  auto_exec(__FILE__);
