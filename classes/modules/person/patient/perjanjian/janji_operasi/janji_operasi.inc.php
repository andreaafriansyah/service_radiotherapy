<?php
/**
 * @author cyo
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class janji_operasi extends patient
{
	function janji_operasi(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("janji_operasi: base class not loaded");
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("janji_operasi: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
			$func = "sub_$submenu";
			$this->$func($base);
		}else{
			$this->sub_data_janji_operasi($base);
		}
		return $this;
	} /*}}}*/

	function sub_data_janji_operasi($base)
	{
		//$base->db->debug=true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=search_janji_operasi.xls');
			$tpl = $base->_get_tpl('data_janji_operasi_xls.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}else if ($is_excel == 2) 
		{
			$tpl = $base->_get_tpl('data_janji_operasi_print.html');
		}
		else
		{
			$tpl = $base->_get_tpl('data_janji_operasi.html');
			// if($this->get_var('cp')) {
              	// $tpl = $base->_get_tpl('data_janji_operasi_new.html');
            // } else {
				// $tpl = $base->_get_tpl('data_janji_operasi.html');
            // }
		}
		$tpl->defineDynamicBlock(array('row','rowlegend'));
		$d = new dateparse;
		
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$norm = $this->get_var('norm');
		$nama = $this->get_var('nama');
		$statusreg = $this->get_var('st');
		$doctor_id = $this->get_var('doctor_id');
		$stat_id =$this->get_var('stat_id');
		$orrid = $this->get_var('orrid');
		$from_ok = $this->get_var('cp');
		$mod = $this->get_var('mod');
		$from = $this->get_var('from');
		$kode_booking = $this->get_var('kode_booking','','txt');
		$no_kartu = $this->get_var('no_kartu','','txt');
		$is_just_jkn = $this->get_var('is_just_jkn', 'f');
		
		$rs_room =$base->dbquery("SELECT room_name,orrid FROM or_room");
		$sqlstar= "SELECT 'All',0 as stdid UNION ALL
		           SELECT 'Sudah registrasi',1 as stdid UNION ALL
				   SELECT 'Belum registrasi',2 as stdid 
		          ";
	    $rs_stat=$base->dbquery($sqlstar);
		$sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
		$rs_dok	 = $base->dbquery($sql_dok);
		$cbdokter = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
		$cbroom = $rs_room->getMenu2('orrid',$orrid,true,false,0,'class="textbox"');
		
		//excel
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link_excel = "print2.php?mod=janji_operasi_nh&cmd=data_janji_operasi";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?mod=janji_operasi_nh&cmd=data_janji_operasi";
	  	}
		
		$add_linkx = "";
	  	foreach($arr as $k => $v)
	  	{
			if(($k=='mod')||($k=='cmd')){ }else{ $add_linkx .= "&".$k."=".$v; }
	  	}
		
		$link_print = "print.php?is_excel=2&mod=janji_operasi_nh&cmd=data_janji_operasi".$add_linkx;
	  	$link_excel .= $add_linkx.'&is_excel=1';
		//untuk legend
		$sqll = "SELECT * FROM or_room ORDER BY room_name";
		$rsl = $base->dbquery($sqll);
		
		while (!$rsl->EOF)
		{
			$tpl->AssignDynamic('rowlegend', array(
				'LROK'		=> $rsl->fields['room_name'],
				'LWARNA'	=> $rsl->fields['warna'],
			));
			$tpl->parseConcatDynamic('rowlegend');
			$rsl->moveNext();
		}
		
		$disp_add = ($from_ok =='yes') ? '' : "display:none;";
		
		$tpl->assign(array(
			'tgl1' 		=> $tgl1,
			'tgl2' 		=> $tgl2,
			'DOCTOR' 	=> $cbdokter,
			'NORM'		=> $norm,
			'NAMA'		=> $nama,
			'SID'		=> MYSID,
			'urlprint'  => $link_print,
			'urlexcel'	=> $link_excel,
			'CMBSTAT'		=> $rs_stat->getMenu2('stat_id',$stat_id,false,false,0,'class="textbox"'),
			'CBROOM'		=>$cbroom,
			'DISP_ADD'		=>$disp_add,
			'mod'		=>$mod,
			'from_ok'		=>$from_ok,
			'VFROM'		=>$from,
			'VDISP_KASIR'	=> $from == 'kasir' ? 'style="display: none;"' : '',
			'KODE_BOOKING'	=> $kode_booking,
			'NO_KARTU'	=> $no_kartu,
			'CHK_JKN'	=> $is_just_jkn == 't' ? 'checked' : '',
		));
		$pid = trim(str_replace("-","",$norm));
		
		$addsql	= "";
		if($doctor_id!='') $addsql = " AND a.dr_operator = $doctor_id ";
		if($pid!='') $addsql .= " AND a.pid = $pid ";
		if($nama!='') $addsql .= " AND LOWER(a.name_real) LIKE '%".strtolower($nama)."%' ";
		if($orrid!='')$addsql .="AND a.orrid='".$orrid."'";
		if($stat_id==2) {
			$addsqlstat="AND x.no_reg is null";
		} elseif($stat_id==1) {
		  $addsqlstat="AND x.no_reg is not null";
		} else {
		   $addsqlstat="";
		}

		if($kode_booking != ''){
			$addsql .= " AND a.kode_booking = '".trim($kode_booking)."' ";
		}

		if($no_kartu != ''){
			$addsql .= " AND a.no_kartu_bpjs = '".trim($no_kartu)."' ";
		}

		if($is_just_jkn == 't'){
			$addsql .= " AND a.is_bpjs IS TRUE ";
		}

		$sql = "SELECT a.poid, a.pid, a.name_real, a.tgl_operasi, a.jam_operasi, a.estimasi_waktu,a.rrid,a.ifirm_id, a.regpid, 
					   (SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator,a.birth_place,a.date_birth,a.alamat,
                       a.sex,a.ph_nr,a.mobile_phone,a.workplace,
					   a.orrid, r.room_name, a.oaid, s.oa_name, a.otdkid, t.tdkname, a.dr_operator, 
					   a.wkt_mulai, a.wkt_selesai, a.diagnosa, a.sex, a.date_birth,a.catatan, 
					   ((extract(year FROM now())-extract(year from a.date_birth))) AS yeah,
					   (SELECT name_real FROM person WHERE pid = a.rrid) as rrnya,
					   (CASE WHEN a.is_bpjs IS TRUE THEN 'BPJS KESEHATAN' ELSE (SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = a.ifirm_id) END) as jaminannya, r.warna
					   ,a.catatan,x.no_reg,x.current_dept_nr,CASE WHEN a.modify_id is not null THEN get_name(a.modify_id) ELSE get_name(a.create_id) END AS user,
					   z.ooid, a.is_bpjs, a.kode_booking, a.no_kartu_bpjs, poj.status_kirim, poj.status_time, get_name(poj.status_by) as status_by
				FROM perjanjian_operasi a 
				LEFT JOIN regpatient x on a.regpid=x.regpid
				INNER JOIN or_room r ON (a.orrid=r.orrid)
				LEFT JOIN or_tindakan t ON (a.otdkid=t.otdkid) 
				INNER JOIN or_anastesi s ON (a.oaid=s.oaid)
				LEFT JOIN or_order z ON (z.regpid= a.regpid)
				LEFT JOIN perjanjian_operasi_jkn poj ON (a.poid = poj.poid)
				LEFT JOIN or_order_tdk otdk ON (otdk.ooid=z.ooid)
				WHERE date(a.tgl_operasi) BETWEEN date('$tgl1') AND date('$tgl2') {$addsql}{$addsqlstat}
				  AND otdk.ooid is null
				ORDER BY a.wkt_mulai,a.orrid";
	//	if($_SESSION['userdata']->pid==1) $this->myprint_r($sql);
		$rss		= $base->db->Execute($sql);
		
		$count_row	= $base->dbGetOne("SELECT count(*) FROM ($sql) A");//$rss->RecordCount();
	  	$p = new TeraNavbar($base);
		if ($is_excel != '') { 
        	$rs = $base->dbquery($sql);
		} else {
			$maxnum = $base->kcfg['maxnum'];
			$rs = $p->Execute($sql,$maxnum,$maxnum);
		}
		
		if ($rs->EOF) {
			$tpl->assign(array(
            'row' 		=> '<tr><td colspan="19">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>',
            'PREVNEXT'  => '',
            ));
		} else {
			$link = "&mod=janji_operasi&cmd=data_janji_operasi";
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v)
			{
				if(($k!='mod')||($k!='cmd')) $link .= "&".$k."=".$v;
			}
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
			
			$skarang = date('Y-m-d');
			$no = 1+$arr['row']*$maxnum;
			
			while (!$rs->EOF)
			{
				$list_poid[] = $rs->fields['poid'];
				$rs->moveNext();
			}

			if(is_array($list_poid)){
				$rs_tdk = $base->dbQuery("SELECT a.poid, b.tdkname 
											FROM perjanjian_or_order_rencana_tdk a
											JOIN or_tindakan b ON (a.otdkid = b.otdkid)
										WHERE a.poid IN (".implode(",", $list_poid).") ");
				while (!$rs_tdk->EOF) {
					$tdkname[$rs_tdk->fields['poid']] .= (($tdkname[$rs_tdk->fields['poid']]) ? "<br>" : '')."- ".$rs_tdk->fields['tdkname'];

					$rs_tdk->moveNext();
				}
			}

			$rs->moveFirst();

			while (!$rs->EOF)
			{
				// edit
				$url_edit = "?mod=janji_operasi&cmd=tambah_janji_ok&id=".$rs->fields['poid']."&act=2";
				$edithref = '<a href="'.$url_edit.'" title="edit"><img src="images/edit.gif" /></a>';
				
				// delete  
				$url_delete = "?mod=janji_operasi_nh&cmd=delete_perjanjian&id=".$rs->fields['poid']."&act=3";
				$hapushref = '<a href="'.$url_delete.'" onclick="NewWindow(this.href,\'delete_janji_ok\',\'1000\',\'350\',\'yes\');return false;" title="delete"><img src="images/mark1.gif" /></a>';
				
				if($from_ok=='yes'){
				     $vfungsi = $hapushref;
					 if($rs->fields['regpid']!='')
					 {
					  $fungsibaru='<a href="?mod=patient_ops&cmd=select_diagnosa&page=operasi&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&ooid='.$rs->fields['ooid'].'">
                                   <img border="0" title="Input Tindakan Operasi" src="images/icon/note.gif">
                                   </a>';
					  
					 }
					else
					{
					  $fungsibaru="";
					}
					 
					$print_tracer = "";
					// $vfungsi = $edithref.'&nbsp;'.$hapushref;
				}
				else{
					$vfungsi = $edithref.'&nbsp;'.$hapushref;
					
					// $do_tracer = "NewWindow(\"printnew.php?mod=print_tracer_aini&poid=".$rs->fields['poid']."&dari_perjnajian=yes&".MYSID."\", \"print_tracer\", 850, 500, \"yes\");";
					$do_tracer = "NewWindow(\"?mod=janji_operasi_nh&cmd=print_label_perjanjian&poid=".$rs->fields['poid']."&".MYSID."\", \"print_tracer\", 850, 500, \"yes\");";
					$print_tracer = "<img border='0' alt='Print Salinan Resep' title='Cetak Dokumen Tracer' src='images/icon/printButton.png' onClick='$do_tracer' style='cursor:pointer;' />";
				}
				
				//kalo sudah didaftarkan
				if($rs->fields['regpid']!=''){
					$vfungsi = '';
					//$vfungsi = $edithref.'&nbsp;'.$hapushref;
				}
                
                $tgl = $rs->fields['date_birth'];
				$hariday  = $this->date_part_day($tgl);
				$bln = $this->date_part_month($tgl);
				$thn = $this->date_part_year($tgl);
				
				//link daftar hanya pas hari H operasi dan bukan excel
				if(($skarang == $rs->fields['tgl_operasi'])&&($is_excel == '')){
					//$did = $base->dbGetOne(" SELECT a.did FROM department a, configs_rs c WHERE c.data=a.dept_code AND confname='dept_code_from_ok' ");
					//$urldaftar = "?mod=patient_select_admit&tipe=1&pid=".$rs->fields['pid']."&did=$did&doctor_id=".$rs->fields['dr_operator']."&poid=".$rs->fields['poid']."&ifirm_id=".$rs->fields['ifirm_id']."&dok_id=".$rs->fields['rrid'];
					
                    if($rs->fields['pid']!=0)
                    {
						// $urldaftar ="?mod=patient_ops_select_diagnosa&pid=".$rs->fields['pid']."&page=identity&poid=".$rs->fields['poid']."&poid=".$rs->fields['poid']."&is_janji=f&".MYSID;
                        
						//cek registrasi
						//if($_SESSION['userdata']->pid==1) {
						 $cek_reg = $base->dbGetOne("SELECT count(regpid) as jml_reg FROM regpatient a, person b WHERE a.pid=b.pid AND a.pid=".$rs->fields['pid']." AND is_discharged='f' AND discharge_date is null");
						 $cek_regx= $cek_reg;
						//} else {
							$cek_reg = 0; //CEK REGISTRASI OK
							
						//}
						if(intval($cek_reg) > 0) {						
							$onClick = "cari_registrasi(".$rs->fields['pid'].",".$rs->fields['poid'].");";
						} else {						
							if($rs->fields['no_reg']!='') {
								$urldaftar ="?mod=patient_ops_select_diagnosa&pid=".$rs->fields['pid']."&page=identity&is_janji=f&".MYSID;
							} else {
								$urldaftar ="?mod=patient_ops_select_diagnosa&pid=".$rs->fields['pid']."&page=identity&poid=".$rs->fields['poid']."&is_janji=f&".MYSID;
							}			
							$onClick = "window.location.replace('$urldaftar');";
						}
					} else {					
                        $urldaftar ="?mod=person_add&pid=".$rs->fields['pid']."&name_real=".$rs->fields['name_real']."&birth_place=".$rs->fields['birth_place']."&bdate=".$hariday."&bmonth=".$bln."&byear=".$thn."&addr_str1=".$rs->fields['alamat']."&".MYSID;
                        $urldaftar.="&sex=".$rs->fields['sex']."&ph_nr=".$rs->fields['ph_nr']."&mobile_nr=".$rs->fields['mobile_phone']."&workplace=".$rs->fields['workplace']."&poid=".$rs->fields['poid']."";
						$onClick = "window.location.replace('$urldaftar');";
					}
					$namapas = '<a href="#" onClick="'.$onClick.'" title="daftar baru">'.$rs->fields['name_real'].'</a>';
				} else {
					$namapas = $rs->fields['name_real'];
				}
				
				if($rs->fields['regpid']!=''){
					$sj="SELECT a.*,b.room_location,b.room_nr FROM vregpatient a LEFT JOIN hotel_room b ON b.hrid=a.hrid  WHERE a.regpid='".$rs->fields['regpid']."'";
					$rj=$base->dbquery($sj);				
					$kelas=$rj->fields['class_name'];
					$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed=$rj->fields['bed_prefix'];	
					if($rs->fields['current_dept_nr']==26) { 
						$vroom='One Day Care (ODC)';
					} else {
						$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
					}		
				
				} else { 
					$vroom=''; 
				}
				
				$onClick = "cari_registrasi(".$rs->fields['pid'].",".$rs->fields['poid'].");";
				if ($rs->fields['no_reg']=='' && $rs->fields['pid']!=0) {
					//$no_reg = '<a href="#" onClick="'.$onClick.'" title="daftarkan pasien ke registrasi yang sedang aktif">REGISTRASI</a>';
					if($cek_regx > 0){						
						if($from == 'kasir')
							$no_reg = $rs->fields['no_reg'];
						else
							$no_reg = '<img src="images/icon/admit.gif" title="daftarkan pasien ke registrasi yang sedang aktif" onClick="'.$onClick.'" style="cursor:pointer;" height="20px" />';
				    }
					else{$no_reg=''; }
				} else {				
					$no_reg = $rs->fields['no_reg'];
				}
				
				$stat_jkn = '';
				if($rs->fields['is_bpjs'] == 't'){
					if($rs->fields['status_kirim'] == 't'){
						$stat_jkn = "<b style='color:green;'>Sudah Terkirim</b><br>";
						// $stat_jkn .= "<b>Waktu</b> : ".(date('d F Y H:i:s',strtotime($rs->fields['status_time'])))."<br>";
						// $stat_jkn .= "<b>User</b> : ".$rs->fields['status_by'];
					}else{
						$stat_jkn = "<b style='color:red;'>Belum Terkirim</b>";
					}
				}

				$tpl->AssignDynamic('row', array(
					'VNO'			=> $no,
					'VTGL_JANJI'	=> $d->isodate2date($rs->fields['tgl_operasi']),
					'VJAM_JANJI'    => $rs->fields['jam_operasi'],
					'VOR'     		=> $rs->fields['room_name'],
					'VDR_OPR'		=> $rs->fields['nm_operator'],
					'VPASIEN'     	=> $namapas,
					'VRM'     		=> $this->get_medical_record_id($rs->fields['pid']),
					'VNOHP'     	=> $rs->fields['mobile_phone'],
					'VTDK'     		=> $tdkname[$rs->fields['poid']],//$rs->fields['tdkname'],
					'VDIAGNOSA'		=> $rs->fields['diagnosa'],
					'VCATATAN'		=> $rs->fields['catatan'],
					'VUMUR'			=> $rs->fields['yeah'],
					'VSEX'			=> ($rs->fields['sex']=='m')? 'L' : 'P',
					'VANEST'		=> $rs->fields['oa_name'],
					'VRR'			=> $rs->fields['rrnya'],
					'VJAMINAN'		=> $rs->fields['jaminannya'],
					'VFUNGSI'		=> $vfungsi,
					'warna'			=> $rs->fields['warna'],
					'VNOREG'        => $no_reg,
					'VKLAS'			=> $vroom,
					'VUSER'			=> $rs->fields['user'],
					'VFUNGSIBARU'   => $fungsibaru,
					'VPRINT_TRACER'   => $print_tracer,
					'VPOID'			=> $rs->fields['poid'],
					'VKODE_BOOKING'	=> $rs->fields['kode_booking'],
					'VNO_KARTU'		=> $rs->fields['no_kartu_bpjs'],
					'VSTAT_CLOUD'	=> $stat_jkn,
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
			
		}
		$this->tpl = $tpl;
	}
	
	function sub_data_janji_operasi_27april2016($base)
	{
	     $base->db->debug=true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=search_janji_operasi.xls');
			$tpl = $base->_get_tpl('data_janji_operasi_xls.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}else if ($is_excel == 2) 
		{
			$tpl = $base->_get_tpl('data_janji_operasi_print.html');
		}
		else
		{
			$tpl = $base->_get_tpl('data_janji_operasi.html');
		}
		$tpl->defineDynamicBlock(array('row','rowlegend'));
		$d = new dateparse;
		
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		$norm = $this->get_var('norm');
		$nama = $this->get_var('nama');
		$doctor_id = $this->get_var('doctor_id');
		$sql_dok = "SELECT nama,pid FROM list_dokter order by nama";
		$rs_dok	 = $base->dbquery($sql_dok);
		$cbdokter = $rs_dok->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox"');
		
		//excel
		if(!empty($this->P))
	  	{
	  		$arr = $this->P;
			$link_excel = "print2.php?mod=janji_operasi_nh&cmd=data_janji_operasi";
	  	}
	  	else
	  	{
	  		$arr = $this->Q;	
			$link_excel = "print2.php?mod=janji_operasi_nh&cmd=data_janji_operasi";
	  	}
		$add_linkx = "";
	  	foreach($arr as $k => $v)
	  	{
			if(($k=='mod')||($k=='cmd')){ }else{ $add_linkx .= "&".$k."=".$v; }
	  	}
		$link_print = "print.php?is_excel=2&mod=janji_operasi_nh&cmd=data_janji_operasi".$add_linkx;
	  	$link_excel .= $add_linkx.'&is_excel=1';
		//untuk legend
		$sqll = "SELECT * FROM or_room ORDER BY room_name";
		$rsl = $base->dbquery($sqll);
		while (!$rsl->EOF)
		{
			$tpl->AssignDynamic('rowlegend', array(
			'LROK'		=> $rsl->fields['room_name'],
			'LWARNA'	=> $rsl->fields['warna'],
			));
			$tpl->parseConcatDynamic('rowlegend');
			$rsl->moveNext();
		}
		
		$tpl->assign(array(
		'tgl1' 		=> $tgl1,
		'tgl2' 		=> $tgl2,
		'DOCTOR' 	=> $cbdokter,
		'NORM'		=> $norm,
		'NAMA'		=> $nama,
		'SID'		=> MYSID,
		'urlprint'  => $link_print,
		'urlexcel'	=> $link_excel,
		));
		$pid = trim(str_replace("-","",$norm));
		
		$addsql	= "";
		if($doctor_id!='') $addsql = " AND a.dr_operator = $doctor_id ";
		if($pid!='') $addsql = " AND a.pid = $pid ";
		if($nama!='') $addsql = " AND LOWER(a.name_real) LIKE '%".strtolower($nama)."%' ";
		
		$sql = "SELECT a.poid, a.pid, a.name_real, a.tgl_operasi, a.jam_operasi, a.estimasi_waktu,a.rrid,a.ifirm_id, a.regpid,  
					   (SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator, 
					   a.orrid, r.room_name, a.oaid, s.oa_name, a.otdkid, t.tdkname, a.dr_operator, 
					   a.wkt_mulai, a.wkt_selesai, a.diagnosa, a.sex, a.date_birth,a.catatan, 
					   ((extract(year FROM now())-extract(year from a.date_birth))) AS yeah,
					   (SELECT name_real FROM person WHERE pid = a.rrid) as rrnya,
					   (SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = a.ifirm_id) as jaminannya, r.warna
				FROM perjanjian_operasi a 
				INNER JOIN or_room r ON (a.orrid=r.orrid)
				INNER JOIN or_tindakan t ON (a.otdkid=t.otdkid) 
				INNER JOIN or_anastesi s ON (a.oaid=s.oaid)
				WHERE date(a.tgl_operasi) BETWEEN date('$tgl1') AND date('$tgl2') {$addsql}
				ORDER BY a.orrid, a.wkt_mulai";
		//echo "<pre>$sql</pre>";
		$rss		= $base->db->Execute($sql);
		$count_row	= $base->dbGetOne("SELECT count(*) FROM ($sql) A");//$rss->RecordCount();
	  	$p = new TeraNavbar($base);
		if ($is_excel != '') { 
        	$rs = $base->dbquery($sql);
		}
		else 
		{
			$maxnum = $base->kcfg['maxnum'];
			$rs = $p->Execute($sql,$maxnum,$maxnum);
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
			$link = "&mod=janji_operasi&cmd=data_janji_operasi";
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v)
			{
				if(($k!='mod')||($k!='cmd')) $link .= "&".$k."=".$v;
			}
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
			$skarang = date('Y-m-d');
			$no = 1+$arr['row']*$maxnum;
			while (!$rs->EOF)
			{
				$url_edit = "?mod=janji_operasi&cmd=tambah_janji_ok&id=".$rs->fields['poid']."&act=2";
				$edithref = '<a href="'.$url_edit.'" title="edit"><img src="images/edit.gif" /></a>';
				$url_delete = "?mod=janji_operasi&cmd=act_tambah_janji_ok&id=".$rs->fields['poid']."&act=3";
				$hapushref = '<a href="'.$url_delete.'" onclick="return confirm(\'Apakah anda yakin ?\');" title="delete"><img src="images/mark1.gif" /></a>';
				$vfungsi = $edithref.'&nbsp;'.$hapushref;
				//kalo sudah didaftarkan
				if($rs->fields['regpid']!=''){
					$vfungsi = '';
				}
				//link daftar hanya pas hari H operasi dan bukan excel
				if(($skarang == $rs->fields['tgl_operasi'])&&($is_excel == '')){
					$urldaftar = "?mod=patient_select_admit&tipe=1&pid=".$rs->fields['pid']."&did=202&doctor_id=".$rs->fields['dr_operator']."&poid=".$rs->fields['poid']."&ifirm_id=".$rs->fields['ifirm_id']."&dok_id=".$rs->fields['rrid'];
					$namapas = '<a href="'.$urldaftar.'" title="daftar">'.$rs->fields['name_real'].'</a>';
				}else{
					$namapas = $rs->fields['name_real'];
				}
				
				$tpl->AssignDynamic('row', array(
				'VNO'			=> $no,
				'VTGL_JANJI'	=> $d->isodate2date($rs->fields['tgl_operasi']),
				'VJAM_JANJI'    => $rs->fields['jam_operasi'],
				'VOR'     		=> $rs->fields['room_name'],
				'VDR_OPR'		=> $rs->fields['nm_operator'],
				'VPASIEN'     	=> $namapas,
				'VRM'     		=> $this->get_medical_record_id($rs->fields['pid']),
				'VTDK'     		=> $rs->fields['tdkname'],
				'VDIAGNOSA'		=> $rs->fields['diagnosa'],
				'VCATATAN'		=> $rs->fields['catatan'],
				'VUMUR'			=> $rs->fields['yeah'],
				'VSEX'			=> ($rs->fields['sex']=='m')? 'L' : 'P',
				'VANEST'		=> $rs->fields['oa_name'],
				'VRR'			=> $rs->fields['rrnya'],
				'VJAMINAN'		=> $rs->fields['jaminannya'],
				'VFUNGSI'		=> $vfungsi,
				'warna'			=> $rs->fields['warna'],
				));
				$tpl->parseConcatDynamic('row');
				$no++;
				$rs->moveNext();
			}
			
		}
		$this->tpl = $tpl;
	}
	
	function sub_tambah_janji_ok($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('tambah_janji_ok.html');
		$d = new DateParse;
		
		$id  = $this->get_var('id');
		$act = $this->get_var('act');
		if($act=="2" && $id != ""){
			$sql = "SELECT * 
					FROM perjanjian_operasi po 
					INNER JOIN or_room r ON (po.orrid=r.orrid)  
					WHERE poid=$id";
			$rs  = $base->dbQuery($sql);			
		}
		$oaid = $rs->fields['oaid'];
		$rs_tipean 	= $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
		$CBTIPE_ANAS	= $rs_tipean->getMenu2('oaid',$oaid,true,false,0," id='oaid' class='textbox' ");
		
		$or_tdk = $rs->fields['otdkid'];
		$rs_or_tdk = $base->dbquery("SELECT tdkname,otdkid FROM or_tindakan ORDER BY tdkname");
		$CBTINDAKAN = $rs_or_tdk->getmenu2('or_tdk', $or_tdk,true,false,0,' id="or_tdk" class="textbox" ');
		
		$dok_or_op = $rs->fields['dr_operator'];
		$rs_dr_or = $base->dbquery("SELECT nama,pid FROM list_dokter ORDER BY nama");
		$CBDR_OPERATOR = $rs_dr_or->getmenu2('dok_or_op',$dok_or_op,true,false,0,'id="dok_or_op" class="textbox"');
		
		$doc_or_anas = $rs->fields['dr_anas'];
		$rs_dr_anas = $base->dbquery("SELECT nama,pid FROM list_dokter WHERE empid IN (SELECT empid FROM doctor_dept WHERE did = 66) ORDER BY nama");
		$CBDR_ANAS = $rs_dr_anas->getmenu2('dok_or_anas', $doc_or_anas,true,false,0,'id="dok_or_anas" class="textbox"');
		
		if($rs->fields['date_birth']!=''){
			$exdb = explode("-",$rs->fields['date_birth']);
			$tglnya = $exdb[2];
			$blnnya = $exdb[1];
			$thnnya = $exdb[0];
		}
		if($rs->fields['jam_operasi']!=''){
			$exjo = explode(":",$rs->fields['jam_operasi']);
			$vjam = $exjo[0];
			$vmenit = $exjo[1];
		}
		if($rs->fields['tgl_operasi']!=''){
			$tgloperasi = $d->iddate2isodate($rs->fields['tgl_operasi']);
		}
		$xsex[$rs->fields['sex']] = "checked";
		
		$ifirm_id = $rs->fields['ifirm_id'];
		$sqlfirm  = "(SELECT 'Umum',0 ) UNION ALL
					 (SELECT a.ifirm_name, a.ifirm_id 
					  FROM insurance_firm a,firm_type b 
					  WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid 
					  AND a.end_date >= now() 
					  ORDER BY LOWER(a.ifirm_name))";
		$res_firm = $base->dbQuery($sqlfirm);
		$CBPENJAMIN = $res_firm->getMenu2('ifirm_id', $ifirm_id, false, false,0,'class="textbox" id="ifirm_id"');

		//B: buat_mobile_jkn
		$use_type     = "";
		$sql_use_type = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
		$rs_use_type  = $base->dbQuery($sql_use_type);
		$use_type     = $rs_use_type->getMenu2('use_type', $rs->fields['use_type'], true, false, 0, 'id="use_type" class="textbox"');

		$sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
			SELECT 'OK MATA' AS name, 2 AS id
			ORDER BY id";
		$rsto = $base->dbQuery($sqlto);

		$rsdept = $base->dbQuery("SELECT xx.* FROM (
								SELECT 'Rawat Inap' as name_formal, 5 as did, 1 as id
								UNION ALL SELECT name_formal, did, 2 as id FROM department WHERE did <> 5 ORDER BY name_formal ASC
								) xx ORDER BY xx.id");

		$tpl->assign(array(
			'CB_USE'			=> $use_type, 
			'CBTYPE_OK'			=> $rsto->getMenu2('type_ok', $rs->fields['type_ok'], true, false, 0, 'class="textbox" id="type_ok"'),
			'CBDEPT'			=> $rsdept->getMenu2('did', $rs->fields['did'], false, false, 0, 'class="textbox" id="did"'),
			'CHKISBPJS'			=> $rs->fields['is_bpjs'] == 't' ? 'checked' : '',
			'VNOKARTUBPJS'		=> $rs->fields['no_kartu_bpjs'],
		));

		$tpl->defineDynamicBlock(array('data'));
    $rs_data = $base->dbQuery("SELECT a.* , b.tdkname
            FROM perjanjian_or_order_rencana_tdk a
            JOIN or_tindakan b ON (a.otdkid = b.otdkid)
            WHERE a.poid = ".$id);
    if($rs_data->EOF){
      $tpl->assign('data','');
    }else{
      while(!$rs_data->EOF){
        $tpl->assignDynamic('data',array(
          'vtindakan' => $rs_data->fields['tdkname'],
          'vpoortid' => $rs_data->fields['poortid'],
          'vid'   => $rs_data->fields['otdkid'],
        ));
        $tpl->parseConcatDynamic('data');
        $rs_data->moveNext();
      }
    }
		//E: buat_mobile_jkn

		$tpl->Assign(array(
		'OPT_DATE'  	 => $d->get_combo_option_date($tglnya),
		'OPT_MONTH' 	 => $d->get_combo_option_date($blnnya),
		'VBYEAR'    	 => $thnnya,
		'VNORM'     	 => $rs->fields['pid'],
		'VNAMA'     	 => $rs->fields['name_real'],
		'VBIRTH_PLACE' 	 => $rs->fields['birth_place'],
		'VALAMAT'   	 => $rs->fields['alamat'],
		'VKTR'			 => $rs->fields['workplace'],
		'VTLP'			 => $rs->fields['ph_nr'],
		'VTLP1'			 => $rs->fields['mobile_phone'],
		'VRUANG_OK' 	 => $rs->fields['room_name'],
		'VTGL_OK'   	 => $tgloperasi,
		'VLAMA_OK'  	 => $rs->fields['estimasi_waktu'],
		'VORRID_PILIH'	 => $rs->fields['orrid'],
		'VJAM'  	 	 => $vjam,
		'VMENIT'	 	 => $vmenit,
		'CBTIPE_ANAS'	 => $CBTIPE_ANAS,
		'CBTINDAKAN'     => $CBTINDAKAN,
		'CBDR_OPERATOR'  => $CBDR_OPERATOR,
		'CBDR_ANAS' 	 => $CBDR_ANAS,
		'CBPENJAMIN'	 => $CBPENJAMIN,
		'VDIAGNOSA'  	 => $rs->fields['diagnosa'],
		'VCATATAN'  	 => $rs->fields['catatan'],
		'VJAM_OK'		 => $rs->fields['jam_operasi'],
		'VID'			 => $id,
		'VACT'			 => $act,
		'SEXM'			 => $xsex['m'],
		'SEXF'			 => $xsex['f'],
		));
		$this->tpl = $tpl;
	}
	
	function sub_cari_pasien($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('cai_pasien.html');
		$tpl->defineDynamicBlock('row');
		$addsql = '';
		$normx = $this->get_var('norm');
		$norm = trim(str_replace("-","",$normx));
		if($norm!='') $addsql .= " AND b.pid = ".@intval($norm);
		$nama = $this->get_var('nama');
		if($nama!='') $addsql .= " AND lower(b.name_real) like ('%".strtolower($nama)."%') ";
		$tpl->Assign(array(
		'vnama' => $nama,
		'vnorm' => $norm,
		));
		$button = $this->get_var('button');
		if($button==''){
			$tpl->assign(array(
			'row' 		=> '<tr><td colspan="19"></td></tr>',
			'PREVNEXT'  => '',
			'VDISLIS'	=> 'none',
			));
		}else{
			$tpl->assign(array(
			'VDISLIS'	=> '',
			));
			$sql = "SELECT b.*, date(b.date_birth) as tgllahir
					FROM person	b 
					WHERE b.pid > 1 {$addsql} 
					ORDER BY b.name_real ASC";
			#echo "<pre>$sql</pre>";
			$rss = $base->db->Execute($sql);
			$p = new TeraNavbar($base);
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
				foreach($this->Q as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}
				$link = "?".$add_link;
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
				$d = new DateParse;
				while (!$rs->EOF)
				{
					$explodetgl = explode('-',$rs->fields['tgllahir']);
					$tpl->AssignDynamic('row', array(
					'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
					'VTIT'  => ($rs->fields['title']=='')? '' : $rs->fields['title'].' ',
					'NAMA'  => ucwords($rs->fields['name_real'].' '.$rs->fields['name_family']),
					'NAMA2' => ($rs->fields['name_marga']=='')? '' : ' '.ucwords($rs->fields['name_marga']),
					'SEX'   => $base->getLang($this->get_sex($rs->fields['sex'])),
					'VSEX'  => $rs->fields['sex']=='m'?'male' : 'female',
					'BIRTH' => $d->isodate2date($rs->fields['date_birth']),
					'VPID'	=> $rs->fields['pid'],
					'BPLACE'   => $rs->fields['birth_place'],
					'VALAMAT'  => $rs->fields['addr_str'],
					'VKELAMIN' => $rs->fields['sex'],
					'VTGL' 	   => $explodetgl[2],
					'VBLN' 	   => $explodetgl[1],
					'VTHN' 	   => $explodetgl[0],
					'WPLACE'   => $rs->fields['workplace'],
					'VTELP'    => $rs->fields['ph_nr'],
					'VTELP1'   => $rs->fields['mobile_nr'],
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
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$orrid = $this->get_var('orrid');
		$id = $this->get_var('id');
		 $menit = $this->get_var('menit',date('i'));
		 $estimasi_waktu = $this->get_var('estimasi_waktu');
		  $jam = $this->get_var('h',date('H'));
		  $sqlcomb = "SELECT '00' as text, '00' as kode 
		  UNION ALL SELECT '30' as text, '30' as kode";
		  $rscomb  = $base->dbquery($sqlcomb);
		  $combnya = $rscomb->getmenu2('menit',$menit,false,false,0,' id="menit" class="textbox" onchange="submit();"');
		
		  $sqlcomb1 = "SELECT '30' as text, '30' as kode 
		  UNION ALL SELECT '60' as text, '60' as kode
		  UNION ALL SELECT '90' as text, '90' as kode
		  UNION ALL SELECT '120' as text, '120' as kode
		  UNION ALL SELECT '150' as text, '150' as kode
		  UNION ALL SELECT '180' as text, '180' as kode";
		  $rscomb1  = $base->dbquery($sqlcomb1);
		  $combnya1 = $rscomb1->getmenu2('estimasi_waktu',$estimasi_waktu,false,false,0,' id="estimasi_waktu" class="textbox" onchange="submit();"');

		# myTask : penunjang lainnya
		$osjid = $this->get_var('osjid');
		$addCondRoom = "  WHERE osjid ISNULL ";
		if ( $osjid ) {
			$addCondRoom = " WHERE osjid = $osjid ";
		}
		$tpl->assign('osjid', $osjid);
		
		$rs_ruangan = $base->dbquery("SELECT room_name,orrid FROM or_room {$addCondRoom} ORDER BY room_name");
		$CBRUANGAN = $rs_ruangan->getmenu2('orrid',$orrid,false,false,0,'id="orrid" class="textbox"');

		$osj_name = $this->get_var('osj_name', 'Operasi');
		$tpl->Assign(array(
			'tgl1'	 		=> $tgl1,
			'CBRUANGAN' => $CBRUANGAN,
			'OSJ_NAME' 	=> $osj_name,
		));
		$button = $this->get_var('button');
		if($button==''){
			$tpl->assign(array(
			'row' 		=> '<tr><td colspan="19"></td></tr>',
			'PREVNEXT'  => '',
			'VDISLIS'	=> 'none',
			'VID'		=> $id,
			));
		}else{
			$d = new dateparse;
			$dp = new dateparse;
			$tpl->assign(array(
			'CBRUANGAN_ADD' => $base->dbGetOne("SELECT room_name FROM or_room WHERE orrid = ".$orrid),
			'tgl1_add'		=> $tgl1,
			'orrid_pilih'	=> $orrid,
			'tgl1_pilih'	=> $tgl1,
			'VID'			=> $id,
			'HOURS'   	=> $dp->get_combo_option_hour($jam),
			'MINUTES'   => $combnya,
			'HOURS1'   	=> $dp->get_combo_option_hour($h),
			'MINUTES1'   => $combnya,
			'ESTIMASI'   => $combnya1,
			'waktu_pilih'	=> $jam.':'.$menit,
			));
			
			$addsql = '';
			if($tgl1!='') $addsql .= " AND date(po.tgl_operasi) = date('$tgl1') ";
			if($orrid!='') $addsql .= " AND po.orrid = $orrid ";
			// if($id!='') $addsql .= " AND po.poid <> $id "; // buat_mobile_jkn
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
			if($rs->EOF){
				$tpl->assign(array(
				'row' 		=> '<tr><td colspan="19">Data Kosong</td></tr>',
				'PREVNEXT'  => '',
				));
			}else{
				while(!$rs->EOF)
				{
					$jm = str_pad($rs->fields['jm'],2,'0',STR_PAD_LEFT);
					$js = str_pad($rs->fields['js'],2,'0',STR_PAD_LEFT);
					$mm = str_pad($rs->fields['mm'],2,'0',STR_PAD_LEFT);
					$ms = str_pad($rs->fields['ms'],2,'0',STR_PAD_LEFT);
					
					$tpl->assignDynamic('row',array(
					'VMULAI'	=> $jm.':'.$mm,
					'VSELESAI'	=> $js.':'.$ms,
					'VRUANG'	=> $rs->fields['room_name'],
					'VTGL'		=> $d->isodate2stringina($rs->fields['tgl_operasi']),
					'VJAM'		=> $rs->fields['jam_operasi'],
					'VESTIMASI'	=> $rs->fields['estimasi_waktu'],
					'VPASIEN'	=> $rs->fields['name_real'],
					'VTDK'		=> $rs->fields['tdkname'],
					'VDR_OPR'   => $rs->fields['nm_operator'],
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

		$orrid   = $this->get_var('orrid');
		$tgl	 = $this->get_var('tgl');
		$jam	 = $this->get_var('jam');
		$menit	 = $this->get_var('menit','00');
		$id	 	 = $this->get_var('id');
		
		$estimasi_waktu = $this->get_var('estimasi_waktu','0');
		
		$tgl_mulai = $tgl.' '.$jam.':'.$menit.':00';
		$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
		$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$estimasi_waktu minutes'");
		
		$addsql = "";
		//if($id!='') $addsql .= " AND po.poid <> $id "; // buat_mobile_jkn
		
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
	//	if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$urlback = "?mod=janji_operasi&".MYSID;
		$id 	= $this->get_var('id');
		$act 	= $this->get_var('act',1);
    $tdk_list = $this->get_var('tdk_list');

		if(($act=="2" && $id=="")||($act=="3" && $id=="")){
			echo "<script>alert('Submit gagal! Parameter id kosong');window.location.replace('$urlback');</script>";
			exit;
		}
		if($act!="3" && $act !=2){
			$cek_janji = $this->_cek_janji($base,$this->get_var('norm'),$this->get_var('tgl_ok'));
			$cek_janji = explode('#',$cek_janji);
			if ($cek_janji[0] == '1') {
				die("<script type='text/javascript'>alert('".$cek_janji[1]."');history.back(-1);</script>");
			}
		}
		
		if(($act=="2")||($act=="1")){
			$norm 		 = $this->get_var('norm');
			$nama 		 = $this->get_var('nama');
			$birth_place = $this->get_var('birth_place');
			$bdate 		 = $this->get_var('bdate');
			$bmonth 	 = $this->get_var('bmonth');
			$byear 		 = $this->get_var('byear');
			$alamat 	 = $this->get_var('alamat');
			$sex 		 = $this->get_var('sex');
			$ktr 		 = $this->get_var('ktr');
			$tlp 		 = $this->get_var('tlp');
			$tlp1 		 = $this->get_var('tlp1');
			$ruang_ok 	 = $this->get_var('ruang_ok');
			$tgl_ok 	 = $this->get_var('tgl_ok');
			$jam_ok 	 = $this->get_var('jam_ok');
			$lama_ok 	 = $this->get_var('lama_ok','0');
			$orrid_pilih = $this->get_var('orrid_pilih');
			$jam 		 = $this->get_var('jam');
			$menit 		 = $this->get_var('menit','00');
			$oaid 		 = $this->get_var('oaid');
			$or_tdk 	 = $this->get_var('or_tdk',null);
			$dok_or_op   = $this->get_var('dok_or_op');
			$dok_or_anas = $this->get_var('dok_or_anas'); 
			$pid_res 	 = $this->get_var('pid_res');
			$diagnosa 	 = $this->get_var('diagnosa');
			$catatan 	 = $this->get_var('catatan');
			$rrid 	 	 = $this->get_var('rrid');
			$ifirm_id 	 = $this->get_var('ifirm_id');
			#if(($byear=='')||($sex=='')||($orrid_pilih=='')||($tgl_ok=='')||($jam=='')||($oaid=='')||($or_tdk=='')||($dok_or_op==''))
      if(($byear=='')||($sex=='')||($orrid_pilih=='')||($tgl_ok=='')||($jam=='')||($oaid=='')||($dok_or_op==''))
			{
				echo "<script>alert('Submit gagal! Parameter wajib ada yang kosong');window.location.replace('$urlback');</script>";
				exit;
			}
		}
		
		//tips 1 = add , 2 = edit , 3 = hapus
		$timenow = date("Y-m-d H:i:s");
		if($act=='1')
		{
			$ketact = $base->getLang('Tambah');
      $poid = $base->dbGetOne("SELECT NEXTVAL('perjanjian_operasi_poid_seq')");

			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);
			
			//cek jadwal lg
			$tgl_mulai = $tgl_ok.' '.$jam.':'.$menit.':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' ";
			$result = $base->dbGetOne($sqlnya);
			if($result>0){
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}
			
			//insert ke operasi
      $record['poid']     = $poid;
			$record['pid'] 			= $norm;
			$record['name_real'] 	= $nama;
			$record['birth_place'] 	= $birth_place;
			$record['date_birth'] 	= $byear.'-'.$bmonth.'-'.$bdate;
			$record['sex'] 			= $sex;
			$record['alamat'] 		= $alamat;
			$record['workplace'] 	= $ktr;
			$record['ph_nr'] 		= $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] 		= $orrid_pilih;
			$record['tgl_operasi']  = $tgl_ok;
			$record['jam_operasi']  = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] 	= $dok_or_op;
			$record['dr_anas']	 	= $dok_or_anas;
			$record['dr_resident'] 	= $pid_res;
			$record['oaid'] 		= $oaid;
			$record['otdkid'] 		= $or_tdk;
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= $timenow;
			$record['wkt_mulai'] 	= $wkt_mulai;
			$record['wkt_selesai'] 	= $wkt_akhir;
			$record['diagnosa'] 	= $diagnosa;
			$record['catatan'] 	= $catatan;
			
			$record['use_type'] = $this->get_var('use_type'); // buat_mobile_jkn
			$record['type_ok'] = $this->get_var('type_ok'); // buat_mobile_jkn
			$record['did'] = $this->get_var('did'); // buat_mobile_jkn
			$record['is_bpjs'] = $this->get_var('is_bpjs','f'); // buat_mobile_jkn
			$record['no_kartu_bpjs'] = $this->get_var('no_kartu_bpjs',''); // buat_mobile_jkn

			//B: buat_mobile_jkn
			$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
			$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
			$tahun = date('y');
			$bulan = date('m');
			$kode_booking = $tahun.$depan.$bulan.$huruf;
			$record['kode_booking'] = $kode_booking;
			//E: buat_mobile_jkn

			if($rrid!=0) $record['rrid'] = $rrid;
			if($ifirm_id!=0) $record['ifirm_id'] = $ifirm_id;
			
			$sql = "SELECT * FROM perjanjian_operasi WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);
		}
		else if($act=="2" && $id!="")
		{
			$ketact = $base->getLang('Edit');
      $poid = $id;

			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);
			
			//cek jadwal lg
			$tgl_mulai = $tgl_ok.' '.$jam.':'.$menit.':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' 
						  AND po.poid <> $id ";

			$result = $base->dbGetOne($sqlnya);
			if($result>0){
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}
			
			//insert ke operasi
			$record['pid'] 			= $norm;
			$record['name_real'] 	= $nama;
			$record['birth_place'] 	= $birth_place;
			$record['date_birth'] 	= $byear.'-'.$bmonth.'-'.$bdate;
			$record['sex'] 			= $sex;
			$record['alamat'] 		= $alamat;
			$record['workplace'] 	= $ktr;
			$record['ph_nr'] 		= $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] 		= $orrid_pilih;
			$record['tgl_operasi']  = $tgl_ok;
			$record['jam_operasi']  = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] 	= $dok_or_op;
			$record['dr_anas']	 	= $dok_or_anas;
			$record['dr_resident'] 	= $pid_res;
			$record['oaid'] 		= $oaid;
			$record['otdkid'] 		= $or_tdk;
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= $timenow;
			$record['wkt_mulai'] 	= $wkt_mulai;
			$record['wkt_selesai'] 	= $wkt_akhir;
			$record['diagnosa'] 	= $diagnosa;
			$record['catatan'] 		= $catatan;

			$record['use_type'] = $this->get_var('use_type'); // buat_mobile_jkn
			$record['type_ok'] = $this->get_var('type_ok'); // buat_mobile_jkn
			$record['did'] = $this->get_var('did'); // buat_mobile_jkn
			$record['is_bpjs'] = $this->get_var('is_bpjs','f'); // buat_mobile_jkn
			$record['no_kartu_bpjs'] = $this->get_var('no_kartu_bpjs',''); // buat_mobile_jkn

			if($rrid!=0) {$record['rrid'] = $rrid;
			} else{ $record['rrid']='null';
			}
			if($ifirm_id!=0) {$record['ifirm_id'] = $ifirm_id;
			} else {$record['ifirm_id'] ='null';
			}
			
			$sql = "SELECT * FROM perjanjian_operasi WHERE poid=$id";
			$rs  = $base->dbquery($sql);
			$sql = $base->db->getUpdateSQL($rs,$record);
		}
		else if($act=="3" && $id!="")
		{
			$poid = $id;
			$ketact = $base->getLang('Hapus');
			//B: buat_mobile_jkn
			$rs_backup = $base->dbQuery("INSERT INTO perjanjian_operasi_backup SELECT *
				,{$this->get_var('batal',1)},'{$this->get_var('delete_note')}','NOW()',{$this->S['userdata']->pid}
				FROM perjanjian_operasi WHERE poid = ".$id);
			//E: buat_mobile_jkn
			$sql = "DELETE FROM perjanjian_operasi WHERE poid = ".$id;
		}
		
		if($sql!='')
		{
			$ok  = $base->dbquery($sql);
			$ok = $base->dbQuery("DELETE FROM perjanjian_or_order_rencana_tdk WHERE poid = {$poid}");

      if ($ok && $act != "3")
      {
        if ( $tdk_list )
        {
          foreach ($tdk_list as $k => $v)
          {
						$q = "INSERT INTO perjanjian_or_order_rencana_tdk (poid, otdkid) VALUES ($poid, $v)";
						$ok = $base->dbQuery($q);

            if ( !$ok ) break;
          }
        }
      }
		}

		//B: buat_mobile_jkn
		if($ok){
			if($act=="1"){
				$id = $base->dbGetOne("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
			}
			LoadClass('modules.webservice');
			$tpr 		= new webservice($base);
			if($act == "1") $aksi_ok = 'tambah_janji';
			elseif($act == "2") $aksi_ok = 'edit_janji';
			elseif($act == "3") $aksi_ok = 'hapus_janji';
			$ok	= $tpr->sub_send_jkn_ok($base,$aksi_ok,$id);
		}
		//E: buat_mobile_jkn

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			//B: buat_mobile_jkn
			/*
			if($act=="1"){
				$id = $base->dbGetOne("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
			}
			}*/
			//E: buat_mobile_jkn
			//if((($act=="2") && ($oaid!=3)) || (($act=="1") && ($oaid!=3))){
			if((($act=="2")) || (($act=="1"))){
				echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian&poid=".$id."','label perjanjian','scrollbars=1, width=400,height=300,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
			} 
			echo "<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>";
		}/*else {
                        echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian_inap&poid=".$id."','label perjanjian','scrollbars=1, width=800,height=700,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
                        }*/
		else 
		{
			$base->db->rollbackTrans();
			echo "<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>";
		}
		
	}
	
	function sub_print_label_perjanjian($base)/*{{{*/
	{ 
		$tpl  = $base->_get_tpl('label_perjanjian2.html');
		$dp = new dateparse;
		
		$poid = $this->get_var('poid');
		
		$rs = $base->dbquery("SELECT *, AGE(a.date_birth) AS age,b.tdkname,
							(SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator
							  FROM perjanjian_operasi a LEFT JOIN or_tindakan b ON (a.otdkid=b.otdkid)  
							  WHERE a.poid = ".$poid);
		$tanggal = date('Y-m-d',strtotime($rs->fields['tgl_operasi']));
		$lama_periksa = $rs->fields['estimasi_waktu'];
		$xjam_awal = explode(" ",$rs->fields['wkt_mulai']);
		$jam_awal  = substr($xjam_awal[1],0,5);
		
		$xjam_akhir = explode(" ",$rs->fields['wkt_selesai']);
		$jam_akhir  = substr($xjam_akhir[1],0,5);
		
		$xjam_datang = $base->dbGetOne("select to_timestamp('".$rs->fields['wkt_mulai']."','DD-MM-YYYY hh24:mi:ss')- interval '30 minutes'");
		$xxjam_datang = explode(" ",$xjam_datang);
		$jam_datang  = substr($xxjam_datang[1],0,5);
		
		$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['age'])));
		$usia = str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia)));
		$hari =date('w',strtotime($rs->fields['tgl_operasi']));
		//end koding icep 11/2/2011
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
		$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");
		
		$tpl->assign(array(
		'VIP_POSITION'		=> $rs->fields[''],
		'NO.REG'			=> $base->getLang('No. Perjanjian'),
		'VNO_REG'			=> $peid,
		'NO.RM'				=> $base->getLang('No. RM.'),
		'VNO_MEDICAL_REC'	=> $this->get_medical_record_id($rs->fields['pid']),
		'DOKTER'			=> $base->getLang('Dokter'),
		'VDOKTER'			=> $rs->fields['dr_operator'] == '' ? '' : $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['dr_operator']),
		'PRSHN'				=> $base->getLang('Perusahaan'),
		'VNO_perusahaan'	=> $rs->fields['ifirm_name'],
		'VDIAGNOSA'			=> $rs->fields['diagnosa'],
		'VDOK_OP'			=> $rs->fields['nm_operator'],
		'VTINDAKAN'			=> $rs->fields['tdkname'],
		'VNO_perusahaan'	=> $rs->fields['ifirm_name'],
		'NAMA'				=> $base->getLang('Nama Pasien'),
		'VNM_PASIEN'		=> $rs->fields['name_real'],
		'TUJUAN'			=> $base->getLang('Tujuan'),
		'VNM_PEMINJAM'		=> $rs->fields['name_short'],
		'TGL'				=> $base->getLang('Tgl. Perjanjian'),
		'VTERTANGGAL'		=> $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
		'PRINT'				=> "<script>window.print()</script>",
		// NAMBAH ICEP 11/2/2011
		'SURATKTRL'         => $base->getLang('SURAT PENGANTAR BEDAH OK'),
		'UMUR'              => $base->getLang('Umur'),
		'VUMUR'             => $usia,
		'VJK'               => ($rs->fields['sex']=='m') ? $base->getLang('pria'):$base->getLang('wanita'),
		'JAMPRJ'            => $base->getLang('Jam Perjanjian'),
		'UNIT'              => $base->getLang('Harap datang ke Unit'),
		'VUNIT'		        => $base->dbGetOne("SELECT name_short FROM department WHERE did=202"),
		'PADA'              => $base->getLang('Pada'),
		'JAMKTRL'           => $base->getLang('Jam Operasi'),
		'DIAGNOSA'           => $base->getLang('Diagnosa'),
		'TINDAKAN'           => $base->getLang('Tindakan'),
		'DOK_OP'           => $base->getLang('Doktor Operator'),
		'VTANGGAL'	     	=> $dp->isodate2stringina($tanggal),
		'VHARI'             => $base->kcfg['dayname'][$hari],
		'VJAMAWALPER'       => $jam_awal,
		'VJAMAKHIRPER'      => $jam_akhir, 
		'ALERT'             => $base->getLang('Diharapkan  tiba di bagian registrasi 60 menit sebelum waktu pemeriksaan anda, yaitu pada pukul ').'<font style="font-size: large; text-align: center;"><b>'.$jam_datang.'</b></font>',
		'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
		'WHERE confname = \'city\''),
		'TANGGAL_LENGKAP'=> $dp->isodate2stringina(date('Y-m-d')),
		'RSCM'              => $vcompanyname,//$base->getLang('Departemen Mata RSUPN RSCM Kirana'),
		'ALMT'              => $vcompanyaddress,//$base->getLang('Jl. Kimia No. 8 jakarta Pusat'),
		'TLP'              => $base->getLang('Tlp.').$vcompanyphone//$base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'"),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/ 
	function sub_print_label_perjanjian_inap($base)/*{{{*/
	{ 
		$tpl  = $base->_get_tpl('label_perjanjian4.html');
		$dp = new dateparse;
		
		$poid = $this->get_var('poid');
		
		$rs = $base->dbquery("SELECT *, AGE(a.date_birth) AS age,b.tdkname,
							(SELECT name_real FROM person WHERE pid=a.dr_operator) as nm_operator
							  FROM perjanjian_operasi a INNER JOIN or_tindakan b ON (a.otdkid=b.otdkid)  
							  WHERE a.poid = ".$poid);
		$tanggal = date('Y-m-d',strtotime($rs->fields['tgl_operasi']));
		$lama_periksa = $rs->fields['estimasi_waktu'];
		$xjam_awal = explode(" ",$rs->fields['wkt_mulai']);
		$jam_awal  = substr($xjam_awal[1],0,5);
		
		$xjam_akhir = explode(" ",$rs->fields['wkt_selesai']);
		$jam_akhir  = substr($xjam_akhir[1],0,5);
		
		$xjam_datang = $base->dbGetOne("select to_timestamp('".$rs->fields['wkt_mulai']."','DD-MM-YYYY hh24:mi:ss')- interval '30 minutes'");
		$xxjam_datang = explode(" ",$xjam_datang);
		$jam_datang  = substr($xxjam_datang[1],0,5);
		
		$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['age'])));
		$usia = str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia)));
		$hari =date('w',strtotime($rs->fields['tgl_operasi']));
		//end koding icep 11/2/2011
		$tpl->assign(array(
		'VIP_POSITION'		=> $rs->fields[''],
		'NO.REG'			=> $base->getLang('No. Perjanjian'),
		'VNO_REG'			=> $peid,
		'NO.RM'				=> $base->getLang('No. RM.'),
		'VNO_MEDICAL_REC'	=> $this->get_medical_record_id($rs->fields['pid']),
		'DOKTER'			=> $base->getLang('Dokter'),
		#'VDOKTER'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['dr_operator']),
    'VDOKTER'     => $this->_get_doctor_name($base, $rs->fields['dr_operator']),
		'PRSHN'				=> $base->getLang('Perusahaan'),
		'VNO_perusahaan'	=> $rs->fields['ifirm_name'],
		'VDIAGNOSA'			=> $rs->fields['diagnosa'],
		'VDOK_OP'			=> $rs->fields['nm_operator'],
		'VTINDAKAN'			=> $rs->fields['tdkname'],
		'VNO_perusahaan'	=> $rs->fields['ifirm_name'],
		'NAMA'				=> $base->getLang('Nama Pasien'),
		'VNM_PASIEN'		=> $rs->fields['name_real'],
		'TUJUAN'			=> $base->getLang('Tujuan'),
		'VNM_PEMINJAM'		=> $rs->fields['name_short'],
		'TGL'				=> $base->getLang('Tgl. Perjanjian'),
		'VTERTANGGAL'		=> $dp->dbtstamp2stringlong($rs->fields['tgl_operasi']),
		'PRINT'				=> "<script>window.print()</script>",
		// NAMBAH ICEP 11/2/2011
		'SURATKTRL'         => $base->getLang('SURAT PENGANTAR PERMINTAAN DIRAWAT'),
		'UMUR'              => $base->getLang('Umur'),
		'VUMUR'             => $usia,
		'VJK'               => ($rs->fields['sex']=='m') ? $base->getLang('pria'):$base->getLang('wanita'),
		'JAMPRJ'            => $base->getLang('Jam Perjanjian'),
		'UNIT'              => $base->getLang('Harap datang ke Unit'),
		'VUNIT'		        => $base->dbGetOne("SELECT name_short FROM department WHERE did=202"),
		'PADA'              => $base->getLang('Pada'),
		'JAMKTRL'           => $base->getLang('Jam Operasi'),
		'DIAGNOSA'           => $base->getLang('Diagnosa'),
		'TINDAKAN'           => $base->getLang('Tindakan'),
		'DOK_OP'           => $base->getLang('Doktor Operator'),
		'VTANGGAL'	     	=> $dp->isodate2stringina($tanggal),
		'VHARI'             => $base->kcfg['dayname'][$hari],
		'VJAMAWALPER'       => $jam_awal,
		'VJAMAKHIRPER'      => $jam_akhir, 
		'ALERT'             => $base->getLang('Diharapkan  tiba di bagian registrasi 30 menit sebelum waktu pemeriksaan anda, yaitu pada pukul ').'<font style="font-size: large; text-align: center;"><b>'.$jam_datang.'</b></font>',
		'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
		'WHERE confname = \'city\''),
		'TANGGAL_LENGKAP'=> $dp->isodate2stringina(date('Y-m-d')),
		'RSCM'              => $base->getLang('Departemen Mata RSUPN RSCM Kirana'),
		'V_DEPART'          => $base->getLang('<center>DEPARTEMEN KESEHATAN<br><center>RSUPN DR. CIPTO MANGUNKUSUMO<br><center> JL. Diponegoro 71, Kotak Pos 86
								<br><center>JAKARTA</center>'),
		'DITUJUKAN'         => $base->getLang('Kepada Yth. <br>Pusat Penerimaan Pasien<br> Rawat Nginap (P3RN)
								<br>JAKARTA'),
		'ALMT'              => $base->getLang('Jl. Kimia No. 8 jakarta Pusat'),
		'DIRAWATT'              => $base->getLang('Mohon Di Rawat :'),
		'datadiri'              => $base->getLang('Data Diri Pasien :'),
		'TLP'              => $base->getLang('Tlp.').$base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_phone'"),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/ 
	
	
	function sub_delete_perjanjian($base)/*{{{*/
	{
		$poid 	= $this->get_var('id');
		
		$tpl  = $base->_get_tpl('delete_perjanjian_operasi.html');
		
		$tpl->assign(array(
			'POID'		=> $poid,
			'SID'		=> MYSID,
		));		
		
		$this->tpl = $tpl;		
	}
	
	function sub_regpatient_ok_list($base) {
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
			$tpl->assign("row","<tr><td align='center' colspan='5'>Tidak ada registrasi yang aktif</td></tr>");
		} else {
			$i=1;
			while(!$rs->EOF) {
				$nama = $rs->fields['name_real'];
				$title = $rs->fields['title'];
				
				if($rs->fields['is_inpatient']=='t'){
					$vroom = $rs->fields['name_formal'];
					
					$sj="SELECT a.*,b.room_location,b.room_nr FROM vregpatient a LEFT JOIN hotel_room b ON b.hrid=a.hrid  WHERE a.regpid='".$rs->fields['regpid']."'";
					$rj=$base->dbquery($sj);				
					$kelas=$rj->fields['class_name'];
					$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed=$rj->fields['bed_prefix'];	
					if($rs->fields['current_dept_nr']==26) { 
						$vroom ='One Day Care (ODC)';
					} else {
						$vroom .= " (".$kelas . ' / ' . $ruang . ' / ' . $bed.")";
					}		
				
				} else { 
					$vroom = $rs->fields['name_formal']; 
				}
				
				
				// $btn_update_reg = "<input class='btn btn-default' type='button' name='btn_update_reg' id='btn_update_reg' onClick='do_regis($poid,".$rs->fields['regpid'].");' value='Update Registrasi OK' />";
        $btn_update_reg = "<input class='btn btn-default' type='button' name='btn_update_reg' id='btn_update_reg' onClick='do_regis($poid, ".$rs->fields['regpid'].", ".$rs->fields['pid'].");' value='Update Registrasi OK' />";
				
				$fungsi = $btn_update_reg;
				
				$tpl->assignDynamic('row',array(
					'VNO'				=> $i++,
					'VNO_REG'		=> $rs->fields['no_reg'],
					'VTGL_MASUK'	=> $dp->dbtstamp2string($rs->fields['reg_date']),
					'VFUNGSI'			=> $fungsi,
					'VUNIT'			=> $vroom,
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		}
		
		$nama = $base->dbGetOne("SELECT name_real FROM person WHERE pid=$pid");
		
		$tpl->assign(array(
			'VNAMA'		=> $nama.', '.$title,
			'VRM'			=> $this->get_medical_record_id($pid),
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_update_regis_ok_act($base) { /*{{{*/
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$poid = $this->get_var('poid');
		$regpid = $this->get_var('regpid');
		
		$ret['regpid'] = $regpid;
		$ret['pid'] = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid=$regpid");
		
		$tipe_2 = $this->get_admit_type_name($base,$regpid);

		if($tipe_2=='Rawat Jalan')
		{
			$ret['tipe'] = 'OP' . $rs->fields['v_counter'];
		}
		else
		{
			$ret['tipe'] = 'IP' . $rs->fields['v_counter'];
		}

		# s : myTask : Button konfirmasi pasien perjanjian operasi
		$rsp = $base->dbQuery("SELECT * FROM perjanjian_operasi WHERE poid = $poid");
		$record = array();
    $tmpooid = $base->dbGetOne("SELECT max(ooid) as ooid from or_order where regpid = $regpid");
    $tgl_mulai = date('d-m-Y H:i:s', strtotime($rsp->fields['wkt_mulai']));
    $wkt_akhir = $base->dbGetOne("SELECT TO_TIMESTAMP('$tgl_mulai', 'DD-MM-YYYY hh24:mi:ss') + interval '0 minutes'"); 
     
    $record['is_odc'] 					= 'f';
    $record['regpid'] 					= $regpid;
    $record['doctor_id'] 				= $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid=$regpid");
    $record['tgl_operasi'] 			= $record['tgl_operasi_tmp'] = $record['wkt_mulai'] = $tgl_mulai;
    $record['log_operasi'] 			= $rsp->fields['diagnosa'];
    $record['create_id'] 				= $rsp->fields['create_id'];
    $record['create_time'] 			= $rsp->fields['create_time'];
    $record['modify_id'] 				= $_SESSION['userdata']->pid;    
    $record['modify_time'] 			= 'now()';
    $record['orrid'] 						= $rsp->fields['orrid'];
    $record['otdkid'] 					= null;
    $record['or_type'] 					= null;
    $record['use_type'] 				= $rsp->fields['use_type'];
    $record['berat_badan'] 			= $rsp->fields['berat_badan'];
    $record['tensi_suhu'] 			= $rsp->fields['tensi_suhu'];
    $record['program_ok'] 			= $this->get_var('program_ok');
    $record['riwayat_penyakit'] = $rsp->fields['riwayat_penyakit'];
    $record['spo'] 							= $rsp->fields['spo'];
    $record['doc_op'] 					= $rsp->fields['dr_operator'];
    $record['jenis_anestesi'] 	= $rsp->fields['oaid'];
    $record['hcid']         		= $this->get_patient_default_hcid($base,$regpid);
    $record['status_approve'] 	= 1;
    $record['wkt_selesai'] 			= $rsp->fields['wkt_selesai'];
    $record['estimasi_waktu'] 	= $rsp->fields['estimasi_waktu'];
    $record['approve_date'] 		= $rsp->fields['approve_date'];
    $record['approve_by'] 			= $rsp->fields['approve_by'];
    $record['approval_note'] 		= $rsp->fields['approval_note'];
    $record['type_ok'] = $rs_janji->fields['type_ok']; // buat_mobile_jkn
    
    if($tmpooid != '')
    {
      $ooid = $tmpooid; 
      $record['ooid'] = $ooid;
      $sql = "SELECT * FROM or_order WHERE ooid = $ooid ";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getUpdateSQL($rs,$record);
      $ok = $base->dbquery($sql);   
    }  
    else
    {
      $ooid = $base->dbgetone("SELECT NEXTVAL('or_order_ooid_seq')"); 
      $record['ooid'] = $ooid;
      $sql = "SELECT * FROM or_order WHERE ooid= -1";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      $ok = $base->dbquery($sql);          
    }

    $tdk_list = $base->dbQuery("SELECT otdkid FROM perjanjian_or_order_rencana_tdk WHERE poid = $poid");
		while ( !$tdk_list->EOF )
    {
      $q = "INSERT INTO or_order_rencana_tdk(ooid,otdkid) VALUES($ooid,".$tdk_list->fields['otdkid'].")";
      $ok = $base->dbQuery($q);

      if ( !$ok )
        break;

      $tdk_list->moveNext();
    }
		
		$sql = "UPDATE or_order SET is_valid = 't' WHERE ooid = ".$ooid;
    $ok = $base->dbquery($sql); 

    $sql = "UPDATE perjanjian_operasi SET regpid = $regpid WHERE poid = ".$poid;
    if ($ok) $ok = $base->dbQuery($sql);
		# e : myTask : Button konfirmasi pasien perjanjian operasi

		//B: buat_mobile_jkn
		if($ok){
			LoadClass('modules.webservice');
			$tpr 		= new webservice($base);
			$ok	= $tpr->sub_send_jkn_ok($base,'link_regis',$poid,$regpid);
		}
		//E: buat_mobile_jkn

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
