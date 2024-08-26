<?php
/**
  * @author Adityo [a_d_i_t@yahoo.com)
  * last: Wed Jan  21 17:10:00 WIB 2004
*/

loadclass('dateparse');
class doctor_unschedule extends Doctor
{

	/**--------- form doctor unschedule -----------**/
	function sub_doctor_unschedule ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('doctor_unschedule.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$pid = @intval($this->get_var('pid'));
		$pid_change = @intval($this->get_var('pid_change'));

		// Set tanggal
		$d = $this->get_var('d', date('d'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));
		$d2 = $this->get_var('d2', date('d'));
		$m2 = $this->get_var('m2', date('m'));
		$y2 = $this->get_var('y2', date('Y'));
		$alasan_cuti = $this->get_var('alasan_cuti');
		$hour_start = $this->get_var('hour_start', 00);
		$minute_start = $this->get_var('minute_start', 01);
		$hour_end = $this->get_var('hour_end', 23);
		$minute_end = $this->get_var('minute_end', 59);

		$sqj = "SELECT a.weekday, a.start_hour || ' - ' || a.end_hour AS poe, a.dsid, b.name_formal, b.dept_location
				FROM doctor_schedule a
				LEFT JOIN department b ON a.did = b.did
				WHERE a.pid = $pid
				ORDER BY weekday";
		$rj = $base->dbQuery($sqj);

		if (!$rj->EOF)
		{
			$onClick = array();
			while (!$rj->EOF)
			{
				$name_formal[0] = $rj->fields['name_formal'];
				$dept_location[0] = $rj->fields['dept_location'];

				if ($curr_wd != $rj->fields['weekday'])
				{
					$curr_wd = $rj->fields['weekday'];
					$onClick[$rj->fields['weekday']] = $rj->fields['poe'];
				}
				else
					$onClick[$rj->fields['weekday']] .= '<br>'.$rj->fields['poe'];

				$rj->MoveNext();
			}
		}

		$addSQL = " AND (a.mulai, a.akhir) OVERLAPS (make_timestamp($y, $m, $d, $hour_start, $minute_start, 00), make_timestamp($y2, $m2, $d2, $hour_end, $minute_end, 59))";
		if ($pid != '') $addSQL .= " AND a.pid = $pid";
		if ($pid_change != '') $addSQL .= " AND a.pid_change = $pid_change";
		if ($alasan_cuti != '') $addSQL .= " AND a.alasan_cuti ILIKE '%$alasan_cuti%'";

		$sql = "SELECT a.create_id, a.duid, a.pid, a.mulai, a.akhir, b.name_real, a.pid_change, a.alasan_cuti, c.name_real AS dokter_pengganti
				FROM doctor_unschedule a
				JOIN person b ON b.pid = a.pid
				JOIN person c ON c.pid = a.pid_change
				WHERE 1=1
					{$addSQL}
				ORDER BY a.duid DESC";
		$rs	= $base->dbQuery($sql);

		$str = "".$base->getLang('Anda Belum memilih dokter')."..";
		if ($pid != '') $str = "".$base->getLang('Tidak Ada Cuti')."";

		$kosong = "<tr bgcolor=\"#FFFFFF\"><td colspan=\"10\" align=\"center\"><em><font color='maroon'>".$str."</font></em></td></tr>";

		if ($rs->EOF)
		{
			$tpl->assign(array(
				'row'		=> '',
				'KOSONG'	=> $kosong
			));
		}
		else
			$tpl->assign('KOSONG', '');

		$no = 1;
		while (!$rs->EOF)
		{
			$tgl_mulai = substr($rs->fields['mulai'], 0, 10);
			$tgl_akhir = substr($rs->fields['akhir'], 0, 10);
			$jam_mulai = substr($rs->fields['mulai'], 10, 15);
			$jam_akhir = substr($rs->fields['akhir'], 10, 15);

			$tpl->assignDynamic('row', array(
				'VNO'				=> $no,
				'PID'				=> $rs->fields['pid'],
				'DUID'				=> $rs->fields['duid'],
				'VTGL_MULAI'		=> $dp->isodate2string($tgl_mulai),
				'VTGL_AKHIR'		=> $dp->isodate2string($tgl_akhir),
				'VJAM_MULAI'		=> $jam_mulai,
				'VJAM_AKHIR'		=> $jam_akhir,
				'VDokter'			=> $rs->fields['name_real'],
				'VALASAN_CUTI'		=> $rs->fields['alasan_cuti'],
                'VUSER'             => $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['create_id']),
				'VDokter_Pengganti'	=> $rs->fields['pid_change'] == 0 ? $base->getLang('Semua dokter yang satu department dengan').' '.$rs->fields['name_real'] : $rs->fields['dokter_pengganti'],
				'Hapus data ini' 	=> $base->getLang('Hapus data ini'),
			));

			$tpl->parseconcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}

