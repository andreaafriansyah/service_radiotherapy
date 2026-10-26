<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');

class paket_rawat extends masterdata
{
  var $tpl     = "";
  var $modname = "Paket Rawat";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function paket_rawat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("masterdata: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("masterdata paket rawat: no submenu '$submenu' function");
    return $this;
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

	function sub_daftar_paket_rawat($base)/*{{{*/
	{
		if($_SESSION['userdata']->pid==1) $base->db->debug=true;
		$dp = new dateparse;
		$row = $this->get_var('row');
		$sub_paket = $this->get_var('sub_paket','f');
		$umum = $this->get_var('umum','f');
        $key = $this->get_var('key');//add icep
		
		$tpl = $base->_get_tpl("paket_rawat_list.html");
   	 	$tpl->defineDynamicBlock('row');
		
		$key = $this->get_var('key');
				
		$tpl->Assign(array(
				//'TITLE'	=> $base->getLang("DAFTAR PAKET ").(($umum == 't')? "UMUM" : "ASKES")." ".(($sub_paket != 't')?"NORMAL":"KHUSUS"),
				'TITLE'	=> $base->getLang("DAFTAR PAKET ")." ".(($sub_paket != 't')?"HARIAN":"PERAWATAN"),
				'SID'		=> MYSID,
				'VCURRN' => ($sub_paket != 't') ? " class='current' " : "",
				'VCURRK' => ($sub_paket == 't') ? " class='current' " : "",
				'VUMUM' => $umum,
				'SUBPAKET'	=> $sub_paket,
				//add icep 210213
                'vcari' => $base->getLang("Cari"),
                'vkey'  => $key,
				));
				
		/*
        $sql = "SELECT * 
				FROM paket_rawat 
				WHERE is_sub_paket='".$sub_paket."' 
						--AND is_umum = '".$umum."'  
				ORDER BY prioritas,prid";*/
        // new edit icep 210213
        if($key!='')
            $addSQL = " AND LOWER(paket_nama) LIKE LOWER('%".$key."%')"; 
        $sql = "SELECT * 
				FROM paket_rawat 
				WHERE  1=1 
						--is_sub_paket='".$sub_paket."' 
						--AND is_umum = '".$umum."' 
                        ".$addSQL." 
				ORDER BY prioritas,prid";
		// $this->myprint_r($sql);
		foreach($this->P as $k => $v)
		{
			$add_link .= "&".$k."=".$v;
		}
		$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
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
			$tpl->assign('row', '<tr><td colspan="7">'.$base->getLang('Tidak ada data').'</td></tr>');
		}
		while(!$rs->EOF)
		{			
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=>	($row*50)+$no,
				'VPAKET'	=> $rs->fields('paket_nama'),
				'VKUNJUNGAN'=> $rs->fields('jumlah_paket_kunjungan'),
				'VTARIF'	=> '',
				'VPRID'		=> $rs->fields('prid'),
				'VUMUM'		=> $umum,
				'SUBPAKET'	=> $sub_paket,
				'VDARI'		=> ($rs->fields['period_from']=='') ? '' : $dp->isodate2string($rs->fields['period_from']),
				'VSAMPAI'	=> ($rs->fields['period_to']=='') ? '' : $dp->isodate2string($rs->fields['period_to']),
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
	/** kirim data paket rawat (satu atau beberapa, dari checkbox terpilih) ke Sales Force, dipanggil via AJAX */
	function sub_send_paket_rawat_salesforce($base)/*{{{*/
	{
		header('Content-Type: application/json');

		$prid_raw = $this->get_var('prid');
		$prids = is_array($prid_raw) ? $prid_raw : array($prid_raw);
		$prids = array_unique(array_filter(array_map('intval', $prids)));

		if (empty($prids))
		{
			die(json_encode(array('ok' => false, 'msg' => 'Tidak ada paket yang dipilih.')));
		}

		// tarif = grup perusahaan UMUM & kelas RAWAT JALAN (hcid 0). fgid dicari lewat fgname (bukan hardcode)
		// supaya tetap benar walau fgid UMUM beda antar RS.
		// ini sudah deal dealan dari awal konfirmasi ke user via kang fandi: paket rawat ambil ke umum rawat jalan
		$fgid_umum = $base->dbGetOne("SELECT fgid FROM firm_group WHERE TRIM(fgname) = TRIM('UMUM')");
		if (empty($fgid_umum))
		{
			die(json_encode(array('ok' => false, 'msg' => "Group Perusahaan 'UMUM' tidak ditemukan di firm_group.")));
		}

		$data = array();
		foreach ($prids as $prid)
		{
			$sql = "SELECT a.prid, a.paket_nama, a.salesforce_id, b.tarif
					FROM paket_rawat a
					LEFT JOIN paket_tarif b ON (b.prid = a.prid AND b.fgid = {$fgid_umum} AND b.hcid = 0)
					WHERE a.prid = ".$prid;
			$rs = $base->dbQuery($sql);
			if ($rs->EOF) continue;

			// upsert: salesforce_id kosong -> Sales Force insert baru, terisi -> Sales Force update record yg sama
			$data[] = array(
				'paketId'      => (string) $rs->fields['prid'],
				'paketName'    => $rs->fields['paket_nama'],
				'totalTarif'   => (string) intval($rs->fields['tarif']),
				// paket_rawat tidak punya flag aktif/nonaktif - "Hapus" langsung menghapus row-nya,
				// jadi selama row-nya masih ada berarti aktif
				'isActive'     => true,
				'salesforceId' => $rs->fields['salesforce_id'] ? trim($rs->fields['salesforce_id']) : null,
			);
		}

		if (empty($data))
		{
			die(json_encode(array('ok' => false, 'msg' => 'Data paket tidak ditemukan.')));
		}

		$rsidmobile_v2 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'rsidmobile_v2'");
    $result = $this->send_to_salesforce($base, 'SMHG_SF_002', $rsidmobile_v2, $data);

		// simpan balik Salesforce ID hasil upsert. Format tiap item recordIds: "{paketId} - {salesforceId}"
		if ($result['ok'] && !empty($result['body']['recordIds']) && is_array($result['body']['recordIds']))
		{
			foreach ($result['body']['recordIds'] as $entry)
			{
				$parts = explode(' - ', $entry, 2);
				if (count($parts) == 2)
				{
					$local_prid = intval(trim($parts[0]));
					$sf_id      = trim($parts[1]);
					if ($local_prid && $sf_id != '')
					{
						$base->dbQuery("UPDATE paket_rawat SET salesforce_id = '".pg_escape_string($sf_id)."' WHERE prid = ".$local_prid);
					}
				}
			}
		}

		die(json_encode($result));
	}/*}}}*/
	// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END


	// form menambah paket
	function sub_paket_add($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl("paket_rawat_add.html");
		
		$prid=$this->get_var('prid');
		$edit=$this->get_var('edit');
		$umum=$this->get_var('umum','f');
		$sub_paket=$this->get_var('sub_paket','f');
						
		if($edit==1)
		{
			$old_automap = array();
			// otomatis checked untuk ifirm yang sudah tersimpan sebelumnya
			$sql = "select a.ifirm_id from paket_automap a where a.prid = ".$prid;
			$rs = $base->dbquery($sql);
			while(!$rs->EOF)
			{
				$old_automap[$rs->fields("ifirm_id")] = 1;
				$rs->moveNext();
			}
		}
		
		//print_r($old_automap);
		
		// tampilkan perusahaan yang termasuk askes, untuk membuat paket tersebut otomatis diambil
		$sql = "select a.ifirm_id,a.ifirm_name from insurance_firm a where lower(a.ifirm_name) like '%askes%' and a.is_askes='f'";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
		{
			$perusahaan = "";
		}
/*		default paket perusahaan, belom perlu diaplikasikan
		while(!$rs->EOF)
		{
			$check = ($old_automap[$rs->fields("ifirm_id")] == 1) ? 'CHECKED' : '';
			$perusahaan .= '&nbsp;<input type="checkbox" id="p[]" name="p[]" value="'.$rs->fields("ifirm_id").'" '.$check.' >'.$rs->fields("ifirm_name").'<br>';
			$rs->moveNext();
		}
*/					
		$tpl->Assign(array(
				'TITLE'	=> $base->getLang("TAMBAH PAKET").' '.(($umum) ? "UMUM" : "ASKES"),
				'NAMA'	=> $base->getLang("Nama Paket"),
				'NOTE'	=> $base->getLang("Keterangan"),
				'IFIRM'	=> $base->getLang("Perusahaan"),
				'VUMUM' => $umum,
				'SUBPAKET'	=> $sub_paket,
				));
		
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 FROM periode_tarif WHERE is_active = 't' ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);

		if($edit==1)
		{
			$prid=$this->get_var('prid');
			$sql="select * ,
						to_char(period_from,'dd-mm-YYYY') as period_from,
						to_char(period_to,'dd-mm-YYYY') as period_to
					from paket_rawat 
					where prid = ".$prid;
			$rs = $base->dbquery($sql);

			$is_show_detail_t = ($rs->fields['is_show_detail']=='t')?'Checked':'';
			$is_show_detail_f = ($rs->fields['is_show_detail']=='f')?'Checked':'';
			$is_sub_paket_t = ($rs->fields['is_sub_paket']=='t')?'Checked':'';
			$is_sub_paket_f = ($rs->fields['is_sub_paket']=='f')?'Checked':'';
			$is_paket_kunjungan_t = ($rs->fields['is_paket_kunjungan']=='t')?'Checked':'';
			$is_paket_kunjungan_f = ($rs->fields['is_paket_kunjungan']=='f' || $rs->fields['is_paket_kunjungan']=='')?'Checked':'';
			$is_paket_radiotherapy_t = ($rs->fields['is_paket_radiotherapy']=='t')?'Checked':'';
			$is_paket_radiotherapy_f = ($rs->fields['is_paket_radiotherapy']=='f' || $rs->fields['is_paket_radiotherapy']=='')?'Checked':'';
			
			$coaid = $rs->fields['coaid'];
			$coaid_out = $rs->fields['coaid_out'];

			$coaid_doctor = $rs->fields['coaid_doctor'];
			$coaid_doctor_out = $rs->fields['coaid_doctor_out'];

			// cek kalau sudah ada detail tidak boleh ganti periode
			$count_prdid = $base->dbgetone("SELECT COUNT(prdid) FROM paket_rawat_detail WHERE prid = ".$prid);
			if($count_prdid > 0) $disable_select = 'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;"';

			$periode_id = $rs->fields['periode_id'];
			$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" '.$disable_select.'');

			$tpl->Assign(array(
				'VNAMA'					=> $rs->fields('paket_nama'),
				'VNAMA_BILL'			=> $rs->fields('paket_nama_bill'),
				'PERIOD_FROM'			=> ($rs->fields['period_from']!='') ? $rs->fields['period_from'] : date('d-m-Y'),
				'PERIOD_TO'				=> ($rs->fields['period_to']!='') ? $rs->fields['period_to'] : date('d-m-Y'),
				'VLAMA_RAWAT'			=> $rs->fields['lama_rawat'],
				'VNOTE'					=> $rs->fields('note'),
				'VIFIRM'				=> $perusahaan,
				'VACT'					=> 'edit',
				'VPRID'					=> $prid,
				'IS_SHOW_DETAIL_T'		=> $is_show_detail_t,
				'IS_SHOW_DETAIL_F'		=> $is_show_detail_f,
				'IS_SUB_PAKET_T'		=> $is_sub_paket_t,
				'IS_SUB_PAKET_F'		=> $is_sub_paket_f,
				'IS_PAKET_KUNJUNGAN_T'	=> $is_paket_kunjungan_t,
				'IS_PAKET_KUNJUNGAN_F'	=> $is_paket_kunjungan_f,
				'DISPJMLKUNJUNGAN'		=> ($rs->fields['is_paket_kunjungan']=='t') ? '' : 'style="display:none;"',
				'JUMLAHPAKETKUNJUNGAN'	=> $rs->fields['jumlah_paket_kunjungan'],
				'IS_PAKET_RADIOTHERAPY_T'	=> $is_paket_radiotherapy_t,
				'IS_PAKET_RADIOTHERAPY_F'	=> $is_paket_radiotherapy_f,				
				'CMBPERIODE'			=> $cmb_periode,
				));
		}
		else
		{

			$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now() AND is_active = 't'");	
			$periode_id = $this->get_var('periode_id',$curr_periode_id);	

			$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');

			$tpl->Assign(array(
				'VNAMA'					=> '',
				'VNAMA_BILL'			=> '',
				'PERIOD_FROM'			=> date('d-m-Y'),
				'PERIOD_TO'				=> date('d-m-Y'),
				'VLAMA_RAWAT'			=> 1,
				'VNOTE'					=> '',
				'VIFIRM'				=> $perusahaan,
				'VACT'					=> 'add',
				'IS_SHOW_DETAIL_T'		=> 'Checked',
				'IS_SHOW_DETAIL_F'		=> '',
				'IS_SUB_PAKET_T'		=> '',
				'IS_SUB_PAKET_F'		=> 'checked',
				'IS_PAKET_KUNJUNGAN_T'	=> '',
				'IS_PAKET_KUNJUNGAN_F'	=> 'checked',
				'JUMLAHPAKETKUNJUNGAN'	=> '',
				'DISPJMLKUNJUNGAN'		=> '',
				'IS_PAKET_RADIOTHERAPY_T'	=> '',
				'IS_PAKET_RADIOTHERAPY_F'	=> '',				
				'CMBPERIODE'			=> $cmb_periode,
			));
		}
		
		$sql = "SELECT coacode||' - '||coaname,coaid 
				FROM gl_coa 
				WHERE coatid = 4 AND is_del IS NOT TRUE AND allow_post = 't'
				ORDER BY coacode,coacode ";
		
		//coaid
		$rs = $base->dbquery($sql);
		$cmbcoaid = $rs->getmenu2('coaid',$coaid,true,false,0,'class="textbox"');
		//coacost
		$rs1 = $base->dbquery($sql);
		$cmbcoaid_out = $rs1->getmenu2('coaid_out',$coaid_out,true,false,0,'class="textbox"');

		//coaid doctor in
		$rs = $base->dbquery($sql);
		$cmbcoaid_doctor = $rs->getmenu2('coaid_doctor',$coaid_doctor,true,false,0,'class="textbox"');
		//coaid_doctor doctor out
		$rs1 = $base->dbquery($sql);
		$cmbcoaid_doctor_out = $rs1->getmenu2('coaid_doctor_out',$coaid_doctor_out,true,false,0,'class="textbox"');
					
		$tpl->Assign(array(
					'COAID'						=> $base->getLang("C.O.A Inpatient"),
					'COAID_OUT'					=> $base->getLang("C.O.A Outpatient"),
					'VCOAID'					=> $cmbcoaid,
					'VCOAID_OUT'				=> $cmbcoaid_out,
					'COAID_DOCTOR'				=> $base->getLang("C.O.A DOCTOR Inpatient"),
					'COAID_DOCTOR_OUT'			=> $base->getLang("C.O.A DOCTOR Outpatient"),
					'VCOAID_DOCTOR'				=> $cmbcoaid_doctor,
					'VCOAID_DOCTOR_OUT'			=> $cmbcoaid_doctor_out,
		));
		
		$this->tpl = $tpl;
	}/*{{{*/
	
	// aksi menambah paket
    // edit icep 210213
	function sub_paket_act_add($base)/*{{{*/
	{		
		//$base->db->debug = true;
		$paket_name = $this->get_var('paket_name');
		$paket_name_bill = $this->get_var('paket_name_bill');
		$is_show_detail = $this->get_var('is_show_detail','f');
		$is_sub_paket = $this->get_var('is_sub_paket','f');
        $sub_paket = $this->get_var('sub_paket','f');//add icep
		
		$periode_id		= $this->get_var('periode_id');

		$period_from	= $this->get_var('period_from');
		$period_to		= $this->get_var('period_to');
		
		$lama_rawat		= $this->get_var('lama_rawat',1);
		
		$umum = $this->get_var('umum','f');
		
		$note = $this->get_var('note');
		$act = $this->get_var('act');
		$prid = $this->get_var('prid');
		$p = $this->get_var('p');		
		$sql_u = array();
		
		$coaid = $this->get_var('coaid','null');
		$coaid_out = $this->get_var('coaid_out','null');

		$coaid_doctor = $this->get_var('coaid_doctor','null');
		$coaid_doctor_out = $this->get_var('coaid_doctor_out','null');
		
		$is_paket_kunjungan			= $this->get_var('is_paket_kunjungan');
		$jumlah_paket_kunjungan		= $this->get_var('jumlah_paket_kunjungan');

		$is_paket_radiotherapy			= $this->get_var('is_paket_radiotherapy');

		if($is_paket_kunjungan=='f') $jumlah_paket_kunjungan = 'NULL';

		if($act=='add')  // aksi untuk menambah
		{
			$prid = $base->dbgetone("select nextval('paket_rawat_prid_seq')");
			$sql_u[] = "insert into paket_rawat(prid,paket_nama,paket_nama_bill,is_show_detail,
												is_sub_paket,is_umum,is_askes,create_id,create_time,
												modify_id,modify_time,note,
												coaid,coaid_out, period_from, period_to,lama_rawat,
												is_paket_kunjungan, jumlah_paket_kunjungan, periode_id,coaid_doctor,coaid_doctor_out
												, is_paket_radiotherapy) 
										values(".$prid.",'".$paket_name."','".$paket_name_bill."','".$is_show_detail."',
												'".$is_sub_paket."','".$umum."','".(($umum=='t') ? 'f' : 't' )."',".$_SESSION['userdata']->pid.",now(),
												".$_SESSION['userdata']->pid.",now(),'".$note."',
												".$coaid.",".$coaid_out.", '".$period_from."', '".$period_to."',".$lama_rawat.",
												'".$is_paket_kunjungan."',".$jumlah_paket_kunjungan.", ".$periode_id.",".$coaid_doctor.",".$coaid_doctor_out."
												, '".$is_paket_radiotherapy."')";
		}
		elseif($act=='edit') // aksi untuk mengubah
		{
			$edit = 1;
			$sql_u[] = "UPDATE paket_rawat
						SET paket_nama = '".$paket_name."',
							paket_nama_bill = '".$paket_name_bill."',
							is_show_detail = '".$is_show_detail."',
							is_sub_paket = '".$is_sub_paket."',
							modify_id = ".$_SESSION['userdata']->pid.",
							modify_time = now(),
							is_umum = '".$umum."',
							is_askes = '".(($umum=='t') ? 'f' : 't' )."',
							note= '".$note."',
							coaid = ".$coaid.",
							coaid_out = ".$coaid_out.",
							period_from = '".$period_from."',
							period_to = '".$period_to."',
							lama_rawat	= ".$lama_rawat.",
							is_paket_kunjungan = '".$is_paket_kunjungan."',
							jumlah_paket_kunjungan	= ".$jumlah_paket_kunjungan.",
							periode_id = ".$periode_id.",
							coaid_doctor = ".$coaid_doctor.",
							coaid_doctor_out = ".$coaid_doctor_out.",
							is_paket_radiotherapy = '".$is_paket_radiotherapy."'
						WHERE prid = ".$prid;
		}			
		elseif($act=='delete') // aksi untuk menghapus
		{
			$sql_u[] = "DELETE FROM paket_tarif
									WHERE prid = ".$prid;
			$sql_u[] = "DELETE FROM paket_rawat
									WHERE prid = ".$prid;
		}					
		
		// update paket_automap
		// yang belum ada di insert yang udah ada ngga perlu di update atau di insert
		// hapus yang ngga di pake lagi
		$used_ifirm = "";
		if($p)
		{
			foreach($p as $k=>$l)
			{
				$sql_ada = $base->dbgetone("select pamid from paket_automap where prid = ".$prid." and ifirm_id = ".$l);
				if(!$sql_ada)
				{
					$sql_u[] = "INSERT INTO paket_automap(prid,ifirm_id) VALUES(".$prid.",".$l.")";
				}
				$used_ifirm .= $l.",";
			}		
			$used_ifirm = substr($used_ifirm,0,strlen($used_ifirm)-1);	
			if($act!='add')
			{
				$sql_u[] = "DELETE FROM paket_automap WHERE prid = ".$prid." and ifirm_id NOT IN(".$used_ifirm.")";
			}
		}
		else
		{
			if($act!='add')
			{
				$sql_u[] = "DELETE FROM paket_automap WHERE prid = ".$prid ;
			}
		}		
		//print_r("<pre>");
		//print_r($sql_u);
		//print_r("<pre>");
		//die();
				
    //transaction
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    $ok = true;
    foreach ($sql_u as $k=>$v)
    {
      if ($ok) $ok = $base->dbquery($v);
      else break;
      $sql = $v;
    }

    $base->kcfg['soft_error'] = false;

		if($base->db->debug == true)
		{
      $base->db->RollbackTrans();
			die('DEBUG');
		}
		
    if ($ok)
    {
      $base->db->CommitTrans();
    }
    else //rollback
    {
      $base->db->RollbackTrans();
    }
		
		if($ok)
		{			
			if($act=='delete')
			{
				/*die("<script language='JavaScript'>window.opener.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."&sub_paket=".$is_sub_paket."');alert('Data Berhasil Di-".$act.".');window.close();</script>");*/
                // new by icep 210213
                //if($sub_paket=='t'){
                //    die("<script language='JavaScript'>window.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."&sub_paket=".$sub_paket."');alert('Data Berhasil Di-".$act.".');</script>");
                //}else{
                    
                //    die("<script language='JavaScript'>window.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."');alert('Data Berhasil Di-".$act.".');</script>");
               // }
				die("<script language='JavaScript'>window.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat');</script>");
			}
			else
			{
				/*die("<script language='JavaScript'>window.opener.location.replace('?mod=setup_paket&cmd=paket_list');alert('Data Berhasil Di-".$act.".');window.close();</script>");*/
				//die("<script language='JavaScript'>window.opener.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."&sub_paket=".$is_sub_paket."');window.close();</script>");
				die("<script language='JavaScript'>window.close();window.opener.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat');</script>");
			}
		}
		else
		{			
			if($act=='delete')
			{
				die("<script language='JavaScript'>alert('Data Gagal Di-".$act.".');window.opener.location.replace('?mod=setup_paket&cmd=daftar_paket_rawat');window.close();</script>");			
			}
			else //untuk add dan edit : jika gagal kembali ke form add
			{
				die("<script language='JavaScript'>alert('Data Gagal Disimpan.');window.location.replace('?mod=paket_rawat_add&cmd=paket_add&umum=".$umum."&edit=".$edit."&prid=".$prid."');</script>");
			}
		}
		
	}/*{{{*/		
		
