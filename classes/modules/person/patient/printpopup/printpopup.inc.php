<?php
/**
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @author Firman Wandayandi <firman@php.net>
 * Edited: 2004/11/30 12:08:47, Firman Wandayandi <firman@php.net>
*/

loadClass('dateparse');
class printpopup extends patient
{
	var $tpl = "";
	var $modname = "Patient";
	var $tmp_regpid = "";
/*
  function printpopup($base,$submod='')
  {
    $this->
  }
*/


	function sub_do_nothing($base)
	{
		return;
	}
	
	function sub_print_tracer($base)/*{{{*/
	{
		$d = new dateparse;
		$tpl = $base->_get_tpl('tracer.html');
		
		$regpid = $this->get_var('regpid');
		if ($regpid == '')
		{
			$regpid = $this->tmp_regpid;
		}
		$regpid = @intval($regpid);
			
  

		$sql = "SELECT 
              a.title,a.name_real,a.name_marga,a.name_family,a.sex,age(a.date_birth) as usia,a.addr_str1,a.kecamatan,a.ph_code,a.mobile_nr,a.ph_nr,date_birth,
							b.*,b.status AS nopanggil,b.urutan,
							(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
							(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
							(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
							(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
							(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
							(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
							c.name_formal,c.dept_location,
							(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
							(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
							,vip_position, b.no_urut
						FROM person a,regpatient b, department c
						WHERE 
							b.regpid='{$regpid}' AND
							b.parent_regpid IS NULL AND
							a.pid=b.pid AND
							b.current_dept_nr = c.did 
						";
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
		  $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
		  return;
		}

		$tpl->assign(array(
			'TANDA' => $tanda,
			'jenis_pasien' => $base->dbGetOne("SELECT count(pid) FROM regpatient WHERE pid = ".$rs->fields['pid']) > 1 ? 'Lama (L)' : 'Baru (B)',
                'VIP_POSITION'  => $rs->fields['vip_position'], 
        'VNO_REG' => $this->get_admit_id($rs->fields['regpid']),
        'VTERTANGGAL'  => $d->dbtstamp2string($rs->fields['reg_date']) . ' &nbsp;. &nbsp;' . $jams[0] . ':' . $jams[1],
        'TTL'  => $d->dbtstamp2string($rs->fields['date_birth']),
        'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
        'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
        'VNM_PASIEN'    => ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'],
        'VRUANGAN_INAP'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VRUANGAN_JLN'    => $rs->fields['dept_location'],
        'VNO_perusahaan'    => $rs->fields['no_perusahaan'],
        'VPENJAMIN'    => $rs->fields['no_perusahaan'] == '' ? 'Umum' : $rs->fields['no_perusahaan'],
        'VDOKTER_TITLE'    => $rs->fields['dokter_title'].". ",
        'VDOKTER_TITLE2'    => ".".$rs->fields['dokter_title2'],
        'VPANGGIL'    => $rs->fields['status'],
        'VDOKTER'    => $rs->fields['dokter']." ".$rs->fields['marga_dokter'],
        'VNM_PEMINJAM'  => $rs->fields['name_formal'],
        'VNO_URUT'      => $rs->fields['no_urut'],
        'NAMA'=>$base->getLang('Nama'),
        'TUJUAN'=>$base->getLang('Tujuan'),
        'TGL'=>$base->getLang('Tgl'),
        'DKTR'=>$base->getLang('Dokter'),
        'RUANGAN'=>$base->getLang('Ruangan'),
        'PRSHN'=>$base->getLang('Perusahaan'),
        'NO.URUT'=>$base->getLang('No Urut'),
        'NO.REG'=>$base->getLang('No.Reg'),
        'NO.RM'=>$base->getLang('No. RM')
         ));


		//2005_03_10: untuk buiat tanda
		// $sql = "SELECT COUNT(regpid) FROM regpatient WHERE pid=". $rs->fields['pid'];
		// $cekn = intval($base->dbGetOne($sql));
		
		$old_rm = $base->dbGetOne("select coalesce(old_rm,'') old_rm from person where pid='".$rs->fields['pid']."'");
		// if ($cekn < 2  || ($old_rm== '' || $old_rm== '-')) //baru
		// {
		//   $tanda = "(B)";
		// }
		// else
		// {
		//   $tanda = "(L)";
		// }
		$cek_reg = $base->dbGetOne("SELECT COUNT(regpid) FROM regpatient WHERE pid = ".$rs->fields['pid']);
  		$cek_oldrm = $base->dbGetOne("SELECT 'ada' FROM person WHERE COALESCE(old_rm, '') != '' AND pid = ".$rs->fields['pid']);

		$tanda = ($cek_reg >= 2 || $cek_oldrm == 'ada') ? "(L)" : "(B)";
		
		$d = new dateparse;
		$jam = explode(' ',$rs->fields['reg_date']);
		$jams = explode(':',$jam[1]);
    
		$nomer_urut = intval($rs->fields['nopanggil']);
		if ($nomer_urut == 0) $nomer_urut = 1;
		
		$sex = ($rs->fields['sex'] == 'm') ? 'L' : 'P';
		$tn_ny = $rs->fields['title'];
		$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
		
		$usia = str_replace('years','thn', str_replace('mons', 'bln', str_replace('days','hr',$rs->fields['usia'])));
		$usia = str_replace('year','thn', str_replace('mon', 'bln', str_replace('day','hr',$usia)));
		
		$ifirm = $rs->fields['ifirm'];
	
		if ($ifirm == 0) 
			$asuransi ='Umum';
		else
			$asuransi = $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id=".$ifirm);
		
		
		$sq="SELECT A.current_bed_nr FROM regpatient A WHERE A.regpid='{$regpid}'";
		$rq=$base->dbquery($sq);
			
		//die($sq);
		if($rq->fields['current_bed_nr']!='')
		{
			$hbid=$rq->fields['current_bed_nr'];
			$sq="SELECT A.hrid,A.bed_prefix FROM hotel_bed A WHERE A.hbid='$hbid'";
			$rq=$base->dbquery($sq);
			
			$bed=$rq->fields['bed_prefix'];
			$hrid=$rq->fields['hrid'];
			$sq2="SELECT A.room_location,A.hcid FROM hotel_room A WHERE A.hrid='$hrid'";		
			$rq2=$base->dbquery($sq2);
			
			$room=$rq2->fields['room_location'];
			$hcid=$rq2->fields['hcid'];
			$sq3="SELECT A.class_name FROM hotel_class A WHERE A.hcid='$hcid'";
			$rq3=$base->dbquery($sq3);			
			$kelas=$rq3->fields['class_name'];		
			//$KET=$kelas . '/' . $room . '/' . $bed;
			$KET=$bed .'/'.$room ;
		}
		
		$regpid = $this->get_admit_id(@intval($rs->fields['regpid']));
		$ktp_22=(empty($ktp))?'-':$ktp;
		$ket_22=(empty($KET))?'-':$KET;
		$ranap=(empty($KET))?'f':'t';
		
		if($rs->fields['ph_code'] == '-')  $phone = $rs->fields['mobile_nr'];
		else $phone = $rs->fields['ph_code'] . ' ' . $rs->fields['ph_nr'];
	
		$penjamin = ($rs->fields['no_perusahaan'] !='') ? $rs->fields['no_perusahaan'] : 'UMUM';

		$htm = "vip_position=".$rs->fields['vip_position'];
		$htm .= "&tanda=$tanda";
		$htm .= "&nomor_urut=$nomer_urut";
		$htm .= "&no_reg=".$this->get_admit_id($rs->fields['regpid']);
		$htm .= "&no_rm=".$this->get_medical_record_id($rs->fields['pid']);
		$htm .= "&noperusahaan=".$rs->fields['no_perusahaan'];
		$htm .= "&nama=". ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'];
		$htm .= "&nm_peminjam=".$rs->fields['name_formal'];
		$htm .= "&tertanggal=".$d->dbtstamp2string($rs->fields['reg_date']) . ' &nbsp;. &nbsp;' . $jams[0] . ':' . $jams[1];
		$htm .= "&dr_title=".$rs->fields['dokter_title'];
		$htm .= "&dr=".$rs->fields['dokter']." ".$rs->fields['marga_dokter'];
		$htm .= "&dr_title2=".".".$rs->fields['dokter_title2'];

		$txt .= "No. MR : ".$this->get_medical_record_id($rs->fields['pid'])."\n";
		$txt .= "Nama : ". ucwords($rs->fields['name_real']." ".$rs->fields['name_marga'].", ".$rs->fields['title'])."\n";
		// $txt .= "Jenis Pasien (B/L): ".$tanda."\n";
		$txt .= "Jenis Kelamin (L/P): ".$sex."\n";
		$txt .= "Poli : ".$rs->fields['name_formal']."\n";
		$txt .= "Dokter : ".$rs->fields['dokter']." ".$rs->fields['marga_dokter']."\n";
		//$txt .= "Urutan : ".$rs->fields['urutan']."\n";
		//$txt .= "Urutan : ".$nomer_urut."\n";
		//$txt .= "No. Registrasi : ".$this->get_admit_id($rs->fields['regpid'])."\n";
		$txt .= "Waktu Registrasi: ".$d->dbtstamp2string($rs->fields['reg_date']) . '  ' . $jams[0] . ':' . $jams[1]."\n";
		//$txt .= "Antrian : $nomer_urut"."\n";
		$txt .= "Antrian : ".$rs->fields['no_urut']."\n";
		$txt .= "Penjamin : ".$penjamin."\n";
		$txt .= "Daftar Oleh: ".$rs->fields['petugas']."\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";
		$txt .= "\n";

		$htm_lbl = "no_rm=".$this->get_medical_record_id($rs->fields['pid']);
		$htm_lbl .= "&nama=". ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'] .', '.$tn_ny.' ('.$sex.')';
		$htm_lbl .= "&umur=".$tgl_lhr.'/'.$usia;
		$htm_lbl .= "&asuransi=".$asuransi.' / '. $ket_22;
		$htm_lbl .= "&alamat=".$rs->fields['addr_str1'];
		$htm_lbl .= "&kecamatan=".$rs->fields['kecamatan']. ' / ' . $phone;
		$htm_lbl .= "&ranap=".$ranap;
		
		//$this->post_string_label($base,$htm_lbl);
		//$this->print_string($base,$txt,$rs->fields['pid']);
		$sql = "select count(pid) from regpatient where pid='".$rs->fields['pid']."'";		
		$count_pid = $base->dbGetOne($sql);
		
		if ($rs->fields['is_inpatient']=='f') {
			// if($count_pid >= 1)
			if($count_pid > 1 || ($old_rm!= '' && $old_rm!= '-') )
			{
				//$this->post_string($base,$htm);
				//$this->post_string($base,$htm);
				//Sementara minta 2 kali printout
				// $this->print_string($base,$txt,$rs->fields['pid']);
				$this->print_string_new($base,$txt,$rs->fields['pid'],'L'); // pasien lama ngeprint ke medrec
				//$this->print_string($base,$txt,$rs->fields['pid']);
			} else {
				$this->print_string_new($base,$txt,$rs->fields['pid'],'B'); // pasien baru ngeprint di admission
			}
		}
		//$this->print_string($base,$txt,$rs->fields['pid']);
		//$this->print_string($base,$txt,$rs->fields['pid']);
			
		if ($this->get_var('dari_detail')=='yes'){
			//die('<script>window.close();</script>');	
		}


		/* REMOTE PRINT TRACER 14082020 */
			$data_tracer['no_rm'] = $this->get_medical_record_id($rs->fields['pid']);
			$data_tracer['perusahaan'] = $rs->fields['name_formal'];
			$data_tracer['nama'] = ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'] .', '.$tn_ny.' ('.$sex.')';
			$data_tracer['tujuan'] = $rs->fields['name_formal'];
			$data_tracer['tgl'] = date('d-m-Y');
			$data_tracer['dokter'] = $rs->fields['dokter']." ".$rs->fields['marga_dokter'];
			$data_tracer['ruangan'] = ($room != "") ? $room : '-';
			$data_tracer['no_urut'] = $rs->fields['no_urut'];
			if($count_pid > 1 || ($old_rm!= '' && $old_rm!= '-') )
			{
				$data_tracer['pasien'] = "Lama (L)";
			} else {
				$data_tracer['pasien'] = "Baru (B)";
			}
//	die('tes');
			$urlTracer = "http://192.168.2.189:8080/tracer.php?type=Tracer&no_rm={$data_tracer['no_rm']}&perusahaan={$data_tracer['perusahaan']}&nama={$data_tracer['nama']}&tujuan={$data_tracer['tujuan']}&tgl={$data_tracer['tgl']}&dokter={$data_tracer['dokter']}&ruangan={$data_tracer['ruangan']}&pasien={$data_tracer['pasien']}&no_urut={$data_tracer['no_urut']}&printer=Tracer";
			$tpl->assign('URLTRACER', $urlTracer);
		
		$this->tpl = $tpl;
		
    
	}/*}}}*/	

	function sub_print_tracer_asli($base)/*{{{*/
	{
		$d = new dateparse;
    $tpl = $base->_get_tpl('tracer.html');
		
		$regpid = $this->get_var('regpid');
		if ($regpid == '')
		{
			$regpid = $this->tmp_regpid;
		}
    $regpid = @intval($regpid);

    $sql = "SELECT 
              a.name_real,a.name_marga,a.name_family,b.*,b.status AS nopanggil,b.urutan,
		(SELECT t.ifirm_name FROM insurance_firm t where t.ifirm_id=b.ifirm_id) as no_perusahaan,
		(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
		(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
		(SELECT h.ir_code FROM emp h WHERE h.pid=b.doctor_id) as dokter_title2,
		(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
		(SELECT g.name_marga FROM person g WHERE g.pid=b.doctor_id) as marga_dokter,
		c.name_formal,c.dept_location,
		(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
		(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
		,vip_position
            	FROM person a,regpatient b, department c
            	WHERE 
		b.regpid='{$regpid}' AND
		b.parent_regpid IS NULL AND
		a.pid=b.pid AND
		b.current_dept_nr = c.did
		";
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

    //2005_03_10: untuk buiat tanda
    $sql = "SELECT COUNT(regpid) FROM regpatient WHERE pid=". $rs->fields['pid'];
    $cekn = intval($base->dbGetOne($sql));
    if ($cekn < 2) //baru
    {
      $tanda = "&nbsp;(B)";
    }
    else
    {
      $tanda = "&nbsp;(L)";
    }
		

    $jam = explode(' ',$rs->fields['reg_date']);
    $jams = explode(':',$jam[1]);
    
    $nomer_urut = intval($rs->fields['nopanggil']);
    if ($nomer_urut == 0) $nomer_urut = 1;
		$tpl->assign(array(
        'TANDA' => $tanda,
		'VIP_POSITION'	=> $rs->fields['vip_position'],
        'VNO_REG' => $this->get_admit_id($rs->fields['regpid']),
        'VTERTANGGAL'  => $d->dbtstamp2string($rs->fields['reg_date']) . ' &nbsp;. &nbsp;' . $jams[0] . ':' . $jams[1],
        'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
        'VNM_PASIEN'    => ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'],
        'VRUANGAN_INAP'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VRUANGAN_JLN'    => $rs->fields['dept_location'],
	'VNO_perusahaan'    => $rs->fields['no_perusahaan'],
	'VDOKTER_TITLE'    => $rs->fields['dokter_title'].". ",
	'VDOKTER_TITLE2'    => ".".$rs->fields['dokter_title2'],
	'VPANGGIL'    => $rs->fields['status'],
	'VDOKTER'    => $rs->fields['dokter']." ".$rs->fields['marga_dokter'],
	'VNM_PEMINJAM'	=> $rs->fields['name_formal'],
	'VNO_URUT'	=> $rs->fields['no_urut'],
	'NAMA'=>$base->getLang('Nama'),
	'TUJUAN'=>$base->getLang('Tujuan'),
	'TGL'=>$base->getLang('Tgl'),
	'DKTR'=>$base->getLang('Dokter'),
	'RUANGAN'=>$base->getLang('Ruangan'),
	'PRSHN'=>$base->getLang('Perusahaan'),
	'NO.URUT'=>$base->getLang('No Urut'),
	'NO.REG'=>$base->getLang('No.Reg'),
	'NO.RM'=>$base->getLang('No. RM')
         ));

    $htm = '<html><body>' . $tpl->parsedPage() . '</body></html>';
		$this->tpl = $tpl;

    
    $this->print_string($base,$htm);
		
    if ($cekn > 1) //lama
    {
      //$this->print_string($base,$htm);
    }
		
		return $htm;
	}/*}}}*/

  function sub_wirstband($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('wirstband_qty.html');
    $tpl->Assign(array(
          'REGPID'=>$this->get_var('regpid'),
          'SID' => MYSID,
          ));
		$this->tpl = $tpl;
  }/*}}}*/

  function sub_wirstband2_old_22032011($base)
  {
  	//$tpl = $base->_get_tpl('wirstband2.html');
	//$base->db->debug=true;
	$regpid = $this->get_var('regpid');
	$regpid_5 = $this->get_var('regpid');
	
	$cek_pasien="SELECT is_inpatient FROM regpatient WHERE regpid='$regpid_5'";
	$rc=$base->dbquery($cek_pasien);		
	
	if($rc->fields[is_inpatient]=='f') {
		$tpl = $base->_get_tpl('wirstband_out.html');
		$tpl->assign(array(
			'checked1'	=>	'checked',
			'checked2'	=>	'checked',
			'checked3'	=>	'checked',
			'checked4'	=>	'checked',
			'checked5'	=>	'checked',
			'checked6'	=>	'checked',
			'checked7'	=>	'checked',
			'checked8'	=>	'checked',
			'checked9'	=>	'checked',
			'checked10'	=>	'checked',
			'checked11'	=>	'checked',
			'checked12'	=>	'checked',
		));
		#$tpl = $base->_get_tpl('wirstband2.html');
	} else {
		$tpl = $base->_get_tpl('wirstband_in.html');
		$tpl->assign(array(
			'checked1'	=>	'checked',
			'checked2'	=>	'checked',
			'checked3'	=>	'checked',
			'checked4'	=>	'checked',
			'checked5'	=>	'checked',
			'checked6'	=>	'checked',
			'checked7'	=>	'checked',
			'checked8'	=>	'checked',
			'checked9'	=>	'checked',
			'checked10'	=>	'checked',
			'checked11'	=>	'checked',
			'checked12'	=>	'checked',
		));
		#$tpl = $base->_get_tpl('wirstband_out.html');
	}
	
	$d = new dateparse;
	//$pid_3 = preg_replace("/\D/","",$this->Q['pid']);

	$sql = "SELECT
              	a.*,b.*,AGE(a.date_birth) AS um
				,AGE(b.lahir_bebas) AS um_bebas
           	FROM person a,regpatient b
            	WHERE
		b.regpid='{$regpid}' AND
                b.parent_regpid IS NULL AND
                a.pid=b.pid
	";
	$rs = $base->dbQuery($sql);
	
	$pid= @intval($rs->fields['pid']);
	
	#($rs->fields['sex']=='m') ? ($tn_ny="TN") : ($tn_ny="NY");
	#($rs->fields['sex']=='m') ? ($sex="LAKI-LAKI") : ($sex="PEREMPUAN");
	($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
	$regpid=$this->get_admit_id($rs->fields['regpid']);
	$tn_ny=$rs->fields['title'];
	
	if($pid==0){
		$nama = $rs->fields['nama_bebas'];
		$ktp = $rs->fields['no_ktp'];
		$umur = @intval(date("Y"))-@intval(substr($rs->fields['lahir_bebas'],0,4));
		$umr_2 = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['um_bebas'])));
		$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
	}
	else{
		$ktp=$rs->fields['no_ktp'];
		$nama = strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];
		$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4));
		$umr_2 = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hari",$rs->fields['um'])));    
		$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
	}
			
	//$umr_3=substr($umr_2,0);
	//$umr_8=str_replace(' -',' ',$umr_3);
	//echo "u3 = ".$umr_3."<br>";
	$umr_8=$umr_2;
	$reg_date = $d->dbtstamp2string($rs->fields['reg_date']);
	if ($rs->fields['doctor_id']!='') $dok=$base->dbgetOne("select name_real from person where pid=".$rs->fields['doctor_id']);
		
	$sq="SELECT A.current_bed_nr FROM regpatient A WHERE A.regpid='{$regpid_5}'";
	$rq=$base->dbquery($sq);
		
	//die($sq);
	if($rq->fields['current_bed_nr']!='')
	{
		$hbid=$rq->fields['current_bed_nr'];
		$sq="SELECT A.hrid,A.bed_prefix FROM hotel_bed A WHERE A.hbid='$hbid'";
		$rq=$base->dbquery($sq);
		
		$bed=$rq->fields['bed_prefix'];
		$hrid=$rq->fields['hrid'];
		$sq2="SELECT A.room_location,A.hcid FROM hotel_room A WHERE A.hrid='$hrid'";		
		$rq2=$base->dbquery($sq2);
		
		$room=$rq2->fields['room_location'];
		$hcid=$rq2->fields['hcid'];
		$sq3="SELECT A.class_name FROM hotel_class A WHERE A.hcid='$hcid'";
		$rq3=$base->dbquery($sq3);			
		$kelas=$rq3->fields['class_name'];		
		//$KET=$kelas . '/' . $room . '/' . $bed;
		$KET=$bed .'/'.$room ;
	}
	
	$regpid = $this->get_admit_id(@intval($rs->fields['regpid']));
	$ktp_22=(empty($ktp))?'-':$ktp;
	$ket_22=(empty($KET))?'-':$KET;
//	$nama = (strlen($nama) < 15) ? $nama : substr($nama, 0, 26);
//	$dok= (strlen($dok) < 15) ? $dok : substr($dok, 0, 25);
	srand(time());
	$rnd = rand(0,1000);
	
	$tpl->assign(array(
		//'VNO_RM' => '<font style="font-size: 11px; font-weight:bold;">MRN : ' . $this->get_medical_record_id($pid) . '</font>',
		'VNO_RM' => $this->get_medical_record_id($pid) .' / '.$regpid,
		'NAMA'    => $nama.', '.$tn_ny.' ('.$sex.')',
		'UMUR'	 => $tgl_lhr.'/'.$umr_8 ,
		//'KTP'		=> '<font  style="font-size: 10px">'.$base->getLang('No Registrasi').' : ' . $regpid . '</font>',
		'KET'		=> $ket_22 ,
		'REG'	 => $reg_date,
		'DOK'		=> $dok,
		'Tutup'=>$base->getLang('tutup'),
		'PID' =>$pid,
		'RND'=>$rnd,
		'SID'=>MYSID,
		
	));

	$this->tpl = $tpl;
  }

  function sub_label_gizi($base)
  {
  	$gizi_biasa = $this->get_var('gizi_biasa');
  	$gizi = $this->get_var('gizi');
  	

	if($gizi=='t'){
        if($_SESSION['userdata']->pid!='1')die('undercontruction');
        //die('undercontruction');
        if($gizi_biasa=='t')
            $tpl = $base->_get_tpl('wirstband_gizi_biasa.html');
        else
            $tpl = $base->_get_tpl('wirstband_gizi.html');
    
    	$logo =  $base->dbGetOne("SELECT data FROM configs WHERE confname='logo_print'");
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");

    	// echo $logo;  

        $tpl->assign(array(
        	'checked1'	=>	'checked',
        	'checked2'	=>	'checked',
        	'checked3'	=>	'checked',
        	'checked4'	=>	'checked',
        	'checked5'	=>	'checked',
        	'checked6'	=>	'checked',
        	'checked7'	=>	'checked',
        	'checked8'	=>	'checked',
        	'checked9'	=>	'checked',
        	'checked10'	=>	'checked',
        	'checked11'	=>	'checked',
        	'checked12'	=>	'checked',
        ));
   		

        $tpl->defineDynamicBlock(array('row1','row2','row3','row4'));
        //$jumlah_label = $base->dbGetOne("select data from configs_rs where confname='default_print_label_out'");
        $jumlah_label = 4;
        if($jumlah_label>0) {
	        	for($i=1;$i<=$jumlah_label;$i++) {
	        		$tpl->parseConcatDynamic('row1');
	        		$tpl->parseConcatDynamic('row2');
	                $tpl->parseConcatDynamic('row3');
	                $tpl->parseConcatDynamic('row4');
	        	}
	        } else {
	        	$tpl->assign('row1', '');
	        	$tpl->assign('row2', '');
	            $tpl->assign('row3', '');
	            $tpl->assign('row4', '');
	        }
    	}

        $tpl->assign(array(
        	'VLOGO'     => $base->getLang('<img src="'.$logo.'" width="30px">'),
        	'NAMARS'	=> $vcompanyname,
		));    	



  		$this->tpl = $tpl;
  }
	
	function sub_print_label_lab($base)
	{
		//$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$locid = $this->get_var('locid');

		$tpl = $base->_get_tpl('print_label_lab.html');

		$sqr = "SELECT a.order_date, a.regpid,
							(COALESCE(d.room_prefix,'')||' '||COALESCE(d.room_nr,'')) as nama_ruangan,
							d.class_name as nama_kelas
					FROM 	laboratory_order_chem a,person b,regpatient c
								LEFT JOIN vhotel_allbed d ON c.current_bed_nr = d.hbid
					WHERE 	a.regpid=c.regpid 
					--AND a.finish_date is null
					AND b.pid=c.pid  
					and a.locid = ".$locid."  ORDER BY a.order_date desc ";
		$rsr = $base->dbQuery($sqr);

		if($regpid == '') $regpid = $rsr->fields['regpid'];

		$sql = "SELECT d.name_formal, (CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE p.name_real END) AS nama_pasien, *
				FROM regpatient r, person p, department d
				WHERE p.pid = r.pid AND d.did = r.current_dept_nr AND r.regpid = ".$regpid;
		$rs = $base->dbQuery($sql);

		if($rs->fields['is_inpatient']== 't'){
			
			$dept = $rsr->fields['nama_ruangan'].",".$rsr->fields['nama_kelas'];
		}else{
			$dept = $rs->fields['name_formal'];
		}
		$d = new dateparse;
		srand(time());
		$rnd = rand(0,1000);
		$reg_date = $d->dbtstamp2string($rsr->fields['order_date']);
		$tpl->assign(array(
			'NAMA'    => $rs->fields['nama_pasien'],
			'VDEPT'    => $dept,
			'VNO_RM' => $this->get_medical_record_id($rs->fields['pid']),
			'PID' => $rs->fields['pid'],
			'SID' => MYSID,
			'RND' => $rnd,
			'VTGL_REG' => $reg_date,
			'VJAM_REG' => date('H:i', strtotime($rsr->fields['order_date'])),
		));
		$this->tpl = $tpl;
	}

	function sub_print_label_reuse ($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('print_label_reuse.html');

		$dp = new dateparse;
		$tpl->defineDynamicBlock('row');
		$kode_reuse = $this->get_var('kode_reuse', 0);

		$sql = "SELECT a.kode_brg, b.nama_brg, a.kode_reuse, b.limit_reuse, a.status, 
				COUNT(td2.kode_trans) AS penggunaan_ke, d.otoritas_d as gudang
				FROM reuse_brg a
				JOIN mst_barang b ON a.kode_brg = b.kode_brg
				LEFT JOIN transaksi_d td ON td.kode_trans_d = a.kode_trans_d
				LEFT JOIN transaksi t ON t.kode_trans = td.kode_trans
				left join mst_otoritas_d d on t.kode_gk = d.kode_otoritas_d
				LEFT JOIN transaksi_d td2 ON td2.kode_reuse = a.kode_reuse
				WHERE a.kode_reuse = '".$kode_reuse."'
				GROUP BY a.kode_brg, b.nama_brg, a.kode_reuse, b.limit_reuse, a.status, d.otoritas_d";

		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '');

		while (!$rs->EOF) {

			$tpl->assignDynamic('row', array(
				'VNAMA_BRG' 	=> $rs->fields['nama_brg'],
				'VKODE_REUSE'	=> $rs->fields['kode_reuse'],
				'VGUDANG'		=> $rs->fields['gudang'],
				'VPENGGUNAAN'	=> $rs->fields['penggunaan_ke']
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}

	function sub_print_label_rad ($base)
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('print_label_rad_new.html');

		$dp = new dateparse;
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid', 0);
		$romid = $this->get_var('romid', 0);

		$from = $this->get_var('from', '', 'txt');

		if ($from == 'tindakan') {
			$sql = "SELECT (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien, e.title,
					(CASE WHEN d.pid = 0 THEN d.sex_bebas ELSE e.sex END) AS jk,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir, d.pid,
					b.notes AS jenis_periksa, b.tgl_order, f.room_prefix, f.room_nr, d.current_dept_nr,
					(CASE WHEN d.pid = 0 THEN d.alamat_bebas ELSE e.addr_str1 END) AS alamat, b.perujuk_id,
					a.tgl_tindakan as tgl_order,(CASE WHEN d.pid =0  THEN DATE_PART('year',AGE(d.lahir_bebas)) ELSE DATE_PART('year',AGE(e.date_birth)) END) as umur
					,d.ifirm_id,b.romid
          			,d.kode_reg,d.no_reg
				FROM patient_tindakan a
				INNER JOIN radiologi_order_mst b ON b.no_photo = a.ptid AND b.source = 'tindakan'
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN person e ON e.pid = d.pid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				WHERE b.romid = ".$romid."
				ORDER BY b.tgl_order DESC";
		} else if ($from == 'cathlab') {
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
			$sql = "SELECT (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien, e.title,
					(CASE WHEN d.pid = 0 THEN d.sex_bebas ELSE e.sex END) AS jk,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir, d.pid,
					(SELECT string_agg(ot.tdkname, ', ') FROM or_order_rencana_tdk ort
						INNER JOIN or_tindakan ot ON ot.otdkid = ort.otdkid
						WHERE ort.ooid = a.ooid) AS jenis_periksa,
					b.tgl_order, f.room_prefix, f.room_nr, d.current_dept_nr,
					(CASE WHEN d.pid = 0 THEN d.alamat_bebas ELSE e.addr_str1 END) AS alamat, b.perujuk_id,
					a.tgl_operasi AS tgl_order,(CASE WHEN d.pid =0  THEN DATE_PART('year',AGE(d.lahir_bebas)) ELSE DATE_PART('year',AGE(e.date_birth)) END) as umur
					,d.ifirm_id,b.romid
          			,d.kode_reg,d.no_reg
				FROM or_order a
				INNER JOIN radiologi_order_mst b ON b.no_photo = a.ooid AND b.source = 'cathlab'
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN person e ON e.pid = d.pid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				WHERE b.romid = ".$romid."
				ORDER BY b.tgl_order DESC";
			/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		} else {
			$sql = "SELECT (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien, e.title,
					(CASE WHEN d.pid = 0 THEN d.sex_bebas ELSE e.sex END) AS jk,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir, d.pid,
					c.jenis_periksa, a.no_scan, b.tgl_order, f.room_prefix, f.room_nr, d.current_dept_nr,
					(CASE WHEN d.pid = 0 THEN d.alamat_bebas ELSE e.addr_str1 END) AS alamat, b.perujuk_id,
					a.tgl_order,(CASE WHEN d.pid =0  THEN DATE_PART('year',AGE(d.lahir_bebas)) ELSE DATE_PART('year',AGE(e.date_birth)) END) as umur
					,d.ifirm_id,b.romid
          			,a.roid,d.kode_reg,d.no_reg
				FROM radiologi_order a
				INNER JOIN radiologi_order_mst b ON b.romid = a.romid
				INNER JOIN radiologi_setup c ON c.rsid = a.rsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN person e ON e.pid = d.pid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				WHERE b.romid = ".$romid."
				ORDER BY b.tgl_order DESC";
		}
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '');

		while (!$rs->EOF) {
			if ($rs->fields['pid'] == 0)
				//$nama_pasien = $this->ellipsisText($rs->fields['nama_pasien'], 12).", ".$rs->fields['title'];
				$nama_pasien = $rs->fields['nama_pasien'].", ".$rs->fields['title'];
			else
				//$nama_pasien = $this->ellipsisText($rs->fields['nama_pasien'], 12);
				$nama_pasien = $rs->fields['nama_pasien'];

			if ($rs->fields['room_prefix'] != '')
				$nama_ruangan = $rs->fields['room_prefix'].' '.$rs->fields['room_nr'];
			elseif ($rs->fields['current_dept_nr'] == 18)
				$nama_ruangan = 'IGD';
			else
				$nama_ruangan = 'Poliklinik';

			if ($rs->fields['perujuk_id'] != '')
				$perujuk = $this->_get_doctor_name($base, $rs->fields['perujuk_id']);
			else
				$perujuk = '';

			$tpl->assignDynamic('row', array(
				'NAMA' 				=> $nama_pasien,
				'SEX' 				=> strtoupper($rs->fields['jk']),
				'VTGL_LAHIR' 		=> date('d-m-Y',strtotime($rs->fields['tgl_lahir'])),//,$dp->dbtstamp2string($rs->fields['tgl_lahir']),
				'VNO_RM' 			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNO_ORDER'			=> $this->get_admit_key($romid),
				'VPEMERIKSAAN' 		=> $rs->fields['jenis_periksa'],
				'VNO_PHOTO' 		=> $rs->fields['no_scan'],
				'VTGL_REG' 			=> $dp->dbtstamp2string($rs->fields['tgl_order']),
				'VREGDI' 			=> $nama_ruangan,
				'VCITY' 			=> $rs->fields['alamat'],
				'VUMUR'				=> $rs->fields['umur'],
				'VNOREG'			=> $rs->fields['kode_reg'].'-'.$rs->fields['no_reg'],
				'VDOKTER_PENGIRIM'	=> $perujuk,
				'VTGL_ORDER'		=> date('d-m-Y',strtotime($rs->fields['tgl_order'])),
				'VIFIRM'			=> ($rs->fields['ifirm_id']!='') ? $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = '".$rs->fields['ifirm_id']."'") : 'Umum',
         		'VNO_FOTO' => $rs->fields['roid']
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}

	function sub_print_label_rdt ($base)
	{
		#if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('print_label_rad_new.html');

		$dp = new dateparse;
		$tpl->defineDynamicBlock('row');
		$regpid = $this->get_var('regpid', 0);
		$romid = $this->get_var('romid', 0);

		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		// Endoskopi: romid dikirim dgn prefix 'E' (mis. E000123) -> nomor setelah E adalah or_order.ooid,
		// datanya diambil dari radiologi_order_mst (source='endoskopi'), bukan tabel radiotherapy
		if (strtoupper(substr($romid, 0, 1)) == 'E')
		{
			$ooid = intval(substr($romid, 1));
			$sql = "SELECT (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien, e.title,
						(CASE WHEN d.pid = 0 THEN d.sex_bebas ELSE e.sex END) AS jk,
						(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir, d.pid,
						(SELECT string_agg(ot.tdkname, ', ') FROM or_order_rencana_tdk ort
							INNER JOIN or_tindakan ot ON ot.otdkid = ort.otdkid
							WHERE ort.ooid = a.ooid) AS jenis_periksa,
						b.no_scan, b.tgl_order, f.room_prefix, f.room_nr, d.current_dept_nr,
						(CASE WHEN d.pid = 0 THEN d.alamat_bebas ELSE e.addr_str1 END) AS alamat, b.perujuk_id,
						b.tgl_order,(CASE WHEN d.pid =0  THEN DATE_PART('year',AGE(d.lahir_bebas)) ELSE DATE_PART('year',AGE(e.date_birth)) END) as umur
						,d.ifirm_id,b.romid AS rtomid
			,b.romid AS rtoid,d.kode_reg,d.no_reg
					FROM or_order a
					INNER JOIN radiologi_order_mst b ON b.no_photo = a.ooid AND b.source = 'endoskopi'
					INNER JOIN regpatient d ON d.regpid = b.regpid
					INNER JOIN person e ON e.pid = d.pid
					LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
					WHERE a.ooid = ".$ooid."
					ORDER BY b.tgl_order DESC";
		}
		else
		{
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		$sql = "SELECT (CASE WHEN d.pid = 0 THEN d.nama_bebas ELSE e.name_real END) AS nama_pasien, e.title,
					(CASE WHEN d.pid = 0 THEN d.sex_bebas ELSE e.sex END) AS jk,
					(CASE WHEN d.pid = 0 THEN d.lahir_bebas ELSE e.date_birth END) AS tgl_lahir, d.pid,
					c.jenis_periksa, a.no_scan, b.tgl_order, f.room_prefix, f.room_nr, d.current_dept_nr,
					(CASE WHEN d.pid = 0 THEN d.alamat_bebas ELSE e.addr_str1 END) AS alamat, b.perujuk_id,
					a.tgl_order,(CASE WHEN d.pid =0  THEN DATE_PART('year',AGE(d.lahir_bebas)) ELSE DATE_PART('year',AGE(e.date_birth)) END) as umur
					,d.ifirm_id,b.rtomid
          ,a.rtoid,d.kode_reg,d.no_reg
				FROM radio_therapy_order a
				INNER JOIN radio_therapy_order_mst b ON b.rtomid = a.rtomid
				INNER JOIN radio_therapy_setup c ON c.rtsid = a.rtsid
				INNER JOIN regpatient d ON d.regpid = b.regpid
				INNER JOIN person e ON e.pid = d.pid
				LEFT JOIN vhotel_allbed f ON d.current_bed_nr = f.hbid
				WHERE b.rtomid = ".$romid."
				ORDER BY b.tgl_order DESC";
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
		}
		/* FT-239832-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '');

		while (!$rs->EOF) {
			if ($rs->fields['pid'] == 0)
				//$nama_pasien = $this->ellipsisText($rs->fields['nama_pasien'], 12).", ".$rs->fields['title'];
				$nama_pasien = $rs->fields['nama_pasien'].", ".$rs->fields['title'];
			else
				//$nama_pasien = $this->ellipsisText($rs->fields['nama_pasien'], 12);
				$nama_pasien = $rs->fields['nama_pasien'];

			if ($rs->fields['room_prefix'] != '')
				$nama_ruangan = $rs->fields['room_prefix'].' '.$rs->fields['room_nr'];
			elseif ($rs->fields['current_dept_nr'] == 18)
				$nama_ruangan = 'IGD';
			else
				$nama_ruangan = 'Poliklinik';

			if ($rs->fields['perujuk_id'] != '')
				$perujuk = $this->_get_doctor_name($base, $rs->fields['perujuk_id']);
			else
				$perujuk = '';

			$tpl->assignDynamic('row', array(
				'NAMA' 				=> $nama_pasien,
				'SEX' 				=> strtoupper($rs->fields['jk']),
				'VTGL_LAHIR' 		=> date('d-m-Y',strtotime($rs->fields['tgl_lahir'])),//,$dp->dbtstamp2string($rs->fields['tgl_lahir']),
				'VNO_RM' 			=> $this->get_medical_record_id($rs->fields['pid']),
				'VNO_ORDER'			=> $this->get_admit_key($romid),
				'VPEMERIKSAAN' 		=> $rs->fields['jenis_periksa'],
				'VNO_PHOTO' 		=> $rs->fields['no_scan'],
				'VTGL_REG' 			=> $dp->dbtstamp2string($rs->fields['tgl_order']),
				'VREGDI' 			=> $nama_ruangan,
				'VCITY' 			=> $rs->fields['alamat'],
				'VUMUR'				=> $rs->fields['umur'],
				'VNOREG'			=> $rs->fields['kode_reg'].'-'.$rs->fields['no_reg'],
				'VDOKTER_PENGIRIM'	=> $perujuk,
				'VTGL_ORDER'		=> date('d-m-Y',strtotime($rs->fields['tgl_order'])),
				'VIFIRM'			=> ($rs->fields['ifirm_id']!='') ? $base->dbgetone("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = '".$rs->fields['ifirm_id']."'") : 'Umum',
#'VNO_FOTO'             => $this->get_admit_key($rs->fields['romid']),
         'VNO_FOTO' => $rs->fields['rtoid']
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	}



	function sub_print_label_rad_old($base)
	{
		//$base->db->debug=true;
		$regpid = $this->get_var('regpid');
		$romid = $this->get_var('romid');
		$roid = $this->get_var('roid');
		$tpl = $base->_get_tpl('print_label_rad.html');
		$sql= " select d.name_formal,p.name_real,* from regpatient r, person p , department d where p.pid = r.pid and d.did=r.current_dept_nr and r.regpid = ".$regpid."";
		$rs = $base->dbQuery($sql);
		$sqr = "SELECT a.tgl_order,
					(select (COALESCE(bb.room_prefix,'')||' '||COALESCE(bb.room_nr,''))
					from hotel_bed aa, hotel_room bb
					where aa.hbid = c.current_bed_nr
					and aa.hrid = bb.hrid
					) as nama_ruangan,
					(select cc.class_name
					from hotel_bed aa, hotel_room bb, hotel_class cc
					where aa.hbid = c.current_bed_nr
					and aa.hrid = bb.hrid
					and bb.hcid = cc.hcid
					) as nama_kelas,b.date_birth, a.no_photo, b.addr_str1 as alamat, a.perujuk_id
					FROM 	radiologi_order_mst a,person b,regpatient c
					WHERE 	a.regpid=c.regpid 
					--AND a.finish_date is null
					AND b.pid=c.pid  
					and a.romid = ".$romid."  ORDER BY a.tgl_order desc ";
		//echo "<pre>$sqr</pre>";
		$rsr = $base->dbQuery($sqr);
		if($rs->fields['is_inpatient']== 't'){
			
			$dept = $rsr->fields['nama_ruangan'].",".$rsr->fields['nama_kelas'];
		}else{
			$dept = $rs->fields['name_formal'];
		}
		$d = new dateparse;
		$reg_date = $d->dbtstamp2string($rsr->fields['tgl_order']);
		// $pemeriksaan = "";
		// $sql_pem = "SELECT jenis_periksa from radiologi_setup where rsid IN (SELECT rsid from radiologi_order where regpid = ".$regpid." AND romid = ".$romid." )";
		// $pem = $base->dbQuery($sql_pem);
		// while(!$pem->EOF){
		// 	$pemeriksaan .= "- ".$pem->fields['jenis_periksa']."<br>";
		// 	$pem->moveNext();
		// }
		$tpl->assign(array(
			'NAMA'    => $rs->fields['name_real'].", ".$rs->fields['title'],
			'VDEPT'    => $dept,
			'VNO_RM' => $this->get_medical_record_id($rs->fields['pid']),
			'VTGL_REG' => $reg_date,
			'VJAM_REG' => date('H:i', strtotime($rsr->fields['tgl_order'])),
			'VTGL_LAHIR'	=>  date('d/m/Y', strtotime($rs->fields['date_birth'])),
			'VNO_PHOTO'		=>  $base->dbGetOne("SELECT no_scan from radiologi_order where roid = ".$roid." "),
			'VPEMERIKSAAN'	=> $base->dbGetOne("SELECT jenis_periksa from radiologi_setup where rsid = (SELECT rsid from radiologi_order where regpid = ".$regpid." AND roid = ".$roid." )"),
			'VALAMAT'		=> $rs->fields['addr_str1'], 
			'VDOKTER_PENGIRIM'	=> $rsr->fields['perujuk_id'] != "" ? $base->dbGetOne("SELECT nama from list_dokter where pid = ".$rsr->fields['perujuk_id']." ") : "",
			'SEX'			=> strtoupper($rs->fields['sex']), 
			'VREGDI'		=> $rsr->fields['nama_ruangan'] == "" ? ($rs->fields['current_dept_nr'] == 18 ? "IGD" : "Poliklinik") : $rsr->fields['nama_ruangan'],
			'VCITY'		=> $rs->fields['addr_str1'],
		));
		$this->tpl = $tpl;
	}

		function sub_wirstband_from_mcu($base)
		{
			//$base->db->debug = true;

			$tpl = $base->_get_tpl('wirstband_out.html');
			$d = new dateparse;
			$tpl->defineDynamicBlock('row');
			$getparam = explode('&', base64_decode($this->Q['param']));
			foreach($getparam as $k => $v) { $prm = explode('=', $v); $param[urldecode($prm[0])] = urldecode($prm[1]); }


			$this->info_rs($base, $tpl);

			$id_param = explode(',',$param['mcfdid']);

			foreach ($id_param as $key => $value) {
			# code...
			if($param['no_reg['.$value.']']!='1')
			{
				$sql = "SELECT a.pid,
											CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END as nama_bebas,
											CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END as sex_bebas,
											CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END as lahir_bebas,
											CASE WHEN COALESCE(c.ifirm_id,0) = 0 THEN 'Umum' ELSE c.ifirm_name END as ifirm_name,
											CASE WHEN COALESCE(d.pid,0) = 0 THEN '-' ELSE d.name_real END as doc_name,
											null as religion,null as kd_kerjaan,a.alamat_bebas as addr_str1,a.nopeg as nik
										, a.mobile_nr_bebas as no_telp, ph_nr_bebas as no_telp_rumah
										, EXTRACT(YEAR FROM age(a.lahir_bebas) ) as age
								FROM regpatient a 
											JOIN person b ON a.pid = b.pid
											LEFT JOIN insurance_firm c ON a.ifirm_id = c.ifirm_id
											LEFT JOIN person d ON a.doctor_id = d.pid
								where no_reg = '".$param['no_reg['.$value.']']."'";
			}
			else
			{
				$sql = "SELECT a.pid,a.name_real as nama_bebas,
									a.gender as sex,a.date_birth as lahir_bebas,
									null as religion,null as kd_kerjaan,
									a.addr_str1,a.nik 
									, a.mobile_nr as no_telp, a.ph_nr as no_telp_rumah,
									CASE WHEN COALESCE(c.ifirm_id,0) = 0 THEN 'Umum' ELSE c.ifirm_name END as ifirm_name,
									CASE WHEN COALESCE(d.pid,0) = 0 THEN '-' ELSE d.name_real END as doc_name,
									 EXTRACT(YEAR FROM age(a.date_birth) ) as age
								FROM mcu_pasien_perusahaan a 
											JOIN mcu_firm b ON a.mcfid = b.mcfid
											LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
											LEFT JOIN person d ON a.doc_id = d.pid
								where a.mcfid = {$param['mcfid']} and mpapid in ({$value})";

			}
			$rs = $base->dbquery($sql);

			while(!$rs->EOF) 
			{
				/*if($rs->fields['pid']==0) {
					($rs->fields['sex_bebas']=='m') ? ($sex="L") : ($sex="P");
					$nama = $rs->fields['nama_bebas'];
					$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
				} else {
					($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
					$nama = $rs->fields['nama_bebas'];

					$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
				}*/

				$pekerjaan = ($rs->fields['kd_kerjaan'] != '') ? $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = '".$rs->fields['kd_kerjaan']."'") : '';

				for($i=1;$i<=$param['numcount'];$i++) {
					$tpl->assignDynamic('row', array(
					#'NAMA_BARU'     => $nama.' ('.$sex.')',
					#'TGL_LAHIR'     => $tgl_lhr,
					#'ALAMAT'           => $rs->fields['addr_str1'],
					'VNO_RM'            => $this->get_medical_record_id($rs->fields['pid']),
					'NAMA_LENGKAP'      => $rs->fields['nama_bebas'],
					'JKELAMIN'          => $rs->fields['sex_bebas'],
					'TGL_LAHIR_LENGKAP' => $d->dbtstamp2string($rs->fields['lahir_bebas']),
					'RELIGI'            => $rs->fields['religion'],
					'ASURANSI'					=> $rs->fields['ifirm_name'],
					'DOK'								=> $rs->fields['doc_name'],
					'VWORK'             => $pekerjaan,
					'VALAMAT'           => $rs->fields['addr_str1'],
					'VNIK'              => $rs->fields['nik'],
					'VNOTELP'           => $rs->fields['no_telp'],
					'VNOTELP_RUMAH'     => $rs->fields['no_telp_rumah'],
					'UMUR_SHORT'        => $rs->fields['age'] . ' Thn',
				));

				$tpl->parseConcatDynamic('row');
				}

				$rs->moveNext();
			}


			}



			$tpl->assign(array(
			'Tutup'=>$base->getLang('tutup'),
			));

			$this->tpl = $tpl;
		}

	function sub_wirstband_from_mcu_old11juni($base) 
	{
		$tpl = $base->_get_tpl('wirstband_out.html');
		$d = new dateparse;
		$tpl->defineDynamicBlock('row');
		$getparam = explode('&', base64_decode($this->Q['param']));
    foreach($getparam as $k => $v) { $prm = explode('=', $v); $param[urldecode($prm[0])] = urldecode($prm[1]); }


    $this->info_rs($base, $tpl);

    /*$sql = "SELECT a.pid, a.kd_kerjaan, a.religion, a.addr_str1, 
    							a.sex, a.name_marga, a.name_real, a.date_birth,
    							b.sex_bebas, b.nama_bebas, b.lahir_bebas				
           	FROM person a, regpatient b
            WHERE b.parent_regpid IS NULL AND a.pid=b.pid 
            		AND b.regpid IN (SELECT x.regpid FROM mcu_firm_d x 
            										WHERE x.mcfid={$param['mcfid']} AND x.mcfdid IN ({$param['mcfdid']}))
            ORDER BY b.regpid";*/
     $sql = "SELECT a.pid,a.name_real as nama_bebas,a.gender as sex,a.date_birth as lahir_bebas,null as religion,null as kd_kerjaan,a.addr_str1,a.nik FROM mcu_pasien_perusahaan a where a.mcfid = {$param['mcfid']} and mpapid in ({$param['mcfdid']})";
    $rs = $base->dbquery($sql);

    while(!$rs->EOF) {
    	if($rs->fields['pid']==0) {
    		($rs->fields['sex_bebas']=='m') ? ($sex="L") : ($sex="P");
    		$nama = $rs->fields['nama_bebas'];
    		$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
    	} else {
    		($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
    		$nama = $rs->fields['nama_bebas'];
    		
    		//$nama = ($rs->fields['name_marga']=='')?  strtoupper($rs->fields['name_real']) : strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];
    		$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
    	}

    	$pekerjaan = ($rs->fields['kd_kerjaan'] != '') ? $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = '".$rs->fields['kd_kerjaan']."'") : '';
    	
    	for($i=1;$i<=$param['numcount'];$i++) {
    		$tpl->assignDynamic('row', array(		
					'VNO_RM'		=> $this->get_medical_record_id($rs->fields['pid']),		
					'NAMA_BARU'	=> $nama.' ('.$sex.')',
					'TGL_LAHIR'	=> $tgl_lhr,
					'RELIGI'		=> $rs->fields['religion'],
					'VWORK'			=> $pekerjaan,
					'ALAMAT'		=> $rs->fields['addr_str1'],	
					'VNIK'			=> $rs->fields['nik'],	
				));

	    	$tpl->parseConcatDynamic('row');	
    	}
    	
    	$rs->moveNext();
    }

    $tpl->assign(array(
    	'Tutup'=>$base->getLang('tutup'),
    ));
    
		$this->tpl = $tpl;
	}

	function sub_wirstband_from_mcu_olds($base) 
	{
		$tpl = $base->_get_tpl('wirstband_out.html');
		$d = new dateparse;
		$tpl->defineDynamicBlock('row');
		$getparam = explode('&', base64_decode($this->Q['param']));
    foreach($getparam as $k => $v) { $prm = explode('=', $v); $param[urldecode($prm[0])] = urldecode($prm[1]); }

    $this->info_rs($base, $tpl);

    $sql = "SELECT a.pid, a.kd_kerjaan, a.religion, a.addr_str1, 
    							a.sex, a.name_marga, a.name_real, a.date_birth,
    							b.sex_bebas, b.nama_bebas, b.lahir_bebas				
           	FROM person a, regpatient b
            WHERE b.parent_regpid IS NULL AND a.pid=b.pid 
            		AND b.regpid IN (SELECT x.regpid FROM mcu_firm_d x 
            										WHERE x.mcfid={$param['mcfid']} AND x.mcfdid IN ({$param['mcfdid']}))
            ORDER BY b.regpid";
    $rs = $base->dbquery($sql);

    while(!$rs->EOF) {
    	if($rs->fields['pid']==0) {
    		($rs->fields['sex_bebas']=='m') ? ($sex="L") : ($sex="P");
    		$nama = $rs->fields['nama_bebas'];
    		$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
    	} else {
    		($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
    		$nama = ($rs->fields['name_marga']=='')?  strtoupper($rs->fields['name_real']) : strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];
    		$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
    	}

    	$pekerjaan = ($rs->fields['kd_kerjaan'] != '') ? $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = '".$rs->fields['kd_kerjaan']."'") : '';
    	
    	for($i=1;$i<=$param['numcount'];$i++) {
    		$tpl->assignDynamic('row', array(		
					'VNO_RM'		=> $this->get_medical_record_id($rs->fields['pid']),		
					'NAMA_BARU'	=> $nama.' ('.$sex.')',
					'TGL_LAHIR'	=> $tgl_lhr,
					'RELIGI'		=> $rs->fields['religion'],
					'VWORK'			=> $pekerjaan,
					'ALAMAT'		=> $rs->fields['addr_str1'],		
				));

	    	$tpl->parseConcatDynamic('row');	
    	}
    	
    	$rs->moveNext();
    }

    $tpl->assign(array(
    	'Tutup'=>$base->getLang('tutup'),
    ));
    
		$this->tpl = $tpl;
	}

  function sub_wirstband2($base)
  {
  	if($this->Q['param']!='') return $this->sub_wirstband_from_mcu($base);
  	
	// if($_SESSION['userdata']->pid == 1)
	//$base->db->debug=true;
  	//$tpl = $base->_get_tpl('wirstband2.html');
	$regpid = $this->get_var('regpid');
	$regpid_5 = $this->get_var('regpid');
	// $regpid = 2873;
	// $regpid_5 = 2873;
	$rm = $this->get_var('rm');
	$dept=$this->get_var('dept');
	$gizi = $this->get_var('gizi');
	$from = $this->get_var('from');
	//echo $rm;
	if ($from == 'gelang_bayi')
	{
		$tpl = $base->_get_tpl('wirstband_out_gelang_bayi.html');

		$tpl->assign(array(
			'checked1'	=>	'checked',
			'checked2'	=>	'checked',
			'checked3'	=>	'checked',
			'checked4'	=>	'checked',
			'checked5'	=>	'checked',
			'checked6'	=>	'checked',
			'checked7'	=>	'checked',
			'checked8'	=>	'checked',
			'checked9'	=>	'checked',
			'checked10'	=>	'checked',
			'checked11'	=>	'checked',
			'checked12'	=>	'checked',
		));
	}
	elseif ($rm == 1)
	{
		//$tpl = $base->_get_tpl('wirstband_rm.html');
		//$tpl = $base->_get_tpl('wirstband_out_senam.html');
		$is_gelang = 't';
		$tpl = $base->_get_tpl('wirstband_out_gelang.html');
		//echo "masuk";
			$tpl->assign(array(
				'checked1'	=>	'checked',
				'checked2'	=>	'checked',
				'checked3'	=>	'checked',
				'checked4'	=>	'checked',
				'checked5'	=>	'checked',
				'checked6'	=>	'checked',
				'checked7'	=>	'checked',
				'checked8'	=>	'checked',
				'checked9'	=>	'checked',
				'checked10'	=>	'checked',
				'checked11'	=>	'checked',
				'checked12'	=>	'checked',
			));
	}
	else if ($rm == 2)
	{
        $tpl = $base->_get_tpl('wirstband_rm_cover.html');
        $tpl->assign(array(
			'checked1'	=>	'checked',
			'checked2'	=>	'checked',
			'checked3'	=>	'checked',
			'checked4'	=>	'checked',
			'checked5'	=>	'checked',
			'checked6'	=>	'checked',
			'checked7'	=>	'checked',
			'checked8'	=>	'checked',
			'checked9'	=>	'checked',
			'checked10'	=>	'checked',
			'checked11'	=>	'checked',
			'checked12'	=>	'checked',
		));
  }
  else if($rm == 3)
  {
		$tpl = $base->_get_tpl('wirstband_out_senam.html');
			$tpl->assign(array(
				'checked1'	=>	'checked',
				'checked2'	=>	'checked',
				'checked3'	=>	'checked',
				'checked4'	=>	'checked',
				'checked5'	=>	'checked',
				'checked6'	=>	'checked',
				'checked7'	=>	'checked',
				'checked8'	=>	'checked',
				'checked9'	=>	'checked',
				'checked10'	=>	'checked',
				'checked11'	=>	'checked',
				'checked12'	=>	'checked',
			));
	}
	else if($rm == 212)
  {
		$tpl = $base->_get_tpl('wirstband_mcu.html');
			$tpl->assign(array(
				'checked1'	=>	'checked',
				'checked2'	=>	'checked',
				'checked3'	=>	'checked',
				'checked4'	=>	'checked',
				'checked5'	=>	'checked',
				'checked6'	=>	'checked',
				'checked7'	=>	'checked',
				'checked8'	=>	'checked',
				'checked9'	=>	'checked',
				'checked10'	=>	'checked',
				'checked11'	=>	'checked',
				'checked12'	=>	'checked',
			));
	} else if($rm == 4) {
		// NEW PDF VERSION
		$userInfo = $base->dbQuery("SELECT * FROM person WHERE pid = '{$this->get_var('pid')}'");

		ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(100,50));
			$pdf->AddPage();
			$pdf->SetLeftMargin(10);
			$pdf->SetTopMargin(0);
			$pdf->SetAutoPageBreak(0);
	 		$code=$this->get_medical_record_id($this->get_var('pid'));
		
	 		$gender = (strtolower($userInfo->fields['sex']) == "m") ? "L" : "F";
	 		$alamat = ($this->get_var('pid') == 0) ? $userInfo->fields['alamat_bebas'] : $userInfo->fields['addr_str1'];
	 		$telp_rumah = $userInfo->fields['contact_ph_code'].' '.$userInfo->fields['contact_ph_nr'];
	 		$no_tlp = ($this->get_var('pid') == 0) ? $userInfo->fields['mobile_nr_bebas'] : $userInfo->fields['mobile_nr1'];

	 		if(strlen($alamat) > 41) $alamat = substr($alamat)."...";

			$pdf->SetFont('Arial', 'B', 12);
			$pdf->Cell(0, 0, $userInfo->fields['name_real'], 0,0, "C");
			$pdf->SetX(20);
			$pdf->ln(6);

			$pdf->SetFont('Arial', '', 10);
			$pdf->SetX(20);
			$pdf->Cell(25, 0, "TANGGAL LAHIR", 0,0, "L");
			$pdf->Cell(10, 0, ":", 0,0, "R");
			$pdf->Cell(25, 0, "{$userInfo->fields['date_birth']} / ({$gender})", 0,0, "L");
			$pdf->ln(5);

			$pdf->SetFont('Arial', '', 10);
			$pdf->SetX(20);
			$pdf->Cell(25, 0, "NO RM", 0,0, "L");
			$pdf->Cell(10, 0, ":", 0,0, "R");
			$pdf->Cell(25, 0, "{$code}", 0,0, "L");
			$pdf->ln(5);

			$pdf->SetFont('Arial', '', 10);
			$pdf->Cell(100, 0, "{$alamat}", 0,0, "L");
			$pdf->ln(5);

			$pdf->SetFont('Arial', '', 10);
			$pdf->SetX(20);
			$pdf->Cell(25, 0, "Telp / Hp", 0,0, "L");
			$pdf->Cell(10, 0, ":", 0,0, "R");
			$pdf->Cell(25, 0, "{$telp_rumah} / {$no_tlp}", 0,0, "L");

			$pdf->ln(5);
			$pdf->Code128(30,38,$code,40,5);

			
			$pdf->Output();
			ob_end_flush();





	}
	else
	{
		$cek_pasien="SELECT is_inpatient FROM regpatient WHERE regpid='$regpid_5'";
		$rc=$base->dbquery($cek_pasien);	

	   if($this->get_var('test')=='yes'){
	
			//if($rc->fields[is_inpatient]=='f') {
				$tpl = $base->_get_tpl('wirstband_out_test.html');
				$tpl->assign(array(
					'checked1'	=>	'checked',
					'checked2'	=>	'checked',
					'checked3'	=>	'checked',
					'checked4'	=>	'checked',
					'checked5'	=>	'checked',
					'checked6'	=>	'checked',
					'checked7'	=>	'checked',
					'checked8'	=>	'checked',
					'checked9'	=>	'checked',
					'checked10'	=>	'checked',
					'checked11'	=>	'checked',
					'checked12'	=>	'checked',
				));
				#$tpl = $base->_get_tpl('wirstband2.html');
				
				$tpl->defineDynamicBlock('row');
				$jumlah_label = $base->dbGetOne("select data from configs_rs where confname='default_print_label_out'");
				if($jumlah_label>0)
					for($i=1;$i<=$jumlah_label;$i++)
						$tpl->parseConcatDynamic('row');
				else
					$tpl->assign('row', '');
		}else if($gizi=='t'){
        if($_SESSION['userdata']->pid!='1')die('undercontruction');
        //die('undercontruction');
        if($gizi_biasa=='t')
            $tpl = $base->_get_tpl('wirstband_gizi_biasa.html');
        else
            $tpl = $base->_get_tpl('wirstband_gizi.html');
            
        $tpl->assign(array(
        	'checked1'	=>	'checked',
        	'checked2'	=>	'checked',
        	'checked3'	=>	'checked',
        	'checked4'	=>	'checked',
        	'checked5'	=>	'checked',
        	'checked6'	=>	'checked',
        	'checked7'	=>	'checked',
        	'checked8'	=>	'checked',
        	'checked9'	=>	'checked',
        	'checked10'	=>	'checked',
        	'checked11'	=>	'checked',
        	'checked12'	=>	'checked',
        ));
        
        $tpl->defineDynamicBlock(array('row1','row2','row3'));
        //$jumlah_label = $base->dbGetOne("select data from configs_rs where confname='default_print_label_out'");
        $jumlah_label = 4;
        if($jumlah_label>0) {
	        	for($i=1;$i<=$jumlah_label;$i++) {
	        		$tpl->parseConcatDynamic('row1');
	        		$tpl->parseConcatDynamic('row2');
	                $tpl->parseConcatDynamic('row3');
	        	}
	        } else {
	        	$tpl->assign('row1', '');
	        	$tpl->assign('row2', '');
	            $tpl->assign('row3', '');
	        }
    	}
    	else{	
		
		if($rc->fields[is_inpatient]=='f') {
			// $tpl = $base->_get_tpl('wirstband_out.html');		
			$tpl = $base->_get_tpl('wirstband_out_new.html');		
			// $ini_label = 't';
			$tpl->assign(array(
				'checked1'	=>	'checked',
				'checked2'	=>	'checked',
				'checked3'	=>	'checked',
				'checked4'	=>	'checked',
				'checked5'	=>	'checked',
				'checked6'	=>	'checked',
				'checked7'	=>	'checked',
				'checked8'	=>	'checked',
				'checked9'	=>	'checked',
				'checked10'	=>	'checked',
				'checked11'	=>	'checked',
				'checked12'	=>	'checked',
			));
			#$tpl = $base->_get_tpl('wirstband2.html');
			
			$tpl->defineDynamicBlock('row');
			$jumlah_label = $base->dbGetOne("select data from configs_rs where confname='default_print_label_out'");
			if($jumlah_label>0)
				for($i=1;$i<=$jumlah_label;$i++)
					$tpl->parseConcatDynamic('row');
			else
				$tpl->assign('row', '');
			
		} else {
			//$tpl = $base->_get_tpl('wirstband_in.html');
			$tpl = $base->_get_tpl('wirstband_inap.html');
			
            // $tpl = $base->_get_tpl('wirstband_in_out.html');
			$tpl->assign(array(
				'checked1'	=>	'checked',
				'checked2'	=>	'checked',
				'checked3'	=>	'checked',
				'checked4'	=>	'checked',
				'checked5'	=>	'checked',
				'checked6'	=>	'checked',
				'checked7'	=>	'checked',
				'checked8'	=>	'checked',
				'checked9'	=>	'checked',
				'checked10'	=>	'checked',
				'checked11'	=>	'checked',
				'checked12'	=>	'checked',
			));
			#$tpl = $base->_get_tpl('wirstband_out.html');
			
			$sqk = "SELECT a.class_name, a.bed_prefix,a.room_prefix, a.hcid
							FROM vhotel_allbed a, regpatient b 
							WHERE a.hbid = b.current_bed_nr AND b.regpid = $regpid";
			$rk = $base->dbQuery($sqk);				
			$kelas = $rk->fields['class_name'];
			$kamar = $rk->fields['room_prefix'].' - '. $rk->fields['bed_prefix'];
			// $dept .= ' : '.$kelas.' - '.$kamar;
			$dept .= ' : '.$kamar;
			
			$tpl->defineDynamicBlock('row');
			$jumlah_label = $base->dbGetOne("select data from configs_rs where confname='default_print_label_in'");
			if($jumlah_label>0)
				for($i=1;$i<=$jumlah_label;$i++)
					$tpl->parseConcatDynamic('row');
			else
				$tpl->assign('row', '');
		}
	   }

	}
	$d = new dateparse;
	//$pid_3 = preg_replace("/\D/","",$this->Q['pid']);

	$sql = "SELECT
              	a.*,b.*,AGE(CASE WHEN b.pid = 0 THEN b.lahir_bebas ELSE a.date_birth END) AS um, a.date_birth,
              	DATE_PART('year',AGE(a.date_birth)) as umr_short,
              	DATE_PART('year',AGE(b.lahir_bebas)) as umr_short_otc
				,AGE(b.lahir_bebas) AS um_bebas, COALESCE(b.ifirm_id,0) as ifirm
           	FROM person a,regpatient b
            	WHERE
		b.regpid='{$regpid}' AND
                b.parent_regpid IS NULL AND
                a.pid=b.pid
	";
	if($rm == 212)
	$sql = "SELECT
              	a.*,b.*,AGE(CASE WHEN b.pid = 0 THEN b.lahir_bebas ELSE a.date_birth END) AS um, a.date_birth,
              	DATE_PART('year',AGE(a.date_birth)) as umr_short,
              	DATE_PART('year',AGE(b.lahir_bebas)) as umr_short_otc
				,AGE(b.lahir_bebas) AS um_bebas, COALESCE(b.ifirm_id,0) as ifirm
				, d.paket_name
           	FROM person a,regpatient b LEFT JOIN mcu_pasien c ON c.regpid=b.regpid LEFT JOIN mcu_paket d ON d.mpid = c.mpid
            	WHERE
		b.regpid='{$regpid}' AND
                b.parent_regpid IS NULL AND
                a.pid=b.pid
	";	
	$rs = $base->dbQuery($sql);
	
	$pid= @intval($rs->fields['pid']);
	
	#($rs->fields['sex']=='m') ? ($tn_ny="TN") : ($tn_ny="NY");
	#($rs->fields['sex']=='m') ? ($sex="LAKI-LAKI") : ($sex="PEREMPUAN");
	#($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
	$regpid=$this->get_admit_id($rs->fields['regpid']);
	$tn_ny=$rs->fields['title'];
	
	if($pid==0){
		($rs->fields['sex_bebas']=='m') ? ($sex="L") : ($sex="P");
		$nama = $rs->fields['nama_bebas'];
		$ktp = $rs->fields['no_ktp'];
		$umur = @intval(date("Y"))-@intval(substr($rs->fields['lahir_bebas'],0,4));
		$umr_2 = str_replace("years","Thn",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['um_bebas'])));
		$umur_short = ($pid==0) ? $rs->fields['umr_short_otc'] : $rs->fields['umr_short'];
		$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
		$tgl_lhr_lengkap = date('d - F - Y',strtotime($rs->fields['lahir_bebas']));
		$no_telp_rumah = $rs->fields['contact_ph_code'].' '.$rs->fields['contact_ph_nr'];
		$no_telp = $rs->fields['mobile_nr_bebas'];
		$alamat = $rs->fields['alamat_bebas'];
	}
	else{
		($rs->fields['sex']=='m') ? ($sex="L") : ($sex="P");
        ($rs->fields['sex']=='m') ? ($sex2="LAKI-LAKI") : ($sex2="PEREMPUAN");
		$ktp=$rs->fields['no_ktp'];
	//	$nama = ($rs->fields['name_marga']=='')?  strtoupper($rs->fields['name_real']) : strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];
		//		$nama = strtoupper($rs->fields['nama_real']);
		$nama = ($rs->fields['name_marga']=='')?  strtoupper($rs->fields['name_real']).', '.$tn_ny : strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];

		$nama_kecil = ($rs->fields['name_nick']!= '' ) ? $rs->fields['name_nick'] : $rs->fields['name_real'];
		$umur = @intval(date("Y")) - @intval(substr($rs->fields['date_birth'],0,4));
		$umr_2 = str_replace("years","Th",str_replace("mons","Bln",str_replace("days","Hr",$rs->fields['um']))); 
		$umur_short = ($pid==0) ? $rs->fields['umr_short_otc'] : $rs->fields['umr_short'];

		$tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
		// $tgl_lhr_lengkap = date('d - F - Y',strtotime($rs->fields['date_birth']));
		$tgl_lhr_lengkap = date('d/m/Y',strtotime($rs->fields['date_birth']));
		$tgl_lhr_lengkap .= ' ('.$base->dbGetOne("SELECT get_age_tera('{$rs->fields['date_birth']}'::date, 3)").')';

		$no_telp = $rs->fields['mobile_nr1'];
		$alamat = $rs->fields['addr_str1'];
		$no_telp_rumah = $rs->fields['contact_ph_code'].' '.$rs->fields['contact_ph_nr'];
		//if ($pid=='15377') $umr_2 = '10 Thn 1 Bln 21 Hari';
	}
			
	//$umr_3=substr($umr_2,0);
	//$umr_8=str_replace(' -',' ',$umr_3);
	//echo "u3 = ".$umr_3."<br>";
	$umr_8=$umr_2;
	// $reg_date = $d->dbtstamp2string($rs->fields['reg_date']);
	$reg_date = date('d/m/Y H:i', strtotime($rs->fields['reg_date']));
	if ($rs->fields['doctor_id']!='') $dok=$base->dbgetOne("select name_real from person where pid=".$rs->fields['doctor_id']);
		
	$sq="SELECT A.current_bed_nr FROM regpatient A WHERE A.regpid='{$regpid_5}'";
	$rq=$base->dbquery($sq);
	//die($sq);
	if($rq->fields['current_bed_nr']!='')
	{
		$hbid=$rq->fields['current_bed_nr'];
		$sq="SELECT A.hrid,A.bed_prefix FROM hotel_bed A WHERE A.hbid='$hbid'";
		$rq=$base->dbquery($sq);
		
		$bed=$rq->fields['bed_prefix'];
		$hrid=$rq->fields['hrid'];
		$sq2="SELECT A.room_location,A.room_nr,A.hcid FROM hotel_room A WHERE A.hrid='$hrid'";		
		$rq2=$base->dbquery($sq2);
		
		$room=$rq2->fields['room_location'].' / '.$rq2->fields['room_nr'];
		$hcid=$rq2->fields['hcid'];
		$sq3="SELECT A.class_name FROM hotel_class A WHERE A.hcid='$hcid'";
		$rq3=$base->dbquery($sq3);			
		$kelas=$rq3->fields['class_name'];		
		$KET=$kelas . '/' . $room . '/' . $bed;
		//$KET=$bed .'/'.$room ;
	}
	
	$regpid = $this->get_admit_id(@intval($rs->fields['regpid']));
	$ktp_22=(empty($ktp))?'-':$ktp;
	$ket_22=(empty($KET))?'-':$KET;
	$ifirm = $rs->fields['ifirm'];
	
	if ($ifirm == 0) 
	{
		$asuransi ='Umum';
	}
	else
	{
		$asuransi = $base->dbGetOne("select ifirm_name from insurance_firm where ifirm_id=".$ifirm);
	}

//	$nama = (strlen($nama) < 15) ? $nama : substr($nama, 0, 26);
//	$dok= (strlen($dok) < 15) ? $dok : substr($dok, 0, 25);
	srand(time());
	$rnd = rand(0,1000);
	
	if($rs->fields['ph_code'] == '-')  $phone = $rs->fields['mobile_nr'];
	else $phone = $rs->fields['ph_code'] . ' ' . $rs->fields['ph_nr'];
	
	// cek bayi
	$is_bayi = $base->dbgetone("SELECT child_regpid FROM mom_child WHERE child_regpid = ".$regpid_5);
	if($is_bayi > 0) // jika bayi pake tanggal lahir
	{
		$myjenistgl = 'Tgl. Lahir ';
		$mytgl = $rs->fields['date_birth'];
		$myjam = $rs->fields['date_birth'].' '.$rs->fields['time_birth'];
	}
	else
	{
		$myjenistgl = 'Tgl. Reg. ';
		$mytgltmp = explode(" ",$rs->fields['reg_date']);
		$mytgl = $mytgltmp[0];
		$myjam = $rs->fields['reg_date'];
	}
	//$sex = ($rm == 2)? $sex2 : $sex;
	
	$usia = $base->dbGetOne("SELECT EXTRACT(YEAR FROM INTERVAL '{$rs->fields['um']}')");
	if  ( @intval($usia) == 0 ) {
		$usia = $base->dbGetOne("SELECT EXTRACT(MONTH FROM INTERVAL '{$rs->fields['um']}')");
		if  ( @intval($usia) == 0 ) {
			$usia = $base->dbGetOne("SELECT EXTRACT(DAY FROM INTERVAL '{$rs->fields['um']}')");		
			$usia .= ' hari';
		} else {
			$usia .= ' bln';		
		}
	} else {
		$usia .= ' Th';
	}

  #$pekerjaan = ($rs->fields['kd_kerjaan'] != '') ? $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = '".$rs->fields['kd_kerjaan']."'") : '';

  $kd_kerjaan = array(
    ''    => '',
    'K01' => 'Pelajar / Mahasiswa',
    'K02' => 'Akademik / Pengajar',
    'K11' => 'Ibu Rumah Tangga',
    'K03' => 'Karyawan Swasta',
    'K09' => 'Tidak Bekerja',
    'K10' => 'Lain-Lain',
    'K05' => 'Pemerintahan / Militer',
    'K08' => 'Karyawan BUMN',
    'K07' => 'Profesional (dokter, pengacara, dll)',
    'K06' => 'Pensiunan',
    'K04' => 'Wiraswasta',
  );

  if ( intval($rs->fields['kd_kerjaan']) )
  {
    $pekerjaan = $base->dbGetOne("SELECT pekerjaan from pekerjaan where id_job = '".$rs->fields['kd_kerjaan']."'");
  }
  else
  {
    $pekerjaan = $kd_kerjaan[$rs->fields['kd_kerjaan']];
  }
	
			$this->info_rs($base,$tpl);

	$kd_reg = $regpid_5 ? $base->dbGetOne("SELECT kode_reg FROM regpatient WHERE regpid = ".$regpid_5) : '';
	$no_reg = $regpid_5 ? $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$regpid_5) : '';
  $nama_otc = $regpid_5 ? $base->dbGetOne("SELECT nama_bebas FROM regpatient WHERE regpid = ".$regpid_5) : '';

  	//B: Print PDF Gelang Pasien
	if($is_gelang=='t') {
		$data_ser['VNAMA'] = $nama;
		$data_ser['VNO_RM'] = $this->get_medical_record_id($pid);
		$data_ser['TGL_LHR2'] = date('d-M-Y', strtotime($rs->fields['date_birth']));
		$data_ser['JKELAMIN'] = $sex;
		$data_ser['VREG_DATE'] = $d->dbtstamp2stringina($rs->fields['reg_date']);
		$data_ser['UMUR2'] = $umr_8;
		$data_ser['PID'] = $pid;
		// LoadClass('modules.person.patient');
		$patient_module = new Patient($base);
		$data = serialize($data_ser);

		$print_pdf = $patient_module->sub_data_printout($base,'gelang_pasien',$data);
		return $print_pdf;
	}
	//E: Print PDF Gelang Pasien

	//B: Print PDF Label RM
	// if($ini_label=='t') {
	// 	$data_ser['VNAMA'] = $nama;
	// 	$data_ser['VNO_RM'] = $this->get_medical_record_id($pid);
	// 	$data_ser['TGL_LHR2'] = date('d-M-Y', strtotime($rs->fields['date_birth']));
	// 	$data_ser['JKELAMIN'] = $sex;
	// 	$data_ser['VREG_DATE'] = $d->dbtstamp2stringina($rs->fields['reg_date']);
	// 	$data_ser['UMUR2'] = $umr_8;
	// 	$data_ser['PID'] = $pid;
	// 	// LoadClass('modules.person.patient');
	// 	$patient_module = new Patient($base);
	// 	$data = serialize($data_ser);

	// 	$print_pdf = $patient_module->sub_data_printout($base,'label_rm',$data);
	// 	return $print_pdf;
	// }
	//E: Print PDF Label RM
	
	$tpl->assign(array(
		//'VNO_RM' => '<font style="font-size: 11px; font-weight:bold;">MRN : ' . $this->get_medical_record_id($pid) . '</font>',
		
    	'RM'    => str_pad($pid, 8, "0", STR_PAD_LEFT),
			'NO_REG' => $kd_reg.'#'.$no_reg,
    	'RM2'		=> $pid == 0 ? $no_reg : str_pad($pid, 8, "0", STR_PAD_LEFT),
		'VNO_RM' => $rm == 212 ? ($pid==0 ? $this->get_medical_record_id($pid) . ' - ' . $nama : $this->get_medical_record_id($pid)) : $this->get_medical_record_id($pid),
		// 'NAMA'    => $nama.', '.$tn_ny.' ('.$sex.')',
		'NAMA'    => $nama.' ('.$sex.')',
		'NAMA_OTC'    => $nama_otc,
		'DISP_OTC'    => $pid == 0 ? 'none' : '',
		'DISP_RM'    	=> $pid == 0 ? '' : 'none',
		'NAMA_LENGKAP'    => ($from == "" && $rm == "") ? substr($nama_kecil, 0,14)."... ".$tn_ny : $nama_kecil." ".$tn_ny,
		'NAMA_BARU'=> $nama.' ('.$sex.')',
		'UMUR'	 => $tgl_lhr.' ('.$umr_8.')' ,
		'UMUR2' => $umr_8,
		// 'UMUR_SHORT'=> $umur_short.' Th',
		'UMUR_SHORT'=> $umr_2,
		'RELIGI'=> $rs->fields['religion'],
		'JKELAMIN'=> $sex,
		//'ASURANSI'	 => $asuransi.' / '. $ket_22,
        'ASURANSI'	 => $asuransi,
		//'KTP'		=> '<font  style="font-size: 10px">'.$base->getLang('No Registrasi').' : ' . $regpid . '</font>',
		'KET'		=> $ket_22 ,
		'ALAMAT'		=> $rs->fields['addr_str1'],
		'KECAMATAN'		=> $rs->fields['kecamatan']. ' / ' . $phone,
		'REG'	 => $reg_date,
		'DOK'		=> $dok,
		'Tutup'=>$base->getLang('tutup'),
		'PID' =>$pid,
		'RND'=>$rnd,
		'REG_DATE' => $rs->fields['reg_date'],
		'JENISTGL'	=> $myjenistgl,
		'TGL'	=> $d->iddate2isodate($mytgl),
		'JAM'	=> $d->dbtstamp2stringtime($myjam),
		'SID'=>MYSID,
		'VNOTELP'	=> $no_telp,
		'VALAMAT'	=> $alamat,
		'VNOTELP_RUMAH'	=> $no_telp_rumah,
		'VNO_REG'		=> ($this->get_var('regpid')) ? $base->dbgetone("SELECT no_reg FROM regpatient WHERE regpid = '".$this->get_var('regpid')."'") : '',
        'VDEPT'			=> $dept,
		'VNAMA'			=> $nama,
        'TGL_LAHIR'			=> $tgl_lhr,
        'USIA'			=> $usia,
        'KELAS' => $ket_22 ,
        'TGL_LHR2' => date('d-M-Y', strtotime($rs->fields['date_birth'])) ,
        'TGL_LAHIR_LENGKAP'=> $tgl_lhr_lengkap,
        'VWORK'=> $pekerjaan,
        'VTMP_LAHIR'=> $rs->fields['birth_place'],
		'paket_name'=> $rs->fields['paket_name'],
	));

	$this->tpl = $tpl;
  }
	
  function sub_print_wirstband($base)/*{{{*/
	{
		$d = new dateparse;
    	$tpl = $base->_get_tpl('wirstband.html');
		$tpl->defineDynamicBlock('row');
   	 	$jml=$this->get_var('jml',1);
		
		//assign static
		$tpl->assign(array(
					'NO_REG' => $base->getLang('NO.REG '),
					'NO_RM' => $base->getLang('NO.RM '),
					'TGL_LHR' => $base->getLang('TGL.LHR')
					));
		$regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);
		
    $sql = "SELECT 
              a.*,b.*
            FROM person a,regpatient b
            WHERE 
							b.regpid='{$regpid}' AND
							b.parent_regpid IS NULL AND
							a.pid=b.pid
							";
    $rs = $base->dbquery($sql);
    $pid= @intval($rs->fields['pid']);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }
		($rs->fields['sex']=='m') ? ($tn_ny="TN") : ($tn_ny="NY");
		($rs->fields['sex']=='m') ? ($sex="LAKI-LAKI") : ($sex="PEREMPUAN");
		$regpid=$this->get_admit_id($rs->fields['regpid']);
		if($pid==0)
		{
			$nama = $rs->fields['nama_bebas'];
			$umur = @intval(date("Y"))-@intval(substr($rs->fields['lahir_bebas'],0,4));
			$tgl_lhr = $d->dbtstamp2string($rs->fields['lahir_bebas']);
		}
		else
		{
			$nama = strtoupper($rs->fields['name_real']).' '.$rs->fields['name_marga'];
			$umur = @intval(date("Y"))-@intval(substr($rs->fields['date_birth'],0,4));
	        $tgl_lhr = $d->dbtstamp2string($rs->fields['date_birth']);
		}
    
    $rnd = rand(0,1000);
    for($i=0;$i<$jml;$i++)
    {
      $tpl->assignDynamic('row',array(
            'VNO_REG' => substr($regpid,0,2)."-".substr($regpid,2,2)."-".substr($regpid,4,2),
            'VTGL_LHR'  => $tgl_lhr,
            'PID'  => $pid,
            'SID'  => MYSID,
            'RND'  => $rnd,
            'VNO_RM' => $this->get_medical_record_id($rs->fields['pid']),
            'NAMA'    => $nama.', '.$tn_ny,        
            'KELAMIN'	=> $sex,
            'UMUR'	=> $umur,
            'TN_NY'	=> strtoupper($tn_ny),
            'NO_REG' => $base->getLang('NO.REG '),
            'NO_RM' => $base->getLang('NO.RM '),
            'TGL_LHR' => $base->getLang('TGL.LHR'),
            'ADDR_STR' => $rs->fields['addr_str'],
            'TELP' => $rs->fields['ph_code'].' '.$rs->fields['ph_nr'],
            'HP'        => ($rs->fields['mobile_nr']=='')?'':'HP : ',
            'MOBILE_NR' => ($rs->fields['mobile_nr']=='')?'':$rs->fields['mobile_nr'],
            'TR'=>($i%2==0)?'<tr><td>&nbsp;</td></tr>':'',
            ));
      $tpl->parseConcatDynamic('row');
    }
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_print_reg_penomoran($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('register_penomoran_print.html');
		$tpl->defineDynamicBlock('row');
		
        $company =  $base->dbGetOne("select data from configs where confname='company_name'");
        $address =  $base->dbGetOne("select data from configs where confname='company_address'");
        $phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
        $city    =  $base->dbGetOne("select data from configs where confname='city'");
        $provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
        $company_sort = $base->dbGetOne("select data from configs where confname='company_name_sort'");

        $tpl->assign(array(
            'VCOMPANY'  => $base->getLang($company),
            'VADDRESS'  => $base->getLang($address),
            'PHONEFAX'  => $base->getLang('Phone/Fax'),
            'VPHONE'    => $phone,
            'VCITY'     => $city,
            'VPROV'     => $base->getLang($provinsi),
            'HOSPITAL'  => $company_sort
        ));

        $dt = new dateparse;
		
		$tgl_reg=$this->get_var('tgl_reg');		
		//sql
		$sql = "SELECT pid,name_real,is_born_here,name_marga,name_family,date_birth,sex
                                FROM person
                WHERE is_doctor='f' AND is_nurse='f' AND is_emp='f' AND date(create_time) = date('$tgl_reg') ORDER BY PID ASC";

		$rs = $base->dbquery($sql);
		$no = 1;
		while (!$rs->EOF)
		{
			$pid = $rs->fields['pid'];
			//utk regpatient
			$sql = "SELECT regpid,reg_date,doctor_id FROM regpatient WHERE pid=$pid ORDER BY regpid";
			$rs_regpid = $base->dbquery($sql);
			if (!$rs_regpid->EOF)
			{
				$regpid = $rs_regpid->fields['regpid'];
				$tgl_kunj=$dt->dbtstamp2string($rs_regpid->fields['reg_date']);
				$pid_doc=$rs_regpid->fields['doctor_id'];
				if ($pid_doc)
				{
					//sql dokter
					$sql = "SELECT a.name_real,b.short_id,b.ir_code FROM person a,emp b WHERE (a.pid=$pid_doc AND b.pid=$pid_doc)";
					
					$rs_doc = $base->dbquery($sql);
					$dokter = $rs_doc->fields['short_id'].'. '.$rs_doc->fields['name_real'].' '.$rs_doc->fields['ir_code'];
				}
			}
			$tpl->assignDynamic('row',array(
						'VNO'	=>	$no,
						'VRM'	=>	$this->get_medical_record_id($rs->fields['pid']),
						'VNM_REAL'	=>	ucwords($rs->fields['name_real'].' '.$rs->fields['name_marga']),
						'VNM_FML'	=>	ucwords($rs->fields['name_family']),
						'VIN_HOSPITAL'	=>	($rs->fields['is_born_here']=='t')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
						'VEX_HOSPITAL'	=>	($rs->fields['is_born_here']=='f')?$dt->dbtstamp2string($rs->fields['date_birth']):'',
						'VDOKTER'	=>	ucwords($dokter),
						'VTGL_KUNJUNG1'	=>	$tgl_kunj,
						'VSEX'    => $this->get_sex_image($rs->fields['sex']),
						'SEX'      => $base->getLang($this->get_sex($rs->fields['sex']))
						));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
			$no++;
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

	function post_string_tracer ($base, $html, $ip_tracer, $printer_name, $name_pc, $pass_pc, $pid = 0) /*{{{*/
	{
    	$html = str_replace("\n", " ", $html);
    	$html = str_replace(" ", "", $html);

    	$md = sprintf('http://192.168.0.13:5600/omni_new/direct_print/print_tracer.php?tracer=%s&printer_name=%s&name_pc=%s&pass_pc=%s&ip_tracer=%s', $html, $printer_name, $name_pc, $pass_pc, $ip_tracer);
    	// $cmd = sprintf('/usr/bin/wget -t2 --connect-timeout=2 -q -O /dev/null http://192.168.13.5600/print.php?tracer=%s"', $html);

    	$a = array();
    	$ret = 0;
    	@exec($cmd, $a, $ret);
  	} /*}}}*/

  	function print_string ($base, $txt, $pid = 0, $tanda) /*{{{*/
  	{
	    // $fname = $base->kcfg['tmp_dir'] . "/tm_" . time() . "_" . rand(1, 10).".txt";
	    $fname = @tempnam($base->kcfg['tmp_dir'], "tm");

	    $fp = @fopen($fname, "w");
	    if (!$fp) return;

	    @fwrite($fp,$txt ,strlen ($txt));
	    @fclose($fp);

		// die($fname);

		$checktracer = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
		if ($checktracer == 't')
		{
			/*
			$tracer1 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_tracer_cmd'");
			$tracer2 = $base->kcfg['print_tracer_cmd'];
			*/

			$ip_tracer = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tracer_ip_medrec'");
			$printer_name = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tracer_printer_name_medrec'");
			$name_pc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tracer_pc_name_medrec'");
			$pass_pc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tracer_pc_pass_medrec'");

			$tracer3 = "cat %s|smbclient //$ip_tracer/$printer_name -U $name_pc -c 'print -' ";

			// return $this->post_string_tracer($base, urlencode($txt), $ip_tracer, $printer_name, $name_pc, $pass_pc, $pid = 0);

			// $tracer = str_replace("\'", "'", $tracer);
			$cmd = sprintf($tracer3, $fname);

			if ($tanda == 'B')
			{
				// $cmd = sprintf($tracer1, $fname);
				$cmd = "";
			} else $cmd = sprintf($tracer3, $fname);
		} else $cmd = '';

	    // $cmd = sprintf($base->kcfg['print_tracer_cmd'], $fname);
	    $a = array();
	    $ret = 0;

	    /*
		if ($_SESSION['userdata']->pid == 1)
		{
			var_dump($cmd);
			var_dump(@exec($cmd, $a, $ret));
			var_dump(@unlink($fname));
			die();
		}
		*/

	    @exec($cmd, $a, $ret);
	    @unlink($fname);

	    /*
		print_r($a);
		print_r($ret);
		exit;
		*/
  	} /*}}}*/

  function print_string_new($base,$txt,$pid=0,$tanda)/*{{{*/
        {

//              die('tess');
                $checktracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
//                if ($checktracer=='t'){

                        $ip_tracer              = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tracer_ip_medrec'");
                        $tracer_xampp   = "curl --connect-timeout 5 --max-time 5 --request GET 'http://".$ip_tracer."/print_tracer/print_tracer.php?%s' >/dev/null";
                        $tracer_xampp2  = "curl --connect-timeout 5 --max-time 5 --request GET 'http://".$ip_tracer."/print_tracer/print_tracer.php?%s' >/dev/null";


     //                 echo $tracer_xampp.'<br>'.$txt;
//                      die();


                        // 2 kali print
                        /* $i=1;
                         while($i<=2) {
                                $tracernew[$i]    = "curl --request GET 'http://".$ip_tracer."/print_tracer.php?%s' >/dev/null";
                                // $tracer_xampp        = "curl --request GET 'http://".$ip_tracer."/print_tracer.php?%s' >/dev/null";
                                $i++;
                         }*/

                       $text_tracer= str_replace(" ","^^^",$txt);

//                      if($this->S['userdata']->pid==1)die($tracer_xampp.$text_tracer);
                       if ($tanda=='B') {
                                $cmd = sprintf($tracer_xampp,$text_tracer); #meh ngeprint pasien baru ge by cv
                                $cmd2 = sprintf($tracer_xampp2,$text_tracer); #meh ngeprint pasien baru ge by cv
                        } else {
                                $cmd = sprintf($tracer_xampp,$text_tracer);
                                $cmd2 = sprintf($tracer_xampp2,$text_tracer);
                                // die($cmd);
                        }
                         //$jumlah_print = 1;//$base->dbGetOne("select data from configs_rs where confname='default_print_tracer_xampp'");
                if($jumlah_print > 0){
                        $a = array();
                $ret = 0;
                        for($i=1;$i<=$jumlah_print;$i++) {
                                @exec($cmd,$a,$ret);
                        }
                }
       //         echo $cmd;

        }/*}}}*/


  function post_string_resep($base,$txt,$pid=0)/*{{{*/
  {
    $txt= str_replace("<br>","\n",$txt);
    $txt= str_replace("&nbsp;"," ",$txt);

    $fname = @tempnam($base->kcfg['tmp_dir'],"tm");

    $fp = @fopen($fname,"w");
    if (!$fp) return;
    @fwrite($fp,$txt,strlen($txt));
    @fclose($fp);
    $cmd = sprintf($base->kcfg['print_tracer_resep_cmd'],$fname);
//die($cmd);
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
    @unlink($fname);
//              print_r($a);            print_r($ret);          exit;
  }/*}}}*/


  function post_string($base,$html,$pid=0)/*{{{*/
  {	
    //$html= urlencode($html);
    $html= $html;
	/*$checktracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
	//echo $checktracer;
	if ($checktracer=='t'){
		$tracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'print_tracer_cmd'");
		$tracer = str_replace("\'","'",$tracer);
    	$cmd = sprintf($tracer,$html);
		//$cmd = sprintf($base->kcfg['print_tracer_cmd'],$html);
	}else {
		$cmd='';	
	}*/
    $cmd = sprintf($base->kcfg['print_tracer_cmd'],$html);
    die($cmd."sedang test tracer");
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
  }/*}}}*/
	
	function post_string_label($base,$html,$pid=0)/*{{{*/
  {	
    $html= $html;
	$checktracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
	//echo $checktracer;
	if ($checktracer=='t'){
		
		$tracer = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'print_tracer_cmd'");
		$tracer = str_replace("\'","'",$tracer);
    	$cmd = sprintf($tracer,$html);
		
		//$cmd = sprintf($base->kcfg['print_tracer_cmd'],$html);
	}else {
		$cmd='';	
	}
    //$cmd = sprintf($base->kcfg['print_tracer_label_cmd'],$html);
		
		//die($html);
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
  }/*}}}*/
	
	function post_string_resep_old($base,$html,$pid=0)/*{{{*/
  {	
   // $html= urlencode($html);
    /////$html= str_replace("\n"," ",$html);
    ////$html= str_replace(" ","",$html);

echo "<pre>$html</pre>";

    $fname = @tempnam($base->kcfg['tmp_dir'],"tm");

    $fp = @fopen($fname,"w");
    if (!$fp) return;
    @fwrite($fp,$txt,strlen($html));
    @fclose($fp);


    $cmd = sprintf($base->kcfg['print_tracer_resep_cmd'],$fname);
die($cmd);
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
  }/*}}}*/

function post_string_resep_ri($base,$html,$pid=0)/*{{{*/
  {	
    //$html= urlencode($html);
    $html= str_replace("\n"," ",$html);
    $html= str_replace(" ","",$html);
    $cmd = sprintf($base->kcfg['print_tracer_resep_ri_cmd'],$html);
//die($cmd);
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
  }/*}}}*/
 
 function post_string_resep_re($base,$html)/*{{{*/
  {
    //$html= urlencode($html);
    $html= str_replace("\n"," ",$html);
    $html= str_replace(" ","",$html);
    $cmd = sprintf($base->kcfg['print_resep_elektronik_rj'],$html);
    //if($_SESSION['userdata']->pid=='1')die($cmd);
    $a = array();
    $ret = 0;
    @exec($cmd,$a,$ret);
  }/*}}}*/

   function sub_formulir_jaminan_pdf ($base) /*{{{*/
        {
                LoadClass("fpdf");
        //$pdf = new FPDF('P', 'mm', 'A5');
        $pdf = new FPDF('P', 'mm', array(210,250));

        $dp = New DateParse;
            $regpid = $this->get_var('regpid', 0);
            $datenow = date('Y-m-d');
            $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
            //$this->_infors($base, $tpl);

            $sql = "SELECT a.no_reg, (CASE WHEN a.ifirm_id = $ifirm_bpjs THEN a.no_sep ELSE a.nopeg END) AS no_kartu,
                                (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS nama_pasien, a.pid, c.ifirm_name,
                                a.bagian, c.description AS ket_other
                        FROM regpatient a
                        INNER JOIN person b ON b.pid = a.pid
                        INNER JOIN insurance_firm c ON c.ifirm_id = a.ifirm_id
                        WHERE a.regpid = ".$regpid;
            $rs = $base->dbQuery($sql);

        $pdf->AddPage();

        $pdf->ln(0);
        $pdf->Cell(-9,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(90,0,'Dicetak Oleh : '.ucfirst(strtolower($_SESSION['userdata']->real_name)));
                $pdf->Cell(350,0,'Halaman : 1');

                $pdf->ln(1);
                $pdf->Cell(-9,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(115,7,'Hari, Tanggal : '.$dp->dbtstamp2stringina($datenow).' Jam : ' . date('H:i'));

                $pdf->ln(1);
                $pdf->Cell(-9,0,'');
                $pdf->SetFont('Arial','B',10);
                $pdf->Cell(115,18,'Formulir Penerimaan Pasien Jaminan Perusahaan / Asuransi ');

                $pdf->ln(1);
                $pdf->Cell(-9,0,'');
                $pdf->Cell(115,18,'______________________________________________________');

                $pdf->ln();
        $pdf->Cell(-9,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(45,0,'No. Registrasi');
                $pdf->Cell(2,0,':');
                $pdf->Cell(10,0, $rs->fields['no_reg']);

                $pdf->ln(3);
        $pdf->Cell(-9,3,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(45,3,'NIP / No. Polis / No. Peserta');
                $pdf->Cell(2,3,':');
                $pdf->Cell(10,3, $rs->fields['no_kartu']);

                $pdf->ln(8);
        $pdf->Cell(-9,1,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,1,'Nama Pasien');
                $pdf->Cell(2,1,':');
                $pdf->Cell(10,1, $rs->fields['nama_pasien']);

                $pdf->ln(3);
        $pdf->Cell(-9,3,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,3,'No. Rekam Medis');
                $pdf->Cell(2,3,':');
                $pdf->Cell(10,3, $this->get_medical_record_id($rs->fields['pid']));

                $pdf->ln(3);
        $pdf->Cell(-9,5,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,5,'Perusahaan / Asuransi');
                $pdf->Cell(2,5,':');
                $pdf->Cell(10,5, $rs->fields['ifirm_name']);

                $pdf->ln(10);
        $pdf->Cell(-9,10,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,1,'Keterangan');
                $pdf->Cell(2,1,':');

                $pdf->ln(3);
        $pdf->Cell(-9,10,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,3,'** Pasien harus bertanggung jawab untuk seluruh total biaya & pembayaran');

                $pdf->ln(1);
        $pdf->Cell(-9,10,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,8,'setiap perawatan dan pemeriksaan, kecuali biaya tersebut ditanggung oleh');

                $pdf->ln(1);
        $pdf->Cell(-9,13,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,13,'Perusahaan / Asuransi **');

                $pdf->ln(6);
        $pdf->Cell(-9,18,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,18,'Status Jaminan');
                $pdf->Cell(2,18,':');
                $pdf->Cell(10,18, '');

                $pdf->ln(1);
        $pdf->Cell(-9,24,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,24,'Konfirmasi');
                $pdf->Cell(2,24,':');
                $pdf->Cell(10,24, 'Ya / Tidak');

                $pdf->ln(1);
        $pdf->Cell(-9,30,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,30,'Bagian');
                $pdf->Cell(2,30,':');
                $pdf->Cell(10,30, $rs->fields['bagian']);

                $pdf->ln(1);
        $pdf->Cell(-9,36,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,36,'Jam');
                $pdf->Cell(2,36,':');
                $pdf->Cell(10,36, date('H:i'));

                $pdf->ln(1);
        $pdf->Cell(-9,42,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,42,'Fasilitas');
                $pdf->Cell(2,42,':');
                $pdf->Cell(10,42, '');

                $pdf->ln(6);
        $pdf->Cell(-9,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,38,'Keterangan Tambahan');
                $pdf->Cell(2,38,':');
                $pdf->Cell(10,38, $rs->fields['ket_other']);

                $info_tmp_tgl = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'") . ', ' . $dp->dbtstamp2stringina($datenow);

                $pdf->ln(15);
        $pdf->Cell(-1,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(40,38, $info_tmp_tgl);

                $pdf->ln(35);
        $pdf->Cell(1,0,'');
                $pdf->SetFont('Arial','',8);
                $pdf->Cell(56,38, 'Paraf & Nama Petugas');
                $pdf->Cell(30,38, 'Nama & Tanda Tangan Pasien');

                /*

                Keterangan Tambahan     : -
                */

                $pdf->Output();

        } /*}}}*/



    function sub_gelang_bayi_new($base) {
        	$userInfo = $base->dbQuery("SELECT *, AGE(date_birth) as umur FROM regpatient INNER JOIN person ON (regpatient.pid = person.pid) WHERE regpatient.pid = '{$this->get_var('pid')}' AND regpatient.regpid = '{$this->get_var('regpid')}'");
        	$d = new dateparse;
        	if(strtolower($userInfo->fields['sex']) == "m") {
        		$gender = "L";
        	} else if(strtolower($userInfo->fields['sex']) == "f") {
        		$gender = "P";
        	}

        	$umur_e = explode(" ", $userInfo->fields['umur']);
        	$umur = $umur_e[0]." ".$umur_e[1]." ".$umur_e[2]." ".$umur_e[3]." ".$umur_e[4]." ".$umur_e[5];
        	$umur = str_replace(array("years","mons","days"), array("Thn", "Bln", "Hari"), $umur);

        	ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(45,17));
			$pdf->AddPage('P', array(54,17));
			$pdf->SetTopMargin(0);
			$pdf->SetLeftMargin(0);
			$pdf->SetRightMargin(0);
			$pdf->SetAutoPageBreak(false);
	 		$code= $this->get_medical_record_id($userInfo->fields['pid']);

			$pdf->SetFont('Arial', 'B', 8);
			$pdf->ln(-1);
			$pdf->Cell(38, -14, $this->MaxBabyName($userInfo->fields['name_real']).', '.$rs->fields['title']);
			$pdf->ln(3);

			$pdf->SetFont('Arial', 'B', 6);
			$pdf->Cell(18, -14, "Tgl. Daftar :");
			$pdf->Cell(5, -14, "{$code} ".$d->dbtstamp2string($userInfo->fields['date_birth'])." ({$gender})");


			$pdf->ln(3);
			$pdf->Cell(18, -14, $d->dbtstamp2string($userInfo->fields['reg_date']));
			$pdf->Cell(5, -14, $umur);

			$pdf->ln(3);
			$pdf->Code128(8.9,9.8,$code,30,3);

			$pdf->Output();
			ob_end_flush();
    }

    function MaxBabyName($name) {
    	if(strlen($name) > 32) {
    		$name = substr($name, 0,32)."...";
    	}
    	return $name;
    }

    function ellipsisText($name, $limit) {
    	if(strlen($name) > $limit) {
    		$name = substr($name, 0, $limit)."...";
    	}
    	return $name;
    }

		function sub_print_label_rm($base) {
			$pid = $this->get_var('pid', $_REQUEST['pid']);
			$regpid = $this->get_var('regpid', $_REQUEST['regpid']);
			$rs = $base->dbQuery("SELECT a.pid, a.no_reg, a.kode_reg, a.reg_date, b.name_real, b.title, b.date_birth,
					get_age_tera(date_birth, 3) as umur, b.sex, COALESCE(c.ifirm_name, 'UMUM') AS ifirm_name, b.nat_id_nr,
					(CASE WHEN (SELECT COUNT(*) FROM regpatient WHERE pid = a.pid AND regpid < a.regpid) > 0 OR COALESCE(b.old_rm, '') <> '' THEN 'LAMA' ELSE 'BARU' END) AS jenis_pasien,
					get_name(doctor_id) AS doctor_name, d.name_short AS dept_name,
					(CASE WHEN is_perjanjian THEN 'Booking' ELSE 'Walk-in' END) AS tag_reg,
					(CASE WHEN sex = 'm' THEN 'L' ELSE 'P' END) AS gender, get_age_tera(date_birth) AS umur_full
				FROM regpatient a
				INNER JOIN person b ON (a.pid = b.pid)
				LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id)
				INNER JOIN department d ON (a.current_dept_nr = d.did)
				WHERE a.pid = '{$pid}'
					AND a.regpid = '{$regpid}'");
			$d = new dateparse;

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'cm', array(15,21));
			$pdf->AddPage();
			$pdf->SetLeftMargin(1);
			$pdf->SetRightMargin(1);
			$pdf->SetAutoPageBreak(false);
	 		$code = $this->get_medical_record_id($rs->fields['pid']);

			$space = 0.4;
			$startY = $pdf->GetY() + 0.6;

			// $pdf->SetFont('Arial', 'B', 6);

			//LEFT!
			$pdf->SetLeftMargin(1);
			$pdf->SetRightMargin(8);
			$pdf->SetY($startY);

			$pdf->SetFont('Arial', '', 8);
			$pdf->Cell(0, 1, $rs->fields['tag_reg']);
			$pdf->Cell(0, 1, date('d M Y H:i', strtotime($rs->fields['reg_date'])), 0, 0, 'R');

			$pdf->SetFont('Arial', '', 7);
			$pdf->ln($space);
			$pdf->Cell(0.75, 1, "RM");
			$pdf->Cell(2.5, 1, ': '.$code);
			$pdf->Cell(0, 1, $rs->fields['jenis_pasien'], 0, 0, 'C');

			$pdf->ln($space);
			$pdf->Cell(0.75, 1, "Nama");
			$pdf->Cell(2.5, 1, ': '.$this->ellipsisText($rs->fields['name_real'], 12).', '.$rs->fields['title']);
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['ifirm_name'], 12), 0, 0, 'C');

			$pdf->ln($space);
			$pdf->Cell(0.75, 1, "Dokter");
			$pdf->Cell(2.5, 1, ": ");
			$pdf->ln($space);
			$currY = $pdf->GetY();
			$pdf->SetFont('Arial', '', 6);
			// $pdf->Cell(2.5, 1, ': '.$rs->fields['doctor_name']);
			$pdf->Cell(0.9, 1, '');
			$pdf->MultiCell(2.5, 0.2, trim($rs->fields['doctor_name']), '', 'L');
			$pdf->SetY($currY);
			$pdf->Cell(3.4, 1, '');
			$pdf->MultiCell(2.5, 0.2, $rs->fields['dept_name'], '', 'C');

			//RIGHT!
			$pdf->SetLeftMargin(8);
			$pdf->SetRightMargin(1);
			$pdf->SetY($startY);

			$pdf->SetFont('Arial', '', 8);
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['name_real'], 32).', '.$rs->fields['title'], 0, 0, 'C');

			$pdf->SetFont('Arial', '', 7);
			$pdf->ln($space);
			$pdf->Cell(2.5, 1, date('d M Y', strtotime($rs->fields['date_birth'])), 0, 0, 'C');
			$pdf->Cell(2.5, 1, $code.' / '.$rs->fields['gender'], 0, 0, 'C');

			$pdf->ln($space);
			$pdf->Code128($pdf->GetX(), $pdf->GetY() + $space, $code, 2.5, 0.5);
			$pdf->Cell(2.5, 1, '');
			$pdf->Cell(2.5, 1.25, date('d M Y H:i', strtotime($rs->fields['reg_date'])), 0, 0, 'C');
			$pdf->ln(3);

			//LABEL
			for ($i = 1; $i <= 4; $i++) {
				$startY = $pdf->GetY();

				// $pdf->SetFont('Arial', 'B', 6);

				//LEFT!
				$pdf->SetLeftMargin(1);
				$pdf->SetRightMargin(8);
				$pdf->SetY($startY);
				$this->pdfCreateLabel($pdf, $rs);

				//RIGHT!
				$pdf->SetLeftMargin(8);
				$pdf->SetRightMargin(1);
				$pdf->SetY($startY);
				$this->pdfCreateLabel($pdf, $rs);
				$pdf->ln(2.4);

			}

			$file = $rs->fields['pid'].date('_YmdHis').'.pdf';
			$filename = 'tmp/tracer_pdf/'.$file;

      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $tracer_ip_medrec = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tracer_ip_medrec'");
        $tracer_printer_name_medrec = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tracer_printer_name_medrec'");
        $print_settings = 'paper=A5,1x';
        if ($tracer_ip_medrec) $success = $this->_send_to_autoprint($base, $pdf, $filename, $tracer_ip_medrec, $tracer_printer_name_medrec, $print_settings);
        @unlink($filename);
        if ($this->get_var('close') == 't') {
          die('<script> window.close(); </script>');
        }

        return $success;
      } else {
        $ok = $pdf->Output($file, 'I');
      }

		}

		function pdfCreateLabel(&$pdf, $rs = null) {
	 		$code = $this->get_medical_record_id($rs->fields['pid']);
			$space = 0.35;
			$pdf->SetFont('Arial', 'B', 8);
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['name_real'], 32).' / '.$rs->fields['gender']);

			$pdf->SetFont('Arial', '', 7);
			$pdf->ln($space);
			$pdf->Cell(2.5, 1, date('d M Y', strtotime($rs->fields['date_birth'])));
			$pdf->Cell(2.5, 1, $rs->fields['umur_full']);

			$pdf->ln($space);
			$pdf->Cell(2.5, 1, 'RM: '.$code);
			$pdf->Cell(2.5, 1, $rs->fields['kode_reg'].'#'.$rs->fields['no_reg']);

			$pdf->ln($space);
			$pdf->Cell(2.5, 1, $rs->fields['nat_id_nr']);
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['ifirm_name'], 12));

			$pdf->ln($space);
			$pdf->Code128($pdf->GetX(), $pdf->GetY() + $space, $code, 2.5, 0.4);
			$pdf->Cell(2.5, 1, '');
			$pdf->Cell(2.5, 1.1, date('d M Y H:i', strtotime($rs->fields['reg_date'])));
		}

    function sub_label_gelang_new($base)
		{
			$rs = $base->dbQuery("SELECT *, get_age_tera(date_birth, 3) as umur FROM regpatient INNER JOIN person ON (regpatient.pid = person.pid) WHERE regpatient.pid = '{$this->get_var('pid')}' AND regpatient.regpid = '{$this->get_var('regpid')}'");
			$d = new dateparse;
			if(strtolower($rs->fields['sex']) == "m") {
				$gender = "L";
			} else if(strtolower($rs->fields['sex']) == "f") {
				$gender = "P";
			}

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(45,17));
			$pdf->AddPage('P', array(54,17));
			$pdf->SetTopMargin(0);
			$pdf->SetLeftMargin(2);
			$pdf->SetRightMargin(0);
			$pdf->SetAutoPageBreak(false);
	 		$code= $this->get_medical_record_id($rs->fields['pid']);

			// $pdf->SetFont('Arial', 'B', 6);

			$pdf->SetFont('Arial', 'B', 5);
			$pdf->ln(2);
			$pdf->Cell(10, -14, "No. RM");
			$pdf->Cell(5, -14, ": ".$code." ({$gender})");

			$pdf->ln(3);
			$pdf->Cell(10, -14, "Nama: ");
			$pdf->Cell(5, -14, ": ".$this->MaxBabyName($rs->fields['name_real']).', '.$rs->fields['title']);

			$pdf->ln(3);
			$pdf->Cell(10, -14, "Tgl. Lahir");
			$pdf->Cell(5, -14, ": ".date('d-m-Y', strtotime($rs->fields['date_birth']))." ({$rs->fields['umur']})");

			$pdf->ln(3);
			$pdf->Cell(10, -14, "NIK");
			$pdf->Cell(5, -14, ": ".$rs->fields['nat_id_nr']);

			$pdf->Output();
			ob_end_flush();
    }