		$sql = "SELECT a.nama, a.pid FROM list_dokter a WHERE is_discharged = 'f' ORDER BY LOWER(a.nama)";
		$rs2 = $base->dbQuery($sql);
		$rs3 = $base->dbQuery($sql);

		$onclick = " onChange=\"window.location.replace('?mod=doctor_unschedule&pid='+pid.options[pid.selectedIndex].value+'&".MYSID."');\"";
		$onclick = "";
		$alldoctor = $rs2->GetMenu2('pid', $pid, true, 0, 0, "$onclick");

		// BEGIN HAEKAL : 16 Nobember 2007
		#$doctor_berubah = $rs3->getMenu2('pid_change',$this->get_var('pid_change'),true,0,0,"class=\"textbox\" style=\"width:200\" onChange=\"window.location.replace('?mod=doctor_unschedule&pid_change=' + this.value + '&".MYSID."');\"");
		$doctor_berubah = $rs3->getMenu2('pid_change', $pid_change, true, 0, 0, "");

		$sqshce = "SELECT b.name_real || ' [' || (CASE WHEN a.weekday = 0 THEN 'Sunday'
							WHEN a.weekday = 1 THEN 'Monday'
	                        WHEN a.weekday = 2 THEN 'Tuesday'
	                        WHEN a.weekday = 3 THEN 'Wednesday'
	                        WHEN a.weekday = 4 THEN 'Thursday'
	                        WHEN a.weekday = 5 THEN 'Friday'
	                        ELSE 'Saturday'
	                        END) || ' : ' || a.start_hour || '-' || a.end_hour || ']',
                    	a.dsid
                    FROM doctor_schedule a
                    JOIN person b ON b.pid = a.pid
                    WHERE a.pid = ".@intval($pid_change);
		$sche = $base->dbQuery($sqshce);
		$docsche = $sche->getMenu2('dsid_change', '', true, 0, 0, "");
		// END HAEKAL : 16 Nobember 2007

		$tpl->assign(array(
			'TITLE'							=> '',
			'NAMA_DOKTER'					=> $base->getlang('Nama Dokter'),
			'DOKTER_PENGGANTI'				=> $base->getlang('Dokter Pengganti'),
			'SELDOC'						=> $alldoctor,
			'SELDOCGANTI'					=> $doctor_berubah,
			'SELSCHE'						=> $docsche,
			'ERRORMSG'						=> $this->page_msg,
			'VPID'							=> $this->get_var('pid'),
			'Pembatalan_Jadwal_Dokter'		=> $base->getlang('Cuti Dokter'),
			'Dokter'						=> $base->getlang('Dokter'),
			'POLIKLINIK'					=> $base->getlang('POLIKLINIK'),
			'RUANG'							=> $base->getlang('RUANG'),
			'List_Pembatalan_Jadwal_Dokter'	=> $base->getlang('List Cuti Dokter'),
			'No'							=> $base->getlang('No'),
			'Tanggal_mulai'					=> $base->getlang('Tanggal Mulai'),
			'Tanggal_Akhir'					=> $base->getlang('Tanggal Akhir'),
			'Jam_Mulai'						=> $base->getlang('Jam Mulai'),
			'Jam_akhir'						=> $base->getlang('Jam Akhir'),
			'Perioda_Tanggal'				=> $base->getlang('Perioda Tanggal'),
			'Perioda_Jam'					=> $base->getlang('Perioda Jam'),
			'ALASAN_CUTI'					=> $base->getlang('Alasan Cuti'),
			'Sampai'						=> $base->getlang('Sampai'),
			'Simpan Pembatalan'				=> $base->getlang('Simpan Cuti'),
			'Batal'							=> $base->getlang('Batal'),
			'NAMA'							=> $name_formal[0],
			'R'								=> $dept_location[0],
			'SENIN'							=> $onClick[1] != '' ? $onClick[1] : '-',
			'SELASA'						=> $onClick[2] != '' ? $onClick[2] : '-',
			'RABU'							=> $onClick[3] != '' ? $onClick[3] : '-',
			'KAMIS'							=> $onClick[4] != '' ? $onClick[4] : '-',
			'JUMAT'							=> $onClick[5] != '' ? $onClick[5] : '-',
			'SABTU'							=> $onClick[6] != '' ? $onClick[6] : '-',
			'BGC'							=> '#ADC2B3',
			'VNAMA_DOKTER'					=> $this->_get_doctor_name($base, @intval($pid)),
			'JAM_AKHIR'						=> $base->getlang('Sampai'),
        	'DAYS'   						=> $dp->get_combo_option_date($d),
			'MONTHS' 						=> $dp->get_combo_option_month_long($m),
			'YEARS'  						=> $dp->get_combo_option_year($y, date('Y') - 5, date('Y') + 1),
			'DAYS2'  						=> $dp->get_combo_option_date($d2),
			'MONTHS2'						=> $dp->get_combo_option_month_long($m2),
			'YEARS2' 						=> $dp->get_combo_option_year($y2, date('Y') - 5, date('Y') + 1),
			'OPT_HOUR'						=> $dp->get_combo_option_hour($hour_start),
			'OPT_HOUR_E'						=> $dp->get_combo_option_hour($hour_end),
			'OPT_MINUTE_S'					=> $dp->get_combo_option_minute($minute_start),
    		'OPT_MINUTE_E'					=> $dp->get_combo_option_minute($minute_end),
			'SID'							=> MYSID,
			'VALASAN_CUTI' => $alasan_cuti,
		));

	  	$this->tpl = $tpl;
	} /*}}}*/

	function sub_doctor_unschedule_add($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_unschedule_add.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$pid = @intval($this->get_var('pid'));
		$pid_change = @intval($this->get_var('pid_change'));

		// Set tanggal
		$d = $this->get_var('d', date('d'));
		$m = $this->get_var('m', date('m'));
		$y = $this->get_var('y', date('Y'));
		$d2 = $this->get_var('d2', date('d'));
		$m2 = $this->get_var('m2', date('m'));
		$y2 = $this->get_var('y2', date('Y'));

		$sqj = "SELECT a.weekday, a.start_hour || ' - ' || a.end_hour AS poe, a.dsid, b.name_formal, b.dept_location
				FROM doctor_schedule a
				LEFT JOIN department b ON a.did = b.did
				WHERE a.pid = $pid
				ORDER BY weekday";
		$rj = $base->dbQuery($sqj);

		if (!$rj->EOF)
		{
			$onClick = array();
			while (!$rj->EOF)
			{
				$name_formal[0] = $rj->fields['name_formal'];
				$dept_location[0] = $rj->fields['dept_location'];

				if ($curr_wd != $rj->fields['weekday'])
				{
					$curr_wd = $rj->fields['weekday'];
					$onClick[$rj->fields['weekday']] = $rj->fields['poe'];
				}
				else
					$onClick[$rj->fields['weekday']] .= '<br>'.$rj->fields['poe'];

				$rj->MoveNext();
			}
		}

		$str = "".$base->getLang('Anda Belum memilih dokter')."..";
		if ($pid != '') $str = "".$base->getLang('Tidak Ada Cuti')."";

		$sql = "SELECT a.nama, a.pid FROM list_dokter a WHERE is_discharged = 'f' ORDER BY LOWER(a.nama)";
		$rs2 = $base->dbQuery($sql);
		$rs3 = $base->dbQuery($sql);

		$onclick = " onChange=\"window.location.replace('?mod=doctor_unschedule&pid='+pid.options[pid.selectedIndex].value+'&".MYSID."');\"";
		$onclick = "";
		$alldoctor = $rs2->GetMenu2('pid', $pid, true, 0, 0, "$onclick");

		// BEGIN HAEKAL : 16 Nobember 2007
		#$doctor_berubah = $rs3->getMenu2('pid_change',$this->get_var('pid_change'),true,0,0,"class=\"textbox\" style=\"width:200\" onChange=\"window.location.replace('?mod=doctor_unschedule&pid_change=' + this.value + '&".MYSID."');\"");
		$doctor_berubah = $rs3->getMenu2('pid_change', $pid_change, true, 0, 0, "");

		$sqshce = "SELECT b.name_real || ' [' || (CASE WHEN a.weekday = 0 THEN 'Sunday'
							WHEN a.weekday = 1 THEN 'Monday'
	                        WHEN a.weekday = 2 THEN 'Tuesday'
	                        WHEN a.weekday = 3 THEN 'Wednesday'
	                        WHEN a.weekday = 4 THEN 'Thursday'
	                        WHEN a.weekday = 5 THEN 'Friday'
	                        ELSE 'Saturday'
	                        END) || ' : ' || a.start_hour || '-' || a.end_hour || ']',
                    	a.dsid
                    FROM doctor_schedule a
                    JOIN person b ON b.pid = a.pid
                    WHERE a.pid = ".@intval($pid_change);
		$sche = $base->dbQuery($sqshce);
		$docsche = $sche->getMenu2('dsid_change', '', true, 0, 0, "");
		// END HAEKAL : 16 Nobember 2007

		$tpl->assign(array(
			'TITLE'							=> '',
			'NAMA_DOKTER'					=> $base->getlang('Nama Dokter'),
			'DOKTER_PENGGANTI'				=> $base->getlang('Dokter Pengganti'),
			'SELDOC'						=> $alldoctor,
			'SELDOCGANTI'					=> $doctor_berubah,
			'SELSCHE'						=> $docsche,
			'ERRORMSG'						=> $this->page_msg,
			'VPID'							=> $this->get_var('pid'),
			'Pembatalan_Jadwal_Dokter'		=> $base->getlang('Cuti Dokter'),
			'Dokter'						=> $base->getlang('Dokter'),
			'POLIKLINIK'					=> $base->getlang('POLIKLINIK'),
			'RUANG'							=> $base->getlang('RUANG'),
			'List_Pembatalan_Jadwal_Dokter'	=> $base->getlang('List Cuti Dokter'),
			'No'							=> $base->getlang('No'),
			'Tanggal_mulai'					=> $base->getlang('Tanggal Mulai'),
			'Tanggal_Akhir'					=> $base->getlang('Tanggal Akhir'),
			'Jam_Mulai'						=> $base->getlang('Jam Mulai'),
			'Jam_akhir'						=> $base->getlang('Jam Akhir'),
			'Perioda_Tanggal'				=> $base->getlang('Perioda Tanggal'),
			'Perioda_Jam'					=> $base->getlang('Perioda Jam'),
			'ALASAN_CUTI'					=> $base->getlang('Alasan Cuti'),
			'Sampai'						=> $base->getlang('Sampai'),
			'Simpan Pembatalan'				=> $base->getlang('Simpan Cuti'),
			'Batal'							=> $base->getlang('Batal'),
			'NAMA'							=> $name_formal[0],
			'R'								=> $dept_location[0],
			'SENIN'							=> $onClick[1] != '' ? $onClick[1] : '-',
			'SELASA'						=> $onClick[2] != '' ? $onClick[2] : '-',
			'RABU'							=> $onClick[3] != '' ? $onClick[3] : '-',
			'KAMIS'							=> $onClick[4] != '' ? $onClick[4] : '-',
			'JUMAT'							=> $onClick[5] != '' ? $onClick[5] : '-',
			'SABTU'							=> $onClick[6] != '' ? $onClick[6] : '-',
			'BGC'							=> '#ADC2B3',
			'VNAMA_DOKTER'					=> $this->_get_doctor_name($base, @intval($pid)),
			'JAM_AKHIR'						=> $base->getlang('Sampai'),
        	'DAYS'   						=> $dp->get_combo_option_date($d),
			'MONTHS' 						=> $dp->get_combo_option_month_long($m),
			'YEARS'  						=> $dp->get_combo_option_year($y, date('Y') - 5, date('Y') + 1),
			'DAYS2'  						=> $dp->get_combo_option_date($d2),
			'MONTHS2'						=> $dp->get_combo_option_month_long($m2),
			'YEARS2' 						=> $dp->get_combo_option_year($y2, date('Y') - 5, date('Y') + 1),
			'OPT_HOUR'						=> $dp->get_combo_option_hour(),
			'OPT_HOUR_E'						=> $dp->get_combo_option_hour(23),
			'OPT_MINUTE_S'					=> $dp->get_combo_option_minute(01),
    		'OPT_MINUTE_E'					=> $dp->get_combo_option_minute(59),
			'SID'							=> MYSID
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_doctor_unschedule_act($base)//*{{{*//
	{
		// insert table doctor_unschedule
		$this->page_msg='';
		$pid = @intval($this->get_var('pid'));
		$pid_change = @intval($this->get_var('pid_change'));
		$dsid_change = @intval($this->get_var('dsid_change'));
		$alasan_cuti = $this->get_var('alasan_cuti');
		
		$mulai =mktime($this->get_var('hour_start'),$this->get_var('minute_start'),'00',$this->get_var('m'),$this->get_var('d'),$this->get_var('y'));
		$mulai_stamp = date('Y-m-d H:i:s',$mulai);
		
		$akhir =mktime($this->get_var('hour_end'),$this->get_var('minute_end'),'59',$this->get_var('m2'),$this->get_var('d2'),$this->get_var('y2'));
		$akhir_stamp = date('Y-m-d H:i:s',$akhir);
		
		//mktime(date('G'),0,0,$month,$day,$year);
		$record =array();
		$record['mulai']= $mulai_stamp;
		$record['akhir']= $akhir_stamp;
		$record['pid']= $pid;
		$record['pid_change']= $pid_change;
		$record['dsid_change']= $dsid_change;
		$record['alasan_cuti']= $alasan_cuti;
		$record['modify_id']= $_SESSION['userdata']->pid;
		$record['create_id']= $_SESSION['userdata']->pid;
		$record['modify_time']= 'now()';
		$record['create_time']= 'now()';

		$sql = "SELECT COUNT(peid) FROM perjanjian WHERE doctor_id = $pid AND tgl_janji BETWEEN '$mulai_stamp' AND '$akhir_stamp'";
		$cek_janji = $base->dbGetOne($sql);

		if ($cek_janji > 0)
		{
			die('<script language="javascript">
				alert(\'Cuti tidak bisa diproses, sudah ada pasien perjanjian diperiode cuti !!!\')
					window.location.replace(\'?mod=doctor_unschedule_cmd&cmd=doctor_unschedule_add&'.MYSID.'\');
				</script>');
		}

		$sql = "SELECT COUNT(regpid) FROM regpatient WHERE doctor_id = $pid AND reg_date BETWEEN '$mulai_stamp' AND '$akhir_stamp'";
		$cek_regis = $base->dbGetOne($sql);

		if ($cek_regis > 0)
		{
			die('<script language="javascript">
				alert(\'Cuti tidak bisa diproses, sudah ada pasien registrasi diperiode cuti !!!\')
					window.location.replace(\'?mod=doctor_unschedule_cmd&cmd=doctor_unschedule_add&'.MYSID.'\');
				</script>');
		}
		
		//die($mulai.'-'.$akhir);
		if($this->get_var('act') == 'add')
		{
			$sql= "select * from doctor_unschedule where duid = -1 ";
			$rs = $base->dbquery($sql);
			$sql_add  = $base->db->getInsertSql($rs,$record);			
			$rs = $base->dbquery($sql_add);
		}

		$aksi = $this->get_var('aksi');
		$did = $this->get_var('did');
		$y = $this->get_var('y');
		$m = $this->get_var('m');
		$d = $this->get_var('d');

		// SYNC MOBILE V3
		$duid 		= $base->dbGetOne("SELECT CURRVAL('doctor_unschedule_duid_seq')");
		$sql 		= "SELECT a.* FROM doctor_unschedule a WHERE a.duid = {$duid}";
		$data_db 		= $base->dbquery($sql);

		$config = $this->set_config_api_upload($base);
  	$rsid = $config['rsid_v2'];
  	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;
		$data['cuti_id']	= $duid;
		$data['pid']		= $data_db->fields['pid'];
		$data['did_pengganti']	= $data_db->fields['pid_change'];
		$data['start_date']	= $data_db->fields['mulai'];
		$data['end_date']	= $data_db->fields['akhir'];
		$data['rsid']		= $rsid;

		$arr[] = $data;
		$arr_data['data'] = $arr;
		$json_data = json_encode($arr_data);
		$result_push = $this->sub_PushApi($base, '/push/hospital_cuti_dokter', 'add', $json_data);
		$value = json_decode($result_push, true);
		// SYNC MOBILE V3
		
		if (!$rs)
		{
			$this->page_msg = "Kesalahan Insert data ! ($sql || $sql_add ||".$this->get_var('act')." ||".$this->get_var('submit').")";
			if($aksi=='jadwal') die('<script language="javascript">window.location.replace(\'?mod=doctor_schedule_list_today_kel&did='.$did.'&currYear='.$y.'&currMonth='.$m.'&currDay='.$d.'&'.MYSID.'\');</script>');
			else die('<script language="javascript">window.location.replace(\'?mod=doctor_unschedule_cmd&cmd=doctor_unschedule_add&'.MYSID.'\');</script>');
			return;
		}else{
			if($aksi=='jadwal') die('<script language="javascript">window.location.replace(\'?mod=doctor_schedule_list_today_kel&did='.$did.'&currYear='.$y.'&currMonth='.$m.'&currDay='.$d.'&'.MYSID.'\');</script>');
			else die('<script language="javascript">window.location.replace(\'?mod=doctor_unschedule&'.MYSID.'\');</script>');
		}
		
	}//*}}}*//

	function sub_doctor_unschedule_del($base)
	{
		$duid = @intval($this->get_var('duid'));
		$aksi = $this->get_var('aksi');
		$did = $this->get_var('did');
		$y = $this->get_var('currYear');
		$m = $this->get_var('currMonth');
		$d = $this->get_var('currDay');

		//B: teramobilev3
		$url		= "/push/delCutiDokter";
		$json_data 	= array(
			'cuti_id'   => $duid
		);
		
		$modRequest	= $this->mobileRequest($url, $json_data, false);
		//E: teramobilev3
		
		$sql = "DELETE FROM doctor_unschedule WHERE duid='$duid'";
		$base->dbquery($sql);
		if($aksi=='jadwal') 
			die('<script language="javascript">
					window.location.replace(\'?mod=doctor_schedule_list_today_kel&did='.$did.'&currYear='.$y.'&currMonth='.$m.'&currDay='.$d.'&'.MYSID.'\');
				</script>');
		$this->sub_doctor_unschedule($base);
	}
}
?>