	// mengedit tarif
	function sub_paket_tarif($base)
	{
		$tpl = $base->_get_tpl('paket_tarif.html');
		$tpl->defineDynamicBlock('row');	
		
		$prid = $this->get_var('prid');
		$fgid = $this->get_var('fgid',1);
		$umum = $this->get_var('umum');
		
		$nama = $base->dbgetone("select paket_nama from paket_rawat where prid = ".$prid);
		
		$sql_cb = "select fgname,fgid from firm_group order by fgid";
		$rs_cb = $base->dbquery($sql_cb);
		$cmbfg = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=paket_rawat_add&cmd=paket_tarif&prid='.$prid.'&umum='.$umum.'&fgid=\'+document.getElementById(\'fgid\').value+\'&'.MYSID.'\')" ');		
		
		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
		
		$tpl->assign(array(
					'NAMAPAKET' => $nama,
					'VPRID' => $prid,
					'VFGID' => $fgid,
					'FIRM GROUP' 	=> $base->getLang('GRUP PERUSAHAAN'),
					'CMBFG'			=> $cmbfg,
					'DISPASKES'		=> ($use_skb=='t') ? '' : 'style="display:none;"',
					'NAMA_CLASS' => 'NAMA KELAS',
					'HARGA' => 'TARIF',
					'SKB' => 'SKB',
		));		
		
		$sql = "select a.hcid, a.class_name, b.tarif, b.skb
						from hotel_class a left join paket_tarif b on (a.hcid = b.hcid and prid = ".$prid." and fgid=".$fgid.") 
						order by a.urutan, a.class_name";
		//echo $sql;
		$rs = $base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
					'VHCID' => $rs->fields('hcid'),
					'VNAMA_CLASS' => $rs->fields('class_name'),
					'VTARIF' => round($rs->fields('tarif'),0),
					'VSKB' => round($rs->fields('skb'),0),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	// mengedit tarif
	function sub_paket_tarif_old($base)
	{
		$tpl = $base->_get_tpl('paket_tarif.html');
		$tpl->defineDynamicBlock('row');	
		
		$prid = $this->get_var('prid');
		
		$nama = $base->dbgetone("select paket_nama from paket_rawat where prid = ".$prid);
		
		$tpl->assign(array(
					'NAMAPAKET' => $nama,
					'VPRID' => $prid,
					'VFGID' => 1,
					'NAMA_CLASS' => 'NAMA KELAS',
					'HARGA' => 'TARIF',
					'SKB' => 'SKB',
		));		
		
		$sql = "select a.hcid, a.class_name, b.tarif, b.skb
						from hotel_class a left join paket_tarif b on (a.hcid = b.hcid and prid = ".$prid.")
						order by a.class_name";
		
		$rs = $base->dbquery($sql);
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
					'VHCID' => $rs->fields('hcid'),
					'VNAMA_CLASS' => $rs->fields('class_name'),
					'VTARIF' => round($rs->fields('tarif'),0),
					'VSKB' => round($rs->fields('skb'),0),
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	// simpan tarif paket
	function sub_act_paket_tarif($base)
	{			
		//$base->db->debug = true;
		
		$prid = $this->get_var('prid');
		$fgid = $this->get_var('fgid');
		
		$sql_u = array();
	
		for($d=0;$d<count($this->P['hcid']);$d++)
		{
			if($this->P['tarif'][$d]==0)
			{
				$sql_u[] = "DELETE FROM paket_tarif WHERE prid=".$prid." and fgid = ".$fgid." and hcid ='".$this->P['hcid'][$d]."'";
			}
			else
			{
				// cek dulu
				$sql_check = "select ptaid,hcid from paket_tarif WHERE prid=".$prid." and fgid = ".$fgid." and hcid ='".$this->P['hcid'][$d]."'";
				$check = $base->dbquery($sql_check);	
				$record = array();
									
				$record['hcid']= $this->P['hcid'][$d];
				$record['modify_id']= $_SESSION['userdata']->pid ;
				$record['modify_time']= 'now()';
				
				if(!$check->EOF)  // jika sudah ada, update aja
				{
					$record['tarif']		= $this->P['tarif'][$d];
					$record['skb']		= $this->P['skb'][$d];
					
					$sql ="SELECT * FROM paket_tarif WHERE ptaid='".$check->fields['ptaid']."'";
					$rs = $base->dbquery($sql);
					$sql_u[] = $base->db->GetUpdateSQL($rs,$record);
					
				}
				else  // jika belum ada, ya di insert
				{
					$record['prid']= $prid ;
					$record['fgid']= $fgid ;
					
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['created_time']= 'now()';
					
					$record['tarif']		= $this->P['tarif'][$d];
					$record['skb']		= $this->P['skb'][$d];
					
					$sql ="SELECT * FROM paket_tarif";
					$rs = $base->dbquery($sql);
					$sql_u[] = $base->db->getInsertSQL($rs,$record);
				}			
			}
		}
		
		//print_r("<pre>");
		//print_r($sql_u);
		//print_r("</pre>");
		//die();
					
    //transaction
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    $ok = true;
    foreach ($sql_u as $k=>$v)
    {
      if ($ok) $ok = $base->dbquery($v);
      else break;
      $sql = $v;
    }

    $base->kcfg['soft_error'] = false;
	
	if ($base->db->debug == true)
    {
      $base->db->RollbackTrans();
	  die('DEBUG');
	}
	  
    if ($ok)
    {
      $base->db->CommitTrans();
			$_SESSION['item_data'] = '';
			unset($_SESSION['item_data']);
    }
    else //rollback
    {
      $this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg());
      $base->db->RollbackTrans();
      return;
    }
		
		die('<script language="JavaScript">alert("Data berhasil disimpan.");window.close();</script>');
	} /*}}}*/
	
	
	// simpan tarif paket
	function sub_act_paket_tarif_old($base)
	{			
		$prid = $this->get_var('prid');
		$fgid = $this->get_var('fgid');
		
		$sql_u = array();
	
		for($d=0;$d<count($this->P['hcid']);$d++)
		{
			if($this->P['tarif'][$d]==0)
			{
				$sql_u[] = "DELETE FROM paket_tarif WHERE prid=".$prid." and fgid = ".$fgid." and hcid ='".$this->P['hcid'][$d]."'";
			}
			else
			{
				// cek dulu
				$sql_check = "select ptaid,hcid from paket_tarif WHERE prid=".$prid." and fgid = ".$fgid." and hcid ='".$this->P['hcid'][$d]."'";
				$check = $base->dbquery($sql_check);	
				$record = array();
									
				$record['hcid']= $this->P['hcid'][$d];
				$record['modify_id']= $_SESSION['userdata']->pid ;
				$record['modify_time']= 'now()';
				
				if(!$check->EOF)  // jika sudah ada, update aja
				{
					$record['tarif']		= $this->P['tarif'][$d];
					$record['skb']		= $this->P['skb'][$d];
					
					$sql ="SELECT * FROM paket_tarif WHERE ptaid='".$check->fields['ptaid']."'";
					$rs = $base->dbquery($sql);
					$sql_u[] = $base->db->GetUpdateSQL($rs,$record);
					
				}
				else  // jika belum ada, ya di insert
				{
					$record['prid']= $prid ;
					$record['fgid']= $fgid ;
					
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['created_time']= 'now()';
					
					$record['tarif']		= $this->P['tarif'][$d];
					$record['skb']		= $this->P['skb'][$d];
					
					$sql ="SELECT * FROM paket_tarif";
					$rs = $base->dbquery($sql);
					$sql_u[] = $base->db->getInsertSQL($rs,$record);
				}			
			}
		}
		
		//print_r("<pre>");
		//print_r($sql_u);
		//print_r("</pre>");
		//die();
					
    //transaction
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    $ok = true;
    foreach ($sql_u as $k=>$v)
    {
      if ($ok) $ok = $base->dbquery($v);
      else break;
      $sql = $v;
    }

    $base->kcfg['soft_error'] = false;

    if ($ok)
    {
      $base->db->CommitTrans();
			$_SESSION['item_data'] = '';
			unset($_SESSION['item_data']);
    }
    else //rollback
    {
      $this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg());
      $base->db->RollbackTrans();
      return;
    }
		
