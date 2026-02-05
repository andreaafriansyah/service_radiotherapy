<?php
/**
 * @author erik <erik@terakorp.com>  
 * last: 07 17 2012
 */
loadClass('dateparse');
class ant_farmasi extends Modules
{
	var $modname = 'Antrian awal';
	function ant_farmasi(&$base, $submenu = "")/*{{{*/
	{
		if (!defined("BASE_LOADED"))
			die("ant_farmasi: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if (method_exists($this, "sub_$submenu")) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else {
			htmldie("ant_farmasi: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/

	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_" . $submenu;
		if (method_exists($this, $func)) {
			return $this->$func($base);
		} else {
			die("controller : no submenu '" . $submenu . "'");
		}
	}/*}}}*/

	function sub_plasmauser_new($base)/*{{{*/
	{
		if ($this->get_var('plasma') == 't') {
			$tpl = $base->_get_tpl('plasmaforuser.html');
		} else {
			$tpl = $base->_get_tpl('plasmauser_new.html');
		}
		$tpl->defineDynamicBlock(array('row', 'row2', 'row3'));

		/*
		if ($this->get_var('is_bpjs') == 't') {
			$tpl->assign(array(
				'row' => '<div class="frame1" id="reseplist"></div>',
				'row2' => '<div class="frame2" id="reseplist"></div>',
			));
		} else {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
		}
		$tpl->assign(array(
			'size_bpjs' => $this->get_var('is_bpjs') == 't' ? '100%' : '0%',
			'size_umum' => $this->get_var('is_bpjs') != 't' ? '50%' : '0%',
			'DISPBPJS'  => $this->get_var('is_bpjs') == 't' ? '' : 'none',
			'DISPUMUM'  => $this->get_var('is_bpjs') != 't' ? '' : 'none',
		));
		*/

		$size_umum = $size_bpjs = '0%';
		$dispbpjs = $dispumum = $dispsingle = $dispsingle_bpjs = $dispswicc = $dispswicc_bpjs = 'none';
		if ($this->get_var('single_antrian') == 't' && $this->get_var('is_bpjs') == 't' && $this->get_var('is_swicc') == 't' ) {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row', array('flag_antrian' => 'NR', 'is_swicc' => 't', 'is_bpjs' => 't'));
			$tpl->parseConcatDynamic('row');
			$tpl->assignDynamic('row2', array('flag_antrian' => 'R', 'is_swicc' => 't', 'is_bpjs' => 't'));
			$tpl->parseConcatDynamic('row2');
			$size_umum = '50%';
			$dispswicc_bpjs = '';
		} else if ($this->get_var('single_antrian') == 't' && $this->get_var('is_bpjs') == 't') {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row', array('flag_antrian' => 'NR', 'is_bpjs' => 't'));
			$tpl->parseConcatDynamic('row');
			$tpl->assignDynamic('row2', array('flag_antrian' => 'R', 'is_bpjs' => 't'));
			$tpl->parseConcatDynamic('row2');
			$size_umum = '50%';
			$dispsingle_bpjs = '';
		} else if ($this->get_var('single_antrian') == 't' && $this->get_var('is_swicc') == 't') {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row', array('flag_antrian' => 'NR', 'is_swicc' => 't'));
			$tpl->parseConcatDynamic('row');
			$tpl->assignDynamic('row2', array('flag_antrian' => 'R', 'is_swicc' => 't'));
			$tpl->parseConcatDynamic('row2');
			$size_umum = '50%';
			$dispswicc = '';
		} else if ($this->get_var('is_bpjs') == 't') {
			$tpl->assign(array(
				'row' => '<div class="frame1" id="reseplist"></div>',
				'row2' => '<div class="frame2" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row3', 'flag_antrian', 'C');
			$tpl->parseConcatDynamic('row3');
			$size_bpjs = '100%';
			$dispbpjs = '';
		} else if ($this->get_var('single_antrian') == 't') {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row', 'flag_antrian', 'NR');
			$tpl->parseConcatDynamic('row');
			$tpl->assignDynamic('row2', 'flag_antrian', 'R');
			$tpl->parseConcatDynamic('row2');
			$size_umum = '50%';
			$dispsingle = '';
		} else {
			$tpl->assign(array(
				'row3' => '<div class="frame3" id="reseplist"></div>',
			));
			$tpl->assignDynamic('row', array('flag_antrian' => 'A'));
			$tpl->parseConcatDynamic('row');
			$tpl->assignDynamic('row2', array('flag_antrian' => 'B'));
			$tpl->parseConcatDynamic('row2');
			$size_umum = '50%';
			$dispumum = '';
		}
		$tpl->assign(array(
			'size_bpjs' => $size_bpjs,
			'size_umum' => $size_umum,
			'DISPBPJS' => $dispbpjs,
			'DISPUMUM' => $dispumum,
			'DISPSINGLE' => $dispsingle,
			'DISPSINGLE_BPJS'=> $dispsingle_bpjs,
			'DISPSWICC' => $dispswicc,
			'DISPSWICC_BPJS'=> $dispswicc_bpjs,
			'SID' => MYSID,
		));

		$this->tpl = $tpl;

	}/*}}}*/

	function sub_plasmauser($base)/*{{{*/
	{

		# pake plasma baru

		$is_plasma_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_plasma_baru'");
		if ($is_plasma_baru == 't') {
			return $this->sub_plasmauser_new($base);
		}
		# pake plasma baru


		$tpl = $base->_get_tpl('af_plasmauser_header.html');

		$kode_gk = $this->get_var('kode_gk');
		$sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
				 FROM mst_otoritas_d b WHERE is_apotek='1' 
				 -- AND kode_otoritas_d = $kode_gk 
				 ORDER BY otoritas_d DESC";
		$rs_gudang = $base->dbquery($sql);

		$lokplas = $this->get_var('lokplas', 1);
		$sql = " SELECT 'Plasma 1', '1' UNION ALL
				 SELECT 'Plasma 2', '2' UNION ALL
				 SELECT 'Plasma 3', '3'";
		$rs_lokplas = $base->dbquery($sql);

		$tpl->assign(array(
			'CBGUDANG' => $rs_gudang->getMenu2('kode_gk', $kode_gk, false, false, 0, 'id="kode_gk"'),
			'CBPLASMA' => $rs_lokplas->getMenu2('lokplas', $lokplas, false, false, 0, 'id="lokplas"'),
		));

		//jika sudah klik pilih tampilkan menu plasma usernya
		if ($this->get_var('btnpilih') != '') {
			$pu = $this->_plasmauser_view($base);
			$tpl->assign('PLASMAUSER', $pu->parsedPage());
		} else {
			$tpl->assign('PLASMAUSER', '');
		}
		$this->tpl = $tpl;
	}

	function _query_current_nrac($base, $kode_gk, $noplasma)/*{{{*/
	{
		$sql = "SELECT a.*,r.pid,r.no_reg,(CASE WHEN r.pid=0 THEN r.nama_bebas ELSE p.name_real END) as nampas  
                FROM transaksi a 
                INNER JOIN regpatient r ON a.noreg = r.regpid 
                LEFT JOIN person p ON r.pid = p.pid 
				WHERE a.kode_gk = $kode_gk 
				  -- hari ini
				  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
				  -- husus plasmanya aja
				  AND a.plasmoid = $noplasma 
				  AND a.plasmocur = true 
				  AND a.no_antrian < 500 
                  -- tambahan pas bayar baru muncul
                  AND a.isshow_antrian = 't' ";
		return $sql;
	}

	function _query_current_rac($base, $kode_gk, $noplasma)/*{{{*/
	{
		$sql = "SELECT a.*,r.pid,r.no_reg,(CASE WHEN r.pid=0 THEN r.nama_bebas ELSE p.name_real END) as nampas  
                FROM transaksi a 
                INNER JOIN regpatient r ON a.noreg = r.regpid 
                LEFT JOIN person p ON r.pid = p.pid 
				WHERE a.kode_gk = $kode_gk 
				  -- hari ini
				  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
				  -- husus plasmanya aja
				  AND a.plasmoid = $noplasma 
				  AND a.plasmocur = true 
				  AND a.no_antrian > 500 
                  -- tambahan pas bayar baru muncul
                  AND a.isshow_antrian = 't' ";
		return $sql;
	}

	function _plasmauser_view($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('af_plasmauser_view.html');
		$kode_gk = $this->get_var('kode_gk');
		$noplasma = $this->get_var('lokplas', 1);

		//cari currentnya dulu g hari ini , biar pas reload halaman langsung weh ke currentnya
		$sql = $this->_query_current_nrac($base, $kode_gk, $noplasma);
		$curr_nr = $base->dbQuery($sql);
		if ($curr_nr->EOF) {
			$vcnr = "000";
			$no_resep_nr = '';
			$regpid_nr = '';
			$nrac_sdh = '';
			$nrac_blm = '';
		} else {
			$vcnr = str_pad($curr_nr->fields['no_antrian'], 3, "0", STR_PAD_LEFT);
			$no_resep_nr = $curr_nr->fields['no_resep'];
			$regpid_nr = $curr_nr->fields['noreg'];
			if ($curr_nr->fields['telah_diserahkan'] == '3') {
				$nrac_sdh = '';
				$nrac_blm = ' checked="" ';
			} elseif ($curr_nr->fields['telah_diserahkan'] == '4') {
				$nrac_sdh = ' checked="" ';
				$nrac_blm = '';
			} else {
				$nrac_sdh = '';
				$nrac_blm = '';
			}
		}
		$sql = $this->_query_current_rac($base, $kode_gk, $noplasma);
		$curr_r = $base->dbQuery($sql);
		if ($curr_r->EOF) {
			$vcr = "500";
			$no_resep_r = '';
			$regpid_r = '';
			$rac_sdh = '';
			$rac_blm = '';
		} else {
			$vcr = $curr_r->fields['no_antrian'];
			$no_resep_r = $curr_r->fields['no_resep'];
			$regpid_r = $curr_r->fields['noreg'];
			if ($curr_r->fields['telah_diserahkan'] == '3') {
				$rac_sdh = '';
				$rac_blm = ' checked="" ';
			} elseif ($curr_r->fields['telah_diserahkan'] == '4') {
				$rac_sdh = ' checked="" ';
				$rac_blm = '';
			} else {
				$rac_sdh = '';
				$rac_blm = '';
			}
		}

		$vtot_nr = $vtot_r = "";
		$tpl->assign(array(
			'VNOPLASMA' => $noplasma,
			'lokplas' => $noplasma,
			//defaul angkana
			'VCNR' => $vcnr,
			'VCR' => $vcr,
			//default total
			'VTOT_NR' => $vtot_nr,
			'VTOT_R' => $vtot_r,
			//default display tabel kanan angka
			'vdis_snr' => ($vcnr == "000") ? 'none' : '',
			'vdis_sr' => ($vcr == "500") ? 'none' : '',
			//default cekbok
			'nrac_sdh' => $nrac_sdh,
			'nrac_blm' => $nrac_blm,
			'rac_sdh' => $rac_sdh,
			'rac_blm' => $rac_blm,

			'kode_gk' => $kode_gk,
			'SID' => MYSID,
			'curr_antrian_nr' => $vcnr,
			'curr_antrian_r' => $vcr,
			'no_resep_nr' => $no_resep_nr,
			'regpid_nr' => $regpid_nr,
			'no_resep_r' => $no_resep_r,
			'regpid_r' => $regpid_r,
			'rnr_limit' => $vcr,
		));
		return $tpl;
	}

	function sub_plasmauser_reslist_new($base)/*{{{*/
	{
		if ($this->get_var('plasma') == 't')
			$tpl = $base->_get_tpl('af_plasmaforuser_reslist_new.html');
		else
			$tpl = $base->_get_tpl('af_plasmauser_reslist_new.html');
		$kode_gk = $this->get_var('kode_gk');
		$plasmoid = $this->get_var('plasmoid', 1);
		$flag_antrian = $this->get_var('flag_antrian');
		$is_bpjs = $this->get_var('is_bpjs');
		$is_swicc = $this->get_var('is_swicc');

		if ($is_bpjs == 't' && $is_swicc == 't' ) {
			$tipe = 6;
		} else if ($is_bpjs == 't') {
			$tipe = 4;
		} else if ($is_swicc == 't') {
			$tipe = 5;
		} else {
			$tipe = 3;
		}


		if ($flag_antrian == 'A') {
			$tipe_pasien = 'PASIEN UMUM';
		} elseif ($flag_antrian == 'B') {
			$tipe_pasien = 'PASIEN ASURANSI';
		} elseif ($flag_antrian == 'C') {
			$tipe_pasien = 'PASIEN BPJS';
		} elseif ($flag_antrian == 'NR') {
			$tipe_pasien = 'RESEP NON RACIKAN';
		} elseif ($flag_antrian == 'R') {
			$tipe_pasien = 'RESEP RACIKAN';
		}

		$vcr = "500";
		$tpl->assign(array(
			'kode_gk' => $kode_gk,
			'plasmoid' => $plasmoid,
			'flag_antrian' => $flag_antrian,
			'VTIPE_PASIEN' => $tipe_pasien,
			'SID' => MYSID,
			'rnr_limit' => $vcr,
			'is_bpjs' => $is_bpjs,
			'is_swicc' => $is_swicc,
			'VTIPE' => $tipe
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_plasmauser_reslist($base)/*{{{*/
	{

		# pake plasma baru

		$is_plasma_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_plasma_baru'");
		if ($is_plasma_baru == 't') {
			return $this->sub_plasmauser_reslist_new($base);
		}
		# pake plasma baru

		$tpl = $base->_get_tpl('af_plasmauser_reslist.html');
		$kode_gk = $this->get_var('kode_gk');
		$plasmoid = $this->get_var('plasmoid', 1);
		$vcr = "500";
		$tpl->assign(array(
			'kode_gk' => $kode_gk,
			'plasmoid' => $plasmoid,
			'SID' => MYSID,
			'rnr_limit' => $vcr,
		));
		$this->tpl = $tpl;
	}/*}}}*/


	function sub_update_status($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		$no_rm = $this->get_var('no_rm');
		$no_antrian = $this->get_var('no_antrian');
		$tipe = $this->get_var('tipe');
		$flag_antrian = $this->get_var('flag_antrian');

		# update_penyerahan_lap
		$from = $this->get_var('from', '');
		$kode_trans = $this->get_var('kode_trans', '');

		$pid = str_replace(array('-', '-', '-'), array('', '', ''), $no_rm);
		$no_antrian_new = explode($flag_antrian, $no_antrian);

		if ($pid == 'OTC') {
			$pid = 0;
		}

		$no_antrian_new = intval($no_antrian_new[1]);

		$mst_field = array(
			-1 => 'waktu_selesai_jkn',
			1 => 'waktu_selesai_proses',
			2 => 'waktu_pemrosesan',
		);
		$check_skip = false;
		if ($mst_field[$tipe]) {
			if ($kode_trans) {
				$check_skip = $base->dbGetOne("SELECT TRUE FROM transaksi
					WHERE kode_trans = {$kode_trans}
						AND {$mst_field[$tipe]} IS NOT NULL");
			} else {
				$check_skip = $base->dbquery("SELECT TRUE FROM transaksi
					WHERE norm = '{$pid}'
						AND no_antrian = '{$no_antrian_new}'
						AND date(create_time) = now()::date
						AND {$mst_field[$tipe]} IS NOT NULL");
			}
			$check_skip = $check_skip == 't';
		}

		if ($check_skip) {
			$ok = true;
		} else if ($tipe == 2) {
			if ($kode_trans) {
				$ok = $base->dbquery("UPDATE transaksi SET pid_pemroses='" . $this->S['userdata']->pid . "',waktu_pemrosesan='now()'
        WHERE kode_trans = $kode_trans");
			} else {
				$ok = $base->dbquery("UPDATE transaksi SET pid_pemroses='" . $this->S['userdata']->pid . "',waktu_pemrosesan='now()' 
        WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
          AND date(create_time) = date('" . date('d-m-Y') . "') ");
			}
			$regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
														AND date(create_time) = date('" . date('d-m-Y') . "')");
			if ($regpid) {
				/*
				//B: mobile_jknv2_new (perngiriman taskid 6 (newJKNtaskid))
				$kode_update = 6; // Sepakat acuan akhir waktu tunggu farmasi/mulai waktu layan farmasi membuat obat
				$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
				$petugas_id = $this->S['userdata']->pid;
				LoadClass('modules.webservice_jknv2');
				$jkn = new webservice_jknv2($base);
				$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); 
				if($ok_save_jkn){
					if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
						$jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid
					}
				}
				//E: mobile_jknv2_new (perngiriman taskid 6 (newJKNtaskid))
				*/
				//B: mobile_jknv2_new (perngiriman taskid 7 (newJKNtaskid))
				$kode_update = 7; // Sepakat acuan akhir waktu layan farmasi
				$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
				$petugas_id = $this->S['userdata']->pid;
				LoadClass('modules.webservice_jknv2');
				$jkn = new webservice_jknv2($base);
				$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid);
				if ($ok_save_jkn) {
					if ($jkn->sub_get_config_send_jkn($base, $kode_update)) { // Cek config pengiriman
						$jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid
					}
				}
				//E: mobile_jknv2_new (perngiriman taskid 7 (newJKNtaskid))

				$peid = $base->dbGetOne("SELECT peid FROM regpatient WHERE regpid = " . $regpid);
				if ($peid != '' && $peid != null) {
					$url = "/push/updateStatus";
					$json_data = array(
						"status_visit" => '1.3',
						"keterangan" => 'OBAT SEDANG DISIAPKAN',
						"peid" => $peid,
					);
					$modRequest = $this->mobileRequest($url, $json_data, true);
				}
			}
		} elseif ($tipe == 3) #batal selesai (pengambilan resep)
		{
			if ($kode_trans) {
				$ok = $base->dbquery("UPDATE transaksi SET pid_selesai_proses=null,waktu_selesai_proses=null
        WHERE kode_trans = $kode_trans");
			} else {
				$ok = $base->dbquery("UPDATE transaksi SET pid_selesai_proses=null,waktu_selesai_proses=null WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
        AND date(create_time) = date('" . date('d-m-Y') . "') ");
			}
		} elseif ($tipe == 4) # batal pembuatan resep 
		{
			if ($kode_trans) {
				$ok = $ok = $base->dbquery("UPDATE transaksi SET pid_pemroses=null,waktu_pemrosesan=null WHERE kode_trans = $kode_trans");
			} else {
				$ok = $base->dbquery("UPDATE transaksi SET pid_pemroses=null,waktu_pemrosesan=null WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
        AND date(create_time) = date('" . date('d-m-Y') . "') ");
			}
		}
		/*
		else if ( $from == 'lap' && $kode_trans != '' ) # update_penyerahan_lap
		{
			$ok = $base->dbquery("UPDATE transaksi SET pid_pemroses='".$this->S['userdata']->pid."',waktu_pemrosesan='now()' WHERE kode_trans = $kode_trans ");
			if ( !$ok ) die('0');
			$ok = $base->dbquery("UPDATE transaksi SET pid_selesai_proses='".$this->S['userdata']->pid."',waktu_selesai_proses='now()' WHERE kode_trans = $kode_trans ");	
		}
		*/ elseif ($tipe == 1) # penyerahan resep
		{
			if ($kode_trans) {
				$ok = $base->dbquery("UPDATE transaksi SET pid_selesai_proses='" . $this->S['userdata']->pid . "',waktu_selesai_proses='now()' WHERE kode_trans = $kode_trans");
			} else {
				$ok = $base->dbquery("UPDATE transaksi SET pid_selesai_proses='" . $this->S['userdata']->pid . "',waktu_selesai_proses='now()' WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
				AND date(create_time) = date('" . date('d-m-Y') . "') ");
			}
		}

		if (($tipe == -1) && $check_skip != 't') {
			if ($kode_trans) {
				$ok = $base->dbquery("UPDATE transaksi SET user_selesai_jkn = '" . $this->S['userdata']->pid . "', waktu_selesai_jkn = 'now()' WHERE kode_trans = $kode_trans AND waktu_selesai_jkn IS NULL");
			} else {
				$ok = $base->dbquery("UPDATE transaksi SET user_selesai_jkn = '" . $this->S['userdata']->pid . "', waktu_selesai_jkn = 'now()' WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
					AND date(create_time) = date('" . date('d-m-Y') . "') AND waktu_selesai_jkn IS NULL");
			}

			if ($kode_trans) {
				$regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE kode_trans = '{$kode_trans}'");
			} else {
				$regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE norm = '{$pid}' and no_antrian = '" . $no_antrian_new . "'
          AND date(create_time) = date('" . date('d-m-Y') . "') ");
			}
			if ($regpid) {
				/*
				//B: mobile_jknv2_new (perngiriman taskid 7 (newJKNtaskid))
				$kode_update = 7; // Sepakat acuan akhir waktu layan farmasi
				$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
				$petugas_id = $this->S['userdata']->pid;
				LoadClass('modules.webservice_jknv2');
				$jkn = new webservice_jknv2($base);
				$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); 
				if($ok_save_jkn){
					if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
						$jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid
					}
				}
				//E: mobile_jknv2_new (perngiriman taskid 7 (newJKNtaskid))
				*/
			}
		}

		if ($ok) {
			# update_penyerahan_lap
			if ($from == 'lap' && $kode_trans != '') {
				$dp = new dateparse;

				$rs_waktu = $base->dbQuery("SELECT
						waktu_pemrosesan, hitung_durasi_tera(tanggal, waktu_pemrosesan, 'id') AS selisih,
						waktu_selesai_proses, waktu_selesai_jkn
					FROM transaksi WHERE kode_trans = $kode_trans");
				$result = array(
					'status' => '1',
					'waktu_pemrosesan' => $rs_waktu->fields['waktu_pemrosesan'] == '' ? '' : $dp->dbtstamp2stringlong($rs_waktu->fields['waktu_pemrosesan']),
					'waktu_selesai_proses' => $rs_waktu->fields['waktu_selesai_proses'] == '' ? '' : $dp->dbtstamp2stringlong($rs_waktu->fields['waktu_selesai_proses']),
					'waktu_selesai_jkn' => $rs_waktu->fields['waktu_selesai_jkn'] == '' ? '' : $dp->dbtstamp2stringlong($rs_waktu->fields['waktu_selesai_jkn']),
					'selisih' => $rs_waktu->fields['selisih'],
				);

				// newJKNtaskid (Taskid 7 Pindah ke aksi "Selesai" pada plasma farmasi)
				/*
				//B: mobile_jknv2_new
				$regpid = $base->dbGetOne("SELECT noreg FROM transaksi WHERE kode_trans = ".$kode_trans);
				$kode_update = 7; // Sepakat acuan akhir waktu layan farmasi
				$data_req = array(); // DIkosongkan, pengambilan data di webservice_jknv2
				$petugas_id = $this->S['userdata']->pid;
				LoadClass('modules.webservice_jknv2');
				$jkn = new webservice_jknv2($base);
				$ok_save_jkn = $jkn->sub_save_log_jkn_new($base, '', $kode_update, $data_req, $petugas_id, $regpid); // hanya di save lokal tanpa kirim karna data belum lengkap
				if($ok_save_jkn){
					if($jkn->sub_get_config_send_jkn($base,$kode_update)){ // Cek config pengiriman
						$jkn->sub_send_log_jkn($base, '', $kode_update, $regpid); // Kirim taskid
					}
				}
				//E: mobile_jknv2_new
				*/

				die(json_encode($result));
			} else {
				die('1');
			}
		} else {
			die('0');
		}

	}/*}}}*/

	function sub_get_pasien($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$plasma = $this->get_var('plasma');
		$flag_antrian = $this->get_var('flag_antrian');
		$is_racikan = $this->get_var('is_racikan');
		$is_bpjs = $this->get_var('is_bpjs','','txt');
		$is_swicc = $this->get_var('is_swicc','','txt');

		$config_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'config_bpjs_plasma_single_ant'");

		$addsql = "";

		if ($plasma <> 't') {
			if ($is_racikan == 't') {
				$addsql = " AND a.no_antrian > 500 ";
			} else {
				$addsql = " AND a.no_antrian < 500 ";
			}
		}
		
		if ($is_bpjs == 't' && $is_swicc == 't') {
			//$addsql .= " AND c.ifirm_id = 1000";
			$addsql .= " AND a.kode_gk IN (215)";
		} else if($is_bpjs == 't') {
			$addsql .= " AND c.ifirm_id IN (1000,1001)";
			$addsql .= " AND a.kode_gk IN (77)";
		} else if ($is_swicc == 't') {
			$addsql .= " AND a.kode_gk IN (214)";
		} else {
			$addsql .= "AND COALESCE(c.ifirm_id, 0) NOT IN (1000,1001)";
			$addsql .= " AND a.kode_gk IN (77)";
		}


		$addWHERE = $addHAVING = $addFROM = $addORDER = $addGROUP = "";
		if (in_array($flag_antrian, array('A', 'B', 'C'))) {
			$addWHERE .= " AND a.flag_antrian = '$flag_antrian'";
			$addFROM = "FROM transaksi a";
			$addORDER = "ORDER BY no_antrian";
		} else {
			if ($flag_antrian == 'NR') {
				$addHAVING .= " AND (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) <= 0";
			} else if ($flag_antrian == 'R') {
				$addHAVING .= " AND (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) > 0";
			}
			/*$addFROM = "FROM plasma_single_antrian_checkin x
				INNER JOIN LATERAL jsonb_array_elements_text(x.other_data) id ON TRUE
				INNER JOIN transaksi a ON a.kode_trans = id::int4 ";
			$addGROUP = ", x.psacid";
			$addORDER = " ORDER BY (CASE 
					WHEN LEFT(x.single_antrian, 1) IN ('A','C') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(x.single_antrian, 1) IN ('A','C') ORDER BY x.create_time) - 1.1
					WHEN LEFT(x.single_antrian, 1) IN ('B') THEN ((ROW_NUMBER() OVER (PARTITION BY LEFT(x.single_antrian, 1) IN ('B') ORDER BY x.create_time)-1) / 3)
				END)";*/
			$addFROM = "FROM transaksi a";
			$addORDER = "ORDER BY no_antrian";
			$addORDER = " ORDER BY (CASE 
					WHEN LEFT(c.single_antrian, 1) IN ('A','C') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(c.single_antrian, 1) IN ('A','C') ORDER BY c.create_time) - 1.1
					WHEN LEFT(c.single_antrian, 1) IN ('B') THEN ((ROW_NUMBER() OVER (PARTITION BY LEFT(c.single_antrian, 1) IN ('B') ORDER BY c.create_time)-1) / 3)
				END)";
		}
		$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, pid_pemroses,pid_selesai_proses,
					   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
					   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan, a.plasmoid ,a.flag_antrian  
						 , c.single_antrian
						 , (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) > 0 AS is_racik
				{$addFROM}
				LEFT JOIN person b ON(b.pid=a.kode_dr)
				LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
				LEFT JOIN transaksi_d g ON a.kode_trans = g.kode_trans
				WHERE c.is_inpatient = 'f' AND telah_diserahkan IN (1,2,3,4) 
				AND a.no_antrian IS NOT NULL 
				AND a.flag_antrian IS NOT NULL
				$addWHERE
				-- revisi tgl 28 6 2012 agar yg muncul cma sadinten harita wae (pa ridwan)
				AND date(a.create_time) = date('" . date('d-m-Y') . "') 
                -- tambahan pas bayar baru muncul
                AND a.isshow_antrian = 't' 
                AND a.pid_selesai_proses is null
                $addsql
				GROUP BY a.kode_trans, b.pid, c.regpid {$addGROUP}
				HAVING 1=1 {$addHAVING}
        {$addORDER}";
		//telah_diserahkan IN (1,2) AND date('".date('d-m-Y')."') 
		$rs = $base->dbquery($sql);
		$count_row = $rs->recordcount();
		$status = 0;
		$no_antrian = $flag_antrian . '000';

		if ($plasma <> 't')
			$jumlah_row = (in_array($flag_antrian, array('C', 'R', 'NR'))) ? 9 : 4;
		else
			$jumlah_row = 8;

		$table = "";
		$text_status = "proses";
		if (!$rs->EOF) {
			while (!$rs->EOF) {
				if ($rs->fields['pid_pemroses'] != '' and $rs->fields['pid_selesai_proses'] == '') {
					$status = 2;
					$text_status = "Resep Siap Diserahkan";
					$colorna = "#F5FAF5";
					$colorna2 = "#4D9E27";
					$fcolor = "#4D9E27";
				} elseif ($rs->fields['pid_pemroses'] != '' and $rs->fields['pid_selesai_proses'] != '') {
					$status = 1;
					$text_status = "SELESAI";
					$fcolor = "";
				} else {
					$status = 0;
					$text_status = "Resep Sedang Disiapkan";
					$colorna = "#FBFBF6";
					$colorna2 = "#B2A62C";
					$fcolor = "#B2A62C";
				}


				if (in_array($flag_antrian, array('A', 'B', 'C'))) {
					$no_antrian = $rs->fields['flag_antrian'] . str_pad($rs->fields['no_antrian'], 3, "0", STR_PAD_LEFT);
				} else {
					$no_antrian = $rs->fields['single_antrian'];
				}
				$statusnya = $status;

				$table .= '<li style="overflow: hidden; border: 1px solid #ccc; border-radius: 3px; margin-bottom: 5px; background: ' . $colorna . '; box-shadow: 0 0 2px rgba(0,0,0,.08);">';
				$table .= '<div style="float: left; padding: 8px 20px; font-size: 32px; font-weight: bold; margin: 1px; margin-right: 10px; border-radius: 3px; background: ' . $colorna2 . '; border: 1px solid #ccc; color:  #FFFFFF;">' . $no_antrian . '</div>';
				$table .= '<div style="padding: 10px; font-size: 32px; color: ' . $fcolor . ';">' . $text_status . '</div>';
				$table .= '</li>';

				$rs->movenext();
			}
		}

		if ($count_row < $jumlah_row) {
			$rounding = $jumlah_row - $count_row;

			for ($a = 1; $a <= $rounding; $a++) {
				$nos = $a + $count_row;
				$table .= '<li style="overflow: hidden; border: 1px solid #ccc; border-radius: 3px; margin-bottom: 5px; background: {$colorna}; box-shadow: 0 0 2px rgba(0,0,0,.08);">';
				$table .= '<div style="float: left; padding: 8px 20px; font-size: 32px; font-weight: bold; margin: 1px; margin-right: 10px; border-radius: 3px; background: {$colorna2}; border: 1px solid #ccc; color:  #FFFFFF;">A000</div>';
				$table .= '<div style="padding: 10px; font-size: 32px; color: {$fcolor};">....</div>';
				$table .= '</li>';
			}
		}


		die($table);

	}/*}}}*/

	function sub_listresep_new($base) /*{{{*/
	{
		$kode_gk = $this->get_var('kode_gk');
		$awal = $this->get_var('awal');
		$flag_antrian = $this->get_var('flag_antrian');
		$date_now = date('d-m-Y');
		
		$is_bpjs = $this->get_var('is_bpjs','','txt');
		$is_swicc = $this->get_var('is_swicc','','txt');

		$config_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'config_bpjs_plasma_single_ant'");

	//	 if($this->S['userdata']->pid==1)$base->db->debug=true;
		$addWHERE = $addHAVING = $addFROM = $addORDER = $addGROUP = "";

		if ($is_bpjs == 't' && $is_swicc == 't') {
			//$addWHERE .= " AND c.ifirm_id = 1000";
			$addWHERE .= " AND a.kode_gk IN (215)";
		} else if($is_bpjs == 't') {
			$addWHERE .= " AND c.ifirm_id IN (1000,1001)";
			$addWHERE .= " AND a.kode_gk IN (77)";
		} else if ($is_swicc == 't') {
			$addWHERE .= " AND a.kode_gk IN (214)";
		} else {
			$addWHERE .= "AND COALESCE(c.ifirm_id, 0) NOT IN (1000,1001)";
			$addWHERE .= " AND a.kode_gk IN (77)";
                }		

		if (in_array($flag_antrian, array('A', 'B', 'C'))) {
			$addWHERE .= " AND a.flag_antrian = '$flag_antrian'";
			$addFROM = "FROM transaksi a ";
			$addORDER = "ORDER BY no_antrian";
		} else {
			if ($flag_antrian == 'NR') {
				$addHAVING .= " AND (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) <= 0";
			} else if ($flag_antrian == 'R') {
				$addHAVING .= " AND (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) > 0";
			}
			/*$addFROM = "FROM plasma_single_antrian_checkin x
				INNER JOIN LATERAL jsonb_array_elements_text(x.other_data) id ON TRUE
				INNER JOIN transaksi a ON a.kode_trans = id::int4 ";
			$addGROUP = ", x.psacid";
			$addORDER = " ORDER BY (CASE 
					WHEN LEFT(x.single_antrian, 1) IN ('A','C') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(x.single_antrian, 1) IN ('A','C') ORDER BY x.create_time) - 1.1
					WHEN LEFT(x.single_antrian, 1) IN ('B') THEN ((ROW_NUMBER() OVER (PARTITION BY LEFT(x.single_antrian, 1) IN ('B') ORDER BY x.create_time)-1) / 3)
				END)";*/
			$addFROM = "FROM transaksi a ";
			$addORDER = " ORDER BY (CASE
                        	WHEN LEFT(c.single_antrian, 1) IN ('A','C') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(c.single_antrian, 1) IN ('A','C') ORDER BY c.create_time) - 1.1
                            WHEN LEFT(c.single_antrian, 1) IN ('B') THEN ((ROW_NUMBER() OVER (PARTITION BY LEFT(c.single_antrian, 1) IN ('B') ORDER BY c.create_time)-1) / 3)
                        END)";
		}
		$sql = "SELECT RIGHT(c.no_sep, 4) AS last_sep,  no_resep, estimasi_waktu, telah_diserahkan, b.name_real AS dokter, pid_pemroses,
          pid_selesai_proses, a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid,
          TO_CHAR(a.waktu_pemrosesan, 'yyyy-mm-dd hh24:mi:ss') AS waktu_pemrosesan, a.plasmoid,
          a.flag_antrian, a.no_resep, a.is_send_wa, d.notif_wa
					, (count(g.kode_trans_d) FILTER(WHERE g.kode_brg = 'OBT00000')) > 0 AS is_racik
          , TO_CHAR(MIN(f.bill_date), 'yyyy-mm-dd hh24:mi:ss') AS waktu_billing
					, c.single_antrian
				{$addFROM}
        LEFT JOIN person b ON a.kode_dr = b.pid
        LEFT JOIN regpatient c ON a.noreg = c.regpid
        LEFT JOIN person d ON c.pid = d.pid
				LEFT JOIN transaksi_d g ON a.kode_trans = g.kode_trans
				LEFT JOIN bill_patient_row e ON g.kode_trans_d = e.bill_id AND e.bphid = 16
				LEFT JOIN bill_patient f ON e.bpid = f.bpid
        WHERE c.is_inpatient = 'f' AND telah_diserahkan IN (1, 2, 3, 4) AND a.no_antrian IS NOT NULL
          -- revisi tgl 28 6 2012 agar yg muncul cma sadinten harita wae (pa ridwan)
          AND DATE(a.create_time) = DATE('$date_now')
          -- telah_diserahkan IN (1,2) AND date('date_now')
          -- tambahan pas bayar baru muncul
          --AND a.pid_pemroses IS NULL 
          --AND a.pid_pemroses IS NULL AND pid_selesai_proses IS NULL
          AND (a.pid_pemroses IS NULL OR pid_selesai_proses IS NULL)
					AND a.isshow_antrian = 't'
					{$addWHERE}
				GROUP BY no_resep, estimasi_waktu, telah_diserahkan, b.name_real, pid_pemroses,
          pid_selesai_proses, a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid,
          TO_CHAR(a.waktu_pemrosesan, 'yyyy-mm-dd hh24:mi:ss'), a.plasmoid,
          a.flag_antrian, a.no_resep, a.is_send_wa, d.notif_wa {$addGROUP}
				HAVING 1=1 {$addHAVING}
        {$addORDER}";
		$rs = $base->dbquery($sql);

		$no = 1;
		$vtot_r = $vtot_nr = $status_baru = 0;
		$beda = false;
		while (!$rs->EOF) {
			// jika statusnya masih baru input yaitu 1 dan belum diambil
			if ($rs->fields['telah_diserahkan'] == '1' || $rs->fields['telah_diserahkan'] == '3') {
				if ($rs->fields['no_antrian'] >= 500)
					$vtot_r += 1;
				else
					$vtot_nr += 1;
			}

			if ($rs->fields['pid_pemroses'] != '' && $rs->fields['pid_selesai_proses'] == '')
				$status_baru = 2;
			elseif ($rs->fields['pid_pemroses'] != '' && $rs->fields['pid_selesai_proses'] != '')
				$status_baru = 1;
			else
				$status_baru = 0;

			$data_notif_wa = unserialize($rs->fields['notif_wa']);
			$is_send_wa = $data_notif_wa['is_kirim']['far'];

			$classname = '';
			$bill_duration = $rs->fields['waktu_billing'] == '' ? 0 : (strtotime('now') - strtotime($rs->fields['waktu_billing'])) / 60;
			if (
				$rs->fields['waktu_pemrosesan'] == '' &&
				(($rs->fields['is_racik'] == 't' && $bill_duration > 30) || ($rs->fields['is_racik'] == 'f' && $bill_duration > 15))
			) {
				$classname = 'overtime';
			}

			$dtJSON[$no] = array(
				'vnoantrian' => $rs->fields['flag_antrian'] . str_pad($rs->fields['no_antrian'], 3, "0", STR_PAD_LEFT),
				'vnorm' => $this->get_medical_record_id($rs->fields['pid']),
				'vnoresep' => $rs->fields['no_resep'],
				'vnamapas' => ucwords($rs->fields['nama_pasien']),
				'status' => $rs->fields['telah_diserahkan'],
				'status_baru' => $status_baru,
				'plasmoid' => $rs->fields['plasmoid'] == '' ? '' : $rs->fields['plasmoid'],
				'kode_trans' => $rs->fields['kode_trans'],
				'regpid' => $rs->fields['regpid'],
				'is_send_wa' => $is_send_wa,
				'is_kirim_wa' => $rs->fields['is_send_wa'],
				'waktu_billing' => $rs->fields['waktu_billing'],
				'classname' => $classname,
				'single_antrian' => $rs->fields['single_antrian'],
				'vlast_sep' => $rs->fields['last_sep']
			);

			if ($_SESSION['user_farmasi_list_resep'][$no] != $dtJSON[$no])
				$beda = true;

			$no++;
			$rs->MoveNext();
		}

		if ($beda == true || $awal == 0) {
			$dtJSON[0] = array(
				'status' => '1',
				'vtot_nr' => $vtot_nr,
				'vtot_r' => $vtot_r,
				'no' => $no,
			);
		} else {
			$dtJSON = '';
			$dtJSON[0] = array(
				'status' => '0',
			);
		}

		$_SESSION['user_farmasi_list_resep'] = $dtJSON;
		die(json_encode($dtJSON));
	} /*}}}*/

	function sub_listresep($base)/*{{{*/
	{
		$is_plasma_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_plasma_baru'");
		if ($is_plasma_baru == 't') {
			return $this->sub_listresep_new($base);
		}
		# pake plasma baru

		$kode_gk = $this->get_var('kode_gk');
		$awal = $this->get_var('awal');

		$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
					   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
					   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan, a.plasmoid   
				FROM transaksi a 
				LEFT JOIN person b ON(b.pid=a.kode_dr)
				LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
				WHERE c.is_inpatient = 'f' AND telah_diserahkan IN (1,2,3,4) AND a.kode_gk = $kode_gk 
				AND a.no_antrian IS NOT NULL 
				-- revisi tgl 28 6 2012 agar yg muncul cma sadinten harita wae (pa ridwan)
				AND date(a.create_time) = date('" . date('d-m-Y') . "') 
                -- tambahan pas bayar baru muncul
                AND a.isshow_antrian = 't' 
				ORDER BY no_resep DESC";
		//telah_diserahkan IN (1,2) AND date('".date('d-m-Y')."') 
		$rs = $base->dbquery($sql);
		$no = 1;
		$vtot_r = $vtot_nr = 0;
		$beda = false;
		while (!$rs->EOF) {
			//jika statusnya masih baru input yaitu 1 dan belum diambil
			if (($rs->fields['telah_diserahkan'] == '1') || ($rs->fields['telah_diserahkan'] == '3')) {
				if ($rs->fields['no_antrian'] >= 500) {
					$vtot_r += 1;
				} else {
					$vtot_nr += 1;
				}
			}

			$dtJSON[$no] = array(
				'vnoantrian' => str_pad($rs->fields['no_antrian'], 3, "0", STR_PAD_LEFT),
				'vnorm' => $this->get_medical_record_id($rs->fields['pid']),
				'vnamapas' => $rs->fields['nama_pasien'],
				'status' => $rs->fields['telah_diserahkan'],
				'plasmoid' => ($rs->fields['plasmoid'] == '') ? '' : $rs->fields['plasmoid'],
			);
			if ($_SESSION['user_farmasi_list_resep'][$no] != $dtJSON[$no]) {
				$beda = true;
			}
			$no++;
			$rs->moveNext();
		}
		if (($beda == true) || ($awal == 0)) {
			$dtJSON[0] = array(
				'status' => '1',
				'vtot_nr' => $vtot_nr,
				'vtot_r' => $vtot_r,
				'no' => $no,
			);
		} else {
			$dtJSON = '';
			$dtJSON[0] = array(
				'status' => '0',
			);
		}
		$_SESSION['user_farmasi_list_resep'] = $dtJSON;
		die(json_encode($dtJSON));
	}

	function sub_cekpasien($base)/*{{{*/
	{
		$curr = @intval($this->get_var('curr')); // current antrian
		$jenis = $this->get_var('jenis'); // nr = nonracikan, r = racikan
		$type = $this->get_var('type'); // next, before, panggil
		$kode_gk = $this->get_var('kode_gk');

		//validasi query
		if ($jenis == 'nr') {
			$add_jenis = " AND a.no_antrian < 500 ";
			$vnoawal = '000';
		} elseif ($jenis == 'r') {
			$add_jenis = " AND a.no_antrian > 500 ";
			$vnoawal = '500';
		}

		//add extra tambahan wejangan pa luki, ktnya kalo di transaksi udah ada nilai plasmoid nya gak bisa ditake over ama plasma lain
		//intinya cman bisa ngakses yg null atau yg plasmanya sendiri
		//6-8-2012
		$plasma = $this->get_var('plasma');
		$add_jenis .= " AND ( a.plasmoid IS NULL OR a.plasmoid = $plasma ) ";

		if ($type == 'next') {
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan 
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE a.no_antrian > $curr AND a.kode_gk = $kode_gk 
					  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
                      -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY no_antrian ASC 
					LIMIT 1";
		} else if ($type == 'before') {
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan 
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE a.no_antrian < $curr AND a.kode_gk = $kode_gk 
					  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
                      -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY no_antrian DESC 
					LIMIT 1";
		} else if ($type == 'first') {
			//ini no antriannya ASC limit satu dah dapet first
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan 
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE a.kode_gk = $kode_gk 
					  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY no_antrian ASC 
					LIMIT 1";
		} else if ($type == 'last') {
			//ini no antriannya DESC limit satu dah dapet last
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan 
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE a.kode_gk = $kode_gk 
					  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY no_antrian DESC 
					LIMIT 1";
		} else if ($type == 'jump') {
			$jumpno = $this->get_var('jumpno');
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan 
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE a.no_antrian = $jumpno AND a.kode_gk = $kode_gk 
					  AND date(a.create_time) = date('" . date('d-m-Y') . "') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY no_antrian DESC 
					LIMIT 1";
		}
		$rs = $base->dbquery($sql);
		if ($rs->EOF) {
			$dtJSON[] = array('status' => '0');
		} else {
			$no = 1;
			while (!$rs->EOF) {
				$dtJSON[$no] = array(
					'vnoantrian' => str_pad($rs->fields['no_antrian'], 3, "0", STR_PAD_LEFT),
					'vnorm' => $this->get_medical_record_id($rs->fields['pid']),
					'vnamapas' => $rs->fields['nama_pasien'],
					'status' => $rs->fields['telah_diserahkan'],
					'no_resep' => $rs->fields['no_resep'],
					'regpid' => $rs->fields['regpid'],
				);
				$no++;
				$rs->moveNext();
			}
			$dtJSON[0] = array(
				'status' => '1',
			);
		}
		die(json_encode($dtJSON));
	}

	function sub_simpanpasien($base)/*{{{*/
	{
		$curr = @intval($this->get_var('curr')); // current antrian
		$jenis = $this->get_var('jenis'); // nr = nonracikan, r = racikan
		$kode_gk = $this->get_var('kode_gk');

		//buat keperluan update status antrian
		$regpid = $this->get_var('regpid');
		$no_resep = $this->get_var('no_resep');
		$cecked = $this->get_var('cecked');
		$plasma = $this->get_var('plasma');
		//update jika antrian tidak 000 //dan noresep dan regpid ada //cecked ada
		if (($curr != 0) && ($no_resep != "") && ($regpid != "") && ($cecked != "") && ($plasma != "")) {
			$oke = $this->_update_transaksi($base, $no_resep, $regpid, $cecked, $plasma);
			if (!$oke) {
				$dtJSON[] = array('status' => '0');
			} else {
				$dtJSON[0] = array('status' => '1');
			}
		} else {
			$dtJSON[] = array('status' => '0');
		}
		die(json_encode($dtJSON));
	}

	function _update_transaksi($base, $no_resep, $regpid, $cecked, $plasma)/*{{{*/
	{
		$status = '1';
		$oke = false;
		if ($cecked == 'sdh') {
			$status = '4';
			$addup .= ' , waktu_penyerahan = now(), pid_penyerah = ' . $_SESSION['userdata']->pid;
		} elseif ($cecked == 'blm') {
			$status = '3';
			$addup .= ' , waktu_penyerahan = NULL, pid_penyerah = NULL ';
		}

		if ($status != 1) {
			//cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
			//terkait wejangan pa luki multiplasma
			$cek = $base->dbGetOne("SELECT plasmoid FROM transaksi WHERE no_resep = '" . $no_resep . "' AND noreg = " . $regpid);
			if (($cek == '') || ($cek == $plasma)) {
				//cek kalo waktu selesai proses null isi pake now
				$cekx = $base->dbGetOne("SELECT waktu_selesai_proses FROM transaksi WHERE no_resep = '" . $no_resep . "' AND noreg = " . $regpid);
				if ($cekx == '') {
					$addup .= ' , waktu_selesai_proses = now(), pid_selesai_proses = ' . $_SESSION['userdata']->pid;
				}
				$ok = $base->dbQuery("UPDATE transaksi SET 
									  telah_diserahkan = $status, 
									  plasmoid = $plasma {$addup}
									  WHERE no_resep = '" . $no_resep . "' AND noreg = " . $regpid);
				if ($ok) {
					$oke = true;
				}
			}
		}
		return $oke;
	}

	function sub_uppanggil($base)/*{{{*/
	{
		$curr = @intval($this->get_var('curr')); // current antrian
		$jenis = $this->get_var('jenis'); // nr = nonracikan, r = racikan
		$kode_gk = $this->get_var('kode_gk');

		//buat keperluan update status antrian
		$regpid = $this->get_var('regpid');
		$no_resep = $this->get_var('no_resep');
		$plasma = $this->get_var('plasma');
		//update jika antrian tidak 000 //dan noresep dan regpid ada //cecked ada
		if (($curr != 0) && ($no_resep != "") && ($regpid != "") && ($plasma != "")) {
			$oke = $this->_update_current($base, $no_resep, $kode_gk, $regpid, $plasma, $jenis);
			if (!$oke) {
				$dtJSON[] = array('status' => '0');
			} else {
				$dtJSON[] = array('status' => '1');
			}
		} else {
			$dtJSON[] = array('status' => '0');
		}
		die(json_encode($dtJSON));
	}

	function _update_current($base, $no_resep, $kode_gk, $regpid, $plasma, $jenis)/*{{{*/
	{
		$oke = false;
		//cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
		//terkait wejangan pa luki multiplasma
		$cek = $base->dbGetOne("SELECT plasmoid FROM transaksi WHERE no_resep = '" . $no_resep . "' AND noreg = " . $regpid);
		if (($cek == '') || ($cek == $plasma)) {
			//update yg lain false dulu untuk jeninsya nonracikan dan racikan
			//jadi intinya dalam sehari dalam 1 plasma hanya boleh ada 2 plasmocur row true
			$base->db->begintrans();
			//terkait jenis
			if ($jenis == 'nr') {
				$add_jenis = " AND no_antrian < 500 ";
			} elseif ($jenis == 'r') {
				$add_jenis = " AND no_antrian > 500 ";
			}
			$ok = $base->dbQuery("UPDATE transaksi SET plasmocur = false 
								  WHERE kode_gk = $kode_gk  
								  -- hari ini
								  AND date(create_time) = date('" . date('d-m-Y') . "') 
								  -- husus plasmanya aja
								  AND plasmoid = $plasma 
								  $add_jenis ");
			$ok = $base->dbQuery("UPDATE transaksi SET 
								  plasmocur = true, 
								  plasmoid = $plasma 
								  WHERE no_resep = '" . $no_resep . "' AND noreg = " . $regpid);
			if ($ok) {
				$base->db->commitTrans();
				$oke = true;
			} else {
				$base->db->rollBackTrans();
			}
		}
		return $oke;
	}

	function sub_view_farmasi_plasma($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_farmasi_pls.html');
		$tpl->defineDynamicBlock(array('rowlist_js'));
		$kode_gk = $this->get_var('kode_gk');
		$noplasma = $this->get_var('lokplas', 1);
		$vcnr = "000";
		$vcr = "500";
		$vtot_nr = $vtot_r = "0";
		$batasrow = 3;
		$page = 0;
		$no = 1;
		while ($no <= $batasrow) {
			$tpl->assignDynamic('rowlist_js', array(
				'no' => $no,
			));
			$tpl->parseConcatDynamic('rowlist_js');
			$no++;
		}

		$tpl->assign(array(
			//defaul angkana
			'VCNR' => $vcnr,
			'VCR' => $vcr,
			//default total
			'VTOT_NR' => $vtot_nr,
			'VTOT_R' => $vtot_r,
			'batasrow' => $batasrow,
			'kode_gk' => $kode_gk,
			'VNOPLASMA' => $noplasma,
			'lokplas' => $noplasma,
			'page' => $page,
			'SID' => MYSID,
		));
		$this->tpl = $tpl;
	}

	function sub_currentplasma($base)/*{{{*/
	{
		$kode_gk = $this->get_var('kode_gk');
		$plasma = $this->get_var('plasma', 1);
		$awal = $this->get_var('awal');

		//cari currentnya dulu g hari ini , biar pas reload halaman langsung weh ke currentnya
		$sql = $this->_query_current_nrac($base, $kode_gk, $plasma);
		$curr_nr = $base->dbQuery($sql);
		if ($curr_nr->EOF) {
			$vcnr = "000";
		} else {
			$vcnr = str_pad($curr_nr->fields['no_antrian'], 3, "0", STR_PAD_LEFT);
		}
		//jika si sesionnya beda maka ubah di plasmana
		if (($_SESSION['plasma_farmasi']['current_nrac'] != $vcnr && $vcnr != "000") || $awal == 0) {
			$dtJSON['current_nrac'] = array(
				'status' => '1',
				'antrian' => $vcnr,
				'nama' => $curr_nr->fields['nampas'],
				'reg' => $curr_nr->fields['no_reg'],
				'mr' => $this->get_medical_record_id($curr_nr->fields['pid']),
			);
			$_SESSION['plasma_farmasi']['current_nrac'] = $vcnr;
		} else {
			$dtJSON['current_nrac'] = array(
				'status' => '0',
			);
		}


		$sql = $this->_query_current_rac($base, $kode_gk, $plasma);
		$curr_r = $base->dbQuery($sql);
		if ($curr_r->EOF) {
			$vcr = "500";
		} else {
			$vcr = $curr_r->fields['no_antrian'];
		}
		//jika si sesionnya beda maka ubah di plasmana
		if (($_SESSION['plasma_farmasi']['current_rac'] != $vcr && $vcr != "500") || $awal == 0) {
			$dtJSON['current_rac'] = array(
				'status' => '1',
				'antrian' => $vcr,
				'nama' => $curr_r->fields['nampas'],
				'reg' => $curr_r->fields['no_reg'],
				'mr' => $this->get_medical_record_id($curr_r->fields['pid']),
			);
			$_SESSION['plasma_farmasi']['current_rac'] = $vcr;
		} else {
			$dtJSON['current_rac'] = array(
				'status' => '0',
			);
		}

		//untuk total non racikan
		$sql = "SELECT count(a.kode_trans)   
				FROM transaksi a 
				WHERE  telah_diserahkan IN (1,3) AND a.kode_gk = $kode_gk 
				AND date(a.create_time) = date('" . date('d-m-Y') . "') 
				AND ( plasmoid = $plasma OR plasmoid is NULL )
				AND no_antrian < 500 
                -- tambahan pas bayar baru muncul
                AND a.isshow_antrian = 't' 
				AND a.kode_gk = $kode_gk ";
		$jmlnr = $base->dbGetOne($sql);
		if ($_SESSION['plasma_farmasi']['count_nrac'] != $jmlnr || $awal == 0) {
			$dtJSON['count_nrac'] = array(
				'status' => '1',
				'jml' => $jmlnr,
			);
		} else {
			$dtJSON['count_nrac'] = array(
				'status' => '0',
			);
		}
		//untuk total non racikan
		$sql = "SELECT count(a.kode_trans)   
				FROM transaksi a 
				WHERE  telah_diserahkan IN (1,3) AND a.kode_gk = $kode_gk 
				AND date(a.create_time) = date('" . date('d-m-Y') . "') 
				AND ( plasmoid = $plasma OR plasmoid is NULL )
				AND no_antrian > 500 
                -- tambahan pas bayar baru muncul
                AND a.isshow_antrian = 't' 
				AND a.kode_gk = $kode_gk ";
		$jmlr = $base->dbGetOne($sql);
		if ($_SESSION['plasma_farmasi']['count_rac'] != $jmlr || $awal == 0) {
			$dtJSON['count_rac'] = array(
				'status' => '1',
				'jml' => $jmlr,
			);
		} else {
			$dtJSON['count_rac'] = array(
				'status' => '0',
			);
		}
		$_SESSION['plasma_farmasi']['count_nrac'] = $jmlnr;
		$_SESSION['plasma_farmasi']['count_rac'] = $jmlr;
		die(json_encode($dtJSON));
	}

	function sub_listplasma($base)/*{{{*/
	{
		$batasrow = $this->get_var('batasrow');
		$lokplas = $this->get_var('lokplas');
		$kode_gk = $this->get_var('kode_gk');
		$page = $this->get_var('page', 0);
		$offset = $page * $batasrow;
		$dtJSON = array();
		//untuk di plasma ini yg dimunculkan yg masih belum diberikan status 1=insert, 3, belum diambil
		$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
					   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
					   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan, a.plasmoid   
				FROM transaksi a 
				LEFT JOIN person b ON(b.pid=a.kode_dr)
				LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
				WHERE  telah_diserahkan IN (1,3) AND a.kode_gk = $kode_gk 
				-- revisi tgl 28 6 2012 agar yg muncul cma sadinten harita wae (pa ridwan)
				AND date(a.create_time) = date('" . date('d-m-Y') . "') 
				AND ( plasmoid = $lokplas OR plasmoid is NULL ) 
                -- tambahan pas bayar baru muncul 
                AND a.isshow_antrian = 't' 
				AND a.no_antrian IS NOT NULL 
				ORDER BY no_resep ASC 
				LIMIT $batasrow OFFSET $offset ";
		$rs = $base->dbquery($sql);
		//jika query eof dan pagenya > 0 maka balikin ke 0
		if (($rs->EOF) && ($page > 0)) {
			$page = $offset = 0;
			$sql = "SELECT no_resep,  estimasi_waktu, telah_diserahkan, b.name_real AS dokter, 
						   a.nama_pasien, a.kode_trans, a.no_antrian, c.pid, c.regpid, 
						   to_char(a.waktu_pemrosesan,'yyyy-mm-dd hh24:mi:ss') as waktu_pemrosesan, a.plasmoid   
					FROM transaksi a 
					LEFT JOIN person b ON(b.pid=a.kode_dr)
					LEFT JOIN regpatient c ON(c.regpid=a.noreg) 
					WHERE  telah_diserahkan IN (1,3) AND a.kode_gk = $kode_gk 
					-- revisi tgl 28 6 2012 agar yg muncul cma sadinten harita wae (pa ridwan)
					AND date(a.create_time) = date('" . date('d-m-Y') . "') 
					AND ( plasmoid = $lokplas OR plasmoid is NULL ) 
                    -- tambahan pas bayar baru muncul
                    AND a.isshow_antrian = 't' 
					AND a.no_antrian IS NOT NULL 
					ORDER BY no_resep ASC 
					LIMIT $batasrow OFFSET $offset ";
			$rs = $base->dbQuery($sql);
		}
		if ($rs->EOF) {
			$dtJSON[] = array(
				'status' => '0',
				'nextpage' => '0',
			);
		} else {
			$dtJSON[] = array(
				'status' => '1',
				'nextpage' => $page + 1,
			);
			$no_urut = $offset + 1;
			while (!$rs->EOF) {
				$namax = $rs->fields['nama_pasien'];
				if (strlen($namax) > 21) {
					$namax = substr($namax, 0, 21);
					while (substr($namax, -1) != ' ')
						$namax = substr($namax, 0, -1);
					$namax = trim($namax) . '...';
				}
				$dtJSON[] = array(
					'no_antrian' => str_pad($rs->fields['no_antrian'], 3, "0", STR_PAD_LEFT),
					'no_rm' => $this->get_medical_record_id($rs->fields['pid']),
					'no_resep' => $rs->fields['no_resep'],
					'nama_pasien' => $namax,
				);
				$rs->movenext();
			}
		}
		die(json_encode($dtJSON));
	}


	function sub_report_waktu_antrian($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('report_waktu_antrian.html');

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$selisih = $this->get_var('selisih');
		$nama = $this->get_var('nama');
		$pid = $this->get_var('pid');
		$no_resep = $this->get_var('no_resep');

		$tipe_resep = $this->get_var('tipe_resep');
		$sq_cbtr = "SELECT 'Non Racikan', 'racikan' UNION ALL
						SELECT 'Racikan', 'nonracikan'";
		$rs_cbtr = $base->dbquery($sq_cbtr);
		$cbtr = $rs_cbtr->getMenu2('tipe_resep', $tipe_resep, true, false, true, ' id="tipe_resep" class="textbox"');

		$status_resep = $this->get_var('status_resep');
		$sq_cbsr = "SELECT 'Sudah Diambil', 'sudah' UNION ALL
						SELECT 'Belum Diambil', 'belum'";
		$rs_cbsr = $base->dbquery($sq_cbsr);
		$cbsr = $rs_cbsr->getMenu2('status_resep', $status_resep, true, false, true, ' id="status_resep" class="textbox"');

		/*$smat = $this->get_var('smat','=');
		$sq_cbmat = "SELECT '=', 1 UNION ALL
					 SELECT '>', 2 UNION ALL
					 SELECT '>=', 3 UNION ALL
					 SELECT '<', 4 UNION ALL
					 SELECT '<=', 5";
		$rs_cbmat = $base->dbquery($sq_cbmat);
		$cbmat    = $rs_cbmat->getMenu2('smat',$smat,false,false,true,' id="smat" class="textbox"');
		*/
		$kode_gk = $this->get_var('kode_gk');
		// if($kode_gk != "") $addgk = " AND kode_otoritas_d = $kode_gk  ";
		$sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
				 FROM mst_otoritas_d b WHERE is_apotek='1' $addgk 
				 ORDER BY otoritas_d DESC";
		$rs_gudang = $base->dbquery($sql);
		$cbgudang = $rs_gudang->getMenu2('kode_gk', $kode_gk, false, false, 0, 'id="kode_gk"');

		$firm = $this->get_var('firm');
		$sq_firm = "SELECT 'Umum', -1 AS id UNION ALL
			SELECT type_name, ftid AS id FROM firm_type WHERE ftid IN (1,2,3)
			ORDER BY id";
		$rs_firm = $base->dbquery($sq_firm);
		$cbfirm = $rs_firm->getMenu2('firm', $firm, true, false, true, ' id="firm" class="textbox"');

		$jns_resep = $this->get_var('jns_resep');
		$rs_jns_resep = $base->dbQuery("SELECT 'UDD DOKTER' AS judul, -1 AS mjrid
			UNION ALL
			SELECT 'ORDER PERAWAT' AS judul, -2 AS mjrid
			UNION ALL
			SELECT judul, mjrid FROM mst_jenis_resep WHERE is_deleted IS NOT TRUE ORDER BY mjrid");
		$cb_jns_resep = $rs_jns_resep->GetMenu2('jns_resep', $jns_resep, true, false, 0, 'class="textbox" id="jns_resep"');

		$hcid = $this->get_var('hcid');
		$rs_hcid = $base->dbQuery("SELECT class_name, hcid FROM hotel_class ORDER BY class_name");
		$cb_hcid = $rs_hcid->GetMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"');

		$room = $this->get_var('room');
		$rs_room = $base->dbQuery("SELECT DISTINCT room_prefix, room_prefix FROM hotel_room ORDER BY room_prefix");
		$cb_room = $rs_room->GetMenu2('room', $room, true, false, 0, 'class="textbox" id="room"');

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'CBTR' => $cbtr,
			'CBSR' => $cbsr,
			'CBFIRM' => $cbfirm,
			'CBJENIS' => $cb_jns_resep,
			'CBHCID' => $cb_hcid,
			'CBROOM' => $cb_room,
			//'CBMAT'		=> $cbmat,
			//'vselisih'	=> $selisih,
			'CBGUDANG' => $cbgudang,
			'PID' => trim($pid),
			'NAMA' => trim($nama),
			'NO_RESEP' => trim($no_resep),
		));

		if ($this->get_var('is_show') == 't') {
			$this->_report_waktu_antrian_grid($base);
			$tpl->assign('GRID', $this->tpl ? $this->tpl->parsedPage() : '');
		} else {
			$tpl->assign('GRID', '');
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function _report_waktu_antrian_grid($base, $prn = '_grid')/*{{{*/
	{
		// if($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('report_waktu_antrian' . $prn . '.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		//get post variable
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		//$smat = $this->get_var('smat','=');
		//$selisih = $this->get_var('selisih');
		$tipe_resep = $this->get_var('tipe_resep');
		$status_resep = $this->get_var('status_resep');
		$kode_gk = $this->get_var('kode_gk');
		$nama = trim($this->get_var('nama'));
		$pid = trim(str_replace("-", "", $this->get_var('pid')));
		$no_resep = trim($this->get_var('no_resep'));
		$firm = $this->get_var('firm');
		$jns_resep = $this->get_var('jns_resep');
		$hcid = $this->get_var('hcid');
		$room = $this->get_var('room');

		$addsql = "";
		//tentukan addsql berdasarkan post
		//if($tgl1!='') $addsql .= " AND date(c.reg_date) >= date('$tgl1') ";
		//if($tgl2!='') $addsql .= " AND date(c.reg_date) <= date('$tgl2') ";
		if ($tgl1 != '')
			$addsql .= " AND date(a.tanggal) >= date('$tgl1') ";
		if ($tgl2 != '')
			$addsql .= " AND date(a.tanggal) <= date('$tgl2') ";

		//if($selisih!='') $addsql .= " AND date_trunc('SECOND',(a.waktu_penyerahan-a.create_time)) $smat '$selisih MINUTES'::interval";
		if ($tipe_resep == 'racikan') {
			$addsql .= " AND a.no_antrian < 500 ";
		} elseif ($tipe_resep == 'nonracikan') {
			$addsql .= " AND a.no_antrian > 500 ";
		}
		if ($status_resep == 'sudah') {
			$addsql .= " AND a.waktu_penyerahan IS NOT NULL ";
		} elseif ($status_resep == 'belum') {
			$addsql .= " AND a.waktu_penyerahan IS NULL ";
		}
		if ($kode_gk != '')
			$addsql .= " AND a.kode_gk = $kode_gk ";
		if ($nama != '')
			$addsql .= " AND a.nama_pasien ILIKE '%$nama%' ";
		if ($pid != '')
			$addsql .= " AND c.pid = $pid ";
		if ($no_resep != '')
			$addsql .= " AND a.no_resep = '$no_resep' ";
		if ($hcid != '')
			$addsql .= " AND g.hcid = $hcid ";
		if ($room != '')
			$addsql .= " AND g.room_prefix = '$room' ";

		if ($jns_resep == -1)
			$addsql .= " AND h.type_data = '1' AND h.is_nurse IS NOT TRUE";
		else if ($jns_resep == -2)
			$addsql .= " AND h.type_data = '3' AND h.is_nurse IS TRUE";
		else if ($jns_resep != '')
			$addsql .= " AND h.jns_resep = $jns_resep ";

		switch ($firm) {
			case -1:
				$addsql .= " AND c.ifirm_id IS NULL";
				break;
			case 1:
			case 2:
			case 3:
				$addsql .= " AND d.ftid = {$firm}";
				break;
			default:
				break;
		}

		//query utama
		$sql = "SELECT a.no_resep, a.telah_diserahkan, a.plasmoid, to_char(a.create_time,'yyyy-mm-dd hh24:mi:ss') as create_time,		
				a.nama_pasien, a.kode_trans, a.flag_antrian||a.no_antrian AS no_antrian, a.flag_antrian,
				format_rm(c.pid) as norm, c.regpid, to_char(c.reg_date, 'yyyy-mm-dd') as reg_date,
				a.tanggal AS tanggal_transaksi
				, a.waktu_pemrosesan
				, a.waktu_selesai_proses
				, hitung_durasi_tera(a.tanggal, waktu_pemrosesan, 'id') AS selisihwaktu
				, COALESCE(d.ifirm_name, 'Umum') AS ifirm_name
				, a.waktu_selesai_jkn
				, (count(b.kode_trans_d) FILTER(WHERE b.kode_brg = 'OBT00000')) > 0 AS is_racik
				, MIN(f.bill_date) AS waktu_billing
				, g.class_name, g.room_prefix
				, (CASE
					WHEN h.type_data = '1' AND h.is_nurse IS NOT TRUE THEN 'UDD DOKTER'
					WHEN h.type_data = '3' AND h.is_nurse IS TRUE THEN 'ORDER PERAWAT'
					ELSE i.judul
				END) AS judul
			FROM transaksi a
			LEFT JOIN transaksi_d b ON (a.kode_trans = b.kode_trans)
			INNER JOIN regpatient c ON(c.regpid=a.noreg) 
			LEFT JOIN insurance_firm d ON c.ifirm_id = d.ifirm_id
			LEFT JOIN bill_patient_row e ON b.kode_trans_d = e.bill_id AND e.bphid = 16 AND e.numcount > 0
			LEFT JOIN bill_patient f ON e.bpid = f.bpid
			LEFT JOIN vhotel_allbed g ON c.current_bed_nr = g.hbid
			LEFT JOIN transaksi_daily h ON a.kode_trans_daily = h.kode_trans
			LEFT JOIN mst_jenis_resep i ON h.jns_resep = i.mjrid
			WHERE 1 = 1 {$addsql}
			GROUP BY a.no_resep, a.telah_diserahkan, a.plasmoid, to_char(a.create_time,'yyyy-mm-dd hh24:mi:ss'),		
				a.nama_pasien, a.kode_trans, a.flag_antrian||a.no_antrian, a.flag_antrian,
				format_rm(c.pid), c.regpid, to_char(c.reg_date, 'yyyy-mm-dd'),
				a.tanggal, a.waktu_pemrosesan, a.waktu_selesai_proses
				, hitung_durasi_tera(a.tanggal, waktu_pemrosesan, 'id')
				, COALESCE(d.ifirm_name, 'Umum'), a.waktu_selesai_jkn
				, g.class_name, g.room_prefix, (CASE
          WHEN h.type_data = '1' AND h.is_nurse IS NOT TRUE THEN 'UDD DOKTER'
          WHEN h.type_data = '3' AND h.is_nurse IS TRUE THEN 'ORDER PERAWAT'
          ELSE i.judul
        END)
			ORDER BY a.tanggal DESC";
		//echo '<pre>'.$sql.'</pre>';die();
		if ($prn == '_prn') {
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT', '');
			$no = 0;
		} else {
			$rss = $base->db->Execute($sql);
			$count_row = $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rsn = $rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");

			if ($count_row > $base->kcfg['maxnum']) {
				for ($y = 0; $y < count($links); $y++) {
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT', $l);
			} else {
				$tpl->assign('PREVNEXT', '');
			}
			$no = ($this->get_var('row', 0) * 20);
		}

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td colspan=99>Data Tidak Ditemukan</td></tr>');
		} else {
			while (!$rs->EOF) {

				# update_penyerahan_lap
				/*
				# if ($rs->fields['waktu_penyerahan'] == '') {
				if ($rs->fields['waktu_selesai_proses'] == '' && $rs->fields['waktu_pemrosesan'] == '') {
					$tgl_serah = "<b><a href='#' style='cursor:pointer;' onClick='update_ambil_obat(".$rs->fields['kode_trans'].");' >Serahkan Obat</a></b>";
				} else {
					$tgl_serah = substr($dp->dbtstamp2stringlong($rs->fields['waktu_penyerahan']),0,-3);
				}
				*/


				$onclick = "";
				if ($rs->fields['waktu_pemrosesan'] == '') {
					$onclick = "update_trans('{$rs->fields['norm']}', '{$rs->fields['no_antrian']}', '{$rs->fields['flag_antrian']}', {$rs->fields['kode_trans']}, 2);";
					$wkt_siap = "<b><a href=\"#\" style=\"cursor:pointer;\" onClick=\"{$onclick}\">Obat Sudah Siap</a></b>";
				} else {
					$wkt_siap = $dp->dbtstamp2stringlong($rs->fields['waktu_pemrosesan']);
				}

				$onclick = "";
				if ($rs->fields['waktu_selesai_proses'] == '') {
					$onclick = "update_trans('{$rs->fields['norm']}', '{$rs->fields['no_antrian']}', '{$rs->fields['flag_antrian']}', {$rs->fields['kode_trans']}, 1);";
					$wkt_selesai = "<b><a href=\"#\" style=\"cursor:pointer;\" onClick=\"{$onclick}\">Obat Sudah Selesai</a></b>";
				} else {
					$wkt_selesai = $dp->dbtstamp2stringlong($rs->fields['waktu_selesai_proses']);
				}

				$onclick = "";
				if ($rs->fields['waktu_selesai_jkn'] == '') {
					$onclick = "update_trans('{$rs->fields['norm']}', '{$rs->fields['no_antrian']}', '{$rs->fields['flag_antrian']}', {$rs->fields['kode_trans']}, -1);";
					$wkt_panggil = "<b><a href=\"#\" style=\"cursor:pointer;\" onClick=\"{$onclick}\">Obat Sudah Dipanggil</a></b>";
				} else {
					$wkt_panggil = $dp->dbtstamp2stringlong($rs->fields['waktu_selesai_jkn']);
				}

				$classname = '';
				$bill_duration = $rs->fields['waktu_billing'] == '' ? 0 : (strtotime('now') - strtotime($rs->fields['waktu_billing'])) / 60;
				if (
					$rs->fields['waktu_pemrosesan'] == '' &&
					(($rs->fields['is_racik'] == 't' && $bill_duration > 30) || ($rs->fields['is_racik'] == 'f' && $bill_duration > 15))
				) {
					$classname = 'overtime';
				}

				$tglnya = strtotime($rs->fields['tanggal_transaksi']);
				$waktunya = strtotime(date('d-m-Y H:i:s', strtotime($rs->fields['waktu_pemrosesan'])));
				if ($waktunya != '') {
					$datediff = ($waktunya - $tglnya);
					$modhour = fmod($datediff, 3600);
					$diffhour = ($datediff / 3600);
					$diffmin = $modhour / 60;
					$diffsec = fmod($modhour, 60);
					$selisihnya = str_pad(floor($diffhour), 2, "0", STR_PAD_LEFT) . ':' . str_pad(floor($diffmin), 2, "0", STR_PAD_LEFT) . ':' . str_pad($diffsec, 2, "0", STR_PAD_LEFT);
				} else {
					$selisihnya = '';
				}

				$tpl->assignDynamic('row', array(
					'VNO' => ++$no,
					'VREGDATE' => $dp->dbtstamp2string($rs->fields['reg_date']),
					'VRM' => $rs->fields['norm'],
					'VNAMA' => $rs->fields['nama_pasien'],
					'VNORES' => $rs->fields['no_resep'],
					'VNOAN' => $rs->fields['no_antrian'],
					'KODE_TRANS' => $rs->fields['kode_trans'],
					'VCREATE' => $dp->dbtstamp2stringlong($rs->fields['create_time']),
					'VSERAH' => $tgl_serah,
					'VSELESAI' => $dp->dbtstamp2stringlong($rs->fields['waktu_selesai_proses']),
					// 'VSELISIH'  => substr($rs->fields['selisihwaktu'],0,-3),

					'VTGL_RESEP' => $dp->dbtstamp2stringlong($rs->fields['tanggal_transaksi']),
					'VWKT_BILL' => $dp->dbtstamp2stringlong($rs->fields['waktu_billing']),
					'VWKT_SIAP' => $wkt_siap,
					'VWKT_SERAH' => $wkt_selesai,
					'VWKT_PANGGIL' => $wkt_panggil,
					'VSELISIH' => $selisihnya,//$rs->fields['selisihwaktu'],
					'VIFIRM_NAME' => $rs->fields['ifirm_name'],
					'VCLASSNAME' => $classname,

					'VKELAS' => $rs->fields['class_name'],
					'VRUANG' => $rs->fields['room_prefix'],
					'VJENIS' => $rs->fields['judul'],
				));
				$tpl->parseConcatDynamic('row');

				$total_charge += $rs->fields['chargeable'];
				$rs->moveNext();
			}
		}
		$print = $this->get_var('prn');
		if ($print == 't')
			$onload = 'window.print();';
		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'tipe_resep' => $tipe_resep,
			'status_resep' => $status_resep,
			'kode_gk' => $kode_gk,
			'VONLOAD' => $onload,
			'firm' => $firm,
			'SID' => MYSID
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_update_transaksi2($base)/*{{{*/
	{
		$dp = new dateparse;
		if ($this->get_var('kode_trans') != '') {
			$ok = $base->dbQuery("UPDATE transaksi SET 
						  telah_diserahkan = 4, 
						  waktu_penyerahan = now(), 
						  pid_penyerah = " . $_SESSION['userdata']->pid .
				"WHERE kode_trans = " . $this->get_var('kode_trans'));
			if ($ok) {

				$rs = $base->dbQuery(" SELECT waktu_penyerahan,
							date_trunc('SECOND',(to_char(a.waktu_penyerahan,'yyyy-mm-dd hh24:mi')::timestamp-to_char(a.create_time,'yyyy-mm-dd hh24:mi')::timestamp)) as selisihwaktu
						       FROM transaksi a
						       WHERE kode_trans = " . $this->get_var('kode_trans'));

				$result = array(
					'status' => '1',
					'waktu_serah' => substr($dp->dbtstamp2stringlong($rs->fields['waktu_penyerahan']), 0, -3),
					'selisih' => substr($rs->fields['selisihwaktu'], 0, -3),
				);
			} else {
				$result = array(
					'status' => '0',
					'selisih' => '',
				);
			}
		} else {
			$result = array(
				'status' => '0',
				'selisih' => '',
			);
		}

		die(json_encode($result));
	}

	function sub_report_waktu_antrian_prn($base)/*{{{*/
	{
		$this->_report_waktu_antrian_grid($base, '_prn');
		if ($this->get_var('xls') == 't') {
			$this->tpl->defineDynamicBlock(array('header', 'footer'));
			$this->tpl->assign(array(
				'header' => '',
				'footer' => ''
			));
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; ' . 'filename=laporan_selisih_waktu.xls');
		}
		$this->tpl->assign('XLSLINK', $_SERVER['REQUEST_URI'] . '&xls=t');
		$this->tpl->assign('PRNLINK', $_SERVER['REQUEST_URI'] . '&prn=t');
	}

	function sub_vf_plasma_new($base)/*{{{*/
	{
		$tipe = $this->get_var('tipe');

		if ($tipe == 2) {
			$tpl = $base->_get_tpl('vf_plasma_bpjs_new.html');
		} elseif ($tipe == 3 || $tipe == 4 || $tipe == 5 || $tipe == 6) {
			$tpl = $base->_get_tpl('vf_plasma_single_antrian_new.html');
		} else {
			$tpl = $base->_get_tpl('vf_plasma_new.html');
		}

		//	$tpl->defineDynamicBlock('row');
		$runtex = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='plasma_runtext' ");
		$kode_gk = $this->get_var('kode_gk');
		$noplasma = $this->get_var('lokplas', 1);
		$vcnr = "000";
		$vcr = "500";
		$vtot_nr = $vtot_r = "0";
		$batasrow = 3;
		$page = 0;
		$no = 1;

		$local_addr = explode(' ', exec('hostname -I'))[0];
		$ipnodejs = $local_addr === $_SERVER['SERVER_ADDR'] ? 'ip_nodejs' : 'tunneling_ip_nodejs';
		$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$ipnodejs}'");	

		$tpl->assign(array(
			//defaul angkana
			'VCNR' => $vcnr,
			'VCR' => $vcr,
			//default total
			'logo' => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'logo_print'"),
			'VTOT_NR' => $vtot_nr,
			'VTOT_R' => $vtot_r,
			'batasrow' => $batasrow,
			'kode_gk' => $kode_gk,
			'VNOPLASMA' => $noplasma,
			'lokplas' => $noplasma,
			'page' => $page,

			'VF_RUNTEXT' => $runtex,
			'SID' => MYSID,
			'VNONE1' => ($tipe == 1) ? 'none' : '',
			'VNONE2' => ($tipe == 2) ? 'none' : '',
			'VTIPE' => $tipe,
			'IPNODEJS' => $ipnodejs,
			'SOCKET_GROUP' => 'plasma.farmasi.' . $tipe,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	// tampilan plasma antrian farmasi gf yg baru 31-12-2013
	function sub_vf_plasma($base)/*{{{*/
	{

		# pake plasma baru

		$is_plasma_baru = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_plasma_baru'");
		if ($is_plasma_baru == 't') {
			return $this->sub_vf_plasma_new($base);
		}
		# pake plasma baru

		$tpl = $base->_get_tpl('vf_plasma.html');
		$tpl->defineDynamicBlock('row');
		$runtex = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='plasma_farmasi_runtext' ");
		$kode_gk = $this->get_var('kode_gk');
		$noplasma = $this->get_var('lokplas', 1);
		$vcnr = "000";
		$vcr = "500";
		$vtot_nr = $vtot_r = "0";
		$batasrow = 3;
		$page = 0;
		$no = 1;

		$sql = $this->_query_jadwaldokter($base);
		$rs = $base->dbQuery($sql);
		$did = "";
		$vclass = "poli2";
		while (!$rs->EOF) {

			//jadwal
			$starthour = str_pad($rs->fields['start_hour'], 2, "0", STR_PAD_LEFT);
			$startminute = str_pad($rs->fields['start_minute'], 2, "0", STR_PAD_LEFT);
			$endhour = str_pad($rs->fields['end_hour'], 2, "0", STR_PAD_LEFT);
			$endminute = str_pad($rs->fields['end_minute'], 2, "0", STR_PAD_LEFT);
			$jadwal = $starthour . ':' . $startminute . ' - ' . $endhour . ':' . $endminute;
			//foto
			$folder = "images/vf_plasma/images/";
			$namafile = $folder . $rs->fields['pid'] . ".jpg";

			if (!file_exists($namafile)) {
				if ($rs->fields['sex'] == 'm') {
					$thefile = "avatar-male.png";
				} else {
					$thefile = "avatar-female.png";
				}
				$namafile = $folder . $thefile;
			}
			if ($did != $rs->fields['did']) {
				if ($vclass == "poli2") {
					$vclass = "poli1";
				} else {
					$vclass = "poli2";
				}
			}
			$tpl->assignDynamic('row', array(
				'vname_formal' => $rs->fields['name_formal'],
				'vname_real' => $rs->fields['name_real'],
				'vjadwal' => $jadwal,
				'vimage' => $namafile,
				'vclass' => $vclass,
			));
			$did = $rs->fields['did'];
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$tpl->assign(array(
			//defaul angkana
			'VCNR' => $vcnr,
			'VCR' => $vcr,
			//default total
			'VTOT_NR' => $vtot_nr,
			'VTOT_R' => $vtot_r,
			'batasrow' => $batasrow,
			'kode_gk' => $kode_gk,
			'VNOPLASMA' => $noplasma,
			'lokplas' => $noplasma,
			'page' => $page,

			'VF_RUNTEXT' => $runtex,
			'SID' => MYSID,
		));
		$this->tpl = $tpl;
	}

	function sub_jadwaldokter($base)
	{
		$dtJSON = array();
		$sqlx = "SELECT sum(ds.dsid)  
                FROM doctor_schedule ds  
                WHERE ds.weekday = EXTRACT(DOW FROM now()) ";
		$sumdsid = $base->dbGetOne($sqlx);
		if (($_SESSION['plasma_farmasi']['jadwaldok'] != $sumdsid) || $awal == 0) {
			$dtJSON[] = array(
				'status' => '1',
			);
			$_SESSION['plasma_farmasi']['jadwaldok'] = $sumdsid;
		} else {
			$dtJSON[] = array(
				'status' => '0',
			);
		}
		die(json_encode($dtJSON));
	}

	function _query_jadwaldokter($base)
	{
		//untuk di plasma ini yg dimunculkan yg masih belum diberikan status 1=insert, 3, belum diambil
		$sql = "SELECT d.name_formal, p.name_real, ds.pid, ds.did, p.sex, 
                	   ds.start_hour, ds.start_minute, ds.end_hour, ds.end_minute 
                FROM doctor_schedule ds 
                INNER JOIN department d ON d.did = ds.did 
                INNER JOIN person p ON p.pid = ds.pid 
                WHERE ds.weekday = EXTRACT(DOW FROM now())
                ORDER BY d.name_formal ASC";
		return $sql;
	}
	function sub_customVideo($base)
	{
		$tpl = $base->_get_tpl('plasma_custom_video.html');
		$tpl->defineDynamicBlock('row_custom');
		$sql = "SELECT * FROM show_antrian_plasma WHERE tipe = 4 ORDER BY sapid";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$tpl->assign('row_custom', '');
		} else {
			$no = 1;
			$fungsi = "";
			while (!$rs->EOF) {
				// if($rs->fields['no_antrian'] == 1){
				// 	$fungsi = "<strong style='color:red;'>[SHOW IN PLASMA]</strong>";
				// }else{
				// 	$fungsi = "<input type='button' value='Hapus' onclick='delThisVid(".$rs->fields['sapid'].")'></input>";
				// 	$fungsi .= "<input type='button' value='Set Current' onclick='makeCurr(".$rs->fields['sapid'].");'></input>";
				// }
				$fungsi = "<input type='button' value='Hapus' onclick='delThisVid(" . $rs->fields['sapid'] . ")'></input>";
				//$fungsi = "";
				$tpl->assignDynamic('row_custom', array(
					'VNO' => $no,
					'VFILE' => $rs->fields['data'],
					'VFUNGSI' => $fungsi,
				));
				$tpl->parseConcatDynamic('row_custom');
				$no++;
				$rs->moveNext();
			}
		}
		$this->tpl = $tpl;
	}

	function sub_act_show_video($base)
	{
		// $base->db->debug=true;
		$dir = "images/upload_videos/";
		$no = 1;
		$cek = $base->dbgetone("SELECT COUNT(*) FROM show_antrian_plasma WHERE tipe = 4");
		if ($cek > 0) {
			$no = $cek + 1;
		}
		$files_name = $this->get_uploaded_files('deskripsi', array("mp4"), false, true);
		// print_r($files_name);
		// print_r('<br>wakwaw1<br>');
		// echo $this->myprint_r($_FILES);
		// print_r('<br>wakwaw2<br>');
		// print_r($this->P);
		$cek_name = $base->dbgetone("SELECT data FROM show_antrian_plasma WHERE data = '" . $files_name[0]['name'] . "'");
		if ($cek_name) {
			die("<script type='text/javascript'>alert('Nama File Sudah Ada');window.location.replace('?mod=ant_farmasi&cmd=customVideo&hnsid=1&kode_gk=78');</script>");
		}
		$cek_jum = $base->dbGetOne("SELECT COUNT(sapid) FROM show_antrian_plasma WHERE tipe = 3 ");
		if ($cek_jum == 10) {
			die("<script type='text/javascript'>alert('Batas Maximal 10 File');window.location.replace('?mod=ant_farmasi&cmd=customVideo&hnsid=1&kode_gk=78');</script>");
		}
		//Start Upload
		$files = $this->get_uploaded_files('deskripsi', array("mp4"), false);
		// print_r($files);
		if (count($files) > 0) {
			//$group_name = $base->dbGetOne("SELECT group_name FROM scan_file_group WHERE sfgid={$sfgid}");
			$handle = opendir($dir);
			$max = 0;
			while (false !== ($file = readdir($handle))) {
				//$match = preg_match("/".$group_name.$va."/i",$file);
				$match = preg_match("/" . $noreg . "_" . $romid . "_" . $roid . "_" . "/i", $file);
				$is_file = is_file($dir . $file);
				if (!$is_file) {
					continue;
				}
				if (!$match) {
					continue;
				}
				$no_urut = intval(substr($file, -7, 4));

				if ($no_urut > $max) {
					$max = $no_urut;
				}
			}
			$next_urut = $this->add_zero($max + 1, 4);
			closedir($handle);

			if (stristr(substr($files[0]['name'], -3, 3), 'dcm') !== FALSE) //dicom
			{
				/*** for auto export dcm to jpg
				loadclass('nanodicom');
				$dicom  = Nanodicom::factory($files[0]['tmp_name'], 'pixeler');
				$images = $dicom->get_images();
				if ($images !== FALSE)
				{
				  foreach ($images as $index => $image)
				  {
					$namafile = $noreg."_".$romid."_".$roid."_".$next_urut;
					// Defaults to jpg
					$dicom->write_image($image,$dir .  $namafile);
					// To write another format, pass the format in second parameter.
					// This will write a png image instead
					// $test->write_image($image, $dir.$file.'.'.$index, 'png');
					$next_urut++;
				  }
				}
				else
				{
				  //echo "There are no DICOM images or transfer syntax not supported yet.\n";
				}
				$images = NULL;
				**/
				$namafile = $no . '.mp4';
				$namafile = $files_name[0]['name'];
				$fp = fopen($dir . $namafile, 'w');
				fwrite($fp, $files[0]['content']);
				fclose($fp);
			} else {
				//$namafile = $group_name.$va.$next_urut.'.jpg';

				$namafile = $no . '.mp4';
				$namafile = $files_name[0]['name'];
				$fp = fopen($dir . $namafile, 'w');
				fwrite($fp, $files[0]['content']);
				fclose($fp);
			}
			$base->dbQuery("INSERT INTO show_antrian_plasma (modify_time,tipe,data,no_antrian,show) VALUES ('now()',4,'" . $files_name[0]['name'] . "',0,'f')");
		}
		die("<script type='text/javascript'>window.location.replace('?mod=ant_farmasi&cmd=customVideo&hnsid=1&kode_gk=78');</script>");

		//echo $this->get_var('deskripsi')."wakwaw".$files_name[0]['name'];
	}

	function sub_getUpdateVideo($base)
	{
		$sql = "SELECT data FROM show_antrian_plasma WHERE modify_time > now()- interval '5 second' AND tipe = 4 AND no_antrian = 1";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$dtJSON['ada'] = '';
		} else {
			$dtJSON['ada'] = 'images/upload_videos/' . $rs->fields['data'];
		}
		die(json_encode($dtJSON));
	}

	function get_uploaded_files($varname, $arrtypes, $base64 = false, $return_filename_only = false)/*{{{*/
	{

		$img = array();

		$inipath = php_ini_loaded_file();

		if ($inipath) {
			echo 'Loaded php.ini: ' . $inipath;
		} else {
			echo 'A php.ini file is not loaded';
		}

		if ($_FILES[$varname]['tmp_name'] == '')
			return $img;
		// print_r($_FILES[$varname]['tmp_name']);
		$imgtypes = '';
		for ($i = 0; $i < count($arrtypes); $i++) {
			if ($i > 0)
				$imgtypes .= "|";

			$imgtypes .= "\.{$arrtypes[$i]}\$";
		}

		if (is_array($_FILES[$varname]['tmp_name'])) {
			for ($i = 0; $i < count($_FILES[$varname]['tmp_name']); $i++) {
				if (!eregi($imgtypes, $_FILES[$varname]['name'][$i])) {
					htmldie("Please use file type: $imgtypes");
				}

				$img[$i]['tmp_name'] = $_FILES[$varname]['tmp_name'][$i];
				$img[$i]['name'] = $_FILES[$varname]['name'][$i];

				if ($return_filename_only === false) {
					$filecontent = Base::ReadFile($_FILES[$varname]['tmp_name'][$i]);
					if ($base64)
						$img[$i]['content'] = @base64_encode($filecontent);
					else
						$img[$i]['content'] = $filecontent;
				}
			}
		} else //not an array
		{
			if (!eregi($imgtypes, $_FILES[$varname]['name'])) {
				htmldie("Please use file type: $imgtypes");
			}

			$img[0]['name'] = $_FILES[$varname]['name'];
			$img[0]['tmp_name'] = $_FILES[$varname]['tmp_name'];


			if ($return_filename_only === false) {
				$filecontent = Base::ReadFile($_FILES[$varname]['tmp_name']);

				if ($base64)
					$img[0]['content'] = @base64_encode($filecontent);
				else
					$img[0]['content'] = $filecontent;
			}
		}

		return $img;
	}/*}}}*/

	function ReadFile($filename)/*{{{*/
	{
		if (!$this->_is_uploaded_file($filename))
			htmldie("ReadFile: upload error, not an uploaded file ?");
		$fp = @fopen($filename, "rb") or htmldie("ReadFile: file $filename tidak bisa dibuka");
		$str = fread($fp, filesize($filename));
		@fclose($fp);
		return $str;
	}/*}}}*/

	function _is_uploaded_file($filename) /*{{{*/
	{
		if (!$tmp_file = get_cfg_var('upload_tmp_dir')) {
			$tmp_file = dirname(tempnam('', ''));
		}
		$tmp_file .= '/' . basename($filename);
		/* User might have trailing slash in php.ini... */
		return (ereg_replace('/+', '/', $tmp_file) == $filename);
	}/*}}}*/

	function sub_showCustom($base)
	{
		$tpl = $base->_get_tpl("showCustom.html");
		$tpl->defineDynamicBlock('row_custom');

		$sql = "SELECT * FROM show_antrian_plasma WHERE tipe = 2";
		$rs = $base->dbquery($sql);
		$no = 0;
		if ($rs->EOF) {
			$tpl->assign('row_custom', '');
		} else {
			if ($rs->fields['data'] == "") {
				$tpl->assign('row_custom', '');
			} else {
				$no = 1;
				$data = explode(";", $rs->fields['data']);
				foreach ($data as $key => $val) {
					$tpl->assignDynamic('row_custom', array(
						'VNO' => $no,
						'VDESC' => $val,
					));
					$tpl->parseConcatDynamic('row_custom');
					$no++;
				}

			}
		}
		$tpl->assign('VNO', ($no - 1));
		$this->tpl = $tpl;
	}

	function sub_act_show_custom($base)
	{
		// $base->db->debug=true;
		$deskripsi = $this->get_var('deskripsi');
		$data = "";
		foreach ($deskripsi as $key => $val) {
			$data .= $val . ";";
		}
		$data = substr($data, 0, -1);
		$base->dbquery("UPDATE show_antrian_plasma SET data = '" . $data . "', modify_time = 'now()' WHERE tipe = 2 ");
		//echo $data;
		//echo $deskripsi."test";
		die('<script language="javascript">
							window.location.replace(\'?mod=ant_farmasi_user&cmd=plasmauser&btnpilih=1&kode_gk=78&lokplas=5\')
						</script>');
		//die('<script type=\'text/javasscript\'>alert(\'Berhasil\');</script>');
	}

	function sub_makeCurr($base)
	{
		$sapid = $this->get_var('sapid');
		$base->dbQuery("UPDATE show_antrian_plasma SET show = 'f'");
		$base->dbQuery("UPDATE show_antrian_plasma SET show = 't' WHERE sapid = " . $sapid);
		// $base->dbQuery("UPDATE show_antrian_plasma SET no_antrian = 0 WHERE sapid <> ".$sapid." AND tipe = 3 ");
		// $base->dbQuery("UPDATE show_antrian_plasma SET no_antrian = 1, modify_time = 'now()' WHERE sapid = ".$sapid." ");
		die("<script type='text/javascript'>window.location.replace('?mod=ant_farmasi&cmd=customVideo&hnsid=1&kode_gk=78');</script>");
	}

	function sub_delThisVid($base)
	{
		$sapid = $this->get_var('sapid');
		$data = $base->dbGetOne('SELECT data FROM show_antrian_plasma WHERE sapid = ' . $sapid . ' ');
		$is_del = @unlink('images/upload_videos/' . $data) or
			die('<script>alert("Video can not be deleted"); window.history.back(-1);</script>');

		$base->dbQuery("DELETE FROM show_antrian_plasma WHERE sapid = " . $sapid . " ");
		die("<script type='text/javascript'>window.location.replace('?mod=ant_farmasi&cmd=customVideo&hnsid=1&kode_gk=78');</script>");
	}

	function sub_act_panggil_farmasi($base) /*{{{*/
	{
		//if($this->S['userdata']->pid==1) $base->db->debug = true;
		header('Content-Type: application/json');

		try {
			$psacid = $this->get_var('psacid', '', 'txt');
			$single_antrian = $this->get_var('single_antrian', '', 'txt');
			$loket = $this->get_var('loket', '', 'txt');
			$act = (int) $this->get_var('act', '1', 'int');
			$tipe = $this->get_var('tipe', '', 'txt');

			if ($single_antrian == '') {
				http_response_code(400);
				echo json_encode(['success' => false, 'message' => 'single_antrian kosong']);
				die();
			}

			// ambil IP NodeJS dari config
			$local_addr = explode(' ', exec('hostname -I'))[0];
			$ip_nodejs = $local_addr === $_SERVER['SERVER_ADDR'] ? 'ip_nodejs' : 'tunneling_ip_nodejs';
			$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$ip_nodejs}'");
			//echo "ipnodejs" . $ip_nodejs;
			if (!$ip_nodejs) {
				http_response_code(500);
				echo json_encode(['success' => false, 'message' => 'Config ip_nodejs tidak ditemukan']);
				die();
			}

			$socket_group = 'plasma.farmasi.' . $tipe;

			// trigger ke Node
			$payload = array(
				'group' => $socket_group,
				'single_antrian' => $single_antrian,
				'psacid' => $psacid,
				'loket' => $loket,
				'act' => $act,
				'tipe' => $tipe
			);

			// kirim
			$url = rtrim($ip_nodejs, '/') . '/socket/trigger';
			$ch = curl_init($url);
			$json = json_encode($payload);
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Content-Length: ' . strlen($json)));
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
			curl_setopt($ch, CURLOPT_TIMEOUT, 5);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
			$resp = curl_exec($ch);
			$err = curl_error($ch);
			curl_close($ch);

			if ($err) {
				http_response_code(502);
				echo json_encode(['success' => false, 'message' => 'Gagal trigger socket: ' . $err]);
				die();
			}

			echo json_encode(['success' => true, 'message' => 'Ok']);
			die();
		} catch (Exception $e) {
			http_response_code(500);
			echo json_encode(['success' => false, 'message' => $e->getMessage()]);
			die();
		}
	} /*}}}*/
}
?>
