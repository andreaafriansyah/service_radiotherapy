<?php
/**
 * @author MegaLoman
 * created by developer <developer@yahoo.com> 29 Aug 2015 10:32 WIB
 */
loadClass('navbar.teranavbar');
loadClass('dateparse');
// loadClass('modules.person');

class Ranap_pengkajian extends Modules {
	var $tpl = "";
	var $modname = "Ranap Pengkajian";
	var $page_msg = "";

	//parameter 'base' is a caller class that extends base class
	function ranap_pengkajian(&$base, $submenu = "") /*{{{*/ {
		if (!defined("BASE_LOADED")) {
			die("Ranap Pengkajian: base class not loaded");
		}

		//run parent's constructor
		$this->Modules();

		if (method_exists($this, "sub_$submenu")) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else {
			htmldie("ranap_pengkajian: no submenu '$submenu' function");
		}

		return $this;
	} /*}}}*/

	function sub_controller($base) /*{{{*/ {
		$submenu = $this->get_var('cmd');

		if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else {
			return $this->sub_view_flow($base);
		}

	} /*}}}*/

	function sub_pengkajian_rawat_inap($base) /*{{{*/ {

		$tpl = $base->_get_tpl('pengkajian_rawat_inap.html');

		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_perawat_asesmen_edukasi($base) /*{{{*/ {

		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_asesmen_edukasi.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tpl->defineDynamicBlock('kebutuhanedukasi');
		
		$sql = "select * from edukasi_pasien_terintegrasi where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";	
		$rsp = $base->dbquery($sqlp);
		$rsp1 = $base->dbquery($sqlp);
		$rsp2 = $base->dbquery($sqlp);
		$rsp3 = $base->dbquery($sqlp);
		$rsp4 = $base->dbquery($sqlp);
		$rsp5 = $base->dbquery($sqlp);
		$rsp6 = $base->dbquery($sqlp);
		$rsp7 = $base->dbquery($sqlp);
		$rsp8 = $base->dbquery($sqlp);
		$rsp9 = $base->dbquery($sqlp);
		$rsp10 = $base->dbquery($sqlp);
		$rsp11 = $base->dbquery($sqlp);
		$rsp12 = $base->dbquery($sqlp);
		$rsp13 = $base->dbquery($sqlp);
		$rsp14 = $base->dbquery($sqlp);
		$hak = $rs->fields['nama_edukator_hak'] == '' ? $rsp->getMenu2('nama_edukator_hak', $user, true, false, 0, 'class="textbox"') : $rsp->getMenu2('nama_edukator_hak', $rs->fields['nama_edukator_hak'], true, false, 0, 'class="textbox"');
		$penyakit = $rs->fields['nama_edukator_penyakit'] == '' ? $rsp1->getMenu2('nama_edukator_penyakit', $user, true, false, 0, 'class="textbox"') : $rsp1->getMenu2('nama_edukator_penyakit', $rs->fields['nama_edukator_penyakit'], true, false, 0, 'class="textbox"');
		$layanan = $rs->fields['nama_edukator_layanan'] == '' ? $rsp2->getMenu2('nama_edukator_layanan', $user, true, false, 0, 'class="textbox"') : $rsp2->getMenu2('nama_edukator_layanan', $rs->fields['nama_edukator_layanan'], true, false, 0, 'class="textbox"');
		$nyeri = $rs->fields['nama_edukator_nyeri'] == '' ? $rsp3->getMenu2('nama_edukator_nyeri', $user, true, false, 0, 'class="textbox"') : $rsp3->getMenu2('nama_edukator_nyeri', $rs->fields['nama_edukator_nyeri'], true, false, 0, 'class="textbox"');
		$orientasi = $rs->fields['nama_edukator_orientasi'] == '' ? $rsp4->getMenu2('nama_edukator_orientasi', $user, true, false, 0, 'class="textbox"') : $rsp4->getMenu2('nama_edukator_orientasi', $rs->fields['nama_edukator_orientasi'], true, false, 0, 'class="textbox"');
		$peralatan = $rs->fields['nama_edukator_peralatan'] == '' ? $rsp5->getMenu2('nama_edukator_peralatan', $user, true, false, 0, 'class="textbox"') : $rsp5->getMenu2('nama_edukator_peralatan', $rs->fields['nama_edukator_peralatan'], true, false, 0, 'class="textbox"');
		$keselamatan = $rs->fields['nama_edukator_keselamatan'] == '' ? $rsp6->getMenu2('nama_edukator_keselamatan', $user, true, false, 0, 'class="textbox"') : $rsp6->getMenu2('nama_edukator_keselamatan', $rs->fields['nama_edukator_keselamatan'], true, false, 0, 'class="textbox"');
		$teknik = $rs->fields['nama_edukator_teknik'] == '' ? $rsp7->getMenu2('nama_edukator_teknik', $user, true, false, 0, 'class="textbox"') : $rsp7->getMenu2('nama_edukator_teknik', $rs->fields['nama_edukator_teknik'], true, false, 0, 'class="textbox"');
		$diit = $rs->fields['nama_edukator_diit'] == '' ? $rsp8->getMenu2('nama_edukator_diit', $user, true, false, 0, 'class="textbox"') : $rsp8->getMenu2('nama_edukator_diit', $rs->fields['nama_edukator_diit'], true, false, 0, 'class="textbox"');
		$obat = $rs->fields['nama_edukator_obat'] == '' ? $rsp9->getMenu2('nama_edukator_obat', $user, true, false, 0, 'class="textbox"') : $rsp9->getMenu2('nama_edukator_obat', $rs->fields['nama_edukator_obat'], true, false, 0, 'class="textbox"');
		$ponek = $rs->fields['nama_edukator_ponek'] == '' ? $rsp10->getMenu2('nama_edukator_ponek', $user, true, false, 0, 'class="textbox"') : $rsp10->getMenu2('nama_edukator_ponek', $rs->fields['nama_edukator_ponek'], true, false, 0, 'class="textbox"');
		$bina = $rs->fields['nama_edukator_bina'] == '' ? $rsp11->getMenu2('nama_edukator_bina', $user, true, false, 0, 'class="textbox"') : $rsp11->getMenu2('nama_edukator_bina', $rs->fields['nama_edukator_bina'], true, false, 0, 'class="textbox"');
		$adl = $rs->fields['nama_edukator_adl'] == '' ? $rsp12->getMenu2('nama_edukator_adl', $user, true, false, 0, 'class="textbox"') : $rsp12->getMenu2('nama_edukator_adl', $rs->fields['nama_edukator_adl'], true, false, 0, 'class="textbox"');
		$mobilisasi = $rs->fields['nama_edukator_mobilisasi'] == '' ? $rsp13->getMenu2('nama_edukator_mobilisasi', $user, true, false, 0, 'class="textbox"') : $rsp13->getMenu2('nama_edukator_mobilisasi', $rs->fields['nama_edukator_mobilisasi'], true, false, 0, 'class="textbox"');
		$nm_edktr = '<option value=""></option>';
		while (!$rsp14->EOF ) {
			if($rsp14->fields['pid']==$user){
				$nm_edktr .= '<option value="' . $rsp14->fields['pid'] . '" selected>' . $rsp14->fields['name_real'] . '</option>';
			}else{
				$nm_edktr .= '<option value="' . $rsp14->fields['pid'] . '">' . $rsp14->fields['name_real'] . '</option>';
			}
			$rsp14->moveNext();
		}
		
		$tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
		
		if (!$rs->EOF)
		{
			$sqla = "SELECT * FROM add_edukasi_pasien_terintegrasi  WHERE regpid=".$regpid." ";
			$rsa = $base->dbQuery($sqla);
			
			if ($rsa->EOF) {
			$tpl->assign('kebutuhanedukasi', '');
			}
			$no = 0;
			$angka = 19;
			while (!$rsa->EOF) {
			$no++;
			$angka++;
			$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";	
			$rsp = $base->dbquery($sqlp);
			$nama_edukator = $rsa->fields['nama_edukator'] == '' ? $rsp->getMenu2('nama_edukator[]', $user, true, false, 0, 'class="textbox" id="nama_edukator_'+lastRow+'"') : $rsp->getMenu2('nama_edukator[]', $rsa->fields['nama_edukator'], true, false, 0, 'class="textbox" id="nama_edukator_'+lastRow+'"');
			$tpl->assignDynamic('kebutuhanedukasi', array(
				'NO'	=> $no,
				'ANGKA'	=> $angka,
				'TGL EDU'	=> $rsa->fields['tgl_edu'] == '' ? '' : date('d-m-Y',strtotime($rsa->fields['tgl_edu'])),
				'TGL EVAL'	=> $rsa->fields['tgl_eval'] == '' ? '' : date('d-m-Y',strtotime($rsa->fields['tgl_eval'])),
				'KEBUTUHAN EDUKASI'	=> $rsa->fields['kebutuhan_edukasi'],
				'DRS'	=> $rsa->fields['durasi'],
				'NM SSR'	=> $rsa->fields['nama_sasaran'],
				'TTD SSR'	=> $rsa->fields['ttd_sasaran'],
				'NM EDKTR'	=> $nama_edukator,
				'TTD EDKTR'	=> $rsa->fields['ttd_edukator'],
				'IS_KE'	=> ($rsa->fields['is_ke']=='t') ? 'checked':'',
				'SE_1'	=> ($rsa->fields['se']=='l') ? 'checked':'',
				'SE_2'	=> ($rsa->fields['se']=='a') ? 'checked':'',
				'ME_1'	=> ($rsa->fields['me']=='w') ? 'checked':'',
				'ME_2'	=> ($rsa->fields['me']=='c') ? 'checked':'',
				'ME_3'	=> ($rsa->fields['me']=='d') ? 'checked':'',
				'TPA_1'	=> ($rsa->fields['tpa']=='sm') ? 'checked':'',
				'TPA_2'	=> ($rsa->fields['tpa']=='eu') ? 'checked':'',
				'TPA_3'	=> ($rsa->fields['tpa']=='hb') ? 'checked':'',
				'EVAL_1'	=> ($rsa->fields['evaluasi']=='re') ? 'checked':'',
				'EVAL_2'	=> ($rsa->fields['evaluasi']=='rd') ? 'checked':'',
				'EVAL_3'	=> ($rsa->fields['evaluasi']=='sm') ? 'checked':'',
					
			));
			$tpl->parseConcatDynamic('kebutuhanedukasi');
			$rsa->moveNext();
			}
			
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				)
			);
		}else{
			$sqla = "SELECT * FROM add_edukasi_pasien_terintegrasi  WHERE regpid=".$regpid." ";
			$rsa = $base->dbQuery($sqla);
			
			
			if ($rsa->EOF) {
			$tpl->assign('kebutuhanedukasi', '');
			}
			$tpl->Assign(array(
				'vmode'					=> 'add',
				)
			);
		}
		$tpl->assign(array(
			'NO'			=> $no,
			'NAMA EDUKATOR'	=> $nm_edktr,
			'TGL EDU HAK'	=> $rs->fields['tgl_edu_hak'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_hak'])),
			'TGL EVAL HAK'	=> $rs->fields['tgl_eval_hak'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_hak'])),
			'TGL EDU PNYKT'	=> $rs->fields['tgl_edu_penyakit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_penyakit'])),
			'TGL EVAL PNYKT'	=> $rs->fields['tgl_eval_penyakit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_penyakit'])),
			'TGL EDU LYN'	=> $rs->fields['tgl_edu_layanan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_layanan'])),
			'TGL EVAL LYN'	=> $rs->fields['tgl_eval_layanan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_layanan'])),
			'TGL EDU NYERI'	=> $rs->fields['tgl_edu_nyeri'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_nyeri'])),
			'TGL EVAL NYERI'	=> $rs->fields['tgl_eval_nyeri'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_nyeri'])),
			'TGL EDU ORNTS'	=> $rs->fields['tgl_edu_orientasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_orientasi'])),
			'TGL EVAL ORNTS'	=> $rs->fields['tgl_eval_orientasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_orientasi'])),
			'TGL EDU PERALATAN'	=> $rs->fields['tgl_edu_peralatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_peralatan'])),
			'TGL EVAL PERALATAN'	=> $rs->fields['tgl_eval_peralatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_peralatan'])),
			'TGL EDU KSLMTN'	=> $rs->fields['tgl_edu_keselamatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_keselamatan'])),
			'TGL EVAL KSLMTN'	=> $rs->fields['tgl_eval_keselamatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_keselamatan'])),
			'TGL EDU TKN'	=> $rs->fields['tgl_edu_teknik'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_teknik'])),
			'TGL EVAL TKN'	=> $rs->fields['tgl_eval_teknik'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_teknik'])),
			'TGL EDU DIIT'	=> $rs->fields['tgl_edu_diit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_diit'])),
			'TGL EVAL DIIT'	=> $rs->fields['tgl_eval_diit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_diit'])),
			'TGL EDU OBAT'	=> $rs->fields['tgl_edu_obat'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_obat'])),
			'TGL EVAL OBAT'	=> $rs->fields['tgl_eval_obat'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_obat'])),
			'TGL EDU PONEK'	=> $rs->fields['tgl_edu_ponek'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_ponek'])),
			'TGL EVAL PONEK'	=> $rs->fields['tgl_eval_ponek'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_ponek'])),
			'TGL EDU BINA'	=> $rs->fields['tgl_edu_bina'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_bina'])),
			'TGL EVAL BINA'	=> $rs->fields['tgl_eval_bina'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_bina'])),
			'TGL EDU ADL'	=> $rs->fields['tgl_edu_adl'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_adl'])),
			'TGL EVAL ADL'	=> $rs->fields['tgl_eval_adl'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_adl'])),
			'TGL EDU MBL'	=> $rs->fields['tgl_edu_mobilisasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_mobilisasi'])),
			'TGL EVAL MBL'	=> $rs->fields['tgl_eval_mobilisasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_mobilisasi'])),
			'TGL EDU LAIN'	=> $rs->fields['tgl_edu_lain'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_lain'])),
			'TGL EVAL LAIN'	=> $rs->fields['tgl_eval_lain'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_lain'])),
			'TGL EDU 21'	=> $rs->fields['tgl_edu_21'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_21'])),
			'TGL EVAL 21'	=> $rs->fields['tgl_eval_21'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_21'])),
			'TGL EDU 22'	=> $rs->fields['tgl_edu_22'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_22'])),
			'TGL EVAL 22'	=> $rs->fields['tgl_eval_22'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_22'])),
			'B DAERAH'	=> $rs->fields['b_daerah'],
			'B LAIN LAIN'	=> $rs->fields['b_lain_lain'],
			'NILAI MAKANAN'	=> $rs->fields['nilai_makanan'],
			'NILAI TEMPAT'	=> $rs->fields['nilai_tempat'],
			'NILAI WAKTU'	=> $rs->fields['nilai_waktu'],
			'DRS HAK'	=> $rs->fields['durasi_hak'],
			'DRS PNYKT'	=> $rs->fields['durasi_penyakit'],
			'NM SSRN HAK'	=> $rs->fields['nama_sasaran_hak'],
			'NM SSRN PNYKT'	=> $rs->fields['nama_sasaran_penyakit'],
			'TTD SSRN HAK'	=> $rs->fields['ttd_sasaran_hak'],
			'TTD SSRN PNYKT'	=> $rs->fields['ttd_sasaran_penyakit'],
			'NM EDKTR HAK'	=> $hak,
			'NM EDKTR PNYKT'	=> $penyakit,
			'TTD EDKTR HAK'	=> $rs->fields['ttd_edukator_hak'],
			'TTD EDKTR PNYKT'	=> $rs->fields['ttd_edukator_penyakit'],
			'TP LAIN'	=> $rs->fields['tp_lain_lain'],
			'HE LAIN'	=> $rs->fields['he_lain_lain'],
			'KE LAIN'	=> $rs->fields['ke_lain_lain'],
			'PDT'	=> $rs->fields['pdt'],
			'SE PENYAKIT'	=> $rs->fields['se_leaflet'],
			'CHK_BHS_1'	=> ($rs->fields['is_indonesia']=='t') ? 'checked':'',
			'CHK_BHS_2'	=> ($rs->fields['is_inggris']=='t') ? 'checked':'',
			'CHK_BHS_3'	=> ($rs->fields['is_daerah']=='t') ? 'checked':'',
			'CHK_BHS_4'	=> ($rs->fields['is_lain_lain']=='t') ? 'checked':'',
			'CHK_KP_1'	=> ($rs->fields['k_penterjemah']=='t') ? 'checked':'',
			'CHK_KP_2'	=> ($rs->fields['k_penterjemah']=='f') ? 'checked':'',
			'CHK_BT_1'	=> ($rs->fields['baca_tulis']=='t') ? 'checked':'',
			'CHK_BT_2'	=> ($rs->fields['baca_tulis']=='f') ? 'checked':'',
			'CHK_TIPE_1'	=> ($rs->fields['tipe_pembelajaran']=='t') ? 'checked':'',
			'CHK_TIPE_2'	=> ($rs->fields['tipe_pembelajaran']=='f') ? 'checked':'',
			'CHK_MKN'	=> ($rs->fields['is_makanan']=='t') ? 'checked':'',
			'CHK_TMP'	=> ($rs->fields['is_tempat']=='t') ? 'checked':'',
			'CHK_WKT'	=> ($rs->fields['is_waktu']=='t') ? 'checked':'',
			'CHK_TP_1'	=> ($rs->fields['tingkat_pendidikan']=='tk') ? 'checked':'',
			'CHK_TP_2'	=> ($rs->fields['tingkat_pendidikan']=='sd') ? 'checked':'',
			'CHK_TP_3'	=> ($rs->fields['tingkat_pendidikan']=='smp') ? 'checked':'',
			'CHK_TP_4'	=> ($rs->fields['tingkat_pendidikan']=='sma') ? 'checked':'',
			'CHK_TP_5'	=> ($rs->fields['tingkat_pendidikan']=='aka') ? 'checked':'',
			'CHK_TP_6'	=> ($rs->fields['tingkat_pendidikan']=='sar') ? 'checked':'',
			'CHK_TP_7'	=> ($rs->fields['tingkat_pendidikan']=='lain') ? 'checked':'',
			'CHK_HE_1'	=> ($rs->fields['he_tdk_ada']=='t') ? 'checked':'',
			'CHK_HE_2'	=> ($rs->fields['he_penglihatan']=='t') ? 'checked':'',
			'CHK_HE_3'	=> ($rs->fields['he_bahasa']=='t') ? 'checked':'',
			'CHK_HE_4'	=> ($rs->fields['he_kognitif']=='t') ? 'checked':'',
			'CHK_HE_5'	=> ($rs->fields['he_motivasi']=='t') ? 'checked':'',
			'CHK_HE_6'	=> ($rs->fields['he_fisik']=='t') ? 'checked':'',
			'CHK_HE_7'	=> ($rs->fields['he_agama']=='t') ? 'checked':'',
			'CHK_HE_8'	=> ($rs->fields['he_emosional']=='t') ? 'checked':'',
			'CHK_HE_9'	=> ($rs->fields['he_pendengaran']=='t') ? 'checked':'',
			'CHK_HE_10'	=> ($rs->fields['he_gangguan']=='t') ? 'checked':'',
			'CHK_HE_11'	=> ($rs->fields['he_lain']=='t') ? 'checked':'',
			'CHK_KSD_1'	=> ($rs->fields['kesediaan']=='t') ? 'checked':'',
			'CHK_KSD_2'	=> ($rs->fields['kesediaan']=='f') ? 'checked':'',
			'CHK_KE_1'	=> ($rs->fields['ke_hak']=='t') ? 'checked':'',
			'CHK_KE_2'	=> ($rs->fields['ke_penyakit']=='t') ? 'checked':'',
			'CHK_KE_3'	=> ($rs->fields['ke_orientasi']=='t') ? 'checked':'',
			'CHK_KE_4'	=> ($rs->fields['ke_nyeri']=='t') ? 'checked':'',
			'CHK_KE_5'	=> ($rs->fields['ke_keselamatan']=='t') ? 'checked':'',
			'CHK_KE_6'	=> ($rs->fields['ke_penggunaan']=='t') ? 'checked':'',
			'CHK_KE_7'	=> ($rs->fields['ke_cara']=='t') ? 'checked':'',
			'CHK_KE_8'	=> ($rs->fields['ke_diit']=='t') ? 'checked':'',
			'CHK_KE_9'	=> ($rs->fields['ke_teknik']=='t') ? 'checked':'',
			'CHK_KE_10'	=> ($rs->fields['ke_bina']=='t') ? 'checked':'',
			'CHK_KE_11'	=> ($rs->fields['ke_lain']=='t') ? 'checked':'',
			'CHK_HAK'	=> ($rs->fields['hak_pasien']=='t') ? 'checked':'',
			'SE_HAK'	=> ($rs->fields['se_hak']=='l') ? 'checked':'',
			'ME_HAK_1'	=> ($rs->fields['me_hak']=='w') ? 'checked':'',
			'ME_HAK_2'	=> ($rs->fields['me_hak']=='c') ? 'checked':'',
			'ME_HAK_3'	=> ($rs->fields['me_hak']=='d') ? 'checked':'',
			'TPA_HAK_1'	=> ($rs->fields['tpa_hak']=='sm') ? 'checked':'',
			'TPA_HAK_2'	=> ($rs->fields['tpa_hak']=='eu') ? 'checked':'',
			'TPA_HAK_3'	=> ($rs->fields['tpa_hak']=='hb') ? 'checked':'',
			'EVAL_HAK_1'	=> ($rs->fields['evaluasi_hak']=='re') ? 'checked':'',
			'EVAL_HAK_2'	=> ($rs->fields['evaluasi_hak']=='rd') ? 'checked':'',
			'EVAL_HAK_3'	=> ($rs->fields['evaluasi_hak']=='sm') ? 'checked':'',
			
			'CHK_PP'	=> ($rs->fields['pengertian_penyakit']=='t') ? 'checked':'',
			'CHK_TG'	=> ($rs->fields['tanda_gejala']=='t') ? 'checked':'',
			'CHK_P'	=> ($rs->fields['penatalaksanaan']=='t') ? 'checked':'',
			'CHK_PD'	=> ($rs->fields['prosedur_diagnostic']=='t') ? 'checked':'',
			'SE_PNYKT_1'	=> ($rs->fields['se_penyakit']=='l') ? 'checked':'',
			'SE_PNYKT_2'	=> ($rs->fields['se_penyakit']=='a') ? 'checked':'',
			'ME_PNYKT_1'	=> ($rs->fields['me_penyakit']=='w') ? 'checked':'',
			'ME_PNYKT_2'	=> ($rs->fields['me_penyakit']=='c') ? 'checked':'',
			'ME_PNYKT_3'	=> ($rs->fields['me_penyakit']=='d') ? 'checked':'',
			'TPA_PNYKT_1'	=> ($rs->fields['tpa_penyakit']=='sm') ? 'checked':'',
			'TPA_PNYKT_2'	=> ($rs->fields['tpa_penyakit']=='eu') ? 'checked':'',
			'TPA_PNYKT_3'	=> ($rs->fields['tpa_penyakit']=='hb') ? 'checked':'',
			'EVAL_PNYKT_1'	=> ($rs->fields['evaluasi_hak']=='re') ? 'checked':'',
			'EVAL_PNYKT_2'	=> ($rs->fields['evaluasi_hak']=='rd') ? 'checked':'',
			'EVAL_PNYKT_3'	=> ($rs->fields['evaluasi_hak']=='sm') ? 'checked':'',
			
			'CHK_LYN'	=> ($rs->fields['layanan_farmasi']=='t') ? 'checked':'',
			'DRS LYN'	=> $rs->fields['durasi_layanan'],
			'NM SSR LYN'	=> $rs->fields['nama_sasaran_layanan'],
			'TTD SSR LYN'	=> $rs->fields['ttd_sasaran_layanan'],
			'NM EDKTR LYN'	=> $layanan,
			'TTD EDKTR LYN'	=> $rs->fields['ttd_edukator_layanan'],
			'SE_LYN_1'	=> ($rs->fields['se_layanan']=='l') ? 'checked':'',
			'SE_LYN_2'	=> ($rs->fields['se_layanan']=='a') ? 'checked':'',
			'ME_LYN_1'	=> ($rs->fields['me_layanan']=='w') ? 'checked':'',
			'ME_LYN_2'	=> ($rs->fields['me_layanan']=='c') ? 'checked':'',
			'ME_LYN_3'	=> ($rs->fields['me_layanan']=='d') ? 'checked':'',
			'TPA_LYN_1'	=> ($rs->fields['tpa_layanan']=='sm') ? 'checked':'',
			'TPA_LYN_2'	=> ($rs->fields['tpa_layanan']=='eu') ? 'checked':'',
			'TPA_LYN_3'	=> ($rs->fields['tpa_layanan']=='hb') ? 'checked':'',
			'EVAL_LYN_1'	=> ($rs->fields['evaluasi_layanan']=='re') ? 'checked':'',
			'EVAL_LYN_2'	=> ($rs->fields['evaluasi_layanan']=='rd') ? 'checked':'',
			'EVAL_LYN_3'	=> ($rs->fields['evaluasi_layanan']=='sm') ? 'checked':'',
			
			'CHK_NYERI'	=> ($rs->fields['manajemen_nyeri']=='t') ? 'checked':'',
			'DRS NYERI'	=> $rs->fields['durasi_nyeri'],
			'NM SSR NYERI'	=> $rs->fields['nama_sasaran_nyeri'],
			'TTD SSR NYERI'	=> $rs->fields['ttd_sasaran_nyeri'],
			'NM EDKTR NYERI'	=> $nyeri,
			'TTD EDKTR NYERI'	=> $rs->fields['ttd_edukator_nyeri'],
			'SE_NYERI_1'	=> ($rs->fields['se_nyeri']=='l') ? 'checked':'',
			'SE_NYERI_2'	=> ($rs->fields['se_nyeri']=='a') ? 'checked':'',
			'ME_NYERI_1'	=> ($rs->fields['me_nyeri']=='w') ? 'checked':'',
			'ME_NYERI_2'	=> ($rs->fields['me_nyeri']=='c') ? 'checked':'',
			'ME_NYERI_3'	=> ($rs->fields['me_nyeri']=='d') ? 'checked':'',
			'TPA_NYERI_1'	=> ($rs->fields['tpa_nyeri']=='sm') ? 'checked':'',
			'TPA_NYERI_2'	=> ($rs->fields['tpa_nyeri']=='eu') ? 'checked':'',
			'TPA_NYERI_3'	=> ($rs->fields['tpa_nyeri']=='hb') ? 'checked':'',
			'EVAL_NYERI_1'	=> ($rs->fields['evaluasi_nyeri']=='re') ? 'checked':'',
			'EVAL_NYERI_2'	=> ($rs->fields['evaluasi_nyeri']=='rd') ? 'checked':'',
			'EVAL_NYERI_3'	=> ($rs->fields['evaluasi_nyeri']=='sm') ? 'checked':'',
			
			'CHK_ORNTS'	=> ($rs->fields['orientasi']=='t') ? 'checked':'',
			'DRS ORNTS'	=> $rs->fields['durasi_orientasi'],
			'NM SSR ORNTS'	=> $rs->fields['nama_sasaran_orientasi'],
			'TTD SSR ORNTS'	=> $rs->fields['ttd_sasaran_orientasi'],
			'NM EDKTR ORNTS'	=> $orientasi,
			'TTD EDKTR ORNTS'	=> $rs->fields['ttd_edukator_orientasi'],
			'SE_ORNTS'	=> ($rs->fields['se_orientasi']=='b') ? 'checked':'',
			'ME_ORNTS_1'	=> ($rs->fields['me_orientasi']=='w') ? 'checked':'',
			'ME_ORNTS_2'	=> ($rs->fields['me_orientasi']=='c') ? 'checked':'',
			'ME_ORNTS_3'	=> ($rs->fields['me_orientasi']=='d') ? 'checked':'',
			'TPA_ORNTS_1'	=> ($rs->fields['tpa_orientasi']=='sm') ? 'checked':'',
			'TPA_ORNTS_2'	=> ($rs->fields['tpa_orientasi']=='eu') ? 'checked':'',
			'TPA_ORNTS_3'	=> ($rs->fields['tpa_orientasi']=='hb') ? 'checked':'',
			'EVAL_ORNTS_1'	=> ($rs->fields['evaluasi_orientasi']=='re') ? 'checked':'',
			'EVAL_ORNTS_2'	=> ($rs->fields['evaluasi_orientasi']=='rd') ? 'checked':'',
			'EVAL_ORNTS_3'	=> ($rs->fields['evaluasi_orientasi']=='sm') ? 'checked':'',
			
			'CHK_PRLTN'	=> ($rs->fields['peralatan']=='t') ? 'checked':'',
			'DRS PRLTN'	=> $rs->fields['durasi_peralatan'],
			'PRLTN MDS'	=> $rs->fields['peralatan_medis'],
			'NM SSR PRLTN'	=> $rs->fields['nama_sasaran_peralatan'],
			'TTD SSR PRLTN'	=> $rs->fields['ttd_sasaran_peralatan'],
			'NM EDKTR PRLTN'	=> $peralatan,
			'TTD EDKTR PRLTN'	=> $rs->fields['ttd_edukator_peralatan'],
			'SE_PRLTN_1'	=> ($rs->fields['se_peralatan']=='l') ? 'checked':'',
			'SE_PRLTN_2'	=> ($rs->fields['se_peralatan']=='a') ? 'checked':'',
			'ME_PRLTN_1'	=> ($rs->fields['me_peralatan']=='w') ? 'checked':'',
			'ME_PRLTN_2'	=> ($rs->fields['me_peralatan']=='c') ? 'checked':'',
			'ME_PRLTN_3'	=> ($rs->fields['me_peralatan']=='d') ? 'checked':'',
			'TPA_PRLTN_1'	=> ($rs->fields['tpa_peralatan']=='sm') ? 'checked':'',
			'TPA_PRLTN_2'	=> ($rs->fields['tpa_peralatan']=='eu') ? 'checked':'',
			'TPA_PRLTN_3'	=> ($rs->fields['tpa_peralatan']=='hb') ? 'checked':'',
			'EVAL_PRLTN_1'	=> ($rs->fields['evaluasi_peralatan']=='re') ? 'checked':'',
			'EVAL_PRLTN_2'	=> ($rs->fields['evaluasi_peralatan']=='rd') ? 'checked':'',
			'EVAL_PRLTN_3'	=> ($rs->fields['evaluasi_peralatan']=='sm') ? 'checked':'',
			
			'CHK_RSK_JTH'	=> ($rs->fields['resiko_jatuh']=='t') ? 'checked':'',
			'CHK_INFKS'	=> ($rs->fields['infeksi']=='t') ? 'checked':'',
			'CHK_EB'	=> ($rs->fields['etika_batuk']=='t') ? 'checked':'',
			'CHK_CT'	=> ($rs->fields['cuci_tangan']=='t') ? 'checked':'',
			'CHK_APD'	=> ($rs->fields['apd']=='t') ? 'checked':'',
			'DRS KSLMTN'	=> $rs->fields['durasi_keselamatan'],
			'NM SSR KSLMTN'	=> $rs->fields['nama_sasaran_keselamatan'],
			'TTD SSR KSLMTN'	=> $rs->fields['ttd_sasaran_keselamatan'],
			'NM EDKTR KSLMTN'	=> $keselamatan,
			'TTD EDKTR KSLMTN'	=> $rs->fields['ttd_edukator_keselamatan'],
			'SE_KSLMTN_1'	=> ($rs->fields['se_keselamatan']=='l') ? 'checked':'',
			'SE_KSLMTN_2'	=> ($rs->fields['se_keselamatan']=='a') ? 'checked':'',
			'ME_KSLMTN_1'	=> ($rs->fields['me_keselamatan']=='w') ? 'checked':'',
			'ME_KSLMTN_2'	=> ($rs->fields['me_keselamatan']=='c') ? 'checked':'',
			'ME_KSLMTN_3'	=> ($rs->fields['me_keselamatan']=='d') ? 'checked':'',
			'TPA_KSLMTN_1'	=> ($rs->fields['tpa_keselamatan']=='sm') ? 'checked':'',
			'TPA_KSLMTN_2'	=> ($rs->fields['tpa_keselamatan']=='eu') ? 'checked':'',
			'TPA_KSLMTN_3'	=> ($rs->fields['tpa_keselamatan']=='hb') ? 'checked':'',
			'EVAL_KSLMTN_1'	=> ($rs->fields['evaluasi_keselamatan']=='re') ? 'checked':'',
			'EVAL_KSLMTN_2'	=> ($rs->fields['evaluasi_keselamatan']=='rd') ? 'checked':'',
			'EVAL_KSLMTN_3'	=> ($rs->fields['evaluasi_keselamatan']=='sm') ? 'checked':'',
			
			'CHK_TKN_1'	=> ($rs->fields['is_teknik_1']=='t') ? 'checked':'',
			'CHK_TKN_2'	=> ($rs->fields['is_teknik_2']=='t') ? 'checked':'',
			'TKN1'	=> $rs->fields['teknik_1'],
			'TKN2'	=> $rs->fields['teknik_2'],
			'DRS TKN'	=> $rs->fields['durasi_teknik'],
			'NM SSR TKN'	=> $rs->fields['nama_sasaran_teknik'],
			'TTD SSR TKN'	=> $rs->fields['ttd_sasaran_teknik'],
			'NM EDKTR TKN'	=> $teknik,
			'TTD EDKTR TKN'	=> $rs->fields['ttd_edukator_teknik'],
			'SE_TKN_1'	=> ($rs->fields['se_teknik']=='l') ? 'checked':'',
			'SE_TKN_2'	=> ($rs->fields['se_teknik']=='a') ? 'checked':'',
			'ME_TKN_1'	=> ($rs->fields['me_teknik']=='w') ? 'checked':'',
			'ME_TKN_2'	=> ($rs->fields['me_teknik']=='c') ? 'checked':'',
			'ME_TKN_3'	=> ($rs->fields['me_teknik']=='d') ? 'checked':'',
			'TPA_TKN_1'	=> ($rs->fields['tpa_teknik']=='sm') ? 'checked':'',
			'TPA_TKN_2'	=> ($rs->fields['tpa_teknik']=='eu') ? 'checked':'',
			'TPA_TKN_3'	=> ($rs->fields['tpa_teknik']=='hb') ? 'checked':'',
			'EVAL_TKN_1'	=> ($rs->fields['evaluasi_teknik']=='re') ? 'checked':'',
			'EVAL_TKN_2'	=> ($rs->fields['evaluasi_teknik']=='rd') ? 'checked':'',
			'EVAL_TKN_3'	=> ($rs->fields['evaluasi_teknik']=='sm') ? 'checked':'',
			
			'DIIT'	=> $rs->fields['diit'],
			'CHK_DIIT'	=> ($rs->fields['is_diit']=='t') ? 'checked':'',
			'DRS DIIT'	=> $rs->fields['durasi_diit'],
			'NM SSR DIIT'	=> $rs->fields['nama_sasaran_diit'],
			'TTD SSR DIIT'	=> $rs->fields['ttd_sasaran_diit'],
			'NM EDKTR DIIT'	=> $diit,
			'TTD EDKTR DIIT'	=> $rs->fields['ttd_edukator_diit'],
			'SE_DIIT_1'	=> ($rs->fields['se_diit']=='l') ? 'checked':'',
			'SE_DIIT_2'	=> ($rs->fields['se_diit']=='b') ? 'checked':'',
			'SE_DIIT_3'	=> ($rs->fields['se_diit']=='a') ? 'checked':'',
			'ME_DIIT_1'	=> ($rs->fields['me_diit']=='w') ? 'checked':'',
			'ME_DIIT_2'	=> ($rs->fields['me_diit']=='c') ? 'checked':'',
			'ME_DIIT_3'	=> ($rs->fields['me_diit']=='d') ? 'checked':'',
			'TPA_DIIT_1'	=> ($rs->fields['tpa_diit']=='sm') ? 'checked':'',
			'TPA_DIIT_2'	=> ($rs->fields['tpa_diit']=='eu') ? 'checked':'',
			'TPA_DIIT_3'	=> ($rs->fields['tpa_diit']=='hb') ? 'checked':'',
			'EVAL_DIIT_1'	=> ($rs->fields['evaluasi_diit']=='re') ? 'checked':'',
			'EVAL_DIIT_2'	=> ($rs->fields['evaluasi_diit']=='rd') ? 'checked':'',
			'EVAL_DIIT_3'	=> ($rs->fields['evaluasi_diit']=='sm') ? 'checked':'',
			
			'CHK_OBT_1'	=> ($rs->fields['is_penggunaan_obat']=='t') ? 'checked':'',
			'CHK_OBT_2'	=> ($rs->fields['is_efek_obat']=='t') ? 'checked':'',
			'CHK_OBT_3'	=> ($rs->fields['is_potensi_obat']=='t') ? 'checked':'',
			'OBT1'	=> $rs->fields['penggunaan_obat'],
			'OBT2'	=> $rs->fields['efek_obat'],
			'OBT3'	=> $rs->fields['potensi_obat'],
			'DRS OBT'	=> $rs->fields['durasi_obat'],
			'NM SSR OBT'	=> $rs->fields['nama_sasaran_obat'],
			'TTD SSR OBT'	=> $rs->fields['ttd_sasaran_obat'],
			'NM EDKTR OBT'	=> $obat,
			'TTD EDKTR OBT'	=> $rs->fields['ttd_edukator_obat'],
			'SE_OBT_1'	=> ($rs->fields['se_obat']=='l') ? 'checked':'',
			'SE_OBT_2'	=> ($rs->fields['se_obat']=='b') ? 'checked':'',
			'SE_OBT_3'	=> ($rs->fields['se_obat']=='a') ? 'checked':'',
			'ME_OBT_1'	=> ($rs->fields['me_obat']=='w') ? 'checked':'',
			'ME_OBT_2'	=> ($rs->fields['me_obat']=='c') ? 'checked':'',
			'ME_OBT_3'	=> ($rs->fields['me_obat']=='d') ? 'checked':'',
			'TPA_OBT_1'	=> ($rs->fields['tpa_obat']=='sm') ? 'checked':'',
			'TPA_OBT_2'	=> ($rs->fields['tpa_obat']=='eu') ? 'checked':'',
			'TPA_OBT_3'	=> ($rs->fields['tpa_obat']=='hb') ? 'checked':'',
			'EVAL_OBT_1'	=> ($rs->fields['evaluasi_obat']=='re') ? 'checked':'',
			'EVAL_OBT_2'	=> ($rs->fields['evaluasi_obat']=='rd') ? 'checked':'',
			'EVAL_OBT_3'	=> ($rs->fields['evaluasi_obat']=='sm') ? 'checked':'',
			
			'CHK_PNK_1'	=> ($rs->fields['bahaya_ibu']=='t') ? 'checked':'',
			'CHK_PNK_2'	=> ($rs->fields['bahaya_nifas']=='t') ? 'checked':'',
			'CHK_PNK_3'	=> ($rs->fields['bahaya_bayi']=='t') ? 'checked':'',
			'CHK_PNK_4'	=> ($rs->fields['merawat_bayi']=='t') ? 'checked':'',
			'CHK_PNK_5'	=> ($rs->fields['pemberian_asi']=='t') ? 'checked':'',
			'DRS PNK'	=> $rs->fields['durasi_ponek'],
			'NM SSR PNK'	=> $rs->fields['nama_sasaran_ponek'],
			'TTD SSR PNK'	=> $rs->fields['ttd_sasaran_ponek'],
			'NM EDKTR PNK'	=> $ponek,
			'TTD EDKTR PNK'	=> $rs->fields['ttd_edukator_ponek'],
			'SE_PNK_1'	=> ($rs->fields['se_ponek']=='l') ? 'checked':'',
			'SE_PNK_2'	=> ($rs->fields['se_ponek']=='a') ? 'checked':'',
			'ME_PNK_1'	=> ($rs->fields['me_ponek']=='w') ? 'checked':'',
			'ME_PNK_2'	=> ($rs->fields['me_ponek']=='c') ? 'checked':'',
			'ME_PNK_3'	=> ($rs->fields['me_ponek']=='d') ? 'checked':'',
			'TPA_PNK_1'	=> ($rs->fields['tpa_ponek']=='sm') ? 'checked':'',
			'TPA_PNK_2'	=> ($rs->fields['tpa_ponek']=='eu') ? 'checked':'',
			'TPA_PNK_3'	=> ($rs->fields['tpa_ponek']=='hb') ? 'checked':'',
			'EVAL_PNK_1'	=> ($rs->fields['evaluasi_ponek']=='re') ? 'checked':'',
			'EVAL_PNK_2'	=> ($rs->fields['evaluasi_ponek']=='rd') ? 'checked':'',
			'EVAL_PNK_3'	=> ($rs->fields['evaluasi_ponek']=='sm') ? 'checked':'',
			
			'BINA'	=> ($rs->fields['bina_rohani']=='t') ? 'checked':'',
			'DRS BN'	=> $rs->fields['durasi_bina'],
			'NM SSR BN'	=> $rs->fields['nama_sasaran_bina'],
			'TTD SSR BN'	=> $rs->fields['ttd_sasaran_bina'],
			'NM EDKTR BN'	=> $bina,
			'TTD EDKTR BN'	=> $rs->fields['ttd_edukator_bina'],
			'SE_BN_1'	=> ($rs->fields['se_bina']=='l') ? 'checked':'',
			'SE_BN_2'	=> ($rs->fields['se_bina']=='a') ? 'checked':'',
			'SE_BN_3'	=> ($rs->fields['se_bina']=='bb') ? 'checked':'',
			'ME_BN_1'	=> ($rs->fields['me_bina']=='w') ? 'checked':'',
			'ME_BN_2'	=> ($rs->fields['me_bina']=='c') ? 'checked':'',
			'ME_BN_3'	=> ($rs->fields['me_bina']=='d') ? 'checked':'',
			'TPA_BN_1'	=> ($rs->fields['tpa_bina']=='sm') ? 'checked':'',
			'TPA_BN_2'	=> ($rs->fields['tpa_bina']=='eu') ? 'checked':'',
			'TPA_BN_3'	=> ($rs->fields['tpa_bina']=='hb') ? 'checked':'',
			'EVAL_BN_1'	=> ($rs->fields['evaluasi_bina']=='re') ? 'checked':'',
			'EVAL_BN_2'	=> ($rs->fields['evaluasi_bina']=='rd') ? 'checked':'',
			'EVAL_BN_3'	=> ($rs->fields['evaluasi_bina']=='sm') ? 'checked':'',
			
			'DRS ADL'	=> $rs->fields['durasi_adl'],
			'CHK_ADL'	=> ($rs->fields['is_adl']=='t') ? 'checked':'',
			'NM SSR ADL'	=> $rs->fields['nama_sasaran_adl'],
			'TTD SSR ADL'	=> $rs->fields['ttd_sasaran_adl'],
			'NM EDKTR ADL'	=> $adl,
			'TTD EDKTR ADL'	=> $rs->fields['ttd_edukator_adl'],
			'SE_ADL_1'	=> ($rs->fields['se_adl']=='l') ? 'checked':'',
			'SE_ADL_2'	=> ($rs->fields['se_adl']=='a') ? 'checked':'',
			'ME_ADL_1'	=> ($rs->fields['me_adl']=='w') ? 'checked':'',
			'ME_ADL_2'	=> ($rs->fields['me_adl']=='c') ? 'checked':'',
			'ME_ADL_3'	=> ($rs->fields['me_adl']=='d') ? 'checked':'',
			'TPA_ADL_1'	=> ($rs->fields['tpa_adl']=='sm') ? 'checked':'',
			'TPA_ADL_2'	=> ($rs->fields['tpa_adl']=='eu') ? 'checked':'',
			'TPA_ADL_3'	=> ($rs->fields['tpa_adl']=='hb') ? 'checked':'',
			'EVAL_ADL_1'	=> ($rs->fields['evaluasi_adl']=='re') ? 'checked':'',
			'EVAL_ADL_2'	=> ($rs->fields['evaluasi_adl']=='rd') ? 'checked':'',
			'EVAL_ADL_3'	=> ($rs->fields['evaluasi_adl']=='sm') ? 'checked':'',
			
			'DRS MBL'	=> $rs->fields['durasi_mobilisasi'],
			'CHK_MBLSI'	=> ($rs->fields['is_mobilisasi']=='t') ? 'checked':'',
			'NM SSR MBL'	=> $rs->fields['nama_sasaran_mobilisasi'],
			'TTD SSR MBL'	=> $rs->fields['ttd_sasaran_mobilisasi'],
			'NM EDKTR MBL'	=> $mobilisasi,
			'TTD EDKTR MBL'	=> $rs->fields['ttd_edukator_mobilisasi'],
			'SE_MBL_1'	=> ($rs->fields['se_mobilisasi']=='l') ? 'checked':'',
			'SE_MBL_2'	=> ($rs->fields['se_mobilisasi']=='a') ? 'checked':'',
			'ME_MBL_1'	=> ($rs->fields['me_mobilisasi']=='w') ? 'checked':'',
			'ME_MBL_2'	=> ($rs->fields['me_mobilisasi']=='c') ? 'checked':'',
			'ME_MBL_3'	=> ($rs->fields['me_mobilisasi']=='d') ? 'checked':'',
			'TPA_MBL_1'	=> ($rs->fields['tpa_mobilisasi']=='sm') ? 'checked':'',
			'TPA_MBL_2'	=> ($rs->fields['tpa_mobilisasi']=='eu') ? 'checked':'',
			'TPA_MBL_3'	=> ($rs->fields['tpa_mobilisasi']=='hb') ? 'checked':'',
			'EVAL_MBL_1'	=> ($rs->fields['evaluasi_mobilisasi']=='re') ? 'checked':'',
			'EVAL_MBL_2'	=> ($rs->fields['evaluasi_mobilisasi']=='rd') ? 'checked':'',
			'EVAL_MBL_3'	=> ($rs->fields['evaluasi_mobilisasi']=='sm') ? 'checked':'',
			
            'SID'       => MYSID,
			
		));
		$this->tpl = $tpl;

	} /*}}}*/
	
	function sub_pengkajian_rawat_inap_perawat_asesmen_edukasi_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		
		$data=array();
		$data['regpid']=$this->get_var('regpid');
		$data['pid']=$this->get_var('pid');
		$data['create_time']='now()';
		$data['is_indonesia']=$this->get_var('is_indonesia');
		$data['is_inggris']=$this->get_var('is_inggris');
		$data['is_daerah']=$this->get_var('is_daerah');
		$data['b_daerah']=$this->get_var('b_daerah');
		$data['is_lain_lain']=$this->get_var('is_lain_lain');
		$data['b_lain_lain']=$this->get_var('b_lain_lain');
		$data['k_penterjemah']=$this->get_var('k_penterjemah');
		$data['baca_tulis']=$this->get_var('baca_tulis');
		$data['tipe_pembelajaran']=$this->get_var('tipe_pembelajaran');
		$data['is_makanan']=$this->get_var('is_makanan');
		$data['nilai_makanan']=$this->get_var('nilai_makanan');
		$data['is_tempat']=$this->get_var('is_tempat');
		$data['nilai_tempat']=$this->get_var('nilai_tempat');
		$data['is_waktu']=$this->get_var('is_waktu');
		$data['nilai_waktu']=$this->get_var('nilai_waktu');
		$data['tingkat_pendidikan']=$this->get_var('tingkat_pendidikan');
		$data['tp_lain_lain']=$this->get_var('tp_lain_lain');
		$data['he_tdk_ada']=$this->get_var('he_tdk_ada');
		$data['he_penglihatan']=$this->get_var('he_penglihatan');
		$data['he_bahasa']=$this->get_var('he_bahasa');
		$data['he_kognitif']=$this->get_var('he_kognitif');
		$data['he_motivasi']=$this->get_var('he_motivasi');
		$data['he_fisik']=$this->get_var('he_fisik');
		$data['he_agama']=$this->get_var('he_agama');
		$data['he_emosional']=$this->get_var('he_emosional');
		$data['he_pendengaran']=$this->get_var('he_pendengaran');
		$data['he_gangguan']=$this->get_var('he_gangguan');
		$data['he_lain']=$this->get_var('he_lain');
		$data['he_lain_lain']=$this->get_var('he_lain_lain');
		$data['kesediaan']=$this->get_var('kesediaan');
		$data['ke_hak']=$this->get_var('ke_hak');
		$data['ke_penyakit']=$this->get_var('ke_penyakit');
		$data['ke_orientasi']=$this->get_var('ke_orientasi');
		$data['ke_nyeri']=$this->get_var('ke_nyeri');
		$data['ke_keselamatan']=$this->get_var('ke_keselamatan');
		$data['ke_penggunaan']=$this->get_var('ke_penggunaan');
		$data['ke_cara']=$this->get_var('ke_cara');
		$data['ke_diit']=$this->get_var('ke_diit');
		$data['ke_teknik']=$this->get_var('ke_teknik');
		$data['ke_bina']=$this->get_var('ke_bina');
		$data['ke_lain']=$this->get_var('ke_lain');
		$data['ke_lain_lain']=$this->get_var('ke_lain_lain');
		$data['hak_pasien']=$this->get_var('hak_pasien');
		$data['tgl_edu_hak']=$this->get_var('tgl_edu_hak');
		$data['durasi_hak']=$this->get_var('durasi_hak');
		$data['nama_sasaran_hak']=$this->get_var('nama_sasaran_hak');
		$data['ttd_sasaran_hak']=$this->get_var('ttd_sasaran_hak');
		$data['tpa_hak']=$this->get_var('tpa_hak');
		$data['me_hak']=$this->get_var('me_hak');
		$data['se_hak']=$this->get_var('se_hak');
		$data['nama_edukator_hak']=$this->get_var('nama_edukator_hak');
		$data['ttd_edukator_hak']=$this->get_var('ttd_edukator_hak');
		$data['evaluasi_hak']=$this->get_var('evaluasi_hak');
		$data['tgl_eval_hak']=$this->get_var('tgl_eval_hak');
		$data['pdt']=$this->get_var('pdt');
		$data['pengertian_penyakit']=$this->get_var('pengertian_penyakit');
		$data['tanda_gejala']=$this->get_var('tanda_gejala');
		$data['penatalaksanaan']=$this->get_var('penatalaksanaan');
		$data['prosedur_diagnostic']=$this->get_var('prosedur_diagnostic');
		$data['tgl_edu_penyakit']=$this->get_var('tgl_edu_penyakit');
		$data['durasi_penyakit']=$this->get_var('durasi_penyakit');
		$data['nama_sasaran_penyakit']=$this->get_var('nama_sasaran_penyakit');
		$data['ttd_sasaran_penyakit']=$this->get_var('ttd_sasaran_penyakit');
		$data['tpa_penyakit']=$this->get_var('tpa_penyakit');
		$data['me_penyakit']=$this->get_var('me_penyakit');
		$data['se_penyakit']=$this->get_var('se_penyakit');
		$data['nama_edukator_penyakit']=$this->get_var('nama_edukator_penyakit');
		$data['ttd_edukator_penyakit']=$this->get_var('ttd_edukator_penyakit');
		$data['evaluasi_penyakit']=$this->get_var('evaluasi_penyakit');
		$data['tgl_eval_penyakit']=$this->get_var('tgl_eval_penyakit');
		$data['se_leaflet']=$this->get_var('leaflet_penyakit');
		$data['layanan_farmasi']=$this->get_var('layanan_farmasi');
		$data['tgl_edu_layanan']=$this->get_var('tgl_edu_layanan');
		$data['durasi_layanan']=$this->get_var('durasi_layanan');
		$data['nama_sasaran_layanan']=$this->get_var('nama_sasaran_layanan');
		$data['ttd_sasaran_layanan']=$this->get_var('ttd_sasaran_layanan');
		$data['tpa_layanan']=$this->get_var('tpa_layanan');
		$data['me_layanan']=$this->get_var('me_layanan');
		$data['se_layanan']=$this->get_var('se_layanan');
		$data['nama_edukator_layanan']=$this->get_var('nama_edukator_layanan');
		$data['ttd_edukator_layanan']=$this->get_var('ttd_edukator_layanan');
		$data['evaluasi_layanan']=$this->get_var('evaluasi_layanan');
		$data['tgl_eval_layanan']=$this->get_var('tgl_eval_layanan');
		$data['manajemen_nyeri']=$this->get_var('manajemen_nyeri');
		$data['tgl_edu_nyeri']=$this->get_var('tgl_edu_nyeri');
		$data['durasi_nyeri']=$this->get_var('durasi_nyeri');
		$data['nama_sasaran_nyeri']=$this->get_var('nama_sasaran_nyeri');
		$data['ttd_sasaran_nyeri']=$this->get_var('ttd_sasaran_nyeri');
		$data['tpa_nyeri']=$this->get_var('tpa_nyeri');
		$data['me_nyeri']=$this->get_var('me_nyeri');
		$data['se_nyeri']=$this->get_var('se_nyeri');
		$data['nama_edukator_nyeri']=$this->get_var('nama_edukator_nyeri');
		$data['ttd_edukator_nyeri']=$this->get_var('ttd_edukator_nyeri');
		$data['evaluasi_nyeri']=$this->get_var('evaluasi_nyeri');
		$data['tgl_eval_nyeri']=$this->get_var('tgl_eval_nyeri');
		$data['orientasi']=$this->get_var('orientasi');
		$data['tgl_edu_orientasi']=$this->get_var('tgl_edu_orientasi');
		$data['durasi_orientasi']=$this->get_var('durasi_orientasi');
		$data['nama_sasaran_orientasi']=$this->get_var('nama_sasaran_orientasi');
		$data['ttd_sasaran_orientasi']=$this->get_var('ttd_sasaran_orientasi');
		$data['tpa_orientasi']=$this->get_var('tpa_orientasi');
		$data['me_orientasi']=$this->get_var('me_orientasi');
		$data['se_orientasi']=$this->get_var('se_orientasi');
		$data['nama_edukator_orientasi']=$this->get_var('nama_edukator_orientasi');
		$data['ttd_edukator_orientasi']=$this->get_var('ttd_edukator_orientasi');
		$data['evaluasi_orientasi']=$this->get_var('evaluasi_orientasi');
		$data['tgl_eval_orientasi']=$this->get_var('tgl_eval_orientasi');
		$data['peralatan_medis']=$this->get_var('peralatan_medis');
		$data['peralatan']=$this->get_var('peralatan');
		$data['tgl_edu_peralatan']=$this->get_var('tgl_edu_peralatan');
		$data['durasi_peralatan']=$this->get_var('durasi_peralatan');
		$data['nama_sasaran_peralatan']=$this->get_var('nama_sasaran_peralatan');
		$data['ttd_sasaran_peralatan']=$this->get_var('ttd_sasaran_peralatan');
		$data['tpa_peralatan']=$this->get_var('tpa_peralatan');
		$data['me_peralatan']=$this->get_var('me_peralatan');
		$data['se_peralatan']=$this->get_var('se_peralatan');
		$data['nama_edukator_peralatan']=$this->get_var('nama_edukator_peralatan');
		$data['ttd_edukator_peralatan']=$this->get_var('ttd_edukator_peralatan');
		$data['evaluasi_peralatan']=$this->get_var('evaluasi_peralatan');
		$data['tgl_eval_peralatan']=$this->get_var('tgl_eval_peralatan');
		$data['resiko_jatuh']=$this->get_var('resiko_jatuh');
		$data['infeksi']=$this->get_var('infeksi');
		$data['etika_batuk']=$this->get_var('etika_batuk');
		$data['cuci_tangan']=$this->get_var('cuci_tangan');
		$data['tgl_edu_keselamatan']=$this->get_var('tgl_edu_keselamatan');
		$data['durasi_keselamatan']=$this->get_var('durasi_keselamatan');
		$data['nama_sasaran_keselamatan']=$this->get_var('nama_sasaran_keselamatan');
		$data['ttd_sasaran_keselamatan']=$this->get_var('ttd_sasaran_keselamatan');
		$data['tpa_keselamatan']=$this->get_var('tpa_keselamatan');
		$data['me_keselamatan']=$this->get_var('me_keselamatan');
		$data['se_keselamatan']=$this->get_var('se_keselamatan');
		$data['nama_edukator_keselamatan']=$this->get_var('nama_edukator_keselamatan');
		$data['ttd_edukator_keselamatan']=$this->get_var('ttd_edukator_keselamatan');
		$data['evaluasi_keselamatan']=$this->get_var('evaluasi_keselamatan');
		$data['tgl_eval_keselamatan']=$this->get_var('tgl_eval_keselamatan');
		$data['teknik_1']=$this->get_var('teknik_1');
		$data['teknik_2']=$this->get_var('teknik_2');
		$data['is_teknik_1']=$this->get_var('is_teknik_1');
		$data['is_teknik_2']=$this->get_var('is_teknik_2');
		$data['tgl_edu_teknik']=$this->get_var('tgl_edu_teknik');
		$data['durasi_teknik']=$this->get_var('durasi_teknik');
		$data['nama_sasaran_teknik']=$this->get_var('nama_sasaran_teknik');
		$data['ttd_sasaran_teknik']=$this->get_var('ttd_sasaran_teknik');
		$data['tpa_teknik']=$this->get_var('tpa_teknik');
		$data['me_teknik']=$this->get_var('me_teknik');
		$data['se_teknik']=$this->get_var('se_teknik');
		$data['nama_edukator_teknik']=$this->get_var('nama_edukator_teknik');
		$data['ttd_edukator_teknik']=$this->get_var('ttd_edukator_teknik');
		$data['evaluasi_teknik']=$this->get_var('evaluasi_teknik');
		$data['tgl_eval_teknik']=$this->get_var('tgl_eval_teknik');
		$data['diit']=$this->get_var('diit');
		$data['tgl_edu_diit']=$this->get_var('tgl_edu_diit');
		$data['durasi_diit']=$this->get_var('durasi_diit');
		$data['nama_sasaran_diit']=$this->get_var('nama_sasaran_diit');
		$data['ttd_sasaran_diit']=$this->get_var('ttd_sasaran_diit');
		$data['tpa_diit']=$this->get_var('tpa_diit');
		$data['me_diit']=$this->get_var('me_diit');
		$data['se_diit']=$this->get_var('se_diit');
		$data['nama_edukator_diit']=$this->get_var('nama_edukator_diit');
		$data['ttd_edukator_diit']=$this->get_var('ttd_edukator_diit');
		$data['evaluasi_diit']=$this->get_var('evaluasi_diit');
		$data['tgl_eval_diit']=$this->get_var('tgl_eval_diit');
		$data['penggunaan_obat']=$this->get_var('penggunaan_obat');
		$data['efek_obat']=$this->get_var('efek_obat');
		$data['potensi_obat']=$this->get_var('potensi_obat');
		$data['is_penggunaan_obat']=$this->get_var('is_penggunaan_obat');
		$data['is_efek_obat']=$this->get_var('is_efek_obat');
		$data['is_potensi_obat']=$this->get_var('is_potensi_obat');
		$data['tgl_edu_obat']=$this->get_var('tgl_edu_obat');
		$data['durasi_obat']=$this->get_var('durasi_obat');
		$data['nama_sasaran_obat']=$this->get_var('nama_sasaran_obat');
		$data['ttd_sasaran_obat']=$this->get_var('ttd_sasaran_obat');
		$data['tpa_obat']=$this->get_var('tpa_obat');
		$data['me_obat']=$this->get_var('me_obat');
		$data['se_obat']=$this->get_var('se_obat');
		$data['nama_edukator_obat']=$this->get_var('nama_edukator_obat');
		$data['ttd_edukator_obat']=$this->get_var('ttd_edukator_obat');
		$data['evaluasi_obat']=$this->get_var('evaluasi_obat');
		$data['tgl_eval_obat']=$this->get_var('tgl_eval_obat');
		$data['bahaya_ibu']=$this->get_var('bahaya_ibu');
		$data['bahaya_nifas']=$this->get_var('bahaya_nifas');
		$data['bahaya_bayi']=$this->get_var('bahaya_bayi');
		$data['merawat_bayi']=$this->get_var('merawat_bayi');
		$data['pemberian_asi']=$this->get_var('pemberian_asi');
		$data['tgl_edu_ponek']=$this->get_var('tgl_edu_ponek');
		$data['durasi_ponek']=$this->get_var('durasi_ponek');
		$data['nama_sasaran_ponek']=$this->get_var('nama_sasaran_ponek');
		$data['ttd_sasaran_ponek']=$this->get_var('ttd_sasaran_ponek');
		$data['tpa_ponek']=$this->get_var('tpa_ponek');
		$data['me_ponek']=$this->get_var('me_ponek');
		$data['se_ponek']=$this->get_var('se_ponek');
		$data['nama_edukator_ponek']=$this->get_var('nama_edukator_ponek');
		$data['ttd_edukator_ponek']=$this->get_var('ttd_edukator_ponek');
		$data['evaluasi_ponek']=$this->get_var('evaluasi_ponek');
		$data['tgl_eval_ponek']=$this->get_var('tgl_eval_ponek');
		$data['bina_rohani']=$this->get_var('bina_rohani');
		$data['tgl_edu_bina']=$this->get_var('tgl_edu_bina');
		$data['durasi_bina']=$this->get_var('durasi_bina');
		$data['nama_sasaran_bina']=$this->get_var('nama_sasaran_bina');
		$data['ttd_sasaran_bina']=$this->get_var('ttd_sasaran_bina');
		$data['tpa_bina']=$this->get_var('tpa_bina');
		$data['me_bina']=$this->get_var('me_bina');
		$data['se_bina']=$this->get_var('se_bina');
		$data['nama_edukator_bina']=$this->get_var('nama_edukator_bina');
		$data['ttd_edukator_bina']=$this->get_var('ttd_edukator_bina');
		$data['evaluasi_bina']=$this->get_var('evaluasi_bina');
		$data['tgl_eval_bina']=$this->get_var('tgl_eval_bina');
		$data['tgl_edu_adl']=$this->get_var('tgl_edu_adl');
		$data['durasi_adl']=$this->get_var('durasi_adl');
		$data['nama_sasaran_adl']=$this->get_var('nama_sasaran_adl');
		$data['ttd_sasaran_adl']=$this->get_var('ttd_sasaran_adl');
		$data['tpa_adl']=$this->get_var('tpa_adl');
		$data['me_adl']=$this->get_var('me_adl');
		$data['se_adl']=$this->get_var('se_adl');
		$data['nama_edukator_adl']=$this->get_var('nama_edukator_adl');
		$data['ttd_edukator_adl']=$this->get_var('ttd_edukator_adl');
		$data['evaluasi_adl']=$this->get_var('evaluasi_adl');
		$data['tgl_eval_adl']=$this->get_var('tgl_eval_adl');
		$data['tgl_edu_mobilisasi']=$this->get_var('tgl_edu_mobilisasi');
		$data['durasi_mobilisasi']=$this->get_var('durasi_mobilisasi');
		$data['nama_sasaran_mobilisasi']=$this->get_var('nama_sasaran_mobilisasi');
		$data['ttd_sasaran_mobilisasi']=$this->get_var('ttd_sasaran_mobilisasi');
		$data['tpa_mobilisasi']=$this->get_var('tpa_mobilisasi');
		$data['me_mobilisasi']=$this->get_var('me_mobilisasi');
		$data['se_mobilisasi']=$this->get_var('se_mobilisasi');
		$data['nama_edukator_mobilisasi']=$this->get_var('nama_edukator_mobilisasi');
		$data['ttd_edukator_mobilisasi']=$this->get_var('ttd_edukator_mobilisasi');
		$data['evaluasi_mobilisasi']=$this->get_var('evaluasi_mobilisasi');
		$data['tgl_eval_mobilisasi']=$this->get_var('tgl_eval_mobilisasi');
		$data['apd']=$this->get_var('apd');
		$data['is_diit']=$this->get_var('is_diit');
		$data['is_adl']=$this->get_var('is_adl');
		$data['is_mobilisasi']=$this->get_var('is_mobilisasi');
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM edukasi_pasien_terintegrasi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM edukasi_pasien_terintegrasi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		
		$add_kebutuhan_edukasi = $this->get_var('add_kebutuhan_edukasi', array());
		$loop = $this->get_var('loop');
		/*$sql ="delete FROM add_edukasi_pasien_terintegrasi WHERE regpid='$regpid' ";
		$rs = $base->dbQuery($sql);
		for ($i=1; $i <= $loop; $i++) {
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl_edu = $this->get_var('tgl_edu'.$i);
			$kebutuhan_edukasi = $this->get_var('kebutuhan_edukasi'.$i);
			$durasi = $this->get_var('durasi'.$i);
			$nama_sasaran = $this->get_var('nama_sasaran'.$i);
			$ttd_sasaran = $this->get_var('ttd_sasaran'.$i);
			$tpa = $this->get_var('tpa'.$i);
			$me = $this->get_var('me'.$i);
			$se = $this->get_var('se'.$i);
			$nama_edukator = $this->get_var('nama_edukator'.$i);
			$ttd_edukator = $this->get_var('ttd_edukator'.$i);
			$evaluasi = $this->get_var('evaluasi'.$i);
			$tgl_eval = $this->get_var('tgl_eval'.$i);
			
			$rec['regpid'] = $regpid;
			$rec['pid'] = $pid;
			$rec['create_time'] = 'now()';
			$rec['kebutuhan_edukasi'] = $kebutuhan_edukasi;
			$rec['tgl_edu'] = $tgl_edu;
			$rec['durasi'] = $durasi;
			$rec['nama_sasaran'] = $nama_sasaran;
			$rec['ttd_sasaran'] = $ttd_sasaran;
			$rec['tpa'] = $tpa;
			$rec['me'] = $me;
			$rec['se'] = $se;
			$rec['nama_edukator'] = $nama_edukator;
			$rec['ttd_edukator'] = $ttd_edukator;
			$rec['evaluasi'] = $evaluasi;
			$rec['tgl_eval'] = $tgl_eval;

				$sql ="SELECT * FROM add_edukasi_pasien_terintegrasi WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $rec);
				$ox = $base->dbQuery($sqli);
				$x++;
			
		}*/
		if (count($add_kebutuhan_edukasi)) {
			$x = 0;
			$x2 = 1;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl_edu = $this->get_var('tgl_edu', array());
			$kebutuhan_edukasi = $this->get_var('kebutuhan_edukasi', array());
			$durasi = $this->get_var('durasi', array());
			$nama_sasaran = $this->get_var('nama_sasaran', array());
			$ttd_sasaran = $this->get_var('ttd_sasaran', array());
			$is_ke = $this->get_var('is_ke', array());
			$nama_edukator = $this->get_var('nama_edukator', array());
			$ttd_edukator = $this->get_var('ttd_edukator', array());
			$evaluasi = $this->get_var('evaluasi', array());
			$tgl_eval = $this->get_var('tgl_eval', array());
			// for($y=1;$y<=($this->get_var('pemicu'));$y++){
			// 	$tpa[$y] = $this->get_var('tpa'.$y, array());
			// 	$me[$y] = $this->get_var('me'.$y, array());
			// 	$se[$y] = $this->get_var('se'.$y, array());
			// }
			// echo"<hr>".$this->get_var('me1', array())."<hr>";

			$tpa = $this->get_var('tpa', array());
			$me = $this->get_var('me', array());
			$se = $this->get_var('se', array());
			$sql ="delete FROM add_edukasi_pasien_terintegrasi WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_kebutuhan_edukasi as $row => $val) {
				$rec['regpid'] = $regpid;
				$rec['pid'] = $pid;
				$rec['create_time'] = 'now()';
				$rec['kebutuhan_edukasi'] = $kebutuhan_edukasi[$x];
				$rec['tgl_edu'] = $tgl_edu[$x];
				$rec['durasi'] = $durasi[$x];
				$rec['nama_sasaran'] = $nama_sasaran[$x];
				$rec['ttd_sasaran'] = $ttd_sasaran[$x];
				$rec['tpa'] = $this->get_var('tpa'.$x2);
				$rec['me'] =  $this->get_var('me'.$x2);
				$rec['se'] =  $this->get_var('se'.$x2);
				$rec['nama_edukator'] = $nama_edukator[$x];
				$rec['ttd_edukator'] = $ttd_edukator[$x];
				$rec['evaluasi'] = $this->get_var('evaluasi'.$x2);
				$rec['tgl_eval'] = $tgl_eval[$x];
				$rec['is_ke'] = $is_ke[$x];

					$sql ="SELECT * FROM add_edukasi_pasien_terintegrasi WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $rec);
					$ox = $base->dbQuery($sqli);
					$x++;
					$x2++;
				
			}

		}
		
		die("<script language='javascript'>window.location.replace('?mod=ranap_pengkajian_perawat_asesmen_edukasi&pid=".$pid."&regpid=".$regpid."');</script>");
	}
	
	function sub_asesmen_edukasi_print($base) /*{{{*/ {

		//$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		 if ($is_excel=='t'){
            $tpl      = $base->_get_tpl('pengkajian_rawat_inap_perawat_asesmen_edukasi_excel.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=asesmen_edukasi_pasien_terintegrasi.'.xls);
        }else{
            	$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_asesmen_edukasi_print.html');
        }
		//$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_asesmen_edukasi_print.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$d = new dateparse;
		$tpl->defineDynamicBlock('kebutuhanedukasi');
		
		$sql = "select * from edukasi_pasien_terintegrasi where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		
		
		$tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
		
		if (!$rs->EOF)
		{
			$hak = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_hak']."");
			if($rs->fields['nama_edukator_hak'] == 0){
				$hak ='';
			}
			$penyakit = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_penyakit']."");
			if($rs->fields['nama_edukator_penyakit'] == 0){
				$penyakit ='';
			}
			$layanan = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_layanan']."");
			if($rs->fields['nama_edukator_layanan'] == 0){
				$layanan ='';
			}
			$nyeri = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_nyeri']."");
			if($rs->fields['nama_edukator_nyeri'] == 0){
				$nyeri ='';
			}
			$orientasi = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_orientasi']."");
			if($rs->fields['nama_edukator_orientasi'] == 0){
				$orientasi ='';
			}
			$peralatan = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_peralatan']."");
			if($rs->fields['nama_edukator_peralatan'] == 0){
				$peralatan ='';
			}
			$keselamatan = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_keselamatan']."");
			if($rs->fields['nama_edukator_keselamatan'] == 0){
				$keselamatan ='';
			}
			$teknik = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_teknik']."");
			if($rs->fields['nama_edukator_teknik'] == 0){
				$teknik ='';
			}
			$diit = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_diit']."");
			if($rs->fields['nama_edukator_diit'] == 0){
				$diit ='';
			}
			$obat = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_obat']."");
			if($rs->fields['nama_edukator_obat'] == 0){
				$obat ='';
			}
			$ponek = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_ponek']."");
			if($rs->fields['nama_edukator_ponek'] == 0){
				$ponek ='';
			}
			$bina = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_bina']."");
			if($rs->fields['nama_edukator_bina'] == 0){
				$bina ='';
			}
			$adl = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_adl']."");
			if($rs->fields['nama_edukator_adl'] == 0){
				$adl ='';
			}
			$mobilisasi = $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['nama_edukator_mobilisasi']."");
			if($rs->fields['nama_edukator_mobilisasi'] == 0){
				$mobilisasi ='';
			}
			$sqla = "SELECT * FROM add_edukasi_pasien_terintegrasi  WHERE regpid=".$regpid." ";
			$rsa = $base->dbQuery($sqla);
			
			
			if ($rsa->EOF) {
			$tpl->assign('kebutuhanedukasi', '');
			}
			$no = 0;
			$angka = 19;
			while (!$rsa->EOF) {
			$no++;
			$angka++;
			$nama_edukator = $base->dbGetOne("SELECT name_real from person where pid = ".$rsa->fields['nama_edukator']."");
			if($rsa->fields['nama_edukator'] == 0){
				$nama_edukator ='';
			}
			$tpl->assignDynamic('kebutuhanedukasi', array(
				'NO'	=> $no,
				'ANGKA'	=> $angka,
				'TGL EDU'	=> $rsa->fields['tgl_edu'] == '' ? '' : date('d-m-Y',strtotime($rsa->fields['tgl_edu'])),
				'TGL EVAL'	=> $rsa->fields['tgl_eval'] == '' ? '' : date('d-m-Y',strtotime($rsa->fields['tgl_eval'])),
				'KEBUTUHAN EDUKASI'	=> $rsa->fields['kebutuhan_edukasi'],
				'DRS'	=> $rsa->fields['durasi'],
				'NM SSR'	=> $rsa->fields['nama_sasaran'],
				'IS_KE'	=> ($rsa->fields['is_ke']=='t') ? '&radic;':'',
				'TTD SSR'	=> $rsa->fields['ttd_sasaran'],
				'NM EDKTR'	=> $nama_edukator,
				'TTD EDKTR'	=> $rsa->fields['ttd_edukator'],
				'SE_1'	=> ($rsa->fields['se']=='l') ? 'Leaflet':'',
				'SE_2'	=> ($rsa->fields['se']=='a') ? 'Audio Visual':'',
				'ME_1'	=> ($rsa->fields['me']=='w') ? 'Wawancara':'',
				'ME_2'	=> ($rsa->fields['me']=='c') ? 'Ceramah':'',
				'ME_3'	=> ($rsa->fields['me']=='d') ? 'Demonstrasi':'',
				'TPA_1'	=> ($rsa->fields['tpa']=='sm') ? 'Sudah Mengerti':'',
				'TPA_2'	=> ($rsa->fields['tpa']=='eu') ? 'Edukasi Ulang':'',
				'TPA_3'	=> ($rsa->fields['tpa']=='hb') ? 'Hal Baru':'',
				'EVAL_1'	=> ($rsa->fields['evaluasi']=='re') ? 'Re-Edukasi':'',
				'EVAL_2'	=> ($rsa->fields['evaluasi']=='rd') ? 'Re-Demonstrasi':'',
				'EVAL_3'	=> ($rsa->fields['evaluasi']=='sm') ? 'Sudah Mengerti':'',
					
			));
			$tpl->parseConcatDynamic('kebutuhanedukasi');
			$rsa->moveNext();
			}
			
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				)
			);
		}else{
			$sqla = "SELECT * FROM add_edukasi_pasien_terintegrasi  WHERE regpid=".$regpid." ";
			$rsa = $base->dbQuery($sqla);
			
			if ($rsa->EOF) {
			$tpl->assign('kebutuhanedukasi', '');
			}
			$tpl->Assign(array(
				'vmode'					=> 'add',
				)
			);
		}
		
		$tpl->assign(array(
			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
			'CHK10' => $display,
			'CHK11' => $dis_teknik,
			'CHK16' => $display_16,
			'CHK13' => $dis_13,
			'CHK2' => $dis_2,
			'TGL EDU HAK'	=> $rs->fields['tgl_edu_hak'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_hak'])),
			'TGL EVAL HAK'	=> $rs->fields['tgl_eval_hak'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_hak'])),
			'TGL EDU PNYKT'	=> $rs->fields['tgl_edu_penyakit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_penyakit'])),
			'TGL EVAL PNYKT'	=> $rs->fields['tgl_eval_penyakit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_penyakit'])),
			'TGL EDU LYN'	=> $rs->fields['tgl_edu_layanan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_layanan'])),
			'TGL EVAL LYN'	=> $rs->fields['tgl_eval_layanan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_layanan'])),
			'TGL EDU NYERI'	=> $rs->fields['tgl_edu_nyeri'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_nyeri'])),
			'TGL EVAL NYERI'	=> $rs->fields['tgl_eval_nyeri'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_nyeri'])),
			'TGL EDU ORNTS'	=> $rs->fields['tgl_edu_orientasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_orientasi'])),
			'TGL EVAL ORNTS'	=> $rs->fields['tgl_eval_orientasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_orientasi'])),
			'TGL EDU PERALATAN'	=> $rs->fields['tgl_edu_peralatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_peralatan'])),
			'TGL EVAL PERALATAN'	=> $rs->fields['tgl_eval_peralatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_peralatan'])),
			'TGL EDU KSLMTN'	=> $rs->fields['tgl_edu_keselamatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_keselamatan'])),
			'TGL EVAL KSLMTN'	=> $rs->fields['tgl_eval_keselamatan'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_keselamatan'])),
			'TGL EDU TKN'	=> $rs->fields['tgl_edu_teknik'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_teknik'])),
			'TGL EVAL TKN'	=> $rs->fields['tgl_eval_teknik'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_teknik'])),
			'TGL EDU DIIT'	=> $rs->fields['tgl_edu_diit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_diit'])),
			'TGL EVAL DIIT'	=> $rs->fields['tgl_eval_diit'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_diit'])),
			'TGL EDU OBAT'	=> $rs->fields['tgl_edu_obat'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_obat'])),
			'TGL EVAL OBAT'	=> $rs->fields['tgl_eval_obat'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_obat'])),
			'TGL EDU PONEK'	=> $rs->fields['tgl_edu_ponek'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_ponek'])),
			'TGL EVAL PONEK'	=> $rs->fields['tgl_eval_ponek'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_ponek'])),
			'TGL EDU BINA'	=> $rs->fields['tgl_edu_bina'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_bina'])),
			'TGL EVAL BINA'	=> $rs->fields['tgl_eval_bina'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_bina'])),
			'TGL EDU ADL'	=> $rs->fields['tgl_edu_adl'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_adl'])),
			'TGL EVAL ADL'	=> $rs->fields['tgl_eval_adl'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_adl'])),
			'TGL EDU MBL'	=> $rs->fields['tgl_edu_mobilisasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_mobilisasi'])),
			'TGL EVAL MBL'	=> $rs->fields['tgl_eval_mobilisasi'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_mobilisasi'])),
			'TGL EDU LAIN'	=> $rs->fields['tgl_edu_lain'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_lain'])),
			'TGL EVAL LAIN'	=> $rs->fields['tgl_eval_lain'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_lain'])),
			'TGL EDU 21'	=> $rs->fields['tgl_edu_21'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_21'])),
			'TGL EVAL 21'	=> $rs->fields['tgl_eval_21'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_21'])),
			'TGL EDU 22'	=> $rs->fields['tgl_edu_22'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_edu_22'])),
			'TGL EVAL 22'	=> $rs->fields['tgl_eval_22'] == '' ? '' : date('d-m-Y',strtotime($rs->fields['tgl_eval_22'])),
			'B DAERAH'	=> $rs->fields['b_daerah'],
			'B LAIN LAIN'	=> $rs->fields['b_lain_lain'],
			'NILAI MAKANAN'	=> $rs->fields['nilai_makanan'],
			'NILAI TEMPAT'	=> $rs->fields['nilai_tempat'],
			'NILAI WAKTU'	=> $rs->fields['nilai_waktu'],
			'DRS HAK'	=> $rs->fields['durasi_hak'],
			'DRS PNYKT'	=> $rs->fields['durasi_penyakit'],
			'NM SSRN HAK'	=> $rs->fields['nama_sasaran_hak'],
			'NM SSRN PNYKT'	=> $rs->fields['nama_sasaran_penyakit'],
			'TTD SSRN HAK'	=> $rs->fields['ttd_sasaran_hak'],
			'TTD SSRN PNYKT'	=> $rs->fields['ttd_sasaran_penyakit'],
			'NM EDKTR HAK'	=> $hak,
			'NM EDKTR PNYKT'	=> $penyakit,
			'TTD EDKTR HAK'	=> $rs->fields['ttd_edukator_hak'],
			'TTD EDKTR PNYKT'	=> $rs->fields['ttd_edukator_penyakit'],
			'TP LAIN'	=> $rs->fields['tp_lain_lain'],
			'HE LAIN'	=> $rs->fields['he_lain_lain'],
			'KE LAIN'	=> $rs->fields['ke_lain_lain'],
			'PDT'	=> $rs->fields['pdt'],
			'SE PENYAKIT'	=> $rs->fields['se_leaflet'],
			'CHK_BHS_1'	=> ($rs->fields['is_indonesia']=='t') ? 'Indonesia, ':'',
			'CHK_BHS_2'	=> ($rs->fields['is_inggris']=='t') ? 'Inggris,':'',
			'CHK_BHS_3'	=> ($rs->fields['is_daerah']=='t') ? 'Daerah :':'',
			'CHK_BHS_4'	=> ($rs->fields['is_lain_lain']=='t') ? 'Lain-lain :':'',
			'CHK_KP_1'	=> ($rs->fields['k_penterjemah']=='t') ? 'Ya':'',
			'CHK_KP_2'	=> ($rs->fields['k_penterjemah']=='f') ? 'Tidak':'',
			'CHK_BT_1'	=> ($rs->fields['baca_tulis']=='t') ? 'Baik':'',
			'CHK_BT_2'	=> ($rs->fields['baca_tulis']=='f') ? 'Kurang':'',
			'CHK_TIPE_1'	=> ($rs->fields['tipe_pembelajaran']=='t') ? 'Verbal':'',
			'CHK_TIPE_2'	=> ($rs->fields['tipe_pembelajaran']=='f') ? 'Tulisan':'',
			'CHK_MKN'	=> ($rs->fields['is_makanan']=='t') ? 'Makanan : ':'',
			'CHK_TMP'	=> ($rs->fields['is_tempat']=='t') ? 'Tempat :':'',
			'CHK_WKT'	=> ($rs->fields['is_waktu']=='t') ? 'Waktu :':'',
			'CHK_TP_1'	=> ($rs->fields['tingkat_pendidikan']=='tk') ? 'TK':'',
			'CHK_TP_2'	=> ($rs->fields['tingkat_pendidikan']=='sd') ? 'SD':'',
			'CHK_TP_3'	=> ($rs->fields['tingkat_pendidikan']=='smp') ? 'SMP':'',
			'CHK_TP_4'	=> ($rs->fields['tingkat_pendidikan']=='sma') ? 'SMA':'',
			'CHK_TP_5'	=> ($rs->fields['tingkat_pendidikan']=='aka') ? 'Akademi':'',
			'CHK_TP_6'	=> ($rs->fields['tingkat_pendidikan']=='sar') ? 'Sarjana':'',
			'CHK_TP_7'	=> ($rs->fields['tingkat_pendidikan']=='lain') ? 'Lain-lain :':'',
			'CHK_HE_1'	=> ($rs->fields['he_tdk_ada']=='t') ? 'Tidak Ada,':'',
			'CHK_HE_2'	=> ($rs->fields['he_penglihatan']=='t') ? 'Penglihatan Terganggu,':'',
			'CHK_HE_3'	=> ($rs->fields['he_bahasa']=='t') ? 'Bahasa,':'',
			'CHK_HE_4'	=> ($rs->fields['he_kognitif']=='t') ? 'Kognitif Terbatas,':'',
			'CHK_HE_5'	=> ($rs->fields['he_motivasi']=='t') ? 'Motivasi Kurang,':'',
			'CHK_HE_6'	=> ($rs->fields['he_fisik']=='t') ? 'Fisik Lemah,':'',
			'CHK_HE_7'	=> ($rs->fields['he_agama']=='t') ? 'Budaya/Agama/Spiritual,':'',
			'CHK_HE_8'	=> ($rs->fields['he_emosional']=='t') ? 'Emosional,':'',
			'CHK_HE_9'	=> ($rs->fields['he_pendengaran']=='t') ? 'Pendengaran Terganggu,':'',
			'CHK_HE_10'	=> ($rs->fields['he_gangguan']=='t') ? 'Gangguan Bicara,':'',
			'CHK_HE_11'	=> ($rs->fields['he_lain']=='t') ? 'Lain-lain :':'',
			'CHK_KSD_1'	=> ($rs->fields['kesediaan']=='t') ? 'Bersedia':'',
			'CHK_KSD_2'	=> ($rs->fields['kesediaan']=='f') ? 'Tidak Bersedia':'',
			'CHK_KE_1'	=> ($rs->fields['ke_hak']=='t') ? 'Hak Pasien dan Keluarga,':'',
			'CHK_KE_2'	=> ($rs->fields['ke_penyakit']=='t') ? 'Penyakit Pasien,':'',
			'CHK_KE_3'	=> ($rs->fields['ke_orientasi']=='t') ? 'Orientasi Ruangan,':'',
			'CHK_KE_4'	=> ($rs->fields['ke_nyeri']=='t') ? 'Nyeri,':'',
			'CHK_KE_5'	=> ($rs->fields['ke_keselamatan']=='t') ? 'Keselamatan Pasien,':'',
			'CHK_KE_6'	=> ($rs->fields['ke_penggunaan']=='t') ? 'Penggunaan peralatan medis yang efektif dan aman,':'',
			'CHK_KE_7'	=> ($rs->fields['ke_cara']=='t') ? 'Cara penggunaan obat-obatan yang efektif dan aman,':'',
			'CHK_KE_8'	=> ($rs->fields['ke_diit']=='t') ? 'Diit dan Nutrisi,':'',
			'CHK_KE_9'	=> ($rs->fields['ke_teknik']=='t') ? 'Teknik Rehabilitasi / Fisioterapi,':'',
			'CHK_KE_10'	=> ($rs->fields['ke_bina']=='t') ? 'Bina Rohani,':'',
			'CHK_KE_11'	=> ($rs->fields['ke_lain']=='t') ? 'Lain-lain :':'',
			'CHK_HAK'	=> ($rs->fields['hak_pasien']=='t') ? '&radic;':'',
			'SE_HAK'	=> ($rs->fields['se_hak']=='l') ? 'Leaflet ':'',
			'ME_HAK_1'	=> ($rs->fields['me_hak']=='w') ? 'Wawancara':'',
			'ME_HAK_2'	=> ($rs->fields['me_hak']=='c') ? 'Ceramah':'',
			'ME_HAK_3'	=> ($rs->fields['me_hak']=='d') ? 'Demonstrasi':'',
			'TPA_HAK_1'	=> ($rs->fields['tpa_hak']=='sm') ? 'Sudah Mengerti':'',
			'TPA_HAK_2'	=> ($rs->fields['tpa_hak']=='eu') ? 'Edukasi Ulang':'',
			'TPA_HAK_3'	=> ($rs->fields['tpa_hak']=='hb') ? 'Hal Baru':'',
			'EVAL_HAK_1'	=> ($rs->fields['evaluasi_hak']=='re') ? 'Re-Edukasi':'',
			'EVAL_HAK_2'	=> ($rs->fields['evaluasi_hak']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_HAK_3'	=> ($rs->fields['evaluasi_hak']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_PP'	=> ($rs->fields['pengertian_penyakit']=='t') ? '&radic;':'',
			'CHK_TG'	=> ($rs->fields['tanda_gejala']=='t') ? '&radic;':'',
			'CHK_P'	=> ($rs->fields['penatalaksanaan']=='t') ? '&radic;':'',
			'CHK_PD'	=> ($rs->fields['prosedur_diagnostic']=='t') ? '&radic;':'',
			'SE_PNYKT_1'	=> ($rs->fields['se_penyakit']=='l') ? 'Leaflet':'',
			'SE_PNYKT_2'	=> ($rs->fields['se_penyakit']=='a') ? 'Audio Visual':'',
			'ME_PNYKT_1'	=> ($rs->fields['me_penyakit']=='w') ? 'Wawancara':'',
			'ME_PNYKT_2'	=> ($rs->fields['me_penyakit']=='c') ? 'Ceramah':'',
			'ME_PNYKT_3'	=> ($rs->fields['me_penyakit']=='d') ? 'Demonstrasi':'',
			'TPA_PNYKT_1'	=> ($rs->fields['tpa_penyakit']=='sm') ? 'Sudah Mengerti':'',
			'TPA_PNYKT_2'	=> ($rs->fields['tpa_penyakit']=='eu') ? 'Edukasi Ulang':'',
			'TPA_PNYKT_3'	=> ($rs->fields['tpa_penyakit']=='hb') ? 'Hal Baru':'',
			'EVAL_PNYKT_1'	=> ($rs->fields['evaluasi_hak']=='re') ? 'Re-Edukasi':'',
			'EVAL_PNYKT_2'	=> ($rs->fields['evaluasi_hak']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_PNYKT_3'	=> ($rs->fields['evaluasi_hak']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_LYN'	=> ($rs->fields['layanan_farmasi']=='t') ? '&radic;':'',
			'DRS LYN'	=> $rs->fields['durasi_layanan'],
			'NM SSR LYN'	=> $rs->fields['nama_sasaran_layanan'],
			'TTD SSR LYN'	=> $rs->fields['ttd_sasaran_layanan'],
			'NM EDKTR LYN'	=> $layanan,
			'TTD EDKTR LYN'	=> $rs->fields['ttd_edukator_layanan'],
			'SE_LYN_1'	=> ($rs->fields['se_layanan']=='l') ? 'Leaflet':'',
			'SE_LYN_2'	=> ($rs->fields['se_layanan']=='a') ? 'Audio Visual':'',
			'ME_LYN_1'	=> ($rs->fields['me_layanan']=='w') ? 'Wawancara':'',
			'ME_LYN_2'	=> ($rs->fields['me_layanan']=='c') ? 'Ceramah':'',
			'ME_LYN_3'	=> ($rs->fields['me_layanan']=='d') ? 'Demonstrasi':'',
			'TPA_LYN_1'	=> ($rs->fields['tpa_layanan']=='sm') ? 'Sudah Mengerti':'',
			'TPA_LYN_2'	=> ($rs->fields['tpa_layanan']=='eu') ? 'Edukasi Ulang':'',
			'TPA_LYN_3'	=> ($rs->fields['tpa_layanan']=='hb') ? 'Hal Baru':'',
			'EVAL_LYN_1'	=> ($rs->fields['evaluasi_layanan']=='re') ? 'Re-Edukasi':'',
			'EVAL_LYN_2'	=> ($rs->fields['evaluasi_layanan']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_LYN_3'	=> ($rs->fields['evaluasi_layanan']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_NYERI'	=> ($rs->fields['manajemen_nyeri']=='t') ? '&radic;':'',
			'DRS NYERI'	=> $rs->fields['durasi_nyeri'],
			'NM SSR NYERI'	=> $rs->fields['nama_sasaran_nyeri'],
			'TTD SSR NYERI'	=> $rs->fields['ttd_sasaran_nyeri'],
			'NM EDKTR NYERI'	=> $nyeri,
			'TTD EDKTR NYERI'	=> $rs->fields['ttd_edukator_nyeri'],
			'SE_NYERI_1'	=> ($rs->fields['se_nyeri']=='l') ? 'Leaflet':'',
			'SE_NYERI_2'	=> ($rs->fields['se_nyeri']=='a') ? 'Audio Visual':'',
			'ME_NYERI_1'	=> ($rs->fields['me_nyeri']=='w') ? 'Wawancara':'',
			'ME_NYERI_2'	=> ($rs->fields['me_nyeri']=='c') ? 'Ceramah':'',
			'ME_NYERI_3'	=> ($rs->fields['me_nyeri']=='d') ? 'Demonstrasi':'',
			'TPA_NYERI_1'	=> ($rs->fields['tpa_nyeri']=='sm') ? 'Sudah Mengerti':'',
			'TPA_NYERI_2'	=> ($rs->fields['tpa_nyeri']=='eu') ? 'Edukasi Ulang':'',
			'TPA_NYERI_3'	=> ($rs->fields['tpa_nyeri']=='hb') ? 'Hal Baru':'',
			'EVAL_NYERI_1'	=> ($rs->fields['evaluasi_nyeri']=='re') ? 'Re-Edukasi':'',
			'EVAL_NYERI_2'	=> ($rs->fields['evaluasi_nyeri']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_NYERI_3'	=> ($rs->fields['evaluasi_nyeri']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_ORNTS'	=> ($rs->fields['orientasi']=='t') ? '&radic;':'',
			'DRS ORNTS'	=> $rs->fields['durasi_orientasi'],
			'NM SSR ORNTS'	=> $rs->fields['nama_sasaran_orientasi'],
			'TTD SSR ORNTS'	=> $rs->fields['ttd_sasaran_orientasi'],
			'NM EDKTR ORNTS'	=> $orientasi,
			'TTD EDKTR ORNTS'	=> $rs->fields['ttd_edukator_orientasi'],
			'SE_ORNTS'	=> ($rs->fields['se_orientasi']=='b') ? 'Booklet':'',
			'ME_ORNTS_1'	=> ($rs->fields['me_orientasi']=='w') ? 'Wawancara':'',
			'ME_ORNTS_2'	=> ($rs->fields['me_orientasi']=='c') ? 'Ceramah':'',
			'ME_ORNTS_3'	=> ($rs->fields['me_orientasi']=='d') ? 'Demonstrasi':'',
			'TPA_ORNTS_1'	=> ($rs->fields['tpa_orientasi']=='sm') ? 'Sudah Mengerti':'',
			'TPA_ORNTS_2'	=> ($rs->fields['tpa_orientasi']=='eu') ? 'Edukasi Ulang':'',
			'TPA_ORNTS_3'	=> ($rs->fields['tpa_orientasi']=='hb') ? 'Hal Baru':'',
			'EVAL_ORNTS_1'	=> ($rs->fields['evaluasi_orientasi']=='re') ? 'Re-Edukasi':'',
			'EVAL_ORNTS_2'	=> ($rs->fields['evaluasi_orientasi']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_ORNTS_3'	=> ($rs->fields['evaluasi_orientasi']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_PRLTN'	=> ($rs->fields['peralatan']=='t') ? '&radic;':'',
			'DRS PRLTN'	=> $rs->fields['durasi_peralatan'],
			'PRLTN MDS'	=> $rs->fields['peralatan_medis'],
			'NM SSR PRLTN'	=> $rs->fields['nama_sasaran_peralatan'],
			'TTD SSR PRLTN'	=> $rs->fields['ttd_sasaran_peralatan'],
			'NM EDKTR PRLTN'	=> $peralatan,
			'TTD EDKTR PRLTN'	=> $rs->fields['ttd_edukator_peralatan'],
			'SE_PRLTN_1'	=> ($rs->fields['se_peralatan']=='l') ? 'Leaflet':'',
			'SE_PRLTN_2'	=> ($rs->fields['se_peralatan']=='a') ? 'Audio Visual':'',
			'ME_PRLTN_1'	=> ($rs->fields['me_peralatan']=='w') ? 'Wawancara':'',
			'ME_PRLTN_2'	=> ($rs->fields['me_peralatan']=='c') ? 'Ceramah':'',
			'ME_PRLTN_3'	=> ($rs->fields['me_peralatan']=='d') ? 'Demonstrasi':'',
			'TPA_PRLTN_1'	=> ($rs->fields['tpa_peralatan']=='sm') ? 'Sudah Mengerti':'',
			'TPA_PRLTN_2'	=> ($rs->fields['tpa_peralatan']=='eu') ? 'Edukasi Ulang':'',
			'TPA_PRLTN_3'	=> ($rs->fields['tpa_peralatan']=='hb') ? 'Hal Baru':'',
			'EVAL_PRLTN_1'	=> ($rs->fields['evaluasi_peralatan']=='re') ? 'Re-Edukasi':'',
			'EVAL_PRLTN_2'	=> ($rs->fields['evaluasi_peralatan']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_PRLTN_3'	=> ($rs->fields['evaluasi_peralatan']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_RSK_JTH'	=> ($rs->fields['resiko_jatuh']=='t') ? '&radic;':'',
			'CHK_INFKS'	=> ($rs->fields['infeksi']=='t') ? '&radic;':'',
			'CHK_EB'	=> ($rs->fields['etika_batuk']=='t') ? '&radic;':'',
			'CHK_APD'	=> ($rs->fields['apd']=='t') ? '&radic;':'',
			'CHK_CT'	=> ($rs->fields['cuci_tangan']=='t') ? '&radic;':'',
			'DRS KSLMTN'	=> $rs->fields['durasi_keselamatan'],
			'NM SSR KSLMTN'	=> $rs->fields['nama_sasaran_keselamatan'],
			'TTD SSR KSLMTN'	=> $rs->fields['ttd_sasaran_keselamatan'],
			'NM EDKTR KSLMTN'	=> $keselamatan,
			'TTD EDKTR KSLMTN'	=> $rs->fields['ttd_edukator_keselamatan'],
			'SE_KSLMTN_1'	=> ($rs->fields['se_keselamatan']=='l') ? 'Leaflet':'',
			'SE_KSLMTN_2'	=> ($rs->fields['se_keselamatan']=='a') ? 'Audio Visual':'',
			'ME_KSLMTN_1'	=> ($rs->fields['me_keselamatan']=='w') ? 'Wawancara':'',
			'ME_KSLMTN_2'	=> ($rs->fields['me_keselamatan']=='c') ? 'Ceramah':'',
			'ME_KSLMTN_3'	=> ($rs->fields['me_keselamatan']=='d') ? 'Demonstrasi':'',
			'TPA_KSLMTN_1'	=> ($rs->fields['tpa_keselamatan']=='sm') ? 'Sudah Mengerti':'',
			'TPA_KSLMTN_2'	=> ($rs->fields['tpa_keselamatan']=='eu') ? 'Edukasi Ulang':'',
			'TPA_KSLMTN_3'	=> ($rs->fields['tpa_keselamatan']=='hb') ? 'Hal Baru':'',
			'EVAL_KSLMTN_1'	=> ($rs->fields['evaluasi_keselamatan']=='re') ? 'Re-Edukasi':'',
			'EVAL_KSLMTN_2'	=> ($rs->fields['evaluasi_keselamatan']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_KSLMTN_3'	=> ($rs->fields['evaluasi_keselamatan']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_TKN_1'	=> ($rs->fields['is_teknik_1']=='t') ? '&radic;':'',
			'CHK_TKN_2'	=> ($rs->fields['is_teknik_2']=='t') ? '&radic;':'',
			'TKN1'	=> $rs->fields['teknik_1'],
			'TKN2'	=> $rs->fields['teknik_2'],
			'DRS TKN'	=> $rs->fields['durasi_teknik'],
			'NM SSR TKN'	=> $rs->fields['nama_sasaran_teknik'],
			'TTD SSR TKN'	=> $rs->fields['ttd_sasaran_teknik'],
			'NM EDKTR TKN'	=> $teknik,
			'TTD EDKTR TKN'	=> $rs->fields['ttd_edukator_teknik'],
			'SE_TKN_1'	=> ($rs->fields['se_teknik']=='l') ? 'Leaflet':'',
			'SE_TKN_2'	=> ($rs->fields['se_teknik']=='a') ? 'Audio Visual':'',
			'ME_TKN_1'	=> ($rs->fields['me_teknik']=='w') ? 'Wawancara':'',
			'ME_TKN_2'	=> ($rs->fields['me_teknik']=='c') ? 'Ceramah':'',
			'ME_TKN_3'	=> ($rs->fields['me_teknik']=='d') ? 'Demonstrasi':'',
			'TPA_TKN_1'	=> ($rs->fields['tpa_teknik']=='sm') ? 'Sudah Mengerti':'',
			'TPA_TKN_2'	=> ($rs->fields['tpa_teknik']=='eu') ? 'Edukasi Ulang':'',
			'TPA_TKN_3'	=> ($rs->fields['tpa_teknik']=='hb') ? 'Hal Baru':'',
			'EVAL_TKN_1'	=> ($rs->fields['evaluasi_teknik']=='re') ? 'Re-Edukasi':'',
			'EVAL_TKN_2'	=> ($rs->fields['evaluasi_teknik']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_TKN_3'	=> ($rs->fields['evaluasi_teknik']=='sm') ? 'Sudah Mengerti':'',
			
			'DIIT'	=> $rs->fields['diit'],
			'CHK_DIIT'	=> ($rs->fields['is_diit']=='t') ? '&radic;':'',
			'DRS DIIT'	=> $rs->fields['durasi_diit'],
			'NM SSR DIIT'	=> $rs->fields['nama_sasaran_diit'],
			'TTD SSR DIIT'	=> $rs->fields['ttd_sasaran_diit'],
			'NM EDKTR DIIT'	=> $diit,
			'TTD EDKTR DIIT'	=> $rs->fields['ttd_edukator_diit'],
			'SE_DIIT_1'	=> ($rs->fields['se_diit']=='l') ? 'Leaflet':'',
			'SE_DIIT_2'	=> ($rs->fields['se_diit']=='b') ? 'Booklet':'',
			'SE_DIIT_3'	=> ($rs->fields['se_diit']=='a') ? 'Audio Visual':'',
			'ME_DIIT_1'	=> ($rs->fields['me_diit']=='w') ? 'Wawancara':'',
			'ME_DIIT_2'	=> ($rs->fields['me_diit']=='c') ? 'Ceramah':'',
			'ME_DIIT_3'	=> ($rs->fields['me_diit']=='d') ? 'Demonstrasi':'',
			'TPA_DIIT_1'	=> ($rs->fields['tpa_diit']=='sm') ? 'Sudah Mengerti':'',
			'TPA_DIIT_2'	=> ($rs->fields['tpa_diit']=='eu') ? 'Edukasi Ulang':'',
			'TPA_DIIT_3'	=> ($rs->fields['tpa_diit']=='hb') ? 'Hal Baru':'',
			'EVAL_DIIT_1'	=> ($rs->fields['evaluasi_diit']=='re') ? 'Re-Edukasi':'',
			'EVAL_DIIT_2'	=> ($rs->fields['evaluasi_diit']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_DIIT_3'	=> ($rs->fields['evaluasi_diit']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_OBT_1'	=> ($rs->fields['is_penggunaan_obat']=='t') ? '&radic;':'',
			'CHK_OBT_2'	=> ($rs->fields['is_efek_obat']=='t') ? '&radic;':'',
			'CHK_OBT_3'	=> ($rs->fields['is_potensi_obat']=='t') ? '&radic;':'',
			'OBT1'	=> $rs->fields['penggunaan_obat'],
			'OBT2'	=> $rs->fields['efek_obat'],
			'OBT3'	=> $rs->fields['potensi_obat'],
			'DRS OBT'	=> $rs->fields['durasi_obat'],
			'NM SSR OBT'	=> $rs->fields['nama_sasaran_obat'],
			'TTD SSR OBT'	=> $rs->fields['ttd_sasaran_obat'],
			'NM EDKTR OBT'	=> $obat,
			'TTD EDKTR OBT'	=> $rs->fields['ttd_edukator_obat'],
			'SE_OBT_1'	=> ($rs->fields['se_obat']=='l') ? 'Leaflet':'',
			'SE_OBT_2'	=> ($rs->fields['se_obat']=='b') ? 'Booklet':'',
			'SE_OBT_3'	=> ($rs->fields['se_obat']=='a') ? 'Audio Visual':'',
			'ME_OBT_1'	=> ($rs->fields['me_obat']=='w') ? 'Wawancara':'',
			'ME_OBT_2'	=> ($rs->fields['me_obat']=='c') ? 'Ceramah':'',
			'ME_OBT_3'	=> ($rs->fields['me_obat']=='d') ? 'Demonstrasi':'',
			'TPA_OBT_1'	=> ($rs->fields['tpa_obat']=='sm') ? 'Sudah Mengerti':'',
			'TPA_OBT_2'	=> ($rs->fields['tpa_obat']=='eu') ? 'Edukasi Ulang':'',
			'TPA_OBT_3'	=> ($rs->fields['tpa_obat']=='hb') ? 'Hal Baru':'',
			'EVAL_OBT_1'	=> ($rs->fields['evaluasi_obat']=='re') ? 'Re-Edukasi':'',
			'EVAL_OBT_2'	=> ($rs->fields['evaluasi_obat']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_OBT_3'	=> ($rs->fields['evaluasi_obat']=='sm') ? 'Sudah Mengerti':'',
			
			'CHK_PNK_1'	=> ($rs->fields['bahaya_ibu']=='t') ? '&radic;':'',
			'CHK_PNK_2'	=> ($rs->fields['bahaya_nifas']=='t') ? '&radic;':'',
			'CHK_PNK_3'	=> ($rs->fields['bahaya_bayi']=='t') ? '&radic;':'',
			'CHK_PNK_4'	=> ($rs->fields['merawat_bayi']=='t') ? '&radic;':'',
			'CHK_PNK_5'	=> ($rs->fields['pemberian_asi']=='t') ? '&radic;':'',
			'DRS PNK'	=> $rs->fields['durasi_ponek'],
			'NM SSR PNK'	=> $rs->fields['nama_sasaran_ponek'],
			'TTD SSR PNK'	=> $rs->fields['ttd_sasaran_ponek'],
			'NM EDKTR PNK'	=> $ponek,
			'TTD EDKTR PNK'	=> $rs->fields['ttd_edukator_ponek'],
			'SE_PNK_1'	=> ($rs->fields['se_ponek']=='l') ? 'Leaflet':'',
			'SE_PNK_2'	=> ($rs->fields['se_ponek']=='a') ? 'Audio Visual':'',
			'ME_PNK_1'	=> ($rs->fields['me_ponek']=='w') ? 'Wawancara':'',
			'ME_PNK_2'	=> ($rs->fields['me_ponek']=='c') ? 'Ceramah':'',
			'ME_PNK_3'	=> ($rs->fields['me_ponek']=='d') ? 'Demonstrasi':'',
			'TPA_PNK_1'	=> ($rs->fields['tpa_ponek']=='sm') ? 'Sudah Mengerti':'',
			'TPA_PNK_2'	=> ($rs->fields['tpa_ponek']=='eu') ? 'Edukasi Ulang':'',
			'TPA_PNK_3'	=> ($rs->fields['tpa_ponek']=='hb') ? 'Hal Baru':'',
			'EVAL_PNK_1'	=> ($rs->fields['evaluasi_ponek']=='re') ? 'Re-Edukasi':'',
			'EVAL_PNK_2'	=> ($rs->fields['evaluasi_ponek']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_PNK_3'	=> ($rs->fields['evaluasi_ponek']=='sm') ? 'Sudah Mengerti':'',
			
			'BINA'	=> ($rs->fields['bina_rohani']=='t') ? '&radic;':'',
			'DRS BN'	=> $rs->fields['durasi_bina'],
			'NM SSR BN'	=> $rs->fields['nama_sasaran_bina'],
			'TTD SSR BN'	=> $rs->fields['ttd_sasaran_bina'],
			'NM EDKTR BN'	=> $bina,
			'TTD EDKTR BN'	=> $rs->fields['ttd_edukator_bina'],
			'SE_BN_1'	=> ($rs->fields['se_bina']=='l') ? 'Leaflet':'',
			'SE_BN_2'	=> ($rs->fields['se_bina']=='a') ? 'Audio Visual':'',
			'SE_BN_3'	=> ($rs->fields['se_bina']=='bb') ? 'Buku Binroh':'',
			'ME_BN_1'	=> ($rs->fields['me_bina']=='w') ? 'Wawancara':'',
			'ME_BN_2'	=> ($rs->fields['me_bina']=='c') ? 'Ceramah':'',
			'ME_BN_3'	=> ($rs->fields['me_bina']=='d') ? 'Demonstrasi':'',
			'TPA_BN_1'	=> ($rs->fields['tpa_bina']=='sm') ? 'Sudah Mengerti':'',
			'TPA_BN_2'	=> ($rs->fields['tpa_bina']=='eu') ? 'Edukasi Ulang':'',
			'TPA_BN_3'	=> ($rs->fields['tpa_bina']=='hb') ? 'Hal Baru':'',
			'EVAL_BN_1'	=> ($rs->fields['evaluasi_bina']=='re') ? 'Re-Edukasi':'',
			'EVAL_BN_2'	=> ($rs->fields['evaluasi_bina']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_BN_3'	=> ($rs->fields['evaluasi_bina']=='sm') ? 'Sudah Mengerti':'',
			
			'DRS ADL'	=> $rs->fields['durasi_adl'],
			'IS ADL'	=> ($rs->fields['is_adl']=='t') ? '&radic;':'',
			'NM SSR ADL'	=> $rs->fields['nama_sasaran_adl'],
			'TTD SSR ADL'	=> $rs->fields['ttd_sasaran_adl'],
			'NM EDKTR ADL'	=> $adl,
			'TTD EDKTR ADL'	=> $rs->fields['ttd_edukator_adl'],
			'SE_ADL_1'	=> ($rs->fields['se_adl']=='l') ? 'Leaflet':'',
			'SE_ADL_2'	=> ($rs->fields['se_adl']=='a') ? 'Audio Visual':'',
			'ME_ADL_1'	=> ($rs->fields['me_adl']=='w') ? 'Wawancara':'',
			'ME_ADL_2'	=> ($rs->fields['me_adl']=='c') ? 'Ceramah':'',
			'ME_ADL_3'	=> ($rs->fields['me_adl']=='d') ? 'Demonstrasi':'',
			'TPA_ADL_1'	=> ($rs->fields['tpa_adl']=='sm') ? 'Sudah Mengerti':'',
			'TPA_ADL_2'	=> ($rs->fields['tpa_adl']=='eu') ? 'Edukasi Ulang':'',
			'TPA_ADL_3'	=> ($rs->fields['tpa_adl']=='hb') ? 'Hal Baru':'',
			'EVAL_ADL_1'	=> ($rs->fields['evaluasi_adl']=='re') ? 'Re-Edukasi':'',
			'EVAL_ADL_2'	=> ($rs->fields['evaluasi_adl']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_ADL_3'	=> ($rs->fields['evaluasi_adl']=='sm') ? 'Sudah Mengerti':'',
			
			'DRS MBL'	=> $rs->fields['durasi_mobilisasi'],
			'IS MBL'	=> ($rs->fields['is_mobilisasi']=='t') ? '&radic;':'',
			'NM SSR MBL'	=> $rs->fields['nama_sasaran_mobilisasi'],
			'TTD SSR MBL'	=> $rs->fields['ttd_sasaran_mobilisasi'],
			'NM EDKTR MBL'	=> $mobilisasi,
			'TTD EDKTR MBL'	=> $rs->fields['ttd_edukator_mobilisasi'],
			'SE_MBL_1'	=> ($rs->fields['se_mobilisasi']=='l') ? 'Leaflet':'',
			'SE_MBL_2'	=> ($rs->fields['se_mobilisasi']=='a') ? 'Audio Visual':'',
			'ME_MBL_1'	=> ($rs->fields['me_mobilisasi']=='w') ? 'Wawancara':'',
			'ME_MBL_2'	=> ($rs->fields['me_mobilisasi']=='c') ? 'Ceramah':'',
			'ME_MBL_3'	=> ($rs->fields['me_mobilisasi']=='d') ? 'Demonstrasi':'',
			'TPA_MBL_1'	=> ($rs->fields['tpa_mobilisasi']=='sm') ? 'Sudah Mengerti':'',
			'TPA_MBL_2'	=> ($rs->fields['tpa_mobilisasi']=='eu') ? 'Edukasi Ulang':'',
			'TPA_MBL_3'	=> ($rs->fields['tpa_mobilisasi']=='hb') ? 'Hal Baru':'',
			'EVAL_MBL_1'	=> ($rs->fields['evaluasi_mobilisasi']=='re') ? 'Re-Edukasi':'',
			'EVAL_MBL_2'	=> ($rs->fields['evaluasi_mobilisasi']=='rd') ? 'Re-Demonstrasi':'',
			'EVAL_MBL_3'	=> ($rs->fields['evaluasi_mobilisasi']=='sm') ? 'Sudah Mengerti':'',
			
			
            'SID'       => MYSID,
			
		));
		$this->tpl = $tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_menu($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_menu.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if ($mod == 'ranap_pengkajian_dokter' || $mod == 'ranap_pengkajian_dokter_soap' || $mod == 'ranap_pengkajian_dokter_kajian_pasien' || $mod == 'ranap_pengkajian_dokter_visit' || $mod == 'ranap_pengkajian_dokter_resume' || $mod == 'ranap_pengkajian_dokter_resep' || $mod == 'ranap_pengkajian_dokter_edit_resume') {
			$current_dok = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat' || $mod == 'ranap_pengkajian_perawat_soap' || $mod == 'ranap_pengkajian_perawat_kajian_pasien' || $mod == 'ranap_pengkajian_perawat_kajian_neonatus' || $mod == 'ranap_pengkajian_perawat_kajian_anak' || $mod == 'ranap_pengkajian_perawat_kajian_kebidanan' || $mod == 'ranap_pengkajian_perawat_kajian_nyeri' || $mod == 'ranap_pengkajian_perawat_discharge' || $mod == 'ranap_pengkajian_perawat_catper' || $mod == 'ranap_grafik_vital' || $mod == 'ranap_alat_invasif' || $mod == 'ranap_patient_diagnosa_diet' || $mod == 'ranap_patient_ops_select_diagnosa_perawat' || $mod == 'ranap_pengkajian_perawat_transfer_pasien' || $mod == 'ranap_pengkajian_perawat_resume_pasien_pulang' || $mod == 'ranap_pengkajian_perawat_catper' || $mod == 'ranap_catatan_tindakan_harian_perawat' || $mod == 'ranap_catatan_tindakan_harian_bidan') {
			$current_perawat = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_obat' || $mod == 'ranap_pengkajian_obat_alkes' || $mod == 'ranap_pengkajian_obat_not_billed' || $mod == 'ranap_pengkajian_obat_resep_harian' || $mod == 'ranap_pengkajian_obat_transaksi_resep_harian') {
			$current_obat = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_gizi' || $mod == 'ranap_pengkajian_gizi_soap') {
			$current_gizi = 'class = "current"';
		}

		if ($mod == 'ranap_pengkajian_catatan_terintegrasi') {
			$current_catatan = 'class = "current"';
		}

		if ($mod == 'ranap_pengkajian_farmasi_klinis' || $mod == 'ranap_pengkajian_pelayanan_resep') {
			$current_farma = 'class = "current"';
		}

		if ($mod == 'ranap_pengkajian_fisioterapi_soap') {
			$current_fisio = 'class = "current"';
		}

		# adam 29 apr 16
		if ($mod == 'ranap_pengkajian_hemodialisa') {
			$current_hemo = 'class="current"';
		}


		$tpl->assign(array(
			'CURRENT_DOKTER' => $current_dok,
			'CURRENT_PERAWAT' => $current_perawat,
			'CURRENT_OBAT' => $current_obat,
			'CURRENT_GIZI' => $current_gizi,
			'CURRENT_CATATAN' => $current_catatan,
			'CURRENT_FARMASI' => $current_farma,
			'CURRENT_FISIO' => $current_fisio,
			'CURRENT_HEMO' => $current_hemo, # adam 29 apr 16
			'HREFOBAT' => '?mod=ranap_pengkajian_obat_alkes&page=pengkajian_ranap_obat&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFDOK' => '?mod=ranap_pengkajian_dokter_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFPERAWAT' => '?mod=ranap_pengkajian_perawat_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFGIZI' => '?mod=ranap_pengkajian_gizi_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFCAT' => '?mod=ranap_pengkajian_catatan_terintegrasi&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFFARMA' => '?mod=ranap_pengkajian_farmasi_klinis&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFFISIO' => '?mod=ranap_pengkajian_fisioterapi_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFHEMO' => '?mod=ranap_pengkajian_hemodialisa&cmd=pengkajian_rawat_inap_hemodialisa&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID, # adam 29 apr 16
		));

		$this->tpl = &$tpl;

	} /*}}}*/

	
	function sub_pengkajian_rawat_inap_hemodialisa($base){
		#$base->db->debug =true;
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');

		#var_dump($btnprint);

		$pre_hd 	= "";
    	$intra_hd 	= "";
    	$post_hd 	= "";
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_new.html');
		
		$jmid = $this->get_var('jmid');
		
		$regpid = $this->get_var('regpid');		
		$jmid = $base->dbGetOne("SELECT jmid from jangmed_order WHERE regpid = ".$regpid." ");						
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);

        $hemo   = "SELECT a.*,
                    to_char(a.tgl_hemo,'DD-MM-YYYY') as tgl_hemo,
                    date_part('hour',a.jam_hemo) as jam,
                    date_part('minute',a.jam_hemo) as menit
                    FROM hemodialisa_new a
                    WHERE a.pid='".$pid."' AND a.regpid='".$regpid."'";
        $rshemo = $base->dbQuery($hemo);

		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
        $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$tpl->assign(array(
		'VLOGO' 	=> 'images/logo_print.gif',//$vimg,
		'VCOMPANY' 	=> $vcompanyname,
		'VADDRESS' 	=> $vcompanyaddress,
		'VPHONE' 	=> $vcompanyphone,
		'VFAX' 		=> $vcompanyfax,
		'VCITY' 	=> $vcompanycity,
		'VPROV' 	=> $vcompanyprovinsi,
		'VNPWP' 	=> $vcompanynpwp,
		'btnprint'	=> $btnprint,
		'VMOD'		=> 'pengkajian_ranap_hemodialisa',
		));
		
		$doctor_pertama_id = ($rshemo->fields['doctor_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_pertama_id'];
		$nama_dokter_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_pertama_id);
		$sql_dok = "SELECT '' as nama, 0 as doctor_pertama_id UNION SELECT nama, pid as doctor_pertama_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok = $base->dbquery($sql_dok);				
		$cmbdokter = $rs_dok->getmenu2('doctor_pertama_id',$doctor_pertama_id,false,false,0,'id="dokter_pertama" class="textbox"');

		$doctor_kedua_id = ($rshemo->fields['doctor_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_kedua_id'];
		$nama_dokter_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_kedua_id);
		$sql_dok2 = "SELECT '' as nama, 0 as doctor_kedua_id UNION SELECT nama, pid as doctor_kedua_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok2 = $base->dbquery($sql_dok2);				
		$cmbdokter2 = $rs_dok2->getmenu2('doctor_kedua_id',$doctor_kedua_id,false,false,0,'id="dokter_kedua" class="textbox"');

		$perawat_pertama_id = ($rshemo->fields['perawat_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_pertama_id'];
		$nama_perawat_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_pertama_id);
		$sql_per = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per = $base->dbquery($sql_per);
		$cmbperawat = $rs_per->getmenu2('perawat_pertama_id',$perawat_pertama_id,false,false,0,'id="perawat_pertama" class="textbox"');

		$perawat_kedua_id = ($rshemo->fields['perawat_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_kedua_id'];
		$nama_perawat_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_kedua_id);
		$sql_per2 = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per2 = $base->dbquery($sql_per2);
		$cmbperawat2 = $rs_per2->getmenu2('perawat_kedua_id',$perawat_kedua_id,false,false,0,'id="perawat_kedua" class="textbox"');

		$perawat_ketiga_id = ($rshemo->fields['perawat_ketiga_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_ketiga_id'];
		$nama_perawat_ketiga = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_ketiga_id);
		$sql_per3 = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per3 = $base->dbquery($sql_per3);
		$cmbperawat3 = $rs_per3->getmenu2('perawat_ketiga_id',$perawat_ketiga_id,false,false,0,'id="perawat_ketiga" class="textbox"');

		$flag_doc = $base->dbgetone("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		$flag_nurse = $base->dbgetone("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		
		if($rshemo->fields['hemoid']){
	    	$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_pre_hd = $base->dbQuery($sql_pre_hd);

	    	$count_pre_hd = $base->dbGetOne("SELECT count(hemophdid) FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_pre_hd = 0;

	    	while (!$res_pre_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_pre_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_pre_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_pre_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$pre_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','P<br />R<br />E<br /><br/>H<br />D', ".$count_pre_hd.", ".$count_data_pre_hd.", 'pre_hd');";
	    		else	
	    			$pre_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','pre_hd');";
       			$count_data_pre_hd++;
       			$res_pre_hd->moveNext();
	    	}

	    	$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_intra_hd = $base->dbQuery($sql_intra_hd);

	    	$count_intra_hd = $base->dbGetOne("SELECT count(hemoihdid) FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_intra_hd = 0;

	    	while (!$res_intra_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_intra_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_intra_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_intra_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$intra_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','I<br />N<br />T<br />R<br />A<br /><br/>H<br />D', ".$count_intra_hd.", ".$count_data_intra_hd.", 'intra_hd');";
	    		else	
	    			$intra_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','intra_hd');";
	    		$count_data_intra_hd++;
	    		$res_intra_hd->moveNext();
	    	}

	    	$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_post_hd = $base->dbQuery($sql_post_hd);

	    	$count_post_hd = $base->dbGetOne("SELECT count(hemopohdid) FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_post_hd = 0;

	    	while (!$res_post_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_post_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_post_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_post_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$post_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','P<br />O<br />S<br />T<br /><br/>H<br />D', ".$count_post_hd.", ".$count_data_post_hd.", 'post_hd');";
	    		else	
	    			$post_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','post_hd');";
	    		$count_data_post_hd++;
	    		$res_post_hd->moveNext();
	    	}
	    }

    	$jam_option_def = '';
    	for($i=0; $i<24; $i++){
    		if (date('H') == $i)
				$selected = "selected";
			else
				$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$jam_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$menit_option_def = '';
    	for($i=0; $i<60; $i++){
    		if (date('i') == $i)
    			$selected = "selected";
    		else
    			$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$menit_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$ada_jam = false;
    	if ($this->get_var('tgl_tdk')){
    		$ada_jam = true;
    	}

	if($nama_dokter_pertama == 'Px Bebas' || $nama_dokter_pertama == 'admin'){ $nama_dokter_pertama = ''; }
        if($nama_dokter_kedua == 'Px Bebas' || $nama_dokter_kedua == 'admin'){ $nama_dokter_kedua = ''; }
        if($nama_perawat_pertama == 'Px Bebas' || $nama_perawat_pertama == 'admin'){ $nama_perawat_pertama = ''; }
        if($nama_perawat_kedua == 'Px Bebas' || $nama_perawat_kedua == 'admin'){ $nama_perawat_kedua = ''; }
        if($nama_perawat_ketiga == 'Px Bebas' || $nama_perawat_ketiga == 'admin'){ $nama_perawat_ketiga = ''; }

        $custom_chk = unserialize($rshemo->fields['custom_chk']);
        $custom_field = unserialize($rshemo->fields['custom_field']);

		$tpl->assign(array(
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),

			  "nama_dokter_pertama"							=> ($nama_dokter_pertama == 'Px Bebas') ? "" : $nama_dokter_pertama,
			  "nama_dokter_kedua"							=> ($nama_dokter_kedua == 'admin') ? "" : $nama_dokter_kedua,
			  "nama_perawat_pertama"						=> ($nama_perawat_pertama == 'admin') ? "" : $nama_perawat_pertama,
			  "nama_perawat_kedua"							=> ($nama_perawat_kedua == 'admin') ? "" : $nama_perawat_kedua,
			  
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "VDATE_BIRTH" => date('d - M - Y', strtotime($rsid->fields['date_birth'])),
			  "TGL" => ($ada_jam) ? date('d-M-Y', strtotime($this->get_var('tgl_tdk'))) : date('d-M-Y'),
			  "JAM" => ($ada_jam) ? $this->get_var('jam_tdk') : date('H:i'),
			  "MYSID" => MYSID,

			  "pre_hd"										=> $pre_hd,
			  "intra_hd"									=> $intra_hd,
			  "post_hd"										=> $post_hd,

			  "div_edit"									=> ( $btnprint=="Print" ) ? "display:none;" : "",
			  "div_print"									=> ( $btnprint=="Print" ) ? "" : "display:none;",

			  "vhemoid" 									=> $rshemo->fields['hemoid'],
			  "vpid" 										=> $pid,
			  "vregpid" 									=> $regpid,
			  "vjmid" 										=> $jmid,
			  "vptid" 										=> $ptid,

			  "jam_option_def"								=> $jam_option_def,
			  "menit_option_def"							=> $menit_option_def,

			  "is_doctor"									=> $flag_doc,
			  "is_nurse"									=> $flag_nurse,

			  "riwayat_alergi_obat_false"					=> ($rshemo->fields['riwayat_alergi_obat']=="f") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_true"					=> ($rshemo->fields['riwayat_alergi_obat']=="t") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_value"					=> $rshemo->fields['riwayat_alergi_obat_value'],
			  "nyeri_false"									=> ($rshemo->fields['nyeri']=="f") ? "checked='checked'" : "",
			  "nyeri_true"									=> ($rshemo->fields['nyeri']=="t") ? "checked='checked'" : "",
			  "nyeri_wong_baker"							=> $rshemo->fields['nyeri_wong_baker'],
			  "resiko_jatuh_getup_go"						=> ($rshemo->fields['resiko_jatuh_getup_go']=="t") ? "checked='checked'" : "",
			  "get_up1_false"								=> ($rshemo->fields['get_up1'] == 'f') ? "checked='checked'" : '',
			  "get_up1_true"								=> ($rshemo->fields['get_up1'] == 't') ? "checked='checked'" : '',
			  "get_up2_false"								=> ($rshemo->fields['get_up2'] == 'f') ? "checked='checked'" : '',
			  "get_up2_true"								=> ($rshemo->fields['get_up2'] == 't') ? "checked='checked'" : '',
			  "resiko_jatuh_tidak"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tidak') ? "checked='checked'" : '',
			  "resiko_jatuh_rendah"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'rendah') ? "checked='checked'" : '',
			  "resiko_jatuh_tinggi"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tinggi') ? "checked='checked'" : '',
			  "bb"											=> $rshemo->fields['bb'],
			  "tb"											=> $rshemo->fields['tb'],
			  "td"											=> $rshemo->fields['td'],
			  "nadi"										=> $rshemo->fields['nadi'],
			  "suhu"										=> $rshemo->fields['suhu'],
			  "rr"											=> $rshemo->fields['rr'],
			  "gcs_e"										=> $rshemo->fields['gcs_e'],
			  "gcs_m"										=> $rshemo->fields['gcs_m'],
			  "gcs_v"										=> $rshemo->fields['gcs_v'],
			  "info_dari_pasien"							=> ($rshemo->fields['info_dari'] == 'pasien') ? "checked='checked'" : '',
			  "info_dari_alloanamnesa"						=> ($rshemo->fields['info_dari'] == 'alloanamnesa') ? "checked='checked'" : '',
			  "info_dari_nama"								=> $rshemo->fields['info_dari_nama'],
			  "info_dari_hubungan"							=> $rshemo->fields['info_dari_hubungan'],
			  "keluhan_utama"								=> $rshemo->fields['keluhan_utama'],
			  "riwayat_penyakit"							=> $rshemo->fields['riwayat_penyakit'],
			  "obat_dikonsumsi"								=> $rshemo->fields['obat_dikonsumsi'],
			  "psikologi_tenang"							=> ($rshemo->fields['psikologi'] == 'tenang') ? "checked='checked'" : '',
			  "psikologi_cemas"								=> ($rshemo->fields['psikologi'] == 'cemas') ? "checked='checked'" : '',
			  "psikologi_marah"								=> ($rshemo->fields['psikologi'] == 'marah') ? "checked='checked'" : '',
			  "psikologi_takut"								=> ($rshemo->fields['psikologi'] == 'takut') ? "checked='checked'" : '',
			  "psikologi_sedih"								=> ($rshemo->fields['psikologi'] == 'sedih') ? "checked='checked'" : '',
			  "psikologi_cenderung"							=> ($rshemo->fields['psikologi'] == 'cenderung') ? "checked='checked'" : '',
			  "status_pernikahan_menikah"					=> ($rshemo->fields['status_pernikahan'] == 'menikah') ? "checked='checked'" : '',
			  "status_pernikahan_belum"						=> ($rshemo->fields['status_pernikahan'] == 'belum') ? "checked='checked'" : '',
			  "status_pernikahan_cerai"						=> ($rshemo->fields['status_pernikahan'] == 'cerai') ? "checked='checked'" : '',
			  "hubungan_keluarga_baik"						=> ($rshemo->fields['hubungan_keluarga'] == 'baik') ? "checked='checked'" : '',
			  "hubungan_keluarga_tidak"						=> ($rshemo->fields['hubungan_keluarga'] == 'tidak') ? "checked='checked'" : '',
			  "tempat_tinggal_sendiri"						=> ($rshemo->fields['tempat_tinggal'] == 'sendiri') ? "checked='checked'" : '',
			  "tempat_tinggal_keluarga"						=> ($rshemo->fields['tempat_tinggal'] == 'keluarga') ? "checked='checked'" : '',
			  "tempat_tinggal_lain"							=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? "checked='checked'" : '',
			  "tempat_tinggal_value"						=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? $rshemo->fields['tempat_tinggal'] : '',
			  "pekerjaan"									=> $rshemo->fields['pekerjaan'],
			  "hasil_penunjang"								=> $rshemo->fields['hasil_penunjang'],
			  "keadaan_umum_baik"							=> ($rshemo->fields['keadaan_umum'] == 'baik') ? "checked='checked'" : '',
			  "keadaan_umum_lemah"							=> ($rshemo->fields['keadaan_umum'] == 'lemah') ? "checked='checked'" : '',
			  "keadaan_umum_kesakitan"						=> ($rshemo->fields['keadaan_umum'] == 'kesakitan') ? "checked='checked'" : '',
			  "keadaan_umum_pucat"							=> ($rshemo->fields['keadaan_umum'] == 'pucat') ? "checked='checked'" : '',
			  "keadaan_umum_lain"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? "checked='checked'" : '',
			  "keadaan_umum_value"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? $rshemo->fields['keadaan_umum'] : '',
			  "pemeriksaan"									=> $rshemo->fields['pemeriksaan'],
			  "akses_vaskular_av"							=> ($rshemo->fields['akses_vaskular'] == 'av') ? "checked='checked'" : '',
			  "akses_vaskular_femoral"						=> ($rshemo->fields['akses_vaskular'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_subclavia"						=> ($rshemo->fields['hd_katetter'] == 'subclavia') ? "checked='checked'" : '',
			  "hd_katetter_femoral"							=> ($rshemo->fields['hd_katetter'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_lain"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? "checked='checked'" : '',
			  "hd_katetter_value"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? $rshemo->fields['hd_katetter'] : '',
			  "kelebihan_volume_cairan"						=> ($rshemo->fields['kelebihan_volume_cairan']=="t") ? "checked='checked'" : "",
			  "gangguan_keseimbangan_elektrolit"			=> ($rshemo->fields['gangguan_keseimbangan_elektrolit']=="t") ? "checked='checked'" : "",
			  "gangguan_pertukaran_gas"						=> ($rshemo->fields['gangguan_pertukaran_gas']=="t") ? "checked='checked'" : "",
			  "pola_nafas_tidak_efektif"					=> ($rshemo->fields['pola_nafas_tidak_efektif']=="t") ? "checked='checked'" : "",
			  "penurunan_curah_jantung"						=> ($rshemo->fields['penurunan_curah_jantung']=="t") ? "checked='checked'" : "",
			  "tidak_patuh_diet"							=> ($rshemo->fields['tidak_patuh_diet']=="t") ? "checked='checked'" : "",
			  "nutrisi_kurang"								=> ($rshemo->fields['nutrisi_kurang']=="t") ? "checked='checked'" : "",
			  "monitor_bb"									=> ($rshemo->fields['monitor_bb']=="t") ? "checked='checked'" : "",
			  "monitor_intake_output"						=> ($rshemo->fields['monitor_intake_output']=="t") ? "checked='checked'" : "",
			  "atur_posisi_pasien"							=> ($rshemo->fields['atur_posisi_pasien']=="t") ? "checked='checked'" : "",
			  "monitor_vital_sign"							=> ($rshemo->fields['monitor_vital_sign']=="t") ? "checked='checked'" : "",
			  "o2"											=> ($rshemo->fields['o2']!="") ? "checked='checked'" : "",
			  "o2_value"									=> $rshemo->fields['o2'],
			  "hentikan_hd"									=> ($rshemo->fields['hentikan_hd'] == "t") ? "checked='checked'" : "",
			  "beri_cairan_sesuai_indikasi"					=> ($rshemo->fields['beri_cairan_sesuai_indikasi']=="t") ? "checked='checked'" : "",
			  "kaji_kemampuan_pasien"						=> ($rshemo->fields['kaji_kemampuan_pasien']=="t") ? "checked='checked'" : "",
			  "penkes"										=> ($rshemo->fields['penkes']!="") ? "checked='checked'" : "",
			  "penkes_value"								=> $rshemo->fields['penkes'],
			  "instruksi_inisiasi"							=> ($rshemo->fields['instruksi_inisiasi']=="t") ? "checked='checked'" : "",
			  "instruksi_akut"								=> ($rshemo->fields['instruksi_akut']=="t") ? "checked='checked'" : "",
			  "instruksi_rutin"								=> ($rshemo->fields['instruksi_rutin']=="t") ? "checked='checked'" : "",
			  "instruksi_pre_op"							=> ($rshemo->fields['instruksi_pre_op']=="t") ? "checked='checked'" : "",
			  "instruksi_sled"								=> ($rshemo->fields['instruksi_sled']!="") ? "checked='checked'" : "",
			  "instruksi_sled_value"						=> $rshemo->fields['instruksi_sled'],
			  "instruksi_td"								=> ($rshemo->fields['instruksi_td']!="") ? "checked='checked'" : "",
			  "instruksi_td_value"							=> $rshemo->fields['instruksi_td'],
			  "qb"											=> ($rshemo->fields['qb']!="") ? "checked='checked'" : "",
			  "qb_value"									=> $rshemo->fields['qb'],
			  "qd"											=> ($rshemo->fields['qd']!="") ? "checked='checked'" : "",
			  "qd_value"									=> $rshemo->fields['qd'],
			  "uf_goal"										=> ($rshemo->fields['uf_goal']!="") ? "checked='checked'" : "",
			  "uf_goal_value"								=> $rshemo->fields['uf_goal'],
			  "na_concetrate"								=> ($rshemo->fields['na_concetrate']!="") ? "checked='checked'" : "",
			  "na_concetrate_value"							=> $rshemo->fields['na_concetrate'],
			  "start_na"									=> ($rshemo->fields['start_na']!="") ? "checked='checked'" : "",
			  "start_na_value"								=> $rshemo->fields['start_na'],
			  "uf"											=> ($rshemo->fields['uf']!="") ? "checked='checked'" : "",
			  "uf_value"									=> $rshemo->fields['uf'],
			  "asetat"										=> ($rshemo->fields['asetat']=="t") ? "checked='checked'" : "",
			  "bicarbonat"									=> ($rshemo->fields['bicarbonat']=="t") ? "checked='checked'" : "",
			  "condactivity"								=> ($rshemo->fields['condactivity']!="") ? "checked='checked'" : "",
			  "condactivity_value"							=> $rshemo->fields['condactivity'],
			  "temperature"									=> ($rshemo->fields['temperature']!="") ? "checked='checked'" : "",
			  "temperature_value"							=> $rshemo->fields['temperature'],
			  "dosis_sirkulasi"								=> ($rshemo->fields['dosis_sirkulasi']!="") ? "checked='checked'" : "",
			  "dosis_sirkulasi_value"						=> $rshemo->fields['dosis_sirkulasi'],
			  "dosis_maintenance"							=> ($rshemo->fields['dosis_maintenance']!="") ? "checked='checked'" : "",
			  "dosis_maintenance_value"						=> $rshemo->fields['dosis_maintenance'],
			  "dosis_maintenance_continue"					=> ($rshemo->fields['dosis_maintenance_continue']=="t") ? "checked='checked'" : "",
			  "tanpa_heparin"								=> ($rshemo->fields['tanpa_heparin']!="") ? "checked='checked'" : "",
			  "tanpa_heparin_value"							=> $rshemo->fields['tanpa_heparin'],
			  "dosis_awal"									=> ($rshemo->fields['dosis_awal']!="") ? "checked='checked'" : "",
			  "dosis_awal_value"							=> $rshemo->fields['dosis_awal'],
			  "intermitten"									=> ($rshemo->fields['intermitten']!="") ? "checked='checked'" : "",
			  "intermitten_value"							=> $rshemo->fields['intermitten'],
			  "program_bilas_nacl"							=> ($rshemo->fields['program_bilas_nacl']=="t") ? "checked='checked'" : "",
			  "apakah_pasien_kurus_false"					=> ($rshemo->fields['apakah_pasien_kurus']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_pasien_kurus_true"					=> ($rshemo->fields['apakah_pasien_kurus']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_ada_penurunan_bb_false"				=> ($rshemo->fields['apakah_ada_penurunan_bb']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_ada_penurunan_bb_true"				=> ($rshemo->fields['apakah_ada_penurunan_bb']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "terdapat_salah_satu_kondisi_false"			=> ($rshemo->fields['terdapat_salah_satu_kondisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "terdapat_salah_satu_kondisi_true"			=> ($rshemo->fields['terdapat_salah_satu_kondisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_malnutrisi_false"						=> ($rshemo->fields['apakah_malnutrisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "apakah_malnutrisi_true"						=> ($rshemo->fields['apakah_malnutrisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
			  "beresiko_malnutrisi_false"					=> ($rshemo->fields['beresiko_malnutrisi']=="f") ? "checked='checked'" : "",
			  "beresiko_malnutrisi_true"					=> ($rshemo->fields['beresiko_malnutrisi']=="t") ? (($btnprint=="Print")?"YA":"checked='checked'") : (($btnprint=="Print")?"TIDAK":""),
			  
			  "tgl_bebas"									=> ($rshemo->fields['tgl_bebas'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas'],
			  "bln_bebas"									=> ($rshemo->fields['bln_bebas'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas'],
			  "thn_bebas"									=> ($rshemo->fields['thn_bebas'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas'],
			  "jam_bebas"									=> ($rshemo->fields['jam_bebas'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas'],

			  "dokter_pertama"								=> $cmbdokter,
			  "perawat_pertama"								=> $cmbperawat,

			  "tgl_bebas_kedua"								=> ($rshemo->fields['tgl_bebas2'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas2'],
			  "bln_bebas_kedua"								=> ($rshemo->fields['bln_bebas2'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas2'],
			  "thn_bebas_kedua"								=> ($rshemo->fields['thn_bebas2'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas2'],
			  "jam_bebas_kedua"								=> ($rshemo->fields['jam_bebas2'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas2'],

			  "dokter_kedua"								=> $cmbdokter2,
			  "perawat_kedua"								=> $cmbperawat2,

			  "jumlah_nacl"									=> ($rshemo->fields['jumlah_nacl'] == "") ? 0 : $rshemo->fields['jumlah_nacl'],
			  "jumlah_dext"									=> ($rshemo->fields['jumlah_dext'] == "") ? 0 : $rshemo->fields['jumlah_dext'],
			  "jumlah_makan_minum"							=> ($rshemo->fields['jumlah_makan_minum'] == "") ? 0 : $rshemo->fields['jumlah_makan_minum'],
			  "jumlah_lain"									=> ($rshemo->fields['jumlah_lain'] == "") ? 0 : $rshemo->fields['jumlah_lain'],
			  "total"										=> $rshemo->fields['total'],
			  "balance"										=> $rshemo->fields['balance'],
			  "catatan_tambahan"							=> $rshemo->fields['catatan_tambahan'],

			  "bb_kering"									=> $rshemo->fields['bb_kering'],
			  "bb_yg_lalu"									=> $rshemo->fields['bb_yg_lalu'],
			  "bb_pos_hd"									=> $rshemo->fields['bb_pos_hd'],
			  "diagnosa"									=> $rshemo->fields['diagnosa'],
			  "tdk_lanjut"									=> $rshemo->fields['tdk_lanjut'],

			  "tdk_keperawatan"								=> $rshemo->fields['tdk_keperawatan'],
			  "eval_keperawatan"							=> $rshemo->fields['eval_keperawatan'],
			  "dischart_planning"							=> $rshemo->fields['dischart_planning'],
			  "catatan_hd"									=> $rshemo->fields['catatan_hd'],
			  "catatan_medis"								=> $rshemo->fields['catatan_medis'],

			  "perawat_ketiga"								=> $cmbperawat3,
			  "nama_perawat_ketiga"							=> ($nama_perawat_ketiga == 'admin') ? "" : $nama_perawat_ketiga,
			  "monitor_gejala_sign"							=> ($rshemo->fields['monitor_gejala_sign']!="") ? "checked='checked'" : "",
			  "from_where"									=> "pasien",
		));
        
        for($x=1;$x<13;$x++){
        	 $tpl->Assign("custom_chk[".$x."]",$custom_chk[$x] == "" ? "" : "checked");
        	 $tpl->Assign("custom_field[".$x."]",$custom_field[$x]);
        }

		$this->tpl = $tpl;			
	}
	
	# adam 2 mei 16
	function sub_pengkajian_rawat_inap_hemodialisa_old290816($base){
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');

		$pre_hd 	= "";
    	$intra_hd 	= "";
    	$post_hd 	= "";
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_ranap_hemodialisa_new_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_ranap_hemodialisa_new.html');
						
		$regpid = $this->get_var('regpid');		
		$pid = $this->get_var('pid');
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);

        $hemo   = "SELECT a.*,
                    to_char(a.tgl_hemo,'DD-MM-YYYY') as tgl_hemo,
                    date_part('hour',a.jam_hemo) as jam,
                    date_part('minute',a.jam_hemo) as menit
                    FROM hemodialisa_new a
                    WHERE a.pid='".$pid."' AND a.regpid='".$regpid."'";
        $rshemo = $base->dbQuery($hemo);

		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
        $vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$tpl->assign(array(
		'VLOGO' 	=> 'images/logo_print.gif',//$vimg,
		'VCOMPANY' 	=> $vcompanyname,
		'VADDRESS' 	=> $vcompanyaddress,
		'VPHONE' 	=> $vcompanyphone,
		'VFAX' 		=> $vcompanyfax,
		'VCITY' 	=> $vcompanycity,
		'VPROV' 	=> $vcompanyprovinsi,
		'VNPWP' 	=> $vcompanynpwp,
		'btnprint'	=> $btnprint,
		));
		
		$doctor_pertama_id = ($rshemo->fields['doctor_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_pertama_id'];
		$nama_dokter_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_pertama_id);
		$sql_dok = "SELECT '' as nama, 0 as doctor_pertama_id UNION SELECT nama, pid as doctor_pertama_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok = $base->dbquery($sql_dok);				
		$cmbdokter = $rs_dok->getmenu2('doctor_pertama_id',$doctor_pertama_id,false,false,0,'id="dokter_pertama" class="textbox"');

		$doctor_kedua_id = ($rshemo->fields['doctor_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['doctor_kedua_id'];
		$nama_dokter_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doctor_kedua_id);
		$sql_dok2 = "SELECT '' as nama, 0 as doctor_kedua_id UNION SELECT nama, pid as doctor_kedua_id
				   FROM list_dokter a, doctor_dept b, department c
				   WHERE a.empid = b.empid 
				   		 AND b.did = c.did
						 AND lower(c.name_formal) like '%hemodialisa%'
				   ORDER BY nama";
		$rs_dok2 = $base->dbquery($sql_dok2);				
		$cmbdokter2 = $rs_dok2->getmenu2('doctor_kedua_id',$doctor_kedua_id,false,false,0,'id="dokter_kedua" class="textbox"');

		$perawat_pertama_id = ($rshemo->fields['perawat_pertama_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_pertama_id'];
		$nama_perawat_pertama = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_pertama_id);
		$sql_per = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per = $base->dbquery($sql_per);
		$cmbperawat = $rs_per->getmenu2('perawat_pertama_id',$perawat_pertama_id,false,false,0,'id="perawat_pertama" class="textbox"');

		$perawat_kedua_id = ($rshemo->fields['perawat_kedua_id'] == '') ? $_SESSION['userdata']->pid : $rshemo->fields['perawat_kedua_id'];
		$nama_perawat_kedua = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$perawat_kedua_id);
		$sql_per2 = "select '' as nama, 0 as pid union select nama, pid from list_perawat order by nama";
		$rs_per2 = $base->dbquery($sql_per2);
		$cmbperawat2 = $rs_per2->getmenu2('perawat_kedua_id',$perawat_kedua_id,false,false,0,'id="perawat_kedua" class="textbox"');

		$flag_doc = $base->dbgetone("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		$flag_nurse = $base->dbgetone("SELECT is_nurse FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		
		if($rshemo->fields['hemoid']){
	    	$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_pre_hd = $base->dbQuery($sql_pre_hd);

	    	$count_pre_hd = $base->dbGetOne("SELECT count(hemophdid) FROM hemodialisa_pre_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_pre_hd = 0;

	    	while (!$res_pre_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_pre_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_pre_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_pre_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$pre_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','P<br />R<br />E<br /><br/>H<br />D', ".$count_pre_hd.", ".$count_data_pre_hd.", 'pre_hd');";
	    		else	
	    			$pre_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_pre_hd->fields['qb']."','".$res_pre_hd->fields['uf_rate']."','".$res_pre_hd->fields['td']."','".$res_pre_hd->fields['hr']."','".$res_pre_hd->fields['rr']."','".$res_pre_hd->fields['suhu']."','".$res_pre_hd->fields['nacl']."','".$res_pre_hd->fields['dext']."','".$res_pre_hd->fields['makan_minum']."','".$res_pre_hd->fields['lain_lain']."','".$res_pre_hd->fields['uf_goal']."','".$res_pre_hd->fields['keterangan_lain']."','".$res_pre_hd->fields['nama_ttd']."','pre_hd');";
       			$count_data_pre_hd++;
       			$res_pre_hd->moveNext();
	    	}

	    	$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_intra_hd = $base->dbQuery($sql_intra_hd);

	    	$count_intra_hd = $base->dbGetOne("SELECT count(hemoihdid) FROM hemodialisa_intra_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_intra_hd = 0;

	    	while (!$res_intra_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_intra_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_intra_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_intra_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$intra_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','I<br />N<br />T<br />R<br />A<br /><br/>H<br />D', ".$count_intra_hd.", ".$count_data_intra_hd.", 'intra_hd');";
	    		else	
	    			$intra_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_intra_hd->fields['qb']."','".$res_intra_hd->fields['uf_rate']."','".$res_intra_hd->fields['td']."','".$res_intra_hd->fields['hr']."','".$res_intra_hd->fields['rr']."','".$res_intra_hd->fields['suhu']."','".$res_intra_hd->fields['nacl']."','".$res_intra_hd->fields['dext']."','".$res_intra_hd->fields['makan_minum']."','".$res_intra_hd->fields['lain_lain']."','".$res_intra_hd->fields['uf_goal']."','".$res_intra_hd->fields['keterangan_lain']."','".$res_intra_hd->fields['nama_ttd']."','intra_hd');";
	    		$count_data_intra_hd++;
	    		$res_intra_hd->moveNext();
	    	}

	    	$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid'];
	    	$res_post_hd = $base->dbQuery($sql_post_hd);

	    	$count_post_hd = $base->dbGetOne("SELECT count(hemopohdid) FROM hemodialisa_post_hd WHERE hemoid = ".$rshemo->fields['hemoid']);
	    	$count_data_post_hd = 0;

	    	while (!$res_post_hd->EOF) {

	    		$jam 	= '';
	    		$menit 	= '';

	    		if($res_post_hd->fields['jam']){
	    			$exp_jam = explode(':', $res_post_hd->fields['jam']);
	    			$jam 	= $exp_jam[0];
	    			$menit 	= $exp_jam[1];
	    		}

	    		$jam_option = '';
		    	for($i=0; $i<24; $i++){
		    		if ($jam == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$menit_option = '';
		    	for($i=0; $i<60; $i++){
		    		if ($menit == $i)
		    			$selected = "selected";
		    		else
		    			$selected = "";
		    		if (strlen($i) == 1) $i = '0'.$i;
		    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
		    	}

		    	$exp_time = explode(":", $res_post_hd->fields['jam']);

		    	if($btnprint=="Print")
	    			$post_hd .= "addRow('".$exp_time['0']."','".$exp_time['1']."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','P<br />O<br />S<br />T<br /><br/>H<br />D', ".$count_post_hd.", ".$count_data_post_hd.", 'post_hd');";
	    		else	
	    			$post_hd .= "addRow('".$jam_option."','".$menit_option."','".$res_post_hd->fields['qb']."','".$res_post_hd->fields['uf_rate']."','".$res_post_hd->fields['td']."','".$res_post_hd->fields['hr']."','".$res_post_hd->fields['rr']."','".$res_post_hd->fields['suhu']."','".$res_post_hd->fields['nacl']."','".$res_post_hd->fields['dext']."','".$res_post_hd->fields['makan_minum']."','".$res_post_hd->fields['lain_lain']."','".$res_post_hd->fields['uf_goal']."','".$res_post_hd->fields['keterangan_lain']."','".$res_post_hd->fields['nama_ttd']."','post_hd');";
	    		$count_data_post_hd++;
	    		$res_post_hd->moveNext();
	    	}
	    }

    	$jam_option_def = '';
    	for($i=0; $i<24; $i++){
    		if (date('H') == $i)
				$selected = "selected";
			else
				$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$jam_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$menit_option_def = '';
    	for($i=0; $i<60; $i++){
    		if (date('i') == $i)
    			$selected = "selected";
    		else
    			$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$menit_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$ada_jam = false;
    	if ($this->get_var('tgl_tdk')){
    		$ada_jam = true;
    	}

        if($nama_dokter_pertama == 'Px Bebas' || $nama_dokter_pertama == 'admin'){ $nama_dokter_pertama = ''; }
        if($nama_dokter_kedua == 'Px Bebas' || $nama_dokter_kedua == 'admin'){ $nama_dokter_kedua = ''; }
        if($nama_perawat_pertama == 'Px Bebas' || $nama_perawat_pertama == 'admin'){ $nama_perawat_pertama = ''; }
        if($nama_perawat_kedua == 'Px Bebas' || $nama_perawat_kedua == 'admin'){ $nama_perawat_kedua = ''; }

		$tpl->assign(array(
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),

			  "nama_dokter_pertama"							=> ($nama_dokter_pertama == 'Px Bebas') ? "" : $nama_dokter_pertama,
			  "nama_dokter_kedua"							=> ($nama_dokter_kedua == 'admin') ? "" : $nama_dokter_kedua,
			  "nama_perawat_pertama"						=> ($nama_perawat_pertama == 'admin') ? "" : $nama_perawat_pertama,
			  "nama_perawat_kedua"							=> ($nama_perawat_kedua == 'admin') ? "" : $nama_perawat_kedua,
			  
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "VDATE_BIRTH" => date('d - M - Y', strtotime($rsid->fields['date_birth'])),
			  "TGL" => ($ada_jam) ? date('d-M-Y', strtotime($this->get_var('tgl_tdk'))) : date('d-M-Y'),
			  "JAM" => ($ada_jam) ? $this->get_var('jam_tdk') : date('H:i'),
			  "MYSID" => MYSID,

			  "pre_hd"										=> $pre_hd,
			  "intra_hd"									=> $intra_hd,
			  "post_hd"										=> $post_hd,

			  "print_btn"									=> ($rshemo->fields['hemoid']) ? 'inline' : 'none',

			  "div_edit"									=> ( $btnprint=="Print" ) ? "display:none;" : "",
			  "div_print"									=> ( $btnprint=="Print" ) ? "" : "display:none;",

			  "vhemoid" 									=> $rshemo->fields['hemoid'],
			  "vpid" 										=> $pid,
			  "vregpid" 									=> $regpid,

			  "jam_option_def"								=> $jam_option_def,
			  "menit_option_def"							=> $menit_option_def,

			  "is_doctor"									=> $flag_doc,
			  "is_nurse"									=> $flag_nurse,

			  "riwayat_alergi_obat_false"					=> ($rshemo->fields['riwayat_alergi_obat']=="f") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_true"					=> ($rshemo->fields['riwayat_alergi_obat']=="t") ? "checked='checked'" : "",
			  "riwayat_alergi_obat_value"					=> $rshemo->fields['riwayat_alergi_obat_value'],
			  "nyeri_false"									=> ($rshemo->fields['nyeri']=="f") ? "checked='checked'" : "",
			  "nyeri_true"									=> ($rshemo->fields['nyeri']=="t") ? "checked='checked'" : "",
			  "nyeri_wong_baker"							=> $rshemo->fields['nyeri_wong_baker'],
			  "resiko_jatuh_getup_go"						=> ($rshemo->fields['resiko_jatuh_getup_go']=="t") ? "checked='checked'" : "",
			  "get_up1_false"								=> ($rshemo->fields['get_up1'] == 'f') ? "checked='checked'" : '',
			  "get_up1_true"								=> ($rshemo->fields['get_up1'] == 't') ? "checked='checked'" : '',
			  "get_up2_false"								=> ($rshemo->fields['get_up2'] == 'f') ? "checked='checked'" : '',
			  "get_up2_true"								=> ($rshemo->fields['get_up2'] == 't') ? "checked='checked'" : '',
			  "resiko_jatuh_tidak"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tidak') ? "checked='checked'" : '',
			  "resiko_jatuh_rendah"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'rendah') ? "checked='checked'" : '',
			  "resiko_jatuh_tinggi"							=> ($rshemo->fields['resiko_jatuh_resiko'] == 'tinggi') ? "checked='checked'" : '',
			  "bb"											=> $rshemo->fields['bb'],
			  "tb"											=> $rshemo->fields['tb'],
			  "td"											=> $rshemo->fields['td'],
			  "nadi"										=> $rshemo->fields['nadi'],
			  "suhu"										=> $rshemo->fields['suhu'],
			  "rr"											=> $rshemo->fields['rr'],
			  "gcs_e"										=> $rshemo->fields['gcs_e'],
			  "gcs_m"										=> $rshemo->fields['gcs_m'],
			  "gcs_v"										=> $rshemo->fields['gcs_v'],
			  "info_dari_pasien"							=> ($rshemo->fields['info_dari'] == 'pasien') ? "checked='checked'" : '',
			  "info_dari_alloanamnesa"						=> ($rshemo->fields['info_dari'] == 'alloanamnesa') ? "checked='checked'" : '',
			  "info_dari_nama"								=> $rshemo->fields['info_dari_nama'],
			  "info_dari_hubungan"							=> $rshemo->fields['info_dari_hubungan'],
			  "keluhan_utama"								=> $rshemo->fields['keluhan_utama'],
			  "riwayat_penyakit"							=> $rshemo->fields['riwayat_penyakit'],
			  "obat_dikonsumsi"								=> $rshemo->fields['obat_dikonsumsi'],
			  "psikologi_tenang"							=> ($rshemo->fields['psikologi'] == 'tenang') ? "checked='checked'" : '',
			  "psikologi_cemas"								=> ($rshemo->fields['psikologi'] == 'cemas') ? "checked='checked'" : '',
			  "psikologi_marah"								=> ($rshemo->fields['psikologi'] == 'marah') ? "checked='checked'" : '',
			  "psikologi_takut"								=> ($rshemo->fields['psikologi'] == 'takut') ? "checked='checked'" : '',
			  "psikologi_sedih"								=> ($rshemo->fields['psikologi'] == 'sedih') ? "checked='checked'" : '',
			  "psikologi_cenderung"							=> ($rshemo->fields['psikologi'] == 'cenderung') ? "checked='checked'" : '',
			  "status_pernikahan_menikah"					=> ($rshemo->fields['status_pernikahan'] == 'menikah') ? "checked='checked'" : '',
			  "status_pernikahan_belum"						=> ($rshemo->fields['status_pernikahan'] == 'belum') ? "checked='checked'" : '',
			  "status_pernikahan_cerai"						=> ($rshemo->fields['status_pernikahan'] == 'cerai') ? "checked='checked'" : '',
			  "hubungan_keluarga_baik"						=> ($rshemo->fields['hubungan_keluarga'] == 'baik') ? "checked='checked'" : '',
			  "hubungan_keluarga_tidak"						=> ($rshemo->fields['hubungan_keluarga'] == 'tidak') ? "checked='checked'" : '',
			  "tempat_tinggal_sendiri"						=> ($rshemo->fields['tempat_tinggal'] == 'sendiri') ? "checked='checked'" : '',
			  "tempat_tinggal_keluarga"						=> ($rshemo->fields['tempat_tinggal'] == 'keluarga') ? "checked='checked'" : '',
			  "tempat_tinggal_lain"							=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? "checked='checked'" : '',
			  "tempat_tinggal_value"						=> (($rshemo->fields['tempat_tinggal'] != '' && !in_array($rshemo->fields['tempat_tinggal'], array('sendiri','keluarga')))) ? $rshemo->fields['tempat_tinggal'] : '',
			  "pekerjaan"									=> $rshemo->fields['pekerjaan'],
			  "hasil_penunjang"								=> $rshemo->fields['hasil_penunjang'],
			  "keadaan_umum_baik"							=> ($rshemo->fields['keadaan_umum'] == 'baik') ? "checked='checked'" : '',
			  "keadaan_umum_lemah"							=> ($rshemo->fields['keadaan_umum'] == 'lemah') ? "checked='checked'" : '',
			  "keadaan_umum_kesakitan"						=> ($rshemo->fields['keadaan_umum'] == 'kesakitan') ? "checked='checked'" : '',
			  "keadaan_umum_pucat"							=> ($rshemo->fields['keadaan_umum'] == 'pucat') ? "checked='checked'" : '',
			  "keadaan_umum_lain"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? "checked='checked'" : '',
			  "keadaan_umum_value"							=> (($rshemo->fields['keadaan_umum'] != '' && !in_array($rshemo->fields['keadaan_umum'], array('baik','lemah','kesakitan','pucat')))) ? $rshemo->fields['keadaan_umum'] : '',
			  "pemeriksaan"									=> $rshemo->fields['pemeriksaan'],
			  "akses_vaskular_av"							=> ($rshemo->fields['akses_vaskular'] == 'av') ? "checked='checked'" : '',
			  "akses_vaskular_femoral"						=> ($rshemo->fields['akses_vaskular'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_subclavia"						=> ($rshemo->fields['hd_katetter'] == 'subclavia') ? "checked='checked'" : '',
			  "hd_katetter_femoral"							=> ($rshemo->fields['hd_katetter'] == 'femoral') ? "checked='checked'" : '',
			  "hd_katetter_lain"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? "checked='checked'" : '',
			  "hd_katetter_value"							=> (($rshemo->fields['hd_katetter'] != '' && !in_array($rshemo->fields['hd_katetter'], array('subclavia','femoral')))) ? $rshemo->fields['hd_katetter'] : '',
			  "kelebihan_volume_cairan"						=> ($rshemo->fields['kelebihan_volume_cairan']=="t") ? "checked='checked'" : "",
			  "gangguan_keseimbangan_elektrolit"			=> ($rshemo->fields['gangguan_keseimbangan_elektrolit']=="t") ? "checked='checked'" : "",
			  "gangguan_pertukaran_gas"						=> ($rshemo->fields['gangguan_pertukaran_gas']=="t") ? "checked='checked'" : "",
			  "pola_nafas_tidak_efektif"					=> ($rshemo->fields['pola_nafas_tidak_efektif']=="t") ? "checked='checked'" : "",
			  "penurunan_curah_jantung"						=> ($rshemo->fields['penurunan_curah_jantung']=="t") ? "checked='checked'" : "",
			  "tidak_patuh_diet"							=> ($rshemo->fields['tidak_patuh_diet']=="t") ? "checked='checked'" : "",
			  "nutrisi_kurang"								=> ($rshemo->fields['nutrisi_kurang']=="t") ? "checked='checked'" : "",
			  "monitor_bb"									=> ($rshemo->fields['monitor_bb']=="t") ? "checked='checked'" : "",
			  "monitor_intake_output"						=> ($rshemo->fields['monitor_intake_output']=="t") ? "checked='checked'" : "",
			  "atur_posisi_pasien"							=> ($rshemo->fields['atur_posisi_pasien']=="t") ? "checked='checked'" : "",
			  "monitor_vital_sign"							=> ($rshemo->fields['monitor_vital_sign']=="t") ? "checked='checked'" : "",
			  "o2"											=> ($rshemo->fields['o2']!="") ? "checked='checked'" : "",
			  "o2_value"									=> $rshemo->fields['o2'],
			  "hentikan_hd"									=> ($rshemo->fields['hentikan_hd'] == "t") ? "checked='checked'" : "",
			  "beri_cairan_sesuai_indikasi"					=> ($rshemo->fields['beri_cairan_sesuai_indikasi']=="t") ? "checked='checked'" : "",
			  "kaji_kemampuan_pasien"						=> ($rshemo->fields['kaji_kemampuan_pasien']=="t") ? "checked='checked'" : "",
			  "penkes"										=> ($rshemo->fields['penkes']!="") ? "checked='checked'" : "",
			  "penkes_value"								=> $rshemo->fields['penkes'],
			  "instruksi_inisiasi"							=> ($rshemo->fields['instruksi_inisiasi']=="t") ? "checked='checked'" : "",
			  "instruksi_akut"								=> ($rshemo->fields['instruksi_akut']=="t") ? "checked='checked'" : "",
			  "instruksi_rutin"								=> ($rshemo->fields['instruksi_rutin']=="t") ? "checked='checked'" : "",
			  "instruksi_pre_op"							=> ($rshemo->fields['instruksi_pre_op']=="t") ? "checked='checked'" : "",
			  "instruksi_sled"								=> ($rshemo->fields['instruksi_sled']!="") ? "checked='checked'" : "",
			  "instruksi_sled_value"						=> $rshemo->fields['instruksi_sled'],
			  "instruksi_td"								=> ($rshemo->fields['instruksi_td']!="") ? "checked='checked'" : "",
			  "instruksi_td_value"							=> $rshemo->fields['instruksi_td'],
			  "qb"											=> ($rshemo->fields['qb']!="") ? "checked='checked'" : "",
			  "qb_value"									=> $rshemo->fields['qb'],
			  "qd"											=> ($rshemo->fields['qd']!="") ? "checked='checked'" : "",
			  "qd_value"									=> $rshemo->fields['qd'],
			  "uf_goal"										=> ($rshemo->fields['uf_goal']!="") ? "checked='checked'" : "",
			  "uf_goal_value"								=> $rshemo->fields['uf_goal'],
			  "na_concetrate"								=> ($rshemo->fields['na_concetrate']!="") ? "checked='checked'" : "",
			  "na_concetrate_value"							=> $rshemo->fields['na_concetrate'],
			  "start_na"									=> ($rshemo->fields['start_na']!="") ? "checked='checked'" : "",
			  "start_na_value"								=> $rshemo->fields['start_na'],
			  "uf"											=> ($rshemo->fields['uf']!="") ? "checked='checked'" : "",
			  "uf_value"									=> $rshemo->fields['uf'],
			  "asetat"										=> ($rshemo->fields['asetat']=="t") ? "checked='checked'" : "",
			  "bicarbonat"									=> ($rshemo->fields['bicarbonat']=="t") ? "checked='checked'" : "",
			  "condactivity"								=> ($rshemo->fields['condactivity']!="") ? "checked='checked'" : "",
			  "condactivity_value"							=> $rshemo->fields['condactivity'],
			  "temperature"									=> ($rshemo->fields['temperature']!="") ? "checked='checked'" : "",
			  "temperature_value"							=> $rshemo->fields['temperature'],
			  "dosis_sirkulasi"								=> ($rshemo->fields['dosis_sirkulasi']!="") ? "checked='checked'" : "",
			  "dosis_sirkulasi_value"						=> $rshemo->fields['dosis_sirkulasi'],
			  "dosis_maintenance"							=> ($rshemo->fields['dosis_maintenance']!="") ? "checked='checked'" : "",
			  "dosis_maintenance_value"						=> $rshemo->fields['dosis_maintenance'],
			  "dosis_maintenance_continue"					=> ($rshemo->fields['dosis_maintenance_continue']=="t") ? "checked='checked'" : "",
			  "tanpa_heparin"								=> ($rshemo->fields['tanpa_heparin']!="") ? "checked='checked'" : "",
			  "tanpa_heparin_value"							=> $rshemo->fields['tanpa_heparin'],
			  "dosis_awal"									=> ($rshemo->fields['dosis_awal']!="") ? "checked='checked'" : "",
			  "dosis_awal_value"							=> $rshemo->fields['dosis_awal'],
			  "intermitten"									=> ($rshemo->fields['intermitten']!="") ? "checked='checked'" : "",
			  "intermitten_value"							=> $rshemo->fields['intermitten'],
			  "program_bilas_nacl"							=> ($rshemo->fields['program_bilas_nacl']=="t") ? "checked='checked'" : "",
                          "apakah_pasien_kurus_false"                                   => ($rshemo->fields['apakah_pasien_kurus']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "apakah_pasien_kurus_true"                                    => ($rshemo->fields['apakah_pasien_kurus']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "apakah_ada_penurunan_bb_false"                               => ($rshemo->fields['apakah_ada_penurunan_bb']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "apakah_ada_penurunan_bb_true"                                => ($rshemo->fields['apakah_ada_penurunan_bb']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "terdapat_salah_satu_kondisi_false"                   => ($rshemo->fields['terdapat_salah_satu_kondisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "terdapat_salah_satu_kondisi_true"                    => ($rshemo->fields['terdapat_salah_satu_kondisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "apakah_malnutrisi_false"                                             => ($rshemo->fields['apakah_malnutrisi']=="f") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "apakah_malnutrisi_true"                                              => ($rshemo->fields['apakah_malnutrisi']=="t") ? (($btnprint=="Print")?"&#10004;":"checked='checked'") : "",
                          "beresiko_malnutrisi_false"                                   => ($rshemo->fields['beresiko_malnutrisi']=="f") ? "checked='checked'" : "",
                          "beresiko_malnutrisi_true"                                    => ($rshemo->fields['beresiko_malnutrisi']=="t") ? (($btnprint=="Print")?"YA":"checked='checked'") : (($btnprint=="Print")?"TIDAK":""), 
			  "tgl_bebas"									=> ($rshemo->fields['tgl_bebas'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas'],
			  "bln_bebas"									=> ($rshemo->fields['bln_bebas'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas'],
			  "thn_bebas"									=> ($rshemo->fields['thn_bebas'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas'],
			  "jam_bebas"									=> ($rshemo->fields['jam_bebas'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas'],

			  "dokter_pertama"								=> $cmbdokter,
			  "perawat_pertama"								=> $cmbperawat,

			  "tgl_bebas_kedua"								=> ($rshemo->fields['tgl_bebas2'] == '') ? (($ada_jam) ? date('d', strtotime($this->get_var('tgl_tdk'))):date('d')) : $rshemo->fields['tgl_bebas2'],
			  "bln_bebas_kedua"								=> ($rshemo->fields['bln_bebas2'] == '') ? (($ada_jam) ? date('m', strtotime($this->get_var('tgl_tdk'))):date('m')) : $rshemo->fields['bln_bebas2'],
			  "thn_bebas_kedua"								=> ($rshemo->fields['thn_bebas2'] == '') ? (($ada_jam) ? date('Y', strtotime($this->get_var('tgl_tdk'))):date('Y')) : $rshemo->fields['thn_bebas2'],
			  "jam_bebas_kedua"								=> ($rshemo->fields['jam_bebas2'] == '') ? (($ada_jam) ? $this->get_var('jam_tdk'):date('H:i')) : $rshemo->fields['jam_bebas2'],

			  "dokter_kedua"								=> $cmbdokter2,
			  "perawat_kedua"								=> $cmbperawat2,

			  "jumlah_nacl"									=> ($rshemo->fields['jumlah_nacl'] == "") ? 0 : $rshemo->fields['jumlah_nacl'],
			  "jumlah_dext"									=> ($rshemo->fields['jumlah_dext'] == "") ? 0 : $rshemo->fields['jumlah_dext'],
			  "jumlah_makan_minum"							=> ($rshemo->fields['jumlah_makan_minum'] == "") ? 0 : $rshemo->fields['jumlah_makan_minum'],
			  "jumlah_lain"									=> ($rshemo->fields['jumlah_lain'] == "") ? 0 : $rshemo->fields['jumlah_lain'],
			  "total"										=> $rshemo->fields['total'],
			  "balance"										=> $rshemo->fields['balance'],
			  "catatan_tambahan"							=> $rshemo->fields['catatan_tambahan'],
		));
        
		$this->tpl = $tpl;	
	}

	# adam
	function sub_hemodialisa_actnew_ranap($base)/*{{{*/
	{    
        $hemoid       		= $this->get_var('hemoid');

        $pre_hd_jam       	= $this->get_var('pre_hd_jam');
        $pre_hd_menit     	= $this->get_var('pre_hd_menit');
        $pre_hd_qb        	= $this->get_var('pre_hd_qb');
        $pre_hd_uf   		= $this->get_var('pre_hd_uf');
        $pre_hd_td       	= $this->get_var('pre_hd_td');
        $pre_hd_hr        	= $this->get_var('pre_hd_hr');
        $pre_hd_rr        	= $this->get_var('pre_hd_rr');
        $pre_hd_suhu      	= $this->get_var('pre_hd_suhu');
        $pre_hd_nacl      	= $this->get_var('pre_hd_nacl');
        $pre_hd_dext   		= $this->get_var('pre_hd_dext');
        $pre_hd_makan      	= $this->get_var('pre_hd_makan');
        $pre_hd_lain  		= $this->get_var('pre_hd_lain');
        $pre_hd_uf_goal  	= $this->get_var('pre_hd_uf_goal');
        $pre_hd_keterangan 	= $this->get_var('pre_hd_keterangan');
        $pre_hd_nama  		= $this->get_var('pre_hd_nama');

        $intra_hd_jam       = $this->get_var('intra_hd_jam');
        $intra_hd_menit     = $this->get_var('intra_hd_menit');
        $intra_hd_qb        = $this->get_var('intra_hd_qb');
        $intra_hd_uf   		= $this->get_var('intra_hd_uf');
        $intra_hd_td       	= $this->get_var('intra_hd_td');
        $intra_hd_hr        = $this->get_var('intra_hd_hr');
        $intra_hd_rr        = $this->get_var('intra_hd_rr');
        $intra_hd_suhu      = $this->get_var('intra_hd_suhu');
        $intra_hd_nacl      = $this->get_var('intra_hd_nacl');
        $intra_hd_dext   	= $this->get_var('intra_hd_dext');
        $intra_hd_makan     = $this->get_var('intra_hd_makan');
        $intra_hd_lain  	= $this->get_var('intra_hd_lain');
        $intra_hd_uf_goal  	= $this->get_var('intra_hd_uf_goal');
        $intra_hd_keterangan= $this->get_var('intra_hd_keterangan');
        $intra_hd_nama  	= $this->get_var('intra_hd_nama');

        $post_hd_jam       	= $this->get_var('post_hd_jam');
        $post_hd_menit     	= $this->get_var('post_hd_menit');
        $post_hd_qb        	= $this->get_var('post_hd_qb');
        $post_hd_uf   		= $this->get_var('post_hd_uf');
        $post_hd_td       	= $this->get_var('post_hd_td');
        $post_hd_hr        	= $this->get_var('post_hd_hr');
        $post_hd_rr        	= $this->get_var('post_hd_rr');
        $post_hd_suhu      	= $this->get_var('post_hd_suhu');
        $post_hd_nacl      	= $this->get_var('post_hd_nacl');
        $post_hd_dext   	= $this->get_var('post_hd_dext');
        $post_hd_makan      = $this->get_var('post_hd_makan');
        $post_hd_lain  		= $this->get_var('post_hd_lain');
        $post_hd_uf_goal  	= $this->get_var('post_hd_uf_goal');
        $post_hd_keterangan = $this->get_var('post_hd_keterangan');
        $post_hd_nama  		= $this->get_var('post_hd_nama');
        
        $jmid 		= $this->get_var('jmid');
        $regpid 	= $this->get_var('regpid');		
        $ptid 		= $this->get_var('ptid');
        $pid 		= $this->get_var('pid');
        $hcpid 		= $this->get_var('hcpid');
        $btnprint 	= $this->get_var('btnprint');

        $tgl_bebas 	= $this->get_var('tgl_bebas');
        $bln_bebas 	= $this->get_var('bln_bebas');
        $thn_bebas 	= $this->get_var('thn_bebas');
        $jam_bebas 	= $this->get_var('jam_bebas');

        $tgl_bebas2 = $this->get_var('tgl_bebas2');
        $bln_bebas2 = $this->get_var('bln_bebas2');
        $thn_bebas2 = $this->get_var('thn_bebas2');
        $jam_bebas2 = $this->get_var('jam_bebas2');
		$record['ptid'] = $this->get_var('ptid');
		$record['jmid'] = $this->get_var('jmid');
		$record['regpid'] = $this->get_var('regpid');
		$record['pid'] = $this->get_var('pid');
		$record['tgl_hemo'] = $this->get_var('tgl_tdk');
		$record['jam_hemo'] = $this->get_var('jam_tdk');

        $record['riwayat_alergi_obat'] = ($this->get_var('riwayat_alergi_obat') == '') ? 'f' : $this->get_var('riwayat_alergi_obat');
        $record['riwayat_alergi_obat_value'] = $this->get_var('riwayat_alergi_obat_value');
        $record['nyeri'] = ($this->get_var('nyeri') == '') ? 'f' : $this->get_var('nyeri');
		$record['nyeri_wong_baker'] = addslashes($this->get_var('nyeri_wong_baker'));
        $record['resiko_jatuh_getup_go'] = ($this->get_var('resiko_jatuh_getup_go') == '') ? 'f' : $this->get_var('resiko_jatuh_getup_go');
		$record['get_up1'] = ($this->get_var('get_up1') == '') ? 'f' : $this->get_var('get_up1');
		$record['get_up2'] = ($this->get_var('get_up2') == '') ? 'f' : $this->get_var('get_up2');
		$record['resiko_jatuh_resiko'] = $this->get_var('resiko_jatuh_value');
		$record['bb'] = addslashes($this->get_var('bb'));
		$record['tb'] = addslashes($this->get_var('tb'));
		$record['td'] = addslashes($this->get_var('td'));
		$record['nadi'] = addslashes($this->get_var('nadi'));
		$record['suhu'] = addslashes($this->get_var('suhu'));
		$record['rr'] = addslashes($this->get_var('rr'));
		$record['gcs_e'] = addslashes($this->get_var('gcs_e'));
		$record['gcs_m'] = addslashes($this->get_var('gcs_m'));
		$record['gcs_v'] = $this->get_var('gcs_v');

		$record['info_dari'] = $this->get_var('info_dari');
		$record['info_dari_nama'] = addslashes($this->get_var('info_dari_nama'));
		$record['info_dari_hubungan'] = addslashes($this->get_var('info_dari_hubungan'));
		$record['keluhan_utama'] = addslashes($this->get_var('keluhan_utama'));
		$record['riwayat_penyakit'] = addslashes($this->get_var('riwayat_penyakit'));
		$record['obat_dikonsumsi'] = addslashes($this->get_var('obat_dikonsumsi'));
		$record['psikologi'] = addslashes($this->get_var('psikologi'));
		$record['status_pernikahan'] = addslashes($this->get_var('status_pernikahan'));
		$record['hubungan_keluarga'] = addslashes($this->get_var('hubungan_keluarga'));
		$record['tempat_tinggal'] = ($this->get_var('tempat_tinggal') == 'lain') ? $this->get_var('tempat_tinggal_value') : $this->get_var('tempat_tinggal');
		$record['pekerjaan'] = addslashes($this->get_var('pekerjaan'));
		$record['hasil_penunjang'] = addslashes($this->get_var('hasil_penunjang'));
		$record['keadaan_umum'] = ($this->get_var('keadaan_umum') == 'lain') ? $this->get_var('keadaan_umum_value') : $this->get_var('keadaan_umum');
		$record['pemeriksaan'] = addslashes($this->get_var('pemeriksaan'));
		$record['akses_vaskular'] = addslashes($this->get_var('akses_vaskular'));
		$record['hd_katetter'] = ($this->get_var('hd_katetter') == 'lain') ? $this->get_var('hd_katetter_value') : $this->get_var('hd_katetter');
		$record['kelebihan_volume_cairan'] =($this->get_var('kelebihan_volume_cairan') == '') ? 'f' : $this->get_var('kelebihan_volume_cairan');
		$record['gangguan_keseimbangan_elektrolit'] = ($this->get_var('gangguan_keseimbangan_elektrolit') == '') ? 'f' : $this->get_var('gangguan_keseimbangan_elektrolit');
		$record['gangguan_pertukaran_gas'] = ($this->get_var('gangguan_pertukaran_gas') == '') ? 'f' : $this->get_var('gangguan_pertukaran_gas');
		$record['pola_nafas_tidak_efektif'] = ($this->get_var('pola_nafas_tidak_efektif') == '') ? 'f' : $this->get_var('pola_nafas_tidak_efektif');
		$record['penurunan_curah_jantung'] = ($this->get_var('penurunan_curah_jantung') == '') ? 'f' : $this->get_var('penurunan_curah_jantung');
		$record['tidak_patuh_diet'] = ($this->get_var('tidak_patuh_diet') == '') ? 'f' : $this->get_var('tidak_patuh_diet');

		$record['nutrisi_kurang'] = ($this->get_var('nutrisi_kurang') == '') ? 'f' : $this->get_var('nutrisi_kurang');
		$record['monitor_bb'] = ($this->get_var('monitor_bb') == '') ? 'f' : $this->get_var('monitor_bb');
		$record['monitor_intake_output'] = ($this->get_var('monitor_intake_output') == '') ? 'f' : $this->get_var('monitor_intake_output');
		$record['atur_posisi_pasien'] = ($this->get_var('atur_posisi_pasien') == '') ? 'f' : $this->get_var('atur_posisi_pasien');
		$record['monitor_vital_sign'] = ($this->get_var('monitor_vital_sign') == '') ? 'f' : $this->get_var('monitor_vital_sign');

		$record['o2'] = addslashes($this->get_var('o2_value'));
		$record['beri_cairan_sesuai_indikasi'] = ($this->get_var('beri_cairan_sesuai_indikasi') == '') ? 'f' : $this->get_var('beri_cairan_sesuai_indikasi');
		$record['hentikan_hd'] = ($this->get_var('hentikan_hd') == '') ? 'f' : $this->get_var('hentikan_hd');
		$record['kaji_kemampuan_pasien'] = ($this->get_var('kaji_kemampuan_pasien') == '') ? 'f' : $this->get_var('kaji_kemampuan_pasien');

		$record['penkes'] = $this->get_var('penkes_value');
		$record['instruksi_inisiasi'] = ($this->get_var('instruksi_inisiasi') == '') ? 'f' : $this->get_var('instruksi_inisiasi');
		$record['instruksi_akut'] = ($this->get_var('instruksi_akut') == '') ? 'f' : $this->get_var('instruksi_akut');
		$record['instruksi_rutin'] = ($this->get_var('instruksi_rutin') == '') ? 'f' : $this->get_var('instruksi_rutin');
		$record['instruksi_pre_op'] = ($this->get_var('instruksi_pre_op') == '') ? 'f' : $this->get_var('instruksi_pre_op');
		$record['instruksi_sled'] = $this->get_var('instruksi_sled_value');
		$record['instruksi_td'] = $this->get_var('instruksi_td_value');

		$record['qb'] = $this->get_var('qb_value');
		$record['qd'] = $this->get_var('qd_value');
		$record['uf_goal'] = $this->get_var('uf_goal_value');
		$record['na_concetrate'] = $this->get_var('na_concetrate_value');
		$record['start_na'] = $this->get_var('start_na_value');
		$record['uf'] = $this->get_var('uf_value');
		$record['asetat'] = ($this->get_var('asetat') == '') ? 'f' : $this->get_var('asetat');
		$record['bicarbonat'] = ($this->get_var('bicarbonat') == '') ? 'f' : $this->get_var('bicarbonat');
		$record['condactivity'] = $this->get_var('condactivity_value');
		$record['temperature'] = $this->get_var('temperature_value');
		$record['dosis_sirkulasi'] = $this->get_var('dosis_sirkulasi_value');
		$record['dosis_maintenance'] = $this->get_var('dosis_maintenance');
		$record['dosis_maintenance_continue'] = ($this->get_var('dosis_maintenance_continue') == '') ? 'f' : $this->get_var('dosis_maintenance_continue');
		$record['tanpa_heparin'] = $this->get_var('tanpa_heparin_value');
		$record['dosis_awal'] = $this->get_var('dosis_awal_kontinu');
		$record['intermitten'] = $this->get_var('intermitten_value');
		$record['program_bilas_nacl'] = ($this->get_var('program_bilas_nacl') == '') ? 'f' : $this->get_var('program_bilas_nacl');
		$record['apakah_pasien_kurus'] = ($this->get_var('apakah_pasien_kurus') == '') ? 'f' : $this->get_var('apakah_pasien_kurus');
		$record['apakah_ada_penurunan_bb'] = ($this->get_var('apakah_ada_penurunan_bb') == '') ? 'f' : $this->get_var('apakah_ada_penurunan_bb');
		$record['terdapat_salah_satu_kondisi'] = ($this->get_var('terdapat_salah_satu_kondisi') == '') ? 'f' : $this->get_var('terdapat_salah_satu_kondisi');
		$record['apakah_malnutrisi'] = ($this->get_var('apakah_malnutrisi') == '') ? 'f' : $this->get_var('apakah_malnutrisi');
		$record['beresiko_malnutrisi'] = ($this->get_var('beresiko_malnutrisi') == '') ? 'f' : $this->get_var('beresiko_malnutrisi');
		$record['doctor_pertama_id'] = ($this->get_var('doctor_pertama_id') == '0') ? NULL : $this->get_var('doctor_pertama_id');
		$record['perawat_pertama_id'] = ($this->get_var('perawat_pertama_id') == '0') ? NULL : $this->get_var('perawat_pertama_id');
		$record['jumlah_nacl'] = $this->get_var('jumlah_nacl');
		$record['jumlah_dext'] = $this->get_var('jumlah_dext');
		$record['jumlah_makan_minum'] = $this->get_var('jumlah_makan_minum');
		$record['jumlah_lain'] = $this->get_var('jumlah_lain');
		$record['total'] = $this->get_var('total');
		$record['balance'] = $this->get_var('balance');
		$record['catatan_tambahan'] = $this->get_var('catatan_tambahan');
		$record['doctor_kedua_id'] = ($this->get_var('doctor_kedua_id') == '0') ? NULL : $this->get_var('doctor_kedua_id');
		$record['perawat_kedua_id'] = ($this->get_var('perawat_kedua_id') == '0') ? NULL : $this->get_var('perawat_kedua_id');
		$record['tgl_bebas'] = $this->get_var('tgl_bebas');
		$record['bln_bebas'] = $this->get_var('bln_bebas');
		$record['thn_bebas'] = $this->get_var('thn_bebas');
		$record['jam_bebas'] = $this->get_var('jam_bebas');
		$record['tgl_bebas2'] = $this->get_var('tgl_bebas2');
		$record['bln_bebas2'] = $this->get_var('bln_bebas2');
		$record['thn_bebas2'] = $this->get_var('thn_bebas2');
		$record['jam_bebas2'] = $this->get_var('jam_bebas2');
        
		if($hemoid=='')
		{			
			$sql = "SELECT * FROM hemodialisa_new WHERE 2=1";
			$rs = $base->dbquery($sql);		
			$sqli[]= $base->db->getInsertSQL($rs,$record);

			$hemoid  = $base->dbGetOne("SELECT last_value FROM hemodialisa_new_hemoid_seq");

			if($hemoid > 1){
				$hemoid += 1;
			}

			if($this->get_var('pre_hd_jam')){
				foreach ($pre_hd_jam as $k=>$v) 
				{	
		    		$pre_hd['hemoid'] 				= $hemoid;
		    		$pre_hd['jam'] 					= $pre_hd_jam[$k].':'.$pre_hd_menit[$k];
		    		$pre_hd['qb'] 					= $pre_hd_qb[$k];
		    		$pre_hd['uf_rate'] 				= $pre_hd_uf[$k];
		    		$pre_hd['td'] 					= $pre_hd_td[$k];
		    		$pre_hd['hr'] 					= $pre_hd_hr[$k];
		    		$pre_hd['rr'] 					= $pre_hd_rr[$k];
		    		$pre_hd['suhu'] 				= $pre_hd_suhu[$k];
		    		$pre_hd['nacl'] 				= $pre_hd_nacl[$k];
		    		$pre_hd['dext']					= $pre_hd_dext[$k];
		    		$pre_hd['makan_minum'] 			= $pre_hd_makan[$k];
		    		$pre_hd['lain_lain'] 			= $pre_hd_lain[$k];
		    		$pre_hd['uf_goal'] 				= $pre_hd_uf_goal[$k];
		    		$pre_hd['keterangan_lain'] 		= $pre_hd_keterangan[$k];
		    		$pre_hd['nama_ttd'] 			= $pre_hd_nama[$k];
				}

				$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE 2=1";
				$rs_pre_hd = $base->dbquery($sql_pre_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_pre_hd,$pre_hd);
			}

			if($this->get_var('intra_hd_jam')){
				foreach ($intra_hd_jam as $k=>$v) 
				{	
		    		$intra_hd['hemoid'] 			= $hemoid;
		    		$intra_hd['jam'] 				= $intra_hd_jam[$k].':'.$intra_hd_menit[$k];
		    		$intra_hd['qb'] 				= $intra_hd_qb[$k];
		    		$intra_hd['uf_rate'] 			= $intra_hd_uf[$k];
		    		$intra_hd['td'] 				= $intra_hd_td[$k];
		    		$intra_hd['hr'] 				= $intra_hd_hr[$k];
		    		$intra_hd['rr'] 				= $intra_hd_rr[$k];
		    		$intra_hd['suhu'] 				= $intra_hd_suhu[$k];
		    		$intra_hd['nacl'] 				= $intra_hd_nacl[$k];
		    		$intra_hd['dext']				= $intra_hd_dext[$k];
		    		$intra_hd['makan_minum'] 		= $intra_hd_makan[$k];
		    		$intra_hd['lain_lain'] 			= $intra_hd_lain[$k];
		    		$intra_hd['uf_goal'] 			= $intra_hd_uf_goal[$k];
		    		$intra_hd['keterangan_lain'] 	= $intra_hd_keterangan[$k];
		    		$intra_hd['nama_ttd'] 			= $intra_hd_nama[$k];
				}

				$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE 2=1";
				$rs_intra_hd = $base->dbquery($sql_intra_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_intra_hd,$intra_hd);
			}

			if($this->get_var('post_hd_jam')){
				foreach ($post_hd_jam as $k=>$v) 
				{	
		    		$post_hd['hemoid'] 				= $hemoid;
		    		$post_hd['jam'] 				= $post_hd_jam[$k].':'.$post_hd_menit[$k];
		    		$post_hd['qb'] 					= $post_hd_qb[$k];
		    		$post_hd['uf_rate'] 			= $post_hd_uf[$k];
		    		$post_hd['td'] 					= $post_hd_td[$k];
		    		$post_hd['hr'] 					= $post_hd_hr[$k];
		    		$post_hd['rr'] 					= $post_hd_rr[$k];
		    		$post_hd['suhu'] 				= $post_hd_suhu[$k];
		    		$post_hd['nacl'] 				= $post_hd_nacl[$k];
		    		$post_hd['dext']				= $post_hd_dext[$k];
		    		$post_hd['makan_minum'] 		= $post_hd_makan[$k];
		    		$post_hd['lain_lain'] 			= $post_hd_lain[$k];
		    		$post_hd['uf_goal'] 			= $post_hd_uf_goal[$k];
		    		$post_hd['keterangan_lain'] 	= $post_hd_keterangan[$k];
		    		$post_hd['nama_ttd'] 			= $post_hd_nama[$k];
				}

				$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE 2=1";
				$rs_post_hd = $base->dbquery($sql_post_hd);		
				$sqli[] = $base->db->getInsertSQL($rs_post_hd,$post_hd);
			}
		}
		else
		{			
		  
			$sql = "SELECT * FROM hemodialisa_new WHERE hemoid = ".$hemoid;
			$rs = $base->dbquery($sql);		
			$sqli[] = $base->db->getUpdateSQL($rs,$record);
            
			$sqlhapus1 = "DELETE FROM hemodialisa_pre_hd WHERE hemoid = ".$hemoid;
			$rshapus1 = $base->dbquery($sqlhapus1);	

			$sqlhapus2 = "DELETE FROM hemodialisa_intra_hd WHERE hemoid = ".$hemoid;
			$rshapus2 = $base->dbquery($sqlhapus2);	

			$sqlhapus3 = "DELETE FROM hemodialisa_post_hd WHERE hemoid = ".$hemoid;
			$rshapus3 = $base->dbquery($sqlhapus3);		

            if($this->get_var('pre_hd_jam')){
				foreach ($pre_hd_jam as $k=>$v) 
				{	
		    		$pre_hd['hemoid'] 				= $hemoid;
		    		$pre_hd['jam'] 					= $pre_hd_jam[$k].':'.$pre_hd_menit[$k];
		    		$pre_hd['qb'] 					= $pre_hd_qb[$k];
		    		$pre_hd['uf_rate'] 				= $pre_hd_uf[$k];
		    		$pre_hd['td'] 					= $pre_hd_td[$k];
		    		$pre_hd['hr'] 					= $pre_hd_hr[$k];
		    		$pre_hd['rr'] 					= $pre_hd_rr[$k];
		    		$pre_hd['suhu'] 				= $pre_hd_suhu[$k];
		    		$pre_hd['nacl'] 				= $pre_hd_nacl[$k];
		    		$pre_hd['dext']					= $pre_hd_dext[$k];
		    		$pre_hd['makan_minum'] 			= $pre_hd_makan[$k];
		    		$pre_hd['lain_lain'] 			= $pre_hd_lain[$k];
		    		$pre_hd['uf_goal'] 				= $pre_hd_uf_goal[$k];
		    		$pre_hd['keterangan_lain'] 		= $pre_hd_keterangan[$k];
		    		$pre_hd['nama_ttd'] 			= $pre_hd_nama[$k];

		    		$sql_pre_hd = "SELECT * FROM hemodialisa_pre_hd WHERE hemoid = ".$hemoid;
					$rs_pre_hd = $base->dbquery($sql_pre_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_pre_hd,$pre_hd);
				}
			}

			if($this->get_var('intra_hd_jam')){
				foreach ($intra_hd_jam as $k=>$v) 
				{	
		    		$intra_hd['hemoid'] 			= $hemoid;
		    		$intra_hd['jam'] 				= $intra_hd_jam[$k].':'.$intra_hd_menit[$k];
		    		$intra_hd['qb'] 				= $intra_hd_qb[$k];
		    		$intra_hd['uf_rate'] 			= $intra_hd_uf[$k];
		    		$intra_hd['td'] 				= $intra_hd_td[$k];
		    		$intra_hd['hr'] 				= $intra_hd_hr[$k];
		    		$intra_hd['rr'] 				= $intra_hd_rr[$k];
		    		$intra_hd['suhu'] 				= $intra_hd_suhu[$k];
		    		$intra_hd['nacl'] 				= $intra_hd_nacl[$k];
		    		$intra_hd['dext']				= $intra_hd_dext[$k];
		    		$intra_hd['makan_minum'] 		= $intra_hd_makan[$k];
		    		$intra_hd['lain_lain'] 			= $intra_hd_lain[$k];
		    		$intra_hd['uf_goal'] 			= $intra_hd_uf_goal[$k];
		    		$intra_hd['keterangan_lain'] 	= $intra_hd_keterangan[$k];
		    		$intra_hd['nama_ttd'] 			= $intra_hd_nama[$k];

		    		$sql_intra_hd = "SELECT * FROM hemodialisa_intra_hd WHERE hemoid = ".$hemoid;
					$rs_intra_hd = $base->dbquery($sql_intra_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_intra_hd,$intra_hd);
				}
			}

			if($this->get_var('post_hd_jam')){
				foreach ($post_hd_jam as $k=>$v) 
				{	
		    		$post_hd['hemoid'] 				= $hemoid;
		    		$post_hd['jam'] 				= $post_hd_jam[$k].':'.$post_hd_menit[$k];
		    		$post_hd['qb'] 					= $post_hd_qb[$k];
		    		$post_hd['uf_rate'] 			= $post_hd_uf[$k];
		    		$post_hd['td'] 					= $post_hd_td[$k];
		    		$post_hd['hr'] 					= $post_hd_hr[$k];
		    		$post_hd['rr'] 					= $post_hd_rr[$k];
		    		$post_hd['suhu'] 				= $post_hd_suhu[$k];
		    		$post_hd['nacl'] 				= $post_hd_nacl[$k];
		    		$post_hd['dext']				= $post_hd_dext[$k];
		    		$post_hd['makan_minum'] 		= $post_hd_makan[$k];
		    		$post_hd['lain_lain'] 			= $post_hd_lain[$k];
		    		$post_hd['uf_goal'] 			= $post_hd_uf_goal[$k];
		    		$post_hd['keterangan_lain'] 	= $post_hd_keterangan[$k];
		    		$post_hd['nama_ttd'] 			= $post_hd_nama[$k];

		    		$sql_post_hd = "SELECT * FROM hemodialisa_post_hd WHERE hemoid = ".$hemoid;
					$rs_post_hd = $base->dbquery($sql_post_hd);		
					$sqli[] = $base->db->getInsertSQL($rs_post_hd,$post_hd);
				}
			}
		}

		$ok = $base->array_trans_execute($sqli,false);
		/*die("<script>window.location.replace('?mod=ranap_pengkajian_hemodialisa_nomenu&cmd=pengkajian_rawat_inap_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=Print');</script>");*/
                die("<script>window.location.replace('?mod=ranap_pengkajian_hemodialisa_nomenu&cmd=pengkajian_rawat_inap_hemodialisa&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");

	}/*}}}*/

	function sub_pengkajian_rawat_inap_gizi_menu($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_gizi_menu.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if ($mod == 'ranap_pengkajian_gizi'){
			$current_gizi = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_gizi_soap'){
			$current_nutrisi = 'class="current"';
		}

		$tpl->assign(array(
			'CURRENT_SOAP' => $current_nutrisi,
			'CURRENT_GIZI' => $current_gizi,
			'HREFGIZISOAP' => '?mod=ranap_pengkajian_gizi_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFNUTRISI' => '?mod=ranap_pengkajian_gizi&cmd=asuhan_gizi&page=asuhan_gizi&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
		));

		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_farmasi_klinis($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_farmasi_klinis.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if ($mod == 'ranap_pengkajian_farmasi_klinis'){
			$current_farmasi = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_pelayanan_resep'){
			$current_pelayanan_resep = 'class="current"';
		}

		$tpl->assign(array(
			'CURRENT_FARMASI' => $current_farmasi,
			'CURRENT_PELAYANAN_RESEP' => $current_pelayanan_resep,
			'HREFFARMASI' => '?mod=ranap_pengkajian_farmasi_klinis&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFPELAYANANRESEP' => '?mod=ranap_pengkajian_pelayanan_resep&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
		));

		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_menu_dokter($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_menu_dokter.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if ($mod == 'ranap_pengkajian_dokter_soap') {
			$current_soap = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_dokter_kajian_pasien') {
			$current_kajian = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_dokter_visit') {
			$current_visit = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_dokter_resume' || $mod == 'ranap_pengkajian_dokter_edit_resume') {
			$current_resume = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_dokter_resep') {
			$current_resep = 'class="current"';
		}

		$tpl->assign(array(
			'CURRENT_SOAP' => $current_soap,
			'CURRENT_KAJIAN' => $current_kajian,
			'CURRENT_VISIT' => $current_visit,
			'CURRENT_RESUME' => $current_resume,
			'CURRENT_RESEP' => $current_resep,
			'HREFVISIT' => '?mod=ranap_pengkajian_dokter_visit&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFRESUME' => '?mod=ranap_pengkajian_dokter_resume&page=pengkajian_dokter_resume&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFDOK' => '?mod=ranap_pengkajian_dokter_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFKAJIAN' => '?mod=ranap_pengkajian_dokter_kajian_pasien&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFDOKRES' => '?mod=ranap_pengkajian_dokter_resep&type_data=3&page=pengkajian_dokter_resep&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,

		));

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_menu_perawat($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_menu_perawat.html');

		if ($mod == 'ranap_pengkajian_perawat_soap') {
			$current_soap = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_pasien' || $mod == 'ranap_pengkajian_perawat_kajian_neonatus' || $mod == 'ranap_pengkajian_perawat_kajian_anak' || $mod == 'ranap_pengkajian_perawat_kajian_kebidanan' || $mod == 'ranap_pengkajian_perawat_kajian_nyeri' || $mod == 'ranap_resiko_jatuh') 
		{
			$current_kajianp = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_discharge') {
			$current_discharge = 'class="current"';
		}
		if ($mod == 'ranap_pengkajian_perawat_catper' || $mod =='ranap_patient_diagnosa_diet' || $mod == 'ranap_patient_ops_select_diagnosa_perawat' || $mod == 'ranap_grafik_vital' || $mod == 'ranap_alat_invasif' || $mod == 'ranap_catatan_tindakan_harian_perawat' || $mod == 'ranap_catatan_tindakan_harian_bidan') {
			$current_catper= 'class="current"';
		}

		if ( $mod == 'ranap_pengkajian_perawat_transfer_pasien') {
			$current_transfer = 'class="current"';
		}

		if ( $mod == 'ranap_pengkajian_perawat_resume_pasien_pulang') {
			$current_resume_pp = 'class="current"';
		}

		# S: adam
		if ( $mod == 'ranap_pengkajian_perawat_transfusi_darah' ) {
			$current_transfusi = 'class="current"';
		}
		if ( $mod == 'ranap_pengkajian_perawat_transfusi_darah_lab' ) {
			$current_transfusi_lab = 'class="current"';
		}
		# E: adam

		$tpl->assign(array(
			'CURRENT_SOAP' => $current_soap,
			'CURRENT_KAJIANP' => $current_kajianp,
			'CURRENT_CATPER' => $current_catper,
			'CURRENT_DISCHARGE' => $current_discharge,
			'CURRENT_TRANSFER' => $current_transfer,
			'CURRENT_RESUME_PP' => $current_resume_pp,
			'CURRENT_TRANSFUSI' => $current_transfusi, # adam
			'CURRENT_TRANSFUSI_LAB' => $current_transfusi_lab, # adam
			'VREGPID' => $this->get_var('regpid'),
			'VPID' => $this->get_var('pid'),
			'SID' => MYSID,
		));

		$tpl->assign(array(
		));

		$this->tpl = &$tpl;

	} /*}}}*/


	# S : adam
	function sub_ranap_pengkajian_transfusi_darah($base){

		$print = $this->get_var('print');

		$tpl = $base->_get_tpl('ranap_pengkajian_transfusi_darah.html');

		if ($print) 
			$tpl = $base->_get_tpl('ranap_pengkajian_transfusi_darah_print.html');

		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');

		$sql_data_pasien = "SELECT 
								name_real as nama, 
								format_rm(pid) as no_rm, 
								to_char(date_birth, 'dd-MM-YYYY') as tgl_lahir
							FROM
								person
							WHERE
								pid = '$pid'
							";
		$res_data_pasien = $base->dbQuery($sql_data_pasien);

		$sql_data = "SELECT * FROM transfusi_darah WHERE regpid = ".$regpid." ORDER BY tanggal";
		$res_data = $base->dbQuery($sql_data);

		$sql_perawat = "(SELECT nama, pid FROM list_perawat ORDER BY nama)
						UNION ALL
						(SELECT nama, pid
				   		FROM list_dokter a, doctor_dept b, department c
				   		WHERE a.empid = b.empid 
				   			AND b.did = c.did
							AND lower(c.name_formal) like '%ugd%'
				   		ORDER BY nama)";
		$res_perawat = $base->dbQuery($sql_perawat);

		$perawat_select = $res_perawat->getMenu2('perawat', $_SESSION['userdata']->pid, true, false, 0, 'class="textbox" id="perawat"');
	
		$jam_option_def = '';
    	for($i=0; $i<24; $i++){
    		if (date('H') == $i)
				$selected = "selected";
			else
				$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$jam_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$menit_option_def = '';
    	for($i=0; $i<60; $i++){
    		if (date('i') == $i)
    			$selected = "selected";
    		else
    			$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$menit_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}
    	$tpl->assign(array(
    		'vregpid'		=> $regpid,
    		'vpid'			=> $pid,
    		'nama'			=> $res_data_pasien->fields['nama'],
			'no_rm'			=> $res_data_pasien->fields['no_rm'],
			'tgl_lahir'		=> $res_data_pasien->fields['tgl_lahir'],

    		'combo_jam'		=> $jam_option_def,
    		'combo_menit'	=> $menit_option_def,
    		'combo_perawat'	=> str_replace(array("\n",'"'), array("","'"), $perawat_select),
    		'tanggal'		=> date('d-m-Y'),
		'VLOGO_PRINT'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='logo_print'"),
        	'VCOMPANY_NAME'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
        	'VCOMPANY_ADRRESS'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
        	'VCOMPANY_PHONE'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
        	'VCOMPANY_FAX'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_fax'"),
    	));

    	$data = '';

		while (!$res_data->EOF) {

			$tanggal = ($res_data->fields['tanggal'])?date('d-m-Y', strtotime($res_data->fields['tanggal'])):date('d-m-Y');

                $sql_perawat2 = "(SELECT nama, pid FROM list_perawat ORDER BY nama)
                                                UNION ALL
                                                (SELECT nama, pid
                                                FROM list_dokter a, doctor_dept b, department c
                                                WHERE a.empid = b.empid
                                                        AND b.did = c.did
                                                        AND lower(c.name_formal) like '%ugd%'
                                                ORDER BY nama)";
                $res_perawat2 = $base->dbQuery($sql_perawat2);

                $perawat_select2 = $res_perawat2->getMenu2('perawat', $res_data->fields['perawat_id'], true, false, 0, 'class="textbox" id="perawat"');

			if($res_data->fields['jam']){
    			$exp_jam = explode(':', $res_data->fields['jam']);
    			$jam 	= $exp_jam[0];
    			$menit 	= $exp_jam[1];
    		}

    		$jam_option = '';
	    	for($i=0; $i<24; $i++){
	    		if ($jam == $i)
	    			$selected = "selected";
	    		else
	    			$selected = "";
	    		if (strlen($i) == 1) $i = '0'.$i;
	    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
	    	}

	    	$menit_option = '';
	    	for($i=0; $i<60; $i++){
	    		if ($menit == $i)
	    			$selected = "selected";
	    		else
	    			$selected = "";
	    		if (strlen($i) == 1) $i = '0'.$i;
	    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
	    	}

	    	$nama_perawat = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '".$res_data->fields['perawat_id']."'");

	    	if ( $nama_perawat == 'Px Bebas' || $nama_perawat == 'admin' ) { $nama_perawat = ''; }

	    	if ($print) {
    			$data .= "addRow(
                                                        '".$nama_perawat."',
                                                        '".$tanggal."',
    							'".$jam."',
    							'".$menit."',
    							'".$res_data->fields['sebelum_td']."',
    							'".$res_data->fields['sebelum_suhu']."',
    							'".$res_data->fields['sebelum_nadi']."',
    							'".$res_data->fields['jenis_darah']."',
    							'".$res_data->fields['limabelas_td']."',
    							'".$res_data->fields['limabelas_suhu']."',
    							'".$res_data->fields['limabelas_nadi']."',
    							'".$res_data->fields['satujam_td']."',
    							'".$res_data->fields['satujam_suhu']."',
    							'".$res_data->fields['satujam_nadi']."',
    							'".$res_data->fields['empatjam_td']."',
    							'".$res_data->fields['empatjam_suhu']."',
    							'".$res_data->fields['empatjam_nadi']."',
    							'".$res_data->fields['reaksi_transfusi']."',
    							'data');";
	    	} else {
    			$data .= "addRow(
    							'".str_replace(array("\n","'"), array("",'"'), $perawat_select2)."',
    							'".$tanggal."',
    							'".$jam_option."',
    							'".$menit_option."',
    							'".$res_data->fields['sebelum_td']."',
    							'".$res_data->fields['sebelum_suhu']."',
    							'".$res_data->fields['sebelum_nadi']."',
    							'".$res_data->fields['jenis_darah']."',
    							'".$res_data->fields['limabelas_td']."',
    							'".$res_data->fields['limabelas_suhu']."',
    							'".$res_data->fields['limabelas_nadi']."',
    							'".$res_data->fields['satujam_td']."',
    							'".$res_data->fields['satujam_suhu']."',
    							'".$res_data->fields['satujam_nadi']."',
    							'".$res_data->fields['empatjam_td']."',
    							'".$res_data->fields['empatjam_suhu']."',
    							'".$res_data->fields['empatjam_nadi']."',
    							'".$res_data->fields['reaksi_transfusi']."',
    							'data');";
	    	}

   			$res_data->moveNext();
		}

		$tpl->assign(array(
			'data' => $data,
		));

		$this->tpl = $tpl;
	}

	function sub_ranap_pengkajian_transfusi_darah_act($base){
		# $base->db->debug = true;
		$regpid 	= $this->get_var('regpid');
		$pid 		= $this->get_var('pid');

                $tanggal                                = $this->get_var('tanggal');
		$jam 					= $this->get_var('jam');
		$menit 					= $this->get_var('menit');
		$sebelum_td 			= $this->get_var('sebelum_td');
		$sebelum_suhu 			= $this->get_var('sebelum_suhu');
		$sebelum_nadi 			= $this->get_var('sebelum_nadi');
		$jenis_darah 			= $this->get_var('jenis_darah');
		$limabelas_td 			= $this->get_var('limabelas_td');
		$limabelas_suhu 		= $this->get_var('limabelas_suhu');
		$limabelas_nadi 		= $this->get_var('limabelas_nadi');
		$satujam_td 			= $this->get_var('satujam_td');
		$satujam_suhu 			= $this->get_var('satujam_suhu');
		$satujam_nadi 			= $this->get_var('satujam_nadi');
		$empatjam_td 			= $this->get_var('empatjam_td');
		$empatjam_suhu 			= $this->get_var('empatjam_suhu');
		$empatjam_nadi 			= $this->get_var('empatjam_nadi');
                $perawat  	                = $this->get_var('perawat');
		$reaksi_transfusi 		= $this->get_var('reaksi_transfusi');

		// $sqlhapus = "TRUNCATE TABLE transfusi_darah";
		$sqlhapus = "DELETE FROM transfusi_darah WHERE regpid = ".$regpid;
		$rshapus  = $base->dbquery($sqlhapus);

		if ( $jam ) {
			foreach ($jam as $k=>$v) 
			{	#var_dump($perawat[$k]); die;
		   		$transfusi['regpid'] 				= $regpid;
		    		$transfusi['pid'] 					= $pid;
                                $transfusi['tanggal']                                   = $tanggal[$k];
		    		$transfusi['jam'] 					= $jam[$k] .':'. $menit[$k];
		    		$transfusi['sebelum_td'] 			= $sebelum_td[$k];
		    		$transfusi['sebelum_suhu'] 			= $sebelum_suhu[$k];
		    		$transfusi['sebelum_nadi'] 			= $sebelum_nadi[$k];
		    		$transfusi['jenis_darah'] 			= $jenis_darah[$k];
		    		$transfusi['limabelas_td'] 			= $limabelas_td[$k];
		    		$transfusi['limabelas_suhu'] 		= $limabelas_suhu[$k];
		    		$transfusi['limabelas_nadi']		= $limabelas_nadi[$k];
		    		$transfusi['satujam_td'] 			= $satujam_td[$k];
		    		$transfusi['satujam_suhu'] 			= $satujam_suhu[$k];
		    		$transfusi['satujam_nadi'] 			= $satujam_nadi[$k];
		    		$transfusi['empatjam_td'] 			= $empatjam_td[$k];
		    		$transfusi['empatjam_suhu'] 		= $empatjam_suhu[$k];
		    		$transfusi['empatjam_nadi'] 		= $empatjam_nadi[$k];
		    		$transfusi['reaksi_transfusi'] 		= $reaksi_transfusi[$k];
		    		$transfusi['perawat_id'] 			= ($perawat[$k]) ? $perawat[$k] : $_SESSION['userdata']->pid;

				$sql_transfusi = "SELECT * FROM transfusi_darah WHERE 2=1";
				$rs_transfusi = $base->dbquery($sql_transfusi);
				$sqli[] = $base->db->getInsertSQL($rs_transfusi,$transfusi);
			}
		}

		$ok = $base->array_trans_execute($sqli,false);
		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_transfusi_darah&cmd=ranap_pengkajian_transfusi_darah&pid=".$pid."&regpid=".$regpid."');</script>");
	}

	function sub_ranap_pengkajian_transfusi_darah_lab($base){

		$print = $this->get_var('print');

		$tpl = $base->_get_tpl('ranap_pengkajian_transfusi_darah_lab.html');

		if ($print) 
			$tpl = $base->_get_tpl('ranap_pengkajian_transfusi_darah_lab_print.html');

		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');

		$sql_data_pasien = "SELECT 
								name_real as nama, 
								format_rm(pid) as no_rm, 
								upper(blood_group) as golongan_darah, 
								to_char(date_birth, 'dd-MM-YYYY') as tgl_lahir
							FROM
								person
							WHERE
								pid = '$pid'
							";
		$res_data_pasien = $base->dbQuery($sql_data_pasien);

		$unit = $base->dbGetOne("SELECT d.class_name || ' - ' || COALESCE(c.room_nr,'') || ' - ' || COALESCE(b.bed_nr::VARCHAR,'')
                                FROM regpatient a, hotel_bed b, hotel_room c, hotel_class d
                                WHERE a.current_bed_nr = b.hbid AND b.hrid = c.hrid AND c.hcid = d.hcid AND a.regpid = $regpid");

		$sql_data = "SELECT * FROM transfusi_darah_lab WHERE regpid = ".$regpid." ORDER BY jam";
		$res_data = $base->dbQuery($sql_data);

		$sql_perawat = "SELECT nama, pid FROM list_perawat ORDER BY nama";
		$res_perawat = $base->dbQuery($sql_perawat);
		$combo_perawat = $res_perawat->getMenu2('perawat', $_SESSION['userdata']->pid, true, false, 0, 'class="textbox" id="perawat"');

		$jam_option_def = '';
    	for($i=0; $i<24; $i++){
    		if (date('H') == $i)
				$selected = "selected";
			else
				$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$jam_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$menit_option_def = '';
    	for($i=0; $i<60; $i++){
    		if (date('i') == $i)
    			$selected = "selected";
    		else
    			$selected = "";
    		if (strlen($i) == 1) $i = '0'.$i;
    		$menit_option_def .= "<option value=\"$i\" $selected>$i</option>";
    	}

    	$tpl->assign(array(
    		'vregpid'		=> $regpid,
    		'vpid'			=> $pid,
    		'nama'			=> $res_data_pasien->fields['nama'],
			'no_rm'			=> $res_data_pasien->fields['no_rm'],
			'tgl_lahir'		=> $res_data_pasien->fields['tgl_lahir'],
			'golongan_darah'=> $res_data_pasien->fields['golongan_darah'],
			'unit'			=> $unit,

    		'combo_jam'		=> $jam_option_def,
    		'combo_menit'	=> $menit_option_def,
    		'combo_perawat'	=> str_replace(array("\n","'"), array("",'"'), $combo_perawat),
    		'tanggal'		=> date('d-m-Y'),
    	));

    	$data = '';

		while (!$res_data->EOF) {

			$tanggal = ($res_data->fields['tanggal']) ? date('d-m-Y', strtotime($res_data->fields['tanggal'])) : date('d-m-Y');

		    $sql_perawat2 = "SELECT nama, pid FROM list_perawat ORDER BY nama";
            $res_perawat2 = $base->dbQuery($sql_perawat2);

            $perawat_select2 = $res_perawat2->getMenu2('perawat', $res_data->fields['petugas_id'], true, false, 0, 'class="textbox" id="perawat"');

			if($res_data->fields['jam']){
    			$exp_jam = explode(':', $res_data->fields['jam']);
    			$jam 	= $exp_jam[0];
    			$menit 	= $exp_jam[1];
    		}

    		$jam_option = '';
	    	for($i=0; $i<24; $i++){
	    		if ($jam == $i)
	    			$selected = "selected";
	    		else
	    			$selected = "";
	    		if (strlen($i) == 1) $i = '0'.$i;
	    		$jam_option .= "<option value=\"$i\" $selected> $i </option>";
	    	}

	    	$menit_option = '';
	    	for($i=0; $i<60; $i++){
	    		if ($menit == $i)
	    			$selected = "selected";
	    		else
	    			$selected = "";
	    		if (strlen($i) == 1) $i = '0'.$i;
	    		$menit_option .= "<option value=\"$i\" $selected> $i </option>";
	    	}

	    	$nama_perawat = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '".$res_data->fields['petugas_id']."'");

	    	if ( $nama_perawat == 'Px Bebas' || $nama_perawat == 'admin' ) { $nama_perawat = ''; }

	    	if ($print) {
    			$data .= "addRow(
                                '".$nama_perawat."',
    							'".$tanggal."',
    							'".$jam."',
    							'".$menit."',
    							'".$res_data->fields['transfusi_ke']."',
    							'".$res_data->fields['no_selang']."',
    							'".(($res_data->fields['transfusi_sebelumnya'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['transfusi_sebelumnya'] == 'f')?'&#10004;':'')."',
    							'".(($res_data->fields['sesuai_instruksi_dokter'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['sesuai_instruksi_dokter'] == 'f')?'&#10004;':'')."',
    							'".(($res_data->fields['identitas_sesuai'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['identitas_sesuai'] == 'f')?'&#10004;':'')."',
    							'".(($res_data->fields['kantong_darah_utuh'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['kantong_darah_utuh'] == 'f')?'&#10004;':'')."',
    							'".(($res_data->fields['darah_expired'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['darah_expired'] == 'f')?'&#10004;':'')."',
    							'".(($res_data->fields['sesuai_permintaan'] == 't')?'&#10004;':'')."',
    							'".(($res_data->fields['sesuai_permintaan'] == 'f')?'&#10004;':'')."',
    							'".$res_data->fields['keterangan']."',
    							'data');";
	    	} else {
    			$data .= "addRow(
    							'".str_replace(array("\n","'"), array("",'"'), $perawat_select2)."',
    							'".$tanggal."',
    							'".$jam_option."',
    							'".$menit_option."',
    							'".$res_data->fields['transfusi_ke']."',
    							'".$res_data->fields['no_selang']."',
    							'".(($res_data->fields['transfusi_sebelumnya'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['transfusi_sebelumnya'] == 'f')?'checked="checked"':'')."',
    							'".(($res_data->fields['sesuai_instruksi_dokter'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['sesuai_instruksi_dokter'] == 'f')?'checked="checked"':'')."',
    							'".(($res_data->fields['identitas_sesuai'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['identitas_sesuai'] == 'f')?'checked="checked"':'')."',
    							'".(($res_data->fields['kantong_darah_utuh'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['kantong_darah_utuh'] == 'f')?'checked="checked"':'')."',
    							'".(($res_data->fields['darah_expired'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['darah_expired'] == 'f')?'checked="checked"':'')."',
    							'".(($res_data->fields['sesuai_permintaan'] == 't')?'checked="checked"':'')."',
    							'".(($res_data->fields['sesuai_permintaan'] == 'f')?'checked="checked"':'')."',
    							'".$res_data->fields['keterangan']."',
    							'data');";
	    	}

   			$res_data->moveNext();
		}

		$tpl->assign(array(
			'data' => $data,
		));

		$this->tpl = $tpl;
	}

	function sub_ranap_pengkajian_transfusi_darah_lab_act($base){
		# $base->db->debug = true;
		$regpid 	= $this->get_var('regpid');
		$pid 		= $this->get_var('pid');

		$tanggal 				= $this->get_var('tanggal');
		$perawat 				= $this->get_var('perawat');

		$jam 					= $this->get_var('jam');
		$menit 					= $this->get_var('menit');
		$transfusi_ke 			= $this->get_var('transfusi_ke');
		$no_selang 				= $this->get_var('no_selang');
		$transfusi_sebelumnya 	= $this->get_var('transfusi_sebelumnya');
		$sesuai_instruksi_dokter= $this->get_var('sesuai_instruksi_dokter');
		$identitas_sesuai 		= $this->get_var('identitas_sesuai');
		$kantong_darah_utuh 	= $this->get_var('kantong_darah_utuh');
		$darah_expired 			= $this->get_var('darah_expired');
		$sesuai_permintaan 		= $this->get_var('sesuai_permintaan');
		$keterangan 			= $this->get_var('keterangan');

		// $sqlhapus = "TRUNCATE TABLE transfusi_darah_lab";
		$sqlhapus = "DELETE FROM transfusi_darah_lab WHERE regpid = ".$regpid;
        $rshapus  = $base->dbquery($sqlhapus);
		if ( $jam ) {
			foreach ($jam as $k=>$v) 
			{	
	   			$transfusi['regpid'] 				= $regpid;
	    		$transfusi['pid'] 					= $pid;
                        $transfusi['tanggal']                      = $tanggal[$k];
	    		$transfusi['jam'] 					= $jam[$k] .':'. $menit[$k];
	    		$transfusi['transfusi_ke'] 			= $transfusi_ke[$k];
	    		$transfusi['no_selang'] 			= $no_selang[$k];
	    		$transfusi['transfusi_sebelumnya'] 	= ($transfusi_sebelumnya[$k])?$transfusi_sebelumnya[$k]:'f';
	    		$transfusi['sesuai_instruksi_dokter'] = ($sesuai_instruksi_dokter[$k])?$sesuai_instruksi_dokter[$k]:'f';
	    		$transfusi['identitas_sesuai'] 		= ($identitas_sesuai[$k])?$identitas_sesuai[$k]:'f';
	    		$transfusi['kantong_darah_utuh'] 	= ($kantong_darah_utuh[$k])?$kantong_darah_utuh[$k]:'f';
	    		$transfusi['darah_expired']			= ($darah_expired[$k])?$darah_expired[$k]:'f';
	    		$transfusi['sesuai_permintaan'] 	= ($sesuai_permintaan[$k])?$sesuai_permintaan[$k]:'f';
	    		$transfusi['petugas_id'] 			= ($perawat[$k]) ? $perawat[$k] : $_SESSION['userdata']->pid;
	    		$transfusi['keterangan'] 			= $keterangan[$k];

				$sql_transfusi = "SELECT * FROM transfusi_darah_lab WHERE 2=1";
				$rs_transfusi = $base->dbquery($sql_transfusi);
				$sqli[] = $base->db->getInsertSQL($rs_transfusi,$transfusi);
			}
		}

		$ok = $base->array_trans_execute($sqli,false);
		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_transfusi_darah_lab&cmd=ranap_pengkajian_transfusi_darah_lab&pid=".$pid."&regpid=".$regpid."');</script>");
	}

	# E : adam

	function sub_pengkajian_rawat_inap_menu_kajian_perawat($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('ranap_menu_kajian_perawat.html');

		if ($mod == 'ranap_pengkajian_perawat_soap') {
			$current_soap = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_pasien') {
			$current_kajianp = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_anak') {
			$current_kajiana = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_neonatus') {
			$current_kajiann = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_kebidanan') {
			$current_kajiank = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_kajian_nyeri') {
			$current_kajianny = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat_discharge') {
			$current_discharge = 'class="current"';
		}
		if ($mod == 'ranap_resiko_jatuh') {
			$current_resikojatuh = 'class="current"';
		}
		if ($mod == 'ranap_resiko_jatuh_2') {
			$current_resikojatuh2 = 'class="current"';
		}

		$tpl->assign(array(
			'CURRENT_SOAP' => $current_soap,
			'CURRENT_KAJIANP' => $current_kajianp,
			'CURRENT_KAJIANN' => $current_kajiann,
			'CURRENT_KAJIANA' => $current_kajiana,
			'CURRENT_KAJIANK' => $current_kajiank,
			'CURRENT_KAJIANNY' => $current_kajianny,
			'CURRENT_DISCHARGE' => $current_discharge,
			'CURRENT_RESIKOJATUH' => $current_resikojatuh,
			'CURRENT_RESIKOJATUH2' => $current_resikojatuh2,
			'VREGPID' => $this->get_var('regpid'),
			'VPID' => $this->get_var('pid'),
			'SID' => MYSID,
		));

		$tpl->assign(array(
		));

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_progress_notes_ip_menu($base)/*{{{*/
	{
	    $mod = $this->get_var('mod');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $tpl = $base->_get_tpl('ranap_progress_note_ip_menu.html');
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($mod=='ranap_pengkajian_perawat_catper') $current_grafik='class="current"';
	    if($mod=='ranap_patient_diagnosa_diet') $current_diet='class="current"';
	    if($mod=='ranap_patient_ops_select_diagnosa_perawat') $current_catat='class="current"';
	    if($mod=='ranap_grafik_vital') $current_kontrol='class="current"';
	    if($mod=='ranap_alat_invasif') $current_invasif='class="current"';
	    if($mod=='ranap_catatan_tindakan_harian_perawat') $current_catatan_perawat='class="current"';
	    if($mod=='ranap_catatan_tindakan_harian_bidan') $current_catatan_bidan='class="current"';
	    $tpl->assign('CURRENT_GRAFIK',$current_grafik);
	    $tpl->assign('CURRENT_DIET',$current_diet);
	    $tpl->assign('CURRENT_CATAT',$current_catat);
	    $tpl->assign('CURRENT_INVASIF',$current_invasif);
	    $tpl->assign('CURRENT_KONTROL',$current_kontrol);
	    $tpl->assign('CURRENT_PERAWAT',$current_catatan_perawat);
	    $tpl->assign('CURRENT_BIDAN',$current_catatan_bidan);

	    $tpl->assign(array(
	        'GRAFIK_KESEIMBANGAN'=> $base->getLang('Grafik Keseimbangan'),
	        'DIAGNOSA_DIET'=> $base->getLang('Diagnosa / diet'),
	        'CATATAN_PERAWATAN'=> $base->getLang('Catatan perawatan'),
	        'HIS_INPUT'=> $base->getLang('Partograph'),
	        'KONTROL_ISTIMEWA'=> $base->getLang('Observasi Khusus'),
	        'RESUME_MEDIS'=> $base->getLang('Resume Medis'),
		// 'DISCHARGE'=>$base->getLang('Discharge Planning'),
	        'DISCHARGE'=>$base->getLang('Resume Medis'),
		    'RESEP ELEKTRONIK' => $base->getLang('Resep Elektronik'),
		    'MONITORING_ALAT_ALAT_INVASIF' => $base->getLang('Monitoring Alat Invasif'),
		    'CATATAN_TINDAKAN_HARIAN_PERAWAT' => $base->getLang('Catatan Tindakan Harian Perawat'),
		    'CATATAN_TINDAKAN_HARIAN_BIDAN' => $base->getLang('Catatan Tindakan Harian Bidan'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
	}/*}}}*/

	function sub_pengkajian_rawat_inap_dokter($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter.html');

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_ranap_alat_invasif($base) /*{{{*/ {
		//$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tpl = $base->_get_tpl('ranap_alat_invasif.html');
		$tpl->defineDynamicBlock('row');
		// $tpl->defineDynamicBlock('row_d');
		$sql_alat = "SELECT 'IV Line' as alat,0 as id UNION ALL
				SELECT 'Set Infus' as alat,1 as id UNION ALL
				SELECT 'Kateter' as alat,2 as id UNION ALL
				SELECT 'Pipa Lambung' as alat,3 as id UNION ALL
				SELECT 'Lain-lain' as alat,4 as id";
		$cb_alat2 = '<select name="alat[]"><option></option>';
		// $sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		// 		$rs_nurse = $base->dbQuery($sql_nurse);

		// 		$cb_nurse = '<select name="p_id[]"><option>-Pilih Perawat-</option>';
		// 		$cb_nurse_2 = '<select name="s_id[]"><option>-Pilih Perawat-</option>';
		// 		$cb_nurse_3 = '<select name="m_id[]"><option>-Pilih Perawat-</option>';
		// 		$cb_nurse_pasang = '<select name="pasang_id[]"><option>-Pilih Perawat-</option>';
		// 		$cb_nurse_ganti = '<select name="ganti_id[]"><option>-Pilih Perawat-</option>';
		// 		while (!$rs_nurse->EOF ) {
		// 			$cb_nurse .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
		// 			$cb_nurse_2 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
		// 			$cb_nurse_3 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
		// 			$cb_nurse_pasang .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
		// 			$cb_nurse_ganti .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
		// 			$rs_nurse->moveNext();
		// 		}
		$nurse1 = '<input type="hidden" name="p_id[]" value="'.$_SESSION['userdata']->pid.'">';
		$nurse2 = '<input type="hidden" name="s_id[]" value="'.$_SESSION['userdata']->pid.'">';
		$nurse3 = '<input type="hidden" name="m_id[]" value="'.$_SESSION['userdata']->pid.'">';
		$nurse_pasang = '<input type="hidden" name="pasang_id[]" value="'.$_SESSION['userdata']->pid.'">';
		$nurse_ganti = '<input type="hidden" name="ganti_id[]" value="'.$_SESSION['userdata']->pid.'">';
		$tpl->assign(array(
				// 'CB_PERAWAT_PASANG' => $cb_nurse_pasang,
				// 'CB_PERAWAT_GANTI' => $cb_nurse_ganti,
			'CB_PERAWAT_PASANG' => $nurse_pasang,
				'CB_PERAWAT_GANTI' => $nurse_ganti,
			));
		$rsalat1 = $base->dbQuery($sql_alat);
		// $cb_alat2 = $rsalat1->getMenu2('alat', $this->get_var('alat'), true, false, 0, 'class="textbox"');
		while (!$rsalat1->EOF) {
			$cb_alat2 .= '<option value="' . $rsalat1->fields['id'] . '">' . $rsalat1->fields['alat'] . '</option>';
			$rsalat1->moveNext();
		}
		$tpl->assign(array(
			// 'CB_ALAT' => $cb_alat,
			'CB_ALAT1' => $cb_alat2,
			'VNOW'	   => date('d-m-Y'),
			'VREGPID' =>  $regpid,
			'VPID' =>  $pid,
		));

		$sql = "SELECT TO_CHAR(tgl_pasang,'DD-MM-YYYY') as tanggal_pasang,TO_CHAR(tgl_pasang,'HH24:MI') as jam_pasang,
		TO_CHAR(tgl_ganti,'DD-MM-YYYY') as tanggal_ganti,TO_CHAR(tgl_ganti,'HH24:MI') as jam_ganti,
		* FROM monitoring_alat_invasif WHERE regpid = $regpid $sqladd ORDER BY create_time";
		$rs = $base->dbQuery($sql);
		/*
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
                                $rs_nurse = $base->dbQuery($sql_nurse);

                                $cb_nurse = '<select name="p_id[]"><option>-Pilih Perawat-</option>';
                                $cb_nurse_2 = '<select name="s_id[]"><option>-Pilih Perawat-</option>';
                                $cb_nurse_3 = '<select name="m_id[]"><option>-Pilih Perawat-</option>';
                                $cb_nurse_pasang = '<select name="pasang_id[]"><option>-Pilih Perawat-</option>';
                                $cb_nurse_ganti = '<select name="ganti_id[]"><option>-Pilih Perawat-</option>';
                                while (!$rs_nurse->EOF ) {
                                        $cb_nurse .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
                                        $cb_nurse_2 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
                                        $cb_nurse_3 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
                                        $cb_nurse_pasang .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
                                        $cb_nurse_ganti .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
                                        $rs_nurse->moveNext();
                                }*/

		if ($rs->EOF) 
		{
			$tpl->assign(array('row' => ''));
			$tpl->assign(array('row_d' => ''));
		}
		else
		{
			$no = 0;
			while(!$rs->EOF)
			{
				$sql_alat2 = "SELECT 'IV Line' as alat,0 as id UNION ALL
					SELECT 'Set Infus' as alat,1 as id UNION ALL
					SELECT 'Kateter' as alat,2 as id UNION ALL
					SELECT 'Pipa Lambung' as alat,3 as id UNION ALL
					SELECT 'Lain-lain' as alat,4 as id";
				$rsalat2 = $base->dbQuery($sql_alat2);

				$alat = $rs->fields['alat'];
				if ($alat == 0)
					$nama_alat = "IV Line";
				else if ($alat == 1)
					$nama_alat = "Set Infus";
				else if ($alat == 2)
					$nama_alat = "Kateter";
				else if ($alat == 3)
					$nama_alat = "Pipa Lambung";
				else if ($alat == 4)
					$nama_alat = $rs->fields['alat_note'];
				$fungsi = '<input type="button" onclick="if (confirm(\'HAPUS DATA INI?\') == true) {window.location.replace(\'?mod=ranap_pengkajian&cmd=alat_invasif_del&maiid='.$rs->fields['maiid'].'&pid='.$pid.'&regpid='.$regpid.' \')}" value="delete">';
				$tpl->assignDynamic('row', array(
					'VNO' => $no,
					'VMAIID' => $rs->fields['maiid'],
					'VTANGGAL' => $rs->fields['tanggal_pasang'],
					'VTANGGALGANTI' => $rs->fields['tanggal_ganti'] == '01-01-1970' || $rs->fields['tanggal_ganti'] == null || $rs->fields['tanggal_ganti'] == '' ? '' : $rs->fields['tanggal_ganti'],
					'VJAM_PASANG' => $rs->fields['jam_pasang'],
					'VJAM_GANTI' => $rs->fields['jam_ganti']=='' || $rs->fields['jam_ganti']=='00:00' ? '' : $rs->fields['jam_ganti'],
					'DISPGANTI' => $rs->fields['tanggal_ganti'] == '01-01-1970' || $rs->fields['tanggal_ganti'] == null || $rs->fields['tanggal_ganti'] == '' ? '' : 'none',
					'DISPVGANTI' => $rs->fields['tanggal_ganti'] == '01-01-1970' || $rs->fields['tanggal_ganti'] == null || $rs->fields['tanggal_ganti'] == '' || $rs->fields['jam_ganti'] == '' || $rs->fields['jam_ganti'] == null? 'none' : '',
					'VPOSISI' => $rs->fields['posisi'],
					'DISPPOSISI' => $rs->fields['posisi'] == '' || $rs->fields['posisi'] == null ? '' : 'none',
					'VNO1' => $rs->fields['no_pasang'],
					'VNO2' => $rs->fields['no_ganti'] == 0 ? '' : $rs->fields['no_ganti'],
					'DISPNO2' => $rs->fields['no_ganti'] == '' || $rs->fields['no_ganti'] == 0 ? '' : 'none',
					'VPERAWAT_P' => ($rs->fields['p_id']=='' || $rs->fields['p_id']==0 || $rs->fields['kondisi_p_cairan'] == '') ? $nurse1   : 'By: '.$base->dbGetOne("SELECT name_real from person WHERE pid = ".$rs->fields['p_id']."").'<input type="hidden" name="p_id[]" value='.$rs->fields['p_id'].'>',
					'VPERAWAT_S' => ($rs->fields['s_id']=='' || $rs->fields['s_id']==0 || $rs->fields['kondisi_s_cairan'] == '') ? $nurse2 : 'By: '.$base->dbGetOne("SELECT name_real from person WHERE pid = ".$rs->fields['s_id']."").'<input type="hidden" name="s_id[]" value='.$rs->fields['s_id'].'>',
					'VPERAWAT_M' => ($rs->fields['m_id']=='' || $rs->fields['m_id']==0 || $rs->fields['kondisi_m_cairan'] == '') ? $nurse3 : 'By: '.$base->dbGetOne("SELECT name_real from person WHERE pid = ".$rs->fields['m_id']."").'<input type="hidden" name="m_id[]" value='.$rs->fields['m_id'].'>',
					'VPERAWAT_PASANG' => ($rs->fields['pasang_id']=='' || $rs->fields['pasang_id']==0) ? $nurse_pasang : 'By: '.$base->dbGetOne("SELECT name_real from person WHERE pid = ".$rs->fields['pasang_id']."").'<input type="hidden" name="pasang_id[]" value='.$rs->fields['pasang_id'].'>',
					'VPERAWAT_GANTI' => ($rs->fields['ganti_id']=='' || $rs->fields['ganti_id']==0 || $rs->fields['tanggal_ganti'] == '' || $rs->fields['tanggal_ganti'] == '01-01-1970') ? $nurse_ganti : 'By: '.$base->dbGetOne("SELECT name_real from person WHERE pid = ".$rs->fields['ganti_id']."").'<input type="hidden" name="ganti_id[]" value='.$rs->fields['ganti_id'].'>',
					'VP_ID' => $rs->fields['p_id'],
					'VS_ID' => $rs->fields['s_id'],
					'VM_ID' => $rs->fields['m_id'],
					'P_TIME' => ($rs->fields['p_time'] == '' || $rs->fields['kondisi_p_cairan'] == '')? '' : '<i class="fa fa-calendar-o"></i> '.date_format(date_create($rs->fields['p_time']),"d-m-Y - H:i"),
					'S_TIME' => ($rs->fields['s_time'] == '' || $rs->fields['kondisi_s_cairan'] == '')? '' : '<i class="fa fa-calendar-o"></i> '.date_format(date_create($rs->fields['s_time']),"d-m-Y - H:i"),
					'M_TIME' => ($rs->fields['m_time'] == '' || $rs->fields['kondisi_m_cairan'] == '')? '' : '<i class="fa fa-calendar-o"></i> '.date_format(date_create($rs->fields['m_time']),"d-m-Y - H:i"),
					'VP_TIME' => ($rs->fields['p_time'] == '')? date('d-m-Y H:i') : $rs->fields['p_time'],
					'VS_TIME' => ($rs->fields['s_time'] == '')? date('d-m-Y H:i') : $rs->fields['s_time'],
					'VM_TIME' => ($rs->fields['m_time'] == '')? date('d-m-Y H:i') : $rs->fields['m_time'],
					'VP' => ($rs->fields['kondisi_p']=='') ? '' : $rs->fields['kondisi_p'],
					'DISPP' => ($rs->fields['kondisi_p']=='') ? '' : 'none',
					'VS' => ($rs->fields['kondisi_s']=='') ? '' : $rs->fields['kondisi_s'],
					'DISPS' => ($rs->fields['kondisi_s']=='') ? '' : 'none',
					'VM' => ($rs->fields['kondisi_m']=='') ? '' : $rs->fields['kondisi_m'],
					'DISPM' => ($rs->fields['kondisi_m']=='') ? '' : 'none',
					'VP2' => ($rs->fields['kondisi_p_cairan']=='') ? '' : $rs->fields['kondisi_p_cairan'],
					'DISPP2' => ($rs->fields['kondisi_p_cairan']=='') ? '' : 'none',
					'VS2' => ($rs->fields['kondisi_s_cairan']=='') ? '' : $rs->fields['kondisi_s_cairan'],
					'DISPS2' => ($rs->fields['kondisi_s_cairan']=='') ? '' : 'none',
					'VM2' => ($rs->fields['kondisi_m_cairan']=='') ? '' : $rs->fields['kondisi_m_cairan'],
					'DISPM2' => ($rs->fields['kondisi_m_cairan']=='') ? '' : 'none',
					'VALATNOTE' =>$rs->fields['alat_note'],
					'VALAT' =>$nama_alat,
					'TYPENOTE' => ($rs->fields['alat_note'] !='' || $rs->fields['alat_note']!=null)? 'text' : 'hidden',
					'CB_ALAT' => $rsalat2->getMenu2('alat[]', $rs->fields['alat'], true, false, 0, 'class="textbox" style="display:none"'),
					'VFUNGSI' => ($_SESSION['userdata']->pid==1) ? $fungsi : '',		
				));
				$alat = $rs->fields['alat'];
				if ($alat == 0)
					$valat = 'IV Line';
				else if($alat == 1)
					$valat = 'Set Infus';
				else if($alat == 2)
					$valat = 'Kateter';
				else if($alat == 3)
					$valat = 'Pipa Lambung';
				else
					$valat = $rs->fields['alat_note'];

				// echo $valat;
				// $tpl->assignDynamic('row_d', array(
				//  	'VNO' => $no,
				//  	'VMAIID' => $rs->fields['maiid'],
				//  	'VTANGGAL_KONTROL' => $rs->fields['tanggal_pasang'],
				//  	'VJAM_KONTROL' => $rs->fields['jam_pasang'],
				//  	'VALAT' => $valat,
				//  	'VKONDISI_PAGI' => '',
				//  	'VKONDISI_SORE' => '',
				//  	'VKONDISI_MALAM' => '',
				// ));
				$tgl_pasang = $rs->fields['tanggal_pasang'];
				$no++;
				$tpl->parseConcatDynamic('row');
				// $tpl->parseConcatDynamic('row_d');
				$rs->moveNext();
			}/*
			$tpl->assign(array(
				'CB_PERAWAT_PASANG' => $cb_nurse_pasang,
				'CB_PERAWAT_GANTI' => $cb_nurse_ganti,
			));*/
			// $sql_d = "SELECT * FROM monitoring_alat_invasif_d WHERE DATE(create_time) = '".$tgl_pasang."'";
			// $rsd = $base->dbQuery($sql_d);
			// if ($rs->EOF) {
			// 	$tpl->assign(array('row_d' => ''));
			// }else{
			// 	$no_d = 0;
			// 	while(!$rs->EOF)
			// 	{
			// 		$cb_alat = $rsalat2->getMenu2('alat', $rs->fields['alat'], true, false, 0, 'class="textbox"');
			// 		$tpl->assignDynamic('row_d', array(
			// 			'VNO' => $no,
			// 			'VMAIDID' => $rs->fields['maidid'],
			// 			'VTANGGAL_KONTROL' => $rs->fields['tanggal_pasang'],
			// 			'CB_ALAT' => $cb_alat,
			// 		));
			// 		$no_d++;
			// 		$tpl->parseConcatDynamic('row_d');
			// 		$rs->moveNext();
			// 	}
			// }
		}
		$this->tpl = &$tpl;
		

	} /*}}}*/
function sub_ranap_act_alat_invasif($base) /*{{{*/ {
		// if($_SESSION['userdata']->pid==1)$base->db->debug=true;
		$add = $this->get_var('add_monitor', array());
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
        if (count($add)) {
            $x = 0;
            $tgl = $this->get_var('tanggal',array());
            $tgl_ganti = $this->get_var('tanggal_ganti',array());
            $jam = $this->get_var('jam_pasang',array());
            $jam_ganti = $this->get_var('jam_ganti',array());
            $no1 = $this->get_var('no1',array());
            $no2 = $this->get_var('no2',array());
            $posisi = $this->get_var('posisi',array());
            $alat = $this->get_var('alat',array());
            $alat_note = $this->get_var('alat_note',array());
            $p_id = $this->get_var('p_id',array());
            $s_id = $this->get_var('s_id',array());
            $m_id = $this->get_var('m_id',array());
            $p = $this->get_var('P',array());
            $s = $this->get_var('S',array());
            $m = $this->get_var('M',array());
            $p2 = $this->get_var('P2',array());
            $s2 = $this->get_var('S2',array());
            $m2 = $this->get_var('M2',array());
            $p_time = $this->get_var('p_time',array());
            $s_time = $this->get_var('s_time',array());
            $m_time = $this->get_var('m_time',array());
            $pasang_id = $this->get_var('pasang_id',array());
            $ganti_id = $this->get_var('ganti_id',array());
            foreach ($add as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                	$data['tgl_pasang'] = date('d-m-Y', strtotime($tgl[$x])) . " " . $jam[$x];
                	// if ($tgl_ganti[$x] != '' && $jam_ganti[$x] != '') {
                	// 	$data['tgl_ganti'] = date('d-m-Y', strtotime($tgl_ganti[$x])) . " " . $jam_ganti[$x];
                	// }
                }
                $data['tgl_ganti'] = date('d-m-Y', strtotime($tgl_ganti[$x])) . " " . $jam_ganti[$x];
                $data['no_pasang'] = $no1[$x];
                $data['no_ganti'] = $no2[$x];
                $data['posisi'] = $posisi[$x];
                $data['alat'] = $alat[$x];
                $data['alat_note'] = $alat_note[$x];
                $data['modify_id'] = $_SESSION['userdata']->pid;
                $data['modify_time'] = 'now()';
	            if ($p2[$x]!=''){
	            	$data['p_id'] = $p_id[$x];
	            	$data['p_time'] = $p_time[$x];
	            }
		        if ($s2[$x]!=''){
		        	$data['s_id'] = $s_id[$x];
		        	$data['s_time'] = $s_time[$x];
		        }
		        if ($m2[$x]!=''){
		        	$data['m_id'] = $m_id[$x];
		        	$data['m_time'] = $m_time[$x];
		        }


	            $data['kondisi_p'] = $p[$x];
	            $data['kondisi_s'] = $s[$x];
	            $data['kondisi_m'] = $m[$x];
	            $data['kondisi_p_cairan'] = $p2[$x];
	            $data['kondisi_s_cairan'] = $s2[$x];
	            $data['kondisi_m_cairan'] = $m2[$x];
	            $data['pasang_id'] = $pasang_id[$x];
	            // echo $tgl_ganti[$x];
	            if ($tgl_ganti[$x] != '' || $tgl_ganti[$x] != null) {
	            	$data['ganti_id'] = $ganti_id[$x];
	            }
				
                $sql = ($val == 'add') ? "SELECT * FROM monitoring_alat_invasif WHERE 1=2" : "SELECT * FROM monitoring_alat_invasif WHERE maiid=$val";
                $rs = $base->dbQuery($sql);
                $sqli = ($val == 'add') ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);
                $ox = $base->dbQuery($sqli);
                $x++;
            }
        }
        // die();
		if ($base->db->debug==true || !$ox) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_alat_invasif&cmd=ranap_alat_invasif&pid=".$pid."&regpid=" . $regpid . "');</script>");


	} /*}}}*/


	function sub_pengkajian_rawat_inap_perawat($base) /*{{{*/ {

		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat.html');

		$this->tpl = &$tpl;

	}
	function sub_pengkajian_rawat_inap_obat_alkes_menu($base) /*{{{*/ {

		#$base->db->debug=true;
		$mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_obat_alkes_menu.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('VPID', $pid);
		$tpl->assign('VREGPID', $regpid);
		$from = $this->get_var('from');
		//echo "mod=".$mod." cmd=".$cmd." pid=".$pid." regpid=".$regpid;

		$menu_list = array(
			'PEMAKAIAN_OBAT' => array(
				'mod' => 'ranap_pengkajian_obat_alkes',
				'url' => "?mod=ranap_pengkajian_obat_alkes&page=pengkajian_ranap_obat&regpid=$regpid&pid=$pid&" . MYSID,
				'judul' => $base->getLang('Pemakaian Obat Dan Alkes'),
			),
			'PEMAKAIAN_OBAT2' => array(
				'mod' => 'ranap_pengkajian_obat_not_billed',
				'url' => "?mod=ranap_pengkajian_obat_not_billed&page=pengkajian_ranap_obat&regpid=$regpid&pid=$pid&" . MYSID,
				'judul' => $base->getLang('Pemakaian Obat Dan Alkes (Not Billed)'),
			),
			'DAILY_DOSE' => array(
				'mod' => 'ranap_pengkajian_obat_resep_harian',
				'url' => "?mod=ranap_pengkajian_obat_resep_harian&page=pengkajian_ranap_obat&regpid=$regpid&pid=$pid&" . MYSID,
				'judul' => $base->getLang('Resep Harian'),
			),
			'PEMAKAIAN_OBATAPOTIK' => array(
				'mod' => 'ranap_pengkajian_obat_transaksi_resep_harian',
				'url' => "?mod=ranap_pengkajian_obat_transaksi_resep_harian&page=pengkajian_ranap_obat&regpid=$regpid&pid=$pid&" . MYSID,
				'judul' => $base->getLang('Transaksi Resep Harian dari Apotik'),
			),
			'SUMMARY_OBAT_ALKES'  =>  array(
	            'mod'   => 'ranap_pengkajian_summary_obat_alkes',
	            'url'   => "?mod=ranap_pengkajian_summary_obat_alkes&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
	            'judul' => $base->getLang('Summary Obat / Alkes'),
            ),
			'PENG_OAM'  =>  array(
	            'mod'   => 'ranap_pengkajian_pengobatan_oam',
	            'url'   => "?mod=ranap_pengkajian_pengobatan_oam&page=ranap_pengkajian_pengobatan_oam&regpid=$regpid&pid=$pid&".MYSID,
	            'judul' => $base->getLang('Pengobatan OAM'),
            ),
		);

		//cari flaging rawat inap pd patient, jika true hidden=======
		$sqlCRI = "SELECT is_inpatient FROM regpatient
            WHERE regpid=$regpid";
		$resCRI = $base->dbquery($sqlCRI);
		$cekCRI = $resCRI->fields['is_inpatient'];

		//cek pid user login
		$sqlCDOC = "SELECT is_doctor FROM person WHERE pid=" . $_SESSION['userdata']->pid;
		$resDOC = $base->dbquery($sqlCDOC);
		$cekDOC = $resDOC->fields['is_doctor'];

		foreach ($menu_list as $k => $v) {

			$current = "";
			if ($mod == $v['mod']) {$current = ' class="current" ';}
			$tpl->assignDynamic('row', array(
				'vurl' => $v['url'],
				'vcurrent' => $current,
				'vjudul' => $v['judul'],
			));
			$tpl->parseConcatDynamic('row');

		}

		if ($this->get_var('from') == 'rehab') {
			return $tpl;
		} else {
			$this->tpl = $tpl;
		}

	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter_soap($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_soap.html');
		$regpid = $this->get_var('regpid', 0);
		$pid = $this->get_var('pid', 0);
		$doc_id = $this->get_var('doc_id');
		$soap_sess = $_SESSION['soap_sess'][$regpid];
		if ($_SESSION['userdata']->is_admin != 't') {
			$doc_id = $_SESSION['userdata']->pid;
		#	$disable = 'disabled="disabled"';
			$disable = '';
		} else {
			$disable = '';
		}
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_sess'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
			$diagnosa_cat = $this->get_var('cat_tindakan', $soap_sess['cat_tindakan']);
		}
		if ($_SESSION['userdata']->is_perawat == 't') {
			$tpl->assign(array(
				'dis' => 'disabled',
			#	'dis' => 'disabled',
			));
		} else {
			$tpl->assign(array(
				'dis' => '',
			));
		}
		if ($_SESSION['userdata']->is_admin == 't') {
			$dispdokter = '';
			// echo "admin";
		}
		else{ 
			$dispdokter = 'hidden';
			// echo "bukan admin";
		}
		$sqd = "SELECT a.name_real,a.pid FROM person a,emp b WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t' ORDER BY a.name_real   ";
		$rd = $base->dbquery($sqd);
		$vdokter = $rd->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" ' . $disable . ' ' . $dispdokter . '');

		$sql = "SELECT * FROM askep_ranap_dokter_kajian_pasien WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		$sql = "SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date,B.e,B.m,B.v,B.spo
				FROM general A 
				JOIN asesmen_awal_rajal B ON(A.regpid=B.regpid) WHERE A.regpid='$regpid'";
		$rsg = $base->dbquery($sql);

		$tpl->assign(array(
			'weight'			=> $rs->fields['bb'],
			'height_2'			=> $rs->fields['tb'],
			'bp'				=> $rs->fields['td'],
			'pr'				=> $rs->fields['nadi'],
			'temperature'		=> $rs->fields['suhu'],
			'rr'				=> $rs->fields['rr'],
			'es'				=> $rs->fields['gcse'],
			'vo'				=> $rs->fields['gcsv'],
			'me'				=> $rs->fields['gcsm'],
			'referrer_notes'	=> $rsg->fields['referrer_notes'],
			'vket_alergi'		=> $rsg->fields['ket_alergi'],
			'DISPDOKTER' 		=> $dispdokter,
			'REGPID' 			=> $regpid,
			'PID' 				=> $pid,
			'SID' 				=> MYSID,
			'cat_dokter_s' 		=> $diagnosa_s,
			'cat_dokter_o' 		=> $diagnosa_o,
			'cat_dokter_a' 		=> $diagnosa_a,
			'cat_dokter_p' 		=> $diagnosa_p,
			'cat_tindakan'		=> $diagnosa_cat,
			'VDOKTER' 			=> $vdokter,
			'uid' 				=> $_SESSION['userdata']->is_perawat,
			'DATENOW'			=> date('d-m-Y'),
			'HOUR'				=> date('H:i'),
			'DOC_ID'			=> $doc_id,
		));

		$this->tpl = &$tpl;
	} /*}}}*/
    
	function sub_pengkajian_rawat_inap_dokter_soap_add($base) /*{{{*/ 
	{
		#if ($_SESSION['userdata']->pid == '1') $base->db->debug = true;
		$jam = date('H:i');
		$tanggal = date('d/m/Y', time());
		$tgl = explode("/", $tanggal);
		$tanggal = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0];

		$cat_dok = "<table width=100% class=''soap''><tr><td valign=top width=5%><b>Subjective</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_s']) . "</td></tr><tr><td valign=top width=5%><b>Objective</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_o']) . "</td></tr><tr><td valign=top width=5%><b>Assesment</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_a']) . "</td></tr><tr><td valign=top width=5%><b>Planning</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_p']) . "</td></tr><tr><td valign=top><b>Instruksi</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_tindakan']) . "</td></tr></table>";
		$intruksi = $this->P['cat_tindakan'];
		$regpid = $this->get_var('regpid');
		$is_cat = $this->get_var('is_catatan');
		$is_cito = $this->get_var('is_cito', 'f');
		$discount_doc = $this->get_var('discount_doc', 0);
		$dpjp = $base->dbGetOne("SELECT doctor_id from regpatient where regpid = $regpid");

		if ($this->get_var('from') == 'ct') {
			if ($_SESSION['userdata']->pid==1) {
				$doc_id = $dpjp;
			}else{
				$doc_id = $_SESSION['userdata']->pid;
			}
		}else
		{
			$doc_id = $this->get_var('doc_id');
		}

		
		if ($doc_id == $dpjp) {
			$is_verified = 't';
			$verified_time = 'NOW()';
			$verified_id = $dpjp;
			$addcol = ",is_verified,verified_id,verified_time";
			$addcolval = ",'{$is_verified}','{$verified_id}','{$verified_time}'";
		}else{
			$addcol ="";
			$addcolval = "";
		}
		if (!$is_cat) {
			$is_cat = 'f';
		}

		$create_id = $_SESSION['userdata']->pid;
		$hcid = $this->get_var('hcid');

		$tgl_kunj = $tanggal . ' ' . $jam . ':00';

		$hcid = $this->get_patient_default_hcid($base, $regpid);

		$sqi = "SELECT weight, height, pr, bmi, rr, temperatur, bp, alergi, head_circumference, obt_alergi
          FROM general WHERE regpid='" . $regpid . "' ORDER BY genid DESC LIMIT 1";
		$ri = $base->dbQuery($sqi);

		$weight = $ri->fields['weight'];
		$height = $ri->fields['height'];
		$pr = $ri->fields['pr'];
		$bp = $ri->fields['bp'];
		$bmi = $ri->fields['bmi'];
		$rr = $ri->fields['rr'];
		$temperature = $ri->fields['temperatur'];
		$alergi = ($ri->fields['alergi'] != '') ? $ri->fields['alergi'] : 'f';
		$head_circumference = $ri->fields['head_circumference'];
		$obt_alergi = $ri->fields['obt_alergi'];

		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
		$ok = true;

		//ditutup kusus prikasih visitnya di add weh di visitnya biasa
		// cek jika dr umum atau dr igd ga usah masuk visite
		$sql_cek_visite = "SELECT a.pid FROM person a, emp b, doctor_dept c WHERE a.is_doctor='t' AND a.pid=b.pid AND b.empid=c.empid AND c.did IN (18,43)";
		$rs_cek_visite = $base->dbQuery($sql_cek_visite);

		if ($doc_id != '') {
			// insert kunjungan dokter
			$sql1 = "INSERT INTO kunjungan_dokter(pid,regpid,diagnosa,tgl_kunjungan,modify_id,create_id,hcid, weight, height, pr, bmi, rr, temperature, alergi, head_circumference, obt_alergi, bp, is_cito,intruksi,discount_doc ".$addcol.") VALUES ('{$doc_id}','{$regpid}','{$cat_dok}','{$tgl_kunj}','{$create_id}','{$create_id}','{$hcid}', '{$weight}', '{$height}', '{$pr}', '" . intval($bmi) . "', '{$rr}', '{$temperature}', '{$alergi}', '{$head_circumference}', '{$obt_alergi}', '{$bp}', '{$is_cito}','{$intruksi}',$discount_doc ".$addcolval.")";
			if ($ok) {
				$ok = $base->dbquery($sql1);
			}

		}

		if (!$ok || $base->db->debug) {
			$base->db->rollBackTrans();
			die('DEBUG');
		} else {
			$base->db->commitTrans();
			unset($_SESSION['soap_sess'][$regpid]);
		}
		$base->kcfg['soft_error'] = false;

		// Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data
		// Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
		if ($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid") == '2') {
			echo '<script language="javascript">
            alert(\'' . $base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan') . ' \n , ' . $base->getLang('MAKA KUNJUNGAN DOKTER TIDAK MASUK BIAYA') . ' \n ' . $base->getLang('Silahkan hubungi bagian keuangan') . ' !\');
            </script>
            ';
		}
		// if($is_gizi == 'f')
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_dokter_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
		// else
		/* 	die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_gizi_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");*/

	} /*}}}*/
    
	function sub_pengkajian_rawat_inap_perawat_soap($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_soap.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$perawat = $this->get_var('perawat_id');
		$soap_sess = $_SESSION['soap_sess_perawat'][$regpid];
		if ($_SESSION['userdata']->is_admin == 'f') {
			$perawat = $_SESSION['userdata']->pid;
			$disable = 'disabled="disabled"';
		} else {
			$disable = '';
		}
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_sess_perawat'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
			$diagnosa_cat = $this->get_var('cat_tambahan', $soap_sess['cat_tambahan']);
		}
		if ($_SESSION['userdata']->is_dokter == 't') {
			$tpl->assign(array(
				'dis' => 'disabled',
			));
		} else {
			$tpl->assign(array(
				'dis' => 'enabled',
			));
		}
		$sqp = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$rp = $base->dbquery($sqp);
		$vperawat = $rp->getMenu2('perawat_id', $perawat, true, false, 0, 'class="textbox"');
		if ($_SESSION['userdata']->is_admin == 't') {
			$dispperawat = '';
		}else {
			$dispperawat = 'hidden';
			// echo "bukan admin";
		}
		// echo $dispperawat;
		$tpl->assign(array(
			'DISPPERAWAT' => $dispperawat,
			'REGPID' => $regpid,
			'PID' => $pid,
			'SID' => MYSID,
			'cat_perawat_s' => $diagnosa_s,
			'cat_perawat_o' => $diagnosa_o,
			'cat_perawat_a' => $diagnosa_a,
			'cat_perawat_p' => $diagnosa_p,
			'cat_perawat_tambahan' => $diagnosa_cat,
			'VPERAWAT' => $vperawat,
		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_soap_farmasi_klinis($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_soap_farmasi_klinis.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$perawat = $this->get_var('perawat_id');
		$soap_sess = $_SESSION['soap_farmasi_sess'][$regpid];
		if ($_SESSION['userdata']->is_admin == 'f') {
			$perawat = $_SESSION['userdata']->pid;
		#	$disable = 'disabled="disabled"';
			$disable = 'hidden="hidden"';
		} else {
			$disable = '';
		}
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_farmasi_sess'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
			$diagnosa_cat = $this->get_var('cat_tambahan', $soap_sess['cat_tambahan']);
		}
		if ($_SESSION['userdata']->is_dokter == 't') {
			$tpl->assign(array(
				'dis' => 'disabled',
			));
		} else {
			$tpl->assign(array(
				'dis' => 'enabled',
			));
		}
		// $sqp = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$sqp = "SELECT a.name_real,a.pid from person a where a.pid <0 order by a.name_real";
		$rp = $base->dbquery($sqp);
		$vperawat = $rp->getMenu2('perawat_id', $perawat, true, false, 0, 'class="textbox" ' . $disable . ' '.$dispperawat.' ');
		if ($_SESSION['userdata']->is_admin == 't') $dispperawat = '';
		else $dispperawat = 'hidden';
		$tpl->assign(array(
			'DISPPERAWAT' => $dispperawat,
			'REGPID' => $regpid,
			'PID' => $pid,
			'SID' => MYSID,
			'cat_perawat_s' => $diagnosa_s,
			'cat_perawat_o' => $diagnosa_o,
			'cat_perawat_a' => $diagnosa_a,
			'cat_perawat_p' => $diagnosa_p,
			'cat_perawat_tambahan' => $diagnosa_cat,
			'VPERAWAT' => $vperawat,
		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_fisioterapi_soap($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_fisioterapi_soap.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$perawat = $this->get_var('perawat_id');
		$soap_sess = $_SESSION['soap_fisioterapi_sess'][$regpid];
		if ($_SESSION['userdata']->is_admin == 'f') {
			$perawat = $_SESSION['userdata']->pid;
		#	$disable = 'disabled="disabled"';
			$disable = 'hidden="hidden"';
		} else {
			$disable = '';
		}
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_fisioterapi_sess'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
			$diagnosa_cat = $this->get_var('cat_tambahan', $soap_sess['cat_tambahan']);
		}
		if ($_SESSION['userdata']->is_dokter == 't') {
			$tpl->assign(array(
				'dis' => 'disabled',
			));
		} else {
			$tpl->assign(array(
				'dis' => 'enabled',
			));
		}
		// $sqp = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$sqp = "SELECT a.name_real,a.pid from person a where a.pid <0 order by a.name_real";
		$rp = $base->dbquery($sqp);
		$vperawat = $rp->getMenu2('perawat_id', $perawat, true, false, 0, 'class="textbox" ' . $disable . ' '.$dispperawat.' ');
		if ($_SESSION['userdata']->is_admin == 't') $dispperawat = '';
		else $dispperawat = 'hidden';
		$tpl->assign(array(
			'DISPPERAWAT' => $dispperawat,
			'REGPID' => $regpid,
			'PID' => $pid,
			'SID' => MYSID,
			'cat_perawat_s' => $diagnosa_s,
			'cat_perawat_o' => $diagnosa_o,
			'cat_perawat_a' => $diagnosa_a,
			'cat_perawat_p' => $diagnosa_p,
			'cat_perawat_tambahan' => $diagnosa_cat,
			'VPERAWAT' => $vperawat,
		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_soap_add($base) /*{{{*/ {
		#if ($_SESSION['userdata']->pid == '1')$base->db->debug = true;
		
		if ($this->get_var('from') == 'ct') {
			$perawat = $_SESSION['userdata']->pid;
		}else{
			$perawat = $this->get_var('perawat_id');
		}
		
		if($this->get_var('is_farmasi') == '')$is_farmasi = 'f';
		else$is_farmasi = 't';
		if($this->get_var('is_fisioterapi') == '')$is_fisioterapi = 'f';
		else $is_fisioterapi = 't';
		if($this->get_var('is_gizi') == '')$is_gizi = 'f';
		else $is_gizi = 't';
		$regpid = $this->get_var('regpid');
		$jam = date('H:i');
		$tanggal = date('d/m/Y', time());
		$tgl = explode("/", $tanggal);
		$tanggal = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0];
		$bag_perawat = $this->get_var('bag_perawat');


		//$cat_per = "<table width=100% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=5%><b>S</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_s']) . "</td></tr><tr><td valign=top width=20><b>O</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_o']) . "</td></tr><tr><td valign=top width=5%><b>A</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_a']) . "</td></tr><tr><td valign=top width=5%><b>P</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_p']) . "</td></tr><tr><td valign=top><b>Instruksi</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_tambahan']) . "</td></tr></table>";
		$cat_per = "<table width=100% class=''soap''><tr><td valign=top width=5%><b>Subjective</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_s']) . "</td></tr><tr><td valign=top width=5%><b>Objective</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_o']) . "</td></tr><tr><td valign=top width=5%><b>Assesment</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_a']) . "</td></tr><tr><td valign=top width=5%><b>Planning</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_p']) . "</td></tr><tr><td valign=top ><b>Instruksi</b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_tambahan']) . "</td></tr></table>";
		// die();
		$intruksi = $this->P['cat_perawat_tambahan'];
		$is_cat = $this->get_var('is_catatan');
		if (!$is_cat) {
			$is_cat = 'f';
		}
		// if ($_SESSION['userdata']->pid == '1') var_dump($this->P);
		$create_id = $_SESSION['userdata']->pid;
		$hcid = $this->get_var('hcid');
		$tgl_kunj = $tanggal . ' ' . $jam . ':00'; //

		$hcid = $this->get_patient_default_hcid($base, $regpid);

		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
		$ok = true;

		if ($perawat != '') {
			// insert ops_catper
			$sql2 = "INSERT INTO ops_catper(regpid,pid,catatan,jam,tanggal,is_catatan,bag_perawat,create_id,intruksi,is_farmasi,is_fisioterapi,is_gizi) VALUES ('{$regpid}','{$perawat}','{$cat_per}','{$jam}','{$tanggal}','{$is_cat}','$bag_perawat','{$create_id}','{$intruksi}','{$is_farmasi}','{$is_fisioterapi}','{$is_gizi}')";
			if ($ok) {
				$ok = $base->dbquery($sql2);
			}
		}
		if (!$ok || $base->db->debug) {
			$base->db->rollBackTrans();
			die('DEBUG');
		} else {
			$base->db->commitTrans();
			if ($is_fisioterapi == 't') {
				unset($_SESSION['soap_fisioterapi_sess'][$regpid]);
			}else if($is_farmasi == 't'){
				unset($_SESSION['soap_farmasi_sess'][$regpid]);
			}else if($is_gizi == 't'){
				unset($_SESSION['soap_gizi_sess'][$regpid]);
			}else{
				unset($_SESSION['soap_sess_perawat'][$regpid]);
			}
		}
		$base->kcfg['soft_error'] = false;

		// Jika Bagian Keuangan Sudah Mengkonfirmasi Billing Pasien Maka Dari Itu Untuk Tambah Data
		// Yang Berhubungan Ke Billing Sudah TIdak Bisa Dilakukan
		if ($base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid") == '2') {
			echo '<script language="javascript">
            alert(\'' . $base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan') . ' \n , ' . $base->getLang('MAKA KUNJUNGAN DOKTER TIDAK MASUK BIAYA') . ' \n ' . $base->getLang('Silahkan hubungi bagian keuangan') . ' !\');
            </script>
            ';
		}
		if($is_farmasi == 't' && $this->get_var('from') != 'ct')
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_farmasi_klinis&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
		else if($is_fisioterapi == 't' && $this->get_var('from') != 'ct')
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_fisioterapi_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
		else if($is_gizi == 't' && $this->get_var('from') != 'ct')
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_gizi_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
		else if ($this->get_var('from') == 'ct') 
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_catatan_terintegrasi&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
		else
			die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_perawat_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_dokter_kajian_pasien_lama($base) /*{{{*///sandi
	{
		// if($_SESSION['userdata']->pid==1) $base->db->debug=true;
		$tgl_tiba = $this->get_var('tgl_tiba', date('d-m-Y'));
		$tgl_pengkajian = $this->get_var('tgl_tiba', date('d-m-Y'));
		$tgl_selesai = $this->get_var('tgl_selesai', date('d-m-Y'));
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$poly = $this->get_var('id_asal');
		$mode = $this->get_var('mode');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_kajian_pasien.html');
		$tpl->defineDynamicBlock('row');
		if ($mode =='tampil') {
			$sqladd = " AND pdkid =".$this->get_var('pdkid')."";
		}
		$sql = "SELECT TO_CHAR(tgl_tiba_diruangan,'DD-MM-YYYY') as tgl_tiba,TO_CHAR(tgl_tiba_diruangan,'HH24:MI') as jam_tiba,
		TO_CHAR(tgl_pengkajian,'DD-MM-YYYY') as tgl_pengkajian,TO_CHAR(tgl_pengkajian,'HH24:MI') as jam_pengkajian,TO_CHAR(selesai_pengkajian,'DD-MM-YYYY')
		as tgl_selesai,TO_CHAR(tgl_pengkajian,'HH24:MI') as jam_selesai,
		* FROM patient_doctor_kajian WHERE regpid = $regpid $sqladd ORDER BY pdkid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);

		if ($mode != 'tampil') {
			if ($rs->EOF) {
				$mode = "insert";
			} else {
				$mode = "update";
			}
		}

		if ($_SESSION['userdata']->is_dokter) {
			$doc_id = $_SESSION['userdata']->pid;
		} else {
			$doc_id = $this->get_var('doc_id');
		}

		if ($mode == "update") {
			$doc_id = $rs->fields['doctor_id'];
			$poly = $rs->fields['id_asal'];
		}
		$sql_asal = "SELECT  'Admission' as nama, 0 as id_asal
					 UNION ALL SELECT 'Poliklinik' as nama, 1 as id_asal
					 UNION ALL SELECT 'Installasi Gawat Darurat' as nama, 2 as id_asal
					 UNION ALL SELECT 'OK' as nama, 3 as id_asal";
		$rs_asal = $base->dbQuery($sql_asal);
		$cb_asal = $rs_asal->GetMenu2('id_asal',$rs->fields['did'],true,false,0,'class="textbox" id="id_asal"');

		$sql = ("select nama,pid from list_dokter order by nama");
		$rs_dok = $base->dbquery($sql);
		$tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"'));

		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM patient_doctor_kajian WHERE regpid = $regpid ORDER BY pdkid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VPDKID' => $rss->fields['pdkid'],
					'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}

		$tpl->assign(array(
			'VPID' => $pid,
			'VDEPT' => $cb_asal,
			'VTGLTIBA' => $tgl_tiba,
			'VJAMTIBA' => $rs->fields['jam_tiba'],
			'VTGLPENGKAJIAN' => $tgl_pengkajian,
			'VJAMPENGKAJIAN' => date('H:m', time()),
			'VTGLSELESAI' => $tgl_selesai,
			'VJAMSELESAI' => $rs->fields['jam_selesai'],
			'SID' => MYSID,
			'VREGPID' => $regpid,
			'VMODE' => $mode,
			'CHKCARA1' => ($rs->fields['cara_masuk'] == '1') ? 'selected="selected"' : '',
			'CHKCARA2' => ($rs->fields['cara_masuk'] == '2') ? 'selected="selected"' : '',
			'CHKCARA3' => ($rs->fields['cara_masuk'] == '3') ? 'selected="selected"' : '',
			'CHKCARA4' => ($rs->fields['cara_masuk'] == '4') ? 'selected="selected"' : '',
			'CHKCARA5' => ($rs->fields['cara_masuk'] == '5') ? 'selected="selected"' : '',
			'CHKASAL1' => ($rs->fields['asal_pengkajian'] == '1') ? 'selected="selected"' : '',
			'CHKASAL2' => ($rs->fields['asal_pengkajian'] == '2') ? 'selected="selected"' : '',
			'CHKRIWAYATALERGI1' => ($rs->fields['riwayat_alergi'] == '1') ? 'selected="selected"' : '',
			'CHKRIWAYATALERGI2' => ($rs->fields['riwayat_alergi'] == '2') ? 'selected="selected"' : '',
			'CHKRIWAYATALERGI3' => ($rs->fields['riwayat_alergi'] == '3') ? 'selected="selected"' : '',
			'CHKREAKSIALERGI' => ($rs->fields['reaksi_alergi'] == '1') ? 'selected="selected"' : '',
			'CHKRIWAYATPENYAKIT1' => ($rs->fields['riwayat_penyakit_keluarga'] == '1') ? 'selected="selected"' : '',
			'CHKRIWAYATPENYAKIT2' => ($rs->fields['riwayat_penyakit_keluarga'] == '2') ? 'selected="selected"' : '',
			'CHKRIWAYATPENYAKIT3' => ($rs->fields['riwayat_penyakit_keluarga'] == '3') ? 'selected="selected"' : '',
			'CHKRIWAYATPENYAKIT4' => ($rs->fields['riwayat_penyakit_keluarga'] == '4') ? 'selected="selected"' : '',
			'CHKRIWAYATPENYAKIT5' => ($rs->fields['riwayat_penyakit_keluarga'] == '5') ? 'selected="selected"' : '',
			'CHKKESADARAN0' => ($rs->fields['kesadaran'] == '0') ? 'selected="selected"' : '',
			'CHKKESADARAN1' => ($rs->fields['kesadaran'] == '1') ? 'selected="selected"' : '',
			'CHKKESADARAN2' => ($rs->fields['kesadaran'] == '2') ? 'selected="selected"' : '',
			'CHKKESADARAN3' => ($rs->fields['kesadaran'] == '3') ? 'selected="selected"' : '',
			'CHKKESADARAN4' => ($rs->fields['kesadaran'] == '4') ? 'selected="selected"' : '',
			'CHKTVNNOTE0' => ($rs->fields['tv_n_note'] == '0') ? 'selected="selected"' : '',
			'CHKTVNNOTE1' => ($rs->fields['tv_n_note'] == '1') ? 'selected="selected"' : '',
			'CHKTVNNOTE2' => ($rs->fields['tv_n_note'] == '2') ? 'selected="selected"' : '',
			'CHKTVNNOTE3' => ($rs->fields['tv_n_note'] == '3') ? 'selected="selected"' : '',
			'CHKRADIO1' => ($rs->fields['riwayat_ketergantungan'] == '0') ? 'checked' : '',
			'CHKRADIO2' => ($rs->fields['riwayat_ketergantungan'] == '1') ? 'checked' : '',
			'CHKROKOK' => ($rs->fields['ketergantungan_rokok'] == '1') ? 'selected="selected"' : '',
			'CHKMIRAS' => ($rs->fields['ketergantungan_miras'] == '1') ? 'selected="selected"' : '',
			'CHKTRANFUSI' => ($rs->fields['riwayat_tranfusi'] == '1') ? 'selected="selected"' : '',
			'CHKALERGI' => ($rs->fields['riwayat_tranfusi_alergi'] == '1') ? 'selected="selected"' : '',
			'CHKPEKERJAAN' => ($rs->fields['riwayat_pekerjaan'] == '1') ? 'selected="selected"' : '',
			'CHK1' => ($rs->fields['kepala'] != '') ? 'selected="selected"' : '',
			'CHK2' => ($rs->fields['mata'] != '') ? 'selected="selected"' : '',
			'CHK3' => ($rs->fields['tht'] != '') ? 'selected="selected"' : '',
			'CHK4' => ($rs->fields['leher'] != '') ? 'selected="selected"' : '',
			'CHK5' => ($rs->fields['mulut'] != '') ? 'selected="selected"' : '',
			'CHK6' => ($rs->fields['jantung_pembuluh'] != '') ? 'selected="selected"' : '',
			'CHK7' => ($rs->fields['thorax_paru_payudara'] != '') ? 'selected="selected"' : '',
			'CHK8' => ($rs->fields['abdomen'] != '') ? 'selected="selected"' : '',
			'CHK9' => ($rs->fields['kulit_limfatik'] != '') ? 'selected="selected"' : '',
			'CHK10' => ($rs->fields['tulang_belakang'] != '') ? 'selected="selected"' : '',
			'CHK11' => ($rs->fields['sistem_saraf'] != '') ? 'selected="selected"' : '',
			'CHK12' => ($rs->fields['genitalis_anus_rectum'] != '') ? 'selected="selected"' : '',
			'CHK13' => ($rs->fields['status_lokasi'] != '') ? 'selected="selected"' : '',
			'CHK14' => ($rs->fields['muskoloskeletal'] != '') ? 'selected="selected"' : '',
			'CHK15' => ($rs->fields['pemeriksaan_lain_lain'] != '') ? 'selected="selected"' : '',
			'DISPCARAMASUK' => ($rs->fields['cara_masuk'] == '5') ? 'display:' : 'display:none',
			'DISPASAL' => ($rs->fields['cara_masuk'] == '2') ? 'display:' : 'display:none',
			'DISPRIWAYATALERGI' => ($rs->fields['riwayat_alergi'] == '3') ? 'display:' : 'display:none',
			'DISPREAKSI' => ($rs->fields['riwayat_alergi'] == '1') ? 'display:' : 'display:none',
			'DISPRIWAYATKELUARGA' => ($rs->fields['riwayat_penyakit_keluarga'] == '5') ? 'display:' : 'display:none',
			'DISPTRANFUSI' => ($rs->fields['riwayat_tranfusi'] == '1') ? 'display:' : 'display:none',
			'DISPTRANFUSIALERGI' => ($rs->fields['riwayat_tranfusi_alergi'] == '1') ? 'display:' : 'display:none',
			'DISPPEKERJAAN' => ($rs->fields['riwayat_pekerjaan'] == '1') ? 'display:' : 'display:none',
			'DISPROKOK' => ($rs->fields['ketergantungan_rokok'] == '1') ? 'display:' : 'display:none',
			'DISPMIRAS' => ($rs->fields['ketergantungan_miras'] == '1') ? 'display:' : 'display:none',
			'vcara_masuk_lain' => $rs->fields['cara_masuk_note'],
			'vasal_pengkajian' => $rs->fields['asal_pengkajian'],
			'vdiagnosa_masuk' => $rs->fields['diagnosa_masuk'],
			'vkeluhan' => $rs->fields['keluhan'],
			'vriwayat_penyakit' => $rs->fields['riwayat_penyakit'],
			'vriwayat_operasi' => $rs->fields['riwayat_operasi'],
			'vtgl_operasi' => $rs->fields['tgl_operasi'],
			'vtempat_operasi' => $rs->fields['tempat_operasi'],
			'vriwayat_alergi_lain' => $rs->fields['riwayat_alergi_note'],
			'vreaksi_alergi_ya' => $rs->fields['reaksi_alergi_note'],
			'vriwayat_penyakit_note' => $rs->fields['riwayat_penyakit_keluarga_note'],
			'vriwayat_pekerjaan_note' => $rs->fields['riwayat_pekerjaan_note'],
			'vtranfusi_ya' => $rs->fields['riwayat_tranfusi_note'],
			'vtranfusi_alergi_ya' => $rs->fields['riwayat_tranfusi_alergi_note'],
			'vpemeriksaan_penunjang' => $rs->fields['pemeriksaan_penunjang'],
			'vgcs_e' => $rs->fields['gcs_e'],
			'vgcs_m' => $rs->fields['gcs_m'],
			'vgcs_v' => $rs->fields['gcs_v'],
			'vgcs_pupil' => $rs->fields['gcs_pupil'],
			'vgcs_reaksi' => $rs->fields['gcs_reaksi'],
			'vtv_td' => $rs->fields['tv_td'],
			'vtv_s' => $rs->fields['tv_s'],
			'vtv_rr' => $rs->fields['tv_rr'],
			'vtv_skala_nyeri' => $rs->fields['tv_skala_nyeri'],
			'vtv_n' => $rs->fields['tv_n'],
			'vkepala' => $rs->fields['kepala'],
			'vmata' => $rs->fields['mata'],
			'vtht' => $rs->fields['tht'],
			'vleher' => $rs->fields['leher'],
			'vmulut' => $rs->fields['mulut'],
			'vjantung' => $rs->fields['jantung_pembuluh'],
			'vthorax' => $rs->fields['thorax_paru_payudara'],
			'vabdomen' => $rs->fields['abdomen'],
			'vkulit' => $rs->fields['kulit_limfatik'],
			'vtulang' => $rs->fields['tulang_belakang'],
			'vsaraf' => $rs->fields['sistem_saraf'],
			'vgenitalis' => $rs->fields['genitalis_anus_rectum'],
			'vstatus_lokasi' => $rs->fields['status_lokasi'],
			'vmuskoloskeletal' => $rs->fields['muskoloskeletal'],
			'vpemeriksaan_lain_lain' => $rs->fields['pemeriksaan_lain_lain'],
			'vdiagnosa_kerja' => $rs->fields['diagnosa_kerja'],
			'vdiagnosa_banding' => $rs->fields['diagnosa_banding'],
			'vpenatalaksanaan' => $rs->fields['penatalaksanaan_pengobatan'],
			'vrencana_pulang' => $rs->fields['rencana_pulang'],
			'vrokok_sejak' => $rs->fields['ketergantungan_rokok_sejak'],
			'vrokok_jumlah' => $rs->fields['ketergantungan_rokok_jumlah'],
			'vmiras_sejak' => $rs->fields['ketergantungan_miras_sejak'],
			'vmiras_jumlah' => $rs->fields['ketergantungan_miras_jml'],
			'uid' => $_SESSION['userdata']->is_perawat,
			'USERNAME' => ($rs->fields['modify_id']) ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])),
			'VIMG' => $rs->fields['img'],
			'VIMG_NOTE' => $rs->fields['img_note'],
		));
		
		
		$this->tpl = &$tpl;
	} /*}}}*/
	function sub_pengkajian_rawat_inap_dokter_kajian_pasien_add_lama($base) /*{{{*/ {
		// if($_SESSION['userdata']->pid==1) $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid',$base->dbGetOne('SELECT pid FROM regpatient WHERE regpid='.$regpid));
		// $mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		$data['tgl_tiba_diruangan'] = date('d-m-Y', strtotime($this->get_var('tgl_tiba'))) . " " . $this->get_var('jam_tiba');
		$data['tgl_pengkajian'] = date('d-m-Y', strtotime($this->get_var('tgl_pengkajian'))) . " " . $this->get_var('jam_pengkajian');
		$data['doctor_id'] = $this->get_var('doc_id');
		$data['id_asal'] = $this->get_var('id_asal');
		$data['cara_masuk'] = $this->get_var('cara_masuk');
		$data['cara_masuk_note'] = $this->get_var('cara_masuk_note');
		$data['cara_masuk_note'] = $this->get_var('cara_masuk_note');
		$data['asal_pengkajian'] = $this->get_var('diperoleh_dari');
		$data['asal_pengkajian_lain'] = $this->get_var('dari_lain');
		$data['diagnosa_masuk'] = $this->get_var('diagnosa_masuk');
		$data['keluhan'] = $this->get_var('keluhan');
		$data['riwayat_penyakit'] = $this->get_var('penyakit_dahulu');
		$data['riwayat_operasi'] = $this->get_var('riwayat_operasi');
		$data['tgl_operasi'] = $this->get_var('operasi_tgl');
		$data['tempat_operasi'] = $this->get_var('operasi_tempat');
		$data['riwayat_alergi'] = $this->get_var('riwayat_alergi');
		$data['riwayat_alergi_note'] = $this->get_var('riwayat_alergi_lain');
		$data['riwayat_penyakit_keluarga'] = $this->get_var('riwayat_penyakit_keluarga');
		$data['riwayat_penyakit_keluarga_note'] = $this->get_var('riwayat_penyakit_keluarga_note');
		$data['riwayat_pekerjaan'] = $this->get_var('riwayat_pekerjaan');
		$data['riwayat_pekerjaan_note'] = $this->get_var('riwayat_pekerjaan_note');
		$data['riwayat_ketergantungan'] = $this->get_var('riwayat_ketergantungan');
		$data['riwayat_ketergantungan_note'] = $this->get_var('riwayat_ketergantungan_note');
		$data['reaksi_alergi'] = $this->get_var('reaksi_alergi');
		$data['reaksi_alergi_note'] = $this->get_var('reaksi_alergi_ya');
		$data['riwayat_tranfusi'] = $this->get_var('riwayat_tranfusi');
		$data['riwayat_tranfusi_note'] = $this->get_var('riwayat_tranfusi_ya');
		$data['riwayat_tranfusi_alergi'] = $this->get_var('alergi');
		$data['riwayat_tranfusi_alergi_note'] = $this->get_var('alergi_ya');
		$data['riwayat_pekerjaan'] = $this->get_var('pekerjaan');
		$data['riwayat_pekerjaan_note'] = $this->get_var('pekerjaan_ya');
		$data['riwayat_ketergantungan'] = $this->get_var('rb');
		$data['ketergantungan_rokok'] = $this->get_var('rokok');
		$data['ketergantungan_rokok_sejak'] = $this->get_var('rokok_sejak');
		$data['ketergantungan_rokok_jumlah'] = $this->get_var('rokok_jml');
		$data['ketergantungan_miras'] = $this->get_var('miras');
		$data['ketergantungan_miras_sejak'] = $this->get_var('miras_sejak');
		$data['ketergantungan_miras_jml'] = $this->get_var('miras_jml');
		$data['pemeriksaan_penunjang'] = $this->get_var('pemeriksaan_penunjang');
		$data['kesadaran'] = $this->get_var('kesadaran');
		$data['gcs_e'] = $this->get_var('gcs_e');
		$data['gcs_m'] = $this->get_var('gcs_m');
		$data['gcs_v'] = $this->get_var('gcs_v');
		$data['gcs_pupil'] = $this->get_var('gcs_pupil');
		$data['gcs_reaksi'] = $this->get_var('gcs_reaksi');
		$data['tv_td'] = $this->get_var('tv_td');
		$data['tv_s'] = $this->get_var('tv_s');
		$data['tv_rr'] = $this->get_var('tv_rr');
		$data['tv_skala_nyeri'] = $this->get_var('tv_skala_nyeri');
		$data['tv_n'] = $this->get_var('tv_n');
		$data['tv_n_note'] = $this->get_var('tv_n_note');
		$data['kepala'] = $this->get_var('kepala');
		$data['mata'] = $this->get_var('mata');
		$data['tht'] = $this->get_var('tht');
		$data['leher'] = $this->get_var('leher');
		$data['mulut'] = $this->get_var('mulut');
		$data['jantung_pembuluh'] = $this->get_var('jantung');
		$data['thorax_paru_payudara'] = $this->get_var('thorax');
		$data['abdomen'] = $this->get_var('abdomen');
		$data['kulit_limfatik'] = $this->get_var('kulit');
		$data['tulang_belakang'] = $this->get_var('tulang');
		$data['sistem_saraf'] = $this->get_var('saraf');
		$data['genitalis_anus_rectum'] = $this->get_var('genitalis');
		$data['status_lokasi'] = $this->get_var('status_lokasi');
		$data['muskoloskeletal'] = $this->get_var('muskoloskeletal');
		$data['pemeriksaan_lain_lain'] = $this->get_var('pemeriksaan_lain_lain');
		$data['diagnosa_kerja'] = $this->get_var('diagnosa_kerja');
		$data['diagnosa_banding'] = $this->get_var('diagnosa_banding');
		// $data['perencanaan_pelayan'] = $this->get_var('perencanaan_pelayan');
		$data['penatalaksanaan_pengobatan'] = $this->get_var('penatalaksanaan');
		$data['rencana_pulang'] = $this->get_var('rencana_pulang');
		$data['doc_id'] = $doc_id;
		$data['img_note'] =$this->get_var('img_note');
		if ($this->get_var('url_canvas') != '') {
			$data['img'] = $url_image = $this->get_var('url_canvas');
		}
		$data['selesai_Pengkajian'] = date('d-m-Y', strtotime($this->get_var('tgl_selesai'))) . " " . $this->get_var('jam_selesai');

		$sql = "SELECT * FROM patient_doctor_kajian WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		//update alergi
		if ($ok) {
			$alergi = $this->get_var('riwayat_alergi_lain');
			if ($this->get_var('alergi_ya') != '') {
				if ($alergi != '') {
					$alergi .= ",".$this->get_var('alergi_ya')."(tranfusi)";
				}else{
					$alergi .= $this->get_var('alergi_ya')."(tranfusi)";
				}
			}
			$sqlupdate = "UPDATE person set alergy = '$alergi' WHERE pid = $pid";
			$ok = $base->dbQuery($sqlupdate);
		}
		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_dokter_kajian_pasien&pid=".$pid."&regpid=" . $regpid . "');</script>");
	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_pasien_lama($base) /*{{{*/ {
		// $base->db->debug=true;
		$uid = $_SESSION['userdata']->is_dokter;
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_pasien.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');

		if ($mode =='tampil') {
			$sqladd = " AND kpnid =".$this->get_var('kpnid')."";
		}
		$sql = "SELECT * FROM kajian_patient_nurse WHERE regpid = $regpid $sqladd ORDER BY kpnid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('alkes');
		$tpl->defineDynamicBlock('radiologi');
		$tpl->defineDynamicBlock('obat');
		$data = unserialize($rs->fields['data']);;
		if ($rs->EOF) {
			$mode = "insert";
			$tpl->assign(array('alkes' => ''));
			$tpl->assign(array('radiologi' => ''));
			$tpl->assign(array('obat' => ''));		
		} else {
			$mode = "update";

			$sql_alkes = "SELECT * FROM kajian_patient_nurse_alkes a WHERE a.regpid=" . $rs->fields['regpid'] . " AND a.kpnid=" . $rs->fields['kpnid'];
			$rs_alkes = $base->dbQuery($sql_alkes);
			if ($rs_alkes->EOF) {
				$tpl->assign('alkes', '');

			}
			$no = 0;
			while (!$rs_alkes->EOF) {
				$tpl->assignDynamic('alkes', array(
					'VKPNAID' => $rs_alkes->fields['kpnaid'],
					'VALKES_TGL' => $rs_alkes->fields['tanggal'],
					'VALKES_JENIS' => $rs_alkes->fields['jenis'],
					'VALKES_KET' => $rs_alkes->fields['ket'],
					'VNOALKES' => $no++,
				));
			$tpl->parseConcatDynamic('alkes');
			$rs_alkes->moveNext();
			}

			$sql_radiologi = "SELECT * FROM kajian_patient_nurse_radiologi a WHERE a.regpid=" . $rs->fields['regpid'] . " AND a.kpnid=" . $rs->fields['kpnid'];
			$rs_radiologi = $base->dbQuery($sql_radiologi);
			if ($rs_radiologi->EOF) {
				$tpl->assign('radiologi', '');

			}
			$no = 0;
			while (!$rs_radiologi->EOF) {
				$tpl->assignDynamic('radiologi', array(
					'VKPNRID' => $rs_radiologi->fields['kpnrid'],
					'VRAD_BAGIAN' => $rs_radiologi->fields['bagian'],
					'VRAD_JENIS' => $rs_radiologi->fields['jenis'],
					'VRAD_LEMBAR' => $rs_radiologi->fields['lembar'],
					'VRAD_KET' => $rs_radiologi->fields['ket'],
				));
			$tpl->parseConcatDynamic('radiologi');
			$rs_radiologi->moveNext();
			}
			$sql_obat = "SELECT * FROM kajian_patient_nurse_obat a WHERE a.regpid=" . $rs->fields['regpid'] . " AND a.kpnid=" . $rs->fields['kpnid'];
			$rs_obat = $base->dbQuery($sql_obat);
			if ($rs_obat->EOF) {
				$tpl->assign('obat', '');

			}
			$no = 0;
			while (!$rs_obat->EOF) {
				$no++;
				$tpl->assignDynamic('obat', array(
					'VKPNOID' => $rs_obat->fields['kpnoid'],
					'VOBAT_NO' => $no,
					'VOBAT_NAMA' => $rs_obat->fields['nama_obat'],
					'VOBAT_DOSIS' => $rs_obat->fields['dosis'],
					'VOBAT_JUMLAH' => $rs_obat->fields['jumlah'],
					'VOBAT_TERAKHIR' => $rs_obat->fields['tgl_diberikan'],
					'VNOOBAT' => $no,
				));
			$tpl->parseConcatDynamic('obat');
			$rs_obat->moveNext();
			}
		}
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM kajian_patient_nurse WHERE regpid = $regpid ORDER BY kpnid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VKPNID' => $rss->fields['kpnid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}
		if (!empty($data['check'])) {
			$str_check = implode(',',$data['check']);
		}
		if (!empty($data['check_masalah_kep'])) {
			$str_check2 = implode(',',$data['check_masalah_kep']);
		}
		for ($i=1; $i <=10; $i++) $tpl->assign('CHKSTATUSMENTAL'.$i , ($data['status_mental'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=7; $i++) $tpl->assign('CHKSTATUSPSIKOLOGI'.$i , ($data['status_psikologi'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=6; $i++) $tpl->assign('CHKBAB'.$i , ($data['bab'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=6; $i++) $tpl->assign('CHKBAK'.$i , ($data['bak'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=5; $i++) $tpl->assign('CHKBAHASA'.$i , ($data['bahasa'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=10; $i++) $tpl->assign('CHKHAMBATAN'.$i , ($data['hambatan_belajar'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=6; $i++) $tpl->assign('CHKCARABELAJAR'.$i , ($data['cara_belajar'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=6; $i++) $tpl->assign('CHKAGAMA'.$i , ($data['agama'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=5; $i++) $tpl->assign('CHKUNGKAPAN'.$i , ($data['ungkapan'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=5; $i++) $tpl->assign('CHKPEKERJAAN'.$i , ($data['pekerjaan'] == $i) ? 'selected="selected"' : '');
		for ($i=1; $i <=5; $i++) $tpl->assign('CHKTINGGAL'.$i , ($data['tinggal_bersama'] == $i) ? 'selected="selected"' : '');
		$tpl->assign(array(
			'VPID' => $pid,
			'str_check' => $str_check,
			'str_check2' => $str_check2,
			'UID' => $uid,
			'VREGPID' => $regpid,
			'VMODE'		=> $mode,
			'VKPNID'		=> $rs->fields['kpnid'],
			'VTGLDILAKUKAN'		=> $data['tgl_pengkajian'],
			'CHKASALPENGKAJIAN' => ($data['asal_pengkajian'] == '2') ? 'selected="selected"' : '',
			'vasal_pengkajian_note' => $data['asal_pengkajian_note'],
			'vriwayat_kesehatan' => $data['riwayat_kesehatan'],
			'CHKDIRAWAT' => ($data['dirawat'] == 't') ? 'selected="selected"' : '',
			'CHKOPERASI' => ($data['operasi'] == 't') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL1' => ($data['penyakit_keluarga'] == '1') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL2' => ($data['penyakit_keluarga'] == '2') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL3' => ($data['penyakit_keluarga'] == '3') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL4' => ($data['penyakit_keluarga'] == '4') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL5' => ($data['penyakit_keluarga'] == '5') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL6' => ($data['penyakit_keluarga'] == '6') ? 'selected="selected"' : '',
			'CHKPENYAKITKEL7' => ($data['penyakit_keluarga'] == '7') ? 'selected="selected"' : '',
			'CHKKEMO' => ($data['kemoterapi'] == 't') ? 'selected="selected"' : '',
			'CHKRADIO' => ($data['radioterapi'] == 't') ? 'selected="selected"' : '',
			'CHKBEPERGIAN' => ($data['bepergian'] == 't') ? 'selected="selected"' : '',
			'CHKOBAT_PENENANG' => ($data['obat_penenang'] == 't') ? 'selected="selected"' : '',
			'CHKOBAT_PENGENCER' => ($data['obat_pengencer'] == 't') ? 'selected="selected"' : '',
			'CHKOBAT_RUMAH' => ($data['obat_dari_rumah'] == 't') ? 'selected="selected"' : '',
			'CHKRAMBUT1' => ($data['rambut_kepala'] == '1') ? 'selected="selected"' : '',
			'CHKRAMBUT2' => ($data['rambut_kepala'] == '2') ? 'selected="selected"' : '',
			'CHKRAMBUT3' => ($data['rambut_kepala'] == '3') ? 'selected="selected"' : '',
			'CHKMATA1' => ($data['mata'] == '1') ? 'selected="selected"' : '',
			'CHKMATA2' => ($data['mata'] == '2') ? 'selected="selected"' : '',
			'CHKMATA3' => ($data['mata'] == '3') ? 'selected="selected"' : '',
			'CHKMATA4' => ($data['mata'] == '4') ? 'selected="selected"' : '',
			'CHKHIDUNG1' => ($data['hidung'] == '1') ? 'selected="selected"' : '',
			'CHKHIDUNG2' => ($data['hidung'] == '2') ? 'selected="selected"' : '',
			'CHKHIDUNG3' => ($data['hidung'] == '3') ? 'selected="selected"' : '',
			'CHKMULUT1' => ($data['mulut'] == '1') ? 'selected="selected"' : '',
			'CHKMULUT2' => ($data['mulut'] == '2') ? 'selected="selected"' : '',
			'CHKMULUT3' => ($data['mulut'] == '3') ? 'selected="selected"' : '',
			'CHKMULUT4' => ($data['mulut'] == '4') ? 'selected="selected"' : '',
			'CHKMULUT5' => ($data['mulut'] == '5') ? 'selected="selected"' : '',
			'CHKBIBIR1' => ($data['bibir'] == '1') ? 'selected="selected"' : '',
			'CHKBIBIR2' => ($data['bibir'] == '2') ? 'selected="selected"' : '',
			'CHKLIDAH1' => ($data['lidah'] == '1') ? 'selected="selected"' : '',
			'CHKLIDAH2' => ($data['lidah'] == '2') ? 'selected="selected"' : '',
			'CHKLIDAH3' => ($data['lidah'] == '3') ? 'selected="selected"' : '',
			'CHKLIDAH4' => ($data['lidah'] == '4') ? 'selected="selected"' : '',
			'CHKGIGI1' => ($data['gigi'] == '1') ? 'selected="selected"' : '',
			'CHKGIG12' => ($data['gigi'] == '2') ? 'selected="selected"' : '',
			'CHKGIG13' => ($data['gigi'] == '3') ? 'selected="selected"' : '',
			'CHKGIG14' => ($data['gigi'] == '4') ? 'selected="selected"' : '',
			'CHKGIG15' => ($data['gigi'] == '5') ? 'selected="selected"' : '',
			'CHKTELINGA1' => ($data['telinga'] == '1') ? 'selected="selected"' : '',
			'CHKTELINGA2' => ($data['telinga'] == '2') ? 'selected="selected"' : '',
			'CHKTELINGA3' => ($data['telinga'] == '3') ? 'selected="selected"' : '',
			'CHKLEHER1' => ($data['leher'] == '1') ? 'selected="selected"' : '',
			'CHKLEHER2' => ($data['leher'] == '2') ? 'selected="selected"' : '',
			'CHKLEHER3' => ($data['leher'] == '3') ? 'selected="selected"' : '',
			'CHKDADA' => ($data['dada'] == '1') ? 'selected="selected"' : '',
			'CHKPAYUDARA' => ($data['payudara'] == '1') ? 'selected="selected"' : '',
			'CHKWARNAKULIT1' => ($data['warna_kulit'] == '1') ? 'selected="selected"' : '',
			'CHKWARNAKULIT2' => ($data['warna_kulit'] == '2') ? 'selected="selected"' : '',
			'CHKWARNAKULIT3' => ($data['warna_kulit'] == '3') ? 'selected="selected"' : '',
			'CHKWARNAKULIT4' => ($data['warna_kulit'] == '4') ? 'selected="selected"' : '',
			'CHKNYERIDADA' => ($data['nyeri_dada'] == 't') ? 'selected="selected"' : '',
			'CHKDENYUTNADI' => ($data['denyut_nadi'] == '1') ? 'selected="selected"' : '',
			'CHKSIRKULASI1' => ($data['sirkulasi'] == '1') ? 'selected="selected"' : '',
			'CHKSIRKULASI2' => ($data['sirkulasi'] == '2') ? 'selected="selected"' : '',
			'CHKSIRKULASI3' => ($data['sirkulasi'] == '3') ? 'selected="selected"' : '',
			'CHKSIRKULASI4' => ($data['sirkulasi'] == '4') ? 'selected="selected"' : '',
			'CHKPULSASI1' => ($data['pulsasi'] == '1') ? 'selected="selected"' : '',
			'CHKPULSASI2' => ($data['pulsasi'] == '2') ? 'selected="selected"' : '',
			'CHKPOLANAFAS1' => ($data['pola_nafas'] == '1') ? 'selected="selected"' : '',
			'CHKPOLANAFAS2' => ($data['pola_nafas'] == '2') ? 'selected="selected"' : '',
			'CHKVOLUMENAFAS1' => ($data['volume_pernafasan'] == '1') ? 'selected="selected"' : '',
			'CHKVOLUMENAFAS2' => ($data['volume_pernafasan'] == '2') ? 'selected="selected"' : '',
			'CHKIRAMANAFAS' => ($data['irama_nafas'] == '1') ? 'selected="selected"' : '',
			'CHKKESULITANNAFAS1' => ($data['kesulitan_bernafas'] == '1') ? 'selected="selected"' : '',
			'CHKKESULITANNAFAS2' => ($data['kesulitan_bernafas'] == '2') ? 'selected="selected"' : '',
			'CHKBATUK1' => ($data['batuk_sekresi'] == '1') ? 'selected="selected"' : '',
			'CHKBATUK2' => ($data['batuk_sekresi'] == '2') ? 'selected="selected"' : '',
			'CHKBATUK3' => ($data['batuk_sekresi'] == '3') ? 'selected="selected"' : '',
			'CHKABDOMEN1' => ($data['abdomen'] == '1') ? 'selected="selected"' : '',
			'CHKABDOMEN2' => ($data['abdomen'] == '2') ? 'selected="selected"' : '',
			'CHKABDOMEN3' => ($data['abdomen'] == '3') ? 'selected="selected"' : '',
			'CHKBENJOLANMASSA' => ($data['benjolan_massa'] == '1') ? 'selected="selected"' : '',
			'CHKBB' => ($data['perubahan_bb'] == '1') ? 'selected="selected"' : '',
			'CHKMAKAN1' => ($data['nafsu_makan'] == '1') ? 'selected="selected"' : '',
			'CHKMAKAN2' => ($data['nafsu_makan'] == '2') ? 'selected="selected"' : '',
			'CHKPENGLIHATAN' => ($data['penglihatan'] == '1') ? 'selected="selected"' : '',
			'CHKABLIHAT1' => ($data['alat_bantu_penglihatan'] == '1') ? 'selected="selected"' : '',
			'CHKABLIHAT2' => ($data['alat_bantu_penglihatan'] == '2') ? 'selected="selected"' : '',
			'CHKABLIHAT3' => ($data['alat_bantu_penglihatan'] == '3') ? 'selected="selected"' : '',
			'CHKPENDENGARAN1' => ($data['pendengaran'] == '1') ? 'selected="selected"' : '',
			'CHKPENDENGARAN2' => ($data['pendengaran'] == '2') ? 'selected="selected"' : '',
			'CHKPENDENGARAN3' => ($data['pendengaran'] == '3') ? 'selected="selected"' : '',
			'CHKPENDENGARAN4' => ($data['pendengaran'] == '4') ? 'selected="selected"' : '',
			'CHKABDENGAR1' => ($data['alat_bantu_pendengaran'] == '1') ? 'selected="selected"' : '',
			'CHKABDENGAR2' => ($data['alat_bantu_pendengaran'] == '2') ? 'selected="selected"' : '',
			'CHKBICARA1' => ($data['bicara'] == '1') ? 'selected="selected"' : '',
			'CHKBICARA2' => ($data['bicara'] == '2') ? 'selected="selected"' : '',
			'CHKSENSORIK1' => ($data['sensorik'] == '1') ? 'selected="selected"' : '',
			'CHKSENSORIK2' => ($data['sensorik'] == '2') ? 'selected="selected"' : '',
			'CHKSENSORIK3' => ($data['sensorik'] == '3') ? 'selected="selected"' : '',
			'CHKMOTORIK1' => ($data['motorik'] == '1') ? 'selected="selected"' : '',
			'CHKMOTORIK2' => ($data['motorik'] == '2') ? 'selected="selected"' : '',
			'CHKMOTORIK3' => ($data['motorik'] == '3') ? 'selected="selected"' : '',
			'CHKMOTORIK4' => ($data['motorik'] == '4') ? 'selected="selected"' : '',
			'CHKOTOT' => ($data['kekuatan_otot'] == '1') ? 'selected="selected"' : '',
			'CHKNYERI' => ($data['nyeri'] == 'f') ? 'selected="selected"' : '',
			'CHKSKALASEDASI1' => ($data['skala_sedasi'] == '1') ? 'selected="selected"' : '',
			'CHKSKALASEDASI2' => ($data['skala_sedasi'] == '2') ? 'selected="selected"' : '',
			'CHKSKALASEDASI3' => ($data['skala_sedasi'] == '3') ? 'selected="selected"' : '',
			'CHKSKALASEDASI4' => ($data['skala_sedasi'] == '4') ? 'selected="selected"' : '',
			'CHKISTIRAHAT1' => ($data['kebutuhan_istirahat'] == '1') ? 'selected="selected"' : '',
			'CHKISTIRAHAT2' => ($data['kebutuhan_istirahat'] == '2') ? 'selected="selected"' : '',
			'CHKISTIRAHAT3' => ($data['kebutuhan_istirahat'] == '3') ? 'selected="selected"' : '',
			'CHKKAKTIVITAS1' => ($data['kemampuan_aktivitas'] == '1') ? 'selected="selected"' : '',
			'CHKKAKTIVITAS2' => ($data['kemampuan_aktivitas'] == '2') ? 'selected="selected"' : '',
			'CHKKAKTIVITAS3' => ($data['kemampuan_aktivitas'] == '3') ? 'selected="selected"' : '',
			'CHKAKTIVITAS1' => ($data['aktivitas'] == '1') ? 'selected="selected"' : '',
			'CHKAKTIVITAS2' => ($data['aktivitas'] == '2') ? 'selected="selected"' : '',
			'CHKBERJALAN1' => ($data['berjalan'] == '1') ? 'selected="selected"' : '',
			'CHKBERJALAN2' => ($data['berjalan'] == '2') ? 'selected="selected"' : '',
			'CHKBERJALAN3' => ($data['berjalan'] == '3') ? 'selected="selected"' : '',
			'CHKBERJALAN4' => ($data['berjalan'] == '4') ? 'selected="selected"' : '',
			'CHKBERJALAN5' => ($data['berjalan'] == '5') ? 'selected="selected"' : '',
			'CHKBERJALAN6' => ($data['berjalan'] == '6') ? 'selected="selected"' : '',
			'CHKALAT1' => ($data['alat_ambulasi'] == '1') ? 'selected="selected"' : '',
			'CHKALAT2' => ($data['alat_ambulasi'] == '2') ? 'selected="selected"' : '',
			'CHKALAT3' => ($data['alat_ambulasi'] == '3') ? 'selected="selected"' : '',
			'CHKEKTREMITAS1' => ($data['ektremitas_atas'] == '1') ? 'selected="selected"' : '',
			'CHKEKTREMITAS1' => ($data['ektremitas_atas'] == '2') ? 'selected="selected"' : '',
			'CHKMENGGENGGAM' => ($data['menggenggam'] == '1') ? 'selected="selected"' : '',
			'CHKKOORDINASI' => ($data['koordinasi'] == '1') ? 'selected="selected"' : '',
			'CHKWARNA1' => ($data['intergumen_warna'] == '1') ? 'selected="selected"' : '',
			'CHKWARNA2' => ($data['intergumen_warna'] == '2') ? 'selected="selected"' : '',
			'CHKWARNA3' => ($data['intergumen_warna'] == '3') ? 'selected="selected"' : '',
			'CHKTURGOR1' => ($data['intergumen_turgor'] == '1') ? 'selected="selected"' : '',
			'CHKTURGOR2' => ($data['intergumen_turgor'] == '2') ? 'selected="selected"' : '',
			'CHKKULIT1' => ($data['intergumen_kulit'] == '1') ? 'selected="selected"' : '',
			'CHKKULIT2' => ($data['intergumen_kulit'] == '2') ? 'selected="selected"' : '',
			'CHKKULIT3' => ($data['intergumen_kulit'] == '3') ? 'selected="selected"' : '',
			'CHKKULIT4' => ($data['intergumen_kulit'] == '4') ? 'selected="selected"' : '',
			'CHKKULIT5' => ($data['intergumen_kulit'] == '5') ? 'selected="selected"' : '',
			'CHKKULIT6' => ($data['intergumen_kulit'] == '6') ? 'selected="selected"' : '',
			'CHKKULIT7' => ($data['intergumen_kulit'] == '7') ? 'selected="selected"' : '',
			'CHKRESIKO1' => ($data['kriteria_resiko'] == '1') ? 'selected="selected"' : '',
			'CHKRESIKO2' => ($data['kriteria_resiko'] == '2') ? 'selected="selected"' : '',
			'CHKRESIKO3' => ($data['kriteria_resiko'] == '3') ? 'selected="selected"' : '',
			'CHKRESIKO4' => ($data['kriteria_resiko'] == '4') ? 'selected="selected"' : '',
			'CHKBRADEN1' => ($data['braden_score'] == '1') ? 'selected="selected"' : '',
			'CHKBRADEN2' => ($data['braden_score'] == '2') ? 'selected="selected"' : '',
			'CHKSTADIUM1' => ($data['stadium_luka'] == '1') ? 'selected="selected"' : '',
			'CHKSTADIUM2' => ($data['stadium_luka'] == '2') ? 'selected="selected"' : '',
			'CHKSTADIUM3' => ($data['stadium_luka'] == '3') ? 'selected="selected"' : '',
			'CHKEKSUDAT1' => ($data['eksudat'] == '1') ? 'selected="selected"' : '',
			'CHKEKSUDAT2' => ($data['eksudat'] == '2') ? 'selected="selected"' : '',
			'CHKEKSUDAT3' => ($data['eksudat'] == '3') ? 'selected="selected"' : '',
			'CHKEKSUDAT4' => ($data['eksudat'] == '4') ? 'selected="selected"' : '',
			'CHKKONDISIKULIT1' => ($data['kondisi_kulit'] == '1') ? 'selected="selected"' : '',
			'CHKKONDISIKULIT2' => ($data['kondisi_kulit'] == '2') ? 'selected="selected"' : '',
			'CHKKONDISIKULIT3' => ($data['kondisi_kulit'] == '3') ? 'selected="selected"' : '',
			'CHKKONDISIKULIT4' => ($data['kondisi_kulit'] == '4') ? 'selected="selected"' : '',
			'CHKTIPEEKSUDAT1' => ($data['tipe_eksudat'] == '1') ? 'selected="selected"' : '',
			'CHKTIPEEKSUDAT2' => ($data['tipe_eksudat'] == '2') ? 'selected="selected"' : '',
			'CHKTIPEEKSUDAT3' => ($data['tipe_eksudat'] == '3') ? 'selected="selected"' : '',
			'CHKTIPEEKSUDAT4' => ($data['tipe_eksudat'] == '4') ? 'selected="selected"' : '',
			'CHKBAUEKSUDAT1' => ($data['bau_eksudat'] == '1') ? 'selected="selected"' : '',
			'CHKBAUEKSUDAT2' => ($data['bau_eksudat'] == '2') ? 'selected="selected"' : '',
			'CHKBAUEKSUDAT3' => ($data['bau_eksudat'] == '3') ? 'selected="selected"' : '',
			'CHKRESTRAIN1' => ($data['restrain'] == '1') ? 'selected="selected"' : '',
			'CHKRESTRAIN2' => ($data['restrain'] == '2') ? 'selected="selected"' : '',
			'CHKRESTRAIN3' => ($data['restrain'] == '3') ? 'selected="selected"' : '',
			'CHKMENOPAUSE' => ($data['menopause'] == '1') ? 'selected="selected"' : '',
			'CHKHAMIL1' => ($data['hamil'] == '1') ? 'selected="selected"' : '',
			'CHKHAMIL2' => ($data['hamil'] == '2') ? 'selected="selected"' : '',
			'CHKHAMIL3' => ($data['hamil'] == '3') ? 'selected="selected"' : '',
			'CHKMENOPAUSE' => ($data['menopause'] == 't') ? 'selected="selected"' : '',
			'CHKHAMIL1' => ($data['hamil'] == '1') ? 'selected="selected"' : '',
			'CHKHAMIL2' => ($data['hamil'] == '2') ? 'selected="selected"' : '',
			'CHKHAMIL3' => ($data['hamil'] == '3') ? 'selected="selected"' : '',
			'CHKSMEAR' => ($data['pap_smear'] == 't') ? 'selected="selected"' : '',
			'CHKPAYUDARAS' => ($data['payudara_sendiri'] == '1') ? 'selected="selected"' : '',
			'CHKALATK' => ($data['alat_kontrasepsi'] == 't') ? 'selected="selected"' : '',
			'CHKMASALAHR' => ($data['masalah_reporoduksi'] == 't') ? 'selected="selected"' : '',
			'CHKSIRKUMSISI' => ($data['sirkumsisi'] == 'f') ? 'selected="selected"' : '',
			'CHKPROSTAT' => ($data['prostat'] == 'f') ? 'selected="selected"' : '',
			'CHKBICARA_' => ($data['bicara_'] == '1') ? 'selected="selected"' : '',
			'CHKAKADEMI1' => ($data['pendidikan'] == '1') ? 'selected="selected"' : '',
			'CHKAKADEMI2' => ($data['pendidikan'] == '2') ? 'selected="selected"' : '',
			'CHKAKADEMI3' => ($data['pendidikan'] == '3') ? 'selected="selected"' : '',
			'CHKAKADEMI4' => ($data['pendidikan'] == '4') ? 'selected="selected"' : '',
			'CHKINFORMASI1' => ($data['informasi_tentang'] == '1') ? 'selected="selected"' : '',
			'CHKINFORMASI2' => ($data['informasi_tentang'] == '2') ? 'selected="selected"' : '',
			'CHKLANTAI' => ($data['kondisi_lantai'] == '1') ? 'selected="selected"' : '',
			'CHKTANGGA1' => ($data['tangga_rumah'] == '1') ? 'selected="selected"' : '',
			'CHKTANGGA2' => ($data['tangga_rumah'] == '2') ? 'selected="selected"' : '',
			'CHKTANGGA3' => ($data['tangga_rumah'] == '3') ? 'selected="selected"' : '',
			'CHKPENERANGAN' => ($data['penerangan'] == '1') ? 'selected="selected"' : '',
			'CHKWC1' => ($data['wc'] == '1') ? 'selected="selected"' : '',
			'CHKWC2' => ($data['wc'] == '2') ? 'selected="selected"' : '',
			'CHKKEBERSIHAN1' => ($data['kebersihan_lingkungan'] == '1') ? 'selected="selected"' : '',
			'CHKKEBERSIHAN2' => ($data['kebersihan_lingkungan'] == '2') ? 'selected="selected"' : '',
			'CHKRJ' => ($data['riwayat_jatuh'] == '25') ? 'selected="selected"' : '',
			'CHKPENYAKITPENYERTA' => ($data['penyakit_penyerta'] == '15') ? 'selected="selected"' : '',
			'CHKALATBANTURJ1' => ($data['alat_bantu_rj'] == '10') ? 'selected="selected"' : '',
			'CHKALATBANTURJ2' => ($data['alat_bantu_rj'] == '30') ? 'selected="selected"' : '',
			'CHKPEMAKAIANINFUS' => ($data['pemakaian_infus'] == '20') ? 'selected="selected"' : '',
			'CHKCARABERJALAN1' => ($data['cara_berjalan'] == '10') ? 'selected="selected"' : '',
			'CHKCARABERJALAN2' => ($data['cara_berjalan'] == '20') ? 'selected="selected"' : '',
			'CHKSTATUSMENTALRJ' => ($data['status_mental'] == '15') ? 'selected="selected"' : '',
			'CHKDIET'=> ($data['diet'] == 't') ? 'selected="selected"' : '',
			'CHKREHAB'=> ($data['rehab_medis'] == 't') ? 'selected="selected"' : '',
			'CHKFARMASI'=> ($data['farmasi'] == 't') ? 'selected="selected"' : '',
			'CHKPERAWATANLUKA'=> ($data['perawatan_luka'] == 't') ? 'selected="selected"' : '',
			'CHKMANAJEMENNYERI'=> ($data['manajemen_nyeri'] == 't') ? 'selected="selected"' : '',
			'CHKLAIN2'=> ($data['lain2'] == 't') ? 'selected="selected"' : '',

			'vdirawat_tempat' => $data['dirawat_tempat'],
			'vdirawat_kapan' => $data['dirawat_kapan'],
			'vdirawat_diagnosis' => $data['dirawat_diagnosis'],
			'voperasi_tempat' => $data['operasi_tempat'],
			'voperasi_kapan' => $data['operasi_kapan'],
			'voperasi_diagnosis' => $data['operasi_diagnosis'],
			'vpenyakit_keluarga' => $data['penyakit_keluarga'],
			'vpenyakit_keluarga_note' => $data['penyakit_keluarga_note'],
			'vkemoterapi_tgl' => $data['kemoterapi_tgl'],
			'vradioterapi_tgl' => $data['radioterapi_tgl'],
			'vbepergian_tgl' => $data['bepergian_tgl'],
			'vobat_penenang_jenis' => $data['obat_penenang_jenis'],
			'vobat_penenang_jumlah' => $data['obat_penenang_jumlah'],
			'vobat_pengencer_note' => $data['obat_pengencer_note'],
			'vberat_badan' => $data['berat_badan'],
			'vtinggi_badan' => $data['tinggi_badan'],
			'vlingkar_perut' => $data['lingkar_perut'],
			'vmulut_note' => $data['mulut_note'],
			'vgigi_note' => $data['gigi_note'],
			'vlokasi_benjolan' => $data['lokasi_benjolan'],
			'vwarna_kulit_note' => $data['warna_kulit_note'],
			'vnyeri_dada_note' => $data['nyeri_dada_note'],
			'vlokasi_sirkulasi' => $data['lokasi_sirkulasi'],
			'vpulsasi_note' => $data['pulsasi_note'],
			'vkesulitan_bernafas_note' => $data['kesulitan_bernafas_note'],
			'vbatuk_sekresi_note' => $data['batuk_sekresi_note'],
			'vabdomen_note' => $data['abdomen_note'],
			'vlokasi_benjolan_massa' => $data['lokasi_benjolan_massa'],
			'vperubahan_bb_note' => $data['perubahan_bb_note'],
			'vpenglihatan_note' => $data['penglihatan_note'],
			'valat_bantu_pendengaran_note' => $data['alat_bantu_pendengaran_note'],
			'vbicara_note' => $data['bicara_note'],
			'vsensorik_note' => $data['sensorik_note'],
			'vmotorik_note' => $data['motorik_note'],

			'vnyeri_lain_lain_note' => $data['nyeri_lain_lain_note'],
			'vpengaruh_nyeri_note' => $data['pengaruh_nyeri_note'],
			'vpenyebab_lain_lain_note' => $data['penyebab_lain_lain_note'],
			'vskor_nyeri' => $data['skor_nyeri'],
			'vpenjalaran' => $data['penjalaran'],
			'vlama_nyeri' => $data['lama_nyeri'],
			'vkebutuhan_istirahat_note' => $data['kebutuhan_istirahat_note'],
			'vberjalan' => $data['berjalan'],
			'vriwayat_patah_tulang' => $data['riwayat_patah_tulang'],
			'valat_ambulasi' => $data['alat_ambulasi'],
			'vektremitas_atas' => $data['ektremitas_atas'],
			'vektremitas_atas_note' => $data['ektremitas_atas_note'],
			'vmenggenggam' => $data['menggenggam'],
			'vmenggenggam_note' => $data['menggenggam_note'],
			'vkoordinasi' => $data['koordinasi'],
			'vkoordinasi_note' => $data['koordinasi_note'],
			'vintergumen_warna' => $data['intergumen_warna'],
			'vintergumen_warna' => $data['intergumen_warna'],
			'vintergumen_warna_note' => $data['intergumen_warna_note'],
			'vintergumen_kulit' => $data['intergumen_kulit'],
			'vkriteria_resiko' => $data['kriteria_resiko'],
			'vbraden_score' => $data['braden_score'],
			'vlokasi_luka' => $data['lokasi_luka'],
			'vgambaran_luka' => $data['gambaran_luka'],
			'vstadium_luka' => $data['stadium_luka'],
			'vpanjang_luka' => $data['panjang_luka'],
			'vlebar_luka' => $data['lebar_luka'],
			'vdalam_luka' => $data['dalam_luka'],
			'veksudat' => $data['eksudat'],
			'veksudat_note' => $data['eksudat_note'],
			'vkondisi_kulit' => $data['kondisi_kulit'],
			'vtipe_eksudat' => $data['tipe_eksudat'],
			'vbau_eksudat' => $data['bau_eksudat'],
			'vstatus_mental' => $data['status_mental'],
			'vkejang_tipe' => $data['kejang_tipe'],
			'vkejang_frekuensi' => $data['kejang_frekuensi'],
			'vstatus_psikologi' => $data['status_psikologi'],
			'vstatus_psikologi_note' => $data['status_psikologi_note'],
			'vrestrain' => $data['restrain'],
			'vrestrain_note' => $data['restrain_note'],
			'vriwayat_jatuh' => $data['riwayat_jatuh'],
			'vpenyakit_penyerta' => $data['penyakit_penyerta'],
			'valat_bantu_rj' => $data['alat_bantu_rj'],
			'vpemakaian_infus' => $data['pemakaian_infus'],
			'vcara_berjalan' => $data['cara_berjalan'],
			'vbab_note' => $data['bab_note'],
			'vusia_mens' => $data['usia_mens'],
			'vlama_siklus_mens' => $data['lama_siklus_mens'],
			'vmenopause_note' => $data['menopause_note'],
			'vtgl_terakhir_haid' => $data['tgl_terakhir_haid'],
			'vpap_smear' => $data['pap_smear'],
			'vtgl_mamografi' => $data['tgl_mamografi'],
			'valat_kontrasepsi_note' => $data['alat_kontrasepsi_note'],
			'vmasalah_reporoduksi_note' => $data['masalah_reporoduksi_note'],
			'vbicara_note' => $data['bicara_note'],
			'vbahasa_note' => $data['bahasa_note'],
			'vpenterjemah_note' => $data['penterjemah_note'],
			'vhambatan_belajar_note' => $data['hambatan_belajar_note'],
			'vcara_belajar_note' => $data['cara_belajar_note'],
			'vinformasi_note' => $data['informasi_note'],
			'vagama_note' => $data['agama_note'],
			'vungkapan_note' => $data['ungkapan_note'],
			'vpekerjaan_note' => $data['pekerjaan_note'],
			'vtinggal_bersama_note' => $data['tinggal_bersama_note'],
			'vdiet_note' => $data['diet_note'],
			'vrehab_medis_note' => $data['rehab_medis_note'],
			'vfarmasi_note' => $data['farmasi_note'],
			'vperawatan_luka_note' => $data['perawatan_luka_note'],
			'vmanajemen_nyeri_note' => $data['manajemen_nyeri_note'],
			'vlain2_note' => $data['lain2_note'],
			'vpap_smear_tgl' => $data['pap_smear_tgl'],
			'vmasalah_kep1' => $data['masalah_kep1'],
			'vmasalah_kep2' => $data['masalah_kep2'],
		));
		$this->tpl = &$tpl;

	} /*}}}*/
		function sub_pengkajian_rawat_inap_perawat_kajian_pasien_add_lama($base) /*{{{*/ {
		// if($_SESSION['userdata']->pid==1)$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		// $mode = $this->get_var('mode');
		$data_post = serialize($_POST);

		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		$data['data'] = $data_post;
		$sql ="SELECT * FROM kajian_patient_nurse WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu =$base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		$add_alkes = $this->get_var('add_alkes', array());
		if (count($add_alkes)) {
			$x = 0;
			$tanggal = $this->get_var('alkes_tanggal', array());
			$jenis = $this->get_var('alkes_jenis', array());
			$ket = $this->get_var('alkes_ket', array());
			foreach ($add_alkes as $row => $val) {
				$alkes['regpid'] = $regpid;
				$alkes['kpnid'] = $base->dbGetOne("SELECT currval('kajian_patient_nurse_kpnid_seq')");
				$alkes['tanggal'] = $tanggal[$x];
				$alkes['jenis'] = $jenis[$x];
				$alkes['ket'] = $ket[$x];
				if ($val == 'add') {
					$alkes['create_id'] = $_SESSION['userdata']->pid;
					$alkes['create_time'] = 'now()';
				}

				$alkes['modify_id'] = $_SESSION['userdata']->pid;
				$alkes['modify_time'] = 'now()';

				$sql ="SELECT * FROM kajian_patient_nurse_alkes WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli =$base->db->getInsertSQL($rs, $alkes);
				$ox = $base->dbQuery($sqli);
				$x++;
			}

		}

		$add_radiologi = $this->get_var('add_radiologi', array());
		if (count($add_radiologi)) {
			$x = 0;
			$bagian = $this->get_var('rad_bagian', array());
			$jenis_rad = $this->get_var('rad_jenis', array());
			$ket_rad = $this->get_var('rad_ket', array());
			$lembar = $this->get_var('rad_lembar', array());
			foreach ($add_radiologi as $row => $val) {
				$radiologi['regpid'] = $regpid;
				$radiologi['kpnid'] = $base->dbGetOne("SELECT currval('kajian_patient_nurse_kpnid_seq')");
				$radiologi['bagian'] = $bagian[$x];
				$radiologi['jenis'] = $jenis_rad[$x];
				$radiologi['lembar'] = $lembar[$x];
				$radiologi['ket'] = $ket_rad[$x];
				if ($val == 'add') {
					$radiologi['create_id'] = $_SESSION['userdata']->pid;
					$radiologi['create_time'] = 'now()';
				}

				$radiologi['modify_id'] = $_SESSION['userdata']->pid;
				$radiologi['modify_time'] = 'now()';

				$sql = "SELECT * FROM kajian_patient_nurse_radiologi WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli =$base->db->getInsertSQL($rs, $radiologi);
				$ox = $base->dbQuery($sqli);
				$x++;
			}

		}
		$add_obat = $this->get_var('add_obat', array());
		if (count($add_obat)) {
			$x = 0;
			$nama_obat = $this->get_var('obat_nama', array());
			$dosis = $this->get_var('obat_dosis', array());
			$jumlah = $this->get_var('obat_jumlah', array());
			$tanggal = $this->get_var('obat_terakhir', array());
			foreach ($add_obat as $row => $val) {
				$obat['regpid'] = $regpid;
				$obat['kpnid'] =$base->dbGetOne("SELECT currval('kajian_patient_nurse_kpnid_seq')");
				$obat['nama_obat'] = $nama_obat[$x];
				$obat['dosis'] = $dosis[$x];
				$obat['jumlah'] = $jumlah[$x];
				$obat['tgl_diberikan'] = $tanggal[$x];
				if ($val == 'add') {
					$obat['create_id'] = $_SESSION['userdata']->pid;
					$obat['create_time'] = 'now()';
				}

				$obat['modify_id'] = $_SESSION['userdata']->pid;
				$obat['modify_time'] = 'now()';

				$sql ="SELECT * FROM kajian_patient_nurse_obat WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $obat);
				$ox = $base->dbQuery($sqli);
				$x++;
			}

		}
		if ($base->db->debug || !$ok) {
		 	echo "<pre>";
			print_r($data);
		 	echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();
		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_pasien&pid=".$pid."&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_neonatus($base) /*{{{*/ {
		// $base->db->debug=true;
		$uid = $_SESSION['userdata']->is_dokter;
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_neonatus.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		if ($mode =='tampil') {
			$sqladd = " AND pnnid =".$this->get_var('pnnid')."";
		}
		$sql = "SELECT * FROM patient_nurse_neonatus WHERE regpid = $regpid $sqladd ORDER BY pnnid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		$data = unserialize($rs->fields['data']);
		$tpl->defineDynamicBlock('riwayat');
		$tpl->defineDynamicBlock('row');
		if ($rs->EOF) {
			$mode = "insert";
			$tpl->assign('riwayat', '');
		} else {
			$mode = "update";

			$sql_history = "SELECT * FROM patient_riwayat_persalinan a WHERE a.regpid=" . $rs->fields['regpid'] . " AND a.pnnid=" . $rs->fields['pnnid'];
			$rs_history = $base->dbQuery($sql_history);
			if ($rs_history->EOF) {
				$tpl->assign('riwayat', '');

			}
			$no = 0;
			while (!$rs_history->EOF) {
				$no++;
				$tpl->assignDynamic('riwayat', array(
					'VNO' => $no,
					'VPRPID' => $rs_history->fields['prpid'],
					'VBB' => $rs_history->fields['bb_lahir'],
					'CHKJENISKELAMIN' => ($rs_history->fields['jenis_kelamin'] == 'l') ? 'selected="selected"' : '',
					'CHKJENISPERSALINAN_1' => ($rs_history->fields['jenis_persalinan'] == '1') ? 'selected="selected"' : '',
					'CHKJENISPERSALINAN_2' => ($rs_history->fields['jenis_persalinan'] == '2') ? 'selected="selected"' : '',
					'CHKJENISPERSALINAN_3' => ($rs_history->fields['jenis_persalinan'] == '3') ? 'selected="selected"' : '',
					'CHKKOMLIKASIPERSALINAN1' => ($rs_history->fields['komplikasi'] == '1') ? 'selected="selected"' : '',
					'CHKKOMLIKASIPERSALINAN2' => ($rs_history->fields['komplikasi'] == '2') ? 'selected="selected"' : '',
					'CHKKOMLIKASIPERSALINAN3' => ($rs_history->fields['komplikasi'] == '3') ? 'selected="selected"' : '',
					'CHKKOMLIKASIPERSALINAN4' => ($rs_history->fields['komplikasi'] == '4') ? 'selected="selected"' : '',
					'CHKKONDISI1' => ($rs_history->fields['kondisi_saat_ini'] == '1') ? 'selected="selected"' : '',
					'CHKKONDISI2' => ($rs_history->fields['kondisi_saat_ini'] == '2') ? 'selected="selected"' : '',
					'CHKKONDISI3' => ($rs_history->fields['kondisi_saat_ini'] == '3') ? 'selected="selected"' : '',
					'vriwayat_imunisasi' => $rs_history->fields['riwayat_imunisasi'],
				));
			$tpl->parseConcatDynamic('riwayat');
			$rs_history->moveNext();
			}
		}
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM patient_nurse_neonatus WHERE regpid = $regpid ORDER BY pnnid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VPNNID' => $rss->fields['pnnid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}
		if (!empty($data['masalah_keperawatan'])) {
			$str_check = implode(',',$data['masalah_keperawatan']);
		}
		if (!empty($data['kebutuhan_edukasi'])) {
			$str_check2 = implode(',',$data['kebutuhan_edukasi']);
		}
		$tpl->assign(array(
			'VPID' => $pid,
			'str_check' => $str_check,
			'str_check2' => $str_check2,
			'UID' => $uid,
			'VREGPID' => $regpid,
			'VMODE'		=> $mode,
			'VPNNID'		=> $rs->fields['pnnid'],
			'vtgl_tiba' => $data['tgl_tiba'],
			'vjam_tiba' => $data['jam_tiba'],
			'vtgl_pengkajian' => $data['tgl_pengkajian'],
			'vjam_pengkajian' => $data['jam_pengkajian'],
			'CHKASALMASUK1' => ($data['asal_masuk'] == '1') ? 'selected="selected"' : ' ',
			'CHKASALMASUK2' => ($data['asal_masuk'] == '2') ? 'selected="selected"' : ' ',
			'CHKASALMASUK3' => ($data['asal_masuk'] == '3') ? 'selected="selected"' : ' ',
			'CHKASALPENGKAJIAN' => ($data['asal_pengkajian'] == '1') ? 'selected="selected"' : ' ',
			'vasal_pengkajian_note' => $data['asal_pengkajian_note'],
			'vdiagnosa_masuk' => $data['diagnosa_masuk'],
			'valasan_masuk' => $data['alasan_masuk'],
			'vriwayat_penyakit' => $data['riwayat_penyakit'],
			'vapgar_1menit' => $data['apgar_1menit'],
			'vapgar_5menit' => $data['apgar_5menit'],
			'vusia_gestasi' => $data['usia_gestasi'],
			'vberat_badan_lahir' => $data['berat_badan_lahir'],
			'vpanjang_badan_lahir' => $data['panjang_badan_lahir'],
			'vhamil_g' => $data['hamil_g'],
			'vhamil_p' => $data['hamil_p'],
			'vhamil_a' => $data['hamil_a'],
			'CHKANC' => ($data['perawatan_anc'] == '1') ? 'selected="selected"' : ' ',
			'CHKTEMPATANC1' => ($data['tempat_anc'] == '1') ? 'selected="selected"' : ' ',
			'CHKTEMPATANC2' => ($data['tempat_anc'] == '2') ? 'selected="selected"' : ' ',
			'CHKTEMPATANC3' => ($data['tempat_anc'] == '3') ? 'selected="selected"' : ' ',
			'vtempat_anc_note' => $data['tempat_anc_note'],
			'CHKJENIS_PERSALINAN1' => ($data['jenis_persalinan'] == '1') ? 'selected="selected"' : ' ',
			'CHKJENIS_PERSALINAN2' => ($data['jenis_persalinan'] == '2') ? 'selected="selected"' : ' ',
			'CHKWARNAKETUBAN1' => ($data['warna_ketuban'] == '1') ? 'selected="selected"' : ' ',
			'CHKWARNAKETUBAN2' => ($data['warna_ketuban'] == '2') ? 'selected="selected"' : ' ',
			'CHKKOMPLIKASI1' => ($data['komplikasi_kehamilan'] == '1') ? 'selected="selected"' : ' ',
			'CHKKOMPLIKASI2' => ($data['komplikasi_kehamilan'] == '2') ? 'selected="selected"' : ' ',
			'CHKKOMPLIKASI3' => ($data['komplikasi_kehamilan'] == '3') ? 'selected="selected"' : ' ',
			'CHKKOMPLIKASI4' => ($data['komplikasi_kehamilan'] == '4') ? 'selected="selected"' : ' ',
			'CHKKOMPLIKASI5' => ($data['komplikasi_kehamilan'] == '5') ? 'selected="selected"' : ' ',
			'vkomplikasi_note' => $data['komplikasi_note'],
			'vbb_lahir' => $data['bb_lahir'],
			'CHKJENISKELAMIN' => ($data['jenis_kelamin'] == 'p') ? 'selected="selected"' : ' ',
			'CHKJENISPERSALINAN_1' => ($data['jenis_persalinan_'] == '1') ? 'selected="selected"' : ' ',
			'CHKJENISPERSALINAN_2' => ($data['jenis_persalinan_'] == '2') ? 'selected="selected"' : ' ',
			'CHKJENISPERSALINAN_3' => ($data['jenis_persalinan_'] == '3') ? 'selected="selected"' : ' ',
			'CHKKOMLIKASIPERSALINAN1' => ($data['komplikasi_persalinan'] == '1') ? 'selected="selected"' : ' ',
			'CHKKOMLIKASIPERSALINAN2' => ($data['komplikasi_persalinan'] == '2') ? 'selected="selected"' : ' ',
			'CHKKOMLIKASIPERSALINAN3' => ($data['komplikasi_persalinan'] == '3') ? 'selected="selected"' : ' ',
			'CHKKOMLIKASIPERSALINAN4' => ($data['komplikasi_persalinan'] == '4') ? 'selected="selected"' : ' ',
			'CHKKONDISI1' => ($data['kondisi_saat_ini'] == '1') ? 'selected="selected"' : ' ',
			'CHKKONDISI2' => ($data['kondisi_saat_ini'] == '2') ? 'selected="selected"' : ' ',
			'CHKKONDISI3' => ($data['kondisi_saat_ini'] == '3') ? 'selected="selected"' : ' ',
			'vriwayat_imunisasi' => $data['riwayat_imunisasi'],
			'CHKRIWAYATALERGI1' => ($data['riwayat_alergi'] == '1') ? 'selected="selected"' : ' ',
			'CHKRIWAYATALERGI2' => ($data['riwayat_alergi'] == '2') ? 'selected="selected"' : ' ',
			'CHKRIWAYATALERGI3' => ($data['riwayat_alergi'] == '3') ? 'selected="selected"' : ' ',
			'vriwayat_alergi_note' => $data['riwayat_alergi_note'],
			'CHKREAKSIALERGI' => ($data['reaksi_alergi'] == 'f') ? 'selected="selected"' : ' ',
			'vreaksi_alergi_note' => $data['reaksi_alergi_note'],
			'CHKKETERLIBATAN' => ($data['keterlibatan_ortu'] == 'f') ? 'selected="selected"' : ' ',
			'CHKBERKUNJUNG' => ($data['berkunjung'] == 'f') ? 'selected="selected"' : ' ',
			'CHKKONTAKMATA' => ($data['kontak_mata'] == 'f') ? 'selected="selected"' : ' ',
			'CHKMENYENTUH' => ($data['menyentuh'] == 'f') ? 'selected="selected"' : ' ',
			'CHKPMK' => ($data['pmk'] == 'f') ? 'selected="selected"' : ' ',
			'CHKBERBICARA' => ($data['berbicara'] == 'f') ? 'selected="selected"' : ' ',
			'CHKMENGGENDONG' => ($data['menggendong'] == 'f') ? 'selected="selected"' : ' ',
			'vpanjang_badan' => $data['panjang_badan'],
			'vberat_badan' => $data['berat_badan'],
			'CHKWARNAKULIT1' => ($data['warna_kulit'] == '1') ? 'selected="selected"' : ' ',
			'CHKWARNAKULIT2' => ($data['warna_kulit'] == '2') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS1' => ($data['sianosis'] == '1') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS2' => ($data['sianosis'] == '2') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS3' => ($data['sianosis'] == '3') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS4' => ($data['sianosis'] == '4') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS5' => ($data['sianosis'] == '5') ? 'selected="selected"' : ' ',
			'CHKKEMERAHAN' => ($data['kemerahan'] == '1') ? 'selected="selected"' : ' ',
			'CHKTANDALAHIR' => ($data['tanda_lahir'] == '1') ? 'selected="selected"' : ' ',
			'vtanda_lahir_note' => $data['tanda_lahir_note'],
			'CHKTURGOR1' => ($data['turgor_kulit'] == '1') ? 'selected="selected"' : ' ',
			'CHKTURGOR2' => ($data['turgor_kulit'] == '2') ? 'selected="selected"' : ' ',
			'vsuhu_kulit' => $data['suhu_kulit'],
			'CHKUSIAGENETASI1' => ($data['usia_genetasi'] == '1') ? 'selected="selected"' : ' ',
			'CHKUSIAGENETASI2' => ($data['usia_genetasi'] == '2') ? 'selected="selected"' : ' ',
			'CHKUSIAGENETASI3' => ($data['usia_genetasi'] == '3') ? 'selected="selected"' : ' ',
			'CHKSTATUSMENTAL1' => ($data['status_mental'] == '1') ? 'selected="selected"' : ' ',
			'CHKSTATUSMENTAL2' => ($data['status_mental'] == '2') ? 'selected="selected"' : ' ',
			'CHKSTATUSMENTAL3' => ($data['status_mental'] == '3') ? 'selected="selected"' : ' ',
			'CHKSTATUSMENTAL4' => ($data['status_mental'] == '4') ? 'selected="selected"' : ' ',
			'CHKMOBILISASI1' => ($data['mobilisasi'] == '1') ? 'selected="selected"' : ' ',
			'CHKMOBILISASI2' => ($data['mobilisasi'] == '2') ? 'selected="selected"' : ' ',
			'CHKMOBILISASI3' => ($data['mobilisasi'] == '3') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS1' => ($data['aktivitas_'] == '1') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS2' => ($data['aktivitas_'] == '2') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS3' => ($data['aktivitas_'] == '3') ? 'selected="selected"' : ' ',
			'CHKNUTRISI1' => ($data['nutrisi'] == '1') ? 'selected="selected"' : ' ',
			'CHKNUTRISI2' => ($data['nutrisi'] == '2') ? 'selected="selected"' : ' ',
			'CHKNUTRISI3' => ($data['nutrisi'] == '3') ? 'selected="selected"' : ' ',
			'CHKKELEMBABAN1' => ($data['kelembaban'] == '1') ? 'selected="selected"' : ' ',
			'CHKKELEMBABAN2' => ($data['kelembaban'] == '2') ? 'selected="selected"' : ' ',
			'CHKKELEMBABAN3' => ($data['kelembaban'] == '3') ? 'selected="selected"' : ' ',
			'vlingkar_kepala' => $data['lingkar_kepala'],
			'CHKFONTANEL1' => ($data['fontanel'] == '1') ? 'selected="selected"' : ' ',
			'CHKFONTANEL2' => ($data['fontanel'] == '2') ? 'selected="selected"' : ' ',
			'CHKFONTANEL3' => ($data['fontanel'] == '3') ? 'selected="selected"' : ' ',
			'CHKFONTANEL4' => ($data['fontanel'] == '4') ? 'selected="selected"' : ' ',
			'CHKSUTURA1' => ($data['sutura'] == '1') ? 'selected="selected"' : ' ',
			'CHKSUTURA2' => ($data['sutura'] == '2') ? 'selected="selected"' : ' ',
			'CHKSUTURA3' => ($data['sutura'] == '3') ? 'selected="selected"' : ' ',
			'CHKGAMBARAN_WAJAH' => ($data['gambaran_wajah'] == '1') ? 'selected="selected"' : ' ',
			'CHKCAPUT' => ($data['caput'] == '1') ? 'selected="selected"' : ' ',
			'CHKCEPHA' => ($data['cephalhematom'] == '1') ? 'selected="selected"' : ' ',
			'CHKTELINGA' => ($data['telinga'] == '1') ? 'selected="selected"' : ' ',
			'vtelinga_note' => $data['telinga_note'],
			'CHKHIDUNG1' => ($data['hidung'] == '1') ? 'selected="selected"' : ' ',
			'CHKHIDUNG2' => ($data['hidung'] == '2') ? 'selected="selected"' : ' ',
			'CHKHIDUNG3' => ($data['hidung'] == '3') ? 'selected="selected"' : ' ',
			'vhidung_note' => $data['hidung_note'],
			'vfrekuensi' => $data['frekuensi'],
			'CHKMATA1' => ($data['mata'] == '1') ? 'selected="selected"' : ' ',
			'CHKMATA2' => ($data['mata'] == '2') ? 'selected="selected"' : ' ',
			'CHKSKLERA' => ($data['sklera'] == '1') ? 'selected="selected"' : ' ',
			'CHKMULUT' => ($data['mulut'] == '1') ? 'selected="selected"' : ' ',
			'CHKMUKOSA' => ($data['mukosa'] == '1') ? 'selected="selected"' : ' ',
			'CHKBENTUK' => ($data['bentuk'] == '1') ? 'selected="selected"' : ' ',
			'CHKSUARANAFAS1' => ($data['suara_nafas'] == '1') ? 'selected="selected"' : ' ',
			'CHKSUARANAFAS2' => ($data['suara_nafas'] == '2') ? 'selected="selected"' : ' ',
			'CHKSUARANAFAS3' => ($data['suara_nafas'] == '3') ? 'selected="selected"' : ' ',
			'CHKSUARANAFAS4' => ($data['suara_nafas'] == '4') ? 'selected="selected"' : ' ',
			'CHKRESPIRASI1' => ($data['respirasi'] == '1') ? 'selected="selected"' : ' ',
			'CHKRESPIRASI2' => ($data['respirasi'] == '2') ? 'selected="selected"' : ' ',
			'CHKRESPIRASI_' => ($data['respirasi_'] == '1') ? 'selected="selected"' : ' ',
			'vrespirasi_note' => $data['respirasi_note'],
			'CHKFREKUENSINAFAS1' => ($data['frekuensi_nafas'] == '1') ? 'selected="selected"' : ' ',
			'CHKFREKUENSINAFAS1' => ($data['frekuensi_nafas'] == '2') ? 'selected="selected"' : ' ',
			'CHKRETRAKSI1' => ($data['retraksi'] == '1') ? 'selected="selected"' : ' ',
			'CHKRETRAKSI2' => ($data['retraksi'] == '2') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS_1' => ($data['sianosis_'] == '1') ? 'selected="selected"' : ' ',
			'CHKSIANOSIS_2' => ($data['sianosis_'] == '2') ? 'selected="selected"' : ' ',
			'CHKUDARA1' => ($data['udara'] == '1') ? 'selected="selected"' : ' ',
			'CHKUDARA2' => ($data['udara'] == '2') ? 'selected="selected"' : ' ',
			'CHKMERINTIH1' => ($data['merintih'] == '1') ? 'selected="selected"' : ' ',
			'CHKMERINTIH2' => ($data['merintih'] == '2') ? 'selected="selected"' : ' ',
			'vwaktu_pengisian_caliper' => $data['waktu_pengisian_caliper'],
			'vfrekuensi_jantung' => $data['frekuensi_jantung'],
			'CHKDENYUT1' => ($data['denyut_nadi'] == '1') ? 'selected="selected"' : ' ',
			'CHKDENYUT2' => ($data['denyut_nadi'] == '2') ? 'selected="selected"' : ' ',
			'CHKDENYUT3' => ($data['denyut_nadi'] == '3') ? 'selected="selected"' : ' ',
			'CHKLINGKARPERUT1' => ($data['lingkar_perut'] == '1') ? 'selected="selected"' : ' ',
			'CHKLINGKARPERUT2' => ($data['lingkar_perut'] == '2') ? 'selected="selected"' : ' ',
			'CHKLINGKARPERUT3' => ($data['lingkar_perut'] == '4') ? 'selected="selected"' : ' ',
			'CHKLINGKARPERUT4' => ($data['lingkar_perut'] == '4') ? 'selected="selected"' : ' ',
			'CHKTALIPUSAT1' => ($data['tali_pusat'] == '1') ? 'selected="selected"' : ' ',
			'CHKTALIPUSAT2' => ($data['tali_pusat'] == '2') ? 'selected="selected"' : ' ',
			'CHKTALIPUSAT3' => ($data['tali_pusat'] == '3') ? 'selected="selected"' : ' ',
			'vtali_pusat_note' => $data['tali_pusat_note'],
			'CHKGENETALIAPR' => ($data['genetalia_pr'] == '1') ? 'selected="selected"' : ' ',
			'vgenitalia_pr_note' => $data['genitalia_pr_note'],
			'CHKGENETALIALK' => ($data['genetalia_lk'] == '1') ? 'selected="selected"' : ' ',
			'vgenitalia_lk_note' => $data['genitalia_lk_note'],
			'vmekonium' => $data['mekonium'],
			'CHKEKSTREMB' => ($data['ekstremitas_bawah'] == '1') ? 'selected="selected"' : ' ',
			'vekstremitas_bawah_note' => $data['ekstremitas_bawah_note'],
			'CHKEKSTREMA' => ($data['ekstremitas_atas'] == '1') ? 'selected="selected"' : ' ',
			'vekstremitas_atas_note' => $data['ekstremitas_atas_note'],
			'CHKGERAKAN1' => ($data['gerakan'] == '1') ? 'selected="selected"' : ' ',
			'CHKGERAKAN2' => ($data['gerakan'] == '2') ? 'selected="selected"' : ' ',
			'CHKKELAINANTULANG' => ($data['kelainan_tulang'] == 'f') ? 'selected="selected"' : ' ',
			'vkelainan_tulang_note' => $data['kelainan_tulang_note'],
			'CHKTULANG' => ($data['tulang_belakang'] == '1') ? 'selected="selected"' : ' ',
			'vtulang_belakang_note' => $data['tulang_belakang_note'],
			'CHKMORO' => ($data['moro'] == '1') ? 'selected="selected"' : ' ',
			'CHKMENGHISAP' => ($data['mengisap'] == '1') ? 'selected="selected"' : ' ',
			'CHKTONIC' => ($data['babinski'] == '0') ? 'selected="selected"' : ' ',
			'CHKROOTING' => ($data['rooting'] == '1') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS1' => ($data['aktivitas'] == '1') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS2' => ($data['aktivitas'] == '2') ? 'selected="selected"' : ' ',
			'CHKAKTIVITAS3' => ($data['aktivitas'] == '3') ? 'selected="selected"' : ' ',
			'CHKMENANGIS1' => ($data['menangis'] == '1') ? 'selected="selected"' : ' ',
			'CHKMENANGIS2' => ($data['menangis'] == '2') ? 'selected="selected"' : ' ',
			'CHKMENANGIS3' => ($data['menangis'] == '3') ? 'selected="selected"' : ' ',
			'CHKPOSTUR' => ($data['postur'] == '1') ? 'selected="selected"' : ' ',
			'CHKPOLATIDUR' => ($data['pola_tidur'] == '0') ? 'selected="selected"' : ' ',
			'CHKEKSPRESI' => ($data['ekspresi'] == '1') ? 'selected="selected"' : ' ',
			'CHKTANGISAN' => ($data['tangisan'] == '0') ? 'selected="selected"' : ' ',
			'CHKWARNA' => ($data['warna'] == '0') ? 'selected="selected"' : ' ',
			'CHKRESPIRASI' => ($data['respirasi_'] == '1') ? 'selected="selected"' : ' ',
			'CHKDENYUT' => ($data['denyut_jantung'] == '1') ? 'selected="selected"' : ' ',
			'CHKSATURASI' => ($data['saturasi'] == '0') ? 'selected="selected"' : ' ',
			'CHKTEKANANDARAH' => ($data['tekanan_darah'] == '0') ? 'selected="selected"' : ' ',
			'CHKPERSEPSI' => ($data['persepsi_perawat'] == '0') ? 'selected="selected"' : ' ',
			'vkebutuhan_edukasi_note' => $data['kebutuhan_edukasi_note'],
			'CHKTINGGAL' => ($data['tinggal_dengan'] == '1') ? 'selected="selected"' : ' ',
			'vpasien_tinggal_note' => $data['pasien_tinggal_note'],
			'CHKMEROKOK' => ($data['keluarga_merokok'] == 't') ? 'selected="selected"' : ' ',
			'vkeluarga_perokok' => $data['keluarga_perokok'],
			'CHKKONDISIRUMAHA' => ($data['kondisi_rumah_air'] == '1') ? 'selected="selected"' : ' ',
			'CHKKONDISIRUMAHL' => ($data['kondisi_rumah_lingkungan'] == '1') ? 'selected="selected"' : ' ',
			'CHKALATBANTU1' => ($data['alat_bantu'] == '1') ? 'selected="selected"' : ' ',
			'CHKALATBANTU2' => ($data['alat_bantu'] == '2') ? 'selected="selected"' : ' ',
			'valat_bantu_note' => $data['alat_bantu_note'],
			'CHKKOMUNITAS' => ($data['rujukan_komunitas'] == 't') ? 'selected="selected"' : ' ',
			'vrujukan_komunitas_note' => $data['rujukan_komunitas_note'],
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : '',

		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_neonatus_add($base) /*{{{*/ {
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		// $mode = $this->get_var('mode');
		$data_post = serialize($_POST);
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		echo $data['respirasi_'];
		$data['data'] = $data_post;
		$sql = "SELECT * FROM patient_nurse_neonatus WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		$add_history = $this->get_var('add_riwayat_persalinan', array());
		if (count($add_history)) {
			$x = 0;
			$bb_lahir = $this->get_var('bb_lahir', array());
			print_r($bb_lahir);
			$jenis_kelamin = $this->get_var('jenis_kelamin', array());
			$jenis_persalinan = $this->get_var('jenis_persalinan_', array());
			$komplikasi = $this->get_var('komplikasi_persalinan', array());
			$kondisi = $this->get_var('kondisi_saat_ini', array());
			$imunisasi = $this->get_var('riwayat_imunisasi', array());
			foreach ($add_history as $row => $val) {
				$history['regpid'] = $regpid;
				$history['pnnid'] =$base->dbGetOne("SELECT currval('patient_nurse_neonatus_pnnid_seq')");
				$history['bb_lahir'] = $bb_lahir[$x];
				$history['jenis_kelamin'] = $jenis_kelamin[$x];
				$history['jenis_persalinan'] = $jenis_persalinan[$x];
				$history['komplikasi'] = $komplikasi[$x];
				$history['kondisi_saat_ini'] = $kondisi[$x];
				$history['riwayat_imunisasi'] = $imunisasi[$x];
				if ($val == 'add') {
					$history['create_id'] = $_SESSION['userdata']->pid;
					$history['create_time'] = 'now()';
				}

				$history['modify_id'] = $_SESSION['userdata']->pid;
				$history['modify_time'] = 'now()';

				$sql ="SELECT * FROM patient_riwayat_persalinan WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli =$base->db->getInsertSQL($rs, $history);
				$ox = $base->dbQuery($sqli);
				$x++;
			}

		}
		
		if ($base->db->debug || !$ok) {
		 	echo "<pre>";
			print_r($data);
		 	echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_neonatus&pid=".$pid."&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_anak($base) /*{{{*/ {
		// $base->db->debug = true;
		$uid = $_SESSION['userdata']->is_dokter;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_anak.html');
		$tpl->defineDynamicBlock('row');
		if ($mode =='tampil') {
			$sqladd = " AND pnaid =".$this->get_var('pnaid')."";
		}
		$sql = "SELECT * from patient_nurse_anak where regpid = $regpid $sqladd ORDER BY pnaid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
		} else {
			$mode = "update";
		}
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM patient_nurse_anak WHERE regpid = $regpid ORDER BY pnaid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VPNAID' => $rss->fields['pnaid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}
		for ($i=1; $i <=6; $i++) { 
			$tpl->assign(array(
				'CHKBCG'.$i => ($rs->fields['bcg'] == $i) ? 'checked="checked"' : '',
				'CHKHEPA_B'.$i => ($rs->fields['hepatitis_b'] == $i) ? 'checked="checked"' : '',
				'CHKDPT'.$i => ($rs->fields['dpt'] == $i) ? 'checked="checked"' : '',
				'CHKPOLIO'.$i => ($rs->fields['polio'] == $i) ? 'checked="checked"' : '',
				'CHKCAMPAK'.$i => ($rs->fields['campak'] == $i) ? 'checked="checked"' : '',
				'CHKHIB'.$i => ($rs->fields['hib'] == $i) ? 'checked="checked"' : '',
				'CHKMMR'.$i => ($rs->fields['mmr'] == $i) ? 'checked="checked"' : '',
				'CHKTYPHOID'.$i => ($rs->fields['typhoid'] == $i) ? 'checked="checked"' : '',
				'CHKHEPA_A'.$i => ($rs->fields['hepatitis_a'] == $i) ? 'checked="checked"' : '',
				'CHKCACAR'.$i => ($rs->fields['cacar_air'] == $i) ? 'checked="checked"' : '',
			));
		}
		$tpl->assign(array(
			'UID' => $uid,
			'VREGPID' => $regpid,
			'VPID' => $pid,
			'VMODE'		=> $mode,
			'CHKPRANATAL1'		=> ($rs->fields['riwayat_pranatal'] == 'Ibu Pernah Sakit') ? 'selected="selected"' : '',
			'CHKPRANATAL2'		=> ($rs->fields['riwayat_pranatal'] == 'Ibu Muntah Berlebihan') ? 'selected="selected"' : '',
			'CHKPENDARAHAN'		=> ($rs->fields['pendarahan'] == '1') ? 'selected="selected"' : '',
			'CHKKETERGANTUNGAN1'=> ($rs->fields['riwayat_ketergantungan'] == 'Obat') ? 'selected="selected"' : '',
			'CHKKETERGANTUNGAN2'=> ($rs->fields['riwayat_ketergantungan'] == 'Jamu') ? 'selected="selected"' : '',
			'CHKKETERGANTUNGAN3'=> ($rs->fields['riwayat_ketergantungan'] == 'Alkohol') ? 'selected="selected"' : '',
			'CHKKETERGANTUNGAN4'=> ($rs->fields['riwayat_ketergantungan'] == 'Merokok') ? 'selected="selected"' : '',
			'CHKDITOLONG1'=> ($rs->fields['ditolong_oleh'] == 'Dokter') ? 'selected="selected"' : '',
			'CHKDITOLONG2'=> ($rs->fields['ditolong_oleh'] == 'Bidan') ? 'selected="selected"' : '',
			'CHKDITOLONG3'=> ($rs->fields['ditolong_oleh'] == 'Dukun') ? 'selected="selected"' : '',
			'CHKUSIA1'=> ($rs->fields['usia_kandungan'] == 'Cukup Bulan') ? 'selected="selected"' : '',
			'CHKUSIA2'=> ($rs->fields['usia_kandungan'] == 'Kurang Bulan') ? 'selected="selected"' : '',
			'CHKUSIA3'=> ($rs->fields['usia_kandungan'] == 'Lewat Bulan') ? 'selected="selected"' : '',
			'CHKMETODE1'=> ($rs->fields['metode_persalinan'] == 'Spontan') ? 'selected="selected"' : '',
			'CHKMETODE2'=> ($rs->fields['metode_persalinan'] == 'Sectio Cesaria') ? 'selected="selected"' : '',
			'CHKMETODE3'=> ($rs->fields['metode_persalinan'] == 'Alat Bantu') ? 'selected="selected"' : '',
			'CHKKELAINAN'=> ($rs->fields['kelainan_bawaan'] == '1') ? 'selected="selected"' : '',
			'CHKTRAUMA'=> ($rs->fields['trauma_kelahiran'] == '1') ? 'selected="selected"' : '',
			'CHKKEBIASAAN1'=> ($rs->fields['kebiasaan'] == 'Menggigit Kuku') ? 'selected="selected"' : '',
			'CHKKEBIASAAN2'=> ($rs->fields['kebiasaan'] == 'Menghisap Ibu Jari') ? 'selected="selected"' : '',
			'CHKKEBIASAAN3'=> ($rs->fields['kebiasaan'] == 'Pika (seperti : Guling / Selimut Pengaman )') ? 'selected="selected"' : '',
			'CHKKEBIASAAN4'=> ($rs->fields['kebiasaan'] == 'Ritual') ? 'selected="selected"' : '',
			'CHKWAJAH1'=> ($rs->fields['wajah'] == '1') ? 'selected="selected"' : '',
			'CHKWAJAH2'=> ($rs->fields['wajah'] == '2') ? 'selected="selected"' : '',
			'CHKKAKI1'=> ($rs->fields['kaki'] == '1') ? 'selected="selected"' : '',
			'CHKKAKI2'=> ($rs->fields['kaki'] == '2') ? 'selected="selected"' : '',
			'CHKAKTIVITAS1'=> ($rs->fields['aktivitas'] == '1') ? 'selected="selected"' : '',
			'CHKAKTIVITAS2'=> ($rs->fields['aktivitas'] == '2') ? 'selected="selected"' : '',
			'CHKMENANGIS1'=> ($rs->fields['menangis'] == '1') ? 'selected="selected"' : '',
			'CHKMENANGIS2'=> ($rs->fields['menangis'] == '2') ? 'selected="selected"' : '',
			'CHKBERSUARA1'=> ($rs->fields['bersuara'] == '1') ? 'selected="selected"' : '',
			'CHKBERSUARA2'=> ($rs->fields['bersuara'] == '2') ? 'selected="selected"' : '',
			'CHKUSIA1'=> ($rs->fields['usia'] == '4') ? 'selected="selected"' : '',
			'CHKUSIA2'=> ($rs->fields['usia'] == '3') ? 'selected="selected"' : '',
			'CHKUSIA3'=> ($rs->fields['usia'] == '2') ? 'selected="selected"' : '',
			'CHKUSIA4'=> ($rs->fields['usia'] == '1') ? 'selected="selected"' : '',
			'CHKLP'=> ($rs->fields['jenis_kelamin'] == '1') ? 'selected="selected"' : '',
			'CHKDIAGNOSIS1'=> ($rs->fields['diagnosis'] == '4') ? 'selected="selected"' : '',
			'CHKDIAGNOSIS2'=> ($rs->fields['diagnosis'] == '3') ? 'selected="selected"' : '',
			'CHKDIAGNOSIS3'=> ($rs->fields['diagnosis'] == '2') ? 'selected="selected"' : '',
			'CHKDIAGNOSIS4'=> ($rs->fields['diagnosis'] == '1') ? 'selected="selected"' : '',
			'CHKGANGGUAN1'=> ($rs->fields['gangguan_kognitif'] == '3') ? 'selected="selected"' : '',
			'CHKGANGGUAN2'=> ($rs->fields['gangguan_kognitif'] == '2') ? 'selected="selected"' : '',
			'CHKGANGGUAN3'=> ($rs->fields['gangguan_kognitif'] == '1') ? 'selected="selected"' : '',
			'CHKGANGGUAN3'=> ($rs->fields['gangguan_kognitif'] == '1') ? 'selected="selected"' : '',
			'CHFAKTOR1'=> ($rs->fields['faktor_lingkungan'] == '4') ? 'selected="selected"' : '',
			'CHFAKTOR2'=> ($rs->fields['faktor_lingkungan'] == '3') ? 'selected="selected"' : '',
			'CHFAKTOR3'=> ($rs->fields['faktor_lingkungan'] == '2') ? 'selected="selected"' : '',
			'CHFAKTOR4'=> ($rs->fields['faktor_lingkungan'] == '1') ? 'selected="selected"' : '',
			'CHKRESPON1'=> ($rs->fields['respon_pembedahan'] == '3') ? 'selected="selected"' : '',
			'CHKRESPON2'=> ($rs->fields['respon_pembedahan'] == '2') ? 'selected="selected"' : '',
			'CHKRESPON3'=> ($rs->fields['respon_pembedahan'] == '1') ? 'selected="selected"' : '',
			'CHKRESPONMEDIK1'=> ($rs->fields['respon_medika'] == '3') ? 'selected="selected"' : '',
			'CHKRESPONMEDIK2'=> ($rs->fields['respon_medika'] == '2') ? 'selected="selected"' : '',
			'CHKRESPONMEDIK3'=> ($rs->fields['respon_medika'] == '1') ? 'selected="selected"' : '',
			'vpendarahan_note'  => $rs->fields['pendarahan_note'],
			'vusia_kandungan_note'  => $rs->fields['usia_kandungan_note'],
			'valat_bantu_note'  => $rs->fields['alat_bantu_note'],
			'vantropometri_bb'  => $rs->fields['antropometri_bb'],
			'vantropometri_pb'  => $rs->fields['antropometri_pb'],
			'vkelainan_bawaan_note'  => $rs->fields['kelainan_bawaan_note'],
			'vasi' => $rs->fields['asi'],
			'vmakanan_padat' => $rs->fields['makanan_padat'],
			'vtengkurap' => $rs->fields['tengkurap'],
			'vmerangkak' => $rs->fields['merangkak'],
			'vberjalan' => $rs->fields['berjalan'],
			'vtumbuh_gigi' => $rs->fields['tumbuh_gigi'],
			'vsusu' => $rs->fields['susu'],
			'vmakanan_tambahan' => $rs->fields['makanan_tambahan'],
			'vduduk' => $rs->fields['duduk'],
			'vberdiri' => $rs->fields['berdiri'],
			'vmengoceh' => $rs->fields['mengoceh'],
			'vwajah' => $rs->fields['wajah'],
			'vkaki' => $rs->fields['kaki'],
			'vaktivitas' => $rs->fields['aktivitas'],
			'vmenangis' => $rs->fields['menangis'],
			'vbersuara' => $rs->fields['bersuara'],
			'vskor_nyeri' => $rs->fields['skor_nyeri'],
			'vusia' => $rs->fields['usia'],
			'vjenis_kelamin' => $rs->fields['jenis_kelamin'],
			'vdiagnosis' => $rs->fields['diagnosis'],
			'vgangguan_kognitif' => $rs->fields['gangguan_kognitif'],
			'vfaktor_lingkungan' => $rs->fields['faktor_lingkungan'],
			'vrespon_pembedahan' => $rs->fields['respon_pembedahan'],
			'vrespon_medika' => $rs->fields['respon_medika'],
			'vskor_jatuh' => $rs->fields['skor_jatuh'],
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : '',
		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_perawat_resiko_jatuh($base) /*{{{*/ {
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		if($this->get_var('print') == 1){$tpl = $base->_get_tpl('ranap_resiko_jatuh2_print.html');}
		else{$tpl = $base->_get_tpl('ranap_resiko_jatuh2.html');}
		if($this->get_var('print') != ''){
			$d = new dateparse;
			$sql_per = "SELECT a.*, b.*, AGE(a.date_birth) AS age from person a, regpatient b where a.pid = ".$this->get_var('pid')." and b.regpid = ".$regpid." ";
			$rs_per = $base->dbQuery($sql_per);
			 $search  = array('years', 'mons', 'days');
	        $replace = array('Tahun', 'Bulan', 'Hari');
	        $subject = $rs_per->fields['age'];
	        $umur    = str_replace($search, $replace, $subject);
			$nohp = $rs_per->fields['ph_code']."-".$rs_per->fields['ph_nr1']." / ".$rs_per->fields['mobile_nr1'];
			if($rs_per->fields['sex'] == 'm'){$jenkel = "Laki - laki";}
			else{$jenkel = "Perempuan";}
			
			$tpl->assign(array(
				'NAMAPAS'		=> $rs_per->fields['name_real'],
				'NORM'			=> $this->get_medical_record_id($rs_per->fields('pid')),
				'TGLLAHIR'		=> date_format(date_create($rs_per->fields['date_birth']),"d M Y")." / ".$umur,
				'TGLMASUK'		=> $d->dbtstamp2string($rs_per->fields['reg_date']),
				'TGLKELUAR'		=> $d->dbtstamp2string($rs_per->fields['discharge_date']),
			));
		}
		$tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5','row6','row7','row8','row9','row10','row11','row12',
			'row13','row14','row15','row16','row17','row18','row19','row20','row21','row22','row23','row24',
			'row25','row26','row27','row28','row29','row30','row31','row32','check1','check2',
			'check3','check4','check5','check6','check7','check8','check9','check10','check11',
			'check12','check13'));
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<select name="perawat_penilai[]"><option></option>';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
			if($oke!= 'tidak'){
				if($rs_nurse->fields['pid'] == $oke){$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
				else{$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			}
			else{$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nurse.="</select>";

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursepagi = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursepagi.="</select>";

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursesiang = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursesiang.="</select>";
		
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursemalam = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursemalam.="</select>";

		$tgl = date("d/m/Y");
		$tpl->assign(array(
			'CBNURSE'		=> $cb_nurse,
			'CBNURSEPAGI'		=> $cb_nursepagi,
			'CBNURSESIANG'		=> $cb_nursesiang,
			'CBNURSEMALAM'		=> $cb_nursemalam,
			'VPID'		=> $this->get_var('pid'),
			'VREGPID'	=> $this->get_var('regpid'),
			'VTGL'		=> date("d/m/Y"),
			'tambahan'	=> $base->dbGetOne("SELECT COUNT(a.*) from catatan_resiko_jatuh_pengkajian a where a.regpid = ".$regpid." and is_dewasa = 't'"),
		));

		//$tgl = date_format($this->get_var('tgl'),'d/m/Y');
		$sql = "SELECT * from catatan_resiko_jatuh_pengkajian where regpid = ".$regpid." and is_dewasa = 'true' order by crjid asc ";
		//echo $sql;
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
			
			$tpl->assign(array(
				'row1'			=> '', 'row2'			=> '', 'row3'			=> '', 'row4'			=> '',
				'row5'			=> '', 'row6'			=> '', 'row7'			=> '', 'row8'			=> '',
				'row9'			=> '', 'row10'			=> '', 'row11'			=> '', 'row12'			=> '',
				'row13'			=> '', 'row14'			=> '', 'row15'			=> '', 'row16'			=> '',
				'row17'			=> '', 'row18'			=> '', 'row19'			=> '', 'row20'			=> '',
				'row21'			=> '', 'row22'			=> '', 'row23'			=> '', 'row24'			=> '',
				'row25'			=> '', 'row26'			=> '', 'row27'			=> '', 'row28'			=> '',
				'row29'			=> '', 'row30'			=> '', 'row31'			=> '', 'row32'			=> '',
				'check1'		=> '',
				'check2'		=> '',
				'check3'		=> '',
				'check4'		=> '',
				'check5'		=> '',
				'check6'		=> '',
				'check7'		=> '',
				'check8'		=> '',
				'check9'		=> '',
				'check10'		=> '',
				'check11'		=> '',
				'check12'		=> '',
				'check13'		=> '',
			));
			$sql_nursef = "SELECT nama,pid FROM list_perawat ORDER BY nama";
			$rs_nursef = $base->dbQuery($sql_nursef);
			$tpl->assign(array(
				'CBNURSEFINAL'			=> $rs_nursef->getmenu2('perawat_final',$rs->fields['perawat_final'],true,false,0,'class="textbox"id="perawat_final"style="font-size:8pt;"'),
				'DISTTDPEN'				=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
				'diagnosa_pentablet'	=> $rs->fields['ttd_pentablet'],
				'SRC_IMAGE_TTD'			=> $rs->fields['ttd_pentablet'],
				'DISTTD'				=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
				'TTD_PRINT'				=> $rs->fields['ttd_pentablet'] == "" ? '<br /><br /><br /><br /><br />' : '<img width="200px" height="100px" id="image_ttd" src="'.$rs->fields['ttd_pentablet'].'" /><br />',
			));
		}else{
			$no=1;
			$sql_nursef = "SELECT nama,pid FROM list_perawat ORDER BY nama";
			$rs_nursef = $base->dbQuery($sql_nursef);
			$tpl->assign(array(
				'CBNURSEFINAL'			=> $rs_nursef->getmenu2('perawat_final',$rs->fields['perawat_final'],true,false,0,'class="textbox"id="perawat_final"style="font-size:8pt;"'),
				'CBNURSEFINALP'			=> $rs->fields['perawat_final'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_final']." ")) : "",
				'DISTTDPEN'				=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
				'diagnosa_pentablet'	=> $rs->fields['ttd_pentablet'],
				'SRC_IMAGE_TTD'			=> $rs->fields['ttd_pentablet'],
				'DISTTD'				=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
				'TTD_PRINT'				=> $rs->fields['ttd_pentablet'] == "" ? '<br /><br /><br /><br /><br />' : '<img width="200px" height="100px" id="image_ttd" src="'.$rs->fields['ttd_pentablet'].'" /><br />',
			));
			$rs_nurse = array();
			while(!$rs->EOF){
				
				$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nurse[$no] = $base->dbQuery($sql_nurse);
				$sql_nursepagi = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursepagi[$no] = $base->dbQuery($sql_nursepagi);
				$sql_nursesiang = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursesiang[$no] = $base->dbQuery($sql_nursesiang);
				$sql_nursemalam = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursemalam[$no] = $base->dbQuery($sql_nursemalam);
				$penilaian = explode(',',$rs->fields['penilaian']);
				$spagi = explode(',',$rs->fields['shift_pagi_rjatuh']);
				$ssiang = explode(',',$rs->fields['shift_siang_rjatuh']);
				$smalam = explode(',',$rs->fields['shift_malam_rjatuh']);
				//echo $penilaian[0];
				$sno=1;
				//echo"<hr>";
				$tpl->assignDynamic('row1',array(
					'vno' 					=> $no,
				));				
				$tpl->parseConcatDynamic('row1');
				
				$tpl->assignDynamic('row2',array(
					'tanggal_aktifitas'		=> date_format(date_create($rs->fields['tgl_aktifitas']),'d-m-Y'),
					'vno' 					=> $no,
					'valedit'				=> $rs->fields['crjid'],
				));
				$tpl->parseConcatDynamic('row2');
				
				$tpl->assignDynamic('row3',array(
					'vno' 					=> $no,
					'total'					=> $rs->fields['skor_penilaian'],
				));
				$tpl->parseConcatDynamic('row3');
				
				$tpl->assignDynamic('row4',array(
					'vno' 					=> $no,
					'CHKRT1'				=> $rs->fields['golongan_skor'] == 'rt' ? "checked" : "",
					'CHKRS1'				=> $rs->fields['golongan_skor'] == 'rs' ? "checked" : "",
					'CHKRR1'				=> $rs->fields['golongan_skor'] == 'rr' ? "checked" : "",
					'RT'				=> $rs->fields['golongan_skor'] == 'rt' ? "RT" : "",
					'RS'				=> $rs->fields['golongan_skor'] == 'rs' ? "RS" : "",
					'RR'				=> $rs->fields['golongan_skor'] == 'rr' ? "RR" : "",
				));
				$tpl->parseConcatDynamic('row4');
				
				$tpl->assignDynamic('row5',array(
					'vno' 					=> $no,
					'CHKRT2'				=> $rs->fields['golongan_skor_dokter'] == 'rt' ? "checked" : "",
					'CHKRS2'				=> $rs->fields['golongan_skor_dokter'] == 'rs' ? "checked" : "",
					'CHKRR2'				=> $rs->fields['golongan_skor_dokter'] == 'rr' ? "checked" : "",
					'RT'				=> $rs->fields['golongan_skor_dokter'] == 'rt' ? "RT" : "",
					'RS'				=> $rs->fields['golongan_skor_dokter'] == 'rs' ? "RS" : "",
					'RR'				=> $rs->fields['golongan_skor_dokter'] == 'rr' ? "RR" : "",
				));
				$tpl->parseConcatDynamic('row5');
				
				$tpl->assignDynamic('row6',array(
					'vno' 					=> $no,
					'CBNURSE1'				=> $rs_nurse[$no]->getmenu2('perawat_penilai['.($no - 1).']',$rs->fields['perawat_penilai'],true,false,0,'class="textbox" '),
					'NURSE1'				=> $rs->fields['perawat_penilai'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_penilai']." ")) : "",
				));
				$tpl->parseConcatDynamic('row6');

				$tpl->assignDynamic('row7',array(
					'vno' 					=> $no,
					'shift'				=> '<th>Pagi</th><th>Siang</th><th>Malam</th>',
				));
				$tpl->parseConcatDynamic('row7');
				
				$tpl->assignDynamic('check1',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[0] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[0] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check1');$sno++;
				$tpl->assignDynamic('check2',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[1] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[1] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check2');$sno++;
				
				$tpl->assignDynamic('check3',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[2] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[2] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check3');$sno++;
				
				$tpl->assignDynamic('check4',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[3] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[3] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check4');$sno++;
				
				$tpl->assignDynamic('check5',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[4] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[4] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check5');$sno++;
				
				$tpl->assignDynamic('check6',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[5] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[5] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check6');$sno++;
				
				$tpl->assignDynamic('check7',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[6] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[6] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check7');$sno++;
				
				$tpl->assignDynamic('check8',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[7] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[7] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check8');$sno++;
				
				$tpl->assignDynamic('check9',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[8] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[8] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check9');$sno++;

				$tpl->assignDynamic('row9',array(
					'vno' 					=> $no,
					'CBNURSEPAGI'				=> $rs_nursepagi[$no]->getmenu2('perawat_pagi['.($no - 1).']',$rs->fields['perawat_pagi'],true,false,0,'class="textbox" id="perawat_pagi_'.$no.'"'),
					'CBNURSESIANG'				=> $rs_nursesiang[$no]->getmenu2('perawat_siang['.($no - 1).']',$rs->fields['perawat_siang'],true,false,0,'class="textbox" id="perawat_siang_'.$no.'" '),
					'CBNURSEMALAM'				=> $rs_nursemalam[$no]->getmenu2('perawat_malam['.($no - 1).']',$rs->fields['perawat_malam'],true,false,0,'class="textbox" id="perawat_malam_'.$no.'" '),
					'NURSEPAGI'				=> $rs->fields['perawat_pagi'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_pagi']." ")) : "",
					'NURSESIANG'				=> $rs->fields['perawat_siang'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_siang']." ")) : "",
					'NURSEMALAM'				=> $rs->fields['perawat_malam'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_malam']." ")) : "",
				));
				$tpl->parseConcatDynamic('row9');
				
				$tpl->assignDynamic('check10',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[9] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[0] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check10');$sno++;
				
				$tpl->assignDynamic('check11',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[10] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[10] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check11');$sno++;
				
				$tpl->assignDynamic('check12',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[11] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[11] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check12');$sno++;
				
				$tpl->assignDynamic('check13',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[12] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[12] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check13');$sno++;

				$tpl->assignDynamic('row8',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $rs->fields["is_pagi"] == 't' ? "checked" : "",
					'CHKSIANG'				=> $rs->fields["is_siang"] == 't' ? "checked" : "",
					'CHKMALAM'				=> $rs->fields["is_malam"] == 't' ? "checked" : "",
					'CHKPAGIP'				=> $rs->fields["is_pagi"] == 't' ? "&#8730;" : "",
					'CHKSIANGP'				=> $rs->fields["is_siang"] == 't' ? "&#8730;" : "",
					'CHKMALAMP'				=> $rs->fields["is_malam"] == 't' ? "&#8730;" : "",
					'jam_pagi'				=> $rs->fields["jam_pagi"],
					'jam_siang'				=> $rs->fields["jam_siang"],
					'jam_malam'				=> $rs->fields["jam_malam"],
				));
				$tpl->parseConcatDynamic('row8');

				$tpl->assignDynamic('row10',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[0] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[0] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[0] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[0] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[0] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[0] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row10');$sno++;

				$tpl->assignDynamic('row11',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[1] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[1] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[1] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[1] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[1] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[1] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row11');$sno++;

				$tpl->assignDynamic('row12',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[2] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[2] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[2] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[2] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[2] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[2] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row12');$sno++;

				$tpl->assignDynamic('row13',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[3] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[3] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[3] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[3] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[3] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[3] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row13');$sno++;

				$tpl->assignDynamic('row14',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[4] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[4] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[4] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[4] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[4] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[4] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row14');$sno++;

				$tpl->assignDynamic('row15',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[5] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[5] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[5] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[5] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[5] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[5] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row15');$sno++;

				$tpl->assignDynamic('row16',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[6] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[6] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[6] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[6] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[6] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[6] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row16');$sno++;

				$tpl->assignDynamic('row17',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[7] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[7] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[7] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[7] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[7] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[7] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row17');$sno++;

				$tpl->assignDynamic('row18',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[8] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[8] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[8] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[8] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[8] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[8] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row18');$sno++;

				$tpl->assignDynamic('row19',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[9] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[9] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[9] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[9] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[9] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[9] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row19');$sno++;

				$tpl->assignDynamic('row20',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[10] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[10] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[10] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[10] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[10] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[10] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row20');$sno++;

				$tpl->assignDynamic('row21',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[11] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[11] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[11] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[11] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[11] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[11] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row21');$sno++;

				$tpl->assignDynamic('row22',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[12] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[12] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[12] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[12] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[12] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[12] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row22');$sno++;

				$tpl->assignDynamic('row23',array(
					'vno' 					=> $no,
					'dirow23' 				=> '<td align="center" style="vertical-align:middle;"></td><td align="center" style="vertical-align:middle;"></td><td align="center" style="vertical-align:middle;"></td>',
				));
				$tpl->parseConcatDynamic('row23');$sno++;

				$tpl->assignDynamic('row24',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[13] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[13] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[13] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[13] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[13] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[13] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row24');$sno++;

				$tpl->assignDynamic('row25',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[14] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[14] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[14] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[14] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[14] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[14] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row25');$sno++;

				$tpl->assignDynamic('row26',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[15] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[15] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[15] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[15] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[15] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[15] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row26');$sno++;

				$tpl->assignDynamic('row27',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[16] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[16] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[16] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[16] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[16] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[16] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row27');$sno++;

				$tpl->assignDynamic('row28',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[17] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[17] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[17] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[17] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[17] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[17] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row28');$sno++;

				$tpl->assignDynamic('row29',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[18] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[18] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[18] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[18] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[18] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[18] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row29');$sno++;

				$tpl->assignDynamic('row30',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[19] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[19] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[19] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[19] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[19] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[19] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row30');$sno++;

				$tpl->assignDynamic('row31',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[20] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[20] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[20] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[20] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[20] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[20] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row31');$sno++;

				$tpl->assignDynamic('row32',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[21] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[21] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[21] == 'on' ? "checked" : "",
					'CHKPAGIP' 				=> $spagi[21] == 'on' ? "&#8730;":"",
					'CHKSIANGP' 			=> $ssiang[21] == 'on' ? "&#8730;":"",
					'CHKMALAMP' 			=> $smalam[21] == 'on' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('row32');$sno++;
				$no++;
				$rs->moveNext();
			}
		}
		//echo $jum_cell;

		$this->tpl = &$tpl;
	} /*}}}*/

	function sub_pengkajian_rawat_inap_perawat_resiko_jatuh_anak($base) /*{{{*/ {
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		if($this->get_var('print') == 1){$tpl = $base->_get_tpl('ranap_resiko_jatuh_anak_print.html');}
		else{$tpl = $base->_get_tpl('ranap_resiko_jatuh_anak.html');}
		if($this->get_var('print') != ''){
			$d = new dateparse;
			$sql_per = "SELECT a.*, b.*, AGE(a.date_birth) AS age from person a, regpatient b where a.pid = ".$this->get_var('pid')." and b.regpid = ".$regpid." ";
			$rs_per = $base->dbQuery($sql_per);
			 $search  = array('years', 'mons', 'days');
	        $replace = array('Tahun', 'Bulan', 'Hari');
	        $subject = $rs_per->fields['age'];
	        $umur    = str_replace($search, $replace, $subject);
			$nohp = $rs_per->fields['ph_code']."-".$rs_per->fields['ph_nr1']." / ".$rs_per->fields['mobile_nr1'];
			if($rs_per->fields['sex'] == 'm'){$jenkel = "Laki - laki";}
			else{$jenkel = "Perempuan";}
			
			$tpl->assign(array(
				'NAMAPAS'		=> $rs_per->fields['name_real'],
				'NORM'			=> $this->get_medical_record_id($rs_per->fields('pid')),
				'TGLLAHIR'		=> date_format(date_create($rs_per->fields['date_birth']),"d M Y")." / ".$umur,
				'TGLMASUK'		=> $d->dbtstamp2string($rs_per->fields['reg_date']),
				'TGLKELUAR'		=> $d->dbtstamp2string($rs_per->fields['discharge_date']),
			));
		}
		$tpl->defineDynamicBlock(array('row1','row2','row3','row4','row5','row6','row7','row8','row9','row10','row11','row12',
			'row13','row14','row15','row16','row17','row18','row19','row20','row21','row22','row23','row24',
			'row25','row26','check1','check2',
			'check3','check4','check5','check6','check7','check8','check9','check10','check11',
			'check12','check13','check14','check15','check16','check17','check18','check19','check20',
			'check21','check22','check23'));
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<select name="perawat_penilai[]"><option></option>';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
			if($oke!= 'tidak'){
				if($rs_nurse->fields['pid'] == $oke){$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
				else{$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			}
			else{$cb_nurse.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nurse.="</select>";

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursepagi = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursepagi.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursepagi.="</select>";

		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursesiang = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursesiang.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursesiang.="</select>";
		
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);
		$cb_nursemalam = '';
		while(!$rs_nurse->EOF)
		{
			$user_login = $_SESSION['userdata']->pid;
			$sql_perawat_pen = "SELECT * from list_perawat where pid = ".$user_login." ";
			$rs_ppen = $base->dbQuery($sql_perawat_pen);
			if($rs_ppen->EOF){$oke='tidak';}
			else{$oke=$user_login;}
		if($oke!= 'tidak'){
			if($rs_nurse->fields['pid'] == $oke){$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'" selected>'.$rs_nurse->fields['nama'].'</option>';}
			else{$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
		}
		else{$cb_nursemalam.='<option value="'.$rs_nurse->fields['pid'].'">'.$rs_nurse->fields['nama'].'</option>';}
			$rs_nurse->moveNext();
		}
		$cb_nursemalam.="</select>";
		
		$tgl = date("d/m/Y");
		$tpl->assign(array(
			'CBNURSE'		=> $cb_nurse,
			'CBNURSEPAGI'		=> $cb_nursepagi,
			'CBNURSESIANG'		=> $cb_nursesiang,
			'CBNURSEMALAM'		=> $cb_nursemalam,
			'VPID'		=> $this->get_var('pid'),
			'VREGPID'	=> $this->get_var('regpid'),
			'VTGL'		=> date("d/m/Y"),
			'tambahan'	=> $base->dbGetOne("SELECT COUNT(a.*) from catatan_resiko_jatuh_pengkajian a where a.regpid = ".$regpid." and is_dewasa != 't'"),
		));

		//$tgl = date_format($this->get_var('tgl'),'d/m/Y');
		$sql = "SELECT * from catatan_resiko_jatuh_pengkajian where regpid = ".$regpid." and is_dewasa != 'true' order by crjid asc ";
		//echo $sql;
		$rs = $base->dbQuery($sql);
		if($rs->EOF){
			
			$tpl->assign(array(
				'row1'			=> '', 'row2'			=> '', 'row3'			=> '', 'row4'			=> '',
				'row5'			=> '', 'row6'			=> '', 'row7'			=> '', 'row8'			=> '',
				'row9'			=> '', 'row10'			=> '', 'row11'			=> '', 'row12'			=> '',
				'row13'			=> '', 'row14'			=> '', 'row15'			=> '', 'row16'			=> '',
				'row17'			=> '', 'row18'			=> '', 'row19'			=> '', 'row20'			=> '',
				'row21'			=> '', 'row22'			=> '', 'row23'			=> '', 'row24'			=> '',
				'row25'			=> '', 'row26'			=> '', 
				'check1'		=> '', 'check2'		=> '', 'check3'		=> '', 'check4'		=> '', 'check5'		=> '',
				'check6'		=> '', 'check7'		=> '', 'check8'		=> '', 'check9'		=> '',
				'check10'		=> '', 'check11'	=> '', 'check12'	=> '', 'check13'	=> '', 'check14'	=> '',
				'check15'	=> '', 'check16'	=> '', 'check17'	=> '', 'check18'	=> '', 'check19'	=> '',
				'check20'	=> '', 'check21'	=> '', 'check22'	=> '', 'check23'	=> '',
			));
			$sql_nursef = "SELECT nama,pid FROM list_perawat ORDER BY nama";
			$rs_nursef = $base->dbQuery($sql_nursef);
			$tpl->assign(array(
				'CBNURSEFINAL'			=> $rs_nursef->getmenu2('perawat_final',$rs->fields['perawat_final'],true,false,0,'class="textbox"id="perawat_final"style="font-size:8pt;"'),
				'DISTTDPEN'				=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
				'diagnosa_pentablet'	=> $rs->fields['ttd_pentablet'],
				'SRC_IMAGE_TTD'			=> $rs->fields['ttd_pentablet'],
				'DISTTD'				=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
				'TTD_PRINT'				=> $rs->fields['ttd_pentablet'] == "" ? '<br /><br /><br /><br /><br />' : '<img width="200px" height="100px" id="image_ttd" src="'.$rs->fields['ttd_pentablet'].'" /><br />',
			));
		}else{
			$no=1;
			$sql_nursef = "SELECT nama,pid FROM list_perawat ORDER BY nama";
			$rs_nursef = $base->dbQuery($sql_nursef);
			$tpl->assign(array(
				'CBNURSEFINAL'			=> $rs_nursef->getmenu2('perawat_final',$rs->fields['perawat_final'],true,false,0,'class="textbox"id="perawat_final"style="font-size:8pt;"'),
				'CBNURSEFINALP'			=> $rs->fields['perawat_final'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_final']." ")) : "",
				'DISTTDPEN'				=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
				'diagnosa_pentablet'	=> $rs->fields['ttd_pentablet'],
				'SRC_IMAGE_TTD'			=> $rs->fields['ttd_pentablet'],
				'DISTTD'				=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
				'TTD_PRINT'				=> $rs->fields['ttd_pentablet'] == "" ? '<br /><br /><br /><br /><br />' : '<img width="200px" height="100px" id="image_ttd" src="'.$rs->fields['ttd_pentablet'].'" /><br />',
			));
			$rs_nurse = array();
			while(!$rs->EOF){

				$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nurse[$no] = $base->dbQuery($sql_nurse);
				$sql_nursepagi = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursepagi[$no] = $base->dbQuery($sql_nursepagi);
				$sql_nursesiang = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursesiang[$no] = $base->dbQuery($sql_nursesiang);
				$sql_nursemalam = "SELECT nama,pid FROM list_perawat ORDER BY nama";
				$rs_nursemalam[$no] = $base->dbQuery($sql_nursemalam);
				$penilaian = explode(',',$rs->fields['penilaian']);
				$spagi = explode(',',$rs->fields['shift_pagi_rjatuh']);
				$ssiang = explode(',',$rs->fields['shift_siang_rjatuh']);
				$smalam = explode(',',$rs->fields['shift_malam_rjatuh']);
				//echo $penilaian[0];
				$sno=1;
				//echo"<hr>";
				$tpl->assignDynamic('row1',array(
					'vno' 					=> $no,
				));				
				$tpl->parseConcatDynamic('row1');
				
				$tpl->assignDynamic('row2',array(
					'tanggal_aktifitas'		=> date_format(date_create($rs->fields['tgl_aktifitas']),'d-m-Y'),
					'vno' 					=> $no,
					'valedit'				=> $rs->fields['crjid'],
				));
				$tpl->parseConcatDynamic('row2');
				
				$tpl->assignDynamic('row3',array(
					'vno' 					=> $no,
					'total'					=> $rs->fields['skor_penilaian'],
				));
				$tpl->parseConcatDynamic('row3');
				
				$tpl->assignDynamic('row4',array(
					'vno' 					=> $no,
					'CHKRT1'				=> $rs->fields['golongan_skor'] == 'rt' ? "checked" : "",
					'CHKRS1'				=> $rs->fields['golongan_skor'] == 'rs' ? "checked" : "",
					'CHKRR1'				=> $rs->fields['golongan_skor'] == 'rr' ? "checked" : "",
					'RT'				=> $rs->fields['golongan_skor'] == 'rt' ? "RT" : "",
					'RR'				=> $rs->fields['golongan_skor'] == 'rr' ? "RR" : "",
				));
				$tpl->parseConcatDynamic('row4');
				
				$tpl->assignDynamic('row5',array(
					'vno' 					=> $no,
					'CHKRT2'				=> $rs->fields['golongan_skor_dokter'] == 'rt' ? "checked" : "",
					'CHKRS2'				=> $rs->fields['golongan_skor_dokter'] == 'rs' ? "checked" : "",
					'CHKRR2'				=> $rs->fields['golongan_skor_dokter'] == 'rr' ? "checked" : "",
					'RT'				=> $rs->fields['golongan_skor'] == 'rt' ? "RT" : "",
					'RR'				=> $rs->fields['golongan_skor'] == 'rr' ? "RR" : "",
				));
				$tpl->parseConcatDynamic('row5');
				
				$tpl->assignDynamic('row6',array(
					'vno' 					=> $no,
					'CBNURSE1'				=> $rs_nurse[$no]->getmenu2('perawat_penilai['.($no - 1).']',$rs->fields['perawat_penilai'],true,false,0,'class="textbox" '),
					'NURSE1'				=> $rs->fields['perawat_penilai'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_penilai']." ")) : "",
				));
				$tpl->parseConcatDynamic('row6');

				$tpl->assignDynamic('row7',array(
					'vno' 					=> $no,
					'shift'				=> '<th>Pagi</th><th>Siang</th><th>Malam</th>',
				));
				$tpl->parseConcatDynamic('row7');
				
				$tpl->assignDynamic('check1',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[0] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[0] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check1');$sno++;
				$tpl->assignDynamic('check2',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[1] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[1] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check2');$sno++;
				
				$tpl->assignDynamic('check3',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[2] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[2] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check3');$sno++;
				
				$tpl->assignDynamic('check4',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[3] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[3] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check4');$sno++;
				
				$tpl->assignDynamic('check5',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[4] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[4] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check5');$sno++;
				
				$tpl->assignDynamic('check6',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[5] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[5] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check6');$sno++;
				
				$tpl->assignDynamic('check7',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[6] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[6] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check7');$sno++;
				
				$tpl->assignDynamic('check8',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[7] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[7] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check8');$sno++;
				
				$tpl->assignDynamic('check9',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[8] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[8] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check9');$sno++;

				$tpl->assignDynamic('row9',array(
					'vno' 					=> $no,
					'CBNURSEPAGI'				=> $rs_nursepagi[$no]->getmenu2('perawat_pagi['.($no - 1).']',$rs->fields['perawat_pagi'],true,false,0,'class="textbox" id="perawat_pagi_'.$no.'"'),
					'CBNURSESIANG'				=> $rs_nursesiang[$no]->getmenu2('perawat_siang['.($no - 1).']',$rs->fields['perawat_siang'],true,false,0,'class="textbox" id="perawat_siang_'.$no.'" '),
					'CBNURSEMALAM'				=> $rs_nursemalam[$no]->getmenu2('perawat_malam['.($no - 1).']',$rs->fields['perawat_malam'],true,false,0,'class="textbox" id="perawat_malam_'.$no.'" '),
					'NURSEPAGI'				=> $rs->fields['perawat_pagi'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_pagi']." ")) : "",
					'NURSESIANG'				=> $rs->fields['perawat_siang'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_siang']." ")) : "",
					'NURSEMALAM'				=> $rs->fields['perawat_malam'] != '' ? strtoupper($base->dbGetOne("SELECT nama from list_perawat where pid = ".$rs->fields['perawat_malam']." ")) : "",
				));
				$tpl->parseConcatDynamic('row9');
				
				$tpl->assignDynamic('check10',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[9] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[9] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check10');$sno++;
				
				$tpl->assignDynamic('check11',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[10] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[10] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check11');$sno++;
				
				$tpl->assignDynamic('check12',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[11] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[11] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check12');$sno++;
				
				$tpl->assignDynamic('check13',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[12] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[12] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check13');$sno++;

				$tpl->assignDynamic('check14',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[13] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[13] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check14');$sno++;

				$tpl->assignDynamic('check15',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[14] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[14] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check15');$sno++;

				$tpl->assignDynamic('check16',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[15] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[15] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check16');$sno++;

				$tpl->assignDynamic('check17',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[16] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[16] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check17');$sno++;

				$tpl->assignDynamic('check18',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[17] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[17] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check18');$sno++;

				$tpl->assignDynamic('check19',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[18] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[18] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check19');$sno++;

				$tpl->assignDynamic('check20',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[19] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[19] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check20');$sno++;

				$tpl->assignDynamic('check21',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[20] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[20] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check21');$sno++;

				$tpl->assignDynamic('check22',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[21] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[21] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check22');$sno++;

				$tpl->assignDynamic('check23',array(
					'vno' 					=> $no,
					'sno'					=> $sno,
					'CHKSKOR' 			=> $penilaian[22] == 't' ? "checked":"",
					'CHKSKORP' 			=> $penilaian[22] == 't' ? "&#8730;":"",
				));
				$tpl->parseConcatDynamic('check23');$sno++;

				$tpl->assignDynamic('row8',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $rs->fields["is_pagi"] == 't' ? "checked" : "",
					'CHKSIANG'				=> $rs->fields["is_siang"] == 't' ? "checked" : "",
					'CHKMALAM'				=> $rs->fields["is_malam"] == 't' ? "checked" : "",
					'CHKPAGIP'				=> $rs->fields["is_pagi"] == 't' ? "&#8730;" : "",
					'CHKSIANGP'				=> $rs->fields["is_siang"] == 't' ? "&#8730;" : "",
					'CHKMALAMP'				=> $rs->fields["is_malam"] == 't' ? "&#8730;" : "",
					'jam_pagi'				=> $rs->fields["jam_pagi"],
					'jam_siang'				=> $rs->fields["jam_siang"],
					'jam_malam'				=> $rs->fields["jam_malam"],
				));
				$tpl->parseConcatDynamic('row8');

				$tpl->assignDynamic('row10',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[0] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[0] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[0] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[0] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[0] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[0] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row10');$sno++;

				$tpl->assignDynamic('row11',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[1] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[1] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[1] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[1] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[1] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[1] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row11');$sno++;

				$tpl->assignDynamic('row12',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[2] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[2] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[2] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[2] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[2] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[2] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row12');$sno++;

				$tpl->assignDynamic('row13',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[3] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[3] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[3] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[3] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[3] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[3] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row13');$sno++;

				$tpl->assignDynamic('row14',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[4] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[4] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[4] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[4] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[4] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[4] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row14');$sno++;

				$tpl->assignDynamic('row15',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[5] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[5] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[5] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[5] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[5] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[5] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row15');$sno++;

				$tpl->assignDynamic('row16',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[6] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[6] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[6] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[6] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[6] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[6] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row16');$sno++;

				$tpl->assignDynamic('row17',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[7] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[7] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[7] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[7] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[7] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[7] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row17');$sno++;

				$tpl->assignDynamic('row18',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[8] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[8] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[8] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[8] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[8] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[8] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row18');$sno++;

				$tpl->assignDynamic('row19',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[9] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[9] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[9] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[9] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[9] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[9] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row19');$sno++;

				$tpl->assignDynamic('row20',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[10] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[10] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[10] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[10] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[10] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[10] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row20');$sno++;

				$tpl->assignDynamic('row21',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[11] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[11] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[11] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[11] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[11] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[11] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row21');$sno++;

				$tpl->assignDynamic('row22',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[12] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[12] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[12] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[12] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[12] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[12] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row22');$sno++;

				$tpl->assignDynamic('row23',array(
					'vno' 					=> $no,
					'dirow23' 				=> '<td align="center" style="vertical-align:middle;"></td><td align="center" style="vertical-align:middle;"></td><td align="center" style="vertical-align:middle;"></td>',
				));
				$tpl->parseConcatDynamic('row23');$sno++;

				$tpl->assignDynamic('row24',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[13] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[13] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[13] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[13] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[13] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[13] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row24');$sno++;

				$tpl->assignDynamic('row25',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[14] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[14] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[14] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[14] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[14] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[14] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row25');$sno++;

				$tpl->assignDynamic('row26',array(
					'vno' 					=> $no,
					'CHKPAGI'				=> $spagi[15] == 'on' ? "checked" : "",
					'CHKSIANG'				=> $ssiang[15] == 'on' ? "checked" : "",
					'CHKMALAM'				=> $smalam[15] == 'on' ? "checked" : "",
					'CHKPAGIP'				=> $spagi[15] == 'on' ? "&#8730;" : "",
					'CHKSIANGP'				=> $ssiang[15] == 'on' ? "&#8730;" : "",
					'CHKMALAMP'				=> $spagi[15] == 'on' ? "&#8730;" : "",
				));
				$tpl->parseConcatDynamic('row26');$sno++;

				
				$no++;
				$rs->moveNext();
			}
		}
		//echo $jum_cell;

		$this->tpl = &$tpl;
	} /*}}}*/

	function sub_pengkajian_rawat_inap_perawat_resiko_jatuh_old($base) /*{{{*/ {
		// if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$tpl = $base->_get_tpl('ranap_resiko_jatuh.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row_his');

		$sql = "SELECT * FROM catatan_resiko_jatuh WHERE regpid = $regpid ORDER BY crjid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			//menampilkan skor yang diinput di perawat kajian pasien
			$sql = "SELECT * FROM kajian_patient_nurse WHERE regpid = $regpid ORDER BY kpnid DESC LIMIT 1";
			$rs = $base->dbQuery($sql);
			$data = unserialize($rs->fields['data']);
			$tpl->assign(array(
				'CHKRJ' => ($data['riwayat_jatuh'] == '25') ? 'selected="selected"' : '',
				'CHKPENYAKITPENYERTA' => ($data['penyakit_penyerta'] == '15') ? 'selected="selected"' : '',
				'CHKALATBANTURJ1' => ($data['alat_bantu_rj'] == '10') ? 'selected="selected"' : '',
				'CHKALATBANTURJ2' => ($data['alat_bantu_rj'] == '30') ? 'selected="selected"' : '',
				'CHKPEMAKAIANINFUS' => ($data['pemakaian_infus'] == '20') ? 'selected="selected"' : '',
				'CHKCARABERJALAN1' => ($data['cara_berjalan'] == '10') ? 'selected="selected"' : '',
				'CHKCARABERJALAN2' => ($data['cara_berjalan'] == '20') ? 'selected="selected"' : '',
				'CHKSTATUSMENTALRJ' => ($data['status_mental'] == '15') ? 'selected="selected"' : '',
				'VMODE' => $mode,
				'VREGPID' => $regpid,
			));
		}else{
			if ($mode =='tampil') {
				if ($rs->fields['crjid'] != '') {
					$sqladd = " AND crjid =".$rs->fields['crjid']."";
				}
				if ($this->get_var('crjid') != ''){
					$sqladd = " AND crjid =".$this->get_var('crjid')."";
				
				}
			}
			$sql = "SELECT * FROM catatan_resiko_jatuh WHERE regpid = $regpid $sqladd ORDER BY crjid DESC LIMIT 1";
			$rs = $base->dbQuery($sql);
			$check_tindakan = unserialize($rs->fields['check_tindakan']);
			if (!empty($check_tindakan)) {
				$check_tindakan = implode(',',$check_tindakan);
			}
			$tpl->assign(array(
				'CHKRJ' => ($rs->fields['riwayat_jatuh'] == '25') ? 'selected="selected"' : '',
				'CHKPENYAKITPENYERTA' => ($rs->fields['penyakit_penyerta'] == '15') ? 'selected="selected"' : '',
				'CHKALATBANTURJ1' => ($rs->fields['alat_bantu'] == '10') ? 'selected="selected"' : '',
				'CHKALATBANTURJ2' => ($rs->fields['alat_bantu'] == '30') ? 'selected="selected"' : '',
				'CHKPEMAKAIANINFUS' => ($rs->fields['pemakaian_infus'] == '20') ? 'selected="selected"' : '',
				'CHKCARABERJALAN1' => ($rs->fields['cara_berjalan'] == '10') ? 'selected="selected"' : '',
				'CHKCARABERJALAN2' => ($rs->fields['cara_berjalan'] == '20') ? 'selected="selected"' : '',
				'CHKSTATUSMENTALRJ' => ($rs->fields['status_mental'] == '15') ? 'selected="selected"' : '',
				'VMODE' => $mode,
				'VREGPID' => $regpid,
				'VPID' => $pid,
				'VCRJID' => $rs->fields['crjid'],
				'CHKTINDAKAN' => $check_tindakan,
			));
		}
		//
		$sql = "SELECT * from tdk_resiko_jatuh";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			$no=0;
			while (!$rs->EOF) {
				$no++;
				$check = "<input type='checkbox' name='chk_tindakan[]' value='".$rs->fields['tindakan']."'>";
				$tpl->assignDynamic('row', array(
					'VNO' => $no,
					'VTRJID' => $rs->fields['trjid'],
					'VTINDAKAN' => $rs->fields['tindakan'],
					'VCHECK' => $check,
				));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			}
		}
		//menampilkan history
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM catatan_resiko_jatuh WHERE regpid = $regpid ORDER BY crjid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row_his','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row_his', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VCRJID' => $rss->fields['crjid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['create_id'].""),
				));
			$tpl->parseConcatDynamic('row_his');
			$rss->moveNext();
			}
		}
		$tpl->assign(array(
			'UID' 		=> $uid,
			'VREGPID' 	=> $regpid,
			'VPID' => $pid,
			'VMODE'		=> $mode,
			'Tindakan'	=> $base->getLang('Tindakan Pencegahan Resiko Jatuh'),
			'Skor'		=> $base->getLang('Skor'),
			'Simpan'	=> $base->getLang('Simpan'),
			'VJAM'		=> date('H:m', time()),
			'VTANGGAL'		=> date('d-m-Y'),
		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_add_resiko_jatuh($base) /*{{{*/ {
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('ranap_add_resiko_jatuh.html');
		$tpl->defineDynamicBlock('row');

		$sql = "SELECT * from tdk_resiko_jatuh";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			$no=0;
			while (!$rs->EOF) {
				$no++;
				$tpl->assignDynamic('row', array(
					'VNO' => $no,
					'VTRJID' => $rs->fields['trjid'],
					'VTINDAKAN' => $rs->fields['tindakan'],
					'VSKORNAME' => 'skor'.$no,
				));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			}
		}
		$tpl->assign(array(
			'UID' 		=> $uid,
			'VREGPID' 	=> $regpid,
			'VMODE'		=> $mode,
			'Tindakan'	=> $base->getLang('Tindakan'),
			'Skor'		=> $base->getLang('Skor'),
			'Simpan'	=> $base->getLang('Simpan'),
			'VJAM'		=> date('H:m', time()),
			'VTANGGAL'		=> date('d-m-Y'),
		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_act_resiko_jatuh2($base) /*{{{*/ 
	{
		// if($_SESSION['userdata']->pid==1)$base->db->debug = true;

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$jum_cell = $this->get_var("jum_cell");
		$jum_row = $this->get_var("jum_row");
		$tambahan = $this->get_var("tambahan");
		$perawat_id = $this->get_var('perawat_penilai',array());
		$perawat_pagi = $this->get_var('perawat_pagi',array());
		$perawat_siang = $this->get_var('perawat_siang',array());
		$perawat_malam = $this->get_var('perawat_malam',array());
		#echo $tambahan."asdlksadkl";
		for($x=1;$x<=$tambahan;$x++){
			$data['penilaian'] = "";
		$data['shift_pagi_rjatuh'] = "";
		$data['shift_siang_rjatuh'] = "";
		$data['shift_malam_rjatuh'] = "";
			if($this->get_var("pemicu_".$x) != "edit"){
				$data['create_time'] = "now()";
				$data['create_id'] = $_SESSION['userdata']->pid;
			}
			$data['regpid'] = $regpid;
			$data['modify_time'] = "now()";
			$data['modify_id'] = $_SESSION['userdata']->pid;
			$data['tgl_aktifitas'] = $this->get_var('tanggal_aktifitas_'.$x);
			if($this->get_var('dewasa') == 1){
				for($y=1;$y<=13;$y++){
					$data['penilaian'] .= $this->get_var('skor_'.$y.'_'.$x).",";
				}
			}else{
				for($y=1;$y<=23;$y++){
					$data['penilaian'] .= $this->get_var('skor_'.$y.'_'.$x).",";
				}
			}
			$data['skor_penilaian'] = $this->get_var('total_skor_'.$x);
			$data['golongan_skor'] = $this->get_var('golongan_skor_'.$x);
			$data['golongan_skor_dokter'] = $this->get_var('golongan_skor_dokter_'.$x);
			$data['perawat_penilai'] = $perawat_id[($x-1)];
			$data['is_dewasa'] = $this->get_var('dewasa') == 1 ? 't' : 'f';
			$data['is_pagi'] = $this->get_var('check_pagi_'.$x) == 't' ? 'true' : 'false';
			$data['is_siang'] = $this->get_var('check_siang_'.$x) == 't' ? 'true' : 'false';
			$data['is_malam'] = $this->get_var('check_malam_'.$x) == 't' ? 'true' : 'false';
			$data['jam_pagi'] = $this->get_var('jam_pagi_'.$x);
			$data['jam_siang'] = $this->get_var('jam_siang_'.$x);
			$data['jam_malam'] = $this->get_var('jam_malam_'.$x);
			$data['perawat_pagi'] = $perawat_pagi[($x-1)];
			$data['perawat_siang'] = $perawat_siang[($x-1)];
			$data['perawat_malam'] = $perawat_malam[($x-1)];
			$data['perawat_final'] = $this->get_var('perawat_final');
			$data['ttd_pentablet'] = $this->get_var('diagnosa_pentablet');
			
			if($this->get_var('dewasa') == 1){
				for($y=21;$y<=33;$y++){
					$data['shift_pagi_rjatuh'] .= $this->get_var('skor_pagi_'.$y.'_'.$x).",";
				}
				for($y=35;$y<=43;$y++){
					$data['shift_pagi_rjatuh'] .= $this->get_var('skor_pagi_'.$y.'_'.$x).",";
				}
				for($y=21;$y<=33;$y++){
					$data['shift_siang_rjatuh'] .= $this->get_var('skor_siang_'.$y.'_'.$x).",";
				}
				for($y=35;$y<=43;$y++){
					$data['shift_siang_rjatuh'] .= $this->get_var('skor_siang_'.$y.'_'.$x).",";
				}
				for($y=21;$y<=33;$y++){
					$data['shift_malam_rjatuh'] .= $this->get_var('skor_malam_'.$y.'_'.$x).",";
				}
				for($y=35;$y<=43;$y++){
					$data['shift_malam_rjatuh'] .= $this->get_var('skor_malam_'.$y.'_'.$x).",";
				}
			}else{
				for($y=31;$y<=43;$y++){
					$data['shift_pagi_rjatuh'] .= $this->get_var('skor_pagi_'.$y.'_'.$x).",";
				}
				for($y=45;$y<=47;$y++){
					$data['shift_pagi_rjatuh'] .= $this->get_var('skor_pagi_'.$y.'_'.$x).",";
				}
				for($y=31;$y<=43;$y++){
					$data['shift_siang_rjatuh'] .= $this->get_var('skor_siang_'.$y.'_'.$x).",";
				}
				for($y=45;$y<=47;$y++){
					$data['shift_siang_rjatuh'] .= $this->get_var('skor_siang_'.$y.'_'.$x).",";
				}
				for($y=31;$y<=43;$y++){
					$data['shift_malam_rjatuh'] .= $this->get_var('skor_malam_'.$y.'_'.$x).",";
				}
				for($y=45;$y<=47;$y++){
					$data['shift_malam_rjatuh'] .= $this->get_var('skor_malam_'.$y.'_'.$x).",";
				}
			}
			$addsql = "";
			if ( $this->get_var('dewasa') == 1 ) { $addsql .= " and is_dewasa = 't'"; }
			else { $addsql .= " and is_dewasa != 't'"; }
			#echo $perawat_id[($x-1)]."<hr>";

			if($this->get_var("pemicu_".$x) != "edit"){$sql = "SELECT * FROM catatan_resiko_jatuh_pengkajian WHERE 1=2";}
			else{$sql = "SELECT * FROM catatan_resiko_jatuh_pengkajian WHERE crjid= ".$this->get_var('valedit_'.$x)." $addsql";}
			
			$rs = $base->dbQuery($sql);
			$sqli = ($this->get_var("pemicu_".$x) != "edit") ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
			$ox = $base->dbQuery($sqli);

			#echo $sql;
			$mod = $this->get_var('mod');
			$pid = $this->get_var('pid');
			$regpid = $this->get_var('regpid');
			
		}
		if ( $this->get_var('dewasa') == 1 ){die("<script>window.location.replace('?mod=ranap_resiko_jatuh&mode=tampil&pid=".$pid."&regpid=".$regpid."')</script>");}
			else{die("<script>window.location.replace('?mod=ranap_resiko_jatuh_2&mode=tampil&pid=".$pid."&regpid=".$regpid."')</script>");}
	}/*}}}*/

	function sub_act_resiko_jatuh($base) /*{{{*/ {
		// if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$crjid = $this->get_var('crjid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();
		$check_tindakan = serialize($this->get_var('chk_tindakan'));

		$data['regpid'] = $regpid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['riwayat_jatuh'] = $this->get_var('riwayat_jatuh');
		$data['penyakit_penyerta'] = $this->get_var('penyakit_penyerta');
		$data['alat_bantu'] = $this->get_var('alat_bantu_rj');
		$data['pemakaian_infus'] = $this->get_var('pemakaian_infus');
		$data['pemakaian_infus'] = $this->get_var('pemakaian_infus');
		$data['cara_berjalan'] = $this->get_var('cara_berjalan');
		$data['status_mental'] = $this->get_var('status_mental');
		$data['score_total'] = $this->get_var('score_total');
		$data['check_tindakan'] = $check_tindakan;

		$sql ="SELECT * FROM catatan_resiko_jatuh WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();
		die("<script>window.location.replace('?mod=ranap_resiko_jatuh&crjid=".$crjid."&pid=".$pid."&regpid=" . $regpid . "&mode=tampil&".MYSID."');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_anak_add($base) /*{{{*/ {
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		// $mode = $this->get_var('mode');
		$base->db->beginTrans();
		$bcg = $this->get_var('check_bcg');
		$hepa_a = $this->get_var('check_hepatitis');
		$hepa_b = $this->get_var('check_hepatitis_b');
		$dpt = $this->get_var('check_dpt');
		$polio = $this->get_var('check_polio');
		$campak = $this->get_var('check_campak');
		$hib = $this->get_var('check_hib');
		$mmr = $this->get_var('check_mmr');
		$typhoid = $this->get_var('check_typhoid');
		$cacar = $this->get_var('check_cacar'); $check;

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		$data['riwayat_pranatal'] = $this->get_var('riwayat_pranatal');
		$data['riwayat_ketergantungan'] = $this->get_var('riwayat_ketergantungan');
		$data['pendarahan'] = $this->get_var('pendarahan');
		$data['pendarahan_note'] = $this->get_var('pendarahan_note');
		$data['ditolong_oleh'] = $this->get_var('ditolong_oleh');
		$data['metode_persalinan'] = $this->get_var('metode_persalinan');
		$data['alat_bantu_persalinan'] = $this->get_var('alat_bantu_persalinan');
		$data['kelainan_bawaan'] = $this->get_var('kelainan_bawaan');
		$data['kelainan_bawaan_note'] = $this->get_var('kelainan_bawaan_note');
		$data['usia_kandungan'] = $this->get_var('usia_kandungan');
		$data['usia_kandungan_note'] = $this->get_var('usia_kandungan_note');
		$data['antropometri_bb'] = $this->get_var('antropometri_bb');
		$data['antropometri_pb'] = $this->get_var('antropometri_pb');
		$data['trauma_kelahiran'] = $this->get_var('trauma_kelahiran');
		$data['asi'] = $this->get_var('tk_1');
		$data['makanan_padat'] = $this->get_var('tk_3');
		$data['tengkurap'] = $this->get_var('tk_5');
		$data['merangkak'] = $this->get_var('tk_7');
		$data['berjalan'] = $this->get_var('tk_9');
		$data['tumbuh_gigi'] = $this->get_var('tk_11');
		$data['susu'] = $this->get_var('tk_2');
		$data['makanan_tambahan'] = $this->get_var('tk_4');
		$data['duduk'] = $this->get_var('tk_6');
		$data['berdiri'] = $this->get_var('tk_8');
		$data['mengoceh'] = $this->get_var('tk_10');
		$data['bcg'] = $bcg;
		$data['hepatitis_b'] = $hepa_b;
		$data['dpt'] = $dpt;
		$data['polio'] = $polio;
		$data['campak'] = $campak;
		$data['hib'] = $hib;
		$data['mmr'] = $mmr;
		$data['typhoid'] = $typhoid;
		$data['hepatitis_a'] = $hepa_a;
		$data['cacar_air'] = $cacar;
		$data['kebiasaan'] = $this->get_var('kebiasaan');
		$data['wajah'] = $this->get_var('s1');
		$data['kaki'] = $this->get_var('s2');
		$data['aktivitas'] = $this->get_var('s3');
		$data['menangis'] = $this->get_var('s4');
		$data['bersuara'] = $this->get_var('s5');
		$data['skor_nyeri'] = $this->get_var('stot');
		$data['usia'] = $this->get_var('skor1');
		$data['jenis_kelamin'] = $this->get_var('skor2');
		$data['diagnosis'] = $this->get_var('skor3');
		$data['gangguan_kognitif'] = $this->get_var('skor4');
		$data['faktor_lingkungan'] = $this->get_var('skor5');
		$data['respon_pembedahan'] = $this->get_var('skor6');
		$data['respon_medika'] = $this->get_var('skor7');
		$data['skor_jatuh'] = $this->get_var('skortot');

		$sql ="SELECT * FROM patient_nurse_anak WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_anak&pid=".$pid."&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_bidan($base) /*{{{*/ {
		// $base->db->debug = true;
		$uid = $_SESSION['userdata']->is_dokter;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$tgl_masuk = $this->get_var('tgl_masuk', date('d-m-Y'));
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_kebidanan.html');
		$tpl->defineDynamicBlock('history');
		$tpl->defineDynamicBlock('row');
		if ($mode =='tampil') {
			$sqladd = " AND pnkid =".$this->get_var('pnkid')."";
		}
		$sql = "SELECT TO_CHAR(tgl_masuk,'DD-MM-YYYY') as tanggal_masuk,TO_CHAR(tgl_masuk,'HH24:MI') as jam_masuk,* from patient_nurse_kebidanan where regpid = $regpid $sqladd ORDER BY pnkid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
			$tpl->assign(array('history' => ''));
		} else 
		{
			$mode = "update";
			$sql_history = "SELECT * FROM patient_pregnancy_history a WHERE a.regpid=" . $rs->fields['regpid'] . " AND a.pnkid=" . $rs->fields['pnkid'];
			$rs_history = $base->dbQuery($sql_history);
			if ($rs_history->EOF) {
				$tpl->assign('history', '');
			}

			$no = 0;
			while (!$rs_history->EOF) {
				$tpl->assignDynamic('history', array(
					'VPPHID' => $rs_history->fields['pphid'],
					'VTAHUN' => $rs_history->fields['tahun'],
					'VJENIS' => $rs_history->fields['jenis'],
					'VPENOLONG' => $rs_history->fields['penolong'],
					'VUMUR_HAMIL' => $rs_history->fields['umur_kehamilan'],
					'VJK_BAYI' => $rs_history->fields['jk_bayi'],
					'VBB_BAYI' => $rs_history->fields['bb_bayi'],
					'VKET' => $rs_history->fields['ket'],
				));
				$tpl->parseConcatDynamic('history');
				$rs_history->moveNext();
			}
		}
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM patient_nurse_kebidanan WHERE regpid = $regpid ORDER BY pnkid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VPNKID' => $rss->fields['pnkid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}
		$rpg = $rs->fields['riwayat_penyakit_ginekologi'];
		
		$tpl->assign(array(
			'UID'     => $uid,
			'CHK_RPG' => $rpg,
			'VREGPID' => $regpid,
			'VPID' => $pid,
			'VMODE'		=> $mode,
			'VPNKID' => $rs->fields['pnkid'],
			'VTGLMASUK'		=> $rs->fields['tanggal_masuk'],
			'VJAMMASUK'		=> $rs->fields['jam_masuk'],
			'vmenarche_usia' => $rs->fields['menarche_usia'],
			'CHKSIKLUS' => ($rs->fields['siklus'] == '1') ? 'selected="selected"' : '',
			'CHKDYSMENORHEA' => ($rs->fields['dysmenorhea'] == 'f') ? 'selected="selected"' : '',
			'vlama_siklus' => $rs->fields['lama_siklus'],
			'CHKMENIKAH' => ($rs->fields['menikah'] == 'f') ? 'selected="selected"' : '',
			'vlama_nikah' => $rs->fields['lama_nikah'],
			'vkb' => $rs->fields['kb'],
			'vjenis_kb' => $rs->fields['jenis_kb'],
			'vlama_kb' => $rs->fields['lama_kb'],
			'CHKKOMPLIKASI1' => ($rs->fields['komplikasi_kehamilan'] == '1') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI2' => ($rs->fields['komplikasi_kehamilan'] == '2') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI3' => ($rs->fields['komplikasi_kehamilan'] == '3') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI4' => ($rs->fields['komplikasi_kehamilan'] == '4') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI5' => ($rs->fields['komplikasi_kehamilan'] == '5') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI6' => ($rs->fields['komplikasi_kehamilan'] == '6') ? 'selected="selected"' : '',
			'vkomplikasi_note' => $rs->fields['komplikasi_note'],
			'CHKOBAT' => ($rs->fields['obat'] == '1') ? 'selected="selected"' : '',
			'vobat_note' => $rs->fields['obat_note'],
			'CHKJAMU' => ($rs->fields['jamu'] == 'f') ? 'selected="selected"' : '',
			'CHKROKOK' => ($rs->fields['rokok'] == 'f') ? 'selected="selected"' : '',
			'vkebiasaan_note' => $rs->fields['kebiasaan_note'],
			'CHKKOMPLIKASI1' => ($rs->fields['penyakit'] == '1') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI2' => ($rs->fields['penyakit'] == '2') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI3' => ($rs->fields['penyakit'] == '3') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI4' => ($rs->fields['penyakit'] == '4') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI5' => ($rs->fields['penyakit'] == '5') ? 'selected="selected"' : '',
			'CHKKOMPLIKASI6' => ($rs->fields['penyakit'] == '6') ? 'selected="selected"' : '',
			'vpenyakit_note' => $rs->fields['penyakit_note'],
			'vleopold_tinggi_fundus' => $rs->fields['leopold_tinggi_fundus'],
			'CHKLEOPODBAYI1' => ($rs->fields['leopold_posisi_bayi'] == '1') ? 'selected="selected"' : '',
			'CHKLEOPODBAYI2' => ($rs->fields['leopold_posisi_bayi'] == '2') ? 'selected="selected"' : '',
			'CHKLEOPOD2' => ($rs->fields['leopold2'] == '1') ? 'selected="selected"' : '',
			'CHKLEOPOD3' => ($rs->fields['leopold3'] == '1') ? 'selected="selected"' : '',
			'CHKLEOPOD41' => ($rs->fields['leopold4'] == '1') ? 'selected="selected"' : '',
			'CHKLEOPOD42' => ($rs->fields['leopold4'] == '2') ? 'selected="selected"' : '',
			'CHKLEOPOD43' => ($rs->fields['leopold4'] == '3') ? 'selected="selected"' : '',
			'CHKLEOPOD44' => ($rs->fields['leopold4'] == '4') ? 'selected="selected"' : '',
			'CHKPENYAKIT1' => ($rs->fields['penyakit'] == '1') ? 'selected="selected"' : '',
			'CHKPENYAKIT2' => ($rs->fields['penyakit'] == '2') ? 'selected="selected"' : '',
			'CHKPENYAKIT3' => ($rs->fields['penyakit'] == '3') ? 'selected="selected"' : '',
			'CHKPENYAKIT4' => ($rs->fields['penyakit'] == '4') ? 'selected="selected"' : '',
			'CHKPENYAKIT5' => ($rs->fields['penyakit'] == '5') ? 'selected="selected"' : '',
			'CHKPENYAKIT6' => ($rs->fields['penyakit'] == '6') ? 'selected="selected"' : '',
			'CHKDENYUT' => ($rs->fields['denyut_jantung_janin'] == '1') ? 'selected="selected"' : '',
			'CHKAKSEL' => ($rs->fields['akselerasi'] == 'f') ? 'selected="selected"' : '',
			'CHKAKSELJENIS1' => ($rs->fields['akselerasi_jenis'] == '1') ? 'selected="selected"' : '',
			'CHKAKSELJENIS2' => ($rs->fields['akselerasi_jenis'] == '2') ? 'selected="selected"' : '',
			'CHKKONTRAKSI' => ($rs->fields['kontraksi_uterus'] == 'f') ? 'selected="selected"' : '',
			'CHKHIS' => ($rs->fields['his'] == 'f') ? 'selected="selected"' : '',
			'CHKRELAKSASI' => ($rs->fields['relaksasi'] == 'f') ? 'selected="selected"' : '',
			'vhis_frekuensi' => $rs->fields['his_frekuensi'],
			'vgerak_janin' => $rs->fields['gerak_janin'],
			'vgerak_janin_menit' => $rs->fields['gerak_janin_menit'],
			'vhis_detik' => $rs->fields['his_detik'],
			'CHKKUALITAS1' => ($rs->fields['his_kualitas'] == '1') ? 'selected="selected"' : '',
			'CHKKUALITAS2' => ($rs->fields['his_kualitas'] == '2') ? 'selected="selected"' : '',
			'CHKPORTIO1' => ($rs->fields['portio'] == '1') ? 'selected="selected"' : '',
			'CHKPORTIO2' => ($rs->fields['portio'] == '2') ? 'selected="selected"' : '',
			'CHKPEMBUKAAN' => ($rs->fields['pembukaan'] == 't') ? 'selected="selected"' : '',
			'CHKKETUBAN1' => ($rs->fields['ketuban'] == '1') ? 'selected="selected"' : '',
			'CHKKETUBAN2' => ($rs->fields['ketuban'] == '2') ? 'selected="selected"' : '',
			'CHKPRESENTASI1' => ($rs->fields['presentasi'] == '1') ? 'selected="selected"' : '',
			'CHKPRESENTASI2' => ($rs->fields['presentasi'] == '2') ? 'selected="selected"' : '',
			'CHKPRESENTASI3' => ($rs->fields['presentasi'] == '3') ? 'selected="selected"' : '',
			'CHKPENURUNAN1' => ($rs->fields['penurunan'] == '1') ? 'selected="selected"' : '',
			'CHKPENURUNAN2' => ($rs->fields['penurunan'] == '2') ? 'selected="selected"' : '',
			'CHKPENURUNAN3' => ($rs->fields['penurunan'] == '3') ? 'selected="selected"' : '',
			'CHKBLOOD' => ($rs->fields['blood_slim'] == 'f') ? 'selected="selected"' : '',
			'CHKRENCANA1' => ($rs->fields['rencana'] == '1') ? 'selected="selected"' : '',
			'CHKRENCANA2' => ($rs->fields['rencana'] == '2') ? 'selected="selected"' : '',
			'vketuban_note' => $rs->fields['ketuban_note'],
			'vpresentasi_note' => $rs->fields['presentasi_note'],
			'vpenurunan' => $rs->fields['penurunan'],
			'vblood_slim' => $rs->fields['blood_slim'],
			'vdiagnosis' => $rs->fields['diagnosis'],
			'vprognosis_ibu' => $rs->fields['prognosis_ibu'],
			'vprognosis_bayi' => $rs->fields['prognosis_bayi'],
			'vwarna' => $rs->fields['warna'],
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : '',
		));

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_bidan_add($base) /*{{{*/ {
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		// $mode = $this->get_var('mode');
		$base->db->beginTrans();
		$bcg = $this->get_var('check_bcg');
		$hepa_a = $this->get_var('check_hepatitis');
		$hepa_b = $this->get_var('check_hepatitis_b');
		$dpt = $this->get_var('check_dpt');
		$polio = $this->get_var('check_polio');
		$campak = $this->get_var('check_campak');
		$hib = $this->get_var('check_hib');
		$mmr = $this->get_var('check_mmr');
		$typhoid = $this->get_var('check_typhoid');
		$cacar = $this->get_var('check_cacar'); $check;

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		$data['tgl_masuk'] = date('d-m-Y', strtotime($this->get_var('tgl_masuk'))) . " " . $this->get_var('jam_masuk');
		$data['menarche_usia'] = $this->get_var('menarche_usia');
		$data['siklus'] = $this->get_var('siklus');
		$data['lama_siklus'] = $this->get_var('lama_siklus');
		$data['dysmenorhea'] = $this->get_var('dysmenorhea');
		$data['menikah'] = $this->get_var('menikah');
		$data['lama_nukah'] = $this->get_var('lama_nukah');
		$data['kb'] = $this->get_var('kb');
		$data['jenis_kb'] = $this->get_var('jenis_kb');
		$data['lama_kb'] = $this->get_var('lama_kb');
		$data['komplikasi_kehamilan'] = $this->get_var('komplikasi_kehamilan');
		$data['komplikasi_note'] = $this->get_var('komplikasi_note');
		$data['obat'] = $this->get_var('obat');
		$data['obat_note'] = $this->get_var('obat_note');
		$data['jamu'] = $this->get_var('jamu');
		$data['rokok'] = $this->get_var('rokok');
		$data['kebiasaan_note'] = $this->get_var('kebiasaan_note');
		$data['penyakit'] = $this->get_var('penyakit');
		$data['penyakit_note'] = $this->get_var('penyakit_note');
		$data['leopold_tinggi_fundus'] = $this->get_var('leopold_tinggi_fundus');
		$data['leopold_posisi_bayi'] = $this->get_var('leopold_posisi_bayi');
		$data['leopold2'] = $this->get_var('leopold2');
		$data['leopold3'] = $this->get_var('leopold3');
		$data['leopold4'] = $this->get_var('leopold4');
		$data['denyut_jantung_janin'] = $this->get_var('denyut_jantung_janin');
		$data['akselerasi'] = $this->get_var('akselerasi');
		$data['akselerasi_jenis'] = $this->get_var('akselerasi_jenis');
		$data['kontraksi_uterus'] = $this->get_var('kontraksi_uterus');
		$data['his'] = $this->get_var('his');
		$data['relaksasi'] = $this->get_var('relaksasi');
		$data['his_frekuensi'] = $this->get_var('his_frekuensi');
		$data['gerak_janin'] = $this->get_var('gerak_janin');
		$data['gerak_janin_menit'] = $this->get_var('gerak_janin_menit');
		$data['his_detik'] = $this->get_var('his_detik');
		$data['his_kualitas'] = $this->get_var('his_kualitas');
		$data['portio'] = $this->get_var('portio');
		$data['pembukaan'] = $this->get_var('pembukaan');
		$data['ketuban'] = $this->get_var('ketuban');
		$data['ketuban_note'] = $this->get_var('ketuban_note');
		$data['presentasi'] = $this->get_var('presentasi');
		$data['presentasi_note'] = $this->get_var('presentasi_note');
		$data['penurunan'] = $this->get_var('penurunan');
		$data['blood_slim'] = $this->get_var('blood_slim');
		$data['riwayat_penyakit_ginekologi'] = ($this->get_var('check_rpg')!= '') ? implode(',',$this->get_var('check_rpg')) : '';
		$data['diagnosis'] = $this->get_var('diagnosis');
		$data['prognosis_ibu'] = $this->get_var('prognosis_ibu');
		$data['prognosis_bayi'] = $this->get_var('prognosis_bayi');
		$data['rencana'] = $this->get_var('rencana');
		$data['warna'] = $this->get_var('warna');


		$sql = "SELECT * FROM patient_nurse_kebidanan WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu =$base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		$add_history = $this->get_var('add_history', array());
		if (count($add_history)) {
			$x = 0;
			$tahun = $this->get_var('tahun', array());
			$jenis = $this->get_var('jenis', array());
			$penolong = $this->get_var('penolong', array());
			$umur_hamil = $this->get_var('umur_hamil', array());
			$jk_bayi = $this->get_var('jk_bayi', array());
			$bb_bayi = $this->get_var('bb_bayi', array());
			$ket = $this->get_var('ket', array());
			foreach ($add_history as $row => $val) {
				$history['regpid'] = $regpid;
				$history['pnkid'] = $base->dbGetOne("SELECT currval('patient_nurse_kebidanan_pnkid_seq')");
				$history['tahun'] = $tahun[$x];
				$history['jenis'] = $jenis[$x];
				$history['penolong'] = $penolong[$x];
				$history['umur_kehamilan'] = $umur_hamil[$x];
				$history['jk_bayi'] = $jk_bayi[$x];
				$history['bb_bayi'] = $bb_bayi[$x];
				$history['ket'] = $ket[$x];
				if ($val == 'add') {
					$history['create_id'] = $_SESSION['userdata']->pid;
					$history['create_time'] = 'now()';
				}

				$history['modify_id'] = $_SESSION['userdata']->pid;
				$history['modify_time'] = 'now()';

				$sql = "SELECT * FROM patient_pregnancy_history WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $history);
				$ox = $base->dbQuery($sqli);
				$x++;
			}

		}

		if ($base->db->debug || !$ok) {
		 	echo "<pre>";
			print_r($data);
		 	echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_kebidanan&pid=".$pid."&regpid=" . $regpid . "');</script>");

	} /*}}}*/

	function sub_pengkajian_rawat_inap_perawat_kajian_nyeri($base) /*{{{*/ {
		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_nyeri_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_nyeri_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=pengkajian_lanjut_nyeri.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_nyeri.html');
  		}
		$is_dokter = $_SESSION['userdata']->is_dokter;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$d = new dateparse;

		$nurse_id = $this->get_var('nurse_id');
		$nurse_id2 = $this->get_var('nurse_id2');
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT TO_CHAR(tgl_kajian_score,'DD-MM-YYYY') as tgl_score,TO_CHAR(tgl_kajian_score,'HH24:MI') as jam_score,
				TO_CHAR(tgl_if,'DD-MM-YYYY') as tgl_iff,TO_CHAR(tgl_if,'HH24:MI') as jam_if,
				TO_CHAR(tgl_kaji_ulang,'DD-MM-YYYY') as tgl_kaji,TO_CHAR(tgl_kaji_ulang,'HH24:MI') as jam_kaji,
				* from kajian_patient_nurse_nyeri where regpid = $regpid ORDER BY kpnnid";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
			$tpl->assign(array('row' => ''));
		} else 
		{
			$mode = "update";
		}
		$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<select name="nurse_id[]"><option></option>';
		$cb_nurse_2 = '<select name="nurse_id2[]"><option></option>';
		while (!$rs_nurse->EOF ) {
			$cb_nurse .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
			$cb_nurse_2 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['nama'] . '</option>';
			$rs_nurse->moveNext();
		}
		// $sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
		// $rs_nurse = $base->dbQuery($sql_nurse);
		$cb_skor = '<select name="skor_nyeri[]" style="width:100%;">';
		$cb_intervensi = '<select name="inf[]" style="width:100%;">';
		for ($i=0; $i <=10 ; $i++) { 
			$cb_skor .= '<option value="'.$i.'">'.$i.'</option>';
			if ($i < 8 && $i > 0) {
				$cb_intervensi .= '<option value="'.$i.'">'.$i.'</option>';
			}
		}

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date, b.discharge_date, a.religion, a.job, a.ph_nr, a.mobile_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$no=0;
		while (!$rs->EOF) {
			$no++;
			$sql_nurse = "SELECT nama,pid FROM list_perawat ORDER BY nama";
			$rs_nurse1 = $base->dbQuery($sql_nurse);
			$rs_nurse2 = $base->dbQuery($sql_nurse);
			if ($rs->fields['tgl_kaji_ulang'] !='') {
				$tpl->assignDynamic('row',array('BTNKAJI' => ''));
				$dis_kaji_ulang = 'disabled="disabled"';
			}else{
				$tpl->assignDynamic('row',array('BTNKAJI' => '<input type="button" onclick="kaji_ulang('.$rs->fields['kpnnid'].');" value="Kaji Ulang">'));
				$dis_kaji_ulang = '';
			}
			$tpl->assignDynamic('row', array(
					
					'DISKAJIULANG' => $dis_kaji_ulang,
					'VKPNNID' => $rs->fields['kpnnid'],
					'VTGL1' => $rs->fields['tgl_score'],
					'VS' => $rs->fields['s'],
					'VTGL2' => $rs->fields['tgl_iff'],
					'VTGL3' => $rs->fields['tgl_kaji'],
					'VJAM1' => $rs->fields['jam_kajian_score'],
					'VJAM2' => $rs->fields['jam_if'],
					'VJAM3' => $rs->fields['jam_kaji_ulang'],
					'VNAMAOBAT' => $rs->fields['if_nama_obat'],
					'VDOSIS' => $rs->fields['if_dosis'],
					'VRUTE' => $rs->fields['if_rute'],
					'VINF' => $rs->fields['inf'],
					'VSKORNYERI' => $rs->fields['skor_nyeri'],
					'VSKORSEDASI' => $rs->fields['skor_sedasi'],
					'VTD' => $rs->fields['td'],
					'VNADI' => $rs->fields['nadi'],
					'VNAFAS' => $rs->fields['nafas'],
					'VSUHU' => $rs->fields['suhu'],
					'VP' => $rs->fields['p'],
					'VWAKTUKAJI' => $rs->fields['waktu_kaji_ulang'],
					'VNO' => $no,
					'VNAMAPERAWAT1' =>($rs->fields['nurse_kajian_score'] == 0) ? "" : $base->dbgetOne('SELECT name_real from person WHERE pid ='.$rs->fields['nurse_kajian_score'].' '),
					'VNAMAPERAWAT2' => ($rs->fields['nurse_intervensi'] == 0) ? "" : $base->dbgetOne('SELECT name_real from person WHERE pid ='.$rs->fields['nurse_intervensi'].' '),
					'CBPERAWAT1' => $rs_nurse1->getmenu2('nurse_id[]', $rs->fields['nurse_kajian_score'], true, false, 0, ' id="nurse_id_'.$no.'" class="textbox" hidden'),
					'CBPERAWAT2' => $rs_nurse2->getmenu2('nurse_id2[]', $rs->fields['nurse_intervensi'], true, false, 0, ' id="nurse_id2_'.$no.'" class="textbox" hidden'),

			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'CBPERAWAT' => $cb_nurse,
			'CBPERAWAT2' => $cb_nurse_2,
			'VNOW' => date('d-m-Y'),
			'VREGPID' => $regpid,
			'VMODE' => $mode,
			'SID' => MYSID,
			'is_dokter' => $is_dokter,
			'CB_SKOR' => $cb_skor,
			'CB_INTERVENSI' => $cb_intervensi,
			'VPID' => $pid,
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
		));


		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_nyeri_add($base) /*{{{*/ {
		// $base->db->debug=true;
		$add = $this->get_var('add', array());
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');


        if (count($add)) {
            $x = 0;
            $tgl1 = $this->get_var('tgl1_',array());
            $tgl2 = $this->get_var('tgl2_',array());
            $tgl3 = $this->get_var('tgl3_',array());
            $skor_nyeri = $this->get_var('skor_nyeri',array());
            $skor_sedasi = $this->get_var('skor_sedasi',array());
            $td = $this->get_var('td',array());
            $nadi = $this->get_var('nadi',array());
            $suhu = $this->get_var('suhu',array());
            $p = $this->get_var('p',array());
            $nurse_id = $this->get_var('nurse_id',array());
            $nurse_id2 = $this->get_var('nurse_id2',array());
            $if_nama_obat = $this->get_var('if_nama_obat',array());
            $if_dosis_freq = $this->get_var('if_dosis_freq',array());
            $if_rute = $this->get_var('if_rute',array());
            $inf = $this->get_var('inf',array());
            $jam_kajian_score = $this->get_var('jam1_',array());
            $jam_if = $this->get_var('jam2_',array());
            $jam_kaji_ulang = $this->get_var('jam3_',array());
	    	$waktu_kaji_ulang = $this->get_var('waktu_kaji_ulang',array());
	    	$s = $this->get_var('s',array());
	    	$nafas = $this->get_var('nafas',array());
            foreach ($add as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                }
                $data['tgl_kajian_score'] = $tgl1[$x];
                $data['s'] = $s[$x];
                $data['tgl_if'] = $tgl2[$x];
                $data['skor_nyeri'] = $skor_nyeri[$x];
                $data['skor_sedasi'] = $skor_sedasi[$x];
                $data['td'] = $td[$x];
                $data['nadi'] = $nadi[$x];
                $data['nafas'] = $nafas[$x];
                $data['suhu'] = $suhu[$x];
                $data['nurse_kajian_score'] = $nurse_id[$x];
                $data['nurse_intervensi'] = $nurse_id2[$x];
                $data['p'] = $p[$x];
                $data['if_nama_obat'] = $if_nama_obat[$x];
                $data['if_dosis'] = $if_dosis_freq[$x];
                $data['if_rute'] = $if_rute[$x];
                $data['inf'] = $inf[$x];
                $data['waktu_kaji_ulang'] = $waktu_kaji_ulang[$x];
				$data['jam_kajian_score'] = $jam_kajian_score[$x];
                $data['jam_if'] = $jam_if[$x];
                $data['jam_kaji_ulang'] = $jam_kaji_ulang[$x];
                $data['modify_id'] = $_SESSION['userdata']->pid;
                $data['modify_time'] = 'now()';
                $sql = ($val == 'add') ? "SELECT * FROM kajian_patient_nurse_nyeri WHERE 1=2" : "SELECT * FROM kajian_patient_nurse_nyeri WHERE kpnnid=$val";
                $rs = $base->dbQuery($sql);
                $sqli = ($val == 'add') ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);
                $ox = $base->dbQuery($sqli);
                $x++;
            }
        }
		if ($base->db->debug || !$ox) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_nyeri&pid=".$pid."&regpid=" . $regpid . "');</script>");


	} /*}}}*/
	function sub_act_kaji_ulang($base) /*{{{*/ {
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$kpnnid = $this->get_var('kpnnid');
		$tgl = $this->get_var('tgl');
		$jam = $this->get_var('jam');
		$sql = "UPDATE kajian_patient_nurse_nyeri set tgl_kaji_ulang = '".$tgl."', jam_kaji_ulang = '".$jam."' where kpnnid = $kpnnid";
		$ok = $base->dbQuery($sql);
		if ($base->db->debug || !$ok) {
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_nyeri&regpid=" . $regpid . "');</script>");


	} /*}}}*/
	function sub_verifikasi_soap($base) /*{{{*/ {
		// $base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$catperid = $this->get_var('catperid');
		$kdid = $this->get_var('kdid');
		if ($catperid != '') {
			$sql = "UPDATE ops_catper set is_verified = 't', verified_time = NOW(), verified_id = {$_SESSION['userdata']->pid} where catperid = $catperid";
		}else{
			$sql = "UPDATE kunjungan_dokter set is_verified = 't', verified_time = NOW(), verified_id = {$_SESSION['userdata']->pid} where kdid = $kdid";
		}
		$ok = $base->dbQuery($sql);
		if ($base->db->debug || !$ok) {
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_catatan_terintegrasi&regpid=" . $regpid . "');</script>");


	} /*}}}*/
	function sub_alat_invasif_del($base) /*{{{*/ {
		// $base->db->debug=true;
		$maiid = $this->get_var('maiid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		if ($maiid != '') {
			$sql = "DELETE FROM monitoring_alat_invasif WHERE maiid ={$maiid}";
		}
		$ok = $base->dbQuery($sql);
		if ($base->db->debug || !$ok) {
			$base->db->rollBackTrans();
			die();
		}
		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_alat_invasif&cmd=ranap_alat_invasif&pid=".$pid."&regpid=" . $regpid . "');</script>");


	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_discharge_lama($base) /*{{{*/ {
		$did = $this->get_var('did');
		$perawat_id = $this->get_var('perawat_id');
		$bidan_id = $this->get_var('bidan_id');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_discharge.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$edit = $this->get_var('edit');

		$sql = "SELECT * from patient_nurse_discharge where regpid = $regpid";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
		} else {
			$mode = "update";
		}
		if ($edit != '') {
			$tpl->assign('CHKDISABLE', '');
			$tpl->assign('DISPEDIT', 'hidden');
			$tpl->assign('DISPSUBMIT', '');
			$disable = '';
		} else {
			if ($_SESSION['userdata']->is_dokter == 't' || $mode == 'update') {
				$tpl->assign('CHKDISABLE', 'disabled="disabled"');
				$disable = 'disabled="disabled"';
			}
			$tpl->assign('DISPEDIT', '');
			$tpl->assign('DISPSUBMIT', 'hidden');
		}
		if ($mode == "insert") {
			$tpl->assign('DISPEDIT', 'hidden');
			$tpl->assign('DISPSUBMIT', '');
		}
		if ($mode == "update") {
			$did = $rs->fields['doctor_id'];
			$perawat_id = $rs->fields['perawat_id'];
			$bidan_id = $rs->fields['bidan_id'];
		}
		$sqd = "SELECT a.name_real,a.pid FROM person a,emp b WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'  AND
		(SELECT c.did FROM doctor_dept c WHERE c.empid=b.empid AND c.did='110') ='110' ORDER BY a.name_real   ";
		$rd = $base->dbquery($sqd);
		$vdok_gizi = $rd->getMenu2('did', $did, true, false, 0, 'class="textbox" ' . $disable . '');

		$sqp = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$rp = $base->dbquery($sqp);
		$vperawat = $rp->getMenu2('perawat_id', $perawat_id, true, false, 0, 'class="textbox" ' . $disable . '');

		$sqb = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$rb = $base->dbquery($sqb);
		$vbidan = $rb->getMenu2('bidan_id', $bidan_id, true, false, 0, 'class="textbox" ' . $disable . '');

		$tpl->assign(array(
			'VAHLIGIZI' => $vdok_gizi,
			'VPERAWAT' => $vperawat,
			'VPID' => $pid,
			'VBIDAN' => $vbidan,
			'VMODE' => $mode,
			'VREGPID' => $regpid,
			'SID' => MYSID,
			'CHKINFO1' => ($rs->fields['is_info'] == '1') ? 'selected="selected"' : '',
			'CHKINFO2' => ($rs->fields['is_info'] == '0') ? 'selected="selected"' : '',
			'CHKTRANSPORT1' => ($rs->fields['transport'] == '0') ? 'selected="selected"' : '',
			'CHKTRANSPORT2' => ($rs->fields['transport'] == 'Ambulance') ? 'selected="selected"' : '',
			'CHKTRANSPORT3' => ($rs->fields['transport'] == 'Kendaraan Pribadi') ? 'selected="selected"' : '',
			'CHKTRANSPORT4' => ($rs->fields['transport'] == 'Lain-lain') ? 'selected="selected"' : '',
			'CHKALAT1' => ($rs->fields['alat_bantu'] == '0') ? 'selected="selected"' : '',
			'CHKALAT2' => ($rs->fields['alat_bantu'] == 'Tongkat') ? 'selected="selected"' : '',
			'CHKALAT3' => ($rs->fields['alat_bantu'] == 'Kursi Roda') ? 'selected="selected"' : '',
			'CHKALAT4' => ($rs->fields['alat_bantu'] == 'Walker') ? 'selected="selected"' : '',
			'CHKALAT5' => ($rs->fields['alat_bantu'] == 'Lain-lain') ? 'selected="selected"' : '',
			'CHKPERAWATAN1' => ($rs->fields['perawatan_lanjutan'] == '0') ? 'selected="selected"' : '',
			'CHKPERAWATAN2' => ($rs->fields['perawatan_lanjutan'] == 'Perawatan luka') ? 'selected="selected"' : '',
			'CHKPERAWATAN3' => ($rs->fields['perawatan_lanjutan'] == 'Makan dan minum') ? 'selected="selected"' : '',
			'CHKPERAWATAN4' => ($rs->fields['perawatan_lanjutan'] == 'Pergerakan / perubahan posisi') ? 'selected="selected"' : '',
			'CHKPERAWATAN5' => ($rs->fields['perawatan_lanjutan'] == 'Mandi dan Oral Hygiene') ? 'selected="selected"' : '',
			'DISPTRANSPORT' => ($rs->fields['transport'] == 'Lain-lain') ? '' : 'none',
			'DISPALAT' => ($rs->fields['alat_bantu'] == 'Lain-lain') ? '' : 'none',
			'vtransportasi_note' => $rs->fields['transport_note'],
			'valat_bantu_note' => $rs->fields['alat_bantu_note'],
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : '',
		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_discharge_add_lama($base) /*{{{*/ {
		// $base->db->debug = true;
		$did = $this->get_var('did');
		$perawat_id = $this->get_var('perawat_id');
		$bidan_id = $this->get_var('bidan_id');
		$mode = $this->get_var('mode');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}
		$data['is_info'] = $this->get_var('is_informasi');
		$data['transport'] = $this->get_var('transportasi');
		$data['transport_note'] = $this->get_var('transportasi_note');
		$data['alat_bantu'] = $this->get_var('alat_bantu');
		$data['alat_bantu_note'] = $this->get_var('alat_bantu_note');
		$data['perawatan_lanjutan'] = $this->get_var('perawatan_lanjutan');
		$data['perawat_id'] = $this->get_var('perawat_id');
		$data['bidan_id'] = $this->get_var('bidan_id');
		$data['doctor_id'] = $this->get_var('did');

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_nurse_discharge WHERE 1=2" : "SELECT * FROM patient_nurse_discharge WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqlu = ($mode == 'insert') ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_discharge&pid=".$pid."&regpid=" . $regpid . "');</script>");

		$tpl->assign(array(
			'SID' => MYSID,
			'VMODE' => $mode,

		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter_visit ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;\

		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_visit.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock(array('row'));
		$regpid = @intval($this->get_var('regpid'));
		$pid = intval($this->get_var('pid'));
		$page = $this->get_var('page');

		// Disable form
		if ($this->is_orderable($base, $regpid) == false)
		{
			$tpl->assign('VMSG', '<center><h1><font color=red>' . $this->error_message($base, 1) . '</font></h1></center>');
			$tpl->assign('VDISPLAY1', ' style="display: none;"');
			$tpl->assign('VDISPLAY2', '');
		}
		else
		{
			$tpl->assign('VMSG', '');
			$tpl->assign('VDISPLAY1', '');
			$tpl->assign('VDISPLAY2', ' style="display: none;"');
		}

		$sql = "SELECT * FROM vregpatient WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		$sqltgl = "SELECT TO_CHAR(reg_date, 'Mon dd yyyy') AS tanggal FROM vregpatient WHERE regpid = ".$regpid;
		$tglreg = $base->dbGetOne($sqltgl);

		$tglreg = date('d-m-Y', strtotime($tglreg));
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));

		$tpl->assign(array(
			'TANGGAL' 											=> $base->getLang('Tanggal'),
			'DOKTER' 											=> $base->getLang('Dokter'),
			'Simpan' 											=> $base->getLang('Simpan'),
			'Fungsi' 											=> $base->getLang('Fungsi'),
			'Jam' 												=> $base->getLang('Jam'),
			'ANDA_TIDAK_BISA_MENAMBAHKAN_TINDAKAN_MEDIS' 		=> $base->getLang('Anda tidak bisa menambahkan visite dokter'),
			'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN'	=> $base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
			'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN' 					=> $base->getLang('Silahkan hubungi bagian keuangan'),
			'Ya' 												=> $base->getLang('Ya'),
			'uid' 												=> $_SESSION['userdata']->is_perawat,
			'dokter_pengganti' 									=> $base->getLang('Dokter Pengganti'),
			'alerttgl' 											=> $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),

			'tgl1' 												=> $tgl1,
			'tglreg' 											=> $tglreg,
			'regpid' 											=> $regpid,

			'DATENOW' 											=> date('d/m/Y', time()),
			'DD' 												=> $dp->get_combo_option_date(date('d')),
			'MM' 												=> $dp->get_combo_option_month_long(date('m')),
			'YY' 												=> $dp->get_combo_option_year(date('Y'), date('Y') - 3, date('Y') + 3),
			'HH' 												=> $dp->get_combo_option_hour(date('H')),
			'II' 												=> $dp->get_combo_option_minute(date('i')),
			'TIMENOW' 											=> date('H:i'),
			'REGPID' 											=> $rs->fields['regpid'],
			'PID' 												=> $rs->fields['pid'],
			'VPAGE' 											=> $page,
			'SID' 												=> MYSID,
		));

		// Query untuk nampilin data visite dokter yang masuk kedalam billing dengan membandingkan di table kunjungan_dokter dengan table bill_patient_row, karena tidak semua data yg masuk ke tbl kunjungan_dokter akan masuk ke bill_patient_row (aturan jml visite)
		$sql2 = "SELECT a.kdid, a.tgl, a.status, a.rowid, b.is_confirmed, a.input_by, a.nama, a.hcid, a.is_cito,
					(CASE WHEN COALESCE(c.replacement_doc_id, 0) <> 0 THEN get_doctor_name(c.replacement_doc_id) ELSE '-' END) AS nama_rep
				FROM v_kunjungan_dokter a
				JOIN kunjungan_dokter c ON c.kdid = a.rowid
				LEFT JOIN bill_patient_row b ON a.rowid = b.bill_id AND b.bphid = 8
				WHERE a.regpid = $regpid -- AND a.status IS NOT NULL
				ORDER BY a.tgl";
		$rs2 = $base->dbQuery($sql2);

		if ($rs2->EOF)
			$tpl->assign('row', '');

		while (!$rs2->EOF)
		{
			// $vcito="<input type=\"button\" name=\"btncito\" class=\"buttons\" value=\"".$base->getLang('Cito/ Uncito')."\" onclick=\"citouncito('".$rs2->fields['rowid']."', this);\" />";

			if ($rs2->fields['status'] == 1 && $this->is_orderable($base, $regpid) == true) // Jika hasil entry lewat penata rekening, ada tombol delete
			{
				// $vfunc = $vcito." <input type=\"submit\" name=\"Hapus\" id=\"hapus\" class=\"buttons\" value=\"" . $base->getLang('Hapus') . "\" onclick=\"delete_row('" . $rs2->fields['rowid'] . "', this);\">";
				$vfunc = " <input type=\"submit\" name=\"Hapus\" id=\"hapus\" class=\"buttons\" value=\"".$base->getLang('Hapus')."\" onclick=\"delete_row('".$rs2->fields['rowid']."', this);\" />";
			}
			elseif ($this->is_orderable($base, $regpid) == false)
				$vfunc = "";
			else // kalau entry lewat SOAP dokter tidak ada tombol delete
				$vfunc = $vcito . " <i>progress note</i>";

			$is_confirm = $rs2->fields["is_confirmed"] == "t" ? "yes" : "no";

			$tpl->assignDynamic('row', array(
				'DATE' 			=> $dp->dbtstamp2string($rs2->fields['tgl']),
				'ROWID' 		=> $rs2->fields['rowid'],
				'TIME' 			=> substr($rs2->fields['tgl'], 11, 5),
				'ISCONFM' 		=> $is_confirm,
				'VINPUT' 		=> $rs2->fields['input_by'],
				'LOCATION' 		=> "?mod=pop_penata_rekening&cmd=delete_catper_kundok&page=".$page."&rowid=".$rs2->fields['rowid']."&regpid=".$regpid."&pid=".$pid,
				'LOCATION2' 	=> "?mod=pop_penata_rekening&cmd=citouncito&kdid=".$rs2->fields['kdid']."&regpid=".$regpid."&pid=".$pid,
				'VDOKTER' 		=> $rs2->fields['nama'],
				'VDOKTER_REP'	=> $rs2->fields['nama_rep'],
				'VCLASS' 		=> $rs2->fields['hcid'] == '' ? '' : $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = ".$rs2->fields['hcid']),
				'VCITO' 		=> $rs2->fields['is_cito'] == 't' ? 'Ya' : '-',
				'VFUNC' 		=> $vfunc,
			));

			$tpl->parseConcatDynamic('row');
			$rs2->MoveNext();
		}

		// select dokter
		$doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
		if ($doc_id == '')
			$doc_id = $_SESSION['userdata']->pid;

		$sql = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY nama";
		$rs_dok = $base->dbQuery($sql);

		$rs_dok->MoveFirst();

		$sql_class = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_delete, 'f') = 'f' AND is_aktif = 't' ORDER BY hcid";
		$rs_class = $base->dbQuery($sql_class);

		$hcid = $this->get_patient_default_hcid($base, $regpid);
		$vdoc		= $rs_dok->GetMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" id="doc_id" onchange="cek_jml_visit(this);"');
		$rs_dok->moveFirst();
		$vdoc_rep	= $rs_dok->GetMenu2('rep_doc_id', $rep_doc_id, true, false, 0, 'class="textbox" id="rep_doc_id" disabled');
		$tpl->assign(array(
			'VDOC'		=> $vdoc,
			'VDOC_REP'	=> $vdoc_rep,
			'VCLASS2'	=> $rs_class->getmenu2('hcid', $hcid, true, false, 0, 'class="textbox"'),
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter_resume($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_resume.html');
		
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter_resep($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_resep.html');

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_gizi($base) /*{{{*/ {
		$uid = $_SESSION['userdata']->is_dokter;
		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('mode');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_gizi.html');
		$tpl->defineDynamicBlock(array('row'));
		if ($mode =='tampil') {
			$sqladd = " AND pkgid =".$this->get_var('pkgid')."";
		}
		$sql = "SELECT * from patient_kajian_gizi where regpid = $regpid $sqladd ORDER BY pkgid DESC LIMIT 1";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
		} else {
			$mode = "update";
		}
		$sql2 = "SELECT TO_CHAR(create_time,'DD-MM-YYYY') as create_date,TO_CHAR(create_time,'HH24:MI') as time_create,* FROM patient_kajian_gizi WHERE regpid = $regpid ORDER BY pkgid";
		$rss = $base->dbQuery($sql2);
		if ($rss->EOF) 
		{
			$tpl->assign('row','');
		}
		else
		{
			while (!$rss->EOF) {
				$tpl->assignDynamic('row', array(
					'DATE' => $rss->fields['create_date'],
					'TIME' => $rss->fields['time_create'],
					'VPKGID' => $rss->fields['pkgid'],
					// 'VDOKTER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['doctor_id'].""),
					'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rss->fields['modify_id'].""),
				));
			$tpl->parseConcatDynamic('row');
			$rss->moveNext();
			}
		}
		for ($i=1; $i <=8 ; $i++) { 
			$tpl->assign('CHKALERGI_MAKANAN'.$i , ($rs->fields['alergi_makanan'] == $i) ? 'selected="selected"' : '');
		}
		$tpl->assign(array(
			'UID' => $uid,
			'VREGPID' => $regpid,
			'VMODE'		=> $mode,
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']}") : '',
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : '',
			'vbb_pa' => $rs->fields['bb_pa'],
			'vlingkar_lengan_pa' => $rs->fields['lingkar_lengan_pa'],
			'vbb_antropometri' => $rs->fields['bb_antropometri'],
			'vlingkar_lengan_antropometri' => $rs->fields['lingkar_lengan_antropometri'],
			'vtb' => $rs->fields['tinggi_badan'],
			'vtinggi_lutut' => $rs->fields['tinggi_lutut'],
			'vimt' => $rs->fields['imt'],
			'vbiokimia' => $rs->fields['biokimia'],
			'vkimia_fisik' => $rs->fields['kimia_fisik'],
			'valergi_makanan_note' => $rs->fields['alergi_makanan_note'],
			'vpola_makan' => $rs->fields['pola_makan'],
			'vriwayat_personal' => $rs->fields['riwayat_personal'],
			'CHKSKORIMT1' => ($rs->fields['skor_imt'] == '1') ? 'selected="selected"' : '',
			'CHKSKORIMT2' => ($rs->fields['skor_imt'] == '2') ? 'selected="selected"' : '',
			'CHKSKORKEHILANGAN1' => ($rs->fields['skor_kehilangan'] == '1') ? 'selected="selected"' : '',
			'CHKSKORKEHILANGAN2' => ($rs->fields['skor_kehilangan'] == '2') ? 'selected="selected"' : '',
			'CHKSKOREFEK' => ($rs->fields['skor_efek_penyakit'] == '2') ? 'selected="selected"' : '',
			


		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_gizi_soap($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_gizi_soap.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$perawat = $this->get_var('perawat_id');
		$soap_sess = $_SESSION['soap_gizi_sess'][$regpid];
		if ($_SESSION['userdata']->is_admin == 'f') {
			$perawat = $_SESSION['userdata']->pid;
		#	$disable = 'disabled="disabled"';
			$disable = 'hidden="hidden"';
		} else {
			$disable = '';
		}
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_gizi_sess'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
			$diagnosa_cat = $this->get_var('cat_tambahan', $soap_sess['cat_tambahan']);
		}
		if ($_SESSION['userdata']->is_dokter == 't') {
			$tpl->assign(array(
				'dis' => 'disabled',
			));
		} else {
			$tpl->assign(array(
				'dis' => 'enabled',
			));
		}
		// $sqp = "SELECT a.name_real,a.pid from person a where a.is_nurse = 't' order by a.name_real";
		$sqp = "SELECT a.name_real,a.pid from person a where a.pid <0 order by a.name_real";
		$rp = $base->dbquery($sqp);
		$vperawat = $rp->getMenu2('perawat_id', $perawat, true, false, 0, 'class="textbox" ' . $disable . ' '.$dispperawat.' ');
		if ($_SESSION['userdata']->is_admin == 't') $dispperawat = '';
		else $dispperawat = 'hidden';
		$tpl->assign(array(
			'DISPPERAWAT' => $dispperawat,
			'REGPID' => $regpid,
			'PID' => $pid,
			'SID' => MYSID,
			'cat_perawat_s' => $diagnosa_s,
			'cat_perawat_o' => $diagnosa_o,
			'cat_perawat_a' => $diagnosa_a,
			'cat_perawat_p' => $diagnosa_p,
			'cat_perawat_tambahan' => $diagnosa_cat,
			'VPERAWAT' => $vperawat,
		));
		$this->tpl = &$tpl;
	} /*}}}*/
	function sub_save_session_soap_ct($base)/*{{{*/
	{
		$data[$this->get_var('regpid')] = $this->P;

		$_SESSION['soap_ct_sess'] = $data;
		$soap_sess = $_SESSION['soap_ct_sess'][$this->get_var('regpid')];

		if(($soap_sess['diagnosa_s'] != '') || ($soap_sess['diagnosa_o'] != '') || ($soap_sess['diagnosa_a'] != '') || ($soap_sess['diagnosa_p'] != ''))
		{
			$diagnosa  = "S: ".$soap_sess['diagnosa_s']."\n";
			$diagnosa  .= "O: ".$soap_sess['diagnosa_o']."\n";
			$diagnosa  .= "A: ".$soap_sess['diagnosa_a']."\n";
			$diagnosa  .= "P: ".$soap_sess['diagnosa_p']."\n \n";
								
			$msg = $this->_write_soap_file($base, $diagnosa, $this->get_var('regpid'));
			}
		exit;
	}/*}}}*/
	function sub_save_session_soap_gizi($base)/*{{{*/
	{
		$data[$this->get_var('regpid')] = $this->P;

		$_SESSION['soap_gizi_sess'] = $data;
		$soap_sess = $_SESSION['soap_gizi_sess'][$this->get_var('regpid')];

		if(($soap_sess['diagnosa_s'] != '') || ($soap_sess['diagnosa_o'] != '') || ($soap_sess['diagnosa_a'] != '') || ($soap_sess['diagnosa_p'] != ''))
		{
			$diagnosa  = "S: ".$soap_sess['diagnosa_s']."\n";
			$diagnosa  .= "O: ".$soap_sess['diagnosa_o']."\n";
			$diagnosa  .= "A: ".$soap_sess['diagnosa_a']."\n";
			$diagnosa  .= "P: ".$soap_sess['diagnosa_p']."\n \n";
				
			$diagnosa  .= "Resep: ".$soap_sess['textarea_2']."\n";
				
			$msg = $this->_write_soap_file($base, $diagnosa, $this->get_var('regpid'));
			}
		//print_r($_SESSION['soap_sess']);
		exit;
	}/*}}}*/
	function sub_save_session_soap_farmasi($base)/*{{{*/
	{
		$data[$this->get_var('regpid')] = $this->P;

		$_SESSION['soap_farmasi_sess'] = $data;
		$soap_sess = $_SESSION['soap_farmasi_sess'][$this->get_var('regpid')];

		if(($soap_sess['diagnosa_s'] != '') || ($soap_sess['diagnosa_o'] != '') || ($soap_sess['diagnosa_a'] != '') || ($soap_sess['diagnosa_p'] != ''))
		{
			$diagnosa  = "S: ".$soap_sess['diagnosa_s']."\n";
			$diagnosa  .= "O: ".$soap_sess['diagnosa_o']."\n";
			$diagnosa  .= "A: ".$soap_sess['diagnosa_a']."\n";
			$diagnosa  .= "P: ".$soap_sess['diagnosa_p']."\n \n";
				
			$diagnosa  .= "Resep: ".$soap_sess['textarea_2']."\n";
				
			$msg = $this->_write_soap_file($base, $diagnosa, $this->get_var('regpid'));
			}
		//print_r($_SESSION['soap_sess']);
		exit;
	}/*}}}*/
	function sub_save_session_soap_fisioterapi($base)/*{{{*/
	{
		$data[$this->get_var('regpid')] = $this->P;

		$_SESSION['soap_fisioterapi_sess'] = $data;
		$soap_sess = $_SESSION['soap_fisioterapi_sess'][$this->get_var('regpid')];

		if(($soap_sess['diagnosa_s'] != '') || ($soap_sess['diagnosa_o'] != '') || ($soap_sess['diagnosa_a'] != '') || ($soap_sess['diagnosa_p'] != ''))
		{
			$diagnosa  = "S: ".$soap_sess['diagnosa_s']."\n";
			$diagnosa  .= "O: ".$soap_sess['diagnosa_o']."\n";
			$diagnosa  .= "A: ".$soap_sess['diagnosa_a']."\n";
			$diagnosa  .= "P: ".$soap_sess['diagnosa_p']."\n \n";
				
			$diagnosa  .= "Resep: ".$soap_sess['textarea_2']."\n";
				
			$msg = $this->_write_soap_file($base, $diagnosa, $this->get_var('regpid'));
			}
		//print_r($_SESSION['soap_sess']);
		exit;
	}/*}}}*/
	function sub_pengkajian_rawat_inap_gizi_add($base) /*{{{*/ {
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		// $mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		// if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		// }
		$data['bb_pa'] = $this->get_var('bb_pa');
		$data['lingkar_lengan_pa'] = $this->get_var('lingkar_lengan_pa');
		$data['bb_antropometri'] = $this->get_var('bb_antropometri');
		$data['lingkar_lengan_antropometri'] = $this->get_var('lingkar_lengan_antropometri');
		$data['tinggi_badan'] = $this->get_var('tb');
		$data['tinggi_lutut'] = $this->get_var('tinggi_lutut');
		$data['imt'] = $this->get_var('imt');
		$data['biokimia'] = $this->get_var('biokimia');
		$data['kimia_fisik'] = $this->get_var('kimia_fisik');
		$data['alergi_makanan'] = $this->get_var('alergi_makanan');
		$data['alergi_makanan_note'] = $this->get_var('alergi_makanan_note');
		$data['pola_makan'] = $this->get_var('pola_makan');
		$data['riwayat_personal'] = $this->get_var('riwayat_personal');
		$data['skor_imt'] = $this->get_var('skor_imt');
		$data['skor_kehilangan'] = $this->get_var('skor_kehilangan');
		$data['skor_efek_penyakit'] = $this->get_var('skor_efek_penyakit');

		$sql = "SELECT * FROM patient_kajian_gizi WHERE 1=2";
		$rs = $base->dbQuery($sql);
		$sqlu = $base->db->getInsertSQL($rs, $data);
		$ok = $base->dbQuery($sqlu);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_gizi&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_catatan_terintegrasi($base) /*{{{*/ {

		 // if ($_SESSION['userdata']->pid == 1)$base->db->debug = true;

		//cek waktu
		//$awal = $this->myutime();
		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_catatan_terintegrasi.html');
		$tpl->defineDynamicBlock(array('row'));
		$pid = $this->get_var('pid');
		$user_login = $_SESSION['userdata']->pid;

		$sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
		$rs = $base->dbquery($sql);
		//soap session
		$soap_sess = $_SESSION['soap_ct_sess'][$regpid];
		if ($this->get_var('save_soap') == 'yes') {
			$diagnosa_s = "";
			$diagnosa_o = "";
			$diagnosa_a = "";
			$diagnosa_p = "";
			unset($_SESSION['soap_ct_sess'][$regpid]);
		} else {
			$diagnosa_s = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
			$diagnosa_o = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
			$diagnosa_a = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
			$diagnosa_p = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
		}
		//
		$fisioterapi = $base->dbGetOne("SELECT COUNT(*) FROM web_users WHERE pid = $user_login AND webgroups SIMILAR TO (SELECT data from configs WHERE  confname = 'is_fisioterapi')");
		$farmasi = $base->dbGetOne("SELECT COUNT(*) FROM web_users WHERE pid = $user_login AND webgroups SIMILAR TO (SELECT data from configs WHERE  confname = 'is_farmasi')");
		$gizi = $base->dbGetOne("SELECT COUNT(*) FROM web_users WHERE pid = $user_login AND webgroups SIMILAR TO (SELECT data from configs WHERE  confname = 'is_gizi')");
		$udokter = $_SESSION['userdata']->is_dokter;
		$uperawat = $_SESSION['userdata']->is_perawat;

		if ($user_login == 1) {
			$tpl->assign('SOAP_TITLE','ADMIN');
			$tpl->assign('jenis_soap','admin');
			$tpl->assign('MOD','ranap_pengkajian_dokter_soap_add');
		}elseif($fisioterapi == 1) {
			$tpl->assign('SOAP_TITLE','FISIOTERAPI');
			$tpl->assign('jenis_soap','fisio');
			$tpl->assign('MOD','ranap_pengkajian_perawat_soap_add&is_fisioterapi=t');
		}elseif($farmasi == 1) {
			$tpl->assign('SOAP_TITLE','FARMASI');
			$tpl->assign('jenis_soap','farmasi');
			$tpl->assign('MOD','ranap_pengkajian_perawat_soap_add&is_farmasi=t');
		}elseif($gizi == 1) {
			$tpl->assign('SOAP_TITLE','GIZI');
			$tpl->assign('jenis_soap','gizi');
			$tpl->assign('MOD','ranap_pengkajian_perawat_soap_add&is_gizi=t');
		}elseif($udokter == 't') {
			$tpl->assign('SOAP_TITLE','DOKTER');
			$tpl->assign('jenis_soap','dokter');
			$tpl->assign('MOD','ranap_pengkajian_dokter_soap_add');
		}elseif($uperawat == 't') {
			$tpl->assign('SOAP_TITLE','PERAWAT');
			$tpl->assign('jenis_soap','perawat');
			$tpl->assign('MOD','ranap_pengkajian_perawat_soap_add&is_perawat=t');
		}else{
			$tpl->assign(array(
				'SOAP_TITLE' => '',
				'DISPSOAP' => 'none',
			));
		}
		if ($fisioterapi == 1 || $farmasi == 1 || $gizi == 1 || $uperawat == 't') {
			$tpl->assign(array(
				'cat_s' => 'cat_perawat_s',
				'cat_o' => 'cat_perawat_o',
				'cat_a' => 'cat_perawat_a',
				'cat_p' => 'cat_perawat_p',
			));
		}elseif ($udokter = 't') {
			$tpl->assign(array(
				'cat_s' => 'cat_dokter_s',
				'cat_o' => 'cat_dokter_o',
				'cat_a' => 'cat_dokter_a',
				'cat_p' => 'cat_dokter_p',
			));
		}
		$tpl->assign(array(
			'TITLE' => $base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
			'TANGGAL' => $base->getLang('Tanggal'),
			'WAKTU' => $base->getLang('Waktu'),
			'CATATAN_DOKTER' => $base->getLang('Catatan Dokter'),
			'CATATAN_PERAWAT' => $base->getLang('Catatan Perawat'),
			'DOKTER' => $base->getLang('Dokter'),
			'PERAWAT' => $base->getLang('Perawat'),
			'USE' => $base->getLang('Gunakan Tanda Ini'),
			'TUTUP' => $base->getLang('Tutup'),
			'SAVE' => $base->getLang('Simpan'),
			'SID' => MYSID,
			'DOC_ID' => $doc_id,
			'VMSG' => $button_simpan,
			'cat_s' => $diagnosa_s,
			'cat_o' => $diagnosa_o,
			'cat_a' => $diagnosa_a,
			'cat_p' => $diagnosa_p,
			'REGPID' => $rs->fields['regpid'],
			'PID' => $rs->fields['pid'],
		));

		$sql2 = "SELECT * FROM v_visite WHERE regpid IN
											(" . $regpid . ") AND notes <> 'Entry to system for billing concern'
							ORDER BY tgl DESC";

		#echo '<pre>'.$sql2.'</pre>';
		$rs_dan = $base->dbquery($sql2);
		$rs2 = $base->dbquery($sql2);
		if ($rs2->EOF) {
			$tpl->assign('row', '');
		}
		$parsed = false;
		$started = false;
		$rs_dan->moveNext();
		$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);
		
		$dpjp = $base->dbGetOne("SELECT doctor_id from regpatient where regpid = $regpid");
		while (!$rs2->EOF) {
			$started = true;
			$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);

			// Verifikasi dokter dpjp
			$is_verified_p = $base->dbGetOne("SELECT is_verified from ops_catper where catperid = {$rs2->fields['rowid']} ");
			$intruksi_p = $base->dbGetOne("SELECT intruksi from ops_catper where catperid = {$rs2->fields['rowid']} ");
			$is_verified_d = $base->dbGetOne("SELECT is_verified from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
			$is_doctor = $base->dbGetone("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
			#if ($is_verified_p == 'f' || $is_verified_d == 'f' && ($_SESSION['userdata']->pid==$dpjp || $_SESSION['userdata']->is_admin)) {
			if (($is_verified_p == 'f' || $is_verified_d == 'f') && ($is_doctor == 't' || $_SESSION['userdata']->is_admin == 't' || $_SESSION['userdata']->pid == 1) && $intruksi_p != '') {
				$btn_verifikasi_soap_perawat = '<input name="bVerifikasi" type="button" id="bVerifikasi" value="Verifikasi" onClick="if(confirm(\'Verifikasi data ini ?\')) window.location.replace(\'?mod=ranap_pengkajian&cmd=verifikasi_soap&is_perawat=t&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';	
				#$btn_verifikasi_soap_dokter = '<input name="bVerifikasi" type="button" id="bVerifikasi" value="Verifikasi" onClick="if(confirm(\'Verifikasi data ini ?\')) window.location.replace(\'?mod=ranap_pengkajian&cmd=verifikasi_soap&is_dokter=t&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';	
				$verifikasi_soap_dokter = '';
				$verifikasi_soap_perawat = '';
			}
			if($is_verified_p == 't'){
				$verified_id = $base->dbGetOne("SELECT verified_id from ops_catper where catperid = {$rs2->fields['rowid']} ");
				$verified_time = $base->dbGetOne("SELECT verified_time from ops_catper where catperid = {$rs2->fields['rowid']} ");
				$verified_name = $base->dbGetOne("SELECT name_real from person where pid = $verified_id ");
				$verifikasi_soap_perawat = '<div class="notes-info"><div class="floats full"><div><i class="fa fa-calendar-o"></i> '.date('d-m-Y', strtotime($verified_time)).' <i class="fa fa-clock-o"></i> '.date('H:i:s ', strtotime($verified_time)).'</div><label for="">Diverifikasi Oleh :</label><strong>'.$verified_name.'</strong></div></div>';
				$btn_verifikasi_soap_perawat = '';
				// $verifikasi_soap_perawat = '<br><strong>   Verified By :</strong> <em>'.$verified_name.'</em><strong>('.date('d-m-Y H:i:s ', strtotime($verified_time)).')</strong>';
			}
			if ($is_verified_d == 't') {
				$verified_id_d = $base->dbGetOne("SELECT verified_id from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
				$verified_time_d = $base->dbGetOne("SELECT verified_time from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
				$verified_name_d = $base->dbGetOne("SELECT name_real from person where pid = $verified_id_d ");
				$verifikasi_soap_dokter = '<div class="notes-info"><div class="floats full"><div><i class="fa fa-calendar-o"></i> '.date('d-m-Y', strtotime($verified_time_d)).' <i class="fa fa-clock-o"></i> '.date('H:i:s ', strtotime($verified_time_d)).'</div><label for="">Diverifikasi Oleh :</label><strong>'.$verified_name_d.'</strong></div></div>';
				$btn_verifikasi_soap_dokter = '';
				// $verifikasi_soap_dokter = '<br><strong>   Verified By :</strong> <em>'.$verified_name_d.'</em><strong>('.date('d-m-Y H:i:s ', strtotime($verified_time_d)).')</strong>';
			}
			/*if ($_SESSION['userdata']->pid!=$dpjp && $_SESSION['userdata']->pid!=1) {
				$btn_verifikasi_soap_dokter = '';
				$btn_verifikasi_soap_perawat = '';
			}*/

			/*if ($is_doctor != 't' || $_SESSION['userdata']->is_admin == 'f' || $_SESSION['userdata']->pid != 1) {
				$btn_verifikasi_soap_dokter = '';
				$btn_verifikasi_soap_perawat = '';
			}*/

			if ($rs2->fields['is_kunjungan'] == 't') //Brarti data soap dokter
			{
				$soap_dok .= '<form action=""><div class="notes-title"><div class="function">'.$btn_verifikasi_soap_dokter;
				if ($_SESSION['userdata']->is_admin == 't') 
				{
					$soap_dok .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				}

				$soap_dok .= '</div><strong>' . $rs2->fields['nama'] . '</strong><div class="user-title"><div class="time"><i class="fa fa-clock-o"></i> ' . substr($rs2->fields['tgl'], 11, 5) .'</div>Dokter</div></div>';
				$soap_dok .= '<span class=\'shows\'><i class=\'fa fa-pencil-square\'></i> Toggle S.O.A.P</span>'.$rs2->fields['notes'].$verifikasi_soap_dokter;
				// $soap_dok .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				// '<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				// $rs2->fields['input_by'] .'('.$rs2->fields['tipe'].')</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong>';
				// $soap_dok .= $verifikasi_soap_dokter;
				// if ($_SESSION['userdata']->is_admin == 't')$soap_dok .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				

				$soap_dok .= "</form>";
				// $tpl->assign('VWARNA','#FDFDE3');
			} else //Brarti data catatan perawat
			{
				$notes_per .= '<form action=""><div class="notes-title"><div class="function">'.$btn_verifikasi_soap_perawat;
				if ($_SESSION['userdata']->is_admin == 't') 
				{
					$notes_per .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				}
				$notes_per .= '</div><strong>' . $rs2->fields['nama'] . '</strong><div class="user-title"><div class="time"><i class="fa fa-clock-o"></i> ' . substr($rs2->fields['tgl'], 11, 5) .'</div>'.$rs2->fields['tipe'].'</div></div>';
				$notes_per .= '<span class=\'shows\'><i class=\'fa fa-pencil-square\'></i> Toggle S.O.A.P</span>'.$rs2->fields['notes'].$verifikasi_soap_perawat;
				// $notes_per .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				// $rs2->fields['notes'] .
				// '<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				// $rs2->fields['input_by'] . '('.$rs2->fields['tipe'].')</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong>';
				// $notes_per .= $verifikasi_soap_perawat;
				// if ($_SESSION['userdata']->is_admin == 't') {
				// 	$notes_per .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				// }
				$notes_per .=	"</form>";
					// $tpl->assign('VWARNA','#FFCEFF');
			}

			if ($d->dbtstamp2string($rs2->fields['tgl']) != $nextTgl) {
				$tpl->assignDynamic('row', array(
					'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
					'TIME' => substr($rs2->fields['tgl'], 11, 5),
					'VPERAWAT' => $nama_per,
					'VCATATAN_PERAWAT' => nl2br($notes_per),
					'VDOKTER' => $nama_dok,
					'VCATATAN_DOKTER' => nl2br($soap_dok),
					'ENTRY' => '',
					'VENTRY' => '',
				));
				$tpl->parseConcatDynamic('row');
				$nama_dok = '';
				$soap_dok = '';
				$nama_per = '';
				$notes_per = '';
				$parsed = true;
			} else {
				$parsed = false;
			}
			$rs2->moveNext();
			$rs_dan->moveNext();
		}
		if ($parsed == false && $started == true) {
			$tpl->assignDynamic('row', array(
				'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
				'TIME' => substr($rs2->fields['tgl'], 11, 5),
				'VPERAWAT' => $nama_per,
				'VCATATAN_PERAWAT' => '<table border="3"><tr><td>' . nl2br($notes_per) . '</td></tr></table>',
				'VDOKTER' => $nama_dok,
				'VCATATAN_DOKTER' => '<table><tr><td>' . nl2br($soap_dok) . '</td></tr></table>',
				'ENTRY' => $base->getLang('Entry To System By : '),
				'VENTRY' => $rs2->fields['input_by'],
			));
			$tpl->parseConcatDynamic('row');
		}
		/* --------------------------------- END New while by dadan --------------------------------- */

		//select dokter
		if ($doc_id == '') {
			$doc_id = $_SESSION['userdata']->pid;
		}

		$sql = ("select nama,pid from list_dokter order by nama");
		$rs_dok = $base->dbquery($sql);
		$tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" ' . $combo_dokter . ' '));

		// cek yang login apakah dokter, kalo dokter tutup SOAP NURSE, dokter jgn combo
		$rs_dok2 = $base->dbquery("SELECT is_doctor,name_real FROM person WHERE pid = " . $_SESSION['userdata']->pid);
		$is_doctor = $rs_dok2->fields['is_doctor'];
		$nama_doc = $rs_dok2->fields['name_real'];
		if ($is_doctor == 't') {
			$width_soap_doctor = 'width="100%"';
			$show_soap_nurse = 'width="0" style="visibility:hidden"';
			$tpl->assign('VDOC', '<input type="hidden" name="doc_id" id="doc_id" size="20" value="' . $doc_id . '" />
															Dokter : ' . $nama_doc . ' ');
		} else {
			$width_soap_doctor = 'width="50%"';
			$show_soap_nurse = 'width="50%"';
		}
		$tpl->assign(array(
			'SHOW_SOAP_NURSE' => $show_soap_nurse,
			'WIDTH_SOAP_DOCTOR' => $width_soap_doctor,
		));

		// select perawat
		if ($per_id == '') {
			$per_id = $_SESSION['userdata']->pid;
		}

		$sql = ("SELECT z.name_real AS perawat,z.pid FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid");
		$rs_nurse = $base->dbquery($sql);
		$tpl->assign('VNURSE', $rs_nurse->getmenu2('perawat_id', $per_id, true, false, 0, 'class="textbox"'));

		$sqi = "SELECT weight, height, pr, bmi, rr, temperatur, bp, alergi, head_circumference, obt_alergi
		  			FROM general WHERE regpid='$regpid' ORDER BY genid DESC LIMIT 1";
		$ri = $base->dbQuery($sqi);

		$tpl->assign(array(
			'weight' => $ri->fields['weight'],
			'height' => $ri->fields['height'],
			'pr' => $ri->fields['pr'],
			'bmi' => $ri->fields['bmi'],
			'rr' => $ri->fields['rr'],
			'bp' => $ri->fields['bp'],
			'temperature' => $ri->fields['temperature'],
			'alergi' => $ri->fields['alergi'],
			'head_circumference' => $ri->fields['head_circumference'],
			'obt_alergi' => $ri->fields['obt_alergi'],
		));

		$this->tpl = $tpl;

		//$akhir = $this->myutime();
		//$beda = $akhir - $awal;
		//echo "<b>Time required: $beda</b><br>";

	} /*}}}*/
	function sub_pengkajian_rawat_inap_catatan_terintegrasi_old($base) /*{{{*/ {

		// if ($_SESSION['userdata']->pid == 1) {

		// 	$base->db->debug = true;
		// 	echo "<pre>";
		// 	print_r($this->Q);
		// 	echo "</pre>";
		// }

		//cek waktu
		//$awal = $this->myutime();
		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_catatan_terintegrasi.html');
		$tpl->defineDynamicBlock(array('row'));
		$pid = $this->get_var('pid');

		$sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
		$rs = $base->dbquery($sql);

		$tpl->assign(array(
			'TITLE' => $base->getLang('CATATAN PERKEMBANGAN PASIEN RAWAT INAP'),
			'TANGGAL' => $base->getLang('Tanggal'),
			'WAKTU' => $base->getLang('Waktu'),
			'CATATAN_DOKTER' => $base->getLang('Catatan Dokter'),
			'CATATAN_PERAWAT' => $base->getLang('Catatan Perawat'),
			'DOKTER' => $base->getLang('Dokter'),
			'PERAWAT' => $base->getLang('Perawat'),
			'USE' => $base->getLang('Gunakan Tanda Ini'),
			'TUTUP' => $base->getLang('Tutup'),
			'SAVE' => $base->getLang('Simpan'),
			'SID' => MYSID,
			'DOC_ID' => $doc_id,
			'VMSG' => $button_simpan,
		));

		$tpl->assign(array(
			'REGPID' => $rs->fields['regpid'],
			'PID' => $rs->fields['pid'],
		));
		$sql2 = "SELECT * FROM v_visite WHERE regpid IN
											(" . $regpid . ") AND notes <> 'Entry to system for billing concern'
							ORDER BY tgl DESC";

		//echo '<pre>'.$sql2.'</pre>';
		$rs_dan = $base->dbquery($sql2);
		$rs2 = $base->dbquery($sql2);
		if ($rs2->EOF) {
			$tpl->assign('row', '');
		}
		$parsed = false;
		$started = false;
		$rs_dan->moveNext();
		$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);
		
		$dpjp = $base->dbGetOne("SELECT doctor_id from regpatient where regpid = $regpid");
		while (!$rs2->EOF) {
			$started = true;
			$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);

			// Verifikasi dokter dpjp
			$is_verified_p = $base->dbGetOne("SELECT is_verified from ops_catper where catperid = {$rs2->fields['rowid']} ");
			$is_verified_d = $base->dbGetOne("SELECT is_verified from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
			//jika soap belum di verifikasi dpjp
			if ($is_verified_p == 'f' || $is_verified_d == 'f' && ($_SESSION['userdata']->pid==$dpjp || $_SESSION['userdata']->is_admin)) {
				$verifikasi_soap_perawat = '<input name="bVerifikasi" type="button" id="bVerifikasi" value="Verifikasi DPJP" onClick="if(confirm(\'Verifikasi data ini ?\')) window.location.replace(\'?mod=ranap_pengkajian&cmd=verifikasi_soap&is_perawat=t&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';	
				$verifikasi_soap_dokter = '<input name="bVerifikasi" type="button" id="bVerifikasi" value="Verifikasi DPJP" onClick="if(confirm(\'Verifikasi data ini ?\')) window.location.replace(\'?mod=ranap_pengkajian&cmd=verifikasi_soap&is_dokter=t&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';	
			}
			if($is_verified_p == 't'){
				$verified_id = $base->dbGetOne("SELECT verified_id from ops_catper where catperid = {$rs2->fields['rowid']} ");
				$verified_time = $base->dbGetOne("SELECT verified_time from ops_catper where catperid = {$rs2->fields['rowid']} ");
				$verified_name = $base->dbGetOne("SELECT name_real from person where pid = $verified_id ");
				$verifikasi_soap_perawat = '<br><strong>   Verified By :</strong> <em>'.$verified_name.'</em><strong>('.date('d-m-Y H:i:s ', strtotime($verified_time)).')</strong>';
			}
			if ($is_verified_d == 't') {
				$verified_id_d = $base->dbGetOne("SELECT verified_id from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
				$verified_time_d = $base->dbGetOne("SELECT verified_time from kunjungan_dokter where kdid = {$rs2->fields['rowid']} ");
				$verified_name_d = $base->dbGetOne("SELECT name_real from person where pid = $verified_id_d ");
				$verifikasi_soap_dokter = '<br><strong>   Verified By :</strong> <em>'.$verified_name_d.'</em><strong>('.date('d-m-Y H:i:s ', strtotime($verified_time_d)).')</strong>';
			}

			if ($rs2->fields['is_kunjungan'] == 't') //Brarti data soap dokter
			{
				$soap_dok .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				$rs2->fields['notes'] .
				'<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				$rs2->fields['input_by'] .'('.$rs2->fields['tipe'].')</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong>';
				$soap_dok .= $verifikasi_soap_dokter;
				if ($_SESSION['userdata']->is_admin == 't') {
					$soap_dok .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				}

				$soap_dok .= "</form>";
				$tpl->assign('VWARNA','#FDFDE3');
			} else //Brarti data catatan perawat
			{
				$notes_per .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				$rs2->fields['notes'] .
				'<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				$rs2->fields['input_by'] . '('.$rs2->fields['tipe'].')</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong>';
				$notes_per .= $verifikasi_soap_perawat;
				if ($_SESSION['userdata']->is_admin == 't') {
					$notes_per .= '<input name="bDel" type="button" id="bDel" value="Hapus" style="margin-left:10px" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				}
				$notes_per .=	"</form>";
					$tpl->assign('VWARNA','#FFCEFF');
			}

			if ($d->dbtstamp2string($rs2->fields['tgl']) != $nextTgl) {
				$tpl->assignDynamic('row', array(
					'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
					'TIME' => substr($rs2->fields['tgl'], 11, 5),
					'VPERAWAT' => $nama_per,
					'VCATATAN_PERAWAT' => nl2br($notes_per),
					'VDOKTER' => $nama_dok,
					'VCATATAN_DOKTER' => nl2br($soap_dok),
					'ENTRY' => '',
					'VENTRY' => '',
				));
				$tpl->parseConcatDynamic('row');
				$nama_dok = '';
				$soap_dok = '';
				$nama_per = '';
				$notes_per = '';
				$parsed = true;
			} else {
				$parsed = false;
			}
			$rs2->moveNext();
			$rs_dan->moveNext();
		}
		if ($parsed == false && $started == true) {
			$tpl->assignDynamic('row', array(
				'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
				'TIME' => substr($rs2->fields['tgl'], 11, 5),
				'VPERAWAT' => $nama_per,
				'VCATATAN_PERAWAT' => '<table border="3"><tr><td>' . nl2br($notes_per) . '</td></tr></table>',
				'VDOKTER' => $nama_dok,
				'VCATATAN_DOKTER' => '<table><tr><td>' . nl2br($soap_dok) . '</td></tr></table>',
				'ENTRY' => $base->getLang('Entry To System By : '),
				'VENTRY' => $rs2->fields['input_by'],
			));
			$tpl->parseConcatDynamic('row');
		}
		/* --------------------------------- END New while by dadan --------------------------------- */

		//select dokter
		if ($doc_id == '') {
			$doc_id = $_SESSION['userdata']->pid;
		}

		$sql = ("select nama,pid from list_dokter order by nama");
		$rs_dok = $base->dbquery($sql);
		$tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" ' . $combo_dokter . ' '));

		// cek yang login apakah dokter, kalo dokter tutup SOAP NURSE, dokter jgn combo
		$rs_dok2 = $base->dbquery("SELECT is_doctor,name_real FROM person WHERE pid = " . $_SESSION['userdata']->pid);
		$is_doctor = $rs_dok2->fields['is_doctor'];
		$nama_doc = $rs_dok2->fields['name_real'];
		if ($is_doctor == 't') {
			$width_soap_doctor = 'width="100%"';
			$show_soap_nurse = 'width="0" style="visibility:hidden"';
			$tpl->assign('VDOC', '<input type="hidden" name="doc_id" id="doc_id" size="20" value="' . $doc_id . '" />
															Dokter : ' . $nama_doc . ' ');
		} else {
			$width_soap_doctor = 'width="50%"';
			$show_soap_nurse = 'width="50%"';
		}
		$tpl->assign(array(
			'SHOW_SOAP_NURSE' => $show_soap_nurse,
			'WIDTH_SOAP_DOCTOR' => $width_soap_doctor,
		));

		// select perawat
		if ($per_id == '') {
			$per_id = $_SESSION['userdata']->pid;
		}

		$sql = ("SELECT z.name_real AS perawat,z.pid FROM person z,emp y WHERE z.is_nurse='t' AND z.pid=y.pid");
		$rs_nurse = $base->dbquery($sql);
		$tpl->assign('VNURSE', $rs_nurse->getmenu2('perawat_id', $per_id, true, false, 0, 'class="textbox"'));

		$sqi = "SELECT weight, height, pr, bmi, rr, temperatur, bp, alergi, head_circumference, obt_alergi
		  			FROM general WHERE regpid='$regpid' ORDER BY genid DESC LIMIT 1";
		$ri = $base->dbQuery($sqi);

		$tpl->assign(array(
			'weight' => $ri->fields['weight'],
			'height' => $ri->fields['height'],
			'pr' => $ri->fields['pr'],
			'bmi' => $ri->fields['bmi'],
			'rr' => $ri->fields['rr'],
			'bp' => $ri->fields['bp'],
			'temperature' => $ri->fields['temperature'],
			'alergi' => $ri->fields['alergi'],
			'head_circumference' => $ri->fields['head_circumference'],
			'obt_alergi' => $ri->fields['obt_alergi'],
		));

		$this->tpl = $tpl;

		//$akhir = $this->myutime();
		//$beda = $akhir - $awal;
		//echo "<b>Time required: $beda</b><br>";

	} /*}}}*/
	//-------------------------------------------
	//---------- Catatan perkembangan -----------
	//-------------------------------------------

	function sub_patient_keseimbangan_cairan ($base) /*{{{*/
  	{
		// $base->db->debug = true;
	  	$is_print = $this->get_var('is_print');
	    if ($is_print != 't')
	        $tpl = $base->_get_tpl('ranap_keseimbangan_cairan.html');
	    else
	        $tpl = $base->_get_tpl('keseimbangan_cairan_prn.html');

		$d = New DateParse;
		$tpl->defineDynamicBlock('row');
	  	$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jam = $this->get_var('jam');
	    $day = $this->get_var('d');

		if ($day) $m = $this->get_var('m');
	    if (!$day) $day = date("d");
	    if ($m) $y = $this->get_var('y');
	    if (!$m) $m = date("m");
	    if ($y) $tgl_reg = $y.'-'.$m.'-'.$day;
	    if (!$y) $y = date("Y");

		$tstamp = mktime(date('G'), 0, 0, $m, $day, $y);
		$tgl_key = date('Y-m-d', $tstamp);

		$i = 1;
      	$jam = 7;
      	$sqgraph = '';
      	$asyik = 0;
      	$rindu = 0;
		while ($i <= 24)
		{
			$sql = "SELECT all_describe FROM kesembangan_cairan WHERE DATE(create_time) = '$tgl_key' AND id_jam = '$i' AND regpid = '$regpid'";
	        $all_describe = $base->dbGetOne($sql);

	        $dc = unserialize($all_describe);
	        $vjam = str_replace('00:00', '24:00', date("H:i", mktime($jam++, 0, 0, date("m"), date("d"), date("Y"))));
	        $intake = @floatval($dc[0]) + @floatval($dc[1]);
	        $output = @floatval($dc[2]) + @floatval($dc[3]) + @floatval($dc[4]) + @floatval($dc[5]) + @floatval($dc[6]) + @floatval($dc[7]) + @floatval($dc[8]);
	        $parenteral = @floatval($dc[11]) + @floatval($dc[14]) + @floatval($dc[17]) + @floatval($dc[20]) + @floatval($dc[23]);
	        $kesembangan_cairan = $intake - $output + $parenteral;

			$tpl->assignDynamic('row', array(
				'JAM'		=> $i,
				'VJAM'      => $vjam,
				'VTGL'      => $tgl_key,
				'I1'        => $dc[0],
				'I2'        => $dc[1],
				'O1'        => $dc[2],
				'O2'        => $dc[3],
				'O3'        => $dc[4],
				'O4'        => $dc[5],
				'O5'        => $dc[6],
				'O6'        => $dc[7],
				'O7'		=> $dc[8],
				'IC1'       => $dc[9],
				'IC2'		=> $dc[10],
				'IC3'  	    => $dc[11],
				'IIC1'      => $dc[12],
				'IIC2' 	    => $dc[13],
				'IIC3'      => $dc[14],
				'IIIC1'	    => $dc[15],
				'IIIC2'     => $dc[16],
				'IIIC3'     => $dc[17],
				'IVC1'      => $dc[18],
				'IVC2' 	    => $dc[19],
				'IVC3'      => $dc[20],
				'VC1'		=> $dc[21],
				'VC2'       => $dc[22],
				'VC3'       => $dc[23],
				'McDonald'	=> $kesembangan_cairan,
				'KET'		=> $dc[24],
			));

			$graph_k_cairan = $kesembangan_cairan;
        	$sqgraph .= " SELECT $x AS id, $graph_k_cairan AS jumlah, '$vjam' AS jam UNION ALL";

			// B: TOTAL PER 8 JAM
	        if ($asyik == 0)
	        {
	          	$subtot = $kesembangan_cairan > 0 ? $kesembangan_cairan : 0;
	          	$rindu = 1;
	        }

	        if ($asyik == 7)
	        {
	          	$ribbon = '<tr>
	                        	<td colspan="20"><b><i>TOTAL</i></b></td>
	                        	<td align="center">'.$subtot.'</td>
	                        	<td colspan="4">&nbsp;</td>
	                      	</tr>';

	          	$asyik = 0;
	          	$sub_kesembangan_cairan[$x] = $subtot;
	          	$x++;
	        }
	        else
	        {
	          	if ($rindu == 1) $rindu = 2;
	          	else $subtot += $kesembangan_cairan;

	          	$asyik++;
	        }

	        $tpl->assignDynamic('row', array(
	          	'RIBBON'  => $ribbon
	        ));

	        $ribbon = '';
	        // E: TOTAL PER 8 JAM

	        $i++;

	        $tpl->parseConcatDynamic('row');
		}

		$sql = "SELECT * FROM kesembangan_cairan_title WHERE regpid = ".$regpid;
	    $nama_cairan = $base->dbQuery($sql);

	    // B: TOTAL ALL
		$kfc = 0;
	    $oded = 0;
	    $yana = 0;
	    foreach ($sub_kesembangan_cairan as $k => $v)
	    {
	        if ($oded == 0)
	        {
	          	$kfc = $v > 0 ? $v : 0;
	          	$yana = 1;
	        }

	        if ($oded == 7)
	        {
	          	$oded = 0;
	          	$x++;
	        }
	        else
	        {
	          	if ($yana == 1) $yana = 2;
	          	else $kfc += $v;

	          	$oded++;
	        }
	    }
	    // E: TOTAL ALL

		$tpl->assign(array(
			'CAIRANA'						=> $nama_cairan->fields['cairan_a'],
			'CAIRANB'						=> $nama_cairan->fields['cairan_b'],
			'CAIRANC'						=> $nama_cairan->fields['cairan_c'],
			'CAIRAND'						=> $nama_cairan->fields['cairan_d'],
			'CAIRANE'						=> $nama_cairan->fields['cairan_e'],
			'TGL'							=> $tgls,
			'KFC'                         	=> $kfc,
			'CARI'							=> $base->getLang('Cari'),
			'Tanggal'						=> $base->getLang('Tanggal'),
			'No. Rekam Medis'				=> $base->getLang('No. Rekam Medis'),
			'No. Registrasi'				=> $base->getLang('No. Registrasi'),
			'Nama'							=> $base->getLang('Nama'),
			'Tgl. Lahir'					=> $base->getLang('Tgl. Lahir'),
			'Alamat'						=> $base->getLang('Alamat'),
			'Ruangan / Kelas'				=> $base->getLang('Paviliun / Bangsal'),
			'JAM'							=> $base->getLang('Jam'),
			'INTAKE'						=> $base->getLang('INTAKE'),
			'OUTPUT'						=> $base->getLang('OUTPUT'),
			'PARENTAL'						=> $base->getLang('PARENATAL'),
			'CAIRAN'						=> $base->getLang('Cairan'),
			'M<br>I<br>N<br>U<br>M'			=> $base->getLang('M<br>I<br>N<br>U<br>M'),
			'S<br>O<br>N<br>D<br>E'			=> $base->getLang('S<br>O<br>N<br>D<br>E'),
			'U<br>R<br>I<br>N'				=> $base->getLang('U<br>R<br>I<br>N'),
			'D<br>R<br>A<br>I<br>N'			=> $base->getLang('D<br>R<br>A<br>I<br>N'),
			'M<br>U<br>N<br>T<br>A<br>H'	=> $base->getLang('M<br>U<br>N<br>T<br>A<br>H'),
			'I<br>W<br>L'					=> $base->getLang('I<br>W<br>L'),
			'Keterangan dan Nama Perawat'	=> $base->getLang('Keterangan dan Nama Perawat'),
			'VREGPID'						=> $regpid,
			'VPID'							=> $pid,
			'Total'							=> $base->getLang('TOTAL'),
			'Keseimbangan Cairan'			=> $base->getLang('Keseimbangan Cairan'),
			'TITLE'     					=> $base->getLAng('Grafik Keseimbangan'),
			'V_NOW'         				=> $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
			'V_COMP_CITY'                 	=> $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'"),
			'NOREG'         				=> $this->get_admit_id($regpid),
			'NORM'          				=> $this->get_medical_record_id($pid),
			'PASIEN'                      	=> $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$pid),
			'SID'							=>	MYSID,
		));

		$tpl->assign('GRAFIK MA MEN', $this->_graph_keseimbangan_cairan($base, $sqgraph), 'template');

	  	$this->tpl = $tpl;
  	} /*}}}*/

	function _graph_keseimbangan_cairan($base, $sqgraph)/*{{{*/
	  {
	  	$tpl = $base->_get_tpl('one_var.html');
		$search = $this->get_var('Submit');
		if($search=='Search')
		{		
			loadClass('jpgraph');		
			$sql = substr($sqgraph, 0, -10);
			#$base->db->debug = true;
			$data = new JPGraph;
			$data->rawdata->tipe = "3dpie";
			$data->rawdata->title = "".$base->getLang('Perbandingan Kunjungan Poliklinik thn')." $y";
			$data->rawdata->ytitle = "";
			$data->rawdata->ydata = array();
			$data->rawdata->ydata = $graph_jam;
			$data->rawdata->xdata = $graph_k_cairan;
			$data->rawdata->ytitle = "".$base->getLang('Jumlah Kunjungan')."";
			$data->add_sql($sql,$base,false); //$data->add_sql($sqlc,$base,true);
			$data->rawdata->margin = array(40,40,10,40);
			$data->rawdata->center = 0.35;
			$data->rawdata->size = 0.5;
			$data->rawdata->angle = 65;
			//   $data->rawdata->theme = 'sand';
			$data->rawdata->imgsize = array(780,310);
			$data->rawdata->tick = 4;
			$tpl->Assign(array(
				'ONE'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
			));		
			#$tpl->assign('ONE','');
		}
		else
		{
			$tpl->assign('ONE','');
		}
	  	return $tpl;
	  }/*}}}*/
	  function sub_patient_list_ops_select_diagnosa_perawat(&$base)/*{{{*/
	  {	
	  	// $base->db->debug=true;
        $mod = $this->get_var('mod');
        $regpid = @intval($this->get_var('regpid'));
        $pid = @intval($this->get_var('pid'));
		$popup = $this->get_var('popup');
        $d = new dateparse;
        //last modifikasi icep 290413
        $is_print	= $this->get_var('is_print');
        //echo $is_print;
        if($is_print!='t')
            $tpl = &$base->_get_tpl('laporan_perawat_ranap.html');
        else
            $tpl = &$base->_get_tpl('laporan_perawat_prn.html');
        
        $tpl->defineDynamicBlock('row');
		
		// Disabling page form
        $regpid_user = $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
        if ($regpid < $regpid_user) {
            $tpl->assign('DISABLE','onload="return disable_formSOAP(document.frm);"');
        } else {
            $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
        }
		
		//TODO: sementara
        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
		
		$sqnurse = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
		$rnurse = $base->dbQuery($sqnurse);
		$nurse = $rnurse->getMenu2('pid_nurse', $_SESSION['userdata']->pid, true, false,0, ' class="textbox" id="pid_nurse"');		
		
		//tambahan untuk Shift (antio)
		$sqls = "select '".$base->getLang('Pagi')."' as shift, '1' as kd_shift UNION 
	   	    	select '".$base->getLang('Sore')."' as shift, '2' as kd_shift UNION					
				select '".$base->getLang('Malam')."' as shift, '3' as kd_shift  UNION
				select '".$base->getLang('Middle')."' as shift, '4' as kd_shift
		    	ORDER BY kd_shift";
    	$rp = $base->dbQuery($sqls);
    	$shiftid = $rp->getMenu2('kd_shift',$this->get_var('shift'),true,false,0,'class="textbox" id="kd_shift"');
		//---------------------
		
		if($mod == 'patient_outpatient_ops_select_diagnosa_perawat') $tipe_rawat = 'op';
		else $tipe_rawat = 'ip';
		if($popup=='t'){
			$pop_up ='';
		}else{
			$pop_up='none';
		}
		
		$tpl->assign(array(
			'DATENOW'       => date('d-m-Y',time()),
			'REGPID'        => $regpid,
			'PID'           => $pid,
			'nurse'			=> $nurse,
			//tambahan Shift
			'shift' 		=> $shiftid,
			'TIMENOW'		=> date('H:i',time()),
			'VTIPERAWAT'	=>	$tipe_rawat,
			
			'Catatan_Perawatan'         => $base->getLang('Catatan Perawatan'),
			'No._Registrasi'			=> $base->getLang('No.Registrasi'),
			'Nama_Pasien'				=> $base->getLang('Nama Pasien'),
			'No._RM'					=> $base->getLang('No. RM'),
			'Poly/Unit_Layanan'			=> $base->getLang('Poly/Unit Layanan'),
			'Data_Dasar_Medis'			=> $base->getLang('Data Dasar Medis'),
			'Tanggal'					=> $base->getLang('Tanggal'),
			'Catatan'					=> $base->getLang('SOAP Perawat'),
			'Simpan'					=> $base->getLang('Simpan'),
			'TUTUP'						=> $base->getLang('Tutup'),
			'POPUP'						=> $pop_up,
			'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
            //icep
            'TITLE'     => $base->getLAng('Catatan Perawatan'),
            'V_NOW'         => $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'NOREG'         => $this->get_admit_id($regpid),				
			'NORM'          => $this->get_medical_record_id($pid),
            'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
            'Tindakan'      => $base->getLang('Tindakan Perawat (bila ada)'),
			'vkeluhan_pasien' => $base->dbGetOne("SELECT keluhan_pasien FROM general WHERE regpid::int={$regpid}"),
        ));
		
		// ------------------------------- List Nursing Notes -------------------------------------- //
        $sql = "SELECT a.regpid, a.diag_date, to_char(a.diag_date,'HH24:MI') as jam, " .
                "to_char(a.diag_date,'YYYY-MM-dd') as tanggal, to_char(a.create_time,'dd-MM-YYYY HH24:MI') as tanggalcreate,(SELECT d.name_real FROM person d WHERE d.pid=a.doctor_id) as perawat, ".
                'a.diagnosa, a.is_cat,a.img,a.odid,a.resep,a.create_id, a.tindakan,'.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.create_id) AS entry_by , a.shift as shift '.
                'FROM ops_diagnosa a,regpatient b '.
				"WHERE a.regpid=b.regpid AND b.regpid='{$regpid}' 
						AND a.is_perawat='t'
							order by 	a.diag_date	";
		$rs = $base->dbQuery($sql);
		//echo "<pre>".$sql."</pre>";
		if($rs->EOF) $tpl->assign('row','');
		while(!$rs->EOF)
		{
			$shiftall = array('',$base->getLang('Pagi'),$base->getLang('Sore'),$base->getLang('Malam'),$base->getLang('Middle'));
			
			//$hapus = '<input type="button" class="buttons" name="Button" value="'.$base->getLang('Hapus').'" onClick="if(confirm(\''.$base->getLang('Hapus Data Cat. Perawat').'\')) { window.location.replace(\'?mod=patient_ops&cmd=delete_diagnosa_perawat&pid='.$pid.'&regpid='.$regpid.'&odid='.$rs->fields['odid'].'\'); return true;} else { return false;}">';
			$hapus = '<input type="button" class="buttons" name="Button" value="'.$base->getLang('Hapus').'" onClick="if(confirm(\''.$base->getLang('Hapus Data Cat. Perawat').'\')) { window.location.replace(\'?mod=ranap_pengkajian&cmd=patient_list_ops_delete_diagnosa_perawat&pid='.$pid.'&regpid='.$regpid.'&odid='.$rs->fields['odid'].'&tipe_rawat='.$tipe_rawat.'\'); return true;} else { return false;}">';
            
			$tpl->assignDynamic('row',array(
				'DATE'		=>	$d->dbtstamp2string($rs->fields['tanggal']),
				'TIME'		=>	$rs->fields['jam'],
				'VENTRY'	=>	$rs->fields['entry_by'],
				'C'			=>	$rs->fields['diagnosa'],
                'VTINDAKAN'	=>	$rs->fields['tindakan'],//add icep 300413
                
				'VBGCOLOR'	=>	'bgcolor="#eaf6ec"',
				'HPS'		=>	$hapus,
				'vnurse'	=>	$rs->fields['perawat'],
				//tambahan kolom create date (antio)
				'vctime'	=>  $rs->fields['tanggalcreate'],
				//tambahan kolom shifts (antio)
				'vshift' 	=>  $shiftall[$rs->fields['shift']],
                
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	function sub_patient_list_ops_add_diagnosa_perawat(&$base)/*{{{*/
	{
		//$base->db->debug = true;
        //die('cekicep');
		$rec = $this->P;		
		$tipe_rawat = $this->get_var('tipe_rawat');
		
		$pid = @intval($this->get_var('pid'));
		$regpid = @intval($this->get_var('regpid'));
		$tanggal = $this->get_var('tanggal');
		$tanggal = explode('-', $tanggal);
		$tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0];
		$jam = $this->get_var('jam').':00';
		$datenow = $tanggal.' '.$jam;		
		#$datenow = date('Y-m-d H:i:s', time());
		$rec['odid'] = $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
		$rec['regpid'] = $regpid;
		$rec['diag_date'] = $rec['referrer_diag_date'] = $datenow;
		$rec['diagnosa'] = $this->P['catatan'];
		$rec['modify_id'] = $rec['create_id'] = $_SESSION['userdata']->pid;
        $rec['status_resep'] = 'f';
		$rec['doctor_id'] = $this->get_var('pid_nurse', $_SESSION['userdata']->pid);
		$rec['is_perawat'] = 't';
        $rec['tindakan'] = $this->P['tindakan'];//add icep 300413
		
		//tambahan untuk ID Shift (Antio)
		$rec['shift'] = $this->P['kd_shift'];;
		
		$sql = "select * from ops_diagnosa where 1=2";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec);
            		if($tipe_rawat == 'op') $mod = 'patient_outpatient_ops_select_diagnosa_perawat';
    		else $mod = 'patient_ops_select_diagnosa_perawat';
        // if($this->P['catatan']==''){
        //     		die('<script language="javascript">alert(\''.$base->getLang('Diagnosa Tidak Boleh Kosong').'\');window.location.replace(\'?mod='.$mod.'&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');
        
        //}else if($this->P['kd_shift']==''){
        //    		die('<script language="javascript">alert(\''.$base->getLang('Shift Tidak Boleh Kosong').'\');window.location.replace(\'?mod='.$mod.'&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');
        
        // }else{
    		$base->dbQuery($sqli);
    		//die();		
    		/*die('<script language="javascript">alert(\''.$base->getLang('Cat. Perawatan Berhasil Di-input').'\');window.location.replace(\'?mod=patient_ops_select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');				*/
    			die('<script language="javascript">alert(\''.$base->getLang('Cat. Perawatan Berhasil Di-input').'\');window.location.replace(\'?mod=ranap_patient_ops_select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&page=ranap&{SID}\');</script>');
	   // }
    }/*}}}*/
    function sub_patient_list_ops_delete_diagnosa_perawat(&$base)/*{{{*/
	{
		$odid = @intval($this->get_var('odid'));
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		
		$sql = "delete from ops_diagnosa where odid=".$odid;
		$base->dbQuery($sql);
		
		die('<script language="javascript">window.location.replace(\'?mod=ranap_patient_ops_select_diagnosa_perawat&regpid='.$regpid.'&pid='.$pid.'&{SID}\');</script>');		
    }/*}}}*/
    function sub_patient_list_ops_input_his($base)/*{{{*/
  	{
  		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
        //last modifikasi icep 290413
        $is_print	= $this->get_var('is_print');
        if($is_print!='t')
            $tpl = $base->_get_tpl('ranap_nursing_his_input.html');
        else
            $tpl = $base->_get_tpl('nursing_his_input_prn.html');
		$tpl->defineDynamicBlock(array('row'));
		$pid=$this->get_var('pid');

        $tpl->assign(array(
			'DATENOW'       => date('d-m-Y',time()),
			'VREGPID'        => $regpid,
			'VPID'           => $pid,
			'PID'           => $pid,
			
			'Frekuensi'         		=> $base->getLang('Frekuensi'),
			'Lama'						=> $base->getLang('Lama (Detik)'),
			'HIS_Rekap'					=> $base->getLang('HIS Rekap'),
			'Kekuatan'					=> $base->getLang('Kekuatan'),
			'Relaksasi'					=> $base->getLang('Relaksasi'),
			'Tetesan'					=> $base->getLang('Tetesan'),
			'Tanggal'					=> $base->getLang('Tanggal'),
			'Keterangan'				=> $base->getLang('Catatan'),
			'djj'						=> $base->getLang('DJJ'),
			'Simpan'					=> $base->getLang('Simpan'),
			'Form_Input_HIS'			=> $base->getLang('Input Partograph'),
			'Jam'						=> $base->getLang('Jam'),
			'vtanggal'					=> '',
			'vfrekuensi'				=> '',
			'vlama'						=> '',
			'vkekuatan'					=> '',
			'vrelaksasi'				=> '',
			'vtetesan'					=> '',
			'vdjj'						=> '',
			'vketerangan'				=> '',
			'vjam'						=> '',
            //icep
            'TITLE'     => $base->getLAng('HIS Input'),
            'V_NOW'         => $d->dbtstamp2stringlong(date("Y-m-d H:i:s")),
            'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
            'NOREG'         => $this->get_admit_id($regpid),				
			'NORM'          => $this->get_medical_record_id($pid),
            'PASIEN'        => $base->dbGetOne('SELECT name_real FROM person WHERE pid='.$pid),
			
        ));
		
		// ------------------------------- List Nursing Notes -------------------------------------- //
        $sql = "SELECT a.regpid, a.jam,a.frekuensi,  a.lama, " .
                "to_char(a.tanggal,'YYYY-MM-dd') as tanggal, (SELECT d.name_real FROM person d WHERE d.pid=a.pid) as perawat, ".
                'a.kekuatan, a.relaksasi,a.tetesan,a.djj,a.keterangan,a.pid, '.
                '(SELECT c.login_name FROM web_users c '.
                'WHERE c.pid = a.pid) AS entry_by '.
                'FROM ops_his a  '.
				"WHERE a.regpid='{$regpid}' ";
		
		//$base->db->debug = true; 
		$rs = $base->dbQuery($sql);
		//$base->db->debug = false; 
		if($rs->EOF) $tpl->assign('row','');
		while(!$rs->EOF)
		{
			
			
			$tpl->assignDynamic('row',array(
				'VDATE'			=>	$d->dbtstamp2string($rs->fields['tanggal']),
				'vfrekuensi'	=>	$rs->fields['frekuensi'],
				'vlama'			=>	$rs->fields['lama'],
				'vkekuatan'		=>	$rs->fields['kekuatan'],
				'vrelaksasi'	=>	$rs->fields['relaksasi'],
				'vtetesan'		=>	$rs->fields['tetesan'],
				'vdjj'			=>	$rs->fields['djj'],
				'vnote'			=>	$rs->fields['keterangan'],
				'vnurse'		=>	$rs->fields['perawat'],
				'vhour'			=>	$rs->fields['jam'],
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
  
  
		$this->tpl=$tpl;
  
  	}/*}}}*/

  	function sub_pengkajian_pelayanan_resep($base) /*{{{*/ {
  		$is_print = $this->get_var('is_print');
  		if ($is_print != 't') {
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_pelayanan_resep.html');
  		}else{
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_pelayanan_resep_print.html');
  		}
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;
		
		$sql = "SELECT * FROM askep_farmasi_klinis WHERE pid = '$pid' AND regpid = '$regpid'";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
		$docid = ($rs->fields['docid'] == '') ? $doctor_id : $rs->fields['docid'];

		$tpl->assign(array(
			'KEJELASAN_TULISAN1'	=> ($rs->fields['kejelasan_tulisan'] == 't') ? 'checked="checked"' : '',
			'KEJELASAN_TULISAN2'	=> ($rs->fields['kejelasan_tulisan'] == 'f') ? 'checked="checked"' : '',
			'KET_KEJELASAN_TULISAN' => $rs->fields['ket_kejelasan_tulisan'],
			'TEPAT_PASIEN1'			=> ($rs->fields['tepat_pasien'] == 't') ? 'checked="checked"' : '',
			'TEPAT_PASIEN2'			=> ($rs->fields['tepat_pasien'] == 'f') ? 'checked="checked"' : '',
			'KET_TEPAT_PASIEN' 		=> $rs->fields['ket_tepat_pasien'],
			'TEPAT_INDIKASI1'		=> ($rs->fields['tepat_indikasi'] == 't') ? 'checked="checked"' : '',
			'TEPAT_INDIKASI2'		=> ($rs->fields['tepat_indikasi'] == 'f') ? 'checked="checked"' : '',
			'KET_TEPAT_INDIKASI' 	=> $rs->fields['ket_tepat_indikasi'],
			'TEPAT_OBAT1'			=> ($rs->fields['tepat_obat'] == 't') ? 'checked="checked"' : '',
			'TEPAT_OBAT2'			=> ($rs->fields['tepat_obat'] == 'f') ? 'checked="checked"' : '',
			'KET_TEPAT_OBAT' 		=> $rs->fields['ket_tepat_obat'],
			'TEPAT_RUTE1'			=> ($rs->fields['tepat_rute'] == 't') ? 'checked="checked"' : '',
			'TEPAT_RUTE2'			=> ($rs->fields['tepat_rute'] == 'f') ? 'checked="checked"' : '',
			'KET_TEPAT_RUTE' 		=> $rs->fields['ket_tepat_rute'],
			'TEPAT_WAKTU1'			=> ($rs->fields['tepat_waktu'] == 't') ? 'checked="checked"' : '',
			'TEPAT_WAKTU2'			=> ($rs->fields['tepat_waktu'] == 'f') ? 'checked="checked"' : '',
			'KET_TEPAT_WAKTU' 		=> $rs->fields['ket_tepat_waktu'],
			'DUPLIKASI1'			=> ($rs->fields['duplikasi'] == 't') ? 'checked="checked"' : '',
			'DUPLIKASI2'			=> ($rs->fields['duplikasi'] == 'f') ? 'checked="checked"' : '',
			'KET_DUPLIKASI' 		=> $rs->fields['ket_duplikasi'],
			'ALERGI1'				=> ($rs->fields['alergi'] == 't') ? 'checked="checked"' : '',
			'ALERGI2'				=> ($rs->fields['alergi'] == 'f') ? 'checked="checked"' : '',
			'KET_ALERGI' 			=> $rs->fields['ket_alergi'],
			'INTERAKSI1'			=> ($rs->fields['interaksi'] == 't') ? 'checked="checked"' : '',
			'INTERAKSI2'			=> ($rs->fields['interaksi'] == 'f') ? 'checked="checked"' : '',
			'KET_INTERAKSI' 		=> $rs->fields['ket_interaksi'],
			'KONTRAINDIKASI1'		=> ($rs->fields['kontraindikasi'] == 't') ? 'checked="checked"' : '',
			'KONTRAINDIKASI2'		=> ($rs->fields['kontraindikasi'] == 'f') ? 'checked="checked"' : '',
			'KET_KONTRAINDIKASI' 	=> $rs->fields['ket_kontraindikasi'],
			'NAMA_DOKTER1'			=> ($rs->fields['nama_dokter'] == 't') ? 'checked="checked"' : '',
			'NAMA_DOKTER2'			=> ($rs->fields['nama_dokter'] == 'f') ? 'checked="checked"' : '',
			'KET_NAMA_DOKTER' 		=> $rs->fields['ket_nama_dokter'],
			'SIP1'					=> ($rs->fields['sip'] == 't') ? 'checked="checked"' : '',
			'SIP2'					=> ($rs->fields['sip'] == 'f') ? 'checked="checked"' : '',
			'KET_SIP' 				=> $rs->fields['ket_sip'],
			'PARAF_DOKTER1'			=> ($rs->fields['paraf_dokter'] == 't') ? 'checked="checked"' : '',
			'PARAF_DOKTER2'			=> ($rs->fields['paraf_dokter'] == 'f') ? 'checked="checked"' : '',
			'KET_PARAF_DOKTER' 		=> $rs->fields['ket_paraf_dokter'],
			'TGL_RESEP1'			=> ($rs->fields['tgl_resep'] == 't') ? 'checked="checked"' : '',
			'TGL_RESEP2'			=> ($rs->fields['tgl_resep'] == 'f') ? 'checked="checked"' : '',
			'KET_TGL_RESEP' 		=> $rs->fields['ket_tgl_resep'],
			'KELENGKAPAN_IDENTITAS1'=> ($rs->fields['kelengkapan_identitas'] == 't') ? 'checked="checked"' : '',
			'KELENGKAPAN_IDENTITAS2'=> ($rs->fields['kelengkapan_identitas'] == 'f') ? 'checked="checked"' : '',
			'KET_KELENGKAPAN_IDENTITAS'=> $rs->fields['ket_kelengkapan_identitas'],
			'OBAT_SESUAI1'			=> ($rs->fields['obat_sesuai'] == 't') ? 'checked="checked"' : '',
			'OBAT_SESUAI2'			=> ($rs->fields['obat_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_OBAT_SESUAI' 		=> $rs->fields['ket_obat_sesuai'],
			'JUMLAH_SESUAI1'		=> ($rs->fields['jumlah_sesuai'] == 't') ? 'checked="checked"' : '',
			'JUMLAH_SESUAI2'		=> ($rs->fields['jumlah_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_JUMLAH_SESUAI' 	=> $rs->fields['ket_jumlah_sesuai'],
			'DOSIS_SESUAI1'			=> ($rs->fields['dosis_sesuai'] == 't') ? 'checked="checked"' : '',
			'DOSIS_SESUAI2'			=> ($rs->fields['dosis_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_DOSIS_SESUAI' 		=> $rs->fields['ket_dosis_sesuai'],
			'SEDIAAN_SESUAI1'		=> ($rs->fields['sediaan_sesuai'] == 't') ? 'checked="checked"' : '',
			'SEDIAAN_SESUAI2'		=> ($rs->fields['sediaan_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_SEDIAAN_SESUAI' 	=> $rs->fields['ket_sediaan_sesuai'],
			'WAKTU_SESUAI1'			=> ($rs->fields['waktu_sesuai'] == 't') ? 'checked="checked"' : '',
			'WAKTU_SESUAI2'			=> ($rs->fields['waktu_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_WAKTU_SESUAI' 		=> $rs->fields['ket_waktu_sesuai'],
			'SEDIAAN_SESUAI1'		=> ($rs->fields['sediaan_sesuai'] == 't') ? 'checked="checked"' : '',
			'SEDIAAN_SESUAI2'		=> ($rs->fields['sediaan_sesuai'] == 'f') ? 'checked="checked"' : '',
			'KET_SEDIAAN_SESUAI' 	=> $rs->fields['ket_sediaan_sesuai'],
			'PENELUSURAN_RIWAYAT1'	=> ($rs->fields['penelusuran_riwayat'] == 't') ? 'checked="checked"' : '',
			'PENELUSURAN_RIWAYAT2'	=> ($rs->fields['penelusuran_riwayat'] == 'f') ? 'checked="checked"' : '',
			'KET_PENELUSURAN_RIWAYAT' => $rs->fields['ket_penelusuran_riwayat'],
			'REKONSILIASI_OBAT1'	=> ($rs->fields['rekonsiliasi_obat'] == 't') ? 'checked="checked"' : '',
			'REKONSILIASI_OBAT2'	=> ($rs->fields['rekonsiliasi_obat'] == 'f') ? 'checked="checked"' : '',
			'KET_REKONSILIASI_OBAT' => $rs->fields['ket_rekonsiliasi_obat'],
			'PIO1'					=> ($rs->fields['pio'] == 't') ? 'checked="checked"' : '',
			'PIO2'					=> ($rs->fields['pio'] == 'f') ? 'checked="checked"' : '',
			'KET_PIO' 				=> $rs->fields['ket_pio'],
			'KONSELING1'			=> ($rs->fields['konseling'] == 't') ? 'checked="checked"' : '',
			'KONSELING2'			=> ($rs->fields['konseling'] == 'f') ? 'checked="checked"' : '',
			'KET_KONSELING' 		=> $rs->fields['ket_konseling'],
			'VISITE1'				=> ($rs->fields['visite'] == 't') ? 'checked="checked"' : '',
			'VISITE2'				=> ($rs->fields['visite'] == 'f') ? 'checked="checked"' : '',
			'KET_VISITE' 			=> $rs->fields['ket_visite'],
			'PTO1'					=> ($rs->fields['pio'] == 't') ? 'checked="checked"' : '',
			'PTO2'					=> ($rs->fields['pio'] == 'f') ? 'checked="checked"' : '',
			'KET_PTO' 				=> $rs->fields['ket_pto'],
			'MESO1'					=> ($rs->fields['meso'] == 't') ? 'checked="checked"' : '',
			'MESO2'					=> ($rs->fields['meso'] == 'f') ? 'checked="checked"' : '',
			'KET_MESO' 				=> $rs->fields['ket_meso'],
			'EPO1'					=> ($rs->fields['epo'] == 't') ? 'checked="checked"' : '',
			'EPO2'					=> ($rs->fields['epo'] == 'f') ? 'checked="checked"' : '',
			'KET_EPO' 				=> $rs->fields['ket_epo'],
			'DISPENSING_SEDIAAN1'	=> ($rs->fields['dispensing_sediaan'] == 't') ? 'checked="checked"' : '',
			'DISPENSING_SEDIAAN2'	=> ($rs->fields['dispensing_sediaan'] == 'f') ? 'checked="checked"' : '',
			'KET_DISPENSING_SEDIAAN'=> $rs->fields['ket_dispensing_sediaan'],
			'PKOD1'					=> ($rs->fields['pkod'] == 't') ? 'checked="checked"' : '',
			'PKOD2'					=> ($rs->fields['pkod'] == 'f') ? 'checked="checked"' : '',
			'KET_PKOD' 				=> $rs->fields['ket_pkod'],
			'NAMA'					=> $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'"),
			'CBDOK'					=> $rsd->getMenu2('docid', $docid, false, false, 0, 'class="textbox" id="docid"'),
			'VDOK'					=> $this->_get_doctor_name($base, @intval($docid)),
		));

		$this->tpl = &$tpl;

	} /*}}}*/

  	function sub_pengkajian_rawat_inap_pelayanan_resep_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();
		
		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		
		$data['kejelasan_tulisan'] = $this->get_var('kejelasan');
		$data['ket_kejelasan_tulisan'] = $this->get_var('keterangan_kejelasan');
		$data['tepat_pasien'] = $this->get_var('tepat_pasien');
		$data['ket_tepat_pasien'] = $this->get_var('keterangan_tepat_pasien');
		$data['tepat_indikasi'] = $this->get_var('tepat_indikasi');
		$data['ket_tepat_indikasi'] = $this->get_var('keterangan_tepat_indikasi');
		$data['tepat_obat'] = $this->get_var('tepat_obat');
		$data['ket_tepat_obat'] = $this->get_var('keterangan_tepat_obat');
		$data['tepat_rute'] = $this->get_var('tepat_rute');
		$data['ket_tepat_rute'] = $this->get_var('keterangan_tepat_rute');
		$data['tepat_waktu'] = $this->get_var('tepat_waktu');
		$data['ket_tepat_waktu'] = $this->get_var('keterangan_tepat_waktu');
		$data['duplikasi'] = $this->get_var('duplikasi');
		$data['ket_duplikasi'] = $this->get_var('keterangan_duplikasi');
		$data['alergi'] = $this->get_var('alergi');
		$data['ket_alergi'] = $this->get_var('keterangan_alergi');
		$data['interaksi'] = $this->get_var('interaksi');
		$data['ket_interaksi'] = $this->get_var('keterangan_interaksi');
		$data['kontraindikasi'] = $this->get_var('kontraindikasi');
		$data['ket_kontraindikasi'] = $this->get_var('keterangan_kontraindikasi');
		$data['nama_dokter'] = $this->get_var('nama_dokter');
		$data['ket_nama_dokter'] = $this->get_var('keterangan_nama_dokter');
		$data['sip'] = $this->get_var('sip');
		$data['ket_sip'] = $this->get_var('keterangan_sip');
		$data['paraf_dokter'] = $this->get_var('paraf_dokter');
		$data['ket_paraf_dokter'] = $this->get_var('keterangan_paraf_dokter');
		$data['tgl_resep'] = $this->get_var('tgl_resep');
		$data['ket_tgl_resep'] = $this->get_var('keterangan_tgl_resep');
		$data['kelengkapan_identitas'] = $this->get_var('kelengkapan_identitas');
		$data['ket_kelengkapan_identitas'] = $this->get_var('keterangan_kelengkapan_identitas');
		$data['obat_sesuai'] = $this->get_var('obat_sesuai');
		$data['ket_obat_sesuai'] = $this->get_var('keterangan_obat_sesuai');
		$data['jumlah_sesuai'] = $this->get_var('jumlah_sesuai');
		$data['ket_jumlah_sesuai'] = $this->get_var('keterangan_jumlah_sesuai');
		$data['dosis_sesuai'] = $this->get_var('dosis_sesuai');
		$data['ket_dosis_sesuai'] = $this->get_var('keterangan_dosis_sesuai');
		$data['sediaan_sesuai'] = $this->get_var('sediaan_sesuai');
		$data['ket_sediaan_sesuai'] = $this->get_var('keterangan_sediaan_sesuai');
		$data['waktu_sesuai'] = $this->get_var('waktu_sesuai');
		$data['ket_waktu_sesuai'] = $this->get_var('keterangan_waktu_sesuai');
		$data['penelusuran_riwayat'] = $this->get_var('penelusuran_riwayat');
		$data['ket_penelusuran_riwayat'] = $this->get_var('keterangan_penelusuran_riwayat');
		$data['rekonsiliasi_obat'] = $this->get_var('rekonsiliasi_obat');
		$data['ket_rekonsiliasi_obat'] = $this->get_var('keterangan_rekonsiliasi_obat');
		$data['pio'] = $this->get_var('pio');
		$data['ket_pio'] = $this->get_var('keterangan_pio');
		$data['konseling'] = $this->get_var('konseling');
		$data['ket_konseling'] = $this->get_var('keterangan_konseling');
		$data['visite'] = $this->get_var('visite');
		$data['ket_visite'] = $this->get_var('keterangan_visite');
		$data['pto'] = $this->get_var('pto');
		$data['ket_pto'] = $this->get_var('keterangan_pto');
		$data['meso'] = $this->get_var('meso');
		$data['ket_meso'] = $this->get_var('keterangan_meso');
		$data['epo'] = $this->get_var('epo');
		$data['ket_epo'] = $this->get_var('keterangan_epo');
		$data['dispensing_sediaan'] = $this->get_var('dispensing_sediaan');
		$data['ket_dispensing_sediaan'] = $this->get_var('keterangan_dispensing_sediaan');
		$data['pkod'] = $this->get_var('pkod');
		$data['ket_pkod'] = $this->get_var('keterangan_pkod');
		$data['docid'] = $this->get_var('docid');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM askep_farmasi_klinis WHERE regpid ='$regpid'";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM askep_farmasi_klinis WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_pelayanan_resep&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}


  	function sub_pengkajian_rawat_inap_perawat_kajian_pasien($base) /*{{{*/ {
  		// $base->db->debug=true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_pasien_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_pasien_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=assesment_pasien_rawat_inap_kajian_perawat.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_pasien.html');
  		}
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$arpkid = $this->get_var('arpkid');
		$d = new dateparse;
		$tpl->defineDynamicBlock('row');

		$addSQL = '';
		if ($tampil == 't') {
			$addSQL = " AND arpkid = '$arpkid'";
		}else{
			$addSQL = " ORDER BY arpkid DESC LIMIT 1";
		}
		
		$sql = "SELECT * FROM askep_ranap_perawat_kajian_pasien WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',

			));
		}

		$sql1 = "SELECT * FROM askep_ranap_perawat_kajian_pasien WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs1  = $base->dbQuery($sql1);

		if (!$rs->EOF) {
			$nm_user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'");
			$nm_pasien = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$pid'");
		}

		if ($is_print!='t') {
			if ($rs1->EOF) 
			{
				$tpl->assign('row','');
			}
			else
			{
				while (!$rs1->EOF) {
					$tpl->assignDynamic('row', array(
						'DATE' => $rs1->fields['create_date'],
						'TIME' => $rs1->fields['create_time'],
						'ARPKID' => $rs1->fields['arpkid'],
						'VUSER' => $nm_user,
					));
				$tpl->parseConcatDynamic('row');
				$rs1->moveNext();
				}
			}
		}

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$tpl->assign(array(
			'VLOGO_PRINT'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='logo_print'"),
        	'VCOMPANY_NAME'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
        	'VCOMPANY_ADRRESS'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
        	'VCOMPANY_PHONE'	=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
        	'VCOMPANY_FAX'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_fax'"),
			'ARPKID' 						=> $rs->fields['arpkid'],
			'NAMA_PASIEN' 					=> $nm_pasien,
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'CARA_MASUK1'					=> ($rs->fields['cara_masuk'] == 'kursi_roda') ? 'checked="checked"' : '',
			'CARA_MASUK2'					=> ($rs->fields['cara_masuk'] == 'brankart') ? 'checked="checked"' : '',
			'ASAL_MASUK1'					=> ($rs->fields['asal_masuk'] == 'igd') ? 'checked="checked"' : '',
			'ASAL_MASUK2'					=> ($rs->fields['asal_masuk'] == 'poliklinik') ? 'checked="checked"' : '',
			'ASAL_MASUK3'					=> ($rs->fields['asal_masuk'] == 'tppri') ? 'checked="checked"' : '',
			'SKALA_NYERI_SEBELUMNYA'		=> $rs->fields['skala_nyeri_sebelumnya'],
			'SKALA_NYERI_SAAT_INI'			=> $rs->fields['skala_nyeri_saat_ini'],
			'DIKAJI_ULANG_SETIAP'			=> $rs->fields['dikaji_ulang_setiap'],
			'KESADARAN1'					=> ($rs->fields['kesadaran'] == '1') ? 'checked="checked"' : '',
			'KESADARAN2'					=> ($rs->fields['kesadaran'] == '2') ? 'checked="checked"' : '',
			'KESADARAN3'					=> ($rs->fields['kesadaran'] == '3') ? 'checked="checked"' : '',
			'OBSERVASI1'					=> ($rs->fields['observasi'] == '1') ? 'checked="checked"' : '',
			'OBSERVASI2'					=> ($rs->fields['observasi'] == '2') ? 'checked="checked"' : '',
			'OBSERVASI3'					=> ($rs->fields['observasi'] == '3') ? 'checked="checked"' : '',
			'RESPIRASI1'					=> ($rs->fields['respirasi'] == '1') ? 'checked="checked"' : '',
			'RESPIRASI2'					=> ($rs->fields['respirasi'] == '2') ? 'checked="checked"' : '',
			'RESPIRASI3'					=> ($rs->fields['respirasi'] == '3') ? 'checked="checked"' : '',
			'KEBERSIHAN1'					=> ($rs->fields['kebersihan'] == '1') ? 'checked="checked"' : '',
			'KEBERSIHAN2'					=> ($rs->fields['kebersihan'] == '2') ? 'checked="checked"' : '',
			'KEBERSIHAN3'					=> ($rs->fields['kebersihan'] == '3') ? 'checked="checked"' : '',
			'MAKAN1'						=> ($rs->fields['makan'] == '1') ? 'checked="checked"' : '',
			'MAKAN2'						=> ($rs->fields['makan'] == '2') ? 'checked="checked"' : '',
			'MAKAN3'						=> ($rs->fields['makan'] == '3') ? 'checked="checked"' : '',
			'MINUM1'						=> ($rs->fields['minum'] == '1') ? 'checked="checked"' : '',
			'MINUM2'						=> ($rs->fields['minum'] == '2') ? 'checked="checked"' : '',
			'MINUM3'						=> ($rs->fields['minum'] == '3') ? 'checked="checked"' : '',
			'PENGOBATAN1'					=> ($rs->fields['pengobatan'] == '1') ? 'checked="checked"' : '',
			'PENGOBATAN2'					=> ($rs->fields['pengobatan'] == '2') ? 'checked="checked"' : '',
			'PENGOBATAN3'					=> ($rs->fields['pengobatan'] == '3') ? 'checked="checked"' : '',
			'MOBILISASI1'					=> ($rs->fields['mobilisasi'] == '1') ? 'checked="checked"' : '',
			'MOBILISASI2'					=> ($rs->fields['mobilisasi'] == '2') ? 'checked="checked"' : '',
			'MOBILISASI3'					=> ($rs->fields['mobilisasi'] == '3') ? 'checked="checked"' : '',
			'ELIMINASI1'					=> ($rs->fields['eliminasi'] == '1') ? 'checked="checked"' : '',
			'ELIMINASI2'					=> ($rs->fields['eliminasi'] == '2') ? 'checked="checked"' : '',
			'ELIMINASI3'					=> ($rs->fields['eliminasi'] == '3') ? 'checked="checked"' : '',
			'KESIMPULAN1'					=> ($rs->fields['kesimpulan'] == 'SP') ? 'checked="checked"' : '',
			'KESIMPULAN2'					=> ($rs->fields['kesimpulan'] == 'PC') ? 'checked="checked"' : '',
			'KESIMPULAN3'					=> ($rs->fields['kesimpulan'] == 'IC') ? 'checked="checked"' : '',
			'KESIMPULAN4'					=> ($rs->fields['kesimpulan'] == 'TC') ? 'checked="checked"' : '',
			'PENURUNAN_BB1'					=> ($rs->fields['penurunan_bb'] == '0') ? 'checked="checked"' : '',
			'PENURUNAN_BB2'					=> ($rs->fields['penurunan_bb'] == '2') ? 'checked="checked"' : '',
			'PENURUNAN_BB3'					=> ($rs->fields['penurunan_bb'] == '1') ? 'checked="checked"' : '',
			'PENURUNAN_BB4'					=> ($rs->fields['penurunan_bb'] == '22') ? 'checked="checked"' : '',
			'PENURUNAN_BB5'					=> ($rs->fields['penurunan_bb'] == '3') ? 'checked="checked"' : '',
			'PENURUNAN_BB6'					=> ($rs->fields['penurunan_bb'] == '4') ? 'checked="checked"' : '',
			'ASUPAN_MAKANAN1'				=> ($rs->fields['asupan_makanan'] == '0') ? 'checked="checked"' : '',
			'ASUPAN_MAKANAN2'				=> ($rs->fields['asupan_makanan'] == '1') ? 'checked="checked"' : '',
			'DIAGNOSA_KHUSUS1'				=> ($rs->fields['diagnosa_khusus'] == 't') ? 'checked="checked"' : '',
			'DIAGNOSA_KHUSUS2'				=> ($rs->fields['diagnosa_khusus'] == 'y') ? 'checked="checked"' : '',
			'KET_DIAGNOSA_KHUSUS'			=> $rs->fields['ket_diagnosa_khusus'],
			'RISIKO_MALNUTRISI1'			=> ($rs->fields['risiko_malnutrisi'] == 't') ? 'checked="checked"' : '',
			'RISIKO_MALNUTRISI2'			=> ($rs->fields['risiko_malnutrisi'] == 'y') ? 'checked="checked"' : '',
			'PASIEN_KURUS1'					=> ($rs->fields['pasien_kurus'] == 'y') ? 'checked="checked"' : '',
			'PASIEN_KURUS2'					=> ($rs->fields['pasien_kurus'] == 't') ? 'checked="checked"' : '',
			'PENURUNAN_BB_11'				=> ($rs->fields['penurunan_bb_1'] == 'y') ? 'checked="checked"' : '',
			'PENURUNAN_BB_12'				=> ($rs->fields['penurunan_bb_1'] == 't') ? 'checked="checked"' : '',
			'KONDISI1'						=> ($rs->fields['kondisi'] == 'y') ? 'checked="checked"' : '',
			'KONDISI2'						=> ($rs->fields['kondisi'] == 't') ? 'checked="checked"' : '',
			'PENYAKIT1'						=> ($rs->fields['penyakit'] == 'y') ? 'checked="checked"' : '',
			'PENYAKIT2'						=> ($rs->fields['penyakit'] == 't') ? 'checked="checked"' : '',
			'RISIKO_MALNUTRISI_11'			=> ($rs->fields['risiko_malnutrisi_1'] == 't') ? 'checked="checked"' : '',
			'RISIKO_MALNUTRISI_12'			=> ($rs->fields['risiko_malnutrisi_1'] == 'y') ? 'checked="checked"' : '',
			'ASUPAN_MAKANAN_11'				=> ($rs->fields['asupan_makanan_1'] == 'y') ? 'checked="checked"' : '',
			'ASUPAN_MAKANAN_12'				=> ($rs->fields['asupan_makanan_1'] == 't') ? 'checked="checked"' : '',
			'KET_GANGGUAN_METABOLISME'		=> $rs->fields['ket_gangguan_metabolisme'],
			'GANGGUAN_METABOLISME1'			=> ($rs->fields['gangguan_metabolisme'] == 'y') ? 'checked="checked"' : '',
			'GANGGUAN_METABOLISME2'			=> ($rs->fields['gangguan_metabolisme'] == 't') ? 'checked="checked"' : '',
			'TAMBAHAN_BB1'					=> ($rs->fields['tambahan_bb'] == 'y') ? 'checked="checked"' : '',
			'TAMBAHAN_BB2'					=> ($rs->fields['tambahan_bb'] == 't') ? 'checked="checked"' : '',
			'NILAI_HB1'						=> ($rs->fields['nilai_hb'] == 'y') ? 'checked="checked"' : '',
			'NILAI_HB2'						=> ($rs->fields['nilai_hb'] == 't') ? 'checked="checked"' : '',
			'RISIKO_MALNUTRISI_21'			=> ($rs->fields['risiko_malnutrisi_2'] == 't') ? 'checked="checked"' : '',
			'RISIKO_MALNUTRISI_22'			=> ($rs->fields['risiko_malnutrisi_2'] == 'y') ? 'checked="checked"' : '',
			'GCSE'							=> $rs->fields['gcse'],
			'GCSV'							=> $rs->fields['gcsv'],
			'GCSM'							=> $rs->fields['gcsm'],
			'STATUS_MENTAL1'				=> ($rs->fields['status_mental'] == 'agitasi') ? 'checked="checked"' : '',
			'STATUS_MENTAL2'				=> ($rs->fields['status_mental'] == 'panik') ? 'checked="checked"' : '',
			'STATUS_MENTAL3'				=> ($rs->fields['status_mental'] == 'depresi') ? 'checked="checked"' : '',
			'STATUS_MENTAL4'				=> ($rs->fields['status_mental'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_STATUS_MENTAL'				=> $rs->fields['ket_status_mental'],
			'EXTREMITAS'					=> $rs->fields['extremitas'],
			'FRAKTUR1'						=> ($rs->fields['fraktur'] == 't') ? 'checked="checked"' : '',
			'FRAKTUR2'						=> ($rs->fields['fraktur'] == 'y') ? 'checked="checked"' : '',
			'KET_FRAKTUR'					=> $rs->fields['ket_fraktur'],
			'ATROPI_OTOT1'					=> ($rs->fields['atropi_otot'] == 't') ? 'checked="checked"' : '',
			'ATROPI_OTOT2'					=> ($rs->fields['atropi_otot'] == 'y') ? 'checked="checked"' : '',
			'KET_ATROPI_OTOT'				=> $rs->fields['ket_atropi_otot'],
			'PENDENGARAN1'					=> ($rs->fields['pendengaran'] == 'normal') ? 'checked="checked"' : '',
			'PENDENGARAN2'					=> ($rs->fields['pendengaran'] == 'kurang') ? 'checked="checked"' : '',
			'PENDENGARAN3'					=> ($rs->fields['pendengaran'] == 'gangguan') ? 'checked="checked"' : '',
			'PENDENGARAN4'					=> ($rs->fields['pendengaran'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_PENDENGARAN'				=> $rs->fields['ket_pendengaran'],
			'PENGLIHATAN1'					=> ($rs->fields['penglihatan'] == 'normal') ? 'checked="checked"' : '',
			'PENGLIHATAN2'					=> ($rs->fields['penglihatan'] == 'kacamata') ? 'checked="checked"' : '',
			'PENGLIHATAN3'					=> ($rs->fields['penglihatan'] == 'lensa_kontak') ? 'checked="checked"' : '',
			'PENGLIHATAN4'					=> ($rs->fields['penglihatan'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_PENGLIHATAN'				=> $rs->fields['ket_penglihatan'],
			'BICARA1'						=> ($rs->fields['bicara'] == 'normal') ? 'checked="checked"' : '',
			'BICARA2'						=> ($rs->fields['bicara'] == 'pelo') ? 'checked="checked"' : '',
			'BICARA3'						=> ($rs->fields['bicara'] == 'afasia') ? 'checked="checked"' : '',
			'BICARA4'						=> ($rs->fields['bicara'] == 'kelainan') ? 'checked="checked"' : '',
			'BICARA5'						=> ($rs->fields['bicara'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_BICARA'					=> $rs->fields['ket_bicara'],
			'POLA_PERNAFASAN1'				=> ($rs->fields['pola_pernafasan'] == 'reguler') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN2'				=> ($rs->fields['pola_pernafasan'] == 'irreguler') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN3'				=> ($rs->fields['pola_pernafasan'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_POLA_PERNAFASAN'			=> $rs->fields['ket_pola_pernafasan'],
			'POLA_PERNAFASAN_11'			=> ($rs->fields['pola_pernafasan_1'] == 'dyspnea') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN_12'			=> ($rs->fields['pola_pernafasan_1'] == 'orthopnea') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN_13'			=> ($rs->fields['pola_pernafasan_1'] == 'whezzing') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN_14'			=> ($rs->fields['pola_pernafasan_1'] == 'sianosis') ? 'checked="checked"' : '',
			'POLA_PERNAFASAN_15'			=> ($rs->fields['pola_pernafasan_1'] == 'tak') ? 'checked="checked"' : '',
			'BATUK1'						=> ($rs->fields['batuk'] == 't') ? 'checked="checked"' : '',
			'BATUK2'						=> ($rs->fields['batuk'] == 'y') ? 'checked="checked"' : '',
			'KET_BATUK1'					=> ($rs->fields['ket_batuk'] == '1') ? 'checked="checked"' : '',
			'KET_BATUK2'					=> ($rs->fields['ket_batuk'] == '0') ? 'checked="checked"' : '',
			'EKSTREMITAS1'					=> ($rs->fields['ekstremitas'] == 'hangat') ? 'checked="checked"' : '',
			'EKSTREMITAS2'					=> ($rs->fields['ekstremitas'] == 'dingin') ? 'checked="checked"' : '',
			'EKSTREMITAS3'					=> ($rs->fields['ekstremitas'] == 'basah') ? 'checked="checked"' : '',
			'EKSTREMITAS4'					=> ($rs->fields['ekstremitas'] == 'sianosis') ? 'checked="checked"' : '',
			'CONJUNGTIVA1'					=> ($rs->fields['conjungtiva'] == 't') ? 'checked="checked"' : '',
			'CONJUNGTIVA2'					=> ($rs->fields['conjungtiva'] == 'y') ? 'checked="checked"' : '',
			'LAINNYA'						=> $rs->fields['lainnya'],
			'CRT'							=> $rs->fields['crt'],
			'BAK1'							=> ($rs->fields['bak'] == 'inkontinensia') ? 'checked="checked"' : '',
			'BAK2'							=> ($rs->fields['bak'] == 'retensio') ? 'checked="checked"' : '',
			'BAK3'							=> ($rs->fields['bak'] == 'polyuria') ? 'checked="checked"' : '',
			'BAK4'							=> ($rs->fields['bak'] == 'nokturia') ? 'checked="checked"' : '',
			'BAK5'							=> ($rs->fields['bak'] == 'disuria') ? 'checked="checked"' : '',
			'BAK6'							=> ($rs->fields['bak'] == 'hematuria') ? 'checked="checked"' : '',
			'BAK7'							=> ($rs->fields['bak'] == 'nyeri') ? 'checked="checked"' : '',
			'BAK8'							=> ($rs->fields['bak'] == 'tak') ? 'checked="checked"' : '',
			'BAB1'							=> ($rs->fields['bab'] == 'inkontinensia') ? 'checked="checked"' : '',
			'BAB2'							=> ($rs->fields['bab'] == 'diare') ? 'checked="checked"' : '',
			'BAB3'							=> ($rs->fields['bab'] == 'konstipasi') ? 'checked="checked"' : '',
			'BAB4'							=> ($rs->fields['bab'] == 'tak') ? 'checked="checked"' : '',
			'BAB5'							=> ($rs->fields['bab'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_BAB'						=> $rs->fields['ket_bab'],
			'KET_BAK'						=> $rs->fields['ket_bak'],
			'WARNA_BAK1'					=> ($rs->fields['warna_bak'] == 'jernih') ? 'checked="checked"' : '',
			'WARNA_BAK2'					=> ($rs->fields['warna_bak'] == 'pekat') ? 'checked="checked"' : '',
			'WARNA_BAK3'					=> ($rs->fields['warna_bak'] == 'keruh') ? 'checked="checked"' : '',
			'ALAT_BANTU1'					=> ($rs->fields['alat_bantu'] == 'popok') ? 'checked="checked"' : '',
			'ALAT_BANTU2'					=> ($rs->fields['alat_bantu'] == 'kondom_kateter') ? 'checked="checked"' : '',
			'ALAT_BANTU3'					=> ($rs->fields['alat_bantu'] == 'kateter') ? 'checked="checked"' : '',
			'ALAT_BANTU4'					=> ($rs->fields['alat_bantu'] == 'kateter_intermiten') ? 'checked="checked"' : '',
			'ALAT_BANTU5'					=> ($rs->fields['alat_bantu'] == 'kateter_suprapubik') ? 'checked="checked"' : '',
			'ALAT_BANTU6'					=> ($rs->fields['alat_bantu'] == 'tak') ? 'checked="checked"' : '',
			'JENIS_KATETER'					=> $rs->fields['jenis_kateter'],
			'UKURAN'						=> $rs->fields['ukuran'],
			'TGL_TERAKHIR_GANTI'			=> date('d-m-Y', strtotime($rs->fields['tgl_terakhir_ganti'])),
			'KEBIASAAN_BILA_SAKIT1'			=> ($rs->fields['kebiasaan_bila_sakit'] == 'diobati') ? 'checked="checked"' : '',
			'KEBIASAAN_BILA_SAKIT2'			=> ($rs->fields['kebiasaan_bila_sakit'] == 'alternatif') ? 'checked="checked"' : '',
			'KEBIASAAN_BILA_SAKIT3'			=> ($rs->fields['kebiasaan_bila_sakit'] == 'jarang') ? 'checked="checked"' : '',
			'KEBIASAAN_BILA_SAKIT4'			=> ($rs->fields['kebiasaan_bila_sakit'] == 'berobat') ? 'checked="checked"' : '',
			'GANGGUAN_ISTIRAHAT1'			=> ($rs->fields['gangguan_istirahat'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_ISTIRAHAT2'			=> ($rs->fields['gangguan_istirahat'] == 'y') ? 'checked="checked"' : '',
			'KET_GANGGUAN_ISTIRAHAT'		=> $rs->fields['ket_gangguan_istirahat'],
			'ADAKAH_LUKA1'					=> ($rs->fields['adakah_luka'] == 't') ? 'checked="checked"' : '',
			'ADAKAH_LUKA2'					=> ($rs->fields['adakah_luka'] == 'y') ? 'checked="checked"' : '',
			'KET_ADAKAH_LUKA'				=> $rs->fields['ket_adakah_luka'],
			'KOPING_STRES'					=> $rs->fields['koping_stres'],
			'NILAI_KEPERCAYAAN'				=> $rs->fields['nilai_kepercayaan'],
			'ABDOMEN1'						=> ($rs->fields['abdomen'] == 'linea_alba') ? 'checked="checked"' : '',
			'ABDOMEN2'						=> ($rs->fields['abdomen'] == 'linea_nigra') ? 'checked="checked"' : '',
			'ABDOMEN3'						=> ($rs->fields['abdomen'] == 'striae_lividae') ? 'checked="checked"' : '',
			'ABDOMEN4'						=> ($rs->fields['abdomen'] == 'striae_albican') ? 'checked="checked"' : '',
			'ABDOMEN5'						=> ($rs->fields['abdomen'] == 'luka_bekas_operasi') ? 'checked="checked"' : '',
			'ABDOMEN6'						=> ($rs->fields['abdomen'] == 'melebar') ? 'checked="checked"' : '',
			'ABDOMEN7'						=> ($rs->fields['abdomen'] == 'pelebaran_vena') ? 'checked="checked"' : '',
			'ABDOMEN8'						=> ($rs->fields['abdomen'] == 'melebar_arah_memanjang') ? 'checked="checked"' : '',
			'PALPASI_TFU'					=> $rs->fields['palpasi_tfu'],
			'PALPASI_LETAK_PUNGGUNG1'		=> ($rs->fields['palpasi_letak_punggung'] == 'puka') ? 'checked="checked"' : '',
			'PALPASI_LETAK_PUNGGUNG2'		=> ($rs->fields['palpasi_letak_punggung'] == 'puki') ? 'checked="checked"' : '',
			'PALPASI_PRESENTASI1'			=> ($rs->fields['palpasi_presentasi'] == 'kepala') ? 'checked="checked"' : '',
			'PALPASI_PRESENTASI2'			=> ($rs->fields['palpasi_presentasi'] == 'bou') ? 'checked="checked"' : '',
			'PALPASI1'						=> ($rs->fields['palpasi'] == 'nyeri_tekan') ? 'checked="checked"' : '',
			'PALPASI2'						=> ($rs->fields['palpasi'] == 'osborn_tes') ? 'checked="checked"' : '',
			'PALPASI3'						=> ($rs->fields['palpasi'] == 'cekungan_pada_perut') ? 'checked="checked"' : '',
			'AUSKULTASI_DJJ'				=> $rs->fields['auskultasi_djj'],
			'AUSKULTASI1'					=> ($rs->fields['auskultasi'] == 'y') ? 'checked="checked"' : '',
			'AUSKULTASI2'					=> ($rs->fields['auskultasi'] == 't') ? 'checked="checked"' : '',
			'BAGIAN_TERENDAH'				=> $rs->fields['bagian_terendah'],
			'KET_HIS'						=> $rs->fields['ket_his'],
			'HIS1'							=> ($rs->fields['his'] == 'y') ? 'checked="checked"' : '',
			'HIS2'							=> ($rs->fields['his'] == 't') ? 'checked="checked"' : '',
			'TAKSIRAN_BERAT_JANIN'			=> $rs->fields['taksiran_berat_janin'],
			'INSPEKSI1'						=> ($rs->fields['inspeksi'] == 'darah') ? 'checked="checked"' : '',
			'INSPEKSI2'						=> ($rs->fields['inspeksi'] == 'lendir') ? 'checked="checked"' : '',
			'INSPEKSI3'						=> ($rs->fields['inspeksi'] == 'air_ketuban') ? 'checked="checked"' : '',
			'INSPEKULO'						=> $rs->fields['inspekulo'],
			'VT'							=> $rs->fields['vt'],
			'KESAN_PANGGUL1'				=> ($rs->fields['kesan_panggul'] == 'normal') ? 'checked="checked"' : '',
			'KESAN_PANGGUL2'				=> ($rs->fields['kesan_panggul'] == 'sempit') ? 'checked="checked"' : '',
			'KESAN_PANGGUL3'				=> ($rs->fields['kesan_panggul'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_KESAN_PANGGUL'				=> $rs->fields['ket_kesan_panggul'],
			'TFU_1'							=> $rs->fields['tfu_1'],
			'LOKHEA'						=> $rs->fields['lokhea'],
			'KONTRAKSI'						=> $rs->fields['kontraksi'],
			'LUKA_JALAN_LAHIR'				=> $rs->fields['luka_jalan_lahir'],
			'PERNAH_DIRAWAT1'				=> ($rs->fields['pernah_dirawat'] == 't') ? 'checked="checked"' : '',
			'PERNAH_DIRAWAT2'				=> ($rs->fields['pernah_dirawat'] == 'y') ? 'checked="checked"' : '',
			'KET_PERNAH_DIRAWAT'			=> $rs->fields['ket_pernah_dirawat'],
			'MASALAH_PERAWATAN1'			=> ($rs->fields['masalah_perawatan'] == 't') ? 'checked="checked"' : '',
			'MASALAH_PERAWATAN2'			=> ($rs->fields['masalah_perawatan'] == 'y') ? 'checked="checked"' : '',
			'KET_MASALAH_PERAWATAN'			=> $rs->fields['ket_masalah_perawatan'],
			'SAAT_KELAHIRAN1'				=> ($rs->fields['saat_kelahiran'] == 't') ? 'checked="checked"' : '',
			'SAAT_KELAHIRAN2'				=> ($rs->fields['saat_kelahiran'] == 'y') ? 'checked="checked"' : '',
			'KET_SAAT_KELAHIRAN'			=> $rs->fields['ket_saat_kelahiran'],
			'SAAT_KEHAMILAN1'				=> ($rs->fields['saat_kehamilan'] == 't') ? 'checked="checked"' : '',
			'SAAT_KEHAMILAN2'				=> ($rs->fields['saat_kehamilan'] == 'y') ? 'checked="checked"' : '',
			'KET_SAAT_KEHAMILAN'			=> $rs->fields['ket_saat_kehamilan'],
			'IMUNISASI1'					=> ($rs->fields['imunisasi'] == 't') ? 'checked="checked"' : '',
			'IMUNISASI2'					=> ($rs->fields['imunisasi'] == 'y') ? 'checked="checked"' : '',
			'KET_IMUNISASI'					=> $rs->fields['ket_imunisasi'],
			'KETERLAMBATAN_PERTUMBUHAN1'	=> ($rs->fields['keterlambatan_pertumbuhan'] == 't') ? 'checked="checked"' : '',
			'KETERLAMBATAN_PERTUMBUHAN2'	=> ($rs->fields['keterlambatan_pertumbuhan'] == 'y') ? 'checked="checked"' : '',
			'KET_KETERLAMBATAN_PERTUMBUHAN'	=> $rs->fields['ket_keterlambatan_pertumbuhan'],
			'KETERLAMBATAN_PERKEMBANGAN1'	=> ($rs->fields['keterlambatan_perkembangan'] == 't') ? 'checked="checked"' : '',
			'KETERLAMBATAN_PERKEMBANGAN2'	=> ($rs->fields['keterlambatan_perkembangan'] == 'y') ? 'checked="checked"' : '',
			'KET_KETERLAMBATAN_PERKEMBANGAN'=> $rs->fields['ket_keterlambatan_perkembangan'],
			'SKRENING_RISIKO_JATUH1'		=> ($rs->fields['skrening_risiko_jatuh'] == 'rendah') ? 'checked="checked"' : '',
			'SKRENING_RISIKO_JATUH2'		=> ($rs->fields['skrening_risiko_jatuh'] == 'sedang') ? 'checked="checked"' : '',
			'SKRENING_RISIKO_JATUH3'		=> ($rs->fields['skrening_risiko_jatuh'] == 'tinggi') ? 'checked="checked"' : '',
			'KONTRAKTUR1'					=> ($rs->fields['kontraktur'] == 't') ? 'checked="checked"' : '',
			'KONTRAKTUR2'					=> ($rs->fields['kontraktur'] == 'y') ? 'checked="checked"' : '',
			'KET_KONTRAKTUR'				=> $rs->fields['ket_kontraktur'],
			'DIKUBITUS1'					=> ($rs->fields['dikubitus'] == 't') ? 'checked="checked"' : '',
			'DIKUBITUS2'					=> ($rs->fields['dikubitus'] == 'y') ? 'checked="checked"' : '',
			'KET_DIKUBITUS'					=> $rs->fields['ket_dikubitus'],
			'SKOR_TES_MINI_MENTAL1'			=> ($rs->fields['skor_tes_mini_mental'] == 'memori_baik') ? 'checked="checked"' : '',
			'SKOR_TES_MINI_MENTAL2'			=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_ringan') ? 'checked="checked"' : '',
			'SKOR_TES_MINI_MENTAL3'			=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_sedang') ? 'checked="checked"' : '',
			'SKOR_TES_MINI_MENTAL4'			=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_berat') ? 'checked="checked"' : '',
			'KEBERSIHAN_JALAN'				=> ($rs->fields['kebersihan_jalan'] == 't') ? 'checked="checked"' : '',
			'POLA_NAFAS'					=> ($rs->fields['pola_nafas'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_PERTUKARAN_GAS'		=> ($rs->fields['gangguan_pertukaran_gas'] == 't') ? 'checked="checked"' : '',
			'PENURUNAN_CURAH_JANTUNG'		=> ($rs->fields['penurunan_curah_jantung'] == 't') ? 'checked="checked"' : '',
			'VOL_CAIRAN'					=> ($rs->fields['vol_cairan'] == 't') ? 'checked="checked"' : '',
			'DIARE'							=> ($rs->fields['diare'] == 't') ? 'checked="checked"' : '',
			'KONSTIPASI'					=> ($rs->fields['konstipasi'] == 't') ? 'checked="checked"' : '',
			'RETENSIO_URINE'				=> ($rs->fields['retensio_urine'] == 't') ? 'checked="checked"' : '',
			'INKONTINENSIA_URINE'			=> ($rs->fields['inkontinensia_urine'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_KESEIMBANGAN_CAIRAN'	=> ($rs->fields['gangguan_keseimbangan_cairan'] == 't') ? 'checked="checked"' : '',
			'RISIKO_SYOK'					=> ($rs->fields['risiko_syok'] == 't') ? 'checked="checked"' : '',
			'RISIKO_CIDERA'					=> ($rs->fields['risiko_cidera'] == 't') ? 'checked="checked"' : '',
			'PERUBAHAN_PERFUSI'				=> ($rs->fields['perubahan_perfusi'] == 't') ? 'checked="checked"' : '',
			'INTOLERANSI_AKTIFITAS'			=> ($rs->fields['intoleransi_aktifitas'] == 't') ? 'checked="checked"' : '',
			'NYERI'							=> ($rs->fields['nyeri'] == 't') ? 'checked="checked"' : '',
			'PERUBAHAN_NUTRISI'				=> ($rs->fields['perubahan_nutrisi'] == 't') ? 'checked="checked"' : '',
			'HIPERTENSI'					=> ($rs->fields['hipertensi'] == 't') ? 'checked="checked"' : '',
			'RISIKO_INFEKSI'				=> ($rs->fields['risiko_infeksi'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_MOBILITAS_FISIK'		=> ($rs->fields['gangguan_mobilitas_fisik'] == 't') ? 'checked="checked"' : '',
			'KURANG_PERAWATAN'				=> ($rs->fields['kurang_perawatan'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_POLA_TIDUR'			=> ($rs->fields['gangguan_pola_tidur'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_INTEGRASI_KULIT'		=> ($rs->fields['gangguan_integrasi_kulit'] == 't') ? 'checked="checked"' : '',
			'KURANG_PENGETAHUAN'			=> ($rs->fields['kurang_pengetahuan'] == 't') ? 'checked="checked"' : '',
			'KOPING_TIDAK_EFEKTIF'			=> ($rs->fields['koping_tidak_efektif'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_KOMUNIKASI_VERBAL'	=> ($rs->fields['gangguan_komunikasi_verbal'] == 't') ? 'checked="checked"' : '',
			'CEMAS'							=> ($rs->fields['cemas'] == 't') ? 'checked="checked"' : '',
			'GANGGUAN_INTELEKTUAL'			=> ($rs->fields['gangguan_intelektual'] == 't') ? 'checked="checked"' : '',
			'KET_GANGGUAN_INTELEKTUAL'		=> $rs->fields['ket_gangguan_intelektual'],
			'GANGGUAN_TUMBUH_KEMBANG'		=> ($rs->fields['gangguan_tumbuh_kembang'] == 't') ? 'checked="checked"' : '',
			'MASALAH_KEPERAWATAN_1'			=> ($rs->fields['masalah_keperawatan_1'] == 't') ? 'checked="checked"' : '',
			'KET_MASALAH_KEPERAWATAN_1'		=> $rs->fields['ket_masalah_keperawatan_1'],
			'MASALAH_KEPERAWATAN_2'			=> ($rs->fields['masalah_keperawatan_2'] == 't') ? 'checked="checked"' : '',
			'KET_MASALAH_KEPERAWATAN_2'		=> $rs->fields['ket_masalah_keperawatan_2'],
			'MASALAH_KEPERAWATAN_3'			=> ($rs->fields['masalah_keperawatan_3'] == 't') ? 'checked="checked"' : '',
			'KET_MASALAH_KEPERAWATAN_3'		=> $rs->fields['ket_masalah_keperawatan_3'],
			'MASALAH_KEPERAWATAN_4'			=> ($rs->fields['masalah_keperawatan_4'] == 't') ? 'checked="checked"' : '',
			'KET_MASALAH_KEPERAWATAN_4'		=> $rs->fields['ket_masalah_keperawatan_4'],
			'DIAGNOSA_KEBIDANAN'			=> ($rs->fields['diagnosa_kebidanan'] == 't') ? 'checked="checked"' : '',
			'KET_DIAGNOSA_KEBIDANAN'		=> $rs->fields['ket_diagnosa_kebidanan'],
			'CARA_MASUK'					=> $rs->fields['cara_masuk'],
			'ASAL_MASUK'					=> $rs->fields['asal_masuk'],
			'VKESADARAN1'					=> ($rs->fields['kesadaran'] == '1') ? 'Sadar' : '',
			'VKESADARAN2'					=> ($rs->fields['kesadaran'] == '2') ? 'Gelisah' : '',
			'VKESADARAN3'					=> ($rs->fields['kesadaran'] == '3') ? 'Koma' : '',
			'VOBSERVASI1'					=> ($rs->fields['observasi'] == '1') ? 'Setiap 8 jam' : '',
			'VOBSERVASI2'					=> ($rs->fields['observasi'] == '2') ? 'Setiap 4 jam' : '',
			'VOBSERVASI3'					=> ($rs->fields['observasi'] == '3') ? 'Setiap 2 - 4 jam' : '',
			'VRESPIRASI1'					=> ($rs->fields['respirasi'] == '1') ? 'Normal' : '',
			'VRESPIRASI2'					=> ($rs->fields['respirasi'] == '2') ? 'Oksigenasi' : '',
			'VRESPIRASI3'					=> ($rs->fields['respirasi'] == '3') ? 'Isap Lendir' : '',
			'VKEBERSIHAN1'					=> ($rs->fields['kebersihan'] == '1') ? 'Mandiri' : '',
			'VKEBERSIHAN2'					=> ($rs->fields['kebersihan'] == '2') ? 'Dibantu' : '',
			'VKEBERSIHAN3'					=> ($rs->fields['kebersihan'] == '3') ? 'Total' : '',
			'VMAKAN1'						=> ($rs->fields['makan'] == '1') ? 'Mandiri' : '',
			'VMAKAN2'						=> ($rs->fields['makan'] == '2') ? 'Dibantu' : '',
			'VMAKAN3'						=> ($rs->fields['makan'] == '3') ? 'NGT / TPL' : '',
			'VMINUM1'						=> ($rs->fields['minum'] == '1') ? 'Mandiri' : '',
			'VMINUM2'						=> ($rs->fields['minum'] == '2') ? 'Dibantu' : '',
			'VMINUM3'						=> ($rs->fields['minum'] == '3') ? 'Infus' : '',
			'VPENGOBATAN1'					=> ($rs->fields['pengobatan'] == '1') ? 'Oral' : '',
			'VPENGOBATAN2'					=> ($rs->fields['pengobatan'] == '2') ? 'Injeksi < 3kali' : '',
			'VPENGOBATAN3'					=> ($rs->fields['pengobatan'] == '3') ? 'Injeksi > 3 kali' : '',
			'VMOBILISASI1'					=> ($rs->fields['mobilisasi'] == '1') ? 'Mandiri' : '',
			'VMOBILISASI2'					=> ($rs->fields['mobilisasi'] == '2') ? 'Dibantu' : '',
			'VMOBILISASI3'					=> ($rs->fields['mobilisasi'] == '3') ? 'Total' : '',
			'VELIMINASI1'					=> ($rs->fields['eliminasi'] == '1') ? 'Mandiri' : '',
			'VELIMINASI2'					=> ($rs->fields['eliminasi'] == '2') ? 'Dibantu' : '',
			'VELIMINASI3'					=> ($rs->fields['eliminasi'] == '3') ? 'Kateter' : '',
			'VKESIMPULAN1'					=> ($rs->fields['kesimpulan'] == 'SC') ? 'Skor < 11 : Self Care (SC)' : '',
			'VKESIMPULAN2'					=> ($rs->fields['kesimpulan'] == 'IC') ? 'Skor 16 - 23 : Intermediate Care (IC)' : '',
			'VKESIMPULAN3'					=> ($rs->fields['kesimpulan'] == 'PC') ? 'Skor 11 - 15 : Partial Care (PC)' : '',
			'VKESIMPULAN4'					=> ($rs->fields['kesimpulan'] == 'TC') ? 'Skor > 23 : Total Care (TC)' : '',
			'VPENURUNAN_BB1'				=> ($rs->fields['penurunan_bb'] == '0') ? 'Tidak ada penurunan BB' : '',
			'VPENURUNAN_BB2'				=> ($rs->fields['penurunan_bb'] == '2') ? 'Tidak yakin / tidak tahu / terasa baju longgar' : '',
			'VPENURUNAN_BB3'				=> ($rs->fields['penurunan_bb'] == '1') ? '1 - 5 kg' : '',
			'VPENURUNAN_BB4'				=> ($rs->fields['penurunan_bb'] == '22') ? '6 - 10 kg' : '',
			'VPENURUNAN_BB5'				=> ($rs->fields['penurunan_bb'] == '3') ? '11 - 15 kg' : '',
			'VPENURUNAN_BB6'				=> ($rs->fields['penurunan_bb'] == '4') ? '15 kg' : '',
			'VASUPAN_MAKANAN1'				=> ($rs->fields['asupan_makanan'] == '0') ? 'Tidak' : '',
			'VASUPAN_MAKANAN2'				=> ($rs->fields['asupan_makanan'] == '1') ? 'Ya' : '',
			'VDIAGNOSA_KHUSUS1'				=> ($rs->fields['diagnosa_khusus'] == 't') ? 'Tidak' : '',
			'VDIAGNOSA_KHUSUS2'				=> ($rs->fields['diagnosa_khusus'] == 'y') ? 'Ya' : '',
			'VRISIKO_MALNUTRISI1'			=> ($rs->fields['risiko_malnutrisi'] == 't') ? 'Tidak' : '',
			'VRISIKO_MALNUTRISI2'			=> ($rs->fields['risiko_malnutrisi'] == 'y') ? 'Ya' : '',
			'VPASIEN_KURUS1'				=> ($rs->fields['pasien_kurus'] == 't') ? 'Tidak' : '',
			'VPASIEN_KURUS2'				=> ($rs->fields['pasien_kurus'] == 'y') ? 'Ya' : '',
			'VPENURUNAN_BB_11'				=> ($rs->fields['penurunan_bb_1'] == 't') ? 'Tidak' : '',
			'VPENURUNAN_BB_12'				=> ($rs->fields['penurunan_bb_1'] == 'y') ? 'Ya' : '',
			'VKONDISI1'						=> ($rs->fields['kondisi'] == 't') ? 'Tidak' : '',
			'VKONDISI2'						=> ($rs->fields['kondisi'] == 'y') ? 'Ya' : '',
			'VPENYAKIT1'					=> ($rs->fields['penyakit'] == 't') ? 'Tidak' : '',
			'VPENYAKIT2'					=> ($rs->fields['penyakit'] == 'y') ? 'Ya' : '',
			'VRISIKO_MALNUTRISI_11'			=> ($rs->fields['risiko_malnutrisi_1'] == 't') ? 'Tidak' : '',
			'VRISIKO_MALNUTRISI_12'			=> ($rs->fields['risiko_malnutrisi_1'] == 'y') ? 'Ya' : '',
			'VASUPAN_MAKANAN_11'			=> ($rs->fields['asupan_makanan_1'] == 't') ? 'Tidak' : '',
			'VASUPAN_MAKANAN_12'			=> ($rs->fields['asupan_makanan_1'] == 'y') ? 'Ya' : '',
			'VGANGGUAN_METABOLISME1'		=> ($rs->fields['gangguan_metabolisme'] == 't') ? 'Tidak' : '',
			'VGANGGUAN_METABOLISME2'		=> ($rs->fields['gangguan_metabolisme'] == 'y') ? 'Ya' : '',
			'VTAMBAHAN_BB1'					=> ($rs->fields['tambahan_bb'] == 't') ? 'Tidak' : '',
			'VTAMBAHAN_BB2'					=> ($rs->fields['tambahan_bb'] == 'y') ? 'Ya' : '',
			'VNILAI_HB1'					=> ($rs->fields['nilai_hb'] == 't') ? 'Tidak' : '',
			'VNILAI_HB2'					=> ($rs->fields['nilai_hb'] == 'y') ? 'Ya' : '',
			'VRISIKO_MALNUTRISI_21'			=> ($rs->fields['risiko_malnutrisi_2'] == 't') ? 'Tidak' : '',
			'VRISIKO_MALNUTRISI_22'			=> ($rs->fields['risiko_malnutrisi_2'] == 'y') ? 'Ya' : '',
			'STATUS_MENTAL'					=> $rs->fields['status_mental'],
			'VFRAKTUR1'						=> ($rs->fields['fraktur'] == 't') ? 'Tidak' : '',
			'VFRAKTUR2'						=> ($rs->fields['fraktur'] == 'y') ? 'Ya' : '',
			'VATROPI_OTOT1'					=> ($rs->fields['atropi_otot'] == 't') ? 'Tidak' : '',
			'VATROPI_OTOT2'					=> ($rs->fields['atropi_otot'] == 'y') ? 'Ya' : '',
			'VPENDENGARAN1'					=> ($rs->fields['pendengaran'] == 'normal') ? 'Normal' : '',
			'VPENDENGARAN2'					=> ($rs->fields['pendengaran'] == 'kurang') ? 'Kurang Pendengaran (Ka/Ki)' : '',
			'VPENDENGARAN3'					=> ($rs->fields['pendengaran'] == 'gangguan') ? 'Gangguan Pendengaran' : '',
			'VPENDENGARAN4'					=> ($rs->fields['pendengaran'] == 'lainnya') ? 'Lainnya' : '',
			'VPENGLIHATAN1'					=> ($rs->fields['penglihatan'] == 'normal') ? 'Normal' : '',
			'VPENGLIHATAN2'					=> ($rs->fields['penglihatan'] == 'kacamata') ? 'Kaca Mata' : '',
			'VPENGLIHATAN3'					=> ($rs->fields['penglihatan'] == 'lensa_kontak') ? 'Lensa Kontak' : '',
			'VPENGLIHATAN4'					=> ($rs->fields['penglihatan'] == 'lainnya') ? 'Lainnya' : '',
			'VBICARA'						=> $rs->fields['bicara'],
			'VBICARA2'						=> ($rs->fields['bicara'] == 'kelainan') ? 'Kelainan Bicara' : '',
			'VPOLA_PERNAFASAN'				=> $rs->fields['pola_pernafasan'],
			'VPOLA_PERNAFASAN1'				=> $rs->fields['pola_pernafasan_1'],
			'VBATUK1'						=> ($rs->fields['batuk'] == 't') ? 'Tidak' : '',
			'VBATUK2'						=> ($rs->fields['batuk'] == 'y') ? 'Ya' : '',
			'VKET_BATUK1'					=> ($rs->fields['ket_batuk'] == '1') ? 'Produktif' : '',
			'VKET_BATUK2'					=> ($rs->fields['ket_batuk'] == '0') ? 'Non Produktif' : '',
			'VEKSTREMITAS'					=> $rs->fields['ekstremitas'],
			'VCONJUNGTIVA1'					=> ($rs->fields['conjungtiva'] == 't') ? 'Tidak' : '',
			'VCONJUNGTIVA2'					=> ($rs->fields['conjungtiva'] == 'y') ? 'Ya' : '',
			'VBAB'							=> $rs->fields['bab'],
			'VBAK'							=> $rs->fields['bak'],
			'VWARNA_BAK'					=> $rs->fields['warna_bak'],
			'VALAT_BANTU1'					=> ($rs->fields['alat_bantu'] == 'kateter_suprapubik') ? 'Kateter Suprapubik' : '',
			'VALAT_BANTU2'					=> ($rs->fields['alat_bantu'] == 'kateter_intermiten') ? 'Kateter Intermiten' : '',
			'VALAT_BANTU'					=> $rs->fields['alat_bantu'],
			'VKEBIASAAN_BILA_SAKIT1'		=> ($rs->fields['kebiasaan_bila_sakit'] == 'diobati') ? 'Diobati / Beli obat sendiri' : '',
			'VKEBIASAAN_BILA_SAKIT2'		=> ($rs->fields['kebiasaan_bila_sakit'] == 'jarang') ? 'Jarang / Tidak berobat' : '',
			'VKEBIASAAN_BILA_SAKIT3'		=> ($rs->fields['kebiasaan_bila_sakit'] == 'berobat') ? 'Berobata ke fasilitas kesehatan' : '',
			'VKEBIASAAN_BILA_SAKIT4'		=> ($rs->fields['kebiasaan_bila_sakit'] == 'alternatif') ? 'Alternatif' : '',
			'VGANGGUAN_ISTIRAHAT1'			=> ($rs->fields['gangguan_istirahat'] == 't') ? 'Tidak' : '',
			'VGANGGUAN_ISTIRAHAT2'			=> ($rs->fields['gangguan_istirahat'] == 'y') ? 'Ya' : '',
			'VADAKAH_LUKA1'					=> ($rs->fields['adakah_luka'] == 't') ? 'Tidak' : '',
			'VADAKAH_LUKA2'					=> ($rs->fields['adakah_luka'] == 'y') ? 'Ya' : '',
			'VABDOMEN1'						=> ($rs->fields['abdomen'] == 'linea_alba') ? 'Linea Alba' : '',
			'VABDOMEN2'						=> ($rs->fields['abdomen'] == 'linea_nigra') ? 'Linea Nigra' : '',
			'VABDOMEN3'						=> ($rs->fields['abdomen'] == 'striae_lividae') ? 'Striae Lividae' : '',
			'VABDOMEN4'						=> ($rs->fields['abdomen'] == 'striae_albican') ? 'Striae Albican' : '',
			'VABDOMEN5'						=> ($rs->fields['abdomen'] == 'luka_bekas_operasi') ? 'Luka bekas operasi' : '',
			'VABDOMEN6'						=> ($rs->fields['abdomen'] == 'melebar') ? 'Melebar' : '',
			'VABDOMEN7'						=> ($rs->fields['abdomen'] == 'pelebaran_vena') ? 'Pelebaran Vena' : '',
			'VABDOMEN8'						=> ($rs->fields['abdomen'] == 'melebar_arah_memanjang') ? 'Melebar dengan arah memanjang' : '',
			'VPALPASI_LETAK_PUNGGUNG'		=> $rs->fields['palpasi_letak_punggung'],
			'VPALPASI_PRESENTASI'			=> $rs->fields['palpasi_presentasi'],
			'VPALPASI1'						=> ($rs->fields['palpasi'] == 'nyeri_tekan') ? 'Nyeri tekan' : '',
			'VPALPASI2'						=> ($rs->fields['palpasi'] == 'osborn_tes') ? 'Osborn tes' : '',
			'VPALPASI3'						=> ($rs->fields['palpasi'] == 'cekungan_pada_perut') ? 'Cekungan pada perut' : '',
			'VAUSKULTASI1'					=> ($rs->fields['auskultasi'] == 't') ? 'Tidak Teratur' : '',
			'VAUSKULTASI2'					=> ($rs->fields['auskultasi'] == 'y') ? 'Teratur' : '',
			'VHIS1'							=> ($rs->fields['his'] == 't') ? 'Tidak Teratur' : '',
			'VHIS2'							=> ($rs->fields['his'] == 'y') ? 'Teratur' : '',
			'VINSPEKSI1'					=> ($rs->fields['inspeksi'] == 'darah') ? 'Darah' : '',
			'VINSPEKSI2'					=> ($rs->fields['inspeksi'] == 'lendir') ? 'Lendir' : '',
			'VINSPEKSI3'					=> ($rs->fields['inspeksi'] == 'air_ketuban') ? 'Air Ketuban' : '',
			'VKESAN_PANGGUL'				=> $rs->fields['kesan_panggul'],
			'VPERNAH_DIRAWAT1'				=> ($rs->fields['pernah_dirawat'] == 't') ? 'Tidak' : '',
			'VPERNAH_DIRAWAT2'				=> ($rs->fields['pernah_dirawat'] == 'y') ? 'Pernah' : '',
			'VMASALAH_PERAWATAN1'			=> ($rs->fields['masalah_perawatan'] == 't') ? 'Tidak' : '',
			'VMASALAH_PERAWATAN2'			=> ($rs->fields['masalah_perawatan'] == 'y') ? 'Ada' : '',
			'VSAAT_KEHAMILAN1'				=> ($rs->fields['saat_kehamilan'] == 't') ? 'Tidak' : '',
			'VSAAT_KEHAMILAN2'				=> ($rs->fields['saat_kehamilan'] == 'y') ? 'Ada' : '',
			'VSAAT_KELAHIRAN1'				=> ($rs->fields['saat_kelahiran'] == 't') ? 'Tidak' : '',
			'VSAAT_KELAHIRAN2'				=> ($rs->fields['saat_kelahiran'] == 'y') ? 'Ada' : '',
			'VIMUNISASI1'					=> ($rs->fields['imunisasi'] == 't') ? 'Tidak' : '',
			'VIMUNISASI2'					=> ($rs->fields['imunisasi'] == 'y') ? 'Ada' : '',
			'VKETERLAMBATAN_PERTUMBUHAN1'	=> ($rs->fields['keterlambatan_pertumbuhan'] == 't') ? 'Tidak' : '',
			'VKETERLAMBATAN_PERTUMBUHAN2'	=> ($rs->fields['keterlambatan_pertumbuhan'] == 'y') ? 'Ada' : '',
			'VKETERLAMBATAN_PERKEMBANGAN1'	=> ($rs->fields['keterlambatan_perkembangan'] == 't') ? 'Tidak' : '',
			'VKETERLAMBATAN_PERKEMBANGAN2'	=> ($rs->fields['keterlambatan_perkembangan'] == 'y') ? 'Ada' : '',
			'VSKRENING_RISIKO_JATUH1'		=> ($rs->fields['skrening_risiko_jatuh'] == 'rendah') ? 'Risiko Rendah 0 - 24' : '',
			'VSKRENING_RISIKO_JATUH2'		=> ($rs->fields['skrening_risiko_jatuh'] == 'sedang') ? 'Risiko Sedang 25 - 44' : '',
			'VSKRENING_RISIKO_JATUH3'		=> ($rs->fields['skrening_risiko_jatuh'] == 'tinggi') ? 'Risiko Tinggi > 45' : '',
			'VKONTRAKTUR1'					=> ($rs->fields['kontraktur'] == 't') ? 'Tidak' : '',
			'VKONTRAKTUR2'					=> ($rs->fields['kontraktur'] == 'y') ? 'Ada' : '',
			'VDIKUBITUS1'					=> ($rs->fields['dikubitus'] == 't') ? 'Tidak' : '',
			'VDIKUBITUS2'					=> ($rs->fields['dikubitus'] == 'y') ? 'Ada' : '',
			'VSKOR_TES_MINI_MENTAL1'		=> ($rs->fields['skor_tes_mini_mental'] == 'memori_baik') ? 'Memori Baik (0 - 2)' : '',
			'VSKOR_TES_MINI_MENTAL2'		=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_ringan') ? 'Gangguan Intelektual Ringan (3- 4)' : '',
			'VSKOR_TES_MINI_MENTAL3'		=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_sedang') ? 'Gangguan Sedang (5 - 7)' : '',
			'VSKOR_TES_MINI_MENTAL4'		=> ($rs->fields['skor_tes_mini_mental'] == 'gangguan_berat') ? 'Gangguan Intelektual Berat (8 - 10)' : '',
			'VKEBERSIHAN_JALAN'				=> ($rs->fields['kebersihan_jalan'] == 't') ? 'Kebersihan jalan tidak efektif, ' : '',
			'VPOLA_NAFAS'					=> ($rs->fields['pola_nafas'] == 't') ? 'Pola nafas tidak efektif, ' : '',
			'VGANGGUAN_PERTUKARAN_GAS'		=> ($rs->fields['gangguan_pertukaran_gas'] == 't') ? 'Gangguan Pertukaran Gas, ' : '',
			'VPENURUNAN_CURAH_JANTUNG'		=> ($rs->fields['penurunan_curah_jantung'] == 't') ? 'Penurunan curah jantung, ' : '',
			'VVOL_CAIRAN'					=> ($rs->fields['vol_cairan'] == 't') ? 'Kelebihan/kekurangan vol cairan*, ' : '',
			'VDIARE'						=> ($rs->fields['diare'] == 't') ? 'Diare, ' : '',
			'VKONSTIPASI'					=> ($rs->fields['konstipasi'] == 't') ? 'Konstipasi*, ' : '',
			'VRETENSIO_URINE'				=> ($rs->fields['vol_cairan'] == 't') ? 'Retensio Urine, ' : '',
			'VINKONTINENSIA_URINE'			=> ($rs->fields['inkontinensia_urine'] == 't') ? 'Inkontinensia Urine, ' : '',
			'VGANGGUAN_KESEIMBANGAN_CAIRAN'	=> ($rs->fields['gangguan_keseimbangan_cairan'] == 't') ? 'Gangguan keseimbangan cairan & elektrolit, ' : '',
			'VRISIKO_SYOK'					=> ($rs->fields['risiko_syok'] == 't') ? 'Risiko syok / Syok *, ' : '',
			'VRISIKO_CIDERA'				=> ($rs->fields['risiko_cidera'] == 't') ? 'Risiko Cidera, ' : '',
			'VPERUBAHAN_PERFUSI'			=> ($rs->fields['perubahan_perfusi'] == 't') ? 'Perubahan perfusi jaringan cerebral / perifer *, ' : '',
			'VINTOLERANSI_AKTIFITAS'		=> ($rs->fields['intoleransi_aktifitas'] == 't') ? 'Intoleransi aktifitas, ' : '',
			'VNYERI'						=> ($rs->fields['nyeri'] == 't') ? 'Nyeri, ' : '',
			'VPERUBAHAN_NUTRISI'			=> ($rs->fields['perubahan_nutrisi'] == 't') ? 'Perubahan nutrisi kurang / lebih dari kebutuhan *, ' : '',
			'VHIPERTENSI'					=> ($rs->fields['hipertensi'] == 't') ? 'Hipertensi, ' : '',
			'VRISIKO_INFEKSI'				=> ($rs->fields['risiko_infeksi'] == 't') ? 'Risiko Infeksi / Infeksi *, ' : '',
			'VGANGGUAN_MOBILITAS_FISIK'		=> ($rs->fields['gangguan_mobilitas_fisik'] == 't') ? 'Gangguan Mobilitas Fisik, ' : '',
			'VKURANG_PERAWATAN'				=> ($rs->fields['kurang_perawatan'] == 't') ? 'Kurang Perawatan, ' : '',
			'VGANGGUAN_POLA_TIDUR'			=> ($rs->fields['gangguan_pola_tidur'] == 't') ? 'Gangguan Pola Tidur, ' : '',
			'VGANGGUAN_INTEGRASI_KULIT'		=> ($rs->fields['gangguan_integrasi_kulit'] == 't') ? 'Gangguan integrasi kulit, ' : '',
			'VKURANG_PENGETAHUAN'			=> ($rs->fields['kurang_pengetahuan'] == 't') ? 'Kurang pengetahuan, ' : '',
			'VKOPING_TIDAK_EFEKTIF'			=> ($rs->fields['koping_tidak_efektif'] == 't') ? 'Koping tidak efektif, ' : '',
			'VGANGGUAN_KOMUNIKASI_VERBAL'	=> ($rs->fields['gangguan_komunikasi_verbal'] == 't') ? 'Gangguan komunikasi verbal, ' : '',
			'VCEMAS'						=> ($rs->fields['cemas'] == 't') ? 'Cemas, ' : '',
			'VGANGGUAN_INTELEKTUAL'			=> ($rs->fields['gangguan_intelektual'] == 't') ? 'Gangguan intelektual, ' : '',
			'VGANGGUAN_TUMBUH_KEMBANG'		=> ($rs->fields['gangguan_tumbuh_kembang'] == 't') ? 'Gangguan tumbuh kembang, ' : '',
			'VMASALAH_KEPERAWATAN1'			=> ($rs->fields['masalah_keperawatan_1'] == 't') ? $rs->fields['ket_masalah_keperawatan_1'].', ' : '',
			'VMASALAH_KEPERAWATAN2'			=> ($rs->fields['masalah_keperawatan_2'] == 't') ? $rs->fields['ket_masalah_keperawatan_2'].', ' : '',
			'VMASALAH_KEPERAWATAN3'			=> ($rs->fields['masalah_keperawatan_3'] == 't') ? $rs->fields['ket_masalah_keperawatan_3'].', ' : '',
			'VMASALAH_KEPERAWATAN4'			=> ($rs->fields['masalah_keperawatan_4'] == 't') ? $rs->fields['ket_masalah_keperawatan_4'].', ' : '',
			'VDIAGNOSA_KEBIDANAN'			=> ($rs->fields['diagnosa_kebidanan'] == 't') ? 'Diagnosa kebidanan '.$rs->fields['ket_diagnosa_kebidanan'] : '',
			'TOTAL_PENGKAJIAN_NUTRISI'		=> $rs->fields['total_pengkajian_nutrisi'],
		));

		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_pengkajian_rawat_inap_perawat_kajian_pasien_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';
		
		$data['kesadaran'] = $this->get_var('kesadaran');
		$data['observasi'] = $this->get_var('observasi');
		$data['respirasi'] = $this->get_var('respirasi');
		$data['kebersihan'] = $this->get_var('kebersihan');
		$data['makan'] = $this->get_var('makan');
		$data['minum'] = $this->get_var('minum');
		$data['pengobatan'] = $this->get_var('pengobatan');
		$data['mobilisasi'] = $this->get_var('mobilisasi');
		$data['eliminasi'] = $this->get_var('eliminasi');
		$data['kesimpulan'] = $this->get_var('kesimpulan');
		$data['penurunan_bb'] = $this->get_var('penurunan_bb');
		$data['diagnosa_khusus'] = $this->get_var('diagnosa_khusus');
		$data['risiko_malnutrisi'] = $this->get_var('risiko_malnutrisi');
		$data['pasien_kurus'] = $this->get_var('pasien_kurus');
		$data['penurunan_bb_1'] = $this->get_var('penurunan_bb_1');
		$data['kondisi'] = $this->get_var('kondisi');
		$data['penyakit'] = $this->get_var('penyakit');
		$data['risiko_malnutrisi_1'] = $this->get_var('risiko_malnutrisi_1');
		$data['asupan_makanan'] = $this->get_var('asupan_makanan');
		$data['gangguan_metabolisme'] = $this->get_var('gangguan_metabolisme');
		$data['tambahan_bb'] = $this->get_var('tambahan_bb');
		$data['nilai_hb'] = $this->get_var('nilai_hb');
		$data['risiko_malnutrisi_2'] = $this->get_var('risiko_malnutrisi_2');
		$data['gcse'] = $this->get_var('gcse');
		$data['gcsv'] = $this->get_var('gcsv');
		$data['gcsm'] = $this->get_var('gcsm');
		$data['status_mental'] = $this->get_var('status_mental');
		$data['ket_status_mental'] = $this->get_var('ket_status_mental');
		$data['extremitas'] = $this->get_var('extremitas');
		$data['fraktur'] = $this->get_var('fraktur');
		$data['ket_fraktur'] = $this->get_var('ket_fraktur');
		$data['atropi_otot'] = $this->get_var('atropi_otot');
		$data['ket_atropi_otot'] = $this->get_var('ket_atropi_otot');
		$data['pendengaran'] = $this->get_var('pendengaran');
		$data['ket_pendengaran'] = $this->get_var('ket_pendengaran');
		$data['penglihatan'] = $this->get_var('penglihatan');
		$data['ket_penglihatan'] = $this->get_var('ket_penglihatan');
		$data['bicara'] = $this->get_var('bicara');
		$data['ket_bicara'] = $this->get_var('ket_bicara');
		$data['pola_pernafasan'] = $this->get_var('pola_pernafasan');
		$data['ket_pola_pernafasan'] = $this->get_var('ket_pola_pernafasan');
		$data['pola_pernafasan_1'] = $this->get_var('pola_pernafasan_1');
		$data['batuk'] = $this->get_var('batuk');
		$data['ket_batuk'] = $this->get_var('ket_batuk');
		$data['ekstremitas'] = $this->get_var('ekstremitas');
		$data['crt'] = $this->get_var('crt');
		$data['conjungtiva'] = $this->get_var('conjungtiva');
		$data['lainnya'] = $this->get_var('lainnya');
		$data['bab'] = $this->get_var('bab');
		$data['ket_bab'] = $this->get_var('ket_bab');
		$data['bak'] = $this->get_var('bak');
		$data['ket_bak'] = $this->get_var('ket_bak');
		$data['warna_bak'] = $this->get_var('warna');
		$data['alat_bantu'] = $this->get_var('alat_bantu');
		$data['jenis_kateter'] = $this->get_var('jenis_kateter');
		$data['ukuran'] = $this->get_var('ukuran');
		$data['tgl_terakhir_ganti'] = $this->get_var('tgl_terakhir_ganti');
		$data['kebiasaan_bila_sakit'] = $this->get_var('kebiasaan_bila_sakit');
		$data['gangguan_istirahat'] = $this->get_var('gangguan_istirahat');
		$data['ket_gangguan_istirahat'] = $this->get_var('ket_gangguan_istirahat');
		$data['adakah_luka'] = $this->get_var('adakah_luka');
		$data['ket_adakah_luka'] = $this->get_var('ket_adakah_luka');
		$data['koping_stres'] = $this->get_var('koping_stres');
		$data['nilai_kepercayaan'] = $this->get_var('nilai_kepercayaan');
		$data['abdomen'] = $this->get_var('abdomen');
		$data['palpasi_tfu'] = $this->get_var('palpasi_tfu');
		$data['palpasi_letak_punggung'] = $this->get_var('palpasi_letak_punggung');
		$data['palpasi_presentasi'] = $this->get_var('palpasi_presentasi');
		$data['palpasi'] = $this->get_var('palpasi');
		$data['auskultasi_djj'] = $this->get_var('auskultasi_djj');
		$data['auskultasi'] = $this->get_var('auskultasi');
		$data['bagian_terendah'] = $this->get_var('bagian_terendah');
		$data['ket_his'] = $this->get_var('ket_his');
		$data['his'] = $this->get_var('his');
		$data['taksiran_berat_janin'] = $this->get_var('taksiran_berat_janin');
		$data['inspeksi'] = $this->get_var('inspeksi');
		$data['inspekulo'] = $this->get_var('inspekulo');
		$data['vt'] = $this->get_var('vt');
		$data['kesan_panggul'] = $this->get_var('kesan_panggul');
		$data['ket_kesan_panggul'] = $this->get_var('ket_kesan_panggul');
		$data['tfu_1'] = $this->get_var('tfu_1');
		$data['lokhea'] = $this->get_var('lokhea');
		$data['kontraksi'] = $this->get_var('kontraksi');
		$data['luka_jalan_lahir'] = $this->get_var('luka_jalan_lahir');
		$data['pernah_dirawat'] = $this->get_var('pernah_dirawat');
		$data['ket_pernah_dirawat'] = $this->get_var('ket_pernah_dirawat');
		$data['masalah_perawatan'] = $this->get_var('masalah_perawatan');
		$data['ket_masalah_perawatan'] = $this->get_var('ket_masalah_perawatan');
		$data['saat_kehamilan'] = $this->get_var('saat_kehamilan');
		$data['ket_saat_kehamilan'] = $this->get_var('ket_saat_kehamilan');
		$data['saat_kelahiran'] = $this->get_var('saat_kelahiran');
		$data['ket_saat_kelahiran'] = $this->get_var('ket_saat_kelahiran');
		$data['imunisasi'] = $this->get_var('imunisasi');
		$data['ket_imunisasi'] = $this->get_var('ket_imunisasi');
		$data['keterlambatan_pertumbuhan'] = $this->get_var('keterlambatan_pertumbuhan');
		$data['ket_keterlambatan_pertumbuhan'] = $this->get_var('ket_keterlambatan_pertumbuhan');
		$data['keterlambatan_perkembangan'] = $this->get_var('keterlambatan_perkembangan');
		$data['ket_keterlambatan_perkembangan'] = $this->get_var('ket_keterlambatan_perkembangan');
		$data['skrening_risiko_jatuh'] = $this->get_var('skrening_risiko_jatuh');
		$data['kontraktur'] = $this->get_var('kontraktur');
		$data['ket_kontraktur'] = $this->get_var('ket_kontraktur');
		$data['dikubitus'] = $this->get_var('dikubitus');
		$data['ket_dikubitus'] = $this->get_var('ket_dikubitus');
		$data['skor_tes_mini_mental'] = $this->get_var('skor_tes_mini_mental');
		$data['kebersihan_jalan'] = $this->get_var('kebersihan_jalan');
		$data['pola_nafas'] = $this->get_var('pola_nafas');
		$data['gangguan_pertukaran_gas'] = $this->get_var('gangguan_pertukaran_gas');
		$data['penurunan_curah_jantung'] = $this->get_var('penurunan_curah_jantung');
		$data['vol_cairan'] = $this->get_var('vol_cairan');
		$data['diare'] = $this->get_var('diare');
		$data['konstipasi'] = $this->get_var('konstipasi');
		$data['retensio_urine'] = $this->get_var('retensio_urine');
		$data['inkontinensia_urine'] = $this->get_var('inkontinensia_urine');
		$data['gangguan_keseimbangan_cairan'] = $this->get_var('gangguan_keseimbangan_cairan');
		$data['risiko_syok'] = $this->get_var('risiko_syok');
		$data['risiko_cidera'] = $this->get_var('risiko_cidera');
		$data['perubahan_perfusi'] = $this->get_var('perubahan_perfusi');
		$data['intoleransi_aktifitas'] = $this->get_var('intoleransi_aktifitas');
		$data['nyeri'] = $this->get_var('nyeri');
		$data['perubahan_nutrisi'] = $this->get_var('perubahan_nutrisi');
		$data['hipertensi'] = $this->get_var('hipertensi');
		$data['risiko_infeksi'] = $this->get_var('risiko_infeksi');
		$data['gangguan_mobilitas_fisik'] = $this->get_var('gangguan_mobilitas_fisik');
		$data['kurang_perawatan'] = $this->get_var('kurang_perawatan');
		$data['gangguan_pola_tidur'] = $this->get_var('gangguan_pola_tidur');
		$data['gangguan_integrasi_kulit'] = $this->get_var('gangguan_integrasi_kulit');
		$data['kurang_pengetahuan'] = $this->get_var('kurang_pengetahuan');
		$data['koping_tidak_efektif'] = $this->get_var('koping_tidak_efektif');
		$data['gangguan_komunikasi_verbal'] = $this->get_var('gangguan_komunikasi_verbal');
		$data['cemas'] = $this->get_var('cemas');
		$data['gangguan_intelektual'] = $this->get_var('gangguan_intelektual');
		$data['ket_gangguan_intelektual'] = $this->get_var('ket_gangguan_intelektual');
		$data['gangguan_tumbuh_kembang'] = $this->get_var('gangguan_tumbuh_kembang');
		$data['masalah_keperawatan_1'] = $this->get_var('masalah_keperawatan_1');
		$data['ket_masalah_keperawatan_1'] = $this->get_var('ket_masalah_keperawatan_1');
		$data['masalah_keperawatan_2'] = $this->get_var('masalah_keperawatan_2');
		$data['ket_masalah_keperawatan_2'] = $this->get_var('ket_masalah_keperawatan_2');
		$data['masalah_keperawatan_3'] = $this->get_var('masalah_keperawatan_3');
		$data['ket_masalah_keperawatan_3'] = $this->get_var('ket_masalah_keperawatan_3');
		$data['masalah_keperawatan_4'] = $this->get_var('masalah_keperawatan_4');
		$data['ket_masalah_keperawatan_4'] = $this->get_var('ket_masalah_keperawatan_4');
		$data['diagnosa_kebidanan'] = $this->get_var('diagnosa_kebidanan');
		$data['ket_diagnosa_kebidanan'] = $this->get_var('ket_diagnosa_kebidanan');
		$data['ket_diagnosa_khusus'] = $this->get_var('ket_diagnosa_khusus');
		$data['asupan_makanan_1'] = $this->get_var('asupan_makanan_1');
		$data['ket_gangguan_metabolisme'] = $this->get_var('ket_gangguan_metabolisme');
		$data['cara_masuk'] = $this->get_var('cara_masuk');
		$data['asal_masuk'] = $this->get_var('asal_masuk');
		$data['skala_nyeri_sebelumnya'] = $this->get_var('skala_nyeri_sebelumnya');
		$data['skala_nyeri_saat_ini'] = $this->get_var('skala_nyeri_saat_ini');
		$data['dikaji_ulang_setiap'] = $this->get_var('dikaji_ulang_setiap');
		$data['total_pengkajian_nutrisi'] = $this->get_var('total_pengkajian_nutrisi');
		
		$sql = "SELECT * FROM askep_ranap_perawat_kajian_pasien WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $data);
		$ok = $base->dbQuery($newsql);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_pasien&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}


  	function sub_pengkajian_rawat_inap_dokter_kajian_pasien($base) /*{{{*/ {
  		// $base->db->debug=true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_kajian_pasien_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_kajian_pasien_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=assesment_pasien_rawat_inap_kajian_dokter.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_kajian_pasien.html');
  		}
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$ardkid = $this->get_var('ardkid');
		$d = new dateparse;
		$tpl->defineDynamicBlock('row');

		$addSQL = '';
		if ($tampil == 't') {
			$addSQL = " AND ardkid = '$ardkid'";
		}else{
			$addSQL = " ORDER BY ardkid DESC LIMIT 1";
		}
		
		$sql = "SELECT * FROM askep_ranap_dokter_kajian_pasien WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sql1 = "SELECT * FROM askep_ranap_dokter_kajian_pasien WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs1  = $base->dbQuery($sql1);

		if (!$rs->EOF) {
			$nm_user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'");
			$nm_perawat = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['perawat']."");
		}

		$sqlper = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
		$rsper = $base->dbquery($sqlper);
		$vperawat = $rsper->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox"');

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		if ($is_print!='t') {
			if ($rs1->EOF) 
			{
				$tpl->assign('row','');
			}
			else
			{
				while (!$rs1->EOF) {
					$tpl->assignDynamic('row', array(
						'DATE' => $rs1->fields['create_date'],
						'TIME' => date('H:i', strtotime($rs1->fields['create_time'])),
						'ARDKID' => $rs1->fields['ardkid'],
						'VUSER' => $nm_user,
						'NAMA_DOKTER' => $rs2->fields['nama_dokter'],
					));
				$tpl->parseConcatDynamic('row');
				$rs1->moveNext();
				}
			}
		}

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		if ($rs->fields['tindakan_diberikan_kepada'] == 'pasien') {
			$ttd = $rs2->fields['name_real'];
		} elseif ($rs->fields['tindakan_diberikan_kepada'] == 'keluarga') {
			$ttd = $rs->fields['ket_keluarga'];
		}
		

		$tpl->assign(array(
			'ARDKID' 						=> $rs->fields['ardkid'],
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'KELUHAN_UTAMA'					=> $rs->fields['keluhan_utama'],
			'RIWAYAT_PENYAKIT_SEKARANG'		=> $rs->fields['riwayat_penyakit_sekarang'],
			'RIWAYAT_PENYAKIT_DAHULU'		=> $rs->fields['riwayat_penyakit_dahulu'],
			'RIWAYAT_PENYAKIT_KELUARGA'		=> $rs->fields['riwayat_penyakit_keluarga'],
			'OBAT_YG_DIKONSUMSI'			=> $rs->fields['obat_yg_dikonsumsi'],
			'KEADAAN_UMUM'					=> $rs->fields['keadaan_umum'],

			'BRKELUHAN_UTAMA'					=> nl2br($rs->fields['keluhan_utama']),
			'BRRIWAYAT_PENYAKIT_SEKARANG'		=> nl2br($rs->fields['riwayat_penyakit_sekarang']),
			'BRRIWAYAT_PENYAKIT_DAHULU'		=> nl2br($rs->fields['riwayat_penyakit_dahulu']),
			'BRRIWAYAT_PENYAKIT_KELUARGA'		=> nl2br($rs->fields['riwayat_penyakit_keluarga']),
			'BROBAT_YG_DIKONSUMSI'			=> nl2br($rs->fields['obat_yg_dikonsumsi']),
			'BRKEADAAN_UMUM'					=> nl2br($rs->fields['keadaan_umum']),

			'BB'							=> $rs->fields['bb'],
			'TB'							=> $rs->fields['tb'],
			'TD'							=> $rs->fields['td'],
			'NADI'							=> $rs->fields['nadi'],
			'SUHU'							=> $rs->fields['suhu'],
			'RR'							=> $rs->fields['rr'],
			'GCSE'							=> $rs->fields['gcse'],
			'GCSV'							=> $rs->fields['gcsv'],
			'GCSM'							=> $rs->fields['gcsm'],

			'KULIT'							=> $rs->fields['kulit'],
			'KEPALA_LEHER'					=> $rs->fields['kepala_leher'],
			'DADA'							=> $rs->fields['dada'],
			'JANTUNG'						=> $rs->fields['jantung'],
			'PARU'							=> $rs->fields['paru'],
			'ABDOMEN'						=> $rs->fields['abdomen'],
			'GENITALIA'						=> $rs->fields['genitalia'],
			'ANGGOTA_GERAK'					=> $rs->fields['anggota_gerak'],
			'LAINNYA'						=> $rs->fields['lainnya'],
			'STATUS_LOKALIS'				=> $rs->fields['status_lokalis'],
			'PEMERIKSAAN_PENUNJANG'			=> $rs->fields['pemeriksaan_penunjang'],
			'DIAGNOSA_UTAMA'				=> $rs->fields['diagnosa_utama'],
			'DIAGNOSA_BANDING'				=> $rs->fields['diagnosa_banding'],
			'DAFTAR_MASALAH'				=> $rs->fields['daftar_masalah'],
			'PROGRAM'						=> $rs->fields['program'],
			'TERAPI'						=> $rs->fields['terapi'],

			'BRKULIT'							=> nl2br($rs->fields['kulit']),
			'BRKEPALA_LEHER'					=> nl2br($rs->fields['kepala_leher']),
			'BRDADA'							=> nl2br($rs->fields['dada']),
			'BRJANTUNG'						=> nl2br($rs->fields['jantung']),
			'BRPARU'							=> nl2br($rs->fields['paru']),
			'BRABDOMEN'						=> nl2br($rs->fields['abdomen']),
			'BRGENITALIA'						=> nl2br($rs->fields['genitalia']),
			'BRANGGOTA_GERAK'					=> nl2br($rs->fields['anggota_gerak']),
			'BRLAINNYA'						=> nl2br($rs->fields['lainnya']),
			'BRSTATUS_LOKALIS'				=> nl2br($rs->fields['status_lokalis']),
			'BRPEMERIKSAAN_PENUNJANG'			=> nl2br($rs->fields['pemeriksaan_penunjang']),
			'BRDIAGNOSA_UTAMA'				=> nl2br($rs->fields['diagnosa_utama']),
			'BRDIAGNOSA_BANDING'				=> nl2br($rs->fields['diagnosa_banding']),
			'BRDAFTAR_MASALAH'				=> nl2br($rs->fields['daftar_masalah']),
			'BRPROGRAM'						=> nl2br($rs->fields['program']),
			'BRTERAPI'						=> nl2br($rs->fields['terapi']),

			'TINDAKAN1'						=> ($rs->fields['tindakan_diberikan_kepada'] == 'pasien') ? 'checked="checked"' : '',
			'TINDAKAN2'						=> ($rs->fields['tindakan_diberikan_kepada'] == 'keluarga') ? 'checked="checked"' : '',
			'EDUKASI'						=> ($rs->fields['edukasi'] == 'y') ? 'checked="checked"' : '',
			'KET_KELUARGA'					=> $rs->fields['ket_keluarga'],
			'KET_TIDAK_DAPAT_DIBERI_EDUKASI'=> $rs->fields['ket_tidak_dapat_diberi_edukasi'],
			'TGL'							=> date('d-m-Y'),
			'JAM'							=> date('H:i'),
			'NAMA_DOKTER' 					=> $rs2->fields['nama_dokter'],
			'PERAWAT'						=> $vperawat,
			'DOCTOR_ID'						=> $rs2->fields['doctor_id'],
			'UMUR'							=> $usia,
			'NM_PERAWAT'					=> $nm_perawat,
			'TTD'							=> $ttd,
			'EDUKASINYA1'					=> ($rs->fields['tindakan_diberikan_kepada'] == 'pasien') ? 'Pasien' : '',
			'EDUKASINYA2'					=> ($rs->fields['tindakan_diberikan_kepada'] == 'keluarga') ? 'Keluarga: ' : '',
			'EDUKASINYAA1'					=> ($rs->fields['edukasi'] == 'y') ? 'Tidak dapat diberikan edukasi karena: ' : '',
		));

		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_pengkajian_rawat_inap_dokter_kajian_pasien_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';
		
		$data['keluhan_utama'] = $this->get_var('keluhan_utama');
		$data['riwayat_penyakit_sekarang'] = $this->get_var('riwayat_penyakit_sekarang');
		$data['riwayat_penyakit_dahulu'] = $this->get_var('riwayat_penyakit_dahulu');
		$data['riwayat_penyakit_keluarga'] = $this->get_var('riwayat_penyakit_keluarga');
		$data['obat_yg_dikonsumsi'] = $this->get_var('obat_yg_dikonsumsi');
		$data['keadaan_umum'] = $this->get_var('keadaan_umum');
		$data['td'] = $this->get_var('td');
		$data['nadi'] = $this->get_var('nadi');
		$data['rr'] = $this->get_var('rr');
		$data['suhu'] = $this->get_var('suhu');
		$data['kulit'] = $this->get_var('kulit');
		$data['kepala_leher'] = $this->get_var('kepala_leher');
		$data['dada'] = $this->get_var('dada');
		$data['jantung'] = $this->get_var('jantung');
		$data['paru'] = $this->get_var('paru');
		$data['abdomen'] = $this->get_var('abdomen');
		$data['genitalia'] = $this->get_var('genitalia');
		$data['anggota_gerak'] = $this->get_var('anggota_gerak');
		$data['lainnya'] = $this->get_var('lainnya');
		$data['status_lokalis'] = $this->get_var('status_lokalis');
		$data['pemeriksaan_penunjang'] = $this->get_var('pemeriksaan_penunjang');
		$data['diagnosa_utama'] = $this->get_var('diagnosa_utama');
		$data['diagnosa_banding'] = $this->get_var('diagnosa_banding');
		$data['daftar_masalah'] = $this->get_var('daftar_masalah');
		$data['program'] = $this->get_var('program');
		$data['terapi'] = $this->get_var('terapi');
		$data['tindakan_diberikan_kepada'] = $this->get_var('tindakan');
		$data['ket_keluarga'] = $this->get_var('ket_keluarga');
		$data['ket_tidak_dapat_diberi_edukasi'] = $this->get_var('ket_tidak_dapat_diberi_edukasi');
		$data['bb'] = $this->get_var('bb');
		$data['tb'] = $this->get_var('tb');
		$data['gcse'] = $this->get_var('gcse');
		$data['gcsv'] = $this->get_var('gcsv');
		$data['gcsm'] = $this->get_var('gcsm');
		$data['perawat'] = $this->get_var('perawat');
		$data['doctor_id'] = $this->get_var('doctor_id');
		$data['edukasi'] = $this->get_var('edukasi');
		
		$sql = "SELECT * FROM askep_ranap_dokter_kajian_pasien WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $data);
		$ok = $base->dbQuery($newsql);

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_dokter_kajian_pasien&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}


  	function sub_pengkajian_rawat_inap_perawat_transfer_pasien($base) /*{{{*/ {
  		// $base->db->debug=true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_transfer_pasien_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_transfer_pasien_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=lembar_transfer_pasien.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_transfer_pasien.html');
  		}
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$arptid = $this->get_var('arptid');
		$d = new dateparse;
		$tpl->defineDynamicBlock('alat_terpasang');
		$tpl->defineDynamicBlock('obat');

		$addSQL = '';
		if ($tampil == 't') {
			$addSQL = " AND arptid = '$arptid'";
		}else{
			$addSQL = " ORDER BY arptid DESC LIMIT 1";
		}
		
		$sql = "SELECT * FROM askep_ranap_perawat_transfer_pasien WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sql1 = "SELECT * FROM askep_ranap_perawat_transfer_pasien WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs1  = $base->dbQuery($sql1);

		if (!$rs->EOF) {
			$nm_user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'");
			$pengirim = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['per_pengirim']."");
			$penerima = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['per_penerima']."");
		}

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		if ($rs->fields['jam_dipindah'] != '') {
			$vjam = date('H', strtotime($rs->fields['jam_dipindah']));
		}else{
			$vjam = date('H');
		}

		if ($rs->fields['jam_dipindah'] != '') {
			$vmenit = date('i', strtotime($rs->fields['jam_dipindah']));
		}else{
			$vmenit = date('i');
		}

		$sql_per = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
  		$rs_per = $base->dbquery($sql_per);
  		$rs_per2 = $base->dbquery($sql_per);
  		$perawat = $rs_per->getMenu2('p_pengirim', $rs->fields['per_pengirim'], true, false, 0, 'class="textbox"');
  		$perawat2 = $rs_per2->getMenu2('p_penerima', $rs->fields['per_penerima'], true, false, 0, 'class="textbox"');

		$tpl->assign(array(
			'ARPTID' 						=> $rs->fields['artkid'],
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'KELUHAN_UTAMA'					=> $rs->fields['keluhan_utama'],
			'TGL'							=> date('d-m-Y', strtotime($rs->fields['create_date'])),
			'JAM'							=> date('H:i', strtotime($rs->fields['create_time'])),
			'NAMA_DOKTER' 					=> $rs2->fields['nama_dokter'],
			'DOCTOR_ID'						=> $rs2->fields['doctor_id'],
			'UMUR'							=> $usia,
			'TGL_MASUK_RS'					=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM_MASUK_RS'					=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'DPJP'		 					=> $rs2->fields['nama_dokter'],
			'TGL_PINDAH'		 			=> date('d-m-Y', strtotime($rs->fields['tgl_dipindah'])),
			'HH'							=> $d->get_combo_option_hour($vjam),
		    'II'							=> $d->get_combo_option_minute($vmenit),
		    'JAM_PINDAH'					=> $rs->fields['jam_dipindah'],
		    'TUJUAN'						=> $rs->fields['ruang_tujuan'],
		    'ATAS_PERMINTAAN1'				=> ($rs->fields['atas_permintaan'] == 'dokter') ? 'checked="checked"' : '',
			'ATAS_PERMINTAAN2'				=> ($rs->fields['atas_permintaan'] == 'pasien_keluarga') ? 'checked="checked"' : '',
			'TUJUAN_TRANSFER1'				=> ($rs->fields['tujuan_transfer'] == 'pindah_rawat') ? 'checked="checked"' : '',
			'TUJUAN_TRANSFER2'				=> ($rs->fields['tujuan_transfer'] == 'pemeriksaan_penunjang') ? 'checked="checked"' : '',
			'ATAS_PERMINTAAN3'				=> ($rs->fields['atas_permintaan'] == 'lainnya') ? 'checked="checked"' : '',
			'RIWAYAT_ALERGI1'				=> ($rs->fields['riwayat_alergi'] == 't') ? 'checked="checked"' : '',
			'RIWAYAT_ALERGI2'				=> ($rs->fields['riwayat_alergi'] == 'y') ? 'checked="checked"' : '',
			'KET_RIWAYAT_ALERGI'			=> $rs->fields['ket_riwayat_alergi'],
			'RIWAYAT_PERJALANAN_PENYAKIT'	=> $rs->fields['riwayat_perjalanan_penyakit'],
			'KEADAAN_UMUM1'					=> ($rs->fields['keadaan_umum'] == 'baik') ? 'checked="checked"' : '',
			'KEADAAN_UMUM2'					=> ($rs->fields['keadaan_umum'] == 'sedang') ? 'checked="checked"' : '',
			'KEADAAN_UMUM3'					=> ($rs->fields['keadaan_umum'] == 'lemah') ? 'checked="checked"' : '',
			'GCSE'							=> $rs->fields['gcse'],
			'GCSV'							=> $rs->fields['gcsv'],
			'GCSM'							=> $rs->fields['gcsm'],
			'BB'							=> $rs->fields['bb'],
			'TB'							=> $rs->fields['tb'],
			'TD'							=> $rs->fields['td'],
			'NADI'							=> $rs->fields['nadi'],
			'SUHU'							=> $rs->fields['suhu'],
			'RR'							=> $rs->fields['rr'],
			'GDS'							=> $rs->fields['gds'],
			'SPO2'							=> $rs->fields['spo2'],
			'PERDARAHAN1'					=> ($rs->fields['perdarahan'] == 'y') ? 'checked="checked"' : '',
			'PERDARAHAN2'					=> ($rs->fields['perdarahan'] == 't') ? 'checked="checked"' : '',
			'KONTRAKSI_UTERUS'				=> $rs->fields['kontraksi_uterus'],
			'CACAT_BAWAAN1'					=> ($rs->fields['cacat_bawaan'] == 'y') ? 'checked="checked"' : '',
			'CACAT_BAWAAN2'					=> ($rs->fields['cacat_bawaan'] == 't') ? 'checked="checked"' : '',
			'APGAR_SCORE'					=> $rs->fields['apgar_score'],
			'CAP_KAKI_BAYI1'				=> ($rs->fields['cap_kaki_bayi'] == 'y') ? 'checked="checked"' : '',
			'CAP_KAKI_BAYI2'				=> ($rs->fields['cap_kaki_bayi'] == 't') ? 'checked="checked"' : '',
			'LABORATORIUM'					=> $rs->fields['laboratorium'],
			'RADIOLOGI'						=> $rs->fields['radiologi'],
			'EKG'							=> $rs->fields['ekg'],
			'LAINNYA'						=> $rs->fields['lainnya'],
			'DIAGNOSA_MEDIK'				=> $rs->fields['diagnosa_medik'],
			'LAINNYA_1'						=> $rs->fields['lainnya_1'],
			'LAINNYA_2'						=> $rs->fields['lainnya_2'],
			'KU_SEL1'						=> ($rs->fields['ku_sel'] == 'baik') ? 'checked="checked"' : '',
			'KU_SEL2'						=> ($rs->fields['ku_sel'] == 'sedang') ? 'checked="checked"' : '',
			'KU_SEL3'						=> ($rs->fields['ku_sel'] == 'lemah') ? 'checked="checked"' : '',
			'KU_SES1'						=> ($rs->fields['ku_ses'] == 'baik') ? 'checked="checked"' : '',
			'KU_SES2'						=> ($rs->fields['ku_ses'] == 'sedang') ? 'checked="checked"' : '',
			'KU_SES3'						=> ($rs->fields['ku_ses'] == 'lemah') ? 'checked="checked"' : '',
			'GCSE_SEL'						=> $rs->fields['gcse_sel'],
			'GCSE_SES'						=> $rs->fields['gcse_ses'],
			'GCSV_SEL'						=> $rs->fields['gcsv_sel'],
			'GCSV_SES'						=> $rs->fields['gcsv_ses'],
			'GCSM_SEL'						=> $rs->fields['gcsm_sel'],
			'GCSM_SES'						=> $rs->fields['gcsm_ses'],
			'TD_SEL'						=> $rs->fields['td_sel'],
			'TD_SES'						=> $rs->fields['td_ses'],
			'HR_SEL'						=> $rs->fields['hr_sel'],
			'HR_SES'						=> $rs->fields['hr_ses'],
			'RR_SEL'						=> $rs->fields['rr_sel'],
			'RR_SES'						=> $rs->fields['rr_ses'],
			'SPO2_SEL'						=> $rs->fields['spo2_sel'],
			'SPO2_SES'						=> $rs->fields['spo2_ses'],
			'CATATAN_LAIN_SEL'				=> $rs->fields['catatan_lainnya_sel'],
			'CATATAN_LAIN_SES'				=> $rs->fields['catatan_lainnya_ses'],
			'LEVEL_PASIEN1'					=> ($rs->fields['level_pasien'] == '0') ? 'checked="checked"' : '',
			'LEVEL_PASIEN2'					=> ($rs->fields['level_pasien'] == '1') ? 'checked="checked"' : '',
			'LEVEL_PASIEN3'					=> ($rs->fields['level_pasien'] == '2') ? 'checked="checked"' : '',
			'LEVEL_PASIEN4'					=> ($rs->fields['level_pasien'] == '3') ? 'checked="checked"' : '',
			'PETUGAS_TRANSFER1'				=> ($rs->fields['petugas_transfer'] == 'kurir') ? 'checked="checked"' : '',
			'PETUGAS_TRANSFER2'				=> ($rs->fields['petugas_transfer'] == 'perawat') ? 'checked="checked"' : '',
			'PETUGAS_TRANSFER3'				=> ($rs->fields['petugas_transfer'] == 'dokter') ? 'checked="checked"' : '',
			'PETUGAS_TRANSFER4'				=> ($rs->fields['petugas_transfer'] == 'petugas') ? 'checked="checked"' : '',
			'AMBUBAG'						=> ($rs->fields['ambubag'] == 't') ? 'checked="checked"' : '',
			'ALAT_VITAL_SIGN'				=> ($rs->fields['alat_vital_sign'] == 't') ? 'checked="checked"' : '',
			'OKSIGEN_TRANSPORT'				=> ($rs->fields['oksigen_transport'] == 't') ? 'checked="checked"' : '',
			'BEDSEIDE_MONITOR'				=> ($rs->fields['bedseide_monitor'] == 't') ? 'checked="checked"' : '',
			'SUCTION_PORTABLE'				=> ($rs->fields['suction_portable'] == 't') ? 'checked="checked"' : '',
			'OBAT_EMERGENCY'				=> ($rs->fields['obat_emergency'] == 't') ? 'checked="checked"' : '',
			'SYRING_PUMP'					=> ($rs->fields['syring_pump'] == 't') ? 'checked="checked"' : '',
			'INPUS_PUMP'					=> ($rs->fields['inpus_pump'] == 't') ? 'checked="checked"' : '',
			'VTUJUAN_TRANSFER1'				=> ($rs->fields['tujuan_transfer'] == 'pindah_rawat') ? 'Pindah rawat' : '',
			'VTUJUAN_TRANSFER2'				=> ($rs->fields['tujuan_transfer'] == 'pemeriksaan_penunjang') ? 'Pemeriksaan Penunjang' : '',
			'VATAS_PERMINTAAN1'				=> ($rs->fields['atas_permintaan'] == 'dokter') ? 'Dokter' : '',
			'VATAS_PERMINTAAN2'				=> ($rs->fields['atas_permintaan'] == 'pasien_keluarga') ? 'Pasien / Keluraga' : '',
			'VATAS_PERMINTAAN3'				=> ($rs->fields['atas_permintaan'] == 'lainnya') ? 'Lainnya' : '',
			'VRIWAYAT_ALERGI1'				=> ($rs->fields['riwayat_alergi'] == 't') ? 'Tidak' : '',
			'VRIWAYAT_ALERGI2'				=> ($rs->fields['riwayat_alergi'] == 'y') ? 'Ya' : '',
			'VKEADAAN_UMUM'					=> $rs->fields['keadaan_umum'],
			'VPERDARAHAN1'					=> ($rs->fields['perdarahan'] == 't') ? 'Tidak' : '',
			'VPERDARAHAN2'					=> ($rs->fields['perdarahan'] == 'y') ? 'Ya' : '',
			'VCACAT_BAWAAN1'				=> ($rs->fields['cacat_bawaan'] == 't') ? 'Tidak' : '',
			'VCACAT_BAWAAN2'				=> ($rs->fields['cacat_bawaan'] == 'y') ? 'Ya' : '',
			'VCAP_KAKI_BAYI1'				=> ($rs->fields['cap_kaki_bayi'] == 't') ? 'Tidak' : '',
			'VCAP_KAKI_BAYI2'				=> ($rs->fields['cap_kaki_bayi'] == 'y') ? 'Ya' : '',
			'VKU'							=> $rs->fields['ku_sel'],
			'VKU2'							=> $rs->fields['ku_ses'],
			'VLEVEL_PASIEN'					=> $rs->fields['level_pasien'],
			'VPETUGAS1'						=> ($rs->fields['petugas_transfer'] == 'kurir') ? 'Kurir' : '',
			'VPETUGAS2'						=> ($rs->fields['petugas_transfer'] == 'perawat') ? 'Perawat' : '',
			'VPETUGAS3'						=> ($rs->fields['petugas_transfer'] == 'dokter') ? 'Dokter' : '',
			'VPETUGAS4'						=> ($rs->fields['petugas_transfer'] == 'petugas') ? 'Petugas Ambulance' : '',
			'VALAT1'						=> ($rs->fields['ambubag'] == 't') ? 'Ambubag,' : '',
			'VALAT2'						=> ($rs->fields['alat_vital_sign'] == 't') ? 'Alat Vital Sign,' : '',
			'VALAT3'						=> ($rs->fields['oksigen_transport'] == 't') ? 'Oksigen Transport,' : '',
			'VALAT4'						=> ($rs->fields['bedseide_monitor'] == 't') ? 'Bedseide Monitor,' : '',
			'VALAT5'						=> ($rs->fields['suction_portable'] == 't') ? 'Suction Portable,' : '',
			'VALAT6'						=> ($rs->fields['obat_emergency'] == 't') ? 'Obat Emergncy,' : '',
			'VALAT7'						=> ($rs->fields['syring_pump'] == 't') ? 'Syring Pump,' : '',
			'VALAT8'						=> ($rs->fields['inpus_pump'] == 't') ? 'Inpus Pump' : '',
			'P_PENGIRIM'					=> $perawat,
			'P_PENERIMA'					=> $perawat2,
			'PENGIRIM'						=> $pengirim,
			'PENERIMA'						=> $penerima,
		));
		
		//alat terpasang
		$sql_alat = "SELECT * FROM transfer_pasien_alat_terpasang  WHERE regpid='$regpid'";
		$rs_alat = $base->dbQuery($sql_alat);
		if ($rs_alat->EOF) {
			$tpl->assign('alat_terpasang', '');

		}
		$no = 0;
		while (!$rs_alat->EOF) {
			$no++;
			$tpl->assignDynamic('alat_terpasang', array(
				'NO' => $no,
				'ALAT_TERPASANG' => $rs_alat->fields['alat_terpasang'],
				'TGL_TERPASANG'  => date('d-m-Y', strtotime($rs_alat->fields['tgl_terpasang'])),
			));
		$tpl->parseConcatDynamic('alat_terpasang');
		$rs_alat->moveNext();
		}

		//obat
		$sql_obat = "SELECT * FROM transfer_pasien_obat  WHERE regpid='$regpid'";
		$rs_obat = $base->dbQuery($sql_obat);
		if ($rs_obat->EOF) {
			$tpl->assign('obat', '');

		}
		$no = 0;
		while (!$rs_obat->EOF) {
			$no++;
			$tpl->assignDynamic('obat', array(
				'NO' => $no,
				'OBAT' => $rs_obat->fields['obat'],
				'JUMLAH' => $rs_obat->fields['jumlah'],
			));
		$tpl->parseConcatDynamic('obat');
		$rs_obat->moveNext();
		}

		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_pengkajian_rawat_inap_perawat_transfer_pasien_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$hh = $this->get_var('hhh');
		$ii = $this->get_var('iii');
		$jam_dipindah = $hh.":".$ii.":00";
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		
		$data['doctor_id'] = $this->get_var('doctor_id');
		$data['jam_dipindah'] = $jam_dipindah;
		$data['tujuan_transfer'] = $this->get_var('alasan_transfer');
		$data['atas_permintaan'] = $this->get_var('atas_permintaan');
		$data['riwayat_alergi'] = $this->get_var('riwayat_alergi');
		$data['ket_riwayat_alergi'] = $this->get_var('ket_riwayat_alergi');
		$data['riwayat_perjalanan_penyakit'] = $this->get_var('riwayat_perjalanan_penyakit');
		$data['keadaan_umum'] = $this->get_var('keadaan_umum');
		$data['gcse'] = $this->get_var('gcse');
		$data['gcsv'] = $this->get_var('gcsv');
		$data['gcsm'] = $this->get_var('gcsm');
		$data['td'] = $this->get_var('td');
		$data['rr'] = $this->get_var('rr');
		$data['spo2'] = $this->get_var('spo2');
		$data['perdarahan'] = $this->get_var('perdarahan');
		$data['kontraksi_uterus'] = $this->get_var('kontraksi_uterus');
		$data['cacat_bawaan'] = $this->get_var('cacat_bawaan');
		$data['apgar_score'] = $this->get_var('apgar_score');
		$data['cap_kaki_bayi'] = $this->get_var('cap_kaki_bayi');
		$data['laboratorium'] = $this->get_var('laboratorium');
		$data['radiologi'] = $this->get_var('radiologi');
		$data['ekg'] = $this->get_var('ekg');
		$data['lainnya'] = $this->get_var('lainnya');
		$data['diagnosa_medik'] = $this->get_var('diagnosa_medik');
		$data['ku_sel'] = $this->get_var('ku_sel');
		$data['ku_ses'] = $this->get_var('ku_ses');
		$data['gcse_sel'] = $this->get_var('gcse_sel');
		$data['gcsv_sel'] = $this->get_var('gcsv_sel');
		$data['gcsm_sel'] = $this->get_var('gcsm_sel');
		$data['gcse_ses'] = $this->get_var('gcse_ses');
		$data['gcsv_ses'] = $this->get_var('gcsv_ses');
		$data['gcsm_ses'] = $this->get_var('gcsm_ses');
		$data['td_ses'] = $this->get_var('td_ses');
		$data['td_sel'] = $this->get_var('td_sel');
		$data['hr_ses'] = $this->get_var('hr_ses');
		$data['hr_sel'] = $this->get_var('hr_sel');
		$data['rr_ses'] = $this->get_var('rr_ses');
		$data['rr_sel'] = $this->get_var('rr_sel');
		$data['spo2_ses'] = $this->get_var('spo2_ses');
		$data['spo2_sel'] = $this->get_var('spo2_sel');
		$data['catatan_lainnya_ses'] = $this->get_var('catatan_lainnya_ses');
		$data['catatan_lainnya_sel'] = $this->get_var('catatan_lainnya_sel');
		$data['level_pasien'] = $this->get_var('level_pasien');
		$data['petugas_transfer'] = $this->get_var('petugas_transfer');
		$data['ambubag'] = $this->get_var('ambubag');
		$data['alat_vital_sign'] = $this->get_var('alat_vital_sign');
		$data['oksigen_transport'] = $this->get_var('oksigen_transport');
		$data['bedseide_monitor'] = $this->get_var('bedseide_monitor');
		$data['suction_portable'] = $this->get_var('suction_portable');
		$data['obat_emergency'] = $this->get_var('obat_emergency');
		$data['syring_pump'] = $this->get_var('syring_pump');
		$data['inpus_pump'] = $this->get_var('inpus_pump');
		$data['lainnya_1'] = $this->get_var('lainnya_1');
		$data['ruang_tujuan'] = $this->get_var('tujuan');
		$data['tgl_dipindah'] = $this->get_var('tgl_dipindah');
		$data['bb'] = $this->get_var('bb');
		$data['tb'] = $this->get_var('tb');
		$data['nadi'] = $this->get_var('nadi');
		$data['suhu'] = $this->get_var('suhu');
		$data['gds'] = $this->get_var('gds');
		$data['lainnya_2'] = $this->get_var('lainnya_2');
		$data['per_pengirim'] = $this->get_var('p_pengirim');
		$data['per_penerima'] = $this->get_var('p_penerima');

		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM askep_ranap_perawat_transfer_pasien WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM askep_ranap_perawat_transfer_pasien WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		//add alat terpsang
		$alat=array();
		$add_alat_terpasang = $this->get_var('add_alat_terpasang', array());
		if (count($add_alat_terpasang)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$alat_terpasang = $this->get_var('alat_terpasang', array());
			$tgl_terpasang = $this->get_var('tgl_terpasang', array());
			$sql ="delete FROM transfer_pasien_alat_terpasang WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_alat_terpasang as $row => $val) {
				$alat['regpid'] = $regpid;
				$alat['pid'] = $pid;
				$alat['alat_terpasang'] = $alat_terpasang[$x];
				$alat['tgl_terpasang'] = $tgl_terpasang[$x];
				$alat['create_time'] = 'now()';
				$alat['modify_time'] = 'now()';
				$alat['modify_id'] = $_SESSION['userdata']->pid;
				$alat['create_id'] = $_SESSION['userdata']->pid;

				$sql ="SELECT * FROM transfer_pasien_alat_terpasang WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $alat);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
		}

		//add obat
		$obat=array();
		$add_obat = $this->get_var('add_obat', array());
		if (count($add_obat)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$obatnya = $this->get_var('obat', array());
			$jumlah = $this->get_var('jumlah', array());
			$sql ="delete FROM transfer_pasien_obat WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_obat as $row => $val) {
				$obat['regpid'] = $regpid;
				$obat['pid'] = $pid;
				$obat['obat'] = $obatnya[$x];
				$obat['jumlah'] = $jumlah[$x];
				$obat['create_time'] = 'now()';
				$obat['modify_time'] = 'now()';
				$obat['modify_id'] = $_SESSION['userdata']->pid;
				$obat['create_id'] = $_SESSION['userdata']->pid;

				$sql ="SELECT * FROM transfer_pasien_obat WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $obat);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_transfer_pasien&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}

  	function sub_ttd_pentablet($base)/*{{{*/
  	{
  		$jenis = $this->get_var('jenis');
  		$tpl = $base->_get_tpl('ttd_pentablet.html');
  		$tpl->assign(array(
  			'VJENIS'	=> $jenis,
  		));
  		$this->tpl = $tpl;
  	}/*}}}*/

  	function sub_pengkajian_rawat_inap_perawat_discharge($base) /*{{{*/ {
  		// $base->db->debug=true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_discharge_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_discharge_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=discharge_plannig.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_discharge.html');
  		}
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$arpdid = $this->get_var('arpdid');
		$d = new dateparse;

		$addSQL = '';
		if ($tampil == 't') {
			$addSQL = " AND arpdid = '$arpdid'";
		}else{
			$addSQL = " ORDER BY arpdid DESC LIMIT 1";
		}
		
		$sql = "SELECT * FROM askep_ranap_perawat_discharge_planning WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
				'DISTTD'			=> 'none',
				'DISTTDNURSE'			=> 'none',
				'diagnosa_pentablet'	=> '',
				'nurse_diagnosa_pentablet'	=> '',
				'SRC_IMAGE_TTD'		=> "",
				'SRC_IMAGE_TTD_NURSE'		=> "",
			));
		}else{
			$canvas[$idx] ="<div class='m-signature-pad' ><div class='m-signature-pad--body'><canvas id='canvas_".$idx."' width='700' height='180' style='border: 1px solid black;'></canvas></div></div>";
            $canvas[$idx] .="<script  type=\"text/javascript\"> var s_canvas_".$idx." = document.getElementById('canvas_'+".$idx.");var ctx_".$idx." = s_canvas_".$idx.".getContext('2d');var img_".$idx." = new Image; img_".$idx.".onload = function(){ ctx_".$idx.".drawImage(img_".$idx.",0,0); }; img_".$idx.".src ='".$data['diagnosa_pentablet']."';</script>";
			$canvas_nurse ="<div class='m-signature-nurse' ><div class='m-signature-pad--body'><canvas id='canvas_nurse' width='200' height='100' style='border: 0px solid black;'></canvas></div></div>";
			$canvas_nurse .= "<script  type=\"text/javascript\"> var s_canvas_nurse = document.getElementById('canvas_nurse');var ctx_nurse = s_canvas_nurse.getContext('2d');var img_nurse = new Image; img_nurse.onload = function(){ ctx_nurse.drawImage(img_nurse,0,0); }; img_nurse.src ='".$rs->fields['nurse_ttd_pentablet']."';</script>";

			$canvas_doc ="<div class='m-signature-pad' ><div class='m-signature-pad--body'><canvas id='canvas_doc' width='200' height='100' style='border: 0px solid black;'></canvas></div></div>";
			$canvas_doc .= "<script  type=\"text/javascript\"> var s_canvas_doc = document.getElementById('canvas_doc');var ctx_doc = s_canvas_doc.getContext('2d');var img_doc = new Image; img_doc.onload = function(){ ctx_doc.drawImage(img_doc,0,0); }; img_doc.src ='".$rs->fields['ttd_pentablet']."';</script>";
 			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
				'diagnosa_pentablet'	=> $rs->fields['ttd_pentablet'],
				'diagnosa_pentablet_canvas'	=> $canvas_doc,
				'DISTTDPEN'			=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
				'DISTTD'			=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
				'nurse_diagnosa_pentablet'	=> $rs->fields['nurse_ttd_pentablet'],
				'nurse_diagnosa_pentablet_canvas'	=> $canvas_nurse,
				'DISTTDPENNURSE'			=> $rs->fields['nurse_ttd_pentablet'] == "" ? '' : 'none',
				'DISTTDNURSE'			=> $rs->fields['nurse_ttd_pentablet'] == "" ? 'none' : '',
				'nurse_diagnosa_pentablet'	=> $rs->fields['nurse_ttd_pentablet'],

				'SRC_IMAGE_TTD'		=> $rs->fields['ttd_pentablet'],
				'SRC_IMAGE_TTD_NURSE'		=> $rs->fields['nurse_ttd_pentablet'],
			));
		}

		$sql1 = "SELECT * FROM askep_ranap_perawat_discharge_planning WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs1  = $base->dbQuery($sql1);

		if (!$rs->EOF) {
			if($rs->fields['perawat'] == ''){
				$perawat = 'Perawat';
			}else{
				$perawat = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['perawat']."");
			}
			$nm_user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'");
			$per = $perawat;
		}

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date, b.discharge_date,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sql_per = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
  		$rs_per = $base->dbquery($sql_per);
  		$perawat = $rs_per->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'onchange="click_perawat()",class="textbox"');

		$tpl->assign(array(
			'ARPTID' 						=> $rs->fields['arptid'],
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'DOCTOR_ID'						=> $rs2->fields['doctor_id'],
			'TGL_MASUK'						=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'TGL_KELUAR'					=> ($rs2->fields['discharge_date'] != '') ? date('d-m-Y', strtotime($rs2->fields['discharge_date'])) : '',
			'DOKTER_PENGIRIM'				=> $rs->fields['dokter_pengirim'],
			'DOKTER'						=> $rs2->fields['nama_dokter'],
			'VALASAN_MASUK_RS'				=> $rs->fields['alasan_masuk_rs'],
			'VDIAGNOSA_MEDIS'				=> $rs->fields['diagnosa_medis'],
			'VNO11'							=> ($rs->fields['no1'] == 'y') ? 'checked="checked"' : '',
			'VNO12'							=> ($rs->fields['no1'] == 't') ? 'checked="checked"' : '',
			'VNO21'							=> ($rs->fields['no2'] == 'y') ? 'checked="checked"' : '',
			'VNO22'							=> ($rs->fields['no2'] == 't') ? 'checked="checked"' : '',
			'VNO31'							=> ($rs->fields['no3'] == 'y') ? 'checked="checked"' : '',
			'VNO32'							=> ($rs->fields['no3'] == 't') ? 'checked="checked"' : '',
			'VNO41'							=> ($rs->fields['no4'] == 'y') ? 'checked="checked"' : '',
			'VNO42'							=> ($rs->fields['no4'] == 't') ? 'checked="checked"' : '',
			'VNO51'							=> ($rs->fields['no5'] == 'y') ? 'checked="checked"' : '',
			'VNO52'							=> ($rs->fields['no5'] == 't') ? 'checked="checked"' : '',
			'VNO61'							=> ($rs->fields['no6'] == 'y') ? 'checked="checked"' : '',
			'VNO62'							=> ($rs->fields['no6'] == 't') ? 'checked="checked"' : '',
			'VALAT_TRANSPORTASI_PULANG'		=> $rs->fields['alat_transportasi_pulang'],
			'VPASIEN_TINGGAL_SENDIRI1'		=> ($rs->fields['pasien_tinggal_sendiri'] == 'y') ? 'checked="checked"' : '',
			'VPASIEN_TINGGAL_SENDIRI2'		=> ($rs->fields['pasien_tinggal_sendiri'] == 't') ? 'checked="checked"' : '',
			'VTANGGUNG_JAWAB'				=> $rs->fields['tanggung_jawab'],
			'VLETAK_KAMAR1'					=> ($rs->fields['letak_kamar'] == 'Lantai 1') ? 'checked="checked"' : '',
			'VLETAK_KAMAR2'					=> ($rs->fields['letak_kamar'] == 'Lantai 2') ? 'checked="checked"' : '',
			'VLETAK_KAMAR3'					=> ($rs->fields['letak_kamar'] == 'Lainnya') ? 'checked="checked"' : '',
			'VKET_LETAK_KAMAR'				=> $rs->fields['ket_letak_kamar'],
			'VKONDISI_PENERANGAN1'			=> ($rs->fields['kondisi_penerangan'] == 'cukup') ? 'checked="checked"' : '',
			'VKONDISI_PENERANGAN2'			=> ($rs->fields['kondisi_penerangan'] == 'kurang') ? 'checked="checked"' : '',
			'VLOKASI_KAMAR_MANDI1'			=> ($rs->fields['lokasi_kamar_mandi'] == '< 5 Meter') ? 'checked="checked"' : '',
			'VLOKASI_KAMAR_MANDI2'			=> ($rs->fields['lokasi_kamar_mandi'] == '> 5 Meter') ? 'checked="checked"' : '',
			'VLOKASI_KAMAR_MANDI3'			=> ($rs->fields['lokasi_kamar_mandi'] == 'Lainnya') ? 'checked="checked"' : '',
			'VKET_LOKASI_KAMAR_MANDI'		=> $rs->fields['ket_lokasi_kamar_mandi'],
			'VWCDUDUK'						=> ($rs->fields['wc_duduk'] == 't') ? 'checked="checked"' : '',
			'VWCJONGKOK'					=> ($rs->fields['wc_jongkok'] == 't') ? 'checked="checked"' : '',
			'VMAKAN'						=> ($rs->fields['makan'] == 't') ? 'checked="checked"' : '',
			'VMINUM_OBAT'					=> ($rs->fields['minum_obat'] == 't') ? 'checked="checked"' : '',
			'VMANDI'						=> ($rs->fields['mandi'] == 't') ? 'checked="checked"' : '',
			'VBERPAKAIAN'					=> ($rs->fields['berpakaian'] == 't') ? 'checked="checked"' : '',
			'VBAB_BAK'						=> ($rs->fields['bab_bak'] == 't') ? 'checked="checked"' : '',
			'VLAINNYA'						=> ($rs->fields['lainnya'] == 't') ? 'checked="checked"' : '',
			'VKET_PERAWATAN_DASAR'			=> $rs->fields['ket_perawatan_dasar'],
			'VPERALATAN_MEDIS1'				=> ($rs->fields['peralatan_medis'] == 'y') ? 'checked="checked"' : '',
			'VPERALATAN_MEDIS2'				=> ($rs->fields['peralatan_medis'] == 't') ? 'checked="checked"' : '',
			'VKET_PERALATAN_MEDIS'			=> $rs->fields['ket_peralatan_medis'],
			'VALAT_BANTU1'					=> ($rs->fields['alat_bantu'] == 'y') ? 'checked="checked"' : '',
			'VALAT_BANTU2'					=> ($rs->fields['alat_bantu'] == 't') ? 'checked="checked"' : '',
			'VKET_ALAT_BANTU'				=> $rs->fields['ket_alat_bantu'],
			'VPERAWATAN_KHUSUS1'			=> ($rs->fields['perawatan_khusus'] == 'y') ? 'checked="checked"' : '',
			'VPERAWATAN_KHUSUS2'			=> ($rs->fields['perawatan_khusus'] == 't') ? 'checked="checked"' : '',
			'VKET_PERAWATAN_KHUSUS'			=> $rs->fields['ket_perawatan_khusus'],
			'VCATATAN_LAIN'					=> $rs->fields['catatan_lain'],
			'TGL'							=> date('d-m-Y'),
			'USER'							=> $nm_user,
			'USIA1'							=> ($rs->fields['no1'] == 'y') ? 'Ya' : '',
			'USIA2'							=> ($rs->fields['no1'] == 't') ? 'Tidak' : '',
			'PERCOBAAN1'					=> ($rs->fields['no2'] == 'y') ? 'Ya' : '',
			'PERCOBAAN2'					=> ($rs->fields['no2'] == 't') ? 'Tidak' : '',
			'KORBAN1'						=> ($rs->fields['no3'] == 'y') ? 'Ya' : '',
			'KORBAN2'						=> ($rs->fields['no3'] == 't') ? 'Tidak' : '',
			'KETERBATASAN1'					=> ($rs->fields['no4'] == 'y') ? 'Ya' : '',
			'KETERBATASAN2'					=> ($rs->fields['no4'] == 't') ? 'Tidak' : '',
			'PERAWATAN1'					=> ($rs->fields['no5'] == 'y') ? 'Ya' : '',
			'PERAWATAN2'					=> ($rs->fields['no5'] == 't') ? 'Tidak' : '',
			'BANTUAN1'						=> ($rs->fields['no6'] == 'y') ? 'Ya' : '',
			'BANTUAN2'						=> ($rs->fields['no6'] == 't') ? 'Tidak' : '',
			'PASIEN_TINGGAL_SENDIRI1'		=> ($rs->fields['pasien_tinggal_sendiri'] == 'y') ? 'Ya' : '',
			'PASIEN_TINGGAL_SENDIRI2'		=> ($rs->fields['pasien_tinggal_sendiri'] == 't') ? 'Tidak' : '',
			'LETAK_KAMAR'					=> $rs->fields['letak_kamar'],
			'KONDISI_PENERANGAN'			=> $rs->fields['kondisi_penerangan'],
			'LOKASI_KAMAR_MANDI'			=> $rs->fields['lokasi_kamar_mandi'],
			'WC_DUDUK'						=> ($rs->fields['wc_duduk'] == 't') ? 'WC Duduk, ' : '',
			'WC_JONGKOK'					=> ($rs->fields['wc_jongkok'] == 't') ? 'WC Jongkok' : '',
			'MAKAN'							=> ($rs->fields['makan'] == 't') ? 'Makan / Minum, ' : '',
			'MINUM'							=> ($rs->fields['minum'] == 't') ? 'Minum Obat, ' : '',
			'MANDI'							=> ($rs->fields['mandi'] == 't') ? 'Mandi, ' : '',
			'BERPAKAIAN'					=> ($rs->fields['berpakaian'] == 't') ? 'Berpakaian, ' : '',
			'BAB_BAK'						=> ($rs->fields['bab_bak'] == 't') ? 'BAB / BAK, ' : '',
			'LAINNYA_PER'					=> ($rs->fields['lainnya'] == 't') ? 'Lainnya' : '',
			'PERALATAN_MEDIS1'				=> ($rs->fields['peralatan_medis'] == 'y') ? 'Ya' : '',
			'PERALATAN_MEDIS2'				=> ($rs->fields['peralatan_medis'] == 't') ? 'Tidak' : '',
			'ALAT_BANTU1'					=> ($rs->fields['alat_bantu'] == 'y') ? 'Ya' : '',
			'ALAT_BANTU2'					=> ($rs->fields['alat_bantu'] == 't') ? 'Tidak' : '',
			'PERAWATAN_KHUSUS1'				=> ($rs->fields['perawatan_khusus'] == 'y') ? 'Ya' : '',
			'PERAWATAN_KHUSUS2'				=> ($rs->fields['perawatan_khusus'] == 't') ? 'Tidak' : '',
			'PERAWAT'						=> $perawat,
			'VPERAWAT'						=> $per,
		));

		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_pengkajian_rawat_inap_perawat_discharge_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$hh = $this->get_var('hhh');
		$ii = $this->get_var('iii');
		$jam_dipindah = $hh.":".$ii.":00";
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		
		$data['doctor_id'] = $this->get_var('doctor_id');
		$data['alasan_masuk_rs'] = $this->get_var('alasan_masuk');
		$data['diagnosa_medis'] = $this->get_var('diagnosa_medis');
		$data['no1'] = $this->get_var('NO1');
		$data['no2'] = $this->get_var('NO2');
		$data['no3'] = $this->get_var('NO3');
		$data['no4'] = $this->get_var('NO4');
		$data['no5'] = $this->get_var('NO5');
		$data['no6'] = $this->get_var('NO6');
		$data['alat_transportasi_pulang'] = $this->get_var('alat_transportasi_pulang');
		$data['pasien_tinggal_sendiri'] = $this->get_var('pasien_tinggal_sendiri');
		$data['tanggung_jawab'] = $this->get_var('tanggung_jawab');
		$data['letak_kamar'] = $this->get_var('letak_kamar');
		$data['ket_letak_kamar'] = $this->get_var('ket_letak_kamar');
		$data['kondisi_penerangan'] = $this->get_var('kondisi_penerangan');
		$data['lokasi_kamar_mandi'] = $this->get_var('lokasi_kamar_mandi');
		$data['ket_lokasi_kamar_mandi'] = $this->get_var('ket_lokasi_kamar_mandi');
		$data['makan'] = $this->get_var('makan');
		$data['minum_obat'] = $this->get_var('minum_obat');
		$data['mandi'] = $this->get_var('mandi');
		$data['berpakaian'] = $this->get_var('berpakaian');
		$data['bab_bak'] = $this->get_var('bab_bak');
		$data['lainnya'] = $this->get_var('lainnya');
		$data['ket_perawatan_dasar'] = $this->get_var('ket_perawatan_dasar');
		$data['peralatan_medis'] = $this->get_var('peralatan_medis');
		$data['ket_peralatan_medis'] = $this->get_var('ket_peralatan_medis');
		$data['alat_bantu'] = $this->get_var('alat_bantu');
		$data['ket_alat_bantu'] = $this->get_var('ket_alat_bantu');
		$data['perawatan_khusus'] = $this->get_var('perawatan_khusus');
		$data['ket_perawatan_khusus'] = $this->get_var('ket_perawatan_khusus');
		$data['catatan_lain'] = $this->get_var('catatan_lain');
		$data['wc_duduk'] = $this->get_var('wc_duduk');
		$data['wc_jongkok'] = $this->get_var('wc_jongkok');
		$data['dokter_pengirim'] = $this->get_var('dokter_pengirim');
		$data['perawat'] = $this->get_var('perawat');
		$data['nurse_ttd_pentablet'] = $this->get_var('nurse_diagnosa_pentablet');
		$data['ttd_pentablet'] = $this->get_var('diagnosa_pentablet');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM askep_ranap_perawat_discharge_planning WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM askep_ranap_perawat_discharge_planning WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_discharge&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}


  	function sub_pengkajian_rawat_inap_perawat_resume_pasien_pulang($base) /*{{{*/ {
  		// $base->db->debug=true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_resume_pasien_pulang_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_resume_pasien_pulang_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=resume_pasien_pulang.'.xls);
  		}else{
			$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_resume_pasien_pulang.html');
  		}
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$arpdid = $this->get_var('arpdid');
		$d = new dateparse;
		$tpl->defineDynamicBlock('diagnosa_sekunder');
		$tpl->defineDynamicBlock('tindakan_dokter');
		$tpl->defineDynamicBlock('obat_dipakai');

		$addSQL = '';
		if ($tampil == 't') {
			$addSQL = " AND arprid = '$arprid'";
		}else{
			$addSQL = " ORDER BY arprid DESC LIMIT 1";
		}
		
		$sql = "SELECT * FROM askep_ranap_perawat_resume_pasien_pulang WHERE pid = '$pid' AND regpid = '$regpid' $addSQL";
		$rs  = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'REGPID'			=> $regpid,
				'PID'				=> $pid,
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sql1 = "SELECT * FROM askep_ranap_perawat_resume_pasien_pulang WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs1  = $base->dbQuery($sql1);

		if (!$rs->EOF) {
			$nm_user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = '$user'");
		}

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date, b.discharge_date, a.religion, a.job, a.ph_nr, a.mobile_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);


		$tpl->assign(array(
			'ARPRID' 						=> $rs->fields['arprid'],
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'DOCTOR_ID'						=> $rs2->fields['doctor_id'],
			'TGL_MASUK'						=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'TGL_KELUAR'					=> ($rs2->fields['discharge_date'] != '') ? date('d-m-Y', strtotime($rs2->fields['discharge_date'])) : '',
			'DOKTER'						=> $rs2->fields['nama_dokter'],
			'USER'							=> $nm_user,
			'JK'							=> ($rs2->fields['sex'] == 'm') ? 'Laki - Laki' : 'Perempuan',
			'AGAMA'							=> $rs2->fields['religion'],
			'PEKERJAAN'						=> $rs2->fields['job'],
			'ALAMAT'						=> $rs2->fields['addr_str1'],
			'JAMINAN'						=> $rs2->fields['ifirm_name'],
			'CONTACT_TLP'					=> $rs2->fields['ph_nr'],
			'CONTACT_HP'					=> $rs2->fields['mobile_nr'],
			'ALASAN_MASUK'					=> $rs->fields['alasan_masuk'],
			'DIAGNOSA_MASUK'				=> $rs->fields['diagnosa_masuk'],
			'RIWAYAT_PENYAKIT'				=> $rs->fields['riwayat_penyakit'],
			'ANAMNESA'						=> $rs->fields['anamnesa'],
			'PEMERIKSAAN1'					=> ($rs->fields['pemeriksaan'] == 'fisik') ? 'checked="checked"' : '',
			'PEMERIKSAAN2'					=> ($rs->fields['pemeriksaan'] == 'lab') ? 'checked="checked"' : '',
			'PEMERIKSAAN3'					=> ($rs->fields['pemeriksaan'] == 'lainnya') ? 'checked="checked"' : '',
			'KET_PEMERIKSAAN'				=> $rs->fields['ket_pemeriksaan'],
			'DIAGNOSA_UTAMA'				=> $rs->fields['diagnosa_utama'],
			'KEADAAN_PULANG1'				=> ($rs->fields['keadaan_pulang'] == 'sembuh') ? 'checked="checked"' : '',
			'KEADAAN_PULANG2'				=> ($rs->fields['keadaan_pulang'] == 'perbaikan') ? 'checked="checked"' : '',
			'KEADAAN_PULANG3'				=> ($rs->fields['keadaan_pulang'] == 'aps') ? 'checked="checked"' : '',
			'KEADAAN_PULANG4'				=> ($rs->fields['keadaan_pulang'] == 'dirujuk') ? 'checked="checked"' : '',
			'KEADAAN_PULANG5'				=> ($rs->fields['keadaan_pulang'] == 'meninggal') ? 'checked="checked"' : '',
			'KONTROL'						=> ($rs->fields['kontrol'] == 't') ? 'checked="checked"' : '',
			'KET_KONTROL'					=> $rs->fields['ket_kontrol'],
			'KONDISI_GAWAT'					=> ($rs->fields['kondisi_gawat'] == 't') ? 'checked="checked"' : '',
			'KET_KONDISI_GAWAT'				=> $rs->fields['ket_kondisi_gawat'],
			'LAIN_LAIN_1'					=> ($rs->fields['lain_lain_1'] == 't') ? 'checked="checked"' : '',
			'KET_LAIN_LAIN_1'				=> $rs->fields['ket_lain_lain_1'],
			'LAIN_LAIN_2'					=> ($rs->fields['lain_lain_2'] == 't') ? 'checked="checked"' : '',
			'KET_LAIN_LAIN_2'				=> $rs->fields['ket_lain_lain_2'],
			'LAIN_LAIN_3'					=> ($rs->fields['lain_lain_3'] == 't') ? 'checked="checked"' : '',
			'KET_LAIN_LAIN_3'				=> $rs->fields['ket_lain_lain_3'],
			'VPEMERIKSAAN'					=> $rs->fields['pemeriksaan'],
			'VKEADAAN_PULANG'				=> $rs->fields['keadaan_pulang'],
			'VKONTROL'						=> ($rs->fields['kontrol'] == 't') ? 'Kontrol' : '',
			'VKONDISI'						=> ($rs->fields['kondisi_gawat'] == 't') ? 'Kondisi' : '',
			'VLAINNYA1'						=> ($rs->fields['lain_lain_1'] == 't') ? 'Lain - lain' : '',
			'VLAINNYA2'						=> ($rs->fields['lain_lain_2'] == 't') ? 'Lain - lain' : '',
			'VLAINNYA3'						=> ($rs->fields['lain_lain_3'] == 't') ? 'Lain - lain' : '',
		));

		//diagnosa sekunder
		$sql_diagnosa = "SELECT * FROM resume_pasien_pulang_diagnosa_sekunder WHERE regpid='$regpid'";
		$rs_diagnosa = $base->dbQuery($sql_diagnosa);
		if ($rs_diagnosa->EOF) {
			$tpl->assign('diagnosa_sekunder', '');

		}
		$no = 0;
		while (!$rs_diagnosa->EOF) {
			$no++;
			$tpl->assignDynamic('diagnosa_sekunder', array(
				'NO' => $no,
				'DIAGNOSA_SEKUNDER' => $rs_diagnosa->fields['diagnosa_sekunder'],
			));
		$tpl->parseConcatDynamic('diagnosa_sekunder');
		$rs_diagnosa->moveNext();
		}

		//tindakan dokter
		$sql_tindakan = "SELECT * FROM resume_pasien_pulang_tindakan_dokter WHERE regpid='$regpid'";
		$rs_tindakan = $base->dbQuery($sql_tindakan);
		if ($rs_tindakan->EOF) {
			$tpl->assign('tindakan_dokter', '');

		}
		$no = 0;
		while (!$rs_tindakan->EOF) {
			$no++;
			$tpl->assignDynamic('tindakan_dokter', array(
				'NO' => $no,
				'TINDAKAN_DOKTER' => $rs_tindakan->fields['tindakan_dokter'],
			));
		$tpl->parseConcatDynamic('tindakan_dokter');
		$rs_tindakan->moveNext();
		}

		//obat diapakai
		$sql_obat = "SELECT * FROM resume_pasien_pulang_obat_dipakai WHERE regpid='$regpid'";
		$rs_obat = $base->dbQuery($sql_obat);
		if ($rs_obat->EOF) {
			$tpl->assign('obat_dipakai', '');

		}
		$no = 0;
		while (!$rs_obat->EOF) {
			$no++;
			$tpl->assignDynamic('obat_dipakai', array(
				'NO' => $no,
				'OBAT_DIPAKAI' => $rs_obat->fields['obat_dipakai'],
				'ATURAN_PAKAI' => $rs_obat->fields['aturan_pakai'],
			));
		$tpl->parseConcatDynamic('obat_dipakai');
		$rs_obat->moveNext();
		}

		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_pengkajian_rawat_inap_perawat_resume_pasien_pulang_add($base){
  		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$hh = $this->get_var('hhh');
		$ii = $this->get_var('iii');
		$jam_dipindah = $hh.":".$ii.":00";
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		
		$data['doctor_id'] = $this->get_var('doctor_id');
		$data['alasan_masuk'] = $this->get_var('alasan_masuk');
		$data['diagnosa_masuk'] = $this->get_var('diagnosa_masuk');
		$data['riwayat_penyakit'] = $this->get_var('riwayat_penyakit');
		$data['anamnesa'] = $this->get_var('anamnesa');
		$data['pemeriksaan'] = $this->get_var('pemeriksaan');
		$data['ket_pemeriksaan'] = $this->get_var('ket_pemeriksaan');
		$data['diagnosa_utama'] = $this->get_var('diagnosa_utama');
		$data['keadaan_pulang'] = $this->get_var('keadaan_pulang');
		$data['kontrol'] = $this->get_var('kontrol');
		$data['ket_kontrol'] = $this->get_var('ket_kontrol');
		$data['kondisi_gawat'] = $this->get_var('kondisi_gawat');
		$data['ket_kondisi_gawat'] = $this->get_var('ket_kondisi_gawat');
		$data['lain_lain_1'] = $this->get_var('lain_lain_1');
		$data['ket_lain_lain_1'] = $this->get_var('ket_lain_lain_1');
		$data['lain_lain_2'] = $this->get_var('lain_lain_2');
		$data['ket_lain_lain_2'] = $this->get_var('ket_lain_lain_2');
		$data['lain_lain_3'] = $this->get_var('lain_lain_3');
		$data['ket_lain_lain_3'] = $this->get_var('ket_lain_lain_3');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM askep_ranap_perawat_resume_pasien_pulang WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM askep_ranap_perawat_resume_pasien_pulang WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		//add diagnosa
		$diagnosa=array();
		$add_diagnosa = $this->get_var('add_diagnosa_sekunder', array());
		if (count($add_diagnosa)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$diagnosa_sekunder = $this->get_var('diagnosa_sekunder', array());
			$sql ="delete FROM resume_pasien_pulang_diagnosa_sekunder WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_diagnosa as $row => $val) {
				$diagnosa['regpid'] = $regpid;
				$diagnosa['pid'] = $pid;
				$diagnosa['diagnosa_sekunder'] = $diagnosa_sekunder[$x];
				$diagnosa['create_time'] = 'now()';
				$diagnosa['modify_time'] = 'now()';
				$diagnosa['modify_id'] = $_SESSION['userdata']->pid;
				$diagnosa['create_id'] = $_SESSION['userdata']->pid;

				$sql ="SELECT * FROM resume_pasien_pulang_diagnosa_sekunder WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $diagnosa);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
		}

		//add tindakan
		$tindakan=array();
		$add_tindakan = $this->get_var('add_tindakan_dokter', array());
		if (count($add_tindakan)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tindakan_dokter = $this->get_var('tindakan_dokter', array());
			$sql ="delete FROM resume_pasien_pulang_tindakan_dokter WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_tindakan as $row => $val) {
				$tindakan['regpid'] = $regpid;
				$tindakan['pid'] = $pid;
				$tindakan['tindakan_dokter'] = $tindakan_dokter[$x];
				$tindakan['create_time'] = 'now()';
				$tindakan['modify_time'] = 'now()';
				$tindakan['modify_id'] = $_SESSION['userdata']->pid;
				$tindakan['create_id'] = $_SESSION['userdata']->pid;

				$sql ="SELECT * FROM resume_pasien_pulang_tindakan_dokter WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $tindakan);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
		}

		//add obat
		$obat=array();
		$add_obat = $this->get_var('add_obat_dipakai', array());
		if (count($add_obat)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$obat_dipakai = $this->get_var('obat_dipakai', array());
			$aturan_pakai = $this->get_var('aturan_pakai', array());
			$sql ="delete FROM resume_pasien_pulang_obat_dipakai WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_obat as $row => $val) {
				$obat['regpid'] = $regpid;
				$obat['pid'] = $pid;
				$obat['obat_dipakai'] = $obat_dipakai[$x];
				$obat['aturan_pakai'] = $aturan_pakai[$x];
				$obat['create_time'] = 'now()';
				$obat['modify_time'] = 'now()';
				$obat['modify_id'] = $_SESSION['userdata']->pid;
				$obat['create_id'] = $_SESSION['userdata']->pid;

				$sql ="SELECT * FROM resume_pasien_pulang_obat_dipakai WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $obat);
				$ox = $base->dbQuery($sqli);
				$x++;
			}
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_resume_pasien_pulang&pid=".$pid."&regpid=" . $regpid . "');</script>");
  	}


  	function sub_ranap_catatan_tindakan_harian_perawat($base) /*{{{*/ {
  		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_perawat_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_perawat_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=catatan_tindakan_harian_perawat.'.xls);
  		}else{
			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_perawat.html');
  		}

  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$tgl_tindakan = $this->get_var('date');
		$d = new dateparse;
		$disabled = "disabled";

		$addSQL = "";
		if($tampil == 't'){
			$addSQL = " AND tgl_tindakan = '$tgl_tindakan'";
		}

		$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid = '$regpid' AND pid = '$pid' $addSQL  ORDER BY arcpid ASC";
		$rs = $base->dbQuery($sql);

		// if(!$rs->EOF){
		// 	$sqc = "SELECT COUNT(*) as loop FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid='$regpid' and tgl_tindakan = '$tgl_tindakan'";
		// 	$rsc = $base->dbQuery($sqc);
		// 	$looping = $rsc->fields['loop'];
		// 	$tpl->assign(array(
		// 		'JUMBARIS'		=> $looping,
		// 	));
		// }elseif($rs->EOF){
		// }

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date, b.discharge_date, a.religion, a.job, a.ph_nr, a.mobile_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sql_nurse = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<option value=""></option>';
		$cb_nurse_2 = '<option value=""></option>';
		$cb_nurse_3 = '<option value=""></option>';
		while (!$rs_nurse->EOF ) {
			$cb_nurse .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$cb_nurse_2 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$cb_nurse_3 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$rs_nurse->moveNext();
		}



  		$sql_per = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
  		$rs_per11 = $base->dbquery($sql_per); $rs_per12 = $base->dbquery($sql_per); $rs_per13 = $base->dbquery($sql_per);
  		$rs_per21 = $base->dbquery($sql_per); $rs_per22 = $base->dbquery($sql_per); $rs_per23 = $base->dbquery($sql_per);
  		$rs_per31 = $base->dbquery($sql_per); $rs_per32 = $base->dbquery($sql_per); $rs_per33 = $base->dbquery($sql_per);
  		$rs_per41 = $base->dbquery($sql_per); $rs_per42 = $base->dbquery($sql_per); $rs_per43 = $base->dbquery($sql_per);
  		$rs_per51 = $base->dbquery($sql_per); $rs_per52 = $base->dbquery($sql_per); $rs_per53 = $base->dbquery($sql_per);
  		$rs_per61 = $base->dbquery($sql_per); $rs_per62 = $base->dbquery($sql_per); $rs_per63 = $base->dbquery($sql_per);
  		$rs_per71 = $base->dbquery($sql_per); $rs_per72 = $base->dbquery($sql_per); $rs_per73 = $base->dbquery($sql_per);
  		$rs_per81 = $base->dbquery($sql_per); $rs_per82 = $base->dbquery($sql_per); $rs_per83 = $base->dbquery($sql_per);
  		$rs_per91 = $base->dbquery($sql_per); $rs_per92 = $base->dbquery($sql_per); $rs_per93 = $base->dbquery($sql_per);
  		$rs_per101 = $base->dbquery($sql_per); $rs_per102 = $base->dbquery($sql_per); $rs_per103 = $base->dbquery($sql_per);
  		$rs_per111 = $base->dbquery($sql_per); $rs_per112 = $base->dbquery($sql_per); $rs_per113 = $base->dbquery($sql_per);
  		$rs_per121 = $base->dbquery($sql_per); $rs_per122 = $base->dbquery($sql_per); $rs_per123 = $base->dbquery($sql_per);
  		$rs_per131 = $base->dbquery($sql_per); $rs_per132 = $base->dbquery($sql_per); $rs_per133 = $base->dbquery($sql_per);
  		$rs_per141 = $base->dbquery($sql_per); $rs_per142 = $base->dbquery($sql_per); $rs_per143 = $base->dbquery($sql_per);
  		$rs_per151 = $base->dbquery($sql_per); $rs_per152 = $base->dbquery($sql_per); $rs_per153 = $base->dbquery($sql_per);
  		$rs_per161 = $base->dbquery($sql_per); $rs_per162 = $base->dbquery($sql_per); $rs_per163 = $base->dbquery($sql_per);
  		$rs_per171 = $base->dbquery($sql_per); $rs_per172 = $base->dbquery($sql_per); $rs_per173 = $base->dbquery($sql_per);
  		$rs_per181 = $base->dbquery($sql_per); $rs_per182 = $base->dbquery($sql_per); $rs_per183 = $base->dbquery($sql_per);
  		$rs_per191 = $base->dbquery($sql_per); $rs_per192 = $base->dbquery($sql_per); $rs_per193 = $base->dbquery($sql_per);
  		$rs_per201 = $base->dbquery($sql_per); $rs_per202 = $base->dbquery($sql_per); $rs_per203 = $base->dbquery($sql_per);
  		$rs_per211 = $base->dbquery($sql_per); $rs_per212 = $base->dbquery($sql_per); $rs_per213 = $base->dbquery($sql_per);
  		$rs_per221 = $base->dbquery($sql_per); $rs_per222 = $base->dbquery($sql_per); $rs_per223 = $base->dbquery($sql_per);
  		$rs_per231 = $base->dbquery($sql_per); $rs_per232 = $base->dbquery($sql_per); $rs_per233 = $base->dbquery($sql_per);
  		$rs_per241 = $base->dbquery($sql_per); $rs_per242 = $base->dbquery($sql_per); $rs_per243 = $base->dbquery($sql_per);
  		$rs_per251 = $base->dbquery($sql_per); $rs_per252 = $base->dbquery($sql_per); $rs_per253 = $base->dbquery($sql_per);
  		$rs_per261 = $base->dbquery($sql_per); $rs_per262 = $base->dbquery($sql_per); $rs_per263 = $base->dbquery($sql_per);
  		$rs_per271 = $base->dbquery($sql_per); $rs_per272 = $base->dbquery($sql_per); $rs_per273 = $base->dbquery($sql_per);
  		$rs_per281 = $base->dbquery($sql_per); $rs_per282 = $base->dbquery($sql_per); $rs_per283 = $base->dbquery($sql_per);
  		$rs_per291 = $base->dbquery($sql_per); $rs_per292 = $base->dbquery($sql_per); $rs_per293 = $base->dbquery($sql_per);
  		$rs_per301 = $base->dbquery($sql_per); $rs_per302 = $base->dbquery($sql_per); $rs_per303 = $base->dbquery($sql_per);
  		$rs_per311 = $base->dbquery($sql_per); $rs_per312 = $base->dbquery($sql_per); $rs_per313 = $base->dbquery($sql_per);
  		

  		$vperawatp1 = $rs_per11->getMenu2('perawat_idp1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi1"');
  		$vperawats1 = $rs_per12->getMenu2('perawat_ids1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang1"');
  		$vperawatm1 = $rs_per13->getMenu2('perawat_idm1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam1"');
  		$vperawatp2 = $rs_per21->getMenu2('perawat_idp2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi2"');
  		$vperawats2 = $rs_per22->getMenu2('perawat_ids2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang2"');
  		$vperawatm2 = $rs_per23->getMenu2('perawat_idm2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam2"');
  		$vperawatp3 = $rs_per31->getMenu2('perawat_idp3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi3"');
  		$vperawats3 = $rs_per32->getMenu2('perawat_ids3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang3"');
  		$vperawatm3 = $rs_per33->getMenu2('perawat_idm3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam3"');
  		$vperawatp4 = $rs_per41->getMenu2('perawat_idp4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi4"');
  		$vperawats4 = $rs_per42->getMenu2('perawat_ids4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang4"');
  		$vperawatm4 = $rs_per43->getMenu2('perawat_idm4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam4"');
  		$vperawatp5 = $rs_per51->getMenu2('perawat_idp5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi5"');
  		$vperawats5 = $rs_per52->getMenu2('perawat_ids5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang5"');
  		$vperawatm5 = $rs_per53->getMenu2('perawat_idm5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam5"');
  		$vperawatp6 = $rs_per61->getMenu2('perawat_idp6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi6"');
  		$vperawats6 = $rs_per62->getMenu2('perawat_ids6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang6"');
  		$vperawatm6 = $rs_per63->getMenu2('perawat_idm6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam6"');
  		$vperawatp7 = $rs_per71->getMenu2('perawat_idp7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi7"');
  		$vperawats7 = $rs_per72->getMenu2('perawat_ids7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang7"');
  		$vperawatm7 = $rs_per73->getMenu2('perawat_idm7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam7"');
  		$vperawatp8 = $rs_per81->getMenu2('perawat_idp8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi8"');
  		$vperawats8 = $rs_per82->getMenu2('perawat_ids8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang8"');
  		$vperawatm8 = $rs_per83->getMenu2('perawat_idm8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam8"');
  		$vperawatp9 = $rs_per91->getMenu2('perawat_idp9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi9"');
  		$vperawats9 = $rs_per92->getMenu2('perawat_ids9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang9"');
  		$vperawatm9 = $rs_per93->getMenu2('perawat_idm9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam9"');
  		$vperawatp10 = $rs_per101->getMenu2('perawat_idp10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi10"');
  		$vperawats10 = $rs_per102->getMenu2('perawat_ids10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang10"');
  		$vperawatm10 = $rs_per103->getMenu2('perawat_idm10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam10"');
  		$vperawatp11 = $rs_per111->getMenu2('perawat_idp11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi11"');
  		$vperawats11 = $rs_per112->getMenu2('perawat_ids11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang11"');
  		$vperawatm11 = $rs_per113->getMenu2('perawat_idm11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam11"');
  		$vperawatp12 = $rs_per121->getMenu2('perawat_idp12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi12"');
  		$vperawats12 = $rs_per122->getMenu2('perawat_ids12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang12"');
  		$vperawatm12 = $rs_per123->getMenu2('perawat_idm12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam12"');
  		$vperawatp13 = $rs_per131->getMenu2('perawat_idp13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi13"');
  		$vperawats13 = $rs_per132->getMenu2('perawat_ids13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang13"');
  		$vperawatm13 = $rs_per133->getMenu2('perawat_idm13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam13"');
  		$vperawatp14 = $rs_per141->getMenu2('perawat_idp14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi14"');
  		$vperawats14 = $rs_per142->getMenu2('perawat_ids14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang14"');
  		$vperawatm14 = $rs_per143->getMenu2('perawat_idm14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam14"');
  		$vperawatp15 = $rs_per151->getMenu2('perawat_idp15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi15"');
  		$vperawats15 = $rs_per152->getMenu2('perawat_ids15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang15"');
  		$vperawatm15 = $rs_per153->getMenu2('perawat_idm15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam15"');
  		$vperawatp16 = $rs_per161->getMenu2('perawat_idp16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi16"');
  		$vperawats16 = $rs_per162->getMenu2('perawat_ids16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang16"');
  		$vperawatm16 = $rs_per163->getMenu2('perawat_idm16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam16"');
  		$vperawatp17 = $rs_per171->getMenu2('perawat_idp17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi17"');
  		$vperawats17 = $rs_per172->getMenu2('perawat_ids17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang17"');
  		$vperawatm17 = $rs_per173->getMenu2('perawat_idm17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam17"');
  		$vperawatp18 = $rs_per181->getMenu2('perawat_idp18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi18"');
  		$vperawats18 = $rs_per182->getMenu2('perawat_ids18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang18"');
  		$vperawatm18 = $rs_per183->getMenu2('perawat_idm18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam18"');
  		$vperawatp19 = $rs_per191->getMenu2('perawat_idp19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi19"');
  		$vperawats19 = $rs_per192->getMenu2('perawat_ids19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang19"');
  		$vperawatm19 = $rs_per193->getMenu2('perawat_idm19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam19"');
  		$vperawatp20 = $rs_per201->getMenu2('perawat_idp20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi20"');
  		$vperawats20 = $rs_per202->getMenu2('perawat_ids20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang20"');
  		$vperawatm20 = $rs_per203->getMenu2('perawat_idm20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam20"');
  		$vperawatp21 = $rs_per211->getMenu2('perawat_idp21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi21"');
  		$vperawats21 = $rs_per212->getMenu2('perawat_ids21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang21"');
  		$vperawatm21 = $rs_per213->getMenu2('perawat_idm21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam21"');
  		$vperawatp22 = $rs_per221->getMenu2('perawat_idp22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi22"');
  		$vperawats22 = $rs_per222->getMenu2('perawat_ids22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang22"');
  		$vperawatm22 = $rs_per223->getMenu2('perawat_idm22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam22"');
  		$vperawatp23 = $rs_per231->getMenu2('perawat_idp23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi23"');
  		$vperawats23 = $rs_per232->getMenu2('perawat_ids23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang23"');
  		$vperawatm23 = $rs_per233->getMenu2('perawat_idm23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam23"');
  		$vperawatp24 = $rs_per241->getMenu2('perawat_idp24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi24"');
  		$vperawats24 = $rs_per242->getMenu2('perawat_ids24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang24"');
  		$vperawatm24 = $rs_per243->getMenu2('perawat_idm24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam24"');
  		$vperawatp25 = $rs_per251->getMenu2('perawat_idp25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi25"');
  		$vperawats25 = $rs_per252->getMenu2('perawat_ids25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang25"');
  		$vperawatm25 = $rs_per253->getMenu2('perawat_idm25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam25"');
  		$vperawatp26 = $rs_per261->getMenu2('perawat_idp26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi26"');
  		$vperawats26 = $rs_per262->getMenu2('perawat_ids26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang26"');
  		$vperawatm26 = $rs_per263->getMenu2('perawat_idm26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam26"');
  		$vperawatp27 = $rs_per271->getMenu2('perawat_idp27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi27"');
  		$vperawats27 = $rs_per272->getMenu2('perawat_ids27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang27"');
  		$vperawatm27 = $rs_per273->getMenu2('perawat_idm27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam27"');
  		$vperawatp28 = $rs_per281->getMenu2('perawat_idp28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi28"');
  		$vperawats28 = $rs_per282->getMenu2('perawat_ids28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang28"');
  		$vperawatm28 = $rs_per283->getMenu2('perawat_idm28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam28"');
  		$vperawatp29 = $rs_per291->getMenu2('perawat_idp29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi29"');
  		$vperawats29 = $rs_per292->getMenu2('perawat_ids29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang29"');
  		$vperawatm29 = $rs_per293->getMenu2('perawat_idm29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam29"');
  		$vperawatp30 = $rs_per301->getMenu2('perawat_idp30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi30"');
  		$vperawats30 = $rs_per302->getMenu2('perawat_ids30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang30"');
  		$vperawatm30 = $rs_per303->getMenu2('perawat_idm30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam30"');
  		$vperawatp31 = $rs_per311->getMenu2('perawat_idp31', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi31"');
  		$vperawats31 = $rs_per312->getMenu2('perawat_ids31', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang31"');
  		$vperawatm31 = $rs_per313->getMenu2('perawat_idm31', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam31"');
  		
  		$tpl->defineDynamicBlock('row');
  		$sql1 = "SELECT tgl_tindakan, create_id FROM askep_ranap_catatan_tindakan_harian_perawat WHERE pid = '$pid' GROUP BY tgl_tindakan, create_id";
  		$rs1 = $base->dbquery($sql1);

		if ($is_print!='t') {
			if ($rs1->EOF) 
			{
				$tpl->assign('row','');
			}
			else
			{
				while (!$rs1->EOF) {
					$tpl->assignDynamic('row', array(
						'DATE' => date('d-M-Y', strtotime($rs1->fields['tgl_tindakan'])),
						'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rs1->fields['create_id'].""),
					));
				$tpl->parseConcatDynamic('row');
				$rs1->moveNext();
				}
			}
		}

		$kondisi = $this->get_var('kondisi');
		if($kondisi == 'tada'){
			$tpl->assign(array(
				'display' => '',
				'display1' => 'none',
				'vmode' => 'add',
				'TGL_TINDAKAN'	=> "",
			));
		}elseif($kondisi == 'ada'){
			$sqc = "SELECT COUNT(*) as loop FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid='$regpid' and tgl_tindakan = '$tgl_tindakan'";
			$rsc = $base->dbQuery($sqc);
			$looping = $rsc->fields['loop'];
			$tpl->assign(array(
				'display' => 'none',
				'display1' => '',
				'vmode' => 'edit',
				'TGL_TINDAKAN'	=> date('d-m-Y', strtotime($rs->fields['tgl_tindakan'])),
				'JUMBARIS'		=> $looping,
			));
		}

		//tindakan
		$tpl->defineDynamicBlock('tindakan');
		if ($rs->EOF) {
			$tpl->assign('tindakan', '');
		}else{
			$tpl->assign(array(
				'TGL_TINDAKANN' => date('d-m-Y', strtotime($rs->fields['tgl_tindakan'])),
			));
		}
		$no = 0;
		while (!$rs->EOF) {
			if($no == 0){
				$nol = "<tr><td colspan='11' align='center'>Sistem pernafasan & Oksigenasi</td></tr>";
			}
			else{$nol="";}

			$no++;

			if($no == 5){
				$lima = "<tr><td colspan='11' align='center'>Integumen & Aktifitas</td></tr>";
			}
			else{$lima="";}
			if($no == 10){
				$sepuluh = "<tr><td colspan='11' align='center'>Cairan & Nutrisi</td></tr>";
			}
			else{$sepuluh="";}
			if($no == 14){
				$empatbelas = "<tr><td colspan='11' align='center'>Sirkulasi</td></tr>";
			}
			else{$empatbelas="";}
			if($no == 15){
				$limabelas = "<tr><td colspan='11' align='center'>Eliminasi</td></tr>";
			}
			else{$limabelas="";}
			if($no == 19){
				$sembilanbelas = "<tr><td colspan='11' align='center'>Personal Hygiene</td></tr>";
			}
			else{$sembilanbelas="";}
			if($no == 23){
				$duatiga = "<tr><td colspan='11' align='center'>Spritual</td></tr>";
			}
			else{$duatiga="";}
			if($no == 25){
				$dualima = "<tr><td colspan='11' align='center'>Tindakan lain</td></tr>";
			}
			else{$dualima="";}

			$rs_perp = $base->dbquery($sql_per); $rs_pers = $base->dbquery($sql_per); $rs_perm = $base->dbquery($sql_per);
			$tpl->assignDynamic('tindakan', array(
				'LIMA'	=> $lima,
				'SEPULUH'	=> $sepuluh,
				'EMPATBELAS'	=> $empatbelas,
				'LIMABELAS'	=> $limabelas,
				'SEMBILANBELAS'	=> $sembilanbelas,
				'DUATIGA'	=> $duatiga,
				'DUALIMA'	=> $dualima,
				'NOL'	=> $nol,
				'NO' => $no,
				'KET_TINDAKAN1' => $rs->fields['ket_tindakan1'],
				'TINDAKAN' => $rs->fields['tindakan'],
				'JPAGI' => $rs->fields['jpagi'],
				'JSIANG' => $rs->fields['jsiang'],
				'JMALAM' => $rs->fields['jmalam'],
				'CPAGI' => ($rs->fields['cpagi'] == 't') ? "checked" : "",
				'CSIANG' => ($rs->fields['csiang'] == 't') ? "checked" : "",
				'CMALAM' => ($rs->fields['cmalam'] == 't') ? "checked" : "",
				'CBPERAWATP' => $rs_perp->getMenu2('perawat_idpp'.$no, $rs->fields['ppagi'], true, false, 0, 'class="textbox" '.$disabled.' id="ppagii'.$no.'"'),
				'VPERAWATPAGI' => $rs->fields['ppagi'],
				'CBPERAWATS' => $rs_pers->getMenu2('perawat_idss'.$no, $rs->fields['psiang'], true, false, 0, 'class="textbox" '.$disabled.' id="psiangg'.$no.'"'),
				'VPERAWATSIANG' => $rs->fields['psiang'],
				'CBPERAWATM' => $rs_perm->getMenu2('perawat_idmm'.$no, $rs->fields['pmalam'], true, false, 0, 'class="textbox" '.$disabled.' id="pmalamm'.$no.'"'),
				'VPERAWATMALAM' => $rs->fields['pmalam'],
				'NM_PERAWAT1' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['ppagi']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['ppagi'].""),
				'NM_PERAWAT2' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['psiang']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['psiang'].""),
				'NM_PERAWAT3' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['pmalam']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['pmalam'].""),
				'VCPAGI' => ($rs->fields['cpagi'] == 't') ? "&#8730;" : "",
				'VCSIANG' => ($rs->fields['csiang'] == 't') ? "&#8730;" : "",
				'VCMALAM' => ($rs->fields['cmalam'] == 't') ? "&#8730;" : "",
				'V1' => $rs->fields['cpagi'],
				'V2' => $rs->fields['csiang'],
				'V3' => $rs->fields['cmalam'],
			));
		$tpl->parseConcatDynamic('tindakan');
		$rs->moveNext();
		}

  		$tpl->Assign(array(
  			'REGPID'							=> $regpid,
			'PID'								=> $pid,
			'SID'								=> MYSID,
  			'NAMA_PASIEN' 						=> $rs2->fields['name_real'],
			'NORM' 								=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      					=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'								=> $usia,
			'HH'								=> '',
			'CBPERAWAT1' 						=> $cb_nurse,
			'CBPERAWAT2' 						=> $cb_nurse_2,
			'CBPERAWAT3' 						=> $cb_nurse_3,
			'VPERAWATP1'						=> $vperawatp1,
			'VPERAWATS1'						=> $vperawats1,
			'VPERAWATM1'						=> $vperawatm1,
			'VPERAWATP2'						=> $vperawatp2,
			'VPERAWATS2'						=> $vperawats2,
			'VPERAWATM2'						=> $vperawatm2,
			'VPERAWATP3'						=> $vperawatp3,
			'VPERAWATS3'						=> $vperawats3,
			'VPERAWATM3'						=> $vperawatm3,
			'VPERAWATP4'						=> $vperawatp4,
			'VPERAWATS4'						=> $vperawats4,
			'VPERAWATM4'						=> $vperawatm4,
			'VPERAWATP5'						=> $vperawatp5,
			'VPERAWATS5'						=> $vperawats5,
			'VPERAWATM5'						=> $vperawatm5,
			'VPERAWATP6'						=> $vperawatp6,
			'VPERAWATS6'						=> $vperawats6,
			'VPERAWATM6'						=> $vperawatm6,
			'VPERAWATP7'						=> $vperawatp7,
			'VPERAWATS7'						=> $vperawats7,
			'VPERAWATM7'						=> $vperawatm7,
			'VPERAWATP8'						=> $vperawatp8,
			'VPERAWATS8'						=> $vperawats8,
			'VPERAWATM8'						=> $vperawatm8,
			'VPERAWATP9'						=> $vperawatp9,
			'VPERAWATS9'						=> $vperawats9,
			'VPERAWATM9'						=> $vperawatm9,
			'VPERAWATP10'						=> $vperawatp10,
			'VPERAWATS10'						=> $vperawats10,
			'VPERAWATM10'						=> $vperawatm10,
			'VPERAWATP11'						=> $vperawatp11,
			'VPERAWATS11'						=> $vperawats11,
			'VPERAWATM11'						=> $vperawatm11,
			'VPERAWATP12'						=> $vperawatp12,
			'VPERAWATS12'						=> $vperawats12,
			'VPERAWATM12'						=> $vperawatm12,
			'VPERAWATP13'						=> $vperawatp13,
			'VPERAWATS13'						=> $vperawats13,
			'VPERAWATM13'						=> $vperawatm13,
			'VPERAWATP14'						=> $vperawatp14,
			'VPERAWATS14'						=> $vperawats14,
			'VPERAWATM14'						=> $vperawatm14,
			'VPERAWATP15'						=> $vperawatp15,
			'VPERAWATS15'						=> $vperawats15,
			'VPERAWATM15'						=> $vperawatm15,
			'VPERAWATP16'						=> $vperawatp16,
			'VPERAWATS16'						=> $vperawats16,
			'VPERAWATM16'						=> $vperawatm16,
			'VPERAWATP17'						=> $vperawatp17,
			'VPERAWATS17'						=> $vperawats17,
			'VPERAWATM17'						=> $vperawatm17,
			'VPERAWATP18'						=> $vperawatp18,
			'VPERAWATS18'						=> $vperawats18,
			'VPERAWATM18'						=> $vperawatm18,
			'VPERAWATP19'						=> $vperawatp19,
			'VPERAWATS19'						=> $vperawats19,
			'VPERAWATM19'						=> $vperawatm19,
			'VPERAWATP20'						=> $vperawatp20,
			'VPERAWATS20'						=> $vperawats20,
			'VPERAWATM20'						=> $vperawatm20,
			'VPERAWATP21'						=> $vperawatp21,
			'VPERAWATS21'						=> $vperawats21,
			'VPERAWATM21'						=> $vperawatm21,
			'VPERAWATP22'						=> $vperawatp22,
			'VPERAWATS22'						=> $vperawats22,
			'VPERAWATM22'						=> $vperawatm22,
			'VPERAWATP23'						=> $vperawatp23,
			'VPERAWATS23'						=> $vperawats23,
			'VPERAWATM23'						=> $vperawatm23,
			'VPERAWATP24'						=> $vperawatp24,
			'VPERAWATS24'						=> $vperawats24,
			'VPERAWATM24'						=> $vperawatm24,
			'VPERAWATP25'						=> $vperawatp25,
			'VPERAWATS25'						=> $vperawats25,
			'VPERAWATM25'						=> $vperawatm25,
			'VPERAWATP26'						=> $vperawatp26,
			'VPERAWATS26'						=> $vperawats26,
			'VPERAWATM26'						=> $vperawatm26,
			'VPERAWATP27'						=> $vperawatp27,
			'VPERAWATS27'						=> $vperawats27,
			'VPERAWATM27'						=> $vperawatm27,
			'VPERAWATP28'						=> $vperawatp28,
			'VPERAWATS28'						=> $vperawats28,
			'VPERAWATM28'						=> $vperawatm28,
			'VPERAWATP29'						=> $vperawatp29,
			'VPERAWATS29'						=> $vperawats29,
			'VPERAWATM29'						=> $vperawatm29,
			'VPERAWATP30'						=> $vperawatp30,
			'VPERAWATS30'						=> $vperawats30,
			'VPERAWATM30'						=> $vperawatm30,
			'VPERAWATP31'						=> $vperawatp31,
			'VPERAWATS31'						=> $vperawats31,
			'VPERAWATM31'						=> $vperawatm31,
  		));
		
		$this->tpl = &$tpl;

	} /*}}}*/


	function sub_ranap_catatan_tindakan_harian_perawat_add($base){
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$loop = $this->get_var('loop');
		$kondisi = $this->get_var('kondisi');
		$mode = $this->get_var('mode');
		$tgl = "";

		$base->db->beginTrans();

		if($mode == 'add'){
			$looping = "";
			if($loop == ""){
				$looping = 31;
			}elseif ($loop != "") {
				$looping = $loop;
			}
			$tgl = $this->get_var('tgl_tindakan');
			$sql = "";
			$rs = "";
		}elseif($mode == 'edit'){
			$tgl = $this->get_var('tgl_tindakann');
			$looping = "";
			$sqc = "SELECT COUNT(*) as loop FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid='$regpid' and tgl_tindakan = '$tgl'";
			$rsc = $base->dbQuery($sqc);
			$looping = $rsc->fields['loop'];
			$sql ="DELETE FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid='$regpid' and tgl_tindakan = '$tgl'";
			$rs = $base->dbQuery($sql);
		}

		for ($i=1; $i <= $looping; $i++) {
			if($mode == 'add'){
				$tindakan = $this->get_var('tindakan'.$i);
				$cpagi = $this->get_var('cpagi'.$i);
				$csiang = $this->get_var('csiang'.$i);
				$cmalam = $this->get_var('cmalam'.$i);
				$jpagi = $this->get_var('jpagi'.$i);
				$jsiang = $this->get_var('jsiang'.$i);
				$jmalam = $this->get_var('jmalam'.$i);
				$ppagi = $this->get_var('perawat_idp'.$i);
				$psiang = $this->get_var('perawat_ids'.$i);
				$pmalam = $this->get_var('perawat_idm'.$i);
			}elseif($mode == 'edit'){
				$tindakan = $this->get_var('tindakann'.$i);
				$cpagi = $this->get_var('cpagii'.$i);
				$csiang = $this->get_var('csiangg'.$i);
				$cmalam = $this->get_var('cmalamm'.$i);
				$jpagi = $this->get_var('jpagii'.$i);
				$jsiang = $this->get_var('jsiangg'.$i);
				$jmalam = $this->get_var('jmalamm'.$i);
				$ppagi = $this->get_var('perawat_idpp'.$i);
				$psiang = $this->get_var('perawat_idss'.$i);
				$pmalam = $this->get_var('perawat_idmm'.$i);
			}
			$data['regpid'] = $regpid;
			$data['pid'] = $pid;
			$data['create_time'] = 'now()';
			$data['modify_time'] = 'now()';
			$data['modify_id'] = $_SESSION['userdata']->pid;
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['tindakan'] = $tindakan;
			$data['tgl_tindakan'] = $tgl;
			$data['cpagi'] = $cpagi;
			$data['csiang'] = $csiang;
			$data['cmalam'] = $cmalam;
			$data['jpagi'] = $jpagi;
			$data['jsiang'] = $jsiang;
			$data['jmalam'] = $jmalam;
			$data['ppagi'] = $ppagi;
			$data['psiang'] = $psiang;
			$data['pmalam'] = $pmalam;

			if($mode == 'edit')
			{
				$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_perawat WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$newsql = $base->db->GetInsertSQL($rs, $data);
				//$base->debug=false;
				$ok = $base->dbQuery($newsql);
				
			}
			else
			{
				$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_perawat WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$newsql = $base->db->GetInsertSQL($rs, $data);
				//$base->debug=false;
				$ok = $base->dbQuery($newsql);
			}
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_catatan_tindakan_harian_perawat&pid=".$pid."&regpid=" . $regpid . "&kondisi=".$kondisi."');</script>");
	}

  	function sub_ranap_catatan_tindakan_harian_bidan($base) /*{{{*/ {
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_bidan_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_bidan_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=catatan_tindakan_harian_bidan.'.xls);
  		}else{
			$tpl = $base->_get_tpl('ranap_catatan_tindakan_harian_bidan.html');
  		}

  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$user = $_SESSION['userdata']->pid;
		$tampil = $this->get_var('tampil');
		$arpdid = $this->get_var('arpdid');
		$tgl_tindakan = $this->get_var('date');
		$d = new dateparse;
		$disabled = "disabled";

		$addSQL = "";
		if($tampil == 't'){
			$addSQL = " AND tgl_tindakan = '$tgl_tindakan'";
		}

		$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_bidan WHERE regpid = '$regpid' AND pid = '$pid' $addSQL  ORDER BY arcbid ASC";
		$rs = $base->dbQuery($sql);

		$sql2 = "SELECT
					a.addr_str1,a.contact_ph_nr,a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,a.addr_zip,a.addr_city,
					a.kabupaten,a.date_birth,b.*,c.room_prefix,c.room_nr, b.reg_date, b.discharge_date, a.religion, a.job, a.ph_nr, a.mobile_nr,
					d.hcid, d.class_name, e.bed_nr,e.bed_prefix,b.doctor_id,age(a.date_birth) as usia,
					(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
					(SELECT g.nama FROM list_dokter g WHERE b.doctor_id=g.pid) as nama_dokter,
					(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.ifirm_id) AS ifirm_name,
						(SELECT ifirm_name FROM insurance_firm h WHERE h.ifirm_id = b.firm_member) AS firm_mem_name,
						b.bagian,b.subgroup,b.nopeg,b.nama_pegawai,b.hub_pegawai,b.emg_type,
						a.vip_position,d.hcid,b.discharge_date
            FROM person a,regpatient b,hotel_room c,hotel_class d,hotel_bed e
            WHERE
					b.regpid='{$regpid}' AND
					a.pid=b.pid AND
					b.current_bed_nr=e.hbid AND
					e.hrid=c.hrid AND
					c.hcid=d.hcid
					";
		$rs2 = $base->dbquery($sql2);

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sql_nurse = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
		$rs_nurse = $base->dbQuery($sql_nurse);

		$cb_nurse = '<option value=""></option>';
		$cb_nurse_2 = '<option value=""></option>';
		$cb_nurse_3 = '<option value=""></option>';
		while (!$rs_nurse->EOF ) {
			$cb_nurse .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$cb_nurse_2 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$cb_nurse_3 .= '<option value="' . $rs_nurse->fields['pid'] . '">' . $rs_nurse->fields['name_real'] . '</option>';
			$rs_nurse->moveNext();
		}

  		$sql_per = "SELECT name_real, pid FROM person WHERE is_nurse = 't' ORDER BY name_real";
  		$rs_per11 = $base->dbquery($sql_per); $rs_per12 = $base->dbquery($sql_per); $rs_per13 = $base->dbquery($sql_per);
  		$rs_per21 = $base->dbquery($sql_per); $rs_per22 = $base->dbquery($sql_per); $rs_per23 = $base->dbquery($sql_per);
  		$rs_per31 = $base->dbquery($sql_per); $rs_per32 = $base->dbquery($sql_per); $rs_per33 = $base->dbquery($sql_per);
  		$rs_per41 = $base->dbquery($sql_per); $rs_per42 = $base->dbquery($sql_per); $rs_per43 = $base->dbquery($sql_per);
  		$rs_per51 = $base->dbquery($sql_per); $rs_per52 = $base->dbquery($sql_per); $rs_per53 = $base->dbquery($sql_per);
  		$rs_per61 = $base->dbquery($sql_per); $rs_per62 = $base->dbquery($sql_per); $rs_per63 = $base->dbquery($sql_per);
  		$rs_per71 = $base->dbquery($sql_per); $rs_per72 = $base->dbquery($sql_per); $rs_per73 = $base->dbquery($sql_per);
  		$rs_per81 = $base->dbquery($sql_per); $rs_per82 = $base->dbquery($sql_per); $rs_per83 = $base->dbquery($sql_per);
  		$rs_per91 = $base->dbquery($sql_per); $rs_per92 = $base->dbquery($sql_per); $rs_per93 = $base->dbquery($sql_per);
  		$rs_per101 = $base->dbquery($sql_per); $rs_per102 = $base->dbquery($sql_per); $rs_per103 = $base->dbquery($sql_per);
  		$rs_per111 = $base->dbquery($sql_per); $rs_per112 = $base->dbquery($sql_per); $rs_per113 = $base->dbquery($sql_per);
  		$rs_per121 = $base->dbquery($sql_per); $rs_per122 = $base->dbquery($sql_per); $rs_per123 = $base->dbquery($sql_per);
  		$rs_per131 = $base->dbquery($sql_per); $rs_per132 = $base->dbquery($sql_per); $rs_per133 = $base->dbquery($sql_per);
  		$rs_per141 = $base->dbquery($sql_per); $rs_per142 = $base->dbquery($sql_per); $rs_per143 = $base->dbquery($sql_per);
  		$rs_per151 = $base->dbquery($sql_per); $rs_per152 = $base->dbquery($sql_per); $rs_per153 = $base->dbquery($sql_per);
  		$rs_per161 = $base->dbquery($sql_per); $rs_per162 = $base->dbquery($sql_per); $rs_per163 = $base->dbquery($sql_per);
  		$rs_per171 = $base->dbquery($sql_per); $rs_per172 = $base->dbquery($sql_per); $rs_per173 = $base->dbquery($sql_per);
  		$rs_per181 = $base->dbquery($sql_per); $rs_per182 = $base->dbquery($sql_per); $rs_per183 = $base->dbquery($sql_per);
  		$rs_per191 = $base->dbquery($sql_per); $rs_per192 = $base->dbquery($sql_per); $rs_per193 = $base->dbquery($sql_per);
  		$rs_per201 = $base->dbquery($sql_per); $rs_per202 = $base->dbquery($sql_per); $rs_per203 = $base->dbquery($sql_per);
  		$rs_per211 = $base->dbquery($sql_per); $rs_per212 = $base->dbquery($sql_per); $rs_per213 = $base->dbquery($sql_per);
  		$rs_per221 = $base->dbquery($sql_per); $rs_per222 = $base->dbquery($sql_per); $rs_per223 = $base->dbquery($sql_per);
  		$rs_per231 = $base->dbquery($sql_per); $rs_per232 = $base->dbquery($sql_per); $rs_per233 = $base->dbquery($sql_per);
  		$rs_per241 = $base->dbquery($sql_per); $rs_per242 = $base->dbquery($sql_per); $rs_per243 = $base->dbquery($sql_per);
  		$rs_per251 = $base->dbquery($sql_per); $rs_per252 = $base->dbquery($sql_per); $rs_per253 = $base->dbquery($sql_per);
  		$rs_per261 = $base->dbquery($sql_per); $rs_per262 = $base->dbquery($sql_per); $rs_per263 = $base->dbquery($sql_per);
  		$rs_per271 = $base->dbquery($sql_per); $rs_per272 = $base->dbquery($sql_per); $rs_per273 = $base->dbquery($sql_per);
  		$rs_per281 = $base->dbquery($sql_per); $rs_per282 = $base->dbquery($sql_per); $rs_per283 = $base->dbquery($sql_per);
  		$rs_per291 = $base->dbquery($sql_per); $rs_per292 = $base->dbquery($sql_per); $rs_per293 = $base->dbquery($sql_per);
  		$rs_per301 = $base->dbquery($sql_per); $rs_per302 = $base->dbquery($sql_per); $rs_per303 = $base->dbquery($sql_per);
  		
  		// $vperawat = $rs_per->getMenu2('perawat_idp1', $pid, true, false, 0, 'class="textbox"');

  		$vperawatp1 = $rs_per11->getMenu2('perawat_idp1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi1"');
  		$vperawats1 = $rs_per12->getMenu2('perawat_ids1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang1"');
  		$vperawatm1 = $rs_per13->getMenu2('perawat_idm1', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam1"');
  		$vperawatp2 = $rs_per21->getMenu2('perawat_idp2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi2"');
  		$vperawats2 = $rs_per22->getMenu2('perawat_ids2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang2"');
  		$vperawatm2 = $rs_per23->getMenu2('perawat_idm2', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam2"');
  		$vperawatp3 = $rs_per31->getMenu2('perawat_idp3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi3"');
  		$vperawats3 = $rs_per32->getMenu2('perawat_ids3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang3"');
  		$vperawatm3 = $rs_per33->getMenu2('perawat_idm3', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam3"');
  		$vperawatp4 = $rs_per41->getMenu2('perawat_idp4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi4"');
  		$vperawats4 = $rs_per42->getMenu2('perawat_ids4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang4"');
  		$vperawatm4 = $rs_per43->getMenu2('perawat_idm4', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam4"');
  		$vperawatp5 = $rs_per51->getMenu2('perawat_idp5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi5"');
  		$vperawats5 = $rs_per52->getMenu2('perawat_ids5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang5"');
  		$vperawatm5 = $rs_per53->getMenu2('perawat_idm5', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam5"');
  		$vperawatp6 = $rs_per61->getMenu2('perawat_idp6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi6"');
  		$vperawats6 = $rs_per62->getMenu2('perawat_ids6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang6"');
  		$vperawatm6 = $rs_per63->getMenu2('perawat_idm6', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam6"');
  		$vperawatp7 = $rs_per71->getMenu2('perawat_idp7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi7"');
  		$vperawats7 = $rs_per72->getMenu2('perawat_ids7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang7"');
  		$vperawatm7 = $rs_per73->getMenu2('perawat_idm7', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam7"');
  		$vperawatp8 = $rs_per81->getMenu2('perawat_idp8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi8"');
  		$vperawats8 = $rs_per82->getMenu2('perawat_ids8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang8"');
  		$vperawatm8 = $rs_per83->getMenu2('perawat_idm8', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam8"');
  		$vperawatp9 = $rs_per91->getMenu2('perawat_idp9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi9"');
  		$vperawats9 = $rs_per92->getMenu2('perawat_ids9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang9"');
  		$vperawatm9 = $rs_per93->getMenu2('perawat_idm9', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam9"');
  		$vperawatp10 = $rs_per101->getMenu2('perawat_idp10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi10"');
  		$vperawats10 = $rs_per102->getMenu2('perawat_ids10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang10"');
  		$vperawatm10 = $rs_per103->getMenu2('perawat_idm10', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam10"');
  		$vperawatp11 = $rs_per111->getMenu2('perawat_idp11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi11"');
  		$vperawats11 = $rs_per112->getMenu2('perawat_ids11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang11"');
  		$vperawatm11 = $rs_per113->getMenu2('perawat_idm11', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam11"');
  		$vperawatp12 = $rs_per121->getMenu2('perawat_idp12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi12"');
  		$vperawats12 = $rs_per122->getMenu2('perawat_ids12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang12"');
  		$vperawatm12 = $rs_per123->getMenu2('perawat_idm12', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam12"');
  		$vperawatp13 = $rs_per131->getMenu2('perawat_idp13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi13"');
  		$vperawats13 = $rs_per132->getMenu2('perawat_ids13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang13"');
  		$vperawatm13 = $rs_per133->getMenu2('perawat_idm13', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam13"');
  		$vperawatp14 = $rs_per141->getMenu2('perawat_idp14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi14"');
  		$vperawats14 = $rs_per142->getMenu2('perawat_ids14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang14"');
  		$vperawatm14 = $rs_per143->getMenu2('perawat_idm14', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam14"');
  		$vperawatp15 = $rs_per151->getMenu2('perawat_idp15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi15"');
  		$vperawats15 = $rs_per152->getMenu2('perawat_ids15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang15"');
  		$vperawatm15 = $rs_per153->getMenu2('perawat_idm15', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam15"');
  		$vperawatp16 = $rs_per161->getMenu2('perawat_idp16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi16"');
  		$vperawats16 = $rs_per162->getMenu2('perawat_ids16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang16"');
  		$vperawatm16 = $rs_per163->getMenu2('perawat_idm16', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam16"');
  		$vperawatp17 = $rs_per171->getMenu2('perawat_idp17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi17"');
  		$vperawats17 = $rs_per172->getMenu2('perawat_ids17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang17"');
  		$vperawatm17 = $rs_per173->getMenu2('perawat_idm17', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam17"');
  		$vperawatp18 = $rs_per181->getMenu2('perawat_idp18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi18"');
  		$vperawats18 = $rs_per182->getMenu2('perawat_ids18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang18"');
  		$vperawatm18 = $rs_per183->getMenu2('perawat_idm18', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam18"');
  		$vperawatp19 = $rs_per191->getMenu2('perawat_idp19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi19"');
  		$vperawats19 = $rs_per192->getMenu2('perawat_ids19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang19"');
  		$vperawatm19 = $rs_per193->getMenu2('perawat_idm19', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam19"');
  		$vperawatp20 = $rs_per201->getMenu2('perawat_idp20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi20"');
  		$vperawats20 = $rs_per202->getMenu2('perawat_ids20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang20"');
  		$vperawatm20 = $rs_per203->getMenu2('perawat_idm20', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam20"');
  		$vperawatp21 = $rs_per211->getMenu2('perawat_idp21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi21"');
  		$vperawats21 = $rs_per212->getMenu2('perawat_ids21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang21"');
  		$vperawatm21 = $rs_per213->getMenu2('perawat_idm21', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam21"');
  		$vperawatp22 = $rs_per221->getMenu2('perawat_idp22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi22"');
  		$vperawats22 = $rs_per222->getMenu2('perawat_ids22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang22"');
  		$vperawatm22 = $rs_per223->getMenu2('perawat_idm22', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam22"');
  		$vperawatp23 = $rs_per231->getMenu2('perawat_idp23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi23"');
  		$vperawats23 = $rs_per232->getMenu2('perawat_ids23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang23"');
  		$vperawatm23 = $rs_per233->getMenu2('perawat_idm23', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam23"');
  		$vperawatp24 = $rs_per241->getMenu2('perawat_idp24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi24"');
  		$vperawats24 = $rs_per242->getMenu2('perawat_ids24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang24"');
  		$vperawatm24 = $rs_per243->getMenu2('perawat_idm24', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam24"');
  		$vperawatp25 = $rs_per251->getMenu2('perawat_idp25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi25"');
  		$vperawats25 = $rs_per252->getMenu2('perawat_ids25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang25"');
  		$vperawatm25 = $rs_per253->getMenu2('perawat_idm25', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam25"');
  		$vperawatp26 = $rs_per261->getMenu2('perawat_idp26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi26"');
  		$vperawats26 = $rs_per262->getMenu2('perawat_ids26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang26"');
  		$vperawatm26 = $rs_per263->getMenu2('perawat_idm26', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam26"');
  		$vperawatp27 = $rs_per271->getMenu2('perawat_idp27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi27"');
  		$vperawats27 = $rs_per272->getMenu2('perawat_ids27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang27"');
  		$vperawatm27 = $rs_per273->getMenu2('perawat_idm27', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam27"');
  		$vperawatp28 = $rs_per281->getMenu2('perawat_idp28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi28"');
  		$vperawats28 = $rs_per282->getMenu2('perawat_ids28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang28"');
  		$vperawatm28 = $rs_per283->getMenu2('perawat_idm28', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam28"');
  		$vperawatp29 = $rs_per291->getMenu2('perawat_idp29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi29"');
  		$vperawats29 = $rs_per292->getMenu2('perawat_ids29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang29"');
  		$vperawatm29 = $rs_per293->getMenu2('perawat_idm29', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam29"');
  		$vperawatp30 = $rs_per301->getMenu2('perawat_idp30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="pagi30"');
  		$vperawats30 = $rs_per302->getMenu2('perawat_ids30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="siang30"');
  		$vperawatm30 = $rs_per303->getMenu2('perawat_idm30', $user, true, false, 0, 'class="textbox" '.$disabled.' id="malam30"');
  		
  		$tpl->defineDynamicBlock('row');
  		$sql1 = "SELECT tgl_tindakan, create_id FROM askep_ranap_catatan_tindakan_harian_bidan WHERE pid = '$pid' GROUP BY tgl_tindakan, create_id";
  		$rs1 = $base->dbquery($sql1);

		if ($is_print!='t') {
			if ($rs1->EOF) 
			{
				$tpl->assign('row','');
			}
			else
			{
				while (!$rs1->EOF) {
					$tpl->assignDynamic('row', array(
						'DATE' => date('d-M-Y', strtotime($rs1->fields['tgl_tindakan'])),
						'VUSER' => $base->dbGetOne("SELECT name_real from person where pid = ".$rs1->fields['create_id'].""),
					));
				$tpl->parseConcatDynamic('row');
				$rs1->moveNext();
				}
			}
		}

		$kondisi = $this->get_var('kondisi');
		if($kondisi == 'tada'){
			$tpl->assign(array(
				'display' => '',
				'display1' => 'none',
				'vmode' => 'add',
				'TGL_TINDAKAN'	=> "",
			));
		}elseif($kondisi == 'ada'){
			$sqc = "SELECT COUNT(*) as loop FROM askep_ranap_catatan_tindakan_harian_perawat WHERE regpid='$regpid' and tgl_tindakan = '$tgl_tindakan'";
			$rsc = $base->dbQuery($sqc);
			$looping = $rsc->fields['loop'];
			$tpl->assign(array(
				'display' => 'none',
				'display1' => '',
				'vmode' => 'edit',
				'TGL_TINDAKAN'	=> date('d-m-Y', strtotime($rs->fields['tgl_tindakan'])),
				'JUMBARIS'		=> $looping,
			));
		}

		//tindakan
		$tpl->defineDynamicBlock('tindakan');
		if ($rs->EOF) {
			$tpl->assign('tindakan', '');
		}else{
			$tpl->assign(array(
				'TGL_TINDAKANN' => date('d-m-Y', strtotime($rs->fields['tgl_tindakan'])),
			));
		}
		$no = 0;
		while (!$rs->EOF) {
			$no++;
			$rs_perp = $base->dbquery($sql_per); $rs_pers = $base->dbquery($sql_per); $rs_perm = $base->dbquery($sql_per);
			$tpl->assignDynamic('tindakan', array(
				'NO' => $no,
				'KET_TINDAKAN1' => $rs->fields['ket_tindakan1'],
				'TINDAKAN' => $rs->fields['tindakan'],
				'JPAGI' => $rs->fields['jpagi'],
				'JSIANG' => $rs->fields['jsiang'],
				'JMALAM' => $rs->fields['jmalam'],
				'CPAGI' => ($rs->fields['cpagi'] == 't') ? "checked" : "",
				'CSIANG' => ($rs->fields['csiang'] == 't') ? "checked" : "",
				'CMALAM' => ($rs->fields['cmalam'] == 't') ? "checked" : "",
				'CBPERAWATP' => $rs_perp->getMenu2('perawat_idpp'.$no, $rs->fields['ppagi'], true, false, 0, 'class="textbox" '.$disabled.' id="ppagii'.$no.'"'),
				'VPERAWATPAGI' => $rs->fields['ppagi'],
				'CBPERAWATS' => $rs_pers->getMenu2('perawat_idss'.$no, $rs->fields['psiang'], true, false, 0, 'class="textbox" '.$disabled.' id="psiangg'.$no.'"'),
				'VPERAWATSIANG' => $rs->fields['psiang'],
				'CBPERAWATM' => $rs_perm->getMenu2('perawat_idmm'.$no, $rs->fields['pmalam'], true, false, 0, 'class="textbox" '.$disabled.' id="pmalamm'.$no.'"'),
				'VPERAWATMALAM' => $rs->fields['pmalam'],
				'NM_PERAWAT1' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['ppagi']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['ppagi'].""),
				'NM_PERAWAT2' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['psiang']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['psiang'].""),
				'NM_PERAWAT3' => ($base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['pmalam']."") == "Px Bebas") ? "" : $base->dbGetOne("SELECT name_real from person where pid = ".$rs->fields['pmalam'].""),
				'VCPAGI' => ($rs->fields['cpagi'] == 't') ? "&#8730;" : "",
				'VCSIANG' => ($rs->fields['csiang'] == 't') ? "&#8730;" : "",
				'VCMALAM' => ($rs->fields['cmalam'] == 't') ? "&#8730;" : "",
				'V1' => $rs->fields['cpagi'],
				'V2' => $rs->fields['csiang'],
				'V3' => $rs->fields['cmalam'],
			));
		$tpl->parseConcatDynamic('tindakan');
		$rs->moveNext();
		}

  		$tpl->Assign(array(
  			'REGPID'						=> $regpid,
			'PID'							=> $pid,
			'SID'							=> MYSID,
  			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'UMUR'							=> $usia,
			'HH' 							=> '',
			'CBPERAWAT1' 					=> $cb_nurse,
			'CBPERAWAT2' 					=> $cb_nurse_2,
			'CBPERAWAT3' 					=> $cb_nurse_3,
			'VPERAWATP1'						=> $vperawatp1,
			'VPERAWATS1'						=> $vperawats1,
			'VPERAWATM1'						=> $vperawatm1,
			'VPERAWATP2'						=> $vperawatp2,
			'VPERAWATS2'						=> $vperawats2,
			'VPERAWATM2'						=> $vperawatm2,
			'VPERAWATP3'						=> $vperawatp3,
			'VPERAWATS3'						=> $vperawats3,
			'VPERAWATM3'						=> $vperawatm3,
			'VPERAWATP4'						=> $vperawatp4,
			'VPERAWATS4'						=> $vperawats4,
			'VPERAWATM4'						=> $vperawatm4,
			'VPERAWATP5'						=> $vperawatp5,
			'VPERAWATS5'						=> $vperawats5,
			'VPERAWATM5'						=> $vperawatm5,
			'VPERAWATP6'						=> $vperawatp6,
			'VPERAWATS6'						=> $vperawats6,
			'VPERAWATM6'						=> $vperawatm6,
			'VPERAWATP7'						=> $vperawatp7,
			'VPERAWATS7'						=> $vperawats7,
			'VPERAWATM7'						=> $vperawatm7,
			'VPERAWATP8'						=> $vperawatp8,
			'VPERAWATS8'						=> $vperawats8,
			'VPERAWATM8'						=> $vperawatm8,
			'VPERAWATP9'						=> $vperawatp9,
			'VPERAWATS9'						=> $vperawats9,
			'VPERAWATM9'						=> $vperawatm9,
			'VPERAWATP10'						=> $vperawatp10,
			'VPERAWATS10'						=> $vperawats10,
			'VPERAWATM10'						=> $vperawatm10,
			'VPERAWATP11'						=> $vperawatp11,
			'VPERAWATS11'						=> $vperawats11,
			'VPERAWATM11'						=> $vperawatm11,
			'VPERAWATP12'						=> $vperawatp12,
			'VPERAWATS12'						=> $vperawats12,
			'VPERAWATM12'						=> $vperawatm12,
			'VPERAWATP13'						=> $vperawatp13,
			'VPERAWATS13'						=> $vperawats13,
			'VPERAWATM13'						=> $vperawatm13,
			'VPERAWATP14'						=> $vperawatp14,
			'VPERAWATS14'						=> $vperawats14,
			'VPERAWATM14'						=> $vperawatm14,
			'VPERAWATP15'						=> $vperawatp15,
			'VPERAWATS15'						=> $vperawats15,
			'VPERAWATM15'						=> $vperawatm15,
			'VPERAWATP16'						=> $vperawatp16,
			'VPERAWATS16'						=> $vperawats16,
			'VPERAWATM16'						=> $vperawatm16,
			'VPERAWATP17'						=> $vperawatp17,
			'VPERAWATS17'						=> $vperawats17,
			'VPERAWATM17'						=> $vperawatm17,
			'VPERAWATP18'						=> $vperawatp18,
			'VPERAWATS18'						=> $vperawats18,
			'VPERAWATM18'						=> $vperawatm18,
			'VPERAWATP19'						=> $vperawatp19,
			'VPERAWATS19'						=> $vperawats19,
			'VPERAWATM19'						=> $vperawatm19,
			'VPERAWATP20'						=> $vperawatp20,
			'VPERAWATS20'						=> $vperawats20,
			'VPERAWATM20'						=> $vperawatm20,
			'VPERAWATP21'						=> $vperawatp21,
			'VPERAWATS21'						=> $vperawats21,
			'VPERAWATM21'						=> $vperawatm21,
			'VPERAWATP22'						=> $vperawatp22,
			'VPERAWATS22'						=> $vperawats22,
			'VPERAWATM22'						=> $vperawatm22,
			'VPERAWATP23'						=> $vperawatp23,
			'VPERAWATS23'						=> $vperawats23,
			'VPERAWATM23'						=> $vperawatm23,
			'VPERAWATP24'						=> $vperawatp24,
			'VPERAWATS24'						=> $vperawats24,
			'VPERAWATM24'						=> $vperawatm24,
			'VPERAWATP25'						=> $vperawatp25,
			'VPERAWATS25'						=> $vperawats25,
			'VPERAWATM25'						=> $vperawatm25,
			'VPERAWATP26'						=> $vperawatp26,
			'VPERAWATS26'						=> $vperawats26,
			'VPERAWATM26'						=> $vperawatm26,
			'VPERAWATP27'						=> $vperawatp27,
			'VPERAWATS27'						=> $vperawats27,
			'VPERAWATM27'						=> $vperawatm27,
			'VPERAWATP28'						=> $vperawatp28,
			'VPERAWATS28'						=> $vperawats28,
			'VPERAWATM28'						=> $vperawatm28,
			'VPERAWATP29'						=> $vperawatp29,
			'VPERAWATS29'						=> $vperawats29,
			'VPERAWATM29'						=> $vperawatm29,
			'VPERAWATP30'						=> $vperawatp30,
			'VPERAWATS30'						=> $vperawats30,
			'VPERAWATM30'						=> $vperawatm30,
  		));
		
		$this->tpl = &$tpl;
	} /*}}}*/

	function sub_ranap_catatan_tindakan_harian_bidan_add($base){
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$loop = $this->get_var('loop');
		$kondisi = $this->get_var('kondisi');
		$mode = $this->get_var('mode');
		$tgl = "";

		$base->db->beginTrans();

		if($mode == 'add'){
			$looping = "";
			if($loop == ""){
				$looping = 30;
			}elseif ($loop != "") {
				$looping = $loop;
			}
			$tgl = $this->get_var('tgl_tindakan');
			$sql = "";
			$rs = "";
		}elseif($mode == 'edit'){
			$tgl = $this->get_var('tgl_tindakann');
			$looping = "";
			$sqc = "SELECT COUNT(*) as loop FROM askep_ranap_catatan_tindakan_harian_bidan WHERE regpid='$regpid' and tgl_tindakan = '$tgl'";
			$rsc = $base->dbQuery($sqc);
			$looping = $rsc->fields['loop'];
			$sql ="DELETE FROM askep_ranap_catatan_tindakan_harian_bidan WHERE regpid='$regpid' and tgl_tindakan = '$tgl'";
			$rs = $base->dbQuery($sql);
		}

		for ($i=1; $i <= $looping; $i++) {
			if($mode == 'add'){
				$tindakan = $this->get_var('tindakan'.$i);
				$cpagi = $this->get_var('cpagi'.$i);
				$csiang = $this->get_var('csiang'.$i);
				$cmalam = $this->get_var('cmalam'.$i);
				$jpagi = $this->get_var('jpagi'.$i);
				$jsiang = $this->get_var('jsiang'.$i);
				$jmalam = $this->get_var('jmalam'.$i);
				$ppagi = $this->get_var('perawat_idp'.$i);
				$psiang = $this->get_var('perawat_ids'.$i);
				$pmalam = $this->get_var('perawat_idm'.$i);
			}elseif($mode == 'edit'){
				$tindakan = $this->get_var('tindakann'.$i);
				$cpagi = $this->get_var('cpagii'.$i);
				$csiang = $this->get_var('csiangg'.$i);
				$cmalam = $this->get_var('cmalamm'.$i);
				$jpagi = $this->get_var('jpagii'.$i);
				$jsiang = $this->get_var('jsiangg'.$i);
				$jmalam = $this->get_var('jmalamm'.$i);
				$ppagi = $this->get_var('perawat_idpp'.$i);
				$psiang = $this->get_var('perawat_idss'.$i);
				$pmalam = $this->get_var('perawat_idmm'.$i);
			}
			$data['regpid'] = $regpid;
			$data['pid'] = $pid;
			$data['create_time'] = 'now()';
			$data['modify_time'] = 'now()';
			$data['modify_id'] = $_SESSION['userdata']->pid;
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['tindakan'] = $tindakan;
			$data['tgl_tindakan'] = $tgl;
			$data['cpagi'] = $cpagi;
			$data['csiang'] = $csiang;
			$data['cmalam'] = $cmalam;
			$data['jpagi'] = $jpagi;
			$data['jsiang'] = $jsiang;
			$data['jmalam'] = $jmalam;
			$data['ppagi'] = $ppagi;
			$data['psiang'] = $psiang;
			$data['pmalam'] = $pmalam;

			if($mode == 'edit')
			{
				$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_bidan WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$newsql = $base->db->GetInsertSQL($rs, $data);
				//$base->debug=false;
				$ok = $base->dbQuery($newsql);
				
			}
			else
			{
				$sql = "SELECT * FROM askep_ranap_catatan_tindakan_harian_bidan WHERE 1=2";
				$rs  = $base->dbQuery($sql);
				$newsql = $base->db->GetInsertSQL($rs, $data);
				//$base->debug=false;
				$ok = $base->dbQuery($newsql);
			}
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		die("<script>window.location.replace('?mod=ranap_catatan_tindakan_harian_bidan&pid=".$pid."&regpid=" . $regpid . "&kondisi=".$kondisi."');</script>");
	}



	function sub_ranap_menu_gizi($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('ranap_pengkajian_menu_gizi.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='gizi') $current_gizi='class="current"';
	    if($page=='asuhan_gizi') $current_asuhan='class="current"';
		if($page=='permintaan_konseling_gizi') $current_konseling='class="current"';
		if($page=='recall') $current_recall='class="current"';
		if($page=='skrinning_must') $current_skrinning='class="current"';

	    $tpl->assign('CURRENT_ASUHAN',$current_asuhan);
		$tpl->assign('CURRENT_KONSELING',$current_konseling);
		$tpl->assign('CURRENT_RECALL',$current_recall);
		$tpl->assign('CURRENT_SKRINNING',$current_skrinning);
		$tpl->assign('CURRENT_GIZI',$current_gizi);

	    $tpl->assign(array(
	        'ASUHAN'=> $base->getLang('Asuhan Gizi'),
			'KONSELING'=> $base->getLang('Permintaan Konseling Gizi'),
			'RECALL'=> $base->getLang('Form Recall'),
			'SKRINNING'=> $base->getLang('Skrinning Must'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/


  	function sub_asuhan_gizi($base)/*{{{*/
  	{
  		 // $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_asuhan_gizi_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_asuhan_gizi_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Asuhan_Gizi.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_asuhan_gizi.html');
  		}

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    $d = new dateparse;
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql = "SELECT * FROM gizi_asuhan_gizi WHERE regpid = '$regpid' AND pid = '$pid'";
	    $rs = $base->dbQuery($sql);

	    if($_SESSION['asuhan_gizi_sess']) $rs->fields = $_SESSION['asuhan_gizi_sess'][$regpid];
	    
	    if ($rs->EOF) {
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sql2 = "SELECT 
			(CASE WHEN a.sex='m' THEN 'Pria' ELSE 'Wanita' END) as kelamin,
            a.date_birth, age(a.date_birth) as usia,
            (case when b.current_dept_nr = 26 then 'ODC'
									 else d.class_name
									 end) as class_name,
            (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE a.name_real END) as name_real,
            a.title,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
			(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
            (CASE WHEN b.ifirm_id IS NULL THEN 'Pasien Umum' ELSE 'Pasien Penjamin' END) as tipe_pasien,
			(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
			(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
			(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
			(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
			c.name_formal,c.dept_location,b.current_dept_nr,
			(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
			(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
			,vip_position, b.no_urut, b.reg_date
								FROM person a,regpatient b, department c, hotel_class d
								WHERE 
			b.regpid='{$regpid}' AND
			b.parent_regpid IS NULL AND
			a.pid=b.pid AND
			b.current_dept_nr = c.did
					";
		$rs2 = $base->dbquery($sql2);

		$id_poli = $rs2->fields['current_dept_nr'];
            if($id_poli==5)
            {
                $ruangx = "SELECT a.class_name, b.room_prefix, c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid";
                $rsruang = $base->dbquery($ruangx);
                $ruang = $rsruang->fields['room_prefix'];
                $kelas = $rsruang->fields['class_name'];
            }else{
                $ruang = $base->dbGetone("SELECT a.name_formal FROM department a INNER JOIN regpatient b ON a.did = '$id_poli' WHERE b.regpid = '{$regpid}' ");
            }

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";
		$rsp = $base->dbquery($sqlp);
		$nurse = $rs->fields['nurse'] == '' ? $rsp->getMenu2('nurse', $user, true, false, 0, 'class="textbox"') : $rsp->getMenu2('nurse', $rs->fields['nurse'], true, false, 0, 'class="textbox" onchange="save_asuhan_gizi_session()"');

		if ($rs->EOF) {
			$tpl->assign(array(
				
			));
		}else{
			$sqlpp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs->fields['nurse']."";
			$rspp = $base->dbquery($sqlpp);

			$tpl->assign(array(
				'PERAWATNYA' => $rspp->fields['name_real'],
			));
		}


		$tpl->assign(array(
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'JK'		 					=> $rs2->fields['kelamin'],
			'RUANG'		 					=> $ruang,
			'KELAS'		 					=> $kelas,
			'TGL_MASUK'		 				=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM'			 				=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'BB'		=> $rs->fields['bb'],
			'TB'		=> $rs->fields['tb'],
			'LILA'		=> $rs->fields['lila'],
			'IMT'		=> $rs->fields['imt'],
			'DBW'		=> $rs->fields['dbw'],
			'BBI'		=> $rs->fields['bbi'],
			'ANTHROPOMETRI'					=> $rs->fields['anthropometri'],
			'BRANTHROPOMETRI'					=> nl2br($rs->fields['anthropometri']),
			'BIOKIMIA'						=> $rs->fields['biokimia'],
			'BRBIOKIMIA'						=> nl2br($rs->fields['biokimia']),
			'KLINIS_FISIK'					=> $rs->fields['klinis_fisik'],
			'BRKLINIS_FISIK'					=> nl2br($rs->fields['klinis_fisik']),
			'RIWAYAT_GIZI'					=> $rs->fields['riwayat_gizi'],
			'BRRIWAYAT_GIZI'					=> nl2br($rs->fields['riwayat_gizi']),
			'RIWAYAT_PERSONAL'				=> $rs->fields['riwayat_personal'],
			'BRRIWAYAT_PERSONAL'				=> nl2br($rs->fields['riwayat_personal']),
			'DIAGNOSIS_GIZI'				=> $rs->fields['diagnosis_gizi'],
			'BRDIAGNOSIS_GIZI'				=> nl2br($rs->fields['diagnosis_gizi']),
			'TUJUAN'						=> $rs->fields['tujuan'],
			'BRTUJUAN'						=> nl2br($rs->fields['tujuan']),
			'JENIS_DIET'		=> $rs->fields['jenis_diet'],
			'BENTUK_MAKANAN'		=> $rs->fields['bentuk_makanan'],
			'FREKUENSI'		=> $rs->fields['frekuensi'],
			'RUTE_PEMBERIAN'		=> $rs->fields['rute_pemberian'],
			'KEBUTUHAN_GIZI'		=> $rs->fields['kebutuhan_gizi'],
			'ENERGI'		=> $rs->fields['energi'],
			'PROTEIN'		=> $rs->fields['protein'],
			'LEMAK'		=> $rs->fields['lemak'],
			'KARBOHIDRAT'		=> $rs->fields['karbohidrat'],
			'KESIMPULAN'		=> $rs->fields['kesimpulan'],
			'EDUKASI_AWAL'		=> $rs->fields['edukasi_awal'],
			'BREDUKASI_AWAL'		=> nl2br($rs->fields['edukasi_awal']),
			'BRKESIMPULAN'		=> nl2br($rs->fields['kesimpulan']),
			'VAL'		=> $rs->fields['val'],
			'nurse'		=> $nurse,
			'BB1'		=> $rs->fields['bb1'],
			'TB1'		=> $rs->fields['tb1'],
			'LILA1'		=> $rs->fields['lila1'],
			'IMT1'		=> $rs->fields['imt1'],
			'ANTHROPOMETRI1'		=> $rs->fields['anthropometri1'],
			'BIOKIMIA1'		=> $rs->fields['biokimia1'],
			'KLINIS_FISIK1'		=> $rs->fields['klinis_fisik1'],
			'BRANTHROPOMETRI1'		=> nl2br($rs->fields['anthropometri1']),
			'BRBIOKIMIA1'		=> nl2br($rs->fields['biokimia1']),
			'BRKLINIS_FISIK1'		=> nl2br($rs->fields['klinis_fisik1']),

		));

	    $tpl->defineDynamicBlock('row');
	    $sqlm = "SELECT * FROM gizi_asuhan_gizi_asupan_makanan WHERE regpid = '$regpid'";
	    if($_SESSION['asuhan_gizi_sess'][$regpid]['add_makan']) {
		$sqlm = '';
		foreach($_SESSION['asuhan_gizi_sess'][$regpid]['add_makan'] as $k => $v) {
			$sqlm .= " select '{$_SESSION['asuhan_gizi_sess'][$regpid]['tgl'][$k]}' as tanggal, 
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['waktu'][$k]}' as waktu,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['mp'][$k]}' as mp,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['daging_telur'][$k]}' as daging_telur,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['ayam_ikan'][$k]}' as ayam_ikan,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['ln'][$k]}' as ln,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['sayur'][$k]}' as sayur,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['buah'][$k]}' as buah,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['dm'][$k]}' as dm,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['biasa'][$k]}' as biasa,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['snack'][$k]}' as snack,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['kalori'][$k]}' as jumlah_kalori,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['masalah'][$k]}' as identifikasi_masalah,
				'{$_SESSION['asuhan_gizi_sess'][$regpid]['tindak_lanjut'][$k]}' as tindak_lanjut union all";
	    	}
	    }
	    $sqlm = trim($sqlm,'union all');
	    $rsm = $base->dbQuery($sqlm);
	    if ($rsm->EOF) {
			$tpl->assign('row', '');
		}
	    $no=0;
		while (!$rsm->EOF) {
			$rs_waktu = $base->dbquery("select 'Pagi', 1 union all select 'Siang', 2 UNION ALL select 'Malam', 3");			
			$tpl->assignDynamic('row', array(
				'VNO' => $no,
				'VAMID' => $rsm->fields['amid'],
				'VTGL' => date('d-m-Y', strtotime($rsm->fields['tanggal'])),
				'COMBOWAKTU' => $rs_waktu->getMenu2('waktu['.$no.']', $rsm->fields['waktu'],false,false,0,'id="waktu'.$no.'" onchange="save_asuhan_gizi_session()"'),
				'VWAKTU' => $rsm->fields['waktu'],
				'VWAKTU1' => ($rsm->fields['waktu'] == 1) ? "Pagi": "",
				'VWAKTU2' => ($rsm->fields['waktu'] == 2) ? "Siang": "",
				'VWAKTU3' => ($rsm->fields['waktu'] == 3) ? "Malam": "",
				'VMP' => $rsm->fields['mp'],
				'VDAGING_TELUR' => $rsm->fields['daging_telur'],
				'VAYAM_IKAN' => $rsm->fields['ayam_ikan'],
				'VLN' => $rsm->fields['ln'],
				'VSAYUR' => $rsm->fields['sayur'],
				'VBUAH' => $rsm->fields['buah'],
				'VDM' => $rsm->fields['dm'],
				'VBIASA' => $rsm->fields['biasa'],
				'VSNACK' => $rsm->fields['snack'],
				'VKALORI' => $rsm->fields['jumlah_kalori'],
				'VMASALAH' => $rsm->fields['identifikasi_masalah'],
				'VTINDAK_LANJUT' => $rsm->fields['tindak_lanjut'],
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rsm->moveNext();
		}

	    $tpl->assign(array(
	    	'VNOW' => date('d-m-Y'),
	    	'CBWAKTU' => $cbwaktu,
	    ));
	    
	    $this->tpl = $tpl;
  	}/*}}}*/


  	function sub_asuhan_gizi_add($base){
  		// $base->db->debug = true;
  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';

		$data['bb'] = $this->get_var('bb');
		$data['tb'] = $this->get_var('tb');
		$data['lila'] = $this->get_var('lila');
		$data['imt'] = $this->get_var('imt');
		$data['dbw'] = $this->get_var('dbw');
		$data['bbi'] = $this->get_var('bbi');
		$data['anthropometri'] = $this->get_var('anthropometri');
		$data['biokimia'] = $this->get_var('biokimia');
		$data['klinis_fisik'] = $this->get_var('klinis_fisik');
		$data['riwayat_gizi'] = $this->get_var('riwayat_gizi');
		$data['riwayat_personal'] = $this->get_var('riwayat_personal');
		$data['diagnosis_gizi'] = $this->get_var('diagnosis_gizi');
		$data['tujuan'] = $this->get_var('tujuan');
		$data['jenis_diet'] = $this->get_var('jenis_diet');
		$data['bentuk_makanan'] = $this->get_var('bentuk_makanan');
		$data['frekuensi'] = $this->get_var('frekuensi');
		$data['rute_pemberian'] = $this->get_var('rute_pemberian');
		$data['kebutuhan_gizi'] = $this->get_var('kebutuhan_gizi');
		$data['energi'] = $this->get_var('energi');
		$data['protein'] = $this->get_var('protein');
		$data['lemak'] = $this->get_var('lemak');
		$data['karbohidrat'] = $this->get_var('karbohidrat');
		$data['edukasi_awal'] = $this->get_var('edukasi_awal');
		$data['kesimpulan'] = $this->get_var('kesimpulan');
		$data['val'] = $this->get_var('diag');
		$data['nurse'] = $this->get_var('nurse');
		$data['bb1'] = $this->get_var('bb1');
		$data['tb1'] = $this->get_var('tb1');
		$data['lila1'] = $this->get_var('lila1');
		$data['imt1'] = $this->get_var('imt1');
		$data['anthropometri1'] = $this->get_var('anthropometri1');
		$data['biokimia1'] = $this->get_var('biokimia1');
		$data['klinis_fisik1'] = $this->get_var('klinis_fisik1');


  		if($mode == 'edit')
		{
			$sql = "SELECT * FROM gizi_asuhan_gizi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM gizi_asuhan_gizi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		$data2=array();
		$add_makanan = $this->get_var('add_makan', array());
		if (count($add_makanan)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl = $this->get_var('tgl', array());
			$waktu = $this->get_var('waktu', array());
			$mp = $this->get_var('mp', array());
			$daging_telur = $this->get_var('daging_telur', array());
			$ayam_ikan = $this->get_var('ayam_ikan', array());
			$ln = $this->get_var('ln', array());
			$sayur = $this->get_var('sayur', array());
			$buah = $this->get_var('buah', array());
			$dm = $this->get_var('dm', array());
			$biasa = $this->get_var('biasa', array());
			$snack = $this->get_var('snack', array());
			$kalori = $this->get_var('kalori', array());
			$masalah = $this->get_var('masalah', array());
			$tindak_lanjut = $this->get_var('tindak_lanjut', array());

			$sql ="delete FROM gizi_asuhan_gizi_asupan_makanan WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_makanan as $row => $val) {
				$data2['regpid'] = $regpid;
				$data2['pid'] = $pid;
				$data2['create_time'] = 'now()';
				$data2['modify_time'] = 'now()';
				$data2['modify_id'] = $_SESSION['userdata']->pid;
				$data2['create_id'] = $_SESSION['userdata']->pid;
				$data2['tanggal'] = $tgl[$x];
				$data2['waktu'] = $waktu[$x];
				$data2['mp'] = $mp[$x];
				$data2['daging_telur'] = $daging_telur[$x];
				$data2['ayam_ikan'] = $ayam_ikan[$x];
				$data2['ln'] = $ln[$x];
				$data2['sayur'] = $sayur[$x];
				$data2['buah'] = $buah[$x];
				$data2['dm'] = $dm[$x];
				$data2['biasa'] = $biasa[$x];
				$data2['snack'] = $snack[$x];
				$data2['jumlah_kalori'] = $kalori[$x];
				$data2['identifikasi_masalah'] = $masalah[$x];
				$data2['tindak_lanjut'] = $tindak_lanjut[$x];

				$sql ="SELECT * FROM gizi_asuhan_gizi_asupan_makanan WHERE 1=2";
				$rs = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSQL($rs, $data2);
				$ok = $base->dbQuery($sqli);
				$x++;
			}
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		unset($_SESSION['asuhan_gizi_sess']);

		die("<script>window.location.replace('?mod=ranap_pengkajian_gizi&cmd=asuhan_gizi&page=asuhan_gizi&regpid=".$regpid."&pid=".$pid."');</script>");
  	}


  	function sub_permintaan_konseling_gizi($base)/*{{{*/
  	{
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_konseling_gizi_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_konseling_gizi_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Konseling_Gizi.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_konseling_gizi.html');
  		}

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    $user = $_SESSION['userdata']->pid;
	    $d = new dateparse;
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql = "SELECT * FROM gizi_asuhan_gizi WHERE regpid = '$regpid' AND pid = '$pid'";
	    $rs = $base->dbQuery($sql);

	    $sql1 = "SELECT * FROM gizi_konseling_gizi WHERE regpid = '$regpid' AND pid = '$pid'";
	    $rs1 = $base->dbQuery($sql1);

	    if($_SESSION['konseling_gizi_sess'][$regpid]) {
		$rs1->fields = $_SESSION['konseling_gizi_sess'][$regpid];
		$rs1->fields['mohon_dilakukan1'] = $_SESSION['konseling_gizi_sess'][$regpid]['analisis'];
		$rs1->fields['mohon_dilakukan2'] = $_SESSION['konseling_gizi_sess'][$regpid]['konseling_gizii'];
	    }
	    
	    if ($rs1->EOF) {
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
			));
		}

		$sql2 = "SELECT 
			(CASE WHEN a.sex='m' THEN 'Pria' ELSE 'Wanita' END) as kelamin,
            a.date_birth, age(a.date_birth) as usia,
            (case when b.current_dept_nr = 26 then 'ODC'
									 else d.class_name
									 end) as class_name,
            (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE a.name_real END) as name_real,
            a.title,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
			(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
            (CASE WHEN b.ifirm_id IS NULL THEN 'Pasien Umum' ELSE 'Pasien Penjamin' END) as tipe_pasien,
			(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
			(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
			(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
			(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
			c.name_formal,c.dept_location,b.current_dept_nr,
			(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
			(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
			,vip_position, b.no_urut, b.reg_date
								FROM person a,regpatient b, department c, hotel_class d
								WHERE 
			b.regpid='{$regpid}' AND
			b.parent_regpid IS NULL AND
			a.pid=b.pid AND
			b.current_dept_nr = c.did
					";
		$rs2 = $base->dbquery($sql2);

		$id_poli = $rs2->fields['current_dept_nr'];
            if($id_poli==5)
            {
                $ruangx = "SELECT a.class_name, b.room_prefix, c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid";
                $rsruang = $base->dbquery($ruangx);
                $ruang = $rsruang->fields['room_prefix'];
                $kelas = $rsruang->fields['class_name'];
            }else{
                $ruang = $base->dbGetone("SELECT a.name_formal FROM department a INNER JOIN regpatient b ON a.did = '$id_poli' WHERE b.regpid = '{$regpid}' ");
            }

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sqld = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' ";	
		$rsd = $base->dbquery($sqld);
		$dokter = $rs1->fields['doctor'] == '' ? $rsd->getMenu2('doctor', $user, true, false, 0, 'class="textbox"') : $rsd->getMenu2('doctor', $rs1->fields['doctor'], true, false, 0, 'class="textbox" onchange="save_konseling_gizi_session()"');

		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";
		$rsp = $base->dbquery($sqlp);
		$nurse = $rs1->fields['nurse'] == '' ? $rsp->getMenu2('nurse', $user, true, false, 0, 'class="textbox"') : $rsp->getMenu2('nurse', $rs1->fields['nurse'], true, false, 0, 'class="textbox" onchange="save_konseling_gizi_session()"');

		if (!$rs1->fields) {
			$tpl->assign(array(
				'BB'							=> $rs->fields['bb'],
				'TB'							=> $rs->fields['tb'],
				'BB1'							=> $rs->fields['bb'],
				'TB1'							=> $rs->fields['tb'],
				'LILA'							=> $rs->fields['lila'],
				'IMT'							=> $rs->fields['imt'],
				'PERUBAHAN_BB'					=> $rs->fields['perubahan_bb'],
				'DOKTER'						=> $rs2->fields['dokter'],
				'ANTHROPOMETRI'					=> $rs->fields['anthropometri'],
				'BRANTHROPOMETRI'					=> nl2br($rs->fields['anthropometri']),
				'BIOKIMIA'						=> $rs->fields['biokimia'],
				'BRBIOKIMIA'						=> nl2br($rs->fields['biokimia']),
				'KLINIS_FISIK'					=> $rs->fields['klinis_fisik'],
				'BRKLINIS_FISIK'					=> nl2br($rs->fields['klinis_fisik']),
				'RIWAYAT_GIZI'					=> $rs->fields['riwayat_gizi'],
				'BRRIWAYAT_GIZI'					=> nl2br($rs->fields['riwayat_gizi']),
				'RIWAYAT_PERSONAL'				=> $rs->fields['riwayat_personal'],
				'BRRIWAYAT_PERSONAL'				=> nl2br($rs->fields['riwayat_personal']),
				'DIAGNOSIS_GIZI'				=> $rs->fields['diagnosis_gizi'],
				'BRDIAGNOSIS_GIZI'				=> nl2br($rs->fields['diagnosis_gizi']),
				'TUJUAN'						=> $rs->fields['tujuan'],
				'BRTUJUAN'						=> nl2br($rs->fields['tujuan']),
				'JENIS_DIET'					=> $rs->fields['jenis_diet'],
				'BENTUK_MAKANAN'				=> $rs->fields['bentuk_makanan'],
				'FREKUENSI'						=> $rs->fields['frekuensi'],
				'RUTE_PEMBERIAN'				=> $rs->fields['rute_pemberian'],
				'KEBUTUHAN_GIZI'				=> $rs->fields['kebutuhan_gizi'],
				'ENERGI'						=> $rs->fields['energi'],
				'PROTEIN'						=> $rs->fields['protein'],
				'LEMAK'							=> $rs->fields['lemak'],
				'KARBOHIDRAT'					=> $rs->fields['karbohidrat'],
			));
		}else{
			$rs1->fields['doctor'] = $rs1->fields['doctor'] ? $rs1->fields['doctor'] : -9999;			
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs1->fields['doctor']."";
			$rq = $base->dbQuery($sq);

			$rs1->fields['nurse'] = $rs1->fields['nurse'] ? $rs1->fields['nurse'] : -9999;
			$sqlpp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs1->fields['nurse']."";
			$rspp = $base->dbquery($sqlpp);

			$tpl->assign(array(
				'DOKTERNYA' => $rq->fields['name_real'],
				'PERAWATNYA' => $rspp->fields['name_real'],
				'BB'							=> $rs1->fields['bb'],
				'TB'							=> $rs1->fields['tb'],
				'BB1'							=> $rs1->fields['bb_awal'],
				'TB1'							=> $rs1->fields['tb_awal'],
				'LILA'							=> $rs1->fields['lila'],
				'IMT'							=> $rs1->fields['imt'],
				'PERUBAHAN_BB'					=> $rs1->fields['perubahan_bb'],
				'ANTHROPOMETRI'					=> $rs1->fields['anthropometri'],
				'BRANTHROPOMETRI'					=> nl2br($rs1->fields['anthropometri']),
				'BIOKIMIA'						=> $rs1->fields['biokimia'],
				'BRBIOKIMIA'						=> nl2br($rs1->fields['biokimia']),
				'KLINIS_FISIK'					=> $rs1->fields['klinis_fisik'],
				'BRKLINIS_FISIK'					=> nl2br($rs1->fields['klinis_fisik']),
				'RIWAYAT_GIZI'					=> $rs1->fields['riwayat_gizi'],
				'BRRIWAYAT_GIZI'					=> nl2br($rs1->fields['riwayat_gizi']),
				'RIWAYAT_PERSONAL'				=> $rs1->fields['riwayat_personal'],
				'BRRIWAYAT_PERSONAL'				=> nl2br($rs1->fields['riwayat_personal']),
				'DIAGNOSIS_GIZI'				=> $rs1->fields['diagnosis_gizi'],
				'BRDIAGNOSIS_GIZI'				=> nl2br($rs1->fields['diagnosis_gizi']),
				'TUJUAN'						=> $rs1->fields['tujuan'],
				'BRTUJUAN'						=> nl2br($rs1->fields['tujuan']),
				'JENIS_DIET'					=> $rs1->fields['jenis_diet'],
				'BENTUK_MAKANAN'				=> $rs1->fields['bentuk_makanan'],
				'FREKUENSI'						=> $rs1->fields['frekuensi'],
				'RUTE_PEMBERIAN'				=> $rs1->fields['rute_pemberian'],
				'KEBUTUHAN_GIZI'				=> $rs1->fields['kebutuhan_gizi'],
				'ENERGI'						=> $rs1->fields['energi'],
				'PROTEIN'						=> $rs1->fields['protein'],
				'LEMAK'							=> $rs1->fields['lemak'],
				'KARBOHIDRAT'					=> $rs1->fields['karbohidrat'],
			));
		}

		$tpl->assign(array(
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'JK'		 					=> $rs2->fields['kelamin'],
			'RUANG'		 					=> $ruang,
			'KELAS'		 					=> $kelas,
			'TGL_MASUK'		 				=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM'			 				=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'TNOW'							=> date('d-m-Y'),
			'JNOW'							=> date('H:i'),
			'MD1'							=> ($rs1->fields['mohon_dilakukan1'] == 't') ? "checked=checked" : "",
			'MD2'							=> ($rs1->fields['mohon_dilakukan2'] == 't') ? "checked=checked" : "",
			'pemeriksaan_klinik'			=> $rs1->fields['hasil_pemeriksaan_klinik'],
			'brpemeriksaan_klinik'			=> nl2br($rs1->fields['hasil_pemeriksaan_klinik']),
			'diagnosis_medis' 				=> $rs1->fields['diagnosis_medis'],
			'brdiagnosis_medis' 			=> nl2br($rs1->fields['diagnosis_medis']),
			'pengobatan_penting' 			=> $rs1->fields['pengobatan_penting'],
			'brpengobatan_penting' 			=> nl2br($rs1->fields['pengobatan_penting']),
			'diet_yg_dianjurkan' 			=> $rs1->fields['diet_yg_dianjurkan'],
			'brdiet_yg_dianjurkan' 			=> nl2br($rs1->fields['diet_yg_dianjurkan']),
			'brkonseling_gizi' 				=> nl2br($rs1->fields['konseling_gizi']),
			'konseling_gizi' 				=> $rs1->fields['konseling_gizi'],
			'rencana_monitoring' 			=> $rs1->fields['rencana_monitoring'],
			'brrencana_monitoring' 			=> nl2br($rs1->fields['rencana_monitoring']),
			'VMD1' 							=> ($rs1->fields['mohon_dilakukan1'] == 't') ? "&radic; Analisis asupan makanan" : "",
			'VMD2' 							=> ($rs1->fields['mohon_dilakukan2'] == 't') ? "&radic; Konseling gizi" : "",
			'doctor' 						=> $dokter,
			'nurse' 						=> $nurse,
			'VAL'							=> $rs->fields['val'],
			'DOKTER'						=> $rs2->fields['dokter'],
		));
	    
	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_konseling_gizi_add($base){
  		// $base->db->debug = true;
  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();


		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';

		$data['mohon_dilakukan1'] = $this->get_var('analisis');
		$data['mohon_dilakukan2'] = $this->get_var('konseling_gizii');
		$data['hasil_pemeriksaan_klinik'] = $this->get_var('pemeriksaan_klinik');
		$data['diagnosis_medis'] = $this->get_var('diagnosis_medis');
		$data['pengobatan_penting'] = $this->get_var('pengobatan_penting');
		$data['diet_yg_dianjurkan'] = $this->get_var('diet_yg_dianjurkan');
		$data['konseling_gizi'] = $this->get_var('konseling_gizi');
		$data['rencana_monitoring'] = $this->get_var('rencana_monitoring');
		$data['doctor'] = $this->get_var('doctor');
		$data['nurse'] = $this->get_var('nurse');
		$data['anthropometri'] = $this->get_var('anthropometri');
		$data['bb'] = $this->get_var('bb');
		$data['tb'] = $this->get_var('tb');
		$data['imt'] = $this->get_var('imt');
		$data['lila'] = $this->get_var('lila');
		$data['perubahan_bb'] = $this->get_var('perubahan_bb');
		$data['biokimia'] = $this->get_var('biokimia');
		$data['klinis_fisik'] = $this->get_var('klinis_fisik');
		$data['riwayat_gizi'] = $this->get_var('riwayat_gizi');
		$data['riwayat_personal'] = $this->get_var('riwayat_personal');
		$data['diagnosis_gizi'] = $this->get_var('diagnosis_gizi');
		$data['tujuan'] = $this->get_var('tujuan');
		$data['jenis_diet'] = $this->get_var('jenis_diet');
		$data['bentuk_makanan'] = $this->get_var('bentuk_makanan');
		$data['frekuensi'] = $this->get_var('frekuensi');
		$data['rute_pemberian'] = $this->get_var('rute_pemberian');
		$data['kebutuhan_gizi'] = $this->get_var('kebutuhan_gizi');
		$data['energi'] = $this->get_var('energi');
		$data['protein'] = $this->get_var('protein');
		$data['lemak'] = $this->get_var('lemak');
		$data['karbohidrat'] = $this->get_var('karbohidrat');
		$data['bb_awal'] = $this->get_var('bb_awal');
		$data['tb_awal'] = $this->get_var('tb_awal');

  		if($mode == 'edit')
		{
			$sql = "SELECT * FROM gizi_konseling_gizi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM gizi_konseling_gizi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		unset($_SESSION['asuhan_gizi_sess']);

		die("<script>window.location.replace('?mod=ranap_pengkajian_gizi&cmd=permintaan_konseling_gizi&page=permintaan_konseling_gizi&regpid=".$regpid."&pid=".$pid."');</script>");
  	}


  	function sub_recall($base)/*{{{*/
  	{	
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_recall_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_recall_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Form_Recall.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_recall.html');
  		}

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    $user = $_SESSION['userdata']->pid;
	    $d = new dateparse;
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql = "SELECT * FROM gizi_recall WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs  = $base->dbQuery($sql);
		if($_SESSION['recall_gizi_sess'][$regpid]) $rs->fields = $_SESSION['recall_gizi_sess'][$regpid];

		if ($rs->EOF) {
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',

			));
		}

		$sql2 = "SELECT 
			(CASE WHEN a.sex='m' THEN 'Pria' ELSE 'Wanita' END) as kelamin,
            a.date_birth, age(a.date_birth) as usia,
            (case when b.current_dept_nr = 26 then 'ODC'
									 else d.class_name
									 end) as class_name,
            (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE a.name_real END) as name_real,
            a.title,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
			(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
            (CASE WHEN b.ifirm_id IS NULL THEN 'Pasien Umum' ELSE 'Pasien Penjamin' END) as tipe_pasien,
			(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
			(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
			(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
			(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
			c.name_formal,c.dept_location,b.current_dept_nr,
			(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
			(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
			,vip_position, b.no_urut, b.reg_date
								FROM person a,regpatient b, department c, hotel_class d
								WHERE 
			b.regpid='{$regpid}' AND
			b.parent_regpid IS NULL AND
			a.pid=b.pid AND
			b.current_dept_nr = c.did
					";
		$rs2 = $base->dbquery($sql2);

		$id_poli = $rs2->fields['current_dept_nr'];
            if($id_poli==5)
            {
                $ruangx = "SELECT a.class_name, b.room_prefix, c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid";
                $rsruang = $base->dbquery($ruangx);
                $ruang = $rsruang->fields['room_prefix'];
                $kelas = $rsruang->fields['class_name'];
            }else{
                $ruang = $base->dbGetone("SELECT a.name_formal FROM department a INNER JOIN regpatient b ON a.did = '$id_poli' WHERE b.regpid = '{$regpid}' ");
            }

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";
		$rsp = $base->dbquery($sqlp);
		$nurse = $rs->fields['nurse'] == '' ? $rsp->getMenu2('nurse', $user, true, false, 0, 'class="textbox"') : $rsp->getMenu2('nurse', $rs->fields['nurse'], true, false, 0, 'class="textbox" onchange="save_recall_gizi_session()"');

		if ($rs->EOF) {
			$tpl->assign(array());
		}else{
			$sqlpp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs->fields['nurse']."";
			$rspp = $base->dbquery($sqlpp);

			$tpl->assign(array(
				'PERAWATNYA' => $rspp->fields['name_real'],
			));
		}

		$tpl->assign(array(
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'JK'		 					=> $rs2->fields['kelamin'],
			'RUANG'		 					=> $ruang,
			'KELAS'		 					=> $kelas,
			'TGL_MASUK'		 				=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM'			 				=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'MAKAN_PAGI'		 			=> $rs->fields['makan_pagi'],
			'MPGR'				 			=> $rs->fields['mpgr'],
			'MPURT'				 			=> $rs->fields['mpurt'],
			'SELINGAN_PAGI'		 			=> $rs->fields['selingan_pagi'],
			'SPGR'				 			=> $rs->fields['spgr'],
			'SPURT'				 			=> $rs->fields['spurt'],
			'MAKAN_SIANG'		 			=> $rs->fields['makan_siang'],
			'MSGR'				 			=> $rs->fields['msgr'],
			'MSURT'				 			=> $rs->fields['msurt'],
			'SELINGAN_SIANG'		 		=> $rs->fields['selingan_siang'],
			'SSGR'				 			=> $rs->fields['ssgr'],
			'SSURT'				 			=> $rs->fields['ssurt'],
			'MAKAN_MALAM'		 			=> $rs->fields['makan_malam'],
			'MMGR'				 			=> $rs->fields['mmgr'],
			'MMURT'				 			=> $rs->fields['mmurt'],
			'SELINGAN_MALAM'		 		=> $rs->fields['selingan_malam'],
			'SMGR'				 			=> $rs->fields['smgr'],
			'SMURT'				 			=> $rs->fields['smurt'],

			'BRMAKAN_PAGI'		 			=> nl2br($rs->fields['makan_pagi']),
			'BRMPGR'				 			=> nl2br($rs->fields['mpgr']),
			'BRMPURT'				 			=> nl2br($rs->fields['mpurt']),
			'BRSELINGAN_PAGI'		 			=> nl2br($rs->fields['selingan_pagi']),
			'BRSPGR'				 			=> nl2br($rs->fields['spgr']),
			'BRSPURT'				 			=> nl2br($rs->fields['spurt']),
			'BRMAKAN_SIANG'		 			=> nl2br($rs->fields['makan_siang']),
			'BRMSGR'				 			=> nl2br($rs->fields['msgr']),
			'BRMSURT'				 			=> nl2br($rs->fields['msurt']),
			'BRSELINGAN_SIANG'		 		=> nl2br($rs->fields['selingan_siang']),
			'BRSSGR'				 			=> nl2br($rs->fields['ssgr']),
			'BRSSURT'				 			=> nl2br($rs->fields['ssurt']),
			'BRMAKAN_MALAM'		 			=> nl2br($rs->fields['makan_malam']),
			'BRMMGR'				 			=> nl2br($rs->fields['mmgr']),
			'BRMMURT'				 			=> nl2br($rs->fields['mmurt']),
			'BRSELINGAN_MALAM'		 		=> nl2br($rs->fields['selingan_malam']),
			'BRSMGR'				 			=> nl2br($rs->fields['smgr']),
			'BRSMURT'				 			=> nl2br($rs->fields['smurt']),

			'RTKAL'				 			=> $rs->fields['rtkal'],
			'RTPROT'				 		=> $rs->fields['rtprot'],
			'RTLEMAK'				 		=> $rs->fields['rtlemak'],
			'RTCHO'				 			=> $rs->fields['rtcho'],
			'RTCA'				 			=> $rs->fields['rtca'],
			'RTFE'				 			=> $rs->fields['rtfe'],
			'RTVITA'			 			=> $rs->fields['rtvita'],
			'RTVITB1'				 		=> $rs->fields['rtvitb1'],
			'RTVITC'				 		=> $rs->fields['rtvitc'],
			'RDAKAL'				 		=> $rs->fields['rdakal'],
			'RDAPROT'						=> $rs->fields['rdaprot'],
			'RDALEMAK'			 			=> $rs->fields['rdalemak'],
			'RDACHO'				 		=> $rs->fields['rdacho'],
			'RDACA'				 			=> $rs->fields['rdaca'],
			'RDAFE'				 			=> $rs->fields['rdafe'],
			'RDAVITA'			 			=> $rs->fields['rdavita'],
			'RDAVITB1'			 			=> $rs->fields['rdavitb1'],
			'RDAVITC'						=> $rs->fields['rdavitc'],
			'SIKAP_PASIEN'					=> $rs->fields['sikap_pasien'],
			'ANJURAN_MEMPERBAIKI'			=> $rs->fields['anjuran_memperbaiki'],

			'BRSIKAP_PASIEN'				=> nl2br($rs->fields['sikap_pasien']),
			'BRANJURAN_MEMPERBAIKI'			=> nl2br($rs->fields['anjuran_memperbaiki']),

			'TGL'							=> date('d-m-Y'),
			'nurse'							=> $nurse,
		));
	    
	    $this->tpl = $tpl;
  	}/*}}}*/


  	function sub_recall_add($base){
  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';

		$data['makan_pagi'] = $this->get_var('makan_pagi');
		$data['mpgr'] = $this->get_var('gr1');
		$data['mpurt'] = $this->get_var('urt1');
		$data['selingan_pagi'] = $this->get_var('selingan_pagi');
		$data['spgr'] = $this->get_var('gr2');
		$data['spurt'] = $this->get_var('urt2');
		$data['makan_siang'] = $this->get_var('makan_siang');
		$data['msgr'] = $this->get_var('gr3');
		$data['msurt'] = $this->get_var('urt3');
		$data['selingan_siang'] = $this->get_var('selingan_siang');
		$data['ssgr'] = $this->get_var('gr4');
		$data['ssurt'] = $this->get_var('urt4');
		$data['makan_malam'] = $this->get_var('makan_malam');
		$data['mmgr'] = $this->get_var('gr5');
		$data['mmurt'] = $this->get_var('urt5');
		$data['selingan_malam'] = $this->get_var('selingan_malam');
		$data['smgr'] = $this->get_var('gr6');
		$data['smurt'] = $this->get_var('urt6');
		$data['rtkal'] = $this->get_var('rtkal');
		$data['rtprot'] = $this->get_var('rtprot');
		$data['rtlemak'] = $this->get_var('rtlemak');
		$data['rtcho'] = $this->get_var('rtcho');
		$data['rtca'] = $this->get_var('rtca');
		$data['rtfe'] = $this->get_var('rtfe');
		$data['rtvita'] = $this->get_var('rtvita');
		$data['rtvitb1'] = $this->get_var('rtvitb1');
		$data['rtvitc'] = $this->get_var('rtvitc');
		$data['rdakal'] = $this->get_var('rdakal');
		$data['rdaprot'] = $this->get_var('rdaprot');
		$data['rdalemak'] = $this->get_var('rdalemak');
		$data['rdacho'] = $this->get_var('rdacho');
		$data['rdaca'] = $this->get_var('rdaca');
		$data['rdafe'] = $this->get_var('rdafe');
		$data['rdavita'] = $this->get_var('rdavita');
		$data['rdavitb1'] = $this->get_var('rdavitb1');
		$data['rdavitc'] = $this->get_var('rdavitc');
		$data['sikap_pasien'] = $this->get_var('sikap_pasien');
		$data['anjuran_memperbaiki'] = $this->get_var('anjuran_memperbaiki');
		$data['nurse'] = $this->get_var('nurse');

  		if($mode == 'edit')
		{
			$sql = "SELECT * FROM gizi_recall WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM gizi_recall WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		unset($_SESSION['recall_gizi_sess']);

		die("<script>window.location.replace('?mod=ranap_pengkajian_gizi&cmd=recall&page=recall&regpid=".$regpid."&pid=".$pid."');</script>");
  	}


  	function sub_skrinning_must($base)/*{{{*/
  	{
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_skrinning_must_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_skrinning_must_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Skrinning_Must.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('ranap_pengkajian_gizi_skrinning_must.html');
  		}

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    $d = new dateparse;
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql = "SELECT * FROM gizi_skrinning_must WHERE regpid = '$regpid' AND pid = '$pid'";
		$rs  = $base->dbQuery($sql);
		if($_SESSION['skinning_must_gizi_sess'][$regpid]) $rs->fields = $_SESSION['skinning_must_gizi_sess'][$regpid];

		if ($rs->EOF) {
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
			));
		}else{
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',

			));
		}

		$sql2 = "SELECT 
			(CASE WHEN a.sex='m' THEN 'Pria' ELSE 'Wanita' END) as kelamin,
            a.date_birth, age(a.date_birth) as usia,
            (case when b.current_dept_nr = 26 then 'ODC'
									 else d.class_name
									 end) as class_name,
            (CASE WHEN b.pid=0 THEN b.nama_bebas ELSE a.name_real END) as name_real,
            a.title,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
			(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
            (CASE WHEN b.ifirm_id IS NULL THEN 'Pasien Umum' ELSE 'Pasien Penjamin' END) as tipe_pasien,
			(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
			(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
			(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
			(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
			(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
			c.name_formal,c.dept_location,b.current_dept_nr,
			(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
			(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
			,vip_position, b.no_urut, b.reg_date
								FROM person a,regpatient b, department c, hotel_class d
								WHERE 
			b.regpid='{$regpid}' AND
			b.parent_regpid IS NULL AND
			a.pid=b.pid AND
			b.current_dept_nr = c.did
					";
		$rs2 = $base->dbquery($sql2);

		$id_poli = $rs2->fields['current_dept_nr'];
            if($id_poli==5)
            {
                $ruangx = "SELECT a.class_name, b.room_prefix, c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid";
                $rsruang = $base->dbquery($ruangx);
                $ruang = $rsruang->fields['room_prefix'];
                $kelas = $rsruang->fields['class_name'];
            }else{
                $ruang = $base->dbGetone("SELECT a.name_formal FROM department a INNER JOIN regpatient b ON a.did = '$id_poli' WHERE b.regpid = '{$regpid}' ");
            }

		$usia=$rs2->fields['usia'];
		$usia=str_replace('years','tahun',$usia);
		$usia=str_replace('mons','bulan',$usia);
		$usia=str_replace('days','hari',$usia);

		$tpl->assign(array(
			'IMT1'							=> ($rs->fields['imt'] == '0') ? "checked=checked" : "",
			'IMT2'							=> ($rs->fields['imt'] == '1') ? "checked=checked" : "",
			'IMT3'							=> ($rs->fields['imt'] == '2') ? "checked=checked" : "",
			'PRESENTASE1'					=> ($rs->fields['presentase'] == '0') ? "checked=checked" : "",
			'PRESENTASE2'					=> ($rs->fields['presentase'] == '1') ? "checked=checked" : "",
			'PRESENTASE3'					=> ($rs->fields['presentase'] == '2') ? "checked=checked" : "",
			'PENYAKIT_BERAT'				=> ($rs->fields['penyakit_berat'] == 't') ? "checked=checked" : "",
			'TOTAL'							=> $rs->fields['total'],
			'NAMA_PASIEN' 					=> $rs2->fields['name_real'],
			'NORM' 							=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'      				=> $d->dbtstamp2string($rs2->fields['date_birth']),
			'JK'		 					=> $rs2->fields['kelamin'],
			'RUANG'		 					=> $ruang,
			'KELAS'		 					=> $kelas,
			'TGL_MASUK'		 				=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM'			 				=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'VIMT1'							=> ($rs->fields['imt'] == '0') ? "> 20 (> 30 obese)" : "",
			'VIMT2'							=> ($rs->fields['imt'] == '1') ? "18,5 - 20" : "",
			'VIMT3'							=> ($rs->fields['imt'] == '2') ? "< 18,5" : "",
			'VIMT'		 					=> $rs->fields['imt'],
			'VPRESENTASI1'					=> ($rs->fields['presentase'] == '0') ? "< 5 %" : "",
			'VPRESENTASI2'					=> ($rs->fields['presentase'] == '1') ? "5 - 10 %" : "",
			'VPRESENTASI3'					=> ($rs->fields['presentase'] == '2') ? "< 10 %" : "",
			'VPRESENTASI'		 			=> $rs->fields['presentase'],
			'VPENYAKIT_BERAT'				=> ($rs->fields['penyakit_berat'] == 't') ? "Pasien menderita penyakit berat dan atau tidak mendapatkan asupan makanan > 5 hari " : "",
			'VPENYAKIT_BERATT'				=> ($rs->fields['penyakit_berat'] == 't') ? "2 " : "",

		));
	    
	    $this->tpl = $tpl;
  	}/*}}}*/


  	function sub_skrinning_must_add($base){
  		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['modify_time'] = 'now()';
		$data['modify_date'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';
		$data['create_date'] = 'now()';

		$data['imt'] = $this->get_var('imt');
		$data['presentase'] = $this->get_var('presentase');
		$data['penyakit_berat'] = $this->get_var('penyakit_berat');
		$data['total'] = $this->get_var('total');

  		if($mode == 'edit')
		{
			$sql = "SELECT * FROM gizi_skrinning_must WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM gizi_skrinning_must WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		if ($base->db->debug || !$ok) {
			echo "<pre>";
			print_r($data);
			echo "</pre>";
			$base->db->rollBackTrans();
			die();
		}

		$base->db->commitTrans();

		unset($_SESSION['skinning_must_gizi_sess']);

		die("<script>window.location.replace('?mod=ranap_pengkajian_gizi&cmd=skrinning_must&page=skrinning_must&regpid=".$regpid."&pid=".$pid."');</script>");
  	}

  	function sub_hitung_energi ($base)
  	{
  		$tpl = $base->_get_tpl("hitung_energi.html");

  		$bb = $this->get_var('bb');
  		$tb = $this->get_var('tb');
  		$regpid = $this->get_var('regpid');
  		$sex = $base->dbGetOne("SELECT sex FROM person WHERE pid = (SELECT pid FROM regpatient WHERE regpid = $regpid)");
  		$age = $base->dbGetOne("SELECT AGE(date_birth) FROM person WHERE pid = (SELECT pid FROM regpatient WHERE regpid = $regpid)");
  		$usia = explode(" ", $age);
  		$fa = $this->get_var('fa');
  		$fs = $this->get_var('fs');
  		$perhitungan = $this->get_var('perhitungan');

  		if ($perhitungan == '1')
  		{
  			$ku = $this->get_var('ku');
  			if ($sex == 'f')
  			{
  				$bbi = (($tb / 100) ^ 2) * 21;
  				$eb = $bbi * 25;
  			}
  			elseif ($sex == 'm')
  			{
  				$bbi = (($tb / 100) ^ 2) * 22.5;
  				$eb = $bbi * 30;
  			}

  			$tee = round($eb + $fa + $fs - $ku);

  			$tpl->assign(array(
	  			'VSTATUS'	=> 'beres',
	  			'VHASIL'	=> $tee,
	  		));
  		}

  		if ($perhitungan == '2')
  		{
  			if ($usia[1] == 'mon' || $usia[1] == 'mons') $usia[0] = $usia[0] / 12;

  			if ($usia[1] == 'day' || $usia[1] == 'days')
  			{
  				if (date('Y') % 4 == 0) $usia[0] = $usia[0] / 366;
  				else $usia[0] = $usia[0] / 365;
  			}

  			if ($sex == 'f')
  				$bee = 655 + (9.6 * $bb) + (1.8 * $tb) - (4.7 * $usia[0]);
  			elseif ($sex == 'm')
  				$bee = 66 + (13.7 * $bb) + (5 * $tb) - (6.8 * $usia[0]);

  			$tee = round($bee * $fa * $fs);
  			$test = "tee = ".$tee.", bee = 655+".(9.6 * $bb)."+".(1.8 * $tb)."-".(4.7 * $usia[0]).", fa=$fa, fs=$fs";

  			$tpl->assign(array(
	  			'VSTATUS'	=> 'beres',
	  			'VHASIL'	=> $tee,
	  		));
  		}

  		if ($perhitungan == '3')
  		{
  			$weight = $bb;
  			if ($usia[1] == 'day' || $usia[1] == 'days')
  			{
  				if ($weight == "") $bbi =  4;
  				else
  				{
  					$kalender = CAL_GREGORIAN;
  					$bulan = date('m');
  					$tahun = date('y');
  					$jumhar = cal_days_in_month($kalender, $bulan, $tahun);
  					$bbi = (($weight * 1000) + (($usia[0] / $jumhar) * 600)) / 1000;
  				}
  			}
  			elseif (($usia[1] == 'mon' || $usia[1] == 'mons') || (($usia[1] == 'year') && ($usia[3] == 'day' || $usia[3] == 'days')))
  			{
  				if ($usia[1] == 'year') $usia[0] = 12;

  				if ($weight == "") $bbi = (1 / 2 * $usia[0]) + 4;
  				else
  				{
  					if ($usia[0] == 6)
  						$bbi = 2 * $weight;
  					elseif ($usia[0] == 12)
  						$bbi = 3 * $weight;
  					elseif ($usia[0] >= 1 AND $usia[0] < 6)
  						$bbi = (($weight * 1000) + ($usia[0] * 600)) / 1000;
  					elseif ($usia[0] > 6 AND $usia[0] < 12)
  						$bbi = (($weight * 1000) + ($usia[0] * 800) ) / 1000;
  				}
  			}
  			elseif ((($usia[1] == 'year' && ($usia[3] != 'day' || $usia[3] != 'days')) || $usia[1] == 'years'))
  				$bbi = (2 * $usia[0]) + 8;

  			if ($usia[1] == "day" || $usia[1] == "days") $akg = 91;
  			elseif ($usia[1] == "mon" || $usia[1] == "mons")
  			{
  				if ($usia[0] >= 1 && $usia[0] <= 6) $akg = 91;
  				elseif ($usia[0] >= 7 && $usia[0] <= 11) $akg = 80.5;
  			}
  			elseif ($usia[1] == "year" || $usia[1] == "years")
  			{
  				if ($usia[0] >= 1 && $usia[0] <= 3) $akg = 86.5;
  				elseif ($usia[0] >= 4 && $usia[0] <= 6) $akg = 84.2;
  				elseif ($usia[0] >= 7 && $usia[0] <= 9) $akg = 68.5;

  				if ($sex == 'm')
  				{
  					if ($usia[0] >= 10 && $usia[0] <= 12) $akg = 61.8;
  					elseif ($usia[0] >= 13 && $usia[0] <= 15) $akg = 53.8;
  					elseif ($usia[0] >= 16 && $usia[0] <= 18) $akg = 47.8;
  				}
  				elseif ($sex == 'f')
  				{
  					if ($usia[0] >= 10 && $usia[0] <= 12) $akg = 55.6;
  					elseif ($usia[0] >= 13 && $usia[0] <= 15) $akg = 46.2;
  					elseif ($usia[0] >= 16 && $usia[0] <= 18) $akg = 42.5;
  				}
  				elseif ($usia[0] > 18) $akg = 1;
  			}

  			$tee = round($bbi * $akg);

  			$tpl->assign(array(
	  			'VSTATUS'	=> 'beres',
	  			'VHASIL'	=> $tee,
	  		));
  		}

  		if ($tee != "")
  		{
  			$protein = round(($tee * 20 / 100) / 4);
  			$lemak = round(($tee * 15 / 100) / 9);
  			$karbohidrat = round(($tee * 65 / 100) / 4);
  		}

  		$tpl->assign(array(
  			'BB' 			=> $bb,
  			'TB' 			=> $tb,
  			'VREGPID' 		=> $regpid,
  			'KARBOHIDRAT'	=> $karbohidrat,
  			'LEMAK'   		=> $lemak,
  			'PROTEIN'   	=> $protein,
  		));

  		$this->tpl = $tpl;
  	}

	function sub_cek_jml_visit($base)/*{{{*/
  	{
  		$doctor_id = $this->get_var('doctor_id');
  		$tgl_visit = $this->get_var('tgl_visit');
  		$regpid = $this->get_var('regpid');
  		$hcid = $this->get_var('hcid');

  		$max_visit = $base->dbGetone("SELECT data FROM configs_rs where confname='visitee_max'");

  		$jml = $base->dbGetone("SELECT COUNT(*) AS jml
	     FROM bill_patient_row 
	     WHERE date(input_date)=date('".$tgl_visit."') AND bphid = 8 AND regpid=".$regpid." AND doctor_id='".$doctor_id."'");


  		$cek_is_icu = $base->dbGetone("SELECT b.is_icu FROM regpatient a, hotel_class b WHERE b.hcid=".$hcid." AND a.regpid=".$regpid." ");

  		$get_name = $base->dbGetone("SELECT get_name(".$doctor_id.")");
  		if($jml <> 0 AND ($jml+1) > $max_visit)
  		{
  			die(json_encode(array('type'=>'1','nama_doc'=>$get_name)));
  		}
  		else
  		{
  			die(json_encode(array('type'=>'0','nama_doc'=>$get_name)));
  		}
	  }/*}}}*/
	  
	function sub_save_monitoring_nyeri_v5($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$post = $_POST;

		if(!$regpid){
			die(json_encode(array(
				'error'	=> true,
				'msg'	=> $base->getlang('Registrasi Pasien Tidak Ditemukan')
			)));
		}

		if(!$pid){
			die(json_encode(array(
				'error'	=> true,
				'msg'	=> $base->getlang('Registrasi Pasien Tidak Ditemukan')
			)));
		}

		$rec['regpid'] 	= $regpid;
		$rec['pid']		= $pid;
		$rec['data']	= json_encode($post);

		$exist = $base->dbGetOne("SELECT 't' FROM pengkajian_ranap WHERE regpid = $regpid");

		if(!$exist) //  baru
		{
			$rec['create_id'] = $this->S['userdata']->pid;

			$rs = $base->dbQuery("SELECT * FROM pengkajian_ranap WHERE 1=-1");
			$sql = $base->db->GetInsertSql($rs,$rec);
		}else{
			$rec['modify_id'] = $this->S['userdata']->pid;
			$rec['modify_time'] = date('Y-m-d H:i:s');

			$rs = $base->dbQuery("SELECT * FROM pengkajian_ranap WHERE regpid=$regpid");
			$sql = $base->db->GetUpdateSql($rs,$rec);

		}

		$ok = $base->dbQuery($sql);

		if(!$ok)
		{
			die(json_encode(array(
				'error'	=> true,
				'msg'	=> $base->getlang('Terjadi Kesalahan, Cobalah Beberapa saat lagi')
			)));
		}else{
			die(json_encode(array(
				'error'	=> false
			)));
		}
	}

	function sub_print_monitoring_nyeri_v5($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		$alert = $base->getlang('Registrasi pasien tidak ditemukan');
		if(!$regpid || !$pid) die('<script>alert("'.$alert.'");window.close();</script>');

		$sql = "SELECT * FROM pengkajian_ranap WHERE regpid = $regpid";
		$rs  = $base->dbQuery($sql)->fields;

		$data = json_decode($rs['data'],true);

		$tpl = $base->_get_tpl('print_mny_v5.html');

		$tpl->defineDynamicBlock('tableRow');

		$this->info_rs($base, $tpl);

		if(!$rs){
			$tpl->assign('tableRow','<tr><td colspan="5" align="center">Tidak ada data.</td></tr>');
		}else{
			$row = count($data['tgl']);

			for($i=0;$i<$row;$i++)
			{
				if($data['petugas'][$i] !== '') $petugas = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$data['petugas'][$i]);
				$tpl->assignDynamic('tableRow',array(
					'VJAM'	=> $data['tgl'][$i],
					'VKELUHAN'	=> $data['keluhan'][$i],
					'VSKALA'	=> $data['skala'][$i],
					'VTINDAKAN'	=> $data['tindakan'][$i],
					'VPETUGAS'	=> $petugas,
				));
				$tpl->parseConcatDynamic('tableRow');
			}
		}



		$tpl->assign(array(
			'Title1'	=> $base->getlang('LOKASI NYERI'),
			'TglJam'	=> $base->getlang('Tgl/Jam'),
			'keluhan'	=> $base->getlang('Keluhan'),
			'SkalaNyeri'	=> $base->getlang('Skala Nyeri'),
			'Tindakan'	=> $base->getlang('Tindakan'),
			'Petugas'	=> $base->getlang('Petugas')
		));

		$this->tpl = $tpl;
	}/*}}}*/
}

?>
