<?php

/**
 * @author Yadhi Lho! <yadhilho@gmail.com>
 * @date 10/2007
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class dok_keperawatan extends Modules
{
	var $tpl = "";
	var $modname = "dok_keperawatan";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function dok_keperawatan(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("dok_keperawatan: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("dok_keperawatan: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG','images/operasi_flow.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu dok_keperawatan module **/
  function sub_dok_keperawatan_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
							$base->getLang('Daftar Pasien Ruang Bedah') => '?mod=list_pasien_operasi&ruang=ok&' . MYSID,
		 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => 'aa',
					));
			$tpl->parseConcatDynamic('lst');
		}
    $this->tpl =& $tpl;
  }/*}}}*/

 	function sub_dok_keperawatan_vk_menu($base)/*{{{*/
	{
  		$tpl = $base->_get_tpl('dok_keperawatan_vk_menu.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('PID',$pid);
	    $tpl->assign('REGPID',$regpid);
	    if($page=='prosedur') $current_prosedur='class="current"';
		if($page=='laporan1') $current_laporan1='class="current"';
		if($page=='laporan2') $current_laporan2='class="current"';
		if($page=='pengawasan_kamar_bersalin') $current_pengawasan_kb='class="current"';
		if($page=='pengawasan_masa_nifas') $current_pengawasan_mn='class="current"';
		if($page=='pengawasan_piton_drip') $current_pengawasan_pd='class="current"';
		
	    $tpl->assign('CURRENT_PROSEDUR',$current_prosedur);
		$tpl->assign('CURRENT_LAPORAN1',$current_laporan1);
		$tpl->assign('CURRENT_LAPORAN2',$current_laporan2);
		$tpl->assign('CURRENT_PENGAWASAN_KB',$current_pengawasan_kb);
		$tpl->assign('CURRENT_PENGAWASAN_MN',$current_pengawasan_mn);
		$tpl->assign('CURRENT_PENGAWASAN_PD',$current_pengawasan_pd);

		

	    $tpl->assign(array(

	        'LAPORAN1'=> $base->getLang('Laporan Persalinan 1 Ibu'),
			'LAPORAN2'=> $base->getLang('Laporan Persalinan 2 Bayi'),
			'PROSEDUR'=> $base->getLang('Intraoperative Findings'),
			'PENGAWASAN_KB'=> $base->getLang('Pengawasan Kamar Bersalin'),
			'PENGAWASAN_MN'=> $base->getLang('Pengawasan Masa Nifas'),
			'PENGAWASAN_PD'=> $base->getLang('Pengawasan Piton Drip'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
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

  function sub_list($base)/*{{{*/
  {
		#$base->db->debug = true;
		session_start(); //add icep  
		$tpl=$base->_get_tpl('dok_keperawatan_head.html');
		$regpid 	= @intval($this->get_var('regpid'));
		$var_be 	= intval($this->get_var('var_be',10));
		$pid		= intval($this->get_var('pid'));
		$viewonly 	= $this->get_var('viewonly','no');
		$d 			= new dateparse;
		$vooid		= @intval($this->get_var('ooid'));
		$_SESSION['ooid']=$vooid;//add icep

    //$base->db->debug=true;
      
		// ======================= BEGIN ROOM ========================== //
	  
		$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
		$rj=$base->dbquery($sj);
						
		$kelas=$rj->fields['class_name'];
		$ruang=$rj->fields['room_prefix'];
		$bed=$rj->fields['bed_prefix'];
					
		$vroom=	$kelas . ' / ' . $ruang . ' / ' . $bed;
	  
	  
		// ======================== END ROOM ============================= //
  
		$tpl->assign(array(
			'VREGPID'             =>$regpid,
			'VPID'                =>$pid,
			'INFOROOM'            =>$vroom,
			'No. Rekam Medis'     =>$base->getLang('No.Rm'),
			'No. Registrasi'      =>$base->getLang('no registrasi'),
			'Informasi Ruang Inap'=>$base->getLang('Iinformasi Ruang Inap'),
			'Nama Pasien'         =>$base->getLang('nama pasien'),
			'NOREKMED'            => $base->getLang('No. Rekam Medis'),
			'NAMA_PASIEN'         => $base->getLang('Nama Pasien'),
			'NAMA_KELUARGA'       => $base->getLang('Nama Keluarga'),
			'TP_LAHIR'            => $base->getLang('Tempat, Tgl Lahir'),
			'JK'                  => $base->getLang('Jenis Kelamin'),
			'JLN_RUMAH'           => $base->getLang('Jalan'),
			'TLP_RUMAH'           => $base->getLang('No.Telepon'),
			'HP_RUMAH'            => $base->getLang('No. HP'),

			'Diagnosa'            => $base->getLang('Diagnosa'),
			'Tindakan'            => $base->getLang('No.Tindakan'),
			'Tanggal'             => $base->getLang('Tanggal'),
			'Dr. Bedah'    	      => $base->getLang('Dr. Bedah'),
			'Dr. Anesthesi'       => $base->getLang('Dr. Anesthesi'),
			'Dr. Asisten'	        => $base->getLang('Dr. Asisten'),
			'Ruangan'             => $base->getLang('Ruangan'),
			'Kelas'               => $base->getLang('Kelas'),

			'TITLE'               =>$base->getLang('Asuhan Keperawatan<br />Perioperatif'),
			'Tutup'               =>$base->getLang('Tutup'),
			'Edit'                =>$base->getLang('Edit'),
			'URL'	                =>	$base->kcfg['url'],
			'SID'	                =>	MYSID,
			'PID'	                =>	$pid,		
		));		
		
	// ========================= BEGIN NEW ========================= //
	
	$sql = "SELECT *, AGE(date_birth) as umur FROM vregpatient WHERE regpid='{$regpid}'";
	$rs = $base->dbquery($sql);
	
	$sql_doc_anes ="SELECT c.name_real, a.tgl_operasi, a.log_operasi 
									FROM or_order a JOIN or_order_dokter b ON b.ooid=a.ooid JOIN person c ON c.pid=b.doctor_id 
									WHERE a.ooid=$vooid and b.is_anastesi='t'";
	$rs_anes = $base->dbQuery($sql_doc_anes);
	
	$sql_bedah = "SELECT (SELECT e.name_real FROM person e WHERE e.pid=d.doctor_id) AS name_real			
								FROM or_order_tdk a,or_order b,or_tindakan c, or_order_dokter d
								WHERE a.ooid=b.ooid AND a.otdkid=c.otdkid AND b.ooid=$vooid 
								AND d.ootid=a.ootid AND d.is_referer='f'";
	$dok_bedah = $base->dbGetOne($sql_bedah);
	
	// asisten dokter
	$dok_asis="	SELECT 	b.name_real
							FROM 	or_order_dokter a, person b 
							WHERE 	ooid=$vooid AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid
						";
	$dok_assist = $base->dbGetOne($dok_asis);	

	$tpl->assign(array(
		'VNOREG' 		        => $this->get_admit_id($regpid),
		'NAME_REAL' 	      => $rs->fields('name_real'),
		'NAME_FAMILY' 	    => $rs->fields['name_marga'],
		'VNORM' 		        => $this->get_medical_record_id($rs->fields['pid']),
		'KELAS' 		        => $rs->fields['roomprefix'],
		'RUANG' 		        => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
		'BED' 			        => $rs->fields['bed_prefix'] . " " . $rs->fields['bed_nr'],
		'DATENOW' 		      => date('d/m/Y',time()),
		'TIMENOW' 		      => date('H:i'),
		'REGPID' 		        => $rs->fields['regpid'],
		'PID' 			        => $rs->fields['pid'],
		'VTP_LAHIR'         => "{$rs->fields['birth_place']} &nbsp;",
		'VTGL_LAHIR'        => $d->isodate2string($rs->fields['date_birth'])."&nbsp;",
		'UMUR'			        => $rs->fields['umur'],
		'VJK'               => ucwords($base->getLang($this->get_sex($rs->fields['sex']))),// . "&nbsp;",
		'VJLN_RUMAH'        => "{$rs->fields['addr_str']} &nbsp;",
		'VTLP_RUMAH_CODE'   => "{$rs->fields['ph_code']}",
		'VTLP_RUMAH_NUM'    => "{$rs->fields['ph_nr']} &nbsp;",
		'VDIAG'			        => $rs_anes->fields['log_operasi'],
		//'VTINDAKAN'		    => '',
		'VDOKTERBEDAH'	    => $dok_bedah,
		'VDOKTERANES'	      => $rs_anes->fields['name_real'],
		'VDOKASIS'		      => $dok_assist,
		'VPenata Anesthesy'	=> '',
		'VTANGGAL'		      => $d->dbtstamp2stringlong($rs_anes->fields['tgl_operasi']),
		'VOOID'			        => $vooid,
		'VIEWONLY'		      => $viewonly,
	));

	
	// ======================== END NEW ============================ //
  
  if($var_be==0)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=catatan_sedasi_anestesi&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="informasi_tindakan_dokter" name="frm_informasi_tindakan_dokter" height="750" style="border:thin; width:100% " scrolling="auto"></iframe>');
	}
	elseif($var_be==1)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=catatan_ruang_pemulihan&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" height="750"  style="border:thin; width:100% " scrolling="auto"></iframe>');
	}
  elseif($var_be==2)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=catatan_operasi&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}  	
  elseif($var_be==3)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=catatan_operasi_lokal&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==4)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=catatan_status_fisiologis&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==5)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=operasi_nursing_notes&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_kosultasi" name="frm_konsultasi" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==6)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=form_post_anaesthesia_recovery&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_post_anaesthesia_recovery" name="frm_post_anaesthesia_recovery" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==7)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=form_recovery_room_events&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_recovery_room_events" name="frm_recovery_room_events" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==8)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=form_operating_report&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_operating_report" name="frm_operating_report" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==9)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=form_operation_notes&regpid&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&SID='.MYSID.'" id="frm_operation_notes" name="frm_operation_notes" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}
	elseif($var_be==10)
	{
		$tpl->assign('ISIAN','<iframe src="?mod=dok_keperawatan_frame&cmd=form_operation_report&pid='.$pid.'&regpid='.$regpid.'&ooid='.$vooid.'&viewonly='.$viewonly.'&'.MYSID.'" id="frm_operation_report" name="frm_operation_report" height="750"  style="border:thin; width:100%" scrolling="auto"></iframe>');
	}  	
 	$this->tpl=$tpl;
  
  }/*}}}*/
	
	function sub_form_operation_report($base)/*{{{*/
	{
		$dp = new dateparse;
		
		$is_print = $this->get_var('is_print');
		if($is_print == 't') {
			$tpl = $base->_get_tpl("laporan_operasi_print.html");
		} else {
			$tpl = $base->_get_tpl("laporan_operasi_form.html");
		}
		
		$this->info_rs($base,$tpl);
		
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$ooid = $this->get_var('ooid',0);
		$ootid = $this->get_var('ootid');
		
		if($ootid=='') {
			$ootid = $base->dbGetOne("SELECT ootid FROM or_order_tdk WHERE ooid=$ooid ORDER BY ootid ASC LIMIT 1");
		}
		
		$sql_tdk_ok ="SELECT (b.tdkname||' - '||a.detail_tindakan) as tdk_name, a.ootid
									FROM or_order_tdk a, or_tindakan b
									WHERE a.otdkid=b.otdkid AND a.ooid=$ooid
									ORDER BY a.ootid ASC";
		$rs_tdk_ok = $base->dbQuery($sql_tdk_ok);
		
		$cb_tdk_ok = $rs_tdk_ok->getMenu2('ootid',$ootid,false,0,true,"id='ootid' onChange='change_tdk_ok(this.value);'");
		
		if ($ootid != '' ) {
			$sql = "SELECT h.dkcoid, e.is_inpatient,e.pid, get_name(e.pid) as nma_pasien, f.name_formal,
									(g.class_name||'/'||g.room_prefix||'/'||g.bed_prefix) as kamar,
									c.dok_op, c.ass_dok_op, c.dok_anas,c.perawat as asisten_op,
									AGE(date(a.tgl_operasi),date(i.date_birth)) as umur,j.tdkname,b.detail_tindakan,
									a.log_operasi, h.pasca_bedah, b.use_type,h.perawat,d.oa_name,
									a.tgl_operasi,a.tgl_selesai,h.pa_kultur,h.jenis_jaringan,h.catatan_operasi,
									(EXTRACT(EPOCH FROM (a.tgl_selesai-a.tgl_operasi))) as durasi_operasi
							FROM or_order a
									LEFT JOIN or_order_tdk b ON (a.ooid=b.ooid)
									LEFT JOIN (
										select a.ootid,
													array(select get_name(b.doctor_id) from or_order_dokter b where b.ootid=a.ootid and b.status_dokter=1) dok_op,
													array(select get_name(b.doctor_id) from or_order_dokter b where b.ootid=a.ootid and b.status_dokter=2) dok_anas,
													array(select get_name(b.doctor_id) from or_order_dokter b where b.ootid=a.ootid and b.status_dokter=3) ass_dok_op,
													array(select get_name(b.doctor_id) from or_order_dokter b where b.ootid=a.ootid and b.status_dokter=10) perawat
											from or_order_dokter a
											where a.ootid=$ootid limit 1
									) c ON (b.ootid=c.ootid)
									LEFT JOIN or_anastesi d ON (b.oaid=d.oaid)
									INNER JOIN regpatient e ON (a.regpid=e.regpid)
									LEFT JOIN department f ON (e.current_dept_nr=f.did)
									LEFT JOIN vhotel_allbed g ON (e.current_bed_nr = g.hbid)
									LEFT JOIN dok_keperawatan_catatan_operasi h ON (e.regpid=h.regpid)
									LEFT JOIN person i ON (e.pid=i.pid)
									LEFT JOIN or_tindakan j ON (j.otdkid = b.otdkid)
							WHERE a.ooid=$ooid AND b.ootid=$ootid";
			
			$rs = $base->dbQuery($sql);
			
			$nma_pasien = $rs->fields['nma_pasien'];
			$rm = $this->get_medical_record_id($rs->fields['pid']);
			$room = ($rs->fields['is_inpatient'] == 't' ) ? $rs->fields['kamar'] : $rs->fields['name_formal'];
			$umur = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hri",$rs->fields['umur'])));
			$umur = str_replace("year","Thn",str_replace("mon","Bln",str_replace("day","Hri",$umur)));
			$dok_op = substr(str_replace('","','<br>',$rs->fields['dok_op']),2,-2);
			$dok_anas = substr(str_replace('","','<br>',$rs->fields['dok_anas']),2,-2);
			$ass_dok_op = substr(str_replace('","','<br>',$rs->fields['ass_dok_op']),2,-2);
			
			$perawat_id = ($this->_is_perawat($base, $_SESSION['userdata']->pid) == 't' ) ? $_SESSION['userdata']->pid : '';
			$perawat = ($rs->fields['perawat'] == '' ) ? $perawat_id : $rs->fields['perawat'];
			
			$jns_anastesi = $rs->fields['oa_name'];
			$diagnosa_awal = $rs->fields['log_operasi'];
			$diagnosa_akhir = ($is_print=='t') ? nl2br($rs->fields['pasca_bedah']) : $rs->fields['pasca_bedah'];
			$vnama_tdk_op = $rs->fields['tdkname'];
			$vdet_tdk_op = $rs->fields['detail_tindakan'];
			$is_elektif = ($rs->fields['use_type'] == '1') ? '&#9745' : '&#9744';
			$is_cito = ($rs->fields['use_type'] == '2') ? '&#9745' : '&#9744';
			$jenis_jaringan = ($is_print=='t') ? nl2br($rs->fields['jenis_jaringan']) : $rs->fields['jenis_jaringan'];
		//	$pa_kultur1 = ($rs->fields['pa_kultur'] == 'ya') ? "checked=checked" : "";
		//	$pa_kultur2 = ($rs->fields['pa_kultur'] == 'tidak') ? "checked=checked" : "";
			$pa_kultur1 = ($rs->fields['pa_kultur'] == 'ya') ? "checked=checked" :($base->dbGetone("SELECT pemeriksaan_pa FROM or_order where ooid = '".$this->get_var('ooid')."'") == 't') ?  "checked=checked" : "";
			$pa_kultur2 = ($rs->fields['pa_kultur'] == 'tidak') ? "checked=checked" :($base->dbGetone("SELECT pemeriksaan_pa FROM or_order where ooid = '".$this->get_var('ooid')."'") == 'f') ? "checked=checked" : "";
			$vis_pa_yes = ($rs->fields['pa_kultur'] == 'ya') ? '&#9745' : '&#9744';
			$vis_pa_no = ($rs->fields['pa_kultur'] == 'tidak') ? '&#9745' : '&#9744';
			$tgl_operasi = date('d-m-Y',strtotime($rs->fields['tgl_operasi']));
			$operasi_mulai = date('H:i:s',strtotime($rs->fields['tgl_operasi']));
			$operasi_selesai = ($rs->fields['tgl_selesai'] != '' )? date('d-m-Y H:i:s',strtotime($rs->fields['tgl_selesai'])) : 'Belum Selesai';
			$durasi_operasi = $dp->durasi_waktu($rs->fields['durasi_operasi']);
			$laporan_op = ($is_print=='t') ? nl2br($rs->fields['catatan_operasi']) : $rs->fields['catatan_operasi'];
			$dkcoid = $rs->fields['dkcoid'];
			
			if($rs->fields['dkcoid'] !='') {
				$display_simpan = "display:none;";
				$disabled = "disabled='disabled'";
				$display_edit = "";
				$display_print = "";
			} else {
				$display_simpan = "";
				$disabled = "";
				$display_edit = "display:none;";
				$display_print = "display:none;";
			}
			
			$ttd_dok_op  = $base->dbGetOne("select get_name(doctor_id) from or_order_dokter 
																			where ootid=$ootid and status_dokter=1 order by oodid asc limit 1");
		
		}
		
		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);
		$p_ruangan = $rsp->getMenu2('perawat', $perawat, true, false, 0, 'class="disabled_frm" id="perawat" {DISABLED}');
		$perawat_txt = ($perawat!='') ? $base->dbGetOne("SELECT name_real FROM person WHERE is_nurse = true AND pid=$perawat") : '';
		
		$tpl->assign(array(
			'PID'			            => $pid,
			'REGPID'			        => $regpid,
			'OOID'			          => $ooid,
			'OOTID'			          => $ootid,
			'CB_TDK_OK'		        => $cb_tdk_ok,
			'CB_PERAWAT'	        => $p_ruangan,
			'PERAWAT_TXT'	        => $perawat_txt,
			'DKCOID'	        		=> $dkcoid,
			
			'VNAMA'				        => $nma_pasien,
			'VRM'					        => $rm,
			'VUSIA'				        => $umur,
			'VROOM'				        => $room,
			'VDOK_OP'				      => $dok_op,
			'VDOK_ANES'				    => $dok_anas,
			'VASIST_DOK_OP'				=> $ass_dok_op,
			'VJENIS_ANES'		      => $jns_anastesi,
			'VDIAGNOSIS_AWAL'		  => $diagnosa_awal,
			'VDIAGNOSIS_AKHIR'		=> $diagnosa_akhir,
			'VDIAGNOSIS_AKHIR'		=> $diagnosa_akhir,
			'VNAMA_TDK_OP'		    => $vnama_tdk_op,
			'VDET_TDK_OP'		      => $vdet_tdk_op,
			'VIS_ELEKTIF'	        => $is_elektif,
			'VIS_CITO'		        => $is_cito,
			'VJENIS_JARINGAN'		  => $jenis_jaringan,
			'PA_KULTUR1'				  => $pa_kultur1,
			'PA_KULTUR2'				  => $pa_kultur2,
			'VIS_PA_YES'				  => $vis_pa_yes,
			'VIS_PA_NO'				  	=> $vis_pa_no,
			'VTGL_OPERASI'		    => $tgl_operasi,
			'VJAM_OPERASI_MULAI'  => $operasi_mulai,
			'VJAM_OPERASI_SELESAI'=> $operasi_selesai,
			'VDURASI_OPERASI'     => $durasi_operasi,
			'VLAPORAN_OP'     		=> $laporan_op,
			'TTD_DOK_OP'					=> $ttd_dok_op,
			
			'DISABLED'						=> $disabled,
			'display_edit'				=> $display_edit,
			'display_simpan'			=> $display_simpan,
			'display_print'				=> $display_print,
			
			'SID'			    				=> MYSID,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_form_operation_report_act($base) /*{{{*/
	{
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		// $base->db->debug=true;
		
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$ooid = $this->get_var('ooid');
		$ootid = $this->get_var('ootid');
		$dkcoid = $this->get_var('dkcoid');
				
		$data = array();
		$data['perawat'] = $this->get_var('perawat');
		$data['pasca_bedah'] = $this->get_var('pasca_bedah');
		$data['pa_kultur'] = $this->get_var('pa_kultur');
		$data['catatan_operasi'] = $this->get_var('catatan_operasi');
		$data['jenis_jaringan'] = $this->get_var('jenis_jaringan');
		
		if($dkcoid != '')
		{
			$data['modify_id'] = $_SESSION['userdata']->pid;
			$data['modify_time'] = 'now()';
		
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi WHERE dkcoid=$dkcoid AND regpid =$regpid";
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
		}
		else
		{			
			$data['regpid'] = $this->get_var('regpid');
			$data['pid'] = $this->get_var('pid');
			$data['create_id'] = $_SESSION['userdata']->pid;
			$data['create_time'] = 'now()';
			
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
		}
		
		if ($ok) {
			$ok = $base->dbQuery("UPDATE or_order_tdk SET detail_tindakan='".$this->get_var('det_tdk')."' WHERE ootid=$ootid ");
		}
		
		if($base->db->debug) {
			$base->db->rollbackTrans();
			die("D E B U G");
		}
		
		if ($ok) {
			$base->db->commitTrans();
			$actMsg = "Berhasil";
		} else {
			$base->db->rollbackTrans();
			$actMsg = "Gagal";
		}
		
		die("<script type='text/javascript'>alert('Proses Simpan $actMsg.');window.location.replace('?mod=dok_keperawatan_frame&cmd=form_operation_report&pid=$pid&regpid=$regpid&ooid=$ooid&ootid=$ootid&viewonly=no&".MYSID."');</script>");
	} /*}}}*/
	
  function sub_pengawasan_kamar_bersalin($base)/*{{{*/
	{
		$is_print = $this->get_var('print');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dp = new dateparse;
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_kamar_bersalin.html');
		else
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_kamar_bersalin_print.html');
		//$tpl=$base->_get_tpl('dok_keperawatan_pengawasan_kamar_bersalin.html');
		
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$tpl->defineDynamicBlock('kamarbersalin');
		
		$sqlkb = "SELECT * FROM pengawasan_kamar_bersalin  WHERE regpid=".$regpid." ";
		$rskb = $base->dbQuery($sqlkb);
		
		if ($rskb->EOF) {
			$tpl->assign('kamarbersalin', '');

		}
		$no = 0-1;
		while (!$rskb->EOF) {
			$no++;
			$tpl->assignDynamic('kamarbersalin', array(
				'NO'	=> $no,
				'VTGL' => date('d-m-Y', strtotime($rskb->fields['tgl'])),
				'VJAM' => date ('H:i', strtotime($rskb->fields['jam'])),
				'VKU' => $rskb->fields['ku'],
				'VTENSI' => $rskb->fields['tensi'],
				'VSUHU' => $rskb->fields['suhu'],
				'VNADI' => $rskb->fields['nadi'],
				'VRR' => $rskb->fields['rr'],
				'VDJJ' => $rskb->fields['djj'],
				'VHIS' => $rskb->fields['his'],
				'VPPV' => $rskb->fields['ppv'],
				'VVT' => $rskb->fields['vt'],
				'VRING' => $rskb->fields['ring_bandle'],
				'VREFLEK' => $rskb->fields['reflek_patela'],
				'VKET' => $rskb->fields['keterangan'],
				'VTTD' => $rskb->fields['ttd'],
			));
		$tpl->parseConcatDynamic('kamarbersalin');
		$rskb->moveNext();
		}
			
		$tpl->assign(array(
				'jam'	=> 	date('H:i'),
				'tgl'	=> 	'',
				'LSTDOKTER' => $cb_doc,
				'REGPID' => $regpid,
				'PID' => $pid,
				'SID'=> MYSID,
				'VNAMA' => $rsname->fields['name_real'],
				'VTGLLHR'    => $dp->isodate2string($rsname->fields['date_birth'])." &nbsp;",
				'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
				)
			);
		$this->tpl=$tpl;
	}
	function sub_pengawasan_kamar_bersalin_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		$data=array();
		$add_kamar_bersalin = $this->get_var('add_pengawasan_kamar', array());
		if (count($add_kamar_bersalin)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl = $this->get_var('tgl_pengawasan', array());
			$jam = $this->get_var('jam_bersalin', array());
			$ku = $this->get_var('ku', array());
			$tensi = $this->get_var('tensi', array());
			$suhu = $this->get_var('suhu', array());
			$nadi = $this->get_var('nadi', array());
			$rr = $this->get_var('rr', array());
			$djj = $this->get_var('djj', array());
			$his = $this->get_var('his', array());
			$ppv = $this->get_var('ppv', array());
			$vt = $this->get_var('vt', array());
			$ring_bandle = $this->get_var('ring_bandle', array());
			$reflek = $this->get_var('reflek_patela', array());
			$ket = $this->get_var('ket', array());
			$ttd = $this->get_var('ttd', array());
			
			$sql ="delete FROM pengawasan_kamar_bersalin WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_kamar_bersalin as $row => $val) {
				$data['regpid'] = $regpid;
				$data['pid'] = $pid;
				$data['create_time'] = 'now()';
				$data['tgl'] = $tgl[$x];
				$data['jam'] = $jam[$x];
				$data['ku'] = $ku[$x];
				$data['tensi'] = $tensi[$x];
				$data['suhu'] = $suhu[$x];
				$data['nadi'] = $nadi[$x];
				$data['rr'] = $rr[$x];
				$data['djj'] = $djj[$x];
				$data['his'] = $his[$x];
				$data['ppv'] = $ppv[$x];
				$data['vt'] = $vt[$x];
				$data['ring_bandle'] = $ring_bandle[$x];
				$data['reflek_patela'] = $reflek[$x];
				$data['keterangan'] = $ket[$x];
				$data['ttd'] = $ttd[$x];

					$sql ="SELECT * FROM pengawasan_kamar_bersalin WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $data);
					$ox = $base->dbQuery($sqli);
					$x++;
				
			}

		}
		die("<script language='javascript'>window.location.replace('?mod=dok_keperawatan&cmd=pengawasan_kamar_bersalin&regpid=".$regpid."&pid=".$pid."&page=pengawasan_kamar_bersalin&".MYSID."');</script>");
	}
	function sub_pengawasan_piton_drip($base)/*{{{*/
	{
		$is_print = $this->get_var('print');
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_piton_drip.html');
		else
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_piton_drip_print.html');
		//$tpl=$base->_get_tpl('dok_keperawatan_pengawasan_piton_drip.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$tpl->defineDynamicBlock('pitondrip');
		$dp = new dateparse;
		
		$sqlpd = "SELECT * FROM pengawasan_piton_drip  WHERE regpid=".$regpid." ";
		$rspd = $base->dbQuery($sqlpd);
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		
		if ($rspd->EOF) {
			$tpl->assign('pitondrip', '');

		}
		$no = 0-1;
		while (!$rspd->EOF) {
			$no++;
			$tpl->assignDynamic('pitondrip', array(
				'NO' => $no,
				'VTGL' => date('d-m-Y', strtotime($rspd->fields['tgl'])),
				'VJAM' => date ('H:i', strtotime($rspd->fields['jam'])),
				'VTETESAN' => $rspd->fields['tetesan'],
				'VTENSI' => $rspd->fields['tensi'],
				'VNADI' => $rspd->fields['nadi'],
				'VHIS' => $rspd->fields['his'],
				'VDJJ' => $rspd->fields['djj'],
				'VPPV' => $rspd->fields['ppv'],
				'VKET' => $rspd->fields['keterangan'],
				'VTTD' => $rspd->fields['ttd'],
			));
		$tpl->parseConcatDynamic('pitondrip');
		$rspd->moveNext();
		}
			
		$tpl->assign(array(
				'jam'	=> 	date('H:i'),
				'tgl'	=> 	'',
				'LSTDOKTER' => $cb_doc,
				'REGPID' => $regpid,
				'PID' => $pid,
				'SID'=> MYSID,
				'VNAMA' => $rsname->fields['name_real'],
				'VTGLLHR'    => $dp->isodate2string($rsname->fields['date_birth'])." &nbsp;",
				'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
				)
			);
		$this->tpl=$tpl;
	}
	
	function sub_pengawasan_piton_drip_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		$data=array();
		$add_piton_drip = $this->get_var('add_pengawasan_piton_drip', array());
		if (count($add_piton_drip)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl = $this->get_var('tgl_pengawasan', array());
			$jam = $this->get_var('jam_pd', array());
			$tetesan = $this->get_var('tetesan', array());
			$tensi = $this->get_var('tensi', array());
			$nadi = $this->get_var('nadi', array());
			$his = $this->get_var('his', array());
			$djj = $this->get_var('djj', array());
			$ppv = $this->get_var('ppv', array());
			$ket = $this->get_var('ket', array());
			$ttd = $this->get_var('ttd', array());
			$sql ="delete FROM pengawasan_piton_drip WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_piton_drip as $row => $val) {
				$data['regpid'] = $regpid;
				$data['pid'] = $pid;
				$data['create_time'] = 'now()';
				$data['tgl'] = $tgl[$x];
				$data['jam'] = $jam[$x];
				$data['tetesan'] = $tetesan[$x];
				$data['tensi'] = $tensi[$x];
				$data['nadi'] = $nadi[$x];
				$data['his'] = $his[$x];
				$data['djj'] = $djj[$x];
				$data['ppv'] = $ppv[$x];
				$data['keterangan'] = $ket[$x];
				$data['ttd'] = $ttd[$x];
				

					$sql ="SELECT * FROM pengawasan_piton_drip WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $data);
					$ox = $base->dbQuery($sqli);
					$x++;
				
			}

		}
		die("<script language='javascript'>window.location.replace('?mod=dok_keperawatan&cmd=pengawasan_piton_drip&regpid=".$regpid."&pid=".$pid."&page=pengawasan_piton_drip&".MYSID."');</script>");
	}
	function sub_pengawasan_masa_nifas($base)/*{{{*/
	{
		$is_print = $this->get_var('print');
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_masa_nifas.html');
		else
			$tpl = $base->_get_tpl('dok_keperawatan_pengawasan_masa_nifas_print.html');
		//$tpl=$base->_get_tpl('dok_keperawatan_pengawasan_masa_nifas.html');
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$tpl->defineDynamicBlock('masanifas');
		$dp = new dateparse;
		
		$sqlmn = "SELECT * FROM pengawasan_masa_nifas  WHERE regpid=".$regpid." ";
		$rsmn = $base->dbQuery($sqlmn);
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		
		if ($rsmn->EOF) {
			$tpl->assign('masanifas', '');

		}
		$no = 0-1;
		while (!$rsmn->EOF) {
			$no++;
			$tpl->assignDynamic('masanifas', array(
				'NO'	=> $no,
				'VTGL' => date('d-m-Y', strtotime($rsmn->fields['tgl'])),
				'VJAM' => date ('H:i', strtotime($rsmn->fields['jam'])),
				'VKU' => $rsmn->fields['ku'],
				'VTENSI' => $rsmn->fields['tensi'],
				'VSUHU' => $rsmn->fields['suhu'],
				'VNADI' => $rsmn->fields['nadi'],
				'VRR' => $rsmn->fields['rr'],
				'VPAYUDARA' => $rsmn->fields['payudara'],
				'VTFU' => $rsmn->fields['tfu'],
				'VLOKHEA' => $rsmn->fields['lokhea'],
				'VPERINEUM' => $rsmn->fields['perineum'],
				'VEKSTREMITAS' => $rsmn->fields['ekstremitas'],
				'VELIMINASI' => $rsmn->fields['eliminasi'],
				'VMOBILISASI' => $rsmn->fields['mobilisasi'],
				'VKET' => $rsmn->fields['keterangan'],
				'VTTD' => $rsmn->fields['ttd'],
				
			));
		$tpl->parseConcatDynamic('masanifas');
		$rsmn->moveNext();
		}
			
		$tpl->assign(array(
				'jam'	=> 	date('H:i'),
				'tgl'	=> 	'',
				'LSTDOKTER' => $cb_doc,
				'REGPID' => $regpid,
				'PID' => $pid,
				'SID'=> MYSID,
				'VNAMA' => $rsname->fields['name_real'],
				'VTGLLHR'    => $dp->isodate2string($rsname->fields['date_birth'])." &nbsp;",
				'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
				)
			);
		$this->tpl=$tpl;
	}
	
	function sub_pengawasan_masa_nifas_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		
		$data=array();
		$add_masa_nifas = $this->get_var('add_pengawasan_masa_nifas', array());
		if (count($add_masa_nifas)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl = $this->get_var('tgl_pengawasan', array());
			$jam = $this->get_var('jam_mn', array());
			$ku = $this->get_var('ku', array());
			$tensi = $this->get_var('tensi', array());
			$suhu = $this->get_var('suhu', array());
			$nadi = $this->get_var('nadi', array());
			$rr = $this->get_var('rr', array());
			$payudara = $this->get_var('payudara', array());
			$tfu = $this->get_var('tfu', array());
			$lokhea = $this->get_var('lokhea', array());
			$perineum = $this->get_var('perineum', array());
			$ekstremitas = $this->get_var('ekstremitas', array());
			$eliminasi = $this->get_var('eliminasi', array());
			$mobilisasi = $this->get_var('mobilisasi', array());
			$ket = $this->get_var('ket', array());
			$ttd = $this->get_var('ttd', array());
			
			$sql ="delete FROM pengawasan_masa_nifas WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_masa_nifas as $row => $val) {
				$data['regpid'] = $regpid;
				$data['pid'] = $pid;
				$data['create_time'] = 'now()';
				$data['tgl'] = $tgl[$x];
				$data['jam'] = $jam[$x];
				$data['ku'] = $ku[$x];
				$data['tensi'] = $tensi[$x];
				$data['suhu'] = $suhu[$x];
				$data['nadi'] = $nadi[$x];
				$data['rr'] = $rr[$x];
				$data['payudara'] = $payudara[$x];
				$data['tfu'] = $tfu[$x];
				$data['lokhea'] = $lokhea[$x];
				$data['perineum'] = $perineum[$x];
				$data['ekstremitas'] = $ekstremitas[$x];
				$data['eliminasi'] = $eliminasi[$x];
				$data['mobilisasi'] = $mobilisasi[$x];
				$data['keterangan'] = $ket[$x];
				$data['ttd'] = $ttd[$x];

					$sql ="SELECT * FROM pengawasan_masa_nifas WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $data);
					$ox = $base->dbQuery($sqli);
					$x++;
				
			}

		}
		die("<script language='javascript'>window.location.replace('?mod=dok_keperawatan&cmd=pengawasan_masa_nifas&regpid=".$regpid."&pid=".$pid."&page=pengawasan_masa_nifas&".MYSID."');</script>");
	}
	
	function sub_laporan_persalinan_ibu($base)/*{{{*/
	{
		$is_print = $this->get_var('print');

		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dok_keperawatan_laporan_persalinan_ibu.html');
		else
			$tpl = $base->_get_tpl('dok_keperawatan_laporan_persalinan_ibu_print.html');
		//$tpl=$base->_get_tpl('dok_keperawatan_laporan_persalinan_ibu.html');
		$dp = new dateparse;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tpl->defineDynamicBlock('row');
		
		$sql_kb = "SELECT * FROM kamar_bersalin  WHERE regpid=" . $this->get_var('regpid') . " ";
			$rs_kb = $base->dbQuery($sql_kb);
			
			if ($rs_kb->EOF) {
				$tpl->assign('row', '');

			}
		
		$sql = "select * from laporan_persalinan_ibu where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		
		$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rsd = $base->dbquery($sqld);
		$cb_doc = $rsd->getMenu2('dokter', $rs->fields['create_by'],false,false,0,'class="textbox" '.$readonly.'');
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		if (!$rs->EOF)
		{
			$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a where a.pid = ".$rs->fields['create_by']." ";	
			$rsd = $base->dbquery($sqld);
			
		 $tpl->assign(array(
			'vmode'			=>'edit',
			'NAMA DOKTER' => $rsd->fields['nama'],
				)
			);
			
			$no = 0-1;
			while (!$rs_kb->EOF) {
				$no++;
				$tpl->assignDynamic('row', array(
					'NO'	=> $no,
					'VJAM KB' => date ('H:i',strtotime($rs_kb->fields['jam'])),
					'VTGL KB' => date('d-m-Y', strtotime($rs_kb->fields['tgl'])),
					'VNTS' => $rs_kb->fields['nts'],
					'VHIS' => $rs_kb->fields['his'],
					'VDJA' => $rs_kb->fields['dja'],
					'VPENGAMATAN' => $rs_kb->fields['pengamatan_proses_persalinan'],
				));
			$tpl->parseConcatDynamic('row');
			$rs_kb->moveNext();
			}
		}else{
			$tpl->assign(array(
			'vmode'			=>'add',
			'NAMA DOKTER' => '',
				)
			);
		}
		if($rs->fields['jam'] != ''){
			$jam = date ('H:i',strtotime($rs->fields['jam']));
		}
		else{
			$jam = date('H:i');
		}
		if($rs->fields['jam_kk'] != ''){
			$jam_kk = date ('H:i',strtotime($rs->fields['jam_kk']));
		}
		else{
			$jam_kk = date('H:i');
		}
		if($rs->fields['jam_lahir'] != ''){
			$jam_lhr = date ('H:i',strtotime($rs->fields['jam_lahir']));
		}
		else{
			$jam_lhr = date('H:i');
		}
		if($rs->fields['tgl'] != ''){
			$tgl = date ('d-m-Y',strtotime($rs->fields['tgl']));
		}
		else{
			$tgl = date('d-m-Y');
		}
		if($rs->fields['tgl_kk'] != ''){
			$tgl_kk = date ('d-m-Y',strtotime($rs->fields['tgl_kk']));
		}
		else{
			$tgl_kk = date('d-m-Y');
		}
		if($rs->fields['tgl_lhr'] != ''){
			$tgl_lhr = date ('d-m-Y',strtotime($rs->fields['tgl_lhr']));
		}
		else{
			$tgl_lhr = date('d-m-Y');
		}
		$tpl->assign(array(
				'VNAMA' => $rsname->fields['name_real'],
				'VTGLLHR'    => $dp->isodate2string($rsname->fields['date_birth'])." &nbsp;",
				'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
				'jam'	=> 	date('H:i'),
				'tgl'	=> 	'',
				'LSTDOKTER' => $cb_doc,
				'REGPID' => $regpid,
				'PID' => $pid,
				'VMASUKKB' => $rs->fields['masuk_kb'],
				'VTGL' => $tgl,
				'VJAM' => $jam,
				'VKEADAAN IBU' => $rs->fields['keadaan_ibu'],
				'VKEADAAN UMUM' => $rs->fields['keadaan_umum'],
				'VNADI' => $rs->fields['nadi'],
				'VTENSI' => $rs->fields['tensi'],
				'VSUHU' => $rs->fields['suhu'],
				'VHB' => $rs->fields['hb'],
				'VUTERUS' => $rs->fields['uterus'],
				'VPENDARAHAN' => $rs->fields['pendarahan'],
				'VKALA3' => $rs->fields['kala_3'],
				'VKALA4' => $rs->fields['kala_4'],
				'VPLACENTA' => $rs->fields['placenta'],
				'VIKHTIAR' => $rs->fields['ikhtiar_persalinan'],
				'VKK PECAH' => $rs->fields['kk_pecah'],
				'VTGL KK' => $tgl_kk,
				'VJAM KK' => $jam_kk,
				'VLAHIR' => $rs->fields['lahir'],
				'VTGL LHR' => $tgl_lhr,
				'VJAM LHR' => $jam_lhr,
				'VMACAM PERSALINAN' => $rs->fields['macam_persalinan'],
				'VINDIKASI' => $rs->fields['indikasi'],
				'VLAMA PERSALINAN' => $rs->fields['lama_persalinan'],
				'VLAIN LAIN' => $rs->fields['lain_lain'],
				'VKEADAAN SP' => $rs->fields['keadaan_umum_sp'],
				'VMAMAE' => $rs->fields['mamae'],
				'VUTERUS SP' => $rs->fields['uterus_sp'],
				'VVULVA' => $rs->fields['vulva'],
				'VLOCHEA' => $rs->fields['lochea'],
				'VDIAGNOSA' => $rs->fields['diagnosa'],
				'VTERAPI' => $rs->fields['terapi'],
				'VJAM KB' => '',
				'VTGL KB' => '',
				'VNTS' => '',
				'VHIS' => '',
				'VDJA' => '',
				'VPENGAMATAN' => '',
				)
			);
		$this->tpl=$tpl;
	}
	
	function sub_laporan_persalinan_ibu_act($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		//$base->db->debug=true;
		$data=array();
		$data['regpid']=$this->get_var('regpid');
		$data['pid']=$this->get_var('pid');
		$data['create_time']='now()';
		$data['masuk_kb']=$this->get_var('kamar_bersalin');
		$data['tgl']=$this->get_var('tgl');
		$data['jam']=$this->get_var('jam');
		$data['keadaan_ibu']=$this->get_var('keadaan_ibu');
		$data['keadaan_umum']=$this->get_var('keadaan_umum');
		$data['nadi']=$this->get_var('nadi');
		$data['tensi']=$this->get_var('tensi');
		$data['suhu']=$this->get_var('suhu');
		$data['hb']=$this->get_var('hb');
		$data['hb']=$this->get_var('hb');
		$data['uterus']=$this->get_var('uterus');
		$data['pendarahan']=$this->get_var('pendarahan');
		$data['kala_3']=$this->get_var('kala3');
		$data['kala_4']=$this->get_var('kala4');
		$data['placenta']=$this->get_var('placenta');
		$data['ikhtiar_persalinan']=$this->get_var('ikhtiar_persalinan');
		$data['kk_pecah']=$this->get_var('kk_pecah');
		$data['tgl_kk']=$this->get_var('tgl_kk');
		$data['jam_kk']=$this->get_var('jam_kk');
		$data['lahir']=$this->get_var('lahir');
		$data['tgl_lahir']=$this->get_var('tgl_lahir');
		$data['jam_lahir']=$this->get_var('jam_lahir');
		$data['macam_persalinan']=$this->get_var('macam_persalinan');
		$data['indikasi']=$this->get_var('indikasi');
		$data['lama_persalinan']=$this->get_var('lama_persalinan');
		$data['lain_lain']=$this->get_var('lain_lain');
		$data['keadaan_umum_sp']=$this->get_var('keadaan_umum_sp');
		$data['mamae']=$this->get_var('mamae');
		$data['uterus_sp']=$this->get_var('uterus_sp');
		$data['vulva']=$this->get_var('vulva');
		$data['lochea']=$this->get_var('lochea');
		$data['diagnosa']=$this->get_var('diagnosa');
		$data['terapi']=$this->get_var('terapi');
		$data['create_by']=$this->get_var('dokter');
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM laporan_persalinan_ibu WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM laporan_persalinan_ibu WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		echo $tgl = $this->get_var('tgl_bersalin', array());
		
		$kamar=array();
		$add_kamar = $this->get_var('add_kamar_bersalin', array());
		if (count($add_kamar)) {
			$x = 0;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$tgl = $this->get_var('tgl_bersalin', array());
			$jam = $this->get_var('jam_bersalin', array());
			$nts = $this->get_var('nts', array());
			$his = $this->get_var('his', array());
			$dja = $this->get_var('dja', array());
			$pengamatan = $this->get_var('proses_persalinan', array());
			$sql ="delete FROM kamar_bersalin WHERE regpid='$regpid' ";
			$rs = $base->dbQuery($sql);
			foreach ($add_kamar as $row => $val) {
				$kamar['pid'] = $pid;
				$kamar['create_time'] = 'now()';
				$kamar['tgl'] = $tgl[$x];
				$kamar['jam'] = $jam[$x];
				$kamar['nts'] = $nts[$x];
				$kamar['his'] = $his[$x];
				$kamar['dja'] = $dja[$x];
				$kamar['pengamatan_proses_persalinan'] = $pengamatan[$x];
				$kamar['regpid'] = $regpid;

					$sql ="SELECT * FROM kamar_bersalin WHERE 1=2";
					$rs = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSQL($rs, $kamar);
					$ox = $base->dbQuery($sqli);
					$x++;
				
			}

		}
		
		die("<script language='javascript'>window.location.replace('?mod=dok_keperawatan&cmd=laporan_persalinan_ibu&regpid=".$regpid."&pid=".$pid."&page=laporan1&".MYSID."');</script>");
	}
	
	function sub_laporan_persalinan_bayi($base)/*{{{*/
	{
		$is_print = $this->get_var('print');
		//$base->db->debug=true;
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dok_keperawatan_laporan_persalinan_bayi.html');
		else
			$tpl = $base->_get_tpl('dok_keperawatan_laporan_persalinan_bayi_print.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		//$tpl=$base->_get_tpl('dok_keperawatan_laporan_persalinan_bayi.html');
		$dp = new dateparse;
		
		$sql = "select * from laporan_persalinan_bayi where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
		$sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
		
		$jumlah1 = "select sum (denyut_jantung_1+pernafasan_1+tonus_otot_1+peka_1+warna_1) as jumlah1 from laporan_persalinan_bayi where regpid = ".$regpid."";
		$rsj1=$base->dbquery($jumlah1);
		$jumlah2 = "select sum (denyut_jantung_5+pernafasan_5+tonus_otot_5+peka_5+warna_5) as jumlah5 from laporan_persalinan_bayi where regpid =  ".$regpid."";
		$rsj2=$base->dbquery($jumlah2);
		$jumlah3 = "select sum (denyut_jantung_10+pernafasan_10+tonus_otot_10+peka_10+warna_10) as jumlah10 from laporan_persalinan_bayi where regpid =  ".$regpid."";
		$rsj3=$base->dbquery($jumlah3);
		//echo $rs->fields['create_by'];
		if (!$rs->EOF)
		{
			$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a where a.pid = ".$rs->fields['create_by']." ";	
			$rsd = $base->dbquery($sqld);
		 $tpl->assign(array(
				'vmode'			=>'edit',
				'NAMA DOKTER'   =>$rsd->fields['nama'],
				'JENKEL' => $rs->fields['jenkel'],
				'BB' => $rs->fields['berat_badan'],
				'LD' => $rs->fields['lingkar_dada'],
				'PB' => $rs->fields['panjang_badan'],
				'KELAINAN' => $rs->fields['kelainan'],
				'STATUS HIDUP' => $rs->fields['status_hidup'],
			
				)
			);
		}
		else{
			$sqk ="select a.childpid,a.panjang, a.berat, a.kel_fisik, a.lk_dada from mom_child a where mompid = ".$pid."";
			$rsk = $base->dbquery($sqk);
			if (!$rsk->EOF)
			{
				$sqn ="SELECT sex FROM person WHERE pid=".$rsk->fields['childpid']." ";
				$rsn = $base->dbquery($sqn);
				$sqr ="SELECT reg_status FROM regpatient WHERE pid=".$rsk->fields['childpid']." ";
				$rsr = $base->dbquery($sqr);
			}
			
			 $tpl->assign(array(
				'vmode'			=>'add',
				'NAMA DOKTER'   =>'',
				'JENKEL'	=> ($rsn->fields['sex']=='f') ? 'Perempuan':'Laki-laki',
				'BB' => $rsk->fields['berat'],
				'LD' => $rsk->fields['lk_dada'],
				'PB' => $rsk->fields['panjang'],
				'KELAINAN' => $rsk->fields['kel_fisik'],
				'STATUS HIDUP' => ($rsr->fields['reg_status']=='dead')?'Meninggal':'Hidup',
				)
			);
		}
		$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rsd = $base->dbquery($sqld);
		$cb_doc = $rsd->getMenu2('dokter', $rs->fields['create_by'],false,false,0,'class="textbox" '.$readonly.'');
		if ($rs->fields['jam_partum'] != '') {
			$vjam = date('H:i',strtotime($rs->fields['jam_partum']));
		}else{
			$vjam = date('H:i');
		}
		
		$tpl->assign(array(
				'jam'	=> 	$vjam,
				'tgl'	=> 	'',
				'LSTDOKTER' => $cb_doc,
				'REGPID' => $regpid,
				'PID' => $pid,
				'JUMLAH1' => $rsj1->fields['jumlah1'],
				'JUMLAH2' => $rsj2->fields['jumlah5'],
				'JUMLAH3' => $rsj3->fields['jumlah10'],
				'DENYUT1' => $rs->fields['denyut_jantung_1'],
				'DENYUT5' => $rs->fields['denyut_jantung_5'],
				'DENYUT10' => $rs->fields['denyut_jantung_10'],
				'PERNAFASAN1' => $rs->fields['pernafasan_1'],
				'PERNAFASAN5' => $rs->fields['pernafasan_5'],
				'PERNAFASAN10' => $rs->fields['pernafasan_10'],
				'TONUS1' => $rs->fields['tonus_otot_1'],
				'TONUS5' => $rs->fields['tonus_otot_5'],
				'TONUS10' => $rs->fields['tonus_otot_10'],
				'PEKA1' => $rs->fields['peka_1'],
				'PEKA5' => $rs->fields['peka_5'],
				'PEKA10' => $rs->fields['peka_10'],
				'WARNA1' => $rs->fields['warna_1'],
				'WARNA5' => $rs->fields['warna_5'],
				'WARNA10' => $rs->fields['warna_10'],
				'O2_1' => $rs->fields['o2_1'],
				'O2_2' => $rs->fields['o2_2'],
				'POMPA1' => $rs->fields['pompa_1'],
				'POMPA2' => $rs->fields['pompa_2'],
				'INTUBATI1' => $rs->fields['intubati_1'],
				'INTUBATI2' => $rs->fields['intubati_2'],
				'JELAK' => $rs->fields['jelak'],
				'JAM' => $rs->fields['jam_partum'],
				'SEBAB MATI' => $rs->fields['sebab_mati'],
				'KEADAAN' => $rs->fields['keadaan_umum'],
				'BB SP' => $rs->fields['berat_badan_sp'],
				'PB SP' => $rs->fields['panjang_badan_sp'],
				'KELAINAN SP' => $rs->fields['kelainan_sp'],
				'KEMAMPUAN MINUM' => $rs->fields['kemampuan_minum'],
				'DIAGNOSA' => $rs->fields['diagnosa'],
				'TERAPI' => $rs->fields['terapi'],
				'VNAMA' => $rsname->fields['name_real'],
				'VTGLLHR'    => $dp->isodate2string($rsname->fields['date_birth'])." &nbsp;",
				'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),
				)
			);
		$this->tpl=$tpl;
	}
	
	function sub_laporan_persalinan_bayi_act($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		//$base->db->debug=true;
		$data=array();
		$data['regpid']=$this->get_var('regpid');
		$data['pid']=$this->get_var('pid');
		$data['create_time']='now()';
		$data['denyut_jantung_1']=$this->get_var('denyut_jantung1');
		$data['denyut_jantung_5']=$this->get_var('denyut_jantung5');
		$data['denyut_jantung_10']=$this->get_var('denyut_jantung10');
		$data['pernafasan_1']=$this->get_var('pernafasan_1');
		$data['pernafasan_5']=$this->get_var('pernafasan_5');
		$data['pernafasan_10']=$this->get_var('pernafasan_10');
		$data['tonus_otot_1']=$this->get_var('tonus_otot_1');
		$data['tonus_otot_5']=$this->get_var('tonus_otot_5');
		$data['tonus_otot_10']=$this->get_var('tonus_otot_10');
		$data['peka_1']=$this->get_var('pl_1');
		$data['peka_5']=$this->get_var('pl_5');
		$data['peka_10']=$this->get_var('pl_10');
		$data['warna_1']=$this->get_var('warna_1');
		$data['warna_5']=$this->get_var('warna_5');
		$data['warna_10']=$this->get_var('warna_10');
		$data['o2_1']=$this->get_var('o2_1');
		$data['o2_2']=$this->get_var('o2_2');
		$data['pompa_1']=$this->get_var('pompa_1');
		$data['pompa_2']=$this->get_var('pompa_2');
		$data['intubati_1']=$this->get_var('intubati_1');
		$data['intubati_2']=$this->get_var('intubati_2');
		$data['jenkel']=$this->get_var('jenkel');
		$data['berat_badan']=$this->get_var('berat_badan');
		$data['lingkar_dada']=$this->get_var('lingkar_dada');
		$data['panjang_badan']=$this->get_var('panjang_badan');
		$data['kelainan']=$this->get_var('kelainan_kongental');
		$data['status_hidup']=$this->get_var('status_hidup');
		$data['jelak']=$this->get_var('jelak');
		$data['jam_partum']=$this->get_var('post_partum');
		$data['sebab_mati']=$this->get_var('sebab_mati');
		$data['keadaan_umum']=$this->get_var('keadaan_umum');
		$data['berat_badan_sp']=$this->get_var('berat_badan_sp');
		$data['panjang_badan_sp']=$this->get_var('panjang_badan_sp');
		$data['kelainan_sp']=$this->get_var('kelainan_sp');
		$data['kemampuan_minum']=$this->get_var('kemampuan_minum');
		$data['diagnosa']=$this->get_var('diagnosa');
		$data['terapi']=$this->get_var('terapi');
		$data['create_by']=$this->get_var('dokter');
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM laporan_persalinan_bayi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM laporan_persalinan_bayi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		
		
		die("<script language='javascript'>window.location.replace('?mod=dok_keperawatan&cmd=laporan_persalinan_bayi&regpid=".$regpid."&pid=".$pid."&page=laporan2&".MYSID."');</script>");
	}
	
	
	
  	function sub_pra_operasi1($base)/*{{{*/
	{
			$tpl=$base->_get_tpl('dok_keperawatan_pra1.html');
			$regpid = @intval($this->get_var('regpid'));
			$var_be = intval($this->get_var('var_be'));
			$pid		=	intval($this->get_var('pid'));
			

			//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
			$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
			$rs = $base->dbQuery($sql);

			//jika flag masih kosong maka langsung di set mode nya menjadi 1
			if ( $rs->fields['a_flag'] == '1' )
				$edit_mode	=	$this->get_var('edit_mode',0);
			else
				$edit_mode	=	1;
	
			//ambil nilai dkid-nya (jika ada)
			$dkid = $rs->fields['dkid'];

			$tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'pra_operasi1');

			
			//ubah kata-kata sesuai bahasanya
			$tpl->assign(array(
				'VREGPID'	=> 	$regpid,			
				'VPID'	=> 	$pid,			
				'Dokumen Keperawatan PRA OPERASI (diisi oleh Perawat Ruangan)'=>$base->getLang('Dokumen Keperawatan PRA OPERASI (diisi oleh Perawat Ruangan)'),
				'Tanda-tanda Vital Jam'		=>	$base->getLang('Tanda-tanda Vital Jam'),
				'Nadi'=>$base->getLang('Nadi'),
				'Tek. Darah'=>$base->getLang('Tek. Darah'),
				'Suhu'=>$base->getLang('Suhu'),
				'RR'=>$base->getLang('RR'),
				'Riwayat Penyakit'=>$base->getLang('Riwayat Penyakit'),
				'Jantung'=>$base->getLang('Jantung'),
				'DM'=>$base->getLang('DM'),
				'Hipertensi'=>$base->getLang('Hipertensi'),
				'Lainnya'=>$base->getLang('Lainnya'),
				'Pengobatan Sekarang'=>$base->getLang('Pengobatan Sekarang'),
				'Riwayat Operasi'=>$base->getLang('Riwayat Operasi'),
				'Ya'=>$base->getLang('Ya'),
				'Tidak'=>$base->getLang('Tidak'),
				'Tindakan'=>$base->getLang('Tindakan'),
				'RS'=>$base->getLang('RS'),
				'Tahun'=>$base->getLang('Tahun'),
				'Pemeriksaaan Lab'=>$base->getLang('Pemeriksaaan Lab'),
				'Hasil Radiologi'=>$base->getLang('Hasil Radiologi'),
				'Ya, dengan jumlah'=>$base->getLang('Ya, dengan jumlah'),
				'lembar'=>$base->getLang('lembar'),
				'Persiapan ICU'=>$base->getLang('Persiapan ICU'),
				'SID' => MYSID,
				'REGPID' => $regpid,
				'Simpan'=>$base->getLang('Simpan'),
				'Tutup'=>$base->getLang('Tutup'),
				'v_cmd_to'=>$this->get_var('cmd'),
				
			));
			
	  	$data = array(
					'V_A_VITAL_JAM'			=> 		$this->get_var('a_vital_jam', $rs->fields['a_vital_jam']),
					'V_A_NADI'					=> 		$this->get_var('a_nadi', $rs->fields['a_nadi']),
					'V_A_TEK_DARAH'			=> 		$this->get_var('a_tek_darah', $rs->fields['a_tek_darah']),
					'V_A_SUHU'					=> 		$this->get_var('a_suhu', $rs->fields['a_suhu']),
					'V_A_RR'						=> 		$this->get_var('a_rr', $rs->fields['a_rr']),
					'V_A_PENGOBATAN1'				=>$this->get_var('a_pengobatan1', $rs->fields['a_pengobatan1']),
					'V_A_PENGOBATAN1_DOSIS'	=>$this->get_var('a_pengobatan1_dosis', $rs->fields['a_pengobatan1_dosis']),
					'V_A_PENGOBATAN2'				=>$this->get_var('a_pengobatan2', $rs->fields['a_pengobatan2']),
					'V_A_PENGOBATAN2_DOSIS'	=>$this->get_var('a_pengobatan2_dosis', $rs->fields['a_pengobatan2_dosis']),
					'V_A_PENGOBATAN3'				=>$this->get_var('a_pengobatan3', $rs->fields['a_pengobatan3']),
					'V_A_PENGOBATAN3_DOSIS'	=>$this->get_var('a_pengobatan3_dosis', $rs->fields['a_pengobatan3_dosis']),
					'V_A_PENGOBATAN3_DOSIS'	=>$this->get_var('a_pengobatan3_dosis', $rs->fields['a_pengobatan3_dosis']),
					'V_A_PEMERIKSAAN_LAB'		=>$this->get_var('a_pemeriksaan_lab', $rs->fields['a_pemeriksaan_lab']),
					'V_A_RIWAYAT_OPERASI_TINDAKAN'		=> 		$this->get_var('a_riwayat_operasi_tindakan', $rs->fields['a_riwayat_operasi_tindakan']),
					'V_A_RIWAYAT_OPERASI_RS'					=> 		$this->get_var('a_riwayat_operasi_rs', $rs->fields['a_riwayat_operasi_rs']),
					'V_A_RIWAYAT_OPERASI_TAHUN'				=> 		$this->get_var('a_riwayat_operasi_tahun', $rs->fields['a_riwayat_operasi_tahun']),
					'V_A_HASIL_RADIOLOGI'						=> 		$this->get_var('a_hasil_radiologi', $rs->fields['a_hasil_radiologi']),
					'V_A_HASIL_RADIOLOGI_KET'						=> 		$this->get_var('a_hasil_radiologi_ket', $rs->fields['a_hasil_radiologi_ket']),
					'v_a_riwayat_penyakit_lain'						=> 		$this->get_var('a_riwayat_penyakit_lain', $rs->fields['a_riwayat_penyakit_lain']),

					//untuk check box riwayat penyakit
					'che_a_riwayat_penyakit1'		=> substr($rs->fields['a_riwayat_penyakit'],0,1) == 1 ? "checked" : '',
					'che_a_riwayat_penyakit2'		=> substr($rs->fields['a_riwayat_penyakit'],1,1) == 1 ? "checked" : '',
					'che_a_riwayat_penyakit3'		=> substr($rs->fields['a_riwayat_penyakit'],2,1) == 1 ? "checked" : '',
					'che_a_riwayat_penyakit4'		=> substr($rs->fields['a_riwayat_penyakit'],3,1) == 1 ? "checked" : '',
					'dis_a_riwayat_penyakit'		=> substr($rs->fields['a_riwayat_penyakit'],3,1) == 1 ? "": "disabled='disabled'" ,
			
					//untuk radiobutton riwayat operasi
					'rad_a_riwayat_operasi1'		=> $rs->fields['a_riwayat_operasi'] == 1 ? "checked" : '',
					'rad_a_riwayat_operasi0'		=> $rs->fields['a_riwayat_operasi'] <> 1 ? "checked" : '',
					'dis_a_riwayat_operasi'			=> $rs->fields['a_riwayat_operasi'] == 1 ? "": "disabled='disabled'" ,

					//untuk radiobutton riwayat operasi
					'rad_a_hasil_radiologi1'		=> $rs->fields['a_hasil_radiologi'] == 1 ? "checked" : '',
					'rad_a_hasil_radiologi0'		=> $rs->fields['a_hasil_radiologi'] <> 1 ? "checked" : '',
					'dis_a_hasil_radiologi_ket'			=> $rs->fields['a_hasil_radiologi'] == 1 ? "": "disabled='disabled'" ,

					//untuk radiobutton riwayat operasi
					'rad_a_persiapan_hcu1'		=> $rs->fields['a_persiapan_hcu'] == 1 ? "checked" : '',
					'rad_a_persiapan_hcu0'		=> $rs->fields['a_persiapan_hcu'] <> 1 ? "checked" : '',

					'V_A_RR'						=> 		$this->get_var('a_rr', $rs->fields['a_rr']),
					'V_A_RR'						=> 		$this->get_var('a_rr', $rs->fields['a_rr']),
					
			//		'V_A_VITAL_JAM'		=> 		$rs->fields[''] <> '' ? $rs->fields[''] : '',
			);
	
    $tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/
	

		function sub_pra_operasi2($base)/*{{{*/
		{
			$tpl=$base->_get_tpl('dok_keperawatan_pra2.html');
			$regpid = @intval($this->get_var('regpid'));
			$var_be = intval($this->get_var('var_be'));
			$pid		=	intval($this->get_var('pid'));
			
			//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
			$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
			$rs = $base->dbQuery($sql);

			//jika flag masih kosong maka langsung di set mode nya menjadi 1
			if ( $rs->fields['b_flag'] == '1' )
				$edit_mode	=	$this->get_var('edit_mode',0);
			else
				$edit_mode	=	1;
				
			//ambil nilai dkid-nya (jika ada)
			$dkid = $rs->fields['dkid'];
			$tpl = $this->check_mode($dkid , $tpl, $edit_mode,'pra_operasi2');
			
			$sqp = "SELECT nama,pid FROM list_perawat order by nama";
			$rp1 = $base->dbQuery($sqp);
			$rp2 = $base->dbQuery($sqp);
			
            ($edit_mode==0)? $cb_mode='disabled' : '';
			$p_ruangan = $rp1->getMenu2('pra_perawat_ruangan', $rs->fields['pra_perawat_ruangan'], true, false, 0, 'class="textbox"'.$cb_mode);
			$p_kmr_operasi = $rp2->getMenu2('pra_perawat_kamar_operasi', $rs->fields['pra_perawat_kamar_operasi'], true, false, 0, 'class="textbox"'.$cb_mode);

			//ubah kata-kata sesuai bahasanya
			$tpl->assign(array(
				'VREGPID'	=> 	$regpid,			
				'VPID'	=> 	$pid,			
				'Dokumen Keperawatan PRA OPERASI (diisi oleh Perawat Ruangan dan OK)'=>	$base->getLang('Dokumen Keperawatan PRA OPERASI (diisi oleh Perawat Ruangan dan OK)'),
				'Pasien tiba di kamar operasi jam'=>$base->getLang('Pasien tiba di kamar operasi jam'),
				'Tanda-tanda Vital saat diterima dikamar operasi'=>$base->getLang('Tanda-tanda Vital saat diterima dikamar operasi'),
				'Nadi'=>$base->getLang('Nadi'),
				'Tek. Darah'=>$base->getLang('Tek. Darah'),
				'Suhu'=>$base->getLang('Suhu'),
				'RR'=>$base->getLang('RR'),
				'Keadaan Umum'=>$base->getLang('Keadaan Umum'),
				'Ruangan'=>$base->getLang('Ruangan'),
				'Ok'=>$base->getLang('Ok'),
				'Keterangan'=>$base->getLang('Keterangan'),
				'Memerlukan Identitas Pasien'=>$base->getLang('Memerlukan Identitas Pasien'),
				'Alergi'=>$base->getLang('Alergi'),
				'Memeriksa Gelang Nama'=>$base->getLang('Memeriksa Gelang Nama'),
				'Menandatangani SIO'=>$base->getLang('Menandatangani SIO'),
				'Memberikan premedikanl'=>$base->getLang('Memberikan premedikanl'),
				'Makan mimum terakhir'=>$base->getLang('Makan mimum terakhir'),
				'Prostease dilepas (gigi palsu, kontak lens, Pace Jantung)'=>$base->getLang('Prostease dilepas (gigi palsu, kontak lens, Pace Jantung)'),
				'Penjempit rambut, cat kuku, perhiasan'=>$base->getLang('Penjempit rambut, cat kuku, perhiasan'),
				'Status Pasien disertakan'=>$base->getLang('Status Pasien disertakan'),
				'X-Ray / Scan disertakan'=>$base->getLang('X-Ray / Scan disertakan'),
				'Persiapan Kulit / cukur'=>$base->getLang('Persiapan Kulit / cukur'),
				'Pengosongan kanduing kemih'=>$base->getLang('Pengosongan kanduing kemih'),
				'Memastikan persediaan darah'=>$base->getLang('Memastikan persediaan darah'),
				'Alat bantu dan perhiasan disimpan oleh'=>$base->getLang('Alat bantu dan perhiasan disimpan oleh'),
				'Pendidikan Kesehatan (napas dalam , batuk, latihan miring)'=>$base->getLang('Pendidikan Kesehatan (napas dalam , batuk, latihan miring)'),
				'SID' => MYSID,
				'REGPID' => $regpid,
				'Simpan'=>$base->getLang('Simpan'),
				'Tutup'=>$base->getLang('Tutup'),
				'v_cmd_to'=>$this->get_var('cmd'),
				'VPerawat_Ruangan' => $p_ruangan,
				'VPerawat_kamar_operasi' => $p_kmr_operasi,
			));
			
	
	  	$data = array(
				'v_b_tiba_jam'						=> 		$this->get_var('b_tiba_jam', $rs->fields['b_tiba_jam']),
				'v_b_tek_darah'						=> 		$this->get_var('b_tek_darah', $rs->fields['b_tek_darah']),
				'v_b_nadi'								=> 		$this->get_var('b_nadi', $rs->fields['b_nadi']),
				'v_b_suhu'								=> 		$this->get_var('b_suhu', $rs->fields['b_suhu']),
				'v_b_tiba_jam'						=> 		$this->get_var('b_tiba_jam', $rs->fields['b_tiba_jam']),
				'v_b_rr'									=> 		$this->get_var('b_rr', $rs->fields['b_rr']),
				'v_b_keadaan_e'						=> 		$this->get_var('b_keadaan_e', $rs->fields['b_keadaan_e']),
				'v_b_keadaan_v'						=> 		$this->get_var('b_keadaan_v', $rs->fields['b_keadaan_v']),
				'v_b_keadaan_m'						=> 		$this->get_var('b_keadaan_m', $rs->fields['b_keadaan_m']),
				'v_b_id_pasien_r'					=> 		$this->get_var('b_id_pasien_r', $rs->fields['b_id_pasien_r']),
				'v_b_id_pasien_ok'				=> 		$this->get_var('b_id_pasien_ok', $rs->fields['b_id_pasien_ok']),
				'v_b_alergi_r'						=> 		$this->get_var('b_alergi_r', $rs->fields['b_alergi_r']),
				'v_b_alergi_ok'						=> 		$this->get_var('b_tiba_jam', $rs->fields['b_alergi_ok']),
				'v_b_gelang_nama_r'				=> 		$this->get_var('b_gelang_nama_r', $rs->fields['b_gelang_nama_r']),
				'v_b_gelang_nama_ok'			=> 		$this->get_var('b_gelang_nama_ok', $rs->fields['b_gelang_nama_ok']),
				'v_b_ttd_sio_r'						=> 		$this->get_var('b_ttd_sio_r', $rs->fields['b_ttd_sio_r']),
				'v_b_ttd_sio_ok'					=> 		$this->get_var('b_ttd_sio_ok', $rs->fields['b_ttd_sio_ok']),
				'v_b_beri_premedikan_r'		=> 		$this->get_var('b_beri_premedikan_r', $rs->fields['b_beri_premedikan_r']),
				'v_b_beri_premedikan_ok'	=> 		$this->get_var('b_beri_premedikan_ok', $rs->fields['b_beri_premedikan_ok']),
				'v_b_makan_minum_r'				=> 		$this->get_var('b_makan_minum_r', $rs->fields['b_makan_minum_r']),
				'v_b_makan_minum_ok'			=> 		$this->get_var('b_makan_minum_ok', $rs->fields['b_makan_minum_ok']),
				'v_b_prostease_r'					=> 		$this->get_var('b_prostease_r', $rs->fields['b_prostease_r']),
				'v_b_prostease_ok'				=> 		$this->get_var('b_prostease_ok', $rs->fields['b_prostease_ok']),
				'v_b_penjepit_r'					=> 		$this->get_var('b_penjepit_r', $rs->fields['b_penjepit_r']),
				'v_b_penjepit_ok'					=> 		$this->get_var('b_penjepit_ok', $rs->fields['b_penjepit_ok']),
				'v_b_status_pasien_r'			=> 		$this->get_var('b_status_pasien_r', $rs->fields['b_status_pasien_r']),
				'v_b_status_pasien_ok'		=> 		$this->get_var('b_status_pasien_ok', $rs->fields['b_status_pasien_ok']),
				'v_b_xray_r'							=> 		$this->get_var('b_xray_r', $rs->fields['b_xray_r']),
				'v_b_xray_ok'							=> 		$this->get_var('b_xray_ok', $rs->fields['b_xray_ok']),
				'v_b_persiapan_kulit_r'		=> 		$this->get_var('b_persiapan_kulit_r', $rs->fields['b_persiapan_kulit_r']),
				'v_b_persiapan_kulit_ok'	=> 		$this->get_var('b_persiapan_kulit_ok', $rs->fields['b_persiapan_kulit_ok']),
				'v_b_kandung_kemih_r'			=> 		$this->get_var('b_kandung_kemih_r', $rs->fields['b_kandung_kemih_r']),
				'v_b_kandung_kemih_ok'		=> 		$this->get_var('b_kandung_kemih_ok', $rs->fields['b_kandung_kemih_ok']),
				'v_b_persediaan_darah_r'	=> 		$this->get_var('b_persediaan_darah_r', $rs->fields['b_persediaan_darah_r']),
				'v_b_persediaan_darah_ok'	=> 		$this->get_var('b_persediaan_darah_ok', $rs->fields['b_persediaan_darah_ok']),
				'v_b_penyimpan_alat'			=> 		$this->get_var('b_penyimpan_alat', $rs->fields['b_penyimpan_alat']),
				'v_b_pend_kes_r'					=> 		$this->get_var('b_pend_kes_r', $rs->fields['b_pend_kes_r']),
				'v_b_pend_kes_ok'					=> 		$this->get_var('b_pend_kes_ok', $rs->fields['b_pend_kes_ok']),
				'v_b_pend_kes_ok'					=> 		$this->get_var('b_pend_kes_ok', $rs->fields['b_pend_kes_ok']),
				'v_b_jawaban_eval_ttd1'		=> 		$this->get_var('b_jawaban_eval_ttd1', $rs->fields['b_jawaban_eval_ttd1']),
				'v_b_jawaban_eval_ttd2'		=> 		$this->get_var('b_jawaban_eval_ttd2', $rs->fields['b_jawaban_eval_ttd2']),
				'v_b_jawaban_eval_td'			=> 		$this->get_var('b_jawaban_eval_td', $rs->fields['b_jawaban_eval_td']),
				'v_b_jawaban_eval_n'			=> 		$this->get_var('b_jawaban_eval_n', $rs->fields['b_jawaban_eval_n']),
				'v_b_jawaban_eval_rr'			=> 		$this->get_var('b_jawaban_eval_rr', $rs->fields['b_jawaban_eval_rr']),
					

				//untuk checkbox b_id_pasien
				'che_b_id_pasien1'				=> substr($rs->fields['b_id_pasien'],0,1) == 1 ? "checked" : '',
				'che_b_id_pasien2'				=> substr($rs->fields['b_id_pasien'],1,1) == 1 ? "checked" : '',
				'dis_b_id_pasien_r'				=> substr($rs->fields['b_id_pasien'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_id_pasien_ok'			=> substr($rs->fields['b_id_pasien'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_alergi
				'che_b_alergi1'				=> substr($rs->fields['b_alergi'],0,1) == 1 ? "checked" : '',
				'che_b_alergi2'				=> substr($rs->fields['b_alergi'],1,1) == 1 ? "checked" : '',
				'dis_b_alergi_r'			=> substr($rs->fields['b_alergi'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_alergi_ok'			=> substr($rs->fields['b_alergi'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_gelang_nama
				'che_b_gelang_nama1'			=> substr($rs->fields['b_gelang_nama'],0,1) == 1 ? "checked" : '',
				'che_b_gelang_nama2'			=> substr($rs->fields['b_gelang_nama'],1,1) == 1 ? "checked" : '',
				'dis_b_gelang_nama_r'			=> substr($rs->fields['b_gelang_nama'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_gelang_nama_ok'		=> substr($rs->fields['b_gelang_nama'],1,1) == 1 ? "": "disabled='disabled'" ,
	
	
				//untuk checkbox b_ttd_sio
				'che_b_ttd_sio1'			=> substr($rs->fields['b_ttd_sio'],0,1) == 1 ? "checked" : '',
				'che_b_ttd_sio2'			=> substr($rs->fields['b_ttd_sio'],1,1) == 1 ? "checked" : '',
				'dis_b_ttd_sio_r'			=> substr($rs->fields['b_ttd_sio'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_ttd_sio_ok'		=> substr($rs->fields['b_ttd_sio'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_beri_premedikan
				'che_b_beri_premedikan1'			=> substr($rs->fields['b_beri_premedikan'],0,1) == 1 ? "checked" : '',
				'che_b_beri_premedikan2'			=> substr($rs->fields['b_beri_premedikan'],1,1) == 1 ? "checked" : '',
				'dis_b_beri_premedikan_r'			=> substr($rs->fields['b_beri_premedikan'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_beri_premedikan_ok'		=> substr($rs->fields['b_beri_premedikan'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_makan_minum
				'che_b_makan_minum1'				=> substr($rs->fields['b_makan_minum'],0,1) == 1 ? "checked" : '',
				'che_b_makan_minum2'				=> substr($rs->fields['b_makan_minum'],1,1) == 1 ? "checked" : '',
				'dis_b_makan_minum_r'				=> substr($rs->fields['b_makan_minum'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_makan_minum_ok'			=> substr($rs->fields['b_makan_minum'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_prostease
				'che_b_prostease1'				=> substr($rs->fields['b_prostease'],0,1) == 1 ? "checked" : '',
				'che_b_prostease2'				=> substr($rs->fields['b_prostease'],1,1) == 1 ? "checked" : '',
				'dis_b_prostease_r'			=> substr($rs->fields['b_prostease'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_prostease_ok'			=> substr($rs->fields['b_prostease'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_penjepit
				'che_b_penjepit1'				=> substr($rs->fields['b_penjepit'],0,1) == 1 ? "checked" : '',
				'che_b_penjepit2'				=> substr($rs->fields['b_penjepit'],1,1) == 1 ? "checked" : '',
				'dis_b_penjepit_r'			=> substr($rs->fields['b_penjepit'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_penjepit_ok'			=> substr($rs->fields['b_penjepit'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_status_pasien
				'che_b_status_pasien1'				=> substr($rs->fields['b_status_pasien'],0,1) == 1 ? "checked" : '',
				'che_b_status_pasien2'				=> substr($rs->fields['b_status_pasien'],1,1) == 1 ? "checked" : '',
				'dis_b_status_pasien_r'			=> substr($rs->fields['b_status_pasien'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_status_pasien_ok'			=> substr($rs->fields['b_status_pasien'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_xray
				'che_b_xray1'				=> substr($rs->fields['b_xray'],0,1) == 1 ? "checked" : '',
				'che_b_xray2'				=> substr($rs->fields['b_xray'],1,1) == 1 ? "checked" : '',
				'dis_b_xray_r'			=> substr($rs->fields['b_xray'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_xray_ok'			=> substr($rs->fields['b_xray'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_persiapan_kulit
				'che_b_persiapan_kulit1'				=> substr($rs->fields['b_persiapan_kulit'],0,1) == 1 ? "checked" : '',
				'che_b_persiapan_kulit2'				=> substr($rs->fields['b_persiapan_kulit'],1,1) == 1 ? "checked" : '',
				'dis_b_persiapan_kulit_r'			=> substr($rs->fields['b_persiapan_kulit'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_persiapan_kulit_ok'			=> substr($rs->fields['b_persiapan_kulit'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_kandung_kemih
				'che_b_kandung_kemih1'				=> substr($rs->fields['b_kandung_kemih'],0,1) == 1 ? "checked" : '',
				'che_b_kandung_kemih2'				=> substr($rs->fields['b_kandung_kemih'],1,1) == 1 ? "checked" : '',
				'dis_b_kandung_kemih_r'			=> substr($rs->fields['b_kandung_kemih'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_kandung_kemih_ok'			=> substr($rs->fields['b_kandung_kemih'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_persediaan_darah
				'che_b_persediaan_darah1'				=> substr($rs->fields['b_persediaan_darah'],0,1) == 1 ? "checked" : '',
				'che_b_persediaan_darah2'				=> substr($rs->fields['b_persediaan_darah'],1,1) == 1 ? "checked" : '',
				'dis_b_persediaan_darah_r'			=> substr($rs->fields['b_persediaan_darah'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_persediaan_darah_ok'			=> substr($rs->fields['b_persediaan_darah'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_pend_kes
				'che_b_pend_kes1'				=> substr($rs->fields['b_pend_kes'],0,1) == 1 ? "checked" : '',
				'che_b_pend_kes2'				=> substr($rs->fields['b_pend_kes'],1,1) == 1 ? "checked" : '',
				'dis_b_pend_kes_r'			=> substr($rs->fields['b_pend_kes'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_pend_kes_ok'			=> substr($rs->fields['b_pend_kes'],1,1) == 1 ? "": "disabled='disabled'" ,

				//untuk checkbox b_jawaban
				'che_b_jawaban1'				=> substr($rs->fields['b_jawaban'],0,1) == 1 ? "checked" : '',
				'che_b_jawaban2'				=> substr($rs->fields['b_jawaban'],1,1) == 1 ? "checked" : '',
				'che_b_jawaban3'				=> substr($rs->fields['b_jawaban'],2,1) == 1 ? "checked" : '',
				'che_b_jawaban4'				=> substr($rs->fields['b_jawaban'],3,1) == 1 ? "checked" : '',
				'che_b_jawaban5'				=> substr($rs->fields['b_jawaban'],4,1) == 1 ? "checked" : '',
				'che_b_jawaban6'				=> substr($rs->fields['b_jawaban'],5,1) == 1 ? "checked" : '',
				'che_b_jawaban7'				=> substr($rs->fields['b_jawaban'],6,1) == 1 ? "checked" : '',
				'che_b_jawaban8'				=> substr($rs->fields['b_jawaban'],7,1) == 1 ? "checked" : '',

				//untuk checkbox b_jawaban_intervensi
				'che_b_jawaban_intervensi1'				=> substr($rs->fields['b_jawaban_intervensi'],0,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi2'				=> substr($rs->fields['b_jawaban_intervensi'],1,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi3'				=> substr($rs->fields['b_jawaban_intervensi'],2,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi4'				=> substr($rs->fields['b_jawaban_intervensi'],3,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi5'				=> substr($rs->fields['b_jawaban_intervensi'],4,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi6'				=> substr($rs->fields['b_jawaban_intervensi'],5,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi7'				=> substr($rs->fields['b_jawaban_intervensi'],6,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi8'				=> substr($rs->fields['b_jawaban_intervensi'],7,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi9'				=> substr($rs->fields['b_jawaban_intervensi'],8,1) == 1 ? "checked" : '',
				'che_b_jawaban_intervensi10'			=> substr($rs->fields['b_jawaban_intervensi'],9,1) == 1 ? "checked" : '',

				//untuk checkbox b_jawaban_eval
				'che_b_jawaban_eval1'				=> substr($rs->fields['b_jawaban_eval'],0,1) == 1 ? "checked" : '',
				'che_b_jawaban_eval2'				=> substr($rs->fields['b_jawaban_eval'],1,1) == 1 ? "checked" : '',
				'che_b_jawaban_eval3'				=> substr($rs->fields['b_jawaban_eval'],2,1) == 1 ? "checked" : '',
				'che_b_jawaban_eval4'				=> substr($rs->fields['b_jawaban_eval'],3,1) == 1 ? "checked" : '',
				'che_b_jawaban_eval5'				=> substr($rs->fields['b_jawaban_eval'],4,1) == 1 ? "checked" : '',
	
				'dis_b_jawaban_eval_td'			=> substr($rs->fields['b_jawaban_eval'],2,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_jawaban_eval_n'			=> substr($rs->fields['b_jawaban_eval'],2,1) == 1 ? "": "disabled='disabled'" ,
				'dis_b_jawaban_eval_rr'			=> substr($rs->fields['b_jawaban_eval'],2,1) == 1 ? "": "disabled='disabled'" ,


				//untuk checkbox b_a
				'che_1'				=> substr($rs->fields['b_alergi'],0,1) == 1 ? "checked" : '',
				'che_2'				=> substr($rs->fields['b_alergi'],1,1) == 1 ? "checked" : '',
				'dis__r'			=> substr($rs->fields['b_alergi'],0,1) == 1 ? "": "disabled='disabled'" ,
				'dis__ok'			=> substr($rs->fields['b_alergi'],1,1) == 1 ? "": "disabled='disabled'" ,

			//		'V_A_VITAL_JAM'		=> 		$rs->fields[''] <> '' ? $rs->fields[''] : '',
			);
	
			$tpl->assign($data);
			
			$this->tpl=$tpl;  
		
		}/*}}}*/


  function sub_intra_operasi($base)/*{{{*/
	{
			$tpl=$base->_get_tpl('dok_keperawatan_intra.html');
			$regpid = @intval($this->get_var('regpid'));
			$var_be = intval($this->get_var('var_be'));
			$pid		=	intval($this->get_var('pid'));

			//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
			$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
			$rs = $base->dbQuery($sql);
			
			//jika flag masih kosong maka langsung di set mode nya menjadi 1
			if ( $rs->fields['c_flag'] == '1' )
				$edit_mode	=	$this->get_var('edit_mode',0);
			else
				$edit_mode	=	1;
	
			//ambil nilai dkid-nya (jika ada)
			$dkid = $rs->fields['dkid'];
				
			$tpl = $this->check_mode($dkid , $tpl, $edit_mode,'intra_operasi');
			
			$sqp = "SELECT nama,pid FROM list_perawat order by nama";
			$rp1 = $base->dbQuery($sqp);
			$rp2 = $base->dbQuery($sqp);
			
			$p_instrumen = $rp1->getMenu2('int_perawat_instrumen', $rs->fields['int_perawat_instrumen'], true, false, 0, 'class="textbox"');
			$p_sirkuler = $rp2->getMenu2('int_perawat_sirkuler', $rs->fields['int_perawat_sirkuler'], true, false, 0, 'class="textbox"');

			//$base->db->debug=true;
			
			//ubah kata-kata sesuai bahasanya
			$tpl->assign(array(
				'VREGPID'	=> 	$regpid,			
				'VPID'	=> 	$pid,			
				'Lainnya'				=>$base->getLang('Lainnya'),
				'Ya'						=>$base->getLang('Ya'),
				'Tidak'					=>$base->getLang('Tidak'),
				'Dokumen Keperawatan intra operasi (diisi oleh Perawat Kamar Operasi)'=>$base->getLang('Dokumen Keperawatan intra operasi (diisi oleh Perawat Kamar Operasi)'),
				'Jam Mulai'			=>$base->getLang('Jam Mulai'),
				'Jam Selesai'		=>$base->getLang('Jam Selesai'),
				'Pembedahan'		=>$base->getLang('Pembedahan'),
				'Anastesi'			=>$base->getLang('Anastesi'),
				'Type Operasi'=>$base->getLang('Type Operasi'),
				'Elektif'=>$base->getLang('Elektif'),
				'Darurat'=>$base->getLang('Darurat'),
				'ODC'=>$base->getLang('ODC'),
				'Type Pembiusan'=>$base->getLang('Type Pembiusan'),
				'Umum'=>$base->getLang('Umum'),
				'Lokal'=>$base->getLang('Lokal'),
				'Regional'=>$base->getLang('Regional'),
				'Kesadaran'=>$base->getLang('Kesadaran'),
				'Terjaga'=>$base->getLang('Terjaga'),
				'Mudah Dibangunkan'	=>$base->getLang('Anastesi'),
				'Status Emosi'=>$base->getLang('Status Emosi'),
				'Rileks'=>$base->getLang('Rileks'),
				'Gelisah'=>$base->getLang('Gelisah'),
				'Tidak ada respon'=>$base->getLang('Tidak ada respon'),
				'Posisi Canul Intravena'=>$base->getLang('Posisi Canul Intravena'),
				'Tangan ka/ki'=>$base->getLang('Tangan ka/ki'),
				'Arteriline'=>$base->getLang('Arteriline'),
				'Kaki ka/ki'=>$base->getLang('Kaki ka/ki'),
				'CVP'=>$base->getLang('CVP'),
				'Jenis Operasi'=>$base->getLang('Jenis Operasi'),
				'Bersih'=>$base->getLang('Bersih'),
				'Terkontaminasi'=>$base->getLang('Terkontaminasi'),
				'Bersih Terkontaminasi'=>$base->getLang('Bersih Terkontaminasi'),
				'Kotor dengan infeksi'=>$base->getLang('Kotor dengan infeksi'),
				'Posisi Operasi'=>$base->getLang('Posisi Operasi'),
				'Terlentang'=>$base->getLang('Terlentang'),
				'Litotomi'=>$base->getLang('Litotomi'),
				'Tengkurap'=>$base->getLang('Tengkurap'),
				'diawasi oleh'=>$base->getLang('diawasi oleh'),
				'Lateral Ka /Ki'=>$base->getLang('Lateral Ka /Ki'),
				'Posisi Lengan'=>$base->getLang('Posisi Lengan'),
				'Terlentang'=>$base->getLang('Terlentang'),
				'Terlipat'=>$base->getLang('Terlipat'),
				'Kateter Urin'=>$base->getLang('Kateter Urin'),
				'Ok'=>$base->getLang('Ok'),
				'Ruangan'=>$base->getLang('Ruangan'),
				'Dijepit'=>$base->getLang('Dijepit'),
				'Dipasang oleh'=>$base->getLang('Dipasang oleh'),
				'Disinfeksi Kulit'=>$base->getLang('Disinfeksi Kulit'),
				'Insisi Kulit'=>$base->getLang('Insisi Kulit'),
				'Pranmetial'=>$base->getLang('Pranmetial'),
				'Mediana'=>$base->getLang('Mediana'),
				'Posisi alat bantu yang digunakan'=>$base->getLang('Posisi alat bantu yang digunakan'),
				'Papan Lengan Penyangga'=>$base->getLang('Papan Lengan Penyangga'),
				'Peminjak Kaki'=>$base->getLang('Peminjak Kaki'),
				'Pemakaian diatermi'=>$base->getLang('Pemakaian diatermi'),
				'Monopolar'=>$base->getLang('Monopolar'),
				'Bipolar'=>$base->getLang('Bipolar'),
				'lokasi netral elektrode'=>$base->getLang('lokasi netral elektrode'),
				'Bokong Ka / Ki'=>$base->getLang('Bokong Ka / Ki'),
				'Tungkai atas Ka / Ki'=>$base->getLang('Tungkai atas Ka / Ki'),
				'Bahu'=>$base->getLang('Bahu'),
				'Tungkai bawah Ka / Ki'=>$base->getLang('Tungkai bawah Ka / Ki'),
				'Dipasang oleh'=>$base->getLang('Dipasang oleh'),
				'Pemeriksaan kulit sblm op'=>$base->getLang('Pemeriksaan kulit sblm op'),
				'Utuh'=>$base->getLang('Utuh'),
				'Menggelembung'=>$base->getLang('Menggelembung'),
				'Lain'=>$base->getLang('Lain'),
				'Pemeriksaan kulit ssdh op'=>$base->getLang('Pemeriksaan kulit ssdh op'),
				'Kode Unit elektrosurgical'=>$base->getLang('Kode Unit elektrosurgical'),
				'Valley Lab'=>$base->getLang('Valley Lab'),
				'Aesculap'=>$base->getLang('Aesculap'),
				'Storz'=>$base->getLang('Storz'),
				'Unit Pemanas / Pendingin'=>$base->getLang('Unit Pemanas / Pendingin'),
				'Kode Unit'=>$base->getLang('Kode Unit'),
				'Temperatur'=>$base->getLang('Temperatur'),
				'Jam Selesai'=>$base->getLang('Jam Selesai'),
				'Pemakaian Tourniquet'=>$base->getLang('Pemakaian Tourniquet'),
				'Lengan Ka / Ki'=>$base->getLang('Lengan Ka / Ki'),
				'Kaki Ka / Ki'=>$base->getLang('Kaki Ka / Ki'),
				'Pemakaian Implant'=>$base->getLang('Pemakaian Implant'),
				'Jenis'=>$base->getLang('Jenis'),
				'Lokasi'=>$base->getLang('Lokasi'),
				'Pemakaian Drain'=>$base->getLang('Pemakaian Drain'),
				'Irigasi Luka'=>$base->getLang('Irigasi Luka'),
				'Antibiotik'=>$base->getLang('Antibiotik'),
				'Tampon'=>$base->getLang('Tampon'),
				'Jumlah'=>$base->getLang('Jumlah'),
				'Pemakaian Cairan'=>$base->getLang('Pemakaian Cairan'),
				'Cairan Masuk'=>$base->getLang('Cairan Masuk'),
				'Cairan Keluar'=>$base->getLang('Cairan Keluar'),
				'Jumlah'=>$base->getLang('Jumlah'),
				'Spesimen'=>$base->getLang('Spesimen'),
				'Histology'=>$base->getLang('Histology'),
				'Cystology'=>$base->getLang('Cystology'),
				'Jumlah kassa sblm operasi'=>$base->getLang('Jumlah kassa sblm operasi'),
				'Jumlah roll kassa sblm operasi'=>$base->getLang('Jumlah roll kassa sblm operasi'),
				'Jumlah jarum sblm operasi'=>$base->getLang('Jumlah jarum sblm operasi'),
				'Jumlah bisturi sblm operasi'=>$base->getLang('Jumlah bisturi sblm operasi'),
				'Jumlah Depper sblm operasi'=>$base->getLang('Jumlah Depper sblm operasi'),
				'Jumlah kassa stlh operasi'=>$base->getLang('Jumlah kassa stlh operasi'),
				'Jumlah roll kassa stlh operasi'=>$base->getLang('Jumlah roll kassa stlh operasi'),
				'Jumlah jarum stlh operasi'=>$base->getLang('Jumlah jarum stlh operasi'),
				'Jumlah bisturi stlh operasi'=>$base->getLang('Jumlah bisturi stlh operasi'),
				'Jumlah Depper stlh operasi'=>$base->getLang('Jumlah Depper stlh operasi'),
				
				'VPerawat_Instrumen' => $p_instrumen,
				'VPerawat_Sirkuler' => $p_sirkuler,

				'SID' => MYSID,
				'REGPID' => $regpid,
				'Simpan'=>$base->getLang('Simpan'),
				'Tutup'=>$base->getLang('Tutup'),
				'v_cmd_to'=>$this->get_var('cmd'),
			));
			
	 		$data = array(
					'v_c_mulai_anestesi'					=> 		$this->get_var('c_mulai_anestesi', $rs->fields['c_mulai_anestesi']),
					'v_c_selesai_anestesi'				=> 		$this->get_var('c_selesai_anestesi', $rs->fields['c_selesai_anestesi']),
					'v_c_mulai_pembedahan'				=> 		$this->get_var('c_mulai_pembedahan', $rs->fields['c_mulai_pembedahan']),
					'v_c_selesai_pembedahan'			=> 		$this->get_var('c_selesai_pembedahan', $rs->fields['c_selesai_pembedahan']),
					'v_c_kesadaran_lain'					=> 		$this->get_var('c_kesadaran_lain', $rs->fields['c_kesadaran_lain']),
					'v_c_posisi_ci_lain'					=> 		$this->get_var('c_posisi_ci_lain', $rs->fields['c_posisi_ci_lain']),
					'v_c_posisi_operasi_diawasi'	=> 		$this->get_var('c_posisi_operasi_diawasi', $rs->fields['c_posisi_operasi_diawasi']),
					'v_c_posisi_operasi_lain'			=> 		$this->get_var('c_posisi_operasi_lain', $rs->fields['c_posisi_operasi_lain']),
					'v_c_kateter_pemasang'				=> 		$this->get_var('c_kateter_pemasang', $rs->fields['c_kateter_pemasang']),
					'v_c_insisi_kulit_lain'				=> 		$this->get_var('c_insisi_kulit_lain', $rs->fields['c_insisi_kulit_lain']),
					'v_c_posisi_alat_bantu_lain'	=> 		$this->get_var('c_posisi_alat_bantu_lain', $rs->fields['c_posisi_alat_bantu_lain']),
					'v_c_lokasi_netral_pemasang'	=> 		$this->get_var('c_lokasi_netral_pemasang', $rs->fields['c_lokasi_netral_pemasang']),
					'v_c_pemeriksa_seblm_op_lain'	=> 		$this->get_var('c_pemeriksa_seblm_op_lain', $rs->fields['c_pemeriksa_seblm_op_lain']),
					'v_c_pemeriksa_sesdh_op_lain'	=> 		$this->get_var('c_pemeriksa_sesdh_op_lain', $rs->fields['c_pemeriksa_sesdh_op_lain']),
					'v_c_unit_pemanas_kode'				=> 		$this->get_var('c_unit_pemanas_kode', $rs->fields['c_unit_pemanas_kode']),
					'v_c_unit_pemanas_temp'				=> 		$this->get_var('c_unit_pemanas_temp', $rs->fields['c_unit_pemanas_temp']),
					'v_c_unit_pemanas_mulai'			=> 		$this->get_var('c_unit_pemanas_mulai', $rs->fields['c_unit_pemanas_mulai']),
					'v_c_unit_pemanas_selesai'		=> 		$this->get_var('c_unit_pemanas_selesai', $rs->fields['c_unit_pemanas_selesai']),
	
					'v_c_tourniquet_lengan_mulai'			=> 		$this->get_var('c_tourniquet_lengan_mulai', $rs->fields['c_tourniquet_lengan_mulai']),
					'v_c_tourniquet_lengan_selesai'		=> 		$this->get_var('c_tourniquet_lengan_selesai', $rs->fields['c_tourniquet_lengan_selesai']),
					'v_c_tourniquet_lengan_tek'				=> 		$this->get_var('c_tourniquet_lengan_tek', $rs->fields['c_tourniquet_lengan_tek']),
					'v_c_tourniquet_oleh'							=> 		$this->get_var('c_tourniquet_oleh', $rs->fields['c_tourniquet_oleh']),
					'v_c_tourniquet_kaki_mulai'				=> 		$this->get_var('c_tourniquet_kaki_mulai', $rs->fields['c_tourniquet_kaki_mulai']),
					'v_c_tourniquet_kaki_selesai'			=> 		$this->get_var('c_tourniquet_kaki_selesai', $rs->fields['c_tourniquet_kaki_selesai']),
					'v_c_tourniquet_kaki_tek'					=> 		$this->get_var('c_tourniquet_kaki_tek', $rs->fields['c_tourniquet_kaki_tek']),
					'v_c_implant_jenis'								=> 		$this->get_var('c_implant_jenis', $rs->fields['c_implant_jenis']),
					'v_c_implant_lokasi'							=> 		$this->get_var('c_implant_lokasi', $rs->fields['c_implant_lokasi']),
					'v_c_drain_jenis1'								=> 		$this->get_var('c_drain_jenis1', $rs->fields['c_drain_jenis1']),
					'v_c_drain_lokasi1'								=> 		$this->get_var('c_drain_lokasi1', $rs->fields['c_drain_lokasi1']),
					'v_c_drain_jenis2'								=> 		$this->get_var('c_drain_jenis2', $rs->fields['c_drain_jenis2']),
					'v_c_drain_lokasi2'								=> 		$this->get_var('c_drain_lokasi2', $rs->fields['c_drain_lokasi2']),
					'v_c_irigasi_luka_jenis_lain'			=> 		$this->get_var('c_irigasi_luka_jenis_lain', $rs->fields['c_irigasi_luka_jenis_lain']),
					'v_c_tampon_lokasi'								=> 		$this->get_var('c_tampon_lokasi', $rs->fields['c_tampon_lokasi']),
					'v_c_tampon_jumlah'								=> 		$this->get_var('c_tampon_jumlah', $rs->fields['c_tampon_jumlah']),
					'v_c_pemakaian_cairan_masuk1'			=> 		$this->get_var('c_pemakaian_cairan_masuk1', $rs->fields['c_pemakaian_cairan_masuk1']),
					'v_c_pemakaian_cairan_masuk_jml1'	=> 		$this->get_var('c_pemakaian_cairan_masuk_jml1', $rs->fields['c_pemakaian_cairan_masuk_jml1']),
					'v_c_pemakaian_cairan_keluar1'		=> 		$this->get_var('c_pemakaian_cairan_keluar1', $rs->fields['c_pemakaian_cairan_keluar1']),
					'v_c_pemakaian_cairan_keluar_jml1'=> 		$this->get_var('c_pemakaian_cairan_keluar_jml1', $rs->fields['c_pemakaian_cairan_keluar_jml1']),
					'v_c_pemakaian_cairan_masuk2'			=> 		$this->get_var('c_pemakaian_cairan_masuk2', $rs->fields['c_pemakaian_cairan_masuk2']),
					'v_c_pemakaian_cairan_masuk_jml2'	=> 		$this->get_var('c_pemakaian_cairan_masuk_jml2', $rs->fields['c_pemakaian_cairan_masuk_jml2']),
					'v_c_pemakaian_cairan_keluar2'		=> 		$this->get_var('c_pemakaian_cairan_keluar2', $rs->fields['c_pemakaian_cairan_keluar2']),
					'v_c_pemakaian_cairan_keluar_jml2'=> 		$this->get_var('c_pemakaian_cairan_keluar_jml2', $rs->fields['c_pemakaian_cairan_keluar_jml2']),
					'v_c_pemakaian_cairan_masuk3'			=> 		$this->get_var('c_pemakaian_cairan_masuk3', $rs->fields['c_pemakaian_cairan_masuk3']),
					'v_c_pemakaian_cairan_masuk_jml3'	=> 		$this->get_var('c_pemakaian_cairan_masuk_jml3', $rs->fields['c_pemakaian_cairan_masuk_jml3']),
					'v_c_pemakaian_cairan_keluar3'		=> 		$this->get_var('c_pemakaian_cairan_keluar3', $rs->fields['c_pemakaian_cairan_keluar3']),
					'v_c_pemakaian_cairan_keluar_jml3'=> 		$this->get_var('c_pemakaian_cairan_keluar_jml3', $rs->fields['c_pemakaian_cairan_keluar_jml3']),
			
					'v_c_spesimen_histology'			=> 		$this->get_var('c_spesimen_histology', $rs->fields['c_spesimen_histology']),
					'v_c_spesimen_cystology'			=> 		$this->get_var('c_spesimen_cystology', $rs->fields['c_spesimen_cystology']),
					'v_c_jml_kassa_pra_op'				=> 		$this->get_var('c_jml_kassa_pra_op', $rs->fields['c_jml_kassa_pra_op']),
					'v_c_jml_kassa_pasca_op'			=> 		$this->get_var('c_jml_kassa_pasca_op', $rs->fields['c_jml_kassa_pasca_op']),
					'v_c_jml_roll_kassa_pra_op'		=> 		$this->get_var('c_jml_roll_kassa_pra_op', $rs->fields['c_jml_roll_kassa_pra_op']),
					'v_c_jml_roll_kassa_pasca_op'	=> 		$this->get_var('c_jml_roll_kassa_pasca_op', $rs->fields['c_jml_roll_kassa_pasca_op']),
					'v_c_jml_jarum_pra_op'				=> 		$this->get_var('c_jml_jarum_pra_op', $rs->fields['c_jml_jarum_pra_op']),
					'v_c_jml_jarum_pasca_op'			=> 		$this->get_var('c_jml_jarum_pasca_op', $rs->fields['c_jml_jarum_pasca_op']),
					'v_c_jml_bisturi_pra_op'			=> 		$this->get_var('c_jml_bisturi_pra_op', $rs->fields['c_jml_bisturi_pra_op']),
					'v_c_jml_bisturi_pasca_op'		=> 		$this->get_var('c_jml_bisturi_pasca_op', $rs->fields['c_jml_bisturi_pasca_op']),
					'v_c_jml_depper_pra_op'				=> 		$this->get_var('c_jml_depper_pra_op', $rs->fields['c_jml_depper_pra_op']),
					'v_c_jml_depper_pasca_op'			=> 		$this->get_var('c_jml_depper_pasca_op', $rs->fields['c_jml_depper_pasca_op']),

					//untuk checkbox c_type_operasi
					'che_c_time1'				=> substr($rs->fields['c_time'],0,1) == 1 ? "checked" : '',
					'che_c_time2'				=> substr($rs->fields['c_time'],1,1) == 1 ? "checked" : '',
					'che_c_time3'				=> substr($rs->fields['c_time'],2,1) == 1 ? "checked" : '',
					'che_c_time4'				=> substr($rs->fields['c_time'],3,1) == 1 ? "checked" : '',
					'dis_c_mulai_anestesi'		=> substr($rs->fields['c_time'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_selesai_anestesi'	=> substr($rs->fields['c_time'],1,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_mulai_pembedahan'	=> substr($rs->fields['c_time'],2,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_selesai_pembedahan'=> substr($rs->fields['c_time'],3,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_type_operasi
					'che_c_type_operasi1'				=> substr($rs->fields['c_type_operasi'],0,1) == 1 ? "checked" : '',
					'che_c_type_operasi2'				=> substr($rs->fields['c_type_operasi'],1,1) == 1 ? "checked" : '',
					'che_c_type_operasi3'				=> substr($rs->fields['c_type_operasi'],2,1) == 1 ? "checked" : '',

					//untuk checkbox c_type_pembiusan
					'che_c_type_pembiusan1'				=> substr($rs->fields['c_type_pembiusan'],0,1) == 1 ? "checked" : '',
					'che_c_type_pembiusan2'				=> substr($rs->fields['c_type_pembiusan'],1,1) == 1 ? "checked" : '',
					'che_c_type_pembiusan3'				=> substr($rs->fields['c_type_pembiusan'],2,1) == 1 ? "checked" : '',

					//untuk checkbox c_kesadaran
					'che_c_kesadaran1'				=> substr($rs->fields['c_kesadaran'],0,1) == 1 ? "checked" : '',
					'che_c_kesadaran2'				=> substr($rs->fields['c_kesadaran'],1,1) == 1 ? "checked" : '',
					'che_c_kesadaran3'				=> substr($rs->fields['c_kesadaran'],2,1) == 1 ? "checked" : '',
					'dis_c_kesadaran_lain'		=> substr($rs->fields['c_kesadaran'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_status_emosi
					'che_c_status_emosi1'				=> substr($rs->fields['c_status_emosi'],0,1) == 1 ? "checked" : '',
					'che_c_status_emosi2'				=> substr($rs->fields['c_status_emosi'],1,1) == 1 ? "checked" : '',
					'che_c_status_emosi3'				=> substr($rs->fields['c_status_emosi'],2,1) == 1 ? "checked" : '',

					//untuk checkbox c_posisi_ci
					'che_c_posisi_ci1'				=> substr($rs->fields['c_posisi_ci'],0,1) == 1 ? "checked" : '',
					'che_c_posisi_ci2'				=> substr($rs->fields['c_posisi_ci'],1,1) == 1 ? "checked" : '',
					'che_c_posisi_ci3'				=> substr($rs->fields['c_posisi_ci'],2,1) == 1 ? "checked" : '',
					'che_c_posisi_ci4'				=> substr($rs->fields['c_posisi_ci'],3,1) == 1 ? "checked" : '',
					'che_c_posisi_ci5'				=> substr($rs->fields['c_posisi_ci'],4,1) == 1 ? "checked" : '',
					'dis_c_posisi_ci_lain'		=> substr($rs->fields['c_posisi_ci'],4,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_jenis_operasi
					'che_c_jenis_operasi1'				=> substr($rs->fields['c_jenis_operasi'],0,1) == 1 ? "checked" : '',
					'che_c_jenis_operasi2'				=> substr($rs->fields['c_jenis_operasi'],1,1) == 1 ? "checked" : '',
					'che_c_jenis_operasi3'				=> substr($rs->fields['c_jenis_operasi'],2,1) == 1 ? "checked" : '',
					'che_c_jenis_operasi4'				=> substr($rs->fields['c_jenis_operasi'],3,1) == 1 ? "checked" : '',

					//untuk checkbox c_posisi_operasi
					'che_c_posisi_operasi1'				=> substr($rs->fields['c_posisi_operasi'],0,1) == 1 ? "checked" : '',
					'che_c_posisi_operasi2'				=> substr($rs->fields['c_posisi_operasi'],1,1) == 1 ? "checked" : '',
					'che_c_posisi_operasi3'				=> substr($rs->fields['c_posisi_operasi'],2,1) == 1 ? "checked" : '',
					'che_c_posisi_operasi4'				=> substr($rs->fields['c_posisi_operasi'],3,1) == 1 ? "checked" : '',
					'che_c_posisi_operasi5'				=> substr($rs->fields['c_posisi_operasi'],4,1) == 1 ? "checked" : '',
					'dis_c_posisi_operasi_lain'		=> substr($rs->fields['c_posisi_operasi'],4,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_posisi_lengan
					'che_c_posisi_lengan1'				=> substr($rs->fields['c_posisi_lengan'],0,1) == 1 ? "checked" : '',
					'che_c_posisi_lengan2'				=> substr($rs->fields['c_posisi_lengan'],1,1) == 1 ? "checked" : '',

					//untuk checkbox c_kateter_urin
					'che_c_kateter_urin1'				=> substr($rs->fields['c_kateter_urin'],0,1) == 1 ? "checked" : '',
					'che_c_kateter_urin2'				=> substr($rs->fields['c_kateter_urin'],1,1) == 1 ? "checked" : '',
					'che_c_kateter_urin3'				=> substr($rs->fields['c_kateter_urin'],2,1) == 1 ? "checked" : '',
					'che_c_kateter_urin4'				=> substr($rs->fields['c_kateter_urin'],3,1) == 1 ? "checked" : '',
					'dis_c_kateter_pemasang'		=> substr($rs->fields['c_kateter_urin'],3,1) == 1 ? "": "disabled='disabled'" ,

					'che_c_kateter_urin5'				=> substr($rs->fields['c_kateter_urin'],4,1) == 1 ? "checked" : '',
					'rad_c_kateter_urin1'				=> substr($rs->fields['c_kateter_urin'],5,1) == 1 ? "checked" : '',
					'rad_c_kateter_urin0'				=> substr($rs->fields['c_kateter_urin'],5,1) <> 1 ? "checked" : '',
					'dis_c_kateter_urin1'				=> substr($rs->fields['c_kateter_urin'],5,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_kateter_urin2'				=> substr($rs->fields['c_kateter_urin'],5,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_kateter_urin3'				=> substr($rs->fields['c_kateter_urin'],5,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_kateter_urin4'				=> substr($rs->fields['c_kateter_urin'],5,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_disinfeksi_kulit
					'che_c_disinfeksi_kulit1'				=> substr($rs->fields['c_disinfeksi_kulit'],0,1) == 1 ? "checked" : '',
					'che_c_disinfeksi_kulit2'				=> substr($rs->fields['c_disinfeksi_kulit'],1,1) == 1 ? "checked" : '',
					'che_c_disinfeksi_kulit3'				=> substr($rs->fields['c_disinfeksi_kulit'],2,1) == 1 ? "checked" : '',
					'che_c_disinfeksi_kulit4'				=> substr($rs->fields['c_disinfeksi_kulit'],3,1) == 1 ? "checked" : '',

					//untuk checkbox c_insisi_kulit
					'che_c_insisi_kulit1'				=> substr($rs->fields['c_insisi_kulit'],0,1) == 1 ? "checked" : '',
					'che_c_insisi_kulit2'				=> substr($rs->fields['c_insisi_kulit'],1,1) == 1 ? "checked" : '',
					'che_c_insisi_kulit3'				=> substr($rs->fields['c_insisi_kulit'],2,1) == 1 ? "checked" : '',
					'dis_c_insisi_kulit_lain'		=> substr($rs->fields['c_insisi_kulit'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox b_a
					'che_c_posisi_alat_bantu1'				=> substr($rs->fields['c_posisi_alat_bantu'],0,1) == 1 ? "checked" : '',
					'che_c_posisi_alat_bantu2'				=> substr($rs->fields['c_posisi_alat_bantu'],1,1) == 1 ? "checked" : '',
					'che_c_posisi_alat_bantu3'				=> substr($rs->fields['c_posisi_alat_bantu'],2,1) == 1 ? "checked" : '',
					'dis_c_posisi_alat_bantu_lain'		=> substr($rs->fields['c_posisi_alat_bantu'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_diatermi
					'che_c_diatermi1'				=> substr($rs->fields['c_diatermi'],0,1) == 1 ? "checked" : '',
					'che_c_diatermi2'				=> substr($rs->fields['c_diatermi'],1,1) == 1 ? "checked" : '',
					'rad_c_diatermi1'				=> substr($rs->fields['c_diatermi'],3,1) == 1 ? "checked" : '',
					'rad_c_diatermi0'				=> substr($rs->fields['c_diatermi'],3,1) <> 1 ? "checked" : '',
					'dis_c_diatermi1'				=> substr($rs->fields['c_diatermi'],3,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_diatermi2'				=> substr($rs->fields['c_diatermi'],3,1) == 1 ? "": "disabled='disabled'" ,
					
					//untuk checkbox c_lokasi_netral
					'che_c_lokasi_netral1'				=> substr($rs->fields['c_lokasi_netral'],0,1) == 1 ? "checked" : '',
					'che_c_lokasi_netral2'				=> substr($rs->fields['c_lokasi_netral'],1,1) == 1 ? "checked" : '',
					'che_c_lokasi_netral3'				=> substr($rs->fields['c_lokasi_netral'],2,1) == 1 ? "checked" : '',
					'che_c_lokasi_netral4'				=> substr($rs->fields['c_lokasi_netral'],3,1) == 1 ? "checked" : '',

					//untuk checkbox c_pemeriksa_seblm_op
					'che_c_pemeriksa_seblm_op1'				=> substr($rs->fields['c_pemeriksa_seblm_op'],0,1) == 1 ? "checked" : '',
					'che_c_pemeriksa_seblm_op2'				=> substr($rs->fields['c_pemeriksa_seblm_op'],1,1) == 1 ? "checked" : '',
					'che_c_pemeriksa_seblm_op3'				=> substr($rs->fields['c_pemeriksa_seblm_op'],2,1) == 1 ? "checked" : '',
					'dis_c_pemeriksa_seblm_op_lain'		=> substr($rs->fields['c_pemeriksa_seblm_op'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_pemeriksa_sesdh_op
					'che_c_pemeriksa_sesdh_op1'				=> substr($rs->fields['c_pemeriksa_sesdh_op'],0,1) == 1 ? "checked" : '',
					'che_c_pemeriksa_sesdh_op2'				=> substr($rs->fields['c_pemeriksa_sesdh_op'],1,1) == 1 ? "checked" : '',
					'che_c_pemeriksa_sesdh_op3'				=> substr($rs->fields['c_pemeriksa_sesdh_op'],2,1) == 1 ? "checked" : '',
					'dis_c_pemeriksa_sesdh_op_lain'		=> substr($rs->fields['c_pemeriksa_sesdh_op'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_kode_unit
					'che_c_kode_unit1'				=> substr($rs->fields['c_kode_unit'],0,1) == 1 ? "checked" : '',
					'che_c_kode_unit2'				=> substr($rs->fields['c_kode_unit'],1,1) == 1 ? "checked" : '',
					'che_c_kode_unit3'				=> substr($rs->fields['c_kode_unit'],2,1) == 1 ? "checked" : '',

					//untuk radiobutton c_unit_pemanas
					'rad_c_unit_pemanas1'		=> $rs->fields['c_unit_pemanas'] == 1 ? "checked" : '',
					'rad_c_unit_pemanas0'		=> $rs->fields['c_unit_pemanas'] <> 1 ? "checked" : '',
					'dis_c_unit_pemanas_mulai'		=> $rs->fields['c_unit_pemanas'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_unit_pemanas_selesai'	=> $rs->fields['c_unit_pemanas'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_unit_pemanas_kode'			=> $rs->fields['c_unit_pemanas'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_unit_pemanas_temp'			=> $rs->fields['c_unit_pemanas'] == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_tourniquet
					'che_c_tourniquet1'				=> substr($rs->fields['c_tourniquet'],0,1) == 1 ? "checked" : '',
					'che_c_tourniquet2'				=> substr($rs->fields['c_tourniquet'],1,1) == 1 ? "checked" : '',
					'dis_c_tourniquet_lengan_mulai'			=> substr($rs->fields['c_tourniquet'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tourniquet_lengan_selesai'			=> substr($rs->fields['c_tourniquet'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tourniquet_lengan_tek'			=> substr($rs->fields['c_tourniquet'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tourniquet_kaki_mulai'			=> substr($rs->fields['c_tourniquet'],1,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tourniquet_kaki_selesai'			=> substr($rs->fields['c_tourniquet'],1,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tourniquet_kaki_tek'			=> substr($rs->fields['c_tourniquet'],1,1) == 1 ? "": "disabled='disabled'" ,

					//untuk radiobutton c_implant_yn
					'rad_c_implant_yn1'		=> $rs->fields['c_implant_yn'] == 1 ? "checked" : '',
					'rad_c_implant_yn0'		=> $rs->fields['c_implant_yn'] <> 1 ? "checked" : '',
					'dis_c_implant_jenis'	=> $rs->fields['c_implant_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_implant_lokasi'=> $rs->fields['c_implant_yn'] == 1 ? "": "disabled='disabled'" ,
				
					//untuk radiobutton c_drain_yn
					'rad_c_drain_yn1'				=> $rs->fields['c_drain_yn'] == 1 ? "checked" : '',
					'rad_c_drain_yn0'				=> $rs->fields['c_drain_yn'] <> 1 ? "checked" : '',
					'dis_c_drain_jenis1'		=> $rs->fields['c_drain_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_drain_lokasi1'		=> $rs->fields['c_drain_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_drain_jenis2'		=> $rs->fields['c_drain_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_drain_lokasi2'		=> $rs->fields['c_drain_yn'] == 1 ? "": "disabled='disabled'" ,

					//untuk radiobutton c_irigasi_luka_yn
					'rad_c_irigasi_luka_yn1'		=> $rs->fields['c_irigasi_luka_yn'] == 1 ? "checked" : '',
					'rad_c_irigasi_luka_yn0'		=> $rs->fields['c_irigasi_luka_yn'] <> 1  ? "checked" : '',
					'dis_c_irigasi_luka1'				=> $rs->fields['c_irigasi_luka_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_irigasi_luka2'				=> $rs->fields['c_irigasi_luka_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_irigasi_luka3'				=> $rs->fields['c_irigasi_luka_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_irigasi_luka4'				=> $rs->fields['c_irigasi_luka_yn'] == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_irigasi_luka
					'che_c_irigasi_luka1'				=> substr($rs->fields['c_irigasi_luka'],0,1) == 1 ? "checked" : '',
					'che_c_irigasi_luka2'				=> substr($rs->fields['c_irigasi_luka'],1,1) == 1 ? "checked" : '',
					'che_c_irigasi_luka3'				=> substr($rs->fields['c_irigasi_luka'],2,1) == 1 ? "checked" : '',
					'che_c_irigasi_luka4'				=> substr($rs->fields['c_irigasi_luka'],3,1) == 1 ? "checked" : '',
					'dis_c_irigasi_luka_jenis_lain'=> substr($rs->fields['c_irigasi_luka'],3,1) == 1 ? "": "disabled='disabled'" ,

					//untuk radiobutton c_tampon_yn
					'rad_c_tampon_yn1'		=> $rs->fields['c_tampon_yn'] == 1 ? "checked" : '',
					'rad_c_tampon_yn0'		=> $rs->fields['c_tampon_yn'] <> 1 ? "checked" : '',
					'dis_c_tampon1'				=> $rs->fields['c_tampon_yn'] == 1 ? "": "disabled='disabled'" ,
					'dis_c_tampon2'				=> $rs->fields['c_tampon_yn'] == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_tampon
					'che_c_tampon1'				=> substr($rs->fields['c_tampon'],0,1) == 1 ? "checked" : '',
					'che_c_tampon2'				=> substr($rs->fields['c_tampon'],1,1) == 1 ? "checked" : '',
					'dis_c_tampon_lokasi'	=> substr($rs->fields['c_tampon'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_tampon_jumlah'	=> substr($rs->fields['c_tampon'],1,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox c_spesimen
					'che_c_spesimen1'				=> substr($rs->fields['c_spesimen'],0,1) == 1 ? "checked" : '',
					'che_c_spesimen2'				=> substr($rs->fields['c_spesimen'],1,1) == 1 ? "checked" : '',
					'dis_c_spesimen_histology'			=> substr($rs->fields['c_spesimen'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_spesimen_cystology'			=> substr($rs->fields['c_spesimen'],1,1) == 1 ? "": "disabled='disabled'" ,

					//untuk check box pada table bagian jawaban
					'che_c_jawaban1'		=> substr($rs->fields['c_jawaban'],0,1) == 1 ? "checked" : '',
					'che_c_jawaban2'		=> substr($rs->fields['c_jawaban'],1,1) == 1 ? "checked" : '',
					'che_c_jawaban3'		=> substr($rs->fields['c_jawaban'],2,1) == 1 ? "checked" : '',
					'che_c_jawaban4'		=> substr($rs->fields['c_jawaban'],3,1) == 1 ? "checked" : '',
					'che_c_jawaban5'		=> substr($rs->fields['c_jawaban'],4,1) == 1 ? "checked" : '',
					'che_c_jawaban6'		=> substr($rs->fields['c_jawaban'],5,1) == 1 ? "checked" : '',
					'che_c_jawaban7'		=> substr($rs->fields['c_jawaban'],6,1) == 1 ? "checked" : '',

					//untuk check box pada table bagian intervensi
					'che_c_intervensi1'		=> substr($rs->fields['c_intervensi'],0,1) == 1 ? "checked" : '',
					'che_c_intervensi2'		=> substr($rs->fields['c_intervensi'],1,1) == 1 ? "checked" : '',
					'che_c_intervensi3'		=> substr($rs->fields['c_intervensi'],2,1) == 1 ? "checked" : '',
					'che_c_intervensi4'		=> substr($rs->fields['c_intervensi'],3,1) == 1 ? "checked" : '',
					'che_c_intervensi5'		=> substr($rs->fields['c_intervensi'],4,1) == 1 ? "checked" : '',
					'che_c_intervensi6'		=> substr($rs->fields['c_intervensi'],5,1) == 1 ? "checked" : '',
					'che_c_intervensi7'		=> substr($rs->fields['c_intervensi'],6,1) == 1 ? "checked" : '',
					'che_c_intervensi8'		=> substr($rs->fields['c_intervensi'],7,1) == 1 ? "checked" : '',
					'che_c_intervensi9'		=> substr($rs->fields['c_intervensi'],8,1) == 1 ? "checked" : '',
					'che_c_intervensi10'	=> substr($rs->fields['c_intervensi'],9,1) == 1 ? "checked" : '',
					'che_c_intervensi11'	=> substr($rs->fields['c_intervensi'],10,1)== 1 ? "checked" : '',
					'che_c_intervensi12'	=> substr($rs->fields['c_intervensi'],11,1)== 1 ? "checked" : '',
					'che_c_intervensi13'	=> substr($rs->fields['c_intervensi'],12,1)== 1 ? "checked" : '',
					'che_c_intervensi14'	=> substr($rs->fields['c_intervensi'],13,1)== 1 ? "checked" : '',
					'che_c_intervensi15'	=> substr($rs->fields['c_intervensi'],14,1)== 1 ? "checked" : '',
					'che_c_intervensi16'	=> substr($rs->fields['c_intervensi'],15,1)== 1 ? "checked" : '',
					'che_c_intervensi17'	=> substr($rs->fields['c_intervensi'],16,1)== 1 ? "checked" : '',
					'che_c_intervensi18'	=> substr($rs->fields['c_intervensi'],17,1)== 1 ? "checked" : '',
					'che_c_intervensi19'	=> substr($rs->fields['c_intervensi'],18,1)== 1 ? "checked" : '',

					//untuk check box pada table bagian eval
					'che_c_eval1'		=> substr($rs->fields['c_eval'],0,1) == 1 ? "checked" : '',
					'che_c_eval2'		=> substr($rs->fields['c_eval'],1,1) == 1 ? "checked" : '',
					'che_c_eval3'		=> substr($rs->fields['c_eval'],2,1) == 1 ? "checked" : '',
					'che_c_eval4'		=> substr($rs->fields['c_eval'],3,1) == 1 ? "checked" : '',
					'che_c_eval5'		=> substr($rs->fields['c_eval'],4,1) == 1 ? "checked" : '',
					'che_c_eval6'		=> substr($rs->fields['c_eval'],5,1) == 1 ? "checked" : '',
					'che_c_eval7'		=> substr($rs->fields['c_eval'],6,1) == 1 ? "checked" : '',
					'che_c_eval8'		=> substr($rs->fields['c_eval'],7,1) == 1 ? "checked" : '',

					'dis_c_eval_ket' => substr($rs->fields['c_eval'],4,1) == 1 ? "": "disabled='disabled'" ,
					'dis_c_eval_suhu'=> substr($rs->fields['c_eval'],7,1) == 1 ? "": "disabled='disabled'" ,

					'v_c_eval_ttd1'			=> 		$this->get_var('c_eval_ttd1', $rs->fields['c_eval_ttd1']),
					'v_c_eval_ttd2'			=> 		$this->get_var('c_eval_ttd2', $rs->fields['c_eval_ttd2']),
					'v_c_eval_ttd3'			=> 		$this->get_var('c_eval_ttd3', $rs->fields['c_eval_ttd3']),
					'v_c_eval_suhu'			=> 		$this->get_var('c_eval_suhu', $rs->fields['c_eval_suhu']),
					'v_c_eval_ket'			=> 		$this->get_var('c_eval_ket', $rs->fields['c_eval_ket']),

//					'V_A_RR'						=> 		$this->get_var('a_rr', $rs->fields['a_rr']),
			);
	
		
    $tpl->assign($data);
	
		$this->tpl=$tpl;  
   }/*}}}*/
	 
  function sub_pasca_operasi($base)/*{{{*/
	{
			$tpl=$base->_get_tpl('dok_keperawatan_pasca.html');
			$regpid = @intval($this->get_var('regpid'));
			$var_be = intval($this->get_var('var_be'));
			$pid		=	intval($this->get_var('pid'));

			//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
			$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
			$rs = $base->dbQuery($sql);

			//jika flag masih kosong maka langsung di set mode nya menjadi 1
			if ( $rs->fields['d_flag'] == '1' )
				$edit_mode	=	$this->get_var('edit_mode',0);
			else
				$edit_mode	=	1;
	
			//ambil nilai dkid-nya (jika ada)
			$dkid = $rs->fields['dkid'];
				
			$tpl = $this->check_mode($dkid , $tpl, $edit_mode, 'pasca_operasi');
			
			$sqp = "SELECT nama,pid FROM list_perawat order by nama";
			$rp1 = $base->dbQuery($sqp);
			$rp2 = $base->dbQuery($sqp);
			
			$p_ruangan = $rp1->getMenu2('pas_ruangan', $rs->fields['pas_perawat_ruangan'], true, false, 0, 'class="textbox"');
			$p_ruang_pemulihan = $rp2->getMenu2('pas_ruang_pemulihan', $rs->fields['pas_perawat_ruang_pemulihan'], true, false, 0, 'class="textbox"');

			//$base->db->debug=true;
            
            //add icep 220913
            ($edit_mode==0)? $cb_mode='disabled' : '';
            $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
            $cb_d_nadi_masuk1 = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox"'.$cb_mode);
            
            $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
            $cb_d_nadi_keluar1 = $rscb->getMenu2('d_nadi_keluar1', $rs->fields['d_nadi_keluar1'], true, false, 0, 'class="textbox" '.$cb_mode);
            
            $rscb = $base->dbQuery("SELECT 'Lemah' as name ,'Lemah' as id UNION SELECT 'Kuat' as name,'Kuat' as id");
            $cb_d_nadi_masuk2 = $rscb->getMenu2('d_nadi_masuk2', $rs->fields['d_nadi_masuk2'], true, false, 0, 'class="textbox"'.$cb_mode);
            
            $rscb = $base->dbQuery("SELECT 'Lemah' as name ,'Lemah' as id UNION SELECT 'Kuat' as name,'Kuat' as id");
            $cb_d_nadi_keluar2 = $rscb->getMenu2('d_nadi_keluar2', $rs->fields['d_nadi_keluar2'], true, false, 0, 'class="textbox" '.$cb_mode);
            
            $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
            $cb_d_nafas_masuk1 = $rscb->getMenu2('d_nafas_masuk1', $rs->fields['d_nafas_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
            
            $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
            $cb_d_nafas_keluar1 = $rscb->getMenu2('d_nafas_keluar1', $rs->fields['d_nafas_keluar1'], true, false, 0, 'class="textbox" '.$cb_mode);
            //end icep

			//ubah kata-kata sesuai bahasanya
			$tpl->assign(array(
				'VREGPID'	=> 	$regpid,			
				'VPID'	=> 	$pid,			
				'Lainnya'=>$base->getLang('Lainnya'),
				'Ya'=>$base->getLang('Ya'),
				'Tidak'=>$base->getLang('Tidak'),
				'Dokumen Keperawatan Pasca Operasi (diisi oleh Perawat Ruang Pemulihan)'=>$base->getLang('Dokumen Keperawatan Pasca Operasi (diisi oleh Perawat Ruang Pemulihan)'),
				'Ruang Pemulihan'=>$base->getLang('Ruang Pemulihan'),
				'Masuk Jam'=>$base->getLang('Masuk Jam'),
				'Tidak Kembali Ke'=>$base->getLang('Tidak Kembali Ke'),
				'Keluar Jam'=>$base->getLang('Keluar Jam'),
				'Ruang'=>$base->getLang('Ruang'),
				'ICU'=>$base->getLang('ICU'),
				'Keadaan Umum'=>$base->getLang('Keadaan Umum'),
				'Baik'=>$base->getLang('Baik'),
				'Sedang'=>$base->getLang('Sedang'),
				'Buruk'=>$base->getLang('Buruk'),
				'Kesadaran'=>$base->getLang('Kesadaran'),
				'CM'=>$base->getLang('CM'),
				'Somnolen'=>$base->getLang('Somnolen'),
				'Koma'=>$base->getLang('Koma'),
				'Apatis'=>$base->getLang('Apatis'),
				'Soporo'=>$base->getLang('Soporo'),
				'GCS'=>$base->getLang('GCS'),
				'Jalan Nafas'=>$base->getLang('Jalan Nafas'),
				'Spontan'=>$base->getLang('Spontan'),
				'Tersumbat'=>$base->getLang('Tersumbat'),
				'Keadaan Kulit saat datang'=>$base->getLang('Keadaan Kulit saat datang'),
				'Kering/Lembab'=>$base->getLang('Kering/Lembab'),
				'Merah Muda'=>$base->getLang('Merah Muda'),
				'Hangat/lain'=>$base->getLang('Hangat/lain'),
				'Keadaan Kulit saat keluar'=>$base->getLang('Keadaan Kulit saat keluar'),
				'Sirkulasi anggota badan'=>$base->getLang('Sirkulasi anggota badan'),
				'Kebiruan'=>$base->getLang('Kebiruan'),
				'Posisi Pasien'=>$base->getLang('Posisi Pasien'),
				'Latera Ka.Ki'=>$base->getLang('Latera Ka.Ki'),
				'Datar'=>$base->getLang('Datar'),
				'Lain'=>$base->getLang('Lain'),
				'Perdarahan'=>$base->getLang('Perdarahan'),
				'Lokasi'=>$base->getLang('Lokasi'),
				'Mukosa Mulut'=>$base->getLang('Mukosa Mulut'),
				'Lembab'=>$base->getLang('Lembab'),
				'Kering'=>$base->getLang('Kering'),
				'Jaringan PA dan Formulir'=>$base->getLang('Jaringan PA dan Formulir'),
				'dari'=>$base->getLang('dari'),
				'Ruangan'=>$base->getLang('Ruangan'),
				'Ok'=>$base->getLang('Ok'),
				'Jumlah'=>$base->getLang('Jumlah'),
				'Resep'=>$base->getLang('Resep'),


				//'Memanggil perawat ruangan jam'=>$base->getLang('Memanggil perawat ruangan jam'),
				//'Perawat datang jam'=>$base->getLang('Perawat datang jam'),
				//'Nama Perawat Ruangan'=>$base->getLang('Nama Perawat Ruangan'),
				//'Barang yang diserahkan melalui perawat ruangan'=>$base->getLang('Barang yang diserahkan melalui perawat ruangan'),
				//'Jam Pemberitahuan kepada keluarga pasien'=>$base->getLang('Jam Pemberitahuan kepada keluarga pasien'),

				'SID' => MYSID,
				'REGPID' => $regpid,
				'Simpan'=>$base->getLang('Simpan'),
				'Tutup'=>$base->getLang('Tutup'),
				'v_cmd_to'=>$this->get_var('cmd'),
				'VPerawat_Ruangan' => $p_ruangan,
				'VPerawat_Ruang_Pemulihan' => $p_ruang_pemulihan,
                
                //add icep
                'cb_d_nadi_masuk1' => $cb_d_nadi_masuk1,
                'cb_d_nadi_masuk2' => $cb_d_nadi_masuk2,
                'cb_d_nadi_keluar1' => $cb_d_nadi_keluar1,
                'cb_d_nadi_keluar2' => $cb_d_nadi_keluar2,
                'cb_d_nafas_masuk1' => $cb_d_nafas_masuk1,
                'cb_d_nafas_keluar1' => $cb_d_nafas_keluar1,
                'cb_mode'       => ($edit_mode==0)? ' disabled="disabled" ' : '',
			));
			
	 		$data = array(
					'v_d_ruang_pemulihan_masuk'	=> 		$this->get_var('d_ruang_pemulihan_masuk', $rs->fields['d_ruang_pemulihan_masuk']),
					'v_d_ruang_pemulihan_keluar'=> 		$this->get_var('d_ruang_pemulihan_keluar', $rs->fields['d_ruang_pemulihan_keluar']),
					'v_d_ruang_pemulihan_ruang'	=> 		$this->get_var('d_ruang_pemulihan_ruang', $rs->fields['d_ruang_pemulihan_ruang']),
					'v_d_ruang_pemulihan_lain'	=> 		$this->get_var('d_ruang_pemulihan_lain', $rs->fields['d_ruang_pemulihan_lain']),
					'v_d_kesadaran_e'						=> 		$this->get_var('d_kesadaran_e', $rs->fields['d_kesadaran_e']),
					'v_d_kesadaran_m'						=> 		$this->get_var('d_kesadaran_m', $rs->fields['d_kesadaran_m']),
					'v_d_kesadaran_v'						=> 		$this->get_var('d_kesadaran_v', $rs->fields['d_kesadaran_v']),
					'v_d_jalan_nafas_o2'				=> 		$this->get_var('d_jalan_nafas_o2', $rs->fields['d_jalan_nafas_o2']),
					'v_d_kulit_datang_lain'			=> 		$this->get_var('d_kulit_datang_lain', $rs->fields['d_kulit_datang_lain']),
					'v_d_kulit_keluar_lain'			=> 		$this->get_var('d_kulit_keluar_lain', $rs->fields['d_kulit_keluar_lain']),
					'v_d_posisi_pasien_lain'		=> 		$this->get_var('d_posisi_pasien_lain', $rs->fields['d_posisi_pasien_lain']),
					'v_d_perdarahan_cc'					=> 		$this->get_var('d_perdarahan_cc', $rs->fields['d_perdarahan_cc']),
					'v_d_perdarahan_lokasi'			=> 		$this->get_var('d_perdarahan_lokasi', $rs->fields['d_perdarahan_lokasi']),
					'v_d_jaringan_pa_dari'			=> 		$this->get_var('d_jaringan_pa_dari', $rs->fields['d_jaringan_pa_dari']),
					'v_d_jaringan_pa_jml'				=> 		$this->get_var('d_jaringan_pa_jml', $rs->fields['d_jaringan_pa_jml']),

					'v_d_nadi_masuk1'						=> 		$this->get_var('d_nadi_masuk1', $rs->fields['d_nadi_masuk1']),
					'v_d_nadi_keluar1'					=> 		$this->get_var('d_nadi_keluar1', $rs->fields['d_nadi_keluar1']),
					'v_d_nafas_masuk1'					=> 		$this->get_var('d_nafas_masuk1', $rs->fields['d_nafas_masuk1']),
					'v_d_nafas_keluar1'					=> 		$this->get_var('d_nafas_keluar1', $rs->fields['d_nafas_keluar1']),

					'v_d_nadi_masuk2'						=> 		$this->get_var('d_nadi_masuk2', $rs->fields['d_nadi_masuk2']),
					'v_d_nadi_keluar2'					=> 		$this->get_var('d_nadi_keluar2', $rs->fields['d_nadi_keluar2']),
					'v_d_nafas_masuk2'					=> 		$this->get_var('d_nafas_masuk2', $rs->fields['d_nafas_masuk2']),
					'v_d_nafas_keluar2'					=> 		$this->get_var('d_nafas_keluar2', $rs->fields['d_nafas_keluar2']),
			
					'v_d_nadi_masuk3'						=> 		$this->get_var('d_nadi_masuk3', $rs->fields['d_nadi_masuk3']),
					'v_d_nadi_keluar3'					=> 		$this->get_var('d_nadi_keluar3', $rs->fields['d_nadi_keluar3']),
					'v_d_nafas_masuk3'					=> 		$this->get_var('d_nafas_masuk3', $rs->fields['d_nafas_masuk3']),
					'v_d_nafas_keluar3'					=> 		$this->get_var('d_nafas_keluar3', $rs->fields['d_nafas_keluar3']),
		
					'v_d_nadi_masuk4'						=> 		$this->get_var('d_nadi_masuk4', $rs->fields['d_nadi_masuk4']),
					'v_d_nadi_keluar4'					=> 		$this->get_var('d_nadi_keluar4', $rs->fields['d_nadi_keluar4']),
					'v_d_nafas_masuk4'					=> 		$this->get_var('d_nafas_masuk4', $rs->fields['d_nafas_masuk4']),
					'v_d_nafas_keluar4'					=> 		$this->get_var('d_nafas_keluar4', $rs->fields['d_nafas_keluar4']),
		
					'v_d_nadi_masuk5'						=> 		$this->get_var('d_nadi_masuk5', $rs->fields['d_nadi_masuk5']),
					'v_d_nadi_keluar5'					=> 		$this->get_var('d_nadi_keluar5', $rs->fields['d_nadi_keluar5']),
					'v_d_nafas_masuk5'					=> 		$this->get_var('d_nafas_masuk5', $rs->fields['d_nafas_masuk5']),
					'v_d_nafas_keluar5'					=> 		$this->get_var('d_nafas_keluar5', $rs->fields['d_nafas_keluar5']),
		
					'v_d_nadi_masuk6'						=> 		$this->get_var('d_nadi_masuk6', $rs->fields['d_nadi_masuk6']),
					'v_d_nadi_keluar6'					=> 		$this->get_var('d_nadi_keluar6', $rs->fields['d_nadi_keluar6']),
					'v_d_nafas_masuk6'					=> 		$this->get_var('d_nafas_masuk6', $rs->fields['d_nafas_masuk6']),
					'v_d_nafas_keluar6'					=> 		$this->get_var('d_nafas_keluar6', $rs->fields['d_nafas_keluar6']),

					'v_d_jam_infus1'						=> 		$this->get_var('d_jam_infus1', $rs->fields['d_jam_infus1']),
					'v_d_jam_infus2'						=> 		$this->get_var('d_jam_infus2', $rs->fields['d_jam_infus2']),
					'v_d_jam_infus3'						=> 		$this->get_var('d_jam_infus3', $rs->fields['d_jam_infus3']),
					'v_d_cairan_infus1'					=> 		$this->get_var('d_cairan_infus1', $rs->fields['d_cairan_infus1']),
					'v_d_cairan_infus2'					=> 		$this->get_var('d_cairan_infus2', $rs->fields['d_cairan_infus2']),
					'v_d_cairan_infus3'					=> 		$this->get_var('d_cairan_infus3', $rs->fields['d_cairan_infus3']),
					'v_d_jumlah_infus1'					=> 		$this->get_var('d_jumlah_infus1', $rs->fields['d_jumlah_infus1']),
					'v_d_jumlah_infus2'					=> 		$this->get_var('d_jumlah_infus2', $rs->fields['d_jumlah_infus2']),
					'v_d_jumlah_infus3'					=> 		$this->get_var('d_jumlah_infus3', $rs->fields['d_jumlah_infus3']),
					//'v_d_panggil_jam'						=> 		$this->get_var('d_panggil_jam', $rs->fields['d_panggil_jam']),
					//'v_d_datang_jam'						=> 		$this->get_var('d_datang_jam', $rs->fields['d_datang_jam']),
					//'v_d_nama_perawat'					=> 		$this->get_var('d_nama_perawat', $rs->fields['d_nama_perawat']),
					//'v_d_barang_diserahkan'			=> 		$this->get_var('d_barang_diserahkan', $rs->fields['d_barang_diserahkan']),
					//'v_d_pemberitahuan'					=> 		$this->get_var('d_pemberitahuan', $rs->fields['d_pemberitahuan']),

					'v_d_eval_oksigen'					=> 		$this->get_var('d_eval_oksigen', $rs->fields['d_eval_oksigen']),
					'v_d_eval_input'						=> 		$this->get_var('d_eval_input', $rs->fields['d_eval_input']),
					'v_d_eval_output'						=> 		$this->get_var('d_eval_output', $rs->fields['d_eval_output']),
					'v_d_eval_suhu'							=> 		$this->get_var('d_eval_suhu', $rs->fields['d_eval_suhu']),


					//untuk radio button d_ruang_pemulihan
					'rad_d_ruang_pemulihan1'				=> $rs->fields['d_ruang_pemulihan'] == 1 ? "checked" : '',
					'rad_d_ruang_pemulihan0'				=> $rs->fields['d_ruang_pemulihan'] <> 1 ? "checked" : '',
			
					'dis_d_ruang_pemulihan_masuk'		=> $rs->fields['d_ruang_pemulihan'] == 1 ? "": "disabled='disabled'" ,
					'dis_d_ruang_pemulihan_keluar'	=> $rs->fields['d_ruang_pemulihan'] == 1 ? "": "disabled='disabled'" ,

					'dis_d_ruang_pemulihan_tidak1'	=> $rs->fields['d_ruang_pemulihan'] == 1 ? "disabled='disabled'" : "" ,
					'dis_d_ruang_pemulihan_tidak2'	=> $rs->fields['d_ruang_pemulihan'] == 1 ? "disabled='disabled'" : "" ,
					'dis_d_ruang_pemulihan_tidak3'	=> $rs->fields['d_ruang_pemulihan'] == 1 ? "disabled='disabled'" : "" ,
					
					'che_d_ruang_pemulihan_tidak1'	=> substr($rs->fields['d_ruang_pemulihan_tidak'],0,1) == 1 ? "checked" : '',
					'che_d_ruang_pemulihan_tidak2'	=> substr($rs->fields['d_ruang_pemulihan_tidak'],1,1) == 1 ? "checked" : '',
					'che_d_ruang_pemulihan_tidak3'	=> substr($rs->fields['d_ruang_pemulihan_tidak'],2,1) == 1 ? "checked" : '',
					'dis_d_ruang_pemulihan_ruang'		=> substr($rs->fields['d_ruang_pemulihan_tidak'],0,1) == 1 ? "": "disabled='disabled'" ,
					'dis_d_ruang_pemulihan_lain'		=> substr($rs->fields['d_ruang_pemulihan_tidak'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk radio button d_keadaan_umum
					'rad_d_keadaan_umum1'					=> $rs->fields['d_keadaan_umum'] == 1 ? "checked" : '',
					'rad_d_keadaan_umum2'					=> $rs->fields['d_keadaan_umum'] == 2 ? "checked" : '',
					'rad_d_keadaan_umum3'					=> $rs->fields['d_keadaan_umum'] == 3 ? "checked" : '',


					//untuk checkbox d_kesadaran : '',
					'che_d_kesadaran1'				=> substr($rs->fields['d_kesadaran'],0,1) == 1 ? "checked" : '',
					'che_d_kesadaran2'				=> substr($rs->fields['d_kesadaran'],1,1) == 1 ? "checked" : '',
					'che_d_kesadaran3'				=> substr($rs->fields['d_kesadaran'],2,1) == 1 ? "checked" : '',
					'che_d_kesadaran4'				=> substr($rs->fields['d_kesadaran'],3,1) == 1 ? "checked" : '', 
					'che_d_kesadaran5'				=> substr($rs->fields['d_kesadaran'],4,1) == 1 ? "checked" : '', 


					//untuk checkbox d_jalan_nafas
					'che_d_jalan_nafas1'				=> substr($rs->fields['d_jalan_nafas'],0,1) == 1 ? "checked" : '',
					'che_d_jalan_nafas2'				=> substr($rs->fields['d_jalan_nafas'],1,1) == 1 ? "checked" : '',
					'che_d_jalan_nafas3'				=> substr($rs->fields['d_jalan_nafas'],2,1) == 1 ? "checked" : '',
					'dis_d_jalan_nafas_o2'			=> substr($rs->fields['d_jalan_nafas'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox d_kulit_datang
					'che_d_kulit_datang1'				=> substr($rs->fields['d_kulit_datang'],0,1) == 1 ? "checked" : '',
					'che_d_kulit_datang2'				=> substr($rs->fields['d_kulit_datang'],1,1) == 1 ? "checked" : '',
					'che_d_kulit_datang3'				=> substr($rs->fields['d_kulit_datang'],2,1) == 1 ? "checked" : '',
					'dis_d_kulit_datang_lain'		=> substr($rs->fields['d_kulit_datang'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox d_kulit_keluar
					'che_d_kulit_keluar1'				=> substr($rs->fields['d_kulit_keluar'],0,1) == 1 ? "checked" : '',
					'che_d_kulit_keluar2'				=> substr($rs->fields['d_kulit_keluar'],1,1) == 1 ? "checked" : '',
					'che_d_kulit_keluar3'				=> substr($rs->fields['d_kulit_keluar'],2,1) == 1 ? "checked" : '',
					'dis_d_kulit_keluar_lain'		=> substr($rs->fields['d_kulit_keluar'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox d_sirkulasi
					'che_d_sirkulasi1'					=> substr($rs->fields['d_sirkulasi'],0,1) == 1 ? "checked" : '',
					'che_d_sirkulasi2'					=> substr($rs->fields['d_sirkulasi'],1,1) == 1 ? "checked" : '',

					//untuk checkbox d_posisi_pasien
					'che_d_posisi_pasien1'			=> substr($rs->fields['d_posisi_pasien'],0,1) == 1 ? "checked" : '',
					'che_d_posisi_pasien2'			=> substr($rs->fields['d_posisi_pasien'],1,1) == 1 ? "checked" : '',
					'che_d_posisi_pasien3'			=> substr($rs->fields['d_posisi_pasien'],2,1) == 1 ? "checked" : '',
					'dis_d_posisi_pasien_lain'	=> substr($rs->fields['d_posisi_pasien'],2,1) == 1 ? "": "disabled='disabled'" ,

					//untuk radio button d_mukosa_mulut
					'rad_d_mukosa_mulut1'					=> $rs->fields['d_mukosa_mulut'] == 1 ? "checked" : '',
					'rad_d_mukosa_mulut0'					=> $rs->fields['d_mukosa_mulut'] <> 1 ? "checked" : '',


					//untuk radio button perdarahan
					'rad_d_perdarahan1'					=> $rs->fields['d_perdarahan'] == 1 ? "checked" : '',
					'rad_d_perdarahan0'					=> $rs->fields['d_perdarahan'] <> 1 ? "checked" : '',
					'dis_d_perdarahan_cc'				=> $rs->fields['d_perdarahan'] == 1 ? "": "disabled='disabled'" ,
					'dis_d_perdarahan_lokasi'		=> $rs->fields['d_perdarahan'] == 1 ? "": "disabled='disabled'" ,

					//untuk radio button d_jaringan_pa
					'rad_d_jaringan_pa1'				=> $rs->fields['d_jaringan_pa'] == 1 ? "checked" : '',
					'rad_d_jaringan_pa0'				=> $rs->fields['d_jaringan_pa'] <> 1 ? "checked" : '',
					'dis_d_jaringan_pa_dari'		=> $rs->fields['d_jaringan_pa'] == 1 ? "": "disabled='disabled'" ,
					
					
					//untuk checkbox d_jaringan_pa_ya
					'che_d_jaringan_pa_ya1'				=> substr($rs->fields['d_jaringan_pa_ya'],0,1) == 1 ? "checked" : '',
					'che_d_jaringan_pa_ya2'				=> substr($rs->fields['d_jaringan_pa_ya'],1,1) == 1 ? "checked" : '',
					'dis_d_jaringan_pa_jml'			  => substr($rs->fields['d_jaringan_pa_ya'],1,1) == 1 ? "": "disabled='disabled'" ,

					//untuk checkbox d_resep
					'rad_d_resep1'				=> $rs->fields['d_resep'] == 1 ? "checked" : '',
					'rad_d_resep0'				=> $rs->fields['d_resep'] <> 1 ? "checked" : '',


					//untuk check box pada table bagian jawaban
					'che_d_jawaban1'		=> substr($rs->fields['d_jawaban'],0,1) == 1 ? "checked" : '',
					'che_d_jawaban2'		=> substr($rs->fields['d_jawaban'],1,1) == 1 ? "checked" : '',
					'che_d_jawaban3'		=> substr($rs->fields['d_jawaban'],2,1) == 1 ? "checked" : '',
					'che_d_jawaban4'		=> substr($rs->fields['d_jawaban'],3,1) == 1 ? "checked" : '',
					'che_d_jawaban5'		=> substr($rs->fields['d_jawaban'],4,1) == 1 ? "checked" : '',
					'che_d_jawaban6'		=> substr($rs->fields['d_jawaban'],5,1) == 1 ? "checked" : '',
					'che_d_jawaban7'		=> substr($rs->fields['d_jawaban'],6,1) == 1 ? "checked" : '',
					'che_d_jawaban8'		=> substr($rs->fields['d_jawaban'],7,1) == 1 ? "checked" : '',
					'che_d_jawaban9'		=> substr($rs->fields['d_jawaban'],8,1) == 1 ? "checked" : '',
					'che_d_jawaban10'		=> substr($rs->fields['d_jawaban'],9,1) == 1 ? "checked" : '',

					//untuk check box pada table bagian intervensi
					'che_d_intervensi1'		=> substr($rs->fields['d_intervensi'],0,1) == 1 ? "checked" : '',
					'che_d_intervensi2'		=> substr($rs->fields['d_intervensi'],1,1) == 1 ? "checked" : '',
					'che_d_intervensi3'		=> substr($rs->fields['d_intervensi'],2,1) == 1 ? "checked" : '',
					'che_d_intervensi4'		=> substr($rs->fields['d_intervensi'],3,1) == 1 ? "checked" : '',
					'che_d_intervensi5'		=> substr($rs->fields['d_intervensi'],4,1) == 1 ? "checked" : '',
					'che_d_intervensi6'		=> substr($rs->fields['d_intervensi'],5,1) == 1 ? "checked" : '',
					'che_d_intervensi7'		=> substr($rs->fields['d_intervensi'],6,1) == 1 ? "checked" : '',
					'che_d_intervensi8'		=> substr($rs->fields['d_intervensi'],7,1) == 1 ? "checked" : '',
					'che_d_intervensi9'		=> substr($rs->fields['d_intervensi'],8,1) == 1 ? "checked" : '',
					'che_d_intervensi10'	=> substr($rs->fields['d_intervensi'],9,1) == 1 ? "checked" : '',
					'che_d_intervensi11'	=> substr($rs->fields['d_intervensi'],10,1)== 1 ? "checked" : '',
					'che_d_intervensi12'	=> substr($rs->fields['d_intervensi'],11,1)== 1 ? "checked" : '',
					'che_d_intervensi13'	=> substr($rs->fields['d_intervensi'],12,1)== 1 ? "checked" : '',
					'che_d_intervensi14'	=> substr($rs->fields['d_intervensi'],13,1)== 1 ? "checked" : '',
					'che_d_intervensi15'	=> substr($rs->fields['d_intervensi'],14,1)== 1 ? "checked" : '',
					'che_d_intervensi16'	=> substr($rs->fields['d_intervensi'],15,1)== 1 ? "checked" : '',
					'che_d_intervensi17'	=> substr($rs->fields['d_intervensi'],16,1)== 1 ? "checked" : '',
					'che_d_intervensi18'	=> substr($rs->fields['d_intervensi'],17,1)== 1 ? "checked" : '',
					'che_d_intervensi19'	=> substr($rs->fields['d_intervensi'],18,1)== 1 ? "checked" : '',

					//untuk check box pada table bagian eval
					'che_d_eval1'		=> substr($rs->fields['d_eval'],0,1) == 1 ? "checked" : '',
					'che_d_eval2'		=> substr($rs->fields['d_eval'],1,1) == 1 ? "checked" : '',
					'che_d_eval3'		=> substr($rs->fields['d_eval'],2,1) == 1 ? "checked" : '',
					'che_d_eval4'		=> substr($rs->fields['d_eval'],3,1) == 1 ? "checked" : '',
					'che_d_eval5'		=> substr($rs->fields['d_eval'],4,1) == 1 ? "checked" : '',
					'che_d_eval6'		=> substr($rs->fields['d_eval'],5,1) == 1 ? "checked" : '',
					'che_d_eval7'		=> substr($rs->fields['d_eval'],6,1) == 1 ? "checked" : '',
					'che_d_eval8'		=> substr($rs->fields['d_eval'],7,1) == 1 ? "checked" : '',
					'che_d_eval9'		=> substr($rs->fields['d_eval'],8,1) == 1 ? "checked" : '',
					'che_d_eval10'	=> substr($rs->fields['d_eval'],9,1) == 1 ? "checked" : '',
					'che_d_eval11'	=> substr($rs->fields['d_eval'],10,1) == 1 ? "checked" : '',
					'che_d_eval12'	=> substr($rs->fields['d_eval'],11,1) == 1 ? "checked" : '',
					'che_d_eval13'	=> substr($rs->fields['d_eval'],12,1) == 1 ? "checked" : '',
					'che_d_eval14'	=> substr($rs->fields['d_eval'],13,1) == 1 ? "checked" : '',

					'dis_d_eval_oksigen'	 => substr($rs->fields['d_eval'],3,1) == 1 ? "": "disabled='disabled'" ,
					'dis_d_eval_inout'	 => substr($rs->fields['d_eval'],5,1) == 1 ? "": "disabled='disabled'" ,
					'dis_d_eval_suhu'		 => substr($rs->fields['d_eval'],13,1)== 1 ? "": "disabled='disabled'" ,
                    
                    //icep
                    'v_d_nadi_masuk_f'      => trim($this->get_var('d_nadi_masuk_f',$rs->fields['d_nadi_masuk_f'])),
                    'v_d_nadi_keluar_f'     => trim($this->get_var('d_nadi_keluar_f',$rs->fields['d_nadi_keluar_f'])),
                    'v_d_nafas_masuk_f'     => trim($this->get_var('d_nafas_masuk_f',$rs->fields['d_nafas_masuk_f'])),
                    'v_d_nafas_keluar_f'    => trim($this->get_var('d_nafas_keluar_f',$rs->fields['d_nafas_keluar_f'])),
                    'v_d_tekdarah_masuk'    => trim($this->get_var('d_tekdarah_masuk',$rs->fields['d_tekdarah_masuk'])),
                    'v_d_tekdarah_keluar'   => trim($this->get_var('d_tekdarah_keluar',$rs->fields['d_tekdarah_keluar'])),
			);
	
		
    $tpl->assign($data);
	
		$this->tpl=$tpl;  
   }/*}}}*/
		
	function sub_act_save($base)/*{{{*/
	{
		$regpid = @intval($this->get_var('regpid'));
		$data = $this->P;
	
		//	die();
		$cmd_dest = $this->get_var('cmd_to');
	
		
		if ($cmd_dest == 'pra_operasi1')
		{
			// ********************************************************************** //
			// ***********     UNTUK BAGIAN A PRA OPERASI I
			// ********************************************************************** //
			
			//untuk pengisian riwayat_penyakit
			$data['a_riwayat_penyakit'] = $data['a_riwayat_penyakit1'] <> '' ? '1' : '0' ;
			$data['a_riwayat_penyakit'].=	$data['a_riwayat_penyakit2'] <> '' ? '1' : '0' ;				
			$data['a_riwayat_penyakit'].=	$data['a_riwayat_penyakit3'] <> '' ? '1' : '0' ;
			$data['a_riwayat_penyakit'].=	$data['a_riwayat_penyakit4'] <> '' ? '1' : '0' ;

			if (	$data['a_riwayat_penyakit4'] == '' )
			{	//set null jika lainnya tidak dipilih
				$data['a_riwayat_penyakit_lain'] = 'null';
			}
	
			//untuk pengisian operasi
			if (	$data['a_riwayat_operasi'] == '0' )
			{	//set null jika  riwayat_operasi-nya tidak.no
				$data['a_riwayat_operasi_tindakan'] = 'null';
				$data['a_riwayat_operasi_rs'] = 'null';
				$data['a_riwayat_operasi_tahun'] = 'null';
			}
			
			//untuk pengisian Hasil Radiologi
			if (	$data['a_hasil_radiologi'] == '0' )
			{	//set null jika a_hasil_radiologi tidak dipilih
				$data['a_hasil_radiologi_ket'] = 'null';
			}
			
			$data['a_flag'] = '1';
			
		}
		elseif ($cmd_dest == 'pra_operasi2')
		{
		
			// ********************************************************************** //
			// ***********     UNTUK BAGIAN B PRA OPERASI II
			// ********************************************************************** //
	
			//untuk pengisian b_id_pasien
			$data['b_id_pasien'] = $data['b_id_pasien1'] <> '' ? '1' : '0' ;
			$data['b_id_pasien'].= $data['b_id_pasien2'] <> '' ? '1' : '0' ;				
			if (	$data['b_id_pasien1'] == '' )
			{	
				$data['b_id_pasien_r'] = 'null';
			}
			if (	$data['b_id_pasien2'] == '' )
			{	
				$data['b_id_pasien_ok'] = 'null';
			}
			
			//untuk pengisian b_alergi
			$data['b_alergi'] = $data['b_alergi1'] <> '' ? '1' : '0' ;
			$data['b_alergi'].= $data['b_alergi2'] <> '' ? '1' : '0' ;				
			if (	$data['b_alergi1'] == '' )
			{	
				$data['b_alergi_r'] = 'null';
			}
			if (	$data['b_alergi2'] == '' )
			{	
				$data['b_alergi_ok'] = 'null';
			}
			
			//untuk pengisian b_gelang_nama
			$data['b_gelang_nama'] = $data['b_gelang_nama1'] <> '' ? '1' : '0' ;
			$data['b_gelang_nama'].= $data['b_gelang_nama2'] <> '' ? '1' : '0' ;				
			if (	$data['b_gelang_nama1'] == '' )
			{	
				$data['b_gelang_nama_r'] = 'null';
			}
			if (	$data['b_gelang_nama2'] == '' )
			{	
				$data['b_gelang_nama_ok'] = 'null';
			}
			
			//untuk pengisian b_ttd_sio
			$data['b_ttd_sio'] = $data['b_ttd_sio1'] <> '' ? '1' : '0' ;
			$data['b_ttd_sio'].= $data['b_ttd_sio2'] <> '' ? '1' : '0' ;				
			if (	$data['b_ttd_sio1'] == '' )
			{	
				$data['b_ttd_sio_r'] = 'null';
			}
			if (	$data['b_ttd_sio2'] == '' )
			{	
				$data['b_ttd_sio_ok'] = 'null';
			}
			
			//untuk pengisian b_beri_premedikan
			$data['b_beri_premedikan'] = $data['b_beri_premedikan1'] <> '' ? '1' : '0' ;
			$data['b_beri_premedikan'].= $data['b_beri_premedikan2'] <> '' ? '1' : '0' ;				
			if (	$data['b_beri_premedikan1'] == '' )
			{	
				$data['b_beri_premedikan_r'] = 'null';
			}
			if (	$data['b_beri_premedikan2'] == '' )
			{	
				$data['b_beri_premedikan_ok'] = 'null';
			}
			
			//untuk pengisian b_makan_minum
			$data['b_makan_minum'] = $data['b_makan_minum1'] <> '' ? '1' : '0' ;
			$data['b_makan_minum'].= $data['b_makan_minum2'] <> '' ? '1' : '0' ;				
			if (	$data['b_makan_minum1'] == '' )
			{	
				$data['b_makan_minum_r'] = 'null';
			}
			if (	$data['b_makan_minum2'] == '' )
			{	
				$data['b_makan_minum_ok'] = 'null';
			}
			
			//untuk pengisian b_prostease
			$data['b_prostease'] = $data['b_prostease1'] <> '' ? '1' : '0' ;
			$data['b_prostease'].= $data['b_prostease2'] <> '' ? '1' : '0' ;				
			if (	$data['b_prostease1'] == '' )
			{	
				$data['b_prostease_r'] = 'null';
			}
			if (	$data['b_prostease2'] == '' )
			{	
				$data['b_prostease_ok'] = 'null';
			}
			
			//untuk pengisian b_penjepit
			$data['b_penjepit'] = $data['b_penjepit1'] <> '' ? '1' : '0' ;
			$data['b_penjepit'].= $data['b_penjepit2'] <> '' ? '1' : '0' ;				
			if (	$data['b_penjepit1'] == '' )
			{	
				$data['b_penjepit_r'] = 'null';
			}
			if (	$data['b_penjepit2'] == '' )
			{	
				$data['b_penjepit_ok'] = 'null';
			}
			
			//untuk pengisian b_status_pasien
			$data['b_status_pasien'] = $data['b_status_pasien1'] <> '' ? '1' : '0' ;
			$data['b_status_pasien'].= $data['b_status_pasien2'] <> '' ? '1' : '0' ;				
			if (	$data['b_status_pasien1'] == '' )
			{	
				$data['b_status_pasien_r'] = 'null';
			}
			if (	$data['b_status_pasien2'] == '' )
			{	
				$data['b_status_pasien_ok'] = 'null';
			}
			
			//untuk pengisian b_xray
			$data['b_xray'] = $data['b_xray1'] <> '' ? '1' : '0' ;
			$data['b_xray'].= $data['b_xray2'] <> '' ? '1' : '0' ;				
			if (	$data['b_xray1'] == '' )
			{	
				$data['b_xray_r'] = 'null';
			}
			if (	$data['b_xray2'] == '' )
			{	
				$data['b_xray_ok'] = 'null';
			}
	
			//untuk pengisian b_persiapan_kulit
			$data['b_persiapan_kulit'] = $data['b_persiapan_kulit1'] <> '' ? '1' : '0' ;
			$data['b_persiapan_kulit'].= $data['b_persiapan_kulit2'] <> '' ? '1' : '0' ;				
			if (	$data['b_persiapan_kulit1'] == '' )
			{	
				$data['b_persiapan_kulit_r'] = 'null';
			}
			if (	$data['b_persiapan_kulit2'] == '' )
			{	
				$data['b_persiapan_kulit_ok'] = 'null';
			}
			
	
			//untuk pengisian b_kandung_kemih
			$data['b_kandung_kemih'] = $data['b_kandung_kemih1'] <> '' ? '1' : '0' ;
			$data['b_kandung_kemih'].= $data['b_kandung_kemih2'] <> '' ? '1' : '0' ;				
			if (	$data['b_kandung_kemih1'] == '' )
			{	
				$data['b_kandung_kemih_r'] = 'null';
			}
			if (	$data['b_kandung_kemih2'] == '' )
			{	
				$data['b_kandung_kemih_ok'] = 'null';
			}
			
			//untuk pengisian b_persediaan_darah
			$data['b_persediaan_darah'] = $data['b_persediaan_darah1'] <> '' ? '1' : '0' ;
			$data['b_persediaan_darah'].= $data['b_persediaan_darah2'] <> '' ? '1' : '0' ;				
			if (	$data['b_persediaan_darah1'] == '' )
			{	
				$data['b_persediaan_darah_r'] = 'null';
			}
			if (	$data['b_persediaan_darah2'] == '' )
			{	
				$data['b_persediaan_darah_ok'] = 'null';
			}
			
			//untuk pengisian b_pend_kes
			$data['b_pend_kes'] = $data['b_pend_kes1'] <> '' ? '1' : '0' ;
			$data['b_pend_kes'].= $data['b_pend_kes2'] <> '' ? '1' : '0' ;				
			if (	$data['b_pend_kes1'] == '' )
			{	
				$data['b_pend_kes_r'] = 'null';
			}
			if (	$data['b_pend_kes2'] == '' )
			{	
				$data['b_pend_kes_ok'] = 'null';
			}								
			
			//untuk pengisian b_jawaban
			$data['b_jawaban'] = $data['b_jawaban1'] <> '' ? '1' : '0' ;
			$data['b_jawaban'].= $data['b_jawaban2'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban3'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban4'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban5'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban6'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban7'] <> '' ? '1' : '0' ;				
			$data['b_jawaban'].= $data['b_jawaban8'] <> '' ? '1' : '0' ;				

			//untuk pengisian b_jawaban_intervensi
			$data['b_jawaban_intervensi']  = $data['b_jawaban_intervensi1'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi2'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi3'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi4'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi5'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi6'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi7'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi8'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi9'] <> '' ? '1' : '0' ;
			$data['b_jawaban_intervensi'] .= $data['b_jawaban_intervensi10'] <> '' ? '1' : '0' ;

			//untuk pengisian b_jawaban_eval
			$data['b_jawaban_eval']  = $data['b_jawaban_eval1'] <> '' ? '1' : '0' ;
			$data['b_jawaban_eval'] .= $data['b_jawaban_eval2'] <> '' ? '1' : '0' ;
			$data['b_jawaban_eval'] .= $data['b_jawaban_eval3'] <> '' ? '1' : '0' ;
			$data['b_jawaban_eval'] .= $data['b_jawaban_eval4'] <> '' ? '1' : '0' ;
			$data['b_jawaban_eval'] .= $data['b_jawaban_eval5'] <> '' ? '1' : '0' ;

			if (	$data['b_jawaban_eval3'] <> 1 )
			{	
				$data['b_jawaban_eval_td'] = 'null';
				$data['b_jawaban_eval_n'] = 'null';
				$data['b_jawaban_eval_rr'] = 'null';
			}
			
			$data['b_flag'] = '1';
			
			$data['pra_perawat_ruangan'] = $this->get_var('pra_perawat_ruangan');
			$data['pra_perawat_kamar_operasi'] = $this->get_var('pra_perawat_kamar_operasi');

		}
		elseif ($cmd_dest == 'intra_operasi')
		{
			// ********************************************************************** //
			// ***********     UNTUK BAGIAN C INTRA OPERASI
			// ********************************************************************** //
			
			//untuk pengisian c_time
			$data['c_time'] = $data['c_time1'] <> '' ? '1' : '0' ;
			$data['c_time'].= $data['c_time2'] <> '' ? '1' : '0' ;				
			$data['c_time'].= $data['c_time3'] <> '' ? '1' : '0' ;		
			$data['c_time'].= $data['c_time4'] <> '' ? '1' : '0' ;		
			if (	$data['c_time1'] == '' )
			{	
				$data['c_mulai_anestesi'] = 'null';
			}
			if (	$data['c_time2'] == '' )
			{	
				$data['c_selesai_anestesi'] = 'null';
			}
			if (	$data['c_time3'] == '' )
			{	
				$data['c_mulai_pembedahan'] = 'null';
			}
			if (	$data['c_time4'] == '' )
			{	
				$data['c_selesai_pembedahan'] = 'null';
			}
			
			//untuk pengisian c_type_operasi
			$data['c_type_operasi'] = $data['c_type_operasi1'] <> '' ? '1' : '0' ;
			$data['c_type_operasi'].= $data['c_type_operasi2'] <> '' ? '1' : '0' ;				
			$data['c_type_operasi'].= $data['c_type_operasi3'] <> '' ? '1' : '0' ;		
			
			
			//untuk pengisian c_type_pembiusan
			$data['c_type_pembiusan'] = $data['c_type_pembiusan1'] <> '' ? '1' : '0' ;
			$data['c_type_pembiusan'].= $data['c_type_pembiusan2'] <> '' ? '1' : '0' ;				
			$data['c_type_pembiusan'].= $data['c_type_pembiusan3'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_kesadaran
			$data['c_kesadaran'] = $data['c_kesadaran1'] <> '' ? '1' : '0' ;
			$data['c_kesadaran'].= $data['c_kesadaran2'] <> '' ? '1' : '0' ;				
			$data['c_kesadaran'].= $data['c_kesadaran3'] <> '' ? '1' : '0' ;				
			if (	$data['c_kesadaran3'] == '' )
			{	
				$data['c_kesadaran_lain'] = 'null';
			}
	
			//untuk pengisian c_status_emosi
			$data['c_status_emosi'] = $data['c_status_emosi1'] <> '' ? '1' : '0' ;
			$data['c_status_emosi'].= $data['c_status_emosi2'] <> '' ? '1' : '0' ;				
			$data['c_status_emosi'].= $data['c_status_emosi3'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_posisi_ci
			$data['c_posisi_ci'] = $data['c_posisi_ci1'] <> '' ? '1' : '0' ;
			$data['c_posisi_ci'].= $data['c_posisi_ci2'] <> '' ? '1' : '0' ;				
			$data['c_posisi_ci'].= $data['c_posisi_ci3'] <> '' ? '1' : '0' ;				
			$data['c_posisi_ci'].= $data['c_posisi_ci4'] <> '' ? '1' : '0' ;				
			$data['c_posisi_ci'].= $data['c_posisi_ci5'] <> '' ? '1' : '0' ;			
			if (	$data['c_posisi_ci5'] == '' )
			{	
				$data['c_posisi_ci_lain'] = 'null';
			}
			
			//untuk pengisian c_jenis_operasi
			$data['c_jenis_operasi'] = $data['c_jenis_operasi1'] <> '' ? '1' : '0' ;
			$data['c_jenis_operasi'].= $data['c_jenis_operasi2'] <> '' ? '1' : '0' ;				
			$data['c_jenis_operasi'].= $data['c_jenis_operasi3'] <> '' ? '1' : '0' ;				
			$data['c_jenis_operasi'].= $data['c_jenis_operasi4'] <> '' ? '1' : '0' ;				
	
	
			//untuk pengisian c_posisi_operasi
			$data['c_posisi_operasi'] = $data['c_posisi_operasi1'] <> '' ? '1' : '0' ;
			$data['c_posisi_operasi'].= $data['c_posisi_operasi2'] <> '' ? '1' : '0' ;				
			$data['c_posisi_operasi'].= $data['c_posisi_operasi3'] <> '' ? '1' : '0' ;				
			$data['c_posisi_operasi'].= $data['c_posisi_operasi4'] <> '' ? '1' : '0' ;				
			$data['c_posisi_operasi'].= $data['c_posisi_operasi5'] <> '' ? '1' : '0' ;				
			if (	$data['c_posisi_operasi5'] == '' )
			{	
				$data['c_posisi_operasi_lain'] = 'null';
			}
	
			//untuk pengisian c_posisi_lengan
			$data['c_posisi_lengan'] = $data['c_posisi_lengan1'] <> '' ? '1' : '0' ;
			$data['c_posisi_lengan'].= $data['c_posisi_lengan2'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_kateter_urin
			$data['c_kateter_urin'] = $data['c_kateter_urin1'] <> '' ? '1' : '0' ;
			$data['c_kateter_urin'].= $data['c_kateter_urin2'] <> '' ? '1' : '0' ;				
			$data['c_kateter_urin'].= $data['c_kateter_urin3'] <> '' ? '1' : '0' ;				
			$data['c_kateter_urin'].= $data['c_kateter_urin4'] <> '' ? '1' : '0' ;				
			$data['c_kateter_urin'].= $data['c_kateter_urin5'] <> '' ? '1' : '0' ;				
			$data['c_kateter_urin'].= $data['c_kateter_urin6'] ;				
			if (	$data['c_kateter_urin4'] == '' )
			{	
				$data['c_kateter_pemasang'] = 'null';
			}
			//untuk pengisian c_kateter_urin6
			if (	$data['c_kateter_urin6'] == '0' )
			{	//set null jika  c_kateter_urin6-nya di NO
				$data['c_kateter_urin'] 		= '000000';
				$data['c_kateter_pemasang'] 		= 'null';
			}
	
			//untuk pengisian c_disinfeksi_kulit
			$data['c_disinfeksi_kulit'] = $data['c_disinfeksi_kulit1'] <> '' ? '1' : '0' ;
			$data['c_disinfeksi_kulit'].= $data['c_disinfeksi_kulit2'] <> '' ? '1' : '0' ;				
			$data['c_disinfeksi_kulit'].= $data['c_disinfeksi_kulit3'] <> '' ? '1' : '0' ;				
			$data['c_disinfeksi_kulit'].= $data['c_disinfeksi_kulit4'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_insisi_kulit
			$data['c_insisi_kulit'] = $data['c_insisi_kulit1'] <> '' ? '1' : '0' ;
			$data['c_insisi_kulit'].= $data['c_insisi_kulit2'] <> '' ? '1' : '0' ;				
			$data['c_insisi_kulit'].= $data['c_insisi_kulit3'] <> '' ? '1' : '0' ;				
			if (	$data['c_insisi_kulit3'] == '' )
			{	
				$data['c_insisi_kulit_lain'] = 'null';
			}
			
			//untuk pengisian c_posisi_alat_bantu
			$data['c_posisi_alat_bantu'] = $data['c_posisi_alat_bantu1'] <> '' ? '1' : '0' ;
			$data['c_posisi_alat_bantu'].= $data['c_posisi_alat_bantu2'] <> '' ? '1' : '0' ;				
			$data['c_posisi_alat_bantu'].= $data['c_posisi_alat_bantu3'] <> '' ? '1' : '0' ;				
			if (	$data['c_posisi_alat_bantu3'] == '' )
			{	
				$data['c_posisi_alat_bantu_lain'] = 'null';
			}
			
			//untuk pengisian c_diatermi
			$data['c_diatermi'] = $data['c_diatermi1'] <> '' ? '1' : '0' ;
			$data['c_diatermi'].= $data['c_diatermi2'] <> '' ? '1' : '0' ;				
			$data['c_diatermi'].= $data['c_diatermi3'] <> '' ? '1' : '0' ;				
			$data['c_diatermi'].= $data['c_diatermi4'];				
			//untuk pengisian c_diatermi
			if (	$data['c_diatermi4'] == '0' )
			{	//set null jika  c_diatermi-nya di NO
				$data['c_diatermi'] 		= '0000';
			}
	
			//untuk pengisian c_lokasi_netral
			$data['c_lokasi_netral'] = $data['c_lokasi_netral1'] <> '' ? '1' : '0' ;
			$data['c_lokasi_netral'].= $data['c_lokasi_netral2'] <> '' ? '1' : '0' ;				
			$data['c_lokasi_netral'].= $data['c_lokasi_netral3'] <> '' ? '1' : '0' ;				
			$data['c_lokasi_netral'].= $data['c_lokasi_netral4'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_pemeriksa_seblm_op
			$data['c_pemeriksa_seblm_op'] = $data['c_pemeriksa_seblm_op1'] <> '' ? '1' : '0' ;
			$data['c_pemeriksa_seblm_op'].= $data['c_pemeriksa_seblm_op2'] <> '' ? '1' : '0' ;				
			$data['c_pemeriksa_seblm_op'].= $data['c_pemeriksa_seblm_op3'] <> '' ? '1' : '0' ;				
			if (	$data['c_pemeriksa_seblm_op3'] == '' )
			{	
				$data['c_pemeriksa_seblm_op_lain'] = 'null';
			}
			
			//untuk pengisian c_pemeriksa_sesdh_op
			$data['c_pemeriksa_sesdh_op'] = $data['c_pemeriksa_sesdh_op1'] <> '' ? '1' : '0' ;
			$data['c_pemeriksa_sesdh_op'].= $data['c_pemeriksa_sesdh_op2'] <> '' ? '1' : '0' ;				
			$data['c_pemeriksa_sesdh_op'].= $data['c_pemeriksa_sesdh_op3'] <> '' ? '1' : '0' ;				
			if (	$data['c_pemeriksa_sesdh_op3'] == '' )
			{	
				$data['c_pemeriksa_sesdh_op_lain'] = 'null';
			}
	
			//untuk pengisian c_kode_unit
			$data['c_kode_unit'] = $data['c_kode_unit1'] <> '' ? '1' : '0' ;
			$data['c_kode_unit'].= $data['c_kode_unit2'] <> '' ? '1' : '0' ;				
			$data['c_kode_unit'].= $data['c_kode_unit3'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_unit_pemanas
			if (	$data['c_unit_pemanas'] == '0' )
			{	//set null jika  c_unit_pemanas-nya di NO
				$data['c_unit_pemanas_kode'] 		= 'null';
				$data['c_unit_pemanas_temp'] 		= 'null';
				$data['c_unit_pemanas_mulai'] 	= 'null';
				$data['c_unit_pemanas_selesai'] = 'null';
			}
	
	
			//untuk pengisian c_tourniquet
			$data['c_tourniquet'].= $data['c_tourniquet1'] <> '' ? '1' : '0' ;				
			$data['c_tourniquet'].= $data['c_tourniquet2'] <> '' ? '1' : '0' ;				
			if (	$data['c_tourniquet1'] == '' )
			{	
				$data['c_tourniquet_lengan_mulai'] = 'null';
				$data['c_tourniquet_lengan_selesai'] = 'null';
				$data['c_tourniquet_lengan_tek'] = 'null';
			}
			if (	$data['c_tourniquet2'] == '' )
			{	
				$data['c_tourniquet_kaki_mulai'] = 'null';
				$data['c_tourniquet_kaki_selesai'] = 'null';
				$data['c_tourniquet_kaki_tek'] = 'null';
			}
			
	
			//untuk pengisian c_implant_yn
			if (	$data['c_implant_yn'] == '0' )
			{	//set null jika  c_implant_yn-nya di NO
				$data['c_implant_jenis'] 		= 'null';
				$data['c_implant_lokasi'] 		= 'null';
			}
			
			//untuk pengisian c_drain_yn
			if (	$data['c_drain_yn'] == '0' )
			{	//set null jika  c_drain_yn-nya di NO
				$data['c_drain_jenis1'] 		= 'null';
				$data['c_drain_lokasi1'] 		= 'null';
				$data['c_drain_jenis2'] 		= 'null';
				$data['c_drain_lokasi2'] 		= 'null';
			}
			
			//untuk pengisian c_irigasi_luka_yn
			if (	$data['c_irigasi_luka_yn'] == '0' )
			{	//set null jika  c_irigasi_luka_yn-nya di NO
				$data['c_irigasi_luka'] 		= '0000';
				$data['c_irigasi_luka_jenis_lain'] 		= 'null';
			}
			else
			{
					//untuk pengisian c_irigasi_luka
					$data['c_irigasi_luka'] = $data['c_irigasi_luka1'] <> '' ? '1' : '0' ;
					$data['c_irigasi_luka'].= $data['c_irigasi_luka2'] <> '' ? '1' : '0' ;				
					$data['c_irigasi_luka'].= $data['c_irigasi_luka3'] <> '' ? '1' : '0' ;				
					$data['c_irigasi_luka'].= $data['c_irigasi_luka4'] <> '' ? '1' : '0' ;				
			}
			
	
			//untuk pengisian c_tampon_yn
			if (	$data['c_tampon_yn'] == '0' )
			{	//set null jika  c_tampon_yn-nya di NO
				$data['c_tampon'] 		= '0000';
				$data['c_tampon_lokasi'] 		= 'null';
				$data['c_tampon_jumlah'] 		= 'null';
			}
			else
			{
					//untuk pengisian c_tampon_yn
					$data['c_tampon'] = $data['c_tampon1'] <> '' ? '1' : '0' ;
					$data['c_tampon'].= $data['c_tampon2'] <> '' ? '1' : '0' ;		
					if (	$data['c_tampon2'] == '' )
					{	
						$data['dis_c_tampon_jumlah'] = 'null';
					}
	
			}
	
			//untuk pengisian c_spesimen
			$data['c_spesimen'] = $data['c_spesimen1'] <> '' ? '1' : '0' ;
			$data['c_spesimen'].= $data['c_spesimen2'] <> '' ? '1' : '0' ;				
			if (	$data['c_spesimen1'] == '' )
			{	
				$data['c_spesimen_histology'] = 'null';
			}
			if (	$data['c_spesimen2'] == '' )
			{	
				$data['c_spesimen_cystology'] = 'null';
			}

			//untuk pengisian c_jawaban
			$data['c_jawaban'] = $data['c_jawaban1'] <> '' ? '1' : '0' ;
			$data['c_jawaban'].= $data['c_jawaban2'] <> '' ? '1' : '0' ;				
			$data['c_jawaban'].= $data['c_jawaban3'] <> '' ? '1' : '0' ;				
			$data['c_jawaban'].= $data['c_jawaban4'] <> '' ? '1' : '0' ;				
			$data['c_jawaban'].= $data['c_jawaban5'] <> '' ? '1' : '0' ;				
			$data['c_jawaban'].= $data['c_jawaban6'] <> '' ? '1' : '0' ;				
			$data['c_jawaban'].= $data['c_jawaban7'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian c_intervensi
			$data['c_intervensi'] = $data['c_intervensi1']  <> '' ? '1' : '0' ;
			$data['c_intervensi'].= $data['c_intervensi2']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi3']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi4']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi5']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi6']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi7']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi8']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi9']  <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi10'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi11'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi12'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi13'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi14'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi15'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi16'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi17'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi18'] <> '' ? '1' : '0' ;				
			$data['c_intervensi'].= $data['c_intervensi19'] <> '' ? '1' : '0' ;				


			//untuk pengisian c_eval
			$data['c_eval'] = $data['c_eval1']  <> '' ? '1' : '0' ;
			$data['c_eval'].= $data['c_eval2']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval3']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval4']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval5']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval6']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval7']  <> '' ? '1' : '0' ;				
			$data['c_eval'].= $data['c_eval8']  <> '' ? '1' : '0' ;				

			if ($data['c_eval5'] <> 1)
				$data['c_eval_ket'] = 'null';
	
			if ($data['c_eval8'] <> 1)
				$data['c_eval_suhu'] = 'null';

			$data['c_flag'] = '1';
			
			$data['int_perawat_instrumen'] = $this->get_var('int_perawat_instrumen');
			$data['int_perawat_sirkuler'] = $this->get_var('int_perawat_sirkuler');
			
		}
		
		elseif ($cmd_dest == 'pasca_operasi')
		{
			// ********************************************************************** //
			// ***********     UNTUK BAGIAN D PASCA OPERASI
			// ********************************************************************** //
			
			$data['pas_perawat_ruangan'] = $this->get_var('pas_ruangan');
			$data['pas_perawat_ruang_pemulihan'] = $this->get_var('pas_ruang_pemulihan');
			
			//untuk pengisian d_ruang_pemulihan
			if (	$data['d_ruang_pemulihan'] == 1 )
			{	
				$data['d_ruang_pemulihan_tidak'] = '000';
				$data['d_ruang_pemulihan_ruang'] = 'null';
				$data['d_ruang_pemulihan_lain'] = 'null';
			}
			else
			{	
				$data['d_ruang_pemulihan_masuk'] = 'null';
				$data['d_ruang_pemulihan_keluar'] = 'null';
				
				//untuk pengisian d_ruang_pemulihan_tidak
				$data['d_ruang_pemulihan_tidak'] = $data['d_ruang_pemulihan_tidak1'] <> '' ? '1' : '0' ;
				$data['d_ruang_pemulihan_tidak'].= $data['d_ruang_pemulihan_tidak2'] <> '' ? '1' : '0' ;				
				$data['d_ruang_pemulihan_tidak'].= $data['d_ruang_pemulihan_tidak3'] <> '' ? '1' : '0' ;		
				if (	$data['d_ruang_pemulihan_tidak1'] == '' )
				{	
					$data['d_ruang_pemulihan_ruang'] = 'null';
				}
				if (	$data['d_ruang_pemulihan_tidak3'] == '' )
				{	
					$data['d_ruang_pemulihan_lain'] = 'null';
				}

			}
			
			//untuk pengisian d_kesadaran
			$data['d_kesadaran'] = $data['d_kesadaran1'] <> '' ? '1' : '0' ;
			$data['d_kesadaran'].= $data['d_kesadaran2'] <> '' ? '1' : '0' ;				
			$data['d_kesadaran'].= $data['d_kesadaran3'] <> '' ? '1' : '0' ;				
			$data['d_kesadaran'].= $data['d_kesadaran4'] <> '' ? '1' : '0' ;				
			$data['d_kesadaran'].= $data['d_kesadaran5'] <> '' ? '1' : '0' ;				

			//untuk pengisian d_jalan_nafas
			$data['d_jalan_nafas'] = $data['d_jalan_nafas1'] <> '' ? '1' : '0' ;
			$data['d_jalan_nafas'].= $data['d_jalan_nafas2'] <> '' ? '1' : '0' ;				
			$data['d_jalan_nafas'].= $data['d_jalan_nafas3'] <> '' ? '1' : '0' ;				
			if (	$data['d_jalan_nafas3'] == '' )
			{	
				$data['d_jalan_nafas_o2'] = 'null';
			}
	
			//untuk pengisian d_kulit_datang
			$data['d_kulit_datang'] = $data['d_kulit_datang1'] <> '' ? '1' : '0' ;
			$data['d_kulit_datang'].= $data['d_kulit_datang2'] <> '' ? '1' : '0' ;				
			$data['d_kulit_datang'].= $data['d_kulit_datang3'] <> '' ? '1' : '0' ;				
			if (	$data['d_kulit_datang3'] == '' )
			{	
				$data['d_kulit_datang_lain'] = 'null';
			}
	
			//untuk pengisian d_kulit_keluar
			$data['d_kulit_keluar'] = $data['d_kulit_keluar1'] <> '' ? '1' : '0' ;
			$data['d_kulit_keluar'].= $data['d_kulit_keluar2'] <> '' ? '1' : '0' ;				
			$data['d_kulit_keluar'].= $data['d_kulit_keluar3'] <> '' ? '1' : '0' ;				
			if (	$data['d_kulit_keluar3'] == '' )
			{	
				$data['d_kulit_keluar_lain'] = 'null';
			}
	
			//untuk pengisian d_sirkulasi
			$data['d_sirkulasi'] = $data['d_sirkulasi1'] <> '' ? '1' : '0' ;
			$data['d_sirkulasi'].= $data['d_sirkulasi2'] <> '' ? '1' : '0' ;				

			//untuk pengisian d_posisi_pasien
			$data['d_posisi_pasien'] = $data['d_posisi_pasien1'] <> '' ? '1' : '0' ;
			$data['d_posisi_pasien'].= $data['d_posisi_pasien2'] <> '' ? '1' : '0' ;				
			$data['d_posisi_pasien'].= $data['d_posisi_pasien3'] <> '' ? '1' : '0' ;				
			if (	$data['d_posisi_pasien3'] == '' )
			{	
				$data['d_posisi_pasien_lain'] = 'null';
			}

			if (	$data['d_perdarahan'] == '0' )
			{	
				$data['d_perdarahan_cc'] = 'null';
				$data['d_perdarahan_lokasi'] = 'null';
			}
	
			//untuk pengisian d_jaringan_pa
			if (	$data['d_jaringan_pa'] == '0' )
			{	
				$data['d_jaringan_pa_ya'] = '00';
				$data['d_jaringan_pa_jml'] = 'null';
			}
			else
			{
				$data['d_jaringan_pa_ya'] = $data['d_jaringan_pa_ya1'] <> '' ? '1' : '0' ;
				$data['d_jaringan_pa_ya'].= 	$data['d_jaringan_pa_ya2'] <> '' ? '1' : '0' ;			
				
				if ($data['d_jaringan_pa_ya2'] <> '1')
						$data['d_jaringan_pa_jml'] = 'null';
	
			}
			

			//untuk pengisian d_jawaban
			$data['d_jawaban'] = $data['d_jawaban1'] <> '' ? '1' : '0' ;
			$data['d_jawaban'].= $data['d_jawaban2'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban3'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban4'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban5'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban6'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban7'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban8'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban9'] <> '' ? '1' : '0' ;				
			$data['d_jawaban'].= $data['d_jawaban10'] <> '' ? '1' : '0' ;				
	
			//untuk pengisian d_intervensi
			$data['d_intervensi'] = $data['d_intervensi1']  <> '' ? '1' : '0' ;
			$data['d_intervensi'].= $data['d_intervensi2']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi3']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi4']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi5']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi6']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi7']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi8']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi9']  <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi10'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi11'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi12'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi13'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi14'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi15'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi16'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi17'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi18'] <> '' ? '1' : '0' ;				
			$data['d_intervensi'].= $data['d_intervensi19'] <> '' ? '1' : '0' ;				


			//untuk pengisian d_eval
			$data['d_eval'] = $data['d_eval1']  <> '' ? '1' : '0' ;
			$data['d_eval'].= $data['d_eval2']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval3']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval4']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval5']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval6']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval7']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval8']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval9']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval10']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval11']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval12']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval13']  <> '' ? '1' : '0' ;				
			$data['d_eval'].= $data['d_eval14']  <> '' ? '1' : '0' ;				

			if (	$data['d_eval4'] <> 1 )
			{	
				$data['d_eval_oksigen'] = 'null';
			}
			if (	$data['d_eval6'] <> 1 )
			{	
				$data['d_eval_input'] 	= 'null';
				$data['d_eval_output'] = 'null';
			}
			if (	$data['d_eval14'] <> 1 )
			{	
				$data['d_eval_suhu'] = 'null';
			}

			//untuk pengisian c_kxxxxxxxx
			$data['c_kxxxxxxxx'] = $data['c_kxxxxxxxx1'] <> '' ? '1' : '0' ;
			$data['c_kxxxxxxxx'].= $data['c_kxxxxxxxx2'] <> '' ? '1' : '0' ;				
			$data['c_kxxxxxxxx'].= $data['c_kxxxxxxxx3'] <> '' ? '1' : '0' ;				
			if (	$data['c_kxxxxxxxx3'] == '' )
			{	
				$data['c_kesadaran_lain'] = 'null';
			}
	
			$data['d_flag'] = '1';

		}
		

			
        elseif ($cmd_dest == 'form_operation_notes')
		{
			// ********************************************************************** //
			// ***********     UNTUK BAGIAN K OPERATION NOTES BY ICEP 11/11/2011
			// ********************************************************************** //
            
            //untuk data perawat instrument
            $data['k_perawat_instrument'] = $this->get_var('k_perawat_instrument');
            //jam mulai operasi
            $data['k_mulai_operasi'] = $this->get_var('k_mulai_operasi');
            //jam selesai operasi
            $data['k_selesai_operasi'] = $this->get_var('k_selesai_operasi');
            //diagnosa preoperasi
            $data['k_diagnosa_preoperasi'] = $this->get_var('k_diagnosa_preoperasi');
            //diagnosa post operasi
            $data['k_diagnosa_postoperasi'] = $this->get_var('k_diagnosa_postoperasi');
            //untuk pengisian k_type_pembiusan
			$data['k_type_pembiusan'] = $this->get_var('k_type_pembiusan');
            //untuk pengisian k_bahan_dikirim
			$data['k_bahan_dikirim'] = $this->get_var('k_bahan_dikirim');
            //jenis bahan
            $data['k_jenis_bahan'] = $this->get_var('k_jenis_bahan');
            //kultur
            $data['k_kultur'] = $this->get_var('k_kultur');
            //emergency
            $data['k_emergency'] = $this->get_var('k_emergency');
            //tindakan
            $data['k_tindakan'] = $this->get_var('k_tindakan');
            //findings
            $data['k_findings'] = $this->get_var('k_findings');
            //procedure
            $data['k_procedure'] = $this->get_var('k_procedure');
            //closure
            $data['k_closure'] = $this->get_var('k_closure');
            
            //update flasgnya
            $data['k_flag'] = '1';
            
            //die('block disini dulu yah');
        }
		
	
		
	//			die('block disini dulu yah');
		//update tanggal dan perubahnya
		$data['regpid'] = $regpid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$data['modify_time'] = date('Y-m-d H:i:s'); 
	
		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT pid FROM regpatient WHERE regpid = ". $regpid ;
		$rs  = $base->dbQuery($sql);
		$pid = $rs->fields['pid'];
	
		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
		$rs  = $base->dbQuery($sql);
	
		if ($rs->EOF)
		{
			$data['create_id']   = $_SESSION['userdata']->pid;
			$data['create_time'] = date('Y-m-d H:i:s');
			$data['dkid'] = $base->dbGetOne("SELECT NEXTVAL('dok_keperawatan_dkid_seq')");
			$sql = $base->db->getInsertSQL($rs, $data);
		}
		else
		{
			$sql = $base->db->getUpdateSQL($rs, $data);
		}
		
		$ok = true;
		$base->db->begintrans();
	
		//print_r($sql);
		$ok = $base->dbQuery($sql);
		
	
		if(!$ok) 
			$base->db->rollbacktrans();
		else 
			$base->db->committrans();   
		
		//die();
		$this->redirect('?mod=dok_keperawatan_frame&cmd='.$cmd_dest.'&regpid='.$regpid.'&pid='.$pid.'&var_be=0&'.MYSID);	
  }/*}}}*/
		
	function check_mode($dkid,$tpl, $edit_mode, $cmd_location)/*{{{*/
	{	
			// View only brarti ga ada aksi apa2, cuma liat2 data dowang
			$viewonly = $this->get_var('viewonly','no');
			
			//cek apakah tampilkan dalam mode edit atau mode read
			if ($edit_mode == 0)
			{
					$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')"> &nbsp;&nbsp;
								<input type="button" name="button5" value="Delete"  class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd=delete_data&id_loc='.$cmd_location.'&dkid='.$dkid.'&regpid={VREGPID}&pid={VPID}&{SID}\')">';
					if($viewonly=='yes') $v_button='';
					
					switch($cmd_location)
					{
						case 'laporan_operasi' 				:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
						case 'operasi_nursing_notes' 		:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
						case 'form_post_anaesthesia_recovery' :	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
						case 'form_recovery_room_events' 	:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
						case 'form_operating_report' 		:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
						case 'laporan_persalinan' 		:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;

						//tambah icep 11/8/2011
                        case 'form_operation_notes' 		:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')">';
																break;
                        //end nambah icep

						default								:	$v_button = '<input type="button" name="button5" value="Edit" 		class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd='.$cmd_location.'&regpid={VREGPID}&pid={VPID}&edit_mode=1&{SID}\')"> &nbsp;&nbsp;
								<input type="button" name="button5" value="Delete"  class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd=delete_data&id_loc='.$cmd_location.'&dkid='.$dkid.'&regpid={VREGPID}&pid={VPID}&{SID}\')">';
																break;
					}
					if($viewonly=='yes') $v_button='';					
					
					$tpl->assign(array(
						'text_mode'	=> 	'disabled',			
						'check_mode'	=> 	
								' onclick="javascript:if(this.checked==true) 
								{
									this.checked=false;
								}
								else
								{
									this.checked=true
								} "',

						'radio_mode'	=> 	'disabled',
						'check_mode'	=> 	'disabled',
						'v_button'		=> $v_button,
					));			
			}
			else
			{
					$v_button = '<input name="button" type="submit" class="buttons" value="{Simpan}">';
					if($viewonly=='yes') $v_button='';
					$tpl->assign(array(
						'text_mode'		=> 	'&nbsp;',			
						'check_mode'	=> 	'&nbsp;',
						'v_button'		=>  $v_button,
						'radio_mode'	=> 	'&nbsp;',	
					));			
			}
			
			return $tpl;
					
	
  }/*}}}*/
		
	function sub_delete_data($base)/*{{{*/
	{	
	
			$regpid = @intval($this->get_var('regpid'));
			$id_loc = $this->get_var('id_loc');
			$pid		=	intval($this->get_var('pid'));
			$dkid		=	intval($this->get_var('dkid'),'');
			
			
			$idpage = '';
			
			if ($id_loc ==  'pra_operasi1') 			$idpage = 'a';
			elseif ($id_loc ==  'pra_operasi2') 	$idpage = 'b';
			elseif ($id_loc ==  'intra_operasi')	$idpage = 'c';
			elseif ($id_loc ==  'pasca_operasi') 	$idpage = 'd';

			
			if ($dkid <> '' || $idpage <> '')
			{
				
				
				$sql_cond = '';
				if($idpage == 'c')
					$sql_cond = " AND a.attname not like 'create_id' AND a.attname not like 'create_time'";
				elseif($idpage == 'd')
					$sql_cond = " AND a.attname not like 'dkid'";
				
				$sql_col = "SELECT a.attname FROM pg_class c, pg_attribute a, pg_type t
				 WHERE c.relname = 'dok_keperawatan' AND a.attnum > 0
				 AND a.attrelid = c.oid AND a.attname like '{$idpage}_%'
				 AND a.atttypid = t.oid {$sql_cond} 
				 ORDER BY a.attnum ";
				$rs_col = $base->dbQuery($sql_col);
				
				//jika a maka set null seluruh data yang dimulai kolom 
				$sql_null = '';
				while (!$rs_col->EOF)
				{
					if ($sql_null == '')
						$sql_null = "UPDATE dok_keperawatan SET ";
					else
						$sql_null .= ', ';

					$sql_null .= " {$rs_col->fields['attname']} = null ";
									
					$rs_col->moveNext();
				}
				
				$sql_null .= " WHERE dkid = " . $dkid;
				print_r($sql_null);
				$rs_null = $base->dbQuery($sql_null);
				
			}

		$this->redirect('?mod=dok_keperawatan_frame&cmd='.$id_loc.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID);
			
			

	}/*}}}*/
	
	
	function sub_laporan_operasi($base)/*{{{*/
	{
		
        $tpl = $base->_get_tpl('laporan_operasi.html');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$viewonly = $this->get_var('viewonly');
		$edit_mode = $this->get_var('edit_mode', 0);
				
		$sql = "SELECT
						dkid, e_flag, rb_bladder_catheterised, c_skin_inc_pfannensteil
						, c_skin_inc_midline, c_uterus, uterus
						, c_fallopian_tubes, fallopian_tubes, c_ovaries
						, ovaries, c_fetus_cephalic, c_fetus_breech
						, c_fetus_transverse, c_delivered_by_fundal_pressure
						, c_delivered_by_fundal_forceps, c_delivered_by_fundal_breech_extraction
						, c_delivered_by_fundal_vacuum, baby_body_weight, baby_body_length
						, baby_body_lkpl, baby_body_ldada, apgar_score_1, apgar_score_5
						, apgar_score_10, liquor_clear, liquor_meconium, liquor_moderate
						, liquor_thick, placenta_upper_segment_ant, placenta_upper_segment_post
						, placenta_praevia_ant, placenta_praevia_post, placenta_type
						, bladder, bowels, c_complication, complication_nil
						, estimated_blood_loss_mls, c_bilateral_tubal_ligation
						, doc_procedure, procedure_signature, r_uterus, c_uterus_monovryl
						, c_uterus_vicryl, c_uterus_chromil, uterus_size, c_peritoneu_not_closed
						, c_peritoneu_closed, peritoneu, c_rectus_sheath_monocryl
						, c_rectus_sheath_vicryl, c_rectus_sheath_cromit, rectus_sheath_size
						, c_subcutaneous_fat_monocryl, c_subcutaneous_fat_vicryl
						, c_subcutaneous_fat_catgut, subcutaneous, c_skin_monocryl
						, c_skin_vicryl, skin_size, c_skin_stapler, doc_closure
						, closure_signature, postoperative_management_description
						, doc_postoperative, postoperative_signature, dkid, baby_gender 
				FROM dok_keperawatan a
				WHERE a.regpid=$regpid";
		$rs = $base->dbQuery($sql);
				
		if($viewonly=='no')
		{
			/*
			if($edit_mode==0) {
				$text_mode = 'disabled';
				$v_button = '<input type="button" name="button" value="Edit" class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd=laporan_operasi&regpid='.$regpid.'&pid='.$pid.'&viewonly=no&edit_mode=1&'.MYSID.'\')">';
			} else  {
				$text_mode = '';
				$v_button = '<input name="button" type="submit" class="buttons" value="Submit">';
			}
			*/
			$text_mode = '';
			$v_button = '<input name="button" type="submit" class="buttons" value="Submit">';
			
			$tpl->assign(array('v_button'=>$v_button,'text_mode'=>$text_mode));
		}
		else
		{
			$text_mode = 'disabled';
			$tpl->assign(array('v_button'=>'','text_mode'=>$text_mode));
		}
		
		//jika flag masih kosong maka langsung di set mode nya menjadi 1
		if ( $rs->fields['e_flag'] == '1' )
			$edit_mode  = $this->get_var('edit_mode',0);
		else
			$edit_mode  = 1;
		
		//ambil nilai dkid-nya (jika ada)
		$dkid = $rs->fields['dkid'];		
		$tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'laporan_operasi');
		
		#$tpl = $this->check_mode($dkid , $rs->fields['dkid'], $edit_mode, 'laporan_operasi');
		
		if($rs->fields['rb_bladder_catheterised']=='y') {
			$vrb_bladder_catheterised_y = 'checked';
			$vrb_bladder_catheterised_n = '';
		} else {
			$vrb_bladder_catheterised_y = '';
			$vrb_bladder_catheterised_n = 'checked';
		}
		
		if($rs->fields['r_uterus']=='1') {
			$vr_uterus_1 = 'checked';
			$vr_uterus_2 = '';
		} else {
			$vr_uterus_1 = '';
			$vr_uterus_2 = 'checked';
		}
		
		 $sqd = "SELECT nama,pid FROM list_dokter order by nama";
		 $rd1 = $base->dbQuery($sqd);
		 $rd2 = $base->dbQuery($sqd);
		 $rd3 = $base->dbQuery($sqd);
		 
		 $rs->fields['doc_procedure'] = ($rs->fields['doc_procedure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_procedure'];
		 $rs->fields['doc_closure'] = ($rs->fields['doc_closure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_closure'];
		 $rs->fields['doc_postoperative'] = ($rs->fields['doc_postoperative']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_postoperative'];
		 
		 $dr_procedure = $rd1->getMenu2('doc_procedure', $rs->fields['doc_procedure'], true, false, 0, 'class="textbox" {text_mode}');
		 $dr_closure = $rd2->getMenu2('doc_closure', $rs->fields['doc_closure'], true, false, 0, 'class="textbox" {text_mode}');
		 $dr_postoperative_management = $rd3->getMenu2('doc_postoperative', $rs->fields['doc_postoperative'], true, false, 0, 'class="textbox" {text_mode}');
		 
		 // baby gender
		 if($rs->fields['baby_gender']=='m') {
		 	$vbaby_gender_m = 'checked';
			$vbaby_gender_f = '';
		 } else {
		 	$vbaby_gender_m = '';
			$vbaby_gender_f = 'checked';
		 }
		
		$tpl->assign(array(
			'vrb_bladder_catheterised_y'	=>	$vrb_bladder_catheterised_y,
			'vrb_bladder_catheterised_n'	=>	$vrb_bladder_catheterised_n,
			'vbladder'						=>	$rs->fields['bladder'],
			'vc_skin_inc_pfannensteil'		=>	($rs->fields['c_skin_inc_pfannensteil']==1)?'checked':'',
			'vc_skin_inc_midline'			=>	($rs->fields['c_skin_inc_midline']==1)?'checked':'',
			'vbowels'						=>	$rs->fields['bowels'],
			'vc_uterus'						=>	($rs->fields['c_uterus']==1)?'checked':'',
			'vuterus'						=>	$rs->fields['uterus'],
			'vc_complication'				=>	($rs->fields['c_complication']==1)?'checked':'',
			'complication_nil'				=>	$rs->fields['complication_nil'],
			'vc_fallopian_tubes'			=>	($rs->fields['c_fallopian_tubes']==1)?'checked':'',
			'vfallopian_tubes'				=>	$rs->fields['fallopian_tubes'],
			'estimated_blood_loss_mls'		=>	$rs->fields['estimated_blood_loss_mls'],
			'vc_ovaries'					=>	($rs->fields['c_ovaries']==1)?'checked':'',
			'vovaries'						=>	$rs->fields['ovaries'],
			'vc_bilateral_tubal_ligation'	=>	($rs->fields['c_bilateral_tubal_ligation']==1)?'checked':'',
			'vc_fetus_cephalic'				=>	($rs->fields['c_fetus_cephalic']==1)?'checked':'',
			'vc_fetus_breech'				=>	($rs->fields['c_fetus_breech']==1)?'checked':'',
			'vc_fetus_transverse'			=>	($rs->fields['c_fetus_transverse']==1)?'checked':'',
			'vc_delivered_by_fundal_pressure'	=>	($rs->fields['c_delivered_by_fundal_pressure']==1)?'checked':'',
			'vc_delivered_by_fundal_forceps'	=>	($rs->fields['c_delivered_by_fundal_forceps']==1)?'checked':'',
			'vc_delivered_by_fundal_breech_extraction'	=>	($rs->fields['c_delivered_by_fundal_breech_extraction']==1)?'checked':'',
			'vc_delivered_by_fundal_vacuum'		=>	($rs->fields['c_delivered_by_fundal_vacuum']==1)?'checked':'',
			'vbaby_body_weight'				=>	$rs->fields['baby_body_weight'],
			'vbaby_body_length'				=>	$rs->fields['baby_body_length'],
			'vbaby_body_lkpl'				=>	$rs->fields['baby_body_lkpl'],
			'vbaby_body_ldada'				=>	$rs->fields['baby_body_ldada'],
			'apgar_score_1'					=>	$rs->fields['apgar_score_1'],
			'apgar_score_5'					=>	$rs->fields['apgar_score_5'],
			'apgar_score_10'				=>	$rs->fields['apgar_score_10'],
			'vc_liquor_clear'				=>	($rs->fields['liquor_clear']==1)?'checked':'',
			'vc_liquor_meconium'			=>	($rs->fields['liquor_meconium']==1)?'checked':'',
			'vc_liquor_moderate'			=>	($rs->fields['liquor_moderate']==1)?'checked':'',
			'vc_liquor_thick'				=>	($rs->fields['liquor_thick']==1)?'checked':'',
			'vc_placenta_upper_segment_ant'		=>	($rs->fields['placenta_upper_segment_ant']==1)?'checked':'',
			'vc_placenta_upper_segment_post'	=>	($rs->fields['placenta_upper_segment_post']==1)?'checked':'',
			'vc_placenta_praevia_ant'			=>	($rs->fields['placenta_praevia_ant']==1)?'checked':'',
			'vc_placenta_praevia_post'			=>	($rs->fields['placenta_praevia_post']==1)?'checked':'',
			'placenta_type'						=>	$rs->fields['placenta_type'],
			'procedure_signature'				=>	$rs->fields['procedure_signature'],
			'vr_uterus_1'						=>	$vr_uterus_1,
			'vr_uterus_2'						=>	$vr_uterus_2,
			'vc_uterus_monovryl'				=>	($rs->fields['c_uterus_monovryl']==1)?'checked':'',
			'vc_uterus_vicryl'					=>	($rs->fields['c_uterus_vicryl']==1)?'checked':'',
			'vc_uterus_chromil'					=>	($rs->fields['c_uterus_chromil']==1)?'checked':'',
			'vuterus_size'						=>	$rs->fields['uterus_size'],
			'vc_peritoneu_not_closed'			=>	($rs->fields['c_peritoneu_not_closed']==1)?'checked':'',
			'vc_peritoneu_closed'				=>	($rs->fields['c_peritoneu_closed']==1)?'checked':'',
			'vperitoneu'						=>	$rs->fields['peritoneu'],
			'vc_rectus_sheath_monocryl'			=>	($rs->fields['c_rectus_sheath_monocryl']==1)?'checked':'',
			'vc_rectus_sheath_vicryl'			=>	($rs->fields['c_rectus_sheath_vicryl']==1)?'checked':'',
			'vc_rectus_sheath_cromit'			=>	($rs->fields['c_rectus_sheath_cromit']==1)?'checked':'',
			'vrectus_sheath_size'				=>	$rs->fields['rectus_sheath_size'],
			'vc_subcutaneous_fat_monocryl'		=>	($rs->fields['c_subcutaneous_fat_monocryl']==1)?'checked':'',
			'vc_subcutaneous_fat_vicryl'		=>	($rs->fields['c_subcutaneous_fat_vicryl']==1)?'checked':'',
			'vc_subcutaneous_fat_catgut'		=>	($rs->fields['c_subcutaneous_fat_catgut']==1)?'checked':'',
			'vsubcutaneous_size'				=>	$rs->fields['subcutaneous'],
			'vc_skin_monocryl'					=>	($rs->fields['c_skin_monocryl']==1)?'checked':'',
			'vc_skin_vicryl'					=>	($rs->fields['c_skin_vicryl']==1)?'checked':'',
			'vskin_size'						=>	$rs->fields['skin_size'],
			'vc_skin_stapler'					=>	($rs->fields['c_skin_stapler']==1)?'checked':'',
			'closure_signature'					=>	$rs->fields['closure_signature'],
			'vpostoperative_management_description'	=>	$rs->fields['postoperative_management_description'],
			'postoperative_management_signature'	=>	$rs->fields['postoperative_signature'],
			'vregpid'								=>	$regpid,
			'vpid'									=>	$pid,
			'Dr_procedure'						=>	$dr_procedure,
			'Dr_closure'						=>	$dr_closure,
			'Dr_Postoperative_management'		=>	$dr_postoperative_management,
			'v_cmd_to'							=>	$this->get_var('cmd'),
			#'v_button' 							=>  ($this->get_var('viewonly')=='yes') ? '' : '<input type="submit" class="buttons" value=" Submit " name="Submit"/>',
			'vbaby_gender_m'					=>	$vbaby_gender_m,
			'vbaby_gender_f'					=>	$vbaby_gender_f,
			
			'SID' => MYSID,
			'VREGPID' =>  $regpid,
			'VPID'  =>  $pid,
			'Simpan'=>$base->getLang('Simpan'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_laporan_operasi_act($base)
	{
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		#$base->db->debug = true;
		$rec['rb_bladder_catheterised'] = $this->get_var('rb_bladder_catheterised');
		$rec['c_skin_inc_pfannensteil'] = ($this->get_var('c_skin_inc_pfannensteil')=='')?'null':$this->get_var('c_skin_inc_pfannensteil');
		$rec['c_skin_inc_midline'] = ($this->get_var('c_skin_inc_midline')=='')?'null':$this->get_var('c_skin_inc_midline');
		$rec['c_uterus'] = ($this->get_var('c_uterus')=='')?'null':$this->get_var('c_uterus');
		$rec['uterus'] = $this->get_var('uterus');
		$rec['c_fallopian_tubes'] = ($this->get_var('c_fallopian_tubes')=='')?'null':$this->get_var('c_fallopian_tubes');
		$rec['fallopian_tubes'] = $this->get_var('fallopian_tubes');
		$rec['c_ovaries'] = ($this->get_var('c_ovaries')=='')?'null':$this->get_var('c_ovaries');
		$rec['ovaries'] = $this->get_var('ovaries');
		$rec['c_fetus_cephalic'] = ($this->get_var('c_fetus_cephalic')=='')?'null':$this->get_var('c_fetus_cephalic');
		$rec['c_fetus_breech'] = ($this->get_var('c_fetus_breech')=='')?'null':$this->get_var('c_fetus_breech');
		$rec['c_fetus_transverse'] = ($this->get_var('c_fetus_transverse')=='')?'null':$this->get_var('c_fetus_transverse');
		$rec['c_delivered_by_fundal_pressure'] = ($this->get_var('c_delivered_by_fundal_pressure')=='')?'null':$this->get_var('c_delivered_by_fundal_pressure');
		$rec['c_delivered_by_fundal_forceps'] = ($this->get_var('c_delivered_by_fundal_forceps')=='')?'null':$this->get_var('c_delivered_by_fundal_forceps');
		$rec['c_delivered_by_fundal_breech_extraction'] = ($this->get_var('c_delivered_by_fundal_breech_extraction')=='')?'null':$this->get_var('c_delivered_by_fundal_breech_extraction');
		$rec['c_delivered_by_fundal_vacuum'] = ($this->get_var('c_delivered_by_fundal_vacuum')=='')?'null':$this->get_var('c_delivered_by_fundal_vacuum');
		$rec['baby_body_weight'] = $this->get_var('baby_body_weight');
		$rec['baby_body_length'] = $this->get_var('baby_body_length');
		$rec['baby_body_lkpl'] = $this->get_var('baby_body_lkpl');
		$rec['baby_body_ldada'] = $this->get_var('baby_body_ldada');
		$rec['apgar_score_1'] = $this->get_var('apgar_score_1');
		$rec['apgar_score_5'] = $this->get_var('apgar_score_5');
		$rec['apgar_score_10'] = $this->get_var('apgar_score_10');
		$rec['liquor_clear'] = ($this->get_var('c_liquor_clear')=='')?'null':$this->get_var('c_liquor_clear');
		$rec['liquor_meconium'] = ($this->get_var('c_liquor_meconium')=='')?'null':$this->get_var('c_liquor_meconium');
		$rec['liquor_moderate'] = ($this->get_var('c_liquor_moderate')=='')?'null':$this->get_var('c_liquor_moderate');
		$rec['liquor_thick'] = ($this->get_var('c_liquor_thick')=='')?'null':$this->get_var('c_liquor_thick');
		$rec['placenta_upper_segment_ant'] = ($this->get_var('c_placenta_upper_segment_ant')=='')?'null':$this->get_var('c_placenta_upper_segment_ant');
		$rec['placenta_upper_segment_post'] = ($this->get_var('c_placenta_upper_segment_post')=='')?'null':$this->get_var('c_placenta_upper_segment_post');
		$rec['placenta_praevia_ant'] = ($this->get_var('c_placenta_praevia_ant')=='')?'null':$this->get_var('c_placenta_praevia_ant');
		$rec['placenta_praevia_post'] = ($this->get_var('c_placenta_praevia_post')=='')?'null':$this->get_var('c_placenta_praevia_post');
		$rec['placenta_type'] = $this->get_var('placenta_type');
		$rec['bladder'] = $this->get_var('bladder');
		$rec['bowels'] = $this->get_var('bowels');
		$rec['c_complication'] = ($this->get_var('c_complication')=='')?'null':$this->get_var('c_complication');
		$rec['complication_nil'] = $this->get_var('complication_nil');
		$rec['estimated_blood_loss_mls'] = $this->get_var('estimated_blood_loss_mls');
		$rec['c_bilateral_tubal_ligation'] = ($this->get_var('c_bilateral_tubal_ligation')=='')?'null':$this->get_var('c_bilateral_tubal_ligation');
		$rec['doc_procedure'] = $this->get_var('doc_procedure');
		$rec['procedure_signature'] = $this->get_var('procedure_signature');
		$rec['r_uterus'] = $this->get_var('r_uterus');
		$rec['c_uterus_monovryl'] = ($this->get_var('c_uterus_monovryl')=='')?'null':$this->get_var('c_uterus_monovryl');
		$rec['c_uterus_vicryl'] = ($this->get_var('c_uterus_vicryl')=='')?'null':$this->get_var('c_uterus_vicryl');
		$rec['c_uterus_chromil'] = ($this->get_var('c_uterus_chromil')=='')?'null':$this->get_var('c_uterus_chromil');
		$rec['uterus_size'] = $this->get_var('uterus_size');
		$rec['c_peritoneu_not_closed'] = ($this->get_var('c_peritoneu_not_closed')=='')?'null':$this->get_var('c_peritoneu_not_closed');
		$rec['c_peritoneu_closed'] = ($this->get_var('c_peritoneu_closed')=='')?'null':$this->get_var('c_peritoneu_closed');
		$rec['peritoneu'] = $this->get_var('peritoneu');
		$rec['c_rectus_sheath_monocryl'] = ($this->get_var('c_rectus_sheath_monocryl')=='')?'null':$this->get_var('c_rectus_sheath_monocryl');
		$rec['c_rectus_sheath_vicryl'] = ($this->get_var('c_rectus_sheath_vicryl')=='')?'null':$this->get_var('c_rectus_sheath_vicryl');
		$rec['c_rectus_sheath_cromit'] = ($this->get_var('c_rectus_sheath_cromit')=='')?'null':$this->get_var('c_rectus_sheath_cromit');
		$rec['rectus_sheath_size'] = $this->get_var('rectus_sheath_size');
		$rec['c_subcutaneous_fat_monocryl'] = ($this->get_var('c_subcutaneous_fat_monocryl')=='')?'null':$this->get_var('c_subcutaneous_fat_monocryl');
		$rec['c_subcutaneous_fat_vicryl'] = ($this->get_var('c_subcutaneous_fat_vicryl')=='')?'null':$this->get_var('c_subcutaneous_fat_vicryl');
		$rec['c_subcutaneous_fat_catgut'] = ($this->get_var('c_subcutaneous_fat_catgut')=='')?'null':$this->get_var('c_subcutaneous_fat_catgut');
		$rec['subcutaneous'] = $this->get_var('subcutaneous');
		$rec['c_skin_monocryl'] = ($this->get_var('c_skin_monocryl')=='')?'null':$this->get_var('c_skin_monocryl');
		$rec['c_skin_vicryl'] = ($this->get_var('c_skin_vicryl')=='')?'null':$this->get_var('c_skin_vicryl');
		$rec['skin_size'] = $this->get_var('skin_size');
		$rec['c_skin_stapler'] = ($this->get_var('c_skin_stapler')=='')?'null':$this->get_var('c_skin_stapler');
		$rec['doc_closure'] = $this->get_var('doc_closure');
		$rec['closure_signature'] = $this->get_var('closure_signature');
		$rec['postoperative_management_description'] = $this->get_var('postoperative_management_description');
		$rec['doc_postoperative'] = $this->get_var('doc_postoperative');
		$rec['postoperative_signature'] = $this->get_var('postoperative_management_signature');
		$rec['baby_gender']	= $this->get_var('baby_gender');
		
		$rec['e_flag']	= "1";
		
		$sql = "SELECT
						e_flag, rb_bladder_catheterised, c_skin_inc_pfannensteil
						, c_skin_inc_midline, c_uterus, uterus
						, c_fallopian_tubes, fallopian_tubes, c_ovaries
						, ovaries, c_fetus_cephalic, c_fetus_breech
						, c_fetus_transverse, c_delivered_by_fundal_pressure
						, c_delivered_by_fundal_forceps, c_delivered_by_fundal_breech_extraction
						, c_delivered_by_fundal_vacuum, baby_body_weight, baby_body_length
						, baby_body_lkpl, baby_body_ldada, apgar_score_1, apgar_score_5
						, apgar_score_10, liquor_clear, liquor_meconium, liquor_moderate
						, liquor_thick, placenta_upper_segment_ant, placenta_upper_segment_post
						, placenta_praevia_ant, placenta_praevia_post, placenta_type
						, bladder, bowels, c_complication, complication_nil
						, estimated_blood_loss_mls, c_bilateral_tubal_ligation
						, doc_procedure, procedure_signature, r_uterus, c_uterus_monovryl
						, c_uterus_vicryl, c_uterus_chromil, uterus_size, c_peritoneu_not_closed
						, c_peritoneu_closed, peritoneu, c_rectus_sheath_monocryl
						, c_rectus_sheath_vicryl, c_rectus_sheath_cromit, rectus_sheath_size
						, c_subcutaneous_fat_monocryl, c_subcutaneous_fat_vicryl
						, c_subcutaneous_fat_catgut, subcutaneous, c_skin_monocryl
						, c_skin_vicryl, skin_size, c_skin_stapler, doc_closure
						, closure_signature, postoperative_management_description
						, doc_postoperative, postoperative_signature, pid, regpid, baby_gender 
				FROM dok_keperawatan 
				WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF)
			$sqlu = $base->db->getUpdateSql($rs, $rec);						
		else {
			$rec['pid'] = $pid;
			$rec['regpid'] = $regpid;
			
			$sqlu = $base->db->getInsertSql($rs, $rec);	
		}		
		$ok = $base->dbQuery($sqlu);		
		
		$this->redirect('?mod=dok_keperawatan_frame&cmd=laporan_operasi&regpid='.$regpid.'&pid='.$pid.'&var_be=4&viewonly=no&'.MYSID);
	}
	
	function sub_laporan_persalinan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laporan_persalinan.html');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$viewonly = $this->get_var('viewonly');
		$edit_mode = $this->get_var('edit_mode', 0);
				
		$sql = "SELECT
						dkid, j_flag, rb_bladder_catheterised, c_skin_inc_pfannensteil
						, c_skin_inc_midline, c_uterus, uterus
						, c_fallopian_tubes, fallopian_tubes, c_ovaries
						, ovaries, c_fetus_cephalic, c_fetus_breech
						, c_fetus_transverse, c_delivered_by_fundal_pressure
						, c_delivered_by_fundal_forceps, c_delivered_by_fundal_breech_extraction
						, c_delivered_by_fundal_vacuum, baby_body_weight, baby_body_length
						, baby_body_lkpl, baby_body_ldada, apgar_score_1, apgar_score_5
						, apgar_score_10, liquor_clear, liquor_meconium, liquor_moderate
						, liquor_thick, placenta_upper_segment_ant, placenta_upper_segment_post
						, placenta_praevia_ant, placenta_praevia_post, placenta_type
						, bladder, bowels, c_complication, complication_nil
						, estimated_blood_loss_mls, c_bilateral_tubal_ligation
						, doc_procedure, procedure_signature, r_uterus, c_uterus_monovryl
						, c_uterus_vicryl, c_uterus_chromil, uterus_size, c_peritoneu_not_closed
						, c_peritoneu_closed, peritoneu, c_rectus_sheath_monocryl
						, c_rectus_sheath_vicryl, c_rectus_sheath_cromit, rectus_sheath_size
						, c_subcutaneous_fat_monocryl, c_subcutaneous_fat_vicryl
						, c_subcutaneous_fat_catgut, subcutaneous, c_skin_monocryl
						, c_skin_vicryl, skin_size, c_skin_stapler, doc_closure
						, closure_signature, postoperative_management_description
						, doc_postoperative, postoperative_signature, dkid, baby_gender, neonatal						
				FROM dok_keperawatan a
				WHERE a.regpid=$regpid";
		$rs = $base->dbQuery($sql);
				
		if($viewonly=='no')
		{
			/*
			if($edit_mode==0) {
				$text_mode = 'disabled';
				$v_button = '<input type="button" name="button" value="Edit" class="buttons" onclick="window.location.replace(\'?mod=dok_keperawatan_frame&cmd=laporan_operasi&regpid='.$regpid.'&pid='.$pid.'&viewonly=no&edit_mode=1&'.MYSID.'\')">';
			} else  {
				$text_mode = '';
				$v_button = '<input name="button" type="submit" class="buttons" value="Submit">';
			}
			*/
			$text_mode = '';
			$v_button = '<input name="button" type="submit" class="buttons" value="Submit">';
			
			$tpl->assign(array('v_button'=>$v_button,'text_mode'=>$text_mode));
		}
		else
		{
			$text_mode = 'disabled';
			$tpl->assign(array('v_button'=>'','text_mode'=>$text_mode));
		}
		
		//jika flag masih kosong maka langsung di set mode nya menjadi 1
		if ( $rs->fields['j_flag'] == '1' )
			$edit_mode  = $this->get_var('edit_mode',0);
		else
			$edit_mode  = 1;
		
		//ambil nilai dkid-nya (jika ada)
		$dkid = $rs->fields['dkid'];		
		$tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'laporan_persalinan');
		
		#$tpl = $this->check_mode($dkid , $rs->fields['dkid'], $edit_mode, 'laporan_operasi');
		
		if($rs->fields['rb_bladder_catheterised']=='y') {
			$vrb_bladder_catheterised_y = 'checked';
			$vrb_bladder_catheterised_n = '';
		} else {
			$vrb_bladder_catheterised_y = '';
			$vrb_bladder_catheterised_n = 'checked';
		}
		
		if($rs->fields['r_uterus']=='1') {
			$vr_uterus_1 = 'checked';
			$vr_uterus_2 = '';
		} else {
			$vr_uterus_1 = '';
			$vr_uterus_2 = 'checked';
		}
		
		 $sqd = "SELECT nama,pid FROM list_dokter order by nama";
		 $rd1 = $base->dbQuery($sqd);
		 $rd2 = $base->dbQuery($sqd);
		 $rd3 = $base->dbQuery($sqd);
		 
		 $rs->fields['doc_procedure'] = ($rs->fields['doc_procedure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_procedure'];
		 $rs->fields['doc_closure'] = ($rs->fields['doc_closure']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_closure'];
		 $rs->fields['doc_postoperative'] = ($rs->fields['doc_postoperative']=='')?$_SESSION['userdata']->pid:$rs->fields['doc_postoperative'];
		 
		 $dr_procedure = $rd1->getMenu2('doc_procedure', $rs->fields['doc_procedure'], true, false, 0, 'class="textbox" {text_mode}');
		 $dr_closure = $rd2->getMenu2('doc_closure', $rs->fields['doc_closure'], true, false, 0, 'class="textbox" {text_mode}');
		 $dr_postoperative_management = $rd3->getMenu2('doc_postoperative', $rs->fields['doc_postoperative'], true, false, 0, 'class="textbox" {text_mode}');
		 
		 // baby gender
		 if($rs->fields['baby_gender']=='m') {
		 	$vbaby_gender_m = 'checked';
			$vbaby_gender_f = '';
		 } else {
		 	$vbaby_gender_m = '';
			$vbaby_gender_f = 'checked';
		 }
		
		$tpl->assign(array(
			'vrb_bladder_catheterised_y'	=>	$vrb_bladder_catheterised_y,
			'vrb_bladder_catheterised_n'	=>	$vrb_bladder_catheterised_n,
			'vbladder'						=>	$rs->fields['bladder'],
			'vc_skin_inc_pfannensteil'		=>	($rs->fields['c_skin_inc_pfannensteil']==1)?'checked':'',
			'vc_skin_inc_midline'			=>	($rs->fields['c_skin_inc_midline']==1)?'checked':'',
			'vbowels'						=>	$rs->fields['bowels'],
			'vc_uterus'						=>	($rs->fields['c_uterus']==1)?'checked':'',
			'vuterus'						=>	$rs->fields['uterus'],
			'vc_complication'				=>	($rs->fields['c_complication']==1)?'checked':'',
			'complication_nil'				=>	$rs->fields['complication_nil'],
			'vc_fallopian_tubes'			=>	($rs->fields['c_fallopian_tubes']==1)?'checked':'',
			'vfallopian_tubes'				=>	$rs->fields['fallopian_tubes'],
			'estimated_blood_loss_mls'		=>	$rs->fields['estimated_blood_loss_mls'],
			'vc_ovaries'					=>	($rs->fields['c_ovaries']==1)?'checked':'',
			'vovaries'						=>	$rs->fields['ovaries'],
			'vc_bilateral_tubal_ligation'	=>	($rs->fields['c_bilateral_tubal_ligation']==1)?'checked':'',
			'vc_fetus_cephalic'				=>	($rs->fields['c_fetus_cephalic']==1)?'checked':'',
			'vc_fetus_breech'				=>	($rs->fields['c_fetus_breech']==1)?'checked':'',
			'vc_fetus_transverse'			=>	($rs->fields['c_fetus_transverse']==1)?'checked':'',
			'vc_delivered_by_fundal_pressure'	=>	($rs->fields['c_delivered_by_fundal_pressure']==1)?'checked':'',
			'vc_delivered_by_fundal_forceps'	=>	($rs->fields['c_delivered_by_fundal_forceps']==1)?'checked':'',
			'vc_delivered_by_fundal_breech_extraction'	=>	($rs->fields['c_delivered_by_fundal_breech_extraction']==1)?'checked':'',
			'vc_delivered_by_fundal_vacuum'		=>	($rs->fields['c_delivered_by_fundal_vacuum']==1)?'checked':'',
			'vbaby_body_weight'				=>	$rs->fields['baby_body_weight'],
			'vbaby_body_length'				=>	$rs->fields['baby_body_length'],
			'vbaby_body_lkpl'				=>	$rs->fields['baby_body_lkpl'],
			'vbaby_body_ldada'				=>	$rs->fields['baby_body_ldada'],
			'apgar_score_1'					=>	$rs->fields['apgar_score_1'],
			'apgar_score_5'					=>	$rs->fields['apgar_score_5'],
			'apgar_score_10'				=>	$rs->fields['apgar_score_10'],
			'vc_liquor_clear'				=>	($rs->fields['liquor_clear']==1)?'checked':'',
			'vc_liquor_meconium'			=>	($rs->fields['liquor_meconium']==1)?'checked':'',
			'vc_liquor_moderate'			=>	($rs->fields['liquor_moderate']==1)?'checked':'',
			'vc_liquor_thick'				=>	($rs->fields['liquor_thick']==1)?'checked':'',
			'vc_placenta_upper_segment_ant'		=>	($rs->fields['placenta_upper_segment_ant']==1)?'checked':'',
			'vc_placenta_upper_segment_post'	=>	($rs->fields['placenta_upper_segment_post']==1)?'checked':'',
			'vc_placenta_praevia_ant'			=>	($rs->fields['placenta_praevia_ant']==1)?'checked':'',
			'vc_placenta_praevia_post'			=>	($rs->fields['placenta_praevia_post']==1)?'checked':'',
			'placenta_type'						=>	$rs->fields['placenta_type'],
			'procedure_signature'				=>	$rs->fields['procedure_signature'],
			'vr_uterus_1'						=>	$vr_uterus_1,
			'vr_uterus_2'						=>	$vr_uterus_2,
			'vc_uterus_monovryl'				=>	($rs->fields['c_uterus_monovryl']==1)?'checked':'',
			'vc_uterus_vicryl'					=>	($rs->fields['c_uterus_vicryl']==1)?'checked':'',
			'vc_uterus_chromil'					=>	($rs->fields['c_uterus_chromil']==1)?'checked':'',
			'vuterus_size'						=>	$rs->fields['uterus_size'],
			'vc_peritoneu_not_closed'			=>	($rs->fields['c_peritoneu_not_closed']==1)?'checked':'',
			'vc_peritoneu_closed'				=>	($rs->fields['c_peritoneu_closed']==1)?'checked':'',
			'vperitoneu'						=>	$rs->fields['peritoneu'],
			'vc_rectus_sheath_monocryl'			=>	($rs->fields['c_rectus_sheath_monocryl']==1)?'checked':'',
			'vc_rectus_sheath_vicryl'			=>	($rs->fields['c_rectus_sheath_vicryl']==1)?'checked':'',
			'vc_rectus_sheath_cromit'			=>	($rs->fields['c_rectus_sheath_cromit']==1)?'checked':'',
			'vrectus_sheath_size'				=>	$rs->fields['rectus_sheath_size'],
			'vc_subcutaneous_fat_monocryl'		=>	($rs->fields['c_subcutaneous_fat_monocryl']==1)?'checked':'',
			'vc_subcutaneous_fat_vicryl'		=>	($rs->fields['c_subcutaneous_fat_vicryl']==1)?'checked':'',
			'vc_subcutaneous_fat_catgut'		=>	($rs->fields['c_subcutaneous_fat_catgut']==1)?'checked':'',
			'vsubcutaneous_size'				=>	$rs->fields['subcutaneous'],
			'vc_skin_monocryl'					=>	($rs->fields['c_skin_monocryl']==1)?'checked':'',
			'vc_skin_vicryl'					=>	($rs->fields['c_skin_vicryl']==1)?'checked':'',
			'vskin_size'						=>	$rs->fields['skin_size'],
			'vc_skin_stapler'					=>	($rs->fields['c_skin_stapler']==1)?'checked':'',
			'closure_signature'					=>	$rs->fields['closure_signature'],
			'vpostoperative_management_description'	=>	$rs->fields['postoperative_management_description'],
			'postoperative_management_signature'	=>	$rs->fields['postoperative_signature'],
			'vregpid'								=>	$regpid,
			'vpid'									=>	$pid,
			'Dr_procedure'						=>	$dr_procedure,
			'Dr_closure'						=>	$dr_closure,
			'Dr_Postoperative_management'		=>	$dr_postoperative_management,
			'v_cmd_to'							=>	$this->get_var('cmd'),
			#'v_button' 							=>  ($this->get_var('viewonly')=='yes') ? '' : '<input type="submit" class="buttons" value=" Submit " name="Submit"/>',
			'vbaby_gender_m'					=>	$vbaby_gender_m,
			'vbaby_gender_f'					=>	$vbaby_gender_f,
			'vneonatal'						=>	$rs->fields['neonatal'],
			'SID' => MYSID,
			'VREGPID' =>  $regpid,
			'VPID'  =>  $pid,
			'Simpan'=>$base->getLang('Simpan'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_laporan_persalinan_act($base)
	{
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		#$base->db->debug = true;
		$rec['rb_bladder_catheterised'] = $this->get_var('rb_bladder_catheterised');
		$rec['c_skin_inc_pfannensteil'] = ($this->get_var('c_skin_inc_pfannensteil')=='')?'null':$this->get_var('c_skin_inc_pfannensteil');
		$rec['c_skin_inc_midline'] = ($this->get_var('c_skin_inc_midline')=='')?'null':$this->get_var('c_skin_inc_midline');
		$rec['c_uterus'] = ($this->get_var('c_uterus')=='')?'null':$this->get_var('c_uterus');
		$rec['uterus'] = $this->get_var('uterus');
		$rec['c_fallopian_tubes'] = ($this->get_var('c_fallopian_tubes')=='')?'null':$this->get_var('c_fallopian_tubes');
		$rec['fallopian_tubes'] = $this->get_var('fallopian_tubes');
		$rec['c_ovaries'] = ($this->get_var('c_ovaries')=='')?'null':$this->get_var('c_ovaries');
		$rec['ovaries'] = $this->get_var('ovaries');
		$rec['c_fetus_cephalic'] = ($this->get_var('c_fetus_cephalic')=='')?'null':$this->get_var('c_fetus_cephalic');
		$rec['c_fetus_breech'] = ($this->get_var('c_fetus_breech')=='')?'null':$this->get_var('c_fetus_breech');
		$rec['c_fetus_transverse'] = ($this->get_var('c_fetus_transverse')=='')?'null':$this->get_var('c_fetus_transverse');
		$rec['c_delivered_by_fundal_pressure'] = ($this->get_var('c_delivered_by_fundal_pressure')=='')?'null':$this->get_var('c_delivered_by_fundal_pressure');
		$rec['c_delivered_by_fundal_forceps'] = ($this->get_var('c_delivered_by_fundal_forceps')=='')?'null':$this->get_var('c_delivered_by_fundal_forceps');
		$rec['c_delivered_by_fundal_breech_extraction'] = ($this->get_var('c_delivered_by_fundal_breech_extraction')=='')?'null':$this->get_var('c_delivered_by_fundal_breech_extraction');
		$rec['c_delivered_by_fundal_vacuum'] = ($this->get_var('c_delivered_by_fundal_vacuum')=='')?'null':$this->get_var('c_delivered_by_fundal_vacuum');
		$rec['baby_body_weight'] = $this->get_var('baby_body_weight');
		$rec['baby_body_length'] = $this->get_var('baby_body_length');
		$rec['baby_body_lkpl'] = $this->get_var('baby_body_lkpl');
		$rec['baby_body_ldada'] = $this->get_var('baby_body_ldada');
		$rec['apgar_score_1'] = $this->get_var('apgar_score_1');
		$rec['apgar_score_5'] = $this->get_var('apgar_score_5');
		$rec['apgar_score_10'] = $this->get_var('apgar_score_10');
		$rec['liquor_clear'] = ($this->get_var('c_liquor_clear')=='')?'null':$this->get_var('c_liquor_clear');
		$rec['liquor_meconium'] = ($this->get_var('c_liquor_meconium')=='')?'null':$this->get_var('c_liquor_meconium');
		$rec['liquor_moderate'] = ($this->get_var('c_liquor_moderate')=='')?'null':$this->get_var('c_liquor_moderate');
		$rec['liquor_thick'] = ($this->get_var('c_liquor_thick')=='')?'null':$this->get_var('c_liquor_thick');
		$rec['placenta_upper_segment_ant'] = ($this->get_var('c_placenta_upper_segment_ant')=='')?'null':$this->get_var('c_placenta_upper_segment_ant');
		$rec['placenta_upper_segment_post'] = ($this->get_var('c_placenta_upper_segment_post')=='')?'null':$this->get_var('c_placenta_upper_segment_post');
		$rec['placenta_praevia_ant'] = ($this->get_var('c_placenta_praevia_ant')=='')?'null':$this->get_var('c_placenta_praevia_ant');
		$rec['placenta_praevia_post'] = ($this->get_var('c_placenta_praevia_post')=='')?'null':$this->get_var('c_placenta_praevia_post');
		$rec['placenta_type'] = $this->get_var('placenta_type');
		$rec['bladder'] = $this->get_var('bladder');
		$rec['bowels'] = $this->get_var('bowels');
		$rec['c_complication'] = ($this->get_var('c_complication')=='')?'null':$this->get_var('c_complication');
		$rec['complication_nil'] = $this->get_var('complication_nil');
		$rec['estimated_blood_loss_mls'] = $this->get_var('estimated_blood_loss_mls');
		$rec['c_bilateral_tubal_ligation'] = ($this->get_var('c_bilateral_tubal_ligation')=='')?'null':$this->get_var('c_bilateral_tubal_ligation');
		$rec['doc_procedure'] = $this->get_var('doc_procedure');
		$rec['procedure_signature'] = $this->get_var('procedure_signature');
		$rec['r_uterus'] = $this->get_var('r_uterus');
		$rec['c_uterus_monovryl'] = ($this->get_var('c_uterus_monovryl')=='')?'null':$this->get_var('c_uterus_monovryl');
		$rec['c_uterus_vicryl'] = ($this->get_var('c_uterus_vicryl')=='')?'null':$this->get_var('c_uterus_vicryl');
		$rec['c_uterus_chromil'] = ($this->get_var('c_uterus_chromil')=='')?'null':$this->get_var('c_uterus_chromil');
		$rec['uterus_size'] = $this->get_var('uterus_size');
		$rec['c_peritoneu_not_closed'] = ($this->get_var('c_peritoneu_not_closed')=='')?'null':$this->get_var('c_peritoneu_not_closed');
		$rec['c_peritoneu_closed'] = ($this->get_var('c_peritoneu_closed')=='')?'null':$this->get_var('c_peritoneu_closed');
		$rec['peritoneu'] = $this->get_var('peritoneu');
		$rec['c_rectus_sheath_monocryl'] = ($this->get_var('c_rectus_sheath_monocryl')=='')?'null':$this->get_var('c_rectus_sheath_monocryl');
		$rec['c_rectus_sheath_vicryl'] = ($this->get_var('c_rectus_sheath_vicryl')=='')?'null':$this->get_var('c_rectus_sheath_vicryl');
		$rec['c_rectus_sheath_cromit'] = ($this->get_var('c_rectus_sheath_cromit')=='')?'null':$this->get_var('c_rectus_sheath_cromit');
		$rec['rectus_sheath_size'] = $this->get_var('rectus_sheath_size');
		$rec['c_subcutaneous_fat_monocryl'] = ($this->get_var('c_subcutaneous_fat_monocryl')=='')?'null':$this->get_var('c_subcutaneous_fat_monocryl');
		$rec['c_subcutaneous_fat_vicryl'] = ($this->get_var('c_subcutaneous_fat_vicryl')=='')?'null':$this->get_var('c_subcutaneous_fat_vicryl');
		$rec['c_subcutaneous_fat_catgut'] = ($this->get_var('c_subcutaneous_fat_catgut')=='')?'null':$this->get_var('c_subcutaneous_fat_catgut');
		$rec['subcutaneous'] = $this->get_var('subcutaneous');
		$rec['c_skin_monocryl'] = ($this->get_var('c_skin_monocryl')=='')?'null':$this->get_var('c_skin_monocryl');
		$rec['c_skin_vicryl'] = ($this->get_var('c_skin_vicryl')=='')?'null':$this->get_var('c_skin_vicryl');
		$rec['skin_size'] = $this->get_var('skin_size');
		$rec['c_skin_stapler'] = ($this->get_var('c_skin_stapler')=='')?'null':$this->get_var('c_skin_stapler');
		$rec['doc_closure'] = $this->get_var('doc_closure');
		$rec['closure_signature'] = $this->get_var('closure_signature');
		$rec['postoperative_management_description'] = $this->get_var('postoperative_management_description');
		$rec['doc_postoperative'] = $this->get_var('doc_postoperative');
		$rec['postoperative_signature'] = $this->get_var('postoperative_management_signature');
		$rec['baby_gender']	= $this->get_var('baby_gender');
		$rec['neonatal']	=	$this->get_var('neonatal');
		
		$rec['j_flag']	= "1";
		
		$sql = "SELECT
						j_flag, rb_bladder_catheterised, c_skin_inc_pfannensteil
						, c_skin_inc_midline, c_uterus, uterus
						, c_fallopian_tubes, fallopian_tubes, c_ovaries
						, ovaries, c_fetus_cephalic, c_fetus_breech
						, c_fetus_transverse, c_delivered_by_fundal_pressure
						, c_delivered_by_fundal_forceps, c_delivered_by_fundal_breech_extraction
						, c_delivered_by_fundal_vacuum, baby_body_weight, baby_body_length
						, baby_body_lkpl, baby_body_ldada, apgar_score_1, apgar_score_5
						, apgar_score_10, liquor_clear, liquor_meconium, liquor_moderate
						, liquor_thick, placenta_upper_segment_ant, placenta_upper_segment_post
						, placenta_praevia_ant, placenta_praevia_post, placenta_type
						, bladder, bowels, c_complication, complication_nil
						, estimated_blood_loss_mls, c_bilateral_tubal_ligation
						, doc_procedure, procedure_signature, r_uterus, c_uterus_monovryl
						, c_uterus_vicryl, c_uterus_chromil, uterus_size, c_peritoneu_not_closed
						, c_peritoneu_closed, peritoneu, c_rectus_sheath_monocryl
						, c_rectus_sheath_vicryl, c_rectus_sheath_cromit, rectus_sheath_size
						, c_subcutaneous_fat_monocryl, c_subcutaneous_fat_vicryl
						, c_subcutaneous_fat_catgut, subcutaneous, c_skin_monocryl
						, c_skin_vicryl, skin_size, c_skin_stapler, doc_closure
						, closure_signature, postoperative_management_description
						, doc_postoperative, postoperative_signature, pid, regpid, baby_gender, neonatal
				FROM dok_keperawatan 
				WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF)
			$sqlu = $base->db->getUpdateSql($rs, $rec);						
		else {
			$rec['pid'] = $pid;
			$rec['regpid'] = $regpid;
			
			$sqlu = $base->db->getInsertSql($rs, $rec);	
		}		
		$ok = $base->dbQuery($sqlu);		
		
		$this->redirect('?mod=dok_keperawatan_frame&cmd=laporan_persalinan&regpid='.$regpid.'&pid='.$pid.'&var_be=4&viewonly=no&'.MYSID);
	}
	
	// diganti jadi 
	function sub_operasi_nursing_notes($base)
	{
		$base->db->debug = false;
		$tpl = $base->_get_tpl('operasi_nursing_notes.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$vooid = $this->get_var('ooid');
		$voboid = $this->get_var('oboid');
		$is_edit = $this->get_var('is_edit');
		$dt = new dateparse;
		
		 $sql = "SELECT notes, notes_date, doc_id FROM dok_anasthesy WHERE regpid=$regpid AND is_anasthesy='t'";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign('row', '');
		} else {
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
					'VDATENOW'	=>	$dt->dbtstamp2stringlong($rs->fields['notes_date']),
					'VCATATAN'	=>	nl2br($rs->fields['notes']),
					'VNURSE'	=>	$this->_get_doctor_name($base, @intval($rs->fields['doc_id'])),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		 if($voboid=='')
		$sq_doc_thesy = "SELECT b.name_real, a.doctor_id
							FROM or_order_dokter a, person b
							WHERE a.ooid=$vooid 
								  AND a.is_anastesi='t' AND a.doctor_id = b.pid";
		else
		$sq_doc_thesy = "SELECT b.name_real, a.doc_anastesi as doctor_id
							FROM ob_order a, person b
							WHERE a.oboid=$voboid AND a.doc_anastesi = b.pid";
		$ra = $base->dbQuery($sq_doc_thesy);		
		if(!$ra->EOF) 
		{
			$doc_anasthesy = $ra->fields['name_real'];			
			$doc_thesy_id = $ra->fields['doctor_id'];
		}
		else
		{
			$doc_anasthesy = $_SESSION['userdata']->real_name;
			$doc_thesy_id = $_SESSION['userdata']->pid;
		}
	 	$tpl->assign(array(
			'PID'		=>	$pid,
			'REGPID'	=>	$regpid,
			'DATENOW'	=>	date('d-m-Y'),
			'TIMENOW'	=>	date('H:i'),
			'CATATAN'	=>	'',	
			'NURSE'		=>	$doc_anasthesy,
			'DOC_ID'	=>	$doc_thesy_id,
			'VOBOID'	=>	$voboid,
			'VOOID'		=> $vooid,
			
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_operasi_nursing_notes_act($base)
	{				
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tanggal = $this->get_var('notes_date');		
		$tanggal = explode('-', $tanggal);
		$jam = $this->get_var('notes_hour');		
		$tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0].' '.$jam;	
		$voboid = $this->get_var('oboid');
		$vooid = $this->get_var('ooid');
		
		$rec['regpid'] = $this->get_var('regpid');
		$rec['notes'] = $this->get_var('notes');
		$rec['notes_date'] = $tanggal;
		$rec['doc_id'] = $this->get_var('doc_id');		
		$rec['is_anasthesy'] = 't';
		#die($tanggal);
		$sql = "SELECT notes, notes_date, doc_id, regpid, is_anasthesy FROM dok_anasthesy WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec);		
		$base->dbQuery($sqli);
		
		if($voboid!='') $this->redirect('?mod=dok_keperawatan&cmd=operasi_nursing_notes&regpid='.$regpid.'&pid='.$pid.'&oboid='.$voboid.'&'.MYSID);
		$this->redirect('?mod=dok_keperawatan_frame&cmd=operasi_nursing_notes&regpid='.$regpid.'&pid='.$pid.'&var_be=5&viewonly=no&ooid='.$vooid.'&'.MYSID);
	}
	
	function sub_form_post_anaesthesia_recovery($base)
	{
		$tpl = $base->_get_tpl('form_post_anaesthesia_recovery.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$sql = "SELECT * FROM dok_keperawatan WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		
		if($rs->fields['blood_transfusion']=='t') {
			$vblood_transfusion_t = 'checked';
			$vblood_transfusion_f = '';
		} else {
			$vblood_transfusion_t = '';
			$vblood_transfusion_f = 'checked';
		}
		
		//jika flag masih kosong maka langsung di set mode nya menjadi 1
      if ( $rs->fields['g_flag'] == '1' )
        $edit_mode  = $this->get_var('edit_mode',0);
      else
        $edit_mode  = 1;

      //ambil nilai dkid-nya (jika ada)
      $dkid = $rs->fields['dkid'];

      $tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'form_post_anaesthesia_recovery');
		
        //icep
        ($edit_mode==0)? $cb_mode='disabled' : '';
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_ioe = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_intu = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_fluid = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_cardio = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_anaes = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_type_anes = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        $rscb = $base->dbQuery("SELECT 'Teratur' as name ,'Teratur' as id UNION SELECT 'Tidak Teratur' as name,'Tidak Teratur' as id");
        $cb_gi = $rscb->getMenu2('d_nadi_masuk1', $rs->fields['d_nadi_masuk1'], true, false, 0, 'class="textbox" '.$cb_mode);
        
        
		$tpl->assign(array(
			'vregpid'										=>	$regpid,
			'vpid'											=>	$pid,
			'vc_ihd_pre_existing_disease'					=> ($rs->fields['c_ihd_pre_existing_disease']!=NULL)?'checked':'',
			'vc_hpt_pre_existing_disease'					=> ($rs->fields['c_hpt_pre_existing_disease']!=NULL)?'checked':'',
			'vc_dm_pre_existing_disease'						=> ($rs->fields['c_dm_pre_existing_disease']!=NULL)?'checked':'',
			'vc_tobacco_abuse_pre_existing_disease'			=> ($rs->fields['c_tobacco_abuse_pre_existing_disease']!=NULL)?'checked':'',
			'vc_coad_pre_existing_disease'					=> ($rs->fields['c_coad_pre_existing_disease']!=NULL)?'checked':'',
			'vc_asthma_pre_existing_disease'					=> ($rs->fields['c_asthma_pre_existing_disease']!=NULL)?'checked':'',
			'vc_alcohol_abuse_pre_existing_disease'			=> ($rs->fields['c_alcohol_abuse_pre_existing_disease']!=NULL)?'checked':'',
			'vc_obesty_pre_existing_disease'					=> ($rs->fields['c_obesty_pre_existing_disease']!=NULL)?'checked':'',
			'vc_other_pre_existing_disease'					=> ($rs->fields['c_other_pre_existing_disease']!=NULL)?'checked':'',
			'vother_pre_existing_disease'					=> ($rs->fields['other_pre_existing_disease']!=NULL)?'checked':'',
			'vc_uneventful_intra_operative_events'			=> ($rs->fields['c_uneventful_intra_operative_events']!=NULL)?'checked':'',
			'vc_iv_acces_intra_operative_events'				=> ($rs->fields['c_iv_acces_intra_operative_events']!=NULL)?'checked':'',
			'vc_difficult_intubation_intra_operative_events'	=> ($rs->fields['c_difficult_intubation_intra_operative_events']!=NULL)?'checked':'',
			'vc_failed_intubation_intra_operative_events'	=> ($rs->fields['c_failed_intubation_intra_operative_events']!=NULL)?'checked':'',
			'vc_aspiration_intra_operative_events'			=> ($rs->fields['c_aspiration_intra_operative_events']!=NULL)?'checked':'',
			'vc_hypoventilation_intra_operative_events'		=> ($rs->fields['c_hypoventilation_intra_operative_events']!=NULL)?'checked':'',
			'vc_airway_obstruction_intra_operative_events'	=> ($rs->fields['c_airway_obstruction_intra_operative_events']!=NULL)?'checked':'',
			'vc_laryngospasm_intra_operative_events'			=> ($rs->fields['c_laryngospasm_intra_operative_events']!=NULL)?'checked':'',
			'vc_bronchospasm_intra_operative_events'			=> ($rs->fields['c_bronchospasm_intra_operative_events']!=NULL)?'checked':'',
			'vc_hypotension_intra_operative_events'			=> ($rs->fields['c_hypotension_intra_operative_events']!=NULL)?'checked':'',
			'vc_hypertension_intra_operative_events'			=> ($rs->fields['c_hypertension_intra_operative_events']!=NULL)?'checked':'',
			'vc_arrhythmias_intra_operative_events'			=> ($rs->fields['c_arrhythmias_intra_operative_events']!=NULL)?'checked':'',
			'vc_myocardial_ischaemia_intra_operative_events'	=> ($rs->fields['c_myocardial_ischaemia_intra_operative_events']!=NULL)?'checked':'',
			'vc_convulsion_intra_operative_events'			=> ($rs->fields['c_convulsion_intra_operative_events']!=NULL)?'checked':'',
			'vc_total_spinal_intra_operative_events'			=> ($rs->fields['c_total_spinal_intra_operative_events']!=NULL)?'checked':'',
			'vc_shivering_intra_operative_events'			=> ($rs->fields['c_shivering_intra_operative_events']!=NULL)?'checked':'',
			'vc_hypothermia_intra_operative_events'			=> ($rs->fields['c_hypothermia_intra_operative_events']!=NULL)?'checked':'',
			'vc_prolonged_reversal_intra_operative_events'	=> ($rs->fields['c_prolonged_reversal_intra_operative_events']!=NULL)?'checked':'',
			'vc_equipment_failure_intra_operative_events'	=> ($rs->fields['c_equipment_failure_intra_operative_events']!=NULL)?'checked':'',
			'vc_drug_reaction_intra_operative_events'		=> ($rs->fields['c_drug_reaction_intra_operative_events']!=NULL)?'checked':'',
			'vc_partial_block_intra_operative_events'		=> ($rs->fields['c_partial_block_intra_operative_events']!=NULL)?'checked':'',
			'vc_failed_regional_intra_operative_events'		=> ($rs->fields['c_failed_regional_intra_operative_events']!=NULL)?'checked':'',
			'vc_other_intra_operative_events'				=> ($rs->fields['c_other_intra_operative_events']!=NULL)?'checked':'',
			'vother_intra_operative_events'					=> $rs->fields['other_intra_operative_events'],
			'vanaesthetist_intra_operative_events'			=> $rs->fields['anaesthetist_intra_operative_events'],
			'vblood_transfusion_t'								=> $vblood_transfusion_t,
			'vblood_transfusion_f'								=> $vblood_transfusion_f,
			'vc_central_depression_recovery_room_events'		=> ($rs->fields['c_central_depression_recovery_room_events']!=NULL)?'checked':'',
			'vc_nausea_recovery_room_events'					=> ($rs->fields['c_nausea_recovery_room_events']!=NULL)?'checked':'',
			'vc_vomiting_recovery_room_events'				=> ($rs->fields['c_vomiting_recovery_room_events']!=NULL)?'checked':'',
			'vc_shivering_recovery_room_events'				=> ($rs->fields['c_shivering_recovery_room_events']!=NULL)?'checked':'',
			'vc_bradycardia_recovery_room_events'			=> ($rs->fields['c_bradycardia_recovery_room_events']!=NULL)?'checked':'',
			'vc_hypothension_recovery_room_events'			=> ($rs->fields['c_hypothension_recovery_room_events']!=NULL)?'checked':'',
			'vc_hypertension_recovery_room_events'			=> ($rs->fields['c_hypertension_recovery_room_events']!=NULL)?'checked':'',
			'vc_resp_distress_recovery_room_events'			=> ($rs->fields['c_resp_distress_recovery_room_events']!=NULL)?'checked':'',
			'vc_iv_access_recovery_room_events'				=> ($rs->fields['c_iv_access_recovery_room_events']!=NULL)?'checked':'',
			'vc_restlessness_recovery_room_events'			=> ($rs->fields['c_restlessness_recovery_room_events']!=NULL)?'checked':'',
			'vc_inadequate_recovery_room_events'				=> ($rs->fields['c_inadequate_recovery_room_events']!=NULL)?'checked':'',
			'vc_surgical_complication_recovery_room_events'	=> ($rs->fields['c_surgical_complication_recovery_room_events']!=NULL)?'checked':'',
			'vc_other_recovery_room_events'					=> ($rs->fields['c_other_recovery_room_events']!=NULL)?'checked':'',
			'vother_recovery_room_events'					=> $rs->fields['other_recovery_room_events'],
			'vga_nurse_recovery_room_events'					=> $rs->fields['ga_nurse_recovery_room_events'],
			
			'VREGPID' =>  $regpid,
        	'VPID'  =>  $pid,
			'Simpan'=>$base->getLang('Simpan'),
			'SID'		=>	MYSID,
            
            //icep
            'CB_IOE' => $cb_ioe,
            'CB_INTU' => $cb_intu,
            'CB_FLUID' => $cb_fluid,
            'CB_CARDIO' => $cb_cardio,
            'CB_ANAES' => $cb_anaes,
            'CB_TYPE_ANES' => $cb_type_anes,
            'CB_GI' => $cb_gi,
			));
		$this->tpl = $tpl;
	}	
	
	function sub_form_post_anaesthesia_recovery_act($base)
	{		
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$rec = $this->P;
		
		$rec['c_ihd_pre_existing_disease']						= ($this->get_var('c_ihd_pre_existing_disease')!=NULL)?$this->get_var('c_ihd_pre_existing_disease'):'null';
		$rec['c_hpt_pre_existing_disease']						= ($this->get_var('c_hpt_pre_existing_disease')!=NULL)?$this->get_var('c_hpt_pre_existing_disease'):'null';
		$rec['c_dm_pre_existing_disease']						= ($this->get_var('c_dm_pre_existing_disease')!=NULL)?$this->get_var('c_dm_pre_existing_disease'):'null';
		$rec['c_tobacco_abuse_pre_existing_disease']			= ($this->get_var('c_tobacco_abuse_pre_existing_disease')!=NULL)?$this->get_var('c_tobacco_abuse_pre_existing_disease'):'null';
		$rec['c_coad_pre_existing_disease']					= ($this->get_var('c_coad_pre_existing_disease')!=NULL)?$this->get_var('c_coad_pre_existing_disease'):'null';
		$rec['c_asthma_pre_existing_disease']					= ($this->get_var('c_asthma_pre_existing_disease')!=NULL)?$this->get_var('c_asthma_pre_existing_disease'):'null';
		$rec['c_alcohol_abuse_pre_existing_disease']			= ($this->get_var('c_alcohol_abuse_pre_existing_disease')!=NULL)?$this->get_var('c_alcohol_abuse_pre_existing_disease'):'null';
		$rec['c_obesty_pre_existing_disease']					= ($this->get_var('c_obesty_pre_existing_disease')!=NULL)?$this->get_var('c_obesty_pre_existing_disease'):'null';
		$rec['c_other_pre_existing_disease']					= ($this->get_var('c_other_pre_existing_disease')!=NULL)?$this->get_var('c_other_pre_existing_disease'):'null';
		$rec['other_pre_existing_disease']						= ($this->get_var('other_pre_existing_disease')!=NULL)?$this->get_var('other_pre_existing_disease'):'null';
		$rec['c_uneventful_intra_operative_events']			= ($this->get_var('c_uneventful_intra_operative_events')!=NULL)?$this->get_var('c_uneventful_intra_operative_events'):'null';
		$rec['c_iv_acces_intra_operative_events']				= ($this->get_var('c_iv_acces_intra_operative_events')!=NULL)?$this->get_var('c_iv_acces_intra_operative_events'):'null';
		$rec['c_difficult_intubation_intra_operative_events']	= ($this->get_var('c_difficult_intubation_intra_operative_events')!=NULL)?$this->get_var('c_difficult_intubation_intra_operative_events'):'null';
		$rec['c_failed_intubation_intra_operative_events']		= ($this->get_var('c_failed_intubation_intra_operative_events')!=NULL)?$this->get_var('c_failed_intubation_intra_operative_events'):'null';
		$rec['c_aspiration_intra_operative_events']			= ($this->get_var('c_aspiration_intra_operative_events')!=NULL)?$this->get_var('c_aspiration_intra_operative_events'):'null';
		$rec['c_hypoventilation_intra_operative_events']		= ($this->get_var('c_hypoventilation_intra_operative_events')!=NULL)?$this->get_var('c_hypoventilation_intra_operative_events'):'null';
		$rec['c_airway_obstruction_intra_operative_events']	= ($this->get_var('c_airway_obstruction_intra_operative_events')!=NULL)?$this->get_var('c_airway_obstruction_intra_operative_events'):'null';
		$rec['c_laryngospasm_intra_operative_events']			= ($this->get_var('c_laryngospasm_intra_operative_events')!=NULL)?$this->get_var('c_laryngospasm_intra_operative_events'):'null';
		$rec['c_bronchospasm_intra_operative_events']			= ($this->get_var('c_bronchospasm_intra_operative_events')!=NULL)?$this->get_var('c_bronchospasm_intra_operative_events'):'null';
		$rec['c_hypotension_intra_operative_events']			= ($this->get_var('c_hypotension_intra_operative_events')!=NULL)?$this->get_var('c_hypotension_intra_operative_events'):'null';
		$rec['c_hypertension_intra_operative_events']			= ($this->get_var('c_hypertension_intra_operative_events')!=NULL)?$this->get_var('c_hypertension_intra_operative_events'):'null';
		$rec['c_arrhythmias_intra_operative_events']			= ($this->get_var('c_arrhythmias_intra_operative_events')!=NULL)?$this->get_var('c_arrhythmias_intra_operative_events'):'null';
		$rec['c_myocardial_ischaemia_intra_operative_events']	= ($this->get_var('c_myocardial_ischaemia_intra_operative_events')!=NULL)?$this->get_var('c_myocardial_ischaemia_intra_operative_events'):'null';
		$rec['c_convulsion_intra_operative_events']			= ($this->get_var('c_convulsion_intra_operative_events')!=NULL)?$this->get_var('c_convulsion_intra_operative_events'):'null';
		$rec['c_total_spinal_intra_operative_events']			= ($this->get_var('c_total_spinal_intra_operative_events')!=NULL)?$this->get_var('c_total_spinal_intra_operative_events'):'null';
		$rec['c_shivering_intra_operative_events']				= ($this->get_var('c_shivering_intra_operative_events')!=NULL)?$this->get_var('c_shivering_intra_operative_events'):'null';
		$rec['c_hypothermia_intra_operative_events']			= ($this->get_var('c_hypothermia_intra_operative_events')!=NULL)?$this->get_var('c_hypothermia_intra_operative_events'):'null';
		$rec['c_prolonged_reversal_intra_operative_events']	= ($this->get_var('c_prolonged_reversal_intra_operative_events')!=NULL)?$this->get_var('c_prolonged_reversal_intra_operative_events'):'null';
		$rec['c_equipment_failure_intra_operative_events']		= ($this->get_var('c_equipment_failure_intra_operative_events')!=NULL)?$this->get_var('c_equipment_failure_intra_operative_events'):'null';
		$rec['c_drug_reaction_intra_operative_events']			= ($this->get_var('c_drug_reaction_intra_operative_events')!=NULL)?$this->get_var('c_drug_reaction_intra_operative_events'):'null';
		$rec['c_partial_block_intra_operative_events']			= ($this->get_var('c_partial_block_intra_operative_events')!=NULL)?$this->get_var('c_partial_block_intra_operative_events'):'null';
		$rec['c_failed_regional_intra_operative_events']		= ($this->get_var('c_failed_regional_intra_operative_events')!=NULL)?$this->get_var('c_failed_regional_intra_operative_events'):'null';
		$rec['c_other_intra_operative_events']					= ($this->get_var('c_other_intra_operative_events')!=NULL)?$this->get_var('c_other_intra_operative_events'):'null';
		$rec['other_intra_operative_events']					= ($this->get_var('other_intra_operative_events')!=NULL)?$this->get_var('other_intra_operative_events'):'null';
		$rec['anaesthetist_intra_operative_events']			= ($this->get_var('anaesthetist_intra_operative_events')!=NULL)?$this->get_var('anaesthetist_intra_operative_events'):'null';
		$rec['blood_transfusion_t']							= $vblood_transfusion_t;
		$rec['blood_transfusion_f']							= $vblood_transfusion_f;
		$rec['c_central_depression_recovery_room_events']		= ($this->get_var('c_central_depression_recovery_room_events')!=NULL)?$this->get_var('c_central_depression_recovery_room_events'):'null';
		$rec['c_nausea_recovery_room_events']					= ($this->get_var('c_nausea_recovery_room_events')!=NULL)?$this->get_var('c_nausea_recovery_room_events'):'null';
		$rec['c_vomiting_recovery_room_events']				= ($this->get_var('c_vomiting_recovery_room_events')!=NULL)?$this->get_var('c_vomiting_recovery_room_events'):'null';
		$rec['c_shivering_recovery_room_events']				= ($this->get_var('c_shivering_recovery_room_events')!=NULL)?$this->get_var('c_shivering_recovery_room_events'):'null';
		$rec['c_bradycardia_recovery_room_events']				= ($this->get_var('c_bradycardia_recovery_room_events')!=NULL)?$this->get_var('c_bradycardia_recovery_room_events'):'null';
		$rec['c_hypothension_recovery_room_events']			= ($this->get_var('c_hypothension_recovery_room_events')!=NULL)?$this->get_var('c_hypothension_recovery_room_events'):'null';
		$rec['c_hypertension_recovery_room_events']			= ($this->get_var('c_hypertension_recovery_room_events')!=NULL)?$this->get_var('c_hypertension_recovery_room_events'):'null';
		$rec['c_resp_distress_recovery_room_events']			= ($this->get_var('c_resp_distress_recovery_room_events')!=NULL)?$this->get_var('c_resp_distress_recovery_room_events'):'null';
		$rec['c_iv_access_recovery_room_events']				= ($this->get_var('c_iv_access_recovery_room_events')!=NULL)?$this->get_var('c_iv_access_recovery_room_events'):'null';
		$rec['c_restlessness_recovery_room_events']			= ($this->get_var('c_restlessness_recovery_room_events')!=NULL)?$this->get_var('c_restlessness_recovery_room_events'):'null';
		$rec['c_inadequate_recovery_room_events']				= ($this->get_var('c_inadequate_recovery_room_events')!=NULL)?$this->get_var('c_inadequate_recovery_room_events'):'null';
		$rec['c_surgical_complication_recovery_room_events']	= ($this->get_var('c_surgical_complication_recovery_room_events')!=NULL)?$this->get_var('c_surgical_complication_recovery_room_events'):'null';
		$rec['c_other_recovery_room_events']					= ($this->get_var('c_other_recovery_room_events')!=NULL)?$this->get_var('c_other_recovery_room_events'):'null';
		$rec['other_recovery_room_events']						= ($this->get_var('other_recovery_room_events')!=NULL)?$this->get_var('other_recovery_room_events'):'null';
		$rec['ga_nurse_recovery_room_events']					= ($this->get_var('ga_nurse_recovery_room_events')!=NULL)?$this->get_var('ga_nurse_recovery_room_events'):'null';
		
		$rec['g_flag'] = "1";
				
		$sql = "SELECT * FROM dok_keperawatan WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF) {						
			$sqlu = $base->db->getUpdateSql($rs, $rec);
		} else {
			$rec['pid'] = $pid;
			$rec['regpid'] = $regpid;
			$sqlu = $base->db->getInsertSql($rs, $rec);
		}			
		$base->dbQuery($sqlu);		
		$this->redirect('?mod=dok_keperawatan_frame&cmd=form_post_anaesthesia_recovery&regpid='.$regpid.'&pid='.$pid.'&var_be=6&viewonly=no&'.MYSID);		
	}
	
	function sub_form_recovery_room_events($base)
	{
		$tpl = $base->_get_tpl('form_recovery_room_events.html');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$sql = "SELECT * FROM dok_keperawatan WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		
		//jika flag masih kosong maka langsung di set mode nya menjadi 1
		if ($rs->fields['h_flag'] == '1')
			$edit_mode	=	$this->get_var('edit_mode',0);
		else
			$edit_mode	=	1;
		
		//ambil nilai dkid-nya (jika ada)
		$dkid = $rs->fields['dkid'];
		$tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'form_recovery_room_events');
        
        $sqp = "SELECT nama,pid FROM list_perawat order by nama";
		$rp1 = $base->dbQuery($sqp);
		$rp2 = $base->dbQuery($sqp);
        ($edit_mode==0)? $cb_mode='disabled' : '';
        $p_ruangan = $rp1->getMenu2('pas_ruangan', $rs->fields['pas_perawat_ruangan'], true, false, 0, 'class="textbox" '.$cb_mode);
		$p_ruang_pemulihan = $rp2->getMenu2('pas_ruang_pemulihan', $rs->fields['pas_perawat_ruang_pemulihan'], true, false, 0, 'class="textbox" '.$cb_mode);
				
		$tpl->assign(array(
			'vregpid'					=>	$regpid,
			'vpid'						=>	$pid,
			'motorik_1_tiba_di_rr'		=>	($rs->fields['motorik_1_tiba_di_rr']!=NULL)?'checked':'',
			'motorik_1_15'				=>	($rs->fields['motorik_1_15']!=NULL)?'checked':'',
			'motorik_1_keluar_dr_rr'	=>	($rs->fields['motorik_1_keluar_dr_rr']!=NULL)?'checked':'',
			'motorik_2_tiba_di_rr'		=>	($rs->fields['motorik_2_tiba_di_rr']!=NULL)?'checked':'',
			'motorik_2_15'				=>	($rs->fields['motorik_2_15']!=NULL)?'checked':'',
			'motorik_2_keluar_dr_rr'	=>	($rs->fields['motorik_2_keluar_dr_rr']!=NULL)?'checked':'',
			'motorik_3_tiba_di_rr'		=>	($rs->fields['motorik_3_tiba_di_rr']!=NULL)?'checked':'',
			'motorik_3_15'				=>	($rs->fields['motorik_3_15']!=NULL)?'checked':'',
			'motorik_3_keluar_dr_rr'	=>	($rs->fields['motorik_3_keluar_dr_rr']!=NULL)?'checked':'',
			
			'respirasi_1_tiba_di_rr'	=>	($rs->fields['respirasi_1_tiba_di_rr']!=NULL)?'checked':'',
			'respirasi_1_15'			=>	($rs->fields['respirasi_1_15']!=NULL)?'checked':'',
			'respirasi_1_keluar_dr_rr'	=>	($rs->fields['respirasi_1_keluar_dr_rr']!=NULL)?'checked':'',
			'respirasi_2_tiba_di_rr'	=>	($rs->fields['respirasi_2_tiba_di_rr']!=NULL)?'checked':'',
			'respirasi_2_15'			=>	($rs->fields['respirasi_2_15']!=NULL)?'checked':'',
			'respirasi_2_keluar_dr_rr'	=>	($rs->fields['respirasi_2_keluar_dr_rr']!=NULL)?'checked':'',
			'respirasi_3_tiba_di_rr'	=>	($rs->fields['respirasi_3_tiba_di_rr']!=NULL)?'checked':'',
			'respirasi_3_15'			=>	($rs->fields['respirasi_3_15']!=NULL)?'checked':'',
			'respirasi_3_keluar_dr_rr'	=>	($rs->fields['respirasi_3_keluar_dr_rr']!=NULL)?'checked':'',
			
			'sirkulasi_1_tiba_di_rr'	=>	($rs->fields['sirkulasi_1_tiba_di_rr']!=NULL)?'checked':'',
			'sirkulasi_1_15'			=>	($rs->fields['sirkulasi_1_15']!=NULL)?'checked':'',
			'sirkulasi_1_keluar_dr_rr'	=>	($rs->fields['sirkulasi_1_keluar_dr_rr']!=NULL)?'checked':'',
			'sirkulasi_2_tiba_di_rr'	=>	($rs->fields['sirkulasi_2_tiba_di_rr']!=NULL)?'checked':'',
			'sirkulasi_2_15'			=>	($rs->fields['sirkulasi_2_15']!=NULL)?'checked':'',
			'sirkulasi_2_keluar_dr_rr'	=>	($rs->fields['sirkulasi_2_keluar_dr_rr']!=NULL)?'checked':'',
			'sirkulasi_3_tiba_di_rr'	=>	($rs->fields['sirkulasi_3_tiba_di_rr']!=NULL)?'checked':'',
			'sirkulasi_3_15'			=>	($rs->fields['sirkulasi_3_15']!=NULL)?'checked':'',
			'sirkulasi_3_keluar_dr_rr'	=>	($rs->fields['sirkulasi_3_keluar_dr_rr']!=NULL)?'checked':'',
			
			'kesadaran_1_tiba_di_rr'	=>	($rs->fields['kesadaran_1_tiba_di_rr']!=NULL)?'checked':'',
			'kesadaran_1_15'			=>	($rs->fields['kesadaran_1_15']!=NULL)?'checked':'',
			'kesadaran_1_keluar_dr_rr'	=>	($rs->fields['kesadaran_1_keluar_dr_rr']!=NULL)?'checked':'',
			'kesadaran_2_tiba_di_rr'	=>	($rs->fields['kesadaran_2_tiba_di_rr']!=NULL)?'checked':'',
			'kesadaran_2_15'			=>	($rs->fields['kesadaran_2_15']!=NULL)?'checked':'',
			'kesadaran_2_keluar_dr_rr'	=>	($rs->fields['kesadaran_2_keluar_dr_rr']!=NULL)?'checked':'',
			'kesadaran_3_tiba_di_rr'	=>	($rs->fields['kesadaran_3_tiba_di_rr']!=NULL)?'checked':'',
			'kesadaran_3_15'			=>	($rs->fields['kesadaran_3_15']!=NULL)?'checked':'',
			'kesadaran_3_keluar_dr_rr'	=>	($rs->fields['kesadaran_3_keluar_dr_rr']!=NULL)?'checked':'',
			
			'perifer_1_tiba_di_rr'		=>	($rs->fields['perifer_1_tiba_di_rr']!=NULL)?'checked':'',
			'perifer_1_15'				=>	($rs->fields['perifer_1_15']!=NULL)?'checked':'',
			'perifer_1_keluar_dr_rr'	=>	($rs->fields['perifer_1_keluar_dr_rr']!=NULL)?'checked':'',
			'perifer_2_tiba_di_rr'		=>	($rs->fields['perifer_2_tiba_di_rr']!=NULL)?'checked':'',
			'perifer_2_15'				=>	($rs->fields['perifer_2_15']!=NULL)?'checked':'',
			'perifer_2_keluar_dr_rr'	=>	($rs->fields['perifer_2_keluar_dr_rr']!=NULL)?'checked':'',
			'perifer_3_tiba_di_rr'		=>	($rs->fields['perifer_3_tiba_di_rr']!=NULL)?'checked':'',
			'perifer_3_15'				=>	($rs->fields['perifer_3_15']!=NULL)?'checked':'',
			'perifer_3_keluar_dr_rr'	=>	($rs->fields['perifer_3_keluar_dr_rr']!=NULL)?'checked':'',
			
			'tiba_di_rr'				=>	($rs->fields['tiba_di_rr']!=NULL)?$rs->fields['tiba_di_rr']:0,
			'score_15'						=>	($rs->fields['score_15']!=NULL)?$rs->fields['score_15']:0,
			'keluar_dr_rr'				=>	($rs->fields['keluar_dr_rr']!=NULL)?$rs->fields['keluar_dr_rr']:0,
			
			
			// --------------- Terdakwa : Haekal ----------------- //
			'vmotorik_1_tiba_di_rr'		=>	($rs->fields['motorik_1_tiba_di_rr']!=NULL)?$rs->fields['motorik_1_tiba_di_rr']:-1,
			'vmotorik_1_15'				=>	($rs->fields['motorik_1_15']!=NULL)?$rs->fields['motorik_1_15']:-1,
			'vmotorik_1_keluar_dr_rr'	=>	($rs->fields['motorik_1_keluar_dr_rr']!=NULL)?$rs->fields['motorik_1_keluar_dr_rr']:-1,
			'vmotorik_2_tiba_di_rr'		=>	($rs->fields['motorik_2_tiba_di_rr']!=NULL)?$rs->fields['motorik_2_tiba_di_rr']:-1,
			'vmotorik_2_15'				=>	($rs->fields['motorik_2_15']!=NULL)?$rs->fields['motorik_2_15']:-1,
			'vmotorik_2_keluar_dr_rr'	=>	($rs->fields['motorik_2_keluar_dr_rr']!=NULL)?$rs->fields['motorik_2_keluar_dr_rr']:-1,
			'vmotorik_3_tiba_di_rr'		=>	($rs->fields['motorik_3_tiba_di_rr']!=NULL)?$rs->fields['motorik_3_tiba_di_rr']:-1,
			'vmotorik_3_15'				=>	($rs->fields['motorik_3_15']!=NULL)?$rs->fields['motorik_3_15']:-1,
			'vmotorik_3_keluar_dr_rr'	=>	($rs->fields['motorik_3_keluar_dr_rr']!=NULL)?$rs->fields['motorik_3_keluar_dr_rr']:-1,
			
			'vrespirasi_1_tiba_di_rr'	=>	($rs->fields['respirasi_1_tiba_di_rr']!=NULL)?$rs->fields['respirasi_1_tiba_di_rr']:-1,
			'vrespirasi_1_15'			=>	($rs->fields['respirasi_1_15']!=NULL)?$rs->fields['respirasi_1_15']:-1,
			'vrespirasi_1_keluar_dr_rr'	=>	($rs->fields['respirasi_1_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_1_keluar_dr_rr']:-1,
			'vrespirasi_2_tiba_di_rr'	=>	($rs->fields['respirasi_2_tiba_di_rr']!=NULL)?$rs->fields['respirasi_2_tiba_di_rr']:-1,
			'vrespirasi_2_15'			=>	($rs->fields['respirasi_2_15']!=NULL)?$rs->fields['respirasi_2_15']:-1,
			'vrespirasi_2_keluar_dr_rr'	=>	($rs->fields['respirasi_2_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_2_keluar_dr_rr']:-1,
			'vrespirasi_3_tiba_di_rr'	=>	($rs->fields['respirasi_3_tiba_di_rr']!=NULL)?$rs->fields['respirasi_3_tiba_di_rr']:-1,
			'vrespirasi_3_15'			=>	($rs->fields['respirasi_3_15']!=NULL)?$rs->fields['respirasi_3_15']:-1,
			'vrespirasi_3_keluar_dr_rr'	=>	($rs->fields['respirasi_3_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_3_keluar_dr_rr']:-1,
			
			'vsirkulasi_1_tiba_di_rr'	=>	($rs->fields['sirkulasi_1_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_1_tiba_di_rr']:-1,
			'vsirkulasi_1_15'			=>	($rs->fields['sirkulasi_1_15']!=NULL)?$rs->fields['sirkulasi_1_15']:-1,
			'vsirkulasi_1_keluar_dr_rr'	=>	($rs->fields['sirkulasi_1_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_1_keluar_dr_rr']:-1,
			'vsirkulasi_2_tiba_di_rr'	=>	($rs->fields['sirkulasi_2_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_2_tiba_di_rr']:-1,
			'vsirkulasi_2_15'			=>	($rs->fields['sirkulasi_2_15']!=NULL)?$rs->fields['sirkulasi_2_15']:-1,
			'vsirkulasi_2_keluar_dr_rr'	=>	($rs->fields['sirkulasi_2_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_2_keluar_dr_rr']:-1,
			'vsirkulasi_3_tiba_di_rr'	=>	($rs->fields['sirkulasi_3_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_3_tiba_di_rr']:-1,
			'vsirkulasi_3_15'			=>	($rs->fields['sirkulasi_3_15']!=NULL)?$rs->fields['sirkulasi_3_15']:-1,
			'vsirkulasi_3_keluar_dr_rr'	=>	($rs->fields['sirkulasi_3_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_3_keluar_dr_rr']:-1,
			
			'vkesadaran_1_tiba_di_rr'	=>	($rs->fields['kesadaran_1_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_1_tiba_di_rr']:-1,
			'vkesadaran_1_15'			=>	($rs->fields['kesadaran_1_15']!=NULL)?$rs->fields['kesadaran_1_15']:-1,
			'vkesadaran_1_keluar_dr_rr'	=>	($rs->fields['kesadaran_1_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_1_keluar_dr_rr']:-1,
			'vkesadaran_2_tiba_di_rr'	=>	($rs->fields['kesadaran_2_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_2_tiba_di_rr']:-1,
			'vkesadaran_2_15'			=>	($rs->fields['kesadaran_2_15']!=NULL)?$rs->fields['kesadaran_2_15']:-1,
			'vkesadaran_2_keluar_dr_rr'	=>	($rs->fields['kesadaran_2_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_2_keluar_dr_rr']:-1,
			'vkesadaran_3_tiba_di_rr'	=>	($rs->fields['kesadaran_3_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_3_tiba_di_rr']:-1,
			'vkesadaran_3_15'			=>	($rs->fields['kesadaran_3_15']!=NULL)?$rs->fields['kesadaran_3_15']:-1,
			'vkesadaran_3_keluar_dr_rr'	=>	($rs->fields['kesadaran_3_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_3_keluar_dr_rr']:-1,
			
			'vperifer_1_tiba_di_rr'		=>	($rs->fields['perifer_1_tiba_di_rr']!=NULL)?$rs->fields['perifer_1_tiba_di_rr']:-1,
			'vperifer_1_15'				=>	($rs->fields['perifer_1_15']!=NULL)?$rs->fields['perifer_1_15']:-1,
			'vperifer_1_keluar_dr_rr'	=>	($rs->fields['perifer_1_keluar_dr_rr']!=NULL)?$rs->fields['perifer_1_keluar_dr_rr']:-1,
			'vperifer_2_tiba_di_rr'		=>	($rs->fields['perifer_2_tiba_di_rr']!=NULL)?$rs->fields['perifer_2_tiba_di_rr']:-1,
			'vperifer_2_15'				=>	($rs->fields['perifer_2_15']!=NULL)?$rs->fields['perifer_2_15']:-1,
			'vperifer_2_keluar_dr_rr'	=>	($rs->fields['perifer_2_keluar_dr_rr']!=NULL)?$rs->fields['perifer_2_keluar_dr_rr']:-1,
			'vperifer_3_tiba_di_rr'		=>	($rs->fields['perifer_3_tiba_di_rr']!=NULL)?$rs->fields['perifer_3_tiba_di_rr']:-1,
			'vperifer_3_15'				=>	($rs->fields['perifer_3_15']!=NULL)?$rs->fields['perifer_3_15']:-1,
			'vperifer_3_keluar_dr_rr'	=>	($rs->fields['perifer_3_keluar_dr_rr']!=NULL)?$rs->fields['perifer_3_keluar_dr_rr']:-1,
			
			
			/* ----------------------------------------------------------------------------------------------------------------------- */
			'vvmotorik_1_tiba_di_rr'		=>	($rs->fields['motorik_1_tiba_di_rr']!=NULL)?$rs->fields['motorik_1_tiba_di_rr']:'',
			'vvmotorik_1_15'				=>	($rs->fields['motorik_1_15']!=NULL)?$rs->fields['motorik_1_15']:'',
			'vvmotorik_1_keluar_dr_rr'	=>	($rs->fields['motorik_1_keluar_dr_rr']!=NULL)?$rs->fields['motorik_1_keluar_dr_rr']:'',
			'vvmotorik_2_tiba_di_rr'		=>	($rs->fields['motorik_2_tiba_di_rr']!=NULL)?$rs->fields['motorik_2_tiba_di_rr']:'',
			'vvmotorik_2_15'				=>	($rs->fields['motorik_2_15']!=NULL)?$rs->fields['motorik_2_15']:'',
			'vvmotorik_2_keluar_dr_rr'	=>	($rs->fields['motorik_2_keluar_dr_rr']!=NULL)?$rs->fields['motorik_2_keluar_dr_rr']:'',
			'vvmotorik_3_tiba_di_rr'		=>	($rs->fields['motorik_3_tiba_di_rr']!=NULL)?$rs->fields['motorik_3_tiba_di_rr']:'',
			'vvmotorik_3_15'				=>	($rs->fields['motorik_3_15']!=NULL)?$rs->fields['motorik_3_15']:'',
			'vvmotorik_3_keluar_dr_rr'	=>	($rs->fields['motorik_3_keluar_dr_rr']!=NULL)?$rs->fields['motorik_3_keluar_dr_rr']:'',
			
			'vvrespirasi_1_tiba_di_rr'	=>	($rs->fields['respirasi_1_tiba_di_rr']!=NULL)?$rs->fields['respirasi_1_tiba_di_rr']:'',
			'vvrespirasi_1_15'			=>	($rs->fields['respirasi_1_15']!=NULL)?$rs->fields['respirasi_1_15']:'',
			'vvrespirasi_1_keluar_dr_rr'	=>	($rs->fields['respirasi_1_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_1_keluar_dr_rr']:'',
			'vvrespirasi_2_tiba_di_rr'	=>	($rs->fields['respirasi_2_tiba_di_rr']!=NULL)?$rs->fields['respirasi_2_tiba_di_rr']:'',
			'vvrespirasi_2_15'			=>	($rs->fields['respirasi_2_15']!=NULL)?$rs->fields['respirasi_2_15']:'',
			'vvrespirasi_2_keluar_dr_rr'	=>	($rs->fields['respirasi_2_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_2_keluar_dr_rr']:'',
			'vvrespirasi_3_tiba_di_rr'	=>	($rs->fields['respirasi_3_tiba_di_rr']!=NULL)?$rs->fields['respirasi_3_tiba_di_rr']:'',
			'vvrespirasi_3_15'			=>	($rs->fields['respirasi_3_15']!=NULL)?$rs->fields['respirasi_3_15']:'',
			'vvrespirasi_3_keluar_dr_rr'	=>	($rs->fields['respirasi_3_keluar_dr_rr']!=NULL)?$rs->fields['respirasi_3_keluar_dr_rr']:'',
			
			'vvsirkulasi_1_tiba_di_rr'	=>	($rs->fields['sirkulasi_1_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_1_tiba_di_rr']:'',
			'vvsirkulasi_1_15'			=>	($rs->fields['sirkulasi_1_15']!=NULL)?$rs->fields['sirkulasi_1_15']:'',
			'vvsirkulasi_1_keluar_dr_rr'	=>	($rs->fields['sirkulasi_1_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_1_keluar_dr_rr']:'',
			'vvsirkulasi_2_tiba_di_rr'	=>	($rs->fields['sirkulasi_2_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_2_tiba_di_rr']:'',
			'vvsirkulasi_2_15'			=>	($rs->fields['sirkulasi_2_15']!=NULL)?$rs->fields['sirkulasi_2_15']:'',
			'vvsirkulasi_2_keluar_dr_rr'	=>	($rs->fields['sirkulasi_2_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_2_keluar_dr_rr']:'',
			'vvsirkulasi_3_tiba_di_rr'	=>	($rs->fields['sirkulasi_3_tiba_di_rr']!=NULL)?$rs->fields['sirkulasi_3_tiba_di_rr']:'',
			'vvsirkulasi_3_15'			=>	($rs->fields['sirkulasi_3_15']!=NULL)?$rs->fields['sirkulasi_3_15']:'',
			'vvsirkulasi_3_keluar_dr_rr'	=>	($rs->fields['sirkulasi_3_keluar_dr_rr']!=NULL)?$rs->fields['sirkulasi_3_keluar_dr_rr']:'',
			
			'vvkesadaran_1_tiba_di_rr'	=>	($rs->fields['kesadaran_1_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_1_tiba_di_rr']:'',
			'vvkesadaran_1_15'			=>	($rs->fields['kesadaran_1_15']!=NULL)?$rs->fields['kesadaran_1_15']:'',
			'vvkesadaran_1_keluar_dr_rr'	=>	($rs->fields['kesadaran_1_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_1_keluar_dr_rr']:'',
			'vvkesadaran_2_tiba_di_rr'	=>	($rs->fields['kesadaran_2_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_2_tiba_di_rr']:'',
			'vvkesadaran_2_15'			=>	($rs->fields['kesadaran_2_15']!=NULL)?$rs->fields['kesadaran_2_15']:'',
			'vvkesadaran_2_keluar_dr_rr'	=>	($rs->fields['kesadaran_2_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_2_keluar_dr_rr']:'',
			'vvkesadaran_3_tiba_di_rr'	=>	($rs->fields['kesadaran_3_tiba_di_rr']!=NULL)?$rs->fields['kesadaran_3_tiba_di_rr']:'',
			'vvkesadaran_3_15'			=>	($rs->fields['kesadaran_3_15']!=NULL)?$rs->fields['kesadaran_3_15']:'',
			'vvkesadaran_3_keluar_dr_rr'	=>	($rs->fields['kesadaran_3_keluar_dr_rr']!=NULL)?$rs->fields['kesadaran_3_keluar_dr_rr']:'',
			
			'vvperifer_1_tiba_di_rr'		=>	($rs->fields['perifer_1_tiba_di_rr']!=NULL)?$rs->fields['perifer_1_tiba_di_rr']:'',
			'vvperifer_1_15'				=>	($rs->fields['perifer_1_15']!=NULL)?$rs->fields['perifer_1_15']:'',
			'vvperifer_1_keluar_dr_rr'	=>	($rs->fields['perifer_1_keluar_dr_rr']!=NULL)?$rs->fields['perifer_1_keluar_dr_rr']:'',
			'vvperifer_2_tiba_di_rr'		=>	($rs->fields['perifer_2_tiba_di_rr']!=NULL)?$rs->fields['perifer_2_tiba_di_rr']:'',
			'vvperifer_2_15'				=>	($rs->fields['perifer_2_15']!=NULL)?$rs->fields['perifer_2_15']:'',
			'vvperifer_2_keluar_dr_rr'	=>	($rs->fields['perifer_2_keluar_dr_rr']!=NULL)?$rs->fields['perifer_2_keluar_dr_rr']:'',
			'vvperifer_3_tiba_di_rr'		=>	($rs->fields['perifer_3_tiba_di_rr']!=NULL)?$rs->fields['perifer_3_tiba_di_rr']:'',
			'vvperifer_3_15'				=>	($rs->fields['perifer_3_15']!=NULL)?$rs->fields['perifer_3_15']:'',
			'vvperifer_3_keluar_dr_rr'	=>	($rs->fields['perifer_3_keluar_dr_rr']!=NULL)?$rs->fields['perifer_3_keluar_dr_rr']:'',
			
			'VREGPID'	=> 	$regpid,			
			'VPID'		=> 	$pid,
			'SID'		=>	MYSID,
			'Simpan'	=>	$base->getLang('Simpan'),
            
            //icep
            'Memanggil perawat ruangan jam'=>$base->getLang('Memanggil perawat ruangan jam'),
			'Perawat datang jam'=>$base->getLang('Perawat datang jam'),
			'Nama Perawat Ruangan'=>$base->getLang('Nama Perawat Ruangan'),
			'Barang yang diserahkan melalui perawat ruangan'=>$base->getLang('Barang yang diserahkan melalui perawat ruangan'),
			'Jam Pemberitahuan kepada keluarga pasien'=>$base->getLang('Jam Pemberitahuan kepada keluarga pasien'),

            'v_d_panggil_jam'				=> 		$this->get_var('d_panggil_jam', $rs->fields['d_panggil_jam']),
            'v_d_datang_jam'				=> 		$this->get_var('d_datang_jam', $rs->fields['d_datang_jam']),
            'v_d_nama_perawat'				=> 		$this->get_var('d_nama_perawat', $rs->fields['d_nama_perawat']),
            'v_d_barang_diserahkan'			=> 		$this->get_var('d_barang_diserahkan', $rs->fields['d_barang_diserahkan']),
            'v_d_pemberitahuan'				=> 		$this->get_var('d_pemberitahuan', $rs->fields['d_pemberitahuan']),
            
            'VPerawat_Ruangan' => $p_ruangan,
            'VPerawat_Ruang_Pemulihan' => $p_ruang_pemulihan,
            //endicep
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_form_recovery_room_events_act($base)
	{
		//die("icep");
        $pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$rec = $this->P;
						
		// ------------- Terdakwa : Haekal -------------- //
		$rec['motorik_1_tiba_di_rr']		=	($this->get_var('vmotorik_1_tiba_di_rr')!=-1)?$this->get_var('vmotorik_1_tiba_di_rr'):'null';
		$rec['motorik_1_15']				=	($this->get_var('vmotorik_1_15')!=-1)?$this->get_var('vmotorik_1_15'):'null';
		$rec['motorik_1_keluar_dr_rr']		=	($this->get_var('vmotorik_1_keluar_dr_rr')!=-1)?$this->get_var('vmotorik_1_keluar_dr_rr'):'null';
		$rec['motorik_2_tiba_di_rr']		=	($this->get_var('vmotorik_2_tiba_di_rr')!=-1)?$this->get_var('vmotorik_2_tiba_di_rr'):'null';
		$rec['motorik_2_15']				=	($this->get_var('vmotorik_2_15')!=-1)?$this->get_var('vmotorik_2_15'):'null';
		$rec['motorik_2_keluar_dr_rr']		=	($this->get_var('vmotorik_2_keluar_dr_rr')!=-1)?$this->get_var('vmotorik_2_keluar_dr_rr'):'null';
		$rec['motorik_3_tiba_di_rr']		=	($this->get_var('vmotorik_3_tiba_di_rr')!=-1)?$this->get_var('vmotorik_3_tiba_di_rr'):'null';
		$rec['motorik_3_15']				=	($this->get_var('vmotorik_3_15')!=-1)?$this->get_var('vmotorik_3_15'):'null';
		$rec['motorik_3_keluar_dr_rr']		=	($this->get_var('vmotorik_3_keluar_dr_rr')!=-1)?$this->get_var('vmotorik_3_keluar_dr_rr'):'null';
		
		$rec['respirasi_1_tiba_di_rr']		=	($this->get_var('vrespirasi_1_tiba_di_rr')!=-1)?$this->get_var('vrespirasi_1_tiba_di_rr'):'null';
		$rec['respirasi_1_15']				=	($this->get_var('vrespirasi_1_15')!=-1)?$this->get_var('vrespirasi_1_15'):'null';
		$rec['respirasi_1_keluar_dr_rr']	=	($this->get_var('vrespirasi_1_keluar_dr_rr')!=-1)?$this->get_var('vrespirasi_1_keluar_dr_rr'):'null';
		$rec['respirasi_2_tiba_di_rr']		=	($this->get_var('vrespirasi_2_tiba_di_rr')!=-1)?$this->get_var('vrespirasi_2_tiba_di_rr'):'null';
		$rec['respirasi_2_15']				=	($this->get_var('vrespirasi_2_15')!=-1)?$this->get_var('vrespirasi_2_15'):'null';
		$rec['respirasi_2_keluar_dr_rr']	=	($this->get_var('vrespirasi_2_keluar_dr_rr')!=-1)?$this->get_var('vrespirasi_2_keluar_dr_rr'):'null';
		$rec['respirasi_3_tiba_di_rr']		=	($this->get_var('vrespirasi_3_tiba_di_rr')!=-1)?$this->get_var('vrespirasi_3_tiba_di_rr'):'null';
		$rec['respirasi_3_15']				=	($this->get_var('vrespirasi_3_15')!=-1)?$this->get_var('vrespirasi_3_15'):'null';
		$rec['respirasi_3_keluar_dr_rr']	=	($this->get_var('vrespirasi_3_keluar_dr_rr')!=-1)?$this->get_var('vrespirasi_3_keluar_dr_rr'):'null';
		
		$rec['sirkulasi_1_tiba_di_rr']		=	($this->get_var('vsirkulasi_1_tiba_di_rr')!=-1)?$this->get_var('vsirkulasi_1_tiba_di_rr'):'null';
		$rec['sirkulasi_1_15']				=	($this->get_var('vsirkulasi_1_15')!=-1)?$this->get_var('vsirkulasi_1_15'):'null';
		$rec['sirkulasi_1_keluar_dr_rr']	=	($this->get_var('vsirkulasi_1_keluar_dr_rr')!=-1)?$this->get_var('vsirkulasi_1_keluar_dr_rr'):'null';
		$rec['sirkulasi_2_tiba_di_rr']		=	($this->get_var('vsirkulasi_2_tiba_di_rr')!=-1)?$this->get_var('vsirkulasi_2_tiba_di_rr'):'null';
		$rec['sirkulasi_2_15']				=	($this->get_var('vsirkulasi_2_15')!=-1)?$this->get_var('vsirkulasi_2_15'):'null';
		$rec['sirkulasi_2_keluar_dr_rr']	=	($this->get_var('vsirkulasi_2_keluar_dr_rr')!=-1)?$this->get_var('vsirkulasi_2_keluar_dr_rr'):'null';
		$rec['sirkulasi_3_tiba_di_rr']		=	($this->get_var('vsirkulasi_3_tiba_di_rr')!=-1)?$this->get_var('vsirkulasi_3_tiba_di_rr'):'null';
		$rec['sirkulasi_3_15']				=	($this->get_var('vsirkulasi_3_15')!=-1)?$this->get_var('vsirkulasi_3_15'):'null';
		$rec['sirkulasi_3_keluar_dr_rr']	=	($this->get_var('vsirkulasi_3_keluar_dr_rr')!=-1)?$this->get_var('vsirkulasi_3_keluar_dr_rr'):'null';
		
		$rec['kesadaran_1_tiba_di_rr']		=	($this->get_var('vkesadaran_1_tiba_di_rr')!=-1)?$this->get_var('vkesadaran_1_tiba_di_rr'):'null';
		$rec['kesadaran_1_15']				=	($this->get_var('vkesadaran_1_15')!=-1)?$this->get_var('vkesadaran_1_15'):'null';
		$rec['kesadaran_1_keluar_dr_rr']	=	($this->get_var('vkesadaran_1_keluar_dr_rr')!=-1)?$this->get_var('vkesadaran_1_keluar_dr_rr'):'null';
		$rec['kesadaran_2_tiba_di_rr']		=	($this->get_var('vkesadaran_2_tiba_di_rr')!=-1)?$this->get_var('vkesadaran_2_tiba_di_rr'):'null';
		$rec['kesadaran_2_15']				=	($this->get_var('vkesadaran_2_15')!=-1)?$this->get_var('vkesadaran_2_15'):'null';
		$rec['kesadaran_2_keluar_dr_rr']	=	($this->get_var('vkesadaran_2_keluar_dr_rr')!=-1)?$this->get_var('vkesadaran_2_keluar_dr_rr'):'null';
		$rec['kesadaran_3_tiba_di_rr']		=	($this->get_var('vkesadaran_3_tiba_di_rr')!=-1)?$this->get_var('vkesadaran_3_tiba_di_rr'):'null';
		$rec['kesadaran_3_15']				=	($this->get_var('vkesadaran_3_15')!=-1)?$this->get_var('vkesadaran_3_15'):'null';
		$rec['kesadaran_3_keluar_dr_rr']	=	($this->get_var('vkesadaran_3_keluar_dr_rr')!=-1)?$this->get_var('vkesadaran_3_keluar_dr_rr'):'null';
		
		$rec['perifer_1_tiba_di_rr']	=	($this->get_var('vperifer_1_tiba_di_rr')!=-1)?$this->get_var('vperifer_1_tiba_di_rr'):'null';
		$rec['perifer_1_15']			=	($this->get_var('vperifer_1_15')!=-1)?$this->get_var('vperifer_1_15'):'null';
		$rec['perifer_1_keluar_dr_rr']	=	($this->get_var('vperifer_1_keluar_dr_rr')!=-1)?$this->get_var('vperifer_1_keluar_dr_rr'):'null';
		$rec['perifer_2_tiba_di_rr']	=	($this->get_var('vperifer_2_tiba_di_rr')!=-1)?$this->get_var('vperifer_2_tiba_di_rr'):'null';
		$rec['perifer_2_15']			=	($this->get_var('vperifer_2_15')!=-1)?$this->get_var('vperifer_2_15'):'null';
		$rec['perifer_2_keluar_dr_rr']	=	($this->get_var('vperifer_2_keluar_dr_rr')!=-1)?$this->get_var('vperifer_2_keluar_dr_rr'):'null';
		$rec['perifer_3_tiba_di_rr']	=	($this->get_var('vperifer_3_tiba_di_rr')!=-1)?$this->get_var('vperifer_3_tiba_di_rr'):'null';
		$rec['perifer_3_15']			=	($this->get_var('vperifer_3_15')!=-1)?$this->get_var('vperifer_3_15'):'null';
		$rec['perifer_3_keluar_dr_rr']	=	($this->get_var('vperifer_3_keluar_dr_rr')!=-1)?$this->get_var('vperifer_3_keluar_dr_rr'):'null';
				
		$rec['h_flag']	=	"1";
        
        //icep
        $rec['pas_perawat_ruangan'] = $this->get_var('pas_ruangan');
		$rec['pas_perawat_ruang_pemulihan'] = $this->get_var('pas_ruang_pemulihan');
						
		$sql = "SELECT * FROM dok_keperawatan WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		if(!$rs->EOF) $sqlu = $base->db->getUpdateSql($rs, $rec);
		else {
			$rec['pid'] = $pid;
			$rec['regpid'] = $regpid;
			$sqlu = $base->db->getInsertSql($rs, $rec);
		}		
		
		$base->dbQuery($sqlu);		
		$this->redirect('?mod=dok_keperawatan_frame&cmd=form_recovery_room_events&regpid='.$regpid.'&pid='.$pid.'&var_be=7&viewonly=no&'.MYSID);
	}
	
	
	function sub_form_operating_report($base)
	{
		$tpl = $base->_get_tpl('form_operating_report.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$is_edit = $this->get_var('is_edit');
		$dt = new dateparse;
		
		$sql = "SELECT daid,notes, notes_date, doc_id FROM dok_anasthesy WHERE regpid=$regpid AND is_anasthesy='f'";
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign('row', '');
		} else {
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
					'VDATENOW'	=>	$dt->dbtstamp2stringlong($rs->fields['notes_date']),
					'VCATATAN'	=>	nl2br($rs->fields['notes']),
					'VNURSE'	=>	$this->_get_doctor_name($base, @intval($rs->fields['doc_id'])),
                    'VDAID'     =>  $rs->fields['daid'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$sqd = "SELECT nama,pid FROM list_dokter order by nama";
		$rd = $base->dbQuery($sqd);
		$doc_anasthesy = $rd->getMenu2('doc_id', $_SESSION['userdata']->pid, true, false, 0, 'class="textbox"');
		
		$tpl->assign(array(
			'PID'		=>	$pid,
			'REGPID'	=>	$regpid,
			'DATENOW'	=>	date('d-m-Y'),
			'TIMENOW'	=>	date('H:i'),
			'CATATAN'	=>	'',	
			'NURSE'		=>	$doc_anasthesy,
			'DOC_ID'	=>	$doc_thesy_id,
		));
		
		$this->tpl = $tpl;
	}
    
    //Operating report edit by icep 21102013
    function sub_form_operating_report_edit($base)
	{
		$tpl = $base->_get_tpl('form_operating_report_edit.html');
		//$tpl->defineDynamicBlock('row');
		$regpid       = $this->get_var('regpid');
		$pid          = $this->get_var('pid');
		$is_edit      = $this->get_var('is_edit');
        $edit_mode    = $this->get_var('edit_mode');
        $daid         = $this->get_var('daid');
		$dt = new dateparse;                
		
		$sql = "SELECT daid, notes, notes_date, doc_id ,to_char(notes_date, 'DD-MM-YYY') as tgl_note
                ,to_char(notes_date, 'HH12:MI:SS') as jam_note FROM dok_anasthesy WHERE regpid=$regpid AND daid=$daid AND is_anasthesy='f'";
		$rs = $base->dbQuery($sql);
        
        $sqd = "SELECT nama,pid FROM list_dokter order by nama";
		$rd = $base->dbQuery($sqd);
		$doc_anasthesy = $rd->getMenu2('doc_id', $rs->fields['doc_id'], true, false, 0, 'class="textbox"');                
		
		if(!$rs->EOF) {	
			$tpl->assign(array(
				'VDATENOW'	=>	$dt->dbtstamp2stringlong($rs->fields['notes_date']),
				'VCATATAN'	=>	nl2br($rs->fields['notes']),
                'DATENOW'	=>	$rs->fields['tgl_note'],
                'TIMENOW'	=>	$rs->fields['jam_note'],
                'VDAID'	    =>	$rs->fields['daid'],
			));
		}
		
		$tpl->assign(array(
			'PID'		=>	$pid,
			'REGPID'	=>	$regpid,
			'NURSE'		=>	$doc_anasthesy,
			'DOC_ID'	=>	$doc_thesy_id,
		));
		
		$this->tpl = $tpl;
	} 
    
	
	// operation_notes by Icep 11-8-2011
    function sub_form_operation_notes($base)/*{{{*/
	{
            //$base->db->debug=true;
            $prn = $this->get_var('prn');
            if($prn=='t'){
                $tpl=$base->_get_tpl('form_operation_notes_prn.html');
            }else{
                $tpl=$base->_get_tpl('form_operation_notes.html');
            }
            
			$regpid = @intval($this->get_var('regpid'));
			$var_be = intval($this->get_var('var_be'));
			$pid		=	intval($this->get_var('pid'));
            $vooid = $_SESSION['ooid'];
            $dp = new dateparse;
            //var_dump($_SESSION['ooid']);
			//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
			$sql = "SELECT * FROM dok_keperawatan WHERE regpid = ". $regpid ;
			$rs = $base->dbQuery($sql);

			//jika flag masih kosong maka langsung di set mode nya menjadi 1
			if ( $rs->fields['k_flag'] == '1' )
				$edit_mode	=	$this->get_var('edit_mode',0);
			else
				$edit_mode	=	1;
	        
			//ambil nilai dkid-nya (jika ada)
			$dkid = $rs->fields['dkid'];
			
            //==== data pasien ====
            //icep 22/0913, cek apakah pasien dari ranap ato rajal
            $is_inpatient = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid='".$regpid."'");
            if($is_inpatient=='t')
                $sqlpas = "SELECT *, AGE(date_birth) as umur, TO_CHAR(reg_date,'dd-mm-yyyy') as tgl_msk FROM vregpatient WHERE regpid='{$regpid}'";
            else
                $sqlpas = "SELECT *, AGE(date_birth) as umur, TO_CHAR(reg_date,'dd-mm-yyyy') as tgl_msk 
                            FROM regpatient a, person b WHERE a.pid=b.pid AND regpid='{$regpid}'";
            $rspas = $base->dbquery($sqlpas);
            
			//$pid = ($rspas->fields['pid'] == '') ? $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='".$regpid."'") : $rspas->fields['pid'];
			
			//$sex = $base->dbGetOne("SELECT sex FROM person WHERE pid='".$pid."'");
			$sex = $base->dbGetOne("SELECT sex FROM person WHERE pid='".$rspas->fields['pid']."'");
            //$sex = ($rspas->fields['pid'])? $base->dbGetOne("SELECT sex FROM person WHERE pid='".$rspas->fields['pid']."'") : '';
            $kelas=$rspas->fields['roomprefix'];
			$ruang=$rspas->fields['room_prefix'] . " " . $rspas->fields['room_nr'];
			$bed=$rspas->fields['bed_prefix'] . " " . $rspas->fields['bed_nr'];			
			$vroom = $kelas . ' / ' . $ruang ;
            $vnott = $bed;
            //cek tipe pembiusan untuk tampil di print
            $tipe_pembiusan =  $rs->fields['k_type_pembiusan'];
            if ($tipe_pembiusan=='0'){
                $vpembiusan = $base->getLang('General');
            }else if($tipe_pembiusan=='1'){
                $vpembiusan = $base->getLang('Lokal');
            }else if($tipe_pembiusan=='2'){
                $vpembiusan = $base->getLang('Regional Block');
            }else if($tipe_pembiusan=='3'){
                $vpembiusan = $base->getLang('Spinal');
            }
            
            //==== 	data or_order ===
            $dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
            $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
            $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$vooid." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
            $sql_or = "SELECT *,TO_CHAR(tgl_operasi,'dd-mm-yyyy') as tgl_opr,TO_CHAR(tgl_operasi,'HH24:MI') as time_start 
                        FROM or_order WHERE ooid=".$vooid;
            $rsor   = $base->dbquery($sql_or);
            
            $vprint = '<input type="button" name="button_print" value="Print" class="buttons" onclick="popFullScreen(\'?mod=dok_keperawatan&cmd=form_operation_notes&regpid={VREGPID}&pid={VPID}&prn=t&ooid={vooid}&{SID}\')">';
            
            $tpl = $this->check_mode($dkid , $tpl, $edit_mode, 'form_operation_notes');
                      
			$sqp = "SELECT nama,pid FROM list_perawat order by nama";
			$rp1 = $base->dbQuery($sqp);
			$rp2 = $base->dbQuery($sqp);
            
			
			$p_ruangan = $rp1->getMenu2('pas_ruangan', $rs->fields['pas_perawat_ruangan'], true, false, 0, 'class="textbox"');
			$p_ruang_pemulihan = $rp2->getMenu2('pas_ruang_pemulihan', $rs->fields['pas_perawat_ruang_pemulihan'], true, false, 0, 'class="textbox"');

			

			//ubah kata-kata sesuai bahasanya
			$tpl->assign(array(
            
                //============ START KODINGAN ICEP 10 NOP 2011 =======///
                'Operation_Notes' =>$base->getLang('Operation Notes'),
                'nama_pasien'   =>$base->getLang('Nama Pasien'),
                'tgl_lahir'     =>$base->getLang('Tanggal Lahir'),
                'sex'           =>$base->getLang('Jenis Kelamin'),
                'male'          =>$base->getLang('Laki-laki'),
                'female'        =>$base->getLang('Perempuan'),
                'nott_kelas'    =>$base->getLang('No.tt/Kelas'),
                'tgl_masuk'     =>$base->getLang('Tanggal Masuk'),
                'dokter_bedah'  =>$base->getLang('<u>Dokter Bedah</u>  <br/><i>Surgeon</i>'),
                'asisten'       =>$base->getLang('<u>Asisten</u>  <br/><i>Assistant</i>'),
                'dokter_anastesi'    =>$base->getLang('<u>Dokter Anastesi</u>  <br/><i>Anaesthesi</i>'),
                'perawat_instrument' =>$base->getLang('<u>Perawat Instrument</u>  <br/><i>Scrub Nurse</i>'),
                'tgl_operasi_mulai'  =>$base->getLang('Tanggal / <i>Date</i>'),
                'operasi_mulai'      =>$base->getLang('Operasi Mulai / <i>Time Started</i><br/>Pukul / <i>hours</i>'),
                'operasi_selesai'    =>$base->getLang('Operasi Selesai / <i>Time Ended</i><br/>Pukul / <i>hours</i>'),
                'diagnosa_preoperasi'=>$base->getLang('<u>Diagnosa Pre- Operasi</u>  <br/><i>Pre- Operation Diagnosis</i>'),
                'pembiusan'     =>$base->getLang('Pembiusan / <i>Anaesthesia</i>'),
                'tindakan'      =>$base->getLang('<u>Tindakan yang dilakukan</u>  <br/><i>Operation Performed</i>'),
                'segera'        =>$base->getLang('<u>Segera</u>  <br/><i>Emergency</i>'),
                'yes'           =>$base->getLang('Ya / <i>Yes</i>'),
                'no'            =>$base->getLang('Tidak / <i>No</i>'),
                'diagnosa_postoperasi'  =>$base->getLang('<u>Diagnosa Post Operasi</u>  <br/><i>Post Operation Diagnosis</i>'),
                'bhn_dikirim'   =>$base->getLang('<u>Bahan Dikirim ke Patologi</u>  <br/><i>Speciment Sent to Pathology</i>'),
                'jns_bhn'       =>$base->getLang('<u>Jenis Bahan</u>  <br/><i>Nature of Specimen</i>'),
                'segera'        =>$base->getLang('<u>Segera</u>  <br/><i>Emergency</i>'),
                'kultur'        =>$base->getLang('A. Kultur'),
                'insisi'        =>$base->getLang('Insisi / <i>Incision</i>'),
                'findings'      =>$base->getLang('Yang ditemukan / <i>Findings</i>'),
                'procedure'     =>$base->getLang('Prosedur / <i>Procedure</i>'),
                'closure'       =>$base->getLang('Jahitan / <i>Closure</i>'),
                'doctor_name'    =>$base->getLang('Nama Doktor / <i>Doctors Name</i>'),
                'date_time'    =>$base->getLang('Tanggal & Jam / <i>Date & Time</i>'),
                'signatur'    =>$base->getLang('Tanda Tangan / <i>Signature</i>'),
                'LAPORAN_OPERASI'   =>$base->getLang('<u>LAPORAN OPERASI</u>  <br/><i>OPERATION NOTES</i>'),
                'pembiusan1'    =>$base->getLang('General'),
                'pembiusan2'    =>$base->getLang('Local'),
                'pembiusan3'    =>$base->getLang('Regional Block'),
                'pembiusan4'    =>$base->getLang('Spinal'),
                
                
                //'VDOKTER_BED'   => $this->_oredit_tambah_dokter($base,$doc_arr,$tpl),
                'vnamapasien'   => $rspas->fields['name_real'],
                'vrm'           => $this->get_medical_record_id($rspas->fields['pid']),
                'vreg'          => $rspas->fields['no_reg'],
                'tgl_lhr'       => $dp->iddate2isodate($rspas->fields['date_birth']),
                'MALE_CHECKED'  => ($sex=='m') ? 'checked':'',
                'FEMALE_CHECKED'=> ($sex=='f') ? 'checked':'',
                'vsex'          => ($sex=='m') ? $base->getLang('Laki-laki') : $base->getLang('Perempuan'),//untuk di print
                'vkelas'        => $vroom,
                'vnott'         => $vnott,
                'tgl_msk'       => $rspas->fields['tgl_msk'],
                'vdokter_bedah' => $dr_bedah,
                'vasisten'      => $dr_asisten,
                'vdokter_anastesi'  => $dr_anastesi,
                'vperawat_instrument'   => '',
                'tgl_operasi_start' => $rsor->fields['tgl_opr'],
                'vtime_start'   => $rsor->fields['time_start'],
                'vtime_end'     => '',
                'vdiagnosa_preoperasi'  => $rsor->fields['log_operasi'],
                'vdiagnosa_postoperasi'  => '',
                'vtindakan'     => '',
                'vjns_bhn'      => '',
                'vprint'        => $vprint,
                'vooid'         => $vooid,
                'V_COMP_CITY'   => $base->dbGetOne('SELECT data FROM configs '.
                                               'WHERE confname = \'city\''),
                'V_NOW'         => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
                'DATE'          => $rsor->fields['tgl_opr'],
                'vdate_time'    => $dp->dbtstamp2stringlong(date("Y-m-d H:i:s")),
                'radio mode'    => $radio_mode,
                'vpembiusan'    => $vpembiusan, //untruk di print
                'vsegera'       => ($rs->fields['k_perawat_instrument']=='0')? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vbhn_dikirim'  => ($rs->fields['k_bahan_dikirim']=='0')? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vkultur'       => ($rs->fields['k_kultur']=='0')? $base->getLang('Ya') : $base->getLang('Tidak'),
                'vnama_dokter'  => $dr_bedah,
                //============ END KODINGAN ICEP =========//
            
				'VREGPID'	=> 	$regpid,			
				'VPID'	=> 	$pid,

				'SID' => MYSID,
				'REGPID' => $regpid,
				'Simpan'=>$base->getLang('Simpan'),
				'Tutup'=>$base->getLang('Tutup'),
				'v_cmd_to'=>$this->get_var('cmd'),
				'VPerawat_Ruangan' => $p_ruangan,
				'VPerawat_Ruang_Pemulihan' => $p_ruang_pemulihan,
			));
			
	 		$data = array(
                    //============ START KODINGAN ICEP 10 NOP 2011 =======///
                    'vk_perawat_instrument'             => $this->get_var('k_perawat_instrument', $rs->fields['k_perawat_instrument']),
                    'vk_mulai_operasi'                  => ($rs->fields['k_mulai_operasi']=='') ? $this->get_var('k_mulai_operasi', $rsor->fields['time_start']) : $this->get_var('k_mulai_operasi', $rs->fields['k_mulai_operasi']),
                    'vk_selesai_operasi'                => $this->get_var('k_selesai_operasi', $rs->fields['k_selesai_operasi']),
                    //cek dulu kalau diagnosa prenya belum ada di k_diagnosa_preoperasi maka ambil dari tabel or_order
                    'vk_diagnosa_preoperasi'            => ($rs->fields['k_diagnosa_preoperasi']=='') ? $this->get_var('k_diagnosa_preoperasi', $rsor->fields['log_operasi']) : $this->get_var('k_diagnosa_preoperasi', $rs->fields['k_diagnosa_preoperasi']),
                    'vk_tindakan'                       => $this->get_var('k_tindakan', $rs->fields['k_tindakan']),
                    'vk_diagnosa_postoperasi'           => $this->get_var('k_diagnosa_postoperasi', $rs->fields['k_diagnosa_postoperasi']),
                    'vk_jenis_bahan'                    => $this->get_var('k_jenis_bahan', $rs->fields['k_jenis_bahan']),
                    'vk_findings'                       => $this->get_var('k_findings', $rs->fields['k_findings']),
                    'vk_procedure'                      => $this->get_var('k_procedure', $rs->fields['k_procedure']),
                    'vk_closure'                        => $this->get_var('k_closure', $rs->fields['k_closure']),
                    
                    //untuk radio button k_emergency
					'rad_k_emergency0'				    => $rs->fields['k_emergency'] == 0 ? "checked" : '',
					'rad_k_emergency1'				    => $rs->fields['k_emergency'] == 1 ? "checked" : '',
                    
                    //untuk radio button k_type_pembiusan
					'rad_k_type_pembiusan0'				=> $rs->fields['k_type_pembiusan'] == 0 ? "checked" : '', //general dipilih
					'rad_k_type_pembiusan1'				=> $rs->fields['k_type_pembiusan'] == 1 ? "checked" : '', //lokal dipilih
                    'rad_k_type_pembiusan2'				=> $rs->fields['k_type_pembiusan'] == 2 ? "checked" : '', //regional block dipilih
                    'rad_k_type_pembiusan3'				=> $rs->fields['k_type_pembiusan'] == 3 ? "checked" : '', //spinal dipilih
                    
                    //untuk radio button k_kultur
					'rad_k_kultur0'				        => $rs->fields['k_kultur'] == 0 ? "checked" : '',
					'rad_k_kultur1'				        => $rs->fields['k_kultur'] == 1 ? "checked" : '',
                    
                    //untuk radio button k_tindakan_dikirim
					'rad_k_bahan_dikirim0'				=> $rs->fields['k_bahan_dikirim'] == 0 ? "checked" : '',
					'rad_k_bahan_dikirim1'				=> $rs->fields['k_bahan_dikirim'] == 1 ? "checked" : '',
                    
                    
                    //============ END KODINGAN ICEP =========//
            
			);
	
		
    $tpl->assign($data);
	
		$this->tpl=$tpl;  
   }/*}}}*/	
	
	function sub_form_operating_report_act($base)
	{
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tanggal = $this->get_var('notes_date');		
		$tanggal = explode('-', $tanggal);
		$jam = $this->get_var('notes_hour');		
		$tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0].' '.$jam;	
        $mode = $this->get_var('mode');
        $daid = $this->get_var('daid');                
		//die($mode);
		
		$rec['regpid'] = $this->get_var('regpid');
		$rec['notes'] = $this->get_var('notes');
		$rec['notes_date'] = $tanggal;
		$rec['doc_id'] = $this->get_var('doc_id');
		$rec['is_anasthesy'] = 'f';
		#die($tanggal);
        if($mode=='edit'){
            $sql = "SELECT * FROM dok_anasthesy WHERE regpid=$regpid AND daid=$daid";
    		$rs = $base->dbQuery($sql);
    		$sqli = $base->db->getUpdateSql($rs, $rec);		
    		$base->dbQuery($sqli);
        }else{
            $sql = "SELECT * FROM dok_anasthesy WHERE regpid=$regpid";
    		$rs = $base->dbQuery($sql);
    		$sqli = $base->db->getInsertSql($rs, $rec);		
    		$base->dbQuery($sqli);
        }
        
		
		$this->redirect('?mod=dok_keperawatan_frame&cmd=form_operating_report&regpid='.$regpid.'&pid='.$pid.'&var_be=8&viewonly=no&'.MYSID);
	}
	
	function sub_form_obgyn_report($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('form_obgyn_report.html');
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid');
		$oboid = $this->get_var('oboid');
		$dt = new dateparse;
		
		$sql = "SELECT notes, notes_date, doc_id FROM dok_obgyn WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		
		//$doctor = $base->dbGetOne("SELECT ")
		if($rs->EOF) {
			$tpl->assign('row', '');
		} else {
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
					'VDATENOW'	=>	$dt->dbtstamp2stringlong($rs->fields['notes_date']),
					'VCATATAN'	=>	nl2br($rs->fields['notes']),
					'VNURSE'	=>	$this->_get_doctor_name($base, @intval($rs->fields['doc_id'])),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$doc_obgyn = $base->dbGetOne("SELECT nama FROM list_dokter a, ob_order b WHERE b.oboid=$oboid AND a.pid=b.handle_by");
		/*$sqd = "SELECT nama,pid FROM list_dokter order by nama";
		$rd = $base->dbQuery($sqd);
		$doc_obgyn = $rd->getMenu2('doc_id', $_SESSION['userdata']->pid, true, false, 0, 'class="textbox"');*/
		
		$tpl->assign(array(
			'PID'		=>	$pid,
			'REGPID'	=>	$regpid,
			'DATENOW'	=>	date('d-m-Y'),
			'TIMENOW'	=>	date('H:i'),
			'CATATAN'	=>	'',	
			'NURSE'		=>	$doc_obgyn,
			'DOC_ID'	=>	$base->dbGetOne("SELECT handle_by FROM ob_order WHERE oboid=$oboid"),
			'OBOID'		=>	$oboid,
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_form_obgyn_report_act($base)/*{{{*/
	{
		$regpid = $this->get_var('regpid');
		$tanggal = $this->get_var('notes_date');		
		$tanggal = explode('-', $tanggal);
		$jam = $this->get_var('notes_hour');		
		$tanggal = $tanggal[2].'-'.$tanggal[1].'-'.$tanggal[0].' '.$jam;	
		$oboid = $this->get_var('oboid');
		
		$rec['regpid'] = $this->get_var('regpid');
		$rec['notes'] = $this->get_var('notes');
		$rec['notes_date'] = $tanggal;
		$rec['doc_id'] = $this->get_var('doc_id');

		#die($tanggal);
		$sql = "SELECT * FROM dok_obgyn WHERE regpid=$regpid";
		$rs = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec);		
		$base->dbQuery($sqli);
		$this->redirect('?mod=dok_keperawatan_frame&cmd=form_obgyn_report&regpid='.$regpid.'&oboid='.$oboid.'&var_be=8&viewonly=no&'.MYSID);
	}/*}}}*/


	function sub_catatan_sedasi_anestesi($base)/*{{{*/
	{
		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('dok_keperawatan_catatan_sedasi_anastesi_print.html');
  		}else{
			$tpl = $base->_get_tpl('dok_keperawatan_catatan_sedasi_anastesi.html');
  		}
		$regpid = @intval($this->get_var('regpid'));
		$var_be = intval($this->get_var('var_be'));
		$pid =	intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;
		$tpl->defineDynamicBlock(array('row'));
		$tpl->defineDynamicBlock(array('row2'));

		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan_catatan_sedasi_anestesi WHERE regpid = ". $regpid ;
		$rs = $base->dbQuery($sql);

		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);

		if ($rs->EOF) {
			$p_ruangan = $rsp->getMenu2('perawat', $user, true, false, 0, 'class="textbox" id="check_cara"');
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
				'DOKTERNYA' 		=> '',
				'display_tb'		=> '',
			));
		}else{
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_anestesi']."";
			$rq = $base->dbQuery($sq);
			$sb = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_bedah']."";
			$rb = $base->dbQuery($sb);
			$sp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs->fields['perawat']."";
			$rp = $base->dbQuery($sp);
			$p_ruangan = $rsp->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox" id="check_cara"');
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
				'DOKTERNYA' 		=> $rq->fields['name_real'],
				'DOKTERNYA_BEDAH'	=> $rb->fields['name_real'],
				'PERAWATNYA'		=> $rp->fields['name_real'],
				'display_tb'		=> 'none',
			));
		}

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$rsd2 = $base->dbQuery($sqld);
		$rsd_ttd = $base->dbQuery($sqld);

		$vooid = $_SESSION['ooid'];
		$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
        $sql_or = "SELECT *,TO_CHAR(tgl_operasi,'dd-mm-yyyy') as tgl_opr,TO_CHAR(tgl_operasi,'HH24:MI') as time_start 
                    FROM or_order WHERE ooid=".$vooid;
        $rsor   = $base->dbquery($sql_or);

        $sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$d = new dateparse;


		$sqc = "SELECT * FROM dok_keperawatan_catatan_pasien WHERE regpid = '".$regpid."'";
		$rsc = $base->dbQuery($sqc);

		if ($rsc->EOF)
			$tpl->assign('row', '');

		$no=0;
		$jamnya="";
		$siastoliknya="";
		$diastoliknya="";
		$nadinya="";
		$rrnya="";
		$tensinya="";
		while (!$rsc->EOF) {
			$jamnya .= "'".$rsc->fields['jam']."',";
			$siastoliknya .= $rsc->fields['siastolik'].",";
			$diastoliknya .= $rsc->fields['diastolik'].",";
			$nadinya .= $rsc->fields['nadi'].",";
			$rrnya .= $rsc->fields['rr'].",";
			$tensinya .= "['".$rsc->fields['jam']."',".$rsc->fields['siastolik'].",".$rsc->fields['diastolik']."],";
			$no++;
			$tpl->assignDynamic('row', array(
				'dkcpid' => $rsc->fields['dkcpid'],
				'jamm' => $rsc->fields['jam'],
				'siastolik' => $rsc->fields['siastolik'],
				'diastolik' => $rsc->fields['diastolik'],
				'nadi' => $rsc->fields['nadi'],
				'rr' => $rsc->fields['rr'],
				'VNO' => $no,
			));
			
			$tpl->parseConcatDynamic('row');
			$rsc->moveNext();
		}

		$sqo = "SELECT * FROM dok_keperawatan_daftar_obat WHERE regpid = '".$regpid."'";
		$rso = $base->dbQuery($sqo);
		$no=0;
		if ($rso->EOF) {
			$tpl->assignDynamic('row2', array(
				'dkdoid' => '',
				'nama_brg' => '',
				'VNO' => '',
			));
		}else{
			while (!$rso->EOF) {
				$no++;
				$tpl->assignDynamic('row2', array(
					'dkdoid' => $rso->fields['dkdoid'],
					'nama_brg' => $rso->fields['nama_brg'],
					'VNO' => $no,
				));
				
				$tpl->parseConcatDynamic('row2');
				$rso->moveNext();
			}
		}

		$sql2 = "SELECT a.*,b.jam_lebih,c.tdkname, b.log_operasi, b.*,
			(SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
			(SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
			c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
			FROM or_order_tdk a,or_order b,or_tindakan c
			WHERE a.ooid=b.ooid 
			AND a.otdkid=c.otdkid 
			AND b.regpid=$regpid 			
		";
		$rs2 = $base->dbQuery($sql2);

		if (!$rs2->EOF) {
			$use_type = $base->dbgetOne("SELECT utname FROM use_type WHERE utid=".$rs2->fields['use_type']);
			$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM or_order_dokter a, person b 
			WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
	        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
	        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
		}

		$drope = $rs2->fields['doc_op'] != "" ? $base->dbGetOne("SELECT name_real from person where pid = ".$rs2->fields['doc_op']."") : "";

		$tpl->assign(array(
			'VREGPID'	=> 	$regpid,			
			'VPID'	=> 	$pid,
			'SID' => MYSID,
			'v_cmd_to'=>$this->get_var('cmd'),
			// 'CBDOK'					=> $rsd->getMenu2('dok_bedah', $rs->fields['dok_bedah'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK'					=> $dr_bedah,
			// 'CBDOK2'				=> $rsd2->getMenu2('dok_anestesi', $rs->fields['dok_anestesi'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK2'				=> $dr_anastesi,
			// 'CBDOK_TTD'				=> $rsd_ttd->getMenu2('ttd_dok_anastesi', $docid, false, false, 0, 'class="textbox" id="check_cara"'),
			// 'CBDOK3'				=> $dr_bedah,
			'PERAWAT'				=> $p_ruangan,
			'DOK_BEDAH'				=> $dr_bedah,
			'DOK_ANAS'				=> $dr_anastesi,

			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),

			'diag_pre_op'			=> $rs2->fields['log_operasi'],
			'inhalasi'				=> ($rs->fields['inhalasi'] != "") ? "checked=checked" : "",
			'vinhalasi'				=> ($rs->fields['inhalasi'] == "t") ? "Inhalasi" : "",
			'balance'				=> ($rs->fields['balance'] != "") ? "checked=checked" : "",
			'vbalance'				=> ($rs->fields['balance'] == "t") ? "Balance" : "",
			'umum'					=> ($rs->fields['umum'] != "") ? "checked=checked" : "",
			'vumum'					=> ($rs->fields['umum'] == "t") ? "Umum" : "",
			'blok_perifer'			=> ($rs->fields['blok_perifer'] != "") ? "checked=checked" : "",
			'spinal'				=> ($rs->fields['spinal'] != "") ? "checked=checked" : "",
			'epidural'				=> ($rs->fields['epidural'] != "") ? "checked=checked" : "",
			'lokal'					=> ($rs->fields['lokal'] != "") ? "checked=checked" : "",
			'diag_post_op'			=> $rs->fields['diag_post_op'],
			'et'					=> ($rs->fields['et'] != "") ? "checked=checked" : "",
			'nt'					=> ($rs->fields['nt'] != "") ? "checked=checked" : "",
			'lma'					=> ($rs->fields['lma'] != "") ? "checked=checked" : "",
			'sr'					=> ($rs->fields['sr'] != "") ? "checked=checked" : "",
			'cr'					=> ($rs->fields['cr'] != "") ? "checked=checked" : "",
			'ar'					=> ($rs->fields['ar'] != "") ? "checked=checked" : "",
			'semi_closed'			=> ($rs->fields['semi_closed'] != "") ? "checked=checked" : "",
			'so'					=> ($rs->fields['so'] != "") ? "checked=checked" : "",
			'tangan'				=> ($rs->fields['tangan'] != "") ? "checked=checked" : "",
			'mesin'					=> ($rs->fields['mesin'] != "") ? "checked=checked" : "",
			'iv'					=> ($rs->fields['iv'] != "") ? "checked=checked" : "",
			'iv_lokal'				=> ($rs->fields['iv_lokal'] != "") ? "checked=checked" : "",
			'macam_operasi'			=> $rs2->fields['tdkname']." : ".$rs2->fields['detail_tindakan'],
			'sulfas_antropin'		=> ($rs->fields['sulfas_antropin'] != "") ? "checked=checked" : "",
			'ket_sulfas_antropin'	=> $rs->fields['ket_sulfas_antropin'],
			'pethidin'				=> ($rs->fields['pethidin'] != "") ? "checked=checked" : "",
			'ket_pethidin'			=> $rs->fields['ket_pethidin'],
			'jam'					=> $rs->fields['jam'],
			'ondansentron'			=> ($rs->fields['ondansentron'] != "") ? "checked=checked" : "",
			'ket_ondansentron'		=> $rs->fields['ket_ondansentron'],
			'midazalon'				=> ($rs->fields['midazalon'] != "") ? "checked=checked" : "",
			'ket_midazalon'			=> $rs->fields['ket_midazalon'],
			'tgl_operasi'			=> date('d-m-Y', strtotime($rs2->fields['tgl_operasi'])),
			'mulai_anestesi_jam'	=> $rs->fields['mulai_anastesi_jam'],
			'selesai_anestesi_jam'	=> $rs->fields['selesai_anastesi_jam'],
			'lama_anestesi'			=> $rs->fields['lama_anastesi'],
			#'mulai_operasi_jam'		=> date('H:i', strtotime($rs2->fields['wkt_mulai'])),
			#'selesai_operasi_jam'	=> date('H:i', strtotime($rs2->fields['wkt_selesai'])),
			//'mulai_operasi_jam'		=> date('H:i', strtotime($rs->fields['mulai_operasi_jam'])),
			'mulai_operasi_jam'		=> ($rs->fields['mulai_jam_operasi']!= '' ) ? date('H:i', strtotime($rs->fields['mulai_operasi_jam'])) : date('H:i',strtotime($base->dbGetone("SELECT tgl_operasi FROM or_order where ooid = '".$this->get_var('ooid')."'"))),
			'selesai_operasi_jam'	=> date('H:i', strtotime($rs->fields['selesai_operasi_jam'])),
			'lama_operasi'			=> $rs2->fields['estimasi_waktu'],
			'oksigenasi'			=> $rs->fields['oksigenasi'],
			'propofol'				=> ($rs->fields['propofol'] != "") ? "checked=checked" : "",
			'ket_propofol'			=> $rs->fields['ket_propofol'],
			'pentothal'				=> ($rs->fields['pentothal'] != "") ? "checked=checked" : "",
			'ket_pentothal'			=> $rs->fields['ket_pentothal'],
			'atracurium'			=> ($rs->fields['atracurium'] != "") ? "checked=checked" : "",
			'ket_atracurium'		=> $rs->fields['ket_atracurium'],
			'vecuronium'			=> ($rs->fields['vecuronium'] != "") ? "checked=checked" : "",
			'ket_vecuronium'		=> $rs->fields['ket_vecuronium'],
			'et_2'					=> ($rs->fields['et_2'] != "") ? "checked=checked" : "",
			'nt_2'					=> ($rs->fields['nt_2'] != "") ? "checked=checked" : "",
			'no'					=> $rs->fields['no'],
			'mudah'					=> ($rs->fields['mudah'] != "") ? "checked=checked" : "",
			'karena'				=> $rs->fields['karena'],
			'anak_lahir1'			=> ($rs->fields['anak_lahir'] == "lk") ? "selected" : "",
			'anak_lahir2'			=> ($rs->fields['anak_lahir'] == "pr") ? "selected" : "",
			'vanak_lahir1'			=> ($rs->fields['anak_lahir'] == "pr") ? "Perempuan" : "",
			'vanak_lahir2'			=> ($rs->fields['anak_lahir'] == "lk") ? "Laki-Laki" : "",
			'jam_lahir'				=> $rs->fields['jam_lahir'],
			'apgar_score'			=> $rs->fields['apgar_score'],
			'v_sevoflurane'			=> $rs->fields['v_sevoflurane'],
			't_sevoflurane'			=> $rs->fields['t_sevoflurane'],
			'v_isoflurane'			=> $rs->fields['v_isoflurane'],
			't_isoflurane'			=> $rs->fields['t_isoflurane'],
			'v_enflurane'			=> $rs->fields['v_enflurane'],
			't_enflurane'			=> $rs->fields['t_enflurane'],
			'o2'					=> $rs->fields['o2'],
			'n2o'					=> $rs->fields['n2o'],
			'cairan'				=> $rs->fields['cairan'],
			'kristaloid'			=> $rs->fields['kristaloid'],
			'koloid'				=> $rs->fields['koloid'],
			'obat_lain'				=> $rs->fields['obat_lain'],
			'goldar'				=> $rs->fields['goldar'],
			'transfusi_sebelumnya'	=> $rs->fields['transfusi_sebelumnya'],
			'catatan'				=> $rs->fields['catatan'],
			'hb'					=> $rs->fields['hb'],
			'bp'					=> $rs->fields['bp'],
			'bb'					=> $rs->fields['bb'],
			'hr'					=> $rs->fields['hr'],
			'tb'					=> $rs->fields['tb'],
			'temp'					=> $rs->fields['temp'],
			'keadaan_pernafasan'	=> $rs->fields['keadaan_pernafasan'],
			'status_gizi'			=> $rs->fields['status_gizi'],
			'asa'					=> $rs->fields['asa'],
			'jamnya'				=> $jamnya,
			'siastoliknya' => $siastoliknya,
			'diastoliknya' => $diastoliknya,
			'nadinya' => $nadinya,
			'rrnya' => $rrnya,
			'tensinya' => $tensinya,
		));
	
   		$tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/


	function sub_catatan_sedasi_anestesi_add($base){
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$ooid = $this->get_var('ooid');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';

		$data['dok_bedah'] = $this->get_var('dok_bedah');
		$data['dok_anestesi'] = $this->get_var('dok_anestesi');
		$data['perawat'] = $this->get_var('perawat');
		$data['diag_pre_op'] = $this->get_var('diag_pre_op');
		$data['inhalasi'] = $this->get_var('inhalasi');
		$data['balance'] = $this->get_var('balance');
		$data['umum'] = $this->get_var('umum');
		$data['blok_perifer'] = $this->get_var('blok_perifer');
		$data['spinal'] = $this->get_var('spinal');
		$data['epidural'] = $this->get_var('epidural');
		$data['lokal'] = $this->get_var('lokal');
		$data['diag_post_op'] = $this->get_var('diag_post_op');
		$data['et'] = $this->get_var('et');
		$data['nt'] = $this->get_var('nt');
		$data['lma'] = $this->get_var('lma');
		$data['sr'] = $this->get_var('sr');
		$data['cr'] = $this->get_var('cr');
		$data['ar'] = $this->get_var('ar');
		$data['semi_closed'] = $this->get_var('semi_closed');
		$data['so'] = $this->get_var('so');
		$data['tangan'] = $this->get_var('tangan');
		$data['mesin'] = $this->get_var('mesin');
		$data['iv'] = $this->get_var('iv');
		$data['iv_lokal'] = $this->get_var('iv_lokal');
		$data['macam_operasi'] = $this->get_var('macam_operasi');
		$data['sulfas_antropin'] = $this->get_var('sulfas_antropin');
		$data['ket_sulfas_antropin'] = $this->get_var('ket_sulfas_antropin');
		$data['pethidin'] = $this->get_var('pethidin');
		$data['ket_pethidin'] = $this->get_var('ket_pethidin');
		$data['jam'] = $this->get_var('jam');
		$data['ondansentron'] = $this->get_var('ondansentron');
		$data['ket_ondansentron'] = $this->get_var('ket_ondansentron');
		$data['midazalon'] = $this->get_var('midazalon');
		$data['ket_midazalon'] = $this->get_var('ket_midazalon');
		$data['tgl_operasi'] = $this->get_var('tgl_operasi');
		$data['mulai_anastesi_jam'] = $this->get_var('mulai_anastesi_jam');
		$data['selesai_anastesi_jam'] = $this->get_var('selesai_anastesi_jam');
		$data['lama_anastesi'] = $this->get_var('lama_anastesi');
		$data['mulai_operasi_jam'] = $this->get_var('mulai_operasi_jam');
		$data['selesai_operasi_jam'] = $this->get_var('selesai_operasi_jam');
		$data['lama_operasi'] = $this->get_var('lama_operasi');
		$data['oksigenasi'] = $this->get_var('oksigenasi');
		$data['propofol'] = $this->get_var('propofol');
		$data['ket_propofol'] = $this->get_var('ket_propofol');
		$data['pentothal'] = $this->get_var('pentothal');
		$data['ket_pentothal'] = $this->get_var('ket_pentothal');
		$data['atracurium'] = $this->get_var('atracurium');
		$data['ket_atracurium'] = $this->get_var('ket_atracurium');
		$data['vecuronium'] = $this->get_var('vecuronium');
		$data['ket_vecuronium'] = $this->get_var('ket_vecuronium');
		$data['et_2'] = $this->get_var('et_2');
		$data['nt_2'] = $this->get_var('nt_2');
		$data['no'] = $this->get_var('no');
		$data['mudah'] = $this->get_var('mudah');
		$data['karena'] = $this->get_var('karena');
		$data['anak_lahir'] = $this->get_var('anak_lahir');
		$data['jam_lahir'] = $this->get_var('jam_lahir');
		$data['apgar_score'] = $this->get_var('apgar_score');
		$data['v_sevoflurane'] = $this->get_var('v_sevoflurane');
		$data['t_sevoflurane'] = $this->get_var('t_sevoflurane');
		$data['v_isoflurane'] = $this->get_var('v_isoflurane');
		$data['t_isoflurane'] = $this->get_var('t_isoflurane');
		$data['v_enflurane'] = $this->get_var('v_enflurane');
		$data['t_enflurane'] = $this->get_var('t_enflurane');
		$data['o2'] = $this->get_var('o2');
		$data['n2o'] = $this->get_var('n2o');
		$data['cairan'] = $this->get_var('cairan');
		$data['kristaloid'] = $this->get_var('kristaloid');
		$data['koloid'] = $this->get_var('koloid');
		$data['obat_lain'] = $this->get_var('obat_lain');
		$data['goldar'] = $this->get_var('goldar');
		$data['transfusi_sebelumnya'] = $this->get_var('transfusi_sebelumnya');
		$data['catatan'] = $this->get_var('catatan');
		$data['hb'] = $this->get_var('hb');
		$data['bp'] = $this->get_var('bp');
		$data['bb'] = $this->get_var('bb');
		$data['hr'] = $this->get_var('hr');
		$data['tb'] = $this->get_var('tb');
		$data['temp'] = $this->get_var('temp');
		$data['keadaan_pernafasan'] = $this->get_var('keadaan_pernafasan');
		$data['status_gizi'] = $this->get_var('status_gizi');
		$data['asa'] = $this->get_var('asa');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_sedasi_anestesi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_sedasi_anestesi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		$add = $this->get_var('add', array());
		if (count($add)) {
            $x = 0;
            $jamm = $this->get_var('jamm',array());
            $siastolik = $this->get_var('siastolik',array());
            $diastolik = $this->get_var('diastolik',array());
            $nadi = $this->get_var('nadi',array());
            $rr = $this->get_var('rr',array());
            
            foreach ($add as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                }
                $data['jam'] = $jamm[$x];
                $data['siastolik'] = $siastolik[$x];
                $data['diastolik'] = $diastolik[$x];
                $data['nadi'] = $nadi[$x];
                $data['rr'] = $rr[$x];
                $sql = "SELECT * FROM dok_keperawatan_catatan_pasien WHERE 1=2";
                $rs = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs, $data);
                $ok = $base->dbQuery($sqli);
                $x++;
            }
        }

        $add2 = $this->get_var('add2', array());
		if (count($add2)) {
            $x = 0;
            $nama_brg = $this->get_var('nama_brg',array());
            
            foreach ($add2 as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add2') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                }
                $data['nama_brg'] = $nama_brg[$x];
                $sql = "SELECT * FROM dok_keperawatan_daftar_obat WHERE 1=2";
                $rs = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs, $data);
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

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_sedasi_anestesi&regpid='.$regpid.'&pid='.$pid.'&var_be=0&'.MYSID);	
	}
	

   function sub_catatan_ruang_pemulihan($base)/*{{{*/
	{
		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('dok_keperawatan_catatan_ruang_pemulihan_print.html');
  		}else{
			$tpl = $base->_get_tpl('dok_keperawatan_catatan_ruang_pemulihan.html');
  		}
		
		$regpid = @intval($this->get_var('regpid'));
		$var_be = intval($this->get_var('var_be'));
		$pid =	intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;
		$tpl->defineDynamicBlock(array('row'));

		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan_catatan_ruang_pemulihan WHERE regpid = ". $regpid ;
		$rs = $base->dbQuery($sql);

		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);

		if ($rs->EOF) {
			$p_ruangan = $rsp->getMenu2('perawat', $user, true, false, 0, 'class="textbox" id="check_cara"');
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
				'display_tb'		=> '',
			));
		}else{
			$p_ruangan = $rsp->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox" id="check_cara"');
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_anestesi']."";
			$rq = $base->dbQuery($sq);
			// $sb = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_bedah']."";
			// $rb = $base->dbQuery($sb);
			$sp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs->fields['perawat']."";
			$rp = $base->dbQuery($sp);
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
				'DOKTERNYA' 		=> $rq->fields['name_real'],
				'DOKTERNYA_BEDAH'	=> $rb->fields['name_real'],
				'PERAWATNYA'		=> $rp->fields['name_real'],
				'display_tb'		=> 'none',
			));
		}

		// $tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'catatan_ruang_pemulihan');

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$rsd2 = $base->dbQuery($sqld);
		$rsd_ttd = $base->dbQuery($sqld);

		$sql2 = "SELECT a.*,b.jam_lebih,c.tdkname, b.log_operasi, b.*,
			(SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
			(SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
			c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
			FROM or_order_tdk a,or_order b,or_tindakan c
			WHERE a.ooid=b.ooid 
			AND a.otdkid=c.otdkid 
			AND b.regpid=$regpid 			
		";
		$rs2 = $base->dbQuery($sql2);

        if (!$rs2->EOF) {
			$use_type = $base->dbgetOne("SELECT utname FROM use_type WHERE utid=".$rs2->fields['use_type']);
			$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM or_order_dokter a, person b 
			WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
	        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
	        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
		}

        $sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$d = new dateparse;

		$sqc = "SELECT * FROM dok_keperawatan_catatan_pasien2 WHERE regpid = '".$regpid."'";
		$rsc = $base->dbQuery($sqc);

		$no=0;
		$jamnya="";
		$siastoliknya="";
		$diastoliknya="";
		$nadinya="";
		$rrnya="";
		while (!$rsc->EOF) {
			$jamnya .= "'".$rsc->fields['jam']."',";
			$siastoliknya .= $rsc->fields['siastolik'].",";
			$diastoliknya .= $rsc->fields['diastolik'].",";
			$nadinya .= $rsc->fields['nadi'].",";
			$rrnya .= $rsc->fields['rr'].",";
			$tensinya .= "['".$rsc->fields['jam']."',".$rsc->fields['siastolik'].",".$rsc->fields['diastolik']."],";

			$no++;
			$tpl->assignDynamic('row', array(
				'dkcp2id' => $rsc->fields['dkcp2id'],
				'jamm' => $rsc->fields['jam'],
				'siastolik' => $rsc->fields['siastolik'],
				'diastolik' => $rsc->fields['diastolik'],
				'nadi' => $rsc->fields['nadi'],
				'rr' => $rsc->fields['rr'],
				'VNO' => $no,
			));
			
			$tpl->parseConcatDynamic('row');
			$rsc->moveNext();
		}
		
		$tpl->assign(array(
			'VREGPID'	=> 	$regpid,			
			'VPID'	=> 	$pid,
			'SID' => MYSID,
			'v_cmd_to'=>$this->get_var('cmd'),
			'CBDOK'					=> $rsd->getMenu2('dok_bedah', $docid, false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK2'				=> $rsd2->getMenu2('dok_anestesi', $rs->fields['dok_anestesi'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK_TTD'				=> $rsd_ttd->getMenu2('ttd_dok_anastesi', $docid, false, false, 0, 'class="textbox" id="check_cara"'),
			'PERAWAT'				=> $p_ruangan,
			'DOK_BEDAH'				=> $dr_bedah,
			'DOK_ANAS'				=> $dr_anastesi,

			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),

			'jam_masuk'				=> $rs->fields['jam_masuk'],
			'jalan_nafas1'			=> ($rs->fields['jalan_nafas'] == "bersih_dan_lapang") ? "checked=checked" : "",
			'jalan_nafas2'			=> ($rs->fields['jalan_nafas'] == "terpasang_alat_bantu") ? "checked=checked" : "",
			'pernafasan1'			=> ($rs->fields['pernafasan'] == "spontan") ? "checked=checked" : "",
			'pernafasan2'			=> ($rs->fields['pernafasan'] == "dibantu") ? "checked=checked" : "",
			'bila_spontan1'			=> ($rs->fields['bila_spontan'] == "adekuat_bersuara") ? "checked=checked" : "",
			'bila_spontan2'			=> ($rs->fields['bila_spontan'] == "penyumbatan") ? "checked=checked" : "",
			'bila_spontan3'			=> ($rs->fields['bila_spontan'] == "membutuhkan_bantuan_alat") ? "checked=checked" : "",
			'kesadaran1'			=> ($rs->fields['kesadaran'] == "sadar_betul") ? "checked=checked" : "",
			'kesadaran2'			=> ($rs->fields['kesadaran'] == "belum_betul") ? "checked=checked" : "",
			'kesadaran3'			=> ($rs->fields['kesadaran'] == "tidur_malam") ? "checked=checked" : "",
			'jumlah_urine'				=> $rs->fields['jumlah_urine'],
			'komplikasi'				=> $rs->fields['komplikasi'],
			'penatalaksanaan'				=> $rs->fields['penatalaksanaan'],
			'infus'				=> $rs->fields['infus'],
			'antibiotika'				=> $rs->fields['antibiotika'],
			'analgetik'				=> $rs->fields['analgetik'],
			'anti_muntah'				=> $rs->fields['anti_muntah'],
			'minum'				=> $rs->fields['minum'],
			'lain_lain'				=> $rs->fields['lain_lain'],
			'posisi_pasien'				=> $rs->fields['posisi_pasien'],
			'tekanan_darah_post_operasi'				=> $rs->fields['tekanan_darah_post_operasi'],
			'tiap_menit'				=> $rs->fields['tiap_menit'],
			'selama'				=> $rs->fields['selama'],
			'td_sistole'				=> $rs->fields['td_sistole'],
			'terapi'				=> $rs->fields['terapi'],
			'lain_lain_2'				=> $rs->fields['lain_lain_2'],
			'nilai_1'				=> $rs->fields['nilai_1'],
			'nilai_2'				=> $rs->fields['nilai_2'],
			'nilai_3'				=> $rs->fields['nilai_3'],
			'nilai_4'				=> $rs->fields['nilai_4'],
			'nilai_5'				=> $rs->fields['nilai_5'],
			'jumlah_1'				=> $rs->fields['jumlah_1'],
			'jumlah_2'				=> $rs->fields['jumlah_2'],
			'nilai_2_1'				=> $rs->fields['nilai_2_1'],
			'nilai_2_2'				=> $rs->fields['nilai_2_2'],
			'nilai_2_3'				=> $rs->fields['nilai_2_3'],
			'nilai_3_1'				=> $rs->fields['nilai_3_1'],
			'td'				=> $rs->fields['td'],
			'n'				=> $rs->fields['n'],
			'r'				=> $rs->fields['r'],
			'spo2'				=> $rs->fields['spo2'],
			'jam_keluar'				=> $rs->fields['jam_keluar'],
			'dipindahkan_ke1'				=> ($rs->fields['dipindahkan_ke'] == 'ruangan') ? "checked=checked" : "",
			'dipindahkan_ke2'				=> ($rs->fields['dipindahkan_ke'] == 'icu') ? "checked=checked" : "",
			'dipindahkan_ke3'				=> ($rs->fields['dipindahkan_ke'] == 'pulang') ? "checked=checked" : "",
			'dok_anastesi'				=> $rs->fields['dok_anestesi'],
			'perawat'				=> $rs->fields['perawat'],
			'ket_skor1'				=> $rs->fields['ket_skor1'],
			'ket_skor2'				=> $rs->fields['ket_skor2'],
			'ket_skor3'				=> $rs->fields['ket_skor3'],
			'obat_obatan'				=> $rs->fields['obat_obatan'],
			'infus_transfusi'				=> $rs->fields['infus_transfusi'],

			'vjalan_nafas1'			=> ($rs->fields['jalan_nafas'] == 'bersih_dan_lapang') ? "Bersih dan Lapang" : "Terpasang Alat Bantu",
			'vpernafasan1'			=> ($rs->fields['pernafasan'] == 'spontan') ? "Spontan" : "Dibantu",
			'vbila_spontan1'			=> ($rs->fields['bila_spontan'] == 'adekuat_bersuara') ? "Adekuat Bersuara" : "",
			'vbila_spontan2'			=> ($rs->fields['bila_spontan'] == 'penyumbatan') ? "Penyumbatan" : "",
			'vbila_spontan3'			=> ($rs->fields['bila_spontan'] == 'membutuhkan_bantuan_alat') ? "Membutuhkan Bantuan Alat" : "",
			'vkesadaran1'			=> ($rs->fields['kesadaran'] == 'sadar_betul') ? "Sadar Betul" : "",
			'vkesadaran2'			=> ($rs->fields['kesadaran'] == 'belum_betul') ? "Belum Betul" : "",
			'vkesadaran3'			=> ($rs->fields['kesadaran'] == 'tidur_malam') ? "Tidur Malam" : "",
			'vdipindahkanke1'			=> ($rs->fields['dipindahkan_ke'] == 'ruangan') ? "Ruangan" : "",
			'vdipindahkanke2'			=> ($rs->fields['dipindahkan_ke'] == 'icu') ? "ICU" : "",
			'vdipindahkanke3'			=> ($rs->fields['dipindahkan_ke'] == 'pulang') ? "Pulang" : "",

			'jamnya'				=> $jamnya,
			'siastoliknya' => $siastoliknya,
			'diastoliknya' => $diastoliknya,
			'nadinya' => $nadinya,
			'rrnya' => $rrnya,
			'tensinya' => $tensinya,
		));
			
	  	$data = array(
			
		);
	
   		$tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/


   function sub_catatan_ruang_pemulihan_add($base){
   		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$ooid = $this->get_var('ooid');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';

		$data['jam_masuk'] = $this->get_var('jam_masuk');
		$data['jalan_nafas'] = $this->get_var('jalan_nafas');
		$data['pernafasan'] = $this->get_var('pernafasan');
		$data['bila_spontan'] = $this->get_var('bila_spontan');
		$data['kesadaran'] = $this->get_var('kesadaran');
		$data['jumlah_urine'] = $this->get_var('jumlah_urine');
		$data['komplikasi'] = $this->get_var('komplikasi');
		$data['penatalaksanaan'] = $this->get_var('penatalaksanaan');
		$data['infus'] = $this->get_var('infus');
		$data['antibiotika'] = $this->get_var('antibiotika');
		$data['analgetik'] = $this->get_var('analgetik');
		$data['anti_muntah'] = $this->get_var('anti_muntah');
		$data['minum'] = $this->get_var('minum');
		$data['lain_lain'] = $this->get_var('lain_lain');
		$data['posisi_pasien'] = $this->get_var('posisi_pasien');
		$data['tekanan_darah_post_operasi'] = $this->get_var('tekanan_darah_post_operasi');
		$data['tiap_menit'] = $this->get_var('tiap_menit');
		$data['selama'] = $this->get_var('selama');
		$data['td_sistole'] = $this->get_var('td_sistole');
		$data['terapi'] = $this->get_var('terapi');
		$data['lain_lain_2'] = $this->get_var('lain_lain_2');
		$data['nilai_1'] = $this->get_var('nilai_1');
		$data['nilai_2'] = $this->get_var('nilai_2');
		$data['nilai_3'] = $this->get_var('nilai_3');
		$data['nilai_4'] = $this->get_var('nilai_4');
		$data['nilai_5'] = $this->get_var('nilai_5');
		$data['jumlah_1'] = $this->get_var('jumlah_1');
		$data['nilai_2_1'] = $this->get_var('nilai_2_1');
		$data['nilai_2_2'] = $this->get_var('nilai_2_2');
		$data['nilai_2_3'] = $this->get_var('nilai_2_3');
		$data['jumlah_2'] = $this->get_var('jumlah_2');
		$data['nilai_3_1'] = $this->get_var('nilai_3_1');
		$data['td'] = $this->get_var('td');
		$data['n'] = $this->get_var('n');
		$data['r'] = $this->get_var('r');
		$data['spo2'] = $this->get_var('spo2');
		$data['jam_keluar'] = $this->get_var('jam_keluar');
		$data['dipindahkan_ke'] = $this->get_var('dipindahkan_ke');
		$data['dok_anestesi'] = $this->get_var('dok_anestesi');
		$data['perawat'] = $this->get_var('perawat');
		$data['ket_skor1'] = $this->get_var('ket_skor1');
		$data['ket_skor2'] = $this->get_var('ket_skor2');
		$data['ket_skor3'] = $this->get_var('ket_skor3');
		$data['obat_obatan'] = $this->get_var('obat_obatan');
		$data['infus_transfusi'] = $this->get_var('infus_transfusi');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_ruang_pemulihan WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_ruang_pemulihan WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		$add = $this->get_var('add', array());
		if (count($add)) {
            $x = 0;
            $jamm = $this->get_var('jamm',array());
            $siastolik = $this->get_var('siastolik',array());
            $diastolik = $this->get_var('diastolik',array());
            $nadi = $this->get_var('nadi',array());
            $rr = $this->get_var('rr',array());
            
            foreach ($add as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                }
                $data['jam'] = $jamm[$x];
                $data['siastolik'] = $siastolik[$x];
                $data['diastolik'] = $diastolik[$x];
                $data['nadi'] = $nadi[$x];
                $data['rr'] = $rr[$x];
                $sql = "SELECT * FROM dok_keperawatan_catatan_pasien2 WHERE 1=2";
                $rs = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs, $data);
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

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_ruang_pemulihan&regpid='.$regpid.'&pid='.$pid.'&var_be=1&'.MYSID);	
	}


   function sub_catatan_operasi($base)/*{{{*/
	{
		 // if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		$is_print = $this->get_var('is_print');
		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('dok_keperawatan_catatan_operasi_print.html');
  		}else{
			$tpl = $base->_get_tpl('dok_keperawatan_catatan_operasi.html');
  		}
		$regpid = @intval($this->get_var('regpid'));
		$var_be = intval($this->get_var('var_be'));
		$pid =	intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;

		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan_catatan_operasi WHERE regpid = ". $regpid ;
		$rs = $base->dbQuery($sql);

		$sql2 = "SELECT a.*,b.jam_lebih,c.tdkname, b.log_operasi, b.*,
			(SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
			(SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
			c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
			FROM or_order_tdk a,or_order b,or_tindakan c
			WHERE a.ooid=b.ooid 
			AND a.otdkid=c.otdkid 
			AND b.regpid=$regpid 			
		";
		$rs2 = $base->dbQuery($sql2);

		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);

		if ($rs->EOF) {
			$p_ruangan = $rsp->getMenu2('perawat', $user, true, false, 0, 'class="textbox" id="check_cara"');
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
				'dok_operator'		=> '',
				'DOKTERNYA' 		=> '',
			));
		}else{
			$perawat_ids = ($rs->fields['perawat'] == '') ? 0 : $rs->fields['perawat'];
			$p_ruangan = $rsp->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox" id="check_cara"');
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_operator']."";
			$rq = $base->dbQuery($sq);
			$sa = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_anestesi']."";
			$ra = $base->dbQuery($sa);
			$sas = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['asisten']."";
			$ras = $base->dbQuery($sas);
			$sp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$perawat_ids."";
			$rp = $base->dbQuery($sp);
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
				'DOKTERNYA' 		=> $rq->fields['name_real'],
				'DOKANES' 		=> $ra->fields['name_real'],
				'DOKASIS' 		=> $ras->fields['name_real'],
				'PERAWATNYA' 		=> $rp->fields['name_real'],

			));
		}

		// $tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'catatan_ruang_pemulihan');

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$rsd2 = $base->dbQuery($sqld);
		$rsd_ttd = $base->dbQuery($sqld);

		$vooid = $_SESSION['ooid'];
        $sql_or = "SELECT *,TO_CHAR(tgl_operasi,'dd-mm-yyyy') as tgl_opr,TO_CHAR(tgl_operasi,'HH24:MI') as time_start 
                    FROM or_order WHERE ooid=".$vooid;
        $rsor   = $base->dbquery($sql_or);

        $sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);

		$d = new dateparse;

		if (!$rs2->EOF) {
			$use_type = $base->dbgetOne("SELECT utname FROM use_type WHERE utid=".$rs2->fields['use_type']);
			$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM or_order_dokter a, person b 
			WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
	        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
	        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
		}

		$drope = $rs2->fields['doc_op'] != "" ? $base->dbGetOne("SELECT name_real from person where pid = ".$rs2->fields['doc_op']."") : "";

		$tpl->assign(array(
			'VREGPID'	=> 	$regpid,			
			'VPID'	=> 	$pid,
			'SID' => MYSID,
			'v_cmd_to'=>$this->get_var('cmd'),
			// 'CBDOK'					=> $rsd->getMenu2('dok_operator', $rs->fields['dok_operator'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK'					=> $drope,
			// 'CBDOK2'				=> $rsd2->getMenu2('dok_anastesi', $rs->fields['dok_anestesi'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK2'					=> $dr_anastesi,
			// 'CBDOK3'				=> $rsd_ttd->getMenu2('asisten', $rs->fields['asisten'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK3'					=> $dr_asisten,
			'PERAWAT'				=> $p_ruangan,
			'DOK_BEDAH'				=> $dr_bedah,
			'DOK_ANAS'				=> $dr_anastesi,
			'TGL'					=> date('d-m-Y'),

			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),

			'pra_bedah'				=> $rs2->fields['log_operasi'],
			'pasca_bedah'				=> $rs->fields['pasca_bedah'],
			'tindakan'						=> $rs2->fields['tdkname']." : ".$rs2->fields['detail_tindakan'],
			'jenis_operasi1'				=> ($rs2->fields['or_type'] == '1') ? "checked=checked" : "",
			'jenis_operasi2'				=> ($rs2->fields['or_type'] == '2') ? "checked=checked" : "",
			'jenis_operasi3'				=> ($rs2->fields['or_type'] == '3') ? "checked=checked" : "",
			'jenis_operasi4'				=> ($rs2->fields['or_type'] == '4') ? "checked=checked" : "",

			'urgensi_operasi1'				=> ($rs2->fields['use_type'] == '1') ? "checked=checked" : "",
			'urgensi_operasi2'				=> ($rs2->fields['use_type'] == '2') ? "checked=checked" : "",
			'urgensi_operasi3'				=> ($rs->fields['urgensi_operasi'] == '3') ? "checked=checked" : "",

			'macam_operasi1'				=> ($rs->fields['macam_operasi'] == 'bersih') ? "checked=checked" : "",
			'macam_operasi2'				=> ($rs->fields['macam_operasi'] == 'kontaminasi') ? "checked=checked" : "",
			'macam_operasi3'				=> ($rs->fields['macam_operasi'] == 'kotor_infeksi') ? "checked=checked" : "",
			'jumlah1'						=> ($rs->fields['jumlah'] == '1') ? "checked=checked" : "",
			'jumlah2'						=> ($rs->fields['jumlah'] == '2') ? "checked=checked" : "",
			'jumlah3'						=> ($rs->fields['jumlah'] == '3') ? "checked=checked" : "",
			'jumlah4'						=> ($rs->fields['jumlah'] == 'lainnya') ? "checked=checked" : "",
			'ket_jumlah'				=> $rs->fields['ket_jumlah'],
			'tgl_operasi'				=> date('Y-m-d', strtotime($rs2->fields['tgl_operasi'])),
			'mulai_operasi_jam'				=> date('H:i', strtotime($rs2->fields['wkt_mulai'])),
			'selesai_operasi_jam'				=> date('H:i', strtotime($rs2->fields['wkt_selesai'])),
			'lama_operasi'				=> $rs2->fields['estimasi_waktu'],
			'catatan_operasi'				=> $rs->fields['catatan_operasi'],
			'vcatatan_operasi'				=> nl2br($rs->fields['catatan_operasi']),
			'jumlah_perdarahan'				=> $rs->fields['jumlah_perdarahan'],
			'jaringan1'				=> ($rs->fields['jaringan'] == 'ada') ? "checked=checked" : "",
			'jaringan2'				=> ($rs->fields['jaringan'] == 'tidak') ? "checked=checked" : "",
			'jenis_jaringan'				=> $rs->fields['jenis_jaringan'],
			'pa_kultur1'				=> ($rs->fields['pa_kultur'] == 'ya') ? "checked=checked" : "",
			'pa_kultur2'				=> ($rs->fields['pa_kultur'] == 'tidak') ? "checked=checked" : "",
			'komplikasi'				=> $rs->fields['komplikasi'],

			'vjenis_operasi1'				=> ($rs->fields['jenis_operasi'] == 'khusus') ? "Khusus" : "",
			'vjenis_operasi2'				=> ($rs->fields['jenis_operasi'] == 'besar') ? "Besar" : "",
			'vjenis_operasi3'				=> ($rs->fields['jenis_operasi'] == 'sedang') ? "Sedang" : "",
			'vjenis_operasi4'				=> ($rs->fields['jenis_operasi'] == 'kecil') ? "Kecil" : "",

			'vurgensi_operasi1'				=> ($rs2->fields['use_type'] == '1') ? "Elektif" : "",
			'vurgensi_operasi2'				=> ($rs2->fields['use_type'] == '2') ? "Darurat" : "",
			'vurgensi_operasi3'				=> ($rs->fields['urgensi_operasi'] == '3') ? "One Day Care" : "",

			'vmacam_operasi1'				=> ($rs->fields['macam_operasi'] == 'bersih') ? "Bersih" : "",
			'vmacam_operasi2'				=> ($rs->fields['macam_operasi'] == 'kontaminasi') ? "Kontaminasi" : "",
			'vmacam_operasi3'				=> ($rs->fields['macam_operasi'] == 'kotor_infeksi') ? "Kotor / Infeksi" : "",
			'vjumlah1'						=> ($rs->fields['jumlah'] == '1') ? "1" : "",
			'vjumlah2'						=> ($rs->fields['jumlah'] == '2') ? "2" : "",
			'vjumlah3'						=> ($rs->fields['jumlah'] == '3') ? "3" : "",
			'vjumlah4'						=> ($rs->fields['jumlah'] == 'lainnya') ? "Lainnya" : "",

			'vjaringan'						=> ($rs->fields['jaringan'] == 'ada') ? "Ada" : "Tidak",
			'vpa_kultur'						=> ($rs->fields['pa_kultur'] == 'ya') ? "Ya" : "Tidak",
		));
			
	  	$data = array(
			
		);
	
   		$tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/


   function sub_catatan_operasi_add($base){
   		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$ooid = $this->get_var('ooid');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';

		$data['pra_bedah'] = $this->get_var('pra_bedah');
		$data['tindakan_operasi'] = $this->get_var('tindakan_operasi');
		$data['pasca_bedah'] = $this->get_var('pasca_bedah');
		$data['jenis_operasi'] = $this->get_var('jenis_operasi');
		$data['urgensi_operasi'] = $this->get_var('urgensi_operasi');
		$data['macam_operasi'] = $this->get_var('macam_operasi');
		$data['jumlah'] = $this->get_var('jumlah');
		$data['ket_jumlah'] = $this->get_var('ket_jumlah');
		$data['dok_operator'] = $this->get_var('dok_operator');
		$data['dok_anestesi'] = $this->get_var('dok_anastesi');
		$data['asisten'] = $this->get_var('asisten');
		$data['perawat'] = $this->get_var('perawat');
		$data['tgl_operasi'] = $this->get_var('tgl_operasi');
		$data['mulai_operasi_jam'] = $this->get_var('mulai_operasi_jam');
		$data['selesai_operasi_jam'] = $this->get_var('selesai_operasi_jam');
		$data['lama_operasi'] = $this->get_var('lama_operasi');
		$data['catatan_operasi'] = $this->get_var('catatan_operasi');
		$data['jumlah_perdarahan'] = $this->get_var('jumlah_perdarahan');
		$data['jaringan'] = $this->get_var('jaringan');
		$data['jenis_jaringan'] = $this->get_var('jenis_jaringan');
		$data['pa_kultur'] = $this->get_var('pa_kultur');
		$data['komplikasi'] = $this->get_var('komplikasi');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi WHERE 1=2";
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

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_operasi&regpid='.$regpid.'&pid='.$pid.'&var_be=1&'.MYSID);	
	}


   function sub_catatan_operasi_lokal($base)/*{{{*/
	{
		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('dok_keperawatan_catatan_operasi_lokal_print.html');
  		}else{
			$tpl = $base->_get_tpl('dok_keperawatan_catatan_operasi_lokal.html');
  		}
		$regpid = @intval($this->get_var('regpid'));
		$var_be = intval($this->get_var('var_be'));
		$pid =	intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;

		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan_catatan_operasi_lokal WHERE regpid = ". $regpid ;
		$rs = $base->dbQuery($sql);

		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);

		if ($rs->EOF) {
			$p_ruangan = $rsp->getMenu2('perawat', $user, true, false, 0, 'class="textbox" id="check_cara" DISABLED');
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
			$p_ruangan = $rsp->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox" id="check_cara"');
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dokter_operator']."";
			$rq = $base->dbQuery($sq);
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
				'DOKTERNYA'			=> $rq->fields['name_real'],
			));
		}

		// $tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'catatan_ruang_pemulihan');

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$rsd2 = $base->dbQuery($sqld);
		$rsd_ttd = $base->dbQuery($sqld);

		$vooid = $_SESSION['ooid'];
		$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
			WHERE 	ooid=".$vooid." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
        $sql_or = "SELECT *,TO_CHAR(tgl_operasi,'dd-mm-yyyy') as tgl_opr,TO_CHAR(tgl_operasi,'HH24:MI') as time_start 
                    FROM or_order WHERE ooid=".$vooid;
        $rsor   = $base->dbquery($sql_or);

        $sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);

		$d = new dateparse;

		$sql2 = "SELECT a.*,b.jam_lebih,c.tdkname, b.log_operasi, b.*,
			(SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
			(SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
			c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
			FROM or_order_tdk a,or_order b,or_tindakan c
			WHERE a.ooid=b.ooid 
			AND a.otdkid=c.otdkid 
			AND b.regpid=$regpid 			
		";
		$rs2 = $base->dbQuery($sql2);
		$drope = $rs2->fields['doc_op'] != "" ? $base->dbGetOne("SELECT name_real from person where pid = ".$rs2->fields['doc_op']."") : "";
		
		$tpl->assign(array(
			'VREGPID'	=> 	$regpid,			
			'VPID'	=> 	$pid,
			'SID' => MYSID,
			'v_cmd_to'=>$this->get_var('cmd'),
			// 'CBDOK'					=> $rsd->getMenu2('dok_operator', $rs->fields['dokter_operator'], false, false, 0, 'class="textbox" id="check_cara"'),
			'CBDOK'				=> $drope,
			'CBDOK2'				=> $rsd2->getMenu2('dok_anastesi', $docid, false, false, 0, 'class="textbox" id="docid"'),
			'CBDOK3'				=> $rsd_ttd->getMenu2('dok_asisten', $docid, false, false, 0, 'class="textbox" id="docid"'),
			'PERAWAT'				=> $p_ruangan,
			'DOK_BEDAH'				=> $dr_bedah,
			'DOK_ANAS'				=> $dr_anastesi,
			'TGL'					=> date('d-m-Y'),

			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),

			'komplikasi'			=> $rs->fields['komplikasi'],
			'vkomplikasi'			=> nl2br($rs->fields['komplikasi']),
			'deskripsi_tindakan'			=> $rs->fields['deskripsi_tindakan'],
			'vdeskripsi_tindakan'			=> nl2br($rs->fields['deskripsi_tindakan']),
			'pa1'			=> ($rs->fields['pemeriksaan_pa'] == "ya") ? "checked=checked" : "",
			'pa2'			=> ($rs->fields['pemeriksaan_pa'] == "tidak") ? "checked=checked" : "",
			'terapi'			=> $rs->fields['terapi'],
			'vterapi'			=> nl2br($rs->fields['terapi']),
			'pengawasan'			=> $rs->fields['pengawasan'],
			'vpengawasan'			=> nl2br($rs->fields['pengawasan']),
			'kontrol'			=> $rs->fields['kontrol'],
			'vkontrol'			=> nl2br($rs->fields['kontrol']),
			'vpa'			=> ($rs->fields['pemeriksaan_pa'] == "ya") ? "Ya" : "Tidak",
		));
			
	  	$data = array(
			
		);
	
   		$tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/


   function sub_catatan_operasi_lokal_add($base){
   		// $base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$ooid = $this->get_var('ooid');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';

		$data['komplikasi'] = $this->get_var('komplikasi');
		$data['deskripsi_tindakan'] = $this->get_var('deskripsi_tindakan');
		$data['pemerikasaan_pa'] = $this->get_var('pa');
		$data['terapi'] = $this->get_var('terapi');
		$data['pengawasan'] = $this->get_var('pengawasan');
		$data['kontrol'] = $this->get_var('kontrol');
		$data['dokter_operator'] = $this->get_var('dok_operator');
		

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi_lokal WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_operasi_lokal WHERE 1=2";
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

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_operasi_lokal&regpid='.$regpid.'&pid='.$pid.'&var_be=1&'.MYSID);	
	}


   function sub_catatan_status_fisiologis($base)/*{{{*/
	{
		// $base->db->debug = true;
		$is_print = $this->get_var('is_print');
		if ($is_print == 't') {
  			$tpl = $base->_get_tpl('dok_keperawatan_catatan_status_fisiologis_print.html');
  		}else{
			$tpl = $base->_get_tpl('dok_keperawatan_catatan_status_fisiologis.html');
  		}
  		
		$regpid = @intval($this->get_var('regpid'));
		$var_be = intval($this->get_var('var_be'));
		$pid =	intval($this->get_var('pid'));
		$user = $_SESSION['userdata']->pid;

		//cari data dari table dok_keperawatan untuk regpid ynag dimaksud apakah sudah ada datanya
		$sql = "SELECT * FROM dok_keperawatan_catatan_status_fisiologis WHERE regpid = ". $regpid ;
		$rs = $base->dbQuery($sql);

		$sqp = "SELECT name_real,pid FROM person WHERE is_nurse = true";
		$rsp = $base->dbQuery($sqp);

		if ($rs->EOF) {
			$p_ruangan = $rsp->getMenu2('perawat', $user, true, false, 0, 'class="textbox" id="check_cara"');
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
				'display_tb'		=> '',
			));
		}else{
			$p_ruangan = $rsp->getMenu2('perawat', $rs->fields['perawat'], true, false, 0, 'class="textbox" id="check_cara"');
			$sq = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_bedah']."";
			$rq = $base->dbQuery($sq);
			$sa = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['dok_anestesi']."";
			$ra = $base->dbQuery($sa);
			$sas = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_doctor='true' AND pid = ".$rs->fields['asisten']."";
			$ras = $base->dbQuery($sas);
			$sp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' AND pid = ".$rs->fields['perawat']."";
			$rp = $base->dbQuery($sp);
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
				'DOKTERNYA' 		=> $rq->fields['name_real'],
				'DOKANES' 		=> $ra->fields['name_real'],
				'DOKASIS' 		=> $ras->fields['name_real'],
				'PERAWATNYA' 		=> $rp->fields['name_real'],
				'display_tb'		=> 'none',
			));
		}

		// $tpl = $this->check_mode($dkid, $tpl, $edit_mode, 'catatan_ruang_pemulihan');

		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
		$rsd = $base->dbQuery($sqld);
		$rsd2 = $base->dbQuery($sqld);
		$rsd_ttd = $base->dbQuery($sqld);

		$sql2 = "SELECT a.*,b.jam_lebih,c.tdkname, b.log_operasi, b.*,
			(SELECT f.nama FROM or_jenis f WHERE f.orjid=c.orjid) AS nama,
			(SELECT g.kategori FROM or_kategori g WHERE g.orkid=c.orkid) AS nama_kat,
			c.orjid, c.nama_dokter_1, c.nama_dokter_2, c.nama_dokter_3, c.nama_dokter_4, c.nama_dokter_5 
			FROM or_order_tdk a,or_order b,or_tindakan c
			WHERE a.ooid=b.ooid 
			AND a.otdkid=c.otdkid 
			AND b.regpid=$regpid 			
		";
		$rs2 = $base->dbQuery($sql2);

		if (!$rs2->EOF) {
			$use_type = $base->dbgetOne("SELECT utname FROM use_type WHERE utid=".$rs2->fields['use_type']);
			$dr_bedah = $base->dbGetOne("SELECT b.name_real	FROM or_order_dokter a, person b 
			WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='f' AND a.doctor_id = b.pid");
	        $dr_asisten = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='f' AND is_asisten='t' AND a.doctor_id = b.pid");
	        $dr_anastesi = $base->dbGetOne("SELECT b.name_real	FROM 	or_order_dokter a, person b 
				WHERE 	ooid=".$rs2->fields['ooid']." AND is_anastesi='t' AND is_asisten='f' AND a.doctor_id = b.pid");
		}

		$drope = $rs2->fields['doc_op'] != "" ? $base->dbGetOne("SELECT name_real from person where pid = ".$rs2->fields['doc_op']."") : "";

        $sqlname="select * from person where pid ='$pid' ";
		$rsname=$base->dbquery($sqlname);
		$d = new dateparse;

		$sqc = "SELECT * FROM dok_keperawatan_catatan_pasien3 WHERE regpid = '".$regpid."'";
		$rsc = $base->dbQuery($sqc);

		$tpl->defineDynamicBlock(array('row'));
		$no=0;
		$jamnya="";
		$siastoliknya="";
		$diastoliknya="";
		$nadinya="";
		$rrnya="";
		while (!$rsc->EOF) {
			$jamnya .= "'".$rsc->fields['jam']."',";
			$siastoliknya .= $rsc->fields['siastolik'].",";
			$diastoliknya .= $rsc->fields['diastolik'].",";
			$nadinya .= $rsc->fields['nadi'].",";
			$rrnya .= $rsc->fields['rr'].",";
			$tensinya .= "['".$rsc->fields['jam']."',".$rsc->fields['siastolik'].",".$rsc->fields['diastolik']."],";
			$no++;
			$tpl->assignDynamic('row', array(
				'dkcp3id' => $rsc->fields['dkcp3id'],
				'jamm' => $rsc->fields['jam'],
				'siastolik' => $rsc->fields['siastolik'],
				'diastolik' => $rsc->fields['diastolik'],
				'nadi' => $rsc->fields['nadi'],
				'rr' => $rsc->fields['rr'],
				'VNO' => $no,
			));
			
			$tpl->parseConcatDynamic('row');
			$rsc->moveNext();
		}
		
		$tpl->assign(array(
			'VREGPID'	=> 	$regpid,			
			'VPID'	=> 	$pid,
			'SID' => MYSID,
			'v_cmd_to'=>$this->get_var('cmd'),
			'CBDOK'					=> $rsd->getMenu2('dok_bedah', $rs->fields['dok_bedah'], false, false, 0, 'class="textbox" id="check_cara" DISABLED'),
			'CBDOK2'				=> $rsd2->getMenu2('asisten', $rs->fields['asisten'], false, false, 0, 'class="textbox" id="check_cara" DISABLED'),
			'CBDOK3'				=> $rsd_ttd->getMenu2('dok_anestesi', $rs->fields['dok_anestesi'], false, false, 0, 'class="textbox" id="check_cara" DISABLED'),
			'PERAWAT'				=> $p_ruangan,
			'DOK_BEDAH'				=> $dr_bedah,
			'DOK_ANAS'				=> $dr_anastesi,
			'DOK_ASIS'				=> $dr_asisten,
			'TGL'					=> date('d-m-Y'),

			'VNAMA' => $rsname->fields['name_real'],
			'VTGLLHR'    => $d->isodate2string($rsname->fields['date_birth'])." &nbsp;",
			'VNORM' => $this->get_medical_record_id($rsname->fields['pid']),

			'diag_pre_op'			=> $rs2->fields['log_operasi'],
			'diag_post_op'			=> $rs->fields['diagnosa_post_op'],
			'tgl_operasi'			=> date('d-m-Y', strtotime($rs2->fields['tgl_tindakan'])),
			'mulai_operasi_jam'		=> date('H:i', strtotime($rs2->fields['wkt_mulai'])),
			'selesai_operasi_jam'	=> date('H:i', strtotime($rs2->fields['wkt_selesai'])),
			'lama_operasi'			=> $rs2->fields['estimasi_waktu'],
			'spesimen'			=> $rs->fields['spesimen'],
			'pa1'			=> ($rs->fields['pa'] == "ya") ? "checked=checked" : "",
			'pa2'			=> ($rs->fields['pa'] == "tidak") ? "checked=checked" : "",
			'vpa'			=> ($rs->fields['pa'] == "ya") ? "Ya" : "Tidak",
			'obat_yg_digunakan'				=> $rs->fields['obat_yg_digunakan'],
			'vobat_yg_digunakan'				=> nl2br($rs->fields['obat_yg_digunakan']),
			'posisi_operasi'				=> $rs->fields['posisi_operasi'],
			'vposisi_operasi'				=> nl2br($rs->fields['posisi_operasi']),
			'perdarahan'				=> $rs->fields['perdarahan'],

			'cairan'				=> $rs->fields['cairan'],
			'kristaloid'			=> $rs->fields['kristaloid'],
			'koloid'				=> $rs->fields['koloid'],
			'goldar'				=> $rs->fields['goldar'],
			'transfusi_sebelumnya'	=> $rs->fields['transfusi_sebelumnya'],
			'hb'					=> $rs->fields['hb'],
			'bp'					=> $rs->fields['bp'],
			'bb'					=> $rs->fields['bb'],
			'hr'					=> $rs->fields['hr'],
			'tb'					=> $rs->fields['tb'],
			'temp'					=> $rs->fields['temp'],
			'keadaan_pernafasan'	=> $rs->fields['keadaan_pernafasan'],
			'status_gizi'			=> $rs->fields['status_gizi'],
			'asa'					=> $rs->fields['asa'],

			'jamnya'				=> $jamnya,
			'siastoliknya' => $siastoliknya,
			'diastoliknya' => $diastoliknya,
			'nadinya' => $nadinya,
			'rrnya' => $rrnya,
			'tensinya' => $tensinya,
		));
			
	  	$data = array(
			
		);
	
   		$tpl->assign($data);
	
		$this->tpl=$tpl;
   }/*}}}*/


   function sub_catatan_status_fisiologis_add($base){
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$ooid = $this->get_var('ooid');
		$base->db->beginTrans();

		$data['regpid'] = $regpid;
		$data['pid'] = $pid;
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['create_time'] = 'now()';

		$data['dok_bedah'] = $this->get_var('dok_bedah');
		$data['asisten'] = $this->get_var('asisten');
		$data['perawat'] = $this->get_var('perawat');

		$data['diagnosa_pre_op'] = $this->get_var('diagnosa_pre_op');
		$data['diagnosa_post_op'] = $this->get_var('diagnosa_post_op');

		$data['tgl_operasi'] = $this->get_var('tgl_operasi');
		$data['mulai_jam_operasi'] = $this->get_var('mulai_operasi_jam');
		$data['selesai_jam_operasi'] = $this->get_var('selesai_operasi_jam');
		$data['lama_operasi'] = $this->get_var('lama_operasi');

		$data['spesimen'] = $this->get_var('spesimen');
		$data['pa'] = $this->get_var('pa');
		$data['obat_yg_digunakan'] = $this->get_var('obat_yg_digunakan');
		$data['posisi_operasi'] = $this->get_var('posisi_operasi');
		$data['perdarahan'] = $this->get_var('perdarahan');
		
		$data['cairan'] = $this->get_var('cairan');
		$data['kristaloid'] = $this->get_var('kristaloid');
		$data['koloid'] = $this->get_var('koloid');
		$data['goldar'] = $this->get_var('goldar');
		$data['transfusi_sebelumnya'] = $this->get_var('transfusi_sebelumnya');

		$data['hb'] = $this->get_var('hb');
		$data['bp'] = $this->get_var('bp');
		$data['bb'] = $this->get_var('bb');
		$data['hr'] = $this->get_var('hr');
		$data['tb'] = $this->get_var('tb');
		$data['temp'] = $this->get_var('temp');
		$data['keadaan_pernafasan'] = $this->get_var('keadaan_pernafasan');
		$data['status_gizi'] = $this->get_var('status_gizi');
		$data['asa'] = $this->get_var('asa');
		$data['dok_anestesi'] = $this->get_var('dok_anestesi');

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_status_fisiologis WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM dok_keperawatan_catatan_status_fisiologis WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}

		$add = $this->get_var('add', array());
		if (count($add)) {
            $x = 0;
            $jamm = $this->get_var('jamm',array());
            $siastolik = $this->get_var('siastolik',array());
            $diastolik = $this->get_var('diastolik',array());
            $nadi = $this->get_var('nadi',array());
            $rr = $this->get_var('rr',array());
            
            foreach ($add as $row => $val) {
                $data['regpid'] = $regpid;
                if ($val == 'add') {
                    $data['create_id'] = $_SESSION['userdata']->pid;
                    $data['create_time'] = 'now()';
                }
                $data['jam'] = $jamm[$x];
                $data['siastolik'] = $siastolik[$x];
                $data['diastolik'] = $diastolik[$x];
                $data['nadi'] = $nadi[$x];
                $data['rr'] = $rr[$x];
                $sql = "SELECT * FROM dok_keperawatan_catatan_pasien3 WHERE 1=2";
                $rs = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs, $data);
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

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_status_fisiologis&regpid='.$regpid.'&pid='.$pid.'&var_be=0&'.MYSID);	
	}


	function sub_delete_catatan_pasien($base)/*{{{*/
	{	
		$regpid = @intval($this->get_var('regpid'));
		$pid		=	intval($this->get_var('pid'));
		$dkcpid		=	intval($this->get_var('dkcpid'),'');
		
		$sql = "DELETE FROM dok_keperawatan_catatan_pasien WHERE dkcpid = $dkcpid";
		$base->dbQuery($sql);

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_sedasi_anestesi&regpid='.$regpid.'&pid='.$pid.'&'.MYSID);
	}/*}}}*/


	function sub_delete_catatan_pasien2($base)/*{{{*/
	{	
		$regpid = @intval($this->get_var('regpid'));
		$pid		=	intval($this->get_var('pid'));
		$dkcpid		=	intval($this->get_var('dkcp3id'),'');
		
		$sql = "DELETE FROM dok_keperawatan_catatan_pasien3 WHERE dkcp3id = $dkcpid";
		$base->dbQuery($sql);

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_status_fisiologis&regpid='.$regpid.'&pid='.$pid.'&'.MYSID);
	}/*}}}*/

	function sub_delete_catatan_pasien3($base)/*{{{*/
	{	
		$regpid = @intval($this->get_var('regpid'));
		$pid		=	intval($this->get_var('pid'));
		$dkcpid		=	intval($this->get_var('dkcp2id'),'');
		
		$sql = "DELETE FROM dok_keperawatan_catatan_pasien2 WHERE dkcp2id = $dkcpid";
		$base->dbQuery($sql);

		$this->redirect('?mod=dok_keperawatan_frame&cmd=catatan_ruang_pemulihan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID);
	}/*}}}*/

	function sub_searchLim($base) /*{{{*/
    {
        $q   = $this->get_var('q');
		
		$sql = "SELECT kode_brg,nama_brg 
				FROM mst_barang 
				WHERE kel_brg IN('OBAT', 'ALAT KESEHATAN', 'ALKES KONSINYASI', 'OBAT KONSINYASI') 
					AND is_aktif='t' 
					AND lower(nama_brg) LIKE lower('%$q%')";
        $rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
		     //$pos =strpos(strtolower($rs->fields['nama_brg']), strtolower($q));  
			//if ($pos!== false) {
				  echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";				
	   	 //}
			$rs->moveNext();
		}
        
        die();
		
    }/*}}}*/

    function sub_getItem($base)/*{{{*/
    {
		//$base->db->debug = true;
        $kode_brg = $this->get_var('kode_brg');
        $regpid = $this->get_var('regpid');

		$periode_date = $this->_get_tanggal_periode_tarif($base,$regpid,'now()');
			$fgid = $this->get_patient_fgid($base,$regpid);
			$hcid = $this->get_patient_default_hcid($base,$regpid);

        $sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2, b.selling AS harga, COALESCE(a.dosis,'') AS dosis, 
                    CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.kode_satuan || ':::' || 	a.satuan_dosis END AS list_satuan
                    ,(CASE WHEN a.is_askes = 't' OR a.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas , b.periode_id
               FROM mst_barang a
					   LEFT JOIN (SELECT * 
								  FROM mst_harga_perusahaan 
								  WHERE kode_brg='$kode_brg' AND hcid=$hcid AND fgid=$fgid
									  AND periode_start < '".$periode_date."'
								  ORDER BY periode_start DESC
								  LIMIT 1) b ON(a.kode_brg=b.kode_brg AND b.kode_brg='$kode_brg' AND b.hcid=".$hcid." AND fgid=".$fgid.")
					   LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
               WHERE a.kode_brg='{$kode_brg}' AND a.is_aktif='t'";
        $rs  = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0','is_fornas'=>'null');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
         #  print_r($dtJSON); 
        die(json_encode($dtJSON));
    }/*}}}*/
}

?>
