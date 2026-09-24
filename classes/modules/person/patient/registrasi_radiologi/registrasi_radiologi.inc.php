<?php
/**
  * @author Jaya <jaya_wm@jtk.polban.ac.id>
  * update Shandy
  *last 24012004 13.00
	* Last edited by adit<a_d_i_t[at]yahoo[dot]com>
  * on Mon 08 March,2004 @ 14:20:00
  * @author Firman Wandayandi <firman@php.net>
  * update: Wed, Sep 29, 2004 15:53:09
*/
loadclass('dateparse');
class Registrasi_Radiologi extends Patient
{
  var $modname = 'Registrasi Radiologi';
	
  function registrasi_radiologi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_Radiologi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_radiologi: no submenu '$submenu' function");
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
    else return $this->sub_list_registrasi_radiologi($base);
  }/*}}}*/

  function sub_admit_radiologi($base)/*{{{*/
  {
	//$base->db->debug = true;
	
    //die();
	$pid = $this->get_var('pid');
	$is_perj = $this->get_var('is_perj');

    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

    $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");

	$set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

	if($set_mode == 't'){
		$tpl = $base->_get_tpl('patient_form_admit_radiologi.html');
	}else{
		$tpl = $base->_get_tpl('patient_form_admit_radiologi_ori.html');

	}
		$tpl->defineDynamicBlock('radio');

		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$is_perj), 'template');
    //medis menu
	if($pid==0)
	{
    		$tpl->assign(array(
								'MED_MENU' =>" ",
								'VDISP'    =>"none",
								'Ya'=>$base->getLang('ya'),

					     ));
	}
	else
	{
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
	}
    //edit icep 15-3-12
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

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_radiologi($base,$tpl);

    $d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

    $reload_str = "onChange=\"window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&tipe=4&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";


    $tgls = "<select name=\"d\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);

    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $dsid = $this->get_var('dsid');
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";
		//die($dsid.'');
		$select = ($dsid != '')?"":"selected";
		$strs .= "<option $select></option>\r\n";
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

    $jstr .= "</script>\r\n";


    $nourut = 1;
    if (($jml_antri == "?") && ($default_antrian != "?"))
    {
      $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
      $nourut = intval($default_antrian) + 1;
    }
    elseif ($jml_antri != "?")
    {
      $nourut = $jml_antri + 1;
      $jml_antri = "<strong>$jml_antri</strong> pasien";
    }

    if ($jml_antri == "?")
    {
      $jml_antri = '['.$base->getLang('jadwal tidak terdaftar').']';
    }

		// cek dokter
		$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

		if($doc_id=='')$doc_id =@intval($this->get_var('doctor_id'));
		if($dsid=='')$dsid = @intval($this->get_var('dsid'));
		if ($did =='')$did = @intval($this->get_var('did'));
		//die($dsid.'');

		//cek jadwal sebelumnya berdasarkan tanggal dan jam
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
							 where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m'
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
												 and (select EXTRACT(year from mulai))='$y'
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "".$base->getLang('Dokter sedang berhalangan')."": '';

		//dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs= $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'');

		$dok_backup = ($str_doc !='' )? 	"<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">".$base->getLang('Dokter Pengganti')."</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";
		//


	//icep 02012014
    $tester_id = $this->get_var('doctor_id');
    // Jika Dokter Belum Dipilih
    if (intval($tester_id) == 0) $tester_id = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_doc_rad'");

	$doctor_op = $this->get_var('doctor_op');
        $sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a
					 INNER JOIN emp b ON a.pid=b.pid
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f'
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad'
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$rs_dradop = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'id="doctor_id"');
		$DOC_OP = $rs_dradop->getMenu2('doctor_op',$doctor_op,true,false,0,'id="doctor_op"');
    $tpl->assign(array(
        'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
		'DID'=>$did,
        'VDOKTER' => $str,
        'SESI'    => $jstr . $strs,
        'NOURUT'    => $nourut,
		'SID' =>MYSID,
		'CEK_DOK'=>$str_doc,
		'DOC_CADANGAN'=>$dok_backup,
		'MM'=>$m,
		'DD'=>$d,
		'YY'=>$y,
		'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
		'DDSID'=>($this->get_var('dsid')=='')?$dsid:$this->get_var('dsid'),
		'DDID'=>$did,
		'Ya'	=>$base->getLang('ya'),
		'Ringkasan_Klinis'=>$base->getLang('Resume Klinis'),
		'Luar Brawijaya'=>$base->getLang('Luar R.S.'),
		'Inisiatif_Sendiri'=>$base->getLang('Inisiatif Sendiri'),
		'Set_Pemeriksaan_Radiologi'=>$base->getLang('Set Pemeriksaan Radiologi'),
		'Tidak'=>$base->getLang('Tidak'),
		'Permintaan_Test_Cito'=>$base->getLang('Permintaan Test Cito'),
        'VANTRI'  => $jml_antri,
	'CBDOKTER'	=> $DOC_LIST,
	'CBDOKTEROP'	=> $DOC_OP,

	// B : coding icep 15-3-12
     'VDISPH_NR'   => ($pid==0)?'':'none',
     'VMOBILE_NR'  => $this->get_var('mobile_nr'),
     'VPH_CODE'    => $this->get_var('ph_code'),
     'VPH_NR'      => $this->get_var('ph_nr'),

     'VKELURAHAN'      => $this->get_var('kelurahan'),
     'VKECAMATAN'      => $this->get_var('kecamatan'),
     'VKABUPATEN'      => $this->get_var('kabupaten'),
     'VPROVINSI'       => $this->get_var('province',strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"))),
     'VADDR_ZIP'       => $this->get_var('addr_zip'),

     'conf_lab'		=> $auto_confirm_lab,
	'VKAB'         => $this->get_var('kabupaten'),//add icep
     'VDISPKOTA'    => ($pid==0)?'':'none',//add icep
     // E : coding icep 15-3-12
     ));


    //list dokter radiologi
    $sql = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b, department c WHERE a.empid=b.empid AND b.did=c.did AND c.dept_code='rad'";
    $rs = $base->dbquery($sql);
    $tpl->assign('LSTDOKTER',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"'));
    //list dokter perujuk
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $tpl->Assign('RADIOLOGI',''.$base->getLang('Set Pemeriksaan Radiologi').'!');
		$sqlparam = "SELECT * FROM radiologi_setup ORDER BY rsid";
		$rsradio = $base->dbquery($sqlparam);
		$terisi = FALSE;
		$p = $_SESSION['radiologi'];
		$total = 0;
		while (!$rsradio->EOF) {
			$paramid = $p[$rsradio->fields['rsid']];
			if ($paramid)
			{
				$terisi = TRUE;
				$total+=$rsradio->fields['stdprice'];
				$tpl->AssignDynamic('radio',array(
												'VALUE_RADIO_ID' => $rsradio->fields['rsid'],
												'VALUE_RADIO' => $rsradio->fields['jenis_periksa']
									));
				$tpl->parseConcatDynamic('radio');
			}
			$rsradio->moveNext();
		}
		$tpl->assign('VTOTAL',$total);
		if (is_array($p))
		{
			$_SESSION['radiologi'] = '';
			unset($_SESSION['radiologi']);
		}
		if (!$terisi)
		{
			$tpl->assign('radio','');
		}

    // looping data tindakan radiologi
    $romid = $this->get_var('romid','', 'int');
   $peid = $this->get_var('peid', '', 'int');
    if ($romid == '') $romid = $peid;

    // BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
    $tpl->assign('VPERJ_ROMID', ($romid != '') ? $romid : '');
    // BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END

   if ($romid != '' ) {
    $data_rsid = $base->dbQuery("SELECT rsid FROM radiologi_order_perj WHERE romid = ".$romid);
    $add = '';
    while (!$data_rsid->EOF) {
      $rsid = $data_rsid->fields['rsid'];
      $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM radiologi_order_mst_perj WHERE romid = ". $romid );
      $fgid = $ifirm_id == '0' || $ifirm_id == null  ? '1' : $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = ".$ifirm_id);
      $sql ="SELECT a.rsid,a.jenis_periksa ,b.tarif_khusus
              FROM radiologi_setup a 
              LEFT JOIN radiologi_tarif b ON (b.rsid = a.rsid and  b.hcid=0 AND b.fgid={$fgid} and b.periode_start <= now() AND b.is_active = 't' AND b.tarif_khusus > 0 )
              WHERE 1=1 AND a.rsid={$rsid} AND a.is_active = 't'
              ORDER BY a.jenis_periksa";
      $data_param  = $base->dbQuery($sql);
      $add .= 'addItem(\''.$rsid.'\',\''.$data_param->fields["jenis_periksa"].'\',\''.$data_param->fields["tarif_khusus"].'\');';
      $data_rsid->moveNext();
    }
    $tpl->assign('additem',$add);
    // looping data tindakan radiologi
	
    } else {
            $tpl->assign('additem',$add);
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_admit_radiologi_17no2020($base)/*{{{*/
  {
    //die();
	$pid = $this->get_var('pid');
	$is_perj = $this->get_var('is_perj');
				
    if ($pid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $pid = @intval($pid);

    // cek blackist
    if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');

    $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");

    $tpl = $base->_get_tpl('patient_form_admit_radiologi.html');
		$tpl->defineDynamicBlock('radio');

		$tpl->assign('TIPE',$this->get_var('tipe'));
    $tpl->assign('ERR_MSG','');
    if ($this->page_msg != '')
    {
      $tpl->assign('ERR_MSG', $this->page_msg);
    }
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$is_perj), 'template');
    //medis menu
	if($pid==0)
	{
    		$tpl->assign(array(
								'MED_MENU' =>" ",
								'VDISP'    =>"none",
								'Ya'=>$base->getLang('ya'),
								
					     ));
	}
	else
	{
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
	}
    //edit icep 15-3-12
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

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);
    $this->_fill_static_registrasi_radiologi($base,$tpl);

    $d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

    $reload_str = "onChange=\"window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&tipe=4&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";


    $tgls = "<select name=\"d\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\" $reload_str>\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$tgls);

    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $dsid = $this->get_var('dsid');
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";
		//die($dsid.'');
		$select = ($dsid != '')?"":"selected"; 
		$strs .= "<option $select></option>\r\n";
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

    $jstr .= "</script>\r\n";


    $nourut = 1;
    if (($jml_antri == "?") && ($default_antrian != "?"))
    {
      $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
      $nourut = intval($default_antrian) + 1;
    }
    elseif ($jml_antri != "?")
    {
      $nourut = $jml_antri + 1;
      $jml_antri = "<strong>$jml_antri</strong> pasien";
    }

    if ($jml_antri == "?")
    {
      $jml_antri = '['.$base->getLang('jadwal tidak terdaftar').']';
    }

		// cek dokter
		$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

		if($doc_id=='')$doc_id =@intval($this->get_var('doctor_id'));
		if($dsid=='')$dsid = @intval($this->get_var('dsid'));
		if ($did =='')$did = @intval($this->get_var('did'));
		//die($dsid.'');
		
		//cek jadwal sebelumnya berdasarkan tanggal dan jam
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b 
							 where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m' 
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir)) 
												 and (select EXTRACT(year from mulai))='$y'  
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "".$base->getLang('Dokter sedang berhalangan')."": '';
		
		//dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid 
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs= $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'');
	
		$dok_backup = ($str_doc !='' )? 	"<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">".$base->getLang('Dokter Pengganti')."</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";
		//

	
	//icep 02012014
        $tester_id = $this->get_var('doctor_id');
	$doctor_op = $this->get_var('doctor_op');
        $sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a 
					 INNER JOIN emp b ON a.pid=b.pid 
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='rad' 
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$rs_dradop = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'id="doctor_id"');
		$DOC_OP = $rs_dradop->getMenu2('doctor_op',$doctor_op,true,false,0,'id="doctor_op"');
    $tpl->assign(array(
        'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
		'DID'=>$did,
        'VDOKTER' => $str,
        'SESI'    => $jstr . $strs,
        'NOURUT'    => $nourut,
		'SID' =>MYSID,
		'CEK_DOK'=>$str_doc,
		'DOC_CADANGAN'=>$dok_backup,
		'MM'=>$m,
		'DD'=>$d,
		'YY'=>$y,
		'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
		'DDSID'=>($this->get_var('dsid')=='')?$dsid:$this->get_var('dsid'),
		'DDID'=>$did,
		'Ya'	=>$base->getLang('ya'),
		'Ringkasan_Klinis'=>$base->getLang('Resume Klinis'),
		'Luar Brawijaya'=>$base->getLang('Luar R.S.'),
		'Inisiatif_Sendiri'=>$base->getLang('Inisiatif Sendiri'),
		'Set_Pemeriksaan_Radiologi'=>$base->getLang('Set Pemeriksaan Radiologi'),
		'Tidak'=>$base->getLang('Tidak'),
		'Permintaan_Test_Cito'=>$base->getLang('Permintaan Test Cito'),
        'VANTRI'  => $jml_antri,
	'CBDOKTER'	=> $DOC_LIST,
	'CBDOKTEROP'	=> $DOC_OP,
     ));


    //list dokter radiologi
    $sql = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b, department c WHERE a.empid=b.empid AND b.did=c.did AND c.dept_code='rad'";
    $rs = $base->dbquery($sql);
    $tpl->assign('LSTDOKTER',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"'));
    //list dokter perujuk
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox"'));

    $tpl->Assign('RADIOLOGI',''.$base->getLang('Set Pemeriksaan Radiologi').'!');
		$sqlparam = "SELECT * FROM radiologi_setup ORDER BY rsid";
		$rsradio = $base->dbquery($sqlparam);		
		$terisi = FALSE;
		$p = $_SESSION['radiologi'];
		$total = 0;
		while (!$rsradio->EOF) {
			$paramid = $p[$rsradio->fields['rsid']];
			if ($paramid)
			{
				$terisi = TRUE;
				$total+=$rsradio->fields['stdprice'];
				$tpl->AssignDynamic('radio',array(
												'VALUE_RADIO_ID' => $rsradio->fields['rsid'],
												'VALUE_RADIO' => $rsradio->fields['jenis_periksa']												
									));
				$tpl->parseConcatDynamic('radio');
			}
			$rsradio->moveNext();
		}
		$tpl->assign('VTOTAL',$total);
		if (is_array($p)) 
		{
			$_SESSION['radiologi'] = '';
			unset($_SESSION['radiologi']);
		}
		if (!$terisi)
		{
			$tpl->assign('radio','');			
		}		
		
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_act_set_radiologi($base)/*{{{*/
	{
		$tipe=$this->get_var('tipe');
		$cmd=$this->get_var('cmd');
		$pid=$this->get_var('pid');
		$p = $this->get_var('p');
		$_SESSION['radiologi'] = $p;
		$url="?mod=patient_admit_radiologi&tipe=$tipe&cmd=admit_radiologi&pid=$pid&".MYSID;

		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		/*die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");*/
	}/*}}}*/
	
	function sub_act_admit_radiologi($base)/*{{{*/
	{		
	// if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $pid = $this->get_var('pid');
		$rsid_arr = $this->get_var('rsid');
		$tstamp = mktime(date('H'),date('i'),date('s'),$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
   	    $reg_date = date('Y-m-d H:i:s',$tstamp);
		$date_now = date('Y-m-d');
		$cito = $this->get_var('cito');
		$is_perj = $this->get_var('is_perj');
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
		$perj_romid = @intval($this->get_var('perj_romid', '', 'int'));
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END
        $doctor_id = $this->get_var('doctor_id');//icep
		$doc_op = $this->get_var('doctor_op','NULL');
		$tpa_id = $this->get_var('tpa_id', '', 'txt');
		$firm_tpa = $this->get_var('firm_tpa', '', 'txt');
		$coorporate = $this->get_var('coorporate', '', 'txt');


//nambahin dikdik

if ($rsid_arr !=""){

	  	foreach($rsid_arr as $valrsid)
		  {
		 $valrsid;
		}
}


	if ($valrsid =="" AND $cito == "t") {

		die("
			<script language='javascript'>
			alert('Silahkan pilih parameter radiology terlebih dahulu jika cito ya');
			window.history.back(-1);
			</script>
			
		");
	}

//end dikdik

        $cek = (@intval($pid)==0) ? '' : $this->check_is_admitted($base,$pid);
        if ($cek  != '')
        {
          $this->tpl = $cek;
          return;
        }
	  
		//ambil regpid yg baru diinput
		$sql = "SELECT nextval('regpatient_regpid_seq')";
		$regpid = $base->dbGetOne($sql);

		// cek tanggal dan jam
    	$dreg = date('Y-m-d',$tstamp);
		if (date('Y-m-d',$tstamp) <= $date_now)
		{
				if ($dreg < $date_now) {
					$this->page_msg = "<script language=javascript>alert(\"".$base->getLang('Tidak boleh memilih waktu sebelum Hari sekarang')." ! $dreg : $date_now\");</script>";
					return $this->sub_admit_radiologi($base);	
				}
		}
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('rujuk_id');
			$ref_spesialis = "";
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
			// nama_luar_alm adalah field Nama Institusi yang sebenarnya dipakai di template (bukan nama_luar,
			// yang merupakan field lain milik section Faskes BPJS - beda konteks)
			$ref_name = $this->get_var('nama_luar_alm');
			$ref_addr = $this->get_var('alm_luar');
			// rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
			// sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
			$sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
			$rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
			// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
			// individu_perujuk diisi otomatis dari teks Nama Perujuk yang dipilih di dropdown mapping (plnprid), bukan freetext manual lagi
			$ref_ind_per = $this->get_var('individu_perujuk');
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
			$ref_int_dr = "";
			$ref_spesialis = $this->get_var('specialist_id');
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
			$ref_spesialis = "";
		}
//die("TESTTT".$test."<br>".$ref_dr."<br>RUJUKAN".$rujukan);
  		//print '<font color=red>Rujukan      : ' . $rujukan . '</font><br>';
		//print '<font color=blue>Dokter Name : ' . $ref_name . '</font><br>';
		//die();
  
		$reg_pro = $this->get_var('pros_msk');
		$ref_notes = $this->get_var('catatan');
		$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');//die("nourut:".$no_urut);// di form gak ada nomer_urut
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
		$sql = "SELECT did FROM department WHERE dept_code='rad'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		$record = array();
		$record['regpid']=$regpid;
		$record['pid']=$pid;
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
		// autosave perujuk (luar rs) - DINONAKTIFKAN, sama seperti di act_admit_jalan/act_admit_inap/sub_act_edit_perujuk.
		// Institusi (perujuk_luar) sekarang hanya boleh dibuat lewat masterdata, tidak lagi auto-create di sini.
		/*
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;

				if ($is_config_tpa == 't') {
					$sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,specialist_id,create_id,modify_id)
                            values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$this->get_var('specialist_id')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				} else {
					$sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,create_id,modify_id)
							values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
				}
				$ok = $base->dbQuery($sql_rujuk);
			} else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_ind_per = $rs_cek_perujuk->fields['individu_perujuk'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
				if ($is_config_tpa == 't') {
					$ref_spesialis = $rs_cek_perujuk->fields['specialist_id'];
				}
			}
		}
		*/
		// FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END

		$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
		$record['current_dept_nr']=$curr_dept;
		//*RIO* $record['doctor_id']=$doc_id;
        $record['doctor_id']=$doctor_id; //icep
		$record['reg_date']=$reg_date;
		$record['referrer_dr']=$ref_dr;
		$record['reg_procedure']=$reg_pro;
		$record['referrer_internal_dr']=$ref_int_dr;
		$record['referrer_name']=$ref_name;
		$record['referrer_individu_perujuk'] = $ref_ind_per;
		$record['referrer_address']=$ref_addr;
		$record['rdid']=$rdid;
		$record['referrer_notes']=$ref_notes;
		//$record['financial_class']=$pay;
		$record['create_id']=$create_id;
		$record['modify_id']=$_SESSION['userdata']->pid;
		$record['status']=$no_urut; // jadi ke sininya kosong karena nomer_urut gak ada
        $record['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';

        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
		$record['nama_bebas'] = $this->get_var('nama_bebas');
		$record['alamat_bebas'] = $this->get_var('alamat_bebas');
		$record['sex_bebas'] = $this->get_var('sex_bebas');
		#$record['lahir_bebas'] =(@intval($pid)==0)? $this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd'):"";
	$record['lahir_bebas']	= (@intval($pid)==0) ? "'".$this->get_var('lahir_bebas')."'" : "";
        // by icep 15-3-12
        $record['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
		$record['surat_rujukan'] = $this->get_var('surat_rujuk','f');
		$record['firm_txt'] = $this->get_var('firm_txt');
		
		// promo
		$record['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
		$record['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
		// END - PROMO
		//
		$record['kelurahan_bebas'] 	= $this->get_var('kelurahan'); //add isal - 11 november 2020
		$record['kecamatan_bebas'] 	= $this->get_var('kecamatan'); //add isal - 11 november 2020
		$record['kabupaten_bebas'] 	= $this->get_var('kabupaten'); //add isal - 11 november 2020
		$record['provinsi_bebas'] 	= $this->get_var('province'); //add isal - 11 november 2020
		$record['addr_zip_bebas'] 	= $this->get_var('addr_zip'); //add isal - 11 november 2020
    	$record['fgid']   = $this->get_var('fgid',1); //add isal - 11 november 2020
    	$record['is_prioritas']   	= $this->get_var('is_prioritas', 'f');
		$record['no_antrian_pendaftaran'] = $this->get_var('no_antrian_pendaftaran', '', 'txt');

		$record['tpa_id'] =$tpa_id;

		// S: Asuransi TPA
		$firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

		if (strpos($firm_tpa_raw, 'IF_') === 0) {
			$record['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record['firm_tpa_source'] = 'insurance_firm';
		} elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
			$record['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record['firm_tpa_source'] = 'master_asuransi';
		} else {
			$record['firm_tpa']        = '';
			$record['firm_tpa_source'] = '';
		}
		// E: Asuransi TPA

		$record['coorperate_id'] =$coorporate;
		
        //var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
        //die('stop dulu');
        // Sets adodb to converting all PHP nulls to SQL nulls.
        # !!SQL error.
        //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);
		
		// set by kel
		$is_admission = 0;
		foreach($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if(($v!=38) || ($v!=43) || ($v!=80) || ($v!=96)) $is_admission = 1;
		}
				
		if($is_admission==1) $record['is_admission'] = 'f';
		else $record['is_admission'] = 't';

        if ($dreg == $date_now)
        {
            $record['is_perjanjian'] = 'f';
        }
	
		if (!is_int($doc_id))
		{
			$sql = "select * from regpatient where regpid = -1 ";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);

		}
		
		//$base->db->debug = false;	# DEBUG 
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
			
	$ok = $base->dbquery($sql);
    $rsid_arr = $this->get_var('rsid');
    $read = $this->get_var('read');//icep
    //var_dump($read_arr);
    
    	if(!$ok)
		{
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
			die($emsg);
			$this->page_msg = ("<script language=javascript>window.alert('".$base->getLang('Ada Kesalahan pengisian form')." !');window.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid=".$pid."');</script>");		
		}


if(!empty($rsid_arr))
{
    if ($ok)
    {
        //die('icp');
    // insert into tabel radiologi_order_mst
      //$sql_inst="INSERT INTO radiologi_order_mst(regpid,tgl_order,diag_klinik) VALUES ($regpid,'{$reg_date}','{$ref_notes}')";
      //update icep 020114
      $sql_inst="INSERT INTO radiologi_order_mst(regpid,tgl_order,diag_klinik,tester_id) VALUES ($regpid,'{$reg_date}','{$ref_notes}','{$doctor_id}')";
      $ok = $base->dbquery($sql_inst);
     
      // Ambil romid yang baru di input
      $sql_romid="SELECT currval('radiologi_order_mst_romid_seq') as maks_romid";
      $rs_romid = $base->dbquery($sql_romid);
      $romid = $rs_romid->fields['maks_romid'];
      
		  //insert into radiologi_order
               
        /*
	  	foreach($rsid_arr as $rsid)
        {
            if (!$ok) break;
			  $sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,modify_id,create_id,romid,is_cito) VALUES($regpid,'{$reg_date}',$rsid,$create_id,$create_id,$romid,'{$cito}')";
            $ok = $base->dbquery($sql);
	  	}*/
        
        //update icep, 02-01-2014
  		foreach ($rsid_arr as $k=>$v){
  		    /*
  		    $jenis_periksa = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=".$v);
  		    echo " rsid=".$v." ".$jenis_periksa." read=".$read[$k];
            echo "<br/>";*/
            //jika read=t maka is_notread = f, jika read = f maka is_notread = t, artinya cost_dr nya tidak di isi, saler_rs = amount + potongan
			// dari depan ngga tau, jadi ntar di edit di edit hasil radiologi
                $is_notread = 'f';
				            
            if (!$ok) break;
			  $sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,modify_id,create_id,romid,is_cito,tester_id,is_notread,doc_op,hcid) VALUES($regpid,'{$reg_date}',$v,$create_id,$create_id,$romid,'{$cito}','$doctor_id','$is_notread',$doc_op, get_effective_hcid(0, $regpid))";
            $ok = $base->dbquery($sql);
  		} 

		if ($ok) {
  			if ($this->get_var('kartu_pasien')=='t') {
          $tsid_kartu = $base->dbGetOne("SELECT data::integer FROM configs_rs WHERE confname='tsid_kartu'");

          $periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');

          $sql_biaya_adm = "SELECT a.tarif, a.periode_id, b.coaid
                            FROM tarif_statis_group a 
                              JOIN tarif_statis b ON b.tsid = a.tsid
                            WHERE a.tsid = $tsid_kartu AND a.fgid = 1 AND a.periode_start <= '$periode_date' 
                              AND a.is_active IS TRUE 
                              AND a.tarif > 0
                            ORDER BY a.periode_start LIMIT 1";
	  $rs_biaya_adm = $base->dbQuery($sql_biaya_adm);
	  if($rs_biaya_adm->EOF){die("<script language='javascript'>alert('Tarif Kartu Pasien Belum diset , silahkan hubungi bagian keuangan !');window.history.back();</script>");}
        $is_dijamin = (!empty($this->P['ifirm_id'])) ? 't' : 'f';
        
        $sql_insert = "INSERT INTO bill_patient_row (coaid, regpid, bphid, bill_id, amount, skb_amount, numcount, discount, description, modify_id, create_id, input_date, sales_rs, 
                  sales_rs_orig, is_dijamin, periode_id, base_id)
                VALUES (".$rs_biaya_adm->fields['coaid'].", '".$regpid."', '1', '14', '".$rs_biaya_adm->fields['tarif']."', '0', '1', '0', 'Kartu Pasien', $create_id, $create_id, 'NOW()',
                  '".$rs_biaya_adm->fields['tarif']."', '".$rs_biaya_adm->fields['tarif']."', '".$is_dijamin."', ".$rs_biaya_adm->fields['periode_id'].", $tsid_kartu)";
        $ok = $base->dbQuery($sql_insert);
  			}
  		}
			
		# Di pakai jika tidak ada konfirmasi tindakan
		/*$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
		if($cek_ada_konfirmasi == 'f') {
				$recConfirm['is_valid'] = 't';
				$recConfirm['confirmation_time'] = 'NOW()';
				$sql = "select * from radiologi_order_mst where romid = $romid";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSql($rs,$recConfirm);
				if ($ok) $ok = $base->dbQuery($sqli);
				$note['is_closed'] = 't';
		}*/

	  if ( intval($record['ifirm_id']) > 0 )
	  {
				$ifirm_bpjs_penunjang = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_penunjang' ");
        if($this->P['ifirm_id'] == $ifirm_bpjs_penunjang){
          $sqli = "UPDATE radiologi_order_mst SET is_valid = 't', confirmation_time = 'NOW()' WHERE romid = ".$romid;
	        $note['is_closed']      = 't';
					$cek_konfirm = 't';
        }else{
		// $recConfirm['is_valid'] = 'f';
					$sqli = "UPDATE radiologi_order_mst SET is_valid = 'f' WHERE romid = ".$romid;
        	$note['is_closed']      = 'f';
				}
	  }
      else
      {
        // $recConfirm['is_valid'] = 't';
        // $recConfirm['confirmation_time'] = 'NOW()';
        $sqli = "UPDATE radiologi_order_mst SET is_valid = 't', confirmation_time = 'NOW()' WHERE romid = ".$romid;
        $note['is_closed']      = 't';
      }

	 	
			if ($ok) $ok = $base->dbQuery($sqli);

			// Send Satusehat radencounter after successful confirmation (if auto-confirmed)
			if ($ok && strtolower($cek_konfirm) == 't') {
				try {
					require_once __DIR__ . '/../../../satusehat/satusehat.inc.php';
					loadclass('modules.pacs');
					$pacs = new pacs($base);
					$pacs->_send_satusehat_radencounter($base, $regpid);
				} catch (\Throwable $th) {
					// Ignore Satusehat errors so registration flow is not blocked
				}
			}

			// insert into note_pasien
			$note['romid'] = $romid;
			$note['regpid'] = $regpid;
			$note['pid'] = $pid;
			$note['src'] = 'radiologi';
			$note['description'] = 'Order '.$base->getLang('Radiologi').'';
			$note['create_id'] = $note['modify_id'] = $create_id;

			$sql = "select * from note_patient where 1=2";
			$rs_note = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs_note,$note);
			if ($ok) $ok = $base->dbQuery($sqli);
      

		
    }

}

			if(strtolower($cek_konfirm) == 't' ){
            $user_auto = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_autocharge_upj'");
						$rs_rad = $base->dbQuery("SELECT * FROM radiologi_order WHERE romid = $romid");
              while(!$rs_rad->EOF){	
            $ok = $base->dbQuery("UPDATE bill_patient_row
                         SET is_dijamin = 't',
                             is_fix = 0,
                             --confirm_pid = ".$this->S['userdata']->pid.",
                             confirm_pid = ".$user_auto.",
                             confirm_date = NOW()
                        WHERE bphid = 5 AND bill_id = ".$rs_rad->fields['roid']);
								$rs_rad->moveNext();
							}
        }



	if($base->db->debug)
	{
		$base->db->rollBackTrans();
		die('END OF DEBUG');
	}

    if ($ok)
    {
      // BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
      if ($perj_romid > 0)
      {
        $ok_backup = $base->dbquery("INSERT INTO radiologi_order_mst_perj_for_backup
          (romid,regpid,tgl_order,tgl_selesai,tester_id,diag_klinik,status,is_cito,is_valid,perujuk_id,no_photo,jaga_id,confirmed_id,temp_nomor,temp_diagnosa_klinis,mpaid,no_scan,petugas_pid,petugas_nama,confirmation_time,notes,konfirm_id,tgl_konfirm,to_regpid,nama_pasien,tgl_lahir_pasien,tempat_lahir_pasien,alamat_pasien,jk_pasien,kantor_pasien,telp_pasien,hp_pasien,pid_pasien,delete_id,delete_time,delete_desc)
          SELECT romid,regpid,tgl_order,tgl_selesai,tester_id,diag_klinik,status,is_cito,is_valid,perujuk_id,no_photo,jaga_id,confirmed_id,temp_nomor,temp_diagnosa_klinis,mpaid,no_scan,petugas_pid,petugas_nama,confirmation_time,notes,konfirm_id,tgl_konfirm,to_regpid,nama_pasien,tgl_lahir_pasien,tempat_lahir_pasien,alamat_pasien,jk_pasien,kantor_pasien,telp_pasien,hp_pasien,pid_pasien,{$create_id},now(),'Registrasi berhasil dari perjanjian'
          FROM radiologi_order_mst_perj WHERE romid = {$perj_romid}");

        $ok_backup_detail = $base->dbquery("INSERT INTO radiologi_order_perj_for_backup
          (roid,regpid,tgl_order,tgl_selesai,rsid,hcid,tester_id,diagnosa,is_billed,status,history,modify_id,modify_time,create_id,create_time,romid,is_mcu,tarif,jml_film,mpaid,persentase_pengurang_tarif,is_cito,no_scan,is_notread,doc_op,jenis_film,mapid,pacs_status,pacs_study_link,jml_cd,ppid,delete_id,delete_time,delete_desc)
          SELECT roid,regpid,tgl_order,tgl_selesai,rsid,hcid,tester_id,diagnosa,is_billed,status,history,modify_id,modify_time,create_id,create_time,romid,is_mcu,tarif,jml_film,mpaid,persentase_pengurang_tarif,is_cito,no_scan,is_notread,doc_op,jenis_film,mapid,pacs_status,pacs_study_link,jml_cd,ppid,{$create_id},now(),'Registrasi berhasil dari perjanjian'
          FROM radiologi_order_perj WHERE romid = {$perj_romid}");

        if (!$ok_backup || !$ok_backup_detail)
        {
          $base->db->rollBackTrans();
          die("<script language=javascript>window.alert('".$base->getLang('Backup data perjanjian radiologi gagal')." !');window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&pid=".$pid."');</script>");
        }

        $base->dbquery("DELETE FROM radiologi_order_perj WHERE romid = {$perj_romid}");
        $base->dbquery("DELETE FROM radiologi_order_mst_perj WHERE romid = {$perj_romid}");
      }
      // BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END

      $base->db->commitTrans();

      // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] START
      // catat Asal Rujukan (rdid) - dan Nama Perujuk (plnprid) kalau ada institusinya - ke perujuk_luar_registrasi_ref
      if ($rujukan == 2 && $rdid)
      {
          $plnprid = $this->get_var('plnprid', '', 'int');
          $sudah_ada = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE regpid = {$regpid}");
          if ($sudah_ada < 1)
          {
              $rs_plrr = $base->dbQuery("SELECT * FROM perujuk_luar_registrasi_ref WHERE 1=2");
              $rec_plrr = array();
              // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
              // field kedua disimpan sbg plid_child (DOKTER/PRIVATE_INSURANCE/FASKES) atau mnpid (tipe lain) -
              // keduanya entitas asli (perujuk_luar.plid / mst_nama_perujuk.mnpid), bukan lagi ID tabel mapping
              $plid_parent = $this->get_var('plid', '', 'int');
              $rdid_code = $this->get_effective_referrer_dept_code($base, $rdid);
              $rec_plrr['plid_parent'] = $plid_parent ? $plid_parent : null;
              if ($rdid_code == 'DOKTER' || $rdid_code == 'PRIVATE_INSURANCE' || $rdid_code == 'FASKES') $rec_plrr['plid_child'] = $plnprid ? $plnprid : null;
              else $rec_plrr['mnpid'] = $plnprid ? $plnprid : null;
              // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
              $rec_plrr['rdid']    = $rdid;
              $rec_plrr['regpid']  = $regpid;
              $base->dbQuery($base->db->getInsertSQL($rs_plrr, $rec_plrr));
          }
      }
      // FT-228456-TC93583-CR_2425_-_Perubahan_Fitur_Rujukan_(Adjustment_Salesforce)[AI] END
    }
    else
    {
      $e = $base->db->errormsg();
	  $this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
      $base->db->rollbackTrans();
      $base->kcfg['soft_error'] = false;
			return $this->sub_admit_radiologi($base);
    }

	if ($ok){
		if($_SESSION['userdata']->pid==1) echo "Tracer OK";
		LoadClass('modules.person.patient.printpopup');
		$tpr = new PrintPopUp($base,'do_nothing');
		$tpr->tmp_regpid = $this->Q['regpid'];
		$tpr->sub_print_tracer($base);	
	}

		$regnum = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid);
  		die('<script language="javascript">
				window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid='.$pid.'&regpid='.$regpid.'&regnum='.$regnum.'&'.MYSID.'\');
			</script>');
	} /*}}}*/

	function sub_act_admit_radiologi_oldicep($base)/*{{{*/
	{		
		if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$pid = $this->get_var('pid');
		$rsid_arr = $this->get_var('rsid');
		$tstamp = mktime(date('H'),date('i'),date('s'),$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
   	    $reg_date = date('Y-m-d H:i:s',$tstamp);
		$date_now = date('Y-m-d');
		$cito = $this->get_var('cito');
		$is_perj = $this->get_var('is_perj');
		$doctor_id = $this->get_var('doctor_id');//icep


//nambahin dikdik

if ($rsid_arr !=""){

	  	foreach($rsid_arr as $valrsid)
		  {
		 $valrsid;
		}
}


	if ($valrsid =="" AND $cito == "t") {

		die("
			<script language='javascript'>
			alert('Silahkan pilih parameter radiology terlebih dahulu jika cito ya');
			window.history.back(-1);
			</script>
			
		");
	}

//end dikdik

        $cek = (@intval($pid)==0) ? '' : $this->check_is_admitted($base,$pid);
        if ($cek  != '')
        {
          $this->tpl = $cek;
          return;
        }
	  
		//ambil regpid yg baru diinput
		$sql = "SELECT nextval('regpatient_regpid_seq')";
		$regpid = $base->dbGetOne($sql);

		// cek tanggal dan jam
    	$dreg = date('Y-m-d',$tstamp);
		if (date('Y-m-d',$tstamp) <= $date_now)
		{
				if ($dreg < $date_now) {
					$this->page_msg = "<script language=javascript>alert(\"".$base->getLang('Tidak boleh memilih waktu sebelum Hari sekarang')." ! $dreg : $date_now\");</script>";
					return $this->sub_admit_radiologi($base);	
				}
		}
		$rujukan = $this->get_var('rujukan');
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('rujuk_id');
		}elseif($rujukan == '2'){  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		}elseif($rujukan == '3'){	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
		}
//die("TESTTT".$test."<br>".$ref_dr."<br>RUJUKAN".$rujukan);
  		//print '<font color=red>Rujukan      : ' . $rujukan . '</font><br>';
		//print '<font color=blue>Dokter Name : ' . $ref_name . '</font><br>';
		//die();
  
		$reg_pro = $this->get_var('pros_msk');
		$ref_notes = $this->get_var('catatan');
		$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');//die("nourut:".$no_urut);// di form gak ada nomer_urut
		$create_id = $_SESSION['userdata']->pid;
		//ambil did dari tabel departement
		$sql = "SELECT did FROM department WHERE dept_code='rad'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		$record = array();
		$record['regpid']=$regpid;
		$record['pid']=$pid;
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
		
		$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
		$record['current_dept_nr']=$curr_dept;
		//*RIO* $record['doctor_id']=$doc_id;
		$record['doctor_id']=$doctor_id; //icep
		$record['reg_date']=$reg_date;
		$record['referrer_dr']=$ref_dr;
		$record['reg_procedure']=$reg_pro;
		$record['referrer_internal_dr']=$ref_int_dr;
		$record['referrer_name']=$ref_name;
		$record['referrer_address']=$ref_addr;
		$record['rdid']=$rdid;
		$record['referrer_notes']=$ref_notes;
		//$record['financial_class']=$pay;
		$record['create_id']=$create_id;
		$record['modify_id']=$_SESSION['userdata']->pid;
		$record['status']=$no_urut; // jadi ke sininya kosong karena nomer_urut gak ada
        $record['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';

        $record['firm_member'] = $this->get_var('firm_member');
        $record['bagian'] = $this->get_var('bagian');
        $record['subgroup'] = $this->get_var('subgroup');
        $record['nopeg'] = $this->get_var('nopeg');
        $record['nama_pegawai'] = $this->get_var('nama_pegawai');
        $record['hub_pegawai'] = $this->get_var('hub_pegawai');
		$record['nama_bebas'] = $this->get_var('nama_bebas');
		$record['alamat_bebas'] = $this->get_var('alamat_bebas');
		$record['sex_bebas'] = $this->get_var('sex_bebas');
		$record['lahir_bebas'] =(@intval($pid)==0)? $this->get_var('lahir_bebas_yy')."-".$this->get_var('lahir_bebas_mm')."-".$this->get_var('lahir_bebas_dd'):"";
        // by icep 15-3-12
        $record['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
        //var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
        //die('stop dulu');
        // Sets adodb to converting all PHP nulls to SQL nulls.
        # !!SQL error.
        //defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);
		
		// set by kel
		$is_admission = 0;
		foreach($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if(($v!=38) || ($v!=43) || ($v!=80) || ($v!=96)) $is_admission = 1;
		}
				
		if($is_admission==1) $record['is_admission'] = 'f';
		else $record['is_admission'] = 't';

        if ($dreg == $date_now)
        {
            $record['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
        }
	
		if (!is_int($doc_id))
		{
			$sql = "select * from regpatient where regpid = -1 ";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);

		}
		
		$base->db->debug = false;	# DEBUG 
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
			
	$ok = $base->dbquery($sql);
$rsid_arr = $this->get_var('rsid');
$read = $this->get_var('read');//icep

if(!empty($rsid_arr))
{
    if ($ok)
    {
    // insert into tabel radiologi_order_mst
     // $sql_inst="INSERT INTO radiologi_order_mst(regpid,tgl_order,diag_klinik) VALUES ($regpid,'{$reg_date}','{$ref_notes}')";
	//update icep 020114
      $sql_inst="INSERT INTO radiologi_order_mst(regpid,tgl_order,diag_klinik,tester_id) VALUES ($regpid,'{$reg_date}','{$ref_notes}','{$doctor_id}')";
      $ok = $base->dbquery($sql_inst);
     
      // Ambil romid yang baru di input
      $sql_romid="SELECT currval('radiologi_order_mst_romid_seq') as maks_romid";
      $rs_romid = $base->dbquery($sql_romid);
      $romid = $rs_romid->fields['maks_romid'];
      
		  //insert into radiologi_order
  		
		/*
	  	foreach($rsid_arr as $rsid)
		  {
        if (!$ok) break;
			  $sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,modify_id,create_id,romid,is_cito) VALUES($regpid,'{$reg_date}',$rsid,$create_id,$create_id,$romid,'{$cito}')";
  			$ok = $base->dbquery($sql);
	  	}*/

	//update icep, 02-01-2014
  		foreach ($rsid_arr as $k=>$v){
  		    //*
  		    $jenis_periksa = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=".$v);
  		    echo " rsid=".$v." ".$jenis_periksa." read=".$read[$k];
            echo "<br/>";//*/
            //jika read=t maka is_notread = f, jika read = f maka is_notread = t, artinya cost_dr nya tidak di isi, saler_rs = amount + potongan
            if($read[$k]=='t'){
                $is_notread = 'f';
            }else{
                $is_notread = 't';
            }
            
            if (!$ok) break;
			  $sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,modify_id,create_id,romid,is_cito,tester_id,is_notread) VALUES($regpid,'{$reg_date}',$v,$create_id,$create_id,$romid,'{$cito}','$doctor_id','$is_notread')";
            $ok = $base->dbquery($sql);
  		} 
			
		# Di pakai jika tidak ada konfirmasi tindakan
		$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
		if($cek_ada_konfirmasi == 'f') {
				$recConfirm['is_valid'] = 't';
				$sql = "select * from radiologi_order_mst where romid = $romid";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getUpdateSql($rs,$recConfirm);
				if ($ok) $ok = $base->dbQuery($sqli);
				$note['is_closed'] = 't';
		}

		// insert into note_pasien
		$note['romid'] = $romid;
		$note['regpid'] = $regpid;
		$note['pid'] = $pid;
		$note['src'] = 'radiologi';
		$note['description'] = 'Order '.$base->getLang('Radiologi').'';
		$note['create_id'] = $note['modify_id'] = $create_id;

		$sql = "select * from note_patient where 1=2";
		$rs_note = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs_note,$note);
		if ($ok) $ok = $base->dbQuery($sqli);
		
    }

}

		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}

    if ($ok)
    {
      $base->db->commitTrans();
    }
    else
    {
      $e = $base->db->errormsg();
			$this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
      $base->db->rollbackTrans();
      $base->kcfg['soft_error'] = false;
			return $this->sub_admit_radiologi($base);
    }

		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");/*
		//die("<script language='javascript'>window.location.replace('?mod=patient_select&pid=".$pid."&".MYSID."');</script>");
		//die("<script language='javascript'>window.location.replace('?mod=patient_inside&".MYSID."');</script>");
		//die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");*/
		
	}/*}}}*/
	
  function sub_radiologi_select($base)/*{{{*/
  {
    $tpl = $base->getMessagePage($this->get_param_page($base));

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_list_registrasi_radiologi($base)/*{{{*/
  {
    $d = new dateparse;
		$tpl = $base->_get_tpl('patient_registrasi_radiologi.html');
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
    $this->_fill_static_registrasi_radiologi($base,$tpl);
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
					'ACT'	=> '&nbsp;' . $rs->fields['tdkname'],
					'NOTE'=> '&nbsp;' . $rs->fields['diagnosa'],
					'TIME'   => $rs->userTimeStamp($rs->fields['tgl_registrasi_lab'],'H:i'),
					'SID'	=> MYSID
					));			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
    $this->tpl = $tpl;
  }/*}}}*/

	//==============================private==================
  function get_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('patient_radiologi_form.html'); // SENIN
    $tpl2->defineDynamicBlock('row');
	$ifirm_id = $this->get_var('ifirm_id');
	
		$tpl2->Assign(array(
					'PID'	=>	$this->get_var('pid'),
					'TIPE'	=>	$this->get_var('tipe'),
					'Nama_Pasien'=>$base->getLang('Nama Pasien'),
					'Alamat'=>$base->getLang('Alamat'),
					'No.Rekam_Medis'=>$base->getLang('No. rekam medis'),
					'KETERANGAN'=>$base->getLang('keterangan'),
				'Untuk_Pemesanan_item_yang_berwarna_merah_memerlukan_perjanjian_terlebih_dahulu,_silahkan_hubungi_unit_radiologi_bersangkutan'=>$base->getLang('Untuk pemesanan item yang berwarna merah memerlukan perjanjian terlebih dahulu, silahkan hubungi unit radiologi bersangkutan'),
				'Tutup'=>$base->getLang('tutup'),
					));
		//sql header
		$pid = $this->get_var('pid');
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF)
		{
			$tpl2->assign(array(
						'VNORM'	=>	$this->get_medical_record_id($pid),
						'VNPASIEN'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
						'VALAMAT'	=>	$rs->fields['addr_str']
						));
		}
    //lab test group
	if($ifirm_id!="")
	{
		$sql_except = "(select b.service_id from insurance_exception b where b.bphid=5 and b.ifirm_id=$ifirm_id and b.service_id=a.rsid) as except,";
		//echo $ifirm_id;
	}	
    $sql = "SELECT $sql_except
			a.rsid,c.rad_group_name || ' - ' || a.jenis_periksa as jenis_periksa,a.stdprice,a.stdprice_p,a.is_reserve 
			FROM radiologi_setup a, radiologi_group c
			WHERE a.rgrid=c.rgrid
			ORDER BY c.rad_group_name,a.jenis_periksa";//echo $sql;
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {	  	
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }	
		$tpl3 = $base->_get_tpl('patient_radiologi_group.html');
	  $tpl3->defineDynamicBlock('row');
		$maxelement=0;
    while (!$rs->EOF)
    {	
			if($rs->fields['is_reserve']=="t") 
			{
				$disable="";
				$bgcolor="#FE9576";
			}
			else 
			{
				$disable="";
				$bgcolor="#F5F5F5";
			}
		  $tpl3->assign('GROUP',$base->getLang('Nama Pemeriksaan'));
      $tpl3->assignDynamic('row',array(
	  	  'EXCEPT'	=> $rs->fields['except']!=""?$rs->fields['jenis_periksa']:"",
          'RADIO'	=>	$rs->fields['jenis_periksa'],
          'DISABLE' => $disable,
          'BGCOLOR' => $bgcolor,
          'RSID' => $rs->fields['rsid'],
					'VHRG'	=>	(empty($ifirm_id))?$rs->fields['stdprice']:$rs->fields['stdprice_p']
					));
      $tpl3->parseConcatDynamic('row');
	    $rs->moveNext();
			$maxelement++;
    }
		$tpl2->assign('MAXELEMENT',$maxelement);
		$tpl2->assignDynamic('row','P',$tpl3->parsedPage());
    return $tpl2->parsedPage();
  }/*}}}*/

  function _fill_static_registrasi_radiologi($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_Radiologi($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='rad'";
    $rs = $base->dbquery($sql);
		
		$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);

		$dates = getdate($tstamp);		
		$numday = $dates['wday'];

		
		$tpl->assign(array(
			
      'LIHAT_JADWAL_DOKTER'  => $base->getLang('Lihat Jadwal Dokter'),
      'REGISTRASI'  => $base->getLang('REGISTRASI RADIOLOGI'),
      'PID'  => $this->get_var('pid'),
      'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
      'VANTRI' => ' '.$jml,
			'DID'=>$rs->fields['did'],
      'NOURUT' => $num,
			'VNUMDAY'=>$numday,
			'DAY'	    =>	$d,
			'MONTH'	  =>	$m,
			'YEAR'	  =>	$y,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),	 
      'TUTUP'   => $base->getLang('Tutup'),
	'Dokter Pemeriksa'  => $base->getLang('Dokter Pemeriksa'),//icep
      'SID'	=> MYSID
    ));
  }/*}}}*/

  function sub_add_registrasi_radiologi($base)/*{{{*/
  {
    $doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
    $tm = $this->get_var('tgl').'-'.$this->get_var('bln').'-'. $this->get_var('thn') .' '.$this->get_var('waktu');
    
    $sql = "SELECT * FROM patient_registrasi_lab WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

    $record = array();
    $record['tgl_registrasi_lab'] = $tm;
    $record['ptiid'] = $this->get_var('ptiid');
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $this->get_var('doctor_id');
    $record['diagnosa'] = $this->get_var('diagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['modify_id'] = $_SESSION['userdata']->pid;

    $sql = $base->db->getInsertSQL($rs,$record);

    $base->kcfg['soft_error'] = TRUE;
    $base->dbquery($sql);
    $base->kcfg['soft_error'] = FALSE;

    if ($rs == false)
    {
      $this->errmsg = $base->getLang('Kesalahan Insert.');
    }
    return $this->sub_list_registrasi_lab($base);
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_Radiologi($base)/*{{{*/
  {
    $sql ="SELECT COUNT(a.roid) 
           FROM radiologi_order a,regpatient b
           WHERE 
            a.regpid=b.regpid AND b.is_discharged='f' AND
            a.tgl_order > (date (NOW())-interval '1 days') AND
            a.tgl_order < (date(NOW())+interval '24 hours') GROUP BY a.regpid";
    return $base->dbGetOne($sql);
  }/*}}}*/

	function sub_value_param($base) /*{{{*/
	{
		$this->sub_admit_radiologi($base);
	}/*}}}*/

}
?>
