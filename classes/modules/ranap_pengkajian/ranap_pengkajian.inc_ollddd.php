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

	function sub_pengkajian_rawat_inap_menu($base) /*{{{*/ {
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_menu.html');

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');

		if ($mod == 'ranap_pengkajian_dokter' || $mod == 'ranap_pengkajian_dokter_soap' || $mod == 'ranap_pengkajian_dokter_kajian_pasien' || $mod == 'ranap_pengkajian_dokter_visit' || $mod == 'ranap_pengkajian_dokter_resume' || $mod == 'ranap_pengkajian_dokter_resep' || $mod == 'ranap_pengkajian_dokter_edit_resume') {
			$current_dok = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_perawat' || $mod == 'ranap_pengkajian_perawat_soap' || $mod == 'ranap_pengkajian_perawat_kajian_pasien' || $mod == 'ranap_pengkajian_perawat_kajian_neonatus' || $mod == 'ranap_pengkajian_perawat_kajian_anak' || $mod == 'ranap_pengkajian_perawat_kajian_kebidanan' || $mod == 'ranap_pengkajian_perawat_kajian_nyeri' || $mod == 'ranap_pengkajian_perawat_discharge') {
			$current_perawat = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_obat' || $mod == 'ranap_pengkajian_obat_alkes' || $mod == 'ranap_pengkajian_obat_not_billed' || $mod == 'ranap_pengkajian_obat_resep_harian' || $mod == 'ranap_pengkajian_obat_transaksi_resep_harian') {
			$current_obat = 'class="current"';
		}

		if ($mod == 'ranap_pengkajian_gizi') {
			$current_gizi = 'class = "current"';
		}

		if ($mod == 'ranap_pengkajian_catatan_terintegrasi') {
			$current_catatan = 'class = "current"';
		}

		$tpl->assign(array(
			'CURRENT_DOKTER' => $current_dok,
			'CURRENT_PERAWAT' => $current_perawat,
			'CURRENT_OBAT' => $current_obat,
			'CURRENT_GIZI' => $current_gizi,
			'CURRENT_CATATAN' => $current_catatan,
			'HREFOBAT' => '?mod=ranap_pengkajian_obat_alkes&page=pengkajian_ranap_obat&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFDOK' => '?mod=ranap_pengkajian_dokter_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFPERAWAT' => '?mod=ranap_pengkajian_perawat_soap&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFGIZI' => '?mod=ranap_pengkajian_gizi&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
			'HREFCAT' => '?mod=ranap_pengkajian_catatan_terintegrasi&pid=' . $pid . '&regpid=' . $regpid . '&' . MYSID,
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

		$tpl->assign(array(
			'CURRENT_SOAP' => $current_soap,
			'CURRENT_KAJIANP' => $current_kajianp,
			'CURRENT_KAJIANN' => $current_kajiann,
			'CURRENT_KAJIANA' => $current_kajiana,
			'CURRENT_KAJIANK' => $current_kajiank,
			'CURRENT_KAJIANNY' => $current_kajianny,
			'CURRENT_DISCHARGE' => $current_discharge,
			'VREGPID' => $this->get_var('regpid'),
			'VPID' => $this->get_var('pid'),
			'SID' => MYSID,
		));

		$tpl->assign(array(
		));

		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter.html');

		$this->tpl = &$tpl;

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

		);

		//cari flaging rawat inap pd patient, jika true hidden=======
		$sqlCRI = "SELECT is_inpatient FROM regpatient
            WHERE regpid='$regpid'";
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

		// if (!$_SESSION['userdata']->is_dokter || !$_SESSION['userdata']->is_admin) {
		// 	die("<script language=\"javascript\">window.location.replace('?mod=noperm');</script>");
		// }

		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$doc_id = $this->get_var('doc_id');
		$soap_sess = $_SESSION['soap_sess'][$regpid];
		if ($_SESSION['userdata']->is_admin != 't') {
			$doc_id = $_SESSION['userdata']->pid;
			$disable = 'disabled="disabled"';
		} else {
			$disable = '';
		}
		echo $doc_id;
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
			));
		} else {
			$tpl->assign(array(
				'dis' => 'enabled',
			));
		}
		$sqd = "SELECT a.name_real,a.pid FROM person a,emp b WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t' ORDER BY a.name_real   ";
		$rd = $base->dbquery($sqd);
		$vdokter = $rd->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox" ' . $disable . '');
		$tpl->assign(array(
			'REGPID' => $regpid,
			'PID' => $pid,
			'SID' => MYSID,
			'cat_dokter_s' => $diagnosa_s,
			'cat_dokter_o' => $diagnosa_o,
			'cat_dokter_a' => $diagnosa_a,
			'cat_dokter_p' => $diagnosa_p,
			'cat_tindakan' => $diagnosa_cat,
			'VDOKTER' => $vdokter,
		));
		$this->tpl = &$tpl;
	} /*}}}*/
	function sub_pengkajian_rawat_inap_dokter_soap_add($base) /*{{{*/ {
		// if ($_SESSION['userdata']->pid == '1') {
		// 	$base->db->debug = true;
		// }

		$regpid = $this->get_var('regpid');
		$jam = date('H:i');
		$tanggal = date('d/m/Y', time());
		$tgl = explode("/", $tanggal);
		$tanggal = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0];
		$cat_dok = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=30><b>S : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_s']) . "</td></tr><tr><td valign=top width=30><b>O : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_o']) . "</td></tr><tr><td valign=top width=30><b>A : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_a']) . "</td></tr><tr><td valign=top width=30><b>P : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_dokter_p']) . "</td></tr><tr><td valign=top width=50><b>Catatan : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_tindakan']) . "</td></tr></table>";

		$doc_id = $this->get_var('doc_id');
		$is_cat = $this->get_var('is_catatan');
		$is_cito = $this->get_var('is_cito', 'f');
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
			$sql1 = "INSERT INTO kunjungan_dokter(pid,regpid,diagnosa,tgl_kunjungan,modify_id,create_id,hcid, weight, height, pr, bmi, rr, temperature, alergi, head_circumference, obt_alergi, bp, is_cito) VALUES ('{$doc_id}','{$regpid}','{$cat_dok}','{$tgl_kunj}','{$create_id}','{$create_id}','{$hcid}', '{$weight}', '{$height}', '{$pr}', '" . intval($bmi) . "', '{$rr}', '{$temperature}', '{$alergi}', '{$head_circumference}', '{$obt_alergi}', '{$bp}', '{$is_cito}')";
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

		die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_dokter_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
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
		$vperawat = $rp->getMenu2('perawat_id', $perawat, true, false, 0, 'class="textbox" ' . $disable . '');

		$tpl->assign(array(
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
		// if ($_SESSION['userdata']->pid == '1') {
		// 	$base->db->debug = true;
		// }

		$perawat = $this->get_var('perawat_id');
		$regpid = $this->get_var('regpid');
		$jam = date('H:i');
		$tanggal = date('d/m/Y', time());
		$tgl = explode("/", $tanggal);
		$tanggal = $tgl[2] . "-" . $tgl[1] . "-" . $tgl[0];
		$bag_perawat = $this->get_var('bag_perawat');

		$cat_per = "<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=20><b>S : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_s']) . "</td></tr><tr><td valign=top width=20><b>O : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_o']) . "</td></tr><tr><td valign=top width=20><b>A : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_a']) . "</td></tr><tr><td valign=top width=20><b>P : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_p']) . "</td></tr><tr><td valign=top width=50><b>Catatan : </b></td><td>" . str_replace('\'', '\\\'', $this->P['cat_perawat_tambahan']) . "</td></tr></table>";

		$is_cat = $this->get_var('is_catatan');
		if (!$is_cat) {
			$is_cat = 'f';
		}

		$create_id = $_SESSION['userdata']->pid;
		$hcid = $this->get_var('hcid');
		$tgl_kunj = $tanggal . ' ' . $jam . ':00'; //

		$hcid = $this->get_patient_default_hcid($base, $regpid);

		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
		$ok = true;

		//ditutup kusus prikasih visitnya di add weh di visitnya biasa
		// cek jika dr umum atau dr igd ga usah masuk visite
		$sql_cek_visite = "SELECT a.pid FROM person a, emp b, doctor_dept c WHERE a.is_doctor='t' AND a.pid=b.pid AND b.empid=c.empid AND c.did IN (18,43)";
		$rs_cek_visite = $base->dbQuery($sql_cek_visite);

		if ($perawat != '') {
			// insert ops_catper
			$sql2 = "INSERT INTO ops_catper(regpid,pid,catatan,jam,tanggal,is_catatan,bag_perawat,create_id) VALUES ('{$regpid}','{$perawat}','{$cat_per}','{$jam}','{$tanggal}','{$is_cat}','$bag_perawat','{$create_id}')";
			echo $sql2;
			if ($ok) {
				$ok = $base->dbquery($sql2);
			}
		}
		if (!$ok || $base->db->debug) {
			$base->db->rollBackTrans();
			die('DEBUG');
		} else {
			$base->db->commitTrans();
			unset($_SESSION['soap_sess_perawat'][$regpid]);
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

		die("<script language=\"javascript\">window.location.replace('?mod=ranap_pengkajian_perawat_soap&regpid={$this->Q['regpid']}&pid={$this->Q['pid']}');</script>");
	} /*}}}*/
	function sub_pengkajian_rawat_inap_dokter_kajian_pasien($base) /*{{{*///sandi
	{
		$poly = $this->get_var('did', '');
		$tgl_tiba = $this->get_var('tgl_tiba', date('d-m-Y'));
		$tgl_pengkajian = $this->get_var('tgl_tiba', date('d-m-Y'));
		$tgl_selesai = $this->get_var('tgl_selesai', date('d-m-Y'));
		$regpid = $this->get_var('regpid');

		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_kajian_pasien.html');

		$sql = "SELECT TO_CHAR(tgl_tiba_diruangan,'DD-MM-YYYY') as tgl_tiba,TO_CHAR(tgl_tiba_diruangan,'HH24:MI') as jam_tiba,
		TO_CHAR(tgl_pengkajian,'DD-MM-YYYY') as tgl_pengkajian,TO_CHAR(tgl_pengkajian,'HH24:MI') as jam_pengkajian,TO_CHAR(selesai_pengkajian,'DD-MM-YYYY')
		as tgl_selesai,TO_CHAR(tgl_pengkajian,'HH24:MI') as jam_selesai,
		* FROM patient_doctor_kajian WHERE regpid = $regpid";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
			$mode = "insert";
		} else {
			$mode = "update";
		}

		if ($_SESSION['userdata']->is_dokter) {
			$doc_id = $_SESSION['userdata']->pid;
		} else {
			$doc_id = $this->get_var('doc_id');
		}

		if ($mode == "update") {
			$doc_id = $rs->fields['doctor_id'];
			$poly = $rs->fields['did'];
		}
		$sqd = "SELECT name_formal,did FROM department WHERE  dept_type='0' and is_del = 'f' ORDER BY name_formal desc";
		$rd = $base->dbquery($sqd);
		$vdept = $rd->getMenu2('did', $poly, true, false, 0, 'class="textbox"');
		$sql = ("select nama,pid from list_dokter order by nama");
		$rs_dok = $base->dbquery($sql);
		$tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"'));

		$tpl->assign(array(
			'VDEPT' => $vdept,
			'VTGLTIBA' => $tgl_tiba,
			'VJAMTIBA' => $rs->fields['jam_tiba'],
			'VTGLPENGKAJIAN' => $tgl_pengkajian,
			'VJAMPENGKAJIAN' => $rs->fields['jam_pengkajian'],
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
		));

		$this->tpl = &$tpl;
	} /*}}}*/
	function sub_pengkajian_rawat_inap_dokter_kajian_pasien_add($base) /*{{{*/ {
		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('mode');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['modify_time'] = 'now()';
		$data['modify_id'] = $_SESSION['userdata']->pid;
		if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}
		$data['tgl_tiba_diruangan'] = date('d-m-Y', strtotime($this->get_var('tgl_tiba'))) . " " . $this->get_var('jam_tiba');
		$data['tgl_pengkajian'] = date('d-m-Y', strtotime($this->get_var('tgl_pengkajian'))) . " " . $this->get_var('jam_pengkajian');
		$data['doctor_id'] = $this->get_var('doc_id');
		$data['did'] = $this->get_var('did');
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
		$data['selesai_Pengkajian'] = date('d-m-Y', strtotime($this->get_var('tgl_selesai'))) . " " . $this->get_var('jam_selesai');

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_doctor_kajian WHERE 1=2" : "SELECT * FROM patient_doctor_kajian WHERE regpid=$regpid";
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

		die("<script>window.location.replace('?mod=ranap_pengkajian_dokter_kajian_pasien&regpid=" . $regpid . "');</script>");
	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_pasien($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_pasien.html');

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_pasien_add($base) /*{{{*/ {
		echo "<pre style='color:red'>";
		print_r($_POST);
		echo "</pre>";

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_neonatus($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_neonatus.html');

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_anak($base) /*{{{*/ {
		$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_anak.html');
		$sql = "SELECT * from patient_nurse_anak where regpid = $regpid";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) {
			$mode = "insert";
		} else {
			$mode = "update";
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
			'VREGPID' => $regpid,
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
			'USERNAME' => ($rs->fields['modify_id'] != '') ? $base->dbGetOne("SELECT name_real from person where pid ={$rs->fields['modify_id']),
			'EDITDATE' => ($rs->fields['modify_time'] != '') ? date('d-m-Y H:i:s ', strtotime($rs->fields['modify_time'])) : date('d-m-Y H:i:s ', strtotime($rs->fields['create_time'])),
		


		));
		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_anak_add($base) /*{{{*/ {
		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$mode = $this->get_var('mode');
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
		if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}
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

		$sql = ($mode == 'insert') ? "SELECT * FROM patient_nurse_anak WHERE 1=2" : "SELECT * FROM patient_nurse_anak WHERE regpid=$regpid";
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

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_anak&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_bidan($base) /*{{{*/ {
		// $base->db->debug = true;
		$uid = $_SESSION['userdata']->is_dokter;
		$regpid = $this->get_var('regpid');
		$tgl_masuk = $this->get_var('tgl_masuk', date('d-m-Y'));
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_kebidanan.html');
		$tpl->defineDynamicBlock('history');
		$sql = "SELECT TO_CHAR(tgl_masuk,'DD-MM-YYYY') as tanggal_masuk,TO_CHAR(tgl_masuk,'HH24:MI') as jam_masuk,* from patient_nurse_kebidanan where regpid = $regpid";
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
		$rpg = $rs->fields['riwayat_penyakit_ginekologi'];
		
		$tpl->assign(array(
			'UID'     => $uid,
			'CHK_RPG' => $rpg,
			'VREGPID' => $regpid,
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
		$mode = $this->get_var('mode');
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
		if ($mode == 'insert') {
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
		}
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



		$sql = ($mode == 'insert') ? "SELECT * FROM patient_nurse_kebidanan WHERE 1=2" : "SELECT * FROM patient_nurse_kebidanan WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqlu = ($mode == 'insert') ? $base->db->getInsertSQL($rs, $data) : $base->db->getUpdateSQL($rs, $data);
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
			var_dump($add_history);
			foreach ($add_history as $row => $val) {
				$history['regpid'] = $regpid;
				$history['pnkid'] = ($mode == 'insert') ? $base->dbGetOne("SELECT currval('patient_nurse_kebidanan_pnkid_seq')") : $this->get_var('pnkid');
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

				$sql = ($val == 'add') ? "SELECT * FROM patient_pregnancy_history WHERE 1=2" : "SELECT * FROM patient_pregnancy_history WHERE pphid=$val";
				$rs = $base->dbQuery($sql);
				$sqli = ($val == 'add') ? $base->db->getInsertSQL($rs, $history) : $base->db->getUpdateSQL($rs, $history);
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

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_kajian_kebidanan&regpid=" . $regpid . "');</script>");

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_kajian_nyeri($base) /*{{{*/ {
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_kajian_nyeri.html');

		$this->tpl = &$tpl;

	} /*}}}*/
	function sub_pengkajian_rawat_inap_perawat_discharge($base) /*{{{*/ {
		$did = $this->get_var('did');
		$perawat_id = $this->get_var('perawat_id');
		$bidan_id = $this->get_var('bidan_id');
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_perawat_discharge.html');
		$regpid = $this->get_var('regpid');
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
	function sub_pengkajian_rawat_inap_perawat_discharge_add($base) /*{{{*/ {
		// $base->db->debug = true;
		$did = $this->get_var('did');
		$perawat_id = $this->get_var('perawat_id');
		$bidan_id = $this->get_var('bidan_id');
		$mode = $this->get_var('mode');
		$regpid = $this->get_var('regpid');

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

		die("<script>window.location.replace('?mod=ranap_pengkajian_perawat_discharge&regpid=" . $regpid . "');</script>");
		var_dump($data);

		$tpl->assign(array(
			'SID' => MYSID,
			'VMODE' => $mode,

		));
		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_dokter_visit($base) /*{{{*/ {
		#if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

		$base->kcfg['soft_error'] = true;
		$regpid = @intval($this->get_var('regpid'));
		$d = new dateparse;
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_dokter_visit.html');
		$tpl->defineDynamicBlock(array('row'));
		$pid = intval($this->get_var('pid'));
		//Disable form
		if ($this->is_orderable($base, $regpid) == false) {
			$tpl->assign('VMSG', '<center><h1><font color=red>' . $this->error_message($base, 1) . '</font></h1></center>');
			$tpl->assign('VDISPLAY1', ' style="display:none"');
			$tpl->assign('VDISPLAY2', '');
		} else {
			$tpl->assign('VMSG', '');
			$tpl->assign('VDISPLAY1', '');
			$tpl->assign('VDISPLAY2', ' style="display:none"');
		}

		$sql = "SELECT * FROM vregpatient WHERE regpid='{$regpid}'";
		$rs = $base->dbquery($sql);
		$tpl->assign(array(
			'TANGGAL' => $base->getLang('Tanggal'),
			'DOKTER' => $base->getLang('Dokter'),
			'Simpan' => $base->getLang('Simpan'),
			'Fungsi' => $base->getLang('Fungsi'),
			'Jam' => $base->getLang('Jam'),
			'ANDA_TIDAK_BISA_MENAMBAHKAN_TINDAKAN_MEDIS' => $base->getLang('Anda tidak bisa menambahkan visite dokter'),
			'TAGIHAN_SUDAH_DIKONFIRMASI_OLEH_BAGIAN_KEUANGAN' => $base->getLang('Tagihan sudah dikonfirmasi oleh bagian keuangan'),
			'SILAHKAN_HUBUNGI_BAGIAN_KEUANGAN' => $base->getLang('Silahkan hubungi bagian keuangan'),
			'SID' => MYSID,
			'Ya' => $base->getLang('Ya'),
		));

		$dp = new dateparse;

		$sqltgl = "SELECT to_char(reg_date, 'Mon dd yyyy') as tanggal FROM vregpatient WHERE regpid = $regpid ";
		$tglreg = $base->dbGetOne($sqltgl);
		$tglreg = date('d-m-Y', strtotime($tglreg));

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'alerttgl' => $base->getLang('Tidak Diperbolehkan Memilih Tanggal Sebelum Tanggal Registrasi '),
			'tglreg' => $tglreg,
			'regpid' => $regpid,

			'DATENOW' => date('d/m/Y', time()),
			'DD' => $dp->get_combo_option_date(date('d')),
			'MM' => $dp->get_combo_option_month_long(date('m')),
			'YY' => $dp->get_combo_option_year(date('Y'), date('Y') - 3, date('Y') + 3),
			'HH' => $dp->get_combo_option_hour(date('H')),
			'II' => $dp->get_combo_option_minute(date('i')),
			'TIMENOW' => date('H:i'),
			'REGPID' => $rs->fields['regpid'],
			'PID' => $rs->fields['pid'],
		));
		//Query untuk nampilin data visite dokter yang masuk kedalam billing dengan membandingkan di table kunjungan_dokter dengan table bill_patient_row, karena tidak semua data yg masuk ke tbl kunjungan_dokter akan masuk ke bill_patient_row (aturan jml visite)
		/* IN (SELECT bill_id, is_confirmed
	                                FROM bill_patient_row
*/

		/*$sql2 = "SELECT a.*,b.is_confirmed, a.input_by
			               FROM v_visite a
			                  LEFT JOIN bill_patient_row b
			                      ON a.rowid=b.bill_id
			                      AND b.bphid=8
			               WHERE a.regpid=$regpid

		*/
		$sql2 = "SELECT a.kdid, a.tgl, a.status, a.rowid,
                      b.is_confirmed, a.input_by, a.nama, a.hcid, a.is_cito
        FROM v_kunjungan_dokter a
          LEFT JOIN bill_patient_row b
                      ON a.rowid=b.bill_id
                      AND b.bphid=8
        WHERE a.regpid = $regpid --AND a.status IS NOT NULL
              ORDER BY a.tgl";
		//echo "<pre>".$sql2."</pre>";
		$rs2 = $base->dbquery($sql2);
		if ($rs2->EOF) {
			$tpl->assign('row', '');
		}
		while (!$rs2->EOF) {

			// $vcito="<input type=\"button\" name=\"btncito\" class=\"buttons\" value=\"".$base->getLang('Cito/ Uncito')."\" onclick=\"citouncito('".$rs2->fields['rowid']."', this);\">";

			if ($rs2->fields['status'] == 1 && $this->is_orderable($base, $regpid) == true) //Jika hasil entry lewat penata rekening, ada tombol delete
			{
				$vfunc = /*$vcito.*/" <input type=\"submit\" name=\"Hapus\" class=\"buttons\" value=\"" . $base->getLang('Hapus') . "\" onclick=\"delete_row('" . $rs2->fields['rowid'] . "', this);\">";
				//$vfunc='<input type="submit" name="Hapus" class="buttons" value='.$base->getLang('Hapus').' onclick="window.location.replace(\'?mod=pop_penata_rekening&cmd=delete_catper_kundok&rowid='.$rs2->fields['rowid'].'&regpid='.$regpid.'&pid='.$pid.'\');">';
			} elseif ($this->is_orderable($base, $regpid) == false) {
				$vfunc = "";
			} else // kalau entry lewat SOAP dokter tidak ada tombol delete
			{
				$vfunc = $vcito . " <i>progress note</i>";
				//$vfunc=$vcito." <input type=\"submit\" name=\"Hapus\" class=\"buttons\" value=\"".$base->getLang('Hapus')."\" onclick=\"delete_row('".$rs2->fields['rowid']."', this);\">";
			}

			if ($rs2->fields["is_confirmed"] == "t") {
				$is_confirm = "yes";
			} else {
				$is_confirm = "no";
			}

			$tpl->assignDynamic('row', array(
				'DATE' => $d->dbtstamp2string($rs2->fields['tgl']),
				'ROWID' => $rs2->fields['rowid'],
				'TIME' => substr($rs2->fields['tgl'], 11, 5),
				'ISCONFM' => $is_confirm,
				'VINPUT' => $rs2->fields['input_by'],
				'LOCATION' => "?mod=pop_penata_rekening&cmd=delete_catper_kundok&page=pengkajian_dokter_visit&rowid=" . $rs2->fields['rowid'] . "&regpid=" . $regpid . "&pid=" . $pid,
				'LOCATION2' => "?mod=pop_penata_rekening&cmd=citouncito&kdid=" . $rs2->fields['kdid'] . "&regpid=" . $regpid . "&pid=" . $pid,
				'VDOKTER' => $rs2->fields['nama'],
				'VCLASS' => $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=" . $rs2->fields['hcid'] . ""),
				'VCITO' => ($rs2->fields['is_cito'] == 't') ? 'Ya' : '-',
				'VFUNC' => $vfunc,
			));
			$tpl->parseConcatDynamic('row');
			$rs2->MoveNext();
		}
		//select dokter
		$doc_id = $base->dbGetOne("select doctor_id from regpatient where regpid=" . $regpid);
		if ($doc_id == '') {
			$doc_id = $_SESSION['userdata']->pid;
		}

		$sql = ("select nama,pid from list_dokter order by nama");
		$rs_dok = $base->dbquery($sql);
		$tpl->assign('VDOC', $rs_dok->getmenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"'));

		$hcid = $this->get_patient_default_hcid($base, $regpid);

		$sql_class = ("SELECT class_name,hcid FROM hotel_class WHERE hcid = '$hcid'");
		$rs_class = $base->dbQuery($sql_class);
		$tpl->assign('VCLASS2', $rs_class->getmenu2('hcid', $hcid, true, false, 0, 'class="textbox"'));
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
		$tpl = $base->_get_tpl('pengkajian_rawat_inap_gizi.html');

		$this->tpl = &$tpl;

	} /*}}}*/

	function sub_pengkajian_rawat_inap_catatan_terintegrasi($base) /*{{{*/ {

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
							ORDER BY tgl";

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
		while (!$rs2->EOF) {
			$started = true;
			$nextTgl = $d->dbtstamp2string($rs_dan->fields['tgl']);
			if ($rs2->fields['is_kunjungan'] == 't') //Brarti data soap dokter
			{
				$soap_dok .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				$rs2->fields['notes'] .
				'<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				$rs2->fields['input_by'] . '</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong>';
				if ($_SESSION['userdata']->is_admin == 't') {
					$soap_dok .= '<input name="bDel" type="button" id="bDel" value="Hapus" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&kdid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />';
				}

				$soap_dok .= "</form>";
			} else //Brarti data catatan perawat
			{
				$notes_per .= '<form style="margin: 5px;"><strong>' . $rs2->fields['nama'] . '</strong>' .
				$rs2->fields['notes'] .
				'<strong>' . $base->getLang('Entry To System By : ') . '</strong><em>' .
				$rs2->fields['input_by'] . '</em> <strong>(' . substr($rs2->fields['tgl'], 11, 5) . ')</strong> <input name="bDel" type="button" id="bDel" value="Hapus" onClick="if(confirm(\'Hapus data ini ?\')) window.location.replace(\'?mod=patient_diagnosa_del&page=ranap_pengkajian&pid=' . $pid . '&regpid=' . $regpid . '&catperid=' . $rs2->fields['rowid'] . '&' . MYSID . '\');" />' .
					"</form>";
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
}

?>
