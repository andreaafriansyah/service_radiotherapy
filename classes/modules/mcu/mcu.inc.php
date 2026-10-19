<?php
/**
 * @author ary andriansyah 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class mcu extends modules
{
	var $tpl = "";
	var $modname = "Medical Check Up";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function mcu(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Medical Check Up: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Medical Check Up: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    	$tpl->assign('IMG','medical checkup');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_menu_mcu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
    
		$menus = array(
			$base->getLang('Daftar Pasien') => array('pasien_terdaftar.png','?mod=mcu&cmd=list_pasien_mcu&' . MYSID),
			$base->getLang('Daftar MCU Masal') => array('corporate.png','?mod=mcu_perusahaan&cmd=list_registrasi_perusahaan&' . MYSID),
			$base->getLang('Upload Pasien MCU') => array('uploads.png','?mod=mcu_upload&cmd=form_upload&' .MYSID),
		);

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl);
          
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_menu_mcu_setup($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu_sub.html");
		$tpl->defineDynamicBlock('lst');
    	$tpl->Assign(array(
      'SUBMODULENAME' => 'Setup MCU'));
		$menus = array(
			$base->getLang('Daftar Paket') => '?mod=mcu_sub_setup&cmd=list_paket_mcu&' . MYSID,
			$base->getLang('Setup Module') => '?mod=mcu_sub_setup&cmd=mcu_setup_module&' . MYSID,
		);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
             );
			$tpl->parseConcatDynamic('lst');
		}
          
		//$this->tpl =& $tpl;
	}/*}}}*/

  function sub_list_pasien_mcu ($base) /*{{{*/
  {
    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $xls = $this->get_var('xls');
    if ($xls=='t'){
        $tpl      = $base->_get_tpl('mcu_pasien_list_xls.html');
        header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=mcu_pasien_list.'.xls);
    }else{
    	$tpl = $base->_get_tpl("mcu_pasien_list.html");
    }


    $d = New DateParse;
    $tpl->defineDynamicBlock('row');
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $pid = $this->get_var('pid');
    $norm = str_replace('-', '', $pid);
    $noreg = $this->get_var('no_reg');
    $name_real = trim($this->get_var('name_real'));
    $status_tag = $this->get_var('status_tag', 1);
    $dokter = $this->get_var('dokter');
    $ifirm_id = $this->get_var('ifirm_id');
    $mpid = $this->get_var('mpid');

    $this->_fill_static_patient_mcu($base, $tpl);

        $sql = "SELECT a.nama, a.pid FROM list_dokter a LEFT JOIN doctor_dept b ON a.empid = b.empid WHERE b.did = 43 AND a.is_dead = 'f' AND a.is_discharged = 'f' ORDER BY UPPER(a.nama)";
        $rs = $base->dbQuery($sql);
        $combo_dokter = $rs->GetMenu2('dokter', $dokter, true, false, 0, 'class="textbox" id="dokter"');

        $sql_tag = "SELECT 'Semua' AS name, 1 AS id UNION ALL
              SELECT 'Belum Lunas' AS name, 2 AS id UNION ALL
              SELECT 'Sudah Lunas' AS name, 3 AS id";
        $rs_tag = $base->dbQuery($sql_tag);
        $combo_tag = $rs_tag->GetMenu2('status_tag', $status_tag, false, false, 0, "class='textbox' id='status_tag'");

    $rsf = $base->dbQuery("SELECT ifirm_name,ifirm_id FROM insurance_firm WHERE is_del = 'f' ORDER BY ifirm_name");
		$cbpenjamin = $rsf->GetMenu2('ifirm_id', $ifirm_id, true, false, 0, "class='textbox' id='ifirm_id'");    

		$rsp = $base->dbQuery("SELECT paket_name,mpid FROM mcu_paket WHERE is_active = 't' ORDER BY paket_name");
		$cbpaket = $rsp->GetMenu2('mpid', $mpid, true, false, 0, "class='textbox' id='mpid'");    

    $tpl->assign(array(
      'vpid'      => $pid,
      'vnoreg'    => $noreg,
      'vname_real'  => $name_real,
      'DLIST'     => $combo_dokter,
      'COMBO_TAGIHAN' => $combo_tag,
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'CBPENJAMIN'      => $cbpenjamin,
      'CBPAKET'      => $cbpaket,
      'sid'     => MYSID,
    ));

    $addsql = "";
    $addsql .= $pid ? " AND a.pid = ".$norm : "";
    $addsql .= $noreg ? " AND b.no_reg = '$noreg'" : "";
    $addsql .= $name_real ? " AND LOWER(a.name_real || b.nama_bebas) LIKE LOWER('%$name_real%')" : "";
    $addsql .= $dokter ? " AND b.doctor_id = ".$dokter : "";
    $addsql .= $tgl1 != '' && $tgl2 != '' ? " AND DATE(c.create_time) BETWEEN DATE('$tgl1') AND DATE('$tgl2')" : "";
    $addsql .= $ifirm_id ? " AND b.ifirm_id = ".$ifirm_id : "";
    $addsql .= $mpid ? " AND c.mpid = ".$mpid : "";

        $addsql2 = "";
        if ($status_tag != 1)
        {
          if ($status_tag == 2)
            $addsql2 .= " WHERE y.is_closed IS NOT TRUE";
          else
            $addsql2 .= " WHERE y.is_closed IS TRUE ";
        }

    $sql = "SELECT y.*
        FROM (SELECT x.*, f.is_closed, (CASE WHEN f.is_closed IS TRUE THEN 'Sudah Lunas' ELSE 'Belum Lunas' END) AS status_bayar
          FROM (SELECT b.doctor_id, (CASE WHEN b.doctor_id IS NOT NULL THEN (SELECT name_real FROM person WHERE pid = b.doctor_id) ELSE '-' END) AS nmdokter,
              a.name_real, a.name_family, a.name_marga, a.pid, a.addr_str, a.sex, b.ifirm_id, b.regpid, b.reg_date, b.alamat_bebas,
              b.current_dept_nr, b.is_inpatient, b.is_icu, get_department_name(b.current_dept_nr) AS dept, b.nama_bebas, b.sex_bebas,
              b.current_bed_nr, b.surat_jamin_masuk, b.surat_jamin_nomor, b.urutan, d.paket_name, d.mpid, e.bpid,
              (CASE WHEN c.regpid IN (SELECT regpid FROM mcu_firm_d GROUP BY regpid) THEN 't' ELSE 'f' END) as is_perusahaan,b.title_bebas,a.title
							, b.no_reg
            FROM person a
            JOIN regpatient b ON a.pid = b.pid
            JOIN mcu_pasien c ON b.regpid = c.regpid
            JOIN mcu_paket d ON d.mpid = c.mpid
            JOIN (SELECT a.bpid, COALESCE(a.from_regpid, a.regpid) AS regpid, a.bill_id
              FROM bill_patient_row a
              WHERE a.bphid = 32) e ON e.regpid = c.regpid AND e.bill_id = c.mpaid
            WHERE b.is_perjanjian = 'f' AND b.current_dept_nr = '27' $addsql
            ORDER BY b.regpid DESC) x
          LEFT JOIN (SELECT a.is_closed, a.regpid, a.bpid FROM bill_patient a) f ON x.bpid = f.bpid) y
        $addsql2
        ";

      // echo "<pre>".$sql."</pre>";

    // halaman
        if (!empty($this->P)) $arr = $this->P;
        elseif (!empty($this->Q)) $arr = $this->Q;

        foreach ($arr as $k => $v)
          if ($k != 'row' && $k != 'mod') $add_link .= "&cmd=list_pasien_mcu&&".$k."=".$v;

        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;

        $p = New TeraNavbar($base, 'row');
        $p->show_page_num = false; // ngga ada nomor halaman biar querynya cepat ...
        $maxnum = $base->kcfg['maxnum'];
        if ($xls == 't')
          $rs = $base->dbQuery($sql); // ngga ada paging
        else
          $rs = $p->Execute($sql, $maxnum, $maxnum);

        $l = "";
        $links = $p->getlinks("all", "on");
        if (count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";

            $tpl->assign('PREVNEXT', $l);
        }
        else $tpl->assign('PREVNEXT', '');

    if ($rs->EOF) $tpl->assign('row', '<tr><td colspan=5>'.$base->getLang('Tidak Ada Data Pasien').'</td></tr>');
    else
    {
      $nos = ($this->get_var('row') * $maxnum) + 1;
      while (!$rs->EOF)
      {
        if ($rs->fields['is_inpatient'] == 't')
        {
          $sqlx = "SELECT b.room_prefix || '' || b.room_nr AS ruang
              FROM hotel_bed a, hotel_room b, hotel_class c
              WHERE b.hrid = a.hrid AND c.hcid = b.hcid AND a.hbid = ".$rs->fields['current_bed_nr'];
          $vdept = $base->dbGetOne($sqlx);
        }
        else $vdept = $rs->fields['dept'];

        $vprshn = "-";
        $sjm = '-';
        $tarif_paket = 0;
        $fgid = 1;
          if ($rs->fields['ifirm_id'] != '')
        {
          $sql = "SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id'];
          $vprshn = $base->dbGetOne($sql);

          if ($rs->fields['is_inpatient'] == 'f')
          {
            if ($rs->fields['surat_jamin_masuk'] == 'f')
              $sjm = '[<a href="?mod=patient_surat_jamin_masuk&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onClick="NewWindow(this.href, \'add_nomor_jamin\', 400, 200, \'no\');return false;">Masukan</a>]';
            else
              $sjm = $rs->fields['surat_jamin_nomor'];
          }

          $fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$rs->fields['ifirm_id']);
        }

        if ($rs->fields['mpid'] != '')
          $tarif_paket = $base->dbGetOne("SELECT tarif FROM mcu_paket_tarif WHERE fgid = $fgid AND mpid = ".$rs->fields['mpid']);

        if ($rs->fields['pid'] == 0) {
					$title = $rs->fields['title_bebas'] == '' ? '' : ','.$rs->fields['title_bebas'];
				}else{
					$title = $rs->fields['title'] == '' ? '' : ','.$rs->fields['title'];
				}

        $tpl->assignDynamic('row', array(
          'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
          'NU'      => $rs->fields['urutan'],
          'VNOS'      => $nos,
          'VSEXX'       => $this->get_sex($rs->fields['sex']),
                  'VSEX'        => $rs->fields['pid'] == 0 ? $this->get_sex_image($rs->fields['sex_bebas']) : $this->get_sex_image($rs->fields['sex']),
                  'VREG'        => $rs->fields['regpid'],
          'VPID'        => $rs->fields['pid'],
          'VNAMA'       =>( $rs->fields['pid'] == 0 ? $rs->fields['nama_bebas'] : ucwords($rs->fields['name_real']))."&nbsp;".ucwords($rs->fields['name_marga'])."".$title,
          'VALAMAT'     => $rs->fields['pid'] == 0 ? $rs->fields['alamat_bebas'] : $rs->fields['addr_str'],
                  'VDEPT'       => $vdept,
          'VTGL'        => $d->dbtstamp2stringlong($rs->fields['reg_date']),
          'VPRSHN'      => $vprshn,
          'VSRT_JAMIN'  => $sjm,
          'VPAKET'    => $rs->fields['paket_name'],
          'NMDOK'         => $rs->fields['nmdokter'],
          'VTARIF_PAKET'  => $xls == 't' ? $tarif_paket : $this->format_money($base, $tarif_paket),
          'VSTATUS_BAYAR' => $rs->fields['status_bayar'],
          'is_perusahaan' => $rs->fields['is_perusahaan'] == 't' ? 'Upload Perusahaan' : 'Pendaftaran Perorangan',
          'SID'     => MYSID,
          'VNOREG' => $rs->fields['no_reg'],
        ));

        $nos++;

        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }
    }

    $this->tpl = $tpl;
  } /*}}}*/	
	
	function _fill_static_patient_mcu($base,&$tpl)
    {
		$tpl->assign(array(
			'TITLE'		=>	$base->getLang('Daftar Pasien MCU'),
			'No.RM'		=>	$base->getLang('No. RMA'),
			'No.Urut'	=>	$base->getLang('No. Urut'),
			'Nama'		=>	$base->getLang('Nama'),
			'Alamat'	=>	$base->getLang('Alamat'),
			'Keterangan'=>	$base->getLang('Keterangan'),
			'Tgl.Masuk'	=>	$base->getLang('Tgl. Masuk'),
			'Perusahaan'=>	$base->getLang('Perusahaan'),
			'Surat_Jaminan'	=>	$base->getLang('Surat Jaminan'),
			'Paket' => $base->getLang('Paket'),
			'Nama' => $base->getLang('Nama'),
		));
	}

  function sub_list_paket_mcu($base)/*{{{*/
  {
	$from = $this->get_var('from');

	if ($from == 'crm')
		$tpl = $base->_get_tpl("crm_mcu_list.html");
	else
		$tpl = $base->_get_tpl("mcu_list.html");

	$tpl ->defineDynamicBlock('row');
	$st = $this->get_var('st');
  $cari_nama = $this->get_var('cari_nama');
	if($st==""){
	$combo =  "<select name=\"st\" onChange=\"document.myform.submit();\"><option value=\"all\" selected>All</option><option value=\"t\" >Active</option><option value=\"f\">Not Active</option></select>";    	
	$st = 't';
	}

	if($st=="t")
		$combo =  "<select name=\"st\" ><option value=\"all\" >All</option><option value=\"t\" selected>Active</option><option value=\"f\">Not Active</option></select>";
	elseif($st=="f")
		$combo =  "<select name=\"st\"><option value=\"all\" >All</option><option value=\"t\">Active</option><option value=\"f\" selected>Not Active</option></select>";
	else
		$combo =  "<select name=\"st\"><option value=\"all\" selected>All</option><option value=\"t\">Active</option><option value=\"f\" >Not Active</option></select>";
    		
	$tpl->assign(array(
		'SID'=>MYSID,
		'Apakah_anda_yakin?'=>$base->getLang('Apakah anda yakin')." ?",
		'STATUS'=>$base->getLang('Status'),
		'VSTATUS'=>$combo,
    'VCARINAMA' => $cari_nama,
	));

  if($cari_nama!='')
    $sql_filter = " AND LOWER(paket_name) LIKE '%".strtolower($cari_nama)."%' ";

	if($st != "all")
		$sql_filter .=" AND is_active='$st'";
			
	$sql = "SELECT a.*, b.name_real 
	FROM mcu_paket a
	LEFT JOIN person b ON a.modify_id = b.pid
	WHERE 1=1 ".$sql_filter." ORDER BY paket_name";
			
	$rs=$base->dbquery($sql);
	$i=1;
	
	$dp = new dateparse;

	if($rs->EOF)
		$tpl->assign('row','<tr><td colspan="5" align="center" bgcolor="#FFFFFF">'.$base->getLang('Tidak Ada Paket Medical Check Up').'!</td></tr>');
		
	while(!$rs->EOF){
		$tgl_edit = $dp->dbtstamp2stringlong($rs->fields['modify_time']);
		$history_edit = strtoupper($rs->fields['name_real']).'<br><p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';

		$tpl->assignDynamic('row',array(
			'LISTCLASS' => ($rs->fields['is_active']=='f') ? 'class="red"' : '',
			'IMGHAPUS'	=> ($rs->fields['is_active']=='f') ? 'images/icon/approved.gif' : 'images/icon/cancel_admission.gif',
			'MODEACTIVE'=> ($rs->fields['is_active']=='f') ? 'active' : 'delete',
            'MODEACTIVEKET'=> ($rs->fields['is_active']=='f') ? 'Aktifkan Paket MCU' : 'Non-Aktifkan Paket MCU',
			'VBG'   =>($i%2==0)?'#E0E4E4':'#EEEEEE',
			'VNO'=>$i,            		
			'VNMP'=>$rs->fields['paket_name'],
			'VTARIF'=>$this->format_money($base,$rs->fields['tarif']),
			'VDIS'=>$rs->fields['discount'],
			'VTOT'=>'0',
			'VMPID'=>$rs->fields['mpid'],
			'SID'=> MYSID,
			'VHISTORY_EDIT' => $rs->fields['modify_time'] !='' ? $history_edit : '',
		));
		$i++;
		$rs->moveNext();
		$tpl->parseConcatDynamic('row');
	}
	
	$tpl->assign(array(
		'Daftar_Paket_MedicalCheckUp'	=> $base->getlang('Daftar Paket Medical Check Up'),
		'Nama_Paket'					=> $base->getlang('Nama Paket'),
		'Tambah_Paket'					=> $base->getlang('Tambah paket'),
		'Tarif'							=> $base->getlang('Tarif'),
		'Detail_Paket'					=> $base->getlang('Detil Paket'),
		'Hapus_Paket'					=> $base->getlang('Hapus Paket'),
		'VFROM'							=> $from,
	));
		
		
    $this->tpl =& $tpl;
  }/*}}}*/

  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
  /** kirim data paket MCU (satu atau beberapa, dari checkbox terpilih) ke Sales Force, dipanggil via AJAX */
  function sub_send_paket_mcu_salesforce($base)/*{{{*/
  {
    header('Content-Type: application/json');

    $mpid_raw = $this->get_var('mpid');
    $mpids = is_array($mpid_raw) ? $mpid_raw : array($mpid_raw);
    $mpids = array_unique(array_filter(array_map('intval', $mpids)));

    if (empty($mpids))
    {
      die(json_encode(array('ok' => false, 'msg' => 'Tidak ada paket yang dipilih.')));
    }

    // tarif = grup perusahaan JAMINAN. fgid dicari lewat fgname (bukan hardcode) supaya tetap benar
    // walau fgid JAMINAN beda antar RS.
    // ini sudah deal dealan dari awal konfirmasi ke user via kang fandi: paket MCU ambil ke JAMINAN rawat jalan
    $fgid_jaminan = $base->dbGetOne("SELECT fgid FROM firm_group WHERE TRIM(fgname) = TRIM('JAMINAN')");
    if (empty($fgid_jaminan))
    {
      die(json_encode(array('ok' => false, 'msg' => "Group Perusahaan 'JAMINAN' tidak ditemukan di firm_group.")));
    }

    $data = array();
    foreach ($mpids as $mpid)
    {
      $sql = "SELECT a.mpid, a.paket_name, a.is_active, a.salesforce_id, b.tarif
              FROM mcu_paket a
              LEFT JOIN mcu_paket_tarif b ON (b.mpid = a.mpid AND b.fgid = {$fgid_jaminan})
              WHERE a.mpid = ".$mpid;
      $rs = $base->dbQuery($sql);
      if ($rs->EOF) continue;

      // upsert: salesforce_id kosong -> Sales Force insert baru, terisi -> Sales Force update record yg sama
      $data[] = array(
        'paketId'      => (string) $rs->fields['mpid'],
        'paketName'    => $rs->fields['paket_name'],
        'totalTarif'   => (string) intval($rs->fields['tarif']),
        'isActive'     => ($rs->fields['is_active'] == 't'),
        'salesforceId' => $rs->fields['salesforce_id'] ? trim($rs->fields['salesforce_id']) : null,
      );
    }

    if (empty($data))
    {
      die(json_encode(array('ok' => false, 'msg' => 'Data paket tidak ditemukan.')));
    }

		$rsidmobile_v2 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rsidmobile_v2'");
    $result = $this->send_to_salesforce($base, 'SMHG_SF_002', $rsidmobile_v2, $data);

    // simpan balik Salesforce ID hasil upsert. Format tiap item recordIds: "{paketId} - {salesforceId}"
    if ($result['ok'] && !empty($result['body']['recordIds']) && is_array($result['body']['recordIds']))
    {
      foreach ($result['body']['recordIds'] as $entry)
      {
        $parts = explode(' - ', $entry, 2);
        if (count($parts) == 2)
        {
          $local_mpid = intval(trim($parts[0]));
          $sf_id      = trim($parts[1]);
          if ($local_mpid && $sf_id != '')
          {
            $base->dbQuery("UPDATE mcu_paket SET salesforce_id = '".pg_escape_string($sf_id)."' WHERE mpid = ".$local_mpid);
          }
        }
      }
    }

    die(json_encode($result));
  }/*}}}*/
  // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

  function sub_mcu_setup_module($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_module_view.html");
		$tpl ->defineDynamicBlock('row');
		
		$moduls_name = $this->get_var('module_name');

		$addsql = "";
		if($moduls_name!='')
		{
			$addsql .= " AND lower(a.module_name) like lower('%".$moduls_name."%')";
		}

		// $sql="SELECT * FROM mcu_module {$addsql} ORDER BY urutan";
		$sql = "SELECT a.is_need_doctor, a.mmid, a.module_name, a.cost_dr, a.sales_rs, a.tarif, a.keterangan, a.urutan,
				b.ptiid||' : '||b.tdkname AS ptiid, c.hdrname AS bphid, d.name_formal AS did, e.ttname AS ttid
			FROM mcu_module a
			LEFT JOIN poly_tdk_list b ON a.id_master = b.ptiid
			LEFT JOIN bill_patient_header c ON a.kategori_master = c.bphid
			LEFT JOIN department d ON a.did = d.did
			LEFT JOIN tariff_type e ON a.ttid = e.ttid
			WHERE 1=1 {$addsql}
			ORDER BY urutan";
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
		
		$i = @intval($this->get_var('row') * $base->kcfg['maxnum']) + 1;
		if ($rs->EOF) $tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Tidak Ada Data Pasien')).'</td></tr>';
		else while(!$rs->EOF)
		{
			$butuh_apanya_dok = '';
			if($rs->fields['is_need_doctor']=='t') $butuh_apanya_dok = $base->getLang('Ya');
			else $butuh_apanya_dok = $base->getLang('Tidak');
			$tpl->assignDynamic('row',array(
				'VNO'=>$i,            
				'VMID'=>$rs->fields['mmid'],
				'VNM'=>$rs->fields['module_name'],
				'VDR'=>$this->format_money($base,$rs->fields['cost_dr']),
				'VRS'=>$this->format_money($base,$rs->fields['sales_rs']),
				'VTRF'=>$this->format_money($base,$rs->fields['tarif']),
				'VKET'=>$rs->fields['keterangan'],
				'VBD'=>$butuh_apanya_dok,
				'VU'=>$rs->fields['urutan'],
				'Apakah_anda_yakin?'=>$base->getLang('Apakah anda yakin')." ?",
				'VPTIID'=>$rs->fields['ptiid'],
				'VBPHID'=>$rs->fields['bphid'],
				'VDID'=>$rs->fields['did'],
				'VTTID'=>$rs->fields['ttid'],
			));
      
			$i++;
			$rs->moveNext();
			$tpl->parseConcatDynamic('row');
		}
	
		$tpl->assign(array(
			'Modul_Medical_Check_Up'=>$base->getlang('Modul Medical Check Up'),
			'vmoduls_name'=> $moduls_name,
			'Nama_Modul'=>$base->getlang('Nama Modul'),
			'Tarif'=>$base->getlang('Tarif'),
			'DR'=>$base->getlang('Dr'),
			'RS'=>$base->getlang('RS'),
			'TOT'=>$base->getlang('Total'),
			'Keterangan'=>$base->getlang('Keterangan'),
			'Butuh Dokter'=>$base->getlang('Membutuhkan Dokter'),
			'Urutan'=>$base->getlang('Urutan'),
			'Tambah'=>$base->getlang('Tambah'),
			'SID'=>MYSID,
		));
		
		$this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_edit_module ($base) /*{{{*/
    {
      $tpl = $base->_get_tpl("mcu_module_form.html");
    $mmid=$this->get_var('mmid',0);
    $kategori_master=$this->get_var('kategori_master',2);
    $ttid = $this->get_var('ttid', 1);
    $add = $this->get_var('add');    
    
    $sql="SELECT * FROM mcu_module WHERE mmid='{$mmid}'";
    $rs=$base->dbquery($sql); 
    
    $disb = '';
    if(!$add) $disb = 'disabled';
        
    $sql_kategori_master = "SELECT hdrname, bphid FROM bill_patient_header WHERE bphid IN (2,3) ORDER BY bphid";
    $rs_kategori_master = $base->dbquery($sql_kategori_master);
    $cbKat = $rs_kategori_master->getMenu2('kategori_master',$this->get_var('kategori_master',$rs->fields['kategori_master']),false,false,0,'id="kategori_master" '.$disb.' class="textbox" onchange="changeKategori(this.form,this.value,document.getElementById(\'did\').value,'.$mmid.','.$ttid.',\''.$add.'\');"');

    $ttid = $rs->fields['ttid'] ? $rs->fields['ttid'] : $ttid;
    $sql_td = "SELECT ttname, ttid FROM tariff_type ORDER BY ttname";
    $rs_td = $base->dbQuery($sql_td);
    $cb_td = $rs_td->GetMenu2('ttid', $ttid, false, false, 0, 'id="ttid" class="textbox"  onchange="changeKategori(this.form,document.getElementById(\'kategori_master\').value,document.getElementById(\'did\').value,'.$mmid.',this.value,\''.$add.'\');"');
        
    $ctdoc = $cfdoc = '';
    if($rs->fields['is_need_doctor']=='t') $ctdoc = 'checked';
    elseif($rs->fields['is_need_doctor']=='f') $cfdoc = 'checked';
    
    $sql_a1 = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '4%' ORDER BY coacode";
      $rs_a1 = $base->dbquery($sql_a1);
    $cb_coa1 = $rs_a1->getmenu2('coaid_sales',$this->get_var('coaid_sales',$rs->fields['coaid_sales']),false,false,0,'class="textbox"');
    
    $sql_a2 = "SELECT coacode||' '||coaname,coaid FROM gl_coa WHERE coacode LIKE '5%' ORDER BY coacode";
    $rs_a2 = $base->dbquery($sql_a2);   
    $cb_coa2 = $rs_a2->getmenu2('coaid_cogs',$this->get_var('coaid_cogs',$rs->fields['coaid_cogs']),false,false,0,'class="textbox"');
    
    $sqltmp = "SELECT title,mstid FROM mcu_setup_template ORDER BY title";
    $rstmp = $base->dbquery($sqltmp);   
    $cmbtemplate = $rstmp->getmenu2('mstid',$this->get_var('mstid',$rs->fields['mstid']),true,false,0,'class="textbox"');
        
    if($add) {      
      $read = '';
      $tpl->assign("submit", $base->getLang('Tambah'));
      
      $none = ''; 
      $sql_d  = "SELECT name_short,did
            FROM department
            WHERE (is_del='f' AND is_inactive='f' AND is_sub_dept='t' 
              AND dept_type in('0','1') AND did NOT IN (66,76,178)) OR did IN (67,69)
            ORDER BY UPPER(name_short)";//manual bgt loh
      $rs_d   = $base->dbquery($sql_d);
      $dept   = $rs_d->getmenu2('did',$this->get_var('did'),true,false,0,'id="did" '.$disb.' class="textbox" onchange="changeKategori(this.form,document.getElementById(\'kategori_master\').value,this.value,'.$mmid.','.$ttid.',\''.$add.'\');"');
    } else {
      $read = 'readonly';
      
      if($mmid==-1) # laboratorium
      {
        $none = 'none'; 
        $sql_d = "SELECT name_short,did FROM department WHERE did = 15";
        $rs_d   = $base->dbquery($sql_d);
        $dept   = $rs_d->getmenu2('did',$this->get_var('did',$rs->fields['did']),false,false,0,'id="did" '.$disb.' class="textbox" onchange="changeKategori(this.form,document.getElementById(\'kategori_master\').value,this.value,'.$mmid.','.$ttid.',\''.$add.'\');"');
      } 
      elseif($mmid==-2) # radiologi
      {
        $none = 'none'; 
        $sql_d = "SELECT name_short,did FROM department WHERE did = 16";
        $rs_d   = $base->dbquery($sql_d);
        $dept   = $rs_d->getmenu2('did',$this->get_var('did',$rs->fields['did']),false,false,0,'id="did" '.$disb.' class="textbox" onchange="changeKategori(this.form,document.getElementById(\'kategori_master\').value,this.value,'.$mmid.','.$ttid.',\''.$add.'\');"');
      }else{
        $none = ''; 
        $sql_d  = "SELECT name_short,did
              FROM department
              WHERE (is_del='f' AND is_inactive='f' AND is_sub_dept='t' 
                AND dept_type='0' AND did NOT IN (66,76,178)) OR did IN (67,69)
              ORDER BY UPPER(name_short)";//manual bgt loh
        $rs_d   = $base->dbquery($sql_d);
        $dept   = $rs_d->getmenu2('did',$this->get_var('did',$rs->fields['did']),true,false,0,'id="did" '.$disb.' class="textbox" onchange="changeKategori(this.form,document.getElementById(\'kategori_master\').value,this.value,'.$mmid.','.$ttid.',\''.$add.'\');"');
      }
      
      $tpl->assign("submit", $base->getLang('Ubah'));
      if($rs->fields['kategori_master']) {
        if($rs->fields['kategori_master']==2) # equipment
          $sql_komponen = "SELECT a.longname FROM equipment a WHERE a.eqid=".$rs->fields['id_master'];
        else # poly_tdk_list
          $sql_komponen = "SELECT a.tdkname FROM poly_tdk_list a WHERE a.ptiid=".$rs->fields['id_master'];        
        $komponen = $base->dbGetOne($sql_komponen);
      }
    }
      
    /*if($add && $rs->fields['bphid']==3) {
      $sql_komponen = "SELECT a.tdkname FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=".$rs->fields['did']." AND ptiid=".$rs->fields['id_master'];
      $komponen = $base->dbGetOne($sql_komponen);
    }*/
    
      
    $tpl->assign(array(
    'VMMID'=>$this->get_var('mmid', $rs->fields['mmid']),
    'VNM'=>$this->get_var('module_name',$rs->fields['module_name']),
    'VKAT'=>$cbKat,   
    'VKET'=>$this->get_var('keterangan', $rs->fields['keterangan']),    
    'VCOA_SALES'    => $cb_coa1,
    'VCOA_COGS'=> $cb_coa2,
    'VDEPT'=>$dept,
    'VDOK_SHARE'=>$this->get_var('doctor_share', $rs->fields['doctor_share']),
    'ctdoc'   => $ctdoc,
    'cfdoc'   => $cfdoc,
    'VURUT'   => $this->get_var('urutan', $rs->fields['urutan']), 
    'VID_MASTER'=> $this->get_var('id_master', $rs->fields['id_master']),
    'VKOMPONEN' => $komponen,
    'VDR' => $this->get_var('cost_dr', $rs->fields['cost_dr']),
    'VRS' => $this->get_var('sales_rs', $rs->fields['sales_rs']),
    'VTARIF' => $this->get_var('tarif', $rs->fields['tarif']),
    'none' => $none,
    'read' => $read,
    'Form_Edit_Module_MCU'=> $add ? $base->getLang('form tambah mcu module') : $base->getLang('form ubah mcu module'),
    'Nama_Modul'=>$base->getLang('Nama Modul'),
    'Kategori Komponen'=>$base->getLang('Kategori Komponen'),
    'Departemen'=>$base->getLang('Departemen'),
    'Keterangan'=>$base->getLang('Keterangan'),
    'COA_SALES'=>$base->getLang('COA Sales'),
    'COA_COGS'=>$base->getLang('COA COGS'),
    'Batal'=>$base->getLang('Tutup'),
    'IsDoctor'  =>  $base->getLang('Membutuhkan Dokter'),
    'Ya'        =>  $base->getLang('Ya'),
    'Tidak'     =>  $base->getLang('Tidak'),
    'Urutan'    =>  $base->getLang('Urutan'),
    'Komponen' => $base->getLang('Komponen'),
    'DR' => $base->getLang('Tarif Dr'),
    'RS' => $base->getLang('Tarif RS'),
    'Tarif' => $base->getLang('Total Tarif'),
    'Pilih departementnya' => $base->getLang('Pilih departementnya'),
    
    'Template'        => $base->getLang('Template Hasil'),
    'TEMPLATEHASIL'     => $cmbtemplate,
    'CMB_TD'        => $cb_td,
    'ttid'	=> $ttid,
    
    'SID' => MYSID,
    )); 
    
      $this->tpl =& $tpl;
    } /*}}}*/

  function sub_mcu_act_module($base)/*{{{*/
  {
		$base->db->debug = false; # DEBUG
    	$mmid=$this->get_var('mmid',0);    
    	$sql="SELECT * FROM mcu_module WHERE mmid='{$mmid}'";
    	$rs=$base->dbquery($sql);
    
    	$base->db->beginTrans();
		
		$this->P['mstid'] = ($this->P['mstid'] > 0) ? $this->P['mstid'] : 'null';
    
    	if($rs->EOF) {
		$sql = "SELECT max(mmid)+1 FROM mcu_module";
		$this->P['mmid'] = $base->dbGetOne($sql);
		$this->P['mmid'] = $this->P['mmid'] ? $this->P['mmid'] : 1;		
		$sql = $base->db->getInsertSQL($rs,$this->P);
    	} else {
    		if($this->get_var('del')==1)
    			$sql = "DELETE FROM mcu_module WHERE mmid = $mmid";
    		else
    			$sql = $base->db->getUpdateSQL($rs,$this->P);
    	}    		
    	$ok = $base->dbquery($sql);
    
    	if (!$ok || $base->db->debug){
      		$errmsg = $base->db->errorMsg();
      		$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      		$base->db->rollbackTrans();
			//die('DEBUG');
		}else{
			$base->db->commitTrans();
		}
    
    	$base->kcfg['soft_error'] = false;        
    	//die();
    	if($this->get_var('del')==1)
    		die("<script language=\"javascript\">window.location.replace('?mod=mcu&cmd=mcu_setup_module&TMV2=976ad0e837db4e3eb1603f12bdafb2de');</script>");
    	else
    		die("<script language=\"javascript\">window.opener.location.replace('?mod=mcu_sub_setup&cmd=mcu_setup_module');window.close();</script>");
    
  }/*}}}*/
  
	//edit icep 22 agustus 2014
		function sub_add_paket_mcu($base)/*{{{*/
		{
			//if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
			$tpl = $base->_get_tpl("mcu_paket_form.html");
			$tpl->defineDynamicBlock('row');
			
			#$base->db->debug = true;
			
			$mpid = $this->get_var('mpid');
			$period_from = $this->get_var('period_from', date('d-m-Y'));
			$period_to = $this->get_var('period_to', date('d-m-Y'));
			$periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		
		$id_group = "";

		if($mpid != '')  // UNTUK KONDISI EDIT
		{
			//edit icep,ada kso
            $rspaket = $base->dbquery("SELECT a.paket_name, a.coaid, a.coaid_cost, b.mmid, b.cost_dr, b.sales_rs, b.keterangan,  
											  (CASE WHEN c.lpid IS NOT NULL THEN d.lpname ELSE f.jenis_periksa END) as nama_labrad,
											  c.lpid, c.rsid, c.cost_dr as cost_dr_labrad, c.sales_rs as sales_rs_labrad, c.keterangan as keterangan_labrad,
											  ( COALESCE(e.cost_dr,0) + COALESCE(e.sales_rs,0) + COALESCE(e.cost_jp,0) + COALESCE(g.cost_dr,0) + COALESCE(g.sales_rs,0) + COALESCE(g.cost_jp,0)) as tarif_dasar
                                              ,COALESCE(c.kso,0) as kso_labrad,a.is_umum,a.is_perusahaan,a.id_group, a.period_from, a.period_to
												, b.cost_jp, c.cost_jp as cost_jp_labrad -- add ihsan
									   FROM mcu_paket a, 
									   		mcu_paket_d b 
											LEFT JOIN mcu_paket_list c ON b.mpdid = c.mpdid
											LEFT JOIN laboratory_param d ON c.lpid = d.lpid
											LEFT JOIN laboratory_tarif e ON d.lpid = e.lpid AND e.hcid = 0 AND e.fgid = 1 AND e.periode_id = $periode_id
											LEFT JOIN radiologi_setup f ON c.rsid = f.rsid
											LEFT JOIN radiologi_tarif g ON f.rsid = g.rsid AND g.hcid = 0 AND g.fgid = 1 AND g.periode_id = $periode_id
									   WHERE a.mpid = ".$mpid."
									   		 AND a.mpid = b.mpid");

			$package_name = $rspaket->fields['paket_name'];
			$coaid = $rspaket->fields['coaid'];
			$coaid_cost = $rspaket->fields['coaid_cost'];
			$is_umum = $rspaket->fields['is_umum'];
			$is_perusahaan = $rspaket->fields['is_perusahaan'];
			$id_group = $rspaket->fields['id_group'];
      $period_from = date('d-m-Y', strtotime($rspaket->fields['period_from']));
      $period_to = date('d-m-Y', strtotime($rspaket->fields['period_to']));
			
			$editpaket = array();
			
			while(!$rspaket->EOF)
			{
				if($rspaket->fields['mmid']> 0)
				{
					$editpaket[$rspaket->fields['mmid']]['mmid'] = $rspaket->fields['mmid'];
					$editpaket[$rspaket->fields['mmid']]['tarif'] = $rspaket->fields['cost_dr'] + $rspaket->fields['sales_rs']+$rspaket->fields['cost_jp'];
					$editpaket[$rspaket->fields['mmid']]['cost_dr'] = $rspaket->fields['cost_dr'];
					$editpaket[$rspaket->fields['mmid']]['sales_rs'] = $rspaket->fields['sales_rs'];
					$editpaket[$rspaket->fields['mmid']]['cost_jp'] = $rspaket->fields['cost_jp'];
					$editpaket[$rspaket->fields['mmid']]['ket'] = $rspaket->fields['keterangan'];
				}
				if($rspaket->fields['mmid']==-1)
				{					
					/*$add_lab .= " 
					add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').");";*/
                    //new icep, ada kso
                    $add_lab .= " 
					add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').",".@number_format($rspaket->fields['cost_jp_labrad'], 0, '.','').",".@number_format($rspaket->fields['kso_labrad'], 0, '.','').",'".$rspaket->fields['keterangan_labrad']."', 'f');";
				}
				if($rspaket->fields['mmid']==-2)
				{					
					//radiologi bukan KSO, jadi biarin aja apa adanya cuy
                    $add_rad .= " 
					add_item_rad(".$rspaket->fields['rsid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').",".@number_format($rspaket->fields['cost_jp_labrad'], 0, '.','').",'".$rspaket->fields['keterangan_labrad']."');";
                    
				}
				
				if($rspaket->fields['mmid']==-3)
                                {
                                        /*$add_lab .= "
                                        add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').");";*/
                    //new icep, ada kso
                    $add_lab .= "
                                        add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').",".@number_format($rspaket->fields['cost_jp_labrad'], 0, '.','').",".@number_format($rspaket->fields['kso_labrad'], 0, '.','').",'".$rspaket->fields['keterangan_labrad']."', 't');";
                                }
				

				$rspaket->movenext();
			}
			
			$tpl->assign(array(
				'ADD_ITEM_LAB' => $add_lab,
				'ADD_ITEM_RAD' => $add_rad,
			));
		}
		
		/*
		echo '<pre>';
		print_r($editpaket);
		echo '</pre>';// */
    $coa_income_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_income_mcu'");
    if($coaid=='') $coaid = $coa_income_mcu;
		$sqlcoa = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE coacode LIKE '4%' AND allow_post is TRUE ORDER BY coacode";
		$rscoa = $base->dbQuery($sqlcoa);
		$cbcoa = $rscoa->getMenu2('coaid', $coaid, true, false, 0, 'id="textbox"');

		$coa_cost_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_cost_mcu'");
    if($coaid_cost=='') $coaid_cost = $coa_cost_mcu;
		$sqlcoa_cost = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE coaid = '$coa_cost_mcu' ORDER BY coacode";
		$rscoa_cost = $base->dbQuery($sqlcoa_cost);
		$cbcoa_cost = $rscoa_cost->getMenu2('coaid_cost', $coaid_cost, true, false, 0, 'id="textbox"');


		$sql_tipe = "SELECT 'UMUM',1 UNION ALL
					 SELECT 'PERUSAHAAN',2";
		$rt = $base->dbQuery($sql_tipe);
		$combo_tipe = $rt->getMenu2('tipe',$this->get_var('tipe'),true,false,0,"class='textbox' id='tipe'");
		
		//echo $is_umum;
    // Cek Apakah Paket Sudah Pernah Ada Transaksi / Belum, Jika Pernah Digunakan Tombil Simpan Dihide
    $cek_paket = $base->dbGetone("SELECT COUNT(mpaid) FROM mcu_pasien WHERE mpid = ".intval($mpid));

    if($this->get_var('mode')=='active')
      $simpantxt = $base->getLang('Aktifkan');
    elseif($this->get_var('mode')=='delete')
      $simpantxt = $base->getLang('Non-Aktifkan');
    else
      $simpantxt = $base->getLang('Simpan');

		$tpl->assign(array(
			'Medical Check Up'		=>  ($this->get_var('mode')== 'delete') ? $base->getLang('NOT ACTIVE Medical Check Up ?') : (($this->get_var('mode')== 'active') ? $base->getLang('ACTIVE Medical Check Up ?') : $base->getLang('Medical Check Up')),
			'package_name'			=>	$package_name,
			'VTIPE_PAKET'			=> $combo_tipe,
			'vsubtot'				=> 	$vsubtot,
			'vtipe'					=>	$this->get_var('edit'),
			'MODE'					=>  $this->get_var('mode'),
			'vmpid'					=>	$mpid,
			'cbcoa'					=>	$cbcoa,
			'cbcoa_cost'			=>	$cbcoa_cost,
      'vperiod_from'      =>  $period_from,
      'vperiod_to'      =>  $period_to,
			'DATA'					=>	'',
			'SID'					=>	MYSID,
			'Paket_MCU'				=>	$base->getLang('Paket MCU'),
			'Modul_MedicalCheckUp'	=>	$base->getLang('Modul Medical Check Up'),
			'Nama'					=>	$base->getLang('nama'),
			'Tarif_Dasar'			=>	$base->getLang('tarif dasar'),
			'Harga'					=>	$base->getLang('Harga'),
			'Keterangan'			=>	$base->getLang('keterangan'),
			'Simpan'				=>	($this->get_var('mode')== 'delete') ? $base->getLang('Not Active') : (($this->get_var('mode')== 'active') ? $base->getLang('Active') : $base->getLang('simpan')),
			'Tutup'					=>	$base->getLang('tutup'),
			'Nama_Paket'			=>	$base->getLang('Nama Paket'),
			'Doctor Fee'			=>  $base->getLang('Tarif Dokter'),
			'Hospital Share'		=>  $base->getLang('Tarif RS'),
			'COA'					=>	$base->getLang('COA'),
			'COA_COST'				=>	$base->getLang('COA Beban'),
      'KSO'				    =>	$base->getLang('KSO'),
      'VCHECKED_UMUM'			=> ($is_umum==1) ? 'checked="checked"':'',
      'VCHECKED_PERUSAHAAN'			=> ($is_perusahaan==1) ? 'checked="checked"':'',
      'BTNSIMPAN'       => $cek_paket > 0 && $this->get_var('mode')!= 'delete' && $this->get_var('mode')!= 'active' ? '' : '<input class="btn btn-primary" type="submit" name="Submit" value="'.$simpantxt.'" />',
      'BTNCHANGEPERIOD'   => $cek_paket > 0 && $this->get_var('mode')!= 'delete' && $this->get_var('mode')!= 'active' ? '<input class="btn btn-primary" type="button" name="btn_change_period" value="Simpan (Hanya Masa Berlaku)" onClick="ChangePeriod();" />' : '',
		));
		
		# detail
		$sql = "select a.mmid, a.module_name, a.did, a.is_need_doctor,
					   (case when a.kategori_master=2 then b.tarif else c.tarif end) as tarif,
					   (case when a.kategori_master=2 then b.cost_dr else c.cost_dr end) as cost_dr,
					   (case when a.kategori_master=2 then b.sales_rs else c.sales_rs end) as sales_rs
				from mcu_module a
					 left join (select x.eqid as id,
									   y.tarif_khusus as tarif,
									   y.cost_dr,
									   (y.sales_rs+y.cost_jp+y.cost_other) as sales_rs
							   from equipment x , equipment_tarif y
							   where x.eqid=y.eqid and y.hcid=0 and y.fgid=1 AND y.periode_id = $periode_id) b on b.id=a.id_master
					 left join (select x.ptiid as id,
                     y.ttid,
									   y.tarif_tdk as tarif,
									   y.cost_dr,
									   (y.sales_rs+y.cost_jp+y.cost_other) as sales_rs
							   from poly_tdk_list x, poly_tdk_tarif y
							   where x.ptiid=y.ptiid and y.hcid=0 and y.fgid=1 AND y.periode_id = $periode_id) c on c.id=a.id_master AND a.ttid = c.ttid
				where a.mmid > 0
				order by a.urutan";
		$rs = $base->dbQuery($sql);
		
		$subtot = $total = 0;
		if($rs->EOF) $tpl->assign('row', '<tr><td colspan="7">Tidak ada data.</td></tr>');
		
		$i=0;
		
		while(!$rs->EOF) 
		{			
		    ++$i;
						
			if($editpaket[$rs->fields['mmid']]['mmid'] == $rs->fields['mmid'])   // UNTUK KONDISI EDIT
			{
				$is_checked = true;
				$check = '<input type="checkbox" name="check['.$i.']" id="check'.$i.'" onload="enable_price('.$i.',this.checked);" onclick="enable_price('.$i.',this.checked);" checked="checked" />';
				$read = '';
				$tarif_dasar	= @number_format($rs->fields['tarif'], 0, '.','');
				$tarif 			= @number_format($editpaket[$rs->fields['mmid']]['tarif'], 0, '.','');
				$cost_dr 		= @number_format($editpaket[$rs->fields['mmid']]['cost_dr'], 0, '.','');
				$sales_rs 	= @number_format($editpaket[$rs->fields['mmid']]['sales_rs'], 0, '.','');
				$cost_jp 		= @number_format($editpaket[$rs->fields['mmid']]['cost_jp'], 0, '.','');
			} 
			else
			{
				$is_checked = false;
				$check = '<input type="checkbox" name="check['.$i.']" id="check'.$i.'" onload="enable_price('.$i.',this.checked);" onclick="enable_price('.$i.',this.checked);" />';
				$read = 'readonly';
				$tarif_dasar 	= @number_format($rs->fields['tarif'], 0, '.','');
				$tarif 			= @number_format($rs->fields['tarif'], 0, '.','');
				$cost_dr		= @number_format($rs->fields['cost_dr'], 0, '.','');
				$sales_rs		= @number_format($rs->fields['sales_rs'], 0, '.','');
				$cost_jp		= @number_format($rs->fields['cost_jp'], 0, '.','');
			}
			
			if ($rs->fields['is_need_doctor'] =='f') {
				$read = 'readonly="readonly"';
				$sales_rs = $sales_rs + $cost_dr + $cost_jp;
				$cost_dr = 0;
			} 
			
			$tpl->assignDynamic('row', array(
				'VNO'			=> $i,
				'none_popup' 	=> $rs->fields['mmid']>0?'none':'',
				'none' 			=> $rs->fields['mmid']>0?'':'none',
				'VDID' 			=> $rs->fields['did'],
				'vmmid' 		=> $rs->fields['mmid'],
				'VNM' 			=> $rs->fields['module_name'],
				'NEED_DOCTOR'	=> $rs->fields['is_need_doctor'],
				'VTRF' 			=> $tarif_dasar,
				'VTRF2' 		=> ($is_checked)? $tarif_dasar : "" ,				
				'VHRG' 			=> $tarif,
				'VHRG2' 		=> ($is_checked)? $tarif : "" ,
				'VHRG_DOC' 		=> $cost_dr,
				'VHRG_DOC2' 	=> ($is_checked)? $cost_dr: "" ,
				'VHRG_HOS' 		=> $sales_rs,
				'VHRG_HOS2' 	=> ($is_checked)? $sales_rs: "" ,
				'VHRG_CJP' 		=> $cost_jp,
				'VHRG_CJP2' 	=> ($is_checked)? $cost_jp: "" ,
				'VKET' 			=> $editpaket[$rs->fields['mmid']]['ket'], //$editpaket[$rspaket->fields['mmid']]['ket'],// edit icep
				'check' 		=> $check,
				'read' 			=> $read,
				'SID' 			=> MYSID
			));
			
			$subtot += $rs->fields['tarif'];
			$total += $rs->fields['tarif'];
			$to_dr += $rs->fields['cost_dr'];
			$tot_rs += $rs->fields['sales_rs'];
            $tot_kso += $rs->fields['kso'];//icep
			$tot_jp += $rs->fields['cost_jp'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$sql_group = "SELECT group_firm,ifirmg_id FROM insurance_firm_group where jenis_group = 2 order by group_firm asc";
		$rg        = $base->dbQuery($sql_group);
		$combo_group = $rg->getMenu2('ifirmg_id',$id_group,true,false,0,"class='textbox' id='ifirmg_id'");

		
		$tpl->assign(array(
			'MYLAB_LPID'	=> '',
			'COMBO_GROUP'=> $combo_group,
			'MYRAD_RSID'	=> '',
			'SUBTOTLAB' => 0,
			'TOTALLAB'	=> 0,
			'TOTDRLAB'	=> 0,
			'TOTRSLAB'	=> 0,
			'TOTJPLAB'	=> 0,
			'TOTKSOLAB' => 0,//icep

			'MYLAB_PA_LPID'    => '',
			'SUBTOTLAB_PA' => 0,
                        'TOTALLAB_PA'      => 0,
                        'TOTDRLAB_PA'      => 0,
                        'TOTRSLAB_PA'      => 0,
                        'TOTJPLAB_PA'      => 0,
                        'TOTKSOLAB_PA' => 0,//andre

			'SUBTOTRAD' => 0,
			'TOTALRAD'	=> 0,
			'TOTDRRAD'	=> 0,
			'TOTRSRAD'	=> 0,
			'TOTJPRAD'	=> 0,
		
			'VSUBTOT' => 0,
			'VTOTAL' => 0,
			'VTOTALDR' => 0,
			'VTOTALRS' => 0,
			'VTOTALJP' => 0,
			'VTOTALKSO'=> 0,//icep
			
			'VSUBTOTH' => $subtot,
			'VTOTALH' => $total,
			'VTOTALDRH' => $to_dr,
			'VTOTALRSH' => $tot_rs,	
			'VTOTALJPH' => $tot_jp,	
			'VTOTALKSOH' => $tot_kso,//icep					
			
			'VTOTROW'	=> $i,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_add_paket_mcu_old220814($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("mcu_paket_form.html");
		$tpl->defineDynamicBlock('row');
		
		#$base->db->debug = true;
		
		$mpid = $this->get_var('mpid');		
		
		if($mpid != '')  // UNTUK KONDISI EDIT
		{
			//edit icep,ada kso
			$rspaket = $base->dbquery("SELECT a.paket_name, a.coaid, a.coaid_cost, b.mmid, b.cost_dr, b.sales_rs, b.keterangan,  
											  (CASE WHEN c.lpid IS NOT NULL THEN d.lpname ELSE f.jenis_periksa END) as nama_labrad,
											  c.lpid, c.rsid, c.cost_dr as cost_dr_labrad, c.sales_rs as sales_rs_labrad, c.keterangan as keterangan_labrad,
											  ( COALESCE(e.cost_dr,0) + COALESCE(e.sales_rs,0) + COALESCE(g.cost_dr,0) + COALESCE(g.sales_rs,0) ) as tarif_dasar, COALESCE(c.kso,0) as kso_labrad
									   FROM mcu_paket a, 
									   		mcu_paket_d b 
											LEFT JOIN mcu_paket_list c ON b.mpdid = c.mpdid
											LEFT JOIN laboratory_param d ON c.lpid = d.lpid
											LEFT JOIN laboratory_tarif e ON d.lpid = e.lpid AND e.hcid = 0 AND e.fgid = 1
											LEFT JOIN radiologi_setup f ON c.rsid = f.rsid
											LEFT JOIN radiologi_tarif g ON f.rsid = g.rsid AND g.hcid = 0 AND g.fgid = 1
									   WHERE a.mpid = ".$mpid."
									   		 AND a.mpid = b.mpid");
		
			$package_name = $rspaket->fields['paket_name'];
			$coaid_default = $rspaket->fields['coaid'];
			$coaid_cost_default = $rspaket->fields['coaid_cost'];
			
			$editpaket = array();
			
			while(!$rspaket->EOF)
			{
				if($rspaket->fields['mmid']> 0)
				{
					$editpaket[$rspaket->fields['mmid']]['mmid'] = $rspaket->fields['mmid'];
					$editpaket[$rspaket->fields['mmid']]['tarif'] = $rspaket->fields['cost_dr'] + $rspaket->fields['sales_rs'];
					$editpaket[$rspaket->fields['mmid']]['cost_dr'] = $rspaket->fields['cost_dr'];
					$editpaket[$rspaket->fields['mmid']]['sales_rs'] = $rspaket->fields['sales_rs'];
					$editpaket[$rspaket->fields['mmid']]['ket'] = $rspaket->fields['keterangan'];
				}
				if($rspaket->fields['mmid']==-1)
				{					
					/*
					$add_lab .= " 
					add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').");"; */
					//new icep, ada kso
                    $add_lab .= " 
					add_item_lab(".$rspaket->fields['lpid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').",".@number_format($rspaket->fields['kso_labrad'], 0, '.','').",'".$rspaket->fields['keterangan_labrad']."');";
				}
				if($rspaket->fields['mmid']==-2)
				{					
					//radiologi bukan KSO, jadi biarin aja apa adanya cuy
					$add_rad .= " 
					add_item_rad(".$rspaket->fields['rsid'].",'".$rspaket->fields['nama_labrad']."',".@number_format($rspaket->fields['tarif_dasar'], 0, '.','').",".@number_format($rspaket->fields['cost_dr_labrad'], 0, '.','').",".@number_format($rspaket->fields['sales_rs_labrad'], 0, '.','').",".$rspaket->fields['keterangan_labrad']."');";
				}

				
				$rspaket->movenext();
			}
			
			$tpl->assign(array(
				'ADD_ITEM_LAB' => $add_lab,
				'ADD_ITEM_RAD' => $add_rad,
			));
		}
		
		/*
		echo '<pre>';
		print_r($editpaket);
		echo '</pre>'; */
		
		$sqlcoa = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE coacode LIKE '4%' ORDER BY coacode";
		$rscoa = $base->dbQuery($sqlcoa);
		$cbcoa = $rscoa->getMenu2('coaid', $coaid_default, true, false, 0, 'id="textbox"');
		
		$sqlcoa_cost = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE coacode LIKE '511210%' ORDER BY coacode";
		$rscoa_cost = $base->dbQuery($sqlcoa_cost);
		$cbcoa_cost = $rscoa_cost->getMenu2('coaid_cost', $coaid_cost_default, true, false, 0, 'id="textbox"');
		
		$tpl->assign(array(
			'Medical Check Up'		=>  ($this->get_var('mode')== 'delete') ? $base->getLang('NOT ACTIVE Medical Check Up ?') : (($this->get_var('mode')== 'active') ? $base->getLang('ACTIVE Medical Check Up ?') : $base->getLang('Medical Check Up')),
			'package_name'			=>	$package_name,
			'vsubtot'				=> 	$vsubtot,
			'vtipe'					=>	$this->get_var('edit'),
			'MODE'					=>  $this->get_var('mode'),
			'vmpid'					=>	$mpid,
			'cbcoa'					=>	$cbcoa,
			'cbcoa_cost'			=>	$cbcoa_cost,
			'DATA'					=>	'',
			'SID'					=>	MYSID,
			'Paket_MCU'				=>	$base->getLang('Paket MCU'),
			'Modul_MedicalCheckUp'	=>	$base->getLang('Modul Medical Check Up'),
			'Nama'					=>	$base->getLang('nama'),
			'Tarif_Dasar'			=>	$base->getLang('tarif dasar'),
			'Harga'					=>	$base->getLang('Harga'),
			'Keterangan'			=>	$base->getLang('keterangan'),
			'Simpan'				=>	($this->get_var('mode')== 'delete') ? $base->getLang('Not Active') : (($this->get_var('mode')== 'active') ? $base->getLang('Active') : $base->getLang('simpan')),
			'Tutup'					=>	$base->getLang('tutup'),
			'Nama_Paket'			=>	$base->getLang('Nama Paket'),
			'Doctor Fee'			=>  $base->getLang('Tarif Dokter'),
			'Hospital Share'		=>  $base->getLang('Tarif RS'),
			'COA'					=>	$base->getLang('COA'),
			'COA_COST'				=>	$base->getLang('COA Beban'),
			'KSO'				    =>	$base->getLang('KSO'),
		));
		
		# detail
		$sql = "select a.mmid, a.module_name, a.did, a.is_need_doctor,
					   (case when a.kategori_master=2 then b.tarif else c.tarif end) as tarif,
					   (case when a.kategori_master=2 then b.cost_dr else c.cost_dr end) as cost_dr,
					   (case when a.kategori_master=2 then b.sales_rs else c.sales_rs end) as sales_rs
				from mcu_module a
					 left join (select x.eqid as id,
									   y.tarif_khusus as tarif,
									   y.cost_dr,
									   (y.sales_rs+y.cost_jp+y.cost_other) as sales_rs
							   from equipment x , equipment_tarif y
							   where x.eqid=y.eqid and y.hcid=0 and y.fgid=1) b on b.id=a.id_master
					 left join (select x.ptiid as id,
									   y.tarif_tdk as tarif,
									   y.cost_dr,
									   (y.sales_rs+y.cost_jp+y.cost_other) as sales_rs
							   from poly_tdk_list x, poly_tdk_tarif y
							   where x.ptiid=y.ptiid and y.hcid=0 and y.ttid=1 and y.fgid=1) c on c.id=a.id_master
				where a.mmid > 0
				order by a.urutan";
		$rs = $base->dbQuery($sql);
		
		$subtot = $total = 0;
		if($rs->EOF) $tpl->assign('row', '<tr><td colspan="7">Tidak ada data.</td></tr>');
		
		$i=0;
		
		while(!$rs->EOF) 
		{			
		    ++$i;
						
			if($editpaket[$rs->fields['mmid']]['mmid'] == $rs->fields['mmid'])   // UNTUK KONDISI EDIT
			{
				$is_checked = true;
				$check = '<input type="checkbox" name="check['.$i.']" id="check'.$i.'" onload="enable_price('.$i.',this.checked);" onclick="enable_price('.$i.',this.checked);" checked="checked" />';
				$read = '';
				$tarif_dasar	= @number_format($rs->fields['tarif'], 0, '.','');
				$tarif 			= @number_format($editpaket[$rs->fields['mmid']]['tarif'], 0, '.','');
				$cost_dr 		= @number_format($editpaket[$rs->fields['mmid']]['cost_dr'], 0, '.','');
				$sales_rs 		= @number_format($editpaket[$rs->fields['mmid']]['sales_rs'], 0, '.','');
			}
			else
			{
				$is_checked = false;
				$check = '<input type="checkbox" name="check['.$i.']" id="check'.$i.'" onload="enable_price('.$i.',this.checked);" onclick="enable_price('.$i.',this.checked);" />';
				$read = 'readonly';
				$tarif_dasar 	= @number_format($rs->fields['tarif'], 0, '.','');
				$tarif 			= @number_format($rs->fields['tarif'], 0, '.','');
				$cost_dr		= @number_format($rs->fields['cost_dr'], 0, '.','');
				$sales_rs		= @number_format($rs->fields['sales_rs'], 0, '.','');
			}
			
			if ($rs->fields['is_need_doctor'] =='f') {
				$read = 'readonly="readonly"';
				$sales_rs = $sales_rs + $cost_dr;
				$cost_dr = 0;
			} 
			
			$tpl->assignDynamic('row', array(
				'VNO'			=> $i,
				'none_popup' 	=> $rs->fields['mmid']>0?'none':'',
				'none' 			=> $rs->fields['mmid']>0?'':'none',
				'VDID' 			=> $rs->fields['did'],
				'vmmid' 		=> $rs->fields['mmid'],
				'VNM' 			=> $rs->fields['module_name'],
				'NEED_DOCTOR'	=> $rs->fields['is_need_doctor'],
				'VTRF' 			=> $tarif_dasar,
				'VTRF2' 		=> ($is_checked)? $tarif_dasar : "" ,				
				'VHRG' 			=> $tarif,
				'VHRG2' 		=> ($is_checked)? $tarif : "" ,
				'VHRG_DOC' 		=> $cost_dr,
				'VHRG_DOC2' 	=> ($is_checked)? $cost_dr: "" ,
				'VHRG_HOS' 		=> $sales_rs,
				'VHRG_HOS2' 	=> ($is_checked)? $sales_rs: "" ,
				//'VKET' 			=> '',
				'VKET' 			=> $editpaket[$rs->fields['mmid']]['ket'], //$editpaket[$rspaket->fields['mmid']]['ket'],// edit icep
				'check' 		=> $check,
				'read' 			=> $read,
				'SID' 			=> MYSID
			));
			
			$subtot += $rs->fields['tarif'];
			$total += $rs->fields['tarif'];
			$to_dr += $rs->fields['cost_dr'];
			$tot_rs += $rs->fields['sales_rs'];
			$tot_kso += $rs->fields['kso'];//icep
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'MYLAB_LPID'	=> '',
			'MYRAD_RSID'	=> '',
			'SUBTOTLAB' => 0,
			'TOTALLAB'	=> 0,
			'TOTDRLAB'	=> 0,
			'TOTRSLAB'	=> 0,
			'TOTKSOLAB' => 0,//icep
						
			'SUBTOTRAD' => 0,
			'TOTALRAD'	=> 0,
			'TOTDRRAD'	=> 0,
			'TOTRSRAD'	=> 0,
		
			'VSUBTOT' => 0,
			'VTOTAL' => 0,
			'VTOTALDR' => 0,
			'VTOTALRS' => 0,
			'VTOTALKSO'=> 0,//icep
			
			'VSUBTOTH' => $subtot,
			'VTOTALH' => $total,
			'VTOTALDRH' => $to_dr,
			'VTOTALRSH' => $tot_rs,						
			'VTOTALKSOH' => $tot_kso,//icep	

			'VTOTROW'	=> $i,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function _edit_paket_mcu($base)
	{		
		# Bersihkan dulu session mcu_paket
		unset($_SESSION['mcu_paket']);
		$_SESSION['mcu_paket'] = "";
				
		$tpl = $base->_get_tpl("mcu_paket_edit.html");
		$tpl->defineDynamicBlock('row');
		$mpid = $this->get_var('mpid');
		
		$sql = "SELECT b.mmid, c.module_name, b.mpdid, c.tarif as tarif_dasar, b.tarif, b.cost_dr, b.sales_rs, b.urutan 
						FROM mcu_paket a, mcu_paket_d b, mcu_module c
						WHERE a.mpid = b.mpid AND b.mmid = c.mmid AND a.mpid = $mpid";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF) while(!$rs->EOF) {			
			# 0 = OBGYN, 8 = Laboratorium, 9 = Radiologi
			if($rs->fields['mmid'] == 0) {				
				$_SESSION['mcu_paket']['module_name'][$rs->fields['mmid']] = $rs->fields['module_name'];
				$_SESSION['mcu_paket']['tarif_dasar'][$rs->fields['mmid']] = $rs->fields['tarif_dasar'];
				$_SESSION['mcu_paket']['tarif'][$rs->fields['mmid']] = $rs->fields['tarif'];
				$_SESSION['mcu_paket']['cost_dr'][$rs->fields['mmid']] = $rs->fields['cost_dr'];
				$_SESSION['mcu_paket']['sales_rs'][$rs->fields['mmid']] = $rs->fields['sales_rs'];
				$_SESSION['mcu_paket']['urutan'][$rs->fields['mmid']] = $rs->fields['urutan'];
				
				$sqd = "SELECT a.pttid as ptiid, b.tdkname, c.tarif_tdk as tarif_dasar, a.tarif, a.cost_dr, a.sales_rs, a.urutan 
								FROM mcu_paket_list a, poly_tdk_list b
										LEFT JOIN poly_tdk_tarif c ON c.ptiid = b.ptiid AND c.hcid = 0 AND c.ttid = 1 AND c.fgid = 1 
								WHERE a.pttid = b.ptiid AND a.mpdid = " . $rs->fields['mpdid'];				
				$rd = $base->dbQuery($sqd);
				if(!$rd->EOF) while(!$rd->EOF) {										
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tindakan'][$rd->fields['ptiid']] = $rd->fields['tdkname'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif_dasar'][$rd->fields['ptiid']] = $rd->fields['tarif_dasar'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif'][$rd->fields['ptiid']] = $rd->fields['tarif'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['cost_dr'][$rd->fields['ptiid']] = $rd->fields['cost_dr'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['sales_rs'][$rd->fields['ptiid']] = $rd->fields['sales_rs'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['urutan'][$rd->fields['ptiid']] = $rd->fields['urutan'];
					
					$rd->moveNext();
				}
			} elseif($rs->fields['mmid'] == 8) { # Laboratorium				
				$_SESSION['mcu_paket']['module_name'][$rs->fields['mmid']] = $rs->fields['module_name'];
				$_SESSION['mcu_paket']['tarif_dasar'][$rs->fields['mmid']] = $rs->fields['tarif_dasar'];
				$_SESSION['mcu_paket']['tarif'][$rs->fields['mmid']] = $rs->fields['tarif'];
				$_SESSION['mcu_paket']['cost_dr'][$rs->fields['mmid']] = $rs->fields['cost_dr'];
				$_SESSION['mcu_paket']['sales_rs'][$rs->fields['mmid']] = $rs->fields['sales_rs'];
				$_SESSION['mcu_paket']['urutan'][$rs->fields['mmid']] = $rs->fields['urutan'];
				
				$sqd = "SELECT a.lpid, b.lpname, c.tarif as tarif_dasar, a.tarif, a.cost_dr, a.sales_rs, a.urutan 
								FROM mcu_paket_list a, laboratory_param b 
										LEFT JOIN laboratory_tarif c ON b.lpid = c.lpid AND c.hcid = 0 AND c.fgid = 1
								WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];
				$rd = $base->dbQuery($sqd);				
				if(!$rd->EOF) while(!$rd->EOF) {										
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tindakan'][$rd->fields['lpid']] = $rd->fields['lpname'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif_dasar'][$rd->fields['lpid']] = $rd->fields['tarif_dasar'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif'][$rd->fields['lpid']] = $rd->fields['tarif'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['cost_dr'][$rd->fields['lpid']] = $rd->fields['cost_dr'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['sales_rs'][$rd->fields['lpid']] = $rd->fields['sales_rs'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['urutan'][$rd->fields['lpid']] = $rd->fields['urutan'];
					
					$rd->moveNext();
				}
			} elseif($rs->fields['mmid'] == 9) { # Radiologi				
				$_SESSION['mcu_paket']['module_name'][$rs->fields['mmid']] = $rs->fields['module_name'];
				$_SESSION['mcu_paket']['tarif_dasar'][$rs->fields['mmid']] = $rs->fields['tarif_dasar'];
				$_SESSION['mcu_paket']['tarif'][$rs->fields['mmid']] = $rs->fields['tarif'];
				$_SESSION['mcu_paket']['cost_dr'][$rs->fields['mmid']] = $rs->fields['cost_dr'];
				$_SESSION['mcu_paket']['sales_rs'][$rs->fields['mmid']] = $rs->fields['sales_rs'];
				$_SESSION['mcu_paket']['urutan'][$rs->fields['mmid']] = $rs->fields['urutan'];
				
				$sqd = "SELECT a.rsid, b.jenis_periksa, c.tarif_khusus as tarif_dasar, a.tarif, a.cost_dr, a.sales_rs, a.urutan 
								FROM mcu_paket_list a, radiologi_setup b
										LEFT JOIN radiologi_tarif c ON b.rsid = c.rsid AND c.hcid = 0 AND c.fgid = 1 
								WHERE a.rsid = b.rsid AND a.mpdid = " . $rs->fields['mpdid'];
				$rd = $base->dbQuery($sqd);
				if(!$rd->EOF) while(!$rd->EOF) {										
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tindakan'][$rd->fields['rsid']] = $rd->fields['jenis_periksa'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif_dasar'][$rd->fields['rsid']] = $rd->fields['tarif_dasar'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['tarif'][$rd->fields['rsid']] = $rd->fields['tarif'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['cost_dr'][$rd->fields['rsid']] = $rd->fields['cost_dr'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['sales_rs'][$rd->fields['rsid']] = $rd->fields['sales_rs'];
					$_SESSION['mcu_paket'][$rs->fields['mmid']]['urutan'][$rd->fields['rsid']] = $rd->fields['urutan'];
					
					$rd->moveNext();
				}
			} else {				
				$_SESSION['mcu_paket']['module_name'][$rs->fields['mmid']] = $rs->fields['module_name'];
				$_SESSION['mcu_paket']['tarif_dasar'][$rs->fields['mmid']] = $rs->fields['tarif_dasar'];
				$_SESSION['mcu_paket']['tarif'][$rs->fields['mmid']] = $rs->fields['tarif'];
				$_SESSION['mcu_paket']['cost_dr'][$rs->fields['mmid']] = $rs->fields['cost_dr'];
				$_SESSION['mcu_paket']['sales_rs'][$rs->fields['mmid']] = $rs->fields['sales_rs'];
				$_SESSION['mcu_paket']['urutan'][$rs->fields['mmid']] = $rs->fields['urutan'];
			}
			
			$rs->moveNext();
		}
		
		if($_SESSION['mcu_paket']['module_name'] && is_array($_SESSION['mcu_paket']['module_name'])) foreach($_SESSION['mcu_paket']['module_name'] as $k => $v) {
			$tpl->assignDynamic('row', array(
				'CHECK'				=>	$check,
				'mmid'				=>	$k,
				'VNM'					=>	$v,
				'VTRFDSR'			=> round($_SESSION['mcu_paket']['tarif_dasar'][$k]),
				'vtarif'			=> $_SESSION['mcu_paket']['tarif'][$k],
				'vcost_dr'		=> $_SESSION['mcu_paket']['cost_dr'][$k],
				'vsales_rs'		=> $_SESSION['mcu_paket']['sales_rs'][$k],
				'vket'				=> '',
				'nonedetail'			=>	'none',
				'noneheader'			=>	'',
				'kolheaderempty'	=>	($k == 0 || $k == 8 || $k == 9) ? 'none' : '',
			));
			
			$tpl->parseConcatDynamic('row');
			
			# 0 = OBGYIN, 8 = Laboratorium, 9 = radiologi
			if($k == 0 || $k == 8 || $k == 9) {					
					if($_SESSION['mcu_paket'][$k]['tindakan'] && is_array($_SESSION['mcu_paket'][$k]['tindakan'])) foreach($_SESSION['mcu_paket'][$k]['tindakan'] as $kk => $vv) {												
							$tpl->assignDynamic('row', array(
								'CHECK'				=>	'',
								'mmid'				=>	$k,
								'id'					=>	$kk,
								'VNMD'				=>	$vv,
								'VTRFDSRD'		=> $_SESSION['mcu_paket'][$k]['tarif_dasar'][$kk],
								'vtarifd'			=> $_SESSION['mcu_paket'][$k]['tarif'][$kk],
								'vcost_drd'		=> $_SESSION['mcu_paket'][$k]['cost_dr'][$kk],
								'vsales_rsd'	=> $_SESSION['mcu_paket'][$k]['sales_rs'][$kk],
								'vketd'				=> '',
								'nonedetail'	=>	'',
								'noneheader'	=>	'none',
							));
							
							$tpl->parseConcatDynamic('row');
					}
			} 			
		}
		
		$this->tpl =& $tpl;
	}

	function sub_act_paket_mcu($base)/*{{{*/
	{	
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true; # DEBUG
		$base->db->beginTrans();

		$mode = $this->get_var('mode');
		$mpid = $this->get_var('mpid');
		$nama = $this->get_var('nama');
		$coaid = $this->get_var('coaid');
		$coaid_cost = $this->get_var('coaid_cost');
		$tipe = $this->get_var('tipe');
		$ifirmg_id= $this->get_var('ifirmg_id','null');
    $period_from = $this->get_var('period_from', date('d-m-Y'));
    $period_to = $this->get_var('period_to', date('d-m-Y'));
		
		$mmid = $this->get_var('mmid');
		$check = $this->get_var('check');
		$cost_dr = $this->get_var('cost_dr');
		$sales_rs = $this->get_var('sales_rs');
		$cost_jp = $this->get_var('cost_jp');
		$ket = $this->get_var('ket');
		
		$lpid = $this->get_var('lpid');	
		$cost_dr_lab = $this->get_var('cost_dr_lab');
		$sales_rs_lab = $this->get_var('sales_rs_lab');
		$cost_jp_lab = $this->get_var('cost_jp_lab');
		$kso_lab = $this->get_var('kso_lab');//icep
		$ket_lab = $this->get_var('ket_lab');

		$lpid_pa = $this->get_var('lpid_pa');
                $cost_dr_lab_pa = $this->get_var('cost_dr_lab_pa');
                $sales_rs_lab_pa = $this->get_var('sales_rs_lab_pa');
                $cost_jp_lab_pa = $this->get_var('cost_jp_lab_pa');
                $kso_lab_pa = $this->get_var('kso_lab_pa');//icep
                $ket_lab_pa = $this->get_var('ket_lab_pa');

		$rsid = $this->get_var('rsid');
		$cost_dr_rad = $this->get_var('cost_dr_rad');
		$sales_rs_rad = $this->get_var('sales_rs_rad');
		$cost_jp_rad = $this->get_var('cost_jp_rad');
		$ket_rad = $this->get_var('ket_rad');

    $coa_income_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_income_mcu'");
    $coa_cost_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_cost_mcu'");

    if($coaid=='') $coaid = $coa_income_mcu;
    if($coaid_cost=='') $coaid_cost = $coa_cost_mcu;

		if($coaid=='') $coaid = 'null';
		if($coaid_cost=='') $coaid_cost = 'null';
			
    $total_dr = $this->get_var('total_dr');
    $total_rs = $this->get_var('total_rs');
		$total_jp = $this->get_var('total_jp');

    // HEADER PAKET


		$tipe_paket = "";
		$is_umum = 'null';
		$is_perusahaan = 'null';
		if(!empty($tipe))
		{
			$komas = 0;
			$koma = "";
			foreach ($tipe as $x => $z) {
				if($z==1)
				{
					$is_umum = 1;
				}
				else
				{
					$is_perusahaan = 1;
				}
			}
		}

		if($mode=='add')
		{
			$mpid = $base->dbgetone("SELECT nextval('mcu_paket_mpid_seq');");
			$sql = "INSERT INTO mcu_paket (mpid, paket_name, create_id, modify_id, coaid, coaid_cost,id_group,period_from,period_to) 
								   VALUES (".$mpid.",'".$nama."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$coaid.",".$coaid_cost.",".$ifirmg_id.",'".$period_from."','".$period_to."');";
		}
		elseif($mode=='edit')
		{
			$sql = "UPDATE mcu_paket 
					SET paket_name = '".$nama."',
						modify_id = '".$_SESSION['userdata']->pid."',
						coaid = '".$coaid."',
						coaid_cost = '".$coaid_cost."',
            period_from = '".$period_from."',
            period_to = '".$period_to."',
						modify_time = now(),
						id_group = ".$ifirmg_id."
					WHERE mpid = ".$mpid;
		}		
		elseif($mode=='delete')
		{
			$sql = "UPDATE mcu_paket 
					SET is_active = 'f'
					WHERE mpid = ".$mpid;			
		}
		elseif($mode=='active')
		{
			$sql = "UPDATE mcu_paket 
					SET is_active = 't'
					WHERE mpid = ".$mpid;			
		}
		
		$ok = $base->dbquery($sql);
		
		if($mode=='delete' || $mode=='active')
		{            
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('END OF DEBUG');
      } 
					
			$base->db->commitTrans();
			die("<script language=\"javascript\">window.opener.location.replace('?mod=mcu_sub_setup&cmd=list_paket_mcu');window.close();</script>");				
		}
		
		// DETAIL PAKET		
		if(is_array($check) && $ok)
		{
			$mmid_exsis = '-1,-2,-3';
			
			foreach($check as $idx => $val)
			{
				//echo 'mmid : '.$mmid[$idx].' || cost_dr : '.$cost_dr[$idx].' || sales_rs : '.$sales_rs[$idx].' || ket : '.$ket[$idx].'<br>';
				
				$mmid_exsis .= ','.$mmid[$idx];
				
				// cek dulu udah ada apa belum
				$cek_ada = 0;				
				if($mode=='edit')
				{
					$cek_ada = $base->dbgetone("SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = ".$mmid[$idx]);
				}
				
				if($cek_ada > 0)  // kalo sudah ada di edit aja
				{
					$sql = "UPDATE mcu_paket_d 
    							SET 	
								tarif = ".($cost_dr[$idx]+$sales_rs[$idx]+$cost_jp[$idx]).",
    								cost_dr = ".($cost_dr[$idx]).",
    								sales_rs = ".($sales_rs[$idx]).",
    								cost_jp = ".($cost_jp[$idx]).",
    								keterangan = '".$ket[$idx]."'
    							WHERE mpid = ".$mpid." AND
    								  mmid = ".$mmid[$idx].";";
				}
				else              // kalo belum ada di tambah baru
				{	
					$sql = "INSERT INTO mcu_paket_d (mpid, mmid, 
													 tarif, cost_dr, sales_rs, cost_jp,
													 keterangan) 
										   VALUES (".$mpid.",".$mmid[$idx].",
										   		  -- ".($cost_dr[$idx]+$sales_rs[$idx]).", 
										   		  ".($cost_dr[$idx]+$sales_rs[$idx]+$cost_jp[$idx]).", 
														".($cost_dr[$idx]).", ".($sales_rs[$idx]).", ".($cost_jp[$idx])
														.", '".$ket[$idx]."');";
				}
				
				$ok = $base->dbquery($sql);
			}
			
			// DELETE yang ngga ke centang
			$ok = $base->dbquery("DELETE FROM mcu_paket_d WHERE mpid={$mpid} AND  mmid NOT IN (".$mmid_exsis.")");
		}
		
		// DETAIL LAB
		if(is_array($lpid) && $ok)
		{
			// cek lab di mcu_paket_d udah ada apa belum
			$mpdid = $base->dbgetone("SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = -1 ");
			
			if($mpdid > 0)
			{
				$sql = "UPDATE mcu_paket_d 
						SET keterangan = ''
						WHERE mpid = ".$mpid." AND
							  mmid = -1 ";
			}
			else
			{
				$mpdid = $base->dbgetone("SELECT nextval('mcu_paket_d_mpdid_seq');");
				$sql = "INSERT INTO mcu_paket_d (mpdid, mpid, mmid, tarif, cost_dr, sales_rs, keterangan) 
									     VALUES (".$mpdid.",".$mpid.", -1 , 0, 0, 0, '0');";
			}			
			$ok = $base->dbquery($sql);
						
			$lpid_exsis = '0';
				
			foreach($lpid as $idx => $val)
			{
				//echo 'lpid : '.$lpid[$val].' || cost_dr_lab : '.$cost_dr_lab[$val].' || sales_rs_lab : '.$sales_rs_lab[$val].' || ket_lab : '.$ket_lab[$val].'<br>';
				
				$lpid_exsis .= ','.$idx;
				
				// cek dulu udah ada apa belum
				$cek_ada = 0;				
				if($mode=='edit')
				{
					$cek_ada = $base->dbgetone("SELECT mplid FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid = ".$idx);
				}
				
				if($cek_ada > 0)  // kalo sudah ada di edit aja
				{
					//edit icep, ada kso lab
					$sql = "UPDATE mcu_paket_list
							SET 
								-- tarif = ".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]).",
								tarif = ".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]+$cost_jp_lab[$idx]).",
								cost_dr = ".($cost_dr_lab[$idx]).",
								sales_rs = ".($sales_rs_lab[$idx]).",
								cost_jp = ".($cost_jp_lab[$idx]).",
								kso = ".($kso_lab[$idx]).",
								keterangan = '".$ket_lab[$idx]."',
                						modify_id = ".$_SESSION['userdata']->pid.",
                						modify_time = 'NOW()'
							WHERE mpdid = ".$mpdid." AND
								  lpid = ".$idx.";";
				}
				else              // kalo belum ada di tambah baru
				{
					//edit icep, ada kso lab
					$sql = "INSERT INTO mcu_paket_list (mpdid, lpid, 
													tarif, cost_dr,
													sales_rs, cost_jp, kso,
													keterangan, create_id, modify_id) 
										   VALUES (".$mpdid.",".$idx.",
										   		-- ".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]).", 
										   		".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]+$cost_jp_lab[$idx]).", 
													".($cost_dr_lab[$idx]).", 
													".($sales_rs_lab[$idx]).", ".($cost_jp_lab[$idx]).", ".($kso_lab[$idx]).", 
													'".$ket_lab[$idx]."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.");";
				}
				
				$ok = $base->dbquery($sql);
			}
			
			// DELETE yang ngga ada di list lagi
			$ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid NOT IN (".$lpid_exsis.")");
		}

		// DETAIL LAB
                if(is_array($lpid_pa) && $ok)
                {
                        // cek lab di mcu_paket_d udah ada apa belum
                        $mpdid = $base->dbgetone("SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = -3 ");

                        if($mpdid > 0)
                        {
                                $sql = "UPDATE mcu_paket_d
                                                SET keterangan = ''
                                                WHERE mpid = ".$mpid." AND
                                                          mmid = -3 ";
                        }
                        else
                        {
                                $mpdid = $base->dbgetone("SELECT nextval('mcu_paket_d_mpdid_seq');");
                                $sql = "INSERT INTO mcu_paket_d (mpdid, mpid, mmid, tarif, cost_dr, sales_rs, keterangan)
                                                                             VALUES (".$mpdid.",".$mpid.", -3, 0, 0, 0, '0');";
                        }
                        $ok = $base->dbquery($sql);

                        $lpid_exsis = '0';

                        foreach($lpid_pa as $idx => $val)
                        {
                                //echo 'lpid : '.$lpid[$val].' || cost_dr_lab : '.$cost_dr_lab[$val].' || sales_rs_lab : '.$sales_rs_lab[$val].' || ket_lab : '.$ket_lab[$val].'<br>';

                                $lpid_exsis .= ','.$idx;

                                // cek dulu udah ada apa belum
                                $cek_ada = 0;
                                if($mode=='edit')
                                {
                                        $cek_ada = $base->dbgetone("SELECT mplid FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid = ".$idx);
                                }

				if($cek_ada > 0)  // kalo sudah ada di edit aja
                                {
                                        //edit icep, ada kso lab
                                        $sql = "UPDATE mcu_paket_list
                                                        SET
                                                                -- tarif = ".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]).",
                                                                tarif = ".($cost_dr_lab_pa[$idx]+$sales_rs_lab_pa[$idx]+$cost_jp_lab_pa[$idx]).",
                                                                cost_dr = ".($cost_dr_lab_pa[$idx]).",
                                                                sales_rs = ".($sales_rs_lab_pa[$idx]).",
                                                                cost_jp = ".($cost_jp_lab_pa[$idx]).",
                                                                kso = ".($kso_lab_pa[$idx]).",
                                                                keterangan = '".$ket_lab_pa[$idx]."',
                                                                modify_id = ".$_SESSION['userdata']->pid.",
                                                                modify_time = 'NOW()'
                                                        WHERE mpdid = ".$mpdid." AND
                                                                  lpid = ".$idx.";";
                                }
                                else              // kalo belum ada di tambah baru
                                {
                                        //edit icep, ada kso lab
                                        $sql = "INSERT INTO mcu_paket_list (mpdid, lpid,
                                                                                                        tarif, cost_dr,
                                                                                                        sales_rs, cost_jp, kso,
                                                                                                        keterangan, create_id, modify_id)
                                                                                   VALUES (".$mpdid.",".$idx.",
                                                                                                -- ".($cost_dr_lab[$idx]+$sales_rs_lab[$idx]).",
                                                                                                ".($cost_dr_lab_pa[$idx]+$sales_rs_lab_pa[$idx]+$cost_jp_lab_pa[$idx]).",
                                                                                                        ".($cost_dr_lab_pa[$idx]).",
                                                                                                        ".($sales_rs_lab_pa[$idx]).", ".($cost_jp_lab_pa[$idx]).", ".($kso_lab_pa[$idx]).",
                                                                                                        '".$ket_lab_pa[$idx]."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.");";
                                }

                                $ok = $base->dbquery($sql);
                        }

                        // DELETE yang ngga ada di list lagi
                        $ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid NOT IN (".$lpid_exsis.")");
                }

		
		// DETAIL RAD
		if(is_array($rsid) && $ok)
		{
			// cek lab di mcu_paket_d udah ada apa belum
			$mpdid = $base->dbgetone("SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = -2 ");
			
			if($mpdid > 0)
			{
				$sql = "UPDATE mcu_paket_d 
						SET keterangan = ''
						WHERE mpid = ".$mpid." AND
							  mmid = -2 ";
			}
			else
			{
				$mpdid = $base->dbgetone("SELECT nextval('mcu_paket_d_mpdid_seq');");
				$sql = "INSERT INTO mcu_paket_d (mpdid, mpid, mmid, tarif, cost_dr, sales_rs, keterangan) 
									     VALUES (".$mpdid.",".$mpid.", -2 , 0, 0, 0, '0');";
			}		
			$ok = $base->dbquery($sql);	
			
			$rsid_exsis = '0';
			
			foreach($rsid as $idx => $val)
			{
				//echo 'rsid : '.$rsid[$val].' || cost_dr_rad : '.$cost_dr_rad[$val].' || sales_rs_rad : '.$sales_rs_rad[$val].' || ket_rad : '.$ket_rad[$val].'<br>';
				
				$rsid_exsis .= ','.$idx;
			
				// cek dulu udah ada apa belum
				$cek_ada = 0;				
				if($mode=='edit')
				{
					$cek_ada = $base->dbgetone("SELECT mplid FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND rsid = ".$idx);
				}
				
				if($cek_ada > 0)  // kalo sudah ada di edit aja
				{
					$sql = "UPDATE mcu_paket_list
							SET
								-- tarif = ".($cost_dr_rad[$idx]+$sales_rs_rad[$idx]).",
								tarif = ".($cost_dr_rad[$idx]+$sales_rs_rad[$idx]+$cost_jp_rad[$idx]).",
								cost_dr = ".($cost_dr_rad[$idx]).",
								sales_rs = ".($sales_rs_rad[$idx]).",
								cost_jp = ".($cost_jp_rad[$idx]).",
								keterangan = '".$ket_rad[$idx]."'
							WHERE mpdid = ".$mpdid." AND
								  rsid = ".$idx.";";
				}
				else              // kalo belum ada di tambah baru
				{
					$sql = "INSERT INTO mcu_paket_list (mpdid, rsid, 
													tarif, cost_dr, 
													sales_rs, cost_jp,
													keterangan) 
										   VALUES (".$mpdid.",".$idx.",
													".($cost_dr_rad[$idx]+$sales_rs_rad[$idx]+$cost_jp_rad[$idx]).", ".($cost_dr_rad[$idx]).", 
													".($sales_rs_rad[$idx]).", ".($cost_jp_rad[$idx]).",
												  '".$ket_rad[$idx]."');";
				}
				
				$ok = $base->dbquery($sql);
			}
			
			// DELETE yang ngga ada di list lagi
			$ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE mpdid = ".$mpdid."  AND rsid NOT IN (".$rsid_exsis.")");
		}
				
    // update mcu_paket_tarif
    $total_tarif = $total_dr + $total_rs + $total_jp;

    $rs_fg = $base->dbquery("SELECT * FROM firm_group");
    while(!$rs_fg->EOF)
    {
      $mptid = $base->dbgetone("SELECT mptid FROM mcu_paket_tarif WHERE fgid = ".$rs_fg->fields['fgid']." AND mpid = ".$mpid);

      if($mptid=='')
      {
        $sql_u = "INSERT INTO mcu_paket_tarif (mpid,fgid, tarif, skb) 
              VALUES (".$mpid.", ".$rs_fg->fields['fgid'].", ".$total_tarif.", 0);";
      }
      else
      {
        $sql_u = "UPDATE mcu_paket_tarif 
              SET tarif = ".$total_tarif."
              WHERE mptid = ".$mptid;
      }
      
      if ($ok) $ok = $base->dbquery($sql_u);

            $rs_fg->movenext();
    }
					 
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
			
		if (!$ok){
			$errmsg = $base->db->errorMsg();
			$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
			$base->db->rollbackTrans();
		}
		else{
			$base->db->commitTrans();
		}
				
		die("<script language=\"javascript\">window.opener.location.replace('?mod=mcu_sub_setup&cmd=list_paket_mcu');window.close();</script>");	
	}/*}}}*/

  function sub_view_paket_mcu($base)/*{{{*/ //TODO RAPIHIN BOS!!!!
  {
	  	if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl("mcu_paket_view.html");
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 'yes') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=mcu_paket_view.xls');
			$tpl = $base->_get_tpl('mcu_paket_view_prn.html');

			// CSS. dadan 2006-08-31
			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);

			$this->no_format_money = true;
		} elseif ($is_print=='yes')
			$tpl = $base->_get_tpl('mcu_paket_view_prn.html');

		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
 
		$mpid=$this->get_var('mpid');
		$periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");

		$sql="SELECT a.*,b.module_name,b.tarif as trf ,a.tarif
			FROM mcu_paket_d a,mcu_module b 
			WHERE a.mmid=b.mmid AND mpid='{$mpid}'
			ORDER BY a.mpdid";
		$rs=$base->dbquery($sql);
		
		$i=1; 
		
		while(!$rs->EOF)
		{
			$har=0;
			if(($rs->fields['mmid']=='-1')||($rs->fields['mmid']=='-2')||($rs->fields['mmid']=='-3'))  // UNTUK DETAIL LAB DAN RADIOLOGI
			{
				$tarif=0;
				$har=0;
				$har_doc=0;
				$har_rs=0;			
				$har_jp=0;			
				$har_kso=0;//icep
		                $ket = '';//icep		
				//edit icep	18-08-14
								
				$sql="SELECT (CASE WHEN a.lpid IS NOT NULL THEN
									b.lpname
								   WHEN a.rsid IS NOT NULL THEN
								   	c.jenis_periksa
							 END) as nama,
							 (CASE WHEN a.lpid IS NOT NULL THEN
									  (e.cost_dr + e.sales_rs)
								   WHEN a.rsid IS NOT NULL THEN
								   	  (d.cost_dr + d.sales_rs)
							 END) as tarif_dasar,
							 a.tarif, a.cost_dr, a.sales_rs , a.kso, a.keterangan
								, a.cost_jp
					  FROM mcu_paket_list a
					  		LEFT JOIN laboratory_param b ON a.lpid = b.lpid
					  		LEFT JOIN laboratory_tarif e ON a.lpid = e.lpid AND e.hcid = 0 AND e.fgid = 1 AND e.periode_id = $periode_id
					  		LEFT JOIN radiologi_setup c ON a.rsid = c.rsid
					  		LEFT JOIN radiologi_tarif d ON a.rsid = d.rsid AND d.hcid = 0 AND d.fgid = 1 AND d.periode_id = $periode_id
					  WHERE a.mpdid= ".$rs->fields['mpdid']." ";
				$rs_hrg=$base->dbQuery($sql);
				while(!$rs_hrg->EOF)
				{
					$tpl1->assignDynamic('row1',array(
						'VDIS'		=>	'',
						'VNM1'		=>	$rs_hrg->fields['nama'],// haekal
						'VTRF1'		=>	$this->format_money($base,$rs_hrg->fields['tarif_dasar']),
						'VHRG1'		=>	$this->format_money($base,$rs_hrg->fields['tarif']),						
						'VHRG_DOC1'	=>	$this->format_money($base,$rs_hrg->fields['cost_dr']),
						'VHRG_RS1'	=>	$this->format_money($base,$rs_hrg->fields['sales_rs']),
						'VHRG_JP1'	=>	$this->format_money($base,$rs_hrg->fields['cost_jp']),
						'VHRG_KSO1'	=>	$this->format_money($base,$rs_hrg->fields['kso']),//icep
			                        'VKET1'     => $rs_hrg->fields['keterangan'],//icep
						));          
					$tpl1->parseConcatDynamic('row1');	
					$tarif +=  $rs_hrg->fields['tarif_dasar'];
					$har+=$rs_hrg->fields['tarif'];
					$har_doc+=$rs_hrg->fields['cost_dr'];
					$har_rs+=$rs_hrg->fields['sales_rs'];
					$har_jp+=$rs_hrg->fields['cost_jp'];
					$har_kso+=$rs_hrg->fields['kso'];//icep		
					$rs_hrg->moveNext();
				}
			}
			else
			{
				$tarif	=intval($rs->fields['tarif']);
				//$ket		=$rs->fields['data'];
				$ket		=$rs->fields['keterangan'];//edit icep
				$tam		='';
				$har		=intval($rs->fields['tarif']);
				$har_doc=intval($rs->fields['cost_dr']);
				$har_rs	=intval($rs->fields['sales_rs']);
				$har_jp	=intval($rs->fields['cost_jp']);
				$har_kso = intval($rs->fields['kso']);//icep
				
				$tpl1->assignDynamic('row1',array('VDIS'=>'display:none'));
				$tpl1->assignDynamic('row1',array(
					'VDIS'		=>	'',
					'VNM1'		=>	'',// haekal
					'VTRF1'		=>	'',
					'VHRG1'		=>	'',
					'VHRG_DOC1'	=>	'',
					'VHRG_RS1'	=>	'',
					'VHRG_JP1'	=>	'',
					'VHRG_KSO1'	=>	'',//icep
			                'VKET1'     =>  '',//icep
				));          			  
				$tpl1->parseConcatDynamic('row1');
			}
		
			$tpl->assignDynamic('row',array(
				'VNO'=>$i,            
				'VNM'=>$rs->fields['module_name'],
				'VTRF'=>$this->format_money($base,$tarif),
				'VHRG'=>$this->format_money($base,$har),
				'VHRG_DOC'=>$this->format_money($base,$har_doc),
				'VHRG_RS'=>$this->format_money($base,$har_rs),
				'VHRG_JP'=>$this->format_money($base,$har_jp),
				'VHRG_KSO'=>$this->format_money($base,$har_kso),//icep
				'VKET'=>$ket,
				'VTAM'=>$tam
			));
			
			$trf+=$tarif;
			$tot_har += $har;//cv 121114
			$i++;
			$rs->moveNext();
			$tpl->parseConcatDynamic('row');
			$tpl2->emptyparsedpage();
		}
		
		//$trf=$rs->fields['tarif']*100/(100-$rs->fields['discount']);
		$sql="SELECT * FROM mcu_paket WHERE mpid='{$mpid}'";
		$rs=$base->dbquery($sql);
		
		$coa = $base->dbGetOne("SELECT coacode || ' - ' || coaname FROM gl_coa WHERE coaid = " . (($rs->fields['coaid']) ? $rs->fields['coaid'] : -1));
		$coabeban = $base->dbGetOne("SELECT coacode || ' - ' || coaname FROM gl_coa WHERE coaid = " . (($rs->fields['coaid_cost']) ? $rs->fields['coaid_cost'] : -1));
		
		$tpl->assign(array(
			  'VMPID'=>$mpid,
			  'VNAMA'=>$rs->fields['paket_name'],
			  'VTARIF'=>$this->format_money($base,$trf),
			  'VDIS'=>$rs->fields['discount'],
			  //'VTOTAL'=>$this->format_money($base,$trf),
			  'VTOTAL'=>$this->format_money($base,$tot_har),//cv 121114
			  'SID'=>MYSID,
			  'Paket_ MCU'=>$base->getLang('PAKET MCU'),
			  'Modul_MedicalCheckUp'=>$base->getLang('MODUL MEDICAL CHECK UP'),
			  'Nama'=>$base->getLang('nama'),
			  'Tarif_Dasar'=>$base->getLang('tarif dasar'),
			  'Harga'=>$base->getLang('harga'),
			  'Keterangan'=>$base->getLang('keterangan'),
			  'Tutup'=>$base->getLang('tutup'),
			  'Nama_Paket'=>$base->getLang('Nama Paket'),
			  
			  'Cost Dr'		=>	$base->getLang('Cost Dr'),
			  'Sales Rs'	=>	$base->getLang('Sales Rs'),		
				'VCOA'  		=>	$coa,
				'VCOABEBAN'	=>	$coabeban,
			  'KSO'	        =>	$base->getLang('KSO'),//icep
			  ));
    

		$this->tpl =& $tpl;
	  }/*}}}*/

	function sub_mcu_tarif($base)/*{{{*/
  	{
  		$from = $this->get_var('from');

  		if ($from == 'crm')
			$tpl = $base->_get_tpl("crm_mcu_paket_tarif.html");
		else
    		$tpl = $base->_get_tpl('mcu_paket_tarif.html');

		$tpl->defineDynamicBlock('row');	
		
		$mpid = $this->get_var('mpid');
		
		$nama_mcu = $base->dbgetone("SELECT paket_name FROM mcu_paket WHERE mpid = ".$mpid);
						
		$tpl->assign(array(
			'VMPID'			=> $mpid,
			'NAMAPAKET' 	=> $nama_mcu,
			'FGNAME'		=> $base->getlang('Group Perusahaan'),
			'HARGA'			=> $base->getlang('Harga'),
			'SKB'			=> $base->getlang('SKB'),
			'IUR'			=> $base->getlang('IURBAYAR'),
			'SID'			=> MYSID,
		));	
		
		$sql = "select a.fgid, a.fgname, b.tarif,a.use_skb,coalesce(b.skb,0) as skb
						from firm_group a left join mcu_paket_tarif b on (a.fgid = b.fgid and mpid = ".$mpid.") 
						order by a.fgid";
		//echo $sql;
		$rs = $base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
					'VFGID' 	=> $rs->fields('fgid'),
					'VFGNAME' 	=> $rs->fields('fgname'),
					'VTARIF' 	=> round($rs->fields('tarif'),0),
					'VSKB' 		=> round($rs->fields('skb'),0),
					'VIUR' 		=> round($rs->fields('tarif')-$rs->fields('skb'),0),
					'VTARIF2'	=> $this->format_money($base, $rs->fields('tarif'), false, 2),
					'VSKB2'		=> $this->format_money($base, $rs->fields('skb'), false, 2),
					'VIUR2'		=> $this->format_money($base, $rs->fields('tarif') - $rs->fields('skb'), false, 2),
					'HIDE' 		=> ($rs->fields('use_skb'))?'text':'hidden',
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
						
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_mcu_tarif($base)/*{{{*/
  	{
		$mpid = $this->get_var('mpid');
		$tarif = $this->get_var('tarif');
		$skb = $this->get_var('skb');
		
		//if($_SESSION['userdata']->pid==1) $base->db->debug = true;	
    	$base->db->beginTrans();
		
		foreach($tarif as $fgid => $harga)
		{
			$cek = $base->dbgetone("SELECT mptid FROM mcu_paket_tarif WHERE fgid = ".$fgid." AND mpid = ".$mpid);
			
			if($cek > 0)
				$sql = "UPDATE mcu_paket_tarif SET skb=".$skb[$fgid].", tarif = ".$harga." WHERE fgid = ".$fgid." AND mpid = ".$mpid;
			else
				$sql = "INSERT INTO mcu_paket_tarif (tarif, fgid, mpid) VALUES (".$harga.", ".$fgid.", ".$mpid.")";
				
			$ok = $base->dbquery($sql);
			
			if(!$ok) break;
		}
		
		if($base->db->debug == true)
		{
      		$base->db->RollbackTrans();
			die('DEBUG');
		}
		
		if ($ok)
		{
		  $base->db->CommitTrans();
		  $msg = "Data berhasil disimpan";
		}
		else //rollback
		{
		  $base->db->RollbackTrans();
		  $msg = "Data GAGAL disimpan";
		}
		
		die('<script language="JavaScript">alert("'.$msg.'.");window.close();</script>');
		
		
	}/*}}}*/

	function sub_mcu_lab_param_page_xxx($base) /*{{{*/
	{

		$regpid = $this->get_var('regpid');
		$locid = $this->get_var('locid');

		$sql = "SELECT COUNT(lpid)
				FROM laboratory_param
				WHERE is_test='t'";
		$count_data = intval($base->dbGetOne($sql));
		$maxrow     = round(@intval($count_data)/5);
		$ifirm_id   = $this->get_var('ifirm_id');
		$tpl       = $base->_get_tpl('laboratory_form_mcu.html');
		$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
		
		$tpl->assign("disp", "none");
		
		$vno = 1;
		$vrow_no = 0;
		$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
	
		$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
				from lab_group_deases a, department b  
				where a.did is  not null and a.is_display='t' and a.is_delete = 'f' and a.did = b.did order by a.urutan";
		$rs  = $base->db->Execute($sql);
	
		//echo "$sql";
		$count_data = $rs->RecordCount();
		$max_row    = round((@intval($count_data)) / 5 );
		
		if($rs->EOF)
		{
			$tpl2->assign(array(
			'row_1g' => '',
			'row_2g' => '',
			'row_3g' => '',
			'row_4g' => '',
			'row_5g' => ''
			));
		}
		else
		{
			while(!$rs->EOF)
			{                 
				if($deptid != $rs->fields['did'] )
				{
					$deptid = $rs->fields['did'];
					$dept   = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'
					</strong></td></tr>';
				}
				else
				{
					if( $vno == 1    && $vrow_no > -1 )
					{
						$dept = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'
						</strong></td></tr>';
					}
					else
					{
						$dept = '';
					}
				}
				$v_lpid = explode(';',$rs->fields['ltpid']);
				$val_lp=COUNT(explode(';',$rs->fields['ltpid']));
				$par="";
				$i=1;
				while($i<=$val_lp)
				{
					if($v_lpid[$i] !='')
					{
						$nil=$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$v_lpid[$i]}");
						$par[$i]=$nil;
						$par_v=";".$par[$i-1].";".$par[$i];
					}
					$i++;
				}
				$tpl->assign('LP_PARAM',$par_v);
				$val_vrow[$vrow_no] = 1;
				$tpl->assignDynamic($vrow[$vrow_no], array(
				'DEPT'			=> $dept,
				'EXCEPT'  		=> "",
				'PARAM'   		=> $rs->fields['name'],
				'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
				'text'			=> $rs->fields['description'],
				'valuegroup'   	=> $rs->fields['ltpid'],
				'lgdid'			=> $rs->fields['lgdid'],
				
				));
				$tpl->parseConcatDynamic($vrow[$vrow_no]);
				$vno++;
				$rs->moveNext();
			}
			//yg rownya ga ada kosongkan aja
			for($i=0;$i<5;$i++){
				if(empty($val_vrow[$i])){
					//print_r($val_vrow[$i]."<br>".$i);
					$rownya = $i+1;
					$tpl->assign(array(
					"row_".$rownya."g" => '',
					));
				}
			}
		}	

			$tplx =& $tpl->defineDynamicBlock('row');
			$tply =& $tplx->defineDynamicBlock('rew');
			$tplz =& $tply->defineDynamicBlock('riw');
					
			//Message untuk membantu user mencari pemeriksaan
			$tpl->assign('VMSG','<strong>Tekan tombol <b>CTRL+F</b> agar mencul pencarian text untuk membatu mencari nama pemeriksaan lab</strong>');

			$sql = "SELECT lpgid,lpgrname 
					FROM lab_paramgroup 
					WHERE lpgid IN (SELECT DISTINCT lpgid 
									FROM laboratory_param
									WHERE is_test='t')
					ORDER BY no_urut";
			$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			  $this->tpl = $tpl;
			  return;
			}

			  $cek_riw2 = true;

			$i = 1;$curline=0;
			$maxelement = 0;
				//echo $maxrow."yahya";
			
			if($hcid == '')
			{
				$hcid=0;
			}
			
			
			while (!$rs->EOF)
			{
			  //reset smallest block
			  $tplz->emptyParsedPage();
			  
			  $tply->assign('GROUP',$rs->fields['lpgrname']);
				
				$fgid=1;//harga standard
				if($ifirm_id!="")
				{
					$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$ifirm_id");
					$sql_except = "(select c.ieid from insurance_exception c where c.bphid=4 and c.service_id=a.ltpid and c.ifirm_id=$ifirm_id) as except,";
				}
				$sql = "SELECT $sql_except
								b.*,(c.tarif)::BIGINT as test_price FROM laboratory_param b,laboratory_tarif c
						WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test='t' AND b.lpid=c.lpid AND c.hcid=$hcid and c.fgid={$fgid}
						ORDER BY b.urutan";
														
			  $rs2 = $base->dbquery($sql);
			  if ($rs2->EOF)
			  {
				//echo "$sql <br>";
				$cek_riw2 = false;
				$tply->assignDynamic('riw',array(
					   'VNONE'	  => 'none',
					   'EXCEPT'	  => '',
					   'PARAM'    => '',
					   'LPID'     => '',
					   'OPPONENT' => '',
					   'VHRG'	  => ''
				));
				//$tply->assign('riw',"");
			  }
					
			  while (!$rs2->EOF)
			  {
						//echo $col."yahoo";	
				if ($curline > $maxrow)
				{
					$curline = 0;
				   
					$tplx->parseConcatDynamic('rew');
					$tpl->parseConcatDynamic('row');
					$tply->emptyParsedPage();
					$tplz->emptyParsedPage();
					//---resetting ...
					$tply->assign('GROUP',$rs->fields['lpgrname']);
					$i++;
							
				}
						
						//echo $rs2->fields['lpname']. $curline ."<br>";
				$tply->assignDynamic('riw',array(
					   'VNONE'	  => '',
					   'EXCEPT'	  => $rs2->fields['except']!=""?"'".$rs2->fields['lpname']."'":"''",
					   'PARAM'    => $rs2->fields['lpname'],
					   'LPID'     => $rs2->fields['lpid'],
					   'OPPONENT' => ($rs2->fields['is_rujukan']=='f') ? "p[".$rs2->fields['lpid']."]" : "",
					   'VHRG'	  => $rs2->fields['test_price']
				));
				
				$tply->parseConcatDynamic('riw');
				$cek_riw2 = true;
				$curline++;
				$rs2->moveNext();
				
				$maxelement++;
				
				}
					
			  $tplx->parseConcatDynamic('rew');
			  
			  $rs->moveNext();
			  if($rs->EOF)
				$tpl->parseConcatDynamic('row');
			  //$curline++;
			}

			$tpl->Assign('NUMTD',$i);
			$tpl->assign('MAXELEMENT',$maxelement);

			$this->tpl = $tpl;
	}/*}}}*/

	function sub_mcu_lab_param_page ($base) /*{{{*/
  {
//$base->db->debug=true;
		$tpl2 = $base->_get_tpl('mcu_lab_form.html');

    $mpid = $this->get_var('mpid', 0);
    $test = $this->get_var('test', '');
    $lpgid = $this->get_var('lpgid', '');
    $is_pa = $this->get_var('is_pa', 'f', 'txt');

    if($test!='') $sql_filter = " AND LOWER(b.lpname) LIKE '%".strtolower($test)."%' ";

    $sql_cb = "SELECT lpgrname, lpgid FROM lab_paramgroup ORDER BY no_urut, lpgrname";
    $rs_cb = $base->dbquery($sql_cb);     
    $cmbgroup = $rs_cb->getmenu2('lpgid',$lpgid,true,false,0,'class="textbox"');  

    $tpl2->Assign(array(
      'SID' => MYSID,
      'VTEST' => $test,
      'MPID'  => $mpid,
      'CMBGROUP' => $cmbgroup,
      'IS_PA' => $is_pa
    ));

		$tpl2->defineDynamicBlock('row');
    $periode_id = $base->dbGetOne("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW() AND is_active IS TRUE");

		// lab test group
    if($lpgid!='') $sql_filter_gr = " AND lpgid = ".$lpgid." ";

	if($is_pa == 'f'){
		$sql_filter_gr .= " AND is_pa = 'f' ";
	}else{
		$sql_filter_gr .= " AND is_pa = 't' ";
	}

		$sql = "SELECT lpgid, lpgrname FROM lab_paramgroup WHERE 1=1 ".$sql_filter_gr." ORDER BY no_urut";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
    {
      $tpl2->Assign('row', '');
      $this->tpl = $tpl2;
      return;
		}

		$i = 1;
    $maxelement = 0;
		while (!$rs->EOF)
    {
      $tpl3 = $base->_get_tpl('mcu_lab_group.html');

      $tpl3->defineDynamicBlock('row');

  		$tpl3->assign('GROUP', $rs->fields['lpgrname']);

      // icep, tambah ,a.kso
      $sql = "SELECT b.*, b.lpid, b.lpname, (COALESCE(a.cost_dr,0) + COALESCE(a.sales_rs,0)) AS tarif,
								a.ltid, COALESCE(a.cost_dr,0) as cost_dr, COALESCE(a.sales_rs,0) as sales_rs, COALESCE(a.kso, 0) kso
								, COALESCE(a.cost_jp, 0) as cost_jp
              FROM laboratory_param b
              LEFT JOIN laboratory_tarif a ON a.lpid = b.lpid
              WHERE b.lpgid = {$rs->fields['lpgid']} AND a.hcid = 0 AND a.fgid = 1 AND a.periode_id = $periode_id AND b.is_active IS TRUE
                    ".$sql_filter."
              ORDER BY b.urutan, b.lpname";
      $rs2 = $base->dbQuery($sql);

      if ($rs2->EOF) $tpl3->assign('row', '');

  		while (!$rs2->EOF)
      {
        $sqcheck = "SELECT a.mplid
                    FROM mcu_paket_list a
                    JOIN mcu_paket_d b ON b.mpdid = a.mpdid AND b.mpid = $mpid
                    WHERE a.lpid = ".$rs2->fields['lpid'];
        $rsc = $base->dbQuery($sqcheck);

        if (!$rsc->EOF)
        {
          $c = '<script language="javascript">
                  GetObjectByName(\'p['.$rs2->fields['lpid'].']\').checked = true;
                  window.opener.tam_param_lab(\''.$rs2->fields['lpname'].'\','.$rs2->fields['tarif'].','.$rs2->fields['lpid'].',\'add\','.$rs2->fields['cost_dr'].','.$rs2->fields['sales_rs'].');
                </script>';
        }
        else $c = '';

        $tpl3->assignDynamic('row', array(
          'PARAM'     => $rs2->fields['lpname'],
  				'LPID' 	    => $rs2->fields['lpid'],
  				'VHRG'		  => $rs2->fields['tarif'],
  				'VHRG_DOC'  => $rs2->fields['cost_dr'],
  				'VHRG_RS'	  => $rs2->fields['sales_rs'],
  				'VHRG_JP'  => $rs2->fields['cost_jp'],
  				'VHRG_KSO'  => $rs2->fields['kso'], // icep
				'DATA2'     => $c,
				'VIS_PA'    => $is_pa,
        ));

    		$tpl3->parseConcatDynamic('row');
    		$rs2->MoveNext();

    		$maxelement++;
    	}

      $tpl2->assignDynamic('row', "P".$i, $tpl3->parsedPage());

      if ($i == 5)
      {
        $i = 1;
        $tpl2->parseConcatDynamic('row');
      }
      else $i++;

  		$rs->moveNext();
    }

		if ($i <= 5)
    {
      for ($j = $i; $j <= 5; $j++)
        $tpl2->assignDynamic('row', "P".$j, '&nbsp;');

  		$tpl2->parseConcatDynamic('row');
		}

		$tpl2->assign('MAXELEMENT', $maxelement);
		$this->tpl =& $tpl2;
  } /*}}}*/

	function sub_mcu_rad_param_page($base)/*{{{*/
	{
	   //$base->db->debug = true;
  		$tpl2 = $base->_get_tpl('mcu_radiologi_form.html');

      $mpid = $this->get_var('mpid', 0);
      $test = $this->get_var('test', '');
      $rgrid = $this->get_var('rgrid', '');

      $sql_cb = "SELECT rad_group_name, rgrid FROM radiologi_group ORDER BY no_urut, rad_group_name";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmbgroup = $rs_cb->getmenu2('rgrid',$rgrid,true,false,0,'class="textbox"');  

      $tpl2->Assign(array(
        'SID' => MYSID,
        'VTEST' => $test,
        'MPID'  => $mpid,
        'CMBGROUP' => $cmbgroup,
      ));

    		$tpl2->defineDynamicBlock('row');
			$mpid = $this->get_var('mpid',0);	
      $periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");

    		//lab test group
    		//$sql = "SELECT rsid,jenis_periksa,stdprice,is_reserve FROM radiologi_setup ORDER BY jenis_periksa";

      if($test!='') $sql_filter = " AND LOWER(a.jenis_periksa) LIKE '%".strtolower($test)."%' ";
      if($rgrid!='') $sql_filter .= " AND c.rgrid = ".$rgrid." ";

			$sql = "SELECT b.rsid as rsid,
							--COALESCE(a.jenis_periksa, '') || ' (Group : ' || COALESCE((SELECT x.fgname FROM firm_group x WHERE x.fgid = b.fgid), '') || ')'  as jenis_periksa,
							--(c.rad_group_name || ' - ' || a.jenis_periksa) as jenis_periksa,
                            c.rad_group_name , a.jenis_periksa,
							b.tarif_khusus as stdprice,a.is_reserve
							, b.cost_dr, b.sales_rs 
							, b.cost_jp
					FROM radiologi_setup a
						 JOIN radiologi_tarif b ON b.rsid=a.rsid AND b.hcid=0 AND b.fgid=1 AND b.periode_id = $periode_id
						 JOIN radiologi_group c ON c.rgrid = a.rgrid 
          WHERE 1=1 ".$sql_filter."
					ORDER BY c.no_urut, c.rad_group_name, a.urutan, a.jenis_periksa";
    		$rs = $base->dbquery($sql);
    		if ($rs->EOF){	  	
      			$tpl2->Assign('row','');
      			$this->tpl = $tpl2;
      			return;
    		}	
		$tpl3 = $base->_get_tpl('mcu_radiologi_group.html');
	  	$tpl3->defineDynamicBlock('row');
		$maxelement=0;
		$rad_group_name = '';
    		while (!$rs->EOF)
			{	
				if($rs->fields['is_reserve']=="t") {
					$disable="";
					$bgcolor="#FE9576";
				}
				else {
					$disable="";
					$bgcolor="#F5F5F5";
				}
			
				$sqcheck = "SELECT a.mplid
							FROM mcu_paket_list a
								 JOIN mcu_paket_d b ON b.mpdid=a.mpdid AND b.mpid=$mpid
							WHERE a.rsid=".$rs->fields['rsid'];	
				$rsc = $base->dbquery($sqcheck);
				if(!$rsc->EOF) {					
					$c = '<script language="javascript">								
								GetObjectByName(\'p['.$rs->fields['rsid'].']\').checked = true;										
								window.opener.tam_param_rad(\''.$rs->fields['jenis_periksa'].'\','.$rs->fields['stdprice'].','.$rs->fields['rsid'].',\'add\','.$rs->fields['cost_dr'].','.$rs->fields['sales_rs'].');
							</script>';					
				} else $c = '';
				
				if($rs->fields['rad_group_name'] != $rad_group_name ) {
					$group_name = " <tr>
										<td class='subhead'>
											<strong>".$rs->fields['rad_group_name']."</strong>
										</td>
									</tr>";
				} else {
					$group_name = "";
				}
				$rad_group_name = $rs->fields['rad_group_name'];
				
				$tpl3->assign('GROUP',$base->getLang('Nama Pemeriksaan'));
      			$tpl3->assignDynamic('row',array(
          			'GROUP_NAME'=> $group_name,
          			'RADIO'		=> $rs->fields['jenis_periksa'],
          			'DISABLE' 	=> $disable,
          			'BGCOLOR' 	=> $bgcolor,
          			'RSID' 		=> $rs->fields['rsid'],				
          			'VHRG'		=> $rs->fields['stdprice'],
					'VHRG_DOC'	=> $rs->fields['cost_dr'],
					'VHRG_RS'	=> $rs->fields['sales_rs'],
					'VHRG_JP'	=> $rs->fields['cost_jp'],
					'DATA2'		=> $c
				));				
      			$tpl3->parseConcatDynamic('row');
	    		$rs->moveNext();
				$maxelement++;
    		}
		$tpl2->assign('MAXELEMENT',$maxelement);
		$tpl2->assignDynamic('row','P',$tpl3->parsedPage());    
		$this->tpl =& $tpl2;
  }/*}}}*/
  
  
  function sub_popup_obg($base)/*{{{*/
  	{					
    		$tpl = $base->_get_tpl('obgyn_popup.html');
    		$tpl->defineDynamicBlock('row');		    		
			$mpid = $this->get_var('mpid',0);			
    		$sql = "SELECT a.ptiid,d.pttid,(COALESCE(a.tdkname, '') || ' (Group : ' || COALESCE(e.fgname, '') || ')') as tdkname,d.tarif_tdk,d.cost_dr, d.sales_rs 
					FROM poly_tdk_list a, poly_tdk_sub b, department c, poly_tdk_tarif d , firm_group e 
    				WHERE a.ptsid=b.ptsid AND b.did=c.did AND b.did=8 AND d.ptiid=a.ptiid AND d.hcid=0 AND d.ttid=1 AND e.fgid=d.fgid 
    				ORDER BY a.tdkname";				
				$sql = "SELECT a.ptiid,d.pttid,(COALESCE(a.tdkname, '') || ' (Group : ' || COALESCE(e.fgname, '') || ')') as tdkname,d.tarif_tdk,d.cost_dr, d.sales_rs 
					FROM poly_tdk_list a, poly_tdk_sub b, department c, poly_tdk_tarif d , firm_group e 
    				WHERE a.ptsid=b.ptsid AND b.did=c.did AND b.did=8 AND d.ptiid=a.ptiid AND d.hcid=0 AND d.ttid=1 AND e.fgid=d.fgid AND e.fgid = 1 
    				ORDER BY a.tdkname";
    		$rs = $base->dbquery($sql);
    		
    		if ($rs->EOF){	  	
      			$tpl2->Assign('row','');
      			$this->tpl = $tpl2;
      			return;
    		}	
    		$maxelement=0;				
    		while (!$rs->EOF) 
			{	    			
				if($rs->fields['is_reserve']=="t") {
					$disable="";
					$bgcolor="#FE9576";
				}
				else {
					$disable="";
					$bgcolor="#F5F5F5";
				}		  
				
				$sqcheck = "SELECT a.mplid
							FROM mcu_paket_list a
								 JOIN mcu_paket_d b ON b.mpdid=a.mpdid AND b.mpid=$mpid
							WHERE a.pttid=".$rs->fields['ptiid'];	
				$rsc = $base->dbquery($sqcheck);				
				if(!$rsc->EOF) {					
					$c = '<script language="javascript">								
								GetObjectByName(\'p['.$rs->fields['pttid'].']\').checked = true;
								//update_item(GetObjectByName(\'p['.$rs->fields['pttid'].']\').checked,\''.$rs->fields['tdkname'].'\',\''.$rs->fields['pttid'].'\',k'.$rs->fields['pttid'].','.$rs->fields['tarif_tdk'].','.$rs->fields['cost_dr'].','.$rs->fields['sales_rs'].');								
								window.opener.tam_obgyn_popup(\''.$rs->fields['tdkname'].'\','.$rs->fields['tarif_tdk'].','.$rs->fields['pttid'].',\'add\','.$rs->fields['cost_dr'].','.$rs->fields['sales_rs'].');
							</script>';					
				} else {
					$c = '';					
				}
				
      			$tpl->assignDynamic('row',array(
          			'OBGYN'		=> $rs->fields['tdkname'],
          			'DISABLE' 	=> $disable,
          			'BGCOLOR' 	=> $bgcolor,
          			'PTIID' 	=> $rs->fields['ptiid'],
					'VHRG'		=> $rs->fields['tarif_tdk'],
					'VHRG_DOC'	=> $rs->fields['cost_dr'],
					'VHRG_RS'	=> $rs->fields['sales_rs'],
					'DATA2'		=> $c,					
			));
      			$tpl->parseConcatDynamic('row');
	    		$rs->moveNext();
			$maxelement++;
    		}
    		$tpl->assign('MAXELEMENT',$maxelement);		
		$this->tpl =& $tpl;
  }/*}}}*/

  function sub_paket_patient($base)/*{{{*/
  {		
    $tpl = $base->_get_tpl("mcu_paket_patient.html");
    $tpl ->defineDynamicBlock('row');
   	$regpid=$this->get_var('regpid');
   	$pid=$this->get_var('pid');
   	
	//header
   	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
   	
	$sql="SELECT mpid,mpaid,doc_id FROM mcu_pasien WHERE regpid='{$regpid}'";
   	$rs=$base->dbquery($sql);
    	
	if($rs->numRows()>0)
	{
		if($pid==0)
			$nama=$this->_get_patient_bebas_name($base,$regpid);
		else
			$nama=$this->_get_patient_name($base,$pid);

    $cek_bpid = $base->dbGetone("SELECT e.bpid
                  FROM person a
                  JOIN regpatient b ON a.pid = b.pid
                  JOIN mcu_pasien c ON b.regpid = c.regpid
                  JOIN mcu_paket d ON d.mpid = c.mpid
                  JOIN (SELECT a.bpid, COALESCE(a.from_regpid, a.regpid) AS regpid, a.bill_id
                    FROM bill_patient_row a
                    WHERE a.bphid = 32) e ON e.regpid = c.regpid AND e.bill_id = c.mpaid
                  WHERE b.regpid = ".$regpid);

    $cek_discharged = $base->dbGetone("SELECT is_discharged FROM regpatient WHERE regpid = ".$regpid);

    $mpid  = $rs->fields['mpid'];
      $mpaid = $rs->fields['mpaid'];

    $done = $base->dbQuery("SELECT a.is_done_other, a.is_done_kesimpulan, a.is_done_riwayat
      FROM mcu_pasien a WHERE mpaid = {$rs->fields['mpaid']}");
	
		$tpl->assign(array(
			'VRM'=>$this->get_medical_record_id($pid),
			'VREG'=>$this->get_admit_id($regpid),
			'VNM'=>$nama,
			'VPID'=>$pid,
			'VREGPID'=>$regpid,
			'VKOOR'=>$this->_get_doctor_name($base,$rs->fields['doc_id']),
      'BTN_EDIT_TDK'  => $cek_discharged == 'f' || $cek_bpid == '' ? '<input class="btn btn-primary" type="button" name="bEditTindakan" id="bEditTindakan" value="Edit Tindakan" onClick="NewWindow(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\', \'mcu_edit_tindakan\', 800, 650, \'yes\');" />' : '',
      'VIS_DONE_RIWAYAT' => ($done->fields['is_done_riwayat'] == 't') ? 'checked' : '',
      'VIS_DONE_KESIMPULAN' => ($done->fields['is_done_kesimpulan'] == 't') ? 'checked' : '',
      'VIS_DONE_OTHER' => ($done->fields['is_done_other'] == 't') ? 'checked' : '',
		));

        // add dikdik 10 januari 2013
    	$mpdid = $base->dbgetOne("SELECT mpdid FROM mcu_paket_d where mpid=".$mpid."");


      # $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
      # if($is_finished=='t')
      # {
      # $status_riwayat = "<font style='color:green'><b>Sudah Selesai</b></font>";
      # }
      $status_riwayat = "<font style='color:red'><b>Belum Selesai</b></font>";

      $sedata = $base->dbGetOne("SELECT data FROM mcu_pasien WHERE regpid = $regpid");
      $undata = unserialize($sedata);
      if ( $undata['riwayat']['riwayat_finish'] == 't' ) {
        $status_riwayat = "<font style='color:green'><b>Sudah Selesai</b></font>";
      }

		$tpl->assign('VSTATUS_RIWAYAT',$status_riwayat);
    $sql = "SELECT
        d.*,
        e.module_name,
        e.tarif,
        b.mcudid,
        b.is_cancel,
        b.persentase_pengurang_tarif,
        (CASE
          WHEN d.mmid = -1 THEN
	    aa.tester_id
	  WHEN d.mmid = -3 THEN
	    xx.tester_id
          WHEN d.mmid = -2 THEN
            ab.tester_id
          ELSE
            CASE
            WHEN h.jmid NOTNULL THEN
              h.doctor_id
            ELSE
              ad.doctor_id
          END
        END) AS doctor_id,
        b.rsid,
        ab.romid,
        g.mstid,
        g.is_old,
        g.alid,
        ad.is_done,
        aa.is_finished AS is_done_lab,
        (CASE
          WHEN d.mmid = -1 THEN
	    aa.is_finished
	  WHEN d.mmid = -3 THEN
	    xx.is_finished
          WHEN d.mmid = -2 THEN
            (ab.tgl_selesai IS NOT NULL)
          ELSE
            CASE
            WHEN h.jmid NOTNULL THEN
              FALSE
            ELSE
              ad.is_done
          END
        END) AS is_done
	,b.note_cancel
      FROM
        mcu_pasien a
      INNER JOIN (
        SELECT ba.mpaid, ba.is_cancel, ba.persentase_pengurang_tarif, bb.mpdid, rsid, NULL AS mcudid, ba.note_cancel FROM mcu_pasien_list ba
        INNER JOIN mcu_paket_list bb ON ba.mplid = bb.mplid
        UNION ALL
        SELECT c.mpaid, c.is_cancel, c.persentase_pengurang_tarif, c.mpdid, NULL AS rsid, c.mcudid, c.note_cancel FROM mcu_dokter c
        ORDER BY mpdid
        ) b ON a.mpaid = b.mpaid
      INNER JOIN mcu_paket_d d ON
        b.mpdid = d.mpdid
      LEFT JOIN mcu_module e ON
        d.mmid = e.mmid
      LEFT JOIN laboratory_order_chem aa ON
        a.mpaid = aa.mpaid
	AND d.mmid = -1
	AND aa.is_pa != 't'
      LEFT JOIN laboratory_order_chem xx ON
	a.mpaid = xx.mpaid
	AND d.mmid = -3
	AND xx.is_pa = 't'
      LEFT JOIN radiologi_order_mst ab ON
        a.mpaid = ab.mpaid
        AND d.mmid = -2
        AND ab.romid = (
        SELECT
          romid
        FROM
          radiologi_order
        WHERE
          rsid = b.rsid
          AND regpid = a.regpid
        LIMIT 1)
      LEFT JOIN mcu_dokter ad ON 
        a.mpaid = ad.mpaid AND d.mpdid = ad.mpdid
      LEFT JOIN rehab_medik_tindakan_list h ON
        a.mpaid = h.mpaid
        AND h.regpid = $regpid
        AND h.ptiid = e.id_master
      LEFT JOIN mcu_setup_template g ON
        e.mstid = g.mstid
      INNER JOIN regpatient ac ON
        a.regpid = ac.regpid
      WHERE
        a.regpid = $regpid
      GROUP BY
        d.mpid,
        d.mpdid,
        e.module_name, 
        e.tarif,
        b.mcudid,
        b.is_cancel,
        b.persentase_pengurang_tarif, 
        aa.tester_id,
	ab.tester_id,
	xx.tester_id,
        h.jmid,
        h.doctor_id,
        ad.doctor_id,
        b.rsid,
        ab.romid,
        g.mstid,
        g.is_old,
        g.alid,
        ad.is_done,
        aa.is_finished,
	ab.tgl_selesai,
	xx.is_finished,
	b.note_cancel
      ORDER BY d.mpdid";
    //E: hotfix_edit_tindakan
				  
        //echo "<pre>$sql</pre>";    	
		$rs=$base->dbquery($sql);
    	$i=1; 
    	if(!$rs->EOF){		
	    	while(!$rs->EOF){
				$is_old_template = $rs->fields['is_old'];
    		switch($rs->fields['mmid'])
				{   
          case -1: // LAB
						$locid = $base->dbgetone("SELECT locid FROM laboratory_order_chem WHERE mpaid = ".$mpaid);
        		$von="";
						
						if($locid=='')
        			$vonp="alert('".$base->getLang('Order tidak ditemukan')."');";
						else {
              $href = "sysmex/pdf/{$locid}.pdf";
        			$vonp="NewWindow('{$href}', 'mcu_lab_print', 900,630, 'yes');";
            }
        		break;		        	   		
        	case -2: // RAD
            //$romid = $base->dbgetone("SELECT romid FROM radiologi_order_mst WHERE mpaid = ".$mpaid);
            $romid = $rs->fields['romid'];
        		$von="";
						
						if($romid=='') {
        			$vonp="alert('".$base->getLang('Order tidak ditemukan')."');";
            }
						else {
              $href = "print.php?mod=radiologi_result&romid={$romid}&".MYSID."";
        			$vonp="NewWindow('{$href}', 'mcu_form_print{$i}', 900,630, 'yes');";
            }
	    break;
		case -3: //Patologi Anatomi
			$locid = $base->dbgetone("SELECT locid FROM laboratory_order_chem WHERE mpaid = ".$mpaid);
                        $von="";

                        if($locid=='')
                                $vonp="alert('".$base->getLang('Order tidak ditemukan')."');";
                        else {
              			$href = "print.php?mod=laboratory_list_order_search_detail&locid=".$locid."&".MYSID."";
				
				$vonp="NewWindow('{$href}', 'mcu_lab_print', 900,630, 'yes');";
			}
			break;
        	default: // EQ & TDK
						if ($is_old_template != 't' ) {
							if ($rs->fields['alid'] != '') {
								$link = "index5.php#m/patient/patient_medical_document/?cmd=askep_form&pid={$pid}&regnum={$no_reg}&regpid={$regpid}&alid={$rs->fields['alid']}&only_form_askep=t&allow_profile=t";
								// $von="NewWindow('{$link}', 'mcu_form{$i}', 970, 630, 'yes');";
								$von="popFullScreen2('{$link}', 'mcu_form{$i}');";
							} else {
								$von="NewWindow('?mod=mcu1&cmd=mcu_detail&mmid={$rs->fields['mmid']}&mcudid={$rs->fields['mcudid']}&".MYSID."', 
									'mcu_form{$i}', 970, 630, 'yes');";
							}
              $href = "cetak.php?mod=mcu1&cmd=mcu_detail_print&mmid={$rs->fields['mmid']}&mcudid={$rs->fields['mcudid']}&".MYSID."";
							$vonp="NewWindow('{$href}', 
								'mcu_form_print{$i}', 900,630, 'yes');";
						} elseif ($is_old_template == 't') {
							switch ($rs->fields['mstid']) {
								case 1 : //obgyn
									$von="NewWindow('?mod=mcu1&cmd=mcu_obgyn&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_obgyn_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900,630, 'yes');";
									break;
								case 2 : //fisik
									$von="NewWindow('?mod=mcu1&cmd=mcu_fisik&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 1200, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_fisik_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900,630, 'yes');";
									break;
								case 3 : //ekg
									$von="NewWindow('?mod=mcu1&cmd=mcu_ekg&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_ekg_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900,630, 'yes');";
									break;
								case 4 : //penyakit dalam
									$von="NewWindow('?mod=mcu1&cmd=mcu_inter&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_inter_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 5 ://kardiologi
									$von="NewWindow('?mod=mcu1&cmd=mcu_kar&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
									//$von="alert('Pemeriksaan Kardiologi Diisikan Manual');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_kar_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 6 ://gigi
									$von="NewWindow('?mod=mcu1&cmd=mcu_gigi&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_gigi_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 7 ://mata
									$von="NewWindow('?mod=mcu1&cmd=mcu_mata&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_mata_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 8 ://bedah
									$von="NewWindow('?mod=mcu1&cmd=mcu_bedah&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_bedah_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 9 ://paru
									$von="NewWindow('?mod=mcu1&cmd=mcu_paru&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_paru_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900,630, 'yes');";
									break;
								case 10 ://tht
									$von="NewWindow('?mod=mcu1&cmd=mcu_tht&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_tht_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900,630, 'yes');";
									break;
								case 11 ://neurologi
									$von="NewWindow('?mod=mcu1&cmd=mcu_neu&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_neu_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 12 ://obsetri dan ginekologi
									$von="NewWindow('?mod=mcu1&cmd=mcu_obs&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_obs_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								case 13 ://treadmill
									$von="NewWindow('?mod=mcu1&cmd=mcu_treadmill&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $Href = "cetak.php?mod=mcu3&cmd=mcu_treadmill_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&regpid=$regpid&pid=$pid&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
								default ://mcu_other
									$von="NewWindow('?mod=mcu1&cmd=mcu_other&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&".MYSID."', 
										'mcu_form{$i}', 970, 630, 'yes');";
                  $href = "cetak.php?mod=mcu3&cmd=mcu_other_print&mpaid={$mpaid}&mpdid={$rs->fields['mpdid']}&jenis={$rs->fields['mmid']}&".MYSID."";
									$vonp="NewWindow('{$href}', 
										'mcu_form_print{$i}', 900, 630, 'yes');";
									break;
							}
						}						
        		break;
				}			
				
				if(($rs->fields['mmid'] > 0 && $rs->fields['mcudid']=='') || $rs->fields['is_cancel']=='t')
					$not_used = 'style="background-color: #FCD8D4;"';
				else
					$not_used = '';
				
	      		
				$status = "";
				if($rs->fields['mstid']!='')
				{

					$status = "<font style='color:red'><b>Belum Selesai</b></font> ";
					$is_finishnya = $base->dbgetone("SELECT is_finished FROM mcu_dokter WHERE mpaid = '".$mpaid."' AND mpdid = '".intval($rs->fields['mpdid'])."'");

					if($is_finishnya=='t')
					{
						$status = "<font style='color:green'><b>Sudah Selesai</b></b>";
					}
				}


	      		$tpl->assignDynamic('row',array(
	            		'VBG'		=> ($i%2==0)?'#f5f5f5':'#fafafa',
	            		'VNO'		=> $i+1,
	            		'VSTATUS'	=> $status,
	            		'VMPAID'	=> $mpaid,
                                'VMPDID'	=> $mpdid,
	            		'MCUDID'		=> $rs->fields['mcudid'],
                  'VNM'   => $rs->fields['module_name'],
						'messages'	=> $messages,
	            		'VDOK'		=> ($rs->fields['doctor_id']<0 && $rs->fields['is_cancel']!='t') ? $this->_get_doctor_name($base, $rs->fields['doctor_id']) : '--',
	            		'VKET'		=> $ket,
	            		'VON'		=> $von,
	            		'VONP'		=> $vonp,
                  'VHREF'    => $href,
						'VEDIT'		=> ($rs->fields['mstid'] == '') ? 'none' : '',
						'VPRINT'	=> ($rs->fields['mstid'] != '' || $rs->fields['mmid'] < 0) ? '' : 'none',
						'VSLIPPRINT'=> $vsliponp,
						'none_gizi'	=> $none_gizi,
						'VNOTUSED'	=> $not_used,
            'VIS_DONE'  => ($rs->fields['is_done'] == 't') ? 'checked' : '',
            'IS_DONE_DISABLED'  => ($rs->fields['mmid'] < 0) ? 'disabled' : '',
				'VNOTE_CANCEL'	=> $rs->fields['note_cancel'],
	        	));
	        	$von ="";
	        	$vonp ="";
	      		$i++;
	      		$rs->moveNext();
	      		$tpl->parseConcatDynamic('row');
	    	}
	}
	else{
	}
    
    $sql="SELECT paket_name FROM mcu_paket WHERE mpid='{$mpid}'";
    $tpl->assign(array(
          'VBG1'=>($i%2==0)?'#f5f5f5':'#fafafa',
          'VNO1'=>$i+1,
          'VMPAID'=>$mpaid,
          'VMPDID'    => $mpdid,        // add dikdik 10 januari 2013
          'VNAMA'=>$base->dbGetOne($sql),
		  'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
		  'No.Registrasi'=>$base->getLang('no registrasi'),
		  'Nama_Pasien'=>$base->getLang('nama pasien'),
		  'Paket_Medical_Check_Up'=>$base->getLang('paket mcu'),
		  'Nama_Paket'=>$base->getLang('Nama Paket'),
		  'Koordinator_Team_Dokter'=>$base->getLang('koordinator tim dokter'),
		  'Modul_Medical_Check_Up'=>$base->getLang('modul mcu'),
		  'Nama'=>$base->getLang('nama'),
		  'Dokter'=>$base->getLang('dokter'),
		  'Keterangan'=>$base->getLang('keterangan'),
		  'Riwayat_Penyakit_Pasien'=>$base->getLang('riwayat penyakit pasien'),
		  'Kesimpulan'=>$base->getLang('kesimpulan'),
		  'Kesimpulan_Medical_Check_Up'=>$base->getLang('kesimpulan mcu'),
		  'Tutup'=>$base->getLang('tutup'),
		  'Riwayat_Penyakit'=>$base->getLang('riwayat penyakit'),
		  'Identitas_Patient'=>$base->getLang('identitas pasien'),
		  'VNO2'=>$i+2,
          'SID'=>MYSID,
          'VSCRIPT'=>'',
          ));
    //die($sql);
   }
   else
   {
	    $tpl->assign(array(
			'VSCRIPT' => "<script>alert('Maaf, data tidak ada!');window.close();</script>",
		));
   }	

    $this->tpl =& $tpl;
  }/*}}}*/
	
	function sub_mcu_detail($base) 
	{			
		$tpl = $base->_get_tpl('mcu_detail.html');
		$mmid = $this->get_var('mmid');
		$mcudid = $this->get_var('mcudid');
		
		$sql = "SELECT a.*, b.format_template
				FROM mcu_module a
					 LEFT JOIN mcu_setup_template b ON a.mstid = b.mstid
				WHERE a.mmid = ".$mmid;
		$rs = $base->dbquery($sql);
		
		$sql_result = "SELECT * FROM mcu_doctor WHERE mmid = ".$mmid;
		$rs_result = $base->dbquery($sql);
		
		$tpl->assign(array(
			'MMID'					=>  $mmid,
			'MCUDID'				=>  $mcudid,
			'MODULE'				=>	$base->getLang('Module'),
			'VMODULENAME'			=>	$rs->fields['module_name'],
			'RESULT'				=>	$base->getLang('Hasil'),
			'VRESULT'				=>	($rs_result->fields['result']!='') ? $rs_result->fields['result'] : $rs->fields['format_template'],
			'SIMPAN'				=>	$base->getLang('Simpan'),
			'TUTUP'					=>	$base->getLang('Tutup'),
			'SID'					=> MYSID
		));			
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	
	function sub_act_mcu_detail($base) 
	{			
		$mmid = $this->get_var('mmid');
		$mcudid = $this->get_var('mcudid');
		
		$result = $this->get_var('result');
		
		$sql = "UPDATE mcu_dokter SET result = '".$result."' WHERE mcudid = ".$mcudid;
		$ok = $base->dbquery($sql);		
		if($ok) $msg = "Sudah Disimpan";
		else $msg = "GAGAL Disimpan";
		
		die("<script>alert('".$msg."');window.close();</script>");
	}/*}}}*/
	
	function sub_mcu_detail_print($base) 
	{			
		$tpl = $base->_get_tpl('mcu_detail_print.html');
		
		$mmid = $this->get_var('mmid');
		$mcudid = $this->get_var('mcudid');
		
		$sql = "SELECT a.*, b.pid, d.module_name
				FROM mcu_dokter a, mcu_paket_d c, mcu_module d, regpatient b 
				WHERE 	a.mpdid = c.mpdid AND c.mmid = d.mmid
						AND a.regpid = b.regpid AND a.mcudid = ".$mcudid;
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
			'RESULT'	=> $base->getLang('Hasil'),
			'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VMODULE'	=> $rs->fields['module_name'],
			'VRESULT' 	=> $rs->fields['result'],
		));
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_mcu_slip_print($base) 
	{			
			$tpl = $base->_get_tpl('patient.slip_dokter_mcu.html');
			$d = new dateparse;
			
			$mpaid = $this->get_var('mpaid');
			$mmid = $this->get_var('mmid');
			$mcudid = $this->get_var('mcudid');
			
			if($mmid==8) # LAB 
			$sql = "SELECT a.regpid, b.pid, c.ifirm_name, d.name_real,
										 'Laboratorium' as name_formal, b.reg_date, d.name_real,
										 e.doctor, 'Laboratorium' as module_name
							FROM mcu_pasien a
									 LEFT JOIN (
												SELECT DISTINCT y.mpaid, x.tester_id, z.name_real as doctor
												FROM laboratory_order_chem x, laboratory_order_chem_detail y,
														 person z 
												WHERE x.locid = y.locid AND x.tester_id = z.pid) e ON e.mpaid = a.mpaid
									 , regpatient b
									 LEFT JOIN insurance_firm c ON c.ifirm_id = b.ifirm_id, 
									 person d
									 --, laboratory_order_chem e, person f     
							WHERE a.regpid = b.regpid AND b.pid = d.pid AND
										--e.mpaid = a.mpaid AND e.tester_id = f.pid AND
										a.mpaid = " . $mpaid;
			elseif($mmid==9) # RAD
			$sql = "SELECT a.regpid, b.pid, c.ifirm_name, d.name_real,
										 'Radiologi' as name_formal, b.reg_date, d.name_real,
										 e.doctor, 'Radiologi' as module_name
							FROM mcu_pasien a
                                 LEFT JOIN (
          SELECT DISTINCT y.mpaid, x.tester_id, z.name_real as doctor
          FROM radiologi_order_mst x, radiologi_order y,
               person z 
          WHERE x.romid = y.romid AND x.tester_id = z.pid) e ON e.mpaid = a.mpaid
                                 , regpatient b
									 LEFT JOIN insurance_firm c ON c.ifirm_id = b.ifirm_id, 
									 person d
                                     --, radiologi_order_mst e, person f
							WHERE a.regpid = b.regpid AND b.pid = d.pid AND
										--e.mpaid = a.mpaid AND e.tester_id = f.pid AND
										a.mpaid = " . $mpaid;
			else			
			$sql = "SELECT a.regpid, c.pid, d.ifirm_name, c.name_real, 
										e.name_formal, b.reg_date, i.name_real as doctor,
										h.module_name
							FROM mcu_dokter a, regpatient b
									LEFT JOIN insurance_firm d ON d.ifirm_id = b.ifirm_id
									, person c, department e, person i, mcu_paket_d g, mcu_module h
							WHERE a.regpid = b.regpid AND b.pid = c.pid 
										AND b.current_dept_nr = e.did AND a.doctor_id = i.pid
										AND a.mpdid = g.mpdid AND g.mmid = h.mmid 
										AND a.mcudid = " . $mcudid;			
			$rs = $base->dbquery($sql);
	
			if ($rs->EOF) {
				$this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
				return;
			}
			
			$tpl->assign(array(
					'NO.REG'				=>	$base->getLang('No.Reg'),
					'NO.RM'					=>	$base->getLang('No. RM'),
					'PRSHN'					=>	$base->getLang('Perusahaan'),
					'NAMA'					=>	$base->getLang('Nama'),
					'TUJUAN'				=>	$base->getLang('Tujuan'),
					'TGL'						=>	$base->getLang('Tgl'),
					'DKTR'					=>	$base->getLang('Dokter'),
					'RUANGAN'				=>	$base->getLang('Tindakan'),
					
					'VNO_REG' 				=>	$this->get_admit_id($rs->fields['regpid']),
					'VNO_MEDICAL_REC' =>	$this->get_medical_record_id($rs->fields['pid']),
					'VNO_perusahaan'  =>	$rs->fields['ifirm_name'],
					'VNM_PASIEN'   		=>	ucwords($rs->fields['name_real']),
					'VNM_PEMINJAM'		=>	$rs->fields['name_formal'],
					'VTERTANGGAL'  		=>	$d->dbtstamp2stringlong($rs->fields['reg_date']),
					'VDOKTER'    			=>	$rs->fields['doctor'],
					'VTINDAKAN'				=>	$rs->fields['module_name'],
			));	
		
		$this->tpl = $tpl;
	}
  
  function sub_mcu_riwayat($base)/*{{{*/
{
   $tpl = $base->_get_tpl("mcu_riwayat_form.html");
   $tpl->defineDynamicBlock('def_vcol');
   $mpaid=$this->get_var('mpaid');
   $mpdid=$this->get_var('mpdid');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   #$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");


   $data=$data_rec['riwayat'];
	 
   // $this->myprint_r($data);
   
   for($i=0;$i<=26;$i++)
   {   
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
     for($j=0;$j<=3;$j++)
     {
       $tpl->Assign('VCOL['.$i.']['.$j.']',$data[$i][$j]);
			 
       $tpl->Assign('vcol['.$i.']['.$j.']',$data[$i][$j]);
     }
		 
     $tpl->assignDynamic('def_vcol',array(
	'vindex'		=> $i,
	'VCOL_IDX'	=> (is_array($data[$i])) ? $data[$i][2] : '',
     ));
     $tpl->parseConcatDynamic('def_vcol');
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VMPDID'=>$mpdid,
         'SID'  =>MYSID,
		 'Tutup'		=>$base->getLang('tutup'),
		 'Simpan'		=>$base->getLang('simpan'),
		 'Olahraga'		=>$base->getLang('Olahraga'),
		 'Merokok'		=>$base->getLang('merokok'),
		 'Minum_Alkohol'=>$base->getLang('minum alkohol'),
		 'Nafsu_Makan'	=>$base->getLang('Kebiasaan Makan'),
		 'Kebiasaan'	=>$base->getLang('kebiasaan'),
		 'Lainnya'		=>$base->getLang('lain-lain'),
		 'Gangguan_Jiwa'=>$base->getLang('gangguan jiwa'),
		 'Ginjal'		=>$base->getLang('penyakit ginjal'),
		 'Hipertensi'	=>$base->getLang('hipertensi'),
		 'Penyakit_Keluarga'=>$base->getLang('penyakit keluarga'),
		 'Lain-Lain'	=>$base->getLang('lain-lain'),
		 'Penyakit_Alergi'=>$base->getLang('alergi'),
		 'Penyakit_Ayan'=>$base->getLang('ayan'),
		 'Penyakit_Asma'=>$base->getLang('asma'),
		 'Penyakit_Ginjal'=>$base->getLang('penyakit ginjal'),
		 'Penyakit_Paru'=>$base->getLang('penyakit paru-paru'),
		 'Penyakit_Jantung'=>$base->getLang('penyakit jantung'),
		 'Penyakit_Darah_Tinggi'=>$base->getLang('hipertensi'),
		 'Penyakit_Kencing_Manis'=>$base->getLang('kencing manis'),
		 'Penyakit_yang_Pernah_Diderita'=>$base->getLang('penyakit yg pernah diderita'),
		 'Keluhan_Sekarang'=>$base->getLang('keluhan sekarang'),
		 'Riwayat_Penyakit'=>$base->getLang('riwayat penyakit'),
		 'Penyakit_Kecelakaan'=>$base->getLang('Kecelakaan'),
		 'Perawatan'=>$base->getLang('Perawatan'),
		 'Prosedur_Bedah'=>$base->getLang('Prosedur Bedah'),
		 'Pengobatan'	=> $base->getLang('Pengobatan'),
		 'Tahun'		=>$base->getLang('tahun'),
		 'Obat-obatan Diabetes' =>$base->getLang('Obat-obatan Diabetes'),
     #'VCHECKED1' =>($is_finished=='t')?"checked":"",
    #'VCHECKED2' =>($is_finished=='t')?"":"checked",
    'VCHECKED1' =>($data['riwayat_finish']=='t')?"checked":"",
    'VCHECKED2' =>($data['riwayat_finish']=='t')?"":"checked",
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_fisik($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("mcu_fisik_form.html");
		$mpaid=$this->get_var('mpaid','-1');
		$mpdid=$this->get_var('mpdid',-1);
		$jns=$this->get_var('jenis');
		$is_template = $this->get_var('is_template');
   
		$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");


   
		$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
		$data=$data_rec[$jns];

		$triple = array(-1);
		for($i=0;$i<=110;$i++)
		{
			// PARSING yg double ajah
			$tpl->Assign('VCOL['.$i.']',$data[$i]);
			
			if($data_rec['fisik_opt'][$i]=='t')
			{
				$chk[$i]['t'] = 'checked';
				$chk[$i]['f'] = '';
			}
			else
			{
				$chk[$i]['t'] = '';
				$chk[$i]['f'] = 'checked';
			}
			$tpl->Assign('VCHECK_T_'.$i , $chk[$i]['t']);
			$tpl->Assign('VCHECK_F_'.$i , $chk[$i]['f']);
	
			// PARSING yg triple
			if(in_array($i,$triple))
			{
				if($data_rec['fisik_opt'][$i]=='1')
				{
					$chk[$i]['1'] = 'checked';
					$chk[$i]['2'] = '';
					$chk[$i]['3'] = '';
				}
				elseif($data_rec['fisik_opt'][$i]=='2')
				{
					$chk[$i]['1'] = '';
					$chk[$i]['2'] = 'checked';
					$chk[$i]['3'] = '';
				}
				else
				{
					$chk[$i]['1'] = '';
					$chk[$i]['2'] = '';
					$chk[$i]['3'] = 'checked';
				}
				$tpl->Assign('VCHECK_1_'.$i , $chk[$i]['1']);
				$tpl->Assign('VCHECK_2_'.$i , $chk[$i]['2']);
				$tpl->Assign('VCHECK_3_'.$i , $chk[$i]['3']);
			}
			
			// PARSING Multiple s.d. 5 dulu aja $ii<=5
			for ($ii = 1; $ii<=5 ;$ii++) {
				$tpl->Assign('vcheck_'.$i.'_'.$ii , '');
				if ($data_rec['chk'][$jns][$i] == $ii) 
					$tpl->Assign('vcheck_'.$i.'_'.$ii , 'checked="checked"');
			}
			
			//PARSING Gigi
			if ($data_rec['chkgigi'][$jns][$i] == 'on')
				$tpl->Assign('VCHECK_ON_'.$i , 'checked="checked"');
			else
				$tpl->Assign('VCHECK_ON_'.$i , "");
		}
   
		$sql = "SELECT c.doctor_id, e.nama
						FROM mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
						WHERE a.mmid=b.mmid AND a.mpid=d.mpid 
							/*AND b.is_form ='t' AND b.mmid=1*/
							AND c.regpid=d.regpid AND c.mpdid=a.mpdid
							AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
		$cur_dok = $base->dbGetOne($sql);
   
		$sql  = "SELECT nama,pid FROM list_dokter";
		$rs  = $base->dbQuery($sql);
		$list_dokter = $rs->getMenu2('doc_id',$cur_dok,$blank1stItem=false,$multiple=false,$size=0, $selectAttr='');   


		$sq_c = "SELECT 'O' as name,'O' as id UNION ALL
				 SELECT 'R' as name,'R' as id UNION ALL
				 SELECT 'X' as name,'X' as id UNION ALL
				 SELECT 'F' as name,'F' as id UNION ALL
				 SELECT 'P' as name,'P' as id UNION ALL
         SELECT 'K' as name,'K' as id
				 ";

		$rq_22 = $base->dbQuery($sq_c);
		$rq_23 = $base->dbQuery($sq_c);
		$rq_24 = $base->dbQuery($sq_c);
		$rq_25 = $base->dbQuery($sq_c);
		$rq_26 = $base->dbQuery($sq_c);
		$rq_27 = $base->dbQuery($sq_c);
		$rq_28 = $base->dbQuery($sq_c);
		$rq_29 = $base->dbQuery($sq_c);
		$rq_30 = $base->dbQuery($sq_c);
		$rq_31 = $base->dbQuery($sq_c);
		$rq_32 = $base->dbQuery($sq_c);
		$rq_33 = $base->dbQuery($sq_c);
		$rq_34 = $base->dbQuery($sq_c);
		$rq_35 = $base->dbQuery($sq_c);
		$rq_36 = $base->dbQuery($sq_c);
		$rq_37 = $base->dbQuery($sq_c);
		$rq_38 = $base->dbQuery($sq_c);
		$rq_39 = $base->dbQuery($sq_c);
		$rq_40 = $base->dbQuery($sq_c);
		$rq_41 = $base->dbQuery($sq_c);
		$rq_42 = $base->dbQuery($sq_c);
		$rq_43 = $base->dbQuery($sq_c);
		$rq_44 = $base->dbQuery($sq_c);
		$rq_45 = $base->dbQuery($sq_c);
		$rq_46 = $base->dbQuery($sq_c);
		$rq_47 = $base->dbQuery($sq_c);
		$rq_48 = $base->dbQuery($sq_c);
		$rq_49 = $base->dbQuery($sq_c);
		$rq_50 = $base->dbQuery($sq_c);
		$rq_51 = $base->dbQuery($sq_c);
		$rq_52 = $base->dbQuery($sq_c);
		$rq_53 = $base->dbQuery($sq_c);
		$SELECTED_ON_22 = $rq_22->getMenu2('chkgigi22',$data_rec['chkgigi'][1][22],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_23 = $rq_23->getMenu2('chkgigi23',$data_rec['chkgigi'][1][23],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_24 = $rq_24->getMenu2('chkgigi24',$data_rec['chkgigi'][1][24],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_25 = $rq_25->getMenu2('chkgigi25',$data_rec['chkgigi'][1][25],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_26 = $rq_26->getMenu2('chkgigi26',$data_rec['chkgigi'][1][26],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_27 = $rq_27->getMenu2('chkgigi27',$data_rec['chkgigi'][1][27],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_28 = $rq_28->getMenu2('chkgigi28',$data_rec['chkgigi'][1][28],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_29 = $rq_29->getMenu2('chkgigi29',$data_rec['chkgigi'][1][29],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_30 = $rq_30->getMenu2('chkgigi30',$data_rec['chkgigi'][1][30],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_31 = $rq_31->getMenu2('chkgigi31',$data_rec['chkgigi'][1][31],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_32 = $rq_32->getMenu2('chkgigi32',$data_rec['chkgigi'][1][32],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_33 = $rq_33->getMenu2('chkgigi33',$data_rec['chkgigi'][1][33],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_34 = $rq_34->getMenu2('chkgigi34',$data_rec['chkgigi'][1][34],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_35 = $rq_35->getMenu2('chkgigi35',$data_rec['chkgigi'][1][35],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_36 = $rq_36->getMenu2('chkgigi36',$data_rec['chkgigi'][1][36],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_37 = $rq_37->getMenu2('chkgigi37',$data_rec['chkgigi'][1][37],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_38 = $rq_38->getMenu2('chkgigi38',$data_rec['chkgigi'][1][38],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_39 = $rq_39->getMenu2('chkgigi39',$data_rec['chkgigi'][1][39],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_40 = $rq_40->getMenu2('chkgigi40',$data_rec['chkgigi'][1][40],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_41 = $rq_41->getMenu2('chkgigi41',$data_rec['chkgigi'][1][41],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_42 = $rq_42->getMenu2('chkgigi42',$data_rec['chkgigi'][1][42],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_43 = $rq_43->getMenu2('chkgigi43',$data_rec['chkgigi'][1][43],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_44 = $rq_44->getMenu2('chkgigi44',$data_rec['chkgigi'][1][44],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_45 = $rq_45->getMenu2('chkgigi45',$data_rec['chkgigi'][1][45],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_46 = $rq_46->getMenu2('chkgigi46',$data_rec['chkgigi'][1][46],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_47 = $rq_47->getMenu2('chkgigi47',$data_rec['chkgigi'][1][47],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_48 = $rq_48->getMenu2('chkgigi48',$data_rec['chkgigi'][1][48],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_49 = $rq_49->getMenu2('chkgigi49',$data_rec['chkgigi'][1][49],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_50 = $rq_50->getMenu2('chkgigi50',$data_rec['chkgigi'][1][50],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_51 = $rq_51->getMenu2('chkgigi51',$data_rec['chkgigi'][1][51],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_52 = $rq_52->getMenu2('chkgigi52',$data_rec['chkgigi'][1][52],true,false,0,"class='float' id='combo_gigi'");
		$SELECTED_ON_53 = $rq_53->getMenu2('chkgigi53',$data_rec['chkgigi'][1][53],true,false,0,"class='float' id='combo_gigi'");


   
		$tpl->Assign(array(
			'VDISABLED'                =>($is_template=='t')?'disabled="disabled"':'',
			'VSELECTED_ON_22'			=> $SELECTED_ON_22,
			'VSELECTED_ON_23'			=> $SELECTED_ON_23,
			'VSELECTED_ON_24'			=> $SELECTED_ON_24,
			'VSELECTED_ON_25'			=> $SELECTED_ON_25,
			'VSELECTED_ON_26'			=> $SELECTED_ON_26,
			'VSELECTED_ON_27'			=> $SELECTED_ON_27,
			'VSELECTED_ON_28'			=> $SELECTED_ON_28,
			'VSELECTED_ON_29'			=> $SELECTED_ON_29,
			'VSELECTED_ON_30'			=> $SELECTED_ON_30,
			'VSELECTED_ON_31'			=> $SELECTED_ON_31,
			'VSELECTED_ON_32'			=> $SELECTED_ON_32,
			'VSELECTED_ON_33'			=> $SELECTED_ON_33,
			'VSELECTED_ON_34'			=> $SELECTED_ON_34,
			'VSELECTED_ON_35'			=> $SELECTED_ON_35,
			'VSELECTED_ON_36'			=> $SELECTED_ON_36,
			'VSELECTED_ON_37'			=> $SELECTED_ON_37,
			'VSELECTED_ON_38'			=> $SELECTED_ON_38,
			'VSELECTED_ON_39'			=> $SELECTED_ON_39,
			'VSELECTED_ON_40'			=> $SELECTED_ON_40,
			'VSELECTED_ON_41'			=> $SELECTED_ON_41,
			'VSELECTED_ON_42'			=> $SELECTED_ON_42,
			'VSELECTED_ON_43'			=> $SELECTED_ON_43,
			'VSELECTED_ON_44'			=> $SELECTED_ON_44,
			'VSELECTED_ON_45'			=> $SELECTED_ON_45,
			'VSELECTED_ON_46'			=> $SELECTED_ON_46,
			'VSELECTED_ON_47'			=> $SELECTED_ON_47,
			'VSELECTED_ON_48'			=> $SELECTED_ON_48,
			'VSELECTED_ON_49'			=> $SELECTED_ON_49,
			'VSELECTED_ON_50'			=> $SELECTED_ON_50,
			'VSELECTED_ON_51'			=> $SELECTED_ON_51,
			'VSELECTED_ON_52'			=> $SELECTED_ON_52,
			'VSELECTED_ON_53'			=> $SELECTED_ON_53,
			'VMPAID'	                 =>$mpaid,
			'VJNS'		                 =>$jns,
			'Pemeriksaan_Fisik'	       =>$base->getLang('Pemeriksaan Fisik'),
			'Nama_Pemeriksa'		       =>$base->getLang('Nama pemeriksa'),
			'Tekanan_Darah'		         =>$base->getLang('Tekanan Darah'),
			'Denyut_Nadi'			         =>$base->getLang('Denyut Nadi'),
			'Suhu'					           =>$base->getLang('Suhu'),
			'Frekuensi_pernafasan'	   =>$base->getLang('Respirasi'),
			'Tinggi_Badan'			       =>$base->getLang('Tinggi Badan'),
			'Berat_Badan'			         =>$base->getLang('Berat Badan'),
			'Massa_Indeks_Tubuh'	     =>$base->getLang('Massa Indeks Tubuh'),
			'Kepala'				           =>$base->getLang('Kepala'),
			'Bentuk'				           =>$base->getLang('Bentuk'),
			'Benjolan'				         =>$base->getLang('Benjolan'),
			'Warna_Rambut'			       =>$base->getLang('warna rambut'),
			'menit'				             =>$base->getLang('Menit'),
			'Uraian'				           =>$base->getLang('Uraian'),
			'Ya'					             =>$base->getLang('ya'),
			'Tidak'				             =>$base->getLang('Tidak'),
			'Tutup'				             =>$base->getLang('Tutup'),	
			'Simpan'				           =>$base->getLang('Simpan'),
			'Buta_Warna'			         =>$base->getLang('Buta warna'),
			'Mata'					           =>$base->getLang('Mata'),
			'Refleks_Cahaya'		       =>$base->getLang('Reflek Cahaya'),
			'Parsial'				           =>$base->getLang('Parsial'),
			'Hidung'				           =>$base->getLang('Hidung'),
			'Sekret'				           =>$base->getLang('Sekret'),
			'Telinga'				           =>$base->getLang('Telinga'),
			'Tenggorokan'			         =>$base->getLang('Tenggorokan'),
			'Bergranula'			         =>$base->getLang('Granula'),
			'Leher'				             =>$base->getLang('Leher'),
			'Kelenjar_Limfe'		       =>$base->getLang('Kelenjar Limfe'),
			'Dalam_diam_dan_pergerakan'=>$base->getLang('Dalam diam dan pergerakan'),
			'kanan_dan_kiri'		       =>$base->getLang('Kanan dan Kiri'),
			'Simetris'				         =>$base->getLang('Simetris'),
			'Asimetris'			           =>$base->getLang('Asimetris'),
			'Sama_kuat'			           =>$base->getLang('Sama Kuat'),
			'Tak_sama_Kuat'		         =>$base->getLang('Tak Sama Kuat'),
			'Bunyi_paru'			         =>$base->getLang('Bunyi Paru'),
			'Bunyi_Jantung_I/II_murni' =>$base->getLang('Bunyi Jantung I/II Murni'),
			'Jantung'				           =>$base->getLang('Jantung'),
			'Hepar_dan_Limpa'		       =>$base->getLang('Hepar dan Limpa'),
			'Teraba_membesar'		       =>$base->getLang('Teraba Membesar'),
			'Hangat'				           =>$base->getLang('Hangat'),
			'Panas'				             =>$base->getLang('Panas'),
			'Dingin'				           =>$base->getLang('Dingin'),
			'Ada'					             =>$base->getLang('Ada'),
			'Selesai'				           =>$base->getLang('Selesai'),
			'Teraba'				           =>$base->getLang('Teraba'),
			'Tak_Teraba'			         =>$base->getLang('Tak Teraba'),
			'Belum_Selesai'		         =>$base->getLang('belum selesai'),
			'VDOK'		                 => $list_dokter,
			'SID'  	                   =>MYSID,

			'VMPDID'	                 =>$mpdid,
			'VCHECKED1'                =>($is_finished=='t')?"checked":"",
			'VCHECKED2'                =>($is_finished=='t')?"":"checked",
		));
		$this->tpl =& $tpl;
  }/*}}}*/  

  function sub_mcu_fisik_old_16agt($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("mcu_fisik_form.html");
		$mpaid=$this->get_var('mpaid','-1');
		$mpdid=$this->get_var('mpdid',-1);
		$jns=$this->get_var('jenis');
		$is_template = $this->get_var('is_template');
   
		$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
   
		$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
		$data=$data_rec[$jns];

		$triple = array(-1);
		for($i=0;$i<=90;$i++)
		{
			// PARSING yg double ajah
			$tpl->Assign('VCOL['.$i.']',$data[$i]);
			
			if($data_rec['fisik_opt'][$i]=='t')
			{
				$chk[$i]['t'] = 'checked';
				$chk[$i]['f'] = '';
			}
			else
			{
				$chk[$i]['t'] = '';
				$chk[$i]['f'] = 'checked';
			}
			$tpl->Assign('VCHECK_T_'.$i , $chk[$i]['t']);
			$tpl->Assign('VCHECK_F_'.$i , $chk[$i]['f']);
	
			// PARSING yg triple
			if(in_array($i,$triple))
			{
				if($data_rec['fisik_opt'][$i]=='1')
				{
					$chk[$i]['1'] = 'checked';
					$chk[$i]['2'] = '';
					$chk[$i]['3'] = '';
				}
				elseif($data_rec['fisik_opt'][$i]=='2')
				{
					$chk[$i]['1'] = '';
					$chk[$i]['2'] = 'checked';
					$chk[$i]['3'] = '';
				}
				else
				{
					$chk[$i]['1'] = '';
					$chk[$i]['2'] = '';
					$chk[$i]['3'] = 'checked';
				}
				$tpl->Assign('VCHECK_1_'.$i , $chk[$i]['1']);
				$tpl->Assign('VCHECK_2_'.$i , $chk[$i]['2']);
				$tpl->Assign('VCHECK_3_'.$i , $chk[$i]['3']);
			}
			
			// PARSING Multiple s.d. 5 dulu aja $ii<=5
			for ($ii = 1; $ii<=5 ;$ii++) {
				$tpl->Assign('vcheck_'.$i.'_'.$ii , '');
				if ($data_rec['chk'][$jns][$i] == $ii) 
					$tpl->Assign('vcheck_'.$i.'_'.$ii , 'checked="checked"');
			}
			
			//PARSING Gigi
			if ($data_rec['chkgigi'][$jns][$i] == 'on')
				$tpl->Assign('VCHECK_ON_'.$i , 'checked="checked"');
			else
				$tpl->Assign('VCHECK_ON_'.$i , "");
		}
   
		$sql = "SELECT c.doctor_id, e.nama
						FROM mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
						WHERE a.mmid=b.mmid AND a.mpid=d.mpid 
							/*AND b.is_form ='t' AND b.mmid=1*/
							AND c.regpid=d.regpid AND c.mpdid=a.mpdid
							AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
		$cur_dok = $base->dbGetOne($sql);
   
		$sql  = "SELECT nama,pid FROM list_dokter";
		$rs  = $base->dbQuery($sql);
		$list_dokter = $rs->getMenu2('doc_id',$cur_dok,$blank1stItem=false,$multiple=false,$size=0, $selectAttr='');   
   
		$tpl->Assign(array(
			'VDISABLED'                =>($is_template=='t')?'disabled="disabled"':'',
			'VMPAID'	                 =>$mpaid,
			'VJNS'		                 =>$jns,
			'Pemeriksaan_Fisik'	       =>$base->getLang('Pemeriksaan Fisik'),
			'Nama_Pemeriksa'		       =>$base->getLang('Nama pemeriksa'),
			'Tekanan_Darah'		         =>$base->getLang('Tekanan Darah'),
			'Denyut_Nadi'			         =>$base->getLang('Denyut Nadi'),
			'Suhu'					           =>$base->getLang('Suhu'),
			'Frekuensi_pernafasan'	   =>$base->getLang('Respirasi'),
			'Tinggi_Badan'			       =>$base->getLang('Tinggi Badan'),
			'Berat_Badan'			         =>$base->getLang('Berat Badan'),
			'Massa_Indeks_Tubuh'	     =>$base->getLang('Massa Indeks Tubuh'),
			'Kepala'				           =>$base->getLang('Kepala'),
			'Bentuk'				           =>$base->getLang('Bentuk'),
			'Benjolan'				         =>$base->getLang('Benjolan'),
			'Warna_Rambut'			       =>$base->getLang('warna rambut'),
			'menit'				             =>$base->getLang('Menit'),
			'Uraian'				           =>$base->getLang('Uraian'),
			'Ya'					             =>$base->getLang('ya'),
			'Tidak'				             =>$base->getLang('Tidak'),
			'Tutup'				             =>$base->getLang('Tutup'),	
			'Simpan'				           =>$base->getLang('Simpan'),
			'Buta_Warna'			         =>$base->getLang('Buta warna'),
			'Mata'					           =>$base->getLang('Mata'),
			'Refleks_Cahaya'		       =>$base->getLang('Reflek Cahaya'),
			'Parsial'				           =>$base->getLang('Parsial'),
			'Hidung'				           =>$base->getLang('Hidung'),
			'Sekret'				           =>$base->getLang('Sekret'),
			'Telinga'				           =>$base->getLang('Telinga'),
			'Tenggorokan'			         =>$base->getLang('Tenggorokan'),
			'Bergranula'			         =>$base->getLang('Granula'),
			'Leher'				             =>$base->getLang('Leher'),
			'Kelenjar_Limfe'		       =>$base->getLang('Kelenjar Limfe'),
			'Dalam_diam_dan_pergerakan'=>$base->getLang('Dalam diam dan pergerakan'),
			'kanan_dan_kiri'		       =>$base->getLang('Kanan dan Kiri'),
			'Simetris'				         =>$base->getLang('Simetris'),
			'Asimetris'			           =>$base->getLang('Asimetris'),
			'Sama_kuat'			           =>$base->getLang('Sama Kuat'),
			'Tak_sama_Kuat'		         =>$base->getLang('Tak Sama Kuat'),
			'Bunyi_paru'			         =>$base->getLang('Bunyi Paru'),
			'Bunyi_Jantung_I/II_murni' =>$base->getLang('Bunyi Jantung I/II Murni'),
			'Jantung'				           =>$base->getLang('Jantung'),
			'Hepar_dan_Limpa'		       =>$base->getLang('Hepar dan Limpa'),
			'Teraba_membesar'		       =>$base->getLang('Teraba Membesar'),
			'Hangat'				           =>$base->getLang('Hangat'),
			'Panas'				             =>$base->getLang('Panas'),
			'Dingin'				           =>$base->getLang('Dingin'),
			'Ada'					             =>$base->getLang('Ada'),
			'Selesai'				           =>$base->getLang('Selesai'),
			'Teraba'				           =>$base->getLang('Teraba'),
			'Tak_Teraba'			         =>$base->getLang('Tak Teraba'),
			'Belum_Selesai'		         =>$base->getLang('belum selesai'),
			'VDOK'		                 => $list_dokter,
			'SID'  	                   =>MYSID,

			'VMPDID'	                 =>$mpdid,
			'VCHECKED1'                =>($is_finished=='t')?"checked":"",
			'VCHECKED2'                =>($is_finished=='t')?"":"checked",
		));
		$this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_mata($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_mata_form.html");
   
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid','-1');
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   $pid = $this->get_var('pid',0);
	 
	 $tpl->defineDynamicBlock('def_vcol');
   
   $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=24;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);

     for($j=0;$j<2;$j++)
     {
       $tpl->Assign('VCOL['.$i.']['.$j.']',$data[$i][$j]);
     }
		 
		 //B: untuk cheklist
		 // PARSING Multiple s.d. 5 dulu aja $ii<=5
			for ($ii = 1; $ii<=5 ;$ii++) {
				$tpl->Assign('vcheck_'.$i.'_'.$ii , '');
				if ($data_rec['chk'][$jns][$i] == $ii) 
					$tpl->Assign('vcheck_'.$i.'_'.$ii , 'checked="checked"');
			}
		 //E: untuk cheklist
		 
		 $tpl->assignDynamic('def_vcol',array(
			'vindex'		=> $i,
			'VCOL_IDX'	=> (is_array($data[$i])) ? $data[$i][1] : '',
		 ));
		 $tpl->parseConcatDynamic('def_vcol');
   }
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		'VMPDID'	=>$mpdid,
		'VRM'       => $this->get_medical_record_id($pid),
		'VPASIEN'   => $base->dbGetOne("SELECT get_name($pid)"),
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_tht($base)/*{{{*/
  {
#$tpl = $base->_get_tpl("mcu_tht_form.html");
   $tpl = $base->_get_tpl("mcu_tht_form_new.html");
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid',-1);
   $jns=$this->get_var('jenis', 'tht');
   $is_template = $this->get_var('is_template');
   
   $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=25;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VMPDID' =>$mpdid,
         'VJNS'=>$jns,
         'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_neu($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_neu_form.html");
    $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid',-1);
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   
   $mpdid=$this->get_var('mpdid','-1');
	$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");

   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));

 
  
   $data=$data_rec[$jns];
   
   for($i=0;$i<=14;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		 'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_ekg($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_ekg_form.html");
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid',-1);
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		 'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
		 'VCHECKED1' =>($is_finished=='t')?"checked":"",
		 'VCHECKED2' =>($is_finished=='t')?"":"checked",
		 'VMPDID'	=>$mpdid,
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		 //'CHECKED' => ($is_finish == 't' ) ? "checked",
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_simpul($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_simpul_form.html");
   $mpaid=$this->get_var('mpaid');
    $mpdid=$this->get_var('mpdid');
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec['simpul'];

   for($i=0;$i<=3;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
	if($data[2] == 't') $check_t = 'checked';
	if($data[2] == 'f') $check_f = 'checked';
   $tpl->Assign(array(
		'VCHECK_T'	=> $check_t, 
		'VCHECK_F'	=> $check_f,
         'VMPAID'=>$mpaid,
          'VMPDID'=>$mpdid,
		 'Simpan'		=>$base->getLang('simpan'),
		 'Tutup'		=>$base->getLang('tutup'),
		 'Ya'			=>$base->getLang('ya'),
		 'Tidak'		=>$base->getLang('tidak'),
		 'Saran'		=>$base->getLang('saran'),
		 'Kesimpulan'	=>$base->getLang('kesimpulan'),
		 'Kesimpulan dan Saran'	=>$base->getLang('Kesimpulan dan Saran'),
         'SID'  =>MYSID,
         ));

   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_bedah($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_bedah_form.html");
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid','-1');
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   
	$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");

   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=18;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",

         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_obs($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_obs_form.html");
   $mpaid=$this->get_var('mpaid','-1');
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   
   $mpdid=$this->get_var('mpdid','-1');
	$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");


   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=3;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_gigi($base)/*{{{*/
  {
		$base->db->debug = false;
		$tpl = $base->_get_tpl("mcu_gigi_form.html");
		$mpaid=$this->get_var('mpaid','-1');
		$mpdid=$this->get_var('mpdid',-1);
		$jns=$this->get_var('jenis');
		$is_template = $this->get_var('is_template');
		
	$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");


   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=16;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }

   $did=$base->dbGetOne("SELECT did FROM department WHERE dept_code='dental'");   
   $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$did}'";
   $rsj = $base->dbquery($sqlj);
   $tpl->Assign(array(
         #'VISIMG' =>($data['is_img']=='t')?'':'disabled',
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID' =>$mpaid,
         'VJNS'   =>$jns,
         'SID'    => MYSID,
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         #'DIMGID' => $rsj->fields['dimgid'],
         'SIMG'   => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="set_gambar(this.value)"'),
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_obgyn($base)/*{{{*/
  {
	//$base->db->debug = true;
   $tpl = $base->_get_tpl("mcu_obgyn_form.html");
   $is_template = $this->get_var('is_template');
 
   
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid',-1);
   $jns=$this->get_var('jenis');   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));  
   $data=$data_rec[$jns];      
   $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
   
   for($i=0;$i<=30;$i++){
   			$tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $did=$base->dbGetOne("SELECT did FROM department WHERE dept_code='kandungan'");   
   $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$did}'";
   $rsj = $base->dbquery($sqlj);
   $tpl->Assign(array(
         'VISIMG' =>($data['is_img']=='t')?'':'disabled',
         'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID' =>$mpaid,
         'VJNS'   =>$jns,
         'SID'    => MYSID,
         'DIMGID' => $rsj->fields['dimgid'],
         'SIMG'   => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",

         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_show_image_gigi($base)/*{{{*/
  {
    $mpaid=$this->get_var('mpaid');
    
    header('Content-type: image/png');
    
    $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
    
    $data = $data_rec[2]['img'];
    if ($data == '')
    {
      $im = @ImageCreate (400, 400) or die ("Cannot Initialize new GD image stream");
      $background_color = ImageColorAllocate ($im, 255, 255, 255);

      ImagePng ($im);
      imagedestroy($im);
      exit;
    }
    else
    {
      echo base64_decode($data);
      exit;
    }
  }/*}}}*/ 
  function sub_mcu_inter121($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_inter_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=34;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   
     $sql = "SELECT c.doctor_id, e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=4
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$cur_dok = $base->dbGetOne($sql);
   
   $sql  = "SELECT nama,pid FROM list_dokter";
   $rs  = $base->dbQuery($sql);
   $list_dokter = $rs->getMenu2('doc_id',$cur_dok,$blank1stItem=false,$multiple=false,$size=0, $selectAttr='');   
   
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		 'VDOK'	=>$list_dokter,
		 'Pemeriksaan_Fisik'	=>$base->getLang('Pemeriksaan Fisik'),
		 'Nama_Pemeriksa'		=>$base->getLang('Nama pemeriksa'),
		 'Tekanan_Darah'		=>$base->getLang('Tekanan Darah'),
		 'Denyut_Nadi'			=>$base->getLang('Denyut Nadi'),
		 'Suhu'					=>$base->getLang('Suhu'),
		 'Frekuensi_pernafasan'	=>$base->getLang('Frekuensi pernafasan'),
		 'Tinggi_Badan'			=>$base->getLang('Tinggi Badan'),
		 'Berat_Badan'			=>$base->getLang('Berat Badan'),
		 'Massa_Indeks_Tubuh'	=>$base->getLang('Massa Indeks Tubuh'),
         ));
   $this->tpl =& $tpl;
   
   
  }/*}}}*/  
  function sub_mcu_kar($base)/*{{{*/
  { 
  	$tpl = $base->_get_tpl("mcu_kar_form1.html"); 	
	$mpaid=$this->get_var('mpaid','-1');
	$mpdid=$this->get_var('mpdid',-1);
    $jns=$this->get_var('jenis');
	$is_template = $this->get_var('is_template');
	$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");

	$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=20;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		 'VDOK'	=>$list_dokter,
		 'Pemeriksaan_Fisik'	=>$base->getLang('Pemeriksaan Fisik'),
		 'Nama_Pemeriksa'		=>$base->getLang('Nama pemeriksa'),
		 'Tekanan_Darah'		=>$base->getLang('Tekanan Darah'),
		 'Denyut_Nadi'			=>$base->getLang('Denyut Nadi'),
		 'Suhu'					=>$base->getLang('Suhu'),
		 'Frekuensi_pernafasan'	=>$base->getLang('Frekuensi pernafasan'),
		 'Tinggi_Badan'			=>$base->getLang('Tinggi Badan'),
		 'Berat_Badan'			=>$base->getLang('Berat Badan'),
		 'Massa_Indeks_Tubuh'	=>$base->getLang('Massa Indeks Tubuh'),
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         ));
   $this->tpl =& $tpl;
/*	$sql = "SELECT data_cardiologist FROM mcu_pasien WHERE mpaid='{$mpaid}'";
	$rs = $base->dbQuery($sql);
	if($rs->fields['data_cardiologist']!=NULL || $rs->fields['data_cardiologist']!='') {
		$tpl = $base->_get_tpl("mcu_kar_new_form_edit.html");
	} else $tpl = $base->_get_tpl("mcu_kar_new_form.html");	
	$tpl->Assign(array(
          'VMPAID'	=>$mpaid,
          'VJNS'		=>$jns,
		  		'DATA'		=>$rs->fields['data_cardiologist'],
          'SID'  		=>MYSID,
          ));
	$this->tpl =& $tpl;
*/  }
  
  function sub_act_mcu_patient_cardiologist($base)
  {
  	#$base->db->debug = true;	
	$mpaid=$this->get_var('mpaid');
	$jns=$this->get_var('jenis');	
	$rec['data_cardiologist'] = str_replace('\"','"',$this->get_var('data_cardiologist'));
	$sql = "SELECT * FROM mcu_pasien WHERE mpaid='{$mpaid}'";
	$rs = $base->dbQuery($sql);
	$sqlu = $base->db->getUpdateSql($rs, $rec);
	$base->dbQuery($sqlu);	
	#die();
  	die('<script language="javascript">
			window.location.replace(\'?mod=mcu1&cmd=mcu_kar&mpaid='.$mpaid.'&jenis='.$jns.'&'.MYSID.'\');
		</script>');
  }
  
  function sub_mcu_kar_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_kar_form.html");	
    $mpaid=$this->get_var('mpaid');
    $jns=$this->get_var('jenis');
    
    $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));    
    $data=$data_rec[$jns];	
    for($i=0;$i<=9;$i++)
    {
		//echo $data[$i].'<br><br>';
      $tpl->Assign('VCOL['.$i.']',$data[$i]);
      
      for($j=0;$j<=3;$j++)
      {
        $tpl->Assign(array(
              'VCOL['.$i.']['.$j.']'=>$data[$i][$j],
              'VCOL['.$i.']['.$j.'][0]'=>'',
              'VCOL['.$i.']['.$j.'][1]'=>'',
              ));
        
        if((($i=='5')&&($j=='0'))||(($i=='6')&&($j=='0'))||(($i=='8')&&($j=='0'))||(($i=='8')&&($j=='1')))
        {
          if($data[$i][$j]=='Ya')$tpl->Assign('VCOL['.$i.']['.$j.'][0]','checked');
          if($data[$i][$j]=='Tidak')$tpl->Assign('VCOL['.$i.']['.$j.'][1]','checked');
        }
        if((($i=='5')&&($j=='3'))||(($i=='6')&&($j=='2')))
        {
          if($data[$i][$j]=='Bulan')$tpl->Assign('VCOL['.$i.']['.$j.'][0]','selected');
          if($data[$i][$j]=='Tahun')$tpl->Assign('VCOL['.$i.']['.$j.'][1]','selected');
        }
      }
     
      if(($i=='1')||($i=='7')||($i=='9'))
      {
        if($data[$i]=='Ya')$tpl->Assign('VCOL['.$i.'][0]','Checked');
        if($data[$i]=='Tidak')$tpl->Assign('VCOL['.$i.'][1]','Checked');
      }
    }
    $tpl->Assign(array(
          'VMPAID'=>$mpaid,
          'VJNS'=>$jns,
          'SID'  =>MYSID,
          ));

    $this->tpl =& $tpl;
  }/*}}}*/
	
  function sub_mcu_inter($base)/*{{{*/
  {

   $tpl = $base->_get_tpl("mcu_inter_form.html");
   $mpaid=$this->get_var('mpaid','-1');
   $mpdid=$this->get_var('mpdid','-1');
   $jns=$this->get_var('jenis');
   $is_template = $this->get_var('is_template');
   
   $is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   $data=$data_rec[$jns];
   
   for($i=0;$i<=80;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   
     $sql = "SELECT c.doctor_id, e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid 
				   /*AND b.is_form ='t' AND b.mmid=4*/
				   AND c.mpdid=$mpdid
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$cur_dok = $base->dbGetOne($sql);
   //var_dump($sql);
   $sql  = "SELECT nama,pid FROM list_dokter ";
   $rs  = $base->dbQuery($sql);
   $list_dokter = $rs->getMenu2('doc_id',$cur_dok,$blank1stItem=false,$multiple=false,$size=0, $selectAttr='');   
   
   $tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",
         'VMPAID'=>$mpaid,
		 'VMPDID'	=>$mpdid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
		 'VDOK'	=>$list_dokter,
		 'Pemeriksaan_Fisik'	=>$base->getLang('Pemeriksaan Fisik'),
		 'menit'				=>$base->getLang('Menit'),
		 'Nama_Pemeriksa'		=>$base->getLang('Nama pemeriksa'),
		 'Tekanan_Darah'		=>$base->getLang('Tekanan Darah'),
		 'Denyut_Nadi'			=>$base->getLang('Denyut Nadi'),
		 'Suhu'					=>$base->getLang('Suhu'),
		 'Frekuensi_pernafasan'	=>$base->getLang('Frekuensi pernafasan'),
		 'Tinggi_Badan'			=>$base->getLang('Tinggi Badan'),
		 'Berat_Badan'			=>$base->getLang('Berat Badan'),
		 'Massa_Indeks_Tubuh'	=>$base->getLang('Massa Indeks Tubuh'),
         ));;
   $this->tpl =& $tpl;
   
   
  }/*}}}*/

  function sub_mcu_paru($base)
	{
		$tpl 	= $base->_get_tpl("mcu_faal_paru.html");
		$mpaid	= $this->get_var('mpaid','-1');
   		$jns	= $this->get_var('jenis');
		$is_template = $this->get_var('is_template');
		
		$mpdid=$this->get_var('mpdid','-1');
		$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");

		$data_rec = unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='$mpaid'"));
   		$data	  = $data_rec[$jns];
   		


	   	for($i=1;$i<=31;$i++)
	    {
			 $tpl->Assign('VCOL['.$i.']',$data[$i]);
	   	}
	   
		$vhasil = array( 
		'1' => 'FCV',
		'2' => 'FEV1',
		'3' => 'FCV1/FVC %',
		'4' => 'FEF 25-75',
		'5' => 'PEF',
		'6' => 'FEF 25 %',
		'7' => 'FEF 50 %',
		'8' => 'FEF 75 %',
		);
		
		foreach($vhasil as $i => $j){
			$tpl->Assign(array(
			"VHASIL_".$i => $base->getLang($j),
			));
		}
		
		//radio mcu
		if(!$data[31])
			$selected[1] = ' CHECKED ';
		else
			$selected[$data[31]] = ' CHECKED ';
		for($i=1;$i<=3;$i++)
	    {
			$tpl->Assign(array(
			"VSELECTED".$i => (!$selected[$i])? '' : $selected[$i],
			));
		}
		
		//radio selec mcu
		$cur_obs = 1;
		$cur_res = 1;
		if($data[31]==2){
			$cur_obs = $data[30][2];
		}else
		if($data[31]==3){
			$cur_res = $data[30][3];
		}
		$sql    = "SELECT 'Ringan' as name, 1 as id
				   UNION ALL
				   SELECT 'Sedang' as name, 2 as id
				   UNION ALL
				   SELECT 'Berat' as name, 3 as id";
		$rs1    = $base->dbQuery($sql);
		$cb_obs = $rs1->getMenu2('col[30][2]', $cur_obs, false, false, 0, 'class="float" style="width:50%;margin-top:-5px"');
		$rs2    = $base->dbQuery($sql);
		$cb_res = $rs2->getMenu2('col[30][3]', $cur_res, false, false, 0, 'class="float" style="width:50%"');   
  		
		$tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
		'VCOMB_OBS'				=> $cb_obs,
		'VCOMB_RES'				=> $cb_res,
		
		'VMPAID'				=> $mpaid,
		'VJNS'					=> $jns,
		'SID'  					=> MYSID,
		'Hasil_periksa'			=> $base->getLang('Hasil Pemeriksaan'),
		'Meas'					=> $base->getLang('Meas'),
		'PR'					=> $base->getLang('PR'),
		'PPR'					=> $base->getLang('%PR'),
		'Kesan'					=> $base->getLang('Kesan'),
		'Anjuran'				=> $base->getLang('Anjuran'),
		'VNORMAL'				=> $base->getLang('Normal'),
		'VOBSTRUKSI'			=> $base->getLang('Obstruksi'),
		'VRESTRIKSI'			=> $base->getLang('Restriksi'),
		
		'MCU_PARU'				=> $base->getLang('FAAL PARU'),
		'Berat_badan'			=> $base->getLang('Berat Badan'),
		'Ket_klinik'			=> $base->getLang('Keterangan Klinik'),
		'Tinggi_badan'			=> $base->getLang('Tinggi Badan'),
		'Suhu'					=> $base->getLang('Suhu'),
		'Frekuensi_pernafasan'	=> $base->getLang('Frekuensi pernafasan'),
		'Tinggi_Badan'			=> $base->getLang('Tinggi Badan'),
		'Berat_Badan'			=> $base->getLang('Berat Badan'),
		'Massa_Indeks_Tubuh'	=> $base->getLang('Massa Indeks Tubuh'),
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",

		));
		$this->tpl =& $tpl;
	}
	

	function sub_mcu_paru_orig_omni($base)
	{
		$tpl 	= $base->_get_tpl("mcu_faal_paru.html");
		$mpaid	= $this->get_var('mpaid','-1');
   		$jns	= $this->get_var('jenis');
		$is_template = $this->get_var('is_template');
		
		$mpdid=$this->get_var('mpdid','-1');
		$is_finished = $base->dbGetOne("SELECT is_finished FROM mcu_dokter WHERE mpaid='{$mpaid}' AND mpdid='{$mpdid}'");

		$data_rec = unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='$mpaid'"));
   		$data	  = $data_rec[$jns];
   		/*echo "<pre>";
		print_r($data);
		echo "</pre>";*/
	   for($i=1;$i<=28;$i++)
	   {
		 $tpl->Assign('VCOL['.$i.']',$data[$i]);
	   }
	   
		$vhasil = array( 
		'1' => 'FCV',
		'2' => 'FEV1',
		'3' => 'FCV1/FVC %',
		'4' => 'FEF 25-75',
		'5' => 'PEF',
		'6' => 'FEF 25 %',
		'7' => 'FEF 50 %',
		'8' => 'FEF 75 %',
		);
		
		foreach($vhasil as $i => $j){
			$tpl->Assign(array(
			"VHASIL_".$i => $base->getLang($j),
			));
		}
		
		//radio mcu
		if(!$data[29])
			$selected[1] = ' CHECKED ';
		else
			$selected[$data[29]] = ' CHECKED ';
		for($i=1;$i<=3;$i++)
	    {
			$tpl->Assign(array(
			"VSELECTED".$i => (!$selected[$i])? '' : $selected[$i],
			));
		}
		
		//radio selec mcu
		$cur_obs = 1;
		$cur_res = 1;
		if($data[29]==2){
			$cur_obs = $data[30][2];
		}else
		if($data[29]==3){
			$cur_res = $data[30][3];
		}
		$sql    = "SELECT 'Ringan' as name, 1 as id
				   UNION ALL
				   SELECT 'Sedang' as name, 2 as id
				   UNION ALL
				   SELECT 'Berat' as name, 3 as id";
		$rs1    = $base->dbQuery($sql);
		$cb_obs = $rs1->getMenu2('col[30][2]', $cur_obs, false, false, 0, '');
		$rs2    = $base->dbQuery($sql);
		$cb_res = $rs2->getMenu2('col[30][3]', $cur_res, false, false, 0, '');   
  
		$tpl->Assign(array(
		'VDISABLED' =>($is_template=='t')?'disabled="disabled"':'',
		'VCOMB_OBS'				=> $cb_obs,
		'VCOMB_RES'				=> $cb_res,
		
		'VMPAID'				=> $mpaid,
		'VJNS'					=> $jns,
		'SID'  					=> MYSID,
		'Hasil_periksa'			=> $base->getLang('Hasil Pemeriksaan'),
		'Meas'					=> $base->getLang('Meas'),
		'PR'					=> $base->getLang('PR'),
		'PPR'					=> $base->getLang('%PR'),
		'Kesan'					=> $base->getLang('Kesan'),
		'Anjuran'				=> $base->getLang('Anjuran'),
		'VNORMAL'				=> $base->getLang('Normal'),
		'VOBSTRUKSI'			=> $base->getLang('Obstruksi'),
		'VRESTRIKSI'			=> $base->getLang('Restriksi'),
		
		'MCU_PARU'				=> $base->getLang('FAAL PARU'),
		'Berat_badan'			=> $base->getLang('Berat Badan'),
		'Ket_klinik'			=> $base->getLang('Keterangan Klinik'),
		'Tinggi_badan'			=> $base->getLang('Tinggi Badan'),
		'Suhu'					=> $base->getLang('Suhu'),
		'Frekuensi_pernafasan'	=> $base->getLang('Frekuensi pernafasan'),
		'Tinggi_Badan'			=> $base->getLang('Tinggi Badan'),
		'Berat_Badan'			=> $base->getLang('Berat Badan'),
		'Massa_Indeks_Tubuh'	=> $base->getLang('Massa Indeks Tubuh'),
		'VMPDID'	=>$mpdid,
		'VCHECKED1' =>($is_finished=='t')?"checked":"",
		'VCHECKED2' =>($is_finished=='t')?"":"checked",

		));
		$this->tpl =& $tpl;
	}

  function sub_act_mcu_patient ($base) /*{{{*/
  {
    /*
    if ($_SESSION['userdata']->pid == 1) {
      echo "<pre>";
      print_r($this->P);
      echo "</pre>";
      $base->db->debug = true;
    }
    */

    $jns = $this->get_var('jenis');
    $mpaid = $this->get_var('mpaid');
    $mpdid = $this->get_var('mpdid');
    $col = $this->get_var('col');
    $gmbr = $this->get_var('gmbr');
    $fin = $this->get_var('finish');
    $skr = date("Y-m-d H:i:s");
    $userid = $_SESSION['userdata']->pid;

    $data_rec = unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid = ".$mpaid));

    // TEST fisik option/radio
    for ($i; $i <= 110; $i++)
    {
      $data_rec['fisik_opt'][$i] = str_replace(array('"', "'"), array('`', '`'), $this->get_var('chk'.$i));

      $data_rec['chk'][$jns][$i] = str_replace(array('"', "'"), array('`', '`'), $this->get_var('chk'.$i));

      $data_rec['chkgigi'][$jns][$i] = str_replace(array('"', "'"), array('`', '`'), $this->get_var('chkgigi'.$i));
    }

      if ($jns == '6')
      {
          // gambar gigi
          if ($gmbr == 't') /*{{{*/
          {
            loadclass('modules.draw_applet');

            $dimgid = $this->get_var('dimgid', -1);
            $w = $this->get_var('w', 500);
            $h = $this->get_var('h', 400);
            $dt = $this->get_var('data');
            $draw = draw_applet::sub_get_ops_image($base, $w, $h, $dimgid, $dt);

            $col['is_img']  = 't';
            $col['img']   = $draw;
          }
          else
          {
            $col['is_img']  = $data_rec[$jns]['is_img'];
            $col['img']     = $data_rec[$jns]['img'];
          } /*}}}*/
      }

      if (empty($data_rec[$jns]))
      {
          $col['create_id'] = $userid;
          $col['create_time'] = $skr;
      }

      $col['modify_id'] = $userid;
      $col['modify_time'] = $skr;

      if ($jns == 'riwayat') $col['riwayat_finish'] = $fin == 'true' ? 't' : 'f';

      $data_form = array();
      foreach ($col as $k => $v) $data_form[$k] = str_replace(array('"', "'"), array('`', '`'), $v);

      $data_rec[$jns] = str_replace(array('"', "'"), array('`', '`'), $data_form);

      $data = serialize($data_rec);

      $sqlu[] = "UPDATE mcu_pasien SET data = '$data', modify_id = $userid, modify_time = '$skr' WHERE mpaid = ".$mpaid;

      $regpid = $base->dbGetOne("SELECT regpid FROM mcu_pasien WHERE mpaid = ".$mpaid);
      $sql_and = @intval($jenis) > 0 ? " AND a.mmid = '$jns'" : '';

      /*
      $mpdid = $base->dbGetOne("SELECT a.mpdid
                  FROM mcu_paket_d a, mcu_paket b, mcu_pasien c
                  WHERE b.mpid = a.mpid AND a.mpid = c.mpid AND c.mpaid = $mpaid $sql_and");
    */

      $rec['modify_time'] = $rec['tgl_periksa'] = $skr;
      $rec['modify_id'] = $userid;

      if ($jns != 'riwayat' && $jns != 'simpul')
      {
        $sql_module = "SELECT b.kategori_master
              FROM mcu_paket_d a
              INNER JOIN mcu_module b ON b.mmid = a.mmid
              WHERE a.mpdid = ".$mpdid;
        $cek_module = $base->dbGetOne($sql_module);

        if ($cek_module == 2 || $cek_module == 3)
          $rec['is_finished'] = $fin == 'true' ? 't' : 'f';
      }

      $sql = "SELECT * FROM mcu_dokter WHERE regpid = $regpid AND mpdid = ".$mpdid;
      $rs = $base->dbquery($sql);
      $sqlu[] = $base->db->GetUpdateSQL($rs, $rec);

    // UPDATE dokter fisik, is in table mcu_dokter
    $sql = "SELECT c.mcudid
        FROM mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
        WHERE b.mmid = a.mmid AND a.mpid = d.mpid AND b.mmid = 1 AND c.regpid = d.regpid
          AND c.mpdid = a.mpdid AND e.pid = c.doctor_id AND d.mpaid = ".$mpaid;
    $mcudid = $base->dbGetOne($sql);

    $doctor_id = $this->get_var('doc_id');
    if (!empty($doctor_id) && !empty($mcudid))
      $sqlu[] = "UPDATE mcu_dokter SET doctor_id = $doctor_id WHERE mcudid = ".$mcudid;

    $base->kcfg['soft_error'] = true;
    $base->db->BeginTrans();

    foreach ($sqlu as $k => $v)
    {
      $ok = $base->dbQuery($v);
      if (!$ok)
      {
        $base->db->rollBackTrans();
        break;
      }
    }

    if ($base->db->debug == true)
    {
      $base->db->rollBackTrans();
      die('DEBUG 212');
    }

    if ($ok) $base->db->commitTrans();

    $base->kcfg['soft_error'] = false;

    // kalo pemeriksaan fisik syncronize TTV ke info patient
    if ($jns == '1' && $userid == 1)
    {
      loadclass('modules.person.patient.general_info');
      $app = new general_info($base,'_dummy');
      $data_ttv = array();
      $app->_syncronize_ttv_info_mcu($base, $regpid, $data_ttv, 'mcu');
    }

    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
    } /*}}}*/ 

  function sub_mcu_edit_team($base)/*{{{*/
  {
	#echo '<b style="color:#ff0000;">Lagi di Cek.</b>';
	$base->db->debug = false;
    	$tpl = $base->_get_tpl("mcu_edit_team.html");
    	$tpl ->defineDynamicBlock('row');
    	$mpaid=$this->get_var('mpaid'); 
    	$regpid=$this->get_var('regpid');
			
			$is_orderable = $this->is_orderable($base,$regpid);
			if($is_orderable!=1)
			{
						die('<script language="javascript">alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
						window.opener.location.reload();window.close();
						</script>');
			}
    
    	$sql="SELECT 	b.pid,d.paket_name,c.mpid,c.doc_id 
				FROM regpatient b,mcu_pasien c,mcu_paket d
						--, mcu_paket_d f, mcu_module g
      			WHERE 	b.regpid=c.regpid AND 
      					--g.is_form='t' AND f.mmid=g.mmid AND f.mpid=d.mpid AND 
						c.mpid=d.mpid AND b.regpid='{$regpid}'";
		$rs=$base->dbquery($sql);
    	
		$sql_doc = "SELECT DISTINCT a.nama, a.pid FROM list_dokter a, doctor_dept b 
      				WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f' ORDER BY nama";
    	$rs_doc = $base->dbQuery($sql_doc);
			$tpl->assign(array(
				'VRM'	=>$this->get_medical_record_id($rs->fields['pid']),
				'VREG'	=>$this->get_admit_id($regpid),
				'VNM'	=>$this->_get_patient_name($base,$rs->fields['pid']),
				'VPAKET'=>$rs->fields['paket_name'],
				'VKOOR'	=>$rs_doc->getMenu2('doc_id',$rs->fields['doc_id'], false, false, 0, 'class="textbox"'),
				'VREGPID'=>$regpid,
				'VMPAID'=>$mpaid,
				'SID'	=>MYSID,
			));
		//echo "mpid = ".$rs->fields['mpid'];
    	/*$sql="SELECT c.module_name,a.doctor_id,c.mmid,a.is_finished 
    		FROM mcu_dokter a,mcu_paket_d b,mcu_module c 
      		WHERE a.mpdid=b.mpdid AND b.mmid=c.mmid AND c.is_form='t' AND a.regpid='{$regpid}' 
      		ORDER BY c.mmid
      	";
    	$rs=$base->dbquery($sql);*/
    	
		//$sql = "SELECT * FROM mcu_paket_d WHERE mpid=".$rs->fields['mpid'];
		// edit by kim
		/*$sql="SELECT a.*,b.module_name,c.doctor_id,c.is_finished 
				FROM mcu_paket_d a,mcu_module b,mcu_dokter c
				WHERE a.mmid=b.mmid AND a.mpid='{$rs->fields['mpid']}' AND b.is_need_doctor = TRUE and c.regpid='{$regpid}' AND
				a.mpdid=c.mpdid 
				--ORDER BY a.mpdid
				ORDER BY b.urutan";*/
		$sql = "SELECT a.*, b.module_name, c.doctor_id, c.is_finished, b.did 
						FROM mcu_paket_d a
								 LEFT JOIN mcu_dokter c ON a.mpdid=c.mpdid AND c.regpid='{$regpid}'
								 JOIN mcu_module b ON a.mmid=b.mmid AND b.is_need_doctor = TRUE 
						WHERE a.mpid='{$rs->fields['mpid']}'
						ORDER BY b.urutan";
			/*$sql = "SELECT a.*
							FROM mcu_paket_d a
									JOIN mcu_module b ON a.mmid=b.mmid AND b.is_need_doctor = TRUE 
							WHERE a.mpid='{$rs->fields['mpid']}'";
			echo '<pre>'.$sql.'</pre>';*/
    	$rs = $base->dbQuery($sql);
    	//echo($sql);
		if ($rs->EOF){$tpl->assign('row', '');}
		$i=0;
		
		while (!$rs->EOF)
		{
				$dis=($rs->fields['is_finished']=='t')?'disabled':'';
				$sql_doc_add = "";
				if($rs->fields['did']) $sql_doc_add = " AND b.did = " . $rs->fields['did'];
				$sql_doc = "SELECT DISTINCT a.nama, a.pid 
										FROM list_dokter a, doctor_dept b 
      							WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f' 
													$sql_doc_add 
										ORDER BY nama";
			    $rs_doc = $base->dbQuery($sql_doc);
				
				if($rs->fields['mmid'] == 8) { # LAB
						$sql_tester_id = "SELECT tester_id FROM laboratory_order_chem WHERE locid = 
																		(SELECT DISTINCT x.locid FROM laboratory_order_chem_detail x WHERE x.mpaid = $mpaid LIMIT 1)";
						$rs->fields['doctor_id'] = $base->dbGetOne($sql_tester_id);
				}
				$doclist=$rs_doc->getMenu2('dok['.$rs->fields['mmid'].']',$rs->fields['doctor_id'], false, false, 0, 'class="textbox"'.$dis);
				$tpl->assignDynamic('row',array(
						'VBG'=>($i++%2==0)?'#f5f5f5':'#fafafa',
						'VNO'=>$i,
						'VMOD'=>$rs->fields['module_name'],//$module_name,
						'VDOK'=>$doclist,
					));
				//$i++;
	      		$rs->moveNext();
	      		$tpl->parseConcatDynamic('row');
		}
				
			/*
			while ($row = $rs->fetchRow()) 
				{$paket_tests[$row['mmid']][] = $row;}
				
    		$i=false;
			//print_r($paket_tests);
			foreach ($paket_tests as $mmid => $tests) 
			{
				//print_r($mmid);
				//$i=1;
				//while(!$rs->EOF){
				//$scripts .= "if (!checkBlank(frm.doctor_id_" .           
				//$this->_mmidAliases[$mmid] .
				//")) return false;\n";
		  
				//$sql = "SELECT module_name FROM mcu_module WHERE mmid=$mmid";
				//$module_name = $base->dbgetOne($sql);                
					
				$dis=($rs->fields['is_finished']=='t')?'disabled':''; 
				$rs_doc = $base->dbQuery($sql_doc);
				$doclist=$rs_doc->getMenu2('dok['.$rs->fields['mmid'].']',$rs->fields['doctor_id'], false, false, 0, 'class="textbox" '.$dis);
				
				$tpl->assignDynamic('row',array(
						'VBG'=>($i%2==0)?'#f5f5f5':'#fafafa',
						'VNO'=>$i,
						'VMOD'=>$rs->fields['module_name'],//$module_name,
						'VDOK'=>$doclist,
					));
				$i++;
	      		$rs->moveNext();
	      		$tpl->parseConcatDynamic('row');
    		}//end for each
			*/
    	
    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_mcu_edit_tindakan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("mcu_edit_tindakan.html");
		$tpl ->defineDynamicBlock('row');
		$mpaid=$this->get_var('mpaid'); 
		$regpid=$this->get_var('regpid');
		// if($_SESSION['userdata']->pid ==1) $base->db->debug = true; # DEBUG
		
		$is_orderable = $this->is_orderable($base,$regpid);
		if($is_orderable!=1)
		{
					die('<script language="javascript">alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
					window.opener.location.reload();window.close();
					</script>');
		}
		
		# INFO
		$sql = "SELECT 	b.pid, d.paket_name, c.mpid, c.doc_id
						FROM 		regpatient b, mcu_pasien c, mcu_paket d, person a
						WHERE 	b.regpid=c.regpid AND c.mpid=d.mpid AND c.doc_id = a.pid AND b.regpid='{$regpid}'";
		$rs = $base->dbquery($sql);
		
		# DEFAULT ID DEPARTEMEN DOKTER KOORDINATOR MCU
		$conf_did_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='dokter_koordinator_mcu'");
		
		# DEFAULT DOKTER KOORDINATOR MCU
		$conf_koor_dok = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='koor_dok_mcu'");
		$sql_doc = "SELECT person.name_real, person.pid 
					FROM person
						INNER JOIN (emp INNER JOIN doctor_dept ON doctor_dept.empid = emp.empid) 
							ON  emp.pid = person.pid
					WHERE  doctor_dept.did= $conf_did_koor_dok AND person.pid<0 AND person.is_doctor=TRUE
					ORDER BY UPPER(person.name_real)";
					
		$rdoc = $base->dbquery($sql_doc);
		$koor_doc = $rdoc->getMenu2('koor_dok', $rs->fields['doc_id'] , true, false, 0, 'class="textbox"');
		
		$tpl->assign(array(
			'VRM'		=> $this->get_medical_record_id($rs->fields['pid']),
			'VREG'		=> $this->get_admit_id($regpid),
			'VNM'		=> $this->_get_patient_name($base,$rs->fields['pid']),
			'VPAKET'	=> $rs->fields['paket_name'],
			'VKOOR'		=> $koor_doc,
			'VREGPID'	=> $regpid,
			'VMPAID'	=> $mpaid,
			'VMPID'		=> $rs->fields['mpid'],
			'SID'		=> MYSID,
		));
		
		$sql = "SELECT a.mmid, b.module_name, a.mpdid, b.did, c.mcudid, c.is_cancel, b.is_need_doctor, c.note_cancel,
					   (CASE WHEN a.mmid = -1 THEN
							d.tester_id
						WHEN a.mmid = -3 THEN
							x.tester_id
						WHEN a.mmid = -2 THEN
             						NULL 
						ELSE
              CASE WHEN f.jmid NOTNULL THEN
                f.doctor_id
              ELSE
							 c.doctor_id
              END
						END) as doctor_id,
						c.persentase_pengurang_tarif,
            g.consul_ordered
            -- , COALESCE(e.romid, 0) AS romid -- hotfix_edit_tindakan
				FROM mcu_paket_d a 
					LEFT JOIN mcu_module b ON a.mmid = b.mmid 
					LEFT JOIN mcu_dokter c ON c.mpdid = a.mpdid AND c.regpid = $regpid AND c.mpaid = $mpaid
					LEFT JOIN laboratory_order_chem d ON d.mpaid = $mpaid AND d.regpid = $regpid AND a.mmid = -1 AND d.is_pa != 't'
	  				LEFT JOIN laboratory_order_chem x ON x.mpaid = $mpaid AND x.regpid = $regpid AND a.mmid = -3 AND x.is_pa = 't'
		-- LEFT JOIN radiologi_order_mst e ON e.mpaid = $mpaid AND e.regpid = $regpid AND a.mmid = -2 -- hotfix_edit_tindakan
          LEFT JOIN rehab_medik_tindakan_list f ON f.mpaid = $mpaid AND f.regpid = $regpid AND f.ptiid = b.id_master
          LEFT JOIN rehab_jangmed_order g ON g.jmid = f.jmid
				WHERE a.mpid = ".$rs->fields['mpid']."
				ORDER BY b.urutan
        --, e.romid -- hotfix_edit_tindakan";
		$rs = $base->dbquery($sql);
		$no = 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			$tdcekcancelnone = $checked = '';
			$none = 'none';
      //$doc_disabled = '';
			if($rs->fields['mmid'] == 0 || $rs->fields['mmid'] == -1 || $rs->fields['mmid'] == -2 || $rs->fields['mmid'] == -3) $tdcekcancelnone = 'none';
			else {
				if($rs->fields['is_cancel']=='t') {
					$checked = 'checked';
          /*
          if($rs->fields['did'] == 23) {
            $checked = 'checked disabled';
            $doc_disabled = 'disabled';
          }
          */
					$none = '';
				}
			}
			
			$doclist = "";
			if($rs->fields['is_need_doctor']=='t')  // tampilkan Combo Dokter jika butuh dokter
			{
				$sql_did = ($rs->fields['did'] > 0 && $rs->fields['did'] == 15 || $rs->fields['did'] == 16) ? " and c.did = ".$rs->fields['did'] : '' ;
				$sql_doclist = "SELECT a.name_real, a.pid 
								FROM person a, emp b, doctor_dept c 
								WHERE a.pid=b.pid and b.empid=c.empid  
										".$sql_did."
										and b.is_discharged='f' and a.is_dead='f' and a.is_doctor='t'
										and a.is_del='f'
								GROUP BY a.name_real, a.pid 
								ORDER BY lower(a.name_real)";
				$rs_doclist = $base->dbQuery($sql_doclist);
								
				//$doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']', $rs->fields['doctor_id'],true,false,0,'id="doctor_id" style="width:150" ' . $doc_disabled);  
        if($rs->fields['mmid']==-2) // kalau radiologi, tambahin array ordernya, karena bisa multiple order
          //B: hotfix_edit_tindakan
          // $doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']['.$rs->fields['romid'].']', $rs->fields['doctor_id'],false,false,0,'id="doctor_id" style="width:150" ' . $doc_disabled);
          $doclist = '';
          //E: hotfix_edit_tindakan
        else
          $doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']', $rs->fields['doctor_id'],true,false,0,'id="doctor_id" style="width:150" ' . $doc_disabled);
			}
			
			if(($rs->fields['mmid'] > 0 && $rs->fields['mcudid']=='') || $rs->fields['is_cancel']=='t')
				$not_used = 'class="red"';
			else
				$not_used = '';

      $order_fisio = '';            
      if($rs->fields['did'] == 23)
        $order_fisio = '<span>
                  <input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_fisioterapi" value="Fisioterapi" '.(stripos($rs->fields['consul_ordered'], 'Fisioterapi') !== false ? 'checked' : '').'>'.$base->getLang('Fisioterapi').'           
                  <input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_okupasi_terapi" value="Okupasi Terapi" '.(stripos($rs->fields['consul_ordered'], 'Okupasi Terapi') !== false ? 'checked' : '').'>'.$base->getLang('Okupasi Terapi').'
                  <input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_terapi_wicara" value="Terapi Wicara" '.(stripos($rs->fields['consul_ordered'], 'Terapi Wicara') !== false ? 'checked' : '').'>'.$base->getLang('Terapi Wicara').'
                  <input type="checkbox" name="consul_ordered['.$rs->fields['mmid'].'][]" id="consul_ordered_ortotik_prostetik" value="Ortotik Prostetik" '.(stripos($rs->fields['consul_ordered'], 'Ortotik Prostetik') !== false ? 'checked' : '').'>'.$base->getLang('Ortotik').'
                </span>';
				
			$tpl->assignDynamic('row', array(
				'VNO'				=>	$no++,
				'VMOD'				=>	$rs->fields['module_name'] . $order_fisio,
				'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
				'tdcekcancelnone'	=> $tdcekcancelnone,
				'mmid'				=> $rs->fields['mmid'],
				'checked'			=> $checked,
				'none'				=> $none,
				'vpengurang'		=> $rs->fields['persentase_pengurang_tarif'],
				'arrid'				=> '',
				'id'				=> 'null',
				'CMBDOC'			=> $doclist,
				'VNOTUSED'			=> $not_used,

				'vdis_note_cancel'      => $rs->fields['is_cancel'] == 't' ? '' : 'none',
                              	'vread_note'            => $rs->fields['is_cancel'] == 't' ? 'readonly' : '',
                                'vnote_cancel'          => $rs->fields['note_cancel'],
			));
			
			$tpl->parseConcatDynamic('row');
			
			if($rs->fields['mmid'] == -1) { # LAB
					$sqd = "SELECT b.lpid, b.lpname,
								   c.is_cancel,
								   c.persentase_pengurang_tarif
								   , c.note_cancel
							FROM mcu_paket_list a
								 LEFT JOIN mcu_pasien_list c ON a.mplid = c.mplid AND c.mpaid = ".$mpaid.", 
								 laboratory_param b 
							WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];																		
					$rd = $base->dbQuery($sqd);
					if(!$rd->EOF) while (!$rd->EOF) {
						$checked = '';
						$none = 'none';
						if($rd->fields['is_cancel']=='t') 
						{
							$checked = 'checked';
							$none = '';
						}
					
						$tpl->assignDynamic('row', array(
							'VNO'				=>	'',
							'VMOD' 				=> 	'&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['lpname'].'</span>',
							'MCU_MODULE_DOC'  	=> '',
							'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
							'mmid'				=> $rs->fields['mmid'],
							'checked'			=> $checked,
							'none'				=> $none,
							'vpengurang'		=> $rd->fields['persentase_pengurang_tarif'],
							'tdcekcancelnone'	=> '',
							'arrid'				=> ($rd->fields['lpid']) ? '['.$rd->fields['lpid'].']' : 'null',
							'id'				=> ($rd->fields['lpid']) ? $rd->fields['lpid'] : 'null',
							'CMBDOC'			=> '',

							'vdis_note_cancel'      => $rd->fields['is_cancel'] == 't' ? '' : 'none',
                                                        'vread_note'            => $rd->fields['is_cancel'] == 't' ? 'readonly' : '',
                                                        'vnote_cancel'          => $rd->fields['note_cancel'],
						));
						
						$tpl->parseConcatDynamic('row');
						$rd->moveNext();
					}
			}else if($rs->fields['mmid'] == -3) { # LAB
                                        $sqd = "SELECT b.lpid, b.lpname,
                                                                   c.is_cancel,
                                                                   c.persentase_pengurang_tarif
                                                                   , c.note_cancel
                                                        FROM mcu_paket_list a
                                                                 LEFT JOIN mcu_pasien_list c ON a.mplid = c.mplid AND c.mpaid = ".$mpaid.",
                                                                 laboratory_param b
                                                        WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];                                                                                                                        
                                        $rd = $base->dbQuery($sqd);
                                        if(!$rd->EOF) while (!$rd->EOF) {
                                                $checked = '';
                                                $none = 'none';
                                                if($rd->fields['is_cancel']=='t')
                                                {
                                                        $checked = 'checked';
                                                        $none = '';
                                                }

                                                $tpl->assignDynamic('row', array(
                                                        'VNO'                           =>      '',
                                                        'VMOD'                          =>      '&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['lpname'].'</span>',
                                                        'MCU_MODULE_DOC'        => '',
                                                        'Tidak dilakukan'       => $base->getLang('Tidak dilakukan'),
                                                        'mmid'                          => $rs->fields['mmid'],
                                                        'checked'                       => $checked,
                                                        'none'                          => $none,
                                                        'vpengurang'            => $rd->fields['persentase_pengurang_tarif'],
                                                        'tdcekcancelnone'       => '',
                                                        'arrid'                         => ($rd->fields['lpid']) ? '['.$rd->fields['lpid'].']' : 'null',
                                                        'id'                            => ($rd->fields['lpid']) ? $rd->fields['lpid'] : 'null',
                                                        'CMBDOC'                        => '',

                                                        'vdis_note_cancel'      => $rd->fields['is_cancel'] == 't' ? '' : 'none',
                                                        'vread_note'            => $rd->fields['is_cancel'] == 't' ? 'readonly' : '',
                                                        'vnote_cancel'          => $rd->fields['note_cancel'],
                                                ));

                                                $tpl->parseConcatDynamic('row');
                                                $rd->moveNext();
                                        }
                        }  
			
			elseif($rs->fields['mmid'] == -2) { # RAD
          //B: hotfix_edit_tindakan
          /*$sqd = "SELECT b.rsid, b.jenis_periksa,
                   c.is_cancel,
                   c.persentase_pengurang_tarif
              FROM mcu_paket_list a
                 LEFT JOIN mcu_pasien_list c ON a.mplid = c.mplid AND c.mpaid = ".$mpaid.", 
                 radiologi_setup b 
              WHERE a.rsid = b.rsid AND a.mpdid = " . $rs->fields['mpdid'];   */
          $sqd = "SELECT b.rsid, b.jenis_periksa,
                 c.is_cancel,
                 c.persentase_pengurang_tarif, d.romid, e.tester_id
		 , c.note_cancel
            FROM mcu_paket_list a
               LEFT JOIN mcu_pasien_list c ON a.mplid = c.mplid AND c.mpaid = ".$mpaid."
               JOIN radiologi_setup b ON a.rsid = b.rsid
               LEFT JOIN radiologi_order d ON b.rsid = d.rsid AND d.mpaid = {$mpaid}
               LEFT JOIN radiologi_order e ON d.romid = e.romid
            WHERE a.mpdid = {$rs->fields['mpdid']}
            ORDER BY a.mplid -- hotfix_edit_tindakan";
          //E: hotfix_edit_tindakan
					$rd = $base->dbQuery($sqd);
					if(!$rd->EOF) while (!$rd->EOF) {
						$checked = '';
						$none = 'none';
						if($rd->fields['is_cancel']=='t') {
							$checked = 'checked';
							$none = '';
						}

            //B: hotfix_edit_tindakan
            $rs_doclist->moveFirst();
            $doclist = $rs_doclist->getMenu2('doctor_id['.$rs->fields['mmid'].']['.$rd->fields['romid'].']', $rd->fields['tester_id'],false,false,0,'id="doctor_id" style="width:150" ' . $doc_disabled);
            //E: hotfix_edit_tindakan

						$tpl->assignDynamic('row', array(
							'VNO'				=>	'',
							'VMOD' 				=> 	'&nbsp;&nbsp;&nbsp;<span style="font-style:italic;font-size:10px;">'.$rd->fields['jenis_periksa'].'</span>',
							'MCU_MODULE_DOC'  	=> '',
							'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
							'mmid'				=> $rs->fields['mmid'],
							'checked'			=> $checked,
							'none'				=> $none,
							'vpengurang'		=> $rd->fields['persentase_pengurang_tarif'],
							'tdcekcancelnone'	=> '',
							'arrid'				=> ($rd->fields['rsid']) ? '['.$rd->fields['rsid'].']' : 'null',
							'id'				=> ($rd->fields['rsid']) ? $rd->fields['rsid'] : 'null',
              'CMBDOC'      => $doclist, // hotfix_edit_tindakan
							'vdis_note_cancel'	=> $rd->fields['is_cancel'] == 't' ? '' : 'none',
							'vread_note'		=> $rd->fields['is_cancel'] == 't' ? 'readonly' : '',
							'vnote_cancel'		=> $rd->fields['note_cancel'],
						));
						
						$tpl->parseConcatDynamic('row');
						$rd->moveNext();
					}
			}				
			
			$rs->moveNext();
		}
		
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_mcu_edit_tindakan_01Juni2011($base)/*{{{*/
	{
			$tpl = $base->_get_tpl("mcu_edit_tindakan.html");
    	$tpl ->defineDynamicBlock('row');
			$mpaid=$this->get_var('mpaid'); 
    	$regpid=$this->get_var('regpid');
		if($_SESSION['userdata']->pid == 2) $base->db->debug = false; # DEBUG
			
			$is_orderable = $this->is_orderable($base,$regpid);
			if($is_orderable!=1)
			{
						die('<script language="javascript">alert(\'Proses dibatalkan. PASIEN SUDAH DIKONFIRMASI atau BILL SUDAH DISIMPAN. Hubungi bagian keuangan.\');	
						window.opener.location.reload();window.close();
						</script>');
			}
			
			# INFO
			$sql = "SELECT 	b.pid, d.paket_name, c.mpid, a.name_real as koor_dok 
							FROM 		regpatient b, mcu_pasien c, mcu_paket d, person a
							WHERE 	b.regpid=c.regpid AND c.mpid=d.mpid AND c.doc_id = a.pid AND b.regpid='{$regpid}'";
			$rs = $base->dbquery($sql);
			
			$tpl->assign(array(
				'VRM'			=> $this->get_medical_record_id($rs->fields['pid']),
				'VREG'		=> $this->get_admit_id($regpid),
				'VNM'			=> $this->_get_patient_name($base,$rs->fields['pid']),
				'VPAKET'	=> $rs->fields['paket_name'],
				'VKOOR'		=> $rs->fields['koor_dok'],
				'VREGPID'	=> $regpid,
				'VMPAID'	=> $mpaid,
				'VMPID'		=> $rs->fields['mpid'],
				'SID'			=> MYSID,
			));
			
			$sql = "SELECT a.mmid, b.module_name, a.mpdid,
											(SELECT x.persentase_pengurang_tarif FROM mcu_dokter x WHERE x.mpdid = a.mpdid AND x.regpid = $regpid AND x.mpaid = $mpaid) as persentase_pengurang_tarif 
							FROM mcu_paket_d a 
									JOIN mcu_module b ON a.mmid = b.mmid 
							WHERE a.mpid = ".$rs->fields['mpid']."
							ORDER BY b.urutan";
			$rs = $base->dbquery($sql);
			$no = 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$tdcekcancelnone = $checked = '';
				$none = 'none';
				if($rs->fields['mmid'] == 0 || $rs->fields['mmid'] == 8 || $rs->fields['mmid'] == 9) $tdcekcancelnone = 'none';
				else {
					if($rs->fields['persentase_pengurang_tarif'] > 0) {
						$checked = 'checked';
						$none = '';
					}
				}
				
				$tpl->assignDynamic('row', array(
					'VNO'		=>	$no++,
					'VMOD'	=>	$rs->fields['module_name'],
					'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
					'tdcekcancelnone'	=> $tdcekcancelnone,
					'mmid'						=> $rs->fields['mmid'],
					'checked'					=> $checked,
					'none'						=> $none,
					'vpengurang'			=> $rs->fields['persentase_pengurang_tarif'],
					'arrid'						=> '',
					'id'							=> 'null',
				));
				
				$tpl->parseConcatDynamic('row');
				
				if($rs->fields['mmid'] == 0) { # OBGYN
						$sqd = "SELECT b.ptiid, b.tdkname,
													(SELECT DISTINCT x.persentase_pengurang_tarif FROM patient_tindakan x WHERE x.regpid = $regpid AND x.mpaid = $mpaid AND x.ptiid = a.pttid) as persentase_pengurang_tarif
										FROM mcu_paket_list a, poly_tdk_list b 
										WHERE a.pttid = b.ptiid AND a.mpdid = " . $rs->fields['mpdid'];																		
						$rd = $base->dbQuery($sqd);
						if(!$rd->EOF) while (!$rd->EOF) {
							$checked = '';
							$none = 'none';
							if($rd->fields['persentase_pengurang_tarif'] > 0) {
								$checked = 'checked';
								$none = '';
							}
							
							$tpl->assignDynamic('row', array(
									'VNO'		=>	'',
									'VMOD' 	=> 	'&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['tdkname'].'</span>',
									'MCU_MODULE_DOC'  => '',
									'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
									'mmid'						=> $rs->fields['mmid'],
									'checked'					=> $checked,
									'none'						=> $none,
									'vpengurang'			=> $rd->fields['persentase_pengurang_tarif'],
									'tdcekcancelnone'	=> '',
									'arrid'						=> ($rd->fields['ptiid']) ? '['.$rd->fields['ptiid'].']' : 'null',
									'id'							=> ($rd->fields['ptiid']) ? $rd->fields['ptiid'] : 'null',
							));
							
							$tpl->parseConcatDynamic('row');
							$rd->moveNext();
						}
				} elseif($rs->fields['mmid'] == 8) { # LAB
						$sqd = "SELECT b.lpid, b.lpname,
													(SELECT DISTINCT x.persentase_pengurang_tarif 
														FROM laboratory_order_chem_detail x 
														WHERE x.locid IN (SELECT xx.locid FROM laboratory_order_chem xx WHERE xx.regpid = $regpid) 
																	AND x.mpaid = $mpaid AND x.lpid = a.lpid) as persentase_pengurang_tarif
										FROM mcu_paket_list a, laboratory_param b 
										WHERE a.lpid = b.lpid AND a.mpdid = " . $rs->fields['mpdid'];																		
						$rd = $base->dbQuery($sqd);
						if(!$rd->EOF) while (!$rd->EOF) {
							$checked = '';
							$none = 'none';
							if($rd->fields['persentase_pengurang_tarif'] > 0) {
								$checked = 'checked';
								$none = '';
							}
						
							$tpl->assignDynamic('row', array(
									'VNO'		=>	'',
									'VMOD' 	=> 	'&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['lpname'].'</span>',
									'MCU_MODULE_DOC'  => '',
									'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
									'mmid'						=> $rs->fields['mmid'],
									'checked'					=> $checked,
									'none'						=> $none,
									'vpengurang'			=> $rd->fields['persentase_pengurang_tarif'],
									'tdcekcancelnone'	=> '',
									'arrid'						=> ($rd->fields['lpid']) ? '['.$rd->fields['lpid'].']' : 'null',
									'id'							=> ($rd->fields['lpid']) ? $rd->fields['lpid'] : 'null',
							));
							
							$tpl->parseConcatDynamic('row');
							$rd->moveNext();
						}
				} elseif($rs->fields['mmid'] == 9) { # RAD
						$sqd = "SELECT b.rsid, b.jenis_periksa,
													(SELECT DISTINCT x.persentase_pengurang_tarif 
														FROM radiologi_order x 
														WHERE x.romid IN (SELECT xx.romid FROM radiologi_order_mst xx WHERE xx.regpid = $regpid) 
																	AND x.regpid = $regpid 
																	AND x.mpaid = $mpaid AND x.rsid = a.rsid) as persentase_pengurang_tarif
										FROM mcu_paket_list a, radiologi_setup b 
										WHERE a.rsid = b.rsid AND a.mpdid = " . $rs->fields['mpdid'];																		
						$rd = $base->dbQuery($sqd);
						if(!$rd->EOF) while (!$rd->EOF) {
							$checked = '';
							$none = 'none';
							if($rd->fields['persentase_pengurang_tarif'] > 0) {
								$checked = 'checked';
								$none = '';
							}
							
							$tpl->assignDynamic('row', array(
									'VNO'		=>	'',
									'VMOD' 	=> 	'&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#000;font-style:italic; font-size:10px;">'.$rd->fields['jenis_periksa'].'</span>',
									'MCU_MODULE_DOC'  => '',
									'Tidak dilakukan'	=> $base->getLang('Tidak dilakukan'),
									'mmid'						=> $rs->fields['mmid'],
									'checked'					=> $checked,
									'none'						=> $none,
									'vpengurang'			=> $rd->fields['persentase_pengurang_tarif'],
									'tdcekcancelnone'	=> '',
									'arrid'						=> ($rd->fields['rsid']) ? '['.$rd->fields['rsid'].']' : 'null',
									'id'							=> ($rd->fields['rsid']) ? $rd->fields['rsid'] : 'null',
							));
							
							$tpl->parseConcatDynamic('row');
							$rd->moveNext();
						}
				}				
				
				$rs->moveNext();
			}
			
			$this->tpl =& $tpl;
	}/*}}}*/

	function sub_mcu_act_edit_tindakan($base)
	{
     		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$mpaid = $this->get_var('mpaid'); 
		$regpid = $this->get_var('regpid');
		$mpid = $this->get_var('mpid');
		$is_cancel = $this->get_var('is_cancel', array());
		$is_notcancel = $this->get_var('is_notcancel');
		$persentase_pengurang = $this->get_var('persentase_pengurang');
		$modify_time = date('Y-m-d H:i:s');
		$doctor_id = $this->get_var('doctor_id');
		$koor_dok	= $this->get_var('koor_dok');
		$note_cancel    = $this->get_var('note_cancel');

    $consul_ordered = $this->get_var('consul_ordered');
    $create_id = $_SESSION['userdata']->pid;
		
		$pengurang_tarif = 0;
							
		//$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();			
		$ok = true;
		$rp_sysmax = false; $rp_sysmax_temp = true;
		$rp_sysmax_papsmear = false; $rp_sysmax_papsmear_temp = true;
		$rec_def = $rec_obg = $rec_lab = $rec_rad = $rec_b = array();

    $sql_reg = "SELECT a.pid, b.fgid, a.reg_date, a.referrer_notes FROM regpatient a LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id WHERE a.regpid = $regpid";
    $rs_reg = $base->dbquery($sql_reg);
    $fgid = $rs_reg->fields['fgid'];
    if($fgid == '') $fgid = 1;
		
		$tarif_mcu = $base->dbgetone("SELECT tarif FROM mcu_paket_tarif WHERE mpid = ".$mpid." AND fgid = ".$fgid);	
		
		$sql = "SELECT b.*, c.did 
				FROM mcu_paket_d b
            LEFT JOIN mcu_module c ON (b.mmid=c.mmid)
        WHERE b.mpid = " . $mpid . "
				ORDER BY (b.mmid)";
		$rs = $base->dbquery($sql);			
		
		$no_urut_lab = 1;
		while(!$rs->EOF) {
			//echo $rs->fields['mmid'].'<br>';
			$rec_def['modify_id'] = $rec_lab['modify_id'] = $rec_rad['modify_id'] = $_SESSION['userdata']->pid;
			$rec_def['modify_time'] = $rec_lab['modify_time'] = $rec_rad['modify_time'] = $modify_time;
			
			if($rs->fields['mmid'] == -1 || $rs->fields['mmid'] == -3) 
			{ # LAB

				// cek ordernya	
				$sqd = "SELECT a.*
						FROM mcu_paket_list a
						WHERE a.mpdid = " . $rs->fields['mpdid'] . " AND lpid IS NOT NULL";
				$rd = $base->dbQuery($sqd);
				if(!$rd->EOF) while(!$rd->EOF) 
				{
					//echo 'det LAB : '.$is_cancel[$rs->fields['mmid']][$rd->fields['lpid']].' : '.$persentase_pengurang[$rs->fields['mmid']][$rd->fields['lpid']];
					
					$sqx = "SELECT a.*, b.lpname FROM laboratory_order_chem_detail a, laboratory_param b
							WHERE a.locid in (SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid = $regpid) 
								  AND a.lpid = " . $rd->fields['lpid'] . " AND a.is_mcu = 't' AND a.mpaid = $mpaid AND a.lpid = b.lpid";
					$rx = $base->dbQuery($sqx);							

					$txt_cancel = $note_cancel[$rs->fields['mmid']][$rd->fields['lpid']];					
					// kalau di cancel
					if($is_cancel[$rs->fields['mmid']][$rd->fields['lpid']] == 't') 
					{
						$potongan = $persentase_pengurang[$rs->fields['mmid']][$rd->fields['lpid']];
						if($potongan=='') $potongan = 0;
						$pengurang_tarif += ($potongan/100) * $rd->fields['tarif'];
            //echo $rx->fields['result'] . ' => ' . strlen(trim($rx->fields['result'])) . ' > 0';
            if(strlen(trim($rx->fields['result'])) > 0) 
              die('<script language="javascript">alert(\'Untuk laboratorium dan parameter '.$rx->fields['lpname'].' sudah ada isi hasilnya.\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');

            // cek untuk parameter yang punya anak parameter
            if($rx->fields['no_urut'] != '')
            {
              $sqlca = "select a.lodid, b.lpname from laboratory_order_chem_detail a, laboratory_param b 
                        where a.lpid = b.lpid and a.locid = $cek_locid AND a.no_urut = {$rx->fields['no_urut']} and LENGTH(TRIM(a.result)) > 0";
              $rsca = $base->dbQuery($sqlca);

              if(!$rsca->EOF) {
                /*
                $result_detail = '';
                while(!$rsca->EOF) {
                  $result_detail .= $rsca->fields['lpname'] . ', ';
                  $rsca->moveNext();
                }
                $result_detail = trim($result_detail, ',');
                */

                die('<script language="javascript">alert(\'Untuk laboratorium dan parameter '.$rx->fields['lpname'].' sudah ada isi hasil untuk anak parameter nya.\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');
              }
            }              

						$cek_selesai = $base->dbGetOne("
                                                    SELECT count(*)
                                                    FROM laboratory_order_chem
                                                    WHERE regpid = $regpid
                                                    AND is_finished = 't'
                                                ");

                                                if ($cek_selesai > 0)
                                                {
                                                    $ok = false;
                                                    $notif = "Order laboratorium sudah selesai, tidak dapat dihapus.";
                                                    // tampilkan notif sesuai mekanisme aplikasi Anda
                                                    break;
                                                }

                                                // 2. Hapus order utama yang sudah tidak punya detail
                                                $sqlu = "DELETE FROM laboratory_order_chem
                                                        WHERE regpid = $regpid
                                                        AND is_finished = 'f'
                                                        AND NOT EXISTS (
                                                            SELECT 1 FROM laboratory_order_chem_detail d
                                                            WHERE d.locid = laboratory_order_chem.locid
                                                        )";
                                                if ($ok) $ok = $base->dbQuery($sqlu);
                                                else break;

						// kalau ada detailnya hapus dari ordernya
						if($rx->fields['lodid'] > 0)
						{
              $deldesc = 'mcu';

              // di backup dulu 
              $cek_kepala  = $base->dbgetone("SELECT locid FROM laboratory_order_chem_for_backup WHERE locid = $cek_locid");

              // ngga usah backup kalau sudah ada kepalanya
              if ($cek_kepala == '') {
                $sqlu = "INSERT INTO laboratory_order_chem_for_backup SELECT *, $create_id, NOW(), '$deldesc' FROM laboratory_order_chem WHERE locid = $cek_locid";
                if($ok) $ok = $base->dbQuery($sqlu);
                else break;
              }

              //add icep untuk membackup datanya sebelum di delet
              $sqlu = "INSERT INTO laboratory_order_chem_detail_for_backup SELECT *,{$create_id},'now()', '$deldesc' FROM laboratory_order_chem_detail where locid = $cek_locid AND no_urut=".$rx->fields['no_urut'];
              if($ok) $ok = $base->dbQuery($sqlu);
              else break;
              
              //end add icep
              $sqlu = "delete from laboratory_order_chem_detail where locid = $cek_locid AND no_urut = {$rx->fields['no_urut']}";
              if($ok) $ok = $base->dbQuery($sqlu);
              else break;
						}						
						
						$cancel = 't';

						## cek jika detailnya sudah tidk ada maka delete order utamanya
						

					}
					else
					{
						$potongan = 0;
						
						// kalau sudah ada order
						if($cek_locid > 0)
						{
							$mylocid = $cek_locid;
						}
						else // kalau belum ada order nya
						{
							// BUAT BARU ORDERNYA		
							$rec_lab_order = array();					
							$rec_lab_order['create_id']	= $rec_lab_order['modify_id']= $_SESSION['userdata']->pid;
							$rec_lab_order['doctor_id']	= $koor_dok;
							$rec_lab_order['tester_id']	= $doctor_id[$rs->fields['mmid']];
							$rec_lab_order['regpid'] 	= $regpid;				
							$rec_lab_order['hcid'] 		= 0; # outpatient
							$rec_lab_order['mpaid'] 	= $mpaid; 		
							
							$sql = "SELECT * FROM laboratory_order_chem WHERE 1=2";
							$res =& $base->dbQuery($sql);
							
							$sqli = $base->db->getInsertSQL($res, $rec_lab_order);
							if($ok) $ok = $base->dbquery($sqli);
							else break;
							
							if($ok)
							{
								$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
								$mylocid = $base->dbGetOne($sql);
								$cek_locid = $mylocid; // biar ngga perlu bikin header lagi
							}
						}
						
						if($rx->fields['lodid'] == '')
						{
							// insert detail lab
							$rec_lab_order_d = array();		
							$rec_lab_order_d['lpid']=$rd->fields['lpid'];
							$rec_lab_order_d['harga_rujukan']=$rd->fields['tarif'];
							$rec_lab_order_d['is_mcu']='t';
							$rec_lab_order_d['create_id']=$rec_lab_order_d[$j]['modify_id'] = $_SESSION['userdata']->pid;					
							$rec_lab_order_d['locid'] = $mylocid;
							$rec_lab_order_d['is_bill'] = 't';
							$rec_lab_order_d['mpaid'] = $mpaid;
							$rec_lab_order_d['is_cito'] = 'f';
							$rec_lab_order_d['no_urut'] = $no_urut_lab;
              $rec_lab_order_d['id_parent'] = 1;
										
							$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
							$res =& $base->dbQuery($sql);		
							
							$sqli = $base->db->getInsertSQL($res,$rec_lab_order_d);                
							if($ok) $ok = $base->dbquery($sqli);
							else break;
							
							//ini untuk anak2 nya
							if($rec_lab_order_d['lpid'] != '')
							{
								$sql_child = "select * from laboratory_param_detail a, laboratory_param b 
												where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d['lpid'];
								$rs_child = $base->dbquery($sql_child);
								while(!$rs_child->EOF)
								{
									$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,no_urut,id_parent,mpaid, is_mcu)
											VALUES($mylocid,".$rec_lab_order_d['lpid'].",".$rs_child->fields['lpid'].",
																	".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",0,false,false,".$no_urut_lab.",2,".$mpaid.",true)";
									if($ok) $ok = $base->dbquery($sqli);
									else break;

									$sql_sub = "SELECT *
												FROM laboratory_param_detail a, laboratory_param b
												WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_child->fields['lpid'];
						 			$rs_sub = $base->dbquery($sql_sub);

						 			while (!$rs_sub->EOF) {                    
										$sub_nreff = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub->fields['lpid'],$rs_sub->fields['tipe_hasil'],''));
										$sub_nilai_normal = $sub_nreff[2];
										$sub_note_nnormal = $sub_nreff[4];
                    
										//untuk membuat lodid baru
										$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,nnormal,no_urut,id_parent,note_nnormal,mpaid, is_mcu)
												VALUES($mylocid,".$rs_child->fields['lpid'].",".$rs_sub->fields['lpid'].",$create_id,$create_id,0,false,false,'".$sub_nilai_normal."',{$no_urut_lab},3,'$sub_note_nnormal',".$mpaid.", true)";

										if($ok) $ok = $base->dbquery($sqli);
										else break;

										$sql_sub_sub = "SELECT *
														FROM laboratory_param_detail a, laboratory_param b
														WHERE a.lpid = b.lpid AND a.lpid_parent = ".$rs_sub->fields['lpid']."
														ORDER BY a.lpid_urut";
										$rs_sub_sub = $base->dbquery($sql_sub_sub);

										while(!$rs_sub_sub->EOF) {
											$sub2_nreff        = explode('::',$this->_get_nilai_normal2($base,$regpid,$rs_sub_sub->fields['lpid'],$rs_sub_sub->fields['tipe_hasil'],''));
											$sub2_nilai_normal = $sub2_nreff[2];
											$sub2_note_nnormal = $sub2_nreff[4];

											//untuk membuat lodid baru
											$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,nnormal,no_urut,id_parent,note_nnormal,mpaid, is_mcu)
															VALUES($mylocid,".$rs_sub->fields['lpid'].",".$rs_sub_sub->fields['lpid'].",$create_id,$create_id,0,false,false,'".$sub2_nilai_normal."',{$no_urut_lab},4,'$sub2_note_nnormal',".$mpaid.", true)";

											if($ok) $ok = $base->dbquery($sqli);
											else break;

											$rs_sub_sub->movenext();
										}

										$rs_sub->movenext();
									 }
									
									$rs_child->moveNext();
								}
							}
						}
						
						$cancel = 'f';
					}


					if($mylocid > 0)
					{
						if($doctor_id[$rs->fields['mmid']]=='')
							die('<script language="javascript">alert(\'Harap mengisi dokter Lab.\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');

						$ok = $base->dbQuery("UPDATE laboratory_order_chem SET tester_id = ".$doctor_id[$rs->fields['mmid']].",modify_time='now()',modify_id='".$this->S['userdata']->pid."' WHERE locid = ".$mylocid);
					}
					
					// update mcu_pasien_list
					$sqlu = "UPDATE mcu_pasien_list 
							 SET persentase_pengurang_tarif = ".$potongan.", 
								 is_cancel = '".$cancel."',
								 note_cancel = '".($cancel == 't' ? $txt_cancel : '')."'
							 WHERE mpaid = ".$mpaid." AND mplid = ".$rd->fields['mplid'];
					if($ok) $ok = $base->dbQuery($sqlu);
					else break;
				
					$no_urut_lab++;
					$rd->moveNext();
				}						
			} 
			elseif($rs->fields['mmid'] == -2) 
			{ # RAD
				// cek ordernya
				//$cek_romid = $base->dbgetone("SELECT romid FROM radiologi_order_mst WHERE mpaid = ".$mpaid);
				
				$sqd = "SELECT a.* FROM mcu_paket_list a
						WHERE a.mpdid = " . $rs->fields['mpdid'] . " AND a.rsid IS NOT NULL
            ORDER BY a.mplid -- hotfix_edit_tindakan";
				$rd = $base->dbQuery($sqd);
				
				while(!$rd->EOF) 
				{
					//echo 'det RAD : '.$is_cancel[$rs->fields['mmid']][$rd->fields['rsid']].' : '.$persentase_pengurang[$rs->fields['mmid']][$rd->fields['rsid']];
					
					$sqx = "SELECT * FROM radiologi_order 
									WHERE romid IN (SELECT x.romid FROM radiologi_order_mst x WHERE x.regpid = $regpid) 
												AND regpid = $regpid 
												AND rsid = " . $rd->fields['rsid'] . " AND is_mcu = 't' AND mpaid = $mpaid ";
					$rx = $base->dbQuery($sqx);	

				        $cek_romid = $rx->fields['romid'];
          				$myromid = !empty($cek_romid) ? $cek_romid : 0; // hotfix_edit_tindakan

                                        // Cek radiologi: apakah ada order yang sudah selesai (terpisah dari cek laboratorium)
                                        $cek_rad_selesai = $base->dbGetOne("
                                            SELECT count(*)
                                            FROM radiologi_order_mst a
                                            WHERE a.regpid = $regpid
                                            AND a.is_valid = 't'
                                            AND a.tgl_selesai IS NOT NULL
                                            AND a.status = 't'
                                            AND EXISTS (
                                                SELECT 1 FROM radiologi_order o
                                                WHERE o.romid = a.romid
                                                    AND o.regpid = $regpid
                                                    AND o.rsid = " . (int) $rd->fields['rsid'] . "
                                                    AND o.is_mcu = 't'
                                                    AND o.mpaid = $mpaid
                                            )
                                        ");

                                        if ($cek_rad_selesai > 0)
                                        {
                                            $ok = false;
                                            $notif_rad = "Order radiologi sudah selesai, tidak dapat dihapus.";
                                            // tampilkan notif sesuai mekanisme aplikasi Anda
                                            break;
                                        }

					//echo $rs->fields['mmid'].' :: '.$rd->fields['rsid'];
					$txt_cancel = $note_cancel[$rs->fields['mmid']][$rd->fields['rsid']];
					if($is_cancel[$rs->fields['mmid']][$rd->fields['rsid']] == 't') 
					{

						//ECHO "a";
						$potongan = $persentase_pengurang[$rs->fields['mmid']][$rd->fields['rsid']];
						if($potongan=='') $potongan = 0;
						
						$pengurang_tarif += ($potongan/100) * $rd->fields['tarif'];
						
						
						// hapus dari ordernya
						if($rx->fields['roid'] > 0)
						{
							$sqlu = "DELETE FROM radiologi_order WHERE roid = ".$rx->fields['roid'];
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
						}
						
						$cancel = 't';

						//$cek_jml_romid = $base->dbGetOne("SELECT count(*) FROM radiologi_order where romid in (SELECT x.romid FROM radiologi_order_mst x WHERE x.regpid = $regpid)");
						if($rx->fields['romid'] > 0 && $rx->fields['romid'] != ''){
	            					$cek_jml_romid = $base->dbGetOne("SELECT count(*) FROM radiologi_order WHERE romid = ".$rx->fields['romid']);

							if($cek_jml_romid <=0)
							{
							//$sqlu = "DELETE FROM radiologi_order_mst where romid in (SELECT x.romid FROM radiologi_order_mst x WHERE x.regpid = $regpid)";
						              $sqlu = "DELETE FROM radiologi_order_mst where romid =".$rx->fields['romid'];
								$ok = $base->dbQuery($sqlu);
							}
						}

					}
					else
					{

						$potongan = 0;
												
						// kalau sudah ada order
						if($cek_romid > 0)
						{
							$myromid = $cek_romid;
						}
						else // kalau belum ada order nya
						{
              $cek_romid = $rd->CurrentRow(); // hotfix_edit_tindakan
              if($doctor_id[$rs->fields['mmid']] == '')
                die('<script language="javascript">alert(\'Untuk radiologi belum dipilih dokternya\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');

							$rec_rad_order = array();
							$rec_rad_order['create_id']	= $rec_rad_order['modify_id']= $_SESSION['userdata']->pid;	
							$rec_rad_order['perujuk_id']= $koor_dok;
							$rec_rad_order['regpid'] 	= $regpid;
							$rec_rad_order['mpaid'] 	= $mpaid;
							//$rec_rad_order['tester_id']	= $doctor_id[$rs->fields['mmid']];
              $rec_rad_order['tester_id'] = $doctor_id[$rs->fields['mmid']][$cek_romid];
							
							$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
							$res =& $base->dbQuery($sql);
							$sqli = $base->db->getInsertSQL($res, $rec_rad_order);              
							if($ok) $ok = $base->dbquery($sqli);
							
							if($ok)
							{
								$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
								$myromid = $base->dbgetOne($sql);
							}
						}
						
						// insert rad
						if($rx->fields['roid'] == '')
						{
							$rec_rad_order_d = array();
							$rec_rad_order_d['rsid']		= $rd->fields['rsid'];
							$rec_rad_order_d['tarif']		= $rd->fields['tarif'];
							$rec_rad_order_d['is_mcu']		= 't';
							//$rec_rad_order_d['tester_id']	= $doctor_id[$rs->fields['mmid']];
              $rec_rad_order_d['tester_id'] = $doctor_id[$rs->fields['mmid']][$cek_romid];
							$rec_rad_order_d['create_id']	= $rec_rad_order_d[$j]['modify_id']= $_SESSION['userdata']->pid;	
							$rec_rad_order_d['romid'] 		= $myromid;
							$rec_rad_order_d['regpid'] 		= $regpid;
							$rec_rad_order_d['hcid']		= 0;
							$rec_rad_order_d['mpaid']		= $mpaid;
							
							$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
							$res =& $base->dbQuery($sql);
							
							$sqli = $base->db->getInsertSQL($res,$rec_rad_order_d);
							if($ok) $ok = $base->dbquery($sqli);
							else break;
						}
						
						$cancel = 'f';
					}
					
					/*if($myromid > 0)
					{
						$ok = $base->dbQuery("UPDATE radiologi_order_mst SET tester_id = ".$doctor_id[$rs->fields['mmid']]." WHERE romid = ".$myromid);
						$ok = $base->dbQuery("UPDATE radiologi_order SET is_billed = 'f' WHERE romid = ".$myromid);
						$ok = $base->dbQuery("UPDATE radiologi_order SET tester_id = ".$doctor_id[$rs->fields['mmid']].", is_billed = 't' WHERE romid = ".$myromid);
					}*/    
          // cek apakah dokternya beda atau ngga
          $cek_dr_rad = $base->dbGetone("SELECT tester_id FROM radiologi_order_mst WHERE romid = ".$myromid);

          $tester_id = $doctor_id[$rs->fields['mmid']][$cek_romid]; // hotfix_edit_tindakan
          if($myromid > 0 && $cek_dr_rad != $tester_id) // hotfix_edit_tindakan
          {
            //B: hotfix_edit_tindakan
            /* $ok = $base->dbQuery("UPDATE radiologi_order_mst SET tester_id = ".$doctor_id[$rs->fields['mmid']][$myromid]." WHERE romid = ".$myromid);
            $ok = $base->dbQuery("UPDATE radiologi_order SET is_billed = 'f' WHERE romid = ".$myromid);
            $ok = $base->dbQuery("UPDATE radiologi_order SET tester_id = ".$doctor_id[$rs->fields['mmid']][$myromid].", is_billed = 't' WHERE romid = ".$myromid); */
            $ok = $base->dbQuery("UPDATE radiologi_order_mst SET tester_id = ".$tester_id." WHERE romid = ".$myromid);
            $ok = $base->dbQuery("UPDATE radiologi_order SET is_billed = 'f' WHERE romid = ".$myromid);
            $ok = $base->dbQuery("UPDATE radiologi_order SET tester_id = ".$tester_id.", is_billed = 't' WHERE romid = ".$myromid);
            //E: hotfix_edit_tindakan
          }

					// update mcu_pasien_list
					$sqlu = "UPDATE mcu_pasien_list 
							 SET persentase_pengurang_tarif = ".$potongan.", 
								 is_cancel = '".$cancel."',
								note_cancel = '".($cancel == 't' ? $txt_cancel : '')."'
							 WHERE mpaid = ".$mpaid." AND mplid = ".$rd->fields['mplid'];
					if($ok) $ok = $base->dbQuery($sqlu);
					else break;
					
					$rd->moveNext();
				} 
			}
			else 
			{ 
/*
        if($rs->fields['did'] == 23) // rehab medik
        {
          $sql = "SELECT  FROM mcu_paket_d a INNER JOIN mcu_module b ON b.mmid = a.mmid WHERE a.mmid = {$rs->fields['mmid']}";
          $sql_jo = "SELECT c.jmid, d.id_master
                    FROM mcu_pasien a 
                      INNER JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = {$rs->fields['mmid']}
                      INNER JOIN rehab_jangmed_order c ON c.mpaid = a.mpaid AND c.regpid = $regpid
                      INNER JOIN mcu_module d ON d.mmid = b.mmid 
                    WHERE a.mpaid = {$mpaid}";
          $rsjo = $base->dbQuery($sql_jo);

          $sqlu = "UPDATE rehab_jangmed_order SET tester_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? "NULL" : $doctor_id[$rs->fields['mmid']])." WHERE regpid = $regpid AND mpaid = {$mpaid}";
          if($ok) $ok = $base->dbQuery($sqlu);

          $sqlu = "UPDATE rehab_medik_tindakan_list SET doctor_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? "NULL" : $doctor_id[$rs->fields['mmid']])." WHERE regpid = $regpid AND ptiid = {$rsjo->fields['id_master']} AND jmid = {$rsjo->fields['jmid']} AND mpaid = {$mpaid}";
          if($ok) $ok = $base->dbQuery($sqlu);

        } 
        else
*/
        {
          # DEFAULT MCUDID          
  				$sqx = "SELECT * FROM mcu_dokter WHERE regpid = $regpid AND mpdid = " . $rs->fields['mpdid'];
  				$rx = $base->dbQuery($sqx);
  				
  				$sqd = "SELECT a.*, COALESCE(b.is_need_doctor,'f') need_doctor,b.module_name
  								FROM mcu_paket_d a LEFT JOIN mcu_module b ON (a.mmid=b.mmid)
  								WHERE a.mpdid = " . $rs->fields['mpdid'];
  				$rd = $base->dbQuery($sqd);
  				
  				#if($rd->fields['need_doctor']=='t') 
          #{
  					/*if ($doctor_id[$rs->fields['mmid']]=='') {
  						die("<script language='javascript'>alert('Proses Edit Tindakan Gagal!.\\nDokter pemeriksa modul {$rd->fields['module_name']} belum dipilih!');history.back(-1);</script>");
  					}*/

            if($rd->fields['need_doctor']=='f') // jika tidak dibutuhkan dokter maka dokternya adalah penanggung jawabnya
            {
              $doctor_id[$rs->fields['mmid']]= $koor_dok;
	    }
            
            $sql_jo = "SELECT c.jmid, d.id_master, a.doc_id
                      FROM mcu_pasien a 
                        INNER JOIN mcu_paket_d b ON b.mpid = a.mpid AND b.mmid = {$rs->fields['mmid']}                        
                        INNER JOIN mcu_module d ON d.mmid = b.mmid 
                        LEFT JOIN rehab_medik_tindakan_list c ON c.mpaid = a.mpaid AND c.regpid = $regpid AND c.ptiid = d.id_master
                      WHERE a.mpaid = {$mpaid}";
            $rsjo = $base->dbQuery($sql_jo);
    				
					$txt_cancel = $note_cancel[$rs->fields['mmid']];
  					if($is_cancel[$rs->fields['mmid']]=='t') 
  					{
  						$potongan = $persentase_pengurang[$rs->fields['mmid']];
  						if($potongan=='') $potongan = 0;
  						
  						$pengurang_tarif += ($potongan/100) * $rd->fields['tarif'];
  						
  						// update mcu_pasien_list
  						$sqlu = "UPDATE mcu_dokter 
  								 SET persentase_pengurang_tarif = ".$potongan.", 
  									 is_cancel = 't',
									 note_cancel = '".$txt_cancel."', 
  									 doctor_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? 1 : $doctor_id[$rs->fields['mmid']])."
  								 WHERE mpaid = ".$mpaid." AND mcudid = ".$rx->fields['mcudid'];
  						if($ok) $ok = $base->dbQuery($sqlu);

              // hapus order fisio              
              if($rs->fields['did'] == 23)
              {
                if($rsjo->fields['jmid'] != '') // dari ada menjadi tidak ada
                {
                  $sqlu = "DELETE FROM rehab_medik_tindakan_list WHERE regpid = $regpid AND ptiid = {$rsjo->fields['id_master']} AND jmid = {$rsjo->fields['jmid']} AND mpaid = {$mpaid}";
                  if($ok) $ok = $base->dbQuery($sqlu);

                  $sqlu = "DELETE FROM rehab_jangmed_order WHERE regpid = $regpid AND mpaid = {$mpaid} AND jmid = {$rsjo->fields['jmid']}";
                  if($ok) $ok = $base->dbQuery($sqlu);
                }
              }
  					}
  					else
  					{
              // update mcu_doctor
              $sqlu = "UPDATE mcu_dokter 
                   SET persentase_pengurang_tarif = null, 
                     is_cancel = 'f',
			note_cancel = '',
                     doctor_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? 'NULL' : $doctor_id[$rs->fields['mmid']])."
                   WHERE mpaid = ".$mpaid." AND mcudid = ".$rx->fields['mcudid'];
              if($ok) $ok = $base->dbQuery($sqlu);

              // edit order fisio              
              if($rs->fields['did'] == 23)
              {
                // jika dari rehab medik, cek 
                if($consul_ordered == '')
                {
                  $mytdkname = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid={$rsjo->fields['id_master']}");
                  die('<script language="javascript">alert(\''.$base->getLang('Tindakan '.$mytdkname.' Belum Ada Konsul Ordernya').'\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');            
                }

                if($rsjo->fields['jmid'] == '') // dari tidak ada menjadi ada
                {
                  // header tindakan
                  $rec_fisio = array();
                  $rec_fisio['regpid']  = $regpid;
                  $rec_fisio['pid']     = $rs_reg->fields['pid'];       
                  $rec_fisio['hcid']    = $this->get_patient_default_hcid($base, $regpid);
                  $rec_fisio['did']     = $rs->fields['did'];

                  $doc_id_ = ($rs->fields['is_req_doctor'] == 't') ? $this->P['koor_dok'] : 0 ;
                  $rec_fisio['tester_id']         = (($doctor_id[$rs->fields['mmid']]=='') ? 'NULL' : $doctor_id[$rs->fields['mmid']]);
                  $rec_fisio['create_id']         = $this->S['userdata']->pid;
                  $rec_fisio['modify_id']         = $this->S['userdata']->pid;

                  $rec_fisio['jmid']        = $base->dbGetOne("SELECT NEXTVAL('rehab_jangmed_order_jmid_seq')");
                  $rec_fisio['status']      = 'f';
                  $rec_fisio['tgl_order']   = $rs_reg->fields['reg_date'];
                  $rec_fisio['diagnosa']    = $rs_reg->fields['referrer_notes'];
                  
                  $rec_fisio['consul_ordered'] = implode('|', $consul_ordered[$rs->fields['mmid']]);
                  $rec_fisio['mpaid'] = $mpaid;          

                  $sql  = "SELECT * FROM rehab_jangmed_order WHERE 1 = 2";
                  $rs_fisio   = $base->dbquery($sql);
                  $sqli = $base->db->getInsertSql($rs_fisio,$rec_fisio);
                  if($ok) $ok = $base->dbquery($sqli);

                  // detail header nya

                  // cek id tarif         
                  $myttid=$base->dbGetOne("SELECT A.ttid FROM person A WHERE A.pid='{$rsjo->fields['doc_id']}'");                
                  $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_reg->fields['reg_date']);
                  
                  $sql_cek = "SELECT A.pttid 
                        FROM poly_tdk_tarif A 
                        WHERE A.hcid='{$rec_fisio['hcid']}' 
                            AND A.ptiid='{$rsjo->fields['id_master']}'
                            AND A.ttid='$myttid' 
                            AND A.fgid='$fgid'
                            AND periode_start <= '".$periode_date."' 
                            AND is_active ='t' 
                            AND tarif_tdk > 0 
                        ORDER BY periode_start DESC 
                        LIMIT 1";
                  $mypttid = $base->dbGetOne($sql_cek);

                  // kalau tarif kosong coba cek group tarif umum
                  if($mypttid == '')
                  {
                    $sql_cek = "SELECT A.pttid 
                          FROM poly_tdk_tarif A 
                          WHERE A.hcid='{$rec_fisio['hcid']}' 
                              AND A.ptiid='{$rsjo->fields['id_master']}' 
                              AND A.ttid='$myttid' 
                              AND A.fgid='1'
                              AND periode_start <= '".$periode_date."' 
                              AND is_active ='t' 
                              AND tarif_tdk > 0 
                          ORDER BY periode_start DESC 
                          LIMIT 1";
                    $mypttid = $base->dbGetOne($sql_cek);
                  }

                  // kalau masih kosong juga batal input
                  if($mypttid=='')
                  {
                      $base->db->rollbackTrans();
                      $mytdkname = $base->dbGetOne("SELECT tdk_name FROM poly_tdk_list WHERE ptiid={$rsjo->fields['id_master']}");
                      die('<script language="javascript">alert(\''.$base->getLang('Tindakan '.$mytdkname.' Belum Ada Tarif').'\'); window.location.replace(\'?mod=mcu1&cmd=mcu_edit_tindakan&mpaid='.$mpaid.'&regpid='.$regpid.'&pid='.$rs_reg->fields['pid'].'&'.MYSID.'\');</script>');             
                  }

                  $rec_fisio_list = array();
                  $rec_fisio_list['ptid'] = $base->dbgetone("SELECT nextval('rehab_medik_tindakan_list_ptid_seq')");
                  $rec_fisio_list['pttid'] = $mypttid;
                  $rec_fisio_list['tgl_tindakan'] = $rs_reg->fields['reg_date'];
                  $rec_fisio_list['ptiid'] = $rsjo->fields['id_master'];
                  $rec_fisio_list['regpid'] = $regpid;

                  $rec_fisio_list['doctor_id']         = (($doctor_id[$rs->fields['mmid']]=='') ? 'NULL' : $doctor_id[$rs->fields['mmid']]);
                  $rec_fisio_list['diagnosa'] = $rs_reg->fields['referrer_notes'];
                  $rec_fisio_list['create_id'] = $_SESSION['userdata']->pid;
                  $rec_fisio_list['modify_id'] = $_SESSION['userdata']->pid;          
                  $rec_fisio_list['status'] = 'rehab'; // untuk membedakan bahwa ini dari hemodialisa   
                  $rec_fisio_list['jmid'] = $rec_fisio['jmid'];
                  $rec_fisio_list['mpaid'] = $mpaid;

                  $rs_hemotdk = $base->dbquery("SELECT * FROM rehab_medik_tindakan_list WHERE 1=2");
                  $sqli = $base->db->getInsertSQL($rs_hemotdk, $rec_fisio_list);
                  if($ok) $ok = $base->dbquery($sqli);

                  // auto confirm
                  LoadClass('modules.person.patient.tindakan_rehab_medik');
                  $konfirm = new tindakan_rehab_medik($base,'_dummy');
                  $cekaut = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='autoconfirm_rehab' ");
                  if($cekaut=='t'){
                    
                    $konfirm->Q['jmid'] = $rec_fisio['jmid'];
                    $konfirm->Q['pid'] = $rs_reg->fields['pid'];
                    $konfirm->Q['billid'] = $rec_fisio_list['ptid'];
                    $konfirm->Q['regpid'] = $regpid;
                    $konfirm->Q['mpaid'] = $mpaid;
                    $konfirm->Q['desc'] = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=".$rsjo->fields['id_master']);
                    $konfirm->Q['from'] = 'registrasi mcu';
                     
                    $konfirm->sub_medical_treatment_confirm($base);
                  }
                  // END - auto confirm                
                } 
                else // hanya update dokter
                {
                  $sqlu = "UPDATE rehab_medik_tindakan_list SET doctor_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? 'NULL' : $doctor_id[$rs->fields['mmid']])." WHERE regpid = $regpid AND ptiid = {$rsjo->fields['id_master']} AND jmid = {$rsjo->fields['jmid']} AND mpaid = {$mpaid}";
                  if($ok) $ok = $base->dbQuery($sqlu);

                  $sqlu = "UPDATE rehab_jangmed_order SET tester_id = ".(($doctor_id[$rs->fields['mmid']]=='') ? 'NULL' : $doctor_id[$rs->fields['mmid']]).", consul_ordered = '".implode('|', $consul_ordered[$rs->fields['mmid']])."' WHERE regpid = $regpid AND mpaid = {$mpaid} AND jmid = {$rsjo->fields['jmid']}";
                  if($ok) $ok = $base->dbQuery($sqlu);
                }
                // end cek $rc
                
              }              
  					}
				  #}
        }
			}
			
			$rs->moveNext();
		}
		
		//echo $pengurang_tarif;		

		## belum ada kasi update dokter koordinasi nya

		$ok = $base->dbQuery("UPDATE mcu_pasien SET doc_id ='".$koor_dok."' WHERE regpid = '".$regpid."' and mpaid = '".$mpaid."'");

		## end


		$rec_bpr['amount'] = $rec_bpr['real_amount'] = $tarif_mcu - $pengurang_tarif;
		$rec_bpr['potongan'] = 0;
		$rec_bpr['discount'] = 0;
		$rec_bpr['bill_type'] = 'n';
		$rec_bpr['sales_rs'] = $tarif_mcu - $pengurang_tarif;
		$rec_bpr['sales_rs_orig'] = $tarif_mcu - $pengurang_tarif;
		$rec_bpr['modify_id'] = $_SESSION['userdata']->pid;
		$rec_bpr['modify_time'] = $modify_time;
		$rec_bpr['is_fix'] = 0;
		
		$sql = "SELECT * FROM bill_patient_row WHERE regpid=$regpid AND bphid = 32 AND bill_id = $mpaid";
		$rs_bpr = $base->dbQuery($sql);
		
		$sqlu = $base->db->getUpdateSql($rs_bpr, $rec_bpr);
		if($ok) $ok = $base->dbQuery($sqlu);
					
		if (!$ok || $base->db->debug) {
			$errmsg = $base->db->errorMsg();
			$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
			$base->db->rollbackTrans();	die('DEBUG');
		} else {
			$base->db->commitTrans();    
			
			if($rp_sysmax) $this->_write_sysmax_file($base, $locid, 'RP');
			if($rp_sysmax_papsmear) $this->_write_sysmax_file($base, $locidPapSmear, 'RP');
		}
		$base->kcfg['soft_error'] = false;
					
		die('<script language="javascript"> window.opener.location.reload();window.close(); </script>');
	}
	
	function sub_mcu_act_edit_tindakan01Juni2011($base)
	{
			$mpaid = $this->get_var('mpaid'); 
    	$regpid = $this->get_var('regpid');
			$mpid = $this->get_var('mpid');
			$is_cancel = $this->get_var('is_cancel');
			$persentase_pengurang = $this->get_var('persentase_pengurang');
			$modify_time = date('Y-m-d H:i:s');
			
			if($_SESSION['userdata']->pid == 2) $base->db->debug = true; # DEBUG: TRUE = HURUNG, FALSE = PAREM (pelengkap: bener ieu info teu bohong..suer mun pid user na 2)
			$base->kcfg['soft_error'] = true;
	    $base->db->beginTrans();			
			$ok = true;
			$rec_def = $rec_obg = $rec_lab = $rec_rad = array();
			$tarif_mcu = 0;
			
			$sql = "SELECT * 
							FROM mcu_paket_d WHERE mpid = " . $mpid . "
							ORDER BY (mmid)";
			$rs = $base->dbquery($sql);			
			if(!$rs->EOF) while(!$rs->EOF) {
				$rec['modify_id'] = $rec_obg['modify_id'] = $rec_lab['modify_id'] = $rec_rad['modify_id'] = $_SESSION['userdata']->pid;
				$rec['modify_time'] = $rec_obg['modify_time'] = $rec_lab['modify_time'] = $rec_rad['modify_time'] = $modify_time;
				
				if($rs->fields['mmid'] == 0) { # OBGYN					
					$sqd = "SELECT a.*
									FROM mcu_paket_list a
									WHERE a.mpdid = " . $rs->fields['mpdid'] . " AND pttid IS NOT NULL";
					$rd = $base->dbQuery($sqd);
					if(!$rd->EOF) while(!$rd->EOF) {						
						if($is_cancel[$rs->fields['mmid']][$rd->fields['pttid']]) {						
							$sqx = "SELECT * FROM patient_tindakan 
											WHERE regpid = $regpid 
														AND ptiid = " . $rd->fields['pttid'] . " AND is_mcu = 't' AND mpaid = $mpaid";
							$rx = $base->dbQuery($sqx);							
							
							$rec_obg['persentase_pengurang_tarif'] = $persentase_pengurang[$rs->fields['mmid']][$rd->fields['pttid']];
							$sqlu = $base->db->getUpdateSQL($rx, $rec_obg);
							#echo $sqlu . '<hr>';
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
							
							if($rec_obg['persentase_pengurang_tarif'] > 0) {
								$tarif_mcu += ($rd->fields['tarif'] - (($rec_obg['persentase_pengurang_tarif']/100) * $rd->fields['tarif']));
							}	else $tarif_mcu += $rd->fields['tarif'];
						} else $tarif_mcu += $rd->fields['tarif'];
						
							$rd->moveNext();
					}
				} elseif($rs->fields['mmid'] == 8) { # LAB
					$sqd = "SELECT a.*
									FROM mcu_paket_list a
									WHERE a.mpdid = " . $rs->fields['mpdid'] . " AND lpid IS NOT NULL";
					$rd = $base->dbQuery($sqd);
					if(!$rd->EOF) while(!$rd->EOF) {
						if($is_cancel[$rs->fields['mmid']][$rd->fields['lpid']]) {
							$sqx = "SELECT * FROM laboratory_order_chem_detail 
											WHERE locid = (SELECT x.locid FROM laboratory_order_chem x WHERE x.regpid = $regpid) 
														AND lpid = " . $rd->fields['lpid'] . " AND is_mcu = 't' AND mpaid = $mpaid";
							$rx = $base->dbQuery($sqx);							
							
							$rec_lab['persentase_pengurang_tarif'] = $persentase_pengurang[$rs->fields['mmid']][$rd->fields['lpid']];
							$sqlu = $base->db->getUpdateSQL($rx, $rec_lab);							
							#echo $sqlu . '<hr>';
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
							
							if($rec_lab['persentase_pengurang_tarif'] > 0) {								
								$tarif_mcu += ($rd->fields['tarif'] - (($rec_lab['persentase_pengurang_tarif']/100) * $rd->fields['tarif']));
							}	else $tarif_mcu += $rd->fields['tarif'];
						} else $tarif_mcu += $rd->fields['tarif'];
						
							$rd->moveNext();
					}						
				} elseif($rs->fields['mmid'] == 9) { # RAD
					$sqd = "SELECT a.*
									FROM mcu_paket_list a
									WHERE a.mpdid = " . $rs->fields['mpdid'] . " AND rsid IS NOT NULL";
					$rd = $base->dbQuery($sqd);
					if(!$rd->EOF) while(!$rd->EOF) {
						if($is_cancel[$rs->fields['mmid']][$rd->fields['rsid']]) {
							$sqx = "SELECT * FROM radiologi_order 
											WHERE romid = (SELECT x.romid FROM radiologi_order_mst x WHERE x.regpid = $regpid) 
														AND regpid = $regpid 
														AND rsid = " . $rd->fields['rsid'] . " AND is_mcu = 't' AND mpaid = $mpaid";
							$rx = $base->dbQuery($sqx);							
							
							$rec_rad['persentase_pengurang_tarif'] = $persentase_pengurang[$rs->fields['mmid']][$rd->fields['rsid']];
							$sqlu = $base->db->getUpdateSQL($rx, $rec_rad);
							#echo $sqlu . '<hr>';
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
							
							if($rec_rad['persentase_pengurang_tarif'] > 0) {
								$tarif_mcu += ($rd->fields['tarif'] - (($rec_rad['persentase_pengurang_tarif']/100) * $rd->fields['tarif']));
							}	else $tarif_mcu += $rd->fields['tarif'];
						} else $tarif_mcu += $rd->fields['tarif'];
							
							$rd->moveNext();
					}
				} else { # DEFAULT MCU
						if($is_cancel[$rs->fields['mmid']]) {
							$sqx = "SELECT * FROM mcu_dokter WHERE regpid = $regpid AND mpdid = " . $rs->fields['mpdid'];
							$rx = $base->dbQuery($sqx);
							
							$rec_def['persentase_pengurang_tarif'] = $persentase_pengurang[$rs->fields['mmid']];
							$rec_def['modify_id'] = $_SESSION['userdata']->pid;
							$rec_def['modify_time'] = date('Y-m-d H:i:s');
							$sqlu = $base->db->getUpdateSQL($rx, $rec_def);
							#echo $sqlu . '<hr>';
							if($ok) $ok = $base->dbQuery($sqlu);
							else break;
							
							if($rec_def['persentase_pengurang_tarif'] > 0) {
								$tarif_mcu += ($rs->fields['tarif'] - (($rec_def['persentase_pengurang_tarif']/100) * $rs->fields['tarif']));
							}	else $tarif_mcu += $rs->fields['tarif'];
						} else $tarif_mcu += $rs->fields['tarif'];
				}
				
				$rs->moveNext();
			}
			
			$rec_bpr['amount'] = $rec_bpr['real_amount'] = $tarif_mcu;
			$sql = "SELECT * FROM bill_patient_row WHERE regpid=$regpid AND bphid = 32 AND bill_id = $mpaid";
			$rs_bpr = $base->dbQuery($sql);
			
			$sqlu = $base->db->getUpdateSql($rs_bpr, $rec_bpr);
			if($ok) $ok = $base->dbQuery($sqlu);
						
			if (!$ok || $base->db->debug) {
				$errmsg = $base->db->errorMsg();
				$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
				$base->db->rollbackTrans();				
				if($_SESSION['userdata']->pid == 2) die('D E B U G');
			} else 
				$base->db->commitTrans();    
    	$base->kcfg['soft_error'] = false;
						
			die('<script language="javascript">
							window.opener.location.reload();window.close();
						</script>');
	}

  function sub_mcu_act_edit_team($base)/*{{{*/
  {
    if($_SESSION['userdata']->pid == 2) $base->db->debug = true;
    $sqla=array();
    $mpaid=$this->get_var('mpaid');
    $regpid=$this->get_var('regpid');
    $doc=$this->get_var('dok');
    
    $data['doc_id']=$this->get_var('doc_id');
    $sql="SELECT * FROM mcu_pasien WHERE mpaid='{$mpaid}'";
    $rs=$base->dbquery($sql);
    
    $sqla[0] = $base->db->getUpdateSQL($rs,$data);
    
    if(is_array($doc))
    {
      $i=1;
            
      ksort($doc);
      reset($doc);
      foreach($doc as $k=>$v)
      {
        $mpdid=$base->dbGetOne("SELECT a.mpdid FROM mcu_paket_d a,mcu_paket b,mcu_pasien c 
            WHERE a.mpid=b.mpid AND b.mpid=c.mpid AND c.mpaid={$mpaid}  AND a.mmid='{$k}'"); 
          
        $data1['doctor_id']=$v;
        $sql="SELECT * FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$mpdid}'";
        $rs=$base->dbquery($sql);

        $sqla[$i]=$base->db->getUpdateSQL($rs,$data1);
        $i++;
      }
    }
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $ok=true;
    
    foreach($sqla as $k=>$v)
    {
      if(!$ok)break;
      if($v!='')$ok = $base->dbquery($v);
    }
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    
    $base->kcfg['soft_error'] = false;    
    
    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
  }/*}}}*/
  
  
  function sub_mcu_other($base)
  {
  	$tpl = $base->_get_tpl('mcu_other.html');
	$mpaid=$this->get_var('mpaid');
   	$sql = "SELECT ekg_h, data_ekg, treadmill_h, treadmill_test, other_h, other_d, other_h2, other_d2, other_h3, other_d3 FROM mcu_pasien WHERE mpaid=".$mpaid;
	$rs = $base->dbQuery($sql);
	
	$tpl->Assign(array(
	 'VMPAID'	=>	$mpaid,
	 'VJNS'		=>	$jns,
	 'EKG_H'	=>	$rs->fields['ekg_h'],
	 'EKG'		=>	$rs->fields['data_ekg'],
	 'TREAD_H'	=>	$rs->fields['treadmill_h'],
	 'TREAD'	=>	$rs->fields['treadmill_test'],
	 'OTHER_H'	=>	$rs->fields['other_h'],
	 'OTHER_D'	=>	$rs->fields['other_d'],
	 'OTHER_H2'	=>	$rs->fields['other_h2'],
	 'OTHER_D2'	=>	$rs->fields['other_d2'],
	 'OTHER_H3'	=>	$rs->fields['other_h3'],
	 'OTHER_D3'	=>	$rs->fields['other_d3'],
	 'SID'  	=>	MYSID,
	 ));
  	$this->tpl = $tpl;
  }
  
  function sub_act_mcu_patient_other($base)
  {  	
  	$mpaid=$this->get_var('mpaid');
	$rec = $this->P;
	$sql = "SELECT * FROM mcu_pasien WHERE mpaid=".$mpaid;
	$rs = $base->dbQuery($sql);
	$sqlu = $base->db->getUpdateSql($rs, $rec);
	$base->dbQuery($sqlu);
	
	die('<script language="javascript">
			window.location.replace(\'?mod=mcu1&cmd=mcu_other&mpaid='.$mpaid.'&'.MYSID.'\');
		</script>');
  }
	
	function sub_mcu_report_perdok($base)/*{{{*/
	{	
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=mcu_report_perdok.'.xls);
			$tpl=$base->_get_tpl('mcu_report_perdok_print.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('mcu_report_perdok.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		
		$dp = new dateparse;
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
		
		// CEK tanggal di kanan
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range) // jika tanggal tidak ada
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); // UBAH value $dd ke tanggal yg mungkin
		}
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
		
		$tpl->assign(array(
			'VAWAL'		=> $dp->isodate2string($start),
			'VAKHIR'	=> $dp->isodate2string($end),
			'VTOT_ALL'	=> $total_all,
			'D'			=> $dp->get_combo_option_date($date1[0]),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		));
		*/
        
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	

    	$sql_dokter = "SELECT nama,pid FROM list_dokter";
    	$rs_dokter = $base->dbQuery($sql_dokter);
    	$combo_dokter = $rs_dokter->getMenu2('doctor_id',$this->get_var('doctor_id'),true,false,0,"class='textboxt'");

        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
            'VCOMBO_DOKTER'=> $combo_dokter,
        ));	
	
		$save_to_excel = '<input type="button" value = "EXPOR KE EXCEL" onClick="window.location.replace(\'print_no_style.php?mod=mcu_report_perdok&tgl1='.$start.'&tgl2='.$end.'&doctor_id='.$this->get_var('doctor_id').'&is_excel=1\');" class="btn btn-default">';

		$addsql = '';
		$addsql2= '';

		if($this->get_var('doctor_id') != ''){
			$addsql .= "
					AND (SELECT count(*)
							FROM bill_patient_row x
							WHERE x.ppid = c.mpaid	
							AND x.regpid = a.regpid
							AND x.doctor_id = '".$this->get_var('doctor_id')."') > 0
				";

				$addsql2 .= " AND b.doctor_id = '".$this->get_var('doctor_id')."'";
		}
		
		$sql = "SELECT a.reg_date, a.no_reg, format_rm(a.pid) as mrn, AGE(b.date_birth)
									 --, CASE WHEN b.sex='f' THEN 'Perempuan' ELSE 'Laki-Laki' END AS sex
									 , CASE WHEN a.pid=0 THEN a.sex_bebas ELSE b.sex END AS sex
									 , d.paket_name, get_doctor_name(c.doc_id) as dokter
									 , CASE WHEN a.pid=0 THEN a.nama_bebas ELSE b.name_real END AS name_real
									 , c.mpid, c.regpid,c.mpaid, g.ifirm_name
						FROM regpatient a
								 JOIN person b ON b.pid=a.pid
								 JOIN mcu_pasien c ON c.regpid=a.regpid
								 JOIN mcu_paket d ON d.mpid=c.mpid
								 LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
						WHERE a.current_dept_nr=27 AND date(a.reg_date) between date('$start') and date('$end')
						-- S : CEK KONDISI UNTUK PER DOKTER
						/*AND (SELECT count(*)
								FROM mcu_paket_d d, mcu_dokter e, mcu_module f
								WHERE e.mpdid=d.mpdid AND d.mmid=f.mmid
									AND e.regpid=a.regpid AND d.mpid=c.mpid
									AND e.doctor_id = '-30') > 0*/
									$addsql
						-- E : CEK KONDISI UNTUK PER DOKTER
						ORDER BY a.reg_date DESC";
		
	  if ($is_excel <> 1) {
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=report_usg&cmd=report_usg_list".$add_link;
	  //$link_excel .= $add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'baris');
      //$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	  $maxnum = 40;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	 } else {
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
	 }
	
		$i=@intval($this->get_var('baris') * $maxnum);
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<tr><td colspan=12>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		/* END TERA NAVBAR */	
		
		while(!$rs->EOF)
		{
			$team_doctor = '';
			$sql2 = "SELECT get_doctor_name(b.doctor_id) as doc, b.description as module_name
							FROM bill_patient_row b
							WHERE b.ppid = '".$rs->fields['mpaid']."'	
							AND b.regpid = '".$rs->fields['regpid']."'
							$addsql2
							";
			#echo $sql2;
			$rs2 = $base->dbQuery($sql2);
			while(!$rs2->EOF)
			{
				$team_doctor .=  (!$rs2->fields['doc'])?'':$rs2->fields['doc'].'('.$rs2->fields['module_name'].')<br>';
				$rs2->moveNext();
			}						
			$tpl->assignDynamic('row', array(
				'VNO'			=>	++$i,
				'VTGL'		=>	$dp->dbtstamp2stringlong($rs->fields['reg_date']),
				'VNOREG'	=>	$rs->fields['no_reg'],
				'VMRN'		=>	$rs->fields['mrn'],
				'VPASIEN'	=>	$rs->fields['name_real'],
				'VUMUR'		=>	$rs->fields['age'],
				'VSEX'		=>	($rs->fields['sex']=='m')?$base->getLang('Laki-Laki'):$base->getLang('Perempuan'),
				'VJENIS'	=>	$rs->fields['paket_name'],
				'VDOK'		=>	$rs->fields['dokter'],
				'VTEAM_DR'=>	$team_doctor,
				'VFIRM'		=>	$rs->fields['ifirm_name'] ?: 'Umum',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		
		$tpl->assign(array(
			'LAPORAN_MEDICAL_CHECK_UP_PER_DOKTER'=>$base->getlang('Laporan Pasien MCU'),	
			'Dokter_Pemeriksa'		=>	$base->getlang('Dokter Pemeriksa'),	
			'Tgl.'								=>	$base->getlang('Tanggal')." of ",
			'Jumlah_Pasien_MCU'		=>	$base->getlang('Jumlah Pasien MCU'),
			'Jenis_MCU'						=>	$base->getlang('Jenis MCU'),
			'Cetak'								=>	$base->getlang('Cetak'),
			'Tampil'							=>	$base->getlang('Tampil'),
			'Tutup'								=>	$base->getlang('Tutup'),
			'Periode Tanggal'			=>	$base->getlang('Periode Tanggal'),
			'Periode tanggal'			=>	$base->getlang('Periode tanggal'),
			'UMUR'								=>	$base->getLang('Umur'),
			'SEX'									=>	$base->getLang('Jenis Kelamin'),
			'PASIEN'							=>	$base->getLang('Pasien'),
			'MRN'									=>	$base->getLang('No.Rm'),
			'NOREG'								=>	$base->getLang('No Reg'),
			'REG_DATE'						=>	$base->getLang('Tgl Reg'),
			'TEAM_DR'							=>	$base->getLang('Tim Dokter'),
			'SAVE_EXCEL'					=>	$save_to_excel,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	# buat template laporan
	function sub_mcu_setup_report_template($base)
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('mcu_list_setup_report_template.html');
		$tpl->defineDynamicBlock('row');
		$title = $this->get_var('title');
		$is_active = $this->get_var('is_active', 't');
		$is_old = $this->get_var('is_old', 't');
		$bSearch = $this->get_var('bSearch');
		if($bSearch) $is_active = $this->get_var('is_active');
		
		$addsql = $title ? " and lower(title) like lower('%".$title."%')" : "";
		$addsql = $is_active ? " and is_active = '".$is_active."'" : "";
		$sql = "select * from mcu_setup_template where 1=1 $addsql order by lower(title)";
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
		
		$no = 1;
		if ($rs->EOF) $tpl->assign('row', '<tr><td colspan="5">'.$base->getLang('Tidak Ada Data Template')).'</td></tr>';         
		else while(!$rs->EOF) {
			$is_old = $rs->fields['is_old'];
			$vurl = ($is_old=='t')? '' : 'prints.php' ;
			$tpl->assignDynamic('row', array(
				'vmstid' => $rs->fields['mstid'],
				'vno' => $no++,
				'vtitle_list' => $rs->fields['title'],
				#'vformat_template' => str_replace('\"','',$rs->fields['format_template']),
				'vformat_template' => $base->getLang('Lihat Template'),
				'vaktif' => ($rs->fields['is_active']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
				'vis_aktif' => $rs->fields['is_active'],
				'vis_old' => $is_old,
				'vurl' => $vurl.'?mod=mcu1&cmd=mcu_setup_report_template_show&mstid='.$rs->fields['mstid'].'&is_old='.$is_old.'&is_template=t&'.MYSID,
				
				'CLASSNOTACTIVE'	=> $rs->fields['is_active']=='t'? '' : 'class="red"',
				
				'Edit Template' => $base->getLang('Edit Template'),
				'Hapus_Template' => $base->getLang('Hapus Template'),
				'Apakah_anda_yakin?' => $base->getLang('Apakah anda yakin?'),
				'sid' => MYSID
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$sqlaktif = "select '".$base->getLang('Ya')."', 't' union all select '".$base->getLang('Tidak')."', 'f'";
		$rsaktif = $base->dbQuery($sqlaktif);
		$cbaktif = $rsaktif->getMenu2('is_active', $is_active, false, false, 0, 'id="is_active"');
				
		$tpl->assign(array(
			'daftar_setup_report_template' => $base->getLang('Daftar Setup Report Template'),
			'title' => $base->getLang('Title'),
			'format_template' => $base->getLang('Format Template'),
			'aktif' => $base->getLang('Aktif'),
			'tambah' => $base->getLang('Tambah'),
			'vtitle' => $title,
			'cbaktif' => $cbaktif,
			'cari' => $base->getLang('Cari'),
			'sid' => MYSID
		));
				
		$this->tpl = $tpl;
	}
	
	function sub_mcu_setup_report_template_show($base)
	{
		$mstid = $this->get_var('mstid', -1);
		$is_old = $this->get_var('is_old', 'f'); //is_old template?
		
		if($is_old == 't') {
			$this->P['mpaid'] = -1;
			$this->P['is_template'] = 't';
			switch ($mstid) {
				case 1 :$this->sub_mcu_obgyn($base);
					break;
				case 2 :$this->sub_mcu_fisik($base);
					break;
				case 3 :$this->sub_mcu_ekg($base);
					break;
				case 4 :$this->sub_mcu_inter($base);
					break;
				case 5 :$this->sub_mcu_kar($base);
					break;
				case 6 :$this->sub_mcu_gigi($base);
					break;
				case 7 :$this->sub_mcu_mata($base);
					break;
				case 8 :$this->sub_mcu_bedah($base);
					break;
				case 9 :$this->sub_mcu_paru($base);
					break;
				case 10 :$this->sub_mcu_tht($base);
					break;
				case 11 :$this->sub_mcu_neu($base);
					break;
				case 12 :$this->sub_mcu_obs($base);
					break;
				case 13 :$this->sub_mcu_treadmill($base);
					break;
				default :$this->sub_mcu_other($base);
					break;
			}
			
			return ;
		} else {
			$tpl = $base->_get_tpl('mcu_show_report_template.html');
			$sql = "SELECT * FROM mcu_setup_template WHERE mstid=$mstid";
			$rs = $base->dbQuery($sql);
			$one = str_replace('\"','"',$rs->fields['format_template']);
			$tpl->assign('ONE', $one);
		}
		
		$this->tpl = $tpl;
	}
	
	function sub_del_report_template($base)
	{
		$mstid = $this->get_var('mstid', -1);
		$is_aktif = ($this->get_var('is_aktif') == 't')? 'f' : 't' ;
		$sqlu = "update mcu_setup_template set is_active='$is_aktif' where mstid=$mstid";
		$ok = $base->dbQuery($sqlu);
		die('<script language="javascript">
				alert(\'Sukses.\');
				window.location.replace(\'?mod=mcu_sub_setup&cmd=mcu_setup_report_template&'.MYSID.'\');
			</script>');
	}
	
	function sub_mcu_setup_report_template_add($base)
	{
		$tpl = $base->_get_tpl('mcu_setup_report_template.html');
		$mstid = $this->get_var('mstid', -1);
		
		$sql = "SELECT * FROM mcu_setup_template WHERE mstid=$mstid";
		$rs = $base->dbQuery($sql);
		if(!$rs->fields['is_active']) $rs->fields['is_active'] = 't';
		
		$tpl->assign(array(			
			'form_mcu_setup_report_template' => $base->getLang('Form MCU Setup Report Template'),
			'title' => $base->getLang('Nama Template'),
			'format_template' => $base->getLang('Format Template'),
			'format_template_aktif' => $base->getLang('Format Template Aktif'),
			'Ya' => $base->getLang('Ya'),
			'Tidak' => $base->getLang('Tidak'),
			'submit' => $base->getLang('Simpan'),
			'Batal' => $base->getLang('Batal'),
			
			'vmstid' => $mstid,
			'vtitle' => $rs->fields['title'],
			'vformat_template' => str_replace('\"','"',$rs->fields['format_template']),
			'ct' => $rs->fields['is_active']=='t'?'checked':'',
			'cf' => $rs->fields['is_active']=='f'?'checked':'',
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_mcu_setup_report_template_act($base)
	{
		//$base->db->debug = true;
		$mstid = $this->get_var('mstid', -1);
		$sql = "select * from mcu_setup_template where mstid=$mstid";
		$rs = $base->dbQuery($sql);
		
		$rec = array();
		$rec['title'] = $this->get_var('title');
		$rec['format_template'] = $this->get_var('format_template');
		$rec['create_id'] = $_SESSION['userdata']->pid;
		$rec['is_active'] = $this->get_var('is_active');
		
		if($rs->EOF) { # insert
			$rec['mstid'] = $base->dbGetOne("SELECT nextval('mcu_setup_template_mstid_seq')");
			$sqlu = $base->db->getInsertSql($rs, $rec);
		} else {
			$sqlu = $base->db->getUpdateSql($rs, $rec);
		}
			
		$ok = $base->dbQuery($sqlu);
		if($base->db->debug == true) {
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		
		die('<script language="javascript">
				alert(\'Sukses.\');
				window.location.replace(\'?mod=mcu_sub_setup&cmd=mcu_setup_report_template&'.MYSID.'\');
			</script>');
	}

  function sub_searchModuleKomponen ($base)
  {
//    if($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW() AND is_active IS TRUE");
    $kategori_master = $this->get_var('kategori_master'); # bphid
    $did = $this->get_var('did', -1);
    $ttid = $this->get_var('ttid', 1);
    $q = $this->get_var('q');
    $id = $this->get_var('id');
    $sqlcari = "";

    if ($kategori_master == 3 && $did == "") # jika tindakan dan did kosong
    {
      echo "Data Kosong. Pilih dulu departemen.|-1\n";
      die();
    }

    # ambil harga standar
    if ($kategori_master == 2) # equipment
    {
      $sqlcari .= $q ? " AND LOWER(a.longname) LIKE LOWER('%$q%')" : "";
      $sqlcari .= $id ? " AND a.eqid = ".$id : "";

      $sql = "SELECT a.eqid AS id_master, a.longname AS komponen, b.tarif_khusus AS tarif,
            b.cost_dr, (b.sales_rs + b.cost_jp + b.cost_other) AS sales_rs
          FROM equipment a, equipment_tarif b
          WHERE a.eqid = b.eqid AND b.hcid = 0 AND b.fgid = 1 AND b.periode_id = $periode_id
            $sqlcari
          ORDER BY a.longname";
      $rs = $base->dbQuery($sql);
    }
    else # poly_tdk_list
    {
      $sqlcari .= $q ? " AND LOWER(a.tdkname) LIKE LOWER('%$q%')" : "";
      $sqlcari .= $id ? " AND a.ptiid = ".$id : "";

      $sql = "SELECT a.ptiid AS id_master, a.tdkname AS komponen, c.tarif_tdk AS tarif,
            c.cost_dr, (c.sales_rs + c.cost_jp + c.cost_other) AS sales_rs
          FROM poly_tdk_list a, poly_tdk_list_sub d, poly_tdk_sub b, poly_tdk_tarif c
          WHERE a.ptiid = d.ptiid AND d.ptsid = b.ptsid AND a.ptiid = c.ptiid
            AND b.did = $did AND c.hcid = 0 AND c.fgid = 1 AND c.ttid = $ttid
            AND c.periode_id = $periode_id $sqlcari
          ORDER BY a.tdkname";
    }

    $rs = $base->dbQuery($sql);

    if ($id)
    {
      $dtJSON = array();

          if ($rs->EOF) $dtJSON[] = array('result'  => '0');
          else
          {
            $rs->fields['tarif'] = @number_format($rs->fields['tarif'], 0, '.', '');
        $rs->fields['cost_dr'] = @number_format($rs->fields['cost_dr'], 0, '.', '');
        $rs->fields['sales_rs'] = @number_format($rs->fields['sales_rs'], 0, '.', '');

              $dtJSON[] = array('result'  => '1');
              $dtJSON[] = $rs->fields;
          }

          die(json_encode($dtJSON));
    }

    if ($rs->EOF)
    {
      echo "Data Kosong.|-2\n";
      die();
    }
    else
    {
      while (!$rs->EOF)
      {
        $tarif = @number_format($rs->fields['tarif'], 0, '.', '');
        $cost_dr = @number_format($rs->fields['cost_dr'], 0, '.', '');
        $sales_rs = @number_format($rs->fields['sales_rs'], 0, '.', '');

        echo $rs->fields['komponen']."|".$rs->fields['id_master']."|".$tarif."|".$cost_dr."|".$sales_rs."\n";

        $rs->MoveNext();
      }
    }

    die();
  }
	
	function sub_insertSession($base)
	{
		$check = $this->get_var('check');		
		/*echo '<pre>';
		print_r($this->P);
		echo '</pre><hr>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre><hr>';*/
		
		if($check) foreach($check as $mmid => $val) {
			$_SESSION['addpaket']['mmid'][$mmid] = $mmid;
			$_SESSION['addpaket']['cost_dr'][$mmid] = $this->P['cost_dr'][$mmid];
			$_SESSION['addpaket']['sales_rs'][$mmid] = $this->P['sales_rs'][$mmid];
			
			$data['check'][$mmid] = 't';
			$data['mmid'][$mmid] = $mmid;
			$data['cost_dr'] = $this->P['cost_dr'][$mmid];
			$data['sales_rs'] = $this->P['sales_rs'][$mmid];
		} else {
			$_SESSION['addpaket']['mmid'][$mmid] = '';
			$_SESSION['addpaket']['cost_dr'][$mmid] = '';
			$_SESSION['addpaket']['sales_rs'][$mmid] = '';
			
			unset($_SESSION['addpaket']['mmid'][$mmid]);
			unset($_SESSION['addpaket']['cost_dr'][$mmid]);
			unset($_SESSION['addpaket']['sales_rs'][$mmid]);
			
			$data['check'][$mmid] = 'f';			
		}
		
		echo json_encode($data);
		die;
	}

	function sub_linkpopuprequest($base) {
		$data['param'] = base64_encode(http_build_query($this->P));
    header('Content-Type: application/json');
    die(json_encode($data));
	}
  
  function sub_change_period_paket ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG

    $base->db->beginTrans();

    $mpid = $this->get_var('mpid');
    $period_from = $this->get_var('period_from', date('d-m-Y'));
    $period_to = $this->get_var('period_to', date('d-m-Y'));
    $userid = $_SESSION['userdata']->pid;

    $sql = "UPDATE mcu_paket
        SET period_from = '$period_from',
          period_to = '$period_to',
          modify_id = $userid,
          modify_time = NOW()
          WHERE mpid = ".$mpid;
    $ok = $base->dbQuery($sql);

    if ($base->db->debug)
    {
      $base->db->rollBackTrans();
      die('END OF DEBUG');
    }

    if (!$ok)
    {
      $base->db->rollbackTrans();
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
    }
    else $base->db->commitTrans();

    die("<script language=\"javascript\">window.alert('Edit Masa Berlaku Paket Berhasil !!!');window.opener.location.replace('?mod=mcu_sub_setup&cmd=list_paket_mcu');window.close();</script>");
  } /*}}}*/

  function sub_mcu_paket_penjamin($base)/*{{{*/
  {
    $mpid     = intval($this->get_var('mpid'));

    $tpl = $base->_get_tpl("mcu_paket_penjamin.html");
    $tpl->defineDynamicBlock('row');

      $sql = "SELECT 'UMUM',0
              UNION ALL 
              SELECT 'ALL PENJAMIN',-999 
              UNION ALL 
              (SELECT a.ifirm_name,a.ifirm_id 
              FROM insurance_firm a, firm_type b 
              WHERE a.ftid = b.ftid AND b.is_cc IS NOT TRUE 
              order by ifirm_name)";
      $rsc = $base->dbquery($sql);
    $cmbpenjamin = $rsc->getMenu2('ifirm_id', $rs->fields['ifirm_id'],true,false,0,' id="ifirm_id" ');

    $all = $base->dbGetone("SELECT mplfid FROM mcu_paket_list_firm  WHERE ifirm_id = -999 AND mpid = ".$mpid);

    $tpl->assign(array(           
      'TITLE' => $base->getlang('MCU PAKET PENJAMIN'),
      'mpid'  => $mpid,
      'SID' => MYSID,
      'CMBPENJAMIN' => $all ? '<h2 style="font-weight:bold;color:red">Sudah diset ke Semua Penjamin</h2>' : $cmbpenjamin,
    ));
        
    $sql = "SELECT *,(CASE WHEN a.ifirm_id = 0 THEN 'Umum' WHEN a.ifirm_id = -999 THEN 'All Penjamin' ELSE b.ifirm_name END) as penjamin
        FROM mcu_paket_list_firm a
        LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id
        WHERE a.mpid = ".$mpid." 
        ORDER BY b.ifirm_name ";
    $rs = $base->dbquery($sql);
    
    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');

    $no = 1;

    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
        'VNO'     => $no++,
        'VFIRMNAME' => $rs->fields['penjamin'], 
        'mpid'    => $mpid,
        'mplfid'    => $rs->fields['mplfid'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_paket_penjamin_act($base)/*{{{*/
  {
    // $base->db->debug = true;

      $mpid   = intval($this->get_var('mpid'));
      $ifirm_id = $this->get_var('ifirm_id');

    if($ifirm_id=='')
    {
        die("<script> alert('Pilih Penjamin.'); window.location.replace('?mod=mcu1&cmd=mcu_paket_penjamin&mpid=".$mpid."'); </script>");
    }

      $base->db->beginTrans();      
      
      $rec = array();
      
      $rec['mpid']      = $mpid;
      $rec['ifirm_id']    = $ifirm_id;
      
      $cek_plfid = $base->dbGetOne("SELECT mplfid FROM mcu_paket_list_firm WHERE mpid = ".$mpid." AND ifirm_id = ".$ifirm_id);

      if($cek_plfid=='')// add
      {       
        $sql = "SELECT * FROM mcu_paket_list_firm WHERE 1=2";
        $rs = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs, $rec);
        $ok  = $base->dbQuery($sql);  
      }
      else // edit
      {
        $sql = "SELECT * FROM mcu_paket_list_firm WHERE mpid = ".$mpid." AND ifirm_id = ".$ifirm_id;
        $rs = $base->dbquery($sql);      
        $sql = $base->db->getUpdateSQL($rs, $rec);
        $ok  = $base->dbQuery($sql);  
      }
                        
      /*-----------------DEBUG-----------------*/
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
      /*-----------------DEBUG-----------------*/
      
      if($ok)
      {
        $base->db->CommitTrans();   
        $error_msg = 'Data telah disimpan.';
      }
      else
      {
        $base->db->rollBackTrans();   
        $error_msg = 'Data GAGAL disimpan.';
      }
      
      die("<script> alert('".$error_msg."'); window.location.replace('?mod=mcu1&cmd=mcu_paket_penjamin&mpid=".$mpid."'); </script>");
  }/*}}}*/

  function sub_mcu_paket_penjamin_del($base)/*{{{*/
  {
    //$base->db->debug = true;

      $mpid   = intval($this->get_var('mpid'));
      $mplfid   = intval($this->get_var('mplfid'));

      $base->db->beginTrans();      
    
      $ok = $base->dbquery("DELETE FROM mcu_paket_list_firm WHERE mplfid = ".$mplfid);
                        
      /*-----------------DEBUG-----------------*/
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die('DEBUG');
      }
      /*-----------------DEBUG-----------------*/
      
      if($ok)
      {
        $base->db->CommitTrans();   
        $error_msg = 'Data telah dihapus.';
      }
      else
      {
        $base->db->rollBackTrans();   
        $error_msg = 'Data GAGAL dihapus.';
      }
      
      die("<script> alert('".$error_msg."'); window.location.replace('?mod=mcu1&cmd=mcu_paket_penjamin&mpid=".$mpid."'); </script>");
  }/*}}}*/

  function sub_mcu_updol_module($base)/*{{{*/
  {
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_mcu_module.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'MOD' => $this->get_var('mod','','txt'),
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MCU MODULE")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_module&".MYSID."');
                </script>");
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $rs_master = $base->dbquery("SELECT * FROM mcu_module WHERE 1=2");

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              //$this->myprint_r($myrow);

              $record = array();

              $record['mmid'] = $myrow[1];

              // kalau kosong generate kode baru, insert
              if($record['mmid']=='') // insert
              {
                $insert='t';
              }
              else
              {
                // cek apakah kode barang sudah ada
                $cek_kode = $base->dbGetOne("SELECT mmid FROM mcu_module WHERE mmid = '".$record['mmid']."'");

                if($cek_kode=='') // kode tidak ditemukan ,  insert 
                  $insert = 't';
                else // kode ditemukan ,  edit
                  $insert = 'f';
              }

              if($myrow[2]=="") $error_msg .= "Kolom Nama Module masih kosong (CELL: B".$myidx.") <br>";
              $record['module_name']  = $myrow[2];

              // jika mmid kosong (tambah baru)
              if($record['mmid']=='')
              {
                $cek_mmid = $base->dbGetone("SELECT mmid FROM mcu_module WHERE LOWER(module_name) = '".strtolower($record['module_name'])."'");
                if($cek_mmid!='')
                  $error_msg .= "Sudah ada module dengan nama yang sama '".$record['module_name']."' (CELL: B".$myidx.") <br>";
              }

              if($myrow[3]=="") $error_msg .= "Kolom Kode Kategori masih kosong (CELL: C".$myidx.") <br>";
              $record['kategori_master'] = $myrow[3];
              
              if($record['kategori_master']=="2") $myrow[4] = 0; // jika alat maka 0
              if($record['kategori_master']=="3" && ($myrow[4]=="0" || $myrow[4]=="")) $error_msg .= "jika kategori adalah Biaya Tindakan maka kolom Departemen tidak boleh kosong (CELL: D".$myidx.") <br>";
              $record['did']  = $myrow[4];

              if($myrow[5]=="") $error_msg .= "Kolom Id Peralatan/Tindakan masih kosong (CELL: E".$myidx.") <br>";
              $record['id_master']    = $myrow[5];

              if($myrow[6]=="") $error_msg .= "Kolom Tipe Dokter masih kosong (CELL: F".$myidx.") <br>";
              $record['ttid']    = $myrow[6];

              // cek tarif
              if($record['kategori_master'] == 2)
                $sql_tarif = "SELECT cost_dr, sales_rs, (cost_dr + sales_rs) as tarif
                              FROM equipment_tarif 
                              WHERE eqid = ".$record['id_master']." AND fgid = 1 AND hcid = 0 AND periode_start <= now() AND is_active ='t'AND (cost_dr + sales_rs) > 0 
                              ORDER BY periode_start DESC LIMIT 1";
              if($record['kategori_master'] == 3)
                $sql_tarif = "SELECT cost_dr, sales_rs, (cost_dr + sales_rs) as tarif
                              FROM poly_tdk_tarif 
                              WHERE ptiid = ".$record['id_master']." AND fgid = 1 AND ttid = ".$record['ttid']." AND hcid = 0 AND periode_start <= now() AND is_active ='t'AND (cost_dr + sales_rs) > 0 
                              ORDER BY periode_start DESC LIMIT 1";
              $rs_tarif = $base->dbQuery($sql_tarif);
              $record['cost_dr']  = $rs_tarif->fields['cost_dr'];
              $record['sales_rs'] = $rs_tarif->fields['sales_rs'];
              $record['tarif']    = $rs_tarif->fields['tarif'];

              if($record['tarif']=='' || $record['tarif'] == 0) $error_msg .= "Belum ada Tarif untuk module ".$myrow[2]." (BARIS : ".$myidx.") <br>";                

              if($myrow[7]=="") $myrow[7] = 't';
              $record['is_need_doctor']    = $myrow[7];

              if($myrow[8]=="") $myrow[8] = 0;
              $record['urutan']    = $myrow[8];

              $record['mstid']      = $myrow[9];
              $record['keterangan'] = $myrow[10];
              //$this->myprint_r($record);

              if($insert=='t')  // insert
              {
                $record['mmid'] = $base->dbgetone("SELECT MAX(mmid) + 1 FROM mcu_module");
                $sqli = $base->db->getInsertSql($rs_master, $record);
              }
              else  // update
              {
                $sql = "SELECT * FROM mcu_module WHERE mmid = '".$record['mmid']."'";
                $rs_update  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs_update, $record);
              }

              if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
              {
                if($sqli!='')
                  $ok = $base->dbquery($sqli);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_module&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_module&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_mcu_module.xls");
        
        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // ambil data nya
        $sql = "SELECT a.* 
                FROM mcu_module a
                WHERE mmid > 0 
                      ".$sql_filter."
                ORDER BY module_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mmid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['module_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['kategori_master']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['did']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['id_master']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['ttid']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['is_need_doctor']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['urutan']);
          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $rs->fields['mstid']);
          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $rs->fields['keterangan']);

          $myidx++;
          $rs->movenext();
        }

        // atur lebar kolom
        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        }
        //END - ambil data nya

        //PERALATAN
        $objPHPExcel->setActiveSheetIndex(2);
        
        $sql = "SELECT * FROM equipment ORDER BY shortname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['eqid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['shortname']);
          $myidx++;
          $rs->movenext();
        }
        //END - PERALATAN 

        //TINDAKAN 
        $objPHPExcel->setActiveSheetIndex(3);
        
        $sql = "SELECT d.did,  d.name_formal, a.ptiid, a.tdkname
                FROM poly_tdk_list a 
                      JOIN poly_tdk_list_sub b ON a.ptiid = b.ptiid
                      JOIN poly_tdk_sub c ON b.ptsid = c.ptsid
                      JOIN department d ON c.did = d.did
                ORDER BY d.name_formal, a.tdkname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['did'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['name_formal']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("C".$myidx, $rs->fields['ptiid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['tdkname']);
          $myidx++;
          $rs->movenext();
        }
        //END - TINDAKAN

        //TIPE TARIF DOKTER 
        $objPHPExcel->setActiveSheetIndex(4);
        
        $sql = "SELECT * FROM tariff_type ORDER BY ttid";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['ttid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['ttname']);
          $myidx++;
          $rs->movenext();
        }
        //END - TIPE TARIF DOKTER

        //TEMPLATE HASIL
        $objPHPExcel->setActiveSheetIndex(5);
        
        $sql = "SELECT * FROM mcu_setup_template ORDER BY title";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mstid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['title']);
          $myidx++;
          $rs->movenext();
        }
        //END - TEMPLATE HASIL

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_mcu_module.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;    
  }/*}}}*/

  function sub_mcu_updol_paket($base)/*{{{*/
  {
      // $base->db->debug = true;

      $tpl = $base->_get_tpl('updol_mcu_paket.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'MOD' => $this->get_var('mod','','txt'),
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MCU PAKET")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket&".MYSID."');
                </script>");
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $rs_master = $base->dbquery("SELECT * FROM mcu_paket WHERE 1=2");

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              // $this->myprint_r($myrow);

              $record = array();

              $record['mpid'] = $myrow[1];

              // kalau kosong generate kode baru, insert
              if($record['mpid']=='') // insert
              {
                $insert='t';
              }
              else
              {
                // cek apakah kode barang sudah ada
                $cek_kode = $base->dbGetOne("SELECT mpid FROM mcu_paket WHERE mpid = '".$record['mpid']."'");

                if($cek_kode=='') // kode tidak ditemukan ,  insert 
                  $insert = 't';
                else // kode ditemukan ,  edit
                  $insert = 'f';
              }

              if($myrow[2]=="") $error_msg .= "Kolom Nama Paket masih kosong (CELL: B".$myidx.") <br>";
              $record['paket_name']  = $myrow[2];

              // jika mpid kosong (tambah baru)
              if($record['mpid']=='')
              {
                $cek_mpid = $base->dbGetone("SELECT mpid FROM mcu_paket WHERE LOWER(paket_name) = '".strtolower($record['paket_name'])."'");
                if($cek_mpid!='')
                  $error_msg .= "Sudah ada paket dengan nama yang sama '".$record['paket_name']."' (CELL: B".$myidx.") <br>";
              }

              $record['id_group'] = $myrow[3];
              
              $coa_income_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_income_mcu'");
              if($myrow[4]=="") $myrow[4] = $coa_income_mcu;
              $coaid_sales = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode = '".$myrow[4]."'");
              if($coaid_sales=="") $error_msg .= "COA Pendapatan tidak ditemukan (CELL: D".$myidx.") (Jika kosong cek default di Control Panel)<br>";
              $record['coaid']  = $coaid_sales;

              $coa_cost_mcu = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coa_cost_mcu'");
              if($myrow[5]=="") $myrow[5] = $coa_cost_mcu;
              $coaid_cost = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode = '".$myrow[5]."'");
              if($coaid_cost=="") $error_msg .= "COA Beban tidak ditemukan (CELL: E".$myidx.") (Jika kosong cek default di Control Panel)<br>";
              $record['coaid_cost']    = $coaid_cost;

              if($myrow[6]=="") $error_msg .= "Kolom Berlaku Dari masih kosong (CELL: F".$myidx.") <br>";
              $tmptgl = explode("|", $myrow[6]);
              //$this->myprint_r($tmptgl);
              $myrow[6] = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];
              $record['period_from']    = $myrow[6];

              if($myrow[7]=="") $error_msg .= "Kolom Berlaku Sampai masih kosong (CELL: G".$myidx.") <br>";
              $tmptgl = explode("|", $myrow[7]);
              $myrow[7] = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];
              $record['period_to']    = $myrow[7];

              if($myrow[8]=="") $myrow[8] = 't';
              $record['is_active']    = $myrow[8];

              //$this->myprint_r($record);

              if($insert=='t')  // insert
              {
                if($record['mpid']=='')
                  $record['mpid'] = $base->dbgetone("SELECT MAX(mpid) + 1 FROM mcu_paket");

                $sqli = $base->db->getInsertSql($rs_master, $record);
              }
              else  // update
              {
                $sql = "SELECT * FROM mcu_paket WHERE mpid = '".$record['mpid']."'";
                $rs_update  = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSql($rs_update, $record);
              }

              if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
              {
                if($sqli!='')
                  $ok = $base->dbquery($sqli);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_mcu_paket.xls");
        
        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // tambahkan keterangan default coaid dan coaid cost
        $coa_income_mcu = $base->dbGetOne("SELECT b.coacode FROM configs_rs a, gl_coa b WHERE a.data::integer = b.coaid AND a.confname = 'coa_income_mcu'");
        $coa_cost_mcu = $base->dbGetOne("SELECT b.coacode FROM configs_rs a, gl_coa b WHERE a.data::integer = b.coaid AND a.confname = 'coa_cost_mcu'");

        if($coa_income_mcu=='') $coa_income_mcu = 'Belum diset di Control Panel';
        if($coa_cost_mcu=='') $coa_cost_mcu = 'Belum diset di Control Panel';

        $objPHPExcel->getActiveSheet()->setCellValue("D3", '* default : '.$coa_income_mcu);
        $objPHPExcel->getActiveSheet()->setCellValue("E3", '* default : '.$coa_cost_mcu);

        // ambil data nya
        $sql = "SELECT a.* 
                      , to_char(period_from, 'DD|MM|YYYY') as period_from_txt
                      , to_char(period_to, 'DD|MM|YYYY') as period_to_txt
                      , b.coacode as coacode_sales, c.coacode as coacode_cost
                FROM mcu_paket a
                     LEFT JOIN gl_coa b ON a.coaid = b.coaid
                     LEFT JOIN gl_coa c ON a.coaid_cost = c.coaid
                WHERE 1=1
                      ".$sql_filter."
                ORDER BY paket_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mpid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['paket_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['id_group']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['coacode_sales']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['coacode_cost']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['period_from_txt']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['period_to_txt']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['is_active']);

          $myidx++;
          $rs->movenext();
        }

        // atur lebar kolom
        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
        }
        //END -  ambil data nya

        //GROUP
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT * FROM insurance_firm_group WHERE jenis_group = 2 ORDER BY group_firm";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['ifirmg_id'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['group_firm']);
          $myidx++;
          $rs->movenext();
        }
        //END - GROUP 

        //COA 
        $objPHPExcel->setActiveSheetIndex(2);
        
        $sql = "SELECT coacode, coaname
                FROM gl_coa
                WHERE coatid IN (4,5) AND allow_post IS TRUE
                ORDER BY coacode";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['coacode'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['coaname']);
          $myidx++;
          $rs->movenext();
        }
        //END - COA

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_mcu_paket.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;    
  }/*}}}*/

  function sub_mcu_updol_paket_detail($base)/*{{{*/
  {
      $tpl = $base->_get_tpl('updol_mcu_paket_detail.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'MOD' => $this->get_var('mod','','txt'),
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        // $base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MCU PAKET DETAIL")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_detail&".MYSID."');
                </script>");
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $rs_paket_d = $base->dbquery("SELECT * FROM mcu_paket_d WHERE 1=2");
        $rs_paket_list = $base->dbquery("SELECT * FROM mcu_paket_list WHERE 1=2");

        $mcu_paket_d_array = array();
        $mcu_paket_list_array = array();
        $mcu_paket_tarif_array = array();

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              //$this->myprint_r($myrow);

              $record = array();
              $record2 = array();

              if($myrow[1]=="")
              {
               $error_msg .= "Kolom ID masih kosong (CELL: A".$myidx.") <br>";
              }
              else
              {
                $record['mpid'] = $myrow[1];
                // cek apakah sudah ada paket atau belum
                $sqlcek = $base->dbgetone("SELECT mpid FROM mcu_paket WHERE mpid = ".$record['mpid']);
                if($sqlcek=='')
                {
                 $error_msg .= "Paket dengan ID = ".$record['mpid']." tidak ditemukan (CELL: A".$myidx.") <br>";
                }
                else
                {
                  // cek apakah sudah dipakai atau belum, tidak boleh berubah kalau sudah pernah di pakai
                  $ada_pakai = $base->dbgetone("SELECT COUNT(mpaid) FROM mcu_pasien WHERE mpid = ".$record['mpid']);
                  if($ada_pakai==0)
                    $ada_pakai  = $base->dbgetone("SELECT COUNT(mpapid) FROM mcu_pasien_perusahaan WHERE mpid = ".$record['mpid']);

                  if($myrow[3]=="") 
                  {
                    $error_msg .= "Kolom MMID masih kosong (CELL: C".$myidx.") <br>";
                  }
                  else
                  {
                    // untuk modul
                    $record['mmid'] = $myrow[3];

                    if($record['mmid'] > 0)
                    {
                      // cek apakah id nya ada atau ngga
                      $cekidkey = $base->dbgetone("SELECT COUNT(mmid) FROM mcu_module WHERE mmid = ".$record['mmid']);
                      if($cekidkey == 0) $error_msg .= "ID MODULE tidak ditemukan di master data MCU MODULE (ID : ".$record['mmid'].", CELL : C".$myidx.") <br>";

                      $record['cost_dr'] = $myrow[7];
                      $record['sales_rs'] = $myrow[8];
                      // $record['tarif'] = $myrow[7] + $myrow[8];
                      $record['tarif'] = $myrow[7] + $myrow[8] + $myrow[9]; // ADD cost_jp ihsan
                      $record['cost_jp'] = $myrow[9];
                      $record['kso'] = $myrow[10];
                      $record['keterangan'] = $myrow[11];
                    }
                    else
                    {
                      $record['cost_dr'] = 0;
                      $record['sales_rs'] = 0;
                      $record['tarif'] = 0;
                      $record['cost_jp'] = 0;
                      $record['kso'] = 0;      
                      $record['keterangan'] = '';                
                    }

                    $mcu_paket_tarif_array[$record['mpid']] += $record['tarif'];

                    // cek apakah sudah ada modul atau belum
                    $sqlcekmpdid = $base->dbgetone("SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$record['mpid']." AND mmid = ".$record['mmid']);
                    if($sqlcekmpdid=='') // insert
                    {
                      $my_mpdid = $base->dbgetone("SELECT nextval('mcu_paket_d_mpdid_seq')");
                      $record['mpdid'] = $my_mpdid;

                      if($ada_pakai>0)
                        $error_msg .= "Paket sudah pernah digunakan. Paket Detail tidak boleh ditambah (PAKET ID : ".$record['mpid'].", BARIS : ".$myidx.") (_d) <br>";
                      else
                        $sqli = $base->db->getInsertSql($rs_paket_d, $record);
                    }
                    else // update
                    {
                      $my_mpdid = $sqlcekmpdid;
                      $rs_paket_d_update = $base->dbquery("SELECT * FROM mcu_paket_d WHERE mpdid = ".$sqlcekmpdid);

                      if($ada_pakai>0)
                      {
                        if($rs_paket_d_update->fields['cost_dr']!=$record['cost_dr'] || $rs_paket_d_update->fields['sales_rs']!=$record['sales_rs'])
                          $error_msg .= "Paket sudah pernah digunakan. Paket Detail tidak boleh diubah (PAKET ID : ".$record['mpid'].", BARIS : ".$myidx.") (_d) <br>";
                      }
                      else
                        $sqli = $base->db->getupdateSql($rs_paket_d_update, $record);
                    }

                    $mcu_paket_d_array[$record['mpid']][$record['mmid']] = $record['mmid'];

                    if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
                    {
                      if($sqli!='')
                      {
                        $ok = $base->dbquery($sqli);
                      }
                    }

                    // untuk detail module lab dan rad
                    if($record['mmid'] < 0)
                    {
                      if($myrow[5]=="") 
                      {
                        $error_msg .= "Kolom ID LAB/RAD masih kosong (CELL: E".$myidx.") <br>";
                      }
                      else
                      {
                        $record2['mpdid'] = $my_mpdid;
                        $record2['cost_dr'] = $myrow[7];
                        $record2['sales_rs'] = $myrow[8];
                        // $record2['tarif'] = $myrow[7] + $myrow[8];
												$record2['tarif'] = $myrow[7] + $myrow[8] + $myrow[9]; // ADD cost_jp ihsan
                        $record2['cost_jp'] = $myrow[9];
                        $record2['kso'] = $myrow[10];
                        $record2['keterangan'] = $myrow[11];  
                        $record2['modify_id'] = $this->S['userdata']->pid;  
                        $record2['modify_time'] = 'now()';  

                        $mcu_paket_tarif_array[$record['mpid']] += $record2['tarif'];

                        if($record['mmid'] == -1) // lab
                        {
                          $record2['lpid'] = $myrow[5];

                          // cek apakah id nya ada atau ngga
                          $cekidkey = $base->dbgetone("SELECT COUNT(lpid) FROM laboratory_param WHERE lpid = ".$record2['lpid']);
                          if($cekidkey == 0) $error_msg .= "ID LAB tidak ditemukan di master data LABORATORIUM (ID : ".$record2['lpid'].", CELL : E".$myidx.") <br>";

                          $sql_filter_list = " AND lpid = ".$record2['lpid'];

                          $mcu_paket_list_array[$record['mpid']]['lab'][$my_mpdid][] = $record2['lpid'];
                        }
                        elseif($record['mmid'] == -2) // rad
                        {
                          $record2['rsid'] = $myrow[5];

                          // cek apakah id nya ada atau ngga
                          $cekidkey = $base->dbgetone("SELECT COUNT(rsid) FROM radiologi_setup WHERE rsid = ".$record2['rsid']);
                          if($cekidkey == 0) $error_msg .= "ID RAD tidak ditemukan di master data RADIOLOGI (ID : ".$record2['rsid'].", CELL : E".$myidx.") <br>";

                          $sql_filter_list = " AND rsid = ".$record2['rsid'];
                          $mcu_paket_list_array[$record['mpid']]['rad'][$my_mpdid][] = $record2['rsid'];
                        }

                        $cekmplid = $base->dbgetone("SELECT mplid FROM mcu_paket_list WHERE mpdid = ".$my_mpdid." ".$sql_filter_list);

                        if($cekmplid=='') // insert
                        {
                          $record2['create_id'] = $this->S['userdata']->pid;  
                          $record2['create_time'] = 'now()';  

                          if($ada_pakai>0)
                            $error_msg .= "Paket sudah pernah digunakan. Paket Detail tidak boleh ditambah (ID : ".$record['mpid'].", BARIS : ".$myidx.") (_d) <br>";
                          else
                            $sqli = $base->db->getInsertSql($rs_paket_list, $record2);
                        }
                        else // update
                        {
                          $rs_paket_list_update = $base->dbquery("SELECT * FROM mcu_paket_list WHERE mplid = ".$cekmplid);
                          if($ada_pakai>0)
                          {
                            if($rs_paket_list_update->fields['cost_dr']!=$record2['cost_dr'] || $rs_paket_list_update->fields['sales_rs']!=$record2['sales_rs'])
                              $error_msg .= "Paket sudah pernah digunakan. Paket Detail tidak boleh diubah (PAKET ID : ".$record['mpid'].", BARIS : ".$myidx.") (_d) <br>";
                          }
                          else
                            $sqli = $base->db->getupdateSql($rs_paket_list_update, $record2);                             
                        }

                        if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
                        {
                          if($sqli!='')
                          {
                            if($ada_pakai>0)
                              $error_msg .= "Paket sudah pernah digunakan. Paket Detail tidak boleh berubah (PAKET ID : ".$record['mpid'].", BARIS : ".$myidx.") (_list)<br>";
                            else
                              $ok = $base->dbquery($sqli);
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

        // hapus detail yang sudah tidak ada        
        if($ok)
        {
          //$this->my_print_r($mcu_paket_d_array);
          // hapus modul yang sudah tidak ada di excel
          if(!empty($mcu_paket_d_array))
          {
            foreach($mcu_paket_d_array as $mpid => $list_mmid)
            {
              if(!empty($list_mmid))
              {
                // kalau ada yg di hapus, cek apakah paket sudah pernah dipakai, gagal hapus kalau sudah pernah dipakai
                $ada_hapus = $base->dbgetone("SELECT COUNT(mpdid) FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid NOT IN (".implode(",",$list_mmid).")");
                if($ada_hapus > 0) 
                {
                  $ada_pakai = $base->dbgetone("SELECT COUNT(mpaid) FROM mcu_pasien WHERE mpid = ".$mpid);
                  if($ada_pakai==0)
                    $ada_pakai  = $base->dbgetone("SELECT COUNT(mpapid) FROM mcu_pasien_perusahaan WHERE mpid = ".$mpid);

                  if($ada_pakai>0)
                  {
                    $list_modul_yg_hilang = $base->dbgetone("SELECT array(
                                                                  SELECT b.module_name 
                                                                  FROM mcu_paket_d a
                                                                        JOIN mcu_module b ON a.mmid = b.mmid
                                                                  WHERE a.mpid = ".$mpid." AND a.mmid NOT IN (".implode(",",$list_mmid)."))");
                    $list_modul_yg_hilang = str_replace("{", "", $list_modul_yg_hilang);
                    $list_modul_yg_hilang = str_replace("}", ",", $list_modul_yg_hilang);
                    $list_modul_yg_hilang = str_replace('"', " ", $list_modul_yg_hilang);
                    $error_msg .= "Gagal hapus module karena MCU sudah pernah digunakan (* Module yang tidak ada di excel : ".$list_modul_yg_hilang.") (PAKET ID: ".$mpid.") <br>";
                  }
                  else
                    $ok = $base->dbquery("DELETE FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid NOT IN (".implode(",",$list_mmid).")");
                }
              }
            }
          }

          //$this->my_print_r($mcu_paket_list_array);
          // hapus detail lab/rad yang sudah tidak ada di excel
          if(!empty($mcu_paket_list_array))
          {
            foreach($mcu_paket_list_array as $mpid => $list_detail)
            {
              //$this->my_print_r($list_detail);

              if(empty($list_detail['lab'])) // kalau lab kosong, hapus semua detail lab
                $ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE lpid IS NOT NULL AND mpdid = (SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = -1)");
              else
              {
                foreach ($list_detail['lab'] as $mpdid => $list_lab) 
                {
                  // kalau ada yg di hapus, cek apakah paket sudah pernah dipakai, gagal hapus kalau sudah pernah dipakai
                  $ada_hapus = $base->dbgetone("SELECT COUNT(mplid) FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid IS NOT NULL AND lpid NOT IN (".implode(",",$list_lab).")");   
                  if($ada_hapus > 0) 
                  {
                    $ada_pakai = $base->dbgetone("SELECT COUNT(mpaid) FROM mcu_pasien WHERE mpid = ".$mpid);
                    if($ada_pakai==0)
                      $ada_pakai  = $base->dbgetone("SELECT COUNT(mpapid) FROM mcu_pasien_perusahaan WHERE mpid = ".$mpid);

                    if($ada_pakai>0)
                    {
                      $list_lab_yg_hilang = $base->dbgetone("SELECT array(
                                                                    SELECT b.lpname
                                                                    FROM mcu_paket_list a
                                                                         LEFT JOIN laboratory_param b ON a.lpid = b.lpid
                                                                    WHERE a.mpdid = ".$mpdid." AND a.lpid IS NOT NULL AND a.lpid NOT IN (".implode(",",$list_lab).")
                                                                  )");
                      $list_lab_yg_hilang = str_replace("{", "", $list_lab_yg_hilang);
                      $list_lab_yg_hilang = str_replace("}", ",", $list_lab_yg_hilang);
                      $list_lab_yg_hilang = str_replace('"', " ", $list_lab_yg_hilang);

                      $error_msg .= "Gagal hapus detail Lab karena MCU sudah pernah digunakan (* Lab yang tidak ada di excel : ".$list_lab_yg_hilang.") (PAKET ID: ".$mpid.") <br>";
                    }
                    else
                      $ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND lpid IS NOT NULL AND lpid NOT IN (".implode(",",$list_lab).")"); 
                  }                     
                }            
              }

              if(empty($list_detail['rad'])) // kalau rad kosong, hapus semua detail lab
                $ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE rsid IS NOT NULL AND mpdid = (SELECT mpdid FROM mcu_paket_d WHERE mpid = ".$mpid." AND mmid = -2)");
              else
              {
                foreach ($list_detail['rad'] as $mpdid => $list_rad) 
                {
                  // kalau ada yg di hapus, cek apakah paket sudah pernah dipakai, gagal hapus kalau sudah pernah dipakai
                  $ada_hapus = $base->dbgetone("SELECT COUNT(mplid) FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND rsid IS NOT NULL AND rsid NOT IN (".implode(",",$list_rad).")");    
                  if($ada_hapus > 0) 
                  {
                    $ada_pakai = $base->dbgetone("SELECT COUNT(mpaid) FROM mcu_pasien WHERE mpid = ".$mpid);
                    if($ada_pakai==0)
                      $ada_pakai  = $base->dbgetone("SELECT COUNT(mpapid) FROM mcu_pasien_perusahaan WHERE mpid = ".$mpid);

                    if($ada_pakai>0)
                    {

                      $list_rad_yg_hilang = $base->dbgetone("SELECT array(
                                                                    SELECT b.jenis_periksa
                                                                    FROM mcu_paket_list a
                                                                        LEFT JOIN radiologi_setup b ON a.rsid = b.rsid
                                                                    WHERE a.mpdid = ".$mpdid." AND a.rsid IS NOT NULL AND a.rsid NOT IN (".implode(",",$list_rad).")
                                                                  )");
                      $list_rad_yg_hilang = str_replace("{", "", $list_rad_yg_hilang);
                      $list_rad_yg_hilang = str_replace("}", ",", $list_rad_yg_hilang);
                      $list_rad_yg_hilang = str_replace('"', " ", $list_rad_yg_hilang);

                      $error_msg .= "Gagal hapus detail Rad karena MCU sudah pernah digunakan (* Rad yang tidak ada di excel : ".$list_rad_yg_hilang.") (PAKET ID: ".$mpid.") <br>";
                    }
                    else
                      $ok = $base->dbquery("DELETE FROM mcu_paket_list WHERE mpdid = ".$mpdid." AND rsid IS NOT NULL AND rsid NOT IN (".implode(",",$list_rad).")");    
                  }
                }            
              }

            }
          }
        }

        // update tarif
        if($ok)
        {
          if(!empty($mcu_paket_tarif_array))
          {
            $record3 = array();
            $rs_paket_tarif = $base->dbquery("SELECT * FROM mcu_paket_tarif WHERE 1=2");

            //$this->my_print_r($mcu_paket_tarif_array);

						$fgid_array = $base->dbGetOne("SELECT string_agg(fgid::varchar, ',') FROM firm_group");
						$fgid_array = explode(',', $fgid_array);

            foreach ($mcu_paket_tarif_array as $mympid => $tarif) 
            {
							foreach ($fgid_array as $fgid) {
								$record3['mpid'] = $mympid;
								$record3['fgid'] = $fgid;
								$record3['tarif'] = $tarif;

								$cekmptid = $base->dbGetone("SELECT mptid FROM mcu_paket_tarif WHERE fgid = {$fgid} AND mpid =".$mympid);
								if($cekmptid=='') // insert
								{
									$sqli = $base->db->getInsertSql($rs_paket_tarif, $record3);
								}
								else // update
								{
									$rs_paket_tarif_update = $base->dbquery("SELECT * FROM mcu_paket_tarif WHERE mptid = ".$cekmptid);
									$sqli = $base->db->getupdateSql($rs_paket_tarif_update, $record3);
								}

								if($ok) // jika ok
								{
									if($sqli!='')
										$ok = $base->dbquery($sqli);
								}
							}
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_detail&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_detail&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_mcu_paket_detail.xls");
        
        $periode_id = $base->dbgetone("SELECT periode_id FROM periode_tarif WHERE periode_start < NOW() LIMIT 1");

        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // ambil data nya
        $sql = "SELECT a.*, f.mmid, f.module_name, 
                      COALESCE(c.lpid, c.rsid) as id_labrad, COALESCE(d.lpname, e.jenis_periksa) as nama_tdk,
                      (CASE WHEN b.mmid > 0 THEN b.cost_dr ELSE c.cost_dr END) as jasa_dr, (CASE WHEN b.mmid > 0 THEN b.sales_rs ELSE c.sales_rs END) as jasa_rs,
                      (CASE WHEN b.mmid > 0 THEN NULL ELSE c.kso END) as kso, (CASE WHEN b.mmid > 0 THEN b.keterangan ELSE c.keterangan END) as ket
											, (CASE WHEN b.mmid > 0 THEN b.cost_jp ELSE c.cost_jp END) as cost_jp
                FROM mcu_paket a
                      LEFT JOIN mcu_paket_d b ON a.mpid = b.mpid
                      LEFT JOIN mcu_module f ON b.mmid = f.mmid
                      LEFT JOIN mcu_paket_list c ON b.mpdid = c.mpdid
                      LEFT JOIN laboratory_param d ON c.lpid = d.lpid
                      LEFT JOIN radiologi_setup e ON c.rsid = e.rsid
                WHERE a.is_active IS TRUE
                      ".$sql_filter."
                ORDER BY a.paket_name, (CASE WHEN b.mmid > 0 THEN f.urutan ELSE (b.mmid * -1) + 99999 END), c.mplid";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValue("A".$myidx, $rs->fields['mpid']);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['paket_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['mmid']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['module_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("E".$myidx, $rs->fields['id_labrad']);
          $objPHPExcel->getActiveSheet()->setCellValue("F".$myidx, $rs->fields['nama_tdk']);
          $objPHPExcel->getActiveSheet()->setCellValue("G".$myidx, $rs->fields['jasa_dr']);
          $objPHPExcel->getActiveSheet()->setCellValue("H".$myidx, $rs->fields['jasa_rs']);
          $objPHPExcel->getActiveSheet()->setCellValue("I".$myidx, $rs->fields['cost_jp']);
          $objPHPExcel->getActiveSheet()->setCellValue("J".$myidx, $rs->fields['kso']);
          $objPHPExcel->getActiveSheet()->setCellValue("K".$myidx, $rs->fields['ket']);

          $myidx++;
          $rs->movenext();
        }

        // atur lebar kolom
        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true);
        }
        //END -  ambil data nya

        //PAKET
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT * FROM mcu_paket
                WHERE is_active IS TRUE 
                ORDER BY paket_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mpid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['paket_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['is_active']);
          $myidx++;
          $rs->movenext();
        }
        //END - PAKET 

        //MODULE 
        $objPHPExcel->setActiveSheetIndex(2);
        
        $sql = "SELECT * FROM mcu_module ORDER BY (CASE WHEN mmid > 0 THEN urutan ELSE (mmid * -1) + 99999 END), module_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mmid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['module_name']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['cost_dr']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['sales_rs']);
          $myidx++;
          $rs->movenext();
        }
        //END - MODULE

        //LAB 
        $objPHPExcel->setActiveSheetIndex(3);
        
        $sql = "SELECT a.*,  b.cost_dr, b.sales_rs
                FROM laboratory_param a 
                      LEFT JOIN laboratory_tarif b ON a.lpid = b.lpid AND b.periode_id = $periode_id AND b.hcid = 0 AND b.fgid = 1
                WHERE a.is_active IS TRUE AND a.is_test IS TRUE
                ORDER BY a.lpname";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['lpid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['lpname']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['cost_dr']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['sales_rs']);
          $myidx++;
          $rs->movenext();
        }
        //END - LAB

        //RAD 
        $objPHPExcel->setActiveSheetIndex(4);
        
        $sql = "SELECT a.*,  b.cost_dr, b.sales_rs
                FROM radiologi_setup a 
                      LEFT JOIN radiologi_tarif b ON a.rsid = b.rsid AND b.periode_id = $periode_id AND b.hcid = 0 AND b.fgid = 1
                WHERE a.is_active IS TRUE
                ORDER BY a.jenis_periksa";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['rsid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['jenis_periksa']);
          $objPHPExcel->getActiveSheet()->setCellValue("C".$myidx, $rs->fields['cost_dr']);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['sales_rs']);
          $myidx++;
          $rs->movenext();
        }
        //END - RAD

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_mcu_paket_detail.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;    
  }/*}}}*/

  function sub_mcu_updol_paket_penjamin($base)/*{{{*/
  {
      //$base->db->debug = true;

      $tpl = $base->_get_tpl('updol_mcu_paket_penjamin.html');

      $myact = $this->get_var('act','','txt');
      $with_data = $this->get_var('with_data','','txt');

      $tpl->assign(array(
        'MOD' => $this->get_var('mod','','txt'),
        'SID' => MYSID
      ));

      if($myact=='upload')
      {
        //$base->db->debug = true;

        loadClass('Spreadsheet_Excel_Reader');
        $xls = new Spreadsheet_Excel_Reader;
            
        $xls->read($_FILES['file']['tmp_name']);
        $data = $xls->sheets[0]['cells'];

        //$this->myprint_r($data);

        // cek apakah judul data yang diinput adalah benar
        $title = $data[2][1];

        if($title != "UPLOAD DOWNLOAD MCU PAKET PENJAMIN")
        {
          die("<script>
                  alert('Wrong File');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_penjamin&".MYSID."');
                </script>");
        }

        $base->db->beginTrans();
        $ok = true;
        $error_msg = "";

        $rs_master = $base->dbquery("SELECT * FROM mcu_paket_list_firm WHERE 1=2");

        // data dimulai dari row ke 5      
        if(!empty($data))
        {
          foreach($data as $myidx => $myrow)
          {
            if($myidx >= 5)
            {
              //$this->myprint_r($myrow);

              $record = array();

              if($myrow[1]=="") $error_msg .= "Kolom ID Paket masih kosong (CELL: B".$myidx.") <br>";
              $record['mpid'] = $myrow[1];


              if($myrow[3]=="") $error_msg .= "Kolom FIRM ID masih kosong (CELL: B".$myidx.") <br>";
              $record['ifirm_id']  = $myrow[3];

              // cek sudah ada atau belum
              if($ok && $error_msg=='')
              {
                $cek_mplfid = $base->dbGetone("SELECT mplfid FROM mcu_paket_list_firm WHERE mpid = ".$record['mpid']." AND ifirm_id = ".$record['ifirm_id']." ");

                if($cek_mplfid=='')
                  $sqli = $base->db->getInsertSql($rs_master, $record);
              }

              if($ok && $error_msg=='') // jika ok dan tidak ada pesan error
              {
                if($sqli!='')
                  $ok = $base->dbquery($sqli);
              }
            }
          }
        }

        if($error_msg!='')
          $ok = false;

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
          $base->db->rollBackTrans();
          die('DEBUG : <br>'.$error_msg);
        }
        /*-----------------DEBUG-----------------*/
        
        if($ok)
        {
          $base->db->CommitTrans();   
          die("<script>
                  alert('Data telah disimpan.');
                  window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_penjamin&".MYSID."');
                </script>");
        }
        else
        {
          $base->db->rollBackTrans(); 
          die("Data gagal disimpan. <br>"
              .$error_msg.
              " <input type='button' name='Button' value='Kembali' onclick=\"window.location.replace('?mod=".$this->get_var('mod')."&cmd=mcu_updol_paket_penjamin&".MYSID."');\" >");
        }
      
      }
      elseif($myact=='download')
      {
        require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        $objReader = PHPExcel_IOFactory::createReader('Excel5');
        ob_end_clean();
        $objPHPExcel = $objReader->load("classes/modules/migrasi_import/excel/updol_mcu_paket_penjamin.xls");
        
        // MASTER DATA
        $objPHPExcel->setActiveSheetIndex(0);

        if($with_data=='false')
          $sql_filter = " AND 1=2 ";
        else
          $sql_filter = " AND 1=1 ";

        // ambil data nya
        $sql = "SELECT a.* 
                      , b.paket_name
                      , (CASE WHEN a.ifirm_id = -999 THEN 'ALL PENJAMIN'
                              WHEN a.ifirm_id = 0 THEN 'UMUM'
                              ELSE c.ifirm_name END) as nama_penjamin
                FROM mcu_paket_list_firm a
                     LEFT JOIN mcu_paket b ON a.mpid = b.mpid
                     LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
                WHERE 1=1
                      ".$sql_filter."
                ORDER BY paket_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mpid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['paket_name']);
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("C".$myidx, $rs->fields['ifirm_id'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("D".$myidx, $rs->fields['nama_penjamin']);

          $myidx++;
          $rs->movenext();
        }

        // atur lebar kolom
        if($with_data=='true')
        {
          $objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true);
          $objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true);
        }
        //END -  ambil data nya

        //PAKET
        $objPHPExcel->setActiveSheetIndex(1);
        
        $sql = "SELECT * FROM mcu_paket
                WHERE is_active IS TRUE 
                ORDER BY paket_name";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['mpid'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['paket_name']);
          $myidx++;
          $rs->movenext();
        }
        //END - PAKET 

        //PENJAMIN 
        $objPHPExcel->setActiveSheetIndex(2);
        
        $sql = "(SELECT 0 as ifirm_id, 'UMUM' as ifirm_name)
                UNION ALL
                (SELECT -999 as ifirm_id, 'ALL PENJAMIN' as ifirm_name)
                UNION ALL
                (SELECT a.ifirm_id , a.ifirm_name
                FROM insurance_firm a, firm_type b 
                WHERE a.ftid = b.ftid AND b.is_cc IS NOT TRUE 
                order by ifirm_name)";
        $rs = $base->dbquery($sql);

        $myidx = 5;
        while(!$rs->EOF)
        {
          $objPHPExcel->getActiveSheet()->setCellValueExplicit("A".$myidx, $rs->fields['ifirm_id'],  PHPExcel_Cell_DataType::TYPE_STRING);
          $objPHPExcel->getActiveSheet()->setCellValue("B".$myidx, $rs->fields['ifirm_name']);
          $myidx++;
          $rs->movenext();
        }
        //END - PENJAMIN

        // set sheet aktif yang pertama kali terbuka adalah sheet pertama
        $objPHPExcel->setActiveSheetIndex(0);
        
        // tutup 3 header dibawah jika tidak otomatis save as (download)
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="updol_mcu_paket_penjamin.xls"');
        header('Cache-Control: max-age=0');
        
        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel5');
        
        // simpan di server
        // $objWriter->save('upload_file/payment_ar/upload_payment_ar_result.xls');
        // langsung download di browser
        $objWriter->save('php://output');        
        
        exit;  
      }

      $this->tpl = $tpl;    
  }/*}}}*/

  function sub_save_status_dilakukan($base)
  {
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $req = $this->Q;
    // myprint_r($this->Q);
    $mpaid = $req['mpaid'];
    $base->db->BeginTrans();

    if ($req['is_done_riwayat'] != 't') $req['is_done_riwayat'] = 'f';
    if ($req['is_done_kesimpulan'] != 't') $req['is_done_kesimpulan'] = 'f';
    if ($req['is_done_other'] != 't') $req['is_done_other'] = 'f';
    $ok = $base->dbQuery("UPDATE mcu_pasien
      SET is_done_riwayat = '{$req['is_done_riwayat']}',
        is_done_kesimpulan = '{$req['is_done_kesimpulan']}',
        is_done_other = '{$req['is_done_other']}'
      WHERE mpaid = $mpaid");

    foreach($req['is_done'] AS $mcudid => $val) {
      if ($val != 't') $val = 'f';
      if (!$ok) break;
      $ok = $base->dbQuery("UPDATE mcu_dokter
        SET is_done = '$val'
        WHERE mcudid = $mcudid");
    }

    if ($base->db->debug) {
      die('D.E.B.U.G');
    }

    if (!$ok) {
      $base->db->RollbackTrans();
      die('<script>
        alert("Data gagal disimpan");
        window.opener.location.reload();
        window.close();
      </script>');
    } else {
      $base->db->CommitTrans();
      die('<script>
        alert("Data berhasil disimpan");
        window.opener.location.reload();
        window.close();
      </script>');
    }

    die();
  }

}	
?>
