<?php
/**
 * @author Sarkodan  developer7@gmail.com
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class laporan_rm extends rekam_medis
{
	var $tpl = "";
	var $modname = "Laporan RM";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function laporan_rm(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Merge RM: base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Merge RM: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Merge RM: no submenu '$submenu' function");
		return $this;
	} /*}}}*/

	function sub_laporan_peminjaman($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('rekam_medis_lap_pinjam_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('rekam_medis_lap_pinjam.html');
		}	
		$tpl->defineDynamicBlock('row');
		$dt = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$norm	= $this->get_var('norm','');
		$nama	= $this->get_var('nama','');
		
		$sqladd = '';
		if($norm!='') $sqladd = " AND b.pid = $norm";
		if($nama!='') $sqladd .= " AND ( ((SELECT lower(a.name_real) FROM person a WHERE a.pid = b.pid LIMIT 1) like ('%".strtolower($nama)."%')) OR
										 ((SELECT lower(g.name_real) FROM person g WHERE b.petugas_pinjam = g.pid LIMIT 1) like ('%".strtolower($nama)."%')) OR
										 ((SELECT lower(h.name_real) FROM person h WHERE b.petugas_kembali = h.pid LIMIT 1) like ('%".strtolower($nama)."%'))   )";
		
		$sql = "SELECT 	b.keterangan, b.tgl_kembali, b.tgl_pinjam, b.pid,b.other,
						(SELECT a.name_real FROM person a WHERE a.pid = b.pid LIMIT 1) as nama_pasien,
						(SELECT d.name_short FROM department d WHERE b.did = d.did LIMIT 1) as dept,
						(SELECT e.name_real FROM person e WHERE b.pid_dok = e.pid LIMIT 1) as dokter,
						(SELECT f.name_real FROM person f WHERE b.pid_nurse = f.pid LIMIT 1) as nurse,
						(SELECT g.name_real FROM person g WHERE b.petugas_pinjam = g.pid LIMIT 1) as petugas_pinjam,
						(SELECT h.name_real FROM person h WHERE b.petugas_kembali = h.pid LIMIT 1) as petugas_kembali
				FROM pinjam_status b
				WHERE ((date(b.tgl_kembali) between date('$start') and date('$end')) 
					OR (date(b.tgl_pinjam) between date('$start') and date('$end'))) 
					$sqladd";
					//echo "<pre>$sql</pre>";
		$rss		= $base->db->Execute($sql);
		$count_row	= $rss->RecordCount();

		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=laporan_peminjaman&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while (!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'VNO'     	=> $no,
				'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'    	=> $rs->fields['nama_pasien'],
				'VKET'    	=> $rs->fields['keterangan'],
				'VUNIT' 	=> ($rs->fields['dept']!='')? $rs->fields['dept'] : $rs->fields['other'],
				'VDOKTER' 	=> $rs->fields['dokter'],
				'VPERAWAT' 	=> $rs->fields['nurse'],
				'VDOKTER' 	=> $rs->fields['dokter'],
				'VPTGS_P' 	=> $rs->fields['petugas_pinjam'],
				'VPTGS_K' 	=> $rs->fields['petugas_kembali'],
				// 'VTGL_P' 	=> $dt->isodate2string($rs->fields['tgl_pinjam']),
				// 'VTGL_K' 	=> $dt->isodate2string($rs->fields['tgl_kembali']),
				'VTGL_P' 	=> $dt->dbtstamp2stringlong($rs->fields['tgl_pinjam']),
				'VTGL_K' 	=> $dt->dbtstamp2stringlong($rs->fields['tgl_kembali']),
				
				'NAMA'    => "<a href='?mod=nurse_detail&pid={$rs->fields['pid']}'>{$rs->fields['name_real']} {$rs->fields['name_marga']} {$rs->fields['ir_code']}</a>",
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
				'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
				'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
				'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
				'MOBILE'  => '&nbsp;' . $rs->fields['mobile_nr'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
		}
		$save_to_excel = '<input type="button" class="btn btn-default" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekam_medis_lap_nh&cmd=laporan_peminjaman&tgl1='.$start.'&tgl2='.$end.'&nama='.$nama.'&norm='.$norm.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
		'JUDUL'		=> $base->getlang('Laporan Peminjaman Rekam Medis'),
		'EXCEL'		=> $save_to_excel,
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'Periode'	=> $base->getlang('Tanggal Pinjam/ Kembali'),
		'NORM'		=> $base->getlang('No. RM'),
		'NAMA'		=> $base->getlang('Nama Pasien/ Petugas'),
		'VNORM'		=> $norm,
		'VNAMA'		=> $nama,
		'Tampil'	=> $base->getlang('Tampil'),
		'No'		=> $base->getlang('No'),
      	'No.RM'		=> $base->getlang('No.RM'),
        'Nama_Pasien'		=> $base->getlang('Nama Pasien'),
	    'Tanggal_Pinjam'	=> $base->getlang('Tanggal Pinjam'),
      	'Petugas_Pinjam'	=> $base->getlang('Petugas Pinjam'),
      	'Tanggal_Kembali'	=> $base->getlang('Tanggal Kembali'),
      	'Petugas_Kembali'	=> $base->getlang('Petugas Kembali'),
      	'Peminjam'	=> $base->getlang('Peminjam'),
      	'Keterangan'=> $base->getlang('Keterangan'),
   		'Unit'		=> $base->getlang('Unit'),
		'Dokter'	=> $base->getlang('Dokter'),
		'Perawat'	=> $base->getlang('Perawat'),
		));	
		$this->tpl = $tpl;
	}

	function sub_history_edit_pasien($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('history_edit_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$norm = $this->get_var('norm');
		$namap = $this->get_var('namap');

		$tpl->assign(array(
			'Vtgl1' => $tgl1,
			'Vtgl2' => $tgl2,
			'vnorm'=> $norm,
			'vnamap'=> $namap,
		));


		$sql_add = "";
		if($norm!='')
		{
			$pida = str_replace(array('-','-','-'),array('','',''),$norm);
			$sql_add .= " AND pid = '".$pida."'";
		}

		if($namap!='')
		{
			$sql_add .= " AND lower(name_real) like lower('%".$namap."%')";
		}

		$sql = "SELECT * FROM person_edit_history WHERE date(time_edit) between '$tgl1' and '$tgl2' {$sql_add} order by date(time_edit)";
		$rs  = $base->dbQuery($sql);

		if($rs->EOF)
		{

		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{


				$tpl->assignDynamic('row',array(
				'VNO' =>$no,
				'pid'=> $rs->fields['pid'],
				'time_edit'=> $rs->fields['time_edit'],
				'VRM'=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_REAL'=> $rs->fields['name_real'],
				'USER_EDIT'=> ($base->dbGetone("SELECT name_real FROM person where pid = '".$rs->fields['user_edit']."'")),
				'VTGL_EDIT'=> date('d F Y H:i:s',strtotime($rs->fields['time_edit'])),

				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->movenext();
			}
		}


		$this->tpl = $tpl;

	}/*}}}*/

	function sub_detail_edit_pasien($base)/*{{{*/
	{
		if($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('detail_edit_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row2');
		$pid = $this->get_var('pid');
		$time_edit = $this->get_var('time_edit');


		$sql = "SELECT * FROM person_edit_history WHERE time_edit = '".$time_edit."' AND pid = ".$pid." order by date(time_edit)";
		$rs  = $base->dbQuery($sql);

	
		if($rs->EOF)
		{

		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{

				$rs_real = $base->dbQuery("SELECT * FROM person WHERE pid = ".$pid);
				$no2 = 1;
				if($rs_real->EOF)
				{
					    $tpl->assign('row2','Data Person Asli Tidak Ditemukan');
				}
				else
				{
					while(!$rs_real->EOF)
					{

						$tpl->assignDynamic('row2',array(
						'VNO' =>$no2,
						'pid'=> $rs_real->fields['pid'],
						'VTTL'=> $rs_real->fields['birth_place'].','.$rs_real->fields['date_birth'],
						'VSEX'=> $rs_real->fields['sex']=='f'?'Female':'Male',
						'VRM'=> $this->get_medical_record_id($rs_real->fields['pid']),
						'VNAMA_REAL'=> $rs_real->fields['name_real'],
						'VNONAT'=> $rs_real->fields['nat_id_nr'],
						'VNAT'=> $rs_real->fields['citizenship'],
						'VADDRESS'=> $rs_real->fields['addr_str'],
						'VPROV'=> $rs_real->fields['addr_province'],
						'VTELP'=> $rs_real->fields['ph_nr1'],
						'VHP'=> $rs_real->fields['mobile_nr1'],
						'VNAME_ALT'=> $rs_real->fields['contact_person'],
						'VRELATION'=> $rs_real->fields['contact_relation'],
						'VADDR2'=> $rs_real->fields['contact_addr'],
						'VRELA2'=> $rs_real->fields['contact_mobile_nr'],
						'USER_EDIT'=> $rs->fields['create_id'] == '' ? '' : ($base->dbGetone("SELECT name_real FROM person where pid = '".$rs_real->fields['create_id']."'")),
						'VTGL_EDIT'=> date('d F Y H:i:s',strtotime($rs_real->fields['create_time'])),

						));
						$tpl->parseConcatDynamic('row2');
						$no2++;
						$rs_real->movenext();
					}
				}

				$tpl->assignDynamic('row',array(
				'VNO' =>$no,
				'pid'=> $rs->fields['pid'],
				'VTTL'=> $rs->fields['birth_place'].','.$rs->fields['date_birth'],
				'VSEX'=> $rs->fields['sex']=='f'?'Female':'Male',
				'VRM'=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_REAL'=> $rs->fields['name_real'],
				'VNONAT'=> $rs->fields['nat_id_nr'],
				'VNAT'=> $rs->fields['citizenship'],
				'VADDRESS'=> $rs->fields['addr_str'],
				'VPROV'=> $rs->fields['addr_province'],
				'VTELP'=> $rs->fields['ph_nr1'],
				'VHP'=> $rs->fields['mobile_nr1'],
				'VNAME_ALT'=> $rs_real->fields['contact_person'],
					'VRELATION'=> $rs_real->fields['contact_relation'],
					'VADDR2'=> $rs_real->fields['contact_addr'],
					'VRELA2'=> $rs_real->fields['contact_mobile_nr'],
				'USER_EDIT'=> ($base->dbGetone("SELECT name_real FROM person where pid = '".$rs->fields['user_edit']."'")),
				'VTGL_EDIT'=> date('d F Y H:i:s',strtotime($rs->fields['time_edit'])),

				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->movenext();
			}
		}


		$this->tpl = $tpl;

	}/*}}}*/


	function sub_laporan_merge_rm($base)
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
			$tpl = $base->_get_tpl('rekam_medis_lap_mergerm_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('rekam_medis_lap_mergerm.html');
		}	
		$tpl->defineDynamicBlock('row');
		$dt = new dateparse;
		
		$start	= $this->get_var('tgl1',date('d-m-Y'));
		$end	= $this->get_var('tgl2',date('d-m-Y'));
		$norm	= $this->get_var('norm','');
		$nama	= $this->get_var('nama','');
		
		$sqladd = '';
		if($norm!='') $sqladd = " AND a.merge_pid = $norm";
		if($nama!='') $sqladd .= " AND lower(a.name_real)LIKE lower(('%$nama%'))";
		
		$sql = "SELECT a.pid,a.name_real,a.merge_pid,date(a.modify_time) as tgl_merge
				FROM person a 
				WHERE a.merge_pid is not null 
					AND date(a.modify_time) between date('$start') and date('$end')
					--OR (date(b.tgl_pinjam) between date('$start') and date('$end'))) 
					$sqladd";
					//echo "<pre>$sql</pre>";
		$rss		= $base->db->Execute($sql);
		//$count_row	= $rss->RecordCount();

		$p  = new TeraNavbar($base);
		if ($is_excel == 1) 
        {
			$rs = $base->dbquery($sql);
		}
		else
		{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		if ($rs->EOF)
		{
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=laporan_peminjaman&tampil=1".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			if ($is_excel == 1) 
			{
				$tpl->assign('PREVNEXT',"");
			}
			else
			{
				$tpl->assign('PREVNEXT',$l);
			}
		
			$no = ($this->get_var('row') * $base->kcfg['maxnum']) + 1;
			while (!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'VNO'     		=> $no,
				'VNORM_aktif'	=> $this->get_medical_record_id($rs->fields['merge_pid']),
				'VNORM_NONAKTIF'	=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'    		=> $rs->fields['name_real'],
				'VTGL_MERGE' 	=> $dt->isodate2string($rs->fields['tgl_merge']),
				'VTGL_K' 	=> $dt->isodate2string($rs->fields['tgl_kembali']),
				
				'NAMA'    => "<a href='?mod=nurse_detail&pid={$rs->fields['pid']}'>{$rs->fields['name_real']} {$rs->fields['name_marga']} {$rs->fields['ir_code']}</a>",
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
				'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
				'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
				'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
				'MOBILE'  => '&nbsp;' . $rs->fields['mobile_nr'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
		}
		$save_to_excel = '<input type="button" class="btn btn-default" value = "sIMPAN KE Excel" onClick="window.location.replace(\'print_no_style.php?mod=rekam_medis_lap_nh&cmd=laporan_merge_rm&tgl1='.$start.'&tgl2='.$end.'&nama='.$nama.'&norm='.$norm.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		$tpl->assign(array(
		'JUDUL'		=> $base->getlang('Laporan Merge RM'),
		'EXCEL'		=> $save_to_excel,
		'tgl1' 		=> $start,
		'tgl2' 		=> $end,
		'Periode'	=> $base->getlang('Tanggal Merge'),
		'No.RM_aktif'		=> $base->getlang('No. RM Aktif'),
		'No.RM_nonaktif'		=> $base->getlang('No. RM Non Aktif'),
		'NAMA'		=> $base->getlang('Nama Pasien'),
		'VNORM'		=> $norm,
		'VNAMA'		=> $nama,
		'Tampil'	=> $base->getlang('Tampil'),
		'No'		=> $base->getlang('No'),
      	'No.RM'		=> $base->getlang('No.RM Aktif'),
        'Nama_Pasien'		=> $base->getlang('Nama Pasien'),
	    'TGL_MERGE'	=> $base->getlang('Tanggal Merge'),
      	
		));	
		$this->tpl = $tpl;
	}
	
}
?>