    function sub_label_rm_pdf($base)
		{
			$pid = $this->get_var('pid');
			$regpid = $this->get_var('regpid');
			$rs = $base->dbQuery("SELECT a.pid, a.no_reg, a.kode_reg, a.reg_date, b.name_real, b.title, b.date_birth,
					get_age_tera(date_birth, 3) as umur, b.sex, COALESCE(c.ifirm_name, 'UMUM') AS ifirm_name
				FROM regpatient a
				INNER JOIN person b ON (a.pid = b.pid)
				LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id)
				WHERE a.pid = '{$pid}'
					AND a.regpid = '{$regpid}'");
			$d = new dateparse;
			if(strtolower($rs->fields['sex']) == "m") {
				$gender = "L";
			} else if(strtolower($rs->fields['sex']) == "f") {
				$gender = "P";
			}

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(45,17));
			$pdf->AddPage('P', array(54,17));
			$pdf->SetTopMargin(0);
			$pdf->SetLeftMargin(2);
			$pdf->SetRightMargin(0);
			$pdf->SetAutoPageBreak(false);
	 		$code= $this->get_medical_record_id($rs->fields['pid']);

			$pdf->SetFont('Arial', 'B', 5);
			$pdf->ln(1);
			$pdf->Cell(10, -14, "Nama: ");
			$pdf->Cell(5, -14, ": ".$this->MaxBabyName($rs->fields['name_real']).', '.$rs->fields['title']);

