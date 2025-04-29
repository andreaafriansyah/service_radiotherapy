<?php
/**
 * Luki R <luki@terakorp.com>
 * @Edited by Adityo K (a_d_i_t@yahoo.com)
 * @last Edited : Mon Jan 19 11:00:00 WIB 2004
  * @Edited by Shandy Rizal
 * @last Edited : Mon Jan 21 11:30:00 WIB 2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class laboratory extends Modules
{
	var $tpl = "";
	var $modname = "Laboratory";
	var $page_msg = "";
	var $ltpid = "";
	
	//parameter 'base' is a caller class that extends base class
	function laboratory(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("laboratorium: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("laboratorium: no submenu '$submenu' function");
    return $this;
	}/*}}}*/
 
  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG', 'Laboratorium');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_laboratorium_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
	$base->getLang('Pesan Baru') => array('pesan_baru.png','?mod=laboratory_order&is_lab=t&is_inp=f&is_bebas=f&' . MYSID),
	$base->getLang('Isi Hasil') => array('isi_hasil.png','?mod=laboratory_list_order&' . MYSID),
	$base->getLang('Cari Hasil') => array('cari_hasil.png','?mod=laboratory_list_order_search&' . MYSID),
		$base->getLang('Dashboard TATLAB') => array('setup.png', array(
			$base->getLang('Dashboard TATLAB').":onclick=popFullScreen2('plasma.php?mod=dashboard_tatlab&drf=p');" => '#', // dashboard_koneksi
		)),
	//$base->getlang('Template Hasil') => array('reference.png','?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID),
	$base->getlang('Laporan') => array('laporan.png',array( //'?mod=lap_n&' . MYSID),
		$base->getLang('Pemeriksaan') => array('setup.png', array(
			'<p style="color: red;">'.$base->getlang('Lap.Pemeriksaan').' *</p>' => '?mod=laboratory_pemeriksaan&'.MYSID,
			$base->getlang('Lap. Pasien per Pemeriksaan') => '?mod=laboratory_pasien_perpemeriksaan&'.MYSID,
			$base->getlang('Lap. Pemeriksaan Rujukan') => '?mod=laboratory_report&cmd=report_lab_rujukan&'.MYSID,
		)),
		$base->getLang('Order') => array('setup.png', array(
			$base->getlang('Lap. Rekap Order Lab per Type Kunjungan') => '?mod=laboratory_report&cmd=report_order_lab&'.MYSID,
			$base->getlang('Lap. Order Per Group Diseases') => '?mod=laboratory_report&cmd=report_lab_per_groupdeses&'.MYSID,
			$base->getlang('Lap. Delete Order dan Parameter') => '?mod=laboratory_report&cmd=report_del_order&'.MYSID,
			$base->getlang('Lap. Order Laboratorium') => '?mod=laboratory_report&cmd=report_order_detail&'.MYSID,
		)),



	//$base->getlang('Lap. Biaya Pemeriksaan') => '?mod=laboratory_biaya_pemeriksaan&'.MYSID,
	$base->getlang('Statistik Pesanan') => '?mod=laboratory_stat&cmd=lab_stat&'.MYSID,
	$base->getlang('Lap.Dokter Pengirim') => '?mod=lap_dokter_rujukan2&'.MYSID,
	$base->getlang('Lap.Pasien Perusahaan') => '?mod=rekap_perusahaan2&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
	//$base->getlang('Lap. Pasien per Group') => '?mod=laboratory_paket&'.MYSID,
	
	$base->getlang('Lap. Rekap Biaya lab per tanggal / day') => '?mod=laboratory_report&cmd=report_biaya_lab&'.MYSID,
	$base->getlang('Lap. Rekonsiliasi') => '?mod=laboratory_report&cmd=report_lab_rekonsiliasi&'.MYSID,
	
	$base->getLang('Laporan Respon Time Laboratorium')		=> '?mod=laboratory_report&cmd=respon_lab_report&' .MYSID,
	)),
	$base->getLang('Setup') => array('setup.png',array(
		$base->getLang('Parameter') => array('setup.png', array(
			$base->getLang('Setup Parameter') => '?mod=laboratory_parameter&' . MYSID,
			$base->getLang('Setup Group Parameter')=> '?mod=laboratory_paramgroup&' . MYSID,
		)),
		$base->getLang('Setup Group Deases')=> '?mod=laboratory_group_deases&' . MYSID,
		//$base->getLang('Tambah Test')=>'?mod=laboratory_newtest&'.MYSID,
		//$base->getLang('Daftar Tes') => '?mod=laboratory_listjob&' . MYSID,
		/*$base->getLang('Upload/Update') => array('setup.png', array(
			$base->getLang('Update Nilai Normal Sementara') => '?mod=upload_labnormal&cmd=upload_form_normal&'.MYSID,
			$base->getLang('Upload Tarif Lab') => '?mod=upload_labnormal&'.MYSID,
		)),*/
		$base->getLang('Upload Download') => array('setup.png',
			array(
				$base->getLang('Tindakan Laboratorium') => '?mod=laboratorium_updol_lab&cmd=updol_lab&' .MYSID,
				$base->getLang('Parent Child')			=> '?mod=laboratorium_updol_lab&cmd=updol_parent_child&' . MYSID,
				$base->getLang('Nilai Normal')			=> '?mod=laboratorium_updol_lab&cmd=updol_nilai_normal&' .MYSID,
				$base->getLang('Tarif Laboratorium')	=> '?mod=laboratorium_updol_lab&cmd=updol_tarif_lab&' .MYSID,
			)),
		//$base->getLang('List Consumables') => '?mod=upload_labnormal&cmd=list_consumable&'.MYSID,
		$base->getLang('Nilai Rujukan') => '?mod=laboratory_nilai_referensi&'.MYSID,
		$base->getlang('Template Hasil') => '?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID,
		$base->getlang('Simulasi Harga Lab') => '?mod=kalkulator_lab&cmd=list_depan&' . MYSID,

		$base->getLang('Rujukan') => array('setup.png', array(
			$base->getlang('Setup Parameter Rujukan') => '?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&is_lab=t&is_log=f&'.MYSID,
			$base->getlang('Setup Laboratory Rujukan') => '?mod=laboratory_set_rujukan&cmd=farmasi_data_pbf&lab=t&' . MYSID,
			$base->getlang('Setup Pemeriksaan Rujukan') => '?mod=laboratory_setup_rujukan&cmd=list_param_rujukan_lab&lab=t&' . MYSID,
		)),
		$base->getlang('Pengaturan Urutan Parameter Lab') => '?mod=laboratory&cmd=param_setting&' . MYSID,
	)),			
    );
	$mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);
	$tpl->assign(array(
    'SID' 	=> 	MYSID,
    ));
    $this->tpl =& $tpl;
  }/*}}}*/


 /** ------- Laboratorium param group Menu ------**/
  function sub_laboratorium_menu13082020($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');

    $menus = array(
	$base->getLang('Pesan Baru') => array('pesan_baru.png','?mod=laboratory_order&is_lab=t&is_inp=f&is_bebas=f&' . MYSID),
	$base->getLang('Isi Hasil') => array('isi_hasil.png','?mod=laboratory_list_order&' . MYSID),
	$base->getLang('Cari Hasil') => array('cari_hasil.png','?mod=laboratory_list_order_search&' . MYSID),
	//$base->getlang('Template Hasil') => array('reference.png','?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID),
	$base->getlang('Laporan') => array('laporan.png',array( //'?mod=lap_n&' . MYSID),
	'<p style="color: red;">'.$base->getlang('Lap.Pemeriksaan').' *</p>' => '?mod=laboratory_pemeriksaan&'.MYSID,
	//$base->getlang('Lap. Biaya Pemeriksaan') => '?mod=laboratory_biaya_pemeriksaan&'.MYSID,
	$base->getlang('Statistik Pesanan') => '?mod=laboratory_stat&cmd=lab_stat&'.MYSID,
	$base->getlang('Lap.Dokter Pengirim') => '?mod=lap_dokter_rujukan2&'.MYSID,
	$base->getlang('Lap.Pasien Perusahaan') => '?mod=rekap_perusahaan2&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
	$base->getlang('Lap. Pasien per Pemeriksaan') => '?mod=laboratory_pasien_perpemeriksaan&'.MYSID,
	//$base->getlang('Lap. Pasien per Group') => '?mod=laboratory_paket&'.MYSID,
	$base->getlang('Lap. Rekap Order Lab per Type Kunjungan') => '?mod=laboratory_report&cmd=report_order_lab&'.MYSID,
	$base->getlang('Lap. Rekap Biaya lab per tanggal / day') => '?mod=laboratory_report&cmd=report_biaya_lab&'.MYSID,
	$base->getlang('Lap. Pemeriksaan Rujukan') => '?mod=laboratory_report&cmd=report_lab_rujukan&'.MYSID,
	$base->getlang('Lap. Rekonsiliasi') => '?mod=laboratory_report&cmd=report_lab_rekonsiliasi&'.MYSID,
	$base->getlang('Lap. Order Per Group Diseases') => '?mod=laboratory_report&cmd=report_lab_per_groupdeses&'.MYSID,
	$base->getlang('Lap. Delete Order dan Parameter') => '?mod=laboratory_report&cmd=report_del_order&'.MYSID,
	$base->getlang('Lap. Order Laboratorium') => '?mod=laboratory_report&cmd=report_order_detail&'.MYSID,
	$base->getLang('Laporan Respon Time Laboratorium')		=> '?mod=laboratory_report&cmd=respon_lab_report&' .MYSID,
	)),
	$base->getLang('Setup') => array('setup.png',array(
	$base->getLang('Setup Parameter') => '?mod=laboratory_parameter&' . MYSID,
	$base->getLang('Setup Group Parameter')=> '?mod=laboratory_paramgroup&' . MYSID,
	$base->getLang('Setup Group Deases')=> '?mod=laboratory_group_deases&' . MYSID,
	//$base->getLang('Tambah Test')=>'?mod=laboratory_newtest&'.MYSID,
	//$base->getLang('Daftar Tes') => '?mod=laboratory_listjob&' . MYSID,
	$base->getLang('Update Nilai Normal Sementara') => '?mod=upload_labnormal&cmd=upload_form_normal&'.MYSID,
	$base->getLang('Upload Tarif Lab') => '?mod=upload_labnormal&'.MYSID,
	//$base->getLang('List Consumables') => '?mod=upload_labnormal&cmd=list_consumable&'.MYSID,
	$base->getLang('Nilai Rujukan') => '?mod=laboratory_nilai_referensi&'.MYSID,
	$base->getlang('Template Hasil') => '?mod=reff_laboratory&cmd=formula_list&tipe=lab&' . MYSID,
	$base->getlang('Simulasi Harga Lab') => '?mod=kalkulator_lab&cmd=list_depan&' . MYSID,
	$base->getlang('Setup Parameter Rujukan') => '?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&is_lab=t&is_log=f&'.MYSID,
	$base->getlang('Setup Laboratory Rujukan') => '?mod=laboratory_set_rujukan&cmd=farmasi_data_pbf&lab=t&' . MYSID,
	$base->getlang('Setup Pemeriksaan Rujukan') => '?mod=laboratory_setup_rujukan&cmd=list_param_rujukan_lab&lab=t&' . MYSID,
	$base->getlang('Pengaturan Urutan Parameter Lab') => '?mod=laboratory&cmd=param_setting&' . MYSID,
	)),			
    );
	$mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);
	$tpl->assign(array(
    'SID' 	=> 	MYSID,
    ));
    $this->tpl =& $tpl;
  }/*}}}*/

function sub_lap_jml_pasien($base)/*{{{*/
{
	$tpl=$base->_get_tpl('lap_jml_pasien.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
    
    	$d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    	if (!$d) $d=date("d");
    	if ($m) $y=$this->get_var('y');
    	if (!$m) $m=date("m");
    	if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    	if (!$y) $y=date("Y");
    	if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
	$hariini = date("Y-m-d H:i:s");
    	$tstamp = mktime(date('G'),0,0,$m,$d,$y);
    	$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);


	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    	$tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

    	$tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    	$tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    	$tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
	
    	$tpl->Assign(array(
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
	));

	
	
	if($this->get_var('cmd')=="act"){
      
	  	// =============================== BEGIN LAPORAN JUMLAH PASIEN ================================ //
	  
		$sql="SELECT B.regpid,G.lpid,G.lpname,C.name_real,B.pid,B.current_dept_nr,G.lpname,B.is_inpatient,C.name_real,
       			AGE(C.date_birth) AS um, C.date_birth,C.sex,C.addr_str
			FROM lab_order_chem A
     			INNER JOIN regpatient B ON A.regpid=B.regpid
     			INNER JOIN person C ON B.pid=C.pid
     			INNER JOIN lab_order_chem D ON B.regpid=D.regpid
     			INNER JOIN lab_order_chem_detail E ON D.locid=E.locid
     			INNER JOIN lab_test_param F ON E.ltpid=F.ltpid
     			INNER JOIN lab_param G ON F.lpid=G.lpid
			WHERE date(D.order_date)>= '$tgl_key%'
      			AND date(D.order_date)<='$tgl_key2%'
      			GROUP BY
      			B.regpid,C.name_real,C.date_birth,C.addr_str,C.sex,
      			B.pid,B.is_inpatient,B.current_dept_nr,G.lpname,G.lpid
			ORDER BY B.pid
		";
			
			//echo($sql);
	  	foreach($this->P as $k => $v){
      			$add_link .= "&".$k."=".$v;
      		}
      		$link = "&mod=rekap_rain&cmd=act".$add_link;
      		global $QUERY_STRING;
      		$QUERY_STRING = $link; 

      		$p = new TeraNavbar($base);
      		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
      		$rs = $p->Execute($sql,'50','50');
      		$l = "";
      		$links = $p->getlinks("all", "on");
      		for ($y = 0; $y < count($links); $y++){
        		$l .= $links[$y] . "&nbsp;&nbsp;";
      		}
      		$tpl->assign('PREVNEXT',$l);
      		//$i=0;
		
		if($rs->EOF){
			$tpl->assign(array(
				'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>',
			));	
		}
		
		$no=@intval($this->get_var('row') * 50);
		while(!$rs->EOF){
			//$no++;
			$regpid=$rs->fields['regpid'];
			$nama=$rs->fields['name_real'];
			$sex=$rs->fields['sex'];
			$pid=$rs->fields['pid'];
			$is_inpatient=$rs->fields['is_inpatient'];
			$current_dept=$rs->fields['current_dept_nr'];
			//$locid=$rs->fields['locid'];
			$lpid=$rs->fields['lpid'];
			$periksa=$rs->fields['lpname'];
				
			if($sex=='f')
				$sex2='P';
			else
				$sex2='L';
				
			$alm=$rs->fields['addr_str'];
			//$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4));
			$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4));
                	$umr_2 = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hari",$rs->fields['um'])));    
			
			if($pid==0)
				$otc='V';
			else{
				$otc='';
				if($is_inpatient=='f'){
					$op='V';
					if($current_dept==27)
						$mcu='V';
					elseif($current_dept==18)
						$igd='V';
					else{
						$igd='';
						$mcu='';
					}	
				}
				else						
					$ip='V';						
				}
				// ========================== BEGIN TEMPORARY NIYE.....!
				if($temp_3!=$lpid){
					$temp_3=$lpid;
					$b='V';	
					$l='';
				}
				else{
					$l='V';
					$b='';
				}	
				// ========================== END TEMPORARY NIYE.......!									
				$tpl->assignDynamic('row',array(
						'no'=>$no,
						'norm'=>$pid,
						'nama'=>$nama,
						'umr'=>$umr_2,
						'jk'=>$sex2,
						'alm'=>(empty($alm))?'-':$alm,
						'b'=>(empty($b))?'-':$b,
						'l'=>(empty($l))?'-':$l,
						'periksa'=>$periksa,
						'op'=>(empty($op))?'-':$op,
						'ip'=>(empty($ip))?'-':$ip,
						'otc'=>(empty($otc))?'-':$otc,
						'igd'=>(empty($igd))?'-':$igd,
						'mcu'=>(empty($mcu))?'-':$mcu,					
				));					
				$tpl->parseConcatDynamic('row');										
				$no+=1;
				//$rp->MoveNext();
				//}				
				$rs->MoveNext();
			}
	  
	  
	  
	// ============================== END LAPORAN JUMLAH PASIEN =================================== //		 		  
	}
	else{
		$tpl->assign('row','<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>');
		$tpl->assign('PREVNEXT','');
	}
	
	$tpl->assign(array(
		'No'=>$base->getlang('No'),
		'No.RM'=>$base->getlang('No. RM'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Umur'=>$base->getlang('Umur'),
		'Jenis kelamin'=>$base->getLang('jenis kelamin'),
		'Kunjungan'=>$base->getlang('Kunjungan'),
		'B'=>$base->getlang('B'),
		'L'=>$base->getlang('L'),
		'Pemeriksaan'=>$base->getlang('Pemeriksaan'),
		'Keterangan'=>$base->getlang('Keterangan'),
		'OP'=>$base->getlang('OP'),
		'IP'=>$base->getlang('IP'),
		'IGD'=>$base->getlang('IGD'),
		'OTC'=>$base->getlang('OTC'),
		'MCU'=>$base->getlang('MCU'),
		'Tampil'=>$base->getlang('Tampil'),
		'Periode'=>$base->getlang('Periode'),
		'LAPORAN_JUMLAH_PASIEN_LABORATORIUM'=>$base->getlang('LAPORAN JUMLAH PASIEN LABORATORIUM'),
		's/d'=>$base->getlang('s/d'),
		'Alamat'=>$base->getlang('Alamat'),
		'Kelurahan'=>$base->getlang('Kelurahan'),
		'Tutup'=>$base->getlang('Tutup'),
		
	));			
	$this->tpl = $tpl;
}/*}}}*/

function sub_laboratorium_menu_setup_2($base)/*{{{*/
{
	$tpl=$base->_get_tpl('top_menu_sub_lab.html');
	$tpl->defineDynamicBlock('lst');
	
	$tpl->Assign(array(
		'SUBMODULENAME'=>$base->getlang('Laporan')));
	$menus=array(
		//$base->getlang('Lap.Pemeriksaan') => '?mod=laboratory_pemeriksaan&'.MYSID.'" onclick="popFullScreen(this.href);return false;',
		$base->getlang('Lap.Pemeriksaan') => '?mod=laboratory_pemeriksaan&'.MYSID,
		$base->getlang('Lap.Rujukan') => '?mod=laboratory_rujukan&'.MYSID.'" onclick="popFullScreen(this.href);return false;', // TEST
		$base->getlang('Statistik Pesanan') => '?mod=laboratory_stat&cmd=lab_stat&'.MYSID,
		$base->getlang('Lap.Dokter Pengirim') => '?mod=lap_dokter_rujukan&'.MYSID,
		//$base->getlang('Lap.Jml Pasien') => '?mod=lap_jml_pasien&'.MYSID.'" onclick="popFullScreen(this.href);return false;',
		$base->getlang('Lap.Pasien Perusahaan') => '?mod=rekap_perusahaan&'.MYSID.'" onClick="popFullScreen(this.href);return false;',
		$base->getlang('Lap. Pasien per Pemeriksaan') => '?mod=laboratory_pasien_perpemeriksaan&'.MYSID,
		$base->getlang('Lap. Pasien per Group') => '?mod=laboratory_paket&'.MYSID,
		);
		
		while(list($k,$v)=each($menus))
		{
			$tpl->assignDynamic('lst',array(
				'AHREF'	=> $v,
				'TITLE' => $k,
				));
				
			$tpl->parseConcatDynamic('lst');
		}

		$this->tpl=& $tpl;
		
}/*}}}*/

function sub_laboratorium_biaya_pemeriksaan($base)/*{{{*/
{
	$exc=$this->get_var('exc');
	if($exc=='t') {
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laboratorium_biaya_pemeriksaan.'.xls);
	}
	$tpl=$base->_get_tpl('laboratory_biaya_pemeriksaan.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
		
	$d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
	$hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);


	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

    $tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		if($exc=='t') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
		}
		
    $tpl->Assign(array(
		'AWAL'		=> $tgls,
		'AKHIR'		=> $tgls2,
		'TAMPIL'	=> $tampil,
		'EXCEL'		=> $excel,
	));

	if($this->get_var('cmd')=="act")
    {
		$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
              FROM laboratory_order_chem_detail A
                INNER JOIN (SELECT a.lpname, a.lpid as lpid2 
                            FROM laboratory_param a) C
                    ON A.lpid=C.lpid2 
                INNER JOIN laboratory_order_chem D 
                    ON A.locid=D.locid 
              WHERE  date(D.order_date)>= '$tgl_key%'
                AND date(D.order_date)<='$tgl_key2%' 
                --and D.is_valid='t'
                AND A.is_billed='t'
                AND A.lpid_parent IS NULL 
              GROUP BY A.lpid,C.lpname";
							
		$sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, count(a.lodid) AS jml,
									SUM(e.amount+e.potongan) as amount
				--SUM(CASE WHEN e.ifirm_id = 0 THEN e.amount ELSE e.amount+e.potongan+e.discount END) as amount
						FROM laboratory_order_chem_detail a
							LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid
							, laboratory_order_chem b, 
								 laboratory_param c, lab_paramgroup d
						WHERE date(b.order_date) >= '$tgl_key%' AND date(b.order_date)<='$tgl_key2%' 
									AND a.is_billed='t' AND a.lpid_parent IS NULL AND a.locid = b.locid 
									AND a.lpid = c.lpid AND c.lpgid = d.lpgid 
						GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
						ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";
		#echo '<pre>'.$sql.'</pre>';
		
		if(!$exc) {
				foreach($this->P as $k => $v)
      	{
      		$add_link .= "&".$k."=".$v;
      	}
      	$link = "&mod=rekap_rain&cmd=act".$add_link;
      	global $QUERY_STRING;
      	$QUERY_STRING = $link; 

      	$p = new TeraNavbar($base);
      	      
	  		$rs = $p->Execute($sql,'50','50');
      	$l = "";
      	$links = $p->getlinks("all", "on");
      	for ($y = 0; $y < count($links); $y++)
      	{
        	$l .= $links[$y] . "&nbsp;&nbsp;";
      	}
      	$tpl->assign('PREVNEXT',$l);
		} else {
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}
    $i=@intval($this->get_var('row') * 50);
	
		if($rs->EOF)
		{
			$tpl->assign(array(
				'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>',
				'PREVNEXT'  => $base->getlang(''),
				));	
	
		}
		
		$lpgid = "";
		$subTotal = 0;
		while(!$rs->EOF)
		{
			if($lpgid!=$rs->fields['lpgid']) {
				$tpl->assignDynamic('row',array(
						'class'				=>	'',
						'vjenis'			=>	'<b>'.$rs->fields['lpgrname'].'</b>',
						'vsederhana'	=>	'',
						'vsedang'			=>	'',
						'vcanggih'		=>	'',
						'vtotal'			=>	'',
					));
				
				$tpl->parseConcatDynamic('row');
				$lpgid=$rs->fields['lpgid'];
			}
			
			$jenis=$rs->fields['lpname'];
			$jml=$rs->fields['amount'];
		
			$tpl->assignDynamic('row',array(
				'class'				=>	'',
				'vjenis'			=>	'&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
				'vsederhana'	=>	'',
				'vsedang'			=>	'',
				'vcanggih'		=>	'',
				'vtotal'			=>	$exc=='t' ? trim($jml) : $this->format_money($base, $jml),
				));
			
			$tpl->parseConcatDynamic('row');
		
			$total+=$jml;	
			$subTotal+=$jml;
			$rs->MoveNext();
			
			if($lpgid!=$rs->fields['lpgid']) {
				$tpl->assignDynamic('row',array(
						'class'				=>	' class="subtotal"',
						'vjenis'			=>	'<b>Sub Total</b>',
						'vsederhana'	=>	'',
						'vsedang'			=>	'',
						'vcanggih'		=>	'',
						'vtotal'			=>	'<b>'.($exc=='t' ? trim($subTotal) : $this->format_money($base, $subTotal)).'</b>',
					));
				
				$subTotal = 0;
				$tpl->parseConcatDynamic('row');
			}
		}
	}
	else
	{
		$tpl->assign('row','<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>');
		$tpl->assign('PREVNEXT','');	
	}
	
	$tpl->assign(array(
		'LAPORAN_PEMERIKSAAN_LABORATORIUM'=>$base->getlang('LAPORAN BIAYA PEMERIKSAAN LABORATORIUM'),
		'Jenis_Pemeriksaan'=>$base->getlang('Jenis Pemeriksaan'),
		'Periode'=>$base->getlang('Periode'),
		'Tampil'=>$base->getlang('Tampil'),
		'Sederhana'=>$base->getlang('Sederhana'),
		'Sedang'=>$base->getlang('Sedang'),
		'Total'=>$base->getlang('Total'),
		'Tutup'=>$base->getlang('Tutup'),
		's/d'=>$base->getlang('s/d'),
		'Canggih'=>$base->getlang('Canggih'),
		'total_sederhana'=>$base->getlang(''),
		'total_sedang'=>$base->getlang(''),
		'total_canggih'=>$base->getlang(''),
		'Jumlah'		=> $base->getlang('Jumlah'),
		'Tes'			=> $base->getlang('Tes'),
		'total_all'=> $exc=='t' ? $total : $this->format_money($base, $total),
		
		));

	


	$this->tpl=$tpl;
}/*}}}*/

	function sub_detail_pemeriksaan ($base) /*{{{*/
  	{
  		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  	 	$tpl  = $base->_get_tpl('detail_pemeriksaan_laboratorium.html');

  	 	$tpl->defineDynamicBlock('row');
  	 	$lpgid = $this->get_var('lpgid');
  	 	$lpid = $this->get_var('lpid');
  	 	$tgl1 = $this->get_var('tgl1');
  	 	$tgl2 = $this->get_var('tgl2');
  	 	$is_inp = $this->get_var('is_inp');
		$ifirm_id = $this->get_var('ifirm_id');

  	 	$addSQL = "";

  	 	// $sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
					// 	COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					// FROM laboratory_order_chem_detail a
					// LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					// WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
					// 	AND f.regpid = b.regpid
					// 	--AND a.is_billed='t' AND a.lpid_parent IS NULL
					// GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					// ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

  	 	if ($lpgid)
  	 		$addSQL .= " AND z.lpgid = ".$lpgid;
  	 	else
  	 		$addSQL .= " AND a.lpid = ".$lpid;

  	 	if ($is_inp)
  	 		$addSQL .= " AND b.is_inpatient = '$is_inp'";

		if ($ifirm_id >= 1)
        	#$addSQL .= " AND b.ifirm_id = ".$ifirm_id;
		$addSQL .= " AND e.ifirm_id = ".$ifirm_id;
        elseif ($ifirm_id == -1)
        	#$addSQL .= " AND COALESCE(b.ifirm_id, 0) = 0";
		$addSQL .= " AND COALESCE(e.ifirm_id, 0) = 0";

  	 	$sql = "SELECT a.*, (CASE WHEN d.pid = 0 THEN b.nama_bebas ELSE d.name_real END) AS nama_pasien, x.lpname AS jenis_periksa
  	 			FROM laboratory_order_chem_detail a
  	 			JOIN laboratory_order_chem c ON a.locid = c.locid
  	 			JOIN regpatient b ON c.regpid = b.regpid
  	 		 	INNER JOIN person d ON b.pid = d.pid
  	 		 	INNER JOIN laboratory_param x ON a.lpid = x.lpid
  	 		 	INNER JOIN lab_paramgroup z ON z.lpgid = x.lpgid
				LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid
  	 		 	WHERE 1 = 1
  	 		 		--a.lpid = '".$lpid."'
  	 		 		--AND a.is_billed='t' AND a.lpid_parent IS NULL
  	 		 		--AND a.is_result IS TRUE
            AND a.is_billed = 't' $addSQL
  	 		 		AND DATE(c.order_date) BETWEEN '$tgl1' AND '$tgl2'";
  	 	$rs = $base->dbQuery($sql);

  	 	$tpl->assign('JENIS_PEMERIKSAAN', $rs->fields['jenis_periksa']);

  	 	if ($rs->EOF)
  	 		$tpl->assign('row', '');
  	 	else {
	  	 	$no = 1;
	  	 	while (!$rs->EOF) {
	  	 		$tpl->assignDynamic('row', array(
	  	 			'VNO' 			=> $no++,
	  	 			'VNAMA'			=> $rs->fields['nama_pasien'],
	  	 			'VROMID'		=> $rs->fields['romid'],
	  	 			'IMG_DETAIL'	=> "<img src=\"images/icon/data_medis.gif\" alt=\"".$base->getLang('Lihat Hasil Laboratorium')."\" border=\"0\" align=\"absmiddle\">",
	  	 			'VLOCID'		=> $rs->fields['locid'],
	  	 		));

	  	 		$tpl->parseConcatDynamic('row');
	  	 		$rs->MoveNext();
	  	 	}
  	 	}

  	 	$this->tpl = $tpl;
  	} /*}}}*/

  	function sub_laboratorium_pemeriksaan_new($base)
  	{
//  	if($this->S['userdata']->pid==1) $base->db->debug = true;

  		$tpl = $base->_get_tpl('laboratory_pemeriksaan_new.html');
		$exc = $this->get_var('exc');
		
		//ke yg baru
	    
		if ($exc == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratory_pemeriksaan_new.'.xls);

			// CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
		}



		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		// echo $this->get_var('d2')." - ".$this->get_var('m2')." - ".$this->get_var('y2')."deui";
		$d2 = date('t',strtotime('01-'.$this->get_var('m2',date('m'))."-".$this->get_var('y2',date('Y'))));//$this->get_var('d2');
		if($d2) $m2 = $this->get_var('m2',date('m'));
		// if(!$d2) $d2 = date("d");
		if($m2) $y2 = $this->get_var('y2',date('Y'));
		// if(!$m2) $m2 = date("m");
		if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
		// if(!$y2) $y2 = date("Y");
		// if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

		$d = 1;//$this->get_var('d');
		$m = $m2;
		$y = $y2;
		$tgl_reg = $y.'-'.$m.'-'.$d;
		// if ($d) $m = $this->get_var('m');
	 //    if (!$d) $d = date("d");
	 //    if ($m) $y = $this->get_var('y');
	 //    if (!$m) $m = date("m");
	 //    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
	 //    if (!$y) $y = date("Y");
	 //    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

		$hariini = date("Y-m-d H:i:s");
	    $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
	    $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
		$tgl_key = date('Y-m-d', $tstamp);
		$tgl_key2 = date('Y-m-d', $tstamp2);
		$type_report = $this->get_var('type_report','daily');
		if($type_report == 'monthly'){
			$tgl_key = '01-01-'.$y2;
			$tgl_key2 = '31-12-'.$y2;
		}

		// echo $tgl_reg2."test - ".$tgl_key."";

		$rs_type_report = $base->dbQuery("SELECT 'Daily' as ket, 'daily' as id UNION ALL
											SELECT 'Weekly' as ket, 'weekly' as id UNION ALL
											SELECT 'Monthly' as ket, 'monthly' as id");
		$cb_type_report = $rs_type_report->getMenu2('type_report', $type_report, true, false, 0, 'class="textbox" id="type_report"');

		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
	    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	    $tgls2 .= "<select style='display:none;' name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
	    $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
	    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

		if ($exc == 't') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="Simpan Ke Excel" onclick="saveToExcel(this.form);" />';
		}

	    $ifirm_id = $this->get_var('ifirm_id');
		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
				SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

	    $lpid = $this->get_var('lpid');
		$sqlp = "SELECT a.lpname, a.lpid, b.lpgrname
				FROM laboratory_param a,lab_paramgroup b
				WHERE a.lpgid = b.lpgid AND a.is_active = 't' AND a.is_test = 't'
				ORDER BY b.lpgrname, a.lpname";
		$rsp = $base->dbQuery($sqlp);

		//erik
	    $tpl->Assign(array(
			'mod'	 => $this->get_var('mod'),
			'AWAL'	 => $tgls,
			'AKHIR'	 => $tgls2,
			'TAMPIL' => $tampil,
			'depan'	=> ($exc == 't') ? '' : '<!--',
			'belakang'	=> ($exc == 't') ? '' : '-->',
			'EXCEL'	 => $excel,
			'CBFIRM' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
			'CBPARAM'	=> $rsp->getMenu3('lpid', $lpid, true, false, 0, 'class="textbox" id="lpid"'),
			'tglkey'=> date('d M Y',strtotime($tgl_key)),
			'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
			'CB_TYPE_REPORT'	=> $cb_type_report,
			'TH'		=> '',
		));

		
		if ($this->get_var('cmd') == "act") {
			/*$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
	              FROM laboratory_order_chem_detail A
	                INNER JOIN (SELECT a.lpname, a.lpid as lpid2 
	                            FROM laboratory_param a) C
	                    ON A.lpid=C.lpid2 
	                INNER JOIN laboratory_order_chem D 
	                    ON A.locid=D.locid 
	              WHERE  date(D.order_date)>= '$tgl_key%'
	                AND date(D.order_date)<='$tgl_key2%' 
	                --and D.is_valid='t'
	                AND A.is_billed='t'
	                AND A.lpid_parent IS NULL 
	              GROUP BY A.lpid,C.lpname";*/

			$addSQL = "";
	        if ($ifirm_id >= 1)
	        	#$addSQL .= " AND f.ifirm_id = ".$ifirm_id;
				$addSQL .= " AND e.ifirm_id = ".$ifirm_id;
	        elseif ($ifirm_id == -1)
	        	#$addSQL .= " AND COALESCE(f.ifirm_id, 0) = 0";
				$addSQL .= " AND COALESCE(e.ifirm_id, 0) = 0";

		if ($lpid)
	        	$addSQL .= " AND a.lpid = ".$lpid;

	    $th = '';
	    
	    if($type_report == 'daily'){
	    	$sql_temp = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, DATE_PART('day',b.order_date) as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
						AND b.konfirm_id IS NOT NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname, DATE_PART('day',b.order_date)
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

			for($x=1;$x<=$d2;$x++){
				$th .= '<th>'.$x.'</th>';
			}
	    }elseif($type_report == 'weekly'){
	    	if($d2 > 28) {
	    		$addUnion = "	UNION ALL
					(SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, 5 as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '29-{$m2}-{$y2}%' AND DATE(b.order_date) <= '{$d2}-{$m2}-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
						AND b.konfirm_id IS NOT NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))";
			}
	    	$sql_temp = "SELECT aa.* FROM (
	    			(SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, 1 as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '01-{$m2}-{$y2}%' AND DATE(b.order_date) <= '07-{$m2}-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						$addSQL
						AND b.konfirm_id IS NOT NULL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
						UNION ALL
					(SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, 2 as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '08-{$m2}-{$y2}%' AND DATE(b.order_date) <= '14-{$m2}-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						$addSQL
						AND b.konfirm_id IS NOT NULL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
						UNION ALL
					(SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, 3 as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '15-{$m2}-{$y2}%' AND DATE(b.order_date) <= '21-{$m2}-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						AND b.konfirm_id IS NOT NULL
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
						UNION ALL
					(SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, 4 as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '22-{$m2}-{$y2}%' AND DATE(b.order_date) <= '28-{$m2}-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						AND b.konfirm_id IS NOT NULL
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
					{$addUnion}
					) aa";
			for($x=1;$x<=5;$x++){
				if($d2 < 29 && $x == 5) continue;
				$th .= '<th>Week - '.$x.'</th>';
			}
	    }elseif($type_report == 'monthly'){
	    	$sql_temp = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
						, DATE_PART('month',b.order_date) as wkt
						, f.current_dept_nr
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '01-01-{$y2}%' AND DATE(b.order_date) <= '31-12-{$y2}%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						AND b.konfirm_id IS NOT NULL
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname,DATE_PART('month',b.order_date)
					, f.current_dept_nr
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";
			for($x=1;$x<=12;$x++){
				$th .= '<th>'.date('M',strtotime('01-'.$x.'-'.$y2)).' - '.$y2.'</th>';
			}
	    }

	    $tpl->assign('TH',$th);

	    $rs_temp = $base->dbQuery($sql_temp);
		while (!$rs_temp->EOF) {
			$data_temp[$rs_temp->fields['lpid']][$rs_temp->fields['wkt']] += $rs_temp->fields['rajal'] + $rs_temp->fields['ranap'];

			//B: Buat tabel yg atas, dipisan per tipe pasien
			if($rs_temp->fields['current_dept_nr'] == 18) //Emergency / IGD
			{
				$data_temp_tp['EMER'][$rs_temp->fields['wkt']] += $rs_temp->fields['rajal'];
			}
			elseif($rs_temp->fields['current_dept_nr'] == 15) //Langsung
			{
				$data_temp_tp['LANG'][$rs_temp->fields['wkt']] += $rs_temp->fields['rajal'];
			}else
			{
				$data_temp_tp['POLI'][$rs_temp->fields['wkt']] += $rs_temp->fields['rajal'];
			}

			$data_temp_tp['INP'][$rs_temp->fields['wkt']] += $rs_temp->fields['ranap'];
			//E: Buat tabel yg atas, dipisan per tipe pasien
			
			$rs_temp->moveNext();
		}

		$td_tp_poli = $td_tp_emer = $td_tp_lang = $td_tp_inp = $td_per_tglna = '';
		$tot_td_tp_poli = $tot_td_tp_emer = $tot_td_tp_lang = $tot_td_tp_inp = $tot_all_na = 0;

		if($type_report == 'daily'){
			for($x=1;$x<=$d2;$x++){
				$td_tp_poli .= '<td align="center">'.intval($data_temp_tp['POLI'][$x]).'</td>';
				$td_tp_emer .= '<td align="center">'.intval($data_temp_tp['EMER'][$x]).'</td>';
				$td_tp_lang .= '<td align="center">'.intval($data_temp_tp['LANG'][$x]).'</td>';
				$td_tp_inp 	.= '<td align="center">'.intval($data_temp_tp['INP'][$x]).'</td>';

				$tot_td_tp_poli += intval($data_temp_tp['POLI'][$x]);
				$tot_td_tp_emer += intval($data_temp_tp['EMER'][$x]);
				$tot_td_tp_lang += intval($data_temp_tp['LANG'][$x]);
				$tot_td_tp_inp 	+= intval($data_temp_tp['INP'][$x]);
				$jum_per_tglna[$x] = intval($data_temp_tp['POLI'][$x]) + intval($data_temp_tp['EMER'][$x]) + intval($data_temp_tp['LANG'][$x]) + intval($data_temp_tp['INP'][$x]);
				$td_per_tglna .= '<td align="center"><b>'.intval($jum_per_tglna[$x]).'</b></td>';
				$tot_all_na += intval($jum_per_tglna[$x]);
			}
		}elseif($type_report == 'weekly'){
			for($x=1;$x<=5;$x++){
				if($d2 < 29 && $x == 5) continue;
				$td_tp_poli .= '<td align="center">'.intval($data_temp_tp['POLI'][$x]).'</td>';
				$td_tp_emer .= '<td align="center">'.intval($data_temp_tp['EMER'][$x]).'</td>';
				$td_tp_lang .= '<td align="center">'.intval($data_temp_tp['LANG'][$x]).'</td>';
				$td_tp_inp 	.= '<td align="center">'.intval($data_temp_tp['INP'][$x]).'</td>';

				$tot_td_tp_poli += intval($data_temp_tp['POLI'][$x]);
				$tot_td_tp_emer += intval($data_temp_tp['EMER'][$x]);
				$tot_td_tp_lang += intval($data_temp_tp['LANG'][$x]);
				$tot_td_tp_inp 	+= intval($data_temp_tp['INP'][$x]);
				$jum_per_tglna[$x] = intval($data_temp_tp['POLI'][$x]) + intval($data_temp_tp['EMER'][$x]) + intval($data_temp_tp['LANG'][$x]) + intval($data_temp_tp['INP'][$x]);
				$td_per_tglna .= '<td align="center"><b>'.intval($jum_per_tglna[$x]).'</b></td>';
				$tot_all_na += intval($jum_per_tglna[$x]);
			}
		}elseif($type_report == 'monthly'){
			for($x=1;$x<=12;$x++){
				$td_tp_poli .= '<td align="center">'.intval($data_temp_tp['POLI'][$x]).'</td>';
				$td_tp_emer .= '<td align="center">'.intval($data_temp_tp['EMER'][$x]).'</td>';
				$td_tp_lang .= '<td align="center">'.intval($data_temp_tp['LANG'][$x]).'</td>';
				$td_tp_inp 	.= '<td align="center">'.intval($data_temp_tp['INP'][$x]).'</td>';

				$tot_td_tp_poli += intval($data_temp_tp['POLI'][$x]);
				$tot_td_tp_emer += intval($data_temp_tp['EMER'][$x]);
				$tot_td_tp_lang += intval($data_temp_tp['LANG'][$x]);
				$tot_td_tp_inp 	+= intval($data_temp_tp['INP'][$x]);
				$jum_per_tglna[$x] = intval($data_temp_tp['POLI'][$x]) + intval($data_temp_tp['EMER'][$x]) + intval($data_temp_tp['LANG'][$x]) + intval($data_temp_tp['INP'][$x]);
				$td_per_tglna .= '<td align="center"><b>'.intval($jum_per_tglna[$x]).'</b></td>';
				$tot_all_na += intval($jum_per_tglna[$x]);
			}
		}

		$td_tp_poli .= '<td colspan="3" align="center">'.intval($tot_td_tp_poli).'</td>';
		$td_tp_emer .= '<td colspan="3" align="center">'.intval($tot_td_tp_emer).'</td>';
		$td_tp_lang .= '<td colspan="3" align="center">'.intval($tot_td_tp_lang).'</td>';
		$td_tp_inp 	.= '<td colspan="3" align="center">'.intval($tot_td_tp_inp).'</td>';
		$td_per_tglna 	.= '<td colspan="3" align="center"><b>'.intval($tot_all_na).'</b></td>';


			$sql_ = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
						AND b.konfirm_id IS NOT NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

			$sql = "SELECT aa.* FROM (
					(SELECT 1 as idna, d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						AND b.konfirm_id IS NOT NULL
						$addSQL
						AND a.lpid NOT IN (222762,222782)
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
						UNION ALL
					(SELECT 2 as idna, d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						--AND a.is_result IS TRUE
            AND a.is_billed = 't'
						AND b.konfirm_id IS NOT NULL
						$addSQL
						AND a.lpid IN (222762,222782)
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname))
					) aa ORDER BY aa.idna";

			$sqls = "SELECT SUM(aa.jml) AS jml, SUM(aa.rajal) AS rajal, SUM(aa.ranap) AS ranap, SUM(aa.amount) AS amount
					FROM ($sql) aa";
			$rss = $base->dbQuery($sqls);

			$totall_rj += $rss->fields['rajal'];
			$totall_ri += $rss->fields['ranap'];
			$totall += $rss->fields['jml'];
			$totall_all_uang += $rss->fields['amount'];

			/*if (!$exc) {
				foreach ($this->P as $k => $v)
		      		$add_link .= "&".$k."=".$v;

		      	$link = "&mod=rekap_rain&cmd=act".$add_link;
		      	global $QUERY_STRING;
		      	$QUERY_STRING = $link;

		      	$p = new TeraNavbar($base);
			  	$rs = $p->Execute($sql, '50', '50');
		      	$l = "";
		      	$links = $p->getlinks("all", "on");

		      	for ($y = 0; $y < count($links); $y++)
		        	$l .= $links[$y] . "&nbsp;&nbsp;";

		      	$tpl->assign('PREVNEXT', $l);
			} else { */
				$rs = $base->dbQuery($sql);
				$tpl->assign('PREVNEXT', '');
			//}

	      	$i = @intval($this->get_var('row') * 50);

			if ($rs->EOF) {
				$tpl->assign(array(
					'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>',
					'PREVNEXT'  => $base->getlang(''),
				));
			}

			$lpgid = "";
			$lpgrname = "";
			$pa_udah = 0;
			$subTotal = 0;
			while (!$rs->EOF) {
				$td = '';
				$td_group = '';
				//Buat yg Param Biasa
				if($type_report == 'daily'){
					for($x=1;$x<=$d2;$x++){
						$td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
						$sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
					}
				}elseif($type_report == 'weekly'){
					for($x=1;$x<=5;$x++){
						if($d2 < 29 && $x == 5) continue;
						$td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
						$sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
					}
				}elseif($type_report == 'monthly'){
					for($x=1;$x<=12;$x++){
						$td .= '<td align="center">'.intval($data_temp[$rs->fields['lpid']][$x]).'</td>';
						$sub_tot_td[$rs->fields['lpgid']][$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
						$total_all_td[$x] += intval($data_temp[$rs->fields['lpid']][$x]);
					}
				}

				//Buat yg Group
				if($type_report == 'daily'){
					for($x=1;$x<=$d2;$x++){
						$td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
					}
				}elseif($type_report == 'weekly'){
					for($x=1;$x<=5;$x++){
						if($d2 < 29 && $x == 5) continue;
						$td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
					}
				}elseif($type_report == 'monthly'){
					for($x=1;$x<=12;$x++){
						$td_group .= '<td align="center"><b>'.$sub_tot_td[$rs->fields['lpgid']][$x].'</b></td>';
					}
				}

				$ifirm_id_s = $ifirm_id ? $ifirm_id : '';

				if ($lpgid != $rs->fields['lpgid']) {
					// $tpl->assignDynamic('row', array(
					// 	'class'			=> '',
					// 	'vjenis'		=> '<b>'.$rs->fields['lpgrname'].'</b>',
					// 	'vsederhana'	=> '',
					// 	'vsedang'		=> '',
					// 	'vcanggih'		=> '',
					// 	'VRAJAL'		=> '',
					// 	'VRANAP'		=> '',
					// 	'vtotal'		=> '',
					// 	'vtotal_uang'	=> '',
					// 	'TD'			=> '',
					// ));

					// $tpl->parseConcatDynamic('row');
					$lpgid = $rs->fields['lpgid'];
					$lpgrname = $rs->fields['lpgrname'];
				}

				$jenis = $rs->fields['lpname'];
				$jml = $rs->fields['jml'];
				$jml_rj = $rs->fields['rajal'];
				$jml_ri = $rs->fields['ranap'];
				$jml_uang = $rs->fields['amount'];
				if(($rs->fields['lpid'] == 222762 || $rs->fields['lpid'] == 222782)){
					$tpl->assignDynamic('row', array(
						'class'			=> '',
						'vjenis'		=> '',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'VRAJAL'		=> '',
						'VRANAP'		=> '',
						'vtotal'		=> '',
						'vtotal_uang'	=> '',
						'vlpgid'		=> '',
						'vlpid'			=> '',
						'vtgl1'			=> '',
						'vtgl2'			=> '',
						'Vifirm_id'		=> '',
						'TD'			=> '',
						'THNA'			=> '</table><table width="100%" class="typ1 strp"><thead><tr><th width="169" height="18" nowrap="nowrap">{Jenis_Pemeriksaan}</th>'.$th.'<th width="129">{RAJAL}</th><th width="129">{RANAP}</th><th width="129">{Total}</th><tr>
                <th colspan="35">SERVICES (No. of Cases) :</th></thead><tbody>',
					));
					$tpl->parseConcatDynamic('row');

					$tpl->assignDynamic('row', array(
						'class'			=> '',
						'vjenis'		=> '&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'VRAJAL'		=> $jml_rj,
						'VRANAP'		=> $jml_ri,
						'vtotal'		=> $jml,
						'vtotal_uang'	=> $exc == 't' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
						'vlpgid'		=> '',
						'vlpid'			=> $rs->fields['lpid'],
						'vtgl1'			=> $tgl_key,
						'vtgl2'			=> $tgl_key2,
						'Vifirm_id'		=> $ifirm_id_s,
						'TD'			=> $td,
						'THNA'			=> '',
					));
					$tpl->parseConcatDynamic('row');

					$pa_udah = 1;
				}
				$total_rj += $jml_rj;
				$total_ri += $jml_ri;
				$total += $jml;
				$total_all_uang += $jml_uang;

				$subTotal_rj += $jml_rj;
				$subTotal_ri += $jml_ri;
				$subTotal += $jml;
	            $sub_jml_uang += $jml_uang;

				
				$rs->MoveNext();

				if ($lpgid != $rs->fields['lpgid'] && ($rs->fields['lpid'] != 222762 && $rs->fields['lpid'] != 222782) && $pa_udah == 0) {

					$tpl->assignDynamic('row', array(
						'class'			=> ' class="subtotal"',
						// 'vjenis'		=> '<b>Sub Total</b>',
						'vjenis'		=> '<b>'.$lpgrname.'</b>',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'vlpgid'		=> $lpgid,
						'vtgl1'			=> $tgl_key,
						'vtgl2'			=> $tgl_key2,
						'Vifirm_id'		=> $ifirm_id_s,
						'VRAJAL'		=> '<b>'.$subTotal_rj.'</b>',
						'VRANAP'		=> '<b>'.$subTotal_ri.'</b>',
						'vtotal'		=> '<b>'.$subTotal.'</b>',
						'vtotal_uang'	=> '<b>'.($exc == 't' ? trim($sub_jml_uang) : $this->format_money($base, $sub_jml_uang)).'</b>',
						'TD'			=> $td_group,
						'THNA'			=> '',
					));

					$subTotal_rj = 0;
					$subTotal_ri = 0;
					$subTotal = 0;
	                $sub_jml_uang = 0; //add icep
					$tpl->parseConcatDynamic('row');
				}

				// if(($rs->fields['lpid'] == 222762 || $rs->fields['lpid'] == 222782) && $pa_udah == 0){
				// 	$tpl->assignDynamic('row', array(
				// 		'class'			=> '',
				// 		// 'vjenis'		=> '<b>Sub Total</b>',
				// 		'vjenis'		=> '',
				// 		'vsederhana'	=> '',
				// 		'vsedang'		=> '',
				// 		'vcanggih'		=> '',
				// 		'vlpgid'		=> '',
				// 		'Vifirm_id'		=> '',
				// 		'VRAJAL'		=> '',
				// 		'VRANAP'		=> '',
				// 		'vtotal'		=> '',
				// 		'vtotal_uang'	=> '',
				// 		'TD'			=> '',
				// 		'THNA'			=> '</table><table width="100%" class="typ1 strp"><thead><tr><th width="169" height="18" nowrap="nowrap">{Jenis_Pemeriksaan}</th>'.$th.'<th width="129">{RAJAL}</th><th width="129">{RANAP}</th><th width="129">{Total}</th><tr>
    //             <th colspan="35">SERVICES (No. of Cases) :</th></thead><tbody>',
				// 	));					

				// 	$tpl->parseConcatDynamic('row');
				// 	$pa_udah = 1;
				// }
			}
		} else {
			$tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>');
			$tpl->assign('PREVNEXT', '');
		}

		//Buat yg Paling Bawah
		$td_total = $td_total_all = '';
		if($type_report == 'daily'){
			for($x=1;$x<=$d2;$x++){
				$td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
				$td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
		}elseif($type_report == 'weekly'){
			for($x=1;$x<=5;$x++){
				if($d2 < 29 && $x == 5) continue;
				$td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
				$td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
		}elseif($type_report == 'monthly'){
			for($x=1;$x<=12;$x++){
				$td_total .= '<td align="center"><b>'.$total_td[$x].'</b></td>';
				$td_total_all .= '<td align="center"><b>'.$total_all_td[$x].'</b></td>';
			}
		}

		$tpl->assign(array(
			'LAPORAN_PEMERIKSAAN_LABORATORIUM'	=> $base->getlang('LAPORAN PEMERIKSAAN LABORATORIUM'),
			'Jenis_Pemeriksaan'					=> $base->getlang('Jenis Pemeriksaan'),
			'Periode'							=> $base->getlang('Periode'),
			'FIRM'								=> $base->getlang('Penjamin'),
			'Tampil'							=> $base->getlang('Tampil'),
			'Sederhana'							=> $base->getlang('Sederhana'),
			'Sedang'							=> $base->getlang('Sedang'),
			'RAJAL'								=> $base->getlang('Rawat Jalan'),
			'RANAP'								=> $base->getlang('Rawat Inap'),
			'Total'								=> $base->getlang('Total'),
			'Total_uang'						=> $base->getlang('Total Uang'),
			'Tutup'								=> $base->getlang('Tutup'),
			's/d'								=> $base->getlang('s/d'),
			'Canggih'							=> $base->getlang('Canggih'),
			'total_sederhana'					=> $base->getlang(''),
			'total_sedang'						=> $base->getlang(''),
			'total_canggih'						=> $base->getlang(''),
			'Jumlah'							=> $base->getlang('Jumlah'),
			'Jumlah_all'						=> $base->getlang('Total Semua'),
			'Tes'								=> $base->getlang('Tes'),
			'total_rj'							=> $total_rj,
			'total_ri'							=> $total_ri,
			'total_all'							=> $total,
			'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			'totall_rj'							=> $totall_rj,
			'totall_ri'							=> $totall_ri,
			'totall_all'						=> $totall,
			'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
			'TD_TOTAL'							=> $td_total,
			'TD_TOTAL_ALL'							=> $td_total_all,

			'TDPOLI'							=> $td_tp_poli,
			'TDEMER'							=> $td_tp_emer,
			'TDLANG'							=> $td_tp_lang,
			'TDINP'								=> $td_tp_inp,

			'TDPERTGLNA'						=> $td_per_tglna,
		));

			$this->tpl = $tpl;
  	}

	function sub_laboratorium_pemeriksaan ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		// $tpl = $base->_get_tpl('laboratory_pemeriksaan.html');

		return $this->sub_laboratorium_pemeriksaan_new($base);

		$tpl = $base->_get_tpl('laboratory_pemeriksaan.html');
		$exc = $this->get_var('exc');
		
		//ke yg baru
	    

		if ($exc == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratorium_biaya_pemeriksaan.'.xls);

			// CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
		}



		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$d = $this->get_var('d');
		if ($d) $m = $this->get_var('m');
	    if (!$d) $d = date("d");
	    if ($m) $y = $this->get_var('y');
	    if (!$m) $m = date("m");
	    if ($y) $tgl_reg = $y.'-'.$m.'-'.$d;
	    if (!$y) $y = date("Y");
	    if (!$tgl_reg) $tgl_reg = date("Y-m-d");

		$d2 = $this->get_var('d2');
		if($d2) $m2 = $this->get_var('m2');
		if(!$d2) $d2 = date("d");
		if($m2) $y2 = $this->get_var('y2');
		if(!$m2) $m2 = date("m");
		if($y2) $tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
		if(!$y2) $y2 = date("Y");
		if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");

		$hariini = date("Y-m-d H:i:s");
	    $tstamp = mktime(date('G'), 0, 0, $m, $d, $y);
	    $tstamp2 = mktime(date('G'), 0, 0, $m2, $d2, $y2);
		$tgl_key = date('Y-m-d', $tstamp);
		$tgl_key2 = date('Y-m-d', $tstamp2);

		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
	    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
	    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	    $tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
	    $tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
	    $tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

		if ($exc == 't') {
			$tgls = $dp->dbtstamp2string($tgl_key);
			$tgls2 = $dp->dbtstamp2string($tgl_key2);
			$tampil = '';
			$excel = '';
		} else {
			$tampil = '<input class="btn btn-default" type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
			$excel = '<input class="btn btn-default" name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
		}

	    $ifirm_id = $this->get_var('ifirm_id');
		$sqlf = "SELECT 'UMUM' AS ifirm_name, -1 AS ifirm_id UNION ALL
				SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
		$rsf = $base->dbQuery($sqlf);

	    $lpid = $this->get_var('lpid');
		$sqlp = "SELECT a.lpname, a.lpid, b.lpgrname
				FROM laboratory_param a,lab_paramgroup b
				WHERE a.lpgid = b.lpgid AND a.is_active = 't' AND a.is_test = 't'
				ORDER BY b.lpgrname, a.lpname";
		$rsp = $base->dbQuery($sqlp);

		//erik
	    $tpl->Assign(array(
			'mod'	 => $this->get_var('mod'),
			'AWAL'	 => $tgls,
			'AKHIR'	 => $tgls2,
			'TAMPIL' => $tampil,
			'depan'	=> ($exc == 't') ? '' : '<!--',
			'belakang'	=> ($exc == 't') ? '' : '-->',
			'EXCEL'	 => $excel,
			'CBFIRM' => $rsf->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"'),
			'CBPARAM'	=> $rsp->getMenu3('lpid', $lpid, true, false, 0, 'class="textbox" id="lpid"'),
			'tglkey'=> date('d M Y',strtotime($tgl_key)),
			'tglkey2'=> date('d M Y',strtotime($tgl_key2)),
		));

		
		if ($this->get_var('cmd') == "act") {
			/*$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
	              FROM laboratory_order_chem_detail A
	                INNER JOIN (SELECT a.lpname, a.lpid as lpid2 
	                            FROM laboratory_param a) C
	                    ON A.lpid=C.lpid2 
	                INNER JOIN laboratory_order_chem D 
	                    ON A.locid=D.locid 
	              WHERE  date(D.order_date)>= '$tgl_key%'
	                AND date(D.order_date)<='$tgl_key2%' 
	                --and D.is_valid='t'
	                AND A.is_billed='t'
	                AND A.lpid_parent IS NULL 
	              GROUP BY A.lpid,C.lpname";*/

			$addSQL = "";
	        if ($ifirm_id >= 1)
	        	#$addSQL .= " AND f.ifirm_id = ".$ifirm_id;
				$addSQL .= " AND e.ifirm_id = ".$ifirm_id;
	        elseif ($ifirm_id == -1)
	        	#$addSQL .= " AND COALESCE(f.ifirm_id, 0) = 0";
				$addSQL .= " AND COALESCE(e.ifirm_id, 0) = 0";

		if ($lpid)
	        	$addSQL .= " AND a.lpid = ".$lpid;

			$sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, COUNT(a.lodid) AS jml, SUM(e.amount + e.potongan) AS amount,
						COUNT(CASE WHEN f.is_inpatient = 'f' THEN a.lodid END) AS rajal, COUNT(CASE WHEN f.is_inpatient = 't' THEN a.lodid END) AS ranap
					FROM laboratory_order_chem_detail a
					LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, laboratory_param c, lab_paramgroup d, regpatient f
					WHERE a.locid = b.locid AND a.lpid = c.lpid AND c.lpgid = d.lpgid AND DATE(b.order_date) >= '$tgl_key%' AND DATE(b.order_date) <= '$tgl_key2%'
						AND f.regpid = b.regpid
						AND a.is_result IS TRUE
						$addSQL
						--AND a.is_billed='t' AND a.lpid_parent IS NULL
					GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
					ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";

			$sqls = "SELECT SUM(aa.jml) AS jml, SUM(aa.rajal) AS rajal, SUM(aa.ranap) AS ranap, SUM(aa.amount) AS amount
					FROM ($sql) aa";
			$rss = $base->dbQuery($sqls);

			$totall_rj += $rss->fields['rajal'];
			$totall_ri += $rss->fields['ranap'];
			$totall += $rss->fields['jml'];
			$totall_all_uang += $rss->fields['amount'];

			if (!$exc) {
				foreach ($this->P as $k => $v)
		      		$add_link .= "&".$k."=".$v;

		      	$link = "&mod=rekap_rain&cmd=act".$add_link;
		      	global $QUERY_STRING;
		      	$QUERY_STRING = $link;

		      	$p = new TeraNavbar($base);
			  	$rs = $p->Execute($sql, '50', '50');
		      	$l = "";
		      	$links = $p->getlinks("all", "on");

		      	for ($y = 0; $y < count($links); $y++)
		        	$l .= $links[$y] . "&nbsp;&nbsp;";

		      	$tpl->assign('PREVNEXT', $l);
			} else {
				$rs = $base->dbQuery($sql);
				$tpl->assign('PREVNEXT', '');
			}

	      	$i = @intval($this->get_var('row') * 50);

			if ($rs->EOF) {
				$tpl->assign(array(
					'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>',
					'PREVNEXT'  => $base->getlang(''),
				));
			}

			$lpgid = "";
			$subTotal = 0;
			while (!$rs->EOF) {
				$ifirm_id_s = $ifirm_id ? $ifirm_id : '';

				if ($lpgid != $rs->fields['lpgid']) {
					$tpl->assignDynamic('row', array(
						'class'			=> '',
						'vjenis'		=> '<b>'.$rs->fields['lpgrname'].'</b>',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'VRAJAL'		=> '',
						'VRANAP'		=> '',
						'vtotal'		=> '',
						'vtotal_uang'	=> '',
					));

					$tpl->parseConcatDynamic('row');
					$lpgid = $rs->fields['lpgid'];
				}

				$jenis = $rs->fields['lpname'];
				$jml = $rs->fields['jml'];
				$jml_rj = $rs->fields['rajal'];
				$jml_ri = $rs->fields['ranap'];
				$jml_uang = $rs->fields['amount'];

				$tpl->assignDynamic('row', array(
					'class'			=> '',
					'vjenis'		=> '&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
					'vsederhana'	=> '',
					'vsedang'		=> '',
					'vcanggih'		=> '',
					'VRAJAL'		=> $jml_rj,
					'VRANAP'		=> $jml_ri,
					'vtotal'		=> $jml,
					'vtotal_uang'	=> $exc == 't' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
					'vlpgid'		=> '',
					'vlpid'			=> $rs->fields['lpid'],
					'vtgl1'			=> $tgl_key,
					'vtgl2'			=> $tgl_key2,
					'Vifirm_id'		=> $ifirm_id_s,
				));

				$total_rj += $jml_rj;
				$total_ri += $jml_ri;
				$total += $jml;
				$total_all_uang += $jml_uang;

				$subTotal_rj += $jml_rj;
				$subTotal_ri += $jml_ri;
				$subTotal += $jml;
	            $sub_jml_uang += $jml_uang;

				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();

				if ($lpgid != $rs->fields['lpgid']) {
					$tpl->assignDynamic('row', array(
						'class'			=> ' class="subtotal"',
						'vjenis'		=> '<b>Sub Total</b>',
						'vsederhana'	=> '',
						'vsedang'		=> '',
						'vcanggih'		=> '',
						'vlpgid'		=> $lpgid,
						'Vifirm_id'		=> $ifirm_id_s,
						'VRAJAL'		=> '<b>'.$subTotal_rj.'</b>',
						'VRANAP'		=> '<b>'.$subTotal_ri.'</b>',
						'vtotal'		=> '<b>'.$subTotal.'</b>',
						'vtotal_uang'	=> '<b>'.($exc == 't' ? trim($sub_jml_uang) : $this->format_money($base, $sub_jml_uang)).'</b>',
					));

					$subTotal_rj = 0;
					$subTotal_ri = 0;
					$subTotal = 0;
	                $sub_jml_uang = 0; //add icep
					$tpl->parseConcatDynamic('row');
				}
			}
		} else {
			$tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Masih Kosong').'</td></tr>');
			$tpl->assign('PREVNEXT', '');
		}

		$tpl->assign(array(
			'LAPORAN_PEMERIKSAAN_LABORATORIUM'	=> $base->getlang('LAPORAN PEMERIKSAAN LABORATORIUM'),
			'Jenis_Pemeriksaan'					=> $base->getlang('Jenis Pemeriksaan'),
			'Periode'							=> $base->getlang('Periode'),
			'FIRM'								=> $base->getlang('Penjamin'),
			'Tampil'							=> $base->getlang('Tampil'),
			'Sederhana'							=> $base->getlang('Sederhana'),
			'Sedang'							=> $base->getlang('Sedang'),
			'RAJAL'								=> $base->getlang('Rawat Jalan'),
			'RANAP'								=> $base->getlang('Rawat Inap'),
			'Total'								=> $base->getlang('Total'),
			'Total_uang'						=> $base->getlang('Total Uang'),
			'Tutup'								=> $base->getlang('Tutup'),
			's/d'								=> $base->getlang('s/d'),
			'Canggih'							=> $base->getlang('Canggih'),
			'total_sederhana'					=> $base->getlang(''),
			'total_sedang'						=> $base->getlang(''),
			'total_canggih'						=> $base->getlang(''),
			'Jumlah'							=> $base->getlang('Jumlah'),
			'Jumlah_all'						=> $base->getlang('Total Semua'),
			'Tes'								=> $base->getlang('Tes'),
			'total_rj'							=> $total_rj,
			'total_ri'							=> $total_ri,
			'total_all'							=> $total,
			'total_all_uang'					=> $exc == 't' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			'totall_rj'							=> $totall_rj,
			'totall_ri'							=> $totall_ri,
			'totall_all'						=> $totall,
			'totall_all_uang'					=> $exc == 't' ? $totall_all_uang : $this->format_money($base, $totall_all_uang),
		));

		$this->tpl = $tpl;
	} /*}}}*/

function sub_laboratorium_rujukan($base)/*{{{*/
{
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laboratory_rujukan.'.xls);
		$tpl=$base->_get_tpl('laboratory_rujukan_excel.html');
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('laboratory_rujukan.html');
	}
	
	$sg	=	"SELECT provider_name,lprov FROM lab_provider order by provider_name";
	$rg	=	$base->dbquery($sg);
	$provider	=	$rg->getmenu2('lprov',$this->get_var('lprov'),true,false,0,'style="width:100px;" class="textbox"');
	$tipe 		= $this->get_var('tipe');
	
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
    
    /*$d=$this->get_var('d');
	if ($d) 	$m = $this->get_var('m');
	if (!$d) 	$d = date("d");
	if ($m) 	$y = $this->get_var('y');
	if (!$m) 	$m = date("m");
	if ($y) 	$tgl_reg = $y.'-'.$m.'-'.$d;
	if (!$y) 	$y = date("Y");
	if (!$tgl_reg) $tgl_reg = date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) 	$m2 = $this->get_var('m2');
	if(!$d2) 	$d2 = date("d");
	if($m2) 	$y2 = $this->get_var('y2');
	if(!$m2) 	$m2 = date("m");
	if($y2) 	$tgl_reg2 = $y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2 = date("Y");
	if(!$tgl_reg2) $tgl_reg2 = date("Y-m-d");
	
	$hariini 	= date("Y-m-d H:i:s");
	$tstamp 	= mktime(date('G'),0,0,$m,$d,$y);
	$tstamp2	=	mktime(date('G'),0,0,$m2,$d2,$y2);
	$tgl_key 	= date('Y-m-d',$tstamp);
	$tgl_key2	=	date('Y-m-d',$tstamp2);


	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
	$tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	$tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

	$tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
	$tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
	$tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";

	$tpl->Assign(array(
		'AWAL'	=> $tgls,
		'AKHIR'	=> $tgls2,
	));*/
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
    'tgl1' => $start,
    'tgl2' => $end,
    ));	
	
	switch($tipe)
	{
		case 'outpatient':
					$vtipe = 'AND B.is_inpatient=\'f\'';
					$select_in = 'selected';
					break;
		case 'inpatient':
					$vtipe = 'AND B.is_inpatient=\'t\'';
					$select_out = 'selected';
					break;
		case 'odc':
					$vtipe = 'AND B.current_dept_nr=26';
					$select_odc = 'selected';
					break;
		case 'mcu':
					$vtipe = 'AND B.current_dept_nr=27';
					$select_mcu = 'selected';
					break;
		default:
					$vtipe = '';
					$select_all = 'selected';
	}
	
	//$base->db->debug = true;
	if($this->get_var('cmd')=="act"){
		if($this->get_var('lprov')!=""){
			$lprov = $this->get_var('lprov');
			$sql="SELECT A.doctor_id,
								Date(A.order_date) AS order_date,
								format_rm(B.pid) as mrn, (CASE WHEN B.pid=0 THEN B.nama_bebas  ELSE C.name_real END) as name_real,
								A.locid, D.ifirm_name,A.is_finished
						FROM laboratory_order_chem A
								INNER JOIN regpatient B ON A.regpid=B.regpid 
								INNER JOIN person C ON B.pid=C.pid 
								LEFT JOIN insurance_firm D ON D.ifirm_id=B.ifirm_id
								LEFT JOIN laboratory_order_chem_detail E ON E.locid=A.locid
						WHERE date(A.order_date) BETWEEN date('".$start."') AND date('".$end."') 
								AND E.lab_prov='".$lprov."' AND A.is_valid='t'
								".$vtipe."
						ORDER BY A.order_date";		
		}
		else{
			$sql="SELECT A.doctor_id,
								Date(A.order_date) AS order_date,
								format_rm(B.pid) as mrn, (CASE WHEN B.pid=0 THEN B.nama_bebas  ELSE C.name_real END) as name_real,
								A.locid, D.ifirm_name,A.is_finished
						FROM laboratory_order_chem A 
								INNER JOIN regpatient B ON A.regpid=B.regpid 
								INNER JOIN person C ON B.pid=C.pid 
								LEFT JOIN insurance_firm D ON D.ifirm_id=B.ifirm_id
						WHERE date(A.order_date) BETWEEN date('".$start."') AND date('".$end."')
								AND A.is_valid='t' 
								".$vtipe."
						ORDER BY A.order_date";		
		}
		
		// ============== TERA NAVBAR =============== //			
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }
	      	
		$link = "&mod=rekap_rain&cmd=act".$add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link; 

		$p = new TeraNavbar($base);
					
		$rs = $p->Execute($sql,'50','50');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++){
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		$i = @intval($this->get_var('row') * 50);	
		
		if($rs->EOF){
			$tpl->assign(array(
				'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>',
				'PREVNEXT'  => $base->getlang(''),
			));	
		}			
		// ==============
					
		while(!$rs->EOF){
			$locid	=	$rs->fields['locid'];
			$name		=	$rs->fields['name_real']; 
			$mrn		=	$rs->fields['mrn']; 
			//$status		=	($rs->fields['is_finished'] == 't')? 'Finish':'Un Finish'; 
			$tgl		=	$dp->dbtstamp2string($rs->fields['order_date']);
			$firm_name	=	$rs->fields['ifirm_name'];
			
			
			//untuk mengakomodir status  hasil lab "belum isi", "sebagian isi", dan "sudah isi" (antio
			if($rs->fields['is_finished'] == 't')
			{
				 $status = "Finish" ;
			}
			else
			{
				$sqlstat="SELECT count(A.lodid) AS jml FROM laboratory_order_chem_detail A WHERE  A.locid = " .$rs->fields['locid'] ."  AND A.is_result='t'";
				$jmlresult=$base->dbGetOne($sqlstat);
				if($jmlresult == 0)
				{
					 $status = "Un Finish" ;
				}
				else
				{
					 $status = "Half Finish" ;
				}
			}
			//----------------------------------
				
				
			
			if($rs->fields['doctor_id']==NULL)
				$doctor_id = -372;
			else
				$doctor_id = $rs->fields['doctor_id'];
						
			$sq2 = "SELECT A.lpid,A.harga_rujukan 
                    FROM laboratory_order_chem_detail A 
                    WHERE A.locid='$locid'
                        AND A.lpid_parent IS NULL
                        AND A.is_billed='t'";
			$rs2 = $base->dbquery($sq2);
			
			while(!$rs2->EOF){
				$lpid = $rs2->fields['lpid'];
				$harga = $rs2->fields['harga_rujukan'];
				
				$sq3="SELECT A.lpid FROM laboratory_param A WHERE A.lpid=$lpid";
				$lpid=$base->dbGetOne($sq3);
				
				$sq4="SELECT A.lpname FROM laboratory_param A WHERE A.lpid='$lpid'";
				$lpname=$base->dbGetOne($sq4);
			
				$sq5="SELECT A.name_real FROM person A WHERE A.pid='$doctor_id'";
				$doctor_name=$base->dbGetOne($sq5);
				
				if($temp_4!=$doctor_name){
					$temp_4=$doctor_name;
					$doctor_name2=$doctor_name;
				}
				else
					$doctor_name2='';			
			
				/*if(($temp_3!=$name) or ($temp_5!=$tgl)){*/ // mengandung bugs
				if($temp_1!=$locid){
					$temp_1 = $locid;
					//$temp_3=$name;
					$pasien=$name;
					
					//$temp_5=$tgl;
					$tgl_pesan=$tgl;
					$i++;
					$no2=$i;
				}
				else{
					$tgl_pesan='';
					$pasien='';
					$status='';
					$mrn='';
					$no2='';
				}	
							
				$tpl->assignDynamic('row',array(
					'tgl'						=>	$tgl_pesan,
					'nama'					=>	$pasien,
					'mrn'					=>	$mrn,
					'status'				=>	$status,
					'nama_dokter'		=>	$doctor_name2,
					'periksa'				=>	$lpname,
					'harga'					=>	$this->format_money2($base, $harga),
					'no'						=>	$no2,
					'harga_rujuk'		=>	'-',
					'nama_penjamin'	=>	$firm_name,
				));
		
				$tpl->parseConcatDynamic('row');
				
				$total_harga+=$harga;
				if(empty($total_harga))
					$total_harga='';
				else
					$total_harga.='.00';		
										
				$rs2->MoveNext();
			}		
		$rs->MoveNext();
		}
	}
	else
	{
		$tpl->assign('row','<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>');
		$tpl->assign('PREVNEXT','');	
	}
	
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=laboratory_rujukan&cmd=act&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&row='.$this->get_var('row').'&tipe='.$this->get_var('tipe').'&lprov='.$this->get_var('lprov').'&'.MYSID.'\');"  class="buttons">';
	
	$tpl->assign(array(
		'LAPORAN_RUJUKAN'	=>	$base->getlang('Laporan Rujukan'),
		'Rujukan'					=>	$base->getlang('Rujukan'),
		'Periode'					=>	$base->getlang('Periode'),
		'Tampil'					=>	$base->getlang('Tampil'),
		'No'							=>	$base->getlang('No'),
		'Tgl'							=>	$base->getlang('Tgl'),
		'Nama_Pasien'			=>	$base->getlang('Nama Pasien'),
		'Pemeriksaan'			=>	$base->getlang('Pemeriksaan'),
		'Dokter'					=>	$base->getlang('Dokter'),
		'BWCH'						=>	$base->getlang('BWCH'),
		'RP.'							=>	$base->getlang('Rp.'),
		'Tutup'						=>	$base->getlang('Tutup'),
		'rujuk'						=>	$provider,
		's/d'							=>	$base->getlang('s/d'),
		'total_harga'			=>	(empty($total_harga))?'-':$this->format_money2($base, $total_harga),
		'total_rujukan'		=>	$base->getlang(''),
		'UMUM' 						=>	$base->getLang('Umum'),
		'PERUSAHAAN' 			=>	$base->getLang('Perusahaan'),
		'Tipe Pasien' 		=>	$base->getLang('Tipe Pasien'),	
		'PENJAMIN' 				=>	$base->getLang('Penjamin'),
		'INPATIENT' 			=>	$base->getLang('Inpatient'),
		'OUTPATIENT' 			=>	$base->getLang('Outpatient'),
		'SAVE_TO_EXCEL'		=>	$save_to_excel,
		'all' => $select_all,
		'in'  => $select_in,
		'out' => $select_out,
		'odc' => $select_odc,
		'mcu' => $select_mcu, 
		
	));		
	$this->tpl=$tpl;
	
}/*}/*}}}*/

function sub_lap_dokter_rujukan_contoh($base)/*{{{*/
{
	$tpl=$base->_get_tpl('lap_dokter_rujuk_contoh.html');
	
	$tpl1 =& $tpl->defineDynamicBlock('row');
	$tpl2 	=& $tpl1->defineDynamicBlock('row1');


	$sql="SELECT A.doctor_id,B.name_real,count(A.doctor_id) AS jml FROM lab_order_chem A INNER JOIN person B ON
A.doctor_id=B.pid  GROUP by A.doctor_id,B.name_real ORDER BY A.doctor_id DESC";

	$rs=$base->dbquery($sql);
	while(!$rs->EOF)
	{
			
		$so="SELECT A.doctor_id,B.name_real AS jml FROM lab_order_chem A INNER JOIN person B ON
A.doctor_id=B.pid  GROUP by A.doctor_id,B.name_real ORDER BY A.doctor_id DESC LIMIT 2";
		$ro=$base->dbquery($so);
		
			
		$rs->MoveNext();
	}

	$tpl->tpl=$tpl;
}/*}}}*/

//adopsi dari bunda palembang
function sub_lap_dokter_rujukan($base)/*{{{*/
{
	//if($_SESSION['userdata']->pid=='1')$base->db->debug=true;
    $is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		//edit Icep 22 Juli 2011
        header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_dokter_rujuk2'.$row.'.xls');
		$tpl = $base->_get_tpl('lap_dokter_rujuk_lab_excel.html');
        //$tpl=$base->_get_tpl('lap_dokter_rujuk2_excel.html');
		// CSS. dadan 2006-08-31
		/*$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose($fd);
		$tpl->assign('STYLE.CSS'	, $css);*/
	}
	else
	{
		$tpl=$base->_get_tpl('lap_dokter_rujuk_lab.html');
	}
	$tpl->defineDynamicBlock('row');
	
	$dp = new dateparse;
    
    $d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
	$hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);
	$tgl_key3=date('Y-m-d',$tstamp3);
    $doc_id = $this->get_var('doc_id');
	$rad_asal_dok = $this->get_var('rad_asal_dok','all');
    
	if($rad_asal_dok=='all')
	{
		$sql_dr = "(select name_real, pid, 'Dalam RS' from person where pid<0 AND is_doctor='t' order by lower(name_real)) 
					union all
					(select nama, plid, 'Luar RS' from perujuk_luar where is_del<>'t' order by lower(nama))";
		$list_dok = $base->dbQuery($sql_dr);
	} 
	elseif($rad_asal_dok=='in')
	{
    	$list_dok = $base->dbQuery("SELECT name_real, pid FROM person WHERE pid<0 AND is_doctor='t' ORDER BY lower(name_real)");
	} 
	else
	{
		$list_dok = $base->dbQuery("select nama, plid from perujuk_luar where is_del<>'t' order by lower(nama)");
	}	
    
	$addSQL ="";
	$disable_doc_id = "";
	if($doc_id!='') $addSQL .=" AND c.pid=$doc_id";
	if($rad_asal_dok=='in') {
		$addSQL .="AND  coalesce(a.doctor_id,0) != 0";
	} elseif ($rad_asal_dok=='out') {
		$addSQL .="AND  coalesce(a.doctor_id,0) = 0";
		//$disable_doc_id = "disabled='disabled'";
	} else { 
		$addSQL .=""; 
	}
	
	//print $tgl_key3 . '--' . $tgl_key;
    $tpl->assign(array(
	'VMOD'		=> '?mod=lap_dokter_rujukan',
	'D' 		=>  $dp->get_combo_option_date($d),
	'M' 		=>  $dp->get_combo_option_month_long($m),
	'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	'D2'		=>  $dp->get_combo_option_date($d2),
	'M2'		=>  $dp->get_combo_option_month_long($m2),
	'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
	's/d'		=> 's/d',
    'CB_VDOK'   => $list_dok->getMenu3('doc_id',$doc_id,true,false,1,"id='doc_id' $disable_doc_id")
	));
    
    if($doc_id!='') 
	{
		if($doc_id<0)
        	$addSQL =" AND c.pid=$doc_id";
		else
			$addSQL =" AND d.id_perujuk_luar=$doc_id";
	}
    $sql = "SELECT (CASE WHEN coalesce(a.doctor_id,0) = 0 THEN 
							(CASE WHEN (d.referrer_name != null OR d.referrer_name!='')THEN 
								d.referrer_name 
							ELSE 
								'Tanpa Dokter Pengirim' 
							END) 
						 ELSE 
							c.name_real 
						 END)  as nama_dok,  
                b.amount, CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien, a.locid,z.is_payment
            FROM laboratory_order_chem a
            JOIN (SELECT x.locid, SUM(
            	COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
              FROM laboratory_order_chem_detail x, bill_patient_row y
              WHERE y.bphid=4 and x.lodid=y.bill_id
              GROUP BY x.locid) b ON a.locid=b.locid
            JOIN person c ON c.pid=coalesce(a.doctor_id,0)
            JOIN regpatient d ON(d.regpid=a.regpid)
            LEFT JOIN person e ON(d.pid=e.pid)
			LEFT JOIN payment_doc_lab_rad z ON (a.locid = z.locid)
            WHERE date(a.order_date) BETWEEN DATE('$tgl_key') AND DATE('$tgl_key2') $addSQL
            ORDER BY nama_dok";
	//echo '<pre>'.$sql.'</pre>';

	$p  = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
		$link = "&".$add_link;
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
		$total=0;
        $tot_komisi=0;
        $persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_lab'");
		
		while(!$rs->EOF)
		{			
			$nama=$rs->fields['nama_dok'];
			//$nama=$rs->fields['name_real'];
			$sql_param="SELECT c.lpname FROM laboratory_order_chem_detail b,laboratory_param c WHERE b.lpid=c.lpid AND locid={$rs->fields['locid']} AND b.id_parent=1";
			$rs_param=$base->dbQuery($sql_param);
			$param="";
			while(!$rs_param->EOF)
			{
				if($param=='')
				{
					$param .= $rs_param->fields['lpname'];
				}
				else
				{
					$param .= ",".$rs_param->fields['lpname'];
				}
				$rs_param->moveNext();
			}
			
			if($rs->fields['is_payment']=='t')
			{
				$status = '<font color="green">Paid</font>';
			}
			else
			{
				$status = '<font color="red">Not Pay</font>';
			}
			
			$jml=$rs->fields['jml'];
            $jml_rp=$rs->fields['jml_rp'];
            $jml_rp2=number_format($jml_rp,2,',','.');	// by icep		
			$tpl->assignDynamic('row',array(
			'VNO'			=> $no,
			'VNAMA_DOKTER'	=> $nama,
			'VJUMLAH'		=> $jml,
            'VJUMLAH_RP'    => ($is_excel == 1?$rs->fields['amount']:number_format($rs->fields['amount'],2,',','.')),
            'VNO_ORDER'     => $this->get_admit_key($rs->fields['locid']),
			'VPASIEN'       => $rs->fields['nama_pasien'],
			'vtretament'	=> $param,
			'VSTATUS'		=> $status,
            'VKOMISI'       => ($is_excel == 1?$rs->fields['amount']*$persen_komisi_pengirim:number_format($rs->fields['amount']*$persen_komisi_pengirim,2,',','.')),
			));
			$tpl->parseConcatDynamic('row');
			$total+=$rs->fields['amount'];
            $tot_komisi = $tot_komisi + ($rs->fields['amount']*$persen_komisi_pengirim);
			$no++;
			$rs->MoveNext();
		}	
	}
    
	$mod = $this->get_var('mod');
	if($mod == 'lap_dokter_rujukan2') $this->Q['mod'] = 'lap_dokter_rujukan2_nh';
	$save_to_excel = '<input type="button" class="btn btn-default"  value = "Simpan Ke Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&dolist=yes&is_excel=1&'.MYSID.'\');"  class="buttons">';
	
	$tpl->assign(array(
		'mod'			=> $mod,
		'EXCEL'			=> $save_to_excel,
		'Laporan_Dokter_Rujukan' => $base->getlang('LAPORAN DOKTER PENGIRIM'),
		'Perioda_Tanggal' => $base->getlang('Perioda Tanggal'),
		'Lihat'			=> $base->getlang('Lihat'),
		'Sampai'		=> $base->getlang('Sampai'),
		'NO'			=> $base->getlang('NO'),
		'NAMA_DOKTER'	=> $base->getlang('NAMA DOKTER'),
		'JUMLAH'		=> $base->getlang('JUMLAH ORDER'),
		'JUMLAH_RP'		=> $base->getlang('JUMLAH RUPIAH'), //edit Icep 22 Juli 2011
		'Jumlah Pasien'	=> $base->getlang('Jumlah Pasien'),
		'VTOTAL_ORDER'  => ($is_excel == 1?$total:number_format($total,2,',','.')),
		'VTOTAL_KOMISI' => ($is_excel == 1?$tot_komisi:number_format($tot_komisi,2,',','.')),
		'ALL'			=> $base->getlang('Semua'),
		'IN'			=> $base->getlang('Dari Dalam RS'),
		'OUT'			=> $base->getlang('Dari Luar RS'),
		'CHECK_LAB_ASAL_DOK_ALL'	=> ($rad_asal_dok=='all') ? "checked='checked'" : "" ,
		'CHECK_LAB_ASAL_DOK_IN'		=> ($rad_asal_dok=='in') ? "checked='checked'" : "" ,
		'CHECK_LAB_ASAL_DOK_OUT'	=> ($rad_asal_dok=='out') ? "checked='checked'" : "" ,
	));
	
    //edit Icep 22 Juli 2011
    $add_link='?';
      foreach($this->P as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
      foreach($this->Q as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  /*$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$add_link.'&is_excel=1\');">
						 ';*/
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
    //end edit Icep 22 Juli 2011	
	$this->tpl=$tpl;
}/*}}}*/


function sub_lap_dokter_rujukan_ori_nu_di_v31($base)/*{{{*/
{
	#$base->db->debug=true;
    $is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		//edit Icep 22 Juli 2011
        header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_dokter_rujuk2'.$row.'.xls');
		$tpl = $base->_get_tpl('lap_dokter_rujuk2_excel.html');
        #$tpl=$base->_get_tpl('lap_dokter_rujuk2_excel.html');
		// CSS. dadan 2006-08-31
		/*$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose($fd);
		$tpl->assign('STYLE.CSS'	, $css);*/
	}
	else
	{
		$tpl=$base->_get_tpl('lap_dokter_rujuk2.html');
	}
	$tpl->defineDynamicBlock('row');
	
	$dp = new dateparse;
    
    $d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
	$hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);
	$tgl_key3=date('Y-m-d',$tstamp3);

	//print $tgl_key3 . '--' . $tgl_key;
    $tpl->assign(array(
	'VMOD'		=> '?mod=lap_dokter_rujukan',
	'D' 		=>  $dp->get_combo_option_date($d),
	'M' 		=>  $dp->get_combo_option_month_long($m),
	'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	'D2'		=>  $dp->get_combo_option_date($d2),
	'M2'		=>  $dp->get_combo_option_month_long($m2),
	'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
	's/d'		=> 's/d',
	));
    /*
	$sql="SELECT A.doctor_id,B.name_real,count(A.doctor_id) AS jml 
          FROM laboratory_order_chem A 
            INNER JOIN person B 
                ON A.doctor_id=B.pid AND date(A.order_date)>= '$tgl_key%' 
                AND date(A.order_date)<='$tgl_key2%'
          --WHERE A.is_valid='t' 
          GROUP by A.doctor_id,B.name_real 
          ORDER BY A.doctor_id DESC";
    */
    
    // revisi SQL by Icep 21 Juli 2011
    /*
    $sql = "SELECT COALESCE(A.doctor_id,0) AS doctor_id,COALESCE(B.name_real,'Px Bebas') AS name_real,count(A.locid) AS jml ,
                sum(CASE WHEN COALESCE(C.harga_rujukan,0) > 0 THEN C.harga_rujukan ELSE E.tarif END)as jml_rp
                --,MAX(A.locid), MIN(A.locid)
                FROM laboratory_order_chem A
                LEFT JOIN laboratory_order_chem_detail C ON A.locid=C.locid
                LEFT JOIN regpatient D ON A.regpid=D.regpid
                LEFT JOIN laboratory_tarif E ON (D.fgid=E.fgid AND E.hcid=COALESCE(A.hcid,0) AND E.lpid=C.lpid)
                LEFT JOIN person B
                ON (A.doctor_id=B.pid)
                --WHERE A.is_valid='t'
                WHERE date(A.order_date) BETWEEN '$tgl_key' AND '$tgl_key2'
                GROUP by COALESCE(A.doctor_id,0),COALESCE(B.name_real,'Px Bebas')
                ORDER BY COALESCE(A.doctor_id,0) DESC";
    */
    // SQL revisi lagi by ICep 22 Juli 2011
    	/*
	$sql = "SELECT COALESCE(A.doctor_id,0) AS doctor_id,COALESCE(B.name_real,'Tanpa Dokter Pengirim') AS name_real,count(A.locid) AS jml ,
                sum(CASE WHEN COALESCE(C.harga_rujukan,0) > 0 THEN C.harga_rujukan 
                ELSE (CASE WHEN F.real_amount=0 THEN (CASE WHEN F.potongan=0 THEN F.amount+F.discount
                	ELSE F.potongan+F.discount END) ELSE F.real_amount END) 
                END)as jml_rp
                --,MAX(A.locid), MIN(A.locid)
                FROM laboratory_order_chem A
                LEFT JOIN laboratory_order_chem_detail C ON A.locid=C.locid
                LEFT JOIN bill_patient_row F ON (C.lodid=F.bill_id AND F.bphid=4 AND F.regpid=A.regpid)
                --LEFT JOIN regpatient D ON A.regpid=D.regpid
                --LEFT JOIN laboratory_tarif E ON (D.fgid=E.fgid AND E.hcid=COALESCE(A.hcid,0) AND E.lpid=C.lpid)
                LEFT JOIN person B
                ON (A.doctor_id=B.pid)
                --WHERE A.is_valid='t'
                WHERE date(A.order_date) BETWEEN '$tgl_key' AND '$tgl_key2'
                GROUP by COALESCE(A.doctor_id,0),COALESCE(B.name_real,'Tanpa Dokter Pengirim')
                ORDER BY COALESCE(A.doctor_id,0) DESC";
	*/
	//new sql 27 juli 2011 by icep
	$sql ="SELECT (CASE WHEN coalesce(a.doctor_id,0) = 0 THEN 'Tanpa Dokter Pengirim' ELSE c.name_real END) as nama_dok, 
                       count(a.locid) as jml, sum(b.amount) as jml_rp
                FROM laboratory_order_chem a
                     JOIN (SELECT x.locid, SUM(/*CASE WHEN y.ifirm_id = 0 THEN 
                                       COALESCE(y.amount,0) 
                                  ELSE 
                                       COALESCE(y.amount,0)+COALESCE(y.potongan,0)+COALESCE(y.discount,0) 
                                  END*/
				  COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
                          FROM laboratory_order_chem_detail x, bill_patient_row y
                          WHERE y.bphid=4 and x.lodid=y.bill_id
                          GROUP BY x.locid) b ON a.locid=b.locid
                     JOIN person c ON c.pid=coalesce(a.doctor_id,0)
                WHERE date(a.order_date) >= '$tgl_key%' AND date(a.order_date)<='$tgl_key2%' --BETWEEN '$tgl_key' AND '$tgl_key2'
                group by coalesce(a.doctor_id, 0), nama_dok";
	#echo '<pre>'.$sql.'</pre>';
	//$sql="SELECT A.doctor_id,A.regpid FROM lab_order_chem A INNER JOIN regpatient B ON
//A.regpid=B.regpid WHERE A.doctor_id IS NOT NULL 
//ORDER BY A.regpid";
	$rs=$base->dbquery($sql);
	$count_row= $rs->RecordCount(); // '?mod=report_rl',{VMOD}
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
		$link = "&".$add_link;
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
		$total=0;
        $totalrp=0; // nambah Icep
		while(!$rs->EOF)
		{			
			$nama=$rs->fields['nama_dok'];
			//$nama=$rs->fields['name_real'];
			$jml=$rs->fields['jml'];
            $jml_rp=$rs->fields['jml_rp'];
            $jml_rp2=number_format($jml_rp,2,',','.');	// by icep		
			$tpl->assignDynamic('row',array(
			'VNO'			=> $no,
			'VNAMA_DOKTER'	=> $nama,
			'VJUMLAH'		=> $jml,
            //'VJUMLAH_RP'	=> $jml_rp2, // nambah Icep 21 Juli 2011
            'VJUMLAH_RP'    => ($is_excel == 1?$jml_rp:$jml_rp2)
			));
			$tpl->parseConcatDynamic('row');
			$total+=$rs->fields['jml'];  
            $totalrp+=$rs->fields[jml_rp]; //edit Icep 22 Juli 2011
			$no++;
			$rs->MoveNext();
			
			/*if($rs->EOF)
			{
				$sq="SELECT A.regpid 
					 FROM laboratory_order_chem A 
						INNER JOIN regpatient B 
							ON A.regpid=B.regpid 
					 WHERE A.doctor_id IS NOT NULL 
					 GROUP BY A.regpid ORDER BY A.regpid";
				$rq=$base->dbquery($sq);		
				$otc=0;
				while(!$rq->EOF)
				{
					$regpid=$rq->fields['regpid'];
					$st="SELECT A.pid FROM regpatient A WHERE A.regpid='$regpid'";
					$rt=$base->dbquery($st);
					if($rt->fields['pid']==0)
						$otc+=1;
					$rq->MoveNext();
				}
			}*/	
			
		}	
	}
	$total_2=$total+$otc;
	$tpl->assign('VTOTAL',$total_2);
    //edit Icep 22 Juli 2011
    setlocale(LC_MONETARY, "en_US");
    $totalrp_2= $totalrp+$otc;
    $totalrp_3=number_format($totalrp_2,2,',','.');
    $tpl->assign('VTOTAL_RP',($is_excel == 1?$totalrp_2:$totalrp_3));
	//end edit Icep 22 Juli 2011
	$mod = $this->get_var('mod');
	if($mod == 'lap_dokter_rujukan2') $this->Q['mod'] = 'lap_dokter_rujukan2_nh';
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&dolist=yes&is_excel=1&'.MYSID.'\');"  class="buttons">';
	
	$tpl->assign(array(
	'mod'			=> $mod,
	'EXCEL'			=> $save_to_excel,
	'Laporan_Dokter_Rujukan' => $base->getlang('LAPORAN DOKTER PENGIRIM'),
	'Perioda_Tanggal' => $base->getlang('Perioda Tanggal'),
	'Lihat'			=> $base->getlang('Lihat'),
	'Sampai'		=> $base->getlang('Sampai'),
	'NO'			=> $base->getlang('NO'),
	'NAMA_DOKTER'	=> $base->getlang('NAMA DOKTER'),
	'JUMLAH'		=> $base->getlang('JUMLAH ORDER'),
    'JUMLAH_RP'		=> $base->getlang('JUMLAH RUPIAH'), //edit Icep 22 Juli 2011
	'Jumlah Pasien'	=> $base->getlang('Jumlah Pasien'),
	));
	
    //edit Icep 22 Juli 2011
    $add_link='?';
      foreach($this->P as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
      foreach($this->Q as $k => $v)
	  {
		$add_link .= "&".$k."=".$v;
	  }
	  /*$save_to_excel = '  
							<input type="button" name="Button" value="'.$base->getLang('Save To Excel').'" class="buttons" onClick="window.location.replace(\''.$add_link.'&is_excel=1\');">
						 ';*/
	  
	  $tpl->assign(array(
	  	'SAVE_TO_EXCEL'	=> $save_to_excel,
	  ));
    //end edit Icep 22 Juli 2011	
	$this->tpl=$tpl;
}/*}}}*/

function sub_lap_dokter_rujukan__OLD($base)/*{{{*/
{
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lap_dokter_rujuk2_excel.xls');
		$tpl=$base->_get_tpl('lap_dokter_rujuk2_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl=$base->_get_tpl('lap_dokter_rujuk2.html');
	}
	$tpl->defineDynamicBlock('row');
	
	$dp = new dateparse;
    
    $d=$this->get_var('d');
	if ($d) $m=$this->get_var('m');
    if (!$d) $d=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
    if (!$y) $y=date("Y");
    if (!$tgl_reg) $tgl_reg=date("Y-m-d");
	
	$d2=$this->get_var('d2');
	if($d2) $m2=$this->get_var('m2');
	if(!$d2) $d2=date("d");
	if($m2) $y2=$this->get_var('y2');
	if(!$m2) $m2=date("m");
	if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
	if(!$y2)  $y2=date("Y");
	if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
	
	$hariini = date("Y-m-d H:i:s");
    $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    $tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
	$tstamp3=mktime(date('G'),0,0,$mtri,$d,$ytri); // Untuk triwulan sebelumnya
	$tgl_key = date('Y-m-d',$tstamp);
	$tgl_key2=date('Y-m-d',$tstamp2);
	$tgl_key3=date('Y-m-d',$tstamp3);

	//print $tgl_key3 . '--' . $tgl_key;
    $tpl->assign(array(
	'VMOD'		=> '?mod=lap_dokter_rujukan',
	'D' 		=>  $dp->get_combo_option_date($d),
	'M' 		=>  $dp->get_combo_option_month_long($m),
	'Y' 		=>  $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
	'D2'		=>  $dp->get_combo_option_date($d2),
	'M2'		=>  $dp->get_combo_option_month_long($m2),
	'Y2'		=>  $dp->get_combo_option_year($y2,date('Y')-3,date('Y')),
	's/d'		=> 's/d',
	));

	$sql="SELECT A.doctor_id,B.name_real,count(A.doctor_id) AS jml 
          FROM laboratory_order_chem A 
            INNER JOIN person B 
                ON A.doctor_id=B.pid AND date(A.order_date)>= '$tgl_key%' 
                AND date(A.order_date)<='$tgl_key2%'
          --WHERE A.is_valid='t' 
          GROUP by A.doctor_id,B.name_real 
          ORDER BY A.doctor_id DESC";
	
	//$sql="SELECT A.doctor_id,A.regpid FROM lab_order_chem A INNER JOIN regpatient B ON
//A.regpid=B.regpid WHERE A.doctor_id IS NOT NULL 
//ORDER BY A.regpid";
	$rs=$base->dbquery($sql);
	$count_row= $rs->RecordCount(); // '?mod=report_rl',{VMOD}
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
		$link = "&".$add_link;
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
		$total=0;
		while(!$rs->EOF)
		{			
			$nama=$rs->fields['name_real'];
			$jml=$rs->fields['jml'];			
			$tpl->assignDynamic('row',array(
			'VNO'=>$no,
			'VNAMA_DOKTER' =>$nama,
			'VJUMLAH'=>$jml,
			));
			$tpl->parseConcatDynamic('row');
			$total+=$rs->fields['jml'];
			$no++;
			$rs->MoveNext();
			/*if($rs->EOF)
			{
				$sq="SELECT A.regpid 
					 FROM laboratory_order_chem A 
						INNER JOIN regpatient B 
							ON A.regpid=B.regpid 
					 WHERE A.doctor_id IS NOT NULL 
					 GROUP BY A.regpid ORDER BY A.regpid";
				$rq=$base->dbquery($sq);		
				$otc=0;
				while(!$rq->EOF)
				{
					$regpid=$rq->fields['regpid'];
					$st="SELECT A.pid FROM regpatient A WHERE A.regpid='$regpid'";
					$rt=$base->dbquery($st);
					if($rt->fields['pid']==0)
						$otc+=1;
					$rq->MoveNext();
				}
			}*/	
		}	
	}
	$total_2=$total+$otc;
	$tpl->assign('VTOTAL',$total_2);
	
	$mod = $this->get_var('mod');
	$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&dolist=yes&is_excel=1&'.MYSID.'\');"  class="buttons">';
	
	$tpl->assign(array(
	'mod'			=> $mod,
	'EXCEL'			=> $save_to_excel,
	'Laporan_Dokter_Rujukan' => $base->getlang('LAPORAN DOKTER PENGIRIM'),
	'Perioda_Tanggal' => $base->getlang('Perioda Tanggal'),
	'Lihat'			=> $base->getlang('Lihat'),
	'Sampai'		=> $base->getlang('Sampai'),
	'NO'			=> $base->getlang('NO'),
	'NAMA_DOKTER'	=> $base->getlang('NAMA DOKTER'),
	'JUMLAH'		=> $base->getlang('JUMLAH'),
	'Jumlah Pasien'	=> $base->getlang('Jumlah Pasien'),
	));
		
	$this->tpl=$tpl;
}/*}}}*/

function sub_laboratorium_menu_setup ($base)//*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub_lab.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array(
      'SUBMODULENAME' => $base->getLang('Setup Laboratorium')));
		$menus = array(
		$base->getLang('Setup Parameter') => '?mod=laboratory_parameter&' . MYSID,
              	$base->getLang('Setup Kategori')=> '?mod=laboratory_paramgroup&' . MYSID,
				$base->getLang('Setup Group Deases')=> '?mod=laboratory_group_deases&' . MYSID,
              	$base->getLang('Tambah Test')=>'?mod=laboratory_newtest&'.MYSID,
              	$base->getLang('Daftar Tes') => '?mod=laboratory_listjob&' . MYSID,
				$base->getLang('Update Nilai Normal Sementara') => '?mod=upload_labnormal&cmd=upload_form_normal&'.MYSID,
				$base->getLang('Upload Tarif Lab') => '?mod=upload_tarif_lab&'.MYSID,
				$base->getLang('List Consumables') => '?mod=upload_labnormal&cmd=list_consumable&'.MYSID,
					//menu nilai normal
				$base->getLang('Nilai Normal') => '?mod=laboratory_nilai_referensi&'.MYSID,
		 				 );

		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'AHREF' => $v,
					'TITLE' => $k,
					));
			$tpl->parseConcatDynamic('lst');
		}
    $this->tpl =& $tpl;
	}/*}}}*/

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
    else return $this->sub_view_flow($base);
  }/*}}}*/

 /** ------- Laboratorium param group list ------**/
	function sub_laboratorium_paramgroup($base)/*{{{*/
	{
	#$base->db->debug=true;
    
	$tpl = $base->_get_tpl('laboratory_paramgroup_list.html');
	$tpl ->defineDynamicBlock('row');

	$this->_static_vars_paramgroup($base,$d,$tpl);
	$tpl->assign('TAMBAH' , $base->getLang('Tambah Kategori'));
	
	$kosong = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='3'><center><font color='red'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>";

	$nama_kategori = $this->get_var('nama_kategori','','txt');

	$tpl->assign(array(
		'VCARIKAT' => $nama_kategori,
	));

	if($nama_kategori!='') $sql_filter = " AND LOWER(lpgrname) LIKE '%".strtolower($nama_kategori)."%' ";

	$sql = "select a.* 
			FROM lab_paramgroup a 
			WHERE 1=1 ".$sql_filter."
			ORDER by a.lpgid,a.no_urut";
	$rs = $base->dbquery($sql);

	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();

	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l= "";
	$links = $p->getlinks("all","on");

	if($count_row > $base->kcfg['maxnum'])
	{
		for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
		$tpl->assign('PREVNEXT','');
	}

	if($rs->EOF)
	{	
		$tpl->assign('row','');
		$tpl->assign('KOSONG',$kosong);
	}
	$num=(@intval($this->Q['row']))*15;
	$no = '1';
	while(!$rs->EOF)
	{
		$tpl->assign('KOSONG','');
		$tpl->assignDynamic('row',array(
					'NO'			=>	$rs->fields['no_urut'],
					'KAT'			=>	$rs->fields['lgname'],
					'VNAMA_KATAGORI' => $rs->fields['lpgrname'],
					'VNAMA_GROUP' => $rs->fields['lpgrname'],
					'VKETERANGAN' =>"&nbsp;".$rs->fields['keterangan'],
					'GID'					=> $rs->fields['lpgid']
				));

		$tpl->parseConcatDynamic('row');
		$no++;
		$rs->moveNext();
	}

	$this->tpl = $tpl;
	}/*}}}*/

/**--- From add / edit Paramgroup ---- **/
	function sub_laboratorium_paramgroup_add($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("laboratory_paramgroup_add.html");
    $this->_static_vars_paramgroup($base,$d,$tpl);
		
		$lpgid = @intval($this->get_var('lpgid'));

		$action = $this->Q['action'];
		
		if ($action == 'edit'){
		$button = "Ubah Kategori";
		$act = "edit";
		}else{
		$act = "add";
		$button = "Simpan";}
		
		$tpl->assign('TAMBAH',$base->getLang($button));
		$tpl->assign('VACTION',$act);

		$sql	= "select * from lab_paramgroup WHERE lpgid='$lpgid'";
		$rs		= $base->dbQuery($sql);

    //custom COA
    $coa = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '4%' AND allow_post=TRUE
                ORDER BY coacode");
    $coaout = $coa->getMenu2("coaid",$rs->fields['coaid'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coain = $coa->getMenu2("coaid_inpatient",$rs->fields['coaid_inpatient'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coajpin = $coa->getMenu2("coaid_cost_jp_in",$rs->fields['coaid_cost_jp_in'],true,false,0,'class="textbox"');
    $coa->moveFirst();
    $coajpout = $coa->getMenu2("coaid_cost_jp_out",$rs->fields['coaid_cost_jp_out'],true,false,0,'class="textbox"');

    $coa_prov = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE coacode LIKE '2%' AND allow_post=TRUE
                ORDER BY coacode");
    $coaprov = $coa_prov->getMenu2("coaid_provision",$rs->fields['coaid_provision'],true,false,0,'class="textbox"');
    // bahp
    $coa->movefirst();
    $coabahpin = $coa->getMenu2("coaid_sales_bahp_in",$rs->fields['coaid_sales_bahp_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
    $coabahpout = $coa->getMenu2("coaid_sales_bahp_out",$rs->fields['coaid_sales_bahp_out'],true,false,0,'class="textbox"');

    // other
    $coa->movefirst();
        $coaotherin = $coa->getMenu2("coaid_cost_other_in",$rs->fields['coaid_cost_other_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coaotherout = $coa->getMenu2("coaid_cost_other_out",$rs->fields['coaid_cost_other_out'],true,false,0,'class="textbox"');

    // doctor
    $coa->movefirst();
        $coadoctorin = $coa->getMenu2("coaid_doctor_in",$rs->fields['coaid_doctor_in'],true,false,0,'class="textbox"');
    $coa->movefirst();
        $coadoctorout = $coa->getMenu2("coaid_doctor_out",$rs->fields['coaid_doctor_out'],true,false,0,'class="textbox"');


    $coa_cinp = $base->dbquery("SELECT coalesce(coacode || ' :: ' || coaname),coaid
                FROM gl_coa
                WHERE ( coacode LIKE '4%' or coacode LIKE '5%')
                AND allow_post=TRUE
                ORDER BY coacode");
    $coacostinp = $coa_cinp->getMenu2("coaid_cost_inpatient",$rs->fields['coaid_cost_inpatient'],true,false,0,'class="textbox"');
    $coa_cinp->moveFirst();
    $coacost = $coa_cinp->getMenu2("coaid_cost",$rs->fields['coaid_cost'],true,false,0,'class="textbox"');
 

   $show_coa = '';
   if ((intval($rs->fields['coaid']) != 0) || (intval($rs->fields['coaid_inpatient']) != 0))
   {
     $show_coa = 'yes';
   }

   $tpl->assign(array(
          'SHOW_COA'  => $show_coa,
          'COAIDIN' =>  $base->getLang('COA INCOME INPATIENT'),
          'COAIDOUT'  =>  $base->getLang('COA INCOME OUTPATIENT'),
          'COAPROV' =>  $base->getLang('COA PROVISION'),
          'COACOSTOUT'  =>  $base->getLang('COA COST OUTPATIENT'),
          'COACOSTINP'  =>  $base->getLang('COA COST INPATIENT'),

          'COAJPIN'   =>  $base->getLang('COA JP INPATIENT'),
          'COAJPOUT'    =>  $base->getLang('COA JP OUTPATIENT'),
          'COABAHPIN'   =>  $base->getLang('COA BAHP INPATIENT'),
          'COABAHPOUT'  =>  $base->getLang('COA BAHP OUTPATIENT'),
          'COAOTHERIN'  =>  $base->getLang('COA OTHER INPATIENT'),
          'COAOTHEROUT' =>  $base->getLang('COA OTHER OUTPATIENT'),
          'COADOCTORIN'  =>  $base->getLang('COA DOCTOR INPATIENT'),
          'COADOCTOROUT' =>  $base->getLang('COA DOCTOR OUTPATIENT'),

          'VCOAIDIN'  =>  $coain,
          'VCOAIDOUT' =>  $coaout,
          'VCOAPROV'  =>  $coaprov,
          'VCOACOST'  =>  $coacost,
          'VCOACOSTINP' =>  $coacostinp,

          'VCOAJPIN'    =>  $coajpin,
          'VCOAJPOUT'   =>  $coajpout,
          'VCOABAHPIN'  =>  $coabahpin,
          'VCOABAHPOUT' =>  $coabahpout,
          'VCOAOTHERIN' =>  $coaotherin,
          'VCOAOTHEROUT'  =>  $coaotherout,
          'VCOADOCTORIN' =>  $coadoctorin,
          'VCOADOCTOROUT'=>  $coadoctorout,
  ));

   		$pplid_medik = $this->_cb_pos_pl($base,'pplid_medik',$rs->fields['pplid_medik']);
        $pplid_perawat = $this->_cb_pos_pl($base,'pplid_keperawatan',$rs->fields['pplid_keperawatan']);
        $pplid_bhp = $this->_cb_pos_pl($base,'pplid_bhp',$rs->fields['pplid_bhp']);
        $tpl->assign(array(
            'cb_tindakan_medik' => $pplid_medik,
            'cb_tindakan_perawat' => $pplid_perawat,
            'cb_bhp' => $pplid_bhp,
        ));

		/*
		$lgid = $rs->fields['lgid'];
		$rc = $base->dbQuery('select lgname,lgid from lab_group order by lgid');
		$vgroup = $rc->getMenu2('lgid', $lgid, false, false,0,'class="textbox"');
		$tpl ->assign('VGROUP',$vgroup);*/
		
		if($rs->EOF)
		{
			$tpl ->assign('VNO','');			
			$tpl ->assign('VNAMA_GROUP','');
			$tpl ->assign('VKETERANGAN','');
			$tpl ->assign('VLPGID','');
		}

		while (!$rs->EOF)
		{
			$tpl->assign('VNO' ,$rs->fields['no_urut']);
			$tpl->assign('VLPGID' ,$rs->fields['lpgid']);
			$tpl->assign('VNAMA_GROUP' ,$rs->fields['lpgrname']);
			$tpl->assign('VKETERANGAN' ,$rs->fields['keterangan']);
							
		$rs->moveNext();
		}
	
    $this->tpl =& $tpl;
  }/*}}}*/

	/** --- Action from for add ,edit  and delete data ---- **/
		function sub_laboratorium_paramgroup_act($base)/*{{{*/
  {
		
		($this->P['action'] != '')? $action = $this->P['action'] : $action = $this->Q['action'];
		($this->P['lpgid'] != '') ? $lpgid	= $this->P['lpgid'] : $lpgid = $this->Q['lpgid'];
	
		$record = array(
							'lpgrname'		=> $this->P['lpgrname'],
							'keterangan'	=> $this->P['keterangan'],
							//'lgid'			=> $this->get_var('lgid'),
							'no_urut'		=> $this->get_var('no_urut'),
							'modify_id'   => $_SESSION['userdata']->pid,
							'pplid_medik' => $this->P['pplid_medik'],
							'pplid_keperawatan' => $this->P['pplid_keperawatan'],
							'pplid_bhp' => $this->P['pplid_bhp'],
						);

    if ($this->get_var('show_coa')!='yes')
    {
      //custom coa, biar cepet
      foreach ($this->P as $k=>$v)
      {
        if (substr($k,0,5) == 'coaid')
        {
          $record[$k] = null;
        }
      }
    }
    else
    {
      //custom coa, biar cepet
      foreach ($this->P as $k=>$v)
      {
        if (substr($k,0,5) == 'coaid')
        {
          $record[$k] = $v;
        }
      }
    }

	
		if($action == 'add')  // add data 
		{
			$sqc = "select lpgid from lab_paramgroup where no_urut = ".$this->P['no_urut'];
			$rc = $base->dbQuery($sqc);
			if(!$rc->EOF) {
				die('<script language="javascript">
						alert(\''.$base->getLang('Queue Number Sudah Ada').'\');
						window.location.replace(\'?mod=laboratory_paramgroup_add&'.MYSID.'\');
					</script>');
			}
			
			$record['create_id'] = $_SESSION['userdata']->pid;
			$sql = "SELECT * FROM lab_paramgroup";
			$rs = $base->dbquery($sql);
			$sql_add = $base->db->getInsertSQL($rs,$record);
			$base ->dbQuery($sql_add);
		}

		if($action == 'edit')  // edit data 
		{
			$sqc = "select lpgid from lab_paramgroup where lpgid <> ".$lpgid." and no_urut = ".$this->P['no_urut'];
			$rc = $base->dbQuery($sqc);
			if(!$rc->EOF) {
				die('<script language="javascript">
						alert(\''.$base->getLang('Queue Number Sudah Ada').'\');
						window.location.replace(\'?mod=laboratory_paramgroup_add&lpgid='.$lpgid.'&action=edit&'.MYSID.'\');
					</script>');
			}
			
			$sql = "SELECT * FROM lab_paramgroup where lpgid='$lpgid'";
			$rs = $base->dbquery($sql);
			$sql_edit = $base->db->GetUpdateSQL($rs,$record);
			$base ->dbQuery($sql_edit);
		}

		if($action == 'delete')  // delete data 
		{
			// cek apakah sudah dipakai atau belum
			$cek = $base->dbGetone("SELECT lpid FROM laboratory_param WHERE lpgid ='$lpgid' ");
			if($cek!='')
			{
				die('<script language="javascript">
						alert(\''.$base->getLang('Gagal Hapus. Group Parameter sudah digunakan.').'\');
						window.location.replace(\'?mod=laboratory_paramgroup&'.MYSID.'\');
					</script>');				
			}

			$sql = "DELETE FROM lab_paramgroup where lpgid='$lpgid'";
			$base->dbquery($sql);
			//return $this->sub_laboratorium_paramgroup($base);
				die('<script language="javascript">
						alert(\''.$base->getLang('Data berhasil dihapus.').'\');
						window.location.replace(\'?mod=laboratory_paramgroup&'.MYSID.'\');
					</script>');
		}

		//$this->sub_laboratorium_paramgroup($base);

		die("<script>alert('".$base->getLang('Data berhasil disimpan.')."');window.close();window.opener.location.reload();</script>");
	}/*}}}*/

	function sub_laboratorium_parameter_search($base) /*{{{*/
	{
		$lpgid = $this->get_var('lpgid');
		die("<script language='javscript'>window.location.replace('?mod=laboratory_parameter&lpgid=$lpgid');</script>");
	} /*}}}*/
	
/** ------- Laboratorium parameter ------**/

	function sub_laboratorium_parameter($base)/*{{{*/
	{
	//$base->db->debug=true;

			$is_excel = $this->get_var('mode') == 'is_excel';
			$is_print = $this->get_var('mode') == 'is_print';
			if ($is_excel)
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laboratory_parameter_list.xls');
				$tpl = $base->_get_tpl('laboratory_parameter_list_prn.html');

				$filename   = $base->kcfg['basedir']."/images/style.css";
				$fd         = fopen ($filename, "r");
				$css        = fread ($fd, filesize ($filename));
				fclose ($fd);

				$tpl->assign('STYLE.CSS', $css);
				$this->no_format_money = true;
			} else {
				$tpl = $base->_get_tpl('laboratory_parameter_list.html');
			}

	$tpl ->defineDynamicBlock('row');
	$key = $this->get_var('key');
	if($this->get_var('action')=="" && $act=="")
		unset($_SESSION['input_brg']);
	$this->_static_vars_parameter($base,$d,$tpl);
		
	$tpl->assign('TAMBAH' , $base->getLang('Tambah Parameter'));
	
	$mod = $this->get_var('mod','laboratory_parameter');
	
	if($mod=='setup_lab')
	{
		$mod_add	= 'setup_lab_add';
		$mod_edit	= 'setup_lab_add';
	}
	else
	{
		$mod_add	= 'laboratory_parameter_add';
		$mod_edit	= 'laboratory_parameter_add';
	}
	
	$tpl->assign('mod', $mod);
	$tpl->assign('key', $this->get_var('key'));
	$tpl->assign('SID', MYSID);
	
	$lpgid = $this->get_var('lpgid');
	$status_test = $this->get_var('status_test');
	$status_parameter = $this->get_var('status_parameter','t');
	
	$sql2   = "SELECT lpgrname, lpgid FROM lab_paramgroup ORDER BY lpgrname";
    $rs2    = $base->dbQuery($sql2);
	$lpgcb =  $rs2->getMenu2('lpgid',$lpgid,true,false,0, 'id="fgid" class="textbox"');
	$tpl->assign(array(
		'LPGCB'=> $lpgcb,
		'STATUS_PARAMETER' => $status_parameter,
		'STATUS_TEST' => $status_test,
	));
	#var_dump(trim($key));
	
	$kosong = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='red'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>";

	$sql = "select a.*, b.lpgrname FROM laboratory_param a LEFT JOIN lab_paramgroup b ON a.lpgid = b.lpgid where 1=1 ";
	$sql .= ($key!='')?" AND (lower(a.lpname) like '%".strtolower(trim($key))."%' OR lower(b.lpgrname) like '%".strtolower(trim($key))."%') ":"";

	if($lpgid != "") $sql .= " AND b.lpgid = '$lpgid' ";
	if($status_test  != "") $sql .= " AND a.is_test = '$status_test'";
	if($status_parameter  != "x") $sql .= " AND a.is_active = '$status_parameter'";
	
	$sql .= " ORDER by b.lpgrname, a.lpname";
	$rs = $base->dbquery($sql);
	
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount(); // TERAK

	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l= "";
	$links = $p->getlinks("all", "on");

	if($count_row > $base->kcfg['maxnum'])
	{
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] ."&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	}else{
		$tpl->assign('PREVNEXT','');
	}

	if($rs->EOF)
	{	
		$tpl->assign('row','<tr><td colspan=15>Data tidak ditemukan</td></tr>');
		$tpl->assign('KOSONG',$kosong);
	}
	$num=(@intval($this->Q['row']))*20;
	$no = '1';
    
    $sql_one = $base->dbGetOne("SELECT fgid FROM firm_group LIMIT 1");    
    
	while(!$rs->EOF)
	{
		$dp = new dateparse;
		if($rs->fields['lpid'] !=''){
	          $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, laboratory_tarif b where a.pid=b.modify_id AND b.lpid=".$rs->fields['lpid']." ORDER BY b.modify_time DESC LIMIT 1");
	          $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
	          $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
	      }

		$tpl->assign('KOSONG','');
		$tpl->assignDynamic('row',array(
			'VNO'				=> $no+$num,
			'VLPID'				=> $rs->fields['lpid'],
			'VID_KONSOL' => $rs->fields['id_konsol'],
			// 'VNAMA_PARAM' 		=> (($rs->fields['lpgrname']=='') ? '' : $rs->fields['lpgrname'] ).'-'.$rs->fields['lpname'],
			'VGROUP'			=> ($rs->fields['lpgrname']=='') ? '' : $rs->fields['lpgrname'],
			'VNAMA_PARAM' 		=> $rs->fields['lpname'],
			'VSATUAN' 			=> $rs->fields['lpsatuan'],
			'VKETERANGAN' 		=> $rs->fields['lpketerangan'],
			'GID'				=> $rs->fields['lpid'],
			'MOD_EDIT'			=> $mod_edit,
			'FGID'      		=> $sql_one,
			'OLDACTIVE'			=> $rs->fields['is_active'],
			'HAPUS'				=> ($rs->fields['is_active']=='t') ? $base->getLang('Non Aktifkan') : $base->getLang('Aktifkan'),
			'CLASSNONACTIVE'	=> ($rs->fields['is_active']=='t') ? '' : 'class="red"',
			'stat'	=> ($rs->fields['is_active']=='t') ? 'Nonaktif' : 'Aktif',
			'VHISTORY_EDIT'   =>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
			'VIS_HEADER'	  => ($rs->fields['is_header'] == 't') ? 'Ya' : 'Tidak',
			'VIS_TEST'	  => ($rs->fields['is_test'] == 't') ? 'Ya' : 'Tidak',
			'VKODE_LIS'	  => $rs->fields['kode_lis'],
			
		));

		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
		$no++;
	}
	$tpl->assign('MOD_ADD',$mod_add);
	$this->tpl = $tpl;
	}/*}}}*/


	function sub_laboratorium_parameter11082020($base)/*{{{*/
	{
	//$base->db->debug=true;
	$tpl = $base->_get_tpl('laboratory_parameter_list.html');
	$tpl ->defineDynamicBlock('row');
	$key = $this->get_var('key');
	if($this->get_var('action')=="" && $act=="")
		unset($_SESSION['input_brg']);
	$this->_static_vars_parameter($base,$d,$tpl);
		
	$tpl->assign('TAMBAH' , $base->getLang('Tambah Parameter'));
	
	$mod = $this->get_var('mod','laboratory_parameter');
	
	if($mod=='setup_lab')
	{
		$mod_add	= 'setup_lab_add';
		$mod_edit	= 'setup_lab_add';
	}
	else
	{
		$mod_add	= 'laboratory_parameter_add';
		$mod_edit	= 'laboratory_parameter_add';
	}
	
	$tpl->assign('mod', $mod);
	$tpl->assign('key', $this->get_var('key'));
	$tpl->assign('SID', MYSID);
	
	#var_dump(trim($key));
	
	$kosong = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='red'>".$base->getLang('Tidak ada data')." !</font></center></td></tr>";

	$sql = "select a.*, b.lpgrname FROM laboratory_param a LEFT JOIN lab_paramgroup b ON a.lpgid = b.lpgid ";
	$sql .= ($key!='')?" where (lower(a.lpname) like '%".strtolower(trim($key))."%' OR lower(b.lpgrname) like '%".strtolower(trim($key))."%') ":"";
	$sql .= " ORDER by b.lpgrname, a.lpname";
	$rs = $base->dbquery($sql);
	
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount(); // TERAK

	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l= "";
	$links = $p->getlinks("all", "on");

	if($count_row > $base->kcfg['maxnum'])
	{
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] ."&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	}else{
		$tpl->assign('PREVNEXT','');
	}

	if($rs->EOF)
	{	
		$tpl->assign('row','<tr><td colspan=15>Data tidak ditemukan</td></tr>');
		$tpl->assign('KOSONG',$kosong);
	}
	$num=(@intval($this->Q['row']))*20;
	$no = '1';
    
    $sql_one = $base->dbGetOne("SELECT fgid FROM firm_group LIMIT 1");    
    
	while(!$rs->EOF)
	{
		$dp = new dateparse;
		if($rs->fields['lpid'] !=''){
	          $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, laboratory_tarif b where a.pid=b.modify_id AND b.lpid=".$rs->fields['lpid']);
	          $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
	          $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
		}

		$tpl->assign('KOSONG','');
		$tpl->assignDynamic('row',array(
			'VNO'				=> $no+$num,
			'VLPID'				=> $rs->fields['lpid'],
			'VNAMA_PARAM' 		=> (($rs->fields['lpgrname']=='') ? '' : $rs->fields['lpgrname'] ).'-'.$rs->fields['lpname'],
			'VSATUAN' 			=> $rs->fields['lpsatuan'],
			'VKETERANGAN' 		=> $rs->fields['lpketerangan'],
			'GID'				=> $rs->fields['lpid'],
			'MOD_EDIT'			=> $mod_edit,
			'FGID'      		=> $sql_one,
			'OLDACTIVE'			=> $rs->fields['is_active'],
			'HAPUS'				=> ($rs->fields['is_active']=='t') ? $base->getLang('Non Aktifkan') : $base->getLang('Aktifkan'),
			'CLASSNONACTIVE'	=> ($rs->fields['is_active']=='t') ? '' : 'class="red"',
			'VHISTORY_EDIT'   =>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
		));

		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
		$no++;
	}
	$tpl->assign('MOD_ADD',$mod_add);
	$this->tpl = $tpl;
	}/*}}}*/

  function sub_list_parameter($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('laboratory_parameter_checklist.html'); // SENIN
    $tpl2->defineDynamicBlock('row');
    
    $param = trim($this->get_var("param"), ";");
    $param = explode(";", $param);
    //print_r($param);

    $sql = "SELECT lpid,lpname
      FROM laboratory_param a
      ORDER BY lpname";
    $rs = $base->dbquery($sql);
    $maxelement=0;
    while (!$rs->EOF)
    {
        $srch = array_search($rs->fields['lpid'], $param);
        
        if($srch === false)
        {
            $ch = "";
            $bgcolor = "";
        }
        else
        {
            $ch = "checked";
            $bgcolor = "#BEBEBE";
        }
        
      $tpl2->assignDynamic('row',array(
          'RADIO' =>  $rs->fields['lpname'],
          'DISABLE' => $disable,
          'BGCOLOR' => $bgcolor,
          'LPID' => $rs->fields['lpid'],
          'VCHECKED' => $ch,
          'BGCOLOR' => $bgcolor
          ));
      $tpl2->parseConcatDynamic('row');
      $rs->moveNext();
      $maxelement++;
    }
    $tpl2->assign('MAXELEMENT',$maxelement);//RIOOOO
    $tpl2->assign('Tutup',$base->getLang('Tutup'));
    $this->tpl = $tpl2;
  }/*}}}*/
  
  
  
  //Penambahan revisi tampilan list tarif
  //By Erik ^_^
  function sub_list_tarif($base)/*{{{*/
  {
	//  $base->db->debug = true;
	  
    $tpl2 = $base->_get_tpl('laboratory_list_tarif_new.html'); // SENIN
    $tpl2->defineDynamicBlock('row');
    
    //$ttid = $this->get_var("ttid");
    $lpid = $this->get_var("lpid");
    $fgid = $this->get_var("fgid");
    $mode = $this->get_var("mode");
    $tdkname = $this->get_var('tdkname');
	$from = $this->get_var("from");
    if($from == 'crm')
		$disp_crm = 'style="display:none;"';
	else
		$disp_crm = '';
		
    $sql2   = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
    $rs2    = $base->dbQuery($sql2);
	$cbfgid =  $rs2->getMenu2('fgid',$fgid,false,false,0, 'id="fgid" class="textbox"');
    
    //$sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttname";
	//$rs3  = $base->dbQuery($sql3);
	//$cbttid =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' id="ttid" class="textbox"');
    $use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
    if($use_skb=='f')
	{
		$tpl2->assign(array( 'VIEWASKES'	=> "none", ));
	}
		   
	$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
	$periode_id = $this->get_var('periode_id',$curr_periode_id);		
	$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
		 FROM periode_tarif ORDER BY periode_start DESC";
	$rs4  = $base->dbQuery($sql4);
	$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');		
	
	$tpl2->Assign(array(
		'Periode' => $base->getLang('Periode'),
		'CMBPERIODE' => $cmb_periode,
		'PERIODE_ID' => $periode_id,
	));

    //tampilan atas
    $tpl2->assign(array(
    'TITLE'		=> $base->getLang('Tarif Laboratorium'),
    'TDK_NAME'	=> $base->getLang('Nama Tindakan'),
    'VTDK_NAME'	=> $tdkname,
    'FIRMGRUP'	=> $base->getLang('Tarif Group Perusahaan'),
    'CBFGID'    => $cbfgid,
    'TRFGRUP'	=> $base->getLang('Tarif Dokter'),
    //'CBTTID'    => $cbttid,
    'PARAMACT'  => "mod=laboratory_noheader&cmd=list_tarif&".MYSID,
    'PARAM'     => str_replace("&mode=edit", "", $_SERVER["QUERY_STRING"])."&mode=edit",
    'PARAMF'    => str_replace("&fgid={$fgid}", "", $_SERVER["QUERY_STRING"]),
    //'PARAMT'    => str_replace("&ttid={$ttid}", "", $_SERVER["QUERY_STRING"]),
    ));
    //tabel header
    $tpl2->assign(array(
    'KLASNAME'	=> $base->getLang('Nama Kelas'),
    'COSTDR'	=> $base->getLang('Tarif Dokter'),
    'SALESRS'	=> $base->getLang('Tarif RS'),
    'BAHP'		=> $base->getLang('BAHP'),
    'COSTJP'	=> $base->getLang('JP'),
    'COSTOTH'   => $base->getLang('Other'),
    'THARGA'	=> $base->getLang('Total Harga'),
    'SKB'  	    => $base->getLang('SKB'),
	'IURBAYAR'  => $base->getLang('Iurbayar'),
	'DISPCRM'	 => $disp_crm,
    ));
    
    $tpl2->assign(array(
		"AddEdit" => $base->getLang('Add/Edit'),
		"SID"     => MYSID,
		"LPID"    => $lpid,
		"FGID"    => $fgid,
		"PERIODE_ID"    => $periode_id
    ));
    
    if ($mode=="edit")
    { 
        $tpl2->assign("SUBMIT", "<input class=\"btn btn-default\" type=\"submit\" name=\"submit\" value=\"submit\">");
        $tpl2->assign("BATAL", "<input class=\"btn btn-default\" type=\"button\" name=\"batal\" value=\"Batal\" id=\"batal\"  >");
    }
    else
    {
        $tpl2->assign("SUBMIT", "<input class=\"btn btn-default\" type=\"button\" name=\"submitBtn3\" value=\"Add/Edit\" id=\"addedit\" ".$disp_crm." />");
        $tpl2->assign("BATAL", "<input class=\"btn btn-default\" type=\"button\" name=\"submitBtn2\" value=\"Tutup\"  onclick=\"window.close();\" />");
    }
    
    $sql = "SELECT a.*, b.cost_dr, b.cost_jp, b.cost_other, b.sales_rs, b.ltid, b.sales_bahp,
                   b.tarif, b.skb, (b.tarif - b.skb) as iurbayar , b.kso
            FROM hotel_class a LEFT JOIN laboratory_tarif b 
            	 ON (b.hcid=a.hcid AND b.lpid={$lpid} AND b.fgid={$fgid} AND periode_id = {$periode_id})        
	        WHERE a.is_delete IS NOT TRUE 
			ORDER BY a.hcid";
    $rs    = $base->dbquery($sql);
    $width = "width: 90px";
	$i     = 0;
    while (!$rs->EOF)
    {
      // sales rs ada lah gabungan jp, other, bahp, jadi kalau mau di pisah mesti dikurangi
	  $salesrs  = $rs->fields['sales_rs'] - $rs->fields['cost_jp'] -$rs->fields['sales_bahp'] -$rs->fields['cost_other'];
	  	
	  $ltid     = $rs->fields['ltid'];
	  $hcid     = $rs->fields['hcid'];
	  $hcid_text = "<input type=\"hidden\" name=\"hcid[]\" value=\"{$hcid}\" /> ";
	  $ltid_text = "<input type=\"hidden\" name=\"ltid[]\" value=\"{$ltid}\" /> ";  
	  $klasname = $rs->fields['class_name'] ? $rs->fields['class_name'] : "0";
		
      $i++;
      if ($mode=="edit")
      {     
        
        $costdr   = $rs->fields['cost_dr'];
		$costjp   = $rs->fields['cost_jp'];
		$sales_bahp   = $rs->fields['sales_bahp'];
		$costoth  = $rs->fields['cost_other'];
		$salesrs  = $salesrs;
		$total    = $rs->fields['tarif'];     
		$skb      = $rs->fields['skb'];                  
		$iurbayar = $rs->fields['iurbayar'];               
		$kso 	  = $rs->fields['kso'];
                  
        $costdr   = "<input style=\"{$width}\" type=\"text\" name=\"cost_dr[]\"    value=\"".$costdr."\"   id=\"cost_dr".$i."\"    onchange=\"re_cal(".$i.")\"  onkeypress=\"return cek_angka(event);\" /> ";
        $costjp   = "<input style=\"{$width}\" type=\"text\" name=\"cost_jp[]\"    value=\"".$costjp."\"   id=\"cost_jp".$i."\"    onchange=\"re_cal(".$i.")\"  onkeypress=\"return cek_angka(event);\" /> ";
        $sales_bahp   = "<input style=\"{$width}\" type=\"text\" name=\"sales_bahp[]\"    value=\"".$sales_bahp."\"   id=\"sales_bahp".$i."\"    onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\"/> ";
        $costoth  = "<input style=\"{$width}\" type=\"text\" name=\"cost_other[]\" value=\"".$costoth."\"  id=\"cost_other".$i."\" onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
        $salesrs  = "<input style=\"{$width}\" type=\"text\" name=\"sales_rs[]\"   value=\"".$salesrs."\"  id=\"sales_rs".$i."\"   onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
        $total    = "<input style=\"{$width}\" type=\"text\" name=\"total[]\"      value=\"".$total."\"    id=\"total".$i."\"      readonly=\"readonly\" /> ";
		$skb      = "<input style=\"{$width}\" type=\"text\" name=\"skb[]\"        value=\"".$skb."\"      id=\"skb".$i."\"        onchange=\"re_cal(".$i.")\" onkeypress=\"return cek_angka(event);\" /> ";
		$iurbayar = "<input style=\"{$width}\" type=\"text\" name=\"iurbayar[]\"   value=\"".$iurbayar."\" id=\"iurbayar".$i."\"   readonly=\"readonly\" /> ";
		$kso = "<input style=\"{$width}\" type=\"text\" name=\"kso[]\"   		value=\"".$kso."\" 		id=\"kso".$i."\"  onkeypress=\"return cek_angka(event);\" /> ";
      }
	  else
	  {
		  $costdr   = $rs->fields['cost_dr'] ? $this->format_money2($base, $rs->fields['cost_dr']) : "0";
		  $costjp   = $rs->fields['cost_jp'] ? $this->format_money2($base, $rs->fields['cost_jp']) : "0";
		  $sales_bahp   = $rs->fields['sales_bahp'] ? $this->format_money2($base, $rs->fields['sales_bahp']) : "0";
		  $costoth  = $rs->fields['cost_other'] ? $this->format_money2($base, $rs->fields['cost_other']) : "0";
		  $salesrs  = $salesrs ? $this->format_money2($base, $salesrs) : "0";
		  $total    = $this->format_money($base,$rs->fields['tarif']);
		  $skb      = $rs->fields['skb'] ? $this->format_money2($base, $rs->fields['skb']) : "0";                    
		  $iurbayar = $rs->fields['iurbayar'] ? $this->format_money2($base, $rs->fields['iurbayar']) : "0";             
		  $kso = $rs->fields['kso'] ? $this->format_money2($base, $rs->fields['kso']) : "0";      
	  }
	          
      $tpl2->assignDynamic('row',array(
		  'VKLASNAME'=> $klasname,
		  'VCOSTDR'  => $hcid_text.$ltid_text.$costdr,
		  'VCOSTJP'  => $costjp,
		  'VBAHP'	 => $sales_bahp,
		  'VCOSTOTH' => $costoth,
		  'VSALESRS' => $salesrs,
		  'VTHARGA'	 => $total,
		  'VSKB'	 => $skb,
		  'VIURBAYAR'=> $iurbayar,
		  'KSO'		 => $kso,
      ));
      $tpl2->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $tpl2->assign('Tutup',$base->getLang('Tutup'));
    $this->tpl = $tpl2;
  }/*}}}*/
  
  function sub_list_tarif_act($base)/*{{{*/
  {
	  //$base->db->debug = true;
	  
      $ltid       = $this->get_var("ltid");
      $cost_dr    = $this->get_var("cost_dr");
      $cost_jp    = $this->get_var("cost_jp");
      $sales_bahp    = $this->get_var("sales_bahp");
      $cost_other = $this->get_var("cost_other");
      $sales_rs   = $this->get_var("sales_rs");  
      $skb        = $this->get_var("skb");
      $kso        = $this->get_var("kso");
      
      $hcid = $this->get_var("hcid");  
      $fgid = $this->get_var("fgid");  
      $lpid = $this->get_var("lpid"); 
	  
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
		
      $tdkname = $this->get_var("tdkname");
      $date = date("d-m-Y  H:i:s");
      $loginid = $_SESSION['userdata']->pid;
      
      $ok = true;      
      for ($i=0; $i<(count($ltid)); $i++)
      { 
        if (!$ok) break;
        $rec["cost_dr"]    = intval($cost_dr[$i]);
        $rec["cost_jp"]    = intval($cost_jp[$i]);
        $rec["sales_bahp"]    = intval($sales_bahp[$i]);
        $rec["cost_other"] = intval($cost_other[$i]);
        $rec["sales_rs"]   = intval($sales_rs[$i] + $cost_jp[$i] + $sales_bahp[$i] + $cost_other[$i]);
        $rec["tarif"]      = $rec["cost_dr"] + $rec["sales_rs"];
        $rec["skb"]        = intval($skb[$i]);
        $rec["kso"]        = intval($kso[$i]);
        
        if ($ltid[$i])
        {
            $rec["modify_time"] = $date;
            $rec["modify_id"] = $loginid;
            
            $sql = "SELECT * FROM laboratory_tarif WHERE ltid=".$ltid[$i];
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);         
        }
        else
        {
            $rec["hcid"] = $hcid[$i];
            $rec["fgid"] = $fgid;
            $rec["periode_id"] = $periode_id;
			$rec["periode_start"] 	= $periode_start;
			$rec["is_active"]		= $is_active;
            $rec["lpid"] = $lpid;
            
            $rec["modify_time"] = $rec["create_time"] = $date;
            $rec["modify_id"] = $rec["create_id"]  = $loginid;
            
            $sql = "SELECT * FROM laboratory_tarif WHERE 1=2";
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getInsertSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);
        }
        $rec = "";unset($rec);
      }

      if($ok)
      {
        $base->db->commitTrans();
        echo "<script>alert('data berhasil disimpan');";
        echo "window.location.replace('?mod=laboratory_noheader&cmd=list_tarif&tdkname={$tdkname}&lpid={$lpid}&periode_id={$periode_id}&fgid={$fgid}&".MYSID."');";
        echo "</script>";
      }
      else
      {
        $base->db->rollBackTrans();
        echo "<script>alert('data gagal disimpan')";
        echo "window.location.replace('?mod=laboratory_noheader&cmd=list_tarif&tdkname={$tdkname}&lpid={$lpid}&periode_id={$periode_id}&fgid={$fgid}&".MYSID."')";
        echo "</script>";
      }
      
  }/*}}}*/
  
  //function sub_list_tarif_old($base)/*{{{*/
  /*{
    $tpl2 = $base->_get_tpl('laboratory_list_tarif.html'); // SENIN
    $tpl2->defineDynamicBlock('row');
    
    $lpid = $this->get_var("lpid");
    $fgid = $this->get_var("fgid");
    $mode = $this->get_var("mode");
    
    $sql_fg = "SELECT a.fgname, a.fgid 
               FROM firm_group a";
    $rs_fg = $base->dbquery($sql_fg);
    $cb_fg = $rs_fg->getMenu2('fgid', $fgid, false,false,0, 'class="textbox" id="cb_fgid"');
    
    $tpl2->assign(array("KLASNAME"=>$base->getLang('Nama Kelas'),
                        "COSTDR"=>$base->getLang('Cost Dr'),
                        "COSTJP"=>$base->getLang('Cost JP'),
                        "COSTOTH"=>$base->getLang('Cost Other'),
                        "SALESRS"=>$base->getLang('Sales RS'),
                        "CBFIRMGRUP"=>$cb_fg,
                        "AddEdit"=>$base->getLang('Add/Edit'),
                        "SID"=>MYSID,
                        "LPID"=>$lpid,
                        "FGID"=>$fgid
    ));
    
    if ($mode=="edit")
    { 
        $batal = $base->getLang('Batal');
        $tpl2->assign("SUBMIT", "<input type=\"submit\" name=\"submit\" value=\"submit\">");
        $tpl2->assign("BATAL", "<input type=\"button\" name=\"batal\" value=\"{$batal}\" id=\"batal\"  >");
    }
    else
    {
        $tpl2->assign("SUBMIT", "");
        $tpl2->assign("BATAL", "");
    }
    
    $sql = "SELECT a.*, b.cost_dr, b.cost_jp, b.cost_other,
                    b.sales_rs, b.ltid 
            FROM 
                hotel_class a LEFT JOIN laboratory_tarif b
                ON (b.hcid=a.hcid AND b.lpid={$lpid} AND b.fgid={$fgid})       
						WHERE a.is_delete IS NOT TRUE                                               
            ORDER BY a.class_name";
    
    $rs = $base->dbquery($sql);
    
    
    
    while (!$rs->EOF)
    {
      
      $klasname = $rs->fields['class_name'] ? $rs->fields['class_name'] : "0";
      $costdr =  $rs->fields['cost_dr'] ? $this->format_money2($base, $rs->fields['cost_dr']) : "0";
      $costjp =  $rs->fields['cost_jp'] ? $this->format_money2($base, $rs->fields['cost_jp']) : "0";
      $costoth =  $rs->fields['cost_other'] ? $this->format_money2($base, $rs->fields['cost_other']) : "0";
      $salesrs =  $rs->fields['sales_rs'] ? $this->format_money2($base, $rs->fields['sales_rs']) : "0";
      $ltid = $rs->fields['ltid'];
      $hcid = $rs->fields['hcid'];
      
      if ($mode=="edit")
      {     
            $hcid_text = "<input type=\"hidden\" name=\"hcid[]\" value=\"{$hcid}\" /> ";
            $ltid_text = "<input type=\"hidden\" name=\"ltid[]\" value=\"{$ltid}\" /> ";            
            $costdr = "<input type=\"text\" name=\"cost_dr[]\" value=\"".$rs->fields['cost_dr']."\" /> ";
            $costjp = "<input type=\"text\" name=\"cost_jp[]\" value=\"".$rs->fields['cost_jp']."\" /> ";
            $costoth = "<input type=\"text\" name=\"cost_other[]\" value=\"".$rs->fields['cost_other']."\" /> ";
            $salesrs = "<input type=\"text\" name=\"sales_rs[]\" value=\"".$rs->fields['sales_rs']."\" /> ";
      }
        
      $tpl2->assignDynamic('row',array(
          'VKLASNAME' => $klasname,
          'VCOSTDR' => $hcid_text.$ltid_text.$costdr,
          'VCOSTJP' => $costjp,
          'VCOSTOTH' => $costoth,
          'VSALESRS' => $salesrs,
          ));
      $tpl2->parseConcatDynamic('row');
      $rs->moveNext();
    }
  
    
    $tpl2->assign('Tutup',$base->getLang('Tutup'));
    $this->tpl = $tpl2;
  }/*}}}*/
  
  //function sub_list_tarif_act_old($base)/*{{{*/
  /*{
      $ltid = $this->get_var("ltid");
      $cost_dr = $this->get_var("cost_dr");
      $cost_jp = $this->get_var("cost_jp");
      $cost_other = $this->get_var("cost_other");
      $sales_rs = $this->get_var("sales_rs");  
      $hcid = $this->get_var("hcid");  
      
      $fgid = $this->get_var("fgid");  
      $lpid = $this->get_var("lpid"); 
      
      $date = date("d-m-Y  H:i:s");
      $loginid = $_SESSION['userdata']->pid;
      
      $ok = true;      
      for ($i=0; $i<(count($ltid)); $i++)
      { 
        if (!$ok) break;
        $rec["cost_dr"] = intval($cost_dr[$i]);
        $rec["cost_jp"] = intval($cost_jp[$i]);
        $rec["cost_other"] = intval($cost_other[$i]);
        $rec["sales_rs"] = intval($sales_rs[$i]);
        $rec["tarif"] = $rec["cost_dr"] + $rec["cost_jp"] + $rec["cost_other"] + $rec["sales_rs"];
        
        if ($ltid[$i])
        {
            $rec["modify_time"] = $date;
            $rec["modify_id"] = $loginid;
            
            $sql = "SELECT * FROM laboratory_tarif WHERE ltid=".$ltid[$i];
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getUpdateSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);         
        }
        else
        {
            $rec["hcid"] = $hcid[$i];
            $rec["fgid"] = $fgid;
            $rec["lpid"] = $lpid;
            
            $rec["modify_time"] = $rec["create_time"] = $date;
            $rec["modify_id"] = $rec["create_id"]  = $loginid;
            
            $sql = "SELECT * FROM laboratory_tarif WHERE 1=2";
            $rs = $base->dbquery($sql);
			$sql_add = $base->db->getInsertSQL($rs, $rec);	   
            $ok = $base ->dbQuery($sql_add);
        }
        
        $rec = "";unset($rec);
      }
      
      if($ok)
      {
        $base->db->commitTrans();
        echo "<script>alert('data berhasil disimpan');";
        echo "window.location.replace('?mod=laboratory_noheader&cmd=list_tarif&lpid={$lpid}&fgid={$fgid}&".MYSID."');";
        echo "</script>";
      }
      else
      {
        $base->db->rollBackTrans();
        echo "<script>alert('data gagal disimpan')";
        echo "window.location.replace('?mod=laboratory_noheader&cmd=list_tarif&lpid={$lpid}&fgid={$fgid}&".MYSID."')";
        echo "</script>";
      }
  }/*}}}*/
    
/**--- From add / edit Parameter ---- **/
	function sub_laboratorium_parameter_add($base)/*{{{*/
  	{
    		$tpl = $base->_get_tpl("laboratory_parameter_add.html");
    		$tpl->defineDynamicBlock(array('row'));
    		$this->_static_vars_parameter($base,$d,$tpl);
          
		$lpid = @intval($this->get_var('lpid'));
    		$jml_col = $this->get_var('jml_col');
    		$jml_row = $this->get_var('jml_row');

		$action = $this->Q['action'];
		
		if ($action == 'edit'){
	  		$button = "Edit Parameter";
		  	$act = "edit";
		  	$fact = "edit&lpid=$lpid";
		}else{
     			return $this->sub_real_param_add($base);
    		}
		
			$tpl->assign(array(
				'Set_parameter_lab'		=> $base->getLang('Pilih Parameter Lab'),
				'Angka' 							=> $base->getLang('Angka'),
				'Text' 								=> $base->getLang('Text'),
				'Negatif/Positif' 		=> $base->getLang('Negatif').'/'.$base->getLang('Positif'),
				'Reaktif/NonReaktif' 	=> $base->getLang('Reaktif').'/ Non'.$base->getLang('Reaktif'),
			)); 
			
		$tpl->assign('TAMBAH',$base->getLang($button));
		$tpl->assign('VACTION',$act);
		$tpl->assign('FACTION',$fact);
        

		$sql	= "select * from laboratory_param WHERE lpid='$lpid'";
		$rs		= $base->dbQuery($sql);
		
		if($rs->EOF){
      			$this->tpl = $base->getMessagePage($base->getLang('Parameter tidak ditemukan'));
      			return;
		}

      		$vjml_col = 1;
      		$vjml_row = 1;

		// while not END OF FILE =============================================
		while (!$rs->EOF){
			$sqm = "select nama_brg, kode_brg 
                    from mst_barang 
                    order by nama_brg";
			$rm = $base->dbQuery($sqm);
			$voa1 = $rm->getMenu2('k_brg', '', false, false, 10, ' style="width:220px" class="textbox"');
			$arr_gkb = explode(':',$rs->fields['group_kode_brg']);
			$gkb = '';
			if(!empty($rs->fields['group_kode_brg']))
			foreach($arr_gkb as $a => $b){
			  	$sqg = "select nama_brg from mst_barang where kode_brg='".$b."'";
			  	$nb = $base->dbGetOne($sqg);
			  	$gkb .= '<option value="'.$b.'">'.$nb.'</option>\n\r';
			}
      
	      		$tpl->assign(array(
	            		'VOA'   => $base->getLang('Obat dan Alat Kesehatan'),
	            		'VOA1'  =>  $voa1,
	            		'gkb' =>  $gkb
	          	));

			$tpl->assign('VLPID' ,$rs->fields['lpid']);
			$tpl->assign('VNAMA_PARAM' ,$rs->fields['lpname']);
			$tpl->assign('VSATUAN' ,$rs->fields['lpsatuan']);
			$tpl->assign(array(
				'VLPKETERANGAN' => $rs->fields['lpketerangan'],
				'VNREFF' => $rs->fields['nreff'],
			));
			
			// case if !$rs->EOF and fields['data'] != ''
	      		if ($rs->fields['data'] != '')
	      		{
	        		$dat = @unserialize($rs->fields['data']);
	        		if (is_array($dat)){
	          			$vjml_col = $dat['jml_col'];
	          			$vjml_row = $dat['jml_row'];
	          
	          			if (is_array($dat['rowtitle']))
	          				foreach ($dat['rowtitle'] as $k=>$v){
	            					if (($jml_row != '') && ($jml_row<($k+1))){
	              						continue;
	            					}
	            				$tpl->assignDynamic('row', array(
	              					'ROWTITLE'  => $base->getLang('Nama Sub  ').($k+1),
	              					'ROWNAME'   => "rowtitle[$k]",
	              					'ROWVALUE'  => $v,	          
	            				));
	            				$tpl->parseConcatDynamic('row');
							
	            				$tpl->assignDynamic('row', array(
	              					'ROWTITLE'  => $base->getLang('N.Reff Sub ').($k+1),
					              		'ROWNAME'   => "reftitle[$k]",
					              		'ROWVALUE'  => $dat['reftitle'][$k],				          
					        ));
	            				$tpl->parseConcatDynamic('row');						
	            				$tpl->assignDynamic('row', array(
					              		'ROWTITLE'  => $base->getLang('Satuan Sub ').($k+1),
					              		'ROWNAME'   => "txttitle[$k]",
					              		'ROWVALUE'  => $dat['txttitle'][$k],				          
						));
	            				$tpl->parseConcatDynamic('row');
	          		}
	
	          		if (is_array($dat['coltitle']))
	          			foreach ($dat['coltitle'] as $k=>$v){
	            				if (($jml_col != '') && ($jml_col<($k+1))){
	              					continue;
	            				}
	            				$tpl->assignDynamic('row', array(
					              'ROWTITLE'  => $base->getLang('Titel Kolom ').($k+1),
					              'ROWNAME'   => "coltitle[$k]",
					              'ROWVALUE'  => $v,
					          
						));
	            				$tpl->parseConcatDynamic('row');
	          			}
		
	        		}
	      		}
			$rs->moveNext();
		} 
		// end while not END OF FILE
		//= ========================================================

		if ($jml_row == ''){
			$xjml_col = $vjml_col;
		      	$xjml_row = $vjml_row;
    		}
    		else {//get value from form{
      			$xjml_col = $jml_col;
      			$xjml_row = $jml_row;
    		}
    		$scol = $srow = '';
    		for ($i=1;$i<=50;$i++){
			if ($xjml_row == $i) 
				$srow .= "\r\n<option value=$i selected>$i</options>";
      			else 
      				$srow .= "\r\n<option value=$i >$i</options>";
    		}
    		
    		for ($i=1;$i<=4;$i++){
      			if ($xjml_col == $i) 
      				$scol .= "\r\n<option value=$i selected>$i</options>";
      			else 
      				$scol .= "\r\n<option value=$i >$i</options>";
    		}

		$tpl->assign(array(
		      'VJMLROW' => $srow,
		      'VJMLCOL' => $scol,      
    		));

	 	// case if jumlah barisnya cuman satu
    		if (($xjml_row == 1) && ($xjml_col == 1)){
      			$tpl->Assign('row','');
    		}
	 	// end if
    
	 	// case if jumlah baris > 1
    		if ($jml_row > $vjml_row){
      			for($k=$vjml_row; $k<$jml_row;$k++){
		        	$tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Nama Sub ').($k+1),
				          'ROWNAME'   => "rowtitle[$k]",
				          'ROWVALUE'  => '',
		        	));
		        	$tpl->parseConcatDynamic('row');
		
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('N.Reff Sub ').($k+1),
				          'ROWNAME'   => "reftitle[$k]",
				          'ROWVALUE'  => $dat['reftitle'][$k],          
			        ));
		        	$tpl->parseConcatDynamic('row');
		
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Satuan Sub ').($k+1),
				          'ROWNAME'   => "txttitle[$k]",
				          'ROWVALUE'  => '',
			        ));
			        $tpl->parseConcatDynamic('row');
				  
		      	}
		}
	 	// end case if

	 	// case col > 1
    		if ($jml_col > $vjml_col){
      			for($k=$vjml_col; $k<$jml_col;$k++){
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Titel Kolom ').($k+1),
				          'ROWNAME'   => "coltitle[$k]",
				          'ROWVALUE'  => '',
			          
			        ));
			        $tpl->parseConcatDynamic('row');
      			}
    		}
	 	// end case col
    		$this->tpl =& $tpl;
  	}/*}}}*/
  	
  	function sub_laboratorium_parameter_add_2($base)/*{{{*/
  	{
// *tambah dropdown list yg berisi data yg ada di tabel lab_param_group (ok)
// *tambah check box is_test dan is_header (ok)
// *tambah check box is_rujukan dan dropdown tipe hasil 1=angka,2=text (ok)
    		$tpl = $base->_get_tpl("laboratory_parameter_add.html");
    		$tpl->defineDynamicBlock(array('row','rowradio'));
    		$tpl->defineDynamicBlock('item_list');
    		$this->_static_vars_parameter($base,$d,$tpl);
		
		//mod untuk membedakan dari lab dan masterdata
		$mod=$this->get_var('mod');
		if($mod=='setup_lab_add')
		{
			$mod_back = 'setup_lab';
			$mod_add = $mod;
			$mod_action = 'setup_lab_act';
		}
		else
		{
			$mod_back = 'laboratory_parameter';
			$mod_add = $mod;
			$mod_action = 'laboratory_parameter_act';
		}
		
		//$lpid = @intval($this->get_var('lpid'));
		$lpid = ($this->get_var('lpid'));
    		//print($jml_col ." ". $jml_row);
            
        $lpgid = $this->get_var('lpgid');        
         #$base->db->debug =true; 
		$tpl->assign(array(
              'LABGRUP' => $base->getLang("Lab Grup"),
              'HIDE'    => 'style="float:left; display: none;"',
              'ISTEST'  => $base->getLang("Is Test"),
              'ISHEADER'=> $base->getLang("Is Header"),
			  'MOD_BACK'		=> $mod_back,
			  'VMOD_ACTION'		=> $mod_add,
			  'MOD_ACT'			=> $mod_action,
        ));
               
		$action = $this->Q['action'];
		//print("ACTION = ". $action ."<br>");
		//print($action);
		if ($action == 'edit'){			
	  		$button = "Edit Parameter";
		  	$act = "edit";
		  	$fact = "edit&lpid=$lpid";
		}else{			
		$act = "add";
 			return $this->sub_real_param_add($base);
		}
		$jml_col = $this->get_var('jml_col');
		$jml_row = $this->get_var('jml_row');
    		//echo"gak terus";
		//$base->db->debug = true;

		$tpl->assign(array(
			'VLPID' => $lpid,
            'DISP'  => "",
            'FACTION' => $fact,
            'TAMBAH'  => $base->getLang('Submit'),
            'VACTION' => $act	
		));
		

		$sql	= "select * from laboratory_param WHERE lpid='$lpid'";
		$rs		= $base->dbQuery($sql);
		//echo"<pre>";
		//print_r($rs->fields);
		//echo"</pre>";
		if($rs->EOF){
      			$this->tpl = $base->getMessagePage($base->getLang('Parameter tidak ditemukan'));
      			return;
		}

      		$vjml_col = 1;
      		$vjml_row = 1;
      		

		// while not END OF FILE =============================================
		while (!$rs->EOF)
        {		       
            $tpl->assign('TESTCEK' , ($rs->fields['is_test']=="t" ? "checked" : ""));
            $tpl->assign('RUJUKCEK' , ($rs->fields['is_rujukan']=="t" ? "checked" : ""));
            $tpl->assign('HEADCEK' , ($rs->fields['is_header']=="t" ? "checked" : ""));
            $tpl->assign('HIDE',($rs->fields['is_rujukan']=="t" ? "" : "style='display: none;'"));
	    $tpl->assign('VKODE_RUJUK',$rs->fields['kode_rujukan']);
	    $tpl->assign('VURUTAN',$rs->fields['urutan']);
            $tpl->assign('VKODE_LIS',$rs->fields['kode_lis']);
           	$tpl->assign('VID_KONSOL',$rs->fields['id_konsol']); 
						$tpl->assign(array(
									'SEL1' => ($rs->fields['tipe_hasil'] == 1) ? "selected" : "",
									'SEL2' => ($rs->fields['tipe_hasil'] == 2) ? "selected" : "",
									'SEL3' => ($rs->fields['tipe_hasil'] == 3) ? "selected" : "",
									'SEL4' => ($rs->fields['tipe_hasil'] == 4) ? "selected" : "",
						));
						            
            $sql_lpg = "SELECT  a.lpgrname , a.lpgid
                        FROM lab_paramgroup a
                         ORDER BY a.lpgrname";
            $rs_lpg= $base->dbquery($sql_lpg);
        
            $tpl->assign("CBLABGRUP",$rs_lpg->getMenu2('lpgid',$rs->fields['lpgid'],true,false,0,"class='textbox'") );  

            $sql_lpgd = "SELECT c.lpname AS child, c.lpid AS child_id
            			FROM laboratory_param_detail a
            			LEFT JOIN laboratory_param b ON a.lpid_parent = b.lpid
            			LEFT JOIN laboratory_param c ON a.lpid = c.lpid
            			WHERE a.lpid_parent = $lpid
            			ORDER BY a.lpid_urut";
            $rs_lpgd = $base->dbQuery($sql_lpgd);

            if ($rs_lpgd->fields["child_id"])
            {
                while (!$rs_lpgd->EOF)
                {
                    $tpl->assignDynamic('rowradio', array(
    				          'VALUE_RADIO_ID'  => $rs_lpgd->fields["child_id"],
    				          'VALUE_RADIO'   => $rs_lpgd->fields["child"],
    			          
                    ));
                    $tpl->parseConcatDynamic('rowradio');
                    $rs_lpgd->MoveNext();
                }
            }
            else
            {
                $tpl->assign('rowradio',"");
            }
            
			$tpl->assign('VLPID' ,$rs->fields['lpid']);
			$tpl->assign('VNAMA_PARAM' ,$rs->fields['lpname']);
			$tpl->assign('VSATUAN' ,$rs->fields['lpsatuan']);
			$tpl->assign('VCHECK_GROSS' ,($rs->fields['is_gross_net']=='t')?'checked="checked"':'');
			$tpl->assign(array(
				'VLPKETERANGAN' 	=> $rs->fields['lpketerangan'],
				'VNREFF' 			=> $rs->fields['nreff'],
				'CHK_USE_EQUIP_T'	=> $rs->fields['is_use_equip'] == 't' ? 'checked' : '',
				'CHK_USE_EQUIP_F'	=> $rs->fields['is_use_equip'] != 't' ? 'checked' : '',
			));
			
			$rs->moveNext();
		} 
		// end while not END OF FILE
		//= ========================================================

		$rsd = $this->_showDetailAlatPenunjang ($base, $tpl, 2, $lpid);

		if ($jml_row == ''){
			$xjml_col = $vjml_col;
		      	$xjml_row = $vjml_row;
    		}
    		else {//get value from form{
      			$xjml_col = $jml_col;
      			$xjml_row = $jml_row;
    		}
    		$scol = $srow = '';
    		for ($i=1;$i<=50;$i++){
			if ($xjml_row == $i) 
				$srow .= "\r\n<option value=$i selected>$i</options>";
      			else 
      				$srow .= "\r\n<option value=$i >$i</options>";
    		}
    		
    		for ($i=1;$i<=4;$i++){
      			if ($xjml_col == $i) 
      				$scol .= "\r\n<option value=$i selected>$i</options>";
      			else 
      				$scol .= "\r\n<option value=$i >$i</options>";
    		}

		$tpl->assign(array(
		      'VJMLROW' => $srow,
		      'VJMLCOL' => $scol,
		      'VJML_ROW' => $jml_col,
		      'VJML_COL' => $jml_row,
    		));

	 	// case if jumlah barisnya cuman satu
    		if (($xjml_row == 1) && ($xjml_col == 1)){
      			$tpl->Assign('row','');
    		}
	 	// end if
    
	 	// case if jumlah baris > 1
    		if ($jml_row > $vjml_row){    			
      			for($k=$vjml_row; $k<$jml_row;$k++){
		        	$tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Nama Sub ').($k+1),
				          'ROWNAME'   => "rowtitle[$k]",
				          'ROWVALUE'  => '',
		        	));
		        	$tpl->parseConcatDynamic('row');
		
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('N.Reff Sub ').($k+1),
				          'ROWNAME'   => "reftitle[$k]",
				          'ROWVALUE'  => $dat['reftitle'][$k],          
			        ));
		        	$tpl->parseConcatDynamic('row');
		
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Satuan Sub ').($k+1),
				          'ROWNAME'   => "txttitle[$k]",
				          'ROWVALUE'  => '',
			        ));
			        $tpl->parseConcatDynamic('row');
				  
		      	}
		}
	 	// end case if

	 	// case col > 1
    		if ($jml_col > $vjml_col){
      			for($k=$vjml_col; $k<$jml_col;$k++){
			        $tpl->assignDynamic('row', array(
				          'ROWTITLE'  => $base->getLang('Titel Kolom ').($k+1),
				          'ROWNAME'   => "coltitle[$k]",
				          'ROWVALUE'  => '',			          
			        ));
			        $tpl->parseConcatDynamic('row');
      			}
    		}
    		
    		
    		$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
	    	$rs  = $base->dbquery($sql);
	    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	      	$tpl->assign(array(
		      		'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
		      		'TGL'  => $base->getLang('Tanggal'),
		      		'DOK'  => $base->getLang('Dokter'),
		      		'RUANG'  => $base->getLang('Ruangan Pemesan'),
		      		'SID'  => MYSID,
		      		'NAMA_OBAT'  => $base->getLang('Nama Obat'),
		      		'KODE_OBAT'  => $base->getLang('Kode Obat'),
		      		'JUMLAH'  => $base->getLang('Jumlah'),
		      		'NAMA'  => $base->getLang('Nama Pasien'),
		      		'SAT'  => $base->getLang('Satuan'),
		      		'KET'  => $base->getLang('Keteranganaa'),
		      		'INSERT'  => $base->getLang('Insert To List'),
		      		'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
				//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
		      		'VKET'  => $this->get_var('keterangan'),
		      		'NORM'  => $base->getLang('No RM'),
		      		'ERR'   			=> $errmsg,
		      		'NUMVAL' 			=> $numitem,
		      		'GK'     			=> $base->getLang('Gudang Asal'),
			  	'KODE_PESAN'		=> 'Kode Pemesan',
			  	'VKODE_PESAN'		=> $this->get_var('kode_pesan'),
			  	'IS_FARMASI'		=> $base->getLang('Tujuan'),
			  	'NONE'			=> $none,
			  	'NS'				=> $ns,
			  	'IT'				=> $it,
			  	'IF'				=> $if,
			  	'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
			  	'Kode_Item'=>$base->getlang('Kode Item'),
			  	'Nama_Item'=>$base->getlang('Nama Item'),
			  	'Jumlah'=>$base->getlang('Jumlah'),
			  	'Satuan'=>$base->getlang('Satuan'),
			  	'Harga_Dasar'=>$base->getlang('Harga Dasar'),
			  	'Pesan Item'=>$base->getlang('Pesan Item'),
			  	'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
			  	'VKODE'			=> "",
			  	'VQTY'			=> "",
		));
		
		
    		// CHECKING DATA  INPUT FOR SESSION DATA
	    	if(count($_SESSION['input_brg'])==0 && $this->get_var('kode_brg')==""){
	    		//print"KESINI";
	    		$sql = "SELECT group_kode_brg FROM laboratory_param WHERE lpid =".$this->get_var('lpid');
	    		$code = $base->dbGetOne($sql);
	    		$code = unserialize($code);
 	
			if($code!=""){
		    		foreach($code AS $k => $v){
		    			$count = count($v);
		    			foreach($v AS $a => $cd){
		    				$kode_brg = $cd['kode_brg'];
		    				$qty 	  = $cd['qty'];
		    				$sql      = "SELECT nama_brg, kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'";
		    				$rs = $base->dbQuery($sql);	    				
		    				$data = array();
					       	$data['kode_brg'] = $kode_brg;
					       	$data['qty']      = $qty;				       	
					       	$data['nama_brg'] = $rs->fields['nama_brg'];
					       	$data['kode_satuan'] = $rs->fields['kode_satuan'];				       					       	
					       	$_SESSION['input_brg'][] = $data;
		    			}
		    		}	    			    		
		    	}else{
		    		$_SESSION['input_brg'] = array();
		    	}
	    	}
	    	
    		// CHECKING DATA  INPUT FOR SESSION DATA
	    	/*if (($this->get_var('inp') == '') && ($this->get_var('pesan')=='')){
	    		echo"kesini 2";
	    		$_SESSION['input_brg'] = array();
      			$tpl->assign('row','');
    		}*/
    		
      		if ($this->get_var('inp') == 'remove'){
        		//$num = @intval($this->get_var('num'));
        		$num = $this->get_var('num');
        		if (is_array($_SESSION['input_brg'])){
          			$_SESSION['input_brg'][$num] = '';
          			unset($_SESSION['input_brg'][$num]);
        		}
	      	}
	      	
      		if ($this->get_var('pesan') == ''){
      			//echo"kesini 3";
      			//init new value to session
      			//print($this->get_var('kode_brg'));
	       		$data = array();
		       	$data['kode_brg'] = $this->get_var('kode_brg');
		       	$data['qty']      = @floatval($this->get_var('qty',0));   	
		       	$data['kode_satuan'] = $this->get_var('kode_satuan');	       		
		       	$data['nama_brg'] = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
		       	if ($data['nama_brg'] == '') {
	       			$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
	       		}	       		
	       		if ($data['qty'] <= 0) {
	       			$errmsg .= '\nError: Amount must be positive.';
	       		}	       		
	       		if ($errmsg == '') { //valid
	       			//print($this->get_var('kode_brg'));
         			//check if same regpid and kode_brg is exists
         			$found = false;
         			if(count($_SESSION['input_brg'])!=0){
	         			foreach ($_SESSION['input_brg'] as $k=>$v){
						$i = 0;
	           				if (($v['kode_brg'] == $data['kode_brg'])){
							$i++;
	             					$found = true;
	             					$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
	             					break;
	           				}
	         			}
	         			if (!$found){
	           				//add to session           			
	           				$_SESSION['input_brg'][] = $data;
	         			}
	         		}
	         		else{
	         			//add to session           			
	         			$_SESSION['input_brg'][] = $data;
	         		}
         			
       			}
	      		
	       
      			//loop through session data, 
      			$j = 0;
      			//echo"<pre>";
      			//print_r($_SESSION['input_brg']);
      			//echo"</pre>";
      			//print(count($_SESSION['input_brg']));
      			if(count($_SESSION['input_brg'])!=0){
	      			foreach ($_SESSION['input_brg'] as $k=>$v){      				
	      				//print("KODE BARANG = " . $v['kode_brg']);
	      				$j++;
		        		$numitem++;
	        			$VPAS = $VNORM = '';
	        			if ($v['pid']){
	          				$VNORM = $this->get_medical_record_id($v['pid']);
	          				$VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
	        			}
	        			$tpl->assignDynamic('item_list', array(
	          				'VNORM'   => $j,
	          				'VPAS'    => $VPAS,
	          				'VKODE'   => $v['kode_brg'],
	          				'VITEM'   => $v['nama_brg'],
	          				'VJUMLAH' => $v['qty'],
			        		'VNUM'    => $k,
			          		'VSAT'    => $v['kode_satuan'],
						'VSUP'	  => $v['nama_supp'],
						'KS'	  => $v['kode_supp'],
						'VHD'	  => $this->format_money($base,$v['harga_dasar']),
						'HD'	  => $v['harga_dasar'],
	        			));
	        			$tpl->parseConcatDynamic('item_list');
	      			}
	      		}
      			elseif (count($_SESSION['input_brg']) == 0){
        			$tpl->assign('item_list','');
      			}
    		}	
		 
	 	// end case col
    		$this->tpl =& $tpl;
  	}/*}}}*/
	
	/*function sub_list_pemeriksaan_rujukan()
	{
		
	}*/
	
    function sub_popup_select_item($base) /*{{{*/
    {
        #$base->db->debug = true;
        $tpl = $base->_get_tpl('select_mst_barang.html');
        $tpl->defineDynamicBlock(array('row'));
    		
        $keyw      = strtoupper($this->get_var('keyw',''));
    	$keyw_sta  = $this->get_var('keyw_sta','');
        $is_rujuk  = $this->get_var('is_rujuk');
        
        $tpl->assign(array(
    		'VKEYSTA'	=>$keyw_sta,
    		'VKECIL'	=>$this->get_var('kecil'),
            'VRUJUK'    => $is_rujuk,
    		));
    	
		if($is_rujuk=='yes')
		{
			$add_sql="AND a.kel_brg='PEMERIKSAAN LAB KE LUAR'";
		}
		else
		{
			$add_sql="AND a.kel_brg='BAHAN LABORATORIUM'";
		}
		
    	$sql = "SELECT 	a.kode_brg,a.nama_brg,a.kode_satuan,get_satuan(a.kode_brg) AS allsatuan,a.kode_brg, a.harga_beli
    			FROM 	mst_barang a,mst_golongan b
    			WHERE 	a.is_aktif=true AND (b.is_log='f' OR b.is_log IS NULL) AND a.kode_golbrg=b.kode_golongan and (a.kode_brg LIKE '%%{$keyw}%%' OR UPPER(a.nama_brg) LIKE '%%{$keyw}%%') $add_sql"; 		
    		
        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
    
        if(!$rs->EOF)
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
        {
          $tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        while (!$rs->EOF)
        {
    		$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}' ORDER BY isikecil";
    		$rs_sat = $base->dbquery($sql_sat);
    		$sats = '';
    		while (!$rs_sat->EOF)
    		{
    			$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
    			$rs_sat->moveNext();
    		}
    		//---
    		$nm_brg = $rs->fields['nama_brg'];
          $allsat = $rs->fields['allsatuan'];
          $psat = ",'".str_replace(" ","','",trim($allsat))."'";
          if ($psat == ",''")
          {
            $psat = ",'{$rs->fields['kode_satuan']}'";
            $allsat = $rs->fields['kode_satuan'];
          }
          
          if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
          {
            $kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['kode_brg']}'";
            $script="<script language=\"JavaScript\">";
            $script.="window.opener.list_cbsatuan(".$kode.");";
            $script.="window.close();";
            $script.="</script>";
            die($script);
          }
        
          $tpl->AssignDynamic('row', array(
            'VKODE' => $rs->fields['kode_brg'],
    		'VKODEASLI'=> $rs->fields['kode_brg'],
            'VKODES'=>($is_rujuk=='yes')?"window.opener.document.getElementById('kode_rujuk').value='{$rs->fields['kode_brg']}';":"'window.opener.list_cbsatuan({$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."','{$rs->fields['harga_beli']});'",
            'VITEM' =>$nm_brg ,
            'VSAT'  => $allsat
          ));
          $tpl->parseConcatDynamic('row');
          $rs->moveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/
       
	function sub_real_param_add($base)/*{{{*/
	{
			$tpl = $base->_get_tpl("laboratory_parameter_add.html");
			$tpl->defineDynamicBlock(array('row'));
			$tpl->defineDynamicBlock(array('item_list'));
			$this->_static_vars_parameter($base,$d,$tpl);
			$errmsg = $this->page_msg;
			$numitem = 0;
		
			$vjml_col = $this->get_var('jml_col');
			$vjml_row = $this->get_var('jml_row');
			
			$mod=$this->get_var('mod');
			if($mod=='setup_lab_add')
			{
				$mod_back = 'setup_lab';
				$mod_add = $mod;
				$mod_action = 'setup_lab_act';
			}
			else
			{
				$mod_back = 'laboratory_parameter';
				$mod_add = $mod;
				$mod_action = 'laboratory_parameter_act';
			}
			
			
			$act = "add";
			$button = "SUBMIT";
	
			$sql_lpg = "SELECT  a.lpgrname , a.lpgid
											FROM lab_paramgroup a
											ORDER BY a.lpgrname";
			$rs_lpg= $base->dbquery($sql_lpg);
			

			$tpl->assign(array(
                  "CBLABGRUP"     => $rs_lpg->getMenu2('lpgid',$lpgid,true,false,0,"class='textbox'"),
                  'HIDE'          => 'style="float:left; display: none;"',
                  'TESTCEK'       => "",
                  'HEADCEK'       => "",
                  'TAMBAH'        => $base->getLang('Submit'),
                  'VACTION'       => $act,
                  'FACTION'       => $act,
                  'DISP'          => "display:none;",
                  'VNAMA_PARAM'   => '',
                  'VLPKETERANGAN' => '',
                  'VSATUAN'       => '',
		  'VLPID'         => '',
		  'VKODE_LIS'         => '',
                  'VURUTAN'         => '',
		  'VNREFF'        => '',
		 'VCHECK_GROSS'	=> ($this->get_var('lpid') == "") ? 'checked' : ''
            ));

			$scol = $srow = '';
			for ($i=1;$i<=6;$i++){
					if ($vjml_col == $i) 
						$scol .= "\r\n<option value=$i selected>$i</options>";
					else 
						$scol .= "\r\n<option value=$i >$i</options>";
		
					if ($vjml_row == $i) 
						$srow .= "\r\n<option value=$i selected>$i</options>";
					else 
						$srow .= "\r\n<option value=$i >$i</options>";
			}

			$tpl->assign(array(
		      'VJMLROW' => $srow,
		      'VJMLCOL' => $scol,
		      'VJML_ROW' => $vjml_row,
		      'VJML_COL' => $vjml_col,
    		));
			//echo"row = $vjml_row";
			//echo"col = $vjml_col";
			if ($vjml_row==1 || $vjml_row == "" && $vjml_col==1 || $vjml_col == "" ){		    		
				//echo"cuman 1";
					$tpl->Assign('row','');
			}
			else
			{
			//echo"lebih dari 1";
	    		$all_row = $this->get_var('rowtitle',array());
	    		$all_txt = $this->get_var('rowtitle',array());
	    		
	    		for ($j=1;$j<$vjml_row; $j++){
	    			//echo"XXXXXXXXXXXxx";
		      		$tpl->assignDynamic('row', array(
		        		'ROWTITLE'  => $base->getLang('Titel Baris ').($j+1),
		        		'ROWNAME'   => "rowtitle[$j]",
		        		'ROWVALUE'  => $all_row[$j],
		      		));
		      		$tpl->parseConcatDynamic('row');		
		      		$tpl->assignDynamic('row', array(
		        		'ROWTITLE'  => $base->getLang('Keterangan Baris ').($j+1),
		        		'ROWNAME'   => "txttitle[$j]",
		        		'ROWVALUE'  => $all_txt[$j],	          
		      		));
		      		$tpl->parseConcatDynamic('row');		      				      		
	    		}	
		    	$all_col = $this->get_var('coltitle',array());
		    	for ($j=1;$j<$vjml_col; $j++){
		      		$tpl->assignDynamic('row', array(
		        		'ROWTITLE'  => $base->getLang('Titel Kolom ').($j+1),
		        		'ROWNAME'   => "coltitle[$j]",
		        		'ROWVALUE'  => $all_col[$j],
		      		));
		      		$tpl->parseConcatDynamic('row');
		    	}
		}
	
	      	$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
	    	$rs  = $base->dbquery($sql);
	    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
	      	$tpl->assign(array(
		      		'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
		      		'TGL'  => $base->getLang('Tanggal'),
		      		'DOK'  => $base->getLang('Dokter'),
		      		'RUANG'  => $base->getLang('Ruangan Pemesan'),
		      		'SID'  => MYSID,
		      		'NAMA_OBAT'  => $base->getLang('Nama Obat'),
		      		'KODE_OBAT'  => $base->getLang('Kode Obat'),
		      		'JUMLAH'  => $base->getLang('Jumlah'),
		      		'NAMA'  => $base->getLang('Nama Pasien'),
		      		'SAT'  => $base->getLang('Satuan'),
		      		'KET'  => $base->getLang('Keterangan'),
		      		'INSERT'  => $base->getLang('Insert To List'),
		      		'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
				//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
		      		'VKET'  => $this->get_var('keterangan'),
		      		'NORM'  => $base->getLang('No RM'),
		      		'ERR'   			=> $errmsg,
		      		'NUMVAL' 			=> $numitem,
		      		'GK'     			=> $base->getLang('Gudang Asal'),
			  	'KODE_PESAN'		=> 'Kode Pemesan',
			  	'VKODE_RUJUK'		=> $this->get_var('kode_rujuk'),
			  	'IS_FARMASI'		=> $base->getLang('Tujuan'),
			  	'NONE'			=> $none,
			  	'NS'				=> $ns,
			  	'IT'				=> $it,
			  	'IF'				=> $if,
			  	'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
			  	'Kode_Item'=>$base->getlang('Kode Item'),
			  	'Nama_Item'=>$base->getlang('Nama Item'),
			  	'Jumlah'=>$base->getlang('Jumlah'),
			  	'Satuan'=>$base->getlang('Satuan'),
			  	'Harga_Dasar'=>$base->getlang('Harga Dasar'),
			  	'Pesan Item'=>$base->getlang('Pesan Item'),
			  	'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
			  	'VKODE'			=> "",
			  	'VQTY'			=> "",
				'MOD_BACK'		=> $mod_back,
				'VMOD_ACTION'		=> $mod_add,
				'MOD_ACT'			=> $mod_action,
		));
	    	
	    	
	    	// CHECKING DATA  INPUT FOR SESSION DATA
	    	/*if (($this->get_var('inp') == '') && ($this->get_var('pesan')=='')){
	    		echo"kesini 2";
	    		$_SESSION['input_brg'] = array();
      			$tpl->assign('row','');
    		}*/
    		
      		if ($this->get_var('inp') == 'remove'){
        		//$num = @intval($this->get_var('num'));
        		$num = $this->get_var('num');
        		if (is_array($_SESSION['input_brg'])){
          			$_SESSION['input_brg'][$num] = '';
          			unset($_SESSION['input_brg'][$num]);
        		}  
	      	}
	 
      		if ($this->get_var('pesan') == ''){
      			//echo"kesini 3";
      			//init new value to session
      			//print($this->get_var('kode_brg'));
	       		$data = array();
		       	$data['kode_brg'] = $this->get_var('kode_brg');
		       	$data['qty']      = @floatval($this->get_var('qty',0));
		       	
		       	//$base->db->debug = true;
		       	$data['nama_brg'] = $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
		       	if ($data['nama_brg'] == '') {
	       			$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
	       		}	       		
	       		if ($data['qty'] <= 0) {
	       			$errmsg .= '\nError: Amount must be positive.';
	       		}
	       		
	       		$data['kode_satuan'] = $this->get_var('kode_satuan');
                $data['harga_beli'] = $this->get_var('harga_beli');
	       		
	       		if ($errmsg == '') { //valid
	       			//print($this->get_var('kode_brg'));
         			//check if same regpid and kode_brg is exists
         			$found = false;
                    if(is_array($_SESSION['input_brg']))
                    {
                        foreach ($_SESSION['input_brg'] as $k=>$v){
    					$i = 0;
               				if (($v['kode_brg'] == $data['kode_brg'])){
    						$i++;
                 					$found = true;
                 					$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
                 					break;
               				}
             			}
                    }
         			
         			if (!$found){
           				//add to session           			
           				$_SESSION['input_brg'][] = $data;
         			}
         			
       			}
	      		
	       
      			//loop through session data, 
      			$j = 0;
      			if(count($_SESSION['input_brg'])!=''){
	      			foreach ($_SESSION['input_brg'] as $k=>$v){
	      				//print("KODE BARANG = " . $v['kode_brg']);
	      				$j++;
		        		$numitem++;
	        			$VPAS = $VNORM = '';
	        			if ($v['pid']){
	          				$VNORM = $this->get_medical_record_id($v['pid']);
	          				$VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'"><img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.$this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
	        			}
	        			$tpl->assignDynamic('item_list', array(
	          				'VNORM'   => $j,
	          				'VPAS'    => $VPAS,
	          				'VKODE'   => $v['kode_brg'],
	          				'VITEM'   => $v['nama_brg'],
	          				'VJUMLAH' => $v['qty'],
			        		'VNUM'    => $k,
			          		'VSAT'    => $v['kode_satuan'],
						'VSUP'	=> $v['nama_supp'],
						'KS'		=> $v['kode_supp'],
						'VHD'		=> $this->format_money($base,$v['harga_dasar']),
						'HD'		=> $v['harga_dasar'],
	        			));
	        			$tpl->parseConcatDynamic('item_list');
	      			}
	      		}
	      		else{
      			//if (count($_SESSION['input_brg']) == 0){
        			$tpl->assign('item_list','');
      			}
    		}	
		$this->tpl =& $tpl;
 	}/*}}}*/

	/** --- Action from for add ,edit  and delete data Parameter ---- **/
	function sub_laboratorium_parameter_act($base)/*{{{*/
	{		
        //print_r($this->get_var('rsid'));
        $rsid = $this->get_var('rsid');
        $is_test = $this->get_var('is_test');
        $is_header = $this->get_var('is_header');
        $is_rujukan = $this->get_var('is_rujukan');
        $kode_rujuk = $this->get_var('kode_rujuk');
        $lpgid = $this->get_var('lpgid');
        $tipe_hasil = $this->get_var('tipe_hasil');
		$is_gross_net = $this->get_var('is_gross_net','f');
		$mapid = $this->get_var('mapid');

        //echo $is_test;
        //$base->db->debug =true;
		($this->P['action'] != '')? $action = $this->P['action'] : $action = $this->Q['action'];
		($this->P['lpid'] != '') ? $lpid	= $this->P['lpid'] : $lpid = $this->Q['lpid'];
		
        $test = $is_test ? "true" : "false";
        $header = $is_header ? "true" : "false";
        $rujukan = $is_rujukan ? "true" : "false"; 
        
		$mod=$this->get_var('mod');
		if($mod=='setup_lab_act')
		{
			$mod_back = 'setup_lab';
		}
		else
		{
			$mod_back = 'laboratory_parameter';
		}
		
		// cek duplikat nama parameter
		if($action == 'add')  // add data 
		{
			$cek_param = $base->dbgetone("SELECT count(lpid) FROM laboratory_param WHERE lpname = '".$this->P['lpname']."'");
			if($cek_param > 0)
			{
				die("<script>alert('Sudah ada test lab dengan nama yang sama (".$this->P['lpname'].").');window.location.replace('?mod=".$mod_back."&".MYSID."');</script>");
			}
		}

		$record = array(
			'lpname'	   	=> $this->P['lpname'],
			'gmtid'        	=> $this->get_var('gmtid'),
			'lpsatuan'	   	=> $this->P['lpsatuan'],
			'lpketerangan' 	=> $this->P['lpketerangan'],
			'nreff'		   	=> $this->P['nreff'],
			'modify_id'    	=> $_SESSION['userdata']->pid,
            'is_test'      	=> $test,
            'is_header'    	=> $header,
            'lpgid'        	=> $lpgid,
            'is_rujukan'   	=> $rujukan,
            'kode_rujukan' 	=> $kode_rujuk,
            'tipe_hasil'   	=> $tipe_hasil,
            'is_use_equip'	=> $this->get_var('is_use_equip', 'f'),
      		'kode_lis'            => $this->P['kode_lis'],
      		'urutan'            => $this->P['urutan']
		);
		
		$jml = count($_SESSION['input_brg']);		
		$data2 = array();
		$i=0;
		for($i==0;$i<$jml;$i++){		
			$data2['input_brg'][$i]['kode_brg'] = $_SESSION['input_brg'][$i]['kode_brg'];
			$data2['input_brg'][$i]['kode_satuan'] = $_SESSION['input_brg'][$i]['kode_satuan'];
			$data2['input_brg'][$i]['qty'] = $_SESSION['input_brg'][$i]['qty'];
            $data2['input_brg'][$i]['harga_beli'] = $_SESSION['input_brg'][$i]['harga_beli'];
		}
		$record['group_kode_brg'] = serialize($data2);
		/*die("<script language=JavaScript>alert('".$record['lpname']."');</script>");*/
		
		$jml_col = $this->get_var('jml_col');
		$jml_row = $this->get_var('jml_row');
			//print("ACTION = ". $action);
            
        //$base->db->beginTrans();
	
		// SET COA ambil dari DEPARTMENT
		$coaid 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_out' AND did = 15");
		$coaid_cost = $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_out' AND did = 15");		
		$coaid_in 		= $base->dbgetone("SELECT coaid FROM department_coa WHERE mytype = 'treatment_in' AND did = 15");
		$coaid_cost_in 	= $base->dbgetone("SELECT coaid_cost FROM department_coa WHERE mytype = 'treatment_in' AND did = 15");		
		$coaid_prov = $base->dbgetone("SELECT MAX(coaid_provision) FROM department_coa WHERE mytype = 'treatment_out' AND did = 15");
	
		if($coaid == '' || $coaid_cost == '' || $coaid_in == '' || $coaid_cost_in == '' || $coaid_prov == '')	
		{
			die("<script>alert('GAGAL. Pastikan settingan COA dan COGS pada master data departemen terisi. COA/COGS Treatment Inpatient, COA/COGS Treatment Outpatient, COA Provision');window.location.replace('?mod=setup_lab&".MYSID."');</script>");
		}
		
		$record['coaid'] 				= $coaid;
		$record['coaid_cost'] 			= $coaid_cost;		
		$record['coaid_inpatient'] 		= $coaid_in;
		$record['coaid_cost_inpatient'] = $coaid_cost_in;		
		$record['coaid_provision'] 		= $coaid_prov;
		$record['is_gross_net']			= $is_gross_net;
		
		if($action == 'add')  // add data 
		{
			$record['create_id'] = $_SESSION['userdata']->pid ;			
			if ($jml_col>1 || $jml_row>1)
			{
				$data = array();
				$data['jml_col'] = $jml_col;
				$data['jml_row'] = $jml_row;
				$rowtitle = $this->get_var('rowtitle');
				$txttitle = $this->get_var('txttitle');
				$reftitle = $this->get_var('reftitle');
				if (is_array($rowtitle))
				{
				  $data['rowtitle'] = $rowtitle;
				  $data['txttitle'] = $txttitle;
				  $data['reftitle'] = $reftitle;
				}
				$coltitle = $this->get_var('coltitle');
				if (is_array($coltitle))
				{
				  $data['coltitle'] = $coltitle;
				}
				//$record['data'] = serialize($data);
			}
			$sql = "SELECT * FROM laboratory_param WHERE 1=2";
			$rs = $base->dbquery($sql);
			//print_r($record);die();
			$sql_add = $base->db->getInsertSQL($rs,$record);		
			$base ->dbQuery($sql_add);
		}

		if($action == 'edit')  // add data 
		{
			if ($jml_col>1 || $jml_row>1)
			{
				$data = array();
				$data['jml_col'] = $jml_col;
				$data['jml_row'] = $jml_row;
				$rowtitle = $this->get_var('rowtitle');
				$txttitle = $this->get_var('txttitle');
				$reftitle = $this->get_var('reftitle');
				if (is_array($rowtitle))
				{
				  $data['rowtitle'] = $rowtitle;
				  $data['txttitle'] = $txttitle;
				  $data['reftitle'] = $reftitle;
				}
				$coltitle = $this->get_var('coltitle');
				if (is_array($coltitle))
				{
				  $data['coltitle'] = $coltitle;
				}
				//$record['data'] = serialize($data);
			}
			else
			{
				//$record['data'] = @serialize(null);
			}
			//echo"<pre>";
			//print_r($record);			
			//echo"</pre>";
            //echo $rsid[0];
			
    			//$base->db->debug = true;
    			$sql = "SELECT * FROM laboratory_param where lpid='$lpid'";
    			$rs = $base->dbquery($sql);
    			$sql_edit = $base->db->GetUpdateSQL($rs,$record);
    			$base ->dbQuery($sql_edit);
                
                $sql = "DELETE FROM laboratory_param_detail WHERE lpid_parent={$lpid}";
                $base->dbquery($sql);
            
            if ($rsid[0])
            {    
                for ($i =0; $i<count($rsid); $i++)
                {
                    $rec["lpid_parent"] =  $lpid;
                    $rec["lpid"] = $rsid[$i];
                    $rec["lpid_urut"] = ($i+1);
                    
                    $sql = $sql = "SELECT * FROM laboratory_param_detail where 1=2";
                    $rs = $base->dbquery($sql);
        			$sql_edit = $base->db->GetInsertSQL($rs,$rec);
                    $base ->dbQuery($sql_edit);
                }
    			//die();
            }
		}

		// if (is_array($mapid))
		if ($mapid[0]!='{VMAPID}')
			$this->_insertDetailAlatPenunjang($base, 2, $lpid, $mapid);

		if($action == 'delete')  // add data 
		{			
        	$old_active = $this->get_var('old_active');
			
			if($old_active == 't')
				$new_active = 'f';
			else
				$new_active = 't';
			
			$sql = "UPDATE laboratory_param SET is_active = '".$new_active."' where lpid='$lpid'";
			$base->dbquery($sql);					
			die("<script>window.location.replace('?mod=".$mod_back."&".MYSID."');</script>");
		}
                
		die("<script>window.location.replace('?mod=".$mod_back."&".MYSID."');</script>");
		
	}/*}}}*/

		/**  Laboratorium Newtest form  **/
	function sub_laboratorium_newtest($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("laboratorium_newtest.html");
		$this->_static_vars_newtest($base,$tpl);
		$gmtid = $this->get_var('gmtid');
		
		$ltpid = @intval($this->get_var('ltpid'));
		$tpl->assign('VLTPID',$ltpid);

		$delete= "<input type=\"submit\" class=\"buttons\" name=\"delete\" value='Delete' onClick=\"return confirm('".$base->getLang('Hapus Test ini')." ?');\" >";

		if($ltpid != ''){
			$tpl->assign('VDELETE_BUTTON',$delete);
		}else{
			$tpl->assign('VDELETE_BUTTON','');
		}

		$sql2 = "SELECT a.*,b.gmtid,b.lpsatuan,b.nreff from lab_test_param a,lab_param b  WHERE a.ltpid='$ltpid' AND a.lpid=b.lpid";
		$rs2	= $base->dbquery($sql2);
    if ($gmtid == '') $gmtid = $rs2->fields['gmtid'];

		$lpid = $rs2->fields['lpid'];
		$lpgid = $rs2->fields['lpgid'];

		$sql = "SELECT lpname,lpid FROM lab_param ORDER BY lpname";
		$rs  = $base->dbQuery($sql);
		$tpl->assign('VPARAM', $rs->getMenu2('lpid',$lpid,true,false,0, 'style="width:160" class="textbox"'));
		
		$sql1 = "SELECT lpgrname,lpgid FROM lab_paramgroup ORDER BY lpgid";
		$rs1  = $base->dbQuery($sql1);
		$tpl->assign('VKAT', $rs1->getMenu2('lpgid',$lpgid,true,false,0, 'style="width:160" class="textbox"'));

		$ruj_ya = ($rs2->fields['is_rujukan']=='t') ? 'selected' : '';
		$ruj_no = ($rs2->fields['is_rujukan']=='f') ? 'selected' : '';
		$rujukan  = '<select name="rujukan" class="textbox">';
		$rujukan .= '<option value="t" '.$ruj_ya.'>'.$base->getLang('YA').'</option><option value="f" '.$ruj_no.' selected>'.$base->getLang('TIDAK').'</option>';
		$rujukan .= '</option>';

		if($rs2->EOF)
		{
			$tpl->assign(array(
								'VSATUAN'			=> '',
								'VHARGA'			=> '',
								'VHARGA_P'			=> '',
								'VMEDIAN'			=> '',
								'VLO_BOUND'		=> '',
								'VHI_BOUND'		=> '',
								'VLO_CRITICAL'  => '',
								'VHI_CRITICAL'  => '',
								'VREF'  => '',
								'VLO_TOXIC'		=> '',
								'VHI_TOXIC'		=> '',
								'VKETERANGAN' => '',
								'VURUTAN'		=> '',
								'VRUJUKAN'		=> $rujukan,
                'OBT'         =>$base-> getLang('Obat dan Alat Kesehatan'),
					));
		}
		else
		{
		$tpl->assign(array(
								'VSATUAN'			=> $rs2->fields['lpsatuan'],
								'VLPGID'			=>$rs2->fields['lpgid'],
								'VHARGA'			=> $rs2->fields['test_price'],
								'VHARGA_P'			=> $rs2->fields['test_price_p'],
								'VLO_CRITICAL'  => $rs2->fields['lo_critical'],
								'VHI_CRITICAL'  => $rs2->fields['hi_critical'],
								'VREF'  => $rs2->fields['nreff'],
								'VKETERANGAN' => $rs2->fields['test_description'],
								'VURUTAN'	=> $rs2->fields['urutan'],
								'VRUJUKAN'	=> $rujukan,
                'ALKES'     => '',
					));
		}
	
    $sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
    $rs4 = $base->dbquery($sql4);
    
		$tpl->assign('SCURCOA', $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"'));

		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
		
		$this->tpl = $tpl ;
	}/*}}}*/

/*ADD C.O.A*/
	function sub_lab_add_coa($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('lab_edit_coa.html');
		
		$gctid = $this->get_var('gctid');
		$coaid = $this->get_var('coaid');

		$sql = "SELECT * FROM gl_coa_type WHERE gctid='{$gctid}'";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$this->tpl = $base->getMessagePage($base->getLang('Tipe C.O.A tidak ada.'));
			return;
		}

		$sql = "SELECT format_coa(coacode)||' '||coaname,coaid FROM gl_coa 
						WHERE is_summary='t' AND gctid='$gctid'";
		$rs2 = $base->dbquery($sql);
		
		$tipe = $this->get_var('is_summary');
		if ($tipe == 'f' || $tipe == '') $tipes = array('selected','');
		else $tipes = array('','selected');
		
		$tpl->Assign(array(
					'SID' => MYSID,
					'MSG' => $this->errmsg,
					'OPS'   => $base->getLang('Tambah C.O.A').' : ',
					'ACCTYPE' => $this->format_coa($rs->fields['gctcode']) .' '. $rs->fields['gctname'],
					'GCTID' => $gctid,
					'GCTCODE' => $this->format_coa($rs->fields['gctcode']),
					'COAID' => $coaid,
		            'CMD'   => 'act_add_coa',
					'GLTIPE' => $base->getLang('Tipe di Jurnal'),
					'VGLTIPEF' => $tipes[0],
					'VGLTIPET' => $tipes[1],
					'KODE' => $base->getLang('Kode'),
					'VKODE' => $this->format_coa($this->get_var('coacode','0000000000')),
					'NAMA' => $base->getLang('Nama'),
					'VNAMA' => $this->get_var('coaname'),
					'PARENT' => $base->getLang('Gabung ke Akun'),
					'VPARENT' => $rs2->getMenu2('parent_coaid',$this->get_var('parent_coaid'),true,false,0,'class="textbox" onChange="myparse(frm);"'),
					'SUBMIT' => $base->getLang('Tambah'),
					'BATAL' => $base->getLang(' Batal ')
					));
					
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_lab_add_coa($base)/*{{{*/
	{
		$gctid = $this->get_var('gctid');
		$coacode = str_replace('.','',$this->get_var('coacode'));
		$coaname = $this->get_var('coaname');
		$is_summary = $this->get_var('is_summary');
		$parent_coaid = $this->get_var('parent_coaid');

		if ($gctid=='' || $coacode=='' || $coaname=='')
		{
			$this->errmsg = $base->getLang('Data input kurang lengkap.');
			return $this->sub_lab_add_coa($base);
		}
		//cek coacode yg sudah ada		
		$sql="SELECT * FROM gl_coa WHERE coacode='$coacode'";
		$rs = $base->dbquery($sql);
		if (!$rs->EOF) //sudah ada
		{
			$this->errmsg = $base->getLang('Kode yg anda masukkan sudah ada.');
			return $this->sub_lab_add_coa($base);
		}
		$sql= "INSERT INTO gl_coa(gctid,parent_coaid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$parent_coaid}','{$coaname}','{$is_summary}','{$coacode}')";
		if (!$parent_coaid)
		{
			$sql= "INSERT INTO gl_coa(gctid,coaname,is_summary,coacode) VALUES ('{$gctid}','{$coaname}','{$is_summary}','{$coacode}')";
		}		
		$rs = $base->dbquery($sql);
		if (!$rs)
		{
			$this->errmsg = $base->db->errorMsg();
			return $this->sub_lab_add_coa($base);
		}
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}/*}}}*/

	/**  Laboratorium Newtest Action form  **/
	function sub_laboratorium_newtest_act($base)/*{{{*/
	{
	
		$base->kcfg['debug_level'] = 2;
		$gctid = @intval($this->get_var('gctid'));
		$gmtid = @intval($this->get_var('gmtid'));
		$lpid = @intval($this->P['lpid']);
		$lpgid = @intval($this->get_var('lpgid'));
		$lpsatuan = $this->get_var('satuan');
		$lpketerangan = $this->get_var('keterangan');

		$sql2 = "UPDATE lab_param SET gmtid='{$gmtid}',lpsatuan='{$lpsatuan}',lpketerangan='{$lpketerangan}' WHERE lpid=$lpid";
		$rs2 = $base->dbquery($sql2);
	
		$ltpid  = @intval($this->get_var('ltpid'));
		$action = $this->get_var('delete');
		//	die($action);

		$record['lpid'] = $this->P['lpid'];
		$record['lpgid'] = $this->P['lpgid'];
		$record['msr_unit'] = $this->P['satuan'];
		$record['test_price'] = $this->P['harga'];
		$record['test_price_p'] = $this->P['harga_p'];
		$record['median'] = $this->P['ref'];
		$record['lo_critical'] = $this->P['lo_critical'];
		$record['hi_critical'] = $this->P['hi_critical'];
		$record['test_description'] = $this->P['keterangan'];
		$record['urutan'] = $this->P['urutan'];
		$record['is_rujukan'] = $this->P['rujukan'];
		$record['modify_id']  = $_SESSION['userdata']->pid;
		$record2['hcid'] = $this->P['hcid'];
		$record2['ltpid'] = $ltpid ;
		$record2['tarif'] = $this->P['harga'];
		$record2['modify_id']  = $_SESSION['userdata']->pid;
	  
		if($ltpid == '' && (!$action)) // New Data
		{
				$record['ltpid'] = '';
				unset($record['ltpid']);

				$sql = "SELECT * FROM lab_test_param WHERE ltpid= -1";
				$rs = $base->db->Execute($sql);
				$newsql = $base->db->GetInsertSQL($rs, $record);
			
				$base->db->beginTrans();
				$rs = $base->dbquery($newsql);

				if ($rs)
				{
					//lihat lab_test_param ltpid baru
					$sql = "select currval('lab_test_param_ltpid_seq')";
					$newpid = $base->dbGetOne($sql);

					$sql_class = "SELECT * FROM lab_tarif WHERE ltid = -1";
					$rs = $base->db->execute($sql_class);
				}
				if ($rs){
					$base->db->commitTrans();
				}else{
					$base->db->rollBackTrans();
				}
		}elseif($ltpid != '' && $action == ''){ // Update
		 
				$sql = "SELECT * FROM lab_test_param WHERE ltpid='$ltpid'";
				$rs = $base->db->Execute($sql);
				$newsql = $base->db->GetUpdateSQL($rs,$record);
        if ($newsql != '')
  				$rs = $base->dbquery($newsql);
        else $rs = true;
				if($rs){
				$sql2 = "UPDATE lab_param SET gmtid='{$gmtid}',lpsatuan='{$lpsatuan}',lpketerangan='{$lpketerangan}' WHERE lpid=$lpid";
				$base->dbquery($sql2);
				}
	
		}elseif($ltpid != '' && ($action)){ // delete 
				$rs_cek = $base->dbquery("select * from lab_order_chem_detail where ltpid='$ltpid'");
				if($rs_cek->fields['ltpid'] == ''){
					$sql = "DELETE FROM lab_test_param WHERE ltpid='$ltpid'";
					$base->dbquery($sql);
					return $this->sub_laboratorium_listjob($base);
				}else{
				 $this->page_msg = $base->getLang('Data tidak bisa di hapus, Data berhubungan dengan data lain !').$emsg. $base->db->errormsg();
				// return $this->sub_laboratorium_newtest($base);
				 die("<script language=\"javascript\">window.location.replace('?mod=laboratory_listjob&lpgid=".$lpgid."&error=".$this->page_msg."&".MYSID."');</script>");
				}
		}

			$base->kcfg['soft_error'] = false;

			//if error ...
			if ($rs == FALSE)
			{
				$this->page_msg = $base->getLang('Kesalahan sistem :').$emsg. $base->db->errormsg() . " SQL: $newsql";
				$this->sub_laboratorium_newtest($base);
				return;
			}

			if ($ltpid == '')
    {
      $this->Q['ltpid'] = $newpid;
    }
    else
    {
      $this->Q['ltpid'] = $ltpid;
    }

			$this->sub_laboratorium_newtest_detail($base);

	}/*}}}*/

	/**  Laboratorium Newtest Detail  **/
	function sub_laboratorium_newtest_detail($base)/*{{{*/
	{	
			$tpl = $base->_get_tpl('laboratorium_newtest_detail.html');
			$this->_static_vars_newtest($base,$tpl);
			$ltpid=@intval($this->get_var('ltpid'));

			$sql = "SELECT a.*,b.gmtid,b.lpname,(select gmtcode||' '||gmtdesc from gl_master_trans where gmtid=b.gmtid)as gmtname,c.lpgrname,
								b.lpsatuan,b.nreff
							FROM lab_test_param a,lab_param b,lab_paramgroup c 
							WHERE ltpid='$ltpid' AND a.lpid=b.lpid AND a.lpgid=c.lpgid";

			$rs = $base->dbQuery($sql);
			if($rs->fields['is_rujukan']!='')
			{
				$vrujukan = ($rs->fields['is_rujukan']=='t') ? ''.$base->getLang('Ya').'':''.$base->getLang('Tidak').'';
			}
			else
			{
				$vrujukan = '';
			}
			$tpl->assign(array(
						'VPARAM' =>$rs->fields['lpname'],
						'VLTPID' =>$rs->fields['ltpid'],
						'VLPID' =>$rs->fields['lpid'],
						'VLPGID' =>$rs->fields['lpgid'],
						'VKAT' =>$rs->fields['lpgrname'],
						'VSATUAN' =>$rs->fields['lpsatuan'],
						'VHARGA' =>$this->format_money($base,$rs->fields['test_price']),
						'VHARGA_P' =>$this->format_money($base,$rs->fields['test_price_p']),
						'VMEDIAN' =>$rs->fields['nreff'],
						'VLO_BOUND' =>$rs->fields['lo_bound'],
						'VHI_BOUND' =>$rs->fields['hi_bound'],
						'VLO_CRITICAL' =>$rs->fields['lo_critical'],
						'VHI_CRITICAL' =>$rs->fields['hi_critical'],
						'VLO_TOXIC' =>$rs->fields['lo_toxic'],
						'VHI_TOXIC' =>$rs->fields['hi_toxic'],
						'VREF' =>nl2br($rs->fields['nreff']),
						'VCOAID'=>$rs->fields['gmtid'],
						'SID'=>MYSID,
						'VKETERANGAN' =>$rs->fields['test_description'],
						'VURUTAN'		=> $rs->fields['urutan'],
						'VRUJUKAN'		=> $vrujukan,
						'VKODE_TRANS' =>$rs->fields['gmtname']
  						));

			$this->tpl = $tpl;

	}/*}}}*/

/**------------- Laboratorium List test  ------**/
	function sub_laboratorium_listjob($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("laboratorium_list_test.html");

		$lpgid =@intval($this->get_var('lpgid'));

		$this->_static_vars_newtest($base,$tpl);
		$tpl->defineDynamicBlock('row');
		
		$sql1 = "SELECT lpgrname,lpgid FROM lab_paramgroup ORDER BY lpgid";
		$rs1  = $base->dbQuery($sql1);
		$tpl->assign('VKAT', $rs1->getMenu2('lpgid',$lpgid,true,false,0,'onchange="this.form.submit();" class="textbox"'));

		$tpl->assign('SID',SID);
		if($lpgid != '')
		{

		$sql= "SELECT a.*,b.lpname,b.nreff,b.lpsatuan,c.lpgrname FROM lab_test_param a,lab_param b,lab_paramgroup c WHERE a.lpgid = '$lpgid' AND a.lpid=b.lpid AND a.lpgid=c.lpgid order by a.urutan ";
		
		$rs = $base->dbquery($sql);

		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		//$p = new TeraNavbar($base);
		//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		//$l= "";
		//$links = $p->getlinks("all","on");

		/*if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		*/
			$tpl->assign('PREVNEXT','');
		$kosong = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='13'><center>".$base->getLang('Tidak ada data')." !</center></td></tr>";
		if($rs->EOF)
		{	
			$tpl->assign('row','');
			$tpl->assign('KOSONG',$kosong);
		}
		$num=(@intval($this->Q['row']))*15;
		$no = '1';
		while(!$rs->EOF)
		{
			$tpl->assign('KOSONG','');
			$tpl->assign(array(
						'VLPID' =>$rs->fields['lpid'],
						'VLPGID' =>$rs->fields['lpgid'],
						
						'SID'		=> MYSID
										));
			$tpl->assignDynamic('row',array(
						'VNO' =>$no+$num,
						'VURUT'	=> $rs->fields['urutan'],
						'VPARAM' =>$rs->fields['lpname'],
						'VLTPID' =>$rs->fields['ltpid'],
						'VKAT' =>$rs->fields['lpgrname'],
						'VSATUAN' =>$rs->fields['lpsatuan'],
						'VHARGA' =>$this->format_money($base,$rs->fields['test_price']),
						'VHARGA_P' =>$this->format_money($base,$rs->fields['test_price_p']),
						'VLO_CRITICAL' =>$rs->fields['lo_critical'],
						'VHI_CRITICAL' =>$rs->fields['hi_critical'],
						'VREF' =>nl2br($rs->fields['nreff']),
						'VLPGID'	=>	$rs->fields['lpgid'],	
						'IS_SHOW'	=>	($rs->fields['is_show']=='t')?'f':'t',	
						'ALT'		=>	($rs->fields['is_show']=='t')?''.$base->getLang('Data Tidak Ditampilkan').'':''.$base->getLang('Data Ditampilkan').'',
						'checked'	=>	($rs->fields['is_show']=='t')?'checked':'',
						'VHARGA_KHUSUS' =>$base->getLang('lihat harga'),
						'SID'		=> MYSID
  						));
			$no++;	
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		}else{

		$tpl->assign('KOSONG','');
		$tpl->assign('PREVNEXT','');
		$pilih = "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='13'><center><font color='red'>".$base->getLang('Anda belum memilih Kategori')."  !</font></center></td></tr>";
		$tpl->assign('row',$pilih);
		}
		if ($this->get_var('error') != ""){
			$tpl->assign('ERRORMSG', $this->get_var('error'));
		}else{
			$tpl->assign('ERRORMSG', '');
			$tpl->assign(array( 'Lihat_Harga_Khusus'=>$base->getLang('lihat harga khusus'),
			'Hapus_Data_List_tes'=>$base->getLang('hapus data list tes'),
			));
		}
	
	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_laboratorium_show($base)/*{{{*/
	{
		$lpgid = $this->get_var('lpgid');
		$ltpid = $this->get_var('ltpid');
		$is_show = $this->get_var('is_show');
		$base->dbQuery("update lab_test_param set is_show='".$is_show."' where ltpid=".@intval($ltpid));
		die('<script language="javascript">
				window.location.replace(\'?mod=laboratory_listjob&lpgid='.$lpgid.'&'.MYSID.'\');
			</script>');
	}/*}}}*/

		/** ---  Laboratorium harga khusus ---- **/
	function sub_laboratorium_harga_khusus($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl("laboratorium_harga_khusus.html");
		if($this->Q['ltpid'] != ''){
			$ltpid = $this->Q['ltpid'] ;
			$this->ltpid = '';
		}else{
			$ltpid = $this->ltpid ; //cek 
		}

		$set = $this->get_var('set');
		
		$sql= "SELECT ltid from lab_tarif WHERE ltpid='$ltpid' GROUP BY ltid ";
		$rs = $base->dbquery($sql);
		
		if(!$rs->EOF){
			$action = 'edit' ;
		}else{
			$action = 'add'  ;
		}

		$tpl->assign(array(
									'TITLE'				=>$base->getLang('List Harga Khusus Test Laboratorium'),
									'NAMA_CLASS'  =>$base->getLang('Nama kelas'),
									'HARGA'       =>$base->getLang('Harga Umum'),
									'HARGA_P'       =>$base->getLang('Harga Perusahaan'),
									'VLTPID'			=> $ltpid,
									'VACTION'			=> $action,
									'Nama_Tes'		=>$base->getLang('nama tes'),
									'Tarif Askes'	=>$base->getLang('Tarif Askes'),
									'Tutup'			=>$base->getLang('tutup'),
									'ADD_BUTTON'=>($set=='')?"<input type=\"submit\" class=\"buttons\" name=\"add\" value=\"Add / Edit Data\">":'',
									'NM_TEST'=>ucfirst($base->dbgetone("select a.lpname from lab_param a,lab_test_param b where a.lpid=b.lpid and b.ltpid='$ltpid'"))
									));

		$tpl->defineDynamicBlock('hot_class');

		$sql_hcid="SELECT a.hcid,a.class_name,b.tarif,b.tarif_p,b.ltid,b.ltpid
							 FROM hotel_class a LEFT JOIN lab_tarif b ON b.hcid=a.hcid AND b.ltpid='$ltpid'
							 WHERE a.is_delete IS NOT TRUE";//echo $sql_hcid;
		$rs = $base->dbquery($sql_hcid);
		
		if($rs->EOF)
		{
		$tpl->assign('hot_class','');
		}

		$d = "[<a href=\"?mod=laboratory_harga_khusus_act&ltid=".$rs->fields['ltid']."&ltpid=$ltpid&action=delete\">delete</a>]";
		while(!$rs->EOF)
		{
			//cek tarif umum
			if($rs->fields['tarif'] == '' ||  $rs->fields['tarif'] == '0.00'){
			$tarif = "";
			$delete = '';
			}else{
			$delete = $d;
			$tarif = $rs->fields['tarif'];
			}
			
			//cek tarif perusahaan
			if($rs->fields['tarif_p'] == '' ||  $rs->fields['tarif_p'] == '0.00'){
			$tarif_p = "";
			$delete_p = '';
			}else{
			$delete = $d;
			$tarif_p = $rs->fields['tarif_p'];
			}

			$tpl->assignDynamic('hot_class',array(
					'VNAMA_CLASS' =>$rs->fields['class_name'],
					'VLTPID' =>$ltpid,
					'VDELETE' =>($set =='')? $delete:'',
					'VHARGA'			=>$this->format_money($base,$tarif),
					'VHARGA_P'			=>$this->format_money($base,$tarif_p),
					));
			$tpl->ParseConcatDynamic('hot_class');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	}/*}}}*/

		/** ---  Laboratorium harga khusus act ---- **/
	function sub_laboratorium_harga_khusus_add($base)/*{{{*/
	{
		$tpl= $base->_get_tpl('laboratorium_harga_khusus_add.html');

		$ltid =@intval($this->get_var('ltid'));
		$ltpid =@intval($this->get_var('ltpid'));
		$action = $this->Q['action'];

		$tpl->defineDynamicBlock('class');
		$tpl->assign(array(
									'TITLE_ADD'		=>$base->getLang('Form Harga kelas'),
							  	'NAMA_CLASS'  =>$base->getLang('Nama kelas'),
									'HARGA'       =>$base->getLang('Harga'),
									'HARGA_P'			=>$base->getLang('Harga Perusahaan'),
									'Simpan'			=> $base->getLang('Simpan'),
									'Batal'				=> $base->getLang('batal'),
									'VLTPID'			=>$ltpid,
									'VACTION'			=>$action
											));

		$sql_hcid="SELECT hcid,class_name FROM hotel_class order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM lab_tarif WHERE ltpid='$ltpid' AND hcid='%d' ";

		if($rs->EOF)
		{
		$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif'] == '0.00' || $rs2->EOF )? $harga = '' : $harga = $rs2->fields['tarif'];
			($rs2->fields['tarif_p'] == '0.00' || $rs2->EOF )? $harga_p = '' : $harga_p = $rs2->fields['tarif_p'];

			$tpl->assignDynamic('class',array(
							'VNAMA_CLASS' => $rs->fields['class_name'],
							'VLTID' =>$rs2->fields['ltid'],
							'VHCID' => $rs->fields['hcid'],
							'VHARGA' => round($harga,0),
							'VHARGA_P' => round($harga_p,0),
							));
			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}
		
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_laboratorium_harga_khusus_act($base)/*{{{*/
	{
		$ltid =@intval($this->get_var('ltid'));
		$ltpid =@intval($this->get_var('ltpid'));
		$action = $this->get_var('action') ;

		$record['ltpid']= $ltpid ;
		$record['modify_id']= $_SESSION['userdata']->pid ;
			
		if($ltid == '' && $action == 'add') // data baru
		{			
					$record['create_id']= $_SESSION['userdata']->pid ;
					for($d=0;$d<count($this->P['hcid']);$d++)
					{
						$record['hcid']= $this->P['hcid'][$d];
						$record['tarif']= $this->P['tarif'][$d];
						$record['tarif_p']= $this->P['tarif_p'][$d];

						$sql_tarif="SELECT * FROM lab_tarif";
						$rs = $base->dbquery($sql_tarif);
						$sql_add = $base->db->getInsertSQL($rs,$record);
						$base ->dbQuery($sql_add);
					}
		}
		
		if($action == 'edit')  // edit data 
		{ 
			
			for($d=0;$d<count($this->P['hcid']);$d++)
			{	
				$sql_check = "select ltid,hcid from lab_tarif WHERE ltpid='$ltpid' and hcid ='".$this->P['hcid'][$d]."'";
				$check = $base->dbquery($sql_check);
				
				$record['hcid']= $this->P['hcid'][$d];

				if(!$check->EOF){
					$record['tarif']= $this->P['tarif'][$d] ;
					$record['tarif_p']= $this->P['tarif_p'][$d] ;
					$sql ="SELECT * FROM lab_tarif WHERE ltid='".$check->fields['ltid']."'";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->GetUpdateSQL($rs,$record);
				}else{
					$record['tarif']= $this->P['tarif'][$d];
					$record['tarif_p']= $this->P['tarif_p'][$d];
					$sql ="SELECT * FROM lab_tarif";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->getInsertSQL($rs,$record);
				}
				$base ->dbQuery($sql_edit);
			}
		}
		
		if($action == 'delete')  // delete data 
		{
			$sql = "DELETE FROM lab_tarif where ltid='$ltid'";
			$base->dbquery($sql);
		}
		
		die("<script language=\"javascript\">window.location.replace('?mod=laboratory_harga_khusus&ltpid=".$ltpid."&".MYSID."');</script>");

		//$this->ltpid = $ltpid;
		//$this->sub_laboratorium_harga_khusus($base);
	}/*}}}*/

  /** statistik lab */
  function sub_lab_stat($base)/*{{{*/
  {
	//$base->kcfg['debug_level'] = 2;
	//$base->db->debug = true;
	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=laboratory_stat.xls');
		$tpl = $base->_get_tpl('laboratory_stat_excel.html');
		// CSS. dadan 2006-08-31
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
	{
		$tpl = $base->_get_tpl('laboratory_stat.html');
	}
    $dt = new dateparse;
	
	$sql = "select hcid,class_name from hotel_class where is_temp_closed='f' AND hcid <> 0";
	$rs  = $base->dbQuery($sql);
	$i = 0;
	while(!$rs->EOF)
	{
		$td_class .= "<th width=\"50\" align=\"center\"><strong>".$rs->fields['class_name']."</strong></th>";
		$arr_j[$rs->fields['hcid']] = $rs->fields['class_name'];
		$rs->movenext();
		$i++;
	}

    $d = $this->get_adv_list_form($base,$tpl);
		//katagoti
		$lpgid =@intval($this->get_var('lpgid'));
		
		$sql1 = "SELECT lpgrname,lpgid FROM lab_paramgroup ORDER BY lpgrname";
		$rs1  = $base->dbQuery($sql1);
		$tpl->assign('VKAT', $rs1->getMenu2('lpgid',$lpgid,true,false,0,'class="textbox"'));


    if ($this->get_var('dolist') == '')
    {
      $tpl->defineDynamicBlock(array('list'));
      $tpl->Assign('list','');
    }
    else
    {
      $tpl->defineDynamicBlock(array('row'));
			
			$nm_gr=$base->dbGetOne("SELECT lpgrname FROM lab_paramgroup WHERE lpgid='{$lpgid}'");
			//echo "$nm_gr";
      $tpl->Assign(array(
        'TITLE_LIST_ORDER' => $base->getLang('List Hasil Pencarian '.$dt->isodate2string($d['start'])." &nbsp; - &nbsp; ".$dt->isodate2string($d['end']).' Katagori '.$nm_gr),
		'TD_CLASS'			=> $td_class,
      ));
      
    $sql = 
        "
		SELECT
		  a.lpname,a.lpid,(SELECT max(urutan) 
        FROM laboratory_param c 
        WHERE c.lpid=a.lpid) as urutan,
		";
	
	foreach($arr_j as $k => $v)
	{
		$sql.=" SUM(a.j".$k.") AS j".$k.", ";
	}
	
	$sql.="
		SUM(a.rajal) AS rajal
		FROM
		(
		SELECT 
		a.lpname,a.hcid,a.lpid,
		";
	foreach($arr_j as $k => $v)
	{
		$sql.=" (CASE WHEN a.hcid=".$k." THEN COUNT(a.lpid) ELSE 0 END) AS j".$k.", ";
	}
	$sql.="
		(CASE WHEN a.hcid = 0 THEN COUNT(a.lpid) ELSE 0 END) AS rajal
		FROM v_laboratory_order a,laboratory_param c 
		WHERE a.lpid=c.lpid AND a.tgl>=date('{$d['start']}') AND a.tgl<=date('{$d['end']}') AND c.lpgid='{$lpgid}'
		GROUP BY a.lpid,a.lpname,a.hcid
		) a
		GROUP BY a.lpid,a.lpname
		ORDER BY 3
        ";
        //echo "<pre>$sql</pre>";


      $tpl->assign('PREVNEXT','');
			$rs = $base->dbQuery($sql);

      if ($rs->EOF)
      {
        $tpl->assign('row','');
      }

      $i = 0;$tot=$tvvip=$tvip=$tk1=$tk2=$tk3=$trj=0;
      while (!$rs->EOF)
      {
        $i++;
        if ($i % 2 == 0) $col="#F5F5F5";
        else $col = "#FaFaFa";

		$td_dynamic = "";
		$jum = 0;
		foreach($arr_j as $k => $v)
		{
			$t[$k] += $rs->fields['j'.$k];
	
			$jum += $rs->fields['j'.$k];
			$td_dynamic .= "<td align=\"center\">".$rs->fields['j'.$k]."</td>";
		}
		$trj		+=$rs->fields['rajal'];
		//echo "$trj";
		
        $tpl->assignDynamic('row', array(
            'WARNA_INAP' => $col,
			'TD_DYNAMIC' => $td_dynamic,
            'VJ'   => $rs->fields['lpname'],
            'VRJ'  => $rs->fields['rajal'],
			'VJML' => $jum+$rs->fields['rajal'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
	  		foreach($arr_j as $k => $v)
			{
				$td_total .= "<td align=\"center\">".$t[$k]."</td>";
				$tot += $t[$k];
			}
				$tpl->assign(array(
							
							'TRJ'		=> $trj,
							'TD_TOTAL'		=> $td_total,
							'TJML'	=> $tot+$trj,
							'SID'		=> MYSID	
							));

    }
	
	$save_to_excel = '<input type="button" class="btn btn-default" value = "Simpan Ke Excel" onClick="window.location.replace(\'print_no_style.php?mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&lpgid='.$this->get_var('lpgid').'&dolist=yes&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
	//erik
	$tpl->assign(array(
	'EXCEL'		=> $save_to_excel,
	'mod'	=> $this->get_var('mod'),
	'Statistik_Pesanan_Laboratorium'=>$base->getlang('Statistik Pesanan Laboratorium'),
	'Perioda_Tanggal'=>$base->getlang('Perioda Tanggal'),
	'Sampai'=>$base->getlang('Sampai'),
	'Lihat'=>$base->getlang('Lihat'),
	'Katagori'=>$base->getlang('Kategori'),
	'Jenis_Pemeriksaan'=>$base->getLang('Jenis Pemeriksaan'),
	'RaJal'=>$base->getLang('rawat jalan'),
	'Jumlah'=>$base->getLang('Jumlah')
	));
    $this->tpl = $tpl;
  }/*}}}*/

  //=========================private functions====================
		/** ---- Static vars ----- **/
	function _static_vars_paramgroup(&$base,&$d,&$tpl)/*{{{*/
	{
		$tpl->assign(array(
					'GROUP'			=>$base->getLang('Kategori Grup'),
					'NO'			=>	$base->getLang('No. Urut'),
					'TITLE_LIST'	=> $base->getLang('Daftar Kategori Tes'),
					'TITLE_ADD'	=> $base->getLang('Form Grup Tes'),
					'NAMA_KATAGORI' => $base->getLang('Nama Kategori'),
					'NAMA_GROUP' => $base->getLang('Nama Grup'),
					'KETERANGAN'	=> $base->getLang('Keterangan'),
					'EDIT'	=> $base->getLang('Edit'),
					'HAPUS'	=> $base->getLang('Delete'),
					'BATAL'	=> $base->getLang('Batal'),
					'No.Urut'=> $base->getLang('No. Urut'),
					'Kategori'=> $base->getLang('Kategori'),
					'Hapus'		=>$base->getLang('Hapus')." this",
					'ini'		=>'',
					'SID'		=> MYSID
					));	

	}/*}}}*/

	function _static_vars_parameter(&$base,&$d,&$tpl)/*{{{*/
	{	   		
		$tpl->assign(array(					
					'TITLE_LIST'	=> $base->getLang('List Parameter Test'),
					'TITLE_ADD'	=> $base->getLang('Form Parameter Test'),
					'NAMA_PARAM' => $base->getLang('Nama Parameter'),
					'SATUAN' => $base->getLang('Satuan'),
					'KETERANGAN'	=> $base->getLang('Keterangan'),
					'EDIT'	=> $base->getLang('Edit'),
                    'TARIF'	=> $base->getLang('Tarif'),
					'HAPUS'	=> $base->getLang('Delete'),
					'BATAL'	=> $base->getLang('Batal'),
				          'COANAME' => $base->getLang('Nama Akun Pendapatan'),
						  'Cari_Parameter'=>$base->getLang('cari parameter'),
				          'KODE' => $base->getLang('Nomor Akun'),
				          'GABUNG' => $base->getLang('Gabung ke Akun'),
				          'NEWCOA' => $base->getLang('No. Akun Baru'),
				          'CURCOA' => $base->getLang('Kode Transaksi'),
									'SID'		=> MYSID,
				          'DATACOL' => $base->getLang('Jumlah Kolom'),
				          'DATAROW' => $base->getLang('Jumlah Baris'),
					 'KAT'		=> $base->getLang('Katagori'),
					 'Hapus'	=>$base->getLang('Hapus')." this",
					 'ini'		=>'',
                     'LABGRUP'=> $base->getLang('Lab Grup'),
                     'ISTEST' => $base->getLang('Is Test'),
                     'ISHEADER'=>$base->getLang('Is Header'),
                     'ISRUJUK'=>$base->getLang('Is Rujukan'),
                     'TIPEHASIL'=>$base->getLang('Tipe Hasil'),
				'Set_parameter_lab'		=> $base->getLang('Pilih Parameter Lab'),
				'Angka' 							=> $base->getLang('Angka'),
				'Text' 								=> $base->getLang('Text'),
				'Negatif/Positif' 		=> $base->getLang('Negatif').'/'.$base->getLang('Positif'),
				'Reaktif/NonReaktif' 	=> $base->getLang('Reaktif').'/ Non'.$base->getLang('Reaktif'),
					));	
	}/*}}}*/

	function _static_vars_newtest(&$base,&$tpl)/*{{{*/
	{
		
				$tpl->assign(array(
					'TITLE'	=>$base->getLang('Form Konfigurasi Tes'),
					'TITLE_DETAIL'	=>$base->getLang('Detail Tes Baru'),
					'TITLE_LIST_TEST'	=>$base->getLang('List Tes Laboratorium'),
					'URUT'	=>'&nbsp;'. $base->getLang('Urutan'), 
					'PARAM'	=>'&nbsp;'. $base->getLang('Parameter'), 
					'KAT'	=>'&nbsp;'. $base->getLang('Katagori'),
					'JUMLAH'	=>'&nbsp;'. $base->getLang('Jml. Pakai'),
					'JML_SATUAN'=>'&nbsp;'. $base->getLang('Satuan'),
					'HARGA'	=>'&nbsp;'. $base->getLang('Harga Umum'),  
					'HARGA_P'	=>'&nbsp;'. $base->getLang('Harga Perusahaan'),  
					'MEDIAN'	=> '&nbsp;'.$base->getLang('Median'),  
					'LO_BOUND'	=> '&nbsp;'.$base->getLang('Lo Bound'),  
					'HI_BOUND'	=> '&nbsp;'.$base->getLang('Hi Bound'),  
					'LO_CRITICAL'	=>'&nbsp;'. $base->getLang('Batas Terendah'),  
					'HI_CRITICAL'	=> '&nbsp;'.$base->getLang('Batas Tertinggi'),  
					'LO_TOXIC'	=>'&nbsp;'. $base->getLang('Lo Toxic'),  
					'HI_TOXIC'	=>'&nbsp;'. $base->getLang('Hi Toxic'),  
					'NREF'		=>'&nbsp;'. $base->getLang('Nilai Refferensi'),
					'KETERANGAN'	=>'&nbsp;'. $base->getLang('Keterangan'),
					'URUTAN'		=> '&nbsp;'. $base->getLang('Urutan'),
					'RUJUKAN'		=> '&nbsp;'. $base->getLang('Rujukan'),
					'KD_TRANS'	=>'&nbsp;'. $base->getLang('Kode Transaksi'),
					'CURCOA'	=>'&nbsp;'. $base->getLang('Kode Transaksi'),
					'FUNGSI'	=>'&nbsp;'. $base->getLang('Fungsi'),
					'PLUS'=>$base->getLang('Tambah Akun Baru'),
					'SUBMIT'	=> $base->getLang('Edit'),
					'LIST'	=> $base->getLang('Lihat')." List",
					'HAPUS'	=> $base->getLang('Delete'),
					'BATAL'	=> $base->getLang('Batal'),
					'IMG1'	=> "<img src=\"images/icon/rp.gif\" alt=\"".$base->getLang('Lihat Harga Khusus')."\" border=\"0\" align=\"absmiddle\">",
					'ALT1'	=>$base->getLang('Lihat Harga Khusus'),
					'IMG2'	=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"delete Data\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">",
					'ALT2'	=> "Delete Data",					
					'SID'		=> MYSID
					));	

	}/*}}}*/

	function _get_patient_name($base,$pid)/*{{{*/
	{
			$sql = "select name_real,name_family,name_marga from person where pid='$pid' ";
			$rs  = $base->dbquery($sql);
			if($rs->EOF)
			return '-';
			else
			return $rs->fields['name_real']." ".$rs->fields['name_family'];
	}/*}}}*/

  /** form untuk isi parameter listing periode */
  function get_adv_list_form($base,&$tpl)/*{{{*/
  {
    $dp= new dateparse;
    $d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));

    $tpl->Assign(array(
      'DAYS'   => $dp->get_combo_option_date($d),
      'MONTHS' => $dp->get_combo_option_month_long($m),
      'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      'DAYS2'  => $dp->get_combo_option_date($d2),
      'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
    ));

    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
  }/*}}}*/
  /*--------------------------patient rujukan--------------------*/
function sub_patient_inside_lab($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('patient_list_rawats.html');
        $tpl->defineDynamicBlock(array('row'));
		$d = new dateparse;
        $is_lab = $this->get_var('is_lab');
        $is_inp = $this->get_var('is_inp');
        $is_mcu = $this->get_var('is_mcu');
        $is_bebas = $this->get_var('is_bebas');


        if (!$this->Q['d'] || !$this->Q['m'] || !$this->Q['y'])
        {
            $this->Q['d'] = date('d',time());
            $this->Q['m'] = date('m',time());
            $this->Q['y'] = date('Y',time());
        }

        $dsearch = "{$this->Q['y']}-{$this->Q['m']}-{$this->Q['d']}";

        if ($this->Q['cmd'] == 'archive') //list pasien masuk per tgl
        {
            $addsql = " AND b.reg_date='{$dsearch}'";
        }
        else //current pasien rawat list
        {
            $addsql = " AND b.is_discharged='f'";
        }

        $now = date('Y-m-d');

        //query untuk waktu sekarang dan sebelumnya
    /*
        $sql = "SELECT
                            a.name_real,a.name_family,name_marga,a.pid,a.addr_str,a.sex,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept
                        FROM person a,regpatient b
                        WHERE
                            a.pid=b.pid $addsql and date(b.reg_date) <= (select CURRENT_DATE)
                        ORDER BY LOWER(a.name_real)
                        ";
    */
        $sql = "SELECT
                            a.name_real,a.name_family,name_marga,a.pid,a.addr_str,a.sex,
                            b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
                            (SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept,
                            b.nama_bebas,b.alamat_bebas,b.sex_bebas,b.current_bed_nr
                        FROM person a,regpatient b
                        WHERE
                            a.pid=b.pid $addsql and b.is_perjanjian='f'";
			
		$sql .= ($is_inp!='') ? " AND is_inpatient='$is_inp'" : "";
		$sql .= ($is_mcu=='t')? " AND b.current_dept_nr = '27'":"";	
		$sql .= ($is_mcu=='f')? " AND b.current_dept_nr <>'27'":"";	
      	$sql .= ($is_bebas=='t') ? " AND a.pid='0'" : "";
      	$sql .= ($is_bebas=='f') ? " AND a.pid<>'0'" : "";
		$sql .= ($sortby=$this->get_var('sortby')=='name')?" ORDER BY LOWER(a.name_real)":'';
		$sql .= ($sortby=$this->get_var('sortby')=='date' || $sortby=='')?" ORDER BY b.reg_date desc":'';

        //AND b.parent_regpid IS NULL
      if($is_inp!='')
        $rawat = ($is_inp=='t') ? 'Rawat Inap' : 'Rawat Jalan';
      elseif($is_mcu=='t')
        $rawat = 'Medical Check Up';
      elseif($is_bebas=='t')
        $rawat = 'Bebas';
	
	$link  = ($is_inp!='')?'&is_inp='.$this->get_var('is_inp'):'';
	$link .= ($is_bebas!='')?'&is_bebas='.$this->get_var('is_bebas'):'';
	$link .= ($is_mcu!='')?'&is_mcu='.$this->get_var('is_mcu'):'';
	
      $tpl->Assign(array(
            'TITLE'	=> $base->getLang('List Pasien '.$rawat),
			'ACT_BYNAMA'=> '?mod='.$this->get_var('mod').$link.'&sortby=name&'.MYSID,
			'ACT_BYTGL'=> '?mod='.$this->get_var('mod').$link.'&sortby=date&'.MYSID,
            'TABCLR_RI'	=> ($is_inp=='t') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_RJ'	=> ($is_inp=='f') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_MC' => ($is_mcu=='t') ? '#ADC2B3' : '#DADDD0',
            'TABCLR_BE' => ($is_bebas=='t') ? '#ADC2B3' : '#DADDD0',
            'SID'			=> MYSID,
            ));

      $rss= $base->db->Execute($sql);
      $count_row= $rss->RecordCount();

        $p = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
        if($count_row > $base->kcfg['maxnum'])
        {
            for ($y = 0; $y < count($links); $y++)
                {
                    $l .= $links[$y] ."&nbsp;&nbsp;";
                }
                $tpl->assign('PREVNEXT', $l);
            }else{
            $tpl->assign('PREVNEXT','');
        }

        $kosong ="<tr align=\"center\" style=\"BACKGROUND-COLOR:#F5F5F5\"><td align=\"center\" colspan=\"6\"><font color=\"maroon\"><em>".$base->getLang('Tidak ada pasien yang dirawat')."<em></font></td></tr>";
        if ($rs->EOF)
        {
            $tpl->assign('row','');
            $tpl->assign('KOSONG',$kosong);
        }else{
            $tpl->assign('KOSONG','');
        }
		
        while (!$rs->EOF)
        {
			if($rs->fields['is_inpatient']=='t')
			{
				$sql = "SELECT b.room_prefix||''||b.room_nr as ruang
						FROM hotel_bed a,hotel_room b,hotel_class c
						WHERE b.hrid=a.hrid AND c.hcid=b.hcid AND a.hbid=".$rs->fields['current_bed_nr'];
				 $vdept = $base->dbGetOne($sql);
			}
			else
			{ 	
				$vdept = $rs->fields['dept'];
			}
          $nama1=ucwords($rs->fields['name_real'])."&nbsp;".ucwords($rs->fields['name_marga']);
          $nama2=$rs->fields['nama_bebas'];
  
		  $href="?mod=lab_detail_inap&regpid={$rs->fields['regpid']}&pid={$rs->fields['pid']}&".MYSID."";			
            $tpl->assignDynamic('row', array(
                'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
                'VSEXX'   => $this->get_sex($rs->fields['sex']),
                'VSEX'    => ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']),
                'VALAMAT' => ($rs->fields['pid']==0)?$rs->fields['alamat_bebas']:$rs->fields['addr_str'],
                'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
                'VDEPT'   => $vdept,
				'HREF'    => $href,
                'VNAMA'   => ($rs->fields['pid']==0)?$nama2:$nama1,
                'VTIPE'   => $this->get_admit_type_name($base,$rs->fields['regpid']),
                'PILIH'   => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }/*}}}*/

  // Haekal : numpang sementara, mau masukin nilai normal ke laboratorium
  // engke ge dihapus deui da
  function sub_upload_form_normal($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('upload_form_subnormal.html');
	$tpl->assign(array(
			'Upload_File_untuk_Nilai_Normal'=>$base->getlang('Upload File untuk Nilai Normal'),
			'File'=>$base->getlang('File'),
			'Simpan'=>$base->getlang('Simpan'),
			'SID'	=> MYSID,
		));
		
    $this->tpl = $tpl;
  }/*}}}*/

	function sub_act_upload($base)/*{{{*/
	{
		
		loadClass('Bs_CsvUtil');
		$csv = new Bs_CsvUtil;
    print('<pre>');
		print_r(unserialize('a:5:{s:7:"jml_col";s:1:"1";s:7:"jml_row";s:2:"21";s:8:"rowtitle";a:20:{i:1;s:15:"Jam Dikeluarkan";i:2;s:13:"Jam Diperiksa";i:3;s:6:"Volume";i:4;s:11:"Konsistensi";i:5;s:3:"Bau";i:6;s:5:"Warna";i:7;s:9:"PH/Reaksi";i:8;s:6:"Jumlah";i:9;s:23:"Morfologi Bentuk Normal";i:10;s:32:"<b>Morfologi Bentuk Abnormal</b<";i:11;s:12:"Makrocephali";i:12;s:12:"Mikrocephali";i:13;s:9:"Bicephali";i:14;s:30:"<b>1 Jam setelah ejakulasi</b>";i:15;s:5:"Hidup";i:16;s:5:"Lemah";i:17;s:4:"Mati";i:18;s:15:"Lama Abstinensi";i:19;s:16:"Cara Pengeluaran";i:20;s:9:"Lain Lain";}s:8:"txttitle";a:20:{i:1;s:0:"";i:2;s:0:"";i:3;s:2:"CC";i:4;s:0:"";i:5;s:0:"";i:6;s:0:"";i:7;s:0:"";i:8;s:10:"Juta / mm3";i:9;s:1:"%";i:10;s:0:"";i:11;s:1:"%";i:12;s:1:"%";i:13;s:1:"%";i:14;s:0:"";i:15;s:1:"%";i:16;s:1:"%";i:17;s:1:"%";i:18;s:4:"Hari";i:19;s:0:"";i:20;s:4:"/LPB";}s:8:"reftitle";a:20:{i:1;s:0:"";i:2;s:0:"";i:3;s:5:"3 - 5";i:4;s:0:"";i:5;s:0:"";i:6;s:0:"";i:7;s:9:"6.5 - 7.5";i:8;s:8:"60 - 120";i:9;s:4:"> 40";i:10;s:0:"";i:11;s:0:"";i:12;s:0:"";i:13;s:0:"";i:14;s:0:"";i:15;s:0:"";i:16;s:0:"";i:17;s:0:"";i:18;s:4:"3- 5";i:19;s:0:"";i:20;s:0:"";}}'));
    print('</pre>');
		//$arrCsv = $csv->csvFileToArray($fullPath, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		//$arrCsv = $csv->csvStringToArray($string, $separator=';', $trim='none', $removeHeader=FALSE, $removeEmptyLines=FALSE, $checkMultiline=FALSE)
		
		$data = $base->get_uploaded_files('file',array('csv','xls'),false);
		#print_r($data);
		$stringData = $data[2]['content'];
		
		#echo $stringData;
		
		$arrCsv = $csv->csvStringToArray($stringData, ';', 'none', false, true, true);
		
    if(empty($arrCsv) && !is_array($arrCsv))
		{
			$info1 = 'Update Failed';
			$info2 = 'CSV bukan array atau kosong';
			return $this->sub_update_info($base, $info1, $info2);
		}
		
		$sqli = array();
    $id = 0;
    $data_laki = '';
    $data_wanita = '';
		foreach($arrCsv as $k => $v)
		{
			//$InfoArrCsv[0] = "patId";
			//$InfoArrCsv[1] = "pid";
			$InfoArrCsv[2] = "uraian";
			$InfoArrCsv[3] = "lpsatuan";
			$InfoArrCsv[4] = "data";
			$InfoArrCsv[5] = "sex";
			//$InfoArrCsv[6] = "addr_str";
			//$InfoArrCsv[7] = "contact_person";
			$InfoArrCsv[8] = "lpid";

      if($v[8] == $id) {
        if($v[5] == 'L') {
          echo 'data laki : '.$data_laki.'<br>';
          $data_laki .= $v[4].';';
        } elseif($v[5] == 'P') {
          echo 'data wanita : '.$data_wanita.'<br>';
          $data_wanita .= $v[4].';';
        } else {
          echo 'data laki : '.$data_laki.'<br>';
          echo 'data wanita : '.$data_wanita.'<br>';
          $data_laki .= $v[4].';';
          $data_wanita .= $v[4].';';
        }
      }
      
      $id = $v[8];      
      /*
      print('<pre>');
			print_r($v);
      print('</pre>');
      /*
			$oldpid = explode("-",$v[1]);
			
			$base->db->debug = true;
			// CEK , apakah pid sudah ada/masuk.
			$newpid = $oldpid[1];
			$sql = "SELECT 't' FROM person WHERE pid=".$newpid;
			$ada = $base->dbGetOne($sql);
			
			if($ada=='t' || $v[2]=='') // SUDAH ada
			{
				#$failed = implode(";",$v);
				#$documentary .= $failed."\n";
				continue;
			}
			*/
			
			$ph_nr = substr($v[5],0,16);
			$addr_zip = substr($v[12],0,8);;
			$record['pid'] 			= $newpid;
			$record['name_real'] 	= ucwords(strtolower($v[2]));
			$record['sex'] 			= ($v[3]=='1')?'m':'f';
			$record['date_birth'] 	= $v[4];
			$record['ph_nr'] 		= $ph_nr;
			$record['addr_str'] 	= $v[6];
			$record['contact_person'] = $v[7];
			$record['contact_addr'] = $v[8];
			$record['last_education'] = $v[9];
			$record['kecamatan'] 	= $v[10];
			$record['kelurahan'] 	= $v[11];
			$record['addr_zip'] 	= $addr_zip;
			//$sql = "SELECT * FROM person WHERE 1=2";
			//$rs  = $base->dbQuery($sql);
			//$sqli[] = $base->db->getInsertSql($rs, $record);
		}
    die();
		/*
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		
		if(empty($sqli) || !is_array($sqli))
		{
			$info1 = 'Update Gagal';
			$info2 = 'SQL bukan array atau kosong';
			return $this->sub_update_info($base, $info1, $info2);
		}
		#die('oke here');
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{	
				$base->db->rollBackTrans();
				$info1 = 'Update Gagal';
				$info2 = $v;
				return $this->sub_update_info($base, $info1, $info2);
				break;
			}
		}
		if($ok)
		{
			$info1 = "SUKSES";
			$base->db->commitTrans();
			#$base->db->rollBackTrans();
		}
		$base->kcfg['soft_error'] = false;
    */
		
		$this->sub_update_info($base, $info1, $documentary);
	}/*}}}*/
	
	function sub_update_info($base, $info1='', $info2='')/*{{{*/
	{
		$tpl = $base->_get_tpl('update_askes_message.html');
		$tpl->assign(array(
			'VMESSAGE1'	=> $info1,
			'VMESSAGE2'	=> $info2,
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	// haikal
	function sub_print_lab_kwitansi($base)/*{{{*/
	{		
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('laboratory_kwitansi.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;		
		$locid = $this->get_var('locid');
		
		$is_valid =	$base->dbGetOne("SELECT is_valid FROM laboratory_order_chem WHERE locid='$locid'");
		$finish = $base->dbGetOne("SELECT finish_date FROM laboratory_order_chem WHERE locid='$locid'");
				
		$sqh = "SELECT 	c.regpid,b.locid,d.pid,c.nama_bebas,d.name_real
						, (select e.name_short from department e
						   where c.current_dept_nr=e.did) as asal_pasien
						, (select f.name_real from person f
						   where b.doctor_id=f.pid) as dokter
						, b.order_date,b.sampling_date, b.finish_date, c.ifirm_id,c.is_inpatient
						,c.current_bed_nr, b.status
						,(CASE WHEN c.fgid IS NULL THEN 1 ELSE c.fgid END) as fgid
				FROM    laboratory_order_chem b,regpatient c,person d
				WHERE   b.regpid=c.regpid AND c.pid=d.pid AND b.locid=".$locid;
		$rh = $base->dbQuery($sqh);
				
		$sql_jamin = "";//($rh->fields['ifirm_id']!="")?",(SELECT 't' FROM insurance_exception f WHERE f.ifirm_id=".@intval($rs->fields['ifirm_id'])." AND f.bphid=4 AND f.service_id=a.ltpid) as tak_dijamin ":"";
		if($rh->fields['is_inpatient']=='t')
		{
			$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rh->fields['current_bed_nr']);
			$sql_per_class = ",(SELECT (cost_dr + cost_jp + cost_other + sales_rs) as tarif FROM laboratory_tarif WHERE ltpid=a.ltpid AND hcid=".$hcid.") as tarif_per_class
								,(SELECT tarif_p FROM lab_tarif WHERE ltpid=a.ltpid AND hcid=".$hcid.") as tarif_per_class_p";
		}
		if($hcid=='') {
				$sql_tarif_baru = ' (select (cost_dr + cost_jp + cost_other + sales_rs) as tarif 
														 from laboratory_tarif 
														 where hcid=0 and lpid=d.lpid and fgid='.$rh->fields['fgid'].') as test_price, ';
			} else {
				$sql_tarif_baru = ' (select (cost_dr + cost_jp + cost_other + sales_rs) as tarif 
														 from laboratory_tarif 
														 where hcid='.$hcid.' and lpid=d.lpid and fgid='.$rh->fields['fgid'].') as test_price, ';
			}
		
		$sql = "	SELECT	a.lodid,a.locid,a.harga_rujukan,d.lpid, d.nreff, 
								d.is_rujukan,".$sql_tarif_baru."e.lpgrname,
								d.lpname,a.lab_prov,a.result,a.result_note,
								d.data,a.subdata,a.is_printable,d.lpsatuan,
								d.group_kode_brg, 
								d.lpid	".$sql_jamin."		
								,a.nnormal,a.nnormal_sub
								,a.is_cito
								, b.is_valid 
								, (x.amount+x.potongan) as harga_bill
								--,(x.amount) as harga_bill
							FROM laboratory_order_chem_detail a
								LEFT JOIN bill_patient_row x ON (x.bill_id=a.lodid AND x.bphid=4)
								,laboratory_order_chem b,laboratory_param d,lab_paramgroup e 
							WHERE a.locid=b.locid AND a.lpid=d.lpid AND d.lpgid=e.lpgid AND a.locid='$locid' AND a.is_bill is true
							ORDER BY lodid";
		//echo $sql;												
		$rs = $base->dbQuery($sql);
		
		$mydid = $base->dbGetone("select a.current_dept_nr from regpatient a where a.regpid = " . $rh->fields['regpid']);		
		
		if($rs->EOF) 
			$tpl->assign('row','');
		else
		{
			$i = 1; $vtot = 0;
			while(!$rs->EOF)
			{
				
				if ($rs->fields['is_cito'] == 't')
				{
					$is_cito = true;			
					$x_cito = 1*($base->dbgetone("SELECT coalesce(data,'0') FROM configs_rs WHERE confname = 'is_cito_lab'"));
				}
				else
				{
					$is_cito = false;			
					$x_cito = 1;
				}
			
				if($rs->fields['is_valid']=='t') { # sudah confirm
					$test_price = $rs->fields['harga_bill'];
				} else # belum confirm
					if($rs->fields['lab_prov']=='t')
					{
						$test_price = $rs->fields['harga_rujukan'];
					}
					else
					{
						$test_price = $rs->fields['test_price'];
						# jika odc, hcid ngikutin kelas odc bukan outpatient					
						if($mydid==26) $test_price = $rs->fields['harga_rujukan'];
					}				
				
				$vhrg_ruj = $this->format_money($base,$test_price*$x_cito)."<br>";
				$tot = $test_price*$x_cito;
												
				$tpl->assignDynamic('row',array(
					'NO'		=>	$i++.'.',
					'URAIAN'	=>	$rs->fields['lpname'],
					'JML'		=>	1,
					'TARIF'		=>	$vhrg_ruj
				));
				$vtot += $tot;				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		#var_dump(intval($vtot));
		LoadClass('nominal');
		$nm = new nominal;
		$terbilang = $nm->money2string(intval($vtot));
				
		$tpl->assign(array(
			'NO_TRANS'		=>	$this->get_admit_id($rh->fields['regpid']),
			'NO_LAB'		=>	$locid,
			'NO_RM'			=>	($rh->fields['pid']!=0)?$this->get_medical_record_id($rh->fields['pid']):'<em>Px Bebas</em>',
			'NAMA'			=>	($rh->fields['nama_bebas']!='')?$rh->fields['nama_bebas']:$rh->fields['name_real'],
			'ASAL'			=>	$rh->fields['asal_pasien'],
			'DOKTER'		=>	$rh->fields['dokter'],
			'PEMBAYARAN'	=>	'',
			'TGL_PERIKSA'	=>	$dp->dbtstamp2string($rh->fields['sampling_date']),
			'TGL_SELESAI'	=>	$dp->dbtstamp2string($rh->fields['finish_date']),
			'TOTAL'			=>	$this->format_money($base,$vtot),
			'TERBILANG'		=>	'#'.$terbilang.'#',
			'PETUGAS'		=>	$base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid),
			'RINCIAN_BIAYA_LABORATORIUM'=>$base->getLang('RINCIAN BIAYA LABORATORIUM'),
			'Uraian'		=>$base->getLang('keterangan'),
			'Jml'			=>$base->getLang('jumlah'),
			'Tarif'			=>$base->getLang('tarif'),	
			'No.Tran'		=>$base->getLang('No. Reg.'),
			'No.Lab'		=>$base->getLang('No. Order'),
			'No.RM'			=>$base->getLang('No. RM'),
			'Nama'			=>$base->getLang('Nama'),
			'Asal_Pasien'	=>$base->getLang('Asal pasien'),
			'Dokter'		=>$base->getLang('Dokter'),
			'Pembayaran'	=>$base->getLang('Pembayaran'),
			'Tgl.Periksa'	=>$base->getLang('Tgl. Periksa'),
			'Tgl.Selesai'	=>$base->getLang('Tgl Selesai'),
			'Terbilang'		=>$base->getLang('Terbilang'),
			'Petugas'		=>$base->getLang('Petugas'),
			'Tutup'			=>$base->getLang('tutup'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function check_bill_status_lab($base, $locid) /*{{{*/
	{
		$sql = "SELECT a.ifirm_id, a.ins_pay_type
						FROM   regpatient a, laboratory_order_chem b
						WHERE  a.regpid=b.regpid AND b.locid='".$locid."'";
		$rs  = $base->dbQuery($sql);
		$ifirm_id = intval($rs->fields['ifirm_id']);
		$ins_pay_type = $rs->fields['ins_pay_type'];
		if($ifirm_id > 0) return 'company';
		
		$sql = "SELECT c.bpid,c.description
					   ,(SELECT 'lunas'::TEXT FROM bill_patient_payment x WHERE x.bpid=c.bpid LIMIT 1) AS status
				FROM   laboratory_order_chem a, laboratory_order_chem_detail b, bill_patient_row c
				WHERE  a.locid=b.locid AND a.regpid=c.regpid
					   AND c.bphid=4 AND c.bill_id=b.lodid
					   --AND a.regpid='$regpid'
					   AND a.locid='".$locid."'";
					   
		#------------------------------------------------------------------------------------------					   
		
		$sql2 =	"SELECT ax.status FROM (
				".$sql."
				)ax	WHERE LOWER(ax.status)='lunas' LIMIT 1";#echo $sql;
		$lunas = $base->dbGetOne($sql2);
		if(strtolower($lunas)=='lunas')
			return 'lunas';
		else
			return 'belum bayar';
		
	} /*}}}*/

  function sub_list_consumable ($base)/*{{{*/
  {
    $xls = $this->get_var('xls');
    if ($xls == '') $addtxt = "<a href='?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&xls=yes&".MYSID."'><b>[GET XLS]</b></a>";
    $txt = "<html><body>$addtxt<table border=1><tr><th>Lab Test</th><th>Kode Consumable</th><th>Nama Consumable</th><th>QTY</th><th>Satuan</th><th>Harga Rata2</th></tr>\n";
    $sql = "SELECT a.lpname,a.group_kode_brg
              FROM laboratory_param a
              ORDER BY LOWER(a.lpname)";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      if ($rs->fields['group_kode_brg']<>'')
      {
        $arr = unserialize($rs->fields['group_kode_brg']);
        //print_r($arr);exit;
        if (is_array($arr['input_brg']))
        foreach ($arr['input_brg'] as $k=>$v)
        {
          $sql = "SELECT kode_brg_asli,nama_brg,kode_satuan,to_char(hargaratarata,'999,999,999.99') as hargaratarata FROM mst_barang WHERE kode_brg='{$v['kode_brg']}'";
          $rs2 = $base->dbquery($sql);
          $txt .= "<tr><td>{$rs->fields['lpname']}</td><td>{$rs2->fields['kode_brg_asli']}</td><td>{$rs2->fields['nama_brg']}</td><td>{$v['qty']}</td><td>{$rs2->fields['kode_satuan']}</td><td>{$rs2->fields['hargaratarata']}</td></tr>\n";
        }
      }
      else
      {
          $txt .= "<tr><td>{$rs->fields['lpname']}</td><td></td><td></td><td></td><td></td></tr>\n";
      }
      $rs->moveNext();
    }
    $txt .= "</table></body></html>";

    if ($xls)
    {
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=lab_consumeable.xls');
    echo $txt;exit;
    }
    else
    {
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->assign('ONE',$txt);
    $this->tpl  = $tpl;
    }

  }/*}}}*/
  
  //--------- tambahan untuk group lab (antio) -------------- 
  function sub_group_deases_list($base)/*{{{*/
	{
		#$base->db->debug=true;
    	$tpl = $base->_get_tpl('group_laboratory_list.html');
		$tpl->defineDynamicBlock(array('row'));
        
        $did = $this->get_var("did");
        $disp = $this->get_var("disp");
		
        /*if (!empty($did))
        {
            if ($did == -999)
            {
                $addsql = " AND 1=1";
            }
            else
            {
                $addsql = " AND a.did={$did}";
            }
        }
        else
        {
            $addsql = " AND 1=2";
        }*/
		if (!empty($did)) $addsql = " AND a.did={$did}";
		
        
        if (!empty($disp))
        {
            if ($disp == "all")
            {
                $addsql .= " AND 1=1";
            }
            else
            {
                $addsql .= " AND a.is_display='{$disp}'";
            }
        }
             
		$sql = "SELECT *,get_department_name(did) as deparment 
                FROM lab_group_deases a 
                WHERE 
                    a.is_delete = 'f'
                    {$addsql} 
                ORDER BY a.name ASC, a.lgdid ASC";
		//echo '<pre>'.$sql.'</pre>';
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		
		$a = 1;
		if($count_row > 15)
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
		{
			$tpl->assign('row','');
		}
		
        if (!$rs->fields["did"])
        {
            //$tpl->assign("row","tidak ada data");
        }
        
		while (!$rs->EOF)
		{
			$labtes = split(';',$rs->fields['ltpid']);
			$txt = '';
			if (is_array($labtes))
			$no = 1;
			foreach( $labtes as $k=>$v)
			{
				if($v != '')
				{
					  $sql = "SELECT a.lpname,c.tarif  FROM laboratory_param a, laboratory_tarif c WHERE c.hcid= '0' and a.lpid = c.lpid and a.lpid = $v";
					  $rs2 = $base->dbquery($sql);
					  $txts .= "<table><tr><td>{$no}.</td><td>{$rs2->fields['lpname']}</td><td>=></td><td>{$rs2->fields['tarif']}</td></tr></table>\n";
					  $txt .="<div style=\"float:auto;clear:both\">
                                <div style=\"float:left;width:10%\">{$no}.</div>
                                <div style=\"float:left;width:90%\">{$rs2->fields['lpname']}</div>                                
                              </div>  ";
                      
                      $no++;
                    
				 }
			}
		 	
			#$showurl = '<a href="?mod=lab_group_add&mode=display&lgdid='.$rs->fields['lgdid'].'&{MYSID}" onClick="window.location.replace(this.href,\'display\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Display').'</a>]';
			
			#$deleteurl = '[<a href="?mod=lab_group_add&mode=delete&lgdid='.$rs->fields['lgdid'].'&{MYSID}" onClick="window.location.replace(this.href,\'Delete\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Delete').'</a>]';
		
			#$editurl = '[<a href="?mod=lab_group_add&mode=edit&lgdid='.$rs->fields['lgdid'].'&{MYSID}" onClick="window.location.replace(this.href,\'editgroup\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Ubah').'</a>]';
			
            $show_hide = ($rs->fields['is_display'] == "t") ? "Hide" : "Show"; 
            
			$tpl->assignDynamic('row', array(
				'VID'   		=> $a++,
				'VGROUPNAME'	=> $rs->fields['name'],
				'VITEM'			=> $txt ,
				'VNOTE'			=> $rs->fields['description'],
				'UEDIT'			=> $editurl ,
				'UDEL'			=> $deleteurl ,
				'USHOW'			=> $showurl ,
				'VDEPT'			=> $rs->fields['deparment'] ,
				'lgdid'			=> $rs->fields['lgdid'],
                'SHOW'          => $show_hide,
                'PARAM'         => strtolower($show_hide),
				'sid'			=> MYSID
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
                
        
        /*$sql_dep = "(SELECT 'ALL (semua departmen)' as name_short, -999 as did)
                    UNION ALL    
                    (SELECT name_short, did
                    FROM department
                    ORDER BY name_short)";
        $rs_dep = $base->dbquery($sql_dep);*/
		$rs_dep = $this->_get_data_department($base, 'f', '0', 't');
        
        $sql_temp = "(SELECT 'ALL' as text, 'all' as val)
                     UNION ALL
                     (SELECT 'SHOW' as text, 't' as val)
                     UNION ALL
                     (SELECT 'HIDE' as text, 'f' as val)"; 
        $rs_temp = $base->dbquery($sql_temp);
        
		$tpl->assign(array(
            'TITLE'      	=> $base->getLang('Complain List '),
            'Fungsi'   		=> $base->getLang('Fungsi'),
			'MYSID'			=> MYSID,
            'CBDEP'         => $rs_dep->getMenu2('did',$did,true,false,0,"class='textbox' id='did'"),
            'CBDISP'        => $rs_temp->getMenu2('disp',$disp,false,false,0,"class='textbox' id='disp'"),
         ));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_lab_group_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laboratory_add_group.html');
		$loginid = $_SESSION['userdata']->pid;
		$id = $this ->get_var('id');
		$tpl->defineDynamicBlock('row');
		$numitem = 0;
		$tmp_lname=$this->get_var('temp_lname');
		$tmp_did=$this->get_var('temp_did');
		$mode = $this ->get_var('mode');
		$lgdid = $this ->get_var('lgdid','');
		$inp = $this ->get_var('inp','');
        $param = $this->get_var('param');
        $did = $this->get_var('did');
		$lname = $this->get_var('lname');
		
		if($mode == 'delete') // disable
		{
			$sql = "update lab_group_deases set is_delete = 'true' WHERE lgdid = $lgdid ";
			$base->dbquery($sql);
			header("Location:".$_SERVER["HTTP_REFERER"]);
		}
		else if ($mode == 'display') // show
		{
		    if ($param == "hide")
            {
                $is_display = "false";
            }
            else if ($param == "show")
            {
                $is_display = "true";
            }   
            
			$sql = "update lab_group_deases set is_display = '{$is_display}' WHERE lgdid = $lgdid ";
			$base->dbquery($sql);
			header("Location:".$_SERVER["HTTP_REFERER"]);
		}
		else if ($mode == 'edit' and $inp == '') // edit
		{
			$sql = "select * from lab_group_deases a where a.lgdid = $lgdid ";
			$rss= $base->db->Execute($sql);
			$data = array();
			$data2 = array();
			
			$_SESSION['input_group_lab'] = '';
			unset($_SESSION['input_group_lab']);
			$_SESSION['header_lab_group'] = '';
			unset($_SESSION['header_lab_group']);
			
			$data2['name'] 		=  $rss->fields['name'];
			$data2['description'] 	=  $rss->fields['description'] ;
			$data2['mode']		= $mode;
			$data2['lgdid']		= $lgdid;
			
			
			$_SESSION['header_lab_group']= $data2;
			
			$labtes = split(';',$rss->fields['ltpid']);
			if (is_array($labtes))
			$no = 1;
			foreach( $labtes as $k=>$v)
			{
				if($v != '')
				{
					$sql = "SELECT a.lpname,c.tarif   
									FROM laboratory_param a ,laboratory_tarif c 
									WHERE c.lpid = a.lpid and c.hcid= '0' and a.lpid = $v";
					$rs2 = $base->dbquery($sql);
					
					$data['ltpid']    	= $v;
					$data['nama']   	= $rs2->fields['lpname'];
					$data['harga'] 		= $rs2->fields['tarif'];
					$data['reference'] 	= $id ;
					
					$_SESSION['input_group_lab'][] = $data;
					$no++;
				 }
			}
			
		 }
		else if ($mode == 'add' and $inp == '') // show
		{
			$_SESSION['input_group_lab'] = '';
			unset($_SESSION['input_group_lab']);
			$_SESSION['header_lab_group'] = '';
			unset($_SESSION['header_lab_group']);
		}
		else
		{
			if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
			{
				$_SESSION['input_group_lab'] = array();
				$tpl->assign('row','');
			}
			else
			{	
				if ($this->get_var('inp') == 'remove')
				{
					$num = @intval($this->get_var('num'));
					if (is_array($_SESSION['input_group_lab'])){
						$_SESSION['input_group_lab'][$num] = '';
						unset($_SESSION['input_group_lab'][$num]);
					}
				}
				elseif ($this->get_var('pesan') == '' && ($this->get_var('inp') == 'add'))
				{
					$sql = "SELECT a.lpname,c.tarif   FROM laboratory_param a,laboratory_tarif c WHERE c.lpid = a.lpid and c.hcid= '0' and a.lpid = ".$this->P['kode'];
					$rs2 = $base->dbquery($sql);
					
					$data = array();
					$data['ltpid']    	= $this->P['kode'];
					$data['nama']   	= $rs2->fields['lpname'];
					$data['harga'] 		= $rs2->fields['tarif'];
					$data['reference'] 	= $id ;
					
					$_SESSION['input_group_lab'][] = $data;
				}
			}
		}
		
		//loop through session data, 
		if (count($_SESSION['input_group_lab']) > 0) // show
		{
			$j = 0;
			foreach ($_SESSION['input_group_lab'] as $k=>$v){
				$j++;
				$numitem++;
				$tpl->assignDynamic('row', array(
					'VNORM'   => $j,
					'VITEM'    => $v['nama'],
					'VHARGA'   => $v['harga'],
					'VNUM'    => $k,
					'ltpid'	 => $v['ltpid'],
					));
				$tpl->parseConcatDynamic('row');
			}
		}
		if (count($_SESSION['input_group_lab']) == 0){
			$tpl->assign('row','');
		}
		
		$sqldept = "select a.name_formal as name,a.did as did 
                    from department a
                    order by name";
		$dept = $base -> dbQuery($sqldept);
		
		if($mode == 'add')
		{
			$did_val=$tmp_did;
			$lname_val=$tmp_lname;
		}
		else
		{
			$did_val=$this->get_var('did',$rss->fields['did']);
			$lname_val=$_SESSION['header_lab_group']['name'];
		}
		
		
		$deptname = $dept -> getMenu2('did',$did_val,true,false,0,'class="textbox" onchange="MWJ_findObj(\'temp_did\').value=this.value;"');
		
		$tpl->assign(array(
			'vname'			=>  $lname_val,
			'vdesc'			=> $_SESSION['header_lab_group']['description'] ,
			'ERR'   		=> $errmsg,
			'NONE'			=> $none,
			'id'			=> $id,
			'NUMVAL' 		=> $numitem,
			'VDATE' 		=>  date("d-m-Y  H:i:s"),  
			'VUSER' 		=>  ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=$loginid ")),
			'id'			=> $id,
			'TGL'			=> $base->getLang('Tanggal'),
			'USER'			=> $base->getLang('User'),
			'NAME'			=> $base->getLang('Name'),
			'DESCRIPTION'	=> $base->getLang('Keterangan'),
			'LIST'			=> $base->getLang('Daftar Group'),
			'List_Item_Pemeriksaan'	=> $base->getLang('Daftar Pemeriksaan'),
			'Nama_Item'		=> $base->getLang('Item Name'),
			'Harga'			=> $base->getLang('Harga'),
			'Kode_Item'		=> $base->getLang('Item Code'),
			'Nama_Item'		=> $base->getLang('Item Name'),
			'Harga_Satuan'	=> $base->getLang('Price'),
			'submit'		=> $base->getLang('Simpan'),
			'INSERT'		=> $base->getLang('Insert'), 
			'Pilihan_Item'	=> $base->getLang('Pilih Item'),
			'vmode' 			=> $mode,
			'lgdid'			=> $lgdid,
            'did'           => $did_val,
			'vdept'			=> $deptname,
			'DEPARTMENT'	=> $base->getLang('Department'),
			'SID'           => MYSID
		));
		
	 	$this->tpl = $tpl;
	}/*}}}*/

	function sub_lab_group_popup($base)/*{{{*/
    {
  		$tpl = $base->_get_tpl('select_mst_lab_item.html');
		$tpl->defineDynamicBlock(array('row'));
		$keyw = strtoupper($this->get_var('keyw',''));
		$did=$this->get_var('did');
		$lname=$this->get_var('lname');

		$periode_id = $base->dbGetOne("SELECT periode_id FROM periode_tarif WHERE is_active IS TRUE ORDER BY periode_start DESC LIMIT 1");
		
		$sql = "SELECT 
                    a.lpname,c.tarif,a.lpid , 
                    (select d.fgname 
                     from  firm_group d 
                     where 
                        d.fgid = c.fgid) as fgname 
                FROM 
                    laboratory_param a,
                    laboratory_tarif c 
                WHERE 
                    c.hcid= '0' AND c.fgid=1
										AND c.periode_id = {$periode_id}
                    and  a.lpid = c.lpid   
                    and a.lpname ILIKE '%%{$keyw}%%' 
                order by a.lpname";
		$p = new TeraNavbar($base);
		
		//$base -> db -> debug = true;
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		//$base -> db -> debug = false;
		$l= "";
		$links = $p->getlinks("all","on");
		
		if(!$rs->EOF)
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
		{
		  $tpl->assign('row','');
		}
		while (!$rs->EOF)
		{
			
			if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
			{
				$kode="'{$rs->fields['lpname']}', {$rs->fields['tarif']},{$rs->fields['ltpid']}'";
				$script="<script language=\"JavaScript\">";
				$script.="window.opener.list_cbsatuan(".$kode.");";
				$script.="window.close();";
				$script.="</script>";
				die($script);
			}
		
			$tpl->AssignDynamic('row', array(
				'LPID'		=> $rs->fields['lpid'],
				'VITEM' 	=> $rs->fields['lpname'],
				'VHARGA'	=> $rs->fields['tarif'],
				'VKODES'	=> "'{$rs->fields['lpname']}', {$rs->fields['tarif']},{$rs->fields['lpid']}",
				'VGROUP'	=> $rs->fields['fgname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
				'did'		=> $did,
				'lname'		=> $lname,
				'SID'		=> MYSID
				));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_add_lab_group($base)/*{{{*/
  	{
	
		$loginid 	= $_SESSION['userdata']->pid;
		$date 		= date("d-m-Y  H:i:s");
		$mode		= $_SESSION['header_lab_group']['mode'];
		$lgdid 		= $_SESSION['header_lab_group']['lgdid'];
		
		//$item  = '';
		if (is_array($_SESSION['input_group_lab']))
    	{
					
			foreach($_SESSION['input_group_lab'] as $k=>$v)
			{
				$item .=  ';' . $v['ltpid'];
			}
			
			$rec["name"]		=  $this->get_var('lname');
			$rec["description"]	=  $this->get_var('ldesc');
			$rec["ltpid"]		=  $item;
			$rec["create_id"]	=  $loginid ;
			$rec["create_date"]	=  $date = date("d-m-Y  H:i:s");
			$rec["update_id"]	=  $loginid ;
			$rec["update_date"]	=  $date = date("d-m-Y  H:i:s");
			$rec["did"]			=  $this->get_var('did');
			
			if($mode == 'edit')
			{
				$sql = "SELECT * FROM lab_group_deases WHERE lgdid = $lgdid ";
				$rs  = $base->dbquery($sql);
				//$base->db->debug = true; 
				$sql = $base->db->GetUpdateSQL($rs,$rec);
				$base->db->beginTrans();	
				$ok  = $base->dbquery($sql);
				//$base->db->debug = false;
			}
			else
			{
				$sql = "SELECT * FROM lab_group_deases WHERE 1=2";
				$rs  = $base->dbquery($sql);
				//$base->db->debug = true; 
				$sql = $base->db->GetInsertSQL($rs,$rec);
				$base->db->beginTrans();	
				$ok  = $base->dbquery($sql);
				//$base->db->debug = false;
			}
			
			if ($ok)
			{
				$base->db->commitTrans();
				$_SESSION['input_group_lab'] = '';
				unset($_SESSION['input_group_lab']);
				die("<script language>alert('".$base->getLang("Sudah Diproses")."');window.location.replace('?mod=laboratory_group_deases&{MYSID}');</script>");
				//return $this->sub_view_flow($base);
			}
			else
			{
			
				$base->db->rollbackTrans();
				die("<script language>alert('".str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()))."');</script>"); 
				return $this->sub_lab_group_add($base);
			}
		}
		else
		{
		 	// $this->page_msg = $base->getLang("Tidak ada Item yang di digunakan");
		  	die("<script language>alert('".$base->getLang("Tidak ada Item yang di digunakan")."');;</script>");
		   	return $this->sub_lab_group_add($base);
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	//tambahan untuk lab parameter by umur dan by jenis kelamin
	function sub_laboratorium_nilai_referensi($base)/*{{{*/
	{
      // $base->db->debug = true;
	    $tpl = $base->_get_tpl('nreff_laboratory_list.html');
		$key=$this->get_var('key');
		$tpl->defineDynamicBlock(array('row'));
		if($key!='')
		{
			$tpl->assign('Key',$key);
			$addsql= " AND lower(b.lpname) LIKE lower('%$key%') ";
		}
		else
		{
			$tpl->assign('Key','');
			$addsql= " ";
		}
		$sql = "select a.lpid,a.lpnid,a.ref,a.jkel, 
                    format_age(a.var1) as var1,
                    format_age(a.var2) as var2,
                    a.note,b.lpname,
                    a.min, a.max , a.nref_choise
                from lab_param_nreff a ,laboratory_param b 
                where a.is_del = 'f' 
                    and a.lpid = b.lpid $addsql
                ORDER BY b.lpname";
		
		//$base->db->debug = true;
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		//$base->db->debug = false;
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		
		$a = 1;
		if($count_row > 15)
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
		{
			$tpl->assign('row','');
		}
		
		$last_lpname = "";
		
		while (!$rs->EOF)
		{
			$no = 1;
			$agevar1 = split(';',$rs->fields['var1']);
			if($agevar1[0] == 0 && $agevar1[1] == 0 && $agevar1[2] == 0)
				$textvar1 = '0 Hari ';
			else
			{
				$agevar1[0] = ($agevar1[0] == 0) ? '' : $agevar1[0].' Tahun ';
				$agevar1[1] = ($agevar1[1] == 0) ? '' : $agevar1[1].' Bulan ';
				$agevar1[2] = ($agevar1[2] == 0) ? '' : $agevar1[2].' Hari';
				
				$textvar1 =  $agevar1[0] . $agevar1[1] . $agevar1[2] ;
			}
			$agevar2 = split(';',$rs->fields['var2']);
			if($agevar2[0] == 0 && $agevar2[1] == 0 && $agevar2[2] == 0)
				$textvar2 = '0 Hari ';
			else
			{
				$agevar2[0] = ($agevar2[0] == 0) ? '' : $agevar2[0].' Tahun ';
				$agevar2[1] = ($agevar2[1] == 0) ? '' : $agevar2[1].' Bulan ';
				$agevar2[2] = ($agevar2[2] == 0) ? '' : $agevar2[2].' Hari';
				
				$textvar2 =  $agevar2[0] . $agevar2[1] . $agevar2[2] ;
			}
			
			#$deleteurl = '[<a href="?mod=laboratory_nilai_referensi_add&mode=delete&lpnid='.$rs->fields['lpnid'].'&{MYSID}" onClick="window.location.replace(this.href,\'Delete\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Delete').'</a>]';
		
			#$editurl = '[<a href="?mod=laboratory_nilai_referensi_add&mode=edit&lpnid='.$rs->fields['lpnid'].'&{MYSID}" onClick="window.location.replace(this.href,\'editgroup\',\'600\',\'600\',\'yes\');return false;">'.$base->getLang('Ubah').'</a>]';
			
			if ($rs->fields['min'] && $rs->fields['max'])
			{
					$vreff = $rs->fields['min']." - ".$rs->fields['max'];
			} 
			else if ($rs->fields['min'])
			{
					$vreff = "> ".$rs->fields['min'];
			}
			else  if ($rs->fields['max'])
			{
					$vreff = "< ".$rs->fields['max'];
			}else{
				 	$vreff = "";
			}
			
			if($rs->fields['ref']!='') $vreff .= ' ('.$base->getLang($rs->fields['ref']).')';
       
			if($rs->fields['nref_choise']=='0' || $rs->fields['nref_choise']=='5') $vreff = $base->getLang('Normal');
			if($rs->fields['nref_choise']==1) $vreff = $base->getLang('Negatif');
			if($rs->fields['nref_choise']==2) $vreff = $base->getLang('Positif');
			if($rs->fields['nref_choise']==3) $vreff = $base->getLang('Reactive');
			if($rs->fields['nref_choise']==4) $vreff = $base->getLang('Non Reactive');				      
            
			$tpl->assignDynamic('row', array(
				'VID'   		=> $a++,
				'VPARAMETER'	=> ($last_lpname == $rs->fields['lpname']) ? "" : '<strong>'.$rs->fields['lpname'].'</strong>',
				'VREFF'		=> $vreff ,
				'VAGE'		=> $textvar1.' - ' .$textvar2,
				'VJKEL'		=> ($rs->fields['jkel'] == '0' or $rs->fields['jkel'] == '' ) ? 'All':( ($rs->fields['jkel'] == 'f')? 'Female' : 'Man'),
				'UEDIT'		=> $editurl ,
				'UDEL'		=> $deleteurl ,
				'lpnid'		=> $rs->fields['lpnid'],
				'sid'		=> MYSID
			));
		
			$last_lpname = $rs->fields['lpname'];
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
            'TITLE'      	=> $base->getLang('Refference Value Laboratorium Test'),
            'Fungsi'   		=> $base->getLang('Fungsi'),
			'MYSID'			=> MYSID,
         ));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_laboratorium_nilai_referensi_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('laboratory_add_ref.html');
		$loginid = $_SESSION['userdata']->pid;
		$mode = $this ->get_var('mode','add');
		$lpnid = $this ->get_var('lpnid');
		$curdays1 = 	0;
		$curmonth1 = 0;
		$curyear1 = 0;
		$curdays2 = 0;
		$curmonth2 = 0;
		$curyear2 = 0;
		$vref	='';
		$vnote	='';
		$strdate1 ='<SELECT NAME="days1">';
		$strmonth1 ='<SELECT NAME="month1">';
		$stryear1 ='<SELECT NAME="year1">';
		$strdate2 ='<SELECT NAME="days2">';
		$strmonth2 ='<SELECT NAME="month2">';
		$stryear2 ='<SELECT NAME="year2">';
		
		if($this->get_var('back_page')==1)  // ini untuk yang salah simpan
		{
			$lpid = $this->get_var('lpid');
			$jkelid =$this->get_var('jkelid');
			
			$curdays1 =$this->get_var('days1');
			$curmonth1 =$this->get_var('month1');
			$curyear1 =$this->get_var('year1');
			$curdays2 =$this->get_var('days2');
			$curmonth2 =$this->get_var('month2');
			$curyear2 =$this->get_var('year2');
			
			$vnote =$this->get_var('note');
			$vreff = $this ->get_var('nreff');  //ini untuk yang isian hasil
			
			$min =$this->get_var('min');
			$max =$this->get_var('max');
		}
		
		$tpl->assign(array(
			'Negatif' => $base->getLang('Negatif'),
			'Positif' => $base->getLang('Positif'),
			'Reaktif' => $base->getLang('Reactive'),
		)); 
			
		if($mode == 'delete') // disable
		{
			$sql = "update lab_param_nreff set is_del = 'true' 
                    WHERE lpnid = $lpnid ";
			$base->dbquery($sql);
			return $this->sub_laboratorium_nilai_referensi($base);
		}
		else if ($mode == 'edit') 
		{
			$sql = "select a.lpid,a.lpnid,a.ref,a.jkel, nref_text,
								format_age(a.var1) as var1,format_age(a.var2) as var2,
								a.note,b.lpname, a.min, a.max, a.nref_choise,b.tipe_hasil
						from lab_param_nreff a ,laboratory_param b 
						where a.is_del = 'f' and a.lpid = b.lpid 
								and lpnid = $lpnid";
			//$base->db->debug = true;
			$rs= $base->db->Execute($sql);
		 	//$base->db->debug = false;
			
			$agevar1 = split(';',$rs->fields['var1']);
			$agevar2 = split(';',$rs->fields['var2']);
			$curdays1 = 	$agevar1[2];
			$curmonth1 = $agevar1[1];
			$curyear1 = 	$agevar1[0];
			$agevar2 = split(';',$rs->fields['var2']);
			$curdays2 = 	$agevar2[2];
			$curmonth2 = $agevar2[1];
			$curyear2 = 	$agevar2[0];
			$min = $rs->fields['min'];
			$max = $rs->fields['max'];
			
			$vreff = $rs->fields['ref'];
			$vnote = $rs->fields['note'];
			$lpid = $rs->fields['lpid'];
			$jkelid = $rs->fields['jkel'];
			$nref_choise = $rs->fields['nref_choise'];
			$nref_text = $rs->fields['nref_text'];
		 }
		
			for ($i=0;$i<31;$i++)
    	{
			  if ($i == $curdays1) $sel = 'selected';
			  else $sel = '';
			  $strdate1 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			for ($i=0;$i<13;$i++)
    	{
			  if ($i == $curmonth1) $sel = 'selected';
			  else $sel = '';
			  $strmonth1 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			for ($i=0;$i<151;$i++)
    	{
			  if ($i == $curyear1) $sel = 'selected';
			  else $sel = '';
			  $stryear1 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			for ($i=0;$i<31;$i++)
    	{
			  if ($i == $curdays2) $sel = 'selected';
			  else $sel = '';
			  $strdate2 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			for ($i=0;$i<13;$i++)
    	{
			  if ($i == $curmonth2) $sel = 'selected';
			  else $sel = '';
			  $strmonth2 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			for ($i=0;$i<151;$i++)
    	{
			  if ($i == $curyear2) $sel = 'selected';
			  else $sel = '';
			  $stryear2 .= "<option value='$i' $sel>$i</option>\r\n";
    	}
			$strdate1 .= " </SELECT>";
			$strmonth1 .= " </SELECT>";
			$stryear1 .= " </SELECT>";
			$strdate2 .= " </SELECT>";
			$strmonth2 .= " </SELECT>";
			$stryear2 .= " </SELECT>";
			
			$sqllabparam = "select a.lpname as name,a.lpid as lpid 
                        from laboratory_param a
                        order by a.lpname";
			$param = $base -> dbQuery($sqllabparam);
			$labparam = $param-> getMenu2('lpid',$lpid,true,false,0,'class="textbox"');
	
			$sqljkel = "select  'Female' as name,'f' as jkelid union select  'Male' as name,'m' as jkelid  ";
			$jkel = $base -> dbQuery($sqljkel );
			$jkelval = $jkel -> getMenu2('jkelid',$jkelid,true,false,0,'class="textbox"');
			
			$tipe_hasil = $rs->fields['tipe_hasil'];
					
			$tpl->assign(array(
				'vjkel' 		=> $jkelval,
				'ODAYS'		=> $strdate1 ,
				'OMONTH'		=> $strmonth1,
				'OYEARS'		=> $stryear1,
				'ODAYS2'		=> $strdate2 ,
				'OMONTH2'		=> $strmonth2,
				'OYEARS2'		=> $stryear2,
				'VREFF' 		=> $vreff,
				'SELRAD0' 		=> ($nref_choise=='0' && $tipe_hasil==3) ? 'checked="checked"' : '',
				'SELRAD1' 		=> ($nref_choise==1 && $tipe_hasil==3) ? 'checked="checked"' : '',
				'SELRAD2' 		=> ($nref_choise==2 && $tipe_hasil==3) ? 'checked="checked"' : '',
				'SELRAD3' 		=> ($nref_choise==3 && $tipe_hasil==4) ? 'checked="checked"' : '',
				'SELRAD4' 		=> ($nref_choise==4 && $tipe_hasil==4) ? 'checked="checked"' : '',
				'SELRAD5' 		=> ($nref_choise==5 && $tipe_hasil==4) ? 'checked="checked"' : '',
				'vnote'		=> $vnote,
				'VNREF_TEXT'		=> $nref_text,
				'MINVAL'    => $min,
				'MAXVAL'    => $max,
				'VPARAMETER'	=> $labparam ,
				'mode'		=> $mode,
				'vlpnid'		=> $lpnid ,
				'VDATE' 		=> date("d-m-Y  H:i:s"),  
				'VUSER' 		=> ucwords($base->dbGetOne("SELECT (myconcats(a.name_real,a.name_marga)) AS namaasli FROM person a  WHERE a.pid=$loginid ")),
				'id'			=> $id,
				'TGL'			=> $base->getLang('Tanggal'),
				'USER'		=> $base->getLang('User'),
				'NAME'		=> $base->getLang('Name'),
				'DESCRIPTION'	=> $base->getLang('Keterangan'),
				'Nilai Normal'=> $base->getLang('Nilai Normal'),
				'Hasil'				=> $base->getLang('Hasil'),
				'REFF VALUE'	=> $base->getLang('Reff Value'),
				'SUBMIT'		=> $base->getLang('Simpan'),
				'INSERT'		=> $base->getLang('Insert'), 
				'PARAMETER'		=> $base->getLang('Parameter Pemeriksaan'),
				'JKEL'		    => $base->getLang('Jenis Kelamin'),
				'FROM_AGE'		=> $base->getLang('Dari Umur'),
				'TO_AGE'		=> $base->getLang('Sampai Umur'),
				'MIN'           => $base->getLang('Nilai Minimum'),
				'MAX'           => $base->getLang('Nilai Maximum'),
				'SID'		=> MYSID,
			));
		
	 	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_laboratorium_nilai_referensi_add_act($base)/*{{{*/
  {
		// $base->db->debug = true;
		$loginid 	= $_SESSION['userdata']->pid;
		$date 	= date("d-m-Y  H:i:s");
		$mode 	= $this ->get_var('mode');
		$lpnid 	= $this ->get_var('lpnid');
		$min = $this ->get_var('min');
		$max = $this ->get_var('max');
		$lpid = $this->get_var('lpid');
		$jkelid =$this->get_var('jkelid');
		
		$days1 =$this->get_var('days1');
		$month1 =$this->get_var('month1');
		$year1 =$this->get_var('year1');
		$days2 =$this->get_var('days2');
		$month2 =$this->get_var('month2');
		$year2 =$this->get_var('year2');
		
		$note =$this->get_var('note');
		
		$nradreff = $this ->get_var('nradreff');  //ini untuk yang radio button
		
		$nreff = $this ->get_var('nreff');  //ini untuk yang isian hasil
		$nref_text = $this ->get_var('nnormal_txt');  //ini untuk yang isian hasil test
		
		// cek tipe_hasil
		$nama_param = $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = ".$lpid); 	
		$cek_tipe = $base->dbgetone("SELECT tipe_hasil FROM laboratory_param WHERE lpid = ".$lpid); 		
		
		$vlink = '?mod=laboratory_nilai_referensi_add&lpid='.$lpid.'&jkelid='.$jkelid.'&days1='.$days1.'&month1='.$month1.'&year1='.$year1.'&days2='.$days1.'&month2='.$month1.'&year2='.$year1.'&min='.$min.'&max='.$max.'&nreff='.$nreff.'&note='.$note.'&back_page=1&'.MYSID.'';
				
		if($cek_tipe==1)		//angka
		{
			if($nradreff=='0' || $nradreff==1 || $nradreff==2 || $nradreff==3 || $nradreff==4 || $nradreff==5) 
			{
				$okcek = false;
				$textalert = 'Untuk Tipe hasil test '.$nama_param.' = ANGKA. Tidak untuk Negatif, Positif, Reactive atau Non Reactive';
			} else {
				$okcek = true;
			}
		}
		elseif($cek_tipe==2)//text
		{
			// $okcek = false;
			// $textalert = 'Untuk Tipe hasil test '.$nama_param.' = TEXT. Tidak perlu mengisi nilai normal.';
			if($nradreff=='0' || $nradreff==1 || $nradreff==2 || $nradreff==3 || $nradreff==4 || $nradreff==5) 
			{
				$okcek = false;
				$textalert = 'Tipe hasil parameter '.$nama_param.' = TEXT. Tidak untuk pilihan Normal, Negatif, Positif, Reactive atau Non Reactive';
			} 
			elseif ($min != '' || $max != '') 
			{
				$okcek = false;
				$textalert = 'Tipe hasil parameter '.$nama_param.' = TEXT. Tidak untuk Nilai Minimum atau Maksimum';
			} 
			else 
			{
				$okcek = true;
			} 
		}
		elseif($cek_tipe==3)//negatif, positif
		{
			if($nradreff=='0' || $nradreff==1 || $nradreff==2) 
				$okcek = true;
			else
			{
				$okcek = false;
				$textalert = 'Nilai normal untuk test '.$nama_param.' hanya dapat di isi dengan Negatif atau Positif';
			}
		}
		elseif($cek_tipe==4)//reaktif, non reaktif
		{
			if($nradreff==3 || $nradreff==4 || $nradreff==5) 
				$okcek = true;
			else
			{
				$okcek = false;
				$textalert = 'Nilai normal untuk test '.$nama_param.' hanya dapat di isi dengan Reactive atau Non Reactive';
			}
		}
		
		if(($cek_tipe==3 || $cek_tipe==4 ) && ($min!='' || $max!='' || $nreff!='')) 
		{
			$okcek = false;
			
			if($cek_tipe==3)
				$tipe_hasil = 'Negatif atau Positif';
			else
				$tipe_hasil = 'Reactive atau Non Reactive';
			
			if($min!='' || $max!='')
				$textalert = 'Untuk Test '.$nama_param.' dengan tipe hasil '.$tipe_hasil.', Jangan mengisi Nilai Minimum atau Maxsimum.';
			else
				$textalert = 'Untuk Test '.$nama_param.' dengan tipe hasil '.$tipe_hasil.', Jangan mengisi Hasil.';
		}
		
		
		if($okcek==false) {
			$link_back = "?mod=laboratory_nilai_referensi_add&mode=$mode&lpnid=$lpnid&".MYSID;
			die('<script language="JavaScript">alert("'.$base->getLang($textalert).'");window.location.replace("'.$link_back.'");</script>');
		}
				
		$rec["lpid"]		=  $lpid;
		//$rec["ref"]			=  $this->get_var('ref');
		$rec["jkel"]		=  ($this->get_var('jkelid') == '0')? '' : $this->get_var('jkelid') ;
		$rec["var1"]		=  (int) ($this->get_var('days1')) + ((int) ($this->get_var('month1')) * 31) + ((int) ($this->get_var('year1')) * 365);
		$rec["var2"]		=   (int) ($this->get_var('days2')) + ((int) ($this->get_var('month2')) * 31) + ((int) ($this->get_var('year2')) * 365);;
		$rec["note"]		=   $this->get_var('note');
		
		$rec["create_id"]	=  $loginid ;
		$rec["create_time"]	=  $date = date("d-m-Y  H:i:s");
		$rec["modify_id"]	=  $loginid ;
		$rec["modify_time"]	=  $date = date("d-m-Y  H:i:s");
		$rec["min"] = $min ? $min : Null;
		$rec["max"] = $max ? $max : Null;
		$rec["nref_choise"] = ($nradreff >= '0' )? $nradreff : Null;
		$rec["ref"] = $nreff ? $nreff : Null;
		$rec["nref_text"] = $nref_text ? $nref_text : Null;		
		
		// var_dump($nradreff);
		// var_dump($nradreff >= '0' );
		// $this->myprint_r($rec);
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM lab_param_nreff WHERE lpnid = $lpnid ";
			$rs  = $base->dbquery($sql);
			//$base->db->debug = true; 
			$sql = $base->db->GetUpdateSQL($rs,$rec);
			$base->db->beginTrans();	
			$ok  = $base->dbquery($sql);
			//$base->db->debug = false;
		}
		else
		{
			$sql = "SELECT * FROM lab_param_nreff WHERE 1=2";
			$rs  = $base->dbquery($sql);
			//$base->db->debug = true; 
			$sql = $base->db->GetInsertSQL($rs,$rec);
			$base->db->beginTrans();	
			$ok  = $base->dbquery($sql);
			//$base->db->debug = false;
		}
		
		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('debug');
		}
		
		if ($ok)
		{
			$base->db->commitTrans();
			$_SESSION['input_group_lab'] = '';
			unset($_SESSION['input_group_lab']);
			die("<script language>alert('".$base->getLang("Sudah Diproses")."');window.location.replace('?mod=laboratory_nilai_referensi&{MYSID}');</script>");
			//return $this->sub_view_flow($base);
		}
		else
		{
		
			$base->db->rollbackTrans();
			die("<script language>alert('".str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()))."');</script>"); 
			return $this->sub_laboratorium_nilai_referensi_add($base);
		}
	 
		$this->tpl = $tpl;
	}/*}}}*/

	//report pasien lab per pemeriksaan (antio)
    // modified icep 23/04/12    
	function sub_laboratorium_pasien_perpemeriksaan($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid==1)$base->db->debug = true;
        $tpl=$base->_get_tpl('report_laboratory_paramater.html');

        $is_excel = $this->get_var('is_excel');
		//$tpl->defineDynamicBlock(array('row', 'xls'));
		$is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_laboratory_paramater.xls');
            $tpl = $base->_get_tpl('report_laboratory_paramater_print.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes'){
            $tpl = $base->_get_tpl('report_laboratory_paramater_print.html');
        }
		$tpl->defineDynamicBlock('row');


		$ltpid = $this->get_var('ltpid');
		$ruang = $this->get_var('ruang');
		$nama_pasien = $this->get_var('nama_pasien');
		if($this->get_var('no_rm') != '')
			{
				$no_id = substr($this->get_var('no_rm'),0,-9);
				if($no_id == '9000')
				{
					$rm_pas = substr($this->get_var('no_rm'),-9);
				}
				else
				{
					$rm_pas = $this->get_var('no_rm');
				}
			}
			
			$rm = preg_replace("/\D/","",$rm_pas);	

		$d = new dateparse;
		
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y) $y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		
		$d2=$this->get_var('d2');
		if($d2) $m2=$this->get_var('m2');
		if(!$d2) $d2=date("d");
		if($m2) $y2=$this->get_var('y2');
		if(!$m2) $m2=date("m");
		if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
		if(!$y2)  $y2=date("Y");
		if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
		
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
		$tgl_key = date('Y-m-d',$tstamp);
		$tgl_key2=date('Y-m-d',$tstamp2);
	
	
		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>\r\n";
		$tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
		$tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>\r\n";
		$tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->Assign(array(
			'AWAL'	=> $tgls,
			'AKHIR'	=> $tgls2,
		));
	
	 	$sql1 = "SELECT a.lpname,a.lpid 
                 FROM laboratory_param a
                 where a.is_test = 't'  
                 ORDER BY a.lpname";
		 $rs1  = $base->dbQuery($sql1);
		$tpl->assign('VPARAMETER', $rs1->getMenu2('ltpid',$ltpid,true,false,0,'class="textbox"'));
		
		if($ruang == '0')
		{
			$sqlruang = "";
		}
		else if($ruang == '1')
		{
			//$sqlruang = " and a.current_dept_nr in (select did from department where dept_type = '0')";
            $sqlruang = " AND a.is_inpatient IS TRUE AND a.pid <> 0 ";//icep
		}
		else if($ruang == '2')
		{
			//$sqlruang = " and a.current_dept_nr = $ruang";
            $sqlruang = " AND a.is_inpatient IS FALSE AND a.pid <> 0 ";//icpe
		}elseif($ruang == '3'){
             $sqlruang = " AND a.is_inpatient IS FALSE AND a.pid = 0 ";//icpe
		}
		//modifikasi icep 230412 di edit lagi by zuly,mengunakan 1 query saja dan ditambahkan nama pemeriksaannya
		if($ltpid != '')
		{
			$addsql = " and c.lpid = $ltpid ";
		}

		if ($nama_pasien)
			$addsql = " AND LOWER(CASE WHEN a.pid IS NULL OR a.pid=0 THEN a.nama_bebas ELSE get_name(a.pid) END) LIKE LOWER('%$nama_pasien%')";

		if ($rm != '')$addsql .= " AND a.pid = '{$rm}' ";

		

			$sql="SELECT --(format_rm(a.pid)) as mrn,get_name(a.pid) as name,
					a.referrer_notes, b.locid, c.lpid, b.hcid,
                    a.pid,(CASE WHEN a.pid IS NULL OR a.pid=0 THEN a.nama_bebas ELSE get_name(a.pid) END) AS name,
                    --(CASE WHEN a.doctor_id IS NULL OR a.doctor_id=0 THEN a.referrer_name ELSE get_doctor_name(a.doctor_id) END) AS doctor, 
                    get_doctor_name(b.tester_id) as doctor,
                    date(a.reg_date) as reg_date,
                    date(a.discharge_date) as discharge_date,b.is_valid,
                    get_department_name(a.current_dept_nr) as department,d.lpname
										,e.lpgrname, COALESCE(y.fgname,'UMUM') as tipe_bayar
                  FROM  regpatient a
									LEFT JOIN insurance_firm x ON (a.ifirm_id = x.ifirm_id)
									LEFT JOIN firm_group y ON (x.fgid = y.fgid)
									, laboratory_order_chem b, 
                    laboratory_order_chem_detail c,laboratory_param d, lab_paramgroup e
		          WHERE  date(b.order_date)>= '$tgl_key%' 
                    AND date(b.order_date)<='$tgl_key2%' 
                    and  a.regpid = b.regpid and c.locid = b.locid AND c.lpid=d.lpid AND d.lpgid = e.lpgid  AND c.lpid_parent is null $addsql  $sqlruang  ";
	
		//echo "<pre>".$sql."</pre>";
		
			foreach($this->P as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}
		$link = "&mod=laboratory_pasien_perpemeriksaan".$add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link; 
	
		$p = new TeraNavbar($base);
		if ($is_excel == 'yes' || $is_print == 'yes')
			$rs = $base->dbQuery($sql);
		else
      		$rs = $p->Execute($sql,'50','50');
			  
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		$i=@intval($this->get_var('row') * 50);
		if($rs->EOF)
		{
			$tpl->assign(array(
				'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="11">'.$base->getLang('Data Masih Kosong').'</td></tr>',
				'PREVNEXT'  => $base->getlang(''),
				));	
		}
	

		$a = 1;
		while(!$rs->EOF)
		{
			$sql_tagih = "SELECT x.locid, SUM(
			COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
			FROM laboratory_order_chem_detail x, bill_patient_row y
			WHERE y.bphid=4 and x.lodid=y.bill_id and x.locid= ".$rs->fields['locid']."
			GROUP BY x.locid";
			$rs2 = $base->dbQuery($sql_tagih);
			$sql_tarif = "SELECT sum(aa.cost_dr) as amount from laboratory_tarif aa
			WHERE aa.lpid = ".$rs->fields['lpid']." and aa.hcid = ".$rs->fields['hcid']." ";
			$rs3 = $base->dbQuery($sql_tarif);
			$tpl->assignDynamic('row',array(
				'NO'				=>$a++,
				'VMRN'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA'				=> $rs->fields['name'],
				'VDOKTER'			=> $rs->fields['doctor'],
				'VORDER'		=> $rs->fields['locid'],
				'VGROUP'		=> $rs->fields['lpgrname'],
				'VPEMERIKSAAN'		=> $rs->fields['lpname'],
				'VTIPE_BAYAR'	=> $rs->fields['tipe_bayar'],
				'VREGDATE' 			=> $rs->fields['reg_date'],
				'VDISCHARGEDATE'	=>($rs->fields['discharge_date'] =='')? 'Not Discharge Yet': $rs->fields['discharge_date'],
				 'VSTATUS'			=>($rs->fields['is_valid'] == 't')? 'Confirm':'Un Confirm',
				 'VDEPARTMENT' 		=>	$rs->fields['department'],
				 'VDIAG'				=> $rs->fields['referrer_notes'],
				 'VDR'				=> number_format($rs3->fields['amount']),
				 'VTAGIH'			=> number_format($rs2->fields['amount'])
				));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
	       
           
        $sql_ruang = "(SELECT 'ALL' as name, '0' as id)
                      UNION ALL
                      (SELECT 'Inpatient' as name, '1' as id)
                      UNION ALL 
                      (SELECT 'Outpatient' as name, '2' as id)
                      UNION ALL 
                      (SELECT 'OTC' as name, '3' as id)
                      ";
        $rs_ruang = $base->dbquery($sql_ruang);   
        
		
		$tpl->assign(array(
			'PERIODE'=>$base->getlang('Periode'),
			'Tampil'=>$base->getlang('Tampil'),
			's/d'=>$base->getlang('s/d'),
			'Canggih'=>$base->getlang('Canggih'),
			'RUANG'		=> $base->getlang('Ruang'),
			'CARI_RM'		=> $base->getlang('No RM'),
			'Tes'			=> $base->getlang('Tes'),
            'CBRUANG' => $rs_ruang->getMenu2('ruang',$ruang,false,false,0,'class="textbox"'),
			'vruang'	=>$ruang,
			'SAVE_TO_EXCEL' => '',
			'Tutup'	=> $base->getlang('Tutup'),
			'TITLE'  => $base->getLang('Laporan Pasien per Pemeriksaan'),
			'VNAMAS'  => $nama_pasien,
			'VCARI_RM'		=> $this->get_var('no_rm'),
			'XLS'  		=> $base->getLang('XLS'),
			));
			$this->tpl=$tpl;
		}/*}}}*/
		
	//report pasien lab paket (antio)
	function sub_laboratorium_paket($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('report_laboratory_paket.html');
		$tpl->defineDynamicBlock('row');
		$ltpid = $this->get_var('ltpid');
		$did = $this->get_var('did');
		$d = new dateparse;
		
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y) $y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		
		$d2=$this->get_var('d2');
		if($d2) $m2=$this->get_var('m2');
		if(!$d2) $d2=date("d");
		if($m2) $y2=$this->get_var('y2');
		if(!$m2) $m2=date("m");
		if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
		if(!$y2)  $y2=date("Y");
		if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
		
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
		$tgl_key = date('Y-m-d',$tstamp);
		$tgl_key2=date('Y-m-d',$tstamp2);
	
	
		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
		$tpl->Assign(array(
			'AWAL'	=> $tgls,
			'AKHIR'	=> $tgls2,
		));
	
	 	$sqld = "SELECT name_formal, a.did 
                 FROM department a  
                 where a.did in (select distinct(did) 
                                 from lab_group_deases 
                                 where did is not null)";
		 $rs1  = $base->dbQuery($sqld);
		$tpl->assign('VDEPARTMENT', $rs1->getMenu2('did',$did,true,false,0,'class="textbox"'));
		
	  
	  	//$base->db->debug= true;
		if($did != '')
		{
			$sql="select distinct(b.locid),format_rm(a.pid) as mrn, 
                    get_name(a.pid) as name, get_doctor_name(a.doctor_id) as doctor,
                    get_name(b.create_id) as request_user, 
                    a.referrer_diagnosis as diagnosa,  
                    d.name as group_name,date(a.reg_date) as reg_date , 
                    date(b.order_date) as order_date,b.is_valid,a.referrer_notes 
                  from regpatient a, laboratory_order_chem b, 
                    laboratory_order_chem_detail c, lab_group_deases d 
                  where a.regpid = b.regpid
		            and b.locid = c.locid  and c.group_deases = text(d.lgdid) 
                    AND  date(b.order_date)>= '$tgl_key%' 
                    AND date(b.order_date)<='$tgl_key2%' 
                    and d.did = $did";
		}
		else
		{
			$sql="select distinct(b.locid),format_rm(a.pid) as mrn, 
                    get_name(a.pid) as name, 
                    get_doctor_name(a.doctor_id) as doctor,  
                    get_name(b.create_id) as request_user, 
                    a.referrer_diagnosis as diagnosa,  
                    d.name as group_name,date(a.reg_date) as reg_date , 
                    date(b.order_date) as order_date,b.is_valid,
                    a.referrer_notes 
                  from regpatient a, laboratory_order_chem b,
                    laboratory_order_chem_detail c, 
                    lab_group_deases d 
                  where a.regpid = b.regpid
		            and b.locid = c.locid  and c.group_deases = text(d.lgdid) 
                    AND  date(b.order_date)>= '$tgl_key%' 
                    AND date(b.order_date)<='$tgl_key2%' ";
		}
		foreach($this->P as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}
		$link = "&mod=laboratory_paket".$add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link; 
	
		$p = new TeraNavbar($base);
			  
		$rs = $p->Execute($sql,'50','50');
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		$i=@intval($this->get_var('row') * 50);
		if($rs->EOF)
		{
			$tpl->assign(array(
				'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>',
				'PREVNEXT'  => $base->getlang(''),
				));	
		}
		
		$a = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'NO'				=>$a++,
				'VMRN'				=> $rs->fields['mrn'],
				'VNAMA'				=> $rs->fields['name'],
				'VDOKTER'			=> $rs->fields['doctor'],
				'VREGDATE' 			=> $rs->fields['reg_date'],
				'VORDERDATE'		=> $rs->fields['order_date'],
				'VSTATUS'			=>($rs->fields['is_valid'] == 't')? 'Confirm':'Un Confirm',
				'VPAKET' 			=>	$rs->fields['group_name'],
				'VORDER_USER' 		=>	$rs->fields['request_user'],
				'VDIAGNOSIS'		=> $rs->fields['referrer_notes'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
	 
		
		$tpl->assign(array(
			'PERIODE'=>$base->getlang('Periode'),
			'Tampil'=>$base->getlang('Tampil'),
			's/d'=>$base->getlang('s/d'),
			 'DEPARTMENT'		=> $base->getlang('Department'),
			'Tes'			=> $base->getlang('Tes'),
		 	'SAVE_TO_EXCEL' => '',
			'Tutup'	=> $base->getlang('Tutup'),
			
			));
			$this->tpl=$tpl;
	}/*}}}*/
	
	
	//mod radiologi_report, cmd=daily_report
	function sub_daily_report($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		$mod = $this->get_var('mod');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratory_lap_harian.xls');
			$tpl = $base->_get_tpl('laboraory_list_order_daily.html');
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('PARAM','');
			$tpl->assign('STYLE.CSS'	, $css);
		}else{
			$this->sub_param_report($base);
			$tpl = $base->_get_tpl('laboraory_list_order_daily.html');
			$tpl->assign('PARAM',$this->tpl,'template');
		}
		$tpl->defineDynamicBlock('row');
		
		$link_excel = '?mod=laboratory_no_header&cmd=daily_report&dolist=yes&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&lpgid='.$this->get_var('lpgid').'&bhn='.$this->get_var('bhn');
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Excel').'" class="buttons" onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
		$tpl->assign(array(
		'SAVE_TO_EXCEL'	=> $save_to_excel,
		));
		
		$tpl->Assign(array(
		'mod'				=> $mod,
		'TITLE_LIST_ORDER'  => $base->getLang('List Order'),
		'KOSONG'            => '',
		'NO_ORDER' 			=> $base->getLang('No. Order'),
		'TGL_ORDER' 		=> $base->getLang('Tgl.Order'),
		'NO_RM' 			=> $base->getLang('No. RM'),
		'NM_PASIEN' 		=> $base->getLang('Nama Pasien'),
		'JNS_PASIEN' 		=> $base->getLang('Jenis Kedatangan'),
		'JNS_PE'			=> $base->getLang('Jenis Pemeriksaan'),
		'RGN'				=> $base->getLang('Ruang'),
		'DRP'				=> $base->getLang('Dokter Pemeriksa'),
		'LIST_ORDER_LAB_HARIAN'=> $base->getLang('List Order Laboratorium Harian'),
		'LIHAT'				=> $base->getLang('Lihat'),
		'KATEGORI'			=> $base->getLang('KATEGORI'),
		'Dokter_Pengirim'	=> $base->getLang('Dokter Pengirim'),
		'Perioda_Tanggal'	=> $base->getLang('Perioda Tanggal'),
		'Kategori'			=> $base->getLang('Kategori'),
		'Pemeriksaan'		=> $base->getLang('Pemeriksaan'),
		'Lihat'				=>$base->getLang('lihat'),
		'Dengan Bahan Kontras'	=> $base->getLang('Dengan Bahan Kontras'),
		'Tanpa Bahan Kontras'	=> $base->getLang('Tanpa Bahan Kontras'),
		));
			
	    $d  = $this->get_var('d',date('d'));
  		$m  = $this->get_var('m',date('m'));
    	$y  = $this->get_var('y',date('Y'));
	    $d2 = $this->get_var('d2',date('d'));
  		$m2 = $this->get_var('m2',date('m'));
    	$y2 = $this->get_var('y2',date('Y'));
		$lpgid = $this->get_var('lpgid');

		$sql = "SELECT 	a.*
						,CASE WHEN c.pid<>0 THEN 
						COALESCE(c.name_real, '')||' '||COALESCE(c.name_marga, '') 
						ELSE b.nama_bebas END as nama,
						c.pid, d.lpname
						,f.lpgrname
						,(CASE WHEN b.referrer_internal_dr<>0 AND b.referrer_internal_dr IS NOT NULL THEN
							   (SELECT get_doctor_name(b.referrer_internal_dr))
						 WHEN b.referrer_name IS NOT NULL THEN
							  b.referrer_name
						 ELSE
							  '--'
						 END
						 ) AS dokter_pengirim 
				FROM 	laboratory_order_chem a, regpatient b, person c, laboratory_param d,
						laboratory_order_chem_detail e, lab_paramgroup f
				WHERE 	a.regpid=b.regpid AND b.pid=c.pid AND date(a.order_date)>=date('$y-$m-$d') AND date(a.order_date)<=date('$y2-$m2-$d2')
						AND a.locid=e.locid AND e.lpid=d.lpid AND d.lpgid=f.lpgid AND a.is_valid='t'";
		$sql .= ($lpgid!='') ? " AND d.lpgid=".$lpgid : '';
		$sql .=	" ORDER BY a.locid DESC";
		//echo '<pre>'.$sql.'</pre>';
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		if ($is_excel == 1) 
		{
			$rs = $base->dbQuery($sql);
			$tpl->assign('PREVNEXT','');
		}else{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
	
			if($count_row > $base->kcfg['maxnum'])
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
				}else{
				$tpl->assign('PREVNEXT','');
			}
		}

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}

		$dp = new dateparse;
		$bgcol[0] = "#F1F1F1";
		$bgcol[1] = "#FFFFFF";
		$i = 1;
		$no = 1;
		$locid='';
		while (!$rs->EOF)
		{
			$i++;
			$col = $i%2;
			if($locid!=$rs->fields['locid'])
			{
				$inap = $base->dbGetOne("SELECT b.name_short FROM regpatient a,department b WHERE a.current_dept_nr=b.did AND a.regpid={$rs->fields['regpid']}");
				$dok = ($rs->fields['tester_id']!='')?'Dr '.$base->dbGetOne("SELECT name_real||' '||name_marga as nama FROM person WHERE pid={$rs->fields['tester_id']}"):'';

				$tpl->assignDynamic('row', array(
				'VNO'		   => $no,
				'VNO_ORDER'    => $this->get_admit_key($rs->fields['locid']),
				'VTGL_ORDER'   => $dp->dbtstamp2stringlong($rs->fields['order_date']),
				'VNO_RM'       => $this->get_medical_record_id($rs->fields['pid']),
				'VNM_PASIEN'   => $rs->fields['nama'],
				'VGROUP'	   => $rs->fields['lpgrname'],
				'VRGN'		   => $inap,
				'VDRP'		   => $dok,
				'PRT'          => '-'.$rs->fields['lpname'],
				'VPRJK'		   => $rs->fields['dokter_pengirim'],
				'BGCOLOR'      => $bgcol[$col],
				));
				$no++;
			}else{
				$tpl->assignDynamic('row', array(
				'VNO'		   => '',
				'VNO_ORDER'    => '',
				'VTGL_ORDER'   => '',
				'VNO_RM'       => '',
				'VNM_PASIEN'   => '',
				'VGROUP'		=> '',
				'VRGN'		 	=> '',
				'VDRP'			=> '',
				'PRT'          => '-'.$rs->fields['lpname'],
				'BGCOLOR'      => $bgcol[$col],
				));
			}
			
			$locid=$rs->fields['locid'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_param_report($base)/*{{{*/
	{
		$mod = $this->get_var('mod');
		$tpl = $base->_get_tpl('lab_rep_daily.html');
		$dp= new dateparse;
		$d = $this->get_var('d',date('d'));
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		$d2 = $this->get_var('d2',date('d'));
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		
		// group laboratory
		$lpgid = $this->get_var('lpgid');
		$sql = "SELECT lpgrname,lpgid FROM lab_paramgroup";
		$rsg  = $base->dbquery($sql);
		$cb_rgrid = $rsg->getmenu2('lpgid',$lpgid,true,false,0,'class="textbox"');
		
		$tpl->Assign(array(
		'DAYS'   => $dp->get_combo_option_date($d),
		'MONTHS' => $dp->get_combo_option_month_long($m),
		'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
		'DAYS2'   => $dp->get_combo_option_date($d2),
		'MONTHS2' => $dp->get_combo_option_month_long($m2),
		'YEARS2'  => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
		'BHN'	  => $this->get_var('bhn',0),
		'VGROUP'	=> $cb_rgrid,
		));

		$this->tpl = $tpl;
}/*}}}*/

	function sub_param_setting($base)
        {
        // $base->db->debug = true;
                        $regpid=$this->get_var('regpid');
                        $sql = "SELECT COUNT(lpid)
                                        FROM laboratory_param
                                        WHERE is_test='t'";
                        $count_data = intval($base->dbGetOne($sql));
                        $maxrow     = round(@intval($count_data)/5);
                        $ifirm_id   = $this->get_var('ifirm_id');
                        $tpl       = $base->_get_tpl('laboratory_form_setting.html');
                        $tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
                        $vno = 1;
                        $vrow_no = 0;
                        $vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');

                        $sql = "select a.lgdid,a.name,b.name_formal,a.urutan
                                        from lab_group_deases a, department b
                                        where a.did is  not null and a.is_delete = 'f' and a.did = b.did order by a.urutan";
            //echo "<pre>$sql</pre>";
                        $rs  = $base->db->Execute($sql);

                        //echo "$sql";
                        $count_data = $rs->RecordCount();
                        $max_row    = round((@intval($count_data)) / 5 );

                        if($rs->EOF)
                        {
                                $tpl->assign(array(
                                'row_1g' => '',
                                'row_2g' => '',
                                'row_3g' => '',
                                'row_4g' => '',
                                'row_5g' => ''
                                ));
                        }
                        else
                        {
                                while(!$rs->EOF)
                                {
                                        /*if($max_row < $vno)
                                        {
                                                $vno = 1;
                                                $vrow_no++;
                                        }*/
                                        if($deptid != $rs->fields['did'] )
                                        {
                                                $deptid = $rs->fields['did'];
                                                $dept   = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'
                                                </strong></td></tr>';
                                        }
                                        else
                                        {
                                                if( $vno == 1    && $vrow_no > -1 )
                                                {
                                                        $dept = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'
                                                        </strong></td></tr>';
                                                }
                                                else
                                                {
                                                        $dept = '';
                                                }
                                        }
                                        $v_lpid = explode(';',$rs->fields['ltpid']);
                                        $val_lp=COUNT(explode(';',$rs->fields['ltpid']));
                                        $par="";
                                        $i=1;
                                        while($i<=$val_lp)
                                        {
                                                if($v_lpid[$i] !='')
                                                {
                                                        $nil=$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$v_lpid[$i]}");
                                                        $par[$i]=$nil;
                                                        $par_v=";".$par[$i-1].";".$par[$i];
                                                }
                                                $i++;
                                        }
                                        $tpl->assign('LP_PARAM',$par_v);
                                        $val_vrow[$vrow_no] = 1;
                                        $tpl->assignDynamic($vrow[$vrow_no], array(
                                        'DEPT'                  => $dept,
                                        'GROUP_TEXT'    => strtoupper($rs->fields['name']),
                                        'LGDID'                 => $rs->fields['lgdid'],
                                        'URUTAN_GD'             => $rs->fields['urutan'],
                                        'GI'                    => $vno
                                        ));
                                        $tpl->parseConcatDynamic($vrow[$vrow_no]);
                                        $vno++;
                                        $rs->moveNext();
                                }
                                //yg rownya ga ada kosongkan aja
                                for($i=0;$i<5;$i++){
                                        if(empty($val_vrow[$i])){
                                                //print_r($val_vrow[$i]."<br>".$i);
                                                $rownya = $i+1;
                                                $tpl->assign(array(
                                                "row_".$rownya."g" => '',
                                                ));
                                        }
                                }
                        }

                        $tplx =& $tpl->defineDynamicBlock('row');
                        $tply =& $tplx->defineDynamicBlock('rew');
                        $tplz =& $tply->defineDynamicBlock('riw');


                        $sql = "SELECT lpgid,lpgrname,no_urut
                                        FROM lab_paramgroup
                                        WHERE lpgid IN (SELECT DISTINCT lpgid
                                                                        FROM laboratory_param
                                                                        WHERE is_test='t')
                                        ORDER BY no_urut";
                        $rs = $base->dbquery($sql);
                        if ($rs->EOF)
                        {
                          $tpl->Assign('row','');
                          $this->tpl = $tpl;
                          return;
                        }

                          $cek_riw2 = true;

                        $i = 1;$curline=0;
                        $maxelement = 0;
                                //echo $maxrow."yahya";
                        $gpu =1;
                        $gp = 1;
                        while (!$rs->EOF)
                        {
                          //reset smallest block
                          $tplz->emptyParsedPage();

                          $tply->assign(array(
                                        'GROUP'         => $rs->fields['lpgrname'],
                                        'LPGID'         => $rs->fields['lpgid'],
                                        'URUTAN_GP'     => $rs->fields['no_urut'],
                                        'GPU'           => $gpu,
                                        ));

                                $sql = "SELECT
                                                                b.* FROM laboratory_param b
                                                WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test='t'
                                                ORDER BY b.urutan";

                          $rs2 = $base->dbquery($sql);
                          if ($rs2->EOF)
                          {
                                //echo "$sql <br>";
                                $cek_riw2 = false;
                                $tply->assignDynamic('riw',array(
                                           'PARAM'    => '',
                                           'LPID'     => '',
                                           'URUTAN_P'     => '',
                                ));
                                //$tply->assign('riw',"");
                          }
                          while (!$rs2->EOF)
                          {
                                                //echo $col."yahoo";
                                if ($curline > $maxrow)
                                {
                                        $curline = 0;

                                        $tplx->parseConcatDynamic('rew');
                                        $tpl->parseConcatDynamic('row');
                                        $tply->emptyParsedPage();
                                        $tplz->emptyParsedPage();
                                        //---resetting ...
                                        $tply->assign(array(
                                        'GROUP'         => $rs->fields['lpgrname'],
                                        'LPGID'         => $rs->fields['lpgid'],
                                        'URUTAN_GP'     => $rs->fields['no_urut'],
                                        'GPU'           => $gpu,
                                        ));
                                        $i++;

                                }

                                                //echo $rs2->fields['lpname']. $curline ."<br>";
                                $tply->assignDynamic('riw',array(
                                           'PARAM'    => $rs2->fields['lpname'],
                                           'LPID'     => $rs2->fields['lpid'],
                                           'URUTAN_P'     => $rs2->fields['urutan'],
                                           'GP'           => $gp,
                                ));

                                $tply->parseConcatDynamic('riw');
                                $cek_riw2 = true;
                                $curline++;
                                $rs2->moveNext();

                                $maxelement++;
                                $gp++;
                                }

                          $tplx->parseConcatDynamic('rew');

                          $rs->moveNext();
                          if($rs->EOF)
                                $tpl->parseConcatDynamic('row');
                          //$curline++;
                          $gpu++;
                        }
                        $tpl->assign(array(
                                'GDU_V'          => $vno,
                                'GPU_V'          => $gpu,
                                'GP_V'           => $gp,
                                'NUMTD'          => $i,
                                'MAXELEMENT' => $maxelement,
                                'SID'            => MYSID,
                        ));

                        $this->tpl = $tpl;
        }
	
	function sub_param_setting_old($base)
	{
        //$base->db->debug = true;
			$regpid=$this->get_var('regpid');
			$sql = "SELECT COUNT(lpid)
					FROM laboratory_param
					WHERE is_test='t'";
			$count_data = intval($base->dbGetOne($sql));
			$maxrow     = round(@intval($count_data)/5);
			$ifirm_id   = $this->get_var('ifirm_id');
			$tpl       = $base->_get_tpl('laboratory_form_setting.html');
			$tpl->defineDynamicBlock(array('row_1g','row_2g','row_3g','row_4g','row_5g'));
			$vno = 1;
			$vrow_no = 0;
			$vrow = array('row_1g','row_2g','row_3g','row_4g','row_5g');
	
			$sql = "select a.lgdid,a.name,b.name_formal,a.urutan
					from lab_group_deases a, department b  
					where a.did is  not null and a.is_delete = 'f' and a.did = b.did order by a.urutan";
            //echo "<pre>$sql</pre>";
			$rs  = $base->db->Execute($sql);
			
			//echo "$sql";
			$count_data = $rs->RecordCount();
			$max_row    = round((@intval($count_data)) / 5 );
				
			if($rs->EOF)
			{
				$tpl->assign(array(
				'row_1g' => '',
				'row_2g' => '',
				'row_3g' => '',
				'row_4g' => '',
				'row_5g' => ''
				));
			}
			else
			{
				while(!$rs->EOF)
				{     
					/*if($max_row < $vno)
					{
						$vno = 1;
						$vrow_no++;
					}*/
					if($deptid != $rs->fields['did'] )
					{
						$deptid = $rs->fields['did'];
						$dept   = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'].'
						</strong></td></tr>';
					}
					else
					{
						if( $vno == 1    && $vrow_no > -1 )
						{
							$dept = '<tr><td class="subhead"><strong>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'
							</strong></td></tr>';
						}
						else
						{
							$dept = '';
						}
					}
					$v_lpid = explode(';',$rs->fields['ltpid']);
					$val_lp=COUNT(explode(';',$rs->fields['ltpid']));
					$par="";
					$i=1;
					while($i<=$val_lp)
					{
						if($v_lpid[$i] !='')
						{
							$nil=$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid={$v_lpid[$i]}");
							$par[$i]=$nil;
							$par_v=";".$par[$i-1].";".$par[$i];
						}
						$i++;
					}
					$tpl->assign('LP_PARAM',$par_v);
					$val_vrow[$vrow_no] = 1;
					$tpl->assignDynamic($vrow[$vrow_no], array(
					'DEPT'			=> $dept,
					'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
					'LGDID'			=> $rs->fields['lgdid'],
					'URUTAN_GD'		=> $rs->fields['urutan'],
					'GI'			=> $vno
					));
					$tpl->parseConcatDynamic($vrow[$vrow_no]);
					$vno++;
					$rs->moveNext();
				}
				//yg rownya ga ada kosongkan aja
				for($i=0;$i<5;$i++){
					if(empty($val_vrow[$i])){
						//print_r($val_vrow[$i]."<br>".$i);
						$rownya = $i+1;
						$tpl->assign(array(
						"row_".$rownya."g" => '',
						));
					}
				}
			}

			$tplx =& $tpl->defineDynamicBlock('row');
			$tply =& $tplx->defineDynamicBlock('rew');
			$tplz =& $tply->defineDynamicBlock('riw');
					
			$sql = "SELECT lpgid,lpgrname,no_urut 
					FROM lab_paramgroup 
					WHERE lpgid IN (SELECT DISTINCT lpgid 
									FROM laboratory_param
									WHERE is_test='t')
					ORDER BY no_urut";
			$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			  $this->tpl = $tpl;
			  return;
			}

			  $cek_riw2 = true;

			$i = 1;$curline=0;
			$maxelement = 0;
				//echo $maxrow."yahya";
			$gpu =1;
			$gp = 1;
			while (!$rs->EOF)
			{
			  //reset smallest block
			  $tplz->emptyParsedPage();
			  
			  $tply->assign(array(
					'GROUP' 	=> $rs->fields['lpgrname'],
					'LPGID'		=> $rs->fields['lpgid'],
					'URUTAN_GP'	=> $rs->fields['no_urut'],
					'GPU'		=> $gpu,
					));
			  
				$sql = "SELECT
								b.* FROM laboratory_param b 
						WHERE b.lpgid='{$rs->fields['lpgid']}' and b.is_test='t'
						ORDER BY b.urutan";
														
			  $rs2 = $base->dbquery($sql);
			  if ($rs2->EOF)
			  {
				//echo "$sql <br>";
				$cek_riw2 = false;
				$tply->assignDynamic('riw',array(
					   'PARAM'    => '',
					   'LPID'     => '',
					   'URUTAN_P'	  => '',
				));
				//$tply->assign('riw',"");
			  }
					
			  while (!$rs2->EOF)
			  {
						//echo $col."yahoo";	
				if ($curline > $maxrow)
				{
					$curline = 0;
				   
					$tplx->parseConcatDynamic('rew');
					$tpl->parseConcatDynamic('row');
					$tply->emptyParsedPage();
					$tplz->emptyParsedPage();
					//---resetting ...
					$tply->assign(array(
					'GROUP' 	=> $rs->fields['lpgrname'],
					'LPGID'		=> $rs->fields['lpgid'],
					'URUTAN_GP'	=> $rs->fields['no_urut'],
					'GPU'		=> $gpu,
					));
					$i++;
							
				}
						
						//echo $rs2->fields['lpname']. $curline ."<br>";
				$tply->assignDynamic('riw',array(
					   'PARAM'    => $rs2->fields['lpname'],
					   'LPID'     => $rs2->fields['lpid'],
					   'URUTAN_P'	  => $rs2->fields['urutan'],
					   'GP'		  => $gp,
				));
				
				$tply->parseConcatDynamic('riw');
				$cek_riw2 = true;
				$curline++;
				$rs2->moveNext();
				
				$maxelement++;
				$gp++;
				}
					
			  $tplx->parseConcatDynamic('rew');
			  
			  $rs->moveNext();
			  if($rs->EOF)
				$tpl->parseConcatDynamic('row');
			  //$curline++;
			  $gpu++;
			}
			$tpl->assign(array(
				'GDU_V'		 => $vno,
				'GPU_V'		 => $gpu,
				'GP_V'		 => $gp,
				'NUMTD'		 => $i,
				'MAXELEMENT' => $maxelement,
				'SID'		 => MYSID,
			));

			$this->tpl = $tpl;
	}

	function sub_act_param_setting($base)
        {
                #$base->db->debug=true;

                $gd_urut = $this->get_var('gdurut');
                $gp_urut = $this->get_var('gurut');
                $p_urut  = $this->get_var('purut');

        if(!empty($gd_urut))
                foreach ($gd_urut as $id=>$values)
                {
                        //echo "id =".$id." nilai = ".$values."<br \>";
                        //"UPDATE SET WHERE lgdid = {$id}";
                        if($values !='')
                        {
                                $sqlu[]="Update lab_group_deases SET urutan={$values} WHERE lgdid={$id}";
                        }
                        else
                        {
                                $sqlu[]="Update lab_group_deases SET urutan=null WHERE lgdid={$id}";
                        }
                }

        if(!empty($gp_urut))
                foreach ($gp_urut as $id2=>$values2)
                {
                        //echo "id =".$id2." nilai = ".$values2."<br \>";
                        //"UPDATE SET WHERE lpgid = {$id2}";
                        if($values2 !='')
                        {
                                $sqlu[]="Update lab_paramgroup SET no_urut={$values2} WHERE lpgid={$id2}";
                        }
                        else
                        {
                                $sqlu[]="Update lab_paramgroup SET no_urut=null WHERE lpgid={$id2}";
                        }
                }


        if(!empty($p_urut))
                foreach ($p_urut as $id3=>$values3)
                {
                        //echo "id =".$id3." nilai = ".$values3."<br \>";
                        //"UPDATE SET WHERE lpid = {$id3}";
                        if($values3 !='')
                        {
                                $sqlu[]="Update laboratory_param SET urutan={$values3} WHERE lpid={$id3}";
                        }
                        else
                        {
                                $sqlu[]="Update laboratory_param SET urutan=null WHERE lpid={$id3}";
                        }
                }

                $base->db->beginTrans();
        if(!empty($sqlu))
                foreach($sqlu as $k => $v)
                {
                        //echo $v."<br\>";
                        $ok = $base->dbQuery($v);
                        if(!$ok)
                        {
                                break;
                        }
                }

                if($base->db->debug == true)
                {
                        $base->db->rollBackTrans();
                        die('D.E.B.U.G.');
                }

                if(!$ok)
                {
                        $base->db->rollBackTrans();
                        die("error : ".$v);
                }
                else
                {
                        $base->db->commitTrans();
                }

                $base->kcfg['soft_error'] = false;

                die("<script language=\"javascript\">window.location.replace('?mod=laboratory&cmd=param_setting&".MYSID."');</script>");
        }
	
	function sub_act_param_setting_old($base)
	{
		#$base->db->debug=true;
		
		$gd_urut = $this->get_var('gdurut');
		$gp_urut = $this->get_var('gurut');
		$p_urut  = $this->get_var('purut');
		
        if(!empty($gd_urut))
		foreach ($gd_urut as $id=>$values)
		{
			//echo "id =".$id." nilai = ".$values."<br \>";
			//"UPDATE SET WHERE lgdid = {$id}";
			if($values !='')
			{
				$sqlu[]="Update lab_group_deases SET urutan={$values} WHERE lgdid={$id}";
			}
			else
			{
				$sqlu[]="Update lab_group_deases SET urutan=null WHERE lgdid={$id}";
			}
		}
		
        if(!empty($gp_urut))
		foreach ($gp_urut as $id2=>$values2)
		{
			//echo "id =".$id2." nilai = ".$values2."<br \>";
			//"UPDATE SET WHERE lpgid = {$id2}";
			if($values2 !='')
			{
				$sqlu[]="Update lab_paramgroup SET no_urut={$values2} WHERE lpgid={$id2}";
			}
			else
			{
				$sqlu[]="Update lab_paramgroup SET no_urut=null WHERE lpgid={$id2}";
			}
		}
		
        if(!empty($p_urut))
		foreach ($p_urut as $id3=>$values3)
		{
			//echo "id =".$id3." nilai = ".$values3."<br \>";
			//"UPDATE SET WHERE lpid = {$id3}";
			if($values3 !='')
			{
				$sqlu[]="Update laboratory_param SET urutan={$values3} WHERE lpid={$id3}";
			}
			else
			{
				$sqlu[]="Update laboratory_param SET urutan=null WHERE lpid={$id3}";
			}
		}
		
		$base->db->beginTrans();
        if(!empty($sqlu))
		foreach($sqlu as $k => $v)
		{
			//echo $v."<br\>";
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				break;
			}
		}
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('D.E.B.U.G.');
		}
		
		if(!$ok)
		{
			$base->db->rollBackTrans();
			die("error : ".$v);
		}
		else
		{
			$base->db->commitTrans();
		}
					
		$base->kcfg['soft_error'] = false;
		
		die("<script language=\"javascript\">window.location.replace('?mod=laboratory&cmd=param_setting&".MYSID."');</script>");
	}
	
	function sub_kirim_sysmex_secara_paksa($base)
	{
		$locid = $this->get_var('locid');
		$sysmex_mode =$base->dbGetOne("SELECT data FROM configs_rs WHERE confname='sysmex_mode'");
		if($sysmex_mode == 't')
		{
			$msg = $this->_write_sysmax_file($base, $locid, 'NW');
		}
		die('<script language="javascript">alert(\''.$msg.'\');</script>');
	}
	
	
	function sub_searchLabParam($base) /*{{{*/
    {
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			/*
			// untuk tindakan inhealth hanya muncul pada penjamin dengan grup inhealth
			$ifirm_id = $this->get_var('ifirm_id');
			if (!empty($ifirm_id)) {
				$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id = {$ifirm_id}");
				if ($fgid == 3) $addsql = " AND LOWER(a.lpname) LIKE '%inhealth%'";
				else $addsql = " AND LOWER(a.lpname) NOT LIKE '%inhealth%'";
			}
			*/

			$q   = $this->get_var('q');
    		$sql = "SELECT a.lpid,(b.lpgrname ||'-'|| a.lpname) as lpname  
					FROM laboratory_param a,lab_paramgroup b 
					WHERE a.lpgid=b.lpgid AND is_active='t' AND is_test='t' AND lower(a.lpname) LIKE lower('%$q%') {$addsql}";
            $rs  = $base->dbQuery($sql);
    		while(!$rs->EOF)
    		{    
				echo ($rs->fields['lpname'].'|'.$rs->fields['lpid']."\n");				
    			$rs->moveNext();
    		}
            
            die();
    		
     }/*}}}*/
	 
	 function sub_getItem($base)/*{{{*/
        {
            $lpid = $this->get_var('lpid');
			
            $sql ="SELECT a.lpid,a.lpname,
							(SELECT b.tarif 
							 FROM laboratory_tarif b 
							 WHERE a.lpid=b.lpid AND b.hcid=0 AND b.fgid=1 AND
							 		b.periode_start <= now() AND b.is_active = 't' AND b.tarif > 0
							 ORDER BY b.periode_start DESC 
							 LIMIT 1) as tarif 
					FROM laboratory_param a 
					WHERE a.is_test='t' AND a.is_active='t' AND a.lpid={$lpid}";
					
           /* $sql ="SELECT a.lpid,a.lpname,b.tarif 
					FROM laboratory_param a 
					LEFT JOIN laboratory_tarif b ON (a.lpid=b.lpid AND b.hcid=0 AND b.fgid=1) 
					WHERE a.is_test='t' AND a.is_active='t' AND a.lpid={$lpid}";
					*/
            $rs  = $base->dbQuery($sql);
            
            $dtJSON = array();
            if($rs->EOF)
            {
                $dtJSON[] = array('status'=>'0');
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
                
            die(json_encode($dtJSON));
        }/*}}}*/

	function sub_laboratory_rujukan_param ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('laboratory_rujukan_param.html');

		$tpl->defineDynamicBlock('row');
		$key = $this->get_var('key');
		$is_rujuk = $this->get_var('is_rujuk');

		if($key != ''){
			$addSQL = " AND (LOWER(kode_supp) = LOWER('".$key."') OR LOWER(nama_supp) LIKE LOWER('%".$key."%'))";
		}

		$sql = "SELECT * FROM mst_supplier WHERE is_lab IS TRUE {$addSQL} ORDER BY nama_supp";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->Assign('row', '<tr><td colspan="4" align="center">Tidak Ada Data</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'	=> $no++,
				'VKODE'	=> $rs->fields['kode_supp'],
				'VNAMA'	=> $rs->fields['nama_supp'],
				'VADDR'	=> $rs->fields['alamat_supp'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->Assign(array(
			'TITLE'		=> $base->getLang('List Laboratory Rujukan'),
			'VKEY'		=> $key,
			'VIS_RUJUK'	=> $is_rujuk,
			'SID'		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

    function sub_send_result_to_patient($base){
        // if($this->S['userdata']->pid == 1) $base->db->debug = true;
        $regpid = $_POST['regpid'];
        $locid  = $_POST['locid'];
        $user   = $this->S['userdata']->pid;
        $base->db->beginTrans();
        $q = "UPDATE laboratory_order_chem SET is_sent_to_patient = TRUE,sent_to_patient_user =$user,sent_to_patient_time = 'now()'  WHERE regpid = $regpid AND locid=$locid";
        $ok = $base->dbQUery($q);

        if(!$ok){
                $base->db->rollBackTrans();
                die(json_encode(array('success'=>false, 'msg'=>'Gagal Melakukan Perubahan Status')));
        }
        if ( $base->db->debug )
      {
        $base->db->rollBackTrans();
        die(json_encode(array('success'=>false, 'msg'=>'DEBUG')));
      }
      $base->db->commitTrans();
      die(json_encode(array('success'=>true, 'msg'=>'Proses Perubahan Status Kirim Ke Pasien Berhasil')));
    }

		function sub_dashboard_tatlab ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('dashboard_tatlab.html');
			$d = new dateparse;
			$tpl->defineDynamicBlock(array('row'));

			$sql = "SELECT a.locid, (CASE WHEN MIN(c.specimen_dt) IS NOT NULL THEN TO_CHAR(TO_TIMESTAMP(MIN(c.specimen_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') ELSE NULL END) AS sampel_diterima,
					NULL AS estimasi_selesai,
					(CASE WHEN MAX(c.authorize_dt) IS NOT NULL THEN TO_CHAR(TO_TIMESTAMP(MAX(c.authorize_dt), 'YYYYMMDDHH24MISS'), 'HH24:MI') ELSE NULL END) AS realisasi_hasil_selesai, 
					(SUM((CASE
						WHEN c.authorize_dt IS NOT NULL THEN 3
						WHEN c.validate_on IS NOT NULL THEN 2
						WHEN c.specimen_dt IS NOT NULL THEN 1
					END) / 3.00 * 100.00) / COUNT(c.id))::numeric(14,0) AS progress, b.id
				FROM laboratory_order_chem a
				LEFT JOIN laboratory_bridging_order_chem b ON a.locid::text = b.ono
				LEFT JOIN laboratory_bridging_order_chem_detail c ON b.ono = c.ono
				WHERE date(a.order_date) = date(now())
				GROUP BY a.locid, b.id
				ORDER BY a.locid DESC";

			$rs = $base->db->Execute($sql);

			$mst_bar = array(
				'0-30' => 'early-bar',
				'31-50' => 'pending-bar',
				'51-70' => 'half-bar',
				'71-100' => 'done-bar',
			);
			while (!$rs->EOF) {
				$bar_class = null;
				foreach ($mst_bar as $range => $mst_class) {
					$range = explode('-', $range);
					if ($rs->fields['progress'] >= $range[0] && $rs->fields['progress'] <= $range[1]) {
						$bar_class = $mst_class;
						break;
					}
				}

				$tpl->assignDynamic('row', array(
					'locid' => $rs->fields['locid'],
					'single_antrian' => null,
					'sampel_diterima' => $rs->fields['sampel_diterima'] ?: 'None',
					'estimasi_selesai' => $rs->fields['estimasi_selesai'] ?: 'None',
					'bar_class' => $bar_class,
					'progress' => $rs->fields['progress'] ?: 'None',
					'realisasi_hasil_selesai' => $rs->fields['realisasi_hasil_selesai'] ?: 'None',
					'keterangan' => $rs->fields['progress'] == 100 ? 'Done' : 'On Progress',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$tpl->assign(array(
				'nama_plasma' => 'Laboratorium Patologi Klinik',
				'ipnodejs' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'"),
				'VRTEXT' => 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Aliquid eos saepe voluptatibus. Repudiandae laboriosam quod veritatis, alias tempore rerum ipsum hic, ut corrupti asperiores fugiat ipsam. Laboriosam ab blanditiis debitis.',
				'VNOW' => $d->dayname[date('w')].', '.date('d').' '.$d->monthnamelong[date('n')].' '.date('Y'),
			));

			$this->tpl = $tpl;
		} /*}}}*/

}
?>
