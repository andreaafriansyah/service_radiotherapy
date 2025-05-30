<?php
/**
  * @author Jaya <jaya_studiocs@yahoo.com>
  * Edited By Jaya
  * last: Wed Jan 21 11:01:44 WIB 2004
*/
loadClass('dateparse');
class ambulance extends Patient
{
  var $modname = 'Ambulance';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	/*--------------Ambulance dan Jenazah detail Inap------*/
	function sub_ambulance_detail_inap($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ambulance_inap.html');
		$dp = new dateparse;
		$regpid = $this->get_var('regpid');

		$sql = "select a.pid,b.regpid,a.name_real,a.name_family
				,a.date_birth,a.sex,a.addr_str,a.addr_city,a.addr_zip 
			from person a, regpatient b
			where a.pid=b.pid and b.regpid=$regpid";
		$rs = $base->dbQuery($sql);

		$sq1 = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=29"; // 29=ambulan;
	        $rs1 = $base->dbQuery($sq1);
		$tujuan = $rs1->GetMenu2('ptiid1',$defstr=$this->get_var('ptiid2'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');

		$sq2 = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid=b.ptsid AND b.did=56"; // 56=pemulasaraan jenazah;
                $rs2 = $base->dbQuery($sq2);
                $tujuan2 = $rs2->GetMenu2('ptiid2',$defstr=$this->get_var('ptiid2'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
			
		$tpl->assign(array(
			'PID'		=>	$rs->fields['pid'],
			'REGPID'	=>	$regpid,
			'NOTYET'	=>	$this->get_admit_id($rs->fields['regpid']),
			'NOREKMED'	=>	$this->get_medical_record_id($rs->fields['pid']),
			'VNAMA_PASIEN'	=>	ucwords($rs->fields['name_real']),
			'VNAMA_KELUARGA'=>	$rs->fields['name_family'],
			'VBIRTH'	=>	$dp->dbtstamp2string($rs->fields['date_birth']),
			'VJK'		=>	$this->get_sex($rs->fields['sex']),
			'VALAMAT_RUMAH'	=>	ucwords($rs->fields['addr_str'].' '.$rs->fields['addr_city'].'  '.$rs->fields['addr_zip']),
			'PTIID1'	=>	$tujuan,
			'PTIID2'	=>	$tujuan2,
			'REGISTRASI'	=>	$base->getLang('Registrasi Ambulance dan Pemulasaraan Jenazah'),
			'No Registrasi'	=> $base->getLang('No Registrasi'),
			'No Rekam Medis'=> $base->getLang('No. Rekam Medis'),
			'Nama pasien'	=> $base->getLang('Nama pasien'),
			'Nama Keluarga'	=> $base->getLang('Nama Keluarga'),
			'Tanggal Lahir'	=> $base->getLang('Tanggal Lahir'),
			'Jenis kelamin'=> $base->getLang('Jenis kelamin'),
			'Alamat rumah'	=> $base->getLang('Alamat rumah'),
			'Pilih'			=> $base->getLang('Pilih'),
			'Pemulasaraan_Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Ambulans'		=> $base->getLang('Ambulans'),
			'Daerah Tujuan'	=> $base->getLang('Daerah Tujuan'),
			'Daerah Terdekat'=> $base->getLang('Komponen'),
			'Kelebihan Jarak'=> $base->getLang('Kelebihan Jarak'),
			'Kelebihan Waktu'=> $base->getLang('Kelebihan Waktu'),
			'Menit'			=> $base->getLang('Jam'),	
			'Antar Jemput'	=> $base->getLang('Antar Jemput'),
			'Ya'			=> $base->getLang('Ya'),
			'Tidak'			=> $base->getLang('Tidak'),
			'Pemulasaraan Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Tindakan pemulasaraan'=> $base->getLang('Tindakan pemulasaraan'),
			'Jumlah Paramedis' => $base->getLang('Jumlah Paramedis'),
			'Paramedis'	=> $base->getLang('Paramedis'),
			'Tutup'			=>  $base->getLang('Tutup'),
			'Simpan'		=>  $base->getLang('Simpan'),
			));
			
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_ambulance_detail_inap($base)/*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tipe = $this->get_var('tipe',1); // untuk saat ini cuma ambulan only. (Brawijaya)
		$sql = "SELECT fgid,hcid FROM vregpatient WHERE regpid=".$regpid;
		$rsi = $base->dbQuery($sql);
		$fgid = $rs->fields['fgid'];
		$hcid = $rs->fields['hcid'];
		$is_paramedis = $this->get_var('is_paramedis');
		
		$fgid = ($fgid=='')?1:$fgid; // 1 = COMPANY GROUP STANDARD
		$hcid = ($hcid=='')?0:$hcid; // 0 = OUTPATIENT
		
		if($tipe == 1) // ambulance
		{
			$sql = "SELECT pttid FROM poly_tdk_tarif WHERE ptiid=".$this->P['ptiid1']." AND hcid=".$hcid." AND fgid=".$fgid."";
			$pttid = $base->dbGetOne($sql);
			#$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
			$jml_tdk = 1;
                        $sql = "INSERT INTO patient_tindakan(regpid,doctor_id,ptiid,jumlah,pttid,status,modify_id,create_id)VALUES(".$regpid.",1,".$this->P['ptiid1'].",".$jml_tdk.",".$pttid.",'2'," . $_SESSION['userdata']->pid .",".$_SESSION['userdata']->pid .")";
                        $ok = $base->dbQuery($sql);
			
			// KALO kelebihan jarak
            $jarak_lebih = $this->get_var('jrk_lbh');
			if($jarak_lebih > 0)
			{
				$km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulan_per_kilometer'");
				$amount = $jarak_lebih * $km_price;			
				$sql = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description,create_id)VALUES(".$regpid.",41,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jarak Tempuh - ".$this->get_var('tujuan_real')."',". $_SESSION['userdata']->pid . ")";
				$ok = $base->dbQuery($sql);
			}
			
			// Kalo Kelebihan waktu
			$waktu_lebih = $this->get_var('wkt_lbh');
			if($waktu_lebih > 0)
			{
				$wkt_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulan_per_waktu'");
				$amount = $wkt_price * $waktu_lebih;
				$sql = "INSERT INTO bill_patient_row(regpid, bphid, bill_id, amount, numcount, description,create_id) VALUES (".$regpid.", 41, -1, ".$amount.", ".$waktu_lebih.", 'Kelebihan Waktu Tunggu'," . $_SESSION['userdata']->pid .")";
				$ok = $base->dbQuery($sql);
			}
			
			// BEGIN HAEKAL 20 Nov '07 : Kalo Ada Paramedis
			if($is_paramedis!=NULL)
			{
				$jml_paramedis = $this->get_var('jml_paramedis');
				$shift = $this->get_var('shift');
				$per_paramedis = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulan_per_paramedis'");				
				$amount = $shift * $per_paramedis * $jml_paramedis;
				$sql = "INSERT INTO bill_patient_row(regpid, bphid, bill_id, amount, numcount, description,create_id) VALUES (".$regpid.", 41, -1, ".$amount.", 1, 'Paramedis Ambulan'," . $_SESSION['userdata']->pid . ")";
				$ok = $base->dbQuery($sql);
			}
			// END HAEKAL 20 Nov '07 : Kalo Ada Paramedis			
		} 
		elseif($tipe == 2) // pemulasaraan jenazah
		{
			$sql = "INSERT INTO patient_tindakan(regpid,doctor_id,ptiid,jumlah,modify_id,create_id)VALUES(".$regpid.",1,".$this->P['ptiid2'].",0,". $_SESSION['userdata']->pid .",".$_SESSION['userdata']->pid .")";
                        $ok = $base->dbQuery($sql);

			$sqp = "select tdkprice from poly_tdk_list where ptiid =".$this->P['ptiid2'];
			$amount = $base->dbGetOne($sqp);
                        $sql = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description,create_id)VALUES(".$regpid.",3,-1,".$amount.",1,'Pemulasaraan Jenazah'," . $_SESSION['userdata']->pid .")";
                        $ok = $base->dbQuery($sql);
		}
		elseif($tipe == 3) // kedua-duanya
		{
			// Ambulance
			$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
                        $sql = "INSERT INTO patient_tindakan(regpid,doctor_id,ptiid,jumlah,modify_id,create_id)VALUES(".$regpid.",1,".$this->P['ptiid1'].",".$jml_tdk.",".$_SESSION['userdata']->pid .",".$_SESSION['userdata']->pid.")";
                        $ok = $base->dbQuery($sql);

                        // KALO kelebihan jarak
                        $jarak_lebih = $this->get_var('jrk_lbh');
                        $km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulan_per_kilometer'");
                        $amount = $jarak_lebih * $km_price;

			/*
			$sqp = "select tdkprice from poly_tdk_list where ptiid =".$this->P['ptiid1'];
                        $vtdkprice = $base->dbGetOne($sqp);
                        $amount = $amount + $vtdkprice;
			*/
			
                        $sql = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description,create_id)VALUES(".$regpid.",17,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jarak Tempuh - ".$this->get_var('tujuan_real')."'," . $_SESSION['userdata']->pid .")";
                        $ok = $base->dbQuery($sql);

			// Pemulasaraan Jenazah
			$sql = "INSERT INTO patient_tindakan(regpid,doctor_id,ptiid,jumlah,create_id,modify_id)VALUES(".$regpid.",1,".$this->P['ptiid2'].",0,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
                        $ok = $base->dbQuery($sql);

                        $sqp = "select tdkprice from poly_tdk_list where ptiid =".$this->P['ptiid2'];
                        $amount = $base->dbGetOne($sqp);
                        $sql = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description,create_id)VALUES(".$regpid.",3,-1,".$amount.",1,'Pemulasaraan Jenazah'," . $_SESSION['userdata']->pid .")";
                        $ok = $base->dbQuery($sql);
		}
		else
		{
			die('<script language="javascript">alert(\''.$base->getLang('Pilih terlebih dahulu untuk ambulance atau pemulasaraan jenazah').' !!\');window.location.replace(\'?mod=ambulance_j_detail_inap&regpid='.$regpid.'&pid='.$pid.'&from=amb&'.MYSID.'\');</script>');
		}

		$base->kcfg['soft_error'] = true;
    		$base->db->beginTrans();

		if($ok) {
			$base->db->commitTrans();
		} else {
			$emsg = $base->db->errormsg();
  		        $base->db->rollBackTrans();
		}

		$base->kcfg['soft_error'] = false;
		#die();
		die("<script language='javascript'>window.location.replace('?mod=ambulance_j_order&".MYSID."');</script>");
		/*die('<script language="javascript">window.opener.location.reload();window.close();</script>');*/
	}/*}}}*/


	/**
     * Display ambulance patient administration.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_admit_ambulance(&$base)
    {
		$tpl =& $base->_get_tpl('patient_form_admit_ambulan.html');
		$tpl->defineDynamicBlock(array('row','approval'));
		
		$upid = $this->get_var('pid');		
		$regpid = $this->get_var('regpid',array());
		$numline = $this->get_var('numline');
		$addline = $this->get_var('addline');
		$add = $this->get_var('add');
		$doktor = $this->get_var('doktor');
				
		$jam_lbh = $this->get_var('jam_lbh',array());
		$jrk_lbh = $this->get_var('jrk_lbh',array());
		$ptsid = $this->get_var('ptsid',0);
		$is_sewa = $this->get_var('is_sewa', 'f');
		$did_ambulance = $this->get_var('did_ambulance', 29);
		
		//$doktor = $rskar->getMenu2('doktor', $doktor{A}, true, false,'class="textbox" id="doktor"');
			
		if($is_sewa=='t') {
				$c1 = 'selected';
				$c2 = '';
		} else {
				$c1 = '';
				$c2 = 'selected';
		}
			
		$tpl->assign('ERR_MSG','');
		if ($this->page_msg != '') {
				$tpl->assign('ERR_MSG', $this->page_msg);
		}
	
		// Admit menus.
		$tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');
	
		// Medis menus.
		if($upid==0)
			$tpl->assign('MED_MENU','');
		else
			$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
				
		$sql = "SELECT * FROM person WHERE pid='$upid'";
		$rs = $base->dbquery($sql);
		$dp = new DateParse();
		$this->_fill_static_patient_admit($base, $tpl);
		$this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);
				
		$sq1 = "SELECT a.subname,a.ptsid FROM poly_tdk_sub a WHERE a.did=29 order by a.ptsid"; // 29=ambulan;
		$rs1 = $base->dbQuery($sq1);
		$subtujuan = $rs1->GetMenu2('ptsid', $ptsid,$blank1stItem=true,$multiple=false,$size=0, 'class="textbox" onchange="window.location.replace(\'?mod=patient_admit_ambulance&ptsid=\'+frm.ptsid.value+\'&pid=0&nama_bebas=\'+frm.nama_bebas.value+\'&alamat_bebas=\'+frm.alamat_bebas.value+\'&lahir_bebas_dd=\'+frm.lahir_bebas_dd.value+\'&lahir_bebas_mm=\'+frm.lahir_bebas_mm.value+\'&lahir_bebas_yy=\'+frm.lahir_bebas_yy.value+\'&wkt_lbh=\'+frm.wkt_lbh.value+\'&jrk_lbh=\'+frm.jrk_lbh.value+\'&is_sewa=\'+frm.is_sewa.value+\'&'.MYSID.'\');"');
		
		$sq1 = "SELECT a.tdkname,a.ptiid 
				FROM poly_tdk_list a, poly_tdk_sub b, poly_tdk_list_sub c
				WHERE c.ptsid = ".$ptsid." AND 
						a.ptiid = c.ptiid AND 
						b.ptsid=c.ptsid AND 
						b.did=29 
				ORDER BY a.ptiid"; // 29=ambulan;
		$rs1 = $base->dbQuery($sq1);
		$tujuan = $rs1->GetMenu2('ptiid1',$defstr=$this->get_var('ptiid2'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
		
		$sql_dept = "SELECT a.name_formal, a.did
								 FROM department a
								 WHERE a.dept_code IN ('ambulance','MZNH')";
		$rs_dept = $base->dbQuery($sql_dept);
		$cb_dept = $rs_dept->getMenu2('did_ambulance', $did_ambulance, true, false,0,' id="did_ambulance" OnChange="get_tdk_ambulan_sel(this);"'); 
		
		$sql_amb = "SELECT a.tdkname,a.ptiid 
								FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b 
								WHERE a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND b.did=$did_ambulance"; // 29=ambulan;
		$rs_amb = $base->dbQuery($sql_amb);
		$tujuan_amb = $rs_amb->GetMenu2('ptiid',$defstr=$this->get_var('ptiid'),true,false,0, " id='ptiid'");
			
		$tpl->assign(array(
			'REGISTRASI'	=>	$base->getLang('Registrasi Ambulance'),
			'No Registrasi'	=> $base->getLang('No Registrasi'),
			'No Rekam Medis'=> $base->getLang('No. Rekam Medis'),
			'Nama pasien'	=> $base->getLang('Nama pasien'),
			'Nama Keluarga'	=> $base->getLang('Nama Keluarga'),
			'Tanggal Lahir'	=> $base->getLang('Tanggal Lahir'),
			'Jenis kelamin'=> $base->getLang('Jenis kelamin'),
			'Alamat rumah'	=> $base->getLang('Alamat rumah'),
			'Pilih'			=> $base->getLang('Pilih'),
			'Pemulasaraan_Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Ambulans'		=> $base->getLang('Ambulans'),
			'Daerah_Tujuan'	=> $base->getLang('Daerah Tujuan'),
			'Daerah_Terdekat'=> $base->getLang('Komponen'),
			'Kelebihan_Jarak'=> $base->getLang('Kelebihan Jarak'),
			'Kelebihan_Waktu'=> $base->getLang('Kelebihan Waktu'),
			'PARAMEDIS'		=> $base->getLang('Paramedis'),
			'Menit'			=> $base->getLang('Jam'),	
			'Antar Jemput'	=> $base->getLang('Antar Jemput'),
			'Ya'			=> $base->getLang('Ya'),
			'Tidak'			=> $base->getLang('Tidak'),
			'Pemulasaraan Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Tindakan pemulasaraan'=> $base->getLang('Tindakan pemulasaraan'),
			'Jumlah Paramedis' => $base->getLang('Jumlah Paramedis'),
			'Antar_Jemput' => $base->getLang('Antar Jemput'),
			'Paramedis'	=> $base->getLang('Paramedis'),
			'Tutup'			=>  $base->getLang('Tutup'),
			'Simpan'		=>  $base->getLang('Simpan'),
			'VSUBTUJUAN'	=> $subtujuan,
			'PTIID1'		=>	$tujuan,
			
			'Mobil Sewaan'  =>      $base->getLang('Mobil Sewaan'),
			'c1'            =>      $c1,
			'c2'            =>      $c2,
			'CB_DEPT'				=> $cb_dept, //dept ambulance
			'VTUJUAN_AMB'				=> $tujuan_amb, //dept ambulance
			
			'SID'		=> MYSID,
		));
			
			
        
        $this->tpl =& $tpl;
	}
	
	function sub_get_select_tdk_amb($base){
		$did = $this->get_var('did');
		
		$sql_amb = "SELECT a.tdkname,a.ptiid 
								FROM poly_tdk_list a, poly_tdk_list_sub aa, poly_tdk_sub b 
								WHERE a.ptiid = aa.ptiid AND aa.ptsid=b.ptsid AND b.did=$did"; // 29=ambulan;
		$rs_amb = $base->dbQuery($sql_amb);
		
		$sel_tdk_amb = "<select id='ptiid' name='ptiid'>";		
		$sel_tdk_amb .= "<option></option>";
		while(!$rs_amb->EOF){
			$sel_tdk_amb .= "<option value='{$rs_amb->fields['ptiid']}'>{$rs_amb->fields['tdkname']}</option>";
			
			$rs_amb->moveNext();
		}
		$sel_tdk_amb .= "</select>";
		
		die($sel_tdk_amb);
	}

    /* }}} */
	//fungsi lama dan belum beres
	function sub_admit_ambulance_lama(&$base)
    {
			$tpl =& $base->_get_tpl('patient_form_admit_ambulan.html');
			$tpl->defineDynamicBlock(array('row','approval'));
			
			$upid = $this->get_var('pid');		
			$regpid = $this->get_var('regpid',array());
			$numline = $this->get_var('numline');
			$addline = $this->get_var('addline');
			$add = $this->get_var('add');
			$doktor = $this->get_var('doktor');
			echo "$doktor";
			
			
			$jam_lbh = $this->get_var('jam_lbh',array());
			$jrk_lbh = $this->get_var('jrk_lbh',array());
			$ptsid = $this->get_var('ptsid',0);
			$is_sewa = $this->get_var('is_sewa', 'f');
			
			
			//$doktor = $rskar->getMenu2('doktor', $doktor{A}, true, false,'class="textbox" id="doktor"');
			if ($numline == 0) $numline = 0;
			if ($this->get_var('add') == 'f'){
				
				//	$base->db->debug = true;
					$pid = $this->get_var('pid');
					$is_perj = $this->get_var('is_perj');
					//$a = $this->get_var('jrk_lbh');
					
					
					//$tstamp = mktime(date('G'),date('i'),00,$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));
				//$reg_date = date('Y-m-d H:i:s',$tstamp);
					
					$reg_date = 'now()';
					
					$is_ambulan = $this->get_var('is_ambulan');
					#echo 'REGDATE'.$reg_date;
					$date_now = date('Y-m-d');
					$doc_id = $this->get_var('doctor_id');
					$dsid = @intval($this->get_var('ddsid'));
			
					//cek isi fields
					if($doc_id =='' && $is_ambulan!='t')
					{
						$this->page_msg = "".$base->getLang('Harap memilih Dokter')."";
						return $this->sub_admit_ugd($base);
					}
					
				/*{{{*/  //my comment is zero
					//$jam_jadwal = $base->dbgetOne("select end_hour from doctor_schedule where dsid='$dsid'");
					
					/*// cek tanggal dan jam
					if (date('Y-m-d',$tstamp) <= $date_now)
					{
							if(date('Y-m-d',$tstamp) == $date_now && date('H') > $jam_jadwal)
							{
								$this->page_msg = "<script language=javascript>alert('Tidak boleh memilih waktu sebelum sekarang !');</script>";
								return $this->sub_admit_ugd($base);
							}elseif(date('Y-m-d',$tstamp) < $date_now){
								$this->page_msg = "<script language=javascript>alert('Tidak boleh memilih waktu sebelum Hari sekarang !');</script>";
								return $this->sub_admit_ugd($base);	
							}
					}*/
				/*}}}*/
					$perj = (date('Y-m-d',$tstamp) == date('Y-m-d'))? 'f':'t';
					
				  $cek = $this->check_is_admitted($base,$pid);
				  if ($cek  != '')
				  {
					$this->tpl = $cek;
					return;
				  }
			
					$rujukan = $this->get_var('rujukan',3);
					if($rujukan == '1')//dr dari dalam
					{
						$ref_dr = "Dalam R.S.";
						$ref_name = "";
						$ref_addr = "";
						$rdid = NULL;
						$ref_int_dr = @intval($this->get_var('rujuk_id'));
					}
				elseif($rujukan == '2')  //dr dari luar
				{
						$ref_dr = "Dari Luar";
						$ref_name = $this->get_var('nama_luar');
						$ref_addr = $this->get_var('alm_luar');
						$rdid = $this->get_var('id_luar');
						$ref_int_dr = @intval($this->get_var('rujuk_id'));
					}
				elseif($rujukan == '3')	//keinginan sendiri
				{
						$ref_dr = "Keinginan Sendiri";
						$ref_name = "";
						$ref_addr = "";
						$rdid = NULL;
						$ref_int_dr = @intval($this->get_var('rujuk_id'));
					}
					//echo 'RUJUKAN'.$rujukan.'HUHUY'.$ref_int_dr;
			
					$ref_notes = $this->get_var('catatan');
					//$pay = $this->get_var('pay');
					$no_urut = $this->get_var('nomer_urut');
					$create_id = $_SESSION['userdata']->pid;
					$curr_dept = $this->get_var('ddid');
				
				//insert into regpatient
				$record_reg = array();
				$record_reg['pid'] = $pid;
				$record_reg['emg_type'] =$this->get_var('emg_type');
				$record_reg['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
				$record_reg['doctor_id'] = $doc_id;
				$record_reg['current_dept_nr'] = $curr_dept;
				$record_reg['reg_date'] = $reg_date;
				$record_reg['referrer_notes'] = $ref_notes;
				$record_reg['referrer_dr'] = $ref_dr;
				$record_reg['referrer_name'] = $ref_name;
				$record_reg['referrer_address'] = $ref_addr;
				$record_reg['rdid'] = $rdid;
				$record_reg['referrer_internal_dr'] = $ref_int_dr;
				$record_reg['modify_id'] = $create_id;
				$record_reg['create_id'] = $create_id;
				$record_reg['create_time'] = 'now()';
				$record_reg['modify_time'] = 'now()';
				$record_reg['ifirm_id'] = (!empty($this->P['ifirm_id']))?(int)$this->P['ifirm_id']:'null';
				$record_reg['firm_member'] = $this->get_var('firm_member');
				$record_reg['bagian'] = $this->get_var('bagian');
				$record_reg['subgroup'] = $this->get_var('subgroup');
				$record_reg['nopeg'] = $this->get_var('nopeg');
				$record_reg['nama_pegawai'] = $this->get_var('nama_pegawai');
				$record_reg['hub_pegawai'] = $this->get_var('hub_pegawai');
				//$record_reg['is_malam'] = $this->get_var('is_malam','f');
				$record_reg['reg_reason'] = $this->get_var('reg_reason');
				$record_reg['illnes_category'] = $this->get_var('illnes_category');
			
				
				$record_reg['nama_bebas'] 	= $this->get_var('nama_bebas');
				$record_reg['alamat_bebas'] = $this->get_var('alamat_bebas');
				$record_reg['sex_bebas'] 	= $this->get_var('sex_bebas');
				
				if($this->get_var('is_ambulan')=='t')
				{
					$record_reg['lahir_bebas'] 	= $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
					$record_reg['current_dept_nr'] = 29;
				}
				// by icep 15-3-12
				$record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
				$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
				$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
				//luki cari nourut
				$sql = "SELECT COUNT(regpid) FROM regpatient WHERE DATE(reg_date)=DATE('$reg_date')";
				$urutan = intval($base->dbGetOne($sql)) + 1;
				$record_reg['urutan'] = $urutan;
				$record_reg['status'] = $urutan;
				
					#print_r($record_reg);
					//my comment is zero/*{{{*/
				//insert into regpatient
					/*if ($ref_int_dr !='')
					{
						$sql = "INSERT INTO regpatient(pid,current_dept_nr,doctor_id,reg_date,referrer_dr,referrer_internal_dr,referrer_notes,is_perjanjian,modify_id,create_id,status, ifirm_id, firm_member, bagian, subgroup, nopeg, nama_pegawai, hub_pegawai) 
												VALUES('{$pid}','{$curr_dept}','{$doc_id}','{$reg_date}','{$ref_dr}','{$ref_int_dr}','{$ref_notes}','f','{$create_id}','{$create_id}','{$no_urut}','{$ifirm_id}','{$firm_member}','{$bagian}','{$subgroup}','{$nopeg}','{$nama_pegawai}','{$hub_pegawai}')";
						$rs = $base->dbquery($sql);
					}	
				elseif ($rdid=='')
				{
						$sql = "INSERT INTO regpatient(pid,current_dept_nr,doctor_id,reg_date,referrer_dr,is_perjanjian,referrer_notes,modify_id,create_id,status, ifirm_id, firm_member, bagian, subgroup, nopeg, nama_pegawai, hub_pegawai) VALUES('{$pid}','{$curr_dept}','{$doc_id}','{$reg_date}','{$ref_dr}','{$perj}','{$ref_notes}','{$create_id}','{$create_id}','{$no_urut}','{$ifirm_id}','{$firm_member}','{$bagian}','{$subgroup}','{$nopeg}','{$nama_pegawai}','{$hub_pegawai}')";
						$rs = $base->dbquery($sql);
					}
				else
				{
						$sql = "INSERT INTO regpatient(rdid,pid,current_dept_nr,doctor_id,reg_date,referrer_dr,is_perjanjian,referrer_notes,modify_id,create_id,status, ifirm_id, firm_member, bagian, subgroup, nopeg, nama_pegawai, hub_pegawai) VALUES('$rdid','{$pid}','{$curr_dept}','{$doc_id}','{$reg_date}','{$ref_dr}','{$perj}','{$ref_notes}','{$create_id}','{$create_id}','{$no_urut}','{$ifirm_id}','{$firm_member}','{$bagian}','{$subgroup}','{$nopeg}','{$nama_pegawai}','{$hub_pegawai}')";
						$rs = $base->dbquery($sql);
				}*/
				/*}}}*/
				
				$sql = "select * from regpatient where 1=2";
				$rs = $base->dbquery($sql);
				$sql_reg = $base->db->getInsertSql($rs,$record_reg);
				//die($sql_reg);
				
				$base->kcfg['soft_error'] = true;
				
				$base->db->beginTrans();
				$add_reg = $base->dbquery($sql_reg);
										
					$regpid = $base->dbgetOne("SELECT CURRVAL('regpatient_regpid_seq')");
				
				 if($add_reg)
				 {
						if($is_ambulan=='t')
						{
							$pttid = $base->dbgetone("SELECT pttid FROM poly_tdk_tarif WHERE hcid = 0 AND ptiid=".$this->P['ptiid']." AND fgid = 1");
							$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
								$sql = "INSERT INTO patient_tindakan(regpid,doctor_id,pttid,ptiid,jumlah,modify_id,create_id)VALUES(".$regpid.",1,$pttid,".$this->P['ptiid'].",".$jml_tdk.",$create_id,$create_id)";
							$ok = $base->dbQuery($sql);
							
							// KALO kelebihan jarak
							$jarak_lebih = $this->get_var('jrk_lbh');
							$km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_kilometer'");
							$amount = $jarak_lebih * $km_price;
							$sql = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description)
									VALUES(".$regpid.",17,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jarak Tempuh')";
							$ok = $base->dbQuery($sql);
							$jam_lebih = $this->get_var('jam_lbh');
							if ($jam >0 ){
								$jam_price = $base->dbGetOne("SELECT data FROM config_rs WHERE confname = 'ambulance_per_waktu'");
								$amountt = $jam_lebih * $jam_price;
								$sql_jam = "INSERT INTO bill_patient_row(regpid,bphid,bill_id,amount,numcount,description)
									VALUES(".$regpid.",17,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jam Tempuh')";
								$ok = $base->dbQuery($sql);
							}
						}						
				   $base->db->commitTrans();
				 } 
				 else  
				 {
				   $emsg = $base->db->errormsg();
				   $base->db->rollBackTrans();
				 }
				 
				 $base->kcfg['soft_error'] = false;
				 if ($regpid == '')
				 {
				   //lihat person pid baru
				   $sql = "select currval('regpatient_regpid_seq')";
				   $newpid = $base->dbGetOne($sql);
				   $this->Q['regpid'] = $newpid;
				 }           
				 else
				 {
				   $this->Q['regpid'] = $regpid;
				 }
					 
						$sql = "select count(pid) from regpatient where pid='".$pid."'";		
						$count_pid = $base->dbGetOne($sql);		
						
						if($count_pid > 1)
						{
							LoadClass('modules.person.patient.printpopup');
							$tpr = new PrintPopUp($base,'do_nothing');
							// $tpr->tmp_regpid = $this->Q['regpid'];
							// $tpr->sub_print_tracer($base);

							$_REQUEST['pid'] = $pid;
							$_REQUEST['regpid'] = $this->Q['regpid'];
							$_REQUEST['send_tracer'] = 't';
							$tpr->sub_print_tracer_v2($base);
						}
			 
					
					/*echo('
							<script src="images/adm.js"></script>
						<script language="JavaScript" src="images/popUp.js"></script>
			
							<script language="javascript">
										NewWindow(\'print.php?mod=show_tracer&regpid='.$regpid.'\',\'tracer\',\'200\',\'350\',\'no\');
								</script>');	
			*/
					/*
					die("<script language='javascript'>window.location.replace('?mod=patient_select&pid=$pid&cmd=view_detail&".MYSID."');</script>");
					*/
					/*
					if($this->get_var('pasien_tipe')=='perusahaan')
					{
						die("<script language='javascript'>window.location.replace('?mod=autopay_and_auto_print&pid=".$pid."&regpid=".$regpid."&ifirm_id=".$this->P['ifirm_id']."&".MYSID."');</script>");
					}
					*/
					/*
					die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
					*/
					// iwenk 102007:
					/*aslinya kesisni : //die("<script language='javascript'>window.location.replace('?mod=ugd_wait&".MYSID."');</script>");*/
					//die ('stop');
					// diganti ke :
					die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$regpid."&".MYSID."');</script>");
	
			} else {
				$numline += 1;
				if($is_sewa=='t') {
						$c1 = 'selected';
						$c2 = '';
				} else {
						$c1 = '';
						$c2 = 'selected';
				}
					
				$tpl->assign('ERR_MSG','');
				if ($this->page_msg != '') {
						$tpl->assign('ERR_MSG', $this->page_msg);
				}
	
			 // Admit menus.
				$tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');
	
			// Medis menus.
				 if($upid==0)
					{	$tpl->assign('MED_MENU','');	}
					else
					{
						$tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');
					}
				
				$sql = "SELECT * FROM person WHERE pid='$upid'";
						$rs = $base->dbquery($sql);
						$dp = new DateParse();
						$this->_fill_static_patient_admit($base, $tpl);
						$this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);
						
				$sq1 = "SELECT a.subname,a.ptsid FROM poly_tdk_sub a WHERE a.did=29 order by a.ptsid"; // 29=ambulan;
				$rs1 = $base->dbQuery($sq1);
				$subtujuan = $rs1->GetMenu2('ptsid', $ptsid,$blank1stItem=true,$multiple=false,$size=0, 'class="textbox" onchange="window.location.replace(\'?mod=patient_admit_ambulance&ptsid=\'+frm.ptsid.value+\'&pid=0&nama_bebas=\'+frm.nama_bebas.value+\'&alamat_bebas=\'+frm.alamat_bebas.value+\'&lahir_bebas_dd=\'+frm.lahir_bebas_dd.value+\'&lahir_bebas_mm=\'+frm.lahir_bebas_mm.value+\'&lahir_bebas_yy=\'+frm.lahir_bebas_yy.value+\'&wkt_lbh=\'+frm.wkt_lbh.value+\'&jrk_lbh=\'+frm.jrk_lbh.value+\'&is_sewa=\'+frm.is_sewa.value+\'&'.MYSID.'\');"');
				
				$sq1 = "SELECT a.tdkname,a.ptiid FROM poly_tdk_list a, poly_tdk_sub b WHERE a.ptsid = ".$ptsid." AND a.ptsid=b.ptsid AND b.did=29 order by a.ptiid"; // 29=ambulan;
				$rs1 = $base->dbQuery($sq1);
				$tujuan = $rs1->GetMenu2('ptiid1',$defstr=$this->get_var('ptiid2'),$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
			}	
			$tpl->assign(array(
			'REGISTRASI'	=>	$base->getLang('Registrasi Ambulance'),
			'No Registrasi'	=> $base->getLang('No Registrasi'),
			'No Rekam Medis'=> $base->getLang('No. Rekam Medis'),
			'Nama pasien'	=> $base->getLang('Nama pasien'),
			'Nama Keluarga'	=> $base->getLang('Nama Keluarga'),
			'Tanggal Lahir'	=> $base->getLang('Tanggal Lahir'),
			'Jenis kelamin'=> $base->getLang('Jenis kelamin'),
			'Alamat rumah'	=> $base->getLang('Alamat rumah'),
			'Pilih'			=> $base->getLang('Pilih'),
			'Pemulasaraan_Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Ambulans'		=> $base->getLang('Ambulans'),
			'Daerah_Tujuan'	=> $base->getLang('Daerah Tujuan'),
			'Daerah_Terdekat'=> $base->getLang('Komponen'),
			'Kelebihan_Jarak'=> $base->getLang('Kelebihan Jarak'),
			'Kelebihan_Waktu'=> $base->getLang('Kelebihan Waktu'),
			'Menit'			=> $base->getLang('Jam'),	
			'Antar Jemput'	=> $base->getLang('Antar Jemput'),
			'Ya'			=> $base->getLang('Ya'),
			'Tidak'			=> $base->getLang('Tidak'),
			'Pemulasaraan Jenazah'=> $base->getLang('Pemulasaraan Jenazah'),
			'Tindakan pemulasaraan'=> $base->getLang('Tindakan pemulasaraan'),
			'Jumlah Paramedis' => $base->getLang('Jumlah Paramedis'),
			'Antar_Jemput' => $base->getLang('Antar Jemput'),
			'Paramedis'	=> $base->getLang('Paramedis'),
			'Tutup'			=>  $base->getLang('Tutup'),
			'Simpan'		=>  $base->getLang('Simpan'),
				'VSUBTUJUAN'	=> $subtujuan,
				'PTIID1'		=>	$tujuan,
				
				'Mobil Sewaan'  =>      $base->getLang('Mobil Sewaan'),
				'c1'                    =>      $c1,
		                'c2'                    =>      $c2,
			));
			
			for ($i=0, $j=1;$i < $numline; $i++, $j++)
    		{
				
			$sql  = "SELECT name_real, pid FROM person WHERE is_doctor is true and is_nurse is true ORDER BY name_real";
    		$rskar  = $base->dbQuery($sql);
			
			
			
			$tpl->assignDynamic('row', array(
			'A'  			=> $i,
			'VJRK_LBHH'		=> $jrk_lbh[$i],
			'VJAM_LBHH'		=> $jam_lbh[$i],
			'DOKTOR'		=> $rskar->getMenu2("doktor[$i]", $doktor[$i], true, false,'class="textbox" id="doktor"'),
			));
			$tpl->parseConcatDynamic('row');
			}
		$tpl->assign(array(
		'NUMLINE'		=>	$numline,
		));
        
        $this->tpl =& $tpl;
    }

    /* }}} */

}
?>
