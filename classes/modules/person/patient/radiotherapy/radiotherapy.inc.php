<?php
/**
 * @author pr
 */
loadclass('dateparse');
class Radiotherapy extends Patient
{
	var $modname = 'Registrasi Radiologi';

	function registrasi_radiologi(&$base, $submenu = "")/*{{{*/
	{
		if (!defined("BASE_LOADED"))
			die("Registrasi_Radiologi: base class not loaded");

		//run parent's constructor
		$this->modules();

		if (method_exists($this, "sub_$submenu")) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else
			htmldie("registrasi_radiologi: no submenu '$submenu' function");
		return $this;

	}
	/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
	 *  dibuat spy file xml tdk terlalu banyak
	 */
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else
			return $this->sub_list_registrasi_radiologi($base);
	}/*}}}*/

	function sub_admit_radiotherapy($base)/*{{{*/
	{
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;

		//die();
		$pid = $this->get_var('pid');
		$is_perj = $this->get_var('is_perj');

		if ($pid == '') {
			$this->tpl = $base->getMessagePage('Harap memilih pasien.');
			return;
		}
		$pid = @intval($pid);

		// cek blackist
		if ($this->_is_blackist($base, $pid) == 't')
			die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\'' . $base->kcfg['url'] . 'index5.php#m/patient/patient_profile/?pid=' . $pid . '\');</script>');

		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='RADIOTERAPI'");

		$set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

		if($set_mode == 't'){
			$tpl = $base->_get_tpl('patient_form_admit_radiotherapy.html');
		}else{
			$tpl = $base->_get_tpl('patient_form_admit_radiotherapy_ori.html');
		}
		$tpl->defineDynamicBlock('radio');

		$tpl->assign('TIPE', $this->get_var('tipe'));
		$tpl->assign('ERR_MSG', '');
		if ($this->page_msg != '') {
			$tpl->assign('ERR_MSG', $this->page_msg);
		}
		//admit menu
		$tpl->Assign('ADMIT', $this->_get_admit_menu($base, $pid, 'f', $is_perj), 'template');
		//medis menu
		if ($pid == 0) {
			$tpl->assign(array(
				'MED_MENU' => " ",
				'VDISP' => "none",
				'Ya' => $base->getLang('ya'),

			));
		} else {
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base, null), 'template');
		}
		//edit icep 15-3-12
		if ($this->get_var('rujukan') == 1) {
			$tpl->assign(array(
				'VRUJUK_DALAM' => "CHECKED",
				'VRUJUK_LUAR' => "",
				'VRUJUK_SENDIRI' => ""
			));
		} elseif ($this->get_var('rujukan') == 2) {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "CHECKED",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => ""
			));
		} elseif ($this->get_var('rujukan') == 3) {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => "CHECKED"
			));
		} else {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => ""
			));
		}

		$sql = "SELECT * FROM person WHERE pid='$pid'";
		$rs = $base->dbquery($sql);

		$d = new DateParse();

		$this->_fill_static_patient_admit($base, $tpl);
		$this->_fill_dynamic_patient_admit($base, $pid, $rs, $d, $tpl);
		$this->_fill_static_registrasi_radiologi($base, $tpl);

		$d = $this->get_var('d', date('j'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));

		$pppid = $this->get_var('pppid', '');

		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
		$tpl->assign('VPERJ_PPPID', $pppid);
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END

		if ($d && $m && $y)
			$tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
		else
			$tstamp = time();

		$reload_str = "onChange=\"window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&tipe=4&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&" . MYSID . "');\"";


		$tgls = "<select name=\"d\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_date($d) .
			"</select>\r\n";
		$tgls .= "<select name=\"m\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_month($m) .
			"</select>\r\n";
		$tgls .= "<select name=\"y\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_year($y, date('Y'), date('Y') + 1) .
			"</select>\r\n";
		$tpl->Assign('VTGLREG', $tgls);

		loadclass('modules.doctorservice');
		$ds = new doctorservice($base);

		$sesi = $ds->get_available_session($base, $did, $tstamp);
		$dsid = $this->get_var('dsid');
		$jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
		$strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[" . $base->getLang('jadwal tidak terdaftar') . "]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
		$jml_antri = "?";
		$i = 0;
		$default_antrian = "?";
		//die($dsid.'');
		$select = ($dsid != '') ? "" : "selected";
		$strs .= "<option $select></option>\r\n";
		foreach ($sesi as $k => $v) {
			if ($dsid != '') {
				$v['selected'] = '';
				if ($dsid == $v['dsid']) {
					$v['selected'] = 'selected';
				}
			}
			$jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
			$jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
			$strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
			if ($v['selected'] != '') {
				$dsid = $v['dsid'];
				$jml_antri = $v['jml'] . ' <font color=red>' . $v['status'] . '</font>';
				$doctor_id = $v['doctor_id'];
			}
			if ($i == 0) {
				$default_antrian = $v['jml'];
				$default_doctor_id = $v['doctor_id'];
			}
			$i++;
		}
		$strs .= "</select>\r\n";

		$jstr .= "</script>\r\n";


		$nourut = 1;
		if (($jml_antri == "?") && ($default_antrian != "?")) {
			$jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
			$nourut = intval($default_antrian) + 1;
		} elseif ($jml_antri != "?") {
			$nourut = $jml_antri + 1;
			$jml_antri = "<strong>$jml_antri</strong> pasien";
		}

		if ($jml_antri == "?") {
			$jml_antri = '[' . $base->getLang('jadwal tidak terdaftar') . ']';
		}

		// cek dokter
		$d = $this->get_var('d', date('j'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));

		if ($doc_id == '')
			$doc_id = @intval($this->get_var('doctor_id'));
		if ($dsid == '')
			$dsid = @intval($this->get_var('dsid'));
		if ($did == '')
			$did = @intval($this->get_var('did'));
		//die($dsid.'');

		//cek jadwal sebelumnya berdasarkan tanggal dan jam
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b
							 where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m'
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir))
												 and (select EXTRACT(year from mulai))='$y'
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc = ($rs_cek->fields['pid'] == $doc_id && $doc_id != '') ? "" . $base->getLang('Dokter sedang berhalangan') . "" : '';

		//dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs = $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad', $doc_cad, true, false, 0, '');

		$dok_backup = ($str_doc != '') ? "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">" . $base->getLang('Dokter Pengganti') . "</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">" . $str_doc_backup . "</td></tr>" : "";
		//


		//icep 02012014
		$tester_id = $this->get_var('doctor_id');
		// Jika Dokter Belum Dipilih
		/*if (intval($tester_id) == 0)
			$tester_id = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pid_doc_rad'");*/

		$doctor_op = $this->get_var('doctor_op');
		$sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a
					 INNER JOIN emp b ON a.pid=b.pid
					 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f'
					   AND a.is_dead='f'
					   AND c.did IN(SELECT did FROM department WHERE LOWER(dept_code)='radioterapi'
					   ) ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$rs_dradop = $base->dbquery($sql_drad);
		$DOC_LIST = $rs_drad->getMenu2('doctor_id', $tester_id, true, false, 0, 'id="doctor_id"');
		$DOC_OP = $rs_dradop->getMenu2('doctor_op', $doctor_op, true, false, 0, 'id="doctor_op"');
		$tpl->assign(array(
			'DISABLE_DOCTOR' => ($str_doc != '') ? 'true' : 'false',
			'DID' => $did,
			'VDOKTER' => $str,
			'SESI' => $jstr . $strs,
			'NOURUT' => $nourut,
			'SID' => MYSID,
			'CEK_DOK' => $str_doc,
			'DOC_CADANGAN' => $dok_backup,
			'MM' => $m,
			'DD' => $d,
			'YY' => $y,
			'DDOCTOR_ID' => ($this->get_var('doctor_id') == '' && $default_doctor_id != '') ? $default_doctor_id : $this->get_var('doctor_id'),
			'DDSID' => ($this->get_var('dsid') == '') ? $dsid : $this->get_var('dsid'),
			'DDID' => $did,
			'Ya' => $base->getLang('ya'),
			'Ringkasan_Klinis' => $base->getLang('Resume Klinis'),
			'Luar Brawijaya' => $base->getLang('Luar R.S.'),
			'Inisiatif_Sendiri' => $base->getLang('Inisiatif Sendiri'),
			'Set_Pemeriksaan_Radiologi' => $base->getLang('Set Pemeriksaan Radiologi'),
			'Tidak' => $base->getLang('Tidak'),
			'Permintaan_Test_Cito' => $base->getLang('Permintaan Test Cito'),
			'VANTRI' => $jml_antri,
			'CBDOKTER' => $DOC_LIST,
			'CBDOKTEROP' => $DOC_OP,

			// B : coding icep 15-3-12
			'VDISPH_NR' => ($pid == 0) ? '' : 'none',
			'VMOBILE_NR' => $this->get_var('mobile_nr'),
			'VPH_CODE' => $this->get_var('ph_code'),
			'VPH_NR' => $this->get_var('ph_nr'),

			'VKELURAHAN' => $this->get_var('kelurahan'),
			'VKECAMATAN' => $this->get_var('kecamatan'),
			'VKABUPATEN' => $this->get_var('kabupaten'),
			'VPROVINSI' => $this->get_var('province', strtoupper($base->dbgetone("SELECT data FROM configs WHERE confname='provinsi'"))),
			'VADDR_ZIP' => $this->get_var('addr_zip'),

			'conf_lab' => $auto_confirm_lab,
			'VKAB' => $this->get_var('kabupaten'),//add icep
			'VDISPKOTA' => ($pid == 0) ? '' : 'none',//add icep
			// E : coding icep 15-3-12
		));


		//list dokter radiologi
		$sql = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b, department c WHERE a.empid=b.empid AND b.did=c.did AND c.dept_code='rad'";
		$rs = $base->dbquery($sql);
		$tpl->assign('LSTDOKTER', $rs->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox"'));
		//list dokter perujuk
		$sql = "SELECT a.nama,a.pid FROM list_dokter a";
		$rs = $base->dbquery($sql);
		$tpl->assign('DLIST', $rs->getMenu2('rujuk_id', '', true, false, 0, 'class="textbox"'));

		$tpl->Assign('RADIOLOGI', '' . $base->getLang('Set Pemeriksaan Radiotherapy') . '!');
		$sqlparam = "SELECT * FROM radiologi_setup ORDER BY rsid";
		$rsradio = $base->dbquery($sqlparam);
		$terisi = FALSE;
		$p = $_SESSION['radiologi'];
		$total = 0;
		while (!$rsradio->EOF) {
			$paramid = $p[$rsradio->fields['rsid']];
			if ($paramid) {
				$terisi = TRUE;
				$total += $rsradio->fields['stdprice'];
				$tpl->AssignDynamic('radio', array(
					'VALUE_RADIO_ID' => $rsradio->fields['rsid'],
					'VALUE_RADIO' => $rsradio->fields['jenis_periksa']
				));
				$tpl->parseConcatDynamic('radio');
			}
			$rsradio->moveNext();
		}
		$tpl->assign('VTOTAL', $total);
		if (is_array($p)) {
			$_SESSION['radiologi'] = '';
			unset($_SESSION['radiologi']);
		}
		if (!$terisi) {
			$tpl->assign('radio', '');
		}

		// looping data tindakan radiologi
		$romid = $this->get_var('romid', -1);
		$data_rsid = $base->dbQuery("SELECT rsid FROM radiologi_order_perj WHERE romid = " . $romid);
		$add = '';
		while (!$data_rsid->EOF) {
			$rsid = $data_rsid->fields['rsid'];
			$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM radiologi_order_mst_perj WHERE romid = " . $this->get_var('romid'));
			$fgid = $ifirm_id == '0' || $ifirm_id == null ? '1' : $base->dbgetone("SELECT fgid FROM insurance_firm WHERE ifirm_id = " . $ifirm_id);
			$sql = "SELECT a.rsid,a.jenis_periksa ,b.tarif_khusus
              FROM radiologi_setup a 
              LEFT JOIN radiologi_tarif b ON (b.rsid = a.rsid and  b.hcid=0 AND b.fgid={$fgid} and b.periode_start <= now() AND b.is_active = 't' AND b.tarif_khusus > 0 )
              WHERE 1=1 AND a.rsid={$rsid} AND a.is_active = 't'
              ORDER BY a.jenis_periksa";
			$data_param = $base->dbQuery($sql);
			$add .= 'addItem(\'' . $rsid . '\',\'' . $data_param->fields["jenis_periksa"] . '\',\'' . $data_param->fields["tarif_khusus"] . '\');';
			$data_rsid->moveNext();
		}
		$tpl->assign('additem', $add);
		// looping data tindakan radiologi

		if($pppid != '')
			$sql_notin .= " AND a.pppid = $pppid"; 

		$tpl->defineDynamicBlock('rowpaketkunjungan');
		$sql = "SELECT (CASE WHEN ppk.ppkid IS NULL THEN a.pppid ELSE ppk.ppkid END) AS ppkid, a.prid, b.paket_nama, COUNT(c.ppid) as kunjunganke
				FROM 
					paket_pasien_perjanjian a
					JOIN paket_rawat b on a.prid = b.prid and a.prid = b.prid and b.is_paket_radiotherapy = 't'
					LEFT JOIN paket_pasien_kunjungan ppk on ppk.pppid = a.pppid
					LEFT JOIN paket_pasien c ON c.ppkid = ppk.ppkid
				WHERE a.status = 0 AND a.pid = ".$pid."
						".$sql_notin."
				GROUP BY ppk.ppkid, a.pppid, a.prid, b.paket_nama";
		//$this->myprint_r($sql);
		$rspaket = $base->dbquery($sql);

		$shown_ppkid = array();
                $ada_paket = false;

		while(!$rspaket->EOF)
		{
			$ada_paket = true;
                        $shown_ppkid[] = $rspaket->fields['ppkid'];
			$kunjunganke = $rspaket->fields['kunjunganke'] + 1;
			$tpl->assignDynamic('rowpaketkunjungan',array(
				'VPPKID' 		=> $rspaket->fields['ppkid'],
				'VPAKET' 		=> $rspaket->fields['paket_nama'],
				'VKUNJUNGAN'	=> $kunjunganke,
			));
			$tpl->parseConcatDynamic('rowpaketkunjungan');

			
			$rspaket->movenext();
		}

		// START - paket lanjutan yang sudah terdaftar langsung di paket_pasien_kunjungan (tanpa perjanjian terjadwal)
                $sql_ppk = "SELECT a.ppkid, a.prid, b.paket_nama, COUNT(c.ppid) as kunjunganke
                                FROM paket_pasien_kunjungan a
                                                JOIN paket_rawat b ON a.prid = b.prid AND b.is_paket_radiotherapy = 't'
                                                LEFT JOIN paket_pasien c ON a.ppkid = c.ppkid
                                WHERE a.status = 0 AND a.pid = ".$pid."
                                GROUP BY a.ppkid, a.prid, b.paket_nama
                                ORDER BY a.ppkid";
                $rsppk = $base->dbquery($sql_ppk);

                while(!$rsppk->EOF)
                {
                        if(!in_array($rsppk->fields['ppkid'], $shown_ppkid))
                        {
                                $ada_paket = true;
                                $kunjunganke = $rsppk->fields['kunjunganke'] + 1;
                                $tpl->assignDynamic('rowpaketkunjungan',array(
                                        'VPPKID'                => $rsppk->fields['ppkid'],
                                        'VPAKET'                => $rsppk->fields['paket_nama'],
                                        'VKUNJUNGAN'    => $kunjunganke,
                                ));
                                $tpl->parseConcatDynamic('rowpaketkunjungan');
                        }
                        $rsppk->movenext();
                }
                // END - paket lanjutan yang sudah terdaftar langsung di paket_pasien_kunjungan (tanpa perjanjian terjadwal)

                if(!$ada_paket)
                        $tpl->assign('rowpaketkunjungan','');

		// END - paket kunjungan

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_admit_radiologi_17no2020($base)/*{{{*/
	{
		//die();
		$pid = $this->get_var('pid');
		$is_perj = $this->get_var('is_perj');

		if ($pid == '') {
			$this->tpl = $base->getMessagePage('Harap memilih pasien.');
			return;
		}
		$pid = @intval($pid);

		// cek blackist
		if ($this->_is_blackist($base, $pid) == 't')
			die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\'' . $base->kcfg['url'] . 'index5.php#m/patient/patient_profile/?pid=' . $pid . '\');</script>');

		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='rad'");

		$tpl = $base->_get_tpl('patient_form_admit_radiologi.html');
		$tpl->defineDynamicBlock('radio');

		$tpl->assign('TIPE', $this->get_var('tipe'));
		$tpl->assign('ERR_MSG', '');
		if ($this->page_msg != '') {
			$tpl->assign('ERR_MSG', $this->page_msg);
		}
		//admit menu
		$tpl->Assign('ADMIT', $this->_get_admit_menu($base, $pid, 'f', $is_perj), 'template');
		//medis menu
		if ($pid == 0) {
			$tpl->assign(array(
				'MED_MENU' => " ",
				'VDISP' => "none",
				'Ya' => $base->getLang('ya'),

			));
		} else {
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base, null), 'template');
		}
		//edit icep 15-3-12
		if ($this->get_var('rujukan') == 1) {
			$tpl->assign(array(
				'VRUJUK_DALAM' => "CHECKED",
				'VRUJUK_LUAR' => "",
				'VRUJUK_SENDIRI' => ""
			));
		} elseif ($this->get_var('rujukan') == 2) {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "CHECKED",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => ""
			));
		} elseif ($this->get_var('rujukan') == 3) {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => "CHECKED"
			));
		} else {
			$tpl->assign(array(
				'VRUJUK_LUAR' => "",
				'VRUJUK_DALAM' => "",
				'VRUJUK_SENDIRI' => ""
			));
		}

		$sql = "SELECT * FROM person WHERE pid='$pid'";
		$rs = $base->dbquery($sql);

		$d = new DateParse();

		$this->_fill_static_patient_admit($base, $tpl);
		$this->_fill_dynamic_patient_admit($base, $pid, $rs, $d, $tpl);
		$this->_fill_static_registrasi_radiologi($base, $tpl);

		$d = $this->get_var('d', date('j'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));

		if ($d && $m && $y)
			$tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
		else
			$tstamp = time();

		$reload_str = "onChange=\"window.location.replace('?mod=patient_admit_radiologi&cmd=admit_radiologi&tipe=4&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&" . MYSID . "');\"";


		$tgls = "<select name=\"d\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_date($d) .
			"</select>\r\n";
		$tgls .= "<select name=\"m\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_month($m) .
			"</select>\r\n";
		$tgls .= "<select name=\"y\" disabled=\"\" $reload_str>\r\n" .
			dateparse::get_combo_option_year($y, date('Y'), date('Y') + 1) .
			"</select>\r\n";
		$tpl->Assign('VTGLREG', $tgls);

		loadclass('modules.doctorservice');
		$ds = new doctorservice($base);

		$sesi = $ds->get_available_session($base, $did, $tstamp);
		$dsid = $this->get_var('dsid');
		$jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
		$strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[" . $base->getLang('jadwal tidak terdaftar') . "]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
		$jml_antri = "?";
		$i = 0;
		$default_antrian = "?";
		//die($dsid.'');
		$select = ($dsid != '') ? "" : "selected";
		$strs .= "<option $select></option>\r\n";
		foreach ($sesi as $k => $v) {
			if ($dsid != '') {
				$v['selected'] = '';
				if ($dsid == $v['dsid']) {
					$v['selected'] = 'selected';
				}
			}
			$jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
			$jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
			$strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
			if ($v['selected'] != '') {
				$dsid = $v['dsid'];
				$jml_antri = $v['jml'] . ' <font color=red>' . $v['status'] . '</font>';
				$doctor_id = $v['doctor_id'];
			}
			if ($i == 0) {
				$default_antrian = $v['jml'];
				$default_doctor_id = $v['doctor_id'];
			}
			$i++;
		}
		$strs .= "</select>\r\n";

		$jstr .= "</script>\r\n";


		$nourut = 1;
		if (($jml_antri == "?") && ($default_antrian != "?")) {
			$jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
			$nourut = intval($default_antrian) + 1;
		} elseif ($jml_antri != "?") {
			$nourut = $jml_antri + 1;
			$jml_antri = "<strong>$jml_antri</strong> pasien";
		}

		if ($jml_antri == "?") {
			$jml_antri = '[' . $base->getLang('jadwal tidak terdaftar') . ']';
		}

		// cek dokter
		$d = $this->get_var('d', date('j'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));

		if ($doc_id == '')
			$doc_id = @intval($this->get_var('doctor_id'));
		if ($dsid == '')
			$dsid = @intval($this->get_var('dsid'));
		if ($did == '')
			$did = @intval($this->get_var('did'));
		//die($dsid.'');

		//cek jadwal sebelumnya berdasarkan tanggal dan jam
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b 
							 where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m' 
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir)) 
												 and (select EXTRACT(year from mulai))='$y'  
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc = ($rs_cek->fields['pid'] == $doc_id && $doc_id != '') ? "" . $base->getLang('Dokter sedang berhalangan') . "" : '';

		//dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid 
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs = $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad', $doc_cad, true, false, 0, '');

		$dok_backup = ($str_doc != '') ? "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">" . $base->getLang('Dokter Pengganti') . "</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">" . $str_doc_backup . "</td></tr>" : "";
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
		$DOC_LIST = $rs_drad->getMenu2('doctor_id', $tester_id, true, false, 0, 'id="doctor_id"');
		$DOC_OP = $rs_dradop->getMenu2('doctor_op', $doctor_op, true, false, 0, 'id="doctor_op"');
		$tpl->assign(array(
			'DISABLE_DOCTOR' => ($str_doc != '') ? 'true' : 'false',
			'DID' => $did,
			'VDOKTER' => $str,
			'SESI' => $jstr . $strs,
			'NOURUT' => $nourut,
			'SID' => MYSID,
			'CEK_DOK' => $str_doc,
			'DOC_CADANGAN' => $dok_backup,
			'MM' => $m,
			'DD' => $d,
			'YY' => $y,
			'DDOCTOR_ID' => ($this->get_var('doctor_id') == '' && $default_doctor_id != '') ? $default_doctor_id : $this->get_var('doctor_id'),
			'DDSID' => ($this->get_var('dsid') == '') ? $dsid : $this->get_var('dsid'),
			'DDID' => $did,
			'Ya' => $base->getLang('ya'),
			'Ringkasan_Klinis' => $base->getLang('Resume Klinis'),
			'Luar Brawijaya' => $base->getLang('Luar R.S.'),
			'Inisiatif_Sendiri' => $base->getLang('Inisiatif Sendiri'),
			'Set_Pemeriksaan_Radiologi' => $base->getLang('Set Pemeriksaan Radiologi'),
			'Tidak' => $base->getLang('Tidak'),
			'Permintaan_Test_Cito' => $base->getLang('Permintaan Test Cito'),
			'VANTRI' => $jml_antri,
			'CBDOKTER' => $DOC_LIST,
			'CBDOKTEROP' => $DOC_OP,
		));


		//list dokter radiologi
		$sql = "SELECT a.nama,a.pid FROM list_dokter a,doctor_dept b, department c WHERE a.empid=b.empid AND b.did=c.did AND c.dept_code='rad'";
		$rs = $base->dbquery($sql);
		$tpl->assign('LSTDOKTER', $rs->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox"'));
		//list dokter perujuk
		$sql = "SELECT a.nama,a.pid FROM list_dokter a";
		$rs = $base->dbquery($sql);
		$tpl->assign('DLIST', $rs->getMenu2('rujuk_id', '', true, false, 0, 'class="textbox"'));

		$tpl->Assign('RADIOLOGI', '' . $base->getLang('Set Pemeriksaan Radiologi') . '!');
		$sqlparam = "SELECT * FROM radiologi_setup ORDER BY rsid";
		$rsradio = $base->dbquery($sqlparam);
		$terisi = FALSE;
		$p = $_SESSION['radiologi'];
		$total = 0;
		while (!$rsradio->EOF) {
			$paramid = $p[$rsradio->fields['rsid']];
			if ($paramid) {
				$terisi = TRUE;
				$total += $rsradio->fields['stdprice'];
				$tpl->AssignDynamic('radio', array(
					'VALUE_RADIO_ID' => $rsradio->fields['rsid'],
					'VALUE_RADIO' => $rsradio->fields['jenis_periksa']
				));
				$tpl->parseConcatDynamic('radio');
			}
			$rsradio->moveNext();
		}
		$tpl->assign('VTOTAL', $total);
		if (is_array($p)) {
			$_SESSION['radiologi'] = '';
			unset($_SESSION['radiologi']);
		}
		if (!$terisi) {
			$tpl->assign('radio', '');
		}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_paket_radiotherapy($base){
			
		//if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$from	    = $this->get_var('from');
		$tpl = $base->_get_tpl('patient_radiotherapy_paket.html');
		
		$tpl->defineDynamicBlock('row');
		$pid      = $this->get_var('pid');
		$regpid   = $this->get_var('regpid');
		$rtomid    = $this->get_var('rtomid');
		$temp_now = $this->get_var('temp_now',0); 
		$fgid = $this->get_var('fgid',1);
			
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');
		$weight     = $this->get_var('weight');
		$height_2   = $this->get_var('height_2');
		$bmi        = $this->get_var('bmi');
		$bp         = $this->get_var('bp');
		$pr         = $this->get_var('pr');
		$c_vr       = $this->get_var('c_vr',0);
		$textarea_2 = $this->get_var('textarea_2');
		if($c_vr==0)
		{
			$tpl->assign('VAR_P3',"window.close();");
		}
		else
		{
			$tpl->assign('VAR_P3',"window.opener['frm_rad'].location.replace('?mod=radiologi_detail_inap_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();");
		}
		
	
		if($from=='kasir'){
			$kasir_only = '';
		}else{
			$kasir_only = 'none';
		}
		$sqlcombo = "select b.nama,b.pid	
					FROM doctor_dept a,list_dokter b	
					WHERE a.did=205 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
					ORDER BY nama";
		$rscombo = $base->dbQuery($sqlcombo);
		$vdokter_pemeriksa = $rscombo->getMenu2('tester_id','',false,false,$size=0, ' id="tester_id" class="textbox"');
		
		if($regpid)
		{		
			$hcid = $this->get_patient_default_hcid($base,$regpid);			
			$sqlclass = "select b.class_name,b.hcid	
						FROM hotel_class b	
						WHERE b.is_delete is not true
						ORDER BY b.class_name";						
			$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
		}
		else
		{
			$hcid = "0";
			$sqlclass = "select b.class_name,b.hcid	
					FROM hotel_class b	
					WHERE b.is_delete is not true
					AND hcid = 0
					ORDER BY b.class_name";		
			$periode_date = 'now()';
		}
		
		$rsclass = $base->dbQuery($sqlclass);
		
		$vclass  = $rsclass->getMenu2('hcid',$hcid,false,false,$size=0, ' id="hcid" class="textbox" ');
		
		if(!$ifirm) $ifirm = ""; 
		$upid = 0;


		$dissx 	= 'disabled="disabled"';
			$disss  = "none";

		$tpl->assign(array(
			'MYDATE1'		=> '',
			'DISX'			=> $dissx,
			'DISS'			=> $disss,
			'kasir_only' => $kasir_only,
			'dokter_pemeriksa'  => $base->getLang('Dokter Pemeriksa'),
			'vdokter_pemeriksa' => $vdokter_pemeriksa,
			
			'class'		 => $base->getLang('Kelas'),
			'vclass' 	 => $vclass,
			
			'ifirm'      => $ifirm,
			'diagnosa_s' => $diagnosa_s,
			'diagnosa_o' => $diagnosa_o,
			'diagnosa_a' => $diagnosa_a,
			'diagnosa_p' => $diagnosa_p,
			'bmi'        => $bmi,  
			'bp'         => $bp,  
			'height_2'   => $height_2,  
			'weight'     => $weight,  
			'pr'         => $pr,  
			'textarea_2' => $textarea_2, 
			'regpid'     => $regpid,
			'pid'        => $pid,
			'c_vr'       => $c_vr, 
			'temp_now'   => $temp_now,
			'asalmod'    => $this->get_var('mod'),
			'SUBTOTAL'   => $base->getLang('SUBTOTAL'),
			'NAMA_PASIEN'	=> $base->getLang('Pasien'),
			'VNAMA_PASIEN'     => $this->get_medical_record_id(intval($upid)),
			'Tambah baru'=> $base->getLang('Simpan Radiotherapt Order'),
			'NOCHECK'    => $base->getLang('Tindakan radiotherapy belum dipilih'),
			'NOHARGA_ALERT' => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nSilahkan setting tarifnya terlebih dahulu'),
			'NOHARGA'       => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'     => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
		));
		// ====== END TAMBAHAN
		
	
		//icep 02012014
       		 $tester_id = $this->get_var('doctor_id');
		$doc_op = $this->get_var('doc_op');
        	$sql_drad = "SELECT a.name_real AS doctor,a.pid
					 FROM person a 
						 INNER JOIN emp b ON a.pid=b.pid 
						 INNER JOIN doctor_dept c ON b.empid=c.empid
					 WHERE a.is_doctor='t' AND b.is_discharged='f' 
						   AND a.is_dead='f'
						   AND c.did IN (SELECT did FROM department WHERE LOWER(dept_code)='radioterapi') 
					 ORDER BY a.name_real";
		$rs_drad = $base->dbquery($sql_drad);
		$rs_op = $base->dbquery($sql_drad);
		$DOC_OP = $rs_op->getMenu2('doc_op',$doc_op,true,false,0,'class="textbox" id="doc_op" style="width:250px" ');
		$DOC_LIST = $rs_drad->getMenu2('doctor_id',$tester_id,true,false,0,'class="textbox" id="doctor_id" style="width:250px" ');

		$tpl->Assign(array(
			'VACTION' => $action,
			'PID'	  => $this->get_var('pid'),
			'REGPID'  => $this->get_var('regpid'),
			'FROM'	  => $this->get_var('from'),			
			'VTOTAL'  => 0,
			
			'Diagnosis_Klinik'		=> $base->getLang('Diagnosis Klinik'),
			'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
			'RADIOLOGI'				=> $base->getLang('radiotherapy'),
			'Permintaan_Test_Cito'	=> $base->getLang('Tipe Permintaan Tes Radioterapi'),
			'CITO'					=> $base->getLang('CITO'),
			'Test_radiologi'		=> $base->getLang('tes radioterapi'),
			'tidak_dijamin_perusahaan/asuransi'=>$base->getLang('tidak dijamin perusahaan/asuransi'),
			'Ya'					=>	$base->getLang('Ya'),
			'Tidak'						=>	$base->getLang('Tidak'),
			'Tambah'					=>	$base->getLang('Order'),
			'Tutup'						=>	$base->getLang('Tutup'),
			'Dokter Pemeriksa' =>	$base->getLang('Dokter Pemeriksa'),//icep
			'CBDOKTER'	=> $DOC_LIST,//icep
			'CBDOKTEROP'						=> $DOC_OP,
			'MYDATE1'					=> date('d-m-Y'),
			'vjs'						=> date('H:i:s'),
		));

		$sql = "SELECT 
				pr.prid, 
				pr.paket_nama ,
				(SELECT 
					pt.tarif
				FROM 
					paket_tarif pt
				WHERE 
					pt.prid =  pr.prid and pt.fgid={$fgid} and pt.hcid=0 AND 
						 		pt.tarif > 0
						 LIMIT 1) as vharg
				FROM 
					paket_rawat pr
				WHERE
					pr.is_paket_radiotherapy = 't'";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{	  	
			$tpl->Assign('row','');
			$this->tpl = $tpl;
			return;
		}	
		else
		{

			
			while (!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'PRID'		=> $rs->fields['prid'],
					'PNAME'		=> $rs->fields['paket_nama'],
					'PTARIF' 	=> $rs->fields['vharg']
				));
				$tpl->parseConcatDynamic('row');

				$rs->moveNext();
			}
		}
		
		$this->tpl = $tpl;

	}

	function sub_act_set_radiologi($base)/*{{{*/
	{
		$tipe = $this->get_var('tipe');
		$cmd = $this->get_var('cmd');
		$pid = $this->get_var('pid');
		$p = $this->get_var('p');
		$_SESSION['radiologi'] = $p;
		$url = "?mod=patient_admit_radiologi&tipe=$tipe&cmd=admit_radiologi&pid=$pid&" . MYSID;

		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
		/*die("<script language='javascript'>window.opener.location.replace('$url".MYSID."');window.close();</script>");*/
	}/*}}}*/

	function sub_act_admit_radiologi($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
		$pid = $this->get_var('pid');
		$rsid_arr = $this->get_var('rsid');
		$tstamp = mktime(date('H'), date('i'), date('s'), $this->get_var('mm'), $this->get_var('dd'), $this->get_var('yy'));
		$reg_date = date('Y-m-d H:i:s', $tstamp);
		$date_now = date('Y-m-d');
		$cito = $this->get_var('cito');
		$is_perj = $this->get_var('is_perj');
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
		$perj_pppid = @intval($this->get_var('perj_pppid', '', 'int'));
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END
		$doctor_id = $this->get_var('doctor_id');//icep
		$doc_op = $this->get_var('doctor_op', 'NULL');

		$jumlah_radiotherapy = $this->get_var('jumlah_radiotherapy', 0, 'int');
		$iterasi_radiotherapy = $this->get_var('iterasi_radiotherapy', 0, 'int');
		//nambahin dikdik

		$tpa_id = $this->get_var('tpa_id', '', 'txt');
		$firm_tpa = $this->get_var('firm_tpa', '', 'txt');
		$coorporate = $this->get_var('coorporate', '', 'txt');

		$is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");

		if ($rsid_arr != "") {

			foreach ($rsid_arr as $valrsid) {
				$valrsid;
			}
		}


		if ($valrsid == "" and $cito == "t") {

			die("
			<script language='javascript'>
			alert('Silahkan pilih parameter radiology terlebih dahulu jika cito ya');
			window.history.back(-1);
			</script>
			
		");
		}

		//end dikdik

		$cek = (@intval($pid) == 0) ? '' : $this->check_is_admitted($base, $pid);
		if ($cek != '') {
			$this->tpl = $cek;
			return;
		}

		//ambil regpid yg baru diinput
		$sql = "SELECT nextval('regpatient_regpid_seq')";
		$regpid = $base->dbGetOne($sql);



		// cek tanggal dan jam
		$dreg = date('Y-m-d', $tstamp);
		if (date('Y-m-d', $tstamp) <= $date_now) {
			if ($dreg < $date_now) {
				$this->page_msg = "<script language=javascript>alert(\"" . $base->getLang('Tidak boleh memilih waktu sebelum Hari sekarang') . " ! $dreg : $date_now\");</script>";
				return $this->sub_admit_radiotherapy($base);
			}
		}
		$rujukan = $this->get_var('rujukan');
		if ($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('rujuk_id');
			$ref_spesialis = "";
		} elseif ($rujukan == '2') {  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_ind_per = $this->get_var('individu_perujuk');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
			$ref_spesialis = $this->get_var('specialist_id');
		} elseif ($rujukan == '3') {	//keinginan sendiri
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
			$ref_spesialis = "";
		} elseif($rujukan == '4'){   //keinginan sendiri
            		$ref_dr = "Faskes BPJS";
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
		$sql = "SELECT did FROM department WHERE dept_code='RADIOTERAPI'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		$record = array();
		$record['regpid'] = $regpid;
		$record['pid'] = $pid;
		// autosave perujuk (luar rs)
		if ($rujukan == 2 && $this->get_var('plid') == "") {
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

			if ($rs_cek_perujuk->EOF) {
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

		$record['id_perujuk_luar'] = $this->get_var('plid', $plid);
		$record['current_dept_nr'] = $curr_dept;
		//*RIO* $record['doctor_id']=$doc_id;
		$record['doctor_id'] = $doctor_id; //icep
		$record['reg_date'] = $reg_date;
		$record['referrer_dr'] = $ref_dr;
		$record['reg_procedure'] = $reg_pro;
		$record['referrer_internal_dr'] = $ref_int_dr;
		$record['referrer_name'] = $ref_name;
		$record['referrer_individu_perujuk'] = $ref_ind_per;
		$record['referrer_address'] = $ref_addr;
		$record['rdid'] = $rdid;
		$record['referrer_notes'] = $ref_notes;
		//$record['financial_class']=$pay;
		$record['create_id'] = $create_id;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['status'] = $no_urut; // jadi ke sininya kosong karena nomer_urut gak ada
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
		$record['lahir_bebas'] = (@intval($pid) == 0) ? "'" . $this->get_var('lahir_bebas') . "'" : "";
		// by icep 15-3-12
		$record['mobile_nr_bebas'] = (@intval($pid) == 0) ? $this->get_var('mobile_nr_bebas') : '';
		$record['ph_code_bebas'] = (@intval($pid) == 0) ? $this->get_var('ph_code_bebas') : '';
		$record['ph_nr_bebas'] = (@intval($pid) == 0) ? $this->get_var('ph_nr_bebas') : '';
		$record['kartu_pasien'] = ($this->get_var('kartu_pasien') == 't') ? $this->get_var('kartu_pasien') : 'f'; // add icep 100413
		$record['surat_rujukan'] = $this->get_var('surat_rujuk', 'f');
		$record['firm_txt'] = $this->get_var('firm_txt');

		// promo
		$record['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
		$record['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
		// END - PROMO
		//
		$record['kelurahan_bebas'] = $this->get_var('kelurahan'); //add isal - 11 november 2020
		$record['kecamatan_bebas'] = $this->get_var('kecamatan'); //add isal - 11 november 2020
		$record['kabupaten_bebas'] = $this->get_var('kabupaten'); //add isal - 11 november 2020
		$record['provinsi_bebas'] = $this->get_var('province'); //add isal - 11 november 2020
		$record['addr_zip_bebas'] = $this->get_var('addr_zip'); //add isal - 11 november 2020
		$record['fgid'] = $this->get_var('fgid', 1); //add isal - 11 november 2020
		$record['is_prioritas'] = $this->get_var('is_prioritas', 'f');
		$record['dsid'] = NULL;
		$record['peid'] = NULL;

		$record['no_sep']= $this->get_var('no_sjp');
		$record['tgl_sep']= ($this->get_var('no_sjp') != '' ) ? $this->get_var('tgl_sep').' '.date('H:i:s') : '' ;
		$record['surat_rujukan'] = $this->get_var('surat_rujuk','f');

		$record['tpa_id']			= $tpa_id;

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
		
		$fgid = $this->get_var('fgid', 1); //add isal - 11 november 2020


		// set by kel
		$is_admission = 0;
		foreach ($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if (($v != 38) || ($v != 43) || ($v != 80) || ($v != 96))
				$is_admission = 1;
		}

		if ($is_admission == 1)
			$record['is_admission'] = 'f';
		else
			$record['is_admission'] = 't';

		if ($dreg == $date_now) {
			$record['is_perjanjian'] = ($is_perj != '') ? $is_perj : 'f';
		}

		if (!is_int($doc_id)) {
			$sql = "select * from regpatient where regpid = -1 ";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs, $record);

		}

		//$base->db->debug = false;	# DEBUG 
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$ok = $base->dbquery($sql);
		$rsid_arr = $this->get_var('rsid');
		$read = $this->get_var('read');//icep
		//var_dump($read_arr);

		if (!$ok) {
			$emsg = $base->db->errormsg();
			$base->db->rollBackTrans();
			die($emsg);
			$this->page_msg = ("<script language=javascript>window.alert('" . $base->getLang('Ada Kesalahan pengisian form') . " !');window.location.replace('?mod=patient_select_soap&soap=y&page=identity&pid=" . $pid . "');</script>");
		}

		//$this->myprint_r($rsid_arr);

		if (!empty($rsid_arr)) {
			if ($ok) {

				// Status validasi tidak tergantung tindakan (ifirm_id konstan utk 1 request)
				if (intval($record['ifirm_id']) > 0) {
					$is_valid       = 'f';
					$note_is_closed = 'f';
				} else {
					$is_valid       = 't';
					$note_is_closed = 't';
				}
				$confirm_col = ($is_valid === 't') ? ", confirmation_time" : "";
				$confirm_val = ($is_valid === 't') ? ", NOW()"            : "";

				// Pre-load flag PACS/Ekspertise untuk semua parameter yg diorder
				$rtsFlagMap = array();
				$in_rtsid = implode(',', array_map('intval', $rsid_arr));
				if ($in_rtsid != '') {
					$rsFlag = $base->dbquery("SELECT rtsid, is_pacs, is_ekspertise, jenis_periksa FROM radio_therapy_setup WHERE rtsid IN ($in_rtsid)");
					while (!$rsFlag->EOF) {
						$rtsFlagMap[$rsFlag->fields['rtsid']] = array(
							'is_pacs'       => $rsFlag->fields['is_pacs'],
							'is_ekspertise' => $rsFlag->fields['is_ekspertise'],
							'jenis_periksa' => $rsFlag->fields['jenis_periksa'],
						);
						$rsFlag->moveNext();
					}
				}

				foreach ($rsid_arr as $k => $v) {
					if (!$ok) break;
					$is_notread = 'f';

					// 1 tindakan => 1 master
					$sql_inst = "INSERT INTO radio_therapy_order_mst(regpid, tgl_order, diag_klinik, tester_id, is_valid{$confirm_col})
								VALUES ($regpid, '{$reg_date}', '{$ref_notes}', '{$doctor_id}', '{$is_valid}'{$confirm_val})";
					$ok = $base->dbquery($sql_inst);
					if (!$ok) break;

					// Ambil romid master yang baru saja diinsert
					$rs_romid = $base->dbquery("SELECT currval('radio_therapy_order_mst_rtomid_seq') as maks_romid");
					$romid = $rs_romid->fields['maks_romid'];

					// Detail utk master ini
					$sql = "INSERT INTO radio_therapy_order(regpid, tgl_order, rtsid, modify_id, create_id, rtomid, is_cito, tester_id, is_notread, doc_op, hcid)
							VALUES($regpid, '{$reg_date}', $v, $create_id, $create_id, $romid, '{$cito}', '$doctor_id', '$is_notread', $doc_op, get_effective_hcid(0, $regpid))";
					$ok = $base->dbquery($sql);
					if (!$ok) break;

					// Bridging ke radiologi_order_mst (source='radiotheraphy') jika parameter ber-flag PACS/Ekspertise
					$rtsFlag = isset($rtsFlagMap[$v]) ? $rtsFlagMap[$v] : null;
					if ($ok && $rtsFlag && ($rtsFlag['is_pacs'] == 't' || $rtsFlag['is_ekspertise'] == 't')) {
						$roidnya = $base->dbGetOne("SELECT currval('radio_therapy_order_rtoid_seq')");
						$recRad = array();
						$recRad['regpid']      = $regpid;
						$recRad['tgl_order']   = $reg_date;
						$recRad['diag_klinik'] = $ref_notes;
						$recRad['tester_id']   = ($doctor_id == '' || $doctor_id == 'NULL') ? null : $doctor_id;
						$recRad['perujuk_id']  = ($doctor_id == '' || $doctor_id == 'NULL') ? null : $doctor_id;
						$recRad['no_photo']    = $roidnya; // tautan ke radio_therapy_order (per parameter)
						$recRad['notes']       = $rtsFlag['jenis_periksa'];
						$recRad['source']      = 'radiotheraphy';
						$rsRad  = $base->dbquery("SELECT * FROM radiologi_order_mst WHERE 1=2");
						$sqlRad = $base->db->getInsertSql($rsRad, $recRad);
						$ok = $base->dbquery($sqlRad);
						if (!$ok) break;
					}

					// note_patient PER ORDER 
					$note = array();
					$note['romid']       = $romid;
					$note['regpid']      = $regpid;
					$note['pid']         = $pid;
					$note['src']         = 'radiologi';
					$note['description'] = 'Order ' . $base->getLang('Radiotherapy');
					$note['is_closed']   = $note_is_closed;
					$note['create_id']   = $note['modify_id'] = $create_id;
					$rs_note = $base->dbQuery("select * from note_patient where 1=2");
					$sqli    = $base->db->getInsertSql($rs_note, $note);
					$ok      = $base->dbQuery($sqli);
					if (!$ok) break;
				}

				// ===== BIAYA KARTU PASIEN: TETAP 1x PER KUNJUNGAN (di luar loop) =====
				// >>> Kalau keuangan minta N kali, pindahkan blok ini ke DALAM loop di atas 
				if ($ok && $this->get_var('kartu_pasien') == 't') {
					$tsid_kartu   = $base->dbGetOne("SELECT data::integer FROM configs_rs WHERE confname='tsid_kartu'");
					$periode_date = $this->_get_tanggal_periode_tarif($base, $regpid, 'now()');
					$sql_biaya_adm = "SELECT a.tarif, a.periode_id, b.coaid
						FROM tarif_statis_group a
						JOIN tarif_statis b ON b.tsid = a.tsid
						WHERE a.tsid = $tsid_kartu AND a.fgid = 1 AND a.periode_start <= '$periode_date'
						AND a.is_active IS TRUE AND a.tarif > 0
						ORDER BY a.periode_start LIMIT 1";
					$rs_biaya_adm = $base->dbQuery($sql_biaya_adm);
					if ($rs_biaya_adm->EOF) {
						die("<script language='javascript'>alert('Tarif Kartu Pasien Belum diset , silahkan hubungi bagian keuangan !');window.history.back();</script>");
					}
					$is_dijamin  = (!empty($this->P['ifirm_id'])) ? 't' : 'f';
					$sql_insert  = "INSERT INTO bill_patient_row (coaid, regpid, bphid, bill_id, amount, skb_amount, numcount, discount, description, modify_id, create_id, input_date, sales_rs,
						sales_rs_orig, is_dijamin, periode_id, base_id)
						VALUES (" . $rs_biaya_adm->fields['coaid'] . ", '" . $regpid . "', '1', '14', '" . $rs_biaya_adm->fields['tarif'] . "', '0', '1', '0', 'Kartu Pasien', $create_id, $create_id, 'NOW()',
						'" . $rs_biaya_adm->fields['tarif'] . "', '" . $rs_biaya_adm->fields['tarif'] . "', '" . $is_dijamin . "', " . $rs_biaya_adm->fields['periode_id'] . ", $tsid_kartu)";
					$ok = $base->dbQuery($sql_insert);
				}
			}
		}

		$ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
		$arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);
		if (in_array($this->P['ifirm_id'],$arr_ifirm_bpjs)) {
			//UPDATE VCLAIM 2.0 (03.12.2021)
			// $this-> _add_for_bpjs($base,$this->P['pid'],$newregpid,$this->P['ifirm_id']);
			loadclass('modules.webservice.vclaim');
			$ws_bpjs = new vclaim($base,'_dummy');
			$ws_bpjs->_add_for_bpjs($base,$this->P['pid'], $regpid, $this->P['ifirm_id']);
		}




		if ($base->db->debug) {
			//$base->db->rollBackTrans();
			//die('END OF DEBUG');
		}

		if ($ok) {
			$base->db->commitTrans();

		$ppkid = $this->get_var('ppkid');
				
		$rs_reg = $base->dbquery("SELECT * 
					FROM regpatient a 
					WHERE a.regpid = ".$regpid);
		
		$pid			= $rs_reg->fields['pid'];
		$is_inpatient	= $rs_reg->fields['is_inpatient'];

		$ok  = true;	
		$base->db->beginTrans();		


		$prid = $this->get_var('prid');
		if(!empty($prid))
		{
			foreach ($prid as $key => $value) {

				$rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
									FROM paket_rawat 
									WHERE prid = '.$value);	
				$text_for_bill		= $rs_paket->fields['nama_paket'];	
				$coaid_in			= $rs_paket->fields['coaid'];
				$coaid_out			= $rs_paket->fields['coaid_out'];
				$is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
				$jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];

				$tgl1	= $this->get_var('tgl1',date('d-m-Y'));	
			
				// cek tarif
				$sql = "SELECT tarif
					FROM paket_tarif 
					WHERE prid=".$value." AND hcid = get_effective_hcid(0, $regpid) AND fgid= ".$fgid;
				$rs_tarif = $base->dbQuery($sql);
				$tarif = $rs_tarif->fields['tarif'];
												
		 		$cek_order = $base->dbgetone("select a.regpid from paket_pasien a, regpatient c  where a.regpid = c.regpid AND c.pid = $pid AND a.prid = $value");
				if($cek_order != ''){
					die('<script language="javascript">
					alert("Paket yang sama sudah ada untuk registrasi ini.");
					window.location.replace("?mod=kasir_paket_detail&cmd=daftar_paket_pasien&regpid='.$regpid.'&'.MYSID.'");</script>');
			
				}

				if($is_paket_kunjungan=='t')
				{
					// jika paket kunjungan masukkan ke paket_pasien_kunjungan
					$ppkid_n = $base->dbgetone("SELECT nextval('paket_pasien_kunjungan_ppkid_seq')");
					// var_dump($ppkid);die();
					$rec_kunj = array();
					$rec_kunj['ppkid'] 		= $ppkid_n;
					$rec_kunj['prid'] 		= $value;
					$rec_kunj['pid'] 		= $pid;
					$rec_kunj['status'] 	= 0;
					$rec_kunj['regpid'] 	= $regpid;
					$rec_kunj['tgl_register_paket'] = $tgl1;
					$rec_kunj['create_id'] 	= $this->S['userdata']->pid;
					$rec_kunj['modify_id'] 	= $this->S['userdata']->pid;
					$rec_kunj['hcid'] 		= 0;
					$rec_kunj['ifirm_id'] 	= $ifirm_id;
					$rec_kunj['tarif'] 		= $tarif;
					$rec_kunj['jumlah_kunjungan'] = $jumlah_kunjungan;

					$rs_kunj = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE 1=2");

					$sqli = $base->db->getInsertSql($rs_kunj, $rec_kunj);

					$ok = $base->dbquery($sqli);
				}
				else
				{
					$ppkid_n = 'null';
				}

				// insert ke paket pasien
				$new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
		
				$rec = array();
				$rec['ppid']		= $new_ppid;
				$rec['regpid']		= $regpid;
				$rec['prid']			= $value;
				$rec['text_for_bill']	= $text_for_bill;
				$rec['create_id']		= $_SESSION['userdata']->pid;
				$rec['modify_id']		= $_SESSION['userdata']->pid;
				$rec['hcid']			= 0;
				$rec['amount']			= $tarif;
				$rec['ppkid']			= $ppkid_n;
		
				$sql = "SELECT * FROM paket_pasien WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$rec); 
		
				$ok = $base->dbquery($sqli);
		
				// insert ke bill_patient_row		
				$rec_p = array();
				$rec_p['regpid'] 		= $regpid;
				$rec_p['bphid'] 		= 31;
				$rec_p['bill_id'] 		= $new_ppid;
				$rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
				$rec_p['amount'] 		= $tarif;
				$rec_p['potongan']		= 0;
				$rec_p['real_amount'] 	= $tarif;
				$rec_p['sales_rs'] 		= $tarif;
				$rec_p['sales_rs_orig'] = $tarif;
				$rec_p['numcount'] 		= 1;
				$rec_p['title'] 		= 'Paket Rawat';
				$rec_p['description'] 	= $text_for_bill;
				$rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
				$rec_p['ifirm_id'] 		= $ifirm_id;
				$rec_p['fgid'] 			= $fgid;
				$rec_p['paket_id'] 		= $value;
				$rec_p['base_id'] 		= $value;

				$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sql_i = $base->db->getInsertSql($rs, $rec_p);
				$ok  = $base->dbQuery($sql_i);
			}
		}

		$schedule_number = '';

		$ppkid = array_filter($ppkid);

		if(!empty($ppkid) && is_array($ppkid))
		{
			$sql_pkt = "SELECT * FROM paket_pasien WHERE 1=2";
			$rs_pkt  = $base->dbQuery($sql_pkt);

			$sql_bpr = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs_bpr  = $base->dbQuery($sql_bpr);

			foreach($ppkid as $row => $ppkidval)
			{
			
				$id_kunjungan = $base->dbgetone('select ppkid from paket_pasien_kunjungan where pid = '.$pid.' AND  ppkid = '.$ppkidval);

				// tarif lanjutan = 0
				$tarif = 0;

				if($id_kunjungan == ''){

					$data_perjanjian = $base->dbquery('select * from paket_pasien_perjanjian where pppid = '.$ppkidval);
				
				       	$ppkid_new = $base->dbgetone("SELECT nextval('paket_pasien_kunjungan_ppkid_seq')");     

					$schedule_number = $data_perjanjian->fields['schedule_number'];

					$rec_kunj = array();
					$rec_kunj['ppkid']	    = $ppkid_new;
        	                    	$rec_kunj['pppid']          = $data_perjanjian->fields['pppid'];
                	            	$rec_kunj['prid']           = $data_perjanjian->fields['prid'];
                        	    	$rec_kunj['pid']            = $data_perjanjian->fields['pid'];
	                            	$rec_kunj['status']         = $data_perjanjian->fields['status'];
        	                    	$rec_kunj['regpid']         = $data_perjanjian->fields['regpid'];
                	            	$rec_kunj['tgl_register_paket'] = $data_perjanjian->fields['tgl_register_paket'];
	                            	$rec_kunj['create_id']      = $this->S['userdata']->pid;
        	                    	$rec_kunj['modify_id']      = $this->S['userdata']->pid;
                	            	$rec_kunj['hcid']           = $data_perjanjian->fields['hcid'];
	                            	$rec_kunj['ifirm_id']       = $data_perjanjian->fields['ifirm_id'];
	                            	$rec_kunj['tarif']          = $data_perjanjian->fields['tarif'];
        	                    	$rec_kunj['jumlah_kunjungan'] = $data_perjanjian->fields['jumlah_kunjungan'];

	                            	$rs_kunj   = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE 1=2");

        	                    	$sqli = $base->db->getInsertSql($rs_kunj, $rec_kunj);

					$ok = $base->dbquery($sqli);	

					if($ok){
						$hapus_perjanjian = $base->dbquery("DELETE FROM paket_pasien_perjanjian WHERE pppid = ".$ppkidval);
					}

					$ppkidval	= $ppkid_new;
					$tarif		= $data_perjanjian->fields['tarif'];


				}
					

				$rskunj = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE ppkid = ".$ppkidval);
				$prid 			= $rskunj->fields['prid'];
				$hcid			= $rskunj->fields['hcid'];
				$ifirm_id		= $rskunj->fields['ifirm_id'];
				$pppid			= $rskunj->fields['pppid'];
				$fgid 			= $this->get_patient_fgid($base,$regpid);

				$rs_paket = $base->dbquery('SELECT *, COALESCE(paket_nama_bill,paket_nama) as nama_paket
											FROM paket_rawat 
											WHERE prid = '.$prid);	
				$text_for_bill		= $rs_paket->fields['nama_paket'];	
				$coaid_in			= $rs_paket->fields['coaid'];
				$coaid_out			= $rs_paket->fields['coaid_out'];
				$is_paket_kunjungan = $rs_paket->fields['is_paket_kunjungan'];
				$jumlah_kunjungan 	= $rs_paket->fields['jumlah_paket_kunjungan'];
				
				if($is_inpatient=='t' && $coaid_in =='')
				{
					die("<script language='javascript'>
							alert('Gagal menyimpan. Set COA rawat inap untuk paket ini.');
						</script>");
				}
				if($is_inpatient=='f' && $coaid_out =='')
				{
					die("<script language='javascript'>
							alert('Gagal menyimpan. Set COA rawat jalan untuk paket ini.');
						</script>");
				}
				
				// cek jumlah reg (update status selesai kalau sudah memenuhi jumlah kunjungan)
				$jml_reg = $base->dbgetone("SELECT COUNT(regpid) FROM paket_pasien WHERE ppkid = ".$ppkidval) + 1;
				if($jumlah_kunjungan == $jml_reg){
					$upd_selesai_kunjungan = $base->dbquery("UPDATE paket_pasien_kunjungan SET status = 1 WHERE ppkid = ".$ppkidval);
					$upd_selesai_perjanjian = $base->dbquery("UPDATE paket_pasien_perjanjian SET status = 1 WHERE pppid = ".$rskunj->fields['pppid']) ;
				}
							
				// insert ke paket pasien
				$new_ppid = $base->dbgetone("SELECT nextval('paket_pasien_ppid_seq')");
				
				$rec = array();
				$rec['ppid']			= $new_ppid;
				$rec['regpid']			= $regpid;
				$rec['prid']			= $prid;
				$rec['text_for_bill']	= $text_for_bill;
				$rec['create_id']		= $_SESSION['userdata']->pid;
				$rec['modify_id']		= $_SESSION['userdata']->pid;
				$rec['hcid']			= $add_hcid;
				$rec['amount']			= $tarif;
				$rec['ppkid']			= $ppkidval;
						
				$sql = "SELECT * FROM paket_pasien WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli = $base->db->getInsertSQL($rs,$rec); 
				
				$ok = $base->dbquery($sqli);
				if($ok){
					$hapus_perjanjian = $base->dbquery("DELETE FROM paket_pasien_perjanjian WHERE pppid = ".$pppid);
				}


				// insert ke bill_patient_row		
				$rec_p = array();
				$rec_p['regpid'] 		= $regpid;
				$rec_p['bphid'] 		= 31;
				$rec_p['bill_id'] 		= $new_ppid;
				$rec_p['coaid'] 		= ($is_inpatient=='t') ? $coaid_in : $coaid_out;
				$rec_p['amount'] 		= $tarif;
				$rec_p['potongan']		= 0;
				$rec_p['real_amount'] 	= $tarif;
				$rec_p['sales_rs'] 		= $tarif;
				$rec_p['sales_rs_orig'] = $tarif;
				$rec_p['numcount'] 		= 1;
				$rec_p['title'] 		= 'Paket Rawat';
				$rec_p['description'] 	= $text_for_bill;
				$rec_p['modify_id'] 	= $_SESSION['userdata']->pid;
				$rec_p['create_id'] 	= $_SESSION['userdata']->pid;		
				$rec_p['ifirm_id'] 		= $ifirm_id;
				$rec_p['fgid'] 			= $fgid;
				$rec_p['paket_id'] 		= $prid;
				$rec_p['base_id'] 		= $prid;


				$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$sql_i = $base->db->getInsertSql($rs, $rec_p);
				$ok  = $base->dbQuery($sql_i);
			}

			if($schedule_number != '')
				$update_reg = $base->dbQuery("UPDATE regpatient SET schedule_number = '$schedule_number' WHERE regpid = $regpid");
		}

		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] START
		// hapus baris perjanjian radiotherapy asal (mod=janji_rdt) meski registrasi dilakukan tanpa memilih paket (non-paket)
		if ($perj_pppid > 0)
		{
			$base->dbquery("DELETE FROM paket_pasien_perjanjian WHERE pppid = {$perj_pppid}");
		}
		// BG-232176-Perbaikan_kendala_pasien_perjanjian_saat_sudah_rgistrasi_masih_bisa_edit_dan_reschedule[AI] END

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		} else {
			$base->db->commitTrans();
		}
		} else {
			$e = $base->db->errormsg();
			$this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
			$base->db->rollbackTrans();
			$base->kcfg['soft_error'] = false;
			return $this->sub_admit_radiotherapy($base);
		}

		if($ok){
			$sendHL7 = 0;
                        if (in_array($this->P['ifirm_id'], $arr_ifirm_bpjs)) {
                                $sendHL7 = 1; 
                        }else {
                                $sendHL7 = 1; 
			}

			$is_send_adt = $base->dbQuery("SELECT 1 FROM regpatient WHERE pid = $pid AND is_send_adt IS TRUE LIMIT 1");

			if (!$is_send_adt->EOF) {
			    $sendHL7 = 0;
			}		

			if ($sendHL7 == 1) {
     			 	$adtResult = $this->_send_adt($base, $regpid);
				$msg = $adtResult['message'];
				if (!$adtResult['status']) {
					$this->log_to_file($base, "Error send ADT $msg");
        			}

				$base->dbQuery("UPDATE regpatient SET is_send_adt = 't' WHERE regpid = $regpid");
				$this->log_to_file($base, "Success send ADT $msg");	
    			}
                }



		if ($ok) {
			if ($_SESSION['userdata']->pid == 1)
				echo "Tracer OK";
			LoadClass('modules.person.patient.printpopup');
			$tpr = new PrintPopUp($base, 'do_nothing');
			$tpr->tmp_regpid = $this->Q['regpid'];
			$tpr->sub_print_tracer($base);
		}

		$regnum = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = " . $regpid);
		die('<script language="javascript">
				window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid=' . $pid . '&regpid=' . $regpid . '&regnum=' . $regnum . '&' . MYSID . '\');
			</script>');
	} /*}}}*/

	function sub_act_admit_radiologi_oldicep($base)/*{{{*/
	{
		if ($_SESSION['userdata']->pid == '1')
			$base->db->debug = true;
		$pid = $this->get_var('pid');
		$rsid_arr = $this->get_var('rsid');
		$tstamp = mktime(date('H'), date('i'), date('s'), $this->get_var('mm'), $this->get_var('dd'), $this->get_var('yy'));
		$reg_date = date('Y-m-d H:i:s', $tstamp);
		$date_now = date('Y-m-d');
		$cito = $this->get_var('cito');
		$is_perj = $this->get_var('is_perj');
		$doctor_id = $this->get_var('doctor_id');//icep


		//nambahin dikdik

		if ($rsid_arr != "") {

			foreach ($rsid_arr as $valrsid) {
				$valrsid;
			}
		}


		if ($valrsid == "" and $cito == "t") {

			die("
			<script language='javascript'>
			alert('Silahkan pilih parameter radiology terlebih dahulu jika cito ya');
			window.history.back(-1);
			</script>
			
		");
		}

		//end dikdik

		$cek = (@intval($pid) == 0) ? '' : $this->check_is_admitted($base, $pid);
		if ($cek != '') {
			$this->tpl = $cek;
			return;
		}

		//ambil regpid yg baru diinput
		$sql = "SELECT nextval('regpatient_regpid_seq')";
		$regpid = $base->dbGetOne($sql);

		// cek tanggal dan jam
		$dreg = date('Y-m-d', $tstamp);
		if (date('Y-m-d', $tstamp) <= $date_now) {
			if ($dreg < $date_now) {
				$this->page_msg = "<script language=javascript>alert(\"" . $base->getLang('Tidak boleh memilih waktu sebelum Hari sekarang') . " ! $dreg : $date_now\");</script>";
				return $this->sub_admit_radiologi($base);
			}
		}
		$rujukan = $this->get_var('rujukan');
		if ($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = $this->get_var('rujuk_id');
		} elseif ($rujukan == '2') {  //dr dari luar
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			$rdid = $this->get_var('id_luar');
			$ref_int_dr = "";
		} elseif ($rujukan == '3') {	//keinginan sendiri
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
		$sql = "SELECT did FROM department WHERE dept_code='RADIOTERAPI'";
		$rs = $base->dbquery($sql);
		$curr_dept = $rs->fields['did'];

		$record = array();
		$record['regpid'] = $regpid;
		$record['pid'] = $pid;
		// autosave perujuk (luar rs)
		if ($rujukan == 2 && $this->get_var('plid') == "") {
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

			if ($rs_cek_perujuk->EOF) {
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
		$record['current_dept_nr'] = $curr_dept;
		//*RIO* $record['doctor_id']=$doc_id;
		$record['doctor_id'] = $doctor_id; //icep
		$record['reg_date'] = $reg_date;
		$record['referrer_dr'] = $ref_dr;
		$record['reg_procedure'] = $reg_pro;
		$record['referrer_internal_dr'] = $ref_int_dr;
		$record['referrer_name'] = $ref_name;
		$record['referrer_address'] = $ref_addr;
		$record['rdid'] = $rdid;
		$record['referrer_notes'] = $ref_notes;
		//$record['financial_class']=$pay;
		$record['create_id'] = $create_id;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$record['status'] = $no_urut; // jadi ke sininya kosong karena nomer_urut gak ada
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
		$record['lahir_bebas'] = (@intval($pid) == 0) ? $this->get_var('lahir_bebas_yy') . "-" . $this->get_var('lahir_bebas_mm') . "-" . $this->get_var('lahir_bebas_dd') : "";
		// by icep 15-3-12
		$record['mobile_nr_bebas'] = (@intval($pid) == 0) ? $this->get_var('mobile_nr_bebas') : '';
		$record['ph_code_bebas'] = (@intval($pid) == 0) ? $this->get_var('ph_code_bebas') : '';
		$record['ph_nr_bebas'] = (@intval($pid) == 0) ? $this->get_var('ph_nr_bebas') : '';
		$record['kartu_pasien'] = ($this->get_var('kartu_pasien') == 't') ? $this->get_var('kartu_pasien') : 'f'; // add icep 100413
		//var_dump($this->get_var('mobile_nr_bebas').' '.$this->get_var('ph_code_bebas').' '.$this->get_var('ph_nr_bebas'));
		//die('stop dulu');
		// Sets adodb to converting all PHP nulls to SQL nulls.
		# !!SQL error.
		//defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS', 1);

		// set by kel
		$is_admission = 0;
		foreach ($_SESSION['userdata']->group as $k => $v) {
			// lab, rad,mcu,hemo
			if (($v != 38) || ($v != 43) || ($v != 80) || ($v != 96))
				$is_admission = 1;
		}

		if ($is_admission == 1)
			$record['is_admission'] = 'f';
		else
			$record['is_admission'] = 't';

		if ($dreg == $date_now) {
			$record['is_perjanjian'] = ($is_perj != '') ? $is_perj : 'f';
		}

		if (!is_int($doc_id)) {
			$sql = "select * from regpatient where regpid = -1 ";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs, $record);

		}

		$base->db->debug = false;	# DEBUG 
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$ok = $base->dbquery($sql);
		$rsid_arr = $this->get_var('rsid');
		$read = $this->get_var('read');//icep

		if (!empty($rsid_arr)) {
			if ($ok) {
				// insert into tabel radiologi_order_mst
				// $sql_inst="INSERT INTO radiologi_order_mst(regpid,tgl_order,diag_klinik) VALUES ($regpid,'{$reg_date}','{$ref_notes}')";
				//update icep 020114
				$sql_inst = "INSERT INTO radio_therapy_order_mst(regpid,tgl_order,diag_klinik,tester_id) VALUES ($regpid,'{$reg_date}','{$ref_notes}','{$doctor_id}')";
				$ok = $base->dbquery($sql_inst);

				// Ambil romid yang baru di input
				$sql_romid = "SELECT currval('radiologi_order_mst_romid_seq') as maks_romid";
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
				foreach ($rsid_arr as $k => $v) {
					//*
					$jenis_periksa = $base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid=" . $v);
					echo " rsid=" . $v . " " . $jenis_periksa . " read=" . $read[$k];
					echo "<br/>";//*/
					//jika read=t maka is_notread = f, jika read = f maka is_notread = t, artinya cost_dr nya tidak di isi, saler_rs = amount + potongan
					if ($read[$k] == 't') {
						$is_notread = 'f';
					} else {
						$is_notread = 't';
					}

					if (!$ok)
						break;
					$sql = "INSERT INTO radiologi_order(regpid,tgl_order,rsid,modify_id,create_id,romid,is_cito,tester_id,is_notread) VALUES($regpid,'{$reg_date}',$v,$create_id,$create_id,$romid,'{$cito}','$doctor_id','$is_notread')";
					$ok = $base->dbquery($sql);
				}

				# Di pakai jika tidak ada konfirmasi tindakan
				$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
				if ($cek_ada_konfirmasi == 'f') {
					$recConfirm['is_valid'] = 't';
					$sql = "select * from radiologi_order_mst where romid = $romid";
					$rs = $base->dbquery($sql);
					$sqli = $base->db->getUpdateSql($rs, $recConfirm);
					if ($ok)
						$ok = $base->dbQuery($sqli);
					$note['is_closed'] = 't';
				}

				// insert into note_pasien
				$note['romid'] = $romid;
				$note['regpid'] = $regpid;
				$note['pid'] = $pid;
				$note['src'] = 'radiologi';
				$note['description'] = 'Order ' . $base->getLang('Radiologi') . '';
				$note['create_id'] = $note['modify_id'] = $create_id;

				$sql = "select * from note_patient where 1=2";
				$rs_note = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs_note, $note);
				if ($ok)
					$ok = $base->dbQuery($sqli);

			}

		}

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}

		if ($ok) {
			$base->db->commitTrans();
		} else {
			$e = $base->db->errormsg();
			$this->page_msg = "<script language=javascript>alert('Error: $e');</script>";
			$base->db->rollbackTrans();
			$base->kcfg['soft_error'] = false;
			return $this->sub_admit_radiologi($base);
		}

		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=" . $pid . "&regpid=" . $regpid . "&" . MYSID . "');</script>");/*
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

		if ($this->errmsg != '') {
			$tpl->assign('ERRMSG', $this->errmsg . "<br>");
		} else {
			$tpl->assign('ERRMSG', "");
		}

		$regpid = $this->get_var('regpid');
		$regpid = @intval($regpid);

		$sql = "SELECT a.*,c.name_real,c.name_marga,d.name_formal,
            (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
            (SELECT f.class_name||', room '||g.room_prefix||' bed '||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c, department d
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";
		$rs = $base->dbquery($sql);
		if ($rs->EOF) {
			$this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
			return;
		}

		$sql = "SELECT b.tdkname,b.ptiid
            FROM poly_tdk_sub a,poly_tdk_list b 
            WHERE a.ptsid=b.ptsid AND a.did='{$rs->fields['current_dept_nr']}'";
		$rs2 = $base->dbquery($sql);
		$tdk = $rs2->getMenu2('ptiid', '', false, false, 0, 'class=textbox');

		$tpl->assign(array(
			'NOREG' => $this->get_admit_id($rs->fields['regpid']),
			'VNOREG' => $this->get_medical_record_id($rs->fields['pid']),
			'NAME_UNIT' => $rs->fields['name_formal'],
			'NAME_REAL' => $rs->fields['name_real'],
			'NAME_FAMILY' => $rs->fields['name_marga'],
			'RUANG' => $rs->fields['namabed'],
			'DOCTOR_ID' => $rs->fields['doctor_id'],
			'TINDAK' => $tdk,
			'REGPID' => $regpid,
			'PID' => $this->get_var('pid'),
			'SID' => MYSID,
			'NAME_DOKTER' => $rs->fields['nama_dokter']
		));

		$sql = "SELECT a.*,b.*,c.name_real,d.name_formal,e.tdkname
						FROM regpatient a,patient_registrasi_lab b,person c,department d,poly_tdk_list e
						WHERE 
            (a.regpid={$regpid} AND a.regpid=b.regpid AND a.doctor_id=c.pid 
             AND a.current_dept_nr=d.did AND b.ptiid=e.ptiid)
            ORDER BY b.tgl_registrasi_lab";
		$rs = $base->dbquery($sql);
		$this->_fill_static_registrasi_radiologi($base, $tpl);
		//list registrasi_lab
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) {
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT', $l);

		if ($rs->EOF) {
			$tpl->assign('row', '');
		}
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'KDID' => $rs->fields['kdid'],
				'REGPID' => $regpid,
				'DATE' => $d->dbtstamp2string($rs->fields['tgl_registrasi_lab']),
				'ACT' => '&nbsp;' . $rs->fields['tdkname'],
				'NOTE' => '&nbsp;' . $rs->fields['diagnosa'],
				'TIME' => $rs->userTimeStamp($rs->fields['tgl_registrasi_lab'], 'H:i'),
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
		$tpl2 = $base->_get_tpl('patient_radiologi_form.html'); // SENIN
		$tpl2->defineDynamicBlock('row');
		$ifirm_id = $this->get_var('ifirm_id');

		$tpl2->Assign(array(
			'PID' => $this->get_var('pid'),
			'TIPE' => $this->get_var('tipe'),
			'Nama_Pasien' => $base->getLang('Nama Pasien'),
			'Alamat' => $base->getLang('Alamat'),
			'No.Rekam_Medis' => $base->getLang('No. rekam medis'),
			'KETERANGAN' => $base->getLang('keterangan'),
			'Untuk_Pemesanan_item_yang_berwarna_merah_memerlukan_perjanjian_terlebih_dahulu,_silahkan_hubungi_unit_radiologi_bersangkutan' => $base->getLang('Untuk pemesanan item yang berwarna merah memerlukan perjanjian terlebih dahulu, silahkan hubungi unit radiologi bersangkutan'),
			'Tutup' => $base->getLang('tutup'),
		));
		//sql header
		$pid = $this->get_var('pid');
		$sql = "SELECT name_real,name_family,addr_str FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF) {
			$tpl2->assign(array(
				'VNORM' => $this->get_medical_record_id($pid),
				'VNPASIEN' => ucwords($rs->fields['name_real'] . ' ' . $rs->fields['name_family']),
				'VALAMAT' => $rs->fields['addr_str']
			));
		}
		//lab test group
		if ($ifirm_id != "") {
			$sql_except = "(select b.service_id from insurance_exception b where b.bphid=5 and b.ifirm_id=$ifirm_id and b.service_id=a.rsid) as except,";
			//echo $ifirm_id;
		}
		$sql = "SELECT $sql_except
			a.rsid,c.rad_group_name || ' - ' || a.jenis_periksa as jenis_periksa,a.stdprice,a.stdprice_p,a.is_reserve 
			FROM radiologi_setup a, radiologi_group c
			WHERE a.rgrid=c.rgrid
			ORDER BY c.rad_group_name,a.jenis_periksa";//echo $sql;
		$rs = $base->dbquery($sql);
		if ($rs->EOF) {
			$tpl2->Assign('row', '');
			$this->tpl = $tpl2;
			return;
		}
		$tpl3 = $base->_get_tpl('patient_radiologi_group.html');
		$tpl3->defineDynamicBlock('row');
		$maxelement = 0;
		while (!$rs->EOF) {
			if ($rs->fields['is_reserve'] == "t") {
				$disable = "";
				$bgcolor = "#FE9576";
			} else {
				$disable = "";
				$bgcolor = "#F5F5F5";
			}
			$tpl3->assign('GROUP', $base->getLang('Nama Pemeriksaan'));
			$tpl3->assignDynamic('row', array(
				'EXCEPT' => $rs->fields['except'] != "" ? $rs->fields['jenis_periksa'] : "",
				'RADIO' => $rs->fields['jenis_periksa'],
				'DISABLE' => $disable,
				'BGCOLOR' => $bgcolor,
				'RSID' => $rs->fields['rsid'],
				'VHRG' => (empty($ifirm_id)) ? $rs->fields['stdprice'] : $rs->fields['stdprice_p']
			));
			$tpl3->parseConcatDynamic('row');
			$rs->moveNext();
			$maxelement++;
		}
		$tpl2->assign('MAXELEMENT', $maxelement);
		$tpl2->assignDynamic('row', 'P', $tpl3->parsedPage());
		return $tpl2->parsedPage();
	}/*}}}*/

	function _fill_static_registrasi_radiologi($base, &$tpl)/*{{{*/
	{
		$cury = date('Y', time());
		$sy = $cury - 1;
		$ey = $cury + 1;

		$jml = $this->Get_Jumlah_Antri_Radiologi($base);
		$num = $jml + 1;

		$sql = "SELECT * FROM department WHERE dept_code='rad'";
		$rs = $base->dbquery($sql);

		$d = $this->get_var('d', date('j'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));

		if ($d && $m && $y)
			$tstamp = mktime(date('G'), 0, 0, $m, $d, $y);

		$dates = getdate($tstamp);
		$numday = $dates['wday'];


		$tpl->assign(array(

			'LIHAT_JADWAL_DOKTER' => $base->getLang('Lihat Jadwal Dokter'),
			'REGISTRASI' => $base->getLang('REGISTRASI RADIOTHERAPY'),
			'PID' => $this->get_var('pid'),
			'SESI' => $rs->fields['start_hour'] . ' - ' . $rs->fields['end_hour'],
			'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
			'VANTRI' => ' ' . $jml,
			'DID' => $rs->fields['did'],
			'NOURUT' => $num,
			'VNUMDAY' => $numday,
			'DAY' => $d,
			'MONTH' => $m,
			'YEAR' => $y,
			'DATENOW' => dateparse::get_combo_option_date(date('d', time())),
			'MONTHNOW' => dateparse::get_combo_option_month(date('m', time())),
			'YEARNOW' => dateparse::get_combo_option_year($cury, $sy, $ey),
			'TIMENOW' => date('H:i', time()),
			'SAVE' => $base->getLang('Simpan'),
			'TUTUP' => $base->getLang('Tutup'),
			'Dokter Pemeriksa' => $base->getLang('Dokter Pemeriksa'),//icep
			'SID' => MYSID
		));
	}/*}}}*/

	function sub_add_registrasi_radiologi($base)/*{{{*/
	{
		$doctor_id = $this->get_var('doctor_id');
		$regpid = $this->get_var('regpid');
		$tm = $this->get_var('tgl') . '-' . $this->get_var('bln') . '-' . $this->get_var('thn') . ' ' . $this->get_var('waktu');

		$sql = "SELECT * FROM patient_registrasi_lab WHERE 1=2";
		$rs = $base->dbquery($sql);
		$tm = $rs->UserTimeStamp($tm);
		if ($tm == '')
			$tm = date('Y-m-d H:i', time());

		$record = array();
		$record['tgl_registrasi_lab'] = $tm;
		$record['ptiid'] = $this->get_var('ptiid');
		$record['regpid'] = $this->get_var('regpid');
		$record['doctor_id'] = $this->get_var('doctor_id');
		$record['diagnosa'] = $this->get_var('diagnosa');
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;

		$sql = $base->db->getInsertSQL($rs, $record);

		$base->kcfg['soft_error'] = TRUE;
		$base->dbquery($sql);
		$base->kcfg['soft_error'] = FALSE;

		if ($rs == false) {
			$this->errmsg = $base->getLang('Kesalahan Insert.');
		}
		return $this->sub_list_registrasi_lab($base);
	}/*}}}*/

	function _send_adt($base, $regpid){		
		$rs_px = $base->dbQuery("SELECT a.pid, b.name_real as nama_pasien, b.addr_str1, b.kecamatan, b.kelurahan, b.kabupaten, b.addr_province, b.contact_zip,
                                                                to_char(b.date_birth, 'YYYYMMDD') AS birth_date, c.pid as pid_dokter, c.name_real as nama_dokter, b.mobile_nr1,
                                                                UPPER(b.sex) as sex, b.status, b.nat_id_nr
                                                                FROM regpatient a
                                                                JOIN person b ON a.pid = b.pid
                                                                JOIN person c ON a.doctor_id = c.pid WHERE regpid = $regpid");
                // Timestamp sekarang (untuk MSH dan nama file)
                $timestamp = date("YmdHis");

		$nama = $rs_px->fields['nama_pasien']; // contoh: "NI NYOMAN SUARTARI"
                $parts = explode(' ', $nama);
		if (count($parts) === 1) {
		    // hanya 1 kata -> duplikasi, contoh "MAMAN" jadi "MAMAN^MAMAN"
		    $prefix = $parts[0];
		    $nama_utama = $parts[0];
		} else {
		    $prefix = array_shift($parts);
		    $nama_utama = implode(' ', $parts);
		} 
                $nama_hl7 = $nama_utama . '^' . $prefix;

		$nama_dokter = $rs_px->fields['nama_dokter'];
		$parts_dr = explode(' ', trim($nama_dokter));
                if (count($parts_dr) === 1) {
 		    $prefix_dr = $parts_dr[0];
		    $nama_utama_dr = $parts_dr[0];
		} else {
		    $prefix_dr = array_shift($parts_dr);
		    $nama_utama_dr = implode(' ', $parts_dr);
		} 
                $nama_hl7_dr = $nama_utama_dr . '^' . $prefix_dr;

		switch ($rs_px->fields['status']) {
			case 'Tidak Menikah':
				$status_nikah = 'S';		
				break;
	 	       	case 'Belum Nikah':
				$status_nikah = 'S'; // Single
				break;
		        case 'Menikah':
				$status_nikah = 'M'; // Married
				break;
		        case 'Janda':
				$status_nikah = 'W'; // Widowe
				break;
        		case 'Duda':
				$status_nikah = 'D'; // Divorced
				break;
        		default:
				$status_nikah = 'U'; // Unknown / kosong
				break;
    		}

                // Isi HL7 message
                $hl7_message = "MSH|^~\&|HIS|SentraMedika|Teramedik|Hospital|$timestamp||ADT^A04|MSG00004|D|2.5\r";
                $hl7_message .= "EVN|A04|$timestamp\r";
                $hl7_message .= "PID|MR-MOS".$rs_px->fields['pid']."||".$rs_px->fields['pid']."^^^HOSPITAL^MR||".$nama_hl7."||".$rs_px->fields['birth_date']."|".$rs_px->fields['sex']."|||".$rs_px->fields['addr_str1']."^^".$rs_px->fields['kabupaten']."^".$rs_px->fields['addr_province']."^".$rs_px->fields['contact_zip']."^ID||".$rs_px->fields['mobile_nr1']."|||".$status_nikah."||ABC-8768768|".$rs_px->fields['nat_id_nr']."\r";
                $hl7_message .= "PV1|1|I|||||".abs($rs_px->fields['pid_dokter'])."^".$nama_hl7_dr."|||MED||||||||||||||||||||||||||||||||";

                $response = $this->_sendHL7($_SERVER['SERVER_ADDR'], 3006, $hl7_message);

		$result = json_decode($response, true);

		if (!$result) {
		    return [
		        'status' => 0,
		        'message' => 'Invalid response from HL7 service',
		        'raw' => $response
	    	    ];
		}

		if (isset($result['error'])) {
		    return [
		        'status' => 0,
		        'message' => $result['error']
    		    ];
		}

		return [
		    'status' => 1,
		    'message' => 'HL7 sent successfully',
		    'response' => $result['response'] ? $result['response'] : ''
		]; 
        }

	function _sendHL7($host, $port, $hl7Message) {
 		$endpoint = "http://$host:$port/send";

	    	$postdata = json_encode([
        		'hl7' => $hl7Message
    		]);

    		$ch = curl_init($endpoint);

    		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    		curl_setopt($ch, CURLOPT_POST, true);
    		curl_setopt($ch, CURLOPT_POSTFIELDS, $postdata);
    		curl_setopt($ch, CURLOPT_HTTPHEADER, [
        		'Content-Type: application/json',
        		'Content-Length: ' . strlen($postdata)
    		]);
    		curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    		$response = curl_exec($ch);

    		// curl error
    		if (curl_errno($ch)) {
	        	$error = curl_error($ch);
		        curl_close($ch);

		        return json_encode([
		            'error' => 'CURL Error: ' . $error
		        ]);
    		}

		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		// non 200 response
    		if ($httpCode != 200) {
		        return json_encode([
		            'error' => 'HTTP Error ' . $httpCode,
		            'response' => $response
        		]);
    		}

	    	return $response;
	}

	//=======================static================
	function Get_Jumlah_Antri_Radiologi($base)/*{{{*/
	{
		$sql = "SELECT COUNT(a.roid) 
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

	function log_to_file($base, $message) {
	    	$dir = $base->kcfg['basedir'];  // Direktori root aplikasi, misalnya /var/www/html/
    		$log_relative_path = "logs_hl7/hl7_" . date('Ymd') . ".log";
		$log_full_path = $dir . $log_relative_path;

    		$log_folder = dirname($log_full_path);
    		if (!is_dir($log_folder)) {
		        mkdir($log_folder, 0777, true); // Buat folder logs jika belum ada
    		}

    		$time = date('Y-m-d H:i:s');
		file_put_contents($log_full_path, "[$time] $message\n", FILE_APPEND);
	}

}
?>
