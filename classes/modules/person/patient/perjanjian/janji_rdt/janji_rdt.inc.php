/<?php
/**
 * @author cyo
 */
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class janji_rdt extends patient
{
	function janji_rdt(&$base, $submenu = "")/*{{{*/
	{
		if (!defined("BASE_LOADED"))
			die("janji_fisio: base class not loaded");
		$this->Modules();
		if (method_exists($this, "sub_$submenu")) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else
			htmldie("janji_rdt: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this, "sub_$submenu")) {
			$func = "sub_$submenu";
			$this->$func($base);
		} else {
			$this->sub_data_janji_rdt($base);
		}
		return $this;
	} /*}}}*/

	function sub_data_janji_rdt($base)
	{
		if ($this->S['userdata']->pid == 1)
			$base->db->debug = true;

		$tpl = $base->_get_tpl('data_janji_rdt.html');
		$xls = $this->get_var('xls');
		if ($xls == 'yes') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=list_pasien_perjanjian_rdt.xls');
			$tpl = $base->_get_tpl('data_janji_rdt_xls.html');
		}

		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('norm'));
		$nama = trim($this->get_var('nama'));
		$nama_filter = str_replace("'", "''", $nama);
		;
		$norm_filter = preg_replace("/[^0-9]/", '', $norm);
		$statusreg = $this->get_var('st');
		$doctor_id = $this->get_var('doctor_id');
		$stat_id = $this->get_var('stat_id');
		$orrid = $this->get_var('orrid');
		$from_ok = $this->get_var('cp');
		$mod = $this->get_var('mod');
		$from = $this->get_var('from');
		$now = date('d-m-Y');

		$sqlstar = "SELECT 'All', 0 AS stdid UNION ALL
		           SELECT 'Sudah registrasi', 1 AS stdid UNION ALL
				   SELECT 'Belum registrasi', 2 AS stdid";
		$rs_stat = $base->dbQuery($sqlstar);

		$sql_dok = "SELECT nama, pid FROM list_dokter WHERE is_dead = 'f' AND is_discharged = 'f' ORDER BY UPPER(nama)";
		$rs_dok = $base->dbQuery($sql_dok);
		$cbdokter = $rs_dok->GetMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox"');


		$filter = "";

		$filter .= $norm_filter > 0 ? " AND pid=" . $norm_filter : "";

		$filter .= $nama_filter != '' ? " AND nama ILIKE '%" . $nama_filter . "%'" : "";

		$filter .= $pid != '' ? " AND docrad_id=" . $doctor_id : "";

		$cond = '';

		$cond = '';

		if ($norm) {
			$pid_int = trim(str_replace("-", "", $norm));
			$cond .= " AND a.pid_pasien = $pid_int ";
		}

		if ($nama) {
			$cond .= " AND UPPER(a.nama_pasien) LIKE UPPER('%$nama%') ";
		}

		if ($doctor_id) {
			$cond .= " AND a.tester_id = $doctor_id ";
		}


		//		$sql = "SELECT * FROM perjanjian_rdt WHERE DATE(tgl_perjanjian) BETWEEN '".$tgl1."' AND '".$tgl2."' {$filter} ORDER BY create_time DESC";
		$sql = "SELECT a.* , a.pid_pasien AS pid, a.jk_pasien AS sex, c.name_real, d.name_real as user
                , a.rtomid as romid 
				FROM radio_therapy_order_mst_perj a
				LEFT JOIN person c ON c.pid = a.tester_id
				LEFT JOIN person d ON (a.tester_id = d.pid)
				WHERE DATE(a.tgl_order) BETWEEN DATE('$tgl1') AND DATE('$tgl2') {$cond}
				ORDER BY a.tgl_order DESC";
		$sql = "SELECT 
					ppj.pid ,
					p.name_real as nama_pasien ,
					ppj.ppkid ,
					pp.ppid ,
					ppj.tgl_register_paket as tgl_order,
					pr.prid ,
					r.no_reg as noreg_pasien,
					p.mobile_nr1 as hp_pasien,p.sex,
					pr.paket_nama as diagnosa,
					p2.name_real as user
				from paket_pasien_kunjungan ppj 
				join paket_rawat pr on pr.prid = ppj.prid
				join paket_rawat_detail prd on prd.prid = prd.prid and prd.bphid = 53				
				join person p on p.pid = ppj.pid
				join paket_pasien pp on pp.ppkid = ppj.ppkid
				left join regpatient r on r.regpid = pp.regpid
				left join person p2 on p2.pid = pp.create_id 
				where
					date(ppj.tgl_register_paket) between date('$tgl1') and date('$tgl2') {$cond}
					and ppj.status = 0
				group by ppj.pid , p.name_real ,
					ppj.ppkid , pr.prid, r.no_reg , p.mobile_nr1 , p.sex, p2.name_real,
					pp.ppid, pr.paket_nama, ppj.tgl_register_paket";

			$sql = "	SELECT 
					ppj.pid ,
					p.name_real as nama_pasien ,
					ppj.ppkid ,
					--pp.ppid ,
					ppj.tgl_register_paket as tgl_order,
					pr.prid ,
				--	r.no_reg as noreg_pasien,
					p.mobile_nr1 as hp_pasien,p.sex,
					pr.paket_nama as diagnosa
				--	p2.name_real as user
				from paket_pasien_kunjungan ppj 
				join paket_rawat pr on pr.prid = ppj.prid
				join paket_rawat_detail prd on prd.prid = prd.prid and prd.bphid = 53				
				join person p on p.pid = ppj.pid
				--join paket_pasien pp on pp.ppkid = ppj.ppkid
				--left join regpatient r on r.regpid = pp.regpid
			--	left join person p2 on p2.pid = pp.create_id 
				where
					date(ppj.tgl_register_paket) between date('$tgl1') and date('$tgl2') 
					and ppj.status = 0
				group by ppj.pid , p.name_real ,
					ppj.ppkid , pr.prid --r.no_reg , 
					,p.mobile_nr1 , p.sex--, p2.name_real
