<?php
/**
 * @author cv  : icep@terakorp.com
 * 09-10-2014
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class backup_rm extends rekam_medis
{
	var $tpl = "";
	var $modname = "Backup RM";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function backup_rm(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Backup RM: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Backup RM: no submenu '$submenu' function");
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
		else htmldie("Backup RM: no submenu '$submenu' function");
		return $this;
	} /*}}}*/

    /**
     * sub_backup_form_rm
     * form utama untuk proses backup data person
     * @author cv 09-10-2014
    */
	function sub_backup_form_rm($base)/*{{{*/
	{
		//echo('undercontruction');
        $tpl = $base->_get_tpl('backup_form_rm.html');
		
        $keterangan = $base->getLang('Fasilitas Backup data identitas pasien digunakan untuk membackup data pasien dimana pasien tersebut belum pernah ada kunjungan
                        dan nomor rekam medisnya akan digunakan oleh pasien baru yang akan registrasi.
                        Data pasien yang di backup masih bisa di restore dan akan mendapatkan nomor rekam medis yang baru.
                        Proses ini membutuhkan otorisasi akses, silahkan hubungi pihak yang berwenang.');
		$tpl->assign(array(
            'KETERANGAN'=> $base->getLang($keterangan),
            'Patient Information'   => $base->getLang('Patient Information'),
            'Backup Information'    => $base->getLang('Backup Information'),
			'TITLE'		=>	$base->getLang('Backup Data Identitas Pasien'),
			'No. RM'	=>	$base->getLang('No. RM'),
			'Nama'		=>	$base->getLang('Nama'),
			'Jenis Kelamin'	=>	$base->getLang('Jenis Kelamin'),
			'Alamat'	=>	$base->getLang('Alamat'),
			'No. Telp'	=>	$base->getLang('No. Telp'),
			'NO_KTP'	=> $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tgl. Lahir'),
			'Status'    => $base->getLang('Status'),
			'Agama'     => $base->getLang('Agama'),
			'Email'     => $base->getLang('Email'),
            'Ket Backup'=> $base->getLang('Keterangan Backup'),
            'Tgl.Backup'=> $base->getLang('Tanggal/ Jam Backup'),
            'User Backup'   => $base->getLang('User Backup'),
            'Status Backup'	=> $base->getLang('Status Backup'),
			'vpid'		=>	'',	
			'sid'		=>	MYSID,
			
			
			'CONFIRM'		=>	$base->getLang('Edit data identitas pasien ini ?'),
            
            'No.Kunjungan'	=>	$base->getLang('No. Kunjungan'),
    		'Tgl.Masuk'		=>	$base->getLang('Tgl. Masuk'),
    		'Tgl.Keluar'	=>	$base->getLang('Tgl. Keluar'),
    		'Tipe_Kunjungan'=>	$base->getLang('Tipe Kunjungan'),
    		'Unit_Layanan'	=>	$base->getLang('Unit Layanan'),
    		'Dokter'		=>	$base->getLang('Dokter'),
    		'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
    		'Diagnosa Akhir'=>	$base->getLang('Diagnosa Akhir'),
    		'User'			=>	$base->getLang('User'),
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_jsonRMListXXX($base)/*{{{*/
	{
		$pid = strtolower($this->get_var('pid'));		
	    $key  = strtolower($this->get_var('akey'));
		
		if(eregi('-', $key)) $key = str_replace('-','', $key);
				
		$sql = "SELECT pid, name_real FROM person WHERE pid>2 AND pid = $key";
		$rs = $base->dbQuery($sql);
		
		$res['results'] = array();
		while(!$rs->EOF) {
			$res['results'][] = array(
						'value' => $this->get_medical_record_id($rs->fields['pid'])." | ".$rs->fields['name_real'],
						'info' => '',
						'id' => $rs->fields['pid']
				);
				
			$rs->moveNext();
		}
		
		header("Content-Type: application/json");
    	echo json_encode($res);exit;
	}/*}}}*/

    
	/**
     * sub_json_cek_rm
     * digunakan untuk pengecekan rm antara tabel person dan tabel person_backup
     * jika data di person_backup sudah ada maka data di person tidak bisa di backup walaupun pid berbeda
     * @author cv 09-10-2014
    */
	function sub_json_cek_rm($base)/*{{{*/
	{
		$pid = str_replace("-","",$this->get_var('pid', 'null'));
		$act = $this->get_var('act', 'null');

		if($act) {
			$sql = "SELECT a.pid, name_real,title, sex, addr_str1, COALESCE(ph_nr,'') as ph_nr, COALESCE(mobile_nr1,'') as mobile_nr1 
								, to_char(a.date_birth, 'dd Month YYYY') as tgl_lahir
								, a.birth_place, a.nat_id_nr, a.status, a.religion,a.email, a.is_backup, a.status_backup
							FROM person a WHERE a.pid=$pid AND a.merge_pid IS NULL";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF) {
				$sex = ($rs->fields['sex']=='m')?$base->getLang('Laki-laki'):$base->getLang('Perempuan');
			}
			
			if(!$rs->EOF)
			{
				$jml_kunj = $base->dbgetone("select count(regpid) FROM regpatient WHERE pid=".$rs->fields['pid']);
                $hasil = array(			
					'err'				=>	0,	
					'pid'				=> $rs->fields['pid'],
					'regpid'		    => $rs->fields['regpid'],
					'no_rm' 		    => $rs->fields['pid'],//$this->get_medical_record_id($rs->fields['pid']), // 
					'nama' 			    => $rs->fields['name_real'],
                    'title' 			=> $rs->fields['title'],
					'sex'				=> $sex,
					'alm'				=> $rs->fields['addr_str1'],
					'telp'			    => $rs->fields['ph_nr'],
					'hp'				=> $rs->fields['mobile_nr1'],
					'tg_lahir' 	        => $rs->fields['tgl_lahir'],
					'tmp_lahir'	        => $rs->fields['birth_place'],
					'ktp'		        => $rs->fields['nat_id_nr'],
					'status'		    => $rs->fields['status'],
					'agama'			    => $rs->fields['religion'],
					'email'			    => $rs->fields['email'],
                    'is_backup'			=> $rs->fields['is_backup'],
                    'status_backup'	    => $rs->fields['status_backup'],
                    'jml_kunj'          => $jml_kunj,
                    'sid'               => MYSID
					);			
			} else 
				$hasil = array('err' => 1, 'message' => $base->getLang('Tidak ada data'));
			
			echo json_encode($hasil);exit;
		}		
	}/*}}}*/
    
    /**
     * sub_json_cek_rm_detail
     * digunakan untuk menampilkan detail data kunjungan pasienS
     * @author cv 09-10-2014
    */
    function sub_json_cek_rm_detail($base)/*{{{*/
	{
		$pid = strtolower($this->get_var('pid'));	
		$d = new dateparse;
		if(eregi('-', $key)) $key = str_replace('-','', $key);
				
		$sql = "SELECT
              a.regpid,a.pid,a.discharge_date,a.reg_date,is_discharged,
              (SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) AS dept,
              (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
			  , a.create_id as pid_user, a.referrer_notes as diag_awal, a.v_counter 
              , (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE get_name(a.pid) END) as nm_pasien
		    FROM regpatient a
            WHERE pid='{$pid}' 
                AND parent_regpid IS NULL 
            order by a.regpid DESC LIMIT 10";
		$rs = $base->dbQuery($sql);
		
		//$res['results'] = array();
		while(!$rs->EOF) {
            $tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	  
            if($tipe_2=='Rawat Jalan')
            {
                $nilai_2='OP' . $rs->fields['v_counter'];
                $no+=1;
            }
            else
            {
                $nilai_2='IP' . $rs->fields['v_counter'];
                $ni+=1;
            }
            if($rs->fields['is_discharged']=='f') 
            {
                $class = 'class=cito';	  
                $status = $base->getLang('Aktif');
                $s1 = '<b>';	  
                $s2 = '</b>';	  
            }
            else
            {
                $class = '';	
                $status = $base->getLang('Discharged');	 
                $s1 = '<i>';
                $s2 = '</i>';
            }
	
            $diagAwal = $rs->fields['diag_awal'];
	        $diagAkhir = $base->dbGetOne('SELECT i.nama FROM patient_icd pi, icd10 i WHERE i.icdid=pi.icdid AND pi.regpid='.$rs->fields['regpid'].' ORDER BY pi.paid DESC LIMIT 1');
			//$res['results'][] = array(
            $res[] = array(
						'noreg'       => $s1.$this->get_admit_id($rs->fields['regpid']).$s2,
                        'tgl'         => $s1.$d->dbtstamp2stringlong($rs->fields['reg_date']).$s2,
                		'tglkeluar'   => $s1.$d->dbtstamp2stringlong($rs->fields['discharge_date']).$s2,
                        'dept'        => $s1.$rs->fields['dept'].$s2,
                        'doctor'      => $s1.$rs->fields['doctor'].$s2,
                        'pid'         => $rs->fields['pid'],
                        'regpid'      => $rs->fields['regpid'],
                        'class'       => $class,
                        'status'      => $s1.$status.$s2,
                		'diagawal'    => $diagAwal,
                		'diagakhir'   => $diagAkhir,
                		'user'	      => $this->_get_patient_name($base,$rs->fields['pid_user']),
                        'tipe'        => $nilai_2,
                        'npasien'     => $rs->fields['nm_pasien'],
				);
				
			$rs->moveNext();
		}
		//die($res);
		header("Content-Type: application/json");
    	echo json_encode($res);exit;
	}/*}}}*/
    
	
	function _cekUangMuka($base, $pid)/*{{{*/
	{
		$sql = "SELECT deposit FROM person WHERE pid=$pid";
		$deposit = $base->dbGetOne($sql);
		if($deposit>0) return true;
		else return false;
	}/*}}}*/
	
	function sub_backup_form_rm_act($base)/*{{{*/
	{   
	    //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$pid = $this->get_var('pid');
		$description = $this->get_var('description');
        //echo "pid=".$pid." desc=".$description;
        
        // Cek dahulu jika ada Uang Muka
		$cekDP = $this->_cekUangMuka($base, $pid);
		if($cekDP) {
			$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' masih ada uang mukanya, terlebih dahulu lakukan pengembalian uang muka terhadap pasien yang bersangkutan.');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_form_rm&'.MYSID.'\');
				</script>');
		}
		
        //cek dulu pid nya sudah ada di person_backup belum? kalau sudah ada berarti sudah di backup, proses stop!
        $cekPID_backup = $base->dbgetone("SELECT pid FROM person_backup WHERE pid =".$pid);
        if($cekPID_backup) {
			$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' sudah ada di data backup.');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_form_rm&'.MYSID.'\');
				</script>');
		}
        
        // proses backup di simpan di fungsi terpisah supaya bisa digunakan di modul lain juga (modul pasien)
        $ok = $this->_act_backup_rm($base,$pid,$description);
        
		if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            die('<script language="javascritp">
				alert(\''.$base->getLang('Proses GAGAL !!!').'\');
				window.location.replace(\'?mod=backup_rm&cmd=backup_form_rm&'.MYSID.'\');
			</script>');   
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
    		die('<script language="javascript">
    				alert(\''.$base->getLang('Data sudah tersimpan').'\');
    				window.location.replace(\'?mod=backup_rm&cmd=backup_form_confirm_edit_rm&pid='.$pid.'&'.MYSID.'\');
    			</script>');  
		} 
        
	}/*}}}*/
    
    /**
     * sub_backup_form_confirm_edit_rm
     * form untuk konfirmasi proses edit data person
     * @author cv 14-10-2014
    */
	function sub_backup_form_confirm_edit_rm($base)/*{{{*/
	{
		//echo('undercontruction');
        $tpl = $base->_get_tpl('backup_form_confirm_edit_rm.html');
		$pid = $this->get_var('pid');	
        $d = new dateparse;
        	
        $keterangan = $base->getLang('Proses Backup data pasien berhasil. Sekarang data pasien dapat di update/edit untuk digunakan oleh pasien baru.
                        Apabila data akan di restore/dikembalikan silahkan lakukan proses Restore Data Identitas, 
                        maka data pasien yang di backup akan di kembalikan dengan nomor Rekam Medis yang baru.');
        
        $sql = "SELECT a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                    , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email,b.description
                    ,get_name(a.backup_id) as user,date(a.backup_time) as tgl_backup,a.backup_time,b.status_backup
                FROM person_backup a , person_backup_history b 
                WHERE a.pid = b.pid AND b.backup_type=0 AND b.status_backup=0
                AND a.pid=".$pid." ";
    	$rs = $base->dbQuery($sql);
        
        if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
        }
        
        if($rs->fields['status_backup']!=''){
            $status_backup = ($rs->fields['status_backup']=='0')? 'Not Used' : 'Used';
        }
        
        $phone = "";
        if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
            $phone .= "(".$rs->fields['ph_code'].")  "; 
        }
        if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
            $phone .= $rs->fields['ph_nr'];
        }
        if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
            $phone .= " / ".$rs->fields['mobile_nr1'];
        }
        
		$tpl->assign(array(
            'KETERANGAN'=> $base->getLang($keterangan),
            'Patient Information'   => $base->getLang('patient backup information'),
            'Backup Information'    => $base->getLang('Backup Information'),
			'TITLE'		=> $base->getLang('Backup Data Identitas Pasien'),
			'No. RM'	=> $base->getLang('No. RM'),
			'Nama'		=> $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	=> $base->getLang('Alamat'),
			'No. Telp'	=> $base->getLang('No. Telp'),
			'NO_KTP'	=> $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
			'Status'    => $base->getLang('Status'),
			'Agama'     => $base->getLang('Agama'),
			'Email'     => $base->getLang('Email'),
            'Ket Backup'=> $base->getLang('Keterangan Backup'),
            'Tgl.Backup'=> $base->getLang('Tanggal/ Jam Backup'),
            'User Backup'   => $base->getLang('User Backup'),
            'Status Backup'	=> $base->getLang('Status Backup'),
			'sid'		=> MYSID,
			'CONFIRM'	=> $base->getLang('Edit data identitas pasien ini ?'),
            
            'vpid'		=> $rs->fields['pid'],
            'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
            'vno_ktp'   => $rs->fields['nat_id_nr'],
            'vnama'     => $rs->fields['name_real'].", ".$rs->fields['title'],
            'vttl'      => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
            'vsex'      => $sex,
            'vstatus'   => $rs->fields['status'],
            'vagama'    => ucfirst($rs->fields['religion']),
            'vemail'    => $rs->fields['email'],
            'valamat'   => $rs->fields['addr_str1'],
            'vtelp'     => ($phone=='')? '-' : $phone,
            'vtgl_backup'   => $d->isodate2stringina($rs->fields['tgl_backup'])." / ".$d->dbtstamp2stringtime($rs->fields['backup_time']),
            'vuser'     => $rs->fields['user'],
            'vstatus_backup'=> $status_backup,
            'vdescription'=> $rs->fields['description'],
		));
		$this->tpl = $tpl;
	}/*}}}*/
    
    /**
     * sub_backup_rm_list
     * menampilkan list data person yang di backup ke tabel person_backup
     * @author cv 14-10-2014
    */
	function sub_backup_rm_list($base)/*{{{*/
	{
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('backup_rm_list.html');
        $tpl->defineDynamicBlock('row');
		$pid  = str_replace("-","",$this->get_var('pid', ''));
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        $stat_backup  = $this->get_var('stat_backup','');
        $is_restore   = $this->get_var('is_restore','');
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
        	
        $addSQL = '';
        if($pid!=''){
            $addSQL .= " AND a.pid=".$pid;
        }else{
            $addSQL .= " AND DATE(a.backup_time) BETWEEN DATE('".$tgl1."') AND DATE('".$tgl2."') ";
        }
        
        if($stat_backup!='')
            $addSQL .= " AND a.pid IN (SELECT x.pid FROM person x WHERE x.pid=a.pid AND x.status_backup='".$stat_backup."')";
            
        if($is_restore!='')
            $addSQL .= " AND a.is_restore ='".$is_restore."'";
            
        
        $sql = "SELECT a.pbid,a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                      , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email
                      ,get_name(a.backup_id) as user,date(a.backup_time) as tgl_backup,a.backup_time,b.description as ket_backup
                      , (SELECT bb.status_backup FROM person bb WHERE bb.pid = b.pid) status_backup, a.is_restore
                      ,get_name(r.create_id) as user_restore,date(r.create_time) as tgl_restore,r.create_time as time_restore,r.new_pid,r.description as ket_restore
                FROM person_backup a 
                LEFT JOIN person_backup_history b ON (a.pid = b.pid AND b.backup_type=0 AND b.status_backup=0)
                LEFT JOIN person_backup_history r ON (a.pid = r.pid AND r.backup_type=1 AND r.status_backup=2 AND a.is_restore IS TRUE)
                WHERE 1=1
                ".$addSQL."
                ORDER BY a.backup_time
                ";
    	$rs = $base->dbQuery($sql);
        
        //halaman cp 19-09-2014
        if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v)
        {
            if($k!='row' && $k!='mod')$add_link .= "&cmd=backup_rm_list&".$k."=".$v;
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
            
            if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
            }
            
            if($rs->fields['status_backup']!=''){
                $status_backup = ($rs->fields['status_backup']=='0')? '<strong style="color:red;">Not Used</strong>' : '<strong style="color:blue;">Be Used</strong>';
            }
            
            $phone = "";
            if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
                $phone .= "(".$rs->fields['ph_code'].")  "; 
            }
            if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
                $phone .= $rs->fields['ph_nr'];
            }
            if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
                $phone .= " / ".$rs->fields['mobile_nr1'];
            }
            
            $norm = $this->get_medical_record_id($rs->fields['pid']);
            $fungsi = '';
            if($rs->fields['is_restore'] == 't'){
                $fungsi .= "<input type=\"button\" value=\"Detail Pasien\" onclick=\"window.open('?mod=patient_select&pid=".$rs->fields['pid']."&cmd=view_detail','mywindow','toolbar=yes, location=yes,directories=yes,status=yes,menubar=yes,scrollbars=yes,copyhistory=yes,resizable=yes');\" />";
            }else{
                $fungsi .= "<input type=\"button\" name=\"bRest\" id=\"bRest\" value=\"Restore\" onclick=\"if (confirm('Restore data pasien ".$norm." ?')) {otorisasi('restoretblperson_".$rs->fields['pid']."_".$rs->fields['pbid']."');return false;}\" />";
            }
            
            $tpl->assignDynamic('row',array(
                'vno'       => $no+$num,
                'vpid'		=> $rs->fields['pid'],
                'vnorm'		=> $norm,
                'vno_ktp'   => $rs->fields['nat_id_nr'],
                'vnama'     => $rs->fields['name_real'].", ".$rs->fields['title'],
                'vttl'      => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
                'vsex'      => $sex,
                'vstatus'   => $rs->fields['status'],
                'vagama'    => ucfirst($rs->fields['religion']),
                'vemail'    => $rs->fields['email'],
                'valamat'   => $rs->fields['addr_str1'],
                'vtelp'     => ($phone=='')? '-' : $phone,
                'vtgl_backup'   => $d->isodate2stringina($rs->fields['tgl_backup'])." / ".$d->dbtstamp2stringtime($rs->fields['backup_time']),
                'vuser_backup'  => $rs->fields['user'],
                'vstatus_backup'=> $status_backup,
                'vdesc_backup'  => $rs->fields['ket_backup'],
                'vtgl_restore'  => ($rs->fields['tgl_restore']=='')? '-' : $d->isodate2stringina($rs->fields['tgl_restore'])." / ".$d->dbtstamp2stringtime($rs->fields['time_restore']),
                'vuser_restore' => ($rs->fields['user_restore']=='')? '-' : $rs->fields['user_restore'],
                'vrm_new'       => ($rs->fields['new_pid']=='')? '-' : $rs->fields['new_pid'],
                'vdesc_restore' => ($rs->fields['ket_restore']=='')? '-' : $rs->fields['ket_restore'],
                'vfungsi'       => $fungsi,
            )); 
            $no++;      
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }     
        
        $keterangan = 'Proses Backup data pasien berhasil. Sekarang data pasien dapat di update/edit untuk digunakan oleh pasien baru.
                        Apabila data akan di restore/dikembalikan silahkan lakukan proses Restore Data Identitas, 
                        maka data pasien yang di backup akan di kembalikan dengan nomor Rekam Medis yang baru.';
        
        $sqlb = "SELECT 'ALL' as tipe, '' as id UNION ALL
                   SELECT 'Be used' as tipe, '1' as id UNION ALL
                   SELECT 'Not used' as tipe, '0' as id";
        $rs_b = $base->dbquery($sqlb);     
        $cb_stat_b = $rs_b->getmenu2('stat_backup',$stat_backup,false,false,0,'class="textbox" id="stat_backup"');
        
        $sqlr = "SELECT 'ALL' as tipe, '' as id UNION ALL
                   SELECT 'Restored' as tipe, 't' as id UNION ALL
                   SELECT 'Not Restored' as tipe, 'f' as id";
        $rs_r = $base->dbquery($sqlr);     
        $cb_stat_r = $rs_r->getmenu2('is_restore',$is_restore,false,false,0,'class="textbox" id="is_restore"');
                        
		$tpl->assign(array(
			'TITLE'		    => $base->getLang('Restore Data Identitas Pasien'),
            'Periode'	    => $base->getLang('Periode'),
            'sampai'	    => $base->getLang('Sampai'),
			'No. MR'	    => $base->getLang('No. MR'),
            'No. RM New'    => $base->getLang('No. MR New'),
			'Nama'		    => $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	    => $base->getLang('Alamat'),
			'No. Telp'	    => $base->getLang('No. Telp'),
			'NO_KTP'	    => $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
            'Ket Backup'    => $base->getLang('Keterangan Backup'),
            'Tgl.Backup'    => $base->getLang('Tgl. Backup'),
            'User Backup'   => $base->getLang('User Backup'),
            'Status Backup'	=> $base->getLang('Status Backup'),
            'Status Restore'=> $base->getLang('Status Restore'),
            'Ket Restore'   => $base->getLang('Keterangan Restore'),
            'Tgl.Restore'   => $base->getLang('Tgl. Restore'),
            'User Restore'  => $base->getLang('User Restore'),
            'New MR'	    => $base->getLang('New MR'),
            'Backup'	    => $base->getLang('Backup'),
            'Restore'	    => $base->getLang('Restore'),
            'Action'	    => $base->getLang('Action'),
			'sid'		    => MYSID,
            'tgl1'          => $tgl1,
            'tgl2'          => $tgl2,
            'key_pid'       => $pid,
            'CB_SB'         => $cb_stat_b,
            'CB_SR'         => $cb_stat_r,
            'mod_action'    => '?mod=backup_rm&cmd=backup_rm_list',
            'mod_restore_form'=> '?mod=backup_rm&cmd=restore_form_rm',
		));
        
		$this->tpl = $tpl;
	}/*}}}*/
    
    
    /**
     * sub_restore_form_rm
     * form isian untuk restore data dari person_backup
     * @author cv 14-10-2014
    */
    function sub_restore_form_rm($base)/*{{{*/
    {
        if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $pid    = $this->get_var('pid');
        $pbid   = $this->get_var('pbid');
        $tpl = $base->_get_tpl('restore_form_rm.html');
		$pid = $this->get_var('pid');	
        $d = new dateparse;
        
        $sql = "SELECT a.pbid,a.pid, a.name_real,a.title, a.sex, a.addr_str1, a.ph_code,COALESCE(a.ph_nr,'') as ph_nr, COALESCE(a.mobile_nr1,'') as mobile_nr1 
                    , a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email,b.description
                    ,get_name(a.backup_id) as user,date(a.backup_time) as tgl_backup,a.backup_time,b.status_backup
                FROM person_backup a , person_backup_history b 
                WHERE a.pid = b.pid AND b.backup_type=0 AND b.status_backup=0
                AND a.pid=".$pid." ";
    	$rs = $base->dbQuery($sql);
        
        $keterangan = $base->getLang("Data identitas pasien akan dipulihkan, jika proses berhasil makan seluruh data pasien ".$rs->fields['name_real']."
                        akan dikembalikan dan pasien akan mendapatkan nomor Rekam Medis baru.");
        
        
        if($rs->fields['sex']!=''){
            if(strtolower($rs->fields['sex'])=='f')
                $sex = $base->getLang('Perempuan');
            else
                $sex = $base->getLang('Laki-laki');
        }
        
        if($rs->fields['status_backup']!=''){
            $status_backup = ($rs->fields['status_backup']=='0')? 'Not Used' : 'Used';
        }
        
        $phone = "";
        if(trim($rs->fields['ph_code'])!='' && trim($rs->fields['ph_code'])!='-'){
            $phone .= "(".$rs->fields['ph_code'].")  "; 
        }
        if(trim($rs->fields['ph_nr'])!='' && trim($rs->fields['ph_nr'])!='-'){
            $phone .= $rs->fields['ph_nr'];
        }
        if(trim($rs->fields['mobile_nr1'])!='' && trim($rs->fields['mobile_nr1'])!='-'){
            $phone .= " / ".$rs->fields['mobile_nr1'];
        }
        
		$tpl->assign(array(
            'KETERANGAN'=> $base->getLang($keterangan),
            'Patient Information'   => $base->getLang('patient restore information'),
            'Backup Information'    => $base->getLang('Backup Information'),
			'TITLE'		=> $base->getLang('Restore Data Identitas Pasien'),
			'No. RM'	=> $base->getLang('No. RM'),
			'Nama'		=> $base->getLang('Nama'),
			'Jenis Kelamin'	=> $base->getLang('Jenis Kelamin'),
			'Alamat'	=> $base->getLang('Alamat'),
			'No. Telp'	=> $base->getLang('No. Telp'),
			'NO_KTP'	=> $base->getLang('No. KTP / Passport'),
			'Tempat.TglLahir' => $base->getLang('Tempat, Tanggal Lahir'),
			'Status'    => $base->getLang('Status'),
			'Agama'     => $base->getLang('Agama'),
			'Email'     => $base->getLang('Email'),
            'Ket Backup'    => $base->getLang('Keterangan Backup'),
            'Ket Restore'   => $base->getLang('Keterangan Restore'),
            'Tgl.Backup'    => $base->getLang('Tanggal/ Jam Backup'),
            'User Backup'   => $base->getLang('User Backup'),
			'sid'		    => MYSID,
			'CONFIRM'	    => $base->getLang('Edit data identitas pasien ini ?'),
            
            'vpbid'         => $rs->fields['pbid'],
            'vpid'		    => $rs->fields['pid'],
            'vnorm'		    => $this->get_medical_record_id($rs->fields['pid']),
            'vno_ktp'       => $rs->fields['nat_id_nr'],
            'vnama'         => $rs->fields['name_real'].", ".$rs->fields['title'],
            'vttl'          => $rs->fields['birth_place'].", ".$d->isodate2stringina($rs->fields['date_birth']),
            'vsex'          => $sex,
            'vstatus'       => $rs->fields['status'],
            'vagama'        => ucfirst($rs->fields['religion']),
            'vemail'        => $rs->fields['email'],
            'valamat'       => $rs->fields['addr_str1'],
            'vtelp'         => ($phone=='')? '-' : $phone,
            'vtgl_backup'   => $d->isodate2stringina($rs->fields['tgl_backup'])." / ".$d->dbtstamp2stringtime($rs->fields['backup_time']),
            'vuser'         => $rs->fields['user'],
            'vket_backup'   => $rs->fields['description'],
            'vdescription'  => $rs->fields['description'],
            'mod_action'    => '?mod=backup_rm&cmd=restore_form_rm_act',
            'mod_cancel'    => '?mod=backup_rm&cmd=backup_rm_list',
            'mod_selesai'   => '?mod=backup_rm&cmd=restore_form_rm_act',
		));
		$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_restore_form_rm_act($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$pbid = $this->get_var('pbid');
        $pid = $this->get_var('pid');
		$description = $this->get_var('description');
		
        //cek dulu apakah sudah pernah di restore apa belum
        $cekPBID_restore = $base->dbgetone("SELECT is_restore FROM person_backup WHERE pbid =".$pbid." AND pid=".$pid." AND is_restore IS TRUE");
        if($cekPBID_restore) {
			$alert = $base->getLang('Pasien dengan No. RM: ') . $this->get_medical_record_id($pid) . $base->getLang(' sudah ada di restore.');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>');
		}
        //echo 'pbid='.$pbid.' pid='.$pid.' desc='.$description;
        //die();
        // proses restore di simpan di fungsi terpisah supaya bisa digunakan di modul lain
        $ok = $this->_act_restore_rm($base,$pbid,$pid,$description);
        
		if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            $alert = $base->getLang('Proses GAGAL !!!');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>');
            //$this->sub_backup_rm_list($base);   
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
            $alert = $base->getLang('Data berhasil di restore !!!');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.location.replace(\'?mod=backup_rm&cmd=backup_rm_list&pid='.$pid.'&'.MYSID.'\');
				</script>');
		} 
    }/*}}}*/
    
    
    /**
     * _act_backup_rm
     * proses backup data ke tabel person_backup
     * @author cv 14-10-2014
    */
    function _act_backup_rm($base,$pid,$description)/*{{{*/
    {
      	$pid = ($pid=='')?$this->get_var('pid') : $pid;
        $description = ($description=='')?$this->get_var('description') : $description;
        
        if($pid=='' || $description==''){
            $base->db->rollBackTrans();
            die("ERROR...");
            return false;
        }
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        		
        //backup data person to person_backup
        $seqpbid = @intval($base->dbgetone('SELECT MAX(pbid) FROM person_backup')) + 1; // pake max, di samain sama insert person di pasien baru, supaya id gak loncat cenah
		$ok = $base->dbQuery("INSERT INTO person_backup
                    SELECT ".$seqpbid." as pbid, pid,name_real,name_family, 
                    workplace,date_birth,blood_group,addr_str1,addr_zip,addr_city,kecamatan,kelurahan,kabupaten,addr_province,citizenship,ph_code,ph_nr1, 
                    office_ph_code,office_ph_nr,mobile_nr1,office_addr,fax_code,fax_nr,email,civil_status,sex,title,birth_place,last_education,ethnic_orig, 
                    other_id,other_id_nr,nat_id_nr,religion,guarantor,alergy,mother_pid,contact_person,contact_pid,contact_relation,contact_addr,contact_zip, 
                    contact_city,contact_kecamatan,contact_kelurahan,contact_kabupaten,contact_province,contact_ph_code,contact_ph_nr,contact_mobile_nr, 
                    death_date,death_encounter_nr,death_cause,death_cause_code,is_dead,is_emp,is_doctor,is_nurse,status,history,modify_id,modify_time,create_id,
                    create_time,is_del,pin_code,job,name_marga,is_born_here,deposit,ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai, 
                    vip_position,kd_kerjaan,no_ktp,ayah,kerja_ayah,ibu,kerja_ibu,sutri,kerja_sutri,rt,rw,kampung,addr_str,ph_nr,mobile_nr,file_status,is_doc_tamu,
                    name_nick,is_break,photo,ttid,is_person_listed,modify_id_listed,modify_time_listed,member_id,member_date,merge_pid,merge_by,status_id,lastvisit_date,
                    merge_note,ph_code2,ph_nr2,ph_code3,ph_nr3,ph_code4,ph_nr4,ph_code5,ph_nr5,time_birth,old_rm,tmid,sutri_nat_id_nr,is_backup,status_backup,
                    ".$_SESSION['userdata']->pid." as backup_id,'now()' as backup_time, 'f' as is_restore
                    FROM person WHERE pid=".$pid);
        
        //update person -> is_backup='t', status_backup = 0, harus 0 artinya belum digunakan oleh data lain/ sudah di backup dan siap di edit datanya untuk digunakan pasien lain
        if($ok)
            $ok = $base->dbQuery("UPDATE person SET is_backup='t', pbid=".$seqpbid.", status_backup = 0 WHERE pid=".$pid);
        
        //insert history backup nya
        $sql = "SELECT a.pid, name_real, sex, addr_str1, ph_code,COALESCE(ph_nr,'') as ph_nr, COALESCE(mobile_nr1,'') as mobile_nr1 
    						, a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email
    					FROM person a WHERE a.pid=".$pid." AND a.merge_pid IS NULL";
    	$rs = $base->dbQuery($sql);
        
        $seqpbhid = @intval($base->dbgetone('SELECT MAX(pbhid) FROM person_backup_history')) + 1; 
        $record = array();
        $record['pbhid'] 	    = $seqpbhid;
        $record['pid'] 	        = $rs->fields['pid'];
		$record['name_real'] 	= $rs->fields['name_real'];
		$record['sex']		    = $rs->fields['sex'];
        $record['birth_place']	= $rs->fields['birth_place'];
        $record['date_birth']	= $rs->fields['date_birth'];
        $record['addr_str']		= $rs->fields['addr_str1'];
        $record['ph_code']		= $rs->fields['ph_code'];
        $record['ph_nr']		= $rs->fields['ph_nr'];
        $record['mobile_nr']	= $rs->fields['mobile_nr1'];
        $record['nat_id_nr']	= $rs->fields['nat_id_nr'];
        $record['status']		= $rs->fields['status'];
        $record['religion']		= $rs->fields['religion'];
        $record['email']		= $rs->fields['email'];
        $record['description']	= $description;
        $record['backup_type']	= 0;// harus 0 -> old data, kalau 1 -> new data
        $record['status_backup']	= 0; // harus 0 -> data baru di backup dan belum di edit untuk digunakan oleh pasien baru
        $record['pbid']		    = $seqpbid;
        $record['create_id']	= $_SESSION['userdata']->pid;
        $record['is_restore']	= 'f';

		$rsi = $base->dbquery("select * from person_backup_history where 1=2");
		if($ok){
            $sqli = $base->db->getInsertSql($rsi,$record);
            $ok = $base->dbquery($sqli);
        }
        
        /*if($ok)
           $ok =  $base->dbQuery("UPDATE person_backup_history SET pbid=CURRVAL('person_backup_pbid_seq') WHERE pbhid=CURRVAL('person_backup_history_pbhid_seq')");
        */
        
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
    
    
    /**
     * _act_update_rm
     * proses update data tabel person dengan data baru
     * @author cv 14-10-2014
    */
    function _act_update_rm($base,$pid,$description)/*{{{*/
    {
        $pid = ($pid=='')?$this->get_var('pid') : $pid;
        $description = ($description=='')?$this->get_var('description') : $description;
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        
        //update person -> status_backup = 1, harus 1 artinya data sudah digunakan oleh pasien lain
        $ok = $base->dbQuery("UPDATE person SET status_backup = 1 WHERE pid=".$pid);
        
        //insert history backup nya
        $sql = "SELECT a.pid, name_real, sex, addr_str1, ph_code,COALESCE(ph_nr,'') as ph_nr, COALESCE(mobile_nr1,'') as mobile_nr1 
    						, a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email, a.pbid
    					FROM person a WHERE a.pid=".$pid." ";
    	$rs = $base->dbQuery($sql);
        
        $seqpbhid = @intval($base->dbgetone('SELECT MAX(pbhid) FROM person_backup_history')) + 1; 
        $record = array();
        $record['pbhid'] 	    = $seqpbhid;
        $record['pid'] 	        = $rs->fields['pid'];
		$record['name_real'] 	= $rs->fields['name_real'];
		$record['sex']		    = $rs->fields['sex'];
        $record['birth_place']	= $rs->fields['birth_place'];
        $record['date_birth']	= $rs->fields['date_birth'];
        $record['addr_str']		= $rs->fields['addr_str1'];
        $record['ph_code']		= $rs->fields['ph_code'];
        $record['ph_nr']		= $rs->fields['ph_nr'];
        $record['mobile_nr']	= $rs->fields['mobile_nr1'];
        $record['nat_id_nr']	= $rs->fields['nat_id_nr'];
        $record['status']		= $rs->fields['status'];
        $record['religion']		= $rs->fields['religion'];
        $record['email']		= $rs->fields['email'];
        $record['description']	= $description;
        $record['backup_type']	= 1;// harus 1 -> new data
        $record['status_backup']	= 1; // harus 1 -> data sudah digunakan
        $record['pbid']		    = $rs->fields['pbid'];
        $record['create_id']	= $_SESSION['userdata']->pid;

		$rsi = $base->dbquery("select * from person_backup_history where 1=2");
		if($ok){
            $sqli = $base->db->getInsertSql($rsi,$record);
            $ok = $base->dbquery($sqli);
        }
        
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
    
    
    /**
     * _act_restore_rm
     * proses restore data dari tabel person_backup ke tabel person dengan pid baru
     * @author cv 14-10-2014
    */
    function _act_restore_rm($base,$pbid,$pid,$description)/*{{{*/
    {
        //$base->db->debug = true;
        $pbid = ($pbid=='')?$this->get_var('pbid') : $pbid;
        $pid = ($pid=='')?$this->get_var('pid') : $pid;
        $description = ($description=='')?$this->get_var('description') : $description;
        
        if($pbid=='' || $pid=='' || $description==''){
            $base->db->rollBackTrans();
            die("ERROR...");
            return false;
        }
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
       
        //insert data from person_backup to person
        $seqpid = @intval($base->dbgetone('SELECT MAX(pid) FROM person')) + 1; // pake max, di samain sama insert pasien baru, supaya id gak loncat cenah
		$ok = $base->dbQuery("INSERT INTO person
                    SELECT  '".$seqpid."' as pid ,name_real,name_family, 
                    workplace,date_birth,blood_group,addr_str1,addr_zip,addr_city,kecamatan,kelurahan,kabupaten,addr_province,citizenship,ph_code,ph_nr1, 
                    office_ph_code,office_ph_nr,mobile_nr1,office_addr,fax_code,fax_nr,email,civil_status,sex,title,birth_place,last_education,ethnic_orig, 
                    other_id,other_id_nr,nat_id_nr,religion,guarantor,alergy,mother_pid,contact_person,contact_pid,contact_relation,contact_addr,contact_zip, 
                    contact_city,contact_kecamatan,contact_kelurahan,contact_kabupaten,contact_province,contact_ph_code,contact_ph_nr,contact_mobile_nr, 
                    death_date,death_encounter_nr,death_cause,death_cause_code,is_dead,is_emp,is_doctor,is_nurse,status,history,modify_id,modify_time,create_id,
                    create_time,is_del,pin_code,job,name_marga,is_born_here,deposit,ifirm_id,firm_member,bagian,subgroup,nopeg,nama_pegawai,hub_pegawai, 
                    vip_position,kd_kerjaan,no_ktp,ayah,kerja_ayah,ibu,kerja_ibu,sutri,kerja_sutri,rt,rw,kampung,addr_str,ph_nr,mobile_nr,file_status,is_doc_tamu,
                    name_nick,is_break,photo,ttid,is_person_listed,modify_id_listed,modify_time_listed,member_id,member_date,merge_pid,merge_by,status_id,lastvisit_date,
                    merge_note,ph_code2,ph_nr2,ph_code3,ph_nr3,ph_code4,ph_nr4,ph_code5,ph_nr5,time_birth,old_rm,tmid,sutri_nat_id_nr,'f' as is_backup,2 as status_backup,pbid
                    FROM person_backup WHERE pid=".$pid." AND pbid=".$pbid);
        
        //update person_backup -> is_restore = t, restore_id = $_SESSION['userdata']->pid, restore_time = now()
        if($ok)
            $ok = $base->dbQuery("UPDATE person_backup SET is_restore='t', restore_id =".$_SESSION['userdata']->pid.", restore_time = now()  WHERE pid=".$pid." AND pbid=".$pbid);
        
        //insert history backup nya
        $sql = "SELECT a.pid, name_real, sex, addr_str1, ph_code,COALESCE(ph_nr,'') as ph_nr, COALESCE(mobile_nr1,'') as mobile_nr1 
    						, a.date_birth,a.birth_place, a.nat_id_nr, a.status, a.religion,a.email
    					FROM person a WHERE a.pid=".$seqpid;
    	$rs = $base->dbQuery($sql);
        
        $seqpbhid = @intval($base->dbgetone('SELECT MAX(pbhid) FROM person_backup_history')) + 1; 
        $record = array();
        $record['pbhid'] 	    = $pid; // pid lama
        $record['pid'] 	        = $rs->fields['pid'];
		$record['name_real'] 	= $rs->fields['name_real'];
		$record['sex']		    = $rs->fields['sex'];
        $record['birth_place']	= $rs->fields['birth_place'];
        $record['date_birth']	= $rs->fields['date_birth'];
        $record['addr_str']		= $rs->fields['addr_str1'];
        $record['ph_code']		= $rs->fields['ph_code'];
        $record['ph_nr']		= $rs->fields['ph_nr'];
        $record['mobile_nr']	= $rs->fields['mobile_nr1'];
        $record['nat_id_nr']	= $rs->fields['nat_id_nr'];
        $record['status']		= $rs->fields['status'];
        $record['religion']		= $rs->fields['religion'];
        $record['email']		= $rs->fields['email'];
        $record['description']	= $description;
        $record['backup_type']	= 1;// harus 1 -> new data
        $record['status_backup']= 2; // harus 2 (restore data)
        $record['pbid']		    = $pbid;
        $record['new_pid']		= $seqpid; // pid baru
        $record['create_id']	= $_SESSION['userdata']->pid;
        $record['is_restore']	= 't';

		$rsi = $base->dbquery("select * from person_backup_history where 1=2");
		if($ok){
            $sqli = $base->db->getInsertSql($rsi,$record);
            $ok = $base->dbquery($sqli);
        }
        
        /*if($ok)
           $ok =  $base->dbQuery("UPDATE person_backup_history SET new_pid=".$seqpid." WHERE pbhid=CURRVAL('person_backup_history_pbhid_seq')");
        */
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
}
?>
