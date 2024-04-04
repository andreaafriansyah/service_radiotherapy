<?php
/**
 * @author MegaLoman
 * created by developer <developer@yahoo.com> 29 Aug 2015 10:32 WIB
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class Poligigi_pengkajian extends Modules
{
	var $tpl = "";
	var $modname = "Pengkajian Poli Gigi";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function poligigi_pengkajian(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Pengkajian Poli Gigi: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("igd_pengkajian: no submenu '$submenu' function");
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
	
		function sub_catatan_terintegrasi($base)/*{{{*/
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
	
	function sub_dokter_pengkajian($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl('dokter_pengkajian_gigi.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');	
		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
		$is_admin = $_SESSION['userdata']->is_admin;
        $ceisdr = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
        $is_print = $this->get_var('print');
		
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('dokter_pengkajian_gigi.html');
		else
			$tpl = $base->_get_tpl('dokter_pengkajian_gigi_print.html');
		$sql = "select * from pengkajian_pasien_gigi where regpid = '$regpid'";
		$rs = $base->dbquery($sql);
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);

		if($_SESSION['userdata']->is_perawat=='t' || $_SESSION['userdata']->pid=='1'){

			$akses_halaman = 't';

		}else{

			$akses_halaman = 'f';

		}
		$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rsd = $base->dbquery($sqld);
		$sqlp = "SELECT a.name_real,a.pid,lower(a.name_real) FROM  person a where is_nurse='true' ";	
		$rsp = $base->dbquery($sqlp);
		$cb_doc = $rsd->getMenu2('dpjp', $rs->fields['dpjp'],false,false,0,'class="textbox" '.$readonly.'');
		$cb_per = $rsp->getMenu2('perawat', $rs->fields['perawat'],false,false,0,'class="textbox" '.$readonly.'');
		if (!$rs->EOF)
		{
			$tpl->Assign(array(
				'vmode'			=>'edit',
				'LSTDOKTER' => $cb_doc,
				'LSTPERAWAT' => $cb_per,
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
				'CHK_SP_1'	=> ($rs->fields['status_pernikahan']=='m') ? 'checked':'',
				'CHK_SP_2'	=> ($rs->fields['status_pernikahan']=='b') ? 'checked':'',
				'CHK_SP_3'	=> ($rs->fields['status_pernikahan']=='c') ? 'checked':'',
				'CHK_HP_1'	=> ($rs->fields['hubungan_pasien']=='b') ? 'checked':'',
				'CHK_HP_2'	=> ($rs->fields['hubungan_pasien']=='t') ? 'checked':'',
				'CHK_TT_1'	=> ($rs->fields['tempat_tinggal']=='s') ? 'checked':'',
				'CHK_TT_2'	=> ($rs->fields['tempat_tinggal']=='k') ? 'checked':'',
				'CHK_TT_3'	=> ($rs->fields['tempat_tinggal']=='l') ? 'checked':'',
				'keterangan tinggal'	=> $rs->fields['ket_tempat_tinggal'],
				'pekerjaan'	=> $rs->fields['pekerjaan'],
				'hasil pemeriksaan'	=> $rs->fields['hasil_pemeriksaan'],
				'info tambahan'	=> $rs->fields['informasi_tambahan'],
				'diagnosa kerja'	=> $rs->fields['diagnosa_kerja'],
				'masalah medis'	=> $rs->fields['masalah_medis'],
				'intervensi awal'	=> $rs->fields['intervensi_awal'],
				'dpjp'	=> $rs->fields['dpjp'],
				'perawat'	=> $rs->fields['perawat'],
				'VIMG_NOTE'	=> $rs->fields['img_note'],
				'VIMG' => $rs->fields['img'],
				'G55' => $rs->fields['g55'],
				'G54' => $rs->fields['g54'],
				'G53' => $rs->fields['g53'],
				'G52' => $rs->fields['g52'],
				'G51' => $rs->fields['g51'],
				'G61' => $rs->fields['g61'],
				'G62' => $rs->fields['g62'],
				'G63' => $rs->fields['g63'],
				'G64' => $rs->fields['g64'],
				'G65' => $rs->fields['g65'],
				'G18' => $rs->fields['g18'],
				'G17' => $rs->fields['g17'],
				'G16' => $rs->fields['g16'],
				'G15' => $rs->fields['g15'],
				'G14' => $rs->fields['g14'],
				'G13' => $rs->fields['g13'],
				'G12' => $rs->fields['g12'],
				'G11' => $rs->fields['g11'],
				'G21' => $rs->fields['g21'],
				'G22' => $rs->fields['g22'],
				'G23' => $rs->fields['g23'],
				'G24' => $rs->fields['g24'],
				'G25' => $rs->fields['g25'],
				'G26' => $rs->fields['g26'],
				'G27' => $rs->fields['g27'],
				'G28' => $rs->fields['g28'],
				'G48' => $rs->fields['g48'],
				'G47' => $rs->fields['g47'],
				'G46' => $rs->fields['g46'],
				'G45' => $rs->fields['g45'],
				'G44' => $rs->fields['g44'],
				'G43' => $rs->fields['g43'],
				'G42' => $rs->fields['g42'],
				'G41' => $rs->fields['g41'],
				'G31' => $rs->fields['g31'],
				'G32' => $rs->fields['g32'],
				'G33' => $rs->fields['g33'],
				'G34' => $rs->fields['g34'],
				'G35' => $rs->fields['g35'],
				'G36' => $rs->fields['g36'],
				'G37' => $rs->fields['g37'],
				'G38' => $rs->fields['g38'],
				'G85' => $rs->fields['g85'],
				'G84' => $rs->fields['g84'],
				'G83' => $rs->fields['g83'],
				'G82' => $rs->fields['g82'],
				'G81' => $rs->fields['g81'],
				'G71' => $rs->fields['g71'],
				'G72' => $rs->fields['g72'],
				'G73' => $rs->fields['g73'],
				'G74' => $rs->fields['g74'],
				'G75' => $rs->fields['g75'],
				)
			);
		}
		else
		{
			$tpl->Assign(array(
				'vmode'			=> 'add',
				'LSTDOKTER' => $cb_doc,
				'LSTPERAWAT' => $cb_per,
				'CHK_INFO_1'	=> '',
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
				'info tambahan'	=> '',
				'diagnosa kerja'	=> '',
				'masalah medis'	=> '',
				'intervensi awal'	=> '',
				'dpjp'	=> '',
				'perawat'	=> '',
				'G55' => '',
				'G54' => '',
				'G53' => '',
				'G52' => '',
				'G51' => '',
				'G61' => '',
				'G62' => '',
				'G63' => '',
				'G64' => '',
				'G65' => '',
				'G18' => '',
				'G17' => '',
				'G16' => '',
				'G15' => '',
				'G14' => '',
				'G13' => '',
				'G12' => '',
				'G11' => '',
				'G21' => '',
				'G22' => '',
				'G23' => '',
				'G24' => '',
				'G25' => '',
				'G26' => '',
				'G27' => '',
				'G28' => '',
				'G48' => '',
				'G47' => '',
				'G46' => '',
				'G45' => '',
				'G44' => '',
				'G43' => '',
				'G42' => '',
				'G41' => '',
				'G31' => '',
				'G32' => '',
				'G33' => '',
				'G34' => '',
				'G35' => '',
				'G36' => '',
				'G37' => '',
				'G38' => '',
				'G85' => '',
				'G84' => '',
				'G83' => '',
				'G82' => '',
				'G81' => '',
				'G71' => '',
				'G72' => '',
				'G73' => '',
				'G74' => '',
				'G75' => '',
				)
			);
		}
		$tpl->assign(array(
			
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
			'VAKSES' => $akses_halaman,
			'Simpan'=> $base->getLang('Simpan'),
			)
		);
		 $this->tpl = $tpl;
	}
	function sub_dokter_pengkajian_act($base)/*{{{*/
	{
		$base->debug=true;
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
		$status_pernikahan=$this->get_var('status_pernikahan');
		$hubungan_pasien=$this->get_var('hubungan_keluarga');
		$tempat_tinggal=$this->get_var('tempat_tinggal');
		$ket_tempat_tinggal=$this->get_var('ket_tempattinggal');
		$pekerjaan=$this->get_var('pekerjaan');
		$hasil_pemeriksaan=$this->get_var('hasil_pemeriksaan');
		$informasi_tambahan=$this->get_var('informasi_tambahan');
		$diagnosa_kerja=$this->get_var('diagnosa_kerja');
		$masalah_medis=$this->get_var('masalah_medis');
		$intervensi_awal=$this->get_var('intervensi_awal');
		$dpjp=$this->get_var('dpjp');
		$perawat=$this->get_var('perawat');
		$img_note=$this->get_var('img_note');
		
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
		$data['status_pernikahan']=$status_pernikahan;
		$data['hubungan_pasien']=$hubungan_pasien;
		$data['tempat_tinggal']=$tempat_tinggal;
		$data['ket_tempat_tinggal']=$ket_tempat_tinggal;
		$data['pekerjaan']=$pekerjaan;
		$data['hasil_pemeriksaan']=$hasil_pemeriksaan;
		$data['informasi_tambahan']=$informasi_tambahan;
		$data['diagnosa_kerja']=$diagnosa_kerja;
		$data['masalah_medis']=$masalah_medis;
		$data['intervensi_awal']=$intervensi_awal;
		$data['dpjp']=$dpjp;
		$data['perawat']=$perawat;
		$data['g55'] = $this->get_var('g55');
		$data['g54'] = $this->get_var('g54');
		$data['g53'] = $this->get_var('g53');
		$data['g52'] = $this->get_var('g52');
		$data['g51'] = $this->get_var('g51');
		$data['g61'] = $this->get_var('g61');
		$data['g62'] = $this->get_var('g62');
		$data['g63'] = $this->get_var('g63');
		$data['g64'] = $this->get_var('g64');
		$data['g65'] = $this->get_var('g65');
		$data['g18'] = $this->get_var('g18');
		$data['g17'] = $this->get_var('g17');
		$data['g16'] = $this->get_var('g16');
		$data['g15'] = $this->get_var('g15');
		$data['g14'] = $this->get_var('g14');
		$data['g13'] = $this->get_var('g13');
		$data['g12'] = $this->get_var('g12');
		$data['g11'] = $this->get_var('g11');
		$data['g21'] = $this->get_var('g21');
		$data['g22'] = $this->get_var('g22');
		$data['g23'] = $this->get_var('g23');
		$data['g24'] = $this->get_var('g24');
		$data['g25'] = $this->get_var('g25');
		$data['g26'] = $this->get_var('g26');
		$data['g27'] = $this->get_var('g27');
		$data['g28'] = $this->get_var('g28');
		$data['g48'] = $this->get_var('g48');
		$data['g47'] = $this->get_var('g47');
		$data['g46'] = $this->get_var('g46');
		$data['g45'] = $this->get_var('g45');
		$data['g44'] = $this->get_var('g44');
		$data['g43'] = $this->get_var('g43');
		$data['g42'] = $this->get_var('g42');
		$data['g41'] = $this->get_var('g41');
		$data['g31'] = $this->get_var('g31');
		$data['g31'] = $this->get_var('g31');
		$data['g32'] = $this->get_var('g32');
		$data['g33'] = $this->get_var('g33');
		$data['g34'] = $this->get_var('g34');
		$data['g35'] = $this->get_var('g35');
		$data['g36'] = $this->get_var('g36');
		$data['g37'] = $this->get_var('g37');
		$data['g38'] = $this->get_var('g38');
		$data['g85'] = $this->get_var('g85');
		$data['g84'] = $this->get_var('g84');
		$data['g83'] = $this->get_var('g83');
		$data['g82'] = $this->get_var('g82');
		$data['g81'] = $this->get_var('g81');
		$data['g71'] = $this->get_var('g71');
		$data['g72'] = $this->get_var('g72');
		$data['g73'] = $this->get_var('g73');
		$data['g74'] = $this->get_var('g74');
		$data['g75'] = $this->get_var('g75');

		if ($this->get_var('url_canvas') != '') {
			$data['img'] = $url_image = $this->get_var('url_canvas');
		}
		$data['img_note'] =$img_note;

		if($mode == 'edit')
		{
			$sql = "SELECT * FROM pengkajian_pasien_gigi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM pengkajian_pasien_gigi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		
		die("<script language='javascript'>window.location.replace('?mod=poligigi_pengkajian&cmd=dokter_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}
  	function sub_poligigi_pengkajian_menu($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('poligigi_pengkajian_menu.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($cmd=='dokter_pengkajian') $current_dokter='class="current"';
		if($cmd=='perawat_pengkajian') $current_perawat='class="current"';
		if($cmd=='catatan_terintegrasi') $current_catatan='class="current"';
	    if($cmd=='pengkajian_resiko_jatuh') $current_resiko_jatuh='class="current"';
		
	    $tpl->assign('CURRENT_RESIKO_JATUH',$current_resiko_jatuh);
	    $tpl->assign('CURRENT_DOKTER',$current_dokter);
	    $tpl->assign('CURRENT_CATATAN',$current_catatan);
		$tpl->assign('CURRENT_PERAWAT',$current_perawat);
		

	    $tpl->assign(array(
	        'DOKTER'=> $base->getLang('Dokter'),
			'CATATAN'=> $base->getLang('Catatan Terintegrasi'),
			'PERAWAT'=> $base->getLang('Perawat'),
			'PENGKAJIAN RESIKO JATUH'=> $base->getLang('Pengkajian Resiko Jatuh'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/
	function sub_perawat_pengkajian($base)/*{{{*/
	{
		//$base->db->debug=true;
		//$tpl = $base->_get_tpl('perawat_pengkajian_gigi.html');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');	
		$d = new Dateparse();
		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
		$page 	= $this->get_var('page');
	    $default = $this->get_var('default');
		$is_admin = $_SESSION['userdata']->is_admin;
		$ceisdr = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);
		 $is_print = $this->get_var('print');
		
		if ($is_print != 't' )
			$tpl = $base->_get_tpl('perawat_pengkajian_gigi.html');
		else
			$tpl = $base->_get_tpl('perawat_pengkajian_gigi_print.html');
		
		if($is_admin!='t' && $ceisdr=='t')
		{
			$readonly = 'disabled';
			$doctor_id = $_SESSION['userdata']->pid;
		}
		else
		{
			$doctor_id = $this->get_var('doctor_id');
		}
		$sqld = "SELECT a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";	
		$rsd = $base->dbquery($sqld);
		$cb_doc = $rsd->getMenu2('doctor_id', $doctor_id,false,false,0,'class="textbox" '.$readonly.'');
		
		 if($this->is_orderable($base,$regpid)==false){
	    	$tpl = $base->_get_tpl('note_soap.html');
	    	$tpl->assign('TAMBAHAN',$this->error_message($base,6));
			//die('<h2><center><br><br><font color=red><b>'.$this->error_message($base,5).'</b></font><br><br></center></h2>');
	    }
		
		 $sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date, TO_CHAR(A.next_vaccination,'DD-MM-YYYY') as nextvacc
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		$sql2 = "select * from asesmen_awal_gigi where regpid = '$regpid'";
		$rs2 = $base->dbquery($sql2);
		$sqlreg="select * from regpatient where regpid ='$regpid' ";
		$rsreg=$base->dbquery($sqlreg);
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
		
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
		
			$akses_halaman = 't';

		if (!$rs2->EOF)
		{
			$tpl->Assign(array(
				'vmode'					=> 'edit',
				'LSTDOKTER' => $cb_doc,
				'CHK_SPESIALIS_1'	=> ($rs2->fields['spesialis']=='k') ? 'checked':'',
				'CHK_SPESIALIS_2'	=> ($rs2->fields['spesialis']=='p') ? 'checked':'',
				'CHK_SPESIALIS_3'	=> ($rs2->fields['spesialis']=='b') ? 'checked':'',
				'CHK_SPESIALIS_4'	=> ($rs2->fields['spesialis']=='o') ? 'checked':'',
				'CHK_SPESIALIS_5'	=> ($rs2->fields['spesialis']=='a') ? 'checked':'',
				'CHK_SPESIALIS_6'	=> ($rs2->fields['spesialis']=='l') ? 'checked':'',
				'CHK_RA_1'	=> ($rs2->fields['riwayat_alergi']=='f') ? 'checked':'',
				'CHK_RA_2'	=> ($rs2->fields['riwayat_alergi']=='t') ? 'checked':'',
				'CHK_SN_1'	=> ($rs2->fields['skrening_nyeri']=='f') ? 'checked':'',
				'CHK_SN_2'	=> ($rs2->fields['skrening_nyeri']=='t') ? 'checked':'',
				'ket_riwayat_alergi'	=> $rs2->fields['ket_riwayat_alergi'],
				'ket_skrening_nyeri'	=> $rs2->fields['ket_skrening_nyeri'],
				'spesialis lainnya'	=> $rs2->fields['spesialis_lainnya'],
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
				)
			);
		}
		else
		{
			$tpl->Assign(array(
				'vmode'			=> 'add',
				'CHK_SPESIALIS_1'	=> '',
				'CHK_SPESIALIS_2'	=> '',
				'CHK_SPESIALIS_3'	=> '',
				'CHK_SPESIALIS_4'	=> '',
				'CHK_SPESIALIS_5'	=> '',
				'CHK_SPESIALIS_6'	=> '',
				'CHK_RA_1'	=> '',
				'CHK_RA_2'	=> '',
				'CHK_SN_1'	=> '',
				'CHK_SN_2'	=> '',
				'ket_riwayat_alergi'	=> '',
				'ket_skrening_nyeri'	=> '',
				'spesialis lainnya'	=> '',
				'alergi1'=>'',
				'weight1'=>'',
				'height_21'=>'',
				'bmi1'=>'',
				'bp1'=>'',
				'pr1'=>'',
				'rr1'=>'',
				'temperature1'=>'',
				'obat_alergi1'=>'',
				'head_circumference'=>'',
				'e'			  =>'',
				'm'			  =>'',
				'v'			  =>'',
				'spo'		  =>'',
				
				'alergi'=>'',
				'weight'=>'',
				'height_2'=>'',
				'bmi'=>'',
				'bp'=>'',
				'pr'=>'',
				'rr'=>'',
				'temperature'=>'',
				'obat_alergi'=>'',
				'vnextvacc'	=>'',
				'vkeluhan_pasien'	=>'',	
				'vvacctype'	=>'',
				'vketerangan_alergi' => '',
				'vket_alergi'	=> '',
				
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
				'vfirst_date_haid'	=>	'',
				'vlast_date_haid'	=>	'',
				'vnext_vacc'		=>	'',
				'vnone_haid'		=>	'',
				'VVACC_ANAK'        =>  '',
				'VVACC_DEWASA'      =>  '',
				'Anak'              =>  $base->getLang('Anak'),
				'Dewasa'            =>  $base->getLang('Dewasa'),
				'CHK_ISANAK1'              =>  '',
				'CHK_ISANAK2'              =>  '',
				'DISP_ISANAK1'             =>  '',
				'DISP_ISANAK2'             =>  '',
				'vminum'             =>  '',
				'DATENOW'       => date('d-m-Y',time()),
				'HOUR'			=> date('H:m',time()),
				'TIMENOW'       => date('H:m',time()),
				'diagnosa_s'=>'',
				'diagnosa_o'=>'',
				'diagnosa_a'=>'',
				'diagnosa_p'=>'',
				'VAKSES' => '',
				)
			);
		}
		$tpl->assign(array(
			'TGL_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 0,10),
			'JAM_MASUK_RS'		=> substr($rsreg->fields['reg_date'], 11,5),
            'DATENOW'       => date('d-m-Y',time()),
			'HOUR'			=> date('H:m',time()),
            'TIMENOW'       => date('H:m',time()),
			'VAKSES' => $akses_halaman,
			'Simpan'=> $base->getLang('Simpan'),
			)
		);
		 $this->tpl = $tpl;
	}
	 function insert_monitoring($base,$regpid,$mmrjid)/*{{{*/
	  {
		 $base->dbquery("INSERT INTO monitoring_rawat_jalan (regpid,mmrjid,input_time,input_id,create_time,modify_time,create_id,modify_id) VALUES ('".$regpid."','".$mmrjid."','now()','".$_SESSION['userdata']->pid."','now()','now()','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."')");
	  }/*{{{*/


	function sub_perawat_pengkajian_gigi_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$spesialis=$this->get_var('spesialis');
		$ket_spesialis=$this->get_var('ket_spesialis');
		$riwayat_alergi=$this->get_var('riwayat_alergi');
		$ket_riwayat_alergi=$this->get_var('ket_riwayat_alergi');
		$skrening_nyeri=$this->get_var('skrening_nyeri');
		$ket_skrening_nyeri=$this->get_var('ket_skrening_nyeri');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		$create_time='now()';
		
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
		$e = $this->get_var('e');
		$m = $this->get_var('m');
		$v = $this->get_var('v');
		$spo = $this->get_var('spo');
        
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');

		$datenow 		= date('Y-m-d H:i:s', time());
		$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");
		
		$data=array();
		$data['regpid']=$regpid;
		$data['pid']=$pid;
		$data['create_time']=$create_time;
		$data['spesialis']=$spesialis;
		$data['spesialis_lainnya']=$spesialis_lainnya;
		$data['riwayat_alergi']=$riwayat_alergi;
		$data['ket_riwayat_alergi']=$ket_riwayat_alergi;
		$data['skrening_nyeri']=$skrening_nyeri;
		$data['ket_skrening_nyeri']=$ket_skrening_nyeri;
		
		// $data['weight']=$weight;
		// $data['height']=$height_2;
		// $data['bmi']=$bmi;
		// $data['bp']=$bp;
		// $data['pr']=$pr;
		// $data['rr']=$rr;
		// $data['minum']=$minum;
		// $data['temperatur']=$temperature;
		$data['obt_alergi']=$obat_alergi;
		// $data['alergi']=$alergi;
		$data['regpid']=$regpid;
        // $data['keluhan_pasien']=$keluhan_pasien;
		// $data['head_circumference']=$this->get_var('head_circumference');
		$data['create_id']=$_SESSION['userdata']->login_id;
		$data['first_date_haid']=$this->get_var('first_date_haid');
		$data['last_date_haid']=$this->get_var('last_date_haid');
		$data['next_vaccination']=$this->get_var('next_vacc');
        //$data['vaccination']=$this->get_var('vacctype');
		$data['ket_alergi']=$this->get_var('ket_alergi');
		$data['e'] = $e;
		$data['m'] = $m;
		$data['v'] = $v;
		$data['spo'] = $spo;
		// $data['ket_tubuh']=$this->get_var('ket_tubuh');
        //icep
        $data['vaccination']=($this->get_var('is_anak')=='t')? $this->get_var('vacc_anak'):$this->get_var('vacc_dewasa');
        $data['is_anak']=$this->get_var('is_anak',NULL);
		
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM asesmen_awal_gigi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM asesmen_awal_gigi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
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
			// $base->db->debug = true;
			$sql="SELECT * FROM general WHERE regpid= '$regpid'";
			$hasil=$base->dbquery($sql);
			
			$sq = $base->db->getUpdateSQL($hasil,$data);
            $ok = $base->dbquery($sq);
		}
		
		if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
        {

        }else{
			//$base->db->debug = true;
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
		
		die("<script language='javascript'>window.location.replace('?mod=poligigi_pengkajian&cmd=perawat_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	}


	function sub_perawat_pengkajian_gigi_soap_act($base){
		//$base->db->debug = true;
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		$genid=$this->get_var('genid',-1);
		$create_time='now()';
        
		$diagnosa_s = $this->get_var('diagnosa_s');
		$diagnosa_o = $this->get_var('diagnosa_o');
		$diagnosa_a = $this->get_var('diagnosa_a');
		$diagnosa_p = $this->get_var('diagnosa_p');

		$datenow 		= date('Y-m-d H:i:s', time());
		$doctor_id 		= $base->dbgetone("SELECT reg.doctor_id FROM regpatient reg  where reg.regpid=$regpid ");
		
		$data=array();
		$data['regpid']=$regpid;
		$data['pid']=$pid;
		$data['create_time']=$create_time;
		
		// $data['weight']=$weight;
		// $data['height']=$height_2;
		// $data['bmi']=$bmi;
		// $data['bp']=$bp;
		// $data['pr']=$pr;
		// $data['rr']=$rr;
		// $data['minum']=$minum;
		// $data['temperatur']=$temperature;
		// $data['obt_alergi']=$obat_alergi;
		// $data['alergi']=$alergi;
		// $data['regpid']=$regpid;
  		// $data['keluhan_pasien']=$keluhan_pasien;
		// $data['head_circumference']=$this->get_var('head_circumference');
		// $data['create_id']=$_SESSION['userdata']->login_id;
		// $data['first_date_haid']=$this->get_var('first_date_haid');
		// $data['last_date_haid']=$this->get_var('last_date_haid');
		// $data['next_vaccination']=$this->get_var('next_vacc');
        //$data['vaccination']=$this->get_var('vacctype');
		// $data['ket_alergi']=$this->get_var('ket_alergi');
		// $data['ket_tubuh']=$this->get_var('ket_tubuh');
        //icep
        // $data['vaccination']=($this->get_var('is_anak')=='t')? $this->get_var('vacc_anak'):$this->get_var('vacc_dewasa');
        // $data['is_anak']=$this->get_var('is_anak',NULL);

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
        	$sql_info = "SELECT * FROM general WHERE regpid = '$regpid'";
        	$rs_info = $base->dbQuery($sql_info);

        	$height = $rs_info->fields['height'];
        	$weight = $rs_info->fields['weight'];
        	$bp = $rs_info->fields['bp'];
        	$pr = $rs_info->fields['pr'];
        	$bmi = $rs_info->fields['bmi'];
        	$rr = $rs_info->fields['rr'];
        	$temperature = $rs_info->fields['temperatur'];
        	$alergi = $rs_info->fields['alergi'];
        	$obat_alergi = $rs_info->fields['obt_alergi'];
        	$first_date_haid = $rs_info->fields['first_date_haid'];
        	$last_date_haid = $rs_info->fields['last_date_haid'];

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
			$data['height'] 			= 	$height;	
			$data['weight'] 			= 	$weight;	
			$data['bp'] 			= 	$bp;
			$data['pr'] 			= 	$pr;	
			$data['bmi'] 			= 	$bmi;	
			$data['rr'] 			= 	$rr;	
			$data['temperature'] 			= 	$temperature;	
			$data['alergi'] 			= 	$alergi;	
			$data['obt_alergi'] 			= 	$obat_alergi;	
			$data['first_date_haid'] 			= 	$first_date_haid;	
			$data['last_date_haid'] 			= 	$last_date_haid;	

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
                
                $ok = $this->insert_monitoring($base,$regpid,2);
             
			}
            unset($_SESSION['soap_sess_perawat'][$regpid]);		
        }
		
		die("<script language='javascript'>window.location.replace('?mod=poligigi_pengkajian&cmd=perawat_pengkajian&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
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
			$url = '?mod=poligigi_pengkajian&cmd=catatan_terintegrasi&regpid='.$regpid.'&pid='.$pid.'&tipe=2&'.MYSID;
			$msg = '';
			echo "0;$msg;$url;";
			die;				
		
		}
		
		return true;
		die;

	}


	function sub_pengkajian_resiko_jatuh($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('poligigi_pengkajian_resiko_jatuh.html');
		#echo $_SESSION['userdata']->is_perawat; 
		$d = new Dateparse();

		$mod 	= $this->get_var('mod');
  		$cmd 	= $this->get_var('cmd');
	    $pid 	= $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page 	= $this->get_var('page');
	    $default = $this->get_var('default');
		
		$sql = "select * from resiko_jatuh_poligigi where regpid = '$regpid'";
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
				'CHK_HASIL_1'	=> ($rs->fields['hasil']=='tb') ? 'checked':'',
				'CHK_HASIL_2'	=> ($rs->fields['hasil']=='rr') ? 'checked':'',
				'CHK_HASIL_3'	=> ($rs->fields['hasil']=='rt') ? 'checked':'',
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
	function sub_resiko_jatuh_act($base)/*{{{*/
	{
		//$base->db->debug = true;
		$cara_berjalan=$this->get_var('cara_berjalan');
		$penopang=$this->get_var('penopang');
		$hasil=$this->get_var('hasil');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$mode=$this->get_var('mode');
		$create_time='now()';
		
		$data=array();
		$data['pengkajian_cara_berjalan']=$cara_berjalan;
		$data['pengkajian_penopang']=$penopang;
		$data['hasil']=$hasil;
		$data['regpid']=$regpid;
		$data['pid']=$pid;
		$data['create_time']=$create_time;
		
		
		if($mode == 'edit')
		{
			$sql = "SELECT * FROM resiko_jatuh_poligigi WHERE regpid ='$regpid'";
			//$base->debug=true;
			$rs = $base->dbQuery($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $data);
			$ok = $base->dbQuery($newsql);
			
		}
		else
		{
			$sql = "SELECT * FROM resiko_jatuh_poligigi WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $data);
			//$base->debug=false;
			$ok = $base->dbQuery($newsql);
		}
		
		die("<script language='javascript'>window.location.replace('?mod=poligigi_pengkajian&cmd=pengkajian_resiko_jatuh&regpid=".$regpid."&pid=".$pid."&tipe=1&".MYSID."');</script>");
	}
	function sub_poligigi_menu_dokter($base)/*{{{*/
  	{
  		$tpl = $base->_get_tpl('poligigi_pengkajian_menu_dokter.html');

  		$mod = $this->get_var('mod');
  		$cmd = $this->get_var('cmd');
	    $pid = $this->get_var('pid');
	    $regpid = $this->get_var('regpid');
	    $page = $this->get_var('page');
	    
	    $tpl->assign('VPID',$pid);
	    $tpl->assign('VREGPID',$regpid);
	    if($page=='soapdokter') $current_soap='class="current"';
		if($page=='pengkajianpasien') $current_pasien='class="current"';

	    $tpl->assign('CURRENT_SOAP',$current_soap);
		$tpl->assign('CURRENT_PASIEN',$current_pasien);

	    $tpl->assign(array(
	        'SOAP'=> $base->getLang('S.O.A.P Dokter'),
			'PENGKAJIAN_PASIEN'=> $base->getLang('Pengkajian Pasien'),
	        'SID'=> MYSID
	        ));

	    $this->tpl = $tpl;
  	}/*}}}*/
	
	function sub_dokter_pengkajian_soap($base)/*{{{*/
	{
		if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('poligigi_pengkajian_dokter_menu.html');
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

		/*if($_SESSION['userdata']->is_dokter=='t' || $_SESSION['userdata']->pid=='1'){

			$akses_halaman = 't';

		}else{

			$akses_halaman = 'f';

		}*/
		$akses_halaman = 't';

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
				JOIN asesmen_awal_gigi B ON(A.regpid=B.regpid) WHERE A.regpid='$regpid'";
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
            'spo'=> $spo,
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
	
	
}
?>