--					pp.ppid, pr.paket_nama, ppj.tgl_register_paket   ";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="10" align="center">Tidak Ada Data</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tgl_janji = date('d-m-Y', strtotime($rs->fields['tgl_order']));
			$nama_pasien = '<strong>[' . $this->get_medical_record_id($rs->fields['pid']) . '] </strong>- ' . $rs->fields['nama_pasien'];



			$vfungsi = "";

			if ($now == $tgl_janji) {

				if ($rs->fields['pid']) {

					$link = '<a href="main.php?mod=patient_admit_radiotherapy&cmd=admit_radiotherapy&is_perj=true&pid=' . $rs->fields['pid'] . '&peid=' . $rs->fields['peid'] . '&romid=' . $rs->fields['romid'] . '&docrad_id=' . $rs->fields['docrad_id'] . '&diagnosa=' . $rs->fields['diagnosa'] . '&' . MYSID . '" onclick="window.top.location.replace(this.href);return false;">
	                        <img src="img/icons/' . $this->get_sex_image($rs->fields['sex']) . '" alt="' . $this->get_sex($rs->fields['sex']) . '" border="0" align="absmiddle">' . $nama_pasien . '
	                    	</a>';
				} else {

					$tgl = $rs->fields['tanggal_lahir'];
					$hariday = $this->date_part_day($tgl);
					$bln = $this->date_part_month($tgl);
					$thn = $this->date_part_year($tgl);

					$link = '<a href="index.php?mod=person_add&is_perj=true&name_real=' . rawurlencode(ucwords($rs->fields['nama'])) . '&birth_place=' . rawurlencode($rs->fields['tempat_lahir']) . '&bdate=' . $hariday . '&bmonth=' . $bln . '&byear=' . $thn . '&addr_ktp=' . rawurlencode($rs->fields['alamat']) . '&sex=' . $rs->fields['sex'] . '&ph_nr_ktp=' . $rs->fields['telp_kantor'] . '&mobile_nr1=' . $rs->fields['telp'] . '&peid=' . $rs->fields['peid'] . '&romid=' . $rs->fields['romid'] . '"/>
			 			<img src="img/icons/' . $this->get_sex_image($rs->fields['sex']) . '" alt="' . $this->get_sex($rs->fields['sex']) . '" border="0" align="absmiddle">' . $nama_pasien . '
	                    	</a>';
					/*$link = '<a href="main.php?mod=patient_admit_radiotherapy&cmd=admit_radiotherapy&is_perj=true&pid='.$rs->fields['pid'].'&peid='.$rs->fields['peid'].'&pradid='.$rs->fields['pradid'].'&docrad_id='.$rs->fields['docrad_id'].'&diagnosa='.$rs->fields['diagnosa'].'&'.MYSID.'" onclick="window.top.location.replace(this.href);return false;">
						  <img src="img/icons/'.$this->get_sex_image($rs->fields['sex']).'" alt="'.$this->get_sex($rs->fields['sex']).'" border="0" align="absmiddle">'.$nama_pasien.'
						  </a>';*/
				}


				$vfungsi = "<a href='#' onclick='cancel_janji(" . $rs->fields['ppkid'] . ");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";				
				$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji_rdt&ppkid=' . $rs->fields['ppkid'] . '&lay=7&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';

			} elseif ($now > $tgl_janji) {
				$link = $nama_pasien;
				$vfungsi = "<a href='#' onclick='cancel_janji(" . $rs->fields['ppkid'] . ");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";
				$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji_rdt&ppkid=' . $rs->fields['ppkid'] . '&lay=7&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';

			} else {

				$link = $nama_pasien;
				$vfungsi = "<a href='#' onclick='cancel_janji(" . $rs->fields['ppkid'] . ");return false;'><img src='images/icon/cancel_admission.gif' title='Cancel Perjanjian'/></a>";				
				$vfungsi .= '<a href="#" onclick="NewWindow(\'index.php?mod=reschedule_janji_rdt&ppkid=' . $rs->fields['ppkid'] . '&lay=7&\',\'reschedule_perjanjian\', 800, 600, \'yes\');"><img src="images/icns/edit.gif" title="Reschedule Perjanjian"/></a>';


			}

			if ($xls == 'yes') {
				$link = $nama_pasien;
			}



			$sql_detail = "SELECT pr.prid, item_text FROM paket_rawat_detail pr  WHERE prid = " . $rs->fields['prid'];
			$rd = $base->dbquery($sql_detail);

			$param_rdt = "";
			if (!$rd->EOF) {
				$first = 1;
				while (!$rd->EOF) {
					if ($first == 1) {
						$param_rdt .= " - " . $rd->fields["item_text"] . "";
						$first = 2;
					} else {
						$param_rdt .= '<br style="mso-data-placement:same-cell;">' . " - " . $rd->fields["item_text"] . "";
					}
					$rd->moveNext();
				}
			}






			$tpl->assignDynamic('row', array(
				'VNO' => $no++,
				'VPID' => $rs->fields['pid'],
				'VPEID' => $rs->fields['peid'],
				'VPFID' => $rs->fields['pfid'],
				'VPTIID' => $rs->fields['ptiid'],
				'VJML_PKT' => $rs->fields['jmltdkpaket'],
				'VDOCID' => $rs->fields['dochemo_id'],
				'VTERAPIS' => $rs->fields['terapis'],
				'VTGL_JANJI' => date('d M Y', strtotime($rs->fields['tgl_order'])),
				'VLINK' => $link,
				'VPASIEN' => $rs->fields['nama_pasien'],
				'VIMG' => $this->get_sex_image($rs->fields['sex']),
				'VSEX' => $this->get_sex($rs->fields['sex']),
				'VRM' => $this->get_medical_record_id($rs->fields['pid']),
				'VNOHP' => $rs->fields['hp_pasien'],
				'VDIAGNOSA' => $rs->fields['diagnosa'],
				'VPARAM' => $param_rdt,//$base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = ".$rs->fields['ptiid']),
				'VCATATAN' => $rs->fields['catatan'],
				'VUSER' => $rs->fields['user'],
				'VNOREG_PASIEN' => $rs->fields['noreg_pasien'],
				'VFUNGSI' => $vfungsi,
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'DOCTOR' => $cbdokter,
			'NORM' => $norm,
			'NAMA' => $nama,
			'urlprint' => $link_print,
			'urlexcel' => $link_excel,
			'CMBSTAT' => $rs_stat->GetMenu2('stat_id', $stat_id, false, false, 0, 'class="textbox"'),
			'CBROOM' => $cbroom,
			'DISP_ADD' => $disp_add,
			'mod' => $mod,
			'from_ok' => $from_ok,
			'VFROM' => $from,
			'VDISP_KASIR' => $from == 'kasir' ? 'style="display: none;"' : '',
			'SID' => MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_cancel_janji($base)/*{{{*/
	{
		$ppkid = $this->get_var('ppkid');


		$sql = "DELETE FROM paket_pasien_kunjungan WHERE ppkid = " . $ppkid;
		$ok = $base->dbquery($sql);
		
		if ($ok) {
			die('1');
		} else {
			die('0');
		}

	}/*}}}*/


	function sub_reschedule_janji($base){
            //$base->db->debug=true;
            $ppkid = $this->get_var('ppkid');
						$lay = $this->get_var('lay');
            $is_aksi = $this->get_var('is_aksi');
            if($is_aksi == 't'){
              $tgl_janji = $this->get_var('tgl_janji');
              if($ppkid){
					$ok = $base->dbQuery("UPDATE paket_pasien_kunjungan SET tgl_register_paket = '".$tgl_janji."' WHERE ppkid = $ppkid ");								
              }
							if($ok){
              	die("<script>alert('Edit Tanggal Janji Berhasil');window.opener.location.reload();window.close();</script>");
							}else{
								die("<script>alert('Edit Tanggal Janji Gagal');window.opener.location.reload();window.close();</script>");
							}

            }else{
              if($ppkid){
								
				$rs_janji = $base->dbQuery("SELECT DATE(ppk.tgl_register_paket) as tgl_janji , pr.paket_nama as nama_pasien 
				FROM paket_pasien_kunjungan ppk 
				left join paket_rawat pr on pr.prid = ppk.prid								
								WHERE ppk.ppkid = $ppkid");
								
              }

              $tpl = $base->_get_tpl('reschedule_janji_rdt.html');
              $tpl->assign(array(
                'tgl_janji' => date('d-m-Y',strtotime($rs_janji->fields['tgl_janji'])),
								'nama_pasien' => $rs_janji->fields['nama_pasien'],
                'ppkid'=> $ppkid,
								'lay'=> $lay,
              ));

              $this->tpl = $tpl;
            }
        }

	function sub_cari_pasien($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('cai_pasien.html');
		$tpl->defineDynamicBlock('row');
		$addsql = '';
		$normx = $this->get_var('norm');
		$norm = trim(str_replace("-", "", $normx));
		if ($norm != '')
			$addsql .= " AND b.pid = " . @intval($norm);
		$nama = $this->get_var('nama');
		if ($nama != '')
			$addsql .= " AND lower(b.name_real) like ('%" . strtolower($nama) . "%') ";
		$tpl->Assign(array(
			'vnama' => $nama,
			'vnorm' => $norm,
		));
		$button = $this->get_var('button');
		if ($button == '') {
			$tpl->assign(array(
				'row' => '<tr><td colspan="19"></td></tr>',
				'PREVNEXT' => '',
				'VDISLIS' => 'none',
			));
		} else {
			$tpl->assign(array(
				'VDISLIS' => '',
			));
			$sql = "SELECT b.*, date(b.date_birth) as tgllahir
					FROM person	b 
					WHERE b.pid > 1 {$addsql} 
					ORDER BY b.name_real ASC";
			#echo "<pre>$sql</pre>";
			$rss = $base->db->Execute($sql);
			$p = new TeraNavbar($base);
			if ($is_excel == 1) {
				$rs = $base->dbquery($sql);
			} else {
				$rs = $p->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			}

			if ($rs->EOF) {
				$tpl->assign(array(
					'row' => '<tr><td colspan="19">' . $base->getLang('Data Tidak Ditemukan') . '</td></tr>',
					'PREVNEXT' => '',
				));
			} else {
				foreach ($this->Q as $k => $v) {
					$add_link .= "&" . $k . "=" . $v;
				}
				$link = "?" . $add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link;
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++) {
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				if ($is_excel == 1) {
					$tpl->assign('PREVNEXT', "");
				} else {
					$tpl->assign('PREVNEXT', $l);
				}
				$d = new DateParse;
				while (!$rs->EOF) {
					$explodetgl = explode('-', $rs->fields['tgllahir']);
					$tpl->AssignDynamic('row', array(
						'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
						'VTIT' => ($rs->fields['title'] == '') ? '' : $rs->fields['title'] . ' ',
						'NAMA' => ucwords($rs->fields['name_real'] . ' ' . $rs->fields['name_family']),
						'NAMA2' => ($rs->fields['name_marga'] == '') ? '' : ' ' . ucwords($rs->fields['name_marga']),
						'SEX' => $base->getLang($this->get_sex($rs->fields['sex'])),
						'VSEX' => $rs->fields['sex'] == 'm' ? 'male' : 'female',
						'BIRTH' => $d->isodate2date($rs->fields['date_birth']),
						'VPID' => $rs->fields['pid'],
						'BPLACE' => $rs->fields['birth_place'],
						'VALAMAT' => $rs->fields['addr_str'],
						'VKELAMIN' => $rs->fields['sex'],
						'VTGL' => $explodetgl[2],
						'VBLN' => $explodetgl[1],
						'VTHN' => $explodetgl[0],
						'WPLACE' => $rs->fields['workplace'],
						'VTELP' => $rs->fields['ph_nr'],
						'VTELP1' => $rs->fields['mobile_nr'],
					));
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->moveNext();
				}
			}
		}
		$this->tpl = $tpl;
	}

	function sub_cari_jadwal($base)/*{{{*/
	{
		#$base->db->debug = true;

		$tpl = $base->_get_tpl('cai_jadwal3.html');
		$tpl->defineDynamicBlock('row');

		$vruang = $this->get_var('vruang');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$orrid = $this->get_var('orrid');
		$id = $this->get_var('id');
		$menit = $this->get_var('menit');
		$estimasi_waktu = $this->get_var('estimasi_waktu');
		$jam = $this->get_var('h', date('H'));
		$sqlcomb = "SELECT '00' as text, '00' as kode 
		  UNION ALL SELECT '30' as text, '30' as kode";
		$rscomb = $base->dbquery($sqlcomb);
		$combnya = $rscomb->getmenu2('menit', $menit, false, false, 0, ' id="menit" class="textbox" onchange="submit();"');

		$sqlcomb1 = "SELECT '30' as text, '30' as kode 
		  UNION ALL SELECT '60' as text, '60' as kode
		  UNION ALL SELECT '90' as text, '90' as kode
		  UNION ALL SELECT '120' as text, '120' as kode
		  UNION ALL SELECT '150' as text, '150' as kode
		  UNION ALL SELECT '180' as text, '180' as kode";
		$rscomb1 = $base->dbquery($sqlcomb1);
		$combnya1 = $rscomb1->getmenu2('estimasi_waktu', $estimasi_waktu, false, false, 0, ' id="estimasi_waktu" class="textbox" onchange="submit();"');

		$rs_ruangan = $base->dbquery("SELECT room_name,orrid FROM or_room ORDER BY room_name");
		$CBRUANGAN = $rs_ruangan->getmenu2('orrid', $orrid, false, false, 0, 'id="orrid" class="textbox"');

		$tpl->Assign(array(
			'tgl1' => $tgl1,
			'CBRUANGAN' => $CBRUANGAN,
		));
		$button = $this->get_var('button');
		if ($button == '') {
			$tpl->assign(array(
				'row' => '<tr><td colspan="19"></td></tr>',
				'PREVNEXT' => '',
				'VDISLIS' => 'none',
				'VID' => $id,
			));
		} else {
			$d = new dateparse;
			$dp = new dateparse;
			$tpl->assign(array(
				'CBRUANGAN_ADD' => $base->dbGetOne("SELECT room_name FROM or_room WHERE orrid = " . $orrid),
				'tgl1_add' => $tgl1,
				'orrid_pilih' => $orrid,
				'tgl1_pilih' => $tgl1,
				'VID' => $id,
				'HOURS' => $dp->get_combo_option_hour($jam),
				'MINUTES' => $combnya,
				'HOURS1' => $dp->get_combo_option_hour($h),
				'MINUTES1' => $combnya,
				'ESTIMASI' => $combnya1,
			));

			$addsql = '';
			if ($tgl1 != '')
				$addsql .= " AND date(po.tgl_operasi) = date('$tgl1') ";
			if ($orrid != '')
				$addsql .= " AND po.orrid = $orrid ";
			if ($id != '')
				$addsql .= " AND po.poid <> $id ";
			$sql = "SELECT po.orrid, r.room_name, po.tgl_operasi, --po.jam_operasi, 
						   TO_CHAR(po.tgl_operasi, 'HH24:MI') AS jam_operasi,
						   po.estimasi_waktu, get_name(b.pid) AS name_real,
						   --po.name_real, (SELECT name_real FROM person WHERE pid = po.dr_operator) as nm_operator, t.tdkname, 
						   (SELECT name_real FROM person WHERE pid = po.doc_op) as nm_operator, t.tdkname, 
						   EXTRACT(hour from po.wkt_mulai) as jm, 
						   EXTRACT(minutes from po.wkt_mulai) as mm,
						   EXTRACT(hour from po.wkt_selesai) as js,
						   EXTRACT(minutes from po.wkt_selesai) as ms 
					--FROM perjanjian_operasi po 
					FROM or_order po 
					LEFT JOIN or_room r ON (po.orrid=r.orrid) 
					LEFT JOIN or_tindakan t ON (po.otdkid=t.otdkid) 
					INNER JOIN regpatient b ON (b.regpid = po.regpid)
					WHERE 1=1 AND po.status_approve = 1 {$addsql} 
					ORDER BY r.room_name ASC";
			$rs = $base->dbQuery($sql);
			if ($rs->EOF) {
				$tpl->assign(array(
					'row' => '<tr><td colspan="19">Data Kosong</td></tr>',
					'PREVNEXT' => '',
				));
			} else {
				while (!$rs->EOF) {
					$jm = str_pad($rs->fields['jm'], 2, '0', STR_PAD_LEFT);
					$js = str_pad($rs->fields['js'], 2, '0', STR_PAD_LEFT);
					$mm = str_pad($rs->fields['mm'], 2, '0', STR_PAD_LEFT);
					$ms = str_pad($rs->fields['ms'], 2, '0', STR_PAD_LEFT);

					$tpl->assignDynamic('row', array(
						'VMULAI' => $jm . ':' . $mm,
						'VSELESAI' => $js . ':' . $ms,
						'VRUANG' => $rs->fields['room_name'],
						'VTGL' => $d->isodate2stringina($rs->fields['tgl_operasi']),
						'VJAM' => $rs->fields['jam_operasi'],
						'VESTIMASI' => $rs->fields['estimasi_waktu'],
						'VPASIEN' => $rs->fields['name_real'],
						'VTDK' => $rs->fields['tdkname'],
						'VDR_OPR' => $rs->fields['nm_operator'],
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}
		}
		$this->tpl = $tpl;
	}

	function sub_cek_jadwal($base)/*{{{*/
	{
		#$base->db->debug = true;

		$orrid = $this->get_var('orrid');
		$tgl = $this->get_var('tgl');
		$jam = $this->get_var('jam');
		$menit = $this->get_var('menit', '00');
		$id = $this->get_var('id');

		$estimasi_waktu = $this->get_var('estimasi_waktu', '0');

		$tgl_mulai = $tgl . ' ' . $jam . ':' . $menit . ':00';
		$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
		$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$estimasi_waktu minutes'");

		$addsql = "";
		if ($id != '')
			$addsql .= " AND po.poid <> $id ";

		$sqlnya = "SELECT count(*) --FROM perjanjian_operasi po 
					FROM or_order po
					WHERE date(po.tgl_operasi) = date('{$tgl}') 
					  AND po.status_approve = 1
  					  AND po.orrid = {$orrid}
					  AND po.wkt_selesai > '{$wkt_mulai}' 
  					  AND po.wkt_mulai < '{$wkt_akhir}' 
					  {$addsql}";
		$result = $base->dbGetOne($sqlnya);
		die($result);
	}

	function sub_act_tambah_janji_ok($base)/*{{{*/
	{
		//echo "<pre>";print_r($this->P);echo "</pre>";die();
		//$base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$urlback = "?mod=janji_operasi&" . MYSID;
		$id = $this->get_var('id');
		$act = $this->get_var('act', 1);
		if (($act == "2" && $id == "") || ($act == "3" && $id == "")) {
			echo "<script>alert('Submit gagal! Parameter id kosong');window.location.replace('$urlback');</script>";
			exit;
		}
		if ($act != "3" && $act != 2) {
			$cek_janji = $this->_cek_janji($base, $this->get_var('norm'), $this->get_var('tgl_ok'));
			$cek_janji = explode('#', $cek_janji);
			if ($cek_janji[0] == '1') {
				die("<script type='text/javascript'>alert('" . $cek_janji[1] . "');history.back(-1);</script>");
			}
		}

		if (($act == "2") || ($act == "1")) {
			$norm = $this->get_var('norm');
			$nama = $this->get_var('nama');
			$birth_place = $this->get_var('birth_place');
			$bdate = $this->get_var('bdate');
			$bmonth = $this->get_var('bmonth');
			$byear = $this->get_var('byear');
			$alamat = $this->get_var('alamat');
			$sex = $this->get_var('sex');
			$ktr = $this->get_var('ktr');
			$tlp = $this->get_var('tlp');
			$tlp1 = $this->get_var('tlp1');
			$ruang_ok = $this->get_var('ruang_ok');
			$tgl_ok = $this->get_var('tgl_ok');
			$jam_ok = $this->get_var('jam_ok');
			$lama_ok = $this->get_var('lama_ok', '0');
			$orrid_pilih = $this->get_var('orrid_pilih');
			$jam = $this->get_var('jam');
			$menit = $this->get_var('menit', '00');
			$oaid = $this->get_var('oaid');
			$or_tdk = $this->get_var('or_tdk');
			$dok_or_op = $this->get_var('dok_or_op');
			$dok_or_anas = $this->get_var('dok_or_anas');
			$pid_res = $this->get_var('pid_res');
			$diagnosa = $this->get_var('diagnosa');
			$catatan = $this->get_var('catatan');
			$rrid = $this->get_var('rrid');
			$ifirm_id = $this->get_var('ifirm_id');
			if (($byear == '') || ($sex == '') || ($orrid_pilih == '') || ($tgl_ok == '') || ($jam == '') || ($oaid == '') || ($or_tdk == '') || ($dok_or_op == '')) {
				echo "<script>alert('Submit gagal! Parameter wajib ada yang kosong');window.location.replace('$urlback');</script>";
				exit;
			}
		}

		//tips 1 = add , 2 = edit , 3 = hapus
		$timenow = date("Y-m-d H:i:s");
		if ($act == '1') {
			$ketact = $base->getLang('Tambah');
			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);

			//cek jadwal lg
			$tgl_mulai = $tgl_ok . ' ' . $jam . ':' . $menit . ':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' ";
			$result = $base->dbGetOne($sqlnya);
			if ($result > 0) {
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}

			//insert ke operasi
			$record['pid'] = $norm;
			$record['name_real'] = $nama;
			$record['birth_place'] = $birth_place;
			$record['date_birth'] = $byear . '-' . $bmonth . '-' . $bdate;
			$record['sex'] = $sex;
			$record['alamat'] = $alamat;
			$record['workplace'] = $ktr;
			$record['ph_nr'] = $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] = $orrid_pilih;
			$record['tgl_operasi'] = $tgl_ok;
			$record['jam_operasi'] = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] = $dok_or_op;
			$record['dr_anas'] = $dok_or_anas;
			$record['dr_resident'] = $pid_res;
			$record['oaid'] = $oaid;
			$record['otdkid'] = $or_tdk;
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['create_time'] = $timenow;
			$record['wkt_mulai'] = $wkt_mulai;
			$record['wkt_selesai'] = $wkt_akhir;
			$record['diagnosa'] = $diagnosa;
			$record['catatan'] = $catatan;

			if ($rrid != 0)
				$record['rrid'] = $rrid;
			if ($ifirm_id != 0)
				$record['ifirm_id'] = $ifirm_id;

			$sql = "SELECT * FROM perjanjian_operasi WHERE 1=2";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs, $record);
		} else if ($act == "2" && $id != "") {
			$ketact = $base->getLang('Edit');
			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);

			//cek jadwal lg
			$tgl_mulai = $tgl_ok . ' ' . $jam . ':' . $menit . ':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' 
						  AND po.poid <> $id ";

			$result = $base->dbGetOne($sqlnya);
			if ($result > 0) {
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}

			//insert ke operasi
			$record['pid'] = $norm;
			$record['name_real'] = $nama;
			$record['birth_place'] = $birth_place;
			$record['date_birth'] = $byear . '-' . $bmonth . '-' . $bdate;
			$record['sex'] = $sex;
			$record['alamat'] = $alamat;
			$record['workplace'] = $ktr;
			$record['ph_nr'] = $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] = $orrid_pilih;
			$record['tgl_operasi'] = $tgl_ok;
			$record['jam_operasi'] = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] = $dok_or_op;
			$record['dr_anas'] = $dok_or_anas;
			$record['dr_resident'] = $pid_res;
			$record['oaid'] = $oaid;
			$record['otdkid'] = $or_tdk;
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['create_time'] = $timenow;
			$record['wkt_mulai'] = $wkt_mulai;
			$record['wkt_selesai'] = $wkt_akhir;
			$record['diagnosa'] = $diagnosa;
			$record['catatan'] = $catatan;

			if ($rrid != 0) {
				$record['rrid'] = $rrid;
			} else {
				$record['rrid'] = 'null';
			}
			if ($ifirm_id != 0) {
				$record['ifirm_id'] = $ifirm_id;
			} else {
				$record['ifirm_id'] = 'null';
			}

			$sql = "SELECT * FROM perjanjian_operasi WHERE poid=$id";
			$rs = $base->dbquery($sql);
			$sql = $base->db->getUpdateSQL($rs, $record);
		} else if ($act == "3" && $id != "") {
			$ketact = $base->getLang('Hapus');
			$sql = "DELETE FROM perjanjian_operasi WHERE poid = " . $id;
		}

		if ($sql != '') {
			$ok = $base->dbquery($sql);
		}
		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if ($ok) {
			$base->db->commitTrans();
			if ($act == "1") {
				$id = $base->dbGetOne("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
			}
			//if((($act=="2") && ($oaid!=3)) || (($act=="1") && ($oaid!=3))){
			if ((($act == "2")) || (($act == "1"))) {
				echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian&poid=" . $id . "','label perjanjian','scrollbars=1, width=400,height=300,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
			}
			echo "<script language='javascript'>window.alert('Proses " . $ketact . " Sukses');window.location.replace('" . $urlback . "');</script>";
		}/*else {
							 echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian_inap&poid=".$id."','label perjanjian','scrollbars=1, width=800,height=700,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
							 }*/ else {
			$base->db->rollbackTrans();
			echo "<script language='javascript'>window.alert('Proses " . $ketact . " Gagal');window.location.replace('" . $urlback . "');</script>";
		}

	}

	function sub_print_label_perjanjian($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('label_perjanjian2.html');
		$dp = new dateparse;

		$poid = $this->get_var('poid');

		$rs = $base->dbquery("SELECT *, AGE(a.date_birth) AS age,b.tdkname,
							(SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator
							  FROM perjanjian_operasi a INNER JOIN or_tindakan b ON (a.otdkid=b.otdkid)  
							  WHERE a.poid = " . $poid);
		$tanggal = date('Y-m-d', strtotime($rs->fields['tgl_operasi']));
		$lama_periksa = $rs->fields['estimasi_waktu'];
		$xjam_awal = explode(" ", $rs->fields['wkt_mulai']);
		$jam_awal = substr($xjam_awal[1], 0, 5);

		$xjam_akhir = explode(" ", $rs->fields['wkt_selesai']);
		$jam_akhir = substr($xjam_akhir[1], 0, 5);

		$xjam_datang = $base->dbGetOne("select to_timestamp('" . $rs->fields['wkt_mulai'] . "','DD-MM-YYYY hh24:mi:ss')- interval '30 minutes'");
		$xxjam_datang = explode(" ", $xjam_datang);
		$jam_datang = substr($xxjam_datang[1], 0, 5);

		$usia = str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['age'])));
		$usia = str_replace('year', 'thn', str_replace('mon', 'bln', str_replace('day', 'hr', $usia)));
		$hari = date('w', strtotime($rs->fields['tgl_operasi']));
		//end koding icep 11/2/2011
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");

		$tpl->assign(array(
			'VIP_POSITION' => $rs->fields[''],
			'NO.REG' => $base->getLang('No. Perjanjian'),
			'VNO_REG' => $peid,
			'NO.RM' => $base->getLang('No. RM.'),
			'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
			'DOKTER' => $base->getLang('Dokter'),
			'VDOKTER' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=" . $rs->fields['dr_operator']),
			'PRSHN' => $base->getLang('Perusahaan'),
			'VNO_perusahaan' => $rs->fields['ifirm_name'],
			'VDIAGNOSA' => $rs->fields['diagnosa'],
			'VDOK_OP' => $rs->fields['nm_operator'],
			'VTINDAKAN' => $rs->fields['tdkname'],
			'VNO_perusahaan' => $rs->fields['ifirm_name'],
			'NAMA' => $base->getLang('Nama Pasien'),
			'VNM_PASIEN' => $rs->fields['name_real'],
			'TUJUAN' => $base->getLang('Tujuan'),
			'VNM_PEMINJAM' => $rs->fields['name_short'],
			'TGL' => $base->getLang('Tgl. Perjanjian'),
			'VTERTANGGAL' => $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
			'PRINT' => "<script>window.print()</script>",
			// NAMBAH ICEP 11/2/2011
			'SURATKTRL' => $base->getLang('SURAT PENGANTAR BEDAH OK'),
			'UMUR' => $base->getLang('Umur'),
			'VUMUR' => $usia,
			'VJK' => ($rs->fields['sex'] == 'm') ? $base->getLang('pria') : $base->getLang('wanita'),
			'JAMPRJ' => $base->getLang('Jam Perjanjian'),
			'UNIT' => $base->getLang('Harap datang ke Unit'),
			'VUNIT' => $base->dbGetOne("SELECT name_short FROM department WHERE did=202"),
			'PADA' => $base->getLang('Pada'),
			'JAMKTRL' => $base->getLang('Jam Operasi'),
			'DIAGNOSA' => $base->getLang('Diagnosa'),
			'TINDAKAN' => $base->getLang('Tindakan'),
			'DOK_OP' => $base->getLang('Doktor Operator'),
			'VTANGGAL' => $dp->isodate2stringina($tanggal),
			'VHARI' => $base->kcfg['dayname'][$hari],
			'VJAMAWALPER' => $jam_awal,
			'VJAMAKHIRPER' => $jam_akhir,
			'ALERT' => $base->getLang('Diharapkan  tiba di bagian registrasi 60 menit sebelum waktu pemeriksaan anda, yaitu pada pukul ') . '<font style="font-size: large; text-align: center;"><b>' . $jam_datang . '</b></font>',
			'V_COMP_CITY' => $base->dbGetOne('SELECT data FROM configs ' .
					'WHERE confname = \'city\''),
			'TANGGAL_LENGKAP' => $dp->isodate2stringina(date('Y-m-d')),
			'RSCM' => $vcompanyname,//$base->getLang('Departemen Mata RSUPN RSCM Kirana'),
			'ALMT' => $vcompanyaddress,//$base->getLang('Jl. Kimia No. 8 jakarta Pusat'),
			'TLP' => $base->getLang('Tlp.') . $vcompanyphone//$base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'"),
		));

		$this->tpl = $tpl;
	}/*}}}*/
	function sub_print_label_perjanjian_inap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('label_perjanjian4.html');
		$dp = new dateparse;

		$poid = $this->get_var('poid');

		$rs = $base->dbquery("SELECT *, AGE(a.date_birth) AS age,b.tdkname,
							(SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator
							  FROM perjanjian_operasi a INNER JOIN or_tindakan b ON (a.otdkid=b.otdkid)  
							  WHERE a.poid = " . $poid);
		$tanggal = date('Y-m-d', strtotime($rs->fields['tgl_operasi']));
		$lama_periksa = $rs->fields['estimasi_waktu'];
		$xjam_awal = explode(" ", $rs->fields['wkt_mulai']);
		$jam_awal = substr($xjam_awal[1], 0, 5);

		$xjam_akhir = explode(" ", $rs->fields['wkt_selesai']);
		$jam_akhir = substr($xjam_akhir[1], 0, 5);

		$xjam_datang = $base->dbGetOne("select to_timestamp('" . $rs->fields['wkt_mulai'] . "','DD-MM-YYYY hh24:mi:ss')- interval '30 minutes'");
		$xxjam_datang = explode(" ", $xjam_datang);
		$jam_datang = substr($xxjam_datang[1], 0, 5);

		$usia = str_replace('years', 'thn', str_replace('mons', 'bln', str_replace('days', 'hr', $rs->fields['age'])));
		$usia = str_replace('year', 'thn', str_replace('mon', 'bln', str_replace('day', 'hr', $usia)));
		$hari = date('w', strtotime($rs->fields['tgl_operasi']));
		//end koding icep 11/2/2011
		$tpl->assign(array(
			'VIP_POSITION' => $rs->fields[''],
			'NO.REG' => $base->getLang('No. Perjanjian'),
			'VNO_REG' => $peid,
			'NO.RM' => $base->getLang('No. RM.'),
			'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
			'DOKTER' => $base->getLang('Dokter'),
			'VDOKTER' => $base->dbGetOne("SELECT name_real FROM person WHERE pid=" . $rs->fields['dr_operator']),
			'PRSHN' => $base->getLang('Perusahaan'),
			'VNO_perusahaan' => $rs->fields['ifirm_name'],
			'VDIAGNOSA' => $rs->fields['diagnosa'],
			'VDOK_OP' => $rs->fields['nm_operator'],
			'VTINDAKAN' => $rs->fields['tdkname'],
			'VNO_perusahaan' => $rs->fields['ifirm_name'],
			'NAMA' => $base->getLang('Nama Pasien'),
			'VNM_PASIEN' => $rs->fields['name_real'],
			'TUJUAN' => $base->getLang('Tujuan'),
			'VNM_PEMINJAM' => $rs->fields['name_short'],
			'TGL' => $base->getLang('Tgl. Perjanjian'),
			'VTERTANGGAL' => $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
			'PRINT' => "<script>window.print()</script>",
			// NAMBAH ICEP 11/2/2011
			'SURATKTRL' => $base->getLang('SURAT PENGANTAR PERMINTAAN DIRAWAT'),
			'UMUR' => $base->getLang('Umur'),
			'VUMUR' => $usia,
			'VJK' => ($rs->fields['sex'] == 'm') ? $base->getLang('pria') : $base->getLang('wanita'),
			'JAMPRJ' => $base->getLang('Jam Perjanjian'),
			'UNIT' => $base->getLang('Harap datang ke Unit'),
			'VUNIT' => $base->dbGetOne("SELECT name_short FROM department WHERE did=202"),
			'PADA' => $base->getLang('Pada'),
			'JAMKTRL' => $base->getLang('Jam Operasi'),
			'DIAGNOSA' => $base->getLang('Diagnosa'),
			'TINDAKAN' => $base->getLang('Tindakan'),
			'DOK_OP' => $base->getLang('Doktor Operator'),
			'VTANGGAL' => $dp->isodate2stringina($tanggal),
			'VHARI' => $base->kcfg['dayname'][$hari],
			'VJAMAWALPER' => $jam_awal,
			'VJAMAKHIRPER' => $jam_akhir,
			'ALERT' => $base->getLang('Diharapkan  tiba di bagian registrasi 30 menit sebelum waktu pemeriksaan anda, yaitu pada pukul ') . '<font style="font-size: large; text-align: center;"><b>' . $jam_datang . '</b></font>',
			'V_COMP_CITY' => $base->dbGetOne('SELECT data FROM configs ' .
					'WHERE confname = \'city\''),
			'TANGGAL_LENGKAP' => $dp->isodate2stringina(date('Y-m-d')),
			'RSCM' => $base->getLang('Departemen Mata RSUPN RSCM Kirana'),
			'V_DEPART' => $base->getLang('<center>DEPARTEMEN KESEHATAN<br><center>RSUPN DR. CIPTO MANGUNKUSUMO<br><center> JL. Diponegoro 71, Kotak Pos 86
								<br><center>JAKARTA</center>'),
			'DITUJUKAN' => $base->getLang('Kepada Yth. <br>Pusat Penerimaan Pasien<br> Rawat Nginap (P3RN)
								<br>JAKARTA'),
			'ALMT' => $base->getLang('Jl. Kimia No. 8 jakarta Pusat'),
			'DIRAWATT' => $base->getLang('Mohon Di Rawat :'),
			'datadiri' => $base->getLang('Data Diri Pasien :'),
			'TLP' => $base->getLang('Tlp.') . $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'"),
		));

		$this->tpl = $tpl;
	}/*}}}*/


	function sub_delete_perjanjian($base)/*{{{*/
	{
		$poid = $this->get_var('id');

		$tpl = $base->_get_tpl('delete_perjanjian_operasi.html');

		$tpl->assign(array(
			'POID' => $poid,
			'SID' => MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_regpatient_ok_list($base)
	{
		$dp = new dateparse;
		$poid = $this->get_var('poid');
		$pid = $this->get_var('pid');
		$nama = $this->get_var('nama');

		$tpl = $base->_get_tpl("regpatient_ok_list.html");
		$tpl->defineDynamicBlock("row");

		$sql = "SELECT a.*,b.* ,c.name_formal, d.poid
					FROM regpatient a
						LEFT JOIN person b ON (a.pid=b.pid)
						LEFT JOIN department c ON (a.current_dept_nr = c.did)
						LEFT JOIN perjanjian_operasi d ON (a.regpid=d.regpid)
					WHERE a.pid=$pid AND is_discharged='f' AND discharge_date is null
					ORDER BY a.regpid DESC";

		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign("row", "<tr><td align='center' colspan='5'>Tidak ada registrasi yang aktif</td></tr>");
		} else {
			$i = 1;
			while (!$rs->EOF) {
				$nama = $rs->fields['name_real'];
				$title = $rs->fields['title'];

				if ($rs->fields['is_inpatient'] == 't') {
					$vroom = $rs->fields['name_formal'];

					$sj = "SELECT a.*,b.room_location,b.room_nr FROM vregpatient a LEFT JOIN hotel_room b ON b.hrid=a.hrid  WHERE a.regpid='" . $rs->fields['regpid'] . "'";
					$rj = $base->dbquery($sj);
					$kelas = $rj->fields['class_name'];
					$ruang = $rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed = $rj->fields['bed_prefix'];
					if ($rs->fields['current_dept_nr'] == 26) {
						$vroom = 'One Day Care (ODC)';
					} else {
						$vroom .= " (" . $kelas . ' / ' . $ruang . ' / ' . $bed . ")";
					}

				} else {
					$vroom = $rs->fields['name_formal'];
				}


				$btn_update_reg = "<input type='button' name='btn_update_reg' id='btn_update_reg' onClick='do_regis($poid," . $rs->fields['regpid'] . ");' value='Update Registrasi OK' />";

				$fungsi = $btn_update_reg;

				$tpl->assignDynamic('row', array(
					'VNO' => $i++,
					'VNO_REG' => $rs->fields['no_reg'],
					'VTGL_MASUK' => $dp->dbtstamp2string($rs->fields['reg_date']),
					'VFUNGSI' => $fungsi,
					'VUNIT' => $vroom,
				));
				$tpl->parseConcatDynamic('row');

				$rs->moveNext();
			}
		}

		$nama = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$pid");

		$tpl->assign(array(
			'VNAMA' => $nama . ', ' . $title,
			'VRM' => $this->get_medical_record_id($pid),
			'SID' => MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_update_regis_ok_act($base)
	{ /*{{{*/
		// $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$poid = $this->get_var('poid');
		$regpid = $this->get_var('regpid');

		$ret['regpid'] = $regpid;
		$ret['pid'] = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");

		$tipe_2 = $this->get_admit_type_name($base, $regpid);
		if ($tipe_2 == 'Rawat Jalan') {
			$ret['tipe'] = 'OP' . $rs->fields['v_counter'];
		} else {
			$ret['tipe'] = 'IP' . $rs->fields['v_counter'];
		}

		$ok = $base->dbQuery("UPDATE perjanjian_operasi SET regpid=$regpid WHERE poid=$poid");

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('DEBUG');
		}

		if ($ok) {
			$base->db->commitTrans();
			$ret['status'] = '1';
		} else {
			$base->db->rollbackTrans();
			$ret['status'] = '0';
		}

		$ret = json_encode($ret);
		die($ret);
	}/*}}}*/
}
?>