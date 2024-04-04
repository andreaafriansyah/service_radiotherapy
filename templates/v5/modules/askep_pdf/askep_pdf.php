<?php

  include(dirname(__FILE__)."/../tera.php");

  class askep_pdf extends tera
  {
    private $relpath;
    private $jwt;

    function __construct(&$base)
    {
      $this->tera($base);

      $this->relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
      $this->jwt = create_token(null,300);
    }

    function run(&$base)
    {
      check_login($base);

      $base->dbsetMode(ADODB_FETCH_ASSOC);

      $submenu = $this->get_var('cmd');
      
      if (method_exists($this,"sub_{$submenu}")
      && (!eregi('run',$submenu))) {
        $func = "sub_{$submenu}";
        $this->$func($base);
      } else {
        $this->sub_list_askep_pdf($base);
      }
    }

    function sub_list_askep_pdf(&$base)
    {
      $tpl = $base->_get_tpl('modules/askep_pdf/list_askep_pdf.html');

      $tpl->defineDynamicBlock(array('row'));

      $askepList = $this->getAskepList($base);

      if ($askepList->EOF) {
        $tpl->assign('row', "
          <tr>
            <td colspan=8 align=\"center\" style=\"color: maroon;\">".$base->getLang('Data Tidak ditemukan')."</td>
          </tr>
        ");
      }

      while(!$askepList->EOF) {
        $askepIsEmpty = false;
        $tpl = $this->assignRowListAskep($askepList, $tpl);
        $tpl->parseConcatDynamic('row');
        $askepList->moveNext();
      }

      $statusql = $base->dbQuery("SELECT 'Aktif' as texts, 't' as value 
                                  UNION SELECT 'Nonaktif', 'f'
                                ");

      $tipesql = $base->dbQuery("SELECT 'Inpatient' as texts, 'Inpatient' as value 
                                  UNION SELECT 'Outpatient', 'Outpatient'
                                  UNION SELECT 'Semua', 'Semua'
                                ");

      $askepConfig = $base->dbQuery("SELECT data FROM configs_rs WHERE confname LIKE '%ip_askep_pdf_client%'");

      $status = $this->get_var('status');
      $tipe = $this->get_var('tipe');

      $tpl->assign(array(
        'RELPATH' => $this->relpath,
        'JWT' => $this->jwt,
        'ASKEP_CLIENT_URL' => $askepConfig->fields['data'],
        'STATUS' => $statusql->getMenu2('status', $status,true,0,false,'class="form-control" style="height: 2.2em;"'),
        'TIPE' => $tipesql->getMenu2('tipe', $status,true,0,false,'class="form-control" style="height: 2.2em;"'),
      ));

      $tpl->echoParsedPage();
    }

    function sub_upload_pdf(&$base)
    {
      $tpl = $base->_get_tpl('modules/askep_pdf/upload_pdf.html');

      $queryPerawatan = "SELECT 'Rawat Jalan' AS a,'f' AS b UNION ALL SELECT 'Rawat Inap','t' UNION ALL SELECT 'Semua',''";
      $tipePerawatan = $base->dbquery($queryPerawatan);

      $queryKategori = "SELECT nama_kategori, akid FROM askep_kategori";
      $kategori = $base->dbquery($queryKategori);

      $queryProvider = "SELECT description, asmid FROM appsubmodule WHERE amid=34";
      $provider = $base->dbquery($queryProvider);

      $askepConfig = $base->dbQuery("SELECT data FROM configs_rs WHERE confname LIKE '%ip_askep_pdf_server%'");

      $tpl->assign([
        'RELPATH' => $this->relpath,
        'JWT' => $this->jwt,
        // 'PROVIDER' => $provider->getMenu2('apid', $rs->fields['apid'],true,0,false,'id="apid" class="form-control"'),
        'PROVIDER' => $provider->getMenu2('prov_mod[]', $rs->fields['apid'],false,0,false,'id="prov_mod" multiple class="form-control" '),
        'KATEGORI' => $kategori->getMenu2('akid', 2,false,0,false,'id="akid" class="form-control"'),
        'ASKEP_URL' => $askepConfig->fields['data'],
        'TIPE_PERAWATAN' => $tipePerawatan->getMenu2('is_inpatient', true,false,0,false,'id="is_inpatient"'),
        'USER_ID' => $this->S['userdata']->pid,
      ]);

      $tpl->echoParsedPage();
    }

    function sub_change_status_askep(&$base)
    {
      $askepListId = $this->get_var("alid");
      $aktif = $base->dbGetOne("SELECT is_active FROM askep_list WHERE alid = ".$askepListId);
      switch ($aktif) {
        case 't':
          $set = 'f';
          $notif = 'Dinonaktifkan';
          break;

        case 'f':
          $set = 't';
          $notif = 'Diaktifkan';
          break;
      }

      $update = $base->dbQuery("UPDATE askep_list SET is_active = '".$set."' WHERE alid = ".$askepListId);
      die("<script language='javascript'>window.alert('Askep Berhasil ".$notif."');document.location='index5.php#m/askep_pdf/?cmd=list_askep_pdf&".MYSID."';</script>");
    }

    private static function getAskepList(&$base)
    {
      $query = "SELECT 
            a.alid, a.is_active, a.iform, a.listcode, a.listname, a.is_inpatient,
            to_char(a.create_time, 'DD-MM-YYYY HH24:MI:SS') AS create_time,
            b.nama_kategori,
            COALESCE(c.wgname,'All') as nama_provider, c.wgid AS apid,
            (CASE WHEN d.alid > 0 THEN TRUE ELSE FALSE END) as is_used
          FROM askep_list a 
          LEFT JOIN askep_kategori b ON (a.akid=b.akid) 
          LEFT JOIN web_group c ON (a.apid=c.wgid)
          LEFT JOIN askep_data_list d ON (a.alid=d.alid)
          WHERE is_upload = 't'
          GROUP BY 
            a.alid, a.is_active, a.listcode, a.listname, a.create_time,
            b.nama_kategori, nama_provider, c.wgid, d.alid
          ORDER BY a.create_time";

      return $base->dbQuery($query);
    }

    private static function assignRowListAskep($data, $tpl)
    {
      $trcolor = '';
      $tipe = '';

      switch ($data->fields['is_inpatient']) {
        case 't':
          $tipe = 'Inpatient';
          break;
        
        case 'f':
          $tipe = 'Outpatient';
          break;

        default:
          $tipe = '';
      }

      $isUsed = $data->fields['is_used'];
      if ($isUsed == "t") {
        $trcolor = 'background-color: #baefff';
      }

      $isActive = $data->fields['is_active'];
      if($isActive == "f") {
        $trcolor = 'background-color: #f1c8c8;';
      }

      $tpl->assignDynamic('row', [
        'KODE' => $data->fields['listcode'],
        'TIPE' => $tipe,
        'STATUS' => $status,
        'IFORM'=> $data->fields['iform'],
        'KAT'=> $data->fields['nama_kategori'],
        'PROV'=> $data->fields['nama_provider'],
        'NAMA'=> $data->fields['listname'],
        'LAST' => $data->fields['create_time'],
        'CMD' => "<a title=\"View\" class=\"toggle-view-modal\" data-listname=\"{$data->fields['listname']}\" data-alid=\"{$data->fields['alid']}\"><i class=\"fa fa-eye\"></i></a> &nbsp; 
                  <a onClick=\"if (confirm('Change Status?')) {location.href='#m/askep_pdf/?cmd=change_status_askep&alid={$data->fields['alid']}';}\" 
                    title=\"Enable/Disable\"><i class=\"fa fa-unlock-alt\"></i>
                  </a>",
        'TRSTYLE' => $trcolor,
        'STATUS'  => $isActive,
        'USED_STATUS' => $isUsed,
        'ACTIVE_STATUS' => $isActive,
      ]);

      return $tpl;
    }
  }

  auto_exec(__FILE__);
