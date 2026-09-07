<?php
/**
 * @author Luki R <luki@terakorp.com>
 * @updated Rio [Fri Jan 16 16:11:09 WIT 2004]
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class hotelservice extends modules
{
	var $tpl = "";
	var $modname = "Ruang Rawat Inap";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
	function hotelservice(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("hotelservice: base class not loaded");
	
		//run parent's constructor
		$this->modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("hotelservice: no submenu '$submenu' function");
		return $this;
	}/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
	return $this->sub_ward_information($base);

    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','images/hotel_flow.png');
				
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

		$tpl->assign(array(
		'RS NAME' => $vcompanyname,
		'RS ADDRESS' => $vcompanyaddress,
		'RS PHONE' => $vcompanyphone,
		'RS CITY' => $vcompanycity,
		'RS PROVINSI' => $vcompanyprovinsi,
		));
		
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_hotelservice($base)/*{{{*/
  {
	$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');

		$tot_verif = $base->dbGetOne("SELECT count(regpid) from regpatient where bill_status=2 and is_discharged is not true AND is_inpatient = 't'");

		$menus = array(
			$base->getLang('Dashboard Hunian')   => array('hunian.png','?mod=hotelservice&' .MYSID),
			$base->getLang('Status Hunian')   => array('hunian.png','?mod=hotelservice_occupation&' .MYSID),
			$base->getLang('Cari Pasien') => array('cari_hasil.png','?mod=hotelservice_search_patient&' .MYSID),
			//$base->getLang('Manajemen Kamar')   => array('management_kamar.png','?mod=hotelservice_manage&' .MYSID),
			//$base->getLang('Plasma Rawat Inap')   => array('plasma.png','?mod=plasma_antrian&cmd=rawat_inap&hnsid=1&' .MYSID)
            $base->getLang('Plasma Rawat Inap')   => array('plasma.png','?mod=list_plasma_rain&' .MYSID),
            $base->getLang('Jadwal Operasi')   => array('daftar_pasien_bedah.png','?mod=janji_operasi_ranap&ruang=ok&from=ranap&' .MYSID),
            $base->getLang('Laporan')   => array('report.png', array(
							$base->getLang('Laporan Catatan Perawat') => '?mod=hotelservice_ut&cmd=laporan_catatan_perawat&' .MYSID,
						)),
	    //$base->getLang('Perkiraan Tarif ina-CBG')	=> array('laporan.png','?mod=inacbg_tarif&cmd=list_perkiraan_tarif&' . MYSID),
            '<p1 style="background:#B9EDDD;font-weight:bolder;padding:10px;border:2px dashed #577D86;color:#000">'.$base->getLang('Siap Pulang').' : '.$tot_verif.'</p1>'   => array('custom_report.png','?mod=hotelservice_monitoring&cmd=verif_pulang&' . MYSID),
				     );

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

    /** lihat ketersediaan */
    function sub_view_occupation($base)/*{{{*/
    {
			$tpl  = $base->_get_tpl('view_room.html');
			$tpl->defineDynamicBlock('row');
			$colisi = $this->_get_colisi();
        
		//$base->db->debug = true;	
		// start hendri 06-05-2019 #hak kelas bpjs
		$verifikasi_bpjs = $this->get_var('verifikasi_bpjs');
		// end hendri 06-05-2019 #hak kelas bpjs
    	$regpid = $this->get_var('regpid');
    	$act    = $this->get_var('act');
			$hcid   = @intval($this->get_var('hcid',-1));
			$room_pref   = $this->get_var('room_pref');
	
    	if($act =='batalkeluar' && $hcid == 0)
    		$hcid = $base->dbgetone("select a.hcid FROM vhotel_allbed a, regpatient b WHERE a.hbid = b.current_bed_nr AND b.regpid = ".$regpid);
        if (!$hcid) $hcid = @intval($this->Q['hcid']);
        if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
        
        $sql = "SELECT class_name,hcid 
								FROM hotel_class 
								WHERE is_temp_closed='f' AND status <> '2' 
										AND COALESCE(is_aktif,'f') = 't' 
								ORDER BY hcid";//status=2 adalah untuk kelas perawatan khusus bayi 
        $rs2 = $base->dbquery($sql);
				$cb_class = $rs2->getMenu2('hcid',$hcid,true,0,true,'class="textbox"  onChange="submit();"');
				
				$sql_room = " SELECT TRIM(a.room_prefix) AS name, TRIM(a.room_prefix) AS id 
											FROM hotel_room a
												JOIN hotel_class b ON (a.hcid=b.hcid AND b.is_temp_closed='f' AND b.status <> '2' AND COALESCE(b.is_aktif,'f') = 't')
											WHERE a.is_aktif='t' AND a.is_del='f'
											GROUP BY TRIM(a.room_prefix) 
											ORDER BY TRIM(a.room_prefix)";
				$rs_room = $base->dbquery($sql_room);
				$cb_room = $rs_room->getMenu2('room_pref',$room_pref,true,0,true,'id="room_pref" onChange="submit();"');

		//static assign
        $tpl->Assign(array(
		// start hendri 06-05-2019 #hak kelas bpjs
		'VERIFIKASI_BPJS'	=> $verifikasi_bpjs,
		// end hendri 06-05-2019 #hak kelas bpjs
		'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar untuk Kelas'),
		'RUANG_/_KAMAR'    => $base->getLang('Ruang'),
		'NO._TEMPAT_TIDUR' => $base->getLang('No Tempat Tidur'),
		'No. Reg'		   => $base->getLang('No Registrasi'),
		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
		'KET'              => $base->getLang('Keterangan'),
		'Pasien_sudah_masuk_kamar'   => $base->getLang('Pasien sudah masuk kamar'),
		'Kamar_tidak_bisa_ditempati' => $base->getLang('Kamar tidak bisa ditempati'),
		'Pasien_belum_masuk_kamar'	 => $base->getLang('Pasien belum masuk kamar'),
		'Pasien_titipan'   => $base->getLang('Pasien titipan'),
		'Tutup'			   => $base->getLang('Tutup'),
		'HREF'             => 'hotelservice_view',
		'JENIS_KELAMIN'    => $base->getLang('Jenis Kelamin'),
		'NO_PASIEN'        => $base->getLang('No. Pasien'),
		'PILIH'            => $base->getLang('Lihat'),
		'pid'		       => $this->get_var('pid'),
	    'regpid'		   => $this->get_var('regpid'),
		'ROOM_CLASS'       => $cb_class,
		'ROOM'       => $cb_room,
		'VACT'             => $act,
        'extra_bed'        => $base->getLang('Tempat Tidur Tambahan'),
        'SEX' => $this->get_sex($base->dbGetOne("SELECT sex FROM person WHERE pid = {$this->get_var('pid')}")),
        'NAMA' => $this->_get_patient_name($base, $this->get_var('pid')),
        ));
				
		$addSql = ($room_pref == '' && $hcid == '-1' ) ? " AND 1=2 " : "";
		$addSql .= ($room_pref!='') ? " AND TRIM(b.room_prefix) = TRIM('$room_pref') " : "";
		$addSql .= ($hcid!='-1') ? " AND a.hcid=$hcid " : "";

		$sql = "SELECT 
					d.regpid,d.name_real,d.name_marga,d.sex,
					a.is_temp_closed AS class_closed,d.is_in_dept,a.class_name,d.is_differ,
					b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,b.is_aktif,
					c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,
					(CASE WHEN c.description IS NULL THEN c.bed_prefix ELSE c.description END) as description,
					c.is_booked,a.hcid, c.patient_in,c.is_temporary_closed as is_under_serv
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' 
                   -- AND c.is_temporary_closed='f' 
                    AND b.is_del='f' AND c.is_del='f' and b.is_aktif = 't' AND c.is_aktif = 't'
										$addSql
				ORDER BY c.hrid,c.bed_nr";
							
		$rs = $base->dbquery($sql);
        // echo "<pre>$sql</pre>";
        
        //jumlah bed terisi ::
        $sqlisi = "SELECT count(*)
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
                    AND COALESCE(b.is_aktif,'f') = 't' AND COALESCE(c.is_aktif,'f') = 't'
                    and c.status = '1'
                    and d.is_in_dept is not true";
		$rsisi = $base->dbgetone($sqlisi);
       // print_r($rsisi);
        
		if ($rs->EOF)
		{
			if ($room_pref == '' && $hcid == '-1' )
				$tpl->assign('row','<tr><td colspan="6" align="center" style="color:red;">'.$base->getLang('Kelas atau Ruangan belum ada yang dipilih.').'</td></tr>');
			else
				$tpl->assign('row','<tr><td colspan="6" align="center" style="color:blue;">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$roompre=''; $roomnr='';
		while (!$rs->EOF)
		{
		   if($rs->fields['status']=='2'){
           		 $exbed = $this->_get_tipebed($rs->fields['status']);
			if($exbed['text']!="")
			{
				$jsalert = "if(!confirm('Ini adalah BED TAMBAHAN. Lanjutkan proses?')){ return false; }";
			}
		   }else{
			$jsalert = "if(!confirm('Lanjutkan proses?')){ return false; }";
		   }
			
			if ($rs->fields['regpid'] != '') //booked
			{
				if ($rs->fields['is_in_dept']=='t') 
				{
					$col = ($rs->fields['is_differ']=='t')?4:0;
					$status = $base->getLang('Terisi');                                        
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_admit_id($rs->fields['regpid']);
			}
			else
			{
				// cek apakah untuk pasien ODC yang masuk rawat inap
				if($this->get_var('regpid')!='')
				{
					$regpid = $this->get_var('regpid');
					$is_odc = $base->dbgetone("select current_dept_nr from regpatient where regpid = ".$regpid);
				}
				
				if($is_odc == 26)
				{
        			$tpl->Assign(array(
    							'HREF'		=> 'pasien_odc_masuk_inap&regpid='.$regpid,
					));
					$col = 1;
					$img = '';
					$noreg='';
					//$status = '<a href="?mod=pasien_odc_masuk_inap_act&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.'"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
					$status = '<a href="?mod=pasien_odc_masuk_inap_act&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.'">Assign</a>';
				}
				else
				{
					$col = 1;
					$img = '';
					$noreg='';
					// kamar siap ditempati
					// start hendri 06-05-2019 #hak kelas bpjs
					$status = '<a href="#" onClick="'.$jsalert.' dopilih_kamar(\''.$rs->fields['class_name'].'\',\''.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'\','.$rs->fields['hrid'].','.$rs->fields['hbid'].','.$rs->fields['hcid'].');">Pilih</a>';
					// end hendri 06-05-2019 #hak kelas bpjs
				}
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			
			
			
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}
			
			// utk status bed belum bisa dipakai
			if ($rs->fields['is_booked']=='t' && $rs->fields['regpid'] == NULL) // lockin
			{
				$col = 3;
				$status = '';
			}
			
			// haekal
			$sqp = "select peid,nama,pid,sex 
					from perjanjian 
					where hcid=".$rs->fields['hcid']." 
					and hrid=".$rs->fields['hrid']."
					and hbid=".$rs->fields['hbid']." 
					and hcid is not null
					and date(tgl_janji) >= date(now())";
			$rp = $base->dbQuery($sqp);
			//echo $sqp.'<br>';
			if($rp->fields['peid'] != '')  //booked by perjanjian
			{
				$col = 2;
				$status = $base->getLang('Booked');	
				$rs->fields['name_real'] = $rp->fields['nama'];					
				$rs->fields['sex'] = $rp->fields['sex'];
				//$noreg = $this->get_admit_id($rp->fields['regpid']);
			}
			
			if($colisi[3]){
                //pasien sudah dipulangkan di kasir, tapi kamar belum dibereskan
                //jika kamar yang terisi, trus pasiennya dibatalkan regitrasinya maka status tidak akan masuk sini, status langsung "assign here"
                // status masuk sini jika kamar terisi, trus pasien di pulangkandi kasir
				if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Belum Siap Ditempati</a>';
            }
			else
            {
                if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty="";
            }
				
                
            						
			if($act=='edit' && $status != $base->getLang('Terisi') && !empty($status))
				$status='<a href="?mod=hotelservice_change_bed_ussage&hbid='.$rs->fields['hbid'].'&regpid='.$regpid.'" onClick="'.$jsalert.'" >Pindahkan</a>';		
			
            
			if($act=='batalkeluar' && $status != $base->getLang('Terisi') && !empty($status))
				$status='<a href="?mod=patient_bill_status&act=pilihkamarlain&kembali=yes&cmd=update&hbid='.$rs->fields['hbid'].'&regpid='.$regpid.'" onClick="'.$jsalert.'" ><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';	
			//(empty($status))?$img_empty:$status
            
            //cek jika status bedplus dan yg lain belum diisi
            //count jumlah bed yg belum terisi
            //if(($rsisi>0)&&($exbed['text']!="")) $status = '<img src="images/icon/en_assign_here_dis.gif" width="105" height="16" border="0">';
			$txt_stat = "";
			if($rs->fields['is_under_serv']=='t')
			{
				$txt_stat = "<b style='color:red;'>The Room Is Under Service</b>";	
			}
			else
			{
				if(empty($status))
				{
					$txt_stat = $img_empty;
				}
				else
				{
					$txt_stat = $status;
				}
			}



			$tpl->assignDynamic('row', array(
				'ROOMNO'   => $room_no,
				'VKELAS'   => $rs->fields['class_name'],
				'BEDNO'    => "{$rs->fields['description']} ",
				'SEXIMG'   => $img,
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'NOREG'    => $noreg,
				'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
				'VKET'     => $rs->fields['description'] . "&nbsp;",
				'BGCOL'    => $colisi[$col],
				'STATUS'   => $txt_stat,//(empty($status))?$img_empty:$status,
	//			'BEDTYPE'  => $exbed['text'],
				//				'CBEDTYPE' => $exbed['color'],
				'BEDTYPE'  => $rs->fields['status']=='2' ? ' +' : '',
				'CBEDTYPE' => $rs->fields['status']=='2' ? '#FCF2E2' : '',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
        $this->tpl = $tpl;
    }/*}}}*/

	# memasukkan pasient ODC ke rawat inap
	function sub_pasien_odc_masuk_inap_act($base)/*{{{*/
	{
		//$base->db->debug = true;

		$tpl  = $base->_get_tpl('view_brg_sedia.html');
		$regpid = $this->get_var('regpid');
		$hbid = $this->get_var('hbid');
		
		$hcid = $base->dbgetone('SELECT hcid FROM vhotel_bed WHERE hbid = '.$hbid);
		
		//echo $hcid.'<br>';

		$base->db->beginTrans();

		$sql = "UPDATE regpatient
						SET is_inpatient = true,
								current_dept_nr = 5,
								current_bed_nr = ".$hbid.",
								is_perjanjian = false,
								is_in_dept = true,
								reg_procedure = 'Langsung Rawat Inap',
								modify_id = ".$_SESSION['userdata']->pid.",
								modify_time = now(),
								reg_type = 'A',
								req_hcid = ".$hcid."
						WHERE regpid = ".$regpid;
		//echo $sql;
		$ok  = $base->dbQuery($sql);

		$sql = "UPDATE hotel_bed
				SET is_booked = true,
						start_booked = now(),
						regpid = ".$regpid."
				WHERE hbid = ".$hbid;
		//echo $sql;
		$ok  = $base->dbQuery($sql);
		
		/*-----------------DEBUG-----------------*/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		/*-----------------DEBUG-----------------*/

		if(!$ok)
		{
			$base->db->rollBackTrans();
			die('<script language="javascript">
					alert(\'Pasien gagal masuk ruangan.\');
					window.close();
				</script>');
		}
			
		$base->db->CommitTrans();
		die('<script language="javascript">
						alert(\'Pasien telah masuk ruangan.\');
						window.opener.location.replace(\'?mod=act_hotelservice_search_patient&pid=&nama=&alamat=&Submit=cari\');
						window.close();
					</script>');
			
	}/*}}}*/
	
	function sub_brg_sedia($base)/*{{{*/
	{
    // if($this->S['userdata']->pid==1)$base->db->debug = true;
		//erik 7 jan 2011
		$is_excel = $this->get_var('is_excel');
		$is_print = $this->get_var('is_print');
		$dp = new dateparse;
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
			$tpl  = $base->_get_tpl('view_brg_sedia_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else if ($is_print=='t')
		{
			if ($this->get_var('is_excel')=='t') {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=status_hunian_ranap.xls');
				$tpl  = $base->_get_tpl('view_brg_sedia_xls.html');
			} else {
				$tpl  = $base->_get_tpl('view_brg_sedia_print.html');
			}
			$tpl->defineDynamicBlock(array('row_rooms'));
		}
		else
		{
			$tpl  = $base->_get_tpl('view_brg_sedia.html');
		}
		$dt = new dateparse;
		
		$this->info_rs($base,$tpl);

		$tpl->defineDynamicBlock(array('jumlah_pasien'));
		$sql_ruangan2 = "SELECT a.room_prefix, a.room_prefix, b.class_name, b.hcid
						FROM hotel_room a
						JOIN hotel_class b ON a.hcid=b.hcid
						GROUP BY a.room_prefix, a.room_prefix, b.class_name, b.hcid
						ORDER BY a.room_prefix, b.hcid ASC";
		$ruangan2 = $base->dbquery($sql_ruangan2);
        
        
        
        
        while(!$ruangan2->EOF){
        if($ruangan2->fields['room_prefix']!='ODC'){
        $sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND b.hcid = ".$ruangan2->fields['hcid']." AND c.room_prefix  LIKE '".$ruangan2->fields['room_prefix']."%'";
                                }else{
		$sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND a.current_dept_nr = 26 ";
                                }
         $jumlah_pasien = $base->dbquery($sql_jumlah_pasien);
         $jumlah_pasien = str_replace('count','', $jumlah_pasien);                               
		$tpl->assignDynamic('jumlah_pasien',array(
			'VRUANGAN'		=>	$ruangan2->fields['room_prefix'].' - '.$ruangan2->fields['class_name'].' <br> '. $jumlah_pasien.' Orang ',
			'SID'	    => SID
			));
			$tpl->parseConcatDynamic('jumlah_pasien');
			$ruangan2->moveNext();
        
        }


        
        $tot_ruang = $base->dbgetone("SELECT count(x.id) FROM (SELECT TRIM(room_prefix) AS room_prefix,1 as id FROM hotel_room WHERE is_aktif = 't' AND is_del = 'f' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)) x");
        // $tot_bed = $base->dbGetOne("SELECT COUNT(c.hbid) FROM hotel_bed c WHERE  c.is_del = 'f' AND c.is_aktif = 't'");
        $tot_bed = $base->dbGetOne("SELECT count(c.hbid)
                FROM 	hotel_class a,hotel_room b, hotel_bed c
				LEFT JOIN (
						  	SELECT 	f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
              						g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
						  	FROM 	person f,regpatient g 
						  	WHERE 	f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid 
				WHERE 	a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' and b.is_aktif = 't' AND c.is_aktif = 't' AND a.is_aktif = 't'");
        $tot_isi = $base->dbGetOne("SELECT COUNT(a.regpid)
											FROM regpatient a
											INNER JOIN (SELECT z.hbid, y.room_prefix
												FROM hotel_class x, hotel_room y, hotel_bed z
												WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
													AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
													AND y.is_temporary_closed = 'f' AND y.is_aktif = 't'
													AND z.is_aktif = 't' AND x.is_aktif = 't') b ON b.hbid = a.current_bed_nr
											WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
												AND a.current_bed_nr NOTNULL");
        $tot_siap_pulang = $base->dbGetOne("SELECT COUNT(c.hbid)
											FROM hotel_class a,hotel_room b, hotel_bed c
	                                        LEFT JOIN (SELECT f.pid, f.sex, f.name_real, f.name_marga, g.regpid, g.current_bed_nr, g.is_inpatient,
	                                        		g.reg_date, g.is_in_dept, g.is_differ, g.bill_status, g.doctor_id, g.referrer_notes, g.req_hcid
	                    						FROM person f, regpatient g
	                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
	                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
	                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
												AND a.is_delete = 'f' AND b.is_del = 'f' AND c.is_del = 'f' AND c.is_aktif = 't'AND b.is_aktif = 't'  AND c.patient_in = 't' AND a.is_aktif = 't'");

         $tot_kosong_blm_siap = $base->dbGetOne("SELECT COUNT(c.hbid)
											FROM hotel_class a,hotel_room b, hotel_bed c
	                                        LEFT JOIN (SELECT f.pid, f.sex, f.name_real, f.name_marga, g.regpid, g.current_bed_nr, g.is_inpatient,
	                                        		g.reg_date, g.is_in_dept, g.is_differ, g.bill_status, g.doctor_id, g.referrer_notes, g.req_hcid
	                    						FROM person f, regpatient g
	                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
	                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
	                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
												AND a.is_delete = 'f' AND b.is_del = 'f' AND c.is_del = 'f' AND b.is_aktif = 't' AND c.is_aktif = 't' AND c.is_booked = 't' AND (d.is_in_dept = 'f' OR d.is_in_dept IS NULL) AND c.patient_in <> 't' AND a.is_aktif = 't'");

        $tpl->Assign(array(
        	'TOT_RUANG' => $tot_ruang,
        	'TOT_BED' => $tot_bed,
        	'TOT_ISI' => $tot_isi,
        	'TOT_SIAP' => $tot_siap_pulang,
        	'TOT_KOSONG_BLM' => $tot_kosong_blm_siap,
        	'TOT_KOSONG' => $tot_bed - ($tot_isi+$tot_siap_pulang+$tot_kosong_blm_siap),
        ));
		
		
		$tpl->defineDynamicBlock(array('row', 'legend_entry'));
		$hnsid = $this->get_var('hnsid');
		$room_id = $this->get_var('room_id');
		$stat = $this->get_var('stat');
		$tgl = $this->get_var('tgl',date('d-m-Y'));
		
		$colisi = $this->_get_colisi();

        	$legend = array(
            	array(
                	'img'  => 'images/icon/discharge.gif',
                	'desc' => $base->getLang('Pasien Keluar')
            	),
            	array(
                'img'  => 'images/icon/transfer.gif',
                'desc' =>  $base->getLang('Transfer Pasien')
            ),
            /*array(
                'img'  => 'images/detail.gif',
                'desc' =>  $base->getLang('Penata Rekening')
            ),*/
            array(
                'img'  => 'images/icon/admit.gif',
                'desc' =>  $base->getLang('Masukan Pasien ke Kamar Rawat')
            ),
            array(
                'img'  => 'images/star.gif',
                'desc' =>  $base->getLang('Pasien Siap Pulang')
            ),
            array(
                'img'  => 'images/ceklist.gif',
                'desc' =>  $base->getLang('Tagihan sudah dikonfirmasikan')
            ),
            array(
                'img'  => 'images/icon/post_discussion.gif',
                'desc' =>  $base->getLang('Rubah jadi siap pulang')
            ),
            array(
                'img'  => 'images/icon/graph.gif',
                'desc' =>  $base->getLang('Rubah jadi tidak siap pulang')
            ),		
			array(
                'img'  => 'images/icon/empty_bed.ooo.gif',
                'desc' =>  $base->getLang('Tempat Tidur Kosong Tapi Belum Siap Digunakan')
            ),	
            array(
                'img'  => 'images/icon/psn0_0_0_in.gif',
                'desc' =>  $base->getLang('Pasien siap pulang tapi masih di kamar')
            ),	
        );

        $this->assignLegend($tpl, $legend);

	    #$hcid = @intval($this->P['hcid']);
		$hcid = @intval($this->get_var('hcid'));
	    if (!$hcid) $hcid = @intval($this->Q['hcid']);
	    //if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
	    
	    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND hcid > 0 AND is_aktif = 't' ORDER BY hcid";
	    $rs2 = $base->dbquery($sql);
	    // PAVILIUN
		$sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station  ORDER BY nurse_station_name ";
		$rs = $rscb = $base->dbQuery($sql);
		//echo "hnsid = ". $hnsid;
		$cbns = $rscb->GetMenu2('hnsid',$hnsid,true,false,$size=0, $selectAttr='class="textbox"');

		$sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' AND is_del = 'f'  GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsr = $rscb = $base->dbQuery($sqlr);
		$cbroom = $rsr->GetMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id"');
		
		$gambar = $base->kcfg['url'];
		//$logo_print = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' "); // andri faj

		$rst = $base->dbquery("SELECT 'TERISI - BED SEDANG DIGUNAKAN','1' UNION ALL SELECT 'KOSONG - BED DAPAT LANGSUNG DIGUNAKAN','2' UNION ALL SELECT 'KOSONG - TAPI BELUM SIAP DIGUNAKAN','3' UNION ALL SELECT 'KOSONG - MASIH ADA PASIEN DI KAMAR','4'");
		$cbstatus = $rst->GetMenu2('stat', $stat, true, false, 0, 'class="textbox" id="stat"');

		//static assign
	    $tpl->Assign(array(
			'VGAMBAR' => $gambar,
			'CBSTATUS' => $cbstatus,
			//'RS_LOGO_PRINT' => $logo_print,
			'INFO_RUANG'	=>	$base->getLang('Informasi Ruangan'),
			'LIHAT_POS'		=> $base->getLang('Lihat Kamar'),
	        'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar untuk kelas'),
	        'RUANG_/_KAMAR'   => $base->getLang('Ruang'),
			//'NO._TEMPAT_TIDUR'   => $base->getLang('No Tempat Tidur'),
	        'NO._TEMPAT_TIDUR'   => $base->getLang('Info Tempat Tidur'),
			'KELAS_MIN'   => $base->getLang('Kelas Diminta'),
	        'NAMA_PASIEN'   => $base->getLang('Nama Pasien'),
			'TANGGAL_REG'   => $base->getLang('Tanggal Registrasi'),
			'TANGGAL_MSK'   => $base->getLang('Tanggal Masuk'),
	        'JENIS_KELAMIN' => $base->getLang('Jenis Kelamin'),
	        'NO_PASIEN'     => $base->getLang('No.RM'),
	        'PENJAMIN'      => $base->getLang('Penjamin'),
	        'PILIH'         => $base->getLang('View'),
	        #'ROOM_CLASS'  => $rs2->getMenu2('hcid',$hcid,true,false,0,'onchange="this.form.submit();" class="textbox"'),
			'ROOM_CLASS'    => $rs2->getMenu2('hcid',$hcid,true,false,0,'class="textbox" id="hcid"'),
			'PAVILIUN'		=> $cbns,
			'DOKTER'	    =>	$base->getLang('Dokter'),
			'DIAGNOSA_AWAL' => $base->getLang('Diagnosa Awal'),
	        'extra_bed'     => $base->getLang('Tempat Tidur Tambahan'),
			'INFORMASI RUANGAN' => $base->getLang('Informasi Ruangan'),
			'VTGL'	=> $tgl,
			'VDAY'	=> $dp->dayname[date('w')],
			'VPETUGAS'	=> $_SESSION['userdata']->real_name,
			'ROOM'		=> $base->getLang('Ruangan'),
			'CBROOM'	=> $cbroom,
			'VMOD'	=> $this->get_var('mod'),
			'SID'		=> MYSID,
        ));

        if ($stat == '1') {
        	$addSql = " AND d.current_bed_nr NOTNULL";
        }elseif ($stat == '2') {
        	$addSql = "AND c.is_booked = 'f' AND c.patient_in = 'f' AND c.start_booked is null";
        }elseif ($stat == '3') {
        	$addSql = " AND c.is_booked = 't' AND (d.is_in_dept = 'f' OR d.is_in_dept IS NULL) AND c.patient_in <> 't'";
        }elseif ($stat == '4') {
        	$addSql = " AND c.patient_in = 't'";
        }else{
        	$addSql = "";
        }

        // $tot_isi = $base->dbGetOne("SELECT COUNT(a.regpid)
								// 			FROM regpatient a
								// 			INNER JOIN (SELECT z.hbid, y.room_prefix
								// 				FROM hotel_class x, hotel_room y, hotel_bed z
								// 				WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
								// 					AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
								// 					AND x.hcid <> 12 AND y.is_temporary_closed = 'f' AND x.is_aktif = 't' AND y.is_aktif = 't'
								// 					AND z.is_aktif = 't') b ON b.hbid = a.current_bed_nr
								// 			WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
								// 				AND a.current_bed_nr NOTNULL");

		$sql = "SELECT 	d.req_hcid,d.pid,d.regpid,d.name_real,d.name_marga,d.sex, d.doctor_id, d.referrer_notes, 
						a.is_temp_closed AS class_closed,d.is_in_dept,d.is_differ,
						b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr, b.room_location,b.urutan,
						c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description,d.reg_date,c.start_booked,d.bill_status,a.hcid 
						,(SELECT x.nurse_station_name FROM hotel_nurse_station x WHERE x.hnsid=b.hnsid) AS paviliun
						, c.is_booked, c.bed_prefix , c.status, c.patient_in
                FROM 	hotel_class a,hotel_room b, hotel_bed c
				LEFT JOIN (
						  	SELECT 	f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
              						g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
						  	FROM 	person f,regpatient g 
						  	WHERE 	f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid 
				WHERE 	a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' and b.is_aktif = 't' AND c.is_aktif = 't' AND a.is_aktif = 't'
				".$addSql."
						--AND a.hcid=$hcid
						";
		$sql .= ($hcid>0)? " AND a.hcid=$hcid":"";
		$sql .= ($hnsid>0)? " AND b.hnsid=$hnsid":"";
		$sql .= ($room_id) ? " AND b.room_prefix = '$room_id'" : "";
		$sql .= ($is_print=='t') ? "ORDER BY b.hnsid, b.urutan, a.urutan" : "ORDER BY c.hrid,c.bed_nr";
		// echo $sql;
		// if(empty($hcid) && empty($hnsid))
			// $sql = "SELECT NULL WHERE 1=2";
		//echo "<pre>".$sql."</pre>";		
		// $this->myprint_r($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)$tpl->assign('row','');

		$roompre=''; $roomnr='';
		$no = 1;		
		while (!$rs->EOF)
		{
			$change_stat = "";
			$star = "";
			if ($rs->fields['regpid']) //booked
			{
				//start :: status transfer kamar
				/*if ($rs->fields['is_in_dept']=='t') 
				{
					$col = ($rs->fields['is_differ']=='t')?4:0;
					//sfii : display none
					$status = '	<!--	
								<a href="" onClick="NewWindow(\'?mod=patient_discharge&regpid='.$rs->fields['regpid'].'&'.SID.'\',\'kamar\',\'500\',\'300\',\'yes\');return false;">	<img src="images/icon/discharge.gif" align="absmiddle" border="0" alt="'.$base->getLang('Pasien Keluar').'"></a> 
								-->
            					<a href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hnsid='.$hnsid.'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;"><img src="images/icon/transfer.gif" align="absmiddle" border="0" alt="'.$base->getLang('Transfer Pasien').'"></a> &nbsp; 
								<!--
								<a href="?mod=kasir_lihat_tagihan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.SID.'" onCLick="popFullScreen(this.href);return false;"><img src="images/detail.gif" border="0" alt="'.$base->getLang('Lihat tagihan').'"></a>
								-->
								';
				}
				else
				{
					$col = 2;
					$status = '<a href="?mod=pasien_masuk_bed&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');"><img src="images/icon/admit.gif" align="absmiddle" width=15 height=15 border="0" alt="'.$base->getLang('Pasien Masuk').'"></a>';
					//$status = $base->getLang('Booked');
				}*/
				//end :: status transfer kamar
				
				if ($is_excel != 't') {
					if ($rs->fields['sex'] == 'f') {
						$img = '<img src="img/icons/person-female.png" alt="Laki - Laki" style="width:32px;height: 32px;">';
					}else{
						$img = '<img src="img/icons/person-male.png" alt="Laki - Laki" style="width:32px;height: 32px;">';
					}
				}
				// $img = ($is_print == 't') ? (($rs->fields['sex'] == 'f') ? '(P)' : '(L)') :  '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';				
				$noreg = '['.$this->get_medical_record_id($rs->fields['pid']).']';
				$tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
				$hourreg = explode(' ', $rs->fields['reg_date']);
				$hourreg = substr($hourreg[1],0,8);
				$tglmsk = $dt->dbtstamp2string($rs->fields['start_booked']);
				if($rs->fields['bill_status'] == 0)
				{
					$star='';
					$change_stat = '<a title="'.$base->getLang('Status Tagihan').'" href="?mod=patient_bill_status&bill_stat=0&cmd=update&regpid='.$rs->fields['regpid'].'&hnsid='.$hnsid.'&hcid='.$hcid.'&'.MYSID.'" onclick="NewWindow(this.href,\'Ubah_Status\',500,300,\'no\');return false;">
									<img src="images/icon/post_discussion.gif" border="0">
									</a>';
				}
				if($rs->fields['bill_status'] == 1)
				{
					$star='<img src="images/star.gif" border="0">';
					$change_stat = '<a title="'.$base->getLang('Status Tagihan').'" href="?mod=patient_bill_status&bill_stat=1&cmd=update&regpid='.$rs->fields['regpid'].'&hnsid='.$hnsid.'&hcid='.$hcid.'&'.MYSID.'" onclick="NewWindow(this.href,\'Ubah_Status\',500,300,\'no\');return false;">
									<img src="images/icon/graph.gif" border="0">
									</a>';
				}
				if($rs->fields['bill_status'] == 2)
				{
					$star='<img src="images/ceklist.gif" border="0">';
					$change_stat = '<a title="'.$base->getLang('Status Tagihan').'" href="?mod=patient_bill_status&bill_stat=2&cmd=update&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onclick="NewWindow(\'?mod=patient_bill_status&bill_stat=2&cmd=update&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'Ubah_Status\',500,300,\'no\');return false;">
                  <img src="images/icon/ceklist.gif" border="0">
                  </a>'; 
				}	
				
				$dt1 = strtotime($tglreg);
				$dt2 = strtotime(date('d-m-Y'));
				$diff =  abs($dt2-$dt1);
				$hari_rawat = ($diff/86400) +1 . ' Hari';
			}
			else
			{
				$col = 1;
				$img = '';
				$status = '';
				$noreg = '';
				$tglreg = '';
				$hourreg = '';
				$tglmsk = '';
				$hari_rawat = '';
			}
			// if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			// {
			// 	$room_no='';
			// }
			// else
			// {
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			// }
			
			if($is_print=='t') {
				if($lokasi_room==$rs->fields['room_location']) {
					$room_location = '';
				} else {
					$room_location = $rs->fields['room_location'];
					$lokasi_room=$rs->fields['room_location'];
				}
				$rooms[$rs->fields['urutan']] = $rs->fields['room_location'];
				
			} else {
				$rooms = array();
				$room_location = '';
			}
			
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}
			
			//~~~ Start Add by akim 20070102 ~~~
			$penjamin='';
			if ($rs->fields['regpid'] !='')
			{$sql='select a.ifirm_name from insurance_firm a,
					regpatient b where a.ifirm_id=b.ifirm_id and b.regpid='.$rs->fields['regpid'];
			$penjamin=$base->dbGetOne($sql);
			}
				
			//~~~ END  Add by akim 20070102 ~~~
			
			/*f($rs->fields['pid']!='')
				$penrek_butt = '<a href="?mod=pop_penata_rekening&cmd=patient_in_bed&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&" onclick="popFullScreen(this.href);return false;" title="'.$base->getLang('Penata Rekening').'"><img src="images/detail.gif" border="0"></a>';
			else
				$penrek_butt = '';*/
				
			// haekal			
			$sqp = "select peid,nama,pid,sex from perjanjian 
					where hcid=".$rs->fields['hcid']." 
						and hrid=".$rs->fields['hrid']."
						and hbid=".$rs->fields['hbid']." 
						and hcid is not null
						and date(tgl_janji) >= date(now())";
			$rp = $base->dbQuery($sqp);
			
			if($rp->fields['peid'] != '')  //booked by perjanjian
			{
				$col = 2;
				$status = '<a href="?mod=patient_admit&tipe=0&pid='.$rs->fields['pid'].'&did=5&d=09&m=03&y=2007&h=00&i=00&peid='.$rs->fields['peid'].'&hcid='.$rs->fields['hcid'].'&hrid='.$rs->fields['hrid'].'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');"><img src="images/icon/admit.gif" align="absmiddle" width=15 height=15 border="0" alt="'.$base->getLang('Pasien Masuk').'"></a>';
				$status = 'Booked';	
				$change_stat = $penrek_butt = '';
				$rs->fields['name_real'] = $rp->fields['nama'];					
				$rs->fields['sex'] = $rp->fields['sex'];
				//$noreg = $this->get_admit_id($rp->fields['regpid']);
			}
			
			if(($rs->fields['is_booked']=='t') && (($rs->fields['is_in_dept']=='f') || ($rs->fields['is_in_dept']==''))) {
				$bed_status = '<a href="?mod=hotelservice_bed_ussage&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onclick="NewWindow(this.href,\'Bed\',400,200,\'yes\'); return false;"><img src="images/icon/empty_bed.ooo.gif" align="absmiddle" width=15 border="0" alt="'.$base->getLang('Pasien Masuk').'"></a>';
			} else {
				$bed_status = '';
			}
			if (($rs->fields['req_hcid'] != '') && ($rs->fields['req_hcid']!=0) && ($rs->fields['req_hcid'] != $rs->fields['hcid'])){
				$sql_bed_class = "SELECT class_name FROM hotel_class WHERE hcid =".$rs->fields['req_hcid'];
				$sql_get = $base->dbgetone($sql_bed_class);
				$kelas_min = $sql_get;
			}else {
				$kelas_min = "";
			}
            
            //~~~~ icep, pasien sudah siappulang tapi masih berada di kamar (bill sudah di konfirmasi) ~~~~//
            if ($rs->fields['patient_in']=='t') 
			{
				$bed_status = '<a title="'.$base->getLang('Pasien pulang').'" href="?mod=hotelservice_bed_ussage&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onclick="NewWindow(this.href,\'Bed\',400,200,\'yes\'); return false;"><img src="images/icon/psn0_0_0_in.gif" align="absmiddle" width=15 border="0" alt="'.$base->getLang('Pasien pulang').'"></a>';
			}
			//~~~~ end icep ~~~~//
			$diag10 = '';
			if ($rs->fields['pid'] != '') {
              $sqicd10 = "SELECT b.nama, b.kode, a.is_utama
                          FROM patient_icd a, icd10 b
                          WHERE b.icdid = a.icdid AND a.regpid = ".$rs->fields['regpid'];
	            $rsicd10 = $base->dbQuery($sqicd10);

	            $mulai_icd = $br_icd = $diag10 = '';
	            while (!$rsicd10->EOF) {
	                if ($mulai_icd) $br_icd = "<br />";

	                $is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';
	                $diag10 .= $br_icd.'- '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
	                $mulai_icd = true;

	                $rsicd10->MoveNext();
	            }
			}
			
			$exbed = $this->_get_tipebed($rs->fields['status']);
            $tpl->assignDynamic('row', array(
            		'VNO'	=> $no++,
					'ROOMNO'   		=> $room_no,
					//'BEDNO'    => "{$rs->fields['bed_nr']} ",
					'BEDNO'    		=> $rs->fields['bed_prefix'],
					'SEXIMG'   		=> $img,
					'SEX'      		=> $base->getLang($this->get_sex($rs->fields['sex'])),
					'NOREG'    		=> $noreg,
					'NAMA'     		=> $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VTANGGAL_REG'  => $tglreg . ' ' . $hourreg,
					'VHARI_RAWAT'  => $hari_rawat,
					'VTANGGAL_MSK'  => $tglmsk,
					'BGCOL'    		=> $colisi[$col],
					'IDPASIEN'    	=> $rs->fields['pid'],
					'STATUS'  		=> $status.$bed_status, //.$change_stat
		            'VSTAR' 		=> $star,
					'VKELAS_MIN' 	=> $kelas_min,
					'VPENJAMIN' 	=> $penjamin,
					'VDOK'    		=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
					'VDIAG'    		=> $rs->fields['referrer_notes'],
					# 'VDIAG'    		=> $diag10,
                    'BEDTYPE'   	=> $exbed['text'],
                    'CBEDTYPE'  	=> $exbed['color'],
          			'SID' 			=> MYSID
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$save_to_excel = '<input style="display:none;"  type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=hotelservice_occupation_nh&room_id='.$room_id.'&hnsid='.$this->get_var('hnsid').'&hcid='.$this->get_var('hcid').'&stat='.$this->get_var('stat').'&Submit=Lihat&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
        //start icep 190613
        //hitung jumlah all bed
        $jml_all_beds = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                    						  	SELECT 	f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                  						g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                    						  	FROM 	person f,regpatient g 
                    						  	WHERE 	f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                    						) d ON d.current_bed_nr=c.hbid 
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND b.is_del='f' AND c.is_del='f' AND a.hcid=".$hcid);
		
        //hitung jumlah beds filled
        $jml_beds_filled = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                    						  	SELECT 	f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                  						g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                    						  	FROM 	person f,regpatient g 
                    						  	WHERE 	f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                    						) d ON d.current_bed_nr=c.hbid 
                                        LEFT JOIN (SELECT x.peid,x.hcid,x.hrid,x.hbid FROM perjanjian x WHERE  x.hcid is not null AND date(x.tgl_janji) >= date(now())  
				                        ) e ON e.hbid = c.hbid
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND ((c.is_booked='t' AND c.patient_in = 't') OR (c.is_booked='t' AND d.is_in_dept = 't' AND d.is_differ = 't') OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL)
                                        AND b.is_del='f' AND c.is_del='f' AND a.hcid =".$hcid);
        
        //hitung jumlah beds lockin
        $jml_beds_lockin = $base->dbGetOne("SELECT count(c.hbid) FROM hotel_class a,hotel_room b, hotel_bed c 
                                        LEFT JOIN (
                    						  	SELECT 	f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                                  						g.is_differ,g.bill_status, g.doctor_id, g.referrer_notes,g.req_hcid 
                    						  	FROM 	person f,regpatient g 
                    						  	WHERE 	f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
                    						) d ON d.current_bed_nr=c.hbid 
                                        WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' 
                                        AND c.is_temporary_closed = 't'
                                        AND b.is_del='f' AND c.is_del='f' AND a.hcid =".$hcid);
        //hitung jumlah empty beds
        $jml_empty_beds = $jml_all_beds - ($jml_beds_lockin + $jml_beds_filled);
        
        //end icep
		// $this->myprint_r($rooms);
		if (!empty($rooms)) {
			foreach( $rooms as $k=> $v ) {
				$tpl->assignDynamic('row_rooms',array(
					'ROOMS'	=> $v,
				));
				$tpl->parseConcatDynamic('row_rooms');
			}
		}
        
        $tpl->assign(array(
    		'EXCEL'		=> $save_to_excel,
    		'STATUS_HUNIAN_KAMAR'=>$base->getlang('Status Hunian Kamar'),
    		'Paviliun'=>$base->getlang('Paviliun'),
    		'Kelas'=>$base->getlang('Kelas'),
    		'Pasien_sudah_masuk_kamar'=>$base->getlang('Pasien sudah masuk kamar'),
    		'Kamar_tidak_bisa_ditempati'=>$base->getlang('Kamar tidak bisa ditempati'),
    		'Pasien_belum_masuk_kamar'=>$base->getlang('Pasien belum masuk kamar'),
    		'Pasien_titipan'=>$base->getlang('Pasien titipan'),
    		'Lihat'=>$base->getlang('Lihat'),
            'JML_ALL_BEDS' => $base->getlang('Jumlah seluruh tempat tidur : ').$jml_all_beds,
            'JML_EMPTY_BEDS' => $base->getlang('Jumlah tempat tidur kosong : ').$jml_empty_beds,
            'JML_BEDS_FILLED' => $base->getlang('Jumlah tempat tidur terisi : ').$jml_beds_filled,
            'JML_BEDS_LOCKIN' => $base->getlang('Jumlah tempat tidur dikunci : ').$jml_beds_lockin,
			'VURL'	=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
		));
    		$this->tpl = $tpl;
	}/*}}}*/
	
	// start : kel
	function sub_bed_ussage($base)/*{{{*/
	{
		$hbid = $this->get_var('hbid');
		$regpid = $this->get_var('regpid');
		$doAuth = $this->get_var('doAuth');	
        $patient_in = $this->get_var('patient_in');	
		
		if($doAuth!='') {			
			$pass = $this->get_var('pass');
			
			$is_auth = $base->dbgetone("select count(pid) from web_users where pid = ".$_SESSION['userdata']->pid." and login_pass = '".md5($pass)."'");
			
			if($is_auth==0)
			{
				die('<script language="javascript">
						alert(\'Autorisasi gagal.\');
						window.close();
					</script>');
			}
			
            //add icep, status pasien sudah keluar dari kamar
            if($patient_in == 'f'){
                $sqlu = "UPDATE hotel_bed
									 SET
											patient_in = 'f',
											modify_id='{$_SESSION['userdata']->pid}',
											modify_time=NOW()
									 WHERE hbid = " . $hbid;
            }else{
                $sqlu = "UPDATE hotel_bed
									 SET
											is_booked='f',
											last_booked=NOW(),
											start_booked=NULL,
											modify_id='{$_SESSION['userdata']->pid}',
											modify_time=NOW()
									 WHERE hbid = " . $hbid;
            }
			
			$base->dbQuery($sqlu);
			
			die('<script language="javascript">
					window.opener.location.reload();
					window.close();
				</script>');
		} else {
			$tpl = $base->_get_tpl('form_auth.html');
			$tpl->assign(array(
				'ACTION'	=>	'?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$hbid.'&patient_in='.$patient_in.'&'.MYSID,
				'ALERTMSG'	=>	($patient_in=='f')? $base->getLang('Pasien akan keluar dari kamar, kamar akan di bersihkan') : $base->getLang('Kamar Akan Dipersiapkan Untuk Ditempati'),
				'TITLE'		=>	$base->getLang('Autorisasi'),
				'PASSWD'	=>	$base->getLang('Password'),
				'LOGIN'		=>	$base->getLang('Submit'),
				'CLOSE'		=>	$base->getLang('Tutup'),
				'NOTE'		=>	$base->getLang('Note'),
			));			
			$this->tpl = $tpl;
		}		
	}/*}}}*/
	// end : kel
	
	
	function sub_change_bed_ussage($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$hbid = $this->get_var('hbid');
		$hcid = $base->dbgetOne('SELECT z.hcid FROM hotel_bed x, hotel_room y, hotel_class z WHERE x.hrid=y.hrid AND y.hcid=z.hcid AND x.hbid='.$hbid);	
		
		$hbid_old = $base->dbgetone("Select current_bed_nr from regpatient where regpid = ".$regpid);
		
		$regdate = $base->dbgetone("Select reg_date from regpatient where regpid = ".$regpid);
		$start_booked = $base->dbgetOne('SELECT start_booked FROM hotel_bed WHERE hbid='.$hbid_old);	
		
		if($start_booked=='')
			die("<script language='javascript'>alert('hotel_bed.start_booked kosong, harap hubungi admin.');</script>");			

		$sqlu=array();
		
		$sqlu[] = "UPDATE hotel_bed SET regpid = null,is_booked = false WHERE hbid = ".$hbid_old;				
		$sqlu[] = "UPDATE hotel_bed SET regpid = ".$regpid.",start_booked = '".$start_booked."',is_booked = true WHERE hbid = ".$hbid;
		$sqlu[] = "UPDATE regpatient SET current_bed_nr=".$hbid.", req_hcid=".$hcid." WHERE regpid = ".$regpid;
			
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = true;
		foreach ($sqlu as $k=>$v)
		{
		  if ($ok) $ok = $base->dbquery($v);
		  else break;
		  $sql = $v;
		}
		
		/* ----------------------------- DEBUG ------------------------------*/
		if($base->db->debug)
		{
			$base->db->rollBacktrans();
			die('******************************* DEBUG ***************************************');
		}
		/* ----------------------------- DEBUG ------------------------------*/
		
		if ($ok)
		{
		  $base->db->CommitTrans();
		}
		else
		{
		  $base->kcfg['soft_error'] = false;
		  $this->errmsg = $base->getLang('Kesalahan system: ') . $base->db->errormsg() . " sql: $sql";
		  $base->db->RollbackTrans();
		}
		
		die("<script language='javascript'>alert('Kamar pasien sudah di ganti.');window.opener.location.reload();window.close();</script>");		
	}	
	
	//----------------Manajemen Hotel Service------------------
	function sub_service_manage($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid==1)$base->db->debug=true;
		$tpl  = $base->_get_tpl('manage_inap.html');
		$tpl->defineDynamicBlock('row');

		$mod = $this->get_var('mod');
		if(strtolower($mod)=='crm_harga_bed'){
			$judul = 'Daftar Tarif Kelas';
			$tpl->Assign(array(
				'F_CRM' => $base->getLang(''),	
				'F_INP' => $base->getLang('none'),
			));
		}else{
			$judul = 'Manajemen Ruang Inap';
			$tpl->Assign(array(
				'F_CRM' => $base->getLang('none'),
				'F_INP' => $base->getLang(''),
			));
		}

		if (strtolower($mod) == 'hotelservice_manage')
			$tpl->Assign('F_RANAP', 'none');

		$fgid = $this->get_var('fgid',1);
		$rmonth = date('m');
		$ryear = date('Y');
		$sql_cb = "select fgname,fgid FROM firm_group order by fgid";
		$rs_cb  = $base->dbquery($sql_cb);
		$cmb    = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onChange="window.location.replace(\'?mod=crm_harga_bed&fgid=\'+document.getElementById(\'fgid\').value+\'&'.$MYSID.'\');"');		
		
		//static assign
    	$tpl->Assign(array(
		'CBFGID'  				=> $cmb,
        'FGID'   				=> $base->getLang('Group'),
		
        'MANAJEMEN_RUANG_INAP'  => $base->getLang($judul),
        'NM_KELAS'   			=> $base->getLang('Kelas'),
        'JML_RUANG'   			=> $base->getLang('Jml Ruang'),
        'JML_TMPT_TIDUR'   		=> $base->getLang('Jml Tempat Tidur'),
		'KET'   				=> $base->getLang('Keterangan'),
		'FUNGSI'   				=> $base->getLang('Fungsi'),
		'TAMBAH_KELAS'   		=> $base->getLang('Tambah Kelas'),
		'SID'					=> SID,
		'COST'					=> $base->getLang('Cost Center'),
		'JTARIF'    			=> $base->getLang('Tarif'),
        ));

		$sql = "SELECT a.urutan, a.hcid, a.class_name,
					(SELECT COUNT(b.hrid) FROM hotel_room b WHERE b.hcid = a.hcid AND b.is_del = 'f') AS jml_room,
					(SELECT COUNT(c.hbid) FROM hotel_bed c, hotel_room d WHERE d.hrid = c.hrid AND d.hcid = a.hcid AND c.is_del = 'f') AS jml_bed,
					-- COALESCE(fn_total_bed(a.hcid, NUll, $rmonth, $ryear), 0) AS jml_bed, a.description,
					(b.dcccode || '  ' || b.dccname) AS dccname, COALESCE(a.is_aktif, 'f') AS is_aktif,
					COALESCE((SELECT c.tarif FROM hotel_tarif c WHERE c.hcid = a.hcid AND c.fgid = $fgid LIMIT 1), 0) AS tarif
				FROM hotel_class a
				LEFT JOIN dept_cost_center b ON a.dccid = b.dccid
				-- WHERE a.is_temp_closed = 'f'
				ORDER BY a.urutan";
		$rs = $base->dbquery($sql);	

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		while (!$rs->EOF)
		{			
		    if(strtolower($mod)=='crm_harga_bed'){
				$kelas = $rs->fields['class_name'];
			}else{
				$kelas = '<a href="?mod=hotelservice_ruang_info_masterdata&hcid='.$rs->fields['hcid'].'"><b>'.$rs->fields['class_name'].'</b></a>';
			}

			if($rs->fields['is_aktif'] == 't')
			{
				$bgrow = '';
				$is_aktif='<A HREF="?mod=hotelservice_status_aktif_bed&fields=hotel_class&id='.$rs->fields['hcid'].'&hrid=&hcid=&hrid=&type=f&{SID}" onclick="return confirm(\''.$base->getLang('Ruang Akan di Non Aktifkan').'?\');">Set Non Aktif</A>';
			} else
			{
				$bgrow = 'class="bg-color-redLight"';
				$is_aktif='<A HREF="?mod=hotelservice_status_aktif_bed&fields=hotel_class&id='.$rs->fields['hcid'].'&hrid=&hcid=&hrid=&type=t&{SID}" onclick="return confirm(\''.$base->getLang('Ruang Akan di Aktifkan').'?\');">Set Aktif</A>';
			}
		
			$tpl->assignDynamic('row', array(
			'BGROW'		=> $bgrow,
			'VURUTAN' => $rs->fields['urutan'],
			'VTARIF'   => $this->format_money($base,$rs->fields['tarif']),
			'VHCID'   => $rs->fields['hcid'],
			'CLASS_NAME'   => $kelas,
			'VJML_RUANG'    => $rs->fields['jml_room'],
			'VJML_TMPT_TIDUR'    => (0+@intval($rs->fields['jml_bed'])),
			'DESC'    => nl2br($rs->fields['description']),
			'VCOST'    => $rs->fields['dccname'],
			
			'TARIF'    => $base->getLang('Tarif'),
			'EDIT'    => $base->getLang('Edit'),
			'DELETE'	=>	'<FONT COLOR="#C0C0C0">'.$base->getLang('Delete').'</FONT>',
			'IS_AKTIF' => $is_aktif,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	
	function sub_service_manage_ruang_info($base)/*{{{*/
	{
		//$base->db->debug = true; 
		$tpl  = $base->_get_tpl('info_ruang_inap.html');
		$tpl->defineDynamicBlock('row2');

		$hcid = $this->get_var('hcid');

		$hapus=$this->get_var('hapus');

		if($hapus=='yes'){
			$hrid = @intval($this->Q['hrid']);
			$sqlub="UPDATE hotel_bed SET is_del='t' where hrid={$hrid}";
			$rsub = $base->dbquery($sqlub);
			$sqlur="UPDATE hotel_room SET is_del='t' where hrid={$hrid}";
			$rsur = $base->dbquery($sqlur);
			///echo 'aaaaa';
		}

    	$sql = "SELECT class_name,hcid FROM hotel_class WHERE 1=1 ORDER BY hcid";
		$rs_cb = $base->dbquery($sql);		
		$cmb_hcid = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'class="textbox"');	

    	$sql = "SELECT * FROM hotel_class WHERE hcid = ".$hcid;
		$rs_class = $base->dbquery($sql);	

		//static assign
		$tpl->assign(array(
			'INFO_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
			'LIHAT_POS'			=> "".$base->getLang('Lihat kamar')."",
			'KETERSEDIAAN_KAMAR_UNTUK'	=>	$base->getLang('Ketersediaan Kamar Untuk'),
			'NM_RUANG'	=>	$base->getLang('Nama Ruangan'),
			'JUMLAH'	=>	$base->getLang('Jml Tempat Tidur'),
			'KETERANGAN'	=>	$base->getLang('Keterangan'),
			'FUNGSI'	=>	$base->getLang('Fungsi'),
			'EDIT'	=>	$base->getLang('Edit'),
			'LIHAT'	=>	$base->getLang('Lihat'),
			'KEMBALI'	=>	$base->getLang('Kembali'),		
			'TAMBAH_RUANG'	=>	$base->getLang('Tambah Ruang'),
			'HCID'	=>	$hcid,
			'CMBKELAS' => $cmb_hcid,
			'VKELAS'	=> $rs_class->fields['class_name'],
			'VSTATUSKELAS'	=> $rs_class->fields['is_aktif'] == 't' ? '' : '(TIDAK AKTIF)',
			'SID'	=>	MYSID
		));		
    

		$sql2 = "SELECT a.hrid, a.room_prefix, a.room_nr, (SELECT COUNT(b.hbid) FROM hotel_bed b WHERE b.hrid = a.hrid AND b.is_del = 'f') AS jml_bed,
					a.room_location, COALESCE(a.is_aktif, 'f') AS is_aktif, b.dcccode || ' ' || b.dccname AS cost_center
				FROM hotel_room a
				LEFT JOIN dept_cost_center b ON a.dccid = b.dccid
				WHERE a.hcid = $hcid -- AND a.is_temporary_closed = 'f' AND a.is_aktif = 't'
					AND a.is_del = 'f'
				ORDER BY a.room_nr";
		$rs2 = $base->dbquery($sql2);

		$jml_bed = 0;
		if ($rs2->EOF)
		{
			$tpl->assign('row2','');
		}
		
		/*if($rs2->fields['is_booked']=='f'){
				$del_s='<A HREF="?mod=hotelservice_bed_info&hrid='.$hrid.'&hcid='.$hcid.'&hbid='.$rs2->fields['hbid'].'&hapus=yes&{SID}" onclick="return confirm(\'Yakin akan di hapus?\');">Delete</A>';
			}else{
				$del_s='<FONT COLOR="#C0C0C0">Delete</FONT>';		
			}*/

		while (!$rs2->EOF)
		{				
			$bed=$base->dbGetOne("SELECT count(hbid) FROM hotel_bed WHERE is_booked='t' AND hrid='".$rs2->fields['hrid']."'");

			if($bed==0){
				$del_s='<A HREF="?mod=hotelservice_ruang_info&hrid=&hcid='.$hcid.'&hrid='.$rs2->fields['hrid'].'&hapus=yes&{SID}" onclick="return confirm(\''.$base->getLang('Yakin akan di hapus').'?\');">Delete</A>';
			}else{
				$del_s='<FONT COLOR="#C0C0C0">Delete</FONT>';
			}

			if($rs2->fields['is_aktif'] == 't')
			{
				$bgrow = '';
				$is_aktif='<A HREF="?mod=hotelservice_status_aktif_bed&fields=hotel_room&id='.$rs2->fields['hrid'].'&hrid=&hcid='.$hcid.'&hrid='.$rs2->fields['hrid'].'&type=f&{SID}" onclick="return confirm(\''.$base->getLang('Ruang Akan di Non Aktifkan').'?\');">Set Non Aktif</A>';
			} else 
			{
				$bgrow = 'class="bg-color-redLight"';
				$is_aktif='<A HREF="?mod=hotelservice_status_aktif_bed&fields=hotel_room&id='.$rs2->fields['hrid'].'&hrid=&hcid='.$hcid.'&hrid='.$rs2->fields['hrid'].'&type=t&{SID}" onclick="return confirm(\''.$base->getLang('Ruang Akan di Aktifkan').'?\');">Set Aktif</A>';
			}	

			$tpl->assignDynamic('row2', array(
				'BGROW'		=> $bgrow,
				'NMRUANG'   => $rs2->fields['room_prefix'].' '.$rs2->fields['room_nr'],
				'JML_TMP_TIDUR'   => $jml_bed+@intval($rs2->fields['jml_bed']),
				'DESC'   => $rs2->fields['room_location'],
				'IDROOM'   => $rs2->fields['hrid'],
				'DELETE'	=>	$del_s,
				'IDCLASS'   => $hcid,
				'IS_AKTIF' => $is_aktif,
				'VCC' => $rs2->fields['cost_center'],
			));

			$tpl->parseConcatDynamic('row2');
			$rs2->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	/**
	 * sub_service_manage_ruang_info_struktur
	 * dadan
	 * todo :
	 * Generate bed in room in each class. 
	 */
	function sub_service_manage_ruang_info_struktur($base) /*{{{*/
	{		
		$tpl = $base->_get_tpl('info_ruang_inap_struktur.html');
		$tpl->defineDynamicBlock(array('row', 'legend'));
		//die($blank);
        /**
         * Build legend.
         * Firman Wandayandi <firman@php.net>, 2004/12/27 12:52:42
         */
        $legend = array(
            array(
                'img' => 'empty_bed.gif',
                'txt' => $base->getLang('Kamar masih kosong (belum dipesan)')
            ),
            array(
                'img' => 'psn1_1_1.gif',
                'txt' => $base->getLang('Kamar telah ditempati')
            ),
            array(
                'img' => 'psn0_1_0.gif',
                'txt' => $base->getLang('Kamar telah dipesan, belum ditempati')
            ),
            array(
                'img' => 'psn1_0_1.gif',
                'txt' => $base->getLang('Kamar ditempati pasien titipan')
            )
        );

        foreach ($legend as $i => $item) {
            $separator = ($i < count($legend) - 1) ? '&nbsp;&nbsp;&nbsp;' : '';
            $tpl->assignDynamic('legend', array(
                'LEGEND_IMG' => $item['img'],
                'LEGEND_TXT' => $item['txt'],
                'LEGEND_SPR' => $separator
            ));
            $tpl->parseConcatDynamic('legend');
        }

		//set combo value
		$def     = $this->get_var('hcid');
		$sql     = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
		$rscombo = $base->dbQuery($sql);
		
		$hnsid  = $this->get_var('hnsid');
		$sql    = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
		$cb_pav = $base->dbQuery($sql);

		if ($def) {
			// Hitung Jumlah All Bed
			$jml_all_beds = $base->dbGetOne("SELECT COUNT(c.hbid)
										FROM hotel_class a,hotel_room b, hotel_bed c
                                        LEFT JOIN (SELECT f.pid, g.regpid, g.current_bed_nr, g.is_inpatient, g.is_in_dept, g.req_hcid
                    						FROM person f, regpatient g 
                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
                                        	AND b.is_del = 'f' AND c.is_del = 'f' and b.is_aktif = 't' AND a.hcid = ".$def);

			// Hitung Jumlah Beds Filled
        	$jml_beds_filled = $base->dbGetOne("SELECT COUNT(c.hbid)
        								FROM hotel_class a, hotel_room b, hotel_bed c
                                        LEFT JOIN (SELECT f.pid, g.regpid, g.current_bed_nr, g.is_inpatient, g.is_in_dept, g.is_differ, g.req_hcid
                    						FROM person f, regpatient g
                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
                                        LEFT JOIN (SELECT x.peid, x.hcid, x.hrid, x.hbid
                                        	FROM perjanjian x
                                        	WHERE x.hcid IS NOT NULL AND DATE(x.tgl_janji) >= DATE(now())) e ON e.hbid = c.hbid
                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
                                        	AND ((c.is_booked = 't' AND c.patient_in = 't') OR (c.is_booked = 't' AND d.is_in_dept = 't' AND d.is_differ = 't')
                                        		OR (c.is_booked='t' AND d.is_in_dept = 't') OR e.hbid IS NOT NULL) AND b.is_del = 'f'
                                        	AND c.is_del = 'f' AND b.is_aktif = 't' and a.hcid = ".$def);

        	// Hitung Jumlah Beds Lockin
        	$jml_beds_lockin = $base->dbGetOne("SELECT COUNT(c.hbid)
        								FROM hotel_class a, hotel_room b, hotel_bed c 
                                        LEFT JOIN (SELECT f.pid, g.regpid, g.current_bed_nr, g.is_inpatient, g.is_in_dept, g.req_hcid 
                    						FROM person f, regpatient g 
                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
                                        	AND c.is_temporary_closed = 't' AND b.is_del = 'f' AND c.is_del = 'f' and b.is_aktif = 't' AND a.hcid = ".$def);

        	// Hitung Jumlah Empty Beds
        	$jml_empty_beds = $jml_all_beds - ($jml_beds_lockin + $jml_beds_filled);
		}
		
		$tpl->assign(array(
			'LIST_HCID'			=> $rscombo->getmenu2('hcid',$def,$blank1stItem=true,$multiple=false,$size=0, $selectAttr=''),		
			'LIST_HNSID'		=> $cb_pav->getmenu2('hnsid',$hnsid,$blank1stItem=false,$multiple=false,$size=0, $selectAttr=''),
			'INFO_RUANG_INAP'	=> $base->getLang('Info Ruang Inap'),
			'KAMAR' 			=> $base->getLang('Pilih Kamar'),
			'LIHAT'				=> $base->getLang('Lihat'),
			'LIHAT_ALL'			=> $base->getLang('Lihat Semua'),
			'KEMBALI'			=> $base->getLang('Tutup'),
			'JML_ALL_BEDS' 		=> $base->getlang('Jumlah seluruh tempat tidur : ').@intval($jml_all_beds),
            'JML_EMPTY_BEDS' 	=> $base->getlang('Jumlah tempat tidur kosong : ').@intval($jml_empty_beds),
            'JML_BEDS_FILLED' 	=> $base->getlang('Jumlah tempat tidur terisi : ').@intval($jml_beds_filled),
            'JML_BEDS_LOCKIN' 	=> $base->getlang('Jumlah tempat tidur dikunci : ').@intval($jml_beds_lockin),
		));
						
		// awalnya ga kliatan apa-apa loh (gelap ah). check it below
		if($this->get_var('blankfirst')=='t')
		{
			$tpl->assign('VDISP', 'none');
			return $this->tpl = $tpl;
		}
		
		//format $hcid harus array dan minimal hcid[0] terisi
		$hcid[0] = $def;
		if($hcid[0]=="")// action for Lihat Semua
		{
			$sql = "select hcid,class_name from hotel_class where is_temp_closed='f' order by hcid";
			$rs  = $base->dbQuery($sql);
			$i = 0;
			while(!$rs->EOF)
			{
				$hcid[$i] = $rs->fields['hcid'];
				$class_name[$i] = $rs->fields['class_name'];
				$i++;
				$rs->movenext();
			}
		}
		
		$blank = $this->get_var('blankfirst');
		
		// dynamic dari template per kelas
		foreach($hcid as $k => $v)		
		{	
			$tpl->assignDynamic('row','TPL_CLASS',$this->sub_view_room($base, $v),'template');
			//$class_name = $base->dbGetOne("select class_name from hotel_class where hcid='".$v."'");
			$tpl->assignDynamic('row',array(
				'KELAS'			=> $class_name[$k],
			));
			$tpl->parseConcatDynamic('row');
		}
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	function sub_hotel_tarif($base) /*{{{*/
	{		
		$tpl = $base->_get_tpl('hotel_tarif.html');
		$fgid = $this->get_var('fgid',1);
		$hcid = $this->get_var('hcid');
							
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 	 FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onChange="window.location.replace(\'?mod=hotelservice_popup&cmd=hotel_tarif&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&hcid='.$hcid.'\');"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));

		$sql_cb = "select fgname,fgid FROM firm_group order by fgid";
		$rs_cb = $base->dbquery($sql_cb);
					
		$cmb = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onChange="window.location.replace(\'?mod=hotelservice_popup&cmd=hotel_tarif&fgid=\'+document.getElementById(\'fgid\').value+\'&periode_id=\'+document.getElementById(\'periode_id\').value+\'&hcid='.$hcid.'\');"');		
			
		$sql = "SELECT * FROM hotel_tarif WHERE fgid=".$fgid." AND hcid=".$hcid." AND periode_id=".$periode_id." ";
		$rs = $base->dbquery($sql);		
		
		//cek apakah configs_rs menggunakan tarif service
		$ceksvc = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_service_cost'");
		
		//cek apakah configs_rs menggunakan tarif dokter jaga
		$cekdrjaga = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='hotel_use_doctor_cost'");
		
		$disp='display:none';
		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);			
		if ($use_skb=='t') {$disp='';}
		
		// cek tipe tarif kamar bayi
		$tipetarifbayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");
		
		if($tipetarifbayi == 3)
			$display_bayi = '';
		else
			$display_bayi='display:none';
		
		$sales_rs = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] - $rs->fields['sales_bahp'] - $rs->fields['cost_other'];
		$sales_rs_bayi = $rs->fields['sales_rs_bayi'] - $rs->fields['cost_jp_bayi'] - $rs->fields['sales_bahp_bayi'] - $rs->fields['cost_other_bayi'];		
		
		$tpl->Assign(array(
			'TITLE'   		=> $base->getLang('Tarif Kamar'),
			'VHCID'		=> $hcid,
			
			'FGID'			=> $base->getLang('Group'),
			'CBFGID'		=> $cmb,
			
			'KELAS'			=> $base->getLang('Kelas'),
			'VNAMAKELAS'	=> $base->dbgetone('SELECT class_name FROM hotel_class WHERE hcid = '.$hcid),
			
			'TARIF'			=> $base->getLang('Tarif Kamar'),
			'VTARIF'		=> @intval($rs->fields['tarif']),
			
			'VSALES_RS'		=> @intval($sales_rs),
			'VCOST_JP'		=> @intval($rs->fields['cost_jp']),
			'VSALES_BAHP'	=> @intval($rs->fields['sales_bahp']),
			'VCOST_OTHER'	=> @intval($rs->fields['cost_other']),
			'VKSO'			=> @intval($rs->fields['kso']),
			'VUNIT_COST'	=> @intval($rs->fields['unit_cost']),
						
			'DISPASKES'		=> $disp,//($skb=='f') ? 'display:none' : '',
			'SKB'			=> $base->getLang('SKB'),
			'VSKB'			=> @intval($rs->fields['skb']),
			'IURBAYAR'		=> $base->getLang('Iur Bayar'),
			'VIURBAYAR'		=> @intval($rs->fields['tarif'] - $rs->fields['skb']),
			
			'DISPSVC'		=> ($ceksvc=='f') ? 'display:none' : '',
			'TARIFSVC'		=> $base->getLang('Tarif Service'),
			'VTARIFSVC'		=> @intval($rs->fields['tarif_service']),
			
			'DISPDRJAGA'	=> ($cekdrjaga=='f') ? 'display:none' : '',
			'TARIFDRJAGA'	=> $base->getLang('Tarif Dokter Jaga'),
			'VTARIFDRJAGA'	=> @intval($rs->fields['tarif_drjaga']),
			
			'DISPBAYI'		=> $display_bayi,
			'TARIFBAYI'		=> $base->getLang('Tarif Kamar Bayi'),
			'VTARIFBAYI'	=> @intval($rs->fields['tarif_bayi']),
			
			'VSALES_RSBAYI'		=> @intval($sales_rs_bayi),
			'VCOST_JPBAYI'		=> @intval($rs->fields['cost_jp_bayi']),
			'VSALES_BAHPBAYI'	=> @intval($rs->fields['sales_bahp_bayi']),
			'VCOST_OTHERBAYI'	=> @intval($rs->fields['cost_other_bayi']),
			'VKSOBAYI'			=> @intval($rs->fields['kso_bayi']),
			'VUNIT_COST_BAYI'	=> @intval($rs->fields['unit_cost_bayi']),
			
			'BATAL'			=> $base->getLang('Batal'),
			'SIMPAN'		=> $base->getLang('Simpan'),
			'SID'			=>	SID
        ));		
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_hotel_tarif_old031114($base) /*{{{*/
	{				
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
		
		$tarif 			= $this->get_var('tarif',0);
		$sales_rs 		= $this->get_var('sales_rs',0);
		$cost_jp 		= $this->get_var('cost_jp',0);
		$sales_bahp 	= $this->get_var('sales_bahp',0);
		$cost_other 	= $this->get_var('cost_other',0);
		$kso 			= $this->get_var('kso',0);
		
		$skb = $this->get_var('skb',0);
		$tarifsvc = $this->get_var('tarifsvc','null');
		$tarifdrjaga = $this->get_var('tarifdrjaga','null');
		
		$tarif_bayi			= $this->get_var('tarif_bayi','null');
		$sales_rs_bayi 		= $this->get_var('sales_rs_bayi',0);
		$cost_jp_bayi 		= $this->get_var('cost_jp_bayi',0);
		$sales_bahp_bayi 	= $this->get_var('sales_bahp_bayi',0);
		$cost_other_bayi 	= $this->get_var('cost_other_bayi',0);
		$kso_bayi 			= $this->get_var('kso_bayi',0);
			
		$cek = $base->dbgetone("SELECT count(htid) FROM hotel_tarif WHERE fgid = ".$fgid." AND hcid = ".$hcid);
		
		if($cek < 1)
			$sql = "INSERT INTO hotel_tarif(fgid,hcid,
											tarif,
											tarif_service,tarif_drjaga) VALUES (".$fgid.",".$hcid.",".$tarif.",".$tarifsvc.",".$tarifdrjaga.")";
		else
			$sql = "UPDATE hotel_tarif 
					SET tarif         	= ".$tarif.",
						tarif_service 	= ".$tarifsvc.",
						tarif_drjaga  	= ".$tarifdrjaga.",
						skb  			= ".$skb." ,
						tarif_bayi 		= ".$tarif_bayi."
					WHERE fgid=".$fgid." AND
						  hcid=".$hcid;
			
		$ok = $base->dbquery($sql);
		
		if(!$ok)
			die('<script language="javascript">alert("Gagal menyimpan data.");window.close();</script>');
		else
			die('<script language="javascript">alert("Data telah disimpan.");window.close();</script>');
	} /*}}}*/


	//new update cv 03-11-2014
    function sub_act_hotel_tarif($base) /*{{{*/
	{				
		//$base->db->debug = true;
        $periode_id = $this->get_var('periode_id');		
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
        $fgid 		= $this->get_var('fgid');
		$hcid 		= $this->get_var('hcid');
		
		$tarif 			= $this->get_var('tarif',0);
		$sales_rs 		= $this->get_var('sales_rs',0);
		$cost_jp 		= $this->get_var('cost_jp',0);
		$sales_bahp 	= $this->get_var('sales_bahp',0);
		$cost_other 	= $this->get_var('cost_other',0);
		$sales_rs 		= $sales_rs + $cost_jp + $sales_bahp + $cost_other;
		$kso 			= $this->get_var('kso',0);
		$unit_cost 			= $this->get_var('unit_cost',0);
				
		$skb 			= $this->get_var('skb',0);
		$tarifsvc 		= $this->get_var('tarifsvc','null');
		$tarifdrjaga 	= $this->get_var('tarifdrjaga','null');
		
		$tarif_bayi			= $this->get_var('tarif_bayi','null');
		$sales_rs_bayi 		= $this->get_var('sales_rs_bayi',0);
		$cost_jp_bayi 		= $this->get_var('cost_jp_bayi',0);
		$sales_bahp_bayi 	= $this->get_var('sales_bahp_bayi',0);
		$cost_other_bayi 	= $this->get_var('cost_other_bayi',0);
		$sales_rs_bayi 		= $sales_rs_bayi + $cost_jp_bayi + $sales_bahp_bayi + $cost_other_bayi;
		$kso_bayi 			= $this->get_var('kso_bayi',0);
		$unit_cost_bayi 			= $this->get_var('unit_cost_bayi',0);
		
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$ok = true;
        
		$cek = $base->dbgetone("SELECT count(htid) FROM hotel_tarif WHERE fgid = ".$fgid." AND hcid = ".$hcid." AND periode_id = ".$periode_id);
		
		if($cek < 1)
			$sql = "INSERT INTO hotel_tarif(fgid,hcid,
											tarif, sales_rs, cost_jp, sales_bahp, cost_other, kso,
											tarif_service,tarif_drjaga,
											tarif_bayi, sales_rs_bayi, cost_jp_bayi, sales_bahp_bayi, cost_other_bayi, kso_bayi,
											periode_id, periode_start, is_active, unit_cost, unit_cost_bayi) 
					VALUES (".$fgid.",".$hcid.",
							".$tarif.",".$sales_rs.",".$cost_jp.",".$sales_bahp.",".$cost_other.",".$kso.",
							".$tarifsvc.",".$tarifdrjaga.",
							".$tarif_bayi.",".$sales_rs_bayi.",".$cost_jp_bayi.",".$sales_bahp_bayi.",".$cost_other_bayi.",".$kso_bayi.",
							".$periode_id.", '".$periode_start."', '".$is_active."', '".$unit_cost."', '".$unit_cost_bayi."')";
		else
			$sql = "UPDATE hotel_tarif 
					SET tarif         	= ".$tarif.",
						sales_rs 		= ".$sales_rs.",
						cost_jp 		= ".$cost_jp.",
						sales_bahp 		= ".$sales_bahp.",
						cost_other 		= ".$cost_other.",
						kso 			= ".$kso.",
					
						tarif_service 	= ".$tarifsvc.",
						tarif_drjaga  	= ".$tarifdrjaga.",
						skb  			= ".$skb." ,
						
						tarif_bayi 		= ".$tarif_bayi.",
						sales_rs_bayi 	= ".$sales_rs_bayi.",
						cost_jp_bayi 	= ".$cost_jp_bayi.",
						sales_bahp_bayi = ".$sales_bahp_bayi.",
						cost_other_bayi = ".$cost_other_bayi.",
						kso_bayi 		= ".$kso_bayi.",
						unit_cost 		= ".$unit_cost.",
						unit_cost_bayi 		= ".$unit_cost_bayi."
					WHERE fgid=".$fgid." AND
						  hcid=".$hcid." AND 
						  periode_id = ".$periode_id;
		
		//echo '<pre>'.$sql.'</pre>';
		
        $logEdit = new hotelservice($base,'_dummy');
        $logEdit->Q['fgid']       = $fgid;
		$logEdit->Q['hcid']       = $hcid;
		
		$logEdit->Q['tarif']		= $tarif;
		$logEdit->Q['sales_rs']		= $sales_rs;
		$logEdit->Q['cost_jp']      = $cost_jp;
		$logEdit->Q['sales_bahp']	= $sales_bahp;
		$logEdit->Q['cost_other']	= $cost_other;
		$logEdit->Q['kso']     		= $kso;
		
		$logEdit->Q['skb']        = $skb;
		$logEdit->Q['tarifsvc']   = $tarifsvc;
        $logEdit->Q['tarifdrjaga']= $tarifdrjaga;
		
        $logEdit->Q['tarif_bayi'] 		= $tarif_bayi;
        $logEdit->Q['sales_rs_bayi'] 	= $sales_rs_bayi;
        $logEdit->Q['cost_jp_bayi'] 	= $cost_jp_bayi;
        $logEdit->Q['sales_bahp_bayi'] 	= $sales_bahp_bayi;
        $logEdit->Q['cost_other_bayi'] 	= $cost_other_bayi;
        $logEdit->Q['kso_bayi'] 		= $kso_bayi;
		
        $logEdit->Q['periode_id']		= $periode_id;
        $logEdit->Q['periode_start']	= $periode_start;
        $logEdit->Q['is_active']		= $is_active;
		
        $logEdit->Q['cek']        = $cek;
					 
		$ok = $logEdit->sub_hotel_tarif_history($base);
        
        if($ok)
            $ok = $base->dbquery($sql);
		
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            die('<script language="javascript">alert("Gagal menyimpan data.");window.close();</script>');
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
    		die('<script language="javascript">alert("Data telah disimpan.");window.close();</script>');
		} 
        
	} /*}}}*/
    
    
    /**
     * sub_hotel_tarif_history
     * proses insert data ke tabel hotel_tarif_history
     * digunakan sebagail log perubahan tarif kamar
     * @author cv 03-11-2014 , icep@terakorp.com
    */
    function sub_hotel_tarif_history($base)/*{{{*/
    {
      	$data_baru = $this->Q; 
		
		$fgid 		= $data_baru['fgid'];
		$hcid 		= $data_baru['hcid'];
		$periode_id = $data_baru['periode_id'];
				        
        if($fgid=='' || $hcid==''){
            $base->db->rollBackTrans();
            die("ERROR...");
            return false;
        }
          
		$base->db->beginTrans();
        
		$data_lama = $base->dbquery("SELECT * FROM hotel_tarif WHERE hcid = ".$hcid." AND fgid = ".$fgid." AND periode_id = ".$periode_id);
		    
		$rec = array();		
		$rec = $data_baru; 
		$rec["create_id"] 		= $_SESSION['userdata']->pid;
		// data lama
		$rec["tarif"] 			= $data_lama->fields["tarif"] ;
		$rec["tarif_service"] 	= $data_lama->fields["tarif_service"] ;
		$rec["tarif_drjaga"] 	= $data_lama->fields["tarif_drjaga"] ;
		$rec["skb"] 			= $data_lama->fields["skb"] ;
		$rec["tarif_bayi"] 		= $data_lama->fields["tarif_bayi"] ;
		$rec["cost_jp"] 		= $data_lama->fields["cost_jp"] ;
		$rec["sales_bahp"] 		= $data_lama->fields["sales_bahp"] ;
		$rec["cost_other"] 		= $data_lama->fields["cost_other"] ;
		$rec["kso"]				= $data_lama->fields["kso"] ;
		$rec["sales_rs"] 		= $data_lama->fields["sales_rs"] ;
		$rec["cost_jp_bayi"] 	= $data_lama->fields["cost_jp_bayi"] ;
		$rec["sales_bahp_bayi"] = $data_lama->fields["sales_bahp_bayi"] ;
		$rec["cost_other_bayi"] = $data_lama->fields["cost_other_bayi"] ;
		$rec["kso_bayi"] 		= $data_lama->fields["kso_bayi"] ;
		$rec["sales_rs_bayi"] 	= $data_lama->fields["sales_rs_bayi"] ;
		$rec["unit_cost"] 	= $data_lama->fields["unit_cost"] ;
		$rec["unit_cost_bayi"] 	= $data_lama->fields["unit_cost_bayi"] ;
		// data baru
		$rec["new_tarif"] 			= $data_baru["tarif"] ;
		$rec["new_tarif_service"] 	= $data_baru["tarif_service"] ;
		$rec["new_tarif_drjaga"] 	= $data_baru["tarif_drjaga"] ;
		$rec["new_skb"] 			= $data_baru["skb"] ;
		$rec["new_tarif_bayi"] 		= $data_baru["tarif_bayi"] ;
		$rec["new_cost_jp"] 		= $data_baru["cost_jp"] ;
		$rec["new_sales_bahp"] 		= $data_baru["sales_bahp"] ;
		$rec["new_cost_other"] 		= $data_baru["cost_other"] ;
		$rec["new_kso"]				= $data_baru["kso"] ;
		$rec["new_sales_rs"] 		= $data_baru["sales_rs"] ;
		$rec["new_cost_jp_bayi"] 	= $data_baru["cost_jp_bayi"] ;
		$rec["new_sales_bahp_bayi"] = $data_baru["sales_bahp_bayi"] ;
		$rec["new_cost_other_bayi"] = $data_baru["cost_other_bayi"] ;
		$rec["new_kso_bayi"] 		= $data_baru["kso_bayi"] ;
		$rec["new_sales_rs_bayi"] 	= $data_baru["sales_rs_bayi"] ;
		$rec["new_unit_cost"]				= $data_baru["unit_cost"] ;
		$rec["new_unit_cost_bayi"]				= $data_baru["unit_cost_bayi"] ;
		
		$sql = "SELECT * FROM hotel_tarif_history WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec);
		
		$ok  = $base->dbQuery($sqli);
		
		if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            return false;
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
    		return $ok;
		} 
    }/*}}}*/

	function sub_set_aktif($base)/*{{{*/
	{
		$type = $this->get_var('type');
		$hbid = $this->get_var('hbid');
		$hrid = $this->get_var('hrid');
		$hcid = $this->get_var('hcid');
		$id = $this->get_var('id');
		$fields = $this->get_var('fields');
		//sql update
		if($fields == 'hotel_bed'){
			$cek = $base->dbGetOne("SELECT count(b.hbid)
									FROM regpatient a
									INNER JOIN (SELECT z.hbid, y.hrid,x.hcid
									FROM hotel_class x, hotel_room y, hotel_bed z
									WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
									AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
									AND y.is_temporary_closed = 'f' AND y.is_aktif = 't'
									AND z.is_aktif = 't' AND x.is_aktif = 't') b ON b.hbid = a.current_bed_nr
									WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
									AND a.current_bed_nr NOTNULL AND b.hbid = ".$id);
			if ($cek > 0) {
				die("<script language='javascript'>alert('Proses Gagal ! Karena masih ada yang menempati bed ini !'); window.location.replace('?mod=hotelservice_bed_info_masterdata&hrid={$hrid}&hcid={$hcid}&SID');</script>");		
			}else{
				$sql = "UPDATE hotel_bed SET is_aktif='{$type}' WHERE hbid=$id";
			}
		}
		else if($fields == 'hotel_room'){
			$cek = $base->dbGetOne("SELECT count(b.hrid)
									FROM regpatient a
									INNER JOIN (SELECT z.hbid, y.hrid,x.hcid
									FROM hotel_class x, hotel_room y, hotel_bed z
									WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
									AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
									AND y.is_temporary_closed = 'f' AND y.is_aktif = 't'
									AND z.is_aktif = 't' AND x.is_aktif = 't') b ON b.hbid = a.current_bed_nr
									WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
									AND a.current_bed_nr NOTNULL AND b.hrid = ".$id);
			if ($cek > 0) {
				die("<script language='javascript'>alert('Proses Gagal ! Karena masih ada yang menempati ruang ini !'); window.location.replace('?mod=hotelservice_ruang_info_masterdata&hcid={$hcid}&SID');</script>");		
			}else{
				$sql = "UPDATE hotel_room SET is_aktif='{$type}' WHERE hrid=$id";
			}
		}
		else{
			$cek = $base->dbGetOne("SELECT count(b.hcid)
									FROM regpatient a
									INNER JOIN (SELECT z.hbid, y.hrid,x.hcid
									FROM hotel_class x, hotel_room y, hotel_bed z
									WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
									AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
									AND y.is_temporary_closed = 'f' AND y.is_aktif = 't'
									AND z.is_aktif = 't' AND x.is_aktif = 't') b ON b.hbid = a.current_bed_nr
									WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
									AND a.current_bed_nr NOTNULL AND b.hcid = ".$id);
			if ($cek > 0) {
				die("<script language='javascript'>alert('Proses Gagal ! Karena masih ada yang menempati kelas ini !'); window.location.replace('?mod=masterdata_kamar&hcid={$hcid}&SID');</script>");		
			}else{
				$sql = "UPDATE hotel_class SET is_aktif='{$type}' WHERE hcid=$id";
			}
		}
		$rs = $base->dbquery($sql);

		//B: websocket plasma ranap
		loadClass('modules.person.patient.plasma');
		$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
		$ws = plasma::update_dashboard_ranap($ip_nodejs, array( 'mode' => 'refresh' ));
		//E: websocket plasma ranap
		
		if($fields == 'hotel_bed')
			die("<script language='javascript'>window.location.replace('?mod=hotelservice_bed_info_masterdata&hrid={$hrid}&hcid={$hcid}&SID');</script>");	
		else if($fields == 'hotel_room')
			die("<script language='javascript'>window.location.replace('?mod=hotelservice_ruang_info_masterdata&hcid={$hcid}&SID');</script>");	
		else
			die("<script language='javascript'>window.location.replace('?mod=masterdata_kamar&hcid={$hcid}&SID');</script>");	
	}/*}}}*/	
    
    /**
     * sub_hotel_tasub_log_hotel_tarifrif_history
     * menampilkan log edit tarif kamar
     * @author cv 03-11-2014 , icep@terakorp.com
    */
    function sub_log_hotel_tarif($base) /*{{{*/
    {
        //die('undercontruction');
        $tpl = $base->_get_tpl('log_hotel_tarif.html');
        $tpl->defineDynamicBlock('row');
		$fgid        = $this->get_var('fgid');
		$hcid        = $this->get_var('hcid');
        $d = new dateparse;
        
        //XLS ATAU HTML ?
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','search'));
          $tpl->Assign('search','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=payment_kso.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd         = fopen ($filename, "r");
          $css        = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
          $this->no_format_money = true;
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        	
        
        $sql = "SELECT a.*, date(a.create_time) as tgl_edit, get_name(a.create_id) as user, b.fgname,c.class_name 
                FROM hotel_tarif_history a , firm_group b, hotel_class c
                WHERE a.fgid=b.fgid AND a.hcid=c.hcid AND a.fgid=".$fgid." AND a.hcid=".$hcid."
                ORDER BY a.create_time DESC";
    	$rs = $base->dbQuery($sql);
        
        //halaman cp 19-09-2014
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
            if($k!='row' && $k!='mod')$add_link .= "&cmd=log_hotel_tarif&".$k."=".$v;
        }
        $link .= $add_link;
        //echo $link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel)
        {
            $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
            $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF) 
            $tpl->assign('row',"<tr><td colspan='17'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
        //phpinfo();
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
	    $no =  1;
        
        while(!$rs->EOF){
            $tpl->assignDynamic('row',array(
                'vno'       => $no+$num,
                'vtgl'		=> $d->isodate2stringina($rs->fields['tgl_edit'])." / ".$d->dbtstamp2stringtime($rs->fields['create_time']),
                'vkelas'	=> $rs->fields['class_name'],
                'vgroup'    => $rs->fields['fgname'],
                'vt_kamar'  => $this->format_money($base,$rs->fields['tarif']),
                'vt_bayi'   => $this->format_money($base,$rs->fields['tarif_bayi']),
                'vt_skb'    => $this->format_money($base,$rs->fields['skb']),
                'vt_kamar_n'=> $this->format_money($base,$rs->fields['new_tarif']),
                'vt_bayi_n' => $this->format_money($base,$rs->fields['new_tarif_bayi']),
                'vt_skb_n'  => $this->format_money($base,$rs->fields['new_skb']),
                'vuser'     => $rs->fields['user'],
            )); 
            $no++;      
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }  
		$tpl->assign(array(
			'TITLE'		    => $base->getLang('Log User Edit'),
            'Tgl'	        => $base->getLang('Tanggal Edit'),
            'Kelas'	        => $base->getLang('Kelas'),
			'Group'	        => $base->getLang('Group Tarif'),
            'Tarif Kamar'   => $base->getLang('Tarif Kamar'),
			'Tarif Bayi'	=> $base->getLang('Tarif Kamar Bayi'),
			'SKB'	        => $base->getLang('SKB'),
			'New'	        => $base->getLang('Baru'),
			'User'	        => $base->getLang('User Edit'),
			'sid'		    => MYSID,
		));
        
		$this->tpl = $tpl;
    }/*}}}*/

	
	function sub_view_room($base, $hcid) /*{{{*/
	{		
		$tpl = $base->_get_tpl('struktur_all.html');
		$tpl->defineDynamicBlock('row');		
		$hnsid = $this->get_var('hnsid');
		$sql = "SELECT 	a.hrid,a.room_prefix,a.room_nr,
						(SELECT COUNT(b.hbid) FROM hotel_bed b WHERE b.hrid=a.hrid AND b.is_del='f') AS jml_bed,
						a.room_location 
				FROM hotel_room a 
				WHERE a.hcid=$hcid AND a.is_temporary_closed='f' AND a.is_del='f' and a.is_aktif = 't' ";
		#$sql .= ($hnsid>0)?" AND hnsid=".$hnsid:"";
		$sql .= " ORDER BY a.room_prefix";
		//echo "<pre>$sql</pre>";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$i = 1;
		unset($_SESSION['hrid']);
		unset($_SESSION['room_prefix']);
		unset($_SESSION['room_nr']);
		while(!$rs->EOF)
		{
			$_SESSION['hrid'][$i] = $rs->fields['hrid'];
			$_SESSION['room_prefix'][$i] = $rs->fields['room_prefix'];
			$_SESSION['room_nr'][$i] = $rs->fields['room_nr'];
			$i++;
			$rs->movenext();
		}

		//dynamic kebawah sebanyak jumlah per 4
		for($j=0;$j<$i/4;$j++)
		{
			if($_SESSION['hrid'][($j*4)+1]!='')
			{
				$room_line = $this->generate_line($base, $j);
				$tpl->assignDynamic('row','TPL_LINE', $room_line, 'template');
				$tpl->parseConcatDynamic('row');
			}
		}
		return $tpl;	
		//$this->tpl = $tpl;
	} /*}}}*/

	function generate_line($base, $j) /*{{{*/	
	{
		$tpl = $base->_get_tpl('struktur_line.html');
		$tpl->defineDynamicBlock('row');

		//dynamic ke kanan sebanyak max 4 x
		for($i=1;$i<=4;$i++)
		{
			$arr_ke = (($j*4))+$i;
			if(!empty($_SESSION['hrid'][$arr_ke]))
			{
				$tpl->assignDynamic('row','TPL_LINE',$this->generate_room($base, $arr_ke),'template');
				$tpl->parseConcatDynamic('row');
			}
		}
		return $tpl;
	} /*}}}*/
	
	function generate_room($base, $arr_ke) /*{{{*/
	{
		$tpl = $base->_get_tpl('struktur_room.html');
		$tpl->defineDynamicBlock('row');
		$d = new dateparse;
		
		$sql = "select * from hotel_bed where hrid='".$_SESSION['hrid'][$arr_ke]."' and is_del='f'";		
		$rs	 = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row','Bed '.$base->getLang('belum tersedia').''
			);
		}
		while(!$rs->EOF)		
		{
			$bed = "";
			$sql = "select a.referrer_notes,b.name_real,b.sex,a.reg_date,a.is_in_dept,a.is_differ,a.req_hcid,a.bill_status, b.pid,a.current_bed_nr,
					(	SELECT p.name_real
						FROM person p
						INNER JOIN emp e ON p.pid=e.pid
						WHERE p.pid= a.doctor_id) as doc_name,
						b.photo, b.file_ktp			
					from regpatient a, person b
					where a.current_bed_nr='".$rs->fields['hbid']."' and a.is_discharged='f' and b.pid=a.pid and b.is_dead='f'
					AND COALESCE(a.current_bed_nr,0)<>0";
			//die($sql);
			$rs3 = $base->dbQuery($sql);
				
			if(!$rs3->EOF)
			{
				//echo "INI: ".$rs3->fields['current_bed_nr'].' <br>';
				$hcid = $rs3->fields['req_hcid'];
				if ($hcid =='')
				{
					$sql = "SELECT b.hcid FROM hotel_bed a, hotel_room b WHERE a.hrid=b.hrid
					AND a.hbid=".$rs->fields['hbid'];
					$hcid = $base->dbGetOne($sql);
				}
				$alt 		= "";
				$nama  		= "".$base->getLang('Nama')." 	 : ".$rs3->fields['name_real']."<br>";
				$nomrn  	= "".$base->getLang('No.Rm')." 	 : ".$this->get_medical_record_id($rs3->fields['pid'])."<br>";
				$doctor  	= "".$base->getLang('dokter')." 	 : ".$rs3->fields['doc_name']."<br>";
				$reg_date 	= "".$base->getLang('Tanggal Masuk')." : ".$d->dbtstamp2string($rs3->fields['reg_date'])."<br>";
				$jam_masuk	= "".$base->getLang('Jam Masuk')." : ".$d->dbtstamp2stringtime($rs3->fields['reg_date'])."<br>";
				$ttp		= ($rs3->fields['is_differ']=='t')?"<br>Titip dari : ".$base->dbGetOne("select class_name from hotel_class where hcid ='".$hcid."'") :"";
								
				//cari ibu
				$sql_ibu = "SELECT a.name_real || '. ' || a.title as name_real, b.reg_date, b.no_reg, x.mompid from person a, regpatient b, mom_child x where a.pid=x.mompid AND b.regpid=x.regpid AND x.childpid=".$rs3->fields['pid'];
				
				$rs_ibu = $base->dbQuery($sql_ibu);
				if(!$rs_ibu->EOF)
				{
					$nama_ibu  	= "<br>".$base->getLang('Nama Ibu')." 	 : ".$rs_ibu->fields['name_real']."<br>";
					$nomrn_ibu  = "".$base->getLang('No.Rm Ibu')." 	 : ".$this->get_medical_record_id($rs_ibu->fields['mompid'])."<br>";
					$noreg_ibu  	= "".$base->getLang('No.Registrasi')." 	 : ".$rs_ibu->fields['no_reg']."<br>";
					$reg_date_ibu 	= "".$base->getLang('Tanggal Masuk')." : ".$d->dbtstamp2string($rs_ibu->fields['reg_date'])."<br>";
					$jam_masuk_ibu	= "".$base->getLang('Jam Masuk')." : ".$d->dbtstamp2stringtime($rs_ibu->fields['reg_date'])."<br>";
				}
				else
				{
					$nama_ibu  	= "";
					$nomrn_ibu  = "";
					$noreg_ibu  	= "";
					$reg_date_ibu 	= "";
					$jam_masuk_ibu	= "";
				}
				
				//cari bayi
				
				$sql_bayi = "SELECT a.name_real, b.reg_date, b.no_reg, x.childpid from person a, regpatient b, mom_child x where a.pid=x.childpid AND b.regpid=x.child_regpid AND x.mompid=".$rs3->fields['pid'];
				
				$rs_bayi = $base->dbQuery($sql_bayi);
				if(!$rs_bayi->EOF)
				{
					while(!$rs_bayi->EOF)
					{		
						$nama_bayi  	= "<br>".$base->getLang('Nama bayi')." 	 : ".$rs_bayi->fields['name_real']."<br>";
						$nomrn_bayi  = "".$base->getLang('No.Rm bayi')." 	 : ".$this->get_medical_record_id($rs_bayi->fields['childpid'])."<br>";
						$noreg_bayi  	= "".$base->getLang('No.Registrasi')." 	 : ".$rs_bayi->fields['no_reg']."<br>";
						$reg_date_bayi 	= "".$base->getLang('Tanggal Masuk')." : ".$d->dbtstamp2string($rs_bayi->fields['reg_date'])."<br>";
						$jam_masuk_bayi	= "".$base->getLang('Jam Masuk')." : ".$d->dbtstamp2stringtime($rs_bayi->fields['reg_date'])."<br>";
						
						$rs_bayi->movenext();
					}
				}
				else
				{
					$nama_bayi  	= "";
					$nomrn_bayi  = "";
					$noreg_bayi  	= "";
					$reg_date_bayi 	= "";
					$jam_masuk_bayi	= "";
				}
				
				
				
							
				$diag	= "".$base->getLang('Diagnosa')." : ".$rs3->fields['referrer_notes']."<br>";
				$alt   		= $alt.$nomrn.$nama.$reg_date.$jam_masuk.$ttp.$diag.$doctor.$nama_ibu.$nomrn_ibu.$noreg_ibu.$reg_date_ibu.$jam_masuk_ibu.$nama_bayi.$nomrn_bayi.$noreg_bayi.$reg_date_bayi.$jam_masuk_bayi;;
	
				//pengaruh ke namafile image
				$gender_id	= ($rs3->fields['sex']=='m')?'1':'0';
				$titip_id	= ($rs3->fields['is_differ']=='t')?'0':'1';
				$is_in_id	= ($rs3->fields['is_in_dept']=='t')?'1':'0';
				
				// 0=msh dirawat; 1=siap pulang/bill_created; 2=bill confirmaed;
				$icon = '';
				switch($rs3->fields['bill_status'])
				{
					case 0 : $icon = '';break;
					case 1 : $icon = '<img src="images/star.gif">';break;
					case 2 : $icon = '<img src="images/ceklist.gif">';break;
				}
/*				if($rs3->fields['bill_status']==0)
				{
					$icon = '<br><br>';
				}
				if($rs3->fields['bill_status']==1)
				{
					$icon = '<img src="images/star.gif"><br><br>';
				}
				if($rs3->fields['bill_status']==2)
				{
					$icon = '<img src="images/ceklist.gif"><br><br>';
				}
*/				
                //echo $rs->fields['status'];
                if($rs->fields['status']=='2') $icon .= '<img src="images/icon/plus.gif" width="15px">';
                
				$img 	= '"images/icon/psn'.$gender_id.'_'.$titip_id.'_'.$is_in_id.'.gif"';			
				//$icon  = '<img src="images/star.gif" style="display:'.$display.'"><br><br>'.
          		$icon .= "<div id='toolTipBox'></div> <img src=".$img." onMouseOver=\"toolTip('$alt','{$rs3->fields['photo']}','{$rs3->fields['file_ktp']}', this);\" onMouseOut=\"toolTip();\">";				
				$icon2 = '<div align="center">
<span id="toolTipBox" width="200"></span>
<img src="yourImage.jpg" width="237" height="197" border="0" onmouseover="toolTip(\'Place your tool tip here\',this)">
</div>';
			}
			else
			{
				$img	= "images/icon/empty_bed.gif";
				$icon  	= '';
                if($rs->fields['status']=='2') $icon .= '<img src="images/icon/plus.gif" width="15px">';
				$icon  .= "<img src=$img>";
			}
			//below is to substract the bed
			$bed .= "<li>".$icon."</li>";
			$tpl->assignDynamic('row',array(
				'VBED'		=> $bed,
			));
			$rs->movenext();
			$tpl->parseConcatDynamic('row');
		}
		$tpl->assign(array(
			'VRUANG'	=> $_SESSION['room_prefix'][$arr_ke]."&nbsp;".$_SESSION['room_nr'][$arr_ke],
		));
		return $tpl;	
	} /*}}}*/

	function sub_service_manage_bed_info($base)/*{{{*/
	{
		//die();
		$tpl  = $base->_get_tpl('info_bed_ruang_inap.html');
		$tpl->defineDynamicBlock(array('row1','row2'));
						
		$hcid = @intval($this->Q['hcid']);
		$hrid = @intval($this->Q['hrid']);
		if (!$hrid) $hrid = @intval($this->P['hrid']);
		
		$hapus=$this->get_var('hapus');
		if($hapus=='yes'){
			$hbid = @intval($this->Q['hbid']);
			$sqlu="UPDATE hotel_bed SET is_del='t' where hbid={$hbid}";
			$rsu = $base->dbquery($sqlu);
			///echo 'aaaaa';
		}

        $sql = "SELECT room_prefix||' '||room_nr as room_prefix, hrid FROM hotel_room WHERE hcid=$hcid AND is_temporary_closed='f' AND is_del='f' ORDER BY hrid";
		$rs_cb  = $base->dbquery($sql);
		$cmb_hrid = $rs_cb->getmenu2('hrid',$hrid,false,false,0,'class="textbox"');	

        $sql = "SELECT *, room_prefix||' '||room_nr as room_prefix FROM hotel_room WHERE hrid = ".$hrid;
		$rs  = $base->dbquery($sql);

		//static assign
		$tpl->assign(array(
			'INFO RUANG INAP' => $base->getLang('Iinformasi Ruang Inap'),
			'KETERSEDIAAN BED UNTUK KAMAR' => $base->getLang('Ketersediaan Bed Untuk Kamar'),
			'NO_BED'	  => $base->getLang('No Tempat Tidur'),
			'LOKASI'	  => $base->getLang('Posisi'),
			'KET'	      => $base->getLang('Keterangan'),
			'FUNGSI'	  => $base->getLang('Fungsi'),
			'EDIT'	      => $base->getLang('Edit'),
			'LIHAT'	      => $base->getLang('Lihat'),
			'KEMBALI'	  => $base->getLang('Kembali'),		
			'TAMBAH BED'  => $base->getLang('Tambah BED'),
			'IDCLASS'	  => $hcid,
			'HRID'        => $hrid,
			'CMBROOM'	  => $cmb_hrid,
			'VROOM'	  	  => $rs->fields['room_prefix'],
			'VSTATUSROOM' => $rs->fields['is_aktif'] == 't' ? '' : '(TIDAK AKTIF)',
			'SID'         => MYSID,
	        'STATUS'      => $base->getLang('Status'),
		));		
    
		$sql2 = "SELECT * from hotel_bed WHERE hrid=$hrid AND is_del='f' ORDER BY bed_nr";
		//echo "$sql2";
		$rs2 = $base->dbquery($sql2);
		$jml_bed = 0;
		if ($rs2->EOF)
		{
			$tpl->assign('row2','<tr><td colspan=10>'.$base->getLang('Data Tidak Ada').'</td></tr>');
		}
		$color_arr[0]='#EAF6EC';
		$color_arr[1]='#FFDFDF';
		$color_arr[2]='#F5F5F5';		
		$i=0;
		while (!$rs2->EOF)
		{	
			if($rs2->fields['is_booked']=='f'){
				$del_s='<A HREF="?mod=hotelservice_bed_info_masterdata&hrid='.$hrid.'&hcid='.$hcid.'&hbid='.$rs2->fields['hbid'].'&hapus=yes&{SID}" onclick="return confirm(\''.$base->getLang('Yakin akan di hapus').'?\');">Delete</A>';
			}else{
				$del_s='<FONT COLOR="#C0C0C0">Delete</FONT>';		
			}

			if ($rs2->fields['is_temporary_closed']=='f')
			{ // lockin
				$j=0; $i=2;
				//check apakah sedang digunakan
				if ($rs2->fields['is_booked']=='f') //tidak digunakan
				{
					$fungsi='<a href="?mod=hotelservice_lockin_bed&hbid='.$rs2->fields['hbid'].'&type=t&hrid='.$hrid.'&hcid='.$hcid.'&'.SID.'" onclick="return confirm(\''.$base->getLang('Bed akan diLock!').'\');">Lockin</a>';
				}
				else $fungsi='<FONT COLOR="#C0C0C0">'.$base->getLang('Lockin').'</FONT>';
				$tpl->assignDynamic('row2', array(
				'LOCKIN'   => $fungsi
				));
				
			}
			else
			{	
                // un-lockin			
				$i=1; $j=1;
				$fungsi='<a href="?mod=hotelservice_lockin_bed&hbid='.$rs2->fields['hbid'].'&type=f&hrid='.$hrid.'&hcid='.$hcid.'&'.SID.'" onclick="return confirm(\''.$base->getLang('Bed akan diUn-Lock!').'\');">Un-Lockin</a>';
				$tpl->assignDynamic('row2', array(
				'LOCKIN'   => $fungsi
				));
			}

			if($rs2->fields['is_aktif'] == 't') 
			{
				$bgrow = '';
				$is_aktif = '<a href="?mod=hotelservice_status_aktif_bed&fields=hotel_bed&id='.$rs2->fields['hbid'].'&hbid='.$rs2->fields['hbid'].'&type=f&hrid='.$hrid.'&hcid='.$hcid.'&'.SID.'" onclick="return confirm(\''.$base->getLang('Bed akan diNon Aktifkan!').'\');">Set Non Aktif</a>';
			} else
			{
				$bgrow = 'class="bg-color-redLight"';
				$is_aktif = '<a href="?mod=hotelservice_status_aktif_bed&fields=hotel_bed&id='.$rs2->fields['hbid'].'&hbid='.$rs2->fields['hbid'].'&type=t&hrid='.$hrid.'&hcid='.$hcid.'&'.SID.'" onclick="return confirm(\''.$base->getLang('Bed akan diAktifkan!').'\');">Set Aktif</a>';
			}

			$tpl->assignDynamic('row2', array(
				'BGROW' 	=> $bgrow,
				'NOBED'     => $rs2->fields['bed_nr'],
				'LOCATION'  => $base->getLang($rs2->fields['bed_location']),
				'DESC'      => $base->getLang($rs2->fields['bed_prefix']),
				'DELETE'	=> $del_s,
				'IDBED'     => $rs2->fields['hbid'],
	            'VSTATUS'   => $rs2->fields['status'],
				'IDROOM'    => $hrid,
				'BGCOLOR2'	=> $color_arr[$j],
				'BGCOLOR1'	=> $color_arr[$i],
	            'VSTATUS'   => $rs2->fields['status'],//get_jenisbed($base,$rs2->fields['status']),
	            'IS_AKTIF' => $is_aktif,
			));
			$tpl->parseConcatDynamic('row2');
			$rs2->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	///function sub_del_
	
	function sub_service_manage_edit_ruang($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('edit_profil_clas.html');
		$tpl->defineDynamicBlock('row1');

		//static assign
		$tpl->assign(array(
					'INFORMASI_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
					'RUBAH_RUANG'	=>	$base->getLang('Rubah Ruang'),
					'KELAS'	=>	$base->getLang('Kelas'),
					'NM_RUANG'	=>	$base->getLang('Ruang'),					
					'NO_RUANG'	=>	$base->getLang('Nomor Ruang'),
					'KET'	=>	$base->getLang('Keterangan'),					
					'JML_BED'	=>	$base->getLang('Jumlah Tempat Tidur'),
					'SIMPAN'	=>	$base->getLang('Simpan'),					
					'BATAL'	=>	$base->getLang('Batal'),
					'IDROOM'   => $this->Q['hrid'],
					'IDCLASS'   => $this->Q['hcid'],
					'SID'   => SID
					));
   	
		$hcid = @intval($this->Q['hcid']);
		if (!$hcid) $hcid = @intval($this->P['hcid']);
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)
		{			
			if($hcid==$rs->fields['hcid'])
			{
				$tpl->assignDynamic('row1', array('PILIH'   => ' SELECTED','VHCID' => $rs->fields['hcid']));
			}
			else
			{
				$tpl->assignDynamic('row1', array('PILIH'   => '','VHCID' => $rs->fields['hcid']));
			}
			$tpl->assignDynamic('row1', array('NMKELAS'   => $rs->fields['class_name']));			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}
		$hrid = @intval($this->Q['hrid']);
		if (!$hrid) $hrid = @intval($this->P['hrid']);
		$sql="	SELECT a.hrid,a.room_prefix,a.room_nr,a.room_location,a.hnsid,a.dccid
				,(	SELECT COUNT(b.hbid) FROM hotel_bed b 
					WHERE b.hrid=$hrid AND b.is_temporary_closed='f' AND b.is_del='f'
					) AS jml_bed , pplid_medik, pplid_keperawatan, pplid_bhp, pplid_alat, pplid_adm,pplid_kamar 
				FROM hotel_room a WHERE a.hrid=$hrid AND a.is_temporary_closed='f'";
		$rs2 = $base->dbquery($sql);
		$jml_bed = 0;

		$sqlcc = "SELECT dcccode || ' ' || dccname AS name, dccid FROM dept_cost_center ORDER BY name";
		$rscc = $base->dbQuery($sqlcc);

		$pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs2->fields['pplid_medik']);
        $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs2->fields['pplid_keperawatan']);
        $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs2->fields['pplid_bhp']);
        $pplid_alat = $this->_cb_pos_pl($base,'pplid_alat',$rs2->fields['pplid_alat']);
        $pplid_adm = $this->_cb_pos_pl($base,'pplid_adm',$rs2->fields['pplid_adm']);
		$pplid_kamar = $this->_cb_pos_pl($base,'pplid_kamar',$rs2->fields['pplid_kamar']);

		if ((!$rs2->EOF)&&(!$this->P['submit']))
		{				
			// COMBO nurse_station
			$sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
			$rsn = $base->dbQuery($sql);
			$cbn = $rsn->getMenu2('hnsid',$rs2->fields['hnsid'],false,false,0, 'class="textbox"');
			
			$tpl->assign(array(
						'VNURSE_STATION'	=> $cbn,
						'VNM_RUANG'   		=> $rs2->fields['room_prefix'],
						'VNO_RUANG' 		=> $rs2->fields['room_nr'],						
						'VDESC'   			=> $rs2->fields['room_location'],
						'VJML_BED'   		=> $jml_bed+@intval($rs2->fields['jml_bed']),
						'PESAN'				=> $base->getLang($this->pesan),
						'CBCC'				=> $rscc->getMenu2('dccid', $rs2->fields['dccid'], false, false, 0, 'class="textbox" id="dccid"'),
						'cb_tindakan_medik' => $pplid_medik,
                    	'cb_bhp' => $pplid_bhp,
                    	'cb_tindakan_perawat' => $pplid_perawat,
                    	'cb_alat' => $pplid_alat,
                    	'cb_adm' => $pplid_adm,
						'cb_kamar' => $pplid_kamar
						));
		}
		else
		{
			$tpl->assign(array(
						'VNM_RUANG'   => $this->P['nm_ruang'],
						'VNO_RUANG' => $this->P['no_ruang'],
						'VDESC'   => $this->P['desc'],
						'VJML_BED'   => $jml_bed+@intval($rs2->fields['jml_bed']),
						'PESAN'		=> $base->getLang($this->pesan),
						'CBCC'		=> $rscc->getMenu2('dccid', $this->P['dccid'], false, false, 0, 'class="textbox" id="dccid"'),
						'cb_tindakan_medik' => $pplid_medik,
                    	'cb_bhp' => $pplid_bhp,
                    	'cb_tindakan_perawat' => $pplid_perawat,
                    	'cb_alat' => $pplid_alat,
                    	'cb_adm' => $pplid_adm,
						'cb_kamar' => $pplid_kamar
						));			
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_service_manage_edit_bed($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('edit_bed.html');
		$tpl->defineDynamicBlock('row1');

		$hcid = @intval($this->Q['hcid']);
		$hrid = @intval($this->Q['hrid']);
		if (!$hrid) $hrid = @intval($this->P['hrid']);
		$hbid = @intval($this->Q['hbid']);
		if (!$hbid) $hbid = @intval($this->P['hbid']);
		//static assign
		$tpl->assign(array(
		'INFORMASI_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
		'RUBAH_BED'	=> $base->getLang('Rubah Tempat Tidur'),
		'KAMAR'	    => $base->getLang('Ruangan'),
		'NO_BED'	=> $base->getLang('No Tempat Tidur'),					
		'POSISI'	=> $base->getLang('Posisi'),
		'KET'	    => $base->getLang('Keterangan'),					
		'SIMPAN'	=> $base->getLang('Simpan'),					
		'BATAL'	    => $base->getLang('Batal'),
		'KIRI'	    => $base->getLang('Kiri'),
		'TENGAH'	=> $base->getLang('Tengah'),
		'KANAN'	    => $base->getLang('Kanan'),
        'STATUS'	=> $base->getLang('Status'),
        'Reguler'	=> $base->getLang('Reguler'),
        'Tambahan'	=> $base->getLang('Tambahan'),
		'IDROOM'    => $hrid,
		'IDCLASS'   => $hcid,
		'IDBED'     => $hbid,
		'SID'       => SID					
		));   	
                    
        $sql = "SELECT * FROM hotel_room WHERE hcid=$hcid AND is_temporary_closed='f' ORDER BY hrid";
		$rs  = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)
		{			
			if($hrid==$rs->fields['hrid'])
			{
				$tpl->assignDynamic('row1', array('PILIH'   => ' SELECTED','VHRID' => $rs->fields['hrid']));
			}
			else
			{
				$tpl->assignDynamic('row1', array('PILIH'   => '','VHRID' => $rs->fields['hrid']));
			}
			$tpl->assignDynamic('row1', array(
            'NMROOM'   => $rs->fields['room_prefix'].' '.$rs->fields['room_nr']
            ));			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}		
		$sql="SELECT * FROM hotel_bed WHERE hbid=$hbid";
		$rs2 = $base->dbquery($sql);	
		$arr_pos[0] = "left";
		$arr_pos[1] = "center";
		$arr_pos[2] = "right";
        
        //echo $rs2->fields['status'];
        for ($i=1;$i<=2;$i++)
		{
		    if ($i == $rs2->fields['status'])
			{
				$tpl->assign('check['.$i.']',' checked');
			}
			else
			{
			    $tpl->assign('check['.$i.']','');
 			}
        } 
        
		if ((!$rs2->EOF)&&(!$this->P['submit']))
		{	
			for ($i=0;$i<=2;$i++)
			{
				if ($arr_pos[$i] == $rs2->fields['bed_location'])
				{
					$tpl->assign('PILIH['.$i.']',' SELECTED');
				}
				else
				{
						$tpl->assign('PILIH['.$i.']','');
	 			}
			}
			$tpl->assign(array(						
						'VNO_BED' => $rs2->fields['bed_nr'],						
						'VDESC'   => $rs2->fields['bed_prefix'],						
						'PESAN'		=> $base->getLang($this->pesan)
						));
		}
		else
		{
			for ($i=0;$i<=2;$i++)
			{
				if ($arr_pos[$i] == $this->P['posisi'])
				{
					$tpl->assign('PILIH['.$i.']',' SELECTED');
				}
				else
				{
						$tpl->assign('PILIH['.$i.']','');
	 			}
			}
			$tpl->assign(array(
			'VNO_BED'   => $this->P['no_bed'],
			'VDESC'   => $this->P['desc'],
			'PESAN'		=> $base->getLang($this->pesan)
			));			
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_service_manage_add_bed($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('add_bed.html');
		$tpl->defineDynamicBlock('row1');

		$hcid = @intval($this->Q['hcid']);
		$hrid = @intval($this->Q['hrid']);
		if (!$hrid) $hrid = @intval($this->P['hrid']);		
		//static assign
		$tpl->assign(array(
		'INFORMASI_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
		'RUBAH_BED'	=> $base->getLang('Tambah Tempat Tidur'),
		'KAMAR'	    => $base->getLang('Ruangan'),
		'NO_BED'	=> $base->getLang('No Tempat Tidur'),					
		'POSISI'	=> $base->getLang('Posisi'),
		'KET'	    => $base->getLang('Keterangan'),					
		'SIMPAN'	=> $base->getLang('Simpan'),					
		'BATAL'	    => $base->getLang('Batal'),
		'KIRI'	    => $base->getLang('Kiri'),
		'TENGAH'	=> $base->getLang('Tengah'),
		'KANAN'	    => $base->getLang('Kanan'),
		'STATUS'	=> $base->getLang('Status'),
        'Reguler'	=> $base->getLang('Reguler'),
        'Tambahan'	=> $base->getLang('Tambahan'),
		'IDROOM'    => $hrid,
		'IDCLASS'   => $hcid,
		'IDBED'     => $hcid,
		'SID'       => SID					
		));   	
        $sql = "SELECT * FROM hotel_room WHERE hcid=$hcid AND is_temporary_closed='f' AND is_del='f' ORDER BY hrid";
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)//&&(!$this->P['submit']))
		{			
			if($hrid==$rs->fields['hrid'])
			{
				$tpl->assignDynamic('row1', array('PILIH'   => ' SELECTED','VHRID' => $rs->fields['hrid']));
			}
			else
			{
				$tpl->assignDynamic('row1', array('PILIH'   => '','VHRID' => $rs->fields['hrid']));
			}
			$tpl->assignDynamic('row1', array('NMROOM'   => $rs->fields['room_prefix'].' '.$rs->fields['room_nr']));			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}		
		$arr_pos[0] = "left";
		$arr_pos[1] = "center";
		$arr_pos[2] = "right";
		for ($i=0;$i<=2;$i++)
		{
			if ($arr_pos[$i] == $this->P['posisi'])
			{
				$tpl->assign('PILIH['.$i.']',' SELECTED');
			}
			else
			{
				$tpl->assign('PILIH['.$i.']','');
			}
		}
		$tpl->assign(array(
					'VNO_BED'   => $this->P['no_bed'],
					'VDESC'   => $this->P['desc'],
					'PESAN'		=> $base->getLang($this->pesan)
					));			
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_service_act_edit_bad($base)/*{{{*/
	{
		//batal
		if (!$this->P['batal'])
		{
			//check isi
			if ((!$this->P['no_bed'])||(!$this->P['desc']))
			{
				$this->pesan = "Isilah Form Dengan Benar";
				$this->sub_service_manage_edit_bed($base);
				return;
			}
			//update room
			$hbid = @intval($this->Q['hbid']);
			if (!$hbid) $hbid = @intval($this->P['hbid']);
			$sql = "UPDATE hotel_bed SET 
            hrid         = {$this->P['idroom']},
            bed_nr       = {$this->P['no_bed']},
            bed_location = '{$this->P['posisi']}',
            status       = '{$this->P['status']}',
            bed_prefix   = '{$this->P['desc']}' 
            WHERE hbid=$hbid";
			$base->dbquery($sql);
		}		

		$hcid = $base->dbGetone("SELECT hcid FROM hotel_room where hrid = {$this->P['idroom']}");


		
		die("<script language='javascript'>window.location.replace('?mod=hotelservice_bed_info_masterdata&hrid={$this->P['idroom']}&hcid={$hcid}&SID');</script>");
        return;	
	}/*}}}*/

	function sub_service_act_add_bad($base)/*{{{*/
	{		
		//$base->db->debug = true;
		//batal
		if (!$this->P['batal'])
		{
			//check isi
			if ((!$this->P['no_bed']))
			{
				echo "<script language='javascript'>alert('Proses simpan GAGAL dilakukan. Anda belum memasukkan no bed.');</script>";
				$this->sub_service_manage_add_bed($base);	
                return;
			}
			//cek unik hrid dan bed nr
            $cekunik = $base->dbGetOne("select count(*) 
										from hotel_bed 
										where hrid = '{$this->P['idroom']}' and bed_nr = '{$this->P['no_bed']}' AND is_del IS NOT TRUE");
			if($cekunik < 1){
                //insert
                $hbid = $base->dbGetOne("select nextval('hotel_bed_hbid_seq')");
    			$sql  = "INSERT INTO hotel_bed(hbid,hrid,bed_nr,bed_location,bed_prefix,status)
                VALUES({$hbid},{$this->P['idroom']},'{$this->P['no_bed']}','{$this->P['posisi']}','{$this->P['desc']}','{$this->P['status']}')";
    			$base->dbquery($sql);
            }else{
                //window.location.replace('index.php?mod=hotelservice_add_bed&hrid={$this->P['idroom']}&hcid{$this->P['hcid']}&".MYSID."');
                echo "<script>
                alert('Nomor tempat tidur sudah ada!!');
                </script>";
                $this->sub_service_manage_add_bed($base);	
                return;
            }
		}		

		//B: websocket plasma ranap
		loadClass('modules.person.patient.plasma');
		$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
		$ws = plasma::update_dashboard_ranap($ip_nodejs, array( 'mode' => 'refresh' ));
		//E: websocket plasma ranap

		$this->sub_service_manage_bed_info($base);	
		return;
	}/*}}}*/
	
	function sub_service_manage_add_ruang($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('add_ruang.html');
		$tpl->defineDynamicBlock('row1');

		//static assign
		$tpl->assign(array(
					'INFORMASI_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
					'RUBAH_RUANG'	=>	$base->getLang('Tambah Ruang'),
					'KELAS'	=>	$base->getLang('Kelas'),
					'NM_RUANG'	=>	$base->getLang('Ruang'),					
					'NO_RUANG'	=>	$base->getLang('Nomor Ruang'),
					'KET'	=>	$base->getLang('Keterangan'),	
					'JML_BED'	=>	$base->getLang('Jumlah Tempat Tidur'),				
					'SIMPAN'	=>	$base->getLang('Simpan'),					
					'BATAL'	=>	$base->getLang('Batal'),
					'IDCLASS'   => $this->Q['hcid'],
					'SID'   => SID
					));
   	
		$hcid = @intval($this->Q['hcid']);
		if (!$hcid) $hcid = @intval($this->P['hcid']);
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row1','');
		}
		while (!$rs->EOF)
		{			
			if($hcid==$rs->fields['hcid'])
			{
				$tpl->assignDynamic('row1', array('PILIH'   => ' SELECTED','VHCID' => $rs->fields['hcid']));
			}
			else
			{
				$tpl->assignDynamic('row1', array('PILIH'   => '','VHCID' => $rs->fields['hcid']));
			}
			$tpl->assignDynamic('row1', array('NMKELAS'   => $rs->fields['class_name']));			
			$tpl->parseConcatDynamic('row1');
			$rs->moveNext();
		}

		$sqlcc = "SELECT dcccode || ' ' || dccname AS name, dccid FROM dept_cost_center ORDER BY name";
		$rscc = $base->dbQuery($sqlcc);

		$tpl->assign(array(
				'VNM_RUANG'   => $this->P['nm_ruang'],
				'VNO_RUANG' => $this->P['no_ruang'],
				'VDESC'   => $this->P['desc'],
				'VJML_BED'   => "0",
				'PESAN'		=> $base->getLang($this->pesan),
				'CBCC'		=> $rscc->getMenu2('dccid', $this->P['dccid'], false, false, 0, 'class="textbox" id="dccid"'),
				));
			
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_service_act_add_ruang($base)/*{{{*/
	{
		//batal
		if (!$this->P['batal'])
		{
			//check isi
			if ((!$this->P['nm_ruang'])||(!$this->P['no_ruang'])||(!$this->P['desc']))
			{
				$this->pesan = "Isilah Form Dengan Benar";
				$this->sub_service_manage_add_ruang($base);
				return;
			}
			$pplid_medik = $this->get_var('pplid_medik','null');
			$pplid_keperawatan = $this->get_var('pplid_keperawatan','null');
			$pplid_bhp = $this->get_var('pplid_bhp','null');
			$pplid_alat = $this->get_var('pplid_alat','null');
			$pplid_adm = $this->get_var('pplid_adm','null');
			$pplid_kamar = $this->get_var('pplid_medik','null');
			//insert			
			$sql = "INSERT INTO hotel_room(hcid,room_prefix,room_nr,room_location,dccid, pplid_medik, pplid_keperawatan, pplid_bhp, pplid_alat, pplid_adm, pplid_kamar) VALUES({$this->P['hcid']},'{$this->P['nm_ruang']}','{$this->P['no_ruang']}','{$this->P['desc']}',{$this->P['dccid']},{$pplid_medik},{$pplid_keperawatan},{$pplid_bhp},{$pplid_alat},{$pplid_adm},{$pplid_kamar})";
			$base->dbquery($sql);
		}		
		
		$this->sub_service_manage_ruang_info($base);		
	}/*}}}*/
	
	function sub_service_act_edit_ruang($base)/*{{{*/
	{
		//batal
		if (!$this->P['batal'])
		{
			//check isi
			if ((!$this->P['nm_ruang'])||(!$this->P['no_ruang'])||(!$this->P['desc']))
			{
				$this->pesan = "Isilah Form Dengan Benar";
				$this->sub_service_manage_edit_ruang($base);
				return;
			}
			//update room
			$hrid = @intval($this->Q['hrid']);
			$pplid_medik = $this->get_var('pplid_medik','null');
			$pplid_keperawatan = $this->get_var('pplid_keperawatan','null');
			$pplid_bhp = $this->get_var('pplid_bhp','null');
			$pplid_alat = $this->get_var('pplid_alat','null');
			$pplid_adm = $this->get_var('pplid_adm','null');
			$pplid_kamar = $this->get_var('pplid_kamar','null');
			if (!$hrid) $hrid = @intval($this->P['hrid']);
			$sql = "UPDATE hotel_room SET	hcid={$this->P['hcid']},room_prefix='{$this->P['nm_ruang']}',room_nr='{$this->P['no_ruang']}',room_location='{$this->P['desc']}',hnsid={$this->P['hnsid']},dccid={$this->P['dccid']}, pplid_medik={$pplid_medik}, pplid_keperawatan={$pplid_keperawatan}, pplid_bhp={$pplid_bhp}, pplid_alat={$pplid_alat}, pplid_adm={$pplid_adm}, pplid_kamar={$pplid_kamar} WHERE hrid=$hrid";
			$base->dbquery($sql);

			//B: websocket plasma ranap
			loadClass('modules.person.patient.plasma');
			$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
			$ws = plasma::update_dashboard_ranap($ip_nodejs, array( 'mode' => 'refresh' ));
			//E: websocket plasma ranap

		}
		
		die("<script language='javascript'>window.location.replace('?mod=hotelservice_ruang_info_masterdata&hcid={$this->P['hcid']}&SID');</script>");			
	}/*}}}*/
	
    // {{{ _getCboOptionsLevel()

    /**
     * Get level combo options.
     *
     * @param object $base An instance of Base object.
     * @param int $default Default value.
     * @param int $indent Indent space.
     * @param bool $indentfirst Tell to indent first line or not.
     *
     * @return string
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/12/07 10:07:05
     */
    function _getCboOptionsLevel(&$base, $default, $indent, $indentfirst)
    {
        $total = $base->dbGetOne('SELECT COUNT(1) + 1 AS total FROM hotel_class');
        $retval = ($indentfirst) ? str_repeat(' ', 4) : '';
        for ($i = 1; $i <= $total; $i++) {
            $selected = '';
            if ($i == $default) {
                $selected = ' selected';
            }

            if ($i > 1) {
                $retval .= str_repeat(' ', $indent);
            }

            $retval .= sprintf('<option value="%1$d"%2$s>%1$d</option>'."\n", $i,
                               $selected);
        }

        return $retval;
    }

    // }}}

	function sub_service_manage_edit_kelas($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('edit_class.html');

		//static assign
		$tpl->assign(array(
			'INFORMASI_RUANG_INAP'	=>	$base->getLang('Iinformasi Ruang Inap'),
			'RUBAH_KELAS'			=>	$base->getLang('Edit Kelas'),
			'KELAS'					=>	$base->getLang('Kelas'),
			'LEVEL'                 => $base->getLang('Urutan'),
			'PREFIX'				=>	$base->getLang('Prefix'),
			'KHUSUS' 				=> $base->getLang('Kelas Khusus'),
			'DESC'					=>	$base->getLang('Keterangan'),	
			'RATE_HRG'				=>	$base->getLang('Biaya kamar'),
			'SERVICE_HRG'			=>	$base->getLang('Biaya Pelayanan'),
			'SIMPAN'				=>	$base->getLang('Simpan'),					
			'BATAL'					=>	$base->getLang('Batal'),
			'CURCOA'				=>$base->getlang('Kode Transaksi Akomodasi'),
			'OR_HRG'				=>$base->getlang('Biaya Ruang Operasi')." (OK)",
			'VK_HRG'				=>$base->getlang('Biaya Kamar Bersalin')." (VK) ",
			'VKE_HRG'				=>$base->getlang('Biaya Kamar Bersalin Eksekutif')."(VKE)",
			'DRJAGA_HRG'			=>$base->getlang('Biaya Dokter Ruangan / Hari'),
			'JPCOA'					=>$base->getlang('Kode Transaksi Jasa Pelayanan'),
			
			'COA'					=>$base->getlang('COA'),
			'COAJP'					=>$base->getlang('COA JP'),
			'COABAHP'				=>$base->getlang('COA BAHP'),
			'COAOTHER'				=>$base->getlang('COA OTHER'),
			'COSTC'					=>$base->getlang('Cost Center'),
			
			'Ya'					=>$base->getlang('ya'),
			'Tidak'					=>$base->getlang('tidak'),
			'UM'  					=>$base->getLang('Umum'),
			'PER'					=>$base->getLang('Perusahaan'),
			'KAP'					=>$base->getLang('Kapasitas'),
  
			'ASKES'					=> $base->getLang('Askes'),
			'KSPKT'					=> $base->getLang('Tarif Kesepakatan'),
			'SKB'					=> $base->getLang('Tarif SKB'),
  
			'SID'   				=> MYSID
		));
   	
		$hcid = @intval($this->Q['hcid']);
		if (!$hcid) $hcid = @intval($this->P['hcid']);
		$sql = "SELECT * FROM hotel_class WHERE hcid=$hcid AND is_temp_closed='f'";
		$rs = $base->dbquery($sql);

		$vis_icu_f = 'checked';
		$vis_icu_t = '';
		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$cmbcoa = $coa->getMenu2("coaid",$rs->fields['coaid'],false,false,0,'class="textbox"');

		$coa->moveFirst();

		$cmbcoa_paket = $coa->getMenu2("coaid_paket",$rs->fields['coaid_paket'],true,false,0,'class="textbox"');
				
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$cmbcoajp = $coa->getMenu2("coaid_cost_jp",$rs->fields['coaid_cost_jp'],false,false,0,'class="textbox"');
		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$cmbcoabahp = $coa->getMenu2("coaid_sales_bahp",$rs->fields['coaid_sales_bahp'],false,false,0,'class="textbox"');
		
		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$cmbcoaother = $coa->getMenu2("coaid_cost_other",$rs->fields['coaid_cost_other'],false,false,0,'class="textbox"');

		$class_allianz = $base->dbquery("SELECT class_name,claid
								FROM class_allianz
								WHERE status = 'active'
								ORDER BY claid");
					
		$cmbcla = $class_allianz->getMenu2("claid",$rs->fields['claid'],false,false,0,'class="textbox"');
				
		$tpl->assign(array(
			'CMBCOA'   		=> $cmbcoa,
			'CMBCOAJP'   	=> $cmbcoajp,
			'CMBCOABAHP'   	=> $cmbcoabahp,
			'CMBCOAOTHER'   => $cmbcoaother,
			'VCOA_PAKET'	=> $cmbcoa_paket,
			'CMBCLA'		=> $cmbcla
 		));
		
		if ((!$rs->EOF)&&(!$this->P['submit']))
		{				
			$vis_icu_f = $vis_icu_t = '';
			if ($rs->fields['is_icu'] == 't') {
				$vis_icu_t = 'checked';
			} else {
				$vis_icu_f = 'checked';
			}
			
			$vis_spesial_class_f = $vis_spesial_class_t = '';
			if ($rs->fields['special_class'] == 't') {
	//			$vis_icu_t = 'checked';
				$vis_spesial_class_t = 'checked';
			} else {
	//			$vis_icu_f = 'checked';
				$vis_spesial_class_f = 'checked';
			}

			$tpl->assign(array(
				'VNM_KELAS'   		=> $rs->fields['class_name'],
				'VCBO_LEVEL'    	=> $this->_getCboOptionsLevel($base,
									  $rs->fields['urutan'],
										  10, false),
				'VPREFIX' 			=> $rs->fields['roomprefix'],						
				'VIS_ICU_T' 		=> $vis_icu_t,
				'VIS_ICU_F' 		=> $vis_icu_f,
				'VIS_SPECIAL_CLASS_T' 		=> $vis_spesial_class_t,
				'VIS_SPECIAL_CLASS_F' 		=> $vis_spesial_class_f,
				'VDESC'   			=> $rs->fields['description'],
				'VHARGA'   			=> number_format($rs->fields['stdprice'],0,',',''),
				'VHARGA_P'   		=> number_format($rs->fields['stdprice_p'],0,',',''),
				'VHARGA_SERVICE'   	=> number_format($rs->fields['service_price'],0,',',''),
				'VHARGA_SERVICE_P'  => number_format($rs->fields['service_price_p'],0,',',''),
				'VOR_PRICE'   		=> number_format($rs->fields['or_price'],0,',',''),
				'VOR_PRICE_P'   	=> number_format($rs->fields['or_price_p'],0,',',''),
				'VVK_PRICE'   		=> number_format($rs->fields['vk_price'],0,',',''),
				'VVK_PRICE_P'   	=> number_format($rs->fields['vk_price_p'],0,',',''),
				'VVKE_PRICE'   		=> number_format($rs->fields['vke_price'],0,',',''),
				'VVKE_PRICE_P'   	=> number_format($rs->fields['vke_price_p'],0,',',''),
				'VDRJAGA_PRICE'   	=> number_format($rs->fields['drjaga_price'],0,',',''),
				'VDRJAGA_PRICE_P'   => number_format($rs->fields['drjaga_price_p'],0,',',''),

				'VSTDPRICE_KSPKT'	=> number_format($rs->fields['stdprice_kspkt'],0,',',''),
				'VSTDPRICE_SKB'		=> number_format($rs->fields['stdprice_skb'],0,',',''),

				'IDCLASS'   		=> $rs->fields['hcid'],
				'VKAP'  			=>$rs->fields['kapasitas'],
				'PESAN'				=> $base->getLang($this->pesan),
				'VSERVICE'			=> $rs->fields['service_code'],

				'VIS_CRITICAL_CARE_T'	=> ($rs->fields['is_critical_care'] == 't') ? 'checked' : '',
				'VIS_CRITICAL_CARE_F'	=> ($rs->fields['is_critical_care'] == 'f') ? 'checked' : '',
			));
		}
		else
		{
			$vis_icu_f = $vis_icu_t = '';
			if ($this->P['is_icu'] == 't') {
				$vis_icu_t = 'checked';
			} else {
				$vis_icu_f = 'checked';
			}

			if ($rs->fields['special_class'] == 't') {
				//$vis_icu_t = 'checked';
				$vis_spesial_class_t = 'checked';
			} else {
				//$vis_icu_f = 'checked';
				$vis_spesial_class_f = 'checked';
			}

			$tpl->assign(array(
				'VNM_KELAS'   	=> $this->P['nm_kelas'],
                'VCBO_LEVEL'    => $this->_getCboOptionsLevel($base,
																$rs->fields['urutan'],
																10, false),
				'VPREFIX' 		=> $this->P['prefix'],
				'VIS_SPECIAL_CLASS_T' 		=> $vis_spesial_class_t,
				'VIS_SPECIAL_CLASS_F' 		=> $vis_spesial_class_f,
				'VIS_ICU_T' 	=> $vis_icu_t,
				'VIS_ICU_F' 	=> $vis_icu_f,
				'VDESC'   		=> $this->P['desc'],
				'VHARGA'   		=> $this->P['harga'],
				'VHARGA_P'   		=> $this->P['harga_p'],
				'VHARGA_SERVICE'=> $this->P['harga_service'],
				'VOR_PRICE'   	=> $this->P['or_price'],
				'VVK_PRICE'   	=> $this->P['vk_price'],
				'VDRJAGA_PRICE' => $this->P['drjaga_price'],
				'IDCLASS'   	=> $rs->fields['hcid'],
				'VSERVICE'			=> $this->P['service_code'],
				'VKAP'  		=>$this->P['kap'],
				'PESAN'			=> $base->getLang($this->pesan),
			));			
		}

		$gmtid_akomodasi = $rs->fields['gmtid_akomodasi'];
		$gmtid_pelayanan = $rs->fields['gmtid_pelayanan'];
		$dccid = $rs->fields['dccid'];
		
		$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans";
		$rs4 = $base->dbquery($sql4);
		$tpl->assign('SCURCOA', $rs4->getMenu2('gmtid_akomodasi',$gmtid_akomodasi,false,false,0, 'class="textbox"'));
		$rs4->moveFirst();
		$tpl->assign('SJPCOA', $rs4->getMenu2('gmtid_pelayanan',$gmtid_pelayanan,false,false,0, 'class="textbox"'));
		
		$sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
		$rs4 = $base->dbquery($sql4);
		$tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_service_act_edit_kelas($base)/*{{{*/
	{
		//$base->db->debug = true;
		//batal
		if (!$this->P['batal'])
		{
			
			//check isi
			if ((!$this->P['nm_kelas'])||(!$this->P['prefix'])||(!$this->P['desc'])/*||(!$this->P['harga'])*/)
			{
				$this->pesan = $base->getLang("Isilah Form Dengan Benar");
				$this->sub_service_manage_edit_kelas($base);
				return;
			}
			//check harga
			/*var_dump(@intval($this->P['harga']));
			if (!@intval($this->P['harga']))
			{
				$this->pesan = "Rate Harga Harus diisi dengan karakter Angka";
				$this->P['harga'] = 0;
				$this->sub_service_manage_edit_kelas($base);
				return;
			}*/

			//update
			$hcid = @intval($this->Q['hcid']);

			$data['roomprefix']			= $this->P['prefix'];
			$data['class_name']			= $this->P['nm_kelas'];
            $data['urutan']             = $this->P['urutan'];
			$data['description']		= $this->P['desc'];
			$data['stdprice']			= @intval($this->get_var('harga',0));
			$data['gmtid_akomodasi']	= $this->P['gmtid_akomodasi'];
			$data['service_price']		= @intval($this->get_var('harga_service',0));
			$data['gmtid_pelayanan']	= $this->P['gmtid_pelayanan'];
			$data['or_price']			= @intval($this->get_var('or_price',0));
			$data['vk_price']			= @intval($this->get_var('vk_price',0));
			$data['vke_price']			= @intval($this->get_var('vke_price',0));
			$data['drjaga_price']		= @intval($this->get_var('drjaga_price',0));
			$data['stdprice_p']			= @intval($this->get_var('harga_p',0));
			$data['service_price_p']	= @intval($this->get_var('harga_service_p',0));
			$data['or_price_p']			= @intval($this->get_var('or_price_p',0));
			$data['vk_price_p']			= @intval($this->get_var('vk_price_p',0));
			$data['vke_price_p']		= @intval($this->get_var('vke_price_p',0));
			$data['drjaga_price_p']		= @intval($this->get_var('drjaga_price_p',0));
			$data['stdprice_kspkt']		= @intval($this->get_var('stdprice_kspkt',0));
			$data['stdprice_skb']		= @intval($this->get_var('stdprice_skb',0));
			$data['is_icu']				= $this->P['is_icu'];
			$data['kapasitas']			= @intval($this->P['kap']);
			$data['dccid']				= @intval($this->P['dccid']);
			$data['special_class']		= $this->P['is_special_class'];	
			
			$data['coaid']				= $this->P['coaid'];	
			$data['coaid_cost_jp']		= $this->P['coaid_cost_jp'];	
			$data['coaid_sales_bahp']	= $this->P['coaid_sales_bahp'];	
			$data['coaid_cost_other']	= $this->P['coaid_cost_other'];	
			$data['coaid_paket']	= $this->P['coaid_paket'];	
			$data['is_critical_care']	= $this->P['is_critical_care'];	
			$data['claid']	= $this->P['claid'];
			$data['service_code']	= $this->P['service_code'];	
					
			//update			
			$sql = "select * from hotel_class where hcid='$hcid'";
			$rs  = $base->dbQuery($sql);
			$sqlu= $base->db->getUpdateSql($rs,$data);
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok  = $base->dbQuery($sqlu);
			
			if($base->db->debug == true){
				$base->db->rollBackTrans();
				die("DEBUG 23");
			}
			
			if(!$ok)
			{
				$base->db->rollBackTrans();
			}
			else
			{
				$base->db->commitTrans();
			}
			$base->kcfg['soft_error'] = false;
	
				
		}		
		//$this->sub_service_manage($base);		
		die("<script language='javascript'>document.location='?mod=masterdata_kamar&".MYSID."';</script>");
	}/*}}}*/

	function sub_service_manage_add_kelas($base)/*{{{*/
	{
		$tpl  = $base->_get_tpl('add_class_fix.html');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE
								ORDER BY coacode");
					
		$cmbcoa = $coa->getMenu2("coaid",'5453',false,false,0,'class="textbox"');

		$coa->moveFirst();

		$cmbcoa_paket = $coa->getMenu2("coaid_paket",'',true,false,0,'class="textbox"');
		

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                                                                FROM gl_coa
                                                                WHERE coacode LIKE '4%' AND allow_post=TRUE
                                                                ORDER BY coacode");

		$cmbcoajp = $coa->getMenu2("coaid_cost_jp",'4590',false,false,0,'class="textbox"');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
														FROM gl_coa
														WHERE coacode LIKE '4%' AND allow_post=TRUE
														ORDER BY coacode");

		$cmbcoabahp = $coa->getMenu2("coaid_sales_bahp",'6140',false,false,0,'class="textbox"');

		$coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
														FROM gl_coa
														WHERE coacode LIKE '4%' AND allow_post=TRUE
														ORDER BY coacode");

		$cmbcoaother = $coa->getMenu2("coaid_cost_other",'4578',false,false,0,'class="textbox"');

		$class_allianz = $base->dbquery("SELECT class_name,claid
								FROM class_allianz
								WHERE status = 'active'
								ORDER BY claid");
					
		$cbmcla = $class_allianz->getMenu2("claid",true,false,0,'class="textbox"');

		$tpl->assign(array(
			'CMBCOA'        => $cmbcoa,
			'CMBCOAJP'      => $cmbcoajp,
			'CMBCOABAHP'    => $cmbcoabahp,
			'CMBCOAOTHER'   => $cmbcoaother,
			'VCOA_PAKET'    => $cmbcoa_paket,
			'CMBCLA'		=> $cbmcla
		));


		//static assign
		$tpl->assign(array(
			'INFORMASI_RUANG_INAP'	=>	$base->getLang('Informasi Ruang Inap'),
			'RUBAH_KELAS'			=>	$base->getLang('Tambah Kelas'),
			'KELAS'					=>	$base->getLang('Kelas'),
			'LEVEL'     			=> 	$base->getLang('Urutan'),
			'VCBO_LEVEL'    		=> 	$this->_getCboOptionsLevel($base, $rs->fields['urutan'], 10, false),
			'PREFIX'				=>	$base->getLang('Prefix'),
			'DESC'					=>	$base->getLang('Keterangan'),	
			'RATE_HRG'				=>	$base->getLang('Biaya Kamar'),
			'OR_HRG'				=>	$base->getlang('Biaya Ruang Operasi')." (OK) ",
			'VK_HRG'				=>	$base->getlang('Biaya Kamar Bersalin')." (VK) ",
			'VKE_HRG'				=>	$base->getlang('Biaya Kamar Bersalin Eksekutif')."(VKE) ",
			'SERVICE_HRG'			=>	$base->getLang('Biaya Pelayanan'),
			'DRJAGA_HRG'			=>	$base->getlang('Biaya Dokter Ruangan / Hari'),
			'SIMPAN'				=>	$base->getLang('Simpan'),					
			'BATAL'					=>	$base->getLang('Batal'),
			'UM'  					=>	$base->getLang('Umum'),
			'PER'					=>	$base->getLang('Perusahaan'),
			'SID'   				=> MYSID,
			'VNM_KELAS'   			=> $this->P['nm_kelas'],
			'VPREFIX' 				=> $this->P['prefix'],
			'VDESC'   				=> $this->P['desc'],
			'VHARGA'   				=> $this->get_var('harga',0),
			'VOR_PRICE'   			=> $this->get_var('or_price',0),
			'VVK_PRICE'   			=> $this->get_var('vk_price',0),
			'VVKE_PRICE'   			=> $this->get_var('vke_price',0),
			'VDRJAGA_PRICE'   		=> $this->get_var('drjaga_price',0),
			'VHARGA_SERVICE'   		=> $this->get_var('harga_service',0),
			'VHARGA_P'   			=> $this->get_var('harga_p',0),
			'VOR_PRICE_P'   		=> $this->get_var('or_price_p',0),
			'VVK_PRICE_P'   		=> $this->get_var('vk_price_p',0),
			'VVKE_PRICE_P'   		=> $this->get_var('vke_price_p',0),
			'VDRJAGA_PRICE_P'   	=> $this->get_var('drjaga_price_p',0),
			'VHARGA_SERVICE_P'   	=> $this->get_var('harga_service_p',0),
			'VKAP'					=>$this->get_var('kap',0),
			'VSERVICE'				=> $this->get_var('service_code', ''),
			'PESAN'					=> $base->getLang($this->pesan),
			'CURCOA'				=>$base->getLang('Kode Transaksi Akomodasi'),
			'JPCOA'					=>$base->getLang('Kode Transaksi Jasa Pelayanan'),
			'COSTC'					=>$base->getlang('Cost Center'),
			'KAP'					=>$base->getLang('Kapasitas'),
			'CMBCOA'   				=> $cmbcoa,
			'VCOA_PAKET'		    => $cmbcoa_paket
		));


					
		$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans";
		$rs4 = $base->dbquery($sql4);
		$tpl->assign('SCURCOA', $rs4->getMenu2('gmtid_akomodasi',$coaid,false,false,0, 'class="textbox"'));

		$rs4->moveFirst();
		$tpl->assign('SJPCOA', $rs4->getMenu2('gmtid_pelayanan',$coaid_service,false,false,0, 'class="textbox"'));
		$dccid = $rs->fields['dccid'];
	
		$sql4 = "SELECT dcccode||' '||dccname,dccid FROM dept_cost_center";
		$rs4 = $base->dbquery($sql4);
		$tpl->assign('VCOSTC', $rs4->getMenu2('dccid',$dccid,false,false,0, 'class="textbox"'));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_service_manage_act_add_kelas($base)/*{{{*/
	{
		//batal
        $base->kcfg['soft_error'] = true;
        #$base->db->debug = true;
		
		$harga = @floatval($this->P['harga']);
		//var_dump($harga);
		if (!$this->P['batal'])
		{
			//check isi
			if ((!$this->P['nm_kelas'])||(!$this->P['prefix'])||(!$this->P['desc'])/*||(!$this->P['harga'])||(!$this->P['harga_service'])*/)
			{
				$this->pesan = "Isilah Form Dengan Benar";
				$this->sub_service_manage_add_kelas($base);
				return;
			}
			//check harga
			/*if (!@floatval($harga))
			{
				$this->pesan = "Rate Harga Harus diisi dengan karakter Angka";
				$this->P['harga'] = "";
				$this->sub_service_manage_edit_kelas($base);
				return;
			}*/

		//set data to insert
		$data['roomprefix']			= $this->P['prefix'];
		$data['class_name']			= $this->P['nm_kelas'];
		$data['urutan']         = $this->P['urutan'];
		$data['description']		= $this->P['desc'];
		$data['stdprice']			  = @intval($this->get_var('harga',0));
		$data['gmtid_akomodasi']= $this->P['gmtid_akomodasi'];
		$data['service_price']	= @intval($this->get_var('harga_service',0));
		$data['gmtid_pelayanan']= $this->P['gmtid_pelayanan'];
		$data['or_price']			  = @intval($this->get_var('or_price',0));
		$data['vk_price']			  = @intval($this->get_var('vk_price',0));
		$data['vke_price']			= @intval($this->get_var('vke_price',0));
		$data['drjaga_price']		= @intval($this->get_var('drjaga_price',0));
		$data['stdprice_p']			= @intval($this->get_var('harga_p',0));
		$data['service_price_p']= @intval($this->get_var('harga_service_p',0));
		$data['or_price_p']			= @intval($this->get_var('or_price_p',0));
		$data['vk_price_p']			= @intval($this->get_var('vk_price_p',0));
		$data['vke_price_p']		= @intval($this->get_var('vke_price_p',0));
		$data['drjaga_price_p']	= @intval($this->get_var('drjaga_price_p',0));
		$data['kapasitas']	    = @intval($this->P['kap']);
		$data['dccid']	    = @intval($this->P['dccid']);
		$data['coaid_paket']	    = $this->P['coaid_paket'];


		$data['coaid']                          = $this->P['coaid'];
		$data['coaid_cost_jp']          = $this->P['coaid_cost_jp'];
		$data['coaid_sales_bahp']       = $this->P['coaid_sales_bahp'];
		$data['coaid_cost_other']       = $this->P['coaid_cost_other'];

		$data['claid']	= $this->P['claid'];
		$data['service_code']	= $this->P['service_code'];

				
		//insert			
		$sql = "select * from hotel_class where 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli= $base->db->getInsertSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok  = $base->dbQuery($sqli);
		
		if($base->db->debug == true ) {
			$base->db->rollBackTrans();
			die("DEBUG 23");
		}
		
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		//$this->sub_service_manage($base);
		die("<script language='javascript'>document.location='?mod=hotelservice_manage&".MYSID."';</script>");

	}		
/*
      	$stdr		=@intval($this->get_var('harga',0));
		$data['or_price'] 	= @intval($this->get_var('or_price',0));
		$data['vk_price'] 	= @intval($this->get_var('vk_price',0));
		$data['drjaga_price'] = @intval($this->get_var('drjaga_price',0));
      	$data['service'] 	= @intval($this->get_var('harga_service',0));
      	$data['or_price_p'] = @intval($this->get_var('or_price_p',0));
		$data['vk_price_p'] = @intval($this->get_var('vk_price_p',0));
		$data['drjaga_price_p'] = @intval($this->get_var('drjaga_price_p',0));
      	$data['service_p'] 	= @intval($this->get_var('harga_service_p',0));
      	$data['stdr_p']		=@intval($this->get_var('harga_p',0));


			$sql = "INSERT INTO 
        hotel_class (roomprefix,class_name,description,stdprice,gmtid_akomodasi,service_price,
            gmtid_pelayanan,or_price,vk_price,drjaga_price,stdprice_p,service_price_p,or_price_p,vk_price_p,drjaga_price_p) 
        VALUES('{$this->P['prefix']}','{$this->P['nm_kelas']}','{$this->P['desc']}',{$stdr},{$this->P['gmtid_akomodasi']},
            {$service},{$this->P['gmtid_pelayanan']},{$or_price},{$vk_price},{$drjaga_price},{$stdr_p},{$service_p},
            {$or_price_p},{$vk_price_p},{$drjaga_price_p})";
			$base->dbquery($sql);
				
*/
	}/*}}}*/

	function sub_lockin_bed($base)/*{{{*/
	{
		$type = $this->get_var('type');
		$hbid = $this->get_var('hbid');
		$hrid = $this->get_var('hrid');
		$hcid = $this->get_var('hcid');
		//sql update
		$sql = "UPDATE hotel_bed SET is_temporary_closed='{$type}' WHERE hbid=$hbid";
		$rs = $base->dbquery($sql);
		
		die("<script language='javascript'>window.location.replace('?mod=hotelservice_bed_info&hrid={$hrid}&hcid={$hcid}&SID');</script>");	
	}/*}}}*/
	
    //------------------Pilihan untuk menampilkan plasma antrian rain-----------
    //@author icep terakorp 31-05-12
    // digunakan untuk menampilkan pilihan paviliun dll sebelum plasma di tampilkan
	function sub_show_plasma($base)/*{{{*/
	{
        $tpl = $base->_get_tpl('list_show_plasma_hotelservice.html');		
		
		// PAVILIUN
	    $sql = "SELECT nurse_station_name,hnsid FROM hotel_nurse_station ORDER BY nurse_station_name";
	    $rs = $rscb = $base->dbQuery($sql);
        $cbns = $rscb->GetMenu2('hnsid',$hnsid,true,false,$size=0, $selectAttr='class="textbox" id="hnsid"');
		
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Show Plasma Rawat Inap'),
					'PAVILIUN' => $base->getLang('Bagian'),
                    'SHOW' => $base->getLang('View'),
					'VPAVILIUN' => $cbns,
                    'MYSID' => MYSID,
					));	
		
		$this->tpl = $tpl;
	}	/*}}}*/
    
	//------------------search patient hotel service-----------
	function sub_search_patient($base)/*{{{*/
	{
		//$base->db->debug=1;
		$tpl = $base->_get_tpl('patient_search_hotelservice.html');		

		$mod = $this->get_var('mod');
		//assign static
		$tpl->defineDynamicBlock(array('jumlah_pasien'));
		
		$sql = "SELECT ifirm_name,ifirm_id 
				FROM insurance_firm 
				WHERE is_penjamin = true AND
					  ifirm_id IN (SELECT ifirm_id FROM regpatient WHERE is_discharged IS NOT TRUE AND is_inpatient = TRUE)
				ORDER BY ifirm_name";
		$penjamin = $base->dbquery($sql);
        
        //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_aktif = 't' ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
		
		//menampilkan ruangan by rino 
		#$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room WHERE is_aktif = 't' AND is_del = 'f' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);

		// Show DPJP By Rahmat 05-08-2016
		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbquery($sqld);

		# start update menampilkan ruangan by isal - 23 maret 2020
		# update dari project CGC
        $sql_ruangan = "SELECT a.room_prefix, a.room_prefix
                            FROM hotel_room a
                            WHERE a.is_aktif = 't' AND a.is_del = 'f'
                            GROUP BY a.room_prefix
                            ORDER BY a.room_prefix ASC";
		$ruangan = $base->dbquery($sql_ruangan);
		
        
        $sql_ruangan2x = "SELECT a.room_prefix, a.room_prefix
                            FROM hotel_room a
                            GROUP BY a.room_prefix
                            ORDER BY a.room_prefix ASC";

        $sql_ruangan2 = "SELECT a.room_prefix, a.room_prefix, b.class_name, b.hcid
						FROM hotel_room a
						JOIN hotel_class b ON a.hcid=b.hcid
						GROUP BY a.room_prefix, a.room_prefix, b.class_name, b.hcid
						ORDER BY a.room_prefix, b.hcid ASC";
		$ruangan2 = $base->dbquery($sql_ruangan2);
        
        
        
        
        while(!$ruangan2->EOF){
        if($ruangan2->fields['room_prefix']!='ODC'){
        $sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND b.hcid = ".$ruangan2->fields['hcid']." AND c.room_prefix  LIKE '".$ruangan2->fields['room_prefix']."%'";
                                }else{
		$sql_jumlah_pasien = "SELECT count(a.regpid) FROM regpatient a 
                                LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
                                LEFT JOIN hotel_room c ON d.hrid=c.hrid
                                LEFT JOIN hotel_class b ON (c.hcid=b.hcid),person e  
                                WHERE a.pid=e.pid AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
                                AND a.is_discharged='f' AND a.current_dept_nr = 26 ";
                                }
         $jumlah_pasien = $base->dbquery($sql_jumlah_pasien);
         $jumlah_pasien = str_replace('count','', $jumlah_pasien);                               
		$tpl->assignDynamic('jumlah_pasien',array(
			'VRUANGAN'		=>	$ruangan2->fields['room_prefix'].' - '.$ruangan2->fields['class_name'].' <br> '. $jumlah_pasien.' Orang ',
			'SID'	    => SID
			));
			$tpl->parseConcatDynamic('jumlah_pasien');
			$ruangan2->moveNext();
        
        }
        # end update menampilkan ruangan by isal - 23 maret 2020

		$critical = $base->dbQuery("SELECT '[ALL]', '' UNION ALL
			SELECT 'Ya', 't' UNION ALL
			SELECT 'Tidak', 'f'");
		$cb_critical = $critical->getMenu2('is_critical_care', $this->get_var('is_critical_care'), false, false, 0, 'class="textbox"');

		$tpl->assign(array(
					'TITLE'			=> $base->getLang('Cari Pasien'),
					'VMOD'			=> $mod == 'hotelservice_search_patient' || $mod == 'act_hotelservice_search_patient' ? 'act_hotelservice_search_patient' : 'act_hotelservice_search_patient_2',
					'NAMA'			=> $base->getLang('Nama Pasien'),
					'VNAMA_FAM'		=> $this->get_var('nama_family'),
					'ALAMAT'		=> $base->getLang('Alamat Pasien'),
					'FIND'			=> $base->getLang('Tampil'),
					'VPID'			=> $this->get_var('pid'),
					'VNAMA'			=> $this->get_var('nama'),
					'VALMT'			=> $this->get_var('almt'),
					'VNOREG'		=> $this->get_var('noreg'),
					'PENJAMIN' 		=> $base->getLang('Penjamin'),
					'VPENJAMIN' 	=> $penjamin->getMenu2('penjamin',$this->get_var('penjamin'),true,0,true,'class="textbox"'),
					'C A R I'		=> $base->getlang('Cari'),
                    //add icep 010612
                    'KELAS'			=> $base->getLang('Kelas'),
                    'VKELAS'		=> $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox" id="kelas"'),
					'RUANGAN'		=> $base->getLang('Ruangan'),
					'COMBORUANGAN'	=> $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox" id="ruangan"'),
					'DOKTER'		=> $base->getLang('Dokter'),
					'CBDOK' 		=> $rsd->getMenu2('doctor_id', $this->get_var('doctor_id'), true, false, 0, 'class="textbox" id="doctor_id"'),
					'CB_CRITICAL' => $cb_critical,
				));	
		
		$this->tpl = $tpl;
	}	/*}}}*/

	function sub_act_search_patient($base)/*{{{*/
	{
		//die();
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$dt = new dateparse;
		$tpl = $base->_get_tpl('act_view_hs_patientsearch.html');
		$tpl->defineDynamicBlock(array('row', 'legend_entry'));
		$colisi[0] = "";
		$colisi[1] = "";

        $legend = array(
            //array(
            //    'img'  => 'images/icon/discharge.gif',
            //   'desc' => $base->getLang('Pasien Keluar')
            //),
            array(
                'img'  => 'images/icon/transfer.gif',
                'desc' => $base->getLang('Transfer Pasien')
            ),
            /*array(
                'img'  => 'images/detail.gif',
                'desc' => $base->getLang('Penata Rekening')
            ),*/
            //array(
            //    'img'  => 'images/icon/admit.gif',
            //    'desc' => $base->getLang('Masukan Pasien ke Kamar Rawat')
            //),
            array(
                'img'  => 'images/star.gif',
                'desc' => $base->getLang('Pasien Siap Pulang')
            ),
            array(
                'img'  => 'images/icon/post_discussion.gif',
                'desc' => $base->getLang('Ubah Jadi Siap Pulang')
            ),
            array(
                'img'  => 'images/icon/graph.gif',
                'desc' => $base->getLang('Ubah Menjadi Tidak Siap Pulang')
            ),
            array(
                'img'  => 'images/ceklist.gif',
                'desc' => $base->getLang('Tagihan sudah dikonfirmasikan')
            )			
            ,
            array(
                'img'  => 'images/FCF2E2.png',
                'desc' => $base->getLang('Tempat Tidur Tambahan')
            )
			
        );

        $this->assignLegend($tpl, $legend);

		//assign static
		$tpl->assign(array(
		'TITLE'	=>	$base->getLang('Hasil Pencarian Pasien'),
		'KELAS'	=>	$base->getLang('Kelas'),
		'RUANG_/_KAMAR'	=>	$base->getLang('Ruang'),
		'NO._TEMPAT_TIDUR'	=>	$base->getLang('No tempat tidur'),
		'NAMA_PASIEN'	=>	$base->getLang('Nama'),
		'NO_PASIEN'	=>	$base->getLang('No.RM'),
		'KAMAR_MIN'	=>	$base->getLang('Kamar Diminta'),
		'TANGGAL_REG'	=>	$base->getLang('Tanggal REGistrasi'),
		'PENJAMIN' => $base->getLang('Penjamin'),
		'DOKTER'	=>	$base->getLang('Dokter'),
		'DIAGNOSA_AWAL' => $base->getLang('Diagnosa Awal'),
		'FUNGSI'	=>	$base->getLang('Fungsi'),
		'NAMA_KELUARGA' => $base->getLang('Nama Keluarga'),
		'ALAMAT' => $base->getLang('Alamat'),
		'VNONE1'=> ($this->get_var('mod')=='act_hotelservice_search_patient_2') ? '' : 'none',
		));
		//$pid=$this->get_var('pid');
    	$pid = preg_replace("/\D/","",$this->get_var('pid'));
    	
    	$penjamin = $this->get_var('penjamin');    	
		$nm=strtolower($this->get_var('nama'));
		$nama_family = $this->get_var('nama_family');

		//luthfi try
		$almt= strtolower($this->get_var('$alamat'));
		if ($pid&&!$nm&&!$almt){$sql_search = "a.pid='$pid' AND ";}				
		if ($nm&&!$pid&&!$almt){$sql_search ="LOWER(e.name_real) LIKE '%%$nm%%' AND ";}
		if ($nama_family) $sql_search ="LOWER(e.contact_person) LIKE '%$nama_family%' AND ";
		if ($almt&&!$pid&&!$nm){$sql_search ="LOWER(e.addr_str) LIKE '%%$almt%%' AND";}
		
		$noreg = $this->get_var('noreg');
		if($noreg!='') $sql_search = "a.no_reg = '".$noreg."' AND ";
        
		$addsql = '';
		if($penjamin!="")
		{
			$addsql = " AND f.ifirm_id=$penjamin";
		}
        //add icep 010612
        $kelas = $this->get_var('kelas');
        if($kelas!=""){
            $addsql .= " AND b.hcid='".$kelas."'";
        }
		$ruangan = $this->get_var('ruangan');
		if ($ruangan!=""){
			#$addsql .= " AND c.hrid=$ruangan";
			$addsql .= " AND c.room_prefix = '$ruangan'";
		}

		$doctor_id = $this->get_var('doctor_id');
		if ($doctor_id)
			$addsql .= " AND a.doctor_id = ".$doctor_id;

		$is_critical_care = $this->get_var('is_critical_care');
		if (!empty($is_critical_care)) {
			$addsql .= " AND b.is_critical_care = '{$is_critical_care}'";
		}

		$sql = "SELECT a.req_hcid,b.hcid,a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr, a.bill_status, a.current_dept_nr,
									 b.is_temp_closed AS class_closed,
									 (case when a.current_dept_nr = 26 then 'ODC'
									 else b.class_name
									 end) as class_name
									 ,e.sex,a.is_in_dept,a.is_inpatient,
										c.is_temporary_closed AS room_closed,
									 (case when a.current_dept_nr = 26 then 'ODC'
									 else c.room_prefix
									 end) as room_prefix,
									 c.hrid,
										c.room_nr,
										d.is_temporary_closed AS bed_closed,d.hbid,d.status,
										d.bed_nr,
									 (case when a.current_dept_nr = 26 then 'ODC'
									 else d.bed_prefix
									 end) as description,
										a.reg_date,d.start_booked,a.ifirm_id, f.ifirm_name,a.doctor_id, a.referrer_notes, e.addr_str1 , e.contact_person
						FROM regpatient a LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
								 LEFT JOIN hotel_room c ON d.hrid=c.hrid
								 LEFT JOIN hotel_class b ON c.hcid=b.hcid
								 LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id),person e
						WHERE ".$sql_search." a.pid=e.pid AND  
									(a.is_inpatient='t' or a.current_dept_nr = 26) AND 
									a.is_discharged='f' AND c.is_aktif = 't' AND c.is_del = 'f' AND b.is_aktif = 't'  $addsql
						ORDER BY a.reg_date DESC";
		// echo '<pre>';
		// echo $sql;				
		// echo '</pre>';
		/*$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$rs_count=$base->dbquery($sql);
		if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
		else $tpl->assign('PREVNEXT','');*/

		$rs = $base->dbQuery($sql);

		$vno = 1;
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}		
		while (!$rs->EOF)
		{
			// $img 	= '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.
			$img 	= $rs->fields['sex'] == 'm' ? '<img src="img/icons/person-male.png" alt="Laki - Laki" style="width:30px;height: 30px;">' : '<img src="img/icons/person-female.png" alt="Perempuan" style="width:30px;height: 30px;">';
			$tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
			$hourreg = explode(' ', $rs->fields['reg_date']);
			$hourreg = substr($hourreg[1],0,8);
			$style 	= ' style="border: outset #eeeeee 1px;" align="center" valign="middle" ';
			$icon 	= array("","star","ceklist");
			$title  = array("","Pasien siap pilang","Tagihan sudah dikonfirmasikan");
			$star 	= '';			
		
			if ($rs->fields['is_in_dept']=='t')
			{
				$fungsi = '<td>&nbsp;</td>';				
				$fungsi .= '<td bgcolor="'.$colisi[1].'" '.$style.'>
							<a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].
							'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;">
							<img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
							</td>';
				$fungsi2 = '<li><a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].
							'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;">
							Transfer Kamar</a></li>';
				$fungsi2 .= '<li><a title="'.$base->getLang('Edit Kelas Titipan').'" onclick="NewWindow(\'index.php?mod=patient_noheader&cmd=patient_edit_reqclass&regpid='.$rs->fields['regpid'].'\',\'p_edit_req\', 1024, 768, \'yes\');">
              Edit Kelas Titipan</a></li>';
							
		  	}
			else
			{
				if($rs->fields['current_dept_nr']==26)
				{
					$fungsi = '	<td colspan="1">
									<a title="'.$base->getLang('Masukkan Pasien ODC rawat inap').'" onclick="NewWindow(\'?mod=pasien_odc_masuk_inap&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'pasien ODC masuk kamar\',\'650\',\'440\',\'yes\'); return false;">
										<img src="images/icon/admit.gif" height=15 width=15 align="absmiddle" border="0" alt="'.$base->getLang('Pasien Masuk').'">
									</a>
								</td>
							';
					$fungsi2 = '<li><a title="'.$base->getLang('Masukkan Pasien ODC rawat inap').'" onclick="NewWindow(\'?mod=pasien_odc_masuk_inap&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'pasien ODC masuk kamar\',\'650\',\'440\',\'yes\'); return false;">
										Masukan ke Kamar
									</a></li>';
				}
				else
				{
					$fungsi = '	<td colspan="1">
									<a href="?mod=pasien_masuk_bed&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');">
										<img src="images/icon/admit.gif" height=15 width=15 align="absmiddle" border="0" alt="'.$base->getLang('Pasien Masuk').'">
									</a>
								</td>
							';
					$fungsi2 = '<li><a href="?mod=pasien_masuk_bed&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');">
										Masukan ke Kamar
									</a></li>';
				}
				/*
				$fungsi .= '<td bgcolor="'.$colisi[1].'" >
							<a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="NewWindow(\'?mod=pasien_transfer&first_enter=t&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;">
							<img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
							</td>';
				*/
				if($rs->fields['is_in_dept']=='f'){
                    $cek_transfer_pasien = "alert('".$base->getLang('Pasien belum dimasukkan ke kamar ! ')."');return false;";
                }else{
                    $cek_transfer_pasien = 'NewWindow(\'?mod=pasien_transfer&first_enter=t&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;';
                }
                //sfii display none
				$fungsi .= '<td '.$disp_tp.' bgcolor="'.$colisi[1].'" >
							<a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="'.$cek_transfer_pasien.'">
							<img src="images/icon/transfer.gif" align="absmiddle" border="0"></a>
							</td>';
				$fungsi2 .= '<li><a title="'.$base->getLang('Transfer Pasien').'" href="" onclick="'.$cek_transfer_pasien.'">
							Transfer Kamar</a></li>';

				$fungsi2 .= '<li><a title="'.$base->getLang('Edit Kelas Titipan').'" href="" onclick="NewWindow(\'index.php?mod=patient_noheader&cmd=patient_edit_reqclass&regpid='.$rs->fields['regpid'].'\',\'p_edit_req\', 1024, 768, \'yes\');">
              Edit Kelas Titipan</a></li>';
			}
			
			
			/*--------------------------- START BUTTON TAMBIHAN ---------------------------*/
					if ($rs->fields['bill_status'] == 0) 
					{

						if($this->get_var('mod')=='act_hotelservice_search_patient_2')
						{
							$fungsi .= "";
							$fungsi2 .= "";
							$star = "";
						}
						else
						{

					   $fungsi .= '	<td bgcolor="'.$colisi[1].'" >
									<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=0&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
									<img src="images/icon/post_discussion.gif" align="absmiddle" border="0"></a></td>';

						$stat = '<!--<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=0&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">-->
									<i style="font-size:14pt;color:#FFCC29" title="Belum Dikonfirmasi" class="fa fa-exclamation-triangle"></i><!--</a>-->';

						$fungsi2 .= '<li><a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=0&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
									Konfirmasi Tagihan</a></li>';
						$star='';
						}
					}
					elseif($rs->fields['bill_status'] == 1)
					{

						if($this->get_var('mod')=='act_hotelservice_search_patient_2')
						{
							$fungsi .= "";
							$fungsi2 .= "";
							$star = "";
						}
						else
						{

							$fungsi .= '<td bgcolor="'.$colisi[1].'">
										<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=1&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
										<img src="images/icon/graph.gif" align="absmiddle" border="0"></a></td>';
							$fungsi2 .= '<li>
										<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=1&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
										Status Tagihan</a></li>';
							$star='<a title="'.$title[$rs->fields['bill_status']].'"><img src="images/'.$icon[$rs->fields['bill_status']].'.gif" border="0"></a>';
						}
					}
					else
					{
						if($this->get_var('mod')=='act_hotelservice_search_patient_2')
						{
							$fungsi .= "";
							$fungsi2 .= "";
							$star = "";
						}
						else
						{
						  $fungsi .= '<td bgcolor="'.$colisi[1].'">
								<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=2&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
								<img src="images/icon/ceklist.gif" align="absmiddle" border="0"></a></td>';

							$stat = '<!--<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=2&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">-->
								<i style="font-size:14pt;color:#29BB89" title="Sudah Dikonfirmasi" class="fa fa-check"></i><!--</a>-->';

							$fungsi2 .= '<li>
								<a title="'.$base->getLang('Status Tagihan').'" href="" onClick="NewWindow(\'?mod=patient_bill_status&cmd=update&bill_stat=2&from=hotel&regpid='.$rs->fields['regpid'] . '&' . MYSID . '\',\'Ubah_Status\',500,300,\'no\'); return false;">
								Batalkan Konfirmasi Tagihan</a></li>';
							$star='<a title="'.$title[$rs->fields['bill_status']].'"><img src="images/'.$icon[$rs->fields['bill_status']].'.gif" border="0"></a>';
							
						}
					} 
			/*--------------------------- END BUTTON TAMBIHAN ---------------------------*/
			
			
			//~~~ Start Add by akim 20070102 ~~~
			//$penjamin='-';
			//if (is_null($rs->fields['ifirm_id'])==0)
				//{$penjamin=$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']);}
			//~~~ END  Add by akim 20070102 ~~~
			
			if($rs->fields['pid']!='')
				$penrek_butt = '<td '.$style.'><a href="?mod=pop_penata_rekening&cmd=patient_in_bed&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&" onclick="popFullScreen(this.href);return false;" title="'.$base->getLang('Penata Rekening').'"><img src="images/detail.gif" border="0"></a>
								</td>';
			else
				$penrek_butt = '';

            $exbed = $this->_get_tipebed($rs->fields['status']);
			
			//buat pasien titipan by rino
			if (($rs->fields['req_hcid']!='') && ($rs->fields['req_hcid'] != 0) && ($rs->fields['req_hcid']!=$rs->fields['hcid']) && ($rs->fields['hcid'] != '')) {
				$sql_cek = "SELECT class_name FROM hotel_class WHERE hcid =".$rs->fields['req_hcid'];
				$sql_get = $base->dbgetOne($sql_cek);
				$kamar_min = $sql_get;
				$bg_titipan = "#FEC46B";
			}else {
				$kamar_min = '';
				$bg_titipan = "";
			}



			# START DIAG 10 ICD IGD
			$sqicd10 = "SELECT b.nama, b.kode, a.is_utama
            FROM patient_icd a, icd10 b
            WHERE b.icdid = a.icdid AND a.regpid = ".$rs->fields['regpid'];
				$rsicd10 = $base->dbQuery($sqicd10);

				$mulai_icd = $br_icd = $diag10 = '';
				while (!$rsicd10->EOF) {
					if ($mulai_icd) $br_icd = "<br />";

					$is_utama = $rsicd10->fields['is_utama'] == 't' ? '(Utama)' : '(Tambahan)';
					$diag10 .= $br_icd.'- '.$rsicd10->fields['kode'].' '.$rsicd10->fields['nama'].' '.$is_utama;
					$mulai_icd = true;

					$rsicd10->MoveNext();
				}

			# END DIAG 10 ICD IGD

            	
			$tpl->assignDynamic('row',array(
			'VNO'		=>	$vno++,
			'VKELAS'    => $rs->fields['class_name'],
			'ROOMNO'	=> "{$rs->fields['room_prefix']} {$rs->fields['room_nr']}",
			'BEDNO'     => $rs->fields['description'],
			'NOREG'     => $this->get_medical_record_id($rs->fields['pid']),
			'SEXIMG'    => $img,					
			'NAMA'      => $img.' '.$rs->fields['name_real'].' '.$rs->fields['name_marga'],
			'VPENJAMIN' =>$rs->fields['ifirm_name'],
			'VTANGGAL_REG'     => $tglreg . ' ' . $hourreg,
			'BGCOL'     => $colisi[1],
			'IDPASIEN'  => $rs->fields['pid'],
			'VFUNGSI'   => $fungsi,//.$penrek_butt,
			'VFUNGSI2'   => $fungsi2,
			'VSTATUS'		=> $stat,
  			'VSTAR'     => $star,
			'VKAMAR_MIN'=> $kamar_min,
			'BG_TITIPAN'=> $bg_titipan,
			'VDOK'      => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
			'VDIAG'     => $rs->fields['referrer_notes'],
      // 'VDIAG'     => $diag10,
            'BEDTYPE'   => $exbed['text'],
            'TF'   => $tf,
            'CBEDTYPE'  => $exbed['color'],
            'VNAMA_KELUARGA'  => $rs->fields['contact_person'],
            'VALAMAT'	=> $rs->fields['addr_str1'],
			'SID'	    => SID,
			'VTOT_TAGIHAN'=> $this->format_money($base,($base->dbGetone("SELECT amount+potongan+discount FROM bill_patient_row WHERE regpid = '".$rs->fields['regpid']."'"))),
			'VTOT_DP'=> $this->format_money($base,($base->dbGetone("SELECT deposit FROM person where pid = '".$rs->fields['pid']."'"))),
			'VNONE2'=> ($this->get_var('mod')=='act_hotelservice_search_patient_2') ? '' : 'none',
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_patient_masuk_bed($base)/*{{{*/
	{
		$date_now=date("Y-m-d H:i:s");
		$pid = $this->get_var('pid');
		$nama = $this->get_var('nama');
		$regpid = $this->get_var('regpid');
		$hbid = $this->get_var('hbid');
		//sql_#1
		$sql = "UPDATE regpatient SET is_in_dept='t',is_perjanjian='f' WHERE regpid={$regpid}";
		$rs = $base->dbquery($sql);
		//sql_#2
		$sql = "UPDATE hotel_bed SET start_booked='$date_now' WHERE hbid={$hbid}";
		$rs = $base->dbquery($sql);
		
		die("<script language=\"javascript\">window.location.replace('?mod=act_hotelservice_search_patient&pid={$pid}&nama={$nama}&".MYSID."');</script>");
	}/*}}}*/

	function sub_patient_transfer_bed($base)/*{{{*/
	{
		//echo round(533,-1);
		$regpid = @intval($this->get_var('regpid'));
		$hnsid = $this->Q['hnsid'];
		$first_enter = $this->get_var('first_enter');
		
		$is_odc   	= $base->dbGetOne("select current_dept_nr from regpatient where regpid='".$regpid."'");
		if($is_odc==26)
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien ODC tidak bisa ditransfer.'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
		
		/*  dadan
		#	jika bill_status masih 0 ato 1 maka tampil message bahwa pasien belum bisa dikeluarkan
		#	@14-feb-05
		*/
		
		$bill_stat 	= $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp   	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		if(($bill_stat==2 || $bill_stat==1) && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien tidak bisa ditransfer karena tagihan sudah dibuat/dikonfirmasikan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}		
		
		// NOW SORE
		
		$dt = new dateparse;
		$tpl  = $base->_get_tpl('patient_transfer.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('HNSID',$hnsid);
                                        
		$colisi = $this->_get_colisi();
		$hcid = @intval($this->get_var('hcid',-1));
		$room_pref = $this->get_var('room_pref');
		
		if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f' AND COALESCE(is_aktif, 'f') = 't'"));
    		
		$sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND COALESCE(is_aktif, 'f') = 't' ORDER BY hcid";
		$rs2 = $base->dbquery($sql);
		
		
		$sql = "SELECT a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr,b.is_temp_closed AS class_closed,b.class_name,e.sex,a.is_in_dept, a.req_hcid,
								c.is_temporary_closed AS room_closed,c.room_prefix,c.hrid,c.room_nr,
								d.is_temporary_closed AS bed_closed,d.hbid,d.status,d.bed_nr,
								(CASE WHEN d.description IS NULL THEN d.bed_prefix ELSE d.description END) as  description,a.reg_date,d.start_booked 
				FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e 
				WHERE (a.regpid={$regpid} AND a.pid=e.pid AND a.is_inpatient='t' AND 
						a.is_discharged='f' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid)";
		$rs1 = $base->dbquery($sql);		
		
		$sql_room = " SELECT TRIM(a.room_prefix) AS name, TRIM(a.room_prefix) AS id 
									FROM hotel_room a
										JOIN hotel_class b ON (a.hcid=b.hcid AND b.is_temp_closed='f' AND b.status <> '2' AND COALESCE(b.is_aktif,'f') = 't')
									WHERE a.is_aktif='t' AND a.is_del='f'
									GROUP BY TRIM(a.room_prefix) 
									ORDER BY TRIM(a.room_prefix)";
		$rs_room = $base->dbquery($sql_room);
		$cb_room = $rs_room->getMenu2('room_pref',$room_pref,true,0,true,'id="room_pref"');

		$rsReq = $base->dbquery("SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND COALESCE(is_aktif, 'f') = 't' ORDER BY hcid");
		$cbReqHCID = $rsReq->getMenu2('req_hcid', $this->get_var('req_hcid', $rs1->fields['req_hcid']), true, false, 0, 'id="req_hcid"');
				
		//static assign
    	$tpl->Assign(array(
		'TITLE'	=>	$base->getLang('Transfer Pasien Ke Ruang Inap'),
		'KETERSEDIAAN_KAMAR_UNTUK_RUANG'   => $base->getLang('Pasien Di Transfer Ke Ruang'),
		'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Pasien Di Transfer Ke Kelas'),
		'RUANG_/_KAMAR'    => $base->getLang('Ruang'),
		'NO._TEMPAT_TIDUR' => $base->getLang('No Tempat Tidur'),
		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
		'TANGGAL_REG'      => $base->getLang('Tanggal Registrasi'),				
		'NO_PASIEN'        => $base->getLang('No.RM'),
		'STATUS'           => $base->getLang('Status'),
		'TUTUP'		       => $base->getLang('tutup'),
		'NO_RM'	           => $base->getLang('No. Rekam Medis'),
		'VNO_RM'	       => $this->get_medical_record_id($rs1->fields['pid']),
		'INFO_RUANG'	   => $base->getLang('Info Ruang Saat Ini'),
		'KELAS'	           => $base->getLang('Kelas'),
		'RUANG'	           => $base->getLang('Ruang'),
		'NO_BED'	       => $base->getLang('No Tempat Tidur'),
		'VKELAS'	       => $rs1->fields['class_name'],
		'VRUANG'	       => "{$rs1->fields['room_prefix']} {$rs1->fields['room_nr']}",
		'VNO_BED'	       => $rs1->fields['description'],
		'NM'	           => $base->getLang('Nama'),
		'VNM'	           => $rs1->fields['name_real'].' '.$rs1->fields['name_marga'],
		'PILIH'	           => $base->getLang('Pilih'),
		'VREGPID'	       => $this->get_var('regpid'),
		'VPID'	           => $this->get_var('pid'),
		'VNAMA'	           => $this->get_var('nama'),
		'VHBID'	           => $this->get_var('hbid'),
		'ROOM_CLASS'       => $rs2->getMenu2('hcid',$hcid,true,0,false,'class="textbox"'),
		'CB_ROOM'       => $cb_room,
		'FIRST_ENTER'	   => $first_enter,
		'cbReqHCID' => ($rs->fields['start_booked'] != '') ? '' : $cbReqHCID,	
        ));
				
		$addSql = ($room_pref == '' && $hcid == '-1' ) ? " AND 1=2 " : "";
		$addSql .= ($room_pref!='') ? " AND TRIM(b.room_prefix) = TRIM('$room_pref') " : "";
		$addSql .= ($hcid!='-1') ? " AND a.hcid=$hcid " : "";

		$sql = "SELECT a.class_name,c.hbid,b.hrid,a.hcid,
							d.pid,d.regpid,d.name_real,d.name_marga,d.sex,
							a.is_temp_closed AS class_closed,d.is_in_dept,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,
							(CASE WHEN c.bed_prefix IS NULL THEN c.description ELSE c.bed_prefix END) as description,d.reg_date,c.start_booked  
						FROM hotel_class a,hotel_room b, hotel_bed c
							LEFT JOIN (
								SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept 
								FROM person f,regpatient g 
								WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
							) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
						WHERE (a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f' AND b.is_aktif = 't' AND c.is_aktif = 't')
							$addSql
						ORDER BY c.hrid,c.bed_nr";		
		#echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
        
		//jumlah bed terisi ::
        $sqlisi = "SELECT count(*)
				FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE (a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f')
                       and c.status = '1'
                       and d.is_in_dept is not true";
		$rsisi = $base->dbgetone($sqlisi);
        
		if ($rs->EOF)
		{
			if ($room_pref == '' && $hcid == '-1' )
				$tpl->assign('row','<tr><td colspan="6" align="center" style="color:red;">'.$base->getLang('Kelas atau Ruangan belum ada yang dipilih.').'</td></tr>');
			else
				$tpl->assign('row','<tr><td colspan="6" align="center" style="color:blue;">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$roompre=''; $roomnr='';		
		while (!$rs->EOF)
		{
			
			$exbed = $this->_get_tipebed($rs->fields['status']);
			if($exbed['text']!="")
			{
				$jsalert = "if(!confirm('Ini adalah BED TAMBAHAN. Lanjutkan proses?')){ return false; }";
			}
			else
			{
				$jsalert = "";
			}
			
			$jsalert .= " if(document.getElementById('req_hcid').value != '') { if(confirm('Apakah termasuk atau masih pasien titipan ?')) { this.href = this.href + '&req_hcid=' + document.getElementById('req_hcid').value; }  } ";
			
			if ($rs->fields['regpid']) //booked
			{
				if ($rs->fields['is_in_dept']=='t')
				{
					$col = 0;
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_medical_record_id($rs->fields['pid']);
				$tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
			}
			else
			{
				$col = 1;
				$img = '';
        		$_msgw = "**************PERHATIAN**************\\n\\nPasien benar akan diTransfer keruangan ini?\\n\\nAPABILA KELASNYA BERBEDA MAKA SEMUA BIAYA\\nYANG TELAH DIKENAKAN AKAN DIRUBAH SESUAI\\nDENGAN HARGA KELAS YANG BARU !";
							
				if($first_enter=='t')
					$status = '	<a href="?mod=act_pasien_first_enter&regpid='.$this->get_var('regpid').'&hbid='.$this->get_var('hbid').
                    '&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&new_hbid='.$rs->fields['hbid'].'" onClick="'.$jsalert.'">
								Assign
							    </a>';
				else
					$status = '	<a href="?mod=act_pasien_transfer&regpid='.$this->get_var('regpid').'&hbid='.$this->get_var('hbid').'&pid='.$this->get_var('pid').
                                '&nama='.$this->get_var('nama').'&new_hbid='.$rs->fields['hbid'].'&kelas='.$rs1->fields['class_name'].'&new_kelas='.$rs->fields['class_name'].'" onClick="'.$jsalert.'">
								Assign
                                </a>';
				
				if($rs->fields['start_booked'] != '')
					$status ='';
							
				$noreg = '';
				$tglreg = '';
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}
            
            //booked by perjanjian
            $sqp = "select peid,nama,pid,sex 
					from perjanjian 
					where hcid=".$rs->fields['hcid']." 
					and hrid=".$rs->fields['hrid']."
					and hbid=".$rs->fields['hbid']." 
					and hcid is not null
					and date(tgl_janji) >= date(now())";
			$rp = $base->dbQuery($sqp);
			if($rp->fields['peid'] != '')  //booked by perjanjian
			{
				$col = 2;
				$status = $base->getLang('Booked');	
				$rs->fields['name_real'] = $rp->fields['nama'];					
				$rs->fields['sex'] = $rp->fields['sex'];
				//$noreg = $this->get_admit_id($rp->fields['regpid']);
			}
            
			if($colisi[3])
				$img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',400,200,\'yes\'); return false;"><img src="images/icon/empty_bed.ooo.gif" align="absmiddle" width=15 border="0" alt="Empty Bed"></a>';
			else
				$img_empty="";
		
            //$exbed = $this->_get_tipebed($rs->fields['status']);
            
            //cek jika status bedplus dan yg lain belum diisi
            //count jumlah bed yg belum terisi
            //if(($rsisi>0)&&($exbed['text']!="")) $status = '<img src="images/icon/en_assign_here_dis.gif" width="105" height="16" border="0">';
                                    
            $warnanya = $exbed['color'];
            if($warnanya=="") $warnanya = $colisi[$col];
			$tpl->assignDynamic('row', array(
			'ROOMNO'   => $room_no,
				'VKELAS'   => $rs->fields['class_name'],
			'BEDNO'    => "{$rs->fields['description']} ",
			'SEXIMG'   => $img,
			'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
			'NOREG'    => $noreg,
			'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
			'VTANGGAL_REG' => $tglreg,				
			'BGCOL'    => $colisi[$col],
			'IDPASIEN' => $rs->fields['pid'],
			'VSTATUS'  => ($status =='') ? $img_empty : $status,
            'BEDTYPE'  => $exbed['text'],
            'CBEDTYPE' => $warnanya,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
        $this->tpl = $tpl;
	}/*}}}*/


    function sub_patient_transfer_bed_old($base)/*{{{*/
	{
		$regpid = @intval($this->get_var('regpid'));
		$hnsid = $this->Q['hnsid'];
		$first_enter = $this->get_var('first_enter');
		
		$is_odc   	= $base->dbGetOne("select current_dept_nr from regpatient where regpid='".$regpid."'");
		if($is_odc==26)
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien ODC tidak bisa ditransfer.'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}
		
		/*  dadan
		#	jika bill_status masih 0 ato 1 maka tampil message bahwa pasien belum bisa dikeluarkan
		#	@14-feb-05
		*/
		
		$bill_stat 	= $base->dbGetOne("select bill_status from regpatient where regpid='".$regpid."'");
		$is_inp   	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		if(($bill_stat==2 || $bill_stat==1) && $is_inp=='t')
		{
			$tpl = $base->_get_tpl('message_action.html');
			$tpl->assign(array(
			'ALERTMSG'	=> $base->getLang('Pasien tidak bisa ditransfer karena tagihan sudah dibuat/dikonfirmasikan'),
			'CLOSE'		=> $base->getLang('Tutup'),
			));
			return $this->tpl = $tpl;
		}		
		
		// NOW SORE
		
		$dt = new dateparse;
		$tpl  = $base->_get_tpl('patient_transfer.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('HNSID',$hnsid);
                                        
		$colisi = $this->_get_colisi();
		$hcid = @intval($this->get_var('hcid'));
       	if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
    		
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
        $rs2 = $base->dbquery($sql);
		
		
		$sql = "SELECT a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr,b.is_temp_closed AS class_closed,b.class_name,e.sex,a.is_in_dept,
								c.is_temporary_closed AS room_closed,c.room_prefix,c.hrid,c.room_nr,
								d.is_temporary_closed AS bed_closed,d.hbid,d.status,d.bed_nr,
								(CASE WHEN d.description IS NULL THEN d.bed_prefix ELSE d.description END) as  description,a.reg_date,d.start_booked 
				FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e 
				WHERE (a.regpid={$regpid} AND a.pid=e.pid AND a.is_inpatient='t' AND 
						a.is_discharged='f' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid)";
		$rs1 = $base->dbquery($sql);		
				
		//static assign
    	$tpl->Assign(array(
		'TITLE'	=>	$base->getLang('Transfer Pasien Ke Ruang Inap'),
		'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Pasien Di Transfer Ke Ruangan Kelas'),
		'RUANG_/_KAMAR'    => $base->getLang('Ruang'),
		'NO._TEMPAT_TIDUR' => $base->getLang('No Tempat Tidur'),
		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
		'TANGGAL_REG'      => $base->getLang('Tanggal Registrasi'),				
		'NO_PASIEN'        => $base->getLang('No.RM'),
		'STATUS'           => $base->getLang('Status'),
		'TUTUP'		       => $base->getLang('tutup'),
		'NO_RM'	           => $base->getLang('No. Rekam Medis'),
		'VNO_RM'	       => $this->get_medical_record_id($rs1->fields['pid']),
		'INFO_RUANG'	   => $base->getLang('Info Ruang Saat Ini'),
		'KELAS'	           => $base->getLang('Kelas'),
		'RUANG'	           => $base->getLang('Ruang'),
		'NO_BED'	       => $base->getLang('No Tempat Tidur'),
		'VKELAS'	       => $rs1->fields['class_name'],
		'VRUANG'	       => "{$rs1->fields['room_prefix']} {$rs1->fields['room_nr']}",
		'VNO_BED'	       => $rs1->fields['description'],
		'NM'	           => $base->getLang('Nama'),
		'VNM'	           => $rs1->fields['name_real'].' '.$rs1->fields['name_marga'],
		'PILIH'	           => $base->getLang('Pilih'),
		'VREGPID'	       => $this->get_var('regpid'),
		'VPID'	           => $this->get_var('pid'),
		'VNAMA'	           => $this->get_var('nama'),
		'VHBID'	           => $this->get_var('hbid'),
		'ROOM_CLASS'       => $rs2->getMenu2('hcid',$hcid,false,false,0,'class="textbox"'),
		'FIRST_ENTER'	   => $first_enter,
        ));

		$sql = "SELECT      a.class_name,
							d.pid,d.regpid,d.name_real,d.name_marga,d.sex,
							a.is_temp_closed AS class_closed,d.is_in_dept,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,
							(CASE WHEN c.bed_prefix IS NULL THEN c.description ELSE c.bed_prefix END) as description,d.reg_date,c.start_booked  
				FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE (a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f')
						ORDER BY c.hrid,c.bed_nr";		
		#echo '<pre>'.$sql.'</pre>';
		$rs = $base->dbquery($sql);
        
		//jumlah bed terisi ::
        $sqlisi = "SELECT count(*)
				FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE (a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f')
                       and c.status = '1'
                       and d.is_in_dept is not true";
		$rsisi = $base->dbgetone($sqlisi);
        
		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$roompre=''; $roomnr='';		
		while (!$rs->EOF)
		{
			if ($rs->fields['regpid']) //booked
			{
				if ($rs->fields['is_in_dept']=='t')
				{
					$col = 0;
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_medical_record_id($rs->fields['pid']);
				$tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
			}
			else
			{
				$col = 1;
				$img = '';
        			$_msgw = "**************PERHATIAN**************\\n\\nPasien benar akan diTransfer keruangan ini?\\n\\nAPABILA KELASNYA BERBEDA MAKA SEMUA BIAYA\\nYANG TELAH DIKENAKAN AKAN DIRUBAH SESUAI\\nDENGAN HARGA KELAS YANG BARU !";
							
				if($first_enter=='t')
					$status = '	<a href="?mod=act_pasien_first_enter&regpid='.$this->get_var('regpid').'&hbid='.$this->get_var('hbid').
                    '&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&new_hbid='.$rs->fields['hbid'].'">
								<img src="images/icon/en_transfer_sm.gif" align="absmiddle" border="0" alt="'.$base->getLang('Transfer Disini').'">
							    </a>';
				else
					$status = '	<a href="?mod=act_pasien_transfer&regpid='.$this->get_var('regpid').'&hbid='.$this->get_var('hbid').'&pid='.$this->get_var('pid').
                                '&nama='.$this->get_var('nama').'&new_hbid='.$rs->fields['hbid'].'&kelas='.$rs1->fields['class_name'].'&new_kelas='.$rs->fields['class_name'].'">
								<img src="images/icon/en_transfer_sm.gif" align="absmiddle" border="0" alt="'.$base->getLang('Transfer Disini').'">
                                </a>';
				
				if($rs->fields['start_booked'] != '')
					$status ='';
							
				$noreg = '';
				$tglreg = '';
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}
			
			if($colisi[3])
				$img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'Bed\',400,200,\'yes\'); return false;"><img src="images/icon/empty_bed.ooo.gif" align="absmiddle" width=15 border="0" alt="Empty Bed"></a>';
			else
				$img_empty="";
		
            $exbed = $this->_get_tipebed($rs->fields['status']);
            
            //cek jika status bedplus dan yg lain belum diisi
            //count jumlah bed yg belum terisi
            if(($rsisi>0)&&($exbed['text']!="")) $status = '<img src="images/icon/en_assign_here_dis.gif" width="105" height="16" border="0">';
                                    
            $warnanya = $exbed['color'];
            if($warnanya=="") $warnanya = $colisi[$col];
			$tpl->assignDynamic('row', array(
			'ROOMNO'   => $room_no,
			'BEDNO'    => "{$rs->fields['description']} ",
			'SEXIMG'   => $img,
			'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
			'NOREG'    => $noreg,
			'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
			'VTANGGAL_REG' => $tglreg,					
			'BGCOL'    => $colisi[$col],
			'IDPASIEN' => $rs->fields['pid'],
			'VSTATUS'  => ($status =='') ? $img_empty : $status,
            'BEDTYPE'  => $exbed['text'],
            'CBEDTYPE' => $warnanya,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
        $this->tpl = $tpl;
	}/*}}}*/



    // {{{ _setIsDiffer()

    /**
     * Automatic set is_differ value into TRUE or FALSE.
     *
     * @param object $base An instance of Base object.
     * @param int $regpid Registrasi ID.
     * @param int $new_hbid Bed ID.
     *
     * @access private
     * @author Firman Wandayandi <firman@php.net>
     * @since 2005/01/06 11:46:01
     */
    function _setIsDiffer(&$base, $regpid, $new_hbid)
    {
        $new_hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
        $req_hcid = $base->dbGetOne("SELECT req_hcid FROM regpatient WHERE regpid = $regpid");
        $is_differ = $base->dbGetOne("SELECT is_differ FROM regpatient WHERE regpid = $regpid");

        if ($req_hcid !== null && $is_differ == 't') {
            if ($new_hcid == $req_hcid) {
                $res = $base->dbQuery("UPDATE regpatient SET is_differ = 'f' ".
                                      "WHERE regpid = $regpid AND is_differ = 't'");
            } else {
                $res = $base->dbQuery("UPDATE regpatient SET is_differ = 't' ".
                                      "WHERE regpid = $regpid AND is_differ = 'f'");
            }

            if ($res === false) {
                $base->db->rollbackTrans();
                print $base->db->errormsg();
                die;
            }
        }
    }

    // }}}

	function sub_act_patient_transfer_bed($base)/*{{{*/
	{
//    	if($_SESSION['userdata']->pid=='1') $base->db->debug=true;

        #$base->db->beginTrans();
		$date_now=date("Y-m-d H:i:s");
	   	// ---- new number hotel bed baru
		$new_hbid=$this->get_var('new_hbid');		
		$regpid=$this->get_var('regpid');
		$get_req_hcid = $this->get_var('req_hcid', 'null');

		$new_hcidnya = $base->dbGetOne("SELECT hcid FROM vhotel_allbed WHERE hbid = ".$new_hbid);
		$is_spesial = $base->dbGetOne("SELECT special_class FROM hotel_class WHERE hcid = ".$new_hcidnya);

		// start hendri 06-05-2019 #hak kelas bpjs
		$new_kelas = $this->get_var('new_kelas');
		if($new_kelas != 'VIP') {
			$new_kelas = str_replace("KELAS", "", trim($this->get_var('new_kelas')));
		}
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
		$arr_ifirm_bpjs = explode(",", $ifirm_bpjs);

		$data_pasien = $base->dbQuery("SELECT r.ifirm_id, p.hak_kelas, p.pid FROM regpatient r JOIN person p ON p.pid=r.pid WHERE r.regpid={$regpid}");
		  
		if(in_array($data_pasien->fields['ifirm_id'], $arr_ifirm_bpjs)) {
			$cek_kelas = $this->cek_kelas_tanggungan_bpjs($base, $data_pasien->fields['pid'], trim($data_pasien->fields['hak_kelas']), $new_kelas);
			if($is_spesial != 't'){
				if(!$cek_kelas) {
					die('<script>alert(\'Kelas Yang Dipilih Tidak Boleh Melebihi Satu Tingkat ( '.$new_kelas.' ) Dari Hak Kelas ( '.$data_pasien->fields['hak_kelas'].' ) \');window.close();</script>');
				}
			}
		}
		// end hendri 06-05-2019 #hak kelas bpjs
		
		$sqr = "SELECT fgid FROM regpatient WHERE regpid = $regpid";
		$rr = $base->dbQuery($sqr);
		
		$hrid = $base->dbGetOne("SELECT hrid FROM hotel_bed WHERE hbid =".$new_hbid);
		$sql  = "SELECT a.hnsid, a.hcid, b.urutan FROM hotel_room a, hotel_class b WHERE a.hcid = b.hcid AND a.hrid=".$hrid;
		$rs_info = $base->dbQuery($sql);
		$hnsid=$rs_info->fields['hnsid'];
		$hcid=$rs_info->fields['hcid'];
		
		
		// ---- old number hotel bed
		$hbid=$this->get_var('hbid');
		$create_id=$_SESSION['userdata']->pid;

		//cek if old hcid == new,hcid
		$newurutanhcid = $base->dbGetOne("SELECT urutan FROM vhotel_allbed WHERE hbid=$new_hbid");
		$oldurutanhcid = $base->dbGetOne("SELECT urutan FROM vhotel_allbed WHERE hbid=$hbid");

		$sql = "SELECT hbid FROM hotel_bed WHERE hbid = '$new_hbid' AND is_booked = 'f' AND is_temporary_closed = 'f'";
		$chbid = $base->dbGetOne($sql);

		if ($chbid != $new_hbid)
    	{
      		die('<script language="javascript">
      				alert(\'Tempat Tidur Sudah Terisi, Silahkan Pilih Tempat Tidur Lain !!! \');
      				window.location.replace("?mod=pasien_transfer&pid=&nama=&regpid='.$regpid.'&hbid='.$hbid.'&req_hcid='.$get_req_hcid.'");
      			</script>');
    	}
		
		$skip_update = $this->get_var('skip_update');
		
		if($skip_update != 't')
		{
			//cek configs_rs
			$update_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'update_transfer_to_higher_class'");

			if($update_price=='t')
			{
				//check kalo dari atau ke kelas yang spesial_class = true skip update tarif 
				$spesialhciddari = $base->dbgetone("SELECT b.special_class FROM vhotel_allbed a,hotel_class b WHERE a.hcid=b.hcid AND hbid=$hbid");
				$spesialhcidke	 = $base->dbgetone("SELECT b.special_class FROM vhotel_allbed a,hotel_class b WHERE a.hcid=b.hcid AND hbid=$new_hbid");
				$status_spesial = false;
				
				if($spesialhciddari == 't' || $spesialhcidke == 't')
				{
					$status_spesial = true;
				}

				if(!$status_spesial) // jika asal atau tujuan adalah special class maka tidak perlu update tarif
				{
					// jika kelas yang baru lebih tinggi dari kelas yang lama maka tanyakan ada tarif yang mau di update atau tidak.
					if($newurutanhcid < $oldurutanhcid)
					{	
						die("<script>
							window.location.replace('?mod=hotelservice_popup&cmd=cek_update_tarif&regpid=".$regpid."&new_hbid=".$new_hbid."&hbid=".$hbid."&req_hcid=".$get_req_hcid."&".MYSID."');
						 </script>");
					}

					// cek juga apakah tarif kamar nya lebih tinggi atau ngga
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
					$price_new = $base->dbGetOne("SELECT b.tarif 
												FROM vhotel_allbed a, hotel_tarif b 
												WHERE a.hcid = b.hcid AND 
														b.fgid = ".$rr->fields['fgid']." AND 
														b.periode_start < '".$periode_date."' AND 
														a.hbid=$new_hbid");
					$price_old= $base->dbGetOne("SELECT b.tarif 
												FROM vhotel_allbed a, hotel_tarif b 
												WHERE a.hcid = b.hcid AND 
														b.fgid = ".$rr->fields['fgid']." AND 
														b.periode_start < '".$periode_date."' AND 
														a.hbid=$hbid");
					//echo "price_new = ".$price_new.", price_old = ".$price_old;

					// jika tarif tujuan lebih mahal maka tanya apakah akan merubah tarif atau tidak
					if($price_new > $price_old) 
					{	
						die("<script>
							if(confirm('Tarif kamar yang dituju lebih tinggi dari tarif kamar sebelumnya, apakah anda ingin melakukan proses Update Tarif ? (Cancel jika ingin transfer saja)'))
							{
								window.location.replace('?mod=hotelservice_popup&cmd=cek_update_tarif&regpid=".$regpid."&new_hbid=".$new_hbid."&hbid=".$hbid."&req_hcid=".$get_req_hcid."&".MYSID."');
							}
							else
							{
								window.location.replace('?mod=act_pasien_transfer&regpid=".$regpid."&new_hbid=".$new_hbid."&hbid=".$hbid."&req_hcid=".$get_req_hcid."&skip_update=t&".MYSID."');
							}
						 </script>");
					}
				}
			}
		}
		
        //validasi room Erik
        //ditutup ku yahya
	/*$new_kelas = $this->get_var('new_kelas');
		$kelas     = $this->get_var('kelas');
        if($new_kelas == $kelas){
            echo "<script>alert('".$base->getLang('Pasien tidak dapat ditransfer ke kelas yang sama')."');</script>";
            $this->sub_patient_transfer_bed($base);
            return;   
        }*/
		#die(print_r($_GET));
        
        
    $base->db->beginTrans();

    // s: pasien titipan
    $sqp = "SELECT a.current_bed_nr, a.req_hcid, b.hcid 
						FROM regpatient a 
								INNER JOIN vhotel_allbed b ON b.hbid=a.current_bed_nr
						WHERE a.regpid = {$regpid}";
		$rp = $base->dbquery($sqp);
		// e: pasien titipan

		// cek data bed lama masih valid (untuk handling apakah transfer diwaktu bersamaan) sebelum di lanjutkan
		if($rp->fields['current_bed_nr']!=$hbid)
		{
			die("DB ERROR: Bed yang ditempati (current_bed_nr:".$rp->fields['current_bed_nr'].") tidak sama dengan Bed Asal transfer (hbid:".$hbid.").");
		}

		//update
		$sql = "UPDATE regpatient SET current_bed_nr=$new_hbid, req_hcid=$get_req_hcid WHERE regpid=$regpid";
		$rs = $base->dbquery($sql);
		if (!$rs)
		{
			$msg = $base->db->errormsg();
			$base->db->rollbackTrans();
			die("DB ERROR: $msg");
		}
		
		//update bed
		$sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
		$rs = $base->dbquery($sql);
		$price = $rs->fields['stdprice'];

		if($rs->fields['start_booked']=='')
		{
			die("DB ERROR: hotel_bed.start_booked kosong, harap hubungi admin. (hbid=$hbid)");
		}

		$start_date = date("Y-m-d H:i:s", strtotime($rs->fields['start_booked']));
		$exit_date = date("Y-m-d H:i:s");
			
		// 110681 
			
		$sql = "UPDATE hotel_bed SET is_booked='f',start_booked=NULL,last_booked=NOW() WHERE hbid=$hbid";
		$rs = $base->dbquery($sql);
		/*$sql = "UPDATE hotel_bed SET is_booked='t' WHERE hbid=$new_hbid";
		if ($rs) $rs = $base->dbquery($sql);
		$sql = "UPDATE hotel_bed SET start_booked=NOW() WHERE hbid=$new_hbid";
		if ($rs) $rs = $base->dbquery($sql);*/
		//dijadiin 1 query
		$sql = "UPDATE hotel_bed SET is_booked='t', start_booked=NOW() WHERE hbid=$new_hbid";
		$rs = $base->dbquery($sql);

	    //cek if old hcid == new,hcid
	    $newhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
	    $oldhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$hbid");

		// kalau kelas nya beda atau sama generate aja patient_bed_usage, jgn update lagi start_datenya
	    //echo "start_date".$start_date;
	    /*if ($oldhcid != $newhcid)
	    {
		*/
			//insert patient_bed_usage
			$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id,hbid_to) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id,$new_hbid)";
			if ($rs) $rs = $base->dbquery($sql);
	    /*}
	    else
	    {
			$sql = "UPDATE hotel_bed SET start_booked='{$start_date}' WHERE hbid=$new_hbid";
			if ($rs) $rs = $base->dbquery($sql);
	    }*/

	    // s: pasien titipan
	    if($get_req_hcid <> $rp->fields['req_hcid']) 
		{
			$sqm = "SELECT MAX(a.pbuid) as pbuid FROM patient_bed_usage a WHERE a.regpid = {$regpid}";
  		$max_pbuid = $base->dbGetOne($sqm);

			$sql_hrc = "SELECT * FROM history_request_class WHERE 1=2";
			$hrc = $base->dbquery($sql_hrc);

			$rec = array();
			$rec['pbuid'] = $max_pbuid;
			$rec['regpid'] = $regpid;
			$rec['before_bed_nr'] = $rp->fields['current_bed_nr'];
		  $rec['current_bed_nr'] = $new_hbid;
		  $rec['req_hcid_before'] = $rp->fields['req_hcid'];
		  $rec['req_hcid'] = $get_req_hcid==''?'null':$get_req_hcid;
		  $rec['notes'] = 'transfer ruangan';
		  $rec['create_id'] = $this->S['userdata']->pid;

		  $sqlu = $base->db->getInsertSQL($hrc, $rec);
		  if ($rs) $rs = $base->dbquery($sqlu);		  
		}

		if($get_req_hcid > 0) 
	  {
	  	// cek sudah ada data di table patient_request_class per hari ini
	  	$sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
		  $rc = $base->dbquery($sqc);

		  if($rc->EOF) { // insert			  	
		  	$sqlu = "INSERT INTO patient_request_class (regpid,req_hcid,req_date,create_id) VALUES ({$regpid},{$get_req_hcid}, now(), {$this->S['userdata']->pid})";
		  	if($rs) $rs = $base->dbquery($sqlu);
		  } else { // update			  	
		  	$sqlu = "UPDATE patient_request_class SET req_hcid = {$get_req_hcid} WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
		  	if($rs) $rs = $base->dbquery($sqlu);
		  }
	  }	else {
	  	// cek sudah ada data di table patient_request_class per hari ini
	  	$sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
		  $rc = $base->dbquery($sqc);

		  if(!$rc->EOF) {
		  	$sqlu = "DELETE FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
		  	if($rs) $rs = $base->dbquery($sqlu);
		  }
	  }
		// e: pasien titipan
		
		if($_SESSION['userdata']->pid == 1) {
			$sql = "INSERT INTO history_transfer_pasien(regpid,hbid,start_date,exit_date,hbid_to,create_id,create_time,modify_id,modify_time) VALUES($regpid,$hbid,'{$start_date}','{$exit_date}',$new_hbid,$create_id,'now()',$create_id,'now()')";
			if ($rs) $rs = $base->dbquery($sql);
		}
		
		# Tarif OK berubah jika di transfer ke kelas yang biayanya lebih besar
		# Cek Kelas Tertinggi
				
		# Tarif Kelas Sebelumnya
		 $sqc = "SELECT d.hcid, (COALESCE(d.cost_dr,0)+COALESCE(d.sales_rs,0)) as tarif
						FROM or_order a, or_order_tdk b, or_tindakan c, or_tarif_standard d
						WHERE a.ooid = b.ooid AND a.regpid=$regpid AND a.hcid = b.hcid AND
									b.otdkid = c.otdkid AND c.otdkid = d.otdkid AND 
									b.hcid = d.hcid AND d.ttid = (
												 SELECT y.ttid FROM or_order_dokter x, person y
												 WHERE x.is_anastesi = false AND x.is_asisten = false AND 
															 x.doctor_id = y.pid AND x.ooid = a.ooid AND x.ootid = b.ootid 
												 ORDER BY x.oodid
												 LIMIT 1) AND d.fgid = " . $rr->fields['fgid'] . "
						ORDER BY tarif DESC LIMIT 1";
		$rc = $base->dbQuery($sqc);
		
		# Tarif Kelas Transfer
		$sqt = "SELECT d.hcid, (COALESCE(d.cost_dr,0)+COALESCE(d.sales_rs,0)) as tarif
						FROM or_order a, or_order_tdk b, or_tindakan c, or_tarif_standard d
						WHERE a.ooid = b.ooid AND a.regpid=$regpid AND a.hcid = b.hcid AND
									b.otdkid = c.otdkid AND c.otdkid = d.otdkid AND 
									$newhcid = d.hcid AND d.ttid = (
												 SELECT y.ttid FROM or_order_dokter x, person y
												 WHERE x.is_anastesi = false AND x.is_asisten = false AND 
															 x.doctor_id = y.pid AND x.ooid = a.ooid AND x.ootid = b.ootid 
												 ORDER BY x.oodid
												 LIMIT 1) AND d.fgid = " . $rr->fields['fgid'] . "
						ORDER BY tarif DESC LIMIT 1";
		$rt = $base->dbQuery($sqt);
				
		# Bila ada harga baru yg lebih tinggi berarti tindakan OK yang terdahulu di update mengikuti tarif yang lebih besar begitu juga dengan status kelas nya		
		if(!$rc->EOF && $rc->fields['hcid'] <> $newhcid && $rc->fields['tarif'] < $rt->fields['tarif'] && $rt->fields['hcid'] <> 8 && $rt->fields['hcid'] <> 9 && $rt->fields['hcid'] <> 10 && $rt->fields['hcid'] <> 14 && $rt->fields['hcid'] <> 15 && $rc->fields['hcid'] <> 8 && $rc->fields['hcid'] <> 9 && $rc->fields['hcid'] <> 10 && $rc->fields['hcid'] <> 14 && $rc->fields['hcid'] <> 15) {
			$recOKTDK['hcid'] = $newhcid;
			$sqd = "SELECT * FROM or_order_tdk WHERE ooid IN (SELECT x.ooid FROM or_order x WHERE x.regpid = $regpid)";
			$rd = $base->dbQuery($sqd);
			$sqlu = $base->db->getUpdateSql($rd, $recOKTDK);			
			if ($rs) $rs = $base->dbquery($sqlu);
		
			$recOK['hcid'] = $newhcid;
			$recOK['modify_id'] = $create_id;
			$recOK['modify_time'] = $date_now;
			
			$sqd = "SELECT * FROM or_order WHERE regpid = $regpid";
			$rd = $base->dbQuery($sqd);
			$sqlu = $base->db->getUpdateSql($rd, $recOK);			
			if ($rs) $rs = $base->dbquery($sqlu);
			
			//cek ke konfigurasi apakah pemakaian alat di charge ke pasien
			$cekalatok = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'or_use_equipment_charge'");
			
			$sql_ok_alat = "SELECT * FROM or_order_alat WHERE regpid = $regpid";
			$rs_ok_alat = $base->dbquery($sql_ok_alat);
			if(!$rs_ok_alat->EOF && $cekalatok=='t') while(!$rs_ok_alat->EOF) {
				$sqlu = "DELETE FROM or_order_alat WHERE ooaid = " . $rs_ok_alat->fields['ooaid'];
				if ($rs) $rs = $base->dbquery($sqlu);
				
				$record_alat = '';
				$record_alat['ooid'] = $rs_ok_alat->fields['ooid'];
				$record_alat['regpid'] = $regpid;
				$record_alat['tgl_pakai'] = $rs_ok_alat->fields['tgl_pakai'];
				$record_alat['create_id'] = $rs_ok_alat->fields['create_id'];
				$record_alat['create_time'] = $rs_ok_alat->fields['create_time'];
				$record_alat['modify_id'] = $_SESSION['userdata']->pid;
				$record_alat['modify_time'] = $date_now;
				
				#$record_alat['eqid'] = $v[0];
				#if ($v[1] != '') 	$record_alat['etid']=$v[1];
				$record_alat['numcount'] = 1;
				$record_alat['doctor_id']= $rs_ok_alat->fields['doctor_id'];
				$record_alat['otdkid'] = $rs_ok_alat->fields['otdkid'];
				$record_alat['ootid'] = $rs_ok_alat->fields['ootid'];
				$record_alat['use_type'] = $rs_ok_alat->fields['use_type'];
				
				$sql ="select * from or_order_alat where ooaid =-1";
				$rs = $base->dbquery($sql);
				$sql = $base->db->getInsertSQL($rs,$record_alat);
				if($rs) $rs  = $base->dbquery($sql);
				
				$rs_ok_alat->moveNext();
			}			
		}
		# OK 
		
		# START : VK
		# Tarif VK berubah jika di transfer ke kelas yang biayanya lebih besar
		# Cek apakah ada tindakan VK		
		# Cek Tarif Sebelum dengan Sesudah
		
		// Cek apakah ada tindakan VK
		$sqc = "SELECT bill_id FROM bill_patient_row WHERE regpid = $regpid AND bphid = 14 LIMIT 1";
		$rc = $base->dbquery($sqc);
		
		if(!$rc->EOF) {									
			//$sqo = "SELECT b.ptiid as pjid, b.ttid, b.fgid FROM ob_order a, poly_tdk_tarif b WHERE a.prstid = b.pttid AND a.oboid = " . $rc->fields['bill_id'];
			$sqo = "SELECT b.ptiid as pjid, b.ttid, b.fgid FROM ob_order_detail c, ob_order a, poly_tdk_tarif b WHERE c.oboid = a.oboid AND a.prstid = b.pttid AND c.obodid = " . $rc->fields['bill_id']." LIMIT 1";
			$ro = $base->dbquery($sqo);
			//$pjid = ($ro->EOF)?-1:$ro->fields['pjid'];
                        //$ttid = ($ro->EOF)?-1:$ro->fields['ttid'];
                        //$myfgid = ($ro->EOF)?-100:$ro->fields['fgid'];	
			// cek tarif persalinan (sebelum)
			$sql_old = "select tarif_jasa from vpersalinan_tarif where pjid=".$ro->fields['pjid']." and hcid={$oldhcid} AND ttid = " . $ro->fields['ttid'] . " AND fgid = ". $ro->fields['fgid'];
			$tarif_jasa_old = $base->dbGetOne($sql_old);
			
			// cek tarif persalinan (sesudah)
			$sql_new = "select prstid, tarif_jasa from vpersalinan_tarif where pjid=".$ro->fields['pjid']." and hcid={$newhcid} AND ttid = " . $ro->fields['ttid'] . " AND fgid = ".$ro->fields['fgid'];
			$rs_new = $base->dbquery($sql_new);
			
			// perbandingan tarif
			// apbila kelas baru tarifnya lebih tinggi maka eksekusi pergantian tarif tagihan VK
			if($rs_new->fields['tarif_jasa'] > $tarif_jasa_old) {
				$sql = "SELECT * FROM ob_order WHERE oboid = " . $rc->fields['bill_id'];
				$rs  = $base->dbquery($sql);
				
				$recOB['prstid'] = $rs_new->fields['prstid'];
				$recOB['hcid'] = $newhcid;
				$recOB['modify_id'] = $_SESSION['userdata']->pid;
				$recOB['modify_time'] = $exit_date;
				
				$sqlu = $base->db->getUpdateSQL($rs, $recOB);
				if($rs) $rs  = $base->dbquery($sqlu);
			}
		}
		# END : VK
		
		$this->_setIsDiffer($base, $regpid, $new_hbid);
	
		if (!$rs)
		{
		  $msg = $base->db->errormsg();
		  $base->db->rollbackTrans();
		  die("DB ERROR: $msg");
		}
			
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die('END OF DEBUG');
		}	
		
		$base->db->commitTrans();

		//B: websocket plasma ranap
		loadClass('modules.person.patient.plasma');
		$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
		$ws = plasma::update_dashboard_ranap($ip_nodejs, array( 'mode' => 'refresh' ));
		//E: websocket plasma ranap

		/*
			die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
		*/
		//die();
	//	die("<script language=\"javascript\">window.opener.location='?mod=hotelservice_occupation&hnsid=".$hnsid."&hcid=".$hcid."&".MYSID."';window.close();</script>");

				die("<script language=\"javascript\">window.opener.location='?mod=act_hotelservice_search_patient_2&".MYSID."';window.close();</script>");
	}/*}}}*/	

  function sub_cek_update_tarif($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');
		$get_req_hcid = $this->get_var('req_hcid');
	
		$newclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$hbid");
	  
		$tpl = $base->_get_tpl('transfer_update_tarif.html');
		$tpl->defineDynamicBlock('row');
				
		$sql = "Select distinct a.bphid, b.hdrname, b.no_urut
				from bill_patient_row a, bill_patient_header b 
				where a.regpid = ".$regpid." AND 
					  a.bphid = b.bphid
				ORDER BY b.no_urut ";
		$rs = $base->dbquery($sql);
		
		
		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'	=> $no,
				'VBPHID' => $rs->fields['bphid'],
				'VAUTO_CHECKED'=> ($rs->fields['bphid'] == '9' or $rs->fields['bphid']=='10' or $rs->fields['bphid']=='11') ? 'checked="checked"' : '',
				'VKOMP' => $rs->fields['hdrname'],
				'SHOWKAMAR'	=> ($rs->fields['bphid']==7)?'none':'',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$sql_cek_bayi = "SELECT child_regpid as regpid FROM mom_child WHERE regpid={$regpid}";
		$rs_cek_bayi = $base->dbquery($sql_cek_bayi);
		
		// jika ada relasi dengan bayi nya, maka eksekusi update tarif bayi mengikuti tarif ibu di transfer
		if(!$rs_cek_bayi->EOF)
		{
			$noneanak = "";
		}
		else
		{
			$noneanak = "none";
		}
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Ubah tarif ke kelas yang baru'),
			'Kelas Baru'	=> $base->getLang('Kelas Baru'),
			'Kelas Lama'	=> $base->getLang('Kelas Lama'),
			'Ya'			=> $base->getLang('Ya'),
			'Tidak'			=> $base->getLang('Tidak'),
			'Tagihan Bayi Ikut Ke Tarif Ibu Nya' => $base->getLang('Tagihan Bayi Ikut Ke Tarif Ibu Nya'),
			'Yakin beserta tagihan bayinya' => $base->getLang('Yakin beserta tagihan bayinya'),
			'VKelas Baru'	=> $newclass_name,
			'VKelas Lama'	=> $oldclass_name,
			'REGPID'		=> $regpid,
			'NEW_HBID'		=> $new_hbid,
			'HBID'			=> $hbid,
			'SID'			=> MYSID,
			'bphid_count'	=> $no,
			'noneanak'		=> $noneanak,
			'req_hcid'		=> $get_req_hcid
		));
		
		$this->tpl = $tpl;
  }

  function sub_act_update_tarif($base)/*{{{*/
  {
		//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
		
	  	// HASIL MERGE BAYI DAN MERGE TAGIHAN TIDAK DIUPDATE		
	  
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');		
		$bphid = $this->get_var('bphid');
		$is_bayi = $this->get_var('is_bayi');
		$get_req_hcid = $this->get_var('req_hcid');
		
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);
		if($cek_paket =='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
		if($cek_paket != '' && $cek_paket != 0) // kalo ada paket
		{
				 echo"<script language='javascript'>alert('WARNING : PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET PASIEN DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				die();
		}
				
		$fgid = $base->dbgetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = ".$regpid);
		if($fgid=='') $fgid = 1;
		
		$newhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$hbid");
		
		$base->db->beginTrans();
		$ok = true;

		// s: pasien titipan
		$sqp = "SELECT a.current_bed_nr, a.req_hcid, b.hcid 
		        FROM regpatient a 
		                INNER JOIN vhotel_allbed b ON b.hbid=a.current_bed_nr
		        WHERE a.regpid = {$regpid}";
		$rp = $base->dbquery($sqp);
		// e: pasien titipan

		$sql = "UPDATE regpatient SET current_bed_nr=$new_hbid, req_hcid=$get_req_hcid WHERE regpid=$regpid";
		$ok = $base->dbquery($sql);

    $this->_setIsDiffer($base, $regpid, $new_hbid);
		
		//update bed
		$sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
		$rs = $base->dbquery($sql);
		$price = $rs->fields['stdprice'];

		if($rs->fields['start_booked']=='')
		{
			die("DB ERROR: hotel_bed.start_booked kosong, harap hubungi admin. (hbid=$hbid)");
		}
		
		$start_date = $rs->fields['start_booked'];		
		if($start_date=='') // kalau kosong cek exit date terakhir		
			$start_date = $base->dbgetone("SELECT MAX(exit_date) FROM patient_bed_usage WHERE regpid = ".$regpid);
		if($start_date=='') //kalau masih kosong juga pakai regdate
			$start_date = $base->dbgetone("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);
			
		$start_date = date("Y-m-d H:i:s", strtotime($start_date));
		$exit_date = date("Y-m-d H:i:s");
			
		// 110681 
			
		$sql = "UPDATE hotel_bed SET is_booked='f',start_booked=NULL,last_booked=NOW() WHERE hbid=$hbid";
		$ok = $base->dbquery($sql);
		
		$sql = "UPDATE hotel_bed 
				SET is_booked='t',
					start_booked=NOW() 
				WHERE hbid=$new_hbid";
		if ($ok) $ok = $base->dbquery($sql);
	
		// kalau kelas nya beda atau sama generate aja patient_bed_usage, jgn update lagi start_datenya
		/*if ($oldhcid != $newhcid)
		{*/
			//insert patient_bed_usage
			$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id,hbid_to) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$new_hbid)";
			if ($ok) $ok = $base->dbquery($sql);
		/*}
		else
		{
			$sql = "UPDATE hotel_bed SET start_booked='{$start_date}' WHERE hbid=$new_hbid";
			if ($ok) $ok = $base->dbquery($sql);
		}*/

		// s: pasien titipan
		if($get_req_hcid <> $rp->fields['req_hcid']) 
		{
		    $sqm = "SELECT MAX(a.pbuid) as pbuid FROM patient_bed_usage a WHERE a.regpid = {$regpid}";
		    $max_pbuid = $base->dbGetOne($sqm);

		    $sql_hrc = "SELECT * FROM history_request_class WHERE 1=2";
		    $hrc = $base->dbquery($sql_hrc);

		    $rec = array();
		    $rec['pbuid'] = $max_pbuid;
		    $rec['regpid'] = $regpid;
		    $rec['before_bed_nr'] = $rp->fields['current_bed_nr'];
		    $rec['current_bed_nr'] = $new_hbid;
		    $rec['req_hcid_before'] = $rp->fields['req_hcid'];
		    $rec['req_hcid'] = $get_req_hcid==''?'null':$get_req_hcid;
		    $rec['notes'] = 'transfer ruangan';
		    $rec['create_id'] = $this->S['userdata']->pid;

		    $sqlu = $base->db->getInsertSQL($hrc, $rec);
		    if ($rs) $rs = $base->dbquery($sqlu);		    
		}

		if($get_req_hcid > 0) 
    {
        // cek sudah ada data di table patient_request_class per hari ini
        $sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
        $rc = $base->dbquery($sqc);

        if($rc->EOF) { // insert              
            $sqlu = "INSERT INTO patient_request_class (regpid,req_hcid,req_date,create_id) VALUES ({$regpid},{$get_req_hcid}, now(), {$this->S['userdata']->pid})";
            if($rs) $rs = $base->dbquery($sqlu);
        } else { // update                
            $sqlu = "UPDATE patient_request_class SET req_hcid = {$get_req_hcid} WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
            if($rs) $rs = $base->dbquery($sqlu);
        }
    } else {
        // cek sudah ada data di table patient_request_class per hari ini
        $sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
        $rc = $base->dbquery($sqc);

        if(!$rc->EOF) {
            $sqlu = "DELETE FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
            if($rs) $rs = $base->dbquery($sqlu);
        }
    }
		// e: pasien titipan
		
		//if($_SESSION['userdata']->pid == 1) {
			$sql = "INSERT INTO history_transfer_pasien(regpid,hbid,start_date,exit_date,hbid_to,create_id,create_time,modify_id,modify_time) VALUES($regpid,$hbid,'{$start_date}','{$exit_date}',$new_hbid,".$_SESSION['userdata']->pid.",'now()',".$_SESSION['userdata']->pid.",'now()')";
			if ($rs) $rs = $base->dbquery($sql);
		//}
		
		if(is_array($bphid))
		{
			$ok = $this->_update_transfer_tarif_bill($base, $bphid, $regpid, $newhcid, $fgid);
			
			// jika punya bayi dan terelasi dengan bayi nya 
			// yaitu di table mom_child			
			if($is_bayi == 't')
			{
				$sql_cek_bayi = "SELECT child_regpid as regpid FROM mom_child WHERE regpid={$regpid}";
				$rs_cek_bayi = $base->dbquery($sql_cek_bayi);
				
				// jika ada relasi dengan bayi nya, maka eksekusi update tarif bayi mengikuti tarif ibu di transfer
				while(!$rs_cek_bayi->EOF)
				{
					// cek kelas bayinya 
					$special_class  = $base->dbgetone("SELECT c.special_class 
									  FROM regpatient a, vhotel_allbed b, hotel_class c
									  WHERE a.current_bed_nr = b.hbid AND b.hcid = c.hcid
										AND a.regpid = ".$rs_cek_bayi->fields['regpid']);
					//echo 'special : '.$special_class;

					// hanya update tarif bayi jika bukan kelas khusus
					if($special_class != 't')
					{
						//echo 'bayi : '.$rs_cek_bayi->fields['regpid'];

						$sql_bayi = "Select distinct a.bphid, b.hdrname, b.no_urut
								from bill_patient_row a, bill_patient_header b 
								where a.regpid = ".$rs_cek_bayi->fields['regpid']." AND 
									  a.bphid = b.bphid AND a.bphid NOT IN (7)
								ORDER BY b.no_urut ";
						$rs_bayi = $base->dbquery($sql_bayi);
						
						// jika ada tagihan baru eksekusi
						if(!$rs_bayi->EOF)
						{
							$no_bayi = 1;
							while(!$rs_bayi->EOF)
							{
								$bphid_bayi[$no_bayi] = $rs_bayi->fields['bphid'];
								$no_bayi++;
								$rs_bayi->moveNext();
							}
						
							$ok = $this->_update_transfer_tarif_bill($base, $bphid_bayi, $rs_cek_bayi->fields['regpid'], $newhcid, $fgid);						
						}					
					}
					
					$rs_cek_bayi->movenext();
				}
			}									
		} // if(is_array($bphid))
		
		//echo 'test:'.$ok;	
				
		$hnsid = $base->dbGetOne("SELECT a.hnsid FROM hotel_room a, hotel_bed b WHERE a.hrid = b.hrid AND b.hbid=".$new_hbid);
	
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
	
		if($ok)
		{
			$base->db->CommitTrans();		
			//die("<script language=\"javascript\">window.opener.location='?mod=hotelservice_occupation&hnsid=".$hnsid."&hcid=".$newhcid."&".MYSID."';window.close();</script>");
			die("<script language=\"javascript\">window.opener.location='?mod=act_hotelservice_search_patient_2&".MYSID."';window.close();</script>");
		}
		else
		{
			$base->db->rollBackTrans();
			die("<script language=\"javascript\">alert('Gagall Transfer');window.close();</script>");
		}
		
  }

  function sub_cek_update_tarif_15nov2016($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');
	
		$newclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$hbid");
	  
		$tpl = $base->_get_tpl('transfer_update_tarif.html');
		$tpl->defineDynamicBlock('row');
				
		$sql = "Select distinct a.bphid, b.hdrname, b.no_urut
				from bill_patient_row a, bill_patient_header b 
				where a.regpid = ".$regpid." AND 
					  a.bphid = b.bphid
				ORDER BY b.no_urut ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'	=> $no,
				'VBPHID' => $rs->fields['bphid'],
				'VKOMP' => $rs->fields['hdrname'],
				'SHOWKAMAR'	=> ($rs->fields['bphid']==7)?'none':'',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$sql_cek_bayi = "SELECT child_regpid as regpid FROM mom_child WHERE regpid={$regpid}";
		$rs_cek_bayi = $base->dbquery($sql_cek_bayi);
		
		// jika ada relasi dengan bayi nya, maka eksekusi update tarif bayi mengikuti tarif ibu di transfer
		if(!$rs_cek_bayi->EOF)
		{
			$noneanak = "";
		}
		else
		{
			$noneanak = "none";
		}
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Ubah tarif ke kelas yang baru'),
			'Kelas Baru'	=> $base->getLang('Kelas Baru'),
			'Kelas Lama'	=> $base->getLang('Kelas Lama'),
			'Ya'			=> $base->getLang('Ya'),
			'Tidak'			=> $base->getLang('Tidak'),
			'Tagihan Bayi Ikut Ke Tarif Ibu Nya' => $base->getLang('Tagihan Bayi Ikut Ke Tarif Ibu Nya'),
			'Yakin beserta tagihan bayinya' => $base->getLang('Yakin beserta tagihan bayinya'),
			'VKelas Baru'	=> $newclass_name,
			'VKelas Lama'	=> $oldclass_name,
			'REGPID'		=> $regpid,
			'NEW_HBID'		=> $new_hbid,
			'HBID'			=> $hbid,
			'SID'			=> MYSID,
			'bphid_count'	=> $no,
			'noneanak'		=> $noneanak,
		));
		
		$this->tpl = $tpl;
  }

  function sub_act_update_tarif_15nov2016($base)/*{{{*/
  {
		//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
		
	  	// HASIL MERGE BAYI DAN MERGE TAGIHAN TIDAK DIUPDATE		
	  
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');		
		$bphid = $this->get_var('bphid');
		$is_bayi = $this->get_var('is_bayi');
		
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);
		if($cek_paket =='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
		if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert('WARNING : PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET PASIEN DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				die();
		}
				
		$fgid = $base->dbgetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = ".$regpid);
		if($fgid=='') $fgid = 1;
		
		$newhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$hbid");
		
		$base->db->beginTrans();
		$ok = true;

		$sql = "UPDATE regpatient SET current_bed_nr=$new_hbid WHERE regpid=$regpid";
		$ok = $base->dbquery($sql);
		
		//update bed
		$sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
		$rs = $base->dbquery($sql);
		$price = $rs->fields['stdprice'];
		
		$start_date = $rs->fields['start_booked'];		
		if($start_date=='') // kalau kosong cek exit date terakhir		
			$start_date = $base->dbgetone("SELECT MAX(exit_date) FROM patient_bed_usage WHERE regpid = ".$regpid);
		if($start_date=='') //kalau masih kosong juga pakai regdate
			$start_date = $base->dbgetone("SELECT reg_date FROM regpatient WHERE regpid = ".$regpid);
			
		$exit_date = date("Y-m-d H:i:s");
			
		// 110681 
			
		$sql = "UPDATE hotel_bed SET is_booked='f',start_booked=NULL,last_booked=NOW() WHERE hbid=$hbid";
		$ok = $base->dbquery($sql);
		
		$sql = "UPDATE hotel_bed 
				SET is_booked='t',
					start_booked=NOW() 
				WHERE hbid=$new_hbid";
		if ($ok) $ok = $base->dbquery($sql);
	
		if ($oldhcid != $newhcid)
		{
			//insert patient_bed_usage
			$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id,hbid_to) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$new_hbid)";
			if ($ok) $ok = $base->dbquery($sql);
		}
		else
		{
			$sql = "UPDATE hotel_bed SET start_booked='{$start_date}' WHERE hbid=$new_hbid";
			if ($ok) $ok = $base->dbquery($sql);
		}
		
		if(is_array($bphid))
		{
			$ok = $this->_update_transfer_tarif_bill($base, $bphid, $regpid, $newhcid, $fgid);
			
			// jika punya bayi dan terelasi dengan bayi nya 
			// yaitu di table mom_child			
			if($is_bayi == 't')
			{
				$sql_cek_bayi = "SELECT child_regpid as regpid FROM mom_child WHERE regpid={$regpid}";
				$rs_cek_bayi = $base->dbquery($sql_cek_bayi);
				
				// jika ada relasi dengan bayi nya, maka eksekusi update tarif bayi mengikuti tarif ibu di transfer
				while(!$rs_cek_bayi->EOF)
				{
					// cek kelas bayinya 
					$special_class  = $base->dbgetone("SELECT c.special_class 
									  FROM regpatient a, vhotel_allbed b, hotel_class c
									  WHERE a.current_bed_nr = b.hbid AND b.hcid = c.hcid
										AND a.regpid = ".$rs_cek_bayi->fields['regpid']);
					//echo 'special : '.$special_class;

					// hanya update tarif bayi jika bukan kelas khusus
					if($special_class != 't')
					{
						//echo 'bayi : '.$rs_cek_bayi->fields['regpid'];

						$sql_bayi = "Select distinct a.bphid, b.hdrname, b.no_urut
								from bill_patient_row a, bill_patient_header b 
								where a.regpid = ".$rs_cek_bayi->fields['regpid']." AND 
									  a.bphid = b.bphid AND a.bphid NOT IN (7)
								ORDER BY b.no_urut ";
						$rs_bayi = $base->dbquery($sql_bayi);
						
						// jika ada tagihan baru eksekusi
						if(!$rs_bayi->EOF)
						{
							$no_bayi = 1;
							while(!$rs_bayi->EOF)
							{
								$bphid_bayi[$no_bayi] = $rs_bayi->fields['bphid'];
								$no_bayi++;
								$rs_bayi->moveNext();
							}
						
							$ok = $this->_update_transfer_tarif_bill($base, $bphid_bayi, $rs_cek_bayi->fields['regpid'], $newhcid, $fgid);						
						}					
					}
					
					$rs_cek_bayi->movenext();
				}
			}									
		} // if(is_array($bphid))
		
		//echo 'test:'.$ok;	
				
		$hnsid = $base->dbGetOne("SELECT a.hnsid FROM hotel_room a, hotel_bed b WHERE a.hrid = b.hrid AND b.hbid=".$new_hbid);
	
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
	
		if($ok)
		{
			$base->db->CommitTrans();		
			die("<script language=\"javascript\">window.opener.location='?mod=hotelservice_occupation&hnsid=".$hnsid."&hcid=".$newhcid."&".MYSID."';window.close();</script>");
		}
		else
		{
			$base->db->rollBackTrans();
			die("<script language=\"javascript\">alert('Gagall Transfer');window.close();</script>");
		}
		
  }
  
	function _update_transfer_tarif_bill($base, $bphid, $regpid, $newhcid, $fgid)
	{	
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		$ok = true;

		foreach($bphid as $i => $val)
		{
			
			// BPHID 1 ADM PENDAFTARAN ngga ada tarif kelas
			
			// BPHID 2 ALAT
			if($val == 2)
			{
				$sql = "SELECT bill_id, input_date FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
									
				while(!$rs_det->EOF)
				{					
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
		
					$etid = $base->dbgetone("SELECT b.etid 
											 FROM patient_alat a, equipment_tarif b
											 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
												   a.regpid = $regpid AND
												   a.eqid = b.eqid AND
												   b.hcid = $newhcid AND
												   b.fgid = $fgid AND
												  b.periode_start <= '".$periode_date."'
												  AND (b.cost_dr + b.sales_rs) > 0
												  AND b.is_active = 't'
											  ORDER BY b.periode_start DESC
											  LIMIT 1");
					// kalo ngga ada cari harga standardnya
					if($etid == '' && $fgid != 1)
					{
						$etid = $base->dbgetone("SELECT b.etid 
												 FROM patient_alat a, equipment_tarif b
												 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
													   a.regpid = $regpid AND
													   a.eqid = b.eqid AND
													   b.hcid = $newhcid AND
													   b.fgid = 1 AND
												  		b.periode_start <= '".$periode_date."'
													  AND (b.cost_dr + b.sales_rs) > 0
													  AND b.is_active = 't'
												  ORDER BY b.periode_start DESC
												  LIMIT 1");
					}
					
					// kalo ngga ada juga harga standardnya jangan di update
					if($etid != '')
					{
						$sql_u = "UPDATE patient_alat SET etid = ".$etid." WHERE paid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
						$ok = $base->dbquery($sql_u);
					}
					
					$rs_det->moveNext();
				}
			} //if($val == 2)
			
			// BPHID 3 TINDAKAN
			if($val == 3)
			{
				$sql = "SELECT bill_id, doctor_id,input_date 
						FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				while(!$rs_det->EOF)
				{
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
					
					if($rs_det->fields['doctor_id'] < 0)
						$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$rs_det->fields['doctor_id']);
					else
						$ttid = 1;
						
					$pttid = $base->dbgetone("SELECT b.pttid 
											 FROM patient_tindakan a, poly_tdk_tarif b
											 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
												   a.regpid = $regpid AND
												   a.ptiid = b.ptiid AND
												   b.hcid = $newhcid AND
												   b.ttid = $ttid AND
												   b.fgid = $fgid 
													AND b.periode_start <= '".$periode_date."'
													AND b.tarif_tdk > 0
													AND b.is_active = 't'
											ORDER BY b.periode_start DESC
											LIMIT 1");
					// kalo ngga ada cari harga standardnya
					if($pttid == '' && $fgid != 1)
					{
						$pttid = $base->dbgetone("SELECT b.pttid 
												 FROM patient_tindakan a, poly_tdk_tarif b
												 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
													   a.regpid = $regpid AND
													   a.ptiid = b.ptiid AND
													   b.hcid = $newhcid AND
													   b.ttid = $ttid AND
													   b.fgid = 1
														AND b.periode_start <= '".$periode_date."'
														AND b.tarif_tdk > 0
														AND b.is_active = 't'
												ORDER BY b.periode_start DESC
												LIMIT 1 ");
					}
					
					// kalo ngga ada juga harga standardnya jangan di update
					if($pttid != '')
					{
						$sql_u = "UPDATE patient_tindakan SET pttid = ".$pttid." WHERE ptid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
						$ok = $base->dbquery($sql_u);
					}
					
					$rs_det->moveNext();
				}
			} // if($val == 3)
			
			// BPHID 4 laboratorium
			if($val == 4)
			{
				$sql = "SELECT bill_id FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				while(!$rs_det->EOF)
				{
					// cek dulu kelas yang lama
					$rs_header_det = $base->dbquery("SELECT a.locid, a.hcid 
													 FROM laboratory_order_chem a, laboratory_order_chem_detail b 
													 WHERE a.locid = b.locid AND b.lodid = ".$rs_det->fields['bill_id']);
													 
					// UPDATE DULU HCID di laboratoy_order_chem (hanya kalau berbeda)
					if($rs_header_det->fields['hcid'] != $newhcid)
					{						
						$sql_u = "UPDATE laboratory_order_chem SET hcid = $newhcid WHERE locid = ".$rs_header_det->fields['locid'];
						$ok = $base->dbquery($sql_u);
					}
					
					// update detailnya supaya insert ulang ke bill_patient_row		
					// menghapus dulu				
					$sql_u = "UPDATE laboratory_order_chem_detail SET is_billed = 'f' WHERE lodid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);				
					// insert ulang
					$sql_u = "UPDATE laboratory_order_chem_detail SET is_billed = 't' WHERE lodid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);
					
					$rs_det->moveNext();
				}
			} // if($val == 4)
			
			// BPHID 5 RADIOLOGI
			if($val == 5)
			{
				$sql = "SELECT bill_id FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				while(!$rs_det->EOF)
				{						
					// update detailnya supaya insert ulang ke bill_patient_row		
					// menghapus dulu dan update hcid		
					$sql_u = "UPDATE radiologi_order SET hcid = $newhcid, is_billed = 'f' WHERE roid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);				
					// insert ulang
					$sql_u = "UPDATE radiologi_order SET is_billed = 't' WHERE roid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);
					
					$rs_det->moveNext();
				}
			} // if($val == 5)
			
			// BPHID 6 KONSULTASI TINDAKAN
			if($val == 6)
			{
				$sql = "SELECT bill_id, doctor_id,input_date  FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				while(!$rs_det->EOF)
				{
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
					
					if($rs_det->fields['doctor_id'] < 0)
						$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$rs_det->fields['doctor_id']);
					else
						$ttid = 1;
						
					$pttid = $base->dbgetone("SELECT b.pttid 
											 FROM patient_tindakan a, poly_tdk_tarif b
											 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
												   a.regpid = $regpid AND
												   a.ptiid = b.ptiid AND
												   b.hcid = $newhcid AND
												   b.ttid = $ttid AND
												   b.fgid = $fgid
													AND b.periode_start <= '".$periode_date."'
													AND b.tarif_tdk > 0
													AND b.is_active = 't'
											ORDER BY b.periode_start DESC
											LIMIT 1");
					// kalo ngga ada cari harga standardnya
					if($pttid == '' && $fgid != 1)
					{
						$pttid = $base->dbgetone("SELECT b.pttid 
												 FROM patient_tindakan a, poly_tdk_tarif b
												 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
													   a.regpid = $regpid AND
													   a.ptiid = b.ptiid AND
													   b.hcid = $newhcid AND
													   b.ttid = $ttid AND
													   b.fgid = 1 
													AND b.periode_start <= '".$periode_date."'
													AND b.tarif_tdk > 0
													AND b.is_active = 't'
											ORDER BY b.periode_start DESC
											LIMIT 1");
					}
					
					// kalo ngga ada juga harga standardnya jangan di update
					if($pttid != '')
					{
						$sql_u = "UPDATE patient_tindakan SET pttid = ".$pttid." AND ptid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
						$ok = $base->dbquery($sql_u);
					}
					
					$rs_det->moveNext();
				}
			} // if($val == 6)
			
			// BPHID 7 KAMAR
			if($val == 7)
			{
				$sql = "SELECT DISTINCT bill_id FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				while(!$rs_det->EOF)
				{
					$sql_u = "UPDATE patient_bed_usage SET use_hcid_price = ".$newhcid." WHERE regpid=".$regpid." AND pbuid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);
					$rs_det->moveNext();
				}
			}// if($val == 7)
			
			// BPHID 8 VISITE DOKTER
			if($val == 8)
			{
				$sql = "SELECT bill_id FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				while(!$rs_det->EOF)
				{
					$sql_u = "UPDATE kunjungan_dokter SET hcid = ".$newhcid." WHERE regpid=".$regpid." AND kdid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);
					$rs_det->moveNext();
				}
			}// if($val == 8)				

			
			// BPHID 9 OPERASI
			if($val == 9)
			{
				$sql_u = "update or_order_tdk
							set hcid = ".$newhcid."
							where ooid in (SELECT ooid FROM or_order WHERE regpid = ".$regpid.")";
				$ok = $base->dbquery($sql_u);

				$sql_u = "update or_order
							set hcid = ".$newhcid."
							where regpid = ".$regpid."";
				$ok = $base->dbquery($sql_u);
			}// if($val == 9)	
			
			// BPHID 10, 11, 12 di skip aja karena sudah di wakilkan oleh BPHID 9 OPERASI
			
			// BPHID 13 PERSALINAN RUANGAN di skip aja diwakilkan oleh BPHID 14 PERSALINAN
			
			// BPHID 14 PERSALINAN
			if($val == 14)
			{
				$sql = "SELECT bill_id FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				$sql_u = "update ob_order
							set hcid = ".$newhcid."
							where oboid = (SELECT oboid FROM ob_order_detail WHERE obodid = ".$rs_det->fields['bill_id'].")";
				$ok = $base->dbquery($sql_u);
			}// if($val == 14)	
			
			// BPHID 15 BIAYA PARAMEDIS RUANGAN sudah di wakilkan oleh biaya kamar, itu juga kalau di confignya memang di gunakan
			
			// BPHID 16, 40 BIAYA OBAT
			if($val == 16 || $val == 40)
			{
				loadClass('modules.person.patient');
				$x = new patient($base);							
				
				// ifirm id paksa buat jadi 0 supaya tetap di update (karena ini memang tidak ada perubahan group tarif)
				$sqd_info = "SELECT a.pid, a.is_inpatient,0 as ifirm_id, a.ifirm_id as real_ifirm_id ,a.ins_pay_type, a.req_hcid, a.current_bed_nr, 
									(SELECT b.fgid FROM insurance_firm b WHERE b.ifirm_id = a.ifirm_id) as fgid
							 FROM regpatient  a
							 WHERE a.regpid=".$regpid;
				$rd_info = $base->dbQuery($sqd_info);
											
				$ifirm_id = $rd_info->fields['real_ifirm_id'];
											
				$sqd = "SELECT bprid, bphid, bill_id, numcount, regpid, doctor_id 
						FROM bill_patient_row 
						WHERE bpid IS NULL AND bphid NOT IN (16,40) AND regpid=".$regpid." ORDER BY bphid";
				$rd = $base->dbQuery($sqd);
				//echo "masuk";
				$x->_updatePerubahanTarifApotek($base, $rd_info, $regpid, $ok, $ifirm_id);
			//	echo $ok."masuk"			;
				# UNTUK RETUR----------------------------------------------------------
				$rs_retur = $base->dbquery("SELECT a.bprid,
												   a.numcount as numcount_retur,
												   a.amount as amount_retur,
												   b.numcount,
												   b.is_dijamin,
												   coalesce(b.amount,0) as amount,
												   coalesce(b.discount,0) as discount,
												   coalesce(b.potongan,0) as potongan
											FROM bill_patient_row a,
												 bill_patient_row b
											WHERE a.regpid = ".$regpid." AND
												  a.retur_bprid = b.bprid AND
												  a.retur_bprid IS NOT NULL AND
												  a.bpid IS NULL");
												  
				while(!$rs_retur->EOF)
				{
					$rs_retur->fields['numcount'] = ($rs_retur->fields['numcount']==0) ? 1: $rs_retur->fields['numcount'];
				
					$harga_satuan = ($rs_retur->fields['amount'] + $rs_retur->fields['potongan'] + $rs_retur->fields['discount']) / $rs_retur->fields['numcount'];	
					
					$retur = $harga_satuan * $rs_retur->fields['numcount_retur'];
							
					$sqlu = "UPDATE bill_patient_row 
							 SET amount = ".$retur.",real_amount = ".$retur.",
								 sales_rs = ".$retur.",sales_rs_orig = ".$retur.", 
								 potongan = 0, discount = 0, bill_type = 'n',
								 is_dijamin = '".$rs_retur->fields['is_dijamin']."' 
								 , is_fix = NULL
							 WHERE bprid = ".$rs_retur->fields['bprid'];
					if($ok) $ok = $base->dbQuery($sqlu);
					else break;
					
					$rs_retur->moveNext();
				}
				# UNTUK RETUR----------------------------------------------------------------
			}//if($val == 16)
			
			// BPHID 42 HEMODIALISA
			if($val == 42)
			{
				$sql = "SELECT bprid, bill_id, input_date FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				
				while(!$rs_det->EOF)
				{

					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
					
					$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  z.tarif_tdk  - z.cost_dr_hemo2 - z.cost_dr_hemo3
											 ELSE																 -- biasa
												  z.tarif_tdk  - z.cost_dr_hemo2 - z.cost_dr_hemo3
										END) as harga, 
									   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  0
											 ELSE																 -- biasa
												  z.cost_dr
										END) as cost_dr, 
										(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  z.cost_dr_hemo2 / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  0
											 ELSE																 -- biasa
												  z.cost_dr_hemo2
										END) as cost_dr_hemo2, 
										(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  z.cost_dr_hemo3 / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  0
											 ELSE																 -- biasa
												  z.cost_dr_hemo3
										END) as cost_dr_hemo3, 
										z.cost_jp, z.cost_other, 
									   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  z.tarif_tdk
											 ELSE																 -- biasa
												  z.sales_rs
										END) as sales_rs,  
										(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  z.skb
											 ELSE																 -- biasa
												  z.skb
										END) as skb,
										z.pttid
								FROM hemodialisa_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
								WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
									  AND z.hcid=".$newhcid." 
									  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
									  AND z.fgid=".$fgid." AND
										  z.periode_start <= '".$periode_date."' AND 
										  z.tarif_tdk > 0 AND 
										  z.is_active = 't'
									ORDER BY z.periode_start DESC
									LIMIT 1";					
					$rd = $base->dbQuery($sq_tarif);
					
					if($rd->fields['pttid']=='' && $fgid!=1)
					{
						$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.tarif_tdk - z.cost_dr_hemo2 - z.cost_dr_hemo3
												 ELSE																 -- biasa
													  z.tarif_tdk - z.cost_dr_hemo2 - z.cost_dr_hemo3
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  0
												 ELSE																 -- biasa
													  z.cost_dr
											END) as cost_dr, 
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
												  z.cost_dr_hemo2 / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
												  0
											 ELSE																 -- biasa
												  z.cost_dr_hemo2
											END) as cost_dr_hemo2, 
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  z.cost_dr_hemo3 / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  0
												 ELSE																 -- biasa
													  z.cost_dr_hemo3
											END) as cost_dr_hemo3, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.tarif_tdk
												 ELSE																 -- biasa
													  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.skb
												 ELSE																 -- biasa
													  z.skb
											END) as skb,
											z.pttid
									FROM hemodialisa_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=".$newhcid." 
										  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid= 1 AND
											  z.periode_start <= '".$periode_date."' AND 
											  z.tarif_tdk > 0 AND 
											  z.is_active = 't'
										ORDER BY z.periode_start DESC
										LIMIT 1";					
						$rd = $base->dbQuery($sq_tarif);
					}
					
					if($rd->fields['pttid']!='')
					{
						$sql_u = "UPDATE hemodialisa_tindakan_list 
								  SET pttid = ".$rd->fields['pttid']."
								  WHERE ptid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						
						if($val == 42){
							$note_hd = $base->dbgetone("SELECT note FROM bill_patient_row WHERE bprid = ".$rs_det->fields['bprid']." ");
						}
						//echo $note_hd." => sss";

						if($val == 42 && $note_hd !=''){
							if($note_hd == 'doctor hemo 2'){
								$rd->fields['harga'] 	= $rd->fields['cost_dr_hemo2'];
								$rd->fields['cost_dr'] 	= $rd->fields['cost_dr_hemo2'];
								$rd->fields['sales_rs'] = 0;
							}else if($note_hd == 'doctor hemo 3'){
								$rd->fields['harga'] 	= $rd->fields['cost_dr_hemo3'];
								$rd->fields['cost_dr'] 	= $rd->fields['cost_dr_hemo3'];
								$rd->fields['sales_rs'] = 0;
							}else{
								$rd->fields['harga'] 	= $rd->fields['harga'];
								$rd->fields['cost_dr'] 	= $rd->fields['cost_dr'];
								$rd->fields['sales_rs'] = $rd->fields['sales_rs'];
							}
						}else{
							$rd->fields['harga'] 	= $rd->fields['harga'];
							$rd->fields['cost_dr'] 	= $rd->fields['cost_dr'];
							$rd->fields['sales_rs'] = $rd->fields['sales_rs'];
						}

						$sql_u = "UPDATE bill_patient_row 
								  SET amount = ".$rd->fields['harga'].",
									  potongan = 0,
									  cost_dr = ".$rd->fields['cost_dr'].",
									  sales_rs = ".$rd->fields['sales_rs'].",
									  cost_dr_orig = ".$rd->fields['cost_dr'].",
									  sales_rs_orig = ".$rd->fields['sales_rs'].",
									  real_amount = ".($rd->fields['cost_dr'] + $rd->field['sales_rs'])."
									 , is_fix = NULL
								  WHERE bprid = ".$rs_det->fields['bprid'];
						$ok = $base->dbquery($sql_u);
					}
					
					$rs_det->moveNext();
				}
			} //if($val == 42)
			
			// BPHID 48 REHAB MEDIS / FISIOTERAPI
			if($val == 48)
			{
				$sql = "SELECT bprid, bill_id, input_date FROM bill_patient_row 
						WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
				$rs_det = $base->dbquery($sql);
				while(!$rs_det->EOF)
				{
					$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
					
					$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												  z.tarif_tdk
											 ELSE																			-- biasa
												  z.tarif_tdk
										END) as harga, 
									   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
												  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												  0
											 ELSE																 			-- biasa
												  z.cost_dr
										END) as cost_dr, 
										z.cost_jp, z.cost_other, 
									   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												  z.tarif_tdk
											 ELSE																 			-- biasa
												  z.sales_rs
										END) as sales_rs,  
										(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
												  0
											 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												  z.skb
											 ELSE																			-- biasa
												  z.skb
										END) as skb,
										z.pttid
								FROM rehab_medik_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
								WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
									  AND z.hcid=".$newhcid." 
									  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
									  AND z.fgid=".$fgid." AND
										  z.periode_start <= '".$periode_date."' AND 
										  z.tarif_tdk > 0 AND 
										  z.is_active = 't'
									ORDER BY z.periode_start DESC
									LIMIT 1";						
					$rd = $base->dbQuery($sq_tarif);						
								
					if($rd->fields['pttid']=='' && $fgid!=1)
					{
						$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
													  z.tarif_tdk
												 ELSE																			-- biasa
													  z.tarif_tdk
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
													  0
												 ELSE																 			-- biasa
													  z.cost_dr
											END) as cost_dr, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
													  z.tarif_tdk
												 ELSE																 			-- biasa
													  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
													  z.skb
												 ELSE																			-- biasa
													  z.skb
											END) as skb,
											z.pttid
									FROM rehab_medik_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=".$newhcid." 
										  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid= 1 AND
											  z.periode_start <= '".$periode_date."' AND 
											  z.tarif_tdk > 0 AND 
											  z.is_active = 't'
										ORDER BY z.periode_start DESC
										LIMIT 1";						
						$rd = $base->dbQuery($sq_tarif);	
					}
					
					
					if($rd->fields['pttid']!='')
					{
						$sql_u = "UPDATE rehab_medik_tindakan_list 
								  SET pttid = ".$rd->fields['pttid']."
								  WHERE ptid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);

						$sql_u = "UPDATE bill_patient_row 
								  SET amount = ".$rd->fields['harga'].",
									  potongan = 0,
									  cost_dr = ".$rd->fields['cost_dr'].",
									  sales_rs = ".$rd->fields['sales_rs'].",
									  cost_dr_orig = ".$rd->fields['cost_dr'].",
									  sales_rs_orig = ".$rd->fields['sales_rs'].",
									  real_amount = ".($rd->fields['cost_dr'] + $rd->field['sales_rs'])."
									 , is_fix = NULL
								  WHERE bprid = ".$rs_det->fields['bprid'];
						$ok = $base->dbquery($sql_u);
					}
					
					$rs_det->moveNext();
				}
			} //if($val == 48)
			
		} // foreach($bphid as $i => $val)

		return $ok;
	}
  
  function sub_cek_update_tarif_04Des2013($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');
	
		$newclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldclass_name = $base->dbGetOne("SELECT class_name FROM vhotel_bed WHERE hbid=$hbid");
	  
		$tpl = $base->_get_tpl('transfer_update_tarif.html');
		$tpl->defineDynamicBlock('row');
				
		$sql = "Select distinct a.bphid, b.hdrname, b.no_urut
				from bill_patient_row a, bill_patient_header b 
				where a.regpid = ".$regpid." AND 
					  a.bphid = b.bphid
				ORDER BY b.no_urut ";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'	=> $no,
				'VBPHID' => $rs->fields['bphid'],
				'VKOMP' => $rs->fields['hdrname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Ubah tarif ke kelas yang baru'),
			'Kelas Baru'	=> $base->getLang('Kelas Baru'),
			'Kelas Lama'	=> $base->getLang('Kelas Lama'),
			'VKelas Baru'	=> $newclass_name,
			'VKelas Lama'	=> $oldclass_name,
			'REGPID'		=> $regpid,
			'NEW_HBID'		=> $new_hbid,
			'HBID'			=> $hbid,
			'SID'			=> MYSID,
			'bphid_count'	=> $no,
		));
		
		$this->tpl = $tpl;
  }

  function sub_act_update_tarif_04Des2013($base)/*{{{*/
  {
	  	// HASIL MERGE BAYI DAN MERGE TAGIHAN TIDAK DIUPDATE		
	  
		$regpid = $this->get_var('regpid');
		$new_hbid = $this->get_var('new_hbid');
		$hbid = $this->get_var('hbid');
		
		$bphid = $this->get_var('bphid');
		
		// CEK KALO ADA PAKET -> BATAL
		$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM bill_patient_row WHERE regpid = ".$regpid);
		if($cek_paket =='')
			$cek_paket = $base->dbgetone("SELECT MAX(ppid) FROM paket_pasien WHERE regpid = ".$regpid);
		if($cek_paket != '') // kalo ada paket
		{
				 echo"<script language='javascript'>alert('WARNING : PROSES TIDAK BISA DILANJUTKAN \\n SUDAH ADA PAKET PASIEN DIBUAT. \\n HAPUS PAKET TERLEBIH DAHULU.');</script>";
				 echo"<script language='javascript'>window.close();</script>";	
				die();
		}
		
		//$base->db->debug = true;
		
		$fgid = $base->dbgetone("SELECT b.fgid FROM regpatient a, insurance_firm b WHERE a.ifirm_id = b.ifirm_id AND a.regpid = ".$regpid);
		if($fgid=='') $fgid = 1;
		
		$newhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
		$oldhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$hbid");
		
		$base->db->beginTrans();
		
		$sql = "UPDATE regpatient SET current_bed_nr=$new_hbid WHERE regpid=$regpid";
		$ok = $base->dbquery($sql);
		
		//update bed
		$sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
		$rs = $base->dbquery($sql);
		$price = $rs->fields['stdprice'];
		$start_date = $rs->fields['start_booked'];
		$exit_date = date("Y-m-d H:i:s");
			
		// 110681 
			
		$sql = "UPDATE hotel_bed SET is_booked='f',start_booked=NULL,last_booked=NOW() WHERE hbid=$hbid";
		$ok = $base->dbquery($sql);
		$sql = "UPDATE hotel_bed SET is_booked='t' WHERE hbid=$new_hbid";
		if ($ok) $ok = $base->dbquery($sql);
		$sql = "UPDATE hotel_bed SET start_booked=NOW() WHERE hbid=$new_hbid";
		if ($ok) $ok = $base->dbquery($sql);
	
		if ($oldhcid != $newhcid)
		{
			//insert patient_bed_usage
			$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id,hbid_to) VALUES($regpid,$hbid,$price,'{$start_date}','{$exit_date}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",$new_hbid)";
			if ($ok) $ok = $base->dbquery($sql);
		}
		else
		{
			$sql = "UPDATE hotel_bed SET start_booked='{$start_date}' WHERE hbid=$new_hbid";
			if ($ok) $ok = $base->dbquery($sql);
		}
		
		if(is_array($bphid))
		{
			foreach($bphid as $i => $val)
			{
				// BPHID 1 ADM PENDAFTARAN ngga ada tarif kelas
				
				// BPHID 2 ALAT
				if($val == 2)
				{
					$sql = "SELECT bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
										
					while(!$rs_det->EOF)
					{
						$etid = $base->dbgetone("SELECT b.etid 
												 FROM patient_alat a, equipment_tarif b
												 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
												 	   a.regpid = $regpid AND
												 	   a.eqid = b.eqid AND
												 	   b.hcid = $newhcid AND
													   b.fgid = $fgid");
						// kalo ngga ada cari harga standardnya
						if($etid == '' && $fgid != 1)
						{
							$etid = $base->dbgetone("SELECT b.etid 
													 FROM patient_alat a, equipment_tarif b
													 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
												 		   a.regpid = $regpid AND
														   a.eqid = b.eqid AND
														   b.hcid = $newhcid AND
														   b.fgid = 1");
						}
						
						// kalo ngga ada juga harga standardnya jangan di update
						if($etid != '')
						{
							$sql_u = "UPDATE patient_alat SET etid = ".$etid." WHERE paid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
							$ok = $base->dbquery($sql_u);
						}
						
						$rs_det->moveNext();
					}
				} //if($val == 2)
				
				// BPHID 3 TINDAKAN
				if($val == 3)
				{
					$sql = "SELECT bill_id, doctor_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					
					while(!$rs_det->EOF)
					{
						if($rs_det->fields['doctor_id'] < 0)
							$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$rs_det->fields['doctor_id']);
						else
							$ttid = 1;
							
						$pttid = $base->dbgetone("SELECT b.pttid 
												 FROM patient_tindakan a, poly_tdk_tarif b
												 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
												 	   a.regpid = $regpid AND
												 	   a.ptiid = b.ptiid AND
												 	   b.hcid = $newhcid AND
													   b.ttid = $ttid AND
													   b.fgid = $fgid");
						// kalo ngga ada cari harga standardnya
						if($pttid == '' && $fgid != 1)
						{
							$pttid = $base->dbgetone("SELECT b.pttid 
													 FROM patient_tindakan a, poly_tdk_tarif b
													 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
														   a.regpid = $regpid AND
														   a.ptiid = b.ptiid AND
														   b.hcid = $newhcid AND
														   b.ttid = $ttid AND
														   b.fgid = 1 ");
						}
						
						// kalo ngga ada juga harga standardnya jangan di update
						if($pttid != '')
						{
							$sql_u = "UPDATE patient_tindakan SET pttid = ".$pttid." WHERE ptid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
							$ok = $base->dbquery($sql_u);
						}
						
						$rs_det->moveNext();
					}
				} // if($val == 3)
				
				// BPHID 4 laboratorium
				if($val == 4)
				{
					$sql = "SELECT bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					
					while(!$rs_det->EOF)
					{
						// cek dulu kelas yang lama
						$rs_header_det = $base->dbquery("SELECT a.locid, a.hcid 
														 FROM laboratory_order_chem a, laboratory_order_chem_detail b 
														 WHERE a.locid = b.locid AND b.lodid = ".$rs_det->fields['bill_id']);
														 
						// UPDATE DULU HCID di laboratoy_order_chem (hanya kalau berbeda)
						if($rs_header_det->fields['hcid'] != $newhcid)
						{						
							$sql_u = "UPDATE laboratory_order_chem SET hcid = $newhcid WHERE locid = ".$rs_header_det->fields['locid'];
							$ok = $base->dbquery($sql_u);
						}
						
						// update detailnya supaya insert ulang ke bill_patient_row		
						// menghapus dulu				
						$sql_u = "UPDATE laboratory_order_chem_detail SET is_billed = 'f' WHERE lodid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);				
						// insert ulang
						$sql_u = "UPDATE laboratory_order_chem_detail SET is_billed = 't' WHERE lodid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						
						$rs_det->moveNext();
					}
				} // if($val == 4)
				
				// BPHID 5 RADIOLOGI
				if($val == 5)
				{
					$sql = "SELECT bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					
					while(!$rs_det->EOF)
					{						
						// update detailnya supaya insert ulang ke bill_patient_row		
						// menghapus dulu dan update hcid		
						$sql_u = "UPDATE radiologi_order SET hcid = $newhcid, is_billed = 'f' WHERE roid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);				
						// insert ulang
						$sql_u = "UPDATE radiologi_order SET is_billed = 't' WHERE roid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						
						$rs_det->moveNext();
					}
				} // if($val == 5)
				
				// BPHID 6 KONSULTASI TINDAKAN
				if($val == 6)
				{
					$sql = "SELECT bill_id, doctor_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					
					while(!$rs_det->EOF)
					{
						if($rs_det->fields['doctor_id'] < 0)
							$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$rs_det->fields['doctor_id']);
						else
							$ttid = 1;
							
						$pttid = $base->dbgetone("SELECT b.pttid 
												 FROM patient_tindakan a, poly_tdk_tarif b
												 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
												 	   a.regpid = $regpid AND
												 	   a.ptiid = b.ptiid AND
												 	   b.hcid = $newhcid AND
													   b.ttid = $ttid AND
													   b.fgid = $fgid");
						// kalo ngga ada cari harga standardnya
						if($pttid == '' && $fgid != 1)
						{
							$pttid = $base->dbgetone("SELECT b.pttid 
													 FROM patient_tindakan a, poly_tdk_tarif b
													 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
														   a.regpid = $regpid AND
														   a.ptiid = b.ptiid AND
														   b.hcid = $newhcid AND
														   b.ttid = $ttid AND
														   b.fgid = 1 ");
						}
						
						// kalo ngga ada juga harga standardnya jangan di update
						if($pttid != '')
						{
							$sql_u = "UPDATE patient_tindakan SET pttid = ".$pttid." AND ptid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
							$ok = $base->dbquery($sql_u);
						}
						
						$rs_det->moveNext();
					}
				} // if($val == 6)
				
				// BPHID 7 KAMAR
				if($val == 7)
				{
					$sql = "SELECT DISTINCT bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					while(!$rs_det->EOF)
					{
						$sql_u = "UPDATE patient_bed_usage SET use_hcid_price = ".$newhcid." WHERE regpid=".$regpid." AND pbuid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						$rs_det->moveNext();
					}
				}// if($val == 7)
				
				// BPHID 8 VISITE DOKTER
				if($val == 8)
				{
					$sql = "SELECT bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					while(!$rs_det->EOF)
					{
						$sql_u = "UPDATE kunjungan_dokter SET hcid = ".$newhcid." WHERE regpid=".$regpid." AND kdid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						$rs_det->moveNext();
					}
				}// if($val == 8)				
				
				// BPHID 9 OPERASI
				if($val == 9)
				{
					$sql_u = "update or_order_tdk
								set hcid = ".$newhcid."
								where ooid = (SELECT ooid FROM or_order WHERE regpid = ".$regpid.")";
					$ok = $base->dbquery($sql_u);

					$sql_u = "update or_order
								set hcid = ".$newhcid."
								where regpid = ".$regpid."";
					$ok = $base->dbquery($sql_u);
				}// if($val == 9)	
				
				// BPHID 10, 11, 12 di skip aja karena sudah di wakilkan oleh BPHID 9 OPERASI
				
				// BPHID 13 PERSALINAN RUANGAN di skip aja diwakilkan oleh BPHID 14 PERSALINAN
				
				// BPHID 14 PERSALINAN
				if($val == 14)
				{
					$sql_u = "update ob_order
								set hcid = ".$newhcid."
								where oboid = ".$rs_det->fields['bill_id'];
					$ok = $base->dbquery($sql_u);
				}// if($val == 14)	
				
				// BPHID 15 BIAYA PARAMEDIS RUANGAN sudah di wakilkan oleh biaya kamar, itu juga kalau di confignya memang di gunakan
				
				// BPHID 16, 40 BIAYA OBAT
				if($val == 16 || $val == 40)
				{
					loadClass('modules.person.patient');
					$x = new patient($base);							
					
					// ifirm id paksa buat jadi 0 supaya tetap di update (karena ini memang tidak ada perubahan group tarif)
					$sqd_info = "SELECT a.pid, a.is_inpatient,0 as ifirm_id, a.ifirm_id as real_ifirm_id ,a.ins_pay_type, a.req_hcid, a.current_bed_nr, 
										(SELECT b.fgid FROM insurance_firm b WHERE b.ifirm_id = a.ifirm_id) as fgid
								 FROM regpatient  a
								 WHERE a.regpid=".$regpid;
					$rd_info = $base->dbQuery($sqd_info);
												
					$ifirm_id = $rd_info->fields['real_ifirm_id'];
												
					$sqd = "SELECT bprid, bphid, bill_id, numcount, regpid, doctor_id 
							FROM bill_patient_row 
							WHERE bpid IS NULL AND bphid NOT IN (16,40) AND regpid=".$regpid." ORDER BY bphid";
					$rd = $base->dbQuery($sqd);
					
					$x->_updatePerubahanTarifApotek($base, $rd_info, $regpid, $ok, $ifirm_id);
								
					# UNTUK RETUR----------------------------------------------------------
					$rs_retur = $base->dbquery("SELECT a.bprid,
													   a.numcount as numcount_retur,
													   a.amount as amount_retur,
													   b.numcount,
													   b.is_dijamin,
													   coalesce(b.amount,0) as amount,
													   coalesce(b.discount,0) as discount,
													   coalesce(b.potongan,0) as potongan
												FROM bill_patient_row a,
													 bill_patient_row b
												WHERE a.regpid = ".$regpid." AND
													  a.retur_bprid = b.bprid AND
													  a.retur_bprid IS NOT NULL AND
													  a.bpid IS NULL");
													  
					while(!$rs_retur->EOF)
					{
						$rs_retur->fields['numcount'] = ($rs_retur->fields['numcount']==0) ? 1: $rs_retur->fields['numcount'];
					
						$harga_satuan = ($rs_retur->fields['amount'] + $rs_retur->fields['potongan'] + $rs_retur->fields['discount']) / $rs_retur->fields['numcount'];	
						
						$retur = $harga_satuan * $rs_retur->fields['numcount_retur'];
								
						$sqlu = "UPDATE bill_patient_row 
								 SET amount = ".$retur.",real_amount = ".$retur.",
									 sales_rs = ".$retur.",sales_rs_orig = ".$retur.", 
									 potongan = 0, discount = 0, bill_type = 'n',
									 is_dijamin = '".$rs_retur->fields['is_dijamin']."' 
									 , is_fix = NULL
								 WHERE bprid = ".$rs_retur->fields['bprid'];
						if($ok) $ok = $base->dbQuery($sqlu);
						else break;
						
						$rs_retur->moveNext();
					}
					# UNTUK RETUR----------------------------------------------------------------
				}//if($val == 16)
				
				// BPHID 42 HEMODIALISA
				if($val == 42)
				{
					$sql = "SELECT bprid, bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					while(!$rs_det->EOF)
					{
						$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.tarif_tdk
												 ELSE																 -- biasa
													  z.tarif_tdk
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM hemodialisa_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  0
												 ELSE																 -- biasa
													  z.cost_dr
											END) as cost_dr, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.tarif_tdk
												 ELSE																 -- biasa
													  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN   -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN    -- paket
													  z.skb
												 ELSE																 -- biasa
													  z.skb
											END) as skb,
											z.pttid
									FROM hemodialisa_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=".$newhcid." 
										  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=".$fgid;					
						$rd = $base->dbQuery($sq_tarif);							
												
						$sql_u = "UPDATE hemodialisa_tindakan_list 
								  SET pttid = ".$rd->fields['pttid']."
								  WHERE ptid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						
						$sql_u = "UPDATE bill_patient_row 
								  SET amount = ".$rd->fields['harga'].",
								  	  potongan = 0,
									  cost_dr = ".$rd->fields['cost_dr'].",
									  sales_rs = ".$rd->fields['sales_rs'].",
									  cost_dr_orig = ".$rd->fields['cost_dr'].",
									  sales_rs_orig = ".$rd->fields['sales_rs'].",
									  real_amount = ".($rd->fields['cost_dr'] + $rd->field['sales_rs'])."
									 , is_fix = NULL
								  WHERE bprid = ".$rs_det->fields['bprid'];
						$ok = $base->dbquery($sql_u);
						$rs_det->moveNext();
					}
				} //if($val == 42)
				
				// BPHID 48 REHAB MEDIS / FISIOTERAPI
				if($val == 48)
				{
					$sql = "SELECT bprid, bill_id FROM bill_patient_row 
							WHERE regpid = ".$regpid." AND bphid = ".$val." AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
					$rs_det = $base->dbquery($sql);
					while(!$rs_det->EOF)
					{
						$sq_tarif = "SELECT (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.tarif_tdk
												 ELSE																			-- biasa
												 	  z.tarif_tdk
											END) as harga, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  z.cost_dr / coalesce((SELECT jml_tdk_paket FROM rehab_medik_tindakan_list WHERE ptid = x.paket_parent_ptid),1)
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  0
												 ELSE																 			-- biasa
												 	  z.cost_dr
											END) as cost_dr, 
											z.cost_jp, z.cost_other, 
										   (CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.tarif_tdk
												 ELSE																 			-- biasa
												 	  z.sales_rs
											END) as sales_rs,  
											(CASE WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid <> x.paket_parent_ptid THEN    -- lanjutan paket
													  0
												 WHEN x.paket_parent_ptid IS NOT NULL AND x.ptid = x.paket_parent_ptid THEN     -- paket
												 	  z.skb
												 ELSE																			-- biasa
												 	  z.skb
											END) as skb,
											z.pttid
									FROM rehab_medik_tindakan_list x, poly_tdk_list y, poly_tdk_tarif z
									WHERE x.ptid=".$rs_det->fields['bill_id']." AND x.ptiid=y.ptiid AND y.ptiid=z.ptiid
										  AND z.hcid=".$newhcid." 
										  AND z.ttid=coalesce((SELECT coalesce(a.ttid,1) FROM person a WHERE a.pid=x.doctor_id),0) 
										  AND z.fgid=".$fgid;						
						$rd = $base->dbQuery($sq_tarif);						
												
						$sql_u = "UPDATE hemodialisa_tindakan_list 
								  SET pttid = ".$rd->fields['pttid']."
								  WHERE ptid = ".$rs_det->fields['bill_id'];
						$ok = $base->dbquery($sql_u);
						
						$sql_u = "UPDATE bill_patient_row 
								  SET amount = ".$rd->fields['harga'].",
								  	  potongan = 0,
									  cost_dr = ".$rd->fields['cost_dr'].",
									  sales_rs = ".$rd->fields['sales_rs'].",
									  cost_dr_orig = ".$rd->fields['cost_dr'].",
									  sales_rs_orig = ".$rd->fields['sales_rs'].",
									  real_amount = ".($rd->fields['cost_dr'] + $rd->field['sales_rs'])."
									 , is_fix = NULL
								  WHERE bprid = ".$rs_det->fields['bprid'];
						$ok = $base->dbquery($sql_u);
						$rs_det->moveNext();
					}
				} //if($val == 48)
				
			} // foreach($bphid as $i => $val)
			
		} // if(is_array($bphid))
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
				
		$hnsid = $base->dbGetOne("SELECT a.hnsid FROM hotel_room a, hotel_bed b WHERE a.hrid = b.hrid AND b.hbid=".$new_hbid);
		
		if($ok)
		{
			$base->db->CommitTrans();		
			die("<script language=\"javascript\">window.opener.location='?mod=hotelservice_occupation&hnsid=".$hnsid."&hcid=".$newhcid."&".MYSID."';window.close();</script>");
		}
		else
		{
			$base->db->rollBackTrans();
			die("<script language=\"javascript\">alert('Gagal Transfer');window.close();</script>");
		}
		
  }

  //========untuk pasien yg ulang tahun=======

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
    else return $this->sub_cari_ulang_tahun($base);
  }/*}}}*/

  function sub_cari_ulang_tahun($base)/*{{{*/
  {
  //	$base->db->debug=true;
		$dt = new dateparse;
		//$colisi[0] = "#FFE9A6";
		//$colisi[1] = "#EAF6EC";
	  $tpl = $base->_get_tpl('ulang_tahun.html');
	  $tpl->defineDynamicBlock(array('row'));
	  $opt = $this->get_var('opt', 1);
	  
	  $sqo = "select '".$base->getLang('Rawat Jalan')."', 1 UNION
	  		  select '".$base->getLang('Rawat Inap')."', 2 UNION
			  select '".$base->getLang('Semua Pasien')."', 3";
	  $ro = $base->dbQuery($sqo);
	  $vopt = $ro->getMenu2('opt', $opt, false, false, 0, 'class="textbox" onChange="window.location.replace(\'?mod=hotelservice_ut&opt=\' + this.value + \'&{SID}\');"');

	  $tpl->assign(array(
		'TITLE'            => $base->getLang('List Pasien Titipan'),
		'NO'                => $base->getLang('No.'),
		'NO_RM'             => $base->getLang('No. RM'),
		'NO_REG'             => $base->getLang('No. Reg'),
		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
		'KELAS_DITEMPATI'      => $base->getLang('Kelas yang ditempati'),
		'KELAS_DIMINTA'      => $base->getLang('Kelas yang diminta'),
		'STATUS'      => $base->getLang('Status'),
		'TANGGAL_LAHIR'      => $base->getLang('Tanggal Lahir'),
		'BULAN'           => date('F'),
		'TELP'           => $base->getLang('No Telp'),
		'OPT'				=>	$vopt,
		'SID'				=>	MYSID
	));

	//$sql = "SELECT a.* FROM vregpatient a WHERE a.is_discharged='f' AND date_part('month',date_birth)=date_part('month',now()) AND date_part('day',date_birth)=date_part('day',NOW())";
	//$sql = "SELECT a.*,date_part('month',date_birth) as bln,date_part('day',date_birth) as hari FROM person a WHERE is_dead='f' AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date_part('month',date_birth)=date_part('month',now()) ORDER BY date_part('day',date_birth) ASC"; 
	if($opt==3)
	{
		$sql = "SELECT a.pid,a.sex,date_part('day',date_birth) as hari
					   , date_part('month',date_birth) as bln, a.name_real
					   , a.name_marga, a.date_birth, a.ph_code, a.ph_nr,date_part('day',date_birth) as hari 
				FROM person a
				WHERE is_dead=false AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date_part('day',date_birth)=date_part('day',now()) AND date_part('month',date_birth)=date_part('month',now()) 
				ORDER BY a.name_real ASC";
	}	
	else
	{
		if($opt==1) $sqladd = " and b.is_inpatient='f' ";
		if($opt==2) $sqladd = " and b.is_inpatient='t' ";
		$sql = "
				SELECT a.pid,a.sex,date_part('day',date_birth) as hari
					   , date_part('month',date_birth) as bln, a.name_real
					   , b.no_reg,c.class_name as kelas_ditempati,b.req_hcid,b.is_discharged
				FROM person a
					 , regpatient b, vhotel_allbed c
				WHERE a.pid=b.pid and b.current_bed_nr = c.hbid and
					  a.is_dead=false AND b.is_inpatient ='t'
					  AND b.req_hcid IS NOT NULL  AND b.is_discharged = 'f'
				ORDER BY a.name_real ASC
				";
	}
    //AND date_part('day',date_birth)=date_part('day',NOW())";
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$rs_count=$base->dbquery($sql);
		if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
		else $tpl->assign('PREVNEXT','');

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}		
    $i=0;
		while (!$rs->EOF)
		{
      if($rs->fields['bln']==date("m") && $rs->fields['hari']==date("d"))
      {
        $bgcolor="#FFE9A6";
      }
      else
      {
        $bgcolor="#EAF6EC";
      }
      $i++;
			$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
			$tglreg = $dt->dbtstamp2string($rs->fields['date_birth']);

			if($rs->fields['req_hcid'] !=''){
				$kelas_diminta 		= $base->dbGetone("SELECT class_name from hotel_class where hcid=".$rs->fields['req_hcid']);
				//$tot_bed       		= $base->dbGetone("SELECT count(*) from vhotel_allbed where hcid=".$rs->fields['req_hcid']);
				//$tot_bed_ditempati  = $base->dbGetone("SELECT count(*) from vhotel_allbed where is_booked='t' and hcid=".$rs->fields['req_hcid']);
			}

			//$status = $tot_bed - $tot_bed_ditempati;
			$req_hcid = $rs->fields['req_hcid'];
			$status = $base->dbGetone("SELECT count(*)
				FROM hotel_class a,hotel_room b, hotel_bed c
					LEFT JOIN (
					  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
					  FROM person f,regpatient g 
					  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
					) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
				WHERE a.hcid=$req_hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND 
                    b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
                    AND COALESCE(b.is_aktif,'f') = 't' AND COALESCE(c.is_aktif,'f') = 't'
                    and c.status = '1'
                    and d.is_in_dept is not true");
			
			if($status =='0'){
				$status = 'Tidak Tersedia';
			}
			else{
				$status = 'Tersedia';	
			}

			$tpl->AssignDynamic('row', array(
					'VNO'    => $i,
					'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
					'SEXIMG'   => $img,					
					'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VTANGGAL_LAHIR'     => $tglreg,					
					'BGCOL'    => $bgcolor,
					'IDPASIEN'    => $rs->fields['pid'],
					'VNOREG'    => $rs->fields['no_reg'],
					'VFUNGSI'   => $fungsi,
					'VTELP'   => $rs->fields['ph_code']."-".$rs->fields['ph_nr'],
					'VKELAS_DITEMPATI'    => $rs->fields['kelas_ditempati'],
					'VKELAS_DIMINTA'      => $kelas_diminta,
					'VSTATUS'      => $status,
					'SID'	=> MYSID,

			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

	$this->tpl = $tpl;
  }/*}}}*/

    function sub_cari_ulang_tahun_18mei2018($base)/*{{{*/
  {
  	$base->db->debug=true;
		$dt = new dateparse;
		//$colisi[0] = "#FFE9A6";
		//$colisi[1] = "#EAF6EC";
	  $tpl = $base->_get_tpl('ulang_tahun.html');
	  $tpl->defineDynamicBlock(array('row'));
	  $opt = $this->get_var('opt', 1);
	  
	  $sqo = "select '".$base->getLang('Rawat Jalan')."', 1 UNION
	  		  select '".$base->getLang('Rawat Inap')."', 2 UNION
			  select '".$base->getLang('Semua Pasien')."', 3";
	  $ro = $base->dbQuery($sqo);
	  $vopt = $ro->getMenu2('opt', $opt, false, false, 0, 'class="textbox" onChange="window.location.replace(\'?mod=hotelservice_ut&opt=\' + this.value + \'&{SID}\');"');

	  $tpl->assign(array(
		'TITLE'            => $base->getLang('Pasien Yang Ulang Tahun Pada Bulan'),
		'NO'                => $base->getLang('No.'),
		'NO_RM'             => $base->getLang('No. RM'),
		'NAMA_PASIEN'      => $base->getLang('Nama Pasien'),
		'TANGGAL_LAHIR'      => $base->getLang('Tanggal Lahir'),
		'BULAN'           => date('F'),
		'TELP'           => $base->getLang('No Telp'),
		'OPT'				=>	$vopt,
		'SID'				=>	MYSID
	));

	//$sql = "SELECT a.* FROM vregpatient a WHERE a.is_discharged='f' AND date_part('month',date_birth)=date_part('month',now()) AND date_part('day',date_birth)=date_part('day',NOW())";
	//$sql = "SELECT a.*,date_part('month',date_birth) as bln,date_part('day',date_birth) as hari FROM person a WHERE is_dead='f' AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date_part('month',date_birth)=date_part('month',now()) ORDER BY date_part('day',date_birth) ASC"; 
	if($opt==3)
	{
		$sql = "SELECT a.pid,a.sex,date_part('day',date_birth) as hari
					   , date_part('month',date_birth) as bln, a.name_real
					   , a.name_marga, a.date_birth, a.ph_code, a.ph_nr,date_part('day',date_birth) as hari 
				FROM person a
				WHERE is_dead=false AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date_part('day',date_birth)=date_part('day',now()) AND date_part('month',date_birth)=date_part('month',now()) 
				ORDER BY a.name_real ASC";
	}	
	else
	{
		if($opt==1) $sqladd = " and b.is_inpatient='f' ";
		if($opt==2) $sqladd = " and b.is_inpatient='t' ";
		$sql = "
				SELECT a.pid,a.sex,date_part('day',date_birth) as hari
					   , date_part('month',date_birth) as bln, a.name_real
					   , a.name_marga, a.date_birth, a.ph_code, a.ph_nr
				FROM person a
					 , regpatient b
				WHERE a.pid=b.pid and
					  a.is_dead=false AND a.is_doctor='f'
					  ".$sqladd."
					  AND a.is_nurse='f' AND a.is_emp='f'
					  AND date_part('day',a.date_birth)=date_part('day',now())
					  AND date_part('month',a.date_birth)=date_part('month',now())
				ORDER BY a.name_real ASC
				";
	}
    //AND date_part('day',date_birth)=date_part('day',NOW())";
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++) 
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$rs_count=$base->dbquery($sql);
		if ($rs_count->RecordCount()>15) $tpl->assign('PREVNEXT',$l);
		else $tpl->assign('PREVNEXT','');

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}		
    $i=0;
		while (!$rs->EOF)
		{
      if($rs->fields['bln']==date("m") && $rs->fields['hari']==date("d"))
      {
        $bgcolor="#FFE9A6";
      }
      else
      {
        $bgcolor="#EAF6EC";
      }
      $i++;
			$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
			$tglreg = $dt->dbtstamp2string($rs->fields['date_birth']);
			$tpl->AssignDynamic('row', array(
					'VNO'    => $i,
					'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
					'SEXIMG'   => $img,					
					'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VTANGGAL_LAHIR'     => $tglreg,					
					'BGCOL'    => $bgcolor,
					'IDPASIEN'    => $rs->fields['pid'],
					'VFUNGSI'   => $fungsi,
					'VTELP'   => $rs->fields['ph_code']."-".$rs->fields['ph_nr'],
					'SID'	=> MYSID,

			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

	$this->tpl = $tpl;
  }/*}}}*/
  
  /*
   *  Author	: Dadan
   *  ToDo		: Aksi Masukin pertama kali ke ward room
   */
  function sub_act_patient_enter_ward_confirm($base) /*{{{*/
  {
		//$base->db->debug = true;
  		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$hbid = $this->get_var('hbid');
		$new_hbid = $this->get_var('new_hbid');
		$get_req_hcid = $this->get_var('req_hcid');

		$newhcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=$new_hbid");
		$hrid = $base->dbGetOne("SELECT hrid FROM hotel_bed WHERE hbid =".$new_hbid);
		$hnsid = $base->dbGetOne("SELECT hnsid,hcid FROM hotel_room WHERE hrid=".$hrid);

		// s: pasien titipan
		$sqp = "SELECT a.current_bed_nr, a.req_hcid, b.hcid 
		        FROM regpatient a 
		                INNER JOIN vhotel_allbed b ON b.hbid=a.current_bed_nr
		        WHERE a.regpid = {$regpid}";
		$rp = $base->dbquery($sqp);
		// e: pasien titipan
		
		$record['is_in_dept'] = 't';
		$record['current_bed_nr'] = $new_hbid;
		$record['req_hcid'] = $newhcid;
		
		$sql = "SELECT * FROM regpatient WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		$sqlu[] = $base->db->getUpdateSql($rs,$record);
		
		$sqlu[] = "UPDATE hotel_bed SET start_booked='NOW()' WHERE hbid={$new_hbid}";
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				$base->db->rollBackTrans();
				break;
			}
		}

		// s: pasien titipan
		if($get_req_hcid <> $rp->fields['req_hcid']) 
		{
		    $sqm = "SELECT MAX(a.pbuid) as pbuid FROM patient_bed_usage a WHERE a.regpid = {$regpid}";
		    $max_pbuid = $base->dbGetOne($sqm);

		    $sql_hrc = "SELECT * FROM history_request_class WHERE 1=2";
		    $hrc = $base->dbquery($sql_hrc);

		    $rec = array();
		    $rec['pbuid'] = $max_pbuid;
		    $rec['regpid'] = $regpid;
		    $rec['before_bed_nr'] = $rp->fields['current_bed_nr'];
		    $rec['current_bed_nr'] = $new_hbid;
		    $rec['req_hcid_before'] = $rp->fields['req_hcid'];
		    $rec['req_hcid'] = $get_req_hcid==''?'null':$get_req_hcid;
		    $rec['notes'] = 'konfirmasi ruangan';
		    $rec['create_id'] = $this->S['userdata']->pid;

		    $sqlu = $base->db->getInsertSQL($hrc, $rec);
		    if ($rs) $rs = $base->dbquery($sqlu);		    
		}

		if($get_req_hcid > 0) 
    {
        // cek sudah ada data di table patient_request_class per hari ini
        $sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
        $rc = $base->dbquery($sqc);

        if($rc->EOF) { // insert              
            $sqlu = "INSERT INTO patient_request_class (regpid,req_hcid,req_date,create_id) VALUES ({$regpid},{$get_req_hcid}, now(), {$this->S['userdata']->pid})";
            if($rs) $rs = $base->dbquery($sqlu);
        } else { // update                
            $sqlu = "UPDATE patient_request_class SET req_hcid = {$get_req_hcid} WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
            if($rs) $rs = $base->dbquery($sqlu);
        }
    } else {
        // cek sudah ada data di table patient_request_class per hari ini
        $sqc = "SELECT prcid FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
        $rc = $base->dbquery($sqc);

        if(!$rc->EOF) {
            $sqlu = "DELETE FROM patient_request_class WHERE regpid = {$regpid} AND DATE(req_date) = DATE(now())";
            if($rs) $rs = $base->dbquery($sqlu);
        }
    }
		// e: pasien titipan
		
		#$base->db->rollBackTrans();
		#die();
		
		if($ok) $base->db->commitTrans();
		$base->kcfg['soft_error'] = false;
		die("<script language=\"javascript\">window.opener.location='?mod=act_hotelservice_search_patient&pid=".$pid."&".MYSID."';window.close();</script>");
  } /*}}}*/
  
  
  function sub_alasan_edit_kamar($base) /*{{{*/
  {
  	$tpl    = $base->_get_tpl('alasan_edit_kamar.html');
	$dt     = new dateparse;
	$pid    = $this->get_var('pid');
	$regpid = $this->get_var('regpid');
    $halo   = $this->get_var('halo');
    $empid  = $this->get_var('empid');
    $doctor_id = $this->get_var('doctor_id');
    //print_r($this->Q);
    $url_submit = "";    
    if(strtolower($halo)=="dokter"){

	    if($regpid){
                $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
                $arr_ifirm_bpjs = explode(",", $ifirm_bpjs);
                $ifirm_id_pasien = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid  = $regpid");
                if(in_array($ifirm_id_pasien, $arr_ifirm_bpjs)) {
               //         die('<script>alert(\'Pasien dengan penjamin BPJS tidak dapat merubah dokter, harap hubungi pendaftaran untuk registrasi ulang\');window.close();</script>');
                }
        }

	    $url_submit = "?mod=change_doctor&doctor_id=$doctor_id&regpid=$regpid&tipe=inap";
    	$tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Dokter'),
    	));	   
	}else if(strtolower($halo)=="dokter_rj"){
    	if($regpid){
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
                $arr_ifirm_bpjs = explode(",", $ifirm_bpjs);
		$ifirm_id_pasien = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid  = $regpid");
		if(in_array($ifirm_id_pasien, $arr_ifirm_bpjs)) {
			die('<script>alert(\'Pasien dengan penjamin BPJS tidak dapat merubah dokter, harap hubungi pendaftaran untuk registrasi ulang\');window.close();</script>');
		}
	}
	$url_submit = "?mod=change_doctor&cmd=edit_dokter_rawat_jalan&doctor_id=$doctor_id&regpid=$regpid&tipe=jalan";
    	$tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Dokter'),
    	));	   
    }else if(strtolower($halo)=="odcdokter"){
	    $url_submit = "?mod=change_doctor&doctor_id=$doctor_id&regpid=$regpid&tipe=inap";
    	$tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Dokter ODC'),
    	));	      
	}else if(strtolower($halo)=="editdokter"){
	    $url_submit = "?mod=doctor_act_detail&pid=$pid&empid=$empid&edit=EDIT";
    	$tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Dokter'),
    	));
    }else if(strtolower($halo)=="diagnosa"){	
	    $url_submit = "?mod=patient_popup&cmd=edit_diagnosa_awal&act=tampil&regpid=$regpid&alasan=$reason";
    	$tpl->assign(array(
			'INFORMASI_BATAL'	=>	$base->getLang('Informasi Edit Diagnosa Awal'),
			'LOG_EDIT_DOKTER'	=> $base->getLang('Histori Edit Diagnosa Awal'),
		));
//[TID: 58146] BIAR GAK NGEBUG KARNA MCU GAK NGERUBAH REGISTRASI
    }else if(strtolower($halo)=="dokter_mcu"){
	    $url_submit = "?mod=change_doctor&cmd=edit_dokter_mcu&doctor_id=$doctor_id&regpid=$regpid&tipe=mcu";
    	$tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Dokter'),
));

	}else{
	    $url_submit = "?mod=edit_kamar_reason_act&regpid=$regpid&pid=$pid";
        $tpl->assign(array(
    	'INFORMASI_BATAL'	=>	$base->getLang('Informasi Alasan Edit Kamar'),
    	));   
	}
    
    //submit cek
    if ($this->get_var('pass', '') == $_SESSION['userdata']->P['password']) 
    {
        if(strtolower($halo)=="editdokter"){
            die("<script language='javascript'>window.opener.check_input();window.close();</script>");
        }else{
            die("<script language='javascript'>window.location.replace('$url_submit');</script>");
        }
    }            
    
	$tpl->assign(array(
    'URLSUBMIT'         =>  "",//$url_submit."&".MYSID,
	'PID'				=>	$pid,
	'REGPID'			=>	$regpid,
	'TGL_BATAL'			=>	$base->getLang('Tanggal'),
	'ALASAN'			=>	$base->getLang('ALasan'),
	'PETUGAS'			=>	$base->getLang('Petugas'),
	'PASSWORD'			=>	$base->getLang('Password'),
	'DOBATAL'			=>	$base->getLang('Simpan'),
	'KEMBALI'			=>	$base->getLang('Tutup'),
	'VTGL_BATAL'		=>	$dt->dbtstamp2string(date('Y-m-d H:i:s')),
	'VPETUGAS'			=>	$_SESSION['userdata']->login_name,
	'SID'				=>	MYSID
	));
	
	$this->tpl = $tpl;
  } /*}}}*/
  
  function sub_alasan_edit_kamar_simpan($base) /*{{{*/
  {
  	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid');
	$notes = $this->get_var('cancel_reason');
	$pass = $this->get_var('pass');
	
	# Check Password
	/*$sql_cek = "SELECT login_id FROM web_users WHERE login_name='".$_SESSION['userdata']->login_name."' AND login_pass='".md5($pass)."'";
	$login_id = $base->dbGetOne($sql_cek);
	if(empty($login_id)) 
		die('<script language="javascript">
				alert(\'Password salah !\');
				window.location.replace(\'?mod=edit_kamar_reason&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
			</script>');
	*/		
	//$sqli = "INSERT INTO history_edit_kamar(tgl_edit_kamar, alasan_edit_kamar, edit_by) VALUES ('".date('Y-m-d H:i:s')."', '".$notes."', ".$_SESSION['userdata']->pid.")";
	$sqli = "INSERT INTO history_edit_kamar(tgl_edit_kamar, alasan_edit_kamar, edit_by, regpid) VALUES ('".date('Y-m-d H:i:s')."', '".$notes."', ".$_SESSION['userdata']->pid.",".$regpid.")";
	$ok = $base->dbQuery($sqli);
	
	die('<script language="javascript">
			window.location.replace(\'?mod=hotelservice_view&act=edit&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
		</script>');
  } /*}}}*/
  
    function _get_tipebed($status) /*{{{*/
    {
        $arrtype['text']  = '';
        $arrtype['color'] = '';
            if($status=='2')
            {
                $arrtype['text']  = ' +';
                $arrtype['color'] = '#FCF2E2';    
            }
        return $arrtype;
    } /*}}}*/
    
    function _get_colisi() /*{{{*/
    {
        $colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";
		$colisi[2] = "#9BCBE8";
		$colisi[3] = "#FFDFDF";
		$colisi[4] = "#FF9F9F";
        return $colisi;
    } /*}}}*/
    
    function _get_bednoisinoextra($sql) /*{{{*/
    {
        $colisi = 'a';
        return $colisi;
    } /*}}}*/

    function sub_ward_information ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('ward_information.html');

		$tpl->defineDynamicBlock('row');
		$room_prefix = $this->get_var('room_prefix');

		$sqlruang = "SELECT TRIM(room_prefix) AS nama, TRIM(room_prefix) AS id FROM hotel_room WHERE is_aktif = 't' AND is_del = 'f' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rsRuang = $base->dbQuery($sqlruang);
		$cbRuang = $rsRuang->getMenu2('room_prefix', $room_prefix, true, false, 0, 'id="room_prefix" onchange="this.form.submit();"');

		$tpl->assign(array(
			'Ward Information' 		=> $base->getLang('Informasi Ruangan'),
			'Ruangan' 				=> $base->getLang('Ruangan'),
			'Tempat Tidur Terisi' 	=> $base->getLang('Tempat Tidur Terisi'),
			'Tempat Tidur Kosong'	=> $base->getLang('Tempat Tidur Kosong'),
			'CBRUANG' 				=> $cbRuang,
			'SID' 					=> MYSID
		));

		$addsql = $room_prefix ? " AND TRIM(room_prefix) = '{$room_prefix}'" : "";
		$sql = "SELECT TRIM(room_prefix) AS room_prefix FROM hotel_room WHERE is_aktif = 't' AND is_del = 'f' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$rs = $base->dbQuery($sql);

		$color = array('dfe8f6', 'feeef4', '2860cb', 'e0adcc', '3399ff', '04ae68', 'e46b1b', 'e05dd5');
		$i = 0;
		if ($rs->EOF)
			$tpl->assign('row', $base->getLang('Tidak ada data'));
		else
			while (!$rs->EOF) {
				$totalbed = $base->dbGetOne("SELECT COUNT(c.hbid)
											FROM hotel_class a,hotel_room b, hotel_bed c
	                                        LEFT JOIN (SELECT f.pid, f.sex, f.name_real, f.name_marga, g.regpid, g.current_bed_nr, g.is_inpatient,
	                                        		g.reg_date, g.is_in_dept, g.is_differ, g.bill_status, g.doctor_id, g.referrer_notes, g.req_hcid
	                    						FROM person f, regpatient g
	                    						WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't'
	                    							AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
	                                        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
												AND a.is_delete = 'f' AND b.is_del = 'f' AND c.is_del = 'f' AND c.is_aktif = 't'
												AND b.is_aktif = 't' AND a.is_aktif = 't' AND c.is_aktif = 't' AND b.room_prefix = '{$rs->fields['room_prefix']}'");

				$occupied = $base->dbGetOne("SELECT COUNT(a.regpid)
											FROM regpatient a
											INNER JOIN (SELECT z.hbid, y.room_prefix
												FROM hotel_class x, hotel_room y, hotel_bed z
												WHERE x.hcid = y.hcid AND y.hrid = z.hrid AND x.is_temp_closed = 'f'
													AND x.is_delete = 'f' AND y.is_del = 'f' AND z.is_del = 'f'
													AND y.is_temporary_closed = 'f' AND x.is_aktif = 't' AND y.is_aktif = 't'
													AND z.is_aktif = 't') b ON b.hbid = a.current_bed_nr
											WHERE a.is_discharged = 'f' AND a.parent_regpid ISNULL AND a.is_inpatient = 't'
												AND a.current_bed_nr NOTNULL AND b.room_prefix = '{$rs->fields['room_prefix']}'");
				$available = $totalbed - $occupied;

				$tpl->assignDynamic('row', array(
					'SBC' 			=> $color[rand(0, 7)],
					'VRUANG' 		=> $rs->fields['room_prefix'],
					'VOCCUPIED' 	=> $occupied,
					'VAVALIABLE'	=> $available,
					'VJB'			=> $totalbed
				));

        $tot_occupied += $occupied;
        $tot_available += $available;
        $tot_totalbed += $totalbed;

				$i++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

    $tpl->assign(array(
        'VTOTOCCUPIED'   => $tot_occupied,
        'VTOTAVALIABLE'  => $tot_available,
        'VTOTJB'     => $tot_totalbed
    ));

		$this->tpl = $tpl;
	} /*}}}*/

  function sub_ward_room_information ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('ward_room_information.html');

    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;
    $room_prefix = str_replace("_", " ", $this->get_var('room_prefix'));

    $sql = "SELECT a.class_name, b.room_prefix, c.hbid, d.pid, d.name_real, d.doctor_id, d.reg_date, c.status, d.is_differ, d.req_hcid, d.referrer_notes, d.sex,
          d.is_in_dept, d.bill_status, a.hcid, d.doc_name, d.regpid, d.photo, d.file_ktp,d.no_reg, 
                  COALESCE(b.room_location::varchar, '') || ' - ' || COALESCE(c.bed_nr::varchar, '') as roombed
        FROM hotel_class a, hotel_room b, hotel_bed c
                LEFT JOIN (SELECT f.pid, f.sex, f.name_real, f.name_marga, g.regpid, g.current_bed_nr, g.is_inpatient, g.reg_date, g.is_in_dept, g.is_differ,
                    g.bill_status, g.doctor_id, g.referrer_notes, g.req_hcid, h.name_real AS doc_name, f.photo, f.file_ktp,g.no_reg
          FROM person f, regpatient g
          LEFT JOIN person h ON h.pid = g.doctor_id
          WHERE f.pid = g.pid AND g.is_discharged = 'f' AND g.parent_regpid IS NULL AND g.is_inpatient = 't' AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr = c.hbid
        WHERE a.hcid = b.hcid AND b.hrid = c.hrid AND a.is_temp_closed = 'f' AND b.is_temporary_closed = 'f'
          AND b.is_del = 'f' AND c.is_del = 'f' AND b.room_prefix = '{$room_prefix}' AND b.is_aktif = 't' AND c.is_aktif = 't'
        ORDER BY b.room_nr, b.room_location,c.bed_nr";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
          $tpl->assign('row', $base->getLang('Data tidak ada'));
        else {
          $hcid_new = '';
          while (!$rs->EOF) {
            $bed = "";

            if ($rs->fields['pid'] != '') {         
          $hcid = $rs->fields['req_hcid'];
          if ($hcid =='')
            $hcid = $rs->fields['hcid'];

          $alt    = "";
          $title = $rs->fields['title'] == '' ? '' : ' ,'.$rs->fields['title'];
          $nama     = "".$base->getLang('Nama')."    : ".$rs->fields['name_real']."".$title."<br>";
          $nomrn    = "".$base->getLang('No.Rm')."   : ".$this->get_medical_record_id($rs->fields['pid'])."<br>";
          $doctor   = "".$base->getLang('Dokter')."    : ".$rs->fields['doc_name']."<br>";
          $reg_date   = "".$base->getLang('Tanggal Masuk')." : ".$dp->dbtstamp2string($rs->fields['reg_date'])."<br>";
          $jam_masuk  = "".$base->getLang('Jam Masuk')." : ".$dp->dbtstamp2stringtime($rs->fields['reg_date'])."<br>";
          $ttp    = ($rs->fields['is_differ']=='t' && $rs->fields['req_hcid'] > 0) ? "<br>Titip dari : ".$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid ='".$hcid."'") : "";
          $diag   = "".$base->getLang('Diagnosa')." : ".strip_tags($rs->fields['referrer_notes'])."<br>";
          $alt      = $alt.$nomrn.$nama.$reg_date.$jam_masuk.$ttp.$diag.$doctor;

          //pengaruh ke namafile image
          $gender_id  = ($rs->fields['sex'] == 'm') ? '1' : '0';
          $titip_id = ($rs->fields['is_differ'] == 't' && $rs->fields['req_hcid'] > 0) ? '0' : '1';
          $is_in_id = ($rs->fields['is_in_dept'] == 't') ? '1' : '0';
	  $color_gender = ($rs->fields['sex'] == 'm') ? '#4a90d9' : '#d54848';

          // 0=msh dirawat; 1=siap pulang/bill_created; 2=bill confirmaed;
          $icon = '';
          switch ($rs->fields['bill_status']) {
            case 0 : $icon = '';break;
            case 1 : $icon = '<img src="images/star.gif">';break;
            case 2 : $icon = '<img src="images/ceklist.gif">';break;
          }

                  if ($rs->fields['status'] == '2') $icon .= '<img src="images/icon/plus.gif" width="15px">';
          $img  = '"images/icon/psn'.$gender_id.'_'.$titip_id.'_'.$is_in_id.'.gif"';
		  if ($rs->fields['sex'] == 'm')  {
			$bed_img  = "bed_isi.png";
			$ket = ' - (L)';
		  } else {
			  $bed_img = "bed_for_female.png";
			  $ket = ' - (P)';
		  }
          $info  = "info";
          //$icon  = '<img src="images/star.gif" style="display:'.$display.'"><br><br>'.
	//           $icon   .= "<div id='toolTipBox'></div> <img src=".$img." onClick=\"viewDetail('".$rs->fields['pid']."', '".$rs->fields['regpid']."','".$rs->fields['no_reg']."');\" onMouseOver=\"toolTip('$alt', '{$rs->fields['pid']}.{$rs->fields['photo']}', '{$rs->fields['pid']}.{$rs->fields['file_ktp']}', this);\" onMouseOut=\"toolTip();\">";
	  //$icon   .= "<div id='toolTipBox'></div> <img src=".$img." onClick=\"viewDetail('".$rs->fields['pid']."', '".$rs->fields['regpid']."','".$rs->fields['no_reg']."');\">";
	  //$icon   .= "<img src=".$img.">";
	  $icon   .= "<div id='tooltip_test'>
          				<img src=".$img." style=\"width:50px\" onClick=\"viewDetail('".$rs->fields['pid']."', '".$rs->fields['regpid']."','".$rs->fields['no_reg']."');\">
          				<div class='tooltiptext_test'>
          					<table style='width:300px;' id='pinfo'>
          					<tbody>
          						<tr>
           							<td style='font-size:8px !imporant;'>
           								".$nomrn."".$nama."".$reg_date."".$jam_masuk."".$diag."".$doctor."
           							</td>
           						</tr>
          					</tbody>
          					</table>
          				</div>
      			      </div>";
          $icon2  = '<div align="center">
                  <span id="toolTipBox" width="200"></span>
                  <img src="yourImage.jpg" width="237" height="197" border="0" onmouseover="toolTip(\'Place your tool tip here\',this)">
                </div>';

          //$icon = '<a class="tooltip" onmouseover="tooltip.ajax(this, \'excel.php?mod=hotelservice_ajax&cmd=info_patient_bed&regpid='.$rs->fields['regpid'].'\');" onClick="viewDetail('.$rs->fields['pid'].', '.$rs->fields['regpid'].','.$rs->fields['no_reg'].');">'.$icon.'</a>';
                $icon3   = "<div id='tooltip_test'>
          				<img src=".$img." style=\"width:50px\" onClick=\"viewDetail('".$rs->fields['pid']."', '".$rs->fields['regpid']."','".$rs->fields['no_reg']."');\">
          				<div class='tooltiptext_test'>
          					<table style='width:300px;' id='pinfo'>
          					<tbody>
          						<tr>
           							<td style='font-size:8px !imporant;'>
           								".$nomrn."".$nama."".$reg_date."".$jam_masuk."".$diag."".$doctor."
           							</td>
           						</tr>
          					</tbody>
          					</table>
          				</div>
      			      </div>";

        } else {
          $img  = "images/icon/empty_bed.gif";
          $bed_img  = "bed_kosong.png";
          $info  = "";
          $info3  = "";
          $icon   = '';

                  if ($rs->fields['status'] == '2') $icon .= '<img src="images/icon/plus.gif" width="15px">';
          $icon  .= "<img src=$img style=\"width:50px\">";
        }

        //below is to substract the bed
        if($rs->fields['regpid'])
          $bed .= "<li><div class=\"cbed\">".$icon."<span style=\"float: right; letter-spacing: 1px;\"><a style=\"text-decoration: none;\" href=\"#\" onclick=\"NewWindow('?mod=hotelservice_ajax&cmd=info_patient_bed&regpid=".$rs->fields['regpid']."', 'p_info', 525, 450, 'no'); return false;\">".$rs->fields['roombed']."</a></span></div></li>";
        else
          $bed .= "<li><div class=\"cbed\">".$icon."<span style=\"float: right; letter-spacing: 1px;\">".$rs->fields['roombed']."</span></div></li>";

        if ($hcid_new != $rs->fields['hcid']){
          $tr_class = '<span style="display : {VDISP}">'.$rs->fields['class_name'].'</span>';
          // $tr_class = $rs->fields['class_name'];
        }
        else{
          $tr_class = '';
        }

        $tpl->assignDynamic('row', array(
          'VCLASS' => $tr_class,
          'VCLASS2' => $rs->fields['class_name'],
          'VBED' => $bed,
          'VROOM' => $rs->fields['roombed'],
          'info' => $info,
          'icon3' => $icon3,
          'regpid' =>$rs->fields['regpid'],
          'bed_img' => $bed_img,
          'name_real' => $info == 'info' ? $rs->fields['name_real']."".$title.$ket : '',
          'pid' =>$info == 'info' ?  $this->get_medical_record_id($rs->fields['pid']): '',
          'nomrn' => $info == 'info' ? $nomrn : '',
		  'nama' => $info == 'info' ? $nama : '',
		  'reg_date' => $info == 'info' ? $reg_date : '',
		  'jam_masuk' => $info == 'info' ? $jam_masuk : '',
		  'diag' => $info == 'info' ? $diag : '',
		  'doctor' => $info == 'info' ? $doctor : '',
		  'disp' => $info == 'info' ? '' : 'none',
		  'onc' => $info == 'info' ? 'onclick="NewWindow(\'?mod=hotelservice_ajax&cmd=info_patient_bed&regpid='.$rs->fields['regpid'].'\', \'p_info\', 525, 450, \'no\');"' : '',
		  'VCOLOR' => $color_gender,
        ));

        $hcid_new = $rs->fields['hcid'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
          }
        }

        $tpl->assign(array(
          'Info Ruang Inap' => $base->getLang('Info Ruang Inap'),
          'VROOM'       => $room_prefix,
          'SID'       => MYSID,
        ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_info_patient_bed($base) /*{{{*/
  {
    $dp = new dateparse;
    $tpl = $base->_get_tpl('info_patient_bed.html');
    $regpid = $this->get_var('regpid');

    $sql = "SELECT a.pid, a.regpid, a.no_reg, 
                  (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) as name_real,
                  c.name_real as doc_name, a.reg_date, a.req_hcid, a.is_differ,
                  a.referrer_notes, b.photo, b.file_ktp,b.sex,b.title
            FROM regpatient a
                INNER JOIN person b ON b.pid = a.pid
                INNER JOIN person c ON c.pid = a.doctor_id
            WHERE a.regpid = {$regpid}";
    $rs = $base->dbquery($sql);

    $title = $rs->fields['title'] == '' ? '' : ' ,'.$rs->fields['title'];
    $nama     = "".$base->getLang('Nama')."    : ".$rs->fields['name_real']."".$title."<br>";
    $nomrn    = "".$base->getLang('No.Rm')."   : ".$this->get_medical_record_id($rs->fields['pid'])."<br>";
    $doctor   = "".$base->getLang('dokter')."    : ".$rs->fields['doc_name']."<br>";
    $reg_date   = "".$base->getLang('Tanggal Masuk')." : ".$dp->dbtstamp2string($rs->fields['reg_date'])."<br>";
    $jam_masuk  = "".$base->getLang('Jam Masuk')." : ".$dp->dbtstamp2stringtime($rs->fields['reg_date'])."<br>";
    // $ttp    = ($rs->fields['is_differ']=='t' || $rs->fields['req_hcid'] > 0) ? "<br>Titip dari : ".$base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid ='".$rs->fields['req_hcid']."'") : "";
    $ttp    = "Titip dari : ".(($rs->fields['req_hcid'] > 0) ? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid ='".$rs->fields['req_hcid']."'") : '<font style="color:red;font-weight:bold">N/A</font>');
    $diag   = "".$base->getLang('Diagnosa')." : ".strip_tags($rs->fields['referrer_notes'])."<br>";
    $text       = $nomrn.$nama.$reg_date.$jam_masuk.$ttp.$diag.$doctor;

    if($rs->fields['photo'] == '') $rs->fields['photo'] = $rs->fields['sex'] == 'm' ? 'male.jpeg' : 'female.jpg' ;
    // if($rs->fields['file_ktp'] == '') $rs->fields['file_ktp'] = 'id-card.png';

    $table = '<style>
        input[type="button"] {
            background: #1D3C77;
            color: #FFF;
            width: 100%;
            border: 1px solid rgba(221, 231, 242, .6);
            font-size: .8em;
            padding: 10px;
            letter-spacing: 10px;
            cursor: pointer;
            box-shadow: 0 1px 0 1px rgba(221, 231, 242, .1) inset, 0 0 2px rgba(0,0,0,.5);
        }
        </style>
        <table width="100%" class="typ1 strp">
                <tbody>
                  <tr>
                    <td align="center" rowspan="7"><label style="display:block;text-align:center;font-weight:bold;margin-left:-30px">Foto 3x4</label><img src="photo/'.$rs->fields['photo'].'" style="width:100px;height:100px;"></td>
                    <td>'.$nama.'</td>                      
                  </tr>
                  <tr>
                  	<td>'.$nomrn.'</td>
                  </tr>
                  <tr>
                  	<td>'.$doctor.'</td>
                  </tr>
                  <tr>
                  	<td>'.$reg_date.'</td>
                  </tr>
                  <tr>
                  	<td>'.$jam_masuk.'</td>
                  </tr>
                  <tr>
                  	<td>'.$ttp.'</td>
                  </tr>
                  <tr>
                  	<td>'.$diag.'</td>
                  </tr>
                  <tr>
                    <td colspan="2" align="center"><label style="display:block;text-align:center;font-weight:bold;">Kartu Identitas</label><img style="width:40%;height:60%;" src="upload_identity_card/'.$rs->fields['file_ktp'].'"></td>
                  </tr>
                  <tr>
                    <td colspan="2" align="center"><input class="btn btn-primary" type="button" value="Detail" onClick="window.opener.viewDetail('.$rs->fields['pid'].', '.$rs->fields['regpid'].','.$rs->fields['no_reg'].'); window.close();"></td>
                  </tr>
                </tbody>
              </table>';

    // die($table);

    $tpl->assign(array(
      'nama'       => $nama,
      'nomrn'       => $nomrn,
      'doctor'       => $doctor,
      'reg_date'       => $reg_date,
      'jam_masuk'       => $jam_masuk,
      'photo'       => $rs->fields['photo'],
      'file_ktp'       => $rs->fields['file_ktp'] == '' ? '<p style="color:red;">N/A</p>' : '<img style="width:40%;height:50%;text-align: center;" src="upload_identity_card/'.$rs->fields['file_ktp'].'">',
      'pid'       => $rs->fields['pid'],
      'regpid'       => $rs->fields['regpid'],
      'no_reg'       => $rs->fields['no_reg'],
      'ttp'       => $ttp,
      'diag'       => $diag,
      'SID'       => MYSID,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_gen_sql_tindakan($base)
  {
  	$regpid = $this->get_var('regpid');
  	$newhcid = $this->get_var('hcid');

  	if ( !$regpid ) die('no regpid');
  	if ( !$newhcid ) die('no hcid');

  	$sql = "SELECT bill_id, doctor_id,input_date 
			FROM bill_patient_row 
			WHERE regpid = ".$regpid." AND bphid = 3 AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
	$rs_det = $base->dbquery($sql);
	
	while(!$rs_det->EOF)
	{
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);
		
		if($rs_det->fields['doctor_id'] < 0)
			$ttid = $base->dbgetone("SELECT ttid FROM person WHERE pid = ".$rs_det->fields['doctor_id']);
		else
			$ttid = 1;
			
		$pttid = $base->dbgetone("SELECT b.pttid 
								 FROM patient_tindakan a, poly_tdk_tarif b
								 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
									   a.regpid = $regpid AND
									   a.ptiid = b.ptiid AND
									   b.hcid = $newhcid AND
									   b.ttid = $ttid AND
									   b.fgid = 1 
										AND b.periode_start <= '".$periode_date."'
										AND b.tarif_tdk > 0
										AND b.is_active = 't'
								ORDER BY b.periode_start DESC
								LIMIT 1");
		// kalo ngga ada cari harga standardnya
		if($pttid == '' && $fgid != 1)
		{
			$pttid = $base->dbgetone("SELECT b.pttid 
									 FROM patient_tindakan a, poly_tdk_tarif b
									 WHERE a.ptid = ".$rs_det->fields['bill_id']." AND 
										   a.regpid = $regpid AND
										   a.ptiid = b.ptiid AND
										   b.hcid = $newhcid AND
										   b.ttid = $ttid AND
										   b.fgid = 1
											AND b.periode_start <= '".$periode_date."'
											AND b.tarif_tdk > 0
											AND b.is_active = 't'
									ORDER BY b.periode_start DESC
									LIMIT 1 ");
		}
		
		// kalo ngga ada juga harga standardnya jangan di update
		if($pttid != '')
		{
			$sql_u = "UPDATE patient_tindakan SET pttid = ".$pttid." WHERE ptid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
			$this->myprint_r($sql_u);
		}
		
		$rs_det->moveNext();
	}
  }

  function sub_gen_sql_alat($base)
  {
  	$regpid = $this->get_var('regpid');
  	$newhcid = $this->get_var('hcid');

  	if ( !$regpid ) die('no regpid');
  	if ( !$newhcid ) die('no hcid');

  	$sql = "SELECT bill_id, input_date FROM bill_patient_row 
			WHERE regpid = ".$regpid." AND bphid = 2 AND bpid IS NULL AND from_regpid IS NULL AND merge_from IS NULL";
	$rs_det = $base->dbquery($sql);
						
	while(!$rs_det->EOF)
	{					
		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,$rs_det->fields['input_date']);

		$etid = $base->dbgetone("SELECT b.etid 
								 FROM patient_alat a, equipment_tarif b
								 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
									   a.regpid = $regpid AND
									   a.eqid = b.eqid AND
									   b.hcid = $newhcid AND
									   b.fgid = 1 AND
									  b.periode_start <= '".$periode_date."'
									  AND (b.cost_dr + b.sales_rs) > 0
									  AND b.is_active = 't'
								  ORDER BY b.periode_start DESC
								  LIMIT 1");
		// kalo ngga ada cari harga standardnya
		if($etid == '' && $fgid != 1)
		{
			$etid = $base->dbgetone("SELECT b.etid 
									 FROM patient_alat a, equipment_tarif b
									 WHERE a.paid = ".$rs_det->fields['bill_id']." AND 
										   a.regpid = $regpid AND
										   a.eqid = b.eqid AND
										   b.hcid = $newhcid AND
										   b.fgid = 1 AND
									  		b.periode_start <= '".$periode_date."'
										  AND (b.cost_dr + b.sales_rs) > 0
										  AND b.is_active = 't'
									  ORDER BY b.periode_start DESC
									  LIMIT 1");
		}
		
		// kalo ngga ada juga harga standardnya jangan di update
		if($etid != '')
		{
			$sql_u = "UPDATE patient_alat SET etid = ".$etid." WHERE paid = ".$rs_det->fields['bill_id']." AND regpid = $regpid";
			$this->myprint_r($sql_u);
		}
		
		$rs_det->moveNext();
	}
  }

  function sub_verif_pulang($base){
        $tpl = $base->_get_tpl('verif_pulang.html');

        $tpl->defineDynamicBlock('row');
        $dp = new dateparse;

        // variable initial
        $show = $this->get_var('is_show');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $status = $this->get_var('status', 4);
        $pid        = preg_replace("/\D/","",$this->get_var('pid'));
        $penjamins   = $this->get_var('penjamin');
        $nm         = strtolower($this->get_var('nama'));
        $almt       = strtolower($this->get_var('alamat'));
        $no   = 0;

        $sql    = "SELECT ifirm_name,ifirm_id 
                     FROM insurance_firm 
                    WHERE is_penjamin = true 
                      AND ifirm_id IN ( SELECT ifirm_id 
                                          FROM regpatient 
                                         WHERE is_discharged IS NOT TRUE 
                                           AND is_inpatient = TRUE)
                    ORDER BY ifirm_name";
        $penjamin = $base->dbquery($sql);

        $sql    = " SELECT class_name,class_name FROM hotel_class ORDER BY hcid ASC";
        $kelas  = $base->dbquery($sql);

        $sql_ruangan = "SELECT a.room_prefix, a.room_prefix
                          FROM hotel_room a
                         GROUP BY a.room_prefix
                         ORDER BY a.room_prefix ASC";
        $ruangan     = $base->dbquery($sql_ruangan);

        $sql_status = "SELECT 'BELUM DIKONFIRMASI FARMASI' AS name, '1' AS id UNION ALL
                       SELECT 'SUDAH DIKONFIRMASI FARMASI' AS name, '2' AS id UNION ALL
                       -- SELECT 'BELUM DIKONFIRMASI PERAWAT' AS name, '3' AS id UNION ALL
                       SELECT 'SEMUA' AS name, '4' AS id ORDER BY id";
        $rstatus = $base->dbquery($sql_status);

      
        $get_status = $rstatus->getMenu2('status',$status,false,false,0," class='textbox'");

        // variable assignment template
        $tpl->assign(array(
            'app_id'    => $this->get_var('CIPDEV'),
            'show'      => $show,
            'POPLINK'   => '?mod=lap_petugas_r_nh&cmd=confirm_pasien_pulang&prn=t&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&alamat='.$this->get_var('almt').'&kelas='.$this->get_var('kelas').'&ruangan='.$this->get_var('ruangan').'&penjamin='.$this->get_var('penjamin').'&CIPDEV='.$this->get_var('CIPDEV'),
            'NAMA'      =>  $base->getLang('Nama Pasien'),
            'ALAMAT'    =>  $base->getLang('Alamat Pasien'),
            'KELAS'     =>  $base->getLang('Kelas'),
            'RUANGAN'   =>  $base->getLang('Ruangan'),
            'PENJAMIN'  =>  $base->getLang('Penjamin'),
            'STATUS'    =>  $base->getLang('Status'),
            'VPID'      =>  $this->get_var('pid'),
            'VNAMA'     =>  $this->get_var('nama'),
            'VALMT'     =>  $this->get_var('almt'), 
            'VPENJAMIN' => $penjamin->getMenu2('penjamin',$this->get_var('penjamin'),true,0,true,'class="textbox autotext" id="penjamin" '),
            'VKELAS'    =>  $kelas->getMenu2('kelas',$this->get_var('kelas'),true,0,true,'class="textbox autotext" id="kelas"'),
            'COMBORUANGAN' => $ruangan->getMenu2('ruangan',$this->get_var('ruangan'),true,0,true,'class="textbox autotext" id="ruangan"'),
            'tgl1'      => $tgl1,
            'tgl2'      => $tgl2,
            'VSTATUS'   => $get_status,
            'FARMASI_KONFIRM'   => $base->getLang('Konfirmasi Farmasi'), 
            'PERAWAT_KONFIRM'   => $base->getLang('Konfirmasi Perawat'), 
            'mod'		=> $this->get_var('mod'),
            'DISP_FUNGSI'	=> 'none',
        ));




        /* Head Tittle Variable assignment template */
        $tpl->assign(
            array(
                'Tittle'            => 'Konfirmasi Pasien Pulang',
                'hNO'               => 'NO',
                'hKELAS'            => 'KELAS',
                'hRUANG'            => 'RUANG',
                'hNO_TEMPAT_TIDUR'  => 'NO TEMPAT TIDUR',
                'hNAMA'             => 'NAMA',
                'hDOKTER'           => 'DOKTER',
                'hTGL_REGISTRASI'   => 'TGL REGISTRASI',
                'hPENJAMIN'         => 'PENJAMIN',
                'hFUNGSI'           => 'FUNGSI',

            )
        );

        
        if ($pid&&!$nm&&!$almt){$sql_search = "AND a.pid='$pid' ";}             
        if ($nm&&!$pid&&!$almt){$sql_search =" AND LOWER(e.name_real) LIKE '%%$nm%%' ";}
        if ($almt&&!$pid&&!$nm){$sql_search =" AND LOWER(e.addr_str1) LIKE '%%$almt%%' ";}

        $addsql = '';
        $addawal = '';
        if($penjamins!="")
        {
            $addsql = " AND f.ifirm_id=$penjamins";
            $addawal = "";
        }
        
        if($status=="1")
        {
            $addsql .= " AND (a.konfirmasi_apotek is null) AND a.bill_status = 2";
            $addawal .= "";
        }
        
        if($status=="2")
        {
            #$addsql .= " AND (a.konfirmasi_apotek is not null or a.konfirmasi_apotek != '')";
            $addsql .= " AND a.konfirmasi_apotek is not null AND a.bill_status = 2";
            $addawal .= "";
        }

        if($status=="3")
        {
            #$addsql .= " AND (a.konfirmasi_apotek is not null or a.konfirmasi_apotek != '')";
            $addsql .= " AND a.bill_status <> 2";
            $addawal .= "";
        }

        if($status=="4")
        {
            $addsql .= "AND a.bill_status = 2";
            $addawal .= "";
        }
        $kelas = $this->get_var('kelas');
        if($kelas!="" && $kelas!="ODC"){
            $addsql .= " AND b.class_name='".$kelas."'";
            $addawal .= "";
        }
        $ruangan = $this->get_var('ruangan');
        if ($ruangan!="" && $ruangan!="ODC"){
            $addsql .= " AND c.room_prefix='".$ruangan."'";
            $addawal .= "";
        }
        
        if($ruangan=="ODC"){
            $addsql .= " AND a.current_dept_nr = 26";
            $addawal .= "";
        }
        
        if($kelas=="ODC"){
            $addsql .= " AND a.current_dept_nr = 26";
            $addawal .= "";
        }

        if($this->get_var('is_show') == '')
        {
            $addsql .= "";
        }
        /* Query sementara  */
        $sql2 =" SELECT a.req_hcid,
                        b.hcid,
                        a.regpid,
                        a.pid,
                        e.name_real,
                        e.name_marga,
                        a.current_dept_nr,
                        a.current_bed_nr, 
                        a.bill_status, 
                        a.current_dept_nr,
                        a.konfirmasi_perawat as date_confirm_nurse,
                        a.perawat_konfirmasi_by as id_confirm_nurse,
                        a.konfirmasi_apotek as date_confirm_apotek,
                        b.is_temp_closed AS class_closed,
                        (case when a.current_dept_nr = 26 then 'ODC'
                        else b.class_name end) as class_name,
                        e.sex,
                        a.is_in_dept,
                        a.is_inpatient,
                        c.is_temporary_closed AS room_closed,
                        (case when a.current_dept_nr = 26 then 'ODC'
                        else c.room_prefix
                        end) as room_prefix,
                        c.hrid,
                        c.room_nr,
                        d.is_temporary_closed AS bed_closed,
                        d.hbid,d.status,
                        d.bed_nr,
                        a.no_reg,
                        a.is_discharged,
                        (case when a.current_dept_nr = 26 then 'ODC'
                        else d.bed_prefix
                        end) as description,
                        a.reg_date,
                        d.start_booked,
                        a.ifirm_id,
                        f.ifirm_name,
                        a.doctor_id, 
                        a.apotek_konfirmasi_by as user_verif_apotik,
                        get_doctor_name(a.doctor_id) as doctor,
                        a.referrer_notes,
                        AGE(now(), a.reg_date) as umur_rawat
                        --, date_part('day', now() - reg_date) as bedahari   
                        , menghitung_hari(reg_date, now()::timestamp) as bedahari
                        , aa.no_resep_pulang
                        , a.reg_status
                   FROM regpatient a 
              LEFT JOIN hotel_bed d ON a.current_bed_nr=d.hbid AND d.is_del <> 't'
              LEFT JOIN hotel_room c ON d.hrid=c.hrid
              LEFT JOIN hotel_class b ON c.hcid=b.hcid
              LEFT JOIN insurance_firm f ON (a.ifirm_id = f.ifirm_id)
              LEFT JOIN (
                    SELECT STRING_AGG(a.no_resep , '<br>') AS no_resep_pulang, a.noreg
                    FROM transaksi_daily a
                    WHERE a.type_data = '3' 
                    GROUP BY a.noreg
                ) aa ON (a.regpid = aa.noreg)
              ,person e
                  WHERE a.pid=e.pid
                    AND (a.is_inpatient='t' or a.current_dept_nr = 26) 
            AND a.is_discharged = 'f' 
        --AND date(a.reg_date) between '$tgl1' AND '$tgl2' 
            --  AND date(a.konfirmasi_perawat) between '$tgl1' AND '$tgl2'
          --  AND a.konfirmasi_perawat is not null
           -- AND a.perawat_konfirmasi_by is not null
                    $sql_search $addsql
               ORDER BY a.reg_date DESC";              

       // echo"<pre>".$sql2."</pre>";

        $p      = new TeraNavbar($base);
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        $rs     = $p->Execute($sql2,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l      = "";
        $links  = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++) 
        {
          $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $rs_count=$base->dbquery($sql2);
        
        if($this->get_var('is_show') == 't' or $this->get_var('is_show') == '')
        {

            if($rs->EOF){
                $tpl->assign('row', '<tr><td colspan=10>Data Tidak Ditemukan</td></tr>');
                $tpl->assign('PREVNEXT','');
            }else{

                $row = $this->get_var('row');
                if($row != '')
                {
                    $no = ($row * ($base->kcfg['maxnum']));
                }
                else
                {
                    $no= 0;
                }

                if($rs_count->RecordCount()>15){
                    $tpl->assign('PREVNEXT',$l);
                }else{
                    $tpl->assign('PREVNEXT','');
                } 
                
$warna = "";    
             
                while(!$rs->EOF)
                {
                    $get_status_bill = $base->dbGetOne("SELECT count(*) from bill_patient where regpid = '".$rs->fields['regpid']."'");
                    
                    if($get_status_bill > 0){
                        $warna="class='red'";
                    }
                    elseif($get_status_bill == 0 and $rs->fields['date_confirm_apotek'] != '' and $rs->fields['user_verif_apotik'] != ''){
                        $warna = "class='green'";
                    } 
                    else
                    {
                        $warna = "";
                    }

                    //$img_trans = '<img src="images/icon/transfer.gif"/>';
                    $img_post  = '<img src="images/icon/post_discussion.gif"/>';
                    if($get_status_bill > 0)
                    {
                        $link_post = '';
                    }
                    else
                    {
                        $link_post = '<a href="" onclick="NewWindow(\'?mod=patient_discharge&act_ref=farmasi&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&konfirm_from=farm&'.MYSID.'\',\'Ubah Status\',800,1500,\'yes\'); return false;" title="Pemulangan Pasien">'.$img_post.'</a>';
                    //$link_transfer = '<a href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'\',\'Transfer Status\',650,440,\'yes\'); return false;">'.$img_trans.'</a>';
                    }
                    
                    $link_post = '<a href="" onclick="NewWindow(\'?mod=patient_discharge&act_ref=farmasi&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&konfirm_from=farm&'.MYSID.'\',\'Ubah Status\',800,1500,\'yes\'); return false;" title="Pemulangan Pasien">'.$img_post.'</a><br>
                                <a href="?mod=act_search_patient_kasir&pid='.$rs->fields['pid'].'&Submit=Cari" return false;" title="Bayar Pasien"><img src="images/icon/admit.gif" /></a>';

                    $tpl->assignDynamic('row', array( 
                            'VNO'               => ++$no,
                            'VKELAS'            =>$rs->fields['class_name'],
                            'WARNA'             => $warna,
                            'VRUANG'            => $rs->fields['room_prefix'],
                            'VNO_TEMPAT_TIDUR'  => $rs->fields['description'],
                            'VNAMA'             => $rs->fields['name_real'].'<span style="color: red">[ '.$this->get_medical_record_id($rs->fields['pid']).' ]</span>',
                            'VDOKTER'           => $rs->fields['doctor'],
                            'VTGL_REGISTRASI'   => $dp->dbtstamp2string($rs->fields['reg_date']), 
                            'VPENJAMIN'         => $rs->fields['ifirm_name'], 
                            'VFUNGSI'           => $link_post , 
                            'VFARMASI'          => ($rs->fields['user_verif_apotik'] != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$rs->fields['user_verif_apotik']."'") : ' - ',
                            'VPERAWAT'=>($rs->fields['id_confirm_nurse'] != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$rs->fields['id_confirm_nurse']."'") : ' - ',
                            'VREG'=> $rs->fields['no_reg'],
                            'VRESEPPULANG'              => $rs->fields['no_resep_pulang'],
                            'VREG_STATUS'              => $rs->fields['reg_status'],
                            'VFARMASI_DATE'		=> $rs->fields['date_confirm_apotek'] ? $dp->dbtstamp2string($rs->fields['date_confirm_apotek']).' '.date('H:i:s', strtotime($rs->fields['date_confirm_apotek'])) : '',
							'VPERAWAT_DATE'		=> $rs->fields['date_confirm_nurse'] ? $dp->dbtstamp2string($rs->fields['date_confirm_nurse']).' '.date('H:i:s', strtotime($rs->fields['date_confirm_nurse'])) : '',
							
                    ));
                    $tpl->parseConcatDynamic('row');
                    $rs->moveNext();

                }
            }
        }else{
            $tpl->assign('row', '<tr><td colspan=10>&nbsp;</td></tr>');
            $tpl->assign('PREVNEXT','');    
        }

        $this->tpl = $tpl;
    }

	function sub_act_save_bed_reservation($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->db->beginTrans();

		$pid = $this->get_var('pid');
		$hbid = $this->get_var('hbid');

		$rec = array();
		$rec['pid'] = $pid;
		$rec['hbid'] = $hbid;
		$rec['create_id'] = $this->S['userdata']->pid;
		$rec['create_time'] = 'now()';

		$cek_reservasi = $base->dbQuery("SELECT TRUE FROM hotel_reserve WHERE hbid = $hbid AND pid = $pid");
		if ($cek_reservasi == 't') {
			die('<script>
				alert(\'Bed sudah direservasi oleh pasien lain, silahkan coba lagi!\');
			</script>');
		}

		$rs = $base->dbQuery("SELECT * FROM hotel_reserve WHERE pid = $pid");
		if ($rs->EOF) {
			$sql = $base->db->GetInsertSQL($rs, $rec);
			$ok = true;
		} else {
			$ok = $base->dbQuery("INSERT INTO hotel_reserve_backup
				SELECT nextval('hotel_reserve_backup_hrbid_seq'),
					{$this->S['userdata']->pid}, now(), 'update', *
				FROM hotel_reserve
				WHERE hrid = {$rs->fields['hrid']}");
			$sql = $base->db->GetUpdateSQL($rs, $rec);
		}
		if ($ok) $ok = $base->dbQuery($sql);

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			myprint_r($rec);
			die('D.E.B.U.G');
		}

		if (!$ok) {
			$err = $this->db->errormsg();
			$base->db->rollbackTrans();
			$msg = 'Gagal reservasi bed!';
		} else {
			$base->db->commitTrans();
			$msg = 'Berhasil reservasi bed!';
		}

		die('<script>
			alert(\''.$msg.'\');
			window.opener.location.reload();
			window.close();
		</script>');
	}


	function sub_laporan_catatan_perawat($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$norm = trim($this->get_var('pid'));
		$pid = intval(preg_replace('/\D/', '', $norm));
		$noreg = trim($this->get_var('noreg'));
		$nama = trim($this->get_var('nama'));
		$ifirm_id = intval($this->get_var('ifirm_id'));
		$hcid = $this->get_var('hcid');
		$room_prefix = $this->get_var('room_prefix');
		$doc_id = intval($this->get_var('doc_id'));

		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_catatan_perawat.xls');
			$tpl = $base->_get_tpl('laporan_catatan_perawat_print.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');

			$this->no_format_money = true;
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('laporan_catatan_perawat_print.html');
		} else {
			$tpl = $base->_get_tpl('laporan_catatan_perawat.html');
		}

		$this->info_rs($base, $tpl);

		$sql = "SELECT 'Umum' AS ifirm_name, -1 AS ifirm_id
			UNION ALL
			(SELECT ifirm_name, ifirm_id FROM insurance_firm WHERE is_penjamin IS TRUE ORDER BY ifirm_name)";
		$firm = $base->dbquery($sql);
		$cb_firm = $firm->GetMenu2('ifirm_id', $ifirm_id, true, false, 0, 'id="ifirm_id"');

		$sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$class = $base->dbquery($sql);
		$cb_class = $class->GetMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');

		$sql = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$room = $base->dbquery($sql);
		$cb_room = $room->GetMenu2('room_prefix', $room_prefix, true, false, 0, 'id="room_prefix"');

		$sql = "SELECT nama, pid FROM list_dokter ORDER BY nama";
		$doc = $base->dbquery($sql);
		$cb_doc = $doc->GetMenu2('doc_id', $doc_id, true, false, 0, 'id="doc_id"');

		$tpl->assign(array(
			'CB_FIRM' => $cb_firm,
			'CB_CLASS' => $cb_class,
			'CB_ROOM' => $cb_room,
			'CB_DOC' => $cb_doc,
			'tgl1' => $this->get_var('tgl1', date('d-m-Y')),
			'tgl2' => $this->get_var('tgl2', date('d-m-Y')),
			'pid' => trim($this->get_var('pid')),
			'noreg' => trim($this->get_var('noreg')),
			'nama' => trim($this->get_var('nama')),

			'TITLE' => $base->getLang('Laporan Catatan Perawat'),
		));

		$tpl->defineDynamicBlock(array('row'));

		$addSQL = " AND b.reg_date::date BETWEEN '$tgl1'::date AND '$tgl2'::date";

		if ($pid) $addSQL .= " AND b.pid = $pid";
		if ($noreg) $addSQL .= " AND b.no_reg = '$noreg'";
		if ($nama) $addSQL .= " AND d.name_real ILIKE '%$nama%'";
		if ($hcid) $addSQL .= " AND c.hcid = $hcid";
		if ($room_prefix) $addSQL .= " AND c.room_prefix = '$room_prefix'";
		if ($doc_id) $addSQL .= " AND b.doctor_id = $doc_id";
		if ($ifirm_id == -1) $addSQL .= " AND b.ifirm_id IS NULL";
		else if ($ifirm_id) $addSQL .= " AND b.ifirm_id = $ifirm_id";

		$sql = "SELECT to_char(a.create_time,'YYYY-MM-dd HH24:MI') as tgl_input
				, to_char(a.diag_date,'YYYY-MM-dd HH24:MI') as tgl, format_rm(b.pid) AS norm
				, a.diagnosa, a.tindakan, g.name_real as perawat, f.name_real AS dpjp
				, CASE WHEN a.shift = '1' THEN 'Pagi' WHEN a.shift = '2' THEN 'Siang' WHEN a.shift = '3' THEN 'Malam' END as shift 
				, to_char(a.diag_date,'HH24:MI') as jam
				, a.odid, a.doctor_id, d.name_real AS pasien
				, b.no_reg, c.class_name, c.room_prefix
				, COALESCE(e.ifirm_name, 'Umum') AS penjamin
			FROM ops_diagnosa a
			INNER JOIN regpatient b ON a.regpid = b.regpid AND b.is_inpatient = 't'
			INNER JOIN vhotel_allbed c ON b.current_bed_nr = c.hbid
			INNER JOIN person d ON b.pid = d.pid
			LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
			INNER JOIN person f ON b.doctor_id = f.pid
			INNER JOIN person g ON a.doctor_id = g.pid
			WHERE 1=1
				AND a.is_perawat = 't'
				$addSQL
			ORDER BY a.diag_date";

    $p = New TeraNavbar($base, 'row');
    $maxnum = $base->kcfg['maxnum'];
    // $p->show_page_num = false; // ngga ada paging

    if ($is_excel || $is_print) $rs = $base->dbQuery($sql);
    else $rs = $p->Execute($sql, $maxnum, $maxnum);

    $l = "";
    $links = $p->getlinks("all","on");
		for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";
    $tpl->assign('PREVNEXT', $l);

		if ($rs->EOF) {
			$tpl->assign(array(
				'row' => '<tr><td colspan="99" align="center">Data tidak ditemukan...</td></tr>',
			));
		}

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'no' => $no++,
				'tgl_notes' => $rs->fields['tgl'],
				'no_reg' => $rs->fields['no_reg'],
				'norm' => $rs->fields['norm'],
				'nama' => $rs->fields['pasien'],
				'kelas' => $rs->fields['class_name'],
				'ruang' => $rs->fields['room_prefix'],
				'penjamin' => $rs->fields['penjamin'],
				'dpjp' => $rs->fields['dpjp'],
				'notes' => nl2br($rs->fields['diagnosa']),
				'perawat' => $rs->fields['perawat'],
				'shift' => $rs->fields['shift'],
				'tgl_input' => $rs->fields['tgl_input'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

}
?>
