<?php
/**
 * @author MegaLoman
 * created by developer <developer@yahoo.com> 29 Aug 2015 10:32 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
// loadClass('modules.person');

class Rajal_pengkajian extends Modules
{
	var $tpl = "";
	var $modname = "Rajal Pengkajian";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function rajal_pengkajian(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Rajal Pengkajian: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("rajal_pengkajian: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
        	$func = "sub_$submenu";
        	$this->$func($base);
        }
        else return $this->sub_view_flow($base);
  	}/*}}}*/

  	function sub_pengkajian_rawat_inap_perawat_asesmen_edukasi($base) /*{{{*/ {

		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_asesmen_edukasi.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		$sql = "select * from edukasi_pasien_terintegrasi where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		
		$tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
		
		if (!$rs->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'TGL EDU HAK'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_hak'])),
				'TGL EVAL HAK'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_hak'])),
				'TGL EDU PNYKT'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_penyakit'])),
				'TGL EVAL PNYKT'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_penyakit'])),
				'TGL EDU LYN'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_layanan'])),
				'TGL EVAL LYN'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_layanan'])),
				'TGL EDU NYERI'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_nyeri'])),
				'TGL EVAL NYERI'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_nyeri'])),
				'TGL EDU ORNTS'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_orientasi'])),
				'TGL EVAL ORNTS'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_orientasi'])),
				'TGL EDU PERALATAN'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_peralatan'])),
				'TGL EVAL PERALATAN'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_peralatan'])),
				'TGL EDU KSLMTN'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_keselamatan'])),
				'TGL EVAL KSLMTN'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_keselamatan'])),
				'TGL EDU TKN'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_teknik'])),
				'TGL EVAL TKN'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_teknik'])),
				'TGL EDU DIIT'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_diit'])),
				'TGL EVAL DIIT'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_diit'])),
				'TGL EDU OBAT'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_obat'])),
				'TGL EVAL OBAT'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_obat'])),
				'TGL EDU PONEK'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_ponek'])),
				'TGL EVAL PONEK'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_ponek'])),
				'TGL EDU BINA'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_bina'])),
				'TGL EVAL BINA'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_bina'])),
				'TGL EDU ADL'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_adl'])),
				'TGL EVAL ADL'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_adl'])),
				'TGL EDU MBL'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_mobilisasi'])),
				'TGL EVAL MBL'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_mobilisasi'])),
				'TGL EDU LAIN'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_lain'])),
				'TGL EVAL LAIN'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_lain'])),
				'TGL EDU 21'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_21'])),
				'TGL EVAL 21'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_21'])),
				'TGL EDU 22'	=> date('d-m-Y',strtotime($rs->fields['tgl_edu_22'])),
				'TGL EVAL 22'	=> date('d-m-Y',strtotime($rs->fields['tgl_eval_22'])),
				)
			);
		}else{
			$tpl->Assign(array(
				'vmode'					=> 'add',
				'TGL EDU HAK'	=> '',
				'TGL EDU PNYKT'	=> '',
				'TGL EVAL HAK'	=> '',
				'TGL EVAL PNYKT'	=> '',
				'TGL EDU DIIT'	=> '',
				'TGL EVAL DIIT'	=> '',
				)
			);
		}
		$tpl->assign(array(
			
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
			'NM EDKTR HAK'	=> $rs->fields['nama_edukator_hak'],
			'NM EDKTR PNYKT'	=> $rs->fields['nama_edukator_penyakit'],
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
			'ME_PNYKT_1'	=> ($rs->fields['me_hak']=='w') ? 'checked':'',
			'ME_PNYKT_2'	=> ($rs->fields['me_hak']=='c') ? 'checked':'',
			'ME_PNYKT_3'	=> ($rs->fields['me_hak']=='d') ? 'checked':'',
			'TPA_PNYKT_1'	=> ($rs->fields['tpa_hak']=='sm') ? 'checked':'',
			'TPA_PNYKT_2'	=> ($rs->fields['tpa_hak']=='eu') ? 'checked':'',
			'TPA_PNYKT_3'	=> ($rs->fields['tpa_hak']=='hb') ? 'checked':'',
			'EVAL_PNYKT_1'	=> ($rs->fields['evaluasi_hak']=='re') ? 'checked':'',
			'EVAL_PNYKT_2'	=> ($rs->fields['evaluasi_hak']=='rd') ? 'checked':'',
			'EVAL_PNYKT_3'	=> ($rs->fields['evaluasi_hak']=='sm') ? 'checked':'',
			
			'CHK_LYN'	=> ($rs->fields['layanan_farmasi']=='t') ? 'checked':'',
			'DRS LYN'	=> $rs->fields['durasi_layanan'],
			'NM SSR LYN'	=> $rs->fields['nama_sasaran_layanan'],
			'TTD SSR LYN'	=> $rs->fields['ttd_sasaran_layanan'],
			'NM EDKTR LYN'	=> $rs->fields['nama_edukator_layanan'],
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
			'NM EDKTR NYERI'	=> $rs->fields['nama_edukator_nyeri'],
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
			'NM EDKTR ORNTS'	=> $rs->fields['nama_edukator_orientasi'],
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
			'NM EDKTR PRLTN'	=> $rs->fields['nama_edukator_peralatan'],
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
			'DRS KSLMTN'	=> $rs->fields['durasi_keselamatan'],
			'NM SSR KSLMTN'	=> $rs->fields['nama_sasaran_keselamatan'],
			'TTD SSR KSLMTN'	=> $rs->fields['ttd_sasaran_keselamatan'],
			'NM EDKTR KSLMTN'	=> $rs->fields['nama_edukator_keselamatan'],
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
			'NM EDKTR TKN'	=> $rs->fields['nama_edukator_teknik'],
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
			'DRS DIIT'	=> $rs->fields['durasi_diit'],
			'NM SSR DIIT'	=> $rs->fields['nama_sasaran_diit'],
			'TTD SSR DIIT'	=> $rs->fields['ttd_sasaran_diit'],
			'NM EDKTR DIIT'	=> $rs->fields['nama_edukator_diit'],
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
			'NM EDKTR OBT'	=> $rs->fields['nama_edukator_obat'],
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
			'NM EDKTR PNK'	=> $rs->fields['nama_edukator_ponek'],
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
			'NM EDKTR BN'	=> $rs->fields['nama_edukator_bina'],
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
			'NM SSR ADL'	=> $rs->fields['nama_sasaran_adl'],
			'TTD SSR ADL'	=> $rs->fields['ttd_sasaran_adl'],
			'NM EDKTR ADL'	=> $rs->fields['nama_edukator_adl'],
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
			'NM SSR MBL'	=> $rs->fields['nama_sasaran_mobilisasi'],
			'TTD SSR MBL'	=> $rs->fields['ttd_sasaran_mobilisasi'],
			'NM EDKTR MBL'	=> $rs->fields['nama_edukator_mobilisasi'],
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
			
			'LAIN1'	=> $rs->fields['lain_lain_1'],
			'LAIN2'	=> $rs->fields['lain_lain_2'],
			'DRS LAIN'	=> $rs->fields['durasi_lain'],
			'NM SSR LAIN'	=> $rs->fields['nama_sasaran_lain'],
			'TTD SSR LAIN'	=> $rs->fields['ttd_sasaran_lain'],
			'NM EDKTR LAIN'	=> $rs->fields['nama_edukator_lain'],
			'TTD EDKTR LAIN'	=> $rs->fields['ttd_edukator_lain'],
			'SE_LAIN_1'	=> ($rs->fields['se_lain']=='l') ? 'checked':'',
			'SE_LAIN_2'	=> ($rs->fields['se_lain']=='a') ? 'checked':'',
			'ME_LAIN_1'	=> ($rs->fields['me_lain']=='w') ? 'checked':'',
			'ME_LAIN_2'	=> ($rs->fields['me_lain']=='c') ? 'checked':'',
			'ME_LAIN_3'	=> ($rs->fields['me_lain']=='d') ? 'checked':'',
			'TPA_LAIN_1'	=> ($rs->fields['tpa_lain']=='sm') ? 'checked':'',
			'TPA_LAIN_2'	=> ($rs->fields['tpa_lain']=='eu') ? 'checked':'',
			'TPA_LAIN_3'	=> ($rs->fields['tpa_lain']=='hb') ? 'checked':'',
			'EVAL_LAIN_1'	=> ($rs->fields['evaluasi_lain']=='re') ? 'checked':'',
			'EVAL_LAIN_2'	=> ($rs->fields['evaluasi_lain']=='rd') ? 'checked':'',
			'EVAL_LAIN_3'	=> ($rs->fields['evaluasi_lain']=='sm') ? 'checked':'',
			
			'TBH1'	=> $rs->fields['tambah_21'],
			'DRS 21'	=> $rs->fields['durasi_21'],
			'NM SSR 21'	=> $rs->fields['nama_sasaran_21'],
			'TTD SSR 21'	=> $rs->fields['ttd_sasaran_21'],
			'NM EDKTR 21'	=> $rs->fields['nama_edukator_21'],
			'TTD EDKTR 21'	=> $rs->fields['ttd_edukator_21'],
			'SE_21_1'	=> ($rs->fields['se_21']=='l') ? 'checked':'',
			'SE_21_2'	=> ($rs->fields['se_21']=='a') ? 'checked':'',
			'ME_21_1'	=> ($rs->fields['me_21']=='w') ? 'checked':'',
			'ME_21_2'	=> ($rs->fields['me_21']=='c') ? 'checked':'',
			'ME_21_3'	=> ($rs->fields['me_21']=='d') ? 'checked':'',
			'TPA_21_1'	=> ($rs->fields['tpa_21']=='sm') ? 'checked':'',
			'TPA_21_2'	=> ($rs->fields['tpa_21']=='eu') ? 'checked':'',
			'TPA_21_3'	=> ($rs->fields['tpa_21']=='hb') ? 'checked':'',
			'EVAL_21_1'	=> ($rs->fields['evaluasi_21']=='re') ? 'checked':'',
			'EVAL_21_2'	=> ($rs->fields['evaluasi_21']=='rd') ? 'checked':'',
			'EVAL_21_3'	=> ($rs->fields['evaluasi_21']=='sm') ? 'checked':'',
			
			'TBH2'	=> $rs->fields['tambah_22'],
			'DRS 22'	=> $rs->fields['durasi_22'],
			'NM SSR 22'	=> $rs->fields['nama_sasaran_22'],
			'TTD SSR 22'	=> $rs->fields['ttd_sasaran_22'],
			'NM EDKTR 22'	=> $rs->fields['nama_edukator_22'],
			'TTD EDKTR 22'	=> $rs->fields['ttd_edukator_22'],
			'SE_22_1'	=> ($rs->fields['se_22']=='l') ? 'checked':'',
			'SE_22_2'	=> ($rs->fields['se_22']=='a') ? 'checked':'',
			'ME_22_1'	=> ($rs->fields['me_22']=='w') ? 'checked':'',
			'ME_22_2'	=> ($rs->fields['me_22']=='c') ? 'checked':'',
			'ME_22_3'	=> ($rs->fields['me_22']=='d') ? 'checked':'',
			'TPA_22_1'	=> ($rs->fields['tpa_22']=='sm') ? 'checked':'',
			'TPA_22_2'	=> ($rs->fields['tpa_22']=='eu') ? 'checked':'',
			'TPA_22_3'	=> ($rs->fields['tpa_22']=='hb') ? 'checked':'',
			'EVAL_22_1'	=> ($rs->fields['evaluasi_22']=='re') ? 'checked':'',
			'EVAL_22_2'	=> ($rs->fields['evaluasi_22']=='rd') ? 'checked':'',
			'EVAL_22_3'	=> ($rs->fields['evaluasi_22']=='sm') ? 'checked':'',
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
		
		$data['lain_lain_1']=$this->get_var('lain_lain_1');
		$data['lain_lain_2']=$this->get_var('lain_lain_2');
		$data['tgl_edu_lain']=$this->get_var('tgl_edu_lain');
		$data['durasi_lain']=$this->get_var('durasi_lain');
		$data['nama_sasaran_lain']=$this->get_var('nama_sasaran_lain');
		$data['ttd_sasaran_lain']=$this->get_var('ttd_sasaran_lain');
		$data['tpa_lain']=$this->get_var('tpa_lain');
		$data['me_lain']=$this->get_var('me_lain');
		$data['se_lain']=$this->get_var('se_lain');
		$data['nama_edukator_lain']=$this->get_var('nama_edukator_lain');
		$data['ttd_edukator_lain']=$this->get_var('ttd_edukator_lain');
		$data['evaluasi_lain']=$this->get_var('evaluasi_lain');
		$data['tgl_eval_lain']=$this->get_var('tgl_eval_lain');
		
		$data['tambah_21']=$this->get_var('tambah_21');
		$data['tgl_edu_21']=$this->get_var('tgl_edu_21');
		$data['durasi_21']=$this->get_var('durasi_21');
		$data['nama_sasaran_21']=$this->get_var('nama_sasaran_21');
		$data['ttd_sasaran_21']=$this->get_var('ttd_sasaran_21');
		$data['tpa_21']=$this->get_var('tpa_21');
		$data['me_21']=$this->get_var('me_21');
		$data['se_21']=$this->get_var('se_21');
		$data['nama_edukator_21']=$this->get_var('nama_edukator_21');
		$data['ttd_edukator_21']=$this->get_var('ttd_edukator_21');
		$data['evaluasi_21']=$this->get_var('evaluasi_21');
		$data['tgl_eval_21']=$this->get_var('tgl_eval_21');
		
		$data['tambah_22']=$this->get_var('tambah_22');
		$data['tgl_edu_22']=$this->get_var('tgl_edu_22');
		$data['durasi_22']=$this->get_var('durasi_22');
		$data['nama_sasaran_22']=$this->get_var('nama_sasaran_22');
		$data['ttd_sasaran_22']=$this->get_var('ttd_sasaran_22');
		$data['tpa_22']=$this->get_var('tpa_22');
		$data['me_22']=$this->get_var('me_22');
		$data['se_22']=$this->get_var('se_22');
		$data['nama_edukator_22']=$this->get_var('nama_edukator_22');
		$data['ttd_edukator_22']=$this->get_var('ttd_edukator_22');
		$data['evaluasi_22']=$this->get_var('evaluasi_22');
		$data['tgl_eval_22']=$this->get_var('tgl_eval_22');
		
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
		
		die("<script language='javascript'>window.location.replace('?mod=ranap_pengkajian_perawat_asesmen_edukasi&pid=".$pid."&regpid=".$regpid."');</script>");
	}

	function sub_pengkajian_resiko_jatuh($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('rajal_pengkajian_resiko_jatuh.html');
		#echo $_SESSION['userdata']->is_perawat; 
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');
	    $default = $this->get_var('default');
		
		$sql = "select * from resiko_jatuh where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

		if($_SESSION['userdata']->is_perawat=='t' || $_SESSION['userdata']->pid=='1'){

			$akses_halaman = 't';

		}else{

			$akses_halaman = 'f';

		}
		if (!$rs->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'CHK_CB_1'	=> ($rs->fields['pengkajian_cara_berjalan']=='t') ? 'checked':'',
				'CHK_CB_2'	=> ($rs->fields['pengkajian_cara_berjalan']=='f') ? 'checked':'',
				'CHK_PENOPANG_1'	=> ($rs->fields['pengkajian_penopang']=='t') ? 'checked':'',
				'CHK_PENOPANG_2'	=> ($rs->fields['pengkajian_penopang']=='f') ? 'checked':'',
				'CHK_HASIL_1'	=> ($rs->fields['hasil']=='0') ? 'checked':'',
				'CHK_HASIL_2'	=> ($rs->fields['hasil']=='1') ? 'checked':'',
				'CHK_HASIL_3'	=> ($rs->fields['hasil']=='2') ? 'checked':'',
				)
			);
		}
		else
		{
			$tpl->Assign(array(
				'vmode'			=> 'add',
				'CHK_CB_1'	=> '',
				'CHK_CB_2'	=> '',
				'CHK_PENOPANG_1'	=> '',
				'CHK_PENOPANG_2'	=> '',
				'CHK_HASIL_1'	=> '',
				'CHK_HASIL_2'	=> '',
				'CHK_HASIL_3'	=> '',
				)
			);
		}
		
		$tpl->assign(array(
			
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
			'VAKSES' => $akses_halaman,
			
				));

	    $this->tpl = $tpl;

	}


  	function sub_rajal_pengkajian_menu($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('rajal_pengkajian_menu.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='dokter') $current_dokter='class="current"';
		if($page=='perawat_pengkajian') $current_perawat='class="current"';
	    if($page=='catatan_terintegrasi_pengkajian') $current_terintegrasi='class="current"';
	    if($page=='pengkajian_resiko_jatuh') $current_resikojatuh='class="current"';
	    if($page=='gizi') $current_gizi='class="current"';

		

	    $tpl->assign('CURRENT_DOKTER',$current_dokter);
		$tpl->assign('CURRENT_PERAWAT',$current_perawat);
		$tpl->assign('CURRENT_TERINTEGRASI',$current_terintegrasi);
		$tpl->assign('CURRENT_RESEP',$current_resep);
		$tpl->assign('CURRENT_RESIKOJATUH',$current_resikojatuh);
		$tpl->assign('CURRENT_GIZI',$current_gizi);

		

	    $tpl->assign(array(

	        'DOKTER'=> $base->getLang('Dokter'),
			'PERAWAT'=> $base->getLang('Perawat'),
			'CATATAN TERINTEGRASI'=> $base->getLang('Catatan Terintegrasi'),
			'RESEP ELEKTRONIK'=> $base->getLang('Resep Elektronik'),
			'PENGKAJIAN RESIKO JATUH'=> $base->getLang('Pengkajian Resiko Jatuh'),
			'PENGKAJIAN GIZI'=> $base->getLang('Pengkajian Gizi'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/
	
	function sub_rajal_menu_dokter($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('rajal_pengkajian_menu_dokter.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='soapdokter') $current_soap='class="current"';
		if($page=='pengkajianpasien') $current_pasien='class="current"';
		if($page=='resumerawatjalan') $current_resume='class="current"';

	    $tpl->assign('CURRENT_SOAP',$current_soap);
		$tpl->assign('CURRENT_PASIEN',$current_pasien);
		$tpl->assign('CURRENT_RESUME',$current_resume);

	    $tpl->assign(array(
	        'SOAP'=> $base->getLang('S.O.A.P Dokter'),
			'PENGKAJIAN_PASIEN'=> $base->getLang('Pengkajian Pasien'),
			'RESUME_RAWAT_JALAN'=> $base->getLang('Resume Rawat Jalan'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_rajal_menu_gizi($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('rajal_pengkajian_menu_gizi.html');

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

  	function sub_save_session_asuhan_gizi($base)
  	{
  		$data[$this->get_var('regpid')] = $this->P;

        $_SESSION['asuhan_gizi_sess'] = $data;
        $asuhan_gizi_sess = $_SESSION['asuhan_gizi_sess'][$this->get_var('regpid')];

        $msg = $this->_write_asuhan_gizi_file($base, serialize($asuhan_gizi_sess), $this->get_var('regpid'));
        //print_r($_SESSION['soap_sess']);
        exit;
  	}

  	function sub_asuhan_gizi($base)/*{{{*/
  	{
		//unset($_SESSION['asuhan_gizi_sess']);
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_asuhan_gizi_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_asuhan_gizi_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Asuhan_Gizi.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_asuhan_gizi.html');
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
                $ruangx = ucwords(strtolower($base->dbGetOne("SELECT a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid")));
                $ruang = "$ruangx";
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
			'KELAS'		 					=> $rs2->fields['class_name'],
			'TGL_MASUK'		 				=> date('d-m-Y', strtotime($rs2->fields['reg_date'])),
			'JAM'			 				=> date('H:i', strtotime($rs2->fields['reg_date'])),
			'BB'		=> $rs->fields['bb'],
			'TB'		=> $rs->fields['tb'],
			'LILA'		=> $rs->fields['lila'],
			'IMT'		=> $rs->fields['imt'],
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

		die("<script>window.location.replace('?mod=rajal_pengkajian_gizi&cmd=asuhan_gizi&page=asuhan_gizi&regpid=".$regpid."&pid=".$pid."');</script>");
  	}

	function sub_save_session_konseling_gizi($base)
        {
                $data[$this->get_var('regpid')] = $this->P;

        	$_SESSION['konseling_gizi_sess'] = $data;
        	$konseling_gizi_sess = $_SESSION['konseling_gizi_sess'][$this->get_var('regpid')];

        	$msg = $this->_write_konseling_gizi_file($base, serialize($konseling_gizi_sess), $this->get_var('regpid'));
        	//print_r($_SESSION['soap_sess']);
        	exit;
        }

  	function sub_permintaan_konseling_gizi($base)/*{{{*/
  	{
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_konseling_gizi_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_konseling_gizi_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Konseling_Gizi.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_konseling_gizi.html');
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
                $ruangx = ucwords(strtolower($base->dbGetOne("SELECT a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix  
                                 FROM regpatient r 
                                 INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                 INNER JOIN hotel_room b ON c.hrid = b.hrid
                                 INNER JOIN hotel_class a ON b.hcid = a.hcid
                                 WHERE r.regpid=$regpid")));
                $ruang = "$ruangx";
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
			'KELAS'		 					=> $rs2->fields['class_name'],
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

		die("<script>window.location.replace('?mod=rajal_pengkajian_gizi&cmd=permintaan_konseling_gizi&page=permintaan_konseling_gizi&regpid=".$regpid."&pid=".$pid."');</script>");
  	}

	function sub_save_session_recall_gizi($base)
        {
                $data[$this->get_var('regpid')] = $this->P;

                $_SESSION['recall_gizi_sess'] = $data;
                $recall_gizi_sess = $_SESSION['recall_gizi_sess'][$this->get_var('regpid')];

                $msg = $this->_write_recall_gizi_file($base, serialize($recall_gizi_sess), $this->get_var('regpid'));
                //print_r($_SESSION['soap_sess']);
                exit;
        }

  	function sub_recall($base)/*{{{*/
  	{	
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if($is_print == 't'){
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_recall_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_recall_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Form_Recall.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_recall.html');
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
                $ruangx = ucwords(strtolower($base->dbGetOne("SELECT a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid")));
                $ruang = "$ruangx";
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
			'KELAS'		 					=> $rs2->fields['class_name'],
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

		die("<script>window.location.replace('?mod=rajal_pengkajian_gizi&cmd=recall&page=recall&regpid=".$regpid."&pid=".$pid."');</script>");
  	}

	function sub_save_session_skinning_must_gizi($base)
        {
                $data[$this->get_var('regpid')] = $this->P;

                $_SESSION['skinning_must_gizi_sess'] = $data;
                $skinning_must_gizi_sess = $_SESSION['skinning_must_gizi_sess'][$this->get_var('regpid')];

                $msg = $this->_write_skinning_must_gizi_file($base, serialize($skinning_must_gizi_sess), $this->get_var('regpid'));
                //print_r($_SESSION['soap_sess']);
                exit;
        }

  	function sub_skrinning_must($base)/*{{{*/
  	{
  		// $base->db->debug = true;
  		$is_print = $this->get_var('is_print');
  		$is_excel = $this->get_var('is_excel');
  		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_skrinning_must_print.html');
  		}elseif ($is_excel == 't') {
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_skrinning_must_xls.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Skrinning_Must.'.xls);
  		}else{
  			$tpl = $base->_get_tpl('rajal_pengkajian_gizi_skrinning_must.html');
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
                $ruangx = ucwords(strtolower($base->dbGetOne("SELECT a.class_name||'/ '||b.room_prefix||'/ '||c.bed_prefix  
                                             FROM regpatient r 
                                             INNER JOIN hotel_bed c ON r.current_bed_nr = c.hbid
                                             INNER JOIN hotel_room b ON c.hrid = b.hrid
                                             INNER JOIN hotel_class a ON b.hcid = a.hcid
                                             WHERE r.regpid=$regpid")));
                $ruang = "$ruangx";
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
			'KELAS'		 					=> $rs2->fields['class_name'],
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

		die("<script>window.location.replace('?mod=rajal_pengkajian_gizi&cmd=skrinning_must&page=skrinning_must&regpid=".$regpid."&pid=".$pid."');</script>");
  	}


	function sub_pasien_pengkajian($base)/*{{{*/
	{
		//$base->db->debug = true;
		//$tpl = $base->_get_tpl('rajal_pengkajian_pasien.html');
		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $regpid = $this->get_var('regpid');
	    $pid = $this->get_var('pid');
	    $page = $this->get_var('page');
	    $default = $this->get_var('default');
	    $is_print = $this->get_var('print');

		if ($is_print != 't' )
			$tpl = $base->_get_tpl('rajal_pengkajian_pasien.html');
		else
			$tpl = $base->_get_tpl('rajal_pengkajian_pasien_print.html');
			
		$tpl->defineDynamicBlock('anak');
		
		$sql = "select * from pengkajian_pasien_rajal where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rsd = $base->dbquery($sqld);
		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";	
		$rsp = $base->dbquery($sqlp);
		$cb_doc = $rsd->getMenu2('dpjp', $rs->fields['dpjp'],false,false,0,'class="textbox" '.$readonly.'');
		$cb_per = $rsp->getMenu2('perawat', $rs->fields['perawat'],false,false,0,'class="textbox" '.$readonly.'');
		
		if (!$rs->EOF)
		{
		 $tpl->assign(array(
			'vmode'			=>'edit',
			'LSTDOKTER' => $cb_doc,
			'LSTPERAWAT' => $cb_per,
			'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
			'VREGPID'		=> $regpid,
			'VPID'			=> $pid,
			'CHK_INFO_1'	=> ($rs->fields['info_pasien']=='t') ? 'checked':'',
			'CHK_INFO_2'	=> ($rs->fields['info_pasien']=='f') ? 'checked':'',
			'NAMA INFO'	=> $rs->fields['nama_info'],
			'HUBUNGAN INFO'	=> $rs->fields['hubungan_info'],
			'KELUHAN UTAMA'	=> $rs->fields['keluhan_utama'],
			'RIWAYAT PENYAKIT'	=> $rs->fields['riwayat_penyakit'],
			'OBAT_KONSUMSI'	=> $rs->fields['obat_konsumsi'],
			'CHK_PSIKOLOG_1'	=> ($rs->fields['is_tenang']=='t') ? 'checked':'',
			'CHK_PSIKOLOG_2'	=> ($rs->fields['is_cemas']=='t') ? 'checked':'',
			'CHK_PSIKOLOG_3'	=> ($rs->fields['is_marah']=='t') ? 'checked':'',
			'CHK_PSIKOLOG_4'	=> ($rs->fields['is_takut']=='t') ? 'checked':'',
			'CHK_PSIKOLOG_5'	=> ($rs->fields['is_sedih']=='t') ? 'checked':'',
			'CHK_PSIKOLOG_6'	=> ($rs->fields['is_kbd']=='t') ? 'checked':'',
			'CHK_EDU'	=> ($rs->fields['is_edu']=='t') ? 'checked':'',
			'CHK_SP_1'	=> ($rs->fields['status_pernikahan']=='m') ? 'checked':'',
			'CHK_SP_2'	=> ($rs->fields['status_pernikahan']=='b') ? 'checked':'',
			'CHK_SP_3'	=> ($rs->fields['status_pernikahan']=='c') ? 'checked':'',
			'CHK_HP_1'	=> ($rs->fields['hubungan_pasien']=='b') ? 'checked':'',
			'CHK_HP_2'	=> ($rs->fields['hubungan_pasien']=='t') ? 'checked':'',
			'CHK_TT_1'	=> ($rs->fields['tempat_tinggal']=='s') ? 'checked':'',
			'CHK_TT_2'	=> ($rs->fields['tempat_tinggal']=='k') ? 'checked':'',
			'CHK_TT_3'	=> ($rs->fields['tempat_tinggal']=='l') ? 'checked':'',
			'CHK_PAS_1'	=> ($rs->fields['edu_diberikan']=='p') ? 'checked':'',
			'CHK_KEL_2'	=> ($rs->fields['edu_diberikan']=='k') ? 'checked':'',
			'keterangan tinggal'	=> $rs->fields['ket_tempat_tinggal'],
			'pekerjaan'	=> $rs->fields['pekerjaan'],
			'hasil pemeriksaan'	=> $rs->fields['hasil_pemeriksaan'],
			'anak ke'	=> $rs->fields['anak_ke'],
			'jumlah anak'	=> $rs->fields['jumlah_anak'],
			'tempat lahir'	=> $rs->fields['tempat_lahir'],
			'ditolong'	=> $rs->fields['ditolong_oleh'],
			'nama_edu'	=> $rs->fields['edu_nama'],
			'hubungan_edu'	=> $rs->fields['edu_hubungan'],
			'edu_alasan'	=> $rs->fields['alasan_edu'],
			'ttd_edu'	=> $rs->fields['edu_ttd'],
			'bb'	=> $rs->fields['berat_badan'],
			'tb'	=> $rs->fields['tinggi_badan'],
			'pos natal'	=> $rs->fields['pos_natal'],
			'vaksinasi'	=> $rs->fields['vaksinasi'],
			'lainnya'	=> $rs->fields['lainnya'],
			'hpht'	=> $rs->fields['hpht'],
			'hpl'	=> $rs->fields['hpl'],
			'kontrol anc'	=> $rs->fields['kontrol_anc'],
			'CHK_KU_1'	=> ($rs->fields['keadaan_umum']=='b') ? 'checked':'',
			'CHK_KU_2'	=> ($rs->fields['keadaan_umum']=='l') ? 'checked':'',
			'CHK_KU_3'	=> ($rs->fields['keadaan_umum']=='k') ? 'checked':'',
			'CHK_KU_4'	=> ($rs->fields['keadaan_umum']=='p') ? 'checked':'',
			'ket keadaanumum'	=> $rs->fields['ket_keadaanumum'],
			'pemeriksaan fisik'	=> $rs->fields['pemeriksaan_fisik'],
			'info tambahan'	=> $rs->fields['informasi_tambahan'],
			'diagnosa kerja'	=> $rs->fields['diagnosa_kerja'],
			'masalah medis'	=> $rs->fields['masalah_medis'],
			'intervensi awal'	=> $rs->fields['intervensi_awal'],
			'dpjp'	=> $rs->fields['dpjp'],
			'perawat'	=> $rs->fields['perawat'],
			'g'	=> $rs->fields['g'],
			'p'	=> $rs->fields['p'],
			'a'	=> $rs->fields['a'],
			)
		 );
		 $sql_anak = "SELECT * FROM catatan_khusus_kebidanan  WHERE regpid=" . $rs->fields['regpid'] . " ";
			$rs_anak = $base->dbQuery($sql_anak);
			if ($rs_anak->EOF) {
				$tpl->assign('anak', '');

			}
			$no = 0;
			while (!$rs_anak->EOF) {
				$no++;
				$tpl->assignDynamic('anak', array(
					'VANAK_NO' => $no,
					'VKEADAAN' => $rs_anak->fields['keadaan_persalinan'],
					'VSTATUS' => $rs_anak->fields['status'],
					'VUMUR' => $rs_anak->fields['umur'],
					'VPENOLONG' => $rs_anak->fields['penolong_persalinan'],
				));
			$tpl->parseConcatDynamic('anak');
			$rs_anak->moveNext();
			}
		}
		else
		{
			$tpl->Assign(array(
				'VANAK_NO' => $no,
				'VKEADAAN' => '',
				'VSTATUS' => '',
				'VUMUR' => '',
				'VPENOLONG' => '',
				'vmode'			=> 'add',
				'obat' => '',
				'VREGPID'		=> $regpid,
				'VPID'			=> $pid,
				'CHK_INFO_1'	=> '',
				'LSTDOKTER' => $cb_doc,
				'LSTPERAWAT' => $cb_per,
				'CHK_INFO_2'	=> '',
				'NAMA INFO'	=> '',
				'HUBUNGAN INFO'	=> '',
				'KELUHAN UTAMA'	=> '',
				'RIWAYAT PENYAKIT'	=> '',
				'OBAT_KONSUMSI'	=> '',
				'CHK_PSIKOLOG_1'	=> '',
				'CHK_PSIKOLOG_2'	=> '',
				'CHK_PSIKOLOG_3'	=> '',
				'CHK_PSIKOLOG_4'	=> '',
				'CHK_PSIKOLOG_5'	=> '',
				'CHK_PSIKOLOG_6'	=> '',
				'CHK_EDU'	=> '',
				'CHK_SP_1'	=> '',
				'CHK_SP_2'	=> '',
				'CHK_SP_3'	=> '',
				'CHK_HP_1'	=> '',
				'CHK_HP_2'	=> '',
				'CHK_TT_1'	=> '',
				'CHK_TT_2'	=> '',
				'CHK_TT_3'	=> '',
				'keterangan tinggal'	=> '',
				'pekerjaan'	=> '',
				'hasil pemeriksaan'	=> '',
				'anak ke'	=> '',
				'jumlah anak'	=> '',
				'tempat lahir'	=>'',
				'ditolong'	=> '',
				'nama_edu' =>'',
				'hubungan_edu' =>'',
				'edu_alasan' =>'',
				'ttd_edu' =>'',
				'bb'	=> '',
				'tb'	=> '',
				'pos natal'	=> '',
				'vaksinasi'	=> '',
				'lainnya'	=> '',
				'hpht'	=> '',
				'hpl'	=> '',
				'kontrol anc'	=> '',
				'CHK_KU_1'	=> '',
				'CHK_KU_2'	=> '',
				'CHK_KU_3'	=> '',
				'CHK_KU_4'	=> '',
				'ket keadaanumum'	=> '',
				'pemeriksaan fisik'	=> '',
				'info tambahan'	=> '',
				'diagnosa kerja'	=> '',
				'masalah medis'	=> '',
				'intervensi awal'	=> '',
				'dpjp'	=> '',
				'perawat'	=> '',
				'g'	=> '',
				'p'	=> '',
				'a'	=> '',
				)
			);
		}
		$tpl->assign(array(
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
			'VAKSES' => $akses_halaman,
			
		));
		
		 $this->tpl = $tpl;
	}

	function sub_rajal_pengkajian_pasien_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$info_pasien=$this->get_var('info');
		$nama_info=$this->get_var('nama');
		$hubungan_info=$this->get_var('hubungan');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		$keluhan_utama=$this->get_var('keluhan_utama');
		$riwayat_penyakit=$this->get_var('riwayat_penyakit');
		$is_tenang=$this->get_var('is_tenang');
		$obat_konsumsi=$this->get_var('obat_konsumsi');
		$is_cemas=$this->get_var('is_cemas');
		$is_marah=$this->get_var('is_marah');
		$is_takut=$this->get_var('is_takut');
		$is_sedih=$this->get_var('is_sedih');
		$is_kbd=$this->get_var('is_kbd');
		$is_edu=$this->get_var('is_edu');
		$status_pernikahan=$this->get_var('status_pernikahan');
		$hubungan_pasien=$this->get_var('hubungan_keluarga');
		$edu_diberikan=$this->get_var('edu_diberikan');
		$tempat_tinggal=$this->get_var('tempat_tinggal');
		$ket_tempat_tinggal=$this->get_var('ket_tempattinggal');
		$pekerjaan=$this->get_var('pekerjaan');
		$hasil_pemeriksaan=$this->get_var('hasil_pemeriksaan');
		$anak_ke=$this->get_var('anak_ke');
		$jumlah_anak=$this->get_var('jumlah_anak');
		$tempat_lahir=$this->get_var('tempat_lahir');
		$ditolong_oleh=$this->get_var('ditolong_oleh');
		$edu_nama=$this->get_var('edu_nama');
		$edu_hubungan=$this->get_var('edu_hubungan');
		$edu_alasan=$this->get_var('alasan_edu');
		$edu_ttd=$this->get_var('edu_ttd');
		$berat_badan=$this->get_var('berat_badan');
		$tinggi_badan=$this->get_var('tinggi_badan');
		$pos_natal=$this->get_var('pos_natal');
		$vaksinasi=$this->get_var('vaksinasi');
		$lainnya=$this->get_var('lainnya');
		$hpl=$this->get_var('hpl');
		$hpht=$this->get_var('hpht');
		$kontrol_anc=$this->get_var('kontrol_anc');
		$keadaan_umum=$this->get_var('keadaan_umum');
		$ket_keadaanumum=$this->get_var('ket_keadaanumum');
		$pemeriksaan_fisik=$this->get_var('pemeriksaan_fisik');
		$informasi_tambahan=$this->get_var('informasi_tambahan');
		$diagnosa_kerja=$this->get_var('diagnosa_kerja');
		$masalah_medis=$this->get_var('masalah_medis');
		$intervensi_awal=$this->get_var('intervensi_awal');
		$dpjp=$this->get_var('dpjp');
		$perawat=$this->get_var('perawat');
		$g=$this->get_var('g');
		$p=$this->get_var('p');
		$a=$this->get_var('a');
		
		$data=array();
		$data['regpid']=$regpid;
		$data['pid']=$pid;
		$data['create_time']='now()';
		$data['info_pasien']=$info_pasien;
		$data['nama_info']=$nama_info;
		$data['hubungan_info']=$hubungan_info;
		$data['keluhan_utama']=$keluhan_utama;
		$data['riwayat_penyakit']=$riwayat_penyakit;
		$data['obat_konsumsi']=$obat_konsumsi;
		$data['is_tenang']=$is_tenang;
		$data['is_cemas']=$is_cemas;
		$data['is_marah']=$is_marah;
		$data['is_takut']=$is_takut;
		$data['is_sedih']=$is_sedih;
		$data['is_kbd']=$is_kbd;
		$data['is_edu']=$is_edu;
		$data['status_pernikahan']=$status_pernikahan;
		$data['hubungan_pasien']=$hubungan_pasien;
		$data['edu_diberikan']=$edu_diberikan;
		$data['tempat_tinggal']=$tempat_tinggal;
		$data['ket_tempat_tinggal']=$ket_tempat_tinggal;
		$data['pekerjaan']=$pekerjaan;
		$data['hasil_pemeriksaan']=$hasil_pemeriksaan;
		$data['anak_ke']=$anak_ke;
		$data['jumlah_anak']=$jumlah_anak;
		$data['tempat_lahir']=$tempat_lahir;
		$data['ditolong_oleh']=$ditolong_oleh;
		$data['edu_nama']=$edu_nama;
		$data['edu_hubungan']=$edu_hubungan;
		$data['edu_ttd']=$edu_ttd;
		$data['alasan_edu']=$edu_alasan;
		$data['berat_badan']=$berat_badan;
		$data['tinggi_badan']=$tinggi_badan;
		$data['pos_natal']=$pos_natal;
		$data['vaksinasi']=$vaksinasi;
		$data['lainnya']=$lainnya;
		$data['hpht']=$hpht;
		$data['hpl']=$hpl;
		$data['kontrol_anc']=$kontrol_anc;
		$data['keadaan_umum']=$keadaan_umum;
		$data['ket_keadaanumum']=$ket_keadaanumum;
		$data['pemeriksaan_fisik']=$pemeriksaan_fisik;
		$data['informasi_tambahan']=$informasi_tambahan;
		$data['diagnosa_kerja']=$diagnosa_kerja;
		$data['masalah_medis']=$masalah_medis;
		$data['intervensi_awal']=$intervensi_awal;
		$data['dpjp']=$dpjp;
		$data['perawat']=$perawat;
		$data['g']=$g;
		$data['p']=$p;
		$data['a']=$a;
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM pengkajian_pasien_rajal WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM pengkajian_pasien_rajal WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		$anak=array();
		$add_anak = $this->get_var('add_anak', array());
		if (count($add_anak)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$keadaan = $this->get_var('keadaan', array());
			$status = $this->get_var('status', array());
			$umur = $this->get_var('umur', array());
			$penolong = $this->get_var('penolong_persalinan', array());
			$sql ="delete FROM catatan_khusus_kebidanan WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_anak as $row => $val) {
				$anak['regpid'] = $regpid;
				$anak['pid'] = $pid;
				$anak['keadaan_persalinan'] = $keadaan[$x];
				$anak['status'] = $status[$x];
				$anak['umur'] = $umur[$x];
				$anak['penolong_persalinan'] = $penolong[$x];
				$anak['create_time'] = 'now()';

					$sql ="SELECT * FROM catatan_khusus_kebidanan WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $anak);
					$ox = $base->dbQuery($sqli);
					$x++;
				
			}

		}
		
		die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian_dokter&cmd=pasien_pengkajian&page=pengkajianpasien&regpid=".$regpid."&pid=".$pid."');</script>");
	}

	function sub_hpht($base){ /*}}}*/

		$tgl_awal = $this->get_var('last_date');
		$js = $this->get_var('js');
		if ($tgl_awal=='') {
			die;
		}
		$tgl_semua = explode("-",$tgl_awal);

		$tgl = $tgl_semua[0];
		$bln = $tgl_semua[1];
		$thn = $tgl_semua[2];
		$tgl_awal = date('Y-m-d',strtotime($thn."-".$bln."-".$tgl));
		$tgl_awall = strtotime($tgl_awal);

		if($bln <= 03){
			
			$bln = date('m',strtotime ( '+9 month' , strtotime ( $thn."-".$bln."-".$tgl ) ));
			$tgl_baru = date('Y-m-d',strtotime ( '+7 day' , strtotime ( $thn."-".$bln."-".$tgl ) ));

		}else {
			$thn = $tgl_semua[2] + 1;
			$bln = date('m',strtotime ( '-3 month' , strtotime ( $thn."-".$bln."-".$tgl) ));
			$tgl_baru = date('Y-m-d',strtotime ( '+7 day' , strtotime ( $thn."-".$bln."-".$tgl ) ));

		}
		
		$detik = 24 * 3600;
		$tgl_sekarang = date('Y-m-d');
		$tgl_akhir = strtotime($tgl_sekarang);

		$minggu = 0;
		for ($i=$tgl_awall; $i < $tgl_akhir; $i += $detik)
		{	
			if (date('w', $i) == 0){

				$minggu++;
			}
		}
		$data = array();
		$data['tgl_baru'] = date('d-m-Y',strtotime($tgl_baru));
		$data['minggu'] = $minggu;

		if($js=='yes'){
			echo json_encode($data);
			//print_r($this->S);
			die;	  
		}else{
			return $data['minggu'];
		}

	}/*}}}*/

	function sub_dokter_pengkajian($base)/*{{{*/
	{
		 //$base->db->debug = true;
		$tpl = $base->_get_tpl('rajal_pengkajian_dokter_menu.html');
		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $regpid = $this->get_var('regpid');
	    $pid = $this->get_var('pid',$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=".$regpid));
	    $page = $this->get_var('page');
	    $default = $this->get_var('default');


	    if($this->is_orderable($base,$regpid)==false){
			$tpl->assign('TAMBAHAN',$this->error_message($base,6));
			$tpl->assign('VNONE','none');
	    }else{
			$tpl->assign('TAMBAHAN', '');
			$tpl->assign('VNONE','');
	    }
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($default=='pengkajian_anak') $current_dokter_pengkajian_anak='class="current"';
	    if($default=='pengkajian_dewasa') $current_dokter_pengkajian_dewasa='class="current"';
	    if($default=='pengkajian_kebidanan') $current_dokter_pengkajian_kebidanan='class="current"';
	

	    if($default=='pengkajian_anak') $this->sub_dokter_pengkajian_dewasa($base);

	    $tpl->assign('CURRENT_DOKTER_PENGKAJIAN_ANAK',$current_dokter_pengkajian_anak);
		$tpl->assign('CURRENT_DOKTER_PENGKAJIAN_DEWASA',$current_dokter_pengkajian_dewasa);
		$tpl->assign('CURRENT_DOKTER_PENGKAJIAN_KEBIDANAN',$current_dokter_pengkajian_kebidanan);

		$did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid);

		$disp_anak = '';
		$disp_dewasa = '';
		$disp_kebidanan = '';

		#Anak

		if($did == 99){

			$disp_anak = '';
			$disp_dewasa = 'none';
			$disp_kebidanan = 'none';

		}

		#Dewasa

		if(($did != 99) && ($did != 8)){

			$disp_anak = 'none';
			$disp_dewasa = '';
			$disp_kebidanan = 'none';

		}

		#Anak

		if($did == 8){

			$disp_anak = 'none';
			$disp_dewasa = 'none';
			$disp_kebidanan = '';

		}
		

		#echo $_SESSION['userdata']->pid;

		//if($_SESSION['userdata']->is_dokter=='t' || $_SESSION['userdata']->pid=='1' || $_SESSION['userdata']->is_nurse=='t'){

			$akses_halaman = 't';

		//}else{

			//$akses_halaman = 'f';

		//}

		$data_gambar = $base->dbGetOne("SELECT a.orig_filename FROM dept_image a JOIN regpatient b ON (a.did = b.current_dept_nr) WHERE b.regpid = ".$regpid." ORDER BY a.dimgid DESC");

		if($data_gambar == ''){

			$data_gambar = 'default.png';

		}

	    $tpl->assign(array(
	    	'VDISP_ANAK' 			=> $disp_anak, 
	    	'VDISP_DEWASA' 			=> $disp_dewasa, 
	    	'VDISP_KEBIDANAN' 		=> $disp_kebidanan, 
	        'DOKTER' 				=> $base->getLang('Dokter'),
	        'Pengkajian Anak' 		=> $base->getLang('Pengkajian Anak'),
	        'Pengkajian Dewasa' 	=> $base->getLang('Pengkajian Dewasa'),
	        'Pengkajian Kebidanan' 	=> $base->getLang('Pengkajian Kebidanan'),
			'PERAWAT' 				=> $base->getLang('Perawat'),
			'CATATAN TERINTEGRASI' 	=> $base->getLang('Catatan Terintegrasi'),
	        'SID' 					=> MYSID,
	        'VAKSES'				=> $akses_halaman,
	        'VIMAGE'				=> $data_gambar,
	    ));


	    ####### SOAP #####
	    $pid 			= @intval($this->get_var('pid',$pid));
		$popup 			= $this->get_var('popup');
        $regpid_user 	= $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
		$regpid 		= @intval($this->get_var('regpid'));
		$soap_sess 		= $_SESSION['soap_sess'][$regpid];

		// define tpl ICD 9 & 10
		$tpl->defineDynamicBlock('row1');
		$tpl->defineDynamicBlock('row2');		
		$tpl->defineDynamicBlock('row4');		
		$tpl->defineDynamicBlock('row6');		
		$tpl->defineDynamicBlock('row7');
    
        
		if($this->get_var('save_soap')=='yes')
		{
				$diagnosa_s  = "";
				$diagnosa_o  = "";
				$diagnosa_a  = "";
				$diagnosa_p  = "";
				unset($_SESSION['soap_sess'][$regpid]);
		}
		else
		{
				$diagnosa_s  = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
				$diagnosa_o  = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
				$diagnosa_a  = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
				$diagnosa_p  = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
		}
		
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || !$regpid)
		{
			die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
		}
		else
		{
			$regpid=$regpid;
		}
	    //Disable form untuk order resep	  
	    if($this->is_orderable($base,$regpid)==false)
	    {
	      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,6).'</font></h1></center>');
	      $tpl->assign('VDISPLAY1',' display:none');
	      $tpl->assign('VDISPLAY2','');
	    }
	    else
	    {
	      $tpl->assign('VMSG','');
	      $tpl->assign('VDISPLAY1','');
	      $tpl->assign('VDISPLAY2',' display:none');
	    }
	
		$tpl->assign(array(
			'Nilai Normal'=>$base->getLang('Nilai Normal'),
			'Formalium'=>$base->getLang('Formularium')
			));
	
		
		$sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date,B.e,B.m,B.v,B.spo
				FROM general A 
				JOIN asesmen_awal_rajal B ON(A.regpid=B.regpid) WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		//echo "<pre>$sql</pre>";
		if($rs->fields['genid']=='')
			$genid=-1;
		else
			$genid=$rs->fields['genid'];
		/*
        $did = $base->dbGetOne("SELECT current_dept_nr FROM regpatient WHERE regpid=".$regpid);
      
        $rs_diagnosa = $base->dbQuery("SELECT c.diagnosa_name, c.icddid AS diagnosa 
                                       FROM icd10_dept a, icd_diagnosa c
                                       WHERE a.did={$did} AND a.icddid=c.icddid");
         */
		$tpl->assign(array(
			'VNOREG2'=>$pid,
			'NOREG2'=>$regpid,
            //'CB_DIAGNOSA' => $rs_diagnosa->getMenu2('diagnosa',$diagnosa,true,false,0,'id="diagnosa"')
			));
			
		if($rs->fields['alergi']=='t')
			$tpl->assign(array('chk1'=>'CHECKED','chk2'=>''));
		else
			$tpl->assign(array('chk2'=>'CHECKED','chk1'=>''));
			
		
		$rr=$rs->fields['rr'];
		$alergi=$rs->fields['alergi'];
		$obt_alergi=$rs->fields['obt_alergi'];
		$temperature=$rs->fields['temperatur'];
		
		$bmi=$rs->fields['bmi'];
		$bp=$rs->fields['bp'];
		$pr=$rs->fields['pr'];
		
		//$textarea_2=(isset($this->P['submit']))?'':$this->get_var('textarea_2');
		$textarea_2=(isset($this->P['submit']))?'':$this->get_var('textarea_2', $soap_sess['textarea_2']);
		$height_2=$rs->fields['height'];
		$weight=$rs->fields['weight'];
		$first_date_haid = $rs->fields['first_date'];
		$last_date_haid = $rs->fields['last_date'];
		$ket_alergi = $rs->fields['ket_alergi'];
        $keluhan_pasien = $rs->fields['keluhan_pasien'];
        $spo = $rs->fields['spo'];
		
		$d = new dateparse;
       
        // $tpl->defineDynamicBlock('row');
		// $tpl->defineDynamicBlock('row8');
		if ($popup=='t'){
			$poppup ='';
		}else {
			$poppup = 'none';
		}
 	
	
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'height_2'=>$height_2,
			'head_circumference'=>$rs->fields['head_circumference'],
			'weight'=>$weight,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'rr'=>$rr,
			'VGENID'=>$genid,
			'temperature'=>$temperature,		
			'obt_alergi'=>$obt_alergi,
			'vfirst_date_haid'=>$first_date_haid,
			'vlast_date_haid'=>$last_date_haid,
			'valergi'=>($alergi=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'vvalergi'=>($alergi=='t')?$base->getLang('t'):$base->getLang('f'),
			'vket_alergi' => $ket_alergi,
            'vkeluhan_pasien' => $keluhan_pasien,
            'es' => $rs->fields['e'],
            'me' => $rs->fields['m'],
            'vo' => $rs->fields['v'],
            'spoke'=> $spo,
		));
		//open by icep 070912
        $sql = "SELECT * FROM vregpatient_jalan WHERE regpid=".$regpid;
        $rs = $base->dbquery($sql);
		if($this->get_var('all'))
		{
			$vlink = $base->getLang('Lihat hanya registrasi ini');
			$all = 1;
			$dept_id = '';
		}
		else
		{
			$vlink = $base->getLang('Lihat semua arsip hasil');
			$all = '';
			$dept_id = $did;
		}

        $tpl->assign(array(
            'Tanggal'							=> $base->getLang('Tanggal'),
            'Kunjungan Ke'						=> $base->getLang('Kunjungan Ke'),
            'CATATAN'       					=> $base->getLang('Catatan'),
            'NAMA_OBAT'     					=> $base->getLang('Nama Obat'),
            'DOKTER'        					=> $base->getLang('Dokter'),
            'TUTUP'         					=> $base->getLang('Tutup'),
            'SAVE'          					=> $base->getLang('Simpan'),
            'DOC_ID'        					=> $rs->fields('doctor_id'),
			'ket_alergi'						=> $base->getLang('Keterangan Alergi'),
            'keluhan_pasien'					=> $base->getLang('SOAP Perawat'),
			'POPUP'         					=> $poppup,
			'POP_UP'         					=> $popup,
		    'Consultation'						=> $base->getlang('Consultation'),
		    'Data_Subjektif'					=> $base->getLang('Data Subjektif'),
            'Apa_yang_pasien_katakan_dengan_masalahnya'         => $base->getLang('Apa yang pasien katakan dengan masalahnya'),
       	    'Data_Objektif'          			=> $base->getLang('Data Objektif'),
		    'Apa_yang_diamati_tentang_masalah_pasien'       	=> $base->getLang('Apa yang diamati tentang masalah pasien'),
            'Pengkajian_/_Analisa'     			=> $base->getLang('Pengkajian / Analisa'),
           	'Keadaan_masalah'        			=> $base->getLang('Keadaan masalah'),
           	'Rencana'         					=> $base->getLang('Rencana'),
		    'Tanggal' 							=> $base->getlang('Tanggal'),
		    'Diagnosa Pengantar Konsul' 		=> $base->getlang('Diagnosa Pengantar Konsul'),
            'Tindakan' 							=> $base->getlang('Tindakan'),
            'No DTD' 							=> $base->getlang('No DTD'),
            'Tarif' 							=> $base->getlang('Tarif'),
            'Dokter_/_Perawat' 					=> $base->getlang('Dokter / Perawat'),
            'Kunjungan Ke -'					=> $base->getLang('Kunjungan Ke -'),
            'Diagnosa' 							=> $base->getlang('Diagnosa'),
            'No. Daftar Terperinci' 			=> $base->getlang('No. Daftar Terperinci'),
            'Konsultasi' 						=> $base->getlang('Konsultasi'),
           	'Tujuan_dan_intervensi'          	=> $base->getLang('Tujuan dan intervensi'),
            'PENULISAN_RESEP_OBAT'          	=> $base->getLang('PENULISAN RESEP OBAT'),
            'Tampilkan_Edit_Gambar'          	=> $base->getLang('Tampilkan Edit Gambar'),
            'regp_id' 							=> $regpid,
            'p_id'								=> $pid,
            'Haid Pertama'=>$base->getLang('Haid Pertama'),
            'Haid Terakhir'=>$base->getLang('Haid Terakhir'),
            'Mohon Isi Salah Satu S/O/A/P'=>$base->getLang('Mohon Isi Salah Satu S/O/A/P'),//add icep 2-5-12
		 	'referrer_notes' => $rs->fields['referrer_notes'],
        ));


		$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did=".intval($rs->fields['current_dept_nr']);
        $rsj = $base->dbquery($sqlj);

        $tpl->Assign(array(
            'SID'    => MYSID,
			'Kosultasi'	=> $base->getlang('Konsultasi'),
			'Kunjungan Ke'	=> $base->getlang('Kunjungan Ke -'),
            'DIMGID' => $rsj->fields['dimgid'],
            'SIMG'   => $rsj->getMenu2('dimgid',$rsj->fields['dimgid'],false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
        ));


        $sqldept = 'SELECT '.
                        'b.*, '.
                        '(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas, '.
                        '(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter, '.
                        'c.name_formal, a.sex '.
                   'FROM person a,regpatient b, department c '.
                   'WHERE ' .
                        "b.regpid='{$regpid}' AND " .
                        'a.pid=b.pid AND ' .
                        'b.current_dept_nr = c.did ';

        $rsdept = $base->dbquery($sqldept);

        //case for poliklinik mata, current_dept_nr = 9
		if($rsdept->fields['current_dept_nr']==9)
		{
			$tombol_mata = '<input type="button" class="buttons" value="'.$base->getLang('Diagnosa').' O" onclick="NewWindow(\'?mod=patient_ops&cmd=select_o_mata&'.MYSID.'\',\'select_o_mata\',600,600,\'yes\');">';
			$tombol_mata .= '<input type="hidden" name="current_dept_nr" value="'.$rs->fields['current_dept_nr'].'">';
			$style = 'style ="font-family : courier;font-size: 12;" cols="80"';
      		$row = '6';
		}
		if($this->get_var('all'))
        {
                $vlink = $base->getLang('Lihat hanya registrasi terakhir');
                $all = 1;
                $link_all = '';
        }
        else
        {
                $vlink = $base->getLang('Lihat semua arsip hasil');
                $all = '';
                $link_all = 'all=1';
        }
        
        $tpl->assign(array(
            'VNOREG'        => $this->get_medical_record_id($rs->fields('pid')),
            'NOREG'         => $this->get_admit_key($rs->fields('regpid')),
            'VLINK'    	    => $vlink,
            'LINK_ALL'      => $link_all,
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
            'REGPID'        => $regpid,
            'PID'           => $pid,
            'UNIT'          => $unit,
            'VPOLIKLINIK'   => $rsdept->fields['name_formal'],
			'BUTTON_MATA'	=> $tombol_mata,
			'VSTYLE'		=> $style,		
            'VROW'      	=> $row,
            //'VDOCTOR'      	=> $rsdept->fields['dokter'],
			'vnone_haid'	=> ($rsdept->fields['sex'] != 'm')?'':'none',
        ));

   
        $warn_img = '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">';
       	 
		$tmp_did = @intval($vdid);
		LoadClass('modules.person.patient');
		$ptnt = new patient($base,'do_nothing');
		$data = $ptnt->_getAllDiagnosa_by_RM($base, $pid, $tmp_did, $regpid,$all,$rsdept->fields['is_discharged'],$rsdept->fields['doctor_id']);
        $count_konsul = 0;
        $count_diag = 0;
		
		$show_next_break = 'f';
		$visit_for = -1;
        if(is_array($data)){
	        foreach ($data as $k=>$val) 
			{
				$show_next_break = 't';
	            $data = $val['data'];
	            if ($val['table'] == 'ops_diagnosa') 
				{				
	                $count_diag++;
	                $resep = $data['resep'] !='' ? '<u><b>'.$base->getLang('RESEP').' : </b></u><pre>'.$data['resep'].'</pre>' : '';
	                $img = '<br><a '.
	                            'href="?mod=applet_image_show&cmd=show_ops_image&'.
	                            "odid={$data['odid']}&" . MYSID .'" '.
	                            'onClick="NewWindow(this.href,\'image\',700,600,\'yes\');'.
	                            'return false;">[view image]'.
	                        '</a>';
	              
	                $img = $data['img'] != '' ? $img : '';
					if($_SESSION['userdata']->is_admin=='t')
					{	
						$hapus = '
								<table width="100%">
									<tr align="center">
										<td>
											<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=patient_ops&cmd=delete_diagnosa&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
										</td>
									</tr>
								</table>';
	                    $hapusxxx = '
								<table width="100%">
									<tr align="center">
										<td>
											<input type="button" class="textbox" value="'.$base->getLang('Hapus').'" onClick="if(window.confirm(\''.$base->getLang('Hapus').' ?\')){document.location=\'?mod=soap_bar_outpatient&page=soap&odid='.$data['odid'].'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\';}">
										</td>
									</tr>
								</table>';
					}
					else
					{
						$hapus = '';
					}
					
					// ddn @ 04 apr 05
					if($val['data']['regpid'] == $regpid) 
						$bgcolor = 'bgcolor="#C2C7C7"';
					else 
						$bgcolor = 'bgcolor="#E0E0E0"';
					
					$tinggi_badan 	= (empty($data['height']))?'-':$data['height'];
					$berat_badan 	= (empty($data['weight']))?'-':$data['weight'];
					$bmi_8 			= (empty($data['bmi']))?'-':$data['bmi'];
					$bp_8 			= (empty($data['bp']))?'-':$data['bp'];
					$pr_8 			= (empty($data['pr']))?'-':$data['pr'];
					$rr2 			= (empty($data['rr']))?'-':$data['rr'];
					$temperature2 	= (empty($data['temperature']))?'-':$data['temperature'];
					$alergi2 		= (empty($data['alergi']))?'-':$data['alergi'];
					if($alergi2=="t")
						$alergi2="Yes"	;
					else
						$alergi2="No"	;
					$obt_alergi2=(empty($data['obt_alergi']))?'-':$data['obt_alergi'];
					$data_tgl = explode('-', $data['tanggal']);
				
					$visit = mktime(0,0,0,$data_tgl[1],$data_tgl[2],$data_tgl[0]);
					if($visit!=$visit_old) {
						$visit_for++;
					}
					$visit_old = $visit;		
					//pau: bila ada data migrasi, tampilkan
					if($data['first_date']!='') {
						$data['first_date'] = explode('-', $data['first_date']);
						$data['first_date'] = $d->dbtstamp2string($data['first_date'][2].'-'.$data['first_date'][1].'-'.$data['first_date'][0]);
					} else {
						$data['first_date'] = $data['first_date'];
					}
					$konversi_age = str_replace('mons',$base->getlang('bulan'),$data['umur']);
					$konversi_age = str_replace('years',$base->getlang('tahun'),$konversi_age);
					$konversi_age = str_replace('days',$base->getlang('hari'),$konversi_age);
						
					$konversi_age = str_replace('mon',$base->getlang('bulan'),$konversi_age);
					$konversi_age = str_replace('year',$base->getlang('tahun'),$konversi_age);
					$konversi_age = str_replace('day',$base->getlang('hari'),$konversi_age);			
		
	        		$addnote = '';
	        		$addnote .= ($data['height'] != '') ? "Height: {$data['height']} ; " : '';
	        		$addnote .= ($data['weight'] != '') ? "Weight: {$data['weight']} ; " : '';
	        		$addnote .= ($data['bmi'] != '') ? "BMI: {$data['bmi']} ; " : '';
					$addnote .= ($data['bp'] != '') ? "B/P: {$data['bp']} ; " : '';
	        		$addnote .= ($data['pr'] != '') ? "PR: {$data['bmi']} ; " : '';
	        		$addnote .= ($data['rr'] != '') ? "RR: {$data['rr']} ; " : '';
					$addnote .= ($data['head_circumference'] != '') ? "Head Circumference: {$data['head_circumference']} ; " : '';		
					$addnote .= ($data['first_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Pertama').": {$data['first_date']} ; " : '';
					$addnote .= ($data['last_date'] != '' && $rsdept->fields['sex'] != 'm') ? $base->getLang('Haid Terakhir').": {$data['last_date']} ; " : '';
					$addnote .= ($data['umur'] != '') ? $base->getLang('umur').": {$konversi_age} ; " : '';

	        		if ($addnote != '') $addnote .= "<br>\r\n";


            	} 
            
        	}
		}

		### 

		if(($visit_for==0) || ($visit_for==-1)) $visit_for = '-';
		$tpl->assign('NILAI', $visit_for);
		
		
        if ($count_diag == 0) {
            $tpl->assign('row', '');
        }
	
		// CHECKING DIAGNOSA UNTUK MUNCULIN BUTTON NEXT DAN BREAK ***********************************************************
		$is_break = @intval($this->get_var('is_break'));
		$vis_break = @intval($this->get_var('vis_break'));
		$is_done = @intval($this->get_var('is_done'));
		$bbreak = @intval($this->get_var('bbreak'));
		$dsid = @intval($this->get_var('dsid'));
		$doctor_id = @intval($this->get_var('doctor_id'));
	

		###### BEGIN 
		###### CONTROLLER ICD 9 & 10 #####
		$tpl->assign(array(
		
					'TITLE'			=>	$base->getLang('DRG ICD-10'),
					'TITLE3'		=>	$base->getLang('ICD - 9'),
					'NO_REG'		=>	$base->getLang('No REGistrasi'),
					'pada'			=>  $base->getLang('pada'),
					'Diagnosa'		=>  $base->getLang('diagnosa'),
					'NO_RM'			=>	$base->getLang('No. Rekam medis'),
					'NAME_PATIENT'	=>	$base->getLang('Nama Pasien'),
					'DOKTER'		=>	$base->getLang('Dokter'),
					'JNS_KEL'		=>	$base->getLang('Jenis Kelamin'),
					'UMUR'			=>	$base->getLang('Umur'),
					'VJNS_KEL'		=>	ucwords($base->getLang($this->get_sex($rs->fields['sex']))),
					'VUMUR'			=>	$umur,
					'KDIAG'			=>	$base->getLang('No. DTD'),
					'DIAG'			=>	$base->getLang('Nama Diagnosa'),
					'KICD'			=>	$base->getLang('Kode ICD'),
					'ICD'			=>	$base->getLang('Nama ICD'),
					'STATUS'		=>	$base->getLang('Status'),
					'ISD'			=>	$base->getLang('Meninggal'),
					'ISB'			=>	$base->getLang('Bedah'),
					'FUNGSI'		=>	$base->getLang('Fungsi'),
					'KETERANGAN'	=>	$base->getLang('Keterangan'),
					'Kembali'		=>	$base->getLang('Kembali'),
					'FIND'			=>	$base->getLang('Cari'),
					'VKEY'			=>	$this->get_var('key'),
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	ucwords($rs->fields['name_real']),
					'NAME_FAMILY'	=>	ucwords($rs->fields['name_marga']),
					'NAME_DOKTER'	=>	$rs->fields['gelar'].'. '.$rs->fields['nama_dokter'].' '.$rs->fields['ir_code'],
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'POLI'			=>	$base->getLang('Poliklinik'),
					'No. Daftar Terperinci' =>$base->getlang('No. Daftar Terperinci'),
					'Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'=>$base->getLang('Anda Tidak Bisa Input Data Untuk Registrasi Pasien yang Lalu'),
					'P'				=>	$rs->fields['name_formal'],
					'VDID'			=>	$vdid,
					'VPID'			=>	$rs->fields['pid'],
					//'TITLE_ICOPIM'	=>	'ICOPIM',
					'SINGKATAN' 	=> $base->getLang('Singkatan'),
					
					));
		$sql = "
				SELECT a.paid,c.no_dtd,c.diagnosa_name,b.kode,b.nama,a.status,a.is_bedah,a.is_utama, a.keterangan, a.is_dead, b.singkatan
				FROM patient_icd a
					 left join icd10 b on (a.icdid=b.icdid)
					 left join icd_diagnosa c on (c.icddid=b.icddid)
				WHERE a.regpid=$regpid ORDER BY lower(b.kode), lower(b.nama)
				";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl->assign(array(
						'row1'	=>	'',
						'row2'	=>	'',
						'KET'	=>	$base->getLang('Masih Kosong'),
						));
		}
		else
		{
			$tpl->assign('KET','');
		}
		for ($i=1;$i<=3;$i++)
		{
			if ($this->get_var('by')==$i)
			{
				$tpl->assign('PILIH'.$i,' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH'.$i,'');
			}
		}
        
        $fnew = '';
        $mod = $this->get_var('mod');
        if($mod == 'patient_icd_soap_outpatient'){
            $fnew = 't';
        }else if($mod == 'soap_bar_outpatient'){
            $fnew = 's';
        }
        $tpl->assign('fnew',$fnew);
        /*
		while (!$rs->EOF)
		{
			$fungsi = '<a href="?mod=del_icd&fnew='.$fnew.'&from='.$this->get_var('mod').'&temp_now='.$temp_now.'&c_vr='.$c_vr.'&regpid='.$this->get_var('regpid').'&pid='.$this->get_var('pid').'&key='.$this->get_var('key').'&by='.$this->get_var('by').'&paid='.$rs->fields['paid'].'&cari='.$this->get_var('cari').'&did='.$this->get_var('did').'&key='.$this->get_var('key').'&'.MYSID.'" onclick="return confirm(\''.$base->getLang('Anda yakin akan menghapus Data ICD ini').'?\');"><img src="images/icon/cancel_admission.gif" width="16" height="16" align="absmiddle" border=0 alt="Delete!"></a>';		
			
			echo $rs->fields['is_utama'];

			if($rs->fields['is_utama']=='t')  //----------------ini icd utama
			{
				$iu++;
				$tpl->assignDynamic('row1',array(
							'idx' 		=> $iu,
							'KDIAG'	=>	$rs->fields['no_dtd'],
							'DIAG'	=>	$rs->fields['diagnosa_name'],
							'KICD'		=>	$rs->fields['kode'],
							'ICD'		=>	$rs->fields['nama'],
							'IS_D'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_B'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinci'		=>$rs->fields['no_terperinci'],
							'VSTATUS'	=>	$rs->fields['status'],
							'VKETERANGAN'	=>	$rs->fields['keterangan'],
							'VFUNGSI'	=>	$fungsi,
							'VSINGKATAN'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row1');
			}
			else														//----------------ini icd tambahan
			{
				$it++;
				$tpl->assignDynamic('row2',array(
							'index' 		=> $it,
							'KDIAGT'	=>	$rs->fields['no_dtd'],
							'DIAGT'	=>	$rs->fields['diagnosa_name'],
							'KICDT'		=>	$rs->fields['kode'],
							'ICDT'		=>	$rs->fields['nama'],
							'IS_DT'		=>	($rs->fields['is_dead']!='f')?$base->getLang('Ya'):$base->getLang('Tidak'),
							'IS_BT'		=>	($rs->fields['is_bedah']!='f')?''.$base->getLang('Bedah').'':'Non '.$base->getLang('Bedah').'',
							'rinciT'		=>$rs->fields['no_terperinci'],
							'VSTATUST'	=>	$rs->fields['status'],
							'VKETERANGANT'	=>	$rs->fields['keterangan'],
							'VFUNGSIT'	=>	$fungsi,
							'VSINGKATANT'	=> $rs->fields['singkatan'],//add icep
							));
				$tpl->parseConcatDynamic('row2');
			}
			
			$rs->moveNext();
		}
		if($iu < 1)
		{
			$tpl->assign(array(
						'row1'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		
		if($it < 1)
		{
			$tpl->assign(array(
						'row2'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}

		if($ic < 1)
		{
			$tpl->assign(array(
						'row4'	=>	'<tr><td align="center" colspan="7">------</td></tr>',
						));
		}
		*/
		######  
		###### END CONTROLLER ICD 9 & 10 #####


		# patient icd
		$sql_icd = "SELECT pi.icdid,pi.status,i.kode,i.nama,pi.is_utama,COALESCE(i.kode, '') || ' - ' || COALESCE(i.nama, '') as str  
					  FROM patient_icd  pi
				 LEFT JOIN icd10 i on (pi.icdid=i.icdid) 
				     WHERE regpid=$regpid";
		$icd_data = $base->dbQuery($sql_icd);
		
		if($icd_data->EOF) 
		{
			$data_icd = array();
			while(!$icd_data->EOF)
			{
				$data_icd[$icd_data->fields['column_name']] = '';
				
				$icd_data->moveNext();			
			}
			$icd_data->fields = $data_icd;
		}

		$opt = "";
		while(!$icd_data->EOF){
			$is_tambahan = ($icd_data->fields['is_utama'] == 't') ? 'true' : 'false';
			$data = $icd_data->fields['icdid'].';'.$icd_data->fields['kode'].';'.$icd_data->fields['status'].';'.$is_tambahan;
			$prefix = ($icd_data->fields['is_utama'] == 't') ? 'Utama' : 'Tambahan';
			$opt .="<option name='select-icd[]' value='".$data."' data-kode='".$icd_data->fields['kode']."' data-is_tambahan='".$is_tambahan."' data-status='".$icd_data->fields['status']."' data-icdid='".$icd_data->fields['icdid']."' ><strong>".$prefix."</strong> : ".$icd_data->fields['str']."</option>";
			$icd_data->moveNext();			
		}

		 $sqla = "SELECT dsid from regpatient_sequence where regpid = '$regpid' ";
		 $rsa = $base->dbquery($sqla);

		$tpl->assign(array(
				'regpid'		=> $regpid,
				'doc_id'		=> @intval($rp->fields['doctor_id']),
				'dsid'			=> @intval($rp->fields['dsid']),
				'is_break'		=> $is_break,
				'none_next'		=> $none_next,
				'none_break'	=> $none_break,
				'Break'			=> $status_break,
				'SHOWNEXT'    	=> $shownext,
				'NEXT'			=> $base->getLang('Next'),
				'REMOVE'		=> $base->getLang('Remove'),
				'VDSID'			=> $vdsid,
				'icd_data_opt'=>$opt,
			));
		// next dan break

	    
		$this->tpl = $tpl;
	}

	function sub_dokter_pengkajian_anak($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('dokter_pengkajian_anak.html');
		$tpl->assign(array(
	        'Pengkajian Anak'=> $base->getLang('Pengkajian Anak'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}

	function sub_dokter_pengkajian_dewasa($base)/*{{{*/
	{
		
		$tpl = $base->_get_tpl('dokter_pengkajian_dewasa.html');
		$tpl->assign(array(
	        'Pengkajian Dewasa'=> $base->getLang('Pengkajian Dewasa'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}

	function sub_dokter_pengkajian_kebidanan($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('dokter_pengkajian_kebidanan.html');
		$tpl->assign(array(
	        'Pengkajian Kebidanan'=> $base->getLang('Pengkajian Kebidanan'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}		
  
  function insert_monitoring($base,$regpid,$mmrjid)/*{{{*/
  {
	 $base->dbquery("INSERT INTO monitoring_rawat_jalan (regpid,mmrjid,input_time,input_id,create_time,modify_time,create_id,modify_id) VALUES ('".$regpid."','".$mmrjid."','now()','".$_SESSION['userdata']->pid."','now()','now()','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."')");
  }/*{{{*/

	function sub_resiko_jatuh_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$cara_berjalan=$this->get_var('cara_berjalan');
		$penopang=$this->get_var('penopang');
		$hasil=$this->get_var('hasil');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		
		$data=array();
		$data['pengkajian_cara_berjalan']=$cara_berjalan;
		$data['pengkajian_penopang']=$penopang;
		$data['hasil']=$hasil;
		$data['regpid']=$regpid;
		$data['pid']=$pid;
		
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM resiko_jatuh WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM resiko_jatuh WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		
		die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian&cmd=pengkajian_resiko_jatuh&page=pengkajian_resiko_jatuh&regpid=".$regpid."&pid=".$pid."&tipe=1&".MYSID."');</script>");
	}
	
	function sub_perawat_pengkajian_act($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid==1) 
		//$base->db->debug=true;

		$weight=$this->get_var('weight',0);
		$height_2=$this->get_var('height_2',0);
		$bmi=$this->get_var('bmi',0);
		$bp=$this->get_var('tekanan_darah',0);
		$pr=$this->get_var('pr',0);
		$rr=$this->get_var('rr',0);
		$temperature=$this->get_var('temperature',0);
		$obat_alergi=$this->get_var('obt_alergi','');
		$alergi=$this->get_var('alergi','f');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$minum=$this->get_var('minum');
		$mode=$this->get_var('mode');
		$genid=$this->get_var('genid',-1);
		$keluhan_pasien=$this->get_var('keluhan_pasien');
        
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');

		$datenow 		= date('Y-m-d H:i:s', time());
		$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");
		
		$riwayat_alergi = $this->get_var('riwayat_alergi');
		$ket_riwayat_alergi = $this->get_var('ket_riwayat_alergi');
		$skrening_nyeri = $this->get_var('skrening_nyeri');
		$ket_skrening_nyeri = $this->get_var('ket_skrening_nyeri');
		$morse_fall_scal = $this->get_var('morse_fall_scal');
		$humpty_dumpty = $this->get_var('humpty_dumpty');
		$getupandgo = $this->get_var('getupandgo');
		$tdk_beresiko = $this->get_var('tidak_beresiko');
		$resiko_rendah = $this->get_var('resiko_rendah');
		$resiko_sedang = $this->get_var('resiko_sedang');
		$resiko_tinggi = $this->get_var('resiko_tinggi');
		$e = $this->get_var('e');
		$m = $this->get_var('m');
		$v = $this->get_var('v');
		$spo = $this->get_var('spo');
		
		#SOAP

		$data=array();
		$data['weight']=$weight;
		$data['height']=$height_2;
		$data['bmi']=$bmi;
		$data['bp']=$bp;
		$data['pr']=$pr;
		$data['rr']=$rr;
		$data['minum']=$minum;
		$data['temperatur']=$temperature;
		$data['obt_alergi']=$obat_alergi;
		// $data['alergi']=$alergi;
		$data['regpid']=$regpid;
        $data['keluhan_pasien']=$keluhan_pasien;
		// $data['head_circumference']=$this->get_var('head_circumference');
		$data['create_id']=$_SESSION['userdata']->login_id;
		$data['first_date_haid']=$this->get_var('first_date_haid');
		$data['last_date_haid']=$this->get_var('last_date_haid');
		$data['next_vaccination']=$this->get_var('next_vacc');
        $data['vaccination']=$this->get_var('vacctype');
		$data['ket_alergi']=$this->get_var('ket_alergi');
		$data['ket_tubuh']=$this->get_var('ket_tubuh');
        //icep
        $data['vaccination']=($this->get_var('is_anak')=='t')? $this->get_var('vacc_anak'):$this->get_var('vacc_dewasa');
        $data['is_anak']=$this->get_var('is_anak',NULL);
		
		if($riwayat_alergi == ''){$riwayat_alergi = 'false';}
		else{$riwayat_alergi = $this->get_var('riwayat_alergi');}
		if($skrening_nyeri == ''){$skrening_nyeri = 'false';}
		else{$skrening_nyeri = $this->get_var('skrening_nyeri');}
		if($morse_fall_scal == ''){$morse_fall_scal = 'false';}
		else{$morse_fall_scal = $this->get_var('morse_fall_scal');}
		if($humpty_dumpty == ''){$humpty_dumpty = 'false';}
		else{$humpty_dumpty = $this->get_var('humpty_dumpty');}
		if($getupandgo == ''){$getupandgo = 'false';}
		else{$getupandgo = $this->get_var('getupandgo');}
		if($tdk_beresiko == ''){$tdk_beresiko = 'false';}
		else{$tdk_beresiko = $this->get_var('tidak_beresiko');}
		if($resiko_rendah == ''){$resiko_rendah = 'false';}
		else{$resiko_rendah = $this->get_var('resiko_rendah');}
		if($resiko_sedang == ''){$resiko_sedang = 'false';}
		else{$resiko_sedang = $this->get_var('resiko_sedang');}
		if($resiko_tinggi == ''){$resiko_tinggi = 'false';}
		else{$resiko_tinggi = $this->get_var('resiko_tinggi');}
		
		$data2['regpid']=$regpid;
		$data2['pid']=$pid;
		$data2['create_date'] = 'now()';
		$data2['riwayat_alergi'] = $riwayat_alergi;
		$data2['ket_riwayat_alergi'] = $ket_riwayat_alergi;
		$data2['skrening_nyeri'] = $skrening_nyeri;
		$data2['ket_skrening_nyeri'] = $ket_skrening_nyeri;
		$data2['is_morsefallscal'] = $morse_fall_scal;
		$data2['is_humptydumpty'] = $humpty_dumpty;
		$data2['is_getupandgo'] = $getupandgo;
		$data2['is_tdkberesiko'] = $tdk_beresiko;
		$data2['is_resikorendah'] = $resiko_rendah;
		$data2['is_resikosedang'] = $resiko_sedang;
		$data2['is_resikotinggi'] = $resiko_tinggi;
		$data2['e'] = $e;
		$data2['m'] = $m;
		$data2['v'] = $v;
		$data2['spo'] = $spo;
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM asesmen_awal_rajal WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data2);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM asesmen_awal_rajal WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data2);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
				
		if($genid==-1)
		{
			// ADD
				$newgenid=$base->dbGetOne("SELECT nextval('general_genid_seq')");					
			$sql="SELECT * FROM general WHERE 1=2";
			$hasil=$base->dbquery($sql);
			
			$sq = $base->db->getInsertSQL($hasil,$data);
            $ok = $base->dbquery($sq);
            
            /************************** Monitoring **************************/
            // if($ok){
                
            //     $ok = $this->insert_monitoring($base,$regpid,2);
                        
            // }
            /************************** Monitoring **************************/			
		}
		else
		{
			
			// $delete =$base->dbGetOne("DELETE FROM general WHERE genid = '".$genid."'");		



							
			$sql="SELECT * FROM general WHERE regpid = '$regpid'";
			$hasil=$base->dbquery($sql);
			
			$sq = $base->db->getUpdateSQL($hasil,$data);
            $ok = $base->dbquery($sq);
			

		


		}	
		
		
		if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
        {
      /*      die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=patient_ops&cmd=select_diagnosa&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
*/      
  		}else{
			$base->db->debug = true;
			$data['subjective']=$this->P['diagnosa_s'];
			$data['objective']=$this->P['diagnosa_o'];
			$data['assesment']=$this->P['diagnosa_a'] ;
			$data['planning']=$this->P['diagnosa_p'];  
			$data['regpid'] 	  			= 	$regpid;	  
			$data['diag_date']   			= 	$datenow;	  
			$data['referrer_diag_date']   = 	$datenow;	  
			$data['doctor_id']   			= 	$doctor_id;
			$data['create_id']   			= 	$_SESSION['userdata']->pid;
			$data['diagnosa'] 			= 	$diagnosa;	 
            $sql = "SELECT * FROM ops_diagnosa_perawat WHERE odpid =-1";
            $rs = $base->dbquery($sql);
            $newsql = $base->db->getInsertSQL($rs,$data);
            $ok = $base->dbquery($newsql);	
            //update alergi
			if ($ok) {
				$pid = $base->dbGetone("Select pid from regpatient WHERE regpid = {$regpid}");
				if ($pid != '') 
				{
					$alergi = $base->dbGetone("SELECT alergy from person WHERE pid = $pid");
					// if($_SESSION['userdata']->pid==1)echo $alergi;
					if ($this->get_var('ket_alergi') != '') 
					{
						if ($alergi == '') 
						{
							$alergi = $this->get_var('ket_alergi');
							$sqlupdate = "UPDATE person set alergy = '$alergi' WHERE pid = $pid";
							$ok = $base->dbQuery($sqlupdate);
						}
					}
				}
				
				
			}
            unset($_SESSION['soap_sess_perawat'][$regpid]);		
        }


			die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian&cmd=perawat_pengkajian&page=perawat_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}


	function sub_perawat_pengkajian_soap_act($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid==1) 
		//$base->db->debug=true;

		// $weight=$this->get_var('weight',0);
		// $height_2=$this->get_var('height_2',0);
		// $bmi=$this->get_var('bmi',0);
		// $bp=$this->get_var('tekanan_darah',0);
		// $pr=$this->get_var('pr',0);
		// $rr=$this->get_var('rr',0);
		// $temperature=$this->get_var('temperature',0);
		// $obat_alergi=$this->get_var('obt_alergi','');
		// $alergi=$this->get_var('alergi','f');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		// $minum=$this->get_var('minum');
		$mode=$this->get_var('mode');
		$genid=$this->get_var('genid',-1);
		// $keluhan_pasien=$this->get_var('keluhan_pasien');
        
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');

		$datenow 		= date('Y-m-d H:i:s', time());
		$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");
		
		#SOAP

		$data=array();
		$bb = $this->get_var('bb');
		$tb = $this->get_var('tb');
		$td = $this->get_var('td');
		$nadi = $this->get_var('nadi');
		$suhu = $this->get_var('suhu');
		$rr = $this->get_var('rr');

		// if($genid==-1)
		// {
		// 	// ADD
		// 	$newgenid=$base->dbGetOne("SELECT nextval('general_genid_seq')");					
		// 	$sql="SELECT * FROM general WHERE 1=2";
		// 	$hasil=$base->dbquery($sql);
			
		// 	$sq = $base->db->getInsertSQL($hasil,$data);
  //           $ok = $base->dbquery($sq);
            
  //           /************************** Monitoring **************************/
  //           if($ok){
                
  //               $ok = $this->insert_monitoring($base,$regpid,2);
                        
  //           }
  //           /************************** Monitoring **************************/			
		// }
		// else
		// {
		// 	$delete =$base->dbGetOne("DELETE FROM general WHERE genid = '".$genid."'");
		// 	$sql="SELECT * FROM general WHERE 1=2";
		// 	$hasil=$base->dbquery($sql);
			
		// 	$sq = $base->db->getInsertSQL($hasil,$data);
  //           $ok = $base->dbquery($sq);
		// }
		
		if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
        {

  		}else{
			$base->db->debug = true;
			$data['subjective']=$this->P['diagnosa_s'];
			$data['objective']=$this->P['diagnosa_o'];
			$data['assesment']=$this->P['diagnosa_a'] ;
			$data['planning']=$this->P['diagnosa_p'];  
			$data['regpid'] 	  			= 	$regpid;	  
			$data['diag_date']   			= 	$datenow;	  
			$data['referrer_diag_date']   = 	$datenow;	  
			$data['doctor_id']   			= 	$doctor_id;
			$data['create_id']   			= 	$_SESSION['userdata']->pid;
			$data['diagnosa'] 			= 	$diagnosa;
			$data['temperature']=$this->get_var('suhu');
			$data['obt_alergi']=$this->get_var('obat_alergii');
			$data['first_date_haid']=$this->get_var('first_date_haidd');
			$data['last_date_haid']=$this->get_var('last_date_haidd');
			$data['ket_alergi']=$this->get_var('ket_alergii');
			$data['bmi']=$this->get_var('bmi');	 
			$data['weight']=$this->get_var('bb');	 
			$data['height']=$this->get_var('tb');	 
			$data['bp']=$this->get_var('td');	 
			$data['pr']=$this->get_var('nadi');	 
			$data['rr']=$this->get_var('rrr');	 
            $sql = "SELECT * FROM ops_diagnosa_perawat WHERE odpid =-1";
            $rs = $base->dbquery($sql);
            $newsql = $base->db->getInsertSQL($rs,$data);
            $ok = $base->dbquery($newsql);	
            //update alergi
			if ($ok) {
				$pid = $base->dbGetone("Select pid from regpatient WHERE regpid = {$regpid}");
				if ($pid != '') 
				{
					$alergi = $base->dbGetone("SELECT alergy from person WHERE pid = $pid");
					// if($_SESSION['userdata']->pid==1)echo $alergi;
					if ($this->get_var('ket_alergi') != '') 
					{
						if ($alergi == '') 
						{
							$alergi = $this->get_var('ket_alergi');
							$sqlupdate = "UPDATE person set alergy = '$alergi' WHERE pid = $pid";
							$ok = $base->dbQuery($sqlupdate);
						}
					}
				$ok = $this->insert_monitoring($base,$regpid,2);}
			}
            unset($_SESSION['soap_sess_perawat'][$regpid]);		
        }


			die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian&cmd=perawat_pengkajian&page=perawat_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}


	function sub_print_template($base)/*{{{*/
	{
		#$base->db->debug = true;
		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = @intval($this->get_var('regpid'));
	    $page 	= $this->get_var('page');
	    $default = $this->get_var('default');
	    $is_print = $this->get_var('print');
	    $pidd = @intval($this->get_var('pid'));
		$d = new DateParse();

		$tpl = $base->_get_tpl('rajal_pengkajian_perawat_menu_new_print.html');
		$tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    $tpl->defineDynamicBlock('anak');

	    $sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date, TO_CHAR(A.next_vaccination,'DD-MM-YYYY') as nextvacc
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		$sql2="select * from asesmen_awal_rajal where regpid ='$regpid' ";
		$rs2=$base->dbquery($sql2);
		$sql3 = "select * from resiko_jatuh where regpid = '$regpid'";
		$rs3 = $base->dbquery($sql3);
		$sqldok = "select * from pengkajian_pasien_rajal where regpid = '$regpid'";
		$rsdok = $base->dbquery($sqldok);
		
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);

		if (!$rsdok->EOF)
		{
			$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a where a.pid = ".$rsdok->fields['dpjp']." ";	
			$rsd = $base->dbquery($sqld);
			$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' and a.pid = ".$rsdok->fields['perawat']."";
			$rsp = $base->dbquery($sqlp);
		 $tpl->assign(array(
			'vmode'			=>'edit',
			'e'			  =>$rs2->fields['e'],
			'm'			  =>$rs2->fields['m'],
			'v'			  =>$rs2->fields['v'],
			'spo'		  =>$rs2->fields['spo'],
			'LSTPERAWAT' => $rsp->fields['name_real'],
			'LSTDOKTER' => $rsd->fields['nama'],
			'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
			'VREGPID'		=> $regpid,
			'VPID'			=> $pid,
			'CHK_INFO'	=> ($rsdok->fields['info_pasien']=='t') ? 'Pasien':' Alloanamnesa',
			'NAMA INFO'	=> $rsdok->fields['nama_info'],
			'HUBUNGAN INFO'	=> $rsdok->fields['hubungan_info'],
			'KELUHAN UTAMA'	=> $rsdok->fields['keluhan_utama'],
			'RIWAYAT PENYAKIT'	=> $rsdok->fields['riwayat_penyakit'],
			'OBAT_KONSUMSI'	=> $rsdok->fields['obat_konsumsi'],
			'CHK_PSIKOLOG_1'	=> ($rsdok->fields['is_tenang']=='t') ? 'Tenang':'',
			'CHK_PSIKOLOG_2'	=> ($rsdok->fields['is_cemas']=='t') ? 'Cemas':'',
			'CHK_PSIKOLOG_3'	=> ($rsdok->fields['is_marah']=='t') ? 'Marah':'',
			'CHK_PSIKOLOG_4'	=> ($rsdok->fields['is_takut']=='t') ? 'Takut':'',
			'CHK_PSIKOLOG_5'	=> ($rsdok->fields['is_sedih']=='t') ? 'Sedih':'',
			'CHK_PSIKOLOG_6'	=> ($rsdok->fields['is_kbd']=='t') ? 'Kecenderungan Bunuh Diri':'',
			'CHK_EDU'	=> ($rsdok->fields['is_edu']=='t') ? $rsdok->fields['is_edu'] :'',
			'CHK_SP_1'	=> ($rsdok->fields['status_pernikahan']=='m') ? 'Menikah':'',
			'CHK_SP_2'	=> ($rsdok->fields['status_pernikahan']=='b') ? 'Belum Menikah':'',
			'CHK_SP_3'	=> ($rsdok->fields['status_pernikahan']=='c') ? 'Cerai':'',
			'CHK_HP'	=> ($rsdok->fields['hubungan_pasien']=='b') ? 'Baik':'Tidak Baik',
			'CHK_EB'	=> ($rsdok->fields['edu_diberikan']=='p') ? 'Pasien':'Keluarga',
			'CHK_TT_1'	=> ($rsdok->fields['tempat_tinggal']=='s') ? 'Rumah Sendiri':'',
			'CHK_TT_2'	=> ($rsdok->fields['tempat_tinggal']=='k') ? 'Rumah Keluarga':'',
			'CHK_TT_3'	=> ($rsdok->fields['tempat_tinggal']=='l') ? 'Lainnya':'',
			'keterangan tinggal'	=> $rsdok->fields['ket_tempat_tinggal'],
			'pekerjaan'	=> $rsdok->fields['pekerjaan'],
			'hasil pemeriksaan'	=> $rsdok->fields['hasil_pemeriksaan'],
			'anak ke'	=> $rsdok->fields['anak_ke'],
			'jumlah anak'	=> $rsdok->fields['jumlah_anak'],
			'tempat lahir'	=> $rsdok->fields['tempat_lahir'],
			'ditolong'	=> $rsdok->fields['ditolong_oleh'],
			'alasan_edu'	=> $rsdok->fields['edu_alasan'],
			'hubungan_edu'	=> $rsdok->fields['edu_hubungan'],
			'nama_edu'	=> $rsdok->fields['edu_nama'],
			'ttd_edu'	=> $rsdok->fields['edu_ttd'],
			'bb'	=> $rsdok->fields['berat_badan'],
			'tb'	=> $rsdok->fields['tinggi_badan'],
			'pos natal'	=> $rsdok->fields['pos_natal'],
			'vaksinasi'	=> $rsdok->fields['vaksinasi'],
			'lainnya'	=> $rsdok->fields['lainnya'],
			'hpht'	=> $rsdok->fields['hpht'],
			'hpl'	=> $rsdok->fields['hpl'],
			'kontrol anc'	=> $rsdok->fields['kontrol_anc'],
			'CHK_KU_1'	=> ($rsdok->fields['keadaan_umum']=='b') ? 'Baik':'',
			'CHK_KU_2'	=> ($rsdok->fields['keadaan_umum']=='l') ? 'Lemah':'',
			'CHK_KU_3'	=> ($rsdok->fields['keadaan_umum']=='k') ? 'Kesakitan':'',
			'CHK_KU_4'	=> ($rsdok->fields['keadaan_umum']=='p') ? 'Pucat':'',
			'ket keadaanumum'	=> $rsdok->fields['ket_keadaanumum'],
			'pemeriksaan fisik'	=> $rsdok->fields['pemeriksaan_fisik'],
			'info tambahan'	=> $rsdok->fields['informasi_tambahan'],
			'diagnosa kerja'	=> $rsdok->fields['diagnosa_kerja'],
			'masalah medis'	=> $rsdok->fields['masalah_medis'],
			'intervensi awal'	=> $rsdok->fields['intervensi_awal'],
			'dpjp'	=> $rsdok->fields['dpjp'],
			'perawat'	=> $rsdok->fields['peradokwat'],
			'g'	=> $rsdok->fields['g'],
			'p'	=> $rsdok->fields['p'],
			'a'	=> $rsdok->fields['a'],
			)
		 );
		 $sql_anak = "SELECT * FROM catatan_khusus_kebidanan  WHERE regpid=" . $regpid . " ";
			$rs_anak = $base->dbQuery($sql_anak);
			if ($rs_anak->EOF) {
				$tpl->assign('anak', '');

			}
			$no = 0;
			while (!$rs_anak->EOF) {
				$no++;
				$tpl->assignDynamic('anak', array(
					'VANAK_NO' => $no,
					'VKEADAAN' => $rs_anak->fields['keadaan_persalinan'],
					'VSTATUS' => $rs_anak->fields['status'],
					'VUMUR' => $rs_anak->fields['umur'],
					'VPENOLONG' => $rs_anak->fields['penolong_persalinan'],
				));
			$tpl->parseConcatDynamic('anak');
			$rs_anak->moveNext();
			}
		}
		else
		{
			$tpl->Assign(array(
				'VANAK_NO' => $no,
				'VKEADAAN' => '',
				'VSTATUS' => '',
				'VUMUR' => '',
				'VPENOLONG' => '',
				'vmode'			=> 'add',
				'obat' => '',
				'VREGPID'		=> $regpid,
				'VPID'			=> $pid,
				'CHK_INFO_1'	=> '',
				'LSTDOKTER' => '',
				'LSTPERAWAT' => '',
				'CHK_INFO_2'	=> '',
				'NAMA INFO'	=> '',
				'HUBUNGAN INFO'	=> '',
				'KELUHAN UTAMA'	=> '',
				'RIWAYAT PENYAKIT'	=> '',
				'OBAT_KONSUMSI'	=> '',
				'CHK_PSIKOLOG_1'	=> '',
				'CHK_PSIKOLOG_2'	=> '',
				'CHK_PSIKOLOG_3'	=> '',
				'CHK_PSIKOLOG_4'	=> '',
				'CHK_PSIKOLOG_5'	=> '',
				'CHK_PSIKOLOG_6'	=> '',
				'CHK_EDU'	=> '',
				'CHK_SP_1'	=> '',
				'CHK_SP_2'	=> '',
				'CHK_SP_3'	=> '',
				'CHK_HP_1'	=> '',
				'CHK_HP_2'	=> '',
				'CHK_TT_1'	=> '',
				'CHK_TT_2'	=> '',
				'CHK_TT_3'	=> '',
				'keterangan tinggal'	=> '',
				'pekerjaan'	=> '',
				'hasil pemeriksaan'	=> '',
				'anak ke'	=> '',
				'jumlah anak'	=> '',
				'tempat lahir'	=>'',
				'ditolong'	=> '',
				'nama_edu'	=> '',
				'hubungan_edu'	=> '',
				'alasan_edu'	=> '',
				'bb'	=> '',
				'tb'	=> '',
				'pos natal'	=> '',
				'vaksinasi'	=> '',
				'lainnya'	=> '',
				'hpht'	=> '',
				'hpl'	=> '',
				'kontrol anc'	=> '',
				'CHK_KU_1'	=> '',
				'CHK_KU_2'	=> '',
				'CHK_KU_3'	=> '',
				'CHK_KU_4'	=> '',
				'ket keadaanumum'	=> '',
				'pemeriksaan fisik'	=> '',
				'info tambahan'	=> '',
				'diagnosa kerja'	=> '',
				'masalah medis'	=> '',
				'intervensi awal'	=> '',
				'dpjp'	=> '',
				'perawat'	=> '',
				'g'	=> '',
				'p'	=> '',
				'a'	=> '',
				'e'			  =>$rs2->fields['e'],
				'm'			  =>$rs2->fields['m'],
				'v'			  =>$rs2->fields['v'],
				'spo'		  =>$rs2->fields['spo'],
				'CHK_INFO'	=> ($rsdok->fields['info_pasien']=='t') ? 'Pasien':' Alloanamnesa',
				'CHK_HP'	=> ($rsdok->fields['hubungan_pasien']=='b') ? 'Baik':'Tidak Baik',
				'CHK_EB'	=> ($rsdok->fields['edu_diberikan']=='p') ? 'Pasien':'Keluarga',
				)
			);
		}

		$tpl->assign(array(
			'TGL_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 0,10),
			'JAM_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 11,5),
			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
			'SKOR JATUH'=>$rs3->fields['hasil'],
			'CHK_HASIL_1'	=> ($rs3->fields['hasil']=='0') ? 'Tidak beresiko':'',
			'CHK_HASIL_2'	=> ($rs3->fields['hasil']=='1') ? 'Risiko Rendah':'',
			'CHK_HASIL_3'	=> ($rs3->fields['hasil']=='2') ? 'Risko Tinggi':'',
			'ket_riwayat_alergi'=>$rs2->fields['ket_riwayat_alergi'],
			'ket_skrening_nyeri'=>$rs2->fields['ket_skrening_nyeri'],
			'CHK_RA'	=> ($rs2->fields['riwayat_alergi']=='f') ? 'Tidak':'Ada',
			'CHK_SN'	=> ($rs2->fields['skrening_nyeri']=='f') ? 'Tidak':'Ya',
			'CHK_SN_2'	=> ($rs2->fields['skrening_nyeri']=='t') ? 'checked':'',
			'jawaban_morse'  => ($rs2->fields['is_morsefallscal']=='t') ? 'checked' : '',
			'jawaban_humpty'  => ($rs2->fields['is_humptydumpty']=='t') ? 'checked' : '',
			'jawaban_getup'  => ($rs2->fields['is_getupandgo']=='t') ? 'Get Up & Go' : '',
			'jawaban_tb'  => ($rs2->fields['is_tdkberesiko']=='t') ? 'checked' : '',
			'jawaban_rr'  => ($rs2->fields['is_resikorendah']=='t') ? 'checked' : '',
			'jawaban_rs'  => ($rs2->fields['is_resikosedang']=='t') ? 'checked' : '',
			'jawaban_rt'  => ($rs2->fields['is_resikotinggi']=='t') ? 'checked' : '',
			'alergi'=>$rs->fields['alergi'],
			'weight'=>$rs->fields['weight'],
			'height_2'=>$rs->fields['height'],
			'bmi'=>$rs->fields['bmi'],
			'bp'=>$rs->fields['bp'],
			'pr'=>$rs->fields['pr'],
			'rr'=>$rs->fields['rr'],
			'temperature'=>$rs->fields['temperatur'],
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),

			'VAKSES' => $akses_halaman,
				));

	    $this->tpl = $tpl;
	}
	function sub_perawat_pengkajian($base)/*{{{*/
	{	
		//$base->db->debug = true;
		//$tpl = $base->_get_tpl('rajal_pengkajian_perawat_menu_new.html');
		#echo $_SESSION['userdata']->is_perawat; 
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');
	    $default = $this->get_var('default');
	    $is_print = $this->get_var('print');
		
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('rajal_pengkajian_perawat_menu_new.html');
		else
			$tpl = $base->_get_tpl('rajal_pengkajian_perawat_menu_new_print.html');

	    if($this->is_orderable($base,$regpid)==false){
	    	$tpl = $base->_get_tpl('note_soap.html');
	    	$tpl->assign('TAMBAHAN',$this->error_message($base,6));
			//die('<h2><center><br><br><font color=red><b>'.$this->error_message($base,5).'</b></font><br><br></center></h2>');
	    }
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date, TO_CHAR(A.next_vaccination,'DD-MM-YYYY') as nextvacc
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		$sql2="select * from asesmen_awal_rajal where regpid ='$regpid' ";
		$rs2=$base->dbquery($sql2);
		$sql3 = "select * from resiko_jatuh where regpid = '$regpid'";
		$rs3 = $base->dbquery($sql3);
		$sqlreg = "select * from regpatient where regpid = '$regpid'";
		$rsreg = $base->dbquery($sqlreg);
		if (!$rs2->EOF)
		{
			$tpl->assign(array(
				'vmode'					=> 'edit',
				)
			);
		}
		if($rs->fields['genid']=='')
		{
			$genid=-1;
		}
		else{
			$genid=$rs->fields['genid'];
	    }
	   $vacc_anak = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_anak IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_anak = $rs_vacc->getMenu2('vacc_anak',$vacc_anak,true,false,0,'id="vacc_anak" class="textbox" style="display:{DISP_ISANAK1}"');
        $vacc_dewasa = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_dewasa IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_dewasa = $rs_vacc->getMenu2('vacc_dewasa',$vacc_dewasa,true,false,0,'id="vacc_dewasa" class="textbox" style="display:{DISP_ISANAK2}"');
	   

		####### SOAP #####
	    $pid 			= @intval($this->get_var('pid'));
		$popup 			= $this->get_var('popup');
        $regpid_user 	= $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'");
		$regpid 		= @intval($this->get_var('regpid'));
		$soap_sess 		= $_SESSION['soap_sess_perawat'][$regpid];
    
        
		if($this->get_var('save_soap')=='yes')
		{
				$diagnosa_s  = "";
				$diagnosa_o  = "";
				$diagnosa_a  = "";
				$diagnosa_p  = "";
				unset($_SESSION['soap_sess_perawat'][$regpid]);
		}
		else
		{
				$diagnosa_s  = $this->get_var('diagnosa_s', $soap_sess['diagnosa_s']);
				$diagnosa_o  = $this->get_var('diagnosa_o', $soap_sess['diagnosa_o']);
				$diagnosa_a  = $this->get_var('diagnosa_a', $soap_sess['diagnosa_a']);
				$diagnosa_p  = $this->get_var('diagnosa_p', $soap_sess['diagnosa_p']);
		}
		

		//if($_SESSION['userdata']->is_perawat=='t' || $_SESSION['userdata']->pid=='1'){

			$akses_halaman = 't';

		//}else{

			//$akses_halaman = 'f';

		//}
		
		$tpl->assign(array(
			'TGL_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 0,10),
			'JAM_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 11,5),
			'SKOR JATUH'=>$rs3->fields['hasil'],
			'CHK_HASIL_1'	=> ($rs3->fields['hasil']=='0') ? 'checked':'',
			'CHK_HASIL_2'	=> ($rs3->fields['hasil']=='1') ? 'checked':'',
			'CHK_HASIL_3'	=> ($rs3->fields['hasil']=='2') ? 'checked':'',
			'ket_riwayat_alergi'=>$rs2->fields['ket_riwayat_alergi'],
			'ket_skrening_nyeri'=>$rs2->fields['ket_skrening_nyeri'],
			'CHK_RA_1'	=> ($rs2->fields['riwayat_alergi']=='f') ? 'checked':'',
			'CHK_RA_2'	=> ($rs2->fields['riwayat_alergi']=='t') ? 'checked':'',
			'CHK_SN_1'	=> ($rs2->fields['skrening_nyeri']=='f') ? 'checked':'',
			'CHK_SN_2'	=> ($rs2->fields['skrening_nyeri']=='t') ? 'checked':'',
			'jawaban_morse'  => ($rs2->fields['is_morsefallscal']=='t') ? 'checked' : '',
			'jawaban_humpty'  => ($rs2->fields['is_humptydumpty']=='t') ? 'checked' : '',
			'jawaban_getup'  => ($rs2->fields['is_getupandgo']=='t') ? 'checked' : '',
			'jawaban_tb'  => ($rs2->fields['is_tdkberesiko']=='t') ? 'checked' : '',
			'jawaban_rr'  => ($rs2->fields['is_resikorendah']=='t') ? 'checked' : '',
			'jawaban_rs'  => ($rs2->fields['is_resikosedang']=='t') ? 'checked' : '',
			'jawaban_rt'  => ($rs2->fields['is_resikotinggi']=='t') ? 'checked' : '',
			'e'			  =>$rs2->fields['e'],
			'm'			  =>$rs2->fields['m'],
			'v'			  =>$rs2->fields['v'],
			'spo'		  =>$rs2->fields['spo'],
			'alergi1'=>($rs->fields['alergi']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'weight1'=>$rs->fields['weight'],
			'height_21'=>$rs->fields['height'],
			'bmi1'=>$rs->fields['bmi'],
			'bp1'=>$rs->fields['bp'],
			'pr1'=>$rs->fields['pr'],
			'rr1'=>$rs->fields['rr'],
			'temperature1'=>$rs->fields['temperatur'],
			'obat_alergi1'=>$rs->fields['obt_alergi'],
			'head_circumference'=>$rs->fields['head_circumference'],
			'bmi'=>$rs->fields['bmi'],
			'ket_tubuh'=>$rs->fields['ket_tubuh'],
			
			'alergi'=>$rs->fields['alergi'],
			'weight'=>$rs->fields['weight'],
			'height_2'=>$rs->fields['height'],
			'bmi'=>$rs->fields['bmi'],
			'bp'=>$rs->fields['bp'],
			'pr'=>$rs->fields['pr'],
			'rr'=>$rs->fields['rr'],
			'temperature'=>$rs->fields['temperatur'],
			'obat_alergi'=>$rs->fields['obt_alergi'],
			'vnextvacc'	=>$rs->fields['nextvacc'],
            'vkeluhan_pasien'	=>$rs->fields['keluhan_pasien'],	
			'vvacctype'	=>$rs->fields['vaccination'],
			'vketerangan_alergi' => $rs->fields['ket_alergi'],
			'vket_alergi'	=> $rs->fields['ket_alergi'],
			
			'Berat_Badan'=>$base->getLang('Berat Badan'),
			'Tinggi_Badan'=>$base->getLang('Tinggi Badan'),
			'BMI'=>$base->getLang('BMI'),
			'B/P'=>$base->getLang('B/P'),
			'PR/Min'=>$base->getLang('HR/Min'),
			'RR'=>$base->getLang('RR'),
			'Temperatur'=>$base->getLang('Temperatur'),
			'Alergi'=>$base->getLang('Alergi'),
			'Obat_Alergi'=>$base->getLang('Obat_Alergi'),
			'General_Info'=>$base->getLang('General Info'),
			'Obat_Alergi'=>$base->getLang('Obat Alergi'),
			'Ya'=>$base->getLang('Ya'),
			'Tidak'=>$base->getLang('Tidak'),
			'Simpan'=>$base->getLang('Simpan'),
			'keterangan_alergi'	=>$base->getLang('Keterangan Alergi'),
			'VREGPID'=>$regpid,
			'VGENID'=>$genid,
			'vshow' => $vshow,
			'Form_Input_General_Info'=>$base->getLang('Form Input General Info'),
			
			'Next_Vacc'=>$base->getLang('Imunisasi Selanjutnya'),
            'keluhan_pasien'=>$base->getLang('SOAP Perawat (diisi sesuai dengan Subjective, Objective,Assessment,Planning)'),
			'Vacc_Type'=>$base->getLang('Jenis Imunisasi '),
			'KETERANGAN_BADAN'	=> $base->getLang('Keterangan Tubuh'),
			'vket_badan'	=> $rs->fields['ket_tubuh'],
			
			'Haid Pertama'		=>	$base->getLang('Haid Pertama'),
			'Haid Terakhir'		=>	$base->getLang('Haid Terakhir'),
			'vfirst_date_haid'	=>	($rs->fields['first_date']!='')?$rs->fields['first_date']:'',
			'vlast_date_haid'	=>	($rs->fields['last_date']!='')?$rs->fields['last_date']:'',
			'vnext_vacc'		=>	($rs->fields['next_vaccination']!='')?$rs->fields['next_vaccination']:'',
			'vnone_haid'		=>	($vsex=='f')?'':'none',
            'VVACC_ANAK'        =>  $cb_vacc_anak,
            'VVACC_DEWASA'      =>  $cb_vacc_dewasa,
            'Anak'              =>  $base->getLang('Anak'),
            'Dewasa'            =>  $base->getLang('Dewasa'),
			'CHK_ISANAK1'              =>  ($rs->fields['is_anak']=='t')?'checked="checked"':'',
            'CHK_ISANAK2'              =>  ($rs->fields['is_anak']=='f' OR $rs->fields['is_anak']=='')?'checked="checked"':'',
            'DISP_ISANAK1'             =>  ($rs->fields['is_anak']=='t')?'':'none',
            'DISP_ISANAK2'             =>  ($rs->fields['is_anak']=='t')?'none':'',
            'vminum'             =>  ($rs->fields['minum']=='')?'':$rs->fields['minum'],
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
            'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'VAKSES' => $akses_halaman,
				));

	    $this->tpl = $tpl;

	}


  	function sub_perawat_pengkajian_old($base)/*{{{*/
	{
		
		$tpl = $base->_get_tpl('rajal_pengkajian_perawat_menu.html');
		//$person = new person($base,'none');
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');
	    $default = $this->get_var('default');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

	    $sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date, TO_CHAR(A.next_vaccination,'DD-MM-YYYY') as nextvacc
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		$sql2="select * from asesmen_awal_rajal where regpid = '$regpid' ";
		$rs2=$base->dbquery($sql2);
		if($rs->fields['genid']=='')
			$genid=-1;
		else
			$genid=$rs->fields['genid'];
	   
		$vacc_anak = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_anak IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_anak = $rs_vacc->getMenu2('vacc_anak',$vacc_anak,true,false,0,'id="vacc_anak" class="textbox" style="display:{DISP_ISANAK1}"');
        $vacc_dewasa = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_dewasa IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_dewasa = $rs_vacc->getMenu2('vacc_dewasa',$vacc_dewasa,true,false,0,'id="vacc_dewasa" class="textbox" style="display:{DISP_ISANAK2}"');

		
		$tpl->assign(array(
			
			
			'alergi1'=>($rs->fields['alergi']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'weight1'=>$rs->fields['weight'],
			'height_21'=>$rs->fields['height'],
			'bmi1'=>$rs->fields['bmi'],
			'bp1'=>$rs->fields['bp'],
			'pr1'=>$rs->fields['pr'],
			'rr1'=>$rs->fields['rr'],
			'temperature1'=>$rs->fields['temperatur'],
			'obat_alergi1'=>$rs->fields['obt_alergi'],
			'head_circumference'=>$rs->fields['head_circumference'],
			
			'alergi'=>$rs->fields['alergi'],
			'weight'=>$rs->fields['weight'],
			'height_2'=>$rs->fields['height'],
			'bmi'=>$rs->fields['bmi'],
			'bp'=>$rs->fields['bp'],
			'pr'=>$rs->fields['pr'],
			'rr'=>$rs->fields['rr'],
			'temperature'=>$rs->fields['temperatur'],
			'obat_alergi'=>$rs->fields['obt_alergi'],
			'vnextvacc'	=>$rs->fields['nextvacc'],
            'vkeluhan_pasien'	=>$rs->fields['keluhan_pasien'],	
			'vvacctype'	=>$rs->fields['vaccination'],
			'vketerangan_alergi' => $rs->fields['ket_alergi'],
			'vket_alergi'	=> $rs->fields['ket_alergi'],
			
			'Berat_Badan'=>$base->getLang('Berat Badan'),
			'Tinggi_Badan'=>$base->getLang('Tinggi Badan'),
			'BMI'=>$base->getLang('BMI'),
			'B/P'=>$base->getLang('B/P'),
			'PR/Min'=>$base->getLang('HR/Min'),
			'RR'=>$base->getLang('RR'),
			'Temperatur'=>$base->getLang('Temperatur'),
			'Alergi'=>$base->getLang('Alergi'),
			'Obat_Alergi'=>$base->getLang('Obat_Alergi'),
			'General_Info'=>$base->getLang('General Info'),
			'Obat_Alergi'=>$base->getLang('Obat Alergi'),
			'Ya'=>$base->getLang('Ya'),
			'Tidak'=>$base->getLang('Tidak'),
			'Simpan'=>$base->getLang('Simpan'),
			'keterangan_alergi'	=>$base->getLang('Keterangan Alergi'),
			'VREGPID'=>$regpid,
			'VGENID'=>$genid,
			'vshow' => $vshow,
			'Form_Input_General_Info'=>$base->getLang('Form Input General Info'),
			
			'Next_Vacc'=>$base->getLang('Imunisasi Selanjutnya'),
            'keluhan_pasien'=>$base->getLang('SOAP Perawat (diisi sesuai dengan Subjective, Objective,Assessment,Planning)'),
			'Vacc_Type'=>$base->getLang('Jenis Imunisasi '),
			'KETERANGAN_BADAN'	=> $base->getLang('Keterangan Tubuh'),
			'vket_badan'	=> $rs->fields['ket_tubuh'],
			
			'Haid Pertama'		=>	$base->getLang('Haid Pertama'),
			'Haid Terakhir'		=>	$base->getLang('Haid Terakhir'),
			'vfirst_date_haid'	=>	($rs->fields['first_date']!='')?$rs->fields['first_date']:'',
			'vlast_date_haid'	=>	($rs->fields['last_date']!='')?$rs->fields['last_date']:'',
			'vnext_vacc'		=>	($rs->fields['next_vaccination']!='')?$rs->fields['next_vaccination']:'',
			'vnone_haid'		=>	($vsex=='f')?'':'none',
            'VVACC_ANAK'        =>  $cb_vacc_anak,
            'VVACC_DEWASA'      =>  $cb_vacc_dewasa,
            'Anak'              =>  $base->getLang('Anak'),
            'Dewasa'            =>  $base->getLang('Dewasa'),
			'CHK_ISANAK1'              =>  ($rs->fields['is_anak']=='t')?'checked="checked"':'',
            'CHK_ISANAK2'              =>  ($rs->fields['is_anak']=='f' OR $rs->fields['is_anak']=='')?'checked="checked"':'',
            'DISP_ISANAK1'             =>  ($rs->fields['is_anak']=='t')?'':'none',
            'DISP_ISANAK2'             =>  ($rs->fields['is_anak']=='t')?'none':'',
            'vminum'             =>  ($rs->fields['minum']=='')?'':$rs->fields['minum'],
				));
		

	    
		$this->tpl = $tpl;
	}

	function sub_perawat_pengkajian_anak($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('perawat_pengkajian_anak.html');
		$tpl->assign(array(
	        'Pengkajian Anak'=> $base->getLang('Pengkajian Anak'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}

	function sub_perawat_pengkajian_dewasa($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('perawat_pengkajian_dewasa.html');
		$tpl->assign(array(
	        'Pengkajian Dewasa'=> $base->getLang('Pengkajian Dewasa'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}

	function sub_catatan_terintegrasi_pengkajian_delete($base)/*{{{*/
	{

		$id 			= $this->get_var('id');
		$soap_perawat 	= $this->get_var('soap_perawat');
		$regpid 		= $this->get_var('regpid');
		$pid 			= $this->get_var('pid');
		$id_user 		= $_SESSION['userdata']->pid;
		$base->db->begintrans();

		if($soap_perawat =='t' ){
			$ok = $base->dbQuery("INSERT INTO ops_diagnosa_perawat_backup SELECT (select nextval('ops_diagnosa_perawat_backup_odpbid_seq')) as odpbid,*,".$id_user." AS delete_id, now() AS delete_time FROM ops_diagnosa_perawat a WHERE a.odpid = '".$id."'");

			$ok = $base->dbQuery("DELETE FROM ops_diagnosa_perawat WHERE odpid = '".$id."'");

		}else{
			$ok = $base->dbQuery("INSERT INTO ops_diagnosa_backup SELECT (select nextval('ops_diagnosa_backup_odbid_seq')) as odbid,*,".$id_user." AS delete_id, now() AS delete_time FROM ops_diagnosa WHERE odid = '".$id."'");

			$ok = $base->dbQuery("DELETE FROM ops_diagnosa WHERE odid = '".$id."'");
		}

		if( !$ok || $base->db->debug == true)
		{
			$base->db->rollBackTrans();
			$msg = 'Tidak Bisa Dihapus !!!';
			$url = '';
			echo "1;$msg;$url;";
			die;
		
		}else{				
		
			$base->db->commitTrans();
			$msg = 'Data Berhasil Dihapus !';
			$url = '?mod=rajal_pengkajian&cmd=catatan_terintegrasi_pengkajian&page=catatan_terintegrasi_pengkajian&regpid='.$regpid.'&pid='.$pid.'&tipe=2&'.MYSID;
			$msg = '';
			echo "0;$msg;$url;";
			die;				
		
		}
		
		return true;
		die;

	}

	function sub_perawat_pengkajian_kebidanan($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('perawat_pengkajian_kebidanan.html');
		$tpl->assign(array(
	        'Pengkajian Kebidanan'=> $base->getLang('Pengkajian Kebidanan'),
	        'SID'=> MYSID
	    ));
		$this->tpl = $tpl;
	}	

	function sub_catatan_terintegrasi_pengkajian($base)/*{{{*/
	{

		#if($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('catatan_terintegrasi_pengkajian.html');
		$tpl->defineDynamicBlock('soap');
		$tpl->defineDynamicBlock('list_icd');

		if($base->db->debug){
			//echo "<pre>";
			// print_r($this->S);
			//echo "</pre>";
		}

		$d 		= new dateparse;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid',$base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=".$regpid));
		$lihat = $this->get_var('lihat');
		$date = date('Y-M-d',time());
		$time = date('H:i',time());

		$tpl->assign(array(
			'Catatan Terintegrasi'=>$base->getLang('Catatan Terintegrasi'),
			'vregpid' => $regpid,
			'vpid' => $pid,
			'vsoap_entry'=>$base->getLang('Dokter'),
			'vdate'=>$date,
			'vjam'=>$time,
			'vsubjective'=>'-',
			'vobjective'=>'-',
			'vassesment'=>'-',
			'vplanning'=>'-',
			'vinstruksi'=>'-',
			'VLEGEND'	=> '-',
			));

		$doctor_name = $base->dbgetone("SELECT p.name_real FROM regpatient reg left join person p on (reg.doctor_id=p.pid) where reg.regpid=$regpid ");
		// $sql = "SELECT a.*,to_char(a.tanggal,'DD-MM-YYYY') as tgl,to_char(a.tanggal,'HH24:MI') as jam FROM patient_igd_catatan a WHERE a.regpid=$regpid";
		/*
		$sql = "SELECT dia.regpid,dia.subjective,dia.objective,dia.assesment,dia.planning,dia.is_perawat
					  ,CASE WHEN (dia.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  doctor_name
					  ,CASE WHEN (dia.is_perawat is true )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  nurse_name
					  ,dia.doctor_id,dia.create_id,dia.create_time
					  ,to_char(dia.create_time,'DD-MM-YYYY') as tgl,to_char(dia.create_time,'HH24:MI') as jam
					  ,CASE WHEN (dia.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia.regpid) END as instruksi
				 FROM ops_diagnosa dia 
				WHERE dia.regpid=$regpid";
		*/

		$addsql = '';
		
		if($lihat==''){

			$addsql = ' AND soap_rajal.regpid='.$regpid.'';

		}else{

			$addsql = ' AND soap_rajal.pid='.$pid.'';

		}		

		$sql = "SELECT * FROM (SELECT dia.odid AS id, dia.regpid,dia.subjective,dia.objective,dia.assesment,dia.planning,dia.is_perawat
					  ,CASE WHEN (dia.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  doctor_name
					  ,CASE WHEN (dia.is_perawat is true )THEN (select p.name_real from person p where p.pid=dia.doctor_id)  ELSE '' END as  nurse_name
					  ,dia.doctor_id,dia.create_id,dia.create_time
					  ,to_char(dia.create_time,'DD-MM-YYYY') as tgl,to_char(dia.create_time,'HH24:MI') as jam
					  ,CASE WHEN (dia.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia.regpid) END as instruksi
                      ,false AS soap_perawat, regis.pid
				 FROM ops_diagnosa dia JOIN regpatient regis ON (dia.regpid = regis.regpid)
				--WHERE dia.regpid=$regpid  

				UNION ALL

				SELECT dia_perawat.odpid AS id, dia_perawat.regpid,dia_perawat.subjective,dia_perawat.objective,dia_perawat.assesment,dia_perawat.planning,dia_perawat.is_perawat
									  ,CASE WHEN (dia_perawat.is_perawat is false )THEN (select p.name_real from person p where p.pid=dia_perawat.doctor_id)  ELSE '' END as  doctor_name
									  ,(select p.name_real from person p where p.pid=dia_perawat.create_id)  as  nurse_name
									  ,dia_perawat.doctor_id,dia_perawat.create_id,dia_perawat.create_time
									  ,to_char(dia_perawat.create_time,'DD-MM-YYYY') as tgl,to_char(dia_perawat.create_time,'HH24:MI') as jam
									  ,CASE WHEN (dia_perawat.is_perawat is true )THEN (select pin.instruksi from patient_igd_nurse pin where pin.regpid=dia_perawat.regpid) ELSE (select pid.instruksi from patient_igd_doctor pid where pid.regpid=dia_perawat.regpid) END as instruksi
								 	  ,true AS soap_perawat, regis_perawat.pid	
				                 FROM ops_diagnosa_perawat dia_perawat JOIN regpatient regis_perawat ON (dia_perawat.regpid = regis_perawat.regpid)
				                 
				--WHERE dia_perawat.regpid=$regpid

				ORDER BY create_time) AS soap_rajal WHERE 1=1 ".$addsql."";


		$rs = $base->dbQuery($sql);

		$display_hapus = 'none;';

		if($rs->EOF){

			$tpl->assign(array(
				'soap' => '<tr><td colspan=2 align=center>Data Tidak Ditemukan</td></tr>',
			));

		}else{
			while(!$rs->EOF){

				if($_SESSION['userdata']->is_admin=='t' || $_SESSION['userdata']->pid=='1'){
					$display_hapus = '';
				}else{
					$display_hapus = 'none;';
				}

				$tpl->assignDynamic('soap',array(
					'VTANGGAL'=>$rs->fields['create_time'],
					'vsubjective' 	=> nl2br($rs->fields['subjective']),
					'vobjective'	=> nl2br($rs->fields['objective']),
					'vassesment' 	=> nl2br($rs->fields['assesment']),
					'vplanning'		=> nl2br($rs->fields['planning']),
					'vdate'			=> $d->dbtstamp2stringina($rs->fields['tgl']),
					'vjam' 			=> $rs->fields['jam'],
					'vsoap_entry' 	=> ($rs->fields['soap_perawat']=='t')?$rs->fields['nurse_name']:$rs->fields['doctor_name'],
					'VWARNA' 		=> ($rs->fields['soap_perawat']=='t')?'#FFCEFF':'',
					'VLEGEND' 		=> ($rs->fields['soap_perawat']=='t')?'Perawat':'Dokter',
					'VID' 			=> $rs->fields['id'],
					'VSOAP_PERAWAT' => $rs->fields['soap_perawat'],
					'vinstruksi'	=> $rs->fields['instruksi'],
					'VDISP_HAPUS'	=> $display_hapus,
					));

			
				$tpl->parseConcatDynamic('soap');
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}

	function sub_resep_elektronik_pengkajian($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('resep_elektronik_pengkajian.html');
  		$d 		= new dateparse;
  		$asal = 'billed';
			$regpid=@intval($this->get_var('regpid'));
			$kode_obat=$this->get_var('kode_obat');
			$nama_obat=$this->get_var('nama_obat');
			$satuan=$this->get_var('satuan');
			$popup=$this->get_var('popup');
			$ruang=$this->get_var('ruang');
			//$doc_id = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=".$regpid); 
			$penrek = $this->get_var('penrek');
			$pid = @intval($this->get_var('pid'));
            $type_data = $this->get_var('type_data'); //2 => untuk resep RJ, 3 => untuk resep RI

			if($penrek=='') $tpl->assign('none', '');
			else $tpl->assign('none', 'none');
			if($popup=='t'){
				$pop_up='';
			}else{
				$pop_up='none';
			}
			
			$tpl->defineDynamicBlock('rowd');
	  		$tpl->assign(
	  			array(
	  				'Judul_Baru'	=> $base->getlang('Pemakaian Obat dan Alkes'),
					'Judul_Daily'	=> $base->getlang('Resep Elektronik'),
					'VALDADOS'      => $valdados,
					'KODEITEM'		=> $base->getlang('Kode Obat'),
					'NAMAITEM'		=> $base->getlang('Nama Obat'),
					'TOTBERI'		=> $base->getlang('Total Jml Obat'),
					'DIBERI'		=> $base->getlang('Jml Obat Diberi'),
					'STATUS'		=> $base->getlang('Status'),
					'SATUAN'		=> $base->getlang('Satuan'),
					'VSIGNA'		=> $base->getlang('Signa'),
		            'ACTION'		=> $base->getlang('ACTION'),
					'NO'		    => $base->getlang('No'),
					'POPUP'		    => $pop_up,
					'TANGGAL'	    => $base->getlang('Tanggal'),
					'VREGPID'	    => $regpid,
					'VPID'		    => $pid ,
					'NORES'		    => $base->getlang('Nomor Resep'),
					'DOKTER'	    => $base->getlang('Dokter'),
					'FUNCTION'	    => $base->getlang('Fungsi'),
					'USER'		    => $base->getlang('User Input'),
					'OBAT'		    => $base->getlang('Obat'),
		            		'VTYPE_DATA'    => $type_data,
					'tampil_rajal'	=> ($type_data=='2')?"":'style="display:none;"',
					'tampil_inap'   => ($type_data=='3')?"":'style="display:none;"',
	  			));

			
			

			$sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid";
			$rsrr = $base->dbquery($sqlr);
			$jml = $rsrr->fields['jml'];
			if ($jml>0)
			{  
				$sqld = "SELECT td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, td.is_draft, td.kode_dr ,

				(case when td.resep_manual <>'' then 
				 '<u><b>RESEP RACIKAN : </b></u><br>' ||' '|| td.resep_manual ||' <br>'
				 	else '' end) as resep_manual


						 FROM transaksi_daily td 
                         INNER JOIN regpatient rp ON(rp.regpid=td.noreg)
						 WHERE td.noreg=$regpid 
						 --AND rp.is_discharged='t'
						 ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
						 
				$rsrd = $base->dbquery($sqld);
				$no = 0; 
				$noresep = "";
                
                if(($_SESSION['userdata']->pid==$rsrd->fields['kode_dr']) OR ($_SESSION['userdata']->is_admin='t'))
                    $editable ='yes';
                else
                    $editable ='no';
                    
				while(!$rsrd->EOF)
				{
					 $no++;
					 $edit_d    = '<img src="images/edit.gif" border="0" title="Edit Resep Elekronik" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');" style="cursor: pointer;">';
					 $hapus_d   = '<img src="images/mark1.gif" border=0 title="Hapus Resep Elekronik" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');" style="cursor: pointer;">';
					 $fungsi_d  = $edit_d." &nbsp; ".$hapus_d;
                     
					if($rsrd->fields['is_draft']=='f'){
						$fungsi_d = "";
					} 
                    //filter ini jangan ditukar posisinya sama filter di atas yah :D
                    if($editable=='no')
                    {
                        $fungsi_d = "";
                    }   
                    
					if ($rsrd->fields["is_confirmed"] == "t")
					{
						$is_confirm = "yes";
					}                    
					else
					{
						$is_confirm = "no";
					}

					// /detail obat
					$sql = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user
							, f.*, sg.sdesc, sg.scode, td.resep_manual, bar.komposisi, gbar.golongan
						 FROM transaksi_daily td
		                 INNER JOIN transaksi_daily_d f ON(td.kode_trans = f.kode_trans)
		                 LEFT JOIN signa sg ON(sg.scode=f.signa AND sg.type='1')
		                 JOIN mst_barang bar ON (f.kode_brg = bar.kode_brg)
		                 JOIN mst_golongan gbar ON (bar.kode_golbrg = gbar.kode_golongan)
						 WHERE td.noreg=$regpid AND td.kode_trans=".$rsrd->fields['kode_trans']."
						 ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
//						echo '<pre>'.$sql.'</pre>';
					$rs_detail = $base->dbquery($sql);

					$detail_obat = array();
		    			while(!$rs_detail->EOF)
		    			{
		    				$detail_obat[] = '- '.$rs_detail->fields['nama_barang'];
		    				$rs_detail->moveNext();
		    			}
		    			#print_r($treatment);
		    		$det_obat = '<pre>'.$rsrd->fields['resep_manual'].'</pre><br><u><b>RESEP :</b></u><br> '. implode('<br>',$detail_obat);
		
					$tpl->assignDynamic('rowd',array(
    					'VNORES_D'	       => $rsrd->fields['no_resep'],
    					'VNO_D'		       => $no,
    					'DATE_D'	       => $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
    					'VUSER_D'          => $rsrd->fields['nama_user'], 
    					'VDOKTER_D'	       => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
    					'VFUNC_D'	       => $fungsi_d,
    					'ROWID_D'		   => $rsrd->fields['kode_trans'],
    					'LOCATIONEDIT_D'   => '?mod=patient_outpatient_resep_noheader&cmd=resep_daily&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'LOCATIONDEL_D'    => '?mod=patient_outpatient_resep_noheader&cmd=delete_exist_trans&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'LOCATIONDETAIL_D' => '?mod=patient_outpatient_resep_noheader&cmd=detail_resep&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
    					'ISCONFM_D'        => "yes",//$is_confirm,
                        'VSTATUS'          => ($rsrd->fields['is_draft']=='t')?"Save Draft":"Save Final",
                        'VOBAT'			   => $det_obat,
					));
				$tpl->parseConcatDynamic('rowd');
				$rsrd->moveNext();
			
			}
		}
		else
		{
			 $tpl->assign(array(
			 'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
			 ));
		}

		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_act_rajal_dokter_pengkajian($base)/*}}}*/
	{
		#$base->db->debug=true;
		#if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		$url_canvas = $this->get_var('url_canvas');

		$patient_icd 	= json_decode($this->P['icd_selected']);
		$create_id 		= $_SESSION['userdata']->pid;
		$soap_data 		= $_SESSION['soap_sess'][$regpid];
		$datenow 		= date('Y-m-d H:i:s', time());

		// 	$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");
			$doctor_id = $_SESSION['userdata']->pid;


		if($base->db->debug){
			echo "<pre>";
			print_r($this->P);
			print_r($soap_data);
			echo "</pre>";
		}
		
		#echo count($patient_icd) ;

		$sql_i[]  = "DELETE FROM patient_icd WHERE regpid=$regpid ";
		foreach ($patient_icd as $k => $v) {
			$icd_pasien = explode(';', $v->$k);

			$icdid 		= $icd_pasien[0];
			$kode 		= $icd_pasien[1];
			$status 	= $icd_pasien[2];
			$is_utama 	= $icd_pasien[3];

			$sql_i[]    = "INSERT INTO patient_icd(regpid, icdid, status, is_utama, create_id) VALUES($regpid, $icdid, '$status', '$is_utama', $create_id)"; 	
		}

		// for($x=0;$x<count($patient_icd);$x++)
		// {
		// 	#echo 'test';
		// 	$icdid 		= $patient_icd[$x]->icdid;
		// 	$kode 		= $patient_icd[$x]->kode;
		// 	$status 	= $patient_icd[$x]->status;
		// 	$is_utama 	= ($patient_icd[$x]->is_tambahan==true)?'f':'t';
		// 	$sql_i[] 		= "INSERT INTO patient_icd(regpid,icdid,status,is_utama,create_id) VALUES($regpid,$icdid,'$status','$is_utama',$create_id)"; 	
		// }
		if($base->db->debug){
			echo "<pre>";
			print_r($sql);
			echo "</pre>";
		}

		$data = $this->P;
		// $data = $this->Q; // get
		unset($data['edit_form']);
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = 'now()';
		if($mode == 'insert') $data['create_id'] = $_SESSION['userdata']->pid;

		$base->db->beginTrans();

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_igd_doctor WHERE 1=2" : "SELECT * FROM patient_igd_doctor WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = ($mode == 'insert') ? $base->db->getInsertSQL($rs,$data) : $base->db->getUpdateSQL($rs,$data);
		$ok = $base->dbQuery($sqli);
		foreach($sql_i as $k=>$v)
		{
		   if(!$ok)break;
		   $ok=$base->dbquery($v);
		}

		# SOAP
		$diagnosa = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$soap_data['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$soap_data['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$soap_data['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$soap_data['diagnosa_p'].'</td></tr></table>';

		 if($soap_data['diagnosa_s'] =='' && $soap_data['diagnosa_o'] =='' && $soap_data['diagnosa_a'] =='' && $soap_data['diagnosa_p'] =='')
        {
        	# no action 	
		}else{
			//$base->db->debug = true;
	    	$newodid = $base->dbGetOne("select nextval('ops_diagnosa_odid_seq')");
			$record['odid'] 	  			= $newodid;
			$record['regpid'] 	  			= 	$regpid;	  
			$record['diag_date']   			= 	$datenow;	  
			$record['referrer_diag_date']   = 	$datenow;	  
			$record['resep']			    = 	$this->get_var('textarea_2');	  
			$record['doctor_id']   			= 	$doctor_id;
			$record['create_id']   			= 	$_SESSION['userdata']->pid;
			$record['diagnosa'] 			= 	$diagnosa;	  
			$record['subjective'] 			= 	$soap_data['diagnosa_s'];	  
			$record['objective']  			= 	$soap_data['diagnosa_o'];	  
			$record['assesment']  			= 	$soap_data['diagnosa_a'];	  
			$record['planning']   			= 	$soap_data['diagnosa_p'];	  
			$record['img']   				= 	$url_canvas;	  
            $sql_d = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            $rs_d = $base->dbquery($sql_d);
            $newsql = $base->db->getInsertSQL($rs_d,$record);
            $ok = $base->dbquery($newsql);	

            unset($_SESSION['soap_sess'][$regpid]);		
        }

		# if debug or error
		if($base->db->debug || !$ok)
		{
			$base->db->rollBackTrans();
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			die("die");
		}

		$base->db->commitTrans();

		// return $this->sub_dokter_pengkajian($base);
		if($ok){
		  die("<script>window.location.replace('?mod=rajal_pengkajian&cmd=dokter_pengkajian&page=dokter&regpid=".$regpid."&pid=".$pid."');</script>");
		}
	}/*}}}*/

	function sub_resume_rawat_jalan_old ($base) /*{{{*/
	{
		// $base->db->debug = true;

		$d = New DateParse;
		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $regpid = $this->get_var('regpid', 0);
	    $pid = $this->get_var('pid', 0);
	    $page = $this->get_var('page');
	    $default = $this->get_var('default');
	    $is_print = $this->get_var('is_print');
	    $alid = $this->get_var('alid');
        $adlid = $this->get_var('adlid');

		if ($is_print == 't')
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan_print.html');
		elseif ($is_print == 's')
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan_satu_print.html');
		else
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan.html');

		$sql = "SELECT a.*, b.regpid, b.current_dept_nr, c.name_formal, c.did
				FROM resume_rawat_jalan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN department c ON c.did = b.current_dept_nr
				WHERE a.regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		$sql1 = "SELECT a.*, b.regpid, b.current_dept_nr, c.name_formal, c.did
				FROM resume_rawat_jalan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				INNER JOIN department c ON c.did = b.current_dept_nr
				WHERE a.pid = ".$pid;
		$rs1 = $base->dbQuery($sql1);

		$sql2 = "SELECT a.name_real AS doctor, a.pid FROM person a, emp b WHERE a.is_doctor = 't' AND a.pid = b.pid ORDER BY a.name_real";
        $rs2 = $base->dbQuery($sql2);

		if ($rs->EOF)
		{
			// S: Jika Add New, Untuk Diagnosa, Medika Mentosa Dan Tindakan / Operasi Ambil Dari Data Inputan Pasien
			$sqld = "SELECT aa.kode, aa.nama, aa.regpid
					FROM (SELECT 1 AS kode, subjective AS nama, regpid
						FROM ops_diagnosa

						UNION

						SELECT 2 AS kode, a.nama_barang AS nama, b.noreg AS regpid
						FROM transaksi_d a, transaksi b
						WHERE b.kode_trans = a.kode_trans AND a.not_billed = 'f'

						UNION

						SELECT 3 AS kode, b.tdkname AS nama, a.regpid
						FROM patient_tindakan a, poly_tdk_list b
						WHERE b.ptiid = a.ptiid AND b.is_konsul = 'f'

						UNION

						SELECT 4 AS kode, c.tdkname AS nama, b.regpid
						FROM or_order_tdk a, or_order b, or_tindakan c
						WHERE b.ooid = a.ooid AND c.otdkid = a.otdkid) aa
					WHERE aa.regpid = $regpid
					ORDER BY aa.kode, aa.nama";
			$rsd = $base->dbQuery($sqld);

			$diagnosa_a = $medika_mentosa = $tindakan_operasi = '';
			while (!$rsd->EOF)
			{
				$kode = $rsd->fields['kode'];

				if ($kode == 1)
				{
					if ($mulai) $br = "\n";

					$diagnosa_a .= $br."- ".$rsd->fields['nama'];
					$mulai = true;
				}
				elseif ($kode == 2)
				{
					if ($mulai2) $br2 = "\n";

					$medika_mentosa .= $br2."- ".$rsd->fields['nama'];
					$mulai2 = true;
				}
				elseif ($kode == 3 || $kode == 4)
				{
					if ($mulai3) $br3 = "\n";

					$tindakan_operasi .= $br3."- ".$rsd->fields['nama'];
					$mulai3 = true;
				}

				$rsd->MoveNext();
			}
			// E: Jika Add New, Untuk Diagnosa, Medika Mentosa Dan Tindakan / Operasi Ambil Dari Data Inputan Pasien

			$tpl->assign(array(
				'display_print'		=> 'none',
				'VSUBMIT'			=> 'SUBMIT',
				'DISABLED'			=> '',
				'display_edit'		=> 'none',
				'display'			=> '',
				'vmode'				=> 'add',
				'dokter'			=> "",
				'tgl'				=> $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid),
				'jam'				=> $base->dbGetOne("SELECT TO_CHAR(reg_date, 'HH24:MI') FROM regpatient WHERE regpid = ".$regpid),
				'CHKRAJAL'			=> '',
				'CHKRANAP'			=> '',
				'riwayat_ri'		=> '',
				'riwayat_rj'		=> '',
				'diagnosa'			=> $diagnosa_a,
				'medika_mentosa'	=> $medika_mentosa,
				'tindakan_operasi'	=> $tindakan_operasi,
				'SID'				=> MYSID,
			));
		}
		else
		{
			$tpl->assign(array(
				'SID'				=> MYSID,
				'display_print'		=> '',
				'VSUBMIT'			=> 'EDIT',
				'DISABLED'			=> 'disabled',
				'display_edit'		=> '',
				'display'			=> 'none',
				'vmode'				=> 'edit',
				'dokter'			=> $base->dbGetOne("SELECT nama FROM list_dokter WHERE pid = ".$rs->fields['dokter_id']),
				'tgl'				=> date('d-m-Y', strtotime($rs->fields['tanggal'])),
				'jam'				=> $rs->fields['jam'],
				'CHKRAJAL'			=> $rs->fields['riwayat'] == 't' ? 'checked="checked"' : '',
				'CHKRANAP'			=> $rs->fields['riwayat'] == 't' ? '' : 'checked="checked"',
				'riwayat_ri'		=> $rs->fields['riwayat'] == 't' ? '<img src="images/ceklist.gif" />' : '',
				'riwayat_rj'		=> $rs->fields['riwayat'] == 't' ? '' : '<img src="images/ceklist.gif" />',
				'diagnosa'			=> $rs->fields['diagnosa'],
				'medika_mentosa'	=> $rs->fields['medika_mentosa'],
				'tindakan_operasi'	=> $rs->fields['tindakan_operasi'],
			));

			$disabled = 'disabled';
		}

		$tpl->defineDynamicBlock('row');
		$riwayat_alergi = "";
		while (!$rs1->EOF)
		{
			$riwayat_alergi .= $rs1->fields['riwayat_alergi'].",";

			$tpl->assignDynamic('row', array(
				'dokter'			=> $base->dbGetOne("SELECT nama FROM list_dokter WHERE pid = ".$rs1->fields['dokter_id']),
				'tgl'				=> date('d-m-Y', strtotime($rs1->fields['tanggal'])),
				'jam'				=> $rs1->fields['jam'],
				'klinik'			=> $rs1->fields['name_formal'],
				'riwayat_ri'		=> $rs1->fields['riwayat'] == 't' ? '<img src="images/ceklist.gif" />' : '',
				'riwayat_rj'		=> $rs1->fields['riwayat'] == 't' ? '' : '<img src="images/ceklist.gif" />',
				'diagnosa'			=> $rs1->fields['diagnosa'],
				'medika_mentosa'	=> $rs1->fields['medika_mentosa'],
				'tindakan_operasi'	=> $rs1->fields['tindakan_operasi'],
				'riwayat_alergi'	=> $rs1->fields['riwayat_alergi'],
			));

			$tpl->parseConcatDynamic('row');
			$rs1->MoveNext();
		}

		$sqla = "SELECT a.addr_str1, a.contact_ph_nr, a.name_real, a.name_marga, a.name_family, a.sex, a.addr_str, a.addr_zip, a.addr_city,
					a.kabupaten, a.date_birth, b.*, AGE(a.date_birth) AS usia, a.vip_position, b.doctor_id
				FROM person a, regpatient b
				WHERE a.pid = b.pid AND b.regpid = ".$regpid;
		$rsa = $base->dbQuery($sqla);

		$usia = $rsa->fields['usia'];
		$usia = str_replace('years', 'tahun', $usia);
		$usia = str_replace('mons', 'bulan', $usia);
		$usia = str_replace('days', 'hari', $usia);
		$doctor_id = $rs->fields['dokter_id'] == '' ? $rsa->fields['doctor_id'] : $rs->fields['dokter_id'];

		$tpl->assign(array(
			'VREGPID'				=> $regpid,
			'VPID'					=> $pid,
			'VALID'					=> $alid,
			'VADLID'				=> $adlid,
			'VDOCTOR' 				=> $rs2->getMenu2('dokter_id', $doctor_id, false, false, 0, 'class="textbox" '.$disabled.' id="dokter"'),
			'klinik'				=> $base->dbGetone("SELECT get_department_name(current_dept_nr) AS did FROM regpatient WHERE regpid = ".$regpid),
			'riwayat_alergi'		=> $rs->fields['riwayat_alergi'],
			'NAMA_PASIEN' 			=> $rsa->fields['name_real'],
			'NORM' 					=> $this->get_medical_record_id($pid),
			'TGL_LAHIR'     		=> $d->dbtstamp2string($rsa->fields['date_birth']),
			'UMUR'					=> $usia,
			'riwayat1'				=> $riwayat_alergi,
			'DISTTDPEN'				=> $rs->fields['ttd_pentablet'] == "" ? '' : 'none',
			'TTD_IMAGE'				=> $rs->fields['ttd_pentablet'],
			'DISTTD'				=> $rs->fields['ttd_pentablet'] == "" ? 'none' : '',
		));

		$this->tpl = $tpl;
	}

	function sub_resume_rawat_jalan_act_old ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->BeginTrans();

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$alid = $this->get_var('alid');
        $adlid = $this->get_var('adlid');
        $login_id = $_SESSION['userdata']->pid;

		$data = array();
		$data['regpid']				= $regpid;
		$data['pid']				= $pid;
		$data['tanggal']			= $this->get_var('tgl');
		$data['jam'] 				= $this->get_var('jam');
		$data['klinik']				= $this->get_var('klinik');
		$data['riwayat_ri'] 		= $this->get_var('riwayat_ri');
		$data['riwayat_rj'] 		= $this->get_var('riwayat_rj');
		$data['diagnosa'] 			= $this->get_var('diagnosa');
		$data['medika_mentosa'] 	= $this->get_var('medika_mentosa');
		$data['tindakan_operasi']	= $this->get_var('tindakan_operasi');
		$data['riwayat_alergi']		= $this->get_var('riwayat_alergi');
		$data['dokter_id'] 			= $this->get_var('dokter_id');
		$data['ttd_pentablet'] 		= $this->get_var('diagnosa_pentablet');

		$sql = "SELECT * FROM resume_rawat_jalan WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			$adlid = $base->dbGetOne("SELECT NEXTVAL('askep_data_list_adlid_seq')");

			$data['create_id']	= $login_id;
			$data['modify_id']	= $login_id;
			$data['adlid'] 		= $adlid;

			$newsql = $base->db->GetInsertSQL($rs, $data);
		}
		else
		{
			$adlid = $base->dbGetOne("SELECT adlid FROM resume_rawat_jalan WHERE regpid = ".$regpid);

			$data['modify_time']	= 'NOW()';
			$data['modify_id']		= $login_id;
			$data['adlid'] 			= $adlid;

			$newsql = $base->db->GetUpdateSQL($rs, $data);
		}

		$ok = $base->dbQuery($newsql);

		if ($ok && $alid != '')
		{
			$data_triage['resume_rawat_jalan'] = $data;
			$data_askep = serialize($data_triage);

			$this->_saveDokumen($base, $pid, $regpid, $alid, $data_askep, $adlid);
		}

		$dataJson = array();

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Simpan Dokumen Sedang Didebug';

				die(json_encode($dataJson));
			}
			else
				die('DEBUG');
		}

		if (!$ok)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Dokumen Gagal Disimpan';
			}
			else
				$errmsg = $base->db->errormsg();
		}
		else
		{
			$base->db->CommitTrans();

			$dataJson['title']   	= 'Informasi';
			$dataJson['success']    = true;
            $dataJson['msg']        = 'Dokumen Berhasil Disimpan';
		}

		if ($alid != '')
            die(json_encode($dataJson));
		
		die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian_dokter&cmd=resume_rawat_jalan&page=resumerawatjalan&regpid=".$regpid."&pid=".$pid."');</script>");
	}

	function sub_resume_rawat_jalan ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$is_print = $this->get_var('is_print');
		$regpid = $this->get_var('regpid', 0);
	    $pid = $this->get_var('pid', 0);
	    $alid = $this->get_var('alid');
        $adlid = $this->get_var('adlid');
        $addSQL = " AND a.regpid = ".$regpid;

		if ($is_print == 't')
		{
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan_prn.html');
			$link_all = str_replace('is_print=t', 'is_print=s', $_SERVER['REQUEST_URI']);
			$prn_name = $base->getLang('Print Semua');
		}
		elseif ($is_print == 's')
		{
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan_prn.html');
			$link_all = str_replace('is_print=s', 'is_print=t', $_SERVER['REQUEST_URI']);
			$prn_name = $base->getLang('Print Hanya Registrasi Terakhir');
			$addSQL = " AND a.pid = ".$pid;
		}
		else
			$tpl = $base->_get_tpl('rajal_resume_rawat_jalan.html');

		$d = New DateParse;
		$tpl->defineDynamicBlock('row');
		$this->_infors($base, $tpl);

        $sql = "SELECT a.*
				FROM resume_rawat_jalan a
				INNER JOIN regpatient b ON b.regpid = a.regpid
				WHERE 1 = 1 $addSQL
				ORDER BY a.rrjid";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			// S: Jika Add New, Untuk Diagnosa, Medika Mentosa Dan Tindakan / Operasi Ambil Dari Data Inputan Pasien
			$sqld = "SELECT aa.kode, aa.nama, aa.regpid
					FROM (SELECT 1 AS kode, data AS nama, regpid
						FROM patient_alergi

						UNION

						SELECT 2 AS kode, b.kode || ' ' ||b.nama AS nama, a.regpid
						FROM patient_icd a, icd10 b
						WHERE b.icdid = a.icdid

						UNION

						SELECT 3 AS kode, a.nama_barang AS nama, b.noreg AS regpid
						FROM transaksi_d a, transaksi b
						WHERE b.kode_trans = a.kode_trans AND a.not_billed = 'f'

						UNION

						SELECT 4 AS kode, b.tdkname AS nama, a.regpid
						FROM patient_tindakan a, poly_tdk_list b
						WHERE b.ptiid = a.ptiid AND b.is_konsul = 'f') aa
					WHERE aa.regpid = $regpid
					ORDER BY aa.kode, aa.nama";
			$rsd = $base->dbQuery($sqld);

			$riwayat_alergi = $diagnosa = $medika_mentosa = '';
			while (!$rsd->EOF)
			{
				$kode = $rsd->fields['kode'];

				if ($kode == 1)
				{
					if ($mulai) $br = "\n";

					$riwayat_alergi .= $br."- ".$rsd->fields['nama'];
					$mulai = true;
				}
				elseif ($kode == 2)
				{
					if ($mulai2) $br = "\n";

					$diagnosa .= $br."- ".$rsd->fields['nama'];
					$mulai2 = true;
				}
				elseif ($kode == 3 || $kode == 4)
				{
					if ($mulai3) $br2 = "\n";

					$medika_mentosa .= $br2."- ".$rsd->fields['nama'];
					$mulai3 = true;
				}

				$rsd->MoveNext();
			}
			// E: Jika Add New, Untuk Diagnosa, Medika Mentosa Dan Tindakan / Operasi Ambil Dari Data Inputan Pasien

			$reg_date = $base->dbGetone("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);
			$tgl = date('d-m-Y', strtotime($reg_date));
			$jam = date('H:i', strtotime($reg_date));

			$cek_last_regpid = $base->dbGetone("SELECT MAX(regpid) FROM regpatient WHERE is_inpatient = 't' AND pid = $pid AND regpid != ".$regpid);
			if ($cek_last_regpid != '')
			{
				$sqli = "SELECT a.*, aa.kode, aa.nama, aa.regpid
						FROM regpatient a
						LEFT JOIN (
							SELECT 1 AS kode, b.kode || ' ' ||b.nama AS nama, a.regpid
							FROM patient_icd a, icd10 b
							WHERE b.icdid = a.icdid

							UNION ALL

							SELECT 2 AS kode, c.tdkname AS nama, b.regpid
							FROM or_order_tdk a, or_order b, or_tindakan c
							WHERE b.ooid = a.ooid AND c.otdkid = a.otdkid) aa ON a.regpid = aa.regpid
						WHERE a.regpid = $cek_last_regpid
						ORDER BY aa.kode, aa.nama";
				$rsi = $base->dbQuery($sqli);

				if (!$rsi->EOF)
				{
					$br = "\n";

					$riwayat_ranap = 'Tanggal Registrasi : '.date('d-m-Y', strtotime($rsi->fields['reg_date']));
					$riwayat_ranap .= $br.'Dokter : '.$this->_get_doctor_name($base, $rsi->fields['doctor_id']);
					$riwayat_ranap .= $br.$br.'Diagnosa : ';
					$tindakan_operasi = '';

					while (!$rsi->EOF)
					{
						$kode = $rsi->fields['kode'];

						if ($kode == 1)
						{
							if ($mulai) $br = "\n";

							$riwayat_ranap .= $br."- ".$rsi->fields['nama'];
							$mulai = true;
						}
						elseif ($kode == 2)
						{
							if ($mulai2) $br = "\n";

							$tindakan_operasi .= $br."- ".$rsi->fields['nama'];
							$mulai2 = true;
						}

						$rsi->MoveNext();
					}
				}
			}

			$doctor_id = $base->dbGetone("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
			$display_edit = 'none';
		}
		else
		{
			$no = 1;
			$riwayat_alergi_orig = $rs->fields['riwayat_alergi'];
			$tgl = date('d-m-Y', strtotime($rs->fields['tanggal']));
			$jam = date('H:i', strtotime($rs->fields['jam']));
			$diagnosa = $rs->fields['diagnosa'];
			$medika_mentosa = $rs->fields['medika_mentosa'];
			$riwayat_ranap = $rs->fields['riwayat_ri'];
			$tindakan_operasi = $rs->fields['tindakan_operasi'];
			$doctor_id = $rs->fields['dokter_id'];
			$keterangan = $rs->fields['keterangan'];

			while (!$rs->EOF)
			{
				if ($mulai) $br = "<br />";

				$riwayat_alergi_all .= $br.$riwayat_alergi_orig;
				$mulai = true;

				$tpl->assignDynamic('row',array(
		 			'VNO'				=> $no++,
					'riwayat_alergi'	=> nl2br($riwayat_alergi),
					'tgl'				=> $tgl,
					'jam'				=> $jam,
					'diagnosa'			=> nl2br($diagnosa),
					'medika_mentosa'	=> nl2br($medika_mentosa),
					'riwayat_ranap'		=> nl2br($riwayat_ranap),
					'tindakan_operasi'	=> nl2br($tindakan_operasi),
					'VDOCTOR_NAME'		=> $this->_get_doctor_name($base, $doctor_id),
					'keterangan'		=> nl2br($keterangan),
				));

		 		$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}

			$riwayat_alergi = $is_print == 's' ? nl2br($riwayat_alergi_all) : $riwayat_alergi_orig;
			$disabled = 'disabled';
			$display = 'none';
		}

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
        $rsd = $base->dbQuery($sqld);

        if ($is_print != 's')
        {
        	$tpl->assign(array(
				'VNO'				=> 1,
				'tgl'				=> $tgl,
				'jam'				=> $jam,
				'diagnosa'			=> $diagnosa,
				'medika_mentosa'	=> $medika_mentosa,
				'riwayat_ranap'		=> $riwayat_ranap,
				'tindakan_operasi'	=> $tindakan_operasi,
				'VDOCTOR' 			=> $rsd->getMenu2('dokter_id', $doctor_id, false, false, 0, $disabled.' id="dokter"'),
				'VDOCTOR_NAME'		=> $this->_get_doctor_name($base, $doctor_id),
				'keterangan'		=> $keterangan,
			));
        }

        $tpl->assign(array(
			'VREGPID'			=> $regpid,
			'VPID'				=> $pid,
			'VALID'				=> $alid,
			'VADLID'			=> $adlid,
			'DISABLED'			=> $disabled,
			'display'			=> $display,
			'display_edit'		=> $display_edit,
			'LINK_ALL'			=> $link_all,
			'VPRN_NAME'			=> $prn_name,
			'riwayat_alergi'	=> $is_print == '' ? $riwayat_alergi : nl2br($riwayat_alergi),
		));

		$this->tpl = $tpl;
	}
	function sub_resume_rawat_jalan_act ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->BeginTrans();

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$alid = $this->get_var('alid');
        $adlid = $this->get_var('adlid');
        $login_id = $_SESSION['userdata']->pid;

		$data = array();
		$data['regpid']				= $regpid;
		$data['pid']				= $pid;
		$data['tanggal']			= $this->get_var('tgl');
		$data['jam'] 				= $this->get_var('jam');
		$data['riwayat_ri'] 		= $this->get_var('riwayat_ranap');
		$data['diagnosa'] 			= $this->get_var('diagnosa');
		$data['medika_mentosa'] 	= $this->get_var('medika_mentosa');
		$data['tindakan_operasi']	= $this->get_var('tindakan_operasi');
		$data['riwayat_alergi']		= $this->get_var('riwayat_alergi');
		$data['dokter_id'] 			= $this->get_var('dokter_id');
		$data['keterangan'] 		= $this->get_var('keterangan');
		$data['alid'] 				= $alid;

		$sql = "SELECT * FROM resume_rawat_jalan WHERE regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
			$adlid = $base->dbGetOne("SELECT NEXTVAL('askep_data_list_adlid_seq')");

			$data['create_id']	= $login_id;
			$data['modify_id']	= $login_id;
			$data['adlid'] 		= $adlid;

			$newsql = $base->db->GetInsertSQL($rs, $data);
		}
		else
		{
			$adlid = $base->dbGetOne("SELECT adlid FROM resume_rawat_jalan WHERE regpid = ".$regpid);

			$data['modify_time']	= 'NOW()';
			$data['modify_id']		= $login_id;
			$data['adlid'] 			= $adlid;

			$newsql = $base->db->GetUpdateSQL($rs, $data);
		}

		$ok = $base->dbQuery($newsql);

		if ($ok && $alid != '')
		{
			$data_triage['resume_rawat_jalan'] = $data;
			$data_askep = serialize($data_triage);

			$this->_saveDokumen($base, $pid, $regpid, $alid, $data_askep, $adlid);
		}

		$dataJson = array();

		if ($base->db->debug)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Simpan Dokumen Sedang Didebug';

				die(json_encode($dataJson));
			}
			else
				die('DEBUG');
		}

		if (!$ok)
		{
			$base->db->RollbackTrans();

			if ($alid != '')
			{
				$dataJson['title']   	= 'Peringatan';
				$dataJson['success']    = false;
				$dataJson['msg']        = 'Dokumen Gagal Disimpan';
			}
			else
				$errmsg = $base->db->errormsg();
		}
		else
		{
			$base->db->CommitTrans();

			$dataJson['title']   	= 'Informasi';
			$dataJson['success']    = true;
            $dataJson['msg']        = 'Dokumen Berhasil Disimpan';
		}

		if ($alid != '')
            die(json_encode($dataJson));
		
		die("<script language='javascript'>window.location.replace('?mod=rajal_pengkajian_dokter&cmd=resume_rawat_jalan&page=resumerawatjalan&regpid=".$regpid."&pid=".$pid."');</script>");
	}

	function sub_rajal_optik_menu($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('rajal_optik_menu.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='refraksionist') $current_refraksionist='class="current"';
		if($page=='resep_kacamata') $current_kacamata='class="current"';
		

	    $tpl->assign('CURRENT_REFRAKSIONIST',$current_refraksionist);
		$tpl->assign('CURRENT_KACAMATA',$current_kacamata);
		

	    $tpl->assign(array(

	        'REFRAKSIONIST'=> $base->getLang('Refraksionist'),
			'KACAMATA'=> $base->getLang('Resep Kacamata'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/

  	function sub_refraksionist($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('rajal_pengkajian_refraksionist.html');
		#echo $_SESSION['userdata']->is_perawat; 
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
		$mode 	= $this->get_var('mode');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');
	    //echo $rs->fields['odrid'];

	    if ($mode == 'tampil') {
	    	$tpl->assign('vtambah', 'f');
	    }else{

	    	$tpl->assign('vtambah', 't');
	    }

	    $sql = "select * from ops_diagnosa_refraksionist where regpid = $regpid limit 1";
	    $rs = $base->dbQuery($sql);
	    if (!$rs->EOF) {
	    	$tpl->assign('VMODE', 'tampil');
	    	$tpl->assign('vtambah', 'f');
	    }else{
	    	$tpl->assign('VMODE', 'add');
	    }
	    $tpl->assign(array(
	    	'Simpan'   => $base->getLang('Simpan'),
	    	'VPID'   => $pid,
	    	'VREGPID'   => $regpid,
	    	'vmonofokus'   	=> $rs->fields['monofokus'],
		    'vbifokus'   	=> $rs->fields['bifokus'],
		    'vtrifokus'   	=> $rs->fields['trifokus'],
		    'vprogresif'   	=> $rs->fields['progresif'],
		    'vod_dv_ucva'   => $rs->fields['od_dv_ucva'],
		    'vod_dv_bcva'   => $rs->fields['od_dv_bcva'],
		    'vod_dv_spher'  => $rs->fields['od_dv_spher'],
		    'vod_dv_cyl'   	=> $rs->fields['od_dv_cyl'],
		    'vod_dv_axis'   => $rs->fields['od_dv_axis'],

		    'vos_dv_ucva'   => $rs->fields['os_dv_ucva'],
		    'vos_dv_bcva'   => $rs->fields['os_dv_bcva'],
		    'vos_dv_spher'  => $rs->fields['os_dv_spher'],
		    'vos_dv_cyl'   	=> $rs->fields['os_dv_cyl'],
		    'vos_dv_axis'   => $rs->fields['os_dv_axis'],
		    'vos_dv_pd'   	=> $rs->fields['os_dv_pd'],
		    'vod_dv_pd'   	=> $rs->fields['od_dv_pd'],
		    'vadd'   		=> $rs->fields['add'],
		    'vadd_os'   	=> $rs->fields['add_os'],
		    'vodrid'   		=> $rs->fields['odrid'],

		    'vod_ar_spher'  => $rs->fields['od_ar_spher'],
		    'vod_ar_cyl'   	=> $rs->fields['od_ar_cyl'],
		    'vod_ar_axis'   => $rs->fields['od_ar_axis'],

		    'vos_ar_spher'  => $rs->fields['os_ar_spher'],
		    'vos_ar_cyl'   	=> $rs->fields['os_ar_cyl'],
		    'vos_ar_axis'   => $rs->fields['os_ar_axis'],
		    'vos_k1'   => $rs->fields['os_k1'],
		    'vos_k2'   => $rs->fields['os_k2'],
		    'vod_k1'   => $rs->fields['od_k1'],
		    'vod_k2'   => $rs->fields['od_k2'],
		    'vod_nct'   => $rs->fields['od_nct'],
		    'vos_nct'   => $rs->fields['os_nct'],
		    'vcatatan'   => $rs->fields['notes'],
		    
		    'vold_od_spher'   	=> $rs->fields['old_od_spher'],
		    'vold_od_cyl'   	=> $rs->fields['old_od_cyl'],
		    'vold_od_axis'   	=> $rs->fields['old_od_axis'],
		    'vold_od_bcva'   	=> $rs->fields['old_od_bcva'],
		    'vold_os_spher'   	=> $rs->fields['old_os_spher'],
		    'vold_os_cyl'   	=> $rs->fields['old_os_cyl'],
		    'vold_os_axis'   	=> $rs->fields['old_os_axis'],
		    'vold_os_bcva'   	=> $rs->fields['old_os_bcva'],

	    ));

	    $this->tpl = $tpl;

	}

	function sub_kacamata($base)/*{{{*/
	{

		$tpl = $base->_get_tpl('rajal_pengkajian_resepkacamata.html');
		$tpl->defineDynamicBlock('row');
		#echo $_SESSION['userdata']->is_perawat; 
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$dp = new Dateparse();

		$mod 	= $this->get_var('mod');
		$mode 	= $this->get_var('mode');
		$cmd 	= $this->get_var('cmd');
		$pid 	= $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$page 	= $this->get_var('page');
		$did_optik = $base->kcfg['did_optik'];
		// echo $rs->fields['odrid'];
	   
		$resep_system = $base->dbGetone("select data from configs_rs where confname='resep_kacamata_system_base' ");
		
		$date 		= date('ymd', time());

		$sql = "select * from resep_kacamata where regpid = $regpid limit 1";
		$rs = $base->dbQuery($sql);
		
		if ($rs->fields['doc_id']!='') {
			$doc_id = $rs->fields['doc_id'];
		} else {
			$doctor_id = $base->dbGetone("select doctor_id from regpatient where regpid=$regpid");	   	   
			$doc_id = $base->dbGetOne("SELECT id from resep_kacamata_doc_config where doc_id=$doctor_id");
			$doc_id = $doc_id == '' ? 1 : $doc_id;
		}
		
		$resep_doc_id = $base->dbGetone("select LPAD(id::text, 3, '0') from resep_kacamata_doc_config where id=$doc_id ");
		
		$kacamata 	= $rs->fields['kacamata'];
		$catatan_ro = $base->dbGetOne("select notes from ops_diagnosa_refraksionist where regpid = $regpid limit 1");
		$rows 		= $base->dbgetone("SELECT count(*) FROM resep_kacamata WHERE doc_id::integer=$doc_id AND resep_date::date = CURRENT_DATE ");
		if($resep_system=='t')
		{
			$no_resep 	= $resep_doc_id."-".$date.str_pad(($rows+1),3,"0",STR_PAD_LEFT);
			$no_resep   = ($rs->fields['no_resep']!='')?$rs->fields['no_resep']:$no_resep;
		}else{
			$no_resep 	= $resep_doc_id."-";
			$no_resep   = ($rs->fields['no_resep_manual']!='')?$rs->fields['no_resep_manual']:$no_resep; 
		}	
		
		$dok = $base->dbQuery( "SELECT DISTINCT a.nama ---, a.pid 
																, LPAD(rkd.id::text, 3, '0') as pid
																--- , LPAD(abs(a.pid)::text, 2, '0') as pid
														FROM list_dokter a 
																INNER JOIN (
																	SELECT b.empid FROM doctor_dept b WHERE b.did in ($did_optik)
																) x ON x.empid=a.empid
																LEFT JOIN resep_kacamata_doc_config rkd on (a.pid=rkd.doc_id)
														WHERE a.is_discharged='f' AND a.is_dead='f'
														ORDER BY a.nama");
														
		$list_doc   = $dok->getMenu2('doc_id', $resep_doc_id, false, false, 0, 'class="textbox" id="vdoc_id"');
	    
		$tpl->assign(array(
			'SAVE'           => $base->getLang('Simpan'),
			'TUTUP'          => $base->getLang('Tutup'),
			'VPID'           => $pid,
			'REGPID'         => $regpid,
			'doctor_id'      => $rs->fields['doc_id'],
			'vod_dv_ucva'    => $rs->fields['od_dv_ucva'],
			'vod_dv_bcva'    => $rs->fields['od_dv_bcva'],
			'vod_dv_spher'   => $rs->fields['od_dv_spher'],
			'vod_dv_cyl'     => $rs->fields['od_dv_cyl'],
			'vod_dv_axis'    => $rs->fields['od_dv_axis'],

			'vos_dv_ucva'    => $rs->fields['os_dv_ucva'],
			'vos_dv_bcva'    => $rs->fields['os_dv_bcva'],
			'vos_dv_spher'   => $rs->fields['os_dv_spher'],
			'vos_dv_cyl'     => $rs->fields['os_dv_cyl'],
			'vos_dv_axis'    => $rs->fields['os_dv_axis'],
			'vos_dv_pd'      => $rs->fields['os_dv_pd'],
			'vod_dv_pd'      => $rs->fields['od_dv_pd'],
			'vadd'           => $rs->fields['add'],
			'vadd_os'        => $rs->fields['add_os'],
			'vrkid'          => $rs->fields['rkid'],
			'vno_resep'      => $no_resep,
			'CHK1'           => ($kacamata == 1) ? 'checked' : '',
			'CHK2'           => ($kacamata == 2) ? 'checked' : '',
			'CHK3'           => ($kacamata == 3) ? 'checked' : '',
			'CHK4'           => ($kacamata == 4) ? 'checked' : '',
			'vcatatan'       => $catatan_ro,
			'sudah_diedit'   => $rs->fields['modify_id'],
			'VDOC_LIST'      =>$list_doc,
			'vresep_system'  =>$resep_system,
			'vrows'          =>str_pad(($rows+1),3,"0",STR_PAD_LEFT),
		));

		$sql_resep = "SELECT rk.*,get_name(p.doc_id)  as name_real, 
										 'OD UCVA    : '||od_dv_ucva||'\n' 
										 'OD Spheris : '||od_dv_spher||'\n' 
										 'OD Cyl     : '||od_dv_cyl||'\n' 
										 'OD Axis    : '||od_dv_axis||'\n'
										 'OD BCVA    : '||od_dv_bcva||'\n'
										 'OS UCVA    : '||os_dv_ucva||'\n'   
										 'OS Spheris : '||os_dv_spher||'\n' 
										 'OS Cyl     : '||os_dv_cyl||'\n' 
										 'OS Axis    : '||os_dv_axis||'\n'
										 'OS BCVA    : '||os_dv_bcva||'\n' 
										as resep   
									FROM resep_kacamata rk 
										LEFT JOIN resep_kacamata_doc_config p ON (rk.doc_id::integer=p.id) 
									WHERE rk.regpid = $regpid AND rk.kacamata is NOT NULL ";
		// echo $sql_resep."</br>";
		$rs_resep = $base->db->Execute($sql_resep);
		if ($rs_resep->EOF)
	    {
	      $tpl->assign('row','<tr><td colspan="5"> &nbsp;</td></tr>');
	    }
	    $no=1;
	    if(!$rs_resep->EOF){

	    	while(!$rs_resep->EOF)
		 	{
		 		$tpl->assignDynamic('row',array(
		 			'VNo'=>$no++,
					'VTanggal'=>$dp->dbtstamp2stringlong($rs_resep->fields['resep_date']),
					'VNomor_Resep'=>($resep_system=='t')?$rs_resep->fields['no_resep']:$rs_resep->fields['no_resep_manual'],
					'VDokter'=>$rs_resep->fields['name_real'],
					'VDetail_Resep'=>htmlspecialchars($rs_resep->fields['resep']),
					));
		 		$tpl->parseConcatDynamic('row');
	  			$rs_resep->moveNext();
		 	}

	    }
		

	    $this->tpl = $tpl;

	}

	function sub_act_rajal_refraksionist($base)/*}}}*/
	{
		// $base->db->debug=true;
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');

		$create_id 		= $_SESSION['userdata']->pid;
		$soap_data 		= $_SESSION['soap_sess'][$regpid];
		$datenow 		= date('Y-m-d H:i:s', time());

		if($base->db->debug){
			echo "<pre>";
			print_r($this->P);
			print_r($soap_data);
			echo "</pre>";
		}

	    	$newodrid = ($this->get_var('tambah')=='t') ? $base->dbGetOne("select nextval('ops_diagnosa_refraksionist_odrid_seq')") : $this->get_var('odrid');
			$record['odrid'] 	  			= $newodrid;
			$record['regpid'] 	  			= 	$regpid;
			if($this->get_var('tambah')=='t'){
				$record['diag_date']   			= 	$datenow;	  
				$record['create_id']   			= 	$create_id;	  
			}else{
				$record['modify_time']   			= 	$datenow;	  
				$record['modify_id']   			= 	$_SESSION['userdata']->pid;	  
			}	  

			$record['od_dv_ucva']			= 	$this->get_var('od_dv_ucva');
			$record['od_dv_bcva']			= 	$this->get_var('od_dv_bcva');
			$record['od_dv_spher']			= 	($this->get_var('od_dv_spher') != '') ? $this->get_var('od_dv_spher') : '-0.00';
			$record['od_dv_cyl']			= 	($this->get_var('od_dv_cyl') != '') ? $this->get_var('od_dv_cyl') : '-0.00';
			$record['od_dv_axis']			= 	$this->get_var('od_dv_axis');
			$record['od_dv_pd']				= 	$this->get_var('od_dv_pd');

			$record['os_dv_spher']			= 	($this->get_var('os_dv_spher') != '') ? $this->get_var('os_dv_spher') : '-0.00';
			$record['os_dv_ucva']			= 	$this->get_var('os_dv_ucva');
			$record['os_dv_bcva']			= 	$this->get_var('os_dv_bcva');
			$record['os_dv_cyl']			= 	($this->get_var('os_dv_cyl') != '') ? $this->get_var('os_dv_cyl') : '-0.00';
			$record['os_dv_axis']			= 	$this->get_var('os_dv_axis');
			$record['os_dv_pd']				= 	$this->get_var('os_dv_pd');
			$record['od_dv_pd']				= 	$this->get_var('od_dv_pd');
			$record['add']					= 	$this->get_var('add');
			$record['add_os']				= 	$this->get_var('add_os');
			
			$record['od_ar_spher']			= 	($this->get_var('od_ar_spher') != '') ? $this->get_var('od_ar_spher') : '-0.00';
			$record['od_ar_cyl']			= 	($this->get_var('od_ar_cyl') != '') ? $this->get_var('od_ar_cyl') : '-0.00';
			$record['od_ar_axis']			= 	$this->get_var('od_ar_axis');

			$record['os_ar_spher']			= 	($this->get_var('os_ar_spher') != '') ? $this->get_var('os_ar_spher') : '-0.00';
			$record['os_ar_cyl']			= 	($this->get_var('os_ar_cyl') != '') ? $this->get_var('os_ar_cyl') : '-0.00';
			$record['os_ar_axis']			= 	$this->get_var('os_ar_axis');
			$record['os_k1']				= 	$this->get_var('os_k1');
			$record['os_k2']				= 	$this->get_var('os_k2');
			$record['od_k1']				= 	$this->get_var('od_k1');
			$record['od_k2']				= 	$this->get_var('od_k2');
			$record['os_nct']				= 	$this->get_var('os_nct');
			$record['od_nct']				= 	$this->get_var('od_nct');
			$record['notes']				= 	$this->get_var('catatan');

			$record['old_od_spher']   	= $this->get_var('old_od_spher');
		    $record['old_od_cyl']   	= $this->get_var('old_od_cyl');
		    $record['old_od_axis']   	= $this->get_var('old_od_axis');
		    $record['old_od_bcva']   	= $this->get_var('old_od_bcva');
		    $record['old_os_spher']   	= $this->get_var('old_os_spher');
		    $record['old_os_cyl']   	= $this->get_var('old_os_cyl');
		    $record['old_os_axis']   	= $this->get_var('old_os_axis');
		    $record['old_os_bcva']   	= $this->get_var('old_os_bcva');

            $sql_d = ($this->get_var('tambah')=='t') ? "SELECT * FROM ops_diagnosa_refraksionist WHERE odrid =-1" : "SELECT * FROM ops_diagnosa_refraksionist WHERE odrid = $newodrid";
            $rs_d = $base->dbquery($sql_d);
            $newsql = ($this->get_var('tambah')=='t') ? $base->db->getInsertSQL($rs_d,$record) : $base->db->getUpdateSQL($rs_d,$record);
            $ok = $base->dbquery($newsql);	
            //insert ke resep kacamata
            if ($ok && $this->get_var('tambah')=='t') {
            	$newrkid = $base->dbGetOne("select nextval('resep_kacamata_rkid_seq')");
				$resep['rkid'] 	  				= 	$newrkid;
				$resep['regpid'] 	  			= 	$regpid;
				$resep['resep_date']   			= 	$datenow;	  
				$resep['create_id']   			= 	$create_id;	    
				$resep['doc_id']   				= 	$base->dbGetOne("select doctor_id from regpatient where regpid = $regpid");	    

				$resep['od_dv_ucva']			= 	$this->get_var('od_dv_ucva');
				$resep['od_dv_bcva']			= 	$this->get_var('od_dv_bcva');
				$resep['od_dv_spher']			= 	($this->get_var('od_dv_spher') != '') ? $this->get_var('od_dv_spher') : '-0.00';
				$resep['od_dv_cyl']				= 	($this->get_var('od_dv_cyl') != '') ? $this->get_var('od_dv_cyl') : '-0.00';
				$resep['od_dv_axis']			= 	$this->get_var('od_dv_axis');
				$resep['od_dv_pd']				= 	$this->get_var('od_dv_pd');

				$resep['os_dv_spher']			= 	($this->get_var('os_dv_spher') != '') ? $this->get_var('os_dv_spher') : '-0.00';
				$resep['os_dv_ucva']			= 	$this->get_var('os_dv_ucva');
				$resep['os_dv_bcva']			= 	$this->get_var('os_dv_bcva');
				$resep['os_dv_cyl']				= 	($this->get_var('os_dv_cyl') != '') ? $this->get_var('os_dv_cyl') : '-0.00';
				$resep['os_dv_axis']			= 	$this->get_var('os_dv_axis');
				$resep['os_dv_pd']				= 	$this->get_var('os_dv_pd');
				$resep['add']					= 	$this->get_var('add');
				$resep['add_os']				= 	$this->get_var('add_os');
				$resep['notes']					= 	$this->get_var('catatan');

				$sql_r = "SELECT * FROM resep_kacamata WHERE rkid =-1";
	            $rs_r = $base->dbquery($sql_r);
	            $newsqlr = $base->db->getInsertSQL($rs_r,$resep);
	            $ok = $base->dbquery($newsqlr);	
            }else if ($ok && $tambah != 't') {
            	//cek resep kacamata udah diedit atau belum
            	$cek_modify_id = $base->dbGetOne("select modify_id from resep_kacamata WHERE regpid = $regpid");
            	if ($cek_modify_id == null || $cek_modify_id == '') {

					$resep['regpid'] 	  			= 	$regpid;
					$resep['resep_date']   			= 	$datenow;	  
					$resep['create_id']   			= 	$create_id;	    
					$resep['doc_id']   				= 	$base->dbGetOne("select doctor_id from regpatient where regpid = $regpid");	    

					$resep['od_dv_ucva']			= 	$this->get_var('od_dv_ucva');
					$resep['od_dv_bcva']			= 	$this->get_var('od_dv_bcva');
					$resep['od_dv_spher']			= 	($this->get_var('od_dv_spher') != '') ? $this->get_var('od_dv_spher') : '-0.00';
					$resep['od_dv_cyl']				= 	($this->get_var('od_dv_cyl') != '') ? $this->get_var('od_dv_cyl') : '-0.00';
					$resep['od_dv_axis']			= 	$this->get_var('od_dv_axis');
					$resep['od_dv_pd']				= 	$this->get_var('od_dv_pd');

					$resep['os_dv_spher']			= 	($this->get_var('os_dv_spher') != '') ? $this->get_var('os_dv_spher') : '-0.00';
					$resep['os_dv_ucva']			= 	$this->get_var('os_dv_ucva');
					$resep['os_dv_bcva']			= 	$this->get_var('os_dv_bcva');
					$resep['os_dv_cyl']				= 	($this->get_var('os_dv_cyl') != '') ? $this->get_var('os_dv_cyl') : '-0.00';
					$resep['os_dv_axis']			= 	$this->get_var('os_dv_axis');
					$resep['os_dv_pd']				= 	$this->get_var('os_dv_pd');
					$resep['add']					= 	$this->get_var('add');
					$resep['add_os']				= 	$this->get_var('add_os');
					$resep['notes']					= 	$this->get_var('catatan');

					$sql_r = "SELECT * FROM resep_kacamata WHERE regpid = $regpid";
		            $rs_r = $base->dbquery($sql_r);
		            $newsqlr = $base->db->getUpdateSQL($rs_r,$resep);
		            $ok = $base->dbquery($newsqlr);	
            	}
            }


		# if debug or error
		if($base->db->debug || !$ok)
		{
			$base->db->rollBackTrans();
			echo"<pre>";
			print_r($data);
			echo"</pre>";
			die("die");
		}

		$base->db->commitTrans();

		// return $this->sub_dokter_pengkajian($base);
		if($ok){
		  die("<script>window.location.replace('?mod=rajal_optik&cmd=refraksionist&page=refraksionist&mode=tampil&regpid=".$regpid."&pid=".$pid."');</script>");
		}
	}/*}}}*/

	function sub_chooseImage($base)
	{
		// $base->db->debug = true;
		$tpl = $base->_get_tpl("pilih_gambar_pengkajian.html");
		$tpl->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$did = $base->dbGetone("SELECT current_dept_nr FROM regpatient where regpid = ".$regpid);

		$this->check_login($base, $regpid, true);

    if ( $did == 5 ) {
      $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 't_perawatan'");
    }

		$sql = "SELECT * FROM dept_image WHERE did = $did";
		$rs = $base->dbQuery($sql);

		if($rs->EOF) $tpl->assign('row','<tr><td colspan="5" align="center">Tidak ada data gambar</td></tr>');
		else{
			$no=1;
			while (!$rs->EOF) {
				/*if($no == 4) $row .= "</tr>";
				if($no == 1) $row .= "<tr>";


//				  $str = 'YmFzZTY0IGVuY29kZWQgc3RyaW5n';
//  echo base64_encode($rs->fields['data']);
				//

				$row .= "<td onmouseOut='biasa(".$rs->fields['dimgid'].");' onmouseOver='warna(".$rs->fields['dimgid'].");' onclick='ygIni(".$rs->fields['dimgid'].");' style='cursor:pointer;background-color:white;border:1px solid #99BBE8;text-align:center' align='center' id='btn_".$rs->fields['dimgid']."'>
							<b style='font-size:9pt;'>[ ".$rs->fields['keterangan']." ]</b><br>
							<img src='?mod=poly_image_show&cmd=real_show_image&dimgid=".$rs->fields['dimgid']."&SID=".MYSID."' style='height:150px;width:150px'></img><br>
							<input type='button' value='PILIH' onclick='ygIni(".$rs->fields['dimgid'].");' onmouseOut='biasa(".$rs->fields['dimgid'].");' onmouseOver='warna(".$rs->fields['dimgid'].");' style='width:100%;' />
						</td>";

				if($no==4) $no=1;
				$no++;*/
				$tpl->assignDynamic('row',array(
					'VDIMGID' => $rs->fields['dimgid'],
					'VKET'=> $rs->fields['keterangan'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			//$tpl->assign('row',$row);
		}


		## cek ada data temporary sebelumnya 

		$data_gambar = "undefined";
		$data_tsdid = -1;

		$get_data_img = $base->dbGetone("SELECT other_notes FROM temp_soap_data WHERE regpid = ".$regpid." AND tipe = 'img'");
		$get_data_tsdid = $base->dbGetone("SELECT tsdid FROM temp_soap_data WHERE regpid = ".$regpid." AND tipe = 'img'");

		if($get_data_img!='')
		{
			$data_gambar = $get_data_img;
			$data_tsdid = $get_data_tsdid;
		}

		##

		$tpl->assign(array(
			'VPID'		=> $pid,
			'VREGPID'	=> $regpid,
			'VGAMBAR'	=> $data_gambar,
			'VTSDID'=> $data_tsdid,
		));

		$this->tpl = $tpl;
	}

	function sub_act_simpan_img($base)
	{
		if ($this->S['userdata']->pid == 1) $base->db->dbeug = true;
		$regpid = $this->get_var('regpid');
		$pid    = $this->get_var('pid');
		$data   = $this->get_var('data');
		$tsdid  = $this->get_var('tsdid',-1);
		$base->db->beginTrans();

		$data_ar = array();

		$cek_data = $base->dbgetone("SELECT count(*) FROM temp_soap_data WHERE regpid = ".$regpid." and tipe='img' and tsdid = ".$tsdid);

		if($this->is_base64_encoded_central($data)){
			$data = $this->convert_base64_to_jpeg_central($base, $regpid, 'bodymap_soap/reg_'.$regpid, $data, '', 'bodymap_soap');     
		}

		if($cek_data > 0)
		{
			$sql = "SELECT * FROM temp_soap_data WHERE tsdid=".$tsdid;
			$rs  = $base->dbQuery($sql);
			$data_ar['regpid'] = $regpid;
			$data_ar['other_notes'] = $data;
			$data_ar['user_id'] = $this->S['userdata']->pid;
			$data_ar['tipe'] = 'img';
			$data_ar['entry_time'] = 'now()';
			$update = $base->db->getUpdatesql($rs,$data_ar);
			$ok = $base->dbQuery($update);
		}
		else
		{
			$sql = "SELECT * FROM temp_soap_data WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$data_ar['regpid'] = $regpid;
			$data_ar['other_notes'] = $data;
			$data_ar['tipe'] = 'img';
			$data_ar['user_id'] = $this->S['userdata']->pid;
			$data_ar['entry_time'] = 'now()';
			$insert = $base->db->getInsertSQL($rs,$data_ar);
			$ok = $base->dbQuery($insert);
			
		}

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		}

		$base->db->commitTrans();

		if($ok)
		{
			die("1");
		}
		else
		{
			die('0');
		}

	}

	function sub_act_resep_kacamata($base)/*}}}*/
	{
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		// $doc_id = $this->get_var('doctor_id');
		$doc_id = $this->get_var('doc_id');

		$datenow 	= date('Y-m-d H:i:s', time());
		$date 		= date('ymd', time());
		if($base->db->debug){
			echo "<pre>";
			print_r($datenow);
			echo "<br/> date: ";
			print_r($date);
			echo "<br/> post data ";
			print_r($this->P);
			print_r($soap_data);
			echo "</pre>";

		}
		
		#echo count($patient_icd) ;
        if ($this->get_var('rkid') != '') {
        	$rows = $base->dbgetone("SELECT count(*) FROM resep_kacamata WHERE doc_id::integer=$doc_id AND resep_date::date = CURRENT_DATE ");
        	$dataresep['doc_id']			= 	$doc_id;
        	$dataresep['od_dv_ucva']		= 	$this->get_var('od_dv_ucva');
			$dataresep['od_dv_bcva']		= 	$this->get_var('od_dv_bcva');
			$dataresep['od_dv_spher']		= 	$this->get_var('od_dv_spher');
			$dataresep['od_dv_cyl']			= 	$this->get_var('od_dv_cyl');
			$dataresep['od_dv_axis']		= 	$this->get_var('od_dv_axis');
			$dataresep['od_dv_pd']			= 	$this->get_var('od_dv_pd');

			$dataresep['os_dv_spher']		= 	$this->get_var('os_dv_spher');
			$dataresep['os_dv_ucva']		= 	$this->get_var('os_dv_ucva');
			$dataresep['os_dv_bcva']		= 	$this->get_var('os_dv_bcva');
			$dataresep['os_dv_cyl']			= 	$this->get_var('os_dv_cyl');
			$dataresep['os_dv_axis']		= 	$this->get_var('os_dv_axis');
			$dataresep['os_dv_pd']			= 	$this->get_var('os_dv_pd');
			$dataresep['add']				= 	$this->get_var('add');
			$dataresep['add_os']			= 	$this->get_var('add_os');
			$dataresep['kacamata']			= 	$this->get_var('kacamata');
			$dataresep['modify_id']			= 	$_SESSION['userdata']->pid;
			$dataresep['modify_time']		= 	$datenow;
			$dataresep['notes']				= 	$this->get_var('catatan');
			$dataresep['no_resep']			= 	abs($doc_id)."-".$date.str_pad(($rows+1),3,"0",STR_PAD_LEFT);
			$dataresep['no_resep_manual']	= 	$this->get_var('no_resep');

			$sql_r = "SELECT * FROM resep_kacamata WHERE rkid = ".$this->get_var('rkid');
	        $rs_r = $base->dbquery($sql_r);
	        $newsqlr = $base->db->getUpdateSQL($rs_r,$dataresep);
	        $ok = $base->dbquery($newsqlr);	
        }else{
        	$rows = $base->dbgetone("SELECT count(*) FROM resep_kacamata WHERE doc_id::integer=$doc_id AND resep_date::date = CURRENT_DATE ");
        	$dataresep['doc_id']			= 	$doc_id;
        	$dataresep['regpid']			= 	$this->P['regpid'];
        	$dataresep['resep_date']   		= 	$datenow;	  
			$dataresep['create_id']   		= 	$_SESSION['userdata']->pid;	 
        	$dataresep['od_dv_ucva']		= 	$this->get_var('od_dv_ucva');
			$dataresep['od_dv_bcva']		= 	$this->get_var('od_dv_bcva');
			$dataresep['od_dv_spher']		= 	$this->get_var('od_dv_spher');
			$dataresep['od_dv_cyl']			= 	$this->get_var('od_dv_cyl');
			$dataresep['od_dv_axis']		= 	$this->get_var('od_dv_axis');
			$dataresep['od_dv_pd']			= 	$this->get_var('od_dv_pd');

			$dataresep['os_dv_spher']		= 	$this->get_var('os_dv_spher');
			$dataresep['os_dv_ucva']		= 	$this->get_var('os_dv_ucva');
			$dataresep['os_dv_bcva']		= 	$this->get_var('os_dv_bcva');
			$dataresep['os_dv_cyl']			= 	$this->get_var('os_dv_cyl');
			$dataresep['os_dv_axis']		= 	$this->get_var('os_dv_axis');
			$dataresep['os_dv_pd']			= 	$this->get_var('os_dv_pd');
			$dataresep['add']				= 	$this->get_var('add');
			$dataresep['add_os']			= 	$this->get_var('add_os');
			$dataresep['kacamata']			= 	$this->get_var('kacamata');
			$dataresep['modify_id']			= 	$_SESSION['userdata']->pid;
			$dataresep['modify_time']		= 	$datenow;
			$dataresep['notes']				= 	$this->get_var('catatan');
			$dataresep['no_resep']			= 	abs($doc_id)."-".$date.str_pad(($rows+1),3,"0",STR_PAD_LEFT);
			$dataresep['no_resep_manual']	= 	$this->get_var('no_resep');

			$sql_r = "SELECT * FROM resep_kacamata WHERE rkid =-1";
	        $rs_r = $base->dbquery($sql_r);
	        $newsqlr = $base->db->getInsertSQL($rs_r,$dataresep);
	        $ok = $base->dbquery($newsqlr);	
        }

		# if debug or error
		if($base->db->debug || !$ok)
		{
			echo"<h1>DEBUG :: ERROR </h1><pre>";
			echo $sql_r."<br/>"; 
			echo $newsqlr."<br/>"; 
			
			print_r($dataresep);
			print($sql_r);
			$base->db->rollBackTrans();

			echo"</pre>";
			die("die");
		}

		$base->db->commitTrans();

		// return $this->sub_dokter_pengkajian($base);
		if($ok){
		  die("<script>window.location.replace('?mod=rajal_optik&cmd=kacamata&page=resep_kacamata&regpid=".$regpid."&pid=".$pid."');</script>");
		}
	}/*}}}*/
  
}

?>