		die('<script language="JavaScript">alert("Data berhasil disimpan.");window.close();</script>');
	} /*}}}*/
	
  //menampilkan form detail
  function sub_paket_detail($base) /*{{{*/
  {   
    if($this->S['userdata']->pid==1) $base->db->debug = true;

  	$no_ttid = array(1,2,4,4.1,5,7,7.1,8,14.3,14.4,16,24,43, 53); // yang tidak membutuhkan tipe tarif

    $tpl = $base->_get_tpl("paket_rawat_detail.html");
    $tpl2 =& $tpl->defineDynamicBlock("row");
    $tpl3 =& $tpl2->defineDynamicBlock("riw");
    
    $disp_item = $this->get_var('disp_item');
    $prid = $this->get_var('prid');
    $hcid = $this->get_var('hcid',0);
    $fgid = $this->get_var('fgid',1);
    $umum = $this->get_var('umum','f');
    //if($umum=='f') $fgid=3;
    
    $rs_paket = $base->dbquery("select UPPER(a.paket_nama) as paket_nama, a.lama_rawat, a.period_from , a.periode_id, b.periode_name
									from paket_rawat a
											LEFT JOIN periode_tarif b ON a.periode_id = b.periode_id
									where a.prid = ".$prid);
	$nama_paket = $rs_paket->fields['paket_nama'];
	$lama_rawat = $rs_paket->fields['lama_rawat'];
	$periode_from = $rs_paket->fields['period_from'];
	$periode_id = $rs_paket->fields['periode_id'];
	$periode_name = $rs_paket->fields['periode_name'];
    
    if($umum =='t')
    {
      //$colmerge = 2;
      $coltitle = '';
    }
    else
    {
      //$colmerge = 2;
      $coltitle = '';
    }
    
    // combo group dan kelas
    $sql_cb = "select fgname,fgid from firm_group ".(($fgid==3) ? 'where fgid = 3' : 'where fgid <> 3')." order by fgid";
		$sql_cb = "select fgname,fgid from firm_group  order by fgid";
    $rs_cb = $base->dbquery($sql_cb);
    $cmbfg = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=paket_rawat&cmd=paket_detail&prid='.$prid.'&umum='.$umum.'&fgid=\'+document.getElementById(\'fgid\').value+\'&hcid=\'+document.getElementById(\'hcid\').value+\'&disp_item=false&'.MYSID.'\')" ');   
              
    $sql_cb = "select class_name,hcid from hotel_class order by urutan";
    $rs_cb = $base->dbquery($sql_cb);
    $onchange = " window.location.replace('?mod=paket_rawat&cmd=paket_detail&fgid='+document.getElementById('fgid').value+'&hcid='+this.value+'&umum=".$umum."&prid=".$prid."&disp_item=false'); ";
    $cmb = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'id="hcid" class="textbox" onchange="'.$onchange.'"'); 
    
    $tpl->Assign(array(
      'FIRM GROUP'  => $base->getLang('GRUP PERUSAHAAN'),
      'CMBFG'     => $cmbfg,
      'cmb_kelas'   =>  $cmb,
      'VEPRIODE_TARIF' => $periode_name,
    ));
    
    // ambil dari tarif lain    
    $vget_prid = $this->get_var('vget_prid');
    $vget_hcid = $this->get_var('vget_hcid');
    $vget_fgid = $this->get_var('vget_fgid');
    
    $vget_sql_cb = "SELECT UPPER(a.paket_nama) as paket_nama, a.prid from paket_rawat a ORDER BY UPPER(a.paket_nama)";
    $vget_rs_cb = $base->dbquery($vget_sql_cb);
    $vget_cmbpaket = $vget_rs_cb->getmenu2('vget_prid',$vget_prid,true,false,0,'id="vget_prid" class="textbox"');

    $vget_sql_cb = "select fgname,fgid from firm_group ".(($fgid==3) ? 'where fgid = 3' : 'where fgid <> 3')." order by fgid";
		$vget_sql_cb = "select fgname,fgid from firm_group order by fgid";
    $vget_rs_cb = $base->dbquery($vget_sql_cb);
    $vget_cmbfg = $vget_rs_cb->getmenu2('vget_fgid',$vget_fgid,true,false,0,'id="vget_fgid" class="textbox"');    
              
    $vget_sql_cb = "select class_name,hcid from hotel_class order by urutan";
    $vget_rs_cb = $base->dbquery($vget_sql_cb);
    $vget_cmb = $vget_rs_cb->getmenu2('vget_hcid',$vget_hcid,true,false,0,'id="vget_hcid" class="textbox" ');   
    
    // cek apakah paket sudah pernah di gunakan atau belum
    // kalau sudah ngga bisa di edit
    $cek_ppid = $base->dbgetone("SELECT a.ppid 
    							FROM paket_pasien a
    									JOIN regpatient b ON a.regpid = b.regpid
    									LEFT JOIN insurance_firm c ON b.ifirm_id = c.ifirm_id
    							WHERE a.prid = ".$prid." AND 
    									a.hcid = ".$hcid." AND
    									COALESCE(c.fgid, 1) = ".$fgid." 
    							LIMIT 1");
    if($cek_ppid!='')
    	$btnsimpan = '';
   	else
    	$btnsimpan = '<input name="Simpan" type="submit" id="Simpan" value="Simpan" class="btn btn-primary" />';

    $tpl->Assign(array(     
      'DISP_FORM_GET'				=> ($vget_fgid!='') ? '' : 'none',
      'DISP_BTN_GET'				=> ($vget_fgid!='') ? '' : 'none',
      'Ambil dari group dan kelas'  => ($vget_fgid!='') ? "Close" : $base->getLang("Ambil detail dari group dan kelas lain"),
      'VGETCMBPAKET'				=> $vget_cmbpaket,
      'VGETCMBFG'           		=> $vget_cmbfg,
      'VGETcmb_kelas'				=> $vget_cmb,
      'Ambil'						=> $base->getLang("Ambil"),
      'BTNSIMPAN'					=> $btnsimpan,
    ));
      
    $tpl->Assign(array(
      'VPRID' => $prid,
      'TITLE' => $base->getLang("DETAIL PAKET : ".$nama_paket." (".$lama_rawat." Hari)" ),
      'VPERIODEID'	=> $periode_id,
	  'VLAMARAWAT'	=> $lama_rawat,
      'VCOLMERGE' => $colmerge,
      'COLTITLE'  => $coltitle,
      'VUMUM' => $umum,
      'FGID'  => $fgid,
      'HCID'  => $hcid,
      'SID' => MYSID, 
    ));
          
    if($disp_item=='true')  // untuk form yang sudah di tambah atau dikurangi
    {
        
      $tempdata = $this->S['item_data'];  
        
      //$this->myprint_r($tempdata);
      
	  //die();          
      $sql = "SELECT aa.bphid 
	  			FROM (select b.bphid::numeric as bphid, no_urut
					  from bill_patient_header b
					  where b.bphid IN (1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 16, 43, 42, 48, 24, 53)
					  -- untuk kamar bayi
					  UNION 
					  select 4.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid = 4) as no_urut 
					  -- untuk lab 
					  UNION 
					  select 7.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =7) as no_urut 
					  -- untuk pemecah operasi
					  UNION 
					  select 10.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- asisten operator
					  UNION 
					  select 10.2 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- Resusitasi
					  UNION 
					  select 10.3 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- Asisten Instrumen (dok 5)
					  UNION 
					  select 10.4 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- Paramedis (dok 4)
					  UNION 	
					  select 11.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =11) as no_urut   -- asisten anastesi
					  -- untuk pemecah persalinan
					  UNION
					  select 14.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
					  UNION
					  select 14.2 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
					  UNION
					  select 14.3 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
					  UNION
					  select 14.4 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut) aa
				ORDER BY aa.no_urut, aa.bphid
			  "; 
      //$this->myprint_r($sql);
      $rs = $base->dbquery($sql);
      	  
      while(!$rs->EOF)
      {	
	  	//echo 'bphid:'.$rs->fields('bphid').'<br>';
	  
        $item_bph = $tempdata[$rs->fields('bphid')];
		
		foreach($item_bph as $ii=>$kk)  // untuk setiap item di session 
		{        
			if($kk['item_id']!='')
			{ echo $ii.'<br>item_id='.$kk['item_id'];
				// cek attribut dari database
				$sql = "select prdid, pakai, satuan_pakai, quota, satuan_quota 
							, cost_dr, cost_jp, cost_other, sales_rs, ptsid, ttid
						from paket_rawat_detail 
						where prid = ".$prid." and
								bphid = ".$rs->fields('bphid')." and
								item_id = ".$kk['item_id']." and
								ptsid ".(($kk['ptsid']=='') ? 'IS NULL' : ' = '.$kk['ptsid'])." and
								hcid = ".$hcid." and
								fgid = ".$fgid;
				$rs_det_i  = $base->dbquery($sql);
			
				$data[$rs->fields('bphid')][$myrow]['item_id']			= $kk['item_id'];      
				$data[$rs->fields('bphid')][$myrow]['item_text']		= $kk['item_text'];  
				$data[$rs->fields('bphid')][$myrow]['ptsid']			= $kk['ptsid'];        
				$data[$rs->fields('bphid')][$myrow]['prdid']			= $rs_det_i->fields('prdid');       
				$data[$rs->fields('bphid')][$myrow]['jumlah']			= $rs_det_i->fields('pakai');
				$data[$rs->fields('bphid')][$myrow]['satuan_pakai'] 	= $rs_det_i->fields('satuan_pakai');
				$data[$rs->fields('bphid')][$myrow]['quota']			= ($rs_det_i->fields('quota')=="")? $kk['quota']:$rs_det_i->fields('quota');
				$data[$rs->fields('bphid')][$myrow]['satuan_quota']		= $rs_det_i->fields('satuan_quota'); 
				
				$data[$rs->fields('bphid')][$myrow]['ttid']				= $rs_det_i->fields('ttid'); 

				$data[$rs->fields('bphid')][$myrow]['cost_dr'] 			= $rs_det_i->fields('cost_dr'); 
				$data[$rs->fields('bphid')][$myrow]['cost_jp'] 			= $rs_det_i->fields('cost_jp'); 
				$data[$rs->fields('bphid')][$myrow]['cost_other'] 		= $rs_det_i->fields('cost_other'); 
				$data[$rs->fields('bphid')][$myrow]['sales_rs'] 		= $rs_det_i->fields('sales_rs');
				$data[$rs->fields('bphid')][$myrow]['cost_jp'] = $rs->fields('cost_jp'); 
			}
			else
				$data[$rs->fields('bphid')][$myrow]['item_id']			= ''; 
			
			$myrow++;
		}
		
        $rs->movenext();
      }                      
    }
    else    // untuk form yang baru di buka
    {
    
      if($vget_prid!='') 
      	$sql_prid = $vget_prid;
      else
      	$sql_prid = $prid;

      if($vget_fgid!='') 
      	$sql_fgid = $vget_fgid;
      else
      	$sql_fgid = $fgid;

      if($vget_hcid!='') 
      	$sql_hcid = $vget_hcid;
      else
      	$sql_hcid = $hcid;

    
      $sql = "select b.bphid,
               ".(($vget_hcid!='') ? "null as prdid" : "a.prdid").",
               a.item_id,
			   a.ptsid,
               a.item_text,
               a.pakai,
               a.satuan_pakai,
               a.quota,
               a.satuan_quota,
               a.ttid,
               a.cost_dr,
               a.cost_jp,
               a.cost_other,
               a.sales_rs,
               a.hcid,
			   a.cost_jp
          from (  select b.bphid::numeric as bphid, no_urut
				  from bill_patient_header b
				  where b.bphid IN (1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 16, 43, 42, 48, 24, 53)
				  -- untuk pa
				  UNION 
				  select 4.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid = 4) as no_urut
				  -- untuk kamar bayi
				  UNION 
				  select 7.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =7) as no_urut 
				  -- untuk pemecah operasi
				  UNION 
				  select 10.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- asisten operator
				  UNION 
				  select 10.2 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- Resusitasi
				  UNION 
				  select 10.3 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- ass instrument
				  UNION 
				  select 10.4 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =10) as no_urut   -- paramedis
				  UNION 
				  select 11.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =11) as no_urut   -- asisten anastesi
				  -- untuk pemecah persalinan
				  UNION
				  select 14.1 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
				  UNION
				  select 14.2 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
				  UNION
				  select 14.3 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
				  UNION
				  select 14.4 as bphid, (SELECT no_urut FROM bill_patient_header WHERE bphid =14) as no_urut
				 ) b left join paket_rawat_detail a on a.bphid = b.bphid and a.prid = ".$sql_prid." and a.hcid = ".$sql_hcid." and a.fgid = ".$sql_fgid."
          where b.bphid IN(1,2,3,4,4.1,5,7,7.1,8,9,10,10.1,10.2,10.3,10.4,11,11.1,12,14,14.1,14.2,14.3,14.4, 16, 43, 42, 48, 24, 53)
          order by b.no_urut, b.bphid,a.item_text"; 
      $rs = $base->dbquery($sql);
      
      $data = array();
      //$item = array();
      
	  $myrow	  = 0;
	  
      while(!$rs->EOF) 
      {                   
        $data[$rs->fields('bphid')][$myrow]['item_id'] = $rs->fields('item_id');
        $data[$rs->fields('bphid')][$myrow]['item_text'] = $rs->fields('item_text');
        $data[$rs->fields('bphid')][$myrow]['ptsid'] = $rs->fields('ptsid');
        $data[$rs->fields('bphid')][$myrow]['prdid'] = $rs->fields('prdid');
        $data[$rs->fields('bphid')][$myrow]['jumlah'] = $rs->fields('pakai');
        $data[$rs->fields('bphid')][$myrow]['satuan_pakai'] = $rs->fields('satuan_pakai');
        $data[$rs->fields('bphid')][$myrow]['quota'] = $rs->fields('quota');
        $data[$rs->fields('bphid')][$myrow]['satuan_quota'] = $rs->fields('satuan_quota');
        
        $data[$rs->fields('bphid')][$myrow]['ttid'] = $rs->fields('ttid');  

        $data[$rs->fields('bphid')][$myrow]['cost_dr'] = $rs->fields('cost_dr');  
        $data[$rs->fields('bphid')][$myrow]['cost_jp'] = $rs->fields('cost_jp');  
        $data[$rs->fields('bphid')][$myrow]['cost_other'] = $rs->fields('cost_other');  
        $data[$rs->fields('bphid')][$myrow]['sales_rs'] = $rs->fields('sales_rs');   
		$data[$rs->fields('bphid')][$myrow]['cost_jp'] = $rs->fields('cost_jp');     
        
		$myrow++;
		
        $rs->MoveNext();
      }
    }     
    
	//$this->myprint_r($data);
    
    //masukkan data ke session (temporary)
    $this->S['item_data'] = $data; 
	 
    $cost_drTot = 0; 
    $cost_jpTot = 0; 
    $cost_otherTot = 0; 
    $sales_rsTot = 0; 
    $tot_sales_rs_ori = 0;
    $IdArray = 0;
    foreach($data as $k=>$l)
    {   
      if($k == 4.1)
	$group = 'Patologi Anatomi';
      else if($k == 9)
        $group = 'Operasi (KAMAR)';
      elseif($k == 10)
        $group = 'Operasi (Operator)';
      elseif($k == 10.1)
        $group = 'Operasi (Operator Asisten)';
      elseif($k == 10.2)
        $group = 'Operasi (Resusitasi)';
      elseif($k == 10.3)
        $group = 'Operasi (Asisten Instrumen)';
      elseif($k == 10.4)
        $group = 'Operasi (Paramedis)';
      elseif($k == 11)
        $group = 'Operasi (ANASHTESI)';
      elseif($k == 11.1)
        $group = 'Operasi (ANASHTESI Asisten)';
      elseif($k == 12)
        $group = 'Operasi (Alat)';
        
        
      elseif($k == 14.1)
        $group = 'Anastesi di Kamar Bersalin';
      elseif($k == 14.1)
        $group = 'Anastesi di Kamar Bersalin';
      elseif($k == 14.1)
        $group = 'Anastesi di Kamar Bersalin';
      elseif($k == 14.1)
        $group = 'Anastesi di Kamar Bersalin';
      elseif($k == 14.2)
        $group = 'Pediatric di Kamar Bersalin';
      elseif($k == 14.3)
        $group = 'Kamar Bersalin';
      elseif($k == 14.4)
        $group = 'Kamar Observasi';

      elseif($k == 7.1)
        $group = 'Kamar Bayi';

      else
        $group = $base->dbgetone("Select hdrname from bill_patient_header where bphid = ".$k);
        
      $group = str_replace('Biaya ','',$group);
      $group = str_replace('Jasa ','',$group);    
      $tpl->assignDynamic('row',array(
          'SUBTITLE'    => strtoupper($group),
      ));

      $no = 0;

      $sql_cb = "select ttname, ttid from tariff_type";
      $rs_cb = $base->dbquery($sql_cb);

      if(is_array($l))
      {
		 // $this->myprint_r($l);
      	//$base->db->debug = true;
		  
        foreach($l as $xx=>$zz)
        {		 
          $no++;  
          
          if( $zz['item_id'] != '' || $zz['item_id'] == '0')
          { 

          	$ttid = $zz['ttid'] == '' ? 1 : $zz['ttid'];

          	// tarif real			
			$tarif_real = $this->_tarif_real_detail($base, $k, $zz['item_id'], $fgid, $hcid, $ttid, $periode_id);

			$real_cost 	= $tarif_real['cost_dr'];
			$real_rs 	= $tarif_real['sales_rs'];
			$real_jp 	= $tarif_real['cost_jp'];

            $real_cost_dr = '<input name="real_cost_dr['.$IdArray.']" id="real_cost_dr['.$IdArray.']" size="14" value="'.$real_cost.'" readonly="readonly" style="text-align:right"  />';
        	$real_sales_rs = '<input name="real_sales_rs['.$IdArray.']" id="real_sales_rs['.$IdArray.']" size="14" value="'.$real_rs.'" readonly="readonly" style="text-align:right"  />';
			$real_cost_jp = '<input name="real_cost_jp['.$IdArray.']" id="real_cost_jp['.$IdArray.']" size="14" value="'.$real_jp.'" readonly="readonly" style="text-align:right"  />';
        	
			$jumlah = (($zz['jumlah']) ? $zz['jumlah'] : 1);
		
			$satuan_pakai = 'kali';
            
            // untuk option satuan quota
            $satquota ='<select name="satquota['.$IdArray.']" id="satquota['.$IdArray.']" class="textbox" onchange="MenghitungTotal();">';
			$satquota .= '<option value="r" '.(($zz['satuan_quota']=='h') ? '' : 'SELECTED').' >Per Perawatan</option>';
			$satquota .= '<option value="h" '.(($zz['satuan_quota']=='h') ? 'SELECTED' : '').' >Per Hari</option>';
            $satquota .='</select>';
			
			$cost_dr = (($zz['cost_dr']) ? $zz['cost_dr'] : 0);
			$sales_rs = (($zz['sales_rs']) ? $zz['sales_rs'] : 0);
			$cost_jp = (($zz['cost_jp']) ? $zz['cost_jp'] : 0);
						
			$inp_tarif = ' <input name="cost_dr['.$IdArray.']" id="cost_dr['.$IdArray.']" size="14" value="'.$cost_dr.'" onKeyUp="cekcostdr('.$IdArray.');MenghitungTotal();" ondblclick="samakan(\'cost_dr\','.$IdArray.');" style="text-align:right" /> ';			
			$tarif_rs = ' <input name="sales_rs['.$IdArray.']" id="sales_rs['.$IdArray.']" size="14" value="'.$sales_rs.'" onKeyUp="ceksales('.$IdArray.');MenghitungTotal();" ondblclick="samakan(\'sales_rs\','.$IdArray.');" style="text-align:right" /> ';
			$tarif_jp = ' <input name="cost_jp['.$IdArray.']" id="cost_jp['.$IdArray.']" size="14" value="'.$cost_jp.'" onKeyUp="cekcostjp('.$IdArray.');MenghitungTotal();" ondblclick="samakan(\'cost_jp\','.$IdArray.');" style="text-align:right" /> ';			
			
			// hitung summary total
			if($zz['satuan_quota']=='h')
				$pengali_rawat = $lama_rawat;
			else
				$pengali_rawat = 1;	

			$realcost_drTot 	+= $real_cost * $jumlah * $pengali_rawat;
			$tot_sales_rs_ori 	+= $real_rs * $jumlah * $pengali_rawat;
			$realcost_jpTot 	+= $real_jp * $jumlah * $pengali_rawat;		

			$cost_drTot 		+= $cost_dr * $jumlah * $pengali_rawat;
			$sales_rsTot 		+= $sales_rs * $jumlah * $pengali_rawat;
			$cost_jpTot 		+= $cost_jp * $jumlah * $pengali_rawat;	
			            
			$cmbtipetarif = '';
			if(!in_array($k, $no_ttid))
			{
	            $rs_cb->movefirst();
				$cmbtipetarif = $rs_cb->getmenu2('ttid['.$IdArray.']',$ttid,false,false,0,'id="ttid['.$IdArray.']" class="textbox" onchange="get_tarif('.$IdArray.');"');
			}

            $tpl2->assignDynamic('riw',array(
                  'VNO'			=> $no,
                  'VBPHID'		=> '<input name="bphid['.$IdArray.']" type="hidden" id="bphid['.$IdArray.']" size="5" value="'.$k.'" />',
				  'VPTSID'		=> '<input name="ptsid['.$IdArray.']" type="hidden" id="ptsid['.$IdArray.']" size="5" value="'.$zz['ptsid'].'" />',
                  'KOMPONEN'	=> $zz['item_text'],
                  'VKOMPONEN'	=> '<input name="item_text['.$IdArray.']" type="hidden" id="item_text['.$IdArray.']" size="5" value="'.$zz['item_text'].'" />',
                  'VPRDID'		=> '<input name="prdid['.$IdArray.']" type="hidden" id="prdid['.$IdArray.']" size="5" value="'.$zz['prdid'].'" />',
                  'VITEM_ID'	=> '<input name="item_id['.$IdArray.']" type="hidden" id="item_id['.$IdArray.']" size="5" value="'.$zz['item_id'].'" align="right" />',

                  'CMBTIPETARIF'	=> $cmbtipetarif,

                  'VREALCOSTDR'  => $real_cost_dr,
                  'VTARIF'		=> $inp_tarif,
                  'VJUMLAH'		=> '<input name="jumlah['.$IdArray.']" id="jumlah['.$IdArray.']" size="3" class="textbox" value="'.(($zz['jumlah']) ? $zz['jumlah'] : 1).'" onKeyUp="MenghitungTotal();" align="right" />',
                  'VSATUAN'		=> $satuan_pakai,
                  'VQUOTA'		=> '<input name="quota['.$IdArray.']" id="quota['.$IdArray.']" size="3" type="hidden" value="'.(($zz['quota']) ? $zz['quota'] : 1).'" onKeyUp="MenghitungTotal();" />', 
                  'VSATQUOTA' => $satquota,           
                  'VHAPUS'   => '',
                  'VREAL_SHARERS' => $real_sales_rs,
                  'VTARIF_RS'	=> $tarif_rs,
				  'VREAL_SHAREJP' => $real_cost_jp,
                  'VTARIF_JP'	=> $tarif_jp
            ));     
            
            $IdArray++;
          } 
          else
          {
            $tpl2->assignDynamic('riw',array(
                  'VNO'         => '',
                  'VBPHID'      => '',
				  'VPTSID'		=> '',
                  'VIDARRAY'    => '',
                  'KOMPONEN'    => '',
                  'VKOMPONEN'   => '',
                  'VPRDID'      => '',
                  'VITEM_ID'    => '',
                  'CMBTIPETARIF'	=> '',
                  'VREALCOSTDR' => '',
                  'VTARIF'      => '',
                  'VJUMLAH'     => '',
                  'VSATUAN'     => '',
                  'VQUOTA'      => '',
                  'VSATQUOTA'   => '',      
                  'VHAPUS'      => '',
                  'VREAL_SHARERS' => '',
                  'VTARIF_RS'	=> '',
				  'VREAL_SHAREJP' => '',
                  'VTARIF_JP'	=> ''
            ));   
          }
          $tpl2->parseConcatDynamic('riw');
        }   
      }
      else
      {
        $tpl2->assignDynamic('riw',array(
              'VNO'         => '',
              'VBPHID'      => '',
              'VIDARRAY'    =>  '',
              'KOMPONEN'    => '',
              'VKOMPONEN'   => '',
              'VPRDID'      => '',
              'VITEM_ID'    => '',
              'CMBTIPETARIF'	=> '',
              'VREALCOSTDR'     => '',
              'VTARIF'   => '',
              'VJUMLAH'     => '',
              'VSATUAN'     => '',
              'VQUOTA'      => '',
              'VSATQUOTA'   => '',      
              'VHAPUS'      => '',
        ));   
        $tpl2->parseConcatDynamic('riw');
      }
      
      $obatpaket="";
      if ($k=='16')
      {
        $obatpaket ='<a href="index.php?mod=resep_pasien_noheader&cmd=template_resep" onclick="NewWindow(this.href,\'paket\',\'1000\',\'600\',\'yes\');return false;"><img src="images/icons/resep_op.png" border="0" width="16" heigth="16" /></a>';
      } 
      
      $tpl->assignDynamic('row',array(
          'VADD'      => '<a href="?mod=paket_rawat_add&cmd=paket_add_detail&fgid='.$fgid.'&hcid='.$hcid.'&bphid='.$k.'&prid='.$prid.'&umum='.$umum.'&'.MYSID.'"  onclick="NewWindow(this.href,\'paket\',\'1000\',\'600\',\'yes\');return false;"><img src="images/icon/show-calendar.gif" border="0" width="16" heigth="16" /></a> '.$obatpaket,
      ));
      
      $tpl->parseConcatDynamic('row');
      $tpl3->emptyParsedPage();
    }
      
    $totrealTarif =  '<input name="realcost_drTot" id="realcost_drTot" size="14" value="'.$realcost_drTot.'" readonly="readonly" style="text-align:right;" /> ';
    $totTarif =  '<input name="cost_drTot" id="cost_drTot" size="14" value="'.$cost_drTot.'" style="text-align:right" /> ';  
    $totsalesTarif =  '<input name="sales_rsTot" id="sales_rsTot" size="14" value="'.$sales_rsTot.'" style="text-align:right" /> ';  
    $vtot_sales_rs_ori = '<input name="tot_sales_rs_ori" id="tot_sales_rs_ori" size="14" value="'.$tot_sales_rs_ori.'" readonly="readonly" style="text-align:right" /> ';  
	$totrealTarif_jp =  '<input name="realcost_jpTot" id="realcost_jpTot" size="14" value="'.$realcost_jpTot.'" readonly="readonly" style="text-align:right;" /> ';
    $totTarif_jp =  '<input name="cost_jpTot" id="cost_jpTot" size="14" value="'.$cost_jpTot.'" style="text-align:right" /> ';  

    $tpl->assign(array(
      'VTOTREALTARIF'   =>  $totrealTarif,
      'VTOTTARIF'   =>  $totTarif,
      'VTOT_SALES_TARIF'   =>  $totsalesTarif,
      'VTOT_SALES_RS_ORI'   =>  $vtot_sales_rs_ori,
	  'VTOTREALTARIF_JP'   =>  $totrealTarif_jp,
      'VTOTTARIF_JP'   =>  $totTarif_jp,
      'TOTAL'       =>  $base->getLang('Total'),
      'VTOTARRAY'   =>  '<input name="totArray" type="hidden" id="totArray" size="5" value="'.$IdArray.'" />',
      //'NONE'        =>  ($umum=='t') ? '' : 'none',
    ));
    
    $this->tpl = $tpl;    
  } /*}}}*/
	
	// mengedit tarif
	function sub_get_tarif_detail($base)
	{
		$bphid = $this->get_var('bphid');
		$base_id = $this->get_var('base_id');
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
		$ttid = $this->get_var('ttid');
		$periode_id = $this->get_var('periode_id');

      	// tarif real			
		$tarif_real = $this->_tarif_real_detail($base, $bphid, $base_id, $fgid, $hcid, $ttid, $periode_id);

		$real_cost 	= $tarif_real['cost_dr'];
		$real_rs 	= $tarif_real['sales_rs'];
		$real_jp 	= $tarif_real['cost_jp'];

		die(json_encode($real_cost.'::'.$real_rs.'::'.$real_jp));		
	}/*{{{*/	

	// tarif real detail paket
	function _tarif_real_detail($base, $bphid, $base_id, $fgid, $hcid, $ttid, $periode_id) /*{{{*/
	{
        // cek tarif normal			
        if($bphid==1)
			$sql_cek = "SELECT 0 as cost_dr, tarif as sales_rs, 0 as cost_jp
						FROM tarif_statis_group 
						WHERE tsid = ".$base_id." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
        if($bphid==2)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp
						FROM equipment_tarif 
						WHERE eqid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM equipment_tarif WHERE eqid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==3)
			$sql_cek = "SELECT cost_dr , (sales_rs - cost_jp - sales_bahp - cost_other) as sales_rs , cost_jp
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM poly_tdk_tarif WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==4 || $bphid == 4.1)
			$sql_cek = "SELECT cost_dr , sales_rs, cost_jp
						FROM laboratory_tarif 
						WHERE lpid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
			//$sql_cek = "SELECT cost_dr, sales_rs FROM laboratory_tarif WHERE lpid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==5)
			$sql_cek = "SELECT cost_dr ,sales_rs, cost_jp
						FROM radiologi_tarif 
						WHERE rsid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
		
	        if($bphid==53)
			$sql_cek = "SELECT cost_dr ,sales_rs, cost_jp
						FROM radio_therapy_tarif 
						WHERE rtsid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
		
		//$sql_cek = "SELECT cost_dr, sales_rs FROM radiologi_tarif WHERE rsid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==7)
			$sql_cek = "SELECT 0 AS cost_dr, tarif AS sales_rs, cost_jp
						FROM hotel_tarif 
						WHERE hcid = ".$base_id." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (tarif) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
        if($bphid==7.1) // kamar bayi
        {
  			$cek_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");
  			if($cek_kamar_bayi==2) // persentase
  			{
  				$persen_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_use_mom_class'");
  				$persen_kamar_bayi = (int)$persen_kamar_bayi;

  				if($persen_kamar_bayi=='' || $persen_kamar_bayi > 100)
  					$persen_kamar_bayi = 0;

				$sql_cek = "SELECT 0 AS cost_dr, (tarif * (".$persen_kamar_bayi." / 100)) AS sales_rs
							FROM hotel_tarif 
							WHERE hcid = ".$base_id." AND fgid = ".$fgid." AND 
									periode_id <= '".$periode_id."' AND is_active ='t' AND (tarif) > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
			}
  			if($cek_kamar_bayi==3) // persentase
  			{
				$sql_cek = "SELECT 0 AS cost_dr, tarif_bayi AS sales_rs, 0 as cost_jp
							FROM hotel_tarif 
							WHERE hcid = ".$base_id." AND fgid = ".$fgid." AND 
									periode_id <= '".$periode_id."' AND is_active ='t' AND (tarif_bayi) > 0 
							ORDER BY periode_start DESC 
							LIMIT 1";
  			}
        }
        if($bphid==8)
			$sql_cek = "SELECT tarif_khusus AS cost_dr, tarif_khusus_p AS sales_rs, 0 as cost_jp
						FROM doctor_tarif_visite a
							JOIN person b ON a.pid = b.pid 
						WHERE b.ptvid = ".$base_id." AND hcid = ".$hcid." AND a.fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (tarif_khusus + tarif_khusus_p) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT tarif_khusus AS cost_dr, tarif_khusus_p AS sales_rs FROM doctor_tarif_visite WHERE pid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
          
        if($bphid==9)
			$sql_cek = "SELECT 0 as cost_dr ,tarif_kamar as sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (tarif_kamar) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
						
        if($bphid==10)
			$sql_cek = "SELECT cost_dr ,sales_rs, cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr+sales_rs) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==10.1)
			$sql_cek = "SELECT cost_dr_ass AS cost_dr, sales_rs_ass AS sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr_ass+sales_rs_ass) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr_ass AS cost_dr, sales_rs_ass AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==10.2)
			$sql_cek = "SELECT cost_dr_res AS cost_dr, sales_rs_res AS sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr_res+sales_rs_res) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr_res AS cost_dr, sales_rs_res AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==10.3)
			$sql_cek = "SELECT cost_dr5 AS cost_dr, sales_rs5 AS sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr5+sales_rs5) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
         // $sql_cek = "SELECT cost_dr1 AS cost_dr, sales_rs1 AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==10.4)
			$sql_cek = "SELECT cost_dr4 AS cost_dr, sales_rs4 AS sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr4+sales_rs4) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr2 AS cost_dr, sales_rs2 AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
          
        if($bphid==11)
			$sql_cek = "SELECT cost_dr_anas AS cost_dr, sales_rs_anas AS sales_rs, cost_jp_anas as cost_jp 
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr_anas+sales_rs_anas) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr_anas AS cost_dr, sales_rs_anas AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==11.1)
			$sql_cek = "SELECT cost_dr_ass_anas AS cost_dr, sales_rs_ass_anas AS sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr_ass_anas+sales_rs_ass_anas) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr_ass_anas AS cost_dr, sales_rs_ass_anas AS sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
          
        if($bphid==12)
			$sql_cek = "SELECT cost_dr_alat AS cost_dr, sales_rs_alat As sales_rs, 0 as cost_jp
						FROM or_tarif_standard 
						WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND (cost_dr_alat+sales_rs_alat) > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr_alat AS cost_dr, sales_rs_alat As sales_rs FROM or_tarif_standard WHERE otdkid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==14)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp  
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM poly_tdk_tarif WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==14.1)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp  
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM poly_tdk_tarif WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;
        if($bphid==14.2)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp  
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
          //$sql_cek = "SELECT cost_dr, sales_rs FROM poly_tdk_tarif WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid;	
        if($bphid==14.3)
			$sql_cek = "SELECT 0 as cost_dr, tarif as sales_rs  , 0 as cost_jp
						FROM ob_room_tarif 
						WHERE obrid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";		
        if($bphid==14.4)
			$sql_cek = "SELECT 0 as cost_dr, tarif as sales_rs, 0 as cost_jp  
						FROM ob_room_tarif 
						WHERE obrid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";	
							  
        if($bphid==16 || $bphid==43) // obat dan item non medis
			$sql_cek = "SELECT 0 as cost_dr, a.selling as sales_rs , 0 as cost_jp  
						FROM mst_harga_perusahaan a, mst_barang b 
						WHERE a.kode_brg = b.kode_brg AND b.mbid = ".$base_id." AND a.hcid = ".$hcid." AND a.fgid = ".$fgid." AND 
								a.periode_id <= '".$periode_id."' AND a.is_active ='t' AND a.selling > 0 
						ORDER BY a.periode_start DESC 
						LIMIT 1";
							  
        if($bphid==42)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";	
						  
        if($bphid==48)
			$sql_cek = "SELECT cost_dr, sales_rs, cost_jp  
						FROM poly_tdk_tarif 
						WHERE ptiid = ".$base_id." AND hcid = ".$hcid." AND fgid = ".$fgid." AND ttid = ".$ttid." AND 
								periode_id <= '".$periode_id."' AND is_active ='t' AND tarif_tdk > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";

		if($sql_cek!='')
			$rs = $base->dbquery($sql_cek);

		$data = array();
		$data['cost_dr'] 	= $rs->fields['cost_dr'];
		$data['sales_rs'] 	= $rs->fields['sales_rs'];
		$data['cost_jp'] 	= $rs->fields['cost_jp'];
		$data['tarif']		= $rs->fields['cost_dr'] + $rs->fields['sales_rs'] + $rs->fields['cost_jp'];

		return $data;
	}

	//menampilkan form detail
	function sub_paket_detail_20180430($base) /*{{{*/
	{		
	//	$base->db->debug = true;
		$tpl = $base->_get_tpl("paket_rawat_detail.html");
		$tpl2 =& $tpl->defineDynamicBlock("row");
		$tpl3 =& $tpl2->defineDynamicBlock("riw");
		
		$prid = $this->get_var('prid');
		$disp_item = $this->get_var('disp_item');
		$hcid = $this->get_var('hcid',0);
		$fgid = $this->get_var('fgid',1);
		$umum = $this->get_var('umum','f');
		if($umum=='f') $fgid=3;
		
		$nama_paket = $base->dbgetone("select UPPER(paket_nama) from paket_rawat where prid = ".$prid);
		
		if($umum =='t')
		{
			//$colmerge = 2;
			$coltitle = '';
		}
		else
		{
			//$colmerge = 2;
			$coltitle = '';
		}
		
		// combo group dan kelas
		$sql_cb = "select fgname,fgid from firm_group ".(($fgid==3) ? 'where fgid = 3' : 'where fgid <> 3')." order by fgid";
		$rs_cb = $base->dbquery($sql_cb);
		$cmbfg = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=paket_rawat&cmd=paket_detail&prid='.$prid.'&umum='.$umum.'&fgid=\'+document.getElementById(\'fgid\').value+\'&hcid=\'+document.getElementById(\'hcid\').value+\'&disp_item=false&'.MYSID.'\')" ');		
							
		$sql_cb = "select class_name,hcid from hotel_class order by urutan";
		$rs_cb = $base->dbquery($sql_cb);
		$onchange = " window.location.replace('?mod=paket_rawat&cmd=paket_detail&fgid='+document.getElementById('fgid').value+'&hcid='+this.value+'&umum=".$umum."&prid=".$prid."&disp_item=false'); ";
		$cmb = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'id="hcid" class="textbox" onchange="'.$onchange.'"');	
		
		$tpl->Assign(array(
			'FIRM GROUP' 	=> $base->getLang('GRUP PERUSAHAAN'),
			'CMBFG'			=> $cmbfg,
			'cmb_kelas'		=>	$cmb,
		));
		
		// ambil dari tarif lain
		
		$vget_hcid = $this->get_var('vget_hcid');
		$vget_fgid = $this->get_var('vget_fgid');
		
		$vget_sql_cb = "select fgname,fgid from firm_group ".(($fgid==3) ? 'where fgid = 3' : 'where fgid <> 3')." order by fgid";
		$vget_rs_cb = $base->dbquery($vget_sql_cb);
		$vget_cmbfg = $vget_rs_cb->getmenu2('vget_fgid',$vget_fgid,true,false,0,'id="vget_fgid" class="textbox"');		
							
		$vget_sql_cb = "select class_name,hcid from hotel_class order by urutan";
		$vget_rs_cb = $base->dbquery($vget_sql_cb);
		$vget_cmb = $vget_rs_cb->getmenu2('vget_hcid',$vget_hcid,true,false,0,'id="vget_hcid" class="textbox" ');		
					
		$tpl->Assign(array(			
			'DISP_FORM_GET'	=> ($vget_fgid!='') ? '' : 'none',
			'DISP_BTN_GET'	=> ($vget_fgid!='') ? '' : 'none',
			'Ambil dari group dan kelas'	=> ($vget_fgid!='') ? "Close" : $base->getLang("Ambil detail dari group dan kelas lain"),
			'VGETCMBFG'						=> $vget_cmbfg,
			'VGETcmb_kelas'					=>	$vget_cmb,
			'Ambil'							=> $base->getLang("Ambil"),
		));
			
		$tpl->Assign(array(
			'VPRID'	=> $prid,
			'TITLE'	=> $base->getLang("DETAIL PAKET : ".$nama_paket),
			'VCOLMERGE'	=> $colmerge,
			'COLTITLE'	=> $coltitle,
			'VUMUM'	=> $umum,
			'FGID'	=> $fgid,
			'HCID'	=> $hcid,
			'SID'	=> MYSID,	
		));
					
		if($disp_item=='true')	// untuk form yang sudah di tambah atau dikurangi
		{				
			$data = $_SESSION['item_data'];	
				
			//	$this->myprint_r($data);
			//print_r('<pre>');
			//print_r($_SESSION['item_data']);
			//print_r('</pre>');
			//die();					
			$sql = "select b.bphid::numeric as bphid
					from bill_patient_header b
					where b.bphid IN (1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 16)
					UNION
					select 14.1 as bphid
					UNION
					select 14.2 as bphid
					UNION
					select 14.3 as bphid
					UNION
					select 14.4 as bphid
					"; 
			//echo $sql;
			$rs = $base->dbquery($sql);
				
			while(!$rs->EOF)
			{
				$item_bph = $data[$rs->fields('bphid')];
				if($item_bph)
				{
					foreach($item_bph as $ii=>$kk)  // untuk setiap item di session 
					{
						//echo $ii.'<br>';
						if($ii)
						{									
							// cek attribut dari database
							$sql = "select prdid, pakai, satuan_pakai, quota, satuan_quota 
											, cost_dr, cost_jp, cost_other, sales_rs,
						  					ptsid
									 from paket_rawat_detail 
									 where prid = ".$prid." and
												 bphid = ".$rs->fields('bphid')." and
												 item_id = ".$kk['item_id']." and
												 hcid = ".$hcid." and
												 fgid = ".$fgid;
							$rs_det_i  = $base->dbquery($sql);
															
							$data[$rs->fields('bphid')][$ii]['item_text'] = $kk['item_text'];
							$data[$rs->fields('bphid')][$ii]['item_id'] = $ii;					
							$data[$rs->fields('bphid')][$ii]['ptsid'] = $kk['ptsid'];	
							$data[$rs->fields('bphid')][$ii]['prdid'] = $rs_det_i->fields('prdid');				
							$data[$rs->fields('bphid')][$ii]['jumlah'] 			= $rs_det_i->fields('pakai');
							$data[$rs->fields('bphid')][$ii]['satuan_pakai'] = $rs_det_i->fields('satuan_pakai');
							$data[$rs->fields('bphid')][$ii]['quota'] 				= $rs_det_i->fields('quota');
							$data[$rs->fields('bphid')][$ii]['satuan_quota'] = $rs_det_i->fields('satuan_quota');	
							
							$data[$rs->fields('bphid')][$ii]['cost_dr'] = $rs_det_i->fields('cost_dr');	
							$data[$rs->fields('bphid')][$ii]['cost_jp'] = $rs_det_i->fields('cost_jp');	
							$data[$rs->fields('bphid')][$ii]['cost_other'] = $rs_det_i->fields('cost_other');	
							$data[$rs->fields('bphid')][$ii]['sales_rs'] = $rs_det_i->fields('sales_rs');	
						}				
					}
				}
				$rs->movenext();
			}											 
		}
		else    // untuk form yang baru di buka
		{			
			if($vget_fgid!='') $fgid = $vget_fgid;
			if($vget_hcid!='') $hcid = $vget_hcid;
		
			$sql = "select b.bphid,
						   ".(($vget_hcid!='') ? "null as prdid" : "a.prdid").",
						   a.item_id,
						   a.item_text,
						   a.pakai,
						   a.satuan_pakai,
						   a.quota,
						   a.satuan_quota,
						   a.cost_dr,
						   a.cost_jp,
						   a.cost_other,
						   a.sales_rs,
						   a.hcid,
						   a.ptsid
					from (  select b.bphid::numeric as bphid
							from bill_patient_header b
							where b.bphid IN (1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 14, 16)
							UNION
							select 14.1 as bphid
							UNION
							select 14.2 as bphid
							UNION
							select 14.3 as bphid
							UNION
							select 14.4 as bphid
						 ) b left join paket_rawat_detail a on a.bphid = b.bphid and a.prid = ".$prid." and a.hcid = ".$hcid." and a.fgid = ".$fgid."
					where b.bphid IN(1,2,3,4,5,7,8,9,10,11,12,14,14.1,14.2,14.3,14.4,16)
					order by b.bphid,a.item_text"; 
			$rs = $base->dbquery($sql);
						
			$data = array();
			//$item = array();
						
			while(!$rs->EOF) 
			{ 									
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['item_text'] = $rs->fields('item_text');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['item_id'] = $rs->fields('item_id');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['ptsid'] = $rs->fields('ptsid');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['prdid'] = $rs->fields('prdid');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['jumlah'] = $rs->fields('pakai');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['satuan_pakai'] = $rs->fields('satuan_pakai');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['quota'] = $rs->fields('quota');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['satuan_quota'] = $rs->fields('satuan_quota');
				
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_dr'] = $rs->fields('cost_dr');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_jp'] = $rs->fields('cost_jp');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_other'] = $rs->fields('cost_other');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['sales_rs'] = $rs->fields('sales_rs');				
				
				$rs->MoveNext();
			}
		}			
		
		//echo '<pre>';
		//print_r($data);
		//echo '</pre>';
		
		//masukkan data ke session (temporary)
		$_SESSION['item_data'] = $data;			
		
		$cost_drTot = 0; 
		$cost_jpTot = 0; 
		$cost_otherTot = 0; 
		$sales_rsTot = 0; 
		$IdArray = 0;
	//	$this->myprint_r($data);
		foreach($data as $k=>$l)
		{		
					
			if($k == 14.1)
				$group = 'Anastesi di Kamar Bersalin';
			elseif($k == 14.2)
				$group = 'Pediatric di Kamar Bersalin';
			elseif($k == 14.3)
				$group = 'Kamar Bersalin';
			elseif($k == 14.4)
				$group = 'Kamar Observasi';
			else
				$group = $base->dbgetone("Select hdrname from bill_patient_header where bphid = ".$k);
				
			$group = str_replace('Biaya ','',$group);
			$group = str_replace('Jasa ','',$group);		
			$tpl->assignDynamic('row',array(
					'SUBTITLE'		=> strtoupper($group),
			));
			$no = 0;
			if(is_array($l))
			{
				foreach($l as $xx=>$zz)
				{
					$no++;	
					
					if( $xx != '' || $xx == '0')
					{		
						$sql_cek = '';	
						$real_cost_dr = '';
						// cek tarif normal
						if($k==2)
							$sql_cek = "SELECT cost_dr 
										FROM equipment_tarif 
										WHERE eqid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif_khusus > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==3)
							$sql_cek = "SELECT cost_dr 
										FROM poly_tdk_tarif 
										WHERE ptiid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==4)
							$sql_cek = "SELECT cost_dr 
										FROM laboratory_tarif 
										WHERE lpid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==5)
							$sql_cek = "SELECT cost_dr 
										FROM radiologi_tarif 
										WHERE rsid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif_khusus > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						  if($k==53)
                                                        $sql_cek = "SELECT cost_dr
                                                                                FROM radio_therapy_tarif
                                                                                WHERE rsid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND
                                                                                                periode_start <= now() AND tarif_khusus > 0
                                                                                ORDER BY periode_start DESC
                                                                                LIMIT 1";
						if($k==8)
							$sql_cek = "SELECT tarif_khusus 
										FROM doctor_tarif_visite 
										WHERE pid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND (tarif_khusus + tarif_khusus_p) > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==10)
							$sql_cek = "SELECT cost_dr 
										FROM or_tarif_standard 
										WHERE otdkid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND (cost_dr+sales_rs) > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==11)
							$sql_cek = "SELECT cost_dr_anas 
										FROM or_tarif_standard 
										WHERE otdkid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND (cost_dr+sales_rs) > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==12)
							$sql_cek = "SELECT cost_dr_alat 
										FROM or_tarif_standard 
										WHERE otdkid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND (cost_dr+sales_rs) > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==14)
							$sql_cek = "SELECT cost_dr 
										FROM poly_tdk_tarif 
										WHERE ptiid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==14.1)
							$sql_cek = "SELECT cost_dr 
										FROM poly_tdk_tarif 
										WHERE ptiid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND tarif_tdk > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						if($k==14.2)
							$sql_cek = "SELECT cost_dr 
										FROM poly_tdk_tarif 
										WHERE ptiid = ".$zz['item_id']." AND hcid = ".$hcid." AND fgid = ".$fgid." AND 
												periode_start <= now() AND is_active ='t' AND (cost_dr+sales_rs) > 0 
										ORDER BY periode_start DESC 
										LIMIT 1";
						
						if($sql_cek!='')
						{
							$real_cost = $base->dbgetone($sql_cek);
							
							$realcost_drTot += $real_cost;
							
							if($real_cost==0)
								$real_cost_dr = '<input name="real_cost_dr['.$k.']['.$zz['item_id'].']" id="real_cost_dr['.$IdArray.']" size="14" value="" readonly="readonly" style="text-align:right"  />';
							else
								$real_cost_dr = '<input name="real_cost_dr['.$k.']['.$zz['item_id'].']" id="real_cost_dr['.$IdArray.']" size="14" value="'.$real_cost.'" readonly="readonly" style="text-align:right"  />';
						}
						else
						{
							$real_cost_dr = '<input name="real_cost_dr['.$k.']['.$zz['item_id'].']" id="real_cost_dr['.$IdArray.']" size="14" value="" readonly="readonly" style="text-align:right"  />';
						}
										
						// untuk option satuan_pakai
						$satuan_pakai  = '<select name="satuan_pakai['.$k.']['.$zz['item_id'].']" id="satuan_pakai['.$k.']['.$zz['item_id'].']" class="textbox">';
						$satuan_pakai .= '<option value="kali" SELECTED>kali</option>';
						$satuan_pakai .= '</select>';
						
						// untuk option satuan quota
						$satquota ='<select name="satquota['.$k.']['.$zz['item_id'].']" id="satquota['.$k.']['.$zz['item_id'].']" class="textbox">';
						if($zz['satuan_quota']=='h') 
						{
							$satquota .= '<option value="r">Perawatan</option>';
							$satquota .= '<option value="h" SELECTED >Hari</option>';
						}
						else
						{
							$satquota .= '<option value="r" SELECTED >Perawatan</option>';
							$satquota .= '<option value="h">Hari</option>';												
						}
						$satquota .='</select>';
						
						// kalau umum tampilkan taris detail
						if($umum =='t')
						{
							$inp_tarif = 
							'
							<input name="cost_dr['.$k.']['.$zz['item_id'].']" id="cost_dr['.$IdArray.']" size="14" value="'.(($zz['cost_dr']) ? $zz['cost_dr'] : 0).'" onKeyUp="cekcostdr('.$IdArray.');MenghitungTotal();" />
							';							
							
							$cost_drTot += ($zz['cost_dr']) ? $zz['cost_dr'] : 0;
							//$cost_jpTot += ($zz['cost_jp']) ? $zz['cost_jp'] : 0;
							//$cost_otherTot += ($zz['cost_other']) ? $zz['cost_other'] : 0;
							//$sales_rsTot += ($zz['sales_rs']) ? $zz['sales_rs'] : 0;
						}
						else // kalau askes tarif di tutup, ambil tarif dari skb masing2 master tarif
						{
							$inp_tarif = "";
						}
						
						//khusus untuk tindakan (matrix)
						$ptsid = '<input name="ptsid['.$k.']['.$zz['item_id'].']" type="hidden" id="ptsid['.$k.']['.$zz['item_id'].']" value="'.$zz['ptsid'].'" />';
									
						$tpl2->assignDynamic('riw',array(
									'VNO'	     => $no,
									'VBPHID' 		=> '<input name="bphid['.$zz['item_id'].']" type="hidden" id="bphid['.$zz['item_id'].']" size="5" value="'.$k.'" />',
									'VIDARRAY'	=> '<input name="idArray['.$k.']['.$IdArray.']" type="hidden" id="idArray['.$k.']['.$IdArray.']" size="5" value="'.$zz['item_id'].'" />',
									'KOMPONEN' => $zz['item_text'].$ptsid,
									'VKOMPONEN' => '<input name="item_text['.$k.']['.$zz['item_id'].']" type="hidden" id="item_text['.$k.']['.$zz['item_id'].']" size="5" value="'.$zz['item_text'].'" />',
									'VPRDID'	 => '<input name="prdid['.$k.']['.$zz['item_id'].']" type="hidden" id="prdid['.$k.']['.$zz['item_id'].']" size="5" value="'.$zz['prdid'].'" />',
									'VITEM_ID' => '<input name="item_id['.$k.']['.$zz['item_id'].']" type="hidden" id="item_id['.$k.']['.$zz['item_id'].']" size="5" value="'.$zz['item_id'].'" align="right" />',
									'VREALCOSTDR'	 => $real_cost_dr,
									'VTARIF'	 => $inp_tarif,
									'VJUMLAH'	 => '<input name="jumlah['.$k.']['.$zz['item_id'].']" id="jumlah['.$k.']['.$zz['item_id'].']" size="3" class="textbox" value="'.(($zz['jumlah']) ? $zz['jumlah'] : 1).'" align="right" />',
									'VSATUAN'	 => $satuan_pakai,
									'VQUOTA'	 => '<input name="quota['.$k.']['.$zz['item_id'].']" id="quota['.$k.']['.$zz['item_id'].']" size="3" class="textbox" value="'.(($zz['quota']) ? $zz['quota'] : 1).'" />',	
									'VSATQUOTA'	=> $satquota,						
									'VHAPUS'   => '',
						));			
						
						$IdArray++;
					}	
					else
					{
						$tpl2->assignDynamic('riw',array(
									'VNO'	    		=> '',
									'VBPHID'	  	=> '',
									'VIDARRAY'		=>	'',
									'KOMPONEN'	  => '',
									'VKOMPONEN'		=> '',
									'VPRDID'	 		=> '',
									'VITEM_ID' 		=> '',
									'VREALCOSTDR'	 		=> '',
									'VTARIF'	 		=> '',
									'VJUMLAH'	    => '',
									'VSATUAN'	    => '',
									'VQUOTA'	    => '',
									'VSATQUOTA'		=> '',			
									'VHAPUS'   		=> '',
						));		
					}
					$tpl2->parseConcatDynamic('riw');
				}		
			}
			else
			{
				$tpl2->assignDynamic('riw',array(
							'VNO'	    		=> '',
							'VBPHID'	  	=> '',
							'VIDARRAY'		=>	'',
							'KOMPONEN'	  => '',
							'VKOMPONEN'		=> '',
							'VPRDID'	 		=> '',
							'VITEM_ID' 		=> '',
							'VREALCOSTDR'	 		=> '',
							'VTARIF'	 => '',
							'VJUMLAH'	    => '',
							'VSATUAN'	    => '',
							'VQUOTA'	    => '',
							'VSATQUOTA'		=> '',			
							'VHAPUS'   		=> '',
				));		
				$tpl2->parseConcatDynamic('riw');
			}
						
			$tpl->assignDynamic('row',array(
					'VADD'   		=> '<a href="?mod=paket_rawat_add&cmd=paket_add_detail&fgid='.$fgid.'&hcid='.$hcid.'&bphid='.$k.'&prid='.$prid.'&umum='.$umum.'&'.MYSID.'"  onclick="NewWindow(this.href,\'paket\',\'1000\',\'600\',\'yes\');return false;"><img src="images/icon/show-calendar.gif" border="0" width="16" heigth="16" /></a>',
			));
			
			$tpl->parseConcatDynamic('row');
			$tpl3->emptyParsedPage();
		}
			
		$totrealTarif =  '<input name="realcost_drTot" id="realcost_drTot" size="14" value="'.$realcost_drTot.'" readonly="readonly" style="text-align:right;" /> ';
		$totTarif =  '<input name="cost_drTot" id="cost_drTot" size="14" value="'.$cost_drTot.'" /> ';	
						
		$tpl->assign(array(
			'VTOTREALTARIF'		=>	$totrealTarif,
			'VTOTTARIF'		=>	$totTarif,
			'TOTAL'				=>	$base->getLang('Total'),
			'VTOTARRAY'		=>	'<input name="totArray" type="hidden" id="totArray" size="5" value="'.$IdArray.'" />',
			'NONE'				=>	($umum=='t') ? '' : 'none',
		));
		
		$this->tpl = $tpl;		
	} /*}}}*/
	
	//menampilkan form detail
	function sub_paket_detail_old($base) /*{{{*/
	{		
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("paket_rawat_detail.html");
		$tpl2 =& $tpl->defineDynamicBlock("row");
		$tpl3 =& $tpl2->defineDynamicBlock("riw");
		
		$prid = $this->get_var('prid');
		$disp_item = $this->get_var('disp_item');
		$umum = $this->get_var('umum','f');
		
		$nama_paket = $base->dbgetone("select UPPER(paket_nama) from paket_rawat where prid = ".$prid);
		
		if($umum =='t')
		{
			$colmerge = 2;
			$coltitle = '<th>Cost DR </th>
						 <th style="display:none">Cost JP </th>
						 <th style="display:none">	Cost Other </th>
						 <th style="display:none"> Share RS </th>
						 <th colspan="4">QTY </th>';
		}
		else
		{
			$colmerge = 6;
			$coltitle = '';
		}
						
		$tpl->Assign(array(
			'VPRID'	=> $prid,
			'TITLE'	=> $base->getLang("DETAIL PAKET : ".$nama_paket),
			'VCOLMERGE'	=> $colmerge,
			'COLTITLE'	=> $coltitle,
			'VUMUM'	=> $umum,
		));
					
		if($disp_item)	// untuk form yang sudah di tambah atau dikurangi
		{
				
			$data = $_SESSION['item_data'];			
									
			//print_r('<pre>');
			//print_r($data);
			//print_r('</pre>');		
			//die();
									
			$sql = "select b.bphid
							from bill_patient_header b
							where b.bphid IN(2,3,4,5,7,8,9,14,16)
							order by b.hdrname"; 
			
			$rs = $base->dbquery($sql);
							
			while(!$rs->EOF)
			{
				$item_bph = $data[$rs->fields('bphid')];
				if($item_bph)
				{
					foreach($item_bph as $ii=>$kk)  // untuk setiap item di session 
					{
						if($ii)
						{									
							// cek attribut dari database
							$rs_det_i  = $base->dbquery("select prdid, pakai, satuan_pakai, quota, satuan_quota 
																					 from paket_rawat_detail 
																					 where prid = ".$prid." and
																								 bphid = ".$rs->fields('bphid')." and
																								 item_id = ".$kk['item_id']);
															
							$data[$rs->fields('bphid')][$ii]['item_text'] = $kk['item_text'];
							$data[$rs->fields('bphid')][$ii]['item_id'] = $ii;				
							$data[$rs->fields('bphid')][$ii]['prdid'] = $rs_det_i->fields('prdid');				
							$data[$rs->fields('bphid')][$ii]['jumlah'] 			= $rs_det_i->fields('pakai');
							$data[$rs->fields('bphid')][$ii]['satuan_pakai'] = $rs_det_i->fields('satuan_pakai');
							$data[$rs->fields('bphid')][$ii]['quota'] 				= $rs_det_i->fields('quota');
							$data[$rs->fields('bphid')][$ii]['satuan_quota'] = $rs_det_i->fields('satuan_quota');	
							
							$data[$rs->fields('bphid')][$ii]['cost_dr'] = $rs_det_i->fields('cost_dr');	
							$data[$rs->fields('bphid')][$ii]['cost_jp'] = $rs_det_i->fields('cost_jp');	
							$data[$rs->fields('bphid')][$ii]['cost_other'] = $rs_det_i->fields('cost_other');	
							$data[$rs->fields('bphid')][$ii]['sales_rs'] = $rs_det_i->fields('sales_rs');	
						}				
					}
				}
				$rs->movenext();
			}											 
		}
		else    // untuk form yang baru di buka
		{					
			$sql = "select b.bphid,
										 a.prdid,
										 a.item_id,
										 a.item_text,
										 a.pakai,
										 a.satuan_pakai,
										 a.quota,
										 a.satuan_quota,
										 a.cost_dr,
										 a.cost_jp,
										 a.cost_other,
										 a.sales_rs
							from bill_patient_header b
									 left join paket_rawat_detail a on a.bphid = b.bphid and a.prid = ".$prid."
							where b.bphid IN(2,3,4,5,7,8,9,14,16)
							order by b.hdrname,
											 a.item_text"; 
			
			$rs = $base->dbquery($sql);
						
			$data = array();
			//$item = array();
						
			while(!$rs->EOF) 
			{ 									
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['item_text'] = $rs->fields('item_text');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['item_id'] = $rs->fields('item_id');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['prdid'] = $rs->fields('prdid');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['jumlah'] = $rs->fields('pakai');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['satuan_pakai'] = $rs->fields('satuan_pakai');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['quota'] = $rs->fields('quota');
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['satuan_quota'] = $rs->fields('satuan_quota');
				
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_dr'] = $rs->fields('cost_dr');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_jp'] = $rs->fields('cost_jp');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['cost_other'] = $rs->fields('cost_other');	
				$data[$rs->fields('bphid')][$rs->fields('item_id')]['sales_rs'] = $rs->fields('sales_rs');				
				
				$rs->MoveNext();
			}
		}			
		
		//print_r($data);
		
		//masukkan data ke session (temporary)
		$_SESSION['item_data'] = $data;	
		$cost_drTot = $cost_jpTot = $cost_otherTot = $sales_rsTot = $IdArray = 0;
		foreach($data as $k=>$l)
		{			
			$group = $base->dbgetone("Select hdrname from bill_patient_header where bphid = ".$k);
			$group = str_replace('Biaya ','',$group);
			$group = str_replace('Jasa ','',$group);		
			$tpl->assignDynamic('row',array(
					'SUBTITLE'		=> strtoupper($group),
			));
			$no = 0;
			
			if(is_array($l))
			{
				foreach($l as $xx=>$zz)
				{
					$no++;			
					
					if($xx!='')
					{				
						// untuk option satuan_pakai
						$satuan_pakai  = '<select name="satuan_pakai['.$zz['item_id'].']" id="satuan_pakai['.$zz['item_id'].']" class="textbox">';
						$satuan_pakai .= '<option value="kali" SELECTED>kali</option>';
						$satuan_pakai .= '</select>';
						
						// untuk option satuan quota
						$satquota ='<select name="satquota['.$zz['item_id'].']" id="satquota['.$zz['item_id'].']" class="textbox">';
						if($zz['satuan_quota']=='h') 
						{
							$satquota .= '<option value="r">Perawatan</option>';
							$satquota .= '<option value="h" SELECTED >Hari</option>';
						}
						else
						{
							$satquota .= '<option value="r" SELECTED >Perawatan</option>';
							$satquota .= '<option value="h">Hari</option>';												
						}
						$satquota .='</select>';
						
						// kalau umum tampilkan taris detail
						if($umum =='t')
						{
							$inp_tarif = 
							'
							<td>
							<input name="cost_dr['.$zz['item_id'].']" id="cost_dr['.$zz['item_id'].']" size="8" value="'.(($zz['cost_dr']) ? $zz['cost_dr'] : 0).'" onKeyUp="MenghitungTotal();" />
							</td>
							<td style="display:none">
							<input name="cost_jp['.$zz['item_id'].']" id="cost_jp['.$zz['item_id'].']" size="8" value="'.(($zz['cost_jp']) ? $zz['cost_jp'] : 0).'" onKeyUp="MenghitungTotal();" />
							</td>
							<td style="display:none">
							<input name="cost_other['.$zz['item_id'].']" id="cost_other['.$zz['item_id'].']" size="8" value="'.(($zz['cost_other']) ? $zz['cost_other'] : 0).'" onKeyUp="MenghitungTotal();" />
							</td>
							<td style="display:none">
							<input name="sales_rs['.$zz['item_id'].']" id="sales_rs['.$zz['item_id'].']" size="8" value="'.(($zz['sales_rs']) ? $zz['sales_rs'] : 0).'" onKeyUp="MenghitungTotal();" />
							</td>
							';							
							
							$cost_drTot += ($zz['cost_dr']) ? $zz['cost_dr'] : 0;
							$cost_jpTot += ($zz['cost_jp']) ? $zz['cost_jp'] : 0;
							$cost_otherTot += ($zz['cost_other']) ? $zz['cost_other'] : 0;
							$sales_rsTot += ($zz['sales_rs']) ? $zz['sales_rs'] : 0;
						}
						else // kalau askes tarif di tutup, ambil tarif dari skb masing2 master tarif
						{
							$inp_tarif = "";
						}
												
						$tpl2->assignDynamic('riw',array(
							'VNO'	     => $no,
							'VBPHID' 		=> '<input name="bphid['.$zz['item_id'].']" type="hidden" id="bphid['.$zz['item_id'].']" size="5" value="'.$k.'" />',
							'VIDARRAY'	=> '<input name="idArray['.$IdArray.']" type="hidden" id="idArray['.$IdArray.']" size="5" value="'.$zz['item_id'].'" />',
							'KOMPONEN' => $zz['item_text'],
							'VKOMPONEN' => '<input name="item_text['.$zz['item_id'].']" type="hidden" id="item_text['.$zz['item_id'].']" size="5" value="'.$zz['item_text'].'" />',
							'VPRDID'	 => '<input name="prdid['.$zz['item_id'].']" type="hidden" id="prdid['.$zz['item_id'].']" size="5" value="'.$zz['prdid'].'" />',
							'VITEM_ID' => '<input name="item_id['.$zz['item_id'].']" type="hidden" id="item_id['.$zz['item_id'].']" size="5" value="'.$zz['item_id'].'" align="right" />',
							'VTARIF'	 => $inp_tarif,
							'VJUMLAH'	 => '<input name="jumlah['.$zz['item_id'].']" id="jumlah['.$zz['item_id'].']" size="3" class="textbox" value="'.(($zz['jumlah']) ? $zz['jumlah'] : 1).'" align="right" />',
							'VSATUAN'	 => $satuan_pakai,
							'VQUOTA'	 => '<input name="quota['.$zz['item_id'].']" id="quota['.$zz['item_id'].']" size="3" class="textbox" value="'.(($zz['quota']) ? $zz['quota'] : 1).'" />',	
							'VSATQUOTA'	=> $satquota,						
							'VHAPUS'   => '',
						));			
						
						$IdArray++;
					}	
					else
					{
						$tpl2->assignDynamic('riw',array(
									'VNO'	    		=> '',
									'VBPHID'	  	=> '',
									'VIDARRAY'		=>	'',
									'KOMPONEN'	  => '',
									'VKOMPONEN'		=> '',
									'VPRDID'	 		=> '',
									'VITEM_ID' 		=> '',
									'VTARIF'	 		=> '',
									'VJUMLAH'	    => '',
									'VSATUAN'	    => '',
									'VQUOTA'	    => '',
									'VSATQUOTA'		=> '',			
									'VHAPUS'   		=> '',
						));		
					}
					$tpl2->parseConcatDynamic('riw');
				}		
			}
			else
			{
				$tpl2->assignDynamic('riw',array(
							'VNO'	    	=> '',
							'VBPHID'	  	=> '',
							'VIDARRAY'		=>	'',
							'KOMPONEN'	  	=> '',
							'VKOMPONEN'		=> '',
							'VPRDID'	 	=> '',
							'VITEM_ID' 		=> '',
							'VTARIF'	 	=> '',
							'VJUMLAH'	    => '',
							'VSATUAN'	    => '',
							'VQUOTA'	    => '',
							'VSATQUOTA'		=> '',			
							'VHAPUS'   		=> '',
				));		
				$tpl2->parseConcatDynamic('riw');
			}
						
			$tpl->assignDynamic('row',array(
					'VADD'   		=> '<a href="?mod=paket_rawat_add&cmd=paket_add_detail&bphid='.$k.'&prid='.$prid.'&umum='.$umum.'&'.MYSID.'"  onclick="NewWindow(this.href,\'paket\',\'1000\',\'600\',\'yes\');return false;"><img src="images/icon/show-calendar.gif" border="0" width="16" heigth="16" /></a>',
			));
			
			$tpl->parseConcatDynamic('row');
			$tpl3->emptyParsedPage();
		}
		
		$totTarifTemp = $cost_drTot + $cost_jpTot + $cost_otherTot + $sales_rsTot;		
		$totTarif = 
		'
						<td>
						<input name="cost_drTot" id="cost_drTot" size="8" value="'.$cost_drTot.'" />
						</td>
						<td style="display:none">
						<input name="cost_jpTot" id="cost_jpTot" size="8" value="'.$cost_jpTot.'" />
						</td>
						<td style="display:none">
						<input name="cost_otherTot" id="cost_otherTot" size="8" value="'.$cost_otherTot.'" />
						</td>
						<td style="display:none">
						<input name="sales_rsTot" id="sales_rsTot" size="8" value="'.$sales_rsTot.'" />
						</td>
		';	
		
		$tpl->assign(array(
			'VTOTTARIF'		=>	$totTarif,
			'TOTAL'			=>	$base->getLang('Total'),
			'VTOTARRAY'		=>	'<input name="totArray" type="hidden" id="totArray" size="5" value="'.$IdArray.'" />',
			'NONE'			=>	($umum=='t') ? '' : 'none',
		));
		
		$this->tpl = $tpl;		
	} /*}}}*/

	// form menampilkan detail
	function sub_paket_add_detail ($base)
	{
		if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('paket_select_lab.html');

		$tpl->defineDynamicBlock('row');
		$prid = $this->get_var('prid');
		$umum = $this->get_var('umum', 'f');
		$bphid = $this->get_var('bphid');
		$data = $_SESSION['item_data'];
		$cari = $this->get_var('cari');
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');

		//$this->myprint_r($data);

		$tpl->assign(array(
			'FIRST_ITEM'	=> $this->get_var('item'),
			'FGID'			=> $fgid,
			'HCID'			=> $hcid,
			'BPHID'			=> $bphid,
			'PRID'			=> $prid,
			'VUMUM'			=> $umum,
			'CARI'			=> $base->getLang('Cari Nama'),
			'VCARI'			=> $cari,
		));

		$sqlcari = '';

		// yang udah di pilih sebelumnya harus tetap dimunculkan, supaya sessioonnya tidak hilang
		$selected_id = '-9999';
		if (!empty($data[$bphid]))
		{
			foreach ($data[$bphid] as $myselect_id => $array_id)
			{
				$item_id = $array_id['item_id'];
				
				if ($item_id != '')
					$selected_id .= ','.$item_id;
			}
		}

		if ($bphid == 1)
		{
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';
			$cmbsub = '';

			if ($cari != '') $sqlcari .= " WHERE LOWER(tsname) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR tsid IN (".$selected_id.")";

			$sql = "SELECT tsid, tsname FROM tarif_statis ".$sqlcari." ORDER BY tsname";
			$is_group = false;
		}

		if ($bphid == 2)
		{
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';
			$cmbsub = '';

			if ($cari != '') $sqlcari .= " WHERE LOWER(longname) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR eqid IN (".$selected_id.")";

			$sql = "SELECT eqid, longname FROM equipment ".$sqlcari." ORDER BY longname";
			$is_group = false;
		}

		if ($bphid == 3 || $bphid == 42 || $bphid == 48)
		{
			$sub_name = $base->getLang('Department');
			$disp_sub = '';
			$did = $this->get_var('did');

			if($bphid == 42) // hemodialisa
				$did = 81;
			if($bphid == 48) // fisioterapi / rehab medis
				$did = 23;

			$sqlcmbsub = "SELECT DISTINCT d.name_short, d.did
						FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c, department d
						WHERE b.ptiid = bb.ptiid AND bb.ptsid = c.ptsid AND c.did = d.did
						ORDER BY d.name_short";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('did', $did, true, false, 0, 'class="textbox" id="did"');

			if ($did != '') $sqlcari .= " AND d.did = ".$did;
			if ($cari != '') $sqlcari .= " AND LOWER(b.tdkname) LIKE '%".strtolower($cari)."%'";
			if ($did != '' || $cari != '') $sql_or = " OR b.ptiid IN (".$selected_id.")";

			$sql = "SELECT b.ptiid, d.name_short || ' - ' || b.tdkname AS tdkname, d.name_short, c.ptsid
					FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c, department d
					WHERE b.ptiid = bb.ptiid AND bb.ptsid = c.ptsid AND c.did = d.did
						AND ((1 = 1 ".$sqlcari.") ".$sql_or.")
					ORDER BY d.name_short, c.subname, b.tdkname";
			$is_group 	= true;			
		}

		if ($bphid == 4 OR $bphid == 4.1)
		{
			$sub_name = $base->getLang('Lab Group');
			$disp_sub = '';
			$lpgid = $this->get_var('lpgid');

			if($bphid == 4){
				$is_pa = 'f';
			}else{
				$is_pa = 't';
			}

			$sqlcmbsub = "SELECT DISTINCT c.lpgrname, c.lpgid
						FROM laboratory_param a, lab_paramgroup c
						WHERE a.lpgid = c.lpgid AND a.is_test = true AND is_pa = '$is_pa'
						ORDER BY c.lpgid";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('lpgid', $lpgid, true, false, 0, 'class="textbox" id="lpgid"');

			if ($lpgid != '') $sqlcari .= " AND c.lpgid = ".$lpgid;
			if ($cari != '') $sqlcari .= " AND LOWER(a.lpname) LIKE '%".strtolower($cari)."%'";
			if ($lpgid != '' || $cari != '') $sql_or = " OR a.lpid IN (".$selected_id.")";

			$sql = "SELECT a.lpid, a.lpname, c.lpgrname
					FROM laboratory_param a, lab_paramgroup c
					WHERE a.lpgid = c.lpgid AND a.is_test = true
						AND (1 = 1 ".$sqlcari." ".$sql_or.")
						AND c.is_pa = '$is_pa'
					ORDER BY c.lpgid, a.urutan";
			$is_group = true;
		}

		if ($bphid == 5)
		{
			$sub_name = $base->getLang('Rad Group');
			$disp_sub = '';
			$rgrid = $this->get_var('rgrid');

			$sqlcmbsub = "SELECT DISTINCT b.rad_group_name, b.rgrid
						  FROM radiologi_setup a, radiologi_group b
						  WHERE a.rgrid = b.rgrid
						  ORDER BY b.rad_group_name";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" id="rgrid"');

			if ($rgrid != '') $sqlcari .= " AND b.rgrid = ".$rgrid;
			if ($cari != '') $sqlcari .= " AND LOWER(a.jenis_periksa) LIKE '%".strtolower($cari)."%'";
			if ($rgrid != '' || $cari != '') $sql_or = " OR a.rsid IN (".$selected_id.")";

			$sql = "SELECT a.rsid, a.jenis_periksa, b.rad_group_name
					FROM radiologi_setup a, radiologi_group b
					WHERE a.rgrid = b.rgrid AND (1 = 1 ".$sqlcari." ".$sql_or.")
					ORDER BY b.rad_group_name, TRIM(a.jenis_periksa)";
			$is_group = true;
		}

		if ($bphid == 53)
		{
			$sub_name = $base->getLang('Radiotherapy Group');
			$disp_sub = '';
			$rtgrid = $this->get_var('rtgrid');

			$sqlcmbsub = "SELECT DISTINCT b.rad_group_name, b.rtgrid
						  FROM radio_therapy_setup a, radio_therapy_group b
						  WHERE a.rtgrid = b.rtgrid
						  ORDER BY b.rad_group_name";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('rtgrid', $rtgrid, true, false, 0, 'class="textbox" id="rtgrid"');

			if ($rtgrid != '') $sqlcari .= " AND b.rtgrid = ".$rtgrid;
			if ($cari != '') $sqlcari .= " AND LOWER(a.jenis_periksa) LIKE '%".strtolower($cari)."%'";
			if ($rtgrid != '' || $cari != '') $sql_or = " OR a.rtsid IN (".$selected_id.")";

			$sql = "SELECT a.rtsid, a.jenis_periksa, b.rad_group_name
					FROM radio_therapy_setup a, radio_therapy_group b
					WHERE a.rtgrid = b.rtgrid AND (1 = 1 ".$sqlcari." ".$sql_or.")
					ORDER BY b.rad_group_name, TRIM(a.jenis_periksa)";
			$is_group = true;
		}

		if ($bphid == 7)
		{			
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';

			if ($cari != '') $sqlcari .= " AND (LOWER(class_name) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR hcid IN (".$selected_id."))";

			if($hcid==0)
			{
				echo "<script>alert('".$base->getLang('Tidak ada biaya kamar untuk Rawat Jalan.')."');</script>";
				$sqlcari .= " AND 1=2 ";
			}

			$sql = "SELECT hcid, class_name FROM hotel_class WHERE hcid <> 0 ".$sqlcari." ORDER BY class_name";
			$is_group = false;
		}

		if ($bphid == 7.1)
		{	
			// cek perhitungan kamar bayi
  			$cek_kamar_bayi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='baby_room_price_type'");

  			if($cek_kamar_bayi == 1) // tarif kamar kelas bayi, pilih kamar bayi pakai menu kamar biasa saja
			{
				echo "<script>alert('".$base->getLang('Pilih kamar bayi di menu kamar. (Menu ini hanya untuk opsi kamar bayi (2) persentase tarif kamar ibu, dan (3) Tarif Bayi pada kelas ibu). Control Panel : Tipe Penggunaan Tarif Kamar Bayi')."');</script>";
				$sqlcari .= " AND 1=2 ";				
			}

			$sql = "SELECT hcid, class_name||' - BAYI' FROM hotel_class WHERE hcid <> 0 ".$sqlcari." ORDER BY class_name";
		}

		if ($bphid == 8)
		{
			/*$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';

			if ($cari != '') $sqlcari .= " AND (LOWER(a.nama) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR a.pid IN (".$selected_id."))";

			if($hcid==0)
			{
				echo "<script>alert('".$base->getLang('Tidak ada biaya Visite untuk Rawat Jalan.')."');</script>";
				$sqlcari .= " AND 1=2 ";
			}
			
			$sql = "SELECT a.pid, a.nama, b.name_short
					FROM list_dokter a, doctor_dept c, department b
					WHERE a.empid = c.empid AND c.did = b.did ".$sqlcari."
					ORDER BY b.name_short";
			$is_group = true;*/

			// untuk visite ngga memunculkan semua dokter, karena kalau dijumlahkan maka harga paket akan tidak sesuai

			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';

			if ($cari != '') $sqlcari .= " AND (LOWER(nama_visite) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR ptvid IN (".$selected_id."))";

			if($hcid==0)
			{
				echo "<script>alert('".$base->getLang('Tidak ada biaya Visite untuk Rawat Jalan.')."');</script>";
				$sqlcari .= " AND 1=2 ";
			}

			$sql = "SELECT ptvid, nama_visite 
					FROM paket_tipe_visite 
					WHERE 1=1 ".$sqlcari." 
					ORDER BY ptvid";
			$is_group = false;
		}

		if ($bphid == 9)
		{
			$sub_name = $base->getLang('Sub OK');
			$disp_sub = '';
			$orjid = $this->get_var('orjid');

			$sqlcmbsub = "SELECT DISTINCT b.nama, b.orjid
						FROM or_tindakan a, or_jenis b
						WHERE a.orjid = b.orjid
						ORDER BY b.nama";	
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('orjid', $orjid, true, false, 0, 'class="textbox" id="orjid"');	

			if ($orjid != '') $sqlcari .= " AND b.orjid = ".$orjid;
			if ($cari != '') $sqlcari .= " AND LOWER(a.tdkname) LIKE '%".strtolower($cari)."%'";
			if ($orjid != '' || $cari != '') $sql_or = " OR a.otdkid IN (".$selected_id.")";

			$sql = "SELECT a.otdkid, a.tdkname, b.nama
					FROM or_tindakan a, or_jenis b
					WHERE a.orjid = b.orjid AND (1 = 1 ".$sqlcari." ".$sql_or.")
					ORDER BY b.nama, a.tdkname";
			$is_group = true;
		}

		if($bphid==10 || $bphid==10.1 || $bphid==10.2 || $bphid==10.3 || $bphid==10.4)
		{
			$sub_name = $base->getLang('Sub OK');
			$disp_sub = '';
			$orjid = $this->get_var('orjid');

			$sqlcmbsub = "SELECT DISTINCT b.nama, b.orjid
						FROM or_tindakan a, or_jenis b
						WHERE a.orjid = b.orjid
						ORDER BY b.nama";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('orjid', $orjid, true, false, 0, 'class="textbox" id="orjid"');

			if($orjid!='') 	$sqlcari .= " AND b.orjid = ".$orjid." ";			
			if($cari!='') 	$sqlcari .= " AND LOWER(a.tdkname) LIKE '%".strtolower($cari)."%' ";
			
			if($orjid!='' || $cari!='') 	$sql_or = " OR a.otdkid IN(".$selected_id.") ";
			
			$sql = "select a.otdkid,a.tdkname,b.nama
					from or_tindakan a, or_jenis b
					where a.orjid = b.orjid
						 AND (1=1 ".$sqlcari." ".$sql_or.")
					order by b.nama,a.tdkname";
			$is_group 	= true;			
		}	
		
		if($bphid==11 || $bphid==11.1)
		{		
			$sub_name = $base->getLang('Sub OK');
			$disp_sub = '';
			
			$orjid = $this->get_var('orjid');
			$sqlcmbsub = "select DISTINCT b.nama, b.orjid
						 from or_tindakan a, or_jenis b
						 where a.orjid = b.orjid 
						 order by b.nama";	
			$rs_cb = $base->dbquery($sqlcmbsub);									
			$cmbsub = $rs_cb->getmenu2('orjid',$orjid,true,false,0,'class="textbox" style="width:300"');	
			
			if($orjid!='') 	$sqlcari .= " AND b.orjid = ".$orjid." ";			
			if($cari!='') 	$sqlcari .= " AND LOWER(a.tdkname) LIKE '%".strtolower($cari)."%' ";
			
			if($orjid!='' || $cari!='') 	$sql_or = " OR a.otdkid IN(".$selected_id.") ";
			
			$sql = "select a.otdkid,a.tdkname,b.nama
					from or_tindakan a, or_jenis b
					where a.orjid = b.orjid
						 AND (1=1 ".$sqlcari." ".$sql_or.")
					order by b.nama,a.tdkname";
			$is_group 	= true;			
		}	
		
		if($bphid==12)
		{				
			$sub_name = $base->getLang('Sub OK');
			$disp_sub = '';
			
			$orjid = $this->get_var('orjid');
			$sqlcmbsub = "select DISTINCT b.nama, b.orjid
						 from or_tindakan a, or_jenis b
						 where a.orjid = b.orjid
						 order by b.nama";	
			$rs_cb = $base->dbquery($sqlcmbsub);									
			$cmbsub = $rs_cb->getmenu2('orjid',$orjid,true,false,0,'class="textbox" style="width:300"');	
			
			if($orjid!='') 	$sqlcari .= " AND b.orjid = ".$orjid." ";			
			if($cari!='') 	$sqlcari .= " AND LOWER(a.tdkname) LIKE '%".strtolower($cari)."%' ";
			
			if($orjid!='' || $cari!='') 	$sql_or = " OR a.otdkid IN(".$selected_id.") ";
			
			$sql = "select a.otdkid,a.tdkname,b.nama
					from or_tindakan a, or_jenis b
					where a.orjid = b.orjid
						 AND (1=1 ".$sqlcari." ".$sql_or.")
					order by b.nama,a.tdkname";
			$is_group 	= true;			
		}	
		
		if($bphid==14)
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " WHERE LOWER(a.nama) LIKE '%".strtolower($cari)."%' ";
			if($cari!='') 	$sqlcari .= " OR a.pjid IN(".$selected_id.") ";
			
			$sql = "SELECT a.pjid, a.nama
					FROM vpersalinan_jenis a
						".$sqlcari."
					ORDER BY a.nama";
			$is_group 	= false;			
		}
		
		if($bphid==14.1) // anastesi bersalin
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " AND (LOWER(b.tdkname) LIKE '%".strtolower($cari)."%' ";
			if($cari!='') 	$sqlcari .= " OR b.ptiid IN(".$selected_id.")) ";
			
			$sql = "SELECT b.ptiid,c.subname||' - '||b.tdkname as tdkname,d.name_short
					FROM poly_tdk_list b,poly_tdk_list_sub bb,poly_tdk_sub c,department d
					WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND d.did = 66
						".$sqlcari."
					ORDER BY d.name_short,c.subname,b.tdkname";
			$is_group 	= false;			
		}
			
		if($bphid==14.2) // pediatrik bersalin
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " AND (LOWER(b.tdkname) LIKE '%".strtolower($cari)."%' ";
			if($cari!='') 	$sqlcari .= " OR b.ptiid IN(".$selected_id.")) ";
			
			$sql = "SELECT b.ptiid,c.subname||' - '||b.tdkname as tdkname,d.name_short
					FROM poly_tdk_list b,poly_tdk_list_sub bb,poly_tdk_sub c,department d
					WHERE b.ptiid = bb.ptiid AND bb.ptsid=c.ptsid AND c.did=d.did AND d.did = 10
						".$sqlcari."
					ORDER BY d.name_short,c.subname, b.tdkname";
			$is_group 	= false;			
		}
				
		if($bphid==14.3) // kamar bersalin
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " AND (LOWER(room_name) LIKE '%".strtolower($cari)."%' ";
			if($cari!='') 	$sqlcari .= " OR obrid IN(".$selected_id.")) ";
			
			$sql = "SELECT obrid, room_name, room_name
					FROM ob_room
					WHERE type = 1
						".$sqlcari."
					ORDER BY room_name";
			$is_group 	= false;			
		}
		
		if($bphid==14.4) // kamar observasi bersalin
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " AND (LOWER(room_name) LIKE '%".strtolower($cari)."%' ";
			if($cari!='') 	$sqlcari .= " OR obrid IN(".$selected_id.")) ";
			
			$sql = "SELECT obrid, room_name, room_name
					FROM ob_room
					WHERE type = 2
						".$sqlcari."
					ORDER BY room_name";
			$is_group 	= false;			
		}
		
		if($bphid==16 || $bphid==43) // obat alkes dan barang non medis
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			
			if($cari!='') 	
				$sqlcari .= " AND (LOWER(a.nama_brg) LIKE '%".strtolower($cari)."%' ";	
			else
				$sqlcari .= " AND (1=2 ";	
				
			$sqlcari .= " OR a.mbid IN(".$selected_id.")) ";				
				
			if($bphid==43)  // barang non medis
				$sqlcari .= " AND b.is_log IS TRUE ";
			else
				$sqlcari .= " AND b.is_log IS FALSE ";
			
			$sql = "  SELECT 	a.mbid, a.nama_brg, b.golongan
					  FROM 	mst_barang a, mst_golongan b
					  WHERE a.kode_golbrg = b.kode_golongan  AND a.is_aktif is TRUE
							".$sqlcari."
					  ORDER BY b.golongan ";
								
			$is_group 	= true;			
		}
		
		if($bphid==24) // Administrasi Rawat Inap
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	$sqlcari .= " AND (LOWER(name) LIKE '%".strtolower($cari)."%') ";
			
			if($hcid==0)
			{
				echo "<script>alert('".$base->getLang('Tidak ada biaya Administrasi Rawat Inap untuk Rawat Jalan.')."');</script>";
				$sqlcari .= " AND 1=2 ";
			}
			
			$sql = "SELECT 1 as base_id, 'Administrasi Rawat Inap' as name, 'Administrasi Rawat Inap' as adm
					union all
					SELECT 2 as base_id, 'Materai' as name, 'Materai' as adm";
								
			$sql = "SELECT base_id, adm, adm
					FROM (".$sql.") a
					WHERE 1=1 ".$sqlcari."
					ORDER BY adm";
			$is_group 	= false;	
		}	
				
		$tpl->assign(array(
			'SUB'				=> $sub_name,
			'DISPSUB'			=> $disp_sub,
			'VCMBSUB'			=> $cmbsub,
		));
		
		$row_id 		= 0;  // untuk id-nya
		$row_name 	= 1;	// untuk nama-nya
		$row_group 	= 2;	// untuk group-nya
		
		$rs = $base->dbquery($sql);
		//$this->myprint_r($sql);
		$banyak = intval($rs->recordcount() / 4) + 1;
		$col=1;
		$i = 0;
		$pitem = array();
		$row = 0;
		while(!$rs->EOF)
		{
			if($i==$banyak)
			{
				$i=0;
				$col++;
				$new_col = true;
			}
			else
			{
				$new_col = false;
			}
			
			// jika kolom batu atau bagian baru munculkan nama bagiannya
			if(($rs->fields($row_group)!= $group || $new_col) && $is_group)
			{
				$pitem[$col] .= "<tr>
									 <td bgcolor='#C1C1E8' class='garis' colspan='2'><strong>".$rs->fields($row_group)."</strong></td>
								 </tr>";
			}
						
			// jika item sama dengan yang di session maka otomatis checked
			$checked = '' ;
			$checked_style = '' ;
			
			if (!empty($data[$bphid]))
			{	
				foreach($data[$bphid] as $mybphidrow => $detail)
				{
					if ($detail['ptsid'] == $rs->fields['ptsid'] && $detail['item_id'] == $rs->fields[$row_id])
					{
						$checked = 'CHECKED';
						$checked_style = 'class="bg-color-redLight"';
					}
				}
			}
			
			//echo $rs->fields($row_name).$rs->fields($row_id).$data[$bphid][$rs->fields($row_id)]['item_id']."<br>";
			$ptsid = '<input type="hidden" name="ptsid['.$row.']" id="ptsid['.$row.']" value="'.$rs->fields('ptsid').'" />';
			
			$pitem[$col] .= "<tr>
								 <td ".$checked_style.">
								 	<input type='checkbox' id='p[".$row."]' name='p[".$row."]' value='".$rs->fields($row_id)."' ".$checked." >
									<input type='hidden' id='item_id[".$row."]' name='item_id[".$row."]' value='".$rs->fields($row_name)."' ".$checked." >
									".$ptsid."</td>
								 <td ".$checked_style.">".$rs->fields($row_name)."</td>
							 </tr>";
			$row++;
			$i++;
			
			$group = $rs->fields($row_group);
			$rs->movenext();			
		}
		
		// untuk menampilkan per kolom		
		foreach($pitem as $k=>$l)
		{
			$tpl->assign('P'.$k,$l);
		}
		
		if(empty($pitem[1])) $tpl->assign('P1','');
		if(empty($pitem[2])) $tpl->assign('P2','');
		if(empty($pitem[3])) $tpl->assign('P3','');
		if(empty($pitem[4])) $tpl->assign('P4','');
				
		$this->tpl = $tpl;
	} /*}}}*/

	// menambah detail ke form simpan
	function sub_paket_act_add_detail_toform ($base)
	{
		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
		$prid = $this->get_var('prid');
		$bphid = $this->get_var('bphid');
		$umum = $this->get_var('umum', 'f');
		$arr_item = $this->get_var('p', array());
		$arr_item_id = $this->get_var('item_id', array());
		$arr_ptsid = $this->get_var('ptsid', array()); // khusus untuk tindakan (matrix)
		$tpid = $this->get_var('tpid','');

		//$this->myprint_r($arr_item); $this->myprint_r($arr_item_id); $this->myprint_r($arr_ptsid);
		//die('TEST');
		
		// set data lama jadi kosong dulu
		if ($tpid=="")
			unset($_SESSION['item_data'][$bphid]);

		// masukkan dari template_resep
		if ($tpid!="")
		{
		   $sql = "select a.*,b.mbid,b.nama_brg from template_paket_d a INNER JOIN mst_barang b On a.kode_brg=b.kode_brg where tpid={$tpid}";
		   $rs  = $base->dbQuery($sql);

		   $k = 0;
		   while (!$rs->EOF)
		   {
				$arr_item[$k] 		= $rs->fields['mbid'];
				$arr_item_id[$k]	= $rs->fields['nama_brg'];
				//$arr_item[$rs->fields['mbid']]=$rs->fields['nama_brg'];
				//$arr_item_qty[$rs->fields['mbid']]=$rs->fields['vol'];
				$k++;
				$rs->movenext();
		   }  
	
		}
		
		//$this->myprint_r($arr_item);
		//die();

		if ($bphid == 9)
		{			
			unset($_SESSION['item_data'][10]);
			unset($_SESSION['item_data'][11]);
			unset($_SESSION['item_data'][12]);
			
			$temp_op = array();	
			$temp_op['item_id'] = '';
		
			if (empty($arr_item))
			{
				$this->S['item_data'][10][] 		= $temp_op;
				//$this->S['item_data']['10.1'][]	= $temp_op;
				//$this->S['item_data']['10.2'][]	= $temp_op;
				//$this->S['item_data']['10.3'][]	= $temp_op;
				//$this->S['item_data']['10.4'][] 	= $temp_op;
				$this->S['item_data'][11][] 		= $temp_op;
				//$this->S['item_data']['11.1'][] 	= $temp_op;
				$this->S['item_data'][12][] 		= $temp_op;
			}
		}

		if (!empty($arr_item))
		{			
			foreach ($arr_item as $k => $l)
			{
				$mytemp = array();
				
				$mytemp['item_id'] = $l;
				$mytemp['item_text'] = $arr_item_id[$k];
				
				// khusus untuk tindakan (matrix)
				$mytemp['ptsid'] = $arr_ptsid[$k];  //echo "<br>item".$mytemp['item_id']." ptsid=".$mytemp['ptsid'];
				
				$_SESSION['item_data'][$bphid][] = $mytemp;
				
				if ($bphid == 9)
				{										
					$mytemp = array();
					$mytemp['item_id'] = $l;
					$mytemp['item_text'] = $arr_item_id[$k];					
					$_SESSION['item_data'][10][] = $mytemp;
				  
					/*$this->S['item_data']['10.1'][$l]['item_id'] = $l;
					$this->S['item_data']['10.1'][$l]['item_text'] = $arr_item_id[$k];
					
					$this->S['item_data']['10.2'][$l]['item_id'] = $l;
					$this->S['item_data']['10.2'][$l]['item_text'] = $arr_item_id[$k];
					
					$this->S['item_data']['10.3'][$l]['item_id'] = $l;
					$this->S['item_data']['10.3'][$l]['item_text'] = $arr_item_id[$k];
					
					$this->S['item_data']['10.4'][$l]['item_id'] = $l;
					$this->S['item_data']['10.4'][$l]['item_text'] = $arr_item_id[$k];*/
					
					$mytemp = array();
					$mytemp['item_id'] = $l;
					$mytemp['item_text'] = $arr_item_id[$k];					
					$_SESSION['item_data'][11][] = $mytemp;
										
					/*$this->S['item_data']['11.1'][$l]['item_id'] = $l;
					$this->S['item_data']['11.1'][$l]['item_text'] = $arr_item_id[$k];*/
					
					$mytemp = array();
					$mytemp['item_id'] = $l;
					$mytemp['item_text'] = $arr_item_id[$k];					
					$_SESSION['item_data'][12][] = $mytemp;
				}				
			}
		}
		else
			$_SESSION['item_data'][$bphid][]['item_id'] = '';

		if ($base->db->debug)
		{
			//$this->myprint_r($_SESSION['item_data']);

			$_SESSION['item_data'][$bphid] = '';
			unset($_SESSION['item_data'][$bphid]);
			die('DEBUG SYSTEM');
		}

		if ($tpid!="")
		{
		  die('<script language="JavaScript">window.location.replace("?mod=paket_rawat&cmd=paket_detail&fgid='.$fgid.'&hcid='.$hcid.'&umum='.$umum.'&prid='.$prid.'&disp_item=true");</script>'); 
		}
		else
		{
			die('<script language="JavaScript">window.opener.location.replace("?mod=paket_rawat&cmd=paket_detail&fgid='.$fgid.'&hcid='.$hcid.'&umum='.$umum.'&prid='.$prid.'&disp_item=true");window.close();</script>');
		}
	}

	//menambah detail ke form simpan
	function sub_paket_act_add_detail_toform_old($base)
	{
		$prid = $this->get_var('prid');
		$bphid = $this->get_var('bphid');
		$umum = $this->get_var('umum','f');
		$arr_item = $this->get_var('p',array());
				
		//set data lama jadi kosong dulu
		$_SESSION['item_data'][$bphid] = '';
									
		if(is_array($arr_item))
		{
			foreach($arr_item as $k=>$l)
			{
				$_SESSION['item_data'][$bphid][$k]['item_id'] = $k;
				$_SESSION['item_data'][$bphid][$k]['item_text'] = $l;
			}
		}				
		die('<script language="JavaScript">window.opener.location.replace("?mod=paket_rawat&cmd=paket_detail&umum='.$umum.'&prid='.$prid.'&disp_item=true");window.close();</script>');
	}
	
	//menyimpan detail ke database
	// 1. hapus dulu yang tidak ikut
	// 2. cek jika prid ada maka di update
	// 3. cek jika prid tidak ada maka di insert
	function sub_act_simpan_detail($base) /*{{{*/
	{
		//$base->db->debug = true;

		$prid = $this->get_var('prid');
		$bphid = $this->get_var('bphid');
		$item_id = $this->get_var('item_id');
		$ptsid = $this->get_var('ptsid');
		$prdid = $this->get_var('prdid');
		$item_text = $this->get_var('item_text');
		$jumlah = $this->get_var('jumlah');		
		$satuan_pakai = $this->get_var('satuan_pakai');		
		$quota = $this->get_var('quota');		
		$satquota = $this->get_var('satquota');		
		$hcid = $this->get_var('hcid');
		$fgid = $this->get_var('fgid');
			
		$ttid = $this->get_var('ttid');

		$cost_dr = $this->get_var('cost_dr');		
		$cost_jp = $this->get_var('cost_jp');		
		$cost_other = $this->get_var('cost_other');		
		$sales_rs = $this->get_var('sales_rs');		
		
		$cost_drTot = $this->get_var('cost_drTot');		
		$sales_rsTot = $this->get_var('sales_rsTot');
		$cost_jpTot = $this->get_var('cost_jpTot');
								
		//transaction
		$base->db->beginTrans();
					
		$ok = true;
	
		// hapus dulu detail yang tidak dipakai
		//this->myprint_r($sales_rs);
		
		if(!empty($prdid))
		{
			$not_del = array();
			foreach($prdid as $i => $val)
			{
				if($val!='')
					$not_del[] = $val;
			}
			$item_not_del = implode(",",$not_del);
		}
		else
			$item_not_del = "0";

		if($item_not_del != '')
		{
			$sql_u = "DELETE FROM paket_rawat_detail 
						WHERE prid = ".$prid." AND hcid = ".$hcid."  AND fgid = ".$fgid." AND 
							  prdid NOT IN(".$item_not_del.")";		
			if ($ok) $ok = $base->dbquery($sql_u);		
		}
								
		//$this->myprint_r($item_text);
										
		foreach($bphid as $x => $y)
		{	
			if(!empty($item_id[$x]))
			{
				$vvcost_dr = $cost_dr[$x];	
				$vvcost_jp = $cost_jp[$x];
				$vvcost_other = 0;
				$vvsales_rs = $sales_rs[$x];

				if($ttid[$x]=='') $ttid[$x] = 1;
				if($quota[$x]=='') $quota[$x] = 1;
				
				//jika prdid ada berarti update
				if($prdid[$x]!='')
				{
					$sql_u = "UPDATE paket_rawat_detail
								SET item_text = '".$item_text[$x]."',ptsid = ".($ptsid[$x]=='' ? 'null' : $ptsid[$x]).",
									pakai = ".$jumlah[$x].",satuan_pakai = '".$satuan_pakai[$x]."',
									ttid = '".$ttid[$x]."',
									quota = ".$quota[$x].",satuan_quota = '".$satquota[$x]."',
									cost_dr = ".$vvcost_dr.",
									cost_jp = ".$vvcost_jp.",
									cost_other = ".$vvcost_other.",
									sales_rs = ".$vvsales_rs."
								WHERE prdid = ".$prdid[$x]." AND hcid = ".$hcid." AND fgid = ".$fgid;
				}
				else //jika prdid kosong berarti insert
				{
					$sql_u = "INSERT INTO paket_rawat_detail (prid,bphid,item_id,ptsid,item_text,
																pakai,satuan_pakai,quota, ttid,
																satuan_quota,cost_dr,cost_jp,cost_other,sales_rs,hcid,fgid)
											VALUES(	".$prid.",".$y.",".$item_id[$x].",".($ptsid[$x]=='' ? 'null' : $ptsid[$x]).",'".$item_text[$x]."',
													".$jumlah[$x].", '".$satuan_pakai[$x]."',".$quota[$x].", ".$ttid[$x].",
													'".$satquota[$x]."',".$vvcost_dr.",".$vvcost_jp.", ".$vvcost_other.",".$vvsales_rs.",
													".$hcid.",".$fgid.")";
				}
				
				if ($ok) $ok = $base->dbquery($sql_u);	
					
			}
		}
		
		// update tarif paket				
		$tarif = $cost_drTot + $sales_rsTot + $cost_jpTot;
		
		$ptaid = $base->dbgetone("SELECT ptaid FROM paket_tarif WHERE fgid = ".$fgid." AND hcid = ".$hcid." AND prid = ".$prid);
		
		if($ptaid=='')
		{
			$sql_u = "INSERT INTO paket_tarif (tarif,fgid, create_id,created_time, modify_id, modify_time, prid, hcid) 
						VALUES (".$tarif.", ".$fgid.", ".$this->S['userdata']->pid.", now(), ".$this->S['userdata']->pid.", now(), ".$prid.", ".$hcid.");";
		}
		else
		{
			$sql_u = "UPDATE paket_tarif 
						SET tarif = ".$tarif."
						WHERE fgid = ".$fgid." AND hcid = ".$hcid." AND prid = ".$prid;
		}
		
		if ($ok) $ok = $base->dbquery($sql_u);	
			
			
		if($base->db->debug == true)
		{
			$base->db->RollbackTrans();
			die('TEST');
		}

		if ($ok)
		{
			$base->db->CommitTrans();
			$_SESSION['item_data'] = '';
			unset($_SESSION['item_data']);
		}
		else //rollback
		{
			$this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg());
			$base->db->RollbackTrans();
			return;
		}
		
		$sub_paket = $base->dbgetone("SELECT is_sub_paket FROM paket_rawat WHERE prid = ".$prid);
				
		die('<script language="JavaScript">alert("Data berhasil disimpan.");window.location.replace("?mod=paket_rawat&cmd=paket_detail&hcid='.$hcid.'&fgid='.$fgid.'&prid='.$prid.'&umum='.$umum.'&sub_paket='.$sub_paket.'&'.MYSID.'");</script>');
		
		/* die('<script language="JavaScript">window.location.replace("?mod=paket_rawat&cmd=daftar_paket_rawat&umum='.$umum.'&sub_paket='.$sub_paket.'&'.MYSID.'");alert("Data berhasil disimpan.");</script>'); */
		
	} /*{{{*/
	
	//menyimpan detail ke database
	// 1. hapus dulu yang tidak ikut
	// 2. cek jika prid ada maka di update
	// 3. cek jika prid tidak ada maka di insert
	function sub_act_simpan_detail_old($base) /*{{{*/
	{		
	
		$base->db->debug = true;
		$prid = $this->get_var('prid');
		$bphid = $this->get_var('bphid');
		$item_id = $this->get_var('item_id');
		$prdid = $this->get_var('prdid');
		$item_text = $this->get_var('item_text');
		$jumlah = $this->get_var('jumlah');		
		$satuan_pakai = $this->get_var('satuan_pakai');		
		$quota = $this->get_var('quota');		
		$satquota = $this->get_var('satquota');		
		
		
		$cost_dr = $this->get_var('cost_dr');		
		$cost_jp = $this->get_var('cost_jp');		
		$cost_other = $this->get_var('cost_other');		
		$sales_rs = $this->get_var('sales_rs');		
		
		$umum = $this->get_var('umum','f');		
		
		$sql_u = array();
		
		// hapus dulu detail yang tidak dipakai
		foreach($prdid as $k => $l)
		{
			if($l!='') $item_not_del .= $l.",";
		}		
		
		if($item_not_del)
		{
			$sql_u[] = "DELETE FROM paket_rawat_detail 
									WHERE prid = ".$prid." AND prdid NOT IN(".substr($item_not_del,0,strlen($item_not_del)-1).")
									";				
		}
						
		foreach($item_id as $k => $l)
		{
			if($umum == 't')
			{
				$vvcost_dr = $cost_dr[$l];	
				$vvcost_jp = $cost_jp[$l];
				$vvcost_other = $cost_other[$l];
				$vvsales_rs = $sales_rs[$l];
			}
			else
			{
				$cost_dr = 'null';		
				$cost_jp = 'null';		
				$cost_other = 'null';		
				$sales_rs = 'null';	
			}
		
			//jika prdid ada berarti update
			if($prdid[$l]!='')
			{
				$sql_u[] = "UPDATE paket_rawat_detail
										SET item_text = '".$item_text[$l]."',pakai = ".$jumlah[$l].",satuan_pakai = '".$satuan_pakai[$l]."',
										    quota = ".$quota[$l].",satuan_quota = '".$satquota[$l]."',
											cost_dr = ".$vvcost_dr.",
											cost_jp = ".$vvcost_jp.",
											cost_other = ".$vvcost_other.",
											sales_rs = ".$vvsales_rs."
										WHERE prdid = ".$prdid[$l];
			}
			else //jika prdid kosong berarti insert
			{
				$sql_u[] = "INSERT INTO paket_rawat_detail (prid,bphid,item_id,item_text,pakai,satuan_pakai,quota,satuan_quota,cost_dr,cost_jp,cost_other,sales_rs)
										VALUES(	".$prid.",".$bphid[$l].",".$item_id[$l].",'".$item_text[$l]."',".$jumlah[$l].",
										        '".$satuan_pakai[$l]."',".$quota[$l].",'".$satquota[$l]."',".$vvcost_dr.",".$vvcost_jp.",".$vvcost_other.",".$vvsales_rs.")";
			}
		}
						
		//transaction
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$ok = true;
		foreach ($sql_u as $k=>$v)
		{
			if ($ok) $ok = $base->dbquery($v);
			else break;
			$sql = $v;
		}

		$base->kcfg['soft_error'] = false;

		if($base->db->debug == true)
		{
			$base->db->RollbackTrans();
			die('TEST');
		}

		if ($ok)
		{
			$base->db->CommitTrans();
			$_SESSION['item_data'] = '';
			unset($_SESSION['item_data']);
		}
		else //rollback
		{
			$this->tpl = $base->getMessagePage('Error: '.$base->db->errormsg());
			$base->db->RollbackTrans();
			return;
		}
		
		$sub_paket = $base->dbgetone("SELECT is_sub_paket FROM paket_rawat WHERE prid = ".$prid);
		
		die('<script language="JavaScript">window.location.replace("?mod=paket_rawat&cmd=daftar_paket_rawat&umum='.$umum.'&sub_paket='.$sub_paket.'&'.MYSID.'");alert("Data berhasil disimpan.");</script>');
		
	} /*{{{*/
	
}

?>
