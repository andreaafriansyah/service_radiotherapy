<?php
/**
 * @author      : RINO <rino@terakorp.com>
 * @author      : dadan <developer7@gmail.com>
 * Class Name   : uploaded_file
 * Created Date : Fri Dec  7 16:21:01 PST 2007 
 * Description  : Class untuk membangun module upload file data medis, untuk memfasilitasi dokumen hard copy yang akan di attach
                  kedalam aplikasi.
*/

class mom_child extends patient
{
	var $tpl = "";
	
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
        else return $this->sub_list_mom_edit($base);
    }/*}}}*/

	function sub_list_mom_edit($base)/*{{{*/
	{
   		//$base->db->debug = true;
		$regpid_bayi = @intval($this->get_var('regpid'));
		$pid_bayi	= @intval($this->get_var('pid'));
		$pid = @intval($this->get_var('rm'));
		$hnsid = $this->Q['hnsid'];
		$first_enter = $this->get_var('first_enter');
		$act = $this->get_var('act');
		$mcid = $this->get_var('mcid');
		
		$dt = new dateparse;
		$tpl  = $base->_get_tpl('edit_mom_child.html');
		$tpl->defineDynamicBlock('row');
		
                                        
		//$colisi = $this->_get_colisi();
		$hcid = @intval($this->get_var('hcid'));
       	if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
    		
        $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
        $rs2 = $base->dbquery($sql);
		
		
		/*$sql = "SELECT a.regpid,a.pid,e.name_real,e.name_marga,a.current_dept_nr,a.current_bed_nr,b.is_temp_closed AS class_closed,b.class_name,e.sex,a.is_in_dept,
								c.is_temporary_closed AS room_closed,c.room_prefix,c.hrid,c.room_nr,
								d.is_temporary_closed AS bed_closed,d.hbid,d.status,d.bed_nr,
								(CASE WHEN d.description IS NULL THEN d.bed_prefix ELSE d.description END) as  description,a.reg_date,d.start_booked 
				FROM regpatient a,hotel_class b,hotel_room c,hotel_bed d,person e 
				WHERE (a.regpid={$regpid} AND a.pid=e.pid AND a.is_inpatient='t' AND 
						a.is_discharged='f' AND a.current_bed_nr=d.hbid AND d.hrid=c.hrid AND c.hcid=b.hcid)";
		$rs1 = $base->dbquery($sql);*/
				
		//static assign
    	$tpl->Assign(array(
		'TITLE'	=>	$base->getLang('Transfer Pasien Ke Ruang Inap'),
		'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Pasien Di Transfer Ke Ruangan Kelas'),
		'RUANG_/_KAMAR'    => $base->getLang('Ruang'),
		'NO._TEMPAT_TIDUR' => $base->getLang('No Tempat Tidur'),
		'NAMA_PASIEN_MOM'      => $base->getLang('Nama Pasien Mom'),
		'TANGGAL_REG'      => $base->getLang('Tanggal Registrasi Mom'),				
		'NO_PASIEN'        => $base->getLang('No.Registrasi MOM'),
		'STATUS'           => $base->getLang('Status'),
		'TUTUP'		       => $base->getLang('tutup'),
		'NO_RM'	           => $base->getLang('No. Rekam Medis Mom'),
		'NO_RM_BAYI'       => $base->getLang('No. Rekam Medis Child'),
		'NAME_BAYI'		   => $base->getLang('Nama Pasien Child'),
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
		'REGPID_BAYI'	   => $regpid_bayi,
		'PID_BAYI'			=> $pid_bayi,
		'PID_RM'			=> $this->get_var('rm'),
		
        ));
		//$tpl->assign('row','');
		if($act==1){
			if($pid!=''){
				$addsql = " AND a.pid = $pid";
			}
		
			$sql = "SELECT b.mcid,a.pid as pidmom,a.no_reg,c.name_real as mom,date(a.reg_date) as reg_masuk,b.childpid as pidanak, c.title
							,a.current_bed_nr,(SELECT name_real FROM person WHERE pid = b.childpid) as name_anak,a.regpid
					FROM regpatient a
					JOIN mom_child b ON a.regpid = b.regpid
					LEFT JOIN person c ON a.pid = c.pid
					WHERE a.is_inpatient='t'  $addsql ORDER BY a.reg_date DESC";		
			#echo '<pre>'.$sql.'</pre>';
			$rs = $base->dbquery($sql);
			
			
			
			if ($rs->EOF)
			{
				$tpl->assign('row','');
			}
			$roompre=''; $roomnr='';		
			while (!$rs->EOF)
			{
				$kelas = $base->dbgetone('SELECT class_name FROM vhotel_allbed  WHERE hbid='.$rs->fields['current_bed_nr']);
				$status = '	"?mod=act_pasien_transfer&regpid='.$this->get_var('regpid').'&hbid='.$this->get_var('hbid').'&pid='.$this->get_var('pid').
									'&nama='.$this->get_var('nama').'&new_hbid='.$rs->fields['hbid'].'&kelas='.$rs1->fields['class_name'].'&new_kelas='.$rs->fields['class_name'].'
									
									';
				$warnanya = $exbed['color'];
				if($warnanya=="") $warnanya = $colisi[$col];
				$tpl->assignDynamic('row', array(
				'ROOMNO'   => $kelas,
				'BEDNO'    => "{$rs->fields['description']} ",
				'SEXIMG'   => $img,
				'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
				'NOREG'    => $rs->fields['no_reg'],
				'VRM'		=> $this->get_medical_record_id($rs->fields['pidmom']),
				'VPID_MOM'	=> $rs->fields['pidmom'],
				'VRM_BAYI'	=> $this->get_medical_record_id($rs->fields['pidanak']),
				'VNAME_BAYI'	=> $rs->fields['name_anak'],
				'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
				'VTANGGAL_REG' => $dt->dbtstamp2string($rs->fields['reg_masuk']),					
				'BGCOL'    => $colisi[$col],
				'IDPASIEN' => $rs->fields['pid'],
				'VSTATUS'  => ($status =='') ? $img_empty : $status,
				'BEDTYPE'  => $exbed['text'],
				'CBEDTYPE' => $warnanya,
				'NAMA_MOM'	=> $rs->fields['mom']." ".$rs->fields['title'],
				'VMCID'		=> $rs->fields['mcid'],
				'VREGPID_MOM'	=> $rs->fields['regpid'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}elseif($act==2){
			if($mcid!=''){
				$ok = $base->dbquery("update mom_child SET childpid=".$pid_bayi.",child_regpid=".$regpid_bayi." WHERE mcid=".$mcid);
				if($ok){
					die("<script language=\"javascript\">alert('Data Sukses disimpan');window.opener.location.replace('?mod=patient_view_admit&pid={$pid_bayi}&regpid={$regpid_bayi}&rnd={$rnd}&".MYSID."');window.close();</script>");
				}else{
					die("<script language=\"javascript\">alert('Data Gagal disimpan');window.close();</script>");
				}
				echo "update mom_child SET childpid=".$pid_bayi.",child_regpid=".$regpid_bayi." WHERE mcid=".$mcid;
			}
		}else {
			$tpl->assign('row','');
		}
        $this->tpl = $tpl;
	}/*}}}*/

# Function Name   : sub_act_add_file($base)
# Author          : rio@terakorp.com
# Create Date     : Wed Dec 12 10:57:28 PST 2007
# Description     : Fungsi untuk menangani aksi upload file hasil scan, 
#                   File hasil upload disimpan di lokal direktori dengan nama direktori menggunakan 10 digit nomer pid.
#                   Nama file disesuaikan dengan kategori (see: table scan_file_group) dengan format : <cat_group><visit_no><no_urut>.jpg 
  function sub_act_add_file($base)/*{{{*/
  {
    $pid 	= $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $va 	= $this->get_var('va');
    $sfgid 	= $this->get_var('sfgid');
   
    $pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
    $source_dir = $this->mst_dir;
    $dir = $source_dir . $pid_folder . '/';

    if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
    {
      mkdir($source_dir."/".$pid_folder,0777);
    }

    //Start Upload
    $files = $base->get_uploaded_files('upload_file',array("jpg"),false);
    if (count($files) > 0)
    {
      $group_name = $base->dbGetOne("SELECT group_name FROM scan_file_group WHERE sfgid={$sfgid}");
      $handle=opendir($dir);
      $max=0;
      while (false !== ($file = readdir($handle)))
      {
        $match = preg_match("/".$group_name.$va."/i",$file);
		$is_file = is_file($dir.$file);
        if(!$is_file)
        {
          continue;
        }
		if(!$match)
        {
          continue;
        }
        $no_urut=intval(substr($file,-7,4));

        if($no_urut > $max)
        {
          $max = $no_urut;
        }
      }
      $next_urut=$this->add_zero($max+1,4);
      closedir($handle);
      
      $namafile = $group_name.$va.$next_urut.'.jpg';
      $fp = fopen($dir.$namafile,'w');
      fwrite($fp,$files[0]['content']);
      fclose($fp);
	  //break;
      die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=uploaded_file&cmd=list_uploaded_file&pid=".$pid."&regpid=".$regpid."&cat_no=".$cat_no."&va=".$va."&urut=".$next_urut."&cat_name=".$group_name."&".MYSID."');</SCRIPT>");
    }

  }/*}}}*/
  
  function sub_act_del_file($base)/*{{{*/
  {
	$is_del = @unlink($this->get_var('img_file')) or 
				die('<script>alert("File can not be deleted"); window.history.back(-1);</script>');
	die('<script>window.history.back(-1)</script>');
	
  }/*}}}*/

  	
	/*------------- PRIVATE function ------------*/
	function get_file_extension($filename) /*{{{*/
	{
		if(empty($filename)) return;
		$dotsplit = explode(".",$filename);
		$last = count($dotsplit);
		$ext = $dotsplit[$last-1];
		return $ext;
	}/*}}}*/
	
	function get_filenames($pid,$cat_name,$va) /*{{{*/
	{
		$arr_file = array();
		// Initiating Folder
		$pid_folder = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
		$source_dir = $this->mst_dir;
		$dir = $source_dir . $pid_folder . '/';
		
		$supported_type = array('jpg','jpeg');
		if (is_dir($dir)) 
		{
			if ($dh = opendir($dir)) 
			{
				while (($file = readdir($dh)) !== false) 
				{
					$filetype = filetype($dir . $file);
					
					$ext = strtolower($this->get_file_extension($file));
					
					#---Kalo bukan gambar LEWAT AJE!!!---
					if(!in_array($ext,$supported_type))	continue;
					
					// Khusus ngitungnye untuk kategori yg dimaksud ajaa
					#echo $cat_name.$va." ------- ". $file."<br>";
					$match = @preg_match("/".$cat_name.$va."/i",$file);
					
					if(!$match)	continue;
					
					// ADa.. itung !
					#echo $file."<br>";
					$arr_file[] = $file;
				}
				closedir($dh);
			}
		}
		
		// REturn nama file in array form
		return $arr_file;
		
	} /*}}}*/
	
	function sub_list_mom_child ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('list_mom_child.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval(preg_replace('/\D/', '', $this->get_var('pid')));
		$norm = $this->get_var('norm');
		$no_rm = @intval(str_replace("-", "", $norm));
		$nama_pasien = $this->get_var('nama_pasien');

		$addSQL = "";
		if ($no_rm)
			$addSQL .= " AND a.pid = ".$no_rm;

		if ($nama_pasien)
			$addSQL .= " AND LOWER(b.name_real) LIKE LOWER('%$nama_pasien%')";

		$sql = "SELECT a.pid, a.regpid, b.name_real, a.no_reg, a.reg_date, a.doctor_id, c.class_name, c.class_name,
					c.room_prefix, c.bed_nr
				FROM regpatient a
				INNER JOIN person b ON b.pid = a.pid
				INNER JOIN vhotel_allbed c ON c.hbid = a.current_bed_nr
				WHERE b.sex = 'f' AND a.is_discharged IS FALSE AND a.is_inpatient IS TRUE AND a.current_dept_nr = 5
					AND c.hcid <> 61 AND a.regpid NOT IN (select child_regpid FROM mom_child) $addSQL
				ORDER BY DATE(a.reg_date), b.name_real";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'VPID_IBU'		=> $rs->fields['pid'],
				'VREGPID_IBU'	=> $rs->fields['regpid'],
				'VNO_RM'		=> $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'	=> $rs->fields['name_real'],
				'VNOREG'		=> $rs->fields['no_reg'],
				'VREGDATE'		=> $dp->dbtstamp2stringina($rs->fields['reg_date']),
				'VDOK'			=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
				'VCLASS'		=> $rs->fields['class_name'],
				'VROOM'			=> $rs->fields['room_prefix'].' - '.$rs->fields['bed_nr'],
			));

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'TITLE'		=> $base->getLang('List Registrasi Ibu'),
			'VREGPID'	=> $regpid,
			'VPID'		=> $pid,
			'NORM'		=> $base->getLang('No. RM'),
			'VNORM'		=> $norm,
			'NAMA'		=> $base->getLang('Nama Pasien'),
			'VNAMA'		=> $nama_pasien,
			'NOREG'		=> $base->getLang('No. Registrasi'),
			'REGDATE'	=> $base->getLang('Tanggal Registrasi'),
			'DOK'		=> $base->getLang('Nama Dokter'),
			'CLASS'		=> $base->getLang('Kelas'),
			'ROOM'		=> $base->getLang('Ruangan'),
			'LIHAT'		=> $base->getLang('Lihat'),
			'TUTUP'		=> $base->getLang('Tutup'),
			'PILIH'		=> $base->getLang('Pilih'),
			'SID'		=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_add_mom_child ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('add_mom_child.html');

		$dp = New DateParse;
		$tpl->defineDynamicBlock('row');
		$pid_bayi = @intval($this->get_var('pid_bayi'));
		$regpid_bayi = @intval($this->get_var('regpid_bayi'));
		$pid_ibu = @intval($this->get_var('pid_ibu'));
		$regpid_ibu = @intval($this->get_var('regpid_ibu'));

		$sql = "SELECT *, b.name_real AS nama_bayi, b.title AS title_bayi
				FROM regpatient a
				INNER JOIN person b ON b.pid = a.pid
				INNER JOIN vhotel_allbed c ON c.hbid = a.current_bed_nr
				WHERE a.is_discharged IS FALSE
					AND a.is_inpatient IS TRUE AND a.current_dept_nr = 5
				    AND a.regpid = $regpid_bayi AND a.pid = ".$pid_bayi;
		$rs = $base->dbQuery($sql);

		$sql = "SELECT *, b.name_real AS nama_ibu, b.title AS title_ibu
				FROM regpatient a
				INNER JOIN person b ON b.pid = a.pid
				INNER JOIN vhotel_allbed c ON c.hbid = a.current_bed_nr
				WHERE a.is_discharged IS FALSE
					AND a.is_inpatient IS TRUE AND a.current_dept_nr = 5
				    AND a.regpid = $regpid_ibu AND a.pid = ".$pid_ibu;
		$rsd = $base->dbQuery($sql);

		$tpl->assign(array(
			'TITLE'		=> $base->getLang('Sambungkan Registrasi Bayi Dengan Registrasi Ibu'),
			'VPID_BAYI'		=> $pid_bayi,
			'VREGPID_BAYI'	=> $regpid_bayi,
			'VRM_BAYI'		=> $this->get_medical_record_id($pid_bayi),
			'VNAMA_BAYI'	=> $rs->fields['nama_bayi'].', '.$rs->fields['title_bayi'],
			'VPID_IBU'		=> $pid_ibu,
			'VREGPID_IBU'	=> $regpid_ibu,
			'VRM_IBU'		=> $this->get_medical_record_id($pid_ibu),
			'VNAMA_IBU'		=> $rsd->fields['nama_ibu'].', '.$rs->fields['title_ibu'],
			'CBJAM'			=> '<select class="float" name="h" id="h" style="width:20%">'.$dp->get_combo_option_hour(date('H')).'</select>',
			'CBMENIT'		=> '<select class="float" name="i" id="i" style="width:20%">'.$dp->get_combo_option_minute(date('i')).'</select>',
			'VBAYI_NO'		=> @intval($base->dbGetOne("SELECT COUNT(mcid) FROM mom_child WHERE mompid = $pid_ibu AND regpid = ".$regpid_ibu)) + 1,
			'SAVE'			=> $base->getLang('Simpan'),
			'BACK'			=> $base->getLang('Kembali'),
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_act_mom_child ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->beginTrans();

		//CEK SUDAH ADA PUNYA IBU ATAU BELUM
		$cek = $base->dbGetOne("SELECT mompid FROM mom_child WHERE childpid = ".$this->get_var('pid_bayi'));
		if ($cek) {
			$mcid = $base->dbGetOne("SELECT mcid  FROM mom_child WHERE childpid = ".$this->get_var('pid_bayi'));
			$record = array();
			$record['mompid'] = $this->get_var('pid_ibu');
			$record['childpid'] = $this->get_var('pid_bayi');
			$record['oboid'] = $this->get_var('oboid', NULL);
			$record['panjang'] = $this->get_var('panjang');
			$record['berat'] = $this->get_var('berat');
			$record['peneng'] = $this->get_var('label').'#'.$this->get_var('bayi_ke');
			$record['kel_fisik'] = $this->get_var('kel_fisik');
			$record['regpid'] = $this->get_var('regpid_ibu');
			$record['child_regpid'] = $this->get_var('regpid_bayi');
			$record['create_id']	= $record['modify_id'] = $_SESSION['userdata']->pid;
			$record['child_reg_date']	= $record['modify_id'] = $_SESSION['userdata']->pid;
			$record['labor_que'] = $this->get_var('kelahiran_ke');
			$record['single_multiple_labor'] = $this->get_var('tunggal_kembar');
			$record['spontan_labor'] = $this->get_var('kelahiran_normal');
			$record['jml_kembar'] = $this->get_var('jml_kembar');
			$record['doctor_id'] = $record['doctor_id_p'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".@intval($this->get_var('regpid_bayi')));

			$sql = "SELECT * FROM mom_child WHERE mcid = ".$mcid;
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getUpdateSQL($rs, $record);
			$ok = $base->dbQuery($sqli);
		}//CEK SUDAH ADA PUNYA IBU ATAU BELUM
		else{
			$record = array();
			$record['mompid'] = $this->get_var('pid_ibu');
			$record['childpid'] = $this->get_var('pid_bayi');
			$record['oboid'] = $this->get_var('oboid', NULL);
			$record['panjang'] = $this->get_var('panjang');
			$record['berat'] = $this->get_var('berat');
			$record['peneng'] = $this->get_var('label').'#'.$this->get_var('bayi_ke');
			$record['kel_fisik'] = $this->get_var('kel_fisik');
			$record['regpid'] = $this->get_var('regpid_ibu');
			$record['child_regpid'] = $this->get_var('regpid_bayi');
			$record['create_id']	= $record['modify_id'] = $_SESSION['userdata']->pid;
			$record['child_reg_date']	= $record['modify_id'] = $_SESSION['userdata']->pid;
			$record['labor_que'] = $this->get_var('kelahiran_ke');
			$record['single_multiple_labor'] = $this->get_var('tunggal_kembar');
			$record['spontan_labor'] = $this->get_var('kelahiran_normal');
			$record['jml_kembar'] = $this->get_var('jml_kembar');
			$record['doctor_id'] = $record['doctor_id_p'] = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".@intval($this->get_var('regpid_bayi')));

			$sql = "SELECT * FROM mom_child WHERE mcid = -1";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs, $record);
			$ok = $base->dbQuery($sqli);
		}

		if ($base->db->debug) {
			$base->db->RollbackTrans();
			die('DEBUG');
		}

	 	$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = ".$this->get_var('regpid_bayi'));	

		if ($ok) {
			$base->db->CommitTrans();
			die('<script language="javascript">
				alert(\'Data Sukses disimpan\');
				 window.opener.location.replace(\'index5.php#m/patient/registration_detail/?pid='.$this->get_var('pid_bayi').'&regpid='.$this->get_var('regpid_bayi').'&regnum='.$noreg.'\');			
				window.close();
			</script>');
		} else {
			$base->db->RollbackTrans();
			die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
		}
	} /*}}}*/
}
?>