			$pdf->ln(3);
			$pdf->Cell(10, -14, "Tgl. Lahir");
			$pdf->Cell(5, -14, ": ".date('d-m-Y', strtotime($rs->fields['date_birth']))." ({$rs->fields['umur']})"." / {$gender}");

			$pdf->ln(3);
			$pdf->Cell(10, -14, "No. RM");
			$pdf->Cell(5, -14, ": ".$code.' / '.$this->ellipsisText($rs->fields['ifirm_name'], 20));

			$pdf->ln(3);
			$pdf->Cell(10, -14, "No. Reg");
			$pdf->Cell(5, -14, ": ".$rs->fields['kode_reg'].'#'.$rs->fields['no_reg'].date(' d-m-Y H:i', strtotime($rs->fields['reg_date'])));

			$pdf->Output();
			ob_end_flush();
    }

    function sub_label_rm_pdf_2($base)
    {
	    	
			$pid = $this->get_var('pid');
			$regpid = $this->get_var('regpid');
			$rs = $base->dbQuery("SELECT a.pid, a.no_reg, a.kode_reg, a.reg_date, b.name_real, b.title, b.date_birth,
					get_age_tera(date_birth, 3) as umur, b.sex, COALESCE(c.ifirm_name, 'UMUM') AS ifirm_name, b.nat_id_nr,
					(CASE WHEN (SELECT COUNT(*) FROM regpatient WHERE pid = a.pid) > 1 THEN 'LAMA' ELSE 'BARU' END) AS jenis_pasien,
					get_name(doctor_id) AS doctor_name, d.name_short AS dept_name,
					(CASE WHEN is_perjanjian THEN 'Booking' ELSE 'Walk-in' END) AS tag_reg,
					(CASE WHEN sex = 'm' THEN 'L' ELSE 'P' END) AS gender, get_age_tera(date_birth) AS umur_full
				FROM regpatient a
				INNER JOIN person b ON (a.pid = b.pid)
				LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id)
				INNER JOIN department d ON (a.current_dept_nr = d.did)
				WHERE a.pid = '{$pid}'
					AND a.regpid = '{$regpid}'");
			$d = new dateparse;

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(70,32.5));
			$pdf->AddPage();
			$pdf->SetTopMargin(0);
			$pdf->SetLeftMargin(10);
			$pdf->SetRightMargin(0);
			$pdf->SetAutoPageBreak(false);
	 		$code = $this->get_medical_record_id($rs->fields['pid']);
			$space = 4;

			$pdf->SetFont('Arial', 'B', 8);
			$pdf->ln(-4);
			$pdf->Cell(60, 1, $this->ellipsisText($rs->fields['name_real'], 32).', '.$rs->fields['title'].' / '.$rs->fields['gender']);

			$pdf->SetFont('Arial', '', 7);
			$pdf->ln($space);
			$pdf->Cell(25, 1, date('d M Y', strtotime($rs->fields['date_birth'])));
			$pdf->Cell(25, 1, $rs->fields['umur_full']);

			$pdf->ln($space);
			$pdf->Cell(25, 1, 'RM: '.$code);
			$pdf->Cell(25, 1, $rs->fields['kode_reg'].'#'.$rs->fields['no_reg']);

			$pdf->ln($space);
			$pdf->Cell(25, 1, $rs->fields['nat_id_nr']);
			$pdf->Cell(25, 1, $this->ellipsisText($rs->fields['doctor_name'], 23));

			$pdf->ln($space);
			$pdf->Code128($pdf->GetX() + 2, $pdf->GetY() - 1, $code, 22.5, 6.5);
			$pdf->Cell(25, 1, '');
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['ifirm_name'], 15));

			$pdf->ln($space);
			$pdf->Cell(25, 1, '');
			$pdf->Cell(25, 1, date('d M Y H:i', strtotime($rs->fields['reg_date'])));

      $file = $rs->fields['pid'].date('_YmdHis').'.pdf';
      $filename = 'tmp/tracer_pdf/'.$file;
	
      $target_ip = $this->get_var('ip_apm');
       //if($target_ip == '10.4.15.168')
         //     $target_ip = '10.4.15.100';

      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
	    
	$target_printer = $base->kcfg[$target_ip]['label'];
	$print_settings = 'landscape,5x';

	if ($target_printer) $ok = $this->_send_to_autoprint($base, $pdf, $filename, $target_ip, $target_printer, $print_settings);
        @unlink($filename);
        die();
      } else {
        $ok = $pdf->Output($file, 'I');
        exit;
      }
    }

    function sub_label_rm_pdf_3($base)
    {
      $pid = $this->get_var('pid');
      $regpid = $this->get_var('regpid');
      $rs = $base->dbQuery("SELECT a.pid, a.no_reg, a.kode_reg, a.reg_date, b.name_real, b.title, b.date_birth,
          get_age_tera(date_birth, 3) as umur, b.sex, COALESCE(c.ifirm_name, 'UMUM') AS ifirm_name, b.nat_id_nr,
          (CASE WHEN (SELECT COUNT(*) FROM regpatient WHERE pid = a.pid) > 1 THEN 'LAMA' ELSE 'BARU' END) AS jenis_pasien,
          get_name(doctor_id) AS doctor_name, d.name_short AS dept_name,
          (CASE WHEN is_perjanjian THEN 'Booking' ELSE 'Walk-in' END) AS tag_reg,
          (CASE WHEN sex = 'm' THEN 'L' ELSE 'P' END) AS gender, get_age_tera(date_birth) AS umur_full
        FROM regpatient a
        INNER JOIN person b ON (a.pid = b.pid)
        LEFT JOIN insurance_firm c ON (a.ifirm_id = c.ifirm_id)
        INNER JOIN department d ON (a.current_dept_nr = d.did)
        WHERE a.pid = '{$pid}'
          AND a.regpid = '{$regpid}'");
      $d = new dateparse;

      ob_start();
      require('code128.php');
      $pdf=new PDF_Code128('P', 'mm', array(70,32.5));
      $pdf->AddPage();
      $pdf->SetTopMargin(0);
      $pdf->SetLeftMargin(4);
      $pdf->SetRightMargin(0);
      $pdf->SetAutoPageBreak(false);
      $code = $this->get_medical_record_id($rs->fields['pid']);
      $space = 4;

      $pdf->SetFont('Arial', '', 8);
      $pdf->ln(-4);
      $pdf->Cell(15, 1, $rs->fields['tag_reg']);
      $pdf->Cell(47, 1, date('d M Y H:i', strtotime($rs->fields['reg_date'])), 0, 0, 'R');

      $pdf->SetFont('Arial', '', 7);
      $pdf->ln($space);
      $pdf->Cell(7.5, 1, "RM");
      $pdf->Cell(25, 1, ': '.$code);
      $pdf->Cell(0, 1, $rs->fields['jenis_pasien'], 0, 0, 'C');

      $pdf->ln($space);
      $pdf->Cell(7.5, 1, "Nama");
      $pdf->Cell(25, 1, ': '.$this->ellipsisText($rs->fields['name_real'], 12).', '.$rs->fields['title']);
      $pdf->Cell(0, 1, $this->ellipsisText($rs->fields['ifirm_name'], 12), 0, 0, 'C');

      $pdf->ln($space);
      $pdf->Cell(7.5, 1, "Dokter");
      $pdf->Cell(25, 1, ": ");
      $pdf->ln(-1);
      $currY = $pdf->GetY();
      $pdf->SetFont('Arial', '', 7);
      // $pdf->Cell(2.5, 1, ': '.$rs->fields['doctor_name']);
      $pdf->Cell(9, 1, '');
      $pdf->MultiCell(25, 3, trim($rs->fields['doctor_name']), '', 'L');
      $pdf->SetY($currY);
      $pdf->Cell(37, 1, '');
      $pdf->MultiCell(25, 3, $rs->fields['dept_name'], '', 'C');

      $file = $rs->fields['pid'].date('_YmdHis').'.pdf';
      $filename = 'tmp/tracer_pdf/'.$file;

			$ok = $pdf->Output($file, 'I');
    }

    function sub_label_gelang_dua($base)
		{
			$rs = $base->dbQuery("SELECT *, get_age_tera(date_birth, 3) as umur FROM regpatient INNER JOIN person ON (regpatient.pid = person.pid) WHERE regpatient.pid = '{$this->get_var('pid')}' AND regpatient.regpid = '{$this->get_var('regpid')}'");
			$d = new dateparse;
			if(strtolower($rs->fields['sex']) == "m") {
				$gender = "L";
			} else if(strtolower($rs->fields['sex']) == "f") {
				$gender = "P";
			}

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(70,32.5));
			$pdf->AddPage();
			$pdf->SetTopMargin(0);
			$pdf->SetLeftMargin(10);
			$pdf->SetRightMargin(0);
			$pdf->SetAutoPageBreak(false);
	 		$code = $this->get_medical_record_id($rs->fields['pid']);
			$space = 4;

			// $pdf->SetFont('Arial', 'B', 6);

			$pdf->SetFont('Arial', 'B', 9);
			$pdf->ln(0);
			$pdf->Cell(10, 1, "No. RM");
			$pdf->Cell(5, 1, ": ".$code." ({$gender})");

			$pdf->SetFont('Arial', '', 9);
			$pdf->ln($space);
			$pdf->Cell(15, 1, "Nama");
			$pdf->Cell(0, 1, ": ".$this->MaxBabyName($rs->fields['name_real']).', '.$rs->fields['title']);

			$pdf->ln($space);
			$pdf->Cell(15, 1, "Tgl. Lahir");
			$pdf->Cell(0, 1, ": ".date('d-m-Y', strtotime($rs->fields['date_birth']))." ({$rs->fields['umur']})");

			$pdf->ln($space);
			$pdf->Cell(15, 1, "NIK");
			$pdf->Cell(0, 1, ": ".$rs->fields['nat_id_nr']);

			$pdf->Output();
			ob_end_flush();
    }

    function sub_label_mcu_massal($base)
		{
			$param = $this->get_var('param');
			$numcount = $this->get_var('numcount', 1);
			$is_regpid = $this->get_var('is_regpid');

			if ($is_regpid != 't') {
				$rs = $base->dbQuery("SELECT a.date_birth, b.paket_name, a.name_real, get_age_tera(a.date_birth, 3) AS umur,
						a.title, a.pid, a.gender AS sex
					FROM mcu_pasien_perusahaan a, mcu_paket b 
					WHERE a.mpid = b.mpid AND a.mpapid IN ({$param})
					ORDER BY mpapid");
			} else {
				$rs = $base->dbQuery("SELECT get_age_tera(COALESCE(a.lahir_bebas, b.date_birth), 3) AS umur,
						COALESCE(a.sex_bebas, b.sex) AS sex, COALESCE(a.title_bebas, b.title) AS title, a.pid, d.paket_name,
						COALESCE(NULLIF(a.nama_bebas, ''), b.name_real) AS name_real, reg_date,
						COALESCE(a.lahir_bebas, b.date_birth) AS date_birth
					FROM regpatient a
					INNER JOIN person b ON a.pid = b.pid 
					INNER JOIN mcu_pasien c ON a.regpid = c.regpid 
					INNER JOIN mcu_paket d ON c.mpid = d.mpid
					WHERE a.regpid in ({$param}) ORDER BY a.regpid");
			}
			$d = new dateparse;
					ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(70,32.5));

			while (!$rs->EOF) {
				if(strtolower($rs->fields['sex']) == "m") {
        $gender = "L";
      } else if(strtolower($rs->fields['sex']) == "f") {
        $gender = "P";
      }
				for ($i = 1; $i <= $numcount; $i++) {
					$pdf->AddPage();
					$pdf->SetLeftMargin(10);
					$pdf->SetAutoPageBreak(false);
					$code = $this->get_medical_record_id($rs->fields['pid']);
					$space = 3;

					// $pdf->SetFont('Arial', 'B', 6);

					$nama_pasien = $this->ellipsisText($rs->fields['name_real'], 28).", ".$rs->fields['title'];
					$pdf->SetFont('Arial', 'B', 7);
					$pdf->ln(-2);
					$pdf->Cell(0, 1, $nama_pasien." ({$gender})");

					$pdf->ln($space);
					$pdf->Cell(0, 1, $code);

					$pdf->SetFont('Arial', '', 7);
					$pdf->ln($space);
					$pdf->Cell(15, 1, "Tgl. Lahir");
					$pdf->Cell(0, 1, ": ".date('d-m-Y', strtotime($rs->fields['date_birth']))." ({$rs->fields['umur']})");

					$pdf->ln($space);
					$pdf->Cell(15, 1, "Tgl. Periksa");
					$tgl_periksa = (!empty($rs->fields['reg_date'])) ? date('d-m-Y', strtotime($rs->fields['reg_date'])) : '-';
					$pdf->Cell(0, 1, ": ".$tgl_periksa);

					$pdf->ln($space);
					$pdf->Cell(15, 1, "Paket");
					// $pdf->Cell(0, 1, ": ".date('d-m-Y', strtotime($rs->fields['tgl_periksa'])));
					$pdf->Cell(0.1, 1, ": ");
					$pdf->ln(-0.8);
					$pdf->Cell(16.25, 1, '');
					$pdf->MultiCell(32, 2.5, trim($rs->fields['paket_name']), '', 'L');
				}

				$rs->moveNext();
			}

			$pdf->Output();
			ob_end_flush();
    }

		function sub_print_tracer_v2($base) /*{{{*/
		{
			$pid = $this->get_var('pid', $_REQUEST['pid']);
			$regpid = $this->get_var('regpid', $_REQUEST['regpid']);
			$rs = $base->dbQuery("SELECT a.pid, COALESCE(b.title, a.title_bebas) AS title_pasien,
					COALESCE(b.name_real, a.nama_bebas) AS nama_pasien, c.name_formal,
					get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'DD Mon YYYY HH:MI:SS') AS reg_date,
					format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
					(CASE WHEN p.last_regpid IS NULL THEN 'BARU' ELSE 'LAMA' END) AS patient_visit,
					COALESCE(d.ifirm_name, 'Pribadi') AS ifirm_name, p.*, c.did, d.ifirm_id
				FROM regpatient a
				LEFT JOIN person b ON a.pid = b.pid AND b.pid <> 0
				INNER JOIN department c ON a.current_dept_nr = c.did
				LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				-- LAST VISITE
				LEFT JOIN LATERAL (
					SELECT pa.regpid AS last_regpid, pc.name_formal AS last_dept, get_name(pa.doctor_id) AS last_doc,
						to_char(pa.reg_date, 'DD Mon YYYY HH:MI:SS') AS last_visite,
						pa.kode_reg||'#'||pa.no_reg AS last_reg
					FROM regpatient pa
					LEFT JOIN department pc ON pa.current_dept_nr = pc.did
					WHERE pa.pid = a.pid
						AND pa.pid <> 0
						AND pa.regpid = (SELECT max(regpid) FROM regpatient WHERE pid = pa.pid AND regpid < a.regpid)
				) p ON TRUE
				-- LAST VISITE
				WHERE a.pid = '{$pid}' AND a.regpid = '{$regpid}'");
			$d = new dateparse;

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(75,90));
			$pdf->AddPage();
			$pdf->SetLeftMargin(4);
			$pdf->SetAutoPageBreak(false);

			$pdf->setY(0);

			$space = 5;
			$label_width = 25;
			$font_family = 'Arial';
			$font_size = 7;

			$pdf->SetFont($font_family, '', $font_size);

			$pdf->ln($space);
			$pdf->SetFont($font_family, 'B', $font_size);
			$pdf->Cell(0, 1, "E-Tracer");
			$pdf->SetFont($font_family, '', $font_size);

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "Name");
			$nama_pasien = $this->ellipsisText($rs->fields['nama_pasien'], 19).", ".$rs->fields['title_pasien'];
			$pdf->Cell(0, 1, ": {$nama_pasien}");

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "Outpatient,Inpatient");
			$pdf->Cell(2.5, 1, ": ");
			$pdf->ln(-1.5);
			$pdf->Cell($label_width + 1.5, 1, '');
			$pdf->MultiCell(0, 4, trim($rs->fields['name_formal']), '', 'L');

			$pdf->ln($space - 2);
			$pdf->Cell($label_width, 1, "Doctor");
			$pdf->Cell(2.5, 1, ": ");
			$pdf->ln(-1.5);
			$pdf->Cell($label_width + 1.5, 1, '');
			$pdf->MultiCell(0, 4, trim($rs->fields['nama_dokter']), '', 'L');

			$pdf->ln($space - 2);
			$pdf->Cell($label_width, 1, "Date & Time");
			$pdf->Cell(0, 1, ": {$rs->fields['reg_date']}");

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "No. MR");
			$pdf->SetFont($font_family, 'B', $font_size);
			$pdf->Cell(0, 1, ": {$rs->fields['norm']}");
			$pdf->SetFont($font_family, '', $font_size);

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "Register Number");
			$pdf->Cell(0, 1, ": {$rs->fields['no_reg']}");

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "Status Pasien");
			$pdf->SetFont($font_family, 'B', $font_size);
			$pdf->Cell(0, 1, ": {$rs->fields['patient_visit']}");
			$pdf->SetFont($font_family, '', $font_size);

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "Cara Bayar");
			$pdf->Cell(0, 1, ": {$rs->fields['ifirm_name']}");

      $pdf->ln($space);
      $pdf->Code128($pdf->GetX() + 8, $pdf->GetY(), $rs->fields['norm'], 48, 12);

      $file = $rs->fields['pid'].date('_YmdHis').'.pdf';
      $filename = 'tmp/tracer_pdf/'.$file;

      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $tracer_ip_medrec = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tracer_ip_medrec'");
        $tracer_printer_name_medrec = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'tracer_printer_name_medrec_v2'");
        $print_settings = '1x,noscale';
        if ($tracer_ip_medrec) $success = $this->_send_to_autoprint($base, $pdf, $filename, $tracer_ip_medrec, $tracer_printer_name_medrec, $print_settings);
        if ($tracer_ip_medrec) $success = $this->_send_to_autoprint($base, $pdf, $filename, $tracer_ip_medrec, $tracer_printer_name_medrec, $print_settings);
        @unlink($filename);
        if ($this->get_var('close') == 't') {
          die('<script> window.close(); </script>');
        }

        return $success;
      } else {
        $ok = $pdf->Output($file, 'I');
      }

		} /*}}}*/

		function sub_print_label_rm_v2($base) /*{{{*/
		{
			$pid = $this->get_var('pid', $_REQUEST['pid']);
			$regpid = $this->get_var('regpid', $_REQUEST['regpid']);
			$rs = $base->dbQuery("SELECT COALESCE(a.title_bebas, b.title) AS title_pasien,
					COALESCE(a.nama_bebas, b.name_real) AS nama_pasien, c.name_formal,
					(CASE WHEN COALESCE(a.sex_bebas, b.sex) = 'm' THEN 'L' ELSE 'P' END) AS gender,
					get_age_tera(COALESCE(a.lahir_bebas, b.date_birth)) AS umur_full,
					to_char(COALESCE(a.lahir_bebas, b.date_birth), 'DD Mon YYYY HH:MI:SS') AS date_birth,
					get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'DD Mon YYYY HH:MI:SS') AS reg_date,
					format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
					COALESCE(d.ifirm_name, 'Pribadi') AS ifirm_name, b.nat_id_nr
				FROM regpatient a
				INNER JOIN person b ON a.pid = b.pid
				INNER JOIN department c ON a.current_dept_nr = c.did
				LEFT JOIN insurance_firm d ON a.ifirm_id = d.ifirm_id
				WHERE a.pid = '{$pid}' AND a.regpid = '{$regpid}'");
			$d = new dateparse;

			ob_start();
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(75,28));
			$pdf->AddPage();
			$pdf->SetLeftMargin(4);
			$pdf->SetAutoPageBreak(false);
			$code = $rs->fields['norm'];

			$pdf->setY(0);

			$space = 3;
			$label_width = 25;
			$font_family = 'Arial';
			$font_size = 7;

			$pdf->SetY(6);

			$pdf->SetFont($font_family, 'B', 8);
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['nama_pasien'], 32).' / '.$rs->fields['gender']);
			$pdf->SetFont($font_family, '', 7);

			$pdf->ln($space + 1);
			$pdf->Cell($label_width, 1, date('d M Y', strtotime($rs->fields['date_birth'])));
			$pdf->Cell(0, 1, $rs->fields['umur_full']);

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, "RM: {$code}");
			$pdf->Cell(0, 1, $rs->fields['no_reg']);

			$pdf->ln($space);
			$pdf->Cell($label_width, 1, $this->ellipsisText($rs->fields['nat_id_nr'], 16));
			$pdf->Cell(0, 1, $this->ellipsisText($rs->fields['ifirm_name'], 12));

			$pdf->ln($space);
			$pdf->Code128($pdf->GetX() + 1, $pdf->GetY(), $code, 23, 4);
			$pdf->Cell(25, 1, '');
			$pdf->Cell(25, 1, date('d M Y H:i', strtotime($rs->fields['reg_date'])));

			$ok = $pdf->Output($file, 'I');

		} /*}}}*/

    function sub_convert_sep_topdf($base) /*{{{*/
    {
      $dir = $base->kcfg['basedir'];
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');
      $target_ip = $this->get_var('ip_apm');
	
      if($target_ip)
      	$this->sub_print_gabung($base); 
	
      $curls = curl_init();
      $file = $pid.date('_YmdHis').str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT).'.pdf';
      $filename = "tmp/autoprint/".$file;
      $data_pdf = array(
          'files'     => array(
            'xsep' => array(
              'type' => 'html',
              'url' => "http://localhost/cetak.php?mod=vclaim_no_auth&cmd=print_bpjs&regpid=$regpid&print=yes&from=kiosk&is_merge=t",
            ),
          ),
          'filename'  => $dir.$filename,
      );

      $old_data_pdf = $data_pdf;
      $data_pdf = stripcslashes(json_encode($data_pdf));

      curl_setopt($curls,CURLOPT_CUSTOMREQUEST,"POST");
      curl_setopt($curls,CURLOPT_RETURNTRANSFER,true);
      curl_setopt($curls,CURLOPT_POSTFIELDS,$data_pdf);
      curl_setopt($curls,CURLOPT_HTTPHEADER,array('Content-Type:application/json'));
      curl_setopt($curls,CURLOPT_URL,"http://localhost:8302");
      $result = curl_exec($curls);
      curl_close($curls);

      
      // if ($this->S['userdata']->pid == 1) $target_ip = '10.2.15.12';
      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $target_printer = $base->kcfg[$target_ip]['sep']; 
        $print_settings = 'potrait,1x';
        
	if ($target_printer) $ok = $this->_send_to_autoprint($base, NULL, $filename, $target_ip, $target_printer, $print_settings);
        die();
      } else if ($this->get_var('debug') == 't') {
        die(var_dump($dir, $filename, $dir.$filename));
      }
			@unlink($filename);

      exit;
    } /*}}}*/

    function sub_convert_single_antrian_topdf($base) /*{{{*/
    { 
      $dir = $base->kcfg['basedir'];
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');
      $curls = curl_init();
      $file = $pid.date('_YmdHis').str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT).'.pdf';
      $filename = "tmp/autoprint/".$file;
      $host = $_SERVER['SERVER_ADDR'];
      $data_pdf = array(
          'files'     => array(
            'xsep' => array(
              'type' => 'html',
              'url' => "http://".$host."/cetak.php?mod=patient_printpopup_noauth&cmd=print_single_antrian&regpid=$regpid&print=yes&from=kiosk&is_merge=t",
            ),
          ),
          'filename'  => $dir.$filename,
      );

      $old_data_pdf = $data_pdf;
      $data_pdf = stripcslashes(json_encode($data_pdf));

      curl_setopt($curls,CURLOPT_CUSTOMREQUEST,"POST");
      curl_setopt($curls,CURLOPT_RETURNTRANSFER,true);
      curl_setopt($curls,CURLOPT_POSTFIELDS,$data_pdf);
      curl_setopt($curls,CURLOPT_HTTPHEADER,array('Content-Type:application/json'));
      curl_setopt($curls,CURLOPT_URL,"http://localhost:8302");
      $result = curl_exec($curls);
      curl_close($curls);

      $target_ip = $this->get_var('ip_apm');
      // $target_ip = '10.5.9.251';
      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $target_printer = $base->kcfg[$target_ip]['sep'];
	
	$print_settings = 'potrait,1x';
        if ($target_printer) $ok = $this->_send_to_autoprint($base, NULL, $filename, $target_ip, $target_printer, $print_settings);

	die();
      } else if ($this->get_var('debug') == 't') {
        die(var_dump($dir, $filename, $dir.$filename));
      }
      @unlink($filename);

      exit; 
    } /*}}}*/


    function _send_to_autoprint($base, $pdf, $filename, $target_ip, $target_printer, $print_settings = '') /*{{{*/
    {
      if ($pdf) $ok = $pdf->Output($filename, 'F');
      $url = "http://$target_ip:8088/autoprint-pdf";
      $ch = curl_init();
      $options = array(
        // CURLOPT_URL => 'https://jsonplaceholder.typicode.com/todos/1',
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
          'print_to' => $target_printer,
          'pdf' => curl_file_create($filename, mime_content_type($filename), basename($filename)),
          'print_settings' => $print_settings,
        ),
        CURLOPT_FOLLOWLOCATION => 1,
        CURLOPT_HEADER => 0,
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_CONNECTTIMEOUT => 5, //Limit
        CURLOPT_TIMEOUT => 5, //Limit
      );
      curl_setopt_array($ch, $options);

      $ret = curl_exec($ch);
      $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $err = curl_error($ch);
      curl_close($ch);

      $ret = json_decode($ret,true);
      if ($this->S['userdata']->pid == 1 || $this->get_var('debug') == 't') {
        
        var_dump($ret);
        var_dump($httpCode);
        var_dump($err);
        //if ($this->S['userdata']->pid == 1) die('DEBUG');
      }

      $success = ($httpCode != 200 || $ret['error'] == true);
      return $success;
    } /*}}}*/

     function sub_convert_single_antrian($base){
	    $regpid = $this->get_var('regpid', $_REQUEST['regpid']);

	    $sql = "SELECT a.single_antrian, a.pid, format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
	                    COALESCE(b.title, a.title_bebas) AS title_pasien,
	                    COALESCE(b.name_real, a.nama_bebas) AS nama_pasien, c.name_formal,
	                    get_name(a.doctor_id) AS nama_dokter, get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'YYYY-MM-DD') AS reg_date,
	                    COALESCE(' '||LPAD(e.start_hour::varchar, 2, '0')||':'||LPAD(e.start_minute::varchar, 2, '0'), '') AS time_txt,
	                    (CASE WHEN d.peid IS NOT NULL THEN 'PERJANJIAN' ELSE 'WALK-IN' END) AS asal_booking
	            FROM regpatient a
	            LEFT JOIN person b ON a.pid = b.pid AND b.pid <> 0
	            INNER JOIN department c ON a.current_dept_nr = c.did
	            LEFT JOIN perjanjian_for_backup d ON a.regpid = d.regpid
	            LEFT JOIN doctor_schedule e ON a.dsid = e.dsid
	            WHERE a.regpid = ?";
	    $rs = $base->db->Execute($sql, array($regpid));

	    ob_start();
	    require('code128.php');
	    $pdf=new PDF_Code128('P', 'mm', array(148, 210));
	    $pdf->AddPage();
	    $pdf->SetLeftMargin(0);
	    $pdf->SetTopMargin(0);
	    $pdf->SetAutoPageBreak(false);

	    $pdf->AddFont('TwCenMT','','TwCenMT.php');
	    $pdf->AddFont('TwCenMT','B','TwCenMTBold.php');
	    $pdf->AddFont('TwCenMT','I','TwCenMTItalic.php');

	    $space = 8;
	    $print_width = 148;
	    $print_height = 210;
	    $font_family = 'TwCenMT';
	    $font_size = 18;
	    $pdf->SetFont($font_family, '', $font_size);
	    $pdf->SetXY(0, $space + 4);

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, $rs->fields['asal_booking'], '', 1, 'C');

	    $pdf->ln($space + 14);
	    $pdf->SetFont($font_family, '', $font_size + 48);
	    $pdf->Cell($print_width, 0, $rs->fields['single_antrian'], '', 1, 'C');

	    $pdf->ln($space);
	    $qr_size = 75;
	    $pdf->Image(
	        "{$base->kcfg['url']}/qrcode.php?data={$rs->fields['single_antrian']}",
	        $pdf->GetX() + (($print_width - $qr_size) / 2),
	        $pdf->GetY() + 2,
	        $qr_size,
	        $qr_size,
	        "png"
	    );

	    $pdf->ln($space + $qr_size);
	    $pdf->SetFont($font_family, '', $font_size);
	    $pdf->Cell($print_width, 0, $rs->fields['norm'], '', 1, 'C');

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, $rs->fields['nama_pasien'].', '.$rs->fields['title_pasien'], '', 1, 'C');

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, $rs->fields['no_reg'], '', 1, 'C');

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, $rs->fields['name_formal'], '', 1, 'C');

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, $rs->fields['nama_dokter'], '', 1, 'C');

	    $tz = date_default_timezone_get() == 'Asia/Jakarta' ? 'WIB' : 'WITA';
	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, date('d F Y H:i ', strtotime($rs->fields['reg_date'].' '.$rs->fields['time_txt'])).$tz, '', 1, 'C');

	    $pdf->ln($space);
	    $pdf->Cell($print_width, 0, 'Silahkan Menunggu Panggilan', '', 1, 'C');

	    $file = $rs->fields['pid'].date('_YmdHis').'.pdf';
      	    $filename = 'tmp/tracer_pdf/'.$file;

      $target_ip = $this->get_var('ip_apm');
      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $target_printer = $base->kcfg[$target_ip]['sep'];
        $print_settings = 'landscape,1x';
        if ($target_printer) $ok = $this->_send_to_autoprint($base, $pdf, $filename, $target_ip, $target_printer, $print_settings);
        @unlink($filename);
        die();
      } else {
        $ok = $pdf->Output($file, 'I');
        exit;
      }
	}

    function sub_convert_antrian_topdf($base) /*{{{*/
    {
      $dir = $base->kcfg['basedir'];
      $regpid = $this->get_var('regpid');
      $pid = $this->get_var('pid');
      $curls = curl_init();
      $file = $pid.date('_YmdHis').str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT).'.pdf';
      $filename = "tmp/autoprint/".$file;
      $data_pdf = array(
          'files'     => array(
            'xsep' => array(
              'type' => 'html',
              'url' => "http://localhost/cetak.php?mod=patient_no_auth&cmd=print_antrian&regpid=$regpid&ext=t&from=kiosk",
            ),
          ),
          'filename'  => $dir.$filename,
      );

      $old_data_pdf = $data_pdf;
      $data_pdf = stripcslashes(json_encode($data_pdf));

      curl_setopt($curls,CURLOPT_CUSTOMREQUEST,"POST");
      curl_setopt($curls,CURLOPT_RETURNTRANSFER,true);
      curl_setopt($curls,CURLOPT_POSTFIELDS,$data_pdf);
      curl_setopt($curls,CURLOPT_HTTPHEADER,array('Content-Type:application/json'));
      curl_setopt($curls,CURLOPT_URL,"http://localhost:8302");
      $result = curl_exec($curls);
      curl_close($curls);

      $target_ip = $this->get_var('ip_apm');
      // $target_ip = '10.5.9.251';
      if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
        $target_printer = $base->kcfg[$target_ip]['sep'];
        $print_settings = 'potrait,1x';
        if ($target_printer) $ok = $this->_send_to_autoprint($base, NULL, $filename, $target_ip, $target_printer, $print_settings);
        die();
      } else if ($this->get_var('debug') == 't') {
        die(var_dump($dir, $filename, $dir.$filename));
      }
      @unlink($filename);

      exit;
    } /*}}}*/

    	function sub_print_gabung($base)
        {
            $dir = $base->kcfg['basedir'];
            $regpid = $this->get_var('regpid');
            $pid = $this->get_var('pid');
            $target_ip = $this->get_var('ip_apm');
	     
	   // Nama file output (PDF tunggal)
            $file = $pid . date('_YmdHis') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT) . '.pdf';
            $filename = 'tmp/autoprint/' . $file;
	
	    $combo_url = "http://localhost/cetak.php?mod=patient_printpopup_noauth&cmd=print_combo&regpid={$regpid}&pid={$pid}&from=kiosk"; 

            // Payload ke service Python (mencoba gabung langsung tanpa mengubah HTML/PDF existing)
            $payload = [
                'files' => [
                	// SEP diasumsikan masih HTML (pakai endpoint lama), atau bisa langsung PDF jika sudah ada
			'combo' => [ 'type' => 'html', 'url' => $combo_url ]
		],
                'filename' => $dir . $filename,
	    ];

            $json = stripcslashes(json_encode($payload)); 

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type:application/json']);
            curl_setopt($ch, CURLOPT_URL, 'http://localhost:8302');
            $result = curl_exec($ch);
	    
	    curl_close($ch); 

                // Kirim ke printer atau tampilkan ke browser sesuai flag
            if ($this->get_var('send_tracer', $_REQUEST['send_tracer']) == 't') {
                $target_printer = $base->kcfg[$target_ip]['sep']; // pakai mapping yang sama
                $print_settings = 'landscape,1x'; // sesuaikan default
		 if ($target_printer) {
	                $ok = $this->_send_to_autoprint($base, /*$pdf*/ NULL, $filename, $target_ip, $target_printer, $print_settings);
                }
		
		@unlink($dir . $filename);
		$this->sub_label_rm_pdf_2($base);
		//die();	
            } else if ($this->get_var('debug') == 't') {
                die(var_dump($dir, $filename, $dir . $filename, $result));
            } else {
                // Arahkan browser untuk mengunduh/menampilkan PDF yang sudah dibuat service Python
                // Jika web server menyajikan folder tmp/, Anda bisa redirect:
                header('Location: /' . $filename);
                exit;
            }
        }
	
    	function sub_print_combo($base)
	{
$regpid = $this->get_var('regpid');
$pid = $this->get_var('pid');


// === Ambil HTML SEP dari endpoint lama (sudah ada di proyek)
// Ganti URL di bawah sesuai yang dipakai sebelumnya (lihat cetak_label.php lama, kunci 'xsep').
$sep_url = "http://localhost/cetak.php?mod=vclaim_no_auth&cmd=print_bpjs&regpid={$regpid}&print=yes&from=kiosk&is_merge=t";
$sep_html = @file_get_contents($sep_url);


// === Ambil HTML TRACER/LABEL
// Jika sebelumnya label/tracer hanya TCPDF, sediakan endpoint HTML minimal.
// Misal sudah ada: mod=mr_tracer, cmd=print_label_html (silakan sesuaikan)
$trc_url = "http://localhost/cetak.php?mod=patient_printpopup_noauth&cmd=print_single_antrian_html&regpid={$regpid}&pid={$pid}&from=kiosk&is_merge=t";
$trc_html = @file_get_contents($trc_url);


// Fallback jika $trc_html kosong — tampilkan placeholder tipis agar tidak blank
if (!$trc_html) {
$trc_html = '<div class="placeholder">TRACER/LABEL belum tersedia sebagai HTML — silakan buat endpoint HTML untuk hasil optimal.</div>';
}


// === Compose satu halaman HTML dengan CSS agar pas 1 kertas (mis. A5 landscape)
// Catatan: service Python biasanya ignore CSS non-standar, gunakan CSS dasar & ukuran mm/px.
$html = "<!DOCTYPE html>
<html>
<head>
<meta charset='utf-8'>
<style>
@page { size: A5 landscape; margin: 8mm; }
body { font-family: Arial, Helvetica, sans-serif; margin:0; padding:0; }
.wrap { display:flex; flex-direction:column; min-height:100vh; }
.row { width:100%; box-sizing:border-box; }

/* Bagian atas (SEP 60%) */
.sep {
  flex: 0 0 60%;           /* tinggi tetap 60% */
  padding:4mm 2mm 2mm;
  border-bottom:1px dashed #000;
  overflow:hidden;         /* biar konten lebih dari 60% tidak meluber */
}

/* Bagian tracer di bawah (40%) */
.tracer-wrap {
  flex: 0 0 40%;           /* tinggi tetap 40% */
  display:flex;
  justify-content:center;  /* center horizontal */
  align-items:center;      /* center vertical */
}
.tracer {
  text-align:center;
  padding:4mm 2mm;
}
</style>
</head>
<body>
<div class='wrap'>
  <div class='row sep'>" . $sep_html . "</div>
  <div class='tracer-wrap'>
    <div class='row tracer'>" . $trc_html . "</div>
  </div>
</div>
</body>
</html>";	


// Keluarkan HTML langsung (biar bisa diakses via URL print_combo)
header('Content-Type: text/html; charset=utf-8');
echo $html;
exit;
}


		function sub_print_single_antrian ($base) /*{{{*/
		{
			$regpid = $this->get_var('regpid', $_REQUEST['regpid']);

			$sql = "SELECT a.single_antrian, a.pid, format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
					COALESCE(b.title, a.title_bebas) AS title_pasien,
					COALESCE(b.name_real, a.nama_bebas) AS nama_pasien, c.name_formal,
					get_name(a.doctor_id) AS nama_dokter, get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'YYYY-MM-DD') AS reg_date,
					COALESCE(' '||LPAD(e.start_hour::varchar, 2, '0')||':'||LPAD(e.start_minute::varchar, 2, '0'), '') AS time_txt,
					(CASE WHEN d.peid IS NOT NULL THEN 'PERJANJIAN' ELSE 'WALK-IN' END) AS asal_booking
				FROM regpatient a
				LEFT JOIN person b ON a.pid = b.pid 
				INNER JOIN department c ON a.current_dept_nr = c.did
				LEFT JOIN perjanjian_for_backup d ON a.regpid = d.regpid
				LEFT JOIN doctor_schedule e ON a.dsid = e.dsid
				WHERE a.regpid = ?";
			$rs = $base->db->Execute($sql, array($regpid));

			ob_start();
			require('code128.php');
		//	$pdf=new PDF_Code128('P', 'mm', array(148, 210));
			$pdf = new PDF_Code128('L', 'mm', 'A5');
			$pdf->AddPage();
			$pdf->SetLeftMargin(0);
			$pdf->SetTopMargin(0);
		//	$pdf->SetMargins(10, 10); 
			$pdf->SetAutoPageBreak(false);

			$pdf->AddFont('TwCenMT','','TwCenMT.php');
			$pdf->AddFont('TwCenMT','B','TwCenMTBold.php');
			$pdf->AddFont('TwCenMT','I','TwCenMTItalic.php');

			$space = 5;
			$print_width = 210;
			$print_height = 148;
			$font_family = 'TwCenMT';
			$font_size = 15;
			$pdf->SetFont($font_family, '', $font_size);
			$pdf->SetXY(0, $space + 4);

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, $rs->fields['asal_booking'], '', 1, 'C');

			$pdf->ln($space + 10);
			$pdf->SetFont($font_family, '', $font_size + 40);
			$pdf->Cell($print_width, 0, $rs->fields['single_antrian'], '', 1, 'C');

			$pdf->ln($space);
			$qr_size = 15;
			$pdf->Image(
				"{$base->kcfg['url']}/qrcode.php?data={$rs->fields['single_antrian']}",
				$pdf->GetX() + (($print_width - $qr_size) / 2),
				$pdf->GetY() + 2,
				$qr_size,
				$qr_size,
				"png"
			);

			$pdf->ln($space + $qr_size);
			$pdf->SetFont($font_family, '', $font_size);
			$pdf->Cell($print_width, 0, $rs->fields['norm'], '', 1, 'C');

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, $rs->fields['nama_pasien'].', '.$rs->fields['title_pasien'], '', 1, 'C');

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, $rs->fields['no_reg'], '', 1, 'C');

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, $rs->fields['name_formal'], '', 1, 'C');

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, $rs->fields['nama_dokter'], '', 1, 'C');

			$tz = date_default_timezone_get() == 'Asia/Jakarta' ? 'WIB' : 'WITA';
			$pdf->ln($space);
			$pdf->Cell($print_width, 0, date('d F Y H:i ', strtotime($rs->fields['reg_date'].' '.$rs->fields['time_txt'])).$tz, '', 1, 'C');

			$pdf->ln($space);
			$pdf->Cell($print_width, 0, 'Silahkan Menunggu Panggilan', '', 1, 'C');

			$file = $rs->fields['pid'].date('_YmdHis').'.pdf';
			$filename = 'tmp/tracer_pdf/'.$file;
	
			$ok = $pdf->Output($file, 'I');
		} /*}}}*/


		function sub_print_single_antrian_html($base) {
    			$regpid = $this->get_var('regpid', $_REQUEST['regpid']);
		
			 $tpl = $base->_get_tpl('single_antrian.html');

    $sql = "SELECT a.single_antrian, a.pid, format_rm(b.pid) AS norm, a.kode_reg||'#'||a.no_reg AS no_reg,
                   COALESCE(b.title, a.title_bebas) AS title_pasien,
                   COALESCE(b.name_real, a.nama_bebas) AS nama_pasien, c.name_formal,
                   get_name(a.doctor_id) AS nama_dokter, to_char(a.reg_date, 'YYYY-MM-DD') AS reg_date,
                   COALESCE(' '||LPAD(e.start_hour::varchar, 2, '0')||':'||LPAD(e.start_minute::varchar, 2, '0'), '') AS time_txt,
                   (CASE WHEN d.peid IS NOT NULL THEN 'PERJANJIAN' ELSE 'WALK-IN' END) AS asal_booking
            FROM regpatient a
            LEFT JOIN person b ON a.pid = b.pid
            INNER JOIN department c ON a.current_dept_nr = c.did
            LEFT JOIN perjanjian_for_backup d ON a.regpid = d.regpid
            LEFT JOIN doctor_schedule e ON a.dsid = e.dsid
            WHERE a.regpid = ?";
    $rs = $base->db->Execute($sql, array($regpid));

	$qr_src = "{$base->kcfg['url']}/qrcode.php?data=" . $rs->fields['single_antrian'];

	$tpl->assign(array(
		'VNAMA_PASIEN'          => $rs->fields['nama_pasien'],
		'NO_ANTRIAN'   		=> $rs->fields['single_antrian'],
                'VNO_RM'                => $rs->fields['norm'],
                'VNO_REGIS'             => $rs->fields['no_reg'],
                'VPOLI'                 => $rs->fields['name_formal'],
		'VDPJP'			=> $rs->fields['nama_dokter'],
		'VTGL'			=> $rs->fields['reg_date'] . $rs->fields['time_txt'],
		'QR'			=> $qr_src
        ));


			$this->tpl = $tpl;
}

}


?>

