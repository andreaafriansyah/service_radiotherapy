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
				WHERE is_sub_paket='".$sub_paket."' 
						--AND is_umum = '".$umum."' 
                        ".$addSQL." 
				ORDER BY prioritas,prid";
			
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
			/*$tpl->assignDynamic('row',array(
				'VNO'			=>	'',
				'VPAKET'	=> '',
				'VTARIF'	=> '',
				'VPRID'		=> '',
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');*/
			$tpl->assign('row', '<tr><td colspan="6">'.$base->getLang('Tidak ada data').'</td></tr>');
		}
		while(!$rs->EOF)
		{			
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=>	($row*50)+$no,
				'VPAKET'	=> $rs->fields('paket_nama'),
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
			
			$coaid = $rs->fields['coaid'];
			$coaid_out = $rs->fields['coaid_out'];
			
			$tpl->Assign(array(
				'VNAMA'				=> $rs->fields('paket_nama'),
				'VNAMA_BILL'		=> $rs->fields('paket_nama_bill'),
				'PERIOD_FROM'		=> ($rs->fields['period_from']!='') ? $rs->fields['period_from'] : date('d-m-Y'),
				'PERIOD_TO'			=> ($rs->fields['period_to']!='') ? $rs->fields['period_to'] : date('d-m-Y'),
				'VNOTE'				=> $rs->fields('note'),
				'VIFIRM'			=> $perusahaan,
				'VACT'				=> 'edit',
				'VPRID'				=> $prid,
				'IS_SHOW_DETAIL_T'	=> $is_show_detail_t,
				'IS_SHOW_DETAIL_F'	=> $is_show_detail_f,
				'IS_SUB_PAKET_T'	=> $is_sub_paket_t,
				'IS_SUB_PAKET_F'	=> $is_sub_paket_f,
				));
		}
		else
		{
			$tpl->Assign(array(
					'VNAMA'				=> '',
					'VNAMA_BILL'		=> '',
					'PERIOD_FROM'		=> date('d-m-Y'),
					'PERIOD_TO'			=> date('d-m-Y'),
					'VNOTE'				=> '',
					'VIFIRM'			=> $perusahaan,
					'VACT'				=> 'add',
					'IS_SHOW_DETAIL_T'	=> 'Checked',
					'IS_SHOW_DETAIL_F'	=> '',
					'IS_SUB_PAKET_T'	=> '',
					'IS_SUB_PAKET_F'	=> 'checked',
					));
		}
		
		$sql = "SELECT coacode||' - '||coaname,coaid 
				FROM gl_coa 
				WHERE coatid = 4 AND is_del IS NOT TRUE
				ORDER BY coacode,coacode ";
		
		//coaid
		$rs = $base->dbquery($sql);
		$cmbcoaid = $rs->getmenu2('coaid',$coaid,true,false,0,'class="textbox"');
		//coacost
		$rs1 = $base->dbquery($sql);
		$cmbcoaid_out = $rs1->getmenu2('coaid_out',$coaid_out,true,false,0,'class="textbox"');
					
		$tpl->Assign(array(
					'COAID'							=> $base->getLang("C.O.A Inpatient"),
					'COAID_OUT'					=> $base->getLang("C.O.A Outpatient"),
					'VCOAID'						=> $cmbcoaid,
					'VCOAID_OUT'				=> $cmbcoaid_out,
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
		
		$period_from	= $this->get_var('period_from');
		$period_to		= $this->get_var('period_to');
		
		$umum = $this->get_var('umum','f');
		
		$note = $this->get_var('note');
		$act = $this->get_var('act');
		$prid = $this->get_var('prid');
		$p = $this->get_var('p');		
		$sql_u = array();
		
		$coaid = $this->get_var('coaid','null');
		$coaid_out = $this->get_var('coaid_out','null');
		
		if($act=='add')  // aksi untuk menambah
		{
			$prid = $base->dbgetone("select nextval('paket_rawat_prid_seq')");
			$sql_u[] = "insert into paket_rawat(prid,paket_nama,paket_nama_bill,is_show_detail,
																					is_sub_paket,is_umum,is_askes,create_id,create_time,
																					modify_id,modify_time,note,
																					coaid,coaid_out, period_from, period_to) 
										values(".$prid.",'".$paket_name."','".$paket_name_bill."','".$is_show_detail."',
														'".$is_sub_paket."','".$umum."','".(($umum=='t') ? 'f' : 't' )."',".$_SESSION['userdata']->pid.",now(),
														".$_SESSION['userdata']->pid.",now(),'".$note."',
														".$coaid.",".$coaid_out.", '".$period_from."', '".$period_to."')";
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
											period_to = '".$period_to."'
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
                if($sub_paket=='t'){
                    die("<script language='JavaScript'>window.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."&sub_paket=".$sub_paket."');alert('Data Berhasil Di-".$act.".');</script>");
                }else{
                    
                    die("<script language='JavaScript'>window.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."');alert('Data Berhasil Di-".$act.".');</script>");
                }
			}
			else
			{
				/*die("<script language='JavaScript'>window.opener.location.replace('?mod=setup_paket&cmd=paket_list');alert('Data Berhasil Di-".$act.".');window.close();</script>");*/
				die("<script language='JavaScript'>window.opener.location.replace('?mod=paket_rawat&cmd=daftar_paket_rawat&umum=".$umum."&sub_paket=".$is_sub_paket."');window.close();</script>");
			}
		}
		else
		{			
			if($act=='delete')
			{
				die("<script language='JavaScript'>alert('Data Gagal Di-".$act.".');window.opener.location.replace('?mod=setup_paket&cmd=paket_list&umum=".$umum."');window.close();</script>");			
			}
			else //untuk add dan edit : jika gagal kembali ke form add
			{
				die("<script language='JavaScript'>alert('Data Gagal Disimpan.');window.location.replace('?mod=paket_add&cmd=paket_add&umum=".$umum."&edit=".$edit."&prid=".$prid."');</script>");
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
		
		if($umum=='f') $fgid=3;
		
		$nama = $base->dbgetone("select paket_nama from paket_rawat where prid = ".$prid);
		
		$sql_cb = "select fgname,fgid from firm_group ".(($fgid==3) ? 'where fgid = 3' : 'where fgid <> 3')." order by fgid";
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
						order by a.class_name";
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
		// $base->db->debug = true;

		$tpl = $base->_get_tpl('paket_select_lab.html');

		$tpl->defineDynamicBlock('row');
		$prid = $this->get_var('prid');
		$umum = $this->get_var('umum', 'f');
		$bphid = $this->get_var('bphid');
		$data = $_SESSION['item_data'];
		$cari = $this->get_var('cari');
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');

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
				if ($myselect_id != '')
					$selected_id .= ','.$myselect_id;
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

		if ($bphid == 3)
		{
			$sub_name = $base->getLang('Department');
			$disp_sub = '';
			$did = $this->get_var('did');

			$sqlcmbsub = "SELECT DISTINCT d.name_short, d.did
						FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c, department d
						WHERE b.ptiid = bb.ptiid AND bb.ptsid = c.ptsid AND c.did = d.did
						ORDER BY d.name_short";
			$rs_cb = $base->dbQuery($sqlcmbsub);
			$cmbsub = $rs_cb->GetMenu2('did', $did, true, false, 0, 'class="textbox" id="did"');

			if ($did != '') $sqlcari .= " AND d.did = ".$did;
			if ($cari != '') $sqlcari .= " AND LOWER(b.tdkname) LIKE '%".strtolower($cari)."%'";
			if ($did != '' || $cari != '') $sql_or = " OR b.ptiid IN (".$selected_id.")";

			$sql = "SELECT b.ptiid, c.subname || ' - ' || b.tdkname AS tdkname, d.name_short, c.ptsid
					FROM poly_tdk_list b, poly_tdk_list_sub bb, poly_tdk_sub c, department d
					WHERE b.ptiid = bb.ptiid AND bb.ptsid = c.ptsid AND c.did = d.did
						AND ((1 = 1 ".$sqlcari.") ".$sql_or.")
					ORDER BY d.name_short, c.subname, b.tdkname";
			$is_group 	= true;			
		}

		if ($bphid == 4)
		{
			$sub_name = $base->getLang('Lab Group');
			$disp_sub = '';
			$lpgid = $this->get_var('lpgid');

			$sqlcmbsub = "SELECT DISTINCT c.lpgrname, c.lpgid
						FROM laboratory_param a, lab_paramgroup c
						WHERE a.lpgid = c.lpgid AND a.is_test = true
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

		if ($bphid == 7)
		{
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';

			if ($cari != '') $sqlcari .= " WHERE LOWER(class_name) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR hcid IN (".$selected_id.")";

			$sql = "SELECT hcid, class_name FROM hotel_class ".$sqlcari." ORDER BY class_name";
			$is_group = false;
		}

		if ($bphid == 8)
		{
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display: none;"';

			if ($cari != '') $sqlcari .= " AND (LOWER(a.nama) LIKE '%".strtolower($cari)."%'";
			if ($cari != '') $sqlcari .= " OR a.pid IN (".$selected_id."))";

			$sql = "SELECT a.pid, a.nama, b.name_short
					FROM list_dokter a, doctor_dept c, department b
					WHERE a.empid = c.empid AND c.did = b.did ".$sqlcari."
					ORDER BY b.name_short";
			$is_group = true;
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

		if ($bphid == 10)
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
		
		if($bphid==11)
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
		
		if($bphid==16)
		{		
			$sub_name = $base->getLang('');
			$disp_sub = 'style="display:none"';
			if($cari!='') 	
				$sqlcari .= " AND (LOWER(a.nama_brg) LIKE '%".strtolower($cari)."%' ";	
			else
				$sqlcari .= " AND 1=2 ";	
				
			if($cari!='') 	$sqlcari .= " OR a.mbid IN(".$selected_id.")) ";				
				
			if($umum=='t')
				$sqlfgid = '';
			else
				$sqlfgid = " AND a.is_askes = 't' ";
			
			$sql = "  SELECT 	a.mbid, a.nama_brg, b.golongan
					  FROM 	mst_barang a, mst_golongan b
					  WHERE a.kode_golbrg = b.kode_golongan  AND a.is_aktif is TRUE
							".$sqlfgid."
							".$sqlcari."
					  ORDER BY b.golongan ";
								
			$is_group 	= true;			
		}	
		//print_r('<pre>');
		//print_r($sql);
		//print_r('</pre>');
				
		$tpl->assign(array(
			'SUB'				=> $sub_name,
			'DISPSUB'			=> $disp_sub,
			'VCMBSUB'			=> $cmbsub,
		));
		
		$row_id 		= 0;  // untuk id-nya
		$row_name 	= 1;	// untuk nama-nya
		$row_group 	= 2;	// untuk group-nya
		
		$rs = $base->dbquery($sql);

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
			if (!isset($data[$bphid]))
			{
				if ($data[$bphid][$rs->fields[$row_id]]['ptsid'] == $rs->fields['ptsid'] && $data[$bphid][$rs->fields[$row_id]]['item_id'] == $rs->fields[$row_id])
				{
					$checked = 'CHECKED';
					$checked_style = 'class="red"';
				}
				else
				{
					$checked = '' ;
					$checked_style = '' ;
				}
			}
			else
			{
				$checked = '' ;
				$checked_style = '' ;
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
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
		$prid = $this->get_var('prid');
		$bphid = $this->get_var('bphid');
		$umum = $this->get_var('umum', 'f');
		$arr_item = $this->get_var('p', array());
		$arr_item_id = $this->get_var('item_id', array());
		$arr_ptsid = $this->get_var('ptsid', array()); // khusus untuk tindakan (matrix)

		// set data lama jadi kosong dulu
		$_SESSION['item_data'][$bphid] = '';

		if ($bphid == 9)
		{
			$_SESSION['item_data'][10] = '';
			$_SESSION['item_data'][11] = '';
			$_SESSION['item_data'][12] = '';
		}

		$this->myprint_r($arr_item);

		if (is_array($arr_item))
		{
			foreach ($arr_item as $k => $l)
			{
				$_SESSION['item_data'][$bphid][$l]['item_id'] = $l;
				$_SESSION['item_data'][$bphid][$l]['item_text'] = $arr_item_id[$k];

				// khusus untuk tindakan (matrix)
				$_SESSION['item_data'][$bphid][$l]['ptsid'] = $arr_ptsid[$k];

				if ($bphid == 9)
				{
					$_SESSION['item_data'][10][$l]['item_id'] = $k;
					$_SESSION['item_data'][10][$l]['item_text'] = $arr_item_id[$k];

					$_SESSION['item_data'][11][$l]['item_id'] = $k;
					$_SESSION['item_data'][11][$l]['item_text'] = $arr_item_id[$k];

					$_SESSION['item_data'][12][$l]['item_id'] = $k;
					$_SESSION['item_data'][12][$l]['item_text'] = $arr_item_id[$k];
				}
			}
		}

		if ($base->db->debug)
		{
			$this->myprint_r($_SESSION['item_data']);

			$_SESSION['item_data'][$bphid] = '';
			unset($_SESSION['item_data'][$bphid]);
			die('DEBUG SYSTEM');
		}

		die('<script language="JavaScript">window.opener.location.replace("?mod=paket_rawat&cmd=paket_detail&fgid='.$fgid.'&hcid='.$hcid.'&umum='.$umum.'&prid='.$prid.'&disp_item=true");window.close();</script>');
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
		// $base->db->debug = true;

		$prid = $this->get_var('prid');
		$bphid = array(1, 2,3,4,5,7,8,9,10,11,12,14,'14.1','14.2','14.3','14.4',16, 24);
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
				
		$cost_dr = $this->get_var('cost_dr');		
		$cost_jp = $this->get_var('cost_jp');		
		$cost_other = $this->get_var('cost_other');		
		$sales_rs = $this->get_var('sales_rs');		
		
		$umum = $this->get_var('umum','f');		
						
		$sql_u = array();
		
		// hapus dulu detail yang tidak dipakai
		if(!empty($prdid))
		{
			foreach($prdid as $k => $l)
			{
				if(!empty($l))
				{
					foreach($l as $m => $n)
					{
						if($n!='') $item_not_del .= $n.",";
					}
				}
			}		
		}
		else
			$item_not_del = "0,";

		if($item_not_del != '')
		{
			$sql_u[] = "DELETE FROM paket_rawat_detail 
						WHERE prid = ".$prid." AND hcid = ".$hcid."  AND fgid = ".$fgid." AND 
							  prdid NOT IN(".substr($item_not_del,0,strlen($item_not_del)-1).")";				
		}
										
		foreach($bphid as $x => $y)
		{	
			if(!empty($item_id[$y]))
			{
				foreach($item_id[$y] as $k => $l)
				{
								
					if($umum == 't')
					{
						$vvcost_dr = $cost_dr[$y][$l];	
						$vvcost_jp = 0;
						$vvcost_other = 0;
						$vvsales_rs = 0;
						//$vvcost_jp = $cost_jp[$y][$l];
						//$vvcost_other = $cost_other[$y][$l];
						//$vvsales_rs = $sales_rs[$y][$l];
					}
					else
					{
						$vvcost_dr = 'null';		
						$vvcost_jp = 'null';		
						$vvcost_other = 'null';		
						$vvsales_rs = 'null';	
					}
					
					//jika prdid ada berarti update
					if($prdid[$y][$l]!='')
					{
						$sql_u[] = "UPDATE paket_rawat_detail
												SET item_text = '".$item_text[$y][$l]."',ptsid = ".($ptsid[$y][$l]=='' ? 'null' : $ptsid[$y][$l]).",
													pakai = ".$jumlah[$y][$l].",satuan_pakai = '".$satuan_pakai[$y][$l]."',
													quota = ".$quota[$y][$l].",satuan_quota = '".$satquota[$y][$l]."',
														cost_dr = ".$vvcost_dr.",
														cost_jp = ".$vvcost_jp.",
														cost_other = ".$vvcost_other.",
														sales_rs = ".$vvsales_rs."
												WHERE prdid = ".$prdid[$y][$l]." AND hcid = ".$hcid." AND fgid = ".$fgid;
					}
					else //jika prdid kosong berarti insert
					{
						$sql_u[] = "INSERT INTO paket_rawat_detail (prid,bphid,item_id,ptsid,item_text,
																	pakai,satuan_pakai,quota,
																	satuan_quota,cost_dr,cost_jp,cost_other,sales_rs,hcid,fgid)
												VALUES(	".$prid.",".$y.",".$item_id[$y][$l].",".($ptsid[$y][$l]=='' ? 'null' : $ptsid[$y][$l]).",'".$item_text[$y][$l]."',
														".$jumlah[$y][$l].", '".$satuan_pakai[$y][$l]."',".$quota[$y][$l].",
														'".$satquota[$y][$l]."',".$vvcost_dr.",".$vvcost_jp.", ".$vvcost_other.",".$vvsales_rs.",
														".$hcid.",".$fgid.")";
					}
				}
			}
		}
						
    //transaction
    $base->db->beginTrans();

    $ok = true;
    foreach ($sql_u as $k=>$v)
    {
      if ($ok) $ok = $base->dbquery($v);
      else break;
      $sql = $v;
    }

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
