<?php
/**
 * File Name : /classes/modules/person/patient/jaminan/jaminan.inc.php
 * @author Ary Andriansyah
 * @author Firman Wandayandi <firman@php.net>
 * Last updated: 2004/11/29 09:49:39
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class jaminan extends patient
{
	var $tpl = "";
	var $modname = "Patient";

	function sub_jaminan($base)/*{{{*/
	{
		$d= new dateparse;
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');
		
		$tpl = $base->_get_tpl('jaminan_form.html');
		$tpl->assign(array(
				'JUDUL'				=> $base->getLang('DATA PEMBUAT PERNYATAAN'),
        'NAMA'	      => $base->getLang('Nama'),
				'JOB'		      => $base->getLang('Pekerjaan'),
				'HUB' 	      => $base->getLang('Hubungan'),
        'ADDR_KTP'    => $base->getLang('Alamat (KTP)'),
        'ADDR'        => $base->getLang('Alamat Tempat Tinggal '),
				'BAYAR'       => $base->getLang('Pembayaran ')
        ));
		

		$tpl->assign(array(
				'REGPID'			=>$regpid,
				'PID'					=>$pid,
				'SID'					=> MYSID
        ));
		$this->tpl =& $tpl ;
	}/*}}}*/
	
	function sub_jaminanx($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('jaminan_formx.html');
		$d= new dateparse;
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');
		
		$sql = "SELECT * FROM rm_2 WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		//echo $rs->fields['jenis_kelamin'];
		if($rs->fields['jenis_kelamin']=='m') $check_m = "CHECKED";
		if($rs->fields['jenis_kelamin']=='f') $check_f = "CHECKED";
		
		if($rs->fields['tunai_kredit']==1) $check_1 = "CHECKED";
		if($rs->fields['tunai_kredit']==2) $check_2 = "CHECKED";
		
		$tgl_um = explode("-",$rs->fields['tanggal_um']);
		
		if($rs->fields['hubungan']==1) $checkhub_1 = "CHECKED";
		if($rs->fields['hubungan']==2) $checkhub_2 = "CHECKED";
		if($rs->fields['hubungan']==3) $checkhub_3 = "CHECKED";
		if($rs->fields['hubungan']==4) $checkhub_4 = "CHECKED";
		if($rs->fields['hubungan']==5) $checkhub_5 = "CHECKED";
		if($rs->fields['hubungan']==6) $checkhub_6 = "CHECKED";
		if($rs->fields['hubungan']==7) $checkhub_7 = "CHECKED";
		if($rs->fields['hubungan']==8) $checkhub_8 = "CHECKED";
		
		$tpl->assign(array(
				'OPT_DATE'  	=> $d->get_combo_option_date($tgl_um[2]),
				'OPT_MONTH'  	=> $d->get_combo_option_month($tgl_um[1]),
				'THN_UM'		=> $tgl_um[0],
				'REGPID'		=> $regpid,
				'PID'			=> $pid,
				'SID'			=> MYSID,
				
				'NAMA_PENJAMIN'		=> $rs->fields['nama_penjamin'],
				'UMUR_PENJAMIN'		=> $rs->fields['umur_penjamin'],
				'CHECK_M'			=> $check_m,
				'CHECK_F'			=> $check_f,
				'BEKERJA'			=> $rs->fields['bekerja'],
				'ALAMAT_PENJAMIN'	=> $rs->fields['alamat_penjamin'],
				'NO_TELP'			=> $rs->fields['no_telp'],
				'NO_KTP'			=> $rs->fields['no_ktp'],
				'RENCANA_UM'		=> $rs->fields['rencana_um'],
				'CHECK_1'			=> $check_1,
				'CHECK_2'			=> $check_2,
				'MENAMBAH_UM'		=> $rs->fields['menambah_um'],
				'CHECKHUB_1'		=> $checkhub_1,
				'CHECKHUB_2'		=> $checkhub_2,
				'CHECKHUB_3'		=> $checkhub_3,
				'CHECKHUB_4'		=> $checkhub_4,
				'CHECKHUB_5'		=> $checkhub_5,
				'CHECKHUB_6'		=> $checkhub_6,
				'CHECKHUB_7'		=> $checkhub_7,
				'CHECKHUB_8'		=> $checkhub_8,
				'CATATAN'			=> $rs->fields['catatan'],
				
			'Tunai'		=> $base->getLang('Tunai'),
			'DATA PEMBUATAN PERNYATAAN'	=>  $base->getLang('DATA PEMBUATAN PERNYATAAN'),
			'Nama'		=>  $base->getLang('Nama'),
			'Umur'		=>  $base->getLang('Umur'),
			'Kelamin'	=>  $base->getLang('Jenis Kelamin'),
			'Bekerja di'=>  $base->getLang('Bekerja di'),
			'Alamat'	=>  $base->getLang('Alamat'),
			'No.Telp/HP'	=>  $base->getLang('No Telp / HP'),
			'Bukti diri'=>  $base->getLang('Bukti diri'),
			'KTP'		=>  $base->getLang('KTP'),
			'Rencana uang muka'		=>  $base->getLang('Rencana uang muka'),
			'Sanggup membayar/menambah uang muka sebesar'	=>  $base->getLang('Sanggup membayar/menambah uang muka sebesar'),
			'Pada tanggal'			=>  $base->getLang('Pada tanggal'),
			'Hubungan'	=>  $base->getLang('Hubungan'),
			'Catatan Penting'		=>  $base->getLang('Catatan Penting'),
			'Diri Sendiri'	=>  $base->getLang('Diri Sendiri'),
			'Anak'		=>  $base->getLang('Anak'),
			'Istri'		=>  $base->getLang('Istri'),
			'Suami'		=>  $base->getLang('Suami'),
			'Ayah'		=>  $base->getLang('Ayah'),
			'Ibu'		=>  $base->getLang('Ibu'),
			'Keluarga'	=>  $base->getLang('Keluarga'),
			'Teman'		=>  $base->getLang('Teman'),
			'tahun'		=>  $base->getLang('tahun'),
			'Laki-laki'	=>  $base->getLang('Laki-laki'),
			'Perempuan'	=>  $base->getLang('Perempuan'),
			'Kartu Kredit'	=>  $base->getLang('Kartu Kredit'),
			'Simpan'	=>  $base->getLang('Simpan'),
			'Tutup'		=>  $base->getLang('Tutup'),
        ));
		$this->tpl =& $tpl ;
	}/*}}}*/
	
	function sub_jaminan_surat($base)/*{{{*/
	{
		$d= new dateparse;
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');

		$sql="select (class_name||'/'||room_prefix||' '||room_nr||'/'||bed_prefix||' '||bed_nr) as ruang,(name_real||' '||name_marga) as nama from vregpatient where pid=".$pid;
		$rs = $base->dbquery($sql);
		$pid_c= $this->get_medical_record_id($pid);

		
		$tpl = $base->_get_tpl('jaminan_surat.html');
		$this->info_rs($base, $tpl);
		
		$tpl->assign(array(
				'DATE'					=> date('d-m-Y',time()),
				'VBYR'					=> $this->get_var('byr'),
       			'VNAMA'					=> $this->get_var('nama'),
				'VJOB'		      => $this->get_var('job'),
				'VHUB' 					=> $this->get_var('hub'),
        		'VADDR_KTP'			=> $this->get_var('addr_k'),
        		'VADDR'					=> $this->get_var('addr'),
				'VNMP'					=> $rs->fields['nama'],
				'VKLS'					=> $rs->fields['ruang'],
				'VNMPE'					=> $_SESSION['userdata']->real_name,
				'VREGPID'       => $pid_c,
				'REGPID'				=> $regpid,
				'PID'						=> $pid,
				'SID'						=> MYSID
        ));

		$this->tpl =& $tpl ;
	 }/*}}}*/
	 
	 
	 function sub_jaminan_suratx($base)/*{{{*/
	{
		
		$d= new dateparse;
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');
		$dayx  = $this->get_var('bdate');
		$monthx  = $this->get_var('bmonth');
		$yearx = $this->get_var('byear');
		$tanggalx = $yearx.'-'.$monthx.'-'.$dayx;
		
		
		#$base->db->debug = true;
		
		$record['regpid'] 			= $regpid;
		$record['nama_penjamin'] 	= $this->P['nama'];
		$record['umur_penjamin'] 	= $this->P['umur'];
		$record['jenis_kelamin'] 	= $this->P['jnskel'];
		$record['bekerja'] 			= $this->P['bekerja'];
		$record['alamat_penjamin'] 	= $this->P['alamat'];
		$record['no_telp'] 			= $this->P['telp'];
		$record['no_ktp'] 			= $this->P['ktp'];
		$record['rencana_um'] 		= $this->P['remuk'];
		$record['tunai_kredit'] 	= $this->P['byr'];
		$record['menambah_um'] 		= $this->P['sangmuka'];
		$record['tanggal_um'] 		= $tanggalx;
		$record['hubungan'] 		= $this->P['hub'];
		$record['catatan'] 			= $this->P['catatan'];
		$record['create_id'] 		= $_SESSION['userdata']->pid;
		$record['modify_id'] 		= $_SESSION['userdata']->pid;
		
		$sql = "SELECT 't' FROM rm_2 WHERE regpid=".$regpid;
		$exist = $base->dbGetOne($sql);
		
		if($exist=='t')
		{
			$sql = "SELECT * FROM rm_2 WHERE regpid=".$regpid;
			$rs  = $base->dbQuery($sql);
			$sqliu = $base->db->getUpdateSql($rs, $record);
		}
		else
		{
			$sql = "SELECT * FROM rm_2 WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqliu = $base->db->getInsertSql($rs, $record);
		}
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqliu);
		if(!$ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		
		$wdays = array($base->getLang("Minggu"),$base->getLang("Senin"),$base->getLang("Selasa"),$base->getLang("Rabu"),$base->getLang("Kamis"),$base->getLang("Jumat"),$base->getLang("Sabtu"));
		$day = date("w",mktime(0,0,0,$monthx,$dayx,$yearx));
		$hari = $wdays[$day];
		
		$sql="SELECT
			  class_name AS kelas, addr_str AS alamat,(room_prefix||' '||room_nr) AS ruang,
			  (name_real||' '||name_marga) AS nama 
              FROM vregpatient WHERE pid=".$pid;
		$rs = $base->dbquery($sql);
		$sqlj = "SELECT sex,(ph_code||'-'||ph_nr) AS telepon, AGE(date_birth) AS umur,nat_id_nr FROM person WHERE pid =".$pid;
		$rs2  = $base->dbquery($sqlj);
		if ($rs2->fields['sex']=='f')
		{
		$jenis_k = $base->getLang('Perempuan');
		}
		else
		{
		$jenis_k = $base->getLang('Laki-laki');
		}
		$umur = $rs2->fields['umur'];
		$umur1=str_replace('year','thn.',str_replace('mon','bln',str_replace('mons','bln.',str_replace('day','hr.',str_replace('years','thn.',str_replace('17:00','',str_replace('days','hr.',$umur)))))));
		$pid_c= $this->get_medical_record_id($pid);
		/*ada 2 template jaminan_suratx*/
		$tpl = $base->_get_tpl('jaminan_suratxx.html');
		$smuka=$this->get_var('sangmuka');
		$rmuka=$this->get_var('remuk');
		
		$arr_hub = array('',$base->getLang('diri sendiri'),$base->getLang('anak'),$base->getLang('istri'),$base->getLang('suami'),$base->getLang('ayah'),$base->getLang('ibu'),$base->getLang('keluarga'),$base->getLang('teman'));
		$arr_byr = array('',$base->getLang('Tunai'),$base->getLang('Kredit'));
		
        $this->info_rs($base, $tpl);
	$tpl->assign(array(
				'DATE'		     => date('d-m-Y',time()),
				'VJAM'		     => date('H:i:s',time()),
        		'VNAMA'			 => $this->get_var('nama'),
				'VUMUR'		     => $this->get_var('umur'),
				'VHUB' 			 => $arr_hub[$this->get_var('hub')],
        		'VALAMAT'		 => $this->get_var('alamat'),
        		'VTELP'			 => $this->get_var('telp'),
				'VKTP'			 => $this->get_var('ktp'),
				'JNS_KELAMIN'    => ($this->get_var('jnskel')=='m')?$base->getLang('Laki-laki'):$base->getLang('Perempuan'),
				'VRENMUKA'       => $this->format_money($base,$rmuka) ,
				'VUMURP'		 => $umur1,
				'VNAMAP'		 => $rs->fields['nama'],
				'VALAMATP'		 => $rs->fields['alamat'],
				'JNS_KELAMINP'   => $jenis_k,
				'VTELPP'		 => $rs2->fields['telepon'],
				'VKTPP'			 => $rs2->fields['nat_id_nr'],
				'VRM'            => $this->get_medical_record_id($pid),
				'VKELAS'		 => $rs->fields['kelas'],
				'VRUANG'		 => $rs->fields['ruang'],
				'VSANGMUKA'		 => $this->format_money($base,$smuka),
				'VBEKERJA'		=> $this->get_var('bekerja'),
				'VCATATAN'		=> $this->get_var('catatan'),
				'VTGLP'			 => $d->dbtstamp2string($tanggalx),
				'VHARIP'		 => $hari,
				'VNMPE'			 => $_SESSION['userdata']->real_name,
				'VREGPID'        => $pid_c,
				'JAM'			 => '',
				'VBYR'			 => $arr_byr[$this->get_var('byr')],
				'REGPID'		 => $regpid,
				'PID'			 => $pid,
				'SID'			 => MYSID,
				
				'RUMAH SAKIT IBU DAN ANAK'	=> $base->getLang('RUMAH SAKIT IBU DAN ANAK'),
				'Saya yang bertanda tangan dibawah ini'	=> $base->getLang('Saya yang bertanda tangan dibawah ini'),
				'Nama'	=> $base->getLang('Nama'),
				'PERSETUJUAN RAWAT'	=> $base->getLang('PERSETUJUAN RAWAT'),
				'Rawat Inap'	=> $base->getLang('Rawat Inap'),
				'Kelamin'		=> $base->getLang('Jenis Kelamin'),
				'Umur'			=> $base->getLang('Umur'),
				'Bekerja di'	=> $base->getLang('Bekerja di'),
				'Alamat'		=> $base->getLang('Alamat'),
				'No.Telp/HP'	=> $base->getLang('No.Telp/HP'),
				'Bukti diri'	=> $base->getLang('Bukti diri'),
				'KTP'			=> $base->getLang('KTP'),
				'Dengan ini menyatakan dengan sesungguhnya'	=> $base->getLang('Dengan ini menyatakan dengan sesungguhnya'),
				'Terhadap'		=> $base->getLang('Terhadap'),
				'telah memberikan'	=> $base->getLang('telah memberikan'),
				'PERSETUJUAN'	=> $base->getLang('PERSETUJUAN'),
				'saya dengan'	=> $base->getLang('saya dengan'),
				'Dirawat di kelas'	=> $base->getLang('Dirawat di kelas'),
				'No.Rekam Medik'	=> $base->getLang('No.Rekam Medik'),
				'Rencana uang muka'	=> $base->getLang('Rencana uang muka'),
				'Sanggup membaya /menambah uang muka sebesar'	=> $base->getLang('Sanggup membaya /menambah uang muka sebesar'),
				'Pada tanggal'	=> $base->getLang('Pada tanggal'),
				'Ruang'			=> $base->getLang('Ruang'),
				'hari'			=> $base->getLang('hari'),
				'jam'			=> $base->getLang('jam'),
				'Untuk di rawat Inap /ODC di'          => $base->getLang('Untuk di rawat Inap / ODC di'),
                'serta sanggup untuk'	               => $base->getLang('serta sanggup untuk'),
				'Mematuhi semua ketentuan Tata Tertib' => $base->getLang('Mematuhi semua ketentuan Tata Tertib'),
                'yang berlaku'	                       => $base->getLang('yang berlaku'),
				'Menerima semua pemeriksaan/tindakan/pengobatan/perawatan'	=> $base->getLang('Menerima semua pemeriksaan/tindakan/pengobatan/perawatan'),
				'Untuk Mendukung diagnosa atau'	=> $base->getLang('Untuk mendukung diagnosa atau'),
				'kesembuhan yang diderita'	=> $base->getLang('kesembuhan yang diderita'),
				'dalam hal biaya perawatan'	=> $base->getLang('dalam hal biaya perawatan'),
				'dibayar oleh pihak penanggung'	=> $base->getLang('dibayar oleh pihak penanggung'),
				'Menyetujui Informasi medik atas'	=> $base->getLang('Menyetujui Informasi medik atas'),
				'diri saya/pasien - diserahkan kepada pihak penanggung'	=> $base->getLang('diri saya/pasien - diserahkan kepada pihak penanggung'),
				'Telah memahami informasi dan tarif kelas perawatan yang ditempati keluarga saya'	=> $base->getLang('Telah memahami informasi dan tarif kelas perawatan yang ditempati keluarga saya'),
				'Bersedia membayar uang muka sesuai ketentuan; dan menambah uang muka apabila sisa tagihan sudah'	=> $base->getLang('Bersedia membayar uang muka sesuai ketentuan; dan menambah uang muka apabila sisa tagihan sudah'),
				'mencapai'	=> $base->getLang('mencapai'),
				'Melunasi semua biaya perawatan pada saat pulang/ setelah selesai masa perawatan'	=> $base->getLang('Melunasi semua biaya perawatan pada saat pulang / setelah selesai masa perawatan'),
				'Tarif kamar perawatan belum termasuk biaya obat-obatan, tindakan operasi, pemeriksaan laboratorium'	=> $base->getLang('Tarif kamar perawatan belum termasuk biaya obat-obatan, tindakan operasi, pemeriksaan laboratorium'),
				'pemeriksaan radiologi &amp; biaya khusus lainnya'	=> $base->getLang('pemeriksaan radiologi & biaya khusus lainnya'),
				'Bersedia menyelesaikan/membantu proses penyelesaian jaminan perawatan dalam waktu 2 X 24 jam'	=> $base->getLang('Bersedia menyelesaikan/membantu proses penyelesaian jaminan perawatan dalam waktu 2 X 24 jam'),
				'setelah pasien masuk ruang perawatan. Apabila dalam waktu tersebut tidak ada jaminan tertulis dari'	=> $base->getLang('setelah pasien masuk ruang perawatan. Apabila dalam waktu tersebut tidak ada jaminan tertulis dari'),
				'perusahaan/asuransi maka saya bersedia membayar biaya semua tagihan'	=> $base->getLang('perusahaan/asuransi maka saya bersedia membayar biaya semua tagihan'),
				'Menyetujui Rumah Sakit untuk memberikan resume medis &amp; hasil pemeriksaan atau data yang'	=> $base->getLang('Menyetujui Rumah Sakit untuk memberikan resume medis & hasil pemeriksaan atau data yang'),
				'diperlukan oleh pihak asuransi &amp; perusahaan'	=> $base->getLang('diperlukan oleh pihak asuransi & perusahaan'),
				'Demikian pernyataan persetujuan ini saya buat dengan kesadaran tanpa ada paksaan'	=> $base->getLang('Demikian pernyataan persetujuan ini saya buat dengan kesadaran tanpa ada paksaan'),
				'Penerima Pendaftaran Rawat Inap'	=> $base->getLang('Penerima Pendaftaran Rawat Inap'),
				'Coret yang tidak perlu'	=> $base->getLang('Coret yang tidak perlu'),
				'Khusus pasien Asuransi/Perusahaan Rekanan'	=> $base->getLang('Khusus pasien Asuransi/Perusahaan Rekanan'),
				'Catatan penting'	=> $base->getLang('Catatan penting'),
				'Nama jelas penanggung jawab/pasien'	=> $base->getLang('Nama jelas penanggung jawab/pasien'),
				'Tutup'	=> $base->getLang('Tutup'),
				'tahun'	=> $base->getLang('tahun'),
				''	=> '',
        ));

	
	$this->tpl =& $tpl ;
	 }/*}}}*/
	 
	 
	function  sub_charge_leaf($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('charge_leaf.html');
    $tpl ->defineDynamicBlock(array('row', 'row_total'));
    
    $regpid=$this->get_var('regpid');
    $pid=$this->get_var('pid');

    $sql="SELECT current_dept_nr,doctor_id FROM regpatient WHERE regpid='{$regpid}'";
    $rs=$base->dbquery($sql);
    
    $tpl->assign(array(
          'VRM'=>$this->get_medical_record_id($pid),
          'VREG'=>$this->get_current_regpid($base,$pid),
          'VNMP'=>$this->_get_patient_name($base,$pid),
          'VDEPT'=>$this->_get_dept_name($base,$rs->fields['current_dept_nr']),
          'VDOC'=>$this->_get_doctor_name($base,$rs->fields['doctor_id']),
		  'No.Rekam_medis'=>$base->getLang('No.Rekam medis'),
		  'No.Registrasi'=>$base->getLang('No.Registrasi'),
		  'Nama_Pasien'=>$base->getLang('Nama Pasien'),
		  'Poly/Unit Layanan'=>$base->getLang('Poly/Unit Layanan'),
		  'Dokter'=>$base->getLang('Dokter'),
		  'Keterangan'=>$base->getLang('Keterangan'),
		  'Biaya'=>$base->getLang('Biaya'),
		  'Tutup'=>$base->getLang('Tutup'),
          ));

    $sql="SELECT amount,description FROM bill_patient_row WHERE regpid='{$regpid}' ORDER BY bprid";
    $rs=$base->dbquery($sql);
    $i='1';
    $total = 0;
    if($rs->EOF)$tpl->assign('row','<tr><td colspan="3" align="center">'.$base->getLang('Tidak ada data pembayaran').'</td></tr>');
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'VNO'=>$i,
            'VKET'=>$rs->fields['description'],
            'VBIAYA'=>Modules::format_money($base, $rs->fields['amount']),
            ));

      $total += $rs->fields['amount'];
      $i++;
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
    }

    /**
     * Adding total amount.
     *
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/11/29 09:50:46
     */
    if ($total != 0) {
        $tpl->assignDynamic('row_total', array(
            'VTOTAL'      => $base->getLang('Jumlah Total'),
            'VTOTAL_VAL'    => Modules::format_money($base, $total)
        ));
        $tpl->parseConcatDynamic('row_total');
    } else {
        $tpl->assign('row_total', '');
    }

		$this->tpl  =& $tpl;
  }/*}}}*/
		
}
?>
