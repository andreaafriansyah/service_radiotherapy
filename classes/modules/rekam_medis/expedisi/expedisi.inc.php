<?php
/**
 * @author Sarkodan  developer7@gmail.com
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class expedisi extends rekam_medis
{
	var $tpl = "";
	var $modname = "expedisi";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function expedisi(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("expedisi: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("expedisi: no submenu '$submenu' function");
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
		else htmldie("expedisi: no submenu '$submenu' function");
		return $this;
	} /*}}}*/

	function sub_patient_list_file_inside($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('expedisi_masuk.html');
		$tpl->defineDynamicBlock('row');
		$is_inp = $this->get_var('is_inpatient','f');
		$pid = $this->get_var('pid');
		$pid = str_replace("-","",$pid);
		$nama = $this->get_var('nama');
		$dp = new dateparse;
		
		$d1 = $this->get_var('d1',date('d'));
		$m1 = $this->get_var('m1',date('m'));
		$y1 = $this->get_var('y1',date('Y'));
		$h1 = $this->get_var('h1',date('H'));
		$i1 = $this->get_var('i1',date('i'));
		$date['start'] = $y1.'-'.$m1.'-'.$d1.' '.$h1.':'.$i1.':00';

		$d2 = $this->get_var('d2',date('d'));
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		$h2 = $this->get_var('h2',date('H'));
		$i2 = $this->get_var('i2',date('i'));
		$date['end'] = $y2.'-'.$m2.'-'.$d2.' '.$h2.':'.$i2.':00';
		
		$sql = "SELECT *
				FROM   regpatient a, person b
				WHERE  a.file_masuk='t'
					   AND a.pid=b.pid
					   AND a.file_masuk_date BETWEEN '".$date['start']."' AND '".$date['end']."'
					   AND a.regpid=(SELECT max(x.regpid) FROM regpatient x
										WHERE x.pid=a.pid)
						AND a.pid > 0";
/*						
		if($is_inp=='f')
			$sql .= "	AND a.is_inpatient='f'";
		if($is_inp=='t')
			$sql .= "	AND a.is_inpatient='t'";
*/		

		if($pid!='')
			$sql .= "	AND a.pid=". intval($pid);
		if($nama!='')
			$sql .= "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'";

		$sql .= " ORDER	BY LOWER(b.name_real),a.regpid
						";
		#echo $sql;
		#$rs  = $base->dbQuery($sql);
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;
		while(!$rs->EOF)
		{
			$rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$bgcolor = "#DBFDD9";
				#$fmasuk = '<input type="submit" name="Submit" value="File Masuk" class="buttons" 
				#			onclick="document.location=\'?mod=expedisi&cmd=file_masuk&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\';">';
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$bgcolor = "#F5F5F5";
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}
			if($rsn->fields['pid']==$rs->fields['pid'])
			{
				$tglm = '';
				$poli = '';
				$dok = '';
				while($rsn->fields['pid']==$rs->fields['pid'])
				{
					$tglm .= $dp->dbtstamp2string($rs->fields['file_masuk_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['file_masuk_date'])."<br>";
					$poli .= $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br><br>";
					$dok .= ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br><br>":'';
					
					$rs->movenext();
					$rsn->movenext();
				}
			}
			else
			{	
				//echo $rs->fields['name_real']."<br>";
				$tglm = $dp->dbtstamp2string($rs->fields['file_masuk_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['file_masuk_date']);
				//$tglm = '';
				$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
				$dok = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';
				
			}
			$tpl->assignDynamic('row',array(
					'VBGCOLOR'	=> $bgcolor,
					'VNO'		=> $noo,
				    'VNORM'		=> $norm,
					'VSEX' 		=> $sex,
					'VSEXX' 	=> '',
					'VNAMA' 	=> $namap,
					'VTGLM'		=> $tglm,
					'VTGLK'		=> '',
					'VJAM' 		=> '',
					'VPOLI' 	=> $poli,
					'VRUANG' 	=> '',
					'VKELAS'	=> '',
					'VDOK'		=> $dok,
					'VFUNC'		=> '',
					'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
					'VHREF'		=> '#',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$tpl->assign(array(
			'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
			'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
			'VPID'		=> $fpid,
			'VNAMA'		=> $fnama,
			
			'D1'		=> $dp->get_combo_option_date($d1),
			'M1'		=> $dp->get_combo_option_month_long($m1),
			'Y1'		=> $dp->get_combo_option_year($y1,$y1-5,$y1+5),
			'H1'		=> $dp->get_combo_option_hour($h1),
			'I1'		=> $dp->get_combo_option_minute($i1),
			
			'D2'		=> $dp->get_combo_option_date($d2),
			'M2'		=> $dp->get_combo_option_month_long($m2),
			'Y2'		=> $dp->get_combo_option_year($y2,$y2-5,$y2+5),
			'H2'		=> $dp->get_combo_option_hour($h2),
			'I2'		=> $dp->get_combo_option_minute($i2),
			'Nama'		=> $base->getlang('Nama'),
			'dari'		=> $base->getlang('dari'),
			'Jam'		=> $base->getlang('Jam'),
			'sampai'	=> $base->getlang('Sampai'),
			'Cari'		=> $base->getlang('Cari'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Tgl.Masuk_File'=>$base->getlang('Tgl.Masuk File'),
			'Poli'=>$base->getlang('Klinik'),
			'Ruang'=>$base->getlang('Ruang'),
			'Kelas'=>$base->getlang('Kelas'),
			'Dokter'=>$base->getlang('Dokter'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'EKSPEDISI_REKAM_MEDIS(STATUS_DI_DALAM)'=>$base->getlang('Ekspedisi Rekam Medis (Kembali)'),
			'No.RM'=>$base->getlang('no.rm'),
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
    
    //tambahan erik 4 - Juni - 2010
    function _header_view_patient_list($base,&$tpl) /*{{{*/
    {
	 //   if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
	    $tpl->assign(array(
		'Periode'	=> $base->getLang('Periode'),
		'VRM_LAMA'	=>	($this->get_var('vrm_lama')==true)? 'checked="checked"': '' ,
		'RM_LAMA'		=> $base->getlang('RM LAMA'),
		'EKSPEDISI_REKAM_MEDIS(STATUS_DI_LUAR)'=>$base->getlang('Ekspedisi Rekam Medis (Keluar)'),
		'Nama'	=>$base->getlang('Nama'),
		'Cetak_R2K'=>$base->getlang('Cetak R2K'),
		'Di_Kirim_Ke_Poli_Bersangkutan'=>$base->getlang('Dikirim Ke Poli Bersangkutan'),
		'Tutup_Kunjungan'=>$base->getlang('Diterima dari Poli Bersangkutan'),
		'Label_Identitas'=>$base->getlang('Label Identitas'),
		'Daftar_ICD' =>$base->getlang('Daftar ICD'),
		'Tipe Rawat' => $base->getLang('Tipe Rawat'),
		'Nama_Pasien'=>$base->getlang('Nama Pasien'),
		'Tgl.Masuk'=>$base->getlang('Tgl/Jam.Masuk'),
		'Poli'=>$base->getlang('Klinik'),
		'Ruang'=>$base->getlang('Ruang'),
		'Kelas'=>$base->getlang('Kelas'),
		'Dokter'=>$base->getlang('Dokter'),
		'DIPINJAM'=>$base->getlang('Dipinjam'),
		'Fungsi'=>$base->getlang('Fungsi'),
		'Pasien_Baru'=>$base->getlang('Pasien Baru'),
		'Pasien_Lama'=>$base->getlang('Pasien Lama'),
		'Dikirim_Ke_Poli_Bersangkutan'=>$base->getlang('Dikirim Ke Poli Bersangkutan'),
		'Sudah_Diterima_oleh_Poli_Bersangkutan'=>$base->getlang('Sudah Diterima oleh Poli Bersangkutan'),
		'Belum_terima_dari_Poli_Bersangkutan'=>$base->getlang('Belum terima dari Poli Bersangkutan'),
		'File_Tidak_Ada_di_Rekam_Medis'=>$base->getlang('File Tidak Ada di Rekam Medis'),
		'Pasien_Batal_Registrasi'=>$base->getlang('Pasien Batal Registrasi'),//Belum Dikirim Ke Poli Bersangkutan
		'Cari'=>$base->getlang('Cari'),
		'DATAKET'=>$base->getlang('Fungsi RM pada row paling atas baru bisa dilakukan jika data RM pada row terbawah selesai'),
		'URL'     => $base->kcfg['url'],
		));  
    }
        
    function sub_cek_total_regpasien($base) /*{{{*/
	{
        $pid = $this->get_var('pid');
        //cek total
        $sql = "SELECT 	count(a.pid)     
                FROM 	regpatient a, person b
                WHERE	a.pid=b.pid
                AND file_masuk='f'
                AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))  
                AND a.pid = $pid";
        $jml = $base->dbGetOne($sql);
        if($jml > 1){
            $regpid = $this->get_var('regpid');
            $sql2   =  "SELECT 	a.regpid      
                        FROM 	regpatient a, person b
                        WHERE	a.pid=b.pid
                        AND file_masuk='f'
                        AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))  
                        AND a.pid = $pid
                        ORDER BY a.regpid ASC";
            $regpidawal = $base->dbGetOne($sql2);
            if($regpidawal==$regpid){
                $jml = "2";
            }else{
                $jml = "3";
            }
        }
        die($jml);
    } /*}}}*/
    
    /*
	 * Start icep 2012 July 23 09:23:123456 
	 * fungsi untuk mengirim status secara grouping
	 * 
	*/
	function sub_update_file_status_group($base) /*{{{*/
		{
	 	//$data=$this->P;
        $data=$this->Q;
		$is_kirim=$this->get_var('is_kirim');
        //echo "<pre>";
		//print_r ($data);
        //echo "</pre>";
        //print_r($this->Q);exit;
        //die();
		foreach($data['gregpid'] as $k => $v)
			{
				//pengecekan, apakah true ato false (di ceklis apa nggak getoo)
                if(isset($data['cek'][$k])){
                //echo $v;
                //die();
                    $fs_p = $data['gfs'][$k];
    				$fs_r = $data['gfsr'][$k];
    				$pid = $data['gpid'][$k];
    				$regpid = $v;
    				$is_inp = $data['gis_inp'][$k];
    				$jml=$this->_total_regpasien($base,$pid);
    				if ($jml >1)
    				{
    					$nama_pasien=$base->dbGetOne('select name_real from person where pid='.$pid);
    					die("<script language='javascript'>
    						alert('Pasien dengan Nama : ".$nama_pasien." registrasi lebih dari satu poliklinik ');
    						window.location.replace('?mod=expedisi&cmd=view_patient_list&".MYSID."');
    						</script>");
    				}
    				
    				if(($fs_p == 0) && ($fs_r == '')) 
    				{
    				  $sql[] = "update person set file_status=1 where pid=".$pid;
    				  $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
    				} 
    				elseif(($fs_p == 1) && ($fs_r == '')) 
    				{
    				  $sql[] = "update person set file_status=1 where pid=".$pid;
    				  $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
    				}
    				elseif(($fs_p == 1) && ($fs_r == 2)) 
    				{
    			  		/*die("<script language='javascript'>
    					window.location.replace('?mod=expedisi&cmd=file_masuk&is_inp={$is_inp}&pid={$pid}&regpid={$regpid}');
    				 		 </script>");*/
    					  if ($is_kirim==0)
    					  {
    							  if($is_inp=='t')
    								 {
    								    $sql[] = "UPDATE regpatient SET file_masuk='t',file_masuk_date=now() WHERE regpid=".$regpid."";
                                     }
    							  else
    								 {
    								    $sql[] = "UPDATE 	regpatient SET file_masuk='t',file_masuk_date=now()
    									,modify_id=".$_SESSION['userdata']->pid."
    									,modify_time=now()
    							WHERE regpid=".$regpid."";
    								}
    					  }
    				}
                }
			}
			
			//print_r ($sql);
			//die();
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			foreach($sql as $k => $v) {
			  $ok  = $base->dbQuery($v);
			  if(!$ok)
				  $base->db->rollBackTrans();
			  else
				  $base->db->commitTrans();
			}
		
			$base->kcfg['soft_error'] = true;
		
			die("<script language='javascript'>window.location.replace('?mod=expedisi&cmd=view_patient_list&".MYSID."');</script>");
		} /*}}}*/
    
    //ambil dari ummi, by icp
    function sub_get_update_list_order($base)/*{{{*/
    {
        $sql = "SELECT c.pid, c.regpid, c.current_dept_nr  
                FROM regpatient c 
                WHERE c.reg_date > now()- interval '5 second' AND c.pid <> 0
                ORDER BY c.reg_date desc";
        $rs = $base->dbQuery($sql);
      
        if(!$rs->EOF ){
            //cek pasien baru lama
            $psLama = $base->dbGetOne("SELECT count(regpid) FROM regpatient WHERE pid=".$rs->fields['pid']." ");
            if($psLama > 1){
                $norm = $this->get_medical_record_id($rs->fields['pid']);
                $tujuan = $base->dbGetOne("SELECT name_formal FROM department WHERE did = ".$rs->fields['current_dept_nr']);
                $ret = "Ada Pasien, No RM: $norm | Tujuan : $tujuan";
            }
        }
        echo $ret;
        exit();
    }/*}}}*/

		function sub_view_patient_list_journey($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$mode = $this->get_var('mode');
			$is_print = $mode == 'print';
			$is_excel = $mode == 'excel';
			$dp = new dateparse;
			if ($is_excel) {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=ekspedisi_keluar.xls');
				$tpl = $base->_get_tpl('expedisi_journey_print.html');

				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign(array(
					'XLSHIDE' => '',
					'XLSHIDE_2' => '',
				));
			} else if ($is_print) {
				$tpl = $base->_get_tpl('expedisi_journey_print.html');
			} else {
				$tpl = $base->_get_tpl('expedisi_journey.html');
			}

			$this->info_rs($base, $tpl);

			$this->_header_view_patient_list($base,$tpl);

			// url queries
			$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
			$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
			$is_inp = $this->get_var('tipe_rawat');
			$doc_id = $this->get_var('doc_id');
			$hcid = $this->get_var('hcid');
			$hrid = $this->get_var('hrid');
			$did = $this->get_var('did');
			$pid = trim($this->get_var('pid'));
			$nama = $this->get_var('nama');
			// url queries

      //menampilkan filter tipe rawat
			$sqlTipeRawat = "SELECT '', 'all' UNION ALL
				SELECT 'Rawat Jalan', 'rajal' UNION ALL
				SELECT 'Rawat Inap', 'ranap' UNION ALL
				SELECT 'UGD', 'ugd' UNION ALL
				SELECT 'Batal Registrasi', 'cancel'";
			$rsTipeRawat = $base->dbQuery($sqlTipeRawat);
			$cbTipeRawat = $rsTipeRawat->getMenu2('tipe_rawat', $is_inp, false,false, 0, 'id="tipe_rawat"');

      //menampilkan filter dokter
      $doc_id = $this->get_var('doc_id');
      $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
			$rs  = $base->dbQuery($sql);
			$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, ' id="doc_id"');
        
			//menampilkan kelas
			$hcid = $this->get_var('hcid');
			$sql_kelas = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
			$rskelas = $base->dbquery($sql_kelas);
			$cb_kelas = $rskelas->GetMenu2('hcid', $hcid, true, false, 0, 'id="hcid"');
		
			//menampilkan ruangan
			$hrid = $this->get_var('hrid');
			$sql_ruangan = "SELECT a.class_name||' - '||b.room_location||' - '||b.room_nr,hrid FROM hotel_class a 
				LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0
				ORDER BY a.hcid,b.room_nr ASC";
			$rsruangan = $base->dbquery($sql_ruangan);
			$cb_ruang = $rsruangan->GetMenu2('hrid', $hrid, true, false, 0, 'id="hrid"');

			//menampilkan poli
			$sqd = "SELECT * 
				FROM
					((SELECT '' as name_formal,-1 as did,1 as vall) 
					UNION 
					(SELECT name_formal,did, 0 as vall FROM department where is_del IS NOT TRUE AND dept_type = '0')) a
				ORDER BY vall DESC, name_formal ASC";
			$rd = $base->dbquery($sqd);
			$vdept = $rd->getMenu2('did', $did, false, false, 0, 'id="did" class="textbox"');

			$ftid = @intval($this->get_var('ftid'));
			$rs_ft = $base->dbquery("SELECT 'Umum', -1 UNION ALL
				SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
			$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

			$tpl->assign(array(
				'TITLE' => $base->getLang("Ekspedisi Rekam Medis"),
				'VMOD' => $this->get_var('mod'),
				'CBTIPERAWAT' => $cbTipeRawat,
				'CMBDOK' => $cb_doc,
				'CMBKELAS' => $cb_kelas,
				'CMBRUANG' => $cb_ruang,
				'CMBPOLI' => $vdept,
				'CMBFTID' => $cb_ft,
				'VPID' => trim($this->get_var('pid')),
				'VNAMA' => trim($this->get_var('nama')),
				'tgl1' => $tgl1,
				'tgl2' => $tgl2,
				'SID' => MYSID,
			));

      $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
      $mst_taskid = $base->dbQuery("SELECT taskid, flag, title FROM mst_rekam_medis_journey ORDER BY taskid");
      $mst_taskid = $mst_taskid->GetAssoc();
      $base->db->SetFetchMode(ADODB_FETCH_ASSOC);

			//B: addSQL
			$addSQL = '';

			$start = date('Y-m-d', strtotime($tgl1));
			$end = date('Y-m-d', strtotime($tgl2));
			$addSQL .= " AND date(a.reg_date) BETWEEN '$start'::date AND '$end'::date";;

      if($doc_id)
        $addSQL .= " AND a.doctor_id='".$doc_id."' ";

			$pid = $this->reset_medical_record($pid);
			if($pid!='')
				$addSQL .= " AND a.pid = ".intval(preg_replace('/\D/', '', $pid));

			if($nama!='')
				$addSQL .= " AND LOWER(b.name_real) LIKE '%%".$nama."%%'";

			$addSQL2 = $addSQL;

      if($hcid) {
        $addSQL .= " AND d.hcid='".$hcid."' ";
        $addSQL2 .= " AND 1=2 ";
			}

      if($hrid) {
        $addSQL .= " AND d.hrid='".$hrid."' ";
        $addSQL2 .= " AND 1=2 ";
			}

			if($is_inp=='jalan') {
				$addSQL .= " AND a.current_dept_nr NOT IN ('18','5')";
				$addSQL2 .= " AND a.did NOT IN ('18','5')";
			} else if($is_inp=='ranap') {
				$addSQL .= " AND a.is_inpatient = true";
				$addSQL2 .= " AND a.did IN ('5')";
			} else if($is_inp=='ugd') {
				$addSQL .= " AND a.current_dept_nr IN ('18')";
				$addSQL2 .= " AND a.did IN ('18')";
			} else if($is_inp=='cancel') {
				$addSQL .= " AND 1=2";
				$addSQL2 .= " AND 1=1";
			}

			if($did!=-1 && !empty($did)) {
				$addSQL .= " AND a.current_dept_nr = ".intval($did);
				$addSQL2 .= " AND a.did = ".intval($did);
			}

			if ($ftid) {
				if ($ftid == -1) {
					$addSQL .=" AND a.ifirm_id IS NULL ";
				} else {
					$addSQL .=" AND e.ftid = {$ftid} ";
				}
				$addSQL2 .=" AND 1=2";
			}

      $addSELECT = $addJOIN = "";
      foreach ($mst_taskid as $taskid => $mst) {
        $addSELECT .= "
          to_char(t{$taskid}.task_timestamp, 'YYYY-MM-DD HH24:MI:SS') AS taskid_{$taskid}, 
          pt{$taskid}.name_real AS taskid_{$taskid}_user,";
        $addJOIN .= "
          LEFT JOIN rekam_medis_journey t{$taskid} ON t{$taskid}.regpid = a.regpid AND t{$taskid}.taskid = {$taskid}
					LEFT JOIN person pt{$taskid} ON t{$taskid}.task_user_id = pt{$taskid}.pid";
      }
			//E: addSQL

			$sql = "
			SELECT FALSE AS is_cancel, a.regpid, a.pid, b.name_real AS nama_pasien, f.name_real AS doctor, 
				(CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, a.no_reg,
        c.name_formal, b.sex, a.reg_date, a.current_dept_nr, a.is_inpatient,
				(d.class_name||' - '||d.room_prefix||' '||d.room_nr||' BED '||d.bed_prefix||' '||d.bed_nr) AS ruang,
				COALESCE(e.ifirm_name, 'Umum') AS ifirm_name,
        $addSELECT
        NULL as fill
			FROM regpatient a
			INNER JOIN person b ON a.pid = b.pid
			INNER JOIN department c ON a.current_dept_nr = c.did
			LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
			LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id
			LEFT JOIN person f ON a.doctor_id = f.pid
      $addJOIN
			WHERE 1=1 AND a.current_dept_nr NOT IN (57) $addSQL

			UNION ALL

			SELECT TRUE AS is_cancel, a.regpid, a.pid, b.name_real AS nama_pasien, f.name_real AS doctor, 
				(CASE WHEN a.did <> 5 THEN 'OP' ELSE 'IP' END) as code_inpatient, a.no_reg,
        c.name_formal, b.sex, a.reg_date, a.did AS current_dept_nr, (a.did = 5) is_inpatient,
				NULL AS ruang,
				NULL AS ifirm_name,
        $addSELECT
        NULL as fill
			FROM regcancel a
			INNER JOIN person b ON a.pid = b.pid
			INNER JOIN department c ON a.did = c.did
			LEFT JOIN person f ON a.doctor_id = f.pid
      $addJOIN
			WHERE 1=1 AND a.did NOT IN (57) $addSQL2

			ORDER BY reg_date DESC
			";
  //    $rs = $base->dbQuery($sql);

      if($is_excel || $is_print) {
        $rs = $base->dbQuery($sql);
      } else {
				// $rs = $base->dbQuery($sql);
        // $rss = $base->db->Execute($sql);
        // $count_row = $rss->RecordCount();
    
        $p = new TeraNavbar($base);
				$p->show_page_num = false;
				$maxnum = 30;
        $rs = $p->Execute($sql, $maxnum, $maxnum);
        // $rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
      }

      $tpl->defineDynamicBlock('row');
      if ($rs->EOF) {
        $tpl->assign('row', '<td colspan="12" align="center" class="text-danger">Data tidak ditemukan...</td>');
      }

      $page = $this->get_var('row');
      $no = 1 + ($maxnum * $page);
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO' => $no++,
          'SID' => MYSID,
          'PID' => $rs->fields['pid'],
          'REGPID' => $rs->fields['regpid'],
          'VNAMA' => $rs->fields['nama_pasien'],
          'VNORM' => $this->get_medical_record_id($rs->fields['pid']),
          'VSEX_IMG' => $this->get_sex_image($rs->fields['sex']),
          'VSEX' => $this->get_sex($rs->fields['sex']),
          'VREG_DATE' => $dp->dbtstamp2stringlong($rs->fields['reg_date']),
          'VCURRENT' => ($rs->fields['is_inpatient'] == 't') ? $rs->fields['ruang'] : $rs->fields['name_formal'],
          'VDOCTOR' => $rs->fields['doctor'],
          'VNOREG' => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
          'VFIRM' => $rs->fields['ifirm_name'],
          'VIS_CANCEL_CLASS' => $rs->fields['is_cancel'] == 't' ? 'bg-color-redLight' : '',
          'NAMA_CANCEL' => $rs->fields['is_cancel'] == 't' ? $rs->fields['nama_pasien'] : '',
          'DISP_REG' => $rs->fields['is_cancel'] == 't' ? 'none' : 'block',
        ));

        foreach ($mst_taskid as $taskid => $mst) {
          $tpl->assignDynamic('row', array(
            'VTASKID'.$taskid => $rs->fields['taskid_'.$taskid] ?: 'none',
            'VTASKID'.$taskid.'_USER' => $rs->fields['taskid_'.$taskid.'_user'] ? '<b>by '.$rs->fields['taskid_'.$taskid.'_user'].'</b>' : '',
          ));
        }

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }

			$this->tpl = $tpl;
  	} /*}}}*/
    
    //refisi ambil dari ummi
    //icep , 070613
    function sub_view_patient_list($base) /*{{{*/
  	{
       // if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
        //echo "<pre>";var_dump($this->P);var_dump($this->Q);echo "</pre>";
        $exc = $this->get_var('exc');
        $prn = $this->get_var('prn');
        // $tpl = $base->_get_tpl('expedisi2.html');
        $tpl = $base->_get_tpl('expedisi2new.html');//edit icep 240712
        $dp = new dateparse;
	$is_malam = $this->get_var('is_malam');//add cv 110415
        
        //add icep
        //menampilkan filter dokter
        $doc_id = $this->get_var('doc_id');
        $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, ' id="doc_id"');
        
        //menampilkan kelas
        $kelas_id = $this->get_var('kelas_id');
        $sql_kelas = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$rskelas = $base->dbquery($sql_kelas);
        $cb_kelas = $rskelas->GetMenu2('kelas_id',$kelas_id,true,false,0, ' id="kelas_id"');
		
		//menampilkan ruangan
        $ruang_id = $this->get_var('ruang_id');
        //if($kelas_id)  $addClass = "AND a.hcid=".$kelas_id;
		$sql_ruangan = "SELECT a.class_name||' - '||b.room_location||' - '||b.room_nr,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 $addClass ORDER BY a.hcid,b.room_nr ASC";
		$rsruangan = $base->dbquery($sql_ruangan);
        $cb_ruang = $rsruangan->GetMenu2('ruang_id',$ruang_id,true,false,0, ' id="ruang_id"');
        
        if($doc_id)
            $addsql_dok = " AND a.doctor_id='".$doc_id."' ";
        if($kelas_id)
            $addsql_class = " AND d.hcid='".$kelas_id."' ";
        if($ruang_id)
            $addsql_ruang = " AND d.hrid='".$ruang_id."' ";
        //end icep
        
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
        $end	= $this->get_var('tgl2',date('d-m-Y'));	
        $isall		= $this->get_var('isall', 'isall');
        $isall_cek		= $this->get_var('isall_cek');

  		
      if($exc) {
  			header('content-type: application/vnd.ms-excel');
  			header('Content-Disposition: attachment; filename=ekspedisi_keluar.xls');
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  		} elseif($prn) {
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  			// $tpl->assign('PRINT', 'window.print();window.location.replace(\'?mod=expedisi&cmd=view_patient_list&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&is_inpatient='.$this->get_var('is_inpatient', 'all').'&did='.$this->get_var('did',-1).'&file_status='.$this->get_var('file_status', 0).'&tgl1='.$this->get_var('tgl1', date('d-m-Y')).'&tgl2='.$this->get_var('tgl2', date('d-m-Y')).'&isall='.$this->get_var('isall').'&'.MYSID.'\');');
  			$tpl->assign('PRINT', 'window.print();window.close();');
  		}

				$ftid = @intval($this->get_var('ftid'));
				$rs_ft = $base->dbquery("SELECT 'Umum', -1 UNION ALL
					SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3)");
				$cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

				$tpl->assign(array(
					'CMBFTID' => $cb_ft,
				));
		
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient', 'all');
		$did = $this->get_var('did',-1);
        $file_status = $this->get_var('file_status', 2);
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        
        $nama = $this->get_var('nama');
        if($nama!='') $addsql2 = "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'"; else $addsql2 = "";
				
		if($is_inp=='f') {
			//$addsql .= " AND a.is_inpatient = false";
			$addsql .= " AND a.current_dept_nr NOT IN('18','304','5')";
			if($did!=-1) $addsql .= " AND a.current_dept_nr=".intval($did);
		} elseif($is_inp=='t') {
			$addsql .= " AND a.is_inpatient = true";
		}
		elseif($is_inp=='u') {
			$addsql .= " AND a.current_dept_nr IN('18','304')";
		}

				if ($ftid) {
					if ($ftid == -1) {
						$addsql .=" AND a.ifirm_id IS NULL ";
					} else {
						$addsql .=" AND e.ftid = {$ftid} ";
					}
				}
				
		/*if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		}*/
		
		if($file_status==0) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		}
		
		if (($isall == 'isall') || ($isall_cek == 'true'))
		{
			$addsql .= " AND date(a.reg_date) BETWEEN '$start' AND '$end'";
		}
		else
		{
			//			$addsql .= " AND a.file_masuk is not true";
			$addsql .= "";
		}

		//add cv 110415
        if($is_malam!=''){
            if($is_malam=='f')
                $addsql .=" AND TO_CHAR(a.reg_date,'HH24:MI') BETWEEN '07:00' AND '14:00'";
            if($is_malam=='t')
                $addsql .=" AND TO_CHAR(a.reg_date,'HH24:MI') BETWEEN '14:00' AND '24:00'";
        }
			
			
        //tambahan erik, ganti sql 21 okt 10
		/*$sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
						(select count(regpid) from regpatient where pid=b.pid) as bl    
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (a.discharge_date is NULL OR (a.discharge_date is not NULL AND (a.file_status is not NULL OR a.file_status<>0))) 
				$addsql 
				$addsql2 
				ORDER BY a.reg_date DESC, b.pid ASC"; */
		//echo($sql);
		
		//tambahan erik, ganti sql 10 des 10
	/*	$sql = "SELECT 	a.*,b.*, a.file_status as f_status, b.file_status as fstatus, a.file_status_date, c.tgl_pinjam,c.tgl_kembali, d.class_name, d.room_location 
					   ,(case when date(a.reg_date)= date(now()) then
							'sekarang'
						else
							'sebelumnya'
						end) as is_sekarang,
						(case when c.tgl_pinjam IS NOT NULL AND c.tgl_kembali IS NULL THEN
							'Dipinjam'
						ELSE
							''
						END) as dipinjam,
						TO_CHAR(DATE(a.reg_date),'MM/DD/YY') as tgl_masuk,
						TO_CHAR(a.reg_date,'HH24:MI') as jam_masuk,
                        TO_CHAR(DATE(a.discharge_date),'MM/DD/YY') as tgl_discharge,
						TO_CHAR(a.discharge_date,'HH24:MI') as jam_discharge,
						a.file_status_date - a.reg_date as lama,
		                (select count(regpid) from regpatient where pid=a.pid) as bl   
		                -- add icep, 250613 
		                , EXTRACT(DAY FROM age(now(),a.file_status_date)) as interval_hari
		                , EXTRACT(HOUR FROM age(now(),a.file_status_date)) as interval_jam    
            			, EXTRACT(MINUTE FROM age(now(),a.file_status_date)) as interval_menit    
                        , d.room_prefix , d.bed_prefix                 
						, Age(a.file_masuk_date,a.file_status_date) as lama_status_diluar 
				FROM 	regpatient a LEFT JOIN vhotel_bed d on a.current_bed_nr = d.hbid, 
				        person b LEFT JOIN pinjam_status c ON c.pid = b.pid and c.tgl_kembali is null
				WHERE	a.pid=b.pid
						AND a.pid > 0 
						--AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
		                $addsql 
		                $addsql2
                        $addsql_dok
                        $addsql_class
                        $addsql_ruang
			ORDER BY a.reg_date DESC, LOWER(b.name_real)"; */

		$sql = "SELECT 	a.*,b.*, a.file_status as f_status, b.file_status as fstatus, a.file_status_date, c.tgl_pinjam,c.tgl_kembali, d.class_name, d.room_location 
					   ,(case when date(a.reg_date)= date(now()) then
							'sekarang'
						else
							'sebelumnya'
						end) as is_sekarang,
						(case when c.tgl_pinjam IS NOT NULL AND c.tgl_kembali IS NULL THEN
							'Dipinjam'
						ELSE
							''
						END) as dipinjam,
						TO_CHAR(DATE(a.reg_date),'MM/DD/YY') as tgl_masuk,
						TO_CHAR(a.reg_date,'HH24:MI') as jam_masuk,
                        TO_CHAR(DATE(a.discharge_date),'MM/DD/YY') as tgl_discharge,
						TO_CHAR(a.discharge_date,'HH24:MI') as jam_discharge,
						a.file_status_date - a.reg_date as lama,
		                (select count(regpid) from regpatient where pid=a.pid) as bl   
		                -- add icep, 250613 
		                , EXTRACT(DAY FROM age(now(),a.file_status_date)) as interval_hari
		                , EXTRACT(HOUR FROM age(now(),a.file_status_date)) as interval_jam    
            			, EXTRACT(MINUTE FROM age(now(),a.file_status_date)) as interval_menit    
                        , d.room_prefix , d.bed_prefix                 
						, Age(a.file_masuk_date,a.file_status_date) as lama_status_diluar 
						, e.ifirm_name
				FROM 	regpatient a LEFT JOIN vhotel_bed d on a.current_bed_nr = d.hbid LEFT JOIN insurance_firm e ON a.ifirm_id = e.ifirm_id, 
				        person b LEFT JOIN pinjam_status c ON c.pid = b.pid and c.tgl_kembali is null
				WHERE	(a.pid=b.pid AND (a.file_status <> 2 OR a.file_status IS NULL))
				
						AND a.pid > 0 
						--AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
		                $addsql 
		                $addsql2
                        $addsql_dok
                        $addsql_class
                        $addsql_ruang
		                ORDER BY a.reg_date DESC, LOWER(b.name_real)";
		//if($_SESSION['userdata']->pid=='1') echo '<pre>'.$sql.'</pre>';
		if($exc) {
			$rs = $base->dbQuery($sql);
		} else {		
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
			if($count_row > $base->kcfg['maxnum'])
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
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;
		$jml = 1; //add icep 230712
		$is_kirim=false;
		while(!$rs->EOF)
		{
			if(!$exc) $rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = ($rs->fields['title']=='')? $rs->fields['name_real'] : $rs->fields['name_real'].", ".$rs->fields['title'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
            $tgldisc = $dp->dbtstamp2string($rs->fields['discharge_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['discharge_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/print.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];

            $vbg_keluar = '';
            //echo $rs->fields['interval_hari']." ".$rs->fields['interval_jam']." ".$rs->fields['interval_menit']."<br/>";
			//echo 'akim bl :'.$bl;
 			//PASIEN LAMA NIH ----------------
            if($bl > 1) 
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
               
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                	$dsp_grup = ''; //add icep 230712
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
					
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
		    		$dsp_grup = 'none'; //add icep 230712
		    		//add icep 250613
		    		//echo $rs->fields['interval_jam']."<br/>";
		    		//cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
					
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712
					
					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) 
				{                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                
                }       
            //PASIEN BARU NIH ----------------
            }
			else
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712
					
					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) 
				{
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
            }
            $peminjam = "";
			$fstatus=$rs->fields['fstatus'];
			$f_status=$rs->fields['f_status'];
			if($rs->fields['f_status'] != '')
			{ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
				$fstatus=1;
				$f_status=2;
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                $dsp_grup = 'none'; //add icep 230712
            }
			
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!='')
			{ //jika sedang di pinjam
                $st = '';
		$dsp_grup = ''; //add icep 230712
            }
			if($rs->fields['dipinjam']!='')
			{
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
             
			$lama = str_replace('years','thn', str_replace('day', 'hr', str_replace('days','hr',$rs->fields['lama']))); 
			$lama_status_diluar = str_replace('years','thn', str_replace('day', 'hr', str_replace('days','hr',$rs->fields['lama_status_diluar']))); 
			
			//die($sqd);
			$chk_abvs = $base->dbGetOne("SELECT COUNT(a.roid) AS jml FROM radiologi_order a, radiologi_setup b WHERE b.rsid=a.rsid AND b.rgrid=91 AND a.regpid=".$rs->fields['regpid']);
		
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			//'VTGLM'		=> ($exc) ? $rs->fields['tgl_masuk'].' '.$rs->fields['jam_masuk'] : $tglm,
			'VTGLM'		=> $tglm,
            'VJAM_DISCHARGE' => ($rs->fields['is_discharged']=='t')? $tgldisc : "Pasien belum pulang",
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli.($chk_abvs>0 ? '<strong><font color="red">[ ABVS ]</font></strong>' : ""),
			//'VRUANG' 	=> $rs->fields['room_location'],
            'VRUANG' 	=> $rs->fields['room_location']." / ".$rs->fields['bed_prefix'],//edit icep
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			// 'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'VFUNC'		=> $r2k.' '.$label,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',

			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],
			'VFS'		=> $fstatus,
			'VFSR'		=> $f_status,
			'VISNP'		=> $rs->fields['is_inpatient'],
      		'VJAM_KELUAR' => $rs->fields['file_status_date']==''? '' :$dp->dbtstamp2stringlong($rs->fields['file_status_date']),
      		'VJAM_KEMBALI' => $rs->fields['file_masuk_date']==''? ($fimg == 'i07_3.gif' ?  $base->getLang("Status belum dikembalikan.") : $base->getLang("Status Sudah Dikembalikan.")) :$dp->dbtstamp2stringlong($rs->fields['file_masuk_date']),
      		'VLAMA_STATUS' => $lama_status_diluar,
      		'VLAMA' => $lama,
			//add icep 230712
            'NO'    => $jml,
            'ID'    => $rs->fields['regpid'],
            'DSP'   => $dsp_grup,
            'VBG_KELUAR' => $vbg_keluar,
            'VFIRM' => $rs->fields['ifirm_name'] ?: 'Umum',

			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$jml++;//add icep 230712
		}
		
		//add icep 230712
	        $jml_data=--$jml;
		$tpl->assign('jml_data', $jml_data);

		 $sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_del IS NOT TRUE AND dept_type = '0')) a
						ORDER BY vall DESC, name_formal ASC";
        	$rd = $base->dbquery($sqd);
			$vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox"  onChange="this.form.submit();"');
		 //$link ='?mod=expedisi&cmd=update_file_status_all';
		 $sta ='';
		 if ($no >=1)
		 {
			 if ($is_kirim)
			 {
				$fimg = 'i07_1.gif';
				$ftitle = 'Kirim File Ke Poli Bersangkutan';
			 }
			 else
			 {
				  $fimg = 'i07_3.gif';
				  $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
			 }
			 $sta = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekALLisi(\''.$ftitle.'\');" title="'.$ftitle.'">';
		 }
		 
		$sqlTipeRawat = "SELECT '', 'all' UNION ALL
						SELECT 'Rawat Jalan', 'f' UNION ALL
						SELECT 'Rawat Inap', 't'
						UNION ALL
						SELECT 'UGD', 'u'";
		$rsTipeRawat = $base->dbQuery($sqlTipeRawat);
		$cbTipeRawat = $rsTipeRawat->getMenu2('is_inpatient', $is_inp, false,false, 0, 'id="is_inpatient" onChange="changeTipeRawat(this.value);"');

		//echo $file_status;
		 
		$sqlStatusRM = "SELECT '', 2 UNION ALL
						SELECT 'Dikirim Ke Poli Bersangkutan', 0 UNION ALL
						SELECT 'Diterima dari Poli Bersangkutan', 1 ";
		$rsStatusRM = $base->dbQuery($sqlStatusRM);
		$cbStatusRM = $rsStatusRM->getMenu2('file_status', $file_status, true, false, 0, ' id="file_status"');
		 
		if($is_inp=='f') {
			$valTipeRawat = $base->getLang('Rawat Jalan');
		} elseif($is_inp=='t') {
			$valTipeRawat = $base->getLang('Rawat Inap');
		}
		elseif($is_inp=='u') {
			$valTipeRawat = $base->getLang('UGD');
		}
		
		if($file_status == 2) $valStatusRM = '';
		elseif($file_status == 0) $valStatusRM = 'Dikirim Ke Poli Bersangkutan';
		else $valStatusRM = 'Diterima dari Poli Bersangkutan';
	

		//start icep 230712
	        //$ftitle = 'Kirim File Ke Poli Bersangkutan';
        	//$stg = '<img src="images/icon/i07_1.gif" style="cursor: pointer;" border="0" width="16" onClick="saveActionGroup(\''.$ftitle.'\');" title="'.$ftitle.'">';

		$stg ='';
		if ($no >1)
		{
			if ($is_kirim)
            {
        	   $fimg_g = 'i07_1.gif';
        	   $ftitle_g = 'Kirim File Ke Poli Bersangkutan';
            }
            else
            {
        	   $fimg_g = 'i07_3.gif';
        	   $ftitle_g = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
            }
            $stg = '<img src="images/icon/'.$fimg_g.'" style="cursor: pointer;" border="0" width="16" onClick="saveActionGroup(\''.$ftitle_g.'\');" title="'.$ftitle_g.'">';
        } 
	        //end icep 
	 
		$tpl->assign(array(
		'CMBPOLI'	=>  $vdept,
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VCHECK_U'	=> ($is_inp=='u')?'CHECKED':'',
		'VPID'		=> $pid,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
		'ST'		=> $sta,
		'VKIRIM'	=>$is_kirim,
		
		'Tipe Rawat'			=> $base->getLang('Tipe Rawat'),
		'cbTipeRawat'			=> $cbTipeRawat,
		'Status Rekam Medis'	=> $base->getLang('Status Rekam Medis'),
		'Periode'	=> $base->getLang('Periode'),
		'tgl1' => $start,
		'tgl2' => $end,
		'cbStatusRM'			=> $cbStatusRM,
		'VAL'					=> $is_inp,
		'valTipeRawat'			=> $valTipeRawat,
		'VALPOLI'				=> ($did) ? $base->dbGetOne("SELECT name_short FROM department WHERE did = $did") : "",
		'valStatusRM'			=> $valStatusRM,
		'SID'					=> MYSID,
		'JAM_KELUAR'  => $base->getLang('Tgl/Jam. Status Keluar'),
		'JAM_KEMBALI'  => $base->getLang('Tgl/Jam. Status Kembali'),
		'LAMA_STATUS'  => $base->getLang('Lama Status di Luar'),
    	'LAMA'  => $base->getLang('Lama (Waktu)'),
		'VALL'			=> ($isall=='isall')?'CHECKED':'',
		'STG'       => $stg,//add icep 230712
		'CEKDISP'   => ($no>1)? '':'none', //add icep 260712
		'lebih_dari_24_jam' => $base->getLang('Lebih dari 1 x 24 jam (rajal)'), //icep
        'lebih_dari_48_jam' => $base->getLang('Lebih dari 2 x 24 jam (ranap)'), //icep
        'CMBDOK'    => $cb_doc,// add icep
        'CMBKELAS'    => $cb_kelas,// add icep
        'CMBRUANG'    => $cb_ruang,// add icep
        'JAM_DISCHARGE' => $base->getLang('Tgl/Jam. Pasien Keluar'),
		'p' => ($is_malam == 'f')? 'selected' : '',//add cv 110415
        's' => ($is_malam == 't')? 'selected' : '',//add cv 110415
        'CHK_STATUS2'	=> $file_status == 2 ? 'selected="selected"' : '',
        'CHK_STATUS0'	=> $file_status == 0 ? 'selected="selected"' : '',
        'CHK_STATUS1'	=> $file_status == 1 ? 'selected="selected"' : '',
		));
        
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/ 


    function sub_view_patient_list_16april2020($base) /*{{{*/
  	{
        //$base->db->debug = true;
        //echo "<pre>";var_dump($this->P);var_dump($this->Q);echo "</pre>";
        $exc = $this->get_var('exc');
        $prn = $this->get_var('prn');
        // $tpl = $base->_get_tpl('expedisi2.html');
        $tpl = $base->_get_tpl('expedisi2new.html');//edit icep 240712
        $dp = new dateparse;
	$is_malam = $this->get_var('is_malam');//add cv 110415
        
        //add icep
        //menampilkan filter dokter
        $doc_id = $this->get_var('doc_id');
        $sql = "(SELECT 'ALL',NULL) UNION ALL (SELECT a.nama,a.pid FROM list_dokter a)";
		$rs  = $base->dbQuery($sql);
		$cb_doc = $rs->GetMenu2('doc_id',$doc_id,false,false,0, ' id="doc_id"');
        
        //menampilkan kelas
        $kelas_id = $this->get_var('kelas_id');
        $sql_kelas = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$rskelas = $base->dbquery($sql_kelas);
        $cb_kelas = $rskelas->GetMenu2('kelas_id',$kelas_id,true,false,0, ' id="kelas_id"');
		
		//menampilkan ruangan
        $ruang_id = $this->get_var('ruang_id');
        //if($kelas_id)  $addClass = "AND a.hcid=".$kelas_id;
		$sql_ruangan = "SELECT a.class_name||' - '||b.room_location||' - '||b.room_nr,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 $addClass ORDER BY a.hcid,b.room_nr ASC";
		$rsruangan = $base->dbquery($sql_ruangan);
        $cb_ruang = $rsruangan->GetMenu2('ruang_id',$ruang_id,true,false,0, ' id="ruang_id"');
        
        if($doc_id)
            $addsql_dok = " AND a.doctor_id='".$doc_id."' ";
        if($kelas_id)
            $addsql_class = " AND d.hcid='".$kelas_id."' ";
        if($ruang_id)
            $addsql_ruang = " AND d.hrid='".$ruang_id."' ";
        //end icep
        
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
        
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
        $end	= $this->get_var('tgl2',date('d-m-Y'));	
        $isall		= $this->get_var('isall');
        $isall_cek		= $this->get_var('isall_cek');

  		
      if($exc) {
  			header('content-type: application/vnd.ms-excel');
  			header('Content-Disposition: attachment; filename=ekspedisi_keluar.xls');
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  		} elseif($prn) {
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  			$tpl->assign('PRINT', 'window.print();window.location.replace(\'?mod=expedisi&cmd=view_patient_list&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&is_inpatient='.$this->get_var('is_inpatient', 'all').'&did='.$this->get_var('did',-1).'&file_status='.$this->get_var('file_status', -1).'&tgl1='.$this->get_var('tgl1', date('d-m-Y')).'&tgl2='.$this->get_var('tgl2', date('d-m-Y')).'&isall='.$this->get_var('isall').'&'.MYSID.'\');');
  		}
		
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient', 'all');
		$did = $this->get_var('did',-1);
        $file_status = $this->get_var('file_status', -1);
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        
        $nama = $this->get_var('nama');
        if($nama!='') $addsql2 = "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'"; else $addsql2 = "";
				
		if($is_inp=='f') {
			//$addsql .= " AND a.is_inpatient = false";
			$addsql .= " AND a.current_dept_nr NOT IN('18','304','5')";
			if($did!=-1) $addsql .= " AND a.current_dept_nr=".intval($did);
		} elseif($is_inp=='t') {
			$addsql .= " AND a.is_inpatient = true";
		}
		elseif($is_inp=='u') {
			$addsql .= " AND a.current_dept_nr IN('18','304')";
		}
				
		/*if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		}*/
		
/*		if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		}*/
		
		if($file_status==0) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		}
		
		if (($isall == 'isall') || ($isall_cek == 'true'))
		{
			$addsql .= " AND date(a.reg_date) BETWEEN '$start' AND '$end'";
		}
		else
		{
			$addsql .= " AND a.file_masuk is not true";
		}

		//add cv 110415
        if($is_malam!=''){
            if($is_malam=='f')
                $addsql .=" AND TO_CHAR(a.reg_date,'HH24:MI') BETWEEN '07:00' AND '14:00'";
            if($is_malam=='t')
                $addsql .=" AND TO_CHAR(a.reg_date,'HH24:MI') BETWEEN '14:00' AND '24:00'";
        }
			
			
        //tambahan erik, ganti sql 21 okt 10
		/*$sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
						(select count(regpid) from regpatient where pid=b.pid) as bl    
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (a.discharge_date is NULL OR (a.discharge_date is not NULL AND (a.file_status is not NULL OR a.file_status<>0))) 
				$addsql 
				$addsql2 
				ORDER BY a.reg_date DESC, b.pid ASC"; */
		//echo($sql);
		
		//tambahan erik, ganti sql 10 des 10
		$sql = "SELECT 	a.*,b.*, a.file_status as f_status, b.file_status as fstatus, a.file_status_date, c.tgl_pinjam,c.tgl_kembali, d.class_name, d.room_location 
					   ,(case when date(a.reg_date)= date(now()) then
							'sekarang'
						else
							'sebelumnya'
						end) as is_sekarang,
						(case when c.tgl_pinjam IS NOT NULL AND c.tgl_kembali IS NULL THEN
							'Dipinjam'
						ELSE
							''
						END) as dipinjam,
						TO_CHAR(DATE(a.reg_date),'MM/DD/YY') as tgl_masuk,
						TO_CHAR(a.reg_date,'HH24:MI') as jam_masuk,
                        TO_CHAR(DATE(a.discharge_date),'MM/DD/YY') as tgl_discharge,
						TO_CHAR(a.discharge_date,'HH24:MI') as jam_discharge,
						a.file_status_date - a.reg_date as lama,
		                (select count(regpid) from regpatient where pid=a.pid) as bl   
		                -- add icep, 250613 
		                , EXTRACT(DAY FROM age(now(),a.file_status_date)) as interval_hari
		                , EXTRACT(HOUR FROM age(now(),a.file_status_date)) as interval_jam    
            			, EXTRACT(MINUTE FROM age(now(),a.file_status_date)) as interval_menit    
                        , d.room_prefix , d.bed_prefix                 
						, Age(a.file_masuk_date,a.file_status_date) as lama_status_diluar 
				FROM 	regpatient a LEFT JOIN vhotel_bed d on a.current_bed_nr = d.hbid, 
				        person b LEFT JOIN pinjam_status c ON c.pid = b.pid and c.tgl_kembali is null
				WHERE	a.pid=b.pid
						AND a.pid > 0 
						--AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
		                $addsql 
		                $addsql2
                        $addsql_dok
                        $addsql_class
                        $addsql_ruang
		                ORDER BY a.reg_date DESC, LOWER(b.name_real)";
		//if($_SESSION['userdata']->pid=='1') echo '<pre>'.$sql.'</pre>';
		if($exc) {
			$rs = $base->dbQuery($sql);
		} else {		
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
			if($count_row > $base->kcfg['maxnum'])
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
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;
		$jml = 1; //add icep 230712
		$is_kirim=false;
		while(!$rs->EOF)
		{
			if(!$exc) $rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = ($rs->fields['title']=='')? $rs->fields['name_real'] : $rs->fields['name_real'].", ".$rs->fields['title'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
            $tgldisc = $dp->dbtstamp2string($rs->fields['discharge_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['discharge_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/print.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];

            $vbg_keluar = '';
            //echo $rs->fields['interval_hari']." ".$rs->fields['interval_jam']." ".$rs->fields['interval_menit']."<br/>";
			//echo 'akim bl :'.$bl;
 			//PASIEN LAMA NIH ----------------
            if($bl > 1) 
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
               
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                	$dsp_grup = ''; //add icep 230712
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
					
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
		    		$dsp_grup = 'none'; //add icep 230712
		    		//add icep 250613
		    		//echo $rs->fields['interval_jam']."<br/>";
		    		//cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
					
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712
					
					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) 
				{                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                
                }       
            //PASIEN BARU NIH ----------------
            }
			else
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
			$dsp_grup = ''; //add icep 230712
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					$dsp_grup = 'none'; //add icep 230712
					
					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) 
				{
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					$dsp_grup = 'none'; //add icep 230712

					//add icep 250613
                    //cek interval waktu
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
            }
            $peminjam = "";
			$fstatus=$rs->fields['fstatus'];
			$f_status=$rs->fields['f_status'];
			if($rs->fields['f_status'] != '')
			{ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$tgl1.'&tgl2='.$tgl2;
				$fstatus=1;
				$f_status=2;
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                $dsp_grup = 'none'; //add icep 230712
            }
			
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!='')
			{ //jika sedang di pinjam
                $st = '';
		$dsp_grup = ''; //add icep 230712
            }
			if($rs->fields['dipinjam']!='')
			{
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
             
			$lama = str_replace('years','thn', str_replace('day', 'hr', str_replace('days','hr',$rs->fields['lama']))); 
			$lama_status_diluar = str_replace('years','thn', str_replace('day', 'hr', str_replace('days','hr',$rs->fields['lama_status_diluar']))); 
			
			//die($sqd);
			$chk_abvs = $base->dbGetOne("SELECT COUNT(a.roid) AS jml FROM radiologi_order a, radiologi_setup b WHERE b.rsid=a.rsid AND b.rgrid=91 AND a.regpid=".$rs->fields['regpid']);
		
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			//'VTGLM'		=> ($exc) ? $rs->fields['tgl_masuk'].' '.$rs->fields['jam_masuk'] : $tglm,
			'VTGLM'		=> $tglm,
            'VJAM_DISCHARGE' => ($rs->fields['is_discharged']=='t')? $tgldisc : "Pasien belum pulang",
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli.($chk_abvs>0 ? '<strong><font color="red">[ ABVS ]</font></strong>' : ""),
			//'VRUANG' 	=> $rs->fields['room_location'],
            'VRUANG' 	=> $rs->fields['room_location']." / ".$rs->fields['bed_prefix'],//edit icep
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',

			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],
			'VFS'		=> $fstatus,
			'VFSR'		=> $f_status,
			'VISNP'		=> $rs->fields['is_inpatient'],
      		'VJAM_KELUAR' => $rs->fields['file_status_date']==''? '' :$dp->dbtstamp2stringlong($rs->fields['file_status_date']),
		//      		'VJAM_KEMBALI' => $rs->fields['file_masuk_date']==''? $base->getLang("Status belum dikembalikan.") :$dp->dbtstamp2stringlong($rs->fields['file_masuk_date']),
		'VJAM_KEMBALI' => $rs->fields['file_masuk_date']==''? ($fimg == 'i07_3.gif' ?  $base->getLang("Status belum dikembalikan.") : $base->getLang("Status belum Dikirim.")) :$dp->dbtstamp2stringlong($rs->fields['file_masuk_date']),
      		'VLAMA_STATUS' => $lama_status_diluar,
      		'VLAMA' => $lama,
			//add icep 230712
            'NO'    => $jml,
            'ID'    => $rs->fields['regpid'],
            'DSP'   => $dsp_grup,
            'VBG_KELUAR' => $vbg_keluar,

			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$jml++;//add icep 230712
		}
		
		//add icep 230712
	        $jml_data=--$jml;
		$tpl->assign('jml_data', $jml_data);

		 $sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_del IS NOT TRUE AND dept_type = '0')) a
						ORDER BY vall DESC, name_formal ASC";
        	$rd = $base->dbquery($sqd);
			$vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox"  onChange="this.form.submit();"');
		 //$link ='?mod=expedisi&cmd=update_file_status_all';
		 $sta ='';
		 if ($no >=1)
		 {
			 if ($is_kirim)
			 {
				$fimg = 'i07_1.gif';
				$ftitle = 'Kirim File Ke Poli Bersangkutan';
			 }
			 else
			 {
				  $fimg = 'i07_3.gif';
				  $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
			 }
			 $sta = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekALLisi(\''.$ftitle.'\');" title="'.$ftitle.'">';
		 }
		 
		$sqlTipeRawat = "SELECT '', 'all' UNION ALL
						SELECT 'Rawat Jalan', 'f' UNION ALL
						SELECT 'Rawat Inap', 't'
						UNION ALL
						SELECT 'UGD', 'u'";
		$rsTipeRawat = $base->dbQuery($sqlTipeRawat);
		$cbTipeRawat = $rsTipeRawat->getMenu2('is_inpatient', $is_inp, false,false, 0, 'id="is_inpatient" onChange="changeTipeRawat(this.value);"');
		 
		$sqlStatusRM = "SELECT '', -1 UNION ALL
						SELECT 'Dikirim Ke Poli Bersangkutan', 0 UNION ALL
						SELECT 'Diterima dari Poli Bersangkutan', 1 ";
		$rsStatusRM = $base->dbQuery($sqlStatusRM);
		$cbStatusRM = $rsStatusRM->getMenu2('file_status', $file_status, true, false, 0, ' id="file_status"');
		 
		if($is_inp=='f') {
			$valTipeRawat = $base->getLang('Rawat Jalan');
		} elseif($is_inp=='t') {
			$valTipeRawat = $base->getLang('Rawat Inap');
		}
		elseif($is_inp=='u') {
			$valTipeRawat = $base->getLang('UGD');
		}
		
		if($file_status == -1) $valStatusRM = '';
		elseif($file_status == 0) $valStatusRM = 'Dikirim Ke Poli Bersangkutan';
		else $valStatusRM = 'Diterima dari Poli Bersangkutan';
	

		//start icep 230712
	        //$ftitle = 'Kirim File Ke Poli Bersangkutan';
        	//$stg = '<img src="images/icon/i07_1.gif" style="cursor: pointer;" border="0" width="16" onClick="saveActionGroup(\''.$ftitle.'\');" title="'.$ftitle.'">';

		$stg ='';
		if ($no >1)
		{
			if ($is_kirim)
            {
        	   $fimg_g = 'i07_1.gif';
        	   $ftitle_g = 'Kirim File Ke Poli Bersangkutan';
            }
            else
            {
        	   $fimg_g = 'i07_3.gif';
        	   $ftitle_g = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
            }
            $stg = '<img src="images/icon/'.$fimg_g.'" style="cursor: pointer;" border="0" width="16" onClick="saveActionGroup(\''.$ftitle_g.'\');" title="'.$ftitle_g.'">';
        } 
	        //end icep 
	 
		$tpl->assign(array(
		'CMBPOLI'	=>  $vdept,
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VCHECK_U'	=> ($is_inp=='u')?'CHECKED':'',
		'VPID'		=> $pid,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
		'ST'		=> $sta,
		'VKIRIM'	=>$is_kirim,
		
		'Tipe Rawat'			=> $base->getLang('Tipe Rawat'),
		'cbTipeRawat'			=> $cbTipeRawat,
		'Status Rekam Medis'	=> $base->getLang('Status Rekam Medis'),
		'Periode'	=> $base->getLang('Periode'),
		'tgl1' => $start,
		'tgl2' => $end,
		'cbStatusRM'			=> $cbStatusRM,
		'VAL'					=> $is_inp,
		'valTipeRawat'			=> $valTipeRawat,
		'VALPOLI'				=> ($did) ? $base->dbGetOne("SELECT name_short FROM department WHERE did = $did") : "",
		'valStatusRM'			=> $valStatusRM,
		'SID'					=> MYSID,
		'JAM_KELUAR'  => $base->getLang('Tgl/Jam. Status Keluar'),
		'JAM_KEMBALI'  => $base->getLang('Tgl/Jam. Status Kembali'),
		'LAMA_STATUS'  => $base->getLang('Lama Status di Luar'),
    	'LAMA'  => $base->getLang('Lama (Waktu)'),
		'VALL'			=> ($isall=='isall')?'CHECKED':'',
		'STG'       => $stg,//add icep 230712
		'CEKDISP'   => ($no>1)? '':'none', //add icep 260712
		'lebih_dari_24_jam' => $base->getLang('Lebih dari 1 x 24 jam (rajal)'), //icep
        'lebih_dari_48_jam' => $base->getLang('Lebih dari 2 x 24 jam (ranap)'), //icep
        'CMBDOK'    => $cb_doc,// add icep
        'CMBKELAS'    => $cb_kelas,// add icep
        'CMBRUANG'    => $cb_ruang,// add icep
        'JAM_DISCHARGE' => $base->getLang('Tgl/Jam. Pasien Keluar'),
		'p' => ($is_malam == 'f')? 'selected' : '',//add cv 110415
        's' => ($is_malam == 't')? 'selected' : '',//add cv 110415
		));
        
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/ 

    function sub_view_patient_list_old($base) /*{{{*/
  	{
		#$base->db->debug = true;
  		$exc = $this->get_var('exc');
  		$prn = $this->get_var('prn');
      $tpl = $base->_get_tpl('expedisi2.html');
			
			$dp = new dateparse;
			
			$start	= $this->get_var('tgl1',date('d-m-Y'));		
			$end	= $this->get_var('tgl2',date('d-m-Y'));	
			$isall		= $this->get_var('isall');
			$search = $this->get_var('search');
			//echo "1$isall<br>$search";
			$isall_cek		= $this->get_var('isall_cek');
			if ($search != 'yes'){
				$checked = 'checked';
				$isall = 'isall';
			}else {
				//$checked = '';
				$isall = $this->get_var('isall');
			}
    
  		
      if($exc) {
  			header('content-type: application/vnd.ms-excel');
  			header('Content-Disposition: attachment; filename=ekspedisi_keluar.xls');
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  		} elseif($prn) {
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  			$tpl->assign('PRINT', 'window.print();window.location.replace(\'?mod=expedisi&cmd=view_patient_list&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&is_inpatient='.$this->get_var('is_inpatient', 'all').'&did='.$this->get_var('did',-1).'&file_status='.$this->get_var('file_status', -1).'&tgl1='.$this->get_var('tgl1', date('d-m-Y')).'&tgl2='.$this->get_var('tgl2', date('d-m-Y')).'&isall='.$this->get_var('isall').'&'.MYSID.'\');');
  		}
		
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient', 'all');
		$did = $this->get_var('did',-1);
        $file_status = $this->get_var('file_status', -1);
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        
        $nama = $this->get_var('nama');
        if($nama!='') $addsql2 = "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'"; else $addsql2 = "";
				
		if($is_inp=='f') {
			$addsql .= " AND a.is_inpatient = false";
			if($did!=-1) $addsql .= " AND a.current_dept_nr=".intval($did);
		} elseif($is_inp=='t') {
			$addsql .= " AND a.is_inpatient = true";
		}
				
		/*if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		}*/
		
		if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end'))";
		}
		
		if (($isall == 'isall') || ($isall_cek == 'true'))
		{
			$addsql .= " AND date(a.reg_date) BETWEEN '$start' AND '$end'";
		}
		else
		{
			$addsql .= " AND a.file_masuk is not true";
		}
			
			
        //tambahan erik, ganti sql 21 okt 10
		/*$sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
						(select count(regpid) from regpatient where pid=b.pid) as bl    
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (a.discharge_date is NULL OR (a.discharge_date is not NULL AND (a.file_status is not NULL OR a.file_status<>0))) 
				$addsql 
				$addsql2 
				ORDER BY a.reg_date DESC, b.pid ASC"; */
		//echo($sql);
		
		//tambahan erik, ganti sql 10 des 10
		$sql = "SELECT 	a.*,b.*, a.file_status as f_status, b.file_status as fstatus, a.file_status_date, c.tgl_pinjam,c.tgl_kembali, d.class_name, d.room_location 
					   ,(case when date(a.reg_date)= date(now()) then
							'sekarang'
						else
							'sebelumnya'
						end) as is_sekarang,
						(case when c.tgl_pinjam IS NOT NULL AND c.tgl_kembali IS NULL THEN
							'Dipinjam'
						ELSE
							''
						END) as dipinjam,
			TO_CHAR(DATE(a.reg_date),'MM/DD/YY') as tgl_masuk,
			to_char(a.reg_date,'HH24:MI') as jam_masuk,
			a.file_status_date - a.reg_date as lama,
                        (select count(regpid) from regpatient where pid=a.pid) as bl                        
				FROM 	regpatient a LEFT JOIN vhotel_bed d on a.current_bed_nr = d.hbid, 
				        person b LEFT JOIN pinjam_status c ON c.pid = b.pid and c.tgl_kembali is null
				WHERE	a.pid=b.pid
						AND a.pid > 0 
						--AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
                        $addsql 
                        $addsql2
                        ORDER BY a.reg_date DESC, LOWER(b.name_real)";
		#echo '<pre>'.$sql.'</pre>';
		if($exc) {
			$rs = $base->dbQuery($sql);
		} else {		
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
			if($count_row > $base->kcfg['maxnum'])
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
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;
		$is_kirim=false;
		while(!$rs->EOF)
		{
			if(!$exc) $rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/print.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];
			//echo 'akim bl :'.$bl;
 			//PASIEN LAMA NIH ----------------
			$old_rm = $rs->fields['old_rm']; 
			if(($bl > 1)||($old_rm!='')) 
            //if($bl > 1) 
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					
               
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
					
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					
                }
				else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) 
				{                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					
                
                }       
            //PASIEN BARU NIH ----------------
            }
			else
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) 
				{
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                }
            }
            $peminjam = "";
			$fstatus=$rs->fields['fstatus'];
			$f_status=$rs->fields['f_status'];
			if($rs->fields['f_status'] != '')
			{ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
				$fstatus=1;
				$f_status=2;
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
            }
			
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!='')
			{ //jika sedang di pinjam
                $st = '';
            }
			if($rs->fields['dipinjam']!='')
			{
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
             
			$lama = str_replace('years','thn', str_replace('day', 'hr', str_replace('days','hr',$rs->fields['lama']))); 
			
			//die($sqd);
		
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			//'VTGLM'		=> ($exc) ? $rs->fields['tgl_masuk'].' '.$rs->fields['jam_masuk'] : $tglm,
			'VTGLM'		=> $tglm,
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli,
			'VRUANG' 	=> $rs->fields['room_location'],
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',

			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],
			'VFS'		=> $fstatus,
			'VFSR'		=> $f_status,
			'VISNP'		=> $rs->fields['is_inpatient'],
      			'VJAM_KELUAR' => $rs->fields['file_status_date']==''? '' :$dp->dbtstamp2stringlong($rs->fields['file_status_date']),
      			'VLAMA' => $lama,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		// last edit sql dept icep 24/-4/12
		 $sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
						ORDER BY vall DESC, name_formal ASC";
        	$rd = $base->dbquery($sqd);
			$vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox"  onChange="this.form.submit();"');
		 //$link ='?mod=expedisi&cmd=update_file_status_all';
		 $sta ='';
		 if ($no >=1)
		 {
			 if ($is_kirim)
			 {
				$fimg = 'i07_1.gif';
				$ftitle = 'Kirim File Ke Poli Bersangkutan';
			 }
			 else
			 {
				  $fimg = 'i07_3.gif';
				  $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
			 }
			 $sta = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekALLisi(\''.$ftitle.'\');" title="'.$ftitle.'">';
		 }
		 
		$sqlTipeRawat = "SELECT '', 'all' UNION ALL
						SELECT 'Rawat Jalan', 'f' UNION ALL
						SELECT 'Rawat Inap', 't'";
		$rsTipeRawat = $base->dbQuery($sqlTipeRawat);
		$cbTipeRawat = $rsTipeRawat->getMenu2('is_inpatient', $is_inp, false,false, 0, 'id="is_inpatient" onChange="changeTipeRawat(this.value);"');
		 
		$sqlStatusRM = "SELECT '', -1 UNION ALL
						SELECT 'Dikirim Ke Poli Bersangkutan', 0 UNION ALL
						SELECT 'Diterima dari Poli Bersangkutan', 1 ";
		$rsStatusRM = $base->dbQuery($sqlStatusRM);
		$cbStatusRM = $rsStatusRM->getMenu2('file_status', $file_status, true, false, 0, ' id="file_status"');
		 
		if($is_inp=='f') {
			$valTipeRawat = $base->getLang('Rawat Jalan');
		} elseif($is_inp=='t') {
			$valTipeRawat = $base->getLang('Rawat Inap');
		}
		
		if($file_status == -1) $valStatusRM = '';
		elseif($file_status == 0) $valStatusRM = 'Dikirim Ke Poli Bersangkutan';
		else $valStatusRM = 'Diterima dari Poli Bersangkutan';
		 
		$tpl->assign(array(
		'CMBPOLI'	=>  $vdept,
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VPID'		=> $pid,
		'ISALL'		=> $checked,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
		'ST'		=> $sta,
		'VKIRIM'	=>$is_kirim,
		
		'Tipe Rawat'			=> $base->getLang('Tipe Rawat'),
		'cbTipeRawat'			=> $cbTipeRawat,
		'Status Rekam Medis'	=> $base->getLang('Status Rekam Medis'),
		'Periode'	=> $base->getLang('Periode'),
		'tgl1' => $start,
		'tgl2' => $end,
		'cbStatusRM'			=> $cbStatusRM,
		'VAL'					=> $is_inp,
		'valTipeRawat'			=> $valTipeRawat,
		'VALPOLI'				=> ($did) ? $base->dbGetOne("SELECT name_short FROM department WHERE did = $did") : "",
		'valStatusRM'			=> $valStatusRM,
		'SID'					=> MYSID,
    		'JAM_KELUAR'  => $base->getLang('Jam Keluar'),
    		'LAMA'  => $base->getLang('Lama (Waktu)'),
		'VALL'			=> ($isall=='isall')?'CHECKED':'',
		));
        
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/   
 
    function sub_view_patient_list_rem_by_yahya($base) /*{{{*/
  	{//$base->db->debug = true;
  		$exc = $this->get_var('exc');
  		$prn = $this->get_var('prn');
      $tpl = $base->_get_tpl('expedisi2.html');
  		
      if($exc) {
  			header('content-type: application/vnd.ms-excel');
  			header('Content-Disposition: attachment; filename=ekspedisi_keluar.xls');
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  		} elseif($prn) {
  			$tpl = $base->_get_tpl('expedisi2_exc.html');
  			$tpl->assign('PRINT', 'window.print();window.location.replace(\'?mod=expedisi&cmd=view_patient_list&pid='.$this->get_var('pid').'&nama='.$this->get_var('nama').'&is_inpatient='.$this->get_var('is_inpatient', 'all').'&did='.$this->get_var('did',-1).'&file_status='.$this->get_var('file_status', -1).'&'.MYSID.'\');');
  		}
		
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient', 'all');
		$did = $this->get_var('did',-1);
        $file_status = $this->get_var('file_status', -1);
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        
        $nama = $this->get_var('nama');
        if($nama!='') $addsql2 = "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'"; else $addsql2 = "";
				
		if($is_inp=='f') {
			$addsql .= " AND a.is_inpatient = false";
			if($did!=-1) $addsql .= " AND a.current_dept_nr=".intval($did);
		} elseif($is_inp=='t') {
			$addsql .= " AND a.is_inpatient = true";
		}
				
		if($file_status==0) {
			$addsql .= " AND (b.file_status = 0 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		} elseif($file_status==1) {
			$addsql .= " AND (b.file_status = 1 and a.file_status = 0)";
		} else {
			$addsql .= " AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))";
		}

        //tambahan erik, ganti sql 21 okt 10
		/*$sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
						(select count(regpid) from regpatient where pid=b.pid) as bl    
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (a.discharge_date is NULL OR (a.discharge_date is not NULL AND (a.file_status is not NULL OR a.file_status<>0))) 
				$addsql 
				$addsql2 
				ORDER BY a.reg_date DESC, b.pid ASC"; */
		//echo($sql);
		
		//tambahan erik, ganti sql 10 des 10
		$sql = "SELECT 	a.*,b.*, a.file_status as f_status, b.file_status as fstatus, a.file_status_date, c.tgl_pinjam,c.tgl_kembali, d.class_name, d.room_location 
					   ,(case when date(a.reg_date)= date(now()) then
							'sekarang'
						else
							'sebelumnya'
						end) as is_sekarang,
						(case when c.tgl_pinjam IS NOT NULL AND c.tgl_kembali IS NULL THEN
							'Dipinjam'
						ELSE
							''
						END) as dipinjam,
                        (select count(regpid) from regpatient where pid=a.pid) as bl                        
				FROM 	regpatient a LEFT JOIN vhotel_bed d on a.current_bed_nr = d.hbid, 
				        person b LEFT JOIN pinjam_status c ON c.pid = b.pid and c.tgl_kembali is null
				WHERE	a.pid=b.pid and a.file_masuk is not true
						AND a.pid > 0 
						--AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
                        $addsql 
                        $addsql2
                        ORDER BY a.reg_date DESC, LOWER(b.name_real)";
		#echo '<pre>'.$sql.'</pre>';
		if($exc) {
			$rs = $base->dbQuery($sql);
		} else {		
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");
			if($count_row > $base->kcfg['maxnum'])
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
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;
		$is_kirim=false;
		while(!$rs->EOF)
		{
			if(!$exc) $rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/print.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];
			//echo 'akim bl :'.$bl;
 			//PASIEN LAMA NIH ----------------
            if($bl > 1) 
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					
               
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
					
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
					
                }
				else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) 
				{                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
					
                
                }       
            //PASIEN BARU NIH ----------------
            }
			else
			{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) 
				{
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) 
				{
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    $is_kirim=true;
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) 
				{
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) 
				{
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }
				else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) 
				{
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                }
            }
            $peminjam = "";
			$fstatus=$rs->fields['fstatus'];
			$f_status=$rs->fields['f_status'];
			if($rs->fields['f_status'] != '')
			{ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
				$fstatus=1;
				$f_status=2;
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\',\''.$ftitle.'\')" title="'.$ftitle.'">';
                
            }
			
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!='')
			{ //jika sedang di pinjam
                $st = '';
            }
			if($rs->fields['dipinjam']!='')
			{
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
             
			 
			
			//die($sqd);
		
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			'VTGLM'		=> $tglm,
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli,
			'VRUANG' 	=> $rs->fields['room_location'],
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',

			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],
			'VFS'		=> $fstatus,
			'VFSR'		=> $f_status,
			'VISNP'		=> $rs->fields['is_inpatient'],
      'VJAM_KELUAR' => $rs->fields['file_status_date']==''? '' :$dp->dbtstamp2stringlong($rs->fields['file_status_date']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		 $sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_del IS NOT TRUE AND dept_type = '0')) a
						ORDER BY vall DESC, name_formal ASC";
        	$rd = $base->dbquery($sqd);
			$vdept = $rd->getMenu2('did', $did, false, false, 0, 'class="textbox"  onChange="this.form.submit();"');
		 //$link ='?mod=expedisi&cmd=update_file_status_all';
		 $sta ='';
		 if ($no >=1)
		 {
			 if ($is_kirim)
			 {
				$fimg = 'i07_1.gif';
				$ftitle = 'Kirim File Ke Poli Bersangkutan';
			 }
			 else
			 {
				  $fimg = 'i07_3.gif';
				  $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
			 }
			 $sta = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekALLisi(\''.$ftitle.'\');" title="'.$ftitle.'">';
		 }
		 
		$sqlTipeRawat = "SELECT '', 'all' UNION ALL
						SELECT 'Rawat Jalan', 'f' UNION ALL
						SELECT 'Rawat Inap', 't'";
		$rsTipeRawat = $base->dbQuery($sqlTipeRawat);
		$cbTipeRawat = $rsTipeRawat->getMenu2('is_inpatient', $is_inp, false,false, 0, 'id="is_inpatient" onChange="changeTipeRawat(this.value);"');
		 
		$sqlStatusRM = "SELECT '', -1 UNION ALL
						SELECT 'Dikirim Ke Poli Bersangkutan', 0 UNION ALL
						SELECT 'Diterima dari Poli Bersangkutan', 1 ";
		$rsStatusRM = $base->dbQuery($sqlStatusRM);
		$cbStatusRM = $rsStatusRM->getMenu2('file_status', $file_status, true, false, 0, ' id="file_status"');
		 
		if($is_inp=='f') {
			$valTipeRawat = $base->getLang('Rawat Jalan');
		} elseif($is_inp=='t') {
			$valTipeRawat = $base->getLang('Rawat Inap');
		}
		
		if($file_status == -1) $valStatusRM = '';
		elseif($file_status == 0) $valStatusRM = 'Dikirim Ke Poli Bersangkutan';
		else $valStatusRM = 'Diterima dari Poli Bersangkutan';
		 
		$tpl->assign(array(
		'CMBPOLI'	=>  $vdept,
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VPID'		=> $pid,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
		'ST'		=> $sta,
		'VKIRIM'	=>$is_kirim,
		
		'Tipe Rawat'			=> $base->getLang('Tipe Rawat'),
		'cbTipeRawat'			=> $cbTipeRawat,
		'Status Rekam Medis'	=> $base->getLang('Status Rekam Medis'),
		'cbStatusRM'			=> $cbStatusRM,
		'VAL'					=> $is_inp,
		'valTipeRawat'			=> $valTipeRawat,
		'VALPOLI'				=> ($did) ? $base->dbGetOne("SELECT name_short FROM department WHERE did = $did") : "",
		'valStatusRM'			=> $valStatusRM,
		'SID'					=> MYSID,
    'JAM_KELUAR'  => $base->getLang('Jam Keluar'),
		));
        
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/
    
    // new revisi ambil dari ummi
    // icep , 070613
    function sub_view_patient_list_personal($base) /*{{{*/
	{
        $tpl = $base->_get_tpl('expedisi3.html');
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient','f');
        
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        $start	= $this->get_var('tgl1',date('d-m-Y'));		
        $end	= $this->get_var('tgl2',date('d-m-Y'));
        
            
        $sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
				(select count(regpid) from regpatient where pid=b.pid) as bl    
				-- add icep, 250613 
                , EXTRACT(DAY FROM age(now(),a.file_status_date)) as interval_hari
                , EXTRACT(HOUR FROM age(now(),a.file_status_date)) as interval_jam    
    			, EXTRACT(MINUTE FROM age(now(),a.file_status_date)) as interval_menit 
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date) BETWEEN '$start' AND '$end')) 
				$addsql 
				ORDER BY LOWER(b.name_real),a.reg_date DESC";
						
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
        if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF){
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;

		while(!$rs->EOF)
		{
			$rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/data_medis.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];
 			//PASIEN LAMA NIH ----------------
            if($bl > 1) {
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
               
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                    //cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                    //cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) {                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                	//cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }       
            //PASIEN BARU NIH ----------------
            }else{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                    //cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                    //cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) {
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                    //cek interval waktu,icep 280613
		    		if($rs->fields['is_inpatient']=='t'){//pasien ranap
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 2 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 2 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fc8686';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}else{//pasien rajal
		    			if($rs->fields['interval_hari'] != NULL && $rs->fields['interval_jam'] != NULL && $rs->fields['interval_menit'] != NULL){
	                    	if($rs->fields['interval_hari'] >= 1 && $rs->fields['interval_jam'] >= 0 && $rs->fields['interval_menit'] >= 0){
	                    		if($rs->fields['interval_hari'] = 1 && $rs->fields['interval_jam'] = 0 && $rs->fields['interval_menit'] = 0){
	                    			$vbg_keluar = $bgcolor;
	                    		}else{
	                    			$vbg_keluar = '#fff000';
	                    		}
	                    		
	                    	}else{
	                    		$vbg_keluar = $bgcolor;
	                    	}
						}else{
							$vbg_keluar = $bgcolor;
						}
		    		}
                    //end cek interval waktu
                }
            }
            $peminjam = "";
			if($rs->fields['f_status'] != ''){ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&tgl1='.$start.'&tgl2='.$end;
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
            }
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!=''){ //jika sedang di pinjam
                $st = '';
            }
			if($rs->fields['dipinjam']!=''){
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
                  
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			'VTGLM'		=> $tglm,
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli,
			'VRUANG' 	=> $rs->fields['room_location'],
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',
			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],

			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VPID'		=> $pid,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
        'VTGL1'     => $tgl1,
        'VTGL2'     => $tgl2,
        //add icep 280613
		'lebih_dari_24_jam' => $base->getLang('Lebih dari 1 x 24 jam (rajal) '),
		'lebih_dari_48_jam' => $base->getLang('Lebih dari 2 x 24 jam (ranap) '),
		));
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/
    //----end tambah erik
    
    function sub_view_patient_list_personal_old($base) /*{{{*/
	{
        $tpl = $base->_get_tpl('expedisi3.html');
        $tpl->defineDynamicBlock('row');
        $is_inp = $this->get_var('is_inpatient','f');
        
        $dp = new dateparse;
        
        $pid = $this->get_var('pid');
        $pid = str_replace("-","",$pid);
        if($pid!='') $addsql = " AND a.pid=".intval($pid); else $addsql = "";
        
        $sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus,
				(select count(regpid) from regpatient where pid=b.pid) as bl    
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
				AND file_masuk='f'
				AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))
				$addsql 
				ORDER BY LOWER(b.name_real),a.reg_date DESC";
						
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
        if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF){
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;

		while(!$rs->EOF)
		{
			$rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}

			$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
			$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
			$dok  = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';

            $r2k   = '<img src="images/icon/data_medis.gif" style="cursor: pointer;" border="0" width="16" onClick="popFullScreen2(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
            $label = '<img src="images/icon/discharge.gif" style="cursor: pointer;" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';
            $bl    = $rs->fields['bl'];
 			//PASIEN LAMA NIH ----------------
            if($bl > 1) {
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
        		    // belum diapa-apain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = 'Kirim File Ke Poli Bersangkutan';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
               
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
                    // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
                    $bgcolor = "#CCFFCC";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }else if((($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2))) {                              //untuk yang kemarin
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#C3C3C3";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }       
            //PASIEN BARU NIH ----------------
            }else{
                if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
        		    // belum diapa-apain (Pasien Baru)
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
                    // belum ngapa-ngapain
                    $bgcolor = "#FFFFFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_1.gif';
                    $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&poli_nr='.$poli_nr.'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
                    // baru dalam tahap proses
                    $bgcolor = "#CCFFCC";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
                    // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
                    $bgcolor = "#99CCFF";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    $st = '';
                }else if(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) {
                    // sudah diapa-apain
                    $bgcolor = "#FFC4C4";
        			$vbg = "#FFAA00";
                    $fimg = 'i07_3.gif';
                    $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
                    
                    $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                    $st = '<img src="images/icon/'.$fimg.'" border="0" style="cursor: pointer;" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                }
            }
            $peminjam = "";
			if($rs->fields['f_status'] != ''){ // bypass poly
                
                $link = '?mod=expedisi&cmd=update_file_status&row='.$page.'&fs=1&fsr=2&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'];
                $st = '<img src="images/icon/'.$fimg.'" style="cursor: pointer;" border="0" width="16" onClick="cekisi(\''.$link.'\',\''.$rs->fields['pid'].'\',\''.$rs->fields['regpid'].'\')" title="'.$ftitle.'">';
                
            }
			$reg_date = explode(" ",$rs->fields['reg_date']);
            if($rs->fields['tgl_pinjam']!=''){ //jika sedang di pinjam
                $st = '';
            }
			if($rs->fields['dipinjam']!=''){
			    $pidnya = $rs->fields['pid'];
			    $sqlnya = "SELECT e.name_real as dokter, f.name_real as nurse
                        FROM pinjam_status b 
                        LEFT JOIN person e ON b.pid_dok = e.pid
                        LEFT JOIN person f ON b.pid_nurse = f.pid
                        WHERE  
                        b.pid = $pidnya";
                $datanya= $base->db->Execute($sqlnya);
			    $pjdokter = $datanya->fields['dokter'];
                $pjnurse  = $datanya->fields['nurse'];
                if(($pjdokter!="")&&($pjnurse!="")) $peminjam = " : ".$pjdokter.", ".$pjnurse;
                else if(($pjdokter=="")&&($pjnurse!="")) $peminjam = " : ".$pjnurse;
                else if(($pjdokter!="")&&($pjnurse=="")) $peminjam = " : ".$pjdokter;
                else $peminjam = " : None";
			}
                  
			$tpl->assignDynamic('row',array(
			'VBGCOLOR'	=> $bgcolor,
			'VBG'		=> $vbg,
			'VNO'		=> $noo,
			'VNORM'		=> $norm,
			'VPID'		=> $rs->fields['pid'],
			'VREGPID'	=> $rs->fields['regpid'],
			'VDID'		=> $rs->fields['current_dept_nr'],
			'VSEX' 		=> $sex,
			'VSEXX' 	=> '',
			'VNAMA' 	=> $namap,
			'VTGLM'		=> $tglm,
			'VTGLK'		=> '',
			'VJAM' 		=> '',
			'VPOLI' 	=> $poli,
			'VRUANG' 	=> $rs->fields['room_location'],
			'VKELAS'	=> $rs->fields['class_name'],
			'VDOK'		=> $dok,
			'VDIPINJAM'	=> $rs->fields['dipinjam'].$peminjam,
			'VFUNC'		=> $r2k.' '.$label.' '.$st,
			'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
			'VHREF'		=> '#',
			'REGPID'    => $rs->fields['regpid'],
			'SID'       => MYSID,
			'URL'       => $base->kcfg['url'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
        'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
		'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
		'VPID'		=> $pid,
		'VNAMA'		=> $nama,
	    'URL'       => $base->kcfg['url'],
		));
        
		$this->_header_view_patient_list($base,$tpl);
        $this->tpl = $tpl;
	} /*}}}*/
    //----end tambah erik
    
    
    
    
	function sub_view_patient_list2($base) /*{{{*/
	{
	//$base->db->debug = true;
		$tpl = $base->_get_tpl('expedisi.html');
		$tpl->defineDynamicBlock('row');
		$is_inp = $this->get_var('is_inpatient','f');
		$pid = $this->get_var('pid');
		$pid = str_replace("-","",$pid);
		$nama = $this->get_var('nama');
		$dp = new dateparse;
    //echo "PID=$pid<br>";
	
	/*
		$d1 = $this->get_var('d1',date('d'));
		$m1 = $this->get_var('m1',date('m'));
		$y1 = $this->get_var('y1',date('Y'));
		$h1 = $this->get_var('h1',date('H'));
		$i1 = $this->get_var('i1',date('i'));
		$date['start'] = $y1.'-'.$m1.'-'.$d1.' '.$h1.':'.$i1.':00';

		$d2 = $this->get_var('d2',date('d'));
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		$h2 = $this->get_var('h2',date('H'));
		$i2 = $this->get_var('i2',date('i'));
		$date['end'] = $y2.'-'.$m2.'-'.$d2.' '.$h2.':'.$i2.':00';
	*/
		$sql = "SELECT 	*, a.file_status as f_status, b.file_status as fstatus 
				FROM 	regpatient a, person b
				WHERE	a.pid=b.pid
						AND file_masuk='f'
						AND a.pid > 0 and a.is_discharged='f' 
						";
		#$sql .= "		AND a.reg_date BETWEEN '".$date['start']."' AND '".$date['end']."'";
/*						
		if($is_inp=='f')
			$sql .= "	AND a.is_inpatient='f'";
		if($is_inp=='t')
			$sql .= "	AND a.is_inpatient='t'";
*/		

		if($pid!='')
			$sql .= "	AND a.pid=".intval($pid);
		if($nama!='')
			$sql .= "	AND LOWER(b.name_real) LIKE '%%".$nama."%%'";

    #$sql .= "ORDER	BY LOWER(b.name_real),a.regpid";    
    #$sql .= " ORDER	BY a.reg_date DESC";
    $sql .= "ORDER BY LOWER(b.name_real),a.reg_date DESC";
		//echo $sql."<br>";
		#$rs  = $base->dbQuery($sql);
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rsn = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
			$tpl->assign('row' , '<tr bgcolor="#FFFFFF"><td colspan="10">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		$no = 0;

		while(!$rs->EOF)
		{
			$rsn->movenext();
			$keynama = strtolower($nama);
			$rsnama  = strtolower($rs->fields['name_real']);
			if(($pid!='' && $pid==$rs->fields['pid']) || ($keynama == $rsnama))
			{
				//$bgcolor = "#DBFDD9";
				#$fmasuk = '<input type="submit" name="Submit" value="File Masuk" class="buttons" 
				#			onclick="document.location=\'?mod=expedisi&cmd=file_masuk&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\';">';
				$fnama = $rs->fields['name_real'];
				$fpid  = $rs->fields['pid'];
			}
			else
			{
				//$bgcolor = "#F5F5F5";
				$fmasuk = '';
			}

			if($lastpid!=$rs->fields['pid'])
			{				
				$namap = $rs->fields['name_real'];
				$sex = '<img src="images/icon/'.$this->get_sex_image($rs->fields['sex']).'" alt="{VSEXX}" border="0" >';
				$norm = $this->get_medical_record_id($rs->fields['pid']);
				$lastpid = $rs->fields['pid'];
				$no++;
				$noo = $no;
			}
			else
			{
				$namap = '';
				$sex = '';
				$norm = '';
				$noo = '';
				$fmasuk = '';
			}
      
      /*
			if($rsn->fields['pid']==$rs->fields['pid'])
			{
				$tglm = '';
				$poli = '';
				$dok = '';
        
				while($rsn->fields['pid']==$rs->fields['pid'])
				{
					$tglm .= $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date'])."<br>";
					$poli .= $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br><br>";
					$dok .= ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br><br>":'';
					
					$rs->movenext();
					$rsn->movenext();
				}
        $tglm .= $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date'])."<br>";
				$poli .= $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br><br>";
        $dok .= ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br><br>":'';
        echo 'asup<br><br>';
			}
			else
			{	
      */
				//echo $rs->fields['name_real']."<br>";
				$tglm = $dp->dbtstamp2string($rs->fields['reg_date'])."<br>".$dp->dbtstamp2stringtime($rs->fields['reg_date']);
				//$tglm = '';
				$poli = $this->_get_dept_name($base,$rs->fields['current_dept_nr'])."<br>";
				$dok = ($rs->fields['doctor_id']!='')?$this->_get_doctor_name($base,$rs->fields['doctor_id'])."<br>":'';
				//echo 'teu asup<br><br>';
			//}
			/*
         $fmasuk = '<input type="submit" name="Submit" value="File Masuk" class="buttons" 
							onclick="document.location=\'?mod=expedisi&cmd=file_masuk&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\';">';
      
      $fmasuk = '<img src="images/icon/documents.gif" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=file_masuk&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="File Masuk">';
      */

      $r2k = '<img src="images/icon/data_medis.gif" border="0" width="16" onClick="popFullScreen(\'?mod=patient_r2k&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;" title="'.$base->getLang('Cetak R2K').'">';
      $label = '<img src="images/icon/discharge.gif" border="0" width="16" onClick="band('.$rs->fields['regpid'].');" title="'.$base->getLang('Label Identitas').'">';

      /*
      if($rs->fields['fstatus'] == 0) { 
        $fimg = 'i07_1.gif';
        $ftitle = 'Kirim File Ke Poli Bersangkutan';
      } else {
        $fimg = 'i07_3.gif';
        $ftitle = 'Terima File Dari Poli Bersangkutan';
      }
      
        $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
      */

        $sqb = "select count(regpid) as bl from regpatient where pid=".intval($rs->fields['pid']);
        $bl = $base->dbGetOne($sqb);
		//echo $bl.' = '.$rs->fields['pid'].' = '.$namap.' = '.$rs->fields['fstatus'].' || '.$rs->fields['f_status'].'<br>';
        if($bl > 1) {
          if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
		    // belum diapa-apain (Pasien Lama)
            $bgcolor = "#FFFFCC";
			$vbg = "#FFFFCC";
            $fimg = 'i07_1.gif';
            $ftitle = 'Kirim File Ke Poli Bersangkutan';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
            // belum ngapa-ngapain
            $bgcolor = "#FFFFCC";
			$vbg = "#FFFFCC";
            $fimg = 'i07_1.gif';
            $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
            // baru dalam tahap proses ( Dikirim ke poli bersangkutan )
            $bgcolor = "#CCFFCC";
			$vbg = "#FFFFCC";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';

            $st = '';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
            // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
            $bgcolor = "#99CCFF";
			$vbg = "#FFFFCC";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';

            $st = '';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) {
            // sudah diapa-apain
            $bgcolor = "#FFC4C4";
			$vbg = "#FFFFCC";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          }
        } else {
          if(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == '')) {
		    // belum diapa-apain (Pasien Baru)
            $bgcolor = "#FFFFCC";
			$vbg = "#FFCC66";
            $fimg = 'i07_1.gif';
            $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == '')) {
            // belum ngapa-ngapain
            $bgcolor = "#FFFFCC";
			$vbg = "#FFCC66";
            $fimg = 'i07_1.gif';
            $ftitle = ''.$base->getLang('Kirim File Ke Poli Bersangkutan').'';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 0)) {
            // baru dalam tahap proses
            $bgcolor = "#CCFFCC";
			$vbg = "#FFCC66";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';

            $st = '';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 1)) {
            // lagi dalam apa-apain (Sudah Diterima oleh Poli Bersangkutan)
            $bgcolor = "#99CCFF";
			$vbg = "#FFCC66";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';
            
            $st = '';
          } elseif(($rs->fields['fstatus'] == 1) && ($rs->fields['f_status'] == 2)) {
            // sudah diapa-apain
            $bgcolor = "#FFC4C4";
			$vbg = "#FFCC66";
            $fimg = 'i07_3.gif';
            $ftitle = ''.$base->getLang('Terima File Dari Poli Bersangkutan').'';

            $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
          }
        }

        /*
        $st = '<img src="images/icon/'.$fimg.'" border="0" width="16" onClick="window.location.replace(\'?mod=expedisi&cmd=update_file_status&fs='.$rs->fields['fstatus'].'&fsr='.$rs->fields['f_status'].'&is_inp='.$rs->fields['is_inpatient'].'&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'\');" title="'.$ftitle.'">';
        
        } elseif(($rs->fields['fstatus'] == 0) && ($rs->fields['f_status'] == 2)) {
          // diterima kembali
          $bgcolor = "#FF6600";
        }
        */
      
      $reg_date = explode(" ",$rs->fields['reg_date']);
                  
			$tpl->assignDynamic('row',array(
					'VBGCOLOR'	=> $bgcolor,
					'VBG'		=> $vbg,
					'VNO'		=> $noo,
				    'VNORM'		=> $norm,
					'VSEX' 		=> $sex,
					'VSEXX' 	=> '',
					'VNAMA' 	=> $namap,
					'VTGLM'		=> $tglm,
					'VTGLK'		=> '',
					'VJAM' 		=> '',
					'VPOLI' 	=> $poli,
					'VRUANG' 	=> '',
					'VKELAS'	=> '',
					'VDOK'		=> $dok,
					'VFUNC'		=> $r2k.' '.$label.' '.$st,
					'HREF'		=> "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&",
					'VHREF'		=> '#',
          'REGPID'  => $rs->fields['regpid'],
          'SID'     => MYSID,
          'URL'     => $base->kcfg['url'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
			'VCHECK_T'	=> ($is_inp=='t')?'CHECKED':'',
			'VCHECK_F'	=> ($is_inp=='f')?'CHECKED':'',
			'VPID'		=> $fpid,
			'VNAMA'		=> $fnama,
			
			'D1'		=> $dp->get_combo_option_date($d1),
			'M1'		=> $dp->get_combo_option_month_long($m1),
			'Y1'		=> $dp->get_combo_option_year($y1,$y1-5,$y1+5),
			'H1'		=> $dp->get_combo_option_hour($h1),
			'I1'		=> $dp->get_combo_option_minute($i1),
			
			'D2'		=> $dp->get_combo_option_date($d2),
			'M2'		=> $dp->get_combo_option_month_long($m2),
			'Y2'		=> $dp->get_combo_option_year($y2,$y2-5,$y2+5),
			'H2'		=> $dp->get_combo_option_hour($h2),
			'I2'		=> $dp->get_combo_option_minute($i2),
			'EKSPEDISI_REKAM_MEDIK(STATUS_DI_LUAR)'=>$base->getlang('EKSPEDISI REKAM MEDIS (STATUS DI LUAR)'),
			'Nama'	=>$base->getlang('Nama'),
			'Cetak_R2K'=>$base->getlang('Cetak R2K'),
			'Di_Kirim_Ke_Poli_Bersangkutan'=>$base->getlang('Dikirim Ke Poli Bersangkutan'),
			'Tutup_Kunjungan'=>$base->getlang('Tutup Kunjungan'),
			'Label_Identitas'=>$base->getlang('Label Identitas'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Tgl.Masuk'=>$base->getlang('Tgl.Masuk'),
			'Poli'=>$base->getlang('Klinik'),
			'Ruang'=>$base->getlang('Ruang'),
			'Kelas'=>$base->getlang('Kelas'),
			'Dokter'=>$base->getlang('Dokter'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Pasien_Baru'=>$base->getlang('Pasien Baru'),
			'Pasien_Lama'=>$base->getlang('Pasien Lama'),
			'Dikirim_Ke_Poli_Bersangkutan'=>$base->getlang('Dikirim Ke Poli Bersangkutan'),
			'Sudah_Diterima_oleh_Poli_Bersangkutan'=>$base->getlang('Sudah Diterima oleh Poli Bersangkutan'),
			'Belum_terima_dari_Poli_Bersangkutan'=>$base->getlang('Belum terima dari Poli Bersangkutan'),
			'File_Tidak_Ada_di_Rekam_Medis'=>$base->getlang('File Tidak Ada di Rekam Medis'),
			'Pasien_Batal_Registrasi'=>$base->getlang('Pasien Batal Registrasi'),
			'Cari'=>$base->getlang('Cari'),
			
			'URL'     => $base->kcfg['url'],
		));
		$this->tpl = $tpl;
	} /*}}}*/

  function sub_update_file_status($base)/*{{{*/
  {
    $fs_p = $this->get_var('fs');
    $fs_r = $this->get_var('fsr');
    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $is_inp = $this->get_var('is_inp');

    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    if(($fs_p == 0) && ($fs_r == '')) {
      $sql[] = "update person set file_status=1 where pid=".$pid;
      $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
    } elseif(($fs_p == 1) && ($fs_r == '')) {
      $sql[] = "update person set file_status=1 where pid=".$pid;
      $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
    }elseif(($fs_p == 1) && ($fs_r == 2)) {
$sql[] = "update person set file_status=0 where pid=".$pid;
      $sql[] = "update regpatient set file_status=2, file_masuk_date=now(),file_masuk='t' where regpid=".$regpid;

	   /*die("<script language='javascript'>
            window.location.replace('?mod=expedisi&cmd=file_masuk&is_inp={$is_inp}&pid={$pid}&regpid={$regpid}');
	  </script>");*/
      //$sql[] = "update person set file_status=0 where pid=".$pid;
      //$sql[] = "update regpatient set file_status=2 where regpid=".$regpid;
    }
    //print_r($sql);
	//die();
	
    foreach($sql as $k => $v) {
      $ok  = $base->dbQuery($v);
      if(!$ok)
          $base->db->rollBackTrans();
      else
          $base->db->commitTrans();
    }

    $base->kcfg['soft_error'] = true;

    die("<script language='javascript'>window.location.replace('?mod=expedisi&cmd=view_patient_list&".MYSID."');</script>");
  }/*}}}*/
	
	function sub_file_masuk($base)/*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$is_inp = $this->get_var('is_inp');
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		if($is_inp=='t')
			$sql = "UPDATE regpatient SET file_masuk='t',file_masuk_date=now() WHERE regpid=".$regpid."";
		else
		{
			/*
			$sql = "UPDATE 	regpatient SET file_masuk='t',file_masuk_date=now()
							,is_discharged='t',discharge_date=now()
							,discharge_by=".$_SESSION['userdata']->pid."
							,modify_id=".$_SESSION['userdata']->pid."
							,modify_time=now()
					WHERE pid=".$pid."";
			*/
			$sql = "UPDATE 	regpatient SET file_masuk='t',file_masuk_date=now()
							,modify_id=".$_SESSION['userdata']->pid."
							,modify_time=now()
					WHERE regpid=".$regpid."";
		}
		
		$ok  = $base->dbQuery($sql);
		
		if(!$ok)
			$base->db->rollBackTrans();
		else
		{
			//$base->db->rollBackTrans();
			$base->db->commitTrans();
		}
			
		$base->kcfg['soft_error'] = true;
		
		die("<script language='javascript'>window.location.replace('?mod=expedisi&cmd=view_patient_list&".MYSID."');</script>");
		
	}/*}}}*/

	function sub_auto_discharge($base)/*{{{*/
	{
		$sql = "SELECT 	* 
				FROM 	regpatient 
				WHERE 	is_inpatient='f' 
						AND is_discharged='f'
						AND file_masuk='t'
				";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			echo "Pasien Sudah Keluar Semua";
		}
		while(!$rs->EOF)
		{
			echo $rs->fields['regpid']."<br>";
			$rs->movenext();
		}
		// DISCHARGE action. kecuali fisioterapi
		$sql = "UPDATE	regpatient 
				SET		is_discharged='t',discharge_date=now()
						,discharge_by=1
						,modify_id=1
						,modify_time=now()
				WHERE 	is_inpatient='f' 
						AND is_discharged='f'
						AND file_masuk='t'
						AND current_dept_nr<>23
				";
		$rs  = $base->dbQuery($sql);
	}/*}}}*/
	
	
	/*
	 * Start akim 2010 aug 8 09:23:123456 
	 * fungsi untuk mengirim status secara total
	 * 
	*/
	function sub_update_file_status_all($base) /*{{{*/
		{
	 	//$data=$this->P;
		$data=$this->Q;
		$is_kirim=$this->get_var('is_kirim');
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));		
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		//print_r ($data);
		foreach($data['regpid'] as $k => $v)
			{
				$fs_p = $data['fs'][$k];
				$fs_r = $data['fsr'][$k];
				$pid = $data['pid'][$k];
				$regpid = $v;
				$is_inp = $data['is_inp'][$k];
				$jml=$this->_total_regpasien($base,$pid);
				if ($jml >1)
				{
					$nama_pasien=$base->dbGetOne('select name_real from person where pid='.$pid);
					die("<script language='javascript'>
						alert('Pasien dengan Nama : ".$nama_pasien." registrasi lebih dari satu poliklinik ');
						window.location.replace('?mod=expedisi&cmd=view_patient_list&tgl1=$tgl1&tgl2=$tgl2&".MYSID."');
						</script>");
				}
				
				if(($fs_p == 0) && ($fs_r == '')) 
				{
				  $sql[] = "update person set file_status=1 where pid=".$pid;
				  $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
				} 
				elseif(($fs_p == 1) && ($fs_r == '')) 
				{
				  $sql[] = "update person set file_status=1 where pid=".$pid;
				  $sql[] = "update regpatient set file_status=0, file_status_date=now() where regpid=".$regpid;
				}
				elseif(($fs_p == 1) && ($fs_r == 2)) 
				{
			  		/*die("<script language='javascript'>
					window.location.replace('?mod=expedisi&cmd=file_masuk&is_inp={$is_inp}&pid={$pid}&regpid={$regpid}');
				 		 </script>");*/
					  if ($is_kirim==0)
					  {
							  if($is_inp=='t')
								 {$sql[] = "UPDATE regpatient SET file_masuk='t',file_masuk_date=now() WHERE regpid=".$regpid."";}
							  else
								 {$sql[] = "UPDATE 	regpatient SET file_masuk='t',file_masuk_date=now()
									,modify_id=".$_SESSION['userdata']->pid."
									,modify_time=now()
							WHERE regpid=".$regpid."";
								}
					  }
				}
			}
			
			//print_r ($sql);
			//die();
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
			foreach($sql as $k => $v) {
			  $ok  = $base->dbQuery($v);
			  if(!$ok)
				  $base->db->rollBackTrans();
			  else
				  $base->db->commitTrans();
			}
		
			$base->kcfg['soft_error'] = true;
		
			die("<script language='javascript'>window.location.replace('?mod=expedisi&cmd=view_patient_list&tgl1=$tgl1&tgl2=$tgl2&".MYSID."');</script>");
		} /*}}}*/
	
	
	 function _total_regpasien($base,$pid) /*{{{*/
		{
        //$pid = $this->get_var('pid');
        //cek total
        $sql = "SELECT 	count(a.pid)     
                FROM 	regpatient a, person b
                WHERE	a.pid=b.pid
                AND file_masuk='f'
                AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now()))) 
                AND a.pid = $pid";
        $jml = $base->dbGetOne($sql);
        if($jml > 1)
		{
            $regpid = $this->get_var('regpid');
            $sql2   =  "SELECT 	a.regpid      
                        FROM 	regpatient a, person b
                        WHERE	a.pid=b.pid
                        AND file_masuk='f'
                        AND a.pid > 0 AND (b.file_status = 1 or (a.file_status is null AND date(a.reg_date)= date(now())))  
                        AND a.pid = $pid
                        ORDER BY a.regpid ASC";
            $regpidawal = $base->dbGetOne($sql2);
            if($regpidawal==$regpid)
			{
                $jml = "2";
            }
			else
			{
                $jml = "3";
            }
        }
        return $sql;
    } /*}}}*/
	
	/* END AKIM */
	
	
	// :p begin erik peminjaman
	function sub_view_peminjaman($base)/*{{{*/
    {		
		$dt = new dateparse;
		$tpl = $base->_get_tpl('expedisi_peminjaman.html');
		$tpl->defineDynamicBlock('row');
		
		$vpid = $this->get_var('vpid');
		$vnama = $this->get_var('vnama');
		$vrm_lama = $this->get_var('vrm_lama');
		$pilih = $this->get_var('pilih', 'sedang');
		
		$row = $this->get_var('row');
			
		$tpl->assign(array(
		'EKSPEDISI_PEMINJAMAN'	=> $base->getlang('Peminjaman Rekam Medis'),
		'Rekam Medis'	=> $base->getlang('Rekam Medis'),
		'RM_LAMA'	=> $base->getlang('RM LAMA'),
		'Nama'	=> $base->getlang('Nama'),
		'VPID' => $vpid,
		'VNAMA' => $vnama,
		'VRM_LAMA'	=>	($this->get_var('vrm_lama')==true)? 'checked="checked"': '' ,
		'Sedang Dipinjam' => $base->getlang('Sedang Dipinjam'),
		'Semua' => $base->getlang('Semua'),
		'CHKSEDANG' => ($pilih == 'sedang') ? 'checked="checked"' : '',
		'CHKSEMUA' => ($pilih == 'semua') ? 'checked="checked"' : '',
		'No' => $base->getlang('No'),
		'No. RM' => $base->getlang('No. RM'),
		'Nama Pasien' => $base->getlang('Nama Pasien'),
		'Tgl. Masuk' => $base->getlang('Tgl. Pinjam'),
		'Petugas RM' => $base->getlang('Petugas RM'),
		'Peminjaman' => $base->getlang('Peminjaman'),
		'Unit' => $base->getlang('Unit'),
		'Dokter' => $base->getlang('Dokter'),
		'Perawat' => $base->getlang('Perawat'),
		'Fungsi' => $base->getlang('Fungsi'),
		'Cari'	=> $base->getlang('Cari'),
		'Keterangan'=> $base->getlang('Keterangan'),
		));
		$sql_rm = '';
		if($vpid)  $sql_rm .= " and a.pid = ".$vpid;
		if($vnama) $sql_rm .= " and lower(a.name_real) like '%".strtolower($vnama)."%' ";
		
		if($pilih == 'sedang')
		{     //update icep 230413
			$sql= "SELECT b.pinjam_id, a.pid, a.name_real, b.tgl_pinjam, c.name_real as petugas, CASE WHEN COALESCE(b.did,0) = 0 THEN b.other ELSE d.name_short END as dept, e.name_real as dokter, f.name_real as nurse, b.keterangan,
						  (select count(s.pid)
							FROM regpatient r, person s
							WHERE r.pid=s.pid and r.file_masuk is not true
								  AND r.pid > 0 
								  AND (s.file_status = 1 or (r.file_status is null AND date(r.reg_date)= date(now())))
								  AND s.file_status = 1
								  AND r.file_status = 0
								  AND s.pid=a.pid) as stat_keluar 
                            ,b.other as peminjam_other  --icep
					 FROM person a 
										LEFT JOIN pinjam_status b ON a.pid = b.pid 
											  LEFT JOIN person c ON b.petugas_pinjam = c.pid
													LEFT JOIN department d ON b.did = d.did
															LEFT JOIN person e ON b.pid_dok = e.pid
																	LEFT JOIN person f ON b.pid_nurse = f.pid
					 WHERE b.tgl_pinjam is not null and 
							b.tgl_kembali is null 
							".$sql_rm." 
					 ORDER BY a.name_real ";
		}
		else
		{
			$sql = "SELECT b.pinjam_id, a.pid, a.name_real, b.tgl_pinjam, c.name_real as petugas, CASE WHEN COALESCE(b.did,0) = 0 THEN b.other ELSE d.name_short END as dept, e.name_real as dokter, f.name_real as nurse, b.keterangan,
							(select count(s.pid)
							FROM regpatient r, person s
							WHERE r.pid=s.pid and r.file_masuk is not true
								  AND r.pid > 0 
								  AND (s.file_status = 1 or (r.file_status is null AND date(r.reg_date)= date(now())))
								  AND s.file_status = 1
								  AND r.file_status = 0
								  AND s.pid=a.pid) as stat_keluar 
					 FROM person a 
									LEFT JOIN pinjam_status b ON a.pid = b.pid and b.tgl_kembali is null
										  LEFT JOIN person c ON b.petugas_pinjam = c.pid
												LEFT JOIN department d ON b.did = d.did
														LEFT JOIN person e ON b.pid_dok = e.pid
																LEFT JOIN person f ON b.pid_nurse = f.pid
					WHERE a.pid > 0 ".$sql_rm."
					order by a.name_real ";
		}
		#echo "<pre>".$sql."</pre>";		
		foreach($this->P as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}
		$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').'&vpid='.$vpid.'&vnama='.$vnama.'&pilih='.$pilih.$add_link;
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
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="9" align="center">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
		}
		
		while(!$rs->EOF)	
		{
			$no++;
			
			$fungsi = "";
			if($rs->fields['tgl_pinjam'] == '') //jika sedang di pinjam
			{
				$fungsi = '<img src="images/icon/discharge.gif" style="cursor:pointer;" onclick="NewWindow(\'?mod=pinjam_status&cmd=add_peminjaman&act=pinjam&pid='.$rs->fields['pid'].'&nama='.$rs->fields['name_real'].'\',\'Pinjam Status\',\'1500\',\'400\',\'yes\');" />';
				//$print_peminjaman="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=expedisi&print_peminjaman".MYSID."', 'print_peminjaman', 600, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" border=\"0\" title=\"Print peminjam\" alt=\"Print peminjam\"></a>";
				
			}
			else
			{
				$fungsi = '<img src="images/icon/post_discussion.gif" style="cursor:pointer;" onclick="NewWindow(\'?mod=pinjam_status&cmd=add_peminjaman&act=terima&pid='.$rs->fields['pid'].'&nama='.$rs->fields['name_real'].'\',\'Pinjam Status\',\'1500\',\'400\',\'yes\');" />';
				$print_peminjaman="<a href=\"javascript:void(0);\" onclick=\"NewWindow('print.php?mod=print_peminjaman&cmd=print_peminjaman&pinjam_id=".$rs->fields['pinjam_id']."&".MYSID."', 'print_peminjaman', 1500, 600, 'yes');\"><img src=\"images/icon/print[1].gif\" border=\"0\" title=\"Print peminjam\" alt=\"Print peminjaman\"></a>";

			}
			$ket = $rs->fields['keterangan'];
			if($rs->fields['stat_keluar'] > 0) //jika sedang keluar poly
			{
				$fungsi = '';
				$ket 	= 'Data rekam medis sedang diluar (';
				$sqlnya = 'select r.current_dept_nr 
							FROM regpatient r, person s
							WHERE r.pid=s.pid and r.file_masuk is not true
								  AND r.pid > 0 
								  AND (s.file_status = 1 or (r.file_status is null AND date(r.reg_date)= date(now())))
								  AND s.file_status = 1
								  AND r.file_status = 0
								  AND s.pid='.$rs->fields['pid'];
				$rsnya = $base->dbquery($sqlnya);
				while(!$rsnya->EOF)
    			{
					$ket .= $this->_get_dept_name($base,$rsnya->fields['current_dept_nr']);
					$rsnya->movenext();
					if(!$rsnya->EOF){ $ket .= ','; }
				}
				$ket   .= ')';
			}
			
			$tpl->assignDynamic('row',array(
			'VNO' => ($row * 50) + $no,
			'VRM' => $this->get_medical_record_id($rs->fields['pid']),
			'VNAMAPASIEN' => $rs->fields['name_real'],
			'VTGL' => $dt->dbtstamp2stringlong($rs->fields['tgl_pinjam']),
			'VPETUGAS' => $rs->fields['petugas'],
			'VUNIT' => $rs->fields['dept'],
			'VDOKTER' => $rs->fields['dokter'],
			'VPERAWAT' => $rs->fields['nurse'],
			//'VKET' => $ket,
            'VKET' => ($rs->fields['peminjam_other']=='')? $ket : $ket ." [".$rs->fields['peminjam_other']."]",
			'VFUNGSI' => $fungsi."&nbsp;&nbsp;&nbsp;&nbsp;".$print_peminjaman,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	//pinjam expedisi
    // modif icep 230413
	function sub_add_peminjaman($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('expedisi_peminjaman_act.html');
		$act = $this->get_var('act');
		$pid = $this->get_var('pid');
		$nama = $this->get_var('nama');
		$expedisi = $base->dbgetone("Select file_status from person where pid = ".$pid);
        
        $type_peminjam = $this->get_var('type');
                
		if($act=='pinjam')	//pinjam status --------------------------
		{				
			$title = $base->getlang('Pinjam Rekam Medis');
			$rs  = $base->dbQuery("select name_short,did 
									 from department 
									 where is_inactive is false and 
												 is_del is not true and
												 dept_type = '0'
									 order by name_short");
			$cmbunit =  $rs->getMenu2('did',$did,true,false,0);
			$rs  = $base->dbQuery("select nama,pid from list_dokter where is_dead is not true and is_discharged is not true order by nama");
			$cmbdokter =  $rs->getMenu2('pid_doc',$empid,true,false,0);		
			$rs  = $base->dbQuery("select nama,pid from list_perawat where is_dead is not true and is_discharged is not true order by nama");
			$cmbperawat =  $rs->getMenu2('pid_nurse',$empid,true,false,0);	
            //icep
            if($type_peminjam=='type2'){
                $disp3 = 'none';
                $disp4 = '';
                $chk1  = '';
                $chk2  = 'checked';
            }else{
                $disp3 = '';
                $disp4 = 'none';
                $chk1  = 'checked';
                $chk2  = '';
            }	
            $disp1  = '';
            $disp2 = 'none';
		}
		else //terima status ---------------------------
		{
			$title = $base->getlang('Terima Rekam Medis');
			$sql = "SELECT b.name_real as nama_dokter, c.name_real as nama_perawat, d.name_short as dept, a.other, a.type_peminjam
						  FROM pinjam_status a 
												LEFT JOIN person b ON a.pid_dok = b.pid 
														LEFT JOIN person c ON a.pid_nurse = c.pid
																LEFT JOIN department d ON a.did = d.did
							WHERE a.pid = ".$pid." and a.tgl_kembali is null ";
			$rs= $base->db->Execute($sql);
			$cmbunit = $rs->fields['dept'];
			$cmbdokter = $rs->fields['nama_dokter'];
			$cmbperawat = $rs->fields['nama_perawat'];
            $other = $rs->fields['other'];
            
            //icep
            $disp1  = 'none';
            $disp2 = '';
            $disp4 = 'none';
		}
		//echo $rs->fields['type_peminjam'];
		$tpl->assign(array(
		'PEMINJAMAN_STATUS'	=> $title,
		'ACT' 		=> $act,
		'RM' 		=> $base->getlang('Rekam Medis'),
		'NAMA' 		=> $base->getlang('Nama Pasien'),
		'UNIT'		=> $base->getlang('Unit'),
		'DOKTER'	=> $base->getlang('Dokter'),
		'PERAWAT'	=> $base->getlang('Perawat'),
		'VRM' 		=> $this->get_medical_record_id($pid),
		'VPID' 		=> $pid,
		'VNAMA' 	=> $nama,
		'VUNIT' 	=> $cmbunit,
		'VDOKTER' 	=> $cmbdokter,
		'VPERAWAT' 	=> $cmbperawat,
		'Simpan'	=> $base->getlang('Simpan'),
		'KETERANGAN' => $base->getlang('Keterangan'),
        //icep 230413
        'Rumah Sakit'=>$base->getLang('Rumah Sakit'),
        'Other'=>$base->getLang('Lainnya'),
        'OTHER'     => $base->getLang('Unit lainnya'),
        'TYPE'     => $base->getLang('Jenis Peminjam'),
        'VOTHER'    => $other,
        'DISP1'     => $disp1,
        'DISP2'     => $disp2,
        'DISP3'     => $disp3,
        'DISP4'     => $disp4,
        'DISP5'     => ($rs->fields['type_peminjam']=='f' || $rs->fields['type_peminjam']=='')? 'none':'',
        'CHK1'      => $chk1,
        'CHK2'      => $chk2,
        'VTYPEPINJ' => ($rs->fields['type_peminjam']=='t')? $base->getLang('Rumah Sakit') : $base->getLang('Lainnya'),
		));
		$this->tpl = $tpl;
	}/*}}}*/	
	
	function sub_act_peminjaman($base)/*{{{*/
	{		
		$act = $this->get_var('act');
		$pid = $this->get_var('pid');
		$did = $this->get_var('did','null');
		$pid_doc = $this->get_var('pid_doc','null');
		$pid_nurse = $this->get_var('pid_nurse','null');
		$keterangan = $this->get_var('keterangan');
        // icep 230413
        $other = $this->get_var('other'); 
		$type_peminjam = $this->get_var('type_peminjam','f');
		//$base->db->debug = true;
		
		if($act=='pinjam')
		{     // update icep 230413
			$sqli = "INSERT INTO pinjam_status(pid,did,pid_dok,pid_nurse,petugas_pinjam,create_id,modify_id,keterangan,other,type_peminjam) 
			         VALUES(".$pid.",".$did.",".$pid_doc.",".$pid_nurse.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$keterangan."','".$other."','".$type_peminjam."') ";
		}
		else
		{
			$sqli = "UPDATE pinjam_status
							 SET petugas_kembali = ".$_SESSION['userdata']->pid.",
							 		 tgl_kembali = now(),
									 modify_id = ".$_SESSION['userdata']->pid.",
							 		 modify_time = now()
							 WHERE pid = ".$pid." and petugas_kembali is null";
		}
		$ok  = $base->dbQuery($sqli);
		if($ok)
			die('<script language="javascript">alert(\'Data berhasil disimpan.\');window.close();window.opener.location.reload();</script>');
		else
			die('<script language="javascript">alert(\'Data gagal disimpan.\');window.close();</script>');
	}

	function sub_print_peminjaman($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('print_kartu_peminjaman.html');
		$pid=$this->get_var('pid');
		$pinjam_id = $this->get_var('pinjam_id');
		$dp = new dateparse;

		$sql="SELECT b.name_real,b.addr_str1,a.* from pinjam_status a LEFT JOIN person b on a.pid = b.pid where a.pinjam_id = ".$pinjam_id;
		$rs=$base->db->Execute($sql);

		$tpl->assign(array(
			'TITLE'=> $base->getLang('Peminjaman Status RM'),
			'TANGGAL'=>$base->getLang('Tanggal'),
			'NORM'=>$base->getLang('NO Rekam Medis'),
			'NAMA'=>$base->getLang('Nama Pasien'),
			'ADDR'=>$base->getLang('Alamat Pasien'),
			'PEMINJAM'=>$base->getLang('Peminjam'),
			'TGLKEMBALI'=>$base->getLang('Tanggal Kembali'),
			'VNORM'	=> $this->get_medical_record_id($rs->fields['pid']),
			'VNAMA' => $rs->fields['name_real'],
			'VADDR'	=> ($rs->fields['addr_str1']!='')? $rs->fields['addr_str1'] : $base->getLang('no address') ,
			'VPEMINJAM'	=> ($rs->fields['other']!='')? $rs->fields['other']: $base->getLang('Dalam RS'),
			'VTGL'	=> $dp->dbtstamp2string($rs->fields['tgl_pinjam']),
			'VTGLKEMBALI'=> $dp->dbtstamp2string($rs->fields['tgl_kembali']),
			));

		

		$this->tpl = $tpl;
	}/*}}}*/	

	function sub_update_journey($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$norm = $this->get_var('norm');
		$from = $this->get_var('from');
		// $doc_id = $this->get_var('doc_id', array());
		// $doc_id_str = implode($doc_id, ',');
		$user_id = $this->S['userdata']->pid;
		$pid = $this->reset_medical_record($norm);
		$regpid = $this->get_var('regpid');
		$base->db->BeginTrans();

    $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$mst_taskid_rm = $base->dbQuery("SELECT taskid, flag, title FROM mst_rekam_medis_journey");
    $mst_taskid_rm = $mst_taskid_rm->GetAssoc();
    $mst_taskid_poli = $base->dbQuery("SELECT taskid, flag, title FROM mst_rekam_medis_journey WHERE flag = 'poli'");
    $mst_taskid_poli = $mst_taskid_poli->GetAssoc();

		$mst_taskid = ($from == 'rm') ? $mst_taskid_rm : $mst_taskid_poli;

		if (!empty($regpid)) $addSQL = " AND a.regpid = {$regpid}";

    $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$sql = "SELECT x.* FROM (
			SELECT 'f' AS is_cancel, a.regpid, a.pid, a.doctor_id, a.no_reg, b.name_formal, get_name(a.doctor_id) AS nama_dokter, a.reg_date
			FROM regpatient a, department b
			WHERE a.current_dept_nr = b.did AND a.pid = {$pid}
				AND a.current_dept_nr NOT IN (57)
				AND (CASE WHEN a.is_discharged IS TRUE THEN AGE(now(), a.discharge_date) <= INTERVAL '48 hours' ELSE TRUE END)
				{$addSQL}
			UNION ALL
			SELECT 't' AS is_cancel, a.regpid, a.pid, a.doctor_id, a.no_reg, b.name_formal, get_name(a.doctor_id) AS nama_dokter, a.reg_date
			FROM regcancel a, department b
			WHERE a.did = b.did AND a.pid = {$pid}
				AND a.did NOT IN (57)
				AND AGE(now(), a.cancel_date) <= INTERVAL '168 hours'
				{$addSQL}
		) x
		ORDER BY x.reg_date";
		$rs = $base->dbQuery($sql);
    $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		if ($rs->RecordCount() > 1 && empty($regpid)) {
			header('content-type: application/json');
			echo json_encode(array(
				'success' => false,
				'data' => array(
					'type' => 'pick_reg',
					'reg' => $rs->GetArray()),
				'message' => 'Pilih Registrasi',
			));
			die();
		}

		$regpid = $rs->fields['regpid'];

		$last_taskid = $base->dbGetOne("SELECT MAX(taskid) FROM rekam_medis_journey WHERE pid = {$pid} AND regpid = {$regpid}");
		$last_taskid = intval($last_taskid);
		$taskid = $last_taskid + 1;
		if (
			($last_taskid != 0 || ($last_taskid == 0 && $from != 'rm'))
			&& !$mst_taskid[$taskid]
			&& (!$mst_taskid[$last_taskid] || empty($taskid))
		) { // invalid taskid
			$success = false;
			if (!$mst_taskid[$last_taskid]) {
				$message = 'Data gagal di update karena dokumen sedang digunakan di departemen lain';
			} else {
				$message = 'something wrong while updating the data!';
			}
		} else { // data aman
			if (!$mst_taskid[$taskid]) $taskid = $last_taskid;
			$record = array(
				'regpid' => $regpid,
				'pid' => $pid,
				'task_timestamp' => 'now()',
				'task_user_id' => $user_id,
				'taskid' => $taskid,
				'flag' => $from,
			);

			$rs_rm = $base->dbQuery("SELECT * FROM rekam_medis_journey WHERE pid = {$pid} AND regpid = {$regpid} AND taskid = $taskid");

			if ($rs_rm->EOF) {
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';
				$sql = $base->db->GetInsertSQL($rs_rm, $record);
			} else {
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';
				$sql = $base->db->GetUpdateSQL($rs_rm, $record);
			}

			$ok = $base->dbQuery($sql);
			$success = (boolean) $ok;
			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$rs = $base->dbQuery("SELECT *, get_name(task_user_id) AS task_user_name,
					to_char(task_timestamp, 'YYYY-MM-DD HH:MI:SS') AS task_timestamp
				FROM rekam_medis_journey WHERE pid = {$pid} AND regpid = {$regpid} AND taskid = $taskid LIMIT 1");
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
			$data = $rs->fields;
			$message = 'OK';
		}

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			var_dump($norm);
			myprint_r($record);
			myprint_r(array(
				'success' => $success,
				'data' => $data,
				'message' => $message,
			));
			die('DEBUG');
		} else if (!$ok) {
			$base->db->rollBackTrans();
			$success = false;
		}

		$base->db->commitTrans();

		header('content-type: application/json');
		echo json_encode(array(
			'success' => $success,
			'data' => $data,
			'message' => $message,
		));
		die();
	} /*}}}*/

}
?>